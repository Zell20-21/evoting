@props([
    'name' => null,
    'label' => null,
    'hint' => null,
    'required' => false,
])

@php
    $message = $name ? $errors->first($name) : null;
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    @if ($label)
        <label @if ($name) for="{{ $name }}" @endif class="block text-[13px] font-semibold text-slate-700">
            {{ $label }}@if ($required)<span class="text-brand-700" aria-hidden="true"> *</span>@endif
        </label>
    @endif

    {{ $slot }}

    @if ($message)
        <p class="flex items-start gap-1.5 text-[12px] font-medium text-rose-600" role="alert">
            <x-admin.icon name="alert" class="mt-px size-4" />
            <span>{{ $message }}</span>
        </p>
    @elseif ($hint)
        <p class="text-[12px] text-slate-500">{{ $hint }}</p>
    @endif
</div>
