@extends('admin.layout')

@section('title', 'Paramètres')

@section('content')
    @php
        $input = 'w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
        $trackingActive = filled($measurementId ?: $envMeasurementId);
        $reportingActive = filled($propertyId ?: config('services.google_analytics.property_id')) && $serviceAccountEmail;
    @endphp

    @error('ga_test')
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            <p class="font-medium">La connexion à Google Analytics a échoué.</p>
            <p class="mt-1 break-words">{{ $message }}</p>
        </div>
    @enderror

    @error('telegram_test')
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            <p class="font-medium">Telegram</p>
            <p class="mt-1 break-words">{{ $message }}</p>
        </div>
    @enderror

    {{-- Formulaire distinct : enregistrer Telegram ou Analytics ne fige pas les coordonnées en base. --}}
    <form method="POST" action="{{ route('admin.settings.site') }}" class="mb-6 max-w-3xl">
        @csrf
        @method('PUT')
        {{-- Coordonnées et identité affichées sur le site public (remplacent config/site.php). --}}
        <section id="coordonnees" class="rounded-xl border border-gray-200 bg-white p-6">
            <div>
                <h2 class="font-semibold text-gray-900">Coordonnées du site</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Affichées dans l’en-tête, le pied de page, la page Contact, les pages légales et les données lues par les moteurs de recherche.
                    Un champ vide masque l’élément (téléphone, WhatsApp, réseau social).
                    @unless ($siteStored)<span class="font-medium text-amber-700">Valeurs actuelles issues du fichier de configuration : elles ne sont enregistrées en base qu’en cliquant sur « Enregistrer les coordonnées ».</span>@endunless
                </p>
            </div>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                @foreach ([
                    ['name', 'text', 'Digiverse', 'Requis. Titre des onglets, partages sur les réseaux, moteurs de recherche, texte alternatif du logo.'],
                    ['avocatique_url', 'url', 'https://avocatiquex.com/', 'Bouton « Site officiel » de la page Avocatique X ; vide = bouton masqué.'],
                    ['boutique_url', 'url', 'https://digiverseboutique.com/', 'Bouton « Visiter la boutique » de la page Boutique et lien du pied de page ; vide = masqués.'],
                    ['email', 'email', 'contact@digiverse.ma', 'Requis. Lien « Écrire » et formulaires.'],
                    ['phone', 'tel', '+212 5 22 00 00 00', 'Format libre, tel qu’affiché.'],
                    ['whatsapp', 'tel', '+212 6 00 00 00 00', 'Numéro du compte WhatsApp ; vide = bouton masqué.'],
                    ['city', 'text', 'Casablanca', 'Requis. Données structurées (moteurs de recherche).'],
                    ['address', 'text', 'Casablanca, Maroc', 'Requis. Pied de page, Contact, pages légales.'],
                    ['address_ar', 'text', 'الدار البيضاء، المغرب', 'Version arabe du site (vide = traduction automatique de « Casablanca, Maroc » seulement).'],
                    ['since', 'number', '1995', 'Requis. Sert au calcul « N ans d’expertise ».'],
                    ['linkedin', 'url', 'https://www.linkedin.com/company/…', ''],
                    ['facebook', 'url', 'https://www.facebook.com/…', ''],
                    ['instagram', 'url', 'https://www.instagram.com/…', ''],
                ] as [$field, $type, $placeholder, $help])
                    <div @class(['sm:col-span-2' => in_array($field, ['address', 'address_ar'])])>
                        <label for="site_{{ $field }}" class="text-sm font-medium text-gray-700">{{ \App\Support\SiteSettings::FIELDS[$field] }}</label>
                        <input id="site_{{ $field }}" name="site[{{ $field }}]" type="{{ $type }}" value="{{ old('site.'.$field, $site[$field] ?? '') }}"
                               placeholder="{{ $placeholder }}" @if ($field === 'address_ar') dir="rtl" @endif
                               @if ($field === 'since') min="1900" max="{{ now()->year }}" @endif class="{{ $input }} mt-1.5">
                        @if ($help)<p class="mt-1 text-xs text-gray-500">{{ $help }}</p>@endif
                        @error('site.'.$field)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
            <div class="mt-5 flex justify-end">
                <button type="submit" class="rounded-lg bg-primary-700 px-5 py-2 text-sm font-semibold text-white hover:bg-primary-800">Enregistrer les coordonnées</button>
            </div>
        </section>

    </form>

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        {{-- Notifications des nouveaux leads --}}
        <section class="rounded-xl border border-gray-200 bg-white p-6">
            <div>
                <h2 class="font-semibold text-gray-900">Notifications des nouveaux leads</h2>
                <p class="mt-1 text-sm text-gray-500">Envoyées à chaque demande de démo et chaque message de contact.</p>
            </div>

            <div class="mt-5">
                <div class="flex items-center justify-between gap-3">
                    <label for="notify_emails" class="text-sm font-medium text-gray-700">Email</label>
                    @include('admin.partials.state', ['active' => count(\App\Support\LeadNotifier::emailRecipients()) > 0])
                </div>
                <textarea id="notify_emails" name="notify_emails" rows="2" placeholder="{{ $defaultNotifyEmail ?: 'commercial@exemple.ma, direction@exemple.ma' }}" class="{{ $input }} mt-1.5">{{ old('notify_emails', $notifyEmails) }}</textarea>
                @error('notify_emails') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                <p class="mt-1.5 text-xs text-gray-500">
                    Plusieurs adresses séparées par des virgules.
                    @if ($defaultNotifyEmail) Laissé vide : <code>{{ $defaultNotifyEmail }}</code> (MAIL_ADMIN_ADDRESS). @endif
                </p>
            </div>

            <div class="mt-6 border-t border-gray-100 pt-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-gray-700">Telegram <span class="font-normal text-gray-500">— alerte instantanée sur téléphone</span></p>
                    @include('admin.partials.state', ['active' => $telegramHasToken && filled($telegramChatId)])
                </div>

                <details class="mt-3 rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600" @if (! $telegramHasToken) open @endif>
                    <summary class="cursor-pointer font-medium text-gray-800">Mise en place (2 minutes)</summary>
                    <ol class="mt-3 list-decimal space-y-1.5 ps-5">
                        <li>Dans Telegram, ouvrez <a href="https://t.me/BotFather" target="_blank" rel="noopener" class="text-primary-700 hover:underline">@BotFather</a>, envoyez <code>/newbot</code> et suivez les étapes. Copiez le <strong>jeton</strong> fourni ci-dessous, puis enregistrez.</li>
                        <li>Écrivez un message à votre nouveau bot (ou ajoutez-le au groupe de l’équipe commerciale et écrivez-y).</li>
                        <li>Cliquez sur <strong>« Détecter la conversation »</strong>, puis sur <strong>« Envoyer un test »</strong>.</li>
                    </ol>
                </details>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="telegram_bot_token" class="mb-1.5 block text-sm font-medium text-gray-700">Jeton du bot</label>
                        <input id="telegram_bot_token" name="telegram_bot_token" type="password" autocomplete="off" spellcheck="false"
                               placeholder="{{ $telegramHasToken ? '•••••••• (enregistré, laisser vide pour conserver)' : '123456789:AAF…' }}" class="{{ $input }} font-mono">
                        @error('telegram_bot_token') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="telegram_chat_id" class="mb-1.5 block text-sm font-medium text-gray-700">Chat ID</label>
                        <input id="telegram_chat_id" name="telegram_chat_id" value="{{ old('telegram_chat_id', $telegramChatId) }}" autocomplete="off" spellcheck="false" placeholder="Détecté automatiquement" class="{{ $input }} font-mono">
                        @error('telegram_chat_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if ($telegramHasToken)
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <button type="submit" form="detect-telegram" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Détecter la conversation</button>
                        @if (filled($telegramChatId))
                            <button type="submit" form="test-telegram" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Envoyer un test</button>
                        @endif
                        <label class="ms-auto flex items-center gap-2 text-sm text-gray-600">
                            <input type="checkbox" name="remove_telegram" value="1" class="h-4 w-4 rounded border-gray-300 accent-red-500">
                            Désactiver Telegram
                        </label>
                    </div>
                @endif
            </div>
        </section>

        {{-- Suivi du site public --}}
        <section class="rounded-xl border border-gray-200 bg-white p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-gray-900">Google Analytics — suivi du site</h2>
                    <p class="mt-1 text-sm text-gray-500">Le script n’est chargé qu’après acceptation du bandeau cookies par le visiteur.</p>
                </div>
                @include('admin.partials.state', ['active' => $trackingActive])
            </div>

            <div class="mt-5">
                <label for="ga_measurement_id" class="mb-1.5 block text-sm font-medium text-gray-700">ID de mesure</label>
                <input id="ga_measurement_id" name="ga_measurement_id" value="{{ old('ga_measurement_id', $measurementId) }}" placeholder="G-XXXXXXXXXX" autocomplete="off" spellcheck="false" class="{{ $input }} font-mono sm:max-w-xs">
                @error('ga_measurement_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                <p class="mt-1.5 text-xs text-gray-500">
                    GA4 › Admin › Flux de données › Web. Laissez vide pour désactiver le suivi.
                    @if (! $measurementId && $envMeasurementId)
                        Valeur actuelle issue du fichier <code>.env</code> : <code>{{ $envMeasurementId }}</code>.
                    @endif
                </p>
            </div>
        </section>

        {{-- Rapports dans le back office --}}
        <section class="rounded-xl border border-gray-200 bg-white p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-gray-900">Google Analytics — statistiques dans le back office</h2>
                    <p class="mt-1 text-sm text-gray-500">Lecture des rapports via l’API GA4 Data, avec un compte de service Google en lecture seule.</p>
                </div>
                @include('admin.partials.state', ['active' => $reportingActive])
            </div>

            <details class="mt-4 rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600" @if (! $reportingActive) open @endif>
                <summary class="cursor-pointer font-medium text-gray-800">Comment obtenir ces informations ?</summary>
                <ol class="mt-3 list-decimal space-y-1.5 ps-5">
                    <li>Dans <a href="https://console.cloud.google.com/" target="_blank" rel="noopener" class="text-primary-700 hover:underline">Google Cloud Console</a>, créez (ou choisissez) un projet et activez l’API <strong>Google Analytics Data API</strong>.</li>
                    <li>IAM et administration › Comptes de service : créez un compte de service, puis Clés › Ajouter une clé › <strong>JSON</strong>. Un fichier est téléchargé.</li>
                    <li>Dans Google Analytics : Admin › <strong>Gestion des accès à la propriété</strong> › ajoutez l’email du compte de service avec le rôle <strong>Lecteur</strong>.</li>
                    <li>Admin › Détails de la propriété : copiez l’<strong>ID de la propriété</strong> (un nombre, ex. 412345678).</li>
                </ol>
            </details>

            <div class="mt-5 space-y-5">
                <div>
                    <label for="ga_property_id" class="mb-1.5 block text-sm font-medium text-gray-700">ID de la propriété GA4</label>
                    <input id="ga_property_id" name="ga_property_id" value="{{ old('ga_property_id', $propertyId) }}" placeholder="412345678" inputmode="numeric" autocomplete="off" class="{{ $input }} font-mono sm:max-w-xs">
                    @error('ga_property_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <p class="mb-1.5 block text-sm font-medium text-gray-700">Clé du compte de service (JSON)</p>
                    @if ($serviceAccountEmail)
                        <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm">
                            <span class="text-emerald-800">Clé enregistrée (chiffrée) pour <code class="break-all">{{ $serviceAccountEmail }}</code></span>
                            <label class="flex items-center gap-2 text-gray-600">
                                <input type="checkbox" name="remove_credentials" value="1" class="h-4 w-4 rounded border-gray-300 accent-red-500">
                                Supprimer la clé
                            </label>
                        </div>
                        <p class="mb-2 text-xs text-gray-500">Pour la remplacer, importez ou collez une nouvelle clé ci-dessous.</p>
                    @endif
                    <input type="file" name="ga_credentials_file" accept=".json,application/json" aria-label="Importer le fichier JSON"
                           class="block w-full text-sm text-gray-600 file:me-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200">
                    <p class="my-2 text-center text-xs text-gray-500">ou</p>
                    <textarea id="ga_credentials" name="ga_credentials" rows="4" placeholder='{"type": "service_account", "project_id": "…", "private_key": "…", "client_email": "…"}' spellcheck="false" aria-label="Coller le contenu JSON"
                              class="{{ $input }} font-mono text-xs"></textarea>
                    @error('ga_credentials') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('ga_credentials_file') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-lg bg-primary-700 px-5 py-2 text-sm font-semibold text-white hover:bg-primary-800">Enregistrer</button>
            @if ($reportingActive)
                <button type="submit" form="test-analytics" class="rounded-lg border border-gray-200 bg-white px-5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Tester la connexion</button>
            @endif
        </div>
    </form>

    <form id="test-analytics" method="POST" action="{{ route('admin.settings.test-analytics') }}" class="hidden">@csrf</form>
    <form id="test-telegram" method="POST" action="{{ route('admin.settings.test-telegram') }}" class="hidden">@csrf</form>
    <form id="detect-telegram" method="POST" action="{{ route('admin.settings.detect-telegram') }}" class="hidden">@csrf</form>
@endsection
