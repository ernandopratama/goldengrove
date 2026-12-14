# Product Requirements Document (PRD) — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Sumber kebenaran tingkat 2 (di bawah [DECISION_LOG](../project-management/DECISION_LOG.md)). Disusun dari audit sistem lama 14-11-2026. Semua kebutuhan berstatus `PLANNED`. Kebutuhan yang bergantung pada pertanyaan terbuka ditandai `→ OQ-xx` dan belum boleh dianggap final.

## 1. Latar belakang dan masalah

Golden Grove Padel Academy menjalankan sewa court, coaching, academy bulanan, dan program komunitas di 4 court. Operasionalnya saat ini memakai Google Sheets "Coaching Management System" (CMS) dan web app Google Apps Script "Control Center" (lihat [SYSTEM_OVERVIEW](../architecture/SYSTEM_OVERVIEW.md) §1).

Masalah sistem lama:

1. **Tanpa autentikasi.** Web app publik bisa membaca data pemain + nomor WA dan menulis ke CMS (SEC-01, SEC-02).
2. **Identitas pemain berupa teks nama.** 202 dari 348 nama peserta di `Log Sesi` tidak ada di Database Peserta; ada nama berupa angka dan nama ganda.
3. **Logika bisnis tersebar di rumus sheet.** Harga, diskon, komisi, dan laporan bergantung pada rumus dengan rentang tetap; pengecekan bentrok dan paket berhenti di baris 1101/1102 sementara data sudah melewati baris 1237.
4. **Bentrok jadwal hanya peringatan**, bisa dilewati, dan tidak dijalankan di dalam lock yang sama dengan penyimpanan.
5. **Batas kapasitas baris** (2000) harus disinkronkan manual; form input pernah berhenti di baris 1088.
6. **Tidak ada audit trail**, tidak ada proses pembayaran parsial yang terstruktur, tidak ada tutup buku komisi.
7. **Performa**: setiap permintaan membaca seluruh sheet; penyimpanan dulu memakan menit.

## 2. Tujuan

| ID | Tujuan | Ukuran keberhasilan (lihat §9) |
|---|---|---|
| G-1 | Semua fungsi operasional sistem lama tersedia di sistem baru tanpa kehilangan data. | Paritas fitur §8 100% untuk MVP. |
| G-2 | Data aman: hanya pengguna berwenang yang bisa melihat atau mengubah data. | Tidak ada halaman data tanpa login. |
| G-3 | Jadwal court bebas bentrok yang tidak disengaja. | 0 bentrok court/coach tanpa override tercatat. |
| G-4 | Perhitungan tagihan dan komisi konsisten dan dapat diaudit. | Selisih rekonsiliasi dengan sistem lama = 0 untuk data uji. |
| G-5 | Pemain teridentifikasi dengan ID unik untuk CRM dan retensi. | Kualitas identifikasi ≥ 90% (BR-65). |
| G-6 | Admin tetap bisa bekerja cepat dari HP. | Input satu booking ≤ 1 menit. |

## 3. Pengguna dan persona

Role internal sudah diputuskan (D-013, D-032): **Superadmin, Admin 1, Admin 2, Admin 3, Owner, Finance**. Admin 1–3 memiliki hak yang sama; role dan permission dikelola lewat CRUD oleh Superadmin (BR-103, BR-104). **Chania adalah Admin 1 (admin kepala)** tanpa hak tambahan (D-030). **Coach tidak memiliki akun** dan hanya diingatkan lewat WhatsApp (D-019, BR-105). Pelanggan memakai akun sendiri untuk self-booking (D-014, A-008). Kolom "Akses awal (seed)" di bawah adalah seed yang dapat diubah Superadmin.

