# Changelog — Goldengrove

> **Status dokumen:** Draft v0.13 · **Terakhir diperbarui:** 2026-12-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Riwayat perubahan kode dan dokumen, terbaru di atas. Format entri: `## YYYY-MM-DD — judul (D-/OQ- terkait)`, lalu Status, Perubahan, Diuji, Belum. Bila file menjadi terlalu panjang, entri lama dipindah ke arsip per tahun.

## 2026-12-16 — Deploy server development lewat cPanel Git Version Control (D-053; OQ-33)

- **Status:** konfigurasi siap; **belum dicoba di server cPanel**.
- **Perubahan:** `.cpanel.yml` baru: menyalin kode branch `dev` dari clone cPanel ke `~/goldengrove-dev` (tanpa `.env`, `vendor/`, `storage/`), lalu `composer install --no-dev`, `php artisan migrate --force`, `php artisan optimize`. Deploy berhenti bila `.env` server belum ada. Panduan di DEPLOYMENT_RUNBOOK §6.
- **Dokumen:** DECISION_LOG (D-053), OPEN_QUESTIONS (OQ-33), ENVIRONMENT_AND_DEPLOYMENT, DEPLOYMENT_RUNBOOK.
- **Perbaikan (deploy pertama):** server tidak punya `rsync`, jadi penyalinan diganti `git archive HEAD | tar`; Composer dipanggil dengan path `$HOME/bin/composer`. Deploy pertama berhenti dengan benar karena `.env` server belum ada. Server: PHP CLI 8.5, Composer 2.10, SSH port 45022.
- **Belum:** queue worker permanen tidak tersedia di shared hosting.

## 2026-12-16 — Perbaikan fixture prototipe: booking multi-court selalu ada (BR-20)

- **Status:** alat bantu lokal (`APP_ENV=local`), data fiktif; tidak memengaruhi aplikasi.
- **Temuan:** `ScreenPrototypeTest::test_booking_detail_and_invoice_render_without_account_numbers` gagal pada pekan tertentu, karena data contoh diacak per tanggal dan kadang tidak ada sewa Court 1 yang slotnya kosong di Court 2.
- **Perubahan:** `ScheduleFixture::withMultiCourtBooking` mengubah sesi Court 1 pertama menjadi sewa dan mengosongkan slotnya di Court 2 bila tidak ada kandidat alami. Hari yang sudah punya kandidat tidak berubah.
- **Diuji:** `php artisan test` 102 lulus; fixture dicek untuk 400 tanggal berurutan, semuanya punya booking multi-court.

## 2026-12-14 — Paket sesi coaching di server (D-050)

- **Status:** `IMPLEMENTED` (`app/Models/Package.php`, `PackageController`, `BookingService`, `ScheduleController`, `public/app`), diuji di `tests/Feature/DeskPackageTest.php`.
- **Skema:** migration `2026_12_14_000002` (tabel `packages`, kolom `booking_sessions.package_id`). Di server lain jalankan `php artisan migrate`.
- **Perilaku:** admin/finance menambah paket di halaman Customer; front office bisa memilihnya saat booking. Coaching gratis, court dan ball boy tetap ditagih. Kuota kembali bila batal, reschedule, atau hapus; tidak bila no show. Booking ditolak bila kuota kurang, paket kedaluwarsa di tanggal sesi, bukan milik customer, atau kelas bukan coaching.
- **Perbaikan:** `BookingService` memanggil `fail()` yang tidak ada, sehingga validasi "pilih coach/court" dan "jam selesai" menghasilkan error server 500; kini 422 dengan pesan.
- **Belum:** mengubah atau menonaktifkan paket, dan penjualan/pembayaran paket.

## 2026-12-14 — Booking online pelanggan + Midtrans (D-052)

