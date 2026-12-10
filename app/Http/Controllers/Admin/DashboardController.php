<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\ContactMessage;
use App\Models\Setting;
use App\Models\DemoRequest;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $byStatus = DemoRequest::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // Demandes de démo reçues par jour sur les 30 derniers jours (jours vides inclus).
        $since = now()->subDays(29)->startOfDay();
        $perDay = DemoRequest::where('created_at', '>=', $since)
            ->pluck('created_at')
            ->countBy(fn ($date) => $date->toDateString());
        $chart = collect(range(0, 29))->map(function ($i) use ($since, $perDay) {
            $date = $since->copy()->addDays($i);

            return ['date' => $date, 'total' => $perDay[$date->toDateString()] ?? 0];
        });

        $won = $byStatus['won'] ?? 0;
        $closed = $won + ($byStatus['lost'] ?? 0);

        return view('admin.dashboard', [
            'election'       => $this->election(),
            'stats' => [
                'demos_total'     => $byStatus->sum(),
                'demos_new'       => $byStatus['new'] ?? 0,
                'demos_week'      => DemoRequest::where('created_at', '>=', now()->startOfWeek())->count(),
                'messages_unread' => ContactMessage::whereNull('archived_at')->unread()->count(),
                'conversion'      => $closed > 0 ? round($won / $closed * 100) : null,
            ],
            'byStatus'       => $byStatus,
            'chart'          => $chart,
            'latestDemos'    => DemoRequest::latest()->limit(6)->get(),
            'followUps'      => DemoRequest::followUpDue()->orderBy('next_action_at')->limit(10)->get(),
            'latestMessages' => ContactMessage::whereNull('archived_at')->latest()->limit(5)->get(),
        ]);
    }

    /**
     * Carte « Élections » : où en est la rubrique de l'accueil (présentation, dépouillement,
     * résultats) et ce qui reste à faire. null s'il n'y a aucun candidat.
     */
    private function election(): ?array
    {
        if (! Candidate::exists()) {
            return null;
        }
        $category = Candidate::activeCategory();
        $published = Candidate::published()->where('category', $category);
        $date = Setting::get('candidates_election_date');
        $results = Candidate::results();

        return [
            'label'     => Candidate::CATEGORIES[$category]['label'],
            'mode'      => Candidate::sectionEnabled() ? Candidate::homepageMode() : 'off',
            'date'      => $date ? \Illuminate\Support\Carbon::parse($date) : null,
            'published' => (clone $published)->count(),
            'hidden'    => Candidate::where('category', $category)->where('is_published', false)->count(),
            'missing'   => (clone $published)->whereNull('votes')->count(),
            'elected'   => (clone $published)->where('is_elected', true)->count(),
            'seats'     => $results->sum('seats_count'),
            'warnings'  => count(Candidate::electedMismatches()),
        ];
    }
}
