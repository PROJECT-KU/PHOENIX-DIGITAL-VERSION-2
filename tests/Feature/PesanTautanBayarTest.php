<?php

use App\Support\PesanTautanBayar;

/*
 | Pesan WhatsApp yang menyertai tautan halaman bayar DOKU.
 |
 | Dilaporkan pemilik proyek 24 Des 2026 atas tangkapan pesan yang terkirim
 | dari layar Daftarkan Rombongan: "pesan nya kurang profesional dan belum
 | sesuai". Isinya satu baris —
 |
 |   Halo, ini tautan untuk membayar sewanya: https://…
 |
 | — dan tiga hal salah sekaligus. Ia menyebut SEWA kepada pelanggan trip;
 | ia tidak menyebut nominal yang harus dibayar; dan ia tidak menyebut kode
 | unik, padahal justru kode unik yang membuat nominalnya tidak bulat.
 |
 | Sebabnya struktural, bukan salah ketik: pesannya diketik di partial yang
 | dipakai TIGA layar, jadi kalimat yang benar di satu layar terpaksa dipakai
 | dua layar lain.
 */

function tagihanDokuUji(array $ganti = []): array
{
    return array_replace([
        'url' => 'https://staging.doku.com/checkout-link-v2/df46b9ab',
        'jenis_label' => 'Uang Muka (DP)',
        'nominal_teks' => 'Rp 203.903',
        'nominal_pokok' => 202_500,
        'kode_unik' => 1_403,
        'metode_label' => 'QRIS (semua e-wallet & m-banking)',
        'kedaluwarsa_pada' => '2026-12-25T21:05:00+07:00',
    ], $ganti);
}

test('pesannya menyapa dengan nama dan menyebut APA yang dibayar', function () {
    $pesan = PesanTautanBayar::susun(
        tagihanDokuUji(),
        'Joko',
        'pendaftaran rombongan Open Trip Dieng Sunrise',
        'OT-2412-8KDTBM',
    );

    expect($pesan)->toStartWith('Halo Kak Joko,');
    expect($pesan)->toContain('Uang Muka (DP)');
    expect($pesan)->toContain('pendaftaran rombongan Open Trip Dieng Sunrise');
    /*
     | Kodenya di barisnya SENDIRI, tidak dikurung di ujung kalimat: nama
     | paket sering sudah memuat kurung sendiri — "Open Trip Dieng Sunrise
     | (UJI COBA)" — dan kode yang menyusul menghasilkan dua kurung
     | berdampingan. Terpotret 24 Des 2026 saat keluarannya dibaca.
     */
    expect(explode("\n", $pesan))->toContain('Kode pemesanan: OT-2412-8KDTBM');
    expect($pesan)->not->toContain('(kode OT-2412-8KDTBM)');

    /*
     | Dan TIDAK menyebut sewa. Ini asersi yang merekam cacat aslinya: kalimat
     | lamanya berbunyi "tautan untuk membayar sewanya", dan yang menerimanya
     | pelanggan trip.
     */
    expect($pesan)->not->toContain('sewa');
});

test('nominalnya disebut PERSIS, berikut asal angka ganjilnya', function () {
    /*
     | Uang muka yang tidak pernah disebut angkanya bukan uang muka, cuma
     | istilah — yang menerimanya lewat WhatsApp mentransfer seluruh total,
     | atau tidak mentransfer sama sekali.
     |
     | Dan asal angkanya wajib disebut: DOKU menagih pokok + kode unik, jadi
     | nominalnya tidak pernah bulat. Yang menerima angka ganjil tanpa
     | penjelasan MEMBULATKANNYA, dan nominal yang dibulatkan tidak dikenali
     | gerbangnya — uangnya masuk, pembayarannya tidak pernah tercatat.
     */
    $pesan = PesanTautanBayar::susun(tagihanDokuUji(), 'Joko');

    expect($pesan)->toContain('Rp 203.903');
    expect($pesan)->toContain('Rp 202.500');
    expect($pesan)->toContain('Rp 1.403');
    expect($pesan)->toContain('kode unik');
    expect($pesan)->toContain('dibulatkan');
});

test('tanpa kode unik, kalimat pembulatan TIDAK ikut terbit', function () {
    /*
     | Peringatan yang tidak berlaku membuat peringatan berikutnya diabaikan.
     | Tagihan tanpa kode unik nominalnya memang bulat, dan menyuruh orang
     | "jangan membulatkan" angka yang sudah bulat terbaca sebagai pesan yang
     | disusun mesin tanpa membaca isinya.
     */
    $pesan = PesanTautanBayar::susun(tagihanDokuUji(['kode_unik' => 0, 'nominal_pokok' => 0]));

    expect($pesan)->toContain('Rp 203.903');
    expect($pesan)->not->toContain('kode unik');
    expect($pesan)->not->toContain('dibulatkan');
});

test('batas berlakunya disebut, dalam zona waktu aplikasi', function () {
    /*
     | Halaman DOKU kedaluwarsa. Tautan yang dibuka besok memperlihatkan
     | halaman mati, dan yang membukanya menyimpulkan tokonya yang rusak,
     | bukan tautannya yang lewat.
     */
    config(['app.timezone' => 'Asia/Jakarta']);

    $pesan = PesanTautanBayar::susun(tagihanDokuUji());

    /*
     | Bulannya BAHASA INDONESIA, dan itu disebut tegas di sini karena ia
     | tidak datang sendiri: locale lemon 'en', jadi translatedFormat
     | memulangkan "25 December 2026" di tengah pesan yang seluruh kalimat
     | lainnya bahasa Indonesia. Terpotret 24 Des 2026, dan yang membacanya
     | pelanggan — bukan admin.
     */
    expect($pesan)->toContain('berlaku sampai 25 Desember 2026, 21.05');
    expect($pesan)->not->toContain('December');

    /*
     | Dan ISO-nya TIDAK pernah ditulis apa adanya: "berlaku sampai
     | 2026-12-25T21:05:00+07:00" di WhatsApp terbaca sebagai pesan yang salah
     | kirim.
     */
    expect($pesan)->not->toContain('T21:05');
});