- **Status:** `IMPLEMENTED`, diuji di `tests/Feature/OnlineBookingTest.php` dengan Midtrans tiruan; **belum diuji terhadap sandbox Midtrans asli**. Di server lain jalankan `php artisan migrate`.
- **Pelanggan:** `/app` halaman `#/reservasi` (pilih kelas, coach, tanggal lewat kalender bulanan, jam dikelompokkan pagi sampai malam, court, data, bayar) dan halaman status.
- **Halaman depan:** satu tata letak untuk HP, tablet, dan desktop (`public/app/landing.css`): ajakan booking, empat court dilihat dari atas dengan status saat ini, jam kosong hari ini yang bisa digeser di HP.
- **Admin:** `#/online` untuk melihat bukti, menyetujui, menolak, dan menandai uang yang sudah dikembalikan.
- **Konfigurasi:** `MIDTRANS_SERVER_KEY`, `MIDTRANS_IS_PRODUCTION`. Tanpa key, pilihan Midtrans disembunyikan. URL notifikasi di dashboard Midtrans: `https://<domain>/api/online/midtrans`.
- **Keamanan:** endpoint publik dibatasi per IP, POST memakai CSRF; notifikasi Midtrans diperiksa tanda tangan dan nominalnya; bukti diperiksa isinya dan disimpan di disk privat; data customer lama hanya dipakai bila nama dan nomor cocok. Belum ada captcha atau verifikasi WA (OQ-35).

## 2026-12-14 — Penyesuaian dengan PANDUAN v6 (D-051)

- **Status:** `IMPLEMENTED`, diuji di `tests/Feature/DeskParityTest.php`. Di server lain jalankan `php artisan migrate` (migration `2026_12_14_000003`).
- **Keamanan:** `/api/snapshot` untuk front office tidak lagi memuat invoice, alokasi, atau harga sesi; pratinjau harga sesi hanya akses penuh. Layar dan tiket front office tanpa angka uang.
- **Front office:** boleh membatalkan dan menghapus sesi yang belum ada uang masuk.
- **Tarif court:** centang "Hitung ulang" kini menghitung ulang biaya court sesi terjadwal/selesai yang belum dibayar.
- **Nomor WA staf:** diisi di Data usaha (admin/finance).
- **Bukti dari iPhone:** `POST /api/inbox` (tanpa sesi; hanya kunci rahasia, gambar maks 5 MB, antrean maks 50, 20 kiriman/menit), kotak masuk di halaman Bukti TF, kunci bisa diganti. Butuh server yang bisa dijangkau HP lewat HTTPS.
- **Tidak dibangun:** sinkron Google Sheets.

## 2026-12-14 — Bilah total Booking baru di tablet dan desktop (D-048)

- **Status:** `IMPLEMENTED` (`public/app/desktop.css`, `app.js`, `index.html`).
- **Perubahan:** bilah total dan Simpan kini selebar area formulir, berbentuk kartu mengambang, dengan ringkasan tanggal, jam, court, dan kelas. Perhitungan harga dan penyimpanan tidak berubah. HP tidak berubah.
- **Diuji:** di browser pada 768, 1280, 1920, dan 390 px; `php artisan test`.

## 2026-12-14 — Loader dan transisi pindah halaman (D-048)

- **Status:** `IMPLEMENTED` (`public/app/app.js` `pageChange`, `index.html`).
- **Perubahan:** di 768 px ke atas, pindah halaman menampilkan loader kubus (800 ms; dari Uiverse.io, csozidev, lisensi MIT, warna hijau Golden Grove). Di HP tanpa loader: halaman baru masuk dari kanan, kembali ke halaman sebelumnya masuk dari kiri. Muat pertama dan muat ulang halaman yang sama tanpa efek; "kurangi gerak" tetap dihormati.
- **Diuji:** di browser pada 390 dan 1280 px (arah geser, loader); `php artisan test`.
- **Belum:** belum dicoba di HP fisik.

## 2026-12-14 — Halaman depan pengunjung baru untuk tablet dan desktop (D-048)

