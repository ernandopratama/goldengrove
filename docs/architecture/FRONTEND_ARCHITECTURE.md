# Frontend Architecture — Goldengrove

> **Status dokumen:** Draft v0.5 · **Terakhir diperbarui:** 2026-11-20 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Inventaris UI lama (as-is, dari source `.html` dan pengamatan web app 14-11-2026) dan rancangan UI baru (`PLANNED`). **Teknologi frontend diputuskan: Blade + Livewire (D-024).**

## 1. UI lama (as-is)

Semua halaman memakai vanilla JS + `google.script.run`, tema gelap/terang disimpan di `localStorage`, font dari Google Fonts.

| Halaman | Perilaku yang diamati / di source |
|---|---|
| `App.html` — Control Center | Splash "menyambung ke CMS". Beranda: 4 kartu menu (Daily Operations, TV Mode, Community Dashboard, Input Sesi) + 6 KPI (sesi hari ini, court kosong, sesi tersisa, total community, active players, perlu follow-up). Header: jumlah sesi/player, waktu muat, tombol Refresh, toggle tema. Muat ulang otomatis tiap 120 detik (kecuali di view community). |
| — Daily Operations | Kartu live per court (Available / Booked / Tutup, sesi berjalan, sesi berikutnya). Tab Harian / Mingguan / Bulanan. Grid jam (06–21) × court, baris jam sekarang tersorot. KPI: total sesi, peserta, court-jam, utilisasi, coaching, academy, sewa court. Legenda warna court dan jenis sesi. Klik blok → panel ubah status sesi, ball boy, reminder WhatsApp. |
| — Community Dashboard | KPI status (Active, Returning, New 30 hari, Inactive, Dormant, total aktivitas, identification %). Bar komposisi. Tabel player dengan pencarian, status pill, link wa.me. Nama dimasukkan ke `innerHTML` tanpa escape (SEC-03). |
| `InputForm.html` (`?input=1`) | Form mobile: tanggal, jam mulai/selesai (hitung durasi), chip multi-court, kelas, coach, Peserta 1–4 dengan autocomplete + nomor WA baru, saklar ball boy, status sesi, status bayar, metode, diskon court, paket, catatan. Cek bentrok → bisa disimpan paksa dengan menekan lagi. Setelah simpan: kartu tiket (rincian, total, rekening, kode booking), tombol WhatsApp, Simpan Gambar (canvas), Bagikan (`navigator.share`). Riwayat 5 booking terakhir dan sisa kapasitas baris. |
| `Invoice.html` (`?invoice=1`) | Kotak cari kode booking; tanpa kode menampilkan 25 booking terakhir (SEC-02). Tiket bergaya karcis (canvas), cetak (`window.print`), simpan gambar, bagikan. Membaca parameter lewat `google.script.url.getLocation`. |
| `TV.html` (`?tv=1`) | Layar besar: jam (tick 1 detik), ketersediaan court, rotasi panel tiap 15 detik, muat ulang tiap 60 detik. Menampilkan nama peserta (SEC-08). |
| `Jadwal.html` | Versi lama jadwal; tidak dilayani `doGet`. Tidak dibawa. |

Kelebihan yang perlu dipertahankan: input cepat dari HP, grid court × jam, kartu live court, tiket bergambar untuk WhatsApp, tema gelap.

## 2. Teknologi — diputuskan (D-024)

**Blade + Livewire** (OQ-12 selesai). Rincian pendukung:

| Aspek | Keterangan |
|---|---|
| Interaksi ringan | Alpine.js yang menyertai Livewire dipakai untuk interaksi lokal (asumsi, bagian dari paket Livewire). |
| Real-time ringan | `wire:poll` untuk refresh grid jadwal dan layar TV. |
| CSS | Tailwind CSS dengan token `--gg-*` dari [DESIGN_SYSTEM](../frontend/DESIGN_SYSTEM.md), build via Vite — **diputuskan D-037**. |
| Ikon dan font | Ikon Lucide sebagai komponen Blade (D-038); font di-host sendiri (D-039). |
| Galeri komponen | `/dev/components`, hanya `APP_ENV=local` (D-041). |
| Navigasi | Desktop: navbar atas dengan item utama berbentuk pil dan panel "Lainnya" (D-054). HP admin: bottom nav Hari ini, Jadwal, + Booking, Approval, Lainnya (D-042). Item disaring permission. |
| Refresh | Grid jadwal 120 detik, layar TV 60 detik, `wire:poll.visible` (D-044). |
| Grid jadwal kaya (klik slot) | Komponen Livewire + Alpine; bila drag-and-drop dibutuhkan, dinilai terpisah. |
| Larangan | Tanpa library UI yang meniru produk lain (D-005). |

