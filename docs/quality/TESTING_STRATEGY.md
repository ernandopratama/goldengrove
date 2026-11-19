# Testing Strategy — Goldengrove

> **Status dokumen:** Draft v0.4 · **Terakhir diperbarui:** 2026-11-19 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Strategi pengujian sistem baru. Belum ada kode dan belum ada test; semua isi `PLANNED`.

## 1. Prinsip

- Logika uang (harga, diskon, komisi, total invoice) dan pencegahan bentrok **wajib** punya test otomatis sebelum dianggap selesai.
- Test berjalan di database terpisah `goldengrove_test` (`.env.testing`), tidak pernah di database development/production.
- Jangan pernah menyatakan test lulus tanpa menjalankannya; laporan kerja mencantumkan perintah dan hasil aktual.
- Bug yang ditemukan diperbaiki bersama test yang mereproduksinya.

## 2. Framework

| Item | Rencana | Status |
|---|---|---|
| Test runner | **PHPUnit** (default Laravel), diputuskan D-043. | PLANNED |
| Analisis statis | Larastan (lihat [CODE_STANDARDS](CODE_STANDARDS.md)). | PLANNED |
| Format | Laravel Pint. | PLANNED |
| Browser/E2E | Opsional setelah MVP (mis. Laravel Dusk/Playwright); untuk MVP diganti checklist manual §6. | PLANNED |

## 3. Piramida test

| Lapisan | Cakupan | Contoh |
|---|---|---|
| Unit | Service murni tanpa HTTP | `PricingService`, `CommissionService`, normalisasi nomor WA (BR-60) dan nama (BR-61), status CRM (BR-63), generator kode booking (BR-26). |
| Feature | HTTP/Livewire + DB | Booking, invoice, pembayaran, otorisasi, import. |
| Integrasi | Konkurensi, queue, scheduler | Bentrok booking paralel, job reminder. |
| Manual | Checklist rilis | §6. |

## 4. Test wajib per modul

| Modul | Test wajib |
|---|---|
| M03 Master Data | Tarif berlaku: tarif terbaru ≤ tanggal sesi dipilih (BR-30, BR-34). |
| M04 Booking | Validasi wajib isi & jam (BR-22); bentrok court & coach (BR-23, BR-24); Off-Court dikecualikan (BR-03); multi-court satu kode (BR-20); kode unik. **Test konkurensi**: dua request paralel ke slot yang sama → hanya satu berhasil. |
| Mesin harga | Setiap rumus BR-30 s.d. BR-38 diuji dengan kasus: weekday/weekend, peak/off-peak, batas jam peak, aturan BR-32, diskon court default sewa vs non-sewa, skema harga tetap vs tarif coach per pax, jumlah peserta 0 (pakai kapasitas) dan > 4, paket, ball boy (flag vs nama), sesi Dibatalkan/Reschedule = 0. |
| M07 Billing | Total invoice = jumlah booking lines; status lunas (BR-51); DP + pelunasan; invoice tidak berubah ketika tarif master diubah (BR-39). |
| M08 Komisi | Urutan fallback BR-80 (aturan seed); komisi academy per sesi vs per jam; ball boy per jam (BR-81); tidak ada komisi untuk sesi batal. **Aturan dapat diubah admin** (FR-91): aturan baru berlaku mulai tanggalnya dan tidak mengubah komisi periode tertutup; **tutup periode** mengunci angka; slip sesuai total (BR-108); aturan tidak dapat berisi ekspresi bebas (SR-39). |
| M17 Promo/voucher | CRUD hanya untuk permission `promo.manage`; voucher kedaluwarsa/habis kuota ditolak; pemakaian tercatat sekali per booking; potongan tersimpan sebagai snapshot (BR-39). Aturan penumpukan menunggu OQ-34. |
| M05 CRM | Ambang status (BR-63, OQ-23); nama anonim tidak menjadi pemain (BR-62). |
| M02 Otorisasi / RBAC dinamis (D-032) | Matriks seed role × permission untuk Superadmin, Admin 1–3, Owner, Finance, pelanggan (SR-04, SR-05); hanya Superadmin yang dapat mengubah permission (SR-40); Superadmin terakhir tidak dapat dinonaktifkan/dicabut hak-nya; permission baru langsung berlaku; coach tidak dapat login (D-019); akses tanpa login (SR-01). |
| Bilingual (D-031) | Default `id`; berganti ke `en` mengubah teks; setiap kunci terjemahan ada di kedua bahasa; tidak ada kunci hilang yang tampil mentah; format tanggal/angka mengikuti locale; zona waktu `Asia/Jakarta`. |
| Reminder WA (D-023, FR-95) | Tautan wa.me ke pelanggan dan coach berisi teks benar dan nomor 62xxx; pengingat coach tidak memuat data pribadi pemain lain; log tercatat. |
| Self-booking dan approval (D-014) | Alur status draft → menunggu approval → disetujui/ditolak/kedaluwarsa (BR-95); booking tidak bisa diajukan tanpa bukti bayar (BR-96); hanya peran berwenang yang bisa approve/tolak, pelanggan tidak bisa menyetujui bookingnya sendiri (SR-35); dua admin menyetujui bersamaan → satu berhasil (idempoten); slot dilepas saat ditolak/kedaluwarsa (SR-36); cek bentrok berlaku juga untuk self-booking, termasuk race admin vs pelanggan (BR-98); approve/tolak masuk activity log. |
| Batas H-1 (D-015) | Ubah/batal sebelum batas diterima, sesudah batas ditolak atau butuh override tercatat (BR-100 s.d. BR-102, SR-37); kasus tepat di batas dan **pergantian tanggal tengah malam**: H-1 dihitung dari tanggal jadwal (D-020), mis. sesi tanggal T dapat diubah pada tanggal T−1 dan ditolak pada tanggal T. Batas jam akhir H-1 menunggu OQ-30, jadi test memakai ambang konfigurasi. |
| Unggah bukti bayar (SR-31 s.d. SR-34) | File valid diterima; ekstensi ganda, MIME palsu, file terlalu besar, file kosong, terlalu banyak file ditolak; nama asli tidak dipakai sebagai path; file tidak dapat diakses lewat URL langsung; hash sama pada booking lain memicu tanda duplikat. |
| IDOR (SR-30) | Pelanggan A mengakses booking, invoice, dan bukti bayar pelanggan B lewat ID/URL → ditolak dengan respons yang tidak membedakan "tidak ada" dan "bukan milikmu"; staf tanpa hak tidak bisa melihat bukti bayar. |
| Keamanan | XSS dengan nama `<script>` (SR-09); CSRF (SR-16); tautan invoice tanpa tanda tangan (SR-17); manipulasi harga dari request (SR-11). |
| M14 Import | Import sampel ekspor lama: jumlah baris, pengelompokan booking tanpa kode, pemetaan alias, idempotensi (jalan dua kali tanpa duplikasi). |

