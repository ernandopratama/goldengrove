# Database — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-12-14 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Dokumentasi database lama (Google Sheets "Coaching Management System") dan rancangan database baru (MySQL). Seluruh skema baru berstatus `PLANNED`; tabel aplikasi v6 yang sudah punya migration ada di §3.0. Aturan perhitungan mengacu ke [BUSINESS_RULES](../product/BUSINESS_RULES.md). Sumber fakta lama: ekspor `Coaching Management System.xlsx` 13-11-2026 (A-002).
> ID spreadsheet, nama pemain, nomor telepon, dan nama pribadi sengaja tidak dicantumkan.

## 1. Database lama (Google Sheets) — fakta audit

### 1.1 Daftar sheet

| Sheet | Peran | Ditulis oleh |
|---|---|---|
| `Panduan` | Panduan pemakaian CMS. | Manual |
| `Jadwal Mingguan` | Template program rutin (academy, komunitas, open booking) dan grid mingguan dari Log. | Manual + rumus |
| `Log Sesi` | **Tabel transaksi utama.** 1 baris = 1 sesi per court, maks 4 peserta. Header baris 4, data mulai baris 5, kapasitas rumus/named range sampai baris 2000. | Form input, `ubahSesi`, manual, rumus |
| `Academy` | Pendaftaran & pembayaran bulanan academy (murid, paket, bulan, harga, tgl bayar, status, kuota, terlaksana, sisa). | Manual + rumus |
| `Database Peserta` | CRM pemain: ID `GG-###` dari nomor baris, nama, panggilan, WA, gender, tgl lahir, usia, level, jenis member, paket aktif, sisa sesi, tgl gabung, coach utama, plus kolom analitik (total, favorit, spending, CLV, status CRM). | Manual, `daftarkanPeserta_`, rumus |
| `PAKET KHUSUS` | Kuota, terpakai, sisa, diskon, terakhir main, status, tagihan per pemain berpaket. | Rumus (FILTER/UNIQUE) |
| `Papan Harian` | Papan court × jam untuk satu tanggal. | Rumus |
| `Kalender Bulanan` | Rekap harian & per coach; pemilih tahun/bulan untuk laporan lain. | Rumus |
| `Grid Jam Bulanan` | Heatmap okupansi court per jam sebulan. | Rumus |
| `Ringkasan` | Dashboard sesi, pendapatan, per coach/kelas/court. | Rumus |
| `Analisis Omzet` | Omzet coaching/academy/court per periode vs bulan lalu. | Rumus |
| `Komisi Coach` | Rekap komisi per coach. | Rumus |
| `Referensi & Data Master` | Semua master & dropdown (16 blok, lihat 1.3). | Manual |
| `Komisi Ball Boy` | Rekap jam & komisi ball boy. | Rumus |
| `Reminder Log` | Log reminder (ID `reminder-session-N-nama`). Penulisnya tidak ada di source yang diaudit (OQ-09). | Proses tidak diketahui |
| `Ringkasan_CADANGAN` | Cadangan Ringkasan (hidden). | — |

Spreadsheet "Monitor" (terikat ke proyek Control Center) memiliki sheet `Log Reminder` dan `PLAYER DATABASE`; isinya tidak tersedia untuk audit (OQ-09, A-004).

### 1.2 Kamus kolom `Log Sesi`

| Kol | Nama | Jenis | Isi / rumus ringkas |
|---|---|---|---|
| A | No | Rumus | Nomor urut dari nomor baris. |
| B | Tanggal | Manual | Tanggal sesi. |
| C | Hari | Rumus | Nama hari dari B. |
| D | Jam Mulai | Manual | Waktu. |
| E | Jam Selesai | Manual | Waktu. |
| F | Durasi (menit) | Rumus | (E − D) × 1440. |
| G | Jenis Kelas | Manual | Dropdown `KELAS_LIST`. |
| H | Kap. Maks | Rumus | Lookup kapasitas kelas. |
| I | Payment Method | Manual | AYO / TRANSFER / QRIS / CASH. Named range-nya bernama `LOG_LEVEL` (nama tidak cocok). |
| J | Coach | Manual | Dropdown `COACH_LIST` atau "Tanpa Coach". |
| K | Lapangan | Manual | Court 1–4 / Off-Court. |
| L–O | Peserta 1–4 | Manual | Teks nama bebas (bukan referensi ID). |
| P | Jml Peserta | Rumus | COUNTA L:O. |
| Q | Cek Kapasitas | Rumus | "Lebih" bila P > H. |
| R | Biaya/Peserta | Rumus (array) | BR-34. |
| S | Total | Rumus | P × R (BR-35). |
| T | Status Sesi | Manual / `ubahSesi` | Terjadwal / Selesai / Dibatalkan / Reschedule. |
| U | Status Bayar | Manual | Lunas / DP / Belum Bayar. |
| V | Cek Court | Rumus | Bentrok court; **rentang hanya sampai baris 1101**. |
| W | Cek Coach | Rumus | Bentrok coach; **rentang hanya sampai baris 1101**. |
| X | Catatan | Manual | Teks. |
| Y | Key | Rumus | `tanggal|court|jam`. |
| Z | Label | Rumus | Label tampilan. |
| AA | Biaya Court | Rumus (array) | BR-30 s.d. BR-32. |
| AB | ADD On Ball Boy | Rumus | BR-37. |
| AC | Ball Boy | Manual / `ubahSesi` | Nama petugas. |
| AD | Diskon Court | Manual | Opsi diskon (pecahan 0–1). |
| AE | Court Net | Rumus | BR-33. |
| AF | Paket Coaching | Manual | Tanpa Paket / Paket 5x/10x/15x / Grove Team. |
| AG | Diskon Coaching % | Rumus | Lookup paket. |
| AH | Diskon Coaching Rp | Rumus | BR-36. |
| AI | Grand Total | Rumus | BR-38. |
| AJ | Komisi Coach | Rumus (array) | BR-80. |
| AK | Label Mingguan | Rumus | Label untuk Jadwal Mingguan. |
| AL | Pakai Ball Boy | Manual | Ya / Tidak. |
| AM | Kode Booking | Manual / form | 8 karakter (BR-26). |

