<?php

use App\Enums\RegistrationStatus;
use App\Models\AcademicYear;
use App\Models\Registration;
use App\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Statistik')] class extends Component {
    #[Computed]
    public function academicYear(): ?AcademicYear
    {
        return AcademicYear::active();
    }

    /**
     * Submitted registrations of the active year that the user may see.
     *
     * @return Builder<Registration>
     */
    protected function registrations(): Builder
    {
        return Registration::query()
            ->where('registrations.academic_year_id', $this->academicYear?->id)
            ->whereNotNull('registrations.submitted_at')
            ->visibleTo(auth()->user());
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function statusCounts(): array
    {
        return $this->registrations()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * @return Collection<string, int>
     */
    #[Computed]
    public function pathCounts(): Collection
    {
        return $this->registrations()
            ->join('admission_paths', 'admission_paths.id', '=', 'registrations.admission_path_id')
            ->selectRaw('admission_paths.type, count(*) as total')
            ->groupBy('admission_paths.type')
            ->pluck('total', 'type')
            ->map(fn ($total): int => (int) $total);
    }

    /**
     * Applicants by home kecamatan.
     *
     * @return Collection<string, int>
     */
    #[Computed]
    public function districtCounts(): Collection
    {
        return $this->registrations()
            ->join('applicants', 'applicants.registration_id', '=', 'registrations.id')
            ->selectRaw("coalesce(applicants.district, '-') as district, count(*) as total")
            ->groupBy('applicants.district')
            ->orderByDesc('total')
            ->pluck('total', 'district')
            ->map(fn ($total): int => (int) $total);
    }

    /**
     * First-choice demand against capacity, most oversubscribed first.
     *
     * @return Collection<int, array{school: School, capacity: int, first_choice: int, any_choice: int, accepted: int}>
     */
    #[Computed]
    public function schoolDemand(): Collection
    {
        $academicYear = $this->academicYear;

        if ($academicYear === null) {
            return collect();
        }

        $counts = DB::table('registration_choices')
            ->join('registrations', 'registrations.id', '=', 'registration_choices.registration_id')
            ->where('registrations.academic_year_id', $academicYear->id)
            ->whereNotNull('registrations.submitted_at')
            ->selectRaw('registration_choices.school_id')
            ->selectRaw('sum(case when registration_choices.priority = 1 then 1 else 0 end) as first_choice')
            ->selectRaw('count(*) as any_choice')
            ->selectRaw('sum(case when registration_choices.is_accepted = 1 and registrations.withdrawn_at is null then 1 else 0 end) as accepted')
            ->groupBy('registration_choices.school_id')
            ->get()
            ->keyBy('school_id');

        return School::query()
            ->active()
            ->when(auth()->user()->school_id !== null, fn ($query) => $query->whereKey(auth()->user()->school_id))
            ->get()
            ->map(fn (School $school): array => [
                'school' => $school,
                'capacity' => $school->capacityFor($academicYear),
                'first_choice' => (int) ($counts[$school->id]->first_choice ?? 0),
                'any_choice' => (int) ($counts[$school->id]->any_choice ?? 0),
                'accepted' => (int) ($counts[$school->id]->accepted ?? 0),
            ])
            ->sortByDesc(fn (array $row): float => $row['first_choice'] / max(1, $row['capacity']))
            ->values();
    }

    public function export(): StreamedResponse
    {
        $this->authorize('statistik.ekspor');

        $rows = $this->schoolDemand;

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['NPSN', 'Sekolah', 'Kecamatan', 'Daya tampung', 'Pilihan 1', 'Semua pilihan', 'Diterima'], ';', escape: '');

            foreach ($rows as $row) {
                fputcsv($output, [$row['school']->npsn, $row['school']->name, $row['school']->district, $row['capacity'], $row['first_choice'], $row['any_choice'], $row['accepted']], ';', escape: '');
            }

            fclose($output);
        }, 'statistik-sekolah-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Statistik') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Pendaftar yang sudah mengirim formulir, SPMB :year.', ['year' => $this->academicYear?->name]) }}</flux:text>
        </div>
        @can('statistik.ekspor')
            <flux:button icon="arrow-down-tray" wire:click="export">{{ __('Ekspor per sekolah') }}</flux:button>
        @endcan
    </div>

    @php($statusCounts = $this->statusCounts)

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            __('Total pendaftar') => array_sum($statusCounts),
            __('Menunggu verifikasi') => $statusCounts[RegistrationStatus::Submitted->value] ?? 0,
            __('Perlu perbaikan') => $statusCounts[RegistrationStatus::NeedsRevision->value] ?? 0,
            __('Terverifikasi') => $statusCounts[RegistrationStatus::Verified->value] ?? 0,
        ] as $label => $value)
            <div wire:key="stat-{{ $loop->index }}" class="rounded-card border border-zinc-200/70 bg-white p-5 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                <div class="text-3xl font-extrabold text-zinc-900 dark:text-white">{{ number_format($value, 0, ',', '.') }}</div>
                <flux:text class="text-sm">{{ $label }}</flux:text>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-card border border-zinc-200 bg-white p-5 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Per jalur') }}</flux:heading>
            @php($pathTotal = max(1, $this->pathCounts->sum()))
            <div class="mt-4 space-y-3">
                @foreach (\App\Enums\PathType::cases() as $type)
                    @php($count = $this->pathCounts[$type->value] ?? 0)
                    <div wire:key="path-{{ $type->value }}">
                        <div class="flex justify-between text-sm"><span>{{ $type->label() }}</span><span class="font-semibold">{{ $count }}</span></div>
                        <div class="mt-1 h-2 rounded-full bg-zinc-100 dark:bg-zinc-700">
                            <div class="h-2 rounded-full {{ $type->colorClass() }}" style="width: {{ round($count / $pathTotal * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-card border border-zinc-200 bg-white p-5 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Per kecamatan tempat tinggal') }}</flux:heading>
            <div class="mt-4 max-h-80 space-y-2 overflow-y-auto">
                @forelse ($this->districtCounts as $district => $count)
                    <div wire:key="district-{{ $loop->index }}" class="flex justify-between border-b border-zinc-100 pb-1 text-sm dark:border-zinc-700">
                        <span>{{ $district }}</span><span class="font-semibold">{{ $count }}</span>
                    </div>
                @empty
                    <flux:text>{{ __('Belum ada data.') }}</flux:text>
                @endforelse
            </div>
        </div>
    </div>

    <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <flux:heading size="lg">{{ __('Peminat per sekolah') }}</flux:heading>
        <flux:text class="mt-1 text-sm">{{ __('Rasio = peminat pilihan 1 ÷ daya tampung. Di atas 1 berarti kelebihan peminat; jauh di bawah 1 berarti kursi berisiko kosong.') }}</flux:text>
        <flux:table class="mt-3">
            <flux:table.columns>
                <flux:table.column>{{ __('Sekolah') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Daya tampung') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Pilihan 1') }}</flux:table.column>
                <flux:table.column align="end" class="max-md:hidden">{{ __('Semua pilihan') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Rasio') }}</flux:table.column>
                <flux:table.column align="end" class="max-md:hidden">{{ __('Diterima') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($this->schoolDemand as $row)
                    @php($ratio = $row['first_choice'] / max(1, $row['capacity']))
                    <flux:table.row :key="$row['school']->id">
                        <flux:table.cell>
                            <div class="font-medium">{{ $row['school']->name }}</div>
                            <div class="text-xs text-zinc-500">{{ $row['school']->district }}</div>
                        </flux:table.cell>
                        <flux:table.cell align="end">{{ $row['capacity'] }}</flux:table.cell>
                        <flux:table.cell align="end">{{ $row['first_choice'] }}</flux:table.cell>
                        <flux:table.cell align="end" class="max-md:hidden">{{ $row['any_choice'] }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:badge size="sm" rounded :color="$ratio > 1 ? 'red' : ($ratio < 0.5 ? 'amber' : 'green')">{{ number_format($ratio, 2, ',', '.') }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell align="end" class="max-md:hidden">{{ $row['accepted'] }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </div>
</div>
