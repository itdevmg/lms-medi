# PRODUCT REQUIREMENT DOCUMENT (PRD)

# LMS – Learning Management System

**Versi:** 1.0  
**Status:** Initial Product Specification  
**Platform:** Web Application  
**Arsitektur:** Laravel Modular Monolith  
**Target Pengguna:** Mahasiswa, Dosen/Instructor, Staff, dan Administrator

---

## 1. Project Overview

### 1.1 Deskripsi Produk

LMS (Learning Management System) adalah platform pembelajaran terpusat yang digunakan untuk mengelola aktivitas pembelajaran akademik di lingkungan kampus serta program pelatihan internal bagi staff atau karyawan.

Sistem harus mendukung dua kebutuhan utama:

1. **Academic Learning:** Pengelolaan pembelajaran mahasiswa berdasarkan program studi, tahun akademik, semester, mata kuliah, kelas, dan dosen.
2. **Staff Learning & Training:** Pengelolaan pelatihan staff berdasarkan departemen, program pelatihan, trainer, peserta, dan evaluasi pembelajaran.

Keduanya menggunakan satu Learning Engine, tetapi tetap memiliki konteks bisnis dan aturan masing-masing.

### 1.2 Tujuan Sistem

- Memusatkan pengelolaan aktivitas pembelajaran dalam satu platform.
- Memudahkan administrator mengelola pengguna, role, permission, dan struktur organisasi.
- Memudahkan dosen atau instructor mengelola materi, tugas, ujian, dan penilaian.
- Memudahkan mahasiswa dan staff mengakses pembelajaran.
- Memantau progress dan hasil pembelajaran.
- Menyediakan laporan pembelajaran yang dapat digunakan sebagai bahan evaluasi.

### 1.3 Prinsip Pengembangan

- Modular Monolith, bukan Microservices.
- Role dan Permission menjadi fondasi akses sistem.
- Academic dan Staff Training memiliki business context berbeda.
- Learning Engine digunakan bersama.
- Setiap modul memiliki tanggung jawab yang jelas.
- Dashboard dikembangkan paling akhir setelah data dan proses bisnis tersedia.
- Prioritaskan MVP dan hindari fitur yang belum dibutuhkan.

---

## 2. Technology Stack

Gunakan teknologi berikut sebagai standar utama pengembangan.

| Layer                | Teknologi                |
| -------------------- | ------------------------ |
| Backend              | Laravel 13               |
| Frontend Integration | Inertia.js               |
| Frontend             | React                    |
| Language             | TypeScript               |
| Styling              | Tailwind CSS             |
| UI Component         | shadcn/ui                |
| Icon                 | Lucide for React         |
| Database             | msql xampp               |
| Architecture         | Laravel Modular Monolith |

### 2.1 Backend – Laravel

Laravel bertanggung jawab terhadap:

- Business logic.
- Authentication dan authorization.
- Database operations.
- Validation.
- API atau Inertia responses.
- File management.
- Notifications.
- Application security.

Gunakan prinsip Laravel yang baik seperti Form Request, Policies, Middleware, Service/Action classes bila dibutuhkan, Eloquent Relationship, dan database transactions.

Jangan menempatkan seluruh business logic di Controller.

### 2.2 Frontend – Inertia + React

React digunakan sebagai frontend utama dengan Inertia sebagai penghubung antara Laravel dan React.

Ketentuan:

- Gunakan TypeScript.
- Pisahkan halaman, komponen, hooks, dan utility.
- Gunakan reusable components.
- Hindari duplikasi UI.
- Gunakan server-side authorization sebagai sumber kebenaran.
- Jangan mengandalkan frontend untuk mengamankan data.

### 2.3 UI – Tailwind CSS + shadcn/ui

Gunakan shadcn/ui sebagai komponen dasar antarmuka.

Komponen yang dapat digunakan:

- Button
- Input
- Select
- Dialog
- Dropdown Menu
- Data Table
- Sheet
- Tabs
- Card
- Badge
- Tooltip
- Form
- Calendar
- Command
- Alert Dialog

Gunakan Lucide React untuk seluruh kebutuhan icon.

Ketentuan desain:

