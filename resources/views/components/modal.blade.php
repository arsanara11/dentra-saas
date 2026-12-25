@props([
    'name',
    'show' => false,
    'maxWidth' => '2xl',
    'labelledBy' => null,
])

@php
    $maxWidthClass = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
    ][$maxWidth] ?? 'sm:max-w-2xl';
@endphp

<div
    x-data="{
        show: @js($show),
        opener: null,
        focusables() {
            const selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])';
            return [...$el.querySelectorAll(selector)].filter(el => !el.hasAttribute('disabled') && el.offsetParent !== null);
        },
        firstFocusable() { return this.focusables()[0]; },
        lastFocusable() { return this.focusables().slice(-1)[0]; },
        nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable(); },
        prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable(); },
        nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1); },
        prevFocusableIndex() { return Math.max(0, this.focusables().indexOf(document.activeElement)) - 1; },
    }"
    x-init="$watch('show', value => {
        if (value) {
            opener = document.activeElement;
            document.body.classList.add('overflow-hidden');
            {{ $attributes->has('focusable') ? 'setTimeout(() => { const first = firstFocusable(); if (first) first.focus(); }, 60);' : '' }}
        } else {
            document.body.classList.remove('overflow-hidden');
            if (opener && typeof opener.focus === 'function') {
                setTimeout(() => opener.focus(), 20);
            }
        }
    })"
    x-on:open-modal.window="$event.detail == '{{ $name }}' ? show = true : null"
    x-on:close-modal.window="$event.detail == '{{ $name }}' ? show = false : null"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="if (show) show = false"
    x-on:keydown.tab.prevent="$event.shiftKey || nextFocusable()?.focus()"
    x-on:keydown.shift.tab.prevent="prevFocusable()?.focus()"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0"
    role="dialog"
    aria-modal="true"
    @if ($labelledBy) aria-labelledby="{{ $labelledBy }}" @endif
>
    <div
        x-show="show"
        class="fixed inset-0 bg-slate-900/50 transition-opacity motion-reduce:transition-none"
        x-on:click="show = false"
        aria-hidden="true"
    ></div>

    <div
        x-show="show"
        class="relative z-10 mx-auto my-6 w-full overflow-hidden rounded-2xl border border-dentra-border bg-white shadow-soft transition-all motion-reduce:transition-none {{ $maxWidthClass }}"
    >
        {{ $slot }}
    </div>
</div>
