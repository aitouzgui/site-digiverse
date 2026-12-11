<?php

namespace Tests\Feature\Admin;

use App\Models\Candidate;
use App\Models\CandidateResultLog;
use App\Models\ContactMessage;
use App\Models\DemoRequest;
use App\Models\User;
use App\Support\FormGuard;
use App\Support\LeadNotifier;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustHosts;
use Tests\TestCase;

/** Correctifs de l'audit de sécurité : en-tête Host, mot de passe redemandé, 2FA exigée, droits, CSP, anti-spam. */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_application_host_is_trusted(): void
    {
        $this->assertTrue(app(Kernel::class)->hasMiddleware(TrustHosts::class));

        $host = parse_url(config('app.url'), PHP_URL_HOST);
        $patterns = app(TrustHosts::class)->hosts();
        $matches = fn (string $candidate) => collect($patterns)->contains(fn ($p) => preg_match('{'.$p.'}i', $candidate));

        $this->assertTrue($matches($host));
        $this->assertFalse($matches('evil.example'));
    }

    public function test_sensitive_screens_ask_for_the_password_again(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['admin.users.index', 'admin.settings.edit'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertRedirect(route('admin.password.confirm'));
        }
        // Un envoi direct (sans passer par la page) est refusé aussi : aucun compte créé.
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Intrus', 'email' => 'intrus@example.ma', 'password' => 'motdepasse-long', 'password_confirmation' => 'motdepasse-long',
        ])->assertRedirect(route('admin.password.confirm'));
        $this->assertNull(User::where('email', 'intrus@example.ma')->first());
    }

    public function test_confirming_the_password_opens_the_screen_for_a_while(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.users.index'));
        $this->actingAs($admin)->get(route('admin.password.confirm'))->assertOk()->assertSee('Confirmez votre mot de passe');
        $this->actingAs($admin)->post(route('admin.password.confirm.store'), ['password' => 'nope'])->assertSessionHasErrors('password');
        $this->actingAs($admin)->post(route('admin.password.confirm.store'), ['password' => 'password'])
            ->assertRedirect(route('admin.users.index'));
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();

        $this->travel(31)->minutes();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertRedirect(route('admin.password.confirm'));
    }

    public function test_changing_the_email_needs_the_current_password(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'avant@example.ma']);

        $this->actingAs($admin)->put(route('admin.profile.update'), ['name' => 'Nouveau nom', 'email' => 'avant@example.ma'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Nouveau nom', $admin->fresh()->name);

        $this->actingAs($admin)->put(route('admin.profile.update'), ['name' => 'Nouveau nom', 'email' => 'pirate@example.ma'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($admin)->put(route('admin.profile.update'), ['name' => 'Nouveau nom', 'email' => 'pirate@example.ma', 'current_password' => 'nope'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame('avant@example.ma', $admin->fresh()->email);

        $this->actingAs($admin)->put(route('admin.profile.update'), ['name' => 'Nouveau nom', 'email' => 'apres@example.ma', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->assertSame('apres@example.ma', $admin->fresh()->email);
    }

    public function test_managing_results_requires_two_factor(): void
    {
        $candidate = Candidate::create([
            'category' => 'batonnier', 'list' => 'general', 'ballot_order' => 1, 'matricule' => '00101',
            'name_fr' => 'Alpha', 'name_ar' => 'ألفا', 'is_published' => true,
        ]);
        $manager = User::factory()->admin()->create(['can_manage_results' => true]);

        $this->assertFalse($manager->can('manage-results'));
        $this->actingAs($manager)->get(route('admin.candidates.results'))->assertOk()->assertSee('Double authentification requise');
        $this->actingAs($manager)->put(route('admin.candidates.results.save'), ['votes' => [$candidate->id => 50], 'action' => 'save'])
            ->assertForbidden();
        $this->assertNull($candidate->fresh()->votes);

        $manager->forceFill(['two_factor_secret' => \App\Support\Totp::generateSecret(), 'two_factor_confirmed_at' => now()])->save();
        $this->assertTrue($manager->fresh()->can('manage-results'));
    }

    // ── Point 6 : droit « administrateurs » ───────────────────────────

    public function test_only_designated_admins_can_add_or_remove_admins(): void
    {
        $this->withConfirmedPassword();
        $reader = User::factory()->admin()->create(['name' => 'Lecteur']);
        $manager = User::factory()->usersManager()->create();

        $this->actingAs($reader)->get(route('admin.users.index'))->assertOk()
            ->assertSee('Lecture seule.')->assertDontSee('Ajouter un administrateur');
        $this->actingAs($reader)->post(route('admin.users.store'), [
            'name' => 'Complice', 'email' => 'complice@example.ma', 'password' => 'motdepasse-long', 'password_confirmation' => 'motdepasse-long',
        ])->assertForbidden();
        $this->actingAs($reader)->delete(route('admin.users.destroy', $manager))->assertForbidden();
        $this->actingAs($reader)->put(route('admin.users.users-access', $reader), ['can_manage_users' => 1])->assertForbidden();
        $this->assertNull(User::where('email', 'complice@example.ma')->first());
        $this->assertFalse($reader->fresh()->can_manage_users);

        $this->actingAs($manager)->get(route('admin.users.index'))->assertOk()->assertSee('Ajouter un administrateur');
        $this->actingAs($manager)->put(route('admin.users.users-access', $reader), ['can_manage_users' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($reader->fresh()->can_manage_users);
        $this->actingAs($manager)->put(route('admin.users.users-access', $reader), ['can_manage_users' => 0]);
        $this->assertFalse($reader->fresh()->can_manage_users);
        $this->actingAs($manager)->delete(route('admin.users.destroy', $reader))->assertSessionHasNoErrors();
        $this->assertModelMissing($reader);
    }

    public function test_the_last_admin_manager_keeps_the_right(): void
    {
        $this->withConfirmedPassword();
        $manager = User::factory()->usersManager()->create();

        $this->actingAs($manager)->put(route('admin.users.users-access', $manager), ['can_manage_users' => 0])->assertSessionHasErrors('user');
        $this->assertTrue($manager->fresh()->can_manage_users);
    }

    // ── Point 7 : voix enregistrées en une seule fois ─────────────────

    public function test_a_failure_while_saving_results_saves_no_votes(): void
    {
        $candidate = Candidate::create([
            'category' => 'batonnier', 'list' => 'general', 'ballot_order' => 1, 'matricule' => '00101',
            'name_fr' => 'Alpha', 'name_ar' => 'ألفا', 'is_published' => true,
        ]);
        CandidateResultLog::creating(fn () => throw new \RuntimeException('Journal indisponible'));

        $this->actingAs(User::factory()->resultsManager()->create())
            ->put(route('admin.candidates.results.save'), ['votes' => [$candidate->id => 50], 'action' => 'save'])
            ->assertServerError();
        $this->assertNull($candidate->fresh()->votes, 'Sans entrée au journal, aucune voix n’est enregistrée.');
    }

    // ── Point 8 : CSP à nonce ─────────────────────────────────────────

    public function test_inline_scripts_need_the_nonce_of_the_page(): void
    {
        $response = $this->get('/')->assertOk();
        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $csp);
        preg_match("/'nonce-([A-Za-z0-9]+)'/", $csp, $m);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
        $this->assertStringContainsString("script-src-attr 'none'", $csp);

        // Chaque script inline exécutable porte le nonce, aucun attribut onclick="…".
        $html = $response->getContent();
        preg_match_all('/<script(?![^>]*\bsrc=)(?![^>]*ld\+json)([^>]*)>/', $html, $scripts);
        $this->assertNotEmpty($scripts[1]);
        foreach ($scripts[1] as $attributes) {
            $this->assertStringContainsString('nonce="'.$m[1].'"', $attributes);
        }
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/', $html);

        // Un nonce différent à chaque page.
        $this->assertNotSame($csp, $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_admin_pages_carry_the_nonce_too(): void
    {
        $html = $this->actingAs(User::factory()->admin()->create())->get(route('admin.profile.edit'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<script nonce="[A-Za-z0-9]+">/', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/', $html);
    }

    // ── Point 9 : anti-spam des formulaires publics ───────────────────

    private function contact(array $data = []): array
    {
        return ['name' => 'Karim', 'email' => 'karim@example.com', 'subject' => 'Partenariat', 'message' => 'Bonjour, parlons partenariat.', ...$this->formToken(), ...$data];
    }

    public function test_the_forms_carry_a_display_token(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertSame(2, substr_count($html, 'name="'.FormGuard::FIELD.'"'));
    }

    public function test_posts_without_token_or_sent_too_fast_are_silently_dropped(): void
    {
        Mail::fake();

        $this->post('/contact', [...$this->contact(), FormGuard::FIELD => null])->assertSessionHas('contact_success');
        $this->post('/contact', $this->contact([FormGuard::FIELD => 'falsifié']))->assertSessionHas('contact_success');
        $this->post('/contact', $this->contact([FormGuard::FIELD => FormGuard::token()]))->assertSessionHas('contact_success');
        $this->post('/demo-request', ['name' => 'Bot', 'email' => 'bot@example.com', 'company' => 'Bot SA'])->assertSessionHas('demo_success');

        $this->assertSame(0, ContactMessage::count());
        $this->assertSame(0, DemoRequest::count());
        Mail::assertNothingSent();
    }

    public function test_the_same_message_sent_twice_is_stored_once(): void
    {
        Mail::fake();

        $this->post('/contact', $this->contact())->assertSessionHas('contact_success');
        $this->post('/contact', $this->contact())->assertSessionHas('contact_success');
        $this->post('/contact', $this->contact(['message' => 'Un autre message, cette fois.']));

        $this->assertSame(2, ContactMessage::count());
    }

    public function test_an_ip_is_limited_per_day(): void
    {
        Mail::fake();

        foreach (range(1, 20) as $i) {
            $this->post('/contact', $this->contact(['message' => "Message numéro {$i} du jour."]))->assertRedirect();
            if ($i % 5 === 0) {
                $this->travel(61)->seconds();
            }
        }
        $this->post('/contact', $this->contact(['message' => 'Message de trop.']))->assertTooManyRequests();
        $this->assertSame(20, ContactMessage::count());
    }

    public function test_notifications_stop_during_a_wave_of_leads(): void
    {
        Mail::fake();
        \App\Models\Setting::set('notify_emails', 'vente@example.com');
        foreach (range(1, LeadNotifier::MAX_PER_HOUR) as $_) {
            RateLimiter::hit('lead-notifications', 3600);
        }

        $this->post('/contact', $this->contact())->assertSessionHas('contact_success');

        $this->assertSame(1, ContactMessage::count(), 'Le lead reste enregistré.');
        Mail::assertNothingSent();
    }
}
