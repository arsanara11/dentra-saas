<x-app-layout title="Service Catalog">
    @php
        $canManage = auth()->user()->hasPermission('services.manage', $tenant);
        $currency = strtoupper($tenant->currency ?: 'IDR');
        $zeroDecimalCurrencies = ['IDR', 'JPY', 'KRW', 'VND'];
        $decimals = in_array($currency, $zeroDecimalCurrencies, true) ? 0 : 2;
        $hasActiveFilter = ($search ?? '') !== '' || ($status ?? '') !== '';

        $formatPrice = function ($amount) use ($currency, $decimals) {
            if ($currency === 'IDR') {
                return 'Rp' . number_format((float) $amount, 0, ',', '.');
            }
            return $currency . ' ' . number_format((float) $amount, $decimals);
        };
    @endphp

    <div class="space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[34%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-24 h-72 w-72 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-10 top-10 h-44 w-44 rounded-full bg-[#F2F8FF]"></div>
            </div>
            <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-dentra-muted">
                        <a href="{{ route('dashboard') }}" class="hover:text-dentra-blue">Clinic</a>
                        <span aria-hidden="true">›</span>
                        <span aria-current="page" class="font-semibold text-dentra-blue">Service Catalog</span>
                    </nav>
                    <h1 class="mt-2.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink sm:text-[36px]">Service Catalog</h1>
                    <p class="mt-1.5 text-sm text-dentra-secondary">
                        Standard dental procedures, default appointment durations, and baseline pricing.
                    </p>
                </div>

                @if ($canManage)
                    <a href="{{ route('clinic.services.create') }}" class="dentra-btn-primary w-full px-6 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        <span>Add Service</span>
                    </a>
                @endif
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="dentra-card flex items-start justify-between p-6">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Total Services</p>
                    <p class="mt-3 text-3xl font-bold text-dentra-ink tabular-nums">{{ number_format($statistics['total'] ?? 0) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">In clinic catalog</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[15px] bg-dentra-pale text-dentra-blue" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5h6M9 3h6a1 1 0 0 1 1 1v1H8V4a1 1 0 0 1 1-1ZM7 5H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1" />
                    </svg>
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-6">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Active Services</p>
                    <p class="mt-3 text-3xl font-bold text-[#24824E] tabular-nums">{{ number_format($statistics['active'] ?? 0) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Available for booking</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-dentra-emeraldSoft text-[#24824E]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                    </svg>
                </span>
            </div>

            <div class="dentra-card flex items-start justify-between p-6">
                <div>
                    <p class="text-xs font-medium text-dentra-secondary">Inactive Services</p>
                    <p class="mt-3 text-3xl font-bold text-dentra-secondary tabular-nums">{{ number_format($statistics['inactive'] ?? 0) }}</p>
                    <p class="mt-1.5 text-xs text-dentra-muted">Archived for history</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#F1F4F8] text-[#5C6B7F]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M7 12h10" />
                    </svg>
                </span>
            </div>
        </div>

        <section aria-labelledby="services-directory-heading" class="dentra-card overflow-hidden">
            <div class="border-b border-dentra-border p-5 sm:p-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 id="services-directory-heading" class="text-base font-bold text-dentra-ink">Catalog Items</h2>
                        <p class="mt-0.5 text-xs text-dentra-muted">Search services by name, code, or category.</p>
                    </div>

                    <form method="GET" action="{{ route('clinic.services.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="min-w-[220px]">
                            <label for="service_search" class="sr-only">Search services by name, code, or category</label>
                            <input id="service_search" type="search" name="search" value="{{ $search }}" placeholder="Search name, code, category..." class="dentra-input">
                        </div>
                        <div>
                            <label for="service_status_filter" class="sr-only">Filter services by status</label>
                            <select id="service_status_filter" name="status" class="dentra-input">
                                <option value="">All statuses</option>
                                <option value="active" @selected($status === 'active')>Active</option>
                                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="dentra-btn-navy">Filter</button>
                            @if ($hasActiveFilter)
                                <a href="{{ route('clinic.services.index') }}" class="dentra-btn-secondary">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            @if ($services->isNotEmpty())
                <div class="divide-y divide-dentra-border md:hidden">
                    @foreach ($services as $service)
                        @php $isUsed = (int) $service->appointments_count > 0; @endphp
                        <article class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-dentra-ink">{{ $service->name }}</p>
                                    <p class="text-xs text-dentra-muted tabular-nums">{{ $service->code }} · {{ $service->category ?: 'Uncategorized' }}</p>
                                </div>
                                <x-status-badge :status="$service->status" />
                            </div>
                            <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-dentra-ink tabular-nums">
                                <span>{{ (int) $service->duration_minutes }} min</span>
                                <span>{{ $formatPrice($service->price) }}</span>
                                <span class="text-dentra-muted">{{ $service->appointments_count }} {{ \Illuminate\Support\Str::plural('booking', $service->appointments_count) }}</span>
                            </div>
                            @if ($canManage)
                                <div class="flex flex-wrap items-center gap-2 pt-1">
                                    <a href="{{ route('clinic.services.edit', $service) }}" class="dentra-btn-soft">Edit</a>
                                    <form method="POST" action="{{ route('clinic.services.toggle', $service) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle">
                                            {{ $service->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                    @if (! $isUsed)
                                        <form
                                            method="POST"
                                            action="{{ route('clinic.services.destroy', $service) }}"
                                            data-confirm-title="Delete {{ $service->name }}?"
                                            data-confirm-message="This permanently removes service {{ $service->code }} from the catalog."
                                            data-confirm-button="Delete Service"
                                            data-confirm-tone="danger"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-[#F3CFD8] bg-white px-3.5 py-2 text-xs font-semibold text-[#C23B53] hover:bg-dentra-dangerSoft">Delete</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-dentra-muted">In use (deactivate instead)</span>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-dentra-border bg-dentra-subtle text-[11px] font-semibold uppercase tracking-[0.08em] text-dentra-muted">
                                <th scope="col" class="px-6 py-4">Service</th>
                                <th scope="col" class="px-6 py-4">Category</th>
                                <th scope="col" class="px-6 py-4">Duration</th>
                                <th scope="col" class="px-6 py-4">Price</th>
                                <th scope="col" class="px-6 py-4">Usage</th>
                                <th scope="col" class="px-6 py-4">Status</th>
                                <th scope="col" class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF3F8]">
                            @foreach ($services as $service)
                                @php $isUsed = (int) $service->appointments_count > 0; @endphp
                                <tr class="transition-colors hover:bg-[#F9FBFE]">
                                    <td class="px-6 py-4 align-middle">
                                        <p class="font-semibold text-dentra-ink">{{ $service->name }}</p>
                                        <p class="text-xs text-dentra-muted tabular-nums">{{ $service->code }}</p>
                                    </td>
                                    <td class="px-6 py-4 align-middle text-dentra-secondary">{{ $service->category ?: 'Uncategorized' }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle font-medium text-dentra-ink tabular-nums">{{ (int) $service->duration_minutes }} min</td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle font-semibold text-dentra-ink tabular-nums">{{ $formatPrice($service->price) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle text-xs text-dentra-secondary tabular-nums">{{ $service->appointments_count }} {{ \Illuminate\Support\Str::plural('booking', $service->appointments_count) }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle"><x-status-badge :status="$service->status" /></td>
                                    <td class="whitespace-nowrap px-6 py-4 align-middle text-right">
                                        @if ($canManage)
                                            <div class="inline-flex items-center justify-end gap-2">
                                                <a href="{{ route('clinic.services.edit', $service) }}" aria-label="Edit {{ $service->name }}" class="dentra-btn-soft">Edit</a>
                                                <form method="POST" action="{{ route('clinic.services.toggle', $service) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" aria-label="{{ $service->is_active ? 'Deactivate' : 'Activate' }} {{ $service->name }}" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink hover:bg-dentra-subtle">
                                                        {{ $service->is_active ? 'Deactivate' : 'Activate' }}
                                                    </button>
                                                </form>
                                                @if (! $isUsed)
                                                    <form
                                                        method="POST"
                                                        action="{{ route('clinic.services.destroy', $service) }}"
                                                        data-confirm-title="Delete {{ $service->name }}?"
                                                        data-confirm-message="This permanently removes service {{ $service->code }} from the catalog."
                                                        data-confirm-button="Delete Service"
                                                        data-confirm-tone="danger"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" aria-label="Delete {{ $service->name }}" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-[#F3CFD8] bg-white px-3.5 py-2 text-xs font-semibold text-[#C23B53] hover:bg-dentra-dangerSoft">Delete</button>
                                                    </form>
                                                @else
                                                    <span class="px-2 text-xs text-dentra-muted" title="Services used in appointments cannot be deleted; deactivate instead.">In use</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-dentra-muted">View only</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($services->hasPages())
                    <div class="border-t border-dentra-border px-6 py-4">{{ $services->links() }}</div>
                @endif
            @else
                <div class="p-12 text-center">
                    <p class="text-base font-semibold text-dentra-ink">{{ $hasActiveFilter ? 'No services match these filters' : 'No services in the catalog yet' }}</p>
                    <p class="mt-1 text-sm text-dentra-secondary">{{ $hasActiveFilter ? 'Clear your search or status filter to see all services.' : 'Add standard treatments with default durations so scheduling calculates end times automatically.' }}</p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2.5">
                        @if ($hasActiveFilter)
                            <a href="{{ route('clinic.services.index') }}" class="dentra-btn-secondary">Reset filters</a>
                        @endif
                        @if ($canManage)
                            <a href="{{ route('clinic.services.create') }}" class="dentra-btn-primary">Add Service</a>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
