<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="motion-safe:animate-fade">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
