<x-app-layout title="Invoice {{ $invoice->invoice_number }}">
    @php
        $currency = $tenant->currency ?: 'IDR';
        $balanceDue = $invoice->balance_due;
        $canAcceptPayment = in_array($invoice->status, [\App\Models\Invoice::STATUS_UNPAID, \App\Models\Invoice::STATUS_PARTIAL], true) && $balanceDue > 0;
        $canVoid = $invoice->status !== \App\Models\Invoice::STATUS_VOID && (float) $invoice->paid_amount <= 0;
    @endphp

    @push('styles')
        <style>
            @media print {
                aside, header, .no-print { display: none !important; }
                body { background: #ffffff !important; }
                main { padding: 0 !important; }
                .dentra-card, .dentra-hero-card { box-shadow: none !important; border: 1px solid #d5e0ec !important; }
            }
        </style>
    @endpush

    <div class="mx-auto max-w-5xl space-y-6">
        <div class="no-print flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Financial Operations</p>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl tabular-nums">{{ $invoice->invoice_number }}</h1>
                    <x-status-badge :status="$invoice->status" />
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" onclick="window.print()" class="dentra-btn-secondary">Print Receipt</button>

                @if ($canVoid)
                    @canDent('billing.manage')
                        <form
                            method="POST"
                            action="{{ route('clinic.invoices.void', $invoice) }}"
                            data-confirm-title="Void {{ $invoice->invoice_number }}?"
                            data-confirm-message="This marks the invoice as void and cancels the balance due."
                            data-confirm-warning="Voiding cannot be undone. Only unpaid invoices can be voided."
                            data-confirm-button="Void Invoice"
                            data-confirm-tone="danger"
                        >
                            @csrf
                            <button type="submit" class="inline-flex min-h-[44px] items-center rounded-[15px] border border-[#F3CFD8] bg-white px-4 text-sm font-semibold text-[#C23B53] hover:bg-dentra-dangerSoft">
                                Void Invoice
                            </button>
                        </form>
                    @endcanDent
                @endif

                <a href="{{ route('clinic.invoices.index') }}" class="dentra-btn-secondary">Back to Billing</a>
            </div>
        </div>

        @if ($errors->any())
            <div role="alert" class="no-print rounded-[20px] border border-[#F3CFD8] bg-dentra-dangerSoft px-5 py-4 text-sm text-[#A62E44]">
                <ul class="list-disc space-y-1 pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Printable Invoice Sheet --}}
            <section class="dentra-card p-6 sm:p-8 lg:col-span-8">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-dentra-border pb-6">
                    <div>
                        <p class="text-lg font-bold text-dentra-ink">{{ $tenant->name }}</p>
                        @if ($invoice->branch)
                            <p class="text-xs font-medium text-dentra-secondary">{{ $invoice->branch->name }} ({{ $invoice->branch->code }})</p>
                            @if ($invoice->branch->address)
                                <p class="mt-0.5 text-xs text-dentra-muted">{{ $invoice->branch->address }}</p>
                            @endif
                        @endif
                    </div>
                    <div class="text-left sm:text-right tabular-nums">
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-dentra-muted">Invoice</p>
                        <p class="text-lg font-bold text-dentra-ink">{{ $invoice->invoice_number }}</p>
                        <p class="mt-1 text-xs text-dentra-secondary">Issued: {{ $invoice->issued_at?->format('d M Y') }}</p>
                        @if ($invoice->due_date)
                            <p class="text-xs text-dentra-secondary">Due: {{ $invoice->due_date->format('d M Y') }}</p>
                        @endif
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-[18px] bg-dentra-subtle p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">Billed To</p>
                        <p class="mt-1 text-sm font-bold text-dentra-ink">{{ $invoice->patient?->full_name ?: 'Unknown patient' }}</p>
                        <p class="text-xs text-dentra-secondary tabular-nums">{{ $invoice->patient?->patient_number }}</p>
                        @if ($invoice->patient?->phone)
                            <p class="mt-0.5 text-xs text-dentra-muted tabular-nums">{{ $invoice->patient->phone }}</p>
                        @endif
                    </div>
                    <div class="rounded-[18px] bg-dentra-subtle p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">Clinical Reference</p>
                        @if ($invoice->dentalRecord)
                            <p class="mt-1 text-sm font-semibold text-dentra-ink">Dental Record #{{ $invoice->dentalRecord->id }}</p>
                            <p class="text-xs text-dentra-secondary">{{ $invoice->dentalRecord->doctor?->name ?? 'Attending doctor' }}</p>
                        @else
                            <p class="mt-1 text-sm text-dentra-secondary">Direct clinic billing</p>
                        @endif
                    </div>
                </div>

                <div class="mt-6 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-dentra-border text-[11px] font-semibold uppercase tracking-[0.08em] text-dentra-muted">
                                <th class="py-3 pr-4">Item</th>
                                <th class="px-3 py-3">FDI</th>
                                <th class="px-3 py-3 text-right">Qty</th>
                                <th class="px-3 py-3 text-right">Unit Price</th>
                                <th class="py-3 pl-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF3F8]">
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td class="py-3.5 pr-4 font-medium text-dentra-ink">{{ $item->name }}</td>
                                    <td class="px-3 py-3.5 tabular-nums text-xs text-dentra-secondary">{{ $item->tooth_number ? '#' . $item->tooth_number : '—' }}</td>
                                    <td class="px-3 py-3.5 text-right tabular-nums">{{ $item->quantity }}</td>
                                    <td class="px-3 py-3.5 text-right tabular-nums">{{ $currency }} {{ number_format((float) $item->unit_price, 0, '.', ',') }}</td>
                                    <td class="py-3.5 pl-3 text-right font-semibold text-dentra-ink tabular-nums">{{ $currency }} {{ number_format((float) $item->total_price, 0, '.', ',') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-6 flex justify-end border-t border-dentra-border pt-5">
                    <dl class="w-full max-w-xs space-y-2 text-sm tabular-nums">
                        <div class="flex justify-between">
                            <dt class="text-dentra-secondary">Subtotal</dt>
                            <dd class="font-medium text-dentra-ink">{{ $currency }} {{ number_format((float) $invoice->subtotal, 0, '.', ',') }}</dd>
                        </div>
                        @if ((float) $invoice->discount > 0)
                            <div class="flex justify-between">
                                <dt class="text-dentra-secondary">Discount</dt>
                                <dd class="font-medium text-[#24824E]">- {{ $currency }} {{ number_format((float) $invoice->discount, 0, '.', ',') }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between border-t border-dentra-border pt-2 text-base font-bold text-dentra-ink">
                            <dt>Total</dt>
                            <dd>{{ $currency }} {{ number_format((float) $invoice->total_amount, 0, '.', ',') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-dentra-secondary">Paid</dt>
                            <dd class="font-semibold text-[#24824E]">{{ $currency }} {{ number_format((float) $invoice->paid_amount, 0, '.', ',') }}</dd>
                        </div>
                        <div class="flex justify-between rounded-xl bg-dentra-pale/70 px-3 py-2 font-bold text-dentra-blueDark">
                            <dt>Balance Due</dt>
                            <dd>{{ $currency }} {{ number_format($balanceDue, 0, '.', ',') }}</dd>
                        </div>
                    </dl>
                </div>

                @if ($invoice->notes)
                    <div class="mt-6 rounded-[16px] bg-dentra-subtle p-4 text-xs text-dentra-secondary">
                        <p class="font-semibold text-dentra-ink">Notes</p>
                        <p class="mt-1 whitespace-pre-line">{{ $invoice->notes }}</p>
                    </div>
                @endif
            </section>

            {{-- Payment Collection & History --}}
            <div class="no-print space-y-6 lg:col-span-4">
                @if ($canAcceptPayment)
                    @canDent('payments.process')
                        <section class="dentra-card p-6">
                            <h2 class="text-base font-bold text-dentra-ink">Record Payment</h2>
                            <p class="mt-0.5 text-xs text-dentra-secondary">Remaining balance: <strong class="tabular-nums">{{ $currency }} {{ number_format($balanceDue, 0, '.', ',') }}</strong></p>

                            <form method="POST" action="{{ route('clinic.invoices.payments.store', $invoice) }}" class="mt-4 space-y-4">
                                @csrf
                                <div>
                                    <label for="pay_amount" class="block text-xs font-semibold text-dentra-ink">Amount ({{ $currency }}) <span class="text-red-700">*</span></label>
                                    <input
                                        id="pay_amount"
                                        type="number"
                                        name="amount"
                                        min="1"
                                        max="{{ $balanceDue }}"
                                        step="0.01"
                                        required
                                        value="{{ old('amount', $balanceDue) }}"
                                        class="dentra-input mt-1.5 tabular-nums"
                                    >
                                </div>

                                <div>
                                    <label for="pay_method" class="block text-xs font-semibold text-dentra-ink">Payment Method <span class="text-red-700">*</span></label>
                                    <select id="pay_method" name="method" required class="dentra-select mt-1.5">
                                        @foreach ($paymentMethods as $methodKey => $methodLabel)
                                            <option value="{{ $methodKey }}" @selected(old('method', 'cash') === $methodKey)>{{ $methodLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="pay_ref" class="block text-xs font-semibold text-dentra-ink">Reference / Receipt # (optional)</label>
                                    <input id="pay_ref" type="text" name="reference_number" value="{{ old('reference_number') }}" placeholder="e.g. QRIS-883920" class="dentra-input mt-1.5">
                                </div>

                                <div>
                                    <label for="pay_notes" class="block text-xs font-semibold text-dentra-ink">Notes (optional)</label>
                                    <input id="pay_notes" type="text" name="notes" value="{{ old('notes') }}" placeholder="Optional payment note" class="dentra-input mt-1.5">
                                </div>

                                <button type="submit" class="dentra-btn-primary w-full">Record Payment</button>
                            </form>
                        </section>
                    @endcanDent
                @endif

                <section class="dentra-card p-6">
                    <h2 class="text-base font-bold text-dentra-ink">Payment History</h2>
                    @if ($invoice->payments->isNotEmpty())
                        <ol class="mt-4 space-y-3">
                            @foreach ($invoice->payments as $payment)
                                <li class="rounded-[16px] border border-[#EEF3F8] bg-dentra-subtle p-3.5 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-[#24824E] tabular-nums">{{ $currency }} {{ number_format((float) $payment->amount, 0, '.', ',') }}</span>
                                        <span class="rounded-lg bg-white px-2 py-0.5 font-semibold text-dentra-ink">{{ $paymentMethods[$payment->method] ?? ucfirst($payment->method) }}</span>
                                    </div>
                                    <p class="mt-1.5 text-dentra-muted tabular-nums">
                                        {{ $payment->paid_at?->format('d M Y, H:i') }} · By {{ $payment->receiver?->name ?? 'Staff' }}
                                    </p>
                                    @if ($payment->reference_number)
                                        <p class="mt-1 text-dentra-secondary tabular-nums">Ref: {{ $payment->reference_number }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <p class="mt-3 text-xs text-dentra-secondary">No payments recorded yet.</p>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