### 1.3 Named range dan master

Sekitar 90 named range. Kelompok utama:

| Kelompok | Contoh | Isi |
|---|---|---|
| Kolom Log | `LOG_TGL`, `LOG_COURT`, `LOG_COACH`, `LOG_P1`…`LOG_P4`, `LOG_STATUS`, `LOG_GRAND`, `LOG_KOMISI` | Kolom `Log Sesi` baris 5–2000. |
| Kelas | `KELAS_TABLE`, `KELAS_LIST`, `KELAS_KAP`, `KELAS_HARGA`, `SEWA_COURT` | Jenis kelas (BR-11). |
| Dropdown | `COACH_LIST`, `COURT_LIST`, `STATUSSESI_LIST`, `STATUSBAYAR_LIST`, `GENDER_LIST`, `MEMBER_LIST`, `LEVEL_LIST`, `BALLBOY_LIST`, `JAM_LIST`, `BULAN_LIST`, `TAHUN_LIST` | Pilihan isian. |
| Tarif court | `TARIF_KEY`, `TARIF_HARGA`, `TARIF_MULAI`, `PEAK_HARI`, `PEAK_START`, `PEAK_END` | BR-30, BR-31. |
| Tarif coach | `TARIFC_COACH`, `TARIFC_HEAD`, `TARIFC_BODY`, `TARIFC_KEY`, `TARIFC_MULAI`, `SKEMA_KELAS`, `SKEMA_FIX` | BR-34. |
| Diskon | `PAKET_TABLE`, `PAKET_LIST`, `DISKCOURT_LIST`, `DISKCOURT_DEF` | BR-33, BR-36. |
| Komisi | `KOMC_*`, `SKEMA_METODE`, `SKEMA_NILAI`, `KOMISI_PCT`, `BALLBOY_FEE`, `BALLBOY_KOMISI` | BR-37, BR-80, BR-81. |
| Promo | `PROMO_*` | Belum dipakai rumus harga (A-005). |
| CRM | `CRM_AKTIF`, `CRM_RETURN`, `CLV_BULAN`, `LEVEL_NUM`, `KELAS_COURT` | Ambang CRM sheet (BR-64, OQ-23). |
| Periode laporan | `AKTIF_TAHUN`, `AKTIF_BULAN`, `P_*` | Pemilih periode di Kalender Bulanan. |

### 1.4 Volume data (snapshot 13-11-2026)

| Data | Jumlah |
|---|---|
| Sesi di `Log Sesi` | 1.233 baris bertanggal (Des 2024 – Des 2026), 28 di antaranya terjadwal setelah 14-11-2026 |
| Sesi berkode booking | 387 baris |
| Distribusi status sesi | Selesai 1.152 · Terjadwal 69 · Reschedule 11 · Dibatalkan 1 |
| Distribusi status bayar | Lunas 1.154 · Belum Bayar 67 · DP 12 |
| Jenis kelas terbanyak | Sewa Court 548 · Private 305 · Semi-Private 272 · Academy · Court 63 |
| Metode bayar terisi | AYO 136 · TRANSFER 113 (sisanya kosong) |
| `Database Peserta` | 165 pemain (157 dengan WA) |
| Nama peserta unik di Log | 348 (web app lama menghitung ±350 player) |
| `Academy` | 27 pendaftaran |
| `Reminder Log` | 512 baris |

### 1.5 Temuan kualitas data

