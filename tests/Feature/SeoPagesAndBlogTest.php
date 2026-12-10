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
        $this->get('/')->assertSee(SeoPages::url('vote'))->assertSee(SeoPages::url('boutique'));

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        foreach ($this->locales() as $locale) {
            $sitemap->assertSee(SeoPages::url('avocatique-x', $locale));
        }
    }

    public function test_empty_blog_is_hidden_from_navigation_and_sitemap(): void
    {
        $blogLoc = '<loc>'.route('blog.index').'</loc>';

        $this->get('/')->assertDontSee('href="'.route('blog.index').'"', false);
        $this->get('/sitemap.xml')->assertDontSee($blogLoc, false);
        $this->get('/blog')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->makePost();

        $this->get('/')->assertSee('href="'.route('blog.index').'"', false);
        $this->get('/sitemap.xml')->assertSee($blogLoc, false);
        $this->get('/blog')->assertDontSee('noindex', false);
    }

    // ── Blog public ──────────────────────────────────────────

    public function test_published_posts_are_listed_and_readable(): void
    {
        $post = $this->makePost();

        $this->get('/blog')->assertOk()->assertSee('Organiser un vote en ligne');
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

        $this->get('/blog/brouillon')->assertNotFound();
        $this->get('/blog/programme')->assertNotFound();
        $this->get('/blog/en-arabe')->assertNotFound();
        if (in_array('ar', $this->locales(), true)) {
            $this->get('/ar/blog/en-arabe')->assertOk();
        }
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

        $this->get($post->url())->assertSee('href="'.route('ar.blog.index').'"', false);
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
}
