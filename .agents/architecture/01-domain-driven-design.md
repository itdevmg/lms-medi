# Domain-Driven Design (DDD) Pragmatis

DDD diterapkan **secara pragmatis di dalam Modular Monolith**, bukan sebagai lapisan folder baru. Setiap modul di `app/Modules/{Name}/` adalah satu **Bounded Context**.

- **Ubiquitous Language:** Penamaan kelas, method, tabel, dan variabel WAJIB memakai istilah domain LMS yang konsisten (mis. `Course`, `Enrollment`, `Assignment`, `QuizAttempt`), bukan istilah teknis generik (`Data`, `Manager`, `Helper`, `Processor`).
- **Bounded Context = Modul:** Satu modul memiliki modelnya sendiri. Dilarang mengakses internal modul lain (Model/query/tabel) secara langsung. Komunikasi antar modul hanya lewat **Service publik**, **Event**, atau **DTO**.
- **Entity & Aggregate:** Eloquent Model adalah Entity. Aturan invarian (mis. "peserta tidak boleh punya dua enrollment aktif pada class yang sama", "attempt quiz tidak boleh melebihi batas maksimal") dijaga di Service/Model dari satu **Aggregate Root**; perubahan child entity melalui root-nya.
- **Value Object:** Konsep tanpa identitas dan immutable (mis. `Score`, `DateRange`, `Percentage`, `CourseCode`) dibuat sebagai `final readonly class`, atau PHP `enum` untuk himpunan nilai tetap (status course, status enrollment, status submission, tipe pertanyaan). Dilarang memakai *magic string/number* untuk nilai domain.
- **Domain Event:** Efek samping lintas modul (notifikasi, audit log, rekap nilai, pembaruan progress) dipicu lewat Laravel Event/Listener, bukan memanggil modul lain langsung dari Service.
- **Anti-Anemic Model:** Logika yang melekat pada satu entity (mis. `isPublished()`, `canBeAccessedBy()`, `isOverdue()`) ditaruh di Model, sedangkan orkestrasi multi-entity/transaksi ditaruh di Service.
- **Anti-Corruption Layer:** Integrasi pihak ketiga (email provider, video hosting, storage eksternal, SSO kampus) dibungkus adapter di `Services/` agar format eksternal tidak bocor ke domain.
