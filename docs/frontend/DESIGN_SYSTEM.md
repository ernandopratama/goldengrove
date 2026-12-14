# Design System — Goldengrove

> **Status dokumen:** Draft v0.7 · **Terakhir diperbarui:** 2026-11-20 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Arah visual dan komponen UI Goldengrove. Palet dan tipografi disetujui pemilik proyek (D-036), diturunkan dari logo Golden Grove Society; implementasi masih `PLANNED`. Implementasi teknis: Blade + Livewire, D-024 ([FRONTEND_ARCHITECTURE](../architecture/FRONTEND_ARCHITECTURE.md)).

## 1. Arah desain

- **Identitas Golden Grove Society sendiri**: hijau tua dan terakota dari logo, krem hangat, nuansa lapangan dan alam, tenang dan premium. Logo dipakai dari aset milik Golden Grove.
- **Orisinal (D-005)**: tidak memakai aset, logo, ilustrasi, tata letak khas, atau identitas visual AYO maupun produk lain. AYO hanya acuan fungsional.
- **Alat kerja, bukan brosur**: kepadatan informasi tinggi untuk admin, angka mudah dipindai, aksi utama jelas.
- **Tema terang dan gelap**, mengikuti preferensi sistem dengan toggle manual. Terang (krem) menjadi dasar untuk situs publik dan admin siang; gelap untuk layar TV dan admin malam (D-036).

## 1a. Brand resmi (D-035, D-036)

- Nama untuk pelanggan: **Golden Grove Society**. Logo penuh: `brand/logo-golden-grove-society.jpg`. Ikon (bagian atas logo): `brand/icon-golden-grove-society.png` (latar putih), `brand/icon-golden-grove-society-transparent.png` (latar transparan), dan ukuran 64/192/512 px untuk favicon dan PWA.
- Warna logo (perkiraan dari gambar, bukan nilai resmi): hijau tua `#103816`, terakota `#9D4021`, putih. **Nilai resmi menunggu panduan brand**; bila berbeda, token di §2 diperbarui tanpa mengubah komponen.
- Font asli di logo tidak diketahui. Rubik dipilih sebagai padanan terdekat yang gratis (D-036).
- Berkas logo berupa JPEG; versi vektor (SVG) dari desainer akan lebih tajam dan perlu diminta bila tersedia.

## 2. Token

Palet dan tipografi disetujui pemilik proyek (D-036). Nama token berawalan `--gg-`.

**Implementasi (19-11-2026):** semua token di bagian ini didefinisikan di `resources/css/tokens.css` (satu-satunya tempat nilai) dan dipetakan ke utilitas Tailwind di `resources/css/app.css` (`bg-surface`, `text-muted`, `text-primary`, `rounded-md`, `font-display`, `tabular`, dll.). Tema dipilih lewat atribut `data-theme="light|dark"` pada `<html>`; varian Tailwind `dark:` mengikuti atribut itu. Kontras setiap pasangan teks/latar di dua tema diuji otomatis oleh `tests/Unit/DesignTokenContrastTest.php`. Token sudah ada di kode, tetapi komponen yang memakainya masih `PLANNED`.

### 2.1 Warna dasar dan merek

| Token | Terang (default) | Gelap | Pemakaian |
|---|---|---|---|
| `--gg-bg` | `#F7F4EC` (Cream 50) | `#0E1F16` | Latar halaman |
| `--gg-surface` | `#FFFFFF` | `#15291F` | Kartu, panel, input |
| `--gg-surface-2` | `#E6EEDF` (Sage 100) | `#1D3527` | Baris terpilih, chip, bar kosong |
| `--gg-text` | `#1B2A1F` | `#E8F0E8` | Teks utama |
| `--gg-text-strong` | `#103816` (Grove 900) | `#FFFFFF` | Judul, logo gelap |
| `--gg-text-muted` | `#5B6B60` | `#9DB0A2` | Teks sekunder |
| `--gg-border` | `#DDD8CA` | `rgba(255,255,255,.10)` | Garis |
| `--gg-primary` | `#1F5A2A` (Grove 700) | `#8FBF7F` | Tombol dan aksi utama |
| `--gg-on-primary` | `#FFFFFF` | `#0E1F16` | Teks di atas primary |
| `--gg-link` | `#2E7D3C` (Grove 500) | `#8FBF7F` | Tautan |
| `--gg-accent` | `#9D4021` (Terakota 600) | `#E08A63` | Aksen, sorotan merek (bukan tombol utama, bukan status) |
| `--gg-accent-soft` | `#F4DDD3` | `#3A2118` | Latar peringatan lembut dan aksen |
| `--gg-gold` | `#D9A441` (Gold 400) | `#D9A441` | Badge dan sorotan; **hanya sebagai latar**, teks di atasnya `#103816` |

