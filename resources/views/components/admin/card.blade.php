@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'md',
    'divided' => true,
])

@php
    $pad = ['none' => '', 'sm' => 'p-4', 'md' => 'p-5 sm:p-6', 'lg' => 'p-6 sm:p-7'][$padding] ?? 'p-5 sm:p-6';
    $hasHead = $title || $subtitle || isset($header) || isset($actions);
@endphp

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-stone-200 bg-white shadow-admin-xs']) }}>
    @if ($hasHead)
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200/80 bg-slate-50/70 px-5 py-4 sm:px-6">
            <div class="min-w-0">
                @if ($title)
                    <h3 class="text-[15px] font-bold tracking-tight text-slate-900">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-[12.5px] text-slate-500">{{ $subtitle }}</p>
                @endif
                {{ $header ?? '' }}
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif

    <div class="{{ $pad }}">{{ $slot }}</div>

    @isset($footer)
        <div @class(['border-t border-slate-200/80 bg-slate-50/60 px-5 py-3.5 sm:px-6' => $divided])>
            {{ $footer }}
        </div>
    @endisset
</div>
