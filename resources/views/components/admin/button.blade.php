@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variants = [
        'primary' => 'bg-gradient-to-b from-brand-700 to-brand-800 text-white border border-brand-900/20 hover:from-brand-600 hover:to-brand-700 shadow-admin-xs',
        'secondary' => 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 hover:border-slate-300 hover:text-slate-900 shadow-2xs',
        'ghost' => 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
        'danger' => 'bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 hover:border-rose-300',
    ];

    $sizes = [
        'sm' => 'h-9 px-3.5 text-[12.5px]',
        'md' => 'h-10 px-4 text-[13px]',
        'icon' => 'size-10',
        'icon-sm' => 'size-9',
    ];

    $class = 'inline-flex items-center justify-center gap-2 rounded-lg font-semibold whitespace-nowrap cursor-pointer '
        .'transition-all duration-150 ease-out '
        .'active:scale-[0.98] '
        .'focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2 '
        .'disabled:pointer-events-none disabled:opacity-50 disabled:cursor-not-allowed '
        .'motion-reduce:transition-none motion-reduce:transform-none '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
