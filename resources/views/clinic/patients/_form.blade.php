@php
    $isEdit = isset($patient) && $patient->exists;
    $timezone = $tenant->timezone ?: config('app.timezone');
    $todayClinic = \Carbon\Carbon::now($timezone)->format('Y-m-d');
    $dobValue = old(
        'date_of_birth',
        $isEdit && $patient->date_of_birth ? $patient->date_of_birth->format('Y-m-d') : ''
    );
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
    {{-- Personal Details --}}
    <section class="dentra-card p-6">
        <h2 class="text-base font-semibold text-dentra-ink">Personal Information</h2>
        <p class="mt-0.5 text-xs text-dentra-secondary">Core identity details used for scheduling and clinical history.</p>

        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="first_name" class="block text-sm font-medium text-dentra-ink">
                    First name <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="first_name"
                    name="first_name"
                    type="text"
                    maxlength="100"
                    required
                    autocomplete="given-name"
                    value="{{ old('first_name', $isEdit ? $patient->first_name : '') }}"
                    aria-invalid="{{ $errors->has('first_name') ? 'true' : 'false' }}"
                    aria-describedby="{{ $errors->has('first_name') ? 'first_name-error' : '' }}"
                    class="dentra-input mt-1.5 @error('first_name') border-red-500 @enderror"
                >
                @error('first_name')
                    <p id="first_name-error" role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="last_name" class="block text-sm font-medium text-dentra-ink">Last name</label>
                <input
                    id="last_name"
                    name="last_name"
                    type="text"
                    maxlength="100"
                    autocomplete="family-name"
                    value="{{ old('last_name', $isEdit ? $patient->last_name : '') }}"
                    aria-invalid="{{ $errors->has('last_name') ? 'true' : 'false' }}"
                    aria-describedby="{{ $errors->has('last_name') ? 'last_name-error' : '' }}"
                    class="dentra-input mt-1.5 @error('last_name') border-red-500 @enderror"
                >
                @error('last_name')
                    <p id="last_name-error" role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="gender" class="block text-sm font-medium text-dentra-ink">Gender</label>
                <select
                    id="gender"
                    name="gender"
                    aria-invalid="{{ $errors->has('gender') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('gender') border-red-500 @enderror"
                >
                    <option value="">Not specified</option>
                    <option value="male" @selected(old('gender', $isEdit ? $patient->gender : '') === 'male')>Male</option>
                    <option value="female" @selected(old('gender', $isEdit ? $patient->gender : '') === 'female')>Female</option>
                </select>
                @error('gender')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="date_of_birth" class="block text-sm font-medium text-dentra-ink">Date of birth</label>
                <input
                    id="date_of_birth"
                    name="date_of_birth"
                    type="date"
                    max="{{ $todayClinic }}"
                    autocomplete="bday"
                    value="{{ $dobValue }}"
                    aria-invalid="{{ $errors->has('date_of_birth') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('date_of_birth') border-red-500 @enderror"
                >
                @error('date_of_birth')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="block text-sm font-medium text-dentra-ink">Phone number</label>
                <input
                    id="phone"
                    name="phone"
                    type="tel"
                    inputmode="tel"
                    maxlength="30"
                    autocomplete="tel"
                    placeholder="e.g. 081234567890"
                    value="{{ old('phone', $isEdit ? $patient->phone : '') }}"
                    aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('phone') border-red-500 @enderror"
                >
                @error('phone')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-dentra-ink">Email address</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    maxlength="255"
                    autocomplete="email"
                    placeholder="name@example.com"
                    value="{{ old('email', $isEdit ? $patient->email : '') }}"
                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('email') border-red-500 @enderror"
                >
                @error('email')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            @if ($isEdit)
                <div class="md:col-span-2">
                    <label for="status" class="block text-sm font-medium text-dentra-ink">
                        Patient status <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="status"
                        name="status"
                        required
                        aria-describedby="patient-status-help"
                        class="dentra-input mt-1.5 max-w-xs @error('status') border-red-500 @enderror"
                    >
                        <option value="active" @selected(old('status', $patient->status) === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $patient->status) === 'inactive')>Inactive</option>
                    </select>
                    <p id="patient-status-help" class="mt-1.5 text-xs text-dentra-secondary">
                        Inactive patients remain in historical records but cannot enter the queue or book new appointments.
                    </p>
                    @error('status')
                        <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        </div>
    </section>

    {{-- Address --}}
    <section class="dentra-card p-6">
        <h2 class="text-base font-semibold text-dentra-ink">Address</h2>

        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-3">
            <div class="md:col-span-3">
                <label for="address" class="block text-sm font-medium text-dentra-ink">Street address</label>
                <textarea
                    id="address"
                    name="address"
                    rows="2"
                    autocomplete="street-address"
                    class="dentra-input mt-1.5 @error('address') border-red-500 @enderror"
                >{{ old('address', $isEdit ? $patient->address : '') }}</textarea>
                @error('address')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="city" class="block text-sm font-medium text-dentra-ink">City</label>
                <input
                    id="city"
                    name="city"
                    type="text"
                    maxlength="100"
                    autocomplete="address-level2"
                    value="{{ old('city', $isEdit ? $patient->city : '') }}"
                    class="dentra-input mt-1.5 @error('city') border-red-500 @enderror"
                >
            </div>

            <div>
                <label for="province" class="block text-sm font-medium text-dentra-ink">Province / State</label>
                <input
                    id="province"
                    name="province"
                    type="text"
                    maxlength="100"
                    autocomplete="address-level1"
                    value="{{ old('province', $isEdit ? $patient->province : '') }}"
                    class="dentra-input mt-1.5 @error('province') border-red-500 @enderror"
                >
            </div>

            <div>
                <label for="postal_code" class="block text-sm font-medium text-dentra-ink">Postal code</label>
                <input
                    id="postal_code"
                    name="postal_code"
                    type="text"
                    inputmode="numeric"
                    maxlength="10"
                    autocomplete="postal-code"
                    value="{{ old('postal_code', $isEdit ? $patient->postal_code : '') }}"
                    class="dentra-input mt-1.5 @error('postal_code') border-red-500 @enderror"
                >
            </div>
        </div>
    </section>

    {{-- Emergency Contact --}}
    <section class="dentra-card p-6">
        <h2 class="text-base font-semibold text-dentra-ink">Emergency Contact</h2>

        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-3">
            <div>
                <label for="emergency_contact_name" class="block text-sm font-medium text-dentra-ink">Contact name</label>
                <input
                    id="emergency_contact_name"
                    name="emergency_contact_name"
                    type="text"
                    maxlength="150"
                    value="{{ old('emergency_contact_name', $isEdit ? $patient->emergency_contact_name : '') }}"
                    class="dentra-input mt-1.5"
                >
            </div>

            <div>
                <label for="emergency_contact_phone" class="block text-sm font-medium text-dentra-ink">Contact phone</label>
                <input
                    id="emergency_contact_phone"
                    name="emergency_contact_phone"
                    type="tel"
                    inputmode="tel"
                    maxlength="30"
                    value="{{ old('emergency_contact_phone', $isEdit ? $patient->emergency_contact_phone : '') }}"
                    class="dentra-input mt-1.5"
                >
            </div>

            <div>
                <label for="emergency_contact_relation" class="block text-sm font-medium text-dentra-ink">Relationship</label>
                <input
                    id="emergency_contact_relation"
                    name="emergency_contact_relation"
                    type="text"
                    maxlength="100"
                    placeholder="e.g. Spouse, Parent"
                    value="{{ old('emergency_contact_relation', $isEdit ? $patient->emergency_contact_relation : '') }}"
                    class="dentra-input mt-1.5"
                >
            </div>
        </div>
    </section>

    {{-- Medical Information --}}
    <section class="dentra-card p-6">
        <h2 class="text-base font-semibold text-dentra-ink">Medical Information</h2>
        <p class="mt-0.5 text-xs text-dentra-secondary">Allergies and clinical precautions visible to dentists and assistants.</p>

        <div class="mt-5 grid grid-cols-1 gap-5">
            <div>
                <label for="allergies" class="block text-sm font-medium text-dentra-ink">Allergies</label>
                <textarea
                    id="allergies"
                    name="allergies"
                    rows="2"
                    placeholder="Medication, anesthesia, or latex allergies"
                    class="dentra-input mt-1.5"
                >{{ old('allergies', $isEdit ? $patient->allergies : '') }}</textarea>
            </div>

            <div>
                <label for="medical_notes" class="block text-sm font-medium text-dentra-ink">Medical notes</label>
                <textarea
                    id="medical_notes"
                    name="medical_notes"
                    rows="3"
                    placeholder="Chronic conditions, ongoing medications, or precautions"
                    class="dentra-input mt-1.5"
                >{{ old('medical_notes', $isEdit ? $patient->medical_notes : '') }}</textarea>
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-dentra-ink">Administrative notes</label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="2"
                    placeholder="Front desk preferences or general remarks"
                    class="dentra-input mt-1.5"
                >{{ old('notes', $isEdit ? $patient->notes : '') }}</textarea>
            </div>
        </div>
    </section>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="{{ $isEdit ? route('clinic.patients.show', $patient) : route('clinic.patients.index') }}" class="dentra-btn-secondary w-full sm:w-auto">
            Cancel
        </a>
        <button type="submit" class="dentra-btn-primary w-full sm:w-auto">
            {{ $isEdit ? 'Save Patient Changes' : 'Register Patient' }}
        </button>
    </div>
</div>
