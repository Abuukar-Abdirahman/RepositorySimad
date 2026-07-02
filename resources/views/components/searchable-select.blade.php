@props([
    'name',
    'options' => [],          // [value => label]
    'placeholder' => 'Search…',
    'required' => false,
    'value' => '',
    'emptyOption' => null,     // label for the "no filter" choice (value ''), e.g. "All departments"
])

@php
    $items = collect($options)
        ->map(fn ($label, $val) => ['value' => (string) $val, 'label' => (string) $label])
        ->values();
@endphp

@once
    <style>
        .simad-ss-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #0f172a;
        }
        .dark .simad-ss-panel {
            background: #1f2937;
            border-color: rgba(255, 255, 255, .12);
            color: #e5e7eb;
        }
        .simad-ss-option { transition: background .12s ease; }
        .simad-ss-option:hover { background: rgba(16, 185, 129, .12); }
        .dark .simad-ss-option:hover { background: rgba(16, 185, 129, .18); }
        [x-cloak] { display: none !important; }
    </style>
@endonce

<div
    x-data="{
        open: false,
        search: '',
        value: @js((string) $value),
        displayLabel: '',
        items: {{ \Illuminate\Support\Js::from($items) }},
        get filtered() {
            if (this.search.trim() === '') return this.items;
            const q = this.search.toLowerCase();
            return this.items.filter(o => o.label.toLowerCase().includes(q));
        },
        init() {
            const sel = this.items.find(o => o.value === this.value);
            this.displayLabel = sel ? sel.label : '';
        },
        openList() { this.open = true; this.search = ''; $nextTick(() => $refs.search.select()); },
        choose(o) { this.value = o.value; this.displayLabel = o.label; this.open = false; this.search = ''; },
    }"
    @click.outside="open = false"
    @keydown.escape="open = false"
    style="position:relative;"
>
    <input type="hidden" name="{{ $name }}" x-model="value" @if ($required) :required="value === ''" @endif>

    <x-filament::input.wrapper>
        <input
            type="text"
            x-ref="search"
            :value="open ? search : displayLabel"
            @input="search = $event.target.value; open = true"
            @focus="openList()"
            @click="openList()"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            style="border:0;background:transparent;width:100%;padding:.5rem .75rem;outline:none;color:inherit;"
        >
    </x-filament::input.wrapper>

    <div
        x-show="open"
        x-transition.opacity
        x-cloak
        class="simad-ss-panel"
        style="position:absolute;z-index:40;left:0;right:0;margin-top:.25rem;max-height:240px;overflow-y:auto;border-radius:.5rem;box-shadow:0 12px 32px -12px rgba(0,0,0,.45);"
    >
        @if (! is_null($emptyOption))
            <button type="button" class="simad-ss-option"
                @click="choose({ value: '', label: @js($emptyOption) })"
                style="display:block;width:100%;text-align:left;padding:.5rem .75rem;background:transparent;border:0;cursor:pointer;color:inherit;font-style:italic;opacity:.85;">
                {{ $emptyOption }}
            </button>
        @endif

        <template x-for="o in filtered" :key="o.value">
            <button type="button" class="simad-ss-option"
                @click="choose(o)"
                x-text="o.label"
                style="display:block;width:100%;text-align:left;padding:.5rem .75rem;background:transparent;border:0;cursor:pointer;color:inherit;">
            </button>
        </template>

        <div x-show="filtered.length === 0" style="padding:.5rem .75rem;opacity:.6;">No matches</div>
    </div>
</div>
