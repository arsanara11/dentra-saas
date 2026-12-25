<x-guest-layout title="Reset password">
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-tight text-dentra-ink">Reset your password</h1>
        <p class="mt-1 text-sm text-dentra-secondary">
            Enter your account email and we will send a password reset link.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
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
                autocomplete="email"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('email') ? 'forgot-email-error' : '' }}"
            />
            <x-input-error id="forgot-email-error" :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <a
                href="{{ route('login') }}"
                class="inline-flex min-h-[44px] items-center rounded-lg px-1 text-sm font-medium text-dentra-secondary hover:text-dentra-ink"
            >
                Back to sign in
            </a>
            <x-primary-button>
                {{ __('Send reset link') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
