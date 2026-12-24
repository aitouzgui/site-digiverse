<?php

namespace Tests\Feature\Admin;

use App\Models\Candidate;
use App\Models\CouncilCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidatesTest extends TestCase
{
    use RefreshDatabase;

    private static int $matricules = 0;

    private function candidate(array $attributes = []): Candidate
    {
        $category = $attributes['category'] ?? 'conseil';

        return Candidate::create([
            'category' => $category, 'council_category_id' => $category === 'conseil' ? $this->councilCategory()->id : null,
            'list' => 'general', 'ballot_order' => 1, 'matricule' => 'M'.(++self::$matricules),
            'name_fr' => 'Nom Exemple', 'name_ar' => 'اسم تجريبي', 'is_published' => true, ...$attributes,
        ]);
    }

    private function councilCategory(string $name = 'Catégorie 1', ?int $seats = null): CouncilCategory
    {
        return CouncilCategory::firstOrCreate(['name_fr' => $name], ['name_ar' => 'الفئة', 'seats' => $seats]);
    }

    public function test_section_is_hidden_without_published_candidates(): void
    {
        $this->candidate(['is_published' => false, 'name_fr' => 'Brouillon Caché']);

        $this->get('/fr')->assertOk()->assertDontSee('id="candidats"', false)->assertDontSee('Brouillon Caché');
    }

    public function test_only_the_chosen_category_is_shown_in_ballot_order(): void
    {
        $this->candidate(['ballot_order' => 2, 'name_fr' => 'Second Membre']);
        $this->candidate(['ballot_order' => 1, 'name_fr' => 'Premier Membre']);
        $this->candidate(['category' => 'batonnier', 'name_fr' => 'Candidat Batonnier', 'name_ar' => 'مرشح النقيب']);
        $this->candidate(['category' => 'batonnier', 'ballot_order' => 2, 'name_fr' => 'Non Publié', 'is_published' => false]);

        // Par défaut : le bâtonnier seul.
        $this->get('/fr')->assertOk()
            ->assertSee('id="candidats"', false)
            ->assertSee('href="#candidats"', false)
            ->assertSee('Les candidats au bâtonnat')
            ->assertSee('Candidat Batonnier')
            ->assertDontSee('Premier Membre')
            ->assertDontSee('Non Publié');
        $this->get('/')->assertOk()->assertSee('مرشح النقيب')->assertSee('المرشحون لمنصب النقيب');

        // Bascule sur les membres du Conseil de l'Ordre.
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.candidates.settings'), ['section_enabled' => '1', 'category' => 'conseil'])
            ->assertSessionHasNoErrors();

        $this->get('/fr')->assertOk()
            ->assertSee('Les candidats au Conseil de l’Ordre')
            ->assertSeeInOrder(['Premier Membre', 'Second Membre'])
            ->assertDontSee('Candidat Batonnier');
    }

    public function test_section_is_hidden_when_the_chosen_category_is_empty(): void
    {
        $this->candidate(['category' => 'conseil']);

        $this->get('/fr')->assertDontSee('id="candidats"', false);
    }

    public function test_section_can_be_switched_off(): void
    {
        $this->candidate(['category' => 'batonnier']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.candidates.settings'), ['section_enabled' => '0', 'category' => 'batonnier'])->assertRedirect();

        $this->get('/fr')->assertDontSee('id="candidats"', false);
    }

    public function test_admin_creates_a_candidate_with_a_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.candidates.store'), [
            'category' => 'batonnier', 'list' => 'women', 'ballot_order' => 3, 'matricule' => ' 02 007 ',
            'name_fr' => 'Nouvelle Candidate', 'registered_at' => '2004-03-12', 'is_published' => '1',
            'photo' => UploadedFile::fake()->image('portrait.jpg', 400, 500),
        ])->assertRedirect(route('admin.candidates.index'))->assertSessionHasNoErrors();

        $candidate = Candidate::firstOrFail();
        $this->assertSame('general', $candidate->list, 'Le bâtonnier est élu sur une liste unique.');
        $this->assertSame('02007', $candidate->matricule, 'Espaces retirés, zéro de tête conservé.');
        $this->assertSame(['2004-03-12', 2004], [$candidate->registered_at->toDateString(), $candidate->bar_since]);
        Storage::disk('public')->assertExists($candidate->photo_path);

        $candidate->delete();
        Storage::disk('public')->assertMissing($candidate->photo_path);
    }

    public function test_uploaded_photo_is_resized_to_a_portrait_and_stripped_of_metadata(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.candidates.store'), [
            'category' => 'conseil', 'council_category_id' => $this->councilCategory()->id, 'list' => 'general', 'ballot_order' => 1, 'matricule' => '1234', 'name_fr' => 'Avec Photo', 'is_published' => '1',
            'photo' => UploadedFile::fake()->image('paysage.jpg', 3000, 2000),
        ])->assertSessionHasNoErrors();

        $path = Candidate::firstOrFail()->photo_path;
        $this->assertStringEndsWith('.webp', $path);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([800, 1000], [$width, $height], 'Recadrée au format 4:5, réduite à 800 px.');
        $this->assertLessThan(200_000, strlen(Storage::disk('public')->get($path)));
    }

    public function test_two_candidates_of_the_same_list_cannot_share_a_ballot_number(): void
    {
        $this->candidate(['ballot_order' => 4]);
        $admin = User::factory()->admin()->create();
        $form = ['category' => 'conseil', 'council_category_id' => $this->councilCategory()->id, 'name_fr' => 'Doublon', 'ballot_order' => 4, 'is_published' => '1', 'matricule' => 'D1'];

        $this->actingAs($admin)->post(route('admin.candidates.store'), [...$form, 'list' => 'general'])
            ->assertSessionHasErrors('ballot_order');
        // Le même numéro reste libre dans la liste des femmes.
        $this->actingAs($admin)->post(route('admin.candidates.store'), [...$form, 'list' => 'women'])
            ->assertSessionHasNoErrors();
        $form['matricule'] = 'D2';
        // Modifier un candidat sans changer son numéro reste possible.
        $existing = Candidate::where('list', 'general')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.candidates.update', $existing), [...$form, 'list' => 'general', 'name_fr' => 'Renommé', 'matricule' => $existing->matricule])
            ->assertSessionHasNoErrors();
    }

    public function test_section_hides_itself_the_day_after_the_election(): void
    {
        $this->candidate(['category' => 'batonnier']);
        \App\Models\Setting::set('candidates_election_date', '2027-03-15');

        $this->travelTo('2027-03-15 22:00');
        $this->get('/fr')->assertSee('id="candidats"', false);

        $this->travelTo('2027-03-16 08:00');
        $this->get('/fr')->assertDontSee('id="candidats"', false)->assertDontSee('href="#candidats"', false)
            ->assertSee('id="resultats"', false);
    }

    public function test_candidates_open_the_homepage_with_the_election_notice(): void
    {
        $this->candidate(['category' => 'batonnier']);
        \App\Models\Setting::set('candidates_election_date', '2027-03-15');
        $this->travelTo('2027-03-01');

        $html = $this->get('/fr')->assertOk()
            ->assertSee('Les élections du Barreau des avocats de Casablanca sont organisées par Digiverse.')
            ->assertSee('Les résultats seront publiés sur ce site à la clôture du vote, le 15 mars 2027.')
            ->getContent();

        $this->assertLessThan(strpos($html, 'id="hero"'), strpos($html, 'id="candidats"'), 'Candidats avant le hero.');
        $this->assertSame(1, substr_count($html, '<h1'), 'Un seul titre principal.');
        $this->assertMatchesRegularExpression('/<h1 id="candidats-title"/', $html);
    }

    public function test_results_cannot_be_published_until_every_vote_count_is_entered(): void
    {
        $a = $this->candidate(['category' => 'batonnier', 'ballot_order' => 1, 'name_fr' => 'Alpha']);
        $b = $this->candidate(['category' => 'batonnier', 'ballot_order' => 2, 'name_fr' => 'Beta']);
        $admin = User::factory()->resultsManager()->create();

        $this->actingAs($admin)->put(route('admin.candidates.results.save'), [
            'votes' => [$a->id => 120], 'action' => 'publish', 'password' => 'password',
        ])->assertSessionHasErrors('action');
        $this->assertFalse(Candidate::resultsPublished());

        $this->actingAs($admin)->put(route('admin.candidates.results.save'), [
            'votes' => [$a->id => 120, $b->id => 380], 'elected' => [$b->id => '1'], 'action' => 'publish', 'password' => 'password',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Candidate::resultsPublished());
        $this->assertTrue($b->fresh()->is_elected);
    }

    public function test_homepage_shows_ranked_results_once_published(): void
    {
        $this->candidate(['category' => 'batonnier', 'ballot_order' => 1, 'name_fr' => 'Alpha', 'votes' => 120]);
        $this->candidate(['category' => 'batonnier', 'ballot_order' => 2, 'name_fr' => 'Beta', 'votes' => 380, 'is_elected' => true]);
        \App\Models\Setting::set('candidates_results_published', '1');

        $html = $this->get('/fr')->assertOk()
            ->assertSee('id="resultats"', false)->assertDontSee('id="candidats"', false)
            ->assertSee('href="#resultats"', false)
            ->assertSee('76,0 %')
            ->getContent();
        $this->assertLessThan(strpos($html, 'Alpha'), strpos($html, 'Beta'), 'Classés par voix décroissantes.');
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_homepage_announces_the_count_between_the_vote_and_publication(): void
    {
        $this->candidate(['category' => 'batonnier']);
        \App\Models\Setting::set('candidates_election_date', '2027-03-15');
        $this->travelTo('2027-03-16');

        $this->get('/fr')->assertSee('Dépouillement en cours')->assertDontSee('id="candidats"', false);
        $this->get(route('home'))->assertSee('الفرز جارٍ');
    }

    public function test_default_presentation_is_chosen_in_the_back_office(): void
    {
        $this->candidate(['category' => 'batonnier']);
        $this->get('/fr')->assertSee('data-default-view="slider"', false)->assertSee('data-cand-view="3d"', false);

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.candidates.settings'), [
            'section_enabled' => '1', 'category' => 'batonnier', 'view' => '3d',
        ])->assertSessionHasNoErrors();

        $this->get('/fr')->assertSee('data-default-view="3d"', false)->assertSee('cand-section is-3d', false);
    }

    public function test_switching_category_after_publication_never_shows_missing_votes_as_results(): void
    {
        $this->candidate(['category' => 'batonnier', 'votes' => 250]);
        $this->candidate(['category' => 'conseil', 'name_fr' => 'Sans Voix']); // voix non saisies
        \App\Models\Setting::set('candidates_results_published', '1');

        $this->get('/fr')->assertSee('id="resultats"', false)->assertSee('250 voix');

        \App\Models\Setting::set('candidates_category', 'conseil');
        $this->get('/fr')->assertOk()
            ->assertSee('Dépouillement en cours')
            ->assertDontSee('0 voix');
    }

    public function test_results_entry_screen_lists_the_displayed_category(): void
    {
        $this->candidate(['category' => 'batonnier', 'name_fr' => 'Au Bulletin']);
        $this->candidate(['category' => 'conseil', 'name_fr' => 'Autre Categorie']);

        $this->actingAs(User::factory()->resultsManager()->create())->get(route('admin.candidates.results'))
            ->assertOk()
            ->assertSee('Au Bulletin')->assertDontSee('Autre Categorie')
            ->assertSee('Enregistrer et publier');
    }

    public function test_every_results_operation_is_logged_with_its_author_and_changes(): void
    {
        $a = $this->candidate(['category' => 'batonnier', 'ballot_order' => 1, 'name_fr' => 'Alpha']);
        $admin = User::factory()->resultsManager()->create(['email' => 'scrutateur@example.ma']);

        $this->actingAs($admin)->put(route('admin.candidates.results.save'), ['votes' => [], 'action' => 'publish', 'password' => 'password']);
        $this->actingAs($admin)->put(route('admin.candidates.results.save'), ['votes' => [$a->id => 42], 'elected' => [$a->id => '1'], 'action' => 'publish', 'password' => 'password']);
        $this->actingAs($admin)->put(route('admin.candidates.results.save'), ['votes' => [$a->id => 42], 'elected' => [$a->id => '1'], 'action' => 'unpublish', 'password' => 'password']);

        $logs = \App\Models\CandidateResultLog::orderBy('id')->get();
        $this->assertSame(['publish_refused', 'publish', 'unpublish'], $logs->pluck('action')->all());
        $this->assertSame('scrutateur@example.ma', $logs[1]->user_email);
        $this->assertSame([null, 42], $logs[1]->changes[0]['votes']);
        $this->assertNull($logs[2]->changes, 'Rien n’a changé au retrait : aucune variation consignée.');

        $this->actingAs($admin)->get(route('admin.candidates.results'))
            ->assertSee('Journal du scrutin (candidats et résultats)')->assertSee('Résultats publiés')->assertSee('voix — → 42');
    }

    public function test_pages_send_a_content_security_policy(): void
    {
        $csp = $this->get('/fr')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
    }

    public function test_candidate_pages_require_an_admin(): void
    {
        $this->get(route('admin.candidates.index'))->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('admin.candidates.index'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_page_shows_state_counts_groups_and_display_settings(): void
    {
        $this->seed(\Database\Seeders\CandidatesDemoSeeder::class);
        \App\Models\Setting::set('candidates_section_enabled', '1');

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.candidates.index'))
            ->assertOk()
            ->assertSee('Visible sur l’accueil')
            ->assertSeeInOrder(['Toutes', '18', 'Bâtonnier', '3', 'Conseil de l’Ordre', '15'])
            ->assertSee('Bâtonnier · Liste générale')
            ->assertSee('Conseil de l’Ordre · Catégorie 1 · Liste des femmes')
            ->assertSee('Catégories du Conseil')
            ->assertSee('Affichage sur l’accueil')
            ->assertSee('Enregistrer l’affichage');

        $this->get(route('admin.candidates.index', ['category' => 'batonnier']))
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('Conseil de l’Ordre · Liste générale');
    }

    public function test_a_council_candidate_needs_a_category_and_numbers_are_per_category(): void
    {
        $admin = User::factory()->admin()->create();
        $one = $this->councilCategory('Catégorie 1');
        $two = $this->councilCategory('Catégorie 2');
        $form = ['category' => 'conseil', 'list' => 'general', 'ballot_order' => 1, 'name_fr' => 'Candidat', 'is_published' => '1'];

        $this->actingAs($admin)->post(route('admin.candidates.store'), $form)->assertSessionHasErrors('council_category_id');
        $this->actingAs($admin)->post(route('admin.candidates.store'), [...$form, 'council_category_id' => $one->id, 'matricule' => 'C1'])->assertSessionHasNoErrors();
        // Même numéro dans une autre catégorie : autorisé ; dans la même : refusé.
        $this->actingAs($admin)->post(route('admin.candidates.store'), [...$form, 'council_category_id' => $two->id, 'matricule' => 'C2'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.candidates.store'), [...$form, 'council_category_id' => $one->id, 'matricule' => 'C3'])->assertSessionHasErrors('ballot_order');
        // Un matricule déjà candidat au Conseil : refusé ; libre pour le bâtonnier.
        $this->actingAs($admin)->post(route('admin.candidates.store'), [...$form, 'council_category_id' => $two->id, 'ballot_order' => 2, 'matricule' => 'C1'])->assertSessionHasErrors('matricule');
        // Le bâtonnier n'a pas de catégorie, même si le formulaire en envoie une.
        $this->actingAs($admin)->post(route('admin.candidates.store'), [...$form, 'category' => 'batonnier', 'council_category_id' => $one->id, 'matricule' => 'C1'])->assertSessionHasNoErrors();
        $this->assertNull(Candidate::where('category', 'batonnier')->value('council_category_id'));
    }

    public function test_homepage_shows_one_tab_per_council_category_with_its_seats(): void
    {
        \App\Models\Setting::set('candidates_category', 'conseil');
        $one = $this->councilCategory('Catégorie A', 9);
        $two = $this->councilCategory('Catégorie B');
        $this->candidate(['name_fr' => 'Premier A', 'council_category_id' => $one->id]);
        $this->candidate(['name_fr' => 'Premier B', 'council_category_id' => $two->id]);

        $this->get('/fr')->assertOk()
            ->assertSee('id="cand-tab-cat-'.$one->id.'"', false)
            ->assertSee('id="cand-tab-cat-'.$two->id.'"', false)
            ->assertSeeInOrder(['Catégorie A', 'Catégorie B'])
            ->assertSee('Nombre d&#039;élus : 9', false)
            ->assertSee('Conseil de l’Ordre · Catégorie A');
        $this->get('/')->assertSee('عدد المنتخبين: 9');
    }

    public function test_long_lists_get_a_counter_and_a_search_instead_of_dots(): void
    {
        $category = $this->councilCategory();
        \App\Models\Setting::set('candidates_category', 'conseil');
        $add = fn (int $n) => $this->candidate(['category' => 'conseil', 'council_category_id' => $category->id, 'ballot_order' => $n, 'matricule' => (string) (3000 + $n)]);
        foreach (range(1, 15) as $n) {
            $add($n);
        }
        $this->get('/fr')->assertOk()->assertSee('data-cand-dots', false)->assertDontSee('data-cand-search', false);

        $add(16);
        $this->get('/fr')->assertOk()->assertDontSee('data-cand-dots', false)->assertSee('data-cand-count', false)
            ->assertSee('data-cand-search', false)->assertSee('data-search-ids="16 3016"', false);
    }

    public function test_results_are_ranked_within_each_council_category(): void
    {
        \App\Models\Setting::set('candidates_category', 'conseil');
        $one = $this->councilCategory('Catégorie A', 1);
        $two = $this->councilCategory('Catégorie B', 1);
        $this->candidate(['name_fr' => 'A faible', 'council_category_id' => $one->id, 'ballot_order' => 1, 'votes' => 10]);
        $this->candidate(['name_fr' => 'A fort', 'council_category_id' => $one->id, 'ballot_order' => 2, 'votes' => 50]);
        $this->candidate(['name_fr' => 'B seul', 'council_category_id' => $two->id, 'ballot_order' => 1, 'votes' => 5]);
        \App\Models\Setting::set('candidates_results_published', '1');

        $this->get('/fr')->assertOk()->assertSeeInOrder(['Catégorie A', 'A fort', 'A faible', 'Catégorie B', 'B seul']);
    }

    public function test_council_categories_are_managed_and_cannot_be_deleted_with_candidates(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.council-categories.store'), ['name_fr' => 'Catégorie 1', 'seats' => 9, 'women_seats' => 3])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.council-categories.store'), ['name_fr' => 'Trop', 'seats' => 2, 'women_seats' => 5])
            ->assertSessionHasErrors(['women_seats'], null, 'new');
        $category = CouncilCategory::firstOrFail();
        $this->candidate(['council_category_id' => $category->id]);

        $this->actingAs($admin)->get(route('admin.council-categories.index'))->assertOk()->assertSee('value="Catégorie 1"', false)->assertSee('1 candidat');
        $this->actingAs($admin)->delete(route('admin.council-categories.destroy', $category))->assertSessionHasErrors('delete');
        $this->assertModelExists($category);

        $this->actingAs($admin)->put(route('admin.council-categories.update', $category), ['name_fr' => 'Catégorie Une', 'seats' => 7])->assertSessionHasNoErrors();
        $this->assertSame(['Catégorie Une', 7], [$category->fresh()->name_fr, $category->fresh()->seats]);
    }

    public function test_saving_results_flags_elected_counts_that_do_not_match_the_seats(): void
    {
        \App\Models\Setting::set('candidates_category', 'conseil');
        $category = CouncilCategory::create(['name_fr' => 'Catégorie A', 'seats' => 2, 'women_seats' => 1]);
        $man = $this->candidate(['council_category_id' => $category->id, 'ballot_order' => 1]);
        $other = $this->candidate(['council_category_id' => $category->id, 'ballot_order' => 2]);
        $woman = $this->candidate(['council_category_id' => $category->id, 'list' => 'women', 'ballot_order' => 1]);
        $admin = User::factory()->resultsManager()->create();
        $votes = [$man->id => 30, $other->id => 20, $woman->id => 10];

        $this->actingAs($admin)->put(route('admin.candidates.results.save'), ['votes' => $votes, 'elected' => [$man->id => 1, $other->id => 1], 'action' => 'save'])
            ->assertSessionHas('warnings', ['Catégorie A : 0 élue(s) de la liste des femmes pour 1 siège(s) réservé(s).']);
        $this->actingAs($admin)->put(route('admin.candidates.results.save'), ['votes' => $votes, 'elected' => [$man->id => 1], 'action' => 'save'])
            ->assertSessionHas('warnings', fn ($w) => in_array('Catégorie A : 1 élu(s) coché(s) pour 2 siège(s).', $w));
        $this->actingAs($admin)->put(route('admin.candidates.results.save'), ['votes' => $votes, 'elected' => [$man->id => 1, $woman->id => 1], 'action' => 'save'])
            ->assertSessionHas('warnings', []);

        $this->actingAs($admin)->get(route('admin.candidates.results'))
            ->assertSee('data-seats="2" data-women-seats="1"', false)
            ->assertSee('Proposer les élus selon les voix');
    }

    public function test_admin_list_can_be_filtered_by_council_category(): void
    {
        $one = $this->councilCategory('Catégorie A');
        $two = $this->councilCategory('Catégorie B');
        $this->candidate(['name_fr' => 'Dans A', 'council_category_id' => $one->id]);
        $this->candidate(['name_fr' => 'Dans B', 'council_category_id' => $two->id]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.candidates.index', ['category' => 'conseil', 'council_category' => $two->id]))
            ->assertOk()->assertSee('Dans B')->assertDontSee('Dans A')->assertSee('Toutes les catégories');
        $this->actingAs($admin)->get(route('admin.candidates.index', ['category' => 'conseil']))->assertSee('Dans A')->assertSee('Dans B');
    }

    public function test_the_form_knows_the_next_free_number_of_each_list(): void
    {
        $category = $this->councilCategory('Catégorie A');
        $this->candidate(['council_category_id' => $category->id, 'ballot_order' => 4]);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.candidates.create', ['category' => 'conseil']))
            ->assertOk()->assertSee('"conseil|'.$category->id.'|general":5', false);
    }

    public function test_the_database_refuses_two_candidates_with_the_same_number_on_a_list(): void
    {
        $this->candidate(['category' => 'batonnier', 'ballot_order' => 1]);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        $this->candidate(['category' => 'batonnier', 'ballot_order' => 1, 'name_fr' => 'Doublon']);
    }

    public function test_no_seat_warning_while_votes_are_still_being_entered(): void
    {
        \App\Models\Setting::set('candidates_category', 'conseil');
        $category = CouncilCategory::create(['name_fr' => 'Catégorie A', 'seats' => 2]);
        $first = $this->candidate(['council_category_id' => $category->id, 'ballot_order' => 1]);
        $this->candidate(['council_category_id' => $category->id, 'ballot_order' => 2]);

        // Voix partielles, aucun élu coché : pas d'alerte.
        $this->actingAs(User::factory()->resultsManager()->create())
            ->put(route('admin.candidates.results.save'), ['votes' => [$first->id => 12], 'action' => 'save'])
            ->assertSessionHas('warnings', []);
    }

    public function test_a_number_taken_at_the_same_instant_gives_a_form_error_not_a_crash(): void
    {
        $category = $this->councilCategory();
        // Quelqu'un enregistre le n° 7 entre la validation et l'écriture.
        Candidate::creating(function (Candidate $candidate) use ($category) {
            if ($candidate->name_fr === 'Retardataire') {
                Candidate::withoutEvents(fn () => Candidate::create([
                    'category' => 'conseil', 'council_category_id' => $category->id, 'list' => 'general', 'ballot_order' => 7, 'name_fr' => 'Plus rapide',
                ]));
            }
        });

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.candidates.store'), [
            'category' => 'conseil', 'council_category_id' => $category->id, 'list' => 'general', 'ballot_order' => 7, 'matricule' => 'R1', 'name_fr' => 'Retardataire',
        ])->assertSessionHasErrors('ballot_order');
        $this->assertSame(['Plus rapide'], Candidate::pluck('name_fr')->all());
    }

    public function test_homepage_cards_show_the_matricule_in_both_languages(): void
    {
        \App\Models\Setting::set('candidates_category', 'conseil');
        $this->candidate(['name_fr' => 'Avec Matricule', 'matricule' => '02007']);
        $this->candidate(['name_fr' => 'Sans Matricule', 'matricule' => null, 'ballot_order' => 2]);

        $this->get('/fr')->assertOk()
            ->assertSee('<span class="cand-matricule">Matricule <bdi dir="ltr">02007</bdi></span>', false)
            ->assertSee('<div data-matricule>Matricule 02007</div>', false)
            ->assertSee('<div data-matricule></div>', false);
        $this->get('/')->assertOk()->assertSee('الرقم المهني <bdi dir="ltr">02007</bdi>', false);
    }

    public function test_equal_votes_are_ranked_by_registration_date_then_matricule(): void
    {
        \App\Models\Setting::set('candidates_category', 'conseil');
        $category = $this->councilCategory('Catégorie T');
        $make = fn ($name, $order, $date, $matricule, $votes) => $this->candidate(['name_fr' => $name, 'ballot_order' => $order,
            'council_category_id' => $category->id, 'registered_at' => $date, 'matricule' => $matricule, 'votes' => $votes]);
        $make('Récent', 1, '2015-06-01', '100', 50);
        $make('Ancien', 2, '2001-02-03', '900', 50);
        $make('Même date, petit matricule', 3, '2015-06-01', 'B-042', 50);
        $make('Sans date', 4, null, '001', 50);
        $make('En tête', 5, '2020-01-01', '5', 80);

        $ranked = \App\Models\Candidate::results()->firstWhere('key', 'cat-'.$category->id)['lists']['general']->pluck('name_fr')->all();
        $this->assertSame(['En tête', 'Ancien', 'Même date, petit matricule', 'Récent', 'Sans date'], $ranked);
    }

    public function test_profile_shows_the_full_registration_date_in_both_languages(): void
    {
        \App\Models\Setting::set('candidates_category', 'conseil');
        $this->candidate(['name_fr' => 'Daté', 'registered_at' => '2004-03-12']);
        $this->candidate(['name_fr' => 'Année seule', 'registered_at' => null, 'bar_since' => 1999, 'ballot_order' => 2]);

        $this->get('/fr')->assertOk()
            ->assertSee('<div data-since>Inscrit au barreau le 12 mars 2004</div>', false)
            ->assertSee('Inscrit au barreau depuis 2004')
            ->assertSee('<div data-since>Inscrit au barreau depuis 1999</div>', false);
        $this->get('/')->assertOk()->assertSee('مسجَّل في الهيئة بتاريخ 12 مارس 2004');
    }

    public function test_admin_search_treats_percent_and_underscore_literally(): void
    {
        $this->candidate(['name_fr' => 'KARIM CHRAIBI', 'ballot_order' => 1]);
        $this->candidate(['name_fr' => 'SARA_TEST', 'ballot_order' => 2]);
        $this->candidate(['name_fr' => 'TAUX 100%', 'ballot_order' => 3]);

        $this->assertSame(['KARIM CHRAIBI'], Candidate::search('chra')->pluck('name_fr')->all());
        $this->assertSame(['SARA_TEST'], Candidate::search('_')->pluck('name_fr')->all());
        $this->assertSame(['TAUX 100%'], Candidate::search('%')->pluck('name_fr')->all());
        $this->assertSame([], Candidate::search('!')->pluck('name_fr')->all());
    }
}