Kontras terukur (rasio): teks `#103816` di krem 11,9; putih di `#1F5A2A` 8,2; terakota di krem 6,0; `#103816` di gold 5,8; teks gelap `#E8F0E8` di `#15291F` 13,2; primary gelap `#8FBF7F` di `#15291F` 7,3. Gold sebagai warna teks di krem hanya 2,7 sehingga **dilarang**. Diukur 19-11-2026: teks gelap di `--gg-surface-2` gelap 11,4; di `--gg-accent-soft` gelap 12,8; `--gg-warning-text` di `--gg-warning-bg` gelap 6,7. Pasangan dengan margin tipis: `--gg-link` di `--gg-bg` terang 4,6.

Token tambahan: `--gg-brand-deep` (`#103816` di dua tema, panel merek gelap seperti kartu utama dasbor dan label grafik) dengan `--gg-on-brand-deep` (`#FFFFFF`), `--gg-on-gold` (`#103816`, teks di atas gold) dan `--gg-focus` (cincin fokus: `#1F5A2A` terang, `#8FBF7F` gelap; kontras ≥ 3:1 terhadap latar).

### 2.2 Warna semantik

| Token | Terang | Gelap | Makna |
|---|---|---|---|
| `--gg-success` | `#2E7D3C` | `#8FBF7F` | Lunas, Selesai, Active, Available |
| `--gg-warning-bg` / `--gg-warning-text` | `#FBEFD0` / `#6B4600` | `#3B2E10` / `#E3B04B` | DP, menunggu approval, Returning |
| `--gg-danger` | `#B3261E` | `#F2877F` | Belum Bayar, Dibatalkan, bentrok |
| `--gg-info` | `#2F6FA8` | `#7FB2E0` | Terjadwal, Baru (pemain), informasi |
| `--gg-neutral` | `#5B6B60` | `#9DB0A2` | Dormant, Tutup, data redup |

Terakota (`--gg-accent`) sengaja tidak dipakai untuk status agar tidak tertukar dengan `--gg-danger`.

### 2.3 Warna court

Nilai awal (seed master data, FR-07, bukan konstanta): Court 1 `#2F7D4B`, Court 2 `#3A75A8`, Court 3 `#7A55A3`, Court 4 `#D9A441`. Tiga yang pertama berpasangan dengan teks putih (kontras 5,1 / 4,9 / 5,7); Court 4 berpasangan dengan teks `#103816` (kontras 5,8). Pasangan warna dan teks disimpan bersama.

**Aturan:** warna court atau status **tidak boleh menjadi satu-satunya pembeda**. Selalu sertakan label teks (nama court, label status) atau ikon/pola. Sebagai strip penanda di atas latar krem, Court 4 (gold) hanya berkontras 2,0 sehingga strip-nya diberi garis tepi `#9A6A12`.

### 2.4 Tipografi (D-036)

| Token | Font | Berat | Pemakaian |
|---|---|---|---|
| `--gg-font-display` | **Rubik** | 700-800 | Judul, hero, momen merek; boleh huruf kapital seperti logo. Padanan gratis terdekat dengan huruf tebal-bulat "GOLDEN GROVE" |
| `--gg-font-ui` | **Inter** | 400-600 | Antarmuka admin dan pelanggan, formulir, tabel, invoice. Angka memakai `font-variant-numeric: tabular-nums` untuk rupiah dan jam |
| `--gg-font-script` | **Yellowtail** | 400 | Hanya tagline "Society" dan sertifikat; tidak untuk antarmuka |

