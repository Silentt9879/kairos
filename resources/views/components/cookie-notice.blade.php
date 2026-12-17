{{--
    Tells visitors which cookies Kairos uses. They are all needed for the site to work,
    so there is nothing to accept or reject. The button is handled in resources/js/app.js.
--}}
@unless (request()->cookie('cookie_notice'))
    <section
        aria-label="{{ __('Cookies') }}"
        data-cookie-notice
        class="sticky bottom-4 z-10 mx-auto flex w-full max-w-2xl items-center justify-between gap-4 rounded-lg border border-zinc-200 bg-white p-4 text-sm text-zinc-600 shadow-lg dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-300"
    >
        <p>{{ __('Kairos uses cookies only to keep you signed in, protect its forms and remember that you closed this message. No ads or tracking.') }}</p>

        <flux:button size="sm" data-cookie-notice-close>{{ __('Got it') }}</flux:button>
    </section>
@endunless
