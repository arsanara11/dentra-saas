@props(['value' => null])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-dentra-ink']) }}>
    {{ $value ?? $slot }}
</label>
