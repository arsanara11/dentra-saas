<x-app-layout title="Doctors">
    @php
        $hasActiveFilter = ($search ?? '') !== '' || ($status ?? '') !== '';
    @endphp

    <div class="space-y-6">
        {{-- Hero Header (matches Screenshot 5) --}}
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[30%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-24 h-64 w-64 rounded-full bg-[#EAF4FF]/70"></div>
                <div class="absolute right-8 top-10 h-40 w-40 rounded-full bg-[#F2F8FF]"></div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">DENTRA / Clinic Management</p>
                    <h1 class="mt-1.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink sm:text-[36px]">Doctors</h1>
                    <p class="mt-1.5 text-sm text-dentra-secondary">
                        Manage your dental team, professional information, and clinic assignments.
                    </p>
                </div>

                @canDent('doctors.manage')
                    <a href="{{ route('clinic.doctors.create') }}" class="dentra-btn-primary w-full px-6 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        <span>Add Doctor</span>
                    </a>
                @endcanDent
            </div>
        </section>

        {{-- 3 KPI Cards (matches Screenshot 5) --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="dentra-card flex items-start justify-between p-6">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Total Doctors</p>
                    <p class="mt-3 text-3xl font-bold text-dentra-ink tabular-nums">{{ number_format($summary['total'] ?? 0) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Registered in this clinic</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-pale text-dentra-blue" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <circle cx="12" cy="7" r="3" />
                        <path stroke-linecap="round" d="M5 20a7 7 0 0 1 14 0" />
                    </svg>
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-6">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Active Doctors</p>
                    <p class="mt-3 text-3xl font-bold text-[#24824E] tabular-nums">{{ number_format($summary['active'] ?? 0) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Available doctor profiles</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-dentra-emeraldSoft text-[#24824E]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                    </svg>
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-6">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Inactive Doctors</p>
                    <p class="mt-3 text-3xl font-bold text-dentra-secondary tabular-nums">{{ number_format($summary['inactive'] ?? 0) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Currently inactive</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#F1F4F8] text-[#5C6B7F]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M7 12h10" />
                    </svg>
                </span>
            </div>
        </div>

        {{-- Doctor Directory (matches Screenshot 5) --}}
        <section aria-labelledby="doctors-directory-heading" class="dentra-card overflow-hidden">
            <div class="border-b border-dentra-border p-5 sm:p-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 id="doctors-directory-heading" class="text-base font-bold text-dentra-ink">Doctor Directory</h2>
                        <p class="mt-0.5 text-xs text-dentra-muted">Search and manage registered doctors.</p>
                    </div>

                    <form method="GET" action="{{ route('clinic.doctors.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="min-w-[220px]">
                            <label for="doctor_search" class="sr-only">Search doctors by name, code, specialization, or email</label>
                            <input id="doctor_search" type="search" name="search" value="{{ $search }}" placeholder="Search name, code, specialty..." class="dentra-input">
                        </div>

                        <div>
                            <label for="doctor_status_filter" class="sr-only">Filter doctors by status</label>
                            <select id="doctor_status_filter" name="status" class="dentra-input">
                                <option value="">All statuses</option>
                                <option value="active" @selected($status === 'active')>Active</option>
                                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                            </select>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="submit" class="dentra-btn-navy">Search</button>
                            @if ($hasActiveFilter)
                                <a href="{{ route('clinic.doctors.index') }}" class="dentra-btn-secondary">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            @if ($doctors->isNotEmpty())
                <div class="divide-y divide-dentra-border md:hidden">
                    @foreach ($doctors as $doctor)
                        @php
                            $initials = mb_strtoupper(mb_substr(trim($doctor->name ?? 'D'), 0, 2));
                        @endphp
                        <article class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[14px] bg-dentra-pale text-xs font-bold text-dentra-blueDark">{{ $initials }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-dentra-ink">{{ $doctor->name }}</p>
                                        <p class="text-xs text-dentra-muted tabular-nums">{{ $doctor->doctor_code }}</p>
                                    </div>
                                </div>
                                <x-status-badge :status="$doctor->status" />
                            </div>
                            <p class="text-xs text-dentra-secondary">{{ $doctor->specialization ?: 'Not specified' }} · {{ $doctor->branch?->name ?? 'All branches' }}</p>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <a href="{{ route('clinic.doctors.show', $doctor) }}" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle">View</a>
                                @canDent('doctors.manage')
                                    <a href="{{ route('clinic.doctors.edit', $doctor) }}" class="dentra-btn-soft">Edit</a>
                                    <form
                                        method="POST"
                                        action="{{ route('clinic.doctors.destroy', $doctor) }}"
                                        data-confirm-title="Delete {{ $doctor->name }}?"
                                        data-confirm-message="This deletes doctor profile {{ $doctor->doctor_code }} from {{ $tenant->name }}."
                                        data-confirm-warning="If this doctor has existing appointments or records, consider setting their status to Inactive instead."
                                        data-confirm-button="Delete Doctor"
                                        data-confirm-tone="danger"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-[#F3CFD8] bg-white px-3.5 py-2 text-xs font-semibold text-[#C23B53] hover:bg-dentra-dangerSoft">Delete</button>
                                    </form>
                                @endcanDent
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-dentra-border bg-dentra-subtle text-[11px] font-semibold uppercase tracking-[0.08em] text-dentra-muted">
                                <th scope="col" class="px-6 py-4">Doctor</th>
                                <th scope="col" class="px-6 py-4">Specialization</th>
                                <th scope="col" class="px-6 py-4">Branch</th>
                                <th scope="col" class="px-6 py-4">Contact</th>
                                <th scope="col" class="px-6 py-4">Status</th>
                                <th scope="col" class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF3F8]">
                            @foreach ($doctors as $doctor)
                                @php
                                    $initials = mb_strtoupper(mb_substr(trim($doctor->name ?? 'D'), 0, 2));
                                @endphp
                                <tr class="transition-colors hover:bg-[#F9FBFE]">
                                    <td class="px-6 py-4 align-middle">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[14px] bg-dentra-pale text-xs font-bold text-dentra-blueDark">{{ $initials }}</span>
                                            <div>
                                                <a href="{{ route('clinic.doctors.show', $doctor) }}" class="font-semibold text-dentra-ink hover:text-dentra-blue hover:underline">{{ $doctor->name }}</a>
                                                <p class="text-xs text-dentra-muted tabular-nums">{{ $doctor->doctor_code }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 align-middle text-dentra-secondary">{{ $doctor->specialization ?: 'Not specified' }}</td>
                                    <td class="px-6 py-4 align-middle text-dentra-secondary">{{ $doctor->branch?->name ?? 'All branches' }}</td>
                                    <td class="px-6 py-4 align-middle">
                                        <p class="font-medium text-dentra-ink">{{ $doctor->phone ?: '—' }}</p>
                                        @if ($doctor->email)
                                            <p class="text-xs text-dentra-muted">{{ $doctor->email }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle">
                                        <x-status-badge :status="$doctor->status" />
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <a href="{{ route('clinic.doctors.show', $doctor) }}" aria-label="View {{ $doctor->name }}" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle">View</a>
                                            @canDent('doctors.manage')
                                                <a href="{{ route('clinic.doctors.edit', $doctor) }}" aria-label="Edit {{ $doctor->name }}" class="dentra-btn-soft">Edit</a>
                                                <form
                                                    method="POST"
                                                    action="{{ route('clinic.doctors.destroy', $doctor) }}"
                                                    data-confirm-title="Delete {{ $doctor->name }}?"
                                                    data-confirm-message="This deletes doctor profile {{ $doctor->doctor_code }} from {{ $tenant->name }}."
                                                    data-confirm-warning="If this doctor has existing appointments or records, consider setting their status to Inactive instead."
                                                    data-confirm-button="Delete Doctor"
                                                    data-confirm-tone="danger"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" aria-label="Delete {{ $doctor->name }}" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-[#F3CFD8] bg-white px-3.5 py-2 text-xs font-semibold text-[#C23B53] hover:bg-dentra-dangerSoft">Delete</button>
                                                </form>
                                            @endcanDent
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($doctors->hasPages())
                    <div class="border-t border-dentra-border px-6 py-4">{{ $doctors->links() }}</div>
                @endif
            @else
                <div class="p-12 text-center">
                    <p class="text-base font-semibold text-dentra-ink">{{ $hasActiveFilter ? 'No doctors match these filters' : 'No doctors added yet' }}</p>
                    <p class="mt-1 text-sm text-dentra-secondary">{{ $hasActiveFilter ? 'Clear your search or status filter to view all clinic doctors.' : 'Add a doctor profile to assign appointments and queue tickets.' }}</p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2.5">
                        @if ($hasActiveFilter)
                            <a href="{{ route('clinic.doctors.index') }}" class="dentra-btn-secondary">Reset filters</a>
                        @endif
                        @canDent('doctors.manage')
                            <a href="{{ route('clinic.doctors.create') }}" class="dentra-btn-primary">Add Doctor</a>
                        @endcanDent
                    </div>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