| Persona | Kebutuhan utama | Akses awal (seed, D-032) |
|---|---|---|
| Superadmin | Mengelola pengguna, role, permission, dan pengaturan sistem. | Semua akses; satu-satunya yang boleh mengubah permission. |
| Owner / manajemen (Rifan Heriyadi) | Omzet, okupansi, komisi, retensi, pengaturan tarif. | Semua laporan. |
| Finance | Memeriksa bukti bayar, invoice, pembayaran, komisi, laporan keuangan. | Invoice, pembayaran, komisi, laporan keuangan. |
| Admin 1–3 / front desk | Input booking dari HP, cek ketersediaan, ubah status sesi dan bayar, **approve/tolak bukti bayar self-booking**, invoice, reminder WA. | Operasional; Admin 1–3 sama (Admin 1 = admin kepala). Pemisahan tugas approve vs Finance: OQ-35. |
| Coach | Menerima pengingat jadwal lewat WhatsApp. | **Tidak punya akun** (D-019). |
| Ball boy | Komisi per jam. | Tidak login (kandidat). |
| Pemain / pelanggan | Memesan sendiri, mengunggah bukti bayar, melihat status booking dan invoice miliknya; menerima invoice dan reminder; melihat layar TV di lobi. | Akun pelanggan (D-014, A-008); detail OQ-29. |

## 4. Ruang lingkup

- **Dalam lingkup produk**: modul M01–M14, **M17 Promotions & Vouchers** (D-021; FR-85–FR-90), dan **portal pelanggan / self-booking** (D-014; FR-75–FR-84). Prioritas rilis portal dan M17 menunggu OQ-25, OQ-29, OQ-34. Rincian di [MVP_SCOPE](MVP_SCOPE.md).
- **Setelah MVP**: M15 Integrations (termasuk WhatsApp API berbayar, ditunda D-023) dan M16 Competition (tampil sebagai "Coming soon", D-026). Pembayaran online lewat payment gateway tidak dipakai (A-009).
- **Di luar lingkup**: lihat §7.

## 5. Kebutuhan fungsional

Format: `FR-xx` · deskripsi · aturan terkait · status. Semua `PLANNED`.

### M01 — Authentication

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-01 | Semua halaman data hanya bisa diakses setelah login. Tidak ada halaman data publik kecuali yang disebut eksplisit (layar TV FR-60, invoice bertanda tangan FR-76). | SEC-01 | PLANNED |
| FR-02 | Login dengan email/username + password; reset password; logout; sesi kedaluwarsa. | [SECURITY_REQUIREMENTS](../security/SECURITY_REQUIREMENTS.md) | PLANNED |
| FR-03 | Pembatasan percobaan login (rate limit). | [SECURITY_REQUIREMENTS](../security/SECURITY_REQUIREMENTS.md) | PLANNED |

### M02 — Users & Roles

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-04 | Superadmin dapat membuat, menonaktifkan, dan mengubah role pengguna internal. | D-013, D-032 | PLANNED |
| FR-05 | Hak akses berbasis role dan permission (Superadmin, Admin 1–3, Owner, Finance) dengan seed awal sesuai D-032. Setiap aksi diperiksa di server. | D-013, D-032, BR-103 | PLANNED |
| FR-06 | ~~Akun coach.~~ **Dibatalkan**: coach tidak memiliki akun (D-019). Pengingat ke coach lihat FR-95. | D-019, BR-105 | Dibatalkan |
| FR-96 | CRUD role dan permission oleh Superadmin: membuat role, menambah/mengurangi permission tiap role. Hanya Superadmin yang boleh; perubahan tercatat di activity log; sistem mencegah Superadmin terakhir terkunci. | D-032, BR-104 | PLANNED |

