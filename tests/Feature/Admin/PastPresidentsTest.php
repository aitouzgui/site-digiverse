<?php

namespace Tests\Feature\Admin;

use App\Models\PastPresident;
use App\Models\Setting;
use App\Models\User;
use App\Support\HeritageShow;
use App\Support\PortraitProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PastPresidentsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.heritage.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.heritage.settings'))->assertRedirect(route('admin.login'));
    }

    public function test_pages_render_and_menu_links_the_gallery(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.heritage.index'))->assertOk()
            ->assertSee('La galerie est vide.')
            ->assertSee('href="'.route('admin.heritage.index').'"', false);
        $this->get(route('admin.heritage.create'))->assertOk()->assertSee('Nouveau Bâtonnier');
        $this->get(route('admin.heritage.settings'))->assertOk()
            ->assertSee('Mémoire du Barreau')
            ->assertSee('ذاكرة الهيئة');
    }

    public function test_new_entries_take_their_place_in_the_chronology_with_a_bounded_photo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post(route('admin.heritage.store'), ['name_fr' => 'Maître Récent', 'term_start' => 2000, 'term_end' => 2002, 'is_active' => '1'])->assertRedirect();
        $this->post(route('admin.heritage.store'), [
            'name_fr' => 'Maître Ancien', 'name_ar' => 'النقيب', 'term_start' => 1980, 'is_active' => '1',
            'photo' => UploadedFile::fake()->image('p.png', 2400, 3000),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(['Maître Ancien', 'Maître Récent'], PastPresident::ordered()->pluck('name_fr')->all());

        $old = PastPresident::where('name_fr', 'Maître Ancien')->first();
        $this->assertSame('1980 – ?', $old->termLabel());
        Storage::disk('public')->assertExists([$old->photo, PortraitProcessor::thumbPathFor($old->photo)]);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($old->photo));
        $this->assertSame(PortraitProcessor::MAX_EDGE, max($w, $h));

        $this->get(route('admin.heritage.index'))->assertOk()->assertSeeInOrder(['Maître Ancien', 'Maître Récent']);

        // Déplacer, retirer, supprimer.
        $this->post(route('admin.heritage.move', $old), ['direction' => 'down'])->assertRedirect();
        $this->assertSame(['Maître Récent', 'Maître Ancien'], PastPresident::ordered()->pluck('name_fr')->all());
        $this->post(route('admin.heritage.sort'))->assertRedirect();
        $this->assertSame(['Maître Ancien', 'Maître Récent'], PastPresident::ordered()->pluck('name_fr')->all());

        $this->put(route('admin.heritage.toggle', $old))->assertRedirect();
        $this->assertFalse($old->fresh()->is_active);

        $photo = $old->photo;
        $this->delete(route('admin.heritage.destroy', $old))->assertRedirect(route('admin.heritage.index'));
        Storage::disk('public')->assertMissing($photo);
    }

    public function test_public_page_is_hidden_until_an_entry_is_published(): void
    {
        PastPresident::create(['name_fr' => 'Maître Retiré', 'term_start' => 1990, 'is_active' => false]);

        $this->get('/fr/memoire-du-barreau')->assertNotFound();
        $this->get('/fr')->assertOk()->assertDontSee('memoire-du-barreau');
        $this->get('/sitemap.xml')->assertDontSee('memoire-du-barreau');
    }

    public function test_public_page_lists_published_entries_by_decade_in_each_language(): void
    {
        PastPresident::create(['name_fr' => 'Maître Premier', 'name_ar' => 'الأستاذ الأول', 'term_start' => 1959, 'term_end' => 1961,
            'biography_fr' => 'Bâtisseur de l’Ordre.', 'sort_order' => 1, 'is_active' => true]);
        PastPresident::create(['name_fr' => 'Maître Second', 'term_start' => 1975, 'term_end' => 1977, 'sort_order' => 2, 'is_active' => true]);
        PastPresident::create(['name_fr' => 'Maître Retiré', 'term_start' => 1980, 'sort_order' => 3, 'is_active' => false]);
        Setting::set(HeritageShow::INTRO_TITLE_FR, 'Hommage aux Bâtonniers');

        $this->get('/fr/memoire-du-barreau')->assertOk()
            ->assertSee('Hommage aux Bâtonniers')
            ->assertSeeInOrder(['Années 1950', '1959 – 1961', 'Maître Premier', 'Bâtisseur de l’Ordre.', 'Années 1970', 'Maître Second'])
            ->assertSee('الأستاذ الأول')
            ->assertDontSee('Maître Retiré');

        // Arabe : titre par défaut traduit, nom arabe en premier, repli sur le français.
        $this->get('/memoire-du-barreau')->assertOk()
            ->assertSee('ذاكرة الهيئة')
            ->assertSeeInOrder(['سنوات 1950', 'الأستاذ الأول', 'Maître Premier'])
            ->assertSee('Maître Second');

        $this->get('/fr')->assertSee(route('fr.heritage'));
        $this->get('/sitemap.xml')->assertSee(route('heritage'))->assertSee(route('fr.heritage'));
    }

    public function test_ceremony_follows_the_presentation_settings(): void
    {
        foreach ([1959, 1961, 1963] as $i => $year) {
            PastPresident::create(['name_fr' => "Maître N{$i}", 'term_start' => $year, 'sort_order' => $i + 1, 'is_active' => true]);
        }
        Setting::set(HeritageShow::SECONDS, '15');
        Setting::set(HeritageShow::STYLE, 'alternate');
        Setting::set(HeritageShow::SHOW_NUMBER, '1');
        Setting::set(HeritageShow::OUTRO_TEXT_FR, 'Merci aux Bâtonniers.');

        $html = $this->get('/fr/memoire-du-barreau')->assertOk()
            ->assertSee('Lancer la cérémonie')
            ->assertSee('data-mb-seconds="15"', false)
            ->assertSee('N° 3')
            ->assertSee('Merci aux Bâtonniers.')
            ->getContent();

        // Alternance : la double porte sur un portrait sur deux (le 2e).
        $this->assertSame(1, substr_count($html, 'class="mb-doors"'));
        // Un carton de décennie au premier portrait de chaque décennie seulement.
        $this->assertSame(2, substr_count($html, 'data-mb-chapter="'));
    }

    public function test_term_end_cannot_precede_term_start(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.heritage.store'), ['name_fr' => 'X', 'term_start' => 1990, 'term_end' => 1985])
            ->assertSessionHasErrors('term_end');
    }

    public function test_settings_are_saved_and_defaults_fall_back_by_language(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->put(route('admin.heritage.settings.update'), [
            'intro_title_fr' => 'Hommage', 'intro_title_ar' => '',
            'seconds' => 15, 'style' => 'doors', 'show_number' => '1',
            'soundtrack' => UploadedFile::fake()->create('son.mp3', 200, 'audio/mpeg'),
        ])->assertRedirect(route('admin.heritage.settings'))->assertSessionHasNoErrors();

        $this->assertSame('Hommage', HeritageShow::introTitle('fr'));
        $this->assertSame('ذاكرة الهيئة', HeritageShow::introTitle('ar'));
        $this->assertSame(15, HeritageShow::seconds());
        $this->assertSame('doors', HeritageShow::style());
        $this->assertTrue(HeritageShow::showNumber());
        $this->assertNotNull(HeritageShow::soundtrackPath());

        $sound = HeritageShow::soundtrackPath();
        $this->put(route('admin.heritage.settings.update'), ['seconds' => 15, 'style' => 'frame', 'show_number' => '0', 'remove_soundtrack' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertFalse(HeritageShow::showNumber());
        $this->assertNull(Setting::get(HeritageShow::SOUNDTRACK));
        Storage::disk('public')->assertMissing($sound);

        $this->put(route('admin.heritage.settings.update'), ['seconds' => 2, 'style' => 'autre'])
            ->assertSessionHasErrors(['seconds', 'style']);
    }
}
