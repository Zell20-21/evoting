@props([
    'steps' => null
])

@php
    $defaultSteps = [
        [
            'number' => 1,
            'icon' => 'badge',
            'title' => 'Siapkan NIK KTP-el',
            'description' => 'Pastikan Anda memiliki NIK 16 digit yang sah dan berdomisili resmi di Kabupaten Bogor sesuai dokumen Kependudukan.',
            'category' => 'Tahap Persiapan',
        ],
        [
            'number' => 2,
            'icon' => 'manage_search',
            'title' => 'Cek Status Suara',
            'description' => 'Masukkan NIK pada widget pelacakan sistem ini untuk memverifikasi hak suara Anda aktif dan belum digunakan oleh siapapun.',
            'category' => 'Tahap Verifikasi',
        ],
        [
            'number' => 3,
            'icon' => 'touch_app',
            'title' => 'Ikuti Arahan Bilik',
            'description' => 'Akses bilik pemilihan resmi atau tautan validasi terverifikasi dari panitia TPS/desa. Pilih calon sesuai hati nurani Anda.',
            'category' => 'Tahap Pencoblosan',
        ],
        [
            'number' => 4,
            'icon' => 'verified_user',
            'title' => 'Konfirmasi Pilihan',
            'description' => 'Klik tombol simpan pilihan Anda. Status NIK otomatis beralih menjadi "Sudah Memilih" dan struk audit digital diterbitkan.',
            'category' => 'Tahap Finalisasi',
        ],
    ];

    $guideSteps = $steps ?? $defaultSteps;
@endphp

<!-- SECTION CARA MEMILIH (F5 - #cara-memilih) -->
<section id="cara-memilih" class="w-full bg-surface-container-low py-space-xl" aria-labelledby="cara-memilih-heading">
    <div class="max-w-7xl mx-auto px-margin-mobile lg:px-margin">
        <!-- Section Super-Title & Header -->
        <div class="flex flex-col items-center text-center gap-space-xs mb-space-xl">
            <span class="px-2.5 py-1 rounded bg-error-container text-on-error-container font-label-badge text-label-badge uppercase tracking-wider">
                PANDUAN PEMILIH
            </span>
            <h2 id="cara-memilih-heading" class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-surface font-bold tracking-tight">
                4 Langkah Mudah Menggunakan Hak Suara
            </h2>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-xl">
                Tata cara pemungutan suara elektronik tanpa ribet, aman, langsung dari perangkat atau anjungan TPS.
            </p>
        </div>

        <!-- 4-Step Visual Voting Instructions Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter">
            @foreach($guideSteps as $step)
                <div class="bg-surface-container-lowest p-6 rounded-xl shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
                    <div class="flex flex-col gap-space-sm">
                        <!-- Step Circular Badge Number -->
                        <div class="w-12 h-12 rounded-full bg-primary-container text-on-primary flex items-center justify-center font-headline-sm text-headline-sm font-bold shadow-xs">
                            {{ $step['number'] }}
                        </div>

                        <!-- Step Icon Box -->
                        <div class="w-10 h-10 rounded bg-primary-fixed flex items-center justify-center text-primary mt-2">
                            <span class="material-symbols-outlined text-headline-sm" aria-hidden="true">
                                {{ $step['icon'] }}
                            </span>
                        </div>

                        <!-- Step Title & Description -->
                        <h3 class="font-title-md text-title-md text-on-surface font-bold">
                            {{ $step['title'] }}
                        </h3>
                        <p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
                            {{ $step['description'] }}
                        </p>
                    </div>

                    <!-- Step Category Footer -->
                    <div class="mt-6 pt-4 text-outline font-label-sm text-label-sm border-t border-outline-variant/30 font-medium">
                        {{ $step['category'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
