---
trigger: always_on
---

# 🛑 Aturan Keselamatan Data & Larangan Penghapusan Tanpa Izin (`lms`)

File aturan ini mengikat seluruh AI Agent yang berinteraksi dengan repositori `lms`. Aplikasi ini mengelola puluhan ribu data pengguna aktif, enrollment, nilai, dan hasil evaluasi sensitif.

---

## 1. Larangan Mutlak Penghapusan Database (Zero Unauthorized DB Wipe)

1. **DILARANG KERAS** mengeksekusi perintah penghapusan, pengosongan, atau reset database berikut secara sepihak:
   - `php artisan migrate:fresh`
   - `php artisan migrate:reset`
   - `php artisan db:wipe`
   - Query SQL: `DROP DATABASE`, `DROP TABLE`, `TRUNCATE`, atau `DELETE FROM ...` tanpa klausul filter spesifik.
2. **Prosedur Wajib Sebelum Eksekusi Database Destruktif:**
   - AI Agent **WAJIB** memberikan peringatan tertulis kepada pengguna di jendela chat mengenai dampak data yang akan hilang.
   - AI Agent **WAJIB** menunggu konfirmasi tertulis eksplisit ("Ya, silakan hapus" atau sejenisnya) dari pengguna sebelum mengeksekusi perintah tersebut.

---

## 2. Larangan Penghapusan Berkas Program & Aset (Safe File Handling)

1. **DILARANG** menghapus berkas kode program (`app/`, `resources/`, `routes/`, `database/migrations/`, `config/`), berkas storage pengguna, atau file environment (`.env`) tanpa persetujuan pengguna.
2. Jika ada berkas yang memang perlu dibersihkan/dihapus (misal refactoring atau duplikasi):
   - AI Agent wajib menginformasikan daftar path berkas yang akan dihapus beserta alasannya.
   - Dilarang menggunakan perintah rekursif berbahaya seperti `rmdir /s /q` atau `Remove-Item -Recurse` pada direktori root atau direktori data penting tanpa verifikasi.

---

## 3. Data Hanya Lewat Seeder (Tanpa Tinker)

1. Data awal/uji dibuat lewat **Seeder idempoten** (`updateOrCreate`/`firstOrCreate`), dijalankan dengan `php artisan db:seed --class=...`.
2. **DILARANG** memakai `php artisan tinker` atau SQL manual untuk mengisi/mengubah data.
3. Seeder tidak boleh menghapus data dan tidak memuat secret asli.

---

## 4. Protokol Manipulasi Data Massal

1. Seluruh operasi manipulasi data (migrasi, seeding, update massal) wajib dibungkus dalam transaksi database (`DB::transaction`).
2. Jika terjadi kegagalan atau exception, transaksi wajib di-*rollback* secara otomatis untuk mencegah inkonsistensi data.
3. Seluruh penghapusan entitas pengguna, course, atau organisasi wajib memanfaatkan fitur *Soft Delete* (`deleted_at`), bukan penghapusan fisik permanen (*hard delete*), guna menjaga integritas riwayat relasi.
