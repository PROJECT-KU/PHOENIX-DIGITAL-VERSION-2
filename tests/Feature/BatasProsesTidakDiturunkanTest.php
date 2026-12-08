<?php

/*
|--------------------------------------------------------------------------
| Layanan tidak boleh menurunkan batas memori/waktu milik seluruh proses
|--------------------------------------------------------------------------
|
| ini_set('memory_limit', ...) dan set_time_limit() berlaku untuk SISA proses
| PHP, bukan untuk blok kodenya saja. Dua layanan pernah memasangnya tanpa
| syarat dan tanpa memulihkannya:
|
|   - PlagiarismReader (naik ke 3072M + set_time_limit(120))
|   - BlogImageService (turun ke 256M, dua kali)
|
| Akibatnya satu request yang menyentuh layanan itu menjepit semua pekerjaan
| sesudahnya, dan rangkaian uji penuh mati dengan "Allowed memory size
| exhausted" atau "Maximum execution time exceeded" di berkas yang BERPINDAH
| tiap kali dijalankan — galatnya tidak pernah menyebut layanan penyebabnya.
|
| Uji ini mengunci dua hal: batas yang sudah lebih longgar tidak diturunkan,
| dan apa pun yang dipasang sementara dipulihkan sebelum kembali.
|
*/

use App\Services\BlogImageService;
use App\Support\PlagiarismReader;

/** Gambar PNG sungguhan di berkas sementara, supaya GD benar-benar bekerja. */
function gambarUjiBatas(int $lebar = 40, int $tinggi = 30): string
{
    $berkas = tempnam(sys_get_temp_dir(), 'uji-batas-').'.png';
    $kanvas = imagecreatetruecolor($lebar, $tinggi);
    imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 10, 120, 200));
    imagepng($kanvas, $berkas);
    imagedestroy($kanvas);

    return $berkas;
}

/**
 * Jalankan $kerja dengan batas memori $batas, pulangkan [batas sebelum, sesudah].
 *
 * Yang dibandingkan adalah batas SAAT $kerja dipanggil dengan batas sesudahnya,
 * bukan dengan $batas yang diminta. Sebabnya: PHP menolak MENURUNKAN
 * memory_limit di bawah memori yang sedang terpakai, jadi di tengah rangkaian
 * uji penuh permintaan '128M' diam-diam tidak jadi dan nilainya tetap besar.
 * Uji yang mematok '128M' karena itu hijau sendirian dan merah di rangkaian
 * penuh — padahal yang hendak dijaga bukan angkanya, melainkan bahwa layanan
 * tidak mengubah batas milik proses.
 *
 * @return array{0: string, 1: string}
 */
function batasSesudah(string $batas, callable $kerja): array
{
    $awal = ini_get('memory_limit');
    @ini_set('memory_limit', $batas);
    $sebelumKerja = (string) ini_get('memory_limit');

    try {
        $kerja();

        return [$sebelumKerja, (string) ini_get('memory_limit')];
    } finally {
        @ini_set('memory_limit', (string) $awal);
    }
}

test('mengompres gambar blog tidak menurunkan batas memori proses', function () {
    if (! function_exists('imagewebp')) {
        $this->markTestSkipped('GD tanpa dukungan WEBP.');
    }

    $sumber = gambarUjiBatas();
    $tujuan = tempnam(sys_get_temp_dir(), 'uji-batas-hasil-').'.webp';

    [$sebelum, $sesudah] = batasSesudah('1024M', function () use ($sumber, $tujuan) {
        (new BlogImageService)->compressFileToWebp($sumber, $tujuan, 1600);
    });

    @unlink($sumber);
    @unlink($tujuan);

    expect($sesudah)->toBe($sebelum);
});

test('batas memori yang lebih sempit dari 256M tetap dipulihkan, bukan ditinggal naik', function () {
    if (! function_exists('imagewebp')) {
        $this->markTestSkipped('GD tanpa dukungan WEBP.');
    }

    // Di hosting berbatas 128M, layanan ini memang perlu menaikkannya sementara
    // supaya GD tidak mati. Yang tidak boleh: nilainya ditinggal naik.
    $sumber = gambarUjiBatas();
    $tujuan = tempnam(sys_get_temp_dir(), 'uji-batas-hasil-').'.webp';

    [$sebelum, $sesudah] = batasSesudah('128M', function () use ($sumber, $tujuan) {
        (new BlogImageService)->compressFileToWebp($sumber, $tujuan, 1600);
    });

    @unlink($sumber);
    @unlink($tujuan);

    expect($sesudah)->toBe($sebelum);
});

test('membaca PDF plagiarisme memulihkan batas memori dan batas waktu', function () {
    // Berkas yang tidak ada: pembacanya pulang null tanpa pernah mem-parse,
    // tapi jalur pulihkan-nya (finally) harus tetap dilewati.
    $waktuSebelum = (int) ini_get('max_execution_time');

    [$sebelum, $sesudah] = batasSesudah('1024M', function () {
        PlagiarismReader::persenDariPdf('berkas/yang/tidak/ada-'.uniqid().'.pdf');
    });

    expect($sesudah)->toBe($sebelum)
        ->and((int) ini_get('max_execution_time'))->toBe($waktuSebelum);
});
