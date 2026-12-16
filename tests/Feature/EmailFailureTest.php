<?php

namespace Tests\Feature;

use App\Livewire\Settings\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

class EmailFailureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A mailer that always fails, like Brevo refusing to send.
        Mail::extend('broken', fn () => new class extends AbstractTransport
        {
            protected function doSend(SentMessage $message): void
            {
                throw new TransportException('Unable to send an email.');
            }

            public function __toString(): string
            {
                return 'broken';
            }
        });

        config(['mail.mailers.broken' => ['transport' => 'broken'], 'mail.default' => 'broken']);

        Exceptions::fake();
    }

    public function test_signing_up_keeps_the_account_and_explains_what_to_do(): void
    {
        $this->followingRedirects()
            ->post(route('register.store'), [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertOk()
            ->assertSee('Your account was created, but we could not send the verification email.')
            ->assertSee('value="john@example.com"', false);

        $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
        Exceptions::assertReported(TransportException::class);
    }

    public function test_resending_the_verification_email_shows_a_message(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->from(route('verification.notice'))
            ->followingRedirects()
            ->post(route('verification.send'))
            ->assertOk()
            ->assertSee('We could not send the email.')
            ->assertDontSee('A new verification link has been sent');
    }

    public function test_asking_for_a_password_reset_shows_a_message(): void
    {
        $user = User::factory()->create();

        $this->from(route('password.request'))
            ->followingRedirects()
            ->post(route('password.email'), ['email' => $user->email])
            ->assertOk()
            ->assertSee('We could not send the email.');
    }

    public function test_the_profile_page_shows_a_message_and_logs_the_error(): void
    {
        $this->actingAs(User::factory()->unverified()->create());

        Livewire::test(Profile::class)
            ->call('resendVerificationNotification')
            ->assertOk()
            ->assertDispatched('toast-show', slots: ['text' => 'We could not send the email. Please try again in a few minutes.']);

        Exceptions::assertReported(TransportException::class);
    }
}
