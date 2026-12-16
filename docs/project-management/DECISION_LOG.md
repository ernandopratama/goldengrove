# Decision Log — Goldengrove

> **Status dokumen:** Draft v0.7 · **Terakhir diperbarui:** 2026-12-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Sumber kebenaran tertinggi (lihat [README](../README.md) §2). Hanya keputusan yang **sudah disetujui pemilik proyek** yang boleh masuk §1. Rekomendasi AI yang belum disetujui masuk [OPEN_QUESTIONS](OPEN_QUESTIONS.md), bukan ke sini.

## Aturan penulisan

- ID keputusan `D-###`, berurutan, tidak pernah dipakai ulang.
- Keputusan tidak dihapus. Keputusan yang diganti diberi status `Digantikan oleh D-xxx`.
- Setiap entri mencatat tanggal, area, keputusan, siapa yang memutuskan, dan dampaknya.
- Saat sebuah Open Question diputuskan, tambahkan entri D-### di sini dan tandai OQ-nya selesai.

## 1. Keputusan yang disetujui

### 1a. Keputusan awal proyek (14 November 2026)

| ID | Area | Keputusan | Diputuskan oleh | Dampak |
|---|---|---|---|---|
| D-001 | Produk | Sistem Goldengrove lama (Google Apps Script + Google Sheets) dibangun ulang menjadi website modern. | Pemilik proyek | Seluruh fungsi lama harus dipetakan ke sistem baru (lihat [BUSINESS_RULES](../product/BUSINESS_RULES.md)). |
| D-002 | Identitas | Nama proyek **Goldengrove**, slug `goldengrove`. Nama database `goldengrove`. | Pemilik proyek | Dipakai di repo, `.env.example`, nama DB. |
| D-003 | Teknologi | Backend **Laravel versi stabil terbaru**, database **MySQL versi stabil terbaru**. Versi pasti diverifikasi saat setup. | Pemilik proyek | Teknologi pendukung lain (frontend, hosting) belum ditetapkan → OQ-12, OQ-13. |
| D-004 | Arsitektur | Arsitektur harus modular, scalable, maintainable, dan secure. | Pemilik proyek | Menjadi prinsip di [SYSTEM_OVERVIEW](../architecture/SYSTEM_OVERVIEW.md). |
| D-005 | Referensi produk | AYO Indonesia (ayo.co.id) dipakai **hanya sebagai benchmark dan inspirasi fungsional**, bukan untuk direplikasi. Source code, aset, logo, identitas visual, dan desain eksklusif AYO tidak boleh disalin. | Pemilik proyek | Desain Goldengrove harus orisinal. |
| D-006 | Dokumentasi | Dokumentasi Tuffero dipakai **hanya sebagai acuan struktur dan standar kerja**. Aturan bisnis, fitur, dan keputusan arsitektur Tuffero tidak otomatis berlaku untuk Goldengrove. | Pemilik proyek | — |
| D-007 | Konfigurasi | Konfigurasi Goldengrove terpisah dari proyek lain: tidak mengubah environment variable global Windows, tidak mengubah konfigurasi Claude Code global, tidak memakai `.env` Tuffero, tidak mencampur credential antar-proyek, tidak menyimpan rahasia di source code, tidak menampilkan nilai credential di dokumen. | Pemilik proyek | Lihat [ENVIRONMENT_AND_DEPLOYMENT](../infrastructure/ENVIRONMENT_AND_DEPLOYMENT.md). |
| D-008 | Konfigurasi | Konfigurasi development, testing, dan production dipisah. `.env.example` mendokumentasikan nama variabel tanpa nilai rahasia. | Pemilik proyek | — |
| D-009 | Dokumentasi | Struktur dokumentasi 25 dokumen + `CLAUDE.md` di root yang mewajibkan AI membaca dokumentasi sebelum coding. | Pemilik proyek | Lihat [DOCUMENTATION_INDEX](../DOCUMENTATION_INDEX.md). |
| D-010 | Dokumentasi | Hierarki sumber kebenaran: (1) DECISION_LOG, (2) PRD, (3) BUSINESS_RULES, (4) dokumentasi arsitektur, (5) source code. | Pemilik proyek | — |
| D-011 | Dokumentasi | Label status fitur hanya `IMPLEMENTED` dan `PLANNED`. | Pemilik proyek | Label lain tidak boleh dipakai untuk status fitur. |
| D-012 | Proses | Audit sistem lama (14-11-2026) diterima sebagai dasar penyusunan dokumentasi; pemilik proyek menginstruksikan pembuatan seluruh dokumen. Rekomendasi audit **tetap berstatus usulan** sampai diputuskan satu per satu lewat Open Questions. | Pemilik proyek | Dokumen boleh memuat rancangan berlabel `PLANNED`, tetapi tidak boleh memperlakukannya sebagai keputusan final. |

