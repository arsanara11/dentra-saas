<x-app-layout title="Appointment {{ $appointment->appointment_number }}">
    @php
        $user = auth()->user();
        $canCreateQueue = $user->hasPermission('queues.create', $tenant);
        $canViewQueue = $user->hasPermission('queues.view', $tenant);
        $timezone = $tenant->timezone ?: config('app.timezone');
        $todayClinic = \Carbon\Carbon::now($timezone)->toDateString();

        $isCheckedIn = $appointment->status === 'checked_in';
        $canCheckIn = $canCreateQueue
            && in_array($appointment->status, ['scheduled', 'confirmed'], true)
            && $appointment->appointment_date?->toDateString() === $todayClinic
            && ($appointment->patient?->status === 'active');

        $currency = strtoupper($tenant->currency ?: 'IDR');
        $zeroDecimalCurrencies = ['IDR', 'JPY', 'KRW', 'VND'];
        $decimals = in_array($currency, $zeroDecimalCurrencies, true) ? 0 : 2;
    @endphp

    <div class="space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[30%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-20 h-60 w-60 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-8 h-36 w-36 rounded-full bg-[#F2F8FF]"></div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-dentra-muted">
                        <a href="{{ route('dashboard') }}" class="hover:text-dentra-blue">Clinic</a>
                        <span aria-hidden="true">›</span>
                        <a href="{{ route('clinic.appointments.index') }}" class="hover:text-dentra-blue">Appointments</a>
                        <span aria-hidden="true">›</span>
                        <span aria-current="page" class="font-semibold text-dentra-blue">{{ $appointment->appointment_number }}</span>
                    </nav>
                    <div class="mt-2.5 flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-[-0.03em] text-dentra-ink tabular-nums sm:text-3xl">{{ $appointment->appointment_number }}</h1>
                        <x-status-badge :status="$appointment->status" />
                    </div>
                    <p class="mt-1 text-sm text-dentra-secondary">
                        {{ $appointment->patient->full_name ?? 'Unknown patient' }} · {{ $appointment->appointment_date?->format('l, d F Y') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($canCheckIn)
                        <form method="POST" action="{{ route('clinic.appointments.check-in', $appointment) }}">
                            @csrf
                            <button type="submit" class="inline-flex min-h-[44px] items-center justify-center rounded-[15px] bg-dentra-teal px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#238F84]">
                                Check In Patient
                            </button>
                        </form>
                    @endif

                    @if ($appointment->queue && $canViewQueue)
                        <a href="{{ route('clinic.queues.show', $appointment->queue) }}" class="dentra-btn-primary">
                            Open Queue Ticket {{ $appointment->queue->ticket_number }}
                        </a>
                    @endif

                    @canDent('appointments.update')
                        @if (! $isCheckedIn)
                            <a href="{{ route('clinic.appointments.edit', $appointment) }}" class="dentra-btn-secondary">Edit Appointment</a>
                        @endif
                    @endcanDent

                    <a href="{{ route('clinic.appointments.index') }}" class="dentra-btn-secondary">Back to Appointments</a>
                </div>
            </div>
        </section>

        @if ($isCheckedIn)
            <div role="status" class="rounded-[20px] border border-[#BEEBE5] bg-dentra-tealSoft px-5 py-3.5 text-sm font-medium text-[#1D7F74]">
                This appointment is checked in and locked from editing or deletion until its queue ticket closes.
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <section class="dentra-card p-6 lg:col-span-7">
                <h2 class="text-base font-bold text-dentra-ink">Appointment Information</h2>
                <dl class="mt-4 divide-y divide-[#EEF3F8] text-sm">
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Patient</dt>
                        <dd class="font-semibold text-dentra-ink sm:text-right">
                            @canDent('patients.view')
                                @if ($appointment->patient)
                                    <a href="{{ route('clinic.patients.show', $appointment->patient) }}" class="text-dentra-blueDark hover:underline">
                                        {{ $appointment->patient->full_name }}
                                    </a>
                                @else
                                    Unknown patient
                                @endif
                            @else
                                {{ $appointment->patient->full_name ?? 'Unknown patient' }}
                            @endcanDent
                            @if ($appointment->patient?->patient_number)
                                <span class="block text-xs font-normal text-dentra-muted tabular-nums">
                                    {{ $appointment->patient->patient_number }}@if ($appointment->patient->status !== 'active') · Inactive @endif
                                </span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Date & Time</dt>
                        <dd class="font-medium text-dentra-ink tabular-nums sm:text-right">
                            {{ $appointment->appointment_date?->format('d M Y') }} ·
                            {{ \Carbon\Carbon::parse($appointment->start_time)->format('H:i') }}
                            @if ($appointment->end_time) - {{ \Carbon\Carbon::parse($appointment->end_time)->format('H:i') }} @endif
                        </dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Branch</dt>
                        <dd class="font-medium text-dentra-ink sm:text-right">{{ $appointment->branch?->name ?? 'Main branch' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Doctor</dt>
                        <dd class="font-medium text-dentra-ink sm:text-right">
                            @if ($appointment->doctor)
                                <span>{{ $appointment->doctor->name }}</span>
                                @if ($appointment->doctor->status !== 'active')
                                    <x-status-badge status="inactive" class="ml-1.5" />
                                @endif
                            @else
                                Unassigned
                            @endif
                        </dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Service</dt>
                        <dd class="font-medium text-dentra-ink sm:text-right">
                            @if ($appointment->service)
                                <span>{{ $appointment->service->name }}</span>
                                @if (! $appointment->service->is_active)
                                    <x-status-badge status="inactive" class="ml-1.5" />
                                @endif
                                <span class="block text-xs font-normal text-dentra-muted tabular-nums">
                                    {{ (int) $appointment->service->duration_minutes }} min ·
                                    {{ $currency === 'IDR' ? 'Rp' . number_format((float) $appointment->service->price, 0, ',', '.') : $currency . ' ' . number_format((float) $appointment->service->price, $decimals) }}
                                </span>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="py-3">
                        <dt class="font-medium text-dentra-muted">Reason for Visit</dt>
                        <dd class="mt-1 text-dentra-ink">{{ $appointment->reason ?: '—' }}</dd>
                    </div>
                    <div class="py-3">
                        <dt class="font-medium text-dentra-muted">Notes</dt>
                        <dd class="mt-1 whitespace-pre-line text-dentra-ink">{{ $appointment->notes ?: '—' }}</dd>
                    </div>
                </dl>
            </section>

            <div class="space-y-6 lg:col-span-5">
                <section class="dentra-card p-6">
                    <h2 class="text-base font-bold text-dentra-ink">Metadata</h2>
                    <dl class="mt-4 divide-y divide-[#EEF3F8] text-sm">
                        <div class="flex justify-between gap-3 py-3">
                            <dt class="font-medium text-dentra-muted">Created by</dt>
                            <dd class="font-medium text-dentra-ink">{{ $appointment->creator?->name ?? 'System' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 py-3">
                            <dt class="font-medium text-dentra-muted">Created at</dt>
                            <dd class="font-medium text-dentra-ink tabular-nums">{{ $appointment->created_at?->copy()->timezone($timezone)->format('d M Y, H:i') ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 py-3">
                            <dt class="font-medium text-dentra-muted">Last updated</dt>
                            <dd class="font-medium text-dentra-ink tabular-nums">{{ $appointment->updated_at?->copy()->timezone($timezone)->format('d M Y, H:i') ?? '—' }}</dd>
                        </div>
                    </dl>
                </section>

                @canDent('appointments.delete')
                    @if (! $isCheckedIn)
                        <section class="rounded-[24px] border border-[#F3CFD8] bg-dentra-dangerSoft/60 p-6">
                            <h2 class="text-base font-bold text-[#A62E44]">Remove Appointment</h2>
                            <p class="mt-1 text-xs leading-5 text-[#9C3346]">
                                Removing this appointment takes it out of the active schedule directory.
                            </p>
                            <form
                                method="POST"
                                action="{{ route('clinic.appointments.destroy', $appointment) }}"
                                data-confirm-title="Remove appointment {{ $appointment->appointment_number }}?"
                                data-confirm-message="This removes {{ $appointment->patient->full_name ?? 'this patient' }}'s appointment on {{ $appointment->appointment_date?->format('d M Y') }} from the active directory."
                                data-confirm-button="Remove Appointment"
                                data-confirm-tone="danger"
                                class="mt-4"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="dentra-btn-danger">Remove Appointment</button>
                            </form>
                        </section>
                    @endif
                @endcanDent
            </div>
        </div>
    </div>
</x-app-layout>
