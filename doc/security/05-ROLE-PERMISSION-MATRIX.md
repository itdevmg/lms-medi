# 🔑 05 — ROLE & PERMISSION MATRIX

Permission berformat `{modul}.{aksi}`, didaftarkan otomatis dari `Module::abilities()` dan disinkronkan oleh `RolePermissionSeeder` (hanya **menambah**, tidak mencabut kustomisasi dari UI). Super Admin melewati semua pengecekan lewat `Gate::before`.

## 1. Role Bawaan (`BuiltInRole`)
Sistem khusus LMS kampus Mediterranean Bali (D92–D97). Ada **5 role bawaan**; role tambahan dibuat lewat UI.

**Student** dan **Instructor** punya **profil terpisah** (`student_profiles` untuk NIM/prodi; `instructor_profiles` untuk NIP dosen, terikat ke **organisasi** (bukan satu cabang) (`instructor_profiles`, sebelumnya `staff_profiles`)); tabel `users` tetap hanya identitas dan kredensial.
| Role | Nama | Dapat dihapus/diganti nama | Keterangan |
| :--- | :--- | :---: | :--- |
| `super_admin` | Super Admin | ❌ | **Administrator sistem** (dipegang tim IT): seluruh izin, termasuk role & permission, pengguna, struktur organisasi/cabang, dan cakupan; hanya Super Admin yang boleh memberi/mengubah role ini; minimal 1 akun |
| `admin_central` | Admin Pusat | ❌ | **Pemegang kendali akademik Mediterranean Bali** (seluruh cabang pada organisasinya, via `user_scopes` tanpa cabang): kurikulum, mata kuliah, materi (video/PDF/presentasi), asesmen (pilihan ganda, tugas unggah dokumen/video), rombongan, class, penugasan dosen, pendaftaran mahasiswa. **Bukan** pengelola sistem |
| `admin_branch` | Admin Cabang | ❌ | Membuka class, menugaskan dosen, mendaftarkan mahasiswa pada **cabangnya**; data dibatasi cakupan |
| `instructor` | Instructor / Dosen | ❌ | Mengelola class yang ditugaskan: materi lokal, tugas, quiz, penilaian |
| `student` | Student / Mahasiswa | ❌ | Course dari rombongannya; data miliknya |

Role kustom boleh dibuat (nama huruf kecil + underscore, tidak boleh sama dengan role bawaan).

## 2. Matriks Default (✅ = di-seed; ◐ = dibatasi cakupan cabang / class yang diampu / milik sendiri; — = tidak ada)
| Permission | super_admin | admin_central | admin_branch | instructor | student |
| :--- | :---: | :---: | :---: | :---: | :---: |
| `dashboard.view` | ✅ | ✅ | ✅ | ✅ | ✅ |
| `role.*`, `user.*` | ✅ | — | — | — | — |
| `organization.view` | ✅ | ✅ | ✅ | — | — |
| `organization.create/update/delete/scope/cross_branch` | ✅ | — | — | — | — |
| `academic.view` | ✅ | ✅ | ✅ | — | — |
| `academic.create/update/delete` | ✅ | ✅ | — | — | — |
| `curriculum.view` | ✅ | ✅ | ✅ | — | — |
| `curriculum.create/delete` | ✅ | ✅ | — | — | — |
| `course.view` | ✅ | ✅ | ✅ | — | — |
| `course.create/update/delete/publish/template` | ✅ | ✅ | — | — | — |
| `learning.view` | ✅ | ✅ | ✅ | ◐ | ◐ (enrollment aktif) |
| `learning.manage` | ✅ | ✅ | — | ◐ (class yang diampu; materi lokal) | — |
| `learning.manage_all` (materi inti semua course) | ✅ | ✅ | — | — | — |
| `class.view` | ✅ | ✅ | ◐ | — | — |
| `class.create/update/delete` | ✅ | ✅ | ◐ | — | — |
| `class.manage_all` | ✅ | ✅ | — | — | — |
| `teaching.view` | ✅ | — | — | ✅ | — |
| `cohort.view/create/update/delete/provision` | ✅ | ✅ | ◐ | — | — |
| `enrollment.view/create/update` | ✅ | ✅ | ◐ | ◐ (view + ubah status, class yang diampu) | — |
| `question.*` (bank soal) | ✅ | ✅ | — | ◐ (course yang diampu) | — |
| `quiz.*` | ✅ | ✅ | ◐ | ◐ | — |
| `assignment.*` | ✅ | ✅ | ◐ | ◐ | — |
| `submission.review`, `attempt.review` | ✅ | ✅ | ◐ | ◐ | — |
| `grading.view` | ✅ | ✅ | ◐ (hanya lihat) | ◐ | — |
| `grading.manage` (menilai, bobot, terbit) | ✅ | — | — | ◐ (class yang diampu) | — |
| `progress.view` | ✅ | ✅ | ◐ | ◐ | — |
| `learner.view`, `submission.view/create`, `attempt.view/take` | ✅ | — | — | — | ◐ (enrollment aktif) |
| `mygrade.view`, `myprogress.view` | ✅ | — | — | — | ◐ (sendiri) |
| `announcement.*`, `reports.view` | ✅ | (M9/M10) | (M9/M10) | (M9/M10) | (M9) |

