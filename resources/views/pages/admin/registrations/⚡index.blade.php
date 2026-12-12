<?php

use App\Enums\PathType;
use App\Enums\RegistrationStatus;
use App\Models\AcademicYear;
use App\Models\Registration;
use App\Models\School;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Data Peserta')] class extends Component {
    use WithPagination;

    #[Url(as: 'cari')]
    public string $search = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    #[Url(as: 'jalur')]
    public string $pathFilter = '';

    #[Url(as: 'sekolah')]
    public string $schoolFilter = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'statusFilter', 'pathFilter', 'schoolFilter'], true)) {
            $this->resetPage();
        }
    }

    #[Computed]
    public function academicYear(): ?AcademicYear
    {
        return AcademicYear::active();
    }

    /**
     * Schools the filter offers: all for regency staff, none for school staff.
     *
     * @return Collection<int, School>
     */
    #[Computed]
    public function schools(): Collection
    {
        return auth()->user()->school_id === null
            ? School::query()->orderBy('name')->get(['id', 'name'])
            : new Collection;
    }

    /**
     * @return Builder<Registration>
     */
    protected function query(): Builder
    {
        $user = auth()->user();
        $schoolId = $user->school_id ?? ($this->schoolFilter !== '' ? (int) $this->schoolFilter : null);

        return Registration::query()
            ->where('academic_year_id', $this->academicYear?->id)
            ->whereNotNull('submitted_at')
            ->when($schoolId, fn (Builder $query, int $schoolId) => $query->choosingSchool($schoolId))
            ->when(RegistrationStatus::tryFrom($this->statusFilter), fn (Builder $query, RegistrationStatus $status) => $query->where('status', $status))
            ->when(PathType::tryFrom($this->pathFilter), fn (Builder $query, PathType $type) => $query->whereHas('admissionPath', fn (Builder $path) => $path->where('type', $type)))
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('registration_number', 'like', "%{$this->search}%")
                ->orWhereHas('applicant', fn (Builder $applicant) => $applicant
                    ->where('name', 'like', "%{$this->search}%")
                    ->orWhere('nisn', 'like', "{$this->search}%"))));
    }

    /**
     * @return LengthAwarePaginator<int, Registration>
     */
    #[Computed]
    public function registrations(): LengthAwarePaginator
    {
        return $this->query()
            ->with(['applicant', 'admissionPath', 'choices.school', 'acceptedSchool'])
            ->orderByDesc('submitted_at')
            ->paginate(20);
    }

    /**
     * Download the filtered list as CSV (opens in Excel).
     */
    public function export(): StreamedResponse
    {
        $this->authorize('peserta.ekspor');

        $query = $this->query()->with(['applicant', 'admissionPath', 'choices.school', 'acceptedSchool', 'originSchool']);

        activity('peserta')->event('exported')->log('Ekspor data peserta');

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['No. pendaftaran', 'NISN', 'Nama', 'Jalur', 'Status', 'Asal sekolah', 'Desa', 'Kecamatan', 'Pilihan 1', 'Pilihan 2', 'Pilihan 3', 'Diterima di'], ';', escape: '');

            $query->orderBy('registration_number')->chunk(500, function ($registrations) use ($output): void {
                foreach ($registrations as $registration) {
                    $choices = $registration->choices->pluck('school.name')->all();

                    fputcsv($output, [
                        $registration->registration_number,
                        $registration->applicant?->nisn,
                        $registration->applicant?->name,
                        $registration->admissionPath?->type->label(),
                        $registration->status->label(),
                        $registration->originSchool?->name,
                        $registration->applicant?->village,
                        $registration->applicant?->district,
                        $choices[0] ?? '',
                        $choices[1] ?? '',
                        $choices[2] ?? '',
                        $registration->acceptedSchool?->name,
                    ], ';', escape: '');
                }
            });

            fclose($output);
        }, 'data-peserta-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Data Peserta') }}</flux:heading>
            <flux:text class="mt-1">
                @if (auth()->user()->school)
                    {{ __('Pendaftar yang memilih :school (pilihan 1 sampai :max).', ['school' => auth()->user()->school->name, 'max' => config('spmb.max_school_choices')]) }}
                @else
                    {{ __('Seluruh pendaftar SPMB :year se-Kabupaten :regency.', ['year' => $this->academicYear?->name, 'regency' => config('spmb.regency')]) }}
                @endif
            </flux:text>
        </div>

        <div class="flex gap-2">
            @can('peserta.ekspor')
                <flux:button icon="arrow-down-tray" wire:click="export">{{ __('Ekspor CSV') }}</flux:button>
            @endcan
            @can('peserta.tambah')
                <flux:button variant="primary" icon="user-plus" :href="route('admin.registrations.offline')" wire:navigate>{{ __('Daftar luring') }}</flux:button>
            @endcan
        </div>
    </div>

    <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Nama, NISN, atau nomor')" />
            <flux:select wire:model.live="statusFilter">
                <flux:select.option value="">{{ __('Semua status') }}</flux:select.option>
                @foreach (\App\Enums\RegistrationStatus::cases() as $statusOption)
                    @continue($statusOption === \App\Enums\RegistrationStatus::Draft)
                    <flux:select.option :value="$statusOption->value">{{ $statusOption->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="pathFilter">
                <flux:select.option value="">{{ __('Semua jalur') }}</flux:select.option>
                @foreach (\App\Enums\PathType::cases() as $pathOption)
                    <flux:select.option :value="$pathOption->value">{{ $pathOption->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            @if ($this->schools->isNotEmpty())
                <flux:select wire:model.live="schoolFilter" searchable>
                    <flux:select.option value="">{{ __('Semua sekolah') }}</flux:select.option>
                    @foreach ($this->schools as $schoolOption)
                        <flux:select.option :value="$schoolOption->id">{{ $schoolOption->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
        </div>

        <flux:table :paginate="$this->registrations">
            <flux:table.columns>
                <flux:table.column>{{ __('Pendaftar') }}</flux:table.column>
                <flux:table.column>{{ __('Jalur') }}</flux:table.column>
                <flux:table.column class="max-lg:hidden">{{ __('Sekolah pilihan') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column align="end"></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->registrations as $registration)
                    <flux:table.row :key="$registration->id">
                        <flux:table.cell>
                            <div class="font-medium text-zinc-900 dark:text-white">{{ $registration->applicant?->name }}</div>
                            <div class="font-mono text-xs text-zinc-500">{{ $registration->registration_number }} · {{ $registration->applicant?->nisn }}</div>
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($registration->admissionPath)
                                <span class="inline-flex items-center gap-1.5 text-sm"><span class="size-2 rounded-full {{ $registration->admissionPath->type->colorClass() }}"></span>{{ $registration->admissionPath->type->label() }}</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="max-lg:hidden">
                            <ol class="text-xs">
                                @foreach ($registration->choices as $choice)
                                    <li wire:key="row-{{ $registration->id }}-choice-{{ $choice->id }}" @class(['font-semibold text-zinc-900 dark:text-white' => auth()->user()->school_id === $choice->school_id])>
                                        {{ $choice->priority }}. {{ $choice->school->name }}
                                    </li>
                                @endforeach
                            </ol>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" rounded :color="$registration->status->color()">{{ $registration->status->label() }}</flux:badge>
                            @if ($registration->acceptedSchool)
                                <div class="mt-1 text-xs text-success">{{ __('Diterima: :school', ['school' => $registration->acceptedSchool->name]) }}</div>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:button size="sm" variant="ghost" icon="eye" :href="route('admin.registrations.show', $registration)" wire:navigate>{{ __('Buka') }}</flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="py-10 text-center">
                            <flux:text>{{ __('Belum ada pendaftar yang cocok.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>
</div>
