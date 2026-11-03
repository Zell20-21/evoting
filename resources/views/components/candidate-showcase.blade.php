@props(['candidates' => [], 'electionSetting' => null])

@php
    $isPublished = $electionSetting->is_results_published ?? false;
@endphp

@if(count($candidates) > 0)
<section id="kandidat" class="w-full bg-surface py-16 md:py-24 border-b border-outline-variant/40" aria-labelledby="kandidat-heading">
    <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin">
        {{-- Section Header --}}
        <div class="flex flex-col items-start gap-3 max-w-3xl">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary/10 text-primary text-[11px] font-bold uppercase tracking-[0.15em]">
                PASANGAN CALON
            </span>
            <h2 id="kandidat-heading" class="text-3xl md:text-4xl font-bold tracking-tight text-on-surface">
                Kandidat Bupati &amp; Wakil Bupati Kabupaten Bogor
            </h2>
            <p class="text-[15px] md:text-base leading-relaxed text-on-surface-variant">
                Mengenal profil, visi, misi, dan partai pengusung pasangan calon pemimpin Kabupaten Bogor.
                @if($isPublished)
                    <span class="inline-block mt-1 font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                        Hasil rekapitulasi resmi KPU telah dipublikasikan.
                    </span>
                @endif
            </p>
        </div>

        {{-- Candidates Bento Grid with Double-Bezel Architecture --}}
        <div class="mt-12 grid grid-cols-1 lg:grid-cols-2 gap-8">
            @foreach($candidates as $candidate)
                {{-- Outer Machine Shell --}}
                <article class="group relative rounded-[2rem] p-2 bg-black/[0.03] dark:bg-white/[0.03] ring-1 ring-black/5 dark:ring-white/10 transition-all duration-500 hover:ring-primary/30">
                    {{-- Inner Core Container --}}
                    <div class="h-full rounded-[calc(2rem-0.5rem)] bg-surface-container-lowest p-6 md:p-8 flex flex-col justify-between shadow-[inset_0_1px_1px_rgba(255,255,255,0.4)] border border-outline-variant/30">
                        {{-- Top Header: Ballot Badge & Endorsement --}}
                        <div>
                            <div class="flex items-center justify-between gap-3 border-b border-outline-variant/30 pb-4">
                                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-primary text-on-primary font-bold text-[13px] tracking-wide shadow-sm">
                                    <span class="text-xs uppercase opacity-80">Nomor</span>
                                    <span class="text-base font-extrabold">{{ $candidate->ballot_number }}</span>
                                </span>

                                @if($candidate->party_endorsements)
                                    <span class="text-[11px] font-medium text-on-surface-variant text-right line-clamp-1 max-w-[60%]">
                                        {{ $candidate->party_endorsements }}
                                    </span>
                                @endif
                            </div>

                            {{-- Candidate Photo & Names --}}
                            <div class="mt-6 flex flex-col sm:flex-row items-start sm:items-center gap-5">
                                <div class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden bg-surface-container-low shrink-0 ring-1 ring-outline-variant/50 shadow-inner flex items-center justify-center">
                                    @if($candidate->photo_path && file_exists(public_path('storage/' . $candidate->photo_path)))
                                        <img src="{{ asset('storage/' . $candidate->photo_path) }}"
                                             alt="Foto Paslon {{ $candidate->ballot_number }}"
                                             class="w-full h-full object-cover" />
                                    @elseif($candidate->photo_path && file_exists(public_path($candidate->photo_path)))
                                        <img src="{{ asset($candidate->photo_path) }}"
                                             alt="Foto Paslon {{ $candidate->ballot_number }}"
                                             class="w-full h-full object-cover" />
                                    @else
                                        <div class="w-full h-full flex flex-col items-center justify-center bg-primary/5 text-primary">
                                            <svg class="w-10 h-10 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                                <circle cx="12" cy="7" r="4"/>
                                            </svg>
                                            <span class="text-[10px] font-bold mt-1">PASLON {{ $candidate->ballot_number }}</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex-1 min-w-0">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-primary">Calon Bupati</p>
                                    <h3 class="text-lg md:text-xl font-bold text-on-surface leading-snug">
                                        {{ $candidate->bupati_name }}
                                    </h3>

                                    <p class="mt-2 text-[11px] font-bold uppercase tracking-wider text-primary">Calon Wakil Bupati</p>
                                    <h4 class="text-base md:text-lg font-semibold text-on-surface-variant leading-snug">
                                        {{ $candidate->vice_bupati_name }}
                                    </h4>
                                </div>
                            </div>

                            {{-- Vision Section --}}
                            @if($candidate->vision)
                                <div class="mt-6 rounded-xl bg-surface-container-low/60 p-4 border border-outline-variant/30">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Visi:</p>
                                    <p class="mt-1 text-[13px] italic leading-relaxed text-on-surface">
                                        &ldquo;{{ $candidate->vision }}&rdquo;
                                    </p>
                                </div>
                            @endif

                            {{-- Mission Summary --}}
                            @if($candidate->mission)
                                <div class="mt-4">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-on-surface-variant mb-1.5">Misi Utama:</p>
                                    <p class="text-[12px] leading-relaxed text-on-surface-variant whitespace-pre-line line-clamp-3">
                                        {{ $candidate->mission }}
                                    </p>
                                </div>
                            @endif
                        </div>

                        {{-- Tabulation Results (Shown only when published by Admin) --}}
                        <div class="mt-6 pt-4 border-t border-outline-variant/30">
                            @if($isPublished)
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-medium text-on-surface-variant">Perolehan Suara Sah</span>
                                        <span class="font-bold tabular-nums text-on-surface text-[14px]">
                                            {{ number_format((int) $candidate->votes_count, 0, ',', '.') }} Suara
                                            <span class="text-primary font-extrabold ml-1">({{ number_format((float) $candidate->vote_percentage, 1, ',', '.') }}%)</span>
                                        </span>
                                    </div>
                                    <div class="w-full h-2.5 rounded-full bg-surface-container-low overflow-hidden">
                                        <div class="h-full bg-primary rounded-full transition-all duration-1000 ease-[cubic-bezier(0.32,0.72,0,1)]"
                                             style="width: {{ min(100, max(0, (float) $candidate->vote_percentage)) }}%"></div>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-center justify-between gap-2 py-1 text-[12px] text-on-surface-variant">
                                    <span class="inline-flex items-center gap-1.5 font-medium">
                                        <span class="h-2 w-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                                        Rekapitulasi Suara
                                    </span>
                                    <span class="text-[11px] font-semibold text-on-surface-variant/80 uppercase tracking-wide">
                                        Menunggu Publikasi Resmi
                                    </span>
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

