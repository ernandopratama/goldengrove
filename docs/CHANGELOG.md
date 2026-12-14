# Changelog — Goldengrove

> **Status dokumen:** Draft v0.6 · **Terakhir diperbarui:** 2026-11-20 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Riwayat perubahan kode dan dokumen, terbaru di atas. Format entri: `## YYYY-MM-DD — judul (D-/OQ- terkait)`, lalu Status, Perubahan, Diuji, Belum. Bila file menjadi terlalu panjang, entri lama dipindah ke arsip per tahun.

## 2026-11-20 — Indeks /dev memuat semua layar portal; galeri komponen diperiksa

- **Status:** alat bantu lokal (`APP_ENV=local`), data fiktif. Semua modul tetap `PLANNED`.
- **Temuan:** indeks hanya memuat 4 layar portal, padahal ada 8 (Ajukan booking, Tiket, Invoice, Ubah jadwal tidak terdaftar dan hanya bisa dibuka lewat tautan dari layar lain). Galeri komponen sudah mengikuti token dan memakai `cases()` enum, jadi status pemain D-049 (termasuk Baru) otomatis tampil; tidak perlu perubahan.
- **Perubahan:** indeks menambah Ajukan booking, Tiket pelanggan, Invoice pelanggan, dan Ubah jadwal; tiga yang terakhir memakai kode contoh `PC8N2QWE` dari `PortalFixture` (disetujui dan masih bisa diubah). Teks id dan en ditambahkan.
- **Diuji:** `PrototypeIndexTest` memeriksa semua tautan baru; `php artisan test` lulus, Pint lulus; browser 375 px gelap (indeks dan galeri), sapuan lebar indeks dan galeri di 375, 768, 1024, 1440 px (terang, gelap+en) tanpa scroll horizontal.

## 2026-11-20 — Portal pelanggan: layar Daftar booking dikelompokkan (FR-78, BR-100)

- **Status:** prototipe lokal, data fiktif (`/dev/screens/portal`). Portal self-booking tetap `PLANNED` (OQ-29). Proyek Stitch yang dipilih tidak memuat layar ini.
- **Temuan:** semua booking dalam satu daftar datar dengan urutan data contoh; booking yang butuh perhatian bercampur dengan yang sudah selesai; catatan batas H-1 (D-050/D-051) diulang di setiap kartu disetujui.
- **Perubahan:** dua kelompok berjudul, Mendatang (menunggu atau disetujui, tanggal hari ini ke depan, terdekat dulu) dan Riwayat (ditolak, kedaluwarsa, dibatalkan, atau lewat, terbaru dulu), dengan jumlah dan keadaan kosong per kelompok; catatan batas H-1 tampil sekali di atas daftar; judul kartu menjadi `h3` di bawah judul kelompok `h2`.
- **Sengaja tidak dibuat:** aturan baru; pengelompokan hanya tampilan dari status dan tanggal yang sudah ada. Langkah setelah penolakan tetap menunggu OQ-29, DP dan refund tetap OQ-31.
- **Diuji:** tes daftar booking diperluas (urutan kelompok dan kartu, catatan sekali, en); `php artisan test` 156 lulus, Pint lulus; browser 375 px gelap, sapuan lebar 375, 768, 1024, 1440 px (terang, gelap, en) tanpa scroll horizontal.

## 2026-11-20 — Portal pelanggan: layar Ajukan booking, status tombol jujur (FR-78, BR-96)

- **Status:** prototipe lokal, data fiktif (`/dev/screens/portal/book`). Portal self-booking tetap `PLANNED` (OQ-29). Proyek Stitch yang dipilih tidak memuat layar ini.
- **Temuan:** tombol Ajukan aktif begitu bukti dipilih walau jenis layanan (wajib) kosong, dan teks status hanya menyebut bukti; pelanggan juga diminta transfer sesuai total padahal total hanya tertulis "Dihitung server".
- **Perubahan:** tombol aktif hanya bila bukti ada dan isian wajib `[data-proof-require]` terisi; teks status menyebut yang masih kurang (bukti, layanan, atau keduanya) dan berganti saat keadaan berubah. Catatan prototipe OQ-52 ditambahkan pada bagian harga.
- **Sengaja tidak dibuat:** estimasi harga di klien (harga dihitung server, SR-11; tidak mengarang tarif). Cara pelanggan tahu total sebelum transfer dicatat sebagai OQ-52 (rekomendasi: pratinjau total hanya baca dari server).
- **Diuji:** tes `test_portal_booking_form_requires_valid_free_slot_and_proof` diperluas (atribut data status, OQ-52, teks Inggris); `php artisan test` 156 lulus, Pint lulus; browser 375 px: awal nonaktif, hanya layanan nonaktif, layanan + bukti aktif, hanya bukti nonaktif; sapuan lebar 375, 768, 1440 px (terang, gelap, en).
- **Dokumen:** `OPEN_QUESTIONS.md` v0.9 (OQ-52).

## 2026-11-20 — Portal pelanggan: layar Pilih jadwal lebih mudah dipindai (FR-78, SR-38)

- **Status:** prototipe lokal, data fiktif (`/dev/screens/portal/slots`). Portal self-booking tetap `PLANNED` (OQ-29). Proyek Stitch yang dipilih tidak memuat layar ini.
- **Temuan:** chip tanggal pertama menempel di tepi layar HP karena `snap-start` mengabaikan padding strip; pelanggan harus mencoba tanggal dan court satu per satu untuk menemukan jam kosong; keadaan kosong hanya menyuruh "coba court atau tanggal lain".
- **Perubahan:**
  - Strip tanggal: `scroll-px-4` agar chip pertama sejajar dengan isi halaman; tiap tanggal menulis jumlah jam mulai kosong pada court terpilih ("3 kosong") atau "Penuh", sebagai teks, bukan hanya warna; chip dilebarkan ke 64 px agar angka dua digit tidak turun baris.
  - Chip court menulis jumlah jam mulai kosong pada tanggal terpilih; `aria-label` memuat kalimat lengkap ("Court 1, 3 jam mulai kosong").
  - Keadaan kosong menawarkan tombol "Jam kosong terdekat: ..." (tanggal, court, dan jam), dicari dari tanggal terpilih ke depan dengan court terpilih lebih dulu.
  - Hanya angka dan jam yang ditampilkan; tidak ada nama pemain atau detail booking lain (SR-38).
- **Sengaja tidak dibuat:** harga atau label peak per jam (aturan tarif pelanggan belum diputuskan), pengelompokan pagi/siang/malam (batasnya akan mengarang aturan), dan pilihan durasi di layar ini (tetap di layar Ajukan booking).
- **Diuji:** dua tes baru (jumlah per tanggal dan court sama dengan data; jam kosong terdekat saat hari ini sudah habis dengan waktu dibekukan pukul 21.30), tes lama jam kosong tetap lulus; `php artisan test`, Pint; browser: 375 px terang dan gelap, 1440 px terang, sapuan lebar tiga varian × 375, 768, 1440 px (id dan en) tanpa scroll horizontal.
- **Belum:** tombol jam terdekat tidak terlihat langsung di browser karena data contoh tidak memuat kombinasi tanggal dan court yang kosong; perilakunya dijaga tes dengan waktu dibekukan.

## 2026-11-20 — Portal pelanggan: layar Ubah jadwal (D-050, D-051, D-052, OQ-51)

- **Status:** prototipe lokal, data fiktif, tidak menyimpan (`/dev/screens/portal/ubah/{kode}`). Alur ubah jadwal tetap `PLANNED`. Proyek Stitch yang dipilih tidak memuat layar ini.
- **Latar:** tombol "Ubah jadwal" di Booking saya hanya memunculkan toast; mekanismenya sudah diputuskan (D-052) tetapi tidak ada layarnya.
- **Perubahan:**
  - Layar: kartu Jadwal sekarang, navigator tanggal 7 hari, pilihan court, daftar jam mulai kosong (hanya yang muat sepanjang durasi booking dan bukan slot saat ini), ringkasan Sebelum dan Sesudah, tombol konfirmasi yang nonaktif sampai jam dipilih. Pilihan lewat query (`date`, `court`, `start`) dan divalidasi terhadap daftar kosong; nilai tak dikenal atau berbentuk array tidak memilih apa pun dan tidak menyebabkan galat.
  - Aturan yang ditampilkan: batas pelanggan 23.59 pada hari H-1 (D-050); sesi lama berstatus Reschedule dan tidak ditagih, sesi baru dalam booking yang sama, pembayaran tetap melekat ke booking (D-052). Setelah batas, formulir dikunci dengan keterangan bahwa hanya admin yang dapat mengubah dengan alasan tercatat (D-051).
  - Hanya booking berstatus Disetujui; selain itu dan kode salah memberi 404. Tombol "Ubah jadwal" di Booking saya kini menjadi tautan dan hanya ada pada booking yang masih bisa diubah.
  - Kunci terjemahan `portal.my.reschedule_prototype` dihapus (tidak dipakai lagi).
  - **OQ-51** ditambah di `OPEN_QUESTIONS.md` (v0.8): selisih tarif bila slot baru berbeda, langsung berlaku atau menunggu approval admin, boleh ganti durasi dan court atau tidak, dan batas jumlah perubahan. Durasi tetap di prototipe hanyalah usulan dan ditandai demikian.
- **Sengaja tidak dibuat:** perhitungan selisih harga, alasan perubahan oleh pelanggan (alasan wajib hanya untuk admin, D-051), dan pembatasan jumlah perubahan; semuanya belum diputuskan.
- **Diuji:** `test_portal_reschedule_picks_a_free_slot_before_the_deadline_and_locks_after_it` (pilih jam, nilai buruk, terkunci, 404, id dan en, tautan hanya pada booking yang bisa diubah); `php artisan test`, Pint; browser: pilih jam hingga ringkasan dan tombol aktif di 375 px, keadaan terkunci (gelap), sapuan lebar empat halaman × 375, 768, 1440 px tanpa scroll horizontal.

## 2026-11-20 — Portal pelanggan: layar Daftar dan Masuk (FR-77, SR-28, SR-29, D-047)

- **Status:** prototipe lokal, data fiktif, tidak ada akun yang dibuat atau diperiksa (`/dev/screens/portal/masuk`, `/dev/screens/portal/daftar`). Akun pelanggan tetap `PLANNED` sampai OQ-29 dan OQ-35 selesai. Proyek Stitch yang dipilih tidak memuat layar ini.
- **Perubahan:**
  - Shell portal mendapat prop `guest`: halaman tamu tanpa tab Pilih jadwal dan Booking saya, tanpa tautan ke area staf (SR-28).
  - Masuk: pengenal "Nomor WhatsApp atau email", password, "Tampilkan password" (checkbox asli, handler `data-password-toggle` di `resources/js/app.js`), atribut `autocomplete` yang benar, dan contoh keadaan `?demo=error` (satu pesan generik untuk akun tak dikenal dan password salah, terhubung ke kolom lewat `aria-describedby`/`aria-invalid`) serta `?demo=throttle` (batas percobaan, SR-29). Nilai `demo` lain atau berbentuk array diabaikan.
  - Daftar: hanya nama, nomor WhatsApp, dan password minimal 8 karakter (D-047: tidak ada domisili, tanggal lahir, atau email); contoh keadaan `?demo=invalid` dengan pesan per kolom (`aria-invalid`, id galat). Catatan bahwa mendaftar sendiri atau dibuatkan admin, verifikasi nomor, dan perlindungan bot menunggu OQ-29 dan OQ-35.
  - Dua layar ditambah ke daftar prototipe di `/` (id dan en).
- **Sengaja tidak dibuat:** captcha atau anti-bot (OQ-35a), verifikasi nomor lewat WhatsApp atau email (OQ-35b), "lupa password" dan "ingat saya" (tidak ada keputusan), konfirmasi password, dan persetujuan syarat (tidak ada dokumen syarat). Pesan nomor yang sudah terdaftar tidak dibuat agar tidak mengarang aturan pencocokan pemain (FR-29, BR-61).
- **Diuji:** dua tes baru (masuk: galat generik, bahasa, tamu tanpa tautan staf, nilai demo buruk; daftar: data minimum, galat per kolom, id dan en) dan tes daftar prototipe diperluas; `php artisan test`, Pint; browser: galat dan batas percobaan di 375 px (terang dan gelap), keadaan tidak valid di 375 px, saklar password berfungsi, sapuan lebar empat varian × 375, 768, 1440 px tanpa scroll horizontal.
- **Belum:** halaman ini belum memakai guard pelanggan sungguhan (SR-28) dan belum punya rate limit nyata; di prototipe keduanya hanya digambarkan.

## 2026-11-20 — Portal pelanggan: layar Invoice dan riwayat pembayaran (FR-84, BR-50, BR-53, SR-17)

- **Status:** prototipe lokal, data fiktif (`/dev/screens/portal/invoice/{kode}`). Portal self-booking, tautan bertanda tangan, dan penomoran invoice tetap `PLANNED` (OQ-29, SR-17, OQ-14). Proyek Stitch yang dipilih tidak memuat layar ini.
- **Beda dengan Tiket:** tiket adalah konfirmasi booking; invoice adalah dokumen tagihan dengan judul "Invoice", rincian per kode booking (BR-50), dan riwayat pembayaran sebagai transaksi terpisah (BR-53).
- **Perubahan:**
  - Layar invoice pelanggan memakai komponen `x-booking.ticket` (judul bisa diganti lewat prop `heading`) ditambah kartu Riwayat pembayaran (tanggal, metode, jumlah) dan catatan sisa tagihan atau "Tagihan sudah lunas". Tema terang terkunci, hanya Cetak dan tautan kembali; tanpa tautan atau aksi staf (SR-28). Rekening tujuan hanya tampil bila masih ada sisa tagihan (BR-52).
  - Hanya booking berstatus Disetujui yang punya invoice; selain itu dan kode tak dikenal memberi 404.
  - Data contoh: sewa court PC8N2QWE baru dibayar setengah (agar keadaan sisa tagihan terlihat; aturan DP minimal dan pelunasan masih OQ-31, jadi catatan itu ditampilkan), coaching PD5R9TYB lunas. Tiket PC8N2QWE ikut berstatus DP.
  - Booking saya: tombol "Lihat invoice" di samping "Lihat tiket"; tiket dan invoice saling menautkan.
- **Sengaja tidak dibuat:** nomor invoice berurutan dan pajak (OQ-14; catatan yang sama tetap tampil), unggah bukti untuk pelunasan (alur pelunasan pelanggan belum ada di dokumentasi), jenis pembayaran DP atau pelunasan sebagai label (aturannya OQ-31).
- **Diuji:** tes baru `test_portal_invoice_shows_payment_history_and_outstanding_balance` (sisa tagihan, lunas, 404, tautan silang, id dan en); `php artisan test`, Pint; browser: invoice DP dan lunas di 375 px, sapuan lebar lima halaman × 375, 768, 1440 px tanpa scroll horizontal, tombol di Booking saya (gelap).
- **Belum:** cetak tidak dicoba di pratinjau cetak browser; gambar untuk WhatsApp belum diputuskan.

## 2026-11-20 — Portal pelanggan: layar Tiket (FR-84, SR-17, SR-28)

