<?php

use App\Enums\SchoolStatus;
use App\Models\District;
use App\Models\School;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Profil Sekolah')] class extends Component {
    use WithFileUploads;

    #[Locked]
    public int $schoolId;

    public string $name = '';

    public string $npsn = '';

    public string $status = '';

    public string $address = '';

    public string $district = '';

    public string $regency = '';

    public string $phone = '';

    public string $email = '';

    public string $principal_name = '';

    public string $principal_nip = '';

    public string $latitude = '';

    public string $longitude = '';

    public string $zone_radius_meters = '';

    public string $capacity = '';

    /** @var list<string> Village ids in the school's zone. */
    public array $zoneVillageIds = [];

    /** @var array<string, UploadedFile|null> New images keyed by column (logo_path, stamp_path, signature_path). */
    public array $images = [];

    /**
     * School staff always edit their own school; regency staff pick one from the school list.
     */
    public function mount(?School $school = null): void
    {
        $user = auth()->user();

        if ($user->school_id !== null) {
            abort_if($school?->exists && $school->id !== $user->school_id, 403);
            $school = $user->school;
        }

        if ($school === null || ! $school->exists) {
            $this->redirectRoute('admin.schools', navigate: true);

            return;
        }

        $this->schoolId = $school->id;

        foreach ($school->getFillable() as $field) {
            if ($field === 'is_active') {
                continue;
            }

            $value = $school->{$field};
            $this->{$field} = $value instanceof BackedEnum ? $value->value : (string) $value;
        }

        $this->zoneVillageIds = $school->zoneVillages()->pluck('villages.id')->map(fn (int $id): string => (string) $id)->all();
    }

    #[Computed]
    public function profile(): School
    {
        return School::findOrFail($this->schoolId);
    }

    /**
     * Kecamatan with their villages, for picking the zone.
     *
     * @return Collection<int, District>
     */
    #[Computed]
    public function districts(): Collection
    {
        return District::query()->with('villages')->orderBy('name')->get();
    }

    public function save(): void
    {
        $this->authorize('pengaturan.ubah');
        abort_unless(auth()->user()->canAccessSchool($this->schoolId), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'npsn' => ['required', 'digits:8', Rule::unique(School::class)->ignore($this->schoolId)],
            'status' => ['required', Rule::enum(SchoolStatus::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'regency' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'principal_name' => ['nullable', 'string', 'max:255'],
            'principal_nip' => ['nullable', 'digits:18'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'zone_radius_meters' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'zoneVillageIds' => ['array'],
            'zoneVillageIds.*' => ['integer', Rule::exists('villages', 'id')],
            'images.*' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
        ], attributes: [
            'name' => __('nama sekolah'),
            'principal_name' => __('nama kepala sekolah'),
            'principal_nip' => __('NIP kepala sekolah'),
            'zone_radius_meters' => __('radius zonasi'),
            'capacity' => __('daya tampung'),
            'images.*' => __('gambar'),
        ]);

        $profile = $this->profile;
        $profile->fill(array_map(
            fn (mixed $value): mixed => $value === '' ? null : $value,
            array_intersect_key($validated, array_flip(array_diff($profile->getFillable(), ['is_active']))),
        ));

        $disk = Storage::disk(config('spmb.disk'));

        foreach (array_keys(School::IMAGES) as $column) {
            $upload = $this->images[$column] ?? null;

            if ($upload instanceof UploadedFile) {
                $previous = $profile->{$column};
                $profile->{$column} = $upload->store("sekolah/{$profile->id}", config('spmb.disk'));

                if ($previous !== null) {
                    $disk->delete($previous);
                }
            }
        }

        $profile->save();
        $profile->zoneVillages()->sync(array_map('intval', $validated['zoneVillageIds']));

        $this->reset('images');
        unset($this->profile);

        Flux::toast(variant: 'success', text: __('Profil sekolah disimpan.'));
    }
}; ?>

<div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Profil Sekolah') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Identitas, daya tampung, dan zonasi sekolah. Dipakai di kop bukti pendaftaran, seleksi, dan pengumuman.') }}</flux:text>
        </div>

        @if (auth()->user()->school_id === null)
            <flux:button variant="ghost" icon="arrow-left" :href="route('admin.schools')" wire:navigate>{{ __('Daftar sekolah') }}</flux:button>
        @endif
    </div>

    @php($canUpdate = auth()->user()->can('pengaturan.ubah'))
    @php($profile = $this->profile)

    <form wire:submit="save" class="flex flex-col gap-6">
        <fieldset @disabled(! $canUpdate) class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Identitas') }}</flux:heading>

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="name" :label="__('Nama sekolah')" required class="sm:col-span-2" />
                <flux:input wire:model="npsn" :label="__('NPSN')" maxlength="8" inputmode="numeric" class:input="font-mono" required />
                <flux:select wire:model="status" :label="__('Status')" required>
                    @foreach (\App\Enums\SchoolStatus::cases() as $statusOption)
                        <flux:select.option :value="$statusOption->value">{{ $statusOption->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="address" :label="__('Alamat')" class="sm:col-span-2" />
                <flux:select wire:model="district" :label="__('Kecamatan')" :placeholder="__('Pilih kecamatan')">
                    @foreach ($this->districts as $districtOption)
                        <flux:select.option :value="$districtOption->name">{{ $districtOption->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="regency" :label="__('Kabupaten')" />
                <flux:input wire:model="phone" :label="__('Telepon')" />
                <flux:input wire:model="email" type="email" :label="__('Email')" />
            </div>
        </fieldset>

        <fieldset @disabled(! $canUpdate) class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Kepala sekolah') }}</flux:heading>

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="principal_name" :label="__('Nama kepala sekolah')" />
                <flux:input wire:model="principal_nip" :label="__('NIP')" maxlength="18" inputmode="numeric" class:input="font-mono" />
            </div>
        </fieldset>

        <fieldset @disabled(! $canUpdate) class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Daya tampung, lokasi, dan zonasi') }}</flux:heading>
            <flux:text class="mt-1">
                {{ __('Kuota tiap jalur = daya tampung × persentase jalur. Kosongkan daya tampung untuk memakai bawaan tahun pelajaran (:default kursi).', ['default' => \App\Models\AcademicYear::active()?->total_quota ?? '-']) }}
            </flux:text>

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="capacity" type="number" min="1" :label="__('Daya tampung (kursi)')" />
                <flux:input wire:model="zone_radius_meters" type="number" min="0" :label="__('Radius zonasi').' (m)'" :description="__('Opsional. Rumah dalam radius ini dianggap masuk zona.')" />
                <flux:input wire:model="latitude" :label="__('Lintang (latitude)')" placeholder="0.4925" class:input="font-mono" />
                <flux:input wire:model="longitude" :label="__('Bujur (longitude)')" placeholder="117.8450" class:input="font-mono" />
            </div>

            @if ($profile->latitude && $profile->longitude)
                <flux:link class="mt-3 inline-block text-sm" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat={{ $profile->latitude }}&mlon={{ $profile->longitude }}#map=17/{{ $profile->latitude }}/{{ $profile->longitude }}">
                    {{ __('Lihat titik di OpenStreetMap') }}
                </flux:link>
            @endif

            <div class="mt-6">
                <flux:label>{{ __('Desa/kelurahan dalam zona sekolah') }}</flux:label>
                <flux:text class="mt-1 text-sm">{{ __('Pendaftar jalur Domisili yang desanya (sesuai KK) tercantum di sini didahulukan dalam seleksi.') }}</flux:text>

                @if ($this->districts->sum(fn ($district) => $district->villages->count()) === 0)
                    <flux:callout class="mt-3" icon="information-circle" :heading="__('Data desa belum diisi')">
                        <flux:callout.text>{{ __('Admin Dinas mengisi data desa di menu Referensi → Wilayah.') }}</flux:callout.text>
                    </flux:callout>
                @else
                    <div class="mt-3 max-h-96 space-y-4 overflow-y-auto rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        @foreach ($this->districts as $districtOption)
                            @if ($districtOption->villages->isNotEmpty())
                                <div wire:key="zone-district-{{ $districtOption->id }}">
                                    <div class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ $districtOption->name }}</div>
                                    <div class="mt-2 grid gap-2 sm:grid-cols-3">
                                        @foreach ($districtOption->villages as $village)
                                            <flux:checkbox wire:key="zone-village-{{ $village->id }}" wire:model="zoneVillageIds" :value="(string) $village->id" :label="$village->name" />
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </fieldset>

        <fieldset @disabled(! $canUpdate) class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
            <flux:heading size="lg">{{ __('Logo, stempel, dan tanda tangan') }}</flux:heading>
            <flux:text class="mt-1">{{ __('PNG/JPG/WEBP, maksimal 1 MB. Stempel dan tanda tangan sebaiknya berlatar transparan (PNG).') }}</flux:text>

            <div class="mt-5 grid gap-5 sm:grid-cols-3">
                @foreach (\App\Models\School::IMAGES as $column => $label)
                    <div wire:key="image-{{ $column }}" class="flex flex-col gap-3">
                        <div class="flex h-28 items-center justify-center rounded-lg border border-dashed border-zinc-300 bg-zinc-50 p-2 dark:border-zinc-600 dark:bg-zinc-900">
                            @if (isset($images[$column]) && $images[$column]?->isPreviewable())
                                <img src="{{ $images[$column]->temporaryUrl() }}" alt="{{ __($label) }}" class="max-h-full max-w-full object-contain">
                            @elseif ($profile->{$column})
                                <img src="{{ route('school-image', ['school' => $profile, 'image' => $column]) }}?v={{ $profile->updated_at?->timestamp }}" alt="{{ __($label) }}" class="max-h-full max-w-full object-contain">
                            @else
                                <flux:text class="text-xs">{{ __('Belum ada') }}</flux:text>
                            @endif
                        </div>
                        <flux:input type="file" wire:model="images.{{ $column }}" :label="__($label)" accept="image/png,image/jpeg,image/webp" />
                    </div>
                @endforeach
            </div>
        </fieldset>

        @if ($canUpdate)
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" icon="check">{{ __('Simpan') }}</flux:button>
            </div>
        @endif
    </form>
</div>
