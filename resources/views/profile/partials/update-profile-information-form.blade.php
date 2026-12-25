<section>
    <header>
        <h2 class="text-lg font-semibold text-dentra-ink">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-dentra-secondary">
            {{ __("Update your display name and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 max-w-xl space-y-5">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Full name')" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1.5"
                :value="old('name', $user->name)"
                required
                autocomplete="name"
                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('name') ? 'profile-name-error' : '' }}"
            />
            <x-input-error id="profile-name-error" class="mt-1.5" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1.5"
                :value="old('email', $user->email)"
                required
                autocomplete="username"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('email') ? 'profile-email-error' : '' }}"
            />
            <x-input-error id="profile-email-error" class="mt-1.5" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 rounded-xl border border-amber-300 bg-amber-50 p-3.5">
                    <p class="text-sm text-amber-900">
                        {{ __('Your email address is unverified.') }}
                    </p>
                    <button
                        form="send-verification"
                        type="submit"
                        class="mt-2 inline-flex min-h-[44px] items-center rounded-lg text-sm font-semibold text-dentra-blueInk underline underline-offset-4 hover:text-dentra-blueDark"
                    >
                        {{ __('Resend verification email') }}
                    </button>

                    @if (session('status') === 'verification-link-sent')
                        <p role="status" aria-live="polite" class="mt-2 text-sm font-medium text-emerald-900">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-4 pt-1">
            <x-primary-button>{{ __('Save changes') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    role="status"
                    aria-live="polite"
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 3000)"
                    class="text-sm font-medium text-emerald-800"
                >{{ __('Profile updated.') }}</p>
            @endif
        </div>
    </form>
</section>
