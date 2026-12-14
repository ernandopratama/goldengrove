# Project Glossary — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> Satu istilah = satu arti di seluruh dokumen dan kode. Bila istilah lama (Google Sheets) berbeda dengan istilah sistem baru, keduanya dicantumkan.

## 1. Istilah bisnis

| Istilah | Arti | Istilah lama / kolom sheet |
|---|---|---|
| Golden Grove | Golden Grove Padel Academy, venue padel dengan 4 court yang menjalankan sewa court, coaching, academy, dan program komunitas. | — |
| Goldengrove | Nama proyek dan sistem baru (slug `goldengrove`). | — |
| Court | Lapangan padel (`Court 1`–`Court 4`). | Lapangan (kolom K) |
| Off-Court | Lokasi sesi di luar lapangan (mis. latihan Strength). Tidak dicek bentrok court. | Off-Court |
| Booking | Satu pemesanan oleh satu penanggung tagihan, berisi satu atau lebih sesi pada jam yang sama, diidentifikasi kode booking. | Kode Booking (kolom AM) |
| Sesi | Pemakaian satu court (atau Off-Court) pada satu rentang waktu untuk satu jenis kelas. | 1 baris `Log Sesi` |
| Kode booking | 8 karakter acak unik yang mengikat sesi-sesi satu booking dan dipakai di invoice/reminder (ditampilkan kapital sebagai Booking ID). | Kode Booking |
| Jenis kelas | Tipe layanan sesi: Sewa Court, Private, Semi-Private (Duo), Trio, Group/Clinic, Kids Academy, Ladies Clinic, Academy · Court, Academy Privat · Court, Academy · Strength. | Jenis Kelas (kolom G) |
| Sewa Court | Sewa lapangan tanpa coaching. | Sewa Court (Tanpa Coaching) |
| Coaching | Sesi berbayar per sesi dengan coach. | — |
| Academy | Program pelatihan berlangganan bulanan dengan kuota sesi per bulan; sesinya tidak ditagih per sesi. | sheet `Academy` |
| Paket coaching | Pembelian sekaligus sejumlah sesi (5x/10x/15x, Grove Team) dengan diskon %. | Paket Coaching (kolom AF), sheet `PAKET KHUSUS` |
| Peserta / Pemain / Player | Orang yang ikut sesi. Dokumen ini memakai **pemain** untuk entitas data, **peserta** untuk keikutsertaan dalam sesi. | Peserta 1–4, Database Peserta, Player |
| Penanggung tagihan | Peserta 1 dari booking; menerima invoice dan reminder. | Peserta 1 |
| Pemain anonim | Peserta tanpa identitas (teman, guest, tamu, partner, `-`). | — |
| Coach | Pelatih. "Tanpa Coach" berarti sesi tanpa pelatih. | Coach (kolom J) |
| Ball boy | Petugas pemungut bola; layanan add-on berbayar per jam dan berkomisi. | ADD On Ball Boy, Ball BOY |
| Peak / Off Peak | Kategori jam tarif court. | Kategori Jam |
| Weekday / Weekend | Tipe hari tarif court (Sabtu–Minggu = Weekend). | Tipe Hari |
| Tarif berlaku mulai | Tanggal efektif sebuah tarif; tarif yang dipakai adalah yang terbaru ≤ tanggal sesi. | Berlaku Mulai |
| Court Net | Biaya court setelah diskon court. | Court Net (kolom AE) |
| Grand total | Total tagihan sesi = coaching − diskon paket + court net + ball boy. | Grand Total (kolom AI) |
| DP | Down payment, pembayaran sebagian. | Status Bayar = DP |
| Reschedule | Sesi dipindah jadwal; sesi lama tidak ditagih. | Status Sesi = Reschedule |
| Komisi coach | Bagian pendapatan coaching untuk coach. | Komisi Coach (kolom AJ) |
| Status keaktifan | Baru (belum ada sesi), Active (≤ 30 hari), Returning (≤ 90 hari), Dormant (di atasnya), berdasarkan hari sejak kunjungan terakhir; ambang adalah pengaturan (D-049). Kategori Inactive tidak dipakai. | Status CRM |
| Reminder | Pesan WhatsApp pengingat jadwal ke penanggung tagihan dan ke coach (coach tanpa akun, D-019); dikirim manual lewat tautan wa.me (D-023). | Log Reminder / Reminder Log |
| Mode TV | Layar besar di lobi yang menampilkan ketersediaan court, nama, dan inisial pemain (D-029). | TV.html / Court Monitor |
| Superadmin | Role internal dengan semua akses; **satu-satunya** yang dapat menambah/mengurangi permission role (D-013, D-032). | — |
| Admin (Admin 1–3) | Role internal operasional: booking, jadwal, ubah status, approve bukti bayar. Tiga role dengan hak yang sama (D-032). | Admin / front desk |
| Admin 1 (admin kepala) | Admin 1 dijabat Chania (D-030); sebutan "kepala" tidak memberi hak tambahan (D-032). | — |
| Owner | Role pemilik/manajemen; seed: semua laporan (D-013, D-032). Pemilik bisnis: Rifan Heriyadi (D-030). | Owner / manajemen |
| Finance | Role internal keuangan (D-013); seed: invoice, pembayaran, komisi, laporan keuangan (D-032). | — |
| Pelanggan | Pengguna eksternal dengan akun sendiri untuk self-booking (D-014, A-008). | — |
| Self-booking | Pemesanan jadwal oleh pelanggan sendiri melalui portal; sah setelah bukti bayar diunggah dan admin menyetujui (D-014). | — |
| Bukti bayar | Gambar/PDF bukti transfer yang diunggah pelanggan; disimpan privat dan diperiksa manual oleh admin (A-009). | — |
| Approval | Keputusan admin menyetujui (approve) atau menolak bukti bayar dan booking self-booking (BR-97). | — |
| H-1 | Batas paling lambat **satu hari sebelum tanggal jadwal** untuk mengubah jadwal atau membatalkan (D-015, D-020). Contoh: sesi Sabtu 20 Nov → H-1 = Jumat 19 Nov. Batas jam akhir → OQ-30. | — |
| Promo | Aturan potongan harga yang dikelola admin (nama, jenis, nilai, periode, syarat); modul M17 (D-021). | Master Promo |
| Voucher | Kode potongan yang dapat ditukar pada booking, dengan masa berlaku dan batas pemakaian (D-021, OQ-34). | — |
| Tutup periode | Penguncian angka komisi suatu periode sehingga tidak berubah lagi (BR-108, D-022). | — |
| Slip komisi | Dokumen rekap komisi per coach/ball boy untuk satu periode yang sudah ditutup (BR-108). | — |
| Bilingual / i18n | UI tersedia dalam bahasa Indonesia (default) dan Inggris lewat file terjemahan (D-031). | — |
| Coming soon | Label menu untuk fitur yang belum dikerjakan; saat ini M16 Competition (D-026). | — |
| AYO | Platform pihak ketiga (ayo.co.id) yang dipakai pelanggan untuk booking; di Goldengrove dicatat sebagai metode/kanal bayar. Juga benchmark produk (D-005). | Payment Method = AYO |

