<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withConfirmedPassword();
    }

    private function site(array $overrides = []): array
    {
        return [...[
            'name' => 'Digiverse', 'avocatique_url' => 'https://avocatiquex.com/',
            'email' => 'bonjour@exemple.ma', 'phone' => '+212 5 22 11 22 33', 'whatsapp' => '06 61 22 33 44',
            'address' => '10 rue Exemple, Casablanca', 'address_ar' => '10 زنقة المثال، الدار البيضاء',
            'city' => 'Casablanca', 'since' => 1995,
            'linkedin' => 'https://www.linkedin.com/company/exemple', 'facebook' => '', 'instagram' => '',
        ], ...$overrides];
    }

    public function test_settings_screen_is_prefilled_from_the_configuration_until_first_save(): void
    {
        config(['site.email' => 'depuis-config@exemple.ma']);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Coordonnées du site')
            ->assertSee('value="depuis-config@exemple.ma"', false)
            ->assertSee('Valeurs actuelles issues du fichier de configuration');
    }

    public function test_saved_details_replace_the_configuration_on_the_public_site(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.site'), ['site' => $this->site()])
            ->assertSessionHasNoErrors();
        auth()->logout();

        $this->assertSame('212661223344', Setting::get('site_whatsapp'), 'WhatsApp normalisé au format wa.me.');

        $this->get(route('fr.home'))->assertOk()
            ->assertSee('bonjour@exemple.ma')
            ->assertSee('10 rue Exemple, Casablanca')
            ->assertSee('https://wa.me/212661223344', false)
            ->assertSee('https://www.linkedin.com/company/exemple', false);

        $this->get(route('home'))->assertSee('10 زنقة المثال، الدار البيضاء');
    }

    public function test_an_emptied_field_hides_the_element_even_if_the_env_sets_it(): void
    {
        config(['site.phone' => '+212 5 00 00 00 00', 'site.whatsapp' => '212600000000']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.site'), ['site' => $this->site(['phone' => '', 'whatsapp' => ''])])
            ->assertSessionHasNoErrors();
        auth()->logout();

        $this->get(route('fr.home'))->assertDontSee('wa.me/', false)->assertDontSee('+212 5 00 00 00 00');
    }

    public function test_site_name_and_avocatique_url_come_from_the_back_office(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.site'), ['site' => $this->site(['name' => 'Marque Test', 'avocatique_url' => 'https://www.avocatique-test.example/'])])
            ->assertSessionHasNoErrors();
        auth()->logout();

        $this->get(route('fr.home'))
            ->assertSee('<meta property="og:site_name" content="Marque Test">', false)
            ->assertSee('"name":"Marque Test"', false);
        $this->get(route('fr.about'))->assertSee('— Marque Test</title>', false);
        $this->get(route('fr.pages.avocatique-x'))
            ->assertSee('href="https://www.avocatique-test.example/"', false);
        $this->get(route('fr.legal.mentions'))->assertSee('dont avocatique-test.example.');
    }

    public function test_an_empty_avocatique_url_hides_the_official_site_button(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.site'), ['site' => $this->site(['avocatique_url' => ''])])
            ->assertSessionHasNoErrors();
        auth()->logout();

        $this->get(route('fr.pages.avocatique-x'))
            ->assertOk()->assertDontSee('Site officiel Avocatique X');
    }

    public function test_boutique_page_and_footer_link_to_the_online_shop_in_both_languages(): void
    {
        $this->get(route('fr.pages.boutique'))->assertOk()
            ->assertSee('href="https://digiverseboutique.com/"', false)
            ->assertSee('Visiter la boutique en ligne');
        $this->get(route('pages.boutique'))->assertOk()->assertSee('زيارة المتجر الإلكتروني');
        $this->get(route('fr.home'))->assertSee('href="https://digiverseboutique.com/" target="_blank" rel="noopener"', false);

        // Menu principal (ordinateur et mobile), sur toutes les pages.
        $this->get(route('fr.about'))->assertSee('Visiter la boutique');
        $this->get(route('about'))->assertSee('زيارة المتجر');
    }

    public function test_shop_url_keeps_its_default_when_details_were_saved_before_it_existed(): void
    {
        // Coordonnées enregistrées avant l'ajout du champ « Boutique en ligne ».
        Setting::set('site_name', 'Digiverse');
        Setting::set('site_email', 'bonjour@exemple.ma');
        Setting::set('site_settings_saved', '1');

        $this->get(route('fr.pages.boutique'))->assertSee('href="https://digiverseboutique.com/"', false);
    }

    public function test_shop_url_comes_from_the_back_office_and_an_empty_value_hides_it(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->put(route('admin.settings.site'), ['site' => $this->site(['boutique_url' => 'https://boutique-test.example/'])])
            ->assertSessionHasNoErrors();
        $this->get(route('fr.pages.boutique'))->assertSee('href="https://boutique-test.example/"', false);

        $this->actingAs($admin)
            ->put(route('admin.settings.site'), ['site' => $this->site(['boutique_url' => ''])])
            ->assertSessionHasNoErrors();
        $this->get(route('fr.pages.boutique'))->assertDontSee('Visiter la boutique en ligne');
        $this->get(route('fr.home'))->assertDontSee('Boutique en ligne')->assertDontSee('Visiter la boutique');
    }

    public function test_the_page_title_and_the_404_page_follow_the_site_name(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.site'), ['site' => $this->site(['name' => 'Marque Test', 'since' => 2001])])
            ->assertRedirect(route('admin.settings.edit').'#coordonnees');
        auth()->logout();

        $this->get(route('fr.home'))->assertSee('<title>Marque Test — Logiciels, vote électronique et IA au Maroc depuis 2001</title>', false);
        $this->get(route('home'))->assertSee('Marque Test — برامج مهنية');
        $this->get('/page-qui-n-existe-pas')->assertNotFound()->assertSee('— Marque Test</title>', false);
    }

    public function test_founding_year_and_name_follow_the_settings_everywhere(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.site'), ['site' => $this->site(['name' => 'Marque Test', 'since' => 2001])]);

        $this->get(route('admin.dashboard'))->assertSee('Back office Marque Test');
        auth()->logout();

        $this->get(route('fr.home'))->assertSee('content="Marque Test, entreprise marocaine depuis 2001 :', false)->assertDontSee('1995');
        $this->get(route('home'))->assertSee('Marque Test، شركة مغربية منذ 2001');
        $this->get(route('fr.about'))->assertSee('active depuis 2001 à Casablanca', false);
        $this->get(route('admin.login'))->assertSee('Back office Marque Test');

        $mail = (new \App\Mail\ContactReceived('Nom', 'nom@exemple.ma', null, 'Sujet', 'Message'))->render();
        $this->assertStringContainsString('depuis 2001', $mail);
        $this->assertStringNotContainsString('Digiverse', $mail);
    }

    public function test_foreign_whatsapp_numbers_are_grouped(): void
    {
        $this->assertSame('+33 6 12 34 56 78', \App\Support\Phone::display('33612345678'));
        $this->assertSame('+216 98 12 34 56', \App\Support\Phone::display('21698123456'));
    }

    public function test_whatsapp_is_shown_back_in_a_readable_format(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->put(route('admin.settings.site'), ['site' => $this->site(['whatsapp' => '0661223344'])]);

        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertSee('value="+212 6 61 22 33 44"', false);
    }

    public function test_saving_other_settings_never_freezes_the_site_details(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.update'), ['notify_emails' => 'equipe@exemple.ma', 'site' => $this->site(['name' => 'Ignoré'])])
            ->assertSessionHasNoErrors();

        $this->assertFalse(SiteSettings::stored());
        $this->assertNull(Setting::get('site_name'));
    }

    public function test_invalid_details_are_refused(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.site'), ['site' => $this->site([
                'name' => '', 'avocatique_url' => 'http://non-securise.example',
                'email' => 'pas-un-email', 'whatsapp' => '12', 'facebook' => 'http://non-securise.example', 'since' => 1800, 'address' => '',
            ])])
            ->assertSessionHasErrors(['site.name', 'site.avocatique_url', 'site.email', 'site.whatsapp', 'site.facebook', 'site.since', 'site.address']);

        $this->assertFalse(SiteSettings::stored());
    }

    public function test_settings_saved_without_the_section_leave_the_details_untouched(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.update'), ['notify_emails' => 'equipe@exemple.ma'])
            ->assertSessionHasNoErrors();

        $this->assertFalse(SiteSettings::stored());
    }
}