Aturan: ukuran dasar 16 px; kolom input minimal 16 px (cegah zoom iOS); skala rem 0.75 · 0.875 · 1 · 1.125 · 1.25 · 1.5 · 2 · 3 (angka KPI besar dan TV). Font di-host sendiri (D-039) lewat paket npm `@fontsource-variable/inter`, `@fontsource-variable/rubik` (SIL Open Font License 1.1) dan `@fontsource/yellowtail` (Apache License 2.0; terverifikasi 2026-11-19). Teks Inggris bisa lebih panjang (D-031): judul Rubik tidak boleh terpotong.

### 2.5 Spasi, radius, bayangan

| Token | Nilai |
|---|---|
| Spasi | skala 4 px: 4, 8, 12, 16, 24, 32, 48 |
| Radius | `sm` 6 px (pill/badge), `md` 10 px (input, tombol), `lg` 16 px (kartu), `xl` 24 px (kartu menu, tiket) |
| Bayangan | minimal; di tema gelap pakai border, bukan bayangan |

Spasi memakai skala bawaan Tailwind (kelipatan 4 px). Skala teks memakai bawaan Tailwind; ukuran 2 rem tidak ada di skala bawaan (`text-3xl` = 1,875 rem) dan dipakai lewat nilai eksplisit bila perlu.

### 2.6 Gerak (D-046)

Diturunkan dari emil-design-eng (Animation Decision Framework) dan ui-ux-pro-max (`duration-timing`, `reduced-motion`). Hanya `transform` dan `opacity` yang dianimasikan; `ease-in` tidak dipakai.

| Token | Nilai | Pemakaian |
|---|---|---|
| `--gg-ease-out` | `cubic-bezier(0.23, 1, 0.32, 1)` | Elemen masuk/keluar, tekan tombol |
| `--gg-ease-in-out` | `cubic-bezier(0.77, 0, 0.175, 1)` | Perpindahan di layar |
| `--gg-ease-drawer` | `cubic-bezier(0.32, 0.72, 0, 1)` | Panel samping, bottom sheet |
| `--gg-dur-press` | 160 ms | Umpan balik tekan |
| `--gg-dur-ui` | 200 ms | Modal, toast, popover |
| `--gg-dur-panel` | 240 ms | Panel samping masuk |
| `--gg-dur-exit` | 150 ms | Keluar (lebih cepat dari masuk) |
| `--gg-press-scale` / `--gg-enter-scale` / `--gg-enter-shift` | 0,97 / 0,95 / 8 px | Menjadi 1 / 1 / 0 saat `prefers-reduced-motion: reduce` |

**Tanpa animasi:** grid jadwal, tab harian/mingguan, filter, pemilih bahasa, aksi keyboard, status live court, jam TV.

### 2.7 Lapisan dan target sentuh

| Token | Nilai |
|---|---|
| `--gg-z-sticky` / `dropdown` / `drawer` / `modal` / `toast` | 10 / 20 / 30 / 40 / 50 |
| `--gg-touch` | 44 px (target sentuh minimal) |

## 3. Komponen

**Pustaka komponen dasar — `IMPLEMENTED` (19-11-2026).** Semua keadaan terlihat di galeri `/dev/components` (hanya `APP_ENV=local`, D-041); diuji di `tests/Feature/ComponentGalleryTest.php` dan `tests/Unit/StatusBadgeTest.php`.

