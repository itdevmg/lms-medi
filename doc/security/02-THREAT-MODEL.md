# ⚠️ 02 — THREAT-MODEL

## 1. Aset, Aktor, Batas Kepercayaan
- **Aset kritis:** akun & kredensial, data profil (NIM/NIP), nilai & gradebook, submission, bank soal & kunci jawaban, materi berhak akses, `activity_logs`.
- **Aktor:** Super Admin, Admin Pusat, Admin Cabang, Instructor, Student, pihak luar tanpa akun, AI Agent.
- **Trust boundary:**
  1. Peramban ⟷ Backend Laravel (jaringan publik → privat).
  2. Antar peran (Student ⟷ Instructor ⟷ Super Admin).
  3. Cabang A ⟷ cabang B (isolasi cakupan data).
  4. Aplikasi ⟷ storage privat.
  5. AI Agent ⟷ Database/berkas (butuh persetujuan manusia).

```mermaid
flowchart LR
    U[User] --> FE[React/Inertia] --> BE[Laravel: Auth + Permission + Policy] --> DB[(MySQL)]
    BE --> ST[(Private Storage)]
    AG[AI Agent] -. izin tertulis .-> DB
```

## 2. Matriks Ancaman
| Ancaman | Contoh Vektor | Risiko | Mitigasi |
| :--- | :--- | :---: | :--- |
| **IDOR / Broken Access Control** | Student mengubah `submission_id`/`class_id` untuk melihat nilai orang lain; instructor membuka class lain | 🔴 | Policy + query ter-scope (`user_id`, enrollment, class_instructors); test otorisasi per modul |
| **Privilege escalation** | Admin memberi diri role `super_admin`; manipulasi `role` di request | 🔴 | `assertCanGrant`, last-super-admin guard, validasi `exists` role, permission di server |
| **Kebocoran materi/submission** | URL file publik dibagikan; akses tanpa enrollment | 🔴 | Disk private, signed URL ≤ 15 mnt, cek enrollment `active` |
| **Kecurangan quiz/penilaian** | Mengintip kunci jawaban via props Inertia; submit ulang di luar batas attempt; manipulasi waktu klien | 🟠 | Kunci tidak dikirim ke peserta, validasi attempt/time limit di server, nilai dihitung server |
| **Manipulasi nilai** | Super Admin/instructor mengubah nilai tanpa jejak | 🟠 | Grade history + audit log wajib, permission `assignments.grade` terpisah |
| **Brute force / credential stuffing** | Percobaan login masif | 🟠 | Rate limit **per akun** + IP (whitelist IP cabang; lockout IP-saja saat ini harus diganti, M12), pesan seragam, MFA admin |
| **Session hijack / fixation** | Sesi lama tetap aktif setelah ganti password | 🟠 | Regenerasi ID, invalidasi sesi saat password/role berubah |
| **XSS** | Rich text materi/pengumuman/feedback berisi script | 🟠 | Sanitasi allow-list, tanpa `dangerouslySetInnerHTML` mentah, CSP |
| **Upload berbahaya** | File `.php`/polyglot sebagai submission | 🟠 | Allow-list MIME+ekstensi, ukuran maks, nama acak, disk private |
| **SQL Injection** | Filter/search/sort dari query string | 🔴 | Eloquent/binding, sort di-allow-list (`UserService::SORTABLE`) |
| **Mass assignment** | Field `must_change_password`/`role` disusupkan | 🟠 | `#[Fillable]` eksplisit, `$request->safe()` |
| **Kehilangan data** | `migrate:fresh`, `TRUNCATE`, hapus berkas oleh agen/skrip | 🔴 | Larangan mutlak tanpa izin, soft delete, backup, `DB::prohibitDestructiveCommands` di produksi |
| **Data diubah via tinker/SQL manual** | Data uji tidak terlacak, tidak reproduktif | 🟡 | Seeder-only, tanpa tinker |
| **Prompt injection / agen** | Teks berbahaya memerintah agen menghapus berkas/`.env` | 🟠 | Guardrail konfirmasi tertulis, tanpa eksekusi destruktif otomatis |
| **Kebocoran via log/error** | Password/token masuk log; trace tampil | 🟡 | Log sanitization, `APP_DEBUG=false`, halaman error ramah |