- **Status:** prototipe lokal, data fiktif (`/dev/screens/portal/tiket/{kode}`). Portal self-booking dan tautan bertanda tangan tetap `PLANNED` (OQ-29, SR-17). Proyek Stitch yang dipilih tidak memuat layar ini.
- **Latar:** halaman Booking saya hanya menulis "invoice dapat dibuka lewat tautan khusus" tanpa tautan, dan satu-satunya tiket adalah layar invoice admin yang memuat tautan balik ke detail booking staf serta tombol Bagikan ke WhatsApp.
- **Perubahan:**
  - Komponen baru `x-booking.ticket` (`resources/views/components/booking/ticket.blade.php`) berisi tiket yang sebelumnya tertanam di invoice admin; invoice admin memakainya tanpa perubahan tampilan.
  - Layar tiket pelanggan: tema terang terkunci, hanya tombol Cetak dan tautan kembali ke Booking saya; tanpa tautan ke layar admin, tanpa Bagikan ke WhatsApp dan Simpan gambar. Catatan bahwa di aplikasi nyata tiket dibuka lewat tautan bertanda tangan yang bisa kedaluwarsa atau setelah masuk, tanpa daftar booking publik.
  - Tiket hanya ada untuk booking berstatus Disetujui; menunggu, ditolak, kedaluwarsa, dibatalkan, dan kode tak dikenal memberi 404. Penanggung tagihan memakai nama contoh "Pelanggan contoh".
  - Booking saya: tombol "Lihat tiket" pada booking yang disetujui (baik yang masih bisa diubah maupun yang batasnya sudah lewat).
  - Tiket yang sudah lunas tidak lagi menampilkan blok "Transfer ke" (rekening hanya relevan bila ada sisa tagihan); invoice admin tetap menampilkannya (BR-52).
  - Baris coaching pada tiket pelanggan tidak menulis "Tanpa coach" karena coach belum diketahui (pilihan layanan self-booking masih OQ-29): kunci `bookings.invoice.line_coaching_open`.
- **Diuji:** dua tes baru (tiket hanya untuk booking disetujui dan tanpa fitur staf; tautan hanya pada booking disetujui) serta tes 404 di luar lingkungan lokal; `php artisan test`, Pint; browser: tiket di 375 px, invoice admin tidak berubah, dan sapuan lebar halaman tiket dan Booking saya di 375, 768, 1440 px (id dan en) tanpa scroll horizontal.
- **Belum:** gambar tiket untuk WhatsApp (cara pembuatan belum diputuskan); cetak A5 tidak dicoba di printer atau pratinjau cetak browser.

## 2026-11-20 — Portal pelanggan: teks selaras D-050/D-051/D-052, tampil lebih lebar di desktop (D-014)

- **Status:** prototipe lokal, data fiktif (`/dev/screens/portal*`). Portal self-booking tetap `PLANNED` sampai OQ-29 selesai. Proyek Stitch yang dipilih tidak memuat layar portal.
- **Perubahan:**
  - Teks yang masih menyebut "menunggu OQ-30" dan "menunggu OQ-37" diganti dengan keputusan yang sudah ada: batas pelanggan 23.59 pada hari H-1 (D-050), setelah itu hanya Admin/Superadmin dengan alasan tercatat (D-051), dan reschedule membuat sesi lama berstatus Reschedule serta sesi baru dalam booking yang sama (D-052). Berlaku di portal ("Ubah atau batalkan paling lambat :date pukul 23.59"), detail booking admin, dan catatan jadwal admin; id dan en. Tes yang menjaga teks lama diperbarui.
  - Shell portal tetap mobile-first, tetapi di ≥ md kolom melebar ke `max-w-3xl`: daftar Booking saya dua kolom, navigator tanggal tidak lagi bergulir, daftar jam kosong enam kolom, form ajukan booking tetap satu kolom selebar `max-w-lg`.
- **Sengaja tidak diubah:** teks yang masih benar menunggu OQ-29 (cara daftar, bukti bayar, penahanan slot), OQ-31 (DP dan refund), dan OQ-14.
- **Diuji:** `php artisan test`, Pint; browser: Booking saya, Pilih jadwal, dan Ajukan booking di 1440 px (terang), serta lima varian halaman × 375, 768, dan 1024 px (gelap, id dan en) tanpa scroll horizontal.

## 2026-11-20 — Beranda admin dan halaman Login (SR-03, D-032, D-035)

- **Status:** halaman `/login` dan `/app` sudah ada (M01). Proyek Stitch yang dipilih tidak memuat dua layar ini; susunan mengikuti pola shell admin dan merek proyek.
- **Perubahan:**
  - Login: dua kolom di layar ≥ lg (panel merek gelap dengan foto lapangan milik Golden Grove di bawah lapisan gelap, lalu formulir); satu kolom dengan kartu di HP. Judul, keterangan "Khusus staf Golden Grove Society", dan satu pesan galat generik berperan `alert` yang ditautkan ke kolom email lewat `id="email-error"` dan `aria-describedby` (sebelumnya `aria-describedby` menunjuk id yang tidak ada). Pesan tetap sama untuk email tak dikenal, password salah, dan akun nonaktif (SR-03).
  - Beranda: panel sambutan (tanggal, nama, peran) dengan foto yang sama, lalu tautan terkelompok Data dan Akses dan sistem, disaring permission (D-032); kelompok kosong tidak tampil; pengguna tanpa role melihat "Belum ada role". Di lingkungan lokal ada tautan ke daftar prototipe layar.
  - Judul halaman Beranda kini "Beranda" (h1); sapaan menjadi h2 di panel.
- **Sengaja tidak dibuat:** teks pemasaran di panel login (modul operasional belum ada), "lupa password" dan "ingat saya" (tidak ada alur atau keputusan untuk itu), ringkasan angka operasional (tidak ada datanya).
- **Diuji:** `HomeTest` (tiga tes baru: sapaan, peran, tautan per permission, keadaan tanpa role, galat login tertaut ke kolom), `LoginTest`, `php artisan test`, Pint; browser pada database SQLite sementara dengan akun uji (dihapus setelahnya): login di 1440, 1024 (terang) dan 375 px (gelap) termasuk keadaan galat; beranda di 1440 dan 1024 px terang dan 375 px gelap; tanpa scroll horizontal. Pemeriksaan menemukan judul panel sambutan berwarna gelap di tema terang dan wordmark yang menimpa papan nama pada foto; keduanya diperbaiki.

## 2026-11-20 — Status keaktifan pemain diselaraskan dengan D-049 (BR-64, FR-31)

- **Status:** kalkulator dan pengaturan sudah ada; belum tampil di UI (butuh data sesi). FR-31 tetap `PLANNED`.
- **Alasan:** D-049 (OQ-23 selesai 2026-11-20) memutuskan Active ≤ 30, Returning ≤ 90, di atasnya Dormant, pemain tanpa sesi = Baru, tanpa kategori Inactive, disimpan sebagai pengaturan. Kode masih memakai set lama (14/30/60 dengan Inactive).
- **Perubahan:**
  - `PlayerActivityStatus`: Inactive dihapus, `New` ("Baru") ditambah (nada info, ikon pengguna); terjemahan id dan en.
  - `ActivityStatusCalculator`: dua ambang saja; tanpa kunjungan selalu Baru; ambang belum diisi tetap menghasilkan `null` (belum dapat ditentukan) bagi pemain yang punya kunjungan.
  - Pengaturan: `crm.inactive_days` dihapus dari definisi dan form; `SettingsSeeder` mengisi `crm.active_days` = 30 dan `crm.returning_days` = 90 (tidak menimpa perubahan admin); petunjuk "belum diputuskan (OQ-23)" diganti ambang resmi D-049. Baris `crm.inactive_days` yang mungkin sudah ada di database tidak dibaca lagi.
  - Dokumen: DESIGN_SYSTEM (pill status pemain), PRD FR-31, PROJECT_GLOSSARY.
- **Diuji:** `PlayerDomainTest` (batas 30/31/90/91, tanpa kunjungan = Baru, ambang kosong), `StatusBadgeTest` (label id/en, nada, ikon semua status), `SettingsTest` (seed 30 dan 90, tanpa Inactive, simpan dan kosongkan); `php artisan test` 144 lulus, Pint.
- **Belum:** BR-63 tetap sebagai catatan sejarah; tampilan status di daftar pemain menunggu data sesi (M04).

## 2026-11-20 — Pengguna dan Pengaturan: filter, tabel, form terkelompok (FR-05, FR-66)

- **Status:** halaman admin `/app/admin/users` (M02) dan `/app/admin/settings` (M13) sudah ada. Proyek Stitch yang dipilih tidak memuat dua layar ini, jadi pola yang sama dengan Pemain dan Master data dipakai agar konsisten.
- **Perubahan:**
  - Pengguna: filter pencarian (nama atau email, karakter LIKE dianggap biasa), Role (tanpa `customer`), dan Status; ringkasan "Menampilkan N dari M staf"; tabel di layar ≥ lg dan kartu di HP; status ditulis teks + ikon. Nilai filter berbentuk array atau tak dikenal diabaikan.
  - Form pengguna: kelompok Akun (grid dua kolom) dan Akses; role menjadi chip checkbox `roles[]`, Akun aktif menjadi saklar, plus catatan bahwa pengguna tidak dihapus, hanya dinonaktifkan.
  - Pengaturan: tiap kelompok menjadi kartu dengan judul besar dan grid dua kolom untuk isian pendek (Jam buka dan Jam tutup berdampingan); bilah Simpan menempel (di atas bottom nav di HP).
  - Perbaikan: padding ganda pada form Pengguna dan Pengaturan dihapus (shell admin sudah memberi jarak).
- **Ditemukan, belum diubah:** pengaturan CRM masih memuat ambang Inactive dan petunjuk "Ambang resmi belum diputuskan (OQ-23)", sedangkan D-049 (2026-11-20) memutuskan Active ≤ 30, Returning ≤ 90, lalu Dormant tanpa kategori Inactive, dan menyebut seed Settings serta `ActivityStatusCalculator`. `ActivityStatusCalculator` dan `PlayerDomainTest` masih memakai Inactive, jadi penyelarasannya perlu perubahan domain dan tes, bukan hanya tampilan.
- **Diuji:** tiga tes baru (filter pengguna dengan nilai buruk, form pengguna, kartu pengaturan) yang juga menangkap satu crash (`?role[]=` memicu 500) dan sudah diperbaiki; `php artisan test`, Pint; browser pada database SQLite sementara dengan data fiktif (dihapus setelahnya): 1440 px terang dan 375 px gelap, tanpa scroll horizontal.

## 2026-11-20 — Master data: filter daftar dan form terkelompok (FR-07, FR-16)

- **Status:** halaman admin `/app/admin/master/*` (M03) sudah ada; tampilan diperbarui mengikuti referensi Stitch "Master data", hanya susunan.
- **Perubahan:**
  - Filter daftar generik untuk semua jenis master: pencarian atas judul baris, Status (Aktif/Nonaktif, hanya untuk master yang punya `is_active`), dan satu pilihan untuk tiap kolom `select` yang tampil di daftar (mis. Tipe hari dan Kategori jam pada tarif court, Klasifikasi pada jenis kelas). Nilai di luar opsi atau berbentuk array diabaikan, bukan galat. Ringkasan "Menampilkan N dari M" memakai total tanpa filter.
  - Form: isian dalam grid dua kolom di layar ≥ sm; checkbox menjadi saklar (`role="switch"`, tetap checkbox asli sehingga submit dan keyboard tidak berubah) dalam kelompok Pengaturan; master yang punya `is_active` menampilkan catatan bahwa data tidak dihapus, hanya dinonaktifkan, dan tidak mengubah transaksi lama (FR-16).
  - Item nonaktif ditandai teks "nonaktif" dengan latar redup (sudah ada) dan kini bisa disaring.
- **Sengaja tidak diambil dari referensi:** foto court dan fasilitas, "Tersedia Publik", tiket servis, statistik utilisasi, unduhan CSV audit, panel edit melayang, dan tarif dasar sebelumnya (tidak ada di dokumentasi atau butuh data baru); saklar status langsung di daftar (perubahan status tetap lewat form agar tercatat di activity log, SR-39).
- **Diuji:** dua tes baru (filter dan nilai buruk, saklar dan catatan form), `php artisan test`, Pint; browser pada database SQLite sementara dengan data seed (dihapus setelahnya): 1440 px terang, 9 jenis master × daftar, form tambah, dan daftar terfilter di 375 px gelap tanpa scroll horizontal; form ubah court nonaktif menampilkan saklar mati.

## 2026-11-20 — Pemain: filter, ringkasan, dan form terkelompok (FR-28, D-047)

- **Status:** halaman admin `/app/players` (M05) sudah ada; tampilan diperbarui mengikuti referensi Stitch "Pemain", hanya susunan.
- **Perubahan:**
  - Filter daftar: Level, Jenis member, dan Coach utama (termasuk "Tanpa coach utama") di samping pencarian; tombol Terapkan dan Atur ulang. Pilihan Level dan Jenis member diambil dari nilai yang sudah ada di data (tanpa daftar bawaan, menunggu OQ-43). Nilai tak dikenal atau berbentuk array diabaikan, bukan galat.
  - Tiga kartu ringkasan dari seluruh pemain (bukan hasil filter): Total pemain, Punya coach utama, Bergabung 30 hari terakhir. Status keaktifan (D-049) tidak ditampilkan karena belum ada data sesi.
  - Form: dua fieldset (Identitas dan kontak, Keanggotaan) dengan kolom dua di layar ≥ sm; Level dan Jenis member tetap teks bebas dengan saran `datalist` dari nilai yang sudah ada.
- **Sengaja tidak diambil dari referensi:** slider level skala FIP, tipe Gold/Silver sebagai pilihan tetap, preferensi posisi, panel samping, banner "nama mirip" di daftar, tombol sinkron WhatsApp, kartu "verifikasi data" (semuanya belum ada di dokumentasi; OQ-43, OQ-45).
- **Diuji:** dua tes baru (filter level/member/coach, nilai buruk, ringkasan, saran form), `php artisan test`, Pint; browser pada database SQLite sementara dengan data fiktif (dihapus setelahnya): 1440 px (terang), 1024 px, 375 px (gelap), tanpa scroll horizontal.

## 2026-11-20 — Layar TV: ringkasan court, "Siap dimainkan", bar progres sesi (D-029, D-044)

- **Status:** prototipe lokal, data fiktif (`/dev/screens/tv`). Modul M10 tetap `PLANNED` (OQ-25).
- **Perubahan (susunan dari referensi Stitch "Mode TV Lobby", tanpa aset):**
  - Ringkasan di header: "N court dipakai · M siap dimainkan", dihitung dari status live; tidak tampil di luar jam operasional.
  - Court tanpa sesi berjalan menampilkan "Siap dimainkan" dengan ikon centang (bukan "Tidak ada sesi"); label baris menjadi "Status court" agar tidak kontradiktif.
  - Court yang sedang dipakai menampilkan bar progres sesi (`role="progressbar"`, persen sesi yang sudah berjalan, tanpa animasi); angka diperbarui saat halaman dimuat ulang tiap 60 detik.
  - `liveCourts()` menambah `progress` pada sesi berjalan; layar "Hari ini" tidak terpengaruh.
- **Sengaja tidak diambil dari referensi:** cuaca dan pita pengumuman (OQ-40), hitung mundur menit:detik (OQ-41; yang ditampilkan hanya jam selesai dan bar), nama lengkap pemain (D-029/A-014 tetap "Budi S."), tombol "Keluar Mode TV" (layar TV tanpa interaksi, DESIGN_SYSTEM §4), tata letak potret sempit (layar TV 16:9).
- **Diuji:** `php artisan test` (137 lulus, tes TV diperluas), Pint; browser di 1920×1080, 1280×720, dan 375 px dengan waktu dibekukan (`?at=13.30`, `?at=21.30`), tema gelap terkunci, tanpa scroll.

## 2026-11-20 — Matriks role × permission, hanya baca (D-032, SR-40)

