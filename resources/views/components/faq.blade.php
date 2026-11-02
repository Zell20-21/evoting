<!-- SECTION FAQ & HELPDESK (id="faq") -->
<section id="faq" class="w-full bg-surface-container-low py-space-xl">
    <div class="max-w-4xl mx-auto px-margin-mobile lg:px-margin">
        <!-- Section Super-Title & Header -->
        <div class="flex flex-col items-center text-center gap-space-xs mb-space-xl">
            <span class="px-2.5 py-1 rounded bg-error-container text-on-error-container font-label-badge text-label-badge uppercase tracking-wider font-bold">
                PERTANYAAN UMUM
            </span>
            <h2 class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-surface font-bold tracking-tight">
                Tanya Jawab Seputar E-Voting
            </h2>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-xl">
                Informasi penting dan panduan praktis mengatasi kendala teknis pemilihan suara digital.
            </p>
        </div>

        <!-- Accordion Bersih 4 Item -->
        <div id="accordionFaq" class="flex flex-col gap-space-sm">
            <!-- Item 1: Syarat Akun Pemilih -->
            <div class="faq-item accordion-item bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden transition-all border border-outline-variant/40">
                <button type="button" 
                        class="w-full p-6 text-left flex items-center justify-between gap-space-md focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container" 
                        onclick="window.toggleFaq(this)" 
                        aria-expanded="false" 
                        aria-controls="faq-ans-1">
                    <span class="font-title-md text-title-md text-on-surface font-bold">
                        Apakah saya harus mendaftar akun terlebih dahulu untuk memilih?
                    </span>
                    <span class="material-symbols-outlined text-outline text-headline-sm transform transition-transform duration-200 faq-icon" aria-hidden="true">
                        expand_more
                    </span>
                </button>
                <div id="faq-ans-1" class="faq-content hidden px-6 pb-6 text-on-surface-variant font-body-md text-body-md leading-relaxed border-t border-outline-variant/20 pt-4">
                    Tidak. Pemilih tidak perlu membuat akun atau mendaftar password. Cukup gunakan NIK KTP-el resmi yang sudah terdaftar dalam DPT Kabupaten Bogor. Sistem akan otomatis memverifikasi kependudukan Anda secara langsung.
                </div>
            </div>

            <!-- Item 2: NIK Tidak Ditemukan -->
            <div class="faq-item accordion-item bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden transition-all border border-outline-variant/40">
                <button type="button" 
                        class="w-full p-6 text-left flex items-center justify-between gap-space-md focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container" 
                        onclick="window.toggleFaq(this)" 
                        aria-expanded="false" 
                        aria-controls="faq-ans-2">
                    <span class="font-title-md text-title-md text-on-surface font-bold">
                        Bagaimana jika NIK saya tidak ditemukan di sistem?
                    </span>
                    <span class="material-symbols-outlined text-outline text-headline-sm transform transition-transform duration-200 faq-icon" aria-hidden="true">
                        expand_more
                    </span>
                </button>
                <div id="faq-ans-2" class="faq-content hidden px-6 pb-6 text-on-surface-variant font-body-md text-body-md leading-relaxed border-t border-outline-variant/20 pt-4">
                    Jika NIK tidak ditemukan, pastikan 16 digit nomor telah benar sesuai KTP elektronik Anda. Bila masih tidak terdaftar, segera laporkan ke Panitia Pemilihan Kecamatan (PPK) atau posko verifikasi DPT terdekat untuk proses pencocokan data kependudukan.
                </div>
            </div>

            <!-- Item 3: Satu Perangkat Banyak Pemilih -->
            <div class="faq-item accordion-item bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden transition-all border border-outline-variant/40">
                <button type="button" 
                        class="w-full p-6 text-left flex items-center justify-between gap-space-md focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container" 
                        onclick="window.toggleFaq(this)" 
                        aria-expanded="false" 
                        aria-controls="faq-ans-3">
                    <span class="font-title-md text-title-md text-on-surface font-bold">
                        Apakah satu perangkat komputer/ponsel bisa dipakai oleh lebih dari satu pemilih?
                    </span>
                    <span class="material-symbols-outlined text-outline text-headline-sm transform transition-transform duration-200 faq-icon" aria-hidden="true">
                        expand_more
                    </span>
                </button>
                <div id="faq-ans-3" class="faq-content hidden px-6 pb-6 text-on-surface-variant font-body-md text-body-md leading-relaxed border-t border-outline-variant/20 pt-4">
                    Sistem mencatat IP perangkat dan sesi pemungutan untuk mencegah kecurangan. Jika dalam satu keluarga menggunakan perangkat yang sama, sistem memiliki jeda verifikasi khusus atau sangat disarankan menggunakan bilik anjungan resmi di TPS masing-masing.
                </div>
            </div>

            <!-- Item 4: Mengubah Pilihan -->
            <div class="faq-item accordion-item bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden transition-all border border-outline-variant/40">
                <button type="button" 
                        class="w-full p-6 text-left flex items-center justify-between gap-space-md focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-container" 
                        onclick="window.toggleFaq(this)" 
                        aria-expanded="false" 
                        aria-controls="faq-ans-4">
                    <span class="font-title-md text-title-md text-on-surface font-bold">
                        Bisakah saya mengubah pilihan setelah menekan tombol konfirmasi?
                    </span>
                    <span class="material-symbols-outlined text-outline text-headline-sm transform transition-transform duration-200 faq-icon" aria-hidden="true">
                        expand_more
                    </span>
                </button>
                <div id="faq-ans-4" class="faq-content hidden px-6 pb-6 text-on-surface-variant font-body-md text-body-md leading-relaxed border-t border-outline-variant/20 pt-4">
                    Tidak. Setelah tombol konfirmasi ditekan dan status berubah menjadi "Sudah Memilih", pilihan suara Anda bersifat final dan terkunci permanen ke basis data enkripsi demi asas kepastian hukum pemilu.
                </div>
            </div>
        </div>

        <!-- Banner Bantuan 24/7 Call Center & Helpdesk -->
        <div class="mt-space-xl p-6 rounded-xl bg-primary-container text-on-primary flex flex-col sm:flex-row items-center justify-between gap-space-md shadow-md">
            <div class="flex items-center gap-space-sm text-center sm:text-left">
                <span class="w-12 h-12 rounded-full bg-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-headline-sm text-secondary-fixed" aria-hidden="true">
                        support_agent
                    </span>
                </span>
                <div class="flex flex-col">
                    <span class="font-title-md text-title-md font-bold text-on-primary">
                        Butuh Bantuan Teknis?
                    </span>
                    <p class="font-body-sm text-body-sm text-primary-fixed-dim leading-snug">
                        Hubungi Call Center E-Voting Kabupaten Bogor di <strong class="text-on-primary font-bold">1500-xxx</strong> atau <strong class="text-on-primary font-bold">(021) 8754536</strong>, atau posko Diskominfo di Tegar Beriman.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="mailto:evoting@bogorkab.go.id" 
                   class="px-5 py-2.5 rounded bg-surface-container-lowest text-primary font-label-md text-label-md hover:bg-surface-container transition-colors shadow-sm font-semibold inline-flex items-center gap-2">
                    <span class="material-symbols-outlined text-body-md" aria-hidden="true">mail</span>
                    <span>Hubungi Helpdesk</span>
                </a>
                <a href="https://wa.me/628118754536" 
                   target="_blank" 
                   rel="noopener noreferrer" 
                   class="px-4 py-2.5 rounded border border-primary-fixed/40 text-on-primary font-label-md text-label-md hover:bg-primary transition-colors shadow-sm font-medium inline-flex items-center gap-2">
                    <span class="material-symbols-outlined text-body-md" aria-hidden="true">chat</span>
                    <span>WhatsApp</span>
                </a>
            </div>
        </div>
    </div>
</section>

<script>
    if (typeof window.toggleFaq === 'undefined') {
        window.toggleFaq = function(btn) {
            const item = btn.closest('.faq-item');
            if (!item) return;
            const content = item.querySelector('.faq-content');
            const icon = item.querySelector('.faq-icon');
            const isExpanded = btn.getAttribute('aria-expanded') === 'true';

            // Close all sibling faq items
            document.querySelectorAll('.faq-item').forEach(function(el) {
                const elBtn = el.querySelector('button');
                const elContent = el.querySelector('.faq-content');
                const elIcon = el.querySelector('.faq-icon');
                if (elContent) elContent.classList.add('hidden');
                if (elIcon) elIcon.classList.remove('rotate-180');
                if (elBtn) elBtn.setAttribute('aria-expanded', 'false');
                el.classList.remove('ring-1', 'ring-primary-container');
            });

            // Toggle active item
            if (!isExpanded) {
                if (content) content.classList.remove('hidden');
                if (icon) icon.classList.add('rotate-180');
                btn.setAttribute('aria-expanded', 'true');
                item.classList.add('ring-1', 'ring-primary-container');
            }
        };
    }
</script>
