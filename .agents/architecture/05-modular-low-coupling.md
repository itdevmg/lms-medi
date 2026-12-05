# Modular & Low Coupling

- **High Cohesion, Low Coupling:** Isi satu modul harus berkaitan erat; ketergantungan antar modul minimal dan searah (tanpa dependensi sirkular).
- **Law of Demeter:** Hindari rantai `$a->b()->c()->d()`; minta objek terdekat melakukan pekerjaannya.
- **Composition over Inheritance:** Gunakan komposisi/trait kecil/injection; pewarisan hanya untuk hubungan "is-a" yang benar-benar stabil.
- **Tell, Don't Ask:** Perintahkan objek bertindak, jangan mengambil state-nya lalu memutuskan di luar.