| # | Temuan | Dampak migrasi |
|---|---|---|
| Q1 | Identitas pemain hanya teks nama di L–O; 202 dari 348 nama di Log tidak ada di `Database Peserta`. | Perlu pemetaan nama → pemain (§6). |
| Q2 | Nama berupa angka ("1", "2", "3") dan nama anonim. | Diperlakukan sebagai peserta anonim atau dipetakan manual. |
| Q3 | 3 nama ganda di `Database Peserta`. | Deduplikasi sebelum import. |
| Q4 | ID `GG-###` dihitung dari nomor baris, sehingga berubah bila baris bergeser. | ID lama tidak bisa dipakai sebagai kunci; simpan sebagai `legacy_code` saja. |
| Q5 | Rumus cek bentrok (V, W) hanya sampai baris 1101; `PAKET KHUSUS` sampai 1102; data sampai 1237. | Bentrok/paket untuk baris baru tidak dicek di sheet. Rekonsiliasi harus memakai hitungan ulang, bukan kolom V/W. |
| Q6 | Kolom AL berisi "⚠ coach kosong" pada 37 baris. | Normalisasi ke Ya/Tidak. |
| Q7 | Payment Method kosong pada ±80% baris. | Metode bayar historis tidak lengkap. |
| Q8 | Kode booking hanya 387 baris; baris sebelum 707 dan sebagian baris manual tidak berkode. | Import mengelompokkan booking dengan aturan `IsiKodeBooking` (tanggal + jam + kelas + peserta 1). |
| Q9 | `Reminder Log` CMS memiliki pergeseran kolom (nama court masuk kolom Status). | Import reminder opsional; perlu pembersihan (OQ-09). |
| Q10 | Ambang CRM berbeda antara kode dan sheet. | OQ-23. |

## 2. Konvensi database baru — `PLANNED`

| Item | Konvensi |
|---|---|
| Engine | MySQL versi stabil terbaru (D-003), InnoDB, charset `utf8mb4`, collation `utf8mb4_unicode_ci` atau default versi terpilih. |
| Primary key | `id` BIGINT UNSIGNED auto increment. |
| Kode publik | Kode yang tampil ke pengguna (kode booking, nomor invoice, kode pemain) adalah kolom terpisah ber-index `UNIQUE`, bukan `id`. |
| Timestamp | `created_at`, `updated_at` di semua tabel. |
| Soft delete | `deleted_at` hanya untuk master dan pemain yang dirujuk transaksi. Transaksi keuangan tidak dihapus; dibatalkan dengan status. |
| Uang | Integer Rupiah (`BIGINT` / `INT UNSIGNED`), tanpa desimal. |
| Persentase | `DECIMAL(5,4)` sebagai pecahan (0.5 = 50%). |
| Waktu | Zona waktu aplikasi `Asia/Jakarta` (**diputuskan D-018**). Tanggal sesi `DATE`, jam `TIME` (waktu lokal venue). Kolom audit `TIMESTAMP` mengikuti zona waktu aplikasi. |
| Foreign key | `ON DELETE RESTRICT` default. Pengecualian dicatat per tabel. |
| Enum | `VARCHAR` + PHP backed enum, bukan tipe `ENUM` MySQL. |
| Snapshot | Harga, diskon, komisi yang sudah ditagih disimpan pada transaksi (BR-39). |
| Penamaan | Tabel jamak snake_case bahasa Inggris (lihat [CODE_STANDARDS](../quality/CODE_STANDARDS.md)). |
| Bahasa | Kolom nama/label master yang tampil ke pengguna disimpan dalam bahasa default (Indonesia); terjemahan Inggris lewat file bahasa aplikasi, kecuali OQ-27 memutuskan kolom terjemahan di database (D-031). |

## 3. Rancangan skema — `PLANNED`

### 3.0 Tabel aplikasi v6 — `IMPLEMENTED` (D-047)

Migration `database/migrations/2026_12_10_000001_*` s.d. `_000005_*`; nama kolom mengikuti v6, uang Rupiah integer, ID string.

| Tabel | Isi | Terbaca tanpa sesi staf |
|---|---|---|
| `courts`, `class_types`, `academy_plans`, `discount_reasons` | Referensi | Ya |
| `staff` | Coach & ball boy: nama, peran, WA, harga flat | Hanya nama & peran |
| `business_settings` | Pasangan kunci-nilai data usaha | Hanya brand, alamat, WA, Instagram |
| `class_prices`, `court_rates`, `message_templates` | Harga, tarif, template WA | Tidak |
| `desk_codes` | Staf aplikasi: nama, peran, HMAC kode, aktif | Tidak (tidak diekspos) |
| `customers` | Nama, WA, kode `C00001` | Hanya nama depan lewat jadwal publik |
| `bookings` | Kode 8 karakter (BR-26), customer, kelas, kanal, skema harga | Tidak |
| `booking_sessions` | Satu sesi per court: waktu, court, coach, ball boy, status, snapshot harga, diskon, komisi; soft delete | Waktu, court, coach, kelas, status |
| `booking_session_customer` | Peserta per sesi | Tidak |
| `academy_enrollments` | Murid, paket, periode, kuota, harga disepakati | Tidak |
| `packages` | Paket sesi coaching per customer: nama, jumlah sesi, berlaku sampai (D-050). Kuota terpakai dihitung dari `booking_sessions.package_id`, tidak disimpan | Tidak |
| `proof_inbox` | Antrean bukti transfer dari Pintasan iPhone (berkas di disk privat, terhapus setelah 14 hari) | Tidak |
| `desk_secrets` | Rahasia aplikasi terenkripsi (kunci kotak masuk) | Tidak |
| `online_orders` | Booking online pelanggan: cara bayar, status, nominal, bukti, batas tahan slot (D-052) | Ya |
| `invoices`, `invoice_items` | Invoice (nomor `INV/YYYYMM/NNNN`, `draft`/`sent`/`void`) dan isinya (sesi atau paket) | Tidak |
| `payments`, `payment_allocations` | Uang masuk dan pembagiannya ke sesi/paket; pembayaran tidak dihapus | Tidak |
| `customer_credits` | Saldo customer (kelebihan bayar, sesi batal) | Tidak |
| `recurring_rules` | Booking berulang mingguan; booking hasilnya menunjuk lewat `bookings.rule_id` | Tidak |
| `ballboy_shifts` | Shift ball boy, satu per orang per hari | Tidak |
| `reminder_log` | Catatan pesan WhatsApp yang dibuka staf | Tidak |

