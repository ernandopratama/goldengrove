# Backend Architecture — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Rancangan backend Laravel. Seluruh isi berstatus `PLANNED`; belum ada kode. Sumber kebenaran tingkat 4 — bila bertentangan dengan [BUSINESS_RULES](../product/BUSINESS_RULES.md) atau [PRD](../product/PRD.md), dokumen itu yang menang.

## 1. Gaya arsitektur — `PLANNED`

- **Modular monolith**: satu aplikasi Laravel, kode dikelompokkan per domain (modul M01–M17 di [PRD](../product/PRD.md) §5).
- Laravel bawaan dipakai lebih dulu (Eloquent, FormRequest, Policy, Queue, Scheduler). Paket pihak ketiga hanya ditambah dengan alasan tercatat di [DECISION_LOG](../project-management/DECISION_LOG.md).
- Logika bisnis tidak ditaruh di controller, view, atau model observer tersembunyi; tempatnya di **Action** (satu kasus pakai) dan **Service** (perhitungan murni).

## 2. Struktur folder — `PLANNED`

```text
app/
  Domain/
    Auth/            # M01
    Users/           # M02  Models, Policies, Actions; Role, Permission (RBAC dinamis, D-032)
    MasterData/      # M03  Court, ClassType, Coach, Staff, CourtRate, PeakHour, CoachRate, Package, ...
    Booking/         # M04  Booking, BookingSession, SessionParticipant
      Actions/       #      CreateBooking, UpdateSessionStatus, RescheduleBooking, CancelBooking,
                     #      SubmitSelfBooking, ApproveBooking, RejectBooking, ExpireBooking (D-014)
      Services/      #      ConflictChecker, BookingCodeGenerator, ChangeDeadlinePolicy (H-1, D-015)
      Policies/
    Players/         # M05  Player, PlayerAlias; Services/ActivityStatusCalculator
    Academy/         # M06  AcademyEnrollment, PackageCredit, PackageUsage
    Billing/         # M07  Invoice, Payment, PaymentProof, BookingLine; Services/PricingEngine
    Commissions/     # M08  Services/CommissionEngine; CommissionRule, CommissionPeriod, CommissionSlip (D-022)
    Reporting/       # M09  Query objects, tanpa tulis data
    Display/         # M10  Layar TV
    Notifications/   # M11  Reminder (pelanggan dan coach; manual wa.me, D-023)
    Activity/        # M12  ActivityLog
    Settings/        # M13
    Promotions/      # M17  Promotion, Voucher, VoucherRedemption (D-021)
    Migration/       # M14  Importer, NameMatcher, ReconciliationReport
  Http/
    Controllers/     # tipis: validasi → Action → response
    Requests/        # FormRequest per aksi
    Middleware/
database/
  migrations/ seeders/ factories/
tests/
  Unit/Domain/...    # PricingEngine, CommissionEngine, ConflictChecker
  Feature/...
```

## 3. Mesin harga (M07) — `PLANNED`

- `PricingEngine` adalah service **murni**: input data sesi + master tarif yang berlaku, output rincian harga. Tidak membaca request, tidak menulis database.
- Mengimplementasikan BR-30 s.d. BR-38 dengan urutan sama seperti rumus lama, termasuk pembulatan ke rupiah.
- Tarif dipilih berdasarkan **tanggal berlaku terbaru ≤ tanggal sesi** (BR-30, BR-34).
- Aturan yang masih terbuka (BR-32 → OQ-06, BR-33 → OQ-05) dibuat sebagai konfigurasi/master, bukan konstanta.
- **Promo dan voucher (M17, D-021):** diterapkan oleh `PricingEngine` lewat data promo yang berlaku. **Urutan penerapan terhadap diskon court dan diskon paket belum diputuskan** (OQ-34); engine dirancang agar urutan dapat diatur tanpa mengubah transaksi lama (snapshot, BR-39).
- Hasilnya disimpan sebagai **snapshot** di `booking_lines` saat booking dibuat atau diubah (BR-39). Perubahan master tidak menghitung ulang transaksi lama kecuali lewat aksi eksplisit "hitung ulang" yang tercatat di activity log.

Tanda tangan ilustratif:

```php
PricingEngine::quote(SessionInput $session, RateBook $rates): PriceBreakdown
// PriceBreakdown: courtGross, courtDiscount, courtNet, coachingPerPax, coachingTotal,
//                 packageDiscount, ballBoyFee, grandTotal  (semua int Rupiah)
```

## 4. Mesin komisi (M08) — `PLANNED`

- `CommissionEngine` murni, mengimplementasikan urutan fallback BR-80 dan BR-81 sebagai **aturan awal (seed)**.
- Aturan komisi adalah **data berparameter berlaku-mulai** di tabel `commission_rules` yang dapat diubah admin berizin lewat UI (D-022, FR-91). Tidak ada evaluasi ekspresi rumus bebas (A-013, asumsi): jenis aturan terbatas (flat, persen, per jam, per peserta) agar aman dan dapat diuji.
- Perubahan aturan memerlukan permission dan tercatat di activity log (FR-94).
- Komisi dihitung dari snapshot sesi yang aktif (bukan Dibatalkan/Reschedule, BR-28).
- Periode komisi bisa **ditutup** (dikunci) dan menghasilkan **slip komisi** (BR-108, FR-92, FR-93); setelah ditutup, perubahan sesi di periode itu memerlukan aksi koreksi yang tercatat. Aturan membuka kembali periode belum diputuskan.

```php
CommissionEngine::forSession(SessionSnapshot $s, CommissionRuleBook $rules): CommissionResult
```

## 5. Booking dan pencegahan bentrok (M04) — `PLANNED`

- `CreateBooking` berjalan dalam **satu transaksi database**:
  1. Kunci baris sesi yang berpotensi bentrok (`SELECT … FOR UPDATE` pada sesi aktif di court/coach dan tanggal yang sama).
  2. Jalankan `ConflictChecker` (BR-23, BR-24; Off-Court dikecualikan untuk court, BR-03; status Dibatalkan/Reschedule diabaikan).
  3. Bila bentrok dan tidak ada override yang sah → batal dengan pesan jelas.
  4. Buat `bookings`, satu `booking_sessions` per court, peserta, `booking_lines` (snapshot harga).
  5. Catat activity log.
- Kode booking dibuat oleh `BookingCodeGenerator` (alfabet BR-26) dan dijamin unik oleh **unique index**; bila tabrakan, ulangi.
- Override bentrok hanya untuk role yang diberi permission khusus (D-032, BR-25), wajib alasan tercatat. Detail pihak yang terkena batas menunggu OQ-30.
- `RescheduleBooking` dan `CancelBooking` memeriksa `ChangeDeadlinePolicy`: perubahan/pembatalan **paling lambat H-1**, dihitung dari **tanggal jadwal** (D-015, D-020, BR-100): sesi tanggal T dapat diubah paling lambat pada tanggal T−1. Aturan ini diletakkan di service `ChangeDeadlinePolicy`, bukan di controller atau view. Batas jam akhir pada hari H-1, pihak yang terkena batas, dan override setelah batas menunggu OQ-30; parameter dibuat konfigurasi, bukan konstanta. DP/refund menunggu OQ-31.
- Pengecekan ketersediaan juga dipanggil sebelum simpan untuk umpan balik cepat di UI, tetapi keputusan akhir selalu di dalam transaksi.

## 5a. Self-booking dan approval bukti bayar (M04/M07) — `PLANNED`

Berdasarkan D-014, A-008, A-009. Detail alur yang masih terbuka: OQ-29.

State booking hasil self-booking (rancangan, bukan keputusan final):

```mermaid
stateDiagram-v2
  [*] --> draft: pelanggan memilih slot
  draft --> menunggu_approval: bukti bayar diunggah (BR-96)
  draft --> kedaluwarsa: tidak diajukan sebelum batas
  menunggu_approval --> disetujui: admin approve (BR-97)
  menunggu_approval --> ditolak: admin tolak + alasan
  menunggu_approval --> kedaluwarsa: tidak diproses sebelum batas (OQ-29)
  disetujui --> dibatalkan: batal paling lambat H-1 (BR-100)
  ditolak --> [*]
  kedaluwarsa --> [*]
  dibatalkan --> [*]
```

- `SubmitSelfBooking` memakai `ConflictChecker` di dalam transaksi yang sama dengan `CreateBooking` (BR-98). Apakah slot ditahan selama `menunggu_approval`, dan berapa lama, menunggu OQ-29; bila ditahan, `ExpireBooking` dijalankan scheduler dan melepas slot.
- `ApproveBooking` / `RejectBooking` hanya untuk role yang memegang permission approval (D-032; pemisahan tugas dengan Finance: OQ-35), mencatat pelaku, waktu, dan alasan di `activity_logs`, lalu membuat/mengubah `payments` dan status bayar. Aksi dibuat idempoten dan memakai kunci baris agar dua admin tidak memutuskan bersamaan.
- Pembayaran dilakukan di luar sistem lewat transfer; tidak ada payment gateway (A-009).

### Penanganan unggah bukti bayar (`PLANNED`)

- Validasi di server: tipe MIME dan ekstensi diperiksa dari isi file (bukan dari nama), batas ukuran, jumlah file per booking. Nilai final format dan ukuran menunggu OQ-29.
- Simpan di disk **privat** (di luar `public/`), dengan nama acak; hanya metadata (path, MIME, ukuran, hash, pengunggah) disimpan di `payment_proofs`.
- Akses file lewat route terotorisasi (pemilik booking atau peran berwenang) atau URL bertanda tangan berumur pendek; tidak ada URL langsung ke file.
- Pertimbangkan membuang metadata EXIF dan memindai malware sebelum disimpan (belum diputuskan).
- Hash file dipakai untuk mendeteksi bukti yang sama diunggah berulang pada booking berbeda.

## 6. Validasi dan otorisasi — `PLANNED`

- Setiap endpoint tulis memakai **FormRequest** (tipe, wajib, enum status, jam selesai > jam mulai, court aktif, maksimal 4 peserta).
- Otorisasi memakai **Policy** per model dan **Gate** untuk aksi lintas model (mis. `close-commission-period`). Role internal: Superadmin, Admin 1–3, Owner, Finance (D-013). **RBAC dinamis (D-032):** role dan permission disimpan di database dan dikelola Superadmin (FR-96); Gate/Policy memeriksa **nama permission** (mis. `booking.override-conflict`, `commission.close-period`, `promo.manage`), bukan nama role. Seed awal: Superadmin semua; Owner semua laporan; Finance invoice, pembayaran, komisi, laporan keuangan; Admin operasional (BR-104). Hanya permission `role.manage` (Superadmin) yang boleh mengubah matriks; Superadmin terakhir tidak boleh kehilangan akses. Pustaka RBAC (mis. paket pihak ketiga) belum dipilih. Coach tidak punya akun (D-019). Pelanggan memakai Policy kepemilikan (hanya data miliknya).
- Input yang tampil kembali di UI selalu di-escape (menutup SEC-03).

## 7. Antrean, scheduler, cache — `PLANNED`

| Fitur | Driver | Contoh pemakaian |
|---|---|---|
| Queue | `database` | Ekspor laporan besar, import M14, reminder otomatis bila WhatsApp API berbayar dibuat nanti (ditunda, D-023). |
| Scheduler | `schedule:run` via cron | Rekap status keaktifan pemain harian, pembersihan sesi login kedaluwarsa, backup (hosting: VPS, D-025; detail OQ-33). |
| Cache | `database` | Master tarif dan pengaturan; dikosongkan saat master berubah. |
| Session | `database` | Login. |

## 8. Activity log (M12) — `PLANNED`

