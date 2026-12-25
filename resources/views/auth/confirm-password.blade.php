<x-guest-layout title="Confirm password">
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-tight text-dentra-ink">Confirm your password</h1>
        <p class="mt-1 text-sm text-dentra-secondary">
            Re-enter your password before continuing to this protected area.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input
                id="password"
                class="mt-1.5"
                type="password"
                name="password"
                required
                autofocus
                autocomplete="current-password"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('password') ? 'confirm-password-error' : '' }}"
            />
            <x-input-error id="confirm-password-error" :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full">
                {{ __('Confirm password') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
