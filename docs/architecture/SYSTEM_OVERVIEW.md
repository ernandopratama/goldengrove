# System Overview — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Gambaran sistem lama (as-is, diverifikasi dari source Apps Script dan ekspor CMS 13-11-2026) dan sistem baru (`PLANNED`). Sumber kebenaran tingkat 4. Bagian sistem baru adalah rancangan; teknologi utama sudah diputuskan (Laravel + MySQL, Blade + Livewire, VPS; D-003, D-024, D-025). Detail penyedia VPS dan remote git: OQ-33.

## 1. Sistem lama (as-is)

### 1.1 Komponen

| Komponen | Isi |
|---|---|
| Google Sheets "Coaching Management System" (CMS) | 16 sheet. Pusat data `Log Sesi` (1 baris = 1 sesi per court). Harga, diskon, komisi, dan laporan dihitung dengan rumus dan sekitar 90 named range. |
| Proyek Apps Script "Control Center" | Web app (`doGet`) dan menu spreadsheet. Terikat ke spreadsheet "Monitor" (A-004, OQ-09). Membaca CMS lewat ID, menulis kolom terbatas. |
| Proyek Apps Script terikat CMS | `IsiKodeBooking.gs` (utilitas isi kode booking). |
| Spreadsheet "Monitor" | Sheet `Log Reminder` dan `PLAYER DATABASE` (hasil ekspor). Belum tersedia untuk diaudit. |
| WhatsApp | Click-to-chat `wa.me` (bukan API). |
| AYO | Kanal booking pihak ketiga; dicatat manual sebagai metode bayar. |

### 1.2 Diagram (as-is)

```mermaid
flowchart LR
  subgraph Pengguna
    A[Admin HP/desktop]
    O[Owner]
    TV[Layar TV lobi]
    P[Pemain]
  end
  subgraph AppsScript["Apps Script Control Center (web app publik)"]
    APP[App.html<br/>Control Center]
    IN[InputForm.html<br/>?input=1]
    INV[Invoice.html<br/>?invoice=1]
    TVH[TV.html<br/>?tv=1]
    GS[app.gs · Code.gs · JADWAL.gs<br/>Input.gs · Tagihan.gs]
  end
  CMS[(Google Sheets CMS<br/>Log Sesi · Database Peserta<br/>Academy · Referensi · Laporan)]
  MON[(Spreadsheet Monitor<br/>Log Reminder)]
  A --> APP & IN & INV
  O --> CMS
  TV --> TVH
  APP & IN & INV & TVH -- google.script.run --> GS
  GS -- baca/tulis --> CMS
  GS -- tulis --> MON
  APP -- wa.me --> P
  IN -- bagikan gambar tiket --> P
```

### 1.3 Peta file dan fungsi

| File | Fungsi utama | Membaca | Menulis |
|---|---|---|---|
| `app.gs` | `doGet` (router `tv`/`input`/`invoice`), `onOpen` (menu), `ambilKontak`, `rapikanNomor`, `bakukanNama`, `kosongkanSemuaCache` | Database Peserta | — |
| `Code.gs` | `ambilDataDashboard`, `bacaLogSesi`, `bangunPlayerDB`, `bangunBulanan`, `bangunRingkasan`, `eksporKeSheet` | Log Sesi | Monitor `PLAYER DATABASE` (manual) |
| `JADWAL.gs` | `ambilDataJadwal`, `bacaSesi`, `jenisSesi_`, `daftarPilihan_`, `ubahSesi`, `catatReminder`, `ambilUrlWebApp`, `cekKoneksi`, `bukaTV` | Log Sesi, Referensi, Monitor | CMS kolom T dan AC (satu baris), Monitor `Log Reminder` |
| `Input (1).gs` | `ambilOpsi`, `cekBentrok`, `simpanSesi`, `ambilTagihan`, `daftarkanPeserta_`, `ambilTerakhir`, `kodeBooking_` | Log Sesi, Referensi, Database Peserta | Log Sesi (baris baru), Database Peserta |
| `Tagihan.gs` | `dataTagihan`, `daftarBooking` | Log Sesi | — |
| `IsiKodeBooking.gs` | `cekKodeBooking`, `isiKodeBooking` | Log Sesi | Log Sesi kolom AM |
| `App.html` | Beranda, jadwal, community, panel ubah sesi, reminder | — | — |
| `InputForm.html` | Form booking, tiket kanvas | — | — |
| `Invoice.html` | Cari/daftar booking, tiket, cetak | — | — |
| `TV.html` | Layar TV | — | — |
| `Jadwal.html` | Versi lama, tidak dilayani `doGet` | — | — |

