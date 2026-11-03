@props(['placeholder' => null])

@php
    $base = 'h-11 w-full rounded-lg border bg-white px-3.5 text-[14px] text-stone-900 shadow-admin-xs '
        .'transition focus:outline-none focus:ring-2 disabled:bg-stone-50 disabled:text-stone-500';

    $state = $errors->has($attributes->get('name'))
        ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/15'
        : 'border-stone-200 focus:border-brand-600 focus:ring-brand-600';
@endphp

<select {{ $attributes->merge(['class' => $base.' '.$state]) }}>
    @if ($placeholder)
        <option value="">{{ $placeholder }}</option>
    @endif
    {{ $slot }}
</select>
