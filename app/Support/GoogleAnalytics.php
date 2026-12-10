<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Google Analytics 4 :
 *  - suivi du site public (ID de mesure « G-… », réglé dans le back office ou GOOGLE_ANALYTICS_ID) ;
 *  - rapports du back office via l'API GA4 Data, authentifiée par un compte de service
 *    (JWT signé en RS256 puis échangé contre un jeton OAuth, sans SDK Google).
 */
class GoogleAnalytics
{
    private const API = 'https://analyticsdata.googleapis.com/v1beta/properties/';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';

    /** Durée de cache des rapports (l'API GA4 est soumise à quotas). */
    private const REPORT_TTL = 900;

    public const PERIODS = [7 => '7 jours', 28 => '28 jours', 90 => '90 jours'];

    public static function measurementId(): ?string
    {
        return Setting::get('ga_measurement_id', config('services.google_analytics.id'));
    }

    public static function propertyId(): ?string
    {
        return Setting::get('ga_property_id', config('services.google_analytics.property_id'));
    }

    /** Clé JSON du compte de service (déchiffrée), ou null. */
    public static function credentials(): ?array
    {
        $json = Setting::getEncrypted('ga_credentials');

        return $json ? json_decode($json, true) : null;
    }

    public static function serviceAccountEmail(): ?string
    {
        return self::credentials()['client_email'] ?? null;
    }

    public static function reportingConfigured(): bool
    {
        return filled(self::propertyId()) && self::credentials() !== null;
    }

    /** Vide le cache des rapports et du jeton (après modification des réglages). */
    public static function forget(): void
    {
        Cache::forget('ga.token');
        Cache::forget('ga.realtime');
        foreach (array_keys(self::PERIODS) as $days) {
            Cache::forget("ga.report.{$days}");
        }
    }

    /** Vérifie l'accès à la propriété ; lève une RuntimeException explicite sinon. */
    public static function testConnection(): int
    {
        $rows = self::rows(self::request('runReport', [
            'dateRanges' => [['startDate' => '7daysAgo', 'endDate' => 'today']],
            'metrics'    => [['name' => 'activeUsers']],
        ]));

        return (int) ($rows[0]['activeUsers'] ?? 0);
    }

    /** Utilisateurs actifs sur les 30 dernières minutes (mis en cache 1 minute). */
    public static function realtimeUsers(): int
    {
        return Cache::remember('ga.realtime', 60, function () {
            $rows = self::rows(self::request('runRealtimeReport', [
                'metrics' => [['name' => 'activeUsers']],
            ]));

            return (int) ($rows[0]['activeUsers'] ?? 0);
        });
    }

    /** Rapport complet du tableau de bord pour les N derniers jours (période précédente comparée). */
    public static function report(int $days): array
    {
        return Cache::remember("ga.report.{$days}", self::REPORT_TTL, fn () => self::buildReport($days));
    }

