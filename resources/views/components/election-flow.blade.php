<!-- SECTION ALUR PEMILIHAN (F4 #tahapan + F5 #cara-memilih) -->
@php
    $phase = $electionSetting->current_phase ?? 'Berlangsung';
    $s1Status = 'Selesai';
    $s2Status = 'Berlangsung';
    $s3Status = 'Berikutnya';
    $s4Status = 'Berikutnya';

    if ($phase === 'Draft') {
        $s1Status = 'Berlangsung';
        $s2Status = 'Berikutnya';
        $s3Status = 'Berikutnya';
        $s4Status = 'Berikutnya';
    } elseif ($phase === 'Berlangsung') {
        $s1Status = 'Selesai';
        $s2Status = 'Berlangsung';
        $s3Status = 'Berikutnya';
        $s4Status = 'Berikutnya';
    } elseif ($phase === 'Selesai') {
        $s1Status = 'Selesai';
        $s2Status = 'Selesai';
        $s3Status = 'Berlangsung';
        $s4Status = 'Berikutnya';
    } elseif ($phase === 'Hasil Diumumkan') {
        $s1Status = 'Selesai';
        $s2Status = 'Selesai';
        $s3Status = 'Selesai';
        $s4Status = 'Selesai';
    }

    $phases = [
        [
            'number' => '01',
            'title' => 'Pendataan DPT',
            'description' => 'Pemutakhiran data pemilih dan sosialisasi di seluruh kecamatan.',
            'status' => $s1Status,
            'icon' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/><path d="m9 14 2 2 4-4"/>',
        ],
        [
            'number' => '02',
            'title' => 'Pemungutan suara',
            'description' => 'Verifikasi NIK dan pemungutan suara di bilik resmi.',
            'status' => $s2Status,
            'icon' => '<path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/><path d="m9 11 3 3L22 4"/>',
        ],
        [
            'number' => '03',
            'title' => 'Penghitungan suara',
            'description' => 'Rekapitulasi suara dari seluruh TPS.',
            'status' => $s3Status,
            'icon' => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
        ],
        [
            'number' => '04',
            'title' => 'Pengumuman hasil',
            'description' => 'Penetapan dan publikasi hasil resmi.',
            'status' => $s4Status,
            'icon' => '<path d="M11 5 6 9H2v6h4l5 4V5Z"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>',
        ],
    ];

    $steps = [
        [
            'title' => 'Siapkan NIK KTP-el',
            'description' => 'Pastikan NIK 16 digit Anda terdaftar pada DPT Kabupaten Bogor.',
        ],
        [
            'title' => 'Cek status pemilih',
            'description' => 'Masukkan NIK di halaman ini untuk melihat status hak suara Anda.',
        ],
        [
            'title' => 'Menuju bilik suara',
            'description' => 'Datang ke TPS atau bilik resmi sesuai jadwal. Bawa identitas asli.',
        ],
        [
            'title' => 'Konfirmasi pilihan',
            'description' => 'Periksa pilihan, konfirmasi, dan simpan bukti yang diberikan petugas.',
        ],
    ];
@endphp
<section id="cara-memilih" class="w-full bg-surface-container-lowest border-y border-outline-variant/40 py-16 md:py-20" aria-labelledby="cara-memilih-heading">
    <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.12em] text-primary">
                    <span class="h-px w-7 bg-primary" aria-hidden="true"></span>
                    ALUR PEMILIHAN
                </p>
                <h2 id="cara-memilih-heading" class="mt-3 text-2xl md:text-3xl font-bold tracking-tight text-on-surface">Dari cek status sampai bilik suara</h2>
                <p class="mt-3 max-w-2xl text-[15px] leading-relaxed text-on-surface-variant">Tahapan penyelenggaraan dan langkah yang perlu Anda lakukan.</p>
            </div>
            <div class="inline-flex w-fit items-center gap-3 rounded-full border border-outline-variant/60 bg-surface-container-low/70 px-4 py-2 text-[10px] font-bold uppercase tracking-[0.14em] text-on-surface-variant">
                <span class="text-primary">4 Tahap</span>
                <span class="h-3 w-px bg-outline-variant" aria-hidden="true"></span>
                <span>Pilkades</span>
            </div>
        </div>

        <div id="tahapan" role="list" aria-label="Tahapan pemilihan" data-flow-reveal class="mt-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($phases as $phaseData)
                @php
                    $isActive = $phaseData['status'] === 'Berlangsung';
                    $isDone = $phaseData['status'] === 'Selesai';
                    $cardClasses = $isActive
                        ? 'border-primary bg-primary text-on-primary shadow-[0_20px_50px_-28px_rgba(86,0,15,0.85)]'
                        : ($isDone
                            ? 'border-primary/20 bg-white/80 text-on-surface hover:border-primary/40'
                            : 'border-outline-variant/50 bg-surface-container-low/70 text-on-surface hover:border-outline-variant');
                    $dotClasses = $isActive
                        ? 'bg-secondary'
                        : ($isDone ? 'bg-primary' : 'bg-outline');
                    $statusClasses = $isActive
                        ? 'border-white/15 bg-white/10 text-white'
                        : ($isDone
                            ? 'border-primary/15 bg-primary/5 text-primary'
                            : 'border-outline-variant/60 bg-white/50 text-on-surface-variant');
                @endphp
                <article role="listitem" data-flow-item style="--flow-order: {{ $loop->index }}" class="group relative overflow-hidden rounded-2xl border p-5 transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-[0_18px_40px_-24px_rgba(86,0,15,0.38)] motion-reduce:transition-none motion-reduce:transform-none sm:p-6 {{ $cardClasses }}">
                    <span class="absolute inset-x-0 top-0 h-1 {{ $isActive ? 'bg-gradient-to-r from-secondary via-[#fbbf24] to-secondary' : ($isDone ? 'bg-primary/70' : 'bg-outline-variant/70') }}" aria-hidden="true"></span>

                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[13px] font-bold tracking-[0.12em] {{ $isActive ? 'text-white/60' : 'text-primary' }}">{{ $phaseData['number'] }}</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.08em] {{ $statusClasses }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $dotClasses }} {{ $isActive ? 'animate-pulse motion-reduce:animate-none' : '' }}" aria-hidden="true"></span>
                            {{ $phaseData['status'] }}
                        </span>
                    </div>

                    <div class="mt-6 inline-flex size-11 items-center justify-center rounded-xl border transition-transform duration-300 group-hover:scale-110 motion-reduce:transition-none motion-reduce:transform-none {{ $isActive ? 'border-white/15 bg-white/10 text-white' : 'border-primary/15 bg-primary/5 text-primary' }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $phaseData['icon'] !!}</svg>
                    </div>

                    <h3 class="mt-4 text-[16px] font-bold {{ $isActive ? 'text-white' : 'text-on-surface' }}">{{ $phaseData['title'] }}</h3>
                    <p class="mt-2 text-[13px] leading-relaxed {{ $isActive ? 'text-white/75' : 'text-on-surface-variant' }}">{{ $phaseData['description'] }}</p>
                </article>
            @endforeach
        </div>

        <div id="langkah-memilih" class="mt-14">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-on-surface-variant">Panduan Pemilih</p>
                    <h3 class="mt-1.5 text-xl font-bold tracking-tight text-on-surface">Langkah untuk memilih</h3>
                </div>
                <p class="text-[12px] text-on-surface-variant">Empat langkah singkat, satu hak suara.</p>
            </div>

            <div data-flow-reveal class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($steps as $step)
                    <article data-flow-item style="--flow-order: {{ $loop->index }}" class="group relative flex flex-col overflow-hidden rounded-lg border border-outline-variant/50 bg-surface-container-lowest p-5 shadow-[0_2px_10px_-6px_rgba(15,23,42,0.12)] transition-all duration-300 ease-out hover:-translate-y-1 hover:border-primary/30 hover:shadow-[0_18px_36px_-24px_rgba(86,0,15,0.4)] motion-reduce:transition-none motion-reduce:transform-none">
                        <span class="absolute inset-x-0 top-0 h-0.5 origin-left scale-x-0 bg-gradient-to-r from-primary to-secondary transition-transform duration-300 group-hover:scale-x-100 motion-reduce:transition-none" aria-hidden="true"></span>

                        <div class="flex items-center gap-3">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-primary text-[16px] font-bold text-on-primary ring-4 ring-primary/5 transition-shadow duration-300 group-hover:ring-primary/10">{{ $loop->iteration }}</span>
                            <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-on-surface-variant">Langkah</span>
                        </div>

                        <h4 class="mt-5 text-[15px] font-bold text-on-surface">{{ $step['title'] }}</h4>
                        <p class="mt-2 text-[13px] leading-relaxed text-on-surface-variant">{{ $step['description'] }}</p>

                        @if($step['title'] === 'Cek status pemilih')
                            <a href="#cek-status" class="mt-auto inline-flex w-fit items-center gap-1.5 pt-5 text-[13px] font-semibold text-primary hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                                Cek status sekarang
                                <svg class="size-3.5 transition-transform duration-200 group-hover:translate-x-1 motion-reduce:transition-none motion-reduce:transform-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14"/>
                                    <path d="m12 5 7 7-7 7"/>
                                </svg>
                            </a>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</section>

<script>
    (() => {
        const section = document.getElementById('cara-memilih');
        if (!section || !('IntersectionObserver' in window)) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const groups = section.querySelectorAll('[data-flow-reveal]');
        if (!groups.length) return;

        section.classList.add('election-flow-motion');

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -32px 0px' });

        groups.forEach((group) => observer.observe(group));
    })();
</script>
