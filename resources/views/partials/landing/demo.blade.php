    <!-- ============================================ -->
    <!-- FORMULAIRE : PARLER À UN EXPERT / DÉMO -->
    <!-- ============================================ -->
    <section id="demo" class="hero-ink on-ink relative overflow-hidden py-16 text-white sm:py-24 lg:py-32" aria-labelledby="demo-title">
        <div class="relative mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)] items-start gap-12 px-4 sm:px-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:gap-20">

            <!-- Texte de présentation -->
            <div class="lg:sticky lg:top-32">
                <p class="eyebrow reveal">08 · {{ __('Démo · Sans engagement') }}</p>
                <h2 id="demo-title" class="h-section reveal mt-5" style="--d:1">{{ __('Un projet qui mérite d’être bien fait.') }}</h2>
                <p class="lead reveal mt-6 max-w-lg text-ink-300" style="--d:2">{{ __('Démonstration d’un produit, devis, élection à organiser ou application à construire : dites-nous ce qui vous occupe, un expert vous rappelle.') }}</p>

                <ul class="mt-10 space-y-4">
                    @foreach ([__('Démonstration adaptée à votre métier'), __('Réponses à vos questions techniques et réglementaires'), __('Proposition chiffrée sur mesure'), __('Réponse sous 48 heures ouvrées')] as $i => $item)
                    <li class="reveal flex items-center gap-4" style="--d:{{ $i + 2 }}">
                        <span class="mono flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-ink-700 text-xs text-signal">0{{ $i + 1 }}</span>
                        <span class="text-ink-300">{{ $item }}</span>
                    </li>
                    @endforeach
                </ul>

                <div class="reveal mt-10 flex flex-wrap items-center gap-4 text-sm text-ink-400" style="--d:6">
                    <a href="mailto:{{ config('site.email') }}" class="tap inline-flex items-center gap-2 text-white hover:text-signal">
                        @include('partials.icon', ['name' => 'mail', 'class' => 'w-4 h-4']) {{ config('site.email') }}
                    </a>
                    @if (config('site.phone'))
                    <span aria-hidden="true">·</span>
                    <a href="tel:{{ \App\Support\Phone::tel(config('site.phone')) }}" dir="ltr" class="tap inline-flex items-center gap-2 text-white hover:text-signal">
                        @include('partials.icon', ['name' => 'call', 'class' => 'w-4 h-4']) {{ config('site.phone') }}
                    </a>
                    @endif
                </div>
            </div>

            <!-- Formulaire -->
            <div class="reveal relative rounded-[28px] bg-paper p-6 text-text shadow-2xl sm:p-10" style="--d:2">
                <div class="absolute -top-px inset-x-10 h-px bg-gradient-to-r from-transparent via-signal to-transparent" aria-hidden="true"></div>

                @if(session('demo_success'))
                <div class="flex flex-col items-center py-10 text-center" role="status">
                    <span class="flex h-16 w-16 items-center justify-center rounded-full bg-ok/10 text-ok">@include('partials.icon', ['name' => 'check', 'class' => 'w-8 h-8', 'stroke' => 2.5])</span>
                    <h3 class="mt-5 font-display text-2xl font-semibold">{{ __('Demande envoyée !') }}</h3>
                    <p class="mt-2 max-w-sm text-muted">{{ __('Un expert Digiverse vous recontacte sous 48 heures ouvrées.') }}</p>
                </div>
                @else

                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="font-display text-2xl font-semibold">{{ __('Parler à un expert') }}</h3>
                        <p class="mt-1 text-sm text-muted">{{ __('Nous vous recontactons sous 48 h ouvrées.') }}</p>
                    </div>
                    <span class="mono hidden shrink-0 whitespace-nowrap rounded-md border border-line px-2 py-1 text-[11px] text-muted sm:block" dir="ltr">DEMO · RDV</span>
                </div>

                {{-- old() est partagé entre les 2 formulaires de la page : on ne repeuple
                     la démo que si c'est bien elle qui a renvoyé des erreurs. --}}
                @php $dOld = fn($k) => $errors->demo->isNotEmpty() ? old($k) : ''; @endphp
                <form action="{{ route('demo.store') }}" method="POST" class="mt-8 space-y-5" novalidate>
                    @csrf
                    <input type="hidden" name="locale" value="{{ app()->getLocale() }}">

                    {{-- Honeypot anti-spam : caché aux humains, rempli par les bots --}}
                    <div class="hidden" aria-hidden="true">
                        <label for="demo_website">{{ __('Ne pas remplir') }}</label>
                        <input type="text" id="demo_website" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <input type="hidden" name="{{ \App\Support\FormGuard::FIELD }}" value="{{ old(\App\Support\FormGuard::FIELD, \App\Support\FormGuard::token()) }}">

                    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div>
                            <label class="field-label" for="name">{{ __('Nom complet') }} <span class="text-action" aria-hidden="true">*</span></label>
                            <input type="text" id="name" name="name" required autocomplete="name" @error('name', 'demo') aria-invalid="true" aria-describedby="name-error" @enderror
                                   value="{{ $dOld('name') }}" placeholder="{{ __('Prénom Nom') }}" class="field">
                            @error('name', 'demo')<p id="name-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="email">{{ __('Email professionnel') }} <span class="text-action" aria-hidden="true">*</span></label>
                            <input type="email" dir="ltr" id="email" name="email" required autocomplete="email" @error('email', 'demo') aria-invalid="true" aria-describedby="email-error" @enderror
                                   value="{{ $dOld('email') }}" placeholder="nom@organisation.ma" class="field">
                            @error('email', 'demo')<p id="email-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div>
                            <label class="field-label" for="company">{{ __('Organisation') }} <span class="text-action" aria-hidden="true">*</span></label>
                            <input type="text" id="company" name="company" required autocomplete="organization" @error('company', 'demo') aria-invalid="true" aria-describedby="company-error" @enderror
                                   value="{{ $dOld('company') }}" placeholder="{{ __('Cabinet, hôtel, association…') }}" class="field">
                            @error('company', 'demo')<p id="company-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="phone">{{ __('Téléphone') }}</label>
                            <input type="tel" dir="ltr" id="phone" name="phone" autocomplete="tel" @error('phone', 'demo') aria-invalid="true" aria-describedby="phone-error" @enderror
                                   value="{{ $dOld('phone') }}" placeholder="+212 6XX XXX XXX" class="field">
                            @error('phone', 'demo')<p id="phone-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label class="field-label" for="product">{{ __('Produit ou besoin') }}</label>
                        <select id="product" name="product" @error('product', 'demo') aria-invalid="true" aria-describedby="product-error" @enderror class="field">
                            <option value="" @selected(! $dOld('product'))>{{ __('Sélectionner (facultatif)') }}</option>
                            @foreach (\App\Models\DemoRequest::PRODUCTS as $value => $label)
                            <option value="{{ $value }}" @selected($dOld('product') === $value)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                        @error('product', 'demo')<p id="product-error" class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="field-label" for="message">{{ __('Votre besoin (facultatif)') }}</label>
                        <textarea id="message" name="message" @error('message', 'demo') aria-invalid="true" aria-describedby="message-error" @enderror rows="3"
                                  placeholder="{{ __('Décrivez rapidement votre organisation et votre besoin…') }}" class="field resize-y">{{ $dOld('message') }}</textarea>
                        @error('message', 'demo')<p id="message-error" class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-full !min-h-14 whitespace-normal text-center text-base">
                        {{ __('Envoyer ma demande') }}
                        @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-5 h-5', 'stroke' => 2])
                    </button>

                    <p class="text-center text-xs text-muted">{{ __('En soumettant ce formulaire, vous acceptez d’être contacté par notre équipe. Aucun démarchage.') }}</p>
                </form>
                @endif
            </div>
        </div>
    </section>