Rancangan §3 di bawah (D-032 dan seterusnya) belum disamakan dengan tabel ini; lihat OQ-42.

Tipe ringkas: `id` = BIGINT UNSIGNED PK; `fk` = BIGINT UNSIGNED FK; `str` = VARCHAR; `money` = BIGINT UNSIGNED Rupiah.

### 3.1 M01/M02 — Authentication, Users & Roles

**users**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| name | str(120) | wajib |
| email | str(190) | unik, wajib |
| password | str(255) | hash bawaan Laravel |
| phone | str(20) null | format 62xxx (BR-60) |
| is_active | boolean | default true |
| player_id | fk null | → players, untuk akun pelanggan self-booking; unik bila terisi (A-008, OQ-29) |
| user_type | str(20) | `staff` / `customer` (D-013, D-014). Tidak ada tipe `coach`: coach tanpa akun (D-019). |
| last_login_at | timestamp null | |
| remember_token, timestamps | | |

**RBAC dinamis (D-032) — `PLANNED`.** Role dan permission disimpan sebagai data dan dikelola oleh Superadmin lewat CRUD (FR-96). Pustaka RBAC (paket pihak ketiga atau implementasi sendiri) **belum dipilih**; struktur di bawah adalah rancangan netral.

| Tabel | Kolom utama | Aturan |
|---|---|---|
| `roles` | id, `name` unik (superadmin, admin_1, admin_2, admin_3, owner, finance, customer), `label`, `is_system` boolean, timestamps | `is_system` melindungi role bawaan dari penghapusan. Admin 1–3 adalah tiga role dengan permission sama pada seed (D-032). |
| `permissions` | id, `name` unik (mis. `booking.create`, `booking.override-conflict`, `payment.approve`, `commission.manage`, `commission.close-period`, `promo.manage`, `role.manage`), `group`, timestamps | Daftar permission ditambah lewat migrasi/seeder saat fitur baru dibuat; Superadmin hanya memberi/mencabut ke role. |
| `role_permissions` | `role_id` fk, `permission_id` fk, unik (role_id, permission_id) | Hanya permission `role.manage` yang boleh mengubah tabel ini; setiap perubahan dicatat di `activity_logs`. |
| `user_roles` | `user_id` fk, `role_id` fk, unik (user_id, role_id) | Aplikasi mencegah Superadmin terakhir kehilangan role atau akun aktif. |

**Seed awal (D-032, dapat diubah Superadmin):** Superadmin semua permission; Owner semua laporan; Finance invoice, pembayaran, komisi, laporan keuangan; Admin 1–3 operasional (BR-104). Chania adalah Admin 1 (admin kepala) tanpa permission tambahan (D-030).

### 3.2 M03 — Master Data

**courts**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| name | str(50) | unik (Court 1–4, Off-Court) |
| is_off_court | boolean | true = tidak dicek bentrok court (BR-03) |
| sort_order | smallint | |
| is_active | boolean | |
| timestamps, deleted_at | | |

**class_types**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| name | str(100) | unik |
| category | str(20) | `court_rental` / `coaching` / `academy` (BR-12) |
| max_participants | tinyint | 1–4 (BR-13) |
| default_duration_minutes | smallint | |
| price_per_participant | money | harga kelas (BR-11) |
| uses_fixed_price | boolean | `SKEMA_FIX` (BR-34) |
| description | text null | |
| is_active, timestamps, deleted_at | | |

**coaches**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| name | str(100) | unik |
| role_title | str(100) null | mis. Head Coach |
| whatsapp | str(20) null | format 62xxx; dipakai pengingat jadwal ke coach (D-019, BR-105) |
| certification | str(190) null | |
| specialization | str(190) null | |
| is_active, timestamps, deleted_at | | |

**staff** (ball boy dan staf non-login)

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| name | str(100) | |
| type | str(20) | `ball_boy` |
| is_active, timestamps, deleted_at | | |

**court_rates**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| day_type | str(10) | `weekday` / `weekend` |
| period | str(10) | `peak` / `off_peak` |
| price_per_hour | money | |
| effective_from | date | tarif terbaru ≤ tanggal sesi (BR-30) |
| is_active | boolean | |
| unique | | (day_type, period, effective_from) |

**peak_hours**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| day_of_week | tinyint | 1 = Senin … 7 = Minggu |
| start_time, end_time | time null | null = tidak ada peak |
| is_active | boolean | |

Aturan BR-32 (Off Peak untuk non-sewa sejak tanggal tertentu) menjadi pengaturan, bukan tanggal hardcode (OQ-06).

**coach_rates**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| coach_id | fk | → coaches |
| participants | tinyint | 1–4 |
| price_per_participant_per_hour | money | |
| effective_from | date | |
| unique | | (coach_id, participants, effective_from) |

