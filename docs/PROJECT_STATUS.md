# Project Status — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Status hidup proyek. Dokumen ini **ditimpa**, bukan ditambah terus; riwayat ada di [CHANGELOG](CHANGELOG.md). Urutan fase ada di [ROADMAP](ROADMAP.md).

## 1. Ringkasan

| Item | Nilai |
|---|---|
| Fase saat ini | Fase 2 — Keputusan produk dan finalisasi dokumen (jawaban pemilik proyek diterima 16-11-2026) |
| Kode | Belum ada. Tidak ada project Laravel, database, atau migrasi. |
| Repo git | `git init` dijalankan 16-11-2026 di folder proyek (branch `main`, **belum ada commit**). Lokasi remote: OQ-33 (D-028). |
| Modul `IMPLEMENTED` | 0 dari 17 (M01 login staf dan fondasi RBAC sudah ada, modul belum lengkap) |
| Modul `PLANNED` | 17 (M01–M17; M16 tampil "Coming soon", D-026) |
| OQ | 36 total (OQ-01 s.d. OQ-36): **15 selesai** (OQ-01, 02, 04, 07, 08, 11, 12, 13, 15, 16, 17, 21, 26, 28, 32), **4 sebagian** (OQ-03, 22, 25, 27), 17 terbuka |
| OQ P0 yang masih terbuka | **OQ-29** (detail self-booking; pemilik akan menjawab nanti); **OQ-25** sebagian (hanya Academy menunggu); sisa **OQ-03** (batas jam H-1 di OQ-30; DP/refund di OQ-31, keduanya P1) |
| Keputusan terbaru | D-013 s.d. D-033 (16-11-2026): role dan RBAC dinamis, coach tanpa akun, self-booking, promo/voucher (M17), komisi dapat diubah, Blade + Livewire, VPS, bilingual, TV nama + inisial, migrasi November, sistem lama dilaporkan diamankan, `git init` |

## 2. Yang sudah selesai

- Audit sistem lama: source Apps Script, struktur Google Sheets (dari ekspor xlsx), web app (diamati read-only), benchmark AYO, standar dokumentasi Tuffero.
- Dokumentasi v0.1 (25 dokumen + `CLAUDE.md`).
- 16-11-2026: jawaban perwakilan tim (D-013 s.d. D-018) dan jawaban pemilik proyek (D-019 s.d. D-033) dicatat dan disebarkan ke seluruh dokumen (v0.3). Lingkup bertambah: self-booking dengan bukti bayar dan approval admin, promo/voucher (M17), komisi dapat diubah admin dengan tutup periode dan slip, UI bilingual.
- 16-11-2026: `git init` di folder proyek (D-028).

## 3. Status modul

Lihat tabel modul di [AI_PROJECT_CONTEXT](AI_PROJECT_CONTEXT.md) §5. Semua `PLANNED`.

## 4. Risiko

| ID | Risiko | Dampak | Mitigasi (usulan) | Terkait |
|---|---|---|---|---|
| R-01 | Pengamanan sistem lama belum terverifikasi | Bila laporan keliru, data pemain dan nomor WA tetap terbuka dan CMS bisa diubah orang luar | Pemilik **melaporkan sistem lama sudah diamankan** (D-027, 16-11-2026). AI belum memverifikasi ulang; lakukan pemeriksaan akses anonim ke web app dan spreadsheet | SEC-01, SEC-02, SEC-04, OQ-16 (selesai) |
| R-02 | Identitas pemain berbasis nama tidak konsisten | Riwayat, kuota paket, dan CRM salah saat migrasi | Tahap pemetaan nama manual sebelum import (cakupan lebih kecil karena hanya November 2026, D-016, D-033) | BR-61, D-033 |
| R-03 | Logika harga/komisi tersembunyi di rumus sheet | Hasil tagihan sistem baru berbeda dari lama | Test rekonsiliasi terhadap kolom AI/AJ lama | BR-30–BR-38, BR-80 |
| R-04 | Ada otomatisasi lama yang tidak diketahui (spreadsheet Monitor, penulis `Reminder Log`) | Fungsi hilang saat cut-over | Pemilik menelusuri automasi lain | OQ-09 |
| R-05 | Keputusan P0 yang tersisa tertunda | Portal self-booking dan prioritas rilis tidak bisa difinalkan | Kumpulkan jawaban OQ-29 dan konfirmasi A-015 (OQ-25); Academy menunggu keputusan pemilik | OQ-25, OQ-29 |
| R-06 | ~~Commit masuk ke repo home directory~~ **Selesai 2026-11-16**: `git init` di folder proyek | — | Remote repo masih OQ-33 | D-028 |
| R-07 | Dua sistem berjalan paralel saat transisi | Data ganda/berbeda antar-sistem | Tentukan tanggal cut-over dan satu sumber input | ROADMAP Fase 8 |
| R-08 | Admin terbiasa input dari HP | Adopsi rendah bila UI baru tidak mobile-first | UI booking mobile-first | DESIGN_SYSTEM |
| R-09 | **Lingkup bertambah** oleh self-booking (D-014) dan promo/voucher (D-021): akun pelanggan, unggah file, antrean approval, penahanan slot, mesin promo | Jadwal mundur; permukaan serangan publik bertambah | Tetapkan prioritas rilis (OQ-25); kerjakan portal sebagai fase terpisah (ROADMAP Fase 6a); jaga SR-28 s.d. SR-38 | OQ-25, OQ-29, OQ-34, FR-75–FR-90 |
| R-10 | Pembayaran di luar sistem (transfer + bukti), tanpa gateway | Bukti palsu atau dipakai ulang; beban verifikasi manual admin/Finance; double booking saat menunggu approval | Verifikasi manual terhadap mutasi, deteksi hash duplikat, kedaluwarsa slot, activity log | A-009, SR-34–SR-36, THREAT_MODEL |
| R-11 | Jawaban singkat bisa ditafsirkan berbeda. Pemilik bisnis kini tercatat (Rifan Heriyadi; Chania = Admin 1, admin kepala; D-030), tetapi **technical lead belum disebut**. Tafsiran masih asumsi: A-011/OQ-30 (batas jam H-1), A-013 (aturan komisi = data berparameter), A-014 (format nama TV), A-015 (modul wajib go-live) | Keputusan keliru dibangun | Konfirmasi asumsi pada tinjauan berikutnya | OQ-22, OQ-30, A-013..A-015 |
| R-12 | Aturan komisi dapat diubah admin (D-022) dan RBAC dinamis (D-032) memperbesar risiko perubahan yang tidak sah atau eskalasi hak akses | Angka komisi/harga atau hak akses berubah tanpa jejak | Permission khusus, activity log, tanpa evaluasi rumus bebas (SR-39, SR-40) | A-013, THREAT_MODEL |

## 5. Langkah berikutnya

1. Pemilik meninjau dokumentasi v0.3 dan mengonfirmasi asumsi A-012 s.d. A-015.
2. Verifikasi pengamanan sistem lama (R-01).
3. Pemilik menanyakan dan menjawab OQ yang ditunda: OQ-05, 06, 09, 10, 14, 18, 19, 20, 23, 24, 29, 30, 31 dan Academy (OQ-25).
4. Tetapkan remote repo dan detail VPS (OQ-33); lakukan commit pertama dokumentasi bila diizinkan.
5. Setelah OQ P0 selesai, lanjut ke Fase 4 (setup proyek) di [ROADMAP](ROADMAP.md).
