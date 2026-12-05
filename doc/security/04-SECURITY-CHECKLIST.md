# ✅ 04 — SECURITY-CHECKLIST

Gunakan sebelum modul dinyatakan selesai dan sebelum rilis.

## A. Per Modul Baru (Definition of Security)
- [ ] Semua rute memakai `auth` + `permission:{modul}.{aksi}`; permission terdaftar di `Module::abilities()` dan di-seed.
- [ ] Ada Policy untuk model domain; akses diverifikasi kepemilikan/enrollment/class (Anti-IDOR).
- [ ] Input lewat `FormRequest`; sort/filter di-allow-list; tanpa `DB::raw` dari input.
- [ ] Mutasi multi-tabel dalam `DB::transaction()`; aksi penting tercatat di `activity_logs`.
- [ ] Model domain memakai `SoftDeletes`; tidak ada penghapusan fisik tanpa izin pengguna.
- [ ] Props Inertia tidak memuat data milik orang lain, kunci jawaban, atau field sensitif.
- [ ] Upload: allow-list MIME/ekstensi, ukuran maks, nama acak, disk private, akses via cek permission/enrollment.
- [ ] Rich text disanitasi; tautan eksternal `https` + `noopener`.
- [ ] Test otorisasi: tanpa permission → 403; peran lain → 403; milik orang lain → 403/404.
- [ ] Test validasi & jalur gagal utama.

## B. Data Safety (Selalu)
- [ ] Tidak ada penghapusan berkas/record/tabel tanpa izin tertulis pengguna.
- [ ] Tidak menjalankan `migrate:fresh`, `migrate:reset`, `db:wipe`, `DROP`, `TRUNCATE` tanpa konfirmasi tertulis.
- [ ] Data awal/uji dibuat lewat **Seeder idempoten**; **tidak memakai tinker**.
- [ ] Seeder tidak menghapus data dan tidak memuat secret asli.
- [ ] Test berjalan di database `lms_test`; tidak pernah di `lms`.
- [ ] Cadangan lama tidak dihapus tanpa izin tertulis (hanya dilaporkan oleh `db:backup`).
- [ ] Perubahan skema hanya lewat migration yang bisa di-rollback.

## C. Autentikasi & Sesi
- [ ] Bcrypt ≥ 12; `Password::defaults()` ketat di produksi.
- [ ] Rate limit login aktif; pesan error seragam.
- [ ] Cookie sesi `HttpOnly`, `Secure` (produksi), `SameSite=Lax`.
- [ ] Sesi dimatikan saat password/role berubah dan akun dihapus.
- [x] Reset password: token sekali pakai + kedaluwarsa + throttle (M1).
- [ ] **MFA wajib untuk semua admin sebelum pilot** (dosen dianjurkan/wajib — D32/D56).

## D. Penilaian & Quiz
- [ ] Nilai/bobot/progress/kelulusan dihitung di Service, ada unit test.
- [ ] Batas attempt, time limit, deadline divalidasi server-side.
- [ ] Perubahan nilai menyimpan nilai lama/baru, pelaku, waktu.
- [ ] Kunci jawaban tidak dikirim ke peserta sebelum waktunya.

## E. Secrets & Konfigurasi
- [ ] `.env` di `.gitignore`; tidak ada secret di kode/seeder/Markdown.
- [ ] `APP_DEBUG=false`, `APP_ENV=production` di produksi.
- [ ] Kredensial admin seeder diganti sebelum produksi (`SEED_ADMIN_*`).
- [ ] User DB produksi least-privilege.

## F. Kualitas & Pemindaian
- [ ] `php artisan test` hijau.
- [ ] `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`, `npx tsc --noEmit` lulus.
- [ ] `composer audit` dan `npm audit`: 0 kritis.
- [ ] Backup terjadwal berjalan; restore pernah diuji; `/health` hijau.

## Status Awal (Phase 1)
| Kategori | Status | Catatan |
| :--- | :---: | :--- |
| Auth, lockout, force-change-password | ✅ | Terpasang di M0, ada test |
| RBAC & role bawaan | ✅ | `super_admin, admin_central, admin_branch, instructor, student` |
| User management aman | ✅ | Guard super admin, invalidasi sesi, soft delete |
| Audit trail | ✅ | `activity_logs` aktif untuk user/role |
| Policy | ✅ (pola) / ⏳ (kepemilikan) | `UserPolicy` + `Module::policies()` ada; Policy kepemilikan class/enrollment dibuat bersama modulnya |
| Forgot/reset password | ✅ | Token sekali pakai, kedaluwarsa, tanpa enumerasi, throttle |
| Akun nonaktif | ✅ | Tidak bisa login; sesi dimatikan saat dinonaktifkan |
| Upload privat | ✅ | M4: disk privat, allow-list ekstensi+MIME, nama acak, unduhan ber-otorisasi |
| Sanitasi rich text | ✅ | M4: HTMLPurifier allow-list di server |
| Akses konten per course | ✅ pengelola / ⏳ peserta | `CourseContentPolicy`; syarat enrollment di M5 |
| MFA | ⏳ | **P0 sebelum pilot** (M12) |

## G. Isolasi Organisasi/Cabang (M2b Tahap A ✅; wajib untuk setiap modul baru)
- [x] Tabel inti memiliki `organization_id` (+ `branch_id`) dan indeks komposit berawalan kolom itu (course, class, profil).
- [x] Global scope (`HasAccessScope`) + `ScopeGuard` menegakkan cakupan; peran pusat saja yang lintas cabang.
- [x] **Test akses negatif** (cabang/organisasi A → ID B → 404) untuk modul yang ada — `ScopeIsolationTest`. **Modul baru wajib menambahkannya**; jalankan di CI.
- [x] Akses lintas cabang oleh peran pusat tercatat di `activity_logs` (`scope.cross_branch_access`).
- [ ] Key cache dan laporan menyertakan organisasi/cabang (saat cache/laporan domain dibangun).
- [ ] Izin per konteks (Spatie `teams`) — Tahap B.

## H. Checklist Pra-Pilot / Go-Live (Laporan v2.2 Lampiran B)
Daftar lengkap ada di `doc/ops/05-golive-checklist.md`. Ringkasan gerbang keamanan: MFA admin aktif · test akses negatif lulus di CI · file di object storage privat dengan signed URL · backup berjalan **dan uji restore berhasil** · load test ujian serentak lulus · **uji failover lulus** · kebijakan privasi tayang, **PPDP ditunjuk**, prosedur insiden 3 × 24 jam terdokumentasi · `APP_DEBUG=false`, `.env`/`.git` tidak terakses.
