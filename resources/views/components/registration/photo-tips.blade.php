<details {{ $attributes->class('group rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-900/40') }}>
    <summary class="flex min-h-8 cursor-pointer list-none items-center gap-2 font-medium text-zinc-900 dark:text-white">
        <flux:icon.camera variant="mini" class="size-5 text-accent" />
        {{ __('Cara memfoto berkas agar mudah dibaca') }}
        <flux:icon.chevron-down variant="mini" class="ms-auto size-4 transition group-open:rotate-180" />
    </summary>
    <ul class="mt-3 grid gap-2 text-sm text-zinc-700 sm:grid-cols-2 dark:text-zinc-300">
        <li class="flex gap-2"><flux:icon.check variant="mini" class="size-4 shrink-0 text-success" />{{ __('Letakkan berkas di meja atau lantai yang rata, di tempat terang.') }}</li>
        <li class="flex gap-2"><flux:icon.check variant="mini" class="size-4 shrink-0 text-success" />{{ __('Foto lurus dari atas, seluruh halaman masuk sampai ke tepi kertas.') }}</li>
        <li class="flex gap-2"><flux:icon.check variant="mini" class="size-4 shrink-0 text-success" />{{ __('Pastikan semua tulisan, NIK, dan cap terbaca jelas.') }}</li>
        <li class="flex gap-2"><flux:icon.check variant="mini" class="size-4 shrink-0 text-success" />{{ __('Satu file untuk satu berkas. Rapor beberapa halaman boleh digabung jadi satu PDF.') }}</li>
        <li class="flex gap-2"><flux:icon.x-mark variant="mini" class="size-4 shrink-0 text-red-600" />{{ __('Jangan buram, miring, terpotong, atau silau terkena lampu/blitz.') }}</li>
        <li class="flex gap-2"><flux:icon.x-mark variant="mini" class="size-4 shrink-0 text-red-600" />{{ __('Jangan foto layar HP lain atau fotokopi yang sudah pudar.') }}</li>
    </ul>
</details>
