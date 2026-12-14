# Security Requirements — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-12-14 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Persyaratan keamanan sistem baru (`SR-xx`). Semua `PLANNED`. Ancaman dan temuan sistem lama ada di [THREAT_MODEL](THREAT_MODEL.md).
> Rujukan: OWASP Top 10 (2021) dan OWASP ASVS 4.x dipakai sebagai **panduan**, bukan bukti kepatuhan. UU No. 27 Tahun 2022 (PDP) menjadi pertimbangan untuk data pribadi; kepatuhan hukum perlu ditinjau pihak yang berwenang.

## Aturan

- Setiap SR punya cara verifikasi. Status berubah ke `IMPLEMENTED` hanya bila bukti (file kode + test atau pemeriksaan manual) dicantumkan di kolom Verifikasi.
- SR yang bergantung pada keputusan terbuka mencantumkan OQ.

## A. Autentikasi (M01)

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-01 | Semua halaman dan aksi selain tautan invoice publik (SR-17), layar TV (SR-06a), dan halaman pendaftaran/login pelanggan (SR-28) wajib login. | PLANNED | Feature test: akses tanpa login → redirect/401 untuk setiap route. |
| SR-02 | Password di-hash dengan hasher bawaan Laravel (bcrypt/argon2); panjang minimal 8 karakter; tidak ada password default di seeder production. | PLANNED | Review kode + test validasi. |
| SR-03 | Rate limit login (mis. 5 percobaan/menit per email+IP) dan pesan galat generik. | PLANNED | Feature test throttle. |
| SR-12 | Session ID diregenerasi saat login; logout menginvalidasi session; idle timeout dapat diatur. | PLANNED | Feature test. |

## B. Otorisasi (M02)

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-04 | RBAC dinamis (D-032): role Superadmin, Admin 1–3, Owner, Finance, plus pelanggan (D-014); izin disimpan sebagai data (role × permission) dan diperiksa di server. Hanya Superadmin yang boleh mengubah matriks permission (SR-40). Coach tidak memiliki akun (D-019). | PLANNED | Test matriks role × aksi. |
| SR-05 | Otorisasi di server lewat Policy/Gate untuk setiap model dan aksi; UI yang disembunyikan bukan kontrol keamanan. | PLANNED | Policy test per model. |
| SR-06 | Coach tidak memiliki akun (D-019). Pengingat WhatsApp ke coach hanya berisi jadwal sesinya dan tidak memuat nomor WA atau data pribadi pemain lain (BR-105). | PLANNED | Policy test. |
| SR-06a | Layar TV memakai token perangkat/URL rahasia yang tidak dapat ditebak, dapat dicabut, read-only. Layar menampilkan **nama dan inisial** pemain sesuai keputusan pemilik (D-029; format A-014): risiko SEC-08 diterima bersyarat bahwa tautan tidak bocor, dengan data pribadi lain (nomor WA, status bayar) tidak pernah tampil. | IMPLEMENTED (`/tv/{token}`, `TV_TOKEN`) | `tests/Feature/TvScreenTest.php`; tampilan ditinjau 1920x1080. |
| SR-40 | Hanya role dengan permission `role.manage` (seed: Superadmin) yang boleh menambah/mengurangi permission suatu role atau membuat role baru (D-032, FR-96). Sistem mencegah Superadmin terakhir dinonaktifkan atau kehilangan role, dan setiap perubahan matriks tercatat di activity log (SR-19). | PLANNED | Policy test; test lockout Superadmin terakhir; test log. |

## C. Session dan cookie

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-07 | Cookie session `Secure` (production), `HttpOnly`, `SameSite=Lax`; session disimpan di database (`SESSION_DRIVER=database`). | PLANNED | Pemeriksaan header di staging. |

## D. Validasi input dan encoding output

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-08 | Semua input divalidasi di server (Form Request / validasi komponen); mass assignment dibatasi `$fillable`/DTO. | PLANNED | Review + test validasi. |
| SR-09 | Output di-escape; Blade `{{ }}`; `{!! !!}` dilarang kecuali konten tepercaya dan direview. Tidak ada `innerHTML` dengan data pengguna (SEC-03). | PLANNED | Review + test XSS dengan nama berisi `<script>`. |
| SR-10 | Query lewat Eloquent/query builder dengan binding; tidak ada SQL dari string gabungan input. | PLANNED | Review + Larastan. |
| SR-11 | Harga, diskon, komisi, dan total dihitung di server; nilai dari klien diabaikan. Diskon manual hanya untuk role berizin dan tercatat di log. | PLANNED | Unit test service harga; feature test manipulasi request. |

