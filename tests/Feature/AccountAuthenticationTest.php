<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccountAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_register_sign_out_and_sign_back_in(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('register'))->assertOk();

        $this->post(route('register.store'), [
            'name' => 'Mining Operator',
            'email' => 'Operator@example.test',
            'password' => 'a-long-test-password',
            'password_confirmation' => 'a-long-test-password',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'operator@example.test')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('a-long-test-password', $user->password));
        $this->get(route('dashboard'))->assertOk()->assertSee('Security settings');

        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();

        $this->get(route('login'))->assertOk();
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'a-long-test-password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_confirmation_and_a_valid_code_are_required_for_enrollment(): void
    {
        $user = User::factory()->create();
        $security = route('account.security');

        $this->actingAs($user)->post(route('two-factor.enable'))->assertRedirect(route('password.confirm'));
        $this->assertNull($user->refresh()->two_factor_secret);
        $this->get($security)->assertRedirect(route('password.confirm'));
        $this->get(route('password.confirm'))->assertOk();

        $this->post(route('password.confirm.store'), ['password' => 'password'])->assertRedirect($security);
        $this->from($security)->post(route('two-factor.enable'))->assertRedirect($security);

        $user->refresh();
        $this->assertFalse($user->hasEnabledTwoFactorAuthentication());
        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $user->toArray());

        $this->get($security)->assertOk()->assertSee('<svg', false);
        $this->from($security)->post(route('two-factor.confirm'), ['code' => 'invalid'])
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code')
            ->assertSessionMissing('_old_input.code');
        $this->assertFalse($user->refresh()->hasEnabledTwoFactorAuthentication());

        $this->from($security)->post(route('two-factor.confirm'), [
            'code' => (new Google2FA)->getCurrentOtp($secret),
        ])->assertRedirect($security);

        $this->assertTrue($user->refresh()->hasEnabledTwoFactorAuthentication());
        $recoveryCodes = $user->recoveryCodes();
        $page = $this->get($security)->assertOk()->assertSee($recoveryCodes[0])->assertDontSee($secret);
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));

        $this->from($security)->post(route('two-factor.regenerate-recovery-codes'))->assertRedirect($security);
        $this->assertEmpty(array_intersect($recoveryCodes, $user->refresh()->recoveryCodes()));
        $this->from($security)->delete(route('two-factor.disable'))->assertRedirect($security);
        $this->assertFalse($user->refresh()->hasEnabledTwoFactorAuthentication());
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
    }

    public function test_sign_in_requires_a_valid_authenticator_or_unused_recovery_code(): void
    {
        $authenticator = new Google2FA;
        $secret = $authenticator->generateSecretKey();
        $recoveryCode = 'an-example-recovery-code';
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode([$recoveryCode], JSON_THROW_ON_ERROR)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $login = ['email' => $user->email, 'password' => 'password'];
        $challenge = route('two-factor.login');
        $verify = route('two-factor.login.store');

        $this->post(route('login.store'), $login)->assertRedirect($challenge);
        $this->assertGuest();
        $this->get($challenge)->assertOk();
        $this->from($challenge)->post($verify, ['code' => 'invalid'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post($verify, ['code' => $authenticator->getCurrentOtp($secret)])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));
        $this->post(route('login.store'), $login)->assertRedirect($challenge);
        $this->post($verify, ['recovery_code' => $recoveryCode])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotContains($recoveryCode, $user->refresh()->recoveryCodes());

        $this->post(route('logout'));
        $this->post(route('login.store'), $login)->assertRedirect($challenge);
        $this->from($challenge)->post($verify, ['recovery_code' => $recoveryCode])
            ->assertSessionHasErrors('recovery_code')
            ->assertSessionMissing('_old_input.recovery_code');
        $this->assertGuest();
    }

    public function test_two_factor_challenge_attempts_are_rate_limited(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt((new Google2FA)->generateSecretKey()),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.login'));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('two-factor.login.store'), ['code' => 'invalid'])->assertUnprocessable();
        }

        $this->postJson(route('two-factor.login.store'), ['code' => 'invalid'])->assertTooManyRequests();
        $this->assertGuest();
    }
}
