@php
    $isEdit = isset($dentalRecord) && $dentalRecord->exists;
    $activeTenant = app(\App\Support\TenantContext::class)->get();
    $timezone = $activeTenant?->timezone ?: config('app.timezone');
    $currency = $activeTenant?->currency ?: 'IDR';

    $linkedQueueObj = $isEdit ? $dentalRecord->queue : ($linkedQueue ?? null);
    $isLockedToQueue = $linkedQueueObj !== null;
    $isInProgress = $isEdit ? $dentalRecord->isInProgress() : true;
    $isCompleted = $isEdit && $dentalRecord->isCompleted();

    $examinedAtDefault = $isEdit && $dentalRecord->examined_at
        ? $dentalRecord->examined_at->format('Y-m-d\TH:i')
        : \Carbon\Carbon::now($timezone)->format('Y-m-d\TH:i');

    $nextVisitDefault = $isEdit && $dentalRecord->next_visit_at
        ? $dentalRecord->next_visit_at->format('Y-m-d')
        : '';

    $selectedPatientId = old('patient_id', $isEdit ? $dentalRecord->patient_id : ($linkedQueueObj?->patient_id ?? ''));
    $selectedDoctorId = old('doctor_id', $isEdit ? $dentalRecord->doctor_id : ($linkedQueueObj?->doctor_id ?? ''));
    $selectedAppointmentId = old('appointment_id', $isEdit ? $dentalRecord->appointment_id : ($linkedQueueObj?->appointment_id ?? ''));
    $chiefComplaintDefault = old('chief_complaint', $isEdit ? $dentalRecord->chief_complaint : ($linkedQueueObj?->appointment?->reason ?? ''));

    $currentDoctor = $isEdit ? $dentalRecord->doctor : null;
    $doctorInList = $currentDoctor && $doctors->contains('id', $currentDoctor->id);

    $oldItems = old('items');
    $seedItems = is_array($oldItems)
        ? array_values($oldItems)
        : ($initialItems ?? []);

    $servicesPayload = ($services ?? collect())->map(fn ($s) => [
        'id' => $s->id,
        'code' => $s->code,
        'name' => $s->name,
        'price' => (float) $s->price,
    ])->values()->all();
