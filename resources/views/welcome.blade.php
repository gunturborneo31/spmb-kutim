<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => __('Beranda')])
    </head>
    <body class="min-h-screen bg-white text-[17px] leading-relaxed text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-50">
        @php($academicYear = \App\Models\AcademicYear::active())

        <header class="sticky top-0 z-20 border-b border-zinc-200/70 bg-white/85 backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/85">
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

                <nav class="flex items-center gap-1 sm:gap-2" aria-label="{{ __('Menu utama') }}">
                    <a href="#jalur" class="hidden min-h-11 items-center rounded-full px-4 text-base font-medium hover:bg-zinc-100 md:inline-flex dark:hover:bg-zinc-800">{{ __('Jalur') }}</a>
                    <a href="#cara" class="hidden min-h-11 items-center rounded-full px-4 text-base font-medium hover:bg-zinc-100 md:inline-flex dark:hover:bg-zinc-800">{{ __('Cara daftar') }}</a>
                    <a href="#dokumen" class="hidden min-h-11 items-center rounded-full px-4 text-base font-medium hover:bg-zinc-100 md:inline-flex dark:hover:bg-zinc-800">{{ __('Syarat') }}</a>
                    <a href="{{ route('result-check') }}" class="hidden min-h-11 items-center rounded-full px-4 text-base font-medium hover:bg-zinc-100 sm:inline-flex dark:hover:bg-zinc-800">{{ __('Cek hasil') }}</a>
                    <a href="{{ route('help') }}" class="inline-flex min-h-11 items-center rounded-full px-4 text-base font-medium hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('Bantuan') }}</a>
                    <a href="{{ route('announcement') }}" class="hidden min-h-11 items-center rounded-full px-4 text-base font-medium hover:bg-zinc-100 sm:inline-flex dark:hover:bg-zinc-800">{{ __('Pengumuman') }}</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center rounded-full bg-brand-gradient px-5 text-base font-semibold text-accent-foreground shadow-glow">
                            {{ __('Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-full border border-zinc-300 px-5 text-base font-semibold hover:border-accent hover:text-accent dark:border-zinc-600">
                            {{ __('Masuk') }}
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        <main>
            {{-- Hero --}}
            <section class="bg-zinc-50 bg-hero dark:bg-zinc-900">
                <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)]">
                    <div class="flex flex-col gap-6">
                        @if ($academicYear?->isRegistrationOpen())
                            <span class="inline-flex items-center gap-2 self-start rounded-full bg-accent/10 px-4 py-1.5 text-sm font-semibold text-accent-content">
                                <span class="size-2 rounded-full bg-success"></span>
                                {{ __('Pendaftaran dibuka sampai :date', ['date' => $academicYear->registration_ends_on->translatedFormat('d F Y')]) }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-2 self-start rounded-full bg-zinc-200/70 px-4 py-1.5 text-sm font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                {{ __('Sistem Penerimaan Murid Baru') }} {{ $academicYear?->name }}
                            </span>
                        @endif

                        <h1 class="text-4xl leading-[1.15] font-extrabold tracking-tight sm:text-5xl">
                            {{ __('Daftarkan anak ke SMP di Kabupaten :regency, langkah demi langkah.', ['regency' => config('spmb.regency')]) }}
                        </h1>
                        <p class="max-w-xl text-lg text-zinc-600 sm:text-xl dark:text-zinc-300">
                            {{ __('Daftar, unggah berkas, dan cek hasil seleksi langsung dari HP. Tidak perlu antre di sekolah.') }}
                        </p>

                        <div class="flex flex-wrap gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="inline-flex min-h-14 items-center gap-2 rounded-2xl bg-brand-gradient px-7 text-lg font-bold text-accent-foreground shadow-glow hover:brightness-105">
                                    {{ __('Buka dashboard') }}
                                    <flux:icon.arrow-right variant="mini" />
                                </a>
                            @else
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="inline-flex min-h-14 items-center gap-2 rounded-2xl bg-brand-gradient px-7 text-lg font-bold text-accent-foreground shadow-glow hover:brightness-105">
                                        {{ __('Mulai daftar') }}
                                        <flux:icon.arrow-right variant="mini" />
                                    </a>
                                @endif
                                <a href="{{ route('login') }}" class="inline-flex min-h-14 items-center rounded-2xl border border-zinc-300 bg-white px-7 text-lg font-semibold hover:border-accent hover:text-accent dark:border-zinc-600 dark:bg-zinc-800">
                                    {{ __('Cek status pendaftaran') }}
                                </a>
                            @endauth
                        </div>
                    </div>

                    <div class="rounded-card bg-white p-6 shadow-card sm:p-7 dark:bg-zinc-800">
                        <h2 class="text-xl font-bold">{{ __('Jadwal penting') }}</h2>
                        @if ($academicYear)
                            <ol class="mt-4 flex flex-col">
                                @foreach ([
                                    __('Pendaftaran online') => [$academicYear->registration_starts_on, $academicYear->registration_ends_on],
                                    __('Seleksi') => [$academicYear->selection_starts_on, $academicYear->selection_ends_on],
                                    __('Pengumuman hasil') => [$academicYear->announcement_on, null],
                                    __('Daftar ulang') => [$academicYear->re_registration_starts_on, $academicYear->re_registration_ends_on],
                                ] as $label => [$start, $end])
                                    <li class="flex gap-4 border-b border-zinc-100 py-3.5 last:border-0 dark:border-zinc-700">
                                        <span @class([
                                            'flex size-9 shrink-0 items-center justify-center rounded-full text-base font-bold',
                                            'bg-brand-gradient text-accent-foreground' => $loop->first,
                                            'bg-accent/10 text-accent-content' => ! $loop->first,
                                        ])>{{ $loop->iteration }}</span>
                                        <span class="flex flex-col leading-snug">
                                            <strong class="font-semibold">{{ $label }}</strong>
                                            <span class="text-base text-zinc-500 dark:text-zinc-400">
                                                {{ $start->translatedFormat('d M Y') }}@if ($end) &ndash; {{ $end->translatedFormat('d M Y') }}@endif
                                            </span>
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <p class="mt-3 text-zinc-500 dark:text-zinc-400">{{ __('Jadwal SPMB segera diumumkan. Silakan cek kembali halaman ini.') }}</p>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Jalur --}}
            <section id="jalur" class="mx-auto flex max-w-6xl scroll-mt-20 flex-col gap-8 px-4 py-16 sm:px-6 sm:py-20">
                <div class="flex max-w-2xl flex-col gap-2">
                    <h2 class="text-3xl leading-tight font-extrabold tracking-tight">{{ __('Pilih jalur yang sesuai dengan anak Anda') }}</h2>
                    <p class="text-zinc-600 dark:text-zinc-300">{{ __('Ada 4 jalur pendaftaran. Anda cukup memilih satu.') }}</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['Domisili', 'home', 'text-jalur-domisili bg-jalur-domisili/10', __('Rumah Anda berada di sekitar sekolah, sesuai alamat di Kartu Keluarga.')],
                        ['Afirmasi', 'heart', 'text-jalur-afirmasi bg-jalur-afirmasi/10', __('Keluarga pemegang kartu KIP, PKH, atau KKS.')],
                        ['Perpindahan', 'arrows-right-left', 'text-jalur-perpindahan bg-jalur-perpindahan/10', __('Orang tua atau wali pindah tugas kerja, dibuktikan dengan surat penugasan.')],
                        ['Prestasi', 'trophy', 'text-jalur-prestasi bg-jalur-prestasi/10', __('Anak memiliki prestasi akademik atau non-akademik dengan sertifikat.')],
                    ] as [$jalur, $icon, $tone, $description])
                        <div class="flex flex-col gap-3 rounded-card border border-zinc-200 bg-white p-6 transition hover:-translate-y-0.5 hover:shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                            <span class="flex size-13 items-center justify-center rounded-2xl {{ $tone }}">
                                <flux:icon :icon="$icon" class="size-7" />
                            </span>
                            <h3 class="text-xl font-bold">{{ __('Jalur :name', ['name' => $jalur]) }}</h3>
                            <p class="text-base text-zinc-600 dark:text-zinc-300">{{ $description }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Cara daftar --}}
            <section id="cara" class="scroll-mt-20 bg-linear-to-br from-accent/5 via-zinc-50 to-gold-soft/60 dark:from-zinc-900 dark:via-zinc-900 dark:to-zinc-800">
                <div class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-16 sm:px-6 sm:py-20">
                    <h2 class="text-3xl leading-tight font-extrabold tracking-tight">{{ __('Cara mendaftar') }}</h2>
                    <ol class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ([
                            [__('Buat akun'), __('Pakai NISN anak dan nomor HP orang tua yang aktif.')],
                            [__('Isi data anak'), __('Salin dari Kartu Keluarga dan akta kelahiran.')],
                            [__('Foto dokumen'), __('Unggah foto atau PDF, pastikan tulisannya terbaca.')],
                            [__('Kirim & simpan bukti'), __('Cetak bukti pendaftaran untuk daftar ulang.')],
                        ] as [$step, $description])
                            <li class="flex flex-col gap-2 rounded-card bg-white p-6 shadow-card dark:bg-zinc-800">
                                <span class="bg-brand-gradient bg-clip-text text-4xl leading-none font-extrabold text-transparent">{{ $loop->iteration }}</span>
                                <h3 class="mt-1 text-xl font-bold">{{ $step }}</h3>
                                <p class="text-base text-zinc-600 dark:text-zinc-300">{{ $description }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>

            {{-- Dokumen --}}
            <section id="dokumen" class="mx-auto grid max-w-6xl scroll-mt-20 items-start gap-10 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-2">
                <div class="flex flex-col gap-2">
                    <h2 class="text-3xl leading-tight font-extrabold tracking-tight">{{ __('Siapkan dokumen ini sebelum mulai') }}</h2>
                    <p class="text-zinc-600 dark:text-zinc-300">{{ __('Cukup foto yang jelas. Dokumen asli dibawa saat daftar ulang.') }}</p>
                </div>
                <ul class="flex flex-col gap-3">
                    @foreach ([
                        \App\Enums\DocumentType::FamilyCard,
                        \App\Enums\DocumentType::BirthCertificate,
                        \App\Enums\DocumentType::Photo,
                        \App\Enums\DocumentType::Report,
                        \App\Enums\DocumentType::GraduationCertificate,
                    ] as $document)
                        <li class="flex items-start gap-4 rounded-2xl border border-zinc-200 bg-white px-5 py-4 dark:border-zinc-700 dark:bg-zinc-800">
                            <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-accent/10 text-accent-content">
                                <flux:icon.check variant="mini" />
                            </span>
                            <span class="flex flex-col leading-snug">
                                <span class="font-semibold">{{ $document->label() }}</span>
                                @if ($document->hint())
                                    <span class="text-base text-zinc-500 dark:text-zinc-400">{{ $document->hint() }}</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                    <li class="flex items-center gap-4 rounded-2xl border border-dashed border-zinc-300 px-5 py-4 text-zinc-600 dark:border-zinc-600 dark:text-zinc-300">
                        <flux:icon.information-circle class="size-7 shrink-0" />
                        <span>{{ __('Dokumen tambahan sesuai jalur, misalnya kartu bantuan sosial atau sertifikat prestasi.') }}</span>
                    </li>
                </ul>
            </section>

            {{-- Ajakan --}}
            <section class="mx-auto max-w-6xl px-4 pb-16 sm:px-6 sm:pb-20">
                <div class="flex flex-wrap items-center justify-between gap-6 rounded-3xl bg-sidebar bg-sidebar-gradient p-8 text-white sm:p-10">
                    <div class="flex max-w-xl flex-col gap-1.5">
                        <h2 class="text-2xl font-extrabold sm:text-3xl">{{ __('Siap mendaftarkan anak Anda?') }}</h2>
                        <p class="text-sidebar-text">{{ __('Ada kendala saat mendaftar?') }} <a href="{{ route('help') }}" class="font-semibold text-white underline underline-offset-4">{{ __('Lihat panduan & kontak panitia') }}</a></p>
                    </div>
                    <a href="{{ Route::has('register') && auth()->guest() ? route('register') : route('dashboard') }}" class="inline-flex min-h-14 items-center gap-2 rounded-2xl bg-white px-7 text-lg font-bold text-sidebar hover:bg-zinc-100">
                        {{ auth()->guest() ? __('Mulai daftar') : __('Buka dashboard') }}
                        <flux:icon.arrow-right variant="mini" />
                    </a>
                </div>
            </section>
        </main>

        <footer class="border-t border-zinc-200 dark:border-zinc-700">
            <div class="mx-auto flex max-w-6xl flex-wrap justify-between gap-3 px-4 py-6 text-sm text-zinc-500 sm:px-6 dark:text-zinc-400">
                <span>&copy; {{ now()->year }} {{ __('SMP se-Kabupaten :regency', ['regency' => config('spmb.regency')]) }}</span>
                <span>{{ config('spmb.organizer') }}</span>
            </div>
        </footer>

        @fluxScripts
    </body>
</html>
