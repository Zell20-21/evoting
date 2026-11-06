@props(['candidates' => [], 'electionSetting' => null])

@php
    $isPublished = $electionSetting->is_results_published ?? false;
@endphp

@if(count($candidates) > 0)
<section id="kandidat" class="w-full bg-surface py-16 md:py-20 border-b border-outline-variant/40" aria-labelledby="kandidat-heading">
    <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin">
        <header class="max-w-3xl">
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-primary">
                Pasangan Calon
            </p>
            <h2 id="kandidat-heading" class="mt-3 text-2xl md:text-3xl font-bold tracking-tight text-on-surface">
                Kandidat Kepala Desa &amp; Wakil Kepala Desa
            </h2>
            <p class="mt-3 text-[15px] leading-relaxed text-on-surface-variant">
                Profil, visi, misi, dan partai pengusung pasangan calon kepala desa dan wakil kepala desa.
            </p>
        </header>

        <div class="mt-10 border-y border-outline-variant/50 divide-y divide-outline-variant/50">
            @foreach($candidates as $candidate)
                @php
                    $missionItems = collect(preg_split('/\r?\n/', trim((string) $candidate->mission)))
                        ->map(fn ($item) => trim(preg_replace('/^\s*\d+[\.\)]\s*/', '', $item)))
                        ->filter()
                        ->values();

                    $parties = trim((string) $candidate->party_endorsements, " \t\n\r\0\x0B,");
                @endphp

                <article class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 py-8 lg:py-10">
                    <!-- Identity -->
                    <div class="lg:col-span-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-primary">
                            Pasangan {{ $candidate->ballot_number }}
                        </p>

                        <div class="mt-4 flex items-start gap-4">
                            <div class="w-20 sm:w-24 shrink-0 aspect-[5/6] overflow-hidden rounded-lg border border-outline-variant/60 bg-surface-container-low">
                                <img src="{{ $candidate->photo_url }}"
                                     alt="Foto pasangan calon nomor {{ $candidate->ballot_number }}"
                                     class="h-full w-full object-cover" />
                            </div>

                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.08em] text-on-surface-variant">
                                    Calon Kepala Desa
                                </p>
                                <h3 class="text-[16px] font-bold leading-snug text-on-surface">
                                    {{ $candidate->bupati_name }}
                                </h3>

                                <p class="mt-2 text-[10px] font-semibold uppercase tracking-[0.08em] text-on-surface-variant">
                                    Calon Wakil Kepala Desa
                                </p>
                                <p class="text-[14px] font-semibold leading-snug text-on-surface-variant">
                                    {{ $candidate->vice_bupati_name }}
                                </p>
                            </div>
                        </div>

                        @if($parties !== '')
                            <div class="mt-5">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.08em] text-on-surface-variant">
                                    Partai Pengusung
                                </p>
                                <p class="mt-1 text-[13px] leading-relaxed text-on-surface-variant">
                                    {{ $parties }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <!-- Vision, mission & result status -->
                    <div class="mt-6 border-t border-outline-variant/40 pt-6 lg:col-span-8 lg:mt-0 lg:border-t-0 lg:border-l lg:border-outline-variant/50 lg:pt-0 lg:pl-8">
                        @if($candidate->vision)
                            <div>
                                <h4 class="text-[10px] font-semibold uppercase tracking-[0.08em] text-on-surface-variant">
                                    Visi
                                </h4>
                                <p class="mt-1.5 text-[15px] leading-relaxed text-on-surface">
                                    {{ $candidate->vision }}
                                </p>
                            </div>
                        @endif

                        @if($missionItems->isNotEmpty())
                            <div class="mt-5">
                                <h4 class="text-[10px] font-semibold uppercase tracking-[0.08em] text-on-surface-variant">
                                    Misi
                                </h4>
                                <ol class="mt-2 space-y-2">
                                    @foreach($missionItems as $index => $item)
                                        <li class="flex gap-3 text-[13px] leading-relaxed text-on-surface-variant">
                                            <span class="w-5 shrink-0 pt-0.5 text-[11px] font-bold text-primary tabular-nums">
                                                {{ $index + 1 }}.
                                            </span>
                                            <span>{{ $item }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif

                        <div class="mt-6 border-t border-outline-variant/40 pt-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[12px] font-medium text-on-surface-variant">
                                    Rekapitulasi suara
                                </span>

                                @if($isPublished)
                                    <span class="text-[13px] font-bold tabular-nums text-on-surface">
                                        {{ number_format((int) $candidate->votes_count, 0, ',', '.') }} Suara
                                        <span class="ml-1 font-extrabold text-primary">
                                            ({{ number_format((float) $candidate->vote_percentage, 1, ',', '.') }}%)
                                        </span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[12px] text-on-surface-variant">
                                        <span class="h-1.5 w-1.5 rounded-full bg-secondary" aria-hidden="true"></span>
                                        Menunggu publikasi resmi
                                    </span>
                                @endif
                            </div>

                            @if($isPublished)
                                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-surface-container-high">
                                    <div class="h-full rounded-full bg-primary transition-all duration-700"
                                         style="width: {{ min(100, max(0, (float) $candidate->vote_percentage)) }}%"></div>
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
