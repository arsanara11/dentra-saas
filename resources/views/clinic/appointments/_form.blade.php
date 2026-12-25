@php
    $isEdit = isset($appointment) && $appointment->exists;
    $isLocked = $isEdit && $appointment->status === 'checked_in';
    $timezone = $tenant->timezone ?: config('app.timezone');
    $todayClinic = \Carbon\Carbon::now($timezone)->format('Y-m-d');

    $dateValue = old(
        'appointment_date',
        $isEdit && $appointment->appointment_date ? $appointment->appointment_date->format('Y-m-d') : $todayClinic
    );

    $startValue = old(
        'start_time',
        $isEdit && $appointment->start_time ? \Carbon\Carbon::parse($appointment->start_time)->format('H:i') : '09:00'
    );

    $endValue = old(
        'end_time',
        $isEdit && $appointment->end_time ? \Carbon\Carbon::parse($appointment->end_time)->format('H:i') : ''
    );

    $hasNoPatients = $patients->isEmpty();
    $currency = strtoupper($tenant->currency ?: 'IDR');
    $zeroDecimalCurrencies = ['IDR', 'JPY', 'KRW', 'VND'];
    $decimals = in_array($currency, $zeroDecimalCurrencies, true) ? 0 : 2;
@endphp

@if ($isLocked)
    <div role="alert" class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-900">
        <p class="font-semibold">Appointment is locked while checked in</p>
        <p class="mt-1 text-xs leading-5">
            This appointment already has an active queue ticket. Close or cancel the ticket before editing or deleting the appointment.
        </p>
    </div>
@endif

