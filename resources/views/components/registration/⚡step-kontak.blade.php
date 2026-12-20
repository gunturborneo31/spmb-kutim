<?php

use App\Enums\RegistrationStep;
use App\Livewire\Concerns\InteractsWithRegistrationStep;
use App\Models\District;
use App\Models\Village;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    use InteractsWithRegistrationStep;

    public string $address = '';

    public string $rt = '';

    public string $rw = '';

    public string $village = '';

    public string $village_id = '';

    public string $district = '';

    public string $regency = '';

    public string $postal_code = '';

    public string $phone = '';

    public string $email = '';

    public string $latitude = '';

    public string $longitude = '';

    public function mount(): void
    {
        $applicant = $this->registration->applicant;

        foreach (['address', 'rt', 'rw', 'village', 'district', 'regency', 'postal_code', 'phone', 'email'] as $field) {
            $this->{$field} = (string) $applicant?->{$field};
        }

        $this->village_id = (string) $applicant?->village_id;
        $this->regency = $this->regency ?: config('spmb.regency');
        $this->latitude = (string) $this->registration->latitude;
        $this->longitude = (string) $this->registration->longitude;
    }

    /**
     * @return Collection<int, District>
     */
    #[Computed]
    public function districts(): Collection
    {
        return District::query()->orderBy('name')->get();
    }

    /**
     * Villages of the chosen kecamatan, when the master data has them.
     *
     * @return Collection<int, Village>
     */
    #[Computed]
    public function villageOptions(): Collection
    {
        return Village::query()
            ->whereHas('district', fn ($query) => $query->where('name', $this->district))
            ->orderBy('name')
            ->get();
    }

    /**
     * Chosen schools with a location, shown on the map for reference.
     *
     * @return list<array{name: string, latitude: float, longitude: float, radius: int|null}>
     */
    #[Computed]
    public function mapSchools(): array
    {
        return $this->registration->choices()->with('school')->get()
            ->filter(fn ($choice) => $choice->school->hasLocation())
            ->map(fn ($choice) => [
                'name' => $choice->school->name,
                'latitude' => (float) $choice->school->latitude,
                'longitude' => (float) $choice->school->longitude,
                'radius' => $choice->school->zone_radius_meters,
            ])
            ->values()
            ->all();
    }

    public function updatedDistrict(): void
    {
        $this->village_id = '';
        unset($this->villageOptions);
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $validated = $this->validate([
            'address' => ['required', 'string', 'max:255'],
            'rt' => ['nullable', 'digits_between:1,3'],
            'rw' => ['nullable', 'digits_between:1,3'],
            'village_id' => [$this->villageOptions->isNotEmpty() ? 'required' : 'nullable', Rule::in($this->villageOptions->modelKeys())],
            'village' => [$this->villageOptions->isNotEmpty() ? 'nullable' : 'required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'regency' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'digits:5'],
            'phone' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'latitude.required' => __('Pilih titik lokasi rumah di peta.'),
            'longitude.required' => __('Pilih titik lokasi rumah di peta.'),
        ], [
            'address' => __('alamat'),
            'village' => __('desa/kelurahan'),
            'village_id' => __('desa/kelurahan'),
            'district' => __('kecamatan'),
            'regency' => __('kabupaten'),
            'postal_code' => __('kode pos'),
            'phone' => __('nomor HP'),
        ]);

        $village = $this->villageOptions->firstWhere('id', (int) $validated['village_id']);

        $this->registration->applicant->update($this->nullIfBlank([
            ...collect($validated)->except(['latitude', 'longitude', 'village_id'])->all(),
            'village' => $village?->name ?? $validated['village'],
            'village_id' => $village?->id,
        ]));

        $this->registration->setLocation((float) $validated['latitude'], (float) $validated['longitude']);

        $this->continueAfter(RegistrationStep::Contact);
    }
}; ?>

