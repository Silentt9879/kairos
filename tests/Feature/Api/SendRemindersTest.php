<?php

namespace Tests\Feature\Api;

use App\Models\Bill;
use App\Models\User;
use App\Notifications\BillDueReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        config(['services.reminders.token' => 'correct-token']);

        $this->travelTo('2026-03-08');
        Bill::factory()->create(['due_day' => 10, 'remind_days_before' => 3]);
    }

    public function test_the_correct_token_sends_the_reminders(): void
    {
        $this->withToken('correct-token')
            ->postJson('api/reminders')
            ->assertOk()
            ->assertExactJson(['message' => 'Sent 1 reminder.']);

        Notification::assertSentTimes(BillDueReminder::class, 1);

        // Calling it again the same day sends nothing.
        $this->withToken('correct-token')
            ->postJson('api/reminders')
            ->assertExactJson(['message' => 'Sent 0 reminders.']);
    }

    public function test_a_wrong_or_missing_token_sends_nothing(): void
    {
        $this->postJson('api/reminders')->assertUnauthorized();
        $this->withToken('wrong-token')->postJson('api/reminders')->assertUnauthorized();

        Notification::assertNothingSent();
    }

    public function test_nobody_can_send_reminders_when_no_token_is_set_up(): void
    {
        config(['services.reminders.token' => null]);

        $this->postJson('api/reminders')->assertUnauthorized();
        $this->withToken('')->postJson('api/reminders')->assertUnauthorized();

        Notification::assertNothingSent();
    }

    public function test_a_users_api_token_cannot_send_reminders(): void
    {
        $token = User::factory()->create()->createToken('My token')->plainTextToken;

        $this->withToken($token)->postJson('api/reminders')->assertUnauthorized();

        Notification::assertNothingSent();
    }

    public function test_it_answers_with_an_error_when_an_email_fails(): void
    {
        Artisan::shouldReceive('call')->with('bills:send-reminders')->once()->andReturn(1);
        Artisan::shouldReceive('output')->once()->andReturn("Sent 0 reminders. 1 failed.\n");

        $this->withToken('correct-token')
            ->postJson('api/reminders')
            ->assertInternalServerError()
            ->assertExactJson(['message' => 'Sent 0 reminders. 1 failed.']);
    }
}
