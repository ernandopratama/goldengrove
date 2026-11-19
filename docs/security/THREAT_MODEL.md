# Threat Model — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Model ancaman sistem lama (temuan `SEC-xx`) dan sistem baru (dipetakan ke OWASP Top 10 dan persyaratan `SR-xx` di [SECURITY_REQUIREMENTS](SECURITY_REQUIREMENTS.md)). Sumber: audit 14-11-2026 terhadap source Apps Script, ekspor Sheets, dan pengamatan web app (tanpa menekan tombol yang menulis data).
> Nilai credential, ID spreadsheet, URL web app, dan nomor rekening sengaja tidak dicantumkan.

## 1. Aset

| Aset | Nilai | Lokasi lama | Lokasi baru (`PLANNED`) |
|---|---|---|---|
| Data pemain (nama, WA, gender, tanggal lahir, domisili, level) | Data pribadi | `Database Peserta`, `Log Sesi` | `players`, `session_participants` |
| Jadwal & booking | Operasional | `Log Sesi` | `bookings`, `booking_sessions` |
| Tagihan & pembayaran | Keuangan | `Log Sesi`, `Academy` | `invoices`, `payments` |
| Bukti bayar self-booking (gambar/PDF) | Keuangan + data pribadi (bisa memuat nama, rekening, saldo) | Tidak ada | `payment_proofs` + disk privat (D-014) |
| Tarif, aturan komisi, promo/voucher | Rahasia bisnis + integritas harga | `Referensi & Data Master` | tabel master, `commission_rules`, `promotions`, `vouchers` (D-021, D-022) |
| Role dan permission | Integritas hak akses | Tidak ada | `roles`, `permissions`, `role_permissions` (D-032) |
| Akun pengguna (staf dan pelanggan) | Akses sistem | Tidak ada | `users` |
| Rekening tujuan transfer | Integritas pembayaran | Hardcode HTML | `settings` |
| Credential aplikasi | Akses infrastruktur | Tidak ditemukan di source | `.env` per environment |

## 2. Inventaris data pribadi

| Data | Kegunaan | Sensitivitas | Catatan |
|---|---|---|---|
| Nama, panggilan | Identitas booking/invoice | Sedang | |
| Nomor WhatsApp | Reminder, invoice | Tinggi | Ditampilkan di Community Dashboard lama tanpa login. |
| Gender, tanggal lahir/usia | Kelas, segmentasi | Tinggi | Perlu justifikasi (OQ-20). |
| Area domisili | Analitik | Sedang | OQ-20. |
| Riwayat sesi & spending | CRM | Sedang | |

Rujukan regulasi: UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi. Dokumen ini bukan pernyataan kepatuhan.

## 3. Aktor

| Aktor | Akses yang sah | Ancaman |
|---|---|---|
| Superadmin | Semua; satu-satunya yang boleh mengubah permission (D-032) | Akun diambil alih (dampak terbesar: bisa memberi diri sendiri hak apa pun); kesalahan konfigurasi. |
| Owner (Rifan Heriyadi) | Semua laporan (seed D-032) | Kesalahan konfigurasi, akun diambil alih. |
| Admin 1–3 / front desk (Admin 1 = admin kepala, hak sama) | Operasional, booking, approval bukti bayar | Salah input, penyalahgunaan diskon, approve tanpa memeriksa bukti, akses data berlebihan. |
| Finance | Pembayaran, invoice, komisi, laporan keuangan (seed D-032) | Mengubah pembayaran atau aturan komisi tanpa jejak; konflik kepentingan bila juga menyetujui bukti bayar (OQ-35). |
| Coach | Tidak punya akun (D-019); hanya menerima pengingat WhatsApp berisi jadwalnya | Pesan pengingat memuat data pemain berlebih; nomor WA coach bocor. |
| Pelanggan (akun) | Booking, bukti bayar, dan invoice miliknya (D-014) | Mengakses data pelanggan lain (IDOR); memalsukan atau memakai ulang bukti bayar; menimbun slot. |
| Penonton layar TV | Layar lobi; melihat nama dan inisial pemain (D-029) | Menyalin tautan layar atau memotret data pemain (SEC-08). |
| Penyerang anonim | Tidak ada | Scraping data, injeksi, brute force login, spam booking. |

## 4. Temuan sistem lama

Tidak ditemukan password, token, atau API key di source Apps Script yang diaudit.

