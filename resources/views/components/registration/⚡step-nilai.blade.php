<?php

use App\Enums\RegistrationStep;
use App\Livewire\Concerns\InteractsWithRegistrationStep;
use Livewire\Component;

new class extends Component {
    use InteractsWithRegistrationStep;

    /** @var array<int, string> Average grade per semester number. */
    public array $averages = [];

    public function mount(): void
    {
        $saved = $this->registration->grades->keyBy('semester');

        foreach (range(1, config('spmb.grade_semesters')) as $semester) {
            $this->averages[$semester] = (string) $saved->get($semester)?->average;
        }
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $attributes = [];
        foreach (array_keys($this->averages) as $semester) {
            $attributes["averages.{$semester}"] = __('nilai semester :semester', ['semester' => $semester]);
        }

        $this->validate([
            'averages' => ['array', 'size:'.config('spmb.grade_semesters')],
            'averages.*' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ], attributes: $attributes);

        foreach ($this->averages as $semester => $average) {
            $this->registration->grades()->updateOrCreate(['semester' => $semester], ['average' => $average]);
        }

        $this->continueAfter(RegistrationStep::Grades);
    }
}; ?>

<form wire:submit="save" class="space-y-6">
    <div>
        <flux:heading size="lg">{{ __('Nilai rapor') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Isi rata-rata nilai rapor tiap semester (kelas 4 semester 1 sampai kelas 6 semester 1). Gunakan titik untuk desimal, misalnya 86.50.') }}</flux:text>
    </div>

    <div class="grid grid-cols-2 gap-5 sm:grid-cols-5">
        @foreach ($averages as $semester => $average)
            <flux:input wire:key="semester-{{ $semester }}" wire:model="averages.{{ $semester }}" type="number" step="0.01" min="0" max="100" inputmode="decimal" :label="__('Semester :semester', ['semester' => $semester])" required />
        @endforeach
    </div>

    <x-registration.step-actions :previous="$this->previousStepUrl(\App\Enums\RegistrationStep::Grades)" />
</form>
