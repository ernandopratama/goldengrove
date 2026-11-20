# Changelog — Goldengrove

> **Status dokumen:** Draft v0.6 · **Terakhir diperbarui:** 2026-11-20 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Riwayat perubahan kode dan dokumen, terbaru di atas. Format entri: `## YYYY-MM-DD — judul (D-/OQ- terkait)`, lalu Status, Perubahan, Diuji, Belum. Bila file menjadi terlalu panjang, entri lama dipindah ke arsip per tahun.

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
