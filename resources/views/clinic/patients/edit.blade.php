<x-app-layout title="Edit {{ $patient->full_name }}">
    <div class="mx-auto max-w-4xl space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[30%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-20 h-60 w-60 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-8 h-36 w-36 rounded-full bg-[#F2F8FF]"></div>
            </div>
            <div class="relative z-10 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-dentra-muted">
                        <a href="{{ route('dashboard') }}" class="hover:text-dentra-blue">Clinic</a>
                        <span aria-hidden="true">›</span>
                        <a href="{{ route('clinic.patients.index') }}" class="hover:text-dentra-blue">Patients</a>
                        <span aria-hidden="true">›</span>
                        <a href="{{ route('clinic.patients.show', $patient) }}" class="hover:text-dentra-blue">{{ $patient->patient_number }}</a>
                        <span aria-hidden="true">›</span>
                        <span aria-current="page" class="font-semibold text-dentra-blue">Edit</span>
                    </nav>
                    <h1 class="mt-2.5 text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl">Edit Patient</h1>
                    <p class="mt-1 text-sm text-dentra-secondary">{{ $patient->full_name }} · <span class="tabular-nums">{{ $patient->patient_number }}</span></p>
                </div>
                <a href="{{ route('clinic.patients.show', $patient) }}" class="dentra-btn-secondary w-full sm:w-auto">Back to Profile</a>
            </div>
        </section>

        <form method="POST" action="{{ route('clinic.patients.update', $patient) }}">
            @csrf
            @method('PUT')
            @include('clinic.patients._form', ['patient' => $patient])
        </form>
    </div>
</x-app-layout>
