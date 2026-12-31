<?php

/**
 * Tiap keperluan pesan kontak punya LAMBANG dan WARNANYA sendiri.
 *
 * Penjaga ini lahir dari cacat yang sudah sampai ke pelanggan. Orcha menambah
 * keperluan ketujuh — "Tanya Event Kantor" — pada Desember 2026, dan sejak
 * hari itu pengunjung bisa memilihnya di formulir kontak. Di lemon ia tidak
 * punya ikon maupun warna: lencananya jatuh ke `bi-chat-dots` dan abu dasar,
 * jadi "Event Kantor" tampak persis seperti "Lainnya" di kotak masuk DAN di
 * halaman detailnya.
 *
 * Yang membuatnya lolos berbulan-bulan bukan ketiadaan uji, melainkan uji
 * yang memeriksa daftar yang salah: `OrchaDashboardTest` memutari
 * `config('orcha.keperluan_kontak')` yang waktu itu TIDAK ADA di lemon, jatuh
 * ke daftar cadangan berisi enam yang diketik di dalam ujinya sendiri, lalu
 * hijau tanpa pernah menyentuh yang ketujuh. Penjaga yang daftarnya ikut
 * mengecil bersama cacatnya bukan penjaga.
 *
 * Karena itu di sini daftarnya DITEGASKAN tujuh, dan sumbernya config —
 * supaya menambah keperluan kedelapan tanpa ikon atau warnanya langsung
 * merah, bukan diam-diam kelabu.
 */

use App\Support\KeperluanKontak;

/** Isi lembar gaya bersama, tempat warna keperluan tinggal. */
function pkkGaya(): string
{
    return file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/partials/gaya.blade.php')
    );
}

test('daftar keperluan di lemon mencerminkan Orcha, bukan menyusut sendiri', function () {
    $kode = KeperluanKontak::kode();

    /*
     | Tujuh, dan disebutkan satu per satu. Angka telanjang (toHaveCount(7))
     | lolos untuk tujuh kode yang SALAH; nama kodenyalah yang menentukan
     | apakah kotak masuk mengenali apa yang dikirim formulir.
     */
    expect($kode)->toBe([
        'open_trip', 'private_trip', 'study_tour', 'event_kantor',
        'sewa_kendaraan', 'kerja_sama', 'lainnya',
    ]);
});

test('tiap keperluan punya ikonnya sendiri, dan ikonnya berbeda-beda', function () {
    $kode = KeperluanKontak::kode();

    foreach ($kode as $satu) {
        // assertArrayHasKey, BUKAN expect()->toHaveKey($kunci, $pesan):
        // argumen kedua toHaveKey adalah NILAI yang diharapkan, bukan pesan
        // galat — jadi ia menuntut ikonnya sama dengan kalimat itu dan merah
        // selamanya. Sekeluarga dengan jebakan toContain($jarum, $pesan).
        $this->assertArrayHasKey($satu, KeperluanKontak::IKON,
            "keperluan '{$satu}' tidak punya ikon — lencananya akan memakai ikon cadangan");
    }

    // Ikon yang kembar sama saja dengan tidak ada: dua keperluan berbeda yang
    // dilambangkan benda yang sama tetap harus dibaca namanya satu per satu.
    $ikon = array_intersect_key(KeperluanKontak::IKON, array_flip($kode));
    expect(count(array_unique($ikon)))->toBe(count($kode));
});

test('tiap keperluan punya warnanya sendiri di lembar gaya bersama', function () {
    $gaya = pkkGaya();
    $warna = [];

    foreach (KeperluanKontak::kode() as $satu) {
        $pola = '/\.ps-keperluan\[data-keperluan="'.preg_quote($satu, '/').'"\][^{]*\{([^}]*)\}/';

        $this->assertMatchesRegularExpression($pola, $gaya,
            "keperluan '{$satu}' tidak punya warna — lencananya tampil abu dasar, kembar dengan Lainnya");

        preg_match($pola, $gaya, $cocok);
        $warna[$satu] = trim($cocok[1]);
    }

    // Dan tidak ada dua keperluan yang warnanya sama persis. Inilah bentuk
    // cacat aslinya: yang ketujuh memakai warna dasar yang juga dipakai
    // "Lainnya", bukan tidak berwarna sama sekali.
    expect(count(array_unique($warna)))->toBe(count($warna));
});

test('kedua layar mengambil ikonnya dari satu tempat, tidak mengetik sendiri', function () {
    /*
     | Daftar ikon yang diketik dua kali adalah bentuk asli cacat ini: yang
     | satu bisa diperbarui dan yang lain tidak, dan tidak ada galat apa pun
     | yang menandainya.
     */
    foreach (['pesan/index.blade.php', 'pesan/detail.blade.php'] as $berkas) {
        $layar = file_get_contents(
            resource_path('views/livewire/pages/admin/orcha/'.$berkas)
        );

        $this->assertStringContainsString('KeperluanKontak::ikon(', $layar,
            "layar {$berkas} tidak memakai daftar ikon bersama");

        $this->assertStringNotContainsString('$ikonKeperluan', $layar,
            "layar {$berkas} masih menyimpan salinan daftar ikonnya sendiri");
    }
});
