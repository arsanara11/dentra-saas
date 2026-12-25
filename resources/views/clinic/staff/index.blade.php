<x-app-layout title="Staff & Roles">
    <div class="space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[34%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-20 -top-24 h-72 w-72 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-10 h-44 w-44 rounded-full bg-[#F2F8FF]"></div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Access Control</p>
                    <h1 class="mt-1.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink sm:text-[36px]">Staff & Roles</h1>
                    <p class="mt-1.5 max-w-xl text-sm text-dentra-secondary">
                        Manage clinic team members, assign RBAC roles, and control active access to {{ $tenant->name }}.
                    </p>
                </div>

                @canDent('staff.manage')
                    <a href="{{ route('clinic.staff.create') }}" class="dentra-btn-primary w-full px-6 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        <span>Add Staff Member</span>
                    </a>
                @endcanDent
            </div>
        </section>

        <section class="dentra-card overflow-hidden">
            <div class="border-b border-dentra-border px-6 py-4">
                <h2 class="text-base font-bold text-dentra-ink">Clinic Team ({{ $members->count() }})</h2>
            </div>

            <div class="divide-y divide-dentra-border md:hidden">
                @foreach ($members as $member)
                    <article class="space-y-2.5 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-dentra-ink">{{ $member->name }}</p>
                                <p class="text-xs text-dentra-secondary">{{ $member->email }}</p>
                            </div>
                            <x-status-badge :status="$member->is_active ? 'active' : 'inactive'" />
                        </div>
                        <div class="flex items-center justify-between pt-1">
                            <span class="rounded-xl bg-dentra-pale px-3 py-1 text-xs font-semibold text-dentra-blueDark">{{ $member->role_name }}</span>
                            @canDent('staff.manage')
                                <a href="{{ route('clinic.staff.edit', $member->id) }}" class="dentra-btn-soft">Manage Access</a>
                            @endcanDent
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-dentra-border bg-dentra-subtle text-[11px] font-semibold uppercase tracking-[0.08em] text-dentra-muted">
                            <th class="px-6 py-4">Staff Member</th>
                            <th class="px-6 py-4">Assigned Role</th>
                            <th class="px-6 py-4">Access Status</th>
                            <th class="px-6 py-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF3F8]">
                        @foreach ($members as $member)
                            <tr class="transition-colors hover:bg-[#F9FBFE]">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-dentra-ink">
                                        {{ $member->name }}
                                        @if ((int) $member->id === (int) auth()->id())
                                            <span class="ml-1.5 rounded-full bg-dentra-subtle px-2 py-0.5 text-[11px] font-medium text-dentra-muted">You</span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-dentra-muted">{{ $member->email }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="rounded-xl bg-dentra-pale px-3 py-1 text-xs font-semibold text-dentra-blueDark">{{ $member->role_name }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <x-status-badge :status="$member->is_active ? 'active' : 'inactive'" />
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @canDent('staff.manage')
                                        <a href="{{ route('clinic.staff.edit', $member->id) }}" class="dentra-btn-soft">Manage Access</a>
                                    @endcanDent
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
