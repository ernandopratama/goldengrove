# Code Standards — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Standar penulisan kode, Git, dan dokumentasi. Semua `PLANNED`; konvensi yang belum disetujui ditandai "perlu konfirmasi" dan dicatat ke DECISION_LOG saat disetujui.

## 1. PHP / Laravel

- Gaya kode PSR-12 lewat **Laravel Pint** (preset `laravel`).
- **Larastan** untuk analisis statis; level awal 5, dinaikkan bertahap (perlu konfirmasi).
- `declare(strict_types=1);` di kelas domain/service (perlu konfirmasi).
- Logika bisnis di service/action per modul (lihat [BACKEND_ARCHITECTURE](../architecture/BACKEND_ARCHITECTURE.md)), bukan di controller, komponen UI, atau model.
- Validasi lewat Form Request atau aturan validasi komponen; tidak ada query di view.
- Uang selalu integer Rupiah; tidak memakai float untuk uang.
- Enum status memakai PHP backed enum.
- Tidak memanggil `env()` di luar file `config/`.

## 2. Penamaan

| Item | Konvensi | Status |
|---|---|---|
| Kode (kelas, method, variabel, tabel, kolom) | Bahasa Inggris (`booking_sessions`, `PricingService`) | PLANNED, perlu konfirmasi |
| Teks antarmuka | **Bilingual Indonesia + Inggris, default Indonesia** (D-031). Semua teks lewat **kunci terjemahan** (`__('...')` / `@lang`) di `lang/id` dan `lang/en`; **dilarang string antarmuka tertanam** di Blade, Livewire, atau PHP. Istilah mengikuti [PROJECT_GLOSSARY](../PROJECT_GLOSSARY.md). Kunci baru wajib ada di kedua bahasa. | PLANNED |
| Tabel | jamak snake_case | PLANNED |
| Route name | `modul.aksi` (mis. `bookings.store`) | PLANNED |
| Migration | satu perubahan logis per file, nama deskriptif | PLANNED |

## 3. Frontend

- **Blade + Livewire** (D-024). Aturan umum: komponen kecil, tanpa logika harga di klien (SR-11), tanpa `innerHTML` atau `{!! !!}` dengan data pengguna (SR-09). Menu dan tombol disembunyikan sesuai permission, tetapi keputusan akhir selalu di server (SR-05).
- Token desain mengikuti [DESIGN_SYSTEM](../frontend/DESIGN_SYSTEM.md).

## 4. Database dan migration

- Migration tidak diubah setelah dijalankan di environment bersama; perubahan memakai migration baru.
- Dilarang `migrate:fresh`, `db:wipe`, atau reset di environment selain lokal/testing.
- Setiap migration punya `down()` yang benar atau catatan alasan tidak bisa di-rollback.
- Perubahan skema memperbarui [DATABASE](../database/DATABASE.md) di commit yang sama.

## 5. Git

- Repo khusus Goldengrove: `git init` dijalankan 16-11-2026 (D-028), branch `main`, belum ada commit. Remote repo: OQ-33.
- Pesan commit **Conventional Commits**: `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`.
- Branch: `main` stabil; kerja di `feat/<topik>` / `fix/<topik>`; merge lewat PR atau review (perlu konfirmasi alur).
- Commit/push hanya dengan persetujuan pemilik proyek (lihat `CLAUDE.md`).
- Tidak ada rahasia di commit: `.env`, credential service account, dump database berisi data pribadi.

## 6. Dokumentasi bersama kode

- Perubahan perilaku memperbarui dokumen terkait di commit yang sama (BUSINESS_RULES, DATABASE, arsitektur, status fitur).
- Status fitur berubah ke `IMPLEMENTED` hanya bila kode dan test ada; cantumkan path file.
- Setiap perubahan dicatat di [CHANGELOG](../CHANGELOG.md).
- Keputusan baru masuk [DECISION_LOG](../project-management/DECISION_LOG.md); pertanyaan baru masuk [OPEN_QUESTIONS](../project-management/OPEN_QUESTIONS.md).

## 7. Keamanan kode

- Ikuti [SECURITY_REQUIREMENTS](../security/SECURITY_REQUIREMENTS.md).
- Dependency baru perlu alasan tertulis di PR/CHANGELOG (SR-23).

- Otorisasi memakai **nama permission** (D-032), bukan nama role; aturan harga/komisi disimpan sebagai data berparameter tanpa `eval` (SR-39).

## Riwayat versi

### v0.3 — 2026-11-16
- D-024 (Blade + Livewire), D-028 (`git init`), D-031 (kunci terjemahan, tanpa string tertanam), D-032 (permission).

### v0.1 — 2026-11-14
- Standar awal.
