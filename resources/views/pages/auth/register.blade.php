<x-layouts::auth :title="__('Register')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Buat akun pendaftar')" :description="__('Satu akun untuk satu calon peserta didik. Gunakan data sesuai akta kelahiran.')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6" x-data="{ password: '', password_confirmation: '' }">
            @csrf
            <flux:input
                name="nisn"
                label="NISN"
                :value="old('nisn')"
                type="text"
                inputmode="numeric"
                maxlength="10"
                required
                autofocus
                class:input="font-mono"
                :description="__('10 digit, cek di nisn.data.kemdikbud.go.id jika lupa.')"
            />

            <!-- Name -->
            <flux:input
                name="name"
                :label="__('Nama lengkap calon peserta didik')"
                :value="old('name')"
                type="text"
                required
                autocomplete="name"
            />

            <flux:input
                name="birth_date"
                :label="__('Tanggal lahir')"
                :value="old('birth_date')"
                type="date"
                required
            />

            <flux:input
                name="phone"
                :label="__('Nomor HP / WhatsApp orang tua')"
                :value="old('phone')"
                type="tel"
                inputmode="tel"
                required
                autocomplete="tel"
                placeholder="08xxxxxxxxxx"
            />

            <flux:input
                name="email"
                :label="__('Email address')"
                :badge="__('Opsional')"
                :value="old('email')"
                type="email"
                autocomplete="email"
                placeholder="email@example.com"
                :description="__('Tidak wajib. Anda masuk dengan NISN dan kata sandi.')"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                x-model="password"
                passwordrules="minlength: 8; required: lower, upper; required: digit;"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                x-model="password_confirmation"
                passwordrules="minlength: 8; required: lower, upper; required: digit;"
                viewable
            />

            <x-password-requirements class="-mt-3" />

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="register-user-button">
                    {{ __('Create account') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600 dark:text-zinc-400">
            <span>{{ __('Already have an account?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
