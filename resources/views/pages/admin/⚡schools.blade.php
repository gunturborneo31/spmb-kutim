<?php

use App\Actions\ImportSchools;
use App\Enums\SchoolStatus;
use App\Models\AcademicYear;
use App\Models\District;
use App\Models\School;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Sekolah & Zonasi')] class extends Component {
    use WithFileUploads, WithPagination;

    #[Url(as: 'cari')]
    public string $search = '';

    #[Url(as: 'kecamatan')]
    public string $districtFilter = '';

    public string $npsn = '';

    public string $name = '';

    public string $status = '';

    public string $district = '';

    public string $capacity = '';

    /** @var UploadedFile|null */
    public $importFile = null;

    /** @var array<int, string> Skipped rows from the last import, keyed by line number. */
    public array $skippedRows = [];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDistrictFilter(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, School>
     */
    #[Computed]
    public function schools(): LengthAwarePaginator
    {
        $academicYear = $this->academicYear;

        return School::query()
            ->withCount(['zoneVillages', 'staff'])
            ->when($academicYear, fn ($query) => $query->withCount(['choices as first_choice_count' => fn ($choices) => $choices
                ->where('priority', 1)
                ->whereHas('registration', fn ($registration) => $registration->where('academic_year_id', $academicYear->id)->whereNotNull('submitted_at'))]))
            ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('npsn', 'like', "{$this->search}%")
                ->orWhere('name', 'like', "%{$this->search}%")))
            ->when($this->districtFilter !== '', fn ($query) => $query->where('district', $this->districtFilter))
            ->orderBy('district')
            ->orderBy('name')
            ->paginate(20);
    }

    #[Computed]
    public function academicYear(): ?AcademicYear
    {
        return AcademicYear::active();
    }

    /**
     * @return Collection<int, District>
     */
    #[Computed]
    public function districts(): Collection
    {
        return District::query()->orderBy('name')->get();
    }

    public function create(): void
    {
        $this->authorize('sekolah.tambah');

        $this->reset('npsn', 'name', 'status', 'district', 'capacity');
        $this->resetValidation();

        Flux::modal('school-form')->show();
    }

    public function save(): void
    {
        $this->authorize('sekolah.tambah');

        $validated = $this->validate([
            'npsn' => ['required', 'digits:8', Rule::unique(School::class)],
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(SchoolStatus::class)],
            'district' => ['required', Rule::exists('districts', 'name')],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
        ], attributes: [
            'npsn' => 'NPSN',
            'name' => __('nama sekolah'),
            'district' => __('kecamatan'),
            'capacity' => __('daya tampung'),
        ]);

        $school = School::create([
            ...$validated,
            'capacity' => $validated['capacity'] ?: null,
            'regency' => config('spmb.regency'),
        ]);

        Flux::modal('school-form')->close();
        Flux::toast(variant: 'success', text: __('Sekolah ditambahkan. Lengkapi lokasi dan zonasinya.'));

        $this->redirectRoute('admin.settings.school', ['school' => $school], navigate: true);
    }

    public function toggleActive(int $schoolId): void
    {
        $this->authorize('sekolah.ubah');

        $school = School::findOrFail($schoolId);
        $school->update(['is_active' => ! $school->is_active]);

        Flux::toast(variant: 'success', text: $school->is_active ? __('Sekolah ikut SPMB.') : __('Sekolah tidak ikut SPMB.'));

        unset($this->schools);
    }

    public function openImport(): void
    {
        $this->authorize('sekolah.tambah');

        $this->reset('importFile', 'skippedRows');
        $this->resetValidation();

        Flux::modal('school-import')->show();
    }

    public function import(ImportSchools $importSchools): void
    {
        $this->authorize('sekolah.tambah');

        $this->validate([
            'importFile' => ['required', 'file', 'extensions:csv,txt', 'mimes:csv,txt', 'max:2048'],
        ], attributes: ['importFile' => __('file CSV')]);

        $result = $importSchools->handle($this->importFile->getRealPath());

        activity('sekolah')
            ->event('imported')
            ->withProperties(['imported' => $result['imported'], 'skipped' => count($result['skipped'])])
            ->log('Impor sekolah tujuan');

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
            Flux::modal('school-import')->close();
        }

        unset($this->schools);
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Sekolah & Zonasi') }}</flux:heading>
            <flux:text class="mt-1">{{ __('SMP tujuan se-Kabupaten :regency yang ikut SPMB, dengan daya tampung dan zonasinya.', ['regency' => config('spmb.regency')]) }}</flux:text>
        </div>

        @can('sekolah.tambah')
            <div class="flex gap-2">
                <flux:button icon="arrow-up-tray" wire:click="openImport">{{ __('Impor CSV') }}</flux:button>
                <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Tambah sekolah') }}</flux:button>
            </div>
        @endcan
    </div>

    <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Cari NPSN atau nama')" class="sm:max-w-sm" />
            <flux:select wire:model.live="districtFilter" class="sm:max-w-56">
                <flux:select.option value="">{{ __('Semua kecamatan') }}</flux:select.option>
                @foreach ($this->districts as $districtOption)
                    <flux:select.option :value="$districtOption->name">{{ $districtOption->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <flux:table :paginate="$this->schools">
            <flux:table.columns>
                <flux:table.column>{{ __('Sekolah') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('Kecamatan') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Daya tampung') }}</flux:table.column>
                <flux:table.column align="end" class="max-md:hidden">{{ __('Pilihan 1') }}</flux:table.column>
                <flux:table.column class="max-lg:hidden">{{ __('Kelengkapan') }}</flux:table.column>
                <flux:table.column align="end"></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->schools as $school)
                    <flux:table.row :key="$school->id">
                        <flux:table.cell>
                            <div class="font-medium text-zinc-900 dark:text-white">{{ $school->name }}</div>
                            <div class="font-mono text-xs text-zinc-500">{{ $school->npsn }} · {{ $school->status->label() }}</div>
                        </flux:table.cell>
                        <flux:table.cell class="max-md:hidden">{{ $school->district }}</flux:table.cell>
                        <flux:table.cell align="end">
                            {{ $this->academicYear ? $school->capacityFor($this->academicYear) : ($school->capacity ?? '-') }}
                            @if ($school->capacity === null)
                                <span class="text-xs text-zinc-500">({{ __('bawaan') }})</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end" class="max-md:hidden">{{ $school->first_choice_count ?? 0 }}</flux:table.cell>
                        <flux:table.cell class="max-lg:hidden">
                            <div class="flex flex-wrap gap-1">
                                <flux:badge size="sm" rounded :color="$school->hasLocation() ? 'green' : 'amber'">{{ $school->hasLocation() ? __('Titik lokasi') : __('Belum ada titik') }}</flux:badge>
                                <flux:badge size="sm" rounded :color="$school->zone_villages_count > 0 || $school->zone_radius_meters ? 'green' : 'amber'">{{ __(':count desa zona', ['count' => $school->zone_villages_count]) }}</flux:badge>
                                <flux:badge size="sm" rounded :color="$school->staff_count > 0 ? 'green' : 'zinc'">{{ __(':count panitia', ['count' => $school->staff_count]) }}</flux:badge>
                                @unless ($school->is_active)
                                    <flux:badge size="sm" rounded color="red">{{ __('Tidak ikut') }}</flux:badge>
                                @endunless
                            </div>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-1">
                                <flux:button variant="ghost" size="sm" icon="pencil-square" :href="route('admin.settings.school', ['school' => $school])" wire:navigate :aria-label="__('Ubah')" />
                                @can('sekolah.ubah')
                                    <flux:button variant="ghost" size="sm" :icon="$school->is_active ? 'no-symbol' : 'check-circle'" wire:click="toggleActive({{ $school->id }})" wire:confirm="{{ $school->is_active ? __('Keluarkan sekolah ini dari SPMB?') : __('Ikutkan sekolah ini dalam SPMB?') }}" :aria-label="$school->is_active ? __('Nonaktifkan') : __('Aktifkan')" />
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="py-10 text-center">
                            <flux:text>{{ __('Belum ada sekolah tujuan.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="school-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ __('Tambah sekolah tujuan') }}</flux:heading>

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="npsn" :label="__('NPSN')" maxlength="8" inputmode="numeric" class:input="font-mono" required />
                <flux:select wire:model="status" :label="__('Status')" :placeholder="__('Pilih status')" required>
                    @foreach (\App\Enums\SchoolStatus::cases() as $statusOption)
                        <flux:select.option :value="$statusOption->value">{{ $statusOption->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:input wire:model="name" :label="__('Nama sekolah')" required />

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:select wire:model="district" :label="__('Kecamatan')" :placeholder="__('Pilih kecamatan')" required>
                    @foreach ($this->districts as $districtOption)
                        <flux:select.option :value="$districtOption->name">{{ $districtOption->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="capacity" type="number" min="1" :label="__('Daya tampung')" :badge="__('Opsional')" />
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Batal') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Simpan') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="school-import" class="w-full max-w-lg">
        <form wire:submit="import" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Impor sekolah tujuan') }}</flux:heading>
                <flux:text class="mt-2">
                    {{ __('Simpan file Excel sebagai CSV dengan kolom: npsn, nama, status (negeri/swasta), kecamatan, alamat, daya_tampung, lintang, bujur. Sekolah dengan NPSN yang sudah ada akan diperbarui.') }}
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
