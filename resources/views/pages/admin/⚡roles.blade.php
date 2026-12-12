<?php

use App\Enums\Module;
use App\Enums\Role as RoleEnum;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Role;

new #[Title('Hak Akses')] class extends Component {
    /**
     * Granted permission names, keyed by role value.
     *
     * @var array<string, list<string>>
     */
    public array $grants = [];

    public function mount(): void
    {
        foreach ($this->editableRoles as $roleEnum) {
            $this->grants[$roleEnum->value] = Role::findByName($roleEnum->value, 'web')
                ->permissions
                ->pluck('name')
                ->values()
                ->all();
        }
    }

    /**
     * Roles whose permissions can be changed. Super Admin always has
     * every permission and Pendaftar never signs in to the admin panel.
     *
     * @return list<RoleEnum>
     */
    #[Computed]
    public function editableRoles(): array
    {
        return [RoleEnum::AdminSpmb, RoleEnum::Verifier, RoleEnum::Assessor];
    }

    public function save(): void
    {
        $this->authorize('pengguna.ubah');

        $knownPermissions = Module::allPermissions();

        foreach ($this->editableRoles as $roleEnum) {
            $role = Role::findByName($roleEnum->value, 'web');

            $old = $role->permissions->pluck('name')->sort()->values()->all();
            $new = collect($this->grants[$roleEnum->value] ?? [])
                ->intersect($knownPermissions)
                ->unique()
                ->sort()
                ->values()
                ->all();

            if ($old === $new) {
                continue;
            }

            $role->syncPermissions($new);

            activity('hak-akses')
                ->performedOn($role)
                ->event('permissions_changed')
                ->withProperties([
                    'added' => array_values(array_diff($new, $old)),
                    'removed' => array_values(array_diff($old, $new)),
                ])
                ->log("Hak akses {$roleEnum->label()} diubah");
        }

        Flux::toast(variant: 'success', text: __('Hak akses disimpan.'));
    }
}; ?>

<div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Hak Akses') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Atur menu dan aksi yang boleh dipakai setiap peran. Super Admin selalu punya akses penuh.') }}</flux:text>
        </div>

        @can('pengguna.ubah')
            <flux:button variant="primary" icon="check" wire:click="save" data-test="save-permissions-button">
                {{ __('Simpan perubahan') }}
            </flux:button>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-card border border-zinc-200 bg-white p-4 shadow-card sm:p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Menu') }}</flux:table.column>
                <flux:table.column>{{ __('Aksi') }}</flux:table.column>
                @foreach ($this->editableRoles as $roleEnum)
                    <flux:table.column align="center">{{ $roleEnum->label() }}</flux:table.column>
                @endforeach
            </flux:table.columns>

            <flux:table.rows>
                @foreach (\App\Enums\Module::cases() as $module)
                    @foreach ($module->abilities() as $ability)
                        <flux:table.row :key="$module->permission($ability)">
                            <flux:table.cell class="font-medium text-zinc-900 dark:text-white">
                                {{ $loop->first ? $module->label() : '' }}
                            </flux:table.cell>
                            <flux:table.cell>{{ $ability->label() }}</flux:table.cell>
                            @foreach ($this->editableRoles as $roleEnum)
                                <flux:table.cell align="center">
                                    <flux:checkbox
                                        wire:model="grants.{{ $roleEnum->value }}"
                                        :value="$module->permission($ability)"
                                        :aria-label="$roleEnum->label().' - '.$module->label().' - '.$ability->label()"
                                        :disabled="auth()->user()->cannot('pengguna.ubah')"
                                    />
                                </flux:table.cell>
                            @endforeach
                        </flux:table.row>
                    @endforeach
                @endforeach
            </flux:table.rows>
        </flux:table>
    </div>
</div>
