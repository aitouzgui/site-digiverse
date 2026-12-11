<?php

namespace Tests\Feature\Admin;

use App\Models\Candidate;
use App\Models\CandidateResultLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Protection des résultats du scrutin : droit réservé à certains administrateurs,
 * mot de passe redemandé pour publier ou retirer.
 */
class ResultsProtectionTest extends TestCase
{
    use RefreshDatabase;

    private Candidate $candidate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withConfirmedPassword();
        $this->candidate = Candidate::create([
            'category' => 'batonnier', 'list' => 'general', 'ballot_order' => 1, 'matricule' => '00101',
            'name_fr' => 'Alpha', 'name_ar' => 'ألفا', 'is_published' => true,
        ]);
    }

    private function save(User $user, array $data)
    {
        return $this->actingAs($user)->put(route('admin.candidates.results.save'), ['votes' => [$this->candidate->id => 50], ...$data]);
    }

    public function test_an_admin_without_the_right_sees_results_read_only_and_cannot_change_them(): void
    {
        $reader = User::factory()->admin()->create();

        $this->actingAs($reader)->get(route('admin.candidates.results'))
            ->assertOk()
            ->assertSee('Lecture seule')
            ->assertDontSee('Enregistrer et publier')
            ->assertDontSee('Importer les voix depuis Excel');

        $this->save($reader, ['action' => 'save'])->assertForbidden();
        $this->save($reader, ['action' => 'publish', 'password' => 'password'])->assertForbidden();
        $this->actingAs($reader)->post(route('admin.candidates.results.import'))->assertForbidden();

        $this->assertNull($this->candidate->fresh()->votes);
        $this->assertFalse(Candidate::resultsPublished());
    }

    public function test_publishing_or_withdrawing_requires_the_current_password(): void
    {
        $manager = User::factory()->resultsManager()->create();

        $this->save($manager, ['action' => 'publish'])->assertSessionHasErrors('password');
        $this->save($manager, ['action' => 'publish', 'password' => 'mauvais-mot'])->assertSessionHasErrors('password');
        $this->assertFalse(Candidate::resultsPublished());
        $this->assertNull($this->candidate->fresh()->votes, 'Rien n’est enregistré quand le mot de passe est refusé.');
        $this->assertSame(2, CandidateResultLog::where('action', 'password_refused')->count());

        $this->save($manager, ['action' => 'publish', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Candidate::resultsPublished());

        $this->save($manager, ['action' => 'unpublish', 'password' => 'nope'])->assertSessionHasErrors('password');
        $this->assertTrue(Candidate::resultsPublished());
        $this->save($manager, ['action' => 'unpublish', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertFalse(Candidate::resultsPublished());
    }

    public function test_a_plain_save_does_not_ask_for_the_password(): void
    {
        $this->save(User::factory()->resultsManager()->create(), ['action' => 'save'])->assertSessionHasNoErrors();
        $this->assertSame(50, $this->candidate->fresh()->votes);
    }

    public function test_only_a_results_manager_can_grant_or_revoke_the_right(): void
    {
        $manager = User::factory()->resultsManager()->create();
        // Gère les comptes, mais pas les résultats : ne peut pas accorder ce droit.
        $reader = User::factory()->usersManager()->create();
        $other = User::factory()->admin()->create();

        // Un administrateur sans le droit ne peut pas se l'accorder.
        $this->actingAs($reader)->put(route('admin.users.results-access', $reader), ['can_manage_results' => 1])->assertForbidden();
        $this->actingAs($reader)->post(route('admin.users.store'), [
            'name' => 'Complice', 'email' => 'complice@example.ma', 'password' => 'motdepasse-long', 'password_confirmation' => 'motdepasse-long', 'can_manage_results' => 1,
        ]);
        $this->assertFalse(User::where('email', 'complice@example.ma')->first()->can_manage_results);
        $this->actingAs($reader)->delete(route('admin.users.destroy', $manager))->assertSessionHasErrors('user');
        $this->assertModelExists($manager);

        $this->actingAs($manager)->put(route('admin.users.results-access', $other), ['can_manage_results' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($other->fresh()->can_manage_results);
        $this->actingAs($manager)->put(route('admin.users.results-access', $other), ['can_manage_results' => 0]);
        $this->assertFalse($other->fresh()->can_manage_results);

        $this->assertSame(['results_access_granted', 'results_access_revoked'], CandidateResultLog::orderBy('id')->pluck('action')->all());
    }

    public function test_the_last_results_manager_cannot_lose_the_right(): void
    {
        $manager = User::factory()->resultsManager()->usersManager()->create();
        $second = User::factory()->resultsManager()->create();

        $this->actingAs($manager)->delete(route('admin.users.destroy', $second))->assertSessionHasNoErrors();
        $this->actingAs($manager)->put(route('admin.users.results-access', $manager), ['can_manage_results' => 0])->assertSessionHasErrors('user');
        $this->assertTrue($manager->fresh()->can_manage_results);
    }

    /**
     * Les tests tournent sur SQLite, qui n'impose pas la longueur des colonnes : MySQL, si.
     * La colonne « action » fait 40 caractères (migration 2026_12_10_190000).
     */
    public function test_every_journal_action_fits_the_mysql_column(): void
    {
        foreach (array_keys(CandidateResultLog::ACTIONS) as $action) {
            $this->assertLessThanOrEqual(40, strlen($action), "Action « {$action} » trop longue pour la colonne.");
        }
    }

    public function test_the_admins_page_shows_who_manages_results(): void
    {
        $manager = User::factory()->resultsManager()->create(['name' => 'Scrutateur']);
        User::factory()->admin()->create(['name' => 'Lecteur']);

        $this->actingAs($manager)->get(route('admin.users.index'))
            ->assertOk()->assertSee('Saisit et publie')->assertSee('Lecture seule')->assertSee('Autoriser');
    }
}
