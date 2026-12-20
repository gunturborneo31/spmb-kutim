<?php

use App\Enums\DocumentType;
use App\Enums\RegistrationStep;
use App\Livewire\Concerns\InteractsWithRegistrationStep;
use App\Models\AdmissionPath;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    use InteractsWithRegistrationStep;

    public string $admission_path_id = '';

    public function mount(): void
    {
        $this->admission_path_id = (string) $this->registration->admission_path_id;
    }

    /**
     * @return Collection<int, AdmissionPath>
     */
    #[Computed]
    public function paths(): Collection
    {
        return $this->registration->academicYear->paths()->where('is_active', true)->get();
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $validated = $this->validate([
            'admission_path_id' => ['required', Rule::in($this->paths->modelKeys())],
        ], ['admission_path_id.required' => __('Pilih salah satu jalur pendaftaran.')]);

        $this->registration->update(['admission_path_id' => (int) $validated['admission_path_id']]);

        $this->continueAfter(RegistrationStep::Path);
    }
}; ?>

<form wire:submit="save">
    <flux:heading size="lg">{{ __('Pilih jalur pendaftaran') }}</flux:heading>
    <flux:text class="mt-1">{{ __('Jalur bisa diganti selama formulir belum dikirim. Pastikan Anda memenuhi syaratnya.') }}</flux:text>

    @php($pathIdsByType = $this->paths->mapWithKeys(fn ($path) => [$path->type->value => (string) $path->id]))
    {{-- Client-side helper: three yes/no questions point to a path; the applicant still chooses. --}}
    <details class="group mt-5 rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-900/40"
             x-data="{
                 aid: null, transfer: null, award: null,
                 ids: @js($pathIdsByType),
                 get suggestion() {
                     if (this.aid === null || this.transfer === null || this.award === null) return null;
                     const order = [this.aid && 'afirmasi', this.transfer && 'perpindahan', this.award && 'prestasi', 'domisili'];
                     return order.find((type) => type && this.ids[type]) ?? null;
                 },
             }">
        <summary class="flex min-h-8 cursor-pointer list-none items-center gap-2 font-medium text-zinc-900 dark:text-white">
            <flux:icon.question-mark-circle variant="mini" class="size-5 text-accent" />
            {{ __('Bingung memilih? Jawab 3 pertanyaan ini') }}
            <flux:icon.chevron-down variant="mini" class="ms-auto size-4 transition group-open:rotate-180" />
        </summary>

        <div class="mt-4 space-y-4 text-sm">
            @foreach ([
                'aid' => __('Apakah keluarga memiliki kartu KIP, PKH, atau KKS?'),
                'transfer' => __('Apakah orang tua/wali pindah tugas kerja dan punya surat penugasannya?'),
                'award' => __('Apakah anak punya sertifikat juara lomba dalam 3 tahun terakhir?'),
            ] as $answer => $question)
                <fieldset class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <legend class="mb-1 w-full font-medium text-zinc-800 dark:text-zinc-200">{{ $question }}</legend>
                    <label class="inline-flex min-h-11 items-center gap-2"><input type="radio" name="helper-{{ $answer }}" class="size-5 accent-[var(--color-accent)]" x-on:change="{{ $answer }} = true"> {{ __('Ya') }}</label>
                    <label class="inline-flex min-h-11 items-center gap-2"><input type="radio" name="helper-{{ $answer }}" class="size-5 accent-[var(--color-accent)]" x-on:change="{{ $answer }} = false"> {{ __('Tidak') }}</label>
                </fieldset>
            @endforeach

            <div x-show="suggestion" x-cloak class="flex flex-wrap items-center gap-3 rounded-lg bg-accent/10 p-3">
                <p class="min-w-0 flex-1">
                    {{ __('Saran kami:') }} <span class="font-semibold" x-text="'Jalur ' + (suggestion ? suggestion.charAt(0).toUpperCase() + suggestion.slice(1) : '')"></span>.
                    {{ __('Jalur Domisili selalu bisa dipilih semua calon siswa.') }}
                </p>
                <button type="button" class="min-h-11 rounded-lg bg-accent px-4 font-semibold text-accent-foreground hover:bg-accent-hover"
                        x-on:click="$wire.set('admission_path_id', ids[suggestion])">{{ __('Pilih jalur ini') }}</button>
            </div>
        </div>
    </details>

    <div class="mt-6 grid gap-4 sm:grid-cols-2" role="radiogroup" aria-label="{{ __('Jalur pendaftaran') }}">
        @foreach ($this->paths as $path)
            <label wire:key="path-option-{{ $path->id }}"
                   @class([
                       'flex cursor-pointer flex-col gap-3 rounded-xl border-2 p-4 transition',
                       'border-accent bg-accent/5' => $admission_path_id === (string) $path->id,
                       'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700' => $admission_path_id !== (string) $path->id,
                   ])>
                <div class="flex items-center gap-3">
                    <input type="radio" wire:model.live="admission_path_id" value="{{ $path->id }}" class="size-5 accent-[var(--color-accent)]">
                    <span class="size-2.5 rounded-full {{ $path->type->colorClass() }}"></span>
                    <span class="font-semibold text-zinc-900 dark:text-white">{{ __('Jalur :name', ['name' => $path->type->label()]) }}</span>
                    <span class="ms-auto text-sm text-zinc-500">{{ __(':percent% kursi tiap sekolah', ['percent' => $path->percentage]) }}</span>
                </div>
                <p class="ps-8 text-sm text-zinc-700 dark:text-zinc-300">{{ $path->type->description() }}</p>
                <ul class="list-disc space-y-0.5 ps-9 text-sm text-zinc-600 dark:text-zinc-300">
                    @foreach (DocumentType::requiredFor($path->type) as $documentType)
                        @if (! in_array($documentType, [DocumentType::FamilyCard, DocumentType::BirthCertificate, DocumentType::Photo, DocumentType::Report], true))
                            <li>{{ __('Wajib: :document', ['document' => $documentType->label()]) }}</li>
                        @endif
                    @endforeach
                    @if ($path->type === \App\Enums\PathType::Achievement)
                        <li>{{ __('Wajib: minimal satu sertifikat prestasi') }}</li>
                    @endif
                    <li>{{ __('Penilaian: :formula', ['formula' => collect(\App\Models\AdmissionPath::WEIGHTS)->filter(fn ($label, $field) => $path->{$field} > 0)->map(fn ($label, $field) => mb_strtolower($label).' '.$path->{$field}.'%')->implode(', ')]) }}</li>
                </ul>
            </label>
        @endforeach
    </div>

    <flux:error name="admission_path_id" class="mt-3" />

    <x-registration.step-actions :previous="null" />
</form>
