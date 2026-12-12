@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-1.5">
    <flux:heading size="xl" level="1" class="text-2xl! font-extrabold!">{{ $title }}</flux:heading>
    <flux:subheading class="text-base">{{ $description }}</flux:subheading>
</div>