**packages**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| name | str(100) | Tanpa Paket, Paket 5x/10x/15x, Grove Team, paket academy |
| type | str(20) | `coaching` / `academy` |
| session_quota | smallint null | null = custom |
| discount_rate | decimal(5,4) | coaching (BR-36) |
| monthly_price | money null | academy (BR-70) |
| validity_days | smallint null | OQ-18, OQ-19 |
| is_active, timestamps, deleted_at | | |

**payment_methods**: `id`, `name` (AYO, TRANSFER, QRIS, CASH), `is_channel` (boolean, true untuk AYO), `is_active`.

**discount_options**: `id`, `label`, `rate` decimal(5,4), `applies_to` (`court`), `is_default_for` (`court_rental` / `non_rental` / null), `is_active` (BR-33, OQ-05).

**commission_rules**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| beneficiary_type | str(20) | `coach` / `ball_boy` |
| coach_id | fk null | null = berlaku umum |
| class_type_id | fk null | null = semua kelas |
| participants | tinyint null | 1–4 |
| method | str(10) | `fixed` / `percent` / `per_hour` |
| value | bigint | Rupiah untuk fixed/per_hour; basis 10000 untuk percent |
| effective_from | date | |
| priority | smallint | urutan fallback BR-80 |

### 3.3 M05 — Players & CRM

**players**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| code | str(20) | unik permanen (mis. `GG-0001`) |
| legacy_code | str(20) null | ID `GG-###` lama, hanya referensi (Q4) |
| name | str(120) | wajib |
| nickname | str(60) null | |
| whatsapp | str(20) null | unik bila terisi, format 62xxx (BR-60) |
| gender | str(1) null | OQ-20 |
| birth_date | date null | OQ-20 |
| level | str(30) null | |
| member_type | str(30) null | |
| main_coach_id | fk null | → coaches |
| joined_at | date null | |
| notes | text null | |
| timestamps, deleted_at | | |

Kolom analitik lama (total sesi, favorit, spending, CLV, status CRM) **tidak disimpan**; dihitung oleh M09 (atau tabel ringkasan cache bila perlu).

**player_aliases**: `id`, `player_id` fk, `alias` str(120), `source` (`legacy_log` / `manual`), unik (`alias`). Dipakai untuk memetakan teks nama lama (§6).

### 3.4 M04 — Booking & Schedule

**bookings**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| code | char(8) | unik (BR-26) |
| payer_player_id | fk null | penanggung tagihan (BR-21) |
| payer_name_snapshot | str(120) | nama saat booking |
| channel | str(20) | `walk_in` / `ayo` / `phone` / `whatsapp` / `self_booking` (OQ-10, D-014) |
| approval_status | str(20) null | khusus self-booking: `draft` / `pending_approval` / `approved` / `rejected` / `expired` / `cancelled`; null untuk booking yang dibuat staf (BR-95, OQ-29) |
| approved_by | fk null | → users (BR-97) |
| approved_at | timestamp null | |
| rejection_reason | text null | wajib bila `rejected` |
| hold_expires_at | timestamp null | batas penahanan slot; dipakai bila slot ditahan (OQ-29) |
| change_deadline_override_by | fk null | → users, bila perubahan/pembatalan melewati H-1 dengan override (BR-102, OQ-30) |
| uses_ball_boy | boolean | BR-37 |
| package_id | fk null | paket coaching dipakai |
| notes | text null | |
| created_by | fk | → users |
| timestamps | | |

**booking_sessions**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| booking_id | fk | → bookings |
| court_id | fk | → courts |
| class_type_id | fk | → class_types |
| coach_id | fk null | null = Tanpa Coach |
| ball_boy_staff_id | fk null | → staff (BR-37, boleh diisi belakangan) |
| date | date | |
| start_time, end_time | time | end > start (BR-22) |
| status | str(20) | `scheduled` / `completed` / `cancelled` / `rescheduled` (BR-27) |
| rescheduled_to_id | fk null | → booking_sessions |
| index | | (date, court_id), (date, coach_id) |

Pencegahan bentrok (BR-23, BR-24) ditegakkan di service dalam transaksi dengan lock baris; MySQL tidak punya exclusion constraint untuk rentang waktu.

**session_participants**: `id`, `booking_session_id` fk, `player_id` fk null, `name_snapshot` str(120), `is_anonymous` boolean (BR-62), `position` tinyint 1–4.

**booking_lines** (snapshot harga per sesi)

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| booking_session_id | fk | |
| type | str(20) | `coaching` / `court` / `court_discount` / `package_discount` / `ball_boy` |
| description | str(190) | |
| quantity | decimal(8,4) | jam atau orang |
| unit_price | bigint | Rupiah |
| amount | bigint | negatif untuk diskon |
| meta | json null | rate/aturan yang dipakai (audit harga) |

### 3.5 M07 — Billing & Payments

**invoices**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| booking_id | fk | unik (satu invoice per booking) |
| number | str(30) null | nomor resmi (OQ-14) |
| subtotal, discount_total, tax_total, total | money | tax menunggu OQ-14 |
| status | str(20) | `unpaid` / `partial` / `paid` / `void` (BR-51) |
| public_token | str(64) | unik, untuk tautan bertanda tangan (SR) |
| issued_at | timestamp | |