### 1b. Keputusan dari perwakilan tim Golden Grove (16 November 2026)

Sumber: jawaban Chania (perwakilan tim Golden Grove) via WhatsApp, 16-11-2026 pukul 11.47–11.52, atas pertanyaan di [OPEN_QUESTIONS](OPEN_QUESTIONS.md). Jawaban diteruskan oleh pemilik proyek. Wewenang Chania sebagai pengambil keputusan bisnis belum dikonfirmasi (OQ-22).

| ID | Area | Keputusan | Diputuskan oleh | Dampak |
|---|---|---|---|---|
| D-013 | Pengguna & role | Role internal sistem: **Superadmin, Admin 1, Admin 2, Admin 3, Owner, Finance**. Hak akses tiap role belum ditentukan (OQ-28). Apakah coach punya akun belum dijawab (OQ-28). | Chania (jawaban OQ-01) | M01/M02. Matriks hak akses menunggu OQ-28. |
| D-014 | Produk | **Self-booking pelanggan masuk lingkup.** Pelanggan memilih jadwal, **wajib mengunggah bukti bayar**, dan booking baru sah setelah **admin menekan tombol approve**. | Chania (jawaban OQ-02) | Menggeser portal pelanggan (FR-75/FR-76) dari "setelah MVP" menjadi lingkup produk; prioritas rilis perlu dikonfirmasi (OQ-25, OQ-29). Perlu akun pelanggan (A-008) dan penyimpanan bukti bayar (SR di [SECURITY_REQUIREMENTS](../security/SECURITY_REQUIREMENTS.md)). |
| D-015 | Bisnis | **Perubahan jadwal dan pembatalan dapat dilakukan paling lambat H-1** (hari sebelum sesi). Cara menghitung H-1 dan siapa yang boleh mengubah belum dirinci (OQ-30). DP dan refund belum dijawab (OQ-31). | Chania (jawaban OQ-03) | BR-29, [BUSINESS_RULES](../product/BUSINESS_RULES.md) BR-100 s.d. BR-102. |
| D-016 | Migrasi | **Data yang dimigrasi dibatasi pada bulan November** (dibaca sebagai November 2026, A-007). Rincian cakupan (booking Desember yang sudah ada, pemain, paket, academy) di OQ-32. | Chania (jawaban OQ-04) | M14. Meringankan pembersihan data riwayat. |
| D-017 | Keamanan | **Penanggung jawab pengamanan sistem lama (OQ-16) adalah Chania.** Tenggat dan konfirmasi selesai belum ada. | Chania (jawaban OQ-16) | OQ-16 tetap terbuka sampai ada konfirmasi pengamanan selesai. |
| D-018 | Teknis | **Zona waktu aplikasi Asia/Jakarta.** | Chania (jawaban OQ-26) | `APP_TIMEZONE=Asia/Jakarta`. Locale mengikuti A-010. |

### 1c. Keputusan dari pemilik proyek (16 November 2026)

Sumber: jawaban langsung pemilik proyek di percakapan, 16-11-2026, atas daftar OQ. Pemilik bisnis tercatat pada D-030.

