<?php

/**
 * Kolom manifes harus SEGARIS antar-kelompok titik jemput.
 *
 * Manifes mengelompokkan peserta per titik jemput, dan tiap kelompok punya
 * TABELNYA SENDIRI. Selama tata letak tabelnya otomatis, `width="24%"` di
 * dalam <td> hanya saran: dompdf menghitung ulang lebar tiap kolom dari isi
 * yang sebenarnya ada di tabel itu. Kelompok yang kolom bus dan kontak
 * daruratnya kosong karena itu mendapat pembagian lebar yang berbeda dari
 * kelompok yang terisi — dan di atas kertas kolomnya tidak segaris.
 *
 * Yang dirugikan bukan keindahan: lembar ini dibawa berdiri di parkiran dan
 * dibaca dengan menyusuri kolom. Kolom yang berpindah tempat di tiap
 * kelompok membuat matanya mencari ulang dari awal, satu kelompok demi satu
 * kelompok.
 *
 * Dijaga dengan mencetak PDF-nya sungguhan lalu membaca letak teksnya, bukan
 * dengan memeriksa CSS-nya: yang menentukan hasil akhir dompdf, dan aturan
 * yang terbaca benar bisa saja tidak dipakai (persen yang berjumlah lebih
 * dari 100 membuat table-layout: fixed membagi ulang sisanya).
 */

use Barryvdh\DomPDF\Facade\Pdf;
use Tests\Support\TeksPdf;

/**
 * Letak kolom tiap baris tajuk, dari PDF yang benar-benar dicetak.
 *
 * @return array<int, array{y: float, kolom: array<int, float>, label: array<int, string>}>
 */
function tajukManifes(string $pdf): array
{
    $semua = TeksPdf::teksBerposisi($pdf);

    $hasil = [];

    foreach ($semua as $satu) {
        if (mb_strtoupper($satu['teks']) !== 'NAIK') {
            continue;
        }

        // Toleransi 14px: judul dua kata ("BUS & KAMAR") turun baris, jadi
        // satu baris tajuk terdiri dari dua garis dasar yang berbeda.
        $sebaris = array_values(array_filter(
            $semua,
            fn ($s) => abs($s['y'] - $satu['y']) < 14.0
        ));

        usort($sebaris, fn ($a, $b) => $a['x'] <=> $b['x']);

        $hasil[] = [
            'y' => $satu['y'],
            'kolom' => array_values(array_unique(array_map(fn ($s) => $s['x'], $sebaris))),
            'label' => array_map(fn ($s) => $s['teks'], $sebaris),
        ];
    }

    return $hasil;
}

/** Manifes rombongan: satu kelompok kosong isinya, satu kelompok terisi. */
function pdfManifesRombongan(): string
{
    $daftar = [
        [
            'kode' => 'OT-1608-ZT8K', 'nama' => 'Pemesan Satu', 'whatsapp' => '0895-4217-35441',
            'peserta' => [
                ['nama' => 'sofyan', 'titik_jemput' => 'Aut proident molest',
                    'bus' => null, 'kursi' => null, 'kamar' => null],
            ],
        ],
        [
            'kode' => 'OT-0112-NK636V', 'nama' => 'Pemesan Dua', 'whatsapp' => '0895-4217-35441',
            'peserta' => [
                ['nama' => 'abc', 'titik_jemput' => 'Jogja', 'bus' => 'Bus 1', 'kursi' => '10', 'kamar' => null],
                ['nama' => 'joko', 'titik_jemput' => 'Jogja', 'bus' => 'Bus 1', 'kursi' => '3', 'kamar' => '201'],
            ],
        ],
    ];

    /*
     | Kesehatan HANYA pada kelompok kedua — dan itu yang memicu cacatnya.
     |
     | Tanpa beda isi, dompdf kebetulan memberi kedua tabel lebar yang sama
     | dan uji ini lulus atas keadaan yang tidak pernah diuji. Terukur:
     | dengan kesehatan di salah satu kelompok saja, kolom "Bus & kamar"
     | bergeser 34px dan "Kode & WhatsApp" 50,2px sebelum diperbaiki.
     */
    $kesehatan = [[
        ['nama_peserta' => 'joko', 'usia' => 41, 'jenis_kelamin' => 'Laki-laki',
            'golongan_darah' => 'A', 'tingkat_perhatian' => 'tinggi',
            'kontak_darurat' => ['nama' => 'Siti Rahmawati Nurhaliza', 'hp' => '0812-3456-7890']],
    ]];

    return Pdf::loadView('exports.orcha-manifest-daftar-pdf', [
        'daftar' => $daftar,
        'kesehatan' => $kesehatan,
        'saringan' => [],
    ])->setPaper('a4')->output();
}

