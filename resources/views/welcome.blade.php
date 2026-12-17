<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-800 antialiased dark:bg-zinc-800 dark:text-white">
        <div class="mx-auto max-w-6xl px-6">
            <header class="flex h-20 items-center justify-between">
                <span class="flex items-center gap-2 text-xl font-semibold">
                    <x-app-logo-icon class="size-7" />
                    {{ config('app.name') }}
                </span>

                @guest
                    <flux:button variant="ghost" inset="right" :href="route('login')">{{ __('Log in') }}</flux:button>
                @endguest
            </header>

            <main>
                <div class="grid items-center gap-12 pt-10 pb-20 lg:grid-cols-2 lg:gap-16">
                    <div>
                        <h1 class="max-w-lg text-5xl leading-none font-semibold tracking-tight text-balance sm:text-6xl">
                            {{ __('Pay every bill at the right moment') }}
                        </h1>

                        <p class="mt-6 max-w-md text-lg text-zinc-600 dark:text-zinc-300">
                            {{ __('Kairos keeps your recurring bills and subscriptions in one place. See what is due, what is overdue and what you have paid, and get an email before each due date.') }}
                        </p>

                        <div class="mt-8">
                            @auth
                                <flux:button variant="primary" :href="route('dashboard')">{{ __('Go to dashboard') }}</flux:button>
                            @else
                                <form method="POST" action="{{ route('demo.store') }}" class="flex flex-wrap gap-3">
                                    @csrf
                                    <flux:button variant="primary" type="submit">{{ __('Try the demo') }}</flux:button>
                                    <flux:button :href="route('register')">{{ __('Create an account') }}</flux:button>
                                </form>
                                <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-300">
                                    {{ __('The demo needs no sign-up. You get your own copy with example bills, deleted after a day.') }}
                                </p>
                            @endauth
                        </div>
                    </div>

                    <x-example-month class="w-full max-w-xl lg:justify-self-end" />
                </div>

                {{-- The examples use made-up bills, with dates counted from today. --}}
                <div class="grid gap-x-12 gap-y-14 border-t border-zinc-200 py-16 lg:grid-cols-3 dark:border-zinc-700">
                    <x-home-feature :title="__('See what needs paying')" :text="__('Overdue bills come first, then whatever is due next.')">
                        <ul class="space-y-3">
                            @foreach ([
                                ['name' => __('Water'), 'due' => now()->subDays(2), 'color' => 'red', 'status' => __('Overdue')],
                                ['name' => __('Music streaming'), 'due' => now()->addDays(3), 'color' => 'yellow', 'status' => __('Due')],
                                ['name' => __('Car insurance'), 'due' => now()->addMonths(8), 'color' => 'green', 'status' => __('Paid')],
                            ] as $bill)
                                <li class="flex items-center justify-between gap-4">
                                    <span>
                                        <span class="font-medium">{{ $bill['name'] }}</span>
                                        <span class="block text-zinc-500 dark:text-zinc-400">{{ __('Next due :date', ['date' => $bill['due']->format('j M Y')]) }}</span>
                                    </span>
                                    <flux:badge size="sm" :color="$bill['color']">{{ $bill['status'] }}</flux:badge>
                                </li>
                            @endforeach
                        </ul>
                    </x-home-feature>

                    <x-home-feature :title="__('Get an email in time')" :text="__('Choose how many days before the due date, for each bill.')">
                        {{-- The same words as the real email in BillDueReminder. --}}
                        @php($dueOn = now()->addDays(3)->format('j F Y'))
                        <div class="rounded-md bg-zinc-100 p-4 dark:bg-white/10">
                            <p class="font-medium">{{ __('Reminder: :bill is due on :date', ['bill' => __('Music streaming'), 'date' => $dueOn]) }}</p>
                            <p class="mt-2 text-zinc-600 dark:text-zinc-300">{{ __(':bill (:amount) is due on :date.', ['bill' => __('Music streaming'), 'amount' => 'RM 16.90', 'date' => $dueOn]) }}</p>
                        </div>
                    </x-home-feature>

                    <x-home-feature :title="__('Know what you paid')" :text="__('Every payment is kept with its date and amount, even when the amount changes.')">
                        <table class="w-full">
                            <caption class="sr-only">{{ __('Example payments for an electricity bill') }}</caption>
                            <tr class="text-left text-zinc-500 dark:text-zinc-400">
                                <th scope="col" class="pb-2 font-normal">{{ __('Electricity') }}</th>
                                <th scope="col" class="pb-2 text-right font-normal">{{ __('Amount') }}</th>
                            </tr>
                            @foreach ([1 => 203.45, 2 => 180.50, 3 => 176.20] as $monthsAgo => $amount)
                                <tr>
                                    <td class="py-1.5 font-medium">{{ now()->startOfMonth()->subMonths($monthsAgo)->format('F Y') }}</td>
                                    <td class="py-1.5 text-right"><x-money :amount="$amount" /></td>
                                </tr>
                            @endforeach
                        </table>
                    </x-home-feature>
                </div>
            </main>

            <footer class="flex flex-wrap justify-between gap-x-8 gap-y-2 py-8 text-sm text-zinc-600 dark:text-zinc-300">
                <p>{{ __('Kairos (καιρός) is the ancient Greek word for the right moment.') }}</p>
                <a href="https://github.com/Silentt9879/kairos" class="underline underline-offset-4">{{ __('Source code on GitHub') }}</a>
            </footer>

            <x-cookie-notice />
        </div>
    </body>
</html>