- Modern, clean, minimal, dan profesional.
- Konsisten dalam spacing, typography, radius, dan warna.
- Gunakan layout dashboard dengan sidebar.
- Tabel harus mendukung pencarian, filter, sorting, dan pagination jika relevan.
- Form memiliki validasi dan feedback yang jelas.
- Gunakan loading, empty, error, dan success states.
- Responsive untuk desktop, tablet, dan mobile.

Jangan membuat komponen UI sendiri jika komponen shadcn/ui sudah memenuhi kebutuhan.

---

## 3. User Roles

Sistem memiliki empat kelompok pengguna utama.

### 3.1 Administrator

Bertanggung jawab mengelola keseluruhan sistem.

Hak akses utama:

- Mengelola user.
- Mengelola role dan permission.
- Mengelola organisasi.
- Mengelola tahun akademik dan semester.
- Mengelola course dan class.
- Mengelola enrollment.
- Mengakses laporan.
- Mengelola konfigurasi sistem.

### 3.2 Instructor / Dosen / Trainer

Bertanggung jawab mengelola aktivitas pembelajaran.

Hak akses utama:

- Mengakses kelas yang ditugaskan.
- Mengelola materi pembelajaran.
- Membuat assignment.
- Membuat quiz dan exam.
- Memeriksa submission.
- Memberikan nilai dan feedback.
- Memantau progress peserta.
- Membuat pengumuman pada kelas yang dikelola.

### 3.3 Student / Mahasiswa

Bertanggung jawab mengikuti kegiatan pembelajaran akademik.

Hak akses utama:

- Melihat mata kuliah dan kelas yang diikuti.
- Mengakses materi pembelajaran.
- Mengikuti quiz dan exam.
- Mengumpulkan assignment.
- Melihat nilai.
- Memantau progress pembelajaran.
- Melihat pengumuman.

### 3.4 Staff

Bertanggung jawab mengikuti program pelatihan internal.

Hak akses utama:

- Melihat program training yang ditugaskan.
- Mengakses materi pelatihan.
- Mengikuti quiz atau assessment.
- Mengumpulkan tugas jika tersedia.
- Melihat hasil evaluasi.
- Memantau progress pelatihan.

**Catatan:** Role bukan satu-satunya penentu akses. Gunakan permission granular agar hak akses dapat dikonfigurasi sesuai kebutuhan organisasi.

---

## 4. Core System Modules

### 4.1 Authentication

Modul autentikasi merupakan prasyarat agar administrator dan pengguna dapat mengakses sistem.

Fitur:

- Login.
- Logout.
- Forgot password.
- Reset password.
- Session management.
- Authentication middleware.

Acceptance criteria:

- Pengguna yang belum login tidak dapat mengakses halaman terlindungi.
- Pengguna hanya dapat mengakses halaman sesuai hak aksesnya.
- Password disimpan menggunakan mekanisme hashing yang aman.

### 4.2 Role Management

Mengelola kelompok hak akses pengguna.

Fitur:

- List role.
- Create role.
- Edit role.
- Delete role.
- Assign permission ke role.
- Melihat jumlah pengguna pada setiap role.

Acceptance criteria:

- Administrator dapat membuat dan mengubah role.
- Role dapat memiliki banyak permission.
- Role yang masih digunakan tidak dapat dihapus tanpa penanganan relasi pengguna.
- Role sistem yang bersifat wajib dapat dilindungi dari penghapusan.

### 4.3 Permission Management

Mengelola izin akses secara granular.

Contoh permission:

- users.view
- users.create
- users.update
- users.delete
- roles.view
- roles.create
- roles.update
- courses.view
- courses.create
- courses.update
- assignments.create
- assignments.grade
- reports.view

Acceptance criteria:

- Permission dapat dikelompokkan berdasarkan modul.
- Permission dapat diberikan kepada role.
- Backend melakukan pemeriksaan permission.
- Frontend menampilkan menu dan action sesuai permission.
- Pengguna tidak dapat mengakses endpoint hanya dengan memanipulasi frontend.

### 4.4 User Management

Mengelola seluruh akun pengguna.

Fitur:

- List user.
- Create user.
- Edit user.
- Delete atau deactivate user.
- Assign role.
- Search dan filter.
- Pagination.
- User detail.
- Status active/inactive.

Data pengguna minimal:

