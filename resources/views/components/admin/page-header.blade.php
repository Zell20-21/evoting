@props([
    'title' => '',
    'eyebrow' => null,
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 rounded-xl border border-slate-200/90 bg-white p-5 shadow-admin-sm sm:flex-row sm:items-center sm:justify-between sm:px-6']) }}>
    <div class="min-w-0">
        @if ($eyebrow)
            <div class="inline-flex items-center gap-2 rounded-md border border-brand-200/80 bg-brand-50/70 px-2.5 py-0.5">
                <span class="size-1.5 rounded-full bg-brand-700" aria-hidden="true"></span>
                <p class="text-[10.5px] font-bold tracking-[0.14em] text-brand-800 uppercase">{{ $eyebrow }}</p>
            </div>
        @endif

        <h1 class="mt-2 text-[21px] font-extrabold tracking-tight text-slate-900 sm:text-[24px]">{{ $title }}</h1>

        @if ($subtitle)
            <p class="mt-1 max-w-2xl text-[13px] leading-relaxed text-slate-600">{{ $subtitle }}</p>
        @endif

        {{ $slot }}
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2.5">{{ $actions }}</div>
    @endisset
</div>
