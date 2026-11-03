@props([
    'type' => 'text',
    'leading' => null,
])

@php
    $base = 'h-11 w-full rounded-lg border bg-white px-3.5 text-[14px] text-stone-900 shadow-admin-xs '
        .'placeholder:text-stone-500 transition focus:outline-none focus:ring-2 disabled:bg-stone-50 disabled:text-stone-500';

    $state = $errors->has($attributes->get('name'))
        ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/15'
        : 'border-stone-200 focus:border-brand-600 focus:ring-brand-600';

    $class = $base.' '.$state.($leading ? ' pl-10' : '');
@endphp

@if ($leading)
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-500">
            <x-admin.icon :name="$leading" class="size-[18px]" />
        </span>
        <input type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }} />
    </div>
@else
    <input type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }} />
@endif
