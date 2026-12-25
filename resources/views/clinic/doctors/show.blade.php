<x-app-layout title="{{ $doctor->name }}">
    @php
        $initials = mb_strtoupper(mb_substr(trim($doctor->name ?? 'D'), 0, 2));
        $specialization = $doctor->specialization ?: 'Not specified';
    @endphp

    <div class="space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[30%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-20 h-60 w-60 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-8 h-36 w-36 rounded-full bg-[#F2F8FF]"></div>
            </div>
            <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-[18px] bg-dentra-pale text-lg font-bold text-dentra-blueDark">{{ $initials }}</span>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">DENTRA / Clinic Management</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2.5">
                            <h1 class="text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl">{{ $doctor->name }}</h1>
                            <x-status-badge :status="$doctor->status" />
                        </div>
                        <p class="mt-1 text-sm text-dentra-secondary"><span class="tabular-nums">{{ $doctor->doctor_code }}</span> · {{ $specialization }}</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    @canDent('doctors.manage')
                        <a href="{{ route('clinic.doctors.edit', $doctor) }}" class="dentra-btn-primary">Edit Doctor</a>
                    @endcanDent
                    <a href="{{ route('clinic.doctors.index') }}" class="dentra-btn-secondary">Back to Doctors</a>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="dentra-card p-6">
                <h2 class="text-base font-bold text-dentra-ink">Professional Information</h2>
                <dl class="mt-4 divide-y divide-[#EEF3F8] text-sm">
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Doctor Code</dt>
                        <dd class="font-semibold text-dentra-ink tabular-nums">{{ $doctor->doctor_code }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Specialization</dt>
                        <dd class="font-medium text-dentra-ink">{{ $specialization }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Branch Placement</dt>
                        <dd class="font-medium text-dentra-ink">{{ $doctor->branch?->name ?? 'All branches' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">License Number</dt>
                        <dd class="font-medium text-dentra-ink tabular-nums">{{ $doctor->license_number ?: '—' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Education</dt>
                        <dd class="font-medium text-dentra-ink">{{ $doctor->education ?: '—' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="dentra-card p-6">
                <h2 class="text-base font-bold text-dentra-ink">Contact & Biography</h2>
                <dl class="mt-4 divide-y divide-[#EEF3F8] text-sm">
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Email</dt>
                        <dd class="font-medium text-dentra-ink">{{ $doctor->email ?: '—' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Phone</dt>
                        <dd class="font-medium text-dentra-ink">{{ $doctor->phone ?: '—' }}</dd>
                    </div>
                    <div class="py-3">
                        <dt class="font-medium text-dentra-muted">Biography</dt>
                        <dd class="mt-1 whitespace-pre-line text-dentra-ink">{{ $doctor->bio ?: 'No biography recorded.' }}</dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>
</x-app-layout>
