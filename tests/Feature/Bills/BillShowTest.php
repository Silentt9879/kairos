<?php

namespace Tests\Feature\Bills;

use App\Livewire\Bills\BillShow;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BillShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $bill = Bill::factory()->create();

        $this->get(route('bills.show', $bill))->assertRedirect(route('login'));
    }

    public function test_the_bill_details_and_payment_history_are_shown_newest_first(): void
    {
        $this->travelTo('2026-05-10');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create([
            'name' => 'Home internet',
            'amount' => 129,
            'due_day' => 20,
            'notes' => 'Account 12345',
        ]);
        Payment::factory()->for($bill)->create(['period' => '2026-03-01', 'paid_on' => '2026-03-18', 'amount' => 129]);
        Payment::factory()->for($bill)->create(['period' => '2026-04-01', 'paid_on' => '2026-04-19', 'amount' => 129]);

        $this->actingAs($user)
            ->get(route('bills.show', $bill))
            ->assertOk()
            ->assertSee('Home internet')
            ->assertSee('Day 20 of every month')
            ->assertSee('3 days before')
            ->assertSee('Account 12345')
            ->assertSeeInOrder(['April 2026', '19 Apr 2026', 'March 2026', '18 Mar 2026'])
            ->assertSee('RM 258.00');
    }

    public function test_a_bill_with_no_payments_says_so(): void
    {
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create();

        $this->actingAs($user)
            ->get(route('bills.show', $bill))
            ->assertOk()
            ->assertSee('No payments yet.');
    }

    public function test_a_bill_can_be_marked_paid_from_its_page(): void
    {
        $this->travelTo('2026-03-10');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create(['amount' => 180, 'due_day' => 15]);

        $this->actingAs($user);

        Livewire::test(BillShow::class, ['bill' => $bill])
            ->assertSee('Mark paid')
            ->call('openPaymentForm')
            ->assertSet('amount', '180.00')
            ->assertSet('paid_on', '2026-03-10')
            ->call('recordPayment')
            ->assertHasNoErrors()
            ->assertSee('March 2026')
            ->assertDontSee('Mark paid')
            ->call('recordPayment'); // a second click must not pay April too

        $this->assertSame(1, $bill->payments()->count());
    }

    public function test_the_amount_and_date_of_a_payment_can_be_changed(): void
    {
        $this->travelTo('2026-03-10');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create(['amount' => 180, 'due_day' => 15]);

        $this->actingAs($user);

        Livewire::test(BillShow::class, ['bill' => $bill])
            ->call('openPaymentForm')
            ->set('amount', '203.45')
            ->set('paid_on', '2026-03-08')
            ->call('recordPayment')
            ->assertHasNoErrors();

        $payment = $bill->payments()->sole();

        $this->assertSame('203.45', $payment->amount);
        $this->assertSame('2026-03-08', $payment->paid_on->toDateString());
        $this->assertSame('2026-03-01', $payment->period->toDateString());
        $this->assertSame('180.00', $bill->refresh()->amount); // the usual amount stays the same
    }

    public function test_a_payment_needs_a_real_amount_and_a_date_that_is_not_in_the_future(): void
    {
        $this->travelTo('2026-03-10');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create(['due_day' => 15]);

        $this->actingAs($user);

        Livewire::test(BillShow::class, ['bill' => $bill])
            ->set('amount', '0')
            ->set('paid_on', '2026-03-11')
            ->call('recordPayment')
            ->assertHasErrors(['amount', 'paid_on']);

        $this->assertSame(0, $bill->payments()->count());
    }

    public function test_the_latest_payment_can_be_undone(): void
    {
        $this->travelTo('2026-04-10');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create(['due_day' => 15]);
        $march = Payment::factory()->for($bill)->create(['period' => '2026-03-01']);
        $april = Payment::factory()->for($bill)->create(['period' => '2026-04-01']);

        $this->actingAs($user);

        Livewire::test(BillShow::class, ['bill' => $bill])
            ->assertDontSee('Mark paid')
            ->assertSeeHtml("undoPayment({$april->id})")
            ->assertDontSeeHtml("undoPayment({$march->id})")
            ->call('undoPayment', $april->id)
            ->assertDontSee('April 2026')
            ->assertSee('15 Apr 2026') // April is the next due date again
            ->assertSee('Mark paid');

        $this->assertModelMissing($april);
        $this->assertModelExists($march);
        $this->assertSame('due', $bill->refresh()->status());
    }

    public function test_undoing_twice_or_undoing_an_older_payment_changes_nothing(): void
    {
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create();
        $february = Payment::factory()->for($bill)->create(['period' => '2026-02-01']);
        $march = Payment::factory()->for($bill)->create(['period' => '2026-03-01']);
        $april = Payment::factory()->for($bill)->create(['period' => '2026-04-01']);

        $this->actingAs($user);

        Livewire::test(BillShow::class, ['bill' => $bill])
            ->call('undoPayment', $february->id)
            ->call('undoPayment', $april->id)
            ->call('undoPayment', $april->id);

        $this->assertModelMissing($april);
        $this->assertModelExists($march);
        $this->assertModelExists($february);
    }

    public function test_users_cannot_undo_a_payment_on_another_users_bill(): void
    {
        $bill = Bill::factory()->create();
        $payment = Payment::factory()->for($bill)->create();

        $this->actingAs($bill->user);
        $page = Livewire::test(BillShow::class, ['bill' => $bill]);

        $this->actingAs(User::factory()->create());
        $page->call('undoPayment', $payment->id)->assertForbidden();

        $this->assertModelExists($payment);
    }

    public function test_a_bill_can_be_deleted_with_its_payments(): void
    {
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create();
        $payment = Payment::factory()->for($bill)->create();
        $otherBill = Bill::factory()->for($user)->create();
        $otherPayment = Payment::factory()->for($otherBill)->create();

        $this->actingAs($user);

        Livewire::test(BillShow::class, ['bill' => $bill])
            ->call('deleteBill')
            ->assertRedirect(route('bills.index'));

        $this->assertModelMissing($bill);
        $this->assertModelMissing($payment);
        $this->assertModelExists($otherBill);
        $this->assertModelExists($otherPayment);
    }

    public function test_users_cannot_delete_another_users_bill(): void
    {
        $bill = Bill::factory()->create();

        $this->actingAs($bill->user);
        $page = Livewire::test(BillShow::class, ['bill' => $bill]);

        $this->actingAs(User::factory()->create());
        $page->call('deleteBill')->assertForbidden();

        $this->assertModelExists($bill);
    }

    public function test_users_cannot_view_another_users_bill(): void
    {
        $bill = Bill::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('bills.show', $bill))
            ->assertForbidden();
    }

    public function test_the_bills_list_links_to_each_bill(): void
    {
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create();

        $this->actingAs($user)
            ->get(route('bills.index'))
            ->assertSee(route('bills.show', $bill));
    }
}