- Name.
- Email.
- Password atau mekanisme pembuatan akun.
- Role.
- Status.
- Profile information.

Data tambahan seperti NIM, NIP, employee number, department, dan program studi dikelola melalui profil atau relasi domain yang sesuai, bukan memaksakan seluruh atribut ke tabel user.

Acceptance criteria:

- Administrator dapat mengelola akun.
- Email harus unik.
- User dapat memiliki role sesuai kebijakan sistem.
- User nonaktif tidak dapat melakukan autentikasi.
- Penghapusan user tidak boleh merusak riwayat pembelajaran.

### 4.5 Organization Management

Mengelola struktur organisasi yang menjadi konteks pembelajaran.

Academic context:

- Institution.
- Faculty.
- Department.
- Study Program.

Staff context:

- Organization.
- Department.
- Division (jika dibutuhkan).

Acceptance criteria:

- Struktur organisasi dapat dikelola.
- Pengguna dapat dihubungkan dengan struktur yang sesuai.
- Data academic dan staff tidak boleh dipaksakan memiliki aturan bisnis yang sama.

### 4.6 Academic Management

Mengelola periode akademik.

Fitur:

- Academic Year.
- Semester.
- Active academic period.
- Academic period history.

Acceptance criteria:

- Administrator dapat membuat tahun akademik.
- Semester dapat dikaitkan dengan tahun akademik.
- Sistem dapat menentukan periode akademik aktif.
- Data pembelajaran periode sebelumnya tetap dapat diakses sesuai permission.

### 4.7 Course Management

Course adalah unit utama pembelajaran.

Fitur:

- Create course.
- Edit course.
- Delete/archive course.
- Course category.
- Course code.
- Course description.
- Learning objectives.
- Course thumbnail.
- Course status: Draft, Published, Archived.

Course dapat memiliki dua konteks:

- Academic Course.
- Staff Training Course.

Acceptance criteria:

- Course dapat dibuat dan dikelola.
- Course memiliki status publikasi.
- Course dapat memiliki banyak module dan lesson.
- Course yang telah memiliki riwayat pembelajaran tidak dihapus secara sembarangan.

### 4.8 Class Management

Class merupakan kelompok peserta yang mengikuti course dalam konteks tertentu.

Academic class dapat memiliki:

- Course.
- Academic year.
- Semester.
- Instructor.
- Students.
- Class schedule (jika dibutuhkan).

Staff training class dapat memiliki:

- Training program.
- Trainer.
- Participants.
- Training period.

Acceptance criteria:

- Class dapat dibuat dan dikelola.
- Instructor dapat ditugaskan ke class.
- Peserta dapat ditambahkan ke class.
- Instructor hanya dapat mengelola class yang menjadi tanggung jawabnya, kecuali diberikan permission lebih luas.

### 4.9 Learning Content Management

Mengelola materi pembelajaran.

Struktur:

Course → Module → Lesson → Learning Material.

Jenis konten:

- Rich text.
- PDF.
- Video.
- Document.
- External link.
- Attachment.

Fitur:

- Create module.
- Create lesson.
- Reorder module dan lesson.
- Upload file.
- Preview content.
- Publish/unpublish content.

Acceptance criteria:

- Course dapat memiliki banyak module.
- Module dapat memiliki banyak lesson.
- Urutan materi dapat diatur.
- File disimpan melalui storage, sedangkan metadata file disimpan di database.
- Akses file mengikuti aturan permission dan enrollment.

### 4.10 Enrollment Management

Mengatur hubungan peserta dengan course atau class.

Jenis enrollment:

- Student Enrollment.
- Staff Training Assignment.

Status enrollment:

- Pending.
- Active.
- Completed.
- Dropped.
- Suspended.

Acceptance criteria:

- Peserta hanya dapat mengakses course sesuai enrollment.
- Enrollment terhubung dengan user dan konteks course/class.
- Riwayat enrollment tetap tersimpan.
- Perubahan status enrollment tidak menghapus progress sebelumnya.

### 4.11 Assignment Management

Mengelola tugas pembelajaran.

Fitur:

- Create assignment.
- Edit assignment.
- Assignment description.
- Attachment.
- Deadline.
- Maximum score.
- Submission.
- Submission status.
- Feedback.
- Grading.

