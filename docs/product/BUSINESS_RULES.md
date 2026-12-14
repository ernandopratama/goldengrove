# Business Rules — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Diverifikasi terhadap sistem lama:** 2026-11-14 terhadap source Apps Script lama dan ekspor `Coaching Management System.xlsx` (13-11-2026) · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Sumber kebenaran tingkat 3 (setelah [DECISION_LOG](../project-management/DECISION_LOG.md) dan [PRD](PRD.md)). Dokumen ini **tidak membuat keputusan baru**. Aturan diambil dari sistem lama; aturan yang belum pasti ditandai dengan Open Question.

## 0. Cara membaca

- ID aturan `BR-xx`. Kolom **Sumber** menunjukkan asal fakta: `[SC]` source code Apps Script, `[GS]` rumus/isi Google Sheets.
- Kolom **Status** adalah status di sistem **Goldengrove baru**: `IMPLEMENTED` atau `PLANNED` (D-011). Saat ini belum ada kode, jadi semua `PLANNED`.
- Nilai uang dalam Rupiah. Angka harga yang dikutip adalah **snapshot master lama 13-11-2026**, akan menjadi data seed, bukan konstanta kode.
- Aturan yang bergantung pada pertanyaan terbuka ditandai `→ OQ-xx`. Jangan diimplementasikan sebagai final sebelum OQ tersebut selesai.

## 1. Fasilitas dan jam operasional

| ID | Aturan | Sumber | Status |
|---|---|---|---|
| BR-01 | Venue memiliki 4 court (`Court 1`–`Court 4`) dan satu lokasi `Off-Court` untuk sesi di luar lapangan (mis. Strength). Daftar court adalah master data, bukan konstanta. | [SC] `CFG_JADWAL.COURTS`, [GS] `COURT_LIST` | PLANNED |
| BR-02 | Jam operasional 06:00–22:00. Pilihan jam booking berasal dari master daftar jam. | [SC] `JAM_BUKA`/`JAM_TUTUP`, [GS] `JAM_LIST` | PLANNED |
| BR-03 | `Off-Court` tidak ikut pengecekan bentrok court (tetapi coach tetap dicek). | [SC] `cekBentrok` | PLANNED |

## 2. Jenis layanan dan kelas

| ID | Aturan | Sumber | Status |
|---|---|---|---|
| BR-10 | Setiap sesi memiliki satu **jenis kelas**. Jenis kelas punya kapasitas maksimal, durasi standar, harga/peserta, dan keterangan. | [GS] `KELAS_TABLE` | PLANNED |
| BR-11 | Snapshot jenis kelas: Private (1-on-1) kap. 1 Rp400.000; Semi-Private (Duo) kap. 2 Rp250.000; Trio kap. 3 Rp200.000; Group / Clinic (1:4) kap. 4 Rp175.000; Kids Academy kap. 4 Rp150.000; Ladies Clinic kap. 4 Rp175.000; Academy · Court kap. 4 Rp0; Academy Privat · Court kap. 2 Rp0; Academy · Strength kap. 4 Rp0; Sewa Court (Tanpa Coaching) kap. 4 Rp0. | [GS] | PLANNED (seed) |
| BR-12 | Klasifikasi sesi: **sewa** bila nama kelas memuat "Sewa Court"; **academy** bila nama kelas **berawalan** "Academy"/"Acad" (ditagih lewat paket bulanan, bukan per sesi); selain itu **coaching**. "Kids Academy" bukan academy (kelas berbayar per sesi). Di sistem baru klasifikasi menjadi atribut eksplisit jenis kelas, bukan pencocokan teks. | [SC] `jenisSesi_` | PLANNED → OQ-18 |
| BR-13 | Maksimal 4 peserta per sesi per court. Jumlah peserta melebihi kapasitas kelas diberi peringatan. | [GS] kolom H, P, Q | PLANNED |

## 3. Booking dan jadwal

