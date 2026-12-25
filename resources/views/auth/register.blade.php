<x-guest-layout title="Create clinic workspace">
    <div class="mb-6">
        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-dentra-blue">Clinic Onboarding</p>
        <h1 class="mt-1.5 text-2xl font-bold tracking-[-0.03em] text-dentra-ink">Create your clinic workspace</h1>
        <p class="mt-1 text-sm text-dentra-secondary">
            Register as the clinic owner. DENTRA provisions your isolated workspace, main branch, and owner access automatically.
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="clinic_name" :value="__('Clinic name')" />
            <x-text-input
                id="clinic_name"
                class="mt-1.5"
                type="text"
                name="clinic_name"
                :value="old('clinic_name')"
                placeholder="e.g. Bright Smile Dental Studio"
                required
                autofocus
                aria-invalid="{{ $errors->has('clinic_name') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('clinic_name') ? 'register-clinic-error' : '' }}"
            />
            <x-input-error id="register-clinic-error" :messages="$errors->get('clinic_name')" class="mt-1.5" />
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <x-input-label for="timezone" :value="__('Clinic timezone')" />
                <select id="timezone" name="timezone" class="dentra-select mt-1.5">
                    @foreach ([
                        'Asia/Jakarta' => 'WIB (Asia/Jakarta)',
                        'Asia/Makassar' => 'WITA (Asia/Makassar)',
                        'Asia/Jayapura' => 'WIT (Asia/Jayapura)',
                        'Asia/Singapore' => 'Singapore (SGT)',
                        'Asia/Kuala_Lumpur' => 'Malaysia (MYT)',
                        'UTC' => 'UTC',
                    ] as $tzValue => $tzLabel)
                        <option value="{{ $tzValue }}" @selected(old('timezone', 'Asia/Jakarta') === $tzValue)>{{ $tzLabel }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('timezone')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="currency" :value="__('Currency')" />
                <select id="currency" name="currency" class="dentra-select mt-1.5">
                    @foreach ([
                        'IDR' => 'IDR (Rp)',
                        'USD' => 'USD ($)',
                        'SGD' => 'SGD (S$)',
                        'MYR' => 'MYR (RM)',
                    ] as $curCode => $curLabel)
                        <option value="{{ $curCode }}" @selected(old('currency', 'IDR') === $curCode)>{{ $curLabel }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('currency')" class="mt-1.5" />
            </div>
        </div>

        <div class="border-t border-dentra-border pt-3">
            <x-input-label for="name" :value="__('Owner full name')" />
            <x-text-input
                id="name"
                class="mt-1.5"
                type="text"
                name="name"
                :value="old('name')"
                required
                autocomplete="name"
                aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                aria-describedby="{{ $errors->has('name') ? 'register-name-error' : '' }}"
            />
            <x-input-error id="register-name-error" :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Work email address')" />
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
                {{ __('Create clinic workspace') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
