@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900', 'role' => 'status', 'aria-live' => 'polite']) }}>
        {{ $status }}
    </div>
@endif
