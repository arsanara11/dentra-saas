<x-guest-layout title="Verify email">
    <div class="mb-5">
        <h1 class="text-xl font-bold tracking-tight text-dentra-ink">Verify your email address</h1>
        <p class="mt-1 text-sm leading-6 text-dentra-secondary">
            Check your inbox for a verification link before opening the clinic workspace. If you did not receive it, request another link below.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div role="status" aria-live="polite" class="mb-5 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
            A new verification link has been sent to your email address.
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>
                {{ __('Resend verification email') }}
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-secondary-button type="submit">
                {{ __('Log out') }}
            </x-secondary-button>
        </form>
    </div>
</x-guest-layout>
