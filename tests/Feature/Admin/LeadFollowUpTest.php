<?php

namespace Tests\Feature\Admin;

use App\Models\ContactMessage;
use App\Models\DemoRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LeadFollowUpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withConfirmedPassword();
        // Les notifications sont différées après la réponse : on les exécute immédiatement.
        $this->withoutDefer();
    }

    private function demo(array $attributes = []): DemoRequest
    {
        return DemoRequest::create(['name' => 'Sara', 'email' => 'sara@example.com', 'company' => 'Express Atlas', ...$attributes]);
    }

    private function demoForm(): array
    {
        return ['name' => 'Sara', 'email' => 'sara@example.com', 'company' => 'Express Atlas', 'phone' => '0660000000', ...$this->formToken()];
    }

    // ── 1. Notifications ─────────────────────────────────────

    public function test_new_lead_notifies_configured_emails_and_telegram(): void
    {
        Mail::fake();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        Setting::set('notify_emails', 'vente@example.com, direction@example.com');
        Setting::set('telegram_bot_token', '123456:'.str_repeat('A', 35), encrypt: true);
        Setting::set('telegram_chat_id', '-100123');

        $this->post('/demo-request', $this->demoForm())->assertRedirect();

        Mail::assertSent(\App\Mail\DemoRequestReceived::class, fn ($mail) => $mail->hasTo('vente@example.com') && $mail->hasTo('direction@example.com'));
        Http::assertSent(fn ($request) => str_contains($request->url(), '/sendMessage')
            && $request['chat_id'] === '-100123'
            && str_contains($request['text'], 'Express Atlas'));
    }

    public function test_telegram_failure_does_not_break_the_form(): void
    {
        Mail::fake();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Unauthorized'], 401)]);
        Setting::set('telegram_bot_token', '123456:'.str_repeat('A', 35), encrypt: true);
        Setting::set('telegram_chat_id', '-100123');

        $this->post('/demo-request', $this->demoForm())->assertRedirect()->assertSessionHas('demo_success');
        $this->assertDatabaseHas('demo_requests', ['company' => 'Express Atlas']);
    }

    public function test_demo_request_records_the_form_language(): void
    {
        $this->requiresArabic();
        Mail::fake();

        $this->post('/demo-request', [...$this->demoForm(), 'locale' => 'fr'])->assertRedirect('/fr#demo');
        $demo = DemoRequest::firstOrFail();
        $this->assertSame('fr', $demo->locale);

        $this->actingAs(\App\Models\User::factory()->create(['is_admin' => true]))
            ->get(route('admin.demo-requests.show', $demo))
            ->assertOk()->assertSee('Français');
    }

    public function test_contact_message_triggers_notification(): void
    {
        Mail::fake();

        $this->post('/contact', ['name' => 'Ali', 'email' => 'ali@example.com', 'subject' => 'Tarifs', 'message' => 'Bonjour, vos tarifs ?', ...$this->formToken()]);

        Mail::assertSent(\App\Mail\ContactReceived::class);
        $this->assertSame(1, ContactMessage::count());
    }

    public function test_notification_settings_are_validated_and_token_encrypted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.settings.update'), ['notify_emails' => 'ok@example.com, pas-un-email'])
            ->assertSessionHasErrors('notify_emails');
        $this->actingAs($admin)->put(route('admin.settings.update'), ['telegram_bot_token' => 'nimporte-quoi'])
            ->assertSessionHasErrors('telegram_bot_token');

        $token = '123456789:'.str_repeat('B', 35);
        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'notify_emails' => "a@example.com\nb@example.com", 'telegram_bot_token' => $token, 'telegram_chat_id' => '-100555',
        ])->assertSessionHasNoErrors();

        $this->assertSame('a@example.com, b@example.com', Setting::get('notify_emails'));
        $this->assertStringNotContainsString($token, Setting::find('telegram_bot_token')->value);
        $this->assertSame($token, Setting::getEncrypted('telegram_bot_token'));
    }

    public function test_telegram_chat_can_be_detected(): void
    {
        Setting::set('telegram_bot_token', '123456:'.str_repeat('A', 35), encrypt: true);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => [
            ['message' => ['chat' => ['id' => -100987, 'title' => 'Équipe commerciale']]],
        ]])]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.settings.detect-telegram'))
            ->assertSessionHas('status');

        $this->assertSame('-100987', Setting::get('telegram_chat_id'));
    }

    // ── 2. Relances ──────────────────────────────────────────

    public function test_follow_up_can_be_planned_done_and_listed(): void
    {
        $admin = User::factory()->admin()->create();
        $demo = $this->demo();

        $this->actingAs($admin)->put(route('admin.demo-requests.follow-up', $demo), [
            'action' => 'save', 'next_action_at' => now()->subDay()->format('Y-m-d\TH:i'), 'next_action' => 'Rappeler pour la démo',
        ])->assertSessionHasNoErrors();

        $demo->refresh();
        $this->assertTrue($demo->followUpOverdue());
        $this->actingAs($admin)->get('/admin')->assertSee('À relancer aujourd’hui', false)->assertSee('Rappeler pour la démo');
        $this->actingAs($admin)->get(route('admin.demo-requests.index', ['status' => 'follow_up']))->assertSee('Express Atlas');

        $this->actingAs($admin)->put(route('admin.demo-requests.follow-up', $demo), ['action' => 'done']);
        $this->assertNull($demo->fresh()->next_action_at);
        $this->assertDatabaseHas('demo_request_activities', ['demo_request_id' => $demo->id, 'type' => 'follow_up_done']);
    }

    public function test_follow_up_requires_a_date(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.demo-requests.follow-up', $this->demo()), ['action' => 'save'])
            ->assertSessionHasErrorsIn('followUp', 'next_action_at');
    }

    public function test_closing_a_lead_clears_its_follow_up(): void
    {
        $demo = $this->demo(['next_action_at' => now()->addDay(), 'next_action' => 'Relancer']);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.demo-requests.update', $demo), ['status' => 'won']);

        $this->assertNull($demo->fresh()->next_action_at);
    }

    // ── 3. Historique ────────────────────────────────────────

    public function test_activity_history_records_who_did_what(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Karim Commercial']);
        $demo = $this->demo();

        $this->actingAs($admin)->patch(route('admin.demo-requests.update', $demo), ['status' => 'contacted']);
        $this->actingAs($admin)->post(route('admin.demo-requests.notes.store', $demo), ['text' => 'Intéressé, 40 utilisateurs'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['note', 'status', 'created'], $demo->activities()->pluck('type')->all());
        $this->assertSame($admin->id, $demo->activities()->where('type', 'status')->value('user_id'));

        $this->actingAs($admin)->get(route('admin.demo-requests.show', $demo))
            ->assertSee('Karim Commercial')
            ->assertSee('Nouveau → Contacté')
            ->assertSee('Intéressé, 40 utilisateurs')
            ->assertSee('Formulaire du site');
    }

    public function test_empty_note_is_rejected_and_notes_are_exported(): void
    {
        $admin = User::factory()->admin()->create();
        $demo = $this->demo();

        $this->actingAs($admin)->post(route('admin.demo-requests.notes.store', $demo), ['text' => ''])
            ->assertSessionHasErrorsIn('note', 'text');

        $this->actingAs($admin)->post(route('admin.demo-requests.notes.store', $demo), ['text' => 'Budget validé']);
        $csv = $this->actingAs($admin)->get(route('admin.demo-requests.export'))->streamedContent();
        $this->assertStringContainsString('Budget validé', $csv);
    }
}
