<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('API tokens') }}</flux:heading>

    <x-settings.layout :heading="__('API tokens')" :subheading="__('Tokens let other apps use the Kairos REST API on your behalf')">
        <form wire:submit="createToken" class="flex items-end gap-3">
            <div class="flex-1">
                <flux:input wire:model="name" :label="__('Token name')" :placeholder="__('e.g. Postman')" required />
            </div>
            <flux:button variant="primary" type="submit">{{ __('Create token') }}</flux:button>
        </form>

        @if ($newToken)
            <flux:callout variant="success" icon="key" class="mt-6">
                <flux:callout.heading>{{ __('Copy your new token now') }}</flux:callout.heading>
                <flux:callout.text>{{ __('For your security, it won\'t be shown again.') }}</flux:callout.text>
                <flux:input :value="$newToken" readonly copyable class="mt-2" />
            </flux:callout>
        @endif

        <flux:heading size="lg" level="3" class="mt-10">{{ __('Your tokens') }}</flux:heading>

        @if ($tokens->isEmpty())
            <flux:text class="mt-2">{{ __('No tokens yet.') }}</flux:text>
        @else
            <div class="mt-2 divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($tokens as $token)
                    <div class="flex items-center justify-between gap-4 py-3" wire:key="token-{{ $token->id }}">
                        <div>
                            <div class="font-medium text-zinc-800 dark:text-white">{{ $token->name }}</div>
                            <flux:text class="text-xs">
                                {{ __('Created :date', ['date' => $token->created_at?->format('j M Y')]) }}
                                · {{ $token->last_used_at ? __('last used :date', ['date' => $token->last_used_at->format('j M Y')]) : __('never used') }}
                                · {{ $token->expires_at ? __('expires :date', ['date' => $token->expires_at->format('j M Y')]) : __('never expires') }}
                            </flux:text>
                        </div>

                        <flux:modal.trigger :name="'delete-token-'.$token->id">
                            <flux:button size="sm" variant="danger">{{ __('Delete') }}</flux:button>
                        </flux:modal.trigger>

                        <x-confirm-dialog :name="'delete-token-'.$token->id" :heading="__('Delete the token :name?', ['name' => $token->name])" action="deleteToken({{ $token->id }})" :button="__('Delete token')">
                            {{ __('Apps using it will stop working. This cannot be undone.') }}
                        </x-confirm-dialog>
                    </div>
                @endforeach
            </div>
        @endif
    </x-settings.layout>
</section>
