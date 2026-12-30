<?php

/**
 * "DP Masuk" pada sewa yang lunas dibacakan "Sudah dibayar".
 *
 * Permintaan pemilik proyek 30 Des 2026, keputusan atas pertanyaan yang
 * ditinggalkan putaran sebelumnya. Latarnya: keterangan di ubin Total tagihan
 * sudah menjawab berapa yang masuk, tapi lencana keadaannya masih berbunyi
 * "DP Masuk" pada pesanan yang sudah dibayar penuh dari titipan — kata yang
 * salah, karena yang masuk bukan DP melainkan seluruhnya.
 *
 * Yang DIPUTUSKAN pemilik proyek: ganti KATANYA, jangan tambah status `lunas`
 * ke Orcha. Karena itu uji ini menjaga dua hal sekaligus — kata yang terbaca
 * BERUBAH, dan kunci yang terkirim TIDAK. Kalau hanya yang pertama dijaga,
 * "perapian" berikutnya bisa menukar nilai option-nya dan saringan daftar
 * berhenti cocok tanpa satu uji pun merah.
 */

use App\Support\LabelKeadaanSewa;

/*
 | HANYA SATU berkas uji yang di-require.
 |
 | beforeEach() milik Pest berlaku per BERKAS dan panggilan kedua MENGGANTI
 | yang pertama — jadi me-require dua berkas uji sekaligus mematikan penyiapan
 | salah satunya, dan uji-uji yang ikut terbawa gagal berjamaah karena
 | penyiapan yang hilang, bukan karena kodenya. Sudah terjadi di berkas ini:
 | 15 merah sekaligus, tidak satu pun tentang hal yang diuji di sini.
 | Uji untuk DAFTAR sewa karena itu tinggal di OrchaSewaDaftarTest.php, yang
 | penyiapannya sudah benar untuk layar itu.
 */
require_once __DIR__.'/OrchaUbinTagihanSewaTest.php';

// ───────────────────────── aturannya sendiri ─────────────────────────

test('hanya dp_masuk yang dibacakan ulang, keadaan lain tetap namanya', function () {
    /*
     | Sewa yang sudah berjalan atau selesai lebih tepat disebut begitu
     | daripada disebut menurut uangnya: di situ yang ditanya admin bukan
     | lagi "sudah bayar belum", melainkan "unitnya di mana".
     */
    $lunas = ['tagihan' => ['total' => 400_000, 'sudah' => 400_000, 'sisa' => 0, 'lunas' => true]];

    expect(LabelKeadaanSewa::tertutup($lunas + ['status' => 'dp_masuk']))->toBeTrue();

    foreach (['baru', 'dikonfirmasi', 'berjalan', 'selesai', 'batal'] as $lain) {
        expect(LabelKeadaanSewa::tertutup($lunas + ['status' => $lain]))
            ->toBeFalse("keadaan '$lain' ikut dibacakan ulang, padahal tidak boleh");
    }
});

test('tagihan yang totalnya nol TIDAK dihitung sudah dibayar', function () {
    /*
     | Cacat yang nyaris masuk bersama perubahan ini: `lunas` bernilai BENAR
     | juga saat totalnya nol — yaitu saat harganya belum ditentukan karena
     | vendornya belum dipilih. Lencana "Sudah dibayar" di situ adalah
     | pernyataan tentang peristiwa yang tidak pernah terjadi, dan ia tampil
     | seperti hasil hitungan.
     */
    expect(LabelKeadaanSewa::tertutup([
        'status' => 'dp_masuk',
        'tagihan' => ['total' => 0, 'sudah' => 0, 'sisa' => 0, 'lunas' => true],
    ]))->toBeFalse();

    // Tanpa tagihan sama sekali — pesanan yang baru saja dicatat.
    expect(LabelKeadaanSewa::tertutup(['status' => 'dp_masuk']))->toBeFalse();
});

test('kunci pilihannya TIDAK berubah, hanya katanya', function () {
    /*
     | Inti keputusannya. Kalau kuncinya ikut berganti, memilih "Sudah
     | dibayar" mengirim keadaan yang tidak dikenal Orcha, dan saringan
     | daftar serta penghitung tab berhenti cocok — kerusakan yang jauh
     | lebih besar daripada kata yang kurang tepat.
     */
    $semula = ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk', 'selesai' => 'Selesai'];

    $hasil = LabelKeadaanSewa::pilihan($semula, [
        'status' => 'dp_masuk',
        'tagihan' => ['total' => 400_000, 'sudah' => 400_000, 'sisa' => 0, 'lunas' => true],
    ]);

    expect(array_keys($hasil))->toBe(array_keys($semula))
        ->and($hasil['dp_masuk'])->toBe('Sudah dibayar')
        // Yang lain tidak ikut tersentuh.
        ->and($hasil['baru'])->toBe('Baru')
        ->and($hasil['selesai'])->toBe('Selesai');
});

