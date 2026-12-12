<?php

use App\Enums\RegistrationStatus;
use App\Models\AcademicYear;
use App\Models\Registration;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Beranda Pendaftar')] class extends Component {
    #[Computed]
    public function academicYear(): ?AcademicYear
    {
        return AcademicYear::active();
    }

    #[Computed]
    public function registration(): ?Registration
    {
        return auth()->user()->currentRegistration()?->load('admissionPath', 'academicYear', 'choices.school', 'acceptedSchool');
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-col gap-6 text-[17px]">
    <div>
        <flux:text class="text-base">{{ __('Selamat datang,') }}</flux:text>
        <flux:heading size="xl" level="1" class="text-2xl! font-extrabold! sm:text-3xl!">{{ auth()->user()->name }}</flux:heading>
        <flux:text class="mt-1 text-base">{{ __('SPMB SMP se-Kabupaten :regency :year', ['regency' => config('spmb.regency'), 'year' => $this->academicYear?->name]) }}</flux:text>
    </div>

    @php($registration = $this->registration)
    @php($academicYear = $this->academicYear)

    @if ($academicYear === null)
        <div class="rounded-card border border-zinc-200 bg-white p-6 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Jadwal SPMB belum diumumkan') }}</flux:heading>
            <flux:text class="mt-1 text-base">{{ __('Silakan cek kembali halaman ini secara berkala.') }}</flux:text>
        </div>
    @elseif ($registration === null || $registration->status === RegistrationStatus::Draft)
        <div class="relative overflow-hidden rounded-card bg-brand-gradient p-6 text-accent-foreground shadow-glow sm:p-8">
            <div class="flex flex-col gap-4">
                <span class="text-sm font-semibold opacity-80">{{ $registration ? __('Formulir belum dikirim') : __('Mulai pendaftaran') }}</span>
                <p class="text-2xl leading-snug font-extrabold">
                    {{ $registration ? __('Lanjutkan mengisi formulir, data Anda sudah tersimpan.') : __('Isi formulir pendaftaran untuk anak Anda.') }}
                </p>
                <p class="opacity-90">
                    {{ __('Pendaftaran dibuka :start sampai :end.', [
                        'start' => $academicYear->registration_starts_on->translatedFormat('d F Y'),
                        'end' => $academicYear->registration_ends_on->translatedFormat('d F Y'),
                    ]) }}
                </p>

                @if ($academicYear->isRegistrationOpen())
                    <a href="{{ route('pendaftar.formulir') }}" wire:navigate class="inline-flex min-h-13 items-center justify-center gap-2 self-stretch rounded-2xl bg-white px-6 text-lg font-bold text-sidebar hover:bg-zinc-100 sm:self-start dark:bg-zinc-900 dark:text-white dark:hover:bg-zinc-800">
                        {{ $registration ? __('Lanjutkan formulir') : __('Isi formulir') }}
                        <flux:icon.arrow-right variant="mini" />
                    </a>
                @else
                    <span class="self-start rounded-full bg-white/20 px-4 py-1.5 text-sm font-semibold">{{ $academicYear->stageOn()->label() }}</span>
                @endif
            </div>
        </div>
    @else
        <div class="overflow-hidden rounded-card bg-white shadow-card dark:bg-zinc-800">
            <div class="flex flex-col items-center gap-3 bg-linear-to-b from-accent/10 to-transparent px-6 pt-8 pb-6 text-center">
                <span @class([
                    'flex size-16 items-center justify-center rounded-full',
                    'bg-success/15 text-success' => $registration->status !== RegistrationStatus::NeedsRevision,
                    'bg-warning/15 text-warning' => $registration->status === RegistrationStatus::NeedsRevision,
                ])>
                    @if ($registration->status === RegistrationStatus::NeedsRevision)
                        <flux:icon.exclamation-triangle class="size-8" />
                    @else
                        <flux:icon.check-badge class="size-8" />
                    @endif
                </span>
                <flux:badge :color="$registration->status->color()" rounded size="lg">{{ $registration->status->label() }}</flux:badge>
                <flux:text class="text-base">
                    {{ __('Jalur :path · dikirim :date', [
                        'path' => $registration->admissionPath?->type->label(),
                        'date' => $registration->submitted_at?->translatedFormat('d F Y H:i'),
                    ]) }}
                </flux:text>
                <div class="mt-1 w-full rounded-2xl border border-dashed border-zinc-300 px-4 py-3 dark:border-zinc-600">
                    <flux:text class="text-sm">{{ __('Nomor pendaftaran') }}</flux:text>
                    <div class="font-mono text-2xl font-semibold tracking-wider text-accent-content">{{ $registration->registration_number }}</div>
                </div>
            </div>

            <div class="flex flex-col gap-5 px-6 pb-6">
                @if ($registration->status === RegistrationStatus::NeedsRevision)
                    <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('Panitia meminta perbaikan data')">
                        @if ($registration->revision_note)
                            <flux:callout.text>{{ $registration->revision_note }}</flux:callout.text>
                        @endif
                        <x-slot name="actions">
                            @if ($registration->isEditable())
                                <flux:button size="sm" :href="route('pendaftar.formulir')" wire:navigate>{{ __('Perbaiki formulir') }}</flux:button>
                            @endif
                        </x-slot>
                    </flux:callout>
                @elseif ($registration->status === RegistrationStatus::Submitted)
                    <flux:text class="text-base">{{ __('Formulir Anda sedang menunggu verifikasi panitia. Status akan berubah di halaman ini.') }}</flux:text>
                @elseif ($registration->hasPublishedResult())
                    @if ($registration->isAccepted())
                        <flux:callout variant="success" icon="check-badge" :heading="__('Selamat! Diterima di :school', ['school' => $registration->acceptedSchool->name])">
                            <flux:callout.text>
                                @if ($registration->re_registered_at)
                                    {{ __('Daftar ulang sudah tercatat :date.', ['date' => $registration->re_registered_at->translatedFormat('d F Y')]) }}
                                @else
                                    {{ __('Lakukan daftar ulang di sekolah pada :start sampai :end. Bawa bukti pendaftaran dan berkas asli.', [
                                        'start' => $academicYear->re_registration_starts_on->translatedFormat('d F Y'),
                                        'end' => $academicYear->re_registration_ends_on->translatedFormat('d F Y'),
                                    ]) }}
                                @endif
                            </flux:callout.text>
                        </flux:callout>
                    @else
                        <flux:callout variant="warning" icon="information-circle" :heading="__('Belum diterima di sekolah pilihan')">
                            <flux:callout.text>{{ __('Hubungi posko SPMB atau Dinas Pendidikan untuk informasi sekolah yang masih memiliki kursi.') }}</flux:callout.text>
                        </flux:callout>
                    @endif
                @elseif ($registration->status === RegistrationStatus::Verified)
                    <flux:text class="text-base">{{ __('Data Anda sudah diverifikasi. Hasil seleksi diumumkan :date.', ['date' => $academicYear->announcement_on->translatedFormat('d F Y')]) }}</flux:text>
                @endif

                @if ($registration->choices->isNotEmpty())
                    <div class="rounded-2xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <flux:text class="text-sm">{{ __('Sekolah pilihan') }}</flux:text>
                        <ol class="mt-2 space-y-1">
                            @foreach ($registration->choices as $choice)
                                <li wire:key="home-choice-{{ $choice->id }}" class="flex justify-between gap-2">
                                    <span class="font-medium text-zinc-900 dark:text-white">{{ $choice->priority }}. {{ $choice->school->name }}</span>
                                    <span class="text-sm text-zinc-500">{{ $choice->distanceLabel() }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif

                <flux:button variant="primary" icon="printer" :href="route('pendaftar.bukti')" target="_blank" class="min-h-12 w-full sm:w-auto sm:self-start">{{ __('Cetak bukti pendaftaran') }}</flux:button>
            </div>
        </div>
    @endif

    @if ($academicYear)
        <div class="rounded-card border border-zinc-200/70 bg-white p-6 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Jadwal') }}</flux:heading>
            <ol class="mt-5 flex flex-col">
                @foreach (\App\Models\AcademicYear::SCHEDULE as $field => $label)
                    @php($isPast = $academicYear->{$field}->isPast() && ! $academicYear->{$field}->isToday())
                    <li wire:key="schedule-{{ $field }}" class="flex gap-4">
                        <span class="flex flex-col items-center">
                            <span @class([
                                'mt-1.5 size-3.5 shrink-0 rounded-full',
                                'bg-accent' => $isPast,
                                'border-[3px] border-accent bg-white dark:bg-zinc-800' => ! $isPast,
                            ])></span>
                            @unless ($loop->last)
                                <span class="w-0.5 flex-1 bg-zinc-200 dark:bg-zinc-700"></span>
                            @endunless
                        </span>
                        <span class="flex flex-1 flex-wrap items-baseline justify-between gap-x-4 pb-4">
                            <span @class(['text-zinc-500 dark:text-zinc-400' => $isPast, 'font-medium text-zinc-900 dark:text-white' => ! $isPast])>{{ __($label) }}</span>
                            <span class="text-base font-semibold text-zinc-700 dark:text-zinc-200">{{ $academicYear->{$field}->translatedFormat('d F Y') }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
</div>
