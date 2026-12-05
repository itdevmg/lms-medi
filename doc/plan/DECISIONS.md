# 📌 Keputusan Teknis (Decision Log)

Status: ✅ Diputuskan · 🟡 Usulan / menunggu konfirmasi · ⛔ Digantikan (tetap dicatat sebagai riwayat). Item 🟡 **tidak boleh dianggap final** sebelum dikonfirmasi; ubah statusnya di sini setelah diputuskan.

## Diputuskan (✅)
| # | Keputusan | Alasan / Catatan |
| :-: | :--- | :--- |
| D2 | Student & Instructor = role akses **dan** profil terpisah (`student_profiles`, `instructor_profiles`; dulu `staff_profiles`, D100) | `users` hanya identitas & kredensial |
| D3 | Satu tabel `courses` dengan kolom `context` (kini hanya Academic) | Awalnya dua domain; disederhanakan oleh D92 |
| D4 | Test di MySQL `lms_test`; `TestCase` menolak DB non-`_test` | Paritas dengan produksi + melindungi `lms` |
| D5 | `db:backup` tidak menghapus cadangan lama; hanya melaporkan | Aturan: tidak ada penghapusan tanpa izin |
| D6 | `.agents/` dan `AGENTS.md` tetap di `.gitignore` | Permintaan pengguna |
| D7 | Tanpa UI/className/ikon di logika murni; pemetaan tampilan di frontend | Clean code & DRY |
| D8a | Rich text konten instructor: **Tiptap/ProseMirror + toolbar buatan sendiri**; HTML disanitasi allow-list di server (HTMLPurifier); editor dimuat lazy; versi dikunci | Opsi B |
| D8b | Jawaban peserta (short answer, essay): **teks biasa** di MVP | Keamanan & penilaian otomatis |
| D9 | Video hanya lewat **tautan embed** host tepercaya (YouTube unlisted/Vimeo/Drive); tidak pernah dari server aplikasi | Selaras laporan §4 |
| D11 | Zona waktu **WITA** (`Asia/Makassar`); DB & API ISO-8601 UTC | Permintaan pengguna; Bali = WITA |
| D18 | Entitas master sederhana memakai `CrudService`/`CrudController`/`CrudRoutes` + `ResourceForm`/`ResourceIndex` | DRY |
| D19 | Permission satu set per modul, bukan per entitas | KISS |
| D20 | `Division` tidak dibuat; unit bisnis = organisasi + departemen + jabatan | YAGNI |
| D21 | Konteks class diturunkan dari course; class hanya untuk course Published; hanya course Draft yang boleh dihapus | Mencegah data ganda |
| D22 | Course & class dikelola Super Admin/pemegang izin; instructor melihat class yang diampu (`Teaching`) | Dipertahankan; **diperluas** oleh D27 (Admin Cabang) |
| D23 | Thumbnail course di disk privat, dilayani rute ber-auth | Sesuai `06-FILE-UPLOAD-STORAGE.md` |
| D24 | Peserta membaca konten setelah M5 (enrollment aktif); sebelum itu hanya pengelola | Gerbang akses = enrollment |
| D25 | Unggah video ditunda | YAGNI; selaras D9 |