Opsi Inertia + Vue/React tidak dipilih.

## 3. Peta halaman — `PLANNED`

| Halaman | Modul | Prioritas | Catatan UI |
|---|---|---|---|
| Halaman publik ringkas | — | P0 | Logo, tagline, tombol Booking dan Masuk, tanpa harga (D-040). |
| Login, lupa password | M01 | P0 | — |
| Beranda / Hari ini | M04, M09 | P0 | KPI hari ini, kartu live court, tagihan belum lunas, reminder belum dikirim. |
| Jadwal (grid court × jam) harian/mingguan/bulanan | M04 | P0 | Klik slot kosong → form booking terisi court & jam; klik blok → panel detail sesi. |
| Form booking | M04, M07 | P0 | **Mobile-first**, satu kolom, chip court, autocomplete pemain, ringkasan harga langsung. |
| Detail booking & invoice | M07 | P0 | Rincian, pembayaran (DP/pelunasan), cetak/PDF/gambar, bagikan WA. |
| Pemain (daftar, detail, merge) | M05 | P0 | Status keaktifan, riwayat, tombol WhatsApp. |
| Dashboard komunitas | M05 | P0 | KPI retensi, kualitas identifikasi. |
| Academy & paket | M06 | P1 | Pendaftaran bulanan, kuota, sisa. |
| Komisi | M08 | wajib go-live menurut A-015 (asumsi) | Rekap periode, tutup periode, slip; halaman kelola aturan komisi (D-022). |
| Promo & voucher | M17 | menunggu OQ-25/OQ-34 | CRUD promo dan voucher oleh admin berizin (D-021). |
| Role & permission | M02 | P0 | Matriks role × permission yang dapat diedit **hanya oleh Superadmin** (D-032, FR-96). |
| Kompetisi | M16 | Coming soon | Menu tampil sebagai label "Coming soon", tanpa halaman fungsi (D-026). |
| Laporan | M09 | wajib go-live menurut A-015 (asumsi) | Omzet, okupansi heatmap, per coach/kelas/court, ekspor. |
| Layar TV | M10 | wajib go-live menurut A-015 (asumsi) | 16:9, layar penuh, tanpa interaksi. Menampilkan **nama dan inisial** pemain (D-029, format A-014); hanya lewat tautan bertoken. |
| Reminder | M11 | wajib go-live menurut A-015 (asumsi) | Daftar sesi besok/hari ini + status reminder; tombol wa.me untuk pelanggan dan untuk **coach** (D-019, D-023). |
| Master data | M03 | P0 | CRUD per master, tanggal berlaku. |
| Pengguna, pengaturan, activity log | M02, M13, M12 | P0 | Hanya role dengan permission terkait (seed: Superadmin; D-032). |
| Import & rekonsiliasi | M14 | P0 | Hanya role dengan permission terkait; satu kali saat migrasi, data November 2026 (D-016, D-033). |
| Antrean approval booking | M04, M07 | menunggu OQ-25/OQ-29 | Daftar booking menunggu approval, pratinjau bukti bayar, tombol **Approve** dan **Tolak** (alasan wajib). Hanya role dengan permission approval (D-032; pemisahan tugas OQ-35). |

### 3a. Halaman pelanggan (self-booking, D-014) — `PLANNED`

Prioritas rilis menunggu OQ-25 dan OQ-29. Semua halaman **mobile-first** (360 px) karena pelanggan memakai HP.

| Halaman | FR | Catatan UI |
|---|---|---|
| Daftar / masuk pelanggan | FR-77 | Cara pendaftaran menunggu OQ-29. |
| Pilih jadwal | FR-78 | Navigator tanggal mingguan, slot kosong saja; tanpa nama pemain lain (SEC-08). |
| Ajukan booking | FR-79 | Pilih court, jam, layanan yang diizinkan; ringkasan harga dari server; layanan yang boleh dipesan sendiri menunggu OQ-29. |
| Unggah bukti bayar | FR-80 | Pilih/ambil foto atau PDF; pratinjau; batas ukuran dan format ditampilkan; booking tidak bisa diajukan tanpa bukti. |
| Status booking | FR-83 | Menunggu approval / disetujui / ditolak (dengan alasan) / kedaluwarsa / dibatalkan; tombol ubah/batal aktif hanya sebelum batas H-1 (BR-100). |
| Invoice saya | FR-76 | Hanya milik pelanggan yang login atau lewat tautan bertanda tangan. |

