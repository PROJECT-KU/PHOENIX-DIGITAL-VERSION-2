<?php

namespace App\Http\Controllers;

use App\Support\PratinjauUnggahan;
use App\Support\UnggahPotongan;
use Illuminate\Http\Request;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menampilkan berkas yang BARU diunggah dan belum disimpan, untuk pratinjau
 * di formulir admin.
 *
 * Ini menggantikan pratinjau bawaan Livewire, yang tidak bisa dipakai di
 * hosting ini. Alamat bawaannya berakhiran nama berkas asli:
 *
 *     /livewire/preview-file/xxxx.jpg?expires=...&signature=...
 *
 * Lapisan pengoptimal gambar di depan aplikasi menyergap SETIAP alamat
 * berakhiran .jpg dan membuang query string-nya — lazim untuk gambar biasa
 * karena mempercepat penyimpanan sementara. Tetapi izin akses Livewire justru
 * dititipkan di query itu, sehingga yang sampai ke Laravel adalah permintaan
 * tanpa izin. Livewire menjawab 401 dan peramban menampilkan gambar rusak.
 * Terbukti dengan mengukur langsung apa yang diterima PHP: QUERY_STRING kosong
 * dan REQUEST_URI sudah tanpa tanda tangan.
 *
 * Karena itu alamat di sini TIDAK PERNAH berakhiran ekstensi gambar — nama
 * berkasnya disandikan base64url dan menempati satu ruas jalur. Tidak ada yang
 * perlu dititipkan di query, jadi tidak ada yang bisa dibuang.
 */
class PratinjauUnggahanController extends Controller
{
    public function __invoke(Request $request, string $sandi): Response
    {
        $nama = PratinjauUnggahan::bacaSandi($sandi);

        /*
         | Hanya nama berkas polos yang diterima.
         |
         | Rute ini membaca dari cakram berdasarkan masukan dari luar, jadi
         | nama seperti "../../.env" harus mustahil sejak awal — bukan
         | disaring belakangan. basename() membuang seluruh bagian jalur,
         | dan hasil yang berbeda dari masukannya berarti ada yang mencoba
         | keluar dari folder.
         */
        abort_if($nama === null || $nama === '' || $nama !== basename($nama), 404);

        $disk = FileUploadConfiguration::storage();
        $jalur = FileUploadConfiguration::path($nama);

        abort_unless($disk->exists($jalur), 404);

        $jenis = $disk->mimeType($jalur) ?: 'application/octet-stream';

        /*
         | Gambar: boleh untuk siapa pun yang login.
         |
         | Folder unggahan sementara menampung SEMUA berkas yang sedang
         | diunggah admin mana pun. Tanpa batas ini, rute pratinjau berubah
         | menjadi cara mengunduh berkas milik orang lain hanya dengan
         | menebak namanya.
         |
         | PDF: boleh HANYA untuk berkas yang diunggah peramban ini sendiri.
         |
         | Keping hasil menggambar halaman pertama PDF-nya, bukan tiga huruf
         | "pdf" — bukti transfer sering berupa kwitansi PDF, dan ikon yang
         | mewakilinya tidak menjawab "ini yang benar atau bukan". Tetapi
         | sebuah PDF memuat lebih banyak daripada selembar gambar: nomor
         | rekening, nama, nominal. Jadi pintunya dibuka lebih sempit, bukan
         | sama lebar — hanya berkas yang namanya tercatat di SESI peramban
         | ini, yaitu yang memang ia unggah sendiri lewat jalur berpotongan.
         | Menebak nama berkas orang lain tidak cukup; namanya harus ada di
         | sesi penebaknya.
         */
        $miliknyaSendiri = UnggahPotongan::periksa($nama) !== null;

        abort_unless(
            str_starts_with($jenis, 'image/') || ($jenis === 'application/pdf' && $miliknyaSendiri),
            404
        );

        return response($disk->get($jalur), 200, [
            'Content-Type' => $jenis,
            'Content-Disposition' => 'inline',

            // Berkas ini milik satu admin dan berumur pendek. Jangan sampai
            // tersimpan di perantara mana pun lalu tersaji ke orang lain.
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
