<?php

namespace Tests\Feature\Admin;

use App\Models\Candidate;
use App\Models\CandidateResultLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidatePhotosImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    /** @var list<string> */
    private array $tmpFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    protected function tearDown(): void
    {
        array_map(fn ($f) => @unlink($f), $this->tmpFiles);
        parent::tearDown();
    }

    private function candidate(string $matricule, array $attributes = []): Candidate
    {
        static $n = 0;

        return Candidate::create([
            'category' => 'conseil', 'list' => 'general', 'ballot_order' => ++$n, 'matricule' => $matricule,
            'name_fr' => 'Nom '.$matricule, 'is_published' => true, ...$attributes,
        ]);
    }

    private function jpeg(): string
    {
        $image = imagecreatetruecolor(80, 100);
        ob_start();
        imagejpeg($image);

        return (string) ob_get_clean();
    }

    /** @param array<string, string> $files nom => contenu */
    private function zip(array $files): UploadedFile
    {
        $this->tmpFiles[] = $path = tempnam(sys_get_temp_dir(), 'ph').'.zip';
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return new UploadedFile($path, 'photos.zip', null, null, true);
    }

    private function import(UploadedFile $file, array $data = [])
    {
        return $this->actingAs($this->admin)->post(route('admin.candidates.import.photos'), ['category' => 'conseil', 'photos' => $file, ...$data]);
    }

    public function test_photos_are_matched_by_matricule_with_or_without_leading_zeros_and_folder(): void
    {
        $a = $this->candidate('318');
        $b = $this->candidate('02007');
        $other = $this->candidate('318', ['category' => 'batonnier']);

        $this->import($this->zip(['photos/00318.jpg' => $this->jpeg(), '2007.JPG' => $this->jpeg()]))
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('status', fn ($s) => str_contains($s, '2 photo(s) ajoutée(s)'));

        Storage::disk('public')->assertExists([$a->refresh()->photo_path, $b->refresh()->photo_path]);
        $this->assertNull($other->refresh()->photo_path, 'Même matricule, autre élection : inchangé.');
        $log = CandidateResultLog::where('action', 'photos_imported')->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertCount(2, $log->changes);
    }

    public function test_existing_photos_are_kept_unless_replacement_is_requested(): void
    {
        Storage::disk('public')->put('candidates/old.webp', 'x');
        $c = $this->candidate('318', ['photo_path' => 'candidates/old.webp']);

        $this->import($this->zip(['318.jpg' => $this->jpeg()]))->assertSessionHas('status', fn ($s) => str_contains($s, '1 déjà présente(s)'));
        $this->assertSame('candidates/old.webp', $c->refresh()->photo_path);
        $this->assertSame(0, CandidateResultLog::count());

        $this->import($this->zip(['318.jpg' => $this->jpeg()]), ['replace' => '1'])->assertSessionHasNoErrors();
        $this->assertNotSame('candidates/old.webp', $c->refresh()->photo_path);
        Storage::disk('public')->assertExists($c->photo_path)->assertMissing('candidates/old.webp');
    }

    public function test_unusable_files_are_listed_without_blocking_the_others(): void
    {
        $good = $this->candidate('318');
        $bad = $this->candidate('590');

        $this->import($this->zip([
            '318.jpg' => $this->jpeg(), '318.png' => $this->jpeg(), '590.jpg' => 'pas une image', '999.jpg' => $this->jpeg(),
            'lisez-moi.txt' => 'x', '__MACOSX/._318.jpg' => 'x', '.DS_Store' => 'x',
        ]))->assertSessionHas('photoIssues', fn ($issues) => count($issues) === 4
            && collect($issues)->contains(fn ($i) => str_contains($i, '590.jpg'))
            && collect($issues)->contains(fn ($i) => str_contains($i, '999.jpg') && str_contains($i, 'matricule')));

        $this->assertNotNull($good->refresh()->photo_path);
        $this->assertNull($bad->refresh()->photo_path);
        $this->assertCount(1, Storage::disk('public')->allFiles('candidates'));
    }

    public function test_a_matricule_that_fits_two_candidates_is_not_guessed(): void
    {
        $a = $this->candidate('0318');
        $b = $this->candidate('00318');

        $this->import($this->zip(['318.jpg' => $this->jpeg()]))->assertSessionHas('photoIssues');
        $this->assertNull($a->refresh()->photo_path);
        $this->assertNull($b->refresh()->photo_path);
    }

    public function test_the_upload_must_be_a_readable_zip_sent_by_an_admin(): void
    {
        $this->post(route('admin.candidates.import.photos'))->assertRedirect(route('admin.login'));
        $this->import(UploadedFile::fake()->createWithContent('photos.zip', 'pas un zip'))->assertSessionHasErrors('photos');
        $this->import(UploadedFile::fake()->create('photo.jpg', 5))->assertSessionHasErrors('photos');
        $this->get(route('admin.candidates.import', ['category' => 'conseil']))->assertOk()
            ->assertSee(route('admin.candidates.import.photos'), false)->assertSee('name="photos"', false);
    }
}