| ID | Kelemahan | Severity | Bukti | Dampak | Rekomendasi | Status |
|---|---|---|---|---|---|---|
| SEC-01 | Web app dapat diakses tanpa login; siapa pun yang punya URL dapat membaca dan **menulis** ke CMS (`simpanSesi`, `ubahSesi`, `catatReminder`). | Kritis | Pengamatan web app; `doGet` di `app.gs` tanpa pemeriksaan pengguna. | Kebocoran data pemain & WA, manipulasi jadwal/status, spam booking. | Batasi deployment ke akun tertentu segera (OQ-16). Sistem baru: SR-01–SR-06. | **Dilaporkan sudah diamankan oleh pemilik 2026-11-16 (D-027); belum diverifikasi ulang** |
| SEC-02 | Halaman Tagihan tanpa kode menampilkan 25 booking terakhir beserta kode booking. | Tinggi | `daftarBooking` di `Tagihan.gs`; pengamatan. | Semua invoice (nama, rincian, total) dapat dibuka. | Hapus daftar publik; sistem baru memakai tautan bertanda tangan (SR-17). | **Dilaporkan sudah diamankan 2026-11-16 (D-027); perlu verifikasi** |
| SEC-03 | Stored XSS: `renderPlayer` di `App.html` memasukkan nama pemain ke `innerHTML` tanpa escape; nama bisa diisi dari form input publik. | Tinggi | `App.html` fungsi `renderPlayer`. | Eksekusi skrip di browser admin. | Escape output (SR-09). | Terbuka |
| SEC-04 | Spreadsheet CMS terbuka tanpa login; level akses (lihat/edit) belum diverifikasi. | Tinggi | Pengamatan: sheet tampil tanpa sign-in. | Seluruh data CMS terbaca, mungkin bisa diubah. | Tinjau sharing ke akun tertentu (OQ-16). | **Dilaporkan sudah diamankan 2026-11-16 (D-027); perlu verifikasi** |
| SEC-05 | `setXFrameOptionsMode(ALLOWALL)` mengizinkan halaman di-embed situs lain. | Sedang | `app.gs` `doGet`. | Clickjacking. | Sistem baru: header anti-framing (SR-24). | Terbuka |
| SEC-06 | Tidak ada audit trail siapa membuat/mengubah sesi. | Sedang | Source tidak mencatat pengguna. | Tidak bisa investigasi kesalahan/penyalahgunaan. | SR-19, M12. | Terbuka |
| SEC-07 | Nomor rekening transfer di-hardcode di HTML (3 tempat). | Rendah | `InputForm.html`, `Invoice.html`. | Perubahan rekening butuh ubah kode; risiko inkonsistensi. | Simpan di `settings` (SR-15). | Terbuka |
| SEC-08 | Mode TV menampilkan nama peserta di layar publik lobi. | Rendah (privasi) | `TV.html`, `App.html` `live`. | Privasi pemain. | Pemilik memutuskan Mode TV tetap menampilkan nama dan inisial (D-029): **risiko diterima bersyarat** tautan layar tidak dapat ditebak dan data lain tidak tampil (SR-06a). | Diterima bersyarat |

## 5. Ancaman sistem baru — `PLANNED`

