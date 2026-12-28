<?php

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Enums\RegistrationStep;
use App\Livewire\Concerns\InteractsWithRegistrationStep;
use App\Models\AchievementPoint;
use App\Support\ApplicantFileStorage;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use InteractsWithRegistrationStep, WithFileUploads;

    public string $name = '';

    public string $level = '';

    public string $category = '';

    public string $rank = '';

    public string $year = '';

    /** @var UploadedFile|null */
    public $certificate = null;

    /**
     * @return Collection<int, \App\Models\RegistrationAchievement>
     */
    #[Computed]
    public function achievements(): Collection
    {
        return $this->registration->achievements()->latest('id')->get();
    }

    public function add(ApplicantFileStorage $storage): void
    {
        $this->authorizeEdit();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::enum(AchievementLevel::class)],
            'category' => ['required', Rule::enum(AchievementCategory::class)],
            'rank' => ['required', 'integer', 'between:1,'.AchievementPoint::MAX_RANK],
            'year' => ['required', 'integer', 'between:'.(now()->year - 3).','.now()->year],
            'certificate' => ApplicantFileStorage::rules(),
        ], attributes: [
            'name' => __('nama lomba/kegiatan'),
            'level' => __('tingkat'),
            'category' => __('kategori'),
            'rank' => __('peringkat'),
            'year' => __('tahun'),
            'certificate' => __('sertifikat'),
        ]);

        $stored = $storage->store($this->certificate, $this->registration, 'prestasi');

        $this->registration->achievements()->create([
            ...collect($validated)->except('certificate')->all(),
            'certificate_path' => $stored['path'],
        ]);

        $this->reset('name', 'level', 'category', 'rank', 'year', 'certificate');
        unset($this->achievements);

        Flux::toast(variant: 'success', text: __('Prestasi ditambahkan.'));
    }

    public function remove(int $achievementId): void
    {
        $this->authorizeEdit();

        $achievement = $this->registration->achievements()->findOrFail($achievementId);
        Storage::disk(config('spmb.disk'))->delete($achievement->certificate_path);
        $achievement->delete();

        unset($this->achievements);
    }

    public function save(): void
    {
        $this->authorizeEdit();

        if ($this->achievements->isEmpty()) {
            $this->addError('achievements', __('Tambahkan minimal satu prestasi untuk jalur Prestasi.'));

            return;
        }

        $this->continueAfter(RegistrationStep::Achievements);
    }
}; ?>

<div class="space-y-6">
    <div>
        <flux:heading size="lg">{{ __('Prestasi') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Prestasi 3 tahun terakhir. Poin dihitung setelah sertifikat diverifikasi panitia.') }}</flux:text>
    </div>

    @if ($this->achievements->isNotEmpty())
        <ul class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @foreach ($this->achievements as $achievement)
                <li wire:key="achievement-{{ $achievement->id }}" class="flex items-start justify-between gap-3 p-4">
                    <div>
                        <div class="font-medium text-zinc-900 dark:text-white">{{ $achievement->name }}</div>
                        <div class="text-sm text-zinc-500">
                            {{ __('Juara :rank', ['rank' => $achievement->rank]) }} · {{ $achievement->level->label() }} · {{ $achievement->category->label() }} · {{ $achievement->year }}
                        </div>
                        <x-file-preview-link :href="route('registration-files.achievement', $achievement)" :is-image="$achievement->isImage()" :title="$achievement->name" class="text-sm">{{ __('Lihat sertifikat') }}</x-file-preview-link>
                    </div>
                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="remove({{ $achievement->id }})" wire:confirm="{{ __('Hapus prestasi ini?') }}" :aria-label="__('Hapus')" />
                </li>
            @endforeach
        </ul>
    @endif

    <form wire:submit="add" class="space-y-5 rounded-xl border border-dashed border-zinc-300 p-4 dark:border-zinc-600">
        <flux:heading>{{ __('Tambah prestasi') }}</flux:heading>

        <flux:input wire:model="name" :label="__('Nama lomba / kegiatan')" placeholder="Olimpiade Sains Nasional" />

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:select wire:model="level" :label="__('Tingkat')" :placeholder="__('Pilih tingkat')">
                @foreach (\App\Enums\AchievementLevel::cases() as $levelOption)
                    <flux:select.option :value="$levelOption->value">{{ $levelOption->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model="category" :label="__('Kategori')" :placeholder="__('Pilih kategori')">
                @foreach (\App\Enums\AchievementCategory::cases() as $categoryOption)
                    <flux:select.option :value="$categoryOption->value">{{ $categoryOption->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div class="grid grid-cols-2 gap-5">
            <flux:input wire:model="rank" type="number" min="1" max="7" :label="__('Peringkat (juara ke-)')" />
            <flux:input wire:model="year" type="number" :label="__('Tahun')" :placeholder="now()->year" />
        </div>

        <flux:field>
            <flux:label>{{ __('Sertifikat atau piagam') }}</flux:label>
            <div class="flex flex-wrap items-center gap-3">
                <x-registration.upload-button property="certificate" />
                @if ($certificate)
                    <span class="text-sm text-zinc-600 dark:text-zinc-300">{{ $certificate->getClientOriginalName() }}</span>
                @endif
            </div>
            <flux:description>{{ __('Foto dari kamera HP atau PDF (maksimal :pdf MB).', ['pdf' => round(config('spmb.upload_max_kilobytes') / 1024, 1)]) }}</flux:description>
            <flux:error name="certificate" />
        </flux:field>

        <flux:button type="submit" icon="plus">{{ __('Tambahkan') }}</flux:button>
    </form>

    <form wire:submit="save">
        <flux:error name="achievements" />
        <x-registration.step-actions :previous="$this->previousStepUrl(\App\Enums\RegistrationStep::Achievements)" />
    </form>
</div>