## 2. Istilah teknis

| Istilah | Arti |
|---|---|
| Sistem lama | Google Apps Script (Control Center) + Google Sheets "Coaching Management System" (CMS). |
| CMS | Spreadsheet "Coaching Management System", database lama. Tidak sama dengan "CMS" sebagai content management system. |
| Control Center | Web app Apps Script lama (`App.html`, `TV.html`, `InputForm.html`, `Invoice.html`). |
| Spreadsheet Monitor | File Google Sheets tempat proyek Control Center terikat (menu "Golden Grove"); **bukan** Mode TV. Lokasi belum diketahui (OQ-09). |
| Snapshot harga | Salinan nilai harga yang disimpan pada transaksi saat dibuat. |
| Master data | Data referensi yang diatur admin (court, kelas, coach, tarif, paket, dll). |

## 3. Prefiks ID dokumen

| Prefiks | Arti | Dokumen |
|---|---|---|
| D-### | Keputusan | [DECISION_LOG](project-management/DECISION_LOG.md) |
| A-### | Asumsi | [DECISION_LOG](project-management/DECISION_LOG.md) §2 |
| OQ-xx | Pertanyaan terbuka | [OPEN_QUESTIONS](project-management/OPEN_QUESTIONS.md) |
| BR-xx | Aturan bisnis | [BUSINESS_RULES](product/BUSINESS_RULES.md) |
| FR-xx / NFR-xx | Kebutuhan fungsional / non-fungsional | [PRD](product/PRD.md) |
| SEC-xx | Temuan keamanan sistem lama | [THREAT_MODEL](security/THREAT_MODEL.md) |
| SR-xx | Persyaratan keamanan sistem baru | [SECURITY_REQUIREMENTS](security/SECURITY_REQUIREMENTS.md) |
| R-xx | Risiko | [PROJECT_STATUS](PROJECT_STATUS.md) |
| M01–M17 | Modul sistem baru (M16 "Coming soon", M17 Promotions & Vouchers) | [PRD](product/PRD.md) §5 |
