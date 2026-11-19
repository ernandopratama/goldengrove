# Project Overview — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Gambaran produk dan konteks bisnis. Kebutuhan rinci ada di [PRD](product/PRD.md); aturan di [BUSINESS_RULES](product/BUSINESS_RULES.md). Fakta sistem lama bersumber dari audit 2026-11-14.

## 1. Apa itu Goldengrove

Goldengrove adalah sistem operasional baru untuk **Golden Grove Padel Academy**, venue padel dengan 4 court dan area Off-Court, buka 06:00–22:00 [SC]. Sistem ini menggantikan Google Apps Script + Google Sheets dengan website Laravel + MySQL (D-001, D-003).

## 2. Masalah yang diselesaikan

Sistem lama berjalan, tetapi:

- Web app terbuka tanpa login; data pemain dan nomor WA bisa dilihat dan CMS bisa ditulis siapa pun yang punya URL (SEC-01, SEC-02).
- Identitas pemain hanya teks nama; 202 dari 348 nama peserta di `Log Sesi` tidak cocok dengan Database Peserta [GS].
- Rumus pengecek bentrok dan paket hanya menjangkau sampai baris 1101/1102, sementara data sudah sampai baris 1237 [GS].
- Kapasitas baris dibatasi manual (2000), harga dihitung ulang oleh rumus (tidak ada snapshot), tidak ada audit trail [SC][GS].
- Bentrok jadwal hanya peringatan dan bisa dipaksa simpan [SC].

## 3. Tujuan

| Tujuan | Ukuran keberhasilan (usulan, belum diputuskan) |
|---|---|
| Operasional booking yang aman dan tanpa bentrok | Tidak ada double booking court/coach yang tersimpan tanpa izin. |
| Tagihan dan komisi akurat | Hasil hitung sistem baru sama dengan rumus lama pada data rekonsiliasi (BR-30 s.d. BR-38, BR-80). |
| Data pemain bersih dan terlindungi | Setiap peserta terhubung ke satu ID pemain atau ditandai anonim; akses hanya untuk pengguna login. |
| Laporan untuk manajemen | Omzet, okupansi, komisi, dan retensi tersedia tanpa rumus manual. |

## 4. Pengguna

| Pengguna | Kebutuhan | Status peran |
|---|---|---|
| Superadmin | Mengelola pengguna, role, permission, dan pengaturan sistem. | Diputuskan (D-013, D-032): semua akses; satu-satunya yang mengubah permission |
| Owner / manajemen (Rifan Heriyadi, D-030) | Omzet, okupansi, komisi, status CRM, pengaturan tarif. | Diputuskan: semua laporan (seed D-032) |
| Finance | Bukti bayar, invoice, pembayaran, komisi, laporan keuangan. | Diputuskan (seed D-032) |
| Admin 1–3 / front desk | Input booking (sering dari HP), cek bentrok, invoice, ubah status, reminder WA, approve/tolak bukti bayar self-booking. | Diputuskan: Admin 1–3 hak sama (D-032). **Chania = Admin 1 (admin kepala)** tanpa hak tambahan (D-030) |
| Coach | Menerima pengingat jadwal lewat WhatsApp. | **Tidak punya akun** (D-019) |
| Ball boy | Komisi per jam. Tidak punya akses di sistem lama. | Tidak punya akun (komisi dilihat lewat laporan dan slip) |
| Pemain / pelanggan | Memesan sendiri, mengunggah bukti bayar, melihat status booking dan invoice miliknya; menerima reminder dan tagihan via WA; melihat mode TV di lobi. | Self-booking masuk lingkup (D-014); detail → OQ-29 |

## 5. Layanan yang dikelola

- Sewa court (tanpa coaching).
- Coaching per sesi: Private, Semi-Private (Duo), Trio, Group/Clinic, Kids Academy, Ladies Clinic.
- Academy bulanan dengan kuota sesi (BR-70, BR-71).
- Paket coaching 5x/10x/15x dan Grove Team (BR-72).
- Add-on ball boy (BR-37).
- Program komunitas di template mingguan (League Night, Americano, Mexicano, Mabar). Pengelolaan turnamen: "Coming soon" (D-026).
- Kanal bayar: AYO, TRANSFER, QRIS, CASH (BR-27). Booking via AYO dicatat manual (→ OQ-10).

## 6. Sistem lama dan benchmark

### 6.1 Sistem lama

| Komponen | Fungsi |
|---|---|
| Google Sheets "Coaching Management System" | Database dan mesin hitung: Log Sesi, Database Peserta, Academy, Paket, master tarif, laporan, komisi. |
| Apps Script Control Center | Beranda KPI, jadwal live grid court × jam, community dashboard, input sesi dari HP, invoice ber-kode booking, reminder WA (wa.me), mode TV. |

Detail: [SYSTEM_OVERVIEW](architecture/SYSTEM_OVERVIEW.md), [DATABASE](database/DATABASE.md).

### 6.2 Benchmark AYO (D-005)

| Aspek AYO | Relevansi untuk Goldengrove |
|---|---|
| Kalender anti double-booking, booking manual/walk-in | Relevan (M04). |
| Status bayar, DP + pelunasan, kebijakan refund pilihan venue | Relevan (M07). Batas ubah/batal H-1 diputuskan (D-015); DP/refund → OQ-31. |
| Dashboard omzet, reservasi, okupansi | Relevan (M09). |
| Voucher dan promo dengan tracking | Relevan: masuk lingkup (M17, D-021). |
| Membership package, rating coach | Post-MVP. |
| Format kompetisi liga/gugur/grup | "Coming soon" (M16, D-026). |
| Marketplace multi-venue, sparring, saldo host, MatchCam | Tidak relevan. |

AYO tidak punya model academy (kurikulum, kuota paket, komisi coach). Di bagian itu Goldengrove harus mempertahankan kekuatannya sendiri. Desain Goldengrove orisinal; tidak menyalin aset atau desain AYO.

## 7. Ruang lingkup

- **MVP (usulan):** modul M01–M14 dengan pembagian prioritas di [MVP_SCOPE](product/MVP_SCOPE.md).
- **Masuk lingkup produk (D-014):** portal pelanggan / self-booking dengan bukti bayar dan approval admin; prioritas rilis menunggu OQ-25 dan OQ-29.
- **Masuk lingkup produk (D-021):** M17 Promotions & Vouchers (CRUD promo dan voucher oleh admin); prioritas rilis menunggu OQ-25 dan OQ-34.
- **Setelah MVP:** M15 Integrations (WhatsApp API berbayar ditunda, D-023), M16 Competition ("Coming soon", D-026). Payment gateway tidak dipakai (A-009).
- **Di luar lingkup:** marketplace multi-venue, aplikasi mobile native.

Semua ruang lingkup berstatus `PLANNED` dan menunggu keputusan OQ terkait. Migrasi data dibatasi pada bulan November 2026, ditambah booking mendatang dan pemain/paket terkait (D-016, D-033). Antarmuka bilingual Indonesia dan Inggris, default Indonesia (D-031).

## 8. Batasan dan prinsip

- Modular, scalable, maintainable, secure (D-004).
- Konfigurasi terpisah per proyek dan per lingkungan (D-007, D-008).
- Sistem lama tidak boleh diubah selama migrasi; hanya dibaca.
- Tanggal target belum ditetapkan; bergantung pada OQ P0. Lihat [ROADMAP](ROADMAP.md).
