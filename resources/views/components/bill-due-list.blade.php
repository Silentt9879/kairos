@props(['heading', 'bills', 'empty'])

<section class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
    <flux:heading size="lg" level="2">{{ $heading }}</flux:heading>

    @if ($bills->isEmpty())
        <flux:text class="mt-2">{{ $empty }}</flux:text>
    @else
        <div class="mt-2 divide-y divide-zinc-200 dark:divide-zinc-700">
            @foreach ($bills as $bill)
                <div class="flex items-center justify-between gap-4 py-3">
                    <div class="min-w-0">
                        <flux:link :href="route('bills.show', $bill)" variant="ghost" :accent="false" wire:navigate>
                            {{ $bill->name }}
                        </flux:link>
                        <flux:text class="text-xs">{{ __('Due :date', ['date' => $bill->nextDueDate()->format('j M Y')]) }}</flux:text>
                    </div>

                    <div class="flex shrink-0 items-center gap-3">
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
