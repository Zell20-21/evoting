@props([
    'placeholder' => null,
    'label' => null,
    'options' => null,
    'selected' => null,
])

@php
    $name = $attributes->get('name');
    $id = $attributes->get('id') ?? $name ?? ('admin_sel_'.uniqid());
    $required = $attributes->has('required') && $attributes->get('required') !== false;
    $disabled = $attributes->has('disabled') && $attributes->get('disabled') !== false;
    $hasError = $name ? $errors->has($name) : false;

    $triggerBorder = $hasError
        ? 'border-rose-300 focus-visible:border-rose-500 focus-visible:ring-rose-500/20'
        : 'border-stone-200 hover:border-stone-300 focus-visible:border-brand-600 focus-visible:ring-brand-600';

    $wrapperClass = $attributes->get('class') ?? '';
    $currentVal = old($name, $selected);
    $initialLabel = $placeholder ?? 'Pilih opsi...';

    $normalizedOptions = [];
    if (is_array($options) || $options instanceof \Illuminate\Support\Collection) {
        foreach ($options as $key => $val) {
            $optVal = is_array($val) ? ($val['value'] ?? $key) : $key;
            $optLabel = is_array($val) ? ($val['label'] ?? $val['name'] ?? $val['nama'] ?? $key) : $val;
            $normalizedOptions[] = [
                'value' => (string) $optVal,
                'label' => (string) $optLabel,
            ];
            if ((string)$currentVal === (string)$optVal) {
                $initialLabel = (string) $optLabel;
            }
        }
    }
@endphp

<div class="custom-dropdown-container relative w-full {{ $wrapperClass }}"
     data-custom-dropdown
     data-placeholder="{{ $placeholder ?? '' }}">
    {{-- 1. Synchronized native select (keeps name, id, required, disabled for forms & tests) --}}
    <select {{ $attributes->except(['class'])->merge(['class' => 'sr-only', 'id' => $id]) }}
            tabindex="-1"
            aria-hidden="true"
            data-native-select>
        @if ($placeholder)
            <option value="" {{ empty($currentVal) ? 'selected' : '' }}>{{ $placeholder }}</option>
        @endif
        @foreach ($normalizedOptions as $opt)
            <option value="{{ $opt['value'] }}" {{ (string)$currentVal === $opt['value'] ? 'selected' : '' }}>
                {{ $opt['label'] }}
            </option>
        @endforeach
        {{ $slot }}
    </select>

    {{-- 2. Accessible Combobox Trigger --}}
    <button type="button"
            id="{{ $id }}_trigger"
            role="combobox"
            aria-haspopup="listbox"
            aria-expanded="false"
            aria-controls="{{ $id }}_listbox"
            @if($label) aria-label="{{ $label }}" @endif
            @if($disabled) disabled aria-disabled="true" @endif
            data-dropdown-trigger
            class="custom-dropdown-trigger group flex h-11 w-full items-center justify-between rounded-lg border {{ $triggerBorder }} bg-white px-3.5 text-left text-[14px] text-stone-900 shadow-admin-xs cursor-pointer transition-all duration-150 ease-out active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-stone-50 disabled:text-stone-400 motion-reduce:transition-none motion-reduce:transform-none">
        <span class="custom-dropdown-label truncate font-medium text-stone-800" data-dropdown-label>
            {{ $initialLabel }}
        </span>
        <svg class="custom-dropdown-icon size-4 text-stone-400 transition-transform duration-200 group-hover:text-stone-600 motion-reduce:transition-none motion-reduce:transform-none"
             data-dropdown-icon
             aria-hidden="true" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
        </svg>
    </button>

    {{-- 3. Animated Listbox Menu --}}
    <div id="{{ $id }}_listbox"
         role="listbox"
         tabindex="-1"
         data-dropdown-menu
         class="custom-dropdown-menu hidden absolute left-0 z-50 mt-1.5 w-full max-h-60 overflow-y-auto rounded-xl border border-stone-200 bg-white p-1 shadow-lg transition-all duration-150 origin-top transform opacity-0 scale-95 motion-reduce:transition-none motion-reduce:transform-none">
        @if ($placeholder)
            <div id="{{ $id }}_opt_placeholder"
                 role="option"
                 aria-selected="{{ empty($currentVal) ? 'true' : 'false' }}"
                 data-value=""
                 class="custom-option relative flex items-center justify-between px-3 py-2 rounded-lg text-[13.5px] font-medium text-stone-500 cursor-pointer select-none transition-colors duration-100 hover:bg-stone-100 hover:text-stone-900 aria-selected:bg-brand-50 aria-selected:text-brand-800 aria-selected:font-semibold">
                <span class="truncate">{{ $placeholder }}</span>
            </div>
        @endif
        @foreach ($normalizedOptions as $idx => $opt)
            @php $isSelected = (string)$currentVal === $opt['value']; @endphp
            <div id="{{ $id }}_opt_{{ $idx }}"
                 role="option"
                 aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                 data-value="{{ $opt['value'] }}"
                 class="custom-option relative flex items-center justify-between px-3 py-2 rounded-lg text-[13.5px] font-medium text-stone-700 cursor-pointer select-none transition-colors duration-100 hover:bg-stone-100 hover:text-stone-900 aria-selected:bg-brand-50 aria-selected:text-brand-800 aria-selected:font-semibold">
                <span class="truncate">{{ $opt['label'] }}</span>
                <span class="custom-option-check size-4 text-brand-700 {{ $isSelected ? 'inline-flex' : 'hidden' }} items-center justify-center shrink-0">
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/>
                    </svg>
                </span>
            </div>
        @endforeach
    </div>
</div>
