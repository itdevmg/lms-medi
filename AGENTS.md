# Guidelines & Code Standards for AI Agents (`lms`)

Dokumen ini berisi aturan permanen dan konvensi arsitektur proyek `lms` (LMS (Learning Management System)).
**Seluruh AI Agent (Antigravity, Cursor, Claude Code, Copilot, dsb.) WAJIB mematuhi dokumen ini.** Dilarang mengubah arsitektur atau mengembalikan struktur ke gaya lama.

> **Ruang lingkup (perombakan 23 Nov 2026):** sistem ini **khusus kampus Mediterranean Bali** — mahasiswa, instruktur/dosen, admin cabang/pusat, dan pihak kampus lainnya. **Onboarding staff (MEDI GROUP, PT Las Olas, E-Work, LSP, Mediterranean Corporate) tidak termasuk**: peran staff/trainer/atasan/admin unit, konteks course "Staff Training", dan M13 dibatalkan. Mahasiswa **tidak memasukkan kode apa pun**: course disediakan otomatis sesuai program studi (rombongan + paket matkul). Lihat D92–D97 di `doc/plan/DECISIONS.md`.
>
> Peran bawaan (tidak dapat dihapus/diganti nama; peran tambahan dibuat lewat UI): **Super Admin** (tim IT, kendali penuh sistem), **Admin Pusat** (`admin_central`; kendali akademik Mediterranean Bali: kurikulum, mata kuliah, materi, asesmen, kelas, penugasan dosen, pendaftaran mahasiswa di seluruh cabang), **Admin Cabang** (`admin_branch`; membuka kelas, jadwal, menugaskan dosen, mendaftarkan mahasiswa di cabangnya), **Instruktur** (`instructor`), **Mahasiswa** (`student`). Lihat D94–D97.

---

## 1. Arsitektur Backend: Modular Monolith (`app/Modules/`)

- **Lokasi Domain:** Seluruh fitur bisnis berada di `app/Modules/{StudlyModuleName}/`.
- **Definisi Modul:** Setiap modul memiliki `Module.php` yang meng-extends `App\Core\Module\Module`.
- **Auto-Discovery:** Modul, route (`Routes/web.php`, `Routes/guest.php`, `Routes/api.php`), dan migration otomatis dimuat oleh `App\Core\Module\ModuleServiceProvider`. **JANGAN mendaftarkan route modul secara manual di root `routes/web.php`!**
- **Skinny Controllers:** Controller (`Http/Controllers/`) harus ramping (< 80 baris), hanya menangani request/response.
- **Service Layer:** Seluruh operasi database kompleks, `DB::transaction`, upload file, dan logika bisnis berada di `app/Modules/{Name}/Services/`.
- **FormRequest:** Validasi input WAJIB menggunakan `FormRequest` terdedikasi (`Http/Requests/`).
- **Lean Directory (Zero Placeholder):** DILARANG membuat atau membiarkan folder kosong tanpa kode aktif.

### Matriks Keputusan Struktur Modul (`app/Modules/{Name}/`):

| Tipe Modul                | Contoh Modul                             | `Database/` (`Migrations`, `Factories`) |            `Models/`             |          `Policies/`          | `Services/`  |   `Http/`   |
| :------------------------ | :--------------------------------------- | :-------------------------------------: | :------------------------------: | :---------------------------: | :----------: | :---------: |
| **Domain CRUD / Entity**  | `Course`, `Enrollment`, `Quiz`        |     **Gunakan** (tabel domain baru)     |   **Gunakan** (Eloquent model)   | **Gunakan** (otorisasi model) | **Gunakan**  | **Gunakan** |
| **Flow / Action**         | `Auth`                                   |    **HAPUS** (tabel `users` di core)    | **HAPUS** (model `User` di core) |           **HAPUS**           | **Gunakan**  | **Gunakan** |
| **Aggregator / View**     | `Dashboard`                              |      **HAPUS** (tanpa tabel data)       |     **HAPUS** (tanpa model)      |           **HAPUS**           | **Gunakan**  | **Gunakan** |
| **Utility / Integration** | `Export`, `Log`, `Audit`                 |                **HAPUS**                |            **HAPUS**             |           **HAPUS**           | **Gunakan**  | **Gunakan** |