### M03 — Master Data

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-07 | Kelola court dan lokasi Off-Court (aktif/nonaktif, urutan, warna tampilan). | BR-01, BR-03 | PLANNED |
| FR-08 | Kelola jam operasional dan daftar jam booking. | BR-02 | PLANNED |
| FR-09 | Kelola jenis kelas: nama, klasifikasi eksplisit (sewa / coaching / academy), kapasitas, durasi standar, harga/peserta, skema harga tetap atau per coach. | BR-10, BR-11, BR-12, BR-34 | PLANNED |
| FR-10 | Kelola coach dan staf ball boy (aktif/nonaktif). | BR-24, BR-37 | PLANNED |
| FR-11 | Kelola tarif court per tipe hari × kategori jam dengan tanggal berlaku mulai. | BR-30, BR-32 → OQ-06 | PLANNED |
| FR-12 | Kelola peak hour per hari. | BR-31 | PLANNED |
| FR-13 | Kelola tarif coach per jumlah peserta (1–4) dengan tanggal berlaku mulai. | BR-34 | PLANNED |
| FR-14 | Kelola opsi diskon court, paket coaching beserta diskon %, metode bayar, fee ball boy. | BR-33, BR-36, BR-37, BR-27 → OQ-05, OQ-19 | PLANNED |
| FR-15 | Kelola master komisi coach (per coach × kelas × jumlah peserta, tanggal berlaku) dan komisi ball boy; master coach menyimpan nomor WA (FR-95). | BR-80, BR-81, D-022 | PLANNED |
| FR-16 | Perubahan master tidak mengubah transaksi yang sudah dibuat. | BR-39 | PLANNED |

### M04 — Booking & Schedule

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-17 | Buat booking: tanggal, jam mulai/selesai, satu atau lebih court, jenis kelas, coach, peserta 1–4 (Peserta 1 = penanggung tagihan), pakai ball boy, nama ball boy (opsional), status sesi, status bayar, metode bayar, diskon court, paket, catatan, kanal (mis. AYO). | BR-20, BR-21, BR-22, BR-27, BR-37 | PLANNED |
| FR-18 | Setiap court dalam satu booking menjadi satu sesi; semua sesi berbagi kode booking unik. | BR-20, BR-26 | PLANNED |
| FR-19 | Cegah bentrok court dan coach secara server-side di dalam transaksi database. Berlaku juga untuk self-booking. Override hanya untuk role dengan permission khusus dan alasan tercatat (D-032). | BR-23, BR-24, BR-25, BR-98 → OQ-30 | PLANNED |
| FR-20 | Pilih peserta dari daftar pemain dengan pencarian; tambah pemain baru (nama + WA) langsung dari form. Peserta anonim boleh. | BR-62, BR-66 | PLANNED |
| FR-21 | Setelah simpan, tampilkan ringkasan dan total tagihan (mengikuti M07). | BR-50 | PLANNED |
| FR-22 | Grid jadwal court × jam: tampilan harian, mingguan, bulanan; sorot jam sekarang; pembeda jenis sesi sewa / coaching / academy. | — | PLANNED |
| FR-23 | Status live per court: Available / Booked / Tutup, sesi sedang berjalan, sesi berikutnya. | BR-02 | PLANNED |
| FR-24 | Ubah status sesi (Terjadwal, Selesai, Dibatalkan, Reschedule) dan nama ball boy dari grid. | BR-27, BR-28 | PLANNED |
| FR-25 | Ubah, pindah jadwal (reschedule), dan batalkan booking **paling lambat H-1** (D-015). H-1 dihitung dari **tanggal jadwal** (D-020, BR-100). Batas jam akhir pada hari H-1, pihak yang terkena batas, dan override setelah batas menunggu OQ-30; DP/refund menunggu OQ-31. | BR-29, BR-100 s.d. BR-102 → OQ-30, OQ-31 | PLANNED |
| FR-26 | Tampilkan sesi yang dibatalkan secara redup bila filter "semua" aktif; tidak dihitung statistik. | BR-28 | PLANNED |
| FR-27 | Template program mingguan (academy & komunitas) sebagai referensi tampilan. | — | PLANNED |

### M05 — Players & CRM

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-28 | Data pemain dengan ID unik permanen: nama, nama panggilan, WA ter-normalisasi, gender, tanggal lahir, level, jenis member, coach utama, tanggal gabung. Kolom pribadi final menunggu keputusan. | BR-60, BR-61 → OQ-20 | PLANNED |
| FR-29 | Cegah duplikasi pemain: peringatan nama mirip dan nomor WA unik. | BR-61 | PLANNED |
| FR-30 | Riwayat aktivitas pemain: first/last visit, total coaching, total sewa court, bulan aktif, total spending. | — | PLANNED |
| FR-31 | Status keaktifan Baru (belum ada sesi) / Active / Returning / Dormant dengan ambang yang dapat diatur (seed 30 dan 90 hari). | BR-64, D-049 | PLANNED (kalkulator dan pengaturan sudah ada; belum tampil di UI) |
| FR-32 | Dashboard komunitas: KPI status, pemain baru 30 hari, pemain sekali datang, kualitas identifikasi, daftar pemain dengan pencarian dan tombol WhatsApp. | BR-62, BR-65 | PLANNED |
| FR-33 | Gabungkan (merge) dua data pemain duplikat beserta riwayatnya. | — | PLANNED |

