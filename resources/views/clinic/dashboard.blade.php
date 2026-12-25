<x-app-layout title="Dashboard">
    @php
        $user = auth()->user();
        $displayName = trim($user->name ?? 'Team');
        $currentMonthStr = $today->format('Y-m');
        $isViewingCurrentMonth = ($calendar['month'] ?? $currentMonthStr) === $currentMonthStr;
    @endphp

    <div class="mx-auto w-full max-w-[1520px] space-y-6">
        {{-- Greeting + Today Date Pill --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <p class="mb-1 text-[13px] font-medium text-[#7E8DA3]">
                    {{ $tenant->name }}
                </p>
                <h1 class="text-[28px] font-semibold tracking-[-0.04em] text-[#273047] sm:text-[34px]">
                    {{ $greeting }},
                    <span class="text-[#4E91EF]">{{ $displayName }}</span>
                </h1>
            </div>

            <div class="rounded-[16px] border border-[#E9EEF4] bg-white px-4 py-2.5 shadow-[0_4px_18px_rgba(65,85,110,0.04)]">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#7E8DA3]">Today</p>
                <p class="mt-0.5 text-sm font-semibold text-[#273047] tabular-nums">{{ $today->format('d F Y') }}</p>
            </div>
        </div>

        @if (! $canViewQueue && ! $canViewAppointments)
            <section class="dentra-hero-card p-7 sm:p-9">
                <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-[#EAF4FF]/80" aria-hidden="true"></div>
                <div class="relative z-10">
                    <h2 class="text-lg font-semibold text-dentra-ink">Your Clinic Workspace</h2>
                    <p class="mt-1.5 max-w-xl text-sm leading-6 text-dentra-secondary">
                        Live queue and schedule panels are hidden because your role does not include queue or appointment access. Open your assigned modules below.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-2.5">
                        @canDent('patients.view')
                            <a href="{{ route('clinic.patients.index') }}" class="dentra-btn-secondary">Patients</a>
                        @endcanDent
                        @canDent('doctors.view')
                            <a href="{{ route('clinic.doctors.index') }}" class="dentra-btn-secondary">Doctors</a>
                        @endcanDent
                        @canDent('services.view')
                            <a href="{{ route('clinic.services.index') }}" class="dentra-btn-secondary">Services</a>
                        @endcanDent
                        @canDent('dental_records.view')
                            <a href="{{ route('clinic.dental-records.index') }}" class="dentra-btn-secondary">Dental Records</a>
                        @endcanDent
                    </div>
                </div>
            </section>
        @else
            {{-- Exact Original Dashboard Proportions (no horizontal overflow) --}}
            <div class="grid grid-cols-1 gap-5 {{ ($canViewQueue && $canViewAppointments) ? 'xl:grid-cols-[minmax(0,1.72fr)_minmax(290px,0.72fr)]' : '' }}">
                {{-- LEFT COLUMN --}}
                @if ($canViewQueue)
                    <div class="min-w-0 space-y-5">
                        {{-- TODAY'S PATIENT VISITS HERO (Original 3D Tooth Illustration + Blue/Pink Tiles) --}}
                        <section
                            aria-labelledby="visits-heading"
                            class="relative min-h-[268px] overflow-hidden rounded-[28px] border border-[#E6EDF4] bg-gradient-to-br from-[#F4FAFF] via-[#EEF7FF] to-[#F8FBFD] p-6 shadow-[0_8px_30px_rgba(66,95,125,0.05)] sm:p-7"
                        >
                            {{-- Decorative Glows --}}
                            <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-[#DDEEFF]/70 blur-2xl" aria-hidden="true"></div>
                            <div class="pointer-events-none absolute -bottom-24 left-1/3 h-52 w-52 rounded-full bg-[#E8F5FF] blur-3xl" aria-hidden="true"></div>

                            <div class="relative z-10 flex h-full flex-col justify-between gap-6">
                                <div>
                                    <h2 id="visits-heading" class="text-[15px] font-semibold text-[#344057]">
                                        Today's Patient Visits
                                    </h2>

                                    <div class="mt-2 flex items-baseline gap-2">
                                        <span class="text-[54px] font-semibold leading-none tracking-[-0.05em] text-[#273047] tabular-nums">
                                            {{ number_format($todayVisits) }}
                                        </span>
                                        <span class="text-sm font-medium text-[#64748B]">
                                            {{ \Illuminate\Support\Str::plural('patient', $todayVisits) }}
                                        </span>
                                    </div>
                                </div>

                                <div class="grid max-w-[390px] grid-cols-2 gap-3.5">
                                    <div class="rounded-[20px] bg-gradient-to-br from-[#6CA7F9] to-[#5694F2] p-4 text-white shadow-[0_10px_22px_rgba(91,157,249,0.28)]">
                                        <p class="text-xs font-medium text-white/95">New Patients</p>
                                        <div class="mt-3 flex items-end justify-between gap-2">
                                            <span class="text-2xl font-bold tabular-nums">{{ number_format($newPatients) }}</span>
                                            <span class="rounded-full bg-white/25 px-2.5 py-0.5 text-[11px] font-semibold text-white">Today</span>
                                        </div>
                                    </div>

                                    <div class="rounded-[20px] bg-gradient-to-br from-[#DE8CB0] to-[#CE749D] p-4 text-white shadow-[0_10px_22px_rgba(217,133,170,0.28)]">
                                        <p class="text-xs font-medium text-white/95">Returning Patients</p>
                                        <div class="mt-3 flex items-end justify-between gap-2">
                                            <span class="text-2xl font-bold tabular-nums">{{ number_format($returningPatients) }}</span>
                                            <span class="rounded-full bg-white/25 px-2.5 py-0.5 text-[11px] font-semibold text-white">Existing</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Original 3D Shaded Tooth + Decorative Rays on Right --}}
                            <div class="pointer-events-none absolute right-8 top-1/2 hidden -translate-y-1/2 md:block" aria-hidden="true">
                                <div class="relative flex h-[210px] w-[210px] items-center justify-center rounded-full bg-white/75 shadow-[0_20px_50px_rgba(91,157,249,0.09)] backdrop-blur-sm">
                                    <svg
                                        viewBox="0 0 200 200"
                                        class="h-[146px] w-[146px] drop-shadow-[0_15px_15px_rgba(75,95,120,0.16)]"
                                    >
                                        <defs>
                                            <linearGradient id="dentraToothGrad" x1="0" y1="0" x2="1" y2="1">
                                                <stop offset="0%" stop-color="#FFFFFF" />
                                                <stop offset="100%" stop-color="#DCE7EF" />
                                            </linearGradient>
                                        </defs>
                                        <path
                                            d="M100 21 C79 7 56 14 48 34 C40 54 47 70 51 88 C55 107 52 135 62 157 C68 171 79 166 85 149 L95 119 C98 110 102 110 105 119 L115 149 C121 166 132 171 138 157 C148 135 145 107 149 88 C153 70 160 54 152 34 C144 14 121 7 100 21Z"
                                            fill="url(#dentraToothGrad)"
                                            stroke="#C7D6E1"
                                            stroke-width="3"
                                        />
                                        <path
                                            d="M70 44 C78 33 89 32 100 40 C111 32 122 33 130 44"
                                            fill="none"
                                            stroke="#EEF5F9"
                                            stroke-width="8"
                                            stroke-linecap="round"
                                        />
                                    </svg>

                                    <div class="absolute -left-7 top-8 h-16 w-[2px] rotate-[35deg] rounded-full bg-[#AFC2D2]"></div>
                                    <div class="absolute -right-6 top-7 h-14 w-[2px] -rotate-[32deg] rounded-full bg-[#AFC2D2]"></div>
                                    <div class="absolute -bottom-1 left-7 h-14 w-[2px] rotate-[65deg] rounded-full bg-[#B8C9D6]"></div>
                                    <div class="absolute -bottom-1 right-7 h-14 w-[2px] -rotate-[65deg] rounded-full bg-[#B8C9D6]"></div>
                                </div>
                            </div>
                        </section>

                        {{-- TODAY'S QUEUE + LIVE QUEUE (Original Soft Cool-Blue Outer Shell) --}}
                        <section class="rounded-[28px] border border-[#D9E3EC] bg-[#EEF4F8] p-5 shadow-[0_10px_30px_rgba(66,95,125,0.06)] sm:p-6">
                            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(270px,0.88fr)]">
                                {{-- Today's Queue --}}
                                <div class="min-w-0">
                                    <div class="mb-4 flex items-center justify-between gap-2">
                                        <h2 class="text-[17px] font-semibold text-[#273047]">Today's Queue</h2>
                                        <a
                                            href="{{ route('clinic.queues.index') }}"
                                            class="inline-flex min-h-[36px] items-center rounded-xl border border-[#DCE5EF] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#59657A] transition-colors hover:border-dentra-blue hover:text-dentra-blueDark"
                                        >
                                            View queue
                                        </a>
                                    </div>

                                    <div class="rounded-[22px] border border-[#D6E2EC] bg-[#F7FAFC] p-3">
                                        @if ($queueToday->isNotEmpty())
                                            <ul class="space-y-2.5">
                                                @foreach ($queueToday as $ticket)
                                                    @php
                                                        $patientName = trim(($ticket->patient->first_name ?? '') . ' ' . ($ticket->patient->last_name ?? ''));
                                                        $initial = mb_strtoupper(mb_substr($patientName ?: 'P', 0, 1));
                                                    @endphp
                                                    <li class="flex flex-wrap items-center justify-between gap-2.5 rounded-[16px] border border-[#E8EFF6] bg-white p-3 shadow-[0_2px_10px_rgba(52,75,98,0.03)]">
                                                        <div class="flex min-w-0 items-center gap-3">
                                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-dentra-pale text-xs font-bold text-dentra-blueDark">
                                                                {{ $initial }}
                                                            </span>
                                                            <div class="min-w-0">
                                                                <p class="truncate text-sm font-semibold text-[#273047]">
                                                                    {{ $patientName ?: 'Unknown patient' }}
                                                                </p>
                                                                <p class="truncate text-xs text-[#7E8DA3] tabular-nums">
                                                                    {{ $ticket->ticket_number }} · {{ $ticket->patient->patient_number ?? 'Walk-in' }}
                                                                </p>
                                                            </div>
                                                        </div>

                                                        <div class="flex items-center gap-2">
                                                            <x-status-badge :status="$ticket->status" />
                                                            <a
                                                                href="{{ route('clinic.queues.show', $ticket) }}"
                                                                aria-label="View ticket {{ $ticket->ticket_number }}"
                                                                class="inline-flex min-h-[34px] items-center justify-center rounded-xl bg-[#273047] px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-[#1B2335]"
                                                            >
                                                                View
                                                            </a>
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <div class="rounded-[16px] bg-white px-4 py-8 text-center">
                                                <p class="text-sm font-semibold text-[#273047]">No patients in the queue today</p>
                                                <p class="mt-1 text-xs text-[#64748B]">Check in an appointment or register a walk-in patient.</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Live Queue --}}
                                <div class="min-w-0">
                                    <div class="mb-4 flex items-center justify-between gap-2">
                                        <h2 class="text-[17px] font-semibold text-[#273047]">Live Queue</h2>
                                        @if ($nowServing)
                                            <x-status-badge status="serving" />
                                        @endif
                                    </div>

                                    <div class="rounded-[22px] border border-[#D6E2EC] bg-[#F7FAFC] p-4">
                                        @if ($nowServing)
                                            @php
                                                $servingName = trim(($nowServing->patient->first_name ?? '') . ' ' . ($nowServing->patient->last_name ?? ''));
                                            @endphp
                                            <div class="flex items-center justify-between gap-3">
                                                <div class="flex min-w-0 items-center gap-3">
                                                    <span class="inline-flex h-10 min-w-[54px] shrink-0 items-center justify-center rounded-full bg-dentra-tealSoft px-2.5 text-xs font-bold text-[#1D7F74] tabular-nums">
                                                        {{ $nowServing->ticket_number }}
                                                    </span>
                                                    <div class="min-w-0">
                                                        <p class="truncate text-sm font-semibold text-[#273047]">{{ $servingName ?: 'Unknown patient' }}</p>
                                                        <p class="text-xs text-[#7E8DA3]">Currently in service</p>
                                                    </div>
                                                </div>
                                                <a href="{{ route('clinic.queues.show', $nowServing) }}" class="dentra-btn-soft">Open</a>
                                            </div>
                                        @else
                                            <div class="flex items-center gap-3">
                                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#DCEEFF] text-sm font-bold text-[#4387E8]">—</span>
                                                <div>
                                                    <p class="text-sm font-semibold text-[#273047]">Active Queue</p>
                                                    <p class="text-xs text-[#7E8DA3]">Live status</p>
                                                </div>
                                            </div>
                                        @endif

                                        <div class="mt-4 grid grid-cols-3 gap-2.5">
                                            <a href="{{ route('clinic.queues.index', ['date' => $today->toDateString(), 'status' => 'waiting']) }}"
                                               class="rounded-[16px] border border-[#E8EFF6] bg-white p-3 text-center transition-transform duration-150 hover:-translate-y-0.5">
                                                <span class="mx-auto flex h-8 w-8 items-center justify-center rounded-xl bg-[#FFF4E4] text-[#B87414]">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                        <circle cx="12" cy="12" r="9" />
                                                        <path stroke-linecap="round" d="M12 7v5l3 2" />
                                                    </svg>
                                                </span>
                                                <p class="mt-2 text-lg font-bold text-[#273047] tabular-nums">{{ $queueSummary['waiting'] ?? 0 }}</p>
                                                <p class="text-[11px] font-medium text-[#7E8DA3]">Waiting</p>
                                            </a>

                                            <a href="{{ route('clinic.queues.index', ['date' => $today->toDateString(), 'status' => 'called']) }}"
                                               class="rounded-[16px] border border-[#E8EFF6] bg-white p-3 text-center transition-transform duration-150 hover:-translate-y-0.5">
                                                <span class="mx-auto flex h-8 w-8 items-center justify-center rounded-xl bg-[#EAF4FF] text-[#4387E8]">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5 6 9H3v6h3l5 4V5Zm4.5 3.5a5 5 0 0 1 0 7" />
                                                    </svg>
                                                </span>
                                                <p class="mt-2 text-lg font-bold text-[#273047] tabular-nums">{{ $queueSummary['called'] ?? 0 }}</p>
                                                <p class="text-[11px] font-medium text-[#7E8DA3]">Called</p>
                                            </a>

                                            <a href="{{ route('clinic.queues.index', ['date' => $today->toDateString(), 'status' => 'serving']) }}"
                                               class="rounded-[16px] border border-[#E8EFF6] bg-white p-3 text-center transition-transform duration-150 hover:-translate-y-0.5">
                                                <span class="mx-auto flex h-8 w-8 items-center justify-center rounded-xl bg-[#E6F7F5] text-[#1D7F74]">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                                                    </svg>
                                                </span>
                                                <p class="mt-2 text-lg font-bold text-[#273047] tabular-nums">{{ $queueSummary['serving'] ?? 0 }}</p>
                                                <p class="text-[11px] font-medium text-[#7E8DA3]">In Service</p>
                                            </a>
                                        </div>

                                        <div class="mt-2.5 grid grid-cols-2 gap-2.5">
                                            <a href="{{ route('clinic.queues.index', ['date' => $today->toDateString(), 'status' => 'skipped']) }}"
                                               class="flex items-center justify-between rounded-[14px] border border-[#E8EFF6] bg-white px-3.5 py-2 text-xs font-semibold text-[#C45E1A] hover:bg-[#FFF9F4]">
                                                <span>Skipped</span>
                                                <span class="text-sm font-bold text-[#273047] tabular-nums">{{ $queueSummary['skipped'] ?? 0 }}</span>
                                            </a>
                                            <a href="{{ route('clinic.queues.index', ['date' => $today->toDateString(), 'status' => 'completed']) }}"
                                               class="flex items-center justify-between rounded-[14px] border border-[#E8EFF6] bg-white px-3.5 py-2 text-xs font-semibold text-[#24824E] hover:bg-[#F3FCF7]">
                                                <span>Completed</span>
                                                <span class="text-sm font-bold text-[#273047] tabular-nums">{{ $queueSummary['completed'] ?? 0 }}</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>
                @endif

                {{-- RIGHT COLUMN: Clinic Schedule + Upcoming + Reminders --}}
                @if ($canViewAppointments)
                    <div class="min-w-0 space-y-5">
                        <section aria-labelledby="calendar-heading" class="rounded-[26px] border border-[#E6EEF6] bg-white p-5 shadow-[0_8px_24px_rgba(52,75,98,0.045)]">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h2 id="calendar-heading" class="text-[15px] font-bold text-[#273047]">Clinic Schedule</h2>
                                    <p class="mt-0.5 text-xs font-medium text-[#7E8DA3]">{{ $calendar['label'] }}</p>
                                </div>

                                <div class="flex items-center gap-1">
                                    @if (! $isViewingCurrentMonth)
                                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-dentra-pale px-2 py-1 text-[11px] font-semibold text-dentra-blueDark hover:bg-[#DCEEFF]">
                                            Today
                                        </a>
                                    @endif
                                    <a href="{{ route('dashboard', ['month' => $calendar['prev']]) }}"
                                       aria-label="Previous month"
                                       class="inline-flex h-8 w-8 items-center justify-center rounded-xl text-[#7E8DA3] transition-colors hover:bg-dentra-subtle hover:text-dentra-blue">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m15 19-7-7 7-7" />
                                        </svg>
                                    </a>
                                    <a href="{{ route('dashboard', ['month' => $calendar['next']]) }}"
                                       aria-label="Next month"
                                       class="inline-flex h-8 w-8 items-center justify-center rounded-xl text-[#7E8DA3] transition-colors hover:bg-dentra-subtle hover:text-dentra-blue">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                                        </svg>
                                    </a>
                                </div>
                            </div>

                            <div class="mt-4 grid grid-cols-7 gap-1 text-center text-[10px] font-semibold uppercase tracking-wider text-[#94A3B8]" aria-hidden="true">
                                @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayName)
                                    <div class="py-1">{{ $dayName }}</div>
                                @endforeach
                            </div>

                            <div class="mt-1 grid grid-cols-7 gap-1 text-center">
                                @for ($empty = 0; $empty < $calendar['firstDay']; $empty++)
                                    <div class="h-8" aria-hidden="true"></div>
                                @endfor

                                @for ($day = 1; $day <= $calendar['daysInMonth']; $day++)
                                    @php
                                        $dayDate = sprintf('%s-%02d', $calendar['month'], $day);
                                        $isTodayCell = $calendar['todayDay'] === $day;
                                        $busyCount = (int) ($calendar['busy'][$day] ?? 0);
                                        $ariaLabel = $dayDate . ($busyCount > 0 ? ', ' . $busyCount . ' ' . \Illuminate\Support\Str::plural('appointment', $busyCount) : ', no appointments');
                                    @endphp
                                    <a
                                        href="{{ route('clinic.appointments.index', ['date' => $dayDate]) }}"
                                        aria-label="{{ $ariaLabel }}"
                                        @if ($isTodayCell) aria-current="date" @endif
                                        class="relative flex h-8 w-full flex-col items-center justify-center rounded-[10px] text-xs font-semibold tabular-nums transition-all {{ $isTodayCell
                                            ? 'bg-dentra-blue text-white shadow-blueGlow'
                                            : ($busyCount > 0
                                                ? 'bg-dentra-pale text-dentra-blueDark hover:bg-[#DCEEFF]'
                                                : 'text-[#344057] hover:bg-dentra-subtle') }}"
                                    >
                                        <span>{{ $day }}</span>
                                        @if ($busyCount > 0)
                                            <span class="mt-0.5 h-1 w-1 rounded-full {{ $isTodayCell ? 'bg-white' : 'bg-dentra-blue' }}" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                @endfor
                            </div>

                            <div class="mt-5 border-t border-[#EEF3F8] pt-4">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-sm font-bold text-[#273047]">Upcoming</h3>
                                    <a href="{{ route('clinic.appointments.index') }}" class="text-xs font-semibold text-dentra-blue hover:text-dentra-blueDark hover:underline">
                                        View All
                                    </a>
                                </div>

                                @if (count($upcoming) > 0)
                                    <ul class="mt-3 space-y-2">
                                        @foreach ($upcoming as $item)
                                            <li>
                                                <a href="{{ $item['url'] }}"
                                                   class="block rounded-[14px] border border-[#EEF3F8] bg-dentra-subtle p-3 transition-colors hover:border-dentra-blue/40 hover:bg-dentra-pale/40">
                                                    <p class="truncate text-xs font-semibold text-[#273047]">{{ $item['title'] }}</p>
                                                    <p class="mt-0.5 truncate text-[11px] text-[#64748B]">{{ $item['meta'] }}</p>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <div class="mt-3 rounded-[14px] bg-[#F5F8FC] px-3.5 py-3.5 text-center text-xs font-medium text-[#7E8DA3]">
                                        No upcoming appointments.
                                    </div>
                                @endif
                            </div>
                        </section>

                        <section aria-labelledby="reminders-heading" class="rounded-[26px] border border-[#E6EEF6] bg-white p-5 shadow-[0_8px_24px_rgba(52,75,98,0.045)]">
                            <div class="flex items-center justify-between gap-2">
                                <h2 id="reminders-heading" class="text-[15px] font-bold text-[#273047]">Today's Reminders</h2>
                                @if ($canViewQueue)
                                    <a
                                        href="{{ route('clinic.queues.index') }}"
                                        class="inline-flex min-h-[32px] items-center rounded-xl border border-[#E6EEF6] bg-dentra-subtle px-3 py-1 text-xs font-semibold text-[#59657A] transition-colors hover:border-dentra-blue hover:text-dentra-blueDark"
                                    >
                                        Open queue
                                    </a>
                                @endif
                            </div>

                            @if (count($reminders) > 0)
                                <ul class="mt-3.5 space-y-2">
                                    @foreach ($reminders as $reminder)
                                        <li>
                                            <a href="{{ $reminder['url'] }}"
                                               class="flex items-center justify-between gap-3 rounded-[14px] border border-[#EEF3F8] bg-dentra-subtle px-3.5 py-2.5 text-xs transition-colors hover:border-dentra-blue/50 hover:bg-dentra-pale/40">
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-[#273047]">{{ $reminder['title'] }}</p>
                                                    <p class="mt-0.5 text-[11px] text-[#7E8DA3]">{{ $reminder['meta'] }}</p>
                                                </div>
                                                <svg class="h-4 w-4 shrink-0 text-dentra-blue" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                                                </svg>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="mt-3.5 rounded-[16px] bg-gradient-to-r from-[#F4FAFF] to-[#EBF5FF] px-4 py-4 text-xs font-medium text-dentra-blueDark">
                                    No pending queue or check-in reminders right now.
                                </div>
                            @endif
                        </section>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
