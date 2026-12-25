@props([
    'status' => 'default',
    'label' => null,
])

@php
    $key = strtolower((string) $status);

    $styles = [
        'waiting'     => 'bg-[#FFF4E4] text-[#B87414]',
        'pending'     => 'bg-[#FFF4E4] text-[#B87414]',
        'called'      => 'bg-[#EAF4FF] text-[#2F72D2]',
        'scheduled'   => 'bg-[#EAF4FF] text-[#2F72D2]',
        'serving'     => 'bg-[#E6F7F5] text-[#1D7F74]',
        'in_progress' => 'bg-[#E6F7F5] text-[#1D7F74]',
        'checked_in'  => 'bg-[#E6F7F5] text-[#1D7F74]',
        'completed'   => 'bg-[#E9F9F0] text-[#24824E]',
        'confirmed'   => 'bg-[#F3EBFF] text-[#6E56CF]',
        'active'      => 'bg-[#E9F9F0] text-[#24824E]',
        'skipped'     => 'bg-[#FFF1E6] text-[#C45E1A]',
        'priority'    => 'bg-[#FFF4E4] text-[#B87414]',
        'emergency'   => 'bg-[#FCEBF0] text-[#C23B53]',
        'cancelled'   => 'bg-[#FCEBF0] text-[#C23B53]',
        'no_show'     => 'bg-[#F1F4F8] text-[#5C6B7F]',
        'inactive'    => 'bg-[#F1F4F8] text-[#5C6B7F]',
        'normal'      => 'bg-[#F1F4F8] text-[#5C6B7F]',
        'unpaid'      => 'bg-[#FFF4E4] text-[#B87414]',
        'partial'     => 'bg-[#EAF4FF] text-[#2F72D2]',
        'paid'        => 'bg-[#E9F9F0] text-[#24824E]',
        'void'        => 'bg-[#F1F4F8] text-[#5C6B7F]',
    ];

    $labels = [
        'waiting'     => 'Waiting',
        'pending'     => 'Pending',
        'called'      => 'Called',
        'scheduled'   => 'Scheduled',
        'serving'     => 'In Service',
        'in_progress' => 'In Progress',
        'checked_in'  => 'Checked In',
        'completed'   => 'Completed',
        'confirmed'   => 'Confirmed',
        'active'      => 'Active',
        'skipped'     => 'Skipped',
        'priority'    => 'Priority',
        'emergency'   => 'Emergency',
        'cancelled'   => 'Cancelled',
        'no_show'     => 'No Show',
        'inactive'    => 'Inactive',
        'normal'      => 'Normal',
        'unpaid'      => 'Unpaid',
        'partial'     => 'Partial',
        'paid'        => 'Paid',
        'void'        => 'Void',
    ];

    $badgeClass = $styles[$key] ?? 'bg-[#F1F4F8] text-[#5C6B7F]';
    $displayLabel = $label ?? ($labels[$key] ?? ucfirst(str_replace('_', ' ', $key)));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold leading-4 {$badgeClass}"]) }}>
    <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-85" aria-hidden="true"></span>
    <span>{{ $displayLabel }}</span>
</span>
