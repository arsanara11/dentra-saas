<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="view-transition" content="same-origin">
    <title>DENTRA - Dental Clinic Operations Software</title>
    <meta name="description" content="Multi-tenant operations software for small and mid-sized dental clinics. Manage patients, conflict-free appointments, check-in queues, and dental records in one workspace.">
    <meta property="og:title" content="DENTRA - Dental Clinic Operations Software">
    <meta property="og:description" content="Run daily dental clinic schedules, check-in queues, and clinical records with role-based staff access and isolated clinic data.">
    <meta property="og:type" content="website">
    <meta name="theme-color" content="#5B9DF9">

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%235B9DF9'/%3E%3Cpath d='M10 8.5c1.4-1 2.9-.9 4-.3.7.4 1.3.4 2 0 1.1-.6 2.6-.7 4 .3 2 1.5 2.6 4 2.1 6.4-.5 2.7-1.9 5.2-2.9 8-.6 1.7-1 4.2-2.4 4.2-1.4 0-1.5-1.9-3-1.9s-1.6 1.9-3 1.9c-1.4 0-1.8-2.5-2.4-4.2-1-2.8-2.4-5.3-2.9-8-.5-2.4.1-4.9 2.1-6.4Z' fill='none' stroke='%23FFFFFF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-dentra-canvas font-sans text-dentra-ink antialiased">
    <div id="dentra-progress" class="dentra-progress-bar" aria-hidden="true"></div>

    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-dentra-blue focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white"
    >
        Skip to main content
    </a>

    {{-- Top Navigation --}}
    <header
        style="view-transition-name: dentra-topbar;"
        class="sticky top-0 z-30 border-b border-[#EEF2F7] bg-white/95 backdrop-blur-sm"
    >
        <div class="mx-auto flex h-[76px] max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center gap-3 rounded-xl">
                <span class="flex h-11 w-11 items-center justify-center rounded-[15px] bg-dentra-pale text-dentra-blue">
                    <x-application-logo class="h-6 w-6" />
                </span>
                <span class="text-sm font-bold tracking-[0.22em] text-[#566176]">DENTRA</span>
            </a>

            <nav aria-label="Page sections" class="hidden items-center gap-1 md:flex">
                <a href="#workflow" class="inline-flex min-h-[44px] items-center rounded-[14px] px-4 text-sm font-medium text-dentra-secondary transition-colors hover:bg-dentra-pale/60 hover:text-dentra-blueDark">
                    Daily Workflow
                </a>
                <a href="#safeguards" class="inline-flex min-h-[44px] items-center rounded-[14px] px-4 text-sm font-medium text-dentra-secondary transition-colors hover:bg-dentra-pale/60 hover:text-dentra-blueDark">
                    Safeguards
                </a>
                <a href="#roles" class="inline-flex min-h-[44px] items-center rounded-[14px] px-4 text-sm font-medium text-dentra-secondary transition-colors hover:bg-dentra-pale/60 hover:text-dentra-blueDark">
                    Clinic Roles
                </a>
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    <a href="{{ route('dashboard') }}" class="dentra-btn-primary">
                        Open Dashboard
                    </a>
                @else
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="dentra-btn-secondary">
                            Register
                        </a>
                    @endif
                    <a href="{{ route('login') }}" class="dentra-btn-primary">
                        Sign in
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" style="view-transition-name: dentra-content;" class="dentra-page-enter">
        {{-- Hero Section (Airy DENTRA sky-blue rounded card hero) --}}
        <section class="py-10 sm:py-14 lg:py-16">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="relative overflow-hidden rounded-[32px] border border-white bg-gradient-to-br from-white via-[#F7FBFF] to-[#EAF4FF] p-7 shadow-soft sm:p-12 lg:p-14">
                    <div class="pointer-events-none absolute -right-24 -top-24 h-[380px] w-[380px] rounded-full bg-[#DCEEFF]/60" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-24 right-24 h-[240px] w-[240px] rounded-full bg-white/70" aria-hidden="true"></div>

                    <div class="relative z-10 grid grid-cols-1 items-center gap-10 lg:grid-cols-12">
                        <div class="lg:col-span-7">
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-dentra-blue">
                                Dental Clinic Operations
                            </p>
                            <h1 class="mt-3 text-3xl font-bold tracking-[-0.035em] text-dentra-ink sm:text-5xl sm:leading-[1.12]">
                                Daily operations for <span class="text-dentra-blue">small and mid-sized</span> dental clinics
                            </h1>
                            <p class="mt-5 max-w-2xl text-base leading-7 text-dentra-secondary">
                                DENTRA connects patient registration, overlap-checked appointments, branch queue tickets, FDI-coded clinical dental records, and invoicing in one calm workspace with strict tenant data isolation.
                            </p>

                            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                                @auth
                                    <a href="{{ route('dashboard') }}" class="dentra-btn-primary px-6">
                                        Open Clinic Dashboard
                                    </a>
                                @else
                                    @if (Route::has('register'))
                                        <a href="{{ route('register') }}" class="dentra-btn-primary px-6">
                                            Create Clinic Workspace
                                        </a>
                                    @endif
                                    <a href="{{ route('login') }}" class="dentra-btn-secondary px-6">
                                        Sign in to Clinic
                                    </a>
                                @endauth
                            </div>
                        </div>

                        {{-- Signature Frosted Tooth Motif + Live Status Tiles --}}
                        <div class="lg:col-span-5">
                            <div class="rounded-[26px] border border-white bg-white/90 p-5 shadow-card backdrop-blur-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-semibold text-dentra-muted">Today's Clinic Flow</p>
                                        <p class="mt-0.5 text-lg font-bold text-dentra-ink">Illustrative Desk</p>
                                    </div>
                                    <span class="flex h-12 w-12 items-center justify-center rounded-[16px] bg-dentra-pale text-dentra-blue">
                                        <x-application-logo class="h-7 w-7" />
                                    </span>
                                </div>

                                <div class="mt-4 grid grid-cols-2 gap-3">
                                    <div class="rounded-[18px] bg-[#63A0F7] p-4 text-white">
                                        <p class="text-xs font-medium text-white/90">Overlap Guard</p>
                                        <p class="mt-2 text-lg font-bold">Locked</p>
                                        <p class="mt-1 text-[11px] text-white/85">Doctor & patient</p>
                                    </div>
                                    <div class="rounded-[18px] bg-[#D985AA] p-4 text-white">
                                        <p class="text-xs font-medium text-white/90">Queue Order</p>
                                        <p class="mt-2 text-lg font-bold">A-001</p>
                                        <p class="mt-1 text-[11px] text-white/85">Priority FCFS</p>
                                    </div>
                                </div>

                                <div class="mt-4 space-y-2.5">
                                    <div class="flex items-center justify-between gap-2 rounded-[16px] border border-dentra-border bg-dentra-subtle px-3.5 py-2.5">
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-dentra-pale text-xs font-bold text-dentra-blueDark">R</span>
                                            <div>
                                                <p class="text-xs font-semibold text-dentra-ink">Rina Kusuma</p>
                                                <p class="text-[11px] text-dentra-muted tabular-nums">A-001 · PAT-000014</p>
                                            </div>
                                        </div>
                                        <x-status-badge status="serving" />
                                    </div>
                                    <div class="flex items-center justify-between gap-2 rounded-[16px] border border-dentra-border bg-dentra-subtle px-3.5 py-2.5">
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-dentra-pale text-xs font-bold text-dentra-blueDark">B</span>
                                            <div>
                                                <p class="text-xs font-semibold text-dentra-ink">Budi Santoso</p>
                                                <p class="text-[11px] text-dentra-muted tabular-nums">A-002 · PAT-000021</p>
                                            </div>
                                        </div>
                                        <x-status-badge status="called" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Daily Clinic Workflow --}}
        <section id="workflow" class="py-12 sm:py-16">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-dentra-blue">Daily Workflow</p>
                    <h2 class="mt-2 text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl">
                        One connected desk from check-in to paid invoice
                    </h2>
                    <p class="mt-2.5 text-base leading-7 text-dentra-secondary">
                        Every step passes clean clinic data forward so front desk staff, dentists, and finance never re-type the same visit.
                    </p>
                </div>

                <ol class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5">
                    <li class="dentra-card p-5 transition-transform duration-150 hover:-translate-y-0.5">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-[14px] bg-dentra-pale text-sm font-bold text-dentra-blueDark tabular-nums">1</span>
                        <h3 class="mt-4 text-base font-semibold text-dentra-ink">Register patients</h3>
                        <p class="mt-1.5 text-sm leading-6 text-dentra-secondary">
                            Auto-assign numbers such as PAT-000006, store allergies, and manage active eligibility.
                        </p>
                    </li>
                    <li class="dentra-card p-5 transition-transform duration-150 hover:-translate-y-0.5">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-[14px] bg-dentra-pale text-sm font-bold text-dentra-blueDark tabular-nums">2</span>
                        <h3 class="mt-4 text-base font-semibold text-dentra-ink">Book & check in</h3>
                        <p class="mt-1.5 text-sm leading-6 text-dentra-secondary">
                            Schedule by doctor and service duration with overlap protection, then issue A-001 tickets on arrival.
                        </p>
                    </li>
                    <li class="dentra-card p-5 transition-transform duration-150 hover:-translate-y-0.5">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-[14px] bg-dentra-tealSoft text-sm font-bold text-[#1D7F74] tabular-nums">3</span>
                        <h3 class="mt-4 text-base font-semibold text-dentra-ink">Call & start chair</h3>
                        <p class="mt-1.5 text-sm leading-6 text-dentra-secondary">
                            Call Next respects emergency and priority order and auto-opens the patient's in-progress dental record.
                        </p>
                    </li>
                    <li class="dentra-card p-5 transition-transform duration-150 hover:-translate-y-0.5">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-[14px] bg-dentra-amberSoft text-sm font-bold text-[#B87414] tabular-nums">4</span>
                        <h3 class="mt-4 text-base font-semibold text-dentra-ink">Chart & complete</h3>
                        <p class="mt-1.5 text-sm leading-6 text-dentra-secondary">
                            Document diagnoses, FDI tooth procedures (11-85), and prescriptions with immutable amendment logs.
                        </p>
                    </li>
                    <li class="dentra-card p-5 transition-transform duration-150 hover:-translate-y-0.5">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-[14px] bg-dentra-emeraldSoft text-sm font-bold text-[#24824E] tabular-nums">5</span>
                        <h3 class="mt-4 text-base font-semibold text-dentra-ink">Invoice & collect</h3>
                        <p class="mt-1.5 text-sm leading-6 text-dentra-secondary">
                            Generate itemized invoices from treatment lines and record cash, QRIS, transfer, or card payments.
                        </p>
                    </li>
                </ol>
            </div>
        </section>

        {{-- Operational Safeguards --}}
        <section id="safeguards" class="py-12 sm:py-16">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-[32px] bg-dentra-navy p-7 text-white shadow-soft sm:p-12">
                    <div class="max-w-2xl">
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#8DC0FF]">Operational Safeguards</p>
                        <h2 class="mt-2 text-2xl font-bold tracking-[-0.03em] text-white sm:text-3xl">
                            Built-in rules that prevent desk errors
                        </h2>
                        <p class="mt-2.5 text-base leading-7 text-slate-300">
                            DENTRA enforces clinic constraints inside server transactions rather than relying on manual checks.
                        </p>
                    </div>

                    <div class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="rounded-[22px] border border-white/10 bg-white/5 p-6">
                            <h3 class="text-base font-semibold text-white">Row-locked conflict prevention</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-300">
                                Overlapping bookings for the same doctor or the same patient are blocked atomically, even when two receptionists save together.
                            </p>
                        </div>
                        <div class="rounded-[22px] border border-white/10 bg-white/5 p-6">
                            <h3 class="text-base font-semibold text-white">Collision-safe queue numbering</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-300">
                                Ticket numbers increment per branch per clinic day without reuse, and each patient holds at most one active ticket per branch per day.
                            </p>
                        </div>
                        <div class="rounded-[22px] border border-white/10 bg-white/5 p-6">
                            <h3 class="text-base font-semibold text-white">Append-only queue activity trail</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-300">
                                Every call, recall, start, skip, no-show, cancel, and completion records the actor, clinic-timezone timestamp, status change, and reason.
                            </p>
                        </div>
                        <div class="rounded-[22px] border border-white/10 bg-white/5 p-6">
                            <h3 class="text-base font-semibold text-white">Protected clinical history</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-300">
                                Dental records cannot be deleted, services used in bookings deactivate instead of deleting, and checked-in appointments stay locked until closed.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Role-Based Access & Close --}}
        <section id="roles" class="py-12 pb-20 sm:py-16 sm:pb-24">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-dentra-blue">Role-Based Access</p>
                    <h2 class="mt-2 text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl">
                        Clear access boundaries for every clinic role
                    </h2>
                    <p class="mt-2.5 text-base leading-7 text-dentra-secondary">
                        Clinic data stays isolated per tenant, and each staff member sees only the modules assigned to their role.
                    </p>
                </div>

                <div class="dentra-card mt-8 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[580px] text-left text-sm">
                            <thead>
                                <tr class="border-b border-dentra-border bg-dentra-subtle text-xs font-semibold uppercase tracking-wider text-dentra-muted">
                                    <th scope="col" class="px-6 py-4">Role</th>
                                    <th scope="col" class="px-6 py-4">Workspace Access</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-dentra-border">
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-dentra-ink">Owner & Clinic Admin</td>
                                    <td class="px-6 py-4 text-dentra-secondary">Manage branches, staff roles, doctors, service catalog, patients, appointments, queues, dental records, and billing.</td>
                                </tr>
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-dentra-ink">Receptionist</td>
                                    <td class="px-6 py-4 text-dentra-secondary">Register patients, schedule and check in appointments, add walk-ins, call the queue, and collect invoice payments.</td>
                                </tr>
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-dentra-ink">Dentist</td>
                                    <td class="px-6 py-4 text-dentra-secondary">Advance assigned queue tickets, chart FDI treatments and diagnoses, and finalize clinical visits.</td>
                                </tr>
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-dentra-ink">Finance & Assistant</td>
                                    <td class="px-6 py-4 text-dentra-secondary">Finance manages invoices and payments; Assistants get read-only clinical and queue visibility for chairside prep.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="dentra-hero-card mt-10 p-7 sm:p-10">
                    <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-[#EAF4FF]/80" aria-hidden="true"></div>
                    <div class="relative z-10 flex flex-col items-start justify-between gap-5 sm:flex-row sm:items-center">
                        <div>
                            <h2 class="text-xl font-bold tracking-[-0.02em] text-dentra-ink">Ready for today's clinic shift?</h2>
                            <p class="mt-1 text-sm text-dentra-secondary">Sign in with your clinic staff account to open your assigned workspace.</p>
                        </div>
                        @auth
                            <a href="{{ route('dashboard') }}" class="dentra-btn-primary w-full px-6 sm:w-auto">
                                Open Clinic Dashboard
                            </a>
                        @else
                            <div class="flex w-full flex-col gap-2.5 sm:w-auto sm:flex-row">
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="dentra-btn-secondary w-full px-6 sm:w-auto">
                                        Register
                                    </a>
                                @endif
                                <a href="{{ route('login') }}" class="dentra-btn-primary w-full px-6 sm:w-auto">
                                    Sign in to Clinic
                                </a>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-[#EEF2F7] bg-white py-8">
        <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-4 px-4 text-sm text-dentra-secondary sm:flex-row sm:items-center sm:px-6 lg:px-8">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-[11px] bg-dentra-pale text-dentra-blue">
                    <x-application-logo class="h-4 w-4" />
                </span>
                <span class="font-bold tracking-[0.16em] text-[#566176]">DENTRA</span>
                <span class="text-dentra-muted">·</span>
                <span>Dental Clinic Operations Software</span>
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <a href="#workflow" class="hover:text-dentra-blueDark">Workflow</a>
                <a href="#safeguards" class="hover:text-dentra-blueDark">Safeguards</a>
                <a href="#roles" class="hover:text-dentra-blueDark">Roles</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="font-semibold text-dentra-blueDark hover:underline">Dashboard</a>
                @else
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="hover:text-dentra-blueDark">Register</a>
                    @endif
                    <a href="{{ route('login') }}" class="font-semibold text-dentra-blueDark hover:underline">Sign in</a>
                @endauth
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const bar = document.getElementById('dentra-progress');
            if (!bar) return;
            document.addEventListener('click', function (e) {
                const link = e.target.closest('a[href]');
                if (!link || link.target === '_blank') return;
                const href = link.getAttribute('href') || '';
                if (!href || href.startsWith('#')) return;
                if (link.origin === window.location.origin && link.href !== window.location.href) {
                    bar.style.width = '50%';
                    bar.classList.add('is-active');
                }
            });
        })();
    </script>
</body>
</html>