## Dari Laporan Kajian Teknis v2.2 (✅ sebagai arah; angka & anggaran menunggu konfirmasi §🟡)
| # | Keputusan | Rujukan laporan | Catatan implementasi |
| :-: | :--- | :--- | :--- |
| D26 | **Laporan v2.2 menjadi acuan kebutuhan bersama PRD; bila bertentangan, laporan (lebih baru) berlaku** | seluruh | `LAPORAN-V2.2.md` |
| D27 | **Peran melekat pada konteks organisasi/cabang**; peran: Super Admin, Admin Cabang, Admin Unit/HR, Dosen/Instruktur, Trainer, Atasan, Mahasiswa, Staff baru | Bab 3.1 | M2b. **Menggantikan D1.** Peran **sudah ditambahkan** & **data** terisolasi per cakupan (Tahap A ✅); **izin per konteks via Spatie `teams`** = Tahap B (D58, menunggu persetujuan) |
| D28 | Setiap tabel data inti membawa **`organization_id`** (+ **`branch_id`** bila relevan); global scope + Policy; **test akses negatif lintas cabang** di CI; akses lintas cabang hanya peran pusat dan **tercatat di audit** | Bab 4.1 | M2b |
| D29 | Organisasi: Mediterranean Bali (**5 cabang**), PT Las Olas Indonesia, E-Work Indonesia, MEDI GROUP, LSP Pariwisata Bali — **LSP hanya onboarding** (sertifikasi di luar cakupan) | Bab 1.1 | M2b |
| D30 | **Konten bersama, kelas terpisah:** template course pusat dipakai 5 cabang; materi lokal per kelas | Bab 3.4 | M4b |
| D31 | Login dengan **email/NIM/NIP** | Bab 3.2 #1 | M12 |
| D32 | **MFA wajib untuk admin** (dosen dianjurkan/wajib — putuskan) **sebelum pilot**. **Menggantikan D14** | Bab 3.2, 10.1 | M12 |
| D33 | **Rate limit per akun** (bukan per IP) + whitelist IP cabang (NAT). Lockout IP-saja yang ada sekarang diganti | Bab 8.1, 10.1 | M12 |
| D34 | **Infrastruktur produksi hybrid HA:** 4 VPS Hostinger berbasis Docker (LB KVM 1, 2× aplikasi KVM 8, DB KVM 4) + Biznet Gio NEO Object Storage; staging KVM 2; Cloudflare; **Redis + Horizon**; PHP 8.4, MySQL 8.4 LTS | Bab 7 | M14; `doc/ops/01` |
| D35 | **Semua file di object storage S3 privat** (presigned upload, signed URL berbatas waktu); **tidak ada file pengguna di disk server aplikasi**; batas unggah default **10 MB**; kompresi gambar di klien (≤1.600 px) | Bab 4, 6.3, 8.1 | M14, M6; **menggantikan** disk lokal pada konfigurasi produksi |
| D36 | **Retensi:** log aktivitas diringkas/diarsipkan setelah 1 tahun; file tugas diarsipkan setelah 2 semester. **Arsip bukan penghapusan** — pemindahan/penghapusan data lama tetap butuh persetujuan tertulis (D5/AGENTS §7) | Bab 6.3 | M8, M14 |
| D37 | **Ujian serentak:** soal dimuat sekali; autosave **upsert** `(attempt, soal)`; buffer di browser; **timer di server**; submit **idempoten**; penilaian di queue; acak soal & opsi; bank soal > jumlah tampil | Bab 8.2 | M6 |
| D38 | **Mobile-first** untuk halaman peserta; anggaran JS awal < 200 KB gz, LCP < 2,5 dtk, INP < 200 ms; PWA tanpa offline ujian; builder/laporan desktop-first | Bab 9 | `doc/ops/04` |
| D39 | **Audit Log masuk MVP:** perubahan nilai, akses lintas cabang, perubahan role, login admin | Bab 3.2 #12 | M2b, M7, M12 |
| D40 | **Ditunda:** versi/riwayat materi, bukti PDF onboarding, sign-off atasan, SSO, notifikasi WhatsApp, analitik lanjutan, integrasi sistem lain | Bab 3.2 | — |
| D41 | **Di luar cakupan:** SIAKAD, absensi/HR/penggajian, sertifikasi LSP, live class (tautan Meet/Zoom dari lesson); data diimpor via Excel | Bab 1.2 | — |
| D42 | **Backup:** harian terenkripsi + binlog ke object storage akun berbeda; uji restore bulanan (3 bulan pertama) lalu per kuartal; **RPO ≤ 1 jam, RTO ≤ 4 jam** (perlu disepakati); cadangan lama tidak dihapus tanpa izin | Bab 11 | M14; `doc/ops/03` |
| D43 | **Go-live bertahap:** pilot 1 cabang + 1 unit, lalu rollout setelah load test & uji failover lulus; checklist `doc/ops/05` | Bab 12, Lampiran B | — |
| D44 | Label UI konteks `staff_training` menjadi **"Staff Onboarding"** (nilai enum tidak berubah) | Bab 1.1 | M3 (label) |
| D45 | Email via **layanan email transaksional** (SPF/DKIM/DMARC); sendmail hosting tidak dipakai. Local: `MAIL_MAILER=log` | Bab 4 | M9; menggantikan D12 |
| D46 | Data kepegawaian sensitif (gaji, dokumen pribadi) **tidak disimpan di LMS**; hanya data yang dibutuhkan LMS | Bab 10.2 | semua |
| D47 | Tenggat onboarding **relatif** dari tanggal mulai kerja; acknowledgement SOP mencatat **versi dokumen** dan waktu | Bab 3.3 | M13 |

