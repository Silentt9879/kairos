<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Lets a daily GitHub job (.github/workflows/reminders.yml) send the reminder emails,
 * because the live site's free hosting can't run scheduled tasks.
 */
class SendRemindersController extends Controller
{
    /**
     * Calling this twice is safe: each bill gets only one reminder per period.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $token = (string) config('services.reminders.token');

        // Without a token in .env, nobody can call this.
        // hash_equals() always takes the same time, so the token can't be guessed bit by bit.
        abort_if($token === '' || ! hash_equals($token, (string) $request->bearerToken()), 401, 'Wrong or missing token.');

        $exitCode = Artisan::call('bills:send-reminders');

        // A 500 makes the GitHub job try again, and fail if that doesn't help.
        return response()->json(['message' => trim(Artisan::output())], $exitCode === 0 ? 200 : 500);
    }
}
