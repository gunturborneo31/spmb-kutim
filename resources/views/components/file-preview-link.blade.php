@props([
    'href',
    'isImage' => false,
    'title' => null,
])

{{--
    Link to an applicant file. Images open in a preview popup with "open in new tab" and download
    buttons; other files (PDF) open in a new tab as before. The image only loads when the popup opens.
--}}
@php
    $modalName = 'file-preview-'.md5($href);
    $downloadHref = $href.(str_contains($href, '?') ? '&' : '?').'unduh=1';
@endphp

@if ($isImage)
    <flux:modal.trigger :name="$modalName">
        <button type="button" {{ $attributes->class('cursor-pointer text-start font-medium text-accent-content underline decoration-accent-content/30 underline-offset-4 hover:decoration-current') }}>
            {{ $slot }}
        </button>
    </flux:modal.trigger>

    <flux:modal :name="$modalName" class="w-full max-w-3xl">
        <div class="space-y-4" x-data="{ open: false }" x-on:modal-show.document="if ($event.detail.name === @js($modalName)) open = true">
            <flux:heading size="lg" class="pe-8">{{ $title ?? $slot }}</flux:heading>

            <div class="flex min-h-40 items-center justify-center overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-900">
                <template x-if="open">
                    <img src="{{ $href }}" alt="{{ $title ?? $slot }}" class="max-h-[70vh] w-auto object-contain">
                </template>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button :href="$href" target="_blank" rel="noopener" icon="arrow-top-right-on-square">{{ __('Buka di tab baru') }}</flux:button>
                <flux:button :href="$downloadHref" variant="primary" icon="arrow-down-tray">{{ __('Unduh') }}</flux:button>
            </div>
        </div>
    </flux:modal>
@else
    <flux:link :href="$href" target="_blank" {{ $attributes }}>{{ $slot }}</flux:link>
@endif