/** Manifes tour leader untuk satu pendaftaran. */
function pdfManifesTourLeader(): string
{
    $pendaftaran = [
        'kode' => 'OT-0112-NK636V', 'nama' => 'Pemesan', 'whatsapp' => '0895-4217-35441',
        'jumlah_peserta' => 3, 'titik_jemput' => 'Jogja',
        'tanggal_berangkat' => '2026-12-07', 'paket' => ['nama' => 'Open Trip Dieng'],
        'status' => 'lunas', 'status_label' => 'Lunas', 'sisa' => 0, 'sisa_teks' => 'Rp 0',
        'total' => 1000000, 'total_teks' => 'Rp 1.000.000', 'dibayar_teks' => 'Rp 1.000.000',
        'peserta' => [
            ['nama' => 'sofyan', 'bus' => null, 'kursi' => null, 'kamar' => null],
            ['nama' => 'abc', 'bus' => 'Bus 1', 'kursi' => '10', 'kamar' => null],
            ['nama' => 'joko', 'bus' => 'Bus 1', 'kursi' => '3', 'kamar' => '201'],
        ],
        'jemput_per_titik' => [
            'Aut proident molest' => ['sofyan'],
            'Jogja' => ['abc', 'joko'],
        ],
        'peserta_belum_isi' => [],
    ];

    $riwayat = [
        ['nama_peserta' => 'joko', 'usia' => 41, 'jenis_kelamin' => 'Laki-laki',
            'golongan_darah' => 'A', 'tingkat_perhatian' => 'tinggi',
            'kontak_darurat' => ['nama' => 'Siti Rahmawati Nurhaliza', 'hp' => '0812-3456-7890']],
    ];

    return Pdf::loadView('exports.orcha-manifest-pdf', [
        'pendaftaran' => $pendaftaran,
        'riwayat' => $riwayat,
    ])->setPaper('a4')->output();
}

test('manifes rombongan: kolom tiap kelompok titik jemput mulai di tempat yang sama', function () {
    $tajuk = tajukManifes(pdfManifesRombongan());

    // Anti-lulus-hampa: tanpa ini, PDF yang gagal terbaca akan lulus dengan
    // nol kelompok untuk dibandingkan.
    expect($tajuk)->toHaveCount(2, 'Dua kelompok titik jemput harus tercetak');

    expect($tajuk[1]['kolom'])->toBe(
        $tajuk[0]['kolom'],
        "Kolom bergeser antar-kelompok.\n".
        'kelompok 1: '.implode(' ', $tajuk[0]['kolom'])."\n".
        'kelompok 2: '.implode(' ', $tajuk[1]['kolom'])
    );

    expect($tajuk[0]['kolom'])->toHaveCount(7, 'Tabelnya tujuh kolom, semuanya bertulisan');
});

test('manifes tour leader: kolom tiap kelompok titik jemput mulai di tempat yang sama', function () {
    $tajuk = tajukManifes(pdfManifesTourLeader());

    expect($tajuk)->toHaveCount(2, 'Dua kelompok titik jemput harus tercetak');

    expect($tajuk[1]['kolom'])->toBe(
        $tajuk[0]['kolom'],
        "Kolom bergeser antar-kelompok.\n".
        'kelompok 1: '.implode(' ', $tajuk[0]['kolom'])."\n".
        'kelompok 2: '.implode(' ', $tajuk[1]['kolom'])
    );
});

