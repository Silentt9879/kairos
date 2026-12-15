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

    @if ($bills->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600">
            <flux:heading>{{ __('No bills yet') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Add your first bill to start tracking due dates.') }}</flux:text>
        </div>
    @else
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
                    @php
                        $status = $bill->status();
                        $statusColor = match ($status) {
                            'paid' => 'green',
                            'due' => 'amber',
                            'overdue' => 'red',
                            default => 'zinc',
                        };
                    @endphp

                    <flux:table.row :key="$bill->id">
                        <flux:table.cell>
                            <div class="font-medium text-zinc-800 dark:text-white">{{ $bill->name }}</div>
                            <div class="text-xs">{{ ucfirst($bill->category) }} · {{ ucfirst($bill->frequency) }}</div>
                        </flux:table.cell>

                        <flux:table.cell variant="strong">
                            <x-money :amount="$bill->amount" />
                        </flux:table.cell>

                        <flux:table.cell>
                            {{ $bill->is_active ? $bill->nextDueDate()->format('j M Y') : '—' }}
                        </flux:table.cell>

                        <flux:table.cell>
                            <flux:badge size="sm" :color="$statusColor">{{ ucfirst($status) }}</flux:badge>
                        </flux:table.cell>

                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-2">
                                @if (in_array($status, ['due', 'overdue']))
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
