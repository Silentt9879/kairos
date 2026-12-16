<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_a_new_user_sees_an_empty_dashboard(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Dashboard::class)
            ->assertSee('No bills yet')
            ->assertSee('Nothing overdue.')
            ->assertSee('No payments in the last 6 months.');
    }

    public function test_it_shows_this_months_totals_and_the_overdue_and_upcoming_bills(): void
    {
        $this->travelTo('2026-03-01');
        $user = User::factory()->create();
        $rent = Bill::factory()->for($user)->create(['name' => 'Rent', 'amount' => 1000, 'due_day' => 1]);
        Bill::factory()->for($user)->create(['name' => 'Home internet', 'amount' => 100, 'due_day' => 5]);
        Bill::factory()->for($user)->create(['name' => 'Mobile plan', 'amount' => 50, 'due_day' => 15]);
        Bill::factory()->for($user)->create(['name' => 'Water', 'amount' => 30, 'due_day' => 28]);
        Bill::factory()->for($user)->yearly(dueMonth: 6)->create(['name' => 'Car insurance', 'amount' => 600, 'due_day' => 1]);
        Bill::factory()->for($user)->inactive()->create(['name' => 'Old gym', 'amount' => 999, 'due_day' => 12]);

        $this->travelTo('2026-03-10');
        $rent->markPaid();

        // Paid: rent (1,000). Left: internet, mobile plan and water (180).
        // Internet was due on the 5th, so it's overdue. The mobile plan is due on the 15th, within 7 days.
        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertSeeInOrder(['Due this month', 'RM 1,180.00', 'Paid', 'RM 1,000.00', 'Left to pay', 'RM 180.00'])
            ->assertSeeInOrder(['Overdue', 'Home internet', 'Due in the next 7 days', 'Mobile plan'])
            ->assertDontSee('Water')
            ->assertDontSee('Car insurance')
            ->assertDontSee('Old gym');
    }

    public function test_the_chart_shows_the_last_six_months_of_payments(): void
    {
        $this->travelTo('2026-03-10');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create();

        foreach (['2025-09-01' => 10, '2025-10-01' => 20, '2026-01-01' => 30, '2026-03-01' => 40] as $period => $amount) {
            Payment::factory()->for($bill)->create(['period' => $period, 'amount' => $amount]);
        }

        // Another user's payment must not be counted.
        Payment::factory()->create(['period' => '2026-03-01', 'amount' => 500]);

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('spending', function (Collection $spending) {
                $totals = $spending->map(fn (array $month) => $month['month']->format('M Y').': '.$month['total']);

                return $totals->all() === [
                    'Oct 2025: 20',
                    'Nov 2025: 0',
                    'Dec 2025: 0',
                    'Jan 2026: 30',
                    'Feb 2026: 0',
                    'Mar 2026: 40',
                ];
            });
    }

    public function test_it_shows_the_last_six_months_per_category_highest_first(): void
    {
        $this->travelTo('2026-03-10');
        $user = User::factory()->create();
        $water = Bill::factory()->for($user)->create(['category' => 'utilities']);
        $electricity = Bill::factory()->for($user)->create(['category' => 'utilities']);
        $rent = Bill::factory()->for($user)->create(['category' => 'rent']);

        Payment::factory()->for($water)->create(['period' => '2026-02-01', 'amount' => 25.50]);
        Payment::factory()->for($electricity)->create(['period' => '2026-03-01', 'amount' => 180]);
        Payment::factory()->for($rent)->create(['period' => '2025-10-01', 'amount' => 1000]);
        Payment::factory()->for($rent)->create(['period' => '2025-09-01', 'amount' => 1000]); // too old
        Payment::factory()->create(['period' => '2026-03-01', 'amount' => 500]); // another user's

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('categories', fn (Collection $categories) => $categories->all() === ['rent' => 1000.0, 'utilities' => 205.5])
            ->assertSeeInOrder(['Paid per category', 'Rent', 'RM 1,000.00', 'Utilities', 'RM 205.50']);
    }

    public function test_a_bill_can_be_marked_paid_from_the_dashboard(): void
    {
        $this->travelTo('2026-03-10');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create(['amount' => 80, 'due_day' => 12]);

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertSeeInOrder(['Paid', 'RM 0.00', 'Left to pay', 'RM 80.00'])
            ->call('markPaid', $bill->id)
            ->assertSeeInOrder(['Paid', 'RM 80.00', 'Left to pay', 'RM 0.00']);

        $this->assertSame(1, $bill->payments()->count());
    }

    public function test_the_demo_seeder_creates_a_user_with_bills_and_payments(): void
    {
        $this->seed();

        $user = User::where('email', 'test@example.com')->sole();

        $this->assertSame(8, $user->bills()->count());
        $this->assertTrue($user->payments()->exists());
    }
}
