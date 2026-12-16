<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-800 antialiased dark:bg-zinc-800 dark:text-white">
        <div class="mx-auto flex min-h-screen max-w-6xl flex-col px-6">
            <header class="flex h-20 items-center justify-between">
                <span class="flex items-center gap-2 text-xl font-semibold">
                    <x-app-logo-icon class="size-7" />
                    {{ config('app.name') }}
                </span>

                @guest
                    <flux:button variant="ghost" inset="right" :href="route('login')">{{ __('Log in') }}</flux:button>
                @endguest
            </header>

            <main class="grid flex-1 items-center gap-12 py-10 lg:grid-cols-2 lg:gap-16">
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
                            <flux:button variant="primary" :href="route('register')">{{ __('Create an account') }}</flux:button>
                        @endauth
                    </div>
                </div>

                <x-example-month class="w-full max-w-xl lg:justify-self-end" />
            </main>

            <footer class="flex flex-wrap justify-between gap-x-8 gap-y-2 py-8 text-sm text-zinc-600 dark:text-zinc-300">
                <p>{{ __('Kairos (καιρός) is the ancient Greek word for the right moment.') }}</p>
                <a href="https://github.com/Silentt9879/kairos" class="underline underline-offset-4">{{ __('Source code on GitHub') }}</a>
            </footer>
        </div>
    </body>
</html>