@if ($hasNoPatients)
    <div role="alert" class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-900">
        <p class="font-semibold">No active patients available</p>
        <p class="mt-1 text-xs">Register an active patient before creating an appointment.</p>
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-2xl border border-red-300 bg-red-50 px-5 py-4 text-sm text-red-900">
        <p class="font-semibold">Please review the highlighted fields:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<fieldset @disabled($isLocked || $hasNoPatients) class="space-y-6 disabled:opacity-75">
    <section class="dentra-card p-6">
        <h2 class="text-base font-semibold text-dentra-ink">Patient, Doctor & Service</h2>
        <p class="mt-0.5 text-xs text-dentra-secondary">
            Selecting a branch-assigned doctor fills in the branch automatically. Selecting a service calculates the end time from its default duration.
        </p>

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
                        <option value="{{ $patient->id }}" @selected(old('patient_id', $isEdit ? $appointment->patient_id : '') == $patient->id)>
                            {{ $patient->full_name }} ({{ $patient->patient_number }})@if ($patient->status !== 'active') (Inactive) @endif
                        </option>
                    @endforeach
                </select>
                @error('patient_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="branch_id" class="block text-sm font-medium text-dentra-ink">Branch</label>
                <select
                    id="branch_id"
                    name="branch_id"
                    aria-invalid="{{ $errors->has('branch_id') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('branch_id') border-red-500 @enderror"
                >
                    <option value="">Main / Default Branch</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(old('branch_id', $isEdit ? $appointment->branch_id : '') == $branch->id)>
                            {{ $branch->name }}@if ($branch->is_main) (Main) @endif
                        </option>
                    @endforeach
                </select>
                <p id="branch-autofill-note" class="mt-1 text-xs text-dentra-secondary"></p>
                @error('branch_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="doctor_id" class="block text-sm font-medium text-dentra-ink">Doctor</label>
                <select
                    id="doctor_id"
                    name="doctor_id"
                    aria-invalid="{{ $errors->has('doctor_id') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('doctor_id') border-red-500 @enderror"
                >
                    <option value="">Unassigned</option>
                    @foreach ($doctors as $doctor)
                        <option
                            value="{{ $doctor->id }}"
                            data-branch-id="{{ $doctor->branch_id ?? '' }}"
                            @selected(old('doctor_id', $isEdit ? $appointment->doctor_id : '') == $doctor->id)
                        >
                            {{ $doctor->name }}@if ($doctor->specialization) · {{ $doctor->specialization }}@endif@if ($doctor->status !== 'active') (Inactive)@endif
                        </option>
                    @endforeach
                </select>
                @error('doctor_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="service_id" class="block text-sm font-medium text-dentra-ink">Service</label>
                <select
                    id="service_id"
                    name="service_id"
                    aria-invalid="{{ $errors->has('service_id') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('service_id') border-red-500 @enderror"
                >
                    <option value="">No catalog service selected</option>
                    @foreach ($services as $service)
                        @php
                            $priceFormatted = $currency === 'IDR'
                                ? 'Rp' . number_format((float) $service->price, 0, ',', '.')
                                : $currency . ' ' . number_format((float) $service->price, $decimals);
                        @endphp
                        <option
                            value="{{ $service->id }}"
                            data-duration="{{ (int) $service->duration_minutes }}"
                            data-name="{{ $service->name }}"
                            @selected(old('service_id', $isEdit ? $appointment->service_id : '') == $service->id)
                        >
                            {{ $service->name }} ({{ (int) $service->duration_minutes }} min · {{ $priceFormatted }})@if (! $service->is_active) (Inactive)@endif
                        </option>
                    @endforeach
                </select>
                @error('service_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    <section class="dentra-card p-6">
        <h2 class="text-base font-semibold text-dentra-ink">Schedule & Visit Notes</h2>

        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-3">
            <div>
                <label for="appointment_date" class="block text-sm font-medium text-dentra-ink">
                    Appointment date <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="appointment_date"
                    name="appointment_date"
                    type="date"
                    required
                    value="{{ $dateValue }}"
                    aria-invalid="{{ $errors->has('appointment_date') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('appointment_date') border-red-500 @enderror"
                >
                @error('appointment_date')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="start_time" class="block text-sm font-medium text-dentra-ink">
                    Start time <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="start_time"
                    name="start_time"
                    type="time"
                    required
                    value="{{ $startValue }}"
                    aria-invalid="{{ $errors->has('start_time') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('start_time') border-red-500 @enderror"
                >
                @error('start_time')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="end_time" class="block text-sm font-medium text-dentra-ink">End time</label>
                <input
                    id="end_time"
                    name="end_time"
                    type="time"
                    value="{{ $endValue }}"
                    aria-invalid="{{ $errors->has('end_time') ? 'true' : 'false' }}"
                    aria-describedby="end-time-help"
                    class="dentra-input mt-1.5 @error('end_time') border-red-500 @enderror"
                >
                <p id="end-time-help" class="mt-1 text-xs text-dentra-secondary">
                    Leave blank to calculate from the selected service duration.
                </p>
                <p id="midnight-warning" role="alert" class="mt-1 hidden text-xs font-medium text-red-800">
                    The selected service duration extends past midnight. Choose an earlier start time.
                </p>
                @error('end_time')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            @if ($isEdit)
                <div class="md:col-span-3">
                    <label for="status" class="block text-sm font-medium text-dentra-ink">
                        Status <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    @php
                        $currentStatus = old('status', $appointment->status);
                    @endphp
                    <select
                        id="status"
                        name="status"
                        required
                        class="dentra-input mt-1.5 max-w-xs @error('status') border-red-500 @enderror"
                    >
                        <option value="scheduled" @selected($currentStatus === 'scheduled')>Scheduled</option>
                        <option value="confirmed" @selected($currentStatus === 'confirmed')>Confirmed</option>
                        @if ($appointment->status === 'checked_in')
                            <option value="checked_in" selected>Checked In</option>
                        @endif
                        <option value="completed" @selected($currentStatus === 'completed')>Completed</option>
                        <option value="cancelled" @selected($currentStatus === 'cancelled')>Cancelled</option>
                        <option value="no_show" @selected($currentStatus === 'no_show')>No Show</option>
                    </select>
                    @error('status')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div class="md:col-span-3">
                <label for="reason" class="block text-sm font-medium text-dentra-ink">Reason for visit</label>
                <input
                    id="reason"
                    name="reason"
                    type="text"
                    maxlength="255"
                    placeholder="Auto-filled from selected service if left empty"
                    value="{{ old('reason', $isEdit ? $appointment->reason : '') }}"
                    class="dentra-input mt-1.5 @error('reason') border-red-500 @enderror"
                >
                @error('reason')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-3">
                <label for="notes" class="block text-sm font-medium text-dentra-ink">Notes</label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="3"
                    maxlength="10000"
                    placeholder="Preparation details or patient requests"
                    class="dentra-input mt-1.5 @error('notes') border-red-500 @enderror"
                >{{ old('notes', $isEdit ? $appointment->notes : '') }}</textarea>
                @error('notes')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>
</fieldset>

<div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
    <a href="{{ $isEdit ? route('clinic.appointments.show', $appointment) : route('clinic.appointments.index') }}" class="dentra-btn-secondary w-full sm:w-auto">
        Cancel
    </a>
    @if (! $isLocked)
        <button type="submit" @disabled($hasNoPatients) class="dentra-btn-primary w-full sm:w-auto">
            {{ $isEdit ? 'Save Appointment Changes' : 'Create Appointment' }}
        </button>
    @endif
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const serviceEl = document.getElementById('service_id');
            const startEl = document.getElementById('start_time');
            const endEl = document.getElementById('end_time');
            const reasonEl = document.getElementById('reason');
            const doctorEl = document.getElementById('doctor_id');
            const branchEl = document.getElementById('branch_id');
            const branchNote = document.getElementById('branch-autofill-note');
            const midnightWarn = document.getElementById('midnight-warning');

            if (!serviceEl || !startEl || !endEl) return;

            let manualEndOverride = Boolean(endEl.value);

            function calculateEndTime(forceUpdate) {
                const option = serviceEl.options[serviceEl.selectedIndex];
                const duration = option ? parseInt(option.dataset.duration || '0', 10) : 0;
                const serviceName = option ? (option.dataset.name || '') : '';

                if (midnightWarn) midnightWarn.classList.add('hidden');

                if (serviceName && reasonEl && reasonEl.value.trim() === '') {
                    reasonEl.value = serviceName;
                }

                if (!duration || !startEl.value) return;
                if (manualEndOverride && !forceUpdate) return;

                const parts = startEl.value.split(':');
                if (parts.length < 2) return;

                const totalMinutes = (parseInt(parts[0], 10) * 60) + parseInt(parts[1], 10) + duration;
                if (totalMinutes >= 24 * 60) {
                    endEl.value = '';
                    if (midnightWarn) midnightWarn.classList.remove('hidden');
                    return;
                }

                const hh = String(Math.floor(totalMinutes / 60)).padStart(2, '0');
                const mm = String(totalMinutes % 60).padStart(2, '0');
                endEl.value = `${hh}:${mm}`;
                manualEndOverride = false;
            }

            endEl.addEventListener('input', function () {
                manualEndOverride = endEl.value !== '';
                if (midnightWarn) midnightWarn.classList.add('hidden');
            });

            serviceEl.addEventListener('change', function () {
                manualEndOverride = false;
                calculateEndTime(true);
            });

            startEl.addEventListener('change', function () {
                calculateEndTime(false);
            });

            if (doctorEl && branchEl) {
                function syncDoctorBranch() {
                    const option = doctorEl.options[doctorEl.selectedIndex];
                    const docBranch = option ? (option.dataset.branchId || '') : '';
                    if (docBranch) {
                        branchEl.value = docBranch;
                        if (branchNote) {
                            branchNote.textContent = 'Matched automatically to the selected doctor\'s assigned branch.';
                        }
                    } else if (branchNote) {
                        branchNote.textContent = '';
                    }
                }

                doctorEl.addEventListener('change', syncDoctorBranch);
            }
        });
    </script>
@endpush