**payments**

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| invoice_id | fk | |
| payment_method_id | fk | |
| amount | money | > 0 |
| type | str(20) | `dp` / `settlement` / `full` / `refund` (OQ-31) |
| paid_at | timestamp | |
| reference | str(120) null | |
| proof_path | str(255) null | digantikan relasi `payment_proofs` (D-014); kolom ini dipertahankan hanya bila bukti bayar staf perlu satu file sederhana (belum diputuskan) |
| recorded_by | fk | → users |

**payment_proofs** (D-014, A-009)

| Kolom | Tipe | Aturan |
|---|---|---|
| id | id | |
| booking_id | fk | → bookings |
| payment_id | fk null | → payments, terisi setelah disetujui |
| uploaded_by | fk | → users (pelanggan atau staf) |
| disk | str(20) | nama disk penyimpanan **privat** |
| path | str(255) | nama acak, bukan nama asli |
| mime_type | str(100) | hasil deteksi dari isi file |
| size_bytes | unsignedInteger | batas ukuran menunggu OQ-29 |
| sha256 | char(64) | index; mendeteksi bukti yang sama dipakai berulang |
| status | str(20) | `submitted` / `approved` / `rejected` |
| reviewed_by | fk null | → users |
| reviewed_at | timestamp null | |
| review_note | text null | alasan penolakan |
| timestamps | | |

Tidak ada URL publik ke file; akses lewat route terotorisasi atau URL bertanda tangan berumur pendek (lihat [BACKEND_ARCHITECTURE](../architecture/BACKEND_ARCHITECTURE.md) §5a).

### 3.6 M06 — Academy & Packages

**academy_enrollments**: `id`, `player_id` fk, `package_id` fk, `period_month` date (tanggal 1), `price` money, `session_quota` smallint, `invoice_id` fk null, `status` str(20), `notes` text null; unik (`player_id`, `package_id`, `period_month`) (BR-70, OQ-18).

**package_credits**: `id`, `player_id` fk, `package_id` fk, `quota` smallint null, `purchased_at` date, `expires_at` date null, `invoice_id` fk null, `status` (`active` / `exhausted` / `expired`) (BR-72, OQ-19).

**package_usages**: `id`, `package_credit_id` fk null, `academy_enrollment_id` fk null, `booking_session_id` fk, `used_at` timestamp; tepat satu dari dua FK pertama terisi.

### 3.7 M08 — Commissions

**commissions**: `id`, `booking_session_id` fk, `beneficiary_type` (`coach` / `ball_boy`), `coach_id` fk null, `staff_id` fk null, `amount` money (snapshot), `commission_rule_id` fk null, `commission_period_id` fk null, `period_month` date, `status` (`pending` / `closed`; status pembayaran komisi belum diputuskan).

**commission_rules** (§3.2 tabel di atas) bersifat **dapat diubah admin berizin** lewat UI (D-022, FR-91) sebagai data berparameter berlaku-mulai; tidak ada kolom ekspresi rumus bebas (A-013, asumsi). Setiap perubahan tercatat di `activity_logs`.

**commission_periods**: `id`, `period_month` date (tanggal 1) unik, `status` (`open` / `closed`), `closed_at` timestamp null, `closed_by` fk null → users. Setelah `closed`, baris `commissions` periode itu tidak diubah (BR-108); aturan membuka kembali menunggu keputusan.

**commission_slips**: `id`, `commission_period_id` fk, `beneficiary_type`, `coach_id` fk null, `staff_id` fk null, `total_amount` money, `session_count` int, `generated_at` timestamp, `generated_by` fk (FR-93). Unik (commission_period_id, beneficiary_type, coach_id, staff_id).

### 3.7a M17 — Promotions & Vouchers (D-021) — `PLANNED`

Atribut mengikuti master promo lama sebagai titik awal; **detail aturan menunggu OQ-34**.

**promotions**: `id`, `name` str(120), `status` (`active` / `inactive`), `type` str(30), `method` (`percent` / `amount`), `value` bigint, `starts_on` / `ends_on` date null, `days` json null, `time_from` / `time_to` time null, `court_id` fk null, `min_duration_minutes` smallint null, `min_amount` money null, `stackable` boolean (belum diputuskan, OQ-34), `priority` smallint, `created_by` fk, timestamps, `deleted_at`.

**vouchers**: `id`, `code` str(40) unik, `promotion_id` fk null, `method`, `value`, `valid_from` / `valid_until` date null, `max_redemptions` int null, `max_per_player` smallint null, `is_active` boolean, timestamps.

**voucher_redemptions**: `id`, `voucher_id` fk, `booking_id` fk, `player_id` fk null, `discount_amount` money (snapshot), `redeemed_at`. Unik (voucher_id, booking_id).

Perubahan `promotions`/`vouchers` memerlukan permission `promo.manage` dan tercatat di `activity_logs` (FR-90). `booking_lines.type` bertambah nilai `promo` (snapshot potongan).

### 3.8 M11/M12/M13 — Notifications, Activity Log, Settings

**reminders**: `id`, `booking_id` fk, `player_id` fk null, `whatsapp` str(20), `channel` (`wa_link` / `wa_api`), `status` (`opened` / `sent` / `failed`), `opened_at` / `sent_at` timestamp null, `created_by` fk (BR-90–BR-92, D-023). Saat ini hanya `wa_link` yang dipakai (WhatsApp API ditunda). Pengingat ke coach: `recipient_type` (`player` / `coach`) dan `coach_id` fk null (BR-105, FR-95).

**activity_logs** (`IMPLEMENTED` untuk aplikasi v6): `id`, `desk_code_id` fk null, `actor` str null, `action` str(60), `subject_id` str(64) null, `changes` json null (isian permintaan, bukan nilai lama/baru), `ip` str(45) null, `created_at`. Telepon, catatan, pesan, nilai pengaturan, dan kode hanya ditandai `true`; nomor HP di isian bebas diganti `[nomor]`.

**settings**: `id`, `key` str(100) unik, `value` json, `updated_by` fk null. Contoh kunci: jam operasional, ambang CRM, fee ball boy, rekening tujuan (nilai tidak ditulis di dokumen).

## 4. ERD — `PLANNED`

```mermaid
---
title: ERD Goldengrove (PLANNED)
---
erDiagram
    users ||--o{ bookings : "membuat"
    players ||--o| users : "akun pelanggan"
    bookings ||--o{ payment_proofs : "bukti bayar"
    payments ||--o| payment_proofs : "disetujui jadi"
    users ||--o{ payment_proofs : "mengunggah"
    users ||--o{ user_roles : "punya"
    roles ||--o{ user_roles : "diberikan"
    roles ||--o{ role_permissions : "memiliki"
    permissions ||--o{ role_permissions : "diberikan ke"
    promotions ||--o{ vouchers : "menurunkan"
    vouchers ||--o{ voucher_redemptions : "dipakai"
    bookings ||--o{ voucher_redemptions : "memakai"
    commission_periods ||--o{ commissions : "mengelompokkan"
    commission_periods ||--o{ commission_slips : "menghasilkan"
    players ||--o{ player_aliases : "alias"
    players ||--o{ bookings : "penanggung"
    bookings ||--|{ booking_sessions : "berisi"
    courts ||--o{ booking_sessions : "dipakai"
    class_types ||--o{ booking_sessions : "jenis"
    coaches ||--o{ booking_sessions : "mengajar"
    staff ||--o{ booking_sessions : "ball boy"
    booking_sessions ||--o{ session_participants : "peserta"
    players ||--o{ session_participants : "ikut"
    booking_sessions ||--o{ booking_lines : "rincian harga"
    bookings ||--|| invoices : "ditagih"
    invoices ||--o{ payments : "dibayar"
    payment_methods ||--o{ payments : "metode"
    packages ||--o{ package_credits : "dibeli"
    packages ||--o{ academy_enrollments : "paket"
    players ||--o{ package_credits : "punya"
    players ||--o{ academy_enrollments : "terdaftar"
    package_credits ||--o{ package_usages : "terpakai"
    academy_enrollments ||--o{ package_usages : "terpakai"
    booking_sessions ||--o{ package_usages : "memakai"
    booking_sessions ||--o{ commissions : "menghasilkan"
    commission_rules ||--o{ commissions : "aturan"
    coaches ||--o{ coach_rates : "tarif"
    bookings ||--o{ reminders : "pengingat"
```

## 5. Pemetaan data lama → baru — `PLANNED`

| Sumber lama | Tujuan baru | Catatan |
|---|---|---|
| `Log Sesi` B, D, E | `booking_sessions.date`, `start_time`, `end_time` | |
| `Log Sesi` G | `booking_sessions.class_type_id` | via nama kelas |
| `Log Sesi` I | `payments.payment_method_id` / `bookings.channel` | AYO → channel `ayo` |
| `Log Sesi` J | `booking_sessions.coach_id` | "Tanpa Coach" → null |
| `Log Sesi` K | `booking_sessions.court_id` | |
| `Log Sesi` L–O | `session_participants` | via `player_aliases` (§6) |
| `Log Sesi` T | `booking_sessions.status` | Terjadwal → scheduled, dst. |
| `Log Sesi` U | `invoices.status` + `payments` | Lunas → payment penuh sebesar AI (cakupan November, D-033) |
| `Log Sesi` X | `bookings.notes` | |
| `Log Sesi` AC | `booking_sessions.ball_boy_staff_id` | |
| `Log Sesi` AL | `bookings.uses_ball_boy` | Q6 |
| `Log Sesi` AF | `bookings.package_id` | |
| `Log Sesi` AM | `bookings.code` | kosong → dikelompokkan & dibuatkan kode |
| `Log Sesi` R, S, AA, AB, AE, AH, AI | `booking_lines` | disimpan sebagai snapshot nilai lama |
| `Log Sesi` AJ | `commissions.amount` | |
| `Database Peserta` B–N | `players` | B → `legacy_code` |
| `Academy` | `academy_enrollments` (+ `invoices`/`payments`) | |
| `PAKET KHUSUS` | `package_credits` | hitung ulang terpakai dari sesi |
| `Referensi & Data Master` blok 1–16 | tabel master §3.2; master promo/price rules → `promotions` §3.7a | seed awal |
| `Reminder Log` / `Log Reminder` | `reminders` | opsional (cakupan November; sumber penulis OQ-09) |
| Sheet laporan (Ringkasan, Kalender, Grid, Analisis Omzet, Komisi) | tidak diimpor | dihitung ulang M09 |

