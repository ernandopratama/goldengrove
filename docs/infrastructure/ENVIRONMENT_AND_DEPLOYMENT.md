# Environment and Deployment — Goldengrove

> **Status dokumen:** Draft v0.5 · **Terakhir diperbarui:** 2026-12-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Rencana environment lokal, testing, staging, production, variabel konfigurasi, dan konfigurasi Claude Code khusus proyek. Semua `PLANNED`. Prinsip konfigurasi mengikuti D-007 dan D-008. Langkah deploy rinci ada di [DEPLOYMENT_RUNBOOK](DEPLOYMENT_RUNBOOK.md).
> Dokumen ini hanya memuat **nama** variabel, tidak pernah nilainya.

## 1. Fakta workspace (audit 14-11-2026)

- Folder proyek: `C:\Users\THINKPAD\Desktop\Project\goldengrove`. Saat audit folder masih kosong (sebelum dokumen ini dibuat).
- Saat audit folder ini bukan repo git sendiri (git root adalah home directory). **Sejak 16-11-2026 folder sudah menjadi repo git sendiri** (`git init`, branch `main`, belum ada commit; D-028). Lokasi remote repo: OQ-33.
- OS Windows, editor VS Code, AI assistant Claude Code.

## 2. Environment lokal — `PLANNED`

| Komponen | Rencana | Catatan |
|---|---|---|
| PHP | Versi yang dipersyaratkan Laravel stabil terbaru | Verifikasi saat setup. |
| Composer | Versi terbaru | |
| Node.js + npm | LTS terbaru | Untuk Vite/asset. |
| MySQL | Versi stabil terbaru (D-003) | Lokal lewat FlyEnv. DB `goldengrove` (utf8mb4_unicode_ci) dibuat dan dimigrasi 20-11-2026; `goldengrove_test` belum (test memakai konfigurasi `phpunit.xml`). |
| Menjalankan aplikasi lokal | **`composer dev`** (`IMPLEMENTED` 20-11-2026) | Satu perintah menjalankan `php artisan serve` (127.0.0.1:8000), `queue:listen`, dan Vite (localhost:5173) lewat `concurrently`; `pail` dilewati di Windows (butuh `pcntl`). Hanya bisa jalan bila `APP_ENV=local` (`DevCommand::prohibit` di `AppServiceProvider`). Hentikan dengan Ctrl+C; bila dihentikan paksa, hapus `public/hot` agar aset hasil build dipakai lagi. Run di aplikasi Claude memakai konfigurasi `laravel` di `.claude/launch.json` yang juga menjalankan `composer dev`. |
| Editor | VS Code + ekstensi PHP/Laravel | |

Tidak ada perubahan environment variable global Windows (D-007). Semua konfigurasi aplikasi di `.env` proyek.

## 3. Pemisahan environment

| Environment | File / sumber konfigurasi | Database | Catatan |
|---|---|---|---|
| Development (lokal) | `.env` (tidak di-commit) | `goldengrove` | `APP_DEBUG=true` boleh. |
| Testing | `.env.testing` (tidak berisi rahasia; boleh di-commit bila tanpa rahasia — perlu konfirmasi) | `goldengrove_test` | Dipakai `php artisan test`. |
| Staging | Secret di server | terpisah | Opsional; bisa berupa database/virtual host terpisah di VPS yang sama (detail OQ-33). |
| Development server | `.env` di `~/goldengrove-dev` pada cPanel Jagoan Hosting (D-053) | database khusus dev | `APP_ENV=staging`, `APP_DEBUG=false`; deploy dari branch `dev` lewat `.cpanel.yml` (DEPLOYMENT_RUNBOOK §6). |
| Production | Secret di server (VPS, D-025) | terpisah | `APP_DEBUG=false` (SR-25). |

Credential tidak dipakai lintas proyek; `.env` Tuffero tidak dipakai (D-007).

## 4. Variabel `.env.example` (nama saja)