| ID | Aturan | Sumber | Status |
|---|---|---|---|
| BR-20 | Satu **booking** dapat memakai lebih dari satu court pada jam yang sama. Setiap court menjadi satu sesi terpisah; semua sesi dalam satu booking memakai **kode booking** yang sama dan ditagih dalam satu invoice. | [SC] `simpanSesi` | PLANNED |
| BR-21 | Peserta 2–4 hanya dicatat di sesi pertama booking multi-court; Peserta 1 adalah **penanggung tagihan**. | [SC] `simpanSesi` | PLANNED |
| BR-22 | Wajib diisi: tanggal, jam mulai, jam selesai, jenis kelas, minimal satu court. Jam selesai harus setelah jam mulai. | [SC] `simpanSesi` | PLANNED |
| BR-23 | **Bentrok court**: dua sesi aktif di court yang sama tidak boleh beririsan waktu (`mulaiBaru < selesaiLama` dan `selesaiBaru > mulaiLama`). Sesi berstatus Dibatalkan dan Reschedule diabaikan. | [SC] `cekBentrok`, [GS] kolom V | PLANNED |
| BR-24 | **Bentrok coach**: coach yang sama tidak boleh mengajar dua sesi beririsan, kecuali "Tanpa Coach". | [SC] `cekBentrok`, [GS] kolom W | PLANNED |
| BR-25 | Sistem lama hanya **memperingatkan** bentrok dan mengizinkan simpan paksa. Sistem baru: bentrok **diblokir**; override hanya untuk role yang diberi permission khusus (D-032), dengan alasan tercatat di activity log. | [SC] InputForm; D-032 | PLANNED |
| BR-26 | Kode booking: 8 karakter acak dari alfabet `abcdefghjkmnpqrstuvwxyz23456789` (tanpa i, l, o, 0, 1). Di sistem baru kode harus dijamin unik oleh database. | [SC] `kodeBooking_` | PLANNED |
| BR-27 | Status sesi: `Terjadwal`, `Selesai`, `Dibatalkan`, `Reschedule`. Status bayar: `Lunas`, `DP`, `Belum Bayar`. Metode bayar: `AYO`, `TRANSFER`, `QRIS`, `CASH`. | [GS] dropdown | PLANNED |
| BR-28 | Sesi `Dibatalkan` atau `Reschedule` tidak dihitung pendapatan, tidak ditagih, dan tidak menghasilkan komisi. | [GS] kolom AI, AJ; [SC] `dataTagihan` | PLANNED |
| BR-29 | Sistem lama tidak punya aturan tertulis tentang batas waktu reschedule/pembatalan, DP minimal, dan refund. Sistem baru: perubahan jadwal dan pembatalan paling lambat H-1 (D-015, lihat BR-100 s.d. BR-102). DP dan refund belum diputuskan. | Keputusan D-015 | PLANNED → OQ-30, OQ-31 |

## 4. Harga

