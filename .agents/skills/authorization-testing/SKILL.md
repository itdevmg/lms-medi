---
name: authorization-testing
description: >-
  Pola test otorisasi (permission, kepemilikan, class, enrollment) untuk mencegah IDOR di LMS.
  Panggil dengan '/authorization-testing' saat menulis test untuk rute/Policy baru.
---

# 🔐 Authorization Testing (`lms`)

Risiko terbesar LMS adalah akses lintas peran/kepemilikan (mahasiswa A melihat milik B, instructor membuka class lain, peserta tanpa enrollment membuka materi). **Setiap rute baru wajib punya test berikut.**

## Matriks minimum per endpoint
| Skenario | Harapan |
| :--- | :--- |
| Tamu (belum login) | redirect `/login` |
| Login tanpa permission | 403 |
| Permission ada, tetapi objek milik pengguna lain | 403 / 404 |
| Instructor class lain | 403 |
| Student tanpa enrollment `active` | 403 |
| **Pengguna cabang/unit A membuka ID cabang/unit B** (M2b: global scope → **404**) | 404 |
| Peran pusat mengakses lintas cabang | 200 **dan** tercatat di `activity_logs` |
| Pemilik / pihak berhak | 200 / redirect sukses |
| Super Admin | 200 (melewati Gate) |
| Input tidak valid | error validasi, data tidak berubah |
| Aksi sukses | tercatat di `activity_logs` (bila data penting/nilai/permission) |

## Pola
```php
beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
});

it('forbids a student from reading another student submission', function (): void {
    [$owner, $other] = [makeUser('student'), makeUser('student')];
    $submission = Submission::factory()->for($owner)->create();

    $this->actingAs($other)->get("/learn/submissions/{$submission->id}")->assertForbidden();
});
```
- Buat helper `makeUser(role, attrs)` di test (sudah ada di `UserManagementTest`; pindahkan ke `tests/Pest.php` bila dipakai >2 file — DRY).
- Gunakan factory (`Database/Factories` modul) untuk data uji; **bukan** tinker.
- Props Inertia: periksa tidak memuat data milik orang lain atau kunci jawaban (`assertInertia(... missing(...))`).
- Test berjalan di database `lms_test` (dijaga `tests/TestCase.php`).

## Checklist
- [ ] 403 tanpa permission untuk setiap rute mutasi dan baca.
- [ ] Policy diuji lintas peran dan lintas kepemilikan.
- [ ] Skenario "ID dimanipulasi" (ganti `{id}` ke milik orang lain).
- [ ] Super Admin terakhir/privilege escalation (khusus modul User/Role).