---

## 2. Arsitektur Frontend: Modular Inertia React (`resources/js/`)

- **Lokasi Halaman:** Seluruh halaman berada di `resources/js/modules/{kebab-module-key}/pages/`.
- **Layout Terpusat:** Layout berada di `@/core/layouts/` (`authenticated-layout.tsx` dan `auth-layout.tsx`). DILARANG membuat folder `resources/js/Layouts/`.
- **Komponen UI Terpusat:** Primitives berada di `@/core/components/ui/` dan `@/core/components/`. DILARANG membuat folder `resources/js/components/`.
- **Resolver Dinamis:** Resolver di `resources/js/app.tsx` dan `resources/views/app.blade.php` memetakan path:
  `Inertia::render('Dashboard/Index')` -> `resources/js/modules/dashboard/pages/Index.tsx`

---

## 3. Standar UI Tabel & List: Thin Orchestrator (DRY)

- **DILARANG Menulis Ulang Markup Tabel:** Dilarang menggunakan tag `<table>` manual, `useReactTable` inline, atau loop baris tabel di halaman Index modul.
- **Gunakan `<DataTable />`:** Seluruh halaman Index modul WAJIB menggunakan `@/core/components/table/data-table` (`<DataTable />`).
- **Aksi Baris:** Tombol Edit dan Delete WAJIB menggunakan `@/core/components/table/row-actions` (`<RowActions />`) dengan modal konfirmasi aman (`ConfirmDialog`). Dilarang menggunakan `confirm()` Javascript biasa.
- **Paginasi Otomatis:** Paginasi ditangani oleh `<DataTablePagination />`.

---

## 4. Standar Form (DRY)

- **Ekstraksi Form Komponen:** Halaman `Create.tsx` dan `Edit.tsx` yang berbagi field form yang sama WAJIB mengekstrak form tersebut ke dalam `resources/js/modules/{module}/components/{module}-form.tsx`.
- **Wrapper Ramping:** File `Create.tsx` dan `Edit.tsx` hanya bertindak sebagai wrapper tipis (< 35 baris) yang memanggil komponen form tersebut.

---

## 5. Komponen Base UI (`@base-ui/react`) vs Radix UI

- Primitives UI `lms` menggunakan shadcn style `base-nova` dengan library `@base-ui/react`, BUKAN `radix-ui`.
- **Gunakan `render={<Link href={...} />}` atau prop `href`** untuk tombol tautan navigasi.
- **DILARANG menggunakan properti Radix `asChild`** karena akan memicu TypeScript compilation error pada komponen Base-UI.

---

## 6. Pemisahan Total Logika Bisnis & Presentasi UI (Separation of Concerns & Clean Code)

- **Domain & Bisnis Murni (Backend Service & Model):**
  - Bagian `Services/`, `Models/`, `Actions/`, `Jobs/`, dan `Database/` WAJIB steril dari segala hal yang berbau UI, CSS, class Tailwind, HTML markup, styling tokens, motion/animasi, atau status tampilan.
  - Seluruh return value dari Service Layer harus berupa data murni (primitive types, DTOs, Eloquent Model/Collection, atau pagination objects).
  - Seluruh formula bisnis kritis (perhitungan nilai akhir, bobot penilaian, progress kursus, kelulusan quiz, aturan enrollment) WAJIB berada 100% di Service Layer backend, BUKAN di frontend.
