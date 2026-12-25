@php
    $isEdit = isset($doctor) && $doctor->exists;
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
        <h2 class="text-base font-semibold text-dentra-ink">Doctor Profile</h2>
        <p class="mt-0.5 text-xs text-dentra-secondary">Core identity, specialization, branch placement, and active status.</p>

        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="doctor_code" class="block text-sm font-medium text-dentra-ink">
                    Doctor code <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="doctor_code"
                    name="doctor_code"
                    type="text"
                    maxlength="30"
                    required
                    placeholder="e.g. DOC-001"
                    value="{{ old('doctor_code', $isEdit ? $doctor->doctor_code : '') }}"
                    aria-invalid="{{ $errors->has('doctor_code') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 uppercase @error('doctor_code') border-red-500 @enderror"
                >
                @error('doctor_code')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-dentra-ink">
                    Full name <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    maxlength="255"
                    required
                    autocomplete="name"
                    placeholder="e.g. drg. Hendra Wijaya"
                    value="{{ old('name', $isEdit ? $doctor->name : '') }}"
                    aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('name') border-red-500 @enderror"
                >
                @error('name')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="specialization" class="block text-sm font-medium text-dentra-ink">Specialization</label>
                <input
                    id="specialization"
                    name="specialization"
                    type="text"
                    maxlength="255"
                    placeholder="e.g. Orthodontics, Endodontics"
                    value="{{ old('specialization', $isEdit ? $doctor->specialization : '') }}"
                    class="dentra-input mt-1.5 @error('specialization') border-red-500 @enderror"
                >
                @error('specialization')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="branch_id" class="block text-sm font-medium text-dentra-ink">Branch placement</label>
                <select id="branch_id" name="branch_id" class="dentra-input mt-1.5 @error('branch_id') border-red-500 @enderror">
                    <option value="">All branches (unassigned)</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(old('branch_id', $isEdit ? $doctor->branch_id : '') == $branch->id)>
                            {{ $branch->name }}@if ($branch->is_main) (Main) @endif
                        </option>
                    @endforeach
                </select>
                @error('branch_id')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-dentra-ink">
                    Status <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <select
                    id="status"
                    name="status"
                    required
                    aria-describedby="doctor-status-help"
                    class="dentra-input mt-1.5 @error('status') border-red-500 @enderror"
                >
                    <option value="active" @selected(old('status', $isEdit ? $doctor->status : 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $isEdit ? $doctor->status : 'active') === 'inactive')>Inactive</option>
                </select>
                <p id="doctor-status-help" class="mt-1 text-xs text-dentra-secondary">
                    Only active doctors can be assigned to new appointments or queue tickets.
                </p>
                @error('status')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="license_number" class="block text-sm font-medium text-dentra-ink">License number (STR / SIP)</label>
                <input
                    id="license_number"
                    name="license_number"
                    type="text"
                    maxlength="100"
                    value="{{ old('license_number', $isEdit ? $doctor->license_number : '') }}"
                    class="dentra-input mt-1.5 @error('license_number') border-red-500 @enderror"
                >
                @error('license_number')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    <section class="dentra-card p-6">
        <h2 class="text-base font-semibold text-dentra-ink">Contact & Credentials</h2>

        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="email" class="block text-sm font-medium text-dentra-ink">Email address</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    maxlength="255"
                    autocomplete="email"
                    value="{{ old('email', $isEdit ? $doctor->email : '') }}"
                    class="dentra-input mt-1.5 @error('email') border-red-500 @enderror"
                >
                @error('email')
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
                    value="{{ old('phone', $isEdit ? $doctor->phone : '') }}"
                    class="dentra-input mt-1.5 @error('phone') border-red-500 @enderror"
                >
                @error('phone')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <label for="education" class="block text-sm font-medium text-dentra-ink">Education</label>
                <input
                    id="education"
                    name="education"
                    type="text"
                    maxlength="255"
                    value="{{ old('education', $isEdit ? $doctor->education : '') }}"
                    class="dentra-input mt-1.5 @error('education') border-red-500 @enderror"
                >
                @error('education')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <label for="bio" class="block text-sm font-medium text-dentra-ink">Biography & Notes</label>
                <textarea
                    id="bio"
                    name="bio"
                    rows="3"
                    maxlength="5000"
                    class="dentra-input mt-1.5 @error('bio') border-red-500 @enderror"
                >{{ old('bio', $isEdit ? $doctor->bio : '') }}</textarea>
                @error('bio')
                    <p role="alert" class="mt-1.5 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="{{ $isEdit ? route('clinic.doctors.show', $doctor) : route('clinic.doctors.index') }}" class="dentra-btn-secondary w-full sm:w-auto">
            Cancel
        </a>
        <button type="submit" class="dentra-btn-primary w-full sm:w-auto">
            {{ $isEdit ? 'Save Doctor Changes' : 'Add Doctor' }}
        </button>
    </div>
</div>