## E. CSRF dan rate limiting

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-16 | Proteksi CSRF bawaan Laravel aktif untuk semua request yang mengubah state. | PLANNED | Feature test tanpa token → 419. |
| SR-27 | Rate limit untuk endpoint publik (invoice, TV) dan aksi tulis massal. | PLANNED | Feature test throttle. |

## F. Perlindungan data pribadi

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-13 | Data pribadi minimum (OQ-20); nomor WA ditampilkan termask di daftar untuk peran tanpa kebutuhan; ekspor data pribadi hanya untuk role berizin (D-032). | PLANNED | Policy test + review UI. |
| SR-14 | Seluruh trafik HTTPS di staging/production; backup database terenkripsi atau disimpan di lokasi berakses terbatas. | PLANNED | Pemeriksaan deployment. |
| SR-20 | Log aplikasi dan activity log tidak memuat password, token, atau nomor WA penuh. | PLANNED | Review log + test. |

## G. Akses invoice publik

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-17 | Invoice untuk pelanggan dibuka lewat tautan bertanda tangan (signed URL) atau token acak ≥ 32 karakter, bisa kedaluwarsa/dicabut; tidak ada daftar booking publik (SEC-02). Kode booking 8 karakter tidak cukup sebagai otorisasi. | PLANNED | Feature test: tautan tanpa tanda tangan / token salah → 403/404. |

## H. Rahasia dan konfigurasi

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-15 | Rahasia hanya di `.env` per environment (D-007, D-008); `.env` tidak masuk git; `.env.example` tanpa nilai. Data bisnis yang dapat berubah (rekening tujuan, fee) di `settings`, bukan di kode (SEC-07). | PLANNED | `git ls-files` + review `.env.example`. |

## I. Logging dan audit

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-19 | Activity log (M12) untuk create/update/delete booking, sesi, pembayaran, diskon manual, master tarif, komisi, user, dan login gagal. | IMPLEMENTED (aplikasi v6, tabel `activity_logs`; layar baca log belum ada) | `tests/Feature/DeskActivityLogTest.php`. |
| SR-39 | Perubahan tarif court/coach, aturan komisi, promo/voucher, dan permission memerlukan permission khusus dan tercatat (siapa, kapan, nilai lama dan baru). Aturan komisi dan harga disimpan sebagai **data berparameter**; tidak ada evaluasi ekspresi/rumus bebas dari input pengguna (D-022, A-013, asumsi) karena berisiko eksekusi kode. | PLANNED | Policy test; test log; review kode bahwa tidak ada `eval`/ekspresi dinamis. |

## J. Import dan upload

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-18 | File import (xlsx/csv) dan bukti bayar divalidasi tipe/ukuran, disimpan di luar `public`, nama file diganti; import hanya oleh role berizin (D-032); unggah bukti bayar pelanggan lihat SR-31 s.d. SR-34. | PLANNED | Test upload file tidak valid. |

## J2. Self-booking pelanggan dan bukti bayar (M04/M07, D-014)

