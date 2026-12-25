<x-guest-layout title="Sign in">
    <div class="mb-6">
        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-dentra-blue">Clinic Portal</p>
        <h1 class="mt-1.5 text-2xl font-bold tracking-[-0.03em] text-dentra-ink">Welcome back</h1>
        <p class="mt-1 text-sm text-dentra-secondary">Sign in with your clinic staff account to continue.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input
                id="email"
                class="mt-1.5"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
                placeholder="staff@clinic.example"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('email') ? 'email-error' : '' }}"
            />
            <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input
                id="password"
                class="mt-1.5"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Enter your password"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('password') ? 'password-error' : '' }}"
            />
            <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <label for="remember_me" class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="h-4 w-4 rounded border-dentra-borderStrong text-dentra-blue focus:ring-dentra-blue"
                >
                <span class="text-sm text-dentra-secondary">{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a
                    href="{{ route('password.request') }}"
                    class="inline-flex min-h-[44px] items-center rounded-lg px-1 text-sm font-medium text-dentra-blueDark underline-offset-4 hover:underline"
                >
                    {{ __('Forgot password?') }}
                </a>
            @endif
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full">
                {{ __('Sign in to Clinic') }}
            </x-primary-button>
        </div>

        @if (Route::has('register'))
            <p class="pt-2 text-center text-sm text-dentra-secondary">
                {{ __("Don't have an account?") }}
                <a
                    href="{{ route('register') }}"
                    class="inline-flex min-h-[44px] items-center font-semibold text-dentra-blueDark underline-offset-4 hover:underline"
                >
                    {{ __('Register') }}
                </a>
            </p>
        @endif
    </form>
</x-guest-layout>
