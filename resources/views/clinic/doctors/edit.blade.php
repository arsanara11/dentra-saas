<x-app-layout title="Edit {{ $doctor->name }}">
    <div class="mx-auto max-w-4xl space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[30%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-20 h-60 w-60 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-8 h-36 w-36 rounded-full bg-[#F2F8FF]"></div>
            </div>
            <div class="relative z-10 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">DENTRA / Clinic Management</p>
                    <h1 class="mt-1.5 text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl">Edit Doctor</h1>
                    <p class="mt-1 text-sm text-dentra-secondary">{{ $doctor->name }} · <span class="tabular-nums">{{ $doctor->doctor_code }}</span></p>
                </div>
                <a href="{{ route('clinic.doctors.show', $doctor) }}" class="dentra-btn-secondary w-full sm:w-auto">Back to Profile</a>
            </div>
        </section>

        <form method="POST" action="{{ route('clinic.doctors.update', $doctor) }}">
            @csrf
            @method('PUT')
            @include('clinic.doctors._form', ['doctor' => $doctor])
        </form>
    </div>
</x-app-layout>
