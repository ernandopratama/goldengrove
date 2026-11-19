# Deployment Runbook — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Langkah deploy, verifikasi, rollback, dan cut-over dari sistem lama. Seluruh isi `PLANNED`. Target hosting adalah **VPS** (D-025); penyedia, spesifikasi, dan OS menunggu OQ-33, sehingga langkah dijaga generik. Konfigurasi environment: [ENVIRONMENT_AND_DEPLOYMENT](ENVIRONMENT_AND_DEPLOYMENT.md).

## 1. Prasyarat

- Server memenuhi kebutuhan di ENVIRONMENT_AND_DEPLOYMENT §6.
- `.env` production terisi di server (tidak di repo); `APP_ENV=production`, `APP_DEBUG=false` (SR-25).
- Document root mengarah ke `public/`.
- Cron scheduler terpasang:

```bash
* * * * * cd /path/ke/goldengrove && php artisan schedule:run >> /dev/null 2>&1
```

- Queue worker berjalan di bawah supervisor atau systemd (VPS, D-025).
- Firewall aktif (hanya SSH, 80, 443), akses SSH dengan kunci, MySQL hanya `localhost`, HTTPS aktif, backup terjadwal untuk database dan disk privat bukti bayar (detail OQ-33).

## 2. Deploy rutin

1. Pastikan test, Pint, dan Larastan lulus di branch yang akan dirilis (lihat [TESTING_STRATEGY](../quality/TESTING_STRATEGY.md)).
2. **Backup database production** dan disk privat bukti bayar, lalu catat nama file backup (SR-21).
3. Aktifkan maintenance mode:

```bash
php artisan down
```

4. Ambil kode versi rilis (git pull tag/branch rilis).
5. Pasang dependency:

```bash
composer install --no-dev --optimize-autoloader
```

```bash
npm ci
```

```bash
npm run build
```

6. Jalankan migration:

```bash
php artisan migrate --force
```

7. Bangun cache konfigurasi:

```bash
php artisan config:cache
```

```bash
php artisan route:cache
```

```bash
php artisan view:cache
```

8. Restart queue worker (worker dijalankan ulang otomatis oleh supervisor/systemd):

```bash
php artisan queue:restart
```

9. Matikan maintenance mode:

```bash
php artisan up
```

10. Catat rilis di [CHANGELOG](../CHANGELOG.md).

## 3. Verifikasi setelah deploy

- [ ] Halaman login tampil via HTTPS; header keamanan ada (SR-24).
- [ ] Login berhasil untuk setiap role (Superadmin, Admin 1–3, Owner, Finance, dan pelanggan bila portal aktif); route terlindungi menolak tanpa login; coach tidak punya akun.
- [ ] Bahasa default Indonesia; pemilih bahasa Inggris berfungsi; zona waktu `Asia/Jakarta`.
- [ ] Jadwal hari ini tampil; buat booking uji di jam kosong lalu batalkan (atau di staging).
- [ ] Tautan invoice publik terbuka; tautan diubah → ditolak.
- [ ] (Bila portal pelanggan aktif) bukti bayar uji tidak bisa dibuka lewat URL langsung ke file; hanya lewat route terotorisasi (SR-32).
- [ ] Scheduler dan queue berjalan (cek log/`failed_jobs`).
- [ ] Log aplikasi tanpa error baru.

## 4. Rollback

1. `php artisan down`.
2. Kembalikan kode ke tag rilis sebelumnya, ulangi langkah dependency/build/cache.
3. Bila migration rilis mengubah data atau tidak aman di-rollback: **restore backup** dari langkah 2.2, bukan `migrate:rollback`.
4. `php artisan queue:restart`, `php artisan up`, verifikasi §3, catat insiden di CHANGELOG.

## 5. Cut-over dari sistem lama — `PLANNED`

1. **Persiapan**: import uji berulang di staging; rekonsiliasi angka **bulan November 2026** lulus (DATABASE §6; cakupan D-016); pengguna dilatih. Akun staf (Superadmin, Admin 1–3, Owner, Finance, D-013) dibuat sebelum cut-over; seed role dan permission sesuai D-032.
2. **Tetapkan tanggal cut-over** bersama pemilik (OQ-24).
3. **Bekukan sheet**: hentikan input di Google Sheets dan web app lama (ubah akses ke read-only/akun pemilik saja; pemilik melaporkan sistem lama sudah diamankan, D-027, dan perlu diverifikasi ulang sebelum cut-over).
4. **Ekspor final** CMS ke `.xlsx`; simpan di lokasi aman di luar repo.
5. **Import final** ke production (M14), **data November 2026, booking mendatang, pemain terkait, dan paket aktif** (D-016, D-033); jalankan laporan import dan rekonsiliasi; selesaikan pemetaan nama yang tersisa (jumlahnya jauh lebih kecil daripada seluruh riwayat). Data di luar November tetap di arsip spreadsheet read-only.
6. **Verifikasi** booking mendatang (termasuk sesi terjadwal setelah tanggal cut-over; booking mendatang ikut diimpor sesuai D-033) sama dengan sheet.
7. **Paralel terbatas** (durasi diputuskan pemilik): sistem baru menjadi sumber utama; sheet hanya referensi baca.
8. **Matikan** web app lama dan integrasi import Google Sheets; arsipkan spreadsheet.

## Riwayat versi

### v0.3 — 2026-11-16
- D-025 VPS (hardening dasar, supervisor/systemd), D-033 cakupan import disetujui, D-027 pengamanan sistem lama dilaporkan selesai.

### v0.2 — 2026-11-16
- Cut-over memakai import kecil bulan November (D-016); backup disk bukti bayar; verifikasi akses file privat; PIC pengamanan sistem lama (D-017).

### v0.1 — 2026-11-14
- Runbook generik awal.
