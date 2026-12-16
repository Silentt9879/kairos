<?php

namespace Database\Seeders;

use App\Actions\CreateDemoBills;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed an account with example bills, for local development only.
     * Sign in as test@example.com with the password "password".
     */
    public function run(CreateDemoBills $createDemoBills): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $createDemoBills->handle($user);
    }
}
