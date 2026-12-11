@extends('admin.layout')

@section('title', 'Mon profil')

@section('content')
    @php $user = auth()->user(); @endphp

    <form method="POST" action="{{ route('admin.profile.update') }}" class="max-w-xl space-y-6 rounded-xl border border-gray-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            <h2 class="font-semibold text-gray-900">Informations</h2>
            @foreach ([['name', 'Nom', 'text', 'name'], ['email', 'Email', 'email', 'email']] as [$field, $label, $type, $autocomplete])
                <div>
                    <label for="{{ $field }}" class="mb-1.5 block text-sm font-medium text-gray-700">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" required value="{{ old($field, $user->$field) }}"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200">
                    @error($field) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>

        <div class="space-y-4 border-t border-gray-100 pt-6">
            <div>
                <h2 class="font-semibold text-gray-900">Mot de passe</h2>
                <p class="text-sm text-gray-500">Laissez vide pour conserver le mot de passe actuel. Le mot de passe actuel est demandé pour changer d’email ou de mot de passe.</p>
            </div>
            @foreach ([
                ['current_password', 'Mot de passe actuel', 'current-password'],
                ['password', 'Nouveau mot de passe', 'new-password'],
                ['password_confirmation', 'Confirmation', 'new-password'],
            ] as [$field, $label, $autocomplete])
                <div>
                    <label for="{{ $field }}" class="mb-1.5 block text-sm font-medium text-gray-700">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="{{ $autocomplete }}"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200">
                    @error($field) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>

        <button type="submit" class="rounded-lg bg-primary-700 px-5 py-2 text-sm font-semibold text-white hover:bg-primary-800">Enregistrer</button>
    </form>

    {{-- Double authentification (facultative) --}}
    @php
        $field = 'w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
        $pending = filled($user->two_factor_secret) && ! $user->hasTwoFactor();
        $tfErrors = $errors->getBag('twoFactor');
    @endphp
    <section id="double-authentification" class="mt-6 max-w-xl scroll-mt-24 space-y-4 rounded-xl border border-gray-200 bg-white p-6" aria-labelledby="tf-title">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="tf-title" class="font-semibold text-gray-900">Double authentification</h2>
                <p class="text-sm text-gray-500">Après le mot de passe, un code à 6 chiffres de votre application d’authentification (Google Authenticator, Microsoft Authenticator, 1Password…) est demandé à la connexion.</p>
            </div>
            @if ($user->hasTwoFactor())
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>Activée
                </span>
            @else
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-200">Désactivée</span>
            @endif
        </div>

        @if (session('recoveryCodes'))
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4" role="alert">
                <p class="text-sm font-semibold text-amber-900">Codes de secours : notez-les maintenant, ils ne seront plus affichés.</p>
                <p class="mt-1 text-xs text-amber-800">Chacun permet une seule connexion si vous n’avez plus votre téléphone.</p>
                <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1 font-mono text-sm text-gray-900" data-recovery-codes>
                    @foreach (session('recoveryCodes') as $code)<li>{{ $code }}</li>@endforeach
                </ul>
                <button type="button" class="mt-3 rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-semibold text-amber-900 hover:bg-amber-100"
                        data-copy-recovery-codes>Copier les codes</button>
            </div>
        @endif

        @if ($pending)
            {{-- Étape 2 : scanner puis confirmer avec un premier code. --}}
            <ol class="space-y-4 text-sm">
                <li>
                    <p class="font-medium text-gray-900">1. Scannez ce QR code avec votre application</p>
                    <div class="mt-3 flex flex-wrap items-center gap-5">
                        <div class="rounded-lg border border-gray-200 bg-white p-2 [&>svg]:h-44 [&>svg]:w-44" role="img" aria-label="QR code de configuration">
                            {!! \App\Support\Totp::qrSvg(\App\Support\Totp::uri($user->two_factor_secret, $user->email, config('site.name').' Back office')) !!}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs text-gray-500">Ou saisissez cette clé à la main :</p>
                            <p class="mt-1 select-all break-all font-mono text-sm font-semibold tracking-wide text-gray-900">{{ \App\Support\Totp::formatSecret($user->two_factor_secret) }}</p>
                        </div>
                    </div>
                </li>
                <li>
                    <form method="POST" action="{{ route('admin.two-factor.confirm') }}" class="max-w-xs">
                        @csrf
                        <label for="tf-code" class="font-medium text-gray-900">2. Saisissez le code affiché</label>
                        <input id="tf-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" required autofocus
                               class="{{ $field }} mt-2 font-mono tracking-widest">
                        @if ($tfErrors->has('code'))<p class="mt-1 text-xs text-red-600">{{ $tfErrors->first('code') }}</p>@endif
                        <div class="mt-3 flex gap-2">
                            <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Activer</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.two-factor.cancel') }}" class="mt-2">
                        @csrf
                        <button type="submit" class="text-sm text-gray-500 hover:text-gray-900 hover:underline">Annuler</button>
                    </form>
                </li>
            </ol>
        @else
            @if ($user->hasTwoFactor())
                {{-- Une action = un formulaire, avec confirmation : Entrée ne peut plus déclencher la mauvaise. --}}
                <p class="text-xs text-gray-500">Codes de secours restants : {{ count($user->two_factor_recovery_codes ?? []) }} sur 8.</p>
                @foreach ([
                    'codes'   => ['route' => 'admin.two-factor.recovery-codes', 'method' => null, 'label' => 'Générer de nouveaux codes de secours', 'button' => 'Générer', 'confirm' => 'Générer de nouveaux codes de secours ? Les anciens ne fonctionneront plus.', 'danger' => false],
                    'disable' => ['route' => 'admin.two-factor.disable', 'method' => 'DELETE', 'label' => 'Désactiver la double authentification', 'button' => 'Désactiver', 'confirm' => 'Désactiver la double authentification ? Le mot de passe suffira de nouveau pour se connecter.', 'danger' => true],
                ] as $action => $a)
                    @php $tfOpen = ($tfErrors->has('current_password') || $tfErrors->has('code')) && old('tf_action') === $action; @endphp
                    <details class="group rounded-lg border border-gray-200" @if ($tfOpen) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-medium {{ $a['danger'] ? 'text-red-700' : 'text-gray-800' }} [&::-webkit-details-marker]:hidden">
                            {{ $a['label'] }}
                            <svg class="h-4 w-4 shrink-0 text-gray-400 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 9l-7 7-7-7"/></svg>
                        </summary>
                        <form method="POST" action="{{ route($a['route']) }}" data-confirm="{{ $a['confirm'] }}" class="flex flex-wrap items-end gap-2 border-t border-gray-100 px-4 py-3">
                            @csrf
                            @if ($a['method']) @method($a['method']) @endif
                            <input type="hidden" name="tf_action" value="{{ $action }}">
                            <div class="min-w-0 flex-1 basis-48">
                                <label for="tf-password-{{ $action }}" class="mb-1.5 block text-sm font-medium text-gray-700">Mot de passe actuel</label>
                                <input id="tf-password-{{ $action }}" name="current_password" type="password" autocomplete="current-password" required class="{{ $field }}">
                            </div>
                            @if ($action === 'disable')
                                <div class="min-w-0 flex-1 basis-48">
                                    <label for="tf-code-disable" class="mb-1.5 block text-sm font-medium text-gray-700">Code de l’application ou de secours</label>
                                    <input id="tf-code-disable" name="code" autocomplete="one-time-code" required maxlength="32" class="{{ $field }} font-mono">
                                </div>
                            @endif
                            <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold {{ $a['danger'] ? 'border border-red-200 bg-white text-red-700 hover:bg-red-50' : 'bg-primary-700 text-white hover:bg-primary-800' }}">{{ $a['button'] }}</button>
                            @if ($tfOpen)<p class="w-full text-xs text-red-600">{{ $tfErrors->first('current_password') ?: $tfErrors->first('code') }}</p>@endif
                        </form>
                    </details>
                @endforeach
            @else
                <form method="POST" action="{{ route('admin.two-factor.enable') }}" class="space-y-3">
                    @csrf
                    <div class="max-w-xs">
                        <label for="tf-password" class="mb-1.5 block text-sm font-medium text-gray-700">Mot de passe actuel</label>
                        <input id="tf-password" name="current_password" type="password" autocomplete="current-password" required class="{{ $field }}">
                        @if ($tfErrors->has('current_password'))<p class="mt-1 text-xs text-red-600">{{ $tfErrors->first('current_password') }}</p>@endif
                    </div>
                    <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Configurer</button>
                    <p class="text-xs text-gray-500">Vos sessions ouvertes sur d’autres appareils seront fermées.</p>
                </form>
            @endif
        @endif
    </section>
@endsection
