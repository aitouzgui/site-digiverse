<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Connexion · Back office {{ config('site.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/digiverse-icon-64.png') }}">
    @vite('resources/css/app.css')
</head>
<body class="gradient-hero-light flex min-h-screen items-center justify-center px-4 py-12 text-gray-800 antialiased">
    <div class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <img src="{{ asset('assets/images/digiverse-icon-128.png') }}" alt="" class="mx-auto h-14 w-14 rounded-2xl shadow-lg shadow-primary-500/20">
            <h1 class="mt-4 text-2xl font-bold text-gray-900">Back office {{ config('site.name') }}</h1>
            <p class="mt-1 text-sm text-gray-500">Connectez-vous pour gérer les demandes.</p>
        </div>

        <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-5 rounded-2xl border border-gray-100 bg-white p-6 shadow-xl shadow-gray-200/60">
            @csrf
            @error('email')
                <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ $message }}</div>
            @enderror

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200">
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700">Mot de passe</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm focus:border-primary-400 focus:outline-none focus:ring-2 focus:ring-primary-200">
                @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-600">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-gray-300 accent-primary-500">
                Rester connecté
            </label>
            <button type="submit" class="gradient-accent w-full rounded-lg px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-primary-500/25 transition hover:opacity-95">
                Se connecter
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-gray-500">
            <a href="{{ route('home') }}" class="hover:text-gray-600">← Retour au site</a>
        </p>
    </div>
</body>
</html>
