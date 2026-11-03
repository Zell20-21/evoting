@props([
    'label' => '',
    'value' => '',
    'note' => null,
    'icon' => 'dashboard',
    'tone' => 'brand',
    'size' => 'lg',
])

@php
    $tones = [
        'brand' => 'border-brand-200 bg-brand-50 text-brand-700 shadow-2xs',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-700 shadow-2xs',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-700 shadow-2xs',
        'info' => 'border-sky-200 bg-sky-50 text-sky-700 shadow-2xs',
        'neutral' => 'border-slate-200 bg-slate-100 text-slate-700 shadow-2xs',
    ];

    $topAccents = [
        'brand' => 'bg-gradient-to-r from-brand-700 via-brand-600 to-amber-500',
        'success' => 'bg-gradient-to-r from-emerald-600 to-teal-500',
        'warning' => 'bg-gradient-to-r from-amber-500 to-orange-500',
        'info' => 'bg-gradient-to-r from-sky-600 to-indigo-500',
        'neutral' => 'bg-gradient-to-r from-slate-600 to-slate-400',
    ];

    $dotColors = [
        'brand' => 'bg-brand-600',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'info' => 'bg-sky-500',
        'neutral' => 'bg-slate-400',
    ];

    $valueSize = ['lg' => 'text-[28px] leading-none sm:text-[30px]', 'md' => 'text-[24px] leading-tight', 'sm' => 'text-[16px] leading-snug'][$size] ?? 'text-[28px] leading-none';
@endphp

<div {{ $attributes->merge(['class' => 'relative flex h-full flex-col overflow-hidden rounded-xl border border-stone-200 bg-white p-5 shadow-admin-xs transition-shadow hover:shadow-admin-md']) }}>
    <span class=" inset-x-0 top-0 h-1 {{ $topAccents[$tone] ?? $topAccents['brand'] }} absolute" aria-hidden="true"></span>

    <div class="flex items-start justify-between gap-4 pt-0.5">
        <div class="min-w-0">
            <p class="text-[11.5px] font-bold tracking-[0.06em] text-slate-500 uppercase">{{ $label }}</p>
            <p class="mt-2 font-extrabold tracking-tight text-slate-900 tabular-nums {{ $valueSize }}">{{ $value }}</p>
        </div>
        <span @class(['inline-flex size-11 shrink-0 items-center justify-center rounded-xl border', $tones[$tone] ?? $tones['brand']])>
            <x-admin.icon :name="$icon" class="size-[21px]" />
        </span>
    </div>

    @if ($note)
        <div class="-mx-5 -mb-5 mt-4 flex items-center gap-2 border-t border-slate-100 bg-slate-50/80 px-5 py-2.5">
            <span class="size-1.5 shrink-0 rounded-full {{ $dotColors[$tone] ?? $dotColors['brand'] }}" aria-hidden="true"></span>
            <p class="truncate text-[12px] font-medium text-slate-600">{{ $note }}</p>
        </div>
    @endif
</div>