test('daftar pilihannya dirakit per pesanan, bukan sekali untuk seluruh tabel', function () {
    /*
     | Di daftar sewa tiap baris punya kotak pilihnya sendiri dari SATU larik
     | $pilihanStatus. Kalau lariknya dibacakan ulang sekali di komponen,
     | baris yang BELUM lunas ikut berbunyi "Sudah dibayar" — persis
     | kebohongan yang perubahan ini mau hilangkan, cuma pindah baris.
     */
    $pilihan = ['dp_masuk' => 'DP Masuk'];

    $belum = LabelKeadaanSewa::pilihan($pilihan, [
        'status' => 'dp_masuk',
        'tagihan' => ['total' => 400_000, 'sudah' => 150_000, 'sisa' => 250_000, 'lunas' => false],
    ]);

    expect($belum['dp_masuk'])->toBe('DP Masuk');
});

// ───────────────────────── di layarnya ─────────────────────────

/**
 * Kata pada butir `dp_masuk` DI DALAM kotak pilih keadaan.
 *
 * Dibaca dari butirnya, bukan dicari di seluruh halaman. Versi pertama uji
 * ini memakai toContain('Sudah dibayar') dan LULUS sementara kotak pilihnya
 * tergambar tanpa satu pun butir — katanya ketemu di tempat lain. Yang
 * dipersoalkan letaknya, jadi yang diperiksa harus letaknya.
 */
function lsdButir(string $html): string
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);

    $xp = new DOMXPath($dom);
    $butir = $xp->query("//select[contains(@class,'sw-status')]//option[@value='dp_masuk']");

    expect($butir->length)->toBe(1, 'butir dp_masuk di kotak pilih keadaan tidak ketemu');

    return trim($butir->item(0)->textContent);
}

test('kotak keadaan di rincian sewa berbunyi Sudah dibayar saat lunas', function () {
    expect(lsdButir(utsLayar(utsSewa(400_000, 400_000))))->toBe('Sudah dibayar');
});

test('kotak keadaan tetap DP Masuk selama masih ada sisa', function () {
    expect(lsdButir(utsLayar(utsSewa(400_000, 150_000))))->toBe('DP Masuk');
});

test('butir yang terpilih tetap bernilai dp_masuk, bukan kata barunya', function () {
    /*
     | Inti keputusan pemilik proyek: ganti KATANYA, jangan tambah status.
     | Kalau nilainya ikut berganti, memilihnya mengirim keadaan yang tidak
     | dikenal Orcha dan saringan daftar berhenti cocok — kerusakan yang jauh
     | lebih besar daripada kata yang kurang tepat.
     */
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.utsLayar(utsSewa(400_000, 400_000)));

    $xp = new DOMXPath($dom);
    $terpilih = $xp->query("//select[contains(@class,'sw-status')]//option[@selected]");

    expect($terpilih->length)->toBe(1)
        ->and($terpilih->item(0)->getAttribute('value'))->toBe('dp_masuk')
        ->and(trim($terpilih->item(0)->textContent))->toBe('Sudah dibayar');
});

test('nada amber dicabut saat lunas, dan tetap amber selama masih ada sisa', function () {
    /*
     | Amber berarti "masih ditunggu". Kotak yang berkata "Sudah dibayar"
     | dengan warna menunggu membantah dirinya sendiri — cacat yang SAMA
     | dengan yang dilaporkan pemilik proyek, cuma pindah tempat.
     |
     | Yang dijaga PENANDANYA, bukan nilai warnanya: nadanya hidup di
     | gaya.blade.php dan uji yang mencocokkan hex akan merah tiap kali
     | paletnya disetel. Nada yang dipakai salinan persis milik "selesai".
     */
    $tanda = function (array $sewa): string {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.utsLayar($sewa));

        $xp = new DOMXPath($dom);
        $pilih = $xp->query("//select[contains(@class,'orcha-status-ringkas')]");

        expect($pilih->length)->toBe(1, 'kotak pilih keadaan tidak ketemu');

        return $pilih->item(0)->getAttribute('data-lunas');
    };

    expect($tanda(utsSewa(400_000, 400_000)))->toBe('1')
        ->and($tanda(utsSewa(400_000, 150_000)))->toBe('0')
        // Harga yang belum ada bukan "sudah dibayar".
        ->and($tanda(utsSewa(0, 0)))->toBe('0');
});

test('aturan nadanya dipaku pada dp_masuk, bukan pada data-lunas sendirian', function () {
    /*
     | `data-lunas` dipasang di SETIAP kotak pilih, termasuk yang keadaannya
     | batal atau selesai. Aturan yang cuma menyebut [data-lunas="1"] akan
     | menghijaukan pesanan BATAL yang kebetulan tagihannya nol — merah yang
     | berubah jadi hijau adalah kebohongan yang paling mahal di layar ini.
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/partials/gaya.blade.php'));

    expect($gaya)->toContain('.orcha-status-ringkas[data-status="dp_masuk"][data-lunas="1"]');
});