Pesan kesalahan tidak boleh membocorkan keberadaan booking atau akun orang lain.

## 3b. Struktur komponen (D-046) — fondasi `IMPLEMENTED` 19-11-2026

| Lapisan | Lokasi | Catatan |
|---|---|---|
| Token | `resources/css/tokens.css`, dipetakan di `resources/css/app.css` (`@theme inline`) | Satu sumber nilai; varian `dark:` mengikuti `data-theme`. |
| Gaya komponen | `resources/css/components.css` | Dialog, toast, kontrol form, strip court. |
| Layout dasar | `resources/views/components/layouts/base.blade.php` | `<html lang>` dari locale, skrip tema sebelum paint, wadah toast `aria-live`. Prop `theme` mengunci tema (mis. layar TV). |
| Komponen primitif | `resources/views/components/ui/*` (`x-ui.*`) | Blade anonim, tanpa state server. |
| Komponen domain | `resources/views/components/schedule/*` | Blok sesi, kartu live court. |
| Status | `app/Domain/*/Enums/*` mengimplementasikan `App\Support\Ui\HasBadge` | Label dari `lang/*/status.php`, tone semantik, ikon. |
| Bahasa | `lang/id`, `lang/en`; middleware `App\Http\Middleware\SetLocale` | Urutan: `?lang=`, lalu session, lalu `APP_LOCALE`; hanya nilai di `app.supported_locales`. |
| Perilaku JS | `resources/js/app.js` | Tema, dialog, toast, saklar tampil/sembunyi (`data-reveal`), ringkasan form booking; tanpa dependency. Livewire/Alpine hanya di halaman yang memakai komponen Livewire. |
| Shell admin | `resources/views/components/layouts/app.blade.php` | Navbar atas ≥ lg (D-054), bottom nav < lg (D-042), panel "Lainnya" (drawer kanan di desktop, sheet di HP), skip link, safe-area iOS. |
| Halaman internal | `/dev/*` (`EnsureLocalEnvironment`, tanpa session/cookie) | Galeri komponen dan prototipe layar dengan `App\Support\Demo\ScheduleFixture` (data fiktif). Diganti layar Livewire terhubung data saat modulnya dibangun. |

## 4. Aturan frontend — `PLANNED`

- Semua data dari server di-escape (default Blade `{{ }}`); `{!! !!}` dilarang untuk data pengguna.
- Tidak ada logika harga/komisi di browser; angka selalu dari server (ringkasan harga di form memanggil server).
- State preferensi (tema, tab terakhir) boleh di `localStorage`; data bisnis tidak.
- Tidak ada halaman data yang bisa di-embed lintas situs (menutup SEC-05).
- Unggah bukti bayar: validasi tipe/ukuran di klien hanya untuk kenyamanan; keputusan akhir selalu di server. Pratinjau bukti untuk admin diambil dari route terotorisasi, bukan URL langsung.
- **Bilingual (D-031, NFR-07):** semua teks antarmuka lewat file terjemahan Laravel (`lang/id`, `lang/en`), tanpa string tertanam di Blade/Livewire; bahasa default Indonesia (`APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`); pemilih bahasa di header dan profil pengguna; format angka/tanggal mengikuti locale. Desain harus menampung teks Inggris yang lebih panjang.
- Menu dan tombol disembunyikan bila pengguna tidak memiliki permission, tetapi keputusan akhir selalu di server.

## 5. Riwayat versi

### v0.4 — 2026-11-19
- §3b struktur komponen (fondasi Tahap B), shell admin, halaman internal /dev.
- D-037 s.d. D-046: Tailwind, ikon Lucide, font self-host, halaman publik ringkas, galeri komponen lokal, bottom nav admin HP, interval refresh.

### v0.3 — 2026-11-16
- D-024 Blade + Livewire diputuskan (§2 diganti); halaman role/permission, promo/voucher, komisi, "Coming soon"; TV nama + inisial; bilingual; coach tanpa akun.

### v0.2 — 2026-11-16
- Menambah halaman pelanggan (§3a) dan antrean approval (D-014); peran halaman admin mengikuti D-013 dan D-032.

### v0.1 — 2026-11-14
- Draft awal.
