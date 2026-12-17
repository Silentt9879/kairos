// The "Got it" button in components/cookie-notice.blade.php: remember it for a year and hide the notice.
// Listening on the document also covers pages opened with wire:navigate.
document.addEventListener('click', (event) => {
    if (! event.target.closest('[data-cookie-notice-close]')) {
        return;
    }

    const oneYear = 60 * 60 * 24 * 365;

    document.cookie = `cookie_notice=closed; max-age=${oneYear}; path=/; samesite=lax; secure`;
    document.querySelector('[data-cookie-notice]').remove();
});

// The Back button shows a saved copy of the page, which may still have the notice.
document.addEventListener('livewire:navigated', () => {
    if (document.cookie.includes('cookie_notice=')) {
        document.querySelector('[data-cookie-notice]')?.remove();
    }
});
