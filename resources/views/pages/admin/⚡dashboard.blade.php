<?php

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

new #[Title('Dashboard')] class extends Component {
    /**
     * Number of users per role, keyed by role value.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function roleCounts(): array
    {
        $counts = [];

        foreach (Role::cases() as $role) {
            $counts[$role->value] = User::role($role->value)->count();
        }

        return $counts;
    }

    /**
     * Registrations of the active year the user may see, by status.
     *
     * @return array{submitted: int, waiting: int, revision: int, verified: int, accepted: int}
     */
    #[Computed]
    public function registrationCounts(): array
    {
        $academicYear = AcademicYear::active();

        $counts = Registration::query()
            ->where('academic_year_id', $academicYear?->id)
            ->whereNotNull('submitted_at')
            ->visibleTo(auth()->user())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $accepted = Registration::query()
            ->where('academic_year_id', $academicYear?->id)
            ->whereNotNull('accepted_school_id')
            ->whereNull('withdrawn_at')
            ->when(auth()->user()->school_id, fn ($query, int $schoolId) => $query->where('accepted_school_id', $schoolId))
            ->count();

        return [
            'submitted' => (int) $counts->sum(),
            'waiting' => (int) ($counts[RegistrationStatus::Submitted->value] ?? 0),
            'revision' => (int) ($counts[RegistrationStatus::NeedsRevision->value] ?? 0),
            'verified' => (int) ($counts[RegistrationStatus::Verified->value] ?? 0),
            'accepted' => $accepted,
        ];
    }

    /**
     * @return Collection<int, Activity>
     */
    #[Computed]
    public function recentActivities(): Collection
    {
        if (! auth()->user()->can('log.lihat')) {
            return collect();
        }

        return Activity::query()->with('causer')->latest()->limit(5)->get();
    }

    /**
     * Account counts are only shown to regency staff.
     */
    public function showsAccountCounts(): bool
    {
        return auth()->user()->school_id === null;
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div class="relative overflow-hidden rounded-card bg-brand-gradient p-6 text-accent-foreground shadow-glow sm:p-8">
        <p class="text-sm font-semibold opacity-80">{{ now()->translatedFormat('l, d F Y') }}</p>
        <h1 class="mt-1 text-2xl font-extrabold sm:text-3xl">{{ __('Selamat datang, :name.', ['name' => auth()->user()->name]) }}</h1>
        <p class="mt-1 opacity-90">{{ auth()->user()->school?->name ?? __('SPMB SMP se-Kabupaten :regency', ['regency' => config('spmb.regency')]) }}</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ([
            'submitted' => [__('Formulir terkirim'), 'document-text'],
            'waiting' => [__('Menunggu verifikasi'), 'clock'],
            'revision' => [__('Perlu perbaikan'), 'exclamation-triangle'],
            'verified' => [__('Terverifikasi'), 'check-badge'],
            'accepted' => [__('Diterima'), 'academic-cap'],
        ] as $key => [$label, $icon])
            <a wire:key="registration-card-{{ $key }}" href="{{ auth()->user()->can('peserta.lihat') ? route('admin.registrations') : '#' }}" wire:navigate class="flex flex-col gap-3 rounded-card border border-zinc-200/70 bg-white p-5 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                <span class="flex size-10 items-center justify-center rounded-xl bg-accent/10 text-accent-content">
                    <flux:icon :name="$icon" variant="mini" />
                </span>
                <div>
                    <div class="text-3xl font-extrabold text-zinc-900 dark:text-white">{{ number_format($this->registrationCounts[$key], 0, ',', '.') }}</div>
                    <flux:text class="text-sm">{{ $label }}</flux:text>
                </div>
            </a>
        @endforeach
    </div>

    @if ($this->showsAccountCounts())
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
        @foreach (\App\Enums\Role::cases() as $role)
            <div wire:key="role-card-{{ $role->value }}" class="flex flex-col gap-3 rounded-card border border-zinc-200/70 bg-white p-5 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                <span class="flex size-10 items-center justify-center rounded-xl bg-accent/10 text-accent-content">
                    <flux:icon.users variant="mini" />
                </span>
                <div>
                    <div class="text-3xl font-extrabold text-zinc-900 dark:text-white">{{ $this->roleCounts[$role->value] }}</div>
                    <flux:text class="text-sm">{{ $role->label() }} · {{ __('akun') }}</flux:text>
                </div>
            </div>
        @endforeach
    </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-card border border-zinc-200/70 bg-white p-5 shadow-card lg:col-span-2 dark:border-zinc-700 dark:bg-zinc-800">
            <div class="flex items-center justify-between">
                <flux:heading size="lg">{{ __('Aktivitas terbaru') }}</flux:heading>
                @can('log.lihat')
                    <flux:link :href="route('admin.audit-log')" wire:navigate class="text-sm">{{ __('Lihat semua') }}</flux:link>
                @endcan
            </div>

            @forelse ($this->recentActivities as $activity)
                <div wire:key="activity-{{ $activity->id }}" class="flex items-start gap-3 border-b border-zinc-100 py-3 last:border-0 dark:border-zinc-700">
                    <flux:avatar size="sm" :name="$activity->causer?->name ?? __('Sistem')" />
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $activity->description }}</div>
                        <flux:text class="text-xs">{{ $activity->causer?->name ?? __('Sistem') }}</flux:text>
                    </div>
                    <flux:text class="shrink-0 text-xs">{{ $activity->created_at->diffForHumans() }}</flux:text>
                </div>
            @empty
                <flux:text class="mt-4">{{ __('Belum ada aktivitas yang tercatat.') }}</flux:text>
            @endforelse
        </div>

        <div class="rounded-card border border-gold/30 bg-linear-to-br from-gold-soft to-white p-5 dark:border-gold/30 dark:from-zinc-800 dark:to-zinc-800">
            <flux:heading size="lg">{{ __('Alur kerja') }}</flux:heading>
            <ol class="mt-2 list-decimal space-y-1 ps-5 text-sm text-zinc-700 dark:text-zinc-300">
                <li>{{ __('Dinas: isi Wilayah, Sekolah & Zonasi, dan jadwal.') }}</li>
                <li>{{ __('Sekolah: verifikasi berkas pendaftar pilihan 1.') }}</li>
                <li>{{ __('Penilai: isi nilai tes/wawancara bila dipakai.') }}</li>
                <li>{{ __('Dinas: jalankan seleksi serentak, lalu umumkan.') }}</li>
                <li>{{ __('Sekolah: catat daftar ulang.') }}</li>
            </ol>
        </div>
    </div>
</div>
