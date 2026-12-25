<x-app-layout title="{{ $patient->full_name }}">
    @php
        $initials = mb_strtoupper(
            mb_substr($patient->first_name ?? '', 0, 1) . mb_substr($patient->last_name ?? '', 0, 1)
        ) ?: 'P';
    @endphp

    <div class="space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[30%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-20 h-60 w-60 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-8 h-36 w-36 rounded-full bg-[#F2F8FF]"></div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-[18px] bg-dentra-pale text-lg font-bold text-dentra-blueDark">
                        {{ $initials }}
                    </span>
                    <div>
                        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-dentra-muted">
                            <a href="{{ route('dashboard') }}" class="hover:text-dentra-blue">Clinic</a>
                            <span aria-hidden="true">›</span>
                            <a href="{{ route('clinic.patients.index') }}" class="hover:text-dentra-blue">Patients</a>
                            <span aria-hidden="true">›</span>
                            <span aria-current="page" class="font-semibold text-dentra-blue">{{ $patient->patient_number }}</span>
                        </nav>
                        <div class="mt-2 flex flex-wrap items-center gap-2.5">
                            <h1 class="text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl">{{ $patient->full_name }}</h1>
                            <x-status-badge :status="$patient->status" />
                        </div>
                        <p class="mt-1 text-sm text-dentra-secondary tabular-nums">{{ $patient->patient_number }} · {{ $tenant->name }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @canDent('patients.update')
                        <a href="{{ route('clinic.patients.edit', $patient) }}" class="dentra-btn-primary">Edit Patient</a>
                    @endcanDent

                    @canDent('patients.delete')
                        <form
                            method="POST"
                            action="{{ route('clinic.patients.destroy', $patient) }}"
                            data-confirm-title="Remove {{ $patient->full_name }}?"
                            data-confirm-message="This removes patient {{ $patient->patient_number }} from the active clinic directory."
                            data-confirm-warning="Removed patients cannot be selected for new appointments or queue tickets."
                            data-confirm-button="Remove Patient"
                            data-confirm-tone="danger"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dentra-btn-danger-outline">Remove</button>
                        </form>
                    @endcanDent

                    <a href="{{ route('clinic.patients.index') }}" class="dentra-btn-secondary">Back to Patients</a>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="dentra-card p-6">
                <h2 class="text-base font-bold text-dentra-ink">Personal & Contact Information</h2>
                <dl class="mt-4 divide-y divide-[#EEF3F8] text-sm">
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Patient Number</dt>
                        <dd class="font-semibold text-dentra-ink tabular-nums">{{ $patient->patient_number }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Gender</dt>
                        <dd class="font-medium text-dentra-ink">{{ $patient->gender ? ucfirst($patient->gender) : '—' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Date of Birth</dt>
                        <dd class="font-medium text-dentra-ink tabular-nums">{{ $patient->date_of_birth ? $patient->date_of_birth->format('d M Y') : '—' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Phone</dt>
                        <dd class="font-medium text-dentra-ink">{{ $patient->phone ?: '—' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Email</dt>
                        <dd class="font-medium text-dentra-ink">{{ $patient->email ?: '—' }}</dd>
                    </div>
                    <div class="py-3">
                        <dt class="font-medium text-dentra-muted">Address</dt>
                        <dd class="mt-1 text-dentra-ink">
                            @php
                                $addressParts = array_filter([$patient->address, $patient->city, $patient->province, $patient->postal_code]);
                            @endphp
                            {{ count($addressParts) > 0 ? implode(', ', $addressParts) : '—' }}
                        </dd>
                    </div>
                </dl>
            </section>

            <div class="space-y-6">
                <section class="dentra-card p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-[14px] bg-dentra-amberSoft text-[#B87414]" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                            </svg>
                        </span>
                        <h2 class="text-base font-bold text-dentra-ink">Emergency Contact</h2>
                    </div>

                    <dl class="mt-4 divide-y divide-[#EEF3F8] text-sm">
                        <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                            <dt class="font-medium text-dentra-muted">Name</dt>
                            <dd class="font-medium text-dentra-ink">{{ $patient->emergency_contact_name ?: '—' }}</dd>
                        </div>
                        <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                            <dt class="font-medium text-dentra-muted">Phone</dt>
                            <dd class="font-medium text-dentra-ink">{{ $patient->emergency_contact_phone ?: '—' }}</dd>
                        </div>
                        <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                            <dt class="font-medium text-dentra-muted">Relationship</dt>
                            <dd class="font-medium text-dentra-ink">{{ $patient->emergency_contact_relation ?: '—' }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="dentra-card p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-[14px] bg-dentra-tealSoft text-[#1D7F74]" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12M6 12h12" />
                            </svg>
                        </span>
                        <h2 class="text-base font-bold text-dentra-ink">Medical Information</h2>
                    </div>

                    <dl class="mt-4 space-y-4 text-sm">
                        <div>
                            <dt class="font-medium text-dentra-muted">Allergies</dt>
                            <dd class="mt-1 whitespace-pre-line rounded-[16px] bg-dentra-subtle p-3.5 text-dentra-ink">{{ $patient->allergies ?: 'None recorded' }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-dentra-muted">Medical Notes</dt>
                            <dd class="mt-1 whitespace-pre-line rounded-[16px] bg-dentra-subtle p-3.5 text-dentra-ink">{{ $patient->medical_notes ?: 'None recorded' }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-dentra-muted">Administrative Notes</dt>
                            <dd class="mt-1 whitespace-pre-line rounded-[16px] bg-dentra-subtle p-3.5 text-dentra-ink">{{ $patient->notes ?: 'None recorded' }}</dd>
                        </div>
                    </dl>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
