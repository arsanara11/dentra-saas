<x-app-layout title="Edit Dental Record">
    <div class="mx-auto max-w-4xl space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[30%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-16 -top-20 h-60 w-60 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-8 h-36 w-36 rounded-full bg-[#F2F8FF]"></div>
            </div>
            <div class="relative z-10 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Clinical Management</p>
                    <h1 class="mt-1.5 text-2xl font-bold tracking-[-0.03em] text-dentra-ink sm:text-3xl">Edit Dental Record</h1>
                    <p class="mt-1 text-sm text-dentra-secondary">
                        {{ $dentalRecord->patient?->full_name ?: 'Unknown patient' }}
                        @if ($dentalRecord->examined_at) · <span class="tabular-nums">{{ $dentalRecord->examined_at->format('d M Y, H:i') }}</span> @endif
                    </p>
                </div>
                <a href="{{ route('clinic.dental-records.show', $dentalRecord) }}" class="dentra-btn-secondary w-full sm:w-auto">Back to Record</a>
            </div>
        </section>

        <form method="POST" action="{{ route('clinic.dental-records.update', $dentalRecord) }}">
            @csrf
            @method('PUT')
            @include('clinic.dental-records._form', ['dentalRecord' => $dentalRecord])
        </form>
    </div>
</x-app-layout>
