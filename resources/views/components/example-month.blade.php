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
                    'group flex aspect-square flex-col justify-between rounded-md border p-1.5 transition motion-safe:hover:-translate-y-0.5',
                    'border-zinc-200 text-zinc-500 hover:border-zinc-400 dark:border-zinc-700 dark:text-zinc-400 dark:hover:border-zinc-500' => ! isset($bills[$day]),
                    'border-green-300 bg-green-100 text-green-900 hover:border-green-500 dark:border-green-400/40 dark:bg-green-400/20 dark:text-green-200 dark:hover:border-green-400' => isset($bills[$day]) && $day < $today->day,
                    'border-amber-400 bg-amber-300 text-amber-950 hover:border-amber-600 dark:hover:border-amber-100' => $day === $nextDay,
                    'border-zinc-300 bg-zinc-100 text-zinc-800 hover:border-zinc-500 dark:border-zinc-600 dark:bg-white/10 dark:text-white dark:hover:border-zinc-400' => isset($bills[$day]) && $day > $today->day && $day !== $nextDay,
                    'ring-2 ring-zinc-800 dark:ring-white' => $day === $today->day,
                    $day === $nextDay ? 'motion-safe:animate-next-due' : 'motion-safe:animate-appear',
                ])
                {{-- The days appear one after another. The second delay is for the glow on the next bill to pay. --}}
                @style([
                    'animation-delay: '.($day * 20).'ms, 1000ms',
                    'grid-column-start: '.$today->startOfMonth()->dayOfWeekIso => $day === 1,
                ])
            >
                <span class="text-base font-medium sm:text-lg">{{ $day }}</span>
                @isset($bills[$day])
                    {{-- The name changes to the amount while the mouse is over the day. --}}
                    <span class="hidden text-xs leading-tight sm:block sm:group-hover:hidden lg:max-xl:text-[0.625rem]">{{ $bills[$day]['name'] }}</span>
                    <span class="hidden text-xs leading-tight whitespace-nowrap sm:group-hover:block lg:max-xl:text-[0.625rem]"><x-money :amount="$bills[$day]['amount']" /></span>
                @endisset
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
