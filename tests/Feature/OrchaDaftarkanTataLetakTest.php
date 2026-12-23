<?php

/**
 * Dua aturan tata letak layar Daftarkan Rombongan yang lahir dari cacat nyata.
 *
 * 1. KOTAK ISIAN SEJAJAR. Label berketerangan ("Modal per orang (yang bertambah
 *    tiap peserta — opsional)") patah dua baris sementara pasangannya ("Harga
 *    per orang") satu baris, jadi kotak di kanan turun 9px — terukur, dan
 *    terpotret pemilik proyek. Yang memperbaikinya bukan memendekkan tulisannya
 *    (label berikutnya akan mengulangnya tanpa ada yang mengingatkan) melainkan
 *    mengunci tinggi labelnya: keterangan selalu turun ke barisnya sendiri, dan
 *    tiap label dipesan setinggi dua baris dengan tinggi baris yang ditentukan
 *    sendiri — bukan bawaan peramban, yang membuat percobaan pertama meleset
 *    8px dan tetap melorot.
 *
 * 2. DUA LAJUR. Semula semua kartu selebar halaman, bertumpuk satu lajur:
 *    separuh kanan layar kosong sepanjang halaman, dan pemilih RAB selebar
 *    990px di 1440 (1650px di layar pemilik proyek). Lajur kanan memegang angka
 *    tagihan dan keterangan layar.
 *
 * Diuji sebagai ATURAN, bukan sebagai piksel: pemangkasan dan kesejajaran
 * sungguhan hanya terukur di peramban, dan uji ini jalan tanpa peramban. Itu
 * cukup — yang hilang pada cacatnya memang aturannya.
 */
function berkasDaftarkanRombongan(): string
{
    $jalur = (new ReflectionClass(\App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan::class))
        ->getFileName();

    expect($jalur)->toBeString();

    $blade = resource_path('views/livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php');

    expect(file_exists($blade))->toBeTrue('berkas Blade layar Daftarkan Rombongan tidak ditemukan');

    return file_get_contents($blade);
}

test('label di kartu dikunci tingginya supaya kotak isian sebaris tetap sejajar', function () {
    $isi = berkasDaftarkanRombongan();

    /*
     | Tinggi dipesan dua baris — tapi sejak 23 Des 2026 hanya pada BARIS yang
     | memang memuat label berketerangan, bukan pada setiap label.
     |
     | Maksudnya tidak berubah: yang diperbaiki aturan ini adalah kotak yang
     | melorot sebelah ketika label kiri patah dua baris dan label kanan satu
     | baris. Yang berubah, cadangan itu tidak lagi ditagihkan kepada kartu
     | yang tidak punya keterangan sama sekali — di situ ia cuma 22px kosong
     | antara label dan kotaknya, dan pemilik proyek mengeluhkannya di kartu 2
     | sesudah teks bantunya dicabut: "jarak label dengan inputan jangan
     | terlalu jauh".
     */
    expect($isi)->toMatch(
        '/\.dk-kartu \.row:has\(\.dsb-label > \.dsb-label-ket\) \.dsb-label[^{]*\{[^}]*min-height:\s*calc\(2 \* 1\.35em\)/',
        'aturan tinggi label hilang — label berketerangan akan patah dua baris '
        .'sementara pasangannya satu baris, dan kotaknya melorot sebelah lagi');

    // Dan TIDAK dipesan di semua label: mengembalikannya mengembalikan jarak
    // yang dikeluhkan, di setiap kartu yang labelnya polos.
    expect($isi)->not->toMatch('/\.dk-kartu\s+\.dsb-label\s*\{[^}]*min-height/');

    // Tinggi barisnya DITENTUKAN, bukan diwarisi: tanpa ini dua baris label
    // tidak pernah sama tinggi dengan min-height-nya.
    expect($isi)->toMatch('/\.dk-kartu\s+\.dsb-label\s*\{[^}]*line-height:\s*1\.35/',
        'tinggi baris label tidak ditentukan — min-height-nya jadi tebakan');

    // Keterangan turun ke barisnya sendiri dan ikut tinggi baris labelnya.
    expect($isi)->toMatch('/\.dk-kartu \.dsb-label > \.dsb-label-ket[^{]*\{[^}]*flex-basis:\s*100%/',
        'keterangan label tidak dipaksa ke barisnya sendiri');
    expect($isi)->toMatch('/\.dk-kartu \.dsb-label > \.dsb-label-ket[^{]*\{[^}]*line-height:\s*inherit/',
        'keterangan label tidak mewarisi tinggi baris labelnya — dua barisnya '
        .'jadi lebih tinggi daripada min-height dan kotaknya melorot lagi');
});

