{{--
    Goes around the two fields for a new password, and shows which password rules are met while typing.
    The rules come from Password::defaults() in AppServiceProvider. The server still checks them all.
--}}
@php
    $rules = \Illuminate\Validation\Rules\Password::default()->appliedRules();

    // Each rule's text, with its check in JavaScript. \p{...} are the same character groups Laravel checks.
    $checks = [__('At least :min characters', ['min' => $rules['min']]) => "[...password].length >= {$rules['min']}"];

    if ($rules['mixedCase']) {
        $checks[__('An upper case and a lower case letter')] = '/\p{Lu}/u.test(password) && /\p{Ll}/u.test(password)';
    }

    if ($rules['numbers']) {
        $checks[__('A number')] = '/\p{N}/u.test(password)';
    }

    if ($rules['symbols']) {
        $checks[__('A symbol, such as ! ? @ or #')] = '/[\p{Z}\p{S}\p{P}]/u.test(password)';
    }
@endphp

{{-- Submitting clears the fields, so the checklist starts again too. --}}
<div
    {{ $attributes->class('flex flex-col gap-6') }}
    x-data="{ password: '', confirmation: '' }"
    x-on:submit.window="password = ''; confirmation = ''"
>
    <div x-on:input="password = $event.target.value">
        {{ $slot }}

        {{-- Grey until you type, then green for each rule that is met and red for the rest. --}}
        <ul id="password-rules" class="mt-3 space-y-1.5 text-sm text-zinc-600 dark:text-zinc-400">
            @foreach ($checks as $text => $check)
                <li
                    class="flex items-center gap-2"
                    x-data="{ get met() { return {{ $check }} } }"
                    x-bind:class="password && (met ? 'text-green-700 dark:text-green-400' : 'text-red-600 dark:text-red-400')"
                >
                    <flux:icon.check variant="micro" class="shrink-0" x-show="met || ! password" />
                    <flux:icon.x-mark variant="micro" class="shrink-0" x-show="password && ! met" x-cloak />
                    {{ $text }}
                    <span class="sr-only" x-text="met ? '{{ __('(done)') }}' : '{{ __('(not yet)') }}'"></span>
                </li>
            @endforeach
        </ul>

        @if ($rules['uncompromised'])
            <flux:text class="mt-3 text-xs text-zinc-600 dark:text-zinc-400">
                {{ __('Passwords found in known data leaks are not accepted. This is checked when you submit the form.') }}
            </flux:text>
        @endif
    </div>

    <div x-on:input="confirmation = $event.target.value">
        {{ $confirmation }}

        <div class="mt-3 text-sm" aria-live="polite" x-show="confirmation" x-cloak>
            <span class="flex items-center gap-2 text-green-700 dark:text-green-400" x-show="confirmation === password">
                <flux:icon.check variant="micro" class="shrink-0" /> {{ __('The passwords match') }}
            </span>
            <span class="flex items-center gap-2 text-red-600 dark:text-red-400" x-show="confirmation !== password">
                <flux:icon.x-mark variant="micro" class="shrink-0" /> {{ __('The passwords do not match yet') }}
            </span>
        </div>
    </div>
</div>
