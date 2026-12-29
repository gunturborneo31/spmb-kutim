@props([
    'password' => 'password',
    'confirmation' => 'password_confirmation',
])

{{--
    Live checklist for the applicant password rule (see PasswordValidationRules::applicantPasswordRule).
    The props are Alpine expressions for the password and confirmation values in the parent x-data.
--}}
<ul
    {{ $attributes->class('grid gap-1.5 text-sm') }}
    x-data="{
        get checks() {
            const value = String({{ $password }} ?? '');
            const repeated = String({{ $confirmation }} ?? '');

            return [
                { label: @js(__('Minimal 8 karakter')), met: value.length >= 8 },
                { label: @js(__('Ada huruf (a–z)')), met: /\p{L}/u.test(value) },
                { label: @js(__('Ada angka (0–9)')), met: /\d/.test(value) },
                { label: @js(__('Konfirmasi kata sandi sama')), met: value.length > 0 && value === repeated },
            ];
        },
    }"
    aria-live="polite"
>
    <template x-for="check in checks" :key="check.label">
        <li class="flex items-center gap-2" :class="check.met ? 'text-success' : 'text-zinc-500 dark:text-zinc-400'">
            <span
                class="flex size-5 shrink-0 items-center justify-center rounded-full border text-xs font-bold"
                :class="check.met ? 'border-success bg-success text-white' : 'border-zinc-300 dark:border-zinc-600'"
                x-text="check.met ? '✓' : ''"
            ></span>
            <span x-text="check.label"></span>
            <span class="sr-only" x-text="check.met ? @js(__('sudah sesuai')) : @js(__('belum sesuai'))"></span>
        </li>
    </template>
    <li class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Simbol tidak wajib. Hindari kata sandi umum seperti "password123".') }}</li>
</ul>
