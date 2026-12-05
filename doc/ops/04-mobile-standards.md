# 📱 04 — Standar Mobile

Sumber: Laporan v2.2 Bab 9. Mayoritas mahasiswa memakai **ponsel**.

## 1. Pendekatan per halaman
| Halaman | Pengguna | Pendekatan |
| :--- | :--- | :--- |
| Login, lupa password, aktivasi akun | Semua | **Mobile-first** (field besar, tampilkan/sembunyikan password) |
| Dashboard peserta | Mahasiswa | **Mobile-first** (kartu "lanjutkan belajar", tenggat terdekat, bottom navigation) |
| Daftar course & learning path | Mahasiswa | **Mobile-first** (kartu, bukan tabel) |
| Viewer lesson (teks, video, PDF) | Mahasiswa | **Mobile-first** (video 16:9; PDF dengan opsi unduh) |
| Mengerjakan quiz/ujian | Mahasiswa | **Mobile-first** (satu soal per layar, tombol besar, indikator autosave & sisa waktu) |
| Upload tugas | Mahasiswa | **Mobile-first** (foto dari kamera, kompresi otomatis, progress bar) |
| Acknowledgement SOP & checklist onboarding | Staff | **Mobile-first** (tombol konfirmasi di bawah dokumen) |
| Notifikasi, pengumuman, nilai, progress | Mahasiswa | **Mobile-first** (bisa dibuka dari tautan email) |
| Menilai submission & approval join | Dosen, admin | **Responsif** (cepat dari ponsel; penuh di desktop) |
| Progress tim | Atasan | **Responsif** (ringkasan per staff, tanpa tabel lebar) |
| Course builder (urutan/drag & drop), bank soal | Dosen, trainer | **Desktop-first** (pesan "gunakan laptop" di layar kecil) |
| Import Excel, role, laporan detail & export | Admin | **Desktop-first** |

## 2. Standar teknis
- Desain mulai **360 px**, perluas dengan breakpoint Tailwind (`sm/md/lg`).
- Area sentuh minimal **44 × 44 px**; jarak antartombol cukup agar tidak salah tekan saat ujian.
- Tabel menjadi **daftar kartu** di layar kecil; modal lebar diganti **Drawer/Sheet**.
- **Anggaran performa halaman peserta:** JavaScript awal **< 200 KB gzip**, **LCP < 2,5 dtk**, **INP < 200 ms** di 4G. *Catatan: belum diukur; build terakhir `app` ≈ 115 KB gz + `authenticated-layout` ≈ 50 KB gz + chunk halaman (editor Tiptap ≈ 146 KB gz **lazy**, hanya untuk pembuat konten, bukan halaman peserta).*
- Kompres gambar di browser (maks. ±1.600 px) sebelum upload.
- **PWA** (manifest + ikon) agar bisa dipasang di layar utama — **tanpa mode offline untuk ujian**.
- Uji wajib di **Android kelas bawah (RAM 3–4 GB, Chrome)** dan **iPhone (Safari)** sebelum rilis.

## 3. Fondasi yang sudah ada (diverifikasi di 360 × 740, Chrome)
- **Bottom navigation** (`core/components/bottom-nav.tsx`): ≤ 4 menu pertama yang boleh dilihat pengguna + tombol **Menu** (sidebar). Peserta melihat Dashboard & Course Saya; pengelola tetap membuka semua menu lewat Menu. Mengikuti safe-area iPhone.
- **DataTable → kartu** di layar < 768 px (`data-table-cards.tsx`): memakai definisi kolom yang sama; kolom pertama = judul, kolom lain = label–nilai, kolom `actions` di dasar kartu. Halaman master yang ada otomatis ikut.
- **Area sentuh ≥ 44 px:** aturan CSS `pointer: coarse` untuk tombol/input/select di `main`; tombol aksi tabel 44 px di ponsel.
- **Layout:** padding 16 px di ponsel; breadcrumb diganti tombol kembali ke induk; layout login bisa di-scroll (tidak terpotong keyboard).
- **Pesan "Gunakan laptop"** (`core/components/desktop-only.tsx`) pada penyusunan struktur course (mode kelola) dan form materi (editor); pengguna masih boleh "Tetap lanjutkan".
- **PWA:** `manifest.webmanifest` + ikon 192/512/maskable (**ikon sementara bertuliskan "L" — ganti dengan logo resmi**), `theme-color`, meta iOS. **Belum ada service worker** (sengaja: tanpa offline untuk ujian); instalasi ke layar utama bergantung pada peramban.
- **Anggaran JS:** `npm run check:budget` (setelah `npm run build`) menghitung JS awal halaman peserta (login/auth, My Courses, outline/lesson/materi) — saat ini **185,7 KB gzip dari 200 KB**. Daftar halaman peserta ada di `scripts/check-bundle-budget.mjs`; **tambahkan halaman peserta baru ke sana** (M6+).

## 4. Belum dikerjakan
- Pengukuran LCP/INP dan uji perangkat Android RAM 3–4 GB & iPhone sungguhan. (Ujian satu soal per layar + autosave + antrean offline sudah ada sejak M6b dan diverifikasi di Chrome 360 px.)
- Drawer/Sheet menggantikan modal lebar (ConfirmDialog saat ini masih modal kecil, cukup untuk ponsel).
- Service worker/cache aset statis (opsional, tanpa data ujian).