- **Nol UI di logika murni (DRY & Clean Code):** Backend (Model, Service, Enum, Module, Policy, FormRequest) dilarang memuat nama icon, class CSS/Tailwind, warna, atau variant tampilan. Pemetaan tampilan (icon menu per modul, warna/label badge per status) berada di frontend, satu tempat per konsep (`resources/js/core/hooks/use-navigation.ts`, `resources/js/lib/`), dan dipakai ulang oleh semua halaman. Backend hanya mengirim data dan key/enum netral.
- **Mobile-first untuk halaman peserta** (mahasiswa): desain mulai 360 px, area sentuh ≥ 44 px, kartu bukan tabel, Drawer/Sheet bukan modal lebar; builder dan laporan admin desktop-first (`doc/ops/04-mobile-standards.md`).
- **Layer Presentasi (Frontend React & Inertia):**
  - Bertanggung jawab atas rendering antarmuka, tata letak (Tailwind CSS), animasi/motion, feedback interaksi pengguna, dan form components.
  - Dilarang keras menaruh logic kalkulasi domain bisnis yang krusial secara independen di frontend tanpa validasi dan kalkulasi ulang di backend Service.
- **Batasan Controller & FormRequest:**
  - `FormRequest` hanya memvalidasi tipe data dan integritas HTTP request.
  - `Controller` hanya bertindak sebagai mediator tipis (< 80 baris) yang mendelegasikan ke Service dan mengembalikan response (`Inertia::render` atau `JsonResource`).

---

## 7. Keselamatan Data & Larangan Penghapusan Tanpa Izin (Zero Unauthorized Destruction)

Aplikasi ini mengelola puluhan ribu data pengguna aktif, data enrollment, nilai, dan hasil evaluasi pembelajaran:
- **DILARANG KERAS** mengeksekusi perintah penghapusan database: `migrate:fresh`, `migrate:reset`, `db:wipe`, `DROP TABLE`, atau `TRUNCATE` tanpa konfirmasi tertulis eksplisit dari pengguna di chat.
- **DILARANG** menghapus berkas kode program, migrasi, konfigurasi, atau storage data pengguna tanpa menginformasikan path berkas dan meminta izin terlebih dahulu kepada pengguna.
- **Wajib Soft Delete:** Seluruh model domain pengguna, course, dan organisasi menggunakan `SoftDeletes` (`deleted_at`), bukan penghapusan fisik permanen (*hard delete*).
- **Database Uji Terpisah:** Test berjalan di MySQL `lms_test` (bukan `lms`). `tests/TestCase.php` menolak database yang tidak berakhiran `_test`.
- **Backup Tanpa Hapus Otomatis:** `php artisan db:backup` hanya membuat dan melaporkan cadangan; menghapus cadangan lama WAJIB menunggu izin tertulis pengguna.
- **Data Hanya Lewat Seeder:** Data awal/uji dibuat lewat Seeder idempoten (`php artisan db:seed --class=...`). DILARANG memakai `php artisan tinker` atau SQL manual untuk mengisi/mengubah data.
- **Wajib DB Transaction:** Seluruh mutasi multi-tabel wajib dibungkus dalam `DB::transaction()` dengan proteksi rollback otomatis.

---

## 8. Standar Keamanan Sistem & Kepatuhan UU PDP

