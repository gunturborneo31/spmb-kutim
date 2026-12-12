<?php

use App\Enums\Gender;
use App\Enums\PathType;
use App\Enums\RegistrationStep;
use App\Enums\Religion;
use App\Livewire\Concerns\InteractsWithRegistrationStep;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component {
    use InteractsWithRegistrationStep;

    public string $name = '';

    public string $gender = '';

    public string $birth_place = '';

    public string $birth_date = '';

    public string $religion = '';

    public bool $has_kip = false;

    public string $kip_number = '';

    public bool $has_pkh_kps = false;

    public string $pkh_kps_number = '';

    public function mount(): void
    {
        $applicant = $this->registration->applicant;

        $this->name = (string) $applicant?->name;
        $this->gender = (string) $applicant?->gender?->value;
        $this->birth_place = (string) $applicant?->birth_place;
        $this->birth_date = (string) $applicant?->birth_date?->toDateString();
        $this->religion = (string) $applicant?->religion?->value;
        $this->has_kip = (bool) $applicant?->has_kip;
        $this->kip_number = (string) $applicant?->kip_number;
        $this->has_pkh_kps = (bool) $applicant?->has_pkh_kps;
        $this->pkh_kps_number = (string) $applicant?->pkh_kps_number;
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $isAffirmation = $this->registration->pathType() === PathType::Affirmation;

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'],
            'religion' => ['required', Rule::enum(Religion::class)],
            'has_kip' => ['boolean'],
            'kip_number' => ['nullable', 'required_if:has_kip,true', 'string', 'max:30'],
            'has_pkh_kps' => ['boolean', Rule::when($isAffirmation && ! $this->has_kip, ['accepted'])],
            'pkh_kps_number' => ['nullable', 'required_if:has_pkh_kps,true', 'string', 'max:30'],
        ], [
            'has_pkh_kps.accepted' => __('Jalur Afirmasi wajib memiliki KIP atau PKH/KPS.'),
            'kip_number.required_if' => __('Nomor KIP wajib diisi.'),
            'pkh_kps_number.required_if' => __('Nomor PKH/KPS wajib diisi.'),
        ], [
            'name' => __('nama lengkap'),
            'gender' => __('jenis kelamin'),
            'birth_place' => __('tempat lahir'),
            'birth_date' => __('tanggal lahir'),
            'religion' => __('agama'),
        ]);

        $this->registration->applicant()->update($this->nullIfBlank([
            ...$validated,
            'kip_number' => $this->has_kip ? $validated['kip_number'] : null,
            'pkh_kps_number' => $this->has_pkh_kps ? $validated['pkh_kps_number'] : null,
        ]));

        $this->continueAfter(RegistrationStep::Personal);
    }
}; ?>

<form wire:submit="save" class="space-y-6">
    <div>
        <flux:heading size="lg">{{ __('Data pribadi') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Isi sesuai akta kelahiran.') }}</flux:text>
    </div>

    <flux:input wire:model="name" :label="__('Nama lengkap')" required />

    <flux:radio.group wire:model="gender" :label="__('Jenis kelamin')" variant="segmented">
        @foreach (\App\Enums\Gender::cases() as $genderOption)
            <flux:radio :value="$genderOption->value" :label="$genderOption->label()" />
        @endforeach
    </flux:radio.group>

    <div class="grid gap-5 sm:grid-cols-2">
        <flux:input wire:model="birth_place" :label="__('Tempat lahir')" required />
        <flux:input wire:model="birth_date" type="date" :label="__('Tanggal lahir')" required />
    </div>

    <flux:select wire:model="religion" :label="__('Agama')" :placeholder="__('Pilih agama')" required>
        @foreach (\App\Enums\Religion::cases() as $religionOption)
            <flux:select.option :value="$religionOption->value">{{ $religionOption->label() }}</flux:select.option>
        @endforeach
    </flux:select>

    <flux:separator :text="__('Bantuan sosial')" />

    <div class="grid gap-5 sm:grid-cols-2">
        <div class="space-y-3">
            <flux:switch wire:model.live="has_kip" :label="__('Memiliki KIP (Kartu Indonesia Pintar)')" />
            @if ($has_kip)
                <flux:input wire:model="kip_number" :label="__('Nomor KIP')" class:input="font-mono" />
            @endif
        </div>
        <div class="space-y-3">
            <flux:switch wire:model.live="has_pkh_kps" :label="__('Penerima PKH / KPS')" />
            @if ($has_pkh_kps)
                <flux:input wire:model="pkh_kps_number" :label="__('Nomor PKH / KPS')" class:input="font-mono" />
            @endif
        </div>
    </div>
    <flux:error name="has_pkh_kps" />

    <x-registration.step-actions :previous="$this->previousStepUrl(\App\Enums\RegistrationStep::Personal)" />
</form>
