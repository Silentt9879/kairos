<section class="w-full max-w-3xl">
    <flux:link :href="route('bills.index')" variant="subtle" class="-my-1 inline-block py-1 text-sm" wire:navigate>
        &larr; {{ __('All bills') }}
    </flux:link>

    <div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <flux:heading size="xl" level="1">{{ $bill->name }}</flux:heading>
                <x-bill-status :bill="$bill" />
            </div>
            <flux:subheading size="lg">{{ ucfirst($bill->category) }} · {{ ucfirst($bill->frequency) }}</flux:subheading>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($bill->canBeMarkedPaid())
                <flux:button variant="primary" icon="check" wire:click="openPaymentForm">
                    {{ __('Mark paid') }}
                </flux:button>
            @endif

            <flux:button icon="pencil-square" :href="route('bills.edit', $bill)" wire:navigate>
                {{ __('Edit') }}
            </flux:button>

            <flux:modal.trigger name="delete-bill">
                <flux:button variant="ghost" icon="trash">{{ __('Delete') }}</flux:button>
            </flux:modal.trigger>
        </div>
    </div>

    <x-confirm-dialog name="delete-bill" :heading="__('Delete :name?', ['name' => $bill->name])" action="deleteBill" :button="__('Delete bill')">
        {{ __('This deletes the bill and its payment history, and cannot be undone. To keep the history, edit the bill and make it inactive instead.') }}
    </x-confirm-dialog>

    <flux:modal name="record-payment" class="w-[calc(100%-2rem)] max-w-md">
        <form wire:submit="recordPayment" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Mark :name paid', ['name' => $bill->name]) }}</flux:heading>
                <flux:text class="mt-1">{{ __('For the bill due on :date.', ['date' => $bill->nextDueDate()->format('j M Y')]) }}</flux:text>
            </div>

            <flux:input wire:model="amount" :label="__('Amount paid (RM)')" type="number" step="0.01" min="0.01" required />
            <flux:input wire:model="paid_on" :label="__('Paid on')" type="date" :max="now()->toDateString()" required />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Save payment') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Amount') }}</dt>
            <dd class="mt-1 font-medium text-zinc-800 dark:text-white"><x-money :amount="$bill->amount" /></dd>
        </div>

        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Next due') }}</dt>
            <dd class="mt-1 font-medium text-zinc-800 dark:text-white">
                {{ $bill->is_active ? $bill->nextDueDate()->format('j M Y') : '—' }}
            </dd>
        </div>

        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Due') }}</dt>
            <dd class="mt-1 font-medium text-zinc-800 dark:text-white">
                @if ($bill->frequency === 'yearly')
                    {{ __(':day :month every year', ['day' => $bill->due_day, 'month' => date('F', mktime(0, 0, 0, (int) $bill->due_month, 1))]) }}
                @else
                    {{ __('Day :day of every month', ['day' => $bill->due_day]) }}
                @endif
            </dd>
        </div>

        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Reminder') }}</dt>
            <dd class="mt-1 font-medium text-zinc-800 dark:text-white">
                {{ trans_choice('{0} On the due day|{1} 1 day before|[2,*] :count days before', $bill->remind_days_before) }}
            </dd>
        </div>
    </dl>

    @if ($bill->notes)
        <div class="mt-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:text class="text-sm">{{ __('Notes') }}</flux:text>
            <p class="mt-1 whitespace-pre-line text-zinc-800 dark:text-white">{{ $bill->notes }}</p>
        </div>
    @endif

    <flux:heading size="lg" level="2" class="mt-10 mb-2">{{ __('Payment history') }}</flux:heading>

    @if ($payments->isEmpty())
        <flux:text>{{ __('No payments yet.') }}</flux:text>
    @else
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('For') }}</flux:table.column>
                <flux:table.column class="max-sm:hidden">{{ __('Paid on') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Amount') }}</flux:table.column>
                <flux:table.column><span class="sr-only">{{ __('Actions') }}</span></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($payments as $payment)
                    <flux:table.row :key="$payment->id">
                        <flux:table.cell variant="strong">
                            {{ $payment->period->format('F Y') }}
                            <flux:text class="text-xs sm:hidden">{{ __('Paid :date', ['date' => $payment->paid_on->format('j M Y')]) }}</flux:text>
                        </flux:table.cell>
                        <flux:table.cell class="max-sm:hidden">{{ $payment->paid_on->format('j M Y') }}</flux:table.cell>
                        <flux:table.cell align="end"><x-money :amount="$payment->amount" /></flux:table.cell>
                        <flux:table.cell align="end">
                            {{-- Payments are listed newest first, and only the latest one can be undone. --}}
                            @if ($loop->first)
                                <flux:modal.trigger name="undo-payment">
                                    <flux:button size="sm" variant="ghost" icon="arrow-uturn-left">{{ __('Undo') }}</flux:button>
                                </flux:modal.trigger>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach

                <flux:table.row>
                    <flux:table.cell variant="strong">{{ __('Total paid') }}</flux:table.cell>
                    <flux:table.cell class="max-sm:hidden"></flux:table.cell>
                    <flux:table.cell align="end" variant="strong"><x-money :amount="$payments->sum('amount')" /></flux:table.cell>
                    <flux:table.cell></flux:table.cell>
                </flux:table.row>
            </flux:table.rows>
        </flux:table>

        @php($latest = $payments->first())
        <x-confirm-dialog name="undo-payment" :heading="__('Undo the payment for :period?', ['period' => $latest->period->format('F Y')])" action="undoPayment({{ $latest->id }})" :button="__('Undo payment')" variant="primary">
            {{ __(':name will be unpaid for that period again.', ['name' => $bill->name]) }}
        </x-confirm-dialog>
    @endif
</section>
