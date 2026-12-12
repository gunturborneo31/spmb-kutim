<?php

use App\Enums\RegistrationStep;
use App\Livewire\Concerns\InteractsWithRegistrationStep;
use App\Models\OriginSchool;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    use InteractsWithRegistrationStep;

    public string $schoolSearch = '';

    public ?int $origin_school_id = null;

    public string $nik = '';

    public string $family_card_number = '';

    public function mount(): void
    {
        $this->origin_school_id = $this->registration->origin_school_id;
        $this->nik = (string) $this->registration->applicant?->nik;
        $this->family_card_number = (string) $this->registration->applicant?->family_card_number;
    }

    /**
     * @return Collection<int, OriginSchool>
     */
    #[Computed]
    public function schoolResults(): Collection
    {
        if (mb_strlen($this->schoolSearch) < 3) {
            return collect();
        }

        return OriginSchool::query()
            ->where('npsn', 'like', "{$this->schoolSearch}%")
            ->orWhere('name', 'like', "%{$this->schoolSearch}%")
            ->orderBy('name')
            ->limit(8)
            ->get();
    }

    #[Computed]
    public function selectedSchool(): ?OriginSchool
    {
        return $this->origin_school_id === null ? null : OriginSchool::find($this->origin_school_id);
    }

    public function selectSchool(int $originSchoolId): void
    {
        $this->origin_school_id = OriginSchool::findOrFail($originSchoolId)->id;
        $this->schoolSearch = '';
        unset($this->selectedSchool);
    }

    public function clearSchool(): void
    {
        $this->origin_school_id = null;
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $validated = $this->validate([
            'origin_school_id' => ['required', Rule::exists(OriginSchool::class, 'id')],
            'nik' => ['required', 'digits:16'],
            'family_card_number' => ['required', 'digits:16'],
        ], [
            'origin_school_id.required' => __('Pilih sekolah asal dari hasil pencarian.'),
        ], [
            'nik' => 'NIK',
            'family_card_number' => __('nomor Kartu Keluarga'),
        ]);

        $this->registration->update(['origin_school_id' => $validated['origin_school_id']]);
        $this->registration->applicant()->update([
            'nik' => $validated['nik'],
            'family_card_number' => $validated['family_card_number'],
        ]);

        $this->continueAfter(RegistrationStep::Registration);
    }
}; ?>

<form wire:submit="save" class="space-y-6">
    <div>
        <flux:heading size="lg">{{ __('Data registrasi') }}</flux:heading>
        <flux:text class="mt-1">{{ __('NISN diambil dari akun Anda. Jika salah, hubungi panitia.') }}</flux:text>
    </div>

    <flux:input :label="__('NISN')" :value="$registration->applicant?->nisn" readonly class:input="font-mono" />

    <div>
        <flux:label>{{ __('Sekolah asal (SD/MI)') }}</flux:label>

        @if ($this->selectedSchool)
            <div class="mt-2 flex items-center justify-between gap-3 rounded-lg border border-accent bg-accent/5 p-3">
                <div>
                    <div class="font-medium text-zinc-900 dark:text-white">{{ $this->selectedSchool->name }}</div>
                    <div class="font-mono text-xs text-zinc-500">NPSN {{ $this->selectedSchool->npsn }} · {{ $this->selectedSchool->district }}</div>
                </div>
                <flux:button size="sm" variant="ghost" wire:click="clearSchool">{{ __('Ganti') }}</flux:button>
            </div>
        @else
            <flux:input wire:model.live.debounce.300ms="schoolSearch" icon="magnifying-glass" :placeholder="__('Ketik NPSN atau nama sekolah (min. 3 huruf)')" class="mt-2" />

            @if ($this->schoolResults->isNotEmpty())
                <ul class="mt-2 divide-y divide-zinc-100 overflow-hidden rounded-lg border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                    @foreach ($this->schoolResults as $school)
                        <li wire:key="school-result-{{ $school->id }}">
                            <button type="button" wire:click="selectSchool({{ $school->id }})" class="flex min-h-11 w-full flex-col items-start px-3 py-2 text-start hover:bg-zinc-50 dark:hover:bg-zinc-700">
                                <span class="font-medium text-zinc-900 dark:text-white">{{ $school->name }}</span>
                                <span class="font-mono text-xs text-zinc-500">NPSN {{ $school->npsn }} · {{ $school->district }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @elseif (mb_strlen($schoolSearch) >= 3)
                <flux:text class="mt-2 text-sm">{{ __('Sekolah tidak ditemukan. Hubungi panitia agar sekolah Anda ditambahkan.') }}</flux:text>
            @endif
        @endif

        <flux:error name="origin_school_id" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <flux:input wire:model="nik" :label="__('NIK calon peserta didik')" maxlength="16" inputmode="numeric" class:input="font-mono" :description="__('16 digit, lihat di Kartu Keluarga.')" required />
        <flux:input wire:model="family_card_number" :label="__('Nomor Kartu Keluarga')" maxlength="16" inputmode="numeric" class:input="font-mono" required />
    </div>

    <x-registration.step-actions :previous="$this->previousStepUrl(\App\Enums\RegistrationStep::Registration)" />
</form>