- **Status:** `IMPLEMENTED` untuk tampilan baca; perubahan permission tetap lewat form tiap role.
- **Perubahan:**
  - `GET /app/admin/roles/matrix` (`admin.roles.matrix`, hanya `role.manage`): tabel permission (dikelompokkan per modul) × semua role. Tiap sel memuat ikon dan teks tersembunyi "Punya/Tidak" (bukan warna saja); kolom permission menempel di kiri; judul kolom menautkan ke form role.
  - Tombol "Lihat matriks" di daftar role. Terjemahan `roles.matrix.*` (id, en); nama grup permission diterjemahkan, grup tak dikenal tampil apa adanya.
  - Perbaikan layout admin: judul halaman tidak lagi menyusut menjadi "Role dan per…" di HP (`basis-48`, tombol aksi turun baris). Tabel dibungkus `relative` agar teks `sr-only` di sel yang tergulir tidak melebarkan halaman di 375 px.
- **Sengaja tidak dibuat:** penanda "sensitif" pada permission (DESIGN_SYSTEM §3 dan D-032 menyebutnya, tetapi belum ada daftar permission sensitif; tidak dikarang); edit banyak role sekaligus dan bilah "belum disimpan" dari referensi Stitch lama (OQ-50; daftar permission sensitif di OQ-49) (jalur tulis baru perlu aturan Superadmin terakhir dan log yang sama dengan form role).
- **Diuji:** tes baru (akses tamu dan non-superadmin ditolak, 42 sel, 7 sel "punya", id dan en), `php artisan test`, Pint; browser pada database SQLite sementara: 1440 px (terang), 375 px (gelap), tanpa scroll horizontal pada halaman.

## 2026-11-20 — Shell admin asli terpisah dari prototipe, dicek di browser (D-054, D-042)

- **Status:** halaman admin `/app/*` (M02, M03, M05, M12, M13) sudah ada; shell-nya diperbaiki. Modul operasional tetap `PLANNED`.
- **Temuan di browser:** halaman admin memakai `layouts.app` versi prototipe, sehingga menampilkan banner "Prototipe dengan data contoh fiktif", navbar yang menuju layar `/dev`, item Pemain dan Pengaturan sebagai teks nonaktif, dan slot `subnav` (bilah Pengaturan cepat) tidak pernah tampil. Navigasi antar halaman admin praktis rusak.
- **Perubahan:**
  - Komponen baru `x-layouts.admin` (`resources/views/components/layouts/admin.blade.php`): navbar atas desktop (Beranda, Pemain, Master data, Log aktivitas, Lainnya), bottom nav HP, panel Lainnya berisi semua halaman admin, pemilih bahasa, dan tombol Keluar; item disaring permission (D-032); bilah Pengaturan cepat lewat slot `subnav`.
  - Dipisah dari `layouts.app` agar perubahan prototipe `/dev` tidak mematahkan navigasi admin.
  - Semua halaman `resources/views/admin/*` dan `app/home` memakai `x-layouts.admin`; daftar Role dipindah dari `layouts.base`. Beranda kini berupa kartu tautan sesuai permission.
  - Judul halaman boleh turun baris di HP (tidak terpotong "Role dan per…").
- **Diuji:** `php artisan test` (136 lulus), Pint. Browser pada database SQLite sementara di port terpisah dengan akun uji dan data fiktif (dihapus setelah selesai): 11 halaman admin di 375 px (gelap), 1024 px dan 1440 px (terang), tanpa scroll horizontal, tanpa banner prototipe; panel Lainnya terbuka berisi 7 halaman dan tombol Keluar.
- **Belum:** halaman admin belum diukur ulang kontras di tema gelap (memakai token yang sudah diuji); matriks permission × role dan Mode TV tidak ada di proyek Stitch yang dipilih.

## 2026-11-20 — Approval: tab Menunggu, Disetujui, Ditolak (D-054)

- **Status:** prototipe lokal, data fiktif, tidak menyimpan. Modul M04/M07 dan portal self-booking tetap `PLANNED`.
- **Perubahan:**
  - `/dev/screens/approvals?tab=approved|rejected`: tab dengan hitungan di atas antrean; tab bawaan Menunggu, nilai tab tidak dikenal (termasuk array) jatuh ke sana.
  - Tab Disetujui dan Ditolak memakai daftar + detail yang sama, tanpa tombol Setujui/Tolak dan tanpa dialog tolak; detail menampilkan waktu pengajuan, waktu keputusan, dan (Ditolak) alasan, serta catatan bahwa koreksi lewat booking dan tercatat di activity log.
  - `ApprovalFixture::decided()` dan `forTab()`: 4 pengajuan disetujui dan 2 ditolak, nama dan kode fiktif.
  - Contoh `?demo=taken` hanya berlaku di tab Menunggu; id dari tab lain tidak dipilih.
- **Sengaja tidak diambil dari referensi:** angka 42 dan 3 pada tab (data contoh hanya beberapa baris), batas verifikasi "~23 menit tersisa" (OQ-29), nama pemutus keputusan (pemisahan tugas OQ-35), kolom "Kedaluwarsa" dan "Dibatalkan" (tidak ada di tab referensi).
- **Diuji:** `php artisan test` (136 lulus, termasuk tes tab baru), Pint, cek visual di 375, 1024, dan 1440 px, tema terang dan gelap, tanpa scroll horizontal.

## 2026-11-20 — Halaman admin dan prototipe /dev disesuaikan dengan Stitch "Golden Grove Society Dashboard" (D-054)

- **Status:** halaman admin `/app/*` sudah ada (M02, M03, M05, M12); prototipe `/dev` memakai data fiktif. Modul operasional tetap `PLANNED`.
- **Perubahan:**
  - Pemain: tabel di layar ≥ lg (nama dengan inisial, WA tersamar, level, jenis member, coach utama, tanggal gabung), kartu di HP, hitungan total, tombol atur ulang; coach dimuat sekali per halaman.
  - Master data: daftar kategori vertikal di desktop; item nonaktif ditandai teks "nonaktif" dengan latar redup.
  - Log aktivitas: filter empat kolom, hitungan, dan perubahan berpasangan lama → baru tampil sebagai tabel; bentuk lain tetap JSON.
  - Daftar booking: empat kartu ringkasan (total, menunggu approval, belum lunas atau DP, dibatalkan) dari seluruh data contoh, bukan hasil filter; dua kartu menjadi tautan. Perbaikan: kolom kartu `grid-cols-1` agar nama panjang tidak melebarkan halaman di 375 px.
  - Jadwal harian: panel "Ringkasan hari" di layar ≥ xl (court-jam terpakai, persen dari kapasitas court fisik, jumlah sesi per status). Memakai `<section>`, bukan `<aside>`, karena D-054 melarang sidebar.
  - Booking baru: di layar ≥ lg isian di kolom kiri dan ringkasan + Simpan menempel di kolom kanan; di HP tetap satu kolom dengan ringkasan menempel di atas bottom nav.
- **Sengaja tidak diambil dari referensi:** refund, batas waktu verifikasi, PB1, diskon VIP/member, DP 50%, hash audit atau "tamper proof", bot WhatsApp, tab Disetujui/Ditolak di Approval (belum ada data), animasi varian "Animated & Interactive" (D-046). Semuanya tidak punya dasar di dokumentasi atau bertentangan dengan keputusan; dicatat sebagai OQ-40 s.d. OQ-48 di `OPEN_QUESTIONS.md` (v0.6); refund, batas verifikasi, dan PB1 sudah tercakup OQ-31, OQ-29, dan OQ-14.
- **Diuji:** `php artisan test` (135 lulus), Pint, cek visual layar /dev di 375, 1024, dan 1440 px, tema terang dan gelap, tanpa scroll horizontal pada halaman yang diperiksa.
- **Belum:** halaman admin `/app/*` belum diperiksa di browser (butuh login); Peran & Hak Akses (matriks) dan Mode TV tidak ada di proyek Stitch yang dipilih sehingga tidak diubah.

## 2026-11-20 — Tombol melayang (Booking baru, Ke atas), menu profil, jarak navbar (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:**
  - Tombol "+ Booking baru" dipindah dari navbar ke tombol melayang kanan bawah (`x-ui.floating-actions`; hanya desktop karena HP sudah punya Booking di bottom nav; tidak tampil di halaman Booking baru sendiri). Di atasnya tombol bulat "Ke atas" bergaya referensi Uiverse (cincin hijau, naik 3 px saat disorot, ikon membesar, label "Ke atas" muncul dari atas; turun 2 px saat ditekan; hover hanya di perangkat dengan hover); muncul setelah digulir 240 px, kembali ke puncak dengan gulir halus (instan bila gerak dikurangi). Keduanya hilang saat dialog atau panel samping terbuka (`html:has(dialog:modal)`). Tombol "Ke atas" juga ada di shell admin asli.
  - Menu profil (dropdown) dari avatar (`x-ui.profile-menu`): nama dan keterangan akun, "Profil saya" (Segera hadir), pemilih bahasa, dan Keluar (di prototipe "Segera hadir"; di shell admin asli memakai form POST `logout`). Muncul dari pojok kanan atas, tutup dengan klik di luar atau Esc, `aria-expanded`. Akun di prototipe adalah contoh fiktif ("Admin Demo").
  - Jarak lonceng, saklar tema, dan avatar 16 px. Item navbar aktif tidak lagi berborder `#9D4021` (border transparan agar ukuran sama). Avatar tampil lagi di 1024 px karena tombol plus sudah pindah.
- **Diuji:** `php artisan test`, Pint; di browser: tombol hilang saat modal dan panel samping terbuka, dropdown tutup di luar dan Esc, 375 px.

## 2026-11-20 — Navbar: pita prototipe 3 detik, scrollbar hijau tipis, border item, lonceng notifikasi, saklar tema (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:**
  - Pita "Prototipe dengan data contoh fiktif..." dipindah ke paling atas (di atas navbar) di shell admin, tampil 3 detik lalu menciut dan hilang sendiri (`data-auto-dismiss`; tanpa animasi bila gerak dikurangi).
  - Scrollbar tipis berwarna `#1F5A2A` di semua halaman dan area yang bergulir (`scrollbar-width: thin`, `scrollbar-color`, token `--gg-scrollbar`).
  - Item navbar desktop diberi jarak lebih lebar (12 px di layar ≥ 1280 px, 8 px di 1024 px) dan border `#9D4021` (token `--gg-nav-border`). Di 1024 px tulisan "Society" dan inisial akun disembunyikan agar semua item muat satu baris.
  - Tombol notifikasi (lonceng, komponen `x-ui.notification-bell`) di navbar desktop dan bilah atas HP: bulat, berayun saat disorot (hanya perangkat dengan hover), lencana jumlah. Membuka modal "Notifikasi" berisi ringkasan dari data yang sama dengan kartu "Perlu tindakan" (menunggu approval, tagihan belum lunas, reminder besok); hanya data contoh, belum ada sistem notifikasi sungguhan.
  - Saklar tema (`x-ui.theme-toggle`) memakai rupa siang/malam: siang = matahari dan awan di jalur hijau, malam = bulan sabit dan bintang emas di jalur gelap, dibuat dari box-shadow; berlaku di semua layout (admin, portal, aplikasi). Berperan tombol sakelar (`aria-pressed`, aktif = mode terang).
- **Diuji:** `php artisan test`, Pint; cek visual di 1024 px dan 375 px, dua tema, pita hilang sendiri, modal notifikasi.

## 2026-11-20 — Hari tersibuk minggu ini: batang kapsul, saklar Statistik/Rincian (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** batang menjadi kapsul lebih lebar yang mengisi tinggi kartu; **hari tersibuk hijau** (bukan kuning, karena kuning kini berarti Selesai) dengan gelembung jumlah sesi, hari lain hijau pudar. Di bawah batang tiap hari memuat singkatan hari dan jumlah sesi; hari tersibuk diberi pil hijau, hari ini ditebalkan. Tautan "Lihat sebagai tabel" diganti saklar Statistik | Rincian yang memutar kartu seperti "Sesi berjalan per jam"; sisi belakang berupa daftar tujuh hari (hari, bar proporsi, jumlah sesi). Garis rata-rata mingguan tetap. Tinggi kartu tetap sama dengan kartu sebaris (418 px di 1440 px).
- **Diuji:** `php artisan test`, Pint; putar bolak-balik dan cek visual terang dan gelap.

## 2026-11-20 — Status sesi: cincin aktivitas bertingkat (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** donat diganti empat cincin konsentris bergaya cincin aktivitas (satu cincin per status, terbesar di luar, mulai dari jam 12 searah jarum jam, ujung membulat, jalur samar di belakang). Panjang busur = porsi status terhadap total sesi; warna: Selesai kuning, Terjadwal biru, Reschedule abu-abu, Dibatalkan merah. Total sesi di lubang tengah. Cincin lebih besar (hingga 17 rem, sebelumnya 14 rem) dan tumbuh dari nol saat halaman dibuka (700 ms, sekali; dimatikan saat gerak dikurangi). Kartu legenda 2×2 tetap.
- **Diuji:** `php artisan test`, Pint; cek visual terang, gelap, 375 px.

## 2026-11-20 — Status sesi: donat tipis dan kartu status (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** donat kini cincin tipis dengan ujung segmen membulat dan celah antarsegmen; total sesi di tengah lebih besar. Warna menurut status dan **Selesai kuning** (sama dengan grafik, kalender, dan modal); Terjadwal biru, Reschedule abu-abu, Dibatalkan merah. Tabel legenda diganti empat kartu kecil 2×2: nama status, jumlah sesi, persen, dan bar proporsi tipis. Teks status tidak terpotong (persen dipindah ke baris jumlah); satuan memakai kunci baru `sessions_unit`. Tinggi kartu tetap 624 px di layar lebar.
- **Diuji:** `php artisan test`, Pint; cek visual terang, gelap, dan 375 px.

## 2026-11-20 — Kalender Jadwal court: hari lampau = Selesai kuning, Penuh jadi biru (D-054, OQ-39)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** hari sebelum hari ini yang punya sesi (status harian Sebagian terisi atau Penuh) kini ditampilkan **Selesai** berwarna kuning, sama dengan sesi selesai di grafik dan modal; keterangan aksesibilitas dan badge di modal Detail hari ikut "Selesai". Karena kuning kini berarti Selesai, hari **Penuh** (yang akan datang) diganti biru (token `info`) di kalender dan di badge modal agar tidak ada dua arti kuning. Legenda ditambah "Selesai". Aturan Penuh dan Selesai harian masih contoh prototipe (OQ-39), bukan aturan bisnis.
- **Diuji:** `php artisan test`, Pint; cek visual kalender dan modal.

## 2026-11-20 — Jadwal court: pindah bulan tanpa muat ulang halaman (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** panah bulan sebelumnya/berikutnya di kalender kini mengambil halaman bulan itu lewat fetch dan hanya mengganti isi panel kalender (`data-cal-panels`); halaman, tab court terpilih, dan posisi gulir tetap. URL diperbarui dengan `history.replaceState` (`?month=…&court=…`), fokus tetap di panah yang sama, isi baru muncul dengan animasi masuk tipis (dimatikan saat gerak dikurangi). Bila fetch gagal, atau tautan dibuka dengan Ctrl/Cmd/Shift/Alt, atau JS mati, tautan memuat halaman seperti biasa.
- **Diuji:** `php artisan test`, Pint; di browser pindah bulan maju-mundur, ganti ke Court 2 lalu pindah bulan, dan buka Detail hari dari bulan baru (tanpa muat ulang).

## 2026-11-20 — Badge "Selesai" kuning di modal Detail jam dan Detail hari (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** di kedua modal (Detail jam dari kartu "Sesi berjalan per jam" dan Detail hari dari kartu "Jadwal court") sesi berstatus Selesai memakai badge kuning (token `gold`, ikon centang, cincin tipis) dan inisial peserta berlatar kuning; status lain tidak berubah. Komponen `x-ui.status-badge` dan nada `success` untuk Selesai di bagian lain aplikasi tidak diubah.
- **Diuji:** `php artisan test`, Pint; periksa warna di modal Detail hari (tanggal lampau, 4 sesi selesai).

