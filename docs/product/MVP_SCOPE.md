# MVP Scope — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Menjabarkan rilis awal dari [PRD](PRD.md). Ruang lingkup ini adalah **usulan audit** (D-012) dan belum final sampai gate OQ di §3 diputuskan. Semua item berstatus `PLANNED`.

## 1. Prinsip MVP

1. MVP menggantikan **seluruh pemakaian harian** sistem lama sehingga Google Sheets bisa berhenti dipakai untuk input.
2. Self-booking pelanggan (D-014) dan promo/voucher (D-021) **masuk lingkup produk**. Apakah keduanya ikut rilis pertama atau menyusul menunggu **OQ-25**, **OQ-29**, dan **OQ-34**; sampai diputuskan, jangan diasumsikan P0 maupun P1.
3. Hasil hitung harga dan komisi harus **sama** dengan sistem lama untuk data uji yang disepakati (§4).
4. Keamanan dasar (login, role, audit log) wajib ada sejak rilis pertama.

## 2. Pembagian prioritas

| Prioritas | Modul | FR | Catatan |
|---|---|---|---|
| **P0 (wajib MVP)** | M01 Authentication | FR-01 s.d. FR-03 | — |
| P0 | M02 Users & Roles | FR-04, FR-05, FR-96 | Role: Superadmin, Admin 1–3, Owner, Finance; RBAC dinamis oleh Superadmin (D-013, D-032). **FR-06 (akun coach) dibatalkan**: coach tanpa akun (D-019). |
| P0 | M03 Master Data | FR-07 s.d. FR-16 | — |
| P0 | M04 Booking & Schedule | FR-17 s.d. FR-24, FR-26 | FR-25 (ubah/batal paling lambat H-1 dari tanggal jadwal, D-015, D-020) sebagian terbuka: batas jam OQ-30, DP/refund OQ-31. |
| P0 | M05 Players & CRM | FR-28 s.d. FR-32 | FR-33 (merge) P1. |
| P0 | M07 Billing & Payments | FR-37 s.d. FR-42, FR-44 | FR-43 menunggu OQ-14. |
| P0 | M12 Activity Log | FR-64, FR-65 | — |
| P0 | M13 Settings | FR-66 | — |
| P0 | M14 Data Migration | FR-67 s.d. FR-70 | Hanya data **November 2026** beserta booking mendatang, pemain terkait, dan paket aktif (D-016, D-033). |
| **P1 (MVP bila gate selesai, atau rilis 1.1)** | M06 Academy & Packages | FR-34 s.d. FR-36 | Gate OQ-18, OQ-19. Pemilik akan menanyakan aturan Academy (OQ-25 sebagian). |
| P0 menurut A-015 (asumsi, menunggu konfirmasi) | M08 Commissions | FR-45 s.d. FR-47, FR-91 s.d. FR-94 | Aturan komisi dapat diubah admin; tutup periode dan slip (D-022). |
| P0 menurut A-015 (asumsi, menunggu konfirmasi) | M09 Reporting & Analytics | FR-48 s.d. FR-53 | — |
| P0 menurut A-015 (asumsi, menunggu konfirmasi) | M10 Court Display | FR-60 | Mode TV tetap dipakai; nama dan inisial (D-029). |
| P0 menurut A-015 (asumsi, menunggu konfirmasi) | M11 Notifications (manual) | FR-61 s.d. FR-63, FR-95 | Reminder manual wa.me ke pelanggan dan coach (D-019, D-023). |
| **Setelah MVP** | M15 Integrations | FR-71 s.d. FR-73 | WhatsApp API berbayar ditunda (D-023); sinkron AYO OQ-10. |
| Setelah MVP | M16 Competition | FR-74 | Menu "Coming soon" (D-026). |
| **Masuk lingkup, prioritas rilis menunggu OQ-25 / OQ-29** | Portal pelanggan / self-booking (bukti bayar + approval admin) | FR-75 s.d. FR-84 | D-014. Tanpa payment gateway (A-009). Terkait M04, M07, M11, M12. |
| **Masuk lingkup, prioritas rilis menunggu OQ-25 / OQ-34** | M17 Promotions & Vouchers | FR-85 s.d. FR-90 | D-021. CRUD promo dan voucher oleh admin; detail aturan OQ-34. |

> Catatan: Academy, Komisi, Laporan, TV, dan Reminder dipakai harian di sistem lama. Menurut jawaban pemilik, hanya Academy yang menunggu keputusan; sisanya dibaca wajib saat go-live (A-015, **asumsi**, perlu konfirmasi). Fungsi yang tidak masuk rilis pertama membuat sistem lama tetap berjalan paralel (lihat [ROADMAP](../ROADMAP.md)).

