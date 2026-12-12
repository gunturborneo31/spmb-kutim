<?php

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Models\AchievementPoint;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Poin Prestasi')] class extends Component {
    #[Url(as: 'kategori')]
    public string $categoryFilter = '';

    public ?int $editingId = null;

    public string $level = '';

    public string $category = '';

    public string $rank = '';

    public string $points = '';

    /**
     * @return Collection<int, AchievementPoint>
     */
    #[Computed]
    public function achievementPoints(): Collection
    {
        $levelOrder = array_map(fn (AchievementLevel $level): string => $level->value, AchievementLevel::cases());

        return AchievementPoint::query()
            ->when(AchievementCategory::tryFrom($this->categoryFilter), fn ($query, AchievementCategory $category) => $query->where('category', $category))
            ->get()
            ->sortBy(fn (AchievementPoint $point): string => sprintf(
                '%02d-%s-%02d',
                array_search($point->level->value, $levelOrder, true),
                $point->category->value,
                $point->rank,
            ))
            ->values();
    }

    public function create(): void
    {
        $this->authorize('referensi.tambah');

        $this->resetForm();

        Flux::modal('achievement-point-form')->show();
    }

    public function edit(int $achievementPointId): void
    {
        $this->authorize('referensi.ubah');

        $achievementPoint = AchievementPoint::findOrFail($achievementPointId);

        $this->resetForm();
        $this->editingId = $achievementPoint->id;
        $this->level = $achievementPoint->level->value;
        $this->category = $achievementPoint->category->value;
        $this->rank = (string) $achievementPoint->rank;
        $this->points = (string) $achievementPoint->points;

        Flux::modal('achievement-point-form')->show();
    }

    public function save(): void
    {
        $this->authorize($this->editingId === null ? 'referensi.tambah' : 'referensi.ubah');

        $validated = $this->validate([
            'level' => ['required', Rule::enum(AchievementLevel::class)],
            'category' => ['required', Rule::enum(AchievementCategory::class)],
            'rank' => [
                'required', 'integer', 'min:1', 'max:'.AchievementPoint::MAX_RANK,
                Rule::unique(AchievementPoint::class)
                    ->where('level', $this->level)
                    ->where('category', $this->category)
                    ->ignore($this->editingId),
            ],
            'points' => ['required', 'integer', 'min:0', 'max:1000'],
        ], [
            'rank.unique' => __('Poin untuk tingkat, kategori, dan peringkat ini sudah ada.'),
        ], [
            'level' => __('tingkat'),
            'category' => __('kategori'),
            'rank' => __('peringkat'),
            'points' => __('poin'),
        ]);

        $achievementPoint = $this->editingId === null ? new AchievementPoint : AchievementPoint::findOrFail($this->editingId);
        $achievementPoint->fill($validated)->save();

        Flux::modal('achievement-point-form')->close();
        Flux::toast(variant: 'success', text: __('Poin prestasi disimpan.'));

        $this->resetForm();
        unset($this->achievementPoints);
    }

    public function delete(int $achievementPointId): void
    {
        $this->authorize('referensi.hapus');

        AchievementPoint::findOrFail($achievementPointId)->delete();

        Flux::toast(variant: 'success', text: __('Poin prestasi dihapus.'));

        unset($this->achievementPoints);
    }

    protected function resetForm(): void
    {
        $this->reset('editingId', 'level', 'category', 'rank', 'points');
        $this->resetValidation();
    }
}; ?>

<div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Poin Prestasi') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Poin dihitung setelah verifikator menyetujui sertifikat prestasi pendaftar.') }}</flux:text>
        </div>

        <div class="flex gap-2">
            <flux:select wire:model.live="categoryFilter" class="sm:max-w-48" :aria-label="__('Kategori')">
                <flux:select.option value="">{{ __('Semua kategori') }}</flux:select.option>
                @foreach (\App\Enums\AchievementCategory::cases() as $categoryOption)
                    <flux:select.option :value="$categoryOption->value">{{ $categoryOption->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            @can('referensi.tambah')
                <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Tambah') }}</flux:button>
            @endcan
        </div>
    </div>

    <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Tingkat') }}</flux:table.column>
                <flux:table.column>{{ __('Kategori') }}</flux:table.column>
                <flux:table.column>{{ __('Peringkat') }}</flux:table.column>
                <flux:table.column>{{ __('Poin') }}</flux:table.column>
                <flux:table.column align="end"></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->achievementPoints as $achievementPoint)
                    <flux:table.row :key="$achievementPoint->id">
                        <flux:table.cell class="font-medium text-zinc-900 dark:text-white">{{ $achievementPoint->level->label() }}</flux:table.cell>
                        <flux:table.cell>{{ $achievementPoint->category->label() }}</flux:table.cell>
                        <flux:table.cell>{{ __('Juara :rank', ['rank' => $achievementPoint->rank]) }}</flux:table.cell>
                        <flux:table.cell>{{ $achievementPoint->points }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-1">
                                @can('referensi.ubah')
                                    <flux:button variant="ghost" size="sm" icon="pencil-square" wire:click="edit({{ $achievementPoint->id }})" :aria-label="__('Ubah')" />
                                @endcan
                                @can('referensi.hapus')
                                    <flux:button variant="ghost" size="sm" icon="trash" wire:click="delete({{ $achievementPoint->id }})" wire:confirm="{{ __('Hapus poin prestasi ini?') }}" :aria-label="__('Hapus')" />
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="py-10 text-center">
                            <flux:text>{{ __('Belum ada poin prestasi.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="achievement-point-form" class="w-full max-w-md">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId === null ? __('Tambah poin prestasi') : __('Ubah poin prestasi') }}</flux:heading>

            <flux:select wire:model="level" :label="__('Tingkat')" :placeholder="__('Pilih tingkat')" required>
                @foreach (\App\Enums\AchievementLevel::cases() as $levelOption)
                    <flux:select.option :value="$levelOption->value">{{ $levelOption->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="category" :label="__('Kategori')" :placeholder="__('Pilih kategori')" required>
                @foreach (\App\Enums\AchievementCategory::cases() as $categoryOption)
                    <flux:select.option :value="$categoryOption->value">{{ $categoryOption->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="rank" type="number" min="1" :max="\App\Models\AchievementPoint::MAX_RANK" :label="__('Peringkat (1–7)')" required />
                <flux:input wire:model="points" type="number" min="0" :label="__('Poin')" required />
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Batal') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Simpan') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
