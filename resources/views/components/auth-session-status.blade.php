@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-2xl bg-[#DCFCE7] px-4 py-3 text-[15px] font-semibold text-[#14532D]', 'role' => 'status']) }}>
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#15803D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
        <span>{{ $status }}</span>
    </div>
@endif