# Documentation Index — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Daftar seluruh dokumen Goldengrove beserta isi dan urutan baca. Kebijakan penulisan ada di [README](README.md). Struktur mengikuti D-009 dan asumsi lokasi A-001.

## 1. Urutan baca wajib untuk AI

Lihat [CLAUDE.md](../CLAUDE.md) §1. Ringkasnya: AI_PROJECT_CONTEXT → DOCUMENTATION_INDEX → README → DECISION_LOG + OPEN_QUESTIONS → PRD + MVP_SCOPE → BUSINESS_RULES → arsitektur → DATABASE → keamanan → kualitas.

## 2. Daftar dokumen

### Root repo

| Dokumen | Isi |
|---|---|
| [CLAUDE.md](../CLAUDE.md) | Aturan wajib AI: baca dokumentasi sebelum coding, larangan, alur kerja, format laporan. |

### Dokumentasi inti (`docs/`)

| # | Dokumen | Isi |
|---|---|---|
| 1 | [AI_PROJECT_CONTEXT.md](AI_PROJECT_CONTEXT.md) | Ringkasan cepat proyek untuk AI dan developer baru: tujuan, stack, status modul, batasan. |
| 2 | [DOCUMENTATION_INDEX.md](DOCUMENTATION_INDEX.md) | Dokumen ini. |
| 3 | [README.md](README.md) | Kebijakan dokumentasi: sumber kebenaran, label status, format, pemeliharaan. |
| 4 | [PROJECT_OVERVIEW.md](PROJECT_OVERVIEW.md) | Gambaran produk, tujuan, pengguna, sistem lama, ruang lingkup. |
| 5 | [PROJECT_GLOSSARY.md](PROJECT_GLOSSARY.md) | Istilah bisnis/teknis dan prefiks ID. |

### Produk (`docs/product/`)

| # | Dokumen | Isi |
|---|---|---|
| 6 | [PRD.md](product/PRD.md) | Kebutuhan produk: FR-xx dan NFR-xx per modul. |
| 7 | [MVP_SCOPE.md](product/MVP_SCOPE.md) | Ruang lingkup rilis awal, kriteria penerimaan, yang ditunda. |
| 8 | [BUSINESS_RULES.md](product/BUSINESS_RULES.md) | Aturan bisnis BR-xx dari sistem lama beserta status. |

### Arsitektur, database, frontend

| # | Dokumen | Isi |
|---|---|---|
| 9 | [SYSTEM_OVERVIEW.md](architecture/SYSTEM_OVERVIEW.md) | Gambaran sistem lama dan rancangan sistem baru. |
| 10 | [BACKEND_ARCHITECTURE.md](architecture/BACKEND_ARCHITECTURE.md) | Rancangan Laravel: struktur modul, service, route, queue. |
| 11 | [FRONTEND_ARCHITECTURE.md](architecture/FRONTEND_ARCHITECTURE.md) | Rancangan frontend dan halaman (Blade + Livewire, D-024). |
| 12 | [DATABASE.md](database/DATABASE.md) | Struktur database lama (Sheets) dan rancangan skema MySQL. |
| 13 | [DESIGN_SYSTEM.md](frontend/DESIGN_SYSTEM.md) | Token desain, tipografi, komponen UI. |

### Keputusan dan manajemen

| # | Dokumen | Isi |
|---|---|---|
| 14 | [DECISION_LOG.md](project-management/DECISION_LOG.md) | Keputusan D-### dan asumsi A-###. Sumber kebenaran tertinggi. |
| 15 | [OPEN_QUESTIONS.md](project-management/OPEN_QUESTIONS.md) | Register tunggal pertanyaan terbuka OQ-xx. |
| 16 | [PROJECT_STATUS.md](PROJECT_STATUS.md) | Status hidup proyek saat ini, risiko, langkah berikutnya. |
| 17 | [ROADMAP.md](ROADMAP.md) | Fase pekerjaan dan kriteria selesai. |
| 18 | [CHANGELOG.md](CHANGELOG.md) | Riwayat perubahan kode dan dokumen. |

### Keamanan, kualitas, integrasi, infrastruktur

| # | Dokumen | Isi |
|---|---|---|
| 19 | [SECURITY_REQUIREMENTS.md](security/SECURITY_REQUIREMENTS.md) | Persyaratan keamanan SR-xx sistem baru. |
| 20 | [THREAT_MODEL.md](security/THREAT_MODEL.md) | Aset, aktor, ancaman, temuan keamanan sistem lama SEC-xx. |
| 21 | [TESTING_STRATEGY.md](quality/TESTING_STRATEGY.md) | Strategi dan jenis test. |
| 22 | [CODE_STANDARDS.md](quality/CODE_STANDARDS.md) | Standar kode PHP/JS, Git, dan dokumentasi. |
| 23 | [INTEGRATIONS.md](integrations/INTEGRATIONS.md) | Integrasi eksternal lama dan rencana. |
| 24 | [DEPLOYMENT_RUNBOOK.md](infrastructure/DEPLOYMENT_RUNBOOK.md) | Langkah deploy, verifikasi, rollback. |
| 25 | [ENVIRONMENT_AND_DEPLOYMENT.md](infrastructure/ENVIRONMENT_AND_DEPLOYMENT.md) | Lingkungan dev/test/prod, environment variables, konfigurasi Claude Code. |

## 3. Dokumen yang sengaja tidak dibuat

| Dokumen | Alasan |
|---|---|
| `SECURITY_AUDIT.md` terpisah | Temuan keamanan sistem lama digabung ke THREAT_MODEL (SEC-xx) agar tidak tersebar. |
| `PROPOSED_DOMAIN_ARCHITECTURE.md` | Rancangan masa depan ditulis sebagai bagian berlabel `PLANNED` di dokumen arsitektur. |
| Dokumen akun demo / data lokal | Data yang dekat dengan rahasia tidak disimpan di `docs/`. |

## 4. Catatan

- Folder proyek sudah menjadi repo git sendiri (`git init` 16-11-2026, D-028) tetapi belum ada commit; remote repo: OQ-33. Dokumentasi harus di-commit dengan persetujuan pemilik.
- Lokasi `PROJECT_STATUS`, `ROADMAP`, `CHANGELOG` di root `docs/` adalah asumsi A-001.