- **Status:** `IMPLEMENTED` (`public/app/app.js` `renderPublic`, `desktop.css`, `index.html`).
- **Perubahan:** di lebar 768 px ke atas, halaman sebelum login menampilkan menu atas (Jadwal, Lokasi, Masuk staf), judul dengan tombol booking, papan jam kosong per court hari ini (jam kosong membuka WhatsApp dengan court dan jam terisi), status tiap court, serta jam buka, lokasi, dan Instagram dari pengaturan. Data diambil dari papan publik yang sudah ada (tanpa nominal dan nomor WA pelanggan). HP tidak berubah.
- **Diuji:** dicek di 390, 768, 1280, 1920 px, tema terang dan gelap, tanpa gulir samping dan tanpa error konsol; `php artisan test`.

## 2026-12-14 — Aplikasi v6 responsif: HP, tablet, desktop (D-048)

- **Status:** `IMPLEMENTED` (`public/app/desktop.css`, `app.js`).
- **Perubahan:** tampilan desktop sebelumnya baru aktif di lebar 1100 px, sehingga laptop berskala 125–150% dan tablet mendapat tampilan HP. Kini: di bawah 768 px tampilan HP; 768–1099 px sidebar ikon (bisa dibuka) dan kartu dirapatkan; 1100 px ke atas sidebar penuh. Di 768 px ke atas lembar bawah menjadi jendela tengah, dan halaman pengunjung memakai lebar layar.
- **Diuji:** lima lebar (390, 768, 1024, 1366, 1920), 15 halaman tanpa gulir samping; `php artisan test`.
- **Belum:** belum dicoba di HP dan tablet fisik.

## 2026-12-14 — Keamanan: front office tidak bisa lagi membuat saldo customer dari sesi terbayar

- **Status:** `IMPLEMENTED` (`app/Http/Controllers/Desk/CourtSessionController.php`, `lang/*/desk.php`), diuji di `tests/Feature/DeskBookingTest.php`.
- **Perubahan:** bila sesi sudah punya pembayaran, mengubah statusnya ke `no_show` atau `rescheduled` (keduanya memindahkan uang menjadi saldo customer) hanya boleh akses penuh; sebelumnya front office bisa memakainya bersama pelunasan AYO untuk membuat saldo tanpa uang masuk. Sesi belum dibayar tetap bisa ditandai front office; `cancelled` tetap khusus akses penuh.
- **Diuji:** `php artisan test`.
- **Belum:** pelunasan AYO oleh front office masih tanpa bukti bayar (perilaku v6); perlu keputusan pemilik bila ingin dicek ulang admin.

## 2026-12-14 — Alamat utama membuka aplikasi (`/`)

- **Status:** `IMPLEMENTED` (`routes/web.php`).
- **Perubahan:** `/` kini menampilkan aplikasi tanpa `/app/` di bilah alamat (aset dilayani dari `public/app` lewat route; `/app/` tetap berfungsi); daftar prototipe UI pindah ke `/dev` (hanya lokal).
- **Diuji:** `php artisan test`; alamat dibuka di browser.

## 2026-12-14 — Aplikasi v6 desktop: Beranda mengikuti acuan, halaman menu selebar layar, fitur dari prototipe (D-048)

- **Status:** `IMPLEMENTED` (`public/app/desktop.css`, `app.js`, `index.html`).
- **Perubahan:** Beranda desktop (ikon di kartu angka, grafik mingguan bergaris, kartu pembayaran dengan rincian, kartu "Sesi per jam"); semua halaman menu memakai lebar penuh dengan daftar berkolom; dari prototipe dipindahkan scrollbar tipis `#1F5A2A`, tombol melayang "Ke atas" dan "Booking baru", dan lonceng notifikasi (ringkasan bukti masuk, belum lunas, butuh ball boy hari ini). HP hanya mendapat scrollbar dan tombol "Ke atas".
- **Diuji:** browser 1280 px (15 halaman tanpa gulir samping) dan 375 px; `php artisan test`.

