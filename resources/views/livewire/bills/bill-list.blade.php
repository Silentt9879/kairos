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

        {{-- Five columns don't fit on a phone. There, the due date and status go under the name and the amount above the button. --}}
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Bill') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('Amount') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('Next due') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('Status') }}</flux:table.column>
                <flux:table.column align="end">
                    <span class="md:hidden">{{ __('Amount') }}</span>
                    <span class="sr-only max-md:hidden">{{ __('Actions') }}</span>
                </flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($bills as $bill)
                    <flux:table.row :key="$bill->id" class="transition-colors hover:bg-zinc-50 dark:hover:bg-white/5">
                        <flux:table.cell>
                            <flux:link class="-my-1 inline-block py-1" :href="route('bills.show', $bill)" variant="ghost" :accent="false" wire:navigate>
                                {{ $bill->name }}
                            </flux:link>
                            <div class="text-xs">{{ ucfirst($bill->category) }} · {{ ucfirst($bill->frequency) }}</div>
                            <div class="mt-1.5 flex items-center gap-2 md:hidden">
                                <x-bill-status :bill="$bill" />
                                @if ($bill->is_active)
                                    {{ $bill->nextDueDate()->format('j M Y') }}
                                @endif
                            </div>
                        </flux:table.cell>

                        <flux:table.cell variant="strong" class="max-md:hidden">
                            <x-money :amount="$bill->amount" />
                        </flux:table.cell>

                        <flux:table.cell class="max-md:hidden">
                            {{ $bill->is_active ? $bill->nextDueDate()->format('j M Y') : '—' }}
                        </flux:table.cell>

                        <flux:table.cell class="max-md:hidden">
                            <x-bill-status :bill="$bill" />
                        </flux:table.cell>

                        <flux:table.cell align="end" class="max-md:align-top">
                            <div class="mb-1.5 font-medium text-zinc-800 md:hidden dark:text-white"><x-money :amount="$bill->amount" /></div>
                            <div class="flex justify-end gap-2">
                                @if ($bill->canBeMarkedPaid())
                                    <flux:button size="sm" icon="check" wire:click="markPaid({{ $bill->id }})">
                                        {{ __('Mark paid') }}
                                    </flux:button>
                                @endif

                                {{-- On phones, tap the name to open the bill; Edit is on that page. --}}
                                <flux:button class="max-md:hidden" size="sm" variant="ghost" icon="pencil-square" :href="route('bills.edit', $bill)" wire:navigate>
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
