<?php

use App\Enums\GuardianType;
use App\Enums\RegistrationStep;
use App\Livewire\Concerns\InteractsWithRegistrationStep;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component {
    use InteractsWithRegistrationStep;

    /** @var array<string, array<string, string>> Form values keyed by guardian type value. */
    public array $guardians = [];

    public bool $hasGuardian = false;

    private const FIELDS = ['name', 'nik', 'birth_year', 'education', 'occupation', 'income', 'phone'];

    public function mount(): void
    {
        $saved = $this->registration->guardians->keyBy(fn ($guardian) => $guardian->type->value);

        foreach (GuardianType::cases() as $type) {
            foreach (self::FIELDS as $field) {
                $this->guardians[$type->value][$field] = (string) $saved->get($type->value)?->{$field};
            }
        }

        $this->hasGuardian = $saved->has(GuardianType::Guardian->value);
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $rules = [];
        $attributes = [];

        foreach (GuardianType::cases() as $type) {
            $required = $type->isRequired() || $this->hasGuardian;
            $key = "guardians.{$type->value}";

            $rules += [
                "{$key}.name" => [$required ? 'required' : 'nullable', 'string', 'max:255'],
                "{$key}.nik" => ['nullable', 'digits:16'],
                "{$key}.birth_year" => ['nullable', 'integer', 'between:1940,'.now()->year],
                "{$key}.education" => ['nullable', Rule::in(config('spmb.educations'))],
                "{$key}.occupation" => ['nullable', Rule::in(config('spmb.occupations'))],
                "{$key}.income" => ['nullable', Rule::in(config('spmb.incomes'))],
                "{$key}.phone" => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            ];

            $label = mb_strtolower($type->label());
            $attributes += [
                "{$key}.name" => __('nama :type', ['type' => $label]),
                "{$key}.nik" => __('NIK :type', ['type' => $label]),
                "{$key}.birth_year" => __('tahun lahir :type', ['type' => $label]),
                "{$key}.phone" => __('nomor HP :type', ['type' => $label]),
            ];
        }

        $this->validate($rules, attributes: $attributes);

        foreach (GuardianType::cases() as $type) {
            if ($type === GuardianType::Guardian && ! $this->hasGuardian) {
                $this->registration->guardians()->where('type', $type)->delete();

                continue;
            }

            $this->registration->guardians()->updateOrCreate(
                ['type' => $type],
                $this->nullIfBlank($this->guardians[$type->value]),
            );
        }

        $this->continueAfter(RegistrationStep::Guardians);
    }
}; ?>

<form wire:submit="save" class="space-y-6">
    <div>
        <flux:heading size="lg">{{ __('Orang tua / wali') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Nama ayah dan ibu wajib diisi sesuai Kartu Keluarga. Tulis "Almarhum/Almarhumah" di depan nama jika sudah meninggal.') }}</flux:text>
    </div>

    @foreach (\App\Enums\GuardianType::cases() as $type)
        @if ($type === \App\Enums\GuardianType::Guardian)
            <flux:switch wire:model.live="hasGuardian" :label="__('Calon peserta didik tinggal bersama wali')" />
        @endif

        @if ($type->isRequired() || $hasGuardian)
            <fieldset wire:key="guardian-{{ $type->value }}" class="space-y-5 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <legend class="px-1 font-semibold text-zinc-900 dark:text-white">{{ __('Data :type', ['type' => $type->label()]) }}</legend>

                <flux:input wire:model="guardians.{{ $type->value }}.name" :label="__('Nama lengkap')" required />

                <div class="grid gap-5 sm:grid-cols-2">
                    <flux:input wire:model="guardians.{{ $type->value }}.nik" :label="__('NIK')" maxlength="16" inputmode="numeric" class:input="font-mono" />
                    <flux:input wire:model="guardians.{{ $type->value }}.birth_year" type="number" :label="__('Tahun lahir')" placeholder="1985" />
                </div>

                <div class="grid gap-5 sm:grid-cols-3">
                    <flux:select wire:model="guardians.{{ $type->value }}.education" :label="__('Pendidikan')" :placeholder="__('Pilih')">
                        @foreach (config('spmb.educations') as $option)
                            <flux:select.option :value="$option">{{ $option }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="guardians.{{ $type->value }}.occupation" :label="__('Pekerjaan')" :placeholder="__('Pilih')">
                        @foreach (config('spmb.occupations') as $option)
                            <flux:select.option :value="$option">{{ $option }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="guardians.{{ $type->value }}.income" :label="__('Penghasilan per bulan')" :placeholder="__('Pilih')">
                        @foreach (config('spmb.incomes') as $option)
                            <flux:select.option :value="$option">{{ $option }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                <flux:input wire:model="guardians.{{ $type->value }}.phone" type="tel" :label="__('Nomor HP')" placeholder="08xxxxxxxxxx" />
            </fieldset>
        @endif
    @endforeach

    <x-registration.step-actions :previous="$this->previousStepUrl(\App\Enums\RegistrationStep::Guardians)" />
</form>
