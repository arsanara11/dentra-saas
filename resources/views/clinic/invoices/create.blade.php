<x-app-layout title="Create Invoice">
    @php
        $currency = $tenant->currency ?: 'IDR';
        $oldItems = old('items');
        $seedItems = is_array($oldItems)
            ? array_values($oldItems)
            : ($initialItems !== [] ? $initialItems : [['service_id' => '', 'name' => '', 'quantity' => 1, 'unit_price' => 0, 'tooth_number' => '']]);

        $servicesPayload = $services->map(fn ($s) => [
            'id' => $s->id,
            'code' => $s->code,
            'name' => $s->name,
            'price' => (float) $s->price,
        ])->values()->all();

        $defaultPatientId = old('patient_id', $dentalRecord?->patient_id ?? '');
        $defaultBranchId = old('branch_id', $dentalRecord?->queue?->branch_id ?? $dentalRecord?->appointment?->branch_id ?? $branches->first()?->id ?? '');
    @endphp

    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Financial Operations</p>
                <h1 class="mt-1.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink">New Invoice</h1>
                <p class="mt-1 text-sm text-dentra-secondary">
                    @if ($dentalRecord)
                        Pre-filled from Dental Record #{{ $dentalRecord->id }} for {{ $dentalRecord->patient?->full_name }}.
                    @else
                        Create an itemized invoice for a patient visit.
                    @endif
                </p>
            </div>
            <a href="{{ route('clinic.invoices.index') }}" class="dentra-btn-secondary">Back to Billing</a>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-[20px] border border-[#F3CFD8] bg-dentra-dangerSoft px-5 py-4 text-sm text-[#A62E44]">
                <ul class="list-disc space-y-1 pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('clinic.invoices.store') }}"
            x-data="{
                services: @js($servicesPayload),
                rows: @js($seedItems),
                discount: {{ (float) old('discount', 0) }},
                addRow() {
                    this.rows.push({ service_id: '', name: '', quantity: 1, unit_price: 0, tooth_number: '' });
                },
                removeRow(index) {
                    if (this.rows.length > 1) this.rows.splice(index, 1);
                },
                pickService(index) {
                    const row = this.rows[index];
                    const svc = this.services.find(s => String(s.id) === String(row.service_id));
                    if (svc) {
                        row.name = svc.name;
                        row.unit_price = svc.price;
                    }
                },
                subtotal() {
                    return this.rows.reduce((sum, r) => sum + ((parseInt(r.quantity, 10) || 0) * (parseFloat(r.unit_price) || 0)), 0);
                },
                total() {
                    return Math.max(0, this.subtotal() - (parseFloat(this.discount) || 0));
                }
            }"
            class="space-y-6"
        >
            @csrf

            @if ($dentalRecord)
                <input type="hidden" name="dental_record_id" value="{{ $dentalRecord->id }}">
                @if ($dentalRecord->appointment_id)
                    <input type="hidden" name="appointment_id" value="{{ $dentalRecord->appointment_id }}">
                @endif
            @endif

            <section class="dentra-card p-6">
                <h2 class="text-base font-bold text-dentra-ink">Invoice Details</h2>
                <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="patient_id" class="block text-sm font-medium text-dentra-ink">Patient <span class="text-red-700">*</span></label>
                        <select id="patient_id" name="patient_id" required class="dentra-select mt-1.5">
                            <option value="">Select patient...</option>
                            @foreach ($patients as $patient)
                                <option value="{{ $patient->id }}" @selected($defaultPatientId == $patient->id)>
                                    {{ $patient->full_name }} ({{ $patient->patient_number }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="branch_id" class="block text-sm font-medium text-dentra-ink">Branch</label>
                        <select id="branch_id" name="branch_id" class="dentra-select mt-1.5">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($defaultBranchId == $branch->id)>
                                    {{ $branch->name }} ({{ $branch->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="issued_at" class="block text-sm font-medium text-dentra-ink">Issue Date <span class="text-red-700">*</span></label>
                        <input id="issued_at" type="date" name="issued_at" required value="{{ old('issued_at', $today) }}" class="dentra-input mt-1.5 tabular-nums">
                    </div>

                    <div>
                        <label for="due_date" class="block text-sm font-medium text-dentra-ink">Due Date (optional)</label>
                        <input id="due_date" type="date" name="due_date" value="{{ old('due_date') }}" class="dentra-input mt-1.5 tabular-nums">
                    </div>
                </div>
            </section>

            <section class="dentra-card p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-dentra-ink">Billable Line Items</h2>
                        <p class="mt-0.5 text-xs text-dentra-secondary">Select from clinic services or enter custom treatment charges.</p>
                    </div>
                    <button type="button" x-on:click="addRow()" class="dentra-btn-soft">+ Add Line</button>
                </div>

                <div class="mt-5 space-y-3">
                    <template x-for="(row, index) in rows" :key="index">
                        <div class="grid grid-cols-1 gap-3 rounded-[20px] border border-dentra-border bg-dentra-subtle p-4 md:grid-cols-12">
                            <input type="hidden" :name="`items[${index}][dental_record_item_id]`" x-model="row.dental_record_item_id">
                            <div class="md:col-span-3">
                                <label class="block text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">Service</label>
                                <select :name="`items[${index}][service_id]`" x-model="row.service_id" x-on:change="pickService(index)" class="dentra-select mt-1 h-10 text-xs">
                                    <option value="">Custom item...</option>
                                    <template x-for="svc in services" :key="svc.id">
                                        <option :value="svc.id" x-text="`${svc.name} (${svc.code})`"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">Description</label>
                                <input type="text" :name="`items[${index}][name]`" x-model="row.name" required placeholder="Treatment description" class="dentra-input mt-1 h-10 text-xs">
                            </div>
                            <div class="md:col-span-1">
                                <label class="block text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">FDI</label>
                                <input type="text" :name="`items[${index}][tooth_number]`" x-model="row.tooth_number" placeholder="16" class="dentra-input mt-1 h-10 text-xs tabular-nums">
                            </div>
                            <div class="md:col-span-1">
                                <label class="block text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">Qty</label>
                                <input type="number" min="1" max="99" :name="`items[${index}][quantity]`" x-model="row.quantity" class="dentra-input mt-1 h-10 text-xs tabular-nums">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">Unit Price ({{ $currency }})</label>
                                <input type="number" min="0" step="0.01" :name="`items[${index}][unit_price]`" x-model="row.unit_price" class="dentra-input mt-1 h-10 text-xs tabular-nums">
                            </div>
                            <div class="flex items-end justify-end md:col-span-1">
                                <button type="button" x-on:click="removeRow(index)" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#F3CFD8] bg-white text-[#C23B53] hover:bg-dentra-dangerSoft" aria-label="Remove line">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="mt-6 grid grid-cols-1 gap-6 border-t border-dentra-border pt-6 md:grid-cols-12">
                    <div class="md:col-span-7">
                        <label for="notes" class="block text-sm font-medium text-dentra-ink">Invoice Notes (optional)</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Payment instructions or clinic remarks" class="dentra-input mt-1.5 h-auto py-3">{{ old('notes') }}</textarea>
                    </div>
                    <div class="space-y-3 rounded-[20px] bg-dentra-subtle p-5 md:col-span-5">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-dentra-secondary">Subtotal</span>
                            <span class="font-semibold text-dentra-ink tabular-nums" x-text="`{{ $currency }} ` + subtotal().toLocaleString()"></span>
                        </div>
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <label for="discount" class="text-dentra-secondary">Discount ({{ $currency }})</label>
                            <input id="discount" type="number" min="0" step="0.01" name="discount" x-model="discount" class="dentra-input h-9 w-36 bg-white text-right text-xs tabular-nums">
                        </div>
                        <div class="flex items-center justify-between border-t border-dentra-border pt-3 text-base font-bold text-dentra-ink">
                            <span>Total Due</span>
                            <span class="tabular-nums" x-text="`{{ $currency }} ` + total().toLocaleString()"></span>
                        </div>
                    </div>
                </div>
            </section>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('clinic.invoices.index') }}" class="dentra-btn-secondary w-full sm:w-auto">Cancel</a>
                <button type="submit" class="dentra-btn-primary w-full px-6 sm:w-auto">Issue Invoice</button>
            </div>
        </form>
    </div>
</x-app-layout>