## Digantikan (⛔, tetap sebagai riwayat)
| # | Keputusan lama | Digantikan oleh |
| :-: | :--- | :--- |
| D1 | Super Admin = administrator; tanpa role `admin`; role bawaan `super_admin, instructor, student, staff` | **D27** — peran Admin Cabang/Admin Unit/Trainer/Atasan ditambahkan; Super Admin tetap peran pusat tertinggi |
| D12 | Email: SMTP via `.env` | **D45** |
| D14 | MFA Super Admin dipertimbangkan sebelum produksi (P2) | **D32** (wajib sebelum pilot) |
| D16/D17 | Retensi & offsite backup "ditetapkan sebelum produksi" | **D36**, **D42** (arah ditetapkan; angka disepakati manajemen) |

## Diputuskan pada M4b
| # | Keputusan | Catatan |
| :-: | :--- | :--- |
| D62 | **Template pusat = course dengan `is_template`**, tanpa cabang; hanya pemegang `course.template` yang menandai. Materi inti template hanya diubah pengelola pusat (`course.template`/`learning.manage_all`/Super Admin) | M4b |
| D63 | **Materi lokal = `learning_materials.class_id`** (bukan tabel baru), memakai struktur lesson yang sama; dikelola pengampu kelas itu | Menghindari penggandaan struktur |
| D64 | Materi lokal kelas lain tidak terlihat (404), bukan sekadar terlarang; peserta M5 = materi inti + materi lokal kelasnya | `ContentVisibility` |
| D65 | Course milik satu cabang hanya untuk kelas cabang itu; template/pusat untuk semua cabang organisasinya | `ClassRoomService` |
| D66 | **Mediterranean Bali (kampus: mahasiswa + dosen, 5 cabang) dan Mediterranean Corporate (karyawan fungsional) adalah dua organisasi berbeda.** Kode kampus tetap `UNI` (kompatibel data lama), Corporate `MCORP` tanpa cabang kampus | Arahan pengguna, 12 Nov 2026 |
| D67 | Enrollment unik per (peserta, class); keluar = status Dropped, bukan hapus; daftar ulang memakai baris yang sama (riwayat utuh). Hanya status Active membuka materi | M5 |
| D68 | Bergabung dengan kode selalu masuk Pending (antrean persetujuan); kode milik cabang lain tidak ditemukan; percobaan dibatasi per akun | M5, laporan v2.2 Bab 5 |
| D69 | M6 dibagi: **M6a** Assignment & Submission, **M6b** Question Bank/Quiz/Attempt (ujian serentak butuh desain & uji sendiri). Hak mengelola isi class satu sumber: `ClassRoomPolicy::manage` | M6 |
| D70 | Pengumpulan tugas append-only: waktu, status terlambat, dan versi ditetapkan server; berkas privat, selalu diunduh (bukan dirender); foto dikompres di browser | doc/security/07, laporan v2.2 Bab 8.3 |
| D71 | Soal yang sudah dipasang di quiz dikunci; quiz yang sudah dikerjakan mengunci soal/waktu/attempt/pengacakan. Koreksi = soal/quiz baru | doc/security/07 (append-only) |
| D72 | Ujian: server memegang waktu (toleransi 5 dtk), satu attempt berjalan, autosave upsert ber-`seq`, layout acak tersimpan per attempt, kunci jawaban tidak pernah di payload peserta; penilaian di M7 | Laporan v2.2 Bab 8.2 |
| D73 | Nilai komponen quiz = persentase attempt terbaik yang sudah dinilai; tugas = nilai akhir versi terbaru setelah penalti; peserta hanya melihat komponen yang sudah diterbitkan; penerbitan butuh total bobot 100% | M7 |
| D74 | Hanya `GradeRecorder` yang menulis nilai (riwayat + audit selalu menyertai); penilaian otomatis lewat event `AttemptSubmitted` | doc/security/07 |
| D75 | **Rombongan mahasiswa (cohort)** = program studi + angkatan + cabang yang sama; anggotanya selalu homogen (tidak ada campuran program/angkatan/cabang). Satu rombongan mengikuti 1–5 matkul sekaligus (sistem lama: matkul langsung melekat pada kelas) | Penjelasan pemilik, 13 Nov 2026 |
| D76 | Untuk satu matkul, satu rombongan hanya punya **satu** (set) dosen — tidak ada dosen berbeda untuk matkul yang sama dalam satu rombongan. Konten matkul sama antar rombongan satu jurusan (template, M4b); kadang matkul berbeda bernomor (mis. Restaurant Operations 1 dan 2) | Penjelasan pemilik, 13 Nov 2026 |

