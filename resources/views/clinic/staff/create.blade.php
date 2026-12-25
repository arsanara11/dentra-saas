<x-app-layout title="Add Staff Member">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Access Control</p>
            <h1 class="mt-1.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink">Add Staff Member</h1>
            <p class="mt-1 text-sm text-dentra-secondary">
                Create a new clinic staff login or attach an existing DENTRA user by email to {{ $tenant->name }}.
            </p>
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

        <form method="POST" action="{{ route('clinic.staff.store') }}" class="dentra-card space-y-5 p-6">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-dentra-ink">Work Email <span class="text-red-700">*</span></label>
                <input id="email" type="email" name="email" required value="{{ old('email') }}" placeholder="staff@clinic.com" class="dentra-input mt-1.5">
                <p class="mt-1 text-xs text-dentra-muted">If this email already has a DENTRA account, Name and Password can be left blank.</p>
            </div>

            <div>
                <label for="role_id" class="block text-sm font-medium text-dentra-ink">Clinic Role <span class="text-red-700">*</span></label>
                <select id="role_id" name="role_id" required class="dentra-select mt-1.5">
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>
                            {{ $role->name }}@if ($role->description) — {{ $role->description }}@endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="border-t border-dentra-border pt-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-dentra-muted">New Account Details (if email is not registered yet)</p>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-dentra-ink">Full Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="e.g. drg. Nadia Pratama" class="dentra-input mt-1.5">
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="block text-sm font-medium text-dentra-ink">Temporary Password</label>
                            <input id="password" type="password" name="password" autocomplete="new-password" class="dentra-input mt-1.5">
                        </div>
                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-dentra-ink">Confirm Password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="dentra-input mt-1.5">
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                <a href="{{ route('clinic.staff.index') }}" class="dentra-btn-secondary w-full sm:w-auto">Cancel</a>
                <button type="submit" class="dentra-btn-primary w-full px-6 sm:w-auto">Add Staff Member</button>
            </div>
        </form>
    </div>
</x-app-layout>
