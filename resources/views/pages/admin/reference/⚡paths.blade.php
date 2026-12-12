<?php

use App\Models\AcademicYear;
use App\Models\AdmissionPath;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Jalur & Kuota')] class extends Component {
    #[Url(as: 'tahun')]
    public ?int $academicYearId = null;

    /** @var array<int, int|string> Percentage per path id. */
    public array $percentages = [];

    /** @var array<int, bool> Active flag per path id. */
    public array $actives = [];

    public function mount(): void
    {
        $this->academicYearId ??= AcademicYear::active()?->id ?? AcademicYear::query()->latest('id')->value('id');

        $this->fillForm();
    }

    public function updatedAcademicYearId(): void
    {
        unset($this->academicYear);
        $this->resetValidation();
        $this->fillForm();
    }

    /**
     * @return Collection<int, AcademicYear>
     */
    #[Computed]
    public function academicYears(): Collection
    {
        return AcademicYear::query()->orderByDesc('name')->get(['id', 'name', 'is_active']);
    }

    #[Computed]
    public function academicYear(): ?AcademicYear
    {
        return $this->academicYearId === null ? null : AcademicYear::with('paths')->find($this->academicYearId);
    }

    /**
     * Sum of percentages over active paths, using the unsaved form values.
     */
    #[Computed]
    public function activeTotal(): int
    {
        $total = 0;

        foreach ($this->percentages as $pathId => $percentage) {
            if ($this->actives[$pathId] ?? false) {
                $total += (int) $percentage;
            }
        }

        return $total;
    }

    /**
     * Seats per path type value, previewed from the unsaved form values.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function quotaPreview(): array
    {
        $academicYear = $this->academicYear;

        if ($academicYear === null) {
            return [];
        }

        $academicYear->paths->each(function (AdmissionPath $path): void {
            $path->percentage = (int) ($this->percentages[$path->id] ?? 0);
            $path->is_active = (bool) ($this->actives[$path->id] ?? false);
        });

        return $academicYear->quotas();
    }

    public function save(): void
    {
        $this->authorize('referensi.ubah');

        $academicYear = $this->academicYear;
        abort_if($academicYear === null, 404);

        $this->validate([
            'percentages' => ['array'],
            'percentages.*' => ['required', 'integer', 'min:0', 'max:100'],
        ], attributes: ['percentages.*' => __('persentase')]);

        if ($this->activeTotal !== 100) {
            $this->addError('percentages', __('Total persentase jalur aktif harus 100% (sekarang :total%).', ['total' => $this->activeTotal]));

            return;
        }

        foreach ($academicYear->paths as $path) {
            $path->refresh()->update([
                'percentage' => (int) $this->percentages[$path->id],
                'is_active' => (bool) ($this->actives[$path->id] ?? false),
            ]);
        }

        Flux::toast(variant: 'success', text: __('Jalur dan kuota disimpan.'));

        unset($this->academicYear);
    }

    protected function fillForm(): void
    {
        $this->percentages = [];
        $this->actives = [];

        foreach ($this->academicYear?->paths ?? [] as $path) {
            $this->percentages[$path->id] = $path->percentage;
            $this->actives[$path->id] = $path->is_active;
        }
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Jalur & Kuota') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Kuota tiap jalur dihitung otomatis dari persentase × kuota total. Sisa pembulatan masuk ke jalur Domisili.') }}</flux:text>
        </div>

        <flux:select wire:model.live="academicYearId" class="sm:max-w-48" :aria-label="__('Tahun pelajaran')">
            @foreach ($this->academicYears as $yearOption)
                <flux:select.option :value="$yearOption->id">{{ $yearOption->name }}{{ $yearOption->is_active ? ' ('.__('aktif').')' : '' }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    @if ($this->academicYear)
        <form wire:submit="save" class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                @foreach ($this->academicYear->paths as $path)
                    <div wire:key="path-{{ $path->id }}" class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="size-2.5 rounded-full {{ $path->type->colorClass() }}"></span>
                                <flux:heading>{{ __('Jalur :name', ['name' => $path->type->label()]) }}</flux:heading>
                            </div>
                            <flux:switch wire:model.live="actives.{{ $path->id }}" :aria-label="__('Aktifkan jalur :name', ['name' => $path->type->label()])" />
                        </div>

                        <flux:input
                            wire:model.live.debounce.300ms="percentages.{{ $path->id }}"
                            type="number" min="0" max="100"
                            :label="__('Persentase').' (%)'"
                            :disabled="! ($actives[$path->id] ?? false)"
                        />

                        <div>
                            <flux:text class="text-xs">{{ __('Kuota') }}</flux:text>
                            <div class="text-2xl font-semibold text-zinc-900 dark:text-white">
                                {{ $this->quotaPreview[$path->type->value] ?? 0 }} <span class="text-sm font-normal text-zinc-500">{{ __('kursi') }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="text-sm">
                        {{ __('Total jalur aktif') }}:
                        <span class="font-semibold {{ $this->activeTotal === 100 ? 'text-success' : 'text-danger' }}">{{ $this->activeTotal }}%</span>
                        · {{ __('Contoh untuk daya tampung bawaan') }}: <span class="font-semibold">{{ $this->academicYear->total_quota }} {{ __('kursi') }}</span>
                    </div>
                    <flux:error name="percentages" />
                </div>

                @can('referensi.ubah')
                    <flux:button type="submit" variant="primary" icon="check">{{ __('Simpan') }}</flux:button>
                @endcan
            </div>
        </form>
    @else
        <flux:callout icon="information-circle" :heading="__('Belum ada tahun pelajaran. Tambahkan dulu di menu Tahun Pelajaran.')" />
    @endif
</div>