## Diselesaikan pada M2b Tahap A
| # | Keputusan | Catatan |
| :-: | :--- | :--- |
| D57 | **`institutions` di-rename menjadi `organizations`** (tabel + `institution_id` → `organization_id`; kelas/berkas Institution → Organization) | Satu istilah di seluruh sistem. Disetujui pengguna karena data masih demo; migration `2026_11_16_000001` dapat di-rollback |
| D59 | **Cakupan data = pasangan (organisasi, cabang)** dari `user_scopes` + profil; **deny-by-default**; peran pusat = Super Admin atau `organization.cross_branch` (tercatat di audit) | `app/Core/Scope` |
| D60 | **Baca vs ubah:** data tanpa cabang dapat dibaca seluruh organisasinya, hanya diubah oleh cakupan yang meliputi | `AccessScope` |
| D61 | Konteks tanpa pengguna login (seeder, konsol, job) tidak dibatasi cakupan | Penting untuk job antrean M9/M14: job harus membawa pengguna/konteks eksplisit bila perlu penyaringan |

## Usulan / Menunggu Konfirmasi (🟡)
| # | Topik | Usulan | Pemutus |
| :-: | :--- | :--- | :--- |
| D10 | Bahasa UI | Bahasa Indonesia; identifier kode dalam bahasa Inggris | Pengguna |
| D13 | Primary key | `bigint` auto-increment; keamanan lewat Policy/scope | Pengguna |
| D15 | Pemindaian malware unggahan (ClamAV) | Direkomendasikan sebelum produksi | Pengguna |
| D48 | Angka pasti: staff per unit, dosen, admin; proyeksi mahasiswa 2 tahun | Laporan asumsi ±2.500 akun (rencana 3.000) | **Manajemen** |
| D49 | Jadwal & ukuran **ujian terbesar** (peserta, cabang, serentak/bergelombang) | Target desain 1.000 serentak | **Manajemen** |
| D50 | **Pilot:** cabang & unit bisnis mana | — | **Manajemen** |
| D51 | Struktur admin: pusat, cabang, unit/HR; PIC & **PPDP** | — | **Manajemen** |
| D52 | Kebijakan onboarding per unit (materi wajib, tenggat, **sign-off atasan**) — laporan menyebut sign-off sebagai kemampuan Atasan **dan** menundanya | Klarifikasi sebelum M13 | **Manajemen** |
| D53 | Retensi nilai & file tugas; siapa boleh melihat data individu | Mengikuti D36 sampai diputuskan | **Manajemen** |
| D54 | Target layanan: jam dukungan, uptime, RPO/RTO | RPO ≤ 1 jam, RTO ≤ 4 jam | **Manajemen** |
| D55 | Persetujuan anggaran: pengajuan ±Rp39 juta/tahun (estimasi nyata ±Rp25,4 juta); tahun 2 ±Rp40–45 juta; konfirmasi harga Hostinger/Biznet (`doc/ops/01` §8) | — | **Manajemen** |
| D56 | MFA untuk dosen: wajib atau dianjurkan | Wajib bagi admin; dosen dianjurkan | Pengguna/Manajemen |
| D58 | **Tahap B M2b:** mengaktifkan Spatie `teams` (peran per konteks). **Ditunda**: manfaat marginal (data sudah terisolasi) vs risiko tinggi (PK pivot, Super Admin, seluruh penugasan peran); dikerjakan bila ada kebutuhan izin berbeda per konteks (`m2b` §10) | Dievaluasi ulang sebelum pilot | Pengguna |
| D77 | Rombongan dan seluruh matkulnya **disiapkan admin sejak daftar ulang**; mahasiswa tidak memilih/berebut kelas (tidak ada "war kelas"). Pendaftaran akademik = otomatis per rombongan; kode join hanya untuk pelatihan staff/kasus khusus | Wawancara mahasiswa, 13 Nov 2026 |
| D78 | Pindah semester **tidak mereset** apa pun: materi, progress, tugas, kuis, dan nilai semester lalu tetap dapat dibuka. Status Selesai tidak menutup MEMBACA (materi, pemutar, nilai); MENGERJAKAN (tugas, quiz) tetap hanya untuk peserta Aktif. **Diimplementasikan** | Wawancara mahasiswa |
| D79 | Setelah **lebih dari 1 tahun** hak akses mahasiswa **disembunyikan** (data tidak dihapus; sejalan dengan larangan hapus). Hitungan **sejak masuk** (`enrolled_at`); masa akses `LEARNING_ACCESS_MONTHS` (12). Berlaku untuk class akademik, bukan pelatihan staff. **Diimplementasikan** | Wawancara mahasiswa |
| D80 | Saat login mahasiswa melihat semua matkul jurusannya; matkul semester berikutnya **terlihat tetapi terkunci**; mengikuti kalender akademik dan **terbuka otomatis saat tahun akademiknya dimulai**. **Diimplementasikan** | Wawancara mahasiswa |
| D81 | Dosen mendapat akun dosen dengan materi inti dari pusat (briefing) dan **hanya menambah** materi sendiri (materi lokal M4b); tidak mengganti materi inti. Materi tiap cabang boleh berbeda karena tambahan dosen | Wawancara mahasiswa |
| D82 | **Unduh hanya untuk materi berformat teks/dokumen** (mis. PDF dan PPTX); video tidak dapat diunduh. Format diterima: **PDF, PPT, PPTX, DOC, DOCX**; **Excel (xls/xlsx) ditolak** (risiko malware), begitu pula zip/gambar/txt pada materi. Berkas kiriman mahasiswa tetap boleh foto/zip/txt, tanpa Excel. **Diimplementasikan** | Wawancara mahasiswa |
| D83 | Paket matkul per rombongan/semester ditetapkan oleh **admin pusat** (bukan admin cabang). Belum dibangun | Wawancara mahasiswa, 13 Nov 2026 |
| D84 | Progress = selesai ÷ item terlihat (materi + quiz; tugas tidak masuk penyebut), satu rumus `ProgressCalculator`; riwayat dan penyelesaian course berbasis event; `CourseCompleted` sekali per peserta/class tanpa sertifikat | M8 |
| D85 | **Quiz selesai = lulus** (`passing_score`); status course selesai bersifat tetap walau item baru ditambahkan; tugas terbit masuk daftar isi Week dan progress (selesai = dikumpulkan, versi terbaru tidak dikembalikan) | Audit Tahap 1 (K6, T6) |
| D86 | Masa akses mahasiswa memakai kolom eksplisit `access_expires_at` (menggantikan perhitungan dari `enrolled_at`); perpanjangan oleh pengelola tercatat audit | Audit K7, menyempurnakan D79 |
| D87 | Rombongan = program studi + angkatan + cabang (anggota = profil mahasiswa yang cocok); paket matkul oleh admin pusat; daftar ulang idempoten menyiapkan class + mendaftarkan; dosen ditetapkan kemudian | D75–D77, D83 diimplementasikan |
| D88 | Menu diringkas: pekerjaan per class lewat ruang kerja class; peserta lewat Beranda/pemutar. Modul tetap berizin sendiri, hanya tanpa entri menu | Audit T2–T5 |
| D89 | Quiz dan tugas dikerjakan/ditampilkan di dalam pemutar course (satu halaman); layar ujian tetap fokus penuh lalu kembali ke pemutar | Permintaan pemilik, 13 Nov 2026 |
| D90 | **Akses berurutan:** Week berikutnya terkunci sampai semua materi Week sebelumnya selesai; quiz Week menunggu materi Week itu; ditegakkan di server (pemutar, materi, unduhan, mulai quiz, kumpul tugas); pengelola dikecualikan; dapat dimatikan lewat konfigurasi | Permintaan pemilik |
| D91 | Tugas bersifat opsional per kelas: pengajar menempatkannya pada Week tertentu atau sebagai tugas lepas, atau tidak membuat tugas; urutan item: materi → quiz → tugas | Permintaan pemilik |
| D92 | **Sistem khusus kampus Mediterranean Bali** (mahasiswa, dosen, admin). Onboarding staff dibatalkan: peran `staff`/`trainer`/`supervisor`/`admin_unit`, konteks course Staff Training, kelayakan peserta staff, dan M13 dihapus dari lingkup. Course kini selalu akademik; class wajib bercabang + semester. Data demo staff dipensiunkan dengan soft delete (`RetireStaffDemoSeeder`); baris role lama di DB tidak dihapus (menunggu izin). Menggantikan D1/D27 (peran staff/trainer/atasan) dan D29 (organisasi onboarding) | Arahan pemilik, 23 Nov 2026 |
| D93 | **Mahasiswa tidak memasukkan kode apa pun**: kode join dan antrean persetujuan join dihapus dari alur; course sudah tersedia sejak login sesuai program studi (rombongan + paket matkul, D75–D87). Kode matkul (mis. PHT101) hanya identitas untuk admin/dosen | Arahan pemilik, 23 Nov 2026 |
| D94 | **Peran bawaan menjadi 5:** Super Admin (tim IT; kendali penuh sistem), **Admin Pusat** (`admin_central`; kendali akademik Mediterranean Bali), Admin Cabang, Instruktur, Mahasiswa. Tidak dapat dihapus/diganti nama; peran tambahan dibuat lewat UI. Menggantikan "Admin Unit" (D92). Admin Pusat: kurikulum, matkul, materi (video/PDF/presentasi), asesmen (PG, tugas unggah dokumen/video), rombongan, class, penugasan dosen, pendaftaran mahasiswa di seluruh cabang; **bukan** role/user/organisasi/cakupan (Super Admin). Cakupan lewat `user_scopes` organisasi tanpa cabang, bukan `organization.cross_branch` (agar tidak lintas organisasi) | Arahan pemilik, 5 Des 2026 |
| D95 | **Pembersihan sisa staff dari kode:** jabatan (`Position`, CRUD, route, halaman) dan konteks departemen *Staff* (`DepartmentContext`) dihapus; semua departemen berada di bawah fakultas; profil staff menjadi **profil dosen** (khusus role Instructor; tabel/model `staff_profiles`/`StaffProfile` dipertahankan agar tanpa migrasi data). Tabel `positions` dan kolom `departments.context` **tidak di-drop** (menunggu izin tertulis) | Arahan pemilik, 5 Des 2026 |
| D96 | Organisasi yang ada dipertahankan dulu (termasuk Mediterranean Corporate). Catatan: `RetireStaffDemoSeeder` masih menandai kode `MCORP` sebagai non-kampus dan akan men-soft-delete-nya bila dijalankan; tinjau sebelum seeding ulang | Arahan pemilik, 5 Des 2026 |
| D97 | Admin Pusat dan Admin Cabang berwenang menugaskan/mendaftarkan dosen dan mahasiswa; pembuatan **akun** oleh keduanya (dibatasi cakupan) dikerjakan bersama M12. Fitur **jadwal kelas** belum ada dan perlu direncanakan | Arahan pemilik, 5 Des 2026 |
| D98 | **Admin Pusat per organisasi.** Setiap organisasi punya Admin Pusat sendiri (kini Mediterranean Bali; kelak mis. Mediterranean Jakarta bila ada), dengan cakupan `user_scopes` organisasi tanpa cabang; Super Admin (tim IT) melihat semua organisasi. Organisasi dipertahankan. **Penyesuaian multi-organisasi DITUNDA** (YAGNI) sampai organisasi kedua benar-benar ada: (1) kode course (`courses.code`) dan program studi (`study_programs.code`) kini unik global → jadikan unik per organisasi; (2) `academic_years`/`semesters` belum punya `organization_id` dan nama tahun unik global → beri kalender per organisasi bila perlu; (3) NIM/NIP unik global → putuskan global atau per organisasi; (4) kategori course unik global. Kerjakan sebelum data organisasi kedua masuk | Arahan pemilik, 5 Des 2026 |
| D99 | **Fakultas dan departemen dihapus.** Hierarki menjadi Organization → Program Studi (`study_programs.organization_id`; kode `Faculty`/`Department` — model, CRUD, route, halaman — dihapus). **Dosen terikat ke organisasi**, bukan satu cabang: `staff_profiles` hanya berisi organisasi (cabang selalu kosong), sehingga satu dosen dapat ditugaskan mengajar di beberapa cabang; hak mengelola isi class tetap hanya untuk class yang ditugaskan. Migrasi `2026_12_05_000001` bersifat aditif/pelonggaran (menambah `study_programs.organization_id` terisi dari departemen lama; `department_id` pada `study_programs` dan `staff_profiles` menjadi nullable). Tabel `faculties` dan `departments` **tidak di-drop** (menunggu izin tertulis) | Arahan pemilik, 5 Des 2026 |
| D100 | **Pembuangan struktur tak terpakai (izin tertulis pemilik, 5 Des 2026; sistem belum berjalan, data masih demo; cadangan `lms-20261205-135347.sql.gz`).** Migrasi `2026_12_05_000002` menghapus tabel `departments`, `faculties`, `positions`; kolom `study_programs.department_id`, `staff_profiles.department_id`, `classes.join_code`, `classes.starts_on`, `classes.ends_on`; dan mengganti nama tabel/model `staff_profiles`/`StaffProfile` → **`instructor_profiles`/`InstructorProfile`** (rute `/admin/organization/instructor-profiles`). Periode kelas = semester. Migrasi tidak dapat dibalik; pulihkan dari cadangan. Menggantikan catatan "tabel tidak di-drop" pada D95/D99. Masih ada (data, bukan tabel): role `admin_unit` dan izin `learner.join` di database, menunggu keputusan |

