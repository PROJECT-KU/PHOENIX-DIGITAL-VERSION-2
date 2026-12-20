<?php

use App\Support\LamaTerlambat;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/../Fikstur/sewa-vendor.php';

/**
 * Lama keterlambatan ditulis dalam satuan yang bisa dibaca.
 *
 * Cacatnya terlihat di tangkapan layar daftar sewa: lencana merah paling
 * mencolok di barisnya berbunyi "telat 2670 jam". Angkanya benar — 111 hari
 * memang 2.670 jam — tetapi pembacanya harus membagi sendiri dengan 24, di
 * layar yang gunanya justru supaya ia tidak perlu menghitung apa pun.
 */
test('keterlambatan berbulan-bulan disebut dalam hari, bukan ribuan jam', function () {
    // 111 hari = 159.840 menit = 2.664 jam. Inilah angka di tangkapan itu.
    expect(LamaTerlambat::ringkas(111 * 1440))->toBe('111 hari')
        ->and(LamaTerlambat::ringkas(111 * 1440))->not->toContain('jam');
});

test('keterlambatan wajar tetap dalam jam, bukan "0 hari"', function () {
    /*
     | Pindah satuan di 48 jam, bukan 24: "36 jam" masih terbaca sebagai
     | sehari setengah, sementara "1 hari 12 jam" untuk telat sehari terasa
     | berlebihan. Di bawah sejam, menit.
     */
    expect(LamaTerlambat::ringkas(36 * 60))->toBe('36 jam')
        ->and(LamaTerlambat::ringkas(90))->toBe('1 jam')
        ->and(LamaTerlambat::ringkas(45))->toBe('45 menit');
});

test('baris yang MENJELASKAN denda tetap dalam jam, tidak pernah hari', function () {
    /*
     | Terdengar seperti mengulang cacat yang kelas ini dibuat untuk
     | memperbaiki, dan memang sengaja.
     |
     | Di baris rincian denda, angka ini bukan keterangan melainkan SUKU dari
     | perkaliannya: denda keterlambatan dihitung per jam lewat tenggat. "77
     | jam 38 menit lewat tenggat" bisa dicocokkan sendiri oleh admin dengan
     | rupiah di sebelahnya; "3 hari 5 jam" memutus kaitan itu, dan admin yang
     | ditanya penyewa "kok segitu?" kehilangan jalan menjawabnya.
     |
     | Jadi pembagiannya bukan panjang-pendek melainkan GUNANYA: ringkas()
     | untuk menyapu daftar, jam() untuk mencocokkan hitungan.
     */
    expect(LamaTerlambat::jam(4658))->toBe('77 jam 38 menit')
        ->and(LamaTerlambat::jam(195))->toBe('3 jam 15 menit')
        // Bahkan pada 111 hari ia TIDAK pindah ke hari.
        ->and(LamaTerlambat::jam(111 * 1440))->toBe('2664 jam 0 menit');
});

test('nol menit tetap bernilai, bukan kosong', function () {
    // Pemanggilnya sudah memutuskan baris ini telat; lencana telat tanpa
    // angka terbaca sebagai angka yang gagal dimuat.
    expect(LamaTerlambat::ringkas(0))->toBe('0 menit')
        ->and(LamaTerlambat::jam(0))->toBe('0 jam 0 menit');
});

test('menit negatif tidak menghasilkan kalimat negatif', function () {
    // Jam server yang mundur, atau tenggat yang dibetulkan ke depan. "telat
    // -3 menit" adalah kalimat yang tidak bisa ditindaklanjuti siapa pun.
    expect(LamaTerlambat::ringkas(-5))->toBe('0 menit')
        ->and(LamaTerlambat::jam(-5))->toBe('0 jam 0 menit');
});

test('daftar sewa memakai satuan terbaca itu, bukan ribuan jam', function () {
    Http::fake([
        '*/penyewaan*' => Http::response([
            'data' => [jvSewa([
                'terlambat' => true,
                'terlambat_menit' => 111 * 1440,
                'dikembalikan_pada' => null,
            ])],
            'meta' => ['total' => 1],
        ]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $isi = Livewire::actingAs(jvAdmin())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanList::class)
        ->html();

    expect($isi)->toContain('telat 111 hari')
        ->not->toContain('2664 jam');
});
