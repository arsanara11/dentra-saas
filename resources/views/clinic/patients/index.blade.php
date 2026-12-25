<x-app-layout title="Patients">
    <div class="space-y-6">
        {{-- Hero Banner --}}
        <section class="dentra-hero-card p-6 sm:p-9">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[38%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-24 h-72 w-72 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-12 top-10 h-44 w-44 rounded-full bg-[#F2F8FF]"></div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-xl">
                    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-dentra-muted">
                        <a href="{{ route('dashboard') }}" class="hover:text-dentra-blue">Clinic</a>
                        <span aria-hidden="true">›</span>
                        <span aria-current="page" class="font-semibold text-dentra-blue">Patients</span>
                    </nav>
                    <p class="mt-3 text-xs font-medium text-dentra-muted">{{ $tenant->name }}</p>
                    <h1 class="mt-0.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink sm:text-[38px]">Patients</h1>
                    <p class="mt-2 text-sm leading-6 text-dentra-secondary">
                        Manage registered patient profiles, contact details, allergies, and active eligibility in one place.
                    </p>
                </div>

                @canDent('patients.create')
                    <a href="{{ route('clinic.patients.create') }}" class="dentra-btn-primary w-full px-6 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        <span>New Patient</span>
                    </a>
                @endcanDent
            </div>
        </section>

        {{-- Directory Card --}}
        <section aria-labelledby="patients-directory-heading" class="dentra-card overflow-hidden">
            <div class="border-b border-dentra-border p-5 sm:p-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[14px] bg-dentra-pale text-dentra-blue" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-3A4.5 4.5 0 0 0 4 18.5V20M16 11a3 3 0 0 1 3 3v1" />
                                <circle cx="10" cy="7" r="3" />
                            </svg>
                        </span>
                        <div>
                            <h2 id="patients-directory-heading" class="text-base font-bold text-dentra-ink">Patient Directory</h2>
                            <p class="text-xs text-dentra-muted">{{ number_format($patients->total()) }} registered {{ \Illuminate\Support\Str::plural('patient', $patients->total()) }}</p>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('clinic.patients.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="min-w-[240px]">
                            <label for="patient_search" class="sr-only">Search by patient name, number, phone, or email</label>
                            <input
                                id="patient_search"
                                type="search"
                                name="search"
                                value="{{ $search }}"
                                placeholder="Search patients..."
                                class="dentra-input"
                            >
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="dentra-btn-primary">Search</button>
                            @if ($search !== '')
                                <a href="{{ route('clinic.patients.index') }}" class="dentra-btn-secondary">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            @if ($patients->isNotEmpty())
                <div class="divide-y divide-dentra-border md:hidden">
                    @foreach ($patients as $patient)
                        @php
                            $initials = mb_strtoupper(
                                mb_substr($patient->first_name ?? '', 0, 1) . mb_substr($patient->last_name ?? '', 0, 1)
                            ) ?: 'P';
                        @endphp
                        <article class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[14px] bg-dentra-pale text-xs font-bold text-dentra-blueDark">
                                        {{ $initials }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-dentra-ink">{{ $patient->full_name }}</p>
                                        <p class="text-xs text-dentra-muted tabular-nums">{{ $patient->patient_number }}</p>
                                    </div>
                                </div>
                                <x-status-badge :status="$patient->status" />
                            </div>
                            <p class="text-xs text-dentra-secondary">
                                {{ $patient->phone ?: 'No phone' }} · {{ $patient->gender ? ucfirst($patient->gender) : 'Unspecified' }}
                            </p>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <a href="{{ route('clinic.patients.show', $patient) }}" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle">View</a>
                                @canDent('patients.update')
                                    <a href="{{ route('clinic.patients.edit', $patient) }}" class="dentra-btn-soft">Edit</a>
                                @endcanDent
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-dentra-border bg-dentra-subtle text-[11px] font-semibold uppercase tracking-[0.08em] text-dentra-muted">
                                <th scope="col" class="px-6 py-4">Patient</th>
                                <th scope="col" class="px-6 py-4">Patient No.</th>
                                <th scope="col" class="px-6 py-4">Contact</th>
                                <th scope="col" class="px-6 py-4">Gender & DOB</th>
                                <th scope="col" class="px-6 py-4">Status</th>
                                <th scope="col" class="px-6 py-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF3F8]">
                            @foreach ($patients as $patient)
                                @php
                                    $initials = mb_strtoupper(
                                        mb_substr($patient->first_name ?? '', 0, 1) . mb_substr($patient->last_name ?? '', 0, 1)
                                    ) ?: 'P';
                                @endphp
                                <tr class="transition-colors hover:bg-[#F9FBFE]">
                                    <td class="px-6 py-4 align-middle">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[14px] bg-dentra-pale text-xs font-bold text-dentra-blueDark">
                                                {{ $initials }}
                                            </span>
                                            <a href="{{ route('clinic.patients.show', $patient) }}" class="font-semibold text-dentra-ink hover:text-dentra-blue hover:underline">
                                                {{ $patient->full_name }}
                                            </a>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle font-medium text-dentra-secondary tabular-nums">
                                        {{ $patient->patient_number }}
                                    </td>
                                    <td class="px-6 py-4 align-middle">
                                        <p class="font-medium text-dentra-ink">{{ $patient->phone ?: '—' }}</p>
                                        @if ($patient->email)
                                            <p class="text-xs text-dentra-muted">{{ $patient->email }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle">
                                        <p class="font-medium text-dentra-ink">{{ $patient->gender ? ucfirst($patient->gender) : '—' }}</p>
                                        <p class="text-xs text-dentra-muted tabular-nums">{{ $patient->date_of_birth ? $patient->date_of_birth->format('d M Y') : 'No DOB' }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle">
                                        <x-status-badge :status="$patient->status" />
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <a
                                                href="{{ route('clinic.patients.show', $patient) }}"
                                                aria-label="View {{ $patient->full_name }}"
                                                class="inline-flex min-h-[40px] items-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle"
                                            >
                                                View
                                            </a>
                                            @canDent('patients.update')
                                                <a
                                                    href="{{ route('clinic.patients.edit', $patient) }}"
                                                    aria-label="Edit {{ $patient->full_name }}"
                                                    class="dentra-btn-soft"
                                                >
                                                    Edit
                                                </a>
                                            @endcanDent
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-3 border-t border-dentra-border px-6 py-4 text-xs text-dentra-muted sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        Showing <span class="font-semibold text-dentra-ink">{{ $patients->firstItem() }}</span> to
                        <span class="font-semibold text-dentra-ink">{{ $patients->lastItem() }}</span> of
                        <span class="font-semibold text-dentra-ink">{{ $patients->total() }}</span> patients
                    </p>
                    <div>{{ $patients->links() }}</div>
                </div>
            @else
                <div class="p-12 text-center">
                    <p class="text-base font-semibold text-dentra-ink">
                        {{ $search !== '' ? 'No patients match "' . $search . '"' : 'No patients registered yet' }}
                    </p>
                    <p class="mt-1 text-sm text-dentra-secondary">
                        {{ $search !== '' ? 'Try another name, patient number, or phone number.' : 'Register your first patient to schedule appointments and queue tickets.' }}
                    </p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2.5">
                        @if ($search !== '')
                            <a href="{{ route('clinic.patients.index') }}" class="dentra-btn-secondary">Clear search</a>
                        @endif
                        @canDent('patients.create')
                            <a href="{{ route('clinic.patients.create') }}" class="dentra-btn-primary">New Patient</a>
                        @endcanDent
                    </div>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