## Catatan terbuka — rombongan & paket matkul (belum diputuskan, 13 Nov 2026)
- **Belum dibangun:** entitas Rombongan + paket matkul + pendaftaran otomatis rombongan ke semua class dalam paket (saat ini peserta didaftarkan per class; lihat M5). Usulan: rombongan melekat pada program studi + angkatan + cabang; paket matkul melekat pada program studi + semester; satu aksi (atau impor Excel M12) mendaftarkan rombongan ke seluruh class paketnya; pindah rombongan memperbarui pendaftaran.
- **Pertanyaan 2 — terjawab (D77):** admin menyiapkan sejak daftar ulang; mahasiswa tidak memilih. Paket matkul per rombongan **ditetapkan admin pusat** (D83).
- **Pertanyaan 3 (dicatat dulu; pemilik belum paham):** apakah Restaurant Operations 1 dan 2 berurutan (syarat lulus) atau hanya versi berbeda. Sampai jelas, keduanya diperlakukan sebagai dua course terpisah tanpa syarat prasyarat.

- **Masih terbuka:** Rombongan + paket matkul + pendaftaran otomatis (D75–D77, D83) belum dibangun; admin pusat menetapkan paket, mahasiswa terdaftar otomatis saat daftar ulang (kandidat: bersama impor Excel M12). Syarat urutan RO 1 → RO 2 menunggu jawaban pertanyaan 3.
