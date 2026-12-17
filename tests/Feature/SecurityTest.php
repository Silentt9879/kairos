<?php

namespace Tests\Feature;

use App\Livewire\Settings\ApiTokens;
use App\Livewire\Settings\Profile;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The fixes from the security audit: limits, headers and signing out other devices.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_the_security_headers(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; object-src 'none'")
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_https_pages_tell_the_browser_to_always_use_https(): void
    {
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_the_verification_email_can_be_resent_only_3_times_an_hour(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user);

        $profile = Livewire::test(Profile::class);

        foreach (range(1, 5) as $click) {
            $profile->call('resendVerificationNotification');
        }

        Notification::assertSentToTimes($user, VerifyEmail::class, 3);

        $this->travel(61)->minutes();
        $profile->call('resendVerificationNotification');

        Notification::assertSentToTimes($user, VerifyEmail::class, 4);
    }

    public function test_demo_accounts_cannot_change_their_email(): void
    {
        $this->post(route('demo.store'));
        $demoUser = User::where('is_demo', true)->sole();

        Livewire::test(Profile::class)
            ->set('email', 'someone@example.org')
            ->call('updateProfileInformation')
            ->assertHasErrors(['email']);

        $this->assertStringStartsWith('demo-', $demoUser->refresh()->email);
        $this->assertNotNull($demoUser->email_verified_at);
    }

    public function test_sign_up_and_forgot_password_allow_10_tries_an_hour_together(): void
    {
        foreach (range(1, 5) as $try) {
            $this->post(route('register.store'), ['email' => 'not-an-email'])->assertRedirect();
            $this->post(route('password.email'), ['email' => 'not-an-email'])->assertRedirect();
        }

        $this->post(route('register.store'), ['email' => 'not-an-email'])->assertTooManyRequests();
        $this->post(route('password.email'), ['email' => 'not-an-email'])->assertTooManyRequests();

        // Other pages aren't limited.
        $this->get(route('login'))->assertOk();

        $this->travel(61)->minutes();
        $this->post(route('register.store'), ['email' => 'not-an-email'])->assertRedirect();
    }

    public function test_one_visitor_can_try_at_most_20_logins_a_minute(): void
    {
        foreach (range(1, 20) as $try) {
            $this->post(route('login.store'), ['email' => "person{$try}@example.com", 'password' => 'wrong'])->assertRedirect();
        }

        $this->post(route('login.store'), ['email' => 'person21@example.com', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_the_api_allows_60_requests_a_minute_per_account(): void
    {
        Sanctum::actingAs(User::factory()->create());

        foreach (range(1, 60) as $request) {
            $this->getJson('/api/bills')->assertOk();
        }

        $this->getJson('/api/bills')->assertTooManyRequests();

        // Another account has its own 60.
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/bills')->assertOk();
    }

    public function test_new_api_tokens_expire_after_90_days(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(ApiTokens::class)->set('name', 'Postman')->call('createToken');

        $this->assertSame(now()->addDays(90)->toDateString(), $user->tokens()->sole()->expires_at?->toDateString());
    }

    public function test_changing_the_password_signs_out_other_devices(): void
    {
        $user = User::factory()->create();

        // This device signs in, so its session remembers the current password.
        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        // The password is then changed somewhere else.
        $user->forceFill(['password' => 'a-new-password'])->save();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