| ID | Area | Keputusan | Diputuskan oleh | Dampak |
|---|---|---|---|---|
| D-019 | Pengguna | **Coach tidak memiliki akun.** Coach hanya perlu diingatkan lewat WhatsApp (jadwal sesi). | Pemilik proyek (OQ-01) | FR-06 (akun coach) dibatalkan. Master coach menyimpan nomor WA. Reminder ke coach masuk M11. |
| D-020 | Bisnis | **H-1 dihitung dari tanggal jadwal** (berbasis tanggal, bukan 24 jam dari jam mulai). Batas jam akhir H-1, pihak yang terkena batas, dan override masih di OQ-30. | Pemilik proyek (OQ-03) | BR-100, A-011. |
| D-021 | Produk | **Promo dan voucher masuk lingkup**, dengan CRUD yang dikelola admin. Detail aturan di OQ-34. | Pemilik proyek (OQ-07) | Modul baru M17 Promotions & Vouchers (PRD). |
| D-022 | Komisi | Aturan komisi **belum final dan pasti akan berubah.** Sistem harus memungkinkan admin mengubah aturan komisi tanpa perubahan kode. Sementara dipertahankan logika lama, ditambah **tutup periode dan slip komisi**. | Pemilik proyek (OQ-08) | M08. Tafsiran "rumus" = aturan berparameter: A-013. |
| D-023 | Notifikasi | **Reminder WhatsApp manual** (tautan wa.me + log). WhatsApp API berbayar belum dibuat dan ditunda. | Pemilik proyek (OQ-11) | M11, M15. |
| D-024 | Teknologi | **Frontend: Blade + Livewire.** | Pemilik proyek (OQ-12) | FRONTEND_ARCHITECTURE. Pustaka CSS belum ditetapkan (A-012). |
| D-025 | Infrastruktur | **Hosting: VPS** (nantinya). Penyedia, spesifikasi, OS, dan domain di OQ-33. | Pemilik proyek (OQ-13) | Runbook deployment, cron, queue worker. |
| D-026 | Produk | **Turnamen/liga komunitas: "Coming soon"**, tidak dikerjakan di rilis awal. | Pemilik proyek (OQ-15) | M16 tampil sebagai label Coming soon. |
| D-027 | Keamanan | **Sistem lama dilaporkan sudah diamankan** oleh pemilik proyek. Belum diverifikasi ulang oleh AI. | Pemilik proyek (OQ-16) | R-01 diturunkan menjadi "perlu verifikasi". |
| D-028 | Repo | **`git init` di folder proyek diizinkan** dan sudah dijalankan 16-11-2026 (branch `main`, belum ada commit). Lokasi remote di OQ-33. | Pemilik proyek (OQ-17) | R-06 selesai. |
| D-029 | Privasi | **Mode TV tetap dipakai** dan **menampilkan nama dan inisial** pemain. | Pemilik proyek (OQ-21) | M10, SEC-08 menjadi risiko yang diterima dengan syarat tautan layar tidak dapat ditebak (SR-06a). Format tampilan: A-014. |
| D-030 | Organisasi | **Pemilik bisnis: Rifan Heriyadi (Owner). Chania adalah Admin 1 (admin kepala).** Technical lead belum disebut (OQ-22). | Pemilik proyek (OQ-22) | Kolom "Pemilik" di header dokumen. |
| D-031 | UI | **Antarmuka bilingual: Indonesia dan Inggris, default Indonesia.** | Pemilik proyek (OQ-27) | i18n sejak awal. Menggantikan A-010. |
| D-032 | Role & Permission | **Admin 1–3 memiliki hak yang sama.** Role dan permission dikelola lewat CRUD; **Superadmin dapat menambah dan mengurangi permission** tiap role. **Seed awal** (dapat diubah Superadmin): Superadmin semua akses; Owner semua laporan; Finance invoice, pembayaran, komisi, laporan keuangan; Admin operasional. Coach tanpa akun (D-019). | Pemilik proyek (OQ-28, menyetujui rekomendasi audit) | M02. Menggantikan bagian "hak akses belum ditentukan" pada D-013. |
| D-033 | Migrasi | **Cakupan migrasi November disetujui:** sesi 1 November 2026 sampai akhir bulan berjalan, ditambah booking mendatang, pemain terkait, dan paket aktif. | Pemilik proyek (OQ-32, menyetujui rekomendasi audit) | M14. Mengonfirmasi A-007. |

### 1d. Keputusan dari pemilik proyek (18 November 2026)

| ID | Area | Keputusan | Diputuskan oleh | Dampak |
|---|---|---|---|---|
| D-034 | Produk | **Sistem hanya untuk satu venue: Golden Grove.** Bukan marketplace atau platform multi-venue seperti AYO. Venue lain, direktori, dan pencarian pemain di luar lingkup. | Pemilik proyek | Menegaskan D-005. Skema data tidak perlu `venue_id` multi-tenant. |
| D-035 | Brand | **Nama produk dan brand untuk pelanggan: "Golden Grove Society".** Logo resmi disimpan di `brand/` (logo penuh dan ikon bagian atas). Slug repo dan nama proyek tetap `goldengrove` (D-002). | Pemilik proyek | Teks UI publik, judul halaman, invoice, dan pesan WhatsApp memakai "Golden Grove Society". Nama area admin dan domain belum ditetapkan. |
| D-036 | UI | **Palet warna dan tipografi disetujui.** Warna: hijau tua `#103816` / `#1F5A2A` / `#2E7D3C`, terakota `#9D4021` (aksen), gold `#D9A441` (latar badge), krem `#F7F4EC` (latar), dengan varian mode gelap. Tipografi: **Rubik** (judul), **Inter** (UI dan isi), **Yellowtail** (hanya tagline "Society"). Nilai warna adalah perkiraan dari logo; nilai resmi menunggu panduan brand. | Pemilik proyek | [DESIGN_SYSTEM](../frontend/DESIGN_SYSTEM.md) §1a dan §2. Mengganti nilai awal dari UI lama. |

