<?php

namespace Tests\Feature\Admin;

use App\Models\ContactMessage;
use App\Models\DemoRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BackOfficeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withConfirmedPassword();
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function demo(array $attributes = []): DemoRequest
    {
        return DemoRequest::create([
            'name' => 'Sara Alami', 'email' => 'sara@example.com', 'company' => 'Express Atlas', ...$attributes,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()->assertSee('Back office Digiverse');
    }

    public function test_admin_can_log_in_and_out(): void
    {
        $admin = $this->admin();

        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login_at);

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_non_admin_users_cannot_log_in_or_access(): void
    {
        $user = User::factory()->create();

        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $admin = $this->admin();

        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'nope'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dashboard_shows_stats(): void
    {
        $this->demo(['company' => 'Rapide Colis']);
        ContactMessage::create(['name' => 'Ali', 'email' => 'ali@example.com', 'subject' => 'Tarifs', 'message' => 'Bonjour, vos tarifs ?']);

        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertSee('Rapide Colis')
            ->assertSee('Tarifs');
    }

    public function test_demo_requests_can_be_listed_filtered_and_searched(): void
    {
        $this->demo(['company' => 'Alpha Transport']);
        $this->demo(['company' => 'Beta Logistique', 'status' => 'won']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.demo-requests.index'))
            ->assertOk()->assertSee('Alpha Transport')->assertSee('Beta Logistique');

        $this->actingAs($admin)->get(route('admin.demo-requests.index', ['status' => 'won']))
            ->assertSee('Beta Logistique')->assertDontSee('Alpha Transport');

        $this->actingAs($admin)->get(route('admin.demo-requests.index', ['q' => 'alpha']))
            ->assertSee('Alpha Transport')->assertDontSee('Beta Logistique');
    }

    public function test_demo_request_status_can_be_updated(): void
    {
        $demo = $this->demo();

        $this->actingAs($this->admin())
            ->patch(route('admin.demo-requests.update', $demo), ['status' => 'contacted'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $demo->refresh();
        $this->assertSame('contacted', $demo->status);
        $this->assertNotNull($demo->contacted_at);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $demo = $this->demo();

        $this->actingAs($this->admin())
            ->patch(route('admin.demo-requests.update', $demo), ['status' => 'bogus'])
            ->assertSessionHasErrors('status');
    }

    public function test_demo_requests_can_be_exported_and_deleted(): void
    {
        $demo = $this->demo(['company' => 'Export Co']);
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.demo-requests.export'));
        $response->assertOk();
        $this->assertStringContainsString('Export Co', $response->streamedContent());

        $this->actingAs($admin)->delete(route('admin.demo-requests.destroy', $demo))
            ->assertRedirect(route('admin.demo-requests.index'));
        $this->assertModelMissing($demo);
    }

    public function test_contact_form_stores_message(): void
    {
        Mail::fake();

        $this->post('/contact', [
            'name' => 'Karim', 'email' => 'karim@example.com', 'subject' => 'Partenariat', 'message' => 'Bonjour, parlons partenariat.', 'locale' => 'fr',
            ...$this->formToken(),
        ])->assertRedirect();

        $this->assertDatabaseHas('contact_messages', ['email' => 'karim@example.com', 'subject' => 'Partenariat', 'locale' => 'fr']);
    }

    public function test_contact_messages_are_marked_read_archived_and_deleted(): void
    {
        $message = ContactMessage::create(['name' => 'Ali', 'email' => 'ali@example.com', 'subject' => 'Question', 'message' => 'Une question.']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.contact-messages.show', $message))->assertOk()->assertSee('Une question.');
        $this->assertNotNull($message->fresh()->read_at);

        $this->actingAs($admin)->patch(route('admin.contact-messages.update', $message), ['action' => 'unread']);
        $this->assertNull($message->fresh()->read_at);

        $this->actingAs($admin)->patch(route('admin.contact-messages.update', $message), ['action' => 'archive']);
        $this->assertNotNull($message->fresh()->archived_at);
        $this->actingAs($admin)->get(route('admin.contact-messages.index'))->assertDontSee('Une question.');
        $this->actingAs($admin)->get(route('admin.contact-messages.index', ['box' => 'archived']))->assertSee('Question');

        $this->actingAs($admin)->delete(route('admin.contact-messages.destroy', $message));
        $this->assertModelMissing($message);
    }

    public function test_admins_can_be_created_but_not_self_deleted(): void
    {
        $admin = User::factory()->usersManager()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Nouvel Admin', 'email' => 'new@example.com', 'password' => 'motdepasse-solide', 'password_confirmation' => 'motdepasse-solide',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(User::where('email', 'new@example.com')->value('is_admin'));

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHasErrors('user');
        $this->assertModelExists($admin);
    }

    public function test_profile_password_change_requires_current_password(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => $admin->name, 'email' => $admin->email, 'password' => 'nouveau-mdp-123', 'password_confirmation' => 'nouveau-mdp-123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Renommé', 'email' => $admin->email, 'current_password' => 'password',
            'password' => 'nouveau-mdp-123', 'password_confirmation' => 'nouveau-mdp-123',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Renommé', $admin->fresh()->name);
    }
}
