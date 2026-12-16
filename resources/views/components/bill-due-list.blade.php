@props(['heading', 'bills', 'empty', 'urgent' => false])

{{-- An urgent list is shown in red, but only when there is something in it. --}}
@php($alert = $urgent && $bills->isNotEmpty())

<section @class([
    'rounded-xl border p-4',
    'border-zinc-200 dark:border-zinc-700' => ! $alert,
    'border-red-300 bg-red-50 dark:border-red-400/40 dark:bg-red-400/10' => $alert,
])>
    <div class="flex items-center gap-2">
        @if ($alert)
            <flux:icon.exclamation-triangle variant="mini" class="text-red-600 dark:text-red-400" />
        @endif
        <flux:heading size="lg" level="2">{{ $heading }}</flux:heading>
    </div>

    @if ($bills->isEmpty())
        <flux:text class="mt-2">{{ $empty }}</flux:text>
    @else
        <div @class(['mt-2 divide-y', 'divide-zinc-200 dark:divide-zinc-700' => ! $alert, 'divide-red-200 dark:divide-red-400/30' => $alert])>
            @foreach ($bills as $bill)
                <div class="flex items-center justify-between gap-4 py-3">
                    <div class="min-w-0">
                        <flux:link class="-my-1 inline-block py-1" :href="route('bills.show', $bill)" variant="ghost" :accent="false" wire:navigate>
                            {{ $bill->name }}
                        </flux:link>
                        <flux:text class="text-xs text-zinc-600 dark:text-zinc-300">{{ __('Due :date', ['date' => $bill->nextDueDate()->format('j M Y')]) }}</flux:text>
                    </div>

                    <div class="flex shrink-0 flex-col items-end gap-1.5 sm:flex-row sm:items-center sm:gap-3">
                        <span class="text-sm font-medium text-zinc-800 dark:text-white"><x-money :amount="$bill->amount" /></span>

                        @if ($bill->canBeMarkedPaid())
                            <flux:button size="sm" icon="check" wire:click="markPaid({{ $bill->id }})">
                                {{ __('Mark paid') }}
                            </flux:button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