## 3. Pola Mitigasi Wajib
```php
// IDOR: selalu scope atau authorize
$this->authorize('view', $submission);
$submission = $request->user()->submissions()->findOrFail($id);

// Instructor hanya class yang ditugaskan
$class = $user->taughtClasses()->findOrFail($classId);
```
- **Penghapusan:** soft delete + konfirmasi UI (`ConfirmDialog`); penghapusan fisik hanya atas izin pengguna.
- **Data uji:** buat `Seeder` baru/ubah seeder yang ada, jalankan `php artisan db:seed --class=...`.

## 4. Risiko Residual yang Diterima Sementara
- MFA belum ada — **P0 sebelum pilot** (D32, M12).
- Email transaksional produksi belum dikonfigurasi (lokal: `MAIL_MAILER=log`) — M9/M14 (D45).
- **Isolasi organisasi/cabang belum ada** (kebocoran lintas cabang = risiko Tinggi menurut laporan v2.2) — **M2b, sebelum modul yang menyimpan data peserta**.
- Sesi/cache/antrean masih di database; file masih di disk lokal — **M14** sebelum pilot.

## 5. Tambahan dari Register Risiko Laporan v2.2 (Bab 10.1)
Sumber: Laporan Kajian Teknis LMS v2.2 (12 Nov 2026) — lihat `doc/plan/LAPORAN-V2.2.md`.

| Risiko | Contoh kejadian | Tingkat | Mitigasi |
| :--- | :--- | :---: | :--- |
| **Kebocoran data lintas cabang/unit** | Mahasiswa cabang A melihat nilai cabang B dengan mengganti ID di URL | 🔴 Tinggi | Global scope + Policy (`organization_id`/`branch_id`), test akses negatif otomatis, audit log lintas cabang (M2b) |
| **Titik kegagalan tunggal** | DB atau load balancer mati saat ujian; seluruh cabang terhenti | 🔴 Tinggi | 2 server aplikasi di belakang LB; backup harian + binlog + uji restore; konfigurasi LB di Git; **RTO ≤ 4 jam**, RPO ≤ 1 jam |
| **Pengambilalihan akun** | Password lemah/phishing pada akun admin/dosen | 🔴 Tinggi | **MFA admin & dosen**, rate limit per akun, notifikasi login baru |
| **Database & storage penuh** | Batas DB tercapai; disk penuh oleh file tugas | 🔴 Tinggi | Object storage, retensi & arsip (bukan hapus tanpa izin), alert disk > 75% |
| **Kecurangan ujian** | Joki, berbagi soal, jawaban dari AI | 🟠 Sedang | Acak soal/opsi, bank soal besar, batas waktu server, log perangkat; ujian penting tetap di lab cabang |
| **File upload berbahaya** | Skrip/malware sebagai tugas | 🟠 Sedang | Allow-list tipe & MIME, nama acak, storage privat, batas ukuran |
| **Konfigurasi server salah** | `APP_DEBUG` aktif, `.env` terekspos, port DB terbuka | 🟠 Sedang | Checklist hardening, pemindaian rutin, firewall |
| **Dependensi rentan** | Paket Composer/npm punya celah | 🟠 Sedang | `composer audit` & `npm audit` di CI; update bulanan |
| **Framework/PHP kedaluwarsa** | Laravel 13 berhenti menerima security fix (±Q1 2028) | 🟠 Sedang | Upgrade tahunan |
| **Ketergantungan 1–2 developer** | Developer kunci tidak tersedia saat insiden | 🟠 Sedang | Dokumentasi arsitektur & runbook, code review, akses darurat |
| **Rate limit memblokir satu kampus** | Ratusan login dari IP NAT yang sama dianggap serangan | 🟠 Sedang | Rate limit **per akun** + IP, whitelist IP cabang (M12) |
| Video YouTube bocor/terhapus | Tautan unlisted tersebar / klaim hak cipta | 🟢 Rendah | Video internal sensitif dipindah ke streaming privat setelah MVP stabil |
| Email notifikasi masuk spam | Pengingat tenggat tidak sampai | 🟢 Rendah | Email transaksional + SPF/DKIM/DMARC |

*Batas kepercayaan tambahan:* **Aplikasi ⟷ object storage S3** (presigned URL & signed URL berbatas waktu), **Antar-VPS** (jaringan privat/WireGuard), **Edge ⟷ origin** (Cloudflare → load balancer).