Status submission:

- Not Submitted.
- Submitted.
- Late.
- Graded.
- Returned for Revision.

Acceptance criteria:

- Instructor dapat membuat assignment pada class yang dikelola.
- Peserta dapat mengirim submission.
- Sistem mencatat waktu pengumpulan.
- Instructor dapat memberikan nilai dan feedback.
- Submission memiliki riwayat perubahan bila diperlukan.

### 4.12 Quiz & Exam Management

Mengelola evaluasi pembelajaran.

Jenis pertanyaan:

- Multiple Choice.
- True/False.
- Short Answer.
- Essay.

Fitur:

- Question Bank.
- Quiz Creation.
- Question Management.
- Answer Options.
- Correct Answer.
- Time Limit.
- Maximum Attempts.
- Passing Score.
- Randomized Questions (opsional).
- Quiz Attempt.
- Quiz Result.

Acceptance criteria:

- Instructor dapat membuat quiz.
- Peserta dapat mengikuti quiz sesuai jadwal dan aturan.
- Sistem menyimpan jawaban peserta.
- Soal objektif dapat dinilai otomatis.
- Essay dapat dinilai manual.
- Hasil attempt tersimpan sebagai riwayat.

### 4.13 Grading & Gradebook

Mengelola hasil penilaian.

Fitur:

- Assignment grading.
- Quiz grading.
- Manual grading.
- Auto grading.
- Gradebook.
- Final score.
- Feedback.
- Grade history.

Acceptance criteria:

- Nilai dapat dilihat oleh peserta yang berhak.
- Instructor dapat mengelola nilai class yang menjadi tanggung jawabnya.
- Perubahan nilai tercatat dalam audit log.
- Bobot penilaian dapat dikonfigurasi jika diperlukan.

### 4.14 Learning Progress

Mengelola progress pembelajaran.

Data yang dilacak:

- Lesson completion.
- Course progress.
- Assignment completion.
- Quiz completion.
- Last accessed lesson.
- Learning history.

Acceptance criteria:

- Sistem mencatat progress peserta.
- Progress course dihitung berdasarkan aturan yang konsisten.
- Peserta dapat melihat progress miliknya.
- Instructor dan administrator dapat melihat progress sesuai permission.
- Riwayat tetap tersimpan meskipun periode pembelajaran telah berakhir.

### 4.15 Announcement & Notification

Mengelola komunikasi pembelajaran.

Announcement:

- Global announcement.
- Course announcement.
- Class announcement.
- Training announcement.

Notification:

- Assignment created.
- Assignment deadline.
- Submission received.
- Grade published.
- New learning material.
- New announcement.

Acceptance criteria:

- Pengguna menerima notifikasi sesuai konteks dan aksesnya.
- Notifikasi memiliki status read/unread.
- Riwayat notifikasi tersimpan.
- Email notification dapat dikembangkan untuk kebutuhan penting.

### 4.16 Reports & Analytics

Menyediakan laporan operasional.

Jenis laporan:

- User Report.
- Course Report.
- Enrollment Report.
- Learning Progress Report.
- Assignment Report.
- Quiz Report.
- Grade Report.
- Training Report.

Acceptance criteria:

- Administrator dapat melihat laporan sesuai permission.
- Laporan dapat difilter berdasarkan periode, course, class, atau organisasi.
- Data laporan harus berasal dari data transaksi sebenarnya.
- Export CSV/Excel dapat dikembangkan sesuai kebutuhan.

### 4.17 Dashboard

Dashboard dikembangkan paling akhir setelah modul utama tersedia.

Dashboard harus menampilkan informasi berdasarkan role.

Admin:

- Total users.
- Total courses.
- Total classes.
- Active enrollments.
- Learning statistics.
- Recent activities.

Instructor:

- My classes.
- My courses.
- Pending submissions.
- Upcoming assignments.
- Student progress.

Student:

- Enrolled courses.
- Learning progress.
- Upcoming assignments.
- Upcoming quizzes.
- Recent grades.

Staff:

- Assigned training.
- Training progress.
- Upcoming assessments.
- Completed training.

Acceptance criteria:

- Dashboard menampilkan data sesuai role.
- Dashboard menggunakan data aktual.
- Tidak ada data dummy yang dianggap sebagai data produksi.
- Dashboard tidak dibangun sebelum sumber data modul terkait tersedia.

---

## 5. Business Context & Domain Separation

Sistem harus memiliki dua domain utama yang menggunakan Learning Engine bersama.

### 5.1 Academic Domain

Digunakan untuk kegiatan pembelajaran mahasiswa.

Alur utama:

Academic Year → Semester → Study Program → Course → Class → Instructor → Student → Enrollment → Learning Activities → Grades.

Aturan bisnis:

- Course terhubung dengan konteks akademik.
- Class berada dalam periode akademik.
- Mahasiswa mengikuti class.
- Dosen mengelola class yang ditugaskan.
- Penilaian dapat menjadi bagian dari proses akademik.

### 5.2 Staff Training Domain

Digunakan untuk pelatihan karyawan.

Alur utama:

Organization → Department → Training Program → Training Class → Trainer → Staff Participant → Enrollment → Learning Activities → Evaluation.

Aturan bisnis:

- Training dapat ditugaskan kepada staff.
- Peserta dapat berasal dari departemen berbeda.
- Training tidak harus mengikuti semester.
- Evaluasi training dapat memiliki aturan tersendiri.
- Sertifikat dapat menjadi pengembangan lanjutan.

### 5.3 Shared Learning Engine

Kedua domain menggunakan modul bersama:

- Course Content.
- Module.
- Lesson.
- Learning Material.
- Enrollment.
- Assignment.
- Quiz.
- Assessment.
- Progress.
- Notification.

**Penting:** Jangan membuat dua sistem LMS yang sepenuhnya terpisah. Gunakan satu Learning Engine, tetapi pertahankan aturan Academic dan Staff pada domain masing-masing.

---

## 6. System Architecture

Gunakan pendekatan **Modular Monolith** pada Laravel.

Setiap modul memiliki batas tanggung jawab yang jelas dan dapat dikembangkan secara bertahap.

Rekomendasi pembagian modul:

1. Identity – Authentication, User, Role, Permission.
2. Organization – Institution, Department, Faculty, Division.
3. Academic – Academic Year, Semester, Study Program.
4. Course – Course, Category, Class.
5. Learning – Module, Lesson, Learning Material.
6. Enrollment – Enrollment dan peserta.
7. Assessment – Assignment, Quiz, Question, Submission, Attempt.
8. Grading – Score, Gradebook, Feedback.
9. Training – Staff Training dan evaluasi.
10. Notification – Announcement dan Notification.
11. Reporting – Laporan dan analytics.
12. Shared – Helper, common utilities, dan komponen lintas modul.

Ketentuan arsitektur:

- Hindari circular dependencies antar-modul.
- Modul tidak boleh mengakses internal modul lain secara sembarangan.
- Gunakan interface atau contract bila komunikasi antarmodul membutuhkan abstraksi.
- Setiap modul harus memiliki tanggung jawab bisnis yang jelas.
- Jangan memecah aplikasi menjadi Microservices pada tahap awal.
- Gunakan struktur folder yang konsisten dan mudah dipahami developer lain.

Agent harus terlebih dahulu memeriksa struktur project Laravel yang sudah ada sebelum menentukan struktur folder final. Jangan memindahkan atau mengubah struktur project secara besar-besaran tanpa alasan teknis yang jelas.

---

## 7. Development Roadmap

Pengembangan harus mengikuti dependency dan prioritas berikut.

**Dashboard wajib dikerjakan paling akhir.**

### Phase 1 – Foundation & Access Management

1. Authentication.
2. Role Management.
3. Permission Management.
4. User Management.
5. User Profile.
6. Authorization Middleware dan Policies.

Output: Sistem dapat mengelola akun dan hak akses.

### Phase 2 – Organization & Academic Foundation

1. Institution.
2. Faculty.
3. Department.
4. Study Program.
5. Academic Year.
6. Semester.

Output: Struktur organisasi dan akademik tersedia.

### Phase 3 – Course & Class Management

1. Course Management.
2. Course Category.
3. Class Management.
4. Instructor Assignment.
5. Class Participants.

Output: Course dan class dapat dikelola.

### Phase 4 – Learning Content

