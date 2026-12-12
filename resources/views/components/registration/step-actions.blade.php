@props([
    'previous' => null,
    'label' => __('Simpan & lanjut'),
])

<div class="mt-8 flex flex-col-reverse gap-3 border-t border-zinc-200/70 pt-6 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
    @if ($previous)
        <flux:button :href="$previous" variant="ghost" icon="arrow-left" wire:navigate class="min-h-11">{{ __('Kembali') }}</flux:button>
    @else
        <span></span>
    @endif

    <flux:button type="submit" variant="primary" icon:trailing="arrow-right" class="min-h-12 px-6 text-base">{{ $label }}</flux:button>
</div>