### 1e. Keputusan dari pemilik proyek (19 November 2026)

Sumber: pemilik proyek menyetujui seluruh rekomendasi analisis UI/UX Tahap A di percakapan, 19-11-2026.

| ID | Area | Keputusan | Diputuskan oleh | Dampak |
|---|---|---|---|---|
| D-037 | Teknologi | **Pustaka CSS: Tailwind CSS** (build via Vite), dengan token `--gg-*` dari DESIGN_SYSTEM sebagai sumber nilai. | Pemilik proyek (A-012) | A-012 dikonfirmasi. FRONTEND_ARCHITECTURE §2. |
| D-038 | UI | **Ikon: Lucide (lisensi ISC)**, berkas SVG yang dipakai disalin sebagai komponen Blade; tanpa paket composer ikon. | Pemilik proyek | Satu set ikon konsisten; unduhan berkas SVG tetap meminta izin. |
| D-039 | UI | **Font di-host sendiri** (Rubik, Inter, Yellowtail), tidak memakai CDN Google Fonts. | Pemilik proyek | Privasi; layar TV tetap berfungsi saat internet terganggu. |
| D-040 | Produk | **Halaman publik ringkas**: satu halaman berisi logo, tagline, tombol Booking dan Masuk, **tanpa harga**. Konten tambahan memerlukan keputusan baru. | Pemilik proyek | Melengkapi peta halaman publik (FRONTEND_ARCHITECTURE §3). |
| D-041 | Proses | **Galeri komponen** internal hanya aktif saat `APP_ENV=local` (route `/dev/components`), tidak pernah di production. | Pemilik proyek | Tidak menambah permukaan serangan di production. |
| D-042 | UI | **Navigasi admin di HP memakai bottom nav** (Hari ini, Jadwal, + Booking, Approval, Lainnya); desktop memakai sidebar berkelompok. Semua item disaring permission (D-032). | Pemilik proyek | FRONTEND_ARCHITECTURE §3. |
| D-043 | Kualitas | **Test runner: PHPUnit** (default Laravel). | Pemilik proyek (OQ-27 sebagian) | TESTING_STRATEGY §2. |
| D-044 | UI | **Interval refresh**: grid jadwal 120 detik, layar TV 60 detik, memakai `wire:poll.visible`. | Pemilik proyek | Mengikuti sistem lama. |
| D-045 | Proses | **Skill UI proyek** `emil-design-eng` dan `ui-ux-pro-max` (`.claude/skills/`, tidak di-commit) wajib dipakai untuk pekerjaan UI; token D-036 dan DESIGN_SYSTEM menang atas saran skill. | Pemilik proyek | Aturan ditambahkan ke `CLAUDE.md`. |
| D-046 | Arsitektur | **Arsitektur frontend Tahap A disetujui**: komponen Blade anonim `x-ui.*` dan komponen domain, Livewire hanya untuk bagian ber-state server, tema terang/gelap lewat `data-theme`, bilingual lewat file terjemahan per modul, prinsip gerak (tanpa animasi pada aksi frekuensi tinggi, hanya `transform`/`opacity`, easing kustom, hormati `prefers-reduced-motion`). | Pemilik proyek | Dirinci di FRONTEND_ARCHITECTURE dan DESIGN_SYSTEM saat Tahap B. |

### 1f. Keputusan 10 Desember 2026

Sumber: instruksi pengguna di sesi kerja, 10-12-2026. Konfirmasi pemilik proyek (D-030) disarankan karena mengubah D-024, D-036, dan D-046.

| ID | Area | Keputusan | Diputuskan oleh | Dampak |
|---|---|---|---|---|
| D-047 | Produk | Aplikasi v6 buatan tim lain (statis + Supabase) **dipindahkan ke Laravel + MySQL** dengan tampilan, fitur, dan fungsi yang sama. | Pengguna (sesi 10-12-2026) | Fitur v6 menjadi acuan perilaku. Skema awal dan patch 5-8 tidak tersedia (OQ-39). |
| D-048 | Teknologi | **Tampilan v6 (HTML + JavaScript) dipakai apa adanya**; Laravel + MySQL menggantikan Supabase. | Pengguna (sesi 10-12-2026) | Menggantikan D-024 dan D-046 untuk aplikasi v6; tampilan mengikuti v6, bukan D-036. |

