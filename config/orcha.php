<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sambungan ke Orcha Journey
    |--------------------------------------------------------------------------
    |
    | Admin lemon memakai satu akun saja. Data Orcha tidak disalin ke sini —
    | basis datanya tetap di aplikasi Orcha, lemon hanya menggambar tampilannya
    | lewat API. Kuncinya rahasia bersama antar server; jangan sampai ikut ke
    | browser (jangan taruh di Blade yang tampil, jangan di JavaScript).
    |
    */

    'url' => rtrim((string) env('ORCHA_API_URL', ''), '/'),

    'kunci' => env('ORCHA_API_KEY'),

    // Detik. Orcha lambat lebih baik gagal cepat daripada menggantung halaman.
    'timeout' => (int) env('ORCHA_API_TIMEOUT', 10),

    /*
     | Detik, KHUSUS permintaan yang membawa berkas.
     |
     | Sepuluh detik benar untuk permintaan yang isinya teks — halaman yang
     | menggantung lebih buruk daripada halaman yang bilang Orcha sedang tidak
     | bisa dihubungi. Untuk unggahan ia salah: foto kamera ponsel belasan MB
     | dikirim utuh ke Orcha (yang mengubahnya jadi WebP di sana), dan sepuluh
     | detik habis di tengah jalan pada jaringan yang biasa saja. Yang dilihat
     | admin bukan "terlalu besar", melainkan "server tidak bisa dihubungi" —
     | pesan yang membuatnya menyalahkan jaringan lalu mencoba lagi dan lagi.
     */
    'timeout_unggah' => (int) env('ORCHA_API_TIMEOUT_UNGGAH', 120),

    /*
     | Panggilan ke Orcha dipaksa lewat IPv4.
     |
     | Orcha membatasi pemanggilnya dengan daftar IP. Server ini punya DUA
     | alamat keluar, dan keduanya tidak sederajat:
     |
     | - IPv4 46.202.186.249 — tetap, itu alamat akun hosting ini;
     | - IPv6 — BERGANTI sendiri. Tercatat 2a02:4780:6:1234::35 pada 24 Agu
     |   2026, lalu 2a02:4780:6:1509:0:1b9d:1c86:1 pada 26 Agu 2026, beda blok.
     |
     | Tanpa paksaan ini curl memilih IPv6 lebih dulu, sehingga Orcha menolak
     | dengan 403 dan dasbor menjadi kosong — bukan karena kuncinya salah,
     | melainkan karena alamatnya sudah bukan yang terdaftar. Menambahkan
     | alamat IPv6 yang baru hanya menunda kejadian yang sama.
     |
     | Diberi sakelar supaya bisa dimatikan bila hosting berpindah ke tempat
     | yang justru IPv4-nya tidak tetap.
     */
    'paksa_ipv4' => filter_var(env('ORCHA_API_PAKSA_IPV4', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Emoji pada kabar WhatsApp
    |--------------------------------------------------------------------------
    |
    | Emoji membuat kabar lebih mudah dipindai — mata menemukan baris nominal
    | tanpa membaca seluruhnya. Tapi emoji hanya berguna kalau tampil; sebagian
    | versi aplikasi WhatsApp salah membaca sandi persen pada tautan, dan tiap
    | emoji berubah jadi tanda tanya di layar pelanggan.
    |
    | Bila itu terjadi dan tidak kunjung beres, matikan saja lewat .env
    | (ORCHA_WA_EMOJI=false). Kabarnya tetap terbaca: strukturnya dijaga oleh
    | tebal bawaan WhatsApp dan baris baru, bukan oleh emojinya.
    |
    */

    'emoji_wa' => filter_var(env('ORCHA_WA_EMOJI', true), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Keperluan pesan kontak
    |--------------------------------------------------------------------------
    |
    | Cerminan config('orcha.keperluan_kontak') milik Orcha. LABELnya tidak
    | dipakai lemon — tiap pesan membawa keperluan_label sendiri dari API, dan
    | saringannya mengambil daftar hidup lewat rujukan('keperluan_kontak').
    | Yang dipakai daftar KODEnya, sebagai patokan penjaga: tiap kode wajib
    | punya ikon di App\Support\KeperluanKontak dan warna di partials/gaya.
    |
    | Kenapa dicerminkan, bukan diambil dari API: penjaganya berjalan tanpa
    | jaringan. Sebelum ini penjaga warna memutari config yang TIDAK ADA di
    | lemon, jatuh ke daftar cadangan berisi enam yang diketik di dalam ujinya
    | sendiri, dan karena itu hijau sambil tidak pernah memeriksa keperluan
    | ketujuh. Keperluan ketujuh itu lolos ke produksi.
    |
    | Kalau Orcha menambah keperluan lagi, DI SINI tempat pertama yang
    | diperbarui — dan dua penjaga akan menuntut ikon serta warnanya menyusul.
    |
    */

    'keperluan_kontak' => [
        'open_trip' => 'Tanya Open Trip',
        'private_trip' => 'Tanya Private Trip',
        'study_tour' => 'Tanya Study Tour',
        'event_kantor' => 'Tanya Event Kantor',
        'sewa_kendaraan' => 'Sewa Kendaraan',
        'kerja_sama' => 'Kerja Sama / Partner',
        'lainnya' => 'Lainnya',
    ],

];
