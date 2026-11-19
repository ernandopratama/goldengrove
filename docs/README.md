# Kebijakan Dokumentasi — Goldengrove

> **Status dokumen:** Draft v0.3 · **Terakhir diperbarui:** 2026-11-16 · **Pemilik:** Rifan Heriyadi (Owner)
> **Peran:** Aturan cara menulis, membaca, dan memelihara seluruh dokumentasi Goldengrove. Daftar dokumen ada di [DOCUMENTATION_INDEX](DOCUMENTATION_INDEX.md).

## 1. Tujuan

Dokumentasi adalah sumber kebenaran untuk produk, aturan bisnis, arsitektur, dan keputusan Goldengrove. AI dan developer wajib membacanya sebelum coding (lihat [CLAUDE.md](../CLAUDE.md)).

## 2. Hierarki sumber kebenaran (D-010)

| Urutan | Sumber | Menjawab |
|---|---|---|
| 1 | [DECISION_LOG](project-management/DECISION_LOG.md) | Apa yang sudah diputuskan pemilik proyek. |
| 2 | [PRD](product/PRD.md) | Apa yang harus dibangun dan untuk siapa. |
| 3 | [BUSINESS_RULES](product/BUSINESS_RULES.md) | Aturan bisnis yang harus ditegakkan sistem. |
| 4 | Dokumentasi arsitektur ([SYSTEM_OVERVIEW](architecture/SYSTEM_OVERVIEW.md), [BACKEND](architecture/BACKEND_ARCHITECTURE.md), [FRONTEND](architecture/FRONTEND_ARCHITECTURE.md), [DATABASE](database/DATABASE.md)) | Bagaimana sistem dirancang. |
| 5 | Source code | Apa yang benar-benar sudah dibangun (`IMPLEMENTED`). |

Sumber per topik:

| Topik | Sumber utama |
|---|---|
| Keputusan dan asumsi | DECISION_LOG |
| Pertanyaan terbuka | [OPEN_QUESTIONS](project-management/OPEN_QUESTIONS.md) — satu-satunya register pertanyaan |
| Ruang lingkup rilis | [MVP_SCOPE](product/MVP_SCOPE.md) |
| Istilah | [PROJECT_GLOSSARY](PROJECT_GLOSSARY.md) |
| Status proyek saat ini | [PROJECT_STATUS](PROJECT_STATUS.md) |
| Urutan pekerjaan | [ROADMAP](ROADMAP.md) |
| Riwayat perubahan | [CHANGELOG](CHANGELOG.md) |
| Keamanan | [SECURITY_REQUIREMENTS](security/SECURITY_REQUIREMENTS.md), [THREAT_MODEL](security/THREAT_MODEL.md) |
| Konfigurasi dan deployment | [ENVIRONMENT_AND_DEPLOYMENT](infrastructure/ENVIRONMENT_AND_DEPLOYMENT.md), [DEPLOYMENT_RUNBOOK](infrastructure/DEPLOYMENT_RUNBOOK.md) |

## 3. Bila sumber bertentangan

1. Sumber yang lebih tinggi menang.
2. Konflik dilaporkan ke pemilik proyek dan dicatat sebagai OQ baru di OPEN_QUESTIONS.
3. Jangan mengubah perilaku bisnis untuk "menyelaraskan" sebelum ada keputusan.
4. Bila kode berbeda dengan dokumen arsitektur, kode menentukan status `IMPLEMENTED`, tetapi dokumen harus diperbarui atau perbedaannya dicatat.

## 4. Label status (D-011)

| Label | Arti |
|---|---|
| `IMPLEMENTED` | Sudah ada di kode, sudah dites, dan bisa ditunjuk file-nya. |
| `PLANNED` | Dirancang atau direncanakan, belum ada di kode. Termasuk rekomendasi yang menunggu keputusan (sebutkan OQ-nya). |

Label lain tidak dipakai untuk status fitur. Keputusan yang belum final ditandai dengan rujukan `→ OQ-xx`, bukan label baru.

## 5. Format dokumen

Setiap dokumen dimulai dengan:

```markdown
# Judul Dokumen — Goldengrove

> **Status dokumen:** Draft v0.1 · **Terakhir diperbarui:** YYYY-MM-DD · **Pemilik:** <nama/peran>
> **Peran:** <cakupan dokumen dan hubungannya dengan sumber kebenaran>
```

Aturan:

- Bagian bernomor (`## 1.`, `## 2.`).
- Tabel untuk daftar terstruktur. Label status ditulis dalam backtick.
- Link relatif antar-dokumen (`../product/PRD.md`).
- Diagram memakai Mermaid. Diagram untuk hal yang belum dibangun diberi judul berlabel `PLANNED`.
- Klaim `IMPLEMENTED` wajib menyebut file sumbernya.
- Fakta sistem lama diberi tanda sumber: `[SC]` source Apps Script, `[GS]` Google Sheets, `[WA]` perilaku web app lama.
- ID: `D-###`, `A-###`, `OQ-xx`, `BR-xx`, `FR-xx`, `NFR-xx`, `SEC-xx`, `SR-xx`, `R-xx`, modul `M01`–`M17`. Lihat [PROJECT_GLOSSARY](PROJECT_GLOSSARY.md) §3.

## 6. Larangan isi dokumen

Dokumen **tidak boleh** memuat:

- Password, token, API key, isi `.env`, atau credential apa pun.
- ID spreadsheet lama, URL web app lama, nomor rekening bank.
- Nama pemain, nomor telepon, atau data pribadi lain.
- File biner (xlsx, pptx, gambar besar) atau skrip. Folder `docs/` hanya berisi Markdown.

## 7. Pemeliharaan

- Dokumen diperbarui dalam perubahan yang sama dengan kode yang memengaruhinya.
- Setiap perubahan dokumen dicatat di [CHANGELOG](CHANGELOG.md).
- `PROJECT_STATUS` adalah status hidup yang pendek: ditimpa, bukan ditambah terus. Riwayat ada di CHANGELOG.
- DECISION_LOG dan OPEN_QUESTIONS bersifat append-only: entri tidak dihapus, hanya diberi status.
- Folder `docs/` **wajib di-commit** ke repo (tidak di-gitignore). Catatan: `git init` sudah dijalankan 16-11-2026 (D-028); belum ada commit dan remote repo belum ditetapkan (OQ-33).
- Header `Terakhir diperbarui` diperbarui setiap kali isi berubah.

## 8. Bahasa

Bahasa Indonesia. Kode, nama kelas, path, perintah, dan istilah teknis tetap dalam bentuk aslinya. Istilah mengikuti [PROJECT_GLOSSARY](PROJECT_GLOSSARY.md).
