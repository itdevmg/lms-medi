---
name: seeder-workflow
description: >-
  Cara membuat dan menjalankan data awal/contoh/uji lewat Seeder idempoten (tanpa tinker, tanpa SQL manual).
  Panggil dengan '/seeder-workflow' saat butuh data awal, permission baru, atau data demo.
---

# 🌱 Seeder Workflow (`lms`)

**Data hanya lewat Seeder.** Dilarang `php artisan tinker`, SQL manual, atau `migrate:fresh`/`db:wipe` untuk mengisi data.

## Aturan
1. **Idempoten:** gunakan `updateOrCreate`/`firstOrCreate` dengan kunci alami (email, kode, slug). Menjalankan dua kali tidak menggandakan data.
2. **Tidak menghapus** data apa pun; hanya menambah/memperbarui. Jangan `truncate`/`delete`.
3. **Transaksi** (`DB::transaction`) untuk seeder multi-tabel.
4. **Tanpa secret asli:** kredensial dari `config('seeding.*')` ← `.env`. Password demo hanya di lingkungan `local`.
5. **Terpisah menurut tujuan:**
   - *Referensi/produksi-aman* (permission, role, kategori): boleh di semua lingkungan.
   - *Demo/uji* (kursus contoh, peserta contoh): hanya `local`/`staging`; guard dengan `app()->environment(['local','staging'])`.
6. Seeder per modul diletakkan di `database/seeders/` dan dipanggil dari `DatabaseSeeder` (atau dijalankan satuan).
7. Permission baru: cukup tambah di `Module::abilities()`, lalu jalankan `RolePermissionSeeder` (hanya menambah, tidak mencabut kustomisasi UI). Izin default role di `defaultsFor()`.

## Menjalankan
```
php artisan db:seed --class=NamaSeeder
```
Konfirmasi dulu ke pengguna sebelum menjalankan seeder pada database yang berisi data nyata.

## Contoh pola
```php
public function run(): void
{
    DB::transaction(function (): void {
        foreach (self::ROWS as $row) {
            CourseCategory::updateOrCreate(['slug' => $row['slug']], ['name' => $row['name']]);
        }
    });
}
```

## Test
```php
it('is idempotent', function (): void {
    $this->seed(CourseCategorySeeder::class);
    $this->seed(CourseCategorySeeder::class);
    expect(CourseCategory::count())->toBe(count(CourseCategorySeeder::ROWS));
});
```
Test berjalan di `lms_test`, bukan `lms`.