### 1g. Keputusan 14 Desember 2026

Sumber: instruksi pengguna di sesi kerja, 14-12-2026. Konfirmasi pemilik proyek (D-030) disarankan.

| ID | Area | Keputusan | Diputuskan oleh | Dampak |
|---|---|---|---|---|
| D-049 | Repo | **Remote git di GitHub** (`origin`). Branch kerja `port-v6` di-push ke `origin`. | Pengguna (sesi 14-12-2026) | Menjawab OQ-33 butir (d) sebagian; daftar siapa yang punya akses masih terbuka. |
| D-050 | Paket coaching | **Aturan paket sesi di aplikasi v6:** (1) hanya coaching yang gratis; sewa court dan ball boy tetap ditagih; (2) kuota kembali bila sesi batal, reschedule, atau dihapus, tidak kembali bila no show; (3) hanya untuk booking atas nama pemilik paket; (4) paket dibuat admin/finance di halaman Customer. | Pengguna (sesi 14-12-2026) | Menjawab OQ-19 untuk pemakai dan cakupan diskon. Harga/penjualan paket, Grove Team (bila dipakai bersama), dan koreksi/penonaktifan paket belum diputuskan. |
| D-051 | Front office & integrasi | **Ikuti PANDUAN v6:** (1) front office tidak menerima angka uang, tagihan, invoice, atau pembayaran; (2) front office boleh membatalkan dan menghapus sesi yang belum ada uang masuk, sesi terbayar tetap admin/finance. **Sinkron Google Sheets tidak dibangun dulu** supaya spreadsheet lama tidak tersentuh. | Pengguna (sesi 14-12-2026) | Menjawab OQ-40. Harga di form booking tetap tampil karena dipakai memberi tahu customer. |
| D-052 | Booking online | **Pelanggan booking sendiri di halaman publik tanpa akun** (nama + nomor WA; cek status dengan kode booking + nomor WA). Layanan: sewa court dan coaching; Academy tetap lewat staf. Bayar lunas di muka, slot ditahan 24 jam. Dua cara bayar: **Midtrans** (booking langsung terkonfirmasi) dan **transfer manual** dengan unggah bukti (sah setelah admin menyetujui). Biaya Midtrans ditanggung Golden Grove. Menggantikan asumsi A-009 (tanpa payment gateway) dan mengubah D-014 untuk pembayaran Midtrans. | Pemilik proyek (sesi 14-12-2026) |
| D-053 | Hosting | **Server development di cPanel Jagoan Hosting**, hanya untuk development/uji. Kode ditarik dari GitHub branch `dev` lewat Git™ Version Control cPanel dan disalin ke folder aplikasi oleh `.cpanel.yml` (opsi "clone dari GitHub"). Production tetap VPS (D-025). | Pengguna (sesi 16-12-2026) | Menjawab sebagian OQ-33 untuk server dev. Langkah: DEPLOYMENT_RUNBOOK §6. |

## 2. Asumsi kerja

Asumsi dipakai agar dokumentasi bisa disusun. Setiap asumsi harus dikonfirmasi atau dibatalkan.

