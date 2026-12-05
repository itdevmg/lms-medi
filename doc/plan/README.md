# 🗺️ Roadmap & Master Implementation Plan — LMS Mediterranean Bali

> **Ruang lingkup (perombakan 23 Nov 2026):** sistem ini **khusus kampus Mediterranean Bali** — mahasiswa, instruktur/dosen, admin cabang/pusat, dan pihak kampus lainnya. **Onboarding staff (MEDI GROUP, PT Las Olas, E-Work, LSP, Mediterranean Corporate) tidak termasuk**: peran staff/trainer/atasan/admin unit, konteks course "Staff Training", dan M13 dibatalkan. Mahasiswa **tidak memasukkan kode apa pun**: course disediakan otomatis sesuai program studi (rombongan + paket matkul). Lihat D92–D97 di `doc/plan/DECISIONS.md`.
>
> Peran bawaan (tidak dapat dihapus/diganti nama; peran tambahan dibuat lewat UI): **Super Admin** (tim IT, kendali penuh sistem), **Admin Pusat** (`admin_central`; kendali akademik Mediterranean Bali: kurikulum, mata kuliah, materi, asesmen, kelas, penugasan dosen, pendaftaran mahasiswa di seluruh cabang), **Admin Cabang** (`admin_branch`; membuka kelas, jadwal, menugaskan dosen, mendaftarkan mahasiswa di cabangnya), **Instruktur** (`instructor`), **Mahasiswa** (`student`). Lihat D94–D97.


Panduan induk pengembangan **LMS Kampus Mediterranean Bali** (5 cabang, ±2.000 mahasiswa): pembelajaran akademik dari kurikulum, materi, tugas, quiz/ujian, hingga nilai dan progres.

**Sumber kebutuhan:**
1. `Project Audit & Phase 1 Planning.md` (PRD awal).
2. **Laporan Kajian Teknis LMS v2.2 (12 Nov 2026)** — ringkasan, pemetaan, dan kesenjangan ada di [`LAPORAN-V2.2.md`](./LAPORAN-V2.2.md). **Bila bertentangan, laporan v2.2 yang lebih baru berlaku** (D26).

## Prinsip
1. **Modular Monolith** (`app/Modules/`, `resources/js/modules/`), Laravel 13 + Inertia + React + TypeScript + Tailwind + shadcn (`base-nova`), MySQL; produksi: PHP 8.4, MySQL 8.4 LTS, Docker, Redis + Horizon, object storage S3.
2. **Satu domain: LMS akademik kampus**; **data, hak akses, dan laporan terpisah per organisasi dan cabang sejak hari pertama** (M2b).
3. **Role per konteks** (Spatie `teams`), RBAC `{modul}.{aksi}`, Super Admin guard, force-change-password.
4. **Clean Code, DRY, KISS, YAGNI, SOLID** — `.agents/architecture/`.
5. **Keselamatan data:** tidak ada penghapusan tanpa izin tertulis (termasuk cadangan lama); data via **Seeder, bukan tinker**; test di database `lms_test` — `doc/security/`.
6. **Mobile-first untuk halaman peserta**; builder & laporan admin desktop-first — `doc/ops/04-mobile-standards.md`.
7. **Dashboard dikerjakan paling akhir.** Fitur di luar cakupan/ditunda **tidak dikerjakan** sebelum MVP stabil.