<form wire:submit="save" class="space-y-6">
    <div>
        <flux:heading size="lg">{{ __('Alamat & kontak') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Isi sesuai alamat di Kartu Keluarga. Desa/kelurahan menentukan zona sekolah; jarak ke sekolah dihitung dari titik yang Anda pilih di peta.') }}</flux:text>
    </div>

    <flux:input wire:model="address" :label="__('Alamat (jalan, gang, nomor rumah)')" required />

    <div class="grid grid-cols-2 gap-5 sm:grid-cols-4">
        <flux:input wire:model="rt" :label="__('RT')" inputmode="numeric" maxlength="3" />
        <flux:input wire:model="rw" :label="__('RW')" inputmode="numeric" maxlength="3" />
        <flux:input wire:model="postal_code" :label="__('Kode pos')" inputmode="numeric" maxlength="5" class="col-span-2" />
    </div>

    <div class="grid gap-5 sm:grid-cols-3">
        <flux:input wire:model.live.blur="regency" :label="__('Kabupaten')" required />
        @if ($regency === config('spmb.regency'))
            <flux:select wire:model.live="district" :label="__('Kecamatan')" :placeholder="__('Pilih kecamatan')" required>
                @foreach ($this->districts as $districtOption)
                    <flux:select.option :value="$districtOption->name">{{ $districtOption->name }}</flux:select.option>
                @endforeach
            </flux:select>
        @else
            <flux:input wire:model="district" :label="__('Kecamatan')" required />
        @endif
        @if ($this->villageOptions->isNotEmpty())
            <flux:select wire:model="village_id" :label="__('Desa/Kelurahan')" :placeholder="__('Pilih desa/kelurahan')" required>
                @foreach ($this->villageOptions as $villageOption)
                    <flux:select.option :value="$villageOption->id">{{ $villageOption->name }}</flux:select.option>
                @endforeach
            </flux:select>
        @else
            <flux:input wire:model="village" :label="__('Desa/Kelurahan')" required />
        @endif
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <flux:input wire:model="phone" type="tel" :label="__('Nomor HP / WhatsApp')" required />
        <flux:input wire:model="email" type="email" :label="__('Email')" />
    </div>

    <div>
        <flux:label>{{ __('Titik lokasi rumah') }}</flux:label>
        <flux:text class="mt-1 text-sm">{{ __('Ketuk peta atau geser penanda ke lokasi rumah Anda.') }}</flux:text>

        <div
            wire:ignore
            x-data="locationPicker({
                latitude: @js($latitude !== '' ? (float) $latitude : null),
                longitude: @js($longitude !== '' ? (float) $longitude : null),
                schools: @js($this->mapSchools),
            })"
            class="mt-3 space-y-2"
        >
            <div class="relative">
                <div x-ref="map" class="h-72 w-full overflow-hidden rounded-xl border border-zinc-200 bg-zinc-100 sm:h-96 dark:border-zinc-700 dark:bg-zinc-900"></div>
                <p x-show="loading" class="absolute inset-0 flex items-center justify-center text-sm text-zinc-500">{{ __('Memuat peta…') }}</p>
                <p x-show="failed" x-cloak class="absolute inset-0 flex items-center justify-center p-6 text-center text-sm text-red-600 dark:text-red-400">{{ __('Peta gagal dimuat. Periksa sinyal internet, lalu muat ulang halaman.') }}</p>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <button type="button" x-on:click="useMyLocation" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-zinc-200 px-3 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-700">
                    <flux:icon.map-pin variant="mini" class="size-4" />
                    {{ __('Gunakan lokasi saya') }}
                </button>
                <span class="font-mono text-xs text-zinc-500" x-text="label"></span>
            </div>
        </div>

        <flux:error name="latitude" />

    </div>

    <x-registration.step-actions :previous="$this->previousStepUrl(\App\Enums\RegistrationStep::Contact)" :draft-fields="['latitude', 'longitude']" />
</form>
