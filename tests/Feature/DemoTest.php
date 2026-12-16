<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_has_a_demo_button_for_guests_only(): void
    {
        $this->get(route('home'))->assertSee('Try the demo');

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertDontSee('Try the demo');
    }

    public function test_a_visitor_is_signed_in_to_a_new_account_with_example_bills(): void
    {
        $this->post(route('demo.store'))->assertRedirect(route('dashboard'));

        $user = User::sole();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->is_demo);
        $this->assertSame(8, $user->bills()->count());
        $this->assertTrue($user->payments()->exists());

        $this->get(route('dashboard'))->assertOk()->assertSee('This is your own demo account');
    }

    public function test_every_visitor_gets_their_own_account(): void
    {
        $this->post(route('demo.store'));
        $this->post(route('logout'));
        $this->post(route('demo.store'));

        $this->assertSame(2, User::where('is_demo', true)->count());
    }

    public function test_a_normal_account_is_not_marked_as_a_demo(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Aina',
            'email' => 'aina@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_demo' => true,
        ])->assertSessionHasNoErrors();

        $this->assertFalse(User::sole()->is_demo);
    }

    public function test_only_demo_accounts_older_than_a_day_are_deleted(): void
    {
        $this->travelTo('2026-03-10 09:00');
        $normalUser = User::factory()->create();
        $this->post(route('demo.store'));
        $oldDemo = User::where('is_demo', true)->sole();
        $oldDemo->createToken('test');
        $this->post(route('logout'));

        $this->travelTo('2026-03-11 08:00');
        $this->artisan('model:prune', ['--model' => [User::class]])->assertSuccessful();
        $this->assertModelExists($oldDemo);

        $this->travelTo('2026-03-11 10:00');
        $this->artisan('model:prune', ['--model' => [User::class]])->assertSuccessful();

        $this->assertModelMissing($oldDemo);
        $this->assertSame(0, Bill::where('user_id', $oldDemo->id)->count());
        $this->assertDatabaseEmpty('personal_access_tokens');
        $this->assertModelExists($normalUser);
    }

    public function test_starting_a_demo_deletes_old_demo_accounts(): void
    {
        $this->travelTo('2026-03-10 09:00');
        $normalUser = User::factory()->create();
        $this->post(route('demo.store'));
        $oldDemo = User::where('is_demo', true)->sole();
        $this->post(route('logout'));

        $this->travelTo('2026-03-11 10:00');
        $this->post(route('demo.store'))->assertRedirect(route('dashboard'));

        $this->assertModelMissing($oldDemo);
        $this->assertModelExists($normalUser);
        $this->assertSame(1, User::where('is_demo', true)->count());
    }

    public function test_the_demo_limit_counts_each_visitor_separately(): void
    {
        $firstVisitor = ['X-Forwarded-For' => '203.0.113.1'];
        $secondVisitor = ['X-Forwarded-For' => '203.0.113.2'];

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('demo.store'), [], $firstVisitor)->assertRedirect(route('dashboard'));
            $this->post(route('logout'));
        }

        $this->post(route('demo.store'), [], $firstVisitor)->assertTooManyRequests();
        $this->post(route('demo.store'), [], $secondVisitor)->assertRedirect(route('dashboard'));
    }

    public function test_demo_accounts_get_no_reminder_emails(): void
    {
        Notification::fake();
        $this->travelTo('2026-03-20');
        $this->post(route('demo.store'));

        $this->artisan('bills:send-reminders')->expectsOutput('Sent 0 reminders.');

        Notification::assertNothingSent();
    }
}
