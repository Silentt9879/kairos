@props(['bill'])

@php
    $status = $bill->status();

    $color = match ($status) {
        'paid' => 'green',
        'due' => 'yellow',
        'overdue' => 'red',
        default => 'zinc',
    };
@endphp

<flux:badge size="sm" :color="$color">{{ ucfirst($status) }}</flux:badge>
