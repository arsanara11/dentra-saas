<x-app-layout title="Appointments">
    @php
        $user = auth()->user();
        $canCreateQueue = $user->hasPermission('queues.create', $tenant);
        $timezone = $tenant->timezone ?: config('app.timezone');
        $todayClinic = \Carbon\Carbon::now($timezone)->toDateString();
        $hasActiveFilter = ($search ?? '') !== '' || ($status ?? '') !== '' || ($date ?? '') !== '';
    @endphp

    <div class="space-y-6">
        {{-- Airy Hero Banner (matches Screenshot 3) --}}
        <section class="dentra-hero-card p-6 sm:p-9">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[40%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-14 -top-24 h-80 w-80 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-14 top-10 h-48 w-48 rounded-full bg-[#F2F8FF]"></div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-xl">
                    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-dentra-muted">
                        <a href="{{ route('dashboard') }}" class="hover:text-dentra-blue">Clinic</a>
                        <span aria-hidden="true">›</span>
                        <span aria-current="page" class="font-semibold text-dentra-blue">Appointments</span>
                    </nav>
                    <p class="mt-3 text-xs font-medium text-dentra-muted">{{ $tenant->name }}</p>
                    <h1 class="mt-0.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink sm:text-[40px]">Appointments</h1>
                    <p class="mt-2 text-sm leading-6 text-dentra-secondary">
                        Manage your clinic's appointment schedules, patient visits, and consultation times in one place.
                    </p>
                </div>

                @canDent('appointments.create')
                    <a href="{{ route('clinic.appointments.create') }}" class="dentra-btn-primary w-full px-6 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        <span>New Appointment</span>
                    </a>
                @endcanDent
            </div>
        </section>

        {{-- KPI Cards (matches Screenshot 3 with useful filtered metrics) --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="dentra-card flex items-start justify-between p-5">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Total Appointments</p>
                    <p class="mt-2 text-3xl font-bold text-dentra-ink tabular-nums">{{ number_format($statistics['total'] ?? 0) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Matching current filters</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-pale text-dentra-blue" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <rect x="4" y="5" width="16" height="15" rx="3" />
                        <path stroke-linecap="round" d="M8 3v4M16 3v4M4 10h16" />
                    </svg>
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-5">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Scheduled</p>
                    <p class="mt-2 text-3xl font-bold text-dentra-ink tabular-nums">{{ number_format($statistics['scheduled'] ?? 0) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Matching current filters</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-pale text-dentra-blue" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" d="M12 7v5l3 2" />
                    </svg>
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-5">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Confirmed</p>
                    <p class="mt-2 text-3xl font-bold text-dentra-ink tabular-nums">{{ number_format($statistics['confirmed'] ?? 0) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Matching current filters</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-[#F3EBFF] text-[#6E56CF]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M7 8h10M7 12h10M7 16h6" />
                    </svg>
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-5">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Completed</p>
                    <p class="mt-2 text-3xl font-bold text-dentra-ink tabular-nums">{{ number_format($statistics['completed'] ?? 0) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Matching current filters</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-emeraldSoft text-[#24824E]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.5 12.5 2.5 2.5 4.5-5" />
                    </svg>
                </span>
            </div>
        </div>

        {{-- Appointment Directory (matches Screenshot 4) --}}
        <section aria-labelledby="appointments-directory-heading" class="dentra-card overflow-hidden">
            <div class="border-b border-dentra-border p-5 sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[14px] bg-dentra-pale text-dentra-blue" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect x="4" y="5" width="16" height="15" rx="3" />
                            <path stroke-linecap="round" d="M8 3v4M16 3v4M4 10h16" />
                        </svg>
                    </span>
                    <div>
                        <h2 id="appointments-directory-heading" class="text-base font-bold text-dentra-ink">Appointment Directory</h2>
                        <p class="text-xs text-dentra-muted">View and manage your clinic's appointment schedule.</p>
                    </div>
                </div>

                <form method="GET" action="{{ route('clinic.appointments.index') }}" class="mt-5 grid grid-cols-1 gap-3 md:grid-cols-12">
                    <div class="md:col-span-5">
                        <label for="appointment_search" class="sr-only">Search appointments by patient, number, or reason</label>
                        <input
                            id="appointment_search"
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Search appointments..."
                            class="dentra-input"
                        >
                    </div>

                    <div class="md:col-span-3">
                        <label for="appointment_status_filter" class="sr-only">Filter by status</label>
                        <select id="appointment_status_filter" name="status" class="dentra-input">
                            <option value="">All statuses</option>
                            @foreach (['scheduled' => 'Scheduled', 'confirmed' => 'Confirmed', 'checked_in' => 'Checked In', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'no_show' => 'No Show'] as $stVal => $stLabel)
                                <option value="{{ $stVal }}" @selected($status === $stVal)>{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label for="appointment_date_filter" class="sr-only">Filter by appointment date</label>
                        <input id="appointment_date_filter" type="date" name="date" value="{{ $date }}" class="dentra-input">
                    </div>

                    <div class="flex items-center gap-2 md:col-span-2">
                        <button type="submit" class="dentra-btn-primary w-full">Filter</button>
                        @if ($hasActiveFilter)
                            <a href="{{ route('clinic.appointments.index') }}" class="dentra-btn-secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($appointments->isNotEmpty())
                <div class="divide-y divide-dentra-border md:hidden">
                    @foreach ($appointments as $appointment)
                        @php
                            $canCheckIn = $canCreateQueue
                                && in_array($appointment->status, ['scheduled', 'confirmed'], true)
                                && $appointment->appointment_date?->toDateString() === $todayClinic
                                && ($appointment->patient?->status === 'active');
                        @endphp
                        <article class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-dentra-ink">{{ $appointment->patient->full_name ?? 'Unknown patient' }}</p>
                                    <p class="text-xs text-dentra-muted tabular-nums">
                                        {{ $appointment->appointment_number }} · {{ $appointment->appointment_date?->format('d M Y') }} · {{ \Carbon\Carbon::parse($appointment->start_time)->format('H:i') }}
                                    </p>
                                </div>
                                <x-status-badge :status="$appointment->status" />
                            </div>
                            <p class="text-xs text-dentra-secondary">
                                {{ $appointment->doctor?->name ?? 'No doctor assigned' }}@if ($appointment->doctor && $appointment->doctor->status !== 'active') (Inactive)@endif
                                · {{ $appointment->service?->name ?? ($appointment->reason ?: 'General visit') }}
                            </p>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                @if ($canCheckIn)
                                    <form method="POST" action="{{ route('clinic.appointments.check-in', $appointment) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex min-h-[40px] items-center rounded-[12px] bg-dentra-teal px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#238F84]">Check In</button>
                                    </form>
                                @endif
                                <a href="{{ route('clinic.appointments.show', $appointment) }}" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle">View</a>
                                @canDent('appointments.update')
                                    @if ($appointment->status !== 'checked_in')
                                        <a href="{{ route('clinic.appointments.edit', $appointment) }}" class="dentra-btn-soft">Edit</a>
                                    @endif
                                @endcanDent
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-dentra-border bg-dentra-subtle text-[11px] font-semibold uppercase tracking-[0.08em] text-dentra-muted">
                                <th scope="col" class="px-6 py-4">Appointment</th>
                                <th scope="col" class="px-6 py-4">Patient</th>
                                <th scope="col" class="px-6 py-4">Date & Time</th>
                                <th scope="col" class="px-6 py-4">Branch / Doctor</th>
                                <th scope="col" class="px-6 py-4">Status</th>
                                <th scope="col" class="px-6 py-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF3F8]">
                            @foreach ($appointments as $appointment)
                                @php
                                    $canCheckIn = $canCreateQueue
                                        && in_array($appointment->status, ['scheduled', 'confirmed'], true)
                                        && $appointment->appointment_date?->toDateString() === $todayClinic
                                        && ($appointment->patient?->status === 'active');
                                @endphp
                                <tr class="transition-colors hover:bg-[#F9FBFE]">
                                    <td class="px-6 py-4 align-middle">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[14px] bg-dentra-pale text-dentra-blue" aria-hidden="true">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                    <rect x="4" y="5" width="16" height="15" rx="3" />
                                                    <path stroke-linecap="round" d="M8 3v4M16 3v4M4 10h16" />
                                                </svg>
                                            </span>
                                            <div>
                                                <p class="font-semibold text-dentra-ink tabular-nums">{{ $appointment->appointment_number }}</p>
                                                <p class="text-xs text-dentra-muted">
                                                    {{ $appointment->service?->name ?? ($appointment->reason ?: 'General consultation') }}
                                                    @if ($appointment->service && ! $appointment->service->is_active) (Inactive) @endif
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 align-middle">
                                        <p class="font-semibold text-dentra-ink">{{ $appointment->patient->full_name ?? 'Unknown patient' }}</p>
                                        <p class="text-xs text-dentra-muted tabular-nums">
                                            {{ $appointment->patient->patient_number ?? '—' }}
                                            @if ($appointment->patient && $appointment->patient->status !== 'active') · Inactive @endif
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle tabular-nums">
                                        <p class="font-medium text-dentra-ink">{{ $appointment->appointment_date?->format('d M Y') }}</p>
                                        <p class="text-xs text-dentra-muted">
                                            {{ \Carbon\Carbon::parse($appointment->start_time)->format('H:i') }}
                                            @if ($appointment->end_time) - {{ \Carbon\Carbon::parse($appointment->end_time)->format('H:i') }} @endif
                                        </p>
                                    </td>
                                    <td class="px-6 py-4 align-middle">
                                        <p class="font-medium text-dentra-ink">{{ $appointment->branch?->name ?? 'Main branch' }}</p>
                                        <p class="text-xs text-dentra-muted">
                                            {{ $appointment->doctor?->name ?? 'No doctor assigned' }}
                                            @if ($appointment->doctor && $appointment->doctor->status !== 'active') (Inactive) @endif
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle">
                                        <x-status-badge :status="$appointment->status" />
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            @if ($canCheckIn)
                                                <form method="POST" action="{{ route('clinic.appointments.check-in', $appointment) }}">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        aria-label="Check in {{ $appointment->patient->full_name ?? $appointment->appointment_number }}"
                                                        class="inline-flex min-h-[40px] items-center rounded-[12px] bg-dentra-teal px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#238F84]"
                                                    >
                                                        Check In
                                                    </button>
                                                </form>
                                            @endif
                                            <a
                                                href="{{ route('clinic.appointments.show', $appointment) }}"
                                                aria-label="View appointment {{ $appointment->appointment_number }}"
                                                class="inline-flex min-h-[40px] items-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle"
                                            >
                                                View
                                            </a>
                                            @canDent('appointments.update')
                                                @if ($appointment->status !== 'checked_in')
                                                    <a
                                                        href="{{ route('clinic.appointments.edit', $appointment) }}"
                                                        aria-label="Edit appointment {{ $appointment->appointment_number }}"
                                                        class="dentra-btn-soft"
                                                    >
                                                        Edit
                                                    </a>
                                                @endif
                                            @endcanDent
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-3 border-t border-dentra-border px-6 py-4 text-xs text-dentra-muted sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        Showing <span class="font-semibold text-dentra-ink">{{ $appointments->firstItem() }}</span> to
                        <span class="font-semibold text-dentra-ink">{{ $appointments->lastItem() }}</span> of
                        <span class="font-semibold text-dentra-ink">{{ $appointments->total() }}</span> appointments
                    </p>
                    <div>{{ $appointments->links() }}</div>
                </div>
            @else
                <div class="p-12 text-center">
                    <p class="text-base font-semibold text-dentra-ink">
                        {{ $hasActiveFilter ? 'No appointments match these filters' : 'No appointments scheduled yet' }}
                    </p>
                    <p class="mt-1 text-sm text-dentra-secondary">
                        {{ $hasActiveFilter ? 'Clear your search, status, or date filters to view all clinic appointments.' : 'Book your first appointment to coordinate doctor schedules and patient check-ins.' }}
                    </p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2.5">
                        @if ($hasActiveFilter)
                            <a href="{{ route('clinic.appointments.index') }}" class="dentra-btn-secondary">Reset filters</a>
                        @endif
                        @canDent('appointments.create')
                            <a href="{{ route('clinic.appointments.create') }}" class="dentra-btn-primary">New Appointment</a>
                        @endcanDent
                    </div>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