    private static function buildReport(int $days): array
    {
        $current = ['startDate' => ($days - 1).'daysAgo', 'endDate' => 'today', 'name' => 'current'];
        $previous = ['startDate' => (2 * $days - 1).'daysAgo', 'endDate' => $days.'daysAgo', 'name' => 'previous'];
        $range = [['startDate' => $current['startDate'], 'endDate' => 'today']];

        $totalsMetrics = ['activeUsers', 'sessions', 'screenPageViews', 'engagementRate', 'averageSessionDuration'];

        $reports = self::request('batchRunReports', ['requests' => [
            [
                'dateRanges' => [$current, $previous],
                'metrics'    => array_map(fn ($m) => ['name' => $m], $totalsMetrics),
            ],
            [
                'dateRanges' => $range,
                'dimensions' => [['name' => 'date']],
                'metrics'    => [['name' => 'activeUsers'], ['name' => 'sessions'], ['name' => 'screenPageViews']],
                'orderBys'   => [['dimension' => ['dimensionName' => 'date']]],
            ],
            [
                'dateRanges' => $range,
                'dimensions' => [['name' => 'pagePath']],
                'metrics'    => [['name' => 'screenPageViews'], ['name' => 'activeUsers']],
                'orderBys'   => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]],
                'limit'      => 10,
            ],
            [
                'dateRanges' => $range,
                'dimensions' => [['name' => 'sessionDefaultChannelGroup']],
                'metrics'    => [['name' => 'sessions']],
                'orderBys'   => [['metric' => ['metricName' => 'sessions'], 'desc' => true]],
                'limit'      => 8,
            ],
            [
                'dateRanges' => $range,
                'dimensions' => [['name' => 'country']],
                'metrics'    => [['name' => 'activeUsers']],
                'orderBys'   => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]],
                'limit'      => 8,
            ],
        ]])['reports'] ?? [];

        $more = self::request('batchRunReports', ['requests' => [
            [
                'dateRanges' => $range,
                'dimensions' => [['name' => 'deviceCategory']],
                'metrics'    => [['name' => 'activeUsers']],
                'orderBys'   => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]],
            ],
            [
                'dateRanges' => [$current, $previous],
                'dimensions' => [['name' => 'eventName']],
                'metrics'    => [['name' => 'eventCount']],
                'dimensionFilter' => ['filter' => [
                    'fieldName'    => 'eventName',
                    'stringFilter' => ['value' => 'generate_lead'],
                ]],
            ],
            [
                'dateRanges' => $range,
                'dimensions' => [['name' => 'language']],
                'metrics'    => [['name' => 'activeUsers']],
                'orderBys'   => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]],
                'limit'      => 5,
            ],
        ]])['reports'] ?? [];

        // Totaux : une ligne par période (dimension implicite « dateRange »).
        $totals = collect(self::rows($reports[0] ?? []))->keyBy('dateRange');
        $leads = collect(self::rows($more[1] ?? []))->keyBy('dateRange');
        $kpis = [];
        foreach ($totalsMetrics as $metric) {
            $kpis[$metric] = [
                'value'    => (float) ($totals['current'][$metric] ?? 0),
                'previous' => (float) ($totals['previous'][$metric] ?? 0),
            ];
        }
        $kpis['leads'] = [
            'value'    => (float) ($leads['current']['eventCount'] ?? 0),
            'previous' => (float) ($leads['previous']['eventCount'] ?? 0),
        ];

        // Série quotidienne complète (GA omet les jours sans données).
        $byDate = collect(self::rows($reports[1] ?? []))->keyBy('date');
        $start = Carbon::today()->subDays($days - 1);
        $daily = collect(range(0, $days - 1))->map(function ($i) use ($start, $byDate) {
            $date = $start->copy()->addDays($i);
            $row = $byDate[$date->format('Ymd')] ?? [];

            return [
                'date'     => $date->toDateString(),
                'users'    => (int) ($row['activeUsers'] ?? 0),
                'sessions' => (int) ($row['sessions'] ?? 0),
                'views'    => (int) ($row['screenPageViews'] ?? 0),
            ];
        })->all();

        return [
            'kpis'      => $kpis,
            'daily'     => $daily,
            'pages'     => self::rows($reports[2] ?? []),
            'channels'  => self::rows($reports[3] ?? []),
            'countries' => self::rows($reports[4] ?? []),
            'devices'   => self::rows($more[0] ?? []),
            'languages' => self::rows($more[2] ?? []),
            'fetched_at' => now()->toIso8601String(),
        ];
    }

    /** Transforme une réponse GA4 en lignes associatives [dimension|métrique => valeur]. */
    public static function rows(array $report): array
    {
        $dimensions = array_column($report['dimensionHeaders'] ?? [], 'name');
        $metrics = array_column($report['metricHeaders'] ?? [], 'name');

        return array_map(function ($row) use ($dimensions, $metrics) {
            $out = [];
            foreach ($dimensions as $i => $name) {
                $out[$name] = $row['dimensionValues'][$i]['value'] ?? null;
            }
            foreach ($metrics as $i => $name) {
                $out[$name] = $row['metricValues'][$i]['value'] ?? null;
            }

            return $out;
        }, $report['rows'] ?? []);
    }

    private static function request(string $method, array $body): array
    {
        $property = self::propertyId();
        if (! self::reportingConfigured()) {
            throw new RuntimeException('Les rapports Google Analytics ne sont pas configurés.');
        }

        $response = Http::withToken(self::accessToken())
            ->acceptJson()
            ->timeout(20)
            ->post(self::API.$property.':'.$method, $body);

        if ($response->failed()) {
            $message = $response->json('error.message') ?? $response->body();
            if ($response->status() === 403) {
                $message = 'Accès refusé à la propriété '.$property.'. Ajoutez '.self::serviceAccountEmail()
                    .' comme « Lecteur » dans Google Analytics (Admin → Gestion des accès à la propriété). Détail : '.$message;
            }

            throw new RuntimeException($message);
        }

        return $response->json();
    }

    private static function accessToken(): string
    {
        return Cache::remember('ga.token', 3000, function () {
            $credentials = self::credentials();
            $now = time();

            $encode = fn (array $data) => rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=');
            $unsigned = $encode(['alg' => 'RS256', 'typ' => 'JWT']).'.'.$encode([
                'iss'   => $credentials['client_email'],
                'scope' => self::SCOPE,
                'aud'   => self::TOKEN_URL,
                'iat'   => $now,
                'exp'   => $now + 3600,
            ]);

            $key = openssl_pkey_get_private($credentials['private_key'] ?? '');
            if (! $key || ! openssl_sign($unsigned, $signature, $key, OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Clé privée du compte de service invalide.');
            }
            $jwt = $unsigned.'.'.rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

            $response = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]);

            if ($response->failed() || ! $response->json('access_token')) {
                throw new RuntimeException('Authentification Google refusée : '.($response->json('error_description') ?? $response->body()));
            }

            return $response->json('access_token');
        });
    }
}