## 2026-11-20 — Detail sesi mengikuti warna status: selesai kuning (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** di tampilan "Detail sesi" tiap sesi di kartu jam diberi bilah warna di kiri yang sama dengan kapsul di grafik (selesai kuning, sesi lain hijau di jam ramai atau hijau pudar di jam lain), status ditulis untuk pembaca layar, dan legenda tiga warna ada di atas nomor halaman. Di modal Detail jam, inisial sesi yang selesai berlatar kuning.
- **Diuji:** `php artisan test`, Pint; cek visual kartu dan modal.

## 2026-11-20 — "Sesi berjalan per jam": sesi selesai berwarna kuning (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** warna kapsul sesi kini menurut status sesi: **selesai = kuning penuh** (token `gold` dengan cincin tipis), sesi lain = hijau di jam ramai dan hijau pudar di jam lain (sebelumnya kuning pudar, yang mirip kuning selesai). Legenda tiga warna ditambahkan di bawah grafik (Selesai, Jam ramai, Sesi lain).
- **Diuji:** `php artisan test`, Pint; cek visual terang dan gelap.

## 2026-11-20 — "Sesi berjalan per jam": saklar tampilan dan putaran kartu (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** tombol teks "Lihat detail sesi" diganti saklar geser dengan dua label ("Statistik" di kiri, "Detail sesi" di kanan; label aktif bergaris bawah, tombol bergeser ke kanan dan track berwarna primer saat detail). Perpindahan tampilan kini berupa putaran 3D isi kartu 180° (520 ms, ease-in-out): grafik di sisi depan, rincian di sisi belakang. Hanya mekanisme saklar dan putaran yang diambil dari referensi Uiverse; tampilan (garis tebal, bayangan keras, warna) memakai token proyek. Sisi yang tidak tampil di-`inert` dan `aria-hidden`; saklar berperan `switch` dengan label. Gerak dikurangi: putaran praktis instan. Skrip di `resources/js/app.js`, gaya `.gg-flip*` di `components.css`. Kunci terjemahan `chart_table` dan `chart_stats` untuk kartu ini diganti `view_stats`, `view_details`, `view_switch`; `chart_table` tetap dipakai kartu "Hari tersibuk".
- **Diuji:** `php artisan test`, Pint; putar bolak-balik di browser (1440 px dan 375 px).

## 2026-11-20 — Status sesi: donat diperbesar, tinggi baris dikunci (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** donat Status sesi memakai lebar kartu (maksimum 15 rem, sebelumnya 11 rem) dan baris legenda sedikit lebih lega, sehingga ruang kosong berkurang. Pada layar lebar (xl, tiga kartu sebaris) tinggi kartu Jadwal court, Sesi berjalan per jam, dan Status sesi dikunci 39 rem (624 px), sama di tampilan statistik dan rincian, tidak berubah mengikuti isi.
- **Diuji:** `php artisan test`, Pint; ukur tinggi dan cek luapan di kedua tampilan.

## 2026-11-20 — Tinggi kartu mengikuti isi, tanpa ruang kosong (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** tinggi minimum 32 rem pada kartu "Sesi berjalan per jam" dihapus (penyebab ruang kosong di bawah kartu jam). Tinggi baris kini mengikuti kartu Jadwal court; di tampilan rincian baris kartu jam meregang membagi tinggi sama rata dan nomor halaman menempel di dasar. Tinggi tiga kartu tetap sama di kedua tampilan (609 px di 1440 px).
- **Diuji:** `php artisan test`, Pint; ukur tinggi di kedua tampilan.

## 2026-11-20 — Kartu rincian jam menampilkan paling banyak 2 sesi (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** kartu jam di "Lihat detail sesi" kini memuat paling banyak 2 sesi (sebelumnya 3); sisanya ditulis "+n sesi lainnya" dan seluruh sesi tetap ada di modal Detail jam saat kartu ditekan. Kartu jadi lebih pendek.
- **Diuji:** `php artisan test`, Pint; cek visual.

## 2026-11-20 — Rincian jam: 2 kartu per halaman di HP, kartu membuka modal Detail jam (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:**
  - Halaman rincian kini diatur skrip menurut lebar area: 4 kartu (2 kolom) bila lebar, 2 kartu bila sempit (HP dan layar 2 kolom). Bila halaman lebih dari 5 tampil penanda "5 / 8" sebagai ganti deretan angka. Ukuran halaman berubah mengikuti lebar tanpa kehilangan posisi.
  - Tiap kartu jam bisa ditekan dan membuka modal yang sama dengan Detail hari (judul "Detail jam"): kartu ringkasan (rentang jam, lencana Sekarang/Ramai, jumlah sesi, court terpakai dari 4, jumlah peserta, okupansi jam itu), lalu daftar semua sesi di jam itu (peserta, kelas, jam, court, coach, status) dan bilah Tutup | Buka di Jadwal. Endpoint baru `GET /dev/screens/today/hour?hour=6..21` (404 untuk masukan lain; hanya lokal). Tanpa JS kartu membuka layar Jadwal.
  - Okupansi jam = menit court fisik terpakai di jam itu / (jumlah court fisik × 60); Off-Court tidak dihitung (BR-01).
- **Diuji:** `php artisan test`, Pint; cek visual di 375 px (paging 2 kartu, modal) dan desktop.

## 2026-11-20 — "Sesi berjalan per jam": rincian per jam berhalaman, kartu disederhanakan (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** tampilan "Lihat detail sesi" kini berhalaman (4 kartu jam per halaman, 4 halaman, tanpa gulir) dengan tombol angka dan panah sebelumnya/berikutnya; halaman awal memuat jam sekarang dan perpindahan halaman memakai animasi masuk tipis. Kartu disederhanakan agar jelas: rentang jam (mis. 08.00–09.00), lencana Ramai atau Sekarang, jumlah sesi, lalu paling banyak 3 sesi dengan ttulisan jelas "Court 3", nama peserta, jumlah orang ("3 orang", menggantikan "+2"), jam mulai–selesai, dan kelas; sisanya ditulis "+n sesi lainnya". Nama coach tidak ditampilkan di kartu ini (ada di Jadwal). Tinggi kartu sama pada kedua tampilan di layar ≥ 768 px sehingga tidak ada lompatan tata letak. Kunci terjemahan baru: `detail_people`, `detail_more`, `pager_*`.
- **Diuji:** `php artisan test`, Pint; pindah halaman di browser, cek 375 px dan desktop, terang dan gelap.

## 2026-11-20 — Jadwal court: garis pembatas (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** garis tipis (token `border`) memisahkan tombol court dari kalender, dan kalender dari legenda status (Tersedia, Sebagian terisi, dan seterusnya).
- **Diuji:** `php artisan test`, Pint; cek visual terang dan gelap.

## 2026-11-20 — Jadwal court: legenda "Sekarang" dihapus, tinggi kartu disamakan (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** legenda status live (Available, Booked, Tutup) di bawah kalender dihapus atas permintaan pemilik; status live tiap court tetap ada di ikon tab dan `aria-label`/tooltip. Kartu Jadwal court, Sesi berjalan per jam, dan Status sesi kini sama tinggi tanpa ruang kosong: legenda kalender menempel di dasar kartu dan donat Status sesi berada di tengah ruang yang tersisa.
- **Diuji:** `php artisan test`, Pint; ukur tinggi ketiga kartu di 1440 px.

## 2026-11-20 — "Sesi berjalan per jam": tabel diganti kartu rincian per jam (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** tampilan kedua pada kartu (dulu tabel jam dan jumlah) kini berupa kartu kecil per jam operasional 06–21. Tiap kartu memuat jam, jumlah sesi, dan rincian sesi yang berjalan di jam itu: nomor court, peserta (+tambahan), kelas, coach, dan jam mulai–selesai. Jam ramai diberi garis aksen dan lencana "Ramai", jam sekarang diberi cincin dan lencana "Sekarang", jam tanpa sesi menampilkan "Belum ada sesi". Dua kolom di kartu lebar, satu kolom di HP; area bergulir sendiri (maksimum 26 rem). Tombol kini berbunyi "Lihat detail sesi" dan "Lihat sebagai statistik". Controller mengirim `hourSessions` dan `courtNames`.
- **Diuji:** `php artisan test`, Pint; cek visual di 375 px dan desktop, terang dan gelap.

## 2026-11-20 — "Sesi berjalan per jam": ganti tampilan grafik dan tabel (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** tombol di bawah kartu menukar grafik menjadi tabel jam dan jumlah sesi di kartu yang sama, dan sebaliknya ("Lihat sebagai tabel" dan "Lihat sebagai statistik"). Tabel setinggi maksimum 22 rem dan bergulir sendiri agar kartu di sebelahnya tidak ikut memanjang. Skrip kecil di `resources/js/app.js` (`data-view-switch`); tanpa JS tampil grafik saja.
- **Diuji:** `php artisan test`, Pint; tukar bolak-balik di browser.

## 2026-11-20 — "Sesi berjalan per jam" mengisi tinggi kartu (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** area grafik kini mengisi seluruh tinggi kartu, jadi tidak ada ruang kosong ketika kartu lebih tinggi dari grafiknya (di desktop kartu ini setinggi kartu Jadwal court). Satu sesi kini berupa kapsul; tingginya tinggi area dibagi jumlah sesi tertinggi dan lebarnya mengikuti kolom jam, tanpa ukuran titik tetap. Di HP tinggi minimum tetap seperti sebelumnya.
- **Diuji:** `php artisan test`, Pint; cek visual di 375 px dan desktop, terang dan gelap.

## 2026-11-20 — Semua modal seragam, latar tertutup penuh, animasi masuk; kalender gelap (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:**
  - Semua modal (`x-ui.dialog` varian `modal` dan `drawer`) tampil di tengah layar ≥ 640 px dengan sudut membulat besar; varian `drawer` tetap bottom sheet di HP. Pengecualian: panel samping "Lainnya" memakai varian baru `side` dan tidak berubah.
  - Latar belakang modal tertutup penuh (halaman di belakang tidak terlihat). Ruang scrollbar halaman diwarnai sama dengan latar sehingga tidak ada sisa strip di sisi kanan.
  - Animasi masuk: naik 16 px dan skala 0,96 menjadi normal dalam 280 ms (ease-out kuat), keluar 150 ms. Isi Detail hari ikut muncul dengan naik tipis. Gerak dikurangi: tanpa perpindahan dan skala.
  - Kartu "Jadwal court" di tema gelap: hari "Sebagian terisi" dan tab court aktif memakai hijau lebih dalam (token `--gg-day-partial`, pasangan masuk `DesignTokenContrastTest`) agar tidak menyilaukan.
- **Diuji:** `php artisan test`, Pint; cek visual Detail hari (terang dan gelap), galeri modal dan drawer, panel "Lainnya".

## 2026-11-20 — Kartu "Court-jam terpakai" mengikuti tema terang dan gelap (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** kartu tetap emas di tema terang. Di tema gelap kartu memakai permukaan gelap bernuansa emas dengan teks krem, tab aktif, pil hari, dan tooltip emas bertinta hijau tua, serta garis dan penanda emas, agar tidak menjadi blok terang di layar gelap. Token baru `--gg-hours-*` di `tokens.css` (terang dan gelap); pasangan warnanya masuk `DesignTokenContrastTest`.
- **Diuji:** `php artisan test`, Pint; cek visual di kedua tema.

## 2026-11-20 — Modal Detail hari mengikuti referensi Stitch (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:**
  - Modal Detail hari di desktop kini di tengah layar (75% lebar, animasi skala dari tengah); di HP tetap bottom sheet.
  - Isi: kartu ringkasan (badge status, tanggal besar, pemilih court Court 1–4 yang mengganti isi tanpa menutup modal), empat statistik (Terpakai, Kosong dengan jumlah celah, Total sesi, Tingkat okupansi dengan bar), garis waktu 06–22 per 2 jam, lalu "Daftar sesi terjadwal" dengan jumlah, filter Semua | Selesai, kartu sesi (inisial, kelas, jam, coach, status), baris slot kosong dengan tombol "Tambah sesi" (ke Booking baru dengan tanggal, court, jam terisi), dan bilah bawah Tutup | Buka di Jadwal.
  - Okupansi = jam terpakai / 16 jam; slot kosong = celah antarsesi aktif ≥ 30 menit (langkah slot), hanya untuk hari ini dan ke depan.
  - Dialog: isi tidak bergulir ke samping.
- **Sengaja tidak diambil dari referensi:** kartu Kondisi Lapangan (jenis karpet, lux, kebersihan), Estimasi Omzet, label "Optimal" dan "100% tepat waktu", menu per sesi, teks "Data disinkronkan otomatis". Tidak ada aturan atau datanya di dokumentasi.
- **Diuji:** `php artisan test`, Pint, cek visual di 375 px dan desktop, terang dan gelap.

## 2026-11-20 — Jadwal court: status live di tab, modal 75% lebar, satu scrollbar (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:**
  - Status live tiap court (FR-23) kembali terlihat tanpa klik: ikon status (centang = Available, kalender = Booked, gembok = Tutup) di tab court, nama dan status di `aria-label`/tooltip, dan legenda "Sekarang" di bawah kartu.
  - Modal Detail hari berlebar 75% layar di layar ≥ 640 px (bottom sheet penuh di HP) lewat kelas `gg-dialog-day`.
  - Tata letak isi modal mengikuti lebar modal (container query): satu kolom di HP, dua kolom (ringkasan | daftar sesi) bila lebar, daftar sesi dua kolom bila lebih lebar lagi; kartu sesi menjadi satu baris (jam | peserta dan kelas | status) bila cukup lebar. Sesi batal atau reschedule dipudarkan dan jumlah sesi ditulis di judul daftar.
  - Tiga scrollbar jadi satu: halaman di belakang dikunci saat modal terbuka (`html:has(dialog:modal)`), dialog tidak lagi meluap (`overflow: hidden`), dan hanya isi dialog yang bergulir (`overscroll-contain`). Berlaku untuk semua dialog.
- **Diuji:** `php artisan test`, Pint; cek visual.
- **Belum:** `scrollbar-gutter: stable` dipasang di halaman yang punya dialog agar tidak bergeser saat scroll dikunci.

## 2026-11-20 — Jadwal court: modal detail hari (D-054, OQ-39)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** baris status live court di bawah kalender dihapus. Klik sebuah hari membuka modal (panel samping di desktop, bottom sheet di HP) berisi tanggal, court, status harian, jam terpakai dan kosong, jumlah sesi, garis waktu 06–22, dan daftar sesi hari itu (jam, peserta, kelas, coach, status). Untuk hari ini modal juga memuat status live court (Available/Booked/Tutup, sesi berjalan atau berikutnya, FR-23). Perawatan dan Libur menampilkan catatan prototipe (OQ-39) tanpa daftar sesi. Isi modal diambil lewat endpoint potongan HTML `GET /dev/screens/today/day?date=&court=` (404 untuk tanggal atau court tidak valid; hanya APP_ENV=local). Tanpa JS atau dengan Ctrl/Cmd-klik, tautan hari tetap membuka layar Jadwal.
- **Diuji:** `php artisan test`, Pint; test baru endpoint (sesi per court, hari ini, hari tutup, input salah, di luar lokal); cek visual.
- **Belum:** status live per court kini hanya terlihat di modal hari ini dan di kartu "Court sekarang" (jumlah terpakai); bila ingin tetap terlihat per court di kartu, perlu keputusan tampilan.