test('layar daftarkan rombongan punya lajur kanan di layar lebar', function () {
    $isi = berkasDaftarkanRombongan();

    // toContain menerima BANYAK jarum, bukan (jarum, pesan): argumen kedua
    // ikut dicari di dalam berkasnya. Pesannya karena itu ditaruh di toMatch
    // dan toBeTrue, yang memang menerimanya.
    expect($isi)->toContain('<div class="dk-tata">');
    expect($isi)->toContain('<aside class="dk-rel">');

    // Dua lajur hanya di layar lebar; di bawah itu bertumpuk.
    expect($isi)->toMatch('/@media \(min-width: 1360px\)\s*\{\s*\.dk-tata\s*\{[^}]*grid-template-columns:/',
        'kisi dua lajurnya hilang atau titik ubahnya berpindah');

    // Baris pemilih RAB membelah dari lebar YANG TERSEDIA, bukan dari lebar
    // layar. col-xl-6 pernah dipakai di sini dan keliru: di layar 1470px lajur
    // kirinya cuma ~700px, jadi dua kolomnya tinggal ~340px dan kotak
    // peringatan memanjang jadi lima baris di sebelah pemilih satu baris.
    expect($isi)->toMatch('/\.dk-rab-baris\s*\{[^}]*repeat\(auto-fit, minmax\(min\(380px, 100%\), 1fr\)\)/',
        'baris pemilih RAB tidak lagi membelah dari lebar yang tersedia. '
        .'minmax(380px, …) telanjang BUKAN penggantinya: lantainya mutlak, dan '
        .'di kartu 315px (ponsel 390px) kolomnya meluber keluar kartu');

    // Isinya memang angka tagihan, bukan kotak hiasan.
    expect($isi)->toContain('$this->totalTagihan()');
    expect($isi)->toContain('$this->perkiraanUntung()');
    expect($isi)->toContain('$this->modalPerKepala()');
});

test('ikon kotak draf mengalir di dalam kalimatnya, bukan menempel di tepi atas kotak', function () {
    /*
     | Terukur sebelum diperbaiki: garis tengah ikon 8px DI ATAS garis tengah
     | baris pertama kalimatnya, di 768 maupun 1470.
     |
     | Sebabnya cuma di kotak ini. .dk-kotak memakai align-items: flex-start,
     | dan kotak draf satu-satunya .dk-kotak yang memuat tombol sebaris —
     | tombol itu membuat baris pertamanya setinggi 32px sementara ikonnya
     | 16px, jadi ikonnya menempel di tepi atas sementara kalimatnya turun ke
     | tengah. Delapan kotak .dk-kotak lain tidak punya tombol dan tidak
     | terkena.
     |
     | Yang memperbaikinya BUKAN mencocokkan tinggi ikon dengan tinggi tombol:
     | angka itu basi begitu tombolnya berganti ukuran, dan tidak ada yang
     | akan mengingatkan. Ikonnya dipindah ke DALAM kalimat, jadi ia sejajar
     | karena memang satu baris dengan kata-katanya — terukur 0 di 390, 768,
     | dan 1470, termasuk saat kalimatnya membungkus dua baris di 390.
     */
    $isi = berkasDaftarkanRombongan();

    // Ikonnya ada di dalam kalimat yang sama dengan kata pertamanya.
    expect($isi)->toMatch(
        '/<i class="bi bi-clock-history dk-kotak-ikon"><\/i>\s*<strong>Ada isian yang belum sempat disimpan<\/strong>/',
        'ikon kotak draf tidak lagi mengalir bersama kalimatnya'
    );

    // Bentuk lamanya — ikon sebagai anak langsung .dk-kotak di kotak draf —
    // tidak boleh kembali.
    expect($isi)->not->toMatch(
        '/<div class="dk-kotak is-awas mb-0">\s*<i class="bi bi-clock-history">/',
        'ikon kotak draf kembali menempel di tepi atas kotak'
    );
});
