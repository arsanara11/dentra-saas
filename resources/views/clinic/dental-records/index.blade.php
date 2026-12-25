<x-app-layout title="Dental Records">
    @php
        $search = request('search', '');
        $selectedStatus = $status ?? request('status', '');
        $dateFrom = request('date_from', '');
        $dateTo = request('date_to', '');
        $hasActiveFilter = $search !== '' || $selectedStatus !== '' || $dateFrom !== '' || $dateTo !== '';
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Clinical Management</p>
                <h1 class="mt-1.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink sm:text-[36px]">Dental Records</h1>
                <p class="mt-1 text-sm text-dentra-secondary">
                    Manage clinical examinations, FDI tooth treatments, diagnoses, and visit finalization.
                </p>
            </div>

            @canDent('dental_records.create')
                <a href="{{ route('clinic.dental-records.create') }}" class="dentra-btn-primary w-full px-6 sm:w-auto">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                    </svg>
                    <span>New Dental Record</span>
                </a>
            @endcanDent
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="dentra-card flex items-start justify-between p-6">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Total Records</p>
                    <p class="mt-3 text-3xl font-bold text-dentra-ink tabular-nums">{{ number_format((int) ($summary->total ?? $records->total())) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Permanent clinic history</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-pale text-dentra-blue" aria-hidden="true">
                    <x-application-logo class="h-5 w-5" />
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-6">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">In Progress</p>
                    <p class="mt-3 text-3xl font-bold text-[#1D7F74] tabular-nums">{{ number_format((int) ($summary->in_progress ?? 0)) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Open chairside records</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-tealSoft text-[#1D7F74]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2" />
                        <circle cx="12" cy="12" r="9" />
                    </svg>
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-6">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Completed</p>
                    <p class="mt-3 text-3xl font-bold text-[#24824E] tabular-nums">{{ number_format((int) ($summary->completed ?? 0)) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Finalized & audit-protected</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-emeraldSoft text-[#24824E]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6l-7-3Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4" />
                    </svg>
                </span>
            </div>
        </div>

        <section aria-labelledby="records-directory-heading" class="dentra-card overflow-hidden">
            <div class="border-b border-dentra-border p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="records-directory-heading" class="text-base font-bold text-dentra-ink">Examination History</h2>
                        <p class="mt-0.5 text-xs text-dentra-muted">Clinical examinations, procedure line items, and linked queue tickets.</p>
                    </div>
                    <span class="rounded-full bg-dentra-pale px-3.5 py-1.5 text-xs font-semibold text-dentra-blueDark tabular-nums">
                        {{ number_format($records->total()) }} {{ \Illuminate\Support\Str::plural('record', $records->total()) }} found
                    </span>
                </div>

                <form method="GET" action="{{ route('clinic.dental-records.index') }}" class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-12">
                    <div class="md:col-span-5">
                        <label for="record_search" class="block text-xs font-semibold text-dentra-ink">Search Records</label>
                        <input
                            id="record_search"
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Patient name, patient number, doctor, diagnosis..."
                            class="dentra-input mt-1.5"
                        >
                    </div>

                    <div class="md:col-span-3">
                        <label for="record_status" class="block text-xs font-semibold text-dentra-ink">Status</label>
                        <select id="record_status" name="status" class="dentra-select mt-1.5">
                            <option value="">All statuses</option>
                            <option value="in_progress" @selected($selectedStatus === 'in_progress')>In Progress</option>
                            <option value="completed" @selected($selectedStatus === 'completed')>Completed</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label for="record_date_from" class="block text-xs font-semibold text-dentra-ink">From Date</label>
                        <input id="record_date_from" type="date" name="date_from" value="{{ $dateFrom }}" class="dentra-input mt-1.5">
                    </div>

                    <div class="md:col-span-2">
                        <label for="record_date_to" class="block text-xs font-semibold text-dentra-ink">To Date</label>
                        <input id="record_date_to" type="date" name="date_to" value="{{ $dateTo }}" class="dentra-input mt-1.5">
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 md:col-span-12">
                        <button type="submit" class="dentra-btn-navy">Apply Filters</button>
                        @if ($hasActiveFilter)
                            <a href="{{ route('clinic.dental-records.index') }}" class="dentra-btn-secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($records->isNotEmpty())
                <div class="divide-y divide-dentra-border md:hidden">
                    @foreach ($records as $record)
                        <article class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-dentra-ink">{{ $record->patient?->full_name ?: 'Unknown patient' }}</p>
                                    <p class="text-xs text-dentra-muted tabular-nums">
                                        {{ $record->patient?->patient_number ?: 'No patient number' }} · {{ $record->examined_at?->format('d M Y, H:i') ?? '—' }}
                                    </p>
                                </div>
                                <x-status-badge :status="$record->status" />
                            </div>
                            <p class="text-xs text-dentra-secondary">
                                Doctor: <span class="font-medium text-dentra-ink">{{ $record->doctor?->name ?? 'Unassigned' }}</span>
                                @if ($record->queue)
                                    · Ticket <span class="font-semibold text-dentra-blueDark tabular-nums">{{ $record->queue->ticket_number }}</span>
                                @endif
                            </p>
                            <p class="line-clamp-2 text-xs text-dentra-ink">{{ $record->diagnosis ?: 'Diagnosis pending.' }}</p>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <a href="{{ route('clinic.dental-records.show', $record) }}" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle">View</a>
                                @canDent('dental_records.update')
                                    <a href="{{ route('clinic.dental-records.edit', $record) }}" class="dentra-btn-soft">Edit</a>
                                @endcanDent
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-dentra-border bg-dentra-subtle text-[11px] font-semibold uppercase tracking-[0.08em] text-dentra-muted">
                                <th scope="col" class="px-6 py-4">Examined At</th>
                                <th scope="col" class="px-6 py-4">Patient</th>
                                <th scope="col" class="px-6 py-4">Doctor</th>
                                <th scope="col" class="px-6 py-4">Diagnosis & Items</th>
                                <th scope="col" class="px-6 py-4">Status</th>
                                <th scope="col" class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF3F8]">
                            @foreach ($records as $record)
                                <tr class="transition-colors hover:bg-[#F9FBFE]">
                                    <td class="whitespace-nowrap px-6 py-4 align-middle tabular-nums">
                                        <p class="font-semibold text-dentra-ink">{{ $record->examined_at?->format('d M Y') ?? '—' }}</p>
                                        <p class="text-xs text-dentra-muted">
                                            {{ $record->examined_at?->format('H:i') ?? '' }}
                                            @if ($record->queue)
                                                · <span class="font-semibold text-dentra-blueDark">{{ $record->queue->ticket_number }}</span>
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-6 py-4 align-middle">
                                        <p class="font-semibold text-dentra-ink">{{ $record->patient?->full_name ?: 'Unknown patient' }}</p>
                                        <p class="text-xs text-dentra-muted tabular-nums">{{ $record->patient?->patient_number ?: 'No patient number' }}</p>
                                    </td>
                                    <td class="px-6 py-4 align-middle text-dentra-secondary">{{ $record->doctor?->name ?? 'Unassigned' }}</td>
                                    <td class="max-w-xs px-6 py-4 align-middle text-dentra-ink">
                                        <p class="line-clamp-2">{{ $record->diagnosis ?: 'Diagnosis pending...' }}</p>
                                        @if (($record->items_count ?? 0) > 0)
                                            <p class="mt-0.5 text-xs text-dentra-muted tabular-nums">{{ $record->items_count }} {{ \Illuminate\Support\Str::plural('procedure', $record->items_count) }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle">
                                        <x-status-badge :status="$record->status" />
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <a href="{{ route('clinic.dental-records.show', $record) }}" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle">View</a>
                                            @canDent('dental_records.update')
                                                <a href="{{ route('clinic.dental-records.edit', $record) }}" class="dentra-btn-soft">Edit</a>
                                            @endcanDent
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($records->hasPages())
                    <div class="border-t border-dentra-border px-6 py-4">{{ $records->links() }}</div>
                @endif
            @else
                <div class="p-12 text-center">
                    <p class="text-base font-semibold text-dentra-ink">{{ $hasActiveFilter ? 'No dental records match these filters' : 'No dental records recorded yet' }}</p>
                    <p class="mt-1 text-sm text-dentra-secondary">{{ $hasActiveFilter ? 'Clear your filters to view all clinical records.' : 'Document clinical examinations, diagnoses, FDI treatments, and prescriptions here.' }}</p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2.5">
                        @if ($hasActiveFilter)
                            <a href="{{ route('clinic.dental-records.index') }}" class="dentra-btn-secondary">Reset filters</a>
                        @endif
                        @canDent('dental_records.create')
                            <a href="{{ route('clinic.dental-records.create') }}" class="dentra-btn-primary">New Dental Record</a>
                        @endcanDent
                    </div>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