| Komponen | File (di `resources/views/components/` kecuali disebut lain) |
|---|---|
| Tombol: primary, secondary, ghost, danger; nonaktif, memuat | `ui/button.blade.php` |
| Badge, badge status sesi/bayar/approval/pemain/court | `ui/badge.blade.php`, `ui/status-badge.blade.php`; enum `app/Domain/*/Enums/*` mengimplementasikan `App\Support\Ui\HasBadge` (label + tone + ikon) |
| Kartu KPI | `ui/kpi-card.blade.php` |
| Blok sesi, kartu live court | `schedule/session-block.blade.php`, `schedule/court-live-card.blade.php` |
| Field, input, select, saklar | `ui/field`, `ui/input`, `ui/select`, `ui/switch` |
| Kerangka tabel data, keadaan kosong, skeleton | `ui/table`, `ui/empty-state`, `ui/skeleton` |
| Modal (`<dialog>` bawaan: fokus terjebak, Esc menutup): di tengah layar, latar tertutup penuh, animasi masuk naik + skala, bottom sheet di HP untuk varian `drawer`; panel samping kanan hanya varian `side` ("Lainnya") | `ui/dialog.blade.php` |
| Toast: sukses hilang setelah 4 detik dan berhenti saat tab tersembunyi; galat tetap tampil | `resources/js/app.js`, wadah di `layouts/base.blade.php` |
| Pemilih bahasa, ganti tema, label "Coming soon", ikon Lucide | `ui/lang-switch`, `ui/theme-toggle`, `ui/coming-soon`, `ui/icon` |
| Chip pilihan (radio/checkbox), textarea | `ui/chip`, `ui/textarea` |
| Catatan prototipe (rujukan BR/FR/OQ, garis putus-putus, dipisah dari teks pengguna) | `ui/prototype-note` |
| Warna court di atribut style selalu lewat validasi hex (fallback netral) | `App\Support\Ui\CourtColor` |
| Shell area admin: navbar atas desktop (D-054), judul halaman besar di desktop, bilah atas + bottom nav HP + panel "Lainnya" (D-042) | `layouts/app.blade.php`, `app/nav-item`, `app/tab-item` |
| Label tab court (ikon lapangan + nomor) | `schedule/court-tab-label.blade.php` |

**Prototipe layar Tahap C** (data fixture palsu, hanya `APP_ENV=local`, tidak menyimpan): grid jadwal harian/mingguan dengan panel ubah status sesi (`/dev/screens/schedule`), form booking mobile (`/dev/screens/booking/create`), daftar booking (`/dev/screens/bookings`: kartu < 1280 px, tabel ≥ 1280 px), detail booking dengan catat pembayaran dan konfirmasi pembatalan, tiket/invoice bergaya karcis (selalu tema terang, cetak satu halaman A5; isinya komponen `x-booking.ticket` yang dipakai bersama invoice admin dan, untuk pelanggan, tiket di `/dev/screens/portal/tiket/{kode}` serta invoice dengan riwayat pembayaran di `/dev/screens/portal/invoice/{kode}`); layar Ubah jadwal pelanggan (`/portal/ubah/{kode}`: pilih tanggal, court, dan jam kosong dengan durasi tetap, ringkasan sebelum dan sesudah, terkunci setelah batas H-1), antrean approval self-booking (`/dev/screens/approvals`: tab Menunggu/Disetujui/Ditolak dengan hitungan, daftar + pratinjau bukti, penanda bukti duplikat dan slot bentrok, Setujui terpisah dari Tolak yang wajib alasan; tab keputusan hanya baca), dan beranda "Hari ini" (`/dev/screens/today`: KPI, kartu live court, grafik sesi per jam dengan tabel alternatif, sesi berikutnya, tagihan belum lunas, reminder besok), portal pelanggan (`/dev/screens/portal*`: shell pelanggan terpisah dari admin, layar Masuk dan Daftar pelanggan tanpa tab menu (`/portal/masuk`, `/portal/daftar`; pesan galat generik, batas percobaan, tampilkan password, hanya nama dan WhatsApp), pilih jadwal dengan navigator 7 hari dan jam kosong saja tanpa nama pemain lain, ajukan booking dengan unggah bukti bayar dan tombol ajukan sticky yang aktif hanya bila bukti dipilih, booking saya dengan panduan per status approval dan batas H-1), serta layar TV (`/dev/screens/tv`: 16:9, tema gelap terkunci, rem diskalakan dari viewport, kartu Court 1–4 (status, sesi berjalan dengan bar progres, "Siap dimainkan" bila kosong, ringkasan "N court dipakai · M siap" di header), daftar "Jadwal berikutnya" 5 baris per halaman berotasi tiap 15 detik tanpa animasi, nama format A-014 lewat `App\Domain\Display\TvName`, tanpa nomor WA atau status bayar). Semuanya **bukan fitur**: modul M04/M07/M09/M10 dan portal self-booking tetap `PLANNED` sampai gate OQ selesai.

