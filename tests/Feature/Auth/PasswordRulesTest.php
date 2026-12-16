<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

class PasswordRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_new_password_form_lists_the_password_rules(): void
    {
        Password::defaults(Password::min(12)->mixedCase()->numbers()->symbols());

        $user = User::factory()->create();

        $pages = [
            $this->get(route('register')),
            $this->get(route('password.reset', ['token' => 'example'])),
            $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])->get(route('security.edit')),
        ];

        foreach ($pages as $page) {
            $page->assertOk()
                ->assertSee('At least 12 characters')
                ->assertSee('An upper case and a lower case letter')
                ->assertSee('A number')
                ->assertSee('A symbol, such as');
        }
    }

    public function test_rules_that_are_not_used_are_not_listed(): void
    {
        Password::defaults(Password::min(8));

        $this->get(route('register'))
            ->assertSee('At least 8 characters')
            ->assertDontSee('A symbol, such as')
            ->assertDontSee('known data leaks');
    }
}