| ID | Asumsi | Dasar | Tindak lanjut |
|---|---|---|---|
| A-001 | Seluruh dokumentasi disimpan di folder `docs/` di repo Goldengrove; `CLAUDE.md` di root repo. `PROJECT_STATUS.md`, `ROADMAP.md`, dan `CHANGELOG.md` berada di `docs/` (bukan di `docs/project-management/`) sesuai daftar struktur yang diberikan pemilik. | Daftar struktur dokumentasi di instruksi pemilik. | Konfirmasi pemilik. |
| A-002 | Ekspor `Coaching Management System.xlsx` (13-11-2026) merepresentasikan struktur sheet live. Nama 16 tab sudah dicocokkan dengan sheet live. | Audit 14-11-2026. | Verifikasi ulang sebelum import data. |
| A-003 | Nilai `DISKCOURT_DEF = 1.0` berarti biaya court untuk sesi coaching non-sewa didiskon 100% (court tidak ditagih terpisah). | Rumus kolom AE `Log Sesi`. | OQ-05. |
| A-004 | Folder source lama berisi file dari dua proyek Apps Script: proyek "Monitor/Control Center" dan proyek yang terikat ke CMS (`IsiKodeBooking.gs`). | Pemakaian `SpreadsheetApp.getActive()` yang berbeda target. | OQ-09. |
| A-005 | Master Promo dan Price Rules di sheet `Referensi & Data Master` belum dipakai rumus harga. | Rumus kolom AA tidak merujuk `PROMO_*`. | OQ-07. |
| A-006 | Web app lama dijalankan sebagai pemilik skrip (execute as owner) dengan akses publik. | Web app bisa membaca CMS tanpa login pengguna. | Verifikasi di pengaturan deployment Apps Script. |
| A-007 | "Bulan November" pada D-016 berarti **November 2026**; yang dimigrasi: sesi bertanggal 1–30 Nov 2026, pemain yang muncul di sesi tersebut, master data, serta paket/academy yang terkait. | Jawaban singkat 16-11-2026; tidak menyebut tahun. | **Dikonfirmasi D-033** (tahun 2026). |
| A-008 | Pelanggan perlu **akun login** untuk self-booking (bukan formulir anonim), agar bukti bayar dan riwayat booking terikat ke satu pemain. | Konsekuensi D-014. | OQ-29. |
| A-009 | Pembayaran self-booking dilakukan lewat transfer di luar sistem, lalu bukti diunggah dan diverifikasi manual oleh admin. **Tidak ada payment gateway** pada tahap ini. | D-014 hanya menyebut bukti bayar dan tombol approve. | OQ-29. |
| A-010 | ~~Bahasa antarmuka Indonesia saja.~~ **Digantikan D-031**: bilingual Indonesia + Inggris, default Indonesia (`APP_LOCALE=id`, fallback `en`). | — | Selesai. |
| A-011 | "H-1" pada D-015 berarti perubahan/pembatalan harus dilakukan **paling lambat satu hari sebelum tanggal sesi**; belum jelas apakah dihitung 24 jam dari jam mulai atau pergantian tanggal. | Jawaban singkat. | H-1 berbasis tanggal diputuskan (D-020). Batas jam akhir pada hari H-1 belum jelas, OQ-30. |

| A-012 | Tailwind CSS (atau pustaka CSS utilitas lain) dipakai bersama Blade + Livewire. D-024 hanya menyebut Blade dan Livewire. | Rekomendasi audit. | **Dikonfirmasi D-037** (Tailwind CSS). |
| A-013 | "Admin bisa mengubah rumus komisi" (D-022) berarti **aturan komisi berparameter yang disimpan di database** (jenis flat/persen/per jam/per peserta, per coach dan kelas, tanggal berlaku), **bukan ekspresi rumus bebas**. Ekspresi bebas berisiko keamanan dan sulit diuji. | Tafsiran AI. | Konfirmasi pemilik proyek. |
| A-014 | Tampilan nama di Mode TV memakai pola nama depan + inisial nama belakang (contoh "Budi S."). D-029 menyebut "nama dan inisial" tanpa format. | Tafsiran AI. | Konfirmasi pemilik proyek. |
| A-015 | Pada OQ-25, **Komisi, Laporan, Mode TV, dan Reminder wajib ada saat go-live**; hanya **Academy** yang menunggu jawaban. | Jawaban pemilik: "khusus academy akan saya tanyakan nanti". | Konfirmasi pemilik proyek. |

## 3. Riwayat versi

### v0.7 — 2026-12-16
- D-053 server development di cPanel Jagoan Hosting.

### v0.5 — 2026-11-19
- Menambah D-037 s.d. D-046 (persetujuan rekomendasi UI/UX Tahap A); A-012 dikonfirmasi.

### v0.4 — 2026-11-18
- Menambah D-034 (satu venue), D-035 (brand "Golden Grove Society"), dan D-036 (palet warna dan tipografi).

### v0.3 — 2026-11-16
- Menambah D-019 s.d. D-033 (jawaban langsung pemilik proyek), A-012 s.d. A-015; A-007 dikonfirmasi, A-010 digantikan, A-011 diperbarui.

### v0.2 — 2026-11-16
- Menambah D-013 s.d. D-018 (jawaban perwakilan tim atas OQ-01, 02, 03, 04, 16, 26) dan A-007 s.d. A-011.
- Tanggal pembaruan header dokumen menjadi 2026-11-16.

### v0.1 — 2026-11-14
- Dokumen dibuat. Mencatat D-001 s.d. D-012 dan A-001 s.d. A-006.
