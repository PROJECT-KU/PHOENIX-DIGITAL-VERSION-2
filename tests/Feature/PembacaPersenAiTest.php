<?php

use App\Support\PlagiarismReader;

/**
 * Pembacaan persen AI dari laporan Turnitin.
 *
 * Diuji atas TEKS, bukan PDF: menyimpan PDF contoh di repositori berarti
 * membawa berkas ratusan KB hanya untuk menguji beberapa pola, dan laporan
 * Turnitin memuat data pelanggan.
 */
test('nol persen terbaca sebagai nol, bukan sebagai gagal baca', function () {
    $hasil = PlagiarismReader::bacaAiDariTeks('0% detected as AI The percentage indicates the combined amount');

    /*
     | 0 adalah angka yang SAH dan berbeda artinya dari "tidak terbaca".
     | Nol gampang tertelan pemeriksaan kebenaran biasa (if (! $persen)),
     | dan kalau itu terjadi pelanggan melihat kolom kosong untuk dokumen
     | yang justru hasilnya paling bersih.
     */
    expect($hasil)->not->toBeNull();
    expect($hasil['persen'])->toBe(0);
    expect($hasil['sumber'])->toBe('turnitin');
});

test('angka biasa tetap terbaca', function () {
    expect(PlagiarismReader::bacaAiDariTeks('14% detected as AI')['persen'])->toBe(14);
    expect(PlagiarismReader::bacaAiDariTeks('AI Probability 16% likely AI generated')['persen'])->toBe(16);
});

test('bintang persen dikenali sebagai di bawah ambang, bukan sebagai angka', function () {
    $hasil = PlagiarismReader::bacaAiDariTeks('*% detected as AI');

    // Bintang itu penolakan Turnitin menyebut angka, bukan angka tersembunyi.
    expect($hasil['bawah_ambang'])->toBeTrue();
    expect($hasil['persen'])->toBeNull();
});

test('teks tanpa penanda tidak ditebak', function () {
    // Menebak berisiko menyambar angka rincian sumber dan menampilkan persen
    // yang SALAH ke pelanggan — lebih berbahaya daripada kolom kosong.
    expect(PlagiarismReader::bacaAiDariTeks('12% Internet database 3% Publications'))->toBeNull();
});

test('halaman ringkasan yang tidak bisa diekstrak dibedakan dari pola asing', function () {
    $kosong = sys_get_temp_dir().'/uji-ai-tanpa-teks-'.getmypid().'.pdf';

    /*
     | Laporan AI Turnitin digambar dengan pdf-lib memakai font tanpa peta
     | Unicode: halaman ringkasannya keluar sebagai ribuan karakter spasi
     | tanpa satu huruf pun. Bagi admin kedua kegagalan terlihat sama, tapi
     | di sini mengunggah ulang berkas yang sama tidak akan pernah berhasil —
     | jadi pesannya harus berbeda.
     */
    file_put_contents($kosong, 'bukan pdf sama sekali');

    expect(PlagiarismReader::adaPersenDiPdf($kosong))->toBeFalse();

    unlink($kosong);
});

test('layar menyebut sebabnya, bukan hanya menyuruh isi manual', function () {
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/order/order-detail.blade.php'));

    expect(str_contains($isi, 'aiPdfTanpaAngka'))->toBeTrue();
    expect(str_contains($isi, 'tidak memuat teks yang bisa dibaca'))->toBeTrue();
});
