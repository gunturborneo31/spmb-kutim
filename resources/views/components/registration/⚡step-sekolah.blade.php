<?php

use App\Enums\RegistrationStep;
use App\Livewire\Concerns\InteractsWithRegistrationStep;
use App\Models\District;
use App\Models\School;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    use InteractsWithRegistrationStep;

    /** @var list<int> Chosen school ids, first choice first. */
    public array $schoolIds = [];

    public string $search = '';

    public string $districtFilter = '';

    public function mount(): void
    {
        $this->schoolIds = $this->registration->choices()->pluck('school_id')->all();
        $this->districtFilter = (string) $this->registration->applicant?->district;
    }

    public function maxChoices(): int
    {
        return max(1, (int) config('spmb.max_school_choices'));
    }

    /**
     * @return Collection<int, District>
     */
    #[Computed]
    public function districts(): Collection
    {
        return District::query()->orderBy('name')->get();
    }

    /**
     * Active schools matching the filters, nearest first when the home location is known.
     *
     * @return SupportCollection<int, array{school: School, distance: int|null}>
     */
    #[Computed]
    public function availableSchools(): SupportCollection
    {
        return School::query()
            ->active()
            ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('npsn', 'like', "{$this->search}%")))
            ->when($this->districtFilter !== '', fn ($query) => $query->where('district', $this->districtFilter))
            ->get()
            ->map(fn (School $school): array => ['school' => $school, 'distance' => $this->distanceTo($school)])
            ->sortBy([
                fn (array $a, array $b): int => ($a['distance'] ?? PHP_INT_MAX) <=> ($b['distance'] ?? PHP_INT_MAX),
                fn (array $a, array $b): int => $a['school']->name <=> $b['school']->name,
            ])
            ->take(30)
            ->values();
    }

    /**
     * @return SupportCollection<int, array{school: School, distance: int|null}>
     */
    #[Computed]
    public function chosenSchools(): SupportCollection
    {
        $schools = School::query()->whereIn('id', $this->schoolIds)->get()->keyBy('id');

        return collect($this->schoolIds)
            ->filter(fn (int $id): bool => $schools->has($id))
            ->map(fn (int $id): array => ['school' => $schools[$id], 'distance' => $this->distanceTo($schools[$id])])
            ->values();
    }

    public function choose(int $schoolId): void
    {
        if (in_array($schoolId, $this->schoolIds, true) || count($this->schoolIds) >= $this->maxChoices()) {
            return;
        }

        $this->schoolIds[] = $schoolId;
        unset($this->chosenSchools);
    }

    public function remove(int $schoolId): void
    {
        $this->schoolIds = array_values(array_filter($this->schoolIds, fn (int $id): bool => $id !== $schoolId));
        unset($this->chosenSchools);
    }

    public function moveUp(int $index): void
    {
        if ($index < 1 || ! isset($this->schoolIds[$index])) {
            return;
        }

        [$this->schoolIds[$index - 1], $this->schoolIds[$index]] = [$this->schoolIds[$index], $this->schoolIds[$index - 1]];
        unset($this->chosenSchools);
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $validated = $this->validate([
            'schoolIds' => ['required', 'array', 'min:1', 'max:'.$this->maxChoices()],
            'schoolIds.*' => ['integer', 'distinct', Rule::exists('schools', 'id')->where('is_active', true)],
        ], [
            'schoolIds.required' => __('Pilih minimal satu sekolah tujuan.'),
            'schoolIds.min' => __('Pilih minimal satu sekolah tujuan.'),
        ], ['schoolIds' => __('sekolah tujuan')]);

        $this->registration->syncChoices($validated['schoolIds']);

        $this->continueAfter(RegistrationStep::Schools);
    }

    private function distanceTo(School $school): ?int
    {
        $registration = $this->registration;

        if ($registration->latitude === null || $registration->longitude === null || ! $school->hasLocation()) {
            return null;
        }

        return (int) round(Geo::distanceInMeters((float) $registration->latitude, (float) $registration->longitude, (float) $school->latitude, (float) $school->longitude));
    }
}; ?>

