<x-guest-layout title="Choose a new password">
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-tight text-dentra-ink">Choose a new password</h1>
        <p class="mt-1 text-sm text-dentra-secondary">Enter your email and set a new password for your account.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input
                id="email"
                class="mt-1.5"
                type="email"
                name="email"
                :value="old('email', $request->email)"
                required
                autofocus
                autocomplete="username"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('email') ? 'reset-email-error' : '' }}"
            />
            <x-input-error id="reset-email-error" :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password" :value="__('New password')" />
            <x-text-input
                id="password"
                class="mt-1.5"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('password') ? 'reset-password-error' : '' }}"
            />
            <x-input-error id="reset-password-error" :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm new password')" />
            <x-text-input
                id="password_confirmation"
                class="mt-1.5"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('password_confirmation') ? 'reset-confirm-error' : '' }}"
            />
            <x-input-error id="reset-confirm-error" :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full">
                {{ __('Update password') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
