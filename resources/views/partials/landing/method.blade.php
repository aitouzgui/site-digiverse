@php
    $steps = [
        ['compass', __('Étude des besoins'), __('Nous partons de vos procédures, de vos utilisateurs et de vos objectifs, pas d’un catalogue de fonctionnalités.'), [__('Entretiens avec les équipes'), __('Cartographie des procédures'), __('Objectifs mesurables')]],
        ['code', __('Conception & développement'), __('Des livraisons courtes et régulières, validées avec vos équipes à chaque étape.'), [__('Maquettes validées'), __('Livraisons itératives'), __('Recette avec vos utilisateurs')]],
        ['database', __('Intégration & migration'), __('Reprise de l’existant, connexion à vos outils et mise en production sans rupture d’activité.'), [__('Import depuis l’ancienne base ou Excel'), __('Connexions (Mahakim.ma, messageries…)'), __('Bascule accompagnée')]],
        ['headset', __('Formation & support'), __('Vos équipes sont formées, puis accompagnées par téléphone, à distance ou sur site.'), [__('Formation des utilisateurs'), __('Assistance multicanal'), __('Maintenance long terme')]],
    ];
@endphp
    <!-- ============================================ -->
    <!-- MÉTHODE (parcours au défilement) -->
    <!-- ============================================ -->
    <section id="methode" class="border-t border-line bg-paper-2 py-16 sm:py-24 lg:py-32" aria-labelledby="methode-title">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-8 lg:grid-cols-[0.85fr_1.15fr] lg:gap-20">
            <div class="lg:sticky lg:top-32 lg:self-start">
                <p class="eyebrow reveal">05 · {{ __('Notre méthode') }}</p>
                <h2 id="methode-title" class="h-section reveal mt-5 text-text" style="--d:1">{{ __('De l’étude à la maintenance, un seul interlocuteur.') }}</h2>
                <p class="lead reveal mt-6 text-muted" style="--d:2">{{ __('Petites équipes, décisions rapides, dialogue direct : la même équipe vous suit du premier échange à la maintenance.') }}</p>
                <a href="#demo" class="reveal btn btn-primary mt-8" style="--d:3">{{ __('Démarrer un projet') }} @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-4 h-4', 'stroke' => 2])</a>
            </div>

            <div id="journey" class="relative">
                <div class="route-track" aria-hidden="true"><div class="route-progress"></div><div class="route-parcel"></div></div>
                <ol class="space-y-6">
                @foreach ($steps as $i => [$icon, $title, $text, $points])
                <li class="step relative flex gap-6 {{ $i === 0 ? 'is-active' : '' }}">
                    <span class="step-node relative z-10 flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-line bg-white text-text">@include('partials.icon', ['name' => $icon, 'class' => 'w-5 h-5'])</span>
                    <div class="step-body card shadow-soft flex-1 p-6 sm:p-7">
                        <span class="mono text-xs text-action" dir="ltr">{{ __('Étape') }} 0{{ $i + 1 }}</span>
                        <h3 class="mt-2 font-display text-2xl font-semibold text-text">{{ $title }}</h3>
                        <p class="mt-2 leading-relaxed text-muted">{{ $text }}</p>
                        <ul class="perforation mt-5 flex flex-wrap gap-x-5 gap-y-2 pt-4 text-sm text-text">
                            @foreach ($points as $point)
                            <li class="flex items-center gap-2"><span class="text-ok">@include('partials.icon', ['name' => 'check', 'class' => 'w-4 h-4', 'stroke' => 2.5])</span>{{ $point }}</li>
                            @endforeach
                        </ul>
                    </div>
                </li>
                @endforeach
                </ol>
            </div>
        </div>
    </section>