### M06 — Academy & Packages

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-34 | Pendaftaran academy per pemain per bulan: paket, harga, kuota sesi, status bayar, catatan (mis. beasiswa). | BR-70 → OQ-18 | PLANNED |
| FR-35 | Hitung sesi terlaksana dan sisa kuota academy dari sesi aktif. | BR-71 → OQ-18 | PLANNED |
| FR-36 | Paket coaching per pemain: kuota, terpakai, sisa, masa berlaku, status (aktif / habis). Pemakaian dicatat per sesi. | BR-72 → OQ-19 | PLANNED |

### M07 — Billing & Payments

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-37 | Hitung tagihan per sesi dengan mesin harga: biaya court, diskon court, coaching, diskon paket, ball boy, grand total. | BR-30 s.d. BR-38 | PLANNED |
| FR-38 | Simpan snapshot rincian harga per sesi saat booking dibuat/diubah. | BR-39 | PLANNED |
| FR-39 | Invoice per kode booking: rincian per baris, total, status lunas, rekening tujuan dari pengaturan. | BR-50, BR-51, BR-52 | PLANNED |
| FR-40 | Catat pembayaran: jumlah, metode, tanggal, catatan; dukung DP dan pelunasan. | BR-53 → OQ-31 | PLANNED |
| FR-41 | Status bayar booking dihitung dari pembayaran (Lunas / DP / Belum Bayar). | BR-27, BR-51 | PLANNED |
| FR-42 | Invoice bisa dicetak / disimpan sebagai PDF atau gambar dan dibagikan ke WhatsApp. | — | PLANNED |
| FR-43 | Penomoran invoice resmi dan pajak. | BR-54 → OQ-14 | PLANNED |
| FR-44 | Daftar tagihan belum lunas. | — | PLANNED |

### M08 — Commissions

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-45 | Hitung komisi coach per sesi aktif sesuai urutan fallback lama (seed awal, dapat diubah admin: FR-91). | BR-80, D-022 | PLANNED |
| FR-46 | Hitung komisi ball boy per jam sesi aktif. | BR-81, D-022 | PLANNED |
| FR-47 | Rekap komisi per periode per coach / ball boy; tutup periode (kunci) dan cetak slip. | BR-108, D-022 | PLANNED |
| FR-91 | Admin berizin dapat mengelola **aturan komisi** lewat UI (per coach × kelas × jumlah peserta, jenis flat / persen / per jam, tanggal berlaku) tanpa perubahan kode. Aturan berupa data berparameter, bukan ekspresi rumus bebas (A-013, asumsi). | D-022, BR-80 | PLANNED |
| FR-92 | Tutup periode komisi mengunci angka; perubahan aturan setelah itu hanya berlaku untuk periode terbuka. Aturan membuka kembali periode menunggu keputusan. | BR-108 | PLANNED |
| FR-93 | Slip komisi per coach / ball boy dapat dicetak atau diunduh setelah tutup periode. | BR-108 | PLANNED |
| FR-94 | Setiap perubahan aturan komisi tercatat di activity log (siapa, kapan, nilai lama dan baru). | D-022, FR-64 | PLANNED |

### M09 — Reporting & Analytics

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-48 | Ringkasan sesi: total, terjadwal, selesai, dibatalkan, reschedule, peserta-sesi, rata-rata peserta. | BR-28 | PLANNED |
| FR-49 | Omzet per periode: coaching, academy, court, ball boy, total; bandingkan periode lalu. | BR-38 | PLANNED |
| FR-50 | Pendapatan per coach, per jenis kelas, per court. | — | PLANNED |
| FR-51 | Okupansi court: heatmap jam × hari per bulan; utilisasi court-jam; peak vs off-peak. | BR-31 | PLANNED |
| FR-52 | Kalender bulanan: rekap harian sesi dan pendapatan. | — | PLANNED |
| FR-53 | Ekspor laporan ke CSV/Excel. | — | PLANNED |

