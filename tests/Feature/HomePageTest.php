<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_register_or_log_in(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('register'))
            ->assertSee(route('login'));
    }

    public function test_signed_in_users_get_a_link_to_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('dashboard'))
            ->assertDontSee(route('register'));
    }

    public function test_links_use_https_behind_the_hosts_proxy(): void
    {
        $this->get('http://kairos.test/', ['X-Forwarded-Proto' => 'https'])
            ->assertSee('https://kairos.test/register')
            ->assertDontSee('http://kairos.test');
    }

    public function test_links_use_app_url_when_the_site_is_reached_through_another_address(): void
    {
        $this->bootUrlsWith('https://kairos.example');

        $this->get('http://kairos.test/', ['X-Forwarded-Proto' => 'https'])
            ->assertSee('https://kairos.example/register')
            ->assertSee('https://kairos.example/build/', false)
            ->assertDontSee('kairos.test');
    }

    public function test_links_use_the_requests_address_while_app_url_is_not_https(): void
    {
        $this->bootUrlsWith('http://localhost:8000');

        $this->get('http://kairos.test/')
            ->assertSee('http://kairos.test/register')
            ->assertDontSee('localhost:8000');
    }

    public function test_it_shows_an_example_reminder_email(): void
    {
        $this->travelTo('2026-03-13');

        $this->get(route('home'))->assertSee('Reminder: Music streaming is due on 16 March 2026');
    }

    public function test_the_example_month_shows_the_next_bill_to_pay(): void
    {
        $this->travelTo('2026-03-13');
        $this->get(route('home'))->assertSee('Internet on 20 March');

        // A bill due today is still the next one to pay.
        $this->travelTo('2026-03-20');
        $this->get(route('home'))->assertSee('Internet on 20 March');

        $this->travelTo('2026-03-29');
        $this->get(route('home'))->assertSee('Every bill is paid.');
    }

    /**
     * Set APP_URL, then set the app up again, as it does when it starts.
     */
    private function bootUrlsWith(string $url): void
    {
        config(['app.url' => $url]);

        (new AppServiceProvider($this->app))->boot();
    }
}
