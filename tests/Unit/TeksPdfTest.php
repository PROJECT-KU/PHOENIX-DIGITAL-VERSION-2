<?php

/**
 * Penjaga ALAT UKUR, bukan penjaga tampilan.
 *
 * TeksPdf dipakai uji penjaga "kop terbit di setiap halaman". Kalau ia
 * membuang satu halaman tanpa suara, uji itu merah untuk PDF yang benar —
 * dan yang membaca merahnya akan mulai membetulkan lembar cetak yang
 * sebenarnya tidak apa-apa. Itu sudah terjadi, lihat komentar di
 * TeksPdf::aliran().
 */

use Tests\Support\TeksPdf;

/**
 * Rakit PDF sederhana: satu objek halaman per isi stream.
 *
 * Cukup untuk TeksPdf — ia membaca stream apa adanya dan menyaring sendiri
 * mana yang memuat teks. Tidak perlu xref yang sah.
 */
function pdfBuatan(array $isiHalaman): string
{
    $pdf = "%PDF-1.7\n";

    foreach ($isiHalaman as $i => $isi) {
        $padat = gzcompress($isi);
        $nomor = $i + 1;

        $pdf .= "{$nomor} 0 obj\n<< /Type /Page >>\nendobj\n"
            .($nomor + 100)." 0 obj\n<< /Length ".strlen($padat)." /Filter /FlateDecode >>\nstream\n"
            .$padat."\nendstream\nendobj\n";
    }

    return $pdf.'%%EOF';
}

test('halaman yang data terkompresinya berakhir 0x0D tetap terbaca', function () {
    /*
     | Cacat nyata, dan yang paling jahat dari jenisnya: SALAH-GAGAL yang
     | menyamar jadi uji "kadang-kadang merah".
     |
     | Bentuk lama menyapu stream dengan penutup `\r?\nendstream`. dompdf
     | menulis datanya lalu SATU `\n`, jadi kalau byte terakhir data
     | terkompresinya kebetulan 0x0D — satu dari 256, karena byte itu bagian
     | dari checksum Adler-32 — `\r?` ikut memakannya, gzuncompress gagal,
     | dan halamannya hilang dari hasil ukur tanpa pesan apa pun.
     |
     | Terbukti pada exports/ulasan-produk-pdf.blade.php bertanggal
     | 1 Jan 2027 11:56: jam cetak ikut ke dalam kopnya, jadi byte
     | terakhirnya berganti tiap menit. KopPdfBerulangTest merah dengan
     | "halaman 1 tidak menyebut Halaman 1 dari 3" untuk PDF yang isinya
     | benar — halaman 1-nya cuma tidak pernah terbaca, sehingga halaman 2
     | dihitung sebagai halaman 1.
     */
    $nakal = "BT 24.000 766.671 Td /F1 7.5 Tf  [(Halaman 1 dari 2)] TJ ET\n% 9c0c9e59688b\n";

    // Contoh ini dipilih JUSTRU karena byte terakhirnya 0x0D. Kalau zlib di
    // mesin ini berubah dan byte itu tidak lagi 0x0D, ujinya berhenti
    // menguji apa pun — jadi itu diperiksa lebih dulu, bukan diasumsikan.
    expect(substr(gzcompress($nakal), -1))->toBe("\r",
        'contoh tidak lagi berakhir 0x0D — cari contoh lain, jangan longgarkan ujinya');

    $biasa = "BT 24.000 766.671 Td /F1 7.5 Tf  [(Halaman 2 dari 2)] TJ ET\n";
    expect(substr(gzcompress($biasa), -1))->not->toBe("\r");

    $halaman = TeksPdf::perHalaman(pdfBuatan([$nakal, $biasa]));

    expect($halaman)->toHaveCount(2);
    expect($halaman[0])->toContain('Halaman 1 dari 2');
    expect($halaman[1])->toContain('Halaman 2 dari 2');
});

test('data yang memuat bytes endstream tidak memotong streamnya', function () {
    /*
     | Jebakan kedua dari penyapu lama, dan alasan panjangnya sekarang
     | DIBACA dari /Length: data terkompresi adalah byte acak, jadi ia bisa
     | memuat urutan "\nendstream" di tengahnya. Penyapu tak rakus berhenti
     | di situ, dan halamannya hilang dengan cara yang sama persis.
     |
     | Di sini dipalsukan dengan stream TANPA kompresi (tanpa /Filter),
     | supaya bytes-nya bisa ditulis pasti — yang diuji pemotongannya, bukan
     | zlib-nya.
     */
    $isi = "BT 24.000 766.671 Td /F1 7.5 Tf  [(Satu)] TJ ET\n"
        ."% \nendstream palsu di tengah data\n"
        ."BT 24.000 700.000 Td /F1 7.5 Tf  [(Dua)] TJ ET\n";

    $pdf = "%PDF-1.7\n1 0 obj\n<< /Length ".strlen($isi)." >>\nstream\n".$isi."\nendstream\nendobj\n%%EOF";

    $halaman = TeksPdf::perHalaman($pdf);

    expect($halaman)->toHaveCount(1);
    expect($halaman[0])->toContain('Satu')->toContain('Dua');
});

test('objek font tidak tertukar jadi halaman gara-gara /Length1', function () {
    /*
     | Objek font dompdf menulis /Length1 (panjang asli) DI SAMPING /Length
     | (panjang terkompresi). Pembacaan panjang yang salah di situ menggeser
     | penunjuk baca dan merusak SELURUH stream sesudahnya — jadi yang
     | dijaga bukan fontnya, melainkan halaman yang datang setelahnya.
     */
    $fontPalsu = gzcompress(str_repeat("\x00\x01font", 200));
    $halamanPadat = gzcompress("BT 24.000 766.671 Td /F1 7.5 Tf  [(Sesudah font)] TJ ET\n");

    $pdf = "%PDF-1.7\n"
        ."1 0 obj\n<< /Length1 2000 /Length ".strlen($fontPalsu)." /Filter /FlateDecode >>\nstream\n"
        .$fontPalsu."\nendstream\nendobj\n"
        ."2 0 obj\n<< /Length ".strlen($halamanPadat)." /Filter /FlateDecode >>\nstream\n"
        .$halamanPadat."\nendstream\nendobj\n%%EOF";

    $halaman = TeksPdf::perHalaman($pdf);

    expect($halaman)->toHaveCount(1);
    expect($halaman[0])->toContain('Sesudah font');
});
