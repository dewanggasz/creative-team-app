<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn btn-sky']) }}>
    {{ $slot }}
</button>