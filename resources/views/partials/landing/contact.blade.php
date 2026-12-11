@php
    $subjects = [
        'vote'       => __('Vote électronique'),
        'avocatique' => __('Avocatique X / Avocatique Web'),
        'hotel'      => __('Hotel OS'),
        'sur-mesure' => __('Application sur-mesure / IA'),
        'support'    => __('Support d’un produit'),
        'carriere'   => __('Candidature'),
        'autre'      => __('Autre'),
    ];
@endphp
    <!-- ============================================ -->
    <!-- FORMULAIRE CONTACT -->
    <!-- ============================================ -->
    <section id="contact" class="bg-paper py-16 sm:py-24 lg:py-32" aria-labelledby="contact-title">
        <div class="mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)] gap-12 px-4 sm:px-8 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:gap-20">
            <div>
                <p class="eyebrow reveal">09 · {{ __('Contact') }}</p>
                <h2 id="contact-title" class="h-section reveal mt-5 text-text" style="--d:1">{{ __('Dites-nous tout.') }}</h2>
                <p class="lead reveal mt-6 max-w-md text-muted" style="--d:2">{{ __('Une question, un besoin de support ou une candidature ? Chaque message est lu ; nous répondons sous 48 heures ouvrées.') }}</p>

                <ul class="mt-10 divide-y divide-line border-y border-line">
                    <li class="reveal flex items-center gap-5 py-5" style="--d:2">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-paper-2 text-action">@include('partials.icon', ['name' => 'mail', 'class' => 'w-5 h-5'])</span>
                        <div>
                            <p class="mono text-xs uppercase text-muted">{{ __('Email') }}</p>
                            <a href="mailto:{{ config('site.email') }}" class="tap mt-0.5 inline-block text-lg font-semibold text-text hover:text-action">{{ config('site.email') }}</a>
                        </div>
                    </li>
                    @if (config('site.phone'))
                    <li class="reveal flex items-center gap-5 py-5" style="--d:3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-paper-2 text-action">@include('partials.icon', ['name' => 'call', 'class' => 'w-5 h-5'])</span>
                        <div>
                            <p class="mono text-xs uppercase text-muted">{{ __('Téléphone') }}</p>
                            <a href="tel:{{ \App\Support\Phone::tel(config('site.phone')) }}" dir="ltr" class="tap mt-0.5 inline-block text-lg font-semibold text-text hover:text-action">{{ config('site.phone') }}</a>
                        </div>
                    </li>
                    @endif
                    <li class="reveal flex items-center gap-5 py-5" style="--d:4">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-paper-2 text-action">@include('partials.icon', ['name' => 'pin', 'class' => 'w-5 h-5'])</span>
                        <div>
                            <p class="mono text-xs uppercase text-muted">{{ __('Siège') }}</p>
                            <p class="mt-0.5 font-medium text-text">{{ \App\Support\SiteSettings::address() }}</p>
                        </div>
                    </li>
                    <li class="reveal flex items-center gap-5 py-5" style="--d:5">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-paper-2 text-action">@include('partials.icon', ['name' => 'headset', 'class' => 'w-5 h-5'])</span>
                        <div>
                            <p class="mono text-xs uppercase text-muted">{{ __('Support client') }}</p>
                            <p class="mt-0.5 font-medium text-text">{{ __('Téléphone, prise en main à distance ou intervention sur site.') }}</p>
                        </div>
                    </li>
                </ul>
            </div>

            <div class="reveal card shadow-soft p-6 sm:p-10" style="--d:1">
                @if(session('contact_success'))
                <div class="flex flex-col items-center py-10 text-center" role="status">
                    <span class="flex h-16 w-16 items-center justify-center rounded-full bg-ok/10 text-ok">@include('partials.icon', ['name' => 'check', 'class' => 'w-8 h-8', 'stroke' => 2.5])</span>
                    <h3 class="mt-5 font-display text-2xl font-semibold text-text">{{ __('Message envoyé !') }}</h3>
                    <p class="mt-2 text-muted">{{ __('Nous vous répondons sous 48 heures ouvrées.') }}</p>
                </div>
                @else
                <h3 class="font-display text-2xl font-semibold text-text">{{ __('Envoyer un message') }}</h3>
                <p class="mt-1 text-sm text-muted">{{ __('Réponse sous 48 h ouvrées.') }}</p>

                {{-- old() est partagé entre les 2 formulaires de la page : on ne repeuple
                     le contact que si c'est bien lui qui a renvoyé des erreurs. --}}
                @php $cOld = fn($k) => $errors->contact->isNotEmpty() ? old($k) : ''; @endphp
                <form action="{{ route('contact.store') }}" method="POST" class="mt-8 space-y-5" novalidate>
                    @csrf
                    <input type="hidden" name="locale" value="{{ app()->getLocale() }}">

                    {{-- Honeypot anti-spam : caché aux humains, rempli par les bots --}}
                    <div class="hidden" aria-hidden="true">
                        <label for="contact_website">{{ __('Ne pas remplir') }}</label>
                        <input type="text" id="contact_website" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <input type="hidden" name="{{ \App\Support\FormGuard::FIELD }}" value="{{ old(\App\Support\FormGuard::FIELD, \App\Support\FormGuard::token()) }}">

                    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div>
                            <label class="field-label" for="contact_name">{{ __('Nom complet') }} <span class="text-action" aria-hidden="true">*</span></label>
                            <input type="text" id="contact_name" name="name" autocomplete="name" @error('name', 'contact') aria-invalid="true" aria-describedby="contact_name-error" @enderror value="{{ $cOld('name') }}" placeholder="{{ __('Prénom Nom') }}" class="field" required>
                            @error('name', 'contact')<p id="contact_name-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="contact_email">{{ __('Email') }} <span class="text-action" aria-hidden="true">*</span></label>
                            <input type="email" dir="ltr" id="contact_email" name="email" autocomplete="email" @error('email', 'contact') aria-invalid="true" aria-describedby="contact_email-error" @enderror value="{{ $cOld('email') }}" placeholder="nom@organisation.ma" class="field" required>
                            @error('email', 'contact')<p id="contact_email-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div>
                            <label class="field-label" for="contact_phone">{{ __('Téléphone') }}</label>
                            <input type="tel" dir="ltr" id="contact_phone" name="phone" autocomplete="tel" @error('phone', 'contact') aria-invalid="true" aria-describedby="contact_phone-error" @enderror value="{{ $cOld('phone') }}" placeholder="+212 6XX XXX XXX" class="field">
                            @error('phone', 'contact')<p id="contact_phone-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="contact_subject">{{ __('Sujet') }} <span class="text-action" aria-hidden="true">*</span></label>
                            <select id="contact_subject" name="subject" @error('subject', 'contact') aria-invalid="true" aria-describedby="contact_subject-error" @enderror class="field" required>
                                <option value="" disabled @selected(! $cOld('subject'))>{{ __('Choisir un sujet') }}</option>
                                @foreach ($subjects as $value => $label)
                                <option value="{{ $value }}" @selected($cOld('subject') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('subject', 'contact')<p id="contact_subject-error" class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label class="field-label" for="contact_message">{{ __('Message') }} <span class="text-action" aria-hidden="true">*</span></label>
                        <textarea id="contact_message" name="message" @error('message', 'contact') aria-invalid="true" aria-describedby="contact_message-error" @enderror rows="4" placeholder="{{ __('Votre message…') }}" class="field resize-y" required>{{ $cOld('message') }}</textarea>
                        @error('message', 'contact')<p id="contact_message-error" class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn btn-ghost w-full !min-h-14 whitespace-normal text-center !border-text text-base hover:!bg-text hover:!text-white">
                        {{ __('Envoyer le message') }}
                        @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-5 h-5', 'stroke' => 2])
                    </button>
                </form>
                @endif
            </div>
        </div>
    </section>
