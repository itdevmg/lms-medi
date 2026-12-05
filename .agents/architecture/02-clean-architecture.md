# Clean Architecture: Aturan Dependensi

Pemetaan layer ke struktur modul yang ada (tanpa menambah folder kosong, lihat aturan *Lean Directory* di `AGENTS.md`):

| Layer (dalam → luar)   | Lokasi                                                | Boleh bergantung pada                |
| :--------------------- | :---------------------------------------------------- | :----------------------------------- |
| **Entities / Domain**  | `Models/`, `Enums/`, value object                     | Tidak ada (hanya PHP/Eloquent dasar) |
| **Use Cases**          | `Services/` (satu kelas = satu use case/aksi)         | Domain, interface/contract           |
| **Interface Adapters** | `Http/Controllers`, `Http/Requests`, `Http/Resources` | Use Cases                            |
| **Frameworks & I/O**   | Inertia, DB, Storage, Queue, HTTP client              | Dipanggil lewat adapter              |

- **Dependency Rule:** Dependensi hanya mengarah ke dalam. `Models`/`Services` DILARANG mengimpor `Request`, `Inertia`, `Response`, atau `session()`; kirim data lewat parameter (array/DTO), bukan objek HTTP.
- **Depend on Abstraction:** Service yang bergantung pada I/O eksternal (storage, API pihak ketiga, clock) menerima **interface** lewat constructor injection; binding di `Module.php`.
- **Framework sebagai Detail:** Logika bisnis harus bisa diuji tanpa HTTP layer. Jika sebuah Service tidak bisa di-unit-test tanpa membuat request, desainnya salah.
- **Satu Arah Data:** `Request → FormRequest (validate) → Controller → Service → Model → Resource/Inertia props`. Dilarang query Eloquent langsung di Controller atau di Blade/React props builder.