## 2026-11-20 — Jadwal court: lima status harian di kalender (D-054, OQ-39)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`. Aturan Perawatan dan Libur belum diputuskan (OQ-39 baru).
- **Perubahan:** warna kalender tidak lagi menurut tingkat jam, tetapi lima status harian per court: Tersedia (abu-abu, border hijau), Sebagian terisi (hijau; masih bisa dibooking), Penuh (emas), Perawatan (kuning, border dan ikon peringatan agar beda dari Penuh), Libur (merah). Hari ini ditandai titik kecil di bawah angka. Enum baru `CourtDayStatus`; `ScheduleFixture::dayStatus()` membuat contoh fiktif (Libur seluruh venue, Perawatan per court, ambang Penuh 12 jam, sekitar 1 dari 6 hari court tanpa booking agar Tersedia terlihat) dengan catatan prototipe di kartu. Jam tepat tetap di tooltip dan label aksesibilitas.
- **Diuji:** `php artisan test`, Pint; test unit baru urutan prioritas status; cek visual.
- **Belum:** OQ-39 menunggu keputusan pemilik (siapa menutup, alasan, nasib sesi yang ada, penutupan sebagian hari, definisi Penuh).

## 2026-11-20 — Jadwal court: kalender dirapatkan ke gaya referensi (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** kartu "Jadwal court" dirapikan agar sejajar referensi: tab satu baris lebih rendah (40 px), kepala bulan ringkas (panah tanpa bingkai di tepi, nama bulan di tengah), lingkaran hari 32 px di dalam area ketuk 36 px, tiga tingkat warna (kosong abu-abu, 1–10 jam, lebih dari 10 jam), legenda berbentuk chip, dan status live court pindah ke satu baris di bawah kalender. Subjudul kartu dihapus.
- **Diuji:** `php artisan test` (129 lulus), Pint, cek visual 375 terang/gelap.
- **Belum:** area ketuk hari 36 px (lebar kolom × 36 px) sedikit di bawah 44 px yang disarankan, dan tab 40 px; dipilih demi kerapian seperti referensi.

## 2026-11-20 — Jadwal court: tab ikon + nomor dan kalender bulanan (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** tab court di kartu "Jadwal court" tampil sebagai ikon lapangan + nomor lewat komponen baru `x-schedule.court-tab-label` (dipakai juga di kartu Court-jam). Titik per jam diganti kalender bulanan per court (Senin–Minggu): tiap hari berupa lingkaran bernomor dengan empat tingkat warna menurut jam terpakai (kosong, 1–5, 6–10, lebih dari 10 jam; ambang hanya untuk tampilan), hari ini diberi outline, dan tiap hari menautkan ke layar Jadwal pada tanggal dan court itu. Pindah bulan lewat `?month=YYYY-MM` (dibatasi 12 bulan dari bulan ini; nilai salah kembali ke bulan ini), court yang terbuka lewat `?court=`. Status live court tetap di atas kalender.
- **Diuji:** `php artisan test` (129 lulus), Pint, cek visual 375 terang/gelap dan desktop; test baru untuk parameter bulan dan court serta input salah.
- **Belum:** pindah bulan memuat ulang halaman karena prototipe tanpa session.

## 2026-11-20 — Court-jam: sorotan mengikuti hover, bawaan di hari tertinggi (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** pita, lingkaran penanda, dan pil hari di grafik tren tidak lagi tetap di hari ini. Bawaannya di hari dengan jam tertinggi (per tab; yang pertama bila sama), dan berpindah ke hari yang di-hover, difokus keyboard, atau diketuk; kembali ke hari tertinggi saat pointer keluar. Penanda hari ini di grafik dihapus karena mirip sisa sorotan; hari ini tetap terbaca dari angka besar dan teks "hari ini" untuk pembaca layar. Aturan CSS `.gg-trend` di `resources/css/components.css` (selector `:has`, tanpa JS tambahan, tanpa transisi).
- **Diuji:** `php artisan test` (128 lulus), Pint; di browser sorotan pindah saat hover dan kembali saat pointer keluar.
- **Belum:** angka besar "35 jam" tetap nilai hari ini, tidak ikut hover.

## 2026-11-20 — Court-jam: tab berikon lapangan dan tooltip per titik (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** tab court di kartu "Court-jam terpakai" tampil sebagai ikon lapangan + nomor (nama lengkap tetap di `aria-label` dan `title`). Tiap hari di grafik bisa di-hover, difokus keyboard, atau diketuk untuk memunculkan penanda di titiknya dan tooltip (hari, tanggal, jam). Grafik dan label kini satu daftar kolom, sel grafik berasio sama dengan SVG sehingga penanda tepat di titik. Tooltip tanpa animasi karena dipindai cepat.
- **Diuji:** `php artisan test` (128 lulus), Pint, hover dicoba di desktop, fokus di tampilan HP.
- **Belum:** tab "Jadwal court" masih memakai nama lengkap; samakan bila diinginkan.

## 2026-11-20 — Court-jam: pilih court dan angka di bawah tiap hari (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** kartu "Court-jam terpakai" punya tab Semua dan Court 1–4 (pola WAI-ARIA Tabs yang sama dengan "Jadwal court"; angka besar, perbandingan dengan hari yang sama minggu lalu, garis, dan nilai tiap hari ikut berganti). Nilai court-jam tampil di bawah singkatan tiap hari. Tabel alternatif dihapus karena nilainya sudah terlihat; pembaca layar membaca daftar "hari: nilai". Garis diskalakan per seri.
- **Diuji:** `php artisan test` (128 lulus), Pint, cek visual 1440 dan 375 tema terang/gelap.
- **Belum:** hari depan di grafik adalah jadwal yang sudah ada.

## 2026-11-20 — Kartu "Court-jam terpakai" jadi kartu emas bertren 7 hari (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** kartu memakai latar `gold` dengan teks `on-gold` (pasangan yang sudah diuji kontras), angka besar, satu garis halus putus-putus untuk tren court-jam 7 hari (hari ini di tengah, tiga hari lalu sampai tiga hari lagi), penanda lingkaran dan pita di hari ini, label hari ini berlatar `brand-deep`, tabel alternatif, dan tautan "Buka jadwal". Sumbu X berganti dari court ke hari karena garis hanya valid untuk data berurutan waktu; rincian per court ada di kartu "Jadwal court".
- **Diuji:** `php artisan test` (128 lulus), Pint, cek visual 1440 terang/gelap dan 375.
- **Belum:** hari depan di grafik adalah jadwal yang sudah ada, bukan jam yang sudah terpakai.

## 2026-11-20 — Kartu utama "Hari ini": lebih pendek dan memakai foto lapangan (D-054)

- **Status:** prototipe lokal, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** kartu "Court sekarang" dipendekkan (tinggi minimal 14rem, kartu baris pertama dirapatkan) agar proporsinya mendekati referensi. Ilustrasi raket diganti foto lapangan `public/images/hero-court.jpg` (JPEG 360×640, 38 KB, gambar pratinjau dari akun Instagram venue, diunduh atas izin pemilik, dipotong ke bagian lapangan lewat CSS, `alt` kosong karena dekoratif).
- **Diuji:** `php artisan test`, Pint, cek visual 1440 terang dan 375.
- **Belum:** resolusi foto rendah (360 px lebar), ganti dengan foto asli beresolusi tinggi sebelum rilis; pastikan hak pakai foto dan izin orang di dalamnya.

## 2026-11-20 — Navbar atas desktop dan dasbor "Hari ini" mengikuti referensi (D-054)

- **Status:** prototipe lokal `/dev/*`, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:**
  - Shell admin: sidebar desktop diganti navbar atas (merek, pil Hari ini/Jadwal/Daftar booking/Approval, panel "Lainnya", tombol tema, + Booking baru, inisial akun). Judul halaman besar di desktop, skip link ke `#main`. Bottom nav HP tidak berubah.
  - "Hari ini" disusun ulang ke grid 4 kolom × 2 baris seperti referensi: kartu utama hijau tua dengan ilustrasi raket dan bola buatan sendiri; hari tersibuk minggu ini (+% dibanding minggu lalu, garis rata-rata); court-jam terpakai per court; daftar "Perlu tindakan"; jadwal court dengan tab per court (titik per jam); sesi per jam sebagai matriks titik; donat status sesi dengan tabel persen.
  - Token baru `--gg-brand-deep` / `--gg-on-brand-deep` (`#103816` / `#FFFFFF`, sama di dua tema) plus uji kontras.
  - `resources/js/app.js`: tab aksesibel `[data-tabs]` (klik, panah, Home/End).
  - Persentase utilisasi tetap tidak ditampilkan (rumus belum ada di BUSINESS_RULES).
- **Diuji:** `php artisan test` (128 lulus), Pint lulus, cek visual 375, 1024, 1440, tema terang dan gelap.
- **Belum:** uji di HP fisik; rumus utilisasi perlu OQ.

## 2026-11-20 — Prototipe "Hari ini": tata letak dasbor baru (D-005, D-036, D-041)

- **Status:** prototipe lokal `/dev/screens/today`, data fiktif. Modul tetap `PLANNED`.
- **Perubahan:** struktur dasbor mengambil pola umum dasbor operasional dari referensi Dribbble (hanya susunan informasi, tanpa aset, foto, atau palet referensi). Warna, tipografi, ikon, dan komponen tetap token D-036.
  - Kartu utama "Court sekarang" (latar `primary`, dekorasi garis lapangan padel buatan sendiri) dengan jumlah court terpakai dan baris per court (status, sesi berjalan/berikutnya).
  - Kolom "Perlu tindakan": approval, 3 tagihan belum lunas, 3 reminder besok.
  - "Ringkasan sesi": jumlah sesi, batang komposisi status dengan legenda, court-jam terpakai (court fisik saja), court kosong.
  - Grafik baru "Hari tersibuk minggu ini" (Senin–Minggu, hari tersibuk disorot warna aksen, tabel alternatif).
  - Grafik sesi per jam: semua jam dengan jumlah tertinggi disorot dan ditulis sebagai "Jam ramai".
  - Grid: 1 kolom di HP (urutan prioritas), 2 kolom di `md`, 3 kolom + kolom tindakan di `xl`.
  - Persentase utilisasi **tidak** ditampilkan karena rumusnya belum ada di BUSINESS_RULES.
- **Diuji:** `php artisan test` (127 lulus), Pint lulus, cek visual 375 terang dan 1440 terang/gelap.
- **Belum:** rumus utilisasi court perlu OQ baru bila ingin ditampilkan.

## 2026-11-20 — Jawaban OQ-30, OQ-37, OQ-38 (D-050 s.d. D-053)

- **Status:** hanya dokumen. Batas H-1 23.59 hanya untuk pelanggan, override Admin/Superadmin dengan alasan; reschedule = sesi lama `Reschedule` + sesi baru di booking sama; kanal booking jadi master data.
- **Belum:** apakah kanal wajib diisi (OQ-38 sisa); master data kanal belum dibuat.

## 2026-11-20 — Jawaban OQ-20 dan OQ-23 (D-047, D-048, D-049)

- **Status:** hanya dokumen; belum ada perubahan kode.
- **Perubahan:** data pribadi pemain minimum (D-047), retensi 3 tahun (D-048), ambang keaktifan set sheet 30/90 hari (D-049). Memperbarui `DECISION_LOG`, `OPEN_QUESTIONS`, `BUSINESS_RULES` (BR-63, BR-64).
- **Belum:** seed ambang di `SettingsSeeder` (30 dan 90 hari), kolom gender/tanggal lahir di `players`, proses anonimisasi.

## 2026-11-20 — M05 Players: data pemain, cegah duplikat, kalkulator status keaktifan (FR-28, FR-29, FR-31 sebagian, BR-60, BR-61)

- **Status:** FR-28 dan FR-29 `IMPLEMENTED` untuk data dasar. FR-31 hanya kalkulatornya; belum dipakai karena belum ada data kunjungan. M05 belum lengkap.
- **Perubahan:**
  - Migrasi `players` (ID unik permanen, `legacy_code`, nama, panggilan, WA unik, level, jenis member, coach utama, tanggal gabung, catatan, soft delete) dan `player_aliases`; model `Player`, `PlayerAlias`.
  - `PlayerController`, route `/app/players` (permission baru `player.manage`, Superadmin otomatis), view `admin/players`, `lang/{id,en}/players.php`. Daftar 25 per halaman dengan pencarian nama, panggilan, atau nomor WA (karakter LIKE di input dianggap biasa); nomor ditampilkan tersamar `62••••7890` di daftar (SR-13).
  - `PlayerName` menormalkan nama (trim, spasi tunggal, Title Case; BR-61); nomor WA lewat `PhoneNumber` (BR-60) dan harus unik. Nama yang sama dengan pemain lain (atau alias) menolak simpan dengan daftar pemain yang mirip sampai admin mencentang konfirmasi (FR-29); berlaku juga saat mengganti nama.
  - `ActivityStatusCalculator`: Active/Returning/Inactive/Dormant dari hari sejak kunjungan terakhir dengan ambang dari Settings (BR-63). Ambang belum lengkap atau belum ada kunjungan: null.
  - Log `player.created`/`player.updated` dengan selisih; nomor WA dan catatan hanya ditandai berubah (SR-20).
- **Sengaja belum:** kolom gender dan tanggal lahir (OQ-20, data pribadi minimum); kolom analitik (dihitung, tidak disimpan); nama anonim BR-62 (dibutuhkan saat booking); UI alias; hapus/nonaktifkan pemain.
- **Diuji:** `PlayerTest` (akses, normalisasi, log tanpa data pribadi, pencarian, WA valid dan unik, konfirmasi duplikat nama dan alias, ganti nama, validasi, pilihan coach) dan `PlayerDomainTest` (nama, mask, kalkulator status). 127/127 lulus, Pint lulus. Migrasi dan seed dijalankan di DB lokal. Tampilan belum dilihat di browser.
- **Belum:** kemiripan nama hanya persis sama (huruf besar/kecil dan spasi tidak dibedakan), belum fuzzy; riwayat aktivitas (FR-30), dashboard komunitas (FR-32), merge duplikat (FR-33), pendaftaran otomatis dari input booking (BR-66).

## 2026-11-20 — Master paket coaching (FR-14 sebagian, BR-36, BR-72)

- **Status:** Master paket coaching `IMPLEMENTED` (nama, kuota, diskon, masa berlaku, aktif). Kredit paket per pemain (BR-72) dan pemakaian diskon ke harga sesi belum ada. Aturan paket (OQ-19) masih terbuka.
- **Perubahan:** migrasi `packages` (tipe `coaching` saja, kuota kosong = custom, `discount_rate` decimal(5,4) sebagai pecahan, masa berlaku kosong = belum diatur, soft delete), model `Package`. CRUD generik M03 bertambah tipe field `percent`: input dalam persen (maksimal 2 desimal, 0-100), disimpan sebagai pecahan 4 desimal (`App\Support\Ui\Percent` untuk tampil). Perubahan tercatat dengan nilai lama dan baru; simpan tanpa perubahan tidak membuat log.
- **Seed:** Tanpa Paket 0%, Paket 5x 5%, Paket 10x 10%, Paket 15x 15%, Grove Team 30% dari sheet blok 11. Kuota 5/10/15 diambil dari nama paket; Tanpa Paket dan Grove Team tanpa kuota (asumsi, perlu konfirmasi). Masa berlaku kosong sampai OQ-19 dijawab.
- **Diuji:** `PackageTest` (seed dan idempotensi, tampilan persen, konversi persen ke pecahan, validasi 0-100 dan 2 desimal, kuota dan masa berlaku boleh kosong, tipe academy ditolak, log hanya bila berubah, helper `Percent`). 113/113 lulus, Pint lulus. Migrasi dan seed dijalankan di DB lokal. Tampilan belum dilihat di browser.
- **Belum:** paket academy dan `monthly_price` (menunggu OQ-18), masa berlaku/siapa boleh memakai/cakupan diskon (OQ-19), kredit dan pemakaian paket per pemain (M06), opsi diskon court (OQ-05), fee ball boy, master komisi.

