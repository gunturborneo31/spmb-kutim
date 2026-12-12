<?php

use App\Enums\RegistrationChannel;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pendaftaran Luring')] class extends Component {
    public string $nisn = '';

    public string $name = '';

    public string $birth_date = '';

    public string $phone = '';

    /** @var array{nisn: string, name: string, password: string}|null Sign-in details shown once after the account is made. */
    public ?array $created = null;

    #[Computed]
    public function academicYear(): ?AcademicYear
    {
        return AcademicYear::active();
    }

    /**
     * Make an applicant account at the posko for a family that cannot sign
     * up online. The registration is marked offline ("luring"); the family
     * or the operator then fills the form by signing in with the NISN.
     */
    public function save(): void
    {
        $this->authorize('peserta.tambah');

        $academicYear = $this->academicYear;
        abort_if($academicYear === null || ! $academicYear->isRegistrationOpen(), 403, __('Pendaftaran sedang tidak dibuka.'));

        $validated = $this->validate([
            'nisn' => ['required', 'digits:10', Rule::unique(User::class)],
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today', 'after:'.now()->subYears(20)->toDateString()],
            'phone' => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
        ], [
            'nisn.unique' => __('NISN ini sudah punya akun. Cari di Data Peserta atau atur ulang kata sandinya di menu Pengguna.'),
        ], ['nisn' => 'NISN', 'birth_date' => __('tanggal lahir'), 'phone' => __('nomor HP')]);

        $password = Str::password(8, symbols: false);

        $user = User::create([...$validated, 'phone' => $validated['phone'] ?: null, 'password' => $password]);
        $user->assignRole(Role::Applicant->value);
        $user->startRegistration($academicYear, RegistrationChannel::Offline);

        activity('peserta')->performedOn($user)->event('offline_registration')->log('Akun pendaftar luring dibuat');

        $this->created = ['nisn' => $user->nisn, 'name' => $user->name, 'password' => $password];
        $this->reset('nisn', 'name', 'birth_date', 'phone');
    }
}; ?>

<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <div>
        <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('admin.registrations')" wire:navigate class="-ms-2 mb-2">{{ __('Data Peserta') }}</flux:button>
        <flux:heading size="xl" level="1">{{ __('Pendaftaran Luring') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Untuk orang tua yang datang ke posko SPMB. Buat akun di sini, lalu isi formulir bersama orang tua dengan masuk memakai NISN dan kata sandi yang muncul.') }}</flux:text>
    </div>

    @if ($created)
        <flux:callout variant="success" icon="check-circle" :heading="__('Akun dibuat untuk :name', ['name' => $created['name']])">
            <flux:callout.text>
                {{ __('Catat dan serahkan kepada orang tua:') }}
                <span class="mt-2 block font-mono text-base">NISN: {{ $created['nisn'] }}<br>{{ __('Kata sandi') }}: {{ $created['password'] }}</span>
            </flux:callout.text>
        </flux:callout>
    @endif

    @if (! $this->academicYear?->isRegistrationOpen())
        <flux:callout variant="warning" icon="calendar" :heading="__('Pendaftaran sedang tidak dibuka')" />
    @else
        <form wire:submit="save" class="space-y-5 rounded-card border border-zinc-200 bg-white p-5 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
            <flux:input wire:model="nisn" label="NISN" maxlength="10" inputmode="numeric" class:input="font-mono" required />
            <flux:input wire:model="name" :label="__('Nama lengkap calon peserta didik')" required />
            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="birth_date" type="date" :label="__('Tanggal lahir')" required />
                <flux:input wire:model="phone" type="tel" :label="__('Nomor HP orang tua')" :badge="__('Opsional')" placeholder="08xxxxxxxxxx" />
            </div>
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" icon="user-plus">{{ __('Buat akun pendaftar') }}</flux:button>
            </div>
        </form>
    @endif
</div>