**Grafik (skill dataviz):** satu seri = satu hue (`--gg-primary`), batang tipis dengan ujung atas membulat 4 px menempel ke baseline, grid samar, tanpa legenda (judul menamai seri), tooltip per batang, tabel alternatif. Grafik dibuat dengan HTML/CSS agar ukuran teks tetap nyata di HP (SVG dengan viewBox mengecilkan label sampai tidak terbaca). Grafik multi-seri wajib lolos `validate_palette.js` sebelum dipakai.

Komponen yang dibangun bersama layarnya (Tahap C) tetap `PLANNED`: versi terhubung data dari semua prototipe di atas; gambar tiket untuk WhatsApp (cara pembuatan belum diputuskan); unggah bukti bayar versi terhubung server (batas ukuran OQ-29, validasi SR-31), layar TV versi Livewire bertoken (SR-06a, `wire:poll.visible` D-044), matriks role × permission, kartu promo/voucher.

Spesifikasi komponen (acuan):

| Komponen | Isi | Aturan |
|---|---|---|
| **Blok sesi (grid)** | Nama Peserta 1 (+N), jenis kelas ringkas, coach, jam selesai; strip warna court; ikon/pola pembeda sewa / coaching / academy. | Tinggi sebanding durasi. Status Dibatalkan tampil redup + label. Klik membuka panel detail. |
| **Grid jadwal** | Kolom court, baris jam 06:00–22:00, baris jam sekarang disorot. | Sticky header court dan kolom jam; scroll horizontal di HP. |
| **Badge status sesi** | Terjadwal, Selesai, Dibatalkan, Reschedule | Teks + warna semantik. |
| **Badge status bayar** | Lunas, DP, Belum Bayar | Teks + warna semantik. |
| **Badge status approval** (self-booking, D-014) | Menunggu approval, Disetujui, Ditolak, Kedaluwarsa, Dibatalkan | Teks + warna semantik; teks selalu tampil, warna bukan satu-satunya pembeda. |
| **Unggah bukti bayar** (pelanggan) | Area pilih/ambil foto atau PDF, pratinjau, batas format dan ukuran tertulis, status unggah, tombol ganti. | Target sentuh ≥ 44 px; pesan galat jelas (tipe/ukuran); bekerja di HP. Batas final: OQ-29. |
| **Antrean approval** (admin) | Daftar booking menunggu, pratinjau bukti bayar, tombol Approve dan Tolak (alasan wajib). | Tombol aksi tidak berdekatan agar tidak salah tekan; konfirmasi untuk Tolak. |
| **Pill status pemain** | Baru, Active, Returning, Dormant (D-049; kategori Inactive tidak dipakai) | Teks + ikon + warna semantik. |
| **Kartu KPI** | Label kecil, angka besar, petunjuk opsional, perubahan vs periode lalu. | Angka tabular. |
| **Kartu live court** | Nama court, status (Available / Booked / Tutup), sesi berjalan, sesi berikutnya. | Strip warna court + label status. |
| **Form booking mobile** | Satu kolom, chip court multi-pilih, autocomplete pemain, saklar ball boy, ringkasan harga sticky di bawah, tombol Simpan sticky. | Target sentuh ≥ 44 px; input font ≥ 16 px (cegah zoom iOS). |
| **Tiket / invoice** | Kop Golden Grove, data booking, rincian, total, status lunas, rekening (dari Settings), kode booking kapital. | Versi cetak A5/A4 dan gambar untuk WhatsApp. Gaya karcis boleh, desain sendiri. |
| **Tabel data** | Pencarian, filter, urut, paginasi. | Kolom angka rata kanan. |
| **Panel samping / modal** | Detail sesi, ubah status, reminder. | Fokus terjebak di modal, Esc menutup. |
| **Toast / pesan** | Sukses, gagal, bentrok. | Pesan jelas dalam bahasa yang dipilih (Indonesia default, Inggris tersedia; D-031); bentrok menyebut court/coach dan jamnya. |
| **Pemilih bahasa** | Toggle Indonesia / English di header dan profil. | Teks Inggris bisa lebih panjang: komponen (tombol, badge, tab, KPI) tidak boleh terpotong; uji kedua bahasa (D-031). |
| **Matriks role × permission** (Superadmin) | Tabel centang permission per role, dikelompokkan per modul. | Hanya Superadmin; konfirmasi untuk perubahan; permission yang membuka data sensitif diberi penanda (D-032). Tampilan baca `IMPLEMENTED` di `/app/admin/roles/matrix` (ikon + teks per sel, kolom permission menempel); penanda sensitif dan edit massal belum (daftar permission sensitif belum ditetapkan). |
| **Kartu promo / voucher** (M17) | Nama, jenis, nilai, periode, status aktif, pemakaian. | Aksi ubah/nonaktifkan hanya untuk permission `promo.manage` (D-021). |
| **Label "Coming soon"** | Badge pada menu Kompetisi (M16). | Tidak dapat diklik; teks jelas, bukan hanya warna (D-026). |

