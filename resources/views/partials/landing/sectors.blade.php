@php
    use App\Support\SeoPages;
    // clé => [icône, nom, public, texte, bénéfices]
    $sectors = [
        'legal' => ['scale', __('Avocats & LegalTech'), __('Cabinets, directions juridiques'), __('Gestion des dossiers, synchronisation avec Mahakim.ma, facturation conforme à la fiscalité marocaine et interface bilingue : un cabinet digitalisé, concrètement.'), [__('Alertes d’audience à J-3'), __('Factures TVA 20 % et retenue IR 10 %'), __('Reprise de vos données depuis l’ancien logiciel ou Excel')]],
        'hotel' => ['hotel', __('Hôtellerie'), __('Hôtels, riads, résidences'), __('Réservation, réception, chambres, housekeeping, expérience client par QR et WhatsApp, revenus additionnels et pilotage par l’IA, dans un même système.'), [__('Expérience client sans application à installer'), __('Facture de séjour unique PMS + POS'), __('Tableau de bord propriétaire en temps réel')]],
        'institutions' => ['vote', __('Ordres & institutions'), __('Ordres, associations, fédérations'), __('Des élections et des assemblées dignes de confiance : scrutins vérifiables, vote à distance, procurations et quorum suivis en temps réel.'), [__('Bulletins chiffrés de bout en bout'), __('Vérification individuelle par l’électeur'), __('Systèmes conçus pour l’audit indépendant')]],
        'business' => ['building', __('Entreprises'), __('PME, groupes, administrations'), __('Applications métier sur-mesure, agents d’IA branchés sur vos données et élections de comités ou de conseils d’administration.'), [__('Applications adaptées à vos procédures'), __('Agents IA intégrés à vos outils'), __('Accompagnement de l’étude à la maintenance')]],
    ];