Berlaku bila portal pelanggan dirilis (prioritas menunggu OQ-25/OQ-29). Pembayaran dilakukan di luar sistem; tidak ada payment gateway (A-009), sehingga **bukti bayar adalah satu-satunya jejak pembayaran pelanggan** dan harus dilindungi dan diverifikasi manusia.

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-28 | Akun pelanggan terpisah dari akun staf (guard/peran sendiri); pelanggan tidak dapat membuka route `/app/*`. Pendaftaran dan login pelanggan memakai validasi, rate limit, dan pesan galat generik. Verifikasi nomor/email menunggu OQ-29 dan OQ-35. | PLANNED | Feature test: pelanggan → 403 di `/app/*`; test throttle. |
| SR-29 | Rate limit dan perlindungan anti-otomasi (captcha belum diputuskan, OQ-35) pada pendaftaran, login, pengajuan booking, dan unggah bukti bayar. | PLANNED | Feature test throttle; keputusan captcha dicatat. |
| SR-30 | Pelanggan hanya dapat melihat dan mengubah booking, invoice, dan bukti bayar **miliknya**. Pemeriksaan kepemilikan di server (Policy) pada setiap route; pencarian by ID tidak boleh membocorkan keberadaan data orang lain (respons sama untuk "tidak ada" dan "bukan milikmu"). | PLANNED | Policy test + uji IDOR antar-akun. |
| SR-31 | Unggah bukti bayar divalidasi di server: tipe MIME dideteksi dari isi file, whitelist ekstensi, batas ukuran dan jumlah file per booking (nilai: OQ-29). Nama asli file tidak dipakai sebagai path. | PLANNED | Test unggah: file berbahaya, ekstensi ganda, file terlalu besar. |
| SR-32 | File bukti bayar disimpan di disk **privat** di luar `public/`, tanpa URL langsung. Akses lewat route terotorisasi (pemilik atau peran berwenang) atau URL bertanda tangan berumur pendek. | PLANNED | Feature test akses file tanpa/ dengan otorisasi; pemeriksaan konfigurasi disk. |
| SR-33 | File unggahan tidak pernah dieksekusi atau di-render sebagai HTML; respons file memakai `Content-Type` yang aman, `X-Content-Type-Options: nosniff`, dan `Content-Disposition` terkontrol. Pembuangan metadata EXIF dan pemindaian malware dipertimbangkan (OQ-35) (belum diputuskan). | PLANNED | Pemeriksaan header; keputusan EXIF/malware dicatat. |
| SR-34 | Hash isi file (`sha256`) disimpan; bukti yang sama dipakai pada booking berbeda ditandai untuk admin sebelum approve. Hash bukan bukti keaslian; keputusan approve tetap oleh manusia. | PLANNED | Test deteksi duplikat. |
| SR-35 | Approve/tolak hanya oleh role yang memegang permission approval (D-032; pemisahan tugas dengan Finance: OQ-35); pelanggan tidak dapat menyetujui bookingnya sendiri. Aksi idempoten dan memakai kunci baris agar dua admin tidak memutuskan bersamaan. Pelaku, waktu, dan alasan masuk activity log (SR-19). | PLANNED | Policy test; test konkurensi approve; test entri log. |
| SR-36 | Anti penimbunan slot: batas jumlah booking menunggu approval per pelanggan dan kedaluwarsa otomatis (nilai: OQ-29). Cek bentrok tetap di dalam transaksi database (BR-98). | PLANNED | Test batas dan kedaluwarsa; test konkurensi. |
| SR-37 | Batas perubahan/pembatalan paling lambat H-1 (D-015, BR-100) ditegakkan di **server**, bukan hanya UI; override setelah batas hanya peran berwenang dan tercatat (OQ-30). | PLANNED | Feature test sebelum/sesudah batas. |
| SR-38 | Halaman ketersediaan untuk pelanggan hanya menampilkan slot kosong/terisi tanpa nama atau data pribadi pemain lain (menutup SEC-08 untuk portal). | PLANNED | Review tampilan + test respons. |

## K. Backup

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-21 | Backup database harian dengan retensi tertentu dan uji restore berkala; backup sebelum setiap migration production. | PLANNED | Catatan uji restore di runbook. |

## L. Dependency

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-22 | `composer audit` dan `npm audit` dijalankan sebelum rilis; temuan high/critical diperbaiki atau dicatat. | PLANNED | Output audit di checklist rilis. |
| SR-23 | `composer.lock` dan `package-lock.json` di-commit; dependency baru perlu alasan. | PLANNED | Review PR. |

## M. Hardening deployment

| ID | Persyaratan | Status | Verifikasi |
|---|---|---|---|
| SR-24 | Header keamanan: anti-framing (`X-Frame-Options`/CSP `frame-ancestors`), `X-Content-Type-Options`, `Referrer-Policy`, HSTS di production. | PLANNED | Pemeriksaan header staging. |
| SR-25 | Production: `APP_ENV=production`, `APP_DEBUG=false`, document root ke `public/`, permission storage minimal. | PLANNED | Checklist deploy. |
| SR-26 | Integrasi keluar hanya ke host yang dikonfigurasi (WhatsApp API dan payment gateway belum dipakai: ditunda D-023 dan A-009); tidak ada URL dari input pengguna. | PLANNED | Review kode integrasi. |

## Riwayat versi

### v0.3 — 2026-11-16
- D-019 s.d. D-033: RBAC dinamis (SR-04, SR-40), coach tanpa akun (SR-06), TV nama + inisial (SR-06a), perubahan tarif/komisi/promo memerlukan permission dan audit (SR-39), rujukan OQ-35, integrasi ditunda (SR-26).

### v0.2 — 2026-11-16
- Menambah bagian J2 (SR-28 s.d. SR-38) untuk self-booking dan bukti bayar (D-014); SR-01, SR-04, SR-06, SR-18 disesuaikan dengan D-013.

### v0.1 — 2026-11-14
- SR-01 s.d. SR-27 (termasuk SR-06a) disusun dari audit.
