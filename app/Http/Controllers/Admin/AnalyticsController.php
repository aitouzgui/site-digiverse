<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\GoogleAnalytics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request)
    {
        $days = (int) $request->query('days', 28);
        if (! array_key_exists($days, GoogleAnalytics::PERIODS)) {
            $days = 28;
        }

        if (! GoogleAnalytics::reportingConfigured()) {
            return view('admin.analytics', ['configured' => false, 'days' => $days]);
        }

        if ($request->boolean('refresh')) {
            GoogleAnalytics::forget();

            return redirect()->route('admin.analytics', ['days' => $days]);
        }

        $report = $error = $realtime = null;
        try {
            $report = GoogleAnalytics::report($days);
            $realtime = GoogleAnalytics::realtimeUsers();
        } catch (\Throwable $e) {
            Log::warning('Rapport Google Analytics indisponible', ['error' => $e->getMessage()]);
            $error = $e->getMessage();
        }

        return view('admin.analytics', [
            'configured' => true,
            'days'       => $days,
            'report'     => $report,
            'realtime'   => $realtime,
            'error'      => $error,
        ]);
    }
}
