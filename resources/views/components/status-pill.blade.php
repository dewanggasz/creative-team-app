@props(['status'])

<span {{ $attributes->merge(['class' => 'status-pill']) }} data-status="{{ \App\Support\MissionStatus::key($status) }}">
    {{ \App\Support\MissionStatus::label($status) }}
</span>