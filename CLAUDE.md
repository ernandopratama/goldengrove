# CLAUDE.md — Aturan Wajib AI untuk Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-19 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Aturan kerja wajib untuk AI coding assistant (Claude Code) dan developer di repo Goldengrove. Berlaku untuk setiap sesi dan setiap tugas.

## 1. Baca dokumentasi sebelum coding

Sebelum menulis, mengubah, atau menghapus kode, baca dokumen berikut **berurutan**:

1. [docs/AI_PROJECT_CONTEXT.md](docs/AI_PROJECT_CONTEXT.md)
2. [docs/DOCUMENTATION_INDEX.md](docs/DOCUMENTATION_INDEX.md)
3. [docs/README.md](docs/README.md) — kebijakan dokumentasi
4. [docs/project-management/DECISION_LOG.md](docs/project-management/DECISION_LOG.md) dan [docs/project-management/OPEN_QUESTIONS.md](docs/project-management/OPEN_QUESTIONS.md)
5. [docs/product/PRD.md](docs/product/PRD.md) dan [docs/product/MVP_SCOPE.md](docs/product/MVP_SCOPE.md)
6. [docs/product/BUSINESS_RULES.md](docs/product/BUSINESS_RULES.md)
7. Arsitektur: [SYSTEM_OVERVIEW](docs/architecture/SYSTEM_OVERVIEW.md), [BACKEND_ARCHITECTURE](docs/architecture/BACKEND_ARCHITECTURE.md), [FRONTEND_ARCHITECTURE](docs/architecture/FRONTEND_ARCHITECTURE.md)
8. [docs/database/DATABASE.md](docs/database/DATABASE.md)
9. Keamanan: [SECURITY_REQUIREMENTS](docs/security/SECURITY_REQUIREMENTS.md), [THREAT_MODEL](docs/security/THREAT_MODEL.md)
10. Kualitas: [CODE_STANDARDS](docs/quality/CODE_STANDARDS.md), [TESTING_STRATEGY](docs/quality/TESTING_STRATEGY.md)

Untuk tugas kecil, minimal baca dokumen 1, 4, 6, dan dokumen modul yang disentuh. Jangan mulai coding bila dokumen yang relevan belum dibaca.

## 2. Hierarki sumber kebenaran (D-010)

1. `DECISION_LOG.md`
2. `PRD.md`
3. `BUSINESS_RULES.md`
4. Dokumentasi arsitektur
5. Source code

Bila dua sumber bertentangan, sumber yang lebih tinggi menang. Laporkan konflik ke pemilik proyek dan catat di `OPEN_QUESTIONS.md`. Jangan "memperbaiki" dokumen atau kode secara diam-diam agar cocok.

## 3. Label status (D-011)

- Hanya dua label status fitur: `IMPLEMENTED` dan `PLANNED`.
- `IMPLEMENTED` hanya boleh dipakai bila kode sudah ada, sudah dites, dan bisa ditunjuk file-nya.
- **Jangan pernah memperlakukan `PLANNED` sebagai sudah ada.** Jangan menulis kode yang mengandalkan modul `PLANNED` seolah tersedia.
- Saat ini **belum ada kode**. Semua modul berstatus `PLANNED`.

## 4. Aturan bisnis

- Jangan mengarang aturan bisnis, harga, komisi, kebijakan DP/refund, atau alur kerja.
- Aturan yang berstatus `→ OQ-xx` di `BUSINESS_RULES.md` belum final. Jangan implementasikan sebagai final.
- Bila aturan tidak ada di dokumentasi: berhenti, tanyakan ke pemilik proyek, dan usulkan entri OQ baru.
- Angka harga dari sistem lama adalah **data seed**, bukan konstanta kode. Simpan sebagai master data.
- Rekomendasi audit bukan keputusan (D-012). Keputusan hanya yang tercatat di `DECISION_LOG.md` §1.

## 5. Rahasia dan konfigurasi (D-007, D-008)

