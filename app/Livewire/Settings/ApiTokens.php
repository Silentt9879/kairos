<?php

namespace App\Livewire\Settings;

use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Create and revoke Sanctum tokens for the REST API.
 */
#[Title('API tokens')]
class ApiTokens extends Component
{
    public string $name = '';

    /** A new token in plain text. It's shown once, right after it's created. */
    public ?string $newToken = null;

    public function createToken(): void
    {
        $this->validate(['name' => ['required', 'string', 'max:255']]);

        // Sanctum stores only a hash of the token, so this is the only time it can be shown.
        // It stops working after 90 days, so a forgotten or leaked token doesn't work forever.
        $this->newToken = Auth::user()->createToken($this->name, ['*'], now()->addDays(90))->plainTextToken;

        $this->reset('name');
    }

    public function deleteToken(int $tokenId): void
    {
        // Only the signed-in user's own tokens can be deleted.
        Auth::user()->tokens()->whereKey($tokenId)->delete();

        $this->newToken = null;

        Flux::toast(text: __('Token deleted.'));
    }

    public function render(): View
    {
        return view('livewire.settings.api-tokens', [
            'tokens' => Auth::user()->tokens()->latest()->get(),
        ]);
    }
}
