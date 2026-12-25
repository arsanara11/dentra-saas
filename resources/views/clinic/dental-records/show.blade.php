<x-app-layout title="Dental Record #{{ $record->id }}">
    <div class="mx-auto max-w-5xl space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[30%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-20 h-60 w-60 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-8 h-36 w-36 rounded-full bg-[#F2F8FF]"></div>
            </div>
            <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Clinical Management</p>
                    <h1 class="mt-1.5 text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl">Dental Record #{{ $record->id }}</h1>
                    <p class="mt-1 text-sm text-dentra-secondary">
                        {{ $record->patient?->full_name ?: 'Unknown patient' }}
                        @if ($record->patient?->patient_number) (<span class="tabular-nums">{{ $record->patient->patient_number }}</span>) @endif
                        @if ($record->examined_at) · Examined <span class="tabular-nums">{{ $record->examined_at->format('d M Y, H:i') }}</span> @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @canDent('dental_records.update')
                        <a href="{{ route('clinic.dental-records.edit', $record) }}" class="dentra-btn-primary">Edit Dental Record</a>
                    @endcanDent
                    <a href="{{ route('clinic.dental-records.index') }}" class="dentra-btn-secondary">Back to Records</a>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <section class="dentra-card p-6 lg:col-span-4">
                <h2 class="text-base font-bold text-dentra-ink">Visit Metadata</h2>
                <dl class="mt-4 divide-y divide-[#EEF3F8] text-sm">
                    <div class="flex flex-col gap-1 py-3">
                        <dt class="text-xs font-medium text-dentra-muted">Patient</dt>
                        <dd class="font-semibold text-dentra-ink">
                            @canDent('patients.view')
                                @if ($record->patient)
                                    <a href="{{ route('clinic.patients.show', $record->patient) }}" class="text-dentra-blueDark hover:underline">{{ $record->patient->full_name }}</a>
                                @else
                                    Unknown patient
                                @endif
                            @else
                                {{ $record->patient?->full_name ?: 'Unknown patient' }}
                            @endcanDent
                            @if ($record->patient?->patient_number)
                                <span class="block text-xs font-normal text-dentra-muted tabular-nums">{{ $record->patient->patient_number }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3">
                        <dt class="text-xs font-medium text-dentra-muted">Attending Doctor</dt>
                        <dd class="font-medium text-dentra-ink">
                            {{ $record->doctor?->name ?? 'Unassigned' }}
                            @if ($record->doctor && $record->doctor->status !== 'active')
                                <x-status-badge status="inactive" class="ml-1.5" />
                            @endif
                        </dd>
                    </div>
                    @if ($record->appointment)
                        <div class="flex flex-col gap-1 py-3">
                            <dt class="text-xs font-medium text-dentra-muted">Linked Appointment</dt>
                            <dd class="font-medium text-dentra-ink tabular-nums">
                                @canDent('appointments.view')
                                    <a href="{{ route('clinic.appointments.show', $record->appointment) }}" class="font-semibold text-dentra-blueDark hover:underline">
                                        {{ $record->appointment->appointment_number ?: 'Appointment #' . $record->appointment->id }}
                                    </a>
                                @else
                                    {{ $record->appointment->appointment_number ?: 'Appointment #' . $record->appointment->id }}
                                @endcanDent
                                @if ($record->appointment->appointment_date)
                                    <span class="block text-xs font-normal text-dentra-muted">{{ $record->appointment->appointment_date->format('d M Y') }}</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                    <div class="flex flex-col gap-1 py-3">
                        <dt class="text-xs font-medium text-dentra-muted">Examined At</dt>
                        <dd class="font-medium text-dentra-ink tabular-nums">{{ $record->examined_at?->format('d M Y, H:i') ?? '—' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3">
                        <dt class="text-xs font-medium text-dentra-muted">Recommended Next Visit</dt>
                        <dd class="font-medium text-dentra-ink tabular-nums">{{ $record->next_visit_at?->format('d M Y') ?? 'Not scheduled' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3">
                        <dt class="text-xs font-medium text-dentra-muted">Recorded By</dt>
                        <dd class="font-medium text-dentra-ink">{{ $record->creator?->name ?? 'System' }}</dd>
                    </div>
                </dl>

                <p class="mt-4 rounded-[16px] border border-dentra-border bg-dentra-subtle p-3.5 text-xs text-dentra-secondary">
                    Clinical records are retained permanently and cannot be deleted.
                </p>
            </section>

            <section class="dentra-card p-6 lg:col-span-8">
                <h2 class="text-base font-bold text-dentra-ink">Clinical Documentation</h2>

                <dl class="mt-5 space-y-5 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-dentra-muted">Chief Complaint</dt>
                        <dd class="mt-1.5 whitespace-pre-line rounded-[18px] bg-dentra-subtle p-4 text-dentra-ink">{{ $record->chief_complaint ?: 'No chief complaint recorded.' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-dentra-muted">Diagnosis</dt>
                        <dd class="mt-1.5 whitespace-pre-line rounded-[18px] bg-dentra-subtle p-4 text-dentra-ink">{{ $record->diagnosis ?: 'No diagnosis recorded.' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-dentra-muted">Treatment Performed</dt>
                        <dd class="mt-1.5 whitespace-pre-line rounded-[18px] bg-dentra-subtle p-4 text-dentra-ink">{{ $record->treatment ?: 'No treatment recorded.' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-dentra-muted">Prescription</dt>
                        <dd class="mt-1.5 whitespace-pre-line rounded-[18px] bg-dentra-subtle p-4 text-dentra-ink">{{ $record->prescription ?: 'No prescription recorded.' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-dentra-muted">Clinical Notes</dt>
                        <dd class="mt-1.5 whitespace-pre-line rounded-[18px] bg-dentra-subtle p-4 text-dentra-ink">{{ $record->clinical_notes ?: 'No additional notes recorded.' }}</dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>
</x-app-layout>
