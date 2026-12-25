<button {{ $attributes->merge(['type' => 'submit', 'class' => 'dentra-btn-primary']) }}>
    {{ $slot }}
</button>
