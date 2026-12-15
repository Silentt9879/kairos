<?php

namespace Tests\Feature\Api;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BillApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_requests_without_a_token_get_a_401_json_error(): void
    {
        $this->getJson('/api/bills')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);

        // Also without an "Accept: application/json" header: API routes always answer in JSON.
        $this->get('/api/bills')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_a_real_bearer_token_works(): void
    {
        $token = User::factory()->create()->createToken('test')->plainTextToken;

        // The wrong token first: once a request in a test is signed in, later ones stay signed in.
        $this->withToken('not-a-real-token')->getJson('/api/bills')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/bills')->assertOk();
    }

    public function test_it_lists_only_the_users_own_bills_soonest_due_first_and_inactive_last(): void
    {
        $this->travelTo('2026-03-10');
        $user = User::factory()->create();
        Bill::factory()->for($user)->create(['name' => 'Water', 'amount' => 25.3, 'due_day' => 28]);
        Bill::factory()->for($user)->create(['name' => 'Electricity', 'amount' => 180.5, 'due_day' => 15]);
        Bill::factory()->for($user)->inactive()->create(['name' => 'Old gym', 'due_day' => 12]);
        Bill::factory()->create(['name' => 'Not mine']);

        Sanctum::actingAs($user);

        $this->getJson('/api/bills')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Electricity')
            ->assertJsonPath('data.0.amount', '180.50')
            ->assertJsonPath('data.0.next_due_date', '2026-03-15')
            ->assertJsonPath('data.0.status', 'due')
            ->assertJsonPath('data.1.name', 'Water')
            // Inactive bills come last and have no due date.
            ->assertJsonPath('data.2.name', 'Old gym')
            ->assertJsonPath('data.2.next_due_date', null)
            ->assertJsonPath('data.2.status', 'inactive');
    }

    public function test_a_bill_can_be_added(): void
    {
        $this->travelTo('2026-03-10');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/bills', [
            'name' => 'Home internet',
            'category' => 'internet',
            'amount' => 129,
            'frequency' => 'monthly',
            'due_day' => 20,
            'due_month' => 5, // ignored: only yearly bills have a due month
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Home internet')
            ->assertJsonPath('data.amount', '129.00')
            ->assertJsonPath('data.due_month', null)
            ->assertJsonPath('data.remind_days_before', 3)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.next_due_date', '2026-03-20');

        $this->assertSame(1, $user->bills()->count());
    }

    public function test_an_invalid_bill_is_rejected_with_422_and_the_errors(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/bills', ['name' => '', 'category' => 'food', 'amount' => -5, 'frequency' => 'yearly', 'due_day' => 40])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'category', 'amount', 'due_day', 'due_month']);

        $this->assertSame(0, Bill::count());
    }

    public function test_a_bill_can_be_marked_paid(): void
    {
        $this->travelTo('2026-03-10');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create(['amount' => 80, 'due_day' => 15]);
        Sanctum::actingAs($user);

        $this->postJson("/api/bills/{$bill->id}/payments")
            ->assertCreated()
            ->assertJsonPath('data.bill_id', $bill->id)
            ->assertJsonPath('data.amount', '80.00')
            ->assertJsonPath('data.paid_on', '2026-03-10')
            ->assertJsonPath('data.period', '2026-03');

        // March is paid now, so there's nothing left to pay until April.
        $this->postJson("/api/bills/{$bill->id}/payments")
            ->assertUnprocessable()
            ->assertJson(['message' => 'This bill has nothing due right now.']);

        $this->assertSame(1, $bill->payments()->count());
    }

    public function test_users_cannot_pay_another_users_bill(): void
    {
        $bill = Bill::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/bills/{$bill->id}/payments")->assertForbidden();
        $this->postJson('/api/bills/999999/payments')->assertNotFound();

        $this->assertSame(0, $bill->payments()->count());
    }
}
