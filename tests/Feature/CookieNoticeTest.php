<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CookieNoticeTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('publicPages')]
    public function test_new_visitors_see_the_cookie_notice(string $route): void
    {
        $this->get(route($route))
            ->assertOk()
            ->assertSee('Kairos uses cookies only to keep you signed in');
    }

    #[DataProvider('publicPages')]
    public function test_the_notice_stays_away_after_it_is_closed(string $route): void
    {
        $this->withUnencryptedCookie('cookie_notice', 'closed')
            ->get(route($route))
            ->assertOk()
            ->assertDontSee('Kairos uses cookies only to keep you signed in');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function publicPages(): array
    {
        return [
            'home' => ['home'],
            'log in' => ['login'],
            'sign up' => ['register'],
        ];
    }
}
