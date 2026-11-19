# AI Project Context — Goldengrove

> **Status dokumen:** Draft v0.4 · **Terakhir diperbarui:** 2026-11-19 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Titik masuk pertama untuk AI dan developer baru. Ringkasan; detail ada di dokumen yang dirujuk. Bila bertentangan, ikuti hierarki di [README](README.md) §2.

## 1. Proyek dalam satu paragraf

Goldengrove adalah pembangunan ulang sistem operasional **Golden Grove Padel Academy** (venue padel 4 court) dari Google Apps Script + Google Sheets menjadi website Laravel + MySQL (D-001, D-003). Sistem mengelola sewa court, sesi coaching, Academy bulanan, paket coaching, tagihan, komisi coach dan ball boy, data pemain/CRM, laporan, dan layar TV ketersediaan court.

## 2. Fase saat ini

- **Fase: Keputusan produk dan finalisasi dokumen (Fase 2).** Audit sistem lama selesai 2026-11-14. Dokumentasi v0.1 disusun; v0.2 dan v0.3 (16-11-2026) memuat jawaban perwakilan tim dan pemilik proyek.
- **Belum ada kode.** Belum ada project Laravel, database, migrasi, atau `.env`.
- Folder proyek sudah menjadi repo git sendiri (`git init` 16-11-2026, branch `main`, **belum ada commit**; D-028). Remote repo: OQ-33.
- Banyak keputusan produk masih terbuka. Lihat [OPEN_QUESTIONS](project-management/OPEN_QUESTIONS.md), terutama P0 yang masih terbuka: **OQ-29** (detail self-booking), **OQ-25** (sebagian: hanya Academy menunggu), dan sisa OQ-03 (OQ-30, OQ-31). Status OQ: 35 total, 15 selesai, 4 sebagian, 16 terbuka.

## 2a. Keputusan terbaru (16-11-2026)

Diputuskan (lihat [DECISION_LOG](project-management/DECISION_LOG.md) §1b dan §1c):

- Role internal: Superadmin, Admin 1–3, Owner, Finance (D-013).
- **Self-booking pelanggan masuk lingkup**: pelanggan wajib unggah bukti bayar, admin menekan approve; tanpa payment gateway (D-014, A-009).
- Perubahan jadwal dan pembatalan paling lambat H-1 (D-015).
- Migrasi data hanya bulan November 2026 (D-016, A-007).
- Penanggung jawab pengamanan sistem lama: Chania (D-017); belum ada konfirmasi selesai.
- Zona waktu aplikasi `Asia/Jakarta` (D-018).
- **Coach tidak punya akun**; diingatkan lewat WhatsApp manual (D-019, D-023).
- H-1 dihitung dari **tanggal jadwal** (D-020).
- **Promo dan voucher masuk lingkup**, CRUD oleh admin: modul **M17** (D-021).
- Aturan komisi **dapat diubah admin**, dengan tutup periode dan slip (D-022).
- **Frontend Blade + Livewire** (D-024); **hosting VPS** (D-025).
- Turnamen M16 "Coming soon" (D-026).
- Sistem lama **dilaporkan sudah diamankan**; belum diverifikasi ulang (D-027).
- Mode TV tetap dipakai, menampilkan nama dan inisial (D-029).
- Pemilik bisnis Rifan Heriyadi; Chania Admin 1 / admin kepala (D-030).
- UI **bilingual** Indonesia + Inggris, default Indonesia (D-031).
- **RBAC dinamis**: Admin 1–3 hak sama, Superadmin mengelola role dan permission (D-032).
- Cakupan migrasi November disetujui (D-033).

**Belum diputuskan** (jangan diimplementasikan sebagai final): detail self-booking (OQ-29), batas jam H-1 dan override (OQ-30), DP dan refund (OQ-31), aturan Academy dan paket (OQ-18, OQ-19, OQ-25 bagian Academy), detail promo/voucher (OQ-34), keamanan tambahan self-booking (OQ-35), pajak dan nomor invoice (OQ-14), diskon court dan aturan Off Peak (OQ-05, OQ-06), ambang CRM (OQ-23), detail VPS dan remote git (OQ-33). **Asumsi** yang perlu konfirmasi: A-013 (aturan komisi berparameter), A-014 (format nama TV), A-015 (Komisi/Laporan/TV/Reminder wajib go-live).

## 3. Wajib dibaca berikutnya

1. [DOCUMENTATION_INDEX](DOCUMENTATION_INDEX.md)
2. [README](README.md) — kebijakan dokumentasi
3. [DECISION_LOG](project-management/DECISION_LOG.md) dan [OPEN_QUESTIONS](project-management/OPEN_QUESTIONS.md)
4. [PRD](product/PRD.md), [MVP_SCOPE](product/MVP_SCOPE.md)
5. [BUSINESS_RULES](product/BUSINESS_RULES.md)
6. Arsitektur, [DATABASE](database/DATABASE.md), keamanan, kualitas

## 4. Stack

| Lapisan | Pilihan | Status |
|---|---|---|
| Backend | Laravel versi stabil terbaru (versi pasti diverifikasi saat setup) | Diputuskan (D-003), `PLANNED` |
| Database | MySQL versi stabil terbaru | Diputuskan (D-003), `PLANNED` |
| Frontend | **Blade + Livewire** (Alpine menyertai Livewire). Tailwind CSS (D-037) | Diputuskan (D-024), `PLANNED` |
| Hosting | **VPS** (penyedia, spesifikasi, OS, domain: OQ-33) | Diputuskan (D-025), `PLANNED` |
| Bahasa UI | Indonesia (default) dan Inggris | Diputuskan (D-031) |
| Zona waktu | `Asia/Jakarta` | Diputuskan (D-018) |
| Queue / scheduler / session / cache | Driver `database` (rancangan `.env.example`) | `PLANNED` |

## 5. Status modul

Semua modul `PLANNED`. Tidak ada yang `IMPLEMENTED`.

| ID | Modul | Status | Masuk MVP | Catatan |
|---|---|---|---|---|
| M01 | Authentication | `PLANNED` | Ya | Sistem lama tanpa login (SEC-01). |
| M02 | Users & Roles | `PLANNED` | Ya | RBAC dinamis: Superadmin, Admin 1–3, Owner, Finance; coach tanpa akun (D-013, D-019, D-032). |
| M03 | Master Data | `PLANNED` | Ya | Court, kelas, coach, tarif, peak hour, paket, metode bayar. |
| M04 | Booking & Schedule | `PLANNED` | Ya | Inti operasional; anti-bentrok (BR-23, BR-24); ubah/batal paling lambat H-1 (BR-100). |
| M05 | Players & CRM | `PLANNED` | Ya | Identitas pemain dengan ID unik (BR-61). |
| M06 | Academy & Packages | `PLANNED` | Menunggu pemilik (OQ-25 bagian Academy) | Aturan → OQ-18, OQ-19. |
| M07 | Billing & Payments | `PLANNED` | Ya | DP/refund → OQ-31; invoice → OQ-14; bukti bayar self-booking (D-014). |
| M08 | Commissions | `PLANNED` | Wajib go-live menurut A-015 (asumsi) | Aturan dapat diubah admin; tutup periode dan slip (D-022). |
| M09 | Reporting & Analytics | `PLANNED` | Wajib go-live menurut A-015 (asumsi) | Omzet, okupansi, coach, retensi. |
| M10 | Court Display (Mode TV) | `PLANNED` | Wajib go-live menurut A-015 (asumsi) | Nama dan inisial (D-029). |
| M11 | Notifications (reminder WA manual) | `PLANNED` | Wajib go-live menurut A-015 (asumsi) | Ke pelanggan dan coach; API WA berbayar ditunda (D-023). |
| M12 | Activity Log | `PLANNED` | Ya | Sistem lama tanpa audit trail (SEC-06). |
| M13 | Settings | `PLANNED` | Ya | Rekening bank, ambang CRM, dll. |
| M14 | Data Migration | `PLANNED` | Ya | November 2026 + booking mendatang + pemain/paket terkait (D-016, D-033). |
| M15 | Integrations | `PLANNED` | Tidak (post-MVP) | AYO sync → OQ-10. |
| M16 | Competition | `PLANNED` | Tidak ("Coming soon", D-026) | — |
| M17 | Promotions & Vouchers | `PLANNED` | Masuk lingkup (D-021); prioritas rilis → OQ-25, OQ-34 | FR-85–FR-90. |
| — | Self-booking pelanggan (portal + approval bukti bayar) | `PLANNED` | Masuk lingkup (D-014); prioritas rilis → OQ-25, OQ-29 | FR-75–FR-84. |

Semua 17 modul (M01–M17) berstatus `PLANNED`.

## 6. Sistem lama (hanya referensi, jangan diubah)

- **CMS Google Sheets** "Coaching Management System": 16 sheet. Sheet inti `Log Sesi` (1 baris = 1 sesi per court). Harga, komisi, dan laporan dihitung oleh rumus. Detail: [DATABASE](database/DATABASE.md).
- **Apps Script Control Center**: jadwal live, input sesi, invoice, community dashboard, reminder WA, mode TV. Detail: [SYSTEM_OVERVIEW](architecture/SYSTEM_OVERVIEW.md).
- Source lama ada di folder lokal pemilik (di luar repo). ID spreadsheet dan URL web app sengaja tidak dicatat di dokumentasi.
- Sistem lama punya masalah keamanan serius (SEC-01 s.d. SEC-08). Pemilik melaporkan sistem lama sudah diamankan (D-027); belum diverifikasi ulang.

## 7. Batasan untuk AI

- Ikuti [CLAUDE.md](../CLAUDE.md).
- Label status hanya `IMPLEMENTED` / `PLANNED` (D-011).
- Jangan mengarang aturan bisnis. Aturan bertanda `→ OQ-xx` belum final.
- Jangan membaca/menampilkan `.env` atau rahasia. Jangan mengubah konfigurasi global (D-007).
- Jangan memakai keputusan, aturan bisnis, atau `.env` Tuffero (D-006, D-007).
- AYO hanya benchmark, bukan untuk ditiru (D-005).
- Jangan commit/push tanpa persetujuan.

## 8. Referensi produk

- AYO Indonesia sebagai benchmark fungsional: booking anti-bentrok, DP/pelunasan, kebijakan refund pilihan venue, dashboard omzet/okupansi, voucher. AYO tidak punya model academy (kuota paket, komisi coach). Ringkasan perbandingan: [PROJECT_OVERVIEW](PROJECT_OVERVIEW.md) §6.
