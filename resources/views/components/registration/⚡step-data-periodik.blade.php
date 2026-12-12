<?php

use App\Enums\RegistrationStep;
use App\Livewire\Concerns\InteractsWithRegistrationStep;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component {
    use InteractsWithRegistrationStep;

    public string $height_cm = '';

    public string $weight_kg = '';

    public string $head_circumference_cm = '';

    public string $siblings_count = '';

    public string $travel_time_minutes = '';

    public string $transportation = '';

    public function mount(): void
    {
        foreach (['height_cm', 'weight_kg', 'head_circumference_cm', 'siblings_count', 'travel_time_minutes', 'transportation'] as $field) {
            $this->{$field} = (string) $this->registration->applicant?->{$field};
        }
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $validated = $this->validate([
            'height_cm' => ['required', 'integer', 'between:80,220'],
            'weight_kg' => ['required', 'integer', 'between:15,150'],
            'head_circumference_cm' => ['nullable', 'integer', 'between:30,80'],
            'siblings_count' => ['nullable', 'integer', 'between:0,20'],
            'travel_time_minutes' => ['nullable', 'integer', 'between:0,300'],
            'transportation' => ['nullable', Rule::in(config('spmb.transportations'))],
        ], attributes: [
            'height_cm' => __('tinggi badan'),
            'weight_kg' => __('berat badan'),
            'head_circumference_cm' => __('lingkar kepala'),
            'siblings_count' => __('jumlah saudara kandung'),
            'travel_time_minutes' => __('waktu tempuh'),
            'transportation' => __('transportasi'),
        ]);

        $this->registration->applicant()->update($this->nullIfBlank($validated));

        $this->continueAfter(RegistrationStep::Periodic);
    }
}; ?>

<form wire:submit="save" class="space-y-6">
    <div>
        <flux:heading size="lg">{{ __('Data periodik') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Data untuk Dapodik sekolah.') }}</flux:text>
    </div>

    <div class="grid grid-cols-2 gap-5 sm:grid-cols-3">
        <flux:input wire:model="height_cm" type="number" :label="__('Tinggi badan (cm)')" required />
        <flux:input wire:model="weight_kg" type="number" :label="__('Berat badan (kg)')" required />
        <flux:input wire:model="head_circumference_cm" type="number" :label="__('Lingkar kepala (cm)')" />
    </div>

    <div class="grid gap-5 sm:grid-cols-3">
        <flux:input wire:model="siblings_count" type="number" :label="__('Jumlah saudara kandung')" />
        <flux:input wire:model="travel_time_minutes" type="number" :label="__('Waktu tempuh ke sekolah (menit)')" />
        <flux:select wire:model="transportation" :label="__('Transportasi')" :placeholder="__('Pilih')">
            @foreach (config('spmb.transportations') as $option)
                <flux:select.option :value="$option">{{ $option }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <x-registration.step-actions :previous="$this->previousStepUrl(\App\Enums\RegistrationStep::Periodic)" />
</form>
