@props([
    'phases' => null
])

@php
    $defaultPhases = [
        [
            'number' => '01',
            'date' => '[Tanggal]',
            'title' => 'Pengecekan DPT & Sosialisasi',
            'description' => 'Verifikasi pemutakhiran data pemilih terdaftar per kecamatan dan sosialisasi protokol bilik e-voting di 435 desa.',
            'status' => 'Fase Selesai',
            'status_type' => 'completed',
            'icon' => 'fact_check',
            'card_class' => 'bg-surface-container p-6 rounded-xl flex flex-col justify-between shadow-sm relative group hover:bg-surface-container-high transition-colors',
            'num_class' => 'font-title-stat text-headline-md text-primary-container font-extrabold opacity-80',
            'date_class' => 'px-2 py-0.5 rounded bg-surface-container-highest text-on-surface font-label-badge text-label-badge uppercase',
            'status_class' => 'text-primary',
            'icon_class' => 'material-symbols-outlined text-body-md',
        ],
        [
            'number' => '02',
            'date' => '[Tanggal]',
            'title' => 'Masa Pemilihan (Voting Day)',
            'description' => 'Pembukaan gerbang bilik e-voting digital, verifikasi NIK real-time, dan pemungutan suara mandiri oleh pemilih sah.',
            'status' => 'Sedang Aktif',
            'status_type' => 'active',
            'icon' => 'sync',
            'card_class' => 'bg-surface-container-low p-6 rounded-xl flex flex-col justify-between shadow-sm relative group bg-gradient-to-b from-primary-fixed/20 to-surface-container-low ring-1 ring-secondary/30',
            'num_class' => 'font-title-stat text-headline-md text-primary font-extrabold',
            'date_class' => 'px-2 py-0.5 rounded bg-secondary text-on-secondary font-label-badge text-label-badge uppercase shadow-xs',
            'status_class' => 'text-secondary',
            'icon_class' => 'material-symbols-outlined text-body-md animate-spin',
        ],
        [
            'number' => '03',
            'date' => '[Tanggal]',
            'title' => 'Penghitungan Suara Real-Time',
            'description' => 'Tabulasi otomatis rekapitulasi data suara terenkripsi dengan audit kriptografi paralel dari server saksi independen.',
            'status' => 'Menunggu Jadwal',
            'status_type' => 'upcoming',
            'icon' => 'schedule',
            'card_class' => 'bg-surface-container p-6 rounded-xl flex flex-col justify-between shadow-sm relative group hover:bg-surface-container-high transition-colors',
            'num_class' => 'font-title-stat text-headline-md text-primary-container font-extrabold opacity-80',
            'date_class' => 'px-2 py-0.5 rounded bg-surface-container-highest text-on-surface font-label-badge text-label-badge uppercase',
            'status_class' => 'text-on-surface-variant',
            'icon_class' => 'material-symbols-outlined text-body-md',
        ],
        [
            'number' => '04',
            'date' => '[Tanggal]',
            'title' => 'Pengumuman Hasil Resmi',
            'description' => 'Publikasi berita acara penetapan hasil perolehan suara secara terbuka dan serah terima dokumen hukum digital ke Pemkab.',
            'status' => 'Sidang Pleno',
            'status_type' => 'plenary',
            'icon' => 'gavel',
            'card_class' => 'bg-surface-container p-6 rounded-xl flex flex-col justify-between shadow-sm relative group hover:bg-surface-container-high transition-colors',
            'num_class' => 'font-title-stat text-headline-md text-primary-container font-extrabold opacity-80',
            'date_class' => 'px-2 py-0.5 rounded bg-surface-container-highest text-on-surface font-label-badge text-label-badge uppercase',
            'status_class' => 'text-on-surface-variant',
            'icon_class' => 'material-symbols-outlined text-body-md',
        ],
    ];

    $timelinePhases = $phases ?? $defaultPhases;
@endphp

<!-- SECTION TAHAPAN PEMILIHAN (F4 - #tahapan) -->
<section id="tahapan" class="w-full bg-surface-container-lowest py-space-xl" aria-labelledby="tahapan-heading">
    <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin">
        <!-- Section Super-Title & Header -->
        <div class="flex flex-col items-center text-center gap-space-xs mb-space-xl">
            <span class="px-2.5 py-1 rounded bg-error-container text-on-error-container font-label-badge text-label-badge uppercase tracking-wider">
                JADWAL RESMI
            </span>
            <h2 id="tahapan-heading" class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-surface font-bold tracking-tight">
                Tahapan Pemilihan Elektronik
            </h2>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-xl">
                Rangkaian tahapan penyelenggaraan pesta demokrasi digital Kabupaten Bogor tahun anggaran 2025.
            </p>
        </div>

        <!-- 4-Phase Chronological Timeline Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter relative">
            @foreach($timelinePhases as $phase)
                <article class="{{ $phase['card_class'] ?? 'bg-surface-container p-6 rounded-xl flex flex-col justify-between shadow-sm relative group hover:bg-surface-container-high transition-colors' }}">
                    <div class="flex flex-col gap-space-sm">
                        <div class="flex items-center justify-between">
                            <span class="{{ $phase['num_class'] ?? 'font-title-stat text-headline-md text-primary-container font-extrabold opacity-80' }}">
                                {{ $phase['number'] }}
                            </span>
                            <span class="{{ $phase['date_class'] ?? 'px-2 py-0.5 rounded bg-surface-container-highest text-on-surface font-label-badge text-label-badge uppercase' }}">
                                {{ $phase['date'] }}
                            </span>
                        </div>
                        <h3 class="font-title-md text-title-md text-on-surface font-bold">
                            {{ $phase['title'] }}
                        </h3>
                        <p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
                            {{ $phase['description'] }}
                        </p>
                    </div>

                    <div class="mt-6 pt-4 flex items-center gap-space-xs {{ $phase['status_class'] ?? 'text-on-surface-variant' }} border-t border-outline-variant/30">
                        <span class="{{ $phase['icon_class'] ?? 'material-symbols-outlined text-body-md' }}" aria-hidden="true">
                            {{ $phase['icon'] }}
                        </span>
                        <span class="font-label-sm text-label-sm font-semibold">
                            {{ $phase['status'] }}
                        </span>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
