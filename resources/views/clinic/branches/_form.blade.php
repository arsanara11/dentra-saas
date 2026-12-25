@php
    $isEdit = isset($branch) && $branch->exists;
@endphp

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-[20px] border border-[#F3CFD8] bg-dentra-dangerSoft px-5 py-4 text-sm text-[#A62E44]">
        <ul class="list-disc space-y-1 pl-5 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="space-y-6">
    <section class="dentra-card p-6">
        <h2 class="text-base font-bold text-dentra-ink">Branch Profile</h2>
        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="name" class="block text-sm font-medium text-dentra-ink">Branch Name <span class="text-red-700">*</span></label>
                <input id="name" type="text" name="name" required value="{{ old('name', $isEdit ? $branch->name : '') }}" placeholder="e.g. South Jakarta Clinic" class="dentra-input mt-1.5">
            </div>

            <div>
                <label for="code" class="block text-sm font-medium text-dentra-ink">Branch Code <span class="text-red-700">*</span></label>
                <input id="code" type="text" name="code" required value="{{ old('code', $isEdit ? $branch->code : '') }}" placeholder="e.g. JKT-02" class="dentra-input mt-1.5 uppercase">
            </div>

            <div>
                <label for="phone" class="block text-sm font-medium text-dentra-ink">Phone</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone', $isEdit ? $branch->phone : '') }}" class="dentra-input mt-1.5">
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-dentra-ink">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $isEdit ? $branch->email : '') }}" class="dentra-input mt-1.5">
            </div>

            <div class="md:col-span-2">
                <label for="address" class="block text-sm font-medium text-dentra-ink">Street Address</label>
                <input id="address" type="text" name="address" value="{{ old('address', $isEdit ? $branch->address : '') }}" class="dentra-input mt-1.5">
            </div>

            <div>
                <label for="city" class="block text-sm font-medium text-dentra-ink">City</label>
                <input id="city" type="text" name="city" value="{{ old('city', $isEdit ? $branch->city : '') }}" class="dentra-input mt-1.5">
            </div>

            <div>
                <label for="province" class="block text-sm font-medium text-dentra-ink">Province / State</label>
                <input id="province" type="text" name="province" value="{{ old('province', $isEdit ? $branch->province : '') }}" class="dentra-input mt-1.5">
            </div>

            <div>
                <label for="timezone" class="block text-sm font-medium text-dentra-ink">Timezone</label>
                <select id="timezone" name="timezone" class="dentra-select mt-1.5">
                    @foreach (['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura', 'Asia/Singapore', 'Asia/Kuala_Lumpur', 'UTC'] as $tz)
                        <option value="{{ $tz }}" @selected(old('timezone', $isEdit ? $branch->timezone : ($tenant->timezone ?: 'Asia/Jakarta')) === $tz)>{{ $tz }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-dentra-ink">Status</label>
                <select id="status" name="status" class="dentra-select mt-1.5">
                    <option value="active" @selected(old('status', $isEdit ? $branch->status : 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $isEdit ? $branch->status : 'active') === 'inactive')>Inactive</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="inline-flex items-center gap-2.5 text-sm font-medium text-dentra-ink">
                    <input type="checkbox" name="is_main" value="1" @checked(old('is_main', $isEdit ? $branch->is_main : false)) class="h-4 w-4 rounded border-dentra-borderStrong text-dentra-blue focus:ring-dentra-blue">
                    <span>Set as Main Branch (default branch for new bookings and queues)</span>
                </label>
            </div>
        </div>
    </section>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="{{ route('clinic.branches.index') }}" class="dentra-btn-secondary w-full sm:w-auto">Cancel</a>
        <button type="submit" class="dentra-btn-primary w-full px-6 sm:w-auto">{{ $isEdit ? 'Save Changes' : 'Create Branch' }}</button>
    </div>
</div>
