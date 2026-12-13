@php
    $unreadMessages = \App\Models\ContactMessage::whereNull('archived_at')->unread()->count();
    $newDemos = \App\Models\DemoRequest::where('status', 'new')->count();
    $dueFollowUps = \App\Models\DemoRequest::followUpDue()->count();
    $nav = [
        ['route' => 'admin.dashboard',               'match' => 'admin.dashboard',          'label' => 'Tableau de bord',  'badge' => null,
         'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['route' => 'admin.demo-requests.index',     'match' => 'admin.demo-requests.*',    'label' => 'Demandes de démo', 'badge' => $newDemos, 'alert' => $dueFollowUps,
         'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
        ['route' => 'admin.contact-messages.index',  'match' => 'admin.contact-messages.*', 'label' => 'Messages',         'badge' => $unreadMessages,
         'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
        ['route' => 'admin.analytics',               'match' => 'admin.analytics',          'label' => 'Statistiques du site', 'badge' => null,
         'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ['route' => 'admin.users.index',             'match' => 'admin.users.*',            'label' => 'Administrateurs',  'badge' => null,
         'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
        ['route' => 'admin.candidates.index',        'match' => ['admin.candidates.*', 'admin.council-categories.*'],     'label' => 'Candidats',        'badge' => null,
         'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
        ['route' => 'admin.heritage.index',          'match' => 'admin.heritage.*',         'label' => 'Anciens Bâtonniers', 'badge' => null,
         'icon' => 'M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm4 3h8v8H8V8zm2 6c.5-1 1.2-1.5 2-1.5s1.5.5 2 1.5m-2-3a1 1 0 100-2 1 1 0 000 2z'],
        ['route' => 'admin.posts.index',             'match' => 'admin.posts.*',            'label' => 'Blog',             'badge' => null,
         'icon' => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z'],
        ['route' => 'admin.settings.edit',           'match' => 'admin.settings.*',         'label' => 'Paramètres',       'badge' => null,
         'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z'],
    ];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · Back office {{ config('site.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/digiverse-icon-64.png') }}">
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-gray-50 text-gray-800 antialiased">
<div class="flex min-h-screen">
    {{-- Barre latérale --}}
    <aside id="admin-sidebar" class="fixed inset-y-0 start-0 z-40 w-72 -translate-x-full transform border-e border-gray-200 bg-white transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
        <div class="flex h-16 items-center gap-3 border-b border-gray-100 px-5">
            <img src="{{ asset('assets/images/digiverse-icon-64.png') }}" alt="" class="h-8 w-8 rounded-lg">
            <div>
                <p class="text-sm font-bold text-gray-900">{{ config('site.name') }}</p>
                <p class="text-xs text-gray-500">Back office</p>
            </div>
        </div>
        <nav class="space-y-1 p-3">
            @foreach ($nav as $item)
                @php $active = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}"
                   @class([
                       'flex items-center gap-2.5 whitespace-nowrap rounded-lg px-3 py-2.5 text-sm font-medium transition',
                       'bg-primary-50 text-primary-700' => $active,
                       'text-gray-600 hover:bg-gray-50 hover:text-gray-900' => ! $active,
                   ])
                   @if ($active) aria-current="page" @endif>
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/></svg>
                    <span class="flex-1 truncate">{{ $item['label'] }}</span>
                    @if (! empty($item['alert']))
                        <span class="shrink-0 rounded-full bg-red-500 px-1.5 py-0.5 text-xs font-semibold text-white" title="{{ $item['alert'] }} relance(s) à faire">{{ $item['alert'] }}</span>
                    @endif
                    @if ($item['badge'])
                        <span class="shrink-0 rounded-full bg-primary-700 px-1.5 py-0.5 text-xs font-semibold text-white" title="{{ $item['badge'] }} nouveau(x)">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="absolute inset-x-0 bottom-0 border-t border-gray-100 p-3">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-gray-500 hover:bg-gray-50 hover:text-gray-900">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                Voir le site
            </a>
        </div>
    </aside>
    <div id="admin-sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-gray-900/40 lg:hidden"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Barre supérieure --}}
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-gray-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button type="button" id="admin-sidebar-toggle" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 lg:hidden" aria-label="Ouvrir le menu" aria-controls="admin-sidebar" aria-expanded="false">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <h1 class="flex-1 truncate text-lg font-semibold text-gray-900">@yield('title')</h1>
            <a href="{{ route('admin.profile.edit') }}" class="hidden items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-gray-600 hover:bg-gray-100 sm:flex">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-700">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                {{ auth()->user()->name }}
            </a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900">Déconnexion</button>
            </form>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            @if (session('status'))
                <div class="mb-6 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->has('user'))
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first('user') }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script @nonce>
    // Menu latéral mobile
    (() => {
        const sidebar = document.getElementById('admin-sidebar');
        const backdrop = document.getElementById('admin-sidebar-backdrop');
        const toggle = document.getElementById('admin-sidebar-toggle');
        const setOpen = (open) => {
            sidebar.classList.toggle('-translate-x-full', !open);
            backdrop.classList.toggle('hidden', !open);
            toggle.setAttribute('aria-expanded', String(open));
        };
        toggle.addEventListener('click', () => setOpen(sidebar.classList.contains('-translate-x-full')));
        backdrop.addEventListener('click', () => setOpen(false));
        document.addEventListener('keydown', (e) => e.key === 'Escape' && setOpen(false));
    })();

    // Pas d'attributs onclick/onchange (bloqués par la CSP) : comportements déclarés en data-*.
    // <select data-autosubmit> : envoie le formulaire dès que le choix change.
    document.querySelectorAll('[data-autosubmit]').forEach((el) => {
        el.addEventListener('change', () => el.form.submit());
    });
    // Copie des codes de secours affichés sur « Mon profil ».
    document.querySelectorAll('[data-copy-recovery-codes]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const codes = [...document.querySelectorAll('[data-recovery-codes] li')].map((l) => l.textContent).join('\n');
            navigator.clipboard.writeText(codes).then(() => { btn.textContent = 'Copiés ✓'; });
        });
    });

    // Confirmation des actions destructives : <form data-confirm="…">
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm(form.dataset.confirm)) e.preventDefault();
        });
    });
</script>
@stack('scripts')
</body>
</html>