## 3. Gate keputusan per modul

Modul tidak boleh mulai dibangun sebelum OQ gate-nya selesai.

| Modul | OQ yang harus selesai |
|---|---|
| Semua | Selesai: OQ-12 (Blade + Livewire, D-024), OQ-13 (VPS, D-025), OQ-17 (`git init`, D-028). Detail penyedia VPS dan remote git: OQ-33 (tidak memblokir coding lokal). |
| M01, M02 | Selesai: OQ-28 (D-032). |
| M03 | OQ-05, OQ-06 (konfigurasi tarif) |
| M04 | OQ-30 (batas jam H-1, pihak terkena batas, override). OQ-28 selesai. |
| M05 | OQ-20 (kolom data pribadi), OQ-23 (ambang CRM) |
| M06 | OQ-18, OQ-19 |
| M07 | OQ-31 (DP/refund), OQ-14 |
| M08 | Selesai: OQ-08 (D-022). Aturan komisi final menyusul sebagai data, bukan kode. |
| M10 | Selesai: OQ-21 (D-029). Format nama: A-014. |
| M14 | OQ-09 (penulis `Reminder Log`). OQ-32 selesai (D-033). |
| Prasyarat migrasi | OQ-16 selesai: sistem lama dilaporkan sudah diamankan (D-027); belum diverifikasi ulang. |
| Portal pelanggan / self-booking | OQ-25 (prioritas rilis), OQ-29 (detail alur), OQ-35 (keamanan self-booking). OQ-28 selesai. |
| M17 Promotions & Vouchers | OQ-34 (detail promo/voucher), OQ-25 (prioritas rilis) |

## 4. Kriteria penerimaan per modul MVP

### M01 / M02
- [ ] Semua URL data mengembalikan halaman login bila belum masuk.
- [ ] Superadmin dapat membuat dan menonaktifkan akun internal (Admin 1–3, Owner, Finance); akun nonaktif tidak bisa login.
- [ ] Admin tidak dapat membuka pengaturan pengguna dan master tarif bila permission role tidak mengizinkan.
- [ ] Hanya Superadmin yang dapat menambah/mengurangi permission role; perubahan tercatat; Superadmin terakhir tidak dapat dinonaktifkan atau dicabut hak-nya.
- [ ] Tidak ada akun coach; coach tidak dapat login.
- [ ] Percobaan login gagal berulang dibatasi.

### M03
- [ ] Semua master dari sheet `Referensi & Data Master` dapat dikelola lewat UI.
- [ ] Tarif dengan tanggal berlaku baru tidak mengubah tagihan sesi yang sudah dibuat.

### M04
- [ ] Booking 2 court sekaligus menghasilkan 2 sesi dengan 1 kode booking.
- [ ] Menyimpan sesi yang beririsan pada court yang sama ditolak oleh server, termasuk bila dua admin (atau admin dan pelanggan) menyimpan bersamaan.
- [ ] Ubah jadwal/batal setelah lewat H-1 (dihitung dari tanggal jadwal, D-020) ditolak atau memerlukan override tercatat (batas jam final: OQ-30).
- [ ] Coach yang sama tidak bisa dijadwalkan beririsan (kecuali "Tanpa Coach").
- [ ] Off-Court tidak dicek bentrok court.
- [ ] Grid harian menampilkan court × jam 06:00–22:00 dan menyorot jam sekarang.
- [ ] Ubah status sesi dan ball boy dari grid tercatat di activity log.
- [ ] Form booking bisa diselesaikan di layar 360 px.

### M05
- [ ] Nomor WA tersimpan dalam format `62…` dan unik.
- [ ] Status keaktifan sesuai ambang yang diatur.
- [ ] Peserta anonim tidak menambah jumlah pemain.

### M07
- [ ] Invoice per kode booking menampilkan rincian dan total yang sama dengan sistem lama untuk data uji.
- [ ] Pembayaran DP + pelunasan mengubah status bayar menjadi Lunas setelah total terpenuhi.
- [ ] Invoice tidak dapat dibuka tanpa login (kecuali tautan bertanda tangan bila disetujui).

### Portal pelanggan / self-booking (kriteria dipakai bila ikut rilis; OQ-25, OQ-29)
- [ ] Pelanggan tidak dapat mengajukan booking tanpa unggah bukti bayar.
- [ ] Booking tetap berstatus menunggu approval sampai admin menyetujui; hanya role dengan permission approval yang bisa approve/tolak (D-032; pemisahan tugas OQ-35).
- [ ] Pelanggan hanya dapat melihat booking dan bukti bayar miliknya (uji akses antar-akun).
- [ ] Slot yang diajukan tidak dapat dipesan ganda; slot dilepas bila ditolak atau kedaluwarsa.
- [ ] Approve/tolak tercatat di activity log dengan pelaku dan waktu.

