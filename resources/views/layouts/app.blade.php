@props(['title' => null])

@php
    $user = auth()->user();
    $activeTenant = app(\App\Support\TenantContext::class)->get();
    $activeRole = $user ? $user->roleForTenant($activeTenant) : null;
    $userTenants = $user ? $user->activeTenants()->get(['tenants.id', 'tenants.name']) : collect();
    $userInitial = mb_strtoupper(mb_substr($user->name ?? 'D', 0, 1));

    $navItems = [
        [
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'active' => request()->routeIs('dashboard'),
            'permission' => null,
            'icon' => 'home',
        ],
        [
            'label' => 'Patients',
            'route' => 'clinic.patients.index',
            'active' => request()->routeIs('clinic.patients.*'),
            'permission' => 'patients.view',
            'icon' => 'patients',
        ],
        [
            'label' => 'Appointments',
            'route' => 'clinic.appointments.index',
            'active' => request()->routeIs('clinic.appointments.*'),
            'permission' => 'appointments.view',
            'icon' => 'calendar',
        ],
        [
            'label' => 'Queue',
            'route' => 'clinic.queues.index',
            'active' => request()->routeIs('clinic.queues.*'),
            'permission' => 'queues.view',
            'icon' => 'queue',
        ],
        [
            'label' => 'Doctors',
            'route' => 'clinic.doctors.index',
            'active' => request()->routeIs('clinic.doctors.*'),
            'permission' => 'doctors.view',
            'icon' => 'doctors',
        ],
        [
            'label' => 'Services',
            'route' => 'clinic.services.index',
            'active' => request()->routeIs('clinic.services.*'),
            'permission' => 'services.view',
            'icon' => 'services',
        ],
        [
            'label' => 'Dental Records',
            'route' => 'clinic.dental-records.index',
            'active' => request()->routeIs('clinic.dental-records.*'),
            'permission' => 'dental_records.view',
            'icon' => 'records',
        ],
        [
            'label' => 'Billing & Invoices',
            'route' => 'clinic.invoices.index',
            'active' => request()->routeIs('clinic.invoices.*'),
            'permission' => 'billing.view',
            'icon' => 'billing',
        ],
        [
            'label' => 'Branches',
            'route' => 'clinic.branches.index',
            'active' => request()->routeIs('clinic.branches.*'),
            'permission' => 'branches.view',
            'icon' => 'branches',
        ],
        [
            'label' => 'Staff & Roles',
            'route' => 'clinic.staff.index',
            'active' => request()->routeIs('clinic.staff.*'),
            'permission' => 'staff.view',
            'icon' => 'staff',
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="view-transition" content="same-origin">
    <title>{{ $title ? $title . ' - DENTRA' : 'DENTRA Clinic' }}</title>

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%235B9DF9'/%3E%3Cpath d='M10 8.5c1.4-1 2.9-.9 4-.3.7.4 1.3.4 2 0 1.1-.6 2.6-.7 4 .3 2 1.5 2.6 4 2.1 6.4-.5 2.7-1.9 5.2-2.9 8-.6 1.7-1 4.2-2.4 4.2-1.4 0-1.5-1.9-3-1.9s-1.6 1.9-3 1.9c-1.4 0-1.8-2.5-2.4-4.2-1-2.8-2.4-5.3-2.9-8-.5-2.4.1-4.9 2.1-6.4Z' fill='none' stroke='%23FFFFFF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')

    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body
    x-data="{ mobileNavOpen: false }"
    x-on:keydown.escape.window="mobileNavOpen = false"
    class="min-h-screen bg-dentra-canvas font-sans text-dentra-ink antialiased"
>
    <div id="dentra-progress" class="dentra-progress-bar" aria-hidden="true"></div>

    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-dentra-blue focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-soft"
    >
        Skip to main content
    </a>

    <div class="flex min-h-screen w-full">
        {{-- Desktop Compact Icon-Rail Sidebar (Original DENTRA look + full accessibility) --}}
        <aside
            aria-label="Primary clinic navigation"
            style="view-transition-name: dentra-sidebar;"
            class="sticky top-0 z-40 hidden h-screen w-[104px] shrink-0 flex-col items-center border-r border-[#EEF2F7] bg-white py-6 lg:flex"
        >
            <a
                href="{{ route('dashboard') }}"
                class="mb-5 flex flex-col items-center rounded-2xl px-2 py-1 transition-transform duration-150 hover:scale-[1.02]"
            >
                <span class="flex h-11 w-11 items-center justify-center rounded-[15px] bg-dentra-pale text-dentra-blue">
                    <x-application-logo class="h-6 w-6" />
                </span>
                <span class="mt-1.5 text-[9px] font-bold tracking-[0.25em] text-[#566176]">DENTRA</span>
            </a>

            <nav class="flex flex-1 flex-col items-center gap-1.5" aria-label="Main menu">
                @foreach ($navItems as $item)
                    @if ($item['permission'] === null || ($user && $user->hasPermission($item['permission'], $activeTenant)))
                        <a
                            href="{{ route($item['route']) }}"
                            @if ($item['active']) aria-current="page" @endif
                            aria-label="{{ $item['label'] }}"
                            class="group relative flex h-10 w-10 items-center justify-center rounded-[14px] transition-all duration-200 {{ $item['active']
                                ? 'bg-dentra-pale text-dentra-blue shadow-sm'
                                : 'text-[#8995A8] hover:bg-[#F2F7FD] hover:text-dentra-blue' }}"
                        >
                            @switch($item['icon'])
                                @case('home')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 11.5 12 4l8 7.5M6.5 10.5V20h11v-9.5M10 20v-5h4v5" />
                                    </svg>
                                    @break
                                @case('patients')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-3A4.5 4.5 0 0 0 4 18.5V20M16 11a3 3 0 0 1 3 3v1" />
                                        <circle cx="10" cy="7" r="3" />
                                    </svg>
                                    @break
                                @case('calendar')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="4" y="5" width="16" height="15" rx="3" />
                                        <path stroke-linecap="round" d="M8 3v4M16 3v4M4 10h16M8 14h3M8 17h2" />
                                    </svg>
                                    @break
                                @case('queue')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" d="M8 6h11M8 12h11M8 18h7" />
                                        <circle cx="4.5" cy="6" r="1" fill="currentColor" stroke="none" />
                                        <circle cx="4.5" cy="12" r="1" fill="currentColor" stroke="none" />
                                        <circle cx="4.5" cy="18" r="1" fill="currentColor" stroke="none" />
                                    </svg>
                                    @break
                                @case('doctors')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="12" cy="7" r="3" />
                                        <path stroke-linecap="round" d="M5 20a7 7 0 0 1 14 0" />
                                    </svg>
                                    @break
                                @case('services')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5h6M9 3h6a1 1 0 0 1 1 1v1H8V4a1 1 0 0 1 1-1ZM7 5H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1M9 14l2 2 4-4" />
                                    </svg>
                                    @break
                                @case('records')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 4h12a2 2 0 0 1 2 2v14H4V6a2 2 0 0 1 2-2Z" />
                                        <path stroke-linecap="round" d="M8 9h8M8 13h8M8 17h5" />
                                    </svg>
                                    @break
                                @case('billing')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 4h14v16l-2.5-1.5L14 20l-2-1.5L10 20l-2.5-1.5L5 20V4Z" />
                                        <path stroke-linecap="round" d="M8.5 9h7M8.5 13h4.5" />
                                    </svg>
                                    @break
                                @case('branches')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 20h16M6 20V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v14M10 9h1M13 9h1M10 13h1M13 13h1M10 20v-3h4v3" />
                                    </svg>
                                    @break
                                @case('staff')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5 6v5.5c0 4.2 3 7.8 7 9.5 4-1.7 7-5.3 7-9.5V6l-7-3Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m9.5 12 1.8 1.8 3.4-3.6" />
                                    </svg>
                                    @break
                            @endswitch

                            <span
                                aria-hidden="true"
                                class="pointer-events-none absolute left-[54px] z-50 whitespace-nowrap rounded-xl bg-dentra-navy px-3 py-1.5 text-xs font-medium text-white opacity-0 shadow-soft transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100"
                            >
                                {{ $item['label'] }}
                            </span>
                        </a>
                    @endif
                @endforeach
            </nav>

            {{-- Bottom Real Account Actions (Profile & Logout) --}}
            <div class="flex flex-col items-center gap-1.5 pt-2">
                <a
                    href="{{ route('profile.edit') }}"
                    @if (request()->routeIs('profile.*')) aria-current="page" @endif
                    aria-label="Profile settings"
                    class="group relative flex h-10 w-10 items-center justify-center rounded-[14px] transition-all duration-200 {{ request()->routeIs('profile.*')
                        ? 'bg-dentra-pale text-dentra-blue'
                        : 'text-[#8995A8] hover:bg-[#F2F7FD] hover:text-dentra-blue' }}"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="8" r="3.5" />
                        <path stroke-linecap="round" d="M5 20a7 7 0 0 1 14 0" />
                    </svg>
                    <span
                        aria-hidden="true"
                        class="pointer-events-none absolute left-[54px] z-50 whitespace-nowrap rounded-xl bg-dentra-navy px-3 py-1.5 text-xs font-medium text-white opacity-0 shadow-soft transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100"
                    >
                        Profile
                    </span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        aria-label="Log out"
                        class="group relative flex h-10 w-10 items-center justify-center rounded-[14px] text-[#8995A8] transition-all duration-200 hover:bg-dentra-dangerSoft hover:text-dentra-dangerHover"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 4H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8M11 12h9m0 0-3-3m3 3-3 3" />
                        </svg>
                        <span
                            aria-hidden="true"
                            class="pointer-events-none absolute left-[54px] z-50 whitespace-nowrap rounded-xl bg-dentra-navy px-3 py-1.5 text-xs font-medium text-white opacity-0 shadow-soft transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100"
                        >
                            Log Out
                        </span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Mobile Navigation Drawer (< lg) --}}
        <div
            x-show="mobileNavOpen"
            x-cloak
            class="fixed inset-0 z-40 lg:hidden"
            role="dialog"
            aria-modal="true"
            aria-label="Mobile navigation menu"
        >
            <div
                x-show="mobileNavOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-[#1B263B]/40 backdrop-blur-[2px]"
                x-on:click="mobileNavOpen = false"
                aria-hidden="true"
            ></div>

            <div
                x-show="mobileNavOpen"
                x-transition:enter="transition ease-out duration-220"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-180"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="relative z-10 flex h-full w-72 max-w-[85vw] flex-col bg-white shadow-soft"
            >
                <div class="flex h-[74px] items-center justify-between border-b border-[#EEF2F7] px-5">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-[14px] bg-dentra-pale text-dentra-blue">
                            <x-application-logo class="h-6 w-6" />
                        </span>
                        <span class="text-sm font-bold tracking-[0.2em] text-[#566176]">DENTRA</span>
                    </a>
                    <button
                        type="button"
                        x-on:click="mobileNavOpen = false"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-dentra-secondary hover:bg-dentra-subtle hover:text-dentra-ink"
                        aria-label="Close navigation menu"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @if ($activeTenant)
                    <div class="border-b border-[#EEF2F7] bg-dentra-subtle px-5 py-3">
                        <p class="text-xs font-medium text-dentra-muted">Active clinic</p>
                        <p class="truncate text-sm font-semibold text-dentra-ink">{{ $activeTenant->name }}</p>
                        @if ($activeRole)
                            <p class="mt-0.5 text-xs font-medium text-dentra-blueDark">{{ $activeRole->name }}</p>
                        @endif
                        @if ($userTenants->count() > 1)
                            <form method="POST" action="{{ route('clinic.switch') }}" class="mt-2.5">
                                @csrf
                                <label for="mobile-clinic-switch" class="sr-only">Switch clinic</label>
                                <select
                                    id="mobile-clinic-switch"
                                    name="tenant_id"
                                    onchange="this.form.submit()"
                                    class="dentra-select h-10 text-xs"
                                >
                                    @foreach ($userTenants as $clinicOption)
                                        <option value="{{ $clinicOption->id }}" @selected($clinicOption->id === $activeTenant->id)>
                                            {{ $clinicOption->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                    </div>
                @endif

                <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Mobile menu">
                    @foreach ($navItems as $item)
                        @if ($item['permission'] === null || ($user && $user->hasPermission($item['permission'], $activeTenant)))
                            <a
                                href="{{ route($item['route']) }}"
                                @if ($item['active']) aria-current="page" @endif
                                x-on:click="mobileNavOpen = false"
                                class="flex min-h-[44px] items-center gap-3 rounded-[15px] px-3.5 py-2.5 text-sm font-medium transition-colors {{ $item['active']
                                    ? 'bg-dentra-pale font-semibold text-dentra-blueDark'
                                    : 'text-dentra-secondary hover:bg-dentra-subtle hover:text-dentra-ink' }}"
                            >
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </nav>

                <div class="border-t border-[#EEF2F7] p-3">
                    <a
                        href="{{ route('profile.edit') }}"
                        x-on:click="mobileNavOpen = false"
                        class="flex min-h-[44px] items-center rounded-[15px] px-3.5 py-2.5 text-sm font-medium text-dentra-secondary hover:bg-dentra-subtle hover:text-dentra-ink"
                    >
                        Profile settings
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="mt-1">
                        @csrf
                        <button
                            type="submit"
                            class="flex min-h-[44px] w-full items-center rounded-[15px] px-3.5 py-2.5 text-sm font-medium text-dentra-dangerHover hover:bg-dentra-dangerSoft"
                        >
                            Log Out
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Main Column --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header
                style="view-transition-name: dentra-topbar;"
                class="sticky top-0 z-30 flex h-[74px] shrink-0 items-center justify-between gap-3 border-b border-[#EEF2F7] bg-white/95 px-4 backdrop-blur-sm sm:px-6 lg:px-8"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        x-on:click="mobileNavOpen = true"
                        :aria-expanded="mobileNavOpen.toString()"
                        aria-label="Open navigation menu"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[14px] border border-dentra-border bg-white text-dentra-ink hover:bg-dentra-subtle lg:hidden"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 lg:hidden">
                        <span class="flex h-9 w-9 items-center justify-center rounded-[13px] bg-dentra-pale text-dentra-blue">
                            <x-application-logo class="h-5 w-5" />
                        </span>
                        <span class="text-sm font-bold tracking-[0.2em] text-[#566176]">DENTRA</span>
                    </a>

                    @if ($activeTenant)
                        <div class="hidden min-w-0 items-center gap-2.5 lg:flex">
                            @if ($userTenants->count() > 1)
                                <div
                                    x-data="{ clinicMenuOpen: false }"
                                    x-on:keydown.escape.window="clinicMenuOpen = false"
                                    x-on:click.outside="clinicMenuOpen = false"
                                    class="relative"
                                >
                                    <button
                                        type="button"
                                        x-on:click="clinicMenuOpen = !clinicMenuOpen"
                                        :aria-expanded="clinicMenuOpen.toString()"
                                        aria-haspopup="menu"
                                        class="inline-flex min-h-[40px] items-center gap-2 rounded-2xl border border-dentra-border bg-dentra-subtle px-3.5 py-1.5 text-sm font-semibold text-dentra-ink transition-colors hover:bg-dentra-pale/60"
                                    >
                                        <span class="h-2 w-2 rounded-full bg-[#2E9E63]" aria-hidden="true"></span>
                                        <span class="max-w-[240px] truncate">{{ $activeTenant->name }}</span>
                                        <svg class="h-4 w-4 text-dentra-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                        </svg>
                                    </button>
                                    <div
                                        x-show="clinicMenuOpen"
                                        x-cloak
                                        role="menu"
                                        class="absolute left-0 mt-2 w-64 rounded-[20px] border border-dentra-border bg-white p-2 shadow-soft"
                                    >
                                        <p class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-dentra-muted">Switch clinic</p>
                                        @foreach ($userTenants as $clinicOption)
                                            <form method="POST" action="{{ route('clinic.switch') }}">
                                                @csrf
                                                <input type="hidden" name="tenant_id" value="{{ $clinicOption->id }}">
                                                <button
                                                    type="submit"
                                                    role="menuitem"
                                                    class="flex min-h-[40px] w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-sm transition-colors {{ $clinicOption->id === $activeTenant->id ? 'bg-dentra-pale font-semibold text-dentra-blueDark' : 'text-dentra-ink hover:bg-dentra-subtle' }}"
                                                >
                                                    <span class="truncate">{{ $clinicOption->name }}</span>
                                                    @if ($clinicOption->id === $activeTenant->id)
                                                        <span class="h-2 w-2 shrink-0 rounded-full bg-dentra-blue" aria-hidden="true"></span>
                                                    @endif
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <span class="inline-flex items-center gap-2 rounded-2xl border border-dentra-border bg-dentra-subtle px-3.5 py-1.5 text-sm font-semibold text-dentra-ink">
                                    <span class="h-2 w-2 rounded-full bg-[#2E9E63]" aria-hidden="true"></span>
                                    <span class="max-w-[260px] truncate">{{ $activeTenant->name }}</span>
                                </span>
                            @endif

                            @if ($activeRole)
                                <span class="rounded-xl bg-dentra-pale px-3 py-1 text-xs font-semibold text-dentra-blueDark">
                                    {{ $activeRole->name }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- User Account Dropdown --}}
                <div
                    x-data="{ accountOpen: false }"
                    x-on:keydown.escape.window="accountOpen = false"
                    x-on:click.outside="accountOpen = false"
                    class="relative"
                >
                    <button
                        type="button"
                        x-on:click="accountOpen = !accountOpen"
                        :aria-expanded="accountOpen.toString()"
                        aria-haspopup="menu"
                        class="flex min-h-[44px] items-center gap-2.5 rounded-2xl border border-dentra-border bg-white px-2.5 py-1.5 text-left transition-colors hover:bg-dentra-subtle"
                    >
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#DCEEFF] text-sm font-bold text-dentra-blueDark">
                            {{ $userInitial }}
                        </span>
                        <span class="hidden max-w-[160px] truncate text-sm font-semibold text-dentra-ink sm:block">
                            {{ $user->name ?? 'Account' }}
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-dentra-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                        </svg>
                    </button>

                    <div
                        x-show="accountOpen"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-120"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                        x-cloak
                        role="menu"
                        class="absolute right-0 mt-2 w-60 rounded-[22px] border border-dentra-border bg-white p-2 shadow-soft"
                    >
                        <div class="border-b border-dentra-border px-3 py-2.5">
                            <p class="truncate text-sm font-semibold text-dentra-ink">{{ $user->name ?? '' }}</p>
                            <p class="truncate text-xs text-dentra-muted">{{ $user->email ?? '' }}</p>
                            @if ($activeTenant)
                                <p class="mt-1 truncate text-xs font-medium text-dentra-blueDark">
                                    {{ $activeTenant->name }}@if ($activeRole) · {{ $activeRole->name }} @endif
                                </p>
                            @endif
                        </div>

                        <div class="mt-1 space-y-1">
                            <a
                                href="{{ route('profile.edit') }}"
                                role="menuitem"
                                class="flex min-h-[44px] items-center rounded-xl px-3 py-2 text-sm font-medium text-dentra-ink hover:bg-dentra-subtle"
                            >
                                Profile settings
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    role="menuitem"
                                    class="flex min-h-[44px] w-full items-center rounded-xl px-3 py-2 text-left text-sm font-medium text-dentra-dangerHover hover:bg-dentra-dangerSoft"
                                >
                                    Log out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main
                id="main-content"
                style="view-transition-name: dentra-content;"
                class="dentra-page-enter relative z-10 min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8"
            >
                <div class="mx-auto w-full max-w-[1440px]">
                    @if (session('success'))
                        <div
                            role="status"
                            aria-live="polite"
                            class="mb-5 flex items-start gap-3 rounded-[20px] border border-[#C6EED8] bg-dentra-emeraldSoft px-5 py-3.5 text-sm font-medium text-[#1D6D42]"
                        >
                            <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#2E9E63]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                            </svg>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if (session('error'))
                        <div
                            role="alert"
                            class="mb-5 flex items-start gap-3 rounded-[20px] border border-[#F3CFD8] bg-dentra-dangerSoft px-5 py-3.5 text-sm font-medium text-[#A62E44]"
                        >
                            <svg class="mt-0.5 h-5 w-5 shrink-0 text-dentra-danger" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                            </svg>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @isset($header)
                        <div class="mb-6">
                            {{ $header }}
                        </div>
                    @endisset

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    <x-confirm-dialog />

    <script>
        (function () {
            const bar = document.getElementById('dentra-progress');
            let timer = null;

            function startProgress() {
                if (!bar) return;
                clearTimeout(timer);
                bar.style.width = '28%';
                bar.classList.add('is-active');
                timer = setTimeout(function () {
                    bar.style.width = '78%';
                }, 140);
            }

            window.addEventListener('pageshow', function () {
                if (!bar) return;
                clearTimeout(timer);
                bar.classList.remove('is-active');
                bar.style.width = '0%';
            });

            document.addEventListener('click', function (event) {
                const link = event.target.closest('a[href]');
                if (!link) return;
                if (link.target === '_blank' || link.hasAttribute('download')) return;
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;

                const href = link.getAttribute('href') || '';
                if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) return;

                try {
                    const url = new URL(link.href, window.location.href);
                    if (url.origin === window.location.origin && url.href !== window.location.href) {
                        startProgress();
                    }
                } catch (e) {
                    // Ignore malformed URLs safely.
                }
            });

            document.addEventListener('submit', function (event) {
                const form = event.target;
                if (!form) return;

                if (form.dataset && form.dataset.confirmTitle) {
                    if (form.dataset.confirmed === 'true') {
                        delete form.dataset.confirmed;
                        startProgress();
                        return;
                    }
                    event.preventDefault();
                    window.dispatchEvent(new CustomEvent('dentra:confirm', {
                        detail: {
                            form: form,
                            title: form.dataset.confirmTitle,
                            message: form.dataset.confirmMessage || '',
                            warning: form.dataset.confirmWarning || '',
                            confirmLabel: form.dataset.confirmButton || 'Confirm',
                            cancelLabel: form.dataset.cancelButton || 'Cancel',
                            tone: form.dataset.confirmTone || 'danger',
                            showReason: form.dataset.confirmReason === 'true',
                            reasonLabel: form.dataset.confirmReasonLabel || 'Reason (optional)',
                            reasonPlaceholder: form.dataset.confirmReasonPlaceholder || 'Add a short note for the activity log...'
                        }
                    }));
                    return;
                }

                startProgress();
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
