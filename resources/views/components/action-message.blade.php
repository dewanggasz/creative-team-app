@props(['on'])

<div x-data="{ shown: false, timeout: null }"
     x-init="@this.on('{{ $on }}', () => { clearTimeout(timeout); shown = true; timeout = setTimeout(() => { shown = false }, 2500); })"
     x-show="shown"
     x-transition:leave.opacity.duration.600ms
     style="display: none;"
     role="status"
    {{ $attributes->merge(['class' => 'flex items-center gap-2 text-[15px] font-bold text-[#15803D]']) }}>
    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
    {{ $slot->isEmpty() ? 'Tersimpan.' : $slot }}
</div>