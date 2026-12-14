# Roadmap — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Urutan fase pekerjaan. Semua fase berstatus `PLANNED` kecuali dinyatakan lain. **Tidak ada tanggal kalender** karena jadwal bergantung pada jawaban Open Questions. Status saat ini ada di [PROJECT_STATUS](PROJECT_STATUS.md).

## 1. Ringkasan fase

| Fase | Nama | Status | Diblokir oleh |
|---|---|---|---|
| 0 | Audit sistem lama | Selesai 2026-11-14 | — |
| 1 | Dokumentasi v0.1 | Selesai 2026-11-14 (menunggu tinjauan) | — |
| 2 | Keputusan produk dan finalisasi dokumen | Berjalan (v0.3, 16-11-2026) | OQ-29, OQ-25 (Academy) |
| 3 | Pengamanan darurat sistem lama | Dilaporkan selesai oleh pemilik (D-027); perlu verifikasi | — |
| 4 | Setup proyek | `PLANNED` (`git init` sudah dijalankan, D-028) | OQ-33 (remote repo, detail VPS) tidak memblokir pekerjaan lokal |
| 5 | Fondasi: skema, master data, auth | `PLANNED` | Fase 4 |
| 6 | Modul MVP | `PLANNED` | Fase 5, OQ per modul |
| 6a | Portal pelanggan / self-booking + approval bukti bayar (D-014) | `PLANNED`; apakah ikut rilis pertama menunggu OQ-25 | Fase 6 (M04, M07), OQ-25, OQ-29, OQ-30, OQ-35 |
| 7 | Migrasi dan rekonsiliasi data (November 2026 + booking mendatang, D-016, D-033) | `PLANNED` | OQ-09, Fase 6 |
| 8 | UAT, paralel, cut-over | `PLANNED` | Fase 7 |
| 9 | Setelah MVP | `PLANNED` | Fase 8 |

## 2. Detail fase

### Fase 2 — Keputusan produk dan finalisasi dokumen
- Pemilik menjawab OQ. Per 16-11-2026: **selesai** 15 OQ (01, 02, 04, 07, 08, 11, 12, 13, 15, 16, 17, 21, 26, 28, 32); **sebagian** OQ-03, 22, 25, 27. **Masih terbuka (P0):** OQ-29 (detail self-booking), OQ-25 (hanya Academy), sisa OQ-03 (OQ-30/OQ-31, P1). Pemilik akan menanyakan OQ-14, 18, 19, 20, 24, 29, 31.
- Keputusan dicatat di DECISION_LOG; PRD, MVP_SCOPE, arsitektur, dan DATABASE diperbarui.
- **Selesai jika:** OQ P0 berstatus Selesai, asumsi A-012 s.d. A-015 dikonfirmasi, PRD dan MVP_SCOPE disetujui pemilik.

### Fase 3 — Pengamanan darurat sistem lama
- Pemilik melaporkan sistem lama sudah diamankan (D-027). Pengamanan dikerjakan di Google; AI tidak mengubah sistem lama. Verifikasi ulang akses anonim masih perlu dilakukan.
- **Selesai jika (diverifikasi):** web app lama tidak bisa dibuka tanpa login akun yang diizinkan; sheet tidak bisa dibuka anonim (SEC-01, SEC-02, SEC-04).

### Fase 4 — Setup proyek
- `git init` sudah dijalankan (D-028). Sisa: remote repo (OQ-33), `.gitignore`, commit pertama.
- Scaffold Laravel versi stabil terbaru dengan **Blade + Livewire** (D-024), `.env.example` (termasuk `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`), file terjemahan id/en (D-031), konfigurasi `.claude/` proyek.
- Tooling kualitas sesuai [CODE_STANDARDS](quality/CODE_STANDARDS.md) dan [TESTING_STRATEGY](quality/TESTING_STRATEGY.md).
- **Selesai jika:** aplikasi kosong berjalan lokal, test kosong lulus, tidak ada rahasia di repo.

