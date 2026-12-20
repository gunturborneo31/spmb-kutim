<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 bg-hero text-[17px] text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-50">
        <header class="border-b border-zinc-200/70 bg-white/85 backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/85">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex size-11 items-center justify-center rounded-xl bg-brand-gradient text-accent-foreground shadow-glow">
                        <x-app-logo-icon class="size-6" />
                    </span>
                    <span class="leading-tight">
                        <span class="block text-lg font-extrabold">{{ __('SPMB Kutim') }}</span>
                        <span class="block text-sm text-zinc-500 dark:text-zinc-400">{{ __('SMP se-Kabupaten :regency', ['regency' => config('spmb.regency')]) }}</span>
                    </span>
                </a>
                <nav class="flex flex-wrap items-center gap-1 text-base font-medium">
                    <a href="{{ route('result-check') }}" class="inline-flex min-h-11 items-center rounded-full px-4 hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('Cek hasil') }}</a>
                    <a href="{{ route('announcement') }}" class="inline-flex min-h-11 items-center rounded-full px-4 hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('Pengumuman') }}</a>
                    <a href="{{ route('help') }}" class="inline-flex min-h-11 items-center rounded-full px-4 hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('Bantuan') }}</a>
                    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-full border border-zinc-300 px-5 font-semibold hover:border-accent dark:border-zinc-600">{{ __('Masuk') }}</a>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
            {{ $slot }}
        </main>

        <footer class="mx-auto max-w-6xl px-4 pb-10 text-sm text-zinc-500 sm:px-6">&copy; {{ now()->year }} {{ config('spmb.organizer') }}</footer>

        @fluxScripts
    </body>
</html>