### M08 / M17 / M11 / M10 (kriteria dipakai bila ikut rilis pertama)
- [ ] Admin berizin dapat mengubah aturan komisi lewat UI tanpa perubahan kode; perubahan tercatat; hasil dengan aturan seed sama dengan sistem lama (§5).
- [ ] Tutup periode mengunci angka komisi dan slip dapat dicetak.
- [ ] Promo dan voucher dapat dibuat, diubah, dan dinonaktifkan oleh admin berizin; pemakaian tercatat (aturan detail: OQ-34).
- [ ] Reminder WhatsApp ke pelanggan dan ke coach dibuka lewat tautan wa.me dengan teks terisi dan tercatat di log.
- [ ] Layar TV hanya dapat dibuka lewat tautan tidak dapat ditebak dan menampilkan nama dan inisial.

### Antarmuka bilingual (D-031)
- [ ] Bahasa default Indonesia; pengguna dapat berganti ke Inggris; tidak ada teks antarmuka yang tertanam di kode.

### M12 / M13
- [ ] Perubahan booking, pembayaran, tarif, dan pengguna tercatat dengan pelaku dan waktu.
- [ ] Rekening tujuan transfer diatur di Settings, tidak ada di kode.

### M14
- [ ] Jumlah sesi, pemain, dan booking **bulan November 2026** serta booking mendatang hasil import cocok dengan sumber (laporan selisih).
- [ ] Setiap nama peserta lama terpetakan ke pemain, anonim, atau ditandai "perlu tinjau".

## 5. Checklist paritas harga dan komisi

Rekonsiliasi dijalankan lewat FR-70 terhadap ekspor `Log Sesi` yang disepakati, terbatas pada sesi November 2026 (D-016).

| # | Kasus uji | Kolom lama | Harus sama |
|---|---|---|---|
| 1 | Sewa Court weekday off-peak | AA, AE, AI | Biaya court, court net, grand total |
| 2 | Sewa Court weekday peak (mis. Senin ≥ 17:00) | AA, AI | Tarif peak |
| 3 | Sewa Court weekend | AA, AI | Tarif weekend |
| 4 | Sewa Court dengan opsi diskon court | AD, AE | Court net |
| 5 | Private / Semi-Private / Trio / Group dengan tarif coach per pax | R, S | Harga per peserta, total coaching |
| 6 | Kelas dengan skema harga tetap | R | Harga kelas |
| 7 | Sesi coaching dengan diskon court default (A-003) | AE | Court net (OQ-05) |
| 8 | Sesi setelah 2026-11-05 non-sewa (Off Peak paksa) | AA | Tarif (OQ-06) |
| 9 | Paket 10x (diskon %) | AG, AH, AI | Diskon dan grand total |
| 10 | Pakai ball boy = Ya, durasi 1,5 jam | AB | Biaya ball boy |
| 11 | Sesi Dibatalkan / Reschedule | AI, AJ | Kosong / 0 |
| 12 | Multi-court satu booking | `dataTagihan` | Total invoice |
| 13 | Komisi coach: master per kelas × pax | AJ | Komisi |
| 14 | Komisi coach: fallback skema Flat / % / default | AJ | Komisi |
| 15 | Komisi kelas berawalan "Academy" (per sesi, bukan per jam) | AJ | Komisi |
| 16 | Komisi ball boy per jam | sheet Komisi Ball Boy | Komisi |

> Baris lama yang rumusnya rusak (mis. rentang berhenti di baris 1101/1102) dicatat sebagai pengecualian rekonsiliasi, bukan dijadikan acuan.

## 6. Di luar MVP

Lihat [PRD](PRD.md) §7 dan baris "Setelah MVP" di §2.

## 7. Riwayat versi

### v0.3 — 2026-11-16
- D-019 s.d. D-033: coach tanpa akun, M17 masuk lingkup, M16 "Coming soon", RBAC dinamis, komisi dapat diubah, Komisi/Laporan/TV/Reminder dibaca wajib saat go-live (A-015, asumsi), gate OQ-12/13/17/21/28/32/08/16 ditandai selesai.

### v0.2 — 2026-11-16
- D-013 s.d. D-018: role internal, portal pelanggan/self-booking masuk lingkup (prioritas rilis menunggu OQ-25/OQ-29), migrasi hanya November, gate M04/M07/M14 diperbarui.

### v0.1 — 2026-11-14
- Draft awal dari audit sistem lama.
