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