1. Module Management.
2. Lesson Management.
3. Learning Material.
4. File Upload.
5. Content Publishing.

Output: Materi pembelajaran dapat dibuat dan diakses.

### Phase 5 – Enrollment

1. Student Enrollment.
2. Staff Training Assignment.
3. Enrollment Status.
4. Learning Access Control.

Output: Peserta memiliki akses pembelajaran yang sesuai.

### Phase 6 – Learning Activities

1. Assignment Management.
2. Assignment Submission.
3. Quiz Management.
4. Question Bank.
5. Quiz Attempts.

Output: Aktivitas pembelajaran dapat dilakukan.

### Phase 7 – Grading

1. Auto Grading.
2. Manual Grading.
3. Gradebook.
4. Feedback.
5. Final Score.

Output: Sistem penilaian berjalan.

### Phase 8 – Learning Progress

1. Lesson Progress.
2. Course Progress.
3. Completion Status.
4. Learning History.

Output: Progress peserta dapat dipantau.

### Phase 9 – Communication

1. Announcement.
2. Notification.
3. Read/Unread Status.
4. Email Notification.

Output: Komunikasi pembelajaran tersedia.

### Phase 10 – Reporting

1. User Report.
2. Course Report.
3. Enrollment Report.
4. Progress Report.
5. Assignment Report.
6. Grade Report.
7. Training Report.

Output: Administrator dapat melakukan evaluasi sistem.

### Phase 11 – Dashboard & Finalization

1. Admin Dashboard.
2. Instructor Dashboard.
3. Student Dashboard.
4. Staff Dashboard.
5. Integration Testing.
6. UI Refinement.
7. Security Review.
8. Performance Review.

Output: Sistem siap untuk tahap deployment dan penggunaan produksi.

---

## 8. Sidebar & Navigation Structure

Sidebar harus bersifat dinamis berdasarkan role dan permission.

### Admin

- Overview
  - Dashboard
- Learning Management
  - Courses
  - Classes
  - Learning Materials
  - Enrollment
- Learning Activities
  - Assignments
  - Quizzes & Exams
  - Grades
- Communication
  - Announcements
  - Notifications
- Management
  - Organization
  - Academic Management
  - User Management
  - Role Management
  - Permission Management
- Reports
  - Reports & Analytics
- System
  - Settings

### Instructor

- Dashboard
- My Courses
- My Classes
- Learning Materials
- Assignments
- Quizzes & Exams
- Grades
- Announcements
- Notifications

### Student

- Dashboard
- My Learning
- My Classes
- Learning Materials
- Assignments
- Quizzes & Exams
- My Grades
- Announcements
- Notifications

### Staff

- Dashboard
- My Learning
- Training Programs
- Learning Materials
- Assignments
- Assessments
- My Results
- Announcements
- Notifications

Menu yang tidak memiliki akses tidak boleh ditampilkan kepada pengguna.

---

## 9. Database & Data Management Principles

Database harus dirancang berdasarkan relasi dan kebutuhan bisnis, bukan sekadar mengikuti tampilan UI.

Prinsip:

- Gunakan foreign key untuk relasi yang relevan.
- Gunakan unique constraint untuk data yang harus unik.
- Gunakan index untuk kolom yang sering dicari atau difilter.
- Gunakan database transaction untuk operasi yang melibatkan beberapa tabel.
- Gunakan soft delete bila data perlu dipertahankan.
- Pisahkan data identitas user dengan data domain mahasiswa dan staff.
- Hindari menyimpan data turunan yang dapat dihitung ulang tanpa alasan.
- Simpan riwayat penting seperti nilai, enrollment, dan progress.
- Gunakan timestamps secara konsisten.

Tabel konseptual yang mungkin dibutuhkan:

**Identity**

- users
- roles
- permissions
- role_user / user_roles
- permission_role / role_permissions

**Organization & Academic**

- institutions
- faculties
- departments
- study_programs
- academic_years
- semesters
- student_profiles
- staff_profiles

**Course & Learning**

- courses
- course_categories
- classes
- class_instructors
- modules
- lessons
- learning_materials

**Enrollment**

- enrollments

**Assessment**

- assignments
- assignment_submissions
- quizzes
- questions
- question_options
- quiz_attempts
- quiz_answers

