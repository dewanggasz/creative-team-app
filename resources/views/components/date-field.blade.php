{{--
    Kolom tanggal bergaya Creativly untuk komponen Livewire.
    Menampilkan tanggal yang mudah dibaca ("1 Okt 2026"), tapi tetap
    membuka pemilih tanggal bawaan perangkat saat diklik.

    <x-date-field model="startDate" label="Dari" />

    - model : nama properti Livewire, format Y-m-d (langsung memicu update)
    - min / max : opsional, nama properti Livewire lain sebagai batas
--}}
@props([
    'model',
    'label' => 'Tanggal',
    'min' => null,
    'max' => null,
])

@php $uid = 'date-' . \Illuminate\Support\Str::slug($model); @endphp

<label
    for="{{ $uid }}"
    x-data="{
        value: $wire.entangle('{{ $model }}', true),
        get text() {
            if (! this.value) return 'Pilih tanggal';
            const d = new Date(this.value + 'T00:00:00');
            if (isNaN(d)) return 'Pilih tanggal';
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        },
    }"
    {{ $attributes->merge(['class' => 'date-field']) }}
>
    <span class="flex items-center gap-1.5 text-xs font-semibold text-moon-2">
        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>
        {{ $label }}
    </span>
    <span class="truncate text-[15px] font-bold tabular-nums text-moon" x-text="text"></span>

    <input
        id="{{ $uid }}"
        type="date"
        x-model="value"
        @if ($min) :min="$wire.{{ $min }}" @endif
        @if ($max) :max="$wire.{{ $max }}" @endif
        x-on:click="try { $el.showPicker() } catch (e) {}"
        aria-label="{{ $label }}"
    >
</label>