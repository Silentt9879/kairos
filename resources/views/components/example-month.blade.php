{{--
    The calendar on the home page: the real current month with made-up bills.
    Bills before today are shown as paid, and the first one from today on is the next to pay.
--}}
@php
    $today = now();

    // Due day => bill
    $bills = [
        1 => ['name' => __('Rent'), 'amount' => 1200],
        5 => ['name' => __('Phone'), 'amount' => 58],
        12 => ['name' => __('Electricity'), 'amount' => 180.5],
        20 => ['name' => __('Internet'), 'amount' => 129],
        28 => ['name' => __('Car loan'), 'amount' => 640],
    ];

    $nextDay = collect($bills)->keys()->first(fn (int $day) => $day >= $today->day);
@endphp

<figure {{ $attributes }}>
    {{-- Hidden from screen readers: the caption below says the same thing in words. --}}
    <div class="grid grid-cols-7 gap-1 text-sm sm:gap-1.5" aria-hidden="true">
        @foreach ([__('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat'), __('Sun')] as $weekday)
            <div class="px-2 pb-1 text-zinc-500 dark:text-zinc-400">{{ $weekday }}</div>
        @endforeach

        @for ($day = 1; $day <= $today->daysInMonth; $day++)
            <div
                @class([
                    'flex aspect-square flex-col justify-between rounded-md p-1.5 sm:p-2',
                    'text-zinc-500 dark:text-zinc-400' => ! isset($bills[$day]),
                    'bg-green-100 text-green-900 dark:bg-green-400/20 dark:text-green-200' => isset($bills[$day]) && $day < $today->day,
                    'bg-amber-300 text-amber-950' => $day === $nextDay,
                    'bg-zinc-100 text-zinc-800 dark:bg-white/10 dark:text-white' => isset($bills[$day]) && $day > $today->day && $day !== $nextDay,
                    'ring-2 ring-zinc-800 dark:ring-white' => $day === $today->day,
                ])
                @style(['grid-column-start: '.$today->startOfMonth()->dayOfWeekIso => $day === 1])
            >
                <span class="text-base font-medium sm:text-lg">{{ $day }}</span>
                <span class="hidden text-xs leading-tight sm:block">{{ $bills[$day]['name'] ?? '' }}</span>
            </div>
        @endfor
    </div>

    <figcaption class="mt-4 text-sm text-zinc-600 dark:text-zinc-300">
        {{ __('An example month, with today outlined and paid bills in green.') }}
        @if ($nextDay)
            {{ __('Next to pay: :name on :date,', ['name' => $bills[$nextDay]['name'], 'date' => $today->setDay($nextDay)->format('j F')]) }}
            <span class="whitespace-nowrap"><x-money :amount="$bills[$nextDay]['amount']" /></span>
        @else
            {{ __('Every bill is paid.') }}
        @endif
    </figcaption>
</figure>
