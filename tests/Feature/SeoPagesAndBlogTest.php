<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Support\SeoPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoPagesAndBlogTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(array $attributes = []): Post
    {
        return Post::create([
            'locale' => 'fr', 'title' => 'Organiser un vote en ligne', 'slug' => 'organiser-un-vote-en-ligne',
            'body' => "## Intertitre\n\nTexte.", 'published_at' => now()->subDay(), ...$attributes,
        ]);
    }

    // ── Pages solution ───────────────────────────────────────

    public function test_every_solution_page_renders_in_both_languages_with_structured_data(): void
    {
        foreach (array_keys(SeoPages::PAGES) as $key) {
            foreach ($this->locales() as $locale) {
                $page = SeoPages::content($key, $locale);
                $this->assertNotEmpty($page['h1'] ?? null, "Contenu manquant : {$locale}/{$key}");

                $response = $this->get(SeoPages::url($key, $locale))
                    ->assertOk()
                    ->assertSee('<title>'.e($page['title']).' — Digiverse</title>', false)
                    ->assertSee('"@type":"FAQPage"', false);
                foreach (array_diff($this->locales(), [$locale]) as $other) {
                    $response->assertSee('hreflang="'.$other.'"', false);
                }
            }
        }
    }

    public function test_solution_pages_have_search_friendly_lengths(): void
    {
        foreach ($this->locales() as $locale) {
            foreach (array_keys(SeoPages::PAGES) as $key) {
                $page = SeoPages::content($key, $locale);
                $this->assertLessThanOrEqual(62, mb_strlen($page['title'].' — Digiverse'), "Titre trop long : {$locale}/{$key}");
                $this->assertLessThanOrEqual(155, mb_strlen($page['description']), "Description trop longue : {$locale}/{$key}");
            }
        }
    }

    public function test_home_links_to_solution_pages_and_sitemap_lists_them(): void
    {
        $this->get('/fr')->assertSee(SeoPages::url('vote'))->assertSee(SeoPages::url('boutique'));

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        foreach ($this->locales() as $locale) {
            $sitemap->assertSee(SeoPages::url('avocatique-x', $locale));
        }
    }

    public function test_voter_guide_renders_its_video_in_each_language_and_is_linked(): void
    {
        foreach ($this->locales() as $locale) {
            $guide = trans('vote_guide', [], $locale);
            $url = \App\Support\Locales::route('pages.vote.guide', [], $locale);

            $this->assertLessThanOrEqual(62, mb_strlen($guide['title'].' — Digiverse'), "Titre trop long : {$locale}");
            $this->assertLessThanOrEqual(155, mb_strlen($guide['description']), "Description trop longue : {$locale}");
            $this->assertFileExists(public_path('assets/videos/'.$guide['video']['file'].'.mp4'));
            $this->assertFileExists(public_path('assets/videos/'.$guide['video']['file'].'.jpg'));

            // Vidéo affichée : sur la page du guide, et par les cartes de l'accueil et de la page Vote.
            $this->get($url)
                ->assertOk()
                ->assertSee(e($guide['h1']), false)
                ->assertSee('assets/videos/'.$guide['video']['file'].'.mp4')
                ->assertSee('"@type":"VideoObject"', false)
                ->assertSee('"@type":"FAQPage"', false);
            $this->get(SeoPages::url('vote', $locale))->assertSee($url)->assertSee(__('Comment voter : le parcours de l’électeur en vidéo', [], $locale));
            $this->get(\App\Support\Locales::route('home', [], $locale))->assertSee($url)->assertSee($guide['video']['file'].'.jpg');
            $this->get('/sitemap.xml')->assertSee($url);

            // Masquée (config site.vote_guide_video) : la page reste en ligne et liée depuis le menu,
            // sans la vidéo ni les cartes qui y mènent.
            config(['site.vote_guide_video' => false]);
            $this->get($url)
                ->assertOk()
                ->assertDontSee('assets/videos/'.$guide['video']['file'].'.mp4')
                ->assertDontSee('"@type":"VideoObject"', false);
            $this->get(SeoPages::url('vote', $locale))->assertSee($url)->assertDontSee(__('Comment voter : le parcours de l’électeur en vidéo', [], $locale));
            $this->get(\App\Support\Locales::route('home', [], $locale))->assertSee($url)->assertDontSee($guide['video']['file'].'.jpg');
            config(['site.vote_guide_video' => true]);
        }

        // Le guide est lié depuis le menu sur toutes les pages, mais sa carte vidéo
        // n'apparaît pas sur les pages des autres produits.
        $this->get(SeoPages::url('hotel-os', 'fr'))
            ->assertSee(\App\Support\Locales::route('pages.vote.guide', [], 'fr'))
            ->assertDontSee(trans('vote_guide', [], 'fr')['video']['file'].'.jpg');
    }

    public function test_empty_blog_is_hidden_from_navigation_and_sitemap(): void
    {
        $blogLoc = '<loc>'.route('fr.blog.index').'</loc>';

        $this->get('/fr')->assertDontSee('href="'.route('fr.blog.index').'"', false);
        $this->get('/sitemap.xml')->assertDontSee($blogLoc, false);
        $this->get('/fr/blog')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->makePost();

        $this->get('/fr')->assertSee('href="'.route('fr.blog.index').'"', false);
        $this->get('/sitemap.xml')->assertSee($blogLoc, false);
        $this->get('/fr/blog')->assertDontSee('noindex', false);
    }

    // ── Blog public ──────────────────────────────────────────

    public function test_published_posts_are_listed_and_readable(): void
    {
        $post = $this->makePost();

        $this->get('/fr/blog')->assertOk()->assertSee('Organiser un vote en ligne');
        $this->get($post->url())
            ->assertOk()
            ->assertSee('<h2>Intertitre</h2>', false)
            ->assertSee('"@type":"BlogPosting"', false);
        $this->get('/sitemap.xml')->assertSee($post->url());
    }

    public function test_drafts_scheduled_and_other_language_posts_are_hidden(): void
    {
        $this->makePost(['slug' => 'brouillon', 'published_at' => null]);
        $this->makePost(['slug' => 'programme', 'published_at' => now()->addWeek()]);
        $this->makePost(['slug' => 'en-arabe', 'locale' => 'ar']);

        $this->get('/fr/blog/brouillon')->assertNotFound();
        $this->get('/fr/blog/programme')->assertNotFound();
        $this->get('/blog/brouillon')->assertNotFound();
        $this->get('/blog/en-arabe')->assertOk();
        // Article d'une autre langue (ancien lien) : redirigé vers son adresse.
        $this->get('/fr/blog/en-arabe')->assertRedirect('/blog/en-arabe')->assertStatus(301);
        $this->get('/sitemap.xml')->assertDontSee('brouillon')->assertDontSee('programme');
    }

    public function test_markdown_is_rendered_safely(): void
    {
        $post = $this->makePost(['body' => "Texte\n\n<script>alert(1)</script>\n\n[piège](javascript:alert(1))"]);

        $this->get($post->url())->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('javascript:alert', false);
    }

    public function test_language_switch_on_a_post_points_to_the_other_blog(): void
    {
        $this->requiresArabic();
        $post = $this->makePost();

        $this->get($post->url())->assertSee('href="'.route('blog.index').'"', false);
    }

    // ── Back office ──────────────────────────────────────────

    public function test_admin_can_write_preview_and_publish_a_post(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.posts.store'), [
            'locale' => 'fr', 'title' => 'Vote : sécuriser un scrutin', 'body' => 'Contenu', 'status' => 'draft',
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        $this->assertSame('vote-securiser-un-scrutin', $post->slug);
        $this->assertNull($post->published_at);
        $this->get($post->url())->assertNotFound();

        $this->actingAs($admin)->get(route('admin.posts.preview', $post))->assertOk()->assertSee('noindex', false);

        $this->actingAs($admin)->put(route('admin.posts.update', $post), [
            'locale' => 'fr', 'title' => $post->title, 'slug' => $post->slug, 'body' => 'Contenu', 'status' => 'published',
        ])->assertSessionHasNoErrors();
        $this->get($post->fresh()->url())->assertOk();
    }

    public function test_arabic_title_gets_a_latin_slug_and_slugs_are_unique_per_language(): void
    {
        $this->requiresArabic();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.posts.store'), [
            'locale' => 'ar', 'title' => 'كيف نقلل المرتجعات', 'body' => 'نص', 'status' => 'draft',
        ])->assertSessionHasNoErrors();
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', Post::where('locale', 'ar')->value('slug'));

        $this->makePost(['slug' => 'meme-adresse']);
        $this->actingAs($admin)->post(route('admin.posts.store'), [
            'locale' => 'fr', 'title' => 'Autre', 'slug' => 'meme-adresse', 'body' => 'x', 'status' => 'draft',
        ])->assertSessionHasErrors('slug');
        $this->actingAs($admin)->post(route('admin.posts.store'), [
            'locale' => 'ar', 'title' => 'آخر', 'slug' => 'meme-adresse', 'body' => 'x', 'status' => 'draft',
        ])->assertSessionHasNoErrors();
    }

    // ── Arabe, langue par défaut ─────────────────────────────

    public function test_arabic_is_served_at_the_root_and_french_under_fr(): void
    {
        $this->get('/')->assertOk()->assertSee('<html lang="ar" dir="rtl"', false)
            ->assertSee('hreflang="x-default" href="'.route('home').'"', false);
        $this->get('/fr')->assertOk()->assertSee('<html lang="fr" dir="ltr"', false)
            ->assertSee('href="#demo"', false); // ancres de l'accueil français restées locales
        $this->get(route('fr.about'))->assertOk()->assertSee('lang="fr"', false);
    }

    public function test_old_arabic_addresses_redirect_permanently_to_the_root(): void
    {
        $this->get('/ar')->assertStatus(301)->assertRedirect('/');
        $this->get('/ar/a-propos')->assertStatus(301)->assertRedirect('/a-propos');
        $this->get('/ar/blog?page=2')->assertStatus(301)->assertRedirect('/blog?page=2');
    }

    public function test_the_back_office_stays_in_french(): void
    {
        $admin = \App\Models\User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.posts.create'))->assertOk()->assertSee('<html lang="fr"', false);
        // Article arabe invalide : messages de validation en français malgré « locale=ar ».
        $this->actingAs($admin)->from(route('admin.posts.create'))->followingRedirects()
            ->post(route('admin.posts.store'), ['locale' => 'ar', 'title' => '', 'body' => '', 'status' => 'draft'])
            ->assertSee('est obligatoire');
    }
}