### M10 — Court Display (Mode TV)

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-60 | Layar TV 16:9: jam, ketersediaan court, jadwal berikutnya, rotasi otomatis, muat ulang berkala. Akses lewat tautan bertoken atau perangkat terdaftar. Mode TV tetap dipakai dan **menampilkan nama dan inisial** pemain (D-029; format contoh "Budi S." = A-014, asumsi). Tautan layar tidak dapat ditebak (SR-06a). | D-029, BR-106, SEC-08 | PLANNED |

### M11 — Notifications

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-61 | Reminder WhatsApp manual: buka WhatsApp dengan teks template terisi ke Peserta 1. WhatsApp API berbayar belum dibuat (D-023). | BR-90, BR-92 | PLANNED |
| FR-62 | Catat waktu reminder dibuka; tandai "sudah di-reminder"; sediakan "kirim ulang". | BR-91, D-023 | PLANNED |
| FR-63 | Daftar sesi besok/hari ini yang belum di-reminder. | — | PLANNED |
| FR-95 | Pengingat jadwal ke **coach** lewat WhatsApp (manual: tautan wa.me dengan teks terisi + log), karena coach tidak punya akun. Master coach menyimpan nomor WA. | D-019, D-023, BR-105 | PLANNED |

### M12 — Activity Log

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-64 | Catat siapa, kapan, apa yang berubah untuk booking, pembayaran, master tarif, komisi, dan pengguna. | SEC-06 | PLANNED |
| FR-65 | Owner dapat melihat dan memfilter log aktivitas. | — | PLANNED |

### M13 — Settings

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-66 | Pengaturan umum: nama usaha, logo, rekening tujuan transfer, template pesan reminder, ambang CRM. | BR-52, BR-63 → OQ-23 | PLANNED |

### M14 — Data Migration

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-67 | Import master data dari sheet `Referensi & Data Master`. | A-002 | PLANNED |
| FR-68 | Import pemain yang muncul di sesi **November 2026** (D-016, A-007) dan pemain terkait paket/academy aktif, dengan tahap pemetaan nama ke pemain (alias). Cakupan disetujui (D-033). | BR-61, BR-62, D-033 | PLANNED |
| FR-69 | Import sesi/booking **bulan November 2026**, serta academy, paket, dan reminder yang terkait (D-016). Booking mendatang ikut dibawa (D-033). | D-033 → OQ-09 | PLANNED |
| FR-70 | Laporan rekonsiliasi: grand total dan komisi hasil sistem baru vs kolom AI/AJ lama per sesi. | BR-38, BR-80 | PLANNED |

### M15 — Integrations (setelah MVP)

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-71 | Integrasi WhatsApp API untuk reminder otomatis. **Ditunda** (API berbayar belum dibuat, D-023). | D-023 | PLANNED |
| FR-72 | Sinkronisasi booking AYO bila tersedia dan disetujui. | OQ-10 | PLANNED |
| FR-73 | Payment gateway untuk pembayaran online. **Tidak dipakai pada tahap ini**: self-booking memakai transfer + bukti bayar + approval admin (A-009). Dicatat sebagai kemungkinan di masa depan. | A-009, OQ-31 | PLANNED |

### M16 — Competition ("Coming soon", D-026)

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-74 | Kelola event komunitas (League Night, Americano, Mexicano): peserta, format, jadwal, skor set/game, klasemen. Tidak dikerjakan di rilis awal; menu tampil sebagai label "Coming soon". | D-026 | PLANNED |

