@php
    $isEdit = isset($dentalRecord) && $dentalRecord->exists;
    $activeTenant = app(\App\Support\TenantContext::class)->get();
    $timezone = $activeTenant?->timezone ?: config('app.timezone');

    $examinedAtDefault = $isEdit && $dentalRecord->examined_at
        ? $dentalRecord->examined_at->format('Y-m-d\TH:i')
        : \Carbon\Carbon::now($timezone)->format('Y-m-d\TH:i');

    $nextVisitDefault = $isEdit && $dentalRecord->next_visit_at
        ? $dentalRecord->next_visit_at->format('Y-m-d')
        : '';

    $selectedDoctorId = old('doctor_id', $isEdit ? $dentalRecord->doctor_id : '');
    $currentDoctor = $isEdit ? $dentalRecord->doctor : null;
    $doctorInList = $currentDoctor && $doctors->contains('id', $currentDoctor->id);
@endphp

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-2xl border border-red-300 bg-red-50 px-5 py-4 text-sm text-red-900">
        <p class="font-semibold">Please review the highlighted fields before saving:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="space-y-6">
    <section class="dentra-card p-6">
        <h2 class="text-base font-semibold text-dentra-ink">Visit Reference</h2>
        <p class="mt-0.5 text-xs text-dentra-secondary">Link the patient, attending dentist, optional appointment, and examination timestamp.</p>

        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="patient_id" class="block text-sm font-medium text-dentra-ink">
                    Patient <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <select
                    id="patient_id"
                    name="patient_id"
                    required
                    aria-invalid="{{ $errors->has('patient_id') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('patient_id') border-red-500 @enderror"
                >
                    <option value="">Select patient...</option>
                    @foreach ($patients as $patient)
                        <option value="{{ $patient->id }}" @selected(old('patient_id', $isEdit ? $dentalRecord->patient_id : '') == $patient->id)>
                            {{ $patient->full_name }} ({{ $patient->patient_number }})@if ($patient->status !== 'active') (Inactive)@endif
                        </option>
                    @endforeach
                </select>
                @if ($patients->isEmpty())
                    <p class="mt-1 text-xs font-medium text-amber-900">No patients registered yet. Register a patient first.</p>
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
                    class="dentra-input mt-1.5 @error('doctor_id') border-red-500 @enderror"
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
                @if ($doctors->isEmpty() && ! $currentDoctor)
                    <p class="mt-1 text-xs font-medium text-amber-900">No active doctors available. Activate or add a doctor first.</p>
                @endif
                @error('doctor_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="appointment_id" class="block text-sm font-medium text-dentra-ink">Linked appointment (optional)</label>
                <select
                    id="appointment_id"
                    name="appointment_id"
                    aria-invalid="{{ $errors->has('appointment_id') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('appointment_id') border-red-500 @enderror"
                >
                    <option value="">None (walk-in or standalone visit)</option>
                    @foreach ($appointments as $appointment)
                        @php
                            $apptLabel = ($appointment->appointment_number ?: 'Appointment #' . $appointment->id)
                                . ($appointment->appointment_date ? ' · ' . $appointment->appointment_date->format('d M Y') : '')
                                . ($appointment->start_time ? ' ' . \Carbon\Carbon::parse($appointment->start_time)->format('H:i') : '')
                                . ($appointment->reason ? ' · ' . \Illuminate\Support\Str::limit($appointment->reason, 36) : '');
                        @endphp
                        <option value="{{ $appointment->id }}" @selected(old('appointment_id', $isEdit ? $dentalRecord->appointment_id : '') == $appointment->id)>
                            {{ $apptLabel }}
                        </option>
                    @endforeach
                </select>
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
        <h2 class="text-base font-semibold text-dentra-ink">Clinical Findings & Plan</h2>
        <p class="mt-0.5 text-xs text-dentra-secondary">Dental records are permanent clinical history and cannot be deleted once saved.</p>

        <div class="mt-5 grid grid-cols-1 gap-5">
            <div>
                <label for="chief_complaint" class="block text-sm font-medium text-dentra-ink">Chief complaint</label>
                <textarea
                    id="chief_complaint"
                    name="chief_complaint"
                    rows="2"
                    maxlength="5000"
                    placeholder="Patient's main symptom or reason for the dental visit"
                    class="dentra-input mt-1.5 @error('chief_complaint') border-red-500 @enderror"
                >{{ old('chief_complaint', $isEdit ? $dentalRecord->chief_complaint : '') }}</textarea>
                @error('chief_complaint')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="diagnosis" class="block text-sm font-medium text-dentra-ink">Diagnosis</label>
                <textarea
                    id="diagnosis"
                    name="diagnosis"
                    rows="3"
                    maxlength="5000"
                    placeholder="Clinical diagnosis, affected teeth (FDI notation, e.g. 16, 46), and assessment"
                    class="dentra-input mt-1.5 @error('diagnosis') border-red-500 @enderror"
                >{{ old('diagnosis', $isEdit ? $dentalRecord->diagnosis : '') }}</textarea>
                @error('diagnosis')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="treatment" class="block text-sm font-medium text-dentra-ink">Treatment performed</label>
                <textarea
                    id="treatment"
                    name="treatment"
                    rows="3"
                    maxlength="5000"
                    placeholder="Procedures completed, materials used, and tooth numbers"
                    class="dentra-input mt-1.5 @error('treatment') border-red-500 @enderror"
                >{{ old('treatment', $isEdit ? $dentalRecord->treatment : '') }}</textarea>
                @error('treatment')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="prescription" class="block text-sm font-medium text-dentra-ink">Prescription</label>
                <textarea
                    id="prescription"
                    name="prescription"
                    rows="2"
                    maxlength="5000"
                    placeholder="Medications, dosage, and instructions"
                    class="dentra-input mt-1.5 @error('prescription') border-red-500 @enderror"
                >{{ old('prescription', $isEdit ? $dentalRecord->prescription : '') }}</textarea>
                @error('prescription')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="clinical_notes" class="block text-sm font-medium text-dentra-ink">Clinical notes</label>
                <textarea
                    id="clinical_notes"
                    name="clinical_notes"
                    rows="3"
                    maxlength="10000"
                    placeholder="Additional observations or follow-up instructions"
                    class="dentra-input mt-1.5 @error('clinical_notes') border-red-500 @enderror"
                >{{ old('clinical_notes', $isEdit ? $dentalRecord->clinical_notes : '') }}</textarea>
                @error('clinical_notes')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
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
                @error('next_visit_at')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="{{ $isEdit ? route('clinic.dental-records.show', $dentalRecord) : route('clinic.dental-records.index') }}" class="dentra-btn-secondary w-full sm:w-auto">
            Cancel
        </a>
        <button type="submit" class="dentra-btn-primary w-full sm:w-auto">
            {{ $isEdit ? 'Save Record Changes' : 'Save Dental Record' }}
        </button>
    </div>
</div>
