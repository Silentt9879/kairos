@props(['bill'])

@php
    $status = $bill->status();

    $color = match ($status) {
        'paid' => 'green',
        'due' => 'amber',
        'overdue' => 'red',
        default => 'zinc',
    };
@endphp

<flux:badge size="sm" :color="$color">{{ ucfirst($status) }}</flux:badge>