### M17 — Promotions & Vouchers (D-021; prioritas rilis menunggu OQ-25, OQ-34)

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-85 | CRUD promo oleh admin berizin: nama, status, jenis, metode (% atau Rp), nilai, periode, hari, jam, court, min durasi, min transaksi (atribut master promo lama sebagai titik awal). | D-021, BR-40 → OQ-34 | PLANNED |
| FR-86 | CRUD voucher: kode, nilai, masa berlaku, batas pemakaian. Detail aturan menunggu keputusan. | D-021 → OQ-34 | PLANNED |
| FR-87 | Promo/voucher dapat diterapkan pada booking dan dihitung oleh mesin harga; urutan dengan diskon lain (court, paket) menunggu keputusan. | BR-39, BR-40 → OQ-34 | PLANNED |
| FR-88 | Pemakaian voucher tercatat per booking dan pelanggan; mencegah pemakaian ganda di atas batas. | → OQ-34 | PLANNED |
| FR-89 | Laporan efektivitas promo/voucher: jumlah pemakaian dan nilai potongan. | → OQ-34 | PLANNED |
| FR-90 | Perubahan promo/voucher tercatat di activity log dan memerlukan permission khusus. | FR-64, D-032 | PLANNED |

### Portal pelanggan / self-booking (D-014; prioritas rilis menunggu OQ-25, OQ-29)

| ID | Kebutuhan | Aturan / OQ | Status |
|---|---|---|---|
| FR-75 | Pelanggan melihat ketersediaan court dan memesan sendiri. | D-014, BR-95 → OQ-29 | PLANNED |
| FR-76 | Pelanggan melihat invoice miliknya lewat tautan bertanda tangan (signed URL) atau setelah login. | SEC-02 | PLANNED |
| FR-77 | Pelanggan mendaftar dan login ke akun pelanggan (akun terikat ke satu pemain). Cara pendaftaran (mandiri atau dibuatkan admin) menunggu keputusan. | A-008 → OQ-29 | PLANNED |
| FR-78 | Pelanggan melihat ketersediaan court per tanggal (hanya slot kosong; tanpa nama pemain lain). | D-014, SEC-08 | PLANNED |
| FR-79 | Pelanggan mengajukan booking: pilih tanggal, jam, court, dan jenis layanan yang diizinkan untuk self-booking. Sistem memeriksa bentrok di server. Jenis layanan yang boleh dipesan sendiri menunggu keputusan. | BR-95, BR-98 → OQ-29 | PLANNED |
| FR-80 | Pelanggan **wajib mengunggah bukti bayar** (gambar/PDF) sebelum booking diajukan untuk approval. Format dan batas ukuran menunggu keputusan. | BR-96, A-009 → OQ-29 | PLANNED |
| FR-81 | Admin melihat antrean booking menunggu approval, memeriksa bukti bayar, lalu **approve** atau **tolak** (dengan alasan). Keputusan tercatat di activity log. Hanya role dengan permission approval (D-032); pemisahan tugas dengan Finance menunggu OQ-35. | BR-97 → OQ-35 | PLANNED |
| FR-82 | Slot ditahan selama booking menunggu approval dan dilepas bila ditolak atau kedaluwarsa. Lama penahanan menunggu keputusan. | BR-98 → OQ-29 | PLANNED |
| FR-83 | Pelanggan melihat status booking miliknya: menunggu approval, disetujui, ditolak, kedaluwarsa, dibatalkan. | BR-95 | PLANNED |
| FR-84 | Pelanggan diberi tahu hasil approval (pesan manual via WhatsApp di tahap awal, D-023). Kanal pemberitahuan lain menunggu keputusan. | BR-91 → OQ-29 | PLANNED |

> Nomor FR-54 s.d. FR-59 sengaja tidak dipakai (cadangan M09). FR-85 s.d. FR-96 ditambahkan pada v0.3; urutan nomor mengikuti urutan penambahan, bukan urutan modul.

## 6. Kebutuhan non-fungsional

