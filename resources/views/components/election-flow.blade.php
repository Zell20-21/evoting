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
@endphp
<section id="cara-memilih" class="w-full bg-surface-container-lowest border-y border-outline-variant/40 py-16 md:py-20" aria-labelledby="cara-memilih-heading">
    <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-primary">ALUR PEMILIHAN</p>
            <h2 id="cara-memilih-heading" class="mt-3 text-2xl md:text-3xl font-bold tracking-tight text-on-surface">Dari cek status sampai bilik suara</h2>
            <p class="mt-3 max-w-2xl text-[15px] leading-relaxed text-on-surface-variant">Tahapan penyelenggaraan dan langkah yang perlu Anda lakukan.</p>
        </div>

        <div id="tahapan" role="list" aria-label="Tahapan pemilihan" class="mt-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 border-y border-outline-variant/50 divide-y sm:divide-y-0 sm:divide-x divide-outline-variant/50">
            <article role="listitem" class="group py-6 sm:px-6 sm:first:pl-0 sm:last:pr-0">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[13px] font-bold tracking-[0.08em] text-primary">01</span>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.08em] {{ $s1Status === 'Berlangsung' ? 'text-primary' : ($s1Status === 'Selesai' ? 'text-primary' : 'text-on-surface-variant') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $s1Status === 'Berlangsung' ? 'bg-secondary' : ($s1Status === 'Selesai' ? 'bg-primary' : 'bg-outline') }}" aria-hidden="true"></span>
                        {{ $s1Status }}
                    </span>
                </div>
                <div class="mt-4 mb-2 inline-flex items-center justify-center w-9 h-9 rounded-xl bg-surface-container-low border border-outline-variant/50 text-primary transition-all duration-200 group-hover:bg-primary-container group-hover:text-white group-hover:border-transparent">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                        <rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>
                        <path d="m9 14 2 2 4-4"/>
                    </svg>
                </div>
                <h3 class="text-[15px] font-bold text-on-surface">Pendataan DPT</h3>
                <p class="mt-2 text-[13px] leading-relaxed text-on-surface-variant">Pemutakhiran data pemilih dan sosialisasi di seluruh kecamatan.</p>
            </article>

            <article role="listitem" class="group py-6 sm:px-6 sm:first:pl-0 sm:last:pr-0">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[13px] font-bold tracking-[0.08em] text-primary">02</span>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.08em] {{ $s2Status === 'Berlangsung' ? 'text-primary' : ($s2Status === 'Selesai' ? 'text-primary' : 'text-on-surface-variant') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $s2Status === 'Berlangsung' ? 'bg-secondary' : ($s2Status === 'Selesai' ? 'bg-primary' : 'bg-outline') }}" aria-hidden="true"></span>
                        {{ $s2Status }}
                    </span>
                </div>
                <div class="mt-4 mb-2 inline-flex items-center justify-center w-9 h-9 rounded-xl bg-surface-container-low border border-outline-variant/50 text-primary transition-all duration-200 group-hover:bg-primary-container group-hover:text-white group-hover:border-transparent">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                        <path d="m9 11 3 3L22 4"/>
                    </svg>
                </div>
                <h3 class="text-[15px] font-bold text-on-surface">Pemungutan suara</h3>
                <p class="mt-2 text-[13px] leading-relaxed text-on-surface-variant">Verifikasi NIK dan pemungutan suara di bilik resmi.</p>
            </article>

            <article role="listitem" class="group py-6 sm:px-6 sm:first:pl-0 sm:last:pr-0">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[13px] font-bold tracking-[0.08em] text-primary">03</span>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.08em] {{ $s3Status === 'Berlangsung' ? 'text-primary' : ($s3Status === 'Selesai' ? 'text-primary' : 'text-on-surface-variant') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $s3Status === 'Berlangsung' ? 'bg-secondary' : ($s3Status === 'Selesai' ? 'bg-primary' : 'bg-outline') }}" aria-hidden="true"></span>
                        {{ $s3Status }}
                    </span>
                </div>
                <div class="mt-4 mb-2 inline-flex items-center justify-center w-9 h-9 rounded-xl bg-surface-container-low border border-outline-variant/50 text-primary transition-all duration-200 group-hover:bg-primary-container group-hover:text-white group-hover:border-transparent">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 3v18h18"/>
                        <path d="M18 17V9"/>
                        <path d="M13 17V5"/>
                        <path d="M8 17v-3"/>
                    </svg>
                </div>
                <h3 class="text-[15px] font-bold text-on-surface">Penghitungan suara</h3>
                <p class="mt-2 text-[13px] leading-relaxed text-on-surface-variant">Rekapitulasi suara dari seluruh TPS.</p>
            </article>

            <article role="listitem" class="group py-6 sm:px-6 sm:first:pl-0 sm:last:pr-0">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[13px] font-bold tracking-[0.08em] text-primary">04</span>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.08em] {{ $s4Status === 'Berlangsung' ? 'text-primary' : ($s4Status === 'Selesai' ? 'text-primary' : 'text-on-surface-variant') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $s4Status === 'Berlangsung' ? 'bg-secondary' : ($s4Status === 'Selesai' ? 'bg-primary' : 'bg-outline') }}" aria-hidden="true"></span>
                        {{ $s4Status }}
                    </span>
                </div>
                <div class="mt-4 mb-2 inline-flex items-center justify-center w-9 h-9 rounded-xl bg-surface-container-low border border-outline-variant/50 text-primary transition-all duration-200 group-hover:bg-primary-container group-hover:text-white group-hover:border-transparent">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 5 6 9H2v6h4l5 4V5Z"/>
                        <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                        <path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>
                    </svg>
                </div>
                <h3 class="text-[15px] font-bold text-on-surface">Pengumuman hasil</h3>
                <p class="mt-2 text-[13px] leading-relaxed text-on-surface-variant">Penetapan dan publikasi hasil resmi.</p>
            </article>
        </div>

        <div id="langkah-memilih" class="mt-12">
            <h3 class="text-xl font-bold tracking-tight text-on-surface">Langkah untuk memilih</h3>

            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <article class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-primary text-[15px] font-bold text-on-primary">1</div>
                    <h4 class="mt-4 text-[15px] font-bold text-on-surface">Siapkan NIK KTP-el</h4>
                    <p class="mt-2 text-[13px] leading-relaxed text-on-surface-variant">Pastikan NIK 16 digit Anda terdaftar pada DPT Kabupaten Bogor.</p>
                </article>

                <article class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-primary text-[15px] font-bold text-on-primary">2</div>
                    <h4 class="mt-4 text-[15px] font-bold text-on-surface">Cek status pemilih</h4>
                    <p class="mt-2 text-[13px] leading-relaxed text-on-surface-variant">Masukkan NIK di halaman ini untuk melihat status hak suara Anda.</p>
                    <a href="#cek-status" class="mt-3 inline-flex text-[13px] font-semibold text-primary hover:underline">Cek status sekarang</a>
                </article>

                <article class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-primary text-[15px] font-bold text-on-primary">3</div>
                    <h4 class="mt-4 text-[15px] font-bold text-on-surface">Menuju bilik suara</h4>
                    <p class="mt-2 text-[13px] leading-relaxed text-on-surface-variant">Datang ke TPS atau bilik resmi sesuai jadwal. Bawa identitas asli.</p>
                </article>

                <article class="bg-surface-container-lowest border border-outline-variant/50 rounded-lg p-5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-primary text-[15px] font-bold text-on-primary">4</div>
                    <h4 class="mt-4 text-[15px] font-bold text-on-surface">Konfirmasi pilihan</h4>
                    <p class="mt-2 text-[13px] leading-relaxed text-on-surface-variant">Periksa pilihan, konfirmasi, dan simpan bukti yang diberikan petugas.</p>
                </article>
            </div>
        </div>
    </div>
</section>
