<?php

use App\Enums\RegistrationStatus;
use App\Models\Registration;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::public'), Title('Cek Hasil Pendaftaran')] class extends Component {
    #[Url(as: 'nomor')]
    public string $registrationNumber = '';

    public string $birth_date = '';

    #[Locked]
    public ?int $foundId = null;

    /**
     * Look up a registration by its number and the applicant's birth date,
     * so a number alone (for example from a QR code) reveals nothing.
     */
    public function check(): void
    {
        $this->foundId = null;

        $this->validate([
            'registrationNumber' => ['required', 'string', 'max:20'],
            'birth_date' => ['required', 'date'],
        ], attributes: ['registrationNumber' => __('nomor pendaftaran'), 'birth_date' => __('tanggal lahir')]);

        $key = 'result-check:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('registrationNumber', __('Terlalu banyak percobaan. Coba lagi dalam :seconds detik.', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        RateLimiter::hit($key, 60);

        $registration = Registration::query()
            ->where('registration_number', trim($this->registrationNumber))
            ->whereHas('applicant', fn ($query) => $query->whereDate('birth_date', $this->birth_date))
            ->first();

        if ($registration === null) {
            $this->addError('registrationNumber', __('Data tidak ditemukan. Periksa nomor pendaftaran dan tanggal lahir.'));

            return;
        }

        $this->foundId = $registration->id;
    }

    public function registration(): ?Registration
    {
        return $this->foundId === null
            ? null
            : Registration::with('applicant', 'academicYear', 'admissionPath', 'acceptedSchool', 'choices.school')->find($this->foundId);
    }
}; ?>

<div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('Cek hasil pendaftaran') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Masukkan nomor pendaftaran (ada di bukti pendaftaran) dan tanggal lahir calon peserta didik.') }}</flux:text>
    </div>

    <form wire:submit="check" class="space-y-5 rounded-card border border-zinc-200/70 bg-white p-6 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
        <flux:input wire:model="registrationNumber" :label="__('Nomor pendaftaran')" placeholder="2027-01-0001" class:input="font-mono" required />
        <flux:input wire:model="birth_date" type="date" :label="__('Tanggal lahir')" required />
        <flux:button type="submit" variant="primary" class="w-full">{{ __('Cek') }}</flux:button>
    </form>

    @php($registration = $this->registration())

    @if ($registration)
        <div class="rounded-card border border-zinc-200/70 bg-white p-6 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ $registration->applicant?->name }}</flux:heading>
            <flux:text class="font-mono">{{ $registration->registration_number }} · {{ __('Jalur :path', ['path' => $registration->admissionPath?->type->label()]) }}</flux:text>

            @if ($registration->hasPublishedResult())
                @if ($registration->isAccepted())
                    <flux:callout class="mt-4" variant="success" icon="check-badge" :heading="__('DITERIMA di :school', ['school' => $registration->acceptedSchool->name])">
                        <flux:callout.text>
                            {{ __('Lakukan daftar ulang di sekolah tersebut pada :start sampai :end.', [
                                'start' => $registration->academicYear->re_registration_starts_on->translatedFormat('d F Y'),
                                'end' => $registration->academicYear->re_registration_ends_on->translatedFormat('d F Y'),
                            ]) }}
                        </flux:callout.text>
                    </flux:callout>
                @else
                    <flux:callout class="mt-4" variant="warning" icon="information-circle" :heading="__('Belum diterima di sekolah pilihan')">
                        <flux:callout.text>{{ __('Hubungi posko SPMB atau Dinas Pendidikan untuk informasi sekolah yang masih memiliki kursi.') }}</flux:callout.text>
                    </flux:callout>
                @endif
            @else
                <div class="mt-4 flex items-center gap-2">
                    <flux:text>{{ __('Status:') }}</flux:text>
                    <flux:badge rounded :color="$registration->status->color()">{{ $registration->status->label() }}</flux:badge>
                </div>
                @if ($registration->status === RegistrationStatus::NeedsRevision)
                    <flux:text class="mt-2">{{ __('Panitia meminta perbaikan. Masuk ke akun Anda untuk melihat catatannya.') }}</flux:text>
                @endif
                <flux:text class="mt-2">{{ __('Hasil seleksi diumumkan :date.', ['date' => $registration->academicYear->announcement_on->translatedFormat('d F Y')]) }}</flux:text>
            @endif
        </div>
    @endif
</div>
