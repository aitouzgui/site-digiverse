<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Confirmez votre mot de passe · Back office {{ config('site.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/digiverse-icon-64.png') }}">
    @vite('resources/css/app.css')
</head>
<body class="gradient-hero-light flex min-h-screen items-center justify-center px-4 py-12 text-gray-800 antialiased">
    <div class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <img src="{{ asset('assets/images/digiverse-icon-128.png') }}" alt="" class="mx-auto h-14 w-14 rounded-2xl shadow-lg shadow-primary-500/20">
            <h1 class="mt-4 text-2xl font-bold text-gray-900">Confirmez votre mot de passe</h1>
            <p class="mt-1 text-sm text-gray-500">Cette page touche aux comptes ou aux paramètres du site. Il ne vous sera plus demandé pendant 30 minutes.</p>
        </div>

        <form method="POST" action="{{ route('admin.password.confirm.store') }}" class="space-y-5 rounded-2xl border border-gray-100 bg-white p-6 shadow-xl shadow-gray-200/60">
            @csrf
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700">Mot de passe</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required autofocus
                       class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200">
                @error('password') <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="gradient-accent w-full rounded-lg px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-primary-500/25 transition hover:opacity-95">
                Confirmer
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-gray-500">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-gray-600">← Revenir au tableau de bord</a>
        </p>
    </div>
</body>
</html>
