@props(['code', 'label', 'title', 'text', 'href' => '/', 'button' => __('Back to Kairos')])

{{--
    The page for an error such as 404, used by the views in resources/views/errors.
    The 500 page uses it too, so it must not need the database or the signed-in user.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-800 antialiased dark:bg-zinc-800 dark:text-white">
        <main class="mx-auto flex min-h-svh max-w-md flex-col justify-center px-6 py-12">
            {{-- A day from the home page's calendar, with the error code as the date. --}}
            <div class="flex size-24 flex-col justify-between rounded-md border border-amber-400 bg-amber-300 p-2.5 text-amber-950 motion-safe:animate-appear" aria-hidden="true">
                <span class="text-2xl font-medium">{{ $code }}</span>
                <span class="text-xs">{{ $label }}</span>
            </div>

            <h1 class="mt-8 text-3xl font-semibold tracking-tight">{{ $title }}</h1>
            <p class="mt-3 text-zinc-600 dark:text-zinc-300">{{ $text }}</p>

            <div class="mt-8">
                <flux:button variant="primary" :href="$href">{{ $button }}</flux:button>
            </div>
        </main>
    </body>
</html>
