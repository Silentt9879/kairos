<?php

namespace App\Http\Controllers;

use App\Actions\CreateDemoBills;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The "Try the demo" button on the home page.
 */
class DemoController extends Controller
{
    /**
     * Sign the visitor in to a new demo account with example bills.
     *
     * Every visitor gets their own account, so they can change anything without
     * affecting others. Demo accounts older than a day are deleted here as well as
     * by the daily schedule, because free hosting may not run scheduled tasks.
     */
    public function store(CreateDemoBills $createDemoBills): RedirectResponse
    {
        (new User)->pruneAll(); // only old demo accounts, see User::prunable()

        $user = DB::transaction(function () use ($createDemoBills) {
            $user = new User([
                'name' => 'Demo User',
                'email' => 'demo-'.Str::uuid().'@example.com',
                'password' => 'password', // safe: nobody can guess the email address
            ]);

            $user->is_demo = true; // not mass assignable, so it can't be set from the registration form
            $user->save();
            $user->markEmailAsVerified();

            $createDemoBills->handle($user);

            return $user;
        });

        Auth::login($user);
        session()->regenerate();

        return redirect()->route('dashboard');
    }
}
