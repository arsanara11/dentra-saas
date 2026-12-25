<x-app-layout title="Ticket {{ $queue->ticket_number }}">
    @php
        $user = auth()->user();
        $canUpdate = $user->hasPermission('queues.update', $tenant);
        $canViewPatient = $user->hasPermission('patients.view', $tenant);
        $canViewAppointment = $user->hasPermission('appointments.view', $tenant);
        $canViewRecord = $user->hasPermission('dental_records.view', $tenant);
        $canCreateRecord = $user->hasPermission('dental_records.create', $tenant);
        $canUpdateRecord = $user->hasPermission('dental_records.update', $tenant);

        $timezone = $tenant->timezone ?: config('app.timezone');
        $nowClinic = \Carbon\Carbon::now($timezone);

        $formatTime = fn ($date) => $date
            ? $date->copy()->timezone($timezone)->format('d M Y, H:i')
            : '—';

        $minutesBetween = fn ($from, $to) => ($from && $to)
            ? (int) round($from->diffInMinutes($to, true))
            : null;

        $waitingEnd = $queue->called_at ?? ($queue->status === 'waiting' ? $nowClinic : null);
        $waitingMinutes = $minutesBetween($queue->created_at, $waitingEnd);

        $serviceEnd = $queue->completed_at ?? ($queue->status === 'serving' ? $nowClinic : null);
        $serviceMinutes = $minutesBetween($queue->started_at, $serviceEnd);

        $patientName = trim(($queue->patient->first_name ?? '') . ' ' . ($queue->patient->last_name ?? ''));
        $eventCount = $queue->events->count();

        $eventLabels = [
            'created' => 'Ticket issued',
            'called' => 'Patient called',
            'recalled' => 'Patient called again',
            'serving' => 'Service started',
            'completed' => 'Service completed',
            'skipped' => 'Ticket skipped',
            'no_show' => 'Marked as no-show',
            'cancelled' => 'Ticket cancelled',
        ];

        $eventDots = [
            'created' => 'bg-dentra-blue',
            'called' => 'bg-dentra-blue',
            'recalled' => 'bg-dentra-blueDark',
            'serving' => 'bg-dentra-teal',
            'completed' => 'bg-dentra-emerald',
            'skipped' => 'bg-dentra-amber',
            'no_show' => 'bg-slate-500',
            'cancelled' => 'bg-dentra-danger',
        ];
    @endphp

    <div class="space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[30%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-20 -top-24 h-64 w-64 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-10 h-40 w-40 rounded-full bg-[#F2F8FF]"></div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-dentra-muted">
                        <a href="{{ route('dashboard') }}" class="hover:text-dentra-blue">Clinic</a>
                        <span aria-hidden="true">›</span>
                        <a href="{{ route('clinic.queues.index', ['date' => $queue->queue_date->toDateString()]) }}" class="hover:text-dentra-blue">Queue</a>
                        <span aria-hidden="true">›</span>
                        <span aria-current="page" class="font-semibold text-dentra-blue">{{ $queue->ticket_number }}</span>
                    </nav>

                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <h1 class="text-3xl font-bold tracking-[-0.035em] text-dentra-ink tabular-nums">
                            Ticket {{ $queue->ticket_number }}
                        </h1>
                        <x-status-badge :status="$queue->status" />
                        @if ($queue->priority !== 'normal')
                            <x-status-badge :status="$queue->priority" />
                        @endif
                    </div>

                    <p class="mt-1.5 text-sm text-dentra-secondary">
                        {{ $patientName ?: 'Unknown patient' }} · {{ $queue->queue_date->format('d M Y') }} · {{ $tenant->name }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($canUpdate)
                        @include('clinic.queues._actions', ['queue' => $queue, 'queueService' => $queueService])
                    @endif
                    <a href="{{ route('clinic.queues.index', ['date' => $queue->queue_date->toDateString()]) }}" class="dentra-btn-secondary">
                        Back to Queue
                    </a>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="dentra-card p-5">
                <p class="text-xs font-medium text-dentra-muted">Waiting time</p>
                <p class="mt-2 text-2xl font-bold text-dentra-ink tabular-nums">
                    @if ($waitingMinutes !== null)
                        {{ $waitingMinutes }} min
                        @if ($queue->status === 'waiting')
                            <span class="text-xs font-medium text-dentra-secondary">(ongoing)</span>
                        @endif
                    @else
                        —
                    @endif
                </p>
            </div>
            <div class="dentra-card p-5">
                <p class="text-xs font-medium text-dentra-muted">Service duration</p>
                <p class="mt-2 text-2xl font-bold text-dentra-ink tabular-nums">
                    @if ($serviceMinutes !== null)
                        {{ $serviceMinutes }} min
                        @if ($queue->status === 'serving')
                            <span class="text-xs font-medium text-dentra-secondary">(ongoing)</span>
                        @endif
                    @else
                        —
                    @endif
                </p>
            </div>
            <div class="dentra-card p-5">
                <p class="text-xs font-medium text-dentra-muted">Call attempts</p>
                <p class="mt-2 text-2xl font-bold text-dentra-ink tabular-nums">
                    {{ $queue->events->whereIn('event_type', ['called', 'recalled'])->count() }}
                </p>
            </div>
            <div class="dentra-card p-5">
                <p class="text-xs font-medium text-dentra-muted">Source</p>
                <p class="mt-2 text-base font-semibold text-dentra-ink">{{ $queue->appointment_id ? 'Scheduled Appointment' : 'Walk-in' }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <section aria-labelledby="ticket-details-heading" class="dentra-card p-6 lg:col-span-5">
                <h2 id="ticket-details-heading" class="text-base font-bold text-dentra-ink">Ticket Details</h2>

                <dl class="mt-4 divide-y divide-[#EEF3F8] text-sm">
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Patient</dt>
                        <dd class="font-semibold text-dentra-ink sm:text-right">
                            @if ($canViewPatient && $queue->patient)
                                <a href="{{ route('clinic.patients.show', $queue->patient) }}" class="text-dentra-blueDark hover:underline">
                                    {{ $patientName ?: 'Unknown patient' }}
                                </a>
                            @else
                                {{ $patientName ?: 'Unknown patient' }}
                            @endif
                            @if ($queue->patient?->patient_number)
                                <span class="block text-xs font-normal text-dentra-muted tabular-nums">{{ $queue->patient->patient_number }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Branch</dt>
                        <dd class="font-medium text-dentra-ink sm:text-right">{{ $queue->branch->name ?? 'Main branch' }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Doctor</dt>
                        <dd class="font-medium text-dentra-ink sm:text-right">{{ $queue->doctor->name ?? 'Unassigned' }}</dd>
                    </div>
                    @if ($queue->appointment)
                        <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                            <dt class="font-medium text-dentra-muted">Linked Appointment</dt>
                            <dd class="font-medium text-dentra-ink sm:text-right">
                                @if ($canViewAppointment)
                                    <a href="{{ route('clinic.appointments.show', $queue->appointment) }}" class="font-semibold text-dentra-blueDark hover:underline">
                                        {{ $queue->appointment->appointment_date?->format('d M Y') }} · {{ \Carbon\Carbon::parse($queue->appointment->start_time)->format('H:i') }}
                                    </a>
                                @else
                                    {{ $queue->appointment->appointment_date?->format('d M Y') }} · {{ \Carbon\Carbon::parse($queue->appointment->start_time)->format('H:i') }}
                                @endif
                            </dd>
                        </div>
                    @endif
                    @if ($queue->dentalRecord)
                        <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                            <dt class="font-medium text-dentra-muted">Dental Record</dt>
                            <dd class="font-medium text-dentra-ink sm:text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                    <x-status-badge :status="$queue->dentalRecord->status" />
                                    @if ($canUpdateRecord && $queue->dentalRecord->isInProgress())
                                        <a href="{{ route('clinic.dental-records.edit', $queue->dentalRecord) }}" class="font-semibold text-dentra-blueDark hover:underline">
                                            Edit Record
                                        </a>
                                    @elseif ($canViewRecord)
                                        <a href="{{ route('clinic.dental-records.show', $queue->dentalRecord) }}" class="font-semibold text-dentra-blueDark hover:underline">
                                            View Record
                                        </a>
                                    @endif
                                </div>
                            </dd>
                        </div>
                    @elseif ($queue->status === \App\Models\Queue::STATUS_SERVING && $canCreateRecord)
                        <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                            <dt class="font-medium text-dentra-muted">Dental Record</dt>
                            <dd class="font-medium text-dentra-ink sm:text-right">
                                <a href="{{ route('clinic.dental-records.create', ['queue_id' => $queue->id]) }}" class="font-semibold text-dentra-blueDark hover:underline">
                                    Write Record →
                                </a>
                            </dd>
                        </div>
                    @endif
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Issued at</dt>
                        <dd class="font-medium text-dentra-ink tabular-nums sm:text-right">{{ $formatTime($queue->created_at) }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Called at</dt>
                        <dd class="font-medium text-dentra-ink tabular-nums sm:text-right">{{ $formatTime($queue->called_at) }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Service started</dt>
                        <dd class="font-medium text-dentra-ink tabular-nums sm:text-right">{{ $formatTime($queue->started_at) }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="font-medium text-dentra-muted">Completed at</dt>
                        <dd class="font-medium text-dentra-ink tabular-nums sm:text-right">{{ $formatTime($queue->completed_at) }}</dd>
                    </div>
                    @if ($queue->creator)
                        <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                            <dt class="font-medium text-dentra-muted">Created by</dt>
                            <dd class="font-medium text-dentra-ink sm:text-right">{{ $queue->creator->name }}</dd>
                        </div>
                    @endif
                    @if ($queue->notes)
                        <div class="py-3">
                            <dt class="font-medium text-dentra-muted">Notes</dt>
                            <dd class="mt-1 whitespace-pre-line text-dentra-ink">{{ $queue->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section aria-labelledby="activity-history-heading" class="dentra-card p-6 lg:col-span-7">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="activity-history-heading" class="text-base font-bold text-dentra-ink">Activity History</h2>
                    <span class="rounded-full bg-dentra-pale px-3 py-1 text-xs font-semibold text-dentra-blueDark tabular-nums">
                        {{ $eventCount }} {{ \Illuminate\Support\Str::plural('event', $eventCount) }}
                    </span>
                </div>

                @if ($queue->events->isNotEmpty())
                    <ol class="mt-5 space-y-3.5">
                        @foreach ($queue->events as $event)
                            @php
                                $eventType = (string) ($event->event_type ?? '');
                                $meta = is_array($event->metadata) ? $event->metadata : [];
                                $dotColor = $eventDots[$eventType] ?? 'bg-slate-500';
                                $label = $eventLabels[$eventType] ?? ucfirst(str_replace('_', ' ', $eventType));
                                $isBackfill = ! empty($meta['backfilled']);
                                $eventReason = $meta['reason'] ?? null;
                                $recallNumber = $meta['recall_number'] ?? null;
                            @endphp
                            <li class="flex gap-3.5 rounded-[18px] border border-[#EEF3F8] bg-dentra-subtle p-4">
                                <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $dotColor }}" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-semibold text-dentra-ink">{{ $label }}</p>
                                        <time class="text-xs font-medium text-dentra-muted tabular-nums">{{ $formatTime($event->created_at) }}</time>
                                    </div>
                                    <p class="mt-1 text-xs text-dentra-secondary">
                                        By {{ $event->actor->name ?? 'System' }}
                                        @if ($event->from_status || $event->to_status)
                                            · {{ $event->from_status ? ucfirst(str_replace('_', ' ', $event->from_status)) : 'New' }}
                                            → {{ ucfirst(str_replace('_', ' ', $event->to_status ?? '')) }}
                                        @endif
                                        @if (! empty($recallNumber))
                                            · Recall #{{ $recallNumber }}
                                        @endif
                                    </p>
                                    @if (! empty($eventReason))
                                        <p class="mt-2 rounded-xl border border-dentra-border bg-white px-3 py-2 text-xs text-dentra-ink">
                                            Reason: {{ $eventReason }}
                                        </p>
                                    @endif
                                    @if ($isBackfill)
                                        <p class="mt-1.5 text-xs text-dentra-muted">Recorded prior to detailed event logging.</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="mt-4 rounded-[18px] border border-dashed border-dentra-borderStrong bg-dentra-subtle p-6 text-center text-sm text-dentra-secondary">
                        No activity events recorded for this ticket yet.
                    </p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
