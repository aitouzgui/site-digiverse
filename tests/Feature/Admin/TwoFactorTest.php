<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Double authentification facultative du back office (application TOTP). */
class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function enabledAdmin(): array
    {
        $user = User::factory()->admin()->create(['email' => 'admin@example.ma']);
        $secret = Totp::generateSecret();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $codes = $user->regenerateRecoveryCodes();

        return [$user, $secret, $codes];
    }

    private function now(string $secret): string
    {
        return Totp::at($secret, intdiv(time(), 30));
    }

    public function test_totp_matches_the_rfc_6238_test_vectors(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'; // « 12345678901234567890 »
        $this->assertSame('287082', Totp::at($secret, intdiv(59, 30)));
        $this->assertSame('081804', Totp::at($secret, intdiv(1111111109, 30)));
        $this->assertSame('279037', Totp::at($secret, intdiv(2000000000, 30)));
    }

    public function test_without_two_factor_the_password_is_enough(): void
    {
        User::factory()->admin()->create(['email' => 'simple@example.ma']);

        $this->post(route('admin.login.store'), ['email' => 'simple@example.ma', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_with_two_factor_the_password_alone_does_not_open_a_session(): void
    {
        [, $secret] = $this->enabledAdmin();

        $this->post(route('admin.login.store'), ['email' => 'admin@example.ma', 'password' => 'password'])
            ->assertRedirect(route('admin.two-factor'));
        $this->assertGuest();
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $this->post(route('admin.two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post(route('admin.two-factor.verify'), ['code' => $this->now($secret)])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_a_code_cannot_be_replayed(): void
    {
        [$user, $secret] = $this->enabledAdmin();
        $code = $this->now($secret);

        $this->assertTrue($user->verifyTwoFactorCode($code));
        $this->assertFalse($user->fresh()->verifyTwoFactorCode($code));
    }

    public function test_a_recovery_code_works_once(): void
    {
        [, , $codes] = $this->enabledAdmin();

        $this->post(route('admin.login.store'), ['email' => 'admin@example.ma', 'password' => 'password']);
        $this->post(route('admin.two-factor.verify'), ['recovery_code' => strtoupper($codes[0])])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
        $this->assertCount(7, User::first()->two_factor_recovery_codes);

        $this->post(route('admin.logout'));
        $this->post(route('admin.login.store'), ['email' => 'admin@example.ma', 'password' => 'password']);
        $this->post(route('admin.two-factor.verify'), ['recovery_code' => $codes[0]])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_attempts_are_limited_and_the_challenge_expires(): void
    {
        [, $secret] = $this->enabledAdmin();
        $this->post(route('admin.login.store'), ['email' => 'admin@example.ma', 'password' => 'password']);

        foreach (range(1, 5) as $_) {
            $this->post(route('admin.two-factor.verify'), ['code' => '000000']);
        }
        $this->post(route('admin.two-factor.verify'), ['code' => $this->now($secret)])->assertSessionHasErrors('code');
        $this->assertStringContainsString('Trop de tentatives', session('errors')->first('code'));
        $this->assertGuest();

        $this->travel(6)->minutes();
        $this->get(route('admin.two-factor'))->assertRedirect(route('admin.login'));
    }

    public function test_the_challenge_page_needs_a_password_first(): void
    {
        $this->get(route('admin.two-factor'))->assertRedirect(route('admin.login'));
    }

    public function test_enabling_from_the_profile_needs_the_password_then_a_valid_code(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->post(route('admin.two-factor.enable'), ['current_password' => 'mauvais'])->assertSessionHasErrorsIn('twoFactor', 'current_password');
        $this->assertNull($user->fresh()->two_factor_secret);

        $this->actingAs($user)->post(route('admin.two-factor.enable'), ['current_password' => 'password']);
        $secret = $user->fresh()->two_factor_secret;
        $this->assertNotNull($secret);
        $this->assertFalse($user->fresh()->hasTwoFactor(), 'Pas encore active tant qu’un code n’a pas été saisi.');
        $this->actingAs($user)->get(route('admin.profile.edit'))->assertOk()->assertSee('<svg', false)->assertSee(Totp::formatSecret($secret));

        $this->actingAs($user)->post(route('admin.two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrorsIn('twoFactor', 'code');
        $this->actingAs($user)->post(route('admin.two-factor.confirm'), ['code' => $this->now($secret)])
            ->assertSessionHas('recoveryCodes', fn ($codes) => count($codes) === 8);
        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->assertNotSame($secret, $user->fresh()->getRawOriginal('two_factor_secret'), 'Le secret est chiffré en base.');
    }

    public function test_disabling_and_regenerating_codes_need_the_password(): void
    {
        [$user, $secret, $codes] = $this->enabledAdmin();

        $this->actingAs($user)->post(route('admin.two-factor.recovery-codes'), ['current_password' => 'password'])
            ->assertSessionHas('recoveryCodes');
        $this->assertFalse($user->fresh()->useRecoveryCode($codes[1]), 'Les anciens codes ne marchent plus.');

        $this->actingAs($user)->delete(route('admin.two-factor.disable'), ['current_password' => 'nope', 'code' => $this->now($secret)])
            ->assertSessionHasErrorsIn('twoFactor', 'current_password');
        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->actingAs($user)->delete(route('admin.two-factor.disable'), ['current_password' => 'password', 'code' => $this->now($secret)]);
        $this->assertFalse($user->fresh()->hasTwoFactor());
    }

    public function test_the_password_alone_cannot_disable_two_factor(): void
    {
        [$user] = $this->enabledAdmin();

        $this->actingAs($user)->delete(route('admin.two-factor.disable'), ['current_password' => 'password'])
            ->assertSessionHasErrorsIn('twoFactor', 'code');
        $this->actingAs($user)->delete(route('admin.two-factor.disable'), ['current_password' => 'password', 'code' => '000000'])
            ->assertSessionHasErrorsIn('twoFactor', 'code');
        $this->assertTrue($user->fresh()->hasTwoFactor());

        // L'écran rouvre l'action avec le champ du code.
        $html = $this->actingAs($user)->get(route('admin.profile.edit'))->getContent();
        $this->assertStringContainsString('name="code"', $html);
    }

    public function test_a_recovery_code_can_disable_two_factor(): void
    {
        [$user, , $codes] = $this->enabledAdmin();

        $this->actingAs($user)->delete(route('admin.two-factor.disable'), ['current_password' => 'password', 'code' => $codes[2]])
            ->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->hasTwoFactor());
    }

    public function test_the_same_recovery_code_sent_twice_at_once_is_accepted_only_once(): void
    {
        [$user, , $codes] = $this->enabledAdmin();
        $other = User::find($user->id); // deuxième requête, chargée avant que la première n'écrive

        $this->assertTrue($user->useRecoveryCode($codes[0]));
        $this->assertFalse($other->useRecoveryCode($codes[0]));
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);
        $this->assertTrue($user->fresh()->useRecoveryCode($codes[1]), 'Les autres codes restent valables.');
    }

    public function test_each_profile_action_has_its_own_confirmed_form(): void
    {
        [$user] = $this->enabledAdmin();

        $html = $this->actingAs($user)->get(route('admin.profile.edit'))->assertOk()
            ->assertSee('Activée')->assertSee('Codes de secours restants : 8 sur 8.')
            ->assertDontSee('formaction=', false)->getContent();

        // Chaque action vit dans son propre formulaire, avec confirmation : Entrée ne peut pas déclencher l'autre.
        foreach (['admin.two-factor.recovery-codes', 'admin.two-factor.disable'] as $route) {
            $this->assertMatchesRegularExpression('#<form method="POST" action="'.preg_quote(route($route), '#').'" data-confirm="#', $html);
        }
    }

    public function test_a_wrong_password_reopens_the_right_action(): void
    {
        [$user] = $this->enabledAdmin();

        $this->actingAs($user)->from(route('admin.profile.edit'))
            ->delete(route('admin.two-factor.disable'), ['current_password' => 'nope', 'tf_action' => 'disable'])
            ->assertRedirect(route('admin.profile.edit'));
        $html = $this->actingAs($user)->get(route('admin.profile.edit'))->getContent();
        $this->assertMatchesRegularExpression('#<details[^>]*open[^>]*>\s*<summary[^>]*text-red-700#', $html);
    }

    public function test_enabling_closes_sessions_on_other_devices(): void
    {
        $user = User::factory()->admin()->create();
        $before = $user->password;

        $this->actingAs($user)->post(route('admin.two-factor.enable'), ['current_password' => 'password']);

        // L'empreinte change (le mot de passe, lui, reste le même) : auth.session déconnecte les autres sessions.
        $this->assertNotSame($before, $user->fresh()->password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $user->fresh()->password));
    }

    public function test_the_same_code_sent_twice_at_once_is_accepted_only_once(): void
    {
        [$user, $secret] = $this->enabledAdmin();
        $code = $this->now($secret);
        $other = User::find($user->id); // deuxième requête, chargée avant que la première n'écrive

        $this->assertTrue($user->verifyTwoFactorCode($code));
        $this->assertFalse($other->verifyTwoFactorCode($code));
    }

    public function test_ten_wrong_codes_lock_the_account_for_an_hour(): void
    {
        [, $secret] = $this->enabledAdmin();

        foreach (range(1, 2) as $_) {
            $this->post(route('admin.login.store'), ['email' => 'admin@example.ma', 'password' => 'password']);
            foreach (range(1, 5) as $__) {
                $this->post(route('admin.two-factor.verify'), ['code' => '000000']);
            }
            $this->travel(61)->seconds();
        }

        $this->post(route('admin.login.store'), ['email' => 'admin@example.ma', 'password' => 'password']);
        $this->post(route('admin.two-factor.verify'), ['code' => $this->now($secret)])->assertSessionHasErrors('code');
        $this->assertStringContainsString('compte bloqué', session('errors')->first('code'));
        $this->assertGuest();

        $this->travel(1)->hours();
        $this->post(route('admin.login.store'), ['email' => 'admin@example.ma', 'password' => 'password']);
        $this->post(route('admin.two-factor.verify'), ['code' => $this->now($secret)])->assertRedirect(route('admin.dashboard'));
    }
}