| Ancaman | OWASP Top 10 (2021) | Kontrol (SR) |
|---|---|---|
| Akses halaman admin tanpa login / peran salah | A01 Broken Access Control | SR-01, SR-04, SR-05, SR-06 |
| Membuka invoice orang lain dengan menebak ID/kode | A01 | SR-17 |
| Data pribadi bocor lewat log, ekspor, atau respons berlebih | A02 Cryptographic Failures / A04 | SR-13, SR-14, SR-20 |
| SQL injection, XSS, mass assignment | A03 Injection | SR-08, SR-09, SR-10 |
| Bentrok jadwal karena race condition | A04 Insecure Design | Lihat BACKEND_ARCHITECTURE (lock transaksi), TESTING_STRATEGY |
| Manipulasi harga/diskon dari klien | A04 | SR-11 |
| `APP_DEBUG=true` di production, header keamanan hilang | A05 Security Misconfiguration | SR-15, SR-24, SR-25 |
| Dependency rentan | A06 Vulnerable Components | SR-22, SR-23 |
| Brute force login, session fixation | A07 Identification & Auth Failures | SR-02, SR-03, SR-07, SR-12 |
| File import/upload berbahaya | A08 Software & Data Integrity | SR-18 |
| Tidak ada jejak perubahan | A09 Logging & Monitoring Failures | SR-19, SR-20 |
| Integrasi keluar ke URL tak terpercaya | A10 SSRF | SR-26 |
| **Bukti bayar palsu atau dimanipulasi** (gambar hasil edit, screenshot transfer yang tidak ada); admin menyetujui tanpa memeriksa mutasi rekening | A04 Insecure Design / A08 | SR-34, SR-35; kontrol proses: verifikasi manual terhadap mutasi (pembayaran di luar sistem, A-009) |
| **Bukti bayar yang sama dipakai ulang** pada beberapa booking | A04 | SR-34 |
| **IDOR**: pelanggan mengganti ID di URL untuk membuka booking, invoice, atau bukti bayar pelanggan lain | A01 Broken Access Control | SR-30, SR-32 |
| **Penyalahgunaan unggah file**: file berbahaya berkedok gambar, ekstensi ganda, file sangat besar, file dieksekusi/ditampilkan sebagai HTML | A03 / A05 / A08 | SR-31, SR-32, SR-33 |
| **Kebocoran bukti bayar** lewat URL langsung ke file atau direktori yang bisa ditebak | A01 / A02 | SR-32 |
| **Penimbunan slot (slot hoarding)**: akun/bot membuat banyak booking menunggu approval sehingga jadwal terkunci | A04 | SR-29, SR-36 |
| **Pendaftaran/login pelanggan diserbu** (akun palsu, credential stuffing) | A07 | SR-28, SR-29 |
| Perubahan atau pembatalan setelah lewat H-1 lewat manipulasi request | A01 / A04 | SR-37 |
| Ketersediaan jadwal membocorkan nama pemain lain | A01 / A02 | SR-38 |
| **Pengubahan aturan tarif, komisi, atau promo/voucher** oleh akun yang tidak berhak, atau lewat ekspresi rumus yang dieksekusi (rule tampering, injeksi ekspresi) | A01 / A03 / A04 | SR-39 (data berparameter, tanpa eval) |
| **Eskalasi hak akses**: akun mengubah matriks permission, membuat role, atau Superadmin terakhir terkunci | A01 | SR-40 |
| Tautan layar TV bocor sehingga nama dan inisial pemain terlihat publik | A01 / A02 | SR-06a, SR-27 |

## 6. Batas kepercayaan (trust boundaries)

```mermaid
---
title: Trust boundaries (PLANNED)
---
flowchart LR
    subgraph Publik
        P[Pelanggan: akun, self-booking, unggah bukti bayar, tautan invoice bertanda tangan]
        TV[Layar TV lobi]
        X[Penyerang anonim]
    end
    subgraph Aplikasi Laravel
        W[Web / Blade + Livewire]
        S[Service layer: harga, booking, komisi]
        Q[Queue & scheduler]
    end
    subgraph Data
        DB[(MySQL)]
        F[(Storage: bukti bayar)]
    end
    subgraph Eksternal
        WA[WhatsApp wa.me / API]
        GS[Google Sheets - import M14 saja]
    end
    A[Staf login: Superadmin, Admin 1-3, Owner, Finance. Coach tanpa akun] --> W
    P --> W
    TV --> W
    X -.-> W
    W --> S --> DB
    S --> F
    Q --> DB
    Q --> WA
    GS --> Q
```

Setiap panah yang melintasi batas wajib melalui autentikasi/otorisasi atau tanda tangan URL, validasi input, dan pencatatan aktivitas.

## 7. Riwayat versi

### v0.3 — 2026-11-16
- D-019 s.d. D-033: SEC-01/02/04 dilaporkan diamankan (perlu verifikasi), SEC-08 diterima bersyarat (D-029), aset/aktor/ancaman baru (rule tampering, eskalasi hak akses, tautan TV bocor), coach tanpa akun.

### v0.2 — 2026-11-16
- Menambah aset bukti bayar, aktor (Superadmin, Finance, pelanggan berakun), dan ancaman self-booking: bukti palsu/berulang, IDOR, unggah berbahaya, kebocoran file, slot hoarding, serangan akun (D-014). Temuan SEC-01 s.d. SEC-08 tidak berubah.

### v0.1 — 2026-11-14
- Model ancaman awal, temuan SEC-01 s.d. SEC-08.
