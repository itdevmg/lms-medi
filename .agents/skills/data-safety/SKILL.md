---
name: data-safety
description: >-
  Protokol perlindungan data pengguna puluhan ribu dan pencegahan penghapusan berkas/database tanpa izin.
  Panggil skill ini dengan '/data-safety' atau aktifkan saat melakukan refactoring, penghapusan file, atau migrasi database.
---

# 🛑 Data Safety & Destruction Prevention Protocol (`lms`)

Panduan kepatuhan mutlak untuk melindungi puluhan ribu data pengguna dan mencegah hilangnya data atau berkas secara tidak sengaja.

---

## 1. Aturan Larangan Hapus Sepihak (Zero Unauthorized Destruction)
1. **Dilarang Menghapus Database / Tabel:**
   - Jangan pernah menjalankan `migrate:fresh`, `migrate:reset`, `db:wipe`, `DROP TABLE`, atau `TRUNCATE`.
   - **Wajib Izin Pengguna:** Sebelum menjalankan perintah destruktif apa pun pada database, jelaskan dampaknya dan mintalah konfirmasi eksplisit dari pengguna di chat.
2. **Dilarang Menghapus Berkas Tanpa Konfirmasi:**
   - Jangan menghapus file kode, migrasi, konfigurasi, atau berkas upload pengguna tanpa menginformasikan path file dan alasan penghapusan kepada pengguna terlebih dahulu.

---

## 2. Data Hanya Lewat Seeder
- Gunakan Seeder idempoten + `php artisan db:seed --class=...`. Dilarang `tinker` dan SQL manual untuk data.

---

## 3. Prosedur Refactoring Aman
1. **Backup Sebelum Perubahan Struktural:** Pastikan struktur data sebelumnya memiliki cadangan atau dapat di-*rollback*.
2. **Soft Deletes:** Gunakan fitur `SoftDeletes` pada model Eloquent untuk seluruh entitas organisasi, course, dan pengguna (`deleted_at`), bukan penghapusan fisik permanen (*hard delete*).
3. **Database Transactions:** Gunakan `DB::transaction()` untuk setiap mutasi data yang melibatkan lebih dari satu tabel. Rollback otomatis jika ada error.

---

## 4. Checklist Keselamatan
- [ ] Apakah perintah ini berpotensi menghapus data pengguna? Jika ya, STOP dan tanyakan ke pengguna.
- [ ] Apakah data dibuat lewat Seeder (bukan tinker)?
- [ ] Apakah tabel menggunakan Soft Deletes?
- [ ] Apakah operasi mutasi data dibungkus dalam `DB::transaction`?
- [ ] Apakah file yang akan dihapus telah dikonfirmasikan ke pengguna?
