@extends('admin.layout')

@section('title', $demoRequest->company)

@section('content')
    @php
        $input = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
        $closed = in_array($demoRequest->status, \App\Models\DemoRequest::CLOSED, true);
    @endphp

    <a href="{{ route('admin.demo-requests.index') }}" class="text-sm text-gray-500 hover:text-gray-900">← Demandes de démo</a>

    <div class="mt-4 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="rounded-xl border border-gray-200 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">{{ $demoRequest->company }}</h2>
                        <p class="text-sm text-gray-500">Reçue le {{ $demoRequest->created_at->translatedFormat('d F Y à H:i') }}</p>
                    </div>
                    @include('admin.partials.status-badge', ['demo' => $demoRequest])
                </div>

                <dl class="grid grid-cols-1 gap-x-6 gap-y-5 px-6 py-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Nom</dt>
                        <dd class="mt-1 text-gray-900">{{ $demoRequest->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Email</dt>
                        <dd class="mt-1"><a href="mailto:{{ $demoRequest->email }}" class="text-primary-700 hover:underline">{{ $demoRequest->email }}</a></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Téléphone</dt>
                        <dd class="mt-1">
                            @if ($demoRequest->phone)
                                <a href="tel:{{ \App\Support\Phone::tel($demoRequest->phone) }}" class="text-primary-700 hover:underline">{{ $demoRequest->phone }}</a>
                                @if ($whatsapp = \App\Support\Phone::whatsapp($demoRequest->phone))
                                    <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="ms-2 text-xs text-emerald-700 hover:underline">WhatsApp</a>
                                @endif
                            @else
                                <span class="text-gray-500">—</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Produit</dt>
                        <dd class="mt-1 text-gray-900">{{ $demoRequest->productLabel() ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Langue du formulaire</dt>
                        <dd class="mt-1 text-gray-900">{{ ['fr' => 'Français', 'ar' => 'Arabe'][$demoRequest->locale] ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Message</dt>
                        <dd class="mt-1 whitespace-pre-line text-gray-700" @if ($demoRequest->locale === 'ar') dir="rtl" @endif>{{ $demoRequest->message ?: '—' }}</dd>
                    </div>
                    @if ($demoRequest->contacted_at)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Premier contact</dt>
                            <dd class="mt-1 text-gray-700">
                                {{ $demoRequest->contacted_at->translatedFormat('d F Y à H:i') }}
                                <span class="text-gray-500">· {{ $demoRequest->created_at->diffForHumans($demoRequest->contacted_at, ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }} après la demande</span>
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>

            {{-- Historique --}}
            <section class="rounded-xl border border-gray-200 bg-white">
                <h2 class="border-b border-gray-100 px-6 py-4 font-semibold text-gray-900">Historique</h2>

                <form method="POST" action="{{ route('admin.demo-requests.notes.store', $demoRequest) }}" class="border-b border-gray-100 px-6 py-4">
                    @csrf
                    <label for="note_text" class="sr-only">Ajouter une note</label>
                    <textarea id="note_text" name="text" rows="3" required maxlength="5000" placeholder="Compte rendu d’appel, objection, besoin exprimé…" class="{{ $input }}">{{ old('text') }}</textarea>
                    @error('text', 'note') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    <div class="mt-2 flex justify-end">
                        <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">Ajouter la note</button>
                    </div>
                </form>

                <ol class="px-6 py-5">
                    @forelse ($demoRequest->activities as $activity)
                        <li class="relative flex gap-4 pb-5 last:pb-0">
                            @unless ($loop->last)
                                <span class="absolute start-[15px] top-8 bottom-0 w-px bg-gray-200" aria-hidden="true"></span>
                            @endunless
                            @php
                                [$dotClass, $icon] = match ($activity->type) {
                                    'note'           => ['bg-gray-100 text-gray-600', 'M7 8h10M7 12h6m-6 8l-4-4V6a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H7z'],
                                    'status'         => ['bg-blue-50 text-blue-600', 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
                                    'follow_up_set'  => ['bg-amber-50 text-amber-600', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                                    'follow_up_done' => ['bg-emerald-50 text-emerald-600', 'M5 13l4 4L19 7'],
                                    'created'        => ['bg-primary-50 text-primary-700', 'M12 4v16m8-8H4'],
                                    default          => ['bg-gray-100 text-gray-500', 'M6 18L18 6M6 6l12 12'],
                                };
                            @endphp
                            <span class="relative flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $dotClass }}">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                            </span>
                            <div class="min-w-0 flex-1 pt-1">
                                <p class="text-sm text-gray-900">
                                    <span class="font-medium">{{ $activity->authorName() }}</span>
                                    <span class="text-gray-600">· {{ $activity->summary() }}</span>
                                </p>
                                <time class="text-xs text-gray-500" datetime="{{ $activity->created_at->toIso8601String() }}" title="{{ $activity->created_at->translatedFormat('d F Y à H:i') }}">{{ $activity->created_at->diffForHumans() }}</time>
                                @if (filled($activity->data['text'] ?? null))
                                    <p class="mt-2 whitespace-pre-line rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700">{{ $activity->data['text'] }}</p>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-gray-500">Aucune activité.</li>
                    @endforelse
                </ol>
            </section>
        </div>

        <div class="space-y-6">
            {{-- Statut --}}
            <form method="POST" action="{{ route('admin.demo-requests.update', $demoRequest) }}" class="rounded-xl border border-gray-200 bg-white p-5">
                @csrf
                @method('PATCH')
                <label for="status" class="font-semibold text-gray-900">Statut</label>
                <div class="mt-3 flex gap-2">
                    <select id="status" name="status" class="{{ $input }}">
                        @foreach (\App\Models\DemoRequest::STATUSES as $code => $status)
                            <option value="{{ $code }}" @selected(old('status', $demoRequest->status) === $code)>{{ $status['label'] }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="shrink-0 rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">OK</button>
                </div>
                @error('status') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </form>

            {{-- Prochaine relance --}}
            <section class="rounded-xl border bg-white p-5 {{ $demoRequest->followUpOverdue() ? 'border-red-200' : 'border-gray-200' }}">
                <h2 class="font-semibold text-gray-900">Prochaine relance</h2>

                @if ($demoRequest->next_action_at)
                    @php $overdue = $demoRequest->followUpOverdue(); $today = $demoRequest->next_action_at->isToday(); @endphp
                    <div @class([
                        'mt-3 rounded-lg px-3 py-2.5 text-sm',
                        'bg-red-50 text-red-800' => $overdue,
                        'bg-amber-50 text-amber-800' => $today && ! $overdue,
                        'bg-gray-50 text-gray-700' => ! $overdue && ! $today,
                    ])>
                        <p class="font-medium">
                            @if ($overdue) En retard · @elseif ($today) Aujourd’hui · @endif
                            {{ $demoRequest->next_action_at->translatedFormat('l d F à H:i') }}
                        </p>
                        @if ($demoRequest->next_action) <p class="mt-0.5">{{ $demoRequest->next_action }}</p> @endif
                    </div>
                    <div class="mt-3 flex gap-2">
                        <form method="POST" action="{{ route('admin.demo-requests.follow-up', $demoRequest) }}" class="flex-1">
                            @csrf @method('PUT')
                            <button name="action" value="done" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">✓ Faite</button>
                        </form>
                        <form method="POST" action="{{ route('admin.demo-requests.follow-up', $demoRequest) }}">
                            @csrf @method('PUT')
                            <button name="action" value="clear" class="rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">Annuler</button>
                        </form>
                    </div>
                    <p class="mt-4 text-xs font-medium uppercase tracking-wide text-gray-500">Reprogrammer</p>
                @elseif ($closed)
                    <p class="mt-2 text-sm text-gray-500">Demande clôturée ({{ mb_strtolower($demoRequest->statusLabel()) }}) : pas de relance nécessaire.</p>
                @else
                    <p class="mt-1 text-sm text-gray-500">Aucune relance prévue.</p>
                @endif

                @unless ($closed && ! $demoRequest->next_action_at)
                    <form method="POST" action="{{ route('admin.demo-requests.follow-up', $demoRequest) }}" class="mt-3 space-y-3" id="follow-up-form">
                        @csrf @method('PUT')
                        <div class="flex flex-wrap gap-1.5" aria-label="Raccourcis de date">
                            @foreach (['Demain 10h' => [1, 10], 'Dans 3 jours' => [3, 10], 'Dans 1 semaine' => [7, 10]] as $label => [$days, $hour])
                                <button type="button" data-follow-up="{{ now()->addDays($days)->setTime($hour, 0)->format('Y-m-d\TH:i') }}" class="rounded-full border border-gray-200 px-2.5 py-1 text-xs text-gray-600 hover:border-primary-300 hover:text-primary-800">{{ $label }}</button>
                            @endforeach
                        </div>
                        <div>
                            <label for="next_action_at" class="mb-1 block text-sm font-medium text-gray-700">Date et heure</label>
                            <input id="next_action_at" name="next_action_at" type="datetime-local" required value="{{ old('next_action_at', $demoRequest->next_action_at?->format('Y-m-d\TH:i')) }}" class="{{ $input }}">
                            @error('next_action_at', 'followUp') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="next_action" class="mb-1 block text-sm font-medium text-gray-700">Action prévue <span class="font-normal text-gray-500">(facultatif)</span></label>
                            <input id="next_action" name="next_action" maxlength="255" value="{{ old('next_action', $demoRequest->next_action) }}" placeholder="Appeler pour caler la démo" class="{{ $input }}">
                        </div>
                        <button name="action" value="save" class="w-full rounded-lg border border-primary-200 bg-primary-50 px-4 py-2 text-sm font-semibold text-primary-700 hover:bg-primary-100">
                            {{ $demoRequest->next_action_at ? 'Reprogrammer' : 'Planifier la relance' }}
                        </button>
                    </form>
                @endunless
            </section>

            <form method="POST" action="{{ route('admin.demo-requests.destroy', $demoRequest) }}" data-confirm="Supprimer définitivement cette demande et son historique ?">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">Supprimer la demande</button>
            </form>
        </div>
    </div>

    @push('scripts')
        <script @nonce>
            document.querySelectorAll('[data-follow-up]').forEach((btn) => btn.addEventListener('click', () => {
                const input = document.getElementById('next_action_at');
                input.value = btn.dataset.followUp;
                input.focus();
            }));
        </script>
    @endpush
@endsection