## Milestone
| Milestone | File | Fokus | Modul MVP laporan | Status |
| :--- | :--- | :--- | :---: | :---: |
| **M0** | [`m0-bootstrap.md`](./m0-bootstrap.md) | Bootstrap arsitektur & fondasi | 1, 12 | ✅ |
| **M1** | [`m1-foundation.md`](./m1-foundation.md) | Auth, role, user, profil, reset password | 1, 3 | ✅ (login NIM/NIP, MFA, rate limit per akun → M12) |
| **M2** | [`m2-organization-academic.md`](./m2-organization-academic.md) | Organisasi akademik & periode | 2 | ✅ (cabang/isolasi → M2b) |
| **M2b** | [`m2b-org-branch-scope.md`](./m2b-org-branch-scope.md) | **Isolasi organisasi & cabang, role per konteks** | 1, 2, 12 | 🟡 **Tahap A ✅** (data terisolasi, cabang/cakupan, peran, audit); Tahap B (Spatie `teams`) menunggu persetujuan |
| **M3** | [`m3-course-class.md`](./m3-course-class.md) | Course & class | 4, 5 | ✅ |
| **M4** | [`m4-learning-content.md`](./m4-learning-content.md) | Konten pembelajaran + upload privat | 4 | ✅ (sisi pengelola) |
| **M4b** | [`m4b-course-template.md`](./m4b-course-template.md) | Template course pusat, materi lokal | 4 | ✅ Selesai |
| **M5** | [`m5-enrollment.md`](./m5-enrollment.md) | Enrollment, kode join, approval | 5 | ✅ Selesai |
| **M6** | [`m6-learning-activities.md`](./m6-learning-activities.md) | Tugas, quiz/ujian (serentak) | 6, 7 | ✅ Selesai (tugas, bank soal, quiz, attempt) |
| **M7** | [`m7-grading.md`](./m7-grading.md) | Nilai & gradebook, export Excel | 8, 12 | ✅ (ekspor Excel → M10) |
| **M8** | [`m8-progress.md`](./m8-progress.md) | Progress & riwayat | 8 | ✅ Selesai |
| **M9** | [`m9-communication.md`](./m9-communication.md) | Pengumuman, notifikasi, pengingat | 10 | 📋 |
| **M12** | [`m12-identity-import.md`](./m12-identity-import.md) | Login NIM/NIP, MFA, import Excel, approval akun | 1, 3 | 📋 |
| **M13** | [`m13-onboarding-staff.md`](./m13-onboarding-staff.md) | ~~Onboarding staff~~ | — | ❌ Dibatalkan (D92; arsip) |
| **M10** | [`m10-reporting.md`](./m10-reporting.md) | Laporan per cabang/unit/course | 11 | 📋 |
| **M11** | [`m11-dashboard-finalization.md`](./m11-dashboard-finalization.md) | Dashboard, mobile, finalisasi | 11 | 📋 (paling akhir) |
| **M14** | [`m14-infra-hardening.md`](./m14-infra-hardening.md) | Infrastruktur produksi, Redis/Horizon, S3, CI/CD, load test | — | 📋 (paralel; gerbang pilot) |

> Penomoran M12–M14 mengikuti urutan penambahan agar tidak mengubah nama file M0–M11 yang sudah ada; **urutan pengerjaan** ada di bawah.

## Urutan Pengerjaan yang Disarankan
```text
M0 ✅ → M1 ✅ → M2 ✅ → M3 ✅ → M4 ✅
   → M2b Tahap A ✅ (isolasi cabang)  [Tahap B: izin per konteks — menunggu persetujuan]
   → M12 (identitas, MFA, import) → M4b (template) → M5 (enrollment)
   → M6 (tugas & quiz) → M7 (nilai) → M8 (progress) → M9 (notifikasi)
   → M10 (laporan) → M11 (dashboard & finalisasi)
M14 (infrastruktur) berjalan paralel dan harus lulus sebelum pilot.
```
Alasan M2b lebih dulu: menambah `organization_id`/`branch_id` dan role per konteks ke tabel yang sudah ada (users/profil/class/course) jauh lebih murah **sebelum** ada enrollment, submission, dan nilai.

## Peta Modul (`app/Modules/`)
Ada: `Auth`, `Role`, `User`, `Profile`, `Audit`, `Health`, `Dashboard`, `Organization`, `Academic`, `Course`, `ClassRoom`, `Teaching`, `Learning`.
Cakupan (`app/Core/Scope`): `AccessScope`, `ScopeContext`, `HasAccessScope`, `ScopeGuard`.
Akan ada: `Enrollment`, `Assessment` (tugas, quiz), `Grading`, `Progress`, `Notification`, `Import`, `Reporting`.

