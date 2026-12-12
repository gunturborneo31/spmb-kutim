<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 bg-hero bg-fixed text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-50">
        {{-- The "dark" class keeps sidebar items legible on the dark teal background in both themes. --}}
        <flux:sidebar sticky collapsible="mobile" class="dark border-e border-sidebar-active bg-sidebar bg-sidebar-gradient text-sidebar-text">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                @if (auth()->user()->isStaff())
                    <div class="px-3 pb-2 text-xs text-sidebar-text">
                        {{ auth()->user()->school?->name ?? __('Tingkat kabupaten') }}
                    </div>

                    <flux:sidebar.group :heading="__('Utama')" class="grid">
                        <flux:sidebar.item icon="home" :href="route('admin.dashboard')" :current="request()->routeIs('admin.dashboard')" wire:navigate>
                            {{ __('Dashboard') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>

                    @canany(['peserta.lihat', 'seleksi.lihat', 'statistik.lihat'])
                        <flux:sidebar.group :heading="__('SPMB')" class="grid">
                            @can('peserta.lihat')
                                <flux:sidebar.item icon="identification" :href="route('admin.registrations')" :current="request()->routeIs('admin.registrations*')" wire:navigate>
                                    {{ __('Data Peserta') }}
                                </flux:sidebar.item>
                            @endcan
                            @can('seleksi.lihat')
                                <flux:sidebar.item icon="queue-list" :href="route('admin.selection')" :current="request()->routeIs('admin.selection')" wire:navigate>
                                    {{ __('Seleksi & Hasil') }}
                                </flux:sidebar.item>
                            @endcan
                            @can('statistik.lihat')
                                <flux:sidebar.item icon="chart-bar" :href="route('admin.statistics')" :current="request()->routeIs('admin.statistics')" wire:navigate>
                                    {{ __('Statistik') }}
                                </flux:sidebar.item>
                            @endcan
                        </flux:sidebar.group>
                    @endcanany

                    @can('referensi.lihat')
                        <flux:sidebar.group :heading="__('Referensi')" class="grid">
                            <flux:sidebar.item icon="calendar-days" :href="route('admin.reference.academic-years')" :current="request()->routeIs('admin.reference.academic-years')" wire:navigate>
                                {{ __('Tahun Pelajaran') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="squares-2x2" :href="route('admin.reference.paths')" :current="request()->routeIs('admin.reference.paths')" wire:navigate>
                                {{ __('Jalur & Kuota') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="scale" :href="route('admin.reference.weights')" :current="request()->routeIs('admin.reference.weights')" wire:navigate>
                                {{ __('Bobot Penilaian') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="map-pin" :href="route('admin.reference.distance-points')" :current="request()->routeIs('admin.reference.distance-points')" wire:navigate>
                                {{ __('Poin Jarak') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="trophy" :href="route('admin.reference.achievement-points')" :current="request()->routeIs('admin.reference.achievement-points')" wire:navigate>
                                {{ __('Poin Prestasi') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="building-library" :href="route('admin.reference.origin-schools')" :current="request()->routeIs('admin.reference.origin-schools')" wire:navigate>
                                {{ __('Asal Sekolah') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="map" :href="route('admin.reference.regions')" :current="request()->routeIs('admin.reference.regions')" wire:navigate>
                                {{ __('Wilayah') }}
                            </flux:sidebar.item>
                        </flux:sidebar.group>
                    @endcan

                    @canany(['pengguna.lihat', 'log.lihat', 'pengaturan.lihat', 'sekolah.lihat'])
                        <flux:sidebar.group :heading="__('Manajemen')" class="grid">
                            @if (auth()->user()->school_id === null)
                                @can('sekolah.lihat')
                                    <flux:sidebar.item icon="building-office-2" :href="route('admin.schools')" :current="request()->routeIs('admin.schools', 'admin.settings.school')" wire:navigate>
                                        {{ __('Sekolah & Zonasi') }}
                                    </flux:sidebar.item>
                                @endcan
                            @else
                                @can('pengaturan.lihat')
                                    <flux:sidebar.item icon="building-office-2" :href="route('admin.settings.school')" :current="request()->routeIs('admin.settings.school')" wire:navigate>
                                        {{ __('Profil Sekolah') }}
                                    </flux:sidebar.item>
                                @endcan
                            @endif

                            @can('pengguna.lihat')
                                <flux:sidebar.item icon="users" :href="route('admin.users')" :current="request()->routeIs('admin.users')" wire:navigate>
                                    {{ __('Pengguna') }}
                                </flux:sidebar.item>

                                <flux:sidebar.item icon="shield-check" :href="route('admin.roles')" :current="request()->routeIs('admin.roles')" wire:navigate>
                                    {{ __('Hak Akses') }}
                                </flux:sidebar.item>
                            @endcan

                            @can('log.lihat')
                                <flux:sidebar.item icon="clipboard-document-list" :href="route('admin.audit-log')" :current="request()->routeIs('admin.audit-log')" wire:navigate>
                                    {{ __('Log Aktivitas') }}
                                </flux:sidebar.item>
                            @endcan
                        </flux:sidebar.group>
                    @endcanany
                @else
                    <flux:sidebar.group :heading="__('Pendaftaran')" class="grid">
                        <flux:sidebar.item icon="home" :href="route('pendaftar.beranda')" :current="request()->routeIs('pendaftar.beranda')" wire:navigate>
                            {{ __('Beranda') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="border-b border-zinc-200 bg-white/85 backdrop-blur lg:hidden dark:border-zinc-700 dark:bg-zinc-800/85">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <x-app-logo href="{{ route('dashboard') }}" class="ms-1" wire:navigate />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email ?? auth()->user()->nisn ?? auth()->user()->username }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
