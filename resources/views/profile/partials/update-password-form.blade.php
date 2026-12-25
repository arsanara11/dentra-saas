<section>
    <header>
        <h2 class="text-lg font-semibold text-dentra-ink">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-1 text-sm text-dentra-secondary">
            {{ __('Use a long, unique password to protect patient and clinic records.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 max-w-xl space-y-5">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" :value="__('Current password')" />
            <x-text-input
                id="update_password_current_password"
                name="current_password"
                type="password"
                class="mt-1.5"
                required
                autocomplete="current-password"
                aria-invalid="{{ $errors->updatePassword->has('current_password') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->updatePassword->has('current_password') ? 'current-password-error' : '' }}"
            />
            <x-input-error id="current-password-error" :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="update_password_password" :value="__('New password')" />
            <x-text-input
                id="update_password_password"
                name="password"
                type="password"
                class="mt-1.5"
                required
                autocomplete="new-password"
                aria-invalid="{{ $errors->updatePassword->has('password') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->updatePassword->has('password') ? 'new-password-error' : '' }}"
            />
            <x-input-error id="new-password-error" :messages="$errors->updatePassword->get('password')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('Confirm new password')" />
            <x-text-input
                id="update_password_password_confirmation"
                name="password_confirmation"
                type="password"
                class="mt-1.5"
                required
                autocomplete="new-password"
                aria-invalid="{{ $errors->updatePassword->has('password_confirmation') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->updatePassword->has('password_confirmation') ? 'confirm-new-password-error' : '' }}"
            />
            <x-input-error id="confirm-new-password-error" :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1.5" />
        </div>

        <div class="flex flex-wrap items-center gap-4 pt-1">
            <x-primary-button>{{ __('Update password') }}</x-primary-button>

            @if (session('status') === 'password-updated')
                <p
                    role="status"
                    aria-live="polite"
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 3000)"
                    class="text-sm font-medium text-emerald-800"
                >{{ __('Password updated.') }}</p>
            @endif
        </div>
    </form>
</section>