## 2026-12-14 — Aplikasi v6 desktop: struktur bilah atas dan sidebar disamakan dengan acuan (D-048)

- **Status:** `IMPLEMENTED` (`public/app/desktop.css`, `app.js`, `index.html`).
- **Perubahan:** bilah atas melayang selebar halaman (logo, remah roti, aksi, profil); sidebar di bawahnya berisi kartu jam papan balik + tombol ciut + "Otomatis" dan saklar siang/malam (Uiverse, MIT), serta kartu menu; mode ciut menjadi deretan ikon dan diingat per perangkat. Struktur mengikuti Tuffero (hanya dibaca), warna Golden Grove. HP tidak berubah.
- **Diuji:** browser 1100 dan 1440 px, mode ciut, 375 px; `php artisan test`.

## 2026-12-14 — Layar TV lobi (M10, FR-60, D-029, SR-06a)

- **Status:** `IMPLEMENTED` (`app/Http/Controllers/TvController.php`, `resources/views/tv.blade.php`, `config/tv.php`), diuji di `tests/Feature/TvScreenTest.php`.
- **Perubahan:** halaman `/tv/{token}` hanya-baca: jam, status 4 court, jadwal berikutnya berputar tiap 15 detik, muat ulang 60 detik; nama depan + inisial, tanpa nomor WA dan uang. Tampilan prototipe TV dipindah ke `resources/views/tv.blade.php` dan dipakai bersama.
- **Konfigurasi:** `TV_TOKEN` (minimal 32 karakter) di `.env`; kosong berarti layar mati, ganti nilainya untuk mencabut tautan.
- **Diuji:** `php artisan test` 85 lulus, Pint lulus. Di browser 1920x1080 dengan data contoh.
- **Belum:** jam operasional masih 06.00–22.00 (OQ-41); format nama masih asumsi A-014.

## 2026-12-14 — Dashboard Komunitas di aplikasi v6 (OQ-23)

- **Status:** `IMPLEMENTED` (`app/Http/Controllers/Desk/CommunityController.php`, `config/community.php`, layar `#/komunitas` di `public/app/`), diuji di `tests/Feature/DeskCommunityTest.php`.
- **Perubahan:** ringkasan status pemain (Active, Returning, Inactive, Dormant, baru 30 hari, total aktivitas, persen teridentifikasi), komposisi, daftar pemain dengan pencarian, filter status, dan tautan WhatsApp. Hanya akses penuh karena memuat nomor WA.
- **Ambang:** 14 / 30 / 60 hari mengikuti dashboard sistem lama; belum keputusan resmi (OQ-23).
- **Diuji:** `php artisan test` 83 lulus, Pint lulus. Di browser (admin, data contoh): layar Komunitas tampil.
- **Belum:** ambang belum bisa diubah dari aplikasi; data asli.

## 2026-12-14 — Aplikasi v6: tampilan desktop dengan sidebar dan Beranda (D-047, D-048)

- **Status:** `IMPLEMENTED` untuk tampilan (`public/app/desktop.css`, `app.js`, `index.html`); diverifikasi di browser (login kode contoh) 1440 px terang dan gelap, dan 375 px tidak berubah. `php artisan test` 83 lulus.
- **Perubahan:** di layar ≥ 1100 px aplikasi v6 (`public/app`) mendapat sidebar (jam, tema, menu berkelompok sesuai peran), bilah atas (judul, cari customer, bukti masuk, menu profil), dan Beranda berbentuk dashboard (sapaan, tiga angka, grafik sesi minggu ini, persentase lunas/selesai, court sekarang, sesi berikutnya). HP tidak berubah. Mengubah D-048 untuk layar desktop atas permintaan pengguna (belum dicatat di DECISION_LOG).
- **Insiden:** `php artisan test` dijalankan saat `bootstrap/cache/config.php` ada, sehingga memakai database MySQL lokal dan membangun ulang semua tabelnya (11.09). Jangan jalankan test selama `bootstrap/cache/config.php` ada. Hasil periksa binary log: database itu baru dibuat hari yang sama (10.58) dan hanya berisi data contoh, jadi tidak ada data yang hilang.

