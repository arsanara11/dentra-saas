<x-app-layout title="Dental Record #{{ $record->id }}">
    @php
        $activeTenant = app(\App\Support\TenantContext::class)->get();
        $currency = $activeTenant?->currency ?: 'IDR';
    @endphp

    <div class="mx-auto max-w-5xl space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[30%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-20 h-60 w-60 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-8 h-36 w-36 rounded-full bg-[#F2F8FF]"></div>
            </div>
            <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Clinical Management</p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl">Dental Record #{{ $record->id }}</h1>
                        <x-status-badge :status="$record->status" />
                    </div>
                    <p class="mt-1 text-sm text-dentra-secondary">
                        {{ $record->patient?->full_name ?: 'Unknown patient' }}
                        @if ($record->patient?->patient_number) (<span class="tabular-nums">{{ $record->patient->patient_number }}</span>) @endif
                        @if ($record->examined_at) · Examined <span class="tabular-nums">{{ $record->examined_at->format('d M Y, H:i') }}</span> @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($record->isInProgress())
                        @canDent('dental_records.update')
                            <form method="POST" action="{{ route('clinic.dental-records.complete', $record) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center rounded-[15px] bg-dentra-emerald px-5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#258552]">
                                    Complete Visit
                                </button>
                            </form>
                        @endcanDent
                    @endif

                    @if ($record->invoice && $record->invoice->status !== 'void')
                        @canDent('billing.view')
                            <a href="{{ route('clinic.invoices.show', $record->invoice) }}" class="dentra-btn-soft">
                                View Invoice ({{ $record->invoice->invoice_number }})
                            </a>
                        @endcanDent
                    @else
                        @canDent('billing.manage')
                            <a href="{{ route('clinic.invoices.create', ['dental_record_id' => $record->id]) }}" class="dentra-btn-navy">
                                Create Invoice
                            </a>
                        @endcanDent
                    @endif

                    @canDent('dental_records.update')
                        <a href="{{ route('clinic.dental-records.edit', $record) }}" class="dentra-btn-primary">Edit Record</a>
                    @endcanDent

                    <a href="{{ route('clinic.dental-records.index') }}" class="dentra-btn-secondary">Back</a>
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
                        </dd>
                    </div>
                    @if ($record->queue)
                        <div class="flex flex-col gap-1 py-3">
                            <dt class="text-xs font-medium text-dentra-muted">Linked Queue Ticket</dt>
                            <dd class="font-medium text-dentra-ink tabular-nums">
                                @canDent('queues.view')
                                    <a href="{{ route('clinic.queues.show', $record->queue) }}" class="font-semibold text-dentra-blueDark hover:underline">
                                        Ticket {{ $record->queue->ticket_number }}
                                    </a>
                                @else
                                    Ticket {{ $record->queue->ticket_number }}
                                @endcanDent
                                <span class="ml-2"><x-status-badge :status="$record->queue->status" /></span>
                            </dd>
                        </div>
                    @endif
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
                            </dd>
                        </div>
                    @endif
                    <div class="flex flex-col gap-1 py-3">
                        <dt class="text-xs font-medium text-dentra-muted">Examined At</dt>
                        <dd class="font-medium text-dentra-ink tabular-nums">{{ $record->examined_at?->format('d M Y, H:i') ?? '—' }}</dd>
                    </div>
                    @if ($record->completed_at)
                        <div class="flex flex-col gap-1 py-3">
                            <dt class="text-xs font-medium text-dentra-muted">Completed At</dt>
                            <dd class="font-medium text-dentra-ink tabular-nums">{{ $record->completed_at->format('d M Y, H:i') }}</dd>
                        </div>
                    @endif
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

            <div class="space-y-6 lg:col-span-8">
                <section class="dentra-card p-6">
                    <h2 class="text-base font-bold text-dentra-ink">Clinical Documentation</h2>

                    <dl class="mt-5 space-y-4 text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-dentra-muted">Chief Complaint</dt>
                            <dd class="mt-1.5 whitespace-pre-line rounded-[18px] bg-dentra-subtle p-4 text-dentra-ink">{{ $record->chief_complaint ?: 'No chief complaint recorded.' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-dentra-muted">Diagnosis</dt>
                            <dd class="mt-1.5 whitespace-pre-line rounded-[18px] bg-dentra-subtle p-4 text-dentra-ink">{{ $record->diagnosis ?: 'Diagnosis pending.' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-dentra-muted">Treatment Summary</dt>
                            <dd class="mt-1.5 whitespace-pre-line rounded-[18px] bg-dentra-subtle p-4 text-dentra-ink">{{ $record->treatment ?: 'No narrative treatment summary recorded.' }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-dentra-muted">Prescription</dt>
                                <dd class="mt-1.5 whitespace-pre-line rounded-[18px] bg-dentra-subtle p-4 text-dentra-ink">{{ $record->prescription ?: 'No prescription recorded.' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-dentra-muted">Clinical Notes</dt>
                                <dd class="mt-1.5 whitespace-pre-line rounded-[18px] bg-dentra-subtle p-4 text-dentra-ink">{{ $record->clinical_notes ?: 'No additional notes recorded.' }}</dd>
                            </div>
                        </div>
                    </dl>
                </section>

                {{-- Structured Procedure Items --}}
                <section class="dentra-card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-dentra-border px-6 py-4">
                        <h2 class="text-base font-bold text-dentra-ink">Procedures & FDI Items</h2>
                        <span class="rounded-full bg-dentra-pale px-3 py-1 text-xs font-semibold text-dentra-blueDark tabular-nums">
                            {{ $currency }} {{ number_format($record->items_total, 0, '.', ',') }}
                        </span>
                    </div>

                    @if ($record->items->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead>
                                    <tr class="border-b border-dentra-border bg-dentra-subtle text-[11px] font-semibold uppercase tracking-[0.08em] text-dentra-muted">
                                        <th class="px-6 py-3">Procedure</th>
                                        <th class="px-4 py-3">Tooth (FDI)</th>
                                        <th class="px-4 py-3 text-right">Qty</th>
                                        <th class="px-4 py-3 text-right">Unit Price</th>
                                        <th class="px-6 py-3 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#EEF3F8]">
                                    @foreach ($record->items as $item)
                                        <tr>
                                            <td class="px-6 py-3.5">
                                                <p class="font-semibold text-dentra-ink">{{ $item->name }}</p>
                                                @if ($item->notes)
                                                    <p class="text-xs text-dentra-muted">{{ $item->notes }}</p>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3.5 tabular-nums">
                                                @if ($item->tooth_number)
                                                    <span class="rounded-lg bg-dentra-pale px-2.5 py-1 text-xs font-semibold text-dentra-blueDark">#{{ $item->tooth_number }}</span>
                                                @else
                                                    <span class="text-xs text-dentra-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3.5 text-right tabular-nums">{{ $item->quantity }}</td>
                                            <td class="px-4 py-3.5 text-right tabular-nums">{{ $currency }} {{ number_format((float) $item->unit_price, 0, '.', ',') }}</td>
                                            <td class="px-6 py-3.5 text-right font-semibold text-dentra-ink tabular-nums">{{ $currency }} {{ number_format($item->line_total, 0, '.', ',') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="p-6 text-sm text-dentra-secondary">No structured procedure line items added for this record.</p>
                    @endif
                </section>

                {{-- Revision History --}}
                @if ($record->revisions->isNotEmpty())
                    <section class="dentra-card p-6">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-dentra-ink">Amendment History</h2>
                            <span class="rounded-full bg-dentra-amberSoft px-3 py-1 text-xs font-semibold text-[#B87414] tabular-nums">
                                {{ $record->revisions->count() }} {{ \Illuminate\Support\Str::plural('revision', $record->revisions->count()) }}
                            </span>
                        </div>
                        <ol class="mt-4 space-y-3">
                            @foreach ($record->revisions as $rev)
                                <li class="rounded-[16px] border border-[#EEF3F8] bg-dentra-subtle p-4 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold text-dentra-ink">Amended by {{ $rev->editor?->name ?? 'Staff' }}</span>
                                        <time class="text-dentra-muted tabular-nums">{{ $rev->created_at?->format('d M Y, H:i') }}</time>
                                    </div>
                                    @if ($rev->reason)
                                        <p class="mt-1.5 text-dentra-ink">Reason: {{ $rev->reason }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
