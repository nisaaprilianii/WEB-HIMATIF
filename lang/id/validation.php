<?php

/*
| Pesan validasi bahasa Indonesia (APP_LOCALE=id).
| Hanya aturan yang dipakai di aplikasi ini; aturan lain jatuh ke bahasa Inggris.
*/

return [
    'accepted' => ':Attribute wajib disetujui.',
    'after' => ':Attribute harus setelah :date.',
    'after_or_equal' => ':Attribute harus sama dengan atau setelah :date.',
    'alpha_dash' => ':Attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
    'alpha_num' => ':Attribute hanya boleh berisi huruf dan angka.',
    'array' => ':Attribute harus berupa daftar.',
    'before' => ':Attribute harus sebelum :date.',
    'between' => [
        'numeric' => ':Attribute harus antara :min dan :max.',
        'string' => ':Attribute harus antara :min dan :max karakter.',
        'file' => ':Attribute harus antara :min dan :max kilobyte.',
        'array' => ':Attribute harus berisi :min sampai :max item.',
    ],
    'boolean' => ':Attribute harus bernilai ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'date' => ':Attribute bukan tanggal yang valid.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'enum' => ':Attribute yang dipilih tidak valid.',
    'exists' => ':Attribute yang dipilih tidak ditemukan.',
    'file' => ':Attribute harus berupa file.',
    'image' => ':Attribute harus berupa gambar.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'max' => [
        'numeric' => ':Attribute tidak boleh lebih dari :max.',
        'string' => ':Attribute tidak boleh lebih dari :max karakter.',
        'file' => ':Attribute tidak boleh lebih dari :max kilobyte.',
        'array' => ':Attribute tidak boleh lebih dari :max item.',
    ],
    'mimes' => ':Attribute harus berformat: :values.',
    'min' => [
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
        'file' => ':Attribute minimal :min kilobyte.',
        'array' => ':Attribute minimal berisi :min item.',
    ],
    'numeric' => ':Attribute harus berupa angka.',
    'regex' => 'Format :attribute tidak valid.',
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah digunakan.',
    'uploaded' => ':Attribute gagal diunggah.',
    'url' => ':Attribute harus berupa URL yang valid.',

    /*
    | Nama field yang lebih manusiawi di dalam pesan.
    */
    'attributes' => [
        'nim' => 'NIM',
        'nama' => 'nama',
        'angkatan' => 'angkatan',
        'kelas' => 'kelas',
        'email' => 'email',
        'whatsapp' => 'nomor WhatsApp',
        'password' => 'password',
        'file' => 'file',
        'judul_aspirasi' => 'judul aspirasi',
        'isi_aspirasi' => 'isi aspirasi',
        'jenis_aspirasi' => 'jenis aspirasi',
        'nama_lengkap' => 'nama lengkap',
        'file_sertifikat' => 'sertifikat PEKMAT',
        'urutan' => 'urutan',
        'kode' => 'kode',
        'deskripsi' => 'deskripsi',
    ],
];