| ID | Aturan | Sumber | Status |
|---|---|---|---|
| BR-30 | **Biaya court** = tarif court per jam × durasi (jam). Tarif ditentukan oleh tipe hari (Weekday / Weekend; Sabtu–Minggu = Weekend), kategori jam (Peak / Off Peak), dan **tanggal berlaku mulai** terbaru yang ≤ tanggal sesi. | [GS] kolom AA, `TARIF_*` | PLANNED |
| BR-31 | Peak hour ditentukan per hari (jam mulai–jam selesai peak). Sesi Peak bila jam mulai ≥ peak start dan < peak end. Snapshot contoh: Senin 17:00–22:00. | [GS] `PEAK_*` | PLANNED |
| BR-32 | Sejak 2026-11-05, sesi selain Sewa Court selalu memakai tarif Off Peak (tanggal tertanam di rumus lama). | [GS] kolom AA | PLANNED → OQ-06 |
| BR-33 | **Diskon court**: untuk Sewa Court, default 0% (bisa dipilih dari opsi diskon); untuk kelas lain, default `DISKCOURT_DEF` (snapshot 100%). Court Net = Biaya Court × (1 − diskon). | [GS] kolom AD, AE | PLANNED → OQ-05 |
| BR-34 | **Harga coaching per peserta**: bila kelas memakai skema harga tetap (`SKEMA_FIX = Y`) → harga kelas; selain itu tarif coach per jumlah peserta (1–4) dengan tanggal berlaku terbaru × durasi (jam); bila tidak ditemukan → harga kelas. Jumlah peserta yang dipakai = jumlah peserta aktual (bila > 0) atau kapasitas kelas, maksimal 4. | [GS] kolom R | PLANNED |
| BR-35 | Total coaching = jumlah peserta × harga per peserta. | [GS] kolom S | PLANNED |
| BR-36 | **Diskon paket coaching** = Total coaching × diskon % paket (Tanpa Paket = 0%). | [GS] kolom AG, AH | PLANNED → OQ-19 |
| BR-37 | **Biaya ball boy** = fee ball boy per jam × durasi, berlaku bila "Pakai Ball Boy" = Ya atau nama ball boy terisi. "Pakai ball boy" menentukan **tagihan** (diisi saat booking); nama petugas menentukan **komisi** (boleh diisi belakangan). | [GS] kolom AB; [SC] komentar Input.gs | PLANNED |
| BR-38 | **Grand total sesi** = Total coaching − Diskon paket + Court Net + Biaya ball boy. Kosong untuk sesi Dibatalkan/Reschedule. | [GS] kolom AI | PLANNED |
| BR-39 | Harga yang sudah ditagihkan harus disimpan sebagai snapshot pada transaksi; perubahan master tarif tidak boleh mengubah transaksi lama. | Rekomendasi audit (sistem lama menghitung ulang lewat rumus) | PLANNED |
| BR-40 | **Promo dan voucher masuk lingkup (D-021)**, dikelola admin lewat CRUD. Master promo lama menjadi titik awal atribut: nama, status, jenis, metode (% atau Rp), nilai, periode, hari, jam, court, min durasi, min transaksi; price rules (prioritas, bisa digabung) opsional. Aturan detail menunggu OQ-34. | [GS] `PROMO_*`; D-021 | PLANNED → OQ-34 |

## 5. Invoice dan pembayaran

| ID | Aturan | Sumber | Status |
|---|---|---|---|
| BR-50 | Invoice dibuat per kode booking dan menjumlahkan semua sesi aktif dalam booking itu: rincian coaching (kelas · coach · jumlah orang · durasi), court per court, diskon paket, jasa ball boy, dan total. | [SC] `dataTagihan` | PLANNED |
| BR-51 | Booking dianggap **lunas** bila semua sesi aktifnya berstatus bayar `Lunas`. | [SC] `dataTagihan` | PLANNED |
| BR-52 | Invoice menampilkan rekening tujuan transfer resmi Golden Grove (nilai disimpan sebagai pengaturan, bukan di kode/dokumen). | [SC] InputForm/Invoice | PLANNED |
| BR-53 | Pembayaran parsial (DP) dan pelunasan dicatat sebagai transaksi pembayaran terpisah dengan metode masing-masing. | Rekomendasi audit | PLANNED → OQ-03 |
| BR-54 | Penomoran invoice resmi dan pajak. | — | PLANNED → OQ-14 |

## 6. Pemain dan CRM

| ID | Aturan | Sumber | Status |
|---|---|---|---|
| BR-60 | Nomor WhatsApp dinormalisasi ke format `62xxxxxxxxxx`: buang non-digit; awalan `0` diganti `62`; tanpa awalan `62` ditambah `62`; panjang valid 10–15 digit. | [SC] `rapikanNomor` | PLANNED |
| BR-61 | Nama dinormalisasi (trim, spasi tunggal, Title Case) agar "pak  ARIE" dan "Pak Arie" dianggap sama. Di sistem baru identitas pemain memakai **ID unik**, bukan nama. | [SC] `bakukan` | PLANNED |
| BR-62 | Nama anonim (`teman`, `temen`, `guest`, `tamu`, `-`, `partner`) dihitung sebagai aktivitas tetapi tidak menjadi pemain. | [SC] `CONFIG.NAMA_ANONIM` | PLANNED |
| BR-63 | Status keaktifan berdasarkan hari sejak kunjungan terakhir. **Kode Apps Script lama:** ≤ 14 Active; ≤ 30 Returning; ≤ 60 Inactive; > 60 Dormant. Ambang adalah pengaturan, bukan konstanta. **Digantikan BR-64 (D-049).** | [SC] `Code.gs` | PLANNED (diganti BR-64) |
| BR-64 | **Sheet `Referensi & Data Master`** memakai ambang berbeda: Active ≤ 30 hari, Returning ≤ 90 hari, tanpa kategori Inactive (di atas 90 = Dormant; pemain tanpa sesi = Baru). Kedua set ambang hidup berdampingan di sistem lama, sehingga angka Active di sheet dan di web app berbeda. **Dipilih sebagai ambang resmi (D-049, OQ-23)**; disimpan sebagai pengaturan. | [GS] `CRM_AKTIF`, `CRM_RETURN`, kolom AJ `Database Peserta` | PLANNED |
| BR-65 | Kualitas identifikasi = aktivitas teridentifikasi ÷ total aktivitas: ≥ 90% BAIK, ≥ 75% CUKUP, selain itu PERLU PERBAIKAN. | [SC] `bangunRingkasan` | PLANNED |
| BR-66 | Pemain baru yang diinput dengan nomor WA otomatis didaftarkan; bila nama sudah ada tanpa nomor, nomornya dilengkapi. | [SC] `daftarkanPeserta_` | PLANNED |

