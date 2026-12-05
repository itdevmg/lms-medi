---
trigger: always_on
---

# Aturan Test Otorisasi (`lms`)

1. Setiap rute baru wajib punya test: tamu → redirect login, tanpa permission → 403, objek milik orang lain → 403/404, pihak berhak → sukses.
2. Instructor hanya class yang ditugaskan; Student hanya data dan enrollment `active` miliknya.
3. Props Inertia/JSON tidak boleh memuat data orang lain atau kunci jawaban selama attempt.
4. Test berjalan di MySQL `lms_test` (dijaga `tests/TestCase.php`), data uji dari factory/seeder, **bukan tinker**.
5. Setelah M2b: **test akses negatif lintas cabang/unit** wajib untuk setiap modul inti dan dijalankan di CI.
6. Pola dan checklist lengkap: skill `authorization-testing`. Tidak ada milestone yang selesai tanpa test otorisasi.