### Fase 5 — Fondasi
- Migrasi skema inti sesuai [DATABASE](database/DATABASE.md).
- M01 Authentication, M02 Users & Roles (Superadmin, Admin 1–3, Owner, Finance; RBAC dinamis dengan seed D-032), M03 Master Data, M12 Activity Log, M13 Settings.
- Seeder master dari snapshot `Referensi & Data Master` (BR-11 dan tarif).
- **Progres (2026-11-20):** migrasi users/RBAC/activity_logs, seeder role dan permission, login-logout staf dengan throttle, perintah `gg:create-superadmin`, Gate berbasis nama permission. CRUD role dan pengguna selesai; master data M03 sebagian (court, jenis kelas, coach, staf, metode bayar, tarif court, peak hour, tarif coach, paket coaching). M05 Players: data dasar dan cegah duplikat selesai. Sisa: opsi diskon, komisi, Log aktivitas (tampilan) selesai. Settings M13 selesai sebagian (tanpa logo dan template reminder).
- **Selesai jika:** admin bisa login dan mengelola master data; setiap perubahan tercatat di activity log.

### Fase 6 — Modul MVP
Urutan usulan: M04 Booking & Schedule → mesin harga → M07 Billing & Payments → M05 Players & CRM → M08 Commissions (aturan dapat diubah, tutup periode, slip) → M11 Notifications (pelanggan dan coach) → M10 Court Display → M09 Reporting → M06 Academy & Packages → M17 Promotions & Vouchers.
- Diblokir sebagian oleh OQ-30, OQ-31, OQ-05, OQ-06, OQ-14, OQ-18, OQ-19, OQ-23, OQ-34. Komisi, Laporan, TV, dan Reminder dibaca wajib saat go-live (A-015, asumsi); Academy menunggu pemilik.
- **Selesai jika:** semua kriteria penerimaan di [MVP_SCOPE](product/MVP_SCOPE.md) terpenuhi dan test lulus.

### Fase 6a — Portal pelanggan / self-booking (D-014)
- Pendaftaran dan login pelanggan, ketersediaan court, pengajuan booking, unggah bukti bayar, antrean approval admin, status booking (FR-75 s.d. FR-84).
- Bergantung pada cek bentrok server-side (M04), invoice/pembayaran (M07), activity log (M12), dan persyaratan keamanan SR-28 s.d. SR-38.
- Diblokir oleh OQ-29 (alur, batas file, penahanan slot, kedaluwarsa), OQ-30 (batas H-1), OQ-31 (DP/refund), OQ-35 (keamanan self-booking). Role yang boleh approve mengikuti permission (D-032). Posisi dalam rilis (sebelum atau sesudah go-live) ditentukan OQ-25.
- Catatan risiko: lingkup produk bertambah (akun pelanggan, penyimpanan file privat, antrean approval). Lihat R-09 di [PROJECT_STATUS](PROJECT_STATUS.md).
- **Selesai jika:** kriteria portal di [MVP_SCOPE](product/MVP_SCOPE.md) §4 terpenuhi, uji IDOR dan unggah file lulus.

### Fase 7 — Migrasi dan rekonsiliasi data
- M14 Data Migration: import **data November 2026**, booking mendatang, pemain terkait, dan paket/academy aktif dari sheet lama; pemetaan nama pemain (D-016, D-033).
- Rekonsiliasi: total tagihan dan komisi hasil sistem baru dibandingkan kolom Grand Total dan Komisi Coach lama.
- **Selesai jika:** selisih rekonsiliasi nol atau dijelaskan dan disetujui pemilik.

### Fase 8 — UAT, paralel, cut-over
- UAT oleh admin dan owner; periode paralel singkat.
- Tetapkan tanggal cut-over; sistem lama menjadi read-only arsip.
- Deploy production sesuai [DEPLOYMENT_RUNBOOK](infrastructure/DEPLOYMENT_RUNBOOK.md).
- **Selesai jika:** semua input operasional dilakukan di Goldengrove dan sistem lama tidak lagi ditulis.

### Fase 9 — Setelah MVP
Kandidat: WhatsApp API berbayar (ditunda, D-023), sinkron AYO (OQ-10), Competition M16 ("Coming soon", D-026). Self-booking (Fase 6a) dan promo/voucher (M17, D-021) sudah masuk lingkup. Payment gateway tidak dipakai (A-009). Persiapan VPS: provider dan spesifikasi OQ-33 (D-025).

## 3. Prioritas bila jadwal mundur

1. Keamanan sistem lama (Fase 3) tidak boleh ditunda.
2. Booking, harga, dan billing lebih penting daripada laporan dan mode TV.
3. Laporan lanjutan dan notifikasi bisa menyusul setelah cut-over.
4. Bila jadwal mundur, portal pelanggan (Fase 6a) ditunda sebelum modul operasional internal, kecuali OQ-25 memutuskan sebaliknya.
