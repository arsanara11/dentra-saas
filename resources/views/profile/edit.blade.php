<x-app-layout title="Profile">
    <div class="mx-auto max-w-4xl space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[30%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-20 h-60 w-60 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-6 top-10 h-36 w-36 rounded-full bg-[#F2F8FF]"></div>
            </div>
            <div class="relative z-10 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-dentra-blue">Account Settings</p>
                    <h1 class="mt-1.5 text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl">Profile</h1>
                    <p class="mt-1 text-sm text-dentra-secondary">Manage your personal details, password, and account access.</p>
                </div>
                <a href="{{ route('dashboard') }}" class="dentra-btn-secondary w-full sm:w-auto">
                    Back to Dashboard
                </a>
            </div>
        </section>

        <div class="dentra-card p-6 sm:p-8">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="dentra-card p-6 sm:p-8">
            @include('profile.partials.update-password-form')
        </div>

        <div class="dentra-card p-6 sm:p-8">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
