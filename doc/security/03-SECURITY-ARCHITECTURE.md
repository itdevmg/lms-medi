# 🏗️ 03 — SECURITY-ARCHITECTURE (Defense in Depth)

## 1. Lapisan Pertahanan
| Lapisan | Kontrol | Lokasi |
| :--- | :--- | :--- |
| **Klien** | Escape default React, tanpa `dangerouslySetInnerHTML` mentah, `ConfirmDialog` untuk aksi destruktif, menu sesuai permission (kosmetik) | `resources/js/` |
| **Transport/HTTP** | HTTPS, cookie `HttpOnly/Secure/SameSite`, CSRF Laravel, CORS terbatas, throttle | `config/session.php`, `config/cors.php`, `bootstrap/app.php` |
| **Autentikasi** | Bcrypt 12, lockout login, `must_change_password`, invalidasi sesi | `Auth` module, `EnsurePasswordChanged` |
| **Otorisasi** | Middleware `permission:`, Policy per model, `Gate::before` Super Admin | `Routes/*.php`, `Policies/`, `AppServiceProvider` |
| **Validasi** | `FormRequest` per aksi | `Http/Requests/` |
| **Bisnis** | Service + `DB::transaction`, invarian domain, kalkulasi nilai | `Services/`, `Models/` |
| **Data** | MySQL, FK/unique/index, soft delete, migration-only skema | `Database/Migrations` |
| **Berkas** | Disk private, signed URL, validasi MIME/ukuran | `config/filesystems.php`, Service upload |
| **Audit** | `ActivityLogger` → `activity_logs` | `Audit` module |
| **Operasional** | Backup, HealthCheck, `composer/npm audit` | `Core/Console`, `Health` module |

## 2. Alur Request Terproteksi
```text
Request → [web middleware: session, CSRF, EnsurePasswordChanged]
        → auth → permission:{modul}.{aksi}
        → FormRequest (validasi)
        → Controller (tipis) → Policy/authorize (kepemilikan)
        → Service (transaction + audit) → Model
        → Inertia props (tanpa kunci jawaban / data milik orang lain)
```

## 3. Model Otorisasi (RBAC + Kepemilikan)
- **RBAC:** permission berformat `{modul}.{aksi}` didaftarkan otomatis dari `Module::abilities()`, disinkronkan oleh `RolePermissionSeeder`.
- **Kepemilikan:** Policy per model domain memeriksa hubungan (instructor↔class, peserta↔enrollment, user↔submission).
- **Super Admin:** melewati semua pengecekan lewat `Gate::before`; dilindungi guard "Super Admin terakhir".
- **Role bawaan:** `BuiltInRole` enum; custom role dibolehkan via Role Management, tidak boleh memakai nama bawaan.

## 4. Data & Seeder
- Skema: migration (per modul, `Database/Migrations`).
- Data: **Seeder idempoten** saja. `DatabaseSeeder` memanggil seeder per modul; tidak ada `tinker`, tidak ada SQL manual untuk data.
- Kredensial seeder dari `config/seeding.php` ← `.env`.

## 5. Penyimpanan Berkas
- Disk `local`/private; path `courses/{id}/materials/{uuid}.{ext}`, `assignments/{id}/submissions/{uuid}.{ext}`.
- Pengunduhan melalui controller yang memanggil Policy (enrollment/class), atau `Storage::temporaryUrl` bila disk mendukung.

## 6. Pemisahan Konteks
- Satu **Learning Engine** (course, lesson, assessment, progress); konteks Academic dan Staff Training dibedakan oleh atribut konteks + permission, bukan dua sistem terpisah.
- Profil `student_profiles` / `instructor_profiles` terpisah dari tabel `users` (tanpa memaksa NIM/NIP ke `users`).

## 7. Observabilitas
- `activity_logs` untuk jejak bisnis; `storage/logs` (daily) untuk teknis, tanpa data sensitif.
- `GET /health` (module `Health`) untuk scheduler, queue, backup.

## 8. Lapisan Infrastruktur Produksi (Laporan v2.2 Bab 4 & 7)
Sumber: Laporan Kajian Teknis LMS v2.2 (12 Nov 2026) — lihat `doc/plan/LAPORAN-V2.2.md`. Detail: `doc/ops/01-infrastruktur-hybrid.md`.

| Lapisan | Kontrol |
| :--- | :--- |
| **Edge** | Cloudflare: DNS, TLS, CDN aset statis, WAF dasar |
| **Perimeter** | Load balancer (Traefik/HAProxy) satu-satunya yang menerima 80/443; health check `/up`; konfigurasi di Git (dibuat ulang < 30 menit) |
| **Aplikasi** | 2 server identik di Docker (PHP-FPM + Nginx, Horizon); tertutup dari internet; deploy bergiliran |
| **Jaringan antar-VPS** | Jaringan privat atau WireGuard; MySQL & Redis hanya menerima koneksi dari server aplikasi |
| **Data** | MySQL 8.4 + Redis (sesi/cache/antrean) di VPS database; backup harian terenkripsi + binlog |
| **Berkas** | **NEO Object Storage (S3, bucket privat)**; presigned upload; signed URL unduhan berbatas waktu; tidak ada file pengguna di disk server aplikasi |
| **Observabilitas** | Uptime 1 menit, Sentry, Laravel Pulse, Horizon; alert CPU/disk/antrean/job gagal/SSL |

## 9. Lapisan Isolasi Organisasi/Cabang (✅ M2b Tahap A)
`Request → auth → permission → FormRequest → Controller → Policy + global scope (`AccessScopeGlobal`: organization_id/branch_id) → Service (`ScopeGuard` saat tulis) → Model`. Cakupan dihitung oleh `ScopeContext` (user_scopes + profil), deny-by-default. Peran pusat melewati scope **dan** menulis audit akses lintas cabang. Cache/laporan: key menyertakan organisasi/cabang.
