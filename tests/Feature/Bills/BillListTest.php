<?php

namespace Tests\Feature\Bills;

use App\Livewire\Bills\BillList;
use App\Models\Bill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BillListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('bills.index'))->assertRedirect(route('login'));
    }

    public function test_users_only_see_their_own_bills(): void
    {
        $user = User::factory()->create();
        Bill::factory()->for($user)->create(['name' => 'Home internet', 'amount' => 1234.5]);
        Bill::factory()->create(['name' => 'Not my rent']);

        $this->actingAs($user)
            ->get(route('bills.index'))
            ->assertOk()
            ->assertSee('Home internet')
            ->assertSee('RM 1,234.50')
            ->assertDontSee('Not my rent');
    }

    public function test_bills_are_sorted_soonest_due_first_with_inactive_bills_last(): void
    {
        $this->travelTo('2026-03-10');
        $user = User::factory()->create();
        Bill::factory()->for($user)->create(['name' => 'Water', 'due_day' => 28]);
        Bill::factory()->for($user)->inactive()->create(['name' => 'Old gym', 'due_day' => 12]);
        Bill::factory()->for($user)->create(['name' => 'Electricity', 'due_day' => 15]);

        $this->actingAs($user)
            ->get(route('bills.index'))
            ->assertSeeInOrder(['Electricity', 'Water', 'Old gym']);
    }

    public function test_an_empty_list_shows_a_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('bills.index'))
            ->assertOk()
            ->assertSee('No bills yet');
    }

    public function test_a_bill_can_be_marked_paid(): void
    {
        $this->travelTo('2026-03-10');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create(['due_day' => 15, 'amount' => 80]);

        $this->actingAs($user);

        Livewire::test(BillList::class)
            ->call('markPaid', $bill->id)
            ->assertHasNoErrors();

        $payment = $bill->payments()->sole();

        $this->assertSame('80.00', $payment->amount);
        $this->assertSame('2026-03-01', $payment->period->toDateString());
        $this->assertSame('paid', $bill->refresh()->status());
    }

    public function test_marking_a_paid_bill_again_does_not_add_another_payment(): void
    {
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create();

        $this->actingAs($user);

        Livewire::test(BillList::class)
            ->call('markPaid', $bill->id)
            ->call('markPaid', $bill->id);

        $this->assertSame(1, $bill->payments()->count());
    }

    public function test_inactive_bills_cannot_be_marked_paid(): void
    {
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->inactive()->create();

        $this->actingAs($user);

        Livewire::test(BillList::class)
            ->assertDontSee('Mark paid')
            ->call('markPaid', $bill->id);

        $this->assertSame(0, $bill->payments()->count());
    }

    public function test_users_cannot_mark_another_users_bill_paid(): void
    {
        $bill = Bill::factory()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(BillList::class)
            ->call('markPaid', $bill->id)
            ->assertForbidden();

        $this->assertSame(0, $bill->payments()->count());
    }
}
