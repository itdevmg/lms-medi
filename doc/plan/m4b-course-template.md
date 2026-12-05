# M4b: Template Course Pusat ("konten bersama, kelas terpisah")

**Status:** ✅ Selesai (kode, migration, seeder, 178 test hijau). Belum diuji manual di browser. Akses peserta (materi inti + materi lokal kelasnya) menunggu M5.

## 1. Tujuan
Menghindari lima salinan materi yang perlahan berbeda isi: kurikulum disusun **sekali di pusat** sebagai template, lalu tiap cabang membuat **kelas** yang memakai template tersebut (Laporan v2.2 §3.4). Dosen cabang boleh menambah materi lokal; perbaikan materi inti cukup dilakukan sekali di pusat.

## 2. Ruang Lingkup
- Course ditandai **template pusat** (dimiliki organisasi/pusat, dikelola Super Admin/peran pusat).
- Kelas cabang memilih course template (class sudah mengacu `course_id`; M3).
- **Materi lokal** per kelas/cabang (tambahan) terpisah dari materi inti — tidak mengubah template.
- Perubahan template berlaku untuk semua kelas pemakai; riwayat penilaian/progress tidak terganggu.
- **Ditunda (D40):** versi/riwayat materi (snapshot per versi); sampai saat itu, perubahan template langsung terlihat peserta — dokumentasikan agar admin sadar.

## 3. Tabel (konseptual)
- `courses.is_template` (atau `courses.owner_scope`), `courses.organization_id`/`branch_id` (M2b).
- Materi lokal: `learning_materials.class_id` nullable (null = materi inti course) **atau** `class_extra_materials` — pilih setelah validasi relasi (hindari menggandakan struktur lesson).

## 4. Permission
- `course.template` (kelola template pusat), memakai `learning.manage_all` untuk pusat; dosen cabang: `learning.manage` terbatas pada materi lokal kelas yang diampu.

## 5. Skenario Test Minimum
- [x] Dosen cabang tidak dapat mengubah materi inti template (403); dapat menambah, mengubah, menerbitkan, dan menghapus materi lokal pada kelasnya.
- [x] Pengampu kelas A tidak dapat melihat (404) atau menambah/mengubah (403) materi lokal kelas B; pengelola pusat melihat semuanya.
- [x] Perbaikan template tampil di semua kelas pemakai; satu baris materi inti, tanpa duplikasi data.
- [ ] Peserta hanya melihat materi inti + materi lokal kelasnya → M5 (pembatasan sudah tersedia lewat parameter `classIds` di `OutlineService`, tinggal diisi dari enrollment).

## 6. Seeder
- `CourseSeeder`: IF101 ditandai template pusat; `ClassSeeder`: kelas dari template yang sama di dua cabang (Denpasar & Ubud, masing-masing dengan instructor cabangnya); `LearningContentSeeder`: satu materi lokal per kelas; idempoten.

## 7. Keamanan
Policy per konteks (inti vs lokal); audit perubahan template (berdampak ke banyak kelas).

## 8. Hasil Implementasi
- **Skema (additive):** `courses.is_template` (boolean, indeks) dan `learning_materials.class_id` (nullable, FK `classes`; **null = materi inti**, terisi = materi lokal milik satu class).
- **Penandaan template:** hanya pemegang `course.template` (izin baru) yang dapat menandai/melepas; template harus course pusat (tanpa cabang). Perubahan tanda tercatat di audit (`course.updated`, karena memengaruhi banyak kelas). Daftar course punya badge "Template" dan filter.
- **Otorisasi dua jalur (`CourseContentPolicy`):**
  - `manageCore` — struktur (modul, lesson) dan **materi inti**. Pada template: hanya `course.template` atau `learning.manage_all` (dan Super Admin). Pada course biasa: seperti sebelumnya (pengampu course).
  - `manageLocalContent` — materi **lokal**: pengampu class itu (atau `learning.manage_all`). Class harus milik course tersebut.
  - Dosen cabang pada template: inti = baca saja (403 saat mengubah), lokal = penuh pada kelasnya.
- **Visibilitas:** materi inti selalu terlihat; materi lokal hanya dari class yang boleh dilihat pengguna (`ContentVisibility`: `learning.manage_all` → semua; pengampu → class yang diampu; peserta → class tempat ia ter-enroll, M5). Materi lokal kelas lain → 404 (lihat, unduh), tidak ikut dihitung di outline.
- **Aturan class:** course milik satu cabang hanya dipakai kelas cabang itu; template/course pusat (tanpa cabang) dipakai semua cabang pada organisasinya (sudah ditegakkan global scope + `ClassRoomService`).
- **Immutable:** `class_id` materi tidak dapat diubah setelah dibuat; tipe materi tetap immutable.
- **UI:** field "Template pusat" pada form course (hanya pemegang izin, hanya bila tanpa cabang); form materi memilih **lingkup** (inti / lokal: kelas); daftar lesson menandai materi lokal dengan badge kelas dan hanya menampilkan kontrol ubah bila `can_edit`; tombol "Tambah Materi" muncul bila pengguna dapat menambah inti atau lokal.
- **Catatan:** versi/riwayat materi tetap **ditunda (D40)** — perbaikan template langsung terlihat semua kelas pemakai. Admin perlu menyadari ini sebelum mengubah template yang sedang dipakai.
- **Perbaikan terkait:** filter organisasi pada daftar course sebelumnya diabaikan server (kunci filter belum didaftarkan); kini berfungsi.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