## 2026-12-14 — Lembar pertanyaan untuk tim (OQ terbuka)

- **Status:** dokumen saja; tidak ada perubahan kode.
- **Perubahan:** `docs/project-management/PERTANYAAN_TIM_2026-12-14.pdf`, formulir PDF isian berisi 18 pertanyaan terbuka dalam bahasa awam. Sumbernya tetap `OPEN_QUESTIONS.md`; jawaban dicatat di sana dan di `DECISION_LOG.md`.
- **Belum:** OQ-09, 22, 27, 29, 34, 35, 36, dan 37 tidak dimasukkan.

## 2026-12-14 — Activity log aplikasi v6 (SR-19, SR-20)

- **Status:** `IMPLEMENTED` untuk pencatatan (`app/Http/Middleware/LogDeskActivity.php`, `app/Models/ActivityLog.php`), diuji di `tests/Feature/DeskActivityLogTest.php`. Layar untuk membaca log (FR-65) masih `PLANNED`.
- **Perubahan:** migration `create_activity_logs_table`. Semua aksi tulis staf yang berhasil dicatat (pelaku, aksi, ID, isian, IP), juga login gagal dan perubahan kode staf lewat `php artisan desk:code`. Telepon, catatan, pesan, nilai pengaturan, dan kode tidak disimpan.
- **Diuji:** `php artisan test` 80 lulus, Pint lulus.
- **Belum:** nilai lama/baru per kolom; batas retensi log; migration belum dijalankan di database lokal (akses MySQL ditolak).

## 2026-12-14 — Push branch `port-v6` ke GitHub (D-049; OQ-33)

- **Status:** dokumen saja; tidak ada perubahan kode.
- **Perubahan:** branch `port-v6` (aplikasi v6 tahap 1-5) di-push ke remote `origin` di GitHub. D-049 dicatat; OQ-33 butir (d) dijawab sebagian.
- **Dicek sebelum push:** tidak ada `.env`, kredensial, ID spreadsheet, URL web app lama, nomor rekening, atau nomor telepon asli di file yang ter-track (hanya placeholder dan data uji).
- **Diuji:** `php artisan test` 75 lulus.
- **Belum:** daftar akses repo (OQ-33); aset OCR di `public/app/vendor` (sekitar 14 MB) ikut di repo.

## 2026-12-10 — Aplikasi v6 tahap 5: booking berulang, shift ball boy, reminder, dan laporan di MySQL (D-047, D-048; OQ-39)

- **Status:** `IMPLEMENTED` untuk booking berulang (buat, perpanjang, hentikan), shift ball boy (isi, salin minggu, bagikan), catatan reminder, dan laporan pemasukan/coaching/ball boy (`app/Domain/Booking/{Recurring,Shift}Service.php`, `app/Http/Controllers/Desk/{Recurring,Shift,Reminder,Report}Controller.php`), diuji di `tests/Feature/DeskScheduleTest.php`.
- **Perubahan:** migration `create_schedule_tables` (`recurring_rules`, `ballboy_shifts`, `reminder_log`, `bookings.rule_id`, `academy_enrollments.rule_ids`). Jadwal berulang dibuat 4 minggu ke depan lewat cek bentrok yang sama dengan booking biasa; tanggal bentrok dilewati. Menghentikan jadwal membatalkan sesi sesudah tanggalnya dan memindahkan uang masuk ke saldo. Murid Academy ikut jadwal yang dipilih saat daftar.
- **Akses:** semua hanya akses penuh, kecuali mencatat reminder.
- **Beda dari tiruan sebelumnya:** sesi berulang di tanggal lampau tetap `scheduled` (tidak otomatis `done`); perpanjangan dibatasi satu tahun dari hari ini.
- **Diuji:** `php artisan test` 75 lulus, Pint lulus. Di browser (admin): buat dan hentikan jadwal berulang, isi shift, bagikan ball boy, tiga laporan, reminder.