### 1.4 Keterbatasan utama

- Web app tanpa login dan sheet terbuka tanpa login (SEC-01, SEC-04).
- Identitas pemain berbasis teks nama.
- Rentang rumus tetap (cek bentrok dan PAKET KHUSUS berhenti di baris 1101/1102; kapasitas 2000 baris).
- Bentrok hanya peringatan; cek dan simpan tidak dalam satu lock.
- Setiap permintaan membaca seluruh sheet (cache 30 detik).
- Bug: link invoice dari `simpanSesi` memakai `?inv=` sedangkan `doGet` mengenali `invoice=1&kode=`.
- Konfigurasi (ID spreadsheet, nomor kolom) tertanam di kode; rekening bank tertanam di HTML (SEC-07).

Detail: [THREAT_MODEL](../security/THREAT_MODEL.md), [DATABASE](../database/DATABASE.md) §1.

## 2. Sistem baru (`PLANNED`)

### 2.1 Prinsip (D-004)

| Prinsip | Penerapan |
|---|---|
| Modular | Modular monolith Laravel; satu folder domain per modul M01–M17 ([BACKEND_ARCHITECTURE](BACKEND_ARCHITECTURE.md)). |
| Scalable | Kueri terindeks, cache terkontrol, queue untuk kerja latar; cukup untuk satu venue dan siap multi-venue bila kelak diputuskan. |
| Maintainable | Logika harga/komisi di service murni yang diuji; dokumentasi diperbarui bersama kode. |
| Secure | Login wajib, otorisasi per aksi, validasi server, audit log ([SECURITY_REQUIREMENTS](../security/SECURITY_REQUIREMENTS.md)). |

### 2.2 Diagram target — `PLANNED`

```mermaid
flowchart LR
  subgraph Klien
    ADM[Staf internal: Superadmin · Admin 1–3 · Owner · Finance<br/>browser desktop & HP. Coach tanpa akun]
    CUS[Pelanggan<br/>self-booking + bukti bayar — D-014]
    TVD[Layar TV<br/>tautan bertoken]
  end
  subgraph Laravel["Aplikasi Laravel (modular monolith) — PLANNED"]
    WEB[Web UI<br/>Blade + Livewire — D-024]
    DOM[Domain modules<br/>Booking · Pricing · Billing · Players · Academy<br/>Commissions · Promotions · Reporting]
    Q[Queue & Scheduler<br/>driver database]
    LOG[Activity Log]
    FS[Penyimpanan privat<br/>bukti bayar]
  end
  DB[(MySQL goldengrove)]
  WA[WhatsApp wa.me<br/>pelanggan + coach; API ditunda — D-023]
  IMP[Import satu kali<br/>ekspor CMS — M14]
  ADM --> WEB
  CUS --> WEB
  TVD --> WEB
  DOM --> FS
  WEB --> DOM --> DB
  DOM --> LOG --> DB
  Q --> DOM
  WEB -. buka tautan .-> WA
  IMP --> DOM
```

### 2.3 Komponen target

| Komponen | Rancangan | Status |
|---|---|---|
| Backend | Laravel versi stabil terbaru (D-003) | PLANNED |
| Database | MySQL versi stabil terbaru, InnoDB, utf8mb4 (D-003) | PLANNED |
| Peran pengguna | Staf internal: Superadmin, Admin 1–3, Owner, Finance (D-013); RBAC dinamis oleh Superadmin (D-032); pelanggan dengan akun sendiri (A-008); coach tanpa akun (D-019). | PLANNED |
| Zona waktu dan bahasa | `Asia/Jakarta` (D-018); UI bilingual Indonesia + Inggris, default `id` (D-031) | PLANNED |
| Frontend | **Blade + Livewire** (D-024) — lihat [FRONTEND_ARCHITECTURE](FRONTEND_ARCHITECTURE.md) | PLANNED |
| Session/cache/queue | Driver `database` (rancangan `.env.example`) | PLANNED |
| Hosting | **VPS** (D-025; detail OQ-33) — lihat [ENVIRONMENT_AND_DEPLOYMENT](../infrastructure/ENVIRONMENT_AND_DEPLOYMENT.md) | PLANNED |
| Integrasi | wa.me di MVP (pelanggan dan coach); WA API berbayar ditunda (D-023); AYO manual (OQ-10); payment gateway tidak dipakai (A-009) ([INTEGRATIONS](../integrations/INTEGRATIONS.md)) | PLANNED |

### 2.4 Alur permintaan — `PLANNED`

1. Pengguna (staf atau pelanggan) login → sesi disimpan di database.
2. Request melewati middleware auth → Policy/Gate memeriksa izin.
3. FormRequest memvalidasi input.
4. Action domain menjalankan transaksi DB (mis. cek bentrok + simpan booking + hitung snapshot harga).
5. Activity log dicatat.
6. Response UI.

Alur khusus self-booking (D-014, `PLANNED`): pelanggan mengajukan booking → mengunggah bukti bayar → booking berstatus *menunggu approval* → admin menyetujui atau menolak → status dan slot diperbarui. Rincian state di [BACKEND_ARCHITECTURE](BACKEND_ARCHITECTURE.md). Detail yang masih terbuka: OQ-29.

## 3. Jalur migrasi — `PLANNED`

```mermaid
flowchart LR
  S0[0. Amankan sistem lama<br/>dilaporkan selesai — D-027] --> S1[1. Dokumentasi & keputusan]
  S1 --> S2[2. Bangun MVP]
  S2 --> S3[3. Import & rekonsiliasi<br/>M14]
  S3 --> S4[4. Paralel / UAT]
  S4 --> S5[5. Cut-over<br/>Sheets jadi arsip read-only]
```

| Tahap | Keterangan |
|---|---|
| 0 | Pemilik melaporkan akses web app dan spreadsheet lama sudah dibatasi (D-027); perlu diverifikasi ulang sebelum pekerjaan lain. |
| 1 | Jawab OQ gate di [MVP_SCOPE](../product/MVP_SCOPE.md) §3. |
| 2 | Bangun modul P0. |
| 3 | Import master, pemain (dengan pemetaan nama), dan booking **November 2026 dan booking mendatang** (D-016, D-033); rekonsiliasi harga/komisi (FR-70) untuk data tersebut. |
| 4 | Jalankan paralel; sistem lama tetap jadi sumber sampai rekonsiliasi lolos. |
| 5 | Hentikan input di Sheets; arsipkan sebagai read-only. |

Jadwal dan fase: [ROADMAP](../ROADMAP.md).

## 4. Riwayat versi

### v0.3 — 2026-11-16
- D-019 s.d. D-033: Blade + Livewire, VPS, RBAC dinamis, coach tanpa akun, bilingual, reminder WA ke coach, M17, pengamanan sistem lama dilaporkan selesai, cakupan import disetujui.

### v0.2 — 2026-11-16
- Diagram target memuat pelanggan dan penyimpanan bukti bayar (D-014); alur self-booking; peran pengguna (D-013); zona waktu (D-018); migrasi hanya November (D-016).

### v0.1 — 2026-11-14
- Draft awal.
