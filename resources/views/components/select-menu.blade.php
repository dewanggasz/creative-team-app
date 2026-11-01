{{--
    Dropdown bergaya Creativly untuk komponen Livewire.

    Pemakaian:
    <x-select-menu model="sortDeadline" label="Urutkan" :options="['asc' => 'Deadline terdekat', 'desc' => 'Deadline terjauh']">
        <x-slot:icon> <svg>...</svg> </x-slot:icon>
    </x-select-menu>

    - model : nama properti Livewire (otomatis tersinkron, langsung memicu update)
    - label : teks kecil di atas nilai terpilih (juga dipakai pembaca layar)
--}}
@props([
    'model',
    'label' => 'Pilih',
    'options' => [],
    'icon' => null,
])

@php
    $items = collect($options)
        ->map(fn ($text, $value) => ['value' => (string) $value, 'label' => $text])
        ->values();
    $uid = 'sel-' . \Illuminate\Support\Str::slug($model);
@endphp

<div
    x-data="{
        open: false,
        value: $wire.entangle('{{ $model }}', true),
        items: @js($items),
        active: 0,
        get current() {
            const found = this.items.find(i => i.value === String(this.value));
            return found ? found.label : '';
        },
        show() {
            this.active = Math.max(0, this.items.findIndex(i => i.value === String(this.value)));
            this.open = true;
            this.$nextTick(() => this.$refs.list.focus());
        },
        hide(refocus = true) {
            this.open = false;
            if (refocus) this.$nextTick(() => this.$refs.button.focus());
        },
        choose(i) {
            this.value = this.items[i].value;
            this.hide();
        },
        move(step) {
            this.active = (this.active + step + this.items.length) % this.items.length;
        },
    }"
    x-on:click.outside="open && hide(false)"
    {{ $attributes->merge(['class' => 'relative']) }}
>
    <button
        type="button"
        x-ref="button"
        class="select-trigger"
        x-on:click="open ? hide() : show()"
        x-on:keydown.arrow-down.prevent="show()"
        x-on:keydown.arrow-up.prevent="show()"
        aria-haspopup="listbox"
        :aria-expanded="open.toString()"
        aria-expanded="false"
        aria-labelledby="{{ $uid }}-label {{ $uid }}-value"
    >
        @if ($icon)
            <span class="select-trigger-icon" aria-hidden="true">{{ $icon }}</span>
        @endif
        <span class="flex min-w-0 flex-1 flex-col leading-tight">
            <span id="{{ $uid }}-label" class="text-xs font-semibold text-moon-2">{{ $label }}</span>
            <span id="{{ $uid }}-value" class="truncate text-[15px] font-bold text-moon" x-text="current"></span>
        </span>
        <svg class="h-5 w-5 shrink-0 text-moon-2 transition-transform duration-200" :class="open && 'rotate-180'"
             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
    </button>

    <ul
        x-cloak
        x-show="open"
        x-ref="list"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="select-panel"
        role="listbox"
        tabindex="-1"
        aria-labelledby="{{ $uid }}-label"
        :aria-activedescendant="'{{ $uid }}-opt-' + active"
        x-on:keydown.arrow-down.prevent="move(1)"
        x-on:keydown.arrow-up.prevent="move(-1)"
        x-on:keydown.home.prevent="active = 0"
        x-on:keydown.end.prevent="active = items.length - 1"
        x-on:keydown.enter.prevent="choose(active)"
        x-on:keydown.space.prevent="choose(active)"
        x-on:keydown.escape.prevent.stop="hide()"
        x-on:keydown.tab="hide(false)"
    >
        <template x-for="(item, i) in items" :key="item.value">
            <li
                :id="'{{ $uid }}-opt-' + i"
                role="option"
                class="select-option"
                :class="active === i && 'is-active'"
                :aria-selected="(item.value === String(value)).toString()"
                x-on:mouseenter="active = i"
                x-on:click="choose(i)"
            >
                <span class="select-option-check" aria-hidden="true">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>
                </span>
                <span x-text="item.label"></span>
            </li>
        </template>
    </ul>
</div>