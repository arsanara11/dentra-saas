<x-app-layout title="Manage Staff Access">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Access Control</p>
            <h1 class="mt-1.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink">{{ $staff->name }}</h1>
            <p class="mt-1 text-sm text-dentra-secondary">{{ $staff->email }} · {{ $tenant->name }}</p>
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

        <form method="POST" action="{{ route('clinic.staff.update', $staff) }}" class="dentra-card space-y-5 p-6">
            @csrf
            @method('PUT')

            <div>
                <label for="role_id" class="block text-sm font-medium text-dentra-ink">Assigned Role <span class="text-red-700">*</span></label>
                <select id="role_id" name="role_id" required class="dentra-select mt-1.5">
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected(old('role_id', $membership->role_id) == $role->id)>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="is_active" class="block text-sm font-medium text-dentra-ink">Clinic Access Status</label>
                <select id="is_active" name="is_active" required class="dentra-select mt-1.5">
                    <option value="1" @selected((string) old('is_active', $membership->is_active ? '1' : '0') === '1')>Active</option>
                    <option value="0" @selected((string) old('is_active', $membership->is_active ? '1' : '0') === '0')>Suspended / Inactive</option>
                </select>
            </div>

            <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                <a href="{{ route('clinic.staff.index') }}" class="dentra-btn-secondary w-full sm:w-auto">Cancel</a>
                <button type="submit" class="dentra-btn-primary w-full px-6 sm:w-auto">Save Access</button>
            </div>
        </form>
    </div>
</x-app-layout>
