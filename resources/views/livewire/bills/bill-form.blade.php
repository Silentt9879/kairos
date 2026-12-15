<section class="w-full max-w-xl">
    <flux:heading size="xl" level="1">{{ $bill ? __('Edit bill') : __('Add bill') }}</flux:heading>
    <flux:subheading size="lg" class="mb-6">
        {{ $bill ? __('Change the details of :name', ['name' => $bill->name]) : __('Add a bill or subscription you pay regularly') }}
    </flux:subheading>

    <form wire:submit="save" class="space-y-6">
        <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus />

        <div class="grid gap-6 sm:grid-cols-2">
            <flux:select wire:model="category" :label="__('Category')">
                @foreach (\App\Models\Bill::CATEGORIES as $category)
                    <flux:select.option :value="$category">{{ ucfirst($category) }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="amount" :label="__('Amount (RM)')" type="number" step="0.01" min="0.01" required />
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <flux:select wire:model.live="frequency" :label="__('Frequency')">
                <flux:select.option value="monthly">{{ __('Monthly') }}</flux:select.option>
                <flux:select.option value="yearly">{{ __('Yearly') }}</flux:select.option>
            </flux:select>

            @if ($frequency === 'yearly')
                <flux:select wire:model="due_month" :label="__('Due month')" :placeholder="__('Choose a month')">
                    @foreach (range(1, 12) as $month)
                        <flux:select.option :value="$month">{{ date('F', mktime(0, 0, 0, $month, 1)) }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <flux:input
                wire:model="due_day"
                :label="__('Due day of the month')"
                :description="__('In shorter months the last day is used.')"
                type="number"
                min="1"
                max="31"
                required
            />

            <flux:input
                wire:model="remind_days_before"
                :label="__('Remind me (days before)')"
                :description="__('0 means on the due day.')"
                type="number"
                min="0"
                max="30"
                required
            />
        </div>

        <flux:textarea wire:model="notes" :label="__('Notes')" rows="3" />

        <flux:checkbox
            wire:model="is_active"
            :label="__('Active')"
            :description="__('Inactive bills stay in the list but are not tracked.')"
        />

        <div class="flex items-center gap-4">
            <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="route('bills.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
