<?php

/*
|--------------------------------------------------------------------------
| Konten pembelajaran: aturan upload & tautan (lihat doc/security/06-FILE-UPLOAD-STORAGE.md)
|--------------------------------------------------------------------------
|
| Berkas selalu disimpan di disk privat dengan nama acak. Hanya ekstensi DAN tipe MIME dalam daftar ini
| yang diterima; semua yang lain (php, exe, sh, html, svg, js, ...) ditolak.
|
*/

$documents = [
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'application/zip', // beberapa versi libmagic mengenali berkas Office (docx/pptx) sebagai zip
    'application/octet-stream',
];

return [
    'disk' => env('LEARNING_DISK', 'local'),

    // Akses berurutan: Week berikutnya terkunci sampai semua materi Week sebelumnya selesai (pengelola tidak dibatasi).
    'sequential_access' => (bool) env('LEARNING_SEQUENTIAL_ACCESS', true),

    // Masa akses mahasiswa (bulan) sejak masuk (pendaftaran ke class). Setelah itu akses akademik disembunyikan; data tidak dihapus.
    'access_months' => (int) env('LEARNING_ACCESS_MONTHS', 12),

    'max_upload_kb' => (int) env('LEARNING_MAX_UPLOAD_KB', 20480),

    // Berkas pengumpulan tugas oleh peserta (foto dikompres di browser sebelum dikirim).
    'submission_max_kb' => (int) env('LEARNING_SUBMISSION_MAX_KB', 10240),

    'thumbnail' => [
        'max_kb' => 2048,
        'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    ],

    // Format materi yang boleh diunggah SEKALIGUS boleh diunduh peserta: hanya dokumen teks (PDF, PPT/PPTX, DOC/DOCX).
    // Excel (xls/xlsx), arsip (zip), gambar, dan berkas teks mentah sengaja tidak diterima (risiko malware).
    'files' => [
        'pdf' => [
            'extensions' => ['pdf'],
            'mimes' => ['application/pdf'],
        ],
        'document' => [
            'extensions' => ['doc', 'docx', 'ppt', 'pptx'],
            'mimes' => $documents,
        ],
        'attachment' => [
            'extensions' => ['pdf', 'doc', 'docx', 'ppt', 'pptx'],
            'mimes' => [...$documents, 'application/pdf'],
        ],
        // Berkas yang dikumpulkan peserta (foto dari kamera diperlukan); Excel tetap ditolak.
        'submission' => [
            'extensions' => ['zip', 'jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt'],
            'mimes' => [...$documents, 'application/pdf', 'application/zip', 'image/jpeg', 'image/png', 'image/webp', 'text/plain'],
        ],
    ],

    // Video hanya lewat tautan embed YouTube (tanpa upload berkas video, tanpa host lain).
    'video_hosts' => ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'],
];
