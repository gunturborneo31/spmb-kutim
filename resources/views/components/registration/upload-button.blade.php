@props([
    'property',
    'label' => __('Foto / pilih file'),
])

{{-- Photos are shrunk in the browser before upload (see compressedUpload in app.js). --}}
<div x-data="compressedUpload(@js($property))" class="flex flex-col items-start gap-1.5">
    <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-zinc-200 px-3 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-700"
           x-bind:class="busy && 'pointer-events-none opacity-60'">
        <flux:icon.arrow-up-tray variant="mini" class="size-4" />
        <span x-text="busy ? status : @js($label)">{{ $label }}</span>
        <input type="file" class="sr-only" accept="image/*,application/pdf" x-on:change="pick($event)" x-bind:disabled="busy">
    </label>
    <div x-show="busy" x-cloak class="h-1.5 w-32 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700" role="progressbar" x-bind:aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100">
        <div class="h-full rounded-full bg-accent transition-all" x-bind:style="`width: ${progress}%`"></div>
    </div>
    <p x-show="failed" x-cloak class="max-w-xs text-sm text-red-600 dark:text-red-400" x-text="failed"></p>
</div>
