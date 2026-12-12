<?php

use App\Models\AcademicYear;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Tahun Pelajaran')] class extends Component {
    public ?int $editingId = null;

    public string $name = '';

    public string $total_quota = '';

    public string $registration_starts_on = '';

    public string $registration_ends_on = '';

    public string $selection_starts_on = '';

    public string $selection_ends_on = '';

    public string $announcement_on = '';

    public string $re_registration_starts_on = '';

    public string $re_registration_ends_on = '';

    /**
     * @return Collection<int, AcademicYear>
     */
    #[Computed]
    public function academicYears(): Collection
    {
        return AcademicYear::query()->orderByDesc('name')->get();
    }

    #[Computed]
    public function activeYear(): ?AcademicYear
    {
        return $this->academicYears->firstWhere('is_active', true);
    }

    public function create(): void
    {
        $this->authorize('referensi.tambah');

        $this->resetForm();

        Flux::modal('academic-year-form')->show();
    }

    public function edit(int $academicYearId): void
    {
        $this->authorize('referensi.ubah');

        $academicYear = AcademicYear::findOrFail($academicYearId);

        $this->resetForm();
        $this->editingId = $academicYear->id;
        $this->name = $academicYear->name;
        $this->total_quota = (string) $academicYear->total_quota;

        foreach (array_keys(AcademicYear::SCHEDULE) as $field) {
            $this->{$field} = $academicYear->{$field}->toDateString();
        }

        Flux::modal('academic-year-form')->show();
    }

    public function save(): void
    {
        $this->authorize($this->editingId === null ? 'referensi.tambah' : 'referensi.ubah');

        $validated = $this->validate([
            'name' => ['required', 'regex:/^\d{4}\/\d{4}$/', Rule::unique(AcademicYear::class)->ignore($this->editingId)],
            'total_quota' => ['required', 'integer', 'min:1', 'max:5000'],
            'registration_starts_on' => ['required', 'date'],
            'registration_ends_on' => ['required', 'date', 'after_or_equal:registration_starts_on'],
            'selection_starts_on' => ['required', 'date', 'after_or_equal:registration_ends_on'],
            'selection_ends_on' => ['required', 'date', 'after_or_equal:selection_starts_on'],
            'announcement_on' => ['required', 'date', 'after_or_equal:selection_ends_on'],
            're_registration_starts_on' => ['required', 'date', 'after_or_equal:announcement_on'],
            're_registration_ends_on' => ['required', 'date', 'after_or_equal:re_registration_starts_on'],
        ], [
            'name.regex' => __('Format tahun pelajaran harus seperti 2027/2028.'),
        ], [
            'name' => __('tahun pelajaran'),
            'total_quota' => __('daya tampung bawaan'),
            ...array_map('mb_strtolower', AcademicYear::SCHEDULE),
        ]);

        $academicYear = $this->editingId === null
            ? new AcademicYear
            : AcademicYear::findOrFail($this->editingId);

        $academicYear->fill($validated)->save();

        if (AcademicYear::active() === null) {
            $academicYear->activate();
        }

        Flux::modal('academic-year-form')->close();
        Flux::toast(variant: 'success', text: __('Tahun pelajaran disimpan.'));

        $this->resetForm();
        unset($this->academicYears);
    }

    public function activate(int $academicYearId): void
    {
        $this->authorize('referensi.ubah');

        AcademicYear::findOrFail($academicYearId)->activate();

        Flux::toast(variant: 'success', text: __('Tahun pelajaran aktif diganti.'));

        unset($this->academicYears);
    }

    public function delete(int $academicYearId): void
    {
        $this->authorize('referensi.hapus');

        $academicYear = AcademicYear::findOrFail($academicYearId);

        if ($academicYear->is_active) {
            Flux::toast(variant: 'danger', text: __('Tahun pelajaran yang aktif tidak bisa dihapus.'));

            return;
        }

        $academicYear->delete();

        Flux::toast(variant: 'success', text: __('Tahun pelajaran dihapus.'));

        unset($this->academicYears);
    }

    protected function resetForm(): void
    {
        $this->reset();
        $this->resetValidation();
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Tahun Pelajaran') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Jadwal SPMB untuk semua sekolah dan daya tampung bawaan. Pendaftaran otomatis dibuka dan ditutup sesuai tanggal tahun yang aktif.') }}</flux:text>
        </div>

        @can('referensi.tambah')
            <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Tambah tahun') }}</flux:button>
        @endcan
    </div>

    @if ($this->activeYear)
        @php($stage = $this->activeYear->stageOn())
        <div class="rounded-card border border-zinc-200 bg-white p-5 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <flux:heading size="lg">{{ __('Jadwal :name', ['name' => $this->activeYear->name]) }}</flux:heading>
                <flux:badge color="teal" rounded>{{ $stage->label() }}</flux:badge>
            </div>

            <ol class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-7">
                @foreach (\App\Models\AcademicYear::SCHEDULE as $field => $label)
                    @php($date = $this->activeYear->{$field})
                    @php($passed = $date->isPast() && ! $date->isToday())
                    <li wire:key="schedule-{{ $field }}" class="relative border-s-2 ps-3 lg:border-s-0 lg:border-t-2 lg:ps-0 lg:pt-3 {{ $passed ? 'border-accent' : 'border-zinc-200 dark:border-zinc-700' }}">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __($label) }}</div>
                        <div class="mt-1 text-sm font-semibold {{ $date->isToday() ? 'text-accent' : 'text-zinc-900 dark:text-white' }}">
                            {{ $date->translatedFormat('d F Y') }}
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Tahun') }}</flux:table.column>
                <flux:table.column>{{ __('Daya tampung bawaan') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('Pendaftaran') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column align="end"></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->academicYears as $academicYear)
                    <flux:table.row :key="$academicYear->id">
                        <flux:table.cell class="font-medium text-zinc-900 dark:text-white">{{ $academicYear->name }}</flux:table.cell>
                        <flux:table.cell>{{ number_format($academicYear->total_quota, 0, ',', '.') }} {{ __('kursi') }}</flux:table.cell>
                        <flux:table.cell class="max-md:hidden">
                            {{ $academicYear->registration_starts_on->translatedFormat('d M Y') }} – {{ $academicYear->registration_ends_on->translatedFormat('d M Y') }}
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($academicYear->is_active)
                                <flux:badge size="sm" rounded color="teal">{{ __('Aktif') }}</flux:badge>
                            @else
                                <flux:badge size="sm" rounded color="zinc">{{ __('Tidak aktif') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            @canany(['referensi.ubah', 'referensi.hapus'])
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" :aria-label="__('Aksi')" />
                                    <flux:menu>
                                        @can('referensi.ubah')
                                            <flux:menu.item icon="pencil-square" wire:click="edit({{ $academicYear->id }})">{{ __('Ubah') }}</flux:menu.item>
                                            @unless ($academicYear->is_active)
                                                <flux:menu.item icon="check-circle" wire:click="activate({{ $academicYear->id }})" wire:confirm="{{ __('Jadikan :name tahun pelajaran aktif?', ['name' => $academicYear->name]) }}">
                                                    {{ __('Jadikan aktif') }}
                                                </flux:menu.item>
                                            @endunless
                                        @endcan
                                        @can('referensi.hapus')
                                            @unless ($academicYear->is_active)
                                                <flux:menu.item variant="danger" icon="trash" wire:click="delete({{ $academicYear->id }})" wire:confirm="{{ __('Hapus tahun pelajaran :name beserta jalurnya?', ['name' => $academicYear->name]) }}">
                                                    {{ __('Hapus') }}
                                                </flux:menu.item>
                                            @endunless
                                        @endcan
                                    </flux:menu>
                                </flux:dropdown>
                            @endcanany
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="py-10 text-center">
                            <flux:text>{{ __('Belum ada tahun pelajaran.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="academic-year-form" class="w-full max-w-2xl">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId === null ? __('Tambah tahun pelajaran') : __('Ubah tahun pelajaran') }}</flux:heading>

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="name" :label="__('Tahun pelajaran')" placeholder="2027/2028" required />
                <flux:input wire:model="total_quota" type="number" min="1" :label="__('Daya tampung bawaan per sekolah (kursi)')" :description="__('Dipakai untuk sekolah yang belum mengisi daya tampungnya sendiri.')" required />
            </div>

            <flux:separator :text="__('Jadwal')" />

            <div class="grid gap-5 sm:grid-cols-2">
                @foreach (\App\Models\AcademicYear::SCHEDULE as $field => $label)
                    <flux:input wire:model="{{ $field }}" type="date" :label="__($label)" required />
                @endforeach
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
