<?php

use App\Enums\RegistrationStep;
use App\Models\AcademicYear;
use App\Models\Registration;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Formulir Pendaftaran')] class extends Component {
    #[Url(as: 'langkah')]
    public string $step = '';

    public function mount(): void
    {
        $registration = $this->registration;

        if ($registration === null) {
            return;
        }

        if (! $registration->isEditable()) {
            $this->redirectRoute('pendaftar.beranda', navigate: true);

            return;
        }

        $steps = $registration->steps();

        if ($registration->admission_path_id === null) {
            $this->step = RegistrationStep::Path->value;
        } elseif (! in_array(RegistrationStep::tryFrom($this->step), $steps, true)) {
            $this->step = $registration->admission_path_id === null
                ? RegistrationStep::Path->value
                : RegistrationStep::Registration->value;
        }
    }

    #[Computed]
    public function academicYear(): ?AcademicYear
    {
        return AcademicYear::active();
    }

    /**
     * The applicant's registration for the active year. It is created on
     * the first visit while registration is open.
     */
    #[Computed]
    public function registration(): ?Registration
    {
        $academicYear = $this->academicYear;

        if ($academicYear === null) {
            return null;
        }

        $user = auth()->user();
        $registration = $user->currentRegistration();

        if ($registration === null && $academicYear->isRegistrationOpen()) {
            $registration = $user->startRegistration($academicYear);
        }

        return $registration?->load('academicYear', 'admissionPath');
    }

    #[Computed]
    public function currentStep(): RegistrationStep
    {
        return RegistrationStep::tryFrom($this->step) ?? RegistrationStep::Path;
    }
}; ?>

<div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    @if ($this->registration === null)
        <div class="rounded-card border border-zinc-200/70 bg-white p-6 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Pendaftaran belum dibuka') }}</flux:heading>
            <flux:text class="mt-2">
                @if ($this->academicYear)
                    {{ __('Pendaftaran SPMB :year dibuka :start sampai :end.', [
                        'year' => $this->academicYear->name,
                        'start' => $this->academicYear->registration_starts_on->translatedFormat('d F Y'),
                        'end' => $this->academicYear->registration_ends_on->translatedFormat('d F Y'),
                    ]) }}
                @else
                    {{ __('Jadwal pendaftaran belum diumumkan.') }}
                @endif
            </flux:text>
        </div>
    @else
        @php($steps = $this->registration->steps())
        @php($position = array_search($this->currentStep, $steps, true) + 1)

        <div>
            <flux:heading size="xl" level="1" class="text-2xl! font-extrabold! sm:text-3xl!">{{ __('Formulir Pendaftaran') }}</flux:heading>
            <flux:text class="mt-1 text-base">{{ __('SPMB :year · Data terkirim ke panitia setiap kali Anda menekan "Simpan & lanjut". Isian yang belum disimpan diingat di perangkat ini, jadi tidak hilang bila sinyal putus.', ['year' => $this->registration->academicYear->name]) }}</flux:text>
            <flux:link :href="route('help')" class="mt-2 inline-flex items-center gap-1 text-sm font-medium">
                <flux:icon.lifebuoy variant="micro" />
                {{ __('Butuh bantuan? Panduan & kontak panitia') }}
            </flux:link>
        </div>

        @if ($this->registration->status === \App\Enums\RegistrationStatus::NeedsRevision && $this->registration->revision_note)
            <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('Catatan dari verifikator')">
                <flux:callout.text>{{ $this->registration->revision_note }}</flux:callout.text>
            </flux:callout>
        @endif

        {{-- Mobile: progress bar. Desktop: step list. --}}
        <div class="rounded-card bg-white p-4 shadow-card lg:hidden dark:bg-zinc-800">
            <div class="flex items-baseline justify-between gap-3">
                <span class="text-lg font-bold text-zinc-900 dark:text-white">{{ $this->currentStep->label() }}</span>
                <span class="shrink-0 text-sm font-semibold text-zinc-500 dark:text-zinc-400">{{ __('Langkah :current dari :total', ['current' => $position, 'total' => count($steps)]) }}</span>
            </div>
            <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                <div class="h-full rounded-full bg-brand-gradient transition-all" style="width: {{ round($position / count($steps) * 100) }}%"></div>
            </div>
        </div>

        <nav class="hidden lg:block" aria-label="{{ __('Langkah formulir') }}">
            <ol class="flex flex-wrap gap-2">
                @foreach ($steps as $index => $step)
                    @php($isCurrent = $step === $this->currentStep)
                    @php($isDone = $index + 1 < $position)
                    <li wire:key="step-nav-{{ $step->value }}">
                        <a href="{{ route('pendaftar.formulir', ['langkah' => $step->value]) }}" wire:navigate
                           @class([
                               'flex min-h-11 items-center gap-2.5 rounded-full border py-1.5 ps-1.5 pe-4 text-sm font-medium transition',
                               'border-transparent bg-brand-gradient text-accent-foreground shadow-glow' => $isCurrent,
                               'border-zinc-200 bg-white text-zinc-700 hover:border-accent dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' => ! $isCurrent,
                           ])
                           @if ($isCurrent) aria-current="step" @endif>
                            <span @class([
                                'flex size-8 items-center justify-center rounded-full text-xs font-bold',
                                'bg-white/25' => $isCurrent,
                                'bg-success/15 text-success' => ! $isCurrent && $isDone,
                                'bg-zinc-100 text-zinc-500 dark:bg-zinc-700 dark:text-zinc-300' => ! $isCurrent && ! $isDone,
                            ])>
                                @if ($isDone && ! $isCurrent)
                                    <flux:icon.check variant="micro" />
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </span>
                            {{ $step->label() }}
                        </a>
                    </li>
                @endforeach
            </ol>
        </nav>

        <div class="rounded-card border border-zinc-200/70 bg-white p-5 shadow-card sm:p-8 dark:border-zinc-700 dark:bg-zinc-800">
            <livewire:dynamic-component :is="$this->currentStep->component()" :registration="$this->registration" :key="'step-'.$this->currentStep->value" />
        </div>
    @endif
</div>