| Kelompok | Variabel | Keterangan |
|---|---|---|
| Aplikasi | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` | `APP_NAME=Goldengrove`. |
| Lokal & waktu | `APP_TIMEZONE`, `APP_LOCALE`, `APP_FALLBACK_LOCALE` | `APP_TIMEZONE=Asia/Jakarta` (**diputuskan D-018**); `APP_LOCALE=id` dan `APP_FALLBACK_LOCALE=en` (**diputuskan D-031**: UI bilingual, default Indonesia). |
| Penyimpanan file (self-booking, D-014) | `FILESYSTEM_DISK`, `PAYMENT_PROOF_DISK`, `PAYMENT_PROOF_MAX_KB` | Hanya **nama** variabel (usulan, belum final). `PAYMENT_PROOF_DISK` menunjuk disk **privat** di luar `public/` (SR-32); batas ukuran final menunggu OQ-29. Disk privat ikut backup. |
| Database | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `DB_CONNECTION=mysql`, `DB_DATABASE=goldengrove`. |
| Log | `LOG_CHANNEL`, `LOG_LEVEL` | |
| Session | `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_SECURE_COOKIE` | `SESSION_DRIVER=database`. |
| Cache & queue | `CACHE_STORE`, `QUEUE_CONNECTION` | `database` untuk keduanya. |
| Mail (opsional) | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Lokal: `MAIL_MAILER=log`. |
| WhatsApp API (ditunda, D-023) | `WHATSAPP_*` | **Belum dipakai**: reminder memakai tautan wa.me manual. Nama final sesuai penyedia bila dibuat nanti. |
| Payment gateway | — | **Tidak dipakai** pada tahap ini (A-009). Tidak ada variabel `PAYMENT_*` yang dibutuhkan sekarang. |
| Import saja (M14) | `GOOGLE_SHEETS_CMS_ID`, `GOOGLE_SHEETS_CREDENTIALS_PATH` | File credential di luar repo; hapus setelah cut-over. |
| Frontend | `VITE_APP_NAME` | |

Data bisnis yang berubah (rekening tujuan, fee ball boy, ambang CRM, batas H-1, lama penahanan slot dan kedaluwarsa approval, batas jumlah booking menunggu approval) disimpan di tabel `settings`, bukan `.env` (SR-15). Nilai awal menunggu OQ-29 dan OQ-30.

Catatan server: batas `upload_max_filesize` dan `post_max_size` PHP serta batas body web server harus konsisten dengan batas unggah bukti bayar.

## 5. Konfigurasi Claude Code khusus proyek — `PLANNED`

| File | Perlu? | Isi | Di-commit? |
|---|---|---|---|
| `CLAUDE.md` (root repo) | Ya | Wajib membaca dokumentasi sebelum coding, hierarki sumber kebenaran (D-010), larangan membaca/menampilkan `.env`, aturan status (D-011). | Ya |
| `.claude/settings.json` | Ya, minimal | Hanya aturan `permissions.deny` untuk membaca `.env*` dan file credential. Tanpa MCP, hooks, atau izin tambahan tanpa alasan teknis. | Ya |
| `.claude/settings.local.json` | Opsional | Izin pribadi pengembang. | Tidak (gitignore) |
| Environment variable khusus proses | Tidak untuk sekarang | — | — |

Konfigurasi Claude Code global tidak diubah (D-007).

## 6. Hosting dan deployment

- **Target hosting: VPS** (D-025). Penyedia, spesifikasi, sistem operasi, domain, dan strategi backup belum diputuskan (OQ-33); dokumen ini menjaga isinya generik dan `PLANNED`.
- Kebutuhan VPS minimum: PHP sesuai Laravel + ekstensi yang diperlukan, MySQL, web server (Nginx/Apache) dengan document root `public/`, HTTPS (sertifikat otomatis), **cron** untuk scheduler (termasuk kedaluwarsa booking menunggu approval), **queue worker** di bawah supervisor atau systemd, penyimpanan file privat untuk bukti bayar, backup database **dan** file bukti bayar.
- Hardening dasar VPS (perlu dipenuhi sebelum production): firewall (hanya port SSH, 80, 443 terbuka), login SSH dengan kunci dan tanpa password/root, pembaruan keamanan OS otomatis, pengguna non-root untuk aplikasi, MySQL hanya mendengarkan `localhost`, permission `storage/` minimal, fail2ban atau setara. Detail menunggu OQ-33.
- **Server development: cPanel Jagoan Hosting** (D-053), bukan untuk production. Git™ Version Control cPanel menarik branch `dev` dari GitHub; `.cpanel.yml` menyalin kode ke `~/goldengrove-dev`. Shared hosting tidak menjalankan queue worker permanen; scheduler lewat Cron Jobs cPanel.
- Langkah deploy, verifikasi, rollback, dan cut-over dari sistem lama: [DEPLOYMENT_RUNBOOK](DEPLOYMENT_RUNBOOK.md).

## 7. `.gitignore` minimum — `PLANNED`

`.env`, `.env.*` (kecuali `.env.example` dan, bila disetujui, `.env.testing`), `/vendor`, `/node_modules`, `/public/build`, `/storage/*.key`, `.claude/settings.local.json`, file credential Google, dump database, ekspor xlsx berisi data pribadi.

## Riwayat versi

### v0.5 — 2026-12-16
- Server development di cPanel Jagoan Hosting (D-053).

### v0.3 — 2026-11-16
- D-024/D-025/D-028/D-031: `git init` dilakukan, hosting VPS, locale `id` + fallback `en`, WhatsApp API ditunda; hardening VPS dasar.

### v0.2 — 2026-11-16
- Zona waktu diputuskan (D-018); variabel penyimpanan file privat untuk bukti bayar (D-014); payment gateway tidak dipakai (A-009); kebutuhan hosting bertambah untuk file privat.

### v0.1 — 2026-11-14
- Rencana environment awal.
