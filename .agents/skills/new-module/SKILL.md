---
name: new-module
description: >-
  Langkah baku membuat modul LMS baru (backend modular + frontend Inertia React) dengan keamanan, permission, seeder, dan test.
  Panggil dengan '/new-module' sebelum membuat modul/milestone baru (Organization, Course, Enrollment, dst.).
---

# 🧩 New Module Workflow (`lms`)

Ikuti urutan ini agar setiap modul konsisten, aman, dan tidak menduplikasi kode. Rujuk `AGENTS.md`, `.agents/architecture/`, `doc/plan/{milestone}.md`, dan `doc/security/`.

## 0. Sebelum mulai
- [ ] Baca `doc/plan/LAPORAN-V2.2.md` (modul MVP, peran, kesenjangan) selain milestone terkait; laporan v2.2 berlaku bila bertentangan dengan PRD.
- [ ] Baca milestone terkait di `doc/plan/` dan bagian PRD yang relevan. Validasi relasi tabel (rancangan di plan masih konseptual).
- [ ] Tentukan tipe modul (matriks `AGENTS.md` §1): Domain CRUD / Flow / Aggregator / Utility. Hapus (jangan buat) folder yang tidak dipakai.
- [ ] Cek `php artisan module:list`; hindari tumpang tindih dengan modul yang ada.

## 1. Scaffold
`php artisan make:module {Nama} --group={Grup}` menghasilkan **hanya berkas berisi kode aktif**: `Module.php`, `Routes/web.php`, `Http/Controllers/{Nama}Controller.php`, `Services/{Nama}Service.php`, serta `pages/Index.tsx` dan `types/index.ts` di frontend. Folder lain dibuat **saat dibutuhkan**.

## 2a. Entitas master sederhana? Pakai kerangka CRUD
Untuk entitas CRUD murni (kode/nama/relasi), jangan menulis ulang: extend `App\Core\Crud\CrudService` (isi konstanta `LOG_NAME`, `ENTITY`, `SEARCHABLE`, `SORTABLE`, `FILTERABLE`, `WITH`, method `model()` dan `present()`; aturan bisnis di `guardSave()`/`guardDelete()`), extend `CrudController`, daftarkan rute dengan `CrudRoutes::register()`. Frontend: `ResourceIndex`, `ResourceForm`, `CrudRowActions`, `SectionTabs`. Contoh acuan: modul `Organization` dan `Academic`. Tulis service/controller manual hanya bila alurnya bukan CRUD biasa.

## 2. Backend (urutan)
1. **Migration** di `Database/Migrations/` (FK, unique, index; `softDeletes()` untuk entitas domain). Skema hanya lewat migration.
2. **Enum** di `Enums/` untuk status/tipe (tanpa magic string). Enum steril dari UI.
3. **Kolom isolasi (M2b Tahap A tersedia):** tabel data inti membawa `organization_id` (+ `branch_id` bila relevan, FK ke `organizations`/`branches`) dengan indeks komposit berawalan kolom itu. Di model: `use App\Core\Scope\HasAccessScope;` + `organization_id`/`branch_id` di `#[Fillable]` (global scope + relasi `organization()`/`branch()`). Di Service: turunkan organisasi dari induk (jangan dari input), panggil `ScopeGuard::check($org, $branch)` di `guardSave`, dan batasi pilihan (mis. instructor) lewat cakupan. FormRequest cabang opsional: trait `NullableBranchInput`. Cache/laporan memakai key yang menyertakan organisasi/cabang.
3b. **Model** di `Models/` (`#[Fillable]` eksplisit, relasi, casts, `SoftDeletes`; logika entity seperti `isPublished()`).
4. **FormRequest** di `Http/Requests/` (validasi saja).
5. **Service** di `Services/` (use case, `DB::transaction`, audit via `ActivityLogger`, kalkulasi). Query = tanpa side-effect (CQS).
6. **Policy** di `Policies/` untuk kepemilikan/kelas/enrollment (Anti-IDOR).
6b. **Hak ubah bertingkat (contoh M4b):** bila satu entitas punya bagian yang dimiliki pusat dan bagian milik kelas/cabang, pisahkan ability Policy (`manageCore` vs `manageLocalContent`) dan jangan menyimpulkan hak dari satu ability; sediakan visibilitas per kelas (`ContentVisibility`).
7. **Controller** < 80 baris (batas keras): FormRequest → Service → `Inertia::render`/redirect. Bila melewati batas, pecah per kepentingan (mis. controller status, unduhan, urutan) atau jadikan satu controller bersama untuk aksi yang berulang di banyak entitas (contoh: `ItemOrderController` di modul Learning).
8. **Route** di `Routes/web.php`: `auth` + `permission:{modul}.{aksi}`. Jangan daftarkan manual di `routes/web.php`.
9. **Module.php**: isi `abilities()` (permission) dan `navigation()`. **Tanpa icon/className** (ikon dipetakan di `MODULE_ICONS`, frontend).
10. **Seeder** idempoten (lihat skill `seeder-workflow`); tambahkan izin default ke `RolePermissionSeeder` bila perlu.

## 3. Frontend (urutan)
1. Tambah ikon modul di `MODULE_ICONS` (`resources/js/core/hooks/use-navigation.ts`).
2. `pages/Index.tsx` memakai `<DataTable />` + `<RowActions />`; `Create/Edit` hanya wrapper < 35 baris yang memanggil `components/{modul}-form.tsx`.
3. Mapping tampilan status (label/warna) dibuat **sekali** di `resources/js/lib/` dan dipakai ulang.
4. Tombol/menu berdasar `usePermission()` hanya kosmetik; server tetap sumber kebenaran.
5. Base-UI: pakai `render={<Link />}`, jangan `asChild`.

## 4. Test (wajib, lihat skill `authorization-testing`)
- Sukses, validasi gagal, dan otorisasi (403 lintas peran & kepemilikan).
- **Akses negatif lintas cabang/unit** (pengguna cabang A → ID cabang B → 404) memakai helper `testOrganization()`, `testBranch()`, `scopeTo($user, $org, $branch)` di `tests/Pest.php`; contoh: `tests/Feature/ScopeIsolationTest.php`.
- Halaman peserta: mobile-first (360 px, area sentuh ≥ 44 px, kartu bukan tabel).
- Unit test untuk kalkulasi/aturan bisnis kritis.
- Seeder dijalankan dua kali tidak menggandakan data.

## 5. Selesai jika
```
php artisan test && vendor/bin/pint --test && vendor/bin/phpstan analyse && npx tsc --noEmit && npm run build
```
- [ ] Checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A dan B terpenuhi.
- [ ] Tidak ada folder kosong, tidak ada penghapusan tanpa izin, tidak memakai tinker.
- [ ] `doc/plan/` diperbarui (status milestone).
