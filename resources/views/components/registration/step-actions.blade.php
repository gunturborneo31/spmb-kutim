@props([
    'previous' => null,
    'label' => __('Simpan & lanjut'),
    'draftFields' => [],
])

{{-- formDraft (app.js) keeps unsaved input of this form on the device and offers to restore it. --}}
<div x-data="formDraft(@js((string) auth()->id()), @js($draftFields))">
    <div x-show="restorable" x-cloak role="status"
         class="fixed inset-x-0 bottom-0 z-40 border-t border-gold/40 bg-gold-soft px-4 py-3 text-zinc-900 shadow-lg sm:px-6"
         style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom))">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center gap-3">
            <flux:icon.arrow-uturn-left variant="mini" class="size-5 shrink-0 text-gold" />
            <p class="min-w-0 flex-1 text-sm">
                {{ __('Ada isian langkah ini yang belum tersimpan dari') }} <span class="font-semibold" x-text="savedAtLabel()"></span>.
            </p>
            <div class="flex gap-2">
                <button type="button" x-on:click="discard" class="min-h-11 rounded-lg px-3 text-sm font-medium hover:bg-black/5">{{ __('Abaikan') }}</button>
                <button type="button" x-on:click="restore" class="min-h-11 rounded-lg bg-accent px-4 text-sm font-semibold text-accent-foreground hover:bg-accent-hover">{{ __('Pulihkan isian') }}</button>
            </div>
        </div>
    </div>

    <div class="mt-8 flex flex-col-reverse gap-3 border-t border-zinc-200/70 pt-6 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
        @if ($previous)
            <flux:button :href="$previous" variant="ghost" icon="arrow-left" wire:navigate class="min-h-11">{{ __('Kembali') }}</flux:button>
        @else
            <span></span>
        @endif

        <flux:button type="submit" variant="primary" icon:trailing="arrow-right" class="min-h-12 px-6 text-base">{{ $label }}</flux:button>
    </div>
</div>
