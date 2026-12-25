<x-app-layout title="Queue Management">
    @php
        $user = auth()->user();
        $canCreate = $user->hasPermission('queues.create', $tenant);
        $canUpdate = $user->hasPermission('queues.update', $tenant);
        $canViewPatient = $user->hasPermission('patients.view', $tenant);

        $timezone = $tenant->timezone ?: config('app.timezone');
        $today = \Carbon\Carbon::now($timezone)->toDateString();
        $isViewingPast = $date < $today;

        $totalTickets = (int) ($summary->total ?? 0);
        $waitingCount = (int) ($summary->waiting ?? 0);
        $calledCount = (int) ($summary->called ?? 0);
        $servingCount = (int) ($summary->serving ?? 0);
        $completedCount = (int) ($summary->completed ?? 0);
        $skippedCount = (int) ($summary->skipped ?? 0);
        $noShowCount = (int) ($summary->no_show ?? 0);
        $cancelledCount = (int) ($summary->cancelled ?? 0);

        $hasActiveFilter = ($search ?? '') !== '' || ($status ?? '') !== '' || $date !== $today;
        $openWalkInOnLoad = $errors->any();
    @endphp

    <div x-data="{ walkInOpen: @js($openWalkInOnLoad) }" class="space-y-6">
        {{-- Airy Hero Header Card --}}
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[34%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-20 -top-24 h-72 w-72 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-10 top-10 h-44 w-44 rounded-full bg-[#F2F8FF]"></div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-dentra-muted">
                        <a href="{{ route('dashboard') }}" class="hover:text-dentra-blue">Clinic</a>
                        <span aria-hidden="true">›</span>
                        <span aria-current="page" class="font-semibold text-dentra-blue">Queue</span>
                    </nav>
                    <p class="mt-3 text-xs font-medium text-dentra-muted">{{ $tenant->name }}</p>
                    <h1 class="mt-0.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink sm:text-[36px]">Queue Management</h1>
                    <p class="mt-1.5 text-sm text-dentra-secondary">
                        {{ \Carbon\Carbon::parse($date)->format('l, d F Y') }} · Call patients in priority order and track live chair progress.
                    </p>
                </div>

                @if ($canCreate)
                    <button
                        type="button"
                        x-on:click="walkInOpen = !walkInOpen"
                        :aria-expanded="walkInOpen.toString()"
                        aria-controls="walkin-panel"
                        class="dentra-btn-primary w-full sm:w-auto"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        <span x-text="walkInOpen ? 'Close Walk-in Form' : 'Add Walk-in Patient'"></span>
                    </button>
                @endif
            </div>
        </section>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="dentra-card flex items-start justify-between p-5">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Total Tickets</p>
                    <p class="mt-2 text-3xl font-bold text-dentra-ink tabular-nums">{{ $totalTickets }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted tabular-nums">{{ $completedCount }} completed · {{ $skippedCount }} skipped</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-pale text-dentra-blue" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M8 6h11M8 12h11M8 18h7" />
                        <circle cx="4.5" cy="6" r="1" fill="currentColor" stroke="none" />
                        <circle cx="4.5" cy="12" r="1" fill="currentColor" stroke="none" />
                        <circle cx="4.5" cy="18" r="1" fill="currentColor" stroke="none" />
                    </svg>
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-5">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Waiting</p>
                    <p class="mt-2 text-3xl font-bold text-[#B87414] tabular-nums">{{ $waitingCount }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Ready to be called</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-amberSoft text-[#B87414]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" d="M12 7v5l3 2" />
                    </svg>
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-5">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Called</p>
                    <p class="mt-2 text-3xl font-bold text-dentra-blueDark tabular-nums">{{ $calledCount }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Awaiting chair entry</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-pale text-dentra-blue" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5 6 9H3v6h3l5 4V5Zm4.5 3.5a5 5 0 0 1 0 7" />
                    </svg>
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-5">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">In Service</p>
                    <p class="mt-2 text-3xl font-bold text-[#1D7F74] tabular-nums">{{ $servingCount }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted tabular-nums">{{ $noShowCount }} no-show · {{ $cancelledCount }} cancelled</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-tealSoft text-[#1D7F74]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                    </svg>
                </span>
            </div>
        </div>

        {{-- Collapsible Walk-in Registration Panel --}}
        @if ($canCreate)
            <section
                id="walkin-panel"
                x-show="walkInOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 -translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-cloak
                aria-labelledby="walkin-heading"
                class="dentra-card p-6"
            >
                <div>
                    <h2 id="walkin-heading" class="text-base font-bold text-dentra-ink">Register Walk-in Patient</h2>
                    <p class="mt-0.5 text-xs text-dentra-secondary">
                        Issue a new queue ticket directly for an active patient without an appointment.
                    </p>
                </div>

                @if ($errors->any())
                    <div role="alert" class="mt-4 rounded-[16px] border border-[#F3CFD8] bg-dentra-dangerSoft px-4 py-3 text-sm text-[#A62E44]">
                        <p class="font-semibold">Please fix the following before issuing a ticket:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('clinic.queues.store') }}" class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @csrf

                    <div>
                        <label for="walkin_patient_id" class="block text-sm font-medium text-dentra-ink">
                            Patient <span class="text-dentra-danger" aria-hidden="true">*</span>
                        </label>
                        <select id="walkin_patient_id" name="patient_id" required class="dentra-input mt-1.5">
                            <option value="">Select active patient...</option>
                            @foreach ($patients as $patient)
                                <option value="{{ $patient->id }}" @selected(old('patient_id') == $patient->id)>
                                    {{ trim($patient->first_name . ' ' . $patient->last_name) }} ({{ $patient->patient_number }})
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')
                            <p role="alert" class="mt-1 text-xs font-medium text-[#A62E44]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="walkin_branch_id" class="block text-sm font-medium text-dentra-ink">Branch</label>
                        <select id="walkin_branch_id" name="branch_id" class="dentra-input mt-1.5">
                            <option value="">Main / Default Branch</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>
                                    {{ $branch->name }}@if ($branch->is_main) (Main) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="walkin_doctor_id" class="block text-sm font-medium text-dentra-ink">Doctor (optional)</label>
                        <select id="walkin_doctor_id" name="doctor_id" class="dentra-input mt-1.5">
                            <option value="">Any available doctor</option>
                            @foreach ($doctors as $doctor)
                                <option
                                    value="{{ $doctor->id }}"
                                    data-branch-id="{{ $doctor->branch_id ?? '' }}"
                                    @selected(old('doctor_id') == $doctor->id)
                                >
                                    {{ $doctor->name }} ({{ $doctor->doctor_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="walkin_queue_date" class="block text-sm font-medium text-dentra-ink">Queue date</label>
                        <input
                            id="walkin_queue_date"
                            type="date"
                            name="queue_date"
                            min="{{ $today }}"
                            value="{{ old('queue_date', max($date, $today)) }}"
                            required
                            class="dentra-input mt-1.5"
                        >
                    </div>

                    @if ($canUpdate)
                        <div>
                            <label for="walkin_priority" class="block text-sm font-medium text-dentra-ink">Priority</label>
                            <select id="walkin_priority" name="priority" class="dentra-input mt-1.5">
                                @foreach ($priorities as $priorityOption)
                                    <option value="{{ $priorityOption }}" @selected(old('priority', 'normal') === $priorityOption)>
                                        {{ ucfirst($priorityOption) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="walkin_notes" class="block text-sm font-medium text-dentra-ink">Notes (optional)</label>
                        <input
                            id="walkin_notes"
                            type="text"
                            name="notes"
                            maxlength="1000"
                            value="{{ old('notes') }}"
                            placeholder="Reason for visit or desk note"
                            class="dentra-input mt-1.5"
                        >
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 md:col-span-2 lg:col-span-3">
                        <button type="button" x-on:click="walkInOpen = false" class="dentra-btn-secondary">Cancel</button>
                        <button type="submit" class="dentra-btn-primary">Issue Queue Ticket</button>
                    </div>
                </form>
            </section>
        @endif

        {{-- Call Next Bar --}}
        @if ($canUpdate)
            <section aria-labelledby="call-next-heading" class="dentra-card p-5 sm:p-6">
                <form method="POST" action="{{ route('clinic.queues.call-next') }}" class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    @csrf
                    <input type="hidden" name="date" value="{{ $date }}">

                    <div>
                        <h2 id="call-next-heading" class="text-base font-bold text-dentra-ink">Call Next Patient</h2>
                        <p class="mt-0.5 text-xs text-dentra-secondary">
                            Order: Emergency → Priority → Normal (first come, first served).
                            @if ($isViewingPast)
                                <span class="font-semibold text-[#B87414]">Viewing past date ({{ $date }}).</span>
                            @endif
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3 lg:w-[560px]">
                        <div>
                            <label for="call_next_branch" class="sr-only">Filter Call Next by branch</label>
                            <select id="call_next_branch" name="branch_id" class="dentra-input">
                                <option value="">All branches</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="call_next_doctor" class="sr-only">Filter Call Next by doctor</label>
                            <select id="call_next_doctor" name="doctor_id" class="dentra-input">
                                <option value="">Any doctor</option>
                                @foreach ($doctors as $doctor)
                                    <option value="{{ $doctor->id }}" @selected(old('doctor_id') == $doctor->id)>
                                        {{ $doctor->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="dentra-btn-primary w-full">
                            Call Next ({{ $waitingCount }})
                        </button>
                    </div>
                </form>
            </section>
        @endif

        {{-- Queue Directory --}}
        <section aria-labelledby="queue-directory-heading" class="dentra-card overflow-hidden">
            <div class="border-b border-dentra-border p-5 sm:p-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[14px] bg-dentra-pale text-dentra-blue" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M8 6h11M8 12h11M8 18h7" />
                            </svg>
                        </span>
                        <div>
                            <h2 id="queue-directory-heading" class="text-base font-bold text-dentra-ink">Queue Directory</h2>
                            <p class="text-xs text-dentra-muted">Manage active tickets and transition statuses.</p>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('clinic.queues.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
                        <div class="min-w-[190px] flex-1 sm:flex-initial">
                            <label for="queue_search" class="sr-only">Search ticket or patient</label>
                            <input id="queue_search" type="search" name="search" value="{{ $search }}" placeholder="Search ticket or patient..." class="dentra-input">
                        </div>

                        <div>
                            <label for="queue_date_filter" class="sr-only">Filter by queue date</label>
                            <input id="queue_date_filter" type="date" name="date" value="{{ $date }}" class="dentra-input">
                        </div>

                        <div>
                            <label for="queue_status_filter" class="sr-only">Filter by ticket status</label>
                            <select id="queue_status_filter" name="status" class="dentra-input">
                                <option value="">All statuses</option>
                                @foreach (['waiting' => 'Waiting', 'called' => 'Called', 'serving' => 'In Service', 'skipped' => 'Skipped', 'completed' => 'Completed', 'no_show' => 'No-show', 'cancelled' => 'Cancelled'] as $stVal => $stLabel)
                                    <option value="{{ $stVal }}" @selected($status === $stVal)>{{ $stLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="submit" class="dentra-btn-navy">Filter</button>
                            @if ($hasActiveFilter)
                                <a href="{{ route('clinic.queues.index') }}" class="dentra-btn-secondary">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            @if ($queues->isNotEmpty())
                <div class="divide-y divide-dentra-border md:hidden">
                    @foreach ($queues as $queue)
                        @php
                            $patientName = trim(($queue->patient->first_name ?? '') . ' ' . ($queue->patient->last_name ?? ''));
                        @endphp
                        <article class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="rounded-xl bg-dentra-pale px-2.5 py-1 text-sm font-bold text-dentra-blueDark tabular-nums">
                                        {{ $queue->ticket_number }}
                                    </span>
                                    @if ($queue->priority !== 'normal')
                                        <x-status-badge :status="$queue->priority" />
                                    @endif
                                </div>
                                <x-status-badge :status="$queue->status" />
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-dentra-ink">{{ $patientName ?: 'Unknown patient' }}</p>
                                <p class="text-xs text-dentra-secondary">
                                    {{ $queue->patient->patient_number ?? 'Walk-in' }} · {{ $queue->doctor->name ?? 'Unassigned' }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                @if ($canUpdate)
                                    @include('clinic.queues._actions', ['queue' => $queue, 'queueService' => $queueService])
                                @endif
                                <a href="{{ route('clinic.queues.show', $queue) }}" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle">
                                    Details
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-dentra-border bg-dentra-subtle text-[11px] font-semibold uppercase tracking-[0.08em] text-dentra-muted">
                                <th scope="col" class="px-6 py-4">Ticket</th>
                                <th scope="col" class="px-6 py-4">Patient</th>
                                <th scope="col" class="px-6 py-4">Doctor & Branch</th>
                                <th scope="col" class="px-6 py-4">Status</th>
                                <th scope="col" class="px-6 py-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF3F8]">
                            @foreach ($queues as $queue)
                                @php
                                    $patientName = trim(($queue->patient->first_name ?? '') . ' ' . ($queue->patient->last_name ?? ''));
                                @endphp
                                <tr class="transition-colors hover:bg-[#F9FBFE]">
                                    <td class="whitespace-nowrap px-6 py-4 align-middle">
                                        <div class="flex items-center gap-2">
                                            <span class="rounded-xl bg-dentra-pale px-3 py-1 text-sm font-bold text-dentra-blueDark tabular-nums">
                                                {{ $queue->ticket_number }}
                                            </span>
                                            @if ($queue->priority !== 'normal')
                                                <x-status-badge :status="$queue->priority" />
                                            @endif
                                        </div>
                                        <p class="mt-1 text-xs text-dentra-muted">{{ $queue->appointment_id ? 'From appointment' : 'Walk-in' }}</p>
                                    </td>
                                    <td class="px-6 py-4 align-middle">
                                        @if ($canViewPatient && $queue->patient)
                                            <a href="{{ route('clinic.patients.show', $queue->patient) }}" class="font-semibold text-dentra-ink hover:text-dentra-blue hover:underline">
                                                {{ $patientName ?: 'Unknown patient' }}
                                            </a>
                                        @else
                                            <p class="font-semibold text-dentra-ink">{{ $patientName ?: 'Unknown patient' }}</p>
                                        @endif
                                        <p class="text-xs text-dentra-muted tabular-nums">{{ $queue->patient->patient_number ?? '—' }}</p>
                                    </td>
                                    <td class="px-6 py-4 align-middle">
                                        <p class="font-medium text-dentra-ink">{{ $queue->doctor->name ?? 'Unassigned' }}</p>
                                        <p class="text-xs text-dentra-muted">{{ $queue->branch->name ?? 'Main branch' }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle">
                                        <x-status-badge :status="$queue->status" />
                                    </td>
                                    <td class="px-6 py-4 align-middle">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @if ($canUpdate)
                                                @include('clinic.queues._actions', ['queue' => $queue, 'queueService' => $queueService])
                                            @endif
                                            <a
                                                href="{{ route('clinic.queues.show', $queue) }}"
                                                aria-label="View details for ticket {{ $queue->ticket_number }}"
                                                class="inline-flex min-h-[40px] items-center justify-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle"
                                            >
                                                Details
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($queues->hasPages())
                    <div class="border-t border-dentra-border px-6 py-4">
                        {{ $queues->links() }}
                    </div>
                @endif
            @else
                <div class="p-12 text-center">
                    <p class="text-base font-semibold text-dentra-ink">
                        {{ $hasActiveFilter ? 'No queue tickets match these filters' : 'No queue tickets for this date' }}
                    </p>
                    <p class="mt-1 text-sm text-dentra-secondary">
                        @if ($hasActiveFilter)
                            Clear your search or status filter to see all tickets for {{ $date }}.
                        @elseif ($canCreate)
                            Check in a scheduled appointment or click Add Walk-in Patient above.
                        @else
                            Tickets appear here once front desk staff check patients in.
                        @endif
                    </p>
                    @if ($hasActiveFilter)
                        <a href="{{ route('clinic.queues.index') }}" class="dentra-btn-secondary mt-4">Reset filters</a>
                    @endif
                </div>
            @endif
        </section>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const branchSelect = document.getElementById('walkin_branch_id');
                const doctorSelect = document.getElementById('walkin_doctor_id');
                if (!branchSelect || !doctorSelect) return;

                function syncDoctors() {
                    const selectedBranch = branchSelect.value;
                    Array.from(doctorSelect.options).forEach(function (option) {
                        if (!option.value) return;
                        const docBranch = option.dataset.branchId || '';
                        const matches = !selectedBranch || !docBranch || docBranch === selectedBranch;
                        option.hidden = !matches;
                        option.disabled = !matches;
                    });
                    const activeOption = doctorSelect.options[doctorSelect.selectedIndex];
                    if (activeOption && activeOption.disabled) {
                        doctorSelect.value = '';
                    }
                }

                branchSelect.addEventListener('change', syncDoctors);
                syncDoctors();
            });
        </script>
    @endpush
</x-app-layout>
