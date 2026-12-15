<?php

namespace Tests\Feature\Bills;

use App\Livewire\Bills\BillForm;
use App\Models\Bill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BillFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_add_bill_page_is_displayed(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('bills.create'))
            ->assertOk()
            ->assertSee('Add bill');
    }

    public function test_a_monthly_bill_can_be_added(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(BillForm::class)
            ->set('name', 'Electricity')
            ->set('category', 'utilities')
            ->set('amount', '150.75')
            ->set('frequency', 'monthly')
            ->set('due_day', '25')
            ->set('notes', 'Paid online')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('bills.index'));

        $bill = $user->bills()->sole();

        $this->assertSame('Electricity', $bill->name);
        $this->assertSame('utilities', $bill->category);
        $this->assertSame('150.75', $bill->amount);
        $this->assertSame('monthly', $bill->frequency);
        $this->assertSame(25, $bill->due_day);
        $this->assertNull($bill->due_month);
        $this->assertSame(3, $bill->remind_days_before);
        $this->assertSame('Paid online', $bill->notes);
        $this->assertTrue($bill->is_active);
    }

    public function test_a_yearly_bill_can_be_added(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(BillForm::class)
            ->set('name', 'Car insurance')
            ->set('category', 'insurance')
            ->set('amount', '1200')
            ->set('frequency', 'yearly')
            ->set('due_month', '6')
            ->set('due_day', '1')
            ->call('save')
            ->assertHasNoErrors();

        $bill = $user->bills()->sole();

        $this->assertSame('yearly', $bill->frequency);
        $this->assertSame(6, $bill->due_month);
        $this->assertNull($bill->notes);
    }

    public function test_a_yearly_bill_needs_a_due_month(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(BillForm::class)
            ->set('name', 'Car insurance')
            ->set('amount', '1200')
            ->set('frequency', 'yearly')
            ->set('due_day', '1')
            ->call('save')
            ->assertHasErrors(['due_month' => 'required_if']);
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(BillForm::class)
            ->set('name', '')
            ->set('category', 'food')
            ->set('amount', '0')
            ->set('frequency', 'weekly')
            ->set('due_day', '32')
            ->set('remind_days_before', '-1')
            ->call('save')
            ->assertHasErrors(['name', 'category', 'amount', 'frequency', 'due_day', 'remind_days_before']);

        $this->assertSame(0, Bill::count());
    }

    public function test_the_edit_page_shows_the_bill(): void
    {
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create(['name' => 'Mobile plan']);

        $this->actingAs($user)
            ->get(route('bills.edit', $bill))
            ->assertOk()
            ->assertSee('Edit bill')
            ->assertSee('Mobile plan');
    }

    public function test_a_bill_can_be_edited(): void
    {
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->yearly(dueMonth: 4)->create(['name' => 'Gym']);

        $this->actingAs($user);

        Livewire::test(BillForm::class, ['bill' => $bill])
            ->assertSet('name', 'Gym')
            ->assertSet('due_month', '4')
            ->set('name', 'Gym membership')
            ->set('frequency', 'monthly')
            ->set('is_active', false)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('bills.index'));

        $bill->refresh();

        $this->assertSame('Gym membership', $bill->name);
        $this->assertSame('monthly', $bill->frequency);
        $this->assertNull($bill->due_month);
        $this->assertFalse($bill->is_active);
    }

    public function test_users_cannot_edit_another_users_bill(): void
    {
        $bill = Bill::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('bills.edit', $bill))
            ->assertForbidden();
    }
}
