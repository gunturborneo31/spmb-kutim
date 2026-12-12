<?php

use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

/**
 * Read-only audit trail. Entries can't be edited or deleted from the UI.
 */
new #[Title('Log Aktivitas')] class extends Component {
    use WithPagination;

    #[Url(as: 'cari')]
    public string $search = '';

    #[Url(as: 'kategori')]
    public string $logName = '';

    public ?int $selectedActivityId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedLogName(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, Activity>
     */
    #[Computed]
    public function activities(): LengthAwarePaginator
    {
        return Activity::query()
            ->with('causer')
            ->when($this->search !== '', fn ($query) => $query->where('description', 'like', "%{$this->search}%"))
            ->when($this->logName !== '', fn ($query) => $query->where('log_name', $this->logName))
            ->latest('id')
            ->paginate(20);
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function logNames(): array
    {
        return Activity::query()->distinct()->orderBy('log_name')->pluck('log_name')->filter()->values()->all();
    }

    #[Computed]
    public function selectedActivity(): ?Activity
    {
        return $this->selectedActivityId === null ? null : Activity::with('causer')->find($this->selectedActivityId);
    }

    public function show(int $activityId): void
    {
        $this->selectedActivityId = $activityId;

        Flux::modal('activity-detail')->show();
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('Log Aktivitas') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Semua perubahan data oleh pengguna tercatat di sini dan tidak bisa dihapus.') }}</flux:text>
    </div>

    <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Cari aktivitas')" class="sm:max-w-sm" />

            <flux:select wire:model.live="logName" class="sm:max-w-48">
                <flux:select.option value="">{{ __('Semua kategori') }}</flux:select.option>
                @foreach ($this->logNames as $name)
                    <flux:select.option :value="$name">{{ str($name)->headline() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <flux:table :paginate="$this->activities">
            <flux:table.columns>
                <flux:table.column>{{ __('Waktu') }}</flux:table.column>
                <flux:table.column>{{ __('Pengguna') }}</flux:table.column>
                <flux:table.column>{{ __('Aktivitas') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('Data') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('IP') }}</flux:table.column>
                <flux:table.column align="end"></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->activities as $activity)
                    <flux:table.row :key="$activity->id">
                        <flux:table.cell class="text-sm">{{ $activity->created_at->translatedFormat('d M Y H:i') }}</flux:table.cell>
                        <flux:table.cell>{{ $activity->causer?->name ?? __('Sistem') }}</flux:table.cell>
                        <flux:table.cell class="font-medium text-zinc-900 dark:text-white">{{ $activity->description }}</flux:table.cell>
                        <flux:table.cell class="max-md:hidden">
                            @if ($activity->subject_type)
                                {{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="font-mono text-xs max-md:hidden">{{ $activity->properties?->get('ip') }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:button variant="ghost" size="sm" icon="eye" wire:click="show({{ $activity->id }})" :aria-label="__('Lihat detail')" />
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="py-10 text-center">
                            <flux:text>{{ __('Belum ada aktivitas yang tercatat.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="activity-detail" class="w-full max-w-2xl">
        @if ($this->selectedActivity)
            <div class="space-y-4">
                <div>
                    <flux:heading size="lg">{{ $this->selectedActivity->description }}</flux:heading>
                    <flux:text class="mt-1">
                        {{ $this->selectedActivity->causer?->name ?? __('Sistem') }} ·
                        {{ $this->selectedActivity->created_at->translatedFormat('d F Y H:i:s') }}
                    </flux:text>
                </div>

                @php($changes = $this->selectedActivity->attribute_changes)
                @if ($changes && ($changes->get('old') || $changes->get('attributes')))
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <flux:heading size="sm">{{ __('Sebelum') }}</flux:heading>
                            <pre class="mt-2 overflow-x-auto rounded-lg bg-zinc-100 p-3 font-mono text-xs dark:bg-zinc-900">{{ json_encode($changes->get('old', []), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </div>
                        <div>
                            <flux:heading size="sm">{{ __('Sesudah') }}</flux:heading>
                            <pre class="mt-2 overflow-x-auto rounded-lg bg-zinc-100 p-3 font-mono text-xs dark:bg-zinc-900">{{ json_encode($changes->get('attributes', []), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </div>
                    </div>
                @endif

                @if ($this->selectedActivity->properties?->except('ip')->isNotEmpty())
                    <div>
                        <flux:heading size="sm">{{ __('Keterangan') }}</flux:heading>
                        <pre class="mt-2 overflow-x-auto rounded-lg bg-zinc-100 p-3 font-mono text-xs dark:bg-zinc-900">{{ json_encode($this->selectedActivity->properties->except('ip'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                @endif
            </div>
        @endif
    </flux:modal>
</div>