| ID | Kebutuhan | Status |
|---|---|---|
| NFR-01 | **Keamanan**: semua persyaratan di [SECURITY_REQUIREMENTS](../security/SECURITY_REQUIREMENTS.md); menutup SEC-01 s.d. SEC-08 di [THREAT_MODEL](../security/THREAT_MODEL.md). | PLANNED |
| NFR-02 | **Performa**: halaman grid jadwal harian tampil ≤ 2 detik untuk data 1 tahun; simpan booking ≤ 2 detik. | PLANNED |
| NFR-03 | **Mobile-first**: form booking, ubah status, invoice, dan reminder nyaman dipakai di layar 360 px. | PLANNED |
| NFR-04 | **Integritas data**: transaksi database untuk booking + pembayaran; constraint unik (kode booking, WA pemain); foreign key; tidak ada hapus permanen transaksi (soft delete / status). | PLANNED |
| NFR-05 | **Uang**: disimpan sebagai integer Rupiah (tanpa desimal); pembulatan mengikuti rumus lama (`ROUND` ke rupiah). | PLANNED |
| NFR-06 | **Waktu**: timezone aplikasi `Asia/Jakarta` (D-018); tanggal sesi disimpan sebagai date + time lokal venue. | PLANNED |
| NFR-07 | **Bahasa (i18n)**: antarmuka **bilingual Indonesia dan Inggris**, default Indonesia (D-031, BR-107): `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`; pemilih bahasa; semua teks lewat file terjemahan. Format Rupiah `Rp 1.234.567` dan tanggal "Sabtu, 14 November 2026" mengikuti locale. | PLANNED |
| NFR-08 | **Ketersediaan**: target uptime jam operasional 06:00–22:00; backup database harian. Detail di [ENVIRONMENT_AND_DEPLOYMENT](../infrastructure/ENVIRONMENT_AND_DEPLOYMENT.md). | PLANNED |
| NFR-09 | **Maintainability**: arsitektur modular per domain (D-004); logika harga dan komisi teruji otomatis. Lihat [TESTING_STRATEGY](../quality/TESTING_STRATEGY.md). | PLANNED |
| NFR-10 | **Auditabilitas**: setiap perubahan data penting tercatat (FR-64). | PLANNED |
| NFR-11 | **Privasi**: data pribadi minimum (OQ-20); nomor WA tidak tampil di log aplikasi; layar TV menampilkan nama dan inisial sesuai keputusan pemilik (D-029) dengan tautan tidak dapat ditebak. | PLANNED |
| NFR-12 | **Aksesibilitas**: kontras WCAG AA; warna bukan satu-satunya pembeda (lihat [DESIGN_SYSTEM](../frontend/DESIGN_SYSTEM.md)). | PLANNED |

## 7. Di luar lingkup

- Marketplace multi-venue, direktori tim, sparring finder, saldo/payout host, rekaman pertandingan (fitur AYO yang tidak relevan, D-005).
- Aplikasi mobile native.
- Akuntansi umum (buku besar, pajak perusahaan) di luar invoice.
- Penggajian staf selain rekap komisi.

## 8. Pemetaan fitur lama → sistem baru

| Fitur lama | Sumber | Modul | FR |
|---|---|---|---|
| Form Input Sesi (`?input=1`), multi-court, kode booking | `InputForm.html`, `Input (1).gs` | M04 | FR-17, FR-18, FR-20, FR-21 |
| Cek bentrok court/coach | `cekBentrok`, kolom V/W | M04 | FR-19 |
| Grid jadwal harian/mingguan/bulanan, court live | `App.html`, `JADWAL.gs` | M04 | FR-22, FR-23, FR-26 |
| Panel ubah status & ball boy | `ubahSesi` | M04 | FR-24 |
| Template Jadwal Mingguan | sheet `Jadwal Mingguan` | M04 | FR-27 |
| Mode TV | `TV.html` | M10 | FR-60 |
| Community Dashboard | `Code.gs`, `App.html` | M05 | FR-30, FR-31, FR-32 |
| Database Peserta, daftar otomatis peserta baru | sheet, `daftarkanPeserta_` | M05 | FR-28, FR-29 |
| Academy bulanan | sheet `Academy` | M06 | FR-34, FR-35 |
| Paket khusus | sheet `PAKET KHUSUS` | M06 | FR-36 |
| Rumus harga (AA, AE, R, S, AH, AB, AI) | `Log Sesi` | M07 | FR-37, FR-38 |
| Tagihan / tiket bergambar | `Invoice.html`, `Tagihan.gs`, `ambilTagihan` | M07 | FR-39, FR-42 |
| Komisi coach & ball boy | kolom AJ, sheet Komisi | M08 | FR-45, FR-46, FR-47, FR-91 s.d. FR-94 |
| Ringkasan, Analisis Omzet, Kalender, Papan Harian, Grid Jam | sheet laporan | M09 | FR-48 s.d. FR-52 |
| Reminder WhatsApp + Log Reminder | `teksReminder`, `catatReminder` | M11 | FR-61, FR-62 |
| Referensi & Data Master | sheet | M03 | FR-07 s.d. FR-16 |
| Master Promo dan Price Rules | sheet `Referensi & Data Master` | M17 | FR-85 s.d. FR-90 |
| Isi kode booking kosong, ekspor player | `IsiKodeBooking.gs`, `eksporKeSheet` | M14 | FR-67 s.d. FR-70 |
| Cek koneksi, kosongkan cache | `cekKoneksi`, `kosongkanSemuaCache` | — | Tidak dibawa (khas Apps Script). |
| `Jadwal.html` (tidak dilayani `doGet`) | — | — | Tidak dibawa. |