- Tabel `activity_logs`: pelaku, aksi, tipe & ID subjek, nilai sebelum/sesudah (JSON, tanpa data sensitif penuh), IP, waktu.
- Dicatat dari Action, bukan dari observer otomatis, agar konteks (alasan override, dsb.) ikut tersimpan.

## 9. Pipeline import (M14) — `PLANNED`

```mermaid
flowchart LR
  X[Ekspor xlsx CMS] --> R[Reader per sheet]
  R --> M[Master importer<br/>Referensi & Data Master]
  R --> P[Player importer<br/>Database Peserta]
  R --> N[NameMatcher<br/>nama Log Sesi → pemain / alias / anonim / perlu tinjau]
  N --> B[Booking importer<br/>kelompok per kode booking atau tanggal+jam+kelas+peserta1]
  B --> C[ReconciliationReport<br/>AI/AJ lama vs hasil engine]
```

- Idempoten: bisa dijalankan ulang di database kosong (staging) sampai rekonsiliasi lolos.
- Baris yang rumus lamanya rusak (rentang 1101/1102) ditandai sebagai pengecualian.
- Cakupan disetujui (D-033): **data November 2026** (sesi 1 November sampai akhir bulan berjalan), booking mendatang, pemain terkait, dan paket aktif. Sumber `Reminder Log` menunggu OQ-09.

## 10. Kelompok route — `PLANNED`

| Grup | Prefix | Middleware | Isi |
|---|---|---|---|
| Publik | `/` | `guest` | Login, reset password, pendaftaran pelanggan (bila disetujui, OQ-29) |
| Pelanggan | `/me` | `auth` + Policy kepemilikan, rate limit | Ketersediaan, ajukan booking, unggah bukti bayar, status booking, invoice miliknya (D-014) |
| Aplikasi | `/app` | `auth`, `verified` bila dipakai | Jadwal, booking, pemain, academy, billing, laporan |
| Admin | `/app/admin` | `auth` + Gate per permission (D-032) | Pengguna, role dan permission, master tarif, aturan komisi, promo/voucher, pengaturan, activity log |
| Approval | `/app/approvals` | `auth` + Gate permission approval (D-032) | Antrean booking menunggu approval, tinjau bukti bayar, approve/tolak |
| Layar TV | `/display/{token}` | token signed, read-only | Ketersediaan court; menampilkan nama dan inisial sesuai D-029 (format A-014); tautan tidak dapat ditebak (SR-06a) |
| Invoice bertanda tangan | `/i/{signed}` | `signed` | Hanya bila FR-76 disetujui |

Tidak ada API publik di MVP. Route `/me` adalah halaman web berautentikasi, bukan API publik.

## 11. Konvensi data

- Uang `unsignedBigInteger` Rupiah (NFR-05). Zona waktu aplikasi `Asia/Jakarta` (**diputuskan D-018**) dan locale default `id` dengan fallback `en` (D-031); tanggal sesi disimpan sebagai date + time lokal (NFR-06).
- Enum status disimpan sebagai string dan dipetakan ke PHP enum.
- Detail tabel: [DATABASE](../database/DATABASE.md). Standar kode: [CODE_STANDARDS](../quality/CODE_STANDARDS.md). Uji: [TESTING_STRATEGY](../quality/TESTING_STRATEGY.md).

## 12. Riwayat versi

### v0.3 — 2026-11-16
- D-019 s.d. D-033: RBAC dinamis berbasis permission, M17 Promotions, aturan komisi berparameter + tutup periode + slip, H-1 dari tanggal jadwal, override bentrok berbasis permission, cakupan import disetujui, bilingual, VPS.

### v0.2 — 2026-11-16
- Menambah §5a (self-booking, state approval, penanganan unggah bukti bayar), aturan H-1, route `/me` dan `/app/approvals`, peran D-013, cakupan import November (D-016), zona waktu diputuskan (D-018).

### v0.1 — 2026-11-14
- Draft awal.
