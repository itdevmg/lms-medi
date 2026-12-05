# 📁 06 — FILE UPLOAD & STORAGE

Berlaku untuk thumbnail course, materi pembelajaran, lampiran assignment, dan file submission.

## 1. Klasifikasi Berkas
| Jenis | Disk | Akses | Contoh path |
| :--- | :--- | :--- | :--- |
| Thumbnail course | `local` (private) | Rute ber-auth: course Published untuk pengguna login, selain itu pemegang `course.view` | `courses/{id}/thumbnails/{uuid}.jpg` |
| Materi pembelajaran | `local` (private) | Auth + enrollment `active` / instructor class | `courses/{course_id}/materials/{uuid}.{ext}` |
| Lampiran assignment | `local` (private) | Auth + enrollment / instructor | `assignments/{id}/attachments/{uuid}.{ext}` |
| Submission peserta | `local` (private) | Pemilik + instructor class + permission grade | `assignments/{id}/submissions/{user_id}/{uuid}.{ext}` |

## 2. Aturan Upload
- Validasi di `FormRequest`: `file`, `mimes`/`mimetypes` (allow-list), `max` (KB), dan cek ekstensi ganda.
- Allow-list awal: `pdf, doc, docx, ppt, pptx, xls, xlsx, txt, zip` (dokumen), `jpg, jpeg, png, webp` (gambar), `mp4, webm` (video).
- Tolak: `php, phtml, phar, exe, sh, bat, js, html, svg` (kecuali disanitasi), dan arsip bersarang yang tidak diperlukan.
- Ukuran maksimal per jenis dikonfigurasi di `config/` (bukan hardcode di request).
- Nama berkas disimpan **acak (UUID)**; nama asli hanya metadata di database (di-escape saat ditampilkan).
- Sesuaikan `upload_max_filesize` dan `post_max_size` PHP; `PostTooLargeException` sudah ditangani menjadi pesan ramah.

## 3. Metadata (tabel `learning_materials` / `assignment_submissions`)
`disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `checksum_sha256` (opsional), `uploaded_by`, timestamps. Berkas di storage, metadata di database.

## 4. Akses & Pengunduhan
- Unduh/streaming melalui controller yang memanggil Policy (enrollment `active`, class instructor, pemilik submission), lalu `Storage::download`/`response()->file`.
- Alternatif: `Storage::temporaryUrl` (≤ 15 menit) untuk disk yang mendukung.
- Header: `Content-Disposition` sesuai, `X-Content-Type-Options: nosniff`.
- Video besar: pertimbangkan streaming/range request; jangan memuat seluruh berkas ke memori.

## 5. Siklus Hidup & Keselamatan Data
- Penghapusan materi/submission = soft delete record; **berkas fisik tidak dihapus tanpa izin pengguna**. Pembersihan berkas yatim dilakukan hanya setelah daftar path dikonfirmasi.
- Submission yang sudah dinilai tidak ditimpa: revisi membuat versi baru (riwayat tetap).
- Backup storage privat ikut dalam rencana backup (lihat `BackupDatabaseCommand` dan prosedur ops).
- Pemindaian malware (ClamAV) direkomendasikan sebelum produksi untuk upload peserta.

## 6. Test Minimum
- [ ] Student tanpa enrollment → 403 saat mengunduh materi.
- [ ] Student A tidak dapat mengunduh submission student B.
- [ ] Instructor class lain → 403.
- [ ] Ekstensi/MIME terlarang ditolak; ukuran berlebih ditolak.
- [ ] Nama berkas di storage tidak sama dengan nama asli.

## 7. Penyimpanan Produksi: Object Storage S3 (Laporan v2.2)
Sumber: Laporan Kajian Teknis LMS v2.2 (12 Nov 2026) — lihat `doc/plan/LAPORAN-V2.2.md`.
- **Disk produksi = S3 privat (Biznet Gio NEO Object Storage, Indonesia, tagihan Rupiah)** untuk materi, lampiran, submission, thumbnail, dan backup. **Tidak ada file pengguna di disk server aplikasi** — syarat agar dua server aplikasi dapat saling menggantikan. Kode memakai `Storage::disk(config('learning.disk'))`, sehingga perpindahan adalah konfigurasi `LEARNING_DISK=s3` + kredensial `.env` (M14), bukan penulisan ulang.
- **Presigned upload:** file besar langsung ke object storage (tidak melewati PHP); metadata disimpan setelah unggahan terverifikasi (ukuran/MIME/ekstensi diperiksa ulang di server).
- **Signed URL unduhan** berbatas waktu (≤ 15 menit), diterbitkan **setelah** pemeriksaan hak (enrollment/Policy). Bucket tidak pernah publik.
- **Batas ukuran default 10 MB** (saat ini `LEARNING_MAX_UPLOAD_KB=20480`; sesuaikan). **Kompresi gambar di browser** (maks ±1.600 px) sebelum upload tugas dari kamera.
- **Pertumbuhan & retensi:** file tugas ±190 GB/semester; **diarsipkan setelah 2 semester**. *Arsip = pemindahan ke kelas penyimpanan/lokasi lain; penghapusan fisik tetap hanya atas persetujuan tertulis.* Materi template pusat ±20–50 GB (stabil).
- **Versioning bucket** dan backup di akun/lokasi berbeda; uji restore terjadwal (`doc/ops/03`).
- Pemindaian malware (ClamAV) direkomendasikan sebelum produksi (D15).
