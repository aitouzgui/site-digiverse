<?php

namespace Tests\Feature\Admin;

use App\Models\Candidate;
use App\Models\CouncilCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class CandidatesImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private CouncilCategory $catA;

    private CouncilCategory $catB;

    /** @var list<string> */
    private array $tmpFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->catA = CouncilCategory::create(['name_fr' => 'Catégorie 1', 'name_ar' => 'الفئة 1', 'seats' => 9, 'position' => 1]);
        $this->catB = CouncilCategory::create(['name_fr' => 'Catégorie 2', 'seats' => 2, 'position' => 2]);
    }

    protected function tearDown(): void
    {
        array_map(fn ($f) => @unlink($f), $this->tmpFiles);
        parent::tearDown();
    }

    private function tmp(string $extension): string
    {
        $base = tempnam(sys_get_temp_dir(), 'ct');
        @unlink($base);

        return $this->tmpFiles[] = $base.'.'.$extension;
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

        return new UploadedFile($path, 'candidats.xlsx', null, null, true);
    }

    /** Par défaut, catégorie et liste lues dans le fichier (« file ») ; $target pour les choisir comme à l'écran. */
    private function import(UploadedFile $file, string $category = 'conseil', bool $publish = true, array $target = ['council_category' => 'file', 'list' => 'file'])
    {
        return $this->actingAs($this->admin)->post(route('admin.candidates.import.store'),
            ['category' => $category, 'file' => $file] + $target + ($publish ? ['publish' => '1'] : []))->assertRedirect();
    }

    private const HEAD = ['Matricule', 'Nom', 'Nom en arabe', 'Date d’enregistrement', 'Catégorie', 'Liste', 'N°'];

    public function test_a_council_list_is_imported_with_numbers_categories_and_dates(): void
    {
        $this->import($this->xlsx([
            self::HEAD,
            ['02007', 'Alpha Avocat', 'ألفا', '12/03/2004', 'Catégorie 1', 'Liste générale', 3],
            ['118', 'Beta Avocate', '', '2010-01-05', 'الفئة 1', 'Liste des femmes', ''],
            ['B-7', 'Gamma Avocat', '', '', 'catégorie 2', '', ''],
            ['55', 'Delta Avocat', '', '', 'Catégorie 1', 'générale', ''],
        ]))->assertRedirect(route('admin.candidates.import', ['category' => 'conseil', 'council_category' => 'file', 'list' => 'file']))
            ->assertSessionHasNoErrors()->assertSessionHas('status', fn ($s) => str_contains($s, '4 candidat(s) ajouté(s) et publié(s)'));

        $alpha = Candidate::where('matricule', '02007')->firstOrFail();
        $this->assertSame(['conseil', $this->catA->id, 'general', 3, '2004-03-12', 2004, 'ألفا', true],
            [$alpha->category, $alpha->council_category_id, $alpha->list, $alpha->ballot_order, $alpha->registered_at->toDateString(), $alpha->bar_since, $alpha->name_ar, $alpha->is_published]);
        $this->assertSame(['women', 1], [Candidate::where('matricule', '118')->value('list'), Candidate::where('matricule', '118')->value('ballot_order')]);
        $this->assertSame([$this->catB->id, 1], [Candidate::where('matricule', 'B-7')->value('council_category_id'), Candidate::where('matricule', 'B-7')->value('ballot_order')]);
        $this->assertSame(4, Candidate::where('matricule', '55')->value('ballot_order'), 'Sans n° : à la suite de la liste.');
    }

    public function test_reimporting_updates_by_matricule_without_duplicates_or_erasing(): void
    {
        $this->import($this->xlsx([self::HEAD, ['02007', 'Alpha', 'ألفا', '12/03/2004', 'Catégorie 1', '', 1], ['300', 'Beta', '', '', 'Catégorie 1', '', 2]]));
        // Excel a perdu le zéro (2007) ; les deux échangent leur n° ; nom arabe et date laissés vides.
        $this->import($this->xlsx([self::HEAD, [2007, 'Alpha Renommé', '', '', 'Catégorie 1', '', 2], ['300', 'Beta', '', '', 'Catégorie 1', '', 1]]))
            ->assertSessionHasNoErrors()->assertSessionHas('status', fn ($s) => str_contains($s, '0 candidat(s) ajouté(s), 2 mis à jour'));

        $this->assertSame(2, Candidate::count());
        $alpha = Candidate::where('matricule', '02007')->firstOrFail();
        $this->assertSame(['Alpha Renommé', 2, 'ألفا', '2004-03-12'], [$alpha->name_fr, $alpha->ballot_order, $alpha->name_ar, $alpha->registered_at->toDateString()]);
        $this->assertSame(1, Candidate::where('matricule', '300')->value('ballot_order'));
    }

    public function test_one_bad_line_rejects_the_whole_file_with_every_reason(): void
    {
        Candidate::create(['category' => 'conseil', 'council_category_id' => $this->catA->id, 'list' => 'general', 'ballot_order' => 5, 'matricule' => '999', 'name_fr' => 'Déjà là']);

        $this->import($this->xlsx([
            self::HEAD,
            ['10', 'Bon', '', '', 'Catégorie 1', '', 1],
            ['', 'Sans matricule', '', '', 'Catégorie 1', '', ''],
            ['11', '', '', '31/02/2004', 'Inconnue', 'Autre', ''],
            ['10', 'Doublon', '', '', 'Catégorie 1', '', ''],
            ['12', 'Numéro pris', '', '', 'Catégorie 1', '', 5],
            ['13', 'Futur', '', '01/01/2099', 'Catégorie 1', '', ''],
        ]))->assertSessionHasErrors('file')->assertSessionHas('importErrors', function ($e) {
            return count($e) === 5
                && str_contains($e[0], 'Ligne 3 : matricule manquant')
                && str_contains($e[1], 'Ligne 4 : nom manquant ; « 31/02/2004 » n’est pas une date')
                && str_contains($e[1], '« Autre » n’est pas une liste') && str_contains($e[1], '« Inconnue » n’est pas une catégorie du Conseil')
                && str_contains($e[2], 'Ligne 5 : matricule 10 déjà présent ligne 2')
                && str_contains($e[3], 'Ligne 7 : date d’enregistrement hors limites')
                && str_contains($e[4], 'Ligne 6 : n° d’ordre 5 déjà pris dans cette liste par Déjà là');
        });
        $this->assertSame(['Déjà là'], Candidate::pluck('name_fr')->all(), 'Rien n’est enregistré.');
    }

    public function test_a_digiveille_vote_export_is_read_as_is(): void
    {
        $this->import($this->xlsx([
            ['position', 'matricule', 'nom_fr', 'nom_ar', 'sexe', 'categorie', 'liste'],
            [1, '00412', 'Epsilon', 'إبسيلون', 'Homme', 'Catégorie 1', 'générale'],
            [1, '00413', 'Zeta', '', 'Femme', 'Catégorie 1', 'femmes'],
        ]), publish: false)->assertSessionHasNoErrors();

        $this->assertSame([['00412', 'general', 1, false], ['00413', 'women', 1, false]],
            Candidate::orderBy('matricule')->get()->map(fn ($c) => [$c->matricule, $c->list, $c->ballot_order, $c->is_published])->all());
    }

    public function test_batonnier_import_ignores_category_and_list(): void
    {
        $this->import($this->xlsx([['Matricule', 'Nom', 'Liste'], ['77', 'Bâtonnier Un', 'Liste des femmes'], ['78', 'Bâtonnier Deux', '']]), 'batonnier')
            ->assertSessionHasNoErrors();
        $this->assertSame([['general', null, 1], ['general', null, 2]],
            Candidate::where('category', 'batonnier')->orderBy('matricule')->get()->map(fn ($c) => [$c->list, $c->council_category_id, $c->ballot_order])->all());
    }

    public function test_a_french_excel_csv_with_dates_is_read(): void
    {
        $path = $this->tmp('csv');
        file_put_contents($path, mb_convert_encoding("Matricule;Nom;Date d'enregistrement;Catégorie\n501;Éta Avocate;1/3/2004;Catégorie 2\n", 'Windows-1252', 'UTF-8'));

        $this->import(new UploadedFile($path, 'c.csv', 'text/csv', null, true))->assertSessionHasNoErrors();
        $this->assertSame(['Éta Avocate', '2004-03-01', $this->catB->id], [Candidate::value('name_fr'), Candidate::first()->registered_at->toDateString(), Candidate::value('council_category_id')]);
    }

    public function test_the_template_lists_existing_candidates_and_reimports_unchanged(): void
    {
        $this->import($this->xlsx([self::HEAD, ['02007', 'Alpha', 'ألفا', '12/03/2004', 'Catégorie 2', 'Liste des femmes', 4]]));

        $response = $this->actingAs($this->admin)->get(route('admin.candidates.import.template', ['category' => 'conseil', 'council_category' => 'file', 'list' => 'file']))->assertOk();
        $this->tmpFiles[] = $response->getFile()->getPathname();
        $reader = new Reader;
        $reader->open($response->getFile()->getPathname());
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();
        $this->assertSame([self::HEAD, ['02007', 'Alpha', 'ألفا', '12/03/2004', 'Catégorie 2', 'Liste des femmes', 4]], $rows);

        $this->import($this->xlsx($rows))->assertSessionHasNoErrors()->assertSessionHas('status', fn ($s) => str_contains($s, '1 inchangé'));
    }

    public function test_import_is_refused_while_results_are_online_and_for_non_admins(): void
    {
        Setting::set('candidates_results_published', '1');
        $this->import($this->xlsx([self::HEAD, ['1', 'X', '', '', 'Catégorie 1', '', '']]))->assertSessionHasErrors('file');
        $this->assertSame(0, Candidate::count());

        $this->actingAs(User::factory()->create())->get(route('admin.candidates.import'))->assertRedirect(route('admin.login'));
    }

    public function test_the_import_page_renders_for_both_elections(): void
    {
        $this->actingAs($this->admin)->get(route('admin.candidates.import', ['category' => 'conseil']))->assertOk()
            ->assertSee('Importer le fichier rempli')->assertSee('Choisie à l’écran (Catégorie 1)');
        $this->actingAs($this->admin)->get(route('admin.candidates.import', ['category' => 'conseil', 'council_category' => 'file', 'list' => 'file']))->assertOk()
            ->assertSee('Catégorie 1, Catégorie 2');
        $this->actingAs($this->admin)->get(route('admin.candidates.import', ['category' => 'batonnier']))->assertOk()
            ->assertDontSee('Nom exact d’une catégorie du Conseil');
        $this->actingAs($this->admin)->get(route('admin.candidates.index'))->assertSee('Importer (Excel)');
    }

    public function test_category_and_list_chosen_on_screen_apply_to_the_whole_file(): void
    {
        $target = ['council_category' => (string) $this->catB->id, 'list' => 'women'];
        $this->import($this->xlsx([['Matricule', 'Nom', 'N°'], ['601', 'Femme Un', ''], ['602', 'Femme Deux', '']]), target: $target)
            ->assertRedirect(route('admin.candidates.import', ['category' => 'conseil', 'council_category' => $this->catB->id, 'list' => 'women']))
            ->assertSessionHasNoErrors();

        $this->assertSame([[$this->catB->id, 'women', 1], [$this->catB->id, 'women', 2]],
            Candidate::orderBy('matricule')->get()->map(fn ($c) => [$c->council_category_id, $c->list, $c->ballot_order])->all());
    }

    public function test_a_column_contradicting_the_screen_choice_is_refused(): void
    {
        $target = ['council_category' => (string) $this->catA->id, 'list' => 'general'];
        $this->import($this->xlsx([
            ['Matricule', 'Nom', 'Catégorie', 'Liste'],
            ['701', 'Conforme', 'Catégorie 1', 'Liste générale'],
            ['702', 'Autre catégorie', 'Catégorie 2', ''],
            ['703', 'Autre liste', '', 'Liste des femmes'],
        ]), target: $target)->assertSessionHas('importErrors', fn ($e) => count($e) === 2
            && str_contains($e[0], 'Ligne 3 : la colonne Catégorie indique « Catégorie 2 », or l’import est pour « Catégorie 1 »')
            && str_contains($e[1], 'Ligne 4 : la colonne Liste indique « Liste des femmes », or l’import est pour la liste générale'));
        $this->assertSame(0, Candidate::count());
    }

    public function test_the_page_defaults_to_the_first_category_and_the_general_list_and_filters_the_template(): void
    {
        $this->actingAs($this->admin)->get(route('admin.candidates.import', ['category' => 'conseil']))->assertOk()
            ->assertSee('<option value="'.$this->catA->id.'" selected>Catégorie 1</option>', false)
            ->assertSee('<option value="general" selected>Liste générale</option>', false)
            ->assertSee('Conseil de l’Ordre · Catégorie 1 · Liste générale');

        $this->import($this->xlsx([self::HEAD, ['801', 'Générale A', '', '', 'Catégorie 1', '', ''], ['802', 'Femme A', '', '', 'Catégorie 1', 'Liste des femmes', '']]));
        $response = $this->actingAs($this->admin)->get(route('admin.candidates.import.template', ['category' => 'conseil', 'council_category' => $this->catA->id, 'list' => 'women']))->assertOk();
        $this->tmpFiles[] = $response->getFile()->getPathname();
        $this->assertStringContainsString('liste-des-femmes', $response->headers->get('content-disposition'));
        $reader = new Reader;
        $reader->open($response->getFile()->getPathname());
        $names = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $names[] = $row->toArray()[1];
            }
        }
        $reader->close();
        $this->assertSame(['Nom', 'Femme A'], $names);
    }
}