test('tenggat yang tidak terbaca DIHILANGKAN, bukan ditulis apa adanya', function () {
    $pesan = PesanTautanBayar::susun(tagihanDokuUji(['kedaluwarsa_pada' => 'entah kapan']));

    expect($pesan)->not->toContain('berlaku sampai');
    expect($pesan)->not->toContain('entah kapan');

    // Dan sisanya tetap terbit — satu kunci rusak tidak menjatuhkan pesannya.
    expect($pesan)->toContain('https://staging.doku.com/checkout-link-v2/df46b9ab');
});

test('tanpa nama, sapaannya tetap sopan dan tidak menggantung', function () {
    $pesan = PesanTautanBayar::susun(tagihanDokuUji());

    expect($pesan)->toStartWith('Halo,');
    expect($pesan)->not->toContain('Halo Kak ,');
});

test('tanpa metode, kalimatnya tetap mengantar ke tautannya', function () {
    /*
     | "Terserah" adalah keadaan yang sah: pelanggan yang belum memutuskan
     | dibuatkan halaman DOKU dengan seluruh channel aktif. Pesan yang
     | berbunyi "Pembayarannya lewat :" pada keadaan itu terbaca sebagai
     | pesan yang terpotong.
     */
    $pesan = PesanTautanBayar::susun(tagihanDokuUji(['metode_label' => null]));

    expect($pesan)->toContain('Silakan dibuka lewat tautan berikut:');
    expect($pesan)->not->toContain('lewat :');
});

test('tanpa tautan, tidak ada pesan sama sekali', function () {
    /*
     | Bukan kehati-hatian berlebih: tombol WhatsApp hanya terbit kalau
     | pesannya tidak kosong, jadi pesan tanpa tautan berarti tombol yang
     | mengirim ajakan membayar TANPA cara membayarnya.
     */
    expect(PesanTautanBayar::susun(tagihanDokuUji(['url' => ''])))->toBe('');
    expect(PesanTautanBayar::susun([]))->toBe('');
});

test('tautannya berdiri di barisnya SENDIRI', function () {
    /*
     | WhatsApp menautkan URL yang dikenalinya, dan tanda baca yang menempel
     | di belakangnya ikut termakan — "…/df46b9ab." menghasilkan tautan yang
     | berakhir titik dan halaman yang tidak ditemukan. Barisnya sendiri
     | menutup seluruh golongan cacat itu sekaligus.
     */
    $pesan = PesanTautanBayar::susun(tagihanDokuUji(), 'Joko');
    $baris = explode("\n", $pesan);

    expect($baris)->toContain('https://staging.doku.com/checkout-link-v2/df46b9ab');
});

test('panel hasil tautan memanggil penyusunnya, tidak mengetik pesannya sendiri', function () {
    /*
     | Penjaga struktural, dan ia yang menahan cacat aslinya kembali. Partial
     | ini dipakai tiga layar; begitu pesannya diketik lagi di dalamnya,
     | ketiganya terpaksa memakai kalimat yang sama walaupun yang dibayar
     | berbeda benda — dan pelanggan trip menerima kalimat tentang sewa.
     */
    $blade = resource_path('views/livewire/pages/admin/orcha/penyewaan/partials/hasil-tautan.blade.php');

    expect(file_exists($blade))->toBeTrue('partial panel hasil tautan tidak ditemukan');

    $isi = file_get_contents($blade);

    expect($isi)->toContain('PesanTautanBayar::susun');
    expect($isi)->not->toContain('ini tautan untuk membayar sewanya');
});

test('ketiga layar yang memakai panelnya MENGIRIM nama, objek, dan kodenya', function () {
    /*
     | Tanpa ketiganya pesannya tetap terbit — dan itu justru bahayanya: ia
     | menyapa tanpa nama dan menyebut "halaman pembayarannya" tanpa menyebut
     | pembayaran APA. Pemesan yang punya dua pesanan berjalan tidak punya
     | cara tahu yang mana, dan yang salah bayar adalah yang membayar dua kali
     | untuk pesanan yang sama.
     |
     | Berkasnya dicari lewat pemindai, bukan diketik satu per satu: layar
     | keempat yang memakai panel ini besok harus ikut ketahuan.
     */
    $akar = resource_path('views/livewire/pages/admin/orcha');
    $pemakai = [];

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($akar));

    foreach ($iterator as $item) {
        if (! $item->isFile() || ! str_ends_with($item->getFilename(), '.blade.php')) {
            continue;
        }

        $isi = file_get_contents($item->getPathname());

        if (! str_contains($isi, 'partials.hasil-tautan')) {
            continue;
        }

        $pemakai[$item->getFilename()] = str_contains($isi, 'namaPenerima')
            && str_contains($isi, 'objekBayar')
            && str_contains($isi, 'kodePesanan');
    }

    expect($pemakai)->not->toBeEmpty('pemindai tidak menemukan satu pun pemakai panelnya');
    expect(count($pemakai))->toBeGreaterThanOrEqual(3, 'pemakai panelnya kurang dari tiga — pemindainya salah jalur');

    $lalai = array_keys(array_filter($pemakai, fn ($lengkap) => ! $lengkap));

    expect($lalai)->toBe([], 'memakai panel hasil tautan tanpa mengirim nama/objek/kode: '.implode(', ', $lalai));
});
