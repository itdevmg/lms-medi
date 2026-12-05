# Command–Query Separation (CQS)

- Method harus **salah satu**: *Command* (mengubah state, return `void`/entity hasil/ID) **atau** *Query* (mengembalikan data, **tanpa side-effect**).
- Penamaan: Query memakai `get*`, `find*`, `list*`, `is*`, `has*`; Command memakai kata kerja aksi (`create*`, `enroll*`, `submit*`, `grade*`, `publish*`).
- Method Query (termasuk `index`/`show` di Controller) DILARANG menulis ke database, mengirim notifikasi, atau mengubah session. Operasi baca berat (dashboard/laporan) dipisah dari Service command.
- `GET` request = Query murni (idempoten); mutasi hanya via `POST/PUT/PATCH/DELETE`.