## 2026-12-10 — Aplikasi v6 tahap 4: invoice, pembayaran, saldo, dan bukti transfer di MySQL (D-047, D-048; OQ-39, OQ-40)

- **Status:** `IMPLEMENTED` untuk invoice, pembayaran, alokasi, saldo customer, bukti transfer, dan pendaftaran Academy (`app/Domain/Billing/BillingService.php`, `app/Http/Controllers/Desk/{Billing,Proof}Controller.php`), diuji di `tests/Feature/DeskBillingTest.php`. Laporan masih disusun di browser dari salinan data server; shift, reminder, booking berulang, dan komisi periode masih `PLANNED`.
- **Perubahan:** migration `create_billing_tables`. Pembayaran tidak pernah dihapus; sesi batal/dihapus memindahkan uangnya ke saldo customer dan membatalkan invoice yang jadi kosong; ubah sesi memperbarui baris invoice. Bukti transfer disimpan di `storage/app/private/payment-proofs` dengan nama buatan server (JPG/PNG/WebP, maks. 5 MB). `app.js` memakai nama berkas dari server.
- **Akses:** semua aksi tagihan hanya akses penuh, kecuali pelunasan booking AYO. Front office menerima data invoice dan alokasi (untuk status lunas di jadwal), tanpa rincian pembayaran, saldo, atau bukti.
- **Perilaku v6 yang dipertahankan:** bila harga sesi turun di bawah yang sudah dibayar, selisihnya belum otomatis menjadi saldo (sisa tampil negatif).
- **Diuji:** `php artisan test` 69 lulus, Pint lulus. Di browser (admin): buat invoice, bayar sebagian dengan bukti, tagihan, customer, laporan pemasukan, gabung dan keluarkan item, batalkan invoice, daftar Academy.
- **Belum:** kotak masuk bukti dari Pintasan iPhone / menu Bagikan tidak punya penerima di server; log aktivitas (SR-19); pembatalan atau koreksi pembayaran; paket coaching; backup folder bukti.

## 2026-12-10 — Aplikasi v6 tahap 3: jadwal dan booking di MySQL (D-047, D-048; OQ-39 s.d. OQ-42)

- **Status:** `IMPLEMENTED` untuk customer, booking, sesi, jadwal, dan hitungan harga (`app/Domain/Booking/`, `app/Domain/Pricing/QuoteService.php`, `app/Http/Controllers/Desk/{Booking,CourtSession,Schedule}Controller.php`), diuji di `tests/Feature/DeskBookingTest.php`. Tagihan, pembayaran, laporan, Academy, shift, reminder masih tiruan (`PLANNED`).
- **Perubahan:** migration `create_booking_tables` (`customers`, `bookings`, `booking_sessions`, `booking_session_customer`). Bentrok court/coach diblokir dengan kunci baris di dalam transaksi (BR-23 s.d. BR-25). Harga disimpan per sesi dan hanya dihitung ulang bila jadwal, court, coach, kelas, atau peserta berubah (BR-39). Hapus sesi = soft delete. `server-bridge.js` menyalin jadwal dari server ke browser untuk dipakai tagihan tiruan; data transaksi fiktif di browser dibuang.
- **Aturan akses di server:** batalkan sesi, hapus sesi, diskon manual, dan skema owner hanya akses penuh (SR-11). Kolom diskon disembunyikan dari front office.
- **Harga belum diverifikasi:** SQL perhitungan v6 tidak tersedia (OQ-39). Rumus disusun dari BR-30, BR-34, BR-35, BR-37 dan perilaku layar v6; komisi coach persentase (`commission_pct_*`), komisi Academy per jam, dan fee ball boy adalah angka contoh di `business_settings`. Harus dicocokkan sebelum dipakai sungguhan.
- **Diuji:** `php artisan test` 59 lulus, Pint lulus. Di browser: booking baru, ubah jam, tiket, invoice, bayar sebagian, bentrok ditolak, batal menjadi saldo, hapus sesi, jadwal pengunjung (nama depan), front office (3 menu, tanpa kolom diskon).
- **Belum:** booking berulang dan pembagian ball boy otomatis menampilkan pesan "belum dipindahkan"; data tagihan hanya ada di browser yang membuatnya; ubah tarif tidak menghitung ulang sesi lama; jadwal dikirim utuh (belum dibatasi rentang); log aktivitas (SR-19) belum ada.

