---
name: coding-standards
description: >-
  Panduan standar Clean Code, DRY, arsitektur modular monolith, dan pemisahan total logika bisnis vs UI (Zero UI in Logic).
  Gunakan atau panggil skill ini dengan '/coding-standards' saat merancang fitur, modul, controller, service, atau komponen form/table.
---

# 🧼 Coding Standards & Clean Code Guide (`lms`)

Gunakan panduan ini saat membuat atau meninjau kode di repositori `lms` untuk memastikan standar arsitektur dan kualitas kode terpenuhi.

---

## 1. Pemisahan Total Logika Bisnis & Presentasi (Zero UI in Logic)
- **Backend Service & Model:** Steril dari segala bentuk elemen visual (class CSS/Tailwind, tag HTML, icon, animasi/motion, warna tampilan).
- **Backend Otoritas Mutlak:** Seluruh kalkulasi matematis domain (rumus nilai akhir, bobot penilaian, progress kursus, kelulusan quiz, penalti keterlambatan submission, aturan enrollment) wajib 100% berada di Service Layer backend dan mengembalikan tipe data murni (`primitive`, `DTO`, `Model`, `Collection`).
- **Nol UI di Logika Murni (DRY):** Dilarang nama icon, className, warna, atau variant tampilan di Model/Service/Enum/Module/Policy. Pemetaan tampilan (icon menu per key modul, warna/label badge per status) dibuat **sekali** di frontend (`use-navigation.ts`, `resources/js/lib/`) dan dipakai ulang semua halaman.
- **Frontend Layer:** Bertanggung jawab atas rendering antarmuka, tata letak, micro-animations, dan interaksi form tanpa menduplikasi formula bisnis.

---

## 2. Standar Controller & Service
- **Skinny Controller:** Maksimal 80 baris. Controller hanya memanggil FormRequest, mendelegasikan ke Service, dan mengembalikan response (`Inertia::render` atau API Resource).
- **Service Layer (`app/Modules/{Module}/Services/`):** Tempat seluruh logika bisnis, transaksi database (`DB::transaction`), upload file, dan kalkulasi berada.
- **FormRequest:** Seluruh validasi request wajib melalui FormRequest terdedikasi (`app/Modules/{Module}/Http/Requests/`).

---

## 3. Standar UI Tabel & Form (DRY)
- **Tabel Thin Orchestrator:** Seluruh halaman `Index.tsx` wajib menggunakan `<DataTable />` dan `<RowActions />` dari `@/core/components/table/`. DILARANG membuat tag `<table>` manual.
- **Form DRY:** Input form yang dipakai bersama antara `Create.tsx` dan `Edit.tsx` wajib diekstrak ke `components/{module}-form.tsx`. File `Create.tsx` dan `Edit.tsx` hanya berupa wrapper tipis (< 35 baris).
- **Base-UI (@base-ui/react):** Menggunakan style `base-nova`. Dilarang menggunakan properti Radix `asChild`.

---

## 4. Checklist Peninjauan Kode
- [ ] Apakah Controller ramping (< 80 baris)?
- [ ] Apakah ada transaksi DB atau kalkulasi di Controller? Pindahkan ke Service.
- [ ] Apakah ada class UI/HTML/animasi di dalam Service/Model? Hapus segera (Zero UI in Logic).
- [ ] Apakah halaman Index menggunakan `<DataTable />` dan `<RowActions />`?
- [ ] Apakah halaman Create & Edit berbagi komponen form bersama?
