<?php

use App\Enums\Role;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Manajemen Pengguna')] class extends Component {
    use WithPagination;

    #[Url(as: 'cari')]
    public string $search = '';

    #[Url(as: 'peran')]
    public string $roleFilter = '';

    public ?int $editingUserId = null;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $phone = '';

    public string $role = '';

    public string $school_id = '';

    public string $password = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function users(): LengthAwarePaginator
    {
        return User::query()
            ->with('roles', 'school')
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($query): void {
                    $query->where('name', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%")
                        ->orWhere('username', 'like', "%{$this->search}%")
                        ->orWhere('nisn', 'like', "{$this->search}%");
                });
            })
            ->when(Role::tryFrom($this->roleFilter), fn ($query, Role $role) => $query->role($role->value))
            ->orderBy('name')
            ->paginate(15);
    }

    /**
     * Roles the current user may hand out.
     *
     * @return list<Role>
     */
    #[Computed]
    public function assignableRoles(): array
    {
        return array_values(array_filter(
            Role::cases(),
            fn (Role $role): bool => $role !== Role::SuperAdmin || auth()->user()->isSuperAdmin(),
        ));
    }

    /**
     * @return Collection<int, School>
     */
    #[Computed]
    public function schools(): Collection
    {
        return School::query()->orderBy('name')->get(['id', 'name']);
    }

    public function create(): void
    {
        $this->authorize('pengguna.tambah');

        $this->resetForm();

        Flux::modal('user-form')->show();
    }

    public function edit(int $userId): void
    {
        $this->authorize('pengguna.ubah');

        $user = $this->findManageableUser($userId);

        $this->resetForm();
        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->username = (string) $user->username;
        $this->email = (string) $user->email;
        $this->phone = (string) $user->phone;
        $this->role = (string) $user->roles->first()?->name;
        $this->school_id = (string) $user->school_id;

        Flux::modal('user-form')->show();
    }

    public function save(): void
    {
        $this->authorize($this->editingUserId === null ? 'pengguna.tambah' : 'pengguna.ubah');

        $user = $this->editingUserId === null ? new User : $this->findManageableUser($this->editingUserId);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'alpha_dash', 'max:50', Rule::unique(User::class)->ignore($user->id)],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'phone' => ['nullable', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'role' => ['required', Rule::in(array_map(fn (Role $role): string => $role->value, $this->assignableRoles))],
            'school_id' => ['nullable', Rule::exists('schools', 'id')],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', Password::defaults()],
        ], attributes: [
            'name' => __('nama'),
            'phone' => __('nomor HP'),
            'role' => __('peran'),
            'school_id' => __('sekolah'),
        ]);

        $schoolRoles = [Role::AdminSpmb->value, Role::Verifier->value, Role::Assessor->value];

        if (in_array($validated['role'], $schoolRoles, true) && blank($validated['school_id'])) {
            $this->addError('school_id', __('Panitia sekolah, verifikator, dan penilai harus terhubung ke satu sekolah.'));

            return;
        }

        $user->fill([
            'name' => $validated['name'],
            'username' => $validated['username'] ?: null,
            'email' => $validated['email'] ?: null,
            'phone' => $validated['phone'] ?: null,
            'school_id' => in_array($validated['role'], $schoolRoles, true) ? (int) $validated['school_id'] : null,
        ]);

        if (filled($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        $previousRole = $user->roles->first()?->name;

        if ($previousRole !== $validated['role']) {
            $user->syncRoles([$validated['role']]);

            activity('pengguna')
                ->performedOn($user)
                ->event('role_changed')
                ->withProperties(['old' => $previousRole, 'new' => $validated['role']])
                ->log('Peran pengguna diubah');
        }

        Flux::modal('user-form')->close();
        Flux::toast(variant: 'success', text: __('Data pengguna disimpan.'));

        $this->resetForm();
        unset($this->users);
    }

    public function toggleActive(int $userId): void
    {
        $this->authorize('pengguna.ubah');

        $user = $this->findManageableUser($userId);

        if ($user->is(auth()->user())) {
            Flux::toast(variant: 'danger', text: __('Anda tidak bisa menonaktifkan akun sendiri.'));

            return;
        }

        $user->update(['is_active' => ! $user->is_active]);

        Flux::toast(
            variant: 'success',
            text: $user->is_active ? __('Akun diaktifkan.') : __('Akun dinonaktifkan.'),
        );

        unset($this->users);
    }

    /**
     * Find a user the current user is allowed to manage.
     * Only Super Admin may manage other Super Admin accounts.
     */
    protected function findManageableUser(int $userId): User
    {
        $user = User::with('roles')->findOrFail($userId);

        abort_if($user->isSuperAdmin() && ! auth()->user()->isSuperAdmin(), 403);

        return $user;
    }

    protected function resetForm(): void
    {
        $this->reset('editingUserId', 'name', 'username', 'email', 'phone', 'role', 'school_id', 'password');
        $this->resetValidation();
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Manajemen Pengguna') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Kelola akun panitia dan pendaftar beserta perannya.') }}</flux:text>
        </div>

        @can('pengguna.tambah')
            <flux:button variant="primary" icon="plus" wire:click="create" data-test="create-user-button">
                {{ __('Tambah pengguna') }}
            </flux:button>
        @endcan
    </div>

    <div class="rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Cari nama, email, username, atau NISN')" class="sm:max-w-sm" />

            <flux:select wire:model.live="roleFilter" class="sm:max-w-48">
                <flux:select.option value="">{{ __('Semua peran') }}</flux:select.option>
                @foreach (\App\Enums\Role::cases() as $roleOption)
                    <flux:select.option :value="$roleOption->value">{{ $roleOption->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <flux:table :paginate="$this->users">
            <flux:table.columns>
                <flux:table.column>{{ __('Nama') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('Email / NISN') }}</flux:table.column>
                <flux:table.column>{{ __('Peran') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column align="end"></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->users as $user)
                    @php($userRole = \App\Enums\Role::tryFrom((string) $user->roles->first()?->name))
                    <flux:table.row :key="$user->id">
                        <flux:table.cell>
                            <div class="font-medium text-zinc-900 dark:text-white">{{ $user->name }}</div>
                            @if ($user->username)
                                <div class="font-mono text-xs text-zinc-500">{{ $user->username }}</div>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="max-md:hidden">{{ $user->email ?? $user->nisn }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" rounded :color="$userRole === \App\Enums\Role::Applicant ? 'zinc' : 'teal'">
                                {{ $userRole?->label() ?? __('Tanpa peran') }}
                            </flux:badge>
                            @if ($user->school)
                                <div class="mt-1 text-xs text-zinc-500">{{ $user->school->name }}</div>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($user->is_active)
                                <flux:badge size="sm" rounded color="green">{{ __('Aktif') }}</flux:badge>
                            @else
                                <flux:badge size="sm" rounded color="red">{{ __('Nonaktif') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            @can('pengguna.ubah')
                                @if (! $user->isSuperAdmin() || auth()->user()->isSuperAdmin())
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" :aria-label="__('Aksi')" />
                                        <flux:menu>
                                            <flux:menu.item icon="pencil-square" wire:click="edit({{ $user->id }})">{{ __('Ubah') }}</flux:menu.item>
                                            @unless ($user->is(auth()->user()))
                                                <flux:menu.item
                                                    :icon="$user->is_active ? 'no-symbol' : 'check-circle'"
                                                    wire:click="toggleActive({{ $user->id }})"
                                                    wire:confirm="{{ $user->is_active ? __('Nonaktifkan akun ini?') : __('Aktifkan akun ini?') }}"
                                                >
                                                    {{ $user->is_active ? __('Nonaktifkan') : __('Aktifkan') }}
                                                </flux:menu.item>
                                            @endunless
                                        </flux:menu>
                                    </flux:dropdown>
                                @endif
                            @endcan
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="py-10 text-center">
                            <flux:text>{{ __('Tidak ada pengguna yang cocok.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="user-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">
                {{ $editingUserId === null ? __('Tambah pengguna') : __('Ubah pengguna') }}
            </flux:heading>

            <flux:input wire:model="name" :label="__('Nama lengkap')" required />

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="username" :label="__('Username')" :badge="__('Opsional')" />
                <flux:input wire:model="phone" :label="__('Nomor HP')" :badge="__('Opsional')" placeholder="08xxxxxxxxxx" />
            </div>

            <flux:input wire:model="email" type="email" :label="__('Email')" :badge="__('Opsional')" />

            <flux:select wire:model="role" :label="__('Peran')" :placeholder="__('Pilih peran')" required>
                @foreach ($this->assignableRoles as $roleOption)
                    <flux:select.option :value="$roleOption->value">{{ $roleOption->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="school_id" :label="__('Sekolah')" :description="__('Wajib untuk Panitia Sekolah, Verifikator, dan Penilai. Kosongkan untuk Admin Dinas.')" searchable>
                <flux:select.option value="">{{ __('Tingkat kabupaten (tanpa sekolah)') }}</flux:select.option>
                @foreach ($this->schools as $schoolOption)
                    <flux:select.option :value="$schoolOption->id">{{ $schoolOption->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input
                wire:model="password"
                type="password"
                viewable
                :label="$editingUserId === null ? __('Kata sandi') : __('Kata sandi baru')"
                :description="$editingUserId === null ? null : __('Kosongkan jika tidak ingin mengganti kata sandi.')"
                :required="$editingUserId === null"
            />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Batal') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" data-test="save-user-button">{{ __('Simpan') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