> Matriks ini adalah **target**. Setiap modul menambahkan permission-nya sendiri ke `Module::abilities()` dan memperbarui `RolePermissionSeeder::defaultsFor()` pada milestone terkait. Permission **bukan satu-satunya penentu**: Policy kepemilikan tetap diperiksa (tanda ◐).

## 3. Aturan Penetapan Role
- Hanya Super Admin yang dapat memberi, mengubah, atau menghapus role `super_admin` (`assertCanGrant`/`assertCanTouch`).
- Super Admin terakhir tidak dapat dihapus atau diturunkan.
- Mengubah role/password menutup semua sesi pengguna tersebut.
- Pengguna tidak dapat menghapus akunnya sendiri.
- Perubahan role, permission, dan akun dicatat di `activity_logs`.
- Role yang masih dipakai pengguna tidak dapat dihapus tanpa penanganan relasi.

## 4. Pengujian Wajib
- Setiap permission baru punya test "tanpa permission → 403".
- Setiap Policy punya test lintas peran dan lintas kepemilikan.
- Test seeder: dijalankan dua kali tidak menggandakan data maupun mencabut kustomisasi.

## 5. Cakupan Data per Peran
Cakupan data = pasangan (organisasi, cabang) dari `user_scopes` (+ profil mahasiswa/dosen); **deny-by-default**; setiap akses lintas cabang oleh peran pusat tercatat di audit (D59). Peran per konteks lewat Spatie `teams` ditunda (D58).

| Peran | Cakupan data | Cara cakupan ditetapkan |
| :--- | :--- | :--- |
| `super_admin` | Seluruh organisasi; akses lintas cabang tercatat di audit | Peran pusat (tanpa pembatasan) |
| `admin_central` | **Seluruh cabang pada Mediterranean Bali** (organisasi sendiri saja; organisasi lain tidak terlihat) | `user_scopes` dengan `branch_id` kosong |
| `admin_branch` | Satu cabang | `user_scopes` (organisasi + cabang) |
| `instructor` | Terikat ke organisasi; dapat mengajar di beberapa cabang. Hanya class yang ditugaskan kepadanya yang dapat dikelola | Profil dosen (organisasi, tanpa cabang) + penugasan class |
| `student` | Data dirinya sendiri | Profil mahasiswa + enrollment |

> Pembuatan akun dosen/mahasiswa oleh Admin Pusat dan Admin Cabang (dalam cakupannya) direncanakan bersama M12 (import & aktivasi akun); saat ini `user.*` hanya Super Admin.
