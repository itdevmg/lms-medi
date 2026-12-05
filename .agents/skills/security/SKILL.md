---
name: security
description: >-
  Panduan dan standar keamanan komprehensif (Security Requirements, Threat Model, Architecture & Checklist) untuk lms.
  Panggil skill ini dengan '/security' saat merancang autentikasi, otorisasi IDOR, endpoint API, penyimpanan berkas, atau audit pra-rilis.
---

# 🛡️ Security Standards & Guidelines (`lms`)

Gunakan panduan ini untuk mengaudit dan memastikan standar keamanan aplikasi diterapkan pada setiap modul.

---

## 1. Prinsip Keamanan Wajib dalam Kode
0. **Isolasi organisasi/cabang (laporan v2.2):** tabel inti membawa `organization_id`/`branch_id`; global scope + Policy; akses lintas cabang tercatat di audit; test akses negatif lintas cabang di CI.
1. **Anti-IDOR & Scoped Queries:**
   - Selalu scope query data berdasarkan user dan enrollment/class yang berhak:
     ```php
     $submission = auth()->user()->submissions()->findOrFail($id);
     ```
2. **Zero Hardcoded Secrets:**
   - Jangan pernah menulis API key, password, atau credential di kode. Selalu gunakan `config()` yang mengambil dari `.env`.
3. **Private File Storage:**
   - File submission dan dokumen sensitif wajib disimpan di disk `private`, diakses via rute terproteksi auth atau *Temporary Signed URL*.
4. **Input Validation:**
   - Validasi ketat seluruh input melalui `FormRequest`. Dilarang menggunakan raw SQL concatenations (`DB::raw`).
5. **UU PDP Audit Trail:**
   - Seluruh mutasi data personal wajib terekam di tabel `activity_logs`.

---

## 2. Checklist Cepat
- [ ] Apakah endpoint terproteksi middleware auth dan permission Spatie?
- [ ] Apakah akses materi/nilai/submission dibatasi enrollment dan class yang berhak?
- [ ] Apakah ada test akses negatif lintas cabang/unit untuk fitur ini?
- [ ] Apakah berkas baru memakai disk yang dapat dipindah ke S3 (tanpa file pengguna di disk server)?
- [ ] Apakah ada potensi IDOR pada parameter request?
- [ ] Apakah ada kredensial yang bocor di kode program?
- [ ] Apakah input divalidasi dengan FormRequest?
- [ ] Apakah berkas sensitif disimpan di private storage?
