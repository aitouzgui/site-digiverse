{{-- Journal du scrutin : qui a fait quoi, quand (candidats et résultats). Non modifiable. --}}
@php $logs ??= collect(); @endphp
<div class="mt-8 overflow-hidden rounded-xl border border-gray-200 bg-white" id="journal">
    <h3 class="border-b border-gray-100 px-5 py-3 font-semibold text-gray-900">{{ $title ?? 'Journal' }}</h3>
    @forelse ($logs as $log)
        <div class="border-b border-gray-100 px-5 py-3 text-sm last:border-0">
            <p>
                <span @class([
                    'font-medium',
                    'text-emerald-700' => in_array($log->action, ['publish', 'candidates_published', 'candidate_created'], true),
                    'text-red-700' => in_array($log->action, ['unpublish', 'candidate_deleted', 'candidates_hidden'], true),
                    'text-amber-700' => in_array($log->action, ['publish_refused', 'password_refused'], true),
                    'text-gray-900' => ! in_array($log->action, ['publish', 'candidates_published', 'candidate_created', 'unpublish', 'candidate_deleted', 'candidates_hidden', 'publish_refused', 'password_refused'], true),
                ])>{{ \App\Models\CandidateResultLog::ACTIONS[$log->action] ?? $log->action }}</span>
                <span class="text-gray-500">· {{ \App\Models\Candidate::CATEGORIES[$log->category]['label'] ?? $log->category }} · {{ $log->created_at->format('d/m/Y H:i:s') }} · {{ $log->user?->email ?? $log->user_email ?? 'inconnu' }}@if ($log->ip) · {{ $log->ip }}@endif</span>
            </p>
            @if ($log->changes)
                <ul class="mt-1 space-y-0.5 text-xs text-gray-600">
                    @foreach (array_slice($log->changes, 0, 50) as $change)
                        <li>{{ $change['candidate'] }}@if (isset($change['votes']))
                                :@if ($change['votes'][0] !== $change['votes'][1]) voix {{ $change['votes'][0] ?? '—' }} → {{ $change['votes'][1] ?? '—' }}@endif
                                @if ($change['elected'][0] !== $change['elected'][1]) · {{ $change['elected'][1] ? 'déclaré élu(e)' : 'n’est plus élu(e)' }}@endif
                            @elseif (! empty($change['fields']))
                                : {{ collect($change['fields'])->map(fn ($v, $field) => $field.' '.($v[0] ?? '—').' → '.($v[1] ?? '—'))->implode(' · ') }}
                            @endif
                        </li>
                    @endforeach
                    @if (count($log->changes) > 50)<li>… et {{ count($log->changes) - 50 }} autre(s).</li>@endif
                </ul>
            @endif
        </div>
    @empty
        <p class="px-5 py-6 text-sm text-gray-500">Aucune opération pour le moment.</p>
    @endforelse
</div>