Detail ada di `.agents/rules/security.md` dan `doc/security/`. Rencana pengembangan di `doc/plan/` (acuan kebutuhan: `Project Audit & Phase 1 Planning.md` **dan Laporan Kajian Teknis v2.2** → `doc/plan/LAPORAN-V2.2.md`; bila bertentangan, laporan v2.2 berlaku). Operasional/infrastruktur di `doc/ops/`:
- **Anti-IDOR:** Seluruh akses data personal/sensitif wajib divalidasi server-side via Laravel Policy dan scope kepemilikan (`user_id`, enrollment, class yang ditugaskan).
- **Isolasi Organisasi/Cabang (target M2b):** setiap tabel data inti baru membawa `organization_id` (+ `branch_id` bila relevan); cakupan ditegakkan di backend lewat global scope + Policy; akses lintas cabang hanya peran pusat dan tercatat di audit; peran melekat pada konteks (Spatie `teams`); wajib test akses negatif lintas cabang/unit. Peran dan konteks mengikuti laporan v2.2 (`doc/security/05`).
- **Rate limit per akun, bukan per IP saja** (cabang berbagi IP publik/NAT).
- **Berkas produksi di object storage S3 privat**; tidak ada file pengguna di disk server aplikasi (`doc/security/06`).
- **Zero Raw Secrets:** Dilarang meletakkan raw password, API key, atau secrets di dalam kode program.
- **Private Storage:** Berkas submission assignment dan materi pembelajaran wajib disimpan di private disk storage, diakses via signed temporary URL.
- **Audit Trail:** Seluruh aksi perubahan data personal wajib tercatat di tabel `activity_logs` (kepatuhan UU Perlindungan Data Pribadi).


---

## 9. Aturan Arsitektur & Desain Perangkat Lunak (`.agents/`)

Aturan detail arsitektur dan desain berada di folder `.agents/architecture/`. **Wajib dibaca dan dipatuhi** sebelum menulis atau mengubah kode:

| Berkas | Topik |
| :----- | :---- |
| [`01-domain-driven-design.md`](.agents/architecture/01-domain-driven-design.md) | DDD pragmatis: Bounded Context, Aggregate, Value Object, Domain Event |
| [`02-clean-architecture.md`](.agents/architecture/02-clean-architecture.md) | Layer & aturan dependensi |
| [`03-solid.md`](.agents/architecture/03-solid.md) | Prinsip SOLID |
| [`04-dry-kiss-yagni.md`](.agents/architecture/04-dry-kiss-yagni.md) | DRY, KISS, YAGNI |
| [`05-modular-low-coupling.md`](.agents/architecture/05-modular-low-coupling.md) | Modular, cohesion/coupling, Law of Demeter |
| [`06-cqs.md`](.agents/architecture/06-cqs.md) | Command–Query Separation |
| [`07-design-pattern.md`](.agents/architecture/07-design-pattern.md) | Design pattern yang disetujui |
| [`08-clean-code-anti-arrow.md`](.agents/architecture/08-clean-code-anti-arrow.md) | Anti arrow pattern & clean code |
| [`09-checklist.md`](.agents/architecture/09-checklist.md) | Checklist sebelum tugas dinyatakan selesai |

Prioritas jika aturan bertentangan: **Keamanan Data (§7–8) > Struktur (§1–6) > Prinsip Desain (`.agents/architecture/`)**.

---

## 10. Skill & Rule Kerja (`.agents/`)

| Berkas | Kegunaan |
| :----- | :------- |
| [`skills/new-module`](.agents/skills/new-module/SKILL.md) | Langkah baku membuat modul (backend + frontend + keamanan + test) |
| [`skills/seeder-workflow`](.agents/skills/seeder-workflow/SKILL.md) | Data lewat Seeder idempoten, tanpa tinker |
| [`skills/authorization-testing`](.agents/skills/authorization-testing/SKILL.md) | Pola test otorisasi/Anti-IDOR |
| [`skills/delivery-order`](.agents/skills/delivery-order/SKILL.md) | Urutan milestone dan gerbang kualitas |
| [`rules/authorization-testing.md`](.agents/rules/authorization-testing.md) | Aturan wajib test otorisasi |
| `doc/plan/DECISIONS.md` | Keputusan teknis (diputuskan, digantikan, menunggu manajemen) |
| `doc/plan/LAPORAN-V2.2.md` | Penyelarasan dengan Laporan Kajian Teknis v2.2: 12 modul MVP, peran, kesenjangan implementasi |
| `doc/ops/` | Infrastruktur hybrid HA, kapasitas & load test, backup/monitoring, standar mobile, checklist go-live |
