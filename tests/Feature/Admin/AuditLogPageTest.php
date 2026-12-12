<?php

use App\Enums\Role;
use App\Models\User;
use Livewire\Livewire;

test('the audit log lists recorded activity with its author', function () {
    $admin = User::factory()->withRole(Role::AdminDinas)->create();
    $this->actingAs($admin);

    activity('pengguna')->causedBy($admin)->log('Contoh aktivitas panitia');

    Livewire::test('pages::admin.audit-log')
        ->assertSee('Contoh aktivitas panitia')
        ->assertSee($admin->name);
});

test('the audit log can be searched', function () {
    $this->actingAs(User::factory()->withRole(Role::SuperAdmin)->create());

    activity()->log('Hasil seleksi dikunci');
    activity()->log('Pengumuman diterbitkan');

    Livewire::test('pages::admin.audit-log')
        ->set('search', 'seleksi')
        ->assertSee('Hasil seleksi dikunci')
        ->assertDontSee('Pengumuman diterbitkan');
});
