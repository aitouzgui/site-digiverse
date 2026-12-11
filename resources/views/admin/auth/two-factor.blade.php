<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Code de vérification · Back office {{ config('site.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/digiverse-icon-64.png') }}">
    @vite('resources/css/app.css')
</head>
<body class="gradient-hero-light flex min-h-screen items-center justify-center px-4 py-12 text-gray-800 antialiased">
    @php
        $recovery = $errors->has('recovery_code') || old('recovery_code');
        $input = 'w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200';
    @endphp
    <div class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <img src="{{ asset('assets/images/digiverse-icon-128.png') }}" alt="" class="mx-auto h-14 w-14 rounded-2xl shadow-lg shadow-primary-500/20">
            <h1 class="mt-4 text-2xl font-bold text-gray-900">Code de vérification</h1>
            <p class="mt-1 text-sm text-gray-500" data-tf-hint>{{ $recovery ? 'Saisissez un de vos codes de secours.' : 'Saisissez le code à 6 chiffres affiché par votre application d’authentification.' }}</p>
        </div>

        <form method="POST" action="{{ route('admin.two-factor.verify') }}" class="space-y-5 rounded-2xl border border-gray-100 bg-white p-6 shadow-xl shadow-gray-200/60">
            @csrf
            <div data-tf-panel="code" @if ($recovery) hidden @endif>
                <label for="code" class="mb-1.5 block text-sm font-medium text-gray-700">Code</label>
                <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7"
                       @unless ($recovery) required autofocus @endunless
                       class="{{ $input }} text-center font-mono text-lg tracking-[0.4em]">
                @error('code') <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p> @enderror
            </div>
            <div data-tf-panel="recovery" @unless ($recovery) hidden @endunless>
                <label for="recovery_code" class="mb-1.5 block text-sm font-medium text-gray-700">Code de secours</label>
                <input id="recovery_code" name="recovery_code" autocomplete="off" placeholder="xxxxx-xxxxx" value="{{ old('recovery_code') }}"
                       @if ($recovery) required autofocus @endif
                       class="{{ $input }} font-mono">
                @error('recovery_code') <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="gradient-accent w-full rounded-lg px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-primary-500/25 transition hover:opacity-95">
                Vérifier
            </button>
            <button type="button" data-tf-toggle class="w-full text-center text-sm font-medium text-primary-700 hover:underline">
                {{ $recovery ? 'Utiliser le code de l’application' : 'Téléphone indisponible ? Utiliser un code de secours' }}
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-gray-500">
            <a href="{{ route('admin.login') }}" class="hover:text-gray-600">← Revenir à la connexion</a>
        </p>
    </div>
    <script @nonce>
        // Bascule code de l'application / code de secours (un seul champ envoyé à la fois).
        document.querySelector('[data-tf-toggle]').addEventListener('click', function () {
            var code = document.querySelector('[data-tf-panel="code"]'), recovery = document.querySelector('[data-tf-panel="recovery"]');
            var toRecovery = recovery.hidden;
            code.hidden = toRecovery; recovery.hidden = ! toRecovery;
            var on = (toRecovery ? recovery : code).querySelector('input'), off = (toRecovery ? code : recovery).querySelector('input');
            off.required = false; off.value = ''; on.required = true; on.focus();
            this.textContent = toRecovery ? 'Utiliser le code de l’application' : 'Téléphone indisponible ? Utiliser un code de secours';
            document.querySelector('[data-tf-hint]').textContent = toRecovery ? 'Saisissez un de vos codes de secours.' : 'Saisissez le code à 6 chiffres affiché par votre application d’authentification.';
        });
    </script>
</body>
</html>
