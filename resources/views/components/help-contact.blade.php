@php
    $help = config('spmb.help');
    $whatsapp = filled($help['whatsapp'] ?? null) ? preg_replace('/^0/', '62', preg_replace('/\D/', '', $help['whatsapp'])) : null;
    $hasContact = $whatsapp || filled($help['phone'] ?? null) || filled($help['email'] ?? null) || filled($help['address'] ?? null);
@endphp

<div {{ $attributes->class('space-y-3') }}>
    @if ($hasContact)
        <ul class="space-y-2">
            @if ($whatsapp)
                <li>
                    <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-success px-4 font-semibold text-white hover:opacity-90">
                        <flux:icon.chat-bubble-left-right variant="mini" class="size-5" />
                        {{ __('WhatsApp :number', ['number' => $help['whatsapp']]) }}
                    </a>
                </li>
            @endif
            @if (filled($help['phone'] ?? null))
                <li class="flex items-center gap-2"><flux:icon.phone variant="mini" class="size-5 text-accent" /><span>{{ __('Telepon') }}: <span class="font-semibold select-all">{{ $help['phone'] }}</span></span></li>
            @endif
            @if (filled($help['email'] ?? null))
                <li class="flex items-center gap-2"><flux:icon.envelope variant="mini" class="size-5 text-accent" /><span>{{ __('Email') }}: <span class="font-semibold select-all">{{ $help['email'] }}</span></span></li>
            @endif
            @if (filled($help['address'] ?? null))
                <li class="flex items-start gap-2"><flux:icon.map-pin variant="mini" class="mt-0.5 size-5 shrink-0 text-accent" /><span>{{ __('Posko') }}: {{ $help['address'] }}</span></li>
            @endif
        </ul>
        @if (filled($help['hours'] ?? null))
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Layanan: :hours', ['hours' => $help['hours']]) }}</p>
        @endif
    @else
        <p>{{ __('Hubungi panitia SPMB di SMP tujuan pilihan pertama Anda, atau datang ke posko SPMB :organizer.', ['organizer' => config('spmb.organizer')]) }}</p>
    @endif
</div>