**Grading & Progress**

- grades
- grade_items
- lesson_progress
- course_progress

**Communication**

- announcements
- notifications

Daftar ini merupakan rancangan konseptual awal, bukan instruksi untuk membuat semua tabel sekaligus. Agent harus memvalidasi relasi, kebutuhan domain, dan potensi duplikasi sebelum membuat migration.

---

## 10. Security & Authorization

Security merupakan kebutuhan wajib, bukan fitur tambahan.

Ketentuan:

- Gunakan authentication Laravel.
- Gunakan authorization melalui Policies, Gates, atau permission system.
- Validasi seluruh input pada backend.
- Cegah IDOR (Insecure Direct Object Reference).
- Batasi akses materi berdasarkan enrollment.
- Instructor hanya dapat mengelola kelas yang menjadi tanggung jawabnya.
- Student dan staff hanya dapat melihat data miliknya.
- Password harus di-hash.
- File upload harus divalidasi berdasarkan tipe dan ukuran.
- File privat tidak boleh dapat diakses melalui URL publik tanpa pemeriksaan akses.
- Catat perubahan penting, terutama perubahan nilai dan permission.
- Jangan mempercayai role atau permission yang dikirim dari frontend.

---

## 11. Non-Functional Requirements

### Performance

- Gunakan pagination pada tabel dengan data besar.
- Hindari N+1 query.
- Gunakan eager loading bila relevan.
- Optimalkan query dan index.
- Gunakan caching jika memang dibutuhkan.

### Maintainability

- Struktur kode harus konsisten.
- Gunakan naming convention yang jelas.
- Pisahkan business logic dari presentation layer.
- Hindari file Controller yang terlalu besar.
- Buat reusable component untuk kebutuhan frontend.
- Dokumentasikan aturan bisnis yang kompleks.

### Reliability

- Gunakan transaction untuk proses kritis.
- Pertahankan riwayat pembelajaran.
- Pastikan operasi penting memiliki validasi.
- Siapkan strategi backup dan recovery.

### Usability

- Navigasi mudah dipahami.
- Form tidak membingungkan.
- Tampilkan pesan error yang jelas.
- Berikan konfirmasi untuk tindakan destruktif.
- Pastikan tampilan responsive.

---

## 12. Testing Requirements

Setiap modul wajib memiliki pengujian sesuai kebutuhan.

Jenis testing:

- Feature Test.
- Unit Test.
- Authorization Test.
- Validation Test.
- Integration Test.
- Frontend Interaction Test.

Contoh skenario:

1. Admin dapat membuat role.
2. Admin dapat memberikan permission kepada role.
3. User tanpa permission tidak dapat mengakses endpoint tertentu.
4. Instructor tidak dapat mengakses class milik instructor lain.
5. Student tidak dapat melihat submission milik student lain.
6. Staff tidak dapat mengakses training yang tidak ditugaskan kepadanya.
7. Peserta tidak dapat mengumpulkan assignment setelah deadline jika aturan assignment melarangnya.
8. Nilai yang diubah tercatat dalam audit log.

---

## 13. MVP Scope

Prioritaskan fitur yang membuat alur pembelajaran inti dapat berjalan.

**Wajib untuk MVP:**

- Authentication.
- Role Management.
- Permission Management.
- User Management.
- Organization.
- Academic Year dan Semester.
- Course Management.
- Class Management.
- Learning Content.
- Enrollment.
- Assignment.
- Quiz.
- Grading.
- Learning Progress.
- Announcement.
- Notification dasar.
- Dashboard sesuai role.

**Dapat dikembangkan setelah MVP:**

- Live chat.
- Video conference.
- Gamification.
- AI learning assistant.
- Advanced analytics.
- Certificate automation.
- Advanced question randomization.
- Learning recommendation.
- Integrasi eksternal.

Jangan mengimplementasikan fitur lanjutan sebelum fondasi LMS berjalan dengan baik.

---

## 14. Instructions for AI Coding Agent

Bagian ini merupakan instruksi kerja wajib bagi AI agent yang akan mengembangkan sistem.

### 14.1 Sebelum Memulai

