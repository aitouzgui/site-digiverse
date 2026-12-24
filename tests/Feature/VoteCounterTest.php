<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\CouncilCategory;
use App\Models\Setting;
use App\Support\Locales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoteCounterTest extends TestCase
{
    use RefreshDatabase;

    private function candidate(array $attributes = []): Candidate
    {
        return Candidate::create([
            'category' => 'batonnier', 'list' => 'general', 'ballot_order' => 1, 'matricule' => uniqid('M'),
            'name_fr' => 'Nom Exemple', 'name_ar' => 'اسم تجريبي', 'is_published' => true, ...$attributes,
        ]);
    }

    public function test_counter_lists_published_candidates_in_both_languages(): void
    {
        $this->candidate(['name_fr' => 'Maître Visible', 'name_ar' => 'الأستاذ الظاهر']);
        $this->candidate(['name_fr' => 'Brouillon Caché', 'is_published' => false, 'ballot_order' => 2]);

        $this->get(route('fr.vote.counter'))->assertOk()
            ->assertSee('Maître Visible')->assertDontSee('Brouillon Caché')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('digiverse.vote-counter')
            ->assertSee('Fixer le total')->assertSee('id="counter-set"', false);

        $this->get(route('vote.counter'))->assertOk()->assertSee('الأستاذ الظاهر')->assertSee('تتبّع الفرز')->assertSee('تحديد المجموع');
    }

    public function test_counter_never_shows_official_votes(): void
    {
        $this->candidate(['name_fr' => 'Maître Compté', 'votes' => 4321]);

        $this->get(route('fr.vote.counter'))->assertOk()->assertSee('Maître Compté')->assertDontSee('4321');
    }

    public function test_counter_is_unavailable_without_candidates_or_when_section_is_disabled(): void
    {
        $this->get(route('fr.vote.counter'))->assertNotFound();

        $this->candidate();
        Setting::set('candidates_section_enabled', '0');
        $this->get(route('fr.vote.counter'))->assertNotFound();
    }

    public function test_homepage_links_to_the_counter_during_campaign_and_counting(): void
    {
        $this->candidate();
        $url = Locales::route('vote.counter', [], 'fr');

        $this->get('/fr')->assertSee($url);

        // Le lendemain du scrutin : annonce du dépouillement, lien toujours présent.
        Setting::set('candidates_election_date', now()->subDays(2)->toDateString());
        $this->get('/fr')->assertSee('Dépouillement en cours')->assertSee($url);

        $this->get('/sitemap.xml')->assertDontSee($url);
    }

    public function test_counter_and_its_links_are_removed_for_the_council_election(): void
    {
        $council = CouncilCategory::create(['name_fr' => 'Catégorie 1', 'position' => 1]);
        $this->candidate();
        $this->candidate(['category' => 'conseil', 'council_category_id' => $council->id]);
        Setting::set('candidates_category', 'conseil');

        foreach (['ar' => ['/', 'vote.counter'], 'fr' => ['/fr', 'fr.vote.counter']] as $locale => [$home, $route]) {
            $url = Locales::route('vote.counter', [], $locale);
            $this->get(route($route))->assertNotFound();
            $this->get($home)->assertOk()->assertSee('id="candidats"', false)->assertDontSee($url);
        }

        Setting::set('candidates_election_date', now()->subDays(2)->toDateString());
        $this->get('/fr')->assertSee('Dépouillement en cours')->assertDontSee(Locales::route('vote.counter', [], 'fr'));

        // De retour sur l'élection du bâtonnier, le suivi est de nouveau proposé.
        Setting::set('candidates_category', 'batonnier');
        $this->get(route('fr.vote.counter'))->assertOk();
    }
}
