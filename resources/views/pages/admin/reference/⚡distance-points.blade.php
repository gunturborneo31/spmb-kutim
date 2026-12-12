<?php

use App\Models\DistancePoint;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Poin Jarak')] class extends Component {
    public ?int $editingId = null;

    public string $min_meters = '';

    public string $max_meters = '';

    public string $points = '';

    /**
     * @return Collection<int, DistancePoint>
     */
    #[Computed]
    public function distancePoints(): Collection
    {
        return DistancePoint::query()->orderBy('min_meters')->get();
    }

    public function create(): void
    {
        $this->authorize('referensi.tambah');

        $this->resetForm();
        $this->min_meters = (string) (($this->distancePoints->max('max_meters') ?? -1) + 1);

        Flux::modal('distance-point-form')->show();
    }

    public function edit(int $distancePointId): void
    {
        $this->authorize('referensi.ubah');

        $distancePoint = DistancePoint::findOrFail($distancePointId);

        $this->resetForm();
        $this->editingId = $distancePoint->id;
        $this->min_meters = (string) $distancePoint->min_meters;
        $this->max_meters = (string) $distancePoint->max_meters;
        $this->points = (string) $distancePoint->points;

        Flux::modal('distance-point-form')->show();
    }

    public function save(): void
    {
        $this->authorize($this->editingId === null ? 'referensi.tambah' : 'referensi.ubah');

        $validated = $this->validate([
            'min_meters' => ['required', 'integer', 'min:0'],
            'max_meters' => ['required', 'integer', 'gte:min_meters'],
            'points' => ['required', 'integer', 'min:0', 'max:1000'],
        ], attributes: [
            'min_meters' => __('jarak minimal'),
            'max_meters' => __('jarak maksimal'),
            'points' => __('poin'),
        ]);

        if (DistancePoint::overlaps((int) $validated['min_meters'], (int) $validated['max_meters'], $this->editingId)) {
            $this->addError('min_meters', __('Rentang jarak ini bertumpuk dengan rentang yang sudah ada.'));

            return;
        }

        $distancePoint = $this->editingId === null ? new DistancePoint : DistancePoint::findOrFail($this->editingId);
        $distancePoint->fill($validated)->save();

        Flux::modal('distance-point-form')->close();
        Flux::toast(variant: 'success', text: __('Poin jarak disimpan.'));

        $this->resetForm();
        unset($this->distancePoints);
    }

    public function delete(int $distancePointId): void
    {
        $this->authorize('referensi.hapus');

        DistancePoint::findOrFail($distancePointId)->delete();

        Flux::toast(variant: 'success', text: __('Poin jarak dihapus.'));

        unset($this->distancePoints);
    }

    protected function resetForm(): void
    {
        $this->reset('editingId', 'min_meters', 'max_meters', 'points');
        $this->resetValidation();
    }
}; ?>

<div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Poin Jarak') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Jarak rumah ke sekolah dihitung dari titik peta pendaftar, lalu dicocokkan ke rentang di bawah.') }}</flux:text>
        </div>

        @can('referensi.tambah')
            <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Tambah rentang') }}</flux:button>
        @endcan
    </div>

    <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Jarak') }}</flux:table.column>
                <flux:table.column>{{ __('Poin') }}</flux:table.column>
                <flux:table.column align="end"></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->distancePoints as $distancePoint)
                    <flux:table.row :key="$distancePoint->id">
                        <flux:table.cell class="font-medium text-zinc-900 dark:text-white">
                            {{ number_format($distancePoint->min_meters, 0, ',', '.') }} – {{ number_format($distancePoint->max_meters, 0, ',', '.') }} m
                        </flux:table.cell>
                        <flux:table.cell>{{ $distancePoint->points }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-1">
                                @can('referensi.ubah')
                                    <flux:button variant="ghost" size="sm" icon="pencil-square" wire:click="edit({{ $distancePoint->id }})" :aria-label="__('Ubah')" />
                                @endcan
                                @can('referensi.hapus')
                                    <flux:button variant="ghost" size="sm" icon="trash" wire:click="delete({{ $distancePoint->id }})" wire:confirm="{{ __('Hapus rentang jarak ini?') }}" :aria-label="__('Hapus')" />
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="3" class="py-10 text-center">
                            <flux:text>{{ __('Belum ada rentang jarak.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="distance-point-form" class="w-full max-w-md">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId === null ? __('Tambah rentang jarak') : __('Ubah rentang jarak') }}</flux:heading>

            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="min_meters" type="number" min="0" :label="__('Dari').' (m)'" required />
                <flux:input wire:model="max_meters" type="number" min="0" :label="__('Sampai').' (m)'" required />
            </div>

            <flux:input wire:model="points" type="number" min="0" :label="__('Poin')" required />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Batal') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Simpan') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
