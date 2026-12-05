# DRY, KISS, YAGNI

- **DRY:** Satu pengetahuan, satu tempat. Duplikasi baru boleh diekstrak setelah muncul **kali ketiga** (*Rule of Three*); jangan mengabstraksi kode yang kebetulan mirip tapi alasan berubahnya berbeda.
- **KISS:** Pilih solusi paling sederhana yang memenuhi kebutuhan. Dilarang over-engineering (pola/lapisan tambahan tanpa masalah nyata).
- **YAGNI:** Dilarang membuat kode, parameter, interface, atau tabel "untuk jaga-jaga". Implementasikan hanya yang diminta fitur saat ini. Abstraksi baru (interface, factory, repository) hanya dibuat saat ada **minimal dua implementasi nyata** atau kebutuhan test isolation yang jelas.
