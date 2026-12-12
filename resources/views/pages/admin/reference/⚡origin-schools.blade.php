<?php

use App\Actions\ImportOriginSchools;
use App\Enums\SchoolStatus;
use App\Models\OriginSchool;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Asal Sekolah')] class extends Component {
    use WithFileUploads, WithPagination;

    #[Url(as: 'cari')]
    public string $search = '';

    public ?int $editingId = null;

    public string $npsn = '';

    public string $name = '';

    public string $status = '';

    public string $district = '';

    public string $address = '';

    /** @var UploadedFile|null */
    public $importFile = null;

    /** @var array<int, string> Skipped rows from the last import, keyed by line number. */
    public array $skippedRows = [];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, OriginSchool>
     */
    #[Computed]
    public function originSchools(): LengthAwarePaginator
    {
        return OriginSchool::query()
            ->when($this->search !== '', function ($query): void {
                $query->where(fn ($query) => $query
                    ->where('npsn', 'like', "{$this->search}%")
                    ->orWhere('name', 'like', "%{$this->search}%")
                    ->orWhere('district', 'like', "%{$this->search}%"));
            })
            ->orderBy('name')
            ->paginate(20);
    }

    public function create(): void
    {
        $this->authorize('referensi.tambah');

        $this->resetForm();

        Flux::modal('origin-school-form')->show();
    }

    public function edit(int $originSchoolId): void
    {
        $this->authorize('referensi.ubah');

        $originSchool = OriginSchool::findOrFail($originSchoolId);

        $this->resetForm();
        $this->editingId = $originSchool->id;
        $this->npsn = $originSchool->npsn;
        $this->name = $originSchool->name;
        $this->status = $originSchool->status->value;
        $this->district = (string) $originSchool->district;
        $this->address = (string) $originSchool->address;

        Flux::modal('origin-school-form')->show();
    }

    public function save(): void
    {
        $this->authorize($this->editingId === null ? 'referensi.tambah' : 'referensi.ubah');

        $validated = $this->validate([
            'npsn' => ['required', 'digits:8', Rule::unique(OriginSchool::class)->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(SchoolStatus::class)],
            'district' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
        ], attributes: [
            'npsn' => 'NPSN',
            'name' => __('nama sekolah'),
            'district' => __('kecamatan'),
            'address' => __('alamat'),
        ]);

        $originSchool = $this->editingId === null ? new OriginSchool : OriginSchool::findOrFail($this->editingId);
        $originSchool->fill([
            ...$validated,
            'district' => $validated['district'] ?: null,
            'address' => $validated['address'] ?: null,
        ])->save();

        Flux::modal('origin-school-form')->close();
        Flux::toast(variant: 'success', text: __('Asal sekolah disimpan.'));

        $this->resetForm();
        unset($this->originSchools);
    }

    public function delete(int $originSchoolId): void
    {
        $this->authorize('referensi.hapus');

        OriginSchool::findOrFail($originSchoolId)->delete();

        Flux::toast(variant: 'success', text: __('Asal sekolah dihapus.'));

        unset($this->originSchools);
    }

    public function openImport(): void
    {
        $this->authorize('referensi.tambah');

        $this->reset('importFile', 'skippedRows');
        $this->resetValidation();

        Flux::modal('origin-school-import')->show();
    }

    public function import(ImportOriginSchools $importOriginSchools): void
    {
        $this->authorize('referensi.tambah');

        $this->validate([
            'importFile' => ['required', 'file', 'extensions:csv,txt', 'mimes:csv,txt', 'max:2048'],
        ], attributes: ['importFile' => __('file CSV')]);

        $result = $importOriginSchools->handle($this->importFile->getRealPath());

        activity('referensi')
            ->event('imported')
            ->withProperties(['imported' => $result['imported'], 'skipped' => count($result['skipped'])])
            ->log('Impor asal sekolah');

        $this->skippedRows = $result['skipped'];
        $this->reset('importFile');

        Flux::toast(
            variant: $result['skipped'] === [] ? 'success' : 'warning',
            text: __(':imported sekolah diimpor, :skipped baris dilewati.', [
                'imported' => $result['imported'],
                'skipped' => count($result['skipped']),
            ]),
        );

        if ($result['skipped'] === []) {
            Flux::modal('origin-school-import')->close();
        }

        unset($this->originSchools);
    }

    protected function resetForm(): void
    {
        $this->reset('editingId', 'npsn', 'name', 'status', 'district', 'address');
        $this->resetValidation();
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Asal Sekolah') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Daftar SD/MI asal pendaftar. Pendaftar memilih sekolah dari daftar ini lewat pencarian NPSN.') }}</flux:text>
        </div>

        @can('referensi.tambah')
            <div class="flex gap-2">
                <flux:button icon="arrow-up-tray" wire:click="openImport">{{ __('Impor CSV') }}</flux:button>
                <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Tambah sekolah') }}</flux:button>
            </div>
        @endcan
    </div>

    <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Cari NPSN, nama, atau kecamatan')" class="mb-4 sm:max-w-sm" />

        <flux:table :paginate="$this->originSchools">
            <flux:table.columns>
                <flux:table.column>{{ __('NPSN') }}</flux:table.column>
                <flux:table.column>{{ __('Nama sekolah') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('Kecamatan') }}</flux:table.column>
                <flux:table.column align="end"></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->originSchools as $originSchool)
                    <flux:table.row :key="$originSchool->id">
                        <flux:table.cell class="font-mono">{{ $originSchool->npsn }}</flux:table.cell>
                        <flux:table.cell class="font-medium text-zinc-900 dark:text-white">{{ $originSchool->name }}</flux:table.cell>
                        <flux:table.cell>{{ $originSchool->status->label() }}</flux:table.cell>
                        <flux:table.cell class="max-md:hidden">{{ $originSchool->district }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-1">
                                @can('referensi.ubah')
                                    <flux:button variant="ghost" size="sm" icon="pencil-square" wire:click="edit({{ $originSchool->id }})" :aria-label="__('Ubah')" />
                                @endcan
                                @can('referensi.hapus')
                                    <flux:button variant="ghost" size="sm" icon="trash" wire:click="delete({{ $originSchool->id }})" wire:confirm="{{ __('Hapus :name?', ['name' => $originSchool->name]) }}" :aria-label="__('Hapus')" />
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="py-10 text-center">
                            <flux:text>{{ __('Belum ada data asal sekolah.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="origin-school-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId === null ? __('Tambah asal sekolah') : __('Ubah asal sekolah') }}</flux:heading>

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="npsn" :label="__('NPSN')" maxlength="8" inputmode="numeric" class:input="font-mono" required />
                <flux:select wire:model="status" :label="__('Status')" :placeholder="__('Pilih status')" required>
                    @foreach (\App\Enums\SchoolStatus::cases() as $statusOption)
                        <flux:select.option :value="$statusOption->value">{{ $statusOption->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:input wire:model="name" :label="__('Nama sekolah')" required />
            <flux:input wire:model="district" :label="__('Kecamatan')" />
            <flux:input wire:model="address" :label="__('Alamat')" />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Batal') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Simpan') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="origin-school-import" class="w-full max-w-lg">
        <form wire:submit="import" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Impor asal sekolah') }}</flux:heading>
                <flux:text class="mt-2">
                    {{ __('Simpan file Excel sebagai CSV dengan kolom: npsn, nama, status (negeri/swasta), kecamatan, alamat. Sekolah dengan NPSN yang sudah ada akan diperbarui.') }}
                </flux:text>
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
