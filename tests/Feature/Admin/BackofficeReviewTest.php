<?php

namespace Tests\Feature\Admin;

use App\Models\Candidate;
use App\Models\CandidateResultLog;
use App\Models\CouncilCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Journal des candidats, verrou pendant la publication, publication en masse, carte du tableau de bord. */
class BackofficeReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private CouncilCategory $cat;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('candidates_category', 'conseil');
        $this->admin = User::factory()->admin()->create(['email' => 'scrutateur@example.ma']);
        $this->cat = CouncilCategory::create(['name_fr' => 'Catégorie 1', 'seats' => 2]);
    }

    private function make(string $name, int $order, array $extra = []): Candidate
    {
        return Candidate::create(['category' => 'conseil', 'council_category_id' => $this->cat->id, 'list' => 'general',
            'ballot_order' => $order, 'matricule' => 'M'.$order, 'name_fr' => $name, 'is_published' => true, ...$extra]);
    }

    private function form(Candidate $c, array $override = []): array
    {
        return ['category' => $c->category, 'council_category_id' => $c->council_category_id, 'list' => $c->list, 'ballot_order' => $c->ballot_order,
            'matricule' => $c->matricule, 'name_fr' => $c->name_fr, 'is_published' => $c->is_published ? '1' : null, ...$override];
    }

    public function test_candidate_creation_edit_and_deletion_are_journaled(): void
    {
        $this->actingAs($this->admin)->post(route('admin.candidates.store'), [
            'category' => 'conseil', 'council_category_id' => $this->cat->id, 'list' => 'general', 'ballot_order' => 1,
            'matricule' => '02007', 'name_fr' => 'Alpha', 'registered_at' => '2004-03-12', 'is_published' => '1',
        ])->assertSessionHasNoErrors();
        $alpha = Candidate::firstOrFail();
        $this->actingAs($this->admin)->put(route('admin.candidates.update', $alpha), $this->form($alpha, ['name_fr' => 'Alpha Bis', 'registered_at' => '2005-01-02']))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->put(route('admin.candidates.update', $alpha->fresh()), $this->form($alpha->fresh(), ['registered_at' => '2005-01-02']))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->delete(route('admin.candidates.destroy', $alpha));

        $logs = CandidateResultLog::orderBy('id')->get();
        $this->assertSame(['candidate_created', 'candidate_updated', 'candidate_deleted'], $logs->pluck('action')->all(), 'Un enregistrement sans changement n’est pas journalisé.');
        $this->assertSame('scrutateur@example.ma', $logs[0]->user_email);
        $this->assertSame(['Alpha', 'Alpha Bis'], $logs[1]->changes[0]['fields']['Nom']);
        $this->assertSame(['12/03/2004', '02/01/2005'], $logs[1]->changes[0]['fields']['Date d’enregistrement']);
        $this->assertStringContainsString('n°1 Alpha Bis (matricule 02007)', $logs[2]->changes[0]['candidate']);

        $this->actingAs($this->admin)->get(route('admin.candidates.index'))->assertOk()
            ->assertSee('Journal des candidats')->assertSee('Candidat supprimé')->assertSee('Nom Alpha → Alpha Bis');
    }

    public function test_while_results_are_online_the_ranking_cannot_be_changed_but_typos_can(): void
    {
        $a = $this->make('Alpha', 1, ['votes' => 10]);
        $b = $this->make('Beta', 2, ['votes' => 5]);
        Setting::set('candidates_results_published', '1');

        $this->actingAs($this->admin)->from(route('admin.candidates.edit', $b))->delete(route('admin.candidates.destroy', $b))->assertSessionHasErrors('delete');
        $this->actingAs($this->admin)->put(route('admin.candidates.update', $b), $this->form($b, ['is_published' => null]))->assertSessionHasErrors('results');
        $this->actingAs($this->admin)->put(route('admin.candidates.update', $b), $this->form($b, ['list' => 'women']))->assertSessionHasErrors('results');
        $this->actingAs($this->admin)->post(route('admin.candidates.store'), $this->form($b, ['ballot_order' => 3, 'matricule' => 'M3', 'name_fr' => 'Nouveau']))->assertSessionHasErrors('results');
        $this->actingAs($this->admin)->post(route('admin.candidates.bulk'), ['action' => 'hide', 'ids' => [$a->id]])->assertSessionHasErrors('bulk');
        $this->assertSame(2, Candidate::published()->count());

        // Une faute de frappe reste corrigeable (et journalisée).
        $this->actingAs($this->admin)->put(route('admin.candidates.update', $b), $this->form($b, ['name_fr' => 'Bêta']))->assertSessionHasNoErrors();
        $this->assertSame('Bêta', $b->fresh()->name_fr);
        // Un candidat masqué peut encore être ajouté : il n'entre pas dans les résultats.
        $this->actingAs($this->admin)->post(route('admin.candidates.store'), $this->form($b, ['ballot_order' => 3, 'matricule' => 'M3', 'name_fr' => 'Masqué', 'is_published' => null]))->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get(route('admin.candidates.edit', $b))->assertSee('Résultats en ligne pour cette élection');
    }

    public function test_bulk_publish_and_hide_are_journaled(): void
    {
        $a = $this->make('Alpha', 1, ['is_published' => false]);
        $b = $this->make('Beta', 2, ['is_published' => false]);
        $c = $this->make('Gamma', 3);

        $this->actingAs($this->admin)->post(route('admin.candidates.bulk'), ['action' => 'publish', 'ids' => [$a->id, $b->id, $c->id]])
            ->assertSessionHas('status', '2 candidats publiés.');
        $this->assertSame(3, Candidate::published()->count());
        $this->actingAs($this->admin)->post(route('admin.candidates.bulk'), ['action' => 'hide', 'ids' => [$c->id]])->assertSessionHas('status', '1 candidat masqué.');
        $this->actingAs($this->admin)->post(route('admin.candidates.bulk'), ['action' => 'hide', 'ids' => []])->assertSessionHasErrors('ids');

        $this->assertSame(['candidates_published', 'candidates_hidden'], CandidateResultLog::orderBy('id')->pluck('action')->all());
        $this->assertCount(2, CandidateResultLog::first()->changes);
        $this->actingAs($this->admin)->get(route('admin.candidates.index'))->assertSee('Publier la sélection')->assertSee('name="ids[]"', false);
    }

    public function test_candidate_list_import_is_journaled(): void
    {
        $path = sys_get_temp_dir().'/journal-import-'.uniqid().'.csv';
        file_put_contents($path, "Matricule;Nom;Catégorie\n501;Import Un;Catégorie 1\n");
        $this->actingAs($this->admin)->post(route('admin.candidates.import.store'), [
            'category' => 'conseil', 'council_category' => 'file', 'list' => 'file', 'publish' => '1',
            'file' => new \Illuminate\Http\UploadedFile($path, 'c.csv', 'text/csv', null, true),
        ])->assertSessionHasNoErrors();
        @unlink($path);

        $log = CandidateResultLog::sole();
        $this->assertSame('candidates_imported', $log->action);
        $this->assertStringContainsString('Import Un (matricule 501) — ajouté', $log->changes[0]['candidate']);
    }

    public function test_dashboard_shows_where_the_election_stands(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()->assertDontSee('Élections ·');

        $this->make('Alpha', 1, ['votes' => 10, 'is_elected' => true]);
        $this->make('Beta', 2);
        $this->make('Gamma', 3, ['is_published' => false]);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Élections · Conseil de l’Ordre')
            ->assertSeeInOrder(['Candidats publiés', '2', '+ 1 masqué', 'Voix à saisir', '1', 'candidat sans voix', 'Élus cochés', '1', '/ 2'], false);
    }

    public function test_results_tables_scroll_instead_of_hiding_the_elected_column(): void
    {
        $this->make('Alpha', 1);
        $this->actingAs($this->admin)->get(route('admin.candidates.results'))->assertOk()
            ->assertSee('<div class="overflow-x-auto">', false)
            // En-tête triable : la colonne garde sa largeur resserrée sur mobile.
            ->assertSee('w-14 px-3 text-center sm:w-24 sm:px-5 sm:text-start', false)
            ->assertSee('data-sort-key="elected"', false);
    }
}