## 2026-11-20 — Master tarif coach (FR-13, FR-16, BR-34)

- **Status:** FR-13 `IMPLEMENTED` sebagai master data. Penerapan ke harga sesi (mesin harga) belum ada.
- **Perubahan:** migrasi `coach_rates` (coach, jumlah peserta 1-4, harga per peserta per jam, berlaku mulai; FK ke `coaches`, unik per coach + peserta + tanggal), model `CoachRate`. CRUD generik M03 bertambah tipe field `relation` (pilihan dari tabel lain, divalidasi `exists`). Versi baru ditambah sebagai baris baru; riwayat tidak diubah; perubahan tercatat dengan nilai lama dan baru. Daftar master tanpa kolom `is_active` tidak lagi tampil "nonaktif".
- **Seed:** tidak ada. Tarif terikat ke coach, dan coach tidak di-seed (data pribadi); diisi lewat UI setelah coach dibuat.
- **Diuji:** `CoachRateTest` (halaman dan pilihan coach, buat dan log, validasi, unik gabungan coach+peserta+tanggal, ubah dan log). 106/106 lulus, Pint lulus. Migrasi dijalankan di DB lokal. Tampilan belum dilihat di browser.
- **Belum:** pemilihan tarif berlaku dan fallback ke harga kelas bila tarif tidak ada (BR-34) menunggu mesin harga; paket, opsi diskon, fee ball boy, master komisi.

## 2026-11-20 — Master tarif court dan peak hour (FR-11, FR-12, FR-16, BR-30, BR-31)

- **Status:** FR-11 dan FR-12 `IMPLEMENTED` sebagai master data. Penerapan tarif ke harga sesi (mesin harga) belum ada.
- **Perubahan:** migrasi `court_rates` (tipe hari, kategori jam, harga per jam, berlaku mulai, aktif; unik per kombinasi + tanggal) dan `peak_hours` (hari 1-7, mulai/selesai boleh kosong = tanpa peak); model `CourtRate`, `PeakHour`. Memakai CRUD generik M03: ditambah tipe field `date` dan `time`, unik gabungan (`unique_with`), judul baris (`title`), urutan menurun, dan cek lintas-field (`check`) untuk peak hour (isi keduanya atau kosongkan keduanya, mulai < selesai). Versi tarif baru ditambah sebagai baris baru; riwayat tidak diubah. Perubahan tercatat dengan nilai lama dan baru.
- **Seed:** 16 baris tarif dan 7 baris peak hour (17:00-22:00 semua hari) dari snapshot sheet `Referensi & Data Master` blok 6 dan 7. Versi 2026-09-01 (Rp80.000) dan 2026-10-01 (Rp100.000) tampak seperti uji coba tetapi disalin apa adanya; admin dapat menonaktifkan.
- **Diuji:** `CourtRateTest` (seed dan idempotensi, tampilan id/en, versi baru tanpa mengubah riwayat, validasi, unik gabungan, ubah baris sendiri dan log, aturan peak hour, hari unik). 101/101 lulus, Pint lulus. Migrasi dan seed dijalankan di DB lokal. Tampilan belum dilihat di browser.
- **Belum:** pemilihan tarif berlaku (tarif terbaru dengan tanggal berlaku <= tanggal sesi) dan flag `is_active` belum dipakai karena belum ada mesin harga; BR-32 (non-sewa selalu Off Peak sejak 2026-11-05) dan OQ-06 belum diimplementasikan; tarif coach, paket, opsi diskon, fee ball boy, master komisi.

## 2026-11-20 — Tampilan log aktivitas (FR-65, SR-19)

- **Status:** FR-65 `IMPLEMENTED`. Log hanya baca; tidak ada ubah/hapus lewat UI.
- **Perubahan:** `ActivityLogController`, route `/app/admin/activity` (permission `activity-log.view`), view `admin/activity/index`, `lang/{id,en}/activity.php`, relasi `ActivityLog::user()`. Daftar terbaru dulu, 25 per halaman; filter aksi, pengguna, rentang tanggal (sampai tanggal tidak boleh sebelum dari tanggal); rincian perubahan dalam `<details>`, di-escape. Waktu mengikuti zona aplikasi (Asia/Jakarta). `RolePermissionSeeder` memberi `activity-log.view` ke role Owner hanya saat role itu pertama dibuat (tidak menimpa perubahan Superadmin).
- **Diuji:** `ActivityLogViewTest` (akses Owner/Superadmin diizinkan, Admin ditolak, filter aksi/pengguna/tanggal, validasi tanggal, escape `<script>`, paginasi, seed Owner sekali). 94/94 lulus, Pint lulus. Tampilan belum dilihat di browser.
- **Belum:** DB lokal yang sudah punya role Owner tidak otomatis mendapat izin (beri lewat halaman role); ekspor log; filter jenis subjek; retensi/pengarsipan log; log untuk modul yang belum ada.

## 2026-11-20 — Settings M13 (FR-66, FR-08 sebagian, BR-02, BR-37 sebagian, BR-52, BR-63; SR-39)

- **Status:** FR-66 `IMPLEMENTED` sebagian (tanpa logo dan template reminder). Jam operasional (FR-08) tersimpan sebagai pengaturan; daftar jam booking belum.
- **Perubahan:** migrasi `settings` (key unik, value json, updated_by); `App\Domain\Settings\Settings` (definisi kunci, `get`, `all`, `put`; kunci tak dikenal ditolak, nilai kosong menghapus baris); `SettingsController` dan view `/app/admin/settings` (permission baru `settings.manage`, Superadmin otomatis); `SettingsSeeder`. Kunci: nama usaha, jam buka/tutup, rekening tujuan transfer, fee ball boy per jam, ambang CRM (active/returning/inactive). Perubahan tercatat dengan nilai lama dan baru; nilai rekening hanya ditandai berubah (SR-20). Jam tutup harus setelah jam buka.
- **Seed:** hanya nilai yang diketahui: nama usaha (D-035) dan jam 06:00-22:00 (BR-02). Rekening, fee ball boy, dan ambang CRM sengaja kosong (milik pemilik; OQ-23 belum final). Modul pemakai harus menolak/menandai nilai kosong, bukan menebak.
- **Diuji:** `SettingsTest` (seed dan idempotensi, akses, simpan dan hapus, validasi, log tanpa nilai rekening, tanpa log bila tidak berubah). 89/89 lulus, Pint lulus. Migrasi dan seed dijalankan di DB lokal. Tampilan belum dilihat di browser.
- **Belum:** logo (butuh penyimpanan file), template reminder (menunggu M11), daftar jam booking (FR-08), pemakaian pengaturan oleh modul lain (belum ada modulnya), cache pengaturan.

## 2026-11-20 — Master data M03 bagian pertama: court, jenis kelas, coach, staf, metode bayar (FR-07, FR-09, FR-10, FR-14 sebagian, FR-16, BR-01, BR-11, BR-60)

- **Status:** FR-07, FR-09, FR-10 `IMPLEMENTED`; FR-14 hanya metode bayar. M03 belum lengkap.
- **Perubahan:**
  - Migrasi `courts` (+ kolom `color` untuk warna tampilan, FR-07), `class_types`, `coaches`, `staff`, `payment_methods`; model di `app/Domain/MasterData/Models`.
  - CRUD generik `MasterDataController` + definisi di `MasterResources` (satu controller, dua view), route `/app/admin/master/{resource}`, permission baru `master.manage` (Superadmin otomatis). Master dinonaktifkan lewat `is_active`, tidak dihapus (FR-16). Setiap buat/ubah tercatat dengan nilai lama dan baru; nomor WA coach hanya ditandai (SR-20).
  - `App\Support\PhoneNumber` menormalkan nomor WA ke 62xxx (BR-60), dipakai master coach.
  - `MasterDataSeeder` (dipanggil `DatabaseSeeder`): 4 court + Off-Court, 10 jenis kelas dengan harga snapshot BR-11, 4 metode bayar. Aman dijalankan ulang. Coach dan staf tidak di-seed (data pribadi).
- **Asumsi perlu konfirmasi:** klasifikasi seed mengikuti aturan teks lama BR-12 (OQ-18 belum final); durasi standar 60 menit dan skema harga tetap "tidak" tidak ada di snapshot; kolom `courts.color` ditambahkan di luar rancangan DATABASE §3.2.
- **Diuji:** `MasterDataTest` (seed dan idempotensi, akses, semua daftar/form tampil, validasi court dan jenis kelas, log perubahan harga, nonaktif bukan hapus, WA dinormalisasi dan tidak masuk log, staf, metode bayar, `PhoneNumber`). 83/83 lulus, Pint lulus. Migrasi dan seed dijalankan di DB lokal. Tampilan belum dilihat di browser.
- **Belum:** tarif court, peak hour, tarif coach, paket, opsi diskon, fee ball boy, master komisi (bertanggal berlaku; menunggu OQ-05, OQ-06, OQ-19, A-013), jam operasional (FR-08), perubahan master belum dibekukan ke transaksi karena belum ada transaksi, form pengguna masih memakai validasi nomor sendiri (belum `PhoneNumber`).

## 2026-11-20 — CRUD pengguna staf (FR-05, FR-96, SR-40, BR-60)

- **Status:** FR-96 dan SR-40 `IMPLEMENTED` untuk pengguna staf. M02 belum lengkap (reset password, pelanggan).
- **Perubahan:** `app/Http/Controllers/Admin/UserController.php`, route `/app/admin/users` (permission `user.manage`), view `admin/users/{index,form}`, `lang/{id,en}/users.php`, middleware `EnsureUserIsActive` (akun yang dinonaktifkan keluar pada request berikutnya). Buat/ubah nama, email, nomor WA (62xxx, BR-60), password (kosong = tetap), role, status aktif. Pengguna tidak dihapus, hanya dinonaktifkan. Role Superadmin hanya bisa diberikan dan Superadmin hanya bisa diubah oleh pemegang `role.manage` (cegah eskalasi). Superadmin aktif terakhir tidak bisa dinonaktifkan atau dicabut rolenya (dicek dalam transaksi dengan kunci baris). Akun pelanggan tidak muncul (404). Log `user.created`/`user.updated` memuat selisih; password hanya ditandai `password_changed`, nomor WA hanya ditandai berubah (SR-20).
- **Diuji:** `UserCrudTest` (akses, buat dan hash, validasi, ubah dan log, password tidak masuk log, Superadmin terakhir, batas `role.manage`, pelanggan 404, sesi nonaktif). 73/73 lulus, Pint lulus.
- **Belum:** reset password oleh admin atau mandiri, tampilan di browser belum diperiksa, uji konkurensi nyata untuk Superadmin terakhir (hanya kunci baris, tanpa tes paralel), shell admin.

## 2026-11-20 — CRUD role dan permission (FR-96, SR-40)

- **Status:** Bagian FR-96 `IMPLEMENTED` (role dan matriks permission). CRUD pengguna belum ada, jadi FR-96 penuh dan SR-40 (Superadmin terakhir) belum lengkap.
- **Perubahan:** `app/Http/Controllers/Admin/RoleController.php`, route `/app/admin/roles` (permission `role.manage`), view `admin/roles/{index,form}`, `lang/{id,en}/roles.php`, tautan dari `/app` untuk pemegang izin. Buat role (kode `[a-z][a-z0-9_]*` unik, tidak bisa diubah), ubah nama dan permission, hapus. Superadmin selalu memegang semua permission (tidak bisa dikurangi atau dihapus); role bawaan dan role yang masih dipakai pengguna tidak bisa dihapus. Semua perubahan tercatat di `activity_logs` (dibuat, diubah dengan selisih permission, dihapus), dalam transaksi.
- **Diuji:** `RoleCrudTest` (akses guest/non-superadmin ditolak, daftar id/en, buat, validasi, ubah dan log selisih, Superadmin terkunci, aturan hapus, kode tidak bisa diubah). 63/63 lulus, Pint lulus. Tampilan belum dilihat di browser.
- **Belum:** CRUD pengguna dan penetapan role, perlindungan Superadmin terakhir, aksi hapus memakai `confirm()` bawaan browser (ganti ke dialog komponen), shell admin untuk halaman ini.

## 2026-11-20 — Fase 5 (awal): login staf, RBAC dan activity log (M01, M02, M12; FR-05, SR-03, SR-12, SR-19)

- **Status:** Sebagian dari M01/M02/M12; modul belum `IMPLEMENTED` penuh. SR-03 dan SR-12 `IMPLEMENTED` untuk login staf.
- **Perubahan:**
  - Migrasi: kolom `users` (`phone`, `is_active`, `user_type`, `last_login_at`), tabel `roles`, `permissions`, `role_permissions`, `user_roles`, `activity_logs`.
  - `Role`, `Permission`, `ActivityLog::record()`, `User::hasPermission()`; `Gate::before` memeriksa nama permission (D-032). Akun nonaktif tidak punya izin.
  - `RolePermissionSeeder`: 7 role (Superadmin, Admin 1-3, Owner, Finance, Pelanggan) dan permission `user.manage`, `role.manage`, `activity-log.view`. Superadmin memegang semua; role lain kosong sampai modulnya ada. Aman dijalankan ulang (tidak menimpa perubahan Superadmin). `DatabaseSeeder` tidak lagi membuat akun uji berpassword bawaan (SR-02).
  - `php artisan gg:create-superadmin {email}`: password lewat prompt, minimal 8 karakter.
  - `/login`, `POST /login` (5 percobaan per email+IP, pesan generik untuk password salah, akun nonaktif, dan non-staf; session diregenerasi; login berhasil/gagal/logout tercatat), `POST /logout`, `/app` (beranda sementara, wajib login). Teks di `lang/{id,en}/auth.php`.
- **Keputusan teknis (perlu konfirmasi pemilik):** RBAC dibuat sendiri, bukan paket pihak ketiga, supaya tanpa dependency baru (DATABASE §3.1 menyebut pustaka belum dipilih).
- **Diuji:** `php artisan test` 55/55 lulus (1113 assertion), Pint lulus. Test baru: login/logout, regenerasi session, galat generik (4 kasus), password tidak masuk log, throttle, validasi, redirect, seeder idempoten, Gate berbasis permission, perintah superadmin. Migrasi dan seeder dijalankan di DB lokal; halaman `/login` dilihat di browser (tema gelap, 800x600).
- **Belum:** CRUD pengguna dan role (FR-96) dengan perlindungan Superadmin terakhir (SR-40), fitur "Ingat saya", reset password, matriks permission Admin/Owner/Finance (menunggu modul), `players` dan `users.player_id`, master data M03, settings M13, tampilan activity log; CSRF tidak bisa dites di mode test Laravel (middleware dimatikan di sana).

## 2026-11-20 — Halaman daftar prototipe di `/` (lokal saja)

- **Status:** Halaman internal, hanya `APP_ENV=local`. Di luar lokal `/` tetap halaman bawaan Laravel sampai halaman publik (D-040) dibangun.
- **Perubahan:** `routes/web.php` (`/` bernama `home`), `resources/views/dev/index.blade.php`, `lang/{id,en}/prototypes.php`. Kartu per layar dikelompokkan: Area admin, Portal pelanggan, Layar publik, Fondasi. Pemilih bahasa dan tema; `?lang=` dan `?theme=` ikut ke setiap tautan.
- **Diuji:** `PrototypeIndexTest` (halaman bawaan di luar lokal; semua tautan prototipe, versi en, tema gelap dan query ikut ke tautan). Test 38/38 lulus, Pint lulus. Screenshot 360 terang (id) dan 1440 gelap (en).

## 2026-11-20 — Menjalankan aplikasi lokal dengan `composer dev`