## 4. Responsif

| Konteks | Lebar | Prioritas |
|---|---|---|
| HP admin | 360–430 px | Form booking, ubah status, invoice, reminder. Grid jadwal per court atau scroll horizontal. |
| HP pelanggan (self-booking) | 360–430 px | Pilih slot, ajukan booking, unggah bukti bayar, lihat status; satu kolom, tombol utama sticky (D-014). |
| Tablet / desktop | ≥ 768 px | Grid penuh, dashboard, tabel, antrean approval. |
| Layar TV | 16:9, 1920×1080 | Huruf besar, kontras tinggi, tanpa interaksi. Menampilkan **nama dan inisial** pemain (D-029; format A-014); tanpa nomor WA atau status bayar. |

## 5. Aksesibilitas — `PLANNED`

- Kontras WCAG 2.1 AA untuk teks di kedua tema.
- Warna bukan satu-satunya pembeda (court, status, jenis sesi).
- Semua aksi bisa dengan keyboard; fokus terlihat.
- Label form eksplisit; pesan error terhubung ke field.
- Hormati `prefers-reduced-motion`; animasi minim.
- Atribut `lang` mengikuti bahasa yang dipilih (`id` atau `en`, D-031).

## 6. Riwayat versi

### v0.7 — 2026-11-20

- Navbar atas desktop menggantikan sidebar (D-054). Token baru `--gg-brand-deep` / `--gg-on-brand-deep`, kontras diuji.

### v0.6 — 2026-11-20
- Prototipe portal pelanggan dan layar TV (Tahap C, kelompok 4).
- Komponen catatan prototipe dan helper warna court (hasil review).

### v0.5 — 2026-11-19
- Font di-host sendiri (D-039); lisensi Yellowtail dikoreksi menjadi Apache 2.0.
- Pustaka komponen dasar `IMPLEMENTED` (§3) dengan galeri `/dev/components`; chip, textarea, shell admin; prototipe grid jadwal dan form booking.
- Token diimplementasikan di `resources/css/tokens.css`; kontras tiga nilai gelap diukur; token baru `--gg-on-gold`, `--gg-focus`, gerak (§2.6), lapisan dan target sentuh (§2.7).

### v0.4 — 2026-11-18
- D-035 dan D-036: brand Golden Grove Society, palet warna dan tipografi disetujui (menggantikan nilai awal dari UI lama). Warna court diganti agar teks lolos kontras AA.

### v0.3 — 2026-11-16
- D-019 s.d. D-033: komponen pemilih bahasa, matriks permission, kartu promo/voucher, label Coming soon; TV nama + inisial; `lang` dinamis.

### v0.2 — 2026-11-16
- Menambah komponen badge status approval, unggah bukti bayar, antrean approval, dan konteks HP pelanggan (D-014).

### v0.1 — 2026-11-14
- Draft awal dari UI lama Golden Grove.
