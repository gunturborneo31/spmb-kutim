<?php

use App\Models\AcademicYear;
use App\Models\AdmissionPath;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Bobot Penilaian')] class extends Component {
    #[Url(as: 'tahun')]
    public ?int $academicYearId = null;

    /** @var array<int, array<string, int|string>> Weights per path id, keyed by weight column. */
    public array $weights = [];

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

    public function totalFor(int $pathId): int
    {
        return array_sum(array_map('intval', $this->weights[$pathId] ?? []));
    }

    public function save(): void
    {
        $this->authorize('referensi.ubah');

        $academicYear = $this->academicYear;
        abort_if($academicYear === null, 404);

        $this->validate([
            'weights' => ['array'],
            'weights.*.*' => ['required', 'integer', 'min:0', 'max:100'],
        ], attributes: ['weights.*.*' => __('bobot')]);

        $hasInvalidTotal = false;

        foreach ($academicYear->paths as $path) {
            if ($this->totalFor($path->id) !== 100) {
                $this->addError("weights.{$path->id}", __('Total bobot jalur :name harus 100% (sekarang :total%).', [
                    'name' => $path->type->label(),
                    'total' => $this->totalFor($path->id),
                ]));
                $hasInvalidTotal = true;
            }
        }

        if ($hasInvalidTotal) {
            return;
        }

        foreach ($academicYear->paths as $path) {
            $path->update(array_map('intval', array_intersect_key(
                $this->weights[$path->id],
                AdmissionPath::WEIGHTS,
            )));
        }

        Flux::toast(variant: 'success', text: __('Bobot penilaian disimpan.'));

        unset($this->academicYear);
    }

    protected function fillForm(): void
    {
        $this->weights = [];

        foreach ($this->academicYear?->paths ?? [] as $path) {
            foreach (array_keys(AdmissionPath::WEIGHTS) as $field) {
                $this->weights[$path->id][$field] = $path->{$field};
            }
        }
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Bobot Penilaian') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Nilai akhir = jumlah (skor komponen × bobot). Total bobot tiap jalur harus 100%.') }}</flux:text>
        </div>

        <flux:select wire:model.live="academicYearId" class="sm:max-w-48" :aria-label="__('Tahun pelajaran')">
            @foreach ($this->academicYears as $yearOption)
                <flux:select.option :value="$yearOption->id">{{ $yearOption->name }}{{ $yearOption->is_active ? ' ('.__('aktif').')' : '' }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    @if ($this->academicYear)
        <form wire:submit="save" class="flex flex-col gap-4">
            @foreach ($this->academicYear->paths as $path)
                @php($total = $this->totalFor($path->id))
                <div wire:key="weights-{{ $path->id }}" class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="size-2.5 rounded-full {{ $path->type->colorClass() }}"></span>
                            <flux:heading>{{ __('Jalur :name', ['name' => $path->type->label()]) }}</flux:heading>
                            @unless ($path->is_active)
                                <flux:badge size="sm" rounded color="zinc">{{ __('Tidak aktif') }}</flux:badge>
                            @endunless
                        </div>
                        <div class="text-sm">
                            {{ __('Total') }}: <span class="font-semibold {{ $total === 100 ? 'text-success' : 'text-danger' }}">{{ $total }}%</span>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-5">
                        @foreach (\App\Models\AdmissionPath::WEIGHTS as $field => $label)
                            <flux:input
                                wire:model.live.debounce.300ms="weights.{{ $path->id }}.{{ $field }}"
                                type="number" min="0" max="100"
                                :label="__($label).' (%)'"
                            />
                        @endforeach
                    </div>

                    <flux:error name="weights.{{ $path->id }}" />

                    @php($terms = collect(\App\Models\AdmissionPath::WEIGHTS)->filter(fn ($label, $field) => (int) ($weights[$path->id][$field] ?? 0) > 0)->map(fn ($label, $field) => ((int) $weights[$path->id][$field]).'% × '.mb_strtolower($label)))
                    <flux:text class="mt-3 font-mono text-xs">
                        {{ __('Nilai akhir') }} = {{ $terms->isEmpty() ? '–' : $terms->implode(' + ') }}
                    </flux:text>
                </div>
            @endforeach

            @can('referensi.ubah')
                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary" icon="check">{{ __('Simpan') }}</flux:button>
                </div>
            @endcan
        </form>
    @else
        <flux:callout icon="information-circle" :heading="__('Belum ada tahun pelajaran. Tambahkan dulu di menu Tahun Pelajaran.')" />
    @endif
</div>