## 6. Strategi import data (M14) — `PLANNED`

**Cakupan (D-016, D-033):** baris `Log Sesi` bertanggal **1 November 2026 sampai akhir bulan berjalan**, **booking mendatang**, pemain yang muncul di baris tersebut dan pemain yang terkait paket aktif, master data, serta paket/academy aktif yang terkait. Riwayat sebelum November tidak diimpor. Akibatnya pemetaan nama (langkah 3) jauh lebih kecil daripada ±202 nama seluruh riwayat. Cakupan ini sudah disetujui pemilik (OQ-32 selesai).

1. **Bekukan sumber**: ambil salinan sheet (ekspor) pada tanggal cut-over; sheet live tidak diubah.
2. **Import master** dari `Referensi & Data Master` (kelas, coach, court, tarif + tanggal berlaku, peak, paket, metode bayar, komisi).
3. **Pemetaan pemain**:
   - Normalisasi nama (BR-61) dan nomor (BR-60).
   - Buat `players` dari `Database Peserta` (setelah dedup Q3).
   - Kumpulkan semua teks nama L–O; cocokkan otomatis ke pemain; sisa (±202 nama) masuk lembar pemetaan untuk dikonfirmasi manual: pemain baru, alias, atau anonim (BR-62).
4. **Import booking**: kelompokkan baris per kode booking; baris tanpa kode dikelompokkan dengan kunci tanggal + jam mulai + jam selesai + kelas + peserta 1 (sama dengan `IsiKodeBooking`); buat kode baru yang unik.
5. **Snapshot harga**: nilai R/S/AA/AB/AE/AH/AI/AJ lama disimpan apa adanya ke `booking_lines` dan `commissions`, bukan dihitung ulang, agar laporan historis sama dengan sheet.
6. **Rekonsiliasi**:
   - Total bulan November 2026: jumlah sesi, pendapatan (AI), komisi (AJ) — sistem baru vs sheet harus sama.
   - Uji mesin harga baru: hitung ulang sampel sesi dan bandingkan dengan AI/AJ; selisih dicatat dan dijelaskan (lihat [TESTING_STRATEGY](../quality/TESTING_STRATEGY.md)).
7. **Laporan import**: jumlah baris dibaca/diimpor/ditolak, alasan penolakan, daftar alias.
8. Import dapat dijalankan ulang (idempotent) pada database kosong sampai cut-over.

## 7. Perlu keputusan sebelum migration

| Topik | Pertanyaan | OQ |
|---|---|---|
| Cakupan data historis | **Diputuskan (D-016, D-033):** November 2026 + booking mendatang + pemain/paket terkait | OQ-32 selesai |
| Aturan diskon court | Default 100% untuk non-sewa | OQ-05 |
| Aturan Off Peak non-sewa | Tanggal 5 Nov 2026 | OQ-06 |
| Promo/price rules | Tabel promo/voucher dirancang (§3.7a); detail aturan | OQ-34 (OQ-07 selesai, D-021) |
| Komisi | Aturan dapat diubah admin (D-022); status pembayaran komisi dan membuka kembali periode belum diputuskan | OQ-08 selesai; turunan di BR-108 |
| Reminder lama | Sumber `Reminder Log` | OQ-09 |
| Pajak & nomor invoice | Kolom pajak dan format nomor | OQ-14 |
| Academy & paket | Kuota, masa berlaku, Kids Academy | OQ-18, OQ-19 |
| Data pribadi | Kolom pribadi yang disimpan | OQ-20 |
| Peran pengguna | **Diputuskan (D-032):** RBAC dinamis, Admin 1–3 sama, coach tanpa akun. Pustaka RBAC belum dipilih | OQ-28 selesai |
| Self-booking | Penahanan slot, masa kedaluwarsa, format/ukuran bukti bayar, akun pelanggan, keamanan tambahan | OQ-29, OQ-35 |
| Batas H-1 | Dari tanggal jadwal (D-020). Batas jam, pihak terkena batas, override | OQ-30 |
| DP dan refund | Nilai `payments.type`, aturan refund | OQ-31 |
| Ambang CRM | Nilai ambang resmi | OQ-23 |

## 8. Riwayat versi

### v0.3 — 2026-11-16
- D-019 s.d. D-033: RBAC dinamis (roles, permissions, role_permissions, user_roles), `coaches.whatsapp`, `users.coach_id` dihapus, tabel M17 (promotions, vouchers, voucher_redemptions), commission_periods dan commission_slips, `reminders` untuk coach, cakupan import disetujui.

### v0.2 — 2026-11-16
- Menambah `users.player_id`/`user_type`, kolom approval pada `bookings`, tabel `payment_proofs`, ERD, cakupan import November (D-016), zona waktu diputuskan (D-018), peran D-013.

### v0.1 — 2026-11-14
- Dokumentasi database lama dan rancangan skema awal (`PLANNED`).
