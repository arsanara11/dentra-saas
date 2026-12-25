@props(['title' => 'Sign in'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="view-transition" content="same-origin">
    <meta name="description" content="Sign in to DENTRA dental clinic operations software.">
    <title>{{ $title }} - DENTRA</title>

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%235B9DF9'/%3E%3Cpath d='M10 8.5c1.4-1 2.9-.9 4-.3.7.4 1.3.4 2 0 1.1-.6 2.6-.7 4 .3 2 1.5 2.6 4 2.1 6.4-.5 2.7-1.9 5.2-2.9 8-.6 1.7-1 4.2-2.4 4.2-1.4 0-1.5-1.9-3-1.9s-1.6 1.9-3 1.9c-1.4 0-1.8-2.5-2.4-4.2-1-2.8-2.4-5.3-2.9-8-.5-2.4.1-4.9 2.1-6.4Z' fill='none' stroke='%23FFFFFF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen overflow-x-hidden bg-dentra-canvas font-sans text-dentra-ink antialiased">
    <div id="dentra-progress" class="dentra-progress-bar" aria-hidden="true"></div>

    {{-- Signature soft sky-blue ambient background circles --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -right-24 -top-24 h-[420px] w-[420px] rounded-full bg-[#E6F2FF]/80"></div>
        <div class="absolute -bottom-32 -left-24 h-[380px] w-[380px] rounded-full bg-[#EDF5FF]/90"></div>
    </div>

    <a
        href="#auth-main"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-dentra-blue focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white"
    >
        Skip to main content
    </a>

    <main
        id="auth-main"
        style="view-transition-name: dentra-content;"
        class="dentra-page-enter relative z-10 flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6"
    >
        <div class="mb-7">
            <a
                href="{{ url('/') }}"
                aria-label="DENTRA home"
                class="inline-flex flex-col items-center gap-2.5 rounded-2xl px-3 py-1 transition-transform duration-150 hover:scale-[1.02]"
            >
                <span class="flex h-14 w-14 items-center justify-center rounded-[18px] bg-dentra-pale text-dentra-blue shadow-card">
                    <x-application-logo class="h-8 w-8" />
                </span>
                <span class="text-xs font-bold tracking-[0.26em] text-[#566176]">DENTRA</span>
            </a>
        </div>

        <div class="relative w-full max-w-md overflow-hidden rounded-[28px] border border-white bg-white p-7 shadow-soft sm:p-9">
            <div class="pointer-events-none absolute -right-12 -top-12 h-36 w-36 rounded-full bg-[#F2F8FF]" aria-hidden="true"></div>
            <div class="relative z-10">
                {{ $slot }}
            </div>
        </div>

        <p class="mt-6 text-center text-xs font-medium text-dentra-muted">
            DENTRA · Dental Clinic Operations Workspace
        </p>
    </main>

    <script>
        (function () {
            const bar = document.getElementById('dentra-progress');
            if (!bar) return;
            document.addEventListener('submit', function () {
                bar.style.width = '55%';
                bar.classList.add('is-active');
            });
            document.addEventListener('click', function (e) {
                const link = e.target.closest('a[href]');
                if (!link || link.target === '_blank') return;
                if (link.origin === window.location.origin && link.href !== window.location.href) {
                    bar.style.width = '45%';
                    bar.classList.add('is-active');
                }
            });
        })();
    </script>
</body>
</html>
