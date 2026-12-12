<?php

use App\Actions\ImportVillages;
use App\Models\District;
use App\Models\Village;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Wilayah')] class extends Component {
    use WithFileUploads;

    #[Url(as: 'kecamatan')]
    public string $districtId = '';

    public string $villageName = '';

    /** @var UploadedFile|null */
    public $importFile = null;

    /** @var array<int, string> Skipped rows from the last import, keyed by line number. */
    public array $skippedRows = [];

    /**
     * @return Collection<int, District>
     */
    #[Computed]
    public function districts(): Collection
    {
        return District::query()->withCount('villages')->orderBy('name')->get();
    }

    #[Computed]
    public function selectedDistrict(): ?District
    {
        return $this->districtId === '' ? null : District::with('villages.schools')->find((int) $this->districtId);
    }

    public function selectDistrict(int $districtId): void
    {
        $this->districtId = (string) $districtId;
        $this->reset('villageName');
        $this->resetValidation();
    }

    public function addVillage(): void
    {
        $this->authorize('referensi.tambah');

        $district = $this->selectedDistrict;
        abort_if($district === null, 404);

        $validated = $this->validate([
            'villageName' => ['required', 'string', 'max:100', Rule::unique('villages', 'name')->where('district_id', $district->id)],
        ], attributes: ['villageName' => __('nama desa/kelurahan')]);

        $district->villages()->create(['name' => $validated['villageName']]);

        $this->reset('villageName');
        unset($this->selectedDistrict, $this->districts);

        Flux::toast(variant: 'success', text: __('Desa/kelurahan ditambahkan.'));
    }

    public function deleteVillage(int $villageId): void
    {
        $this->authorize('referensi.hapus');

        Village::findOrFail($villageId)->delete();

        unset($this->selectedDistrict, $this->districts);

        Flux::toast(variant: 'success', text: __('Desa/kelurahan dihapus.'));
    }

    public function openImport(): void
    {
        $this->authorize('referensi.tambah');

        $this->reset('importFile', 'skippedRows');
        $this->resetValidation();

        Flux::modal('village-import')->show();
    }

    public function import(ImportVillages $importVillages): void
    {
        $this->authorize('referensi.tambah');

        $this->validate([
            'importFile' => ['required', 'file', 'extensions:csv,txt', 'mimes:csv,txt', 'max:2048'],
        ], attributes: ['importFile' => __('file CSV')]);

        $result = $importVillages->handle($this->importFile->getRealPath());

        activity('referensi')
            ->event('imported')
            ->withProperties(['imported' => $result['imported'], 'skipped' => count($result['skipped'])])
            ->log('Impor desa/kelurahan');

        $this->skippedRows = $result['skipped'];
        $this->reset('importFile');

        Flux::toast(
            variant: $result['skipped'] === [] ? 'success' : 'warning',
            text: __(':imported desa diimpor, :skipped baris dilewati.', [
                'imported' => $result['imported'],
                'skipped' => count($result['skipped']),
            ]),
        );

        if ($result['skipped'] === []) {
            Flux::modal('village-import')->close();
        }

        unset($this->districts, $this->selectedDistrict);
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Wilayah') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Kecamatan dan desa/kelurahan. Pendaftar memilih desanya sesuai KK, lalu sekolah memetakan desa ke zonanya.') }}</flux:text>
        </div>

        @can('referensi.tambah')
            <flux:button icon="arrow-up-tray" wire:click="openImport">{{ __('Impor CSV') }}</flux:button>
        @endcan
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Kecamatan') }}</flux:heading>
            <ul class="mt-3 flex flex-col">
                @foreach ($this->districts as $district)
                    <li wire:key="district-{{ $district->id }}">
                        <button type="button" wire:click="selectDistrict({{ $district->id }})" @class([
                            'flex w-full items-center justify-between rounded-lg px-3 py-2 text-start text-sm',
                            'bg-accent/10 font-semibold text-accent-content' => $districtId === (string) $district->id,
                            'hover:bg-zinc-50 dark:hover:bg-zinc-700' => $districtId !== (string) $district->id,
                        ])>
                            <span>{{ $district->name }}</span>
                            <span class="text-xs text-zinc-500">{{ __(':count desa', ['count' => $district->villages_count]) }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 lg:col-span-2 dark:border-zinc-700 dark:bg-zinc-800">
            @if ($this->selectedDistrict === null)
                <flux:text>{{ __('Pilih kecamatan untuk melihat dan menambah desa/kelurahan.') }}</flux:text>
            @else
                <flux:heading size="lg">{{ __('Kecamatan :name', ['name' => $this->selectedDistrict->name]) }}</flux:heading>

                @can('referensi.tambah')
                    <form wire:submit="addVillage" class="mt-4 flex items-start gap-2">
                        <flux:input wire:model="villageName" :placeholder="__('Nama desa/kelurahan')" class="flex-1" />
                        <flux:button type="submit" variant="primary" icon="plus">{{ __('Tambah') }}</flux:button>
                    </form>
                    <flux:error name="villageName" />
                @endcan

                <flux:table class="mt-4">
                    <flux:table.columns>
                        <flux:table.column>{{ __('Desa/kelurahan') }}</flux:table.column>
                        <flux:table.column>{{ __('Masuk zona sekolah') }}</flux:table.column>
                        <flux:table.column align="end"></flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($this->selectedDistrict->villages as $village)
                            <flux:table.row :key="$village->id">
                                <flux:table.cell class="font-medium">{{ $village->name }}</flux:table.cell>
                                <flux:table.cell class="text-sm">{{ $village->schools->pluck('name')->implode(', ') ?: '-' }}</flux:table.cell>
                                <flux:table.cell align="end">
                                    @can('referensi.hapus')
                                        <flux:button variant="ghost" size="sm" icon="trash" wire:click="deleteVillage({{ $village->id }})" wire:confirm="{{ __('Hapus :name?', ['name' => $village->name]) }}" :aria-label="__('Hapus')" />
                                    @endcan
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="3" class="py-8 text-center">
                                    <flux:text>{{ __('Belum ada desa/kelurahan.') }}</flux:text>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            @endif
        </div>
    </div>

    <flux:modal name="village-import" class="w-full max-w-lg">
        <form wire:submit="import" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Impor desa/kelurahan') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Simpan file Excel sebagai CSV dengan kolom: kecamatan, desa. Kecamatan yang belum ada akan dibuat.') }}</flux:text>
            </div>

            <flux:input type="file" wire:model="importFile" :label="__('File CSV')" accept=".csv,text/csv" />

            @if ($skippedRows !== [])
                <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('Baris yang dilewati')">
                    <flux:callout.text>
                        <ul class="mt-1 max-h-40 list-disc overflow-y-auto ps-5">
                            @foreach ($skippedRows as $line => $reason)
                                <li wire:key="skipped-{{ $line }}">{{ __('Baris :line: :reason', ['line' => $line, 'reason' => $reason]) }}</li>
                            @endforeach
                        </ul>
                    </flux:callout.text>
                </flux:callout>
            @endif

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Tutup') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Impor') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
