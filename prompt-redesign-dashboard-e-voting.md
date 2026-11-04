# Prompt redesign dashboard admin E-Voting Bogor — siap tempel ke OpenCode

> Cara pakai: di OpenCode, load skill `frontend-design` dulu, lalu tempel seluruh prompt ini
> di pesan yang sama. Jangan panggil skill tanpa tugas — nanti dia cuma inspect repo
> dan balik nanya mau bikin apa.
>
> Opsional tapi disarankan: simpan gambar referensi Snow dashboard ke folder proyek
> Laravel sebagai `docs/desain-referensi.png`, lalu biarkan baris referensi di bawah
> tetap ada. Kalau modelnya bisa baca gambar, itu jadi bonus. Kalau tidak, deskripsi
> di bawah ini sudah cukup lengkap untuk dikerjakan.

---

Pakai skill frontend-design untuk tugas ini.

REDESIGN HANYA TAMPILAN halaman `admin/dashboard` (E-Voting Bogor).
JANGAN ubah route, controller, query/data, logika, dan JANGAN ubah isi/konten,
label, maupun urutan menu. Yang diubah hanya desain visualnya saja.

Konten yang WAJIB dipertahankan apa adanya:
- Sidebar: E-Voting Bogor / SUPER ADMIN, Dashboard Overview, Fase Pemilihan,
  Manajemen Kandidat, Wilayah & TPS, DPT & Pemilih, Rekapitulasi Suara,
  Audit Log, Super Admin Bogor, Keluar Konsol, tombol Portal Publik.
- Header: Konsol Admin / RINGKASAN EKSEKUTIF, status SERVER KPUD AKTIF.
- Hero: "Pusat Kendali Pemilihan", deskripsi kendali siklus pemilihan,
  verifikasi DPT, dan integritas rekapitulasi; panel kanan FASE AKTIF: Draft,
  TABULASI PUBLIK: TERTUTUP, tombol KELOLA FASE PEMILIHAN.
- Siklus pemilihan 4 fase: 01 Draft Persiapan (SEDANG BERJALAN),
  02 Berlangsung, 03 Selesai, 04 Hasil Diumumkan, semua dengan
  deskripsi dan statusnya masing-masing.
- Blok bawah: DAFTAR PEMILIH TETAP (01 / DPT) dan TEMPAT PEMUNGUTAN SUARA (02 / TPS).
- Semua teks tetap Bahasa Indonesia seperti sekarang. Jangan menambah data dummy,
  angka baru, grafik baru, atau menu baru.

MASALAH DESAIN SEKARANG (yang harus hilang):
- Terlihat seperti website press release/editorial, bukan konsol admin:
  background krem pucat, heading serif raksasa, garis tipis 1px di mana-mana,
  whitespace terlalu lega, dan kartu tanpa isi warna yang solid.
- Hierarki lemah: angka dan status tidak bisa dipindai sekilas.

REFERENSI VISUAL (acuan gaya, BUKAN untuk dicopy isinya):
- File `docs/desain-referensi.png` (dashboard template Snow: Tailwind + Laravel + PHP).
- Ambil dari referensi ini: densitasnya, kartu-kartu solidnya, dan rasa
  "aplikasi"-nya. JANGAN ambil kontennya (Views, Visits, New Users, Traffic by
  Website/Location/Device, Notifications, Activities, Contacts milik Snow
  tidak boleh muncul di dashboard ini).
- Referensi itu punya dua sisi (terang dan gelap). Untuk dashboard ini pakai
  pendekatan: sidebar gelap solid + area konten terang solid, bukan krem editorial.

PALETTE & TOKEN (pakai persis ini, jangan cari palette lain):
- Background konten: `#EEF1F5` (abu terang solid, bukan krem).
- Sidebar: `#101418` solid, teks menu `#CBD5E1`, menu aktif blok solid
  maroon `#7A1C2B` dengan teks putih dan radius 12px.
- Kartu: putih `#FFFFFF`, border `#E2E8F0`, radius 16px, shadow lembut.
- Heading: `#0F172A`, body: `#475569`, label kecil tracking-wide: `#64748B`.
- Primer maroon (identitas Pilkades, dipertahankan): `#7A1C2B`, hover `#5E1521`.
- Aksen emas untuk status/ikon aktif: `#C9A227`.
- Warna status solid, bukan pastel pucat: biru `#2563EB`, hijau `#059669`,
  ungu `#7C3AED`, oranye `#EA580C`.
- Satu font sans saja untuk seluruh dashboard (Inter atau font sans yang
  sudah dipakai proyek). HAPUS heading serif display raksasa di dashboard ini.

LAYOUT & KOMPONEN (wajib):
1. Sidebar tetap 260px, gelap solid, menu dikelompokkan seperti sekarang
   (MENU UTAMA / WILAYAH & PEMILIH / TABULASI & AUDIT), ikon + label jelas,
   menu aktif berupa blok warna penuh, bukan cuma garis/underline tipis.
2. Topbar putih solid dengan border bawah, bukan transparan: judul
   "Konsol Admin", breadcrumb RINGKASAN EKSEKUTIF, chip status
   SERVER KPUD AKTIF (dot hijau + teks), tombol Portal Publik outline solid.
3. Hero dipadatkan jadi header kartu putih: judul "Pusat Kendali Pemilihan"
   maksimal 30px, bold sans, bukan serif raksasa; deskripsi 14px maksimal
   2 baris; panel status kanan (FASE AKTIF, TABULASI PUBLIK) sebagai
   kartu gelap solid dengan tombol KELOLA FASE PEMILIHAN maroon solid.
4. Siklus pemilihan jadi 4 kartu putih berjajar dalam satu grid, masing-masing
   dengan nomor fase besar tebal, judul, deskripsi, dan chip status solid:
   fase berjalan = chip maroon solid teks putih, fase menunggu = chip
   abu solid teks gelap. Progress atas kartu berupa bar tebal 6px, bukan
   garis 1px.
5. Blok DPT dan TPS jadi dua kartu putih berdampingan dengan header solid,
   angka besar tebal, dan tombol aksi yang jelas — bukan area kosong
   dengan garis tipis.
6. Densitas seperti dashboard aplikasi: padding kartu 20–24px, gap grid
   16–20px, tidak ada area kosong raksasa. Semua tombol dan chip harus
   terlihat bisa diklik (fill solid atau border tegas), bukan teks polos.

LARANGAN:
- Jangan mengubah struktur data, nama file route, atau teks konten.
- Jangan pakai font serif display, background krem, atau garis 1px
  sebagai satu-satunya pembeda antar-section.
- Jangan menambah section, chart, atau statistik baru.
- Jangan mengubah tema halaman publik/landing — hanya `admin/dashboard`.

VERIFIKASI SEBELUM SELESAI:
- Cek halaman tidak error dan semua menu, teks, status, dan tombol di atas
  masih ada dan berfungsi seperti sebelumnya.
- Sebutkan file Blade/CSS yang diubah dan apa yang berubah di tiap file.
- Jika ada class Tailwind/utility yang belum tersedia di proyek, pakai
  yang sudah ada atau tambahkan via CSS proyek — jangan mengarang
  dependensi baru tanpa menyebutkannya.