- **Status:** `IMPLEMENTED` untuk lingkungan lokal saja.
- **Perubahan:** `AppServiceProvider` memanggil `DevCommand::prohibit(! $this->app->isLocal())`, jadi `composer dev` / `php artisan dev` menolak berjalan di luar `APP_ENV=local`. Konfigurasi Run `laravel` di `.claude/launch.json` diganti dari `php artisan serve` menjadi `composer dev`. Panduan di [ENVIRONMENT_AND_DEPLOYMENT](infrastructure/ENVIRONMENT_AND_DEPLOYMENT.md) §2.
- **Diuji:** `composer dev` menyalakan server (127.0.0.1:8000), queue, dan Vite (localhost:5173); `/` dan `/dev/screens/today` 200, CSS/JS dari Vite termuat (kompilasi pertama butuh beberapa detik). Test baru `DevCommandTest` (perintah ditolak di luar lokal).
- **Catatan:** bila proses dihentikan paksa (bukan Ctrl+C), `public/hot` tertinggal dan halaman mencari Vite yang sudah mati; hapus file itu.

## 2026-11-20 — Perbaikan hasil review prototipe Tahap B–C

- **Status:** Perbaikan pada prototipe lokal `/dev/*`. Tidak ada modul yang berubah status (tetap `PLANNED`).
- **Perubahan:**
  - Parameter query berbentuk array (mis. `?payment[]=x`) tidak lagi menghasilkan galat 500 di daftar booking.
  - Booking yang dibatalkan/reschedule tidak lagi berstatus "Lunas" (BR-28): status bayarnya kosong dan badge tidak ditampilkan.
  - Fixture jadwal tetap urut court lalu jam setelah sesi kembaran multi-court ditambahkan.
  - Definisi "Belum lunas" disamakan: KPI beranda dan filter baru `?payment=outstanding` di daftar booking sama-sama berisi booking aktif berstatus DP atau Belum Bayar.
  - Fokus keyboard terlihat pada tombol "Ganti file" setelah bukti bayar dipilih.
  - Helper bersama: `App\Support\Ui\CourtColor::safe()` (validasi warna court di semua atribut style), `App\Support\Demo\PrototypeQuery::keep()`, `ScheduleFixture::physicalCourts()` dan `paymentMethods()`, `SessionStatus::isActive()`.
  - Komponen `x-ui.prototype-note`: rujukan BR/FR/OQ di portal pelanggan dipisah dari teks untuk pelanggan.
  - Aksesibilitas: jumlah approval di navigasi dibaca lewat teks `sr-only` (bukan `aria-label` pada `span`); `aria-disabled` dihapus dari label "Segera hadir"; slot kosong grid harian disembunyikan dari pembaca layar.
  - Lain-lain: jumlah approval di navigasi dari fixture; item Booking baru tersorot di drawer HP; tombol tema tidak menimpa preferensi saat tema dikunci; pencarian "0" tidak hilang; label "Waktu pengajuan" punya kunci sendiri; teks "(BR-28)" dipindah ke komentar; nominal galeri lewat `Money::format`; KPI "sesi tersisa" dan daftar "berikutnya" memakai pembanding yang sama.
- **Diuji:** `php artisan test` 35/35 lulus (1016 assertion), termasuk test baru: 404 detail/invoice di luar lokal, query array di lima layar, booking batal tanpa status bayar, kecocokan "Belum lunas", urutan fixture, `CourtColorTest`. Pint lulus. Screenshot 360 (ajukan booking, booking saya) dan 1440 (filter Belum lunas).
- **Database lokal:** DB MySQL `goldengrove` (utf8mb4_unicode_ci) dibuat dan `php artisan migrate` dijalankan: tabel bawaan Laravel (users, cache, jobs) beserta tabel session/reset password/batch. Halaman `/` kini 200.
- **Belum:** fokus "Ganti file" belum dicoba dengan keyboard sungguhan.

## 2026-11-20 — Prototipe layar: portal pelanggan dan layar TV (Tahap C, kelompok 4; FR-60, FR-78–FR-80, FR-83, BR-100, BR-106)

- **Status:** Prototipe UI dengan data fixture palsu, hanya `APP_ENV=local`, tidak mengirim atau menyimpan apa pun. Portal self-booking dan M10 tetap `PLANNED` (gate OQ-25, OQ-29, OQ-30, OQ-31, OQ-37; A-014 belum dikonfirmasi).
- **Perubahan:**
  - Layar TV `/dev/screens/tv`: 16:9, tema gelap terkunci, rem diskalakan dari viewport (`html:has(.gg-tv)`), jam berdetak tiap detik, kartu Court 1–4 (status teks + ikon), "Jadwal berikutnya" 5 baris per halaman berotasi tiap 15 detik tanpa animasi, muat ulang 60 detik (`meta refresh` di prototipe; versi nyata `wire:poll.visible`, D-044). Nama pemain format "Budi S." (A-014) lewat `App\Domain\Display\TvName`; tanpa nomor WA dan status bayar (SR-06a). `?at=HH.MM` hanya untuk screenshot prototipe.
  - Portal pelanggan: shell `layouts/portal` (terpisah dari shell admin, SR-28), `/dev/screens/portal` (booking saya: panduan per status, ubah/batal hanya sampai H-1 dengan catatan OQ-30/OQ-31/OQ-37, alasan tolak), `/dev/screens/portal/slots` (navigator 7 hari, pilih court, jam mulai kosong saja tanpa nama pemain lain, SR-38), `/dev/screens/portal/book` (ringkasan slot, jam selesai sampai sesi berikutnya, layanan contoh dengan catatan OQ-29, harga "dihitung server", rekening dari Pengaturan, unggah bukti bayar dengan pratinjau lokal dan tolak tipe selain gambar/PDF, tombol ajukan sticky yang aktif hanya bila bukti dipilih, BR-96).
  - `PortalFixture` (data fiktif); live court di `ScreenPrototypeController` dipakai bersama beranda dan TV.
- **Diuji:** `php artisan test` 32/32 lulus (830 assertion): 404 di luar lokal untuk 4 route baru, TV tanpa nama lengkap/status bayar/wa.me, jam beku hanya untuk `at` valid, di luar jam operasional (en), status booking saya, slot tanpa nama pemain dan jumlah jam sesuai fixture, tanggal/court tidak valid jatuh ke default, slot tidak tersedia, unit `TvName`. Pint lulus. Screenshot: TV 1920×1080 dan 1130×548 DPR 1,7 (en); portal 360 gelap/terang, 390 gelap/en, 430 terang/en, 768, 1130×548 DPR 1,7, 1440 gelap. Browser: unggah file .exe ditolak dengan pesan, gambar menampilkan pratinjau dan nama file sebagai teks, tombol ajukan aktif lalu toast prototipe; dialog batal (fokus awal "Kembali"); rotasi halaman TV dan jam berjalan (Chrome headless).
- **Diperbaiki saat verifikasi:** daftar TV meluap dari panel dan judulnya terbungkus; kartu TV terpotong di 1130×548 (batas bawah skala diturunkan); merek terpotong di 360 px (tagline disembunyikan < 400 px); blok JS unggah dan TV sempat tersisip di dalam `setTheme()` sehingga tidak berjalan.
- **Belum:** login/daftar pelanggan (FR-77, OQ-29), batas ukuran bukti dan validasi server (SR-31), penahanan slot (FR-82), pemberitahuan hasil approval (FR-84), tautan TV bertoken (SR-06a), invoice pelanggan bertanda tangan (FR-76); format jam bahasa Inggris masih "14.30".

## 2026-11-19 — Prototipe layar: antrean approval dan beranda "Hari ini" (Tahap C, kelompok 3; FR-23, FR-63, FR-81, BR-95–BR-98)

- **Status:** Prototipe UI dengan data fixture palsu, hanya `APP_ENV=local`. Portal self-booking dan M09 tetap `PLANNED` (gate OQ-25, OQ-29, OQ-35).
- **Perubahan:**
  - `/dev/screens/approvals`: antrean urut dari yang paling lama menunggu; kartu dengan waktu pengajuan, penanda "slot sudah terisi" dan "bukti sama dipakai booking lain" (SR-34); detail dengan pratinjau bukti bayar contoh (`public/images/demo/bukti-contoh.svg`, fiktif, tanpa nama bank), data pengajuan, Setujui (diblokir bila slot bentrok) dipisah dari Tolak (dialog, alasan wajib, fokus awal "Kembali"); contoh "sudah diproses admin lain" (SR-35); catatan OQ-29 dan OQ-35. HP: daftar ATAU detail; desktop: dua panel.
  - `/dev/screens/today`: KPI (sesi hari ini, court kosong sekarang, sesi tersisa, menunggu approval, belum lunas, reminder besok), kartu live court untuk Court 1–4 (tanpa animasi), grafik sesi berjalan per jam dengan tabel alternatif, sesi berikutnya, tagihan belum lunas, reminder untuk besok (tombol WA manual).
  - `ApprovalFixture` (data fiktif); menu Hari ini dan Approval di shell admin aktif.
  - Skill dataviz dipakai untuk grafik (satu hue, batang tipis membulat 4 px, tanpa legenda untuk satu seri, tooltip per batang, tabel alternatif).
- **Diuji:** `php artisan test` 27/27 lulus (760 assertion): 404 di luar lokal, KPI dan 4 kartu live court, 16 baris tabel grafik, versi en, approval 5 item, Setujui nonaktif saat bentrok, penanda bukti duplikat, contoh sudah diproses (en), id tidak valid jatuh ke item pertama. Browser: screenshot 360 (beranda + antrean), 390 detail gelap/en, 1130×548 DPR 1,7, 1440 terang/gelap; dialog Tolak (fokus awal, alasan wajib); konsol bersih.
- **Diperbaiki saat verifikasi:** kartu antrean melebar keluar layar di HP (item grid tanpa `min-w-0`); label grafik SVG mengecil sampai tidak terbaca di HP, sehingga grafik diganti HTML/CSS; label KPI terpotong (sekarang maksimal 2 baris); label Kompetisi tertimpa badge di sidebar.
- **Belum:** data nyata, permission approval (OQ-35), aturan penahanan slot (OQ-29), pemberitahuan ke pelanggan (FR-84); gambar bukti contoh sama untuk semua item (nominalnya tidak selalu sama dengan pengajuan).

## 2026-11-19 — Prototipe layar: daftar/detail booking dan tiket/invoice (Tahap C, kelompok 2; BR-50–BR-54)

- **Status:** Prototipe UI dengan data fixture palsu, hanya `APP_ENV=local`. M07 Billing tetap `PLANNED` (gate OQ-14, OQ-31).
- **Perubahan:**
  - `/dev/screens/bookings`: pencarian kode/nama, filter status bayar (chip), jumlah hasil, keadaan kosong + hapus filter; kartu di layar < 1280 px, tabel ≥ 1280 px (kolom jenis kelas ≥ 1536 px).
  - `/dev/screens/bookings/{code}`: sesi per court (multi-court, BR-20), sesi tidak ditagih (BR-28), tagihan total/dibayar/sisa, riwayat pembayaran, dialog catat pembayaran (`inputmode=numeric`, catatan OQ-31), aksi lihat tiket/reminder/ubah jadwal (OQ-37), aksi batal terpisah dengan konfirmasi + alasan (fokus awal di "Jangan batalkan", catatan OQ-30/OQ-31).
  - `/dev/screens/bookings/{code}/invoice`: tiket bergaya karcis milik sendiri (kop logo dari `brand/`, Booking ID kapital, rincian BR-50, total/dibayar/sisa, garis sobek), selalu tema terang; cetak A5 satu halaman (`@media print`); tombol simpan gambar nonaktif (cara pembuatan gambar belum diputuskan, butuh dependency); rekening tujuan hanya placeholder dari Pengaturan (BR-52), tanpa nomor; catatan OQ-14 dan "angka contoh".
  - `BookingFixture` (nominal ANGKA CONTOH, bukan tarif dan bukan mesin harga), satu booking multi-court per hari di `ScheduleFixture`, helper `Money` (format Rupiah per locale).
  - Ikon brand `brand/icon-64.png` dan `icon-192.png` disalin ke `public/images/brand/`; favicon memakai PNG brand.
  - Menu "Daftar booking" di shell admin; label "Coming soon" boleh turun baris agar tidak terpotong.
- **Diuji:** `php artisan test` 25/25 lulus (731 assertion): prototipe 404 di luar lokal, filter status bayar dan pencarian, keadaan kosong (en), detail multi-court, invoice tanpa nomor rekening dan terkunci tema terang, kode tidak dikenal/tidak valid 404. Browser: screenshot 360, 390 gelap/en, 1024 gelap/en, 1130×548 DPR 1,7, 1440; print-to-PDF satu halaman A5; dialog batal dan bayar.
- **Diperbaiki saat verifikasi:** kolom Total terdorong keluar tabel, label Kompetisi terpotong, Yellowtail dipakai di luar tagline (melanggar D-036) diganti font UI.
- **Belum:** data nyata (M04/M07), nomor invoice/pajak (OQ-14), aturan DP/refund (OQ-31), tautan invoice bertanda tangan (FR-76), gambar tiket untuk WhatsApp; format jam di bahasa Inggris masih "14.30" (data fixture).

## 2026-11-19 — Prototipe layar: grid jadwal dan form booking (Tahap C, kelompok 1; D-042, D-046, OQ-38)

- **Status:** Prototipe UI dengan data fixture palsu, hanya `APP_ENV=local`. Bukan fitur: M03/M04/M07 tetap `PLANNED` (gate OQ-05, OQ-06, OQ-30, OQ-31, OQ-14 belum selesai).
- **Perubahan:**
  - `/dev/screens/schedule`: grid harian court × jam 06.00–22.00 (jam sekarang disorot + garis waktu), tab court di HP, tampilan mingguan hari × court, keterangan warna/jenis sesi, panel samping detail sesi dengan ubah status (chip radio), ball boy, tombol reminder. Catatan OQ-30 dan OQ-37 tampil di panel.
  - `/dev/screens/booking/create`: form booking mobile satu kolom; tanggal/jam/court (chip multi-court) dapat terisi dari slot grid; kelas, coach, peserta 1–4 (datalist sementara), pemain baru (nama + WA, `inputmode=tel`), ball boy, status/metode bayar; diskon court, paket, voucher ditandai OQ-05/OQ-19/OQ-34; contoh bentrok + override dengan alasan; bar ringkasan dan Simpan menempel di atas bottom nav. Harga ditandai "dihitung server" (SR-11), tidak ada angka karangan.
  - Shell admin `x-layouts.app`: sidebar berkelompok ≥ lg, bottom nav < lg (D-042) dengan sheet "Lainnya".
  - Komponen baru `x-ui.chip`, `x-ui.textarea`; `x-schedule.session-block` mendapat mode `compact`.
  - Middleware `EnsureLocalEnvironment` untuk seluruh `/dev/*`; fixture `App\Support\Demo\ScheduleFixture` (deterministik per tanggal, tanpa data nyata).
  - Baseline mobile (skill mobile-native): `theme-color` mengikuti tema, `interactive-widget=resizes-content`, `overscroll-behavior: none`, teks kontrol tidak terseleksi saat ditekan lama.
  - Perbaikan: `@php(...)` inline diganti blok `@php … @endphp` di semua view (bentuk campuran merusak kompilasi Blade).
  - OQ-38 baru (daftar kanal booking).
- **Diuji:** `php artisan test` 23/23 lulus (535 assertion): prototipe 404 di luar lokal, grid harian/mingguan id/en, parameter tidak valid jatuh ke default dan tidak menyisipkan tag, prefill form hanya nilai valid, demo bentrok, fixture deterministik tanpa tumpang tindih per court. Browser: screenshot 360 (harian + form + bentrok), 390 mingguan gelap/en, 430 form gelap/en, 768 en, 1130×548 DPR 1,7 mingguan gelap, 1440 harian terang dan form gelap. Interaksi: ringkasan form, saklar pemain baru, panel sesi, chip status via keyboard (panah + fokus terlihat).
- **Belum:** versi Livewire terhubung database; pencarian pemain server-side; validasi server dan `lang/id/validation.php`; animasi tidak teramati langsung (jam animasi panel browser berhenti); uji di HP fisik.