## 7. Academy dan paket

| ID | Aturan | Sumber | Status |
|---|---|---|---|
| BR-70 | Pendaftaran Academy per murid per bulan: paket (mis. Elit, Reguler 1–4, Privat), harga, tanggal bayar, status bayar, kuota sesi/bulan, catatan (mis. beasiswa). | [GS] `Academy` | PLANNED → OQ-18 |
| BR-71 | Sesi terlaksana Academy dihitung dari sesi aktif murid tersebut dalam bulan pendaftaran; sisa = kuota − terlaksana. | [GS] `Academy` kolom I, J | PLANNED → OQ-18 |
| BR-72 | Paket coaching (Paket 5x/10x/15x, Grove Team): kuota, terpakai, sisa, diskon, terakhir main, status (Habis / Custom / aktif). | [GS] `PAKET KHUSUS` | PLANNED → OQ-19 |

## 8. Komisi

| ID | Aturan | Sumber | Status |
|---|---|---|---|
| BR-80 | Komisi coach per sesi aktif: dari master komisi per coach × jenis kelas × jumlah peserta (1–4) dengan tanggal berlaku terbaru; dikali durasi jam, kecuali kelas berawalan "Academy" (per sesi). Bila tidak ada: master per coach tanpa kelas; lalu skema per kelas (Flat atau % dari total coaching); lalu default `KOMISI_PCT` (snapshot 50%) × total coaching. Ini **logika awal (seed)**; aturan belum final dan **harus dapat diubah admin** lewat sistem sebagai aturan berparameter berlaku-mulai (D-022, A-013). | [GS] kolom AJ; D-022 | PLANNED |
| BR-81 | Komisi ball boy = jumlah jam sesi aktif yang ditangani × komisi tetap per jam; nilainya parameter yang dapat diubah admin. | [GS] `Komisi Ball Boy`; D-022 | PLANNED |

## 9. Reminder dan komunikasi

| ID | Aturan | Sumber | Status |
|---|---|---|---|
| BR-90 | Reminder dikirim ke Peserta 1 lewat WhatsApp dengan template berisi hari/tanggal, waktu, court, sesi, coach (bila ada), dan Booking ID (huruf kapital). | [SC] `teksReminder` | PLANNED |
| BR-91 | Reminder dikirim **manual** lewat tautan wa.me dengan teks terisi (WhatsApp API berbayar belum dibuat, D-023). Sistem mencatat waktu reminder **dibuka**, bukan terkirim; tombol dinonaktifkan setelah sekali dibuka, dengan opsi "kirim ulang". | [SC] `catatReminder`; D-023 | PLANNED |
| BR-92 | Bila nomor pemain tidak ada, reminder tidak bisa dikirim dan sistem menampilkan alasannya. | [SC] `siapkanReminder` | PLANNED |

## 10. Self-booking dan approval pembayaran (D-014, D-015)

