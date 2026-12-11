<?php

namespace Tests\Feature\Admin;

use App\Models\Candidate;
use App\Models\CandidateResultLog;
use App\Models\CouncilCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ResultsImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private CouncilCategory $catA;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('candidates_category', 'conseil');
        $this->admin = User::factory()->resultsManager()->create();
        $this->catA = CouncilCategory::create(['name_fr' => 'Catégorie A', 'name_ar' => 'الفئة أ', 'seats' => 2]);
        foreach ([['Alpha', 'general', 1, '00101'], ['Beta', 'general', 2, '00102'], ['Gamma', 'women', 1, 'B-7']] as [$name, $list, $order, $matricule]) {
            Candidate::create(['category' => 'conseil', 'council_category_id' => $this->catA->id, 'list' => $list, 'matricule' => $matricule,
                'ballot_order' => $order, 'name_fr' => $name, 'is_published' => true]);
        }
    }

    /** @var list<string> fichiers temporaires à supprimer après le test */
    private array $tmpFiles = [];

    private function tmp(string $extension): string
    {
        $base = tempnam(sys_get_temp_dir(), 'vt');
        @unlink($base);

        return $this->tmpFiles[] = $base.'.'.$extension;
    }

    protected function tearDown(): void
    {
        array_map(fn ($f) => @unlink($f), $this->tmpFiles);
        parent::tearDown();
    }

    /** @param list<list<mixed>> $rows */
    private function xlsx(array $rows): UploadedFile
    {
        $path = $this->tmp('xlsx');
        $writer = new Writer;
        $writer->openToFile($path);
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return new UploadedFile($path, 'voix.xlsx', null, null, true);
    }

    private function import(UploadedFile $file)
    {
        return $this->actingAs($this->admin)->from(route('admin.candidates.results'))
            ->post(route('admin.candidates.results.import'), ['file' => $file]);
    }

    private function votes(): array
    {
        return Candidate::orderBy('name_fr')->pluck('votes', 'name_fr')->all();
    }

    public function test_the_template_lists_published_candidates_and_imports_back_once_filled(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.candidates.results.template'))->assertOk();
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));

        // Relire le modèle, remplir la colonne Voix, réimporter.
        $reader = new Reader;
        $reader->open($response->getFile()->getPathname());
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();
        $this->tmpFiles[] = $response->getFile()->getPathname(); // non envoyé en test, donc non supprimé
        $this->assertSame(['Matricule', 'Réf.', 'Catégorie', 'Liste', 'N°', 'Nom', 'Nom en arabe', 'Voix'], $rows[0]);
        $this->assertCount(4, $rows);
        $this->assertSame(['00101', 'Catégorie A'], [$rows[1][0], $rows[1][2]]);
        foreach (array_slice(array_keys($rows), 1) as $i) {
            $rows[$i][7] = ['Alpha' => 120, 'Beta' => 80, 'Gamma' => 45][$rows[$i][5]];
        }

        $this->import($this->xlsx($rows))->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame(['Alpha' => 120, 'Beta' => 80, 'Gamma' => 45], $this->votes());
        $this->assertSame(0, Candidate::where('is_elected', true)->count(), 'L’import ne coche aucun élu.');
        $this->assertFalse(Candidate::resultsPublished(), 'L’import ne publie rien.');
        $this->assertSame('import', CandidateResultLog::latest('id')->value('action'));
    }

    public function test_one_bad_line_rejects_the_whole_file(): void
    {
        $alpha = Candidate::where('name_fr', 'Alpha')->value('id');
        $this->import($this->xlsx([
            ['Réf.', 'Nom', 'Voix'],
            [$alpha, 'Alpha', 100],
            [999, 'Inconnu', 10],
            [$alpha, 'Alpha encore', 5],
            ['', 'Sans réf', 'douze'],
        ]))->assertSessionHasErrors('file')->assertSessionHas('importErrors', fn ($errors) => count($errors) === 3
            && str_contains($errors[0], 'Ligne 3') && str_contains($errors[1], 'deux fois') && str_contains($errors[2], '« douze »'));

        $this->assertSame(['Alpha' => null, 'Beta' => null, 'Gamma' => null], $this->votes(), 'Rien n’est enregistré.');

        // L'écran affiche le refus et chaque ligne en cause.
        $this->actingAs($this->admin)->from(route('admin.candidates.results'))->followingRedirects()
            ->post(route('admin.candidates.results.import'), ['file' => $this->xlsx([['Réf.', 'Voix'], [999, 10]])])
            ->assertOk()->assertSee('Import refusé : rien n’a été enregistré.')->assertSee('Ligne 2 : la réf. 999');
    }

    public function test_a_french_csv_without_ref_is_matched_by_category_list_and_number(): void
    {
        $path = $this->tmp('csv');
        file_put_contents($path, "Catégorie;Liste;N°;Voix\nCatégorie A;Liste générale;2;1 234\nCatégorie A;Liste des femmes;1;56\n");

        $this->import(new UploadedFile($path, 'voix.csv', 'text/csv', null, true))->assertSessionHasNoErrors();
        $this->assertSame(['Alpha' => null, 'Beta' => 1234, 'Gamma' => 56], $this->votes());
        $this->assertStringContainsString('1 candidat(s) publié(s) absent(s)', session('status'));
    }

    public function test_a_file_without_a_votes_column_is_explained(): void
    {
        $this->import($this->xlsx([['Nom', 'Score'], ['Alpha', 3]]))
            ->assertSessionHasErrors(['file' => 'Aucune colonne « Voix » trouvée : partez du modèle à télécharger sur cette page.']);
    }

    public function test_only_admins_can_import(): void
    {
        $this->actingAs(User::factory()->create())->post(route('admin.candidates.results.import'), ['file' => $this->xlsx([['Voix']])])
            ->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.candidates.results.template'))->assertRedirect(route('admin.login'));
    }

    public function test_import_is_refused_while_results_are_online(): void
    {
        Setting::set('candidates_results_published', '1');
        $alpha = Candidate::where('name_fr', 'Alpha')->value('id');

        $this->import($this->xlsx([['Réf.', 'Voix'], [$alpha, 5]]))->assertSessionHasErrors('file');
        $this->assertNull(Candidate::find($alpha)->votes, 'L’accueil ne change pas.');
    }

    public function test_formula_cells_use_the_value_excel_computed(): void
    {
        $alpha = Candidate::where('name_fr', 'Alpha')->value('id');
        // Fichier tel qu'Excel l'enregistre : formule + résultat calculé (<v>).
        $file = $this->xlsx([['Réf.', 'Voix'], [$alpha, 'FORMULE']]);
        $zip = new \ZipArchive;
        $zip->open($file->getPathname());
        $xml = preg_replace('#<c r="B2"[^>]*>.*?</c>#s', '<c r="B2"><f>SUM(C2:D2)</f><v>45</v></c>', $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();

        $this->import($file)->assertSessionHasNoErrors();
        $this->assertSame(45, Candidate::find($alpha)->votes);
    }

    public function test_a_formula_typed_as_text_is_explained(): void
    {
        $alpha = Candidate::where('name_fr', 'Alpha')->value('id');
        $path = $this->tmp('csv');
        file_put_contents($path, "Réf.;Voix\n{$alpha};=40+5\n");

        $this->import(new UploadedFile($path, 'voix.csv', 'text/csv', null, true))
            ->assertSessionHas('importErrors', fn ($e) => str_contains($e[0], 'Ligne 2 : formule sans résultat enregistré'));
    }

    public function test_a_windows_1252_csv_saved_by_french_excel_is_read(): void
    {
        $path = $this->tmp('csv');
        file_put_contents($path, mb_convert_encoding("Catégorie;Liste;N°;Voix\nCatégorie A;Liste générale;1;77\nCatégorie A;Liste des femmes;1;12\n", 'Windows-1252', 'UTF-8'));

        $this->import(new UploadedFile($path, 'voix.csv', 'text/csv', null, true))->assertSessionHasNoErrors();
        $this->assertSame(['Alpha' => 77, 'Beta' => null, 'Gamma' => 12], $this->votes());
    }

    public function test_more_than_thirty_errors_says_how_many_are_hidden(): void
    {
        $this->import($this->xlsx([['Réf.', 'Voix'], ...array_fill(0, 35, [999, 1])]))
            ->assertSessionHas('importErrors', fn ($e) => count($e) === 31 && $e[30] === '… et 5 autre(s) erreur(s).');
    }

    public function test_reimporting_different_votes_asks_to_recheck_elected(): void
    {
        $alpha = Candidate::where('name_fr', 'Alpha')->first();
        $alpha->update(['votes' => 100, 'is_elected' => true]);

        $this->import($this->xlsx([['Réf.', 'Voix'], [$alpha->id, 100]]))
            ->assertSessionHas('warnings', fn ($w) => ! collect($w)->contains(fn ($m) => str_contains($m, 'classement')));
        $this->import($this->xlsx([['Réf.', 'Voix'], [$alpha->id, 60]]))
            ->assertSessionHas('warnings', fn ($w) => str_contains($w[0], 'le classement a pu changer'));
    }

    public function test_downloading_the_template_leaves_no_empty_temp_file(): void
    {
        $before = glob(sys_get_temp_dir().'/voi*') ?: [];
        $this->actingAs($this->admin)->get(route('admin.candidates.results.template'))->assertOk();
        $new = array_diff(glob(sys_get_temp_dir().'/voi*') ?: [], $before);
        // Seul le .xlsx servi reste (supprimé après envoi par un vrai navigateur).
        $this->assertSame([], array_values(array_filter($new, fn ($f) => ! str_ends_with($f, '.xlsx'))));
        array_map('unlink', $new);
    }

    public function test_a_file_with_only_matricule_and_votes_is_enough(): void
    {
        // Excel a lu « 00102 » comme le nombre 102 : reconnu quand même (sans ambiguïté).
        $this->import($this->xlsx([['Matricule', 'Voix'], ['00101', 30], [102, 20], ['b-7', 10]]))->assertSessionHasNoErrors();
        $this->assertSame(['Alpha' => 30, 'Beta' => 20, 'Gamma' => 10], $this->votes());
    }

    public function test_unknown_or_contradictory_matricules_are_refused(): void
    {
        $beta = Candidate::where('name_fr', 'Beta')->value('id');
        $this->import($this->xlsx([['Matricule', 'Réf.', 'Voix'], ['99999', '', 5], ['00101', $beta, 7]]))
            ->assertSessionHas('importErrors', fn ($e) => str_contains($e[0], 'Ligne 2 : le matricule 99999 ne correspond à aucun candidat')
                && str_contains($e[1], 'Ligne 3 : le matricule 00101 et la réf. '.$beta.' désignent deux candidats différents'));
        $this->assertSame(['Alpha' => null, 'Beta' => null, 'Gamma' => null], $this->votes());
    }
}
