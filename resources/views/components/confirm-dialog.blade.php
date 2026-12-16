@props(['name', 'heading', 'action', 'button', 'variant' => 'danger'])

{{--
    Asks for confirmation before running a Livewire action, e.g. action="deleteBill".
    Open it with a <flux:modal.trigger> that has the same name.
--}}
<flux:modal :name="$name" class="w-[calc(100%-2rem)] max-w-md">
    <flux:heading size="lg" class="pe-8">{{ $heading }}</flux:heading>
    <flux:text class="mt-2">{{ $slot }}</flux:text>

    <div class="mt-6 flex justify-end gap-2">
        <flux:modal.close>
            <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
        </flux:modal.close>

        {{-- This button closes the dialog too, and Livewire runs the action. --}}
        <flux:modal.close>
            <flux:button :variant="$variant" wire:click="{{ $action }}">{{ $button }}</flux:button>
        </flux:modal.close>
    </div>
</flux:modal>