## 2026-11-19 — Pustaka komponen dan galeri (Tahap B, bagian 3; D-031, D-038, D-041, D-046)

- **Status:** Pustaka komponen dasar `IMPLEMENTED`. Semua modul fitur tetap `PLANNED`.
- **Perubahan:**
  - 41 ikon Lucide v1.76.0 + `LICENSE` (ISC) di `resources/svg/lucide/` (diunduh dengan izin pemilik dari unpkg; total 20,6 KB; diperiksa tanpa script, handler, atau href).
  - Komponen Blade `x-ui.*` dan `x-schedule.*`, layout dasar, `resources/css/components.css`, `resources/js/app.js` (tema, dialog, toast; tanpa dependency).
  - Enum status (`SessionStatus`, `ApprovalStatus`, `PaymentStatus`, `PlayerActivityStatus`, `CourtLiveStatus`) dengan interface `HasBadge`. Status Reschedule memakai tone netral (pilihan desain, belum ada di DESIGN_SYSTEM §2.2).
  - Bilingual: `lang/{id,en}/ui.php`, `status.php`, `gallery.php`; middleware `SetLocale`; `config('app.supported_locales')`.
  - Galeri `/dev/components` (D-041): 404 di luar `APP_ENV=local`, tanpa session/cookie; `?lang=` dan `?theme=` untuk pemeriksaan.
  - `.claude/launch.json` untuk server preview lokal.
  - Dokumen: DESIGN_SYSTEM §3, FRONTEND_ARCHITECTURE §3b.
- **Diuji:** `php artisan test` 16/16 lulus (343 assertion): galeri 404 di luar lokal, id/en, tema terkunci, parameter tak dikenal diabaikan, tanpa cookie, paritas kunci terjemahan, label/tone/ikon semua status, path traversal ikon ditolak, warna court tak valid ditolak, XSS di-escape. `npm run build` dan Pint lulus. Browser: tanpa overflow horizontal di 360/375/390 px; screenshot 360, 390, 768, 1440, dan 1130×548 DPR 1,7, terang/gelap, id/en; modal (fokus terjebak, Esc menutup, fokus kembali), panel samping/bottom sheet (posisi akhir), toast, ganti tema.
- **Belum:** `lang/id/validation.php` dan file bahasa bawaan Laravel; animasi dialog belum teramati langsung (jam animasi panel browser berhenti; hanya posisi akhir yang diverifikasi); halaman `/` masih welcome bawaan dan error 500 sampai MySQL dikonfigurasi.

## 2026-11-19 — Token desain sebagai variabel CSS (Tahap B, bagian 2; D-036, D-046)

- **Status:** Kode fondasi. Komponen UI belum ada.
- **Perubahan:** `resources/css/tokens.css` baru (warna terang/gelap, font, radius, bayangan, gerak, z-index, target sentuh, `prefers-reduced-motion`); `resources/css/app.css` memetakan token ke utilitas Tailwind (`@theme inline`), varian `dark:` mengikuti `data-theme`, gaya dasar (font, fokus terlihat, input ≥ 16 px, utilitas `tabular`). DESIGN_SYSTEM §2 diperbarui (§2.6 gerak, §2.7 lapisan).
- **Diuji:** `tests/Unit/DesignTokenContrastTest.php` (23 pasangan × 2 tema, plus uji rumus); diuji juga dengan merusak satu token, dan test gagal sesuai harapan. `php artisan test` 5/5 lulus, `npm run build` sukses, Pint lulus.
- **Belum:** skrip pemilih tema di layout, komponen, galeri komponen; tampilan belum diverifikasi di browser.

## 2026-11-19 — Scaffold Laravel 13 + Livewire 4 (Tahap B, bagian 1; D-003, D-024, D-037, D-039)

- **Status:** Kode fondasi. Belum ada modul fitur (semua tetap `PLANNED`).
- **Perubahan:**
  - Skeleton `laravel/laravel` v13.11.0 (framework v13.43.0, PHP ^8.3) disalin ke root repo; `AGENTS.md`, `CLAUDE.md`, dan `README.md` bawaan skeleton tidak disalin. `.gitignore` skeleton digabung dengan `.gitignore` proyek.
  - Paket: `livewire/livewire` v4.4.8 (D-024); npm bawaan skeleton (Tailwind 4, Vite 8, `laravel-vite-plugin`); font self-host `@fontsource-variable/inter`, `@fontsource-variable/rubik`, `@fontsource/yellowtail` (D-039).
  - Font Bunny (Instrument Sans) bawaan skeleton dihapus dari `vite.config.js` dan `welcome.blade.php`; `resources/css/app.css` memuat Inter, Rubik, Yellowtail.
  - `.env.example`: nama "Golden Grove Society", `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`, `APP_FAKER_LOCALE=id_ID`, `DB_CONNECTION=mysql`, `DB_DATABASE=goldengrove`, kredensial kosong. `config/app.php` membaca `APP_TIMEZONE` (default `Asia/Jakarta`) dan locale default `id`.
  - `.env` lokal dibuat dari `.env.example` dan `APP_KEY` dibuat lewat `key:generate`; isinya tidak dibaca. Migrasi belum dijalankan.
- **Diuji:** `php artisan test` (2 test bawaan lulus), `npm run build` sukses, `vendor/bin/pint --test` lulus, `npm audit` dan audit Composer: 0 kerentanan.
- **Belum:** database MySQL lokal `goldengrove` dan kredensial `.env` diisi pemilik, lalu `php artisan migrate`; file terjemahan `lang/id` dan `lang/en`; token CSS, pustaka komponen, galeri komponen.

## 2026-11-19 — Skill UI proyek dan keputusan UI/UX Tahap A (D-037–D-046, OQ-37)

- **Status:** Dokumentasi dan konfigurasi proyek. Belum ada kode aplikasi.
- **Perubahan:**
  - 12 skill UI disalin ke `.claude/skills/` (berkas nyata, sha256 sama dengan sumber); `.gitignore` baru berisi `.claude/skills/`.
  - D-037 s.d. D-046 di DECISION_LOG: Tailwind (A-012 dikonfirmasi), ikon Lucide, font self-host, halaman publik ringkas tanpa harga, galeri komponen hanya lokal, bottom nav admin HP, PHPUnit, interval refresh, skill UI wajib, arsitektur frontend Tahap A.
  - OQ-37 baru (mekanisme reschedule); OQ-27 diperbarui.
  - `CLAUDE.md` §10 baru: aturan skill UI (D-045). Dokumen diperbarui: FRONTEND_ARCHITECTURE, AI_PROJECT_CONTEXT, TESTING_STRATEGY.
- **Diuji:** Perbandingan jumlah berkas, ukuran, dan sha256 skill; `search.py` ui-ux-pro-max berjalan.
- **Belum:** Scaffold Laravel (Tahap B) menunggu persetujuan instalasi dependency.

## 2026-11-18 — Satu venue, brand "Golden Grove Society", palet dan tipografi (D-034, D-035, D-036)

- **Status:** Dokumentasi. Belum ada kode. Sumber: jawaban pemilik proyek.
- **Perubahan:** D-034 (sistem hanya untuk Golden Grove, bukan marketplace) dan D-035 (nama brand "Golden Grove Society") di DECISION_LOG; logo dan ikon disimpan di `brand/`; DESIGN_SYSTEM §1a mencatat aset dan warna logo.
- **Palet dan tipografi (D-036):** DESIGN_SYSTEM §2.1-2.4 diganti dengan token terang/gelap dari logo, warna semantik, warna court yang lolos kontras AA, dan font Rubik, Inter, Yellowtail.
- **Belum:** nama area admin, domain, dan panduan brand resmi (nilai warna resmi, font asli logo, SVG).

## 2026-11-16 — Keputusan pemilik proyek diterapkan, v0.3 (D-019–D-033), `git init`

- **Status:** Dokumentasi. Belum ada kode. Sumber: jawaban langsung pemilik proyek atas Open Questions, 16-11-2026.
- **Perubahan:**
  - Registry: D-019 s.d. D-033 dan A-012 s.d. A-015 di DECISION_LOG; 15 OQ selesai (01, 02, 04, 07, 08, 11, 12, 13, 15, 16, 17, 21, 26, 28, 32), 4 sebagian (03, 22, 25, 27), 16 terbuka; OQ-33 s.d. OQ-35 baru; BR-25, 40, 63, 64, 80, 81, 91, 100, 101 diperbarui dan BR-103 s.d. BR-108 baru.
  - Lingkup: coach tanpa akun, diingatkan lewat WhatsApp (FR-06 dibatalkan, FR-95 baru); promo dan voucher masuk lingkup (**modul M17**, FR-85 s.d. FR-90); aturan komisi dapat diubah admin dengan tutup periode dan slip (FR-91 s.d. FR-94); RBAC dinamis dengan CRUD role/permission oleh Superadmin (FR-96); Blade + Livewire; VPS; UI bilingual id/en (default id); TV menampilkan nama dan inisial; turnamen "Coming soon"; H-1 dihitung dari tanggal jadwal; cakupan migrasi November disetujui.
  - Keamanan: SR-39 (perubahan tarif/komisi/promo butuh permission dan audit, tanpa evaluasi rumus bebas), SR-40 (hanya Superadmin mengubah permission); SEC-01/02/04 dilaporkan sudah diamankan (perlu verifikasi); SEC-08 diterima bersyarat.
  - Dokumen diperbarui ke v0.3: PRD, MVP_SCOPE, SYSTEM_OVERVIEW, BACKEND_ARCHITECTURE, FRONTEND_ARCHITECTURE, DATABASE (roles/permissions, M17, commission_periods/slips, `coaches.whatsapp`), DESIGN_SYSTEM, SECURITY_REQUIREMENTS, THREAT_MODEL, TESTING_STRATEGY, CODE_STANDARDS, INTEGRATIONS, ENVIRONMENT_AND_DEPLOYMENT, DEPLOYMENT_RUNBOOK, ROADMAP, PROJECT_STATUS, AI_PROJECT_CONTEXT, PROJECT_OVERVIEW, PROJECT_GLOSSARY, README, DOCUMENTATION_INDEX. Kolom "Pemilik" diisi Rifan Heriyadi (Owner, D-030).
  - Repo: `git init` di folder proyek (branch `main`, belum ada commit; D-028).
- **Diuji:** Tidak ada kode untuk dites. Pemeriksaan dokumen: link relatif, rentang ID OQ, kalimat usang, pola rahasia.
- **Belum:**
  - OQ P0 tersisa: OQ-29; OQ-25 (hanya Academy); sisa OQ-03 (OQ-30, OQ-31).
  - Asumsi A-012 s.d. A-015 belum dikonfirmasi pemilik.
  - Pengamanan sistem lama belum diverifikasi ulang oleh AI.
  - PDF rekap tim `Goldengrove_Rekap_Tim.pdf` masih mencerminkan v0.1 (belum diperbarui).
  - `CLAUDE.md` belum diperbarui (masih menyatakan folder belum menjadi repo git).

## 2026-11-16 — Jawaban tim atas OQ P0 diterapkan ke dokumentasi, v0.2 (D-013–D-018)

- **Status:** Dokumentasi. Belum ada kode. Sumber: jawaban Chania (perwakilan tim Golden Grove) via WhatsApp 16-11-2026, diteruskan pemilik proyek.
- **Perubahan:**
  - Registry: D-013 s.d. D-018 dan A-007 s.d. A-011 di DECISION_LOG; OQ-02, 04, 26 selesai, OQ-01 dan 03 sebagian, OQ-12/13 dijawab "belum tahu", OQ-16 PIC ditetapkan, OQ-25 menunggu penjelasan; OQ-28 s.d. OQ-32 baru (sebelumnya OQ-24 s.d. OQ-27 ditambahkan 14-11 sesudah penulisan awal); BR-29 diperbarui dan BR-95 s.d. BR-102 baru.
  - Lingkup: role Superadmin, Admin 1–3, Owner, Finance; **self-booking pelanggan masuk lingkup** (bukti bayar + approve admin, tanpa payment gateway); ubah/batal paling lambat H-1; migrasi hanya November 2026; zona waktu Asia/Jakarta.
  - Dokumen diperbarui ke v0.2: PRD (FR-77 s.d. FR-84 baru), MVP_SCOPE, SYSTEM_OVERVIEW, BACKEND_ARCHITECTURE (§5a state approval dan unggah file), FRONTEND_ARCHITECTURE (§3a halaman pelanggan), DATABASE (`payment_proofs`, kolom approval, `users.player_id`), SECURITY_REQUIREMENTS (SR-28 s.d. SR-38), THREAT_MODEL, TESTING_STRATEGY, INTEGRATIONS, ENVIRONMENT_AND_DEPLOYMENT, DEPLOYMENT_RUNBOOK, ROADMAP (Fase 6a), PROJECT_STATUS, AI_PROJECT_CONTEXT, PROJECT_OVERVIEW, PROJECT_GLOSSARY.
- **Diuji:** Tidak ada kode untuk dites. Pemeriksaan dokumen: link relatif, rentang ID OQ, label status, pola rahasia.
- **Belum:**
  - OQ P0 tersisa: OQ-12, 13, 16 (belum ada konfirmasi selesai), 17, 25, 28, 29.
  - Tafsiran "H-1" dan "bulan November" belum dikonfirmasi (OQ-30, OQ-32).
  - PDF rekap tim `Goldengrove_Rekap_Tim.pdf` masih mencerminkan v0.1.

## 2026-11-14 — Audit sistem lama dan dokumentasi v0.1 (D-001–D-012)

- **Status:** Dokumentasi. Belum ada kode. Diminta oleh pemilik proyek.
- **Perubahan:**
  - Audit sistem lama selesai: source Google Apps Script, struktur Google Sheets "Coaching Management System" (dari ekspor xlsx 13-11-2026), web app lama (diamati tanpa mengubah data), benchmark AYO Indonesia, standar dokumentasi Tuffero.
  - Dibuat `CLAUDE.md` di root repo.
  - Dibuat 25 dokumen di `docs/`: inti (AI_PROJECT_CONTEXT, DOCUMENTATION_INDEX, README, PROJECT_OVERVIEW, PROJECT_GLOSSARY), produk (PRD, MVP_SCOPE, BUSINESS_RULES), arsitektur (SYSTEM_OVERVIEW, BACKEND_ARCHITECTURE, FRONTEND_ARCHITECTURE), DATABASE, DESIGN_SYSTEM, manajemen (DECISION_LOG, OPEN_QUESTIONS, PROJECT_STATUS, ROADMAP, CHANGELOG), keamanan (SECURITY_REQUIREMENTS, THREAT_MODEL), kualitas (TESTING_STRATEGY, CODE_STANDARDS), INTEGRATIONS, infrastruktur (DEPLOYMENT_RUNBOOK, ENVIRONMENT_AND_DEPLOYMENT).
  - Dicatat keputusan D-001 s.d. D-012, asumsi A-001 s.d. A-006, pertanyaan terbuka OQ-01 s.d. OQ-27, aturan bisnis BR-01 s.d. BR-92, temuan keamanan SEC-01 s.d. SEC-08.
- **Diuji:** Tidak ada kode untuk dites.
- **Belum:**
  - OQ P0 belum dijawab; PRD, MVP_SCOPE, dan arsitektur masih rancangan.
  - Folder proyek belum menjadi repo git sendiri (OQ-17); dokumen belum di-commit.
  - Tindakan darurat keamanan sistem lama belum dilakukan (OQ-16).
