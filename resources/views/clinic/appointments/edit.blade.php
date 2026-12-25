<x-app-layout title="Edit Appointment {{ $appointment->appointment_number }}">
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
                        <a href="{{ route('clinic.appointments.index') }}" class="hover:text-dentra-blue">Appointments</a>
                        <span aria-hidden="true">›</span>
                        <a href="{{ route('clinic.appointments.show', $appointment) }}" class="hover:text-dentra-blue">{{ $appointment->appointment_number }}</a>
                        <span aria-hidden="true">›</span>
                        <span aria-current="page" class="font-semibold text-dentra-blue">Edit</span>
                    </nav>
                    <div class="mt-2.5 flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl">Edit Appointment</h1>
                        <x-status-badge :status="$appointment->status" />
                    </div>
                    <p class="mt-1 text-sm text-dentra-secondary tabular-nums">{{ $appointment->appointment_number }} · {{ $appointment->patient->full_name ?? 'Unknown patient' }}</p>
                </div>
                <a href="{{ route('clinic.appointments.show', $appointment) }}" class="dentra-btn-secondary w-full sm:w-auto">Back to Details</a>
            </div>
        </section>

        <form method="POST" action="{{ route('clinic.appointments.update', $appointment) }}">
            @csrf
            @method('PUT')
            @include('clinic.appointments._form', ['appointment' => $appointment])
        </form>
    </div>
</x-app-layout>