test('judul kolom tidak terpotong jadi dua baris oleh lebar yang dikunci', function () {
    /*
     | Akibat yang HARUS ikut ditangani, bukan diabaikan.
     |
     | Sebelum lebarnya dikunci, dompdf diam-diam melebarkan kolom sempit
     | supaya judulnya muat. Sesudah dikunci ia tidak lagi boleh — dan
     | "NAIK" tercetak sebagai "NAI" lalu "K" di baris berikutnya, "KAMAR"
     | jadi "KAMA" lalu "R". Keduanya benar-benar terjadi saat perbaikan
     | ini dikerjakan, dan keduanya lolos dari uji kesegarisan di atas:
     | kolomnya memang tetap segaris, cuma judulnya patah.
     */
    $berkas = [
        'rombongan' => [pdfManifesRombongan(),
            ['NAIK', 'NO', 'NAMA PESERTA', 'KESEHATAN', 'KONTAK DARURAT']],
        'tour leader' => [pdfManifesTourLeader(),
            ['NAIK', 'NO', 'NAMA PESERTA', 'BUS & KURSI', 'KAMAR', 'KESEHATAN', 'KONTAK DARURAT']],
    ];

    foreach ($berkas as $nama => [$pdf, $judul]) {
        $tajuk = tajukManifes($pdf);

        expect($tajuk)->not->toBeEmpty("$nama: tidak ada baris tajuk yang terbaca");

        foreach ($judul as $satu) {
            expect(in_array($satu, $tajuk[0]['label'], true))->toBeTrue(
                "$nama: judul kolom \"$satu\" tidak tercetak utuh — terbaca sebagai ".
                implode(' | ', $tajuk[0]['label'])
            );
        }
    }
});

test('lebar kolom tiap tabel manifes berjumlah TEPAT 100 persen', function () {
    /*
     | Syarat yang membuat `table-layout: fixed` berarti.
     |
     | Lebih dari 100 dan sisanya dibagi ulang oleh dompdf — kuncinya
     | kehilangan arti tanpa satu pun galat, dan kolomnya kembali bergeser.
     | Berkas daftar sempat berjumlah 102%, dan itulah keadaannya saat
     | cacat ini dilaporkan.
     |
     | Diperiksa di SUMBERNYA supaya pesannya menunjuk langsung ke angka
     | yang salah; kesegarisan hasil akhirnya dijaga uji di atas.
     */
    $berkas = [
        'exports/orcha-manifest-daftar-pdf.blade.php',
        'exports/orcha-manifest-pdf.blade.php',
    ];

    $diperiksa = 0;

    foreach ($berkas as $jalur) {
        $isi = file_get_contents(resource_path('views/'.$jalur));

        // str_contains + toBeTrue, BUKAN toContain: toContain di Pest
        // variadik — argumen kedua dibacanya sebagai jarum KEDUA, bukan
        // sebagai pesan, jadi ujinya gagal menuntut kalimat pesannya sendiri
        // ada di dalam berkas. Sudah menggigit sekali di repo ini.
        expect(str_contains($isi, '.orang { table-layout: fixed; }'))->toBeTrue(
            "$jalur: lebar kolomnya hanya saran selama tata letaknya otomatis");

        preg_match_all('/class="orang"[^>]*>(.*?)<\/table>/s', $isi, $tabel);

        foreach ($tabel[1] as $blok) {
            if (! preg_match('/<tr class="tajuk-orang">(.*?)<\/tr>/s', $blok, $tajuk)) {
                continue;
            }

            preg_match_all('/width="(\d+)%"/', $tajuk[1], $lebar);
            $jumlah = array_sum(array_map('intval', $lebar[1]));
            $diperiksa++;

            expect($jumlah)->toBe(100,
                "$jalur: satu tabel .orang berjumlah $jumlah% (".implode('+', $lebar[1]).')');
        }
    }

    expect($diperiksa)->toBeGreaterThanOrEqual(4,
        'Pemindainya tidak menemukan tabel yang cukup — ia lulus hampa');
});