1. Periksa seluruh struktur project yang tersedia.
2. Identifikasi versi Laravel, React, Inertia, Tailwind, dan package yang sudah terpasang.
3. Periksa konfigurasi database.
4. Periksa authentication yang sudah tersedia.
5. Periksa komponen UI yang sudah tersedia.
6. Identifikasi fitur yang sudah dibuat agar tidak membuat duplikasi.
7. Sampaikan temuan dan rencana implementasi sebelum melakukan perubahan besar.

Jangan mengasumsikan project masih kosong.

### 14.2 Development Rules

- Ikuti technology stack yang telah ditentukan.
- Gunakan TypeScript pada frontend.
- Gunakan shadcn/ui untuk komponen UI.
- Gunakan Lucide React untuk icon.
- Ikuti struktur Modular Monolith Laravel.
- Pisahkan business logic dari Controller.
- Terapkan authorization di backend.
- Gunakan reusable components.
- Jangan membuat data dummy untuk menggantikan data produksi.
- Jangan mengubah dependency atau konfigurasi project tanpa alasan.
- Jangan menghapus fitur existing tanpa persetujuan.
- Jangan membuat semua modul sekaligus.

### 14.3 Development Workflow

Untuk setiap modul, lakukan urutan berikut:

1. Analisis kebutuhan bisnis.
2. Identifikasi dependency modul.
3. Tentukan struktur data dan relasi.
4. Tentukan permission yang diperlukan.
5. Rancang alur pengguna.
6. Implementasikan backend.
7. Implementasikan frontend.
8. Integrasikan backend dan frontend.
9. Buat testing.
10. Periksa hasil dan dokumentasikan.

Selesaikan satu modul secara end-to-end sebelum melanjutkan ke modul berikutnya, kecuali ada dependency yang mengharuskan pengerjaan bersama.

### 14.4 UI/UX Rules

- Gunakan satu design system yang konsisten.
- Prioritaskan reusable components.
- Gunakan Data Table untuk halaman pengelolaan data.
- Gunakan Dialog atau Sheet untuk form sesuai kompleksitas.
- Gunakan Alert Dialog untuk konfirmasi tindakan destruktif.
- Gunakan Skeleton atau loading indicator.
- Sediakan empty state.
- Sediakan error state.
- Pastikan layout responsive.
- Hindari UI yang terlalu ramai.

### 14.5 Scope Control

Agent tidak boleh:

- Mengimplementasikan semua modul sekaligus.
- Membuat dashboard sebelum modul utama selesai.
- Menambahkan fitur yang tidak ada dalam PRD tanpa alasan dan persetujuan.
- Menggabungkan seluruh business logic ke dalam satu Controller.
- Membuat struktur database tanpa memeriksa relasi dan domain.
- Mengubah arsitektur project secara besar-besaran tanpa analisis.

Jika menemukan kebutuhan yang belum dijelaskan, agent harus menyampaikan asumsi dan meminta konfirmasi apabila keputusan tersebut berdampak besar terhadap arsitektur atau business logic.

---

## 15. Definition of Done

Sebuah modul dinyatakan selesai apabila:

- Business logic sudah berjalan.
- Database dan relasi sudah benar.
- Backend validation sudah tersedia.
- Authorization sudah diterapkan.
- UI sudah terintegrasi.
- Loading, empty, error, dan success state tersedia.
- Tidak ada error kritis.
- Testing utama berhasil.
- Tidak merusak modul lain.
- Dokumentasi perubahan tersedia.

---

## 16. Final Product Vision

LMS ini diharapkan menjadi satu platform pembelajaran yang mampu melayani kebutuhan akademik kampus sekaligus pelatihan internal staff.

Prioritas utamanya adalah membangun fondasi sistem yang kuat, modular, aman, dan mudah dikembangkan.

Fokus pengembangan:

**Identity & Access → Organization → Course & Class → Learning Content → Enrollment → Assessment → Grading → Progress → Communication → Reporting → Dashboard.**

Prinsip utama: bangun sistem berdasarkan dependency dan kebutuhan bisnis, bukan berdasarkan urutan tampilan halaman.

**Dokumen ini menjadi acuan utama AI coding agent selama proses pengembangan LMS. Setiap perubahan besar terhadap scope, arsitektur, atau business rules harus dianalisis terlebih dahulu sebelum diimplementasikan.**
