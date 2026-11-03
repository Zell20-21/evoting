@props([
    'tone' => 'neutral',
    'dot' => false,
])

@php
    $tones = [
        'brand' => ['border-brand-200 bg-brand-50 text-brand-800', 'bg-brand-600'],
        'success' => ['border-emerald-200 bg-emerald-50 text-emerald-800', 'bg-emerald-500'],
        'warning' => ['border-amber-200 bg-amber-50 text-amber-800', 'bg-amber-500'],
        'danger' => ['border-rose-200 bg-rose-50 text-rose-800', 'bg-rose-500'],
        'info' => ['border-sky-200 bg-sky-50 text-sky-800', 'bg-sky-500'],
        'neutral' => ['border-slate-200 bg-slate-100 text-slate-700', 'bg-slate-500'],
    ];

    [$chip, $dotColor] = $tones[$tone] ?? $tones['neutral'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[11.5px] font-semibold {$chip}"]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full {{ $dotColor }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
