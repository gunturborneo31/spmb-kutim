<?php

use App\Actions\RunSelection;
use App\Enums\PathType;
use App\Models\AcademicYear;
use App\Models\Registration;
use App\Models\RegistrationChoice;
use App\Models\School;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Seleksi & Hasil')] class extends Component {
    #[Url(as: 'sekolah')]
    public string $schoolId = '';

    #[Url(as: 'jalur')]
    public string $pathType = 'domisili';

    public function mount(): void
    {
        if (auth()->user()->school_id !== null) {
            $this->schoolId = (string) auth()->user()->school_id;
        }
    }

    #[Computed]
    public function academicYear(): ?AcademicYear
    {
        return AcademicYear::active()?->load('paths');
    }

    /**
     * Seats and accepted applicants per school and path.
     *
     * @return Collection<int, School>
     */
    #[Computed]
    public function schools(): Collection
    {
        $academicYear = $this->academicYear;
        $user = auth()->user();

        if ($academicYear === null) {
            return new Collection;
        }

        $accepted = RegistrationChoice::query()
            ->where('registration_choices.is_accepted', true)
            ->join('registrations', 'registrations.id', '=', 'registration_choices.registration_id')
            ->where('registrations.academic_year_id', $academicYear->id)
            ->whereNull('registrations.withdrawn_at')
            ->join('admission_paths', 'admission_paths.id', '=', 'registrations.admission_path_id')
            ->selectRaw('registration_choices.school_id, admission_paths.type, count(*) as total')
            ->groupBy('registration_choices.school_id', 'admission_paths.type')
            ->get()
            ->groupBy('school_id');

        return School::query()
            ->active()
            ->when($user->school_id !== null, fn ($query) => $query->whereKey($user->school_id))
            ->orderBy('name')
            ->get()
            ->each(function (School $school) use ($academicYear, $accepted): void {
                $school->setAttribute('quotas', $school->quotasFor($academicYear));
                $school->setAttribute('accepted', collect($accepted->get($school->id, []))->pluck('total', 'type')->map(fn ($total): int => (int) $total)->all());
            });
    }

    #[Computed]
    public function selectedSchool(): ?School
    {
        if ($this->schoolId === '' || ! auth()->user()->canAccessSchool((int) $this->schoolId)) {
            return null;
        }

        return School::find((int) $this->schoolId);
    }

    /**
     * Ranking of the selected school and path.
     *
     * @return Collection<int, RegistrationChoice>
     */
    #[Computed]
    public function ranking(): Collection
    {
        $school = $this->selectedSchool;
        $type = PathType::tryFrom($this->pathType);

        if ($school === null || $type === null || $this->academicYear?->selection_ran_at === null) {
            return new Collection;
        }

        return RegistrationChoice::query()
            ->where('school_id', $school->id)
            ->whereNotNull('rank')
            ->whereHas('registration', fn ($query) => $query
                ->where('academic_year_id', $this->academicYear->id)
                ->whereHas('admissionPath', fn ($path) => $path->where('type', $type)))
            ->with(['registration.applicant', 'registration.acceptedSchool'])
            ->orderBy('rank')
            ->get();
    }

    public function runSelection(RunSelection $runSelection): void
    {
        $this->authorize('seleksi.tambah');
        abort_unless(auth()->user()->school_id === null, 403);

        $academicYear = $this->academicYear;
        abort_if($academicYear === null, 404);

        if ($academicYear->results_published_at !== null) {
            Flux::toast(variant: 'danger', text: __('Hasil sudah diumumkan. Tarik pengumuman dulu sebelum menjalankan ulang seleksi.'));

            return;
        }

        $result = $runSelection->handle($academicYear);

        Flux::toast(variant: 'success', text: __('Seleksi selesai: :accepted dari :participants peserta diterima, :unplaced belum mendapat sekolah.', $result));

        unset($this->academicYear, $this->schools, $this->ranking);
    }

    public function publish(): void
    {
        $this->authorize('pengumuman.ubah');
        abort_unless(auth()->user()->school_id === null, 403);

        $academicYear = $this->academicYear;
        abort_if($academicYear?->selection_ran_at === null, 422, __('Jalankan seleksi dulu.'));

        $academicYear->forceFill(['results_published_at' => $academicYear->results_published_at === null ? now() : null])->save();
        Cache::forget('announcement:'.$academicYear->id);

        activity('pengumuman')->performedOn($academicYear)
            ->event($academicYear->results_published_at ? 'published' : 'unpublished')
            ->log($academicYear->results_published_at ? 'Hasil seleksi diumumkan' : 'Pengumuman ditarik');

        Flux::toast(variant: 'success', text: $academicYear->results_published_at
            ? __('Hasil diumumkan. Pendaftar bisa melihatnya mulai :date.', ['date' => $academicYear->announcement_on->translatedFormat('d F Y')])
            : __('Pengumuman ditarik.'));

        unset($this->academicYear);
    }

    public function markReRegistered(int $registrationId): void
    {
        $registration = Registration::findOrFail($registrationId);
        $this->authorize('manageEnrollment', $registration);

        $registration->forceFill(['re_registered_at' => now(), 'withdrawn_at' => null])->save();

        Flux::toast(variant: 'success', text: __('Daftar ulang dicatat.'));
        unset($this->ranking);
    }

    public function markWithdrawn(int $registrationId): void
    {
        $registration = Registration::findOrFail($registrationId);
        $this->authorize('manageEnrollment', $registration);

        $registration->forceFill(['withdrawn_at' => now(), 're_registered_at' => null])->save();

        Flux::toast(variant: 'success', text: __('Peserta dicatat mengundurkan diri.'));
        unset($this->ranking, $this->schools);
    }

    public function export(): StreamedResponse
    {
        $this->authorize('seleksi.ekspor');

        $school = $this->selectedSchool;
        abort_if($school === null, 404);

        $choices = RegistrationChoice::query()
            ->where('school_id', $school->id)
            ->where('is_accepted', true)
            ->whereHas('registration', fn ($query) => $query->where('academic_year_id', $this->academicYear?->id))
            ->with(['registration.applicant', 'registration.admissionPath'])
            ->orderBy('rank')
            ->get();

        return response()->streamDownload(function () use ($choices): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Jalur', 'Peringkat', 'No. pendaftaran', 'NISN', 'Nama', 'Skor', 'Jarak (m)', 'Pilihan ke', 'Daftar ulang', 'Mengundurkan diri'], ';', escape: '');

            foreach ($choices as $choice) {
                $registration = $choice->registration;
                fputcsv($output, [
                    $registration->admissionPath?->type->label(), $choice->rank, $registration->registration_number,
                    $registration->applicant?->nisn, $registration->applicant?->name, $choice->score, $choice->distance_meters,
                    $choice->priority, $registration->re_registered_at?->format('Y-m-d H:i'), $registration->withdrawn_at?->format('Y-m-d H:i'),
                ], ';', escape: '');
            }

            fclose($output);
        }, 'hasil-seleksi-'.$school->npsn.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    @php($academicYear = $this->academicYear)

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Seleksi & Hasil') }}</flux:heading>
            <flux:text class="mt-1">
                {{ __('Seleksi dijalankan serentak untuk semua sekolah, jadi satu peserta hanya diterima di satu sekolah sesuai urutan pilihannya.') }}
            </flux:text>
        </div>

        @if ($academicYear && auth()->user()->school_id === null)
            <div class="flex flex-wrap gap-2">
                @can('seleksi.tambah')
                    <flux:button icon="play" wire:click="runSelection" wire:confirm="{{ __('Jalankan seleksi untuk semua peserta terverifikasi? Hasil sebelumnya akan diganti.') }}" :disabled="$academicYear->results_published_at !== null">
                        {{ $academicYear->selection_ran_at ? __('Jalankan ulang seleksi') : __('Jalankan seleksi') }}
                    </flux:button>
                @endcan
                @can('pengumuman.ubah')
                    <flux:button :variant="$academicYear->results_published_at ? 'danger' : 'primary'" :icon="$academicYear->results_published_at ? 'eye-slash' : 'megaphone'" wire:click="publish" :disabled="$academicYear->selection_ran_at === null"
                        wire:confirm="{{ $academicYear->results_published_at ? __('Tarik pengumuman hasil seleksi?') : __('Umumkan hasil seleksi? Pendaftar dapat melihatnya mulai tanggal pengumuman.') }}">
                        {{ $academicYear->results_published_at ? __('Tarik pengumuman') : __('Umumkan hasil') }}
                    </flux:button>
                @endcan
            </div>
        @endif
    </div>

    @if ($academicYear === null)
        <flux:callout icon="calendar" :heading="__('Belum ada tahun pelajaran aktif.')" />
    @else
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                <flux:text class="text-sm">{{ __('Seleksi terakhir') }}</flux:text>
                <div class="mt-1 font-semibold">{{ $academicYear->selection_ran_at?->translatedFormat('d F Y H:i') ?? __('Belum dijalankan') }}</div>
            </div>
            <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                <flux:text class="text-sm">{{ __('Pengumuman') }}</flux:text>
                <div class="mt-1 font-semibold">
                    {{ $academicYear->results_published_at ? __('Diumumkan, tampil mulai :date', ['date' => $academicYear->announcement_on->translatedFormat('d F Y')]) : __('Belum diumumkan') }}
                </div>
            </div>
            <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                <flux:text class="text-sm">{{ __('Halaman publik') }}</flux:text>
                <flux:link :href="route('announcement')" target="_blank" class="mt-1 block font-semibold">{{ route('announcement') }}</flux:link>
            </div>
        </div>

        <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Keterisian kuota') }}</flux:heading>
            <flux:table class="mt-3">
                <flux:table.columns>
                    <flux:table.column>{{ __('Sekolah') }}</flux:table.column>
                    @foreach ($academicYear->paths as $path)
                        <flux:table.column align="end">{{ $path->type->label() }}</flux:table.column>
                    @endforeach
                    <flux:table.column align="end"></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->schools as $school)
                        <flux:table.row :key="$school->id">
                            <flux:table.cell class="font-medium">{{ $school->name }}</flux:table.cell>
                            @foreach ($academicYear->paths as $path)
                                <flux:table.cell align="end" class="font-mono text-sm">{{ $school->accepted[$path->type->value] ?? 0 }}/{{ $school->quotas[$path->type->value] ?? 0 }}</flux:table.cell>
                            @endforeach
                            <flux:table.cell align="end">
                                <flux:button size="sm" variant="ghost" wire:click="$set('schoolId', '{{ $school->id }}')">{{ __('Peringkat') }}</flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
            <flux:text class="mt-2 text-xs">{{ __('Diterima/kuota awal. Kursi jalur lain yang tidak terisi dialihkan ke Domisili, sehingga Domisili bisa melebihi kuota awal.') }}</flux:text>
        </div>

        @if ($this->selectedSchool)
            <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <flux:heading size="lg">{{ __('Peringkat :school', ['school' => $this->selectedSchool->name]) }}</flux:heading>
                    <div class="flex gap-2">
                        <flux:select wire:model.live="pathType" class="w-44">
                            @foreach (\App\Enums\PathType::cases() as $pathOption)
                                <flux:select.option :value="$pathOption->value">{{ $pathOption->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        @can('seleksi.ekspor')
                            <flux:button icon="arrow-down-tray" wire:click="export">{{ __('Ekspor diterima') }}</flux:button>
                        @endcan
                    </div>
                </div>

                <flux:table class="mt-4">
                    <flux:table.columns>
                        <flux:table.column>#</flux:table.column>
                        <flux:table.column>{{ __('Peserta') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Skor') }}</flux:table.column>
                        <flux:table.column align="end" class="max-md:hidden">{{ __('Jarak') }}</flux:table.column>
                        <flux:table.column class="max-md:hidden">{{ __('Pilihan') }}</flux:table.column>
                        <flux:table.column>{{ __('Hasil') }}</flux:table.column>
                        <flux:table.column align="end"></flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($this->ranking as $choice)
                            @php($registration = $choice->registration)
                            <flux:table.row :key="$choice->id">
                                <flux:table.cell class="font-mono">{{ $choice->rank }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:link :href="route('admin.registrations.show', $registration)" wire:navigate class="font-medium">{{ $registration->applicant?->name }}</flux:link>
                                    <div class="font-mono text-xs text-zinc-500">{{ $registration->registration_number }}</div>
                                </flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">{{ $choice->score }}</flux:table.cell>
                                <flux:table.cell align="end" class="max-md:hidden">{{ $choice->distanceLabel() }} @if ($choice->in_zone) <flux:badge size="sm" color="teal">{{ __('zona') }}</flux:badge> @endif</flux:table.cell>
                                <flux:table.cell class="max-md:hidden">{{ $choice->priority }}</flux:table.cell>
                                <flux:table.cell>
                                    @if ($choice->is_accepted)
                                        <flux:badge size="sm" rounded color="green">{{ __('Diterima') }}</flux:badge>
                                        @if ($registration->withdrawn_at)
                                            <flux:badge size="sm" rounded color="red">{{ __('Mundur') }}</flux:badge>
                                        @elseif ($registration->re_registered_at)
                                            <flux:badge size="sm" rounded color="teal">{{ __('Daftar ulang') }}</flux:badge>
                                        @endif
                                    @elseif ($registration->acceptedSchool)
                                        <flux:text class="text-xs">{{ __('Diterima di :school', ['school' => $registration->acceptedSchool->name]) }}</flux:text>
                                    @else
                                        <flux:badge size="sm" rounded color="zinc">{{ __('Tidak diterima') }}</flux:badge>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell align="end">
                                    @if ($choice->is_accepted)
                                        @can('manageEnrollment', $registration)
                                            <flux:dropdown align="end">
                                                <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" :aria-label="__('Aksi')" />
                                                <flux:menu>
                                                    <flux:menu.item icon="check" wire:click="markReRegistered({{ $registration->id }})">{{ __('Catat daftar ulang') }}</flux:menu.item>
                                                    <flux:menu.item icon="x-mark" wire:click="markWithdrawn({{ $registration->id }})" wire:confirm="{{ __('Catat peserta ini mengundurkan diri?') }}">{{ __('Mengundurkan diri') }}</flux:menu.item>
                                                </flux:menu>
                                            </flux:dropdown>
                                        @endcan
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="7" class="py-8 text-center">
                                    <flux:text>{{ $academicYear->selection_ran_at ? __('Tidak ada peserta di jalur ini.') : __('Seleksi belum dijalankan.') }}</flux:text>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>
        @endif
    @endif
</div>
