<button {{ $attributes->merge(['type' => 'submit', 'class' => 'dentra-btn-danger']) }}>
    {{ $slot }}
</button>
