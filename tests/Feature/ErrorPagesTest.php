<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{int, string}>
     */
    public static function errorPages(): array
    {
        return [
            'not allowed' => [403, 'You cannot open this page'],
            'not found' => [404, 'Page not found'],
            'page expired' => [419, 'This page was open for too long'],
            'too many requests' => [429, 'Too many tries'],
            'server error' => [500, 'Something went wrong'],
            'maintenance' => [503, 'Kairos is being updated'],
        ];
    }

    #[DataProvider('errorPages')]
    public function test_each_error_has_its_own_page(int $code, string $title): void
    {
        Route::get('test-error', fn () => abort($code));

        $this->get('test-error')
            ->assertStatus($code)
            ->assertSee($title);
    }

    public function test_opening_someone_elses_bill_shows_the_not_allowed_page(): void
    {
        $bill = Bill::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('bills.show', $bill))
            ->assertForbidden()
            ->assertSee('You cannot open this page')
            ->assertDontSee($bill->name);
    }

    public function test_the_server_error_page_hides_the_details_and_does_not_use_the_database(): void
    {
        config(['app.debug' => false]);
        Route::get('test-error', fn () => throw new RuntimeException('Secret details'));
        DB::enableQueryLog();

        $this->get('test-error')
            ->assertInternalServerError()
            ->assertSee('Something went wrong')
            ->assertDontSee('Secret details');

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_the_api_still_answers_errors_with_json(): void
    {
        $this->get('api/missing')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }
}
