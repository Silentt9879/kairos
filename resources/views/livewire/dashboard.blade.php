<div class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Dashboard') }}</flux:heading>
            <flux:subheading size="lg">{{ now()->format('F Y') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('bills.create')" wire:navigate>
            {{ __('Add bill') }}
        </flux:button>
    </div>

    @if (auth()->user()->is_demo)
        <flux:callout icon="information-circle" :heading="__('This is your own demo account')">
            <flux:callout.text>
                {{ __('The bills are made up, so change or delete anything you like. The account is deleted after a day. If a page asks for your password, it is "password".') }}
            </flux:callout.text>
        </flux:callout>
    @endif

    @unless ($hasBills)
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600">
            <flux:heading>{{ __('No bills yet') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Add your first bill and this page will show what is due and what is paid.') }}</flux:text>
        </div>
    @endunless

    {{-- This month --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
        @foreach ([
            __('Due this month') => $paidThisMonth + $leftThisMonth,
            __('Paid') => $paidThisMonth,
            __('Left to pay') => $leftThisMonth,
        ] as $label => $amount)
            <div @class(['rounded-xl border border-zinc-200 p-4 dark:border-zinc-700', 'max-sm:col-span-2' => $loop->first])>
                <flux:text>{{ $label }}</flux:text>
                <div class="mt-1 text-xl font-semibold text-zinc-800 sm:text-2xl dark:text-white"><x-money :amount="$amount" /></div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <x-bill-due-list :heading="__('Overdue')" :bills="$overdueBills" :empty="__('Nothing overdue.')" urgent />
        <x-bill-due-list :heading="__('Due in the next 7 days')" :bills="$upcomingBills" :empty="__('Nothing due in the next 7 days.')" />
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        {{-- Spending chart: one column per month, scaled to the highest month. --}}
        <section class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg" level="2">{{ __('Paid per month') }}</flux:heading>
            <flux:text class="text-sm">{{ __('Last 6 months in RM, by the month each payment covers') }}</flux:text>

            @php($highest = $spending->max('total'))

            @if ($highest == 0)
                <flux:text class="mt-4">{{ __('No payments in the last 6 months.') }}</flux:text>
            @else
                {{-- The visual chart is hidden from screen readers; the table below has the same numbers. --}}
                <div class="mt-4 pt-6" aria-hidden="true">
                    <div class="flex h-32 lg:h-56 gap-2 border-b border-zinc-200 dark:border-zinc-700">
                        @foreach ($spending as $month)
                            <flux:tooltip :content="$month['month']->format('F Y').': RM '.number_format($month['total'], 2)" class="flex h-full flex-1 items-end justify-center">
                                <div class="relative w-6 rounded-t bg-accent motion-safe:animate-grow-up motion-safe:transition-[height] motion-safe:duration-500" style="height: {{ round($month['total'] / $highest * 100, 1) }}%; animation-delay: {{ $loop->index * 60 }}ms">
                                    @if ($month['total'] > 0)
                                        {{-- Rounded to fit on a phone; the tooltip has the exact amount. --}}
                                        <span class="absolute bottom-full left-1/2 mb-1 -translate-x-1/2 text-xs font-medium text-zinc-800 dark:text-white">
                                            {{ number_format($month['total']) }}
                                        </span>
                                    @endif
                                </div>
                            </flux:tooltip>
                        @endforeach
                    </div>

                    <div class="mt-2 flex gap-2">
                        @foreach ($spending as $month)
                            <div class="flex-1 text-center text-xs text-zinc-500 dark:text-zinc-400">{{ $month['month']->format('M') }}</div>
                        @endforeach
                    </div>
                </div>

                {{-- sr-only goes on a wrapper: browsers ignore its 1px size on a <table>, which made the page scroll too far. --}}
                <div class="sr-only">
                    <table>
                        <caption>{{ __('Paid per month') }}</caption>
                        <tr>
                            <th scope="col">{{ __('Month') }}</th>
                            <th scope="col">{{ __('Paid') }}</th>
                        </tr>
                        @foreach ($spending as $month)
                            <tr>
                                <td>{{ $month['month']->format('F Y') }}</td>
                                <td><x-money :amount="$month['total']" /></td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </section>

        {{-- One bar per category, scaled to the highest category. --}}
        <section class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg" level="2">{{ __('Paid per category') }}</flux:heading>
            <flux:text class="text-sm">{{ __('Last 6 months') }}</flux:text>

            @if ($categories->isEmpty())
                <flux:text class="mt-4">{{ __('No payments in the last 6 months.') }}</flux:text>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach ($categories as $category => $total)
                        <li>
                            <div class="flex justify-between gap-4 text-sm text-zinc-800 dark:text-white">
                                <span>{{ ucfirst($category) }}</span>
                                <span class="font-medium"><x-money :amount="$total" /></span>
                            </div>
                            <div class="mt-1 h-2 rounded-r bg-accent motion-safe:animate-grow-right motion-safe:transition-[width] motion-safe:duration-500" style="width: {{ round($total / $categories->max() * 100, 1) }}%; animation-delay: {{ $loop->index * 60 }}ms" aria-hidden="true"></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