@endphp
    <!-- ============================================ -->
    <!-- SECTEURS -->
    <!-- ============================================ -->
    <section id="secteurs" class="hero-ink on-ink relative overflow-hidden py-16 text-white sm:py-24 lg:py-32" aria-labelledby="secteurs-title">
        <div class="relative mx-auto max-w-7xl px-4 sm:px-8">
            <div class="max-w-3xl">
                <p class="eyebrow reveal">03 · {{ __('Secteurs') }}</p>
                <h2 id="secteurs-title" class="h-section reveal mt-5" style="--d:1">{{ __('Une expertise pour chaque métier') }}</h2>
                <p class="lead reveal mt-6 text-ink-300" style="--d:2">{{ __('Nous ne livrons pas un logiciel générique : chaque secteur a ses règles, ses délais et son vocabulaire. Nos produits les parlent.') }}</p>
            </div>

            <div class="mt-14 grid grid-cols-1 gap-8 lg:grid-cols-[340px_1fr] lg:gap-12">
                <div id="eco-tabs" role="tablist" aria-label="{{ __('Secteurs') }}" aria-orientation="vertical" class="reveal flex gap-2 overflow-x-auto pb-2 lg:flex-col lg:overflow-visible lg:pb-0">
                    @foreach (array_values($sectors) as $i => [$icon, $name, $who])
                    <button type="button" role="tab" id="eco-tab-{{ $i }}" aria-controls="eco-panel-{{ $i }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? '0' : '-1' }}"
                            class="eco-tab relative flex min-w-[220px] shrink-0 items-center gap-4 overflow-hidden rounded-2xl border border-transparent px-5 py-4 text-start text-ink-300 transition hover:bg-white/[.03] hover:text-white lg:min-w-0">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/5 text-signal">@include('partials.icon', ['name' => $icon, 'class' => 'w-5 h-5'])</span>
                        <span>
                            <span class="block font-display text-lg font-semibold">{{ $name }}</span>
                            <span class="block text-sm text-ink-400">{{ $who }}</span>
                        </span>
                        <span class="eco-tab-bar absolute inset-x-0 bottom-0 h-0.5 bg-signal"></span>
                    </button>
                    @endforeach
                </div>

                <div class="reveal" style="--d:1">
                    @foreach (array_keys($sectors) as $i => $key)
                    @php [$icon, $name, $who, $text, $points] = $sectors[$key]; @endphp
                    <div role="tabpanel" id="eco-panel-{{ $i }}" aria-labelledby="eco-tab-{{ $i }}" tabindex="0" class="eco-panel card-ink grid gap-8 overflow-hidden p-7 sm:p-10 xl:grid-cols-[1fr_1.1fr] xl:items-center {{ $i > 0 ? 'mt-6 lg:mt-0' : '' }}">
                        <div>
                            <h3 class="font-display text-3xl font-bold">{{ $name }}</h3>
                            <p class="mt-4 leading-relaxed text-ink-300">{{ $text }}</p>
                            <ul class="mt-6 space-y-3">
                                @foreach ($points as $p)
                                <li class="flex items-start gap-3 text-sm"><span class="mt-0.5 text-signal">@include('partials.icon', ['name' => 'check', 'class' => 'w-4 h-4', 'stroke' => 2.5])</span>{{ $p }}</li>
                                @endforeach
                            </ul>
                            <p class="mono mt-8 text-xs uppercase tracking-[.08em] text-ink-400">{{ __('Produits associés') }}</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach (SeoPages::forSector($key) as $productKey)
                                <a href="{{ SeoPages::url($productKey) }}" class="tap inline-flex items-center gap-1.5 rounded-full border border-ink-700 px-3 py-1.5 text-sm text-white transition hover:border-signal hover:text-signal">
                                    {{ SeoPages::content($productKey)['menu'] }}
                                </a>
                                @endforeach
                            </div>
                        </div>

                        <div class="relative" aria-hidden="true">
                            @if ($key === 'legal')
                            {{-- Avocatique X : agenda des audiences --}}
                            <div class="overflow-hidden rounded-xl border border-ink-700 bg-ink-950">
                                <div class="flex items-center gap-1.5 border-b border-ink-800 px-4 py-2.5"><i class="h-2 w-2 rounded-full bg-ink-700"></i><i class="h-2 w-2 rounded-full bg-ink-700"></i><i class="h-2 w-2 rounded-full bg-ink-700"></i><span class="mono ms-3 text-[11px] text-ink-400">Avocatique X</span></div>
                                <div class="grid grid-cols-[56px_1fr]">
                                    <div class="space-y-3 border-e border-ink-800 p-3">@foreach (['dashboard','scale','calendar','invoice','sheet'] as $k => $ic)<span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $k === 2 ? 'bg-signal/15 text-signal' : 'text-ink-400' }}">@include('partials.icon', ['name' => $ic, 'class' => 'w-4 h-4'])</span>@endforeach</div>
                                    <div class="p-4">
                                        <p class="text-sm font-semibold">{{ __('Audiences de la semaine') }}</p>
                                        <div class="mt-3 space-y-2 text-xs">
                                            @foreach ([['LUN', __('Tribunal de commerce'), 'status-ok', __('Traitée')], ['MER', __('Cour d’appel'), 'status-warn', 'J-3'], ['JEU', __('1re instance'), 'status-go', __('À préparer')], ['VEN', __('Tribunal administratif'), 'status-go', __('À préparer')]] as [$day, $court, $cls, $st])
                                            <div class="flex items-center justify-between gap-3 rounded-lg bg-ink-900 px-3 py-2.5"><span class="mono text-ink-400" dir="ltr">{{ $day }}</span><span class="flex-1 truncate">{{ $court }}</span><span class="status {{ $cls }}">{{ $st }}</span></div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @elseif ($key === 'hotel')
                            {{-- Hotel OS : tableau de bord --}}
                            <div class="rounded-xl bg-paper p-5 text-text">
                                <div class="flex items-center justify-between"><p class="font-display text-lg font-semibold">{{ __('Aujourd’hui') }}</p><span class="mono text-[11px] text-muted">HOTEL OS</span></div>
                                <div class="mt-4 grid grid-cols-3 gap-3 text-xs">
                                    @foreach ([[__('Arrivées'), '12'], [__('Départs'), '9'], [__('Chambres prêtes'), '31']] as [$l, $v])
                                    <div class="rounded-md border border-line bg-paper-2 px-3 py-2.5"><span class="text-muted">{{ $l }}</span><p class="mono mt-0.5 text-lg" dir="ltr">{{ $v }}</p></div>
                                    @endforeach
                                </div>
                                <div class="mt-3 space-y-2 text-xs">
                                    <div class="flex items-center justify-between rounded-md border border-line bg-paper-2 px-3 py-2.5"><span>{{ __('Ch. 204 · demande WhatsApp : serviettes') }}</span><span class="status status-go">{{ __('Housekeeping') }}</span></div>
                                    <div class="flex items-center justify-between rounded-md border border-line bg-paper-2 px-3 py-2.5"><span>{{ __('Ch. 117 · QR : dîner réservé') }}</span><span class="status status-ok">{{ __('Confirmé') }}</span></div>
                                </div>
                                <p class="mt-3 text-[11px] text-muted">{{ __('Illustration · valeurs d’exemple') }}</p>
                            </div>
                            @else
                            {{-- Téléphone --}}
                            <div class="mx-auto w-[260px] rounded-[2.2rem] border-[6px] border-ink-800 bg-ink-950 p-3 shadow-2xl">
                                <div class="mx-auto mb-3 h-1.5 w-16 rounded-full bg-ink-800"></div>
                                @if ($key === 'institutions')
                                <p class="px-1 text-xs font-semibold">{{ __('Élection du conseil') }}</p>
                                <p class="px-1 text-[11px] text-ink-400">{{ __('Choisissez un candidat') }}</p>
                                <div class="mt-3 space-y-2">
                                    @foreach ([__('Candidat A'), __('Candidat B'), __('Candidat C')] as $n => $c)
                                    <div class="flex items-center justify-between rounded-xl px-3 py-2.5 text-xs {{ $n === 1 ? 'border border-signal/50 bg-signal/10' : 'bg-ink-900' }}"><span>{{ $c }}</span><span class="flex h-4 w-4 items-center justify-center rounded-full border {{ $n === 1 ? 'border-signal bg-signal text-ink-950' : 'border-ink-700' }}">@if ($n === 1)@include('partials.icon', ['name' => 'check', 'class' => 'w-3 h-3', 'stroke' => 3])@endif</span></div>
                                    @endforeach
                                </div>
                                <span class="mt-3 flex h-10 items-center justify-center gap-2 rounded-xl bg-signal text-xs font-semibold text-ink-950">@include('partials.icon', ['name' => 'lock', 'class' => 'w-3.5 h-3.5']) {{ __('Voter · bulletin chiffré') }}</span>
                                <p class="mono mt-3 text-center text-[10px] text-ink-400" dir="ltr">REÇU · 7F3A-91C2-E08B</p>
                                @else
                                <p class="px-1 text-xs font-semibold">{{ __('Assistant IA') }}</p>
                                <div class="mt-3 space-y-2 text-[11px]">
                                    <p class="ms-8 rounded-xl rounded-ee-sm bg-signal/15 px-3 py-2 text-white">{{ __('Résume les contrats qui arrivent à échéance ce mois-ci.') }}</p>
                                    <p class="me-6 rounded-xl rounded-es-sm bg-ink-900 px-3 py-2 text-ink-300">{{ __('3 contrats concernés. Deux prévoient une reconduction tacite : je prépare les courriers ?') }}</p>
                                    <div class="flex gap-2 pt-1"><span class="flex h-9 flex-1 items-center justify-center rounded-xl bg-signal font-semibold text-ink-950">{{ __('Préparer') }}</span><span class="flex h-9 flex-1 items-center justify-center rounded-xl border border-ink-700">{{ __('Plus tard') }}</span></div>
                                </div>
                                @endif
                            </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