## Ketergantungan
Modul tidak boleh saling mengakses internal; komunikasi lewat Service publik/Event/DTO, tanpa dependensi sirkular. Enrollment adalah gerbang akses Content & Assessment; Organisasi/Akademik mendahului Course/Class; M2b mendahului modul yang menyimpan data peserta.

## Struktur Sidebar Target (peran laporan)
| Grup | Super Admin | Admin Pusat | Admin Cabang | Instruktur | Mahasiswa |
| :--- | :--- | :--- | :--- | :--- | :--- |
| General | Dashboard | Dashboard | Dashboard | Dashboard | Beranda ("lanjutkan belajar") |
| Academic | Organization, Academic Period | Academic Period, Kurikulum | — | — | — |
| Learning | Courses & Template, Classes, Content | Courses & Template, Content, Bank Soal, Rombongan, Classes, Enrollments | Classes, Rombongan, Enrollments | Kelas Saya, Bank Soal | Course Saya, Nilai Saya |
| Communication | Pengumuman | Pengumuman | Pengumuman | Pengumuman | Pengumuman, Notifikasi |
| Reports | Laporan konsolidasi | Laporan seluruh cabang | Laporan cabang | Laporan kelas | — |
| System | Users, Import, Role & Permission, Audit Log | — | (Users/Import terbatas cabang, M12) | — | Profil |

## Lingkup MVP (12 modul) dan Ditunda
**Wajib saat go-live:** Identitas & Akses · Organisasi & Cabang · Pengguna & Import · Course & Konten · Kelas & Enrollment · Quiz & Asesmen · Tugas & Submission · Nilai & Progress · Pengumuman & Notifikasi · Laporan & Dashboard · Audit Log.
**Ditunda sampai MVP stabil:** versi/riwayat materi, SSO, notifikasi WhatsApp, analitik lanjutan, integrasi sistem lain.
**Di luar cakupan:** SIAKAD (KRS, transkrip resmi, keuangan, PMB), absensi/penggajian/kepegawaian, sertifikasi LSP, live class (cukup tautan Meet/Zoom), integrasi sistem lain (cukup impor Excel).

## Definition of Done (setiap milestone)
Test hijau · `pint`/`phpstan`/`tsc` lulus · checklist keamanan terpenuhi · seeder idempoten tersedia · tidak ada folder kosong/placeholder · tidak ada penghapusan tanpa izin · tabel inti membawa `organization_id`/`branch_id` + test akses negatif (setelah M2b) · halaman peserta mobile-first.

## Dokumen Terkait
- Penyelarasan laporan: [`LAPORAN-V2.2.md`](./LAPORAN-V2.2.md) · keputusan teknis: [`DECISIONS.md`](./DECISIONS.md).
- Operasional: [`../ops/`](../ops/) — `01` infrastruktur hybrid · `02` kapasitas & load test · `03` backup/monitoring/operasional · `04` mobile · `05` checklist go-live.
- Keamanan: [`../security/`](../security/) — `01` persyaratan · `02` threat model · `03` arsitektur · `04` checklist · `05` matriks role · `06` upload & storage · `07` integritas penilaian · `08` PDP & operasional.
- Aturan agen: `AGENTS.md`, `.agents/`.

## Alur Kerja Setiap Fitur
1. Baca PRD + laporan v2.2 (bagian terkait) + milestone ini + `doc/security/` + `doc/ops/` bila menyangkut performa/infrastruktur.
2. `php artisan make:module {Nama}` (bila modul baru) → migration (kolom `organization_id`/`branch_id` bila data inti) → Model/Enum → Service → FormRequest → Policy/scope → Controller → Route → Frontend.
3. Tambahkan permission ke `Module::abilities()` dan `RolePermissionSeeder`; buat/ubah **Seeder idempoten** (bukan tinker).
4. Tulis test (sukses, gagal, otorisasi, **akses negatif lintas cabang**) → `php artisan test`, `pint`, `phpstan`, `tsc`.
5. Jangan menghapus apa pun tanpa izin tertulis pengguna.
