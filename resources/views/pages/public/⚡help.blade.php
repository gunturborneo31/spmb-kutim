<?php

use App\Enums\DocumentType;
use App\Enums\PathType;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::public'), Title('Bantuan Pendaftaran')] class extends Component {
    /**
     * Common questions from parents, answered in plain words.
     *
     * @return list<array{question: string, answer: string}>
     */
    public function questions(): array
    {
        $maxChoices = config('spmb.max_school_choices');

        return [
            ['question' => __('Apa yang perlu disiapkan sebelum mendaftar?'), 'answer' => __('NISN anak, Kartu Keluarga, akta kelahiran, pas foto, rapor kelas 4–6, dan nomor HP orang tua yang aktif. Untuk jalur tertentu ada berkas tambahan, lihat daftar berkas di bawah.')],
            ['question' => __('Bagaimana cara masuk setelah membuat akun?'), 'answer' => __('Masuk dengan NISN dan kata sandi yang Anda buat. Tidak perlu email dan tidak ada kode verifikasi.')],
            ['question' => __('Saya lupa kata sandi. Bagaimana?'), 'answer' => __('Hubungi panitia sekolah atau posko SPMB. Panitia akan mengatur ulang kata sandi setelah mencocokkan data anak.')],
            ['question' => __('Tidak punya HP atau internet. Bisakah mendaftar?'), 'answer' => __('Bisa. Datang ke posko SPMB atau SMP terdekat dengan membawa berkas asli. Operator akan mendaftarkan anak Anda dan memberikan bukti pendaftaran.')],
            ['question' => __('Berapa sekolah yang bisa dipilih?'), 'answer' => __('Sampai :count SMP, diurutkan dari yang paling diinginkan. Bila tidak lolos di pilihan pertama, anak otomatis diikutkan seleksi di pilihan berikutnya.', ['count' => $maxChoices])],
            ['question' => __('Apa itu desa zona?'), 'answer' => __('Setiap sekolah punya daftar desa/kelurahan di sekitarnya. Calon siswa jalur Domisili yang alamat KK-nya berada di desa zona atau dalam radius sekolah diurutkan lebih dulu.')],
            ['question' => __('Sinyal putus saat mengisi formulir. Apakah isian hilang?'), 'answer' => __('Tidak. Isian yang belum disimpan diingat di HP atau komputer yang sama. Saat membuka formulir lagi, tekan "Pulihkan isian". Data baru terkirim ke panitia setelah menekan "Simpan & lanjut".')],
            ['question' => __('Foto berkas terlalu besar. Bagaimana?'), 'answer' => __('Foto dari kamera HP otomatis diperkecil sebelum dikirim, jadi bisa langsung diunggah. File PDF dibatasi :size MB.', ['size' => round(config('spmb.upload_max_kilobytes') / 1024, 1)])],
            ['question' => __('Formulir dikembalikan dengan status "Perlu perbaikan".'), 'answer' => __('Baca catatan verifikator di bagian atas formulir, perbaiki data atau unggah ulang berkas yang diminta, lalu kirim lagi dari halaman Ringkasan.')],
            ['question' => __('Bagaimana melihat hasil seleksi?'), 'answer' => __('Setelah pengumuman, buka menu "Cek hasil" dan masukkan nomor pendaftaran serta tanggal lahir anak. Hasil juga tampil di beranda akun pendaftar.')],
        ];
    }
}; ?>

<div class="mx-auto max-w-3xl space-y-10">
    <div>
        <h1 class="text-3xl font-extrabold">{{ __('Bantuan Pendaftaran') }}</h1>
        <p class="mt-2 text-zinc-600 dark:text-zinc-300">{{ __('Panduan singkat untuk orang tua dan calon siswa SMP se-Kabupaten :regency.', ['regency' => config('spmb.regency')]) }}</p>
    </div>

    <section class="rounded-card border border-zinc-200/70 bg-white p-5 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <h2 class="text-xl font-bold">{{ __('Kontak panitia') }}</h2>
        <x-help-contact class="mt-3" />
    </section>

    <section class="space-y-3">
        <h2 class="text-xl font-bold">{{ __('Pertanyaan yang sering diajukan') }}</h2>
        <div class="divide-y divide-zinc-200 rounded-card border border-zinc-200/70 bg-white dark:divide-zinc-700 dark:border-zinc-700 dark:bg-zinc-800">
            @foreach ($this->questions() as $item)
                <details class="group px-5 py-4" wire:key="faq-{{ $loop->index }}">
                    <summary class="flex min-h-8 cursor-pointer list-none items-center gap-3 font-semibold">
                        <span class="min-w-0 flex-1">{{ $item['question'] }}</span>
                        <flux:icon.chevron-down variant="mini" class="size-4 shrink-0 transition group-open:rotate-180" />
                    </summary>
                    <p class="mt-2 text-zinc-700 dark:text-zinc-300">{{ $item['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-xl font-bold">{{ __('Jalur dan berkas yang diperlukan') }}</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach (PathType::cases() as $pathType)
                <div class="rounded-card border border-zinc-200/70 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-800" wire:key="path-{{ $pathType->value }}">
                    <h3 class="flex items-center gap-2 font-bold"><span class="size-2.5 rounded-full {{ $pathType->colorClass() }}"></span>{{ __('Jalur :name', ['name' => $pathType->label()]) }}</h3>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $pathType->description() }}</p>
                    <ul class="mt-3 space-y-1 text-sm">
                        @foreach (DocumentType::forPath($pathType) as $documentType)
                            <li class="flex gap-2">
                                <flux:icon.document-text variant="micro" class="mt-0.5 size-4 shrink-0 text-accent" />
                                <span>{{ $documentType->label() }}@if (! in_array($documentType, DocumentType::requiredFor($pathType), true)) <span class="text-zinc-500">({{ __('jika ada') }})</span>@endif</span>
                            </li>
                        @endforeach
                        @if ($pathType === PathType::Achievement)
                            <li class="flex gap-2"><flux:icon.trophy variant="micro" class="mt-0.5 size-4 shrink-0 text-accent" /><span>{{ __('Sertifikat atau piagam juara') }}</span></li>
                        @endif
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-xl font-bold">{{ __('Memfoto berkas') }}</h2>
        <x-registration.photo-tips open />
    </section>
</div>