@endphp

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-[20px] border border-[#F3CFD8] bg-dentra-dangerSoft px-5 py-4 text-sm text-[#A62E44]">
        <p class="font-semibold">Please review the highlighted fields before saving:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($linkedQueueObj)
    <input type="hidden" name="queue_id" value="{{ $linkedQueueObj->id }}">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-[22px] border border-[#CBE0FC] bg-dentra-pale/70 px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-[14px] bg-white text-xs font-bold text-dentra-blueDark shadow-xs tabular-nums">
                {{ $linkedQueueObj->ticket_number }}
            </span>
            <div>
                <p class="text-sm font-semibold text-dentra-ink">Linked to Queue Ticket {{ $linkedQueueObj->ticket_number }}</p>
                <p class="text-xs text-dentra-secondary">Patient and appointment are locked to this ticket to preserve clinical integrity.</p>
            </div>
        </div>
        <x-status-badge :status="$isEdit ? $dentalRecord->status : 'in_progress'" />
    </div>
@endif

<div class="space-y-6">
    <section class="dentra-card p-6">
        <h2 class="text-base font-bold text-dentra-ink">Visit Reference</h2>
        <p class="mt-0.5 text-xs text-dentra-secondary">Link the patient, attending dentist, optional appointment, and examination timestamp.</p>

        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="patient_id" class="block text-sm font-medium text-dentra-ink">
                    Patient <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                @if ($isLockedToQueue)
                    <input type="hidden" name="patient_id" value="{{ $selectedPatientId }}">
                    <div class="dentra-input mt-1.5 flex items-center justify-between bg-dentra-subtle text-dentra-ink">
                        <span class="font-semibold">
                            {{ ($isEdit ? $dentalRecord->patient?->full_name : $linkedQueueObj?->patient?->full_name) ?: 'Patient #' . $selectedPatientId }}
                        </span>
                        <span class="text-xs text-dentra-muted">Locked</span>
                    </div>
                @else
                    <select
                        id="patient_id"
                        name="patient_id"
                        required
                        aria-invalid="{{ $errors->has('patient_id') ? 'true' : 'false' }}"
                        class="dentra-select mt-1.5 @error('patient_id') border-red-500 @enderror"
                    >
                        <option value="">Select patient...</option>
                        @foreach ($patients as $patient)
                            <option value="{{ $patient->id }}" @selected($selectedPatientId == $patient->id)>
                                {{ $patient->full_name }} ({{ $patient->patient_number }})@if ($patient->status !== 'active') (Inactive)@endif
                            </option>
                        @endforeach
                    </select>
                @endif
                @error('patient_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="doctor_id" class="block text-sm font-medium text-dentra-ink">
                    Attending doctor <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <select
                    id="doctor_id"
                    name="doctor_id"
                    required
                    aria-invalid="{{ $errors->has('doctor_id') ? 'true' : 'false' }}"
                    class="dentra-select mt-1.5 @error('doctor_id') border-red-500 @enderror"
                >
                    <option value="">Select doctor...</option>
                    @if ($currentDoctor && ! $doctorInList)
                        <option value="{{ $currentDoctor->id }}" @selected($selectedDoctorId == $currentDoctor->id)>
                            {{ $currentDoctor->name }}@if ($currentDoctor->specialization) · {{ $currentDoctor->specialization }}@endif (Inactive)
                        </option>
                    @endif
                    @foreach ($doctors as $doctor)
                        <option value="{{ $doctor->id }}" @selected($selectedDoctorId == $doctor->id)>
                            {{ $doctor->name }}@if ($doctor->specialization) · {{ $doctor->specialization }}@endif
                        </option>
                    @endforeach
                </select>
                @error('doctor_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="appointment_id" class="block text-sm font-medium text-dentra-ink">Linked appointment (optional)</label>
                @if ($isLockedToQueue)
                    <input type="hidden" name="appointment_id" value="{{ $selectedAppointmentId }}">
                    <div class="dentra-input mt-1.5 flex items-center justify-between bg-dentra-subtle text-dentra-secondary">
                        <span>
                            @if ($selectedAppointmentId)
                                {{ ($isEdit ? $dentalRecord->appointment?->appointment_number : $linkedQueueObj?->appointment?->appointment_number) ?: 'Appointment #' . $selectedAppointmentId }}
                            @else
                                Walk-in visit (no appointment)
                            @endif
                        </span>
                        <span class="text-xs text-dentra-muted">Locked</span>
                    </div>
                @else
                    <select
                        id="appointment_id"
                        name="appointment_id"
                        aria-invalid="{{ $errors->has('appointment_id') ? 'true' : 'false' }}"
                        class="dentra-select mt-1.5 @error('appointment_id') border-red-500 @enderror"
                    >
                        <option value="">None (walk-in or standalone visit)</option>
                        @foreach ($appointments as $appointment)
                            @php
                                $apptLabel = ($appointment->appointment_number ?: 'Appointment #' . $appointment->id)
                                    . ($appointment->patient ? ' · ' . $appointment->patient->full_name : '')
                                    . ($appointment->appointment_date ? ' · ' . $appointment->appointment_date->format('d M Y') : '')
                                    . ($appointment->start_time ? ' ' . \Carbon\Carbon::parse($appointment->start_time)->format('H:i') : '');
                            @endphp
                            <option value="{{ $appointment->id }}" @selected($selectedAppointmentId == $appointment->id)>
                                {{ $apptLabel }}
                            </option>
                        @endforeach
                    </select>
                @endif
                @error('appointment_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="examined_at" class="block text-sm font-medium text-dentra-ink">
                    Examination date & time <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="examined_at"
                    name="examined_at"
                    type="datetime-local"
                    required
                    value="{{ old('examined_at', $examinedAtDefault) }}"
                    aria-invalid="{{ $errors->has('examined_at') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 tabular-nums @error('examined_at') border-red-500 @enderror"
                >
                @error('examined_at')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    <section class="dentra-card p-6">
        <h2 class="text-base font-bold text-dentra-ink">Clinical Findings & Plan</h2>
        <p class="mt-0.5 text-xs text-dentra-secondary">Diagnosis is required before completing the visit. Clinical records cannot be deleted once saved.</p>

        <div class="mt-5 grid grid-cols-1 gap-5">
            <div>
                <label for="chief_complaint" class="block text-sm font-medium text-dentra-ink">Chief complaint</label>
                <textarea
                    id="chief_complaint"
                    name="chief_complaint"
                    rows="2"
                    maxlength="5000"
                    placeholder="Patient's main symptom or reason for the dental visit"
                    class="dentra-input mt-1.5 h-auto py-3 @error('chief_complaint') border-red-500 @enderror"
                >{{ $chiefComplaintDefault }}</textarea>
                @error('chief_complaint')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="diagnosis" class="block text-sm font-medium text-dentra-ink">
                    Diagnosis
                    @if ($isInProgress)
                        <span class="ml-1 text-xs font-normal text-dentra-muted">(required to complete visit)</span>
                    @endif
                </label>
                <textarea
                    id="diagnosis"
                    name="diagnosis"
                    rows="3"
                    maxlength="5000"
                    placeholder="Clinical diagnosis, affected teeth (FDI notation, e.g. 16, 46), and assessment"
                    class="dentra-input mt-1.5 h-auto py-3 @error('diagnosis') border-red-500 @enderror"
                >{{ old('diagnosis', $isEdit ? $dentalRecord->diagnosis : '') }}</textarea>
                @error('diagnosis')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="treatment" class="block text-sm font-medium text-dentra-ink">Treatment summary</label>
                <textarea
                    id="treatment"
                    name="treatment"
                    rows="2"
                    maxlength="5000"
                    placeholder="Narrative summary of procedures completed and materials used"
                    class="dentra-input mt-1.5 h-auto py-3 @error('treatment') border-red-500 @enderror"
                >{{ old('treatment', $isEdit ? $dentalRecord->treatment : '') }}</textarea>
                @error('treatment')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="prescription" class="block text-sm font-medium text-dentra-ink">Prescription</label>
                    <textarea
                        id="prescription"
                        name="prescription"
                        rows="3"
                        maxlength="5000"
                        placeholder="Medications, dosage, and instructions"
                        class="dentra-input mt-1.5 h-auto py-3 @error('prescription') border-red-500 @enderror"
                    >{{ old('prescription', $isEdit ? $dentalRecord->prescription : '') }}</textarea>
                </div>

                <div>
                    <label for="clinical_notes" class="block text-sm font-medium text-dentra-ink">Clinical notes</label>
                    <textarea
                        id="clinical_notes"
                        name="clinical_notes"
                        rows="3"
                        maxlength="10000"
                        placeholder="Additional observations or follow-up instructions"
                        class="dentra-input mt-1.5 h-auto py-3 @error('clinical_notes') border-red-500 @enderror"
                    >{{ old('clinical_notes', $isEdit ? $dentalRecord->clinical_notes : '') }}</textarea>
                </div>
            </div>

            <div class="max-w-xs">
                <label for="next_visit_at" class="block text-sm font-medium text-dentra-ink">Recommended next visit</label>
                <input
                    id="next_visit_at"
                    name="next_visit_at"
                    type="date"
                    value="{{ old('next_visit_at', $nextVisitDefault) }}"
                    class="dentra-input mt-1.5 tabular-nums @error('next_visit_at') border-red-500 @enderror"
                >
            </div>
        </div>
    </section>

    {{-- Structured FDI Treatment Items Builder --}}
    <section
        x-data="{
            services: @js($servicesPayload),
            rows: @js($seedItems),
            addRow() {
                this.rows.push({ service_id: '', name: '', quantity: 1, unit_price: 0, tooth_number: '', notes: '' });
            },
            removeRow(index) {
                this.rows.splice(index, 1);
            },
            pickService(index) {
                const row = this.rows[index];
                const svc = this.services.find(s => String(s.id) === String(row.service_id));
                if (svc) {
                    row.name = svc.name;
                    row.unit_price = svc.price;
                }
            },
            totalAmount() {
                return this.rows.reduce((sum, r) => sum + ((parseInt(r.quantity, 10) || 0) * (parseFloat(r.unit_price) || 0)), 0);
            }
        }"
        class="dentra-card p-6"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-dentra-ink">Procedures & FDI Tooth Line Items</h2>
                <p class="mt-0.5 text-xs text-dentra-secondary">
                    Snapshot services, unit prices, quantities, and optional FDI tooth codes (11-48 permanent, 51-85 primary). Feeds directly into Billing.
                </p>
            </div>
            <button type="button" x-on:click="addRow()" class="dentra-btn-soft">
                + Add Procedure
            </button>
        </div>

        <div class="mt-5 space-y-3">
            <template x-if="rows.length === 0">
                <div class="rounded-[18px] border border-dashed border-dentra-borderStrong bg-dentra-subtle p-6 text-center text-xs text-dentra-secondary">
                    No structured procedures added yet. Click <strong>+ Add Procedure</strong> to record billable treatments and FDI tooth codes.
                </div>
            </template>

            <template x-for="(row, index) in rows" :key="index">
                <div class="grid grid-cols-1 gap-3 rounded-[20px] border border-dentra-border bg-dentra-subtle p-4 md:grid-cols-12">
                    <div class="md:col-span-3">
                        <label class="block text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">Service Catalog</label>
                        <select
                            :name="`items[${index}][service_id]`"
                            x-model="row.service_id"
                            x-on:change="pickService(index)"
                            class="dentra-select mt-1 h-10 text-xs"
                        >
                            <option value="">Custom item...</option>
                            <template x-for="svc in services" :key="svc.id">
                                <option :value="svc.id" x-text="`${svc.name} (${svc.code})`"></option>
                            </template>
                        </select>
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">Procedure Name</label>
                        <input
                            type="text"
                            :name="`items[${index}][name]`"
                            x-model="row.name"
                            placeholder="e.g. Composite Filling"
                            class="dentra-input mt-1 h-10 text-xs"
                        >
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">FDI Tooth</label>
                        <input
                            type="text"
                            :name="`items[${index}][tooth_number]`"
                            x-model="row.tooth_number"
                            list="fdi-tooth-list"
                            placeholder="e.g. 16"
                            maxlength="2"
                            class="dentra-input mt-1 h-10 text-xs tabular-nums"
                        >
                    </div>

                    <div class="md:col-span-1">
                        <label class="block text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">Qty</label>
                        <input
                            type="number"
                            min="1"
                            max="99"
                            :name="`items[${index}][quantity]`"
                            x-model="row.quantity"
                            class="dentra-input mt-1 h-10 text-xs tabular-nums"
                        >
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wide text-dentra-muted">Unit Price ({{ $currency }})</label>
                        <input
                            type="number"
                            min="0"
                            step="0.01"
                            :name="`items[${index}][unit_price]`"
                            x-model="row.unit_price"
                            class="dentra-input mt-1 h-10 text-xs tabular-nums"
                        >
                    </div>

                    <div class="flex items-end justify-end md:col-span-1">
                        <button
                            type="button"
                            x-on:click="removeRow(index)"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#F3CFD8] bg-white text-[#C23B53] hover:bg-dentra-dangerSoft"
                            aria-label="Remove procedure row"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="md:col-span-12">
                        <input
                            type="text"
                            :name="`items[${index}][notes]`"
                            x-model="row.notes"
                            placeholder="Optional tooth surface or procedure note (e.g. MO composite shade A2)"
                            class="dentra-input h-9 bg-white text-xs"
                        >
                    </div>
                </div>
            </template>

            <datalist id="fdi-tooth-list">
                @foreach (($fdiToothNumbers ?? []) as $code)
                    <option value="{{ $code }}"></option>
                @endforeach
            </datalist>

            <div class="flex items-center justify-end gap-3 pt-2 text-sm">
                <span class="text-dentra-secondary">Estimated procedures total:</span>
                <span class="font-bold text-dentra-ink tabular-nums" x-text="`{{ $currency }} ` + totalAmount().toLocaleString()"></span>
            </div>
        </div>
    </section>

    @if ($isCompleted)
        <section class="dentra-card border-[#FDE2B8] bg-[#FFFDF8] p-6">
            <h2 class="text-sm font-bold text-[#9A5B0A]">Amendment Audit Notice</h2>
            <p class="mt-1 text-xs text-dentra-secondary">
                This record is already completed. Saving changes will log an immutable before-and-after revision entry.
            </p>
            <div class="mt-3">
                <label for="amendment_reason" class="block text-xs font-semibold text-dentra-ink">Reason for amendment (optional)</label>
                <input
                    id="amendment_reason"
                    name="amendment_reason"
                    type="text"
                    maxlength="255"
                    value="{{ old('amendment_reason') }}"
                    placeholder="e.g. Added post-op prescription note"
                    class="dentra-input mt-1.5 bg-white"
                >
            </div>
        </section>
    @endif

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ $isEdit ? route('clinic.dental-records.show', $dentalRecord) : route('clinic.dental-records.index') }}" class="dentra-btn-secondary w-full sm:w-auto">
            Cancel
        </a>
        <button type="submit" class="dentra-btn-navy w-full sm:w-auto">
            {{ $isEdit ? ($isCompleted ? 'Save Amendment' : 'Save Draft Progress') : 'Save Dental Record' }}
        </button>
        @if ($isInProgress)
            <button
                type="submit"
                name="complete_visit"
                value="1"
                class="dentra-btn-primary w-full sm:w-auto"
            >
                Save & Complete Visit
            </button>
        @endif
    </div>
</div>
