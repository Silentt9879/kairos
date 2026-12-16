@props(['title', 'text'])

{{-- One feature on the home page, with a small example of it below the text. --}}
<section>
    <h2 class="text-xl font-semibold tracking-tight">{{ $title }}</h2>
    <p class="mt-2 text-zinc-600 dark:text-zinc-300">{{ $text }}</p>
    <div class="mt-6 text-sm">{{ $slot }}</div>
</section>
