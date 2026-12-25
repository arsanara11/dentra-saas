<x-app-layout title="Billing & Invoices">
    @php
        $currency = $tenant->currency ?: 'IDR';
        $hasActiveFilter = $search !== '' || ! empty($status) || ! empty($dateFrom) || ! empty($dateTo);
    @endphp

    <div class="space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[34%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-20 -top-24 h-72 w-72 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-10 h-44 w-44 rounded-full bg-[#F2F8FF]"></div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Financial Operations</p>
                    <h1 class="mt-1.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink sm:text-[36px]">Billing & Invoices</h1>
                    <p class="mt-1.5 max-w-xl text-sm text-dentra-secondary">
                        Generate itemized patient invoices from dental treatments, collect payments, and track clinic balances.
                    </p>
                </div>

                @canDent('billing.manage')
                    <a href="{{ route('clinic.invoices.create') }}" class="dentra-btn-primary w-full px-6 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        <span>New Invoice</span>
                    </a>
                @endcanDent
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="dentra-card p-6">
                <p class="text-xs font-medium text-dentra-secondary">Total Billed</p>
                <p class="mt-2.5 text-2xl font-bold text-dentra-ink tabular-nums">{{ $currency }} {{ number_format((float) ($summary->total_billed ?? 0), 0, '.', ',') }}</p>
                <p class="mt-1 text-xs text-dentra-muted">{{ number_format((int) ($summary->total_count ?? 0)) }} invoices in view</p>
            </div>
            <div class="dentra-card p-6">
                <p class="text-xs font-medium text-dentra-secondary">Collected</p>
                <p class="mt-2.5 text-2xl font-bold text-[#24824E] tabular-nums">{{ $currency }} {{ number_format((float) ($summary->total_collected ?? 0), 0, '.', ',') }}</p>
                <p class="mt-1 text-xs text-dentra-muted">Received payments</p>
            </div>
            <div class="dentra-card p-6">
                <p class="text-xs font-medium text-dentra-secondary">Outstanding Balance</p>
                <p class="mt-2.5 text-2xl font-bold text-[#B87414] tabular-nums">{{ $currency }} {{ number_format((float) ($summary->total_outstanding ?? 0), 0, '.', ',') }}</p>
                <p class="mt-1 text-xs text-dentra-muted">Remaining unpaid</p>
            </div>
            <div class="dentra-card p-6">
                <p class="text-xs font-medium text-dentra-secondary">Open Invoices</p>
                <p class="mt-2.5 text-2xl font-bold text-dentra-blueDark tabular-nums">{{ number_format((int) ($summary->open_count ?? 0)) }}</p>
                <p class="mt-1 text-xs text-dentra-muted">Unpaid or partially paid</p>
            </div>
        </div>

        <section class="dentra-card overflow-hidden">
            <div class="border-b border-dentra-border p-5 sm:p-6">
                <form method="GET" action="{{ route('clinic.invoices.index') }}" class="grid grid-cols-1 gap-4 md:grid-cols-12">
                    <div class="md:col-span-5">
                        <label for="inv_search" class="block text-xs font-semibold text-dentra-ink">Search Invoices</label>
                        <input id="inv_search" type="search" name="search" value="{{ $search }}" placeholder="Invoice number, patient name, or PAT number..." class="dentra-input mt-1.5">
                    </div>
                    <div class="md:col-span-3">
                        <label for="inv_status" class="block text-xs font-semibold text-dentra-ink">Status</label>
                        <select id="inv_status" name="status" class="dentra-select mt-1.5">
                            <option value="">All statuses</option>
                            <option value="unpaid" @selected($status === 'unpaid')>Unpaid</option>
                            <option value="partial" @selected($status === 'partial')>Partial</option>
                            <option value="paid" @selected($status === 'paid')>Paid</option>
                            <option value="void" @selected($status === 'void')>Void</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label for="inv_from" class="block text-xs font-semibold text-dentra-ink">From</label>
                        <input id="inv_from" type="date" name="date_from" value="{{ $dateFrom }}" class="dentra-input mt-1.5">
                    </div>
                    <div class="md:col-span-2">
                        <label for="inv_to" class="block text-xs font-semibold text-dentra-ink">To</label>
                        <input id="inv_to" type="date" name="date_to" value="{{ $dateTo }}" class="dentra-input mt-1.5">
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5 md:col-span-12">
                        <button type="submit" class="dentra-btn-navy">Apply Filters</button>
                        @if ($hasActiveFilter)
                            <a href="{{ route('clinic.invoices.index') }}" class="dentra-btn-secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($invoices->isNotEmpty())
                <div class="divide-y divide-dentra-border md:hidden">
                    @foreach ($invoices as $invoice)
                        <article class="space-y-2.5 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-bold text-dentra-ink tabular-nums">{{ $invoice->invoice_number }}</p>
                                    <p class="text-xs text-dentra-secondary">{{ $invoice->patient?->full_name ?: 'Unknown patient' }}</p>
                                </div>
                                <x-status-badge :status="$invoice->status" />
                            </div>
                            <div class="flex items-center justify-between text-xs text-dentra-secondary tabular-nums">
                                <span>Issued {{ $invoice->issued_at?->format('d M Y') }}</span>
                                <span class="font-bold text-dentra-ink">{{ $currency }} {{ number_format((float) $invoice->total_amount, 0, '.', ',') }}</span>
                            </div>
                            <a href="{{ route('clinic.invoices.show', $invoice) }}" class="dentra-btn-soft w-full">Open Invoice</a>
                        </article>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-dentra-border bg-dentra-subtle text-[11px] font-semibold uppercase tracking-[0.08em] text-dentra-muted">
                                <th class="px-6 py-4">Invoice</th>
                                <th class="px-6 py-4">Patient</th>
                                <th class="px-6 py-4">Issued</th>
                                <th class="px-6 py-4 text-right">Total</th>
                                <th class="px-6 py-4 text-right">Paid</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF3F8]">
                            @foreach ($invoices as $invoice)
                                <tr class="transition-colors hover:bg-[#F9FBFE]">
                                    <td class="whitespace-nowrap px-6 py-4 font-bold text-dentra-ink tabular-nums">
                                        {{ $invoice->invoice_number }}
                                        @if ($invoice->branch)
                                            <span class="block text-xs font-normal text-dentra-muted">{{ $invoice->branch->name }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="font-semibold text-dentra-ink">{{ $invoice->patient?->full_name ?: 'Unknown patient' }}</p>
                                        <p class="text-xs text-dentra-muted tabular-nums">{{ $invoice->patient?->patient_number }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-dentra-secondary tabular-nums">{{ $invoice->issued_at?->format('d M Y') }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right font-semibold text-dentra-ink tabular-nums">{{ $currency }} {{ number_format((float) $invoice->total_amount, 0, '.', ',') }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-dentra-secondary tabular-nums">{{ $currency }} {{ number_format((float) $invoice->paid_amount, 0, '.', ',') }}</td>
                                    <td class="whitespace-nowrap px-6 py-4"><x-status-badge :status="$invoice->status" /></td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <a href="{{ route('clinic.invoices.show', $invoice) }}" class="dentra-btn-soft">Open</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($invoices->hasPages())
                    <div class="border-t border-dentra-border px-6 py-4">{{ $invoices->links() }}</div>
                @endif
            @else
                <div class="p-12 text-center">
                    <p class="text-base font-semibold text-dentra-ink">{{ $hasActiveFilter ? 'No invoices match these filters' : 'No invoices created yet' }}</p>
                    <p class="mt-1 text-sm text-dentra-secondary">Create an invoice directly or generate one from any completed dental record.</p>
                    @canDent('billing.manage')
                        <a href="{{ route('clinic.invoices.create') }}" class="dentra-btn-primary mt-4">New Invoice</a>
                    @endcanDent
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
