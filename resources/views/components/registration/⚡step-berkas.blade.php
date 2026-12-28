<?php

use App\Enums\DocumentType;
use App\Enums\RegistrationStep;
use App\Livewire\Concerns\InteractsWithRegistrationStep;
use App\Support\ApplicantFileStorage;
use Flux\Flux;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use InteractsWithRegistrationStep, WithFileUploads;

    /** @var array<string, UploadedFile|null> Pending uploads keyed by document type value. */
    public array $uploads = [];

    /**
     * Uploaded documents keyed by type value.
     *
     * @return Collection<string, \App\Models\RegistrationDocument>
     */
    #[Computed]
    public function documents(): Collection
    {
        return $this->registration->documents()->get()->keyBy(fn ($document) => $document->type->value);
    }

    /**
     * Each file is saved as soon as it finishes uploading.
     */
    public function updatedUploads(mixed $file, string $type): void
    {
        $this->authorizeEdit();

        $documentType = DocumentType::tryFrom($type);
        abort_if($documentType === null || ! in_array($documentType, DocumentType::forPath($this->registration->pathType()), true), 422);

        $this->validate([
            "uploads.{$type}" => ApplicantFileStorage::rules(),
        ], attributes: ["uploads.{$type}" => $documentType->label()]);

        $stored = app(ApplicantFileStorage::class)->store($this->uploads[$type], $this->registration, 'berkas');

        $previous = $this->documents->get($type);

        if ($previous !== null) {
            Storage::disk(config('spmb.disk'))->delete($previous->path);
            $previous->delete();
        }

        $this->registration->documents()->create(['type' => $documentType, ...$stored]);

        unset($this->uploads[$type], $this->documents);

        Flux::toast(variant: 'success', text: __(':document tersimpan.', ['document' => $documentType->label()]));
    }

    public function remove(string $type): void
    {
        $this->authorizeEdit();

        $document = $this->documents->get($type);

        if ($document !== null) {
            Storage::disk(config('spmb.disk'))->delete($document->path);
            $document->delete();
        }

        unset($this->documents);
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $this->continueAfter(RegistrationStep::Documents);
    }
}; ?>

<form wire:submit="save" class="space-y-6">
    <div>
        <flux:heading size="lg">{{ __('Unggah berkas') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Boleh foto langsung dari kamera HP atau file PDF (maksimal :pdf MB). Foto otomatis diperkecil sebelum dikirim, jadi hemat kuota. Berkas tersimpan begitu selesai diunggah.', ['pdf' => round(config('spmb.upload_max_kilobytes') / 1024, 1)]) }}</flux:text>
    </div>

    <x-registration.photo-tips />

    @php($required = \App\Enums\DocumentType::requiredFor($registration->pathType()))

    <ul class="space-y-3">
        @foreach (\App\Enums\DocumentType::forPath($registration->pathType()) as $documentType)
            @php($document = $this->documents->get($documentType->value))
            <li wire:key="document-{{ $documentType->value }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium text-zinc-900 dark:text-white">{{ $documentType->label() }}</span>
                            @if (in_array($documentType, $required, true))
                                <flux:badge size="sm" rounded color="red">{{ __('Wajib') }}</flux:badge>
                            @else
                                <flux:badge size="sm" rounded color="zinc">{{ __('Opsional') }}</flux:badge>
                            @endif
                            @if ($document)
                                <flux:badge size="sm" rounded :color="$document->status->color()">{{ $document->status->label() }}</flux:badge>
                            @endif
                        </div>
                        @if ($documentType->hint())
                            <flux:text class="mt-1 text-sm">{{ $documentType->hint() }}</flux:text>
                        @endif
                        @if ($document)
                            <div class="mt-2 flex flex-wrap items-center gap-3 text-sm">
                                <x-file-preview-link :href="route('registration-files.document', $document)" :is-image="$document->isImage()" :title="$documentType->label()">{{ $document->original_name }}</x-file-preview-link>
                                <span class="text-zinc-500">{{ number_format($document->size / 1024, 0, ',', '.') }} KB</span>
                                @if ($document->note)
                                    <span class="text-warning">{{ $document->note }}</span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <x-registration.upload-button :property="'uploads.'.$documentType->value" :label="$document ? __('Ganti') : __('Foto / pilih file')" />
                        @if ($document)
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="remove('{{ $documentType->value }}')" wire:confirm="{{ __('Hapus berkas ini?') }}" :aria-label="__('Hapus')" />
                        @endif
                    </div>
                </div>

                <flux:error name="uploads.{{ $documentType->value }}" />
            </li>
        @endforeach
    </ul>

    <x-registration.step-actions :previous="$this->previousStepUrl(\App\Enums\RegistrationStep::Documents)" />
</form>
