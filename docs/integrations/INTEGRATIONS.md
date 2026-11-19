# Integrations — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Daftar integrasi eksternal sistem lama dan rencana sistem baru. Integrasi pasca-MVP berada di modul M15. Tidak ada credential di dokumen ini.

## 1. Ringkasan status

| Integrasi | Sistem lama | Goldengrove | Modul | Keputusan |
|---|---|---|---|---|
| WhatsApp click-to-chat (`wa.me`) | Dipakai untuk reminder & kontak | PLANNED (MVP): pelanggan **dan coach** (D-019, D-023) | M11 | D-023 |
| WhatsApp API (pengiriman otomatis) | Tidak ada | **Ditunda**: API berbayar belum dibuat (D-023) | M15 | D-023 |
| AYO (ayo.co.id) | Kanal booking pelanggan, dicatat manual sebagai metode bayar | PLANNED (manual) | M04, M07 | OQ-10 |
| Google Sheets (CMS lama) | Database utama | PLANNED (sumber import saja; data November 2026 + booking mendatang, D-016, D-033) | M14 | D-033 |
| Google Fonts / aset Google Drive | Font & logo web app lama | Tidak dipakai; aset disimpan di repo | — | — |
| Payment gateway | Tidak ada | **Tidak dipakai** pada tahap ini: self-booking memakai transfer + bukti bayar + approval admin (D-014, A-009) | — | Kemungkinan masa depan: OQ-31 |
| Email | Tidak ada | PLANNED (opsional, mis. reset password staf dan pelanggan) | M01 | OQ-29 |

## 2. WhatsApp click-to-chat

- **Lama**: tombol membuka `wa.me/<nomor>?text=...` dengan template reminder (BR-90); nomor dinormalisasi 62xxx (BR-60); sistem mencatat waktu "dibuka" (BR-91).
- **Baru (PLANNED)**: sama untuk MVP; dicatat di tabel `reminders` dengan channel `wa_link`. Tidak butuh credential. Berlaku untuk pengingat ke **pelanggan** dan ke **coach** (coach tanpa akun, D-019; nomor WA coach di master coach, BR-105).
- Keterbatasan: tidak ada konfirmasi pengiriman.

## 3. WhatsApp API

- **Ditunda (D-023)**: WhatsApp API berbayar belum dibuat. Bila kelak dibuat: penyedia, biaya, dan template pesan yang disetujui diputuskan saat itu (catat di DECISION_LOG).
- Bila kelak dibuat: pengiriman lewat queue, retry terbatas, status `sent`/`failed`, variabel `WHATSAPP_*` di `.env` (nama final sesuai penyedia), host keluar di-allowlist (SR-26).

## 4. AYO

- **Fakta**: 136 sesi lama bermetode "AYO"; tidak ada integrasi API.
- **PLANNED**: AYO tetap dicatat manual sebagai `channel = ayo` pada booking dan metode bayar. Sinkronisasi otomatis hanya bila AYO menyediakan akses resmi dan disetujui (OQ-10).
- AYO juga benchmark produk (D-005); tidak ada kode/aset AYO yang dipakai.

## 5. Google Sheets (sumber migrasi)

- **PLANNED**: dipakai hanya oleh M14 untuk import sekali jalan (bisa diulang sebelum cut-over), terbatas pada data **November 2026**, booking mendatang, pemain terkait, dan paket aktif (D-016, D-033). Preferensi: import dari file ekspor `.xlsx`; akses API Google Sheets hanya bila dibutuhkan.
- Bila memakai API: service account read-only, file credential **di luar repo**, path lewat `GOOGLE_SHEETS_CREDENTIALS_PATH`, ID sheet lewat `GOOGLE_SHEETS_CMS_ID` (nilai tidak ditulis di dokumen).
- Setelah cut-over, integrasi ini dimatikan.

## 6. Payment gateway

- **Tidak dipakai pada tahap ini.** Self-booking (D-014) dibayar lewat transfer di luar sistem; pelanggan mengunggah bukti bayar dan admin menyetujuinya (A-009). Tidak ada webhook dan tidak ada variabel `PAYMENT_*` yang dibutuhkan sekarang.
- Bila kelak ingin pembayaran online otomatis, itu keputusan baru (catat di DECISION_LOG); rancangan awal: webhook diverifikasi tanda tangan, idempotent, variabel `PAYMENT_*`. Terkait kebijakan DP/refund (OQ-31).

## 7. Email

- **PLANNED** opsional: reset password admin, notifikasi internal. Variabel `MAIL_*`. Untuk lokal memakai driver `log`.

## Riwayat versi

### v0.3 — 2026-11-16
- D-019/D-023/D-033: reminder WA manual ke pelanggan dan coach, WhatsApp API ditunda, cakupan import disetujui.

### v0.2 — 2026-11-16
- Payment gateway tidak dipakai (A-009); cakupan import November (D-016).

### v0.1 — 2026-11-14
- Daftar integrasi awal.