- Jangan membaca, menampilkan, menyalin, atau meng-commit isi `.env`, `.env.*` (kecuali `.env.example`), kredensial, token, API key, atau password.
- Jangan menulis nilai rahasia di source code, dokumen, log, test, atau pesan commit.
- Jangan menulis ID spreadsheet lama, URL web app lama, nomor rekening, nama pemain, atau nomor telepon di dokumen atau kode.
- Jangan mengubah environment variable global Windows.
- Jangan mengubah konfigurasi Claude Code global (`~/.claude/`). Konfigurasi khusus proyek hanya di `.claude/` repo ini.
- Jangan memakai `.env` atau credential proyek lain (termasuk Tuffero).
- Konfigurasi development, testing, dan production dipisah. Nama variabel baru wajib ditambahkan ke `.env.example` tanpa nilai rahasia.
- Jangan menambahkan MCP server, hooks, atau permission baru tanpa alasan teknis yang disetujui pemilik.

## 6. Git dan tindakan berisiko

- Folder proyek adalah repo git sendiri (`git init` dijalankan 2026-11-16, branch `main`, D-028). Lokasi remote belum ditetapkan (OQ-33); jangan menambahkan remote atau push tanpa persetujuan.
- Jangan commit atau push tanpa persetujuan eksplisit pemilik proyek.
- Jangan menjalankan migrasi destruktif (`migrate:fresh`, `migrate:reset`, `db:wipe`, drop table/column) pada database selain database lokal/test tanpa persetujuan.
- Jangan mengubah Google Sheets atau Google Apps Script lama. Sistem lama hanya boleh dibaca.
- Jangan menginstal dependency baru tanpa alasan yang jelas; sebutkan alasannya di laporan.
- Jangan melakukan deployment tanpa persetujuan.

## 7. Dokumentasi ikut berubah bersama kode

- Setiap perubahan kode yang mengubah perilaku, skema, konfigurasi, atau keamanan wajib memperbarui dokumen terkait **dalam perubahan yang sama**.
- Setiap perubahan dicatat di [docs/CHANGELOG.md](docs/CHANGELOG.md).
- Ubah status fitur menjadi `IMPLEMENTED` hanya setelah kode dan test selesai.
- Keputusan baru dari pemilik proyek dicatat di `DECISION_LOG.md` (ID `D-###`, tanggal, siapa yang memutuskan). OQ yang selesai ditandai di `OPEN_QUESTIONS.md`.
- Header dokumen (`Terakhir diperbarui`) diperbarui bila isi dokumen berubah.

## 8. Alur kerja setiap tugas

1. Pahami permintaan. Tanyakan bila ambigu atau menyentuh OQ yang terbuka.
2. Baca dokumen relevan (§1).
3. Telusuri kode yang akan disentuh beserta pemanggilnya.
4. Rencanakan perubahan terkecil yang lengkap.
5. Implementasikan sesuai [CODE_STANDARDS](docs/quality/CODE_STANDARDS.md).
6. Tulis atau perbarui test sesuai [TESTING_STRATEGY](docs/quality/TESTING_STRATEGY.md). Jalankan test.
7. Periksa diff: tidak ada rahasia, tidak ada kode mati, validasi input ada.
8. Perbarui dokumentasi dan CHANGELOG.
9. Laporkan (§9).

## 9. Format laporan akhir tugas

Akhiri setiap tugas dengan laporan berisi:

- **Yang diubah:** ringkasan perubahan.
- **File:** daftar file yang dibuat/diubah/dihapus.
- **Cara kerja:** penjelasan singkat perilaku baru.
- **Test:** perintah yang dijalankan dan hasilnya. Jangan mengklaim test lulus bila tidak dijalankan.
- **Keamanan:** dampak keamanan dan validasi yang ditambahkan.
- **Dokumentasi:** dokumen yang diperbarui.
- **Belum selesai / risiko:** hal yang belum dikerjakan, OQ yang memblokir, atau risiko yang perlu diketahui pemilik.

## 10. Pekerjaan UI (D-045)

- Untuk setiap pekerjaan UI, gunakan skill proyek `emil-design-eng` dan `ui-ux-pro-max` (`.claude/skills/`). Token D-036 dan [DESIGN_SYSTEM](docs/frontend/DESIGN_SYSTEM.md) menang atas saran skill.
- Sebutkan bagian skill yang diterapkan di laporan. Bila skill tidak terdeteksi di sesi, baca `SKILL.md` dari folder proyek dan laporkan sebagai mode manual.

## 11. Bahasa

- Dokumentasi dan laporan dalam Bahasa Indonesia.
- Nama kode, path, perintah, dan istilah teknis tetap dalam bentuk aslinya.
- Gunakan istilah sesuai [docs/PROJECT_GLOSSARY.md](docs/PROJECT_GLOSSARY.md).