| ID | Aturan | Sumber | Status |
|---|---|---|---|
| BR-95 | Pelanggan dapat memesan sendiri. Booking hasil self-booking berstatus **menunggu approval** sampai admin menyetujuinya; booking yang belum disetujui belum dianggap pasti. | D-014 | PLANNED → OQ-29 |
| BR-96 | Pelanggan **wajib mengunggah bukti bayar** sebelum booking dapat diajukan untuk approval. Pembayaran dilakukan di luar sistem (transfer); tidak ada payment gateway (A-009). | D-014, A-009 | PLANNED → OQ-29 |
| BR-97 | Admin menyetujui (**approve**) atau menolak bukti bayar. Pencatat dan waktu keputusan tersimpan di activity log. Approve adalah permission tersendiri pada matriks role (D-032); apakah penyetuju boleh sekaligus Finance atau admin penerima booking → OQ-35. | D-014, D-032 | PLANNED → OQ-35 |
| BR-98 | Cek bentrok court dan coach (BR-23, BR-24) berlaku juga untuk self-booking. Apakah slot ditahan selama menunggu approval dan berapa lama menunggu belum diputuskan. | D-014 | PLANNED → OQ-29 |
| BR-99 | Booking dari self-booking dicatat dengan kanal "Self-booking" dan metode bayar "TRANSFER" (daftar kanal/metode dapat bertambah). | A-009 | PLANNED |
| BR-100 | **Perubahan jadwal dan pembatalan dapat dilakukan paling lambat H-1**, dihitung dari **tanggal jadwal** (D-015, D-020). Contoh: sesi Sabtu 20 Nov → H-1 = Jumat 19 Nov. | D-015, D-020 | PLANNED → OQ-30 |
| BR-101 | Batas jam akhir pada hari H-1 (mis. 23.59) dan pihak yang terkena batas (pelanggan, admin) belum ditetapkan. | — | PLANNED → OQ-30 |
| BR-102 | Setelah lewat batas H-1, perubahan/pembatalan memerlukan override yang tercatat. Siapa yang boleh override belum ditetapkan. | Rekomendasi audit | PLANNED → OQ-30 |

## 11. Pengguna, akses, dan tampilan (D-019, D-029, D-031, D-032)

| ID | Aturan | Sumber | Status |
|---|---|---|---|
| BR-103 | Role internal: Superadmin, Admin 1, Admin 2, Admin 3, Owner, Finance. Admin 1–3 memiliki hak yang sama. Chania adalah Admin 1 (admin kepala) tanpa hak tambahan. | D-013, D-030, D-032 | PLANNED |
| BR-104 | Role dan permission dikelola lewat CRUD. **Hanya Superadmin** yang dapat menambah/mengurangi permission suatu role dan membuat role baru. Seed awal: Superadmin semua; Owner semua laporan; Finance invoice, pembayaran, komisi, laporan keuangan; Admin operasional. | D-032 | PLANNED |
| BR-105 | **Coach tidak memiliki akun.** Coach menerima pengingat jadwal lewat WhatsApp (manual, wa.me + log, D-023). Master coach menyimpan nomor WA. | D-019, D-023 | PLANNED |
| BR-106 | Mode TV tetap dipakai dan menampilkan nama dan inisial pemain (format A-014). Layar TV hanya dapat dibuka lewat tautan yang tidak dapat ditebak (SR-06a). | D-029 | PLANNED |
| BR-107 | Antarmuka bilingual Indonesia dan Inggris; bahasa default Indonesia. | D-031 | PLANNED |
| BR-108 | Komisi memiliki **periode** yang dapat ditutup; setelah tutup periode angka komisi tidak berubah dan **slip komisi** dapat dicetak/diunduh. Aturan pembuka kembali periode yang sudah ditutup belum diputuskan (siapa, alasan, jejak audit). | D-022 | PLANNED |

## 12. Riwayat versi

### v0.3 — 2026-11-16
- Diperbarui dari D-019 s.d. D-033: BR-25, 40, 63, 64, 80, 81, 91, 100, 101; ditambah BR-103 s.d. BR-108.

### v0.2 — 2026-11-16
- BR-29 diperbarui; BR-95 s.d. BR-102 ditambahkan dari D-014 dan D-015.

### v0.1 — 2026-11-14
- BR-01 s.d. BR-92 disusun dari audit sistem lama.
