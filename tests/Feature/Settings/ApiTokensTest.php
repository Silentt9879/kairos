<?php

namespace Tests\Feature\Settings;

use App\Livewire\Settings\ApiTokens;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ApiTokensTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_asks_for_the_password_first(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('api-tokens.edit'))
            ->assertRedirect(route('password.confirm'));
    }

    public function test_the_page_is_displayed_after_confirming_the_password(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('api-tokens.edit'))
            ->assertOk()
            ->assertSee('No tokens yet.');
    }

    public function test_a_token_can_be_created_and_used_for_the_api(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $component = Livewire::test(ApiTokens::class)
            ->set('name', 'Postman')
            ->call('createToken')
            ->assertHasNoErrors()
            ->assertSee('Copy your new token now')
            ->assertSee('Postman');

        $token = $component->get('newToken');

        $this->assertIsString($token);
        $this->assertSame(1, $user->tokens()->count());

        // Use a fresh request without the browser session, like an outside app would.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/bills')->assertOk();
    }

    public function test_a_token_needs_a_name(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ApiTokens::class)
            ->call('createToken')
            ->assertHasErrors(['name' => 'required']);
    }

    public function test_a_token_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $tokenId = $user->createToken('Old script')->accessToken->getKey();
        $this->actingAs($user);

        Livewire::test(ApiTokens::class)->call('deleteToken', $tokenId);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_users_cannot_delete_another_users_token(): void
    {
        $other = User::factory()->create();
        $tokenId = $other->createToken('Theirs')->accessToken->getKey();
        $this->actingAs(User::factory()->create());

        Livewire::test(ApiTokens::class)->call('deleteToken', $tokenId);

        $this->assertSame(1, $other->tokens()->count());
    }
}
