---
trigger: always_on
---

# Coding Standards & Guidelines (`lms`)

File aturan ini secara otomatis dibaca dan dipatuhi oleh AI Agent saat bekerja pada repositori ini.

---

## Aturan Utama

1. **Clean Code, DRY & Pemisahan Logika Murni (Zero UI in Logic):**
    - Dilarang menduplikasi kode atau query logic (DRY).
    - Gunakan Service Layer (`app/Modules/{Module}/Services/`) untuk transaksi database dan operasi bisnis.
    - Controller hanya bertugas menangani input/output HTTP (Skinny Controller < 80 baris).
    - **Zero UI/Design in Business Logic:** Dilarang keras menyelipkan elemen visual (class CSS, tag HTML, icon, animasi/motion, warna) di dalam Model, Service, Action, Job, atau Database migration.
    - **Nol UI di logika murni:** tidak ada nama icon, className, warna, atau variant tampilan di Model/Service/Enum/Module/Policy. Pemetaan tampilan (icon menu, badge status) ada di frontend, satu tempat per konsep, dipakai ulang (DRY).
    - Seluruh perhitungan bisnis (nilai akhir, bobot, progress, kelulusan) adalah otoritas backend Service murni. Jangan percayakan kalkulasi kritis hanya pada frontend.

2. **Format Response & Timestamp:**
    - Seluruh timestamp publik harus dikembalikan dalam format ISO-8601 UTC string.
    - Seluruh URL gambar publik harus menggunakan URL yang dapat diakses frontend (gunakan helper `asset()`).

3. **Testing & Database:**
    - Default database untuk aplikasi adalah **MySQL**. Test berjalan di MySQL `lms_test` (bukan `lms`); jangan gunakan SQLite untuk modul bisnis.
    - `tests/TestCase.php` menolak database yang tidak berakhiran `_test` (RefreshDatabase mengosongkan tabel).
    - Jangan Gunakan Tinker Gunakan Seeders saja
