<section class="w-full">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Bills') }}</flux:heading>
            <flux:subheading size="lg">{{ __('Your bills and subscriptions, soonest due first') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('bills.create')" wire:navigate>
            {{ __('Add bill') }}
        </flux:button>
    </div>

    @if ($hasBills)
        <div class="mb-4 grid gap-3 sm:grid-cols-3">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" type="search" :placeholder="__('Search by name')" :aria-label="__('Search by name')" />

            <flux:select wire:model.live="category" :aria-label="__('Category')">
                <flux:select.option value="">{{ __('All categories') }}</flux:select.option>
                @foreach (\App\Models\Bill::CATEGORIES as $option)
                    <flux:select.option :value="$option">{{ ucfirst($option) }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="status" :aria-label="__('Status')">
                <flux:select.option value="">{{ __('All statuses') }}</flux:select.option>
                @foreach (\App\Models\Bill::STATUSES as $option)
                    <flux:select.option :value="$option">{{ ucfirst($option) }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    @endif

    @if (! $hasBills)
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600">
            <flux:heading>{{ __('No bills yet') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Add your first bill to start tracking due dates.') }}</flux:text>
        </div>
    @elseif ($bills->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600">
            <flux:heading>{{ __('No bills match your filters') }}</flux:heading>
            <flux:button class="mt-4" size="sm" wire:click="clearFilters">{{ __('Clear filters') }}</flux:button>
        </div>
    @else
        <flux:text class="mb-2">
            {{ __('The active bills below cost') }}
            <span class="font-medium text-zinc-800 dark:text-white"><x-money :amount="$monthlyCost" /></span>
            {{ __('a month on average, with yearly bills spread over 12 months.') }}
        </flux:text>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Bill') }}</flux:table.column>
                <flux:table.column>{{ __('Amount') }}</flux:table.column>
                <flux:table.column>{{ __('Next due') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($bills as $bill)
                    <flux:table.row :key="$bill->id">
                        <flux:table.cell>
                            <flux:link :href="route('bills.show', $bill)" variant="ghost" :accent="false" wire:navigate>
                                {{ $bill->name }}
                            </flux:link>
                            <div class="text-xs">{{ ucfirst($bill->category) }} · {{ ucfirst($bill->frequency) }}</div>
                        </flux:table.cell>

                        <flux:table.cell variant="strong">
                            <x-money :amount="$bill->amount" />
                        </flux:table.cell>

                        <flux:table.cell>
                            {{ $bill->is_active ? $bill->nextDueDate()->format('j M Y') : '—' }}
                        </flux:table.cell>

                        <flux:table.cell>
                            <x-bill-status :bill="$bill" />
                        </flux:table.cell>

                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-2">
                                @if ($bill->canBeMarkedPaid())
                                    <flux:button size="sm" icon="check" wire:click="markPaid({{ $bill->id }})">
                                        {{ __('Mark paid') }}
                                    </flux:button>
                                @endif

                                <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('bills.edit', $bill)" wire:navigate>
                                    {{ __('Edit') }}
                                </flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif
</section>
