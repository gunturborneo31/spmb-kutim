<?php

use App\Models\AcademicYear;
use App\Models\RegistrationChoice;
use App\Models\School;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::public'), Title('Pengumuman Hasil SPMB')] class extends Component {
    #[Url(as: 'sekolah')]
    public string $schoolId = '';

    #[Computed]
    public function academicYear(): ?AcademicYear
    {
        return AcademicYear::active();
    }

    /**
     * Accepted applicants grouped by school, cached because the page gets
     * heavy traffic on announcement day. Names are partly hidden.
     *
     * @return Collection<int, array{school: array{id: int, name: string, district: string|null}, accepted: list<array{number: string|null, name: string, path: string}>}>
     */
    #[Computed]
    public function results(): Collection
    {
        $academicYear = $this->academicYear;

        if ($academicYear === null || ! $academicYear->hasPublishedResults()) {
            return collect();
        }

        return Cache::remember('announcement:'.$academicYear->id, now()->addMinutes(10), fn (): Collection => RegistrationChoice::query()
            ->where('is_accepted', true)
            ->whereHas('registration', fn ($query) => $query->where('academic_year_id', $academicYear->id)->whereNull('withdrawn_at'))
            ->with(['school:id,name,district', 'registration:id,registration_number,admission_path_id', 'registration.applicant:id,registration_id,name', 'registration.admissionPath:id,type'])
            ->orderBy('rank')
            ->get()
            ->groupBy('school_id')
            ->map(fn (Collection $choices): array => [
                'school' => $choices->first()->school->only(['id', 'name', 'district']),
                'accepted' => $choices->map(fn (RegistrationChoice $choice): array => [
                    'number' => $choice->registration->registration_number,
                    'name' => $this->maskName((string) $choice->registration->applicant?->name),
                    'path' => (string) $choice->registration->admissionPath?->type->label(),
                ])->values()->all(),
            ])
            ->sortBy(fn (array $group): string => $group['school']['name'])
            ->values());
    }

    /**
     * "Ahmad Fauzi Rahman" → "Ahmad F*** R***".
     */
    protected function maskName(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];

        return collect($words)
            ->map(fn (string $word, int $index): string => $index === 0 ? $word : mb_substr($word, 0, 1).'***')
            ->implode(' ');
    }
}; ?>

<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('Pengumuman Hasil SPMB :year', ['year' => $this->academicYear?->name]) }}</flux:heading>
        <flux:text class="mt-1">{{ __('Daftar peserta yang diterima di setiap SMP. Cek hasil pribadi di halaman Cek hasil dengan nomor pendaftaran dan tanggal lahir.') }}</flux:text>
    </div>

    @if ($this->results->isEmpty())
        <div class="rounded-card border border-zinc-200/70 bg-white p-6 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Hasil belum diumumkan') }}</flux:heading>
            @if ($this->academicYear)
                <flux:text class="mt-1">{{ __('Pengumuman dijadwalkan :date.', ['date' => $this->academicYear->announcement_on->translatedFormat('d F Y')]) }}</flux:text>
            @endif
        </div>
    @else
        <flux:select wire:model.live="schoolId" class="sm:max-w-md" searchable>
            <flux:select.option value="">{{ __('Semua sekolah') }}</flux:select.option>
            @foreach ($this->results as $group)
                <flux:select.option :value="$group['school']['id']">{{ $group['school']['name'] }}</flux:select.option>
            @endforeach
        </flux:select>

        @foreach ($this->results as $group)
            @continue($schoolId !== '' && (string) $group['school']['id'] !== $schoolId)
            <section wire:key="announcement-{{ $group['school']['id'] }}" class="rounded-card border border-zinc-200/70 bg-white p-5 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                <flux:heading size="lg">{{ $group['school']['name'] }}</flux:heading>
                <flux:text class="text-sm">{{ $group['school']['district'] }} · {{ __(':count peserta diterima', ['count' => count($group['accepted'])]) }}</flux:text>
                <div class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($group['accepted'] as $accepted)
                        <div wire:key="accepted-{{ $group['school']['id'] }}-{{ $loop->index }}" class="flex justify-between gap-2 border-b border-zinc-100 py-1 dark:border-zinc-700">
                            <span><span class="font-mono text-xs text-zinc-500">{{ $accepted['number'] }}</span> {{ $accepted['name'] }}</span>
                            <span class="text-xs text-zinc-500">{{ $accepted['path'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif
</div>
