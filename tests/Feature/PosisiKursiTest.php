<?php

/*
| Yang mana yang dekat jendela.
|
| Diminta pemilik proyek untuk lembar denah kursi. Permintaan pelanggan yang
| benar-benar datang berbunyi "ibu saya minta dekat jendela", dan sebelum ini
| admin menghitungnya sendiri dari gambar setiap kali.
*/

use App\Support\PosisiKursi;

test('bus 2-2: dua kursi tepi jendela, dua kursi tengah lorong', function () {
    $posisi = PosisiKursi::baris(['1', '2', null, '3', '4']);

    expect($posisi)->toBe([
        '1' => 'jendela',
        '2' => 'lorong',
        '3' => 'lorong',
        '4' => 'jendela',
    ]);
});

test('bus 2-3: kursi tengah di sisi kanan bukan jendela DAN bukan lorong', function () {
    /*
     | Inilah yang membuat aturannya tidak boleh "kiri dan kanan saja". Di bus
     | 2-3 ada kursi yang tidak menyentuh jendela maupun lorong, dan menyebutnya
     | salah satu dari keduanya adalah menjanjikan sesuatu yang tidak ada.
     */
    $posisi = PosisiKursi::baris(['1', '2', null, '3', '4', '5']);

    expect($posisi)->toBe([
        '1' => 'jendela',
        '2' => 'lorong',
        '3' => 'lorong',
        '4' => 'tengah',
        '5' => 'jendela',
    ]);
});

test('hiace 2-1: kursi tunggal di kanan tetap terhitung jendela', function () {
    expect(PosisiKursi::baris(['1', '2', null, '3']))->toBe([
        '1' => 'jendela',
        '2' => 'lorong',
        '3' => 'jendela',
    ]);
});

test('bangku belakang TIDAK diklaim jendela maupun lorong', function () {
    /*
     | Kenapa diuji — dan kenapa ini cacat yang nyaris terjadi:
     |
     | TataKursi mengganjal bangku belakang dengan null di UJUNG. Aturan naif
     | "bersebelahan dengan null berarti lorong" akan menandai kursi 43 sebagai
     | kursi lorong, dan aturan "indeks terakhir berarti jendela" akan menandai
     | kursi yang bukan di jendela sebagai jendela. Petaknya memang tidak
     | menyimpan di sebelah mana bangku itu berhenti.
     |
     | Yang dirugikan nyata: orang yang memintanya duduk di jendela baru tahu
     | sesudah ia duduk, dan tidak ada kursi lain yang tersisa saat itu.
     */
    $posisi = PosisiKursi::baris(['41', '42', '43', null, null]);

    expect($posisi)->toBe([
        '41' => 'belakang',
        '42' => 'belakang',
        '43' => 'belakang',
    ]);

    expect(PosisiKursi::label('belakang'))->toBe('Bangku belakang');
});

test('peta satu bus memberi posisi untuk SETIAP kursi, termasuk bangku belakang', function () {
    $petak = [
        'nama' => 'Bus 1', 'tata' => '2-2', 'lebar' => 5, 'jumlah_kursi' => 7,
        'baris' => [['1', '2', null, '3', '4'], ['5', '6', '7', null, null]],
        'kursi' => ['1', '2', '3', '4', '5', '6', '7'],
    ];

    $peta = PosisiKursi::peta($petak);

    /*
     | Tidak satu pun kursi boleh terlewat: kursi tanpa keterangan posisi akan
     | tercetak "—" di lembarnya, dan itu terbaca sebagai data yang hilang.
     |
     | Kuncinya dicocokkan sebagai ANGKA, bukan teks: PHP menormalkan kunci
     | larik yang berupa teks angka menjadi integer. Pencariannya tetap benar
     | — "$peta[$sel]" dengan $sel berupa "1" dinormalkan dengan cara yang
     | sama — tapi ujinya harus menyebut kenyataannya, bukan harapannya.
     */
    expect(array_keys($peta))->toBe([1, 2, 3, 4, 5, 6, 7]);
    expect($peta['1'])->toBe('jendela');
    expect($peta['4'])->toBe('jendela');
    expect($peta['7'])->toBe('belakang');
});

test('label untuk posisi yang tidak dikenal tidak meledak', function () {
    expect(PosisiKursi::label(null))->toBe('—');
    expect(PosisiKursi::label('entah'))->toBe('—');
});
