<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\DemoRequestController;
use App\Mail\DemoRequestReceived;
use App\Models\DemoRequest;
use App\Support\Locales;
use App\Support\SeoPages;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

// Pages publiques, déclinées par langue : arabe à la racine, français sous /fr
// (noms de routes « home », « fr.home », etc. — voir App\Support\Locales).
foreach (Locales::SUPPORTED as $data) {
    Route::prefix($data['prefix'])
        ->name($data['prefix'] === '' ? '' : $data['prefix'].'.')
        ->group(function () {
            Route::get('/', fn() => view('welcome'))->name('home');
            Route::get('/a-propos', fn() => view('about'))->name('about');

            // Pages légales
            Route::get('/mentions-legales',          fn() => view(Locales::view('legal.mentions')))->name('legal.mentions');
            Route::get('/conditions-utilisation',    fn() => view(Locales::view('legal.cgu')))->name('legal.cgu');
            Route::get('/politique-confidentialite', fn() => view(Locales::view('legal.privacy')))->name('legal.privacy');
            Route::get('/securite',                  fn() => view(Locales::view('legal.security')))->name('legal.security');
            Route::get('/rgpd',                      fn() => view(Locales::view('legal.rgpd')))->name('legal.rgpd');

            // Pages produit (référencement) : contenu dans lang/{locale}/pages.php
            foreach (SeoPages::PAGES as $key => $page) {
                Route::get('/'.$page['slug'], fn () => view('pages.show', [
                    'key'  => $key,
                    'page' => SeoPages::content($key),
                    'icon' => $page['icon'],
                ]))->name("pages.{$key}");
            }

            // Guide de l'électeur (vidéo), sous la page Vote électronique : lang/{locale}/vote_guide.php
            Route::get('/'.SeoPages::PAGES['vote']['slug'].'/comment-voter', fn () => view('pages.vote-guide', [
                'guide' => trans('vote_guide'),
            ]))->name('pages.vote.guide');

            // Suivi du dépouillement : décompte personnel des voix d'un candidat, gardé dans le
            // navigateur du visiteur (rien n'est envoyé ni publié). Ouvert tant que la rubrique
            // Candidats est activée et qu'au moins un candidat est publié ; élection du bâtonnier seulement.
            Route::get('/suivi-depouillement', function () {
                abort_unless(\App\Models\Candidate::voteCounterAvailable(), 404);
                $decks = \App\Models\Candidate::grouped();
                abort_if($decks->isEmpty(), 404);

                return view('pages.vote-counter', ['decks' => $decks]);
            })->name('vote.counter');

            // Mémoire du Barreau : galerie des anciens Bâtonniers (gérée dans le back office).
            Route::get('/memoire-du-barreau', function () {
                $presidents = \App\Support\HeritageShow::presidents();
                abort_if($presidents->isEmpty(), 404);

                return view('pages.heritage', ['presidents' => $presidents]);
            })->name('heritage');

            // Blog
            Route::get('/blog',[BlogController::class, 'index'])->name('blog.index');
            Route::get('/blog/{slug}', [BlogController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('blog.show');
        });
}

// Anciennes adresses arabes (/ar/…, avant le passage de l'arabe à la racine) : redirection
// permanente vers la même page à la racine, pour les liens et le référencement existants.
Route::get('/'.Locales::LEGACY_PREFIX.'/{path?}', function (?string $path = null) {
    $query = request()->getQueryString();

    return redirect('/'.ltrim((string) $path, '/').($query ? '?'.$query : ''), 301);
})->where('path', '.*');

Route::post('/demo-request', [DemoRequestController::class, 'store'])
    ->middleware('throttle:public-forms')
    ->name('demo.store');

Route::post('/contact', [App\Http\Controllers\ContactController::class, 'store'])
    ->middleware('throttle:public-forms')
    ->name('contact.store');

// Back office (non indexé : voir robots.txt)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [Admin\AuthController::class, 'create'])->name('login');
        Route::post('/login', [Admin\AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
        // Double authentification : code de l'application, après le mot de passe.
        Route::get('/login/code', [Admin\TwoFactorController::class, 'challenge'])->name('two-factor');
        Route::post('/login/code', [Admin\TwoFactorController::class, 'verify'])->middleware('throttle:10,1')->name('two-factor.verify');
    });

    // auth.session : un changement de mot de passe ferme les autres sessions ouvertes.
    Route::middleware(['auth', 'auth.session', 'admin'])->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'destroy'])->name('logout');

        // Mot de passe redemandé avant les écrans sensibles (comptes, paramètres) : une session
        // laissée ouverte ou volée ne suffit pas à créer un administrateur ni à détourner les leads.
        Route::get('/confirmer-mot-de-passe', [Admin\AuthController::class, 'confirmPassword'])->name('password.confirm');
        Route::post('/confirmer-mot-de-passe', [Admin\AuthController::class, 'storeConfirmedPassword'])
            ->middleware('throttle:10,1')->name('password.confirm.store');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('/demandes-demo/export', [Admin\DemoRequestController::class, 'export'])->name('demo-requests.export');
        Route::post('/demandes-demo/{demoRequest}/notes', [Admin\DemoRequestController::class, 'storeNote'])->name('demo-requests.notes.store');
        Route::put('/demandes-demo/{demoRequest}/relance', [Admin\DemoRequestController::class, 'followUp'])->name('demo-requests.follow-up');
        Route::resource('demandes-demo', Admin\DemoRequestController::class)
            ->only(['index', 'show', 'update', 'destroy'])
            ->parameters(['demandes-demo' => 'demoRequest'])
            ->names('demo-requests');

        Route::resource('messages', Admin\ContactMessageController::class)
            ->only(['index', 'show', 'update', 'destroy'])
            ->parameters(['messages' => 'contactMessage'])
            ->names('contact-messages');

        Route::middleware('password.confirm:admin.password.confirm')->group(function () {
            Route::put('/utilisateurs/{user}/resultats', [Admin\UserController::class, 'resultsAccess'])
                ->middleware('can:manage-results')->name('users.results-access');
            Route::put('/utilisateurs/{user}/comptes', [Admin\UserController::class, 'usersAccess'])
                ->middleware('can:manage-users')->name('users.users-access');
            Route::get('/utilisateurs', [Admin\UserController::class, 'index'])->name('users.index');
            // Créer ou supprimer un administrateur : réservé au droit « administrateurs ».
            Route::post('/utilisateurs', [Admin\UserController::class, 'store'])
                ->middleware('can:manage-users')->name('users.store');
            Route::delete('/utilisateurs/{user}', [Admin\UserController::class, 'destroy'])
                ->middleware('can:manage-users')->name('users.destroy');

            Route::get('/parametres', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('/parametres', [Admin\SettingsController::class, 'update'])->name('settings.update');
            Route::put('/parametres/coordonnees', [Admin\SettingsController::class, 'updateSite'])->name('settings.site');
            Route::post('/parametres/telegram-chat', [Admin\SettingsController::class, 'detectTelegramChat'])
                ->middleware('throttle:10,1')->name('settings.detect-telegram');
        });

        Route::get('/statistiques', Admin\AnalyticsController::class)->name('analytics');

        Route::post('/parametres/test-analytics', [Admin\SettingsController::class, 'testAnalytics'])
            ->middleware('throttle:10,1')->name('settings.test-analytics');
        Route::post('/parametres/test-telegram', [Admin\SettingsController::class, 'testTelegram'])
            ->middleware('throttle:10,1')->name('settings.test-telegram');

        Route::put('/candidats/reglages', [Admin\CandidateController::class, 'settings'])->name('candidates.settings');
        Route::post('/candidats/selection', [Admin\CandidateController::class, 'bulk'])->name('candidates.bulk');
        // Avant la ressource : PUT /candidats/resultats serait sinon lu comme PUT /candidats/{candidate}.
        Route::get('/candidats/resultats', [Admin\CandidateResultsController::class, 'results'])->name('candidates.results');
        // Écriture réservée au droit « résultats » ; essais de mot de passe limités.
        Route::put('/candidats/resultats', [Admin\CandidateResultsController::class, 'saveResults'])
            ->middleware(['can:manage-results', 'throttle:20,1'])->name('candidates.results.save');
        Route::get('/candidats/resultats/modele', [Admin\CandidateResultsController::class, 'resultsTemplate'])->name('candidates.results.template');
        Route::post('/candidats/resultats/import', [Admin\CandidateResultsController::class, 'importResults'])
            ->middleware('can:manage-results')->name('candidates.results.import');
        Route::get('/candidats/import', [Admin\CandidateImportController::class, 'show'])->name('candidates.import');
        Route::get('/candidats/import/modele', [Admin\CandidateImportController::class, 'template'])->name('candidates.import.template');
        Route::post('/candidats/import', [Admin\CandidateImportController::class, 'import'])->name('candidates.import.store');
        Route::post('/candidats/import/photos', Admin\CandidatePhotoImportController::class)->name('candidates.import.photos');
        Route::get('/candidats/categories', [Admin\CouncilCategoryController::class, 'index'])->name('council-categories.index');
        Route::post('/candidats/categories', [Admin\CouncilCategoryController::class, 'store'])->name('council-categories.store');
        Route::put('/candidats/categories/{councilCategory}', [Admin\CouncilCategoryController::class, 'update'])->name('council-categories.update');
        Route::delete('/candidats/categories/{councilCategory}', [Admin\CouncilCategoryController::class, 'destroy'])->name('council-categories.destroy');
        Route::resource('candidats', Admin\CandidateController::class)
            ->except(['show'])
            ->parameters(['candidats' => 'candidate'])
            ->names('candidates');

        // Anciens Bâtonniers (« Mémoire du Barreau ») : la galerie et les réglages de sa présentation.
        // Routes fixes avant la ressource : /anciens-batonniers/presentation serait sinon lu comme {president}.
        Route::get('/anciens-batonniers/presentation', [Admin\PastPresidentController::class, 'editSettings'])->name('heritage.settings');
        Route::put('/anciens-batonniers/presentation', [Admin\PastPresidentController::class, 'updateSettings'])->name('heritage.settings.update');
        Route::post('/anciens-batonniers/trier', [Admin\PastPresidentController::class, 'sortChronologically'])->name('heritage.sort');
        Route::post('/anciens-batonniers/{president}/deplacer', [Admin\PastPresidentController::class, 'move'])->name('heritage.move');
        Route::put('/anciens-batonniers/{president}/statut', [Admin\PastPresidentController::class, 'toggle'])->name('heritage.toggle');
        Route::resource('anciens-batonniers', Admin\PastPresidentController::class)
            ->except(['show'])
            ->parameters(['anciens-batonniers' => 'president'])
            ->names('heritage');

        Route::get('/articles/{post}/apercu',[Admin\PostController::class, 'preview'])->name('posts.preview');
        Route::resource('articles', Admin\PostController::class)
            ->except(['show'])
            ->parameters(['articles' => 'post'])
            ->names('posts');

        Route::get('/profil', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profil/double-authentification', [Admin\TwoFactorController::class, 'enable'])->middleware('throttle:10,1')->name('two-factor.enable');
        Route::post('/profil/double-authentification/confirmer', [Admin\TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('two-factor.confirm');
        Route::post('/profil/double-authentification/annuler', [Admin\TwoFactorController::class, 'cancel'])->name('two-factor.cancel');
        Route::delete('/profil/double-authentification', [Admin\TwoFactorController::class, 'disable'])->middleware('throttle:10,1')->name('two-factor.disable');
        Route::post('/profil/double-authentification/codes', [Admin\TwoFactorController::class, 'recoveryCodes'])->middleware('throttle:10,1')->name('two-factor.recovery-codes');
    });
});

