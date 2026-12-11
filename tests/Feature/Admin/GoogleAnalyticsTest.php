<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withConfirmedPassword();
    }

    private function configureReporting(): void
    {
        Setting::set('ga_property_id', '123456789');
        Setting::set('ga_credentials', json_encode([
            'type' => 'service_account', 'client_email' => 'bot@projet.iam.gserviceaccount.com', 'private_key' => 'unused',
        ]), encrypt: true);
        // Jeton déjà en cache : pas de signature JWT ni d'appel OAuth dans les tests.
        Cache::put('ga.token', 'fake-token', 3000);
    }

    private static function report(array $dimensions, array $metrics, array $rows): array
    {
        return [
            'dimensionHeaders' => array_map(fn ($n) => ['name' => $n], $dimensions),
            'metricHeaders'    => array_map(fn ($n) => ['name' => $n], $metrics),
            'rows' => array_map(fn ($r) => [
                'dimensionValues' => array_map(fn ($v) => ['value' => $v], array_slice($r, 0, count($dimensions))),
                'metricValues'    => array_map(fn ($v) => ['value' => (string) $v], array_slice($r, count($dimensions))),
            ], $rows),
        ];
    }

    public function test_measurement_id_set_in_back_office_is_used_on_public_site(): void
    {
        $this->get('/fr')->assertDontSee('cookie-banner');

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.update'), ['ga_measurement_id' => 'g-abc12345'])
            ->assertSessionHasNoErrors();

        $this->assertSame('G-ABC12345', Setting::get('ga_measurement_id'));
        $this->get('/fr')->assertSee('cookie-banner')->assertSee('G-ABC12345');
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.update'), [
                'ga_measurement_id' => 'UA-1234',
                'ga_property_id'    => 'G-123',
            ])->assertSessionHasErrors(['ga_measurement_id', 'ga_property_id']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.update'), ['ga_credentials' => '{"type":"authorized_user"}'])
            ->assertSessionHasErrors('ga_credentials');
    }

    public function test_credentials_are_stored_encrypted(): void
    {
        $this->configureReporting();

        $raw = Setting::find('ga_credentials')->value;
        $this->assertStringNotContainsString('bot@projet', $raw);
        $this->assertSame('bot@projet.iam.gserviceaccount.com', \App\Support\GoogleAnalytics::serviceAccountEmail());
    }

    public function test_analytics_page_prompts_for_configuration(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.analytics'))
            ->assertOk()
            ->assertSee('Connectez Google Analytics');
    }

    public function test_analytics_page_renders_ga_report(): void
    {
        $this->configureReporting();
        $today = now()->format('Ymd');

        Http::fake([
            '*:runRealtimeReport' => Http::response(self::report([], ['activeUsers'], [[4]])),
            '*:batchRunReports' => Http::sequence()
                ->push(['reports' => [
                    self::report(['dateRange'], ['activeUsers', 'sessions', 'screenPageViews', 'engagementRate', 'averageSessionDuration'], [
                        ['current', 1842, 2391, 5710, 0.61, 132], ['previous', 1610, 2205, 6020, 0.58, 120],
                    ]),
                    self::report(['date'], ['activeUsers', 'sessions', 'screenPageViews'], [[$today, 90, 120, 300]]),
                    self::report(['pagePath'], ['screenPageViews', 'activeUsers'], [['/tarifs-test', 300, 90]]),
                    self::report(['sessionDefaultChannelGroup'], ['sessions'], [['Organic Search', 80]]),
                    self::report(['country'], ['activeUsers'], [['Morocco', 70]]),
                ]])
                ->push(['reports' => [
                    self::report(['deviceCategory'], ['activeUsers'], [['mobile', 60]]),
                    self::report(['eventName', 'dateRange'], ['eventCount'], [['generate_lead', 'current', 23]]),
                    self::report(['language'], ['activeUsers'], [['French', 50]]),
                ]]),
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.analytics', ['days' => 28]))
            ->assertOk()
            ->assertSee('1 842')
            ->assertSee('/tarifs-test')
            ->assertSee('Recherche naturelle')
            ->assertSee('actifs en ce moment', false);

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer fake-token')
            && str_contains($request->url(), 'properties/123456789'));
    }

    public function test_api_errors_are_shown_instead_of_crashing(): void
    {
        $this->configureReporting();
        Http::fake(['*' => Http::response(['error' => ['message' => 'User does not have sufficient permissions']], 403)]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.analytics'))
            ->assertOk()
            ->assertSee('Impossible de récupérer les statistiques')
            ->assertSee('bot@projet.iam.gserviceaccount.com');
    }
}
