<x-guest-layout title="Create account">
    <div class="mb-6">
        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-dentra-blue">Clinic Portal</p>
        <h1 class="mt-1.5 text-2xl font-bold tracking-[-0.03em] text-dentra-ink">Create account</h1>
        <p class="mt-1 text-sm text-dentra-secondary">
            Register a new DENTRA staff account. Clinic workspace access requires assignment by your clinic owner or administrator.
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Full name')" />
            <x-text-input
                id="name"
                class="mt-1.5"
                type="text"
                name="name"
                :value="old('name')"
                required
                autofocus
                autocomplete="name"
                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('name') ? 'register-name-error' : '' }}"
            />
            <x-input-error id="register-name-error" :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input
                id="email"
                class="mt-1.5"
                type="email"
                name="email"
                :value="old('email')"
                required
                autocomplete="username"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('email') ? 'register-email-error' : '' }}"
            />
            <x-input-error id="register-email-error" :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input
                id="password"
                class="mt-1.5"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('password') ? 'register-password-error' : '' }}"
            />
            <x-input-error id="register-password-error" :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input
                id="password_confirmation"
                class="mt-1.5"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('password_confirmation') ? 'register-confirm-error' : '' }}"
            />
            <x-input-error id="register-confirm-error" :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <a
                href="{{ route('login') }}"
                class="inline-flex min-h-[44px] items-center rounded-lg px-1 text-sm font-medium text-dentra-blueInk underline-offset-4 hover:underline"
            >
                {{ __('Already have an account? Sign in') }}
            </a>

            <x-primary-button>
                {{ __('Create account') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