## 9. Metrik keberhasilan

| Metrik | Target | Cara ukur |
|---|---|---|
| Paritas fitur MVP | 100% baris §8 yang masuk MVP | Checklist [MVP_SCOPE](MVP_SCOPE.md) §4 |
| Rekonsiliasi harga & komisi | Selisih 0 pada data uji yang disepakati | FR-70 |
| Bentrok tanpa override tercatat | 0 | Laporan bentrok |
| Kualitas identifikasi pemain | ≥ 90% | BR-65 |
| Waktu input booking dari HP | ≤ 1 menit | Uji pengguna (UAT) |
| Halaman data tanpa login | 0 | Uji keamanan |

## 10. Ringkasan benchmark AYO (D-005)

AYO dipakai sebagai inspirasi fungsional, bukan replika.

| Fitur AYO | Relevan? | Penerapan di Goldengrove |
|---|---|---|
| Kalender anti double-booking, booking manual/walk-in | Ya | FR-19, FR-22 |
| Status pembayaran, DP + pelunasan | Ya | FR-40, FR-41 → OQ-31 |
| Kebijakan refund/reschedule pilihan venue | Ya | FR-25 → OQ-30, OQ-31 |
| Pajak di checkout/invoice | Perlu keputusan | FR-43 → OQ-14 |
| Dashboard omzet, reservasi, okupansi | Ya | M09 |
| Voucher/promo dengan tracking | Ya (D-021) | M17, FR-85 s.d. FR-90 |
| Membership/paket | Ya, versi academy lebih dalam | M06 |
| Add-on produk | Ya (ball boy) | FR-17 |
| Rating coach, ulasan | Setelah MVP | — |
| Kompetisi liga/gugur/grup | "Coming soon" (skor padel) | FR-74, D-026 |
| Marketplace multi-venue, sparring, direktori tim, saldo host, rekaman pertandingan | Tidak | §7 |

Goldengrove lebih dalam dari AYO pada: kuota academy, paket coaching, tarif coach per jumlah peserta, komisi coach dan ball boy, retensi pemain.

## 11. Riwayat versi

### v0.3 — 2026-11-16
- Menerapkan D-019 s.d. D-033: coach tanpa akun (FR-06 dibatalkan, FR-95 baru), RBAC dinamis (FR-96), modul M17 (FR-85 s.d. FR-90), komisi dapat dikonfigurasi (FR-91 s.d. FR-94), bilingual (NFR-07), TV nama + inisial (FR-60), M16 "Coming soon", migrasi November disetujui.

### v0.2 — 2026-11-16
- Menerapkan D-013 s.d. D-018: role internal, self-booking masuk lingkup (FR-77 s.d. FR-84 baru), batas H-1 pada FR-25, migrasi hanya November (FR-68, FR-69), FR-73 tidak dipakai (A-009).

### v0.1 — 2026-11-14
- Draft awal dari audit sistem lama. FR-01 s.d. FR-76, NFR-01 s.d. NFR-12.
