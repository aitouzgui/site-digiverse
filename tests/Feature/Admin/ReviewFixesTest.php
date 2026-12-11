<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\DemoRequestController;
use App\Models\DemoRequest;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_export_neutralises_formulas_but_keeps_phone_numbers(): void
    {
        $this->assertSame("'=HYPERLINK(\"http://x\")", DemoRequestController::csvSafe('=HYPERLINK("http://x")'));
        $this->assertSame("'@SUM(1)", DemoRequestController::csvSafe('@SUM(1)'));
        $this->assertSame("'+cmd|'/c calc'!A0", DemoRequestController::csvSafe("+cmd|'/c calc'!A0"));
        $this->assertSame("'-2+3+cmd|x", DemoRequestController::csvSafe('-2+3+cmd|x'));
        $this->assertSame('+212 6 60 75 26 03', DemoRequestController::csvSafe('+212 6 60 75 26 03'));
        $this->assertSame('Express Atlas', DemoRequestController::csvSafe('Express Atlas'));
        $this->assertSame(42, DemoRequestController::csvSafe(42));

        DemoRequest::create(['name' => 'X', 'email' => 'x@example.com', 'company' => '=1+1']);
        $csv = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.demo-requests.export'))->streamedContent();
        $this->assertStringContainsString("'=1+1", $csv);
    }

    public function test_whatsapp_numbers_are_internationalised(): void
    {
        $this->assertSame('212660752603', Phone::whatsapp('06 60 75 26 03'));
        $this->assertSame('212712345678', Phone::whatsapp('07.12.34.56.78'));
        $this->assertSame('212660752603', Phone::whatsapp('+212 660-752603'));
        $this->assertSame('212660752603', Phone::whatsapp('00212660752603'));
        $this->assertSame('33612345678', Phone::whatsapp('+33 6 12 34 56 78'));
        $this->assertNull(Phone::whatsapp('12'));
        $this->assertNull(Phone::whatsapp(null));
        $this->assertSame('+212660752603', Phone::tel('+212 660-75 26 03'));
        $this->assertSame('0660752603', Phone::tel('06 60 75 26 03'));
    }

    public function test_admin_password_can_be_reset_from_the_command_line(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'boss@example.com']);

        $this->artisan('admin:create', ['--email' => 'boss@example.com', '--reset-password' => true])
            ->expectsQuestion('Mot de passe (10 caractères min.)', 'nouveau-secret-123')
            ->expectsQuestion('Confirmation', 'nouveau-secret-123')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('nouveau-secret-123', $admin->fresh()->password));
    }

    public function test_password_reset_rejects_mismatched_confirmation(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'boss@example.com']);

        $this->artisan('admin:create', ['--email' => 'boss@example.com', '--reset-password' => true])
            ->expectsQuestion('Mot de passe (10 caractères min.)', 'nouveau-secret-123')
            ->expectsQuestion('Confirmation', 'autre-chose-456')
            ->assertFailed();

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_public_pages_send_security_headers(): void
    {
        $this->get('/fr')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_home_page_exposes_faq_structured_data_in_both_languages(): void
    {
        $this->get('/fr')->assertSee('"@type":"FAQPage"', false)->assertSee('Avocatique X fonctionne-t-il avec Mahakim.ma ?');
        if (in_array('ar', $this->locales(), true)) {
            $this->get('/')->assertSee('"@type":"FAQPage"', false)->assertSee('"inLanguage":"ar"', false);
        }
    }

    public function test_demo_email_renders_for_an_unsaved_example(): void
    {
        // Ce que /preview/email-demo affiche quand la base est vide (route réservée à l'environnement local).
        $html = (new \App\Mail\DemoRequestReceived(new DemoRequest([
            'name' => 'Ahmed Benali', 'email' => 'ahmed@exemple.ma', 'company' => 'Express Maroc',
        ])))->render();

        $this->assertStringContainsString('Express Maroc', $html);
        $this->get('/preview/email-demo')->assertNotFound(); // pas exposée hors environnement local
    }

    public function test_app_uses_morocco_timezone(): void
    {
        $this->assertSame('Africa/Casablanca', config('app.timezone'));
    }
}
