<section class="space-y-5">
    <header>
        <h2 class="text-lg font-semibold text-dentra-ink">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-1 text-sm leading-6 text-dentra-secondary">
            {{ __('Deleting your user account permanently removes your sign-in access. Check with your clinic owner before removing a staff account tied to active schedules or clinical logs.') }}
        </p>
    </header>

    <x-danger-button
        type="button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete account') }}</x-danger-button>

    <x-modal
        name="confirm-user-deletion"
        :show="$errors->userDeletion->isNotEmpty()"
        maxWidth="md"
        labelledBy="delete-account-modal-title"
        focusable
    >
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 id="delete-account-modal-title" class="text-lg font-semibold text-dentra-ink">
                {{ __('Delete your account permanently?') }}
            </h2>

            <p class="mt-2 text-sm leading-6 text-dentra-secondary">
                {{ __('This action removes your login permanently. Enter your current password to confirm.') }}
            </p>

            <div class="mt-5">
                <x-input-label for="delete_account_password" :value="__('Current password')" />

                <x-text-input
                    id="delete_account_password"
                    name="password"
                    type="password"
                    class="mt-1.5 w-full"
                    required
                    autocomplete="current-password"
                    placeholder="{{ __('Enter your password') }}"
                    aria-invalid="{{ $errors->userDeletion->has('password') ? 'true' : 'false' }}"
                    aria-describedby="{{ $errors->userDeletion->has('password') ? 'delete-password-error' : '' }}"
                />

                <x-input-error id="delete-password-error" :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
            </div>

            <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                <x-secondary-button type="button" x-on:click="$dispatch('close')" class="w-full sm:w-auto">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="w-full sm:w-auto">
                    {{ __('Delete account') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