<form wire:submit="save" class="space-y-6">
    <div>
        <flux:heading size="lg">{{ __('Pilih sekolah tujuan') }}</flux:heading>
        <flux:text class="mt-1">
            {{ __('Pilih sampai :max SMP, urut dari yang paling diinginkan. Jika tidak lolos di pilihan 1, Anda diikutkan seleksi di pilihan berikutnya. Anda hanya diterima di satu sekolah.', ['max' => $this->maxChoices()]) }}
        </flux:text>
    </div>

    <div class="rounded-xl border-2 border-accent/40 p-4">
        <flux:heading>{{ __('Pilihan Anda') }}</flux:heading>

        @forelse ($this->chosenSchools as $index => $item)
            <div wire:key="chosen-{{ $item['school']->id }}" class="mt-3 flex items-center gap-3 rounded-lg bg-accent/5 p-3">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-accent text-sm font-bold text-accent-foreground">{{ $index + 1 }}</span>
                <div class="min-w-0 flex-1">
                    <div class="truncate font-semibold text-zinc-900 dark:text-white">{{ $item['school']->name }}</div>
                    <div class="text-xs text-zinc-500">
                        {{ $item['school']->district }}
                        @if ($item['distance'] !== null)
                            · {{ number_format($item['distance'] / 1000, 2, ',', '.') }} km
                        @endif
                    </div>
                </div>
                @if ($index > 0)
                    <flux:button size="sm" variant="ghost" icon="arrow-up" wire:click="moveUp({{ $index }})" :aria-label="__('Naikkan')" />
                @endif
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="remove({{ $item['school']->id }})" :aria-label="__('Hapus')" />
            </div>
        @empty
            <flux:text class="mt-2">{{ __('Belum ada sekolah yang dipilih.') }}</flux:text>
        @endforelse

        <flux:error name="schoolIds" class="mt-2" />
        <flux:error name="schoolIds.*" class="mt-2" />
    </div>

    <div class="space-y-3">
        <div class="flex flex-col gap-3 sm:flex-row">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Cari nama sekolah atau NPSN')" class="sm:flex-1" />
            <flux:select wire:model.live="districtFilter" class="sm:max-w-56">
                <flux:select.option value="">{{ __('Semua kecamatan') }}</flux:select.option>
                @foreach ($this->districts as $districtOption)
                    <flux:select.option :value="$districtOption->name">{{ $districtOption->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        @if ($registration->latitude === null)
            <flux:text class="text-sm">{{ __('Isi titik lokasi rumah di langkah Alamat & kontak agar sekolah terdekat tampil paling atas.') }}</flux:text>
        @endif

        <div class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @forelse ($this->availableSchools as $item)
                @php($isChosen = in_array($item['school']->id, $schoolIds, true))
                <div wire:key="available-{{ $item['school']->id }}" class="flex items-center gap-3 p-3">
                    <div class="min-w-0 flex-1">
                        <div class="truncate font-medium text-zinc-900 dark:text-white">{{ $item['school']->name }}</div>
                        <div class="text-xs text-zinc-500">
                            {{ $item['school']->status->label() }} · {{ $item['school']->district }}
                            @if ($item['distance'] !== null)
                                · {{ number_format($item['distance'] / 1000, 2, ',', '.') }} km
                            @endif
                        </div>
                    </div>
                    @if ($isChosen)
                        <flux:badge size="sm" color="green" rounded>{{ __('Dipilih') }}</flux:badge>
                    @else
                        <flux:button size="sm" icon="plus" wire:click="choose({{ $item['school']->id }})" :disabled="count($schoolIds) >= $this->maxChoices()">{{ __('Pilih') }}</flux:button>
                    @endif
                </div>
            @empty
                <flux:text class="p-4">{{ __('Tidak ada sekolah yang cocok.') }}</flux:text>
            @endforelse
        </div>
    </div>

    <x-registration.step-actions :previous="$this->previousStepUrl(\App\Enums\RegistrationStep::Schools)" />
</form>