// SEO — sitemap & robots (dynamiques : le domaine suit APP_URL automatiquement)
Route::get('/sitemap.xml', function () {
    // Pages publiques indexables, avec priorité et fréquence de mise à jour.
    $pages = [
        ['route' => 'home',            'priority' => '1.0', 'changefreq' => 'weekly'],
        ['route' => 'about',           'priority' => '0.7', 'changefreq' => 'monthly'],
        ['route' => 'legal.mentions',  'priority' => '0.3', 'changefreq' => 'yearly'],
        ['route' => 'legal.cgu',       'priority' => '0.3', 'changefreq' => 'yearly'],
        ['route' => 'legal.privacy',   'priority' => '0.3', 'changefreq' => 'yearly'],
        ['route' => 'legal.security',  'priority' => '0.3', 'changefreq' => 'yearly'],
        ['route' => 'legal.rgpd',      'priority' => '0.3', 'changefreq' => 'yearly'],
        ['route' => 'blog.index',      'priority' => '0.6', 'changefreq' => 'weekly'],
        ...array_map(fn ($key) => ['route' => "pages.{$key}", 'priority' => '0.8', 'changefreq' => 'monthly'], array_keys(SeoPages::PAGES)),
        ['route' => 'pages.vote.guide', 'priority' => '0.7', 'changefreq' => 'monthly'],
        // Mémoire du Barreau : seulement si une fiche est publiée (sinon 404).
        ...(\App\Support\HeritageShow::isPublic() ? [['route' => 'heritage', 'priority' => '0.6', 'changefreq' => 'yearly']] : []),
    ];

    $lastmod = now()->toDateString();
    $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
    foreach ($pages as $p) {
        // Une entrée par langue, chacune listant ses alternatives (hreflang).
        // Blog encore vide dans une langue : page en noindex, donc absente du sitemap.
        $locales = array_filter(
            array_keys(Locales::SUPPORTED),
            fn ($code) => $p['route'] !== 'blog.index' || \App\Models\Post::hasPublished($code),
        );
        $alternates = '';
        foreach ($locales as $alt) {
            $alternates .= '    <xhtml:link rel="alternate" hreflang="' . $alt . '" href="'
                . htmlspecialchars(Locales::route($p['route'], [], $alt), ENT_XML1) . '"/>' . "\n";
        }
        foreach ($locales as $locale) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars(Locales::route($p['route'], [], $locale), ENT_XML1) . "</loc>\n";
            $xml .= $alternates;
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "    <changefreq>{$p['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$p['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }
    }
    // Articles publiés : une seule langue chacun, date de dernière modification réelle.
    foreach (\App\Models\Post::published()->latest('published_at')->get(['slug', 'locale', 'updated_at']) as $post) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>' . htmlspecialchars($post->url(), ENT_XML1) . "</loc>\n";
        $xml .= '    <lastmod>' . $post->updated_at->toDateString() . "</lastmod>\n";
        $xml .= "    <changefreq>monthly</changefreq>\n";
        $xml .= "    <priority>0.6</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml']);
})->name('sitemap');

Route::get('/robots.txt', function () {
    $content = "User-agent: *\nAllow: /\nDisallow: /admin\n\nSitemap: " . route('sitemap') . "\n";

    return response($content, 200, ['Content-Type' => 'text/plain']);
})->name('robots');

// Prévisualisation email (dev uniquement)
if (app()->environment('local')) {
    Route::get('/preview/email-demo', function () {
        // Exemple non enregistré si la base est vide (DemoRequest n'a pas de factory).
        $demo = DemoRequest::latest()->first() ?? new DemoRequest([
            'name' => 'Ahmed Benali', 'email' => 'ahmed@exemple.ma', 'phone' => '+212 6 00 00 00 00',
            'company' => 'Cabinet Exemple', 'product' => 'avocatique-x', 'message' => 'Exemple de message.',
        ]);
        return new DemoRequestReceived($demo);
    });
}
