<?php

use App\Enums\DocumentStatus;
use App\Models\AchievementPoint;
use App\Models\Registration;
use Flux\Flux;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detail Peserta')] class extends Component {
    #[Locked]
    public int $registrationId;

    public string $revisionNote = '';

    public string $test_score = '';

    public string $interview_score = '';

    /** New applicant password, shown once after a reset. */
    public ?string $newPassword = null;

    /** @var array<int, string> Document notes keyed by document id. */
    public array $documentNotes = [];

    public function mount(Registration $registration): void
    {
        $registration->load('choices');
        $this->authorize('view', $registration);

        $this->registrationId = $registration->id;
        $this->test_score = (string) $registration->test_score;
        $this->interview_score = (string) $registration->interview_score;
        $this->revisionNote = (string) $registration->revision_note;
        $this->documentNotes = $registration->documents()->pluck('note', 'id')->map(fn (?string $note): string => (string) $note)->all();
    }

    #[Computed]
    public function registration(): Registration
    {
        return Registration::query()
            ->with(['applicant', 'guardians', 'grades', 'achievements', 'documents', 'choices.school', 'admissionPath', 'academicYear', 'originSchool', 'acceptedSchool', 'verifier', 'user'])
            ->findOrFail($this->registrationId);
    }

    public function setDocumentStatus(int $documentId, string $status): void
    {
        $this->authorize('verify', $this->registration);

        $validated = validator(
            ['status' => $status, 'note' => $this->documentNotes[$documentId] ?? ''],
            ['status' => ['required', Rule::enum(DocumentStatus::class)], 'note' => ['nullable', 'string', 'max:255']],
        )->validate();

        $this->registration->documents()->whereKey($documentId)->firstOrFail()
            ->forceFill(['status' => $validated['status'], 'note' => $validated['note'] ?: null])
            ->save();

        unset($this->registration);
    }

    /**
     * Approve or reject an achievement certificate. Approval gives the points from the Poin Prestasi table.
     */
    public function setAchievementApproval(int $achievementId, bool $approved): void
    {
        $this->authorize('verify', $this->registration);

        $achievement = $this->registration->achievements()->whereKey($achievementId)->firstOrFail();
        $achievement->forceFill([
            'is_approved' => $approved,
            'points' => $approved ? (AchievementPoint::pointsFor($achievement->level, $achievement->category, $achievement->rank) ?? 0) : null,
        ])->save();

        unset($this->registration);
    }

    public function verify(): void
    {
        $this->authorize('verify', $this->registration);

        $this->registration->verify(auth()->user());

        Flux::toast(variant: 'success', text: __('Data peserta terverifikasi.'));
        unset($this->registration);
    }

    public function requestRevision(): void
    {
        $this->authorize('verify', $this->registration);

        $validated = $this->validate(
            ['revisionNote' => ['required', 'string', 'max:1000']],
            ['revisionNote.required' => __('Tulis apa yang perlu diperbaiki pendaftar.')],
        );

        $this->registration->requestRevision(auth()->user(), $validated['revisionNote']);

        Flux::modal('revision-form')->close();
        Flux::toast(variant: 'success', text: __('Formulir dikembalikan ke pendaftar untuk diperbaiki.'));
        unset($this->registration);
    }

    public function resetPassword(): void
    {
        $this->authorize('resetPassword', $this->registration);

        $password = Str::password(8, symbols: false);
        $applicantUser = $this->registration->user;
        $applicantUser->forceFill(['password' => $password])->save();

        activity('pengguna')
            ->performedOn($applicantUser)
            ->event('password_reset')
            ->log('Kata sandi pendaftar diatur ulang');

        $this->newPassword = $password;
    }

    public function saveScores(): void
    {
        $this->authorize('assess', $this->registration);

        $validated = $this->validate([
            'test_score' => ['nullable', 'numeric', 'between:0,100'],
            'interview_score' => ['nullable', 'numeric', 'between:0,100'],
        ], attributes: ['test_score' => __('nilai tes'), 'interview_score' => __('nilai wawancara')]);

        $this->registration->forceFill([
            'test_score' => $validated['test_score'] === '' ? null : $validated['test_score'],
            'interview_score' => $validated['interview_score'] === '' ? null : $validated['interview_score'],
        ])->save();

        Flux::toast(variant: 'success', text: __('Nilai disimpan.'));
        unset($this->registration);
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    @php($registration = $this->registration)
    @php($applicant = $registration->applicant)
    @php($canVerify = auth()->user()->can('verify', $registration))

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('admin.registrations')" wire:navigate class="-ms-2 mb-2">{{ __('Data Peserta') }}</flux:button>
            <flux:heading size="xl" level="1">{{ $applicant?->name }}</flux:heading>
            <flux:text class="mt-1 font-mono">{{ $registration->registration_number }} · NISN {{ $applicant?->nisn }}</flux:text>
            <div class="mt-2 flex flex-wrap gap-2">
                <flux:badge rounded :color="$registration->status->color()">{{ $registration->status->label() }}</flux:badge>
                <flux:badge rounded color="zinc">{{ __('Jalur :path', ['path' => $registration->admissionPath?->type->label()]) }}</flux:badge>
                <flux:badge rounded color="zinc">{{ $registration->channel->label() }}</flux:badge>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button icon="printer" :href="route('admin.registrations.proof', $registration)" target="_blank">{{ __('Bukti') }}</flux:button>
            @can('resetPassword', $registration)
                <flux:button icon="key" wire:click="resetPassword" wire:confirm="{{ __('Buat kata sandi baru untuk pendaftar ini? Kata sandi lama tidak bisa dipakai lagi. Pastikan yang meminta benar orang tua/wali pendaftar.') }}">{{ __('Atur ulang kata sandi') }}</flux:button>
            @endcan
            @if ($canVerify)
                <flux:modal.trigger name="revision-form">
                    <flux:button icon="arrow-uturn-left">{{ __('Minta perbaikan') }}</flux:button>
                </flux:modal.trigger>
                @if ($registration->status !== \App\Enums\RegistrationStatus::Verified)
                    <flux:button variant="primary" icon="check-badge" wire:click="verify" wire:confirm="{{ __('Data dan berkas sudah diperiksa dan sesuai?') }}">{{ __('Verifikasi') }}</flux:button>
                @endif
            @endif
        </div>
    </div>

    @if ($newPassword)
        <flux:callout variant="warning" icon="key" :heading="__('Kata sandi baru')">
            <flux:callout.text>
                {{ __('Berikan kepada orang tua/wali. Kata sandi ini hanya ditampilkan sekali.') }}
                <span class="mt-2 block font-mono text-base">NISN: {{ $registration->user->nisn }}<br>{{ __('Kata sandi') }}: {{ $newPassword }}</span>
            </flux:callout.text>
        </flux:callout>
    @endif

    @if ($registration->verified_at)
        <flux:callout variant="success" icon="check-badge" :heading="__('Diverifikasi :date oleh :name', ['date' => $registration->verified_at->translatedFormat('d F Y H:i'), 'name' => $registration->verifier?->name])" />
    @elseif ($registration->status === \App\Enums\RegistrationStatus::NeedsRevision)
        <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('Menunggu perbaikan dari pendaftar')">
            <flux:callout.text>{{ $registration->revision_note }}</flux:callout.text>
        </flux:callout>
    @elseif (! $canVerify && auth()->user()->can('verifikasi.ubah') && $registration->isVerifiable())
        <flux:callout icon="information-circle" :heading="__('Diverifikasi oleh sekolah pilihan 1: :school', ['school' => $registration->firstChoice()?->school->name])" />
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-6 lg:col-span-2">
            <section class="rounded-card border border-zinc-200 bg-white p-5 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                <flux:heading size="lg">{{ __('Biodata') }}</flux:heading>
                <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    @foreach ([
                        __('NIK') => $applicant?->nik,
                        __('No. KK') => $applicant?->family_card_number,
                        __('Jenis kelamin') => $applicant?->gender?->label(),
                        __('Tempat, tanggal lahir') => trim(($applicant?->birth_place ?? '').', '.($applicant?->birth_date?->translatedFormat('d F Y') ?? ''), ', '),
                        __('Agama') => $applicant?->religion?->label(),
                        __('Sekolah asal') => $registration->originSchool?->name,
                        __('Alamat') => collect([$applicant?->address, $applicant?->rt ? 'RT '.$applicant->rt : null, $applicant?->rw ? 'RW '.$applicant->rw : null])->filter()->implode(', '),
                        __('Desa / kecamatan') => collect([$applicant?->village, $applicant?->district, $applicant?->regency])->filter()->implode(', '),
                        __('Nomor HP') => $applicant?->phone,
                        __('KIP / PKH') => collect([$applicant?->has_kip ? 'KIP '.$applicant->kip_number : null, $applicant?->has_pkh_kps ? 'PKH/KPS '.$applicant->pkh_kps_number : null])->filter()->implode(' · '),
                        __('Rata-rata rapor') => $registration->averageGrade() !== null ? number_format($registration->averageGrade(), 2, ',', '.') : null,
                        __('Titik lokasi') => $registration->latitude ? $registration->latitude.', '.$registration->longitude : null,
                    ] as $label => $value)
                        <div wire:key="bio-{{ $loop->index }}">
                            <dt class="text-zinc-500">{{ $label }}</dt>
                            <dd class="font-medium text-zinc-900 dark:text-white">{{ filled($value) ? $value : '–' }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($registration->guardians->isNotEmpty())
                    <div class="mt-5 grid gap-3 sm:grid-cols-3">
                        @foreach ($registration->guardians as $guardian)
                            <div wire:key="guardian-{{ $guardian->id }}" class="rounded-lg bg-zinc-50 p-3 text-sm dark:bg-zinc-900">
                                <div class="text-zinc-500">{{ $guardian->type->label() }}</div>
                                <div class="font-medium">{{ $guardian->name }}</div>
                                <div class="text-xs text-zinc-500">{{ collect([$guardian->occupation, $guardian->income, $guardian->phone])->filter()->implode(' · ') }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-card border border-zinc-200 bg-white p-5 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                <flux:heading size="lg">{{ __('Berkas') }}</flux:heading>
                <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-700">
                    @forelse ($registration->documents as $document)
                        <div wire:key="document-{{ $document->id }}" class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center">
                            <div class="min-w-0 flex-1">
                                <x-file-preview-link :href="route('registration-files.document', $document)" :is-image="$document->isImage()" class="font-medium">{{ $document->type->label() }}</x-file-preview-link>
                                <div class="text-xs text-zinc-500">{{ $document->original_name }}</div>
                            </div>
                            @if ($canVerify)
                                <flux:input size="sm" wire:model="documentNotes.{{ $document->id }}" :placeholder="__('Catatan')" class="sm:max-w-48" />
                                <flux:dropdown>
                                    <flux:button size="sm" icon-trailing="chevron-down">
                                        <flux:badge size="sm" rounded :color="$document->status->color()">{{ $document->status->label() }}</flux:badge>
                                    </flux:button>
                                    <flux:menu>
                                        @foreach (\App\Enums\DocumentStatus::cases() as $documentStatus)
                                            <flux:menu.item wire:click="setDocumentStatus({{ $document->id }}, '{{ $documentStatus->value }}')">{{ $documentStatus->label() }}</flux:menu.item>
                                        @endforeach
                                    </flux:menu>
                                </flux:dropdown>
                            @else
                                <flux:badge size="sm" rounded :color="$document->status->color()">{{ $document->status->label() }}</flux:badge>
                            @endif
                        </div>
                    @empty
                        <flux:text>{{ __('Belum ada berkas.') }}</flux:text>
                    @endforelse
                </div>
            </section>

            @if ($registration->achievements->isNotEmpty())
                <section class="rounded-card border border-zinc-200 bg-white p-5 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                    <flux:heading size="lg">{{ __('Prestasi') }}</flux:heading>
                    <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-700">
                        @foreach ($registration->achievements as $achievement)
                            <div wire:key="achievement-{{ $achievement->id }}" class="flex flex-wrap items-center gap-3 py-3">
                                <div class="min-w-0 flex-1">
                                    <x-file-preview-link :href="route('registration-files.achievement', $achievement)" :is-image="$achievement->isImage()" class="font-medium">{{ $achievement->name }}</x-file-preview-link>
                                    <div class="text-xs text-zinc-500">{{ $achievement->level->label() }} · {{ $achievement->category->label() }} · {{ __('Juara :rank', ['rank' => $achievement->rank]) }} · {{ $achievement->year }}</div>
                                </div>
                                @if ($achievement->is_approved === true)
                                    <flux:badge size="sm" rounded color="green">{{ __(':points poin', ['points' => $achievement->points]) }}</flux:badge>
                                @elseif ($achievement->is_approved === false)
                                    <flux:badge size="sm" rounded color="red">{{ __('Ditolak') }}</flux:badge>
                                @endif
                                @if ($canVerify)
                                    <flux:button size="sm" icon="check" wire:click="setAchievementApproval({{ $achievement->id }}, true)">{{ __('Sah') }}</flux:button>
                                    <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="setAchievementApproval({{ $achievement->id }}, false)">{{ __('Tolak') }}</flux:button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <div class="flex flex-col gap-6">
            <section class="rounded-card border border-zinc-200 bg-white p-5 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                <flux:heading size="lg">{{ __('Sekolah pilihan') }}</flux:heading>
                <ol class="mt-4 space-y-3">
                    @foreach ($registration->choices as $choice)
                        <li wire:key="choice-{{ $choice->id }}" class="rounded-lg bg-zinc-50 p-3 text-sm dark:bg-zinc-900">
                            <div class="font-medium text-zinc-900 dark:text-white">{{ $choice->priority }}. {{ $choice->school->name }}</div>
                            <div class="text-xs text-zinc-500">
                                {{ $choice->distanceLabel() }} · {{ $choice->in_zone ? __('dalam zona') : __('luar zona') }}
                                @if ($choice->score !== null)
                                    · {{ __('skor :score, peringkat :rank', ['score' => $choice->score, 'rank' => $choice->rank]) }}
                                @endif
                            </div>
                            @if ($choice->is_accepted)
                                <flux:badge size="sm" rounded color="green" class="mt-1">{{ __('Diterima') }}</flux:badge>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="rounded-card border border-zinc-200 bg-white p-5 shadow-card dark:border-zinc-700 dark:bg-zinc-800">
                <flux:heading size="lg">{{ __('Penilaian') }}</flux:heading>
                <flux:text class="mt-1 text-sm">{{ __('Nilai 0–100. Hanya dihitung jika bobot tes/wawancara jalur ini lebih dari 0%.') }}</flux:text>
                <form wire:submit="saveScores" class="mt-4 space-y-4">
                    <fieldset @disabled(! auth()->user()->can('assess', $registration)) class="space-y-4">
                        <flux:input wire:model="test_score" type="number" step="0.01" min="0" max="100" :label="__('Nilai tes')" />
                        <flux:input wire:model="interview_score" type="number" step="0.01" min="0" max="100" :label="__('Nilai wawancara')" />
                    </fieldset>
                    @can('assess', $registration)
                        <flux:button type="submit" variant="primary" class="w-full">{{ __('Simpan nilai') }}</flux:button>
                    @endcan
                </form>
            </section>
        </div>
    </div>

    <flux:modal name="revision-form" class="w-full max-w-lg">
        <form wire:submit="requestRevision" class="space-y-5">
            <flux:heading size="lg">{{ __('Minta perbaikan') }}</flux:heading>
            <flux:textarea wire:model="revisionNote" :label="__('Yang perlu diperbaiki')" rows="4" required />
            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Batal') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Kembalikan ke pendaftar') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
