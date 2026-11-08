@props([
    'type' => 'text',
    'leading' => null,
])

@php
    $base = 'h-11 w-full rounded-lg border bg-white px-3.5 text-[14px] font-medium text-slate-900 shadow-admin-xs '
        .'placeholder:font-normal placeholder:text-slate-400 transition-colors duration-150 focus:outline-none focus:ring-2 disabled:bg-slate-50 disabled:text-slate-500';

    $state = $errors->has($attributes->get('name'))
        ? 'border-rose-300 hover:border-rose-400 focus:border-rose-500 focus:ring-rose-500/15'
        : 'border-slate-300/90 hover:border-slate-400 focus:border-brand-600 focus:ring-brand-600/20';

    $class = $base.' '.$state.($leading ? ' pl-10' : '');
@endphp

@if ($leading)
    <div class="relative group/input">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 transition-colors duration-150 group-focus-within/input:text-brand-700">
            <x-admin.icon :name="$leading" class="size-[18px]" />
        </span>
        <input type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }} />
    </div>
@else
    <input type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }} />
@endif