## 5. Rekonsiliasi dengan sistem lama

- Buat **fixture** dari sampel baris `Log Sesi` lama (data dianonimkan): input (tanggal, jam, kelas, coach, court, jumlah peserta, diskon, paket, ball boy) dan output lama (R, S, AA, AB, AE, AH, AI, AJ).
- Test rekonsiliasi menghitung ulang dengan service baru dan membandingkan dengan output lama.
- Selisih yang disengaja (mis. bug rumus lama, keputusan OQ baru) dicatat per kasus beserta alasan; selisih lain = bug.
- Sampel harus mencakup setiap jenis kelas, setiap coach aktif (dianonimkan sebagai Coach A, B, …), weekday/weekend, peak/off-peak, sebelum dan sesudah 2026-11-05.
- Rekonsiliasi agregat dilakukan saat import untuk **bulan November 2026** (D-016; lihat [DATABASE](../database/DATABASE.md) §6). Sampel fixture tetap boleh mencakup bulan lain untuk menguji mesin harga.

## 6. Checklist manual sebelum rilis

- [ ] Login/logout setiap role; akses halaman terlarang ditolak.
- [ ] Buat booking satu court dan multi-court dari HP (lebar 375 px).
- [ ] Coba booking bentrok court dan coach.
- [ ] Ubah status sesi dan ball boy; cek total invoice berubah sesuai aturan.
- [ ] Buka invoice lewat tautan publik; tautan diubah satu karakter → ditolak.
- [ ] Catat DP lalu pelunasan (aturan DP menunggu OQ-31).
- [ ] Self-booking dari HP pelanggan: pilih slot, unggah bukti bayar, lihat status; admin approve dan tolak; slot kembali bebas setelah ditolak.
- [ ] Coba buka booking dan bukti bayar pelanggan lain dengan mengganti ID di URL → ditolak.
- [ ] Coba ubah/batal setelah lewat H-1 → ditolak atau butuh override.
- [ ] Reminder WA ke pelanggan dan ke coach terbuka dengan teks benar dan tercatat.
- [ ] Ganti bahasa ke Inggris dan kembali ke Indonesia; tidak ada teks tertanam.
- [ ] Superadmin mengubah permission sebuah role; perubahan berlaku dan tercatat; non-Superadmin tidak dapat.
- [ ] Layar TV tampil dan memperbarui data; menampilkan nama dan inisial; tautan diubah → ditolak.
- [ ] Laporan omzet bulan uji sama dengan rekonsiliasi.
- [ ] `composer audit` / `npm audit` (SR-22), `APP_DEBUG=false` di production (SR-25).

## 7. Perintah (rencana)

```bash
php artisan test
```

```bash
vendor/bin/pint --test
```

```bash
vendor/bin/phpstan analyse
```

Perintah final dicatat ulang setelah proyek Laravel dibuat.

## Riwayat versi

### v0.4 — 2026-11-19
- Test runner PHPUnit (D-043).

### v0.3 — 2026-11-16
- D-019 s.d. D-033: test RBAC dinamis, komisi dapat diubah + tutup periode, M17, bilingual, reminder coach, batas H-1 berbasis tanggal (tengah malam), TV nama + inisial.

### v0.2 — 2026-11-16
- Menambah test untuk self-booking/approval, batas H-1, unggah bukti bayar, IDOR; matriks role D-013; rekonsiliasi bulan November (D-016).

### v0.1 — 2026-11-14
- Strategi awal.
