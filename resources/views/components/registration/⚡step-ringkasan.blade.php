<?php

use App\Livewire\Concerns\InteractsWithRegistrationStep;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    use InteractsWithRegistrationStep;

    public bool $confirmed = false;

    /**
     * @return array<string, list<string>>
     */
    #[Computed]
    public function missing(): array
    {
        return $this->registration->missingItems();
    }

    public function submit(): void
    {
        $this->authorizeEdit();

        $this->validate(['confirmed' => ['accepted']], [
            'confirmed.accepted' => __('Centang pernyataan bahwa data yang diisi benar.'),
        ]);

        if ($this->missing !== []) {
            $this->addError('confirmed', __('Masih ada data yang belum lengkap.'));

            return;
        }

        $this->registration->submit();

        Flux::toast(variant: 'success', text: __('Formulir terkirim. Nomor pendaftaran Anda :number.', ['number' => $this->registration->registration_number]));

        $this->redirectRoute('pendaftar.beranda', navigate: true);
    }
}; ?>

<form wire:submit="submit" class="space-y-6">
    <div>
        <flux:heading size="lg">{{ __('Ringkasan') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Periksa kembali data Anda. Setelah dikirim, formulir terkunci dan tidak bisa diubah kecuali panitia meminta perbaikan.') }}</flux:text>
    </div>

    @php($applicant = $registration->applicant)

    <dl class="grid gap-x-6 gap-y-3 rounded-xl border border-zinc-200 p-4 text-sm sm:grid-cols-2 dark:border-zinc-700">
        @foreach ([
            __('Jalur') => $registration->admissionPath?->type->label(),
            __('Nama') => $applicant?->name,
            'NISN' => $applicant?->nisn,
            __('Tempat, tanggal lahir') => trim(($applicant?->birth_place ?? '').', '.($applicant?->birth_date?->translatedFormat('d F Y') ?? ''), ', '),
            __('Sekolah asal') => $registration->originSchool?->name,
            __('Alamat') => $applicant?->address ? $applicant->address.', '.$applicant->village : null,
            __('Rata-rata rapor') => $registration->averageGrade() !== null ? number_format($registration->averageGrade(), 2, ',', '.') : null,
            __('Berkas diunggah') => $registration->documents()->count().' '.__('file'),
        ] as $label => $value)
            <div>
                <dt class="text-zinc-500">{{ $label }}</dt>
                <dd class="font-medium text-zinc-900 dark:text-white">{{ filled($value) ? $value : '–' }}</dd>
            </div>
        @endforeach
    </dl>

    @if ($registration->choices->isNotEmpty())
        <div class="rounded-xl border border-zinc-200 p-4 text-sm dark:border-zinc-700">
            <div class="text-zinc-500">{{ __('Sekolah tujuan') }}</div>
            <ol class="mt-2 space-y-1">
                @foreach ($registration->choices as $choice)
                    <li wire:key="summary-choice-{{ $choice->id }}" class="flex flex-wrap justify-between gap-2">
                        <span class="font-medium text-zinc-900 dark:text-white">{{ $choice->priority }}. {{ $choice->school->name }}</span>
                        <span class="text-zinc-500">{{ $choice->distanceLabel() }} @if ($choice->in_zone) · {{ __('dalam zona') }} @endif</span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    @if ($this->missing !== [])
        <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('Belum bisa dikirim, lengkapi dulu:')">
            <flux:callout.text>
                <ul class="mt-1 space-y-1">
                    @foreach ($this->missing as $stepValue => $messages)
                        @foreach ($messages as $message)
                            <li wire:key="missing-{{ $stepValue }}-{{ $loop->index }}">
                                <a href="{{ route('pendaftar.formulir', ['langkah' => $stepValue]) }}" wire:navigate class="underline">{{ \App\Enums\RegistrationStep::from($stepValue)->label() }}</a>: {{ $message }}
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            </flux:callout.text>
        </flux:callout>
    @endif

    <flux:checkbox wire:model="confirmed" :label="__('Saya menyatakan data yang saya isi benar dan dapat dipertanggungjawabkan. Data palsu dapat membatalkan penerimaan.')" />
    <flux:error name="confirmed" />

    <x-registration.step-actions :previous="$this->previousStepUrl(\App\Enums\RegistrationStep::Summary)" :label="__('Kirim formulir')" />
</form>
