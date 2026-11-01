@props([
    'name',
    'show' => false,
    'maxWidth' => '2xl',
])

@php
$maxWidth = [
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
][$maxWidth] ?? 'sm:max-w-2xl';
@endphp

{{-- API sama dengan modal bawaan Breeze:
     buka:  $dispatch('open-modal', 'nama')   tutup: $dispatch('close-modal', 'nama') atau $dispatch('close') --}}
<div
    x-data="{ show: @js($show) }"
    x-on:open-modal.window="$event.detail == '{{ $name }}' ? show = true : null"
    x-on:close-modal.window="$event.detail == '{{ $name }}' ? show = false : null"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    x-show="show"
    x-transition.opacity
    class="modal-backdrop"
    x-on:click.self="show = false"
    style="display: {{ $show ? 'flex' : 'none' }};"
>
    <div
        x-show="show"
        x-trap.noscroll="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-6"
        x-transition:enter-end="opacity-100 translate-y-0"
        role="dialog"
        aria-modal="true"
        class="modal-panel {{ $maxWidth }}"
    >
        {{ $slot }}
    </div>
</div>