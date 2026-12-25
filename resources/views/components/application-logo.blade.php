@php
    $classes = $attributes->get('class') ?: 'h-6 w-6';
@endphp
<svg
    {{ $attributes->except('class')->merge(['fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.8', 'viewBox' => '0 0 24 24', 'aria-hidden' => 'true']) }}
    class="{{ $classes }}"
>
    <path
        stroke-linecap="round"
        stroke-linejoin="round"
        d="M7.2 4.4c1.1-.8 2.3-.7 3.2-.2.5.3 1 .3 1.6 0 .9-.5 2.1-.6 3.2.2 1.6 1.2 2.1 3.2 1.7 5.1-.4 2.2-1.5 4.2-2.3 6.4-.5 1.4-.8 3.4-1.9 3.4-1.1 0-1.2-1.5-2.4-1.5s-1.3 1.5-2.4 1.5c-1.1 0-1.4-2-1.9-3.4-.8-2.2-1.9-4.2-2.3-6.4-.4-1.9.1-3.9 1.7-5.1Z"
    />
    <path
        stroke-linecap="round"
        d="M9 7.2c.7-.5 1.5-.6 2.2-.3M15 7.2c-.7-.5-1.5-.6-2.2-.3"
    />
</svg>
