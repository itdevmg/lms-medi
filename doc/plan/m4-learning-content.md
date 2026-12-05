# M4 (Phase 4): Learning Content

> **Catatan arsip (Des 2026, D92–D100):** istilah staff/trainer/supervisor, konteks "Staff Training", dan `admin_unit` di dokumen ini sudah tidak berlaku; peran aktif: Super Admin, Admin Pusat, Admin Cabang, Instruktur, Mahasiswa.

**Status:** ✅ Selesai sisi pengelola (kode, migration, seeder, 136 test hijau). Akses peserta (enrollment aktif) menunggu M5. Belum diuji manual di browser.

## 1. Tujuan
Course → Module → Lesson → Learning Material dengan upload berkas privat.

## 2. Ruang Lingkup / Modul
- `Learning`: module, lesson, material (rich text, PDF, video, dokumen, link, attachment)
- Reorder, publish/unpublish, preview

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- `modules`
- `lessons`
- `learning_materials` (tipe, path/url, metadata berkas, urutan, status)

## 4. Permission
- `learning.*`

## 5. Skenario Test Minimum
- [ ] Material hanya terbuka untuk enrollment active
- [ ] Rich text disanitasi
- [ ] Upload: MIME/ukuran/nama acak, disk private
- [ ] Urutan tersimpan konsisten
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- `LearningContentSeeder` (contoh modul & lesson tanpa berkas biner)
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Hasil Implementasi
- **Modul `Learning`** (`learning.view`, `learning.manage`, `learning.manage_all`): modul → lesson → materi di bawah course. Rute `/learning/courses/{course}` (kerangka), `/learning/lessons/{id}`, `/learning/materials/{id}` (+ `/download`), aksi kelola, dan `POST /learning/{modules|lessons|materials}/{id}/move|publish`.
- **Otorisasi (Anti-IDOR):** `CourseContentPolicy` (didaftarkan lewat `Module::policies()` pada model `Course`): `manageContent` = punya `learning.manage` DAN mengampu class course itu (atau `learning.manage_all`); Super Admin lolos. Setiap aksi memeriksa course pemilik item (`ContentController`), bukan hanya ID di URL. Instructor lain, Student, dan Staff mendapat 403. Instructor menerima `learning.view` + `learning.manage` secara default.
- **Peserta:** `viewContent` saat ini sama dengan `manageContent`; syarat "enrollment aktif" ditambahkan di M5. `OutlineService` sudah menyaring rantai terbit (modul → lesson → materi) bagi pembaca non-pengelola dan menolak (404) item yang belum terbit.
- **Tipe materi:** teks (Tiptap, toolbar buatan sendiri, dimuat lazy), PDF, dokumen, lampiran, tautan eksternal (https), video (tautan embed dari YouTube/Vimeo/Drive; `VideoEmbed` menghitung URL embed di server).
- **Keamanan konten:** HTML disanitasi allow-list di server (`HtmlSanitizer`, HTMLPurifier; tanpa skrip/event/gaya/iframe/gambar, hanya tautan https); isi teks tidak ikut ke audit log (hanya panjangnya). Unggahan: ekstensi dan MIME allow-list (`config/learning.php`), ukuran maksimal, nama acak di disk privat `courses/{id}/materials/`, nama asli hanya metadata, unduhan lewat controller ber-otorisasi dengan `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`; PDF inline, lainnya attachment. Tipe materi tidak dapat diubah setelah dibuat.
- **Tidak ada penghapusan fisik:** hapus = soft delete; berkas lama tetap di storage saat diganti atau materi dihapus (pembersihan hanya atas izin tertulis). Modul yang masih punya lesson dan lesson yang masih punya materi tidak bisa dihapus.
- **Urutan:** `position` ditetapkan sistem (tambah di akhir) dan diubah lewat tombol naik/turun (menukar dengan tetangga); satu `ItemOrderController` + `ContentRegistry` melayani ketiga level.
- **Thumbnail course** (ditunda dari M3): kolom `courses.thumbnail_path`, unggah JPG/PNG/WEBP maks 2 MB ke disk privat, dilayani lewat `/admin/courses/{id}/thumbnail` (course Published untuk pengguna login; selain itu pemegang `course.view`).
- **Seeder:** `LearningContentSeeder` (2 modul, 3 lesson, 5 materi tanpa berkas biner; satu modul draf), idempoten.
- **Dependensi baru:** `ezyang/htmlpurifier` ^4.19; `@tiptap/{react,pm,starter-kit,extension-table}` dikunci di 3.33.1.

## 9. Detail Rancangan
**Aturan bisnis**
- Struktur: Course → Module → Lesson → Learning Material; urutan (`position`) dapat diatur dan konsisten.
- Tipe material (enum `MaterialType`): rich_text, pdf, video, document, external_link, attachment.
- Publish/unpublish di level module/lesson/material; peserta hanya melihat yang published.
- Akses material = enrollment `active` pada class course tersebut, atau instructor class / permission `learning.manage`.
- Rich text (D8a): Tiptap + toolbar buatan sendiri, HTML disanitasi allow-list di server; tautan eksternal hanya `https`.

**Kolom inti**: `modules(course_id,title,position,is_published)`, `lessons(module_id,title,position,is_published)`, `learning_materials(lesson_id,type,title,body,url,disk,path,original_name,mime_type,size_bytes,position,is_published)`.

**Rute/halaman**: `/admin/courses/{course}/modules|lessons|materials` · `/learn/{class}/lessons/{lesson}` (peserta) · `GET /materials/{material}/download` (cek Policy).

**Service**: `ModuleService`, `LessonService`, `MaterialService` (`store`, `reorder`, `publish`), `MaterialAccessPolicy`.

**Menu**: Learning → Content (Instructor/Super Admin); My Learning (Student/Staff).

> Detail berkas: `06-FILE-UPLOAD-STORAGE.md`.

## 10. Penyesuaian Laporan Kajian v2.2
- Penyimpanan berkas pindah dari disk lokal privat ke **NEO Object Storage (S3)** dengan **presigned upload** dan signed URL (M14); batas unggah default **10 MB** (saat ini 20 MB) dan kompresi gambar di klien.
- Struktur Course → Module → Lesson → Material adalah superset dari "Course → Lesson → blok konten" laporan. **Template pusat** dan **materi lokal** → **M4b**. Versi/riwayat materi **ditunda** (D40).
- Video: YouTube unlisted/streaming; tidak pernah dari server aplikasi (selaras D25).

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
