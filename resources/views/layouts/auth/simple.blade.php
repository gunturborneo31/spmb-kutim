<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-50">
        <div class="grid min-h-svh lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            {{-- Brand panel, desktop only. --}}
            <aside class="relative hidden overflow-hidden bg-sidebar bg-sidebar-gradient p-12 text-white lg:flex lg:flex-col lg:justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-3" wire:navigate>
                    <span class="flex size-11 items-center justify-center rounded-xl bg-gold text-sidebar">
                        <x-app-logo-icon class="size-6" />
                    </span>
                    <span class="leading-tight">
                        <span class="block text-lg font-extrabold">{{ __('SPMB Kutim') }}</span>
                        <span class="block text-sm text-sidebar-text">{{ __('SMP se-Kabupaten :regency', ['regency' => config('spmb.regency')]) }}</span>
                    </span>
                </a>

                <div class="flex max-w-md flex-col gap-6">
                    <h2 class="text-4xl leading-tight font-extrabold tracking-tight">{{ __('Daftarkan anak ke sekolah, langkah demi langkah.') }}</h2>
                    <ul class="flex flex-col gap-3 text-lg text-sidebar-text">
                        @foreach ([__('Bisa dari HP, tidak perlu antre'), __('Data tersimpan otomatis'), __('Pantau status pendaftaran kapan saja')] as $point)
                            <li class="flex items-center gap-3">
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-white/10 text-gold">
                                    <flux:icon.check variant="micro" />
                                </span>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="text-sm text-sidebar-text">{{ config('spmb.organizer') }}</p>

                <div class="pointer-events-none absolute -right-24 -bottom-24 size-80 rounded-full bg-accent/30 blur-3xl" aria-hidden="true"></div>
            </aside>

            {{-- Form side. --}}
            <main class="flex flex-col items-center justify-center bg-hero px-5 py-10 sm:px-10">
                <div class="flex w-full max-w-md flex-col gap-6">
                    <a href="{{ route('home') }}" class="flex items-center justify-center gap-3 lg:hidden" wire:navigate>
                        <span class="flex size-11 items-center justify-center rounded-xl bg-brand-gradient text-accent-foreground shadow-glow">
                            <x-app-logo-icon class="size-6" />
                        </span>
                        <span class="leading-tight">
                            <span class="block text-lg font-extrabold">{{ __('SPMB Kutim') }}</span>
                            <span class="block text-sm text-zinc-500 dark:text-zinc-400">{{ __('SMP se-Kabupaten :regency', ['regency' => config('spmb.regency')]) }}</span>
                        </span>
                    </a>

                    <div class="rounded-card border border-zinc-200/70 bg-white p-6 shadow-card sm:p-8 dark:border-zinc-700 dark:bg-zinc-800">
                        {{ $slot }}
                    </div>

                    <p class="text-center text-sm text-zinc-500 dark:text-zinc-400">
                        <a href="{{ route('home') }}" class="font-medium hover:text-accent" wire:navigate>&larr; {{ __('Kembali ke halaman depan') }}</a>
                    </p>
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