## 2026-12-10 — Aplikasi v6 tahap 2: data master di MySQL dan login kode staf (D-047, D-048; OQ-42)

- **Status:** `IMPLEMENTED` untuk login kode staf (`app/Http/Controllers/Desk/SessionController.php`, `app/Support/Desk/CurrentStaff.php`, `app/Console/Commands/DeskCodeCommand.php`) dan data master (`ReferenceController`, `MasterDataController`, `app/Domain/Pricing/CourtRateService.php`), diuji di `tests/Feature/DeskApiTest.php`. Booking, sesi, tagihan, dan laporan masih tiruan di browser (`PLANNED`).
- **Perubahan:** migration `create_master_data_tables` (9 tabel) dan `create_desk_codes_table`; guard `desk`; middleware `desk` / `desk:full`; rute `/api/*` di `routes/web.php` (sesi + CSRF); `public/app/server-bridge.js` menyambungkan v6 ke server; `app.js` memuat ulang data master setelah login. Kode staf disimpan sebagai HMAC, sesi 12 jam, percobaan dibatasi 5/menit dan 20/jam per IP. `SESSION_LIFETIME=720`. Seeder tidak lagi membuat user `test@example.com`; di `local`/`testing` mengisi data contoh (`DemoMasterDataSeeder`).
- **Kode staf:** `php artisan desk:code "Nama" admin` (kode diketik saat diminta); `php artisan desk:code "Nama" --disable`. Kode contoh lokal tetap 111111 (admin) dan 222222 (front office).
- **Diuji:** `php artisan test` 50 lulus, Pint lulus. Di browser: masuk front office (menu 3, ubah data ditolak 403), masuk admin, simpan data usaha dan template ke server, form booking terbuka.
- **Belum:** log aktivitas (SR-19); front office masih melihat uang pada layar yang dilayani backend tiruan (OQ-40); data master di server baru data contoh (OQ-39); ubah tarif belum menghitung ulang sesi; browser masih menyimpan salinan data contoh di localStorage.

## 2026-12-10 — Tampilan aplikasi v6 dipindahkan, dengan data contoh (D-047, D-048; OQ-39 s.d. OQ-41)

- **Status:** `PLANNED` untuk semua modul. Ini tampilan dan alur v6 dengan backend tiruan di browser; belum ada backend Laravel/MySQL.
- **Perubahan:** `public/app/` berisi front-end v6; `vendor/supabase.js` diganti `public/app/demo/supabase-demo.js` (data fiktif di localStorage; harga dan komisi di dalamnya angka contoh, bukan aturan bisnis). ID spreadsheet lama di `sheets-sync.js` dikosongkan.
- **Cara coba:** `http://127.0.0.1:8010/app/`; staf di `#/staf`, kode contoh 111111 (admin) atau 222222 (front office). Ketuk penanda "Mode contoh" untuk mereset data.
- **Diuji:** `PortV6AssetsTest`; di browser 375px: beranda, masuk admin, 15 layar staf terbuka tanpa galat, satu booking tersimpan dan tiketnya tampil.
- **Belum:** peran front office dan desktop belum diuji; sinkron Google Sheets, Pintasan iPhone, dan menu Bagikan tidak berfungsi. `public/app/` dapat diakses tanpa batas `APP_ENV`, jadi jangan di-deploy dalam keadaan ini. Skill UI (`CLAUDE.md` §10) tidak tersedia di folder proyek.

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
