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

test('pita yang membawa tombol: tombolnya berjangkar kanan, dan pitanya selebar pita tetangganya', function () {
    /*
     | Lahir dari cacat yang terpotret pemilik proyek 23 Des 2026, dan dari
     | pengukuran — bukan dari selera.
     |
     | Tombol "Catat DP yang sudah masuk" tersimpan DI DALAM kalimat pitanya,
     | jadi ia jatuh ke baris sendiri di bawah kalimat dan menempel kiri:
     | terukur 418px kuning kosong di sebelah kanannya di 1470, 326px di 768.
     | Pitanya 122px tinggi untuk dua kalimat.
     |
     | Dua hal yang memperbaikinya, dan keduanya harus tetap berdiri:
     |
     | 1. Tombolnya anak LANGSUNG pitanya dengan margin-left: auto. Di dalam
     |    <span> kalimat, tidak ada jangkar kanan yang bisa dipakai.
     | 2. Langit-langit lebar pindah dari KALIMAT ke KOTAK. Selama batas 78ch
     |    dipegang kalimatnya, pita bertombol melebar jadi 78ch + tombol dan
     |    berakhir 120px lebih kanan daripada pita di atasnya — tumpukan pita
     |    yang lebarnya berbeda terbaca sebagai tangga. Dipegang kotaknya,
     |    keduanya berakhir di garis yang sama (terukur bedaLebarPita=0 di
     |    1470/1280/768/575/390) dan kalimat pita bertombol membungkus lebih
     |    awal karena tombolnya memang memakan tempat.
     |
     | Sesudahnya: sisaKananTombol=1 di kelima lebar, dan tinggi pitanya
     | 122 -> 70 di 1470.
     */
    $isi = berkasDaftarkanRombongan();

    /*
     | 1. Pita bertumpuk berakhir di GARIS YANG SAMA.
     |
     | Yang dijaga tetap itu; mekanismenya yang berganti pada 24 Des 2026.
     |
     | Bentuk 23 Des memakai `width: fit-content` dengan langit-langit
     | `calc(78ch + 69px)` di KOTAKNYA: selama batas 78ch dipegang kalimatnya,
     | pita bertombol melebar jadi 78ch + tombol dan berakhir 120px lebih
     | kanan daripada tetangganya — tumpukan yang lebarnya berbeda terbaca
     | sebagai tangga.
     |
     | Sejak pitanya MENGISI lajurnya (lihat uji "pita bertint MENGISI
     | lajurnya"), kesejajaran itu tidak lagi butuh langit-langit: semua pita
     | selebar lajurnya, bertombol atau tidak. Terukur 24 Des 2026 — 673/673
     | di 1470 dan 830/830 di 1280 pada tumpukan yang isinya berbeda.
     |
     | Jadi yang diperiksa di sini KEBALIKANNYA: langit-langit itu tidak boleh
     | kembali ke kotaknya, karena ia yang membuat pita menyempit lagi.
     */
    expect($isi)->not->toMatch(
        '/\.dk-kotak[^{\n]*\{[^}]*calc\(78ch \+ 69px\)/',
        'langit-langit 78ch kembali ke KOTAK pita — pitanya menyempit lagi '
        .'dan putih kosong di kanannya ikut kembali'
    );

    // 2. Tombolnya berjangkar kanan, dan kalimatnya menyerahkan tempat untuknya.
    expect($isi)->toMatch(
        '/\.dk-kotak\.is-beraksi > \.dsb-tombol \{[^}]*margin-left: auto/',
        'tombol pita tidak lagi berjangkar di kanan'
    );
    expect($isi)->toMatch(
        '/\.dk-kotak\.is-beraksi > span \{[^}]*max-width: none/',
        'kalimat pita bertombol masih memegang batas 78ch-nya sendiri — '
        .'ia akan mendorong tombolnya keluar'
    );
    expect($isi)->toMatch(
        '/\.dk-kotak\.is-beraksi \{ align-items: center; \}/',
        'ikon pita bertombol kembali menempel tepi atas'
    );

    // 3. Tombolnya anak LANGSUNG pitanya — bukan tersimpan di dalam kalimat.
    expect($isi)->toMatch(
        '/Begitu DP-nya dicatat, tautan ini langsung jalan\.\s*<\/span>'
        .'(?:\s*\{\{--.*?--\}\})*\s*<a href="\{\{ route\(/s',
        'tombol Catat DP tidak lagi bersebelahan dengan kalimatnya'
    );
    expect($isi)->toContain('<div class="dk-kotak is-awas is-beraksi">');

    // Bentuk lamanya tidak boleh kembali: pembungkus yang menaruhnya di baris
    // sendiri DI DALAM kalimat. Kelasnya ikut dicabut supaya tidak ada yang
    // memakainya ulang tanpa membaca catatan ini.
    expect($isi)->not->toContain('dk-tuntas-aksi');

    // 4. Di ponsel tombolnya turun penuh, dan yang mengaturnya KISI.
    //    flex-wrap memutus di tempat yang salah: ikonnya tinggal sendirian di
    //    baris pertama dengan kalimat mulai di bawahnya (terpotret di 390px).
    expect($isi)->toMatch(
        '/@media \(max-width: 575\.98px\) \{\s*\.dk-kotak\.is-beraksi \{\s*display: grid;/',
        'pita bertombol di ponsel tidak lagi memakai kisi'
    );
    expect($isi)->toMatch(
        '/\.dk-kotak\.is-beraksi > \.dsb-tombol \{\s*grid-column: 1 \/ -1; width: 100%;/',
        'tombol pita di ponsel tidak lagi melebar penuh di barisnya sendiri'
    );
});

test('dua peringatan berdiri bersebelahan, satu peringatan memakai lajur penuh', function () {
    /*
     | Permintaan pemilik proyek 23 Des 2026: "masih ada space kosong mungkin
     | bisa di buat bersebelahan jika ada 2 alert".
     |
     | Putaran sebelumnya membuat tiap pita menyempit mengikuti kalimatnya
     | (width: fit-content). Itu menutup kuning kosong DI DALAM pitanya —
     | dan memindahkan lubangnya keluar: pita 737px di lajur 1020px
     | menyisakan 283px putih di kanannya, dua kali untuk dua pita. Lubang
     | yang pindah tempat tetap lubang.
     |
     | Yang mengisinya pita KEDUA, bukan pelebaran pitanya. auto-fit yang
     | memutuskan, bukan jumlah yang diketik: satu pita -> satu lajur penuh,
     | dua pita -> dua lajur sejajar.
     |
     | Terukur sesudahnya, pada pratinjau hasil-lokal (dua pita):
     |   1470  504 + 504  bersebelahan  bedaTinggi=0  sisaKananRak=0
     |   1280  409 + 409  bersebelahan  bedaTinggi=0  sisaKananRak=0
     |   1024  435 + 435  bersebelahan  bedaTinggi=0  sisaKananRak=0
     |    768  645 bertumpuk (lajurnya belum muat dua)
     */
    $isi = berkasDaftarkanRombongan();

    // 1. Raknya membelah sendiri dari lebar yang tersedia.
    expect($isi)->toMatch(
        '/\.dk-pita-rak \{[^}]*repeat\(auto-fit, minmax\(min\(340px, 100%\), 1fr\)\)/',
        'rak pita tidak lagi membelah dari lebar yang tersedia'
    );
    // minmax(340px, …) telanjang BUKAN penggantinya: lantainya mutlak, dan di
    // kartu 277px (ponsel 390px) lajurnya meluber keluar kartu. Sebab yang
    // sama sudah tercatat di .dk-rab-baris.
    expect($isi)->not->toMatch(
        '/\.dk-pita-rak \{[^}]*minmax\(340px,/',
        'lantai lajur rak pita jadi mutlak — ia akan meluber keluar kartu di ponsel'
    );

    // 2. Pitanya MENGISI lajurnya: fit-content dan langit-langit 78ch dilepas.
    expect($isi)->toMatch(
        '/\.dk-pita-rak > \.dk-kotak \{\s*width: auto; max-width: none;/',
        'pita di dalam rak kembali menyempit mengikuti kalimatnya — '
        .'putih kosong di kanannya yang kembali'
    );

    // 3. Bentuk tombolnya ditentukan lebar LAJUR, bukan lebar jendela.
    //    :not(:only-child) telanjang salah di 1280: raknya 830px, pitanya
    //    bertumpuk selebar penuh, tapi tombolnya tetap dipaksa turun.
    expect($isi)->toContain('container-type: inline-size;');
    expect($isi)->toMatch(
        '/@container \(max-width: 575\.98px\) \{/',
        'kueri wadah untuk lajur sempit hilang'
    );
    expect($isi)->toMatch(
        '/@container \(min-width: 692px\) and \(max-width: 1163\.98px\) \{\s*'
        .'\.dk-kotak\.is-beraksi:not\(:only-child\)/',
        'kueri wadah untuk dua pita bersebelahan hilang — tombolnya akan '
        .'berdesakan di lajur 409px'
    );

    // 4. Kedua pita lembar serah berbagi SATU rak.
    expect($isi)->toMatch(
        '/<div class="dk-pita-rak">\s*@if \(\\\\Illuminate\\\\Support\\\\Str::contains\(\$tautan/',
        'pita "Jangan kirim tautan ini" tidak lagi sekamar dengan pita di bawahnya'
    );

    // 5. Pita RAB: tuntunannya jadi tombol, dan tombol itu mengisi sisi kanan
    //    yang sebelumnya kosong. Bukan tombol mati — pemilih "Ambil dari RAB"
    //    memang berdiri di halaman rincian.
    expect($isi)->toContain('<div class="dk-kotak is-awas is-beraksi">');
    expect($isi)->toContain('<span>Tautkan ke RAB</span>');
    // Kalimatnya berhenti di "Keuangan Trip." — tuntunan "Tautkan dari
    // halaman detailnya" sudah pindah ke tombol. (Frasanya masih ada di
    // komentar Blade yang menerangkan kepindahan itu, jadi yang diperiksa
    // ujung kalimat yang dirender, bukan keberadaan frasanya di berkas.)
    expect($isi)->toMatch(
        '/Tunggakan, dan Keuangan Trip\.\s*<\/span>/',
        'kalimat pita RAB tidak lagi berhenti di "Keuangan Trip." — '
        .'tuntunannya kembali jadi teks dan tombolnya jadi pengulangan'
    );
});

test('pita bertint MENGISI lajurnya — tidak lagi menyempit mengikuti kalimatnya', function () {
    /*
     | Putaran KETIGA atas keluhan yang bunyinya sama persis: "masih ada space
     | kosong". Dua yang sebelumnya memindahkan lubangnya, bukan menutupnya:
     |
     |  23 Des — kotaknya dibuat `width: fit-content` supaya kuning kosong DI
     |           DALAM pita hilang. Berhasil, dan lubangnya pindah ke LUAR.
     |  24 Des — terukur: pita "Paket ini tidak lahir dari RAB" 564px di dalam
     |           lajur 830px menyisakan 267px putih di kanannya. Lima pita lain
     |           yang berdiri sendiri bolong 65-267px dengan sebab yang sama.
     |           Yang di dalam rak: 0px, karena rak memang melepas fit-content.
     |
     | Yang memutuskan arahnya UKURAN, dan angkanya mengejutkan: pita yang
     | sudah dipakai tiap hari di layar hasil — tidak pernah dikeluhkan —
     | justru punya kekosongan DALAM yang lebih besar (518px di 1470) daripada
     | yang dikeluhkan di sini (303px). Jadi bukan kekosongan dalam yang
     | terbaca sebagai lubang: tepi kanan prosa yang bergerigi dibaca sebagai
     | hal biasa, tint yang berhenti sebelum lajurnya dibaca sebagai salah.
     |
     | Sesudahnya: sisaLuar 0-2px di 390/768/1280/1470 (2px itu garis tepi).
     */
    $isi = berkasDaftarkanRombongan();

    expect($isi)->toMatch(
        '/\.dk-kotak \{ width: auto; max-width: 100%; \}/',
        'pita bertint tidak lagi mengisi lajurnya'
    );

    /*
     | Dan fit-content TIDAK boleh kembali ke .dk-kotak. Ditulis sebagai
     | larangan terpisah, bukan disandarkan pada aturan di atas: menambahkan
     | satu baris `.dk-kotak { width: fit-content }` di bawahnya akan menang
     | tanpa menyentuh baris yang diperiksa tadi, dan lubangnya kembali tanpa
     | satu uji merah.
     */
    expect($isi)->not->toMatch(
        '/\.dk-kotak[^{\n]*\{[^}]*width:\s*fit-content/',
        'fit-content kembali ke pita bertint — putih kosong di kanannya ikut kembali'
    );

    /*
     | Langit-langit 78ch TETAP, tapi pada KALIMATNYA. Itu lebar baca;
     | mencabutnya membuat baris 951px di 1470. Dicoba 24 Des 2026 dan
     | dikembalikan — pelebaran kotaknya tidak menuntut pelebaran kalimatnya.
     */
    expect($isi)->toContain('.dk-kotak > span { max-width: 78ch; }');
});

test('bilah sumber angka memakai bentuk pita bersama, bukan bentuknya sendiri', function () {
    /*
     | Dilaporkan pemilik proyek 24 Des 2026 atas tangkapan pita hijau "Terisi
     | dari harga paket tanggal 11 - 12 Januari 2027" berikut tombol "Ubah
     | manual": "tampilan nya masih kurang rapi, menarik dan clean".
     |
     | Yang kurang BUKAN lebarnya — itu sudah diukur lebih dulu dan bersih:
     | sisaLuar 0 di 1470/1280/768/390. Yang kurang keseragamannya. Bilah ini
     | punya gaya sendiri (.dk-sumber) yang mengulang peran .dk-kotak dengan
     | angka yang sedikit berbeda:
     |
     |   .dk-sumber          .dk-kotak
     |   ikon telanjang      ikon berpetak bertint 28x28
     |   padding 11px 13px   padding 12px 14px
     |   radius 12px         radius 13px
     |   .82rem              .85rem
     |   .dk-sumber-tombol   .dsb-tombol
     |
     | Perannya identik: kalimat bertint yang menerangkan keadaan, dengan satu
     | tindakan di kanannya. Catatan di berkas itu sendiri sudah menyebut
     | sebabnya saat ikon .dk-kotak diberi petak: "ikon telanjang di sebelah
     | kalimat bold membuat pita ini terbaca sebagai bentuk lain, padahal
     | perannya sama."
     |
     | Sesudah disatukan, terukur di daftarkan-rab-ada:
     |   1470  kotak 673  tombol 150x44  ikon 28x28  selisih pusat ikon-tombol 0
     |   1280  kotak 830  tombol 150x44  tinggi 70   sisa kanan tombol 1px
     |    768  kotak 645  tombol 150x44  tinggi 89
     |    390  kotak 277  tombol 247 melebar penuh di barisnya sendiri
     | dan tujuh angka BERSIH di lima pratinjau x 390/768/1280.
     */
    $isi = berkasDaftarkanRombongan();

    /*
     | str_contains + toBeTrue, bukan toContain berpesan: toContain pada string
     | menerima BANYAK jarum, jadi pesannya ikut dicari sebagai jarum kedua dan
     | ujinya merah atas kalimat yang memang tidak ada di Blade. Terjadi saat
     | penjaga ini ditulis, 24 Des 2026.
     */
    expect(str_contains($isi, "<div class=\"dk-kotak {{ \$terkunci ? 'is-aman' : 'is-awas' }} is-beraksi mb-0\">"))
        ->toBeTrue('bilah sumber angka tidak memakai bentuk pita bersama');

    /*
     | Dan tombolnya ikut bentuk bersama. Diperiksa terpisah: markah pitanya
     | bisa benar sementara tombolnya tetap memakai gaya lamanya, dan yang
     | paling terbaca di tangkapan justru tombolnya.
     */
    expect(str_contains($isi, 'class="dsb-tombol is-aman"'))
        ->toBeTrue('tombol buka kunci tidak memakai tombol bersama');
    expect(str_contains($isi, 'class="dsb-tombol is-awas"'))
        ->toBeTrue('tombol kembali-otomatis tidak memakai tombol bersama');

    /*
     | .dk-sumber TIDAK boleh kembali — markahnya maupun gayanya. Ditulis
     | sebagai larangan tersendiri: menambahkan kembali satu aturan .dk-sumber
     | di bawah tidak akan menyentuh asersi di atas.
     */
    expect(str_contains($isi, 'class="dk-sumber'))
        ->toBeFalse('bentuk pita tersendiri kembali dipakai');
    expect($isi)->not->toMatch('/^\s*\.dk-sumber[\s{,]/m', 'gaya .dk-sumber kembali ditulis');

    /*
     | mb-0: raknya row g-3. .dk-kotak membawa margin-bottom 14px untuk
     | tumpukan di luar row; tanpa mb-0 ia menumpuk dengan gutter dan pita di
     | bawahnya jatuh 30px, sementara pita tetangganya tetap 16px.
     */
    expect(str_contains($isi, 'is-beraksi mb-0'))
        ->toBeTrue('margin bawahnya menumpuk dengan gutter row');
});

test('sumber angka disebut SEKALI — kepala seksi tidak mengulangi pitanya', function () {
    /*
     | Terpotret 24 Des 2026, di tangkapan yang sama. Kepala seksi 3 berbunyi
     | "Terisi dari RAB-2612-4FXU. Per orang, bukan per rombongan.", dan pita
     | hijau 28px di bawahnya membuka dengan "Terisi dari RAB-2612-4FXU".
     | Kalimat yang sama persis, dua kali, bersebelahan.
     |
     | Yang dicabut yang di KEPALA, bukan yang di pita: pitanya membawa tombol
     | pembuka kuncinya dan peringatan kode unik, jadi ia harus menyebut
     | sumbernya sendiri. Keterangan kepala tidak membawa apa pun selain
     | pengulangan itu.
     |
     | Tiga uji lain menuntut "Terisi dari" terbit di layar ini
     | (OrchaRombonganAngkaSemiOtomatisTest, OrchaRombonganRabTest,
     | OrchaRombonganHargaPublikTest) dan tetap hijau — ia terbit dari pitanya.
     */
    $isi = berkasDaftarkanRombongan();

    expect($isi)->not->toMatch(
        '/<span class="dsb-kartu-sub">Terisi dari/',
        'kepala seksi mengulangi sumber angka yang sudah disebut pitanya'
    );

    /*
     | Dan keterangannya kini SATU bentuk, tidak bercabang mengikuti terkunci
     | atau tidak. Diperiksa dengan menghitung: dua kali berarti cabangnya
     | kembali.
     */
    expect(substr_count($isi, '<span class="dsb-kartu-sub">Per orang, bukan per rombongan.</span>'))
        ->toBe(1, 'keterangan "per orang" bercabang lagi mengikuti sumber angkanya');
});

test('daftar peserta: tombol buang tidak jadi unsur paling menonjol, dan tombol tambah mengisi lajurnya', function () {
    /*
     | Dilaporkan pemilik proyek 24 Des 2026 atas tangkapan blok peserta:
     | "tampilan nya masih kurang rapi, menarik dan clean". Tiga cacat terukur
     | di baliknya, dan yang paling berat TIDAK ada di tangkapan itu.
     |
     | 1. Tombol buang baris berlatar merah muda pekat bergaris merah, berulang
     |    pada TIAP peserta. Empat puluh nama berarti empat puluh blok merah:
     |    unsur paling menonjol di daftar yang isinya nama. Tindakan paling
     |    jarang mendapat bobot terbesar. Yang dicabut latar dan garisnya,
     |    BUKAN merahnya — ikonnya tetap merah sejak awal, karena di tablet dan
     |    HP tidak ada hover yang bisa memunculkan tanda bahaya belakangan.
     |
     | 2. Tinggi tidak seragam: tombol 42px di sebelah isian 40,64px, dan
     |    lebarnya 42px di kolom 40px. Sesudahnya 40x41 dengan isian 41 —
     |    terukur, lewat align-self: stretch, bukan angka yang diketik.
     |
     | 3. Tombol "Tambah baris" 673px dari lajur 673 — selebar lajurnya,
     |    berlatar putih bergaris dan berbayang, terbaca sebagai kotak besar
     |    kosong di bawah daftar. Sesudahnya 131px, dan tetap melebar penuh di
     |    <= 575.98px.
     */
    $isi = berkasDaftarkanRombongan();

    expect($isi)->toMatch(
        '/\.orcha-baris-peserta \.orcha-aksi-hapus \{[^}]*background: transparent/s',
        'tombol buang baris masih berlatar penuh di tiap baris peserta'
    );

    /*
     | Merahnya TETAP, dan diperiksa tersendiri: mencabut latarnya sambil ikut
     | mencabut warna ikonnya akan lolos asersi di atas, dan menghasilkan
     | tombol abu-abu yang baru merah saat disorot — persis cacat yang sudah
     | tercatat di repo ini untuk layar yang dipakai di tablet.
     */
    expect($isi)->toMatch(
        '/\.orcha-baris-peserta \.orcha-aksi-hapus \{[^}]*color: #c2323c/s',
        'ikon buang baris kehilangan merahnya — tanda bahayanya jadi menunggu hover'
    );

    /*
     | Dan latar merahnya kembali pada hover DAN pada fokus papan ketik. Fokus
     | disebut tersendiri: tanpa itu, yang menyusuri daftar dengan Tab tidak
     | pernah tahu tombol mana yang sedang dipegangnya.
     */
    expect($isi)->toContain('.orcha-baris-peserta .orcha-aksi-hapus:focus-visible');

    /*
     | Tingginya ikut isian, tidak diketik. align-self: stretch, bukan
     | "height: 41px" — isiannya 40,64px, dan angka yang diketik di sini
     | meleset lagi begitu padding .dsb-isian berubah.
     */
    expect($isi)->toMatch(
        '/\.orcha-baris-peserta \.orcha-aksi-hapus \{[^}]*align-self: stretch/s',
        'tinggi tombol buang tidak lagi mengikuti tinggi isian di barisnya'
    );
    expect($isi)->not->toMatch(
        '/\.orcha-baris-peserta \.orcha-aksi-hapus \{[^}]*height: *4[0-9]px/s',
        'tinggi tombol buang diketik sebagai angka — ia akan meleset saat isian berubah'
    );

    /*
     | Tombol tambah MENGISI lajurnya, di semua lebar.
     |
     | Penjaga ini DIBALIK 24 Des 2026. Bentuk sebelumnya menuntut yang
     | sebaliknya — "tombol tambah seukuran isinya", melebar penuh hanya di
     | bawah 576px — dan itu memang yang diminta satu putaran sebelumnya,
     | untuk alasan bobot yang masih benar. Yang salah akibatnya: 542px
     | kosong di kanan tombol 131px, tepat di bawah baris tabel yang mengisi
     | lajur 673px penuh.
     |
     | Permintaan pemilik proyek: "di buat panjang saja button nya".
     |
     | Yang menahannya tetap bukan tindakan utama bukan lebarnya melainkan
     | ragamnya — is-lembut berlatar putih, bukan solid berwarna.
     |
     | Wadah flex-nya TETAP, dan sebabnya tidak berubah: .dsb-tombol di layar
     | ini computed-nya display: flex, jadi sebagai anak blok ia sudah
     | melebar penuh tanpa bisa dikendalikan dari satu tempat. Menyatakannya
     | lewat flex pada wadahnya membuat kedua keadaan (mengisi / seukuran
     | isi) ditulis di satu selector, bukan ditebak lewat perang
     | spesifisitas.
     */
    expect($isi)->toContain('.dk-tambah-baris { display: flex; }');
    expect(str_contains($isi, '<div class="dk-tambah-baris mt-2">'))
        ->toBeTrue('tombol "Tambah baris" tidak dibungkus wadah yang menahannya melebar');

    expect($isi)->toMatch(
        '/\.dk-tambah-baris > \.dsb-tombol \{\s*flex: 1 1 auto;/s',
        'tombol "Tambah baris" tidak lagi mengisi lajurnya — ruang di kanannya kosong lagi'
    );

    /*
     | Dan TIDAK di dalam kueri media: begitu ia dikurung lagi, lebar meja
     | kembali meninggalkan lubangnya — keadaan persis yang dikeluhkan.
     */
    expect($isi)->not->toMatch(
        '/@media[^{]*\{[^}]*\.dk-tambah-baris > \.dsb-tombol \{ flex: 1 1 auto; \}/s',
        'aturan melebar dikurung kueri media lagi'
    );

    /*
     | Isinya di tengah: ikon dan label yang menempel kiri pada tombol 673px
     | terbaca seperti tombol yang gagal menyusut.
     */
    expect($isi)->toMatch(
        '/\.dk-tambah-baris > \.dsb-tombol \{[^}]*justify-content: center/s',
        'isi tombol "Tambah baris" tidak lagi di tengah'
    );
});

test('di bawah md, tombol buang baris naik ke baris namanya — tidak terlempar ke kolom nomor', function () {
    /*
     | Terpotret 24 Des 2026 di 390px, dan ketujuh angka melaporkan BERSIH.
     |
     | Di <= 767.98px grid barisnya 2.2rem 1fr 2.5rem, dan hanya jemput serta
     | kelamin yang dipaksa ke kolom 2/4. Tombol buang — anak terakhir — jatuh
     | ke tempat kosong berikutnya menurut penempatan otomatis: baris KEEMPAT,
     | KOLOM PERTAMA, tepat di bawah angka nomornya, dengan dua pertiga lajur
     | kosong di kanannya. Terukur: tombolnya di x=66, sama persis dengan
     | kolom nomor; sesudah diperbaiki x=284, di tepi kanan barisnya.
     |
     | wadahKosong tidak menangkapnya karena ia memeriksa elemen yang tidak
     | berisi, bukan ruang yang menganggur di sebelah elemen yang berisi. Itu
     | sebabnya PNG-nya dibuka, bukan hanya angkanya dibaca.
     */
    $isi = berkasDaftarkanRombongan();

    foreach ([
        '.orcha-baris-peserta .kolom-nomor { grid-column: 1; grid-row: 1; }',
        '.orcha-baris-peserta .kolom-nama { grid-column: 2; grid-row: 1; }',
        '.orcha-baris-peserta .orcha-aksi-hapus { grid-column: 3; grid-row: 1; }',
        '.orcha-baris-peserta .kolom-jemput { grid-column: 2 / 4; grid-row: 2; }',
        '.orcha-baris-peserta .kolom-kelamin { grid-column: 2 / 4; grid-row: 3; }',
    ] as $aturan) {
        expect(str_contains($isi, $aturan))
            ->toBeTrue('letak sel baris peserta di ponsel tidak disebut: '.$aturan);
    }

    /*
     | Dan kelas yang dirujuk aturan itu benar-benar terpasang di markahnya.
     | Tanpa pemeriksaan ini penjaga di atas lolos hampa: aturan CSS untuk
     | kelas yang tidak pernah dipakai tetap terbaca meyakinkan.
     */
    expect(str_contains($isi, 'class="text-muted small kolom-nomor"'))
        ->toBeTrue('kolom nomor tidak memakai kelas yang dirujuk aturan gridnya');
    expect(str_contains($isi, 'class="dsb-isian kolom-nama"'))
        ->toBeTrue('kolom nama tidak memakai kelas yang dirujuk aturan gridnya');
});

test('pratinjau pesan: kotaknya mengisi lajur, kalimatnya yang dibatasi lebar baca', function () {
    /*
     | Dua putaran, satu pelajaran yang SAYA LANGGAR SENDIRI.
     |
     | Putaran pertama (24 Des 2026, pagi): kotaknya 1020px di 1470 dengan
     | baris terpanjang 795px — sekitar 120 huruf per baris, sementara batas
     | baca yang dipakai layar ini sendiri 78ch. Perbaikannya: gelembung 645px
     | di atas rak 1020px, dengan tombol salin mengisi 360px di kanannya.
     |
     | Putaran kedua (hari yang sama): "tampilan nya masih kurang rapi,
     | menarik dan clean. pastikan clean dan tidak ada space kosong."
     |
     | Pelajaran yang sudah tertulis di docs/RENCANA sejak putaran pita
     | bertint berbunyi: "bukan kekosongan dalam yang terbaca sebagai lubang —
     | tepi kanan prosa yang bergerigi dibaca sebagai hal biasa, tint yang
     | berhenti sebelum lajurnya dibaca sebagai salah." Gelembung di dalam rak
     | PERSIS permukaan yang berhenti sebelum lajurnya. Angkanya sudah
     | mengatakannya sebelum pemilik proyek: sisaLuar gelembung 360px.
     |
     | Bentuk sekarang, terukur: kotak 1020/830/277 dengan sisaLuar 0 di
     | 1470/1280/390, baris terpanjang 661px (78ch, turun dari 795), tombol
     | salin 139x44 berjangkar kanan di kepala seksi dengan sisa kanan 0, dan
     | melebar penuh 277px di 390.
     */
    $isi = berkasDaftarkanRombongan();

    /*
     | Kotaknya TIDAK boleh punya langit-langit sendiri. Yang dibatasi
     | kalimatnya, lewat anak <span> — pola yang sama persis dengan
     | .dk-kotak > span di layar ini, yang sudah melewati koreksi dan bertahan.
     */
    expect($isi)->toMatch(
        '/\.orcha-pesan-siap > span \{[^}]*max-width: 78ch/s',
        'lebar baca pesan tidak lagi dipegang kalimatnya'
    );
    expect($isi)->not->toMatch(
        '/\.orcha-pesan-siap \{[^}]*max-width/s',
        'kotak pesan diberi langit-langit sendiri — ia akan berhenti sebelum lajurnya lagi'
    );

    /*
     | Dan pre-wrap ikut pindah ke kalimatnya: dibiarkan di kotaknya, baris
     | barunya tetap terbaca tapi batas 78ch pada anaknya tidak pernah
     | mengikat teks yang pembungkusnya sudah mengatur spasi.
     */
    expect($isi)->toMatch(
        '/\.orcha-pesan-siap > span \{[^}]*white-space: pre-wrap/s',
        'baris baru pesan tidak lagi dipertahankan'
    );

    /*
     | Rak percakapan dan gelembungnya DIBUANG, dan tidak boleh kembali:
     | menambahkannya lagi mengembalikan permukaan yang berhenti sebelum
     | lajurnya, dengan tampilan yang meyakinkan di layar lebar.
     */
    expect(str_contains($isi, 'orcha-pesan-rak'))
        ->toBeFalse('rak percakapan kembali — gelembungnya akan berhenti sebelum lajurnya lagi');

    /*
     | Tombol salin berdiri SEJAJAR JUDUL seksinya. Di sebelah kotaknya ia
     | menuntut kotak itu menyempit, dan kotak yang menyempit meninggalkan
     | latar kosong — lingkaran yang baru saja ditempuh.
     */
    expect($isi)->toContain('.dk-seksi-kepala > .dsb-tombol { flex: 0 0 auto; margin-left: auto; }');
    /*
     | KISI, bukan flex-wrap — dan diperiksa sebagai larangan juga, karena
     | flex-wrap "bekerja" sampai dilihat: judul berikut keterangannya punya
     | lebar dasar max-content, tidak muat di sebelah ikon, dan turun —
     | ikonnya tinggal SENDIRIAN di baris pertama dengan lajur kosong di
     | kanannya. Terpotret 24 Des 2026 di 390px, pada putaran yang keluhannya
     | justru "pastikan clean dan tidak ada space kosong". Pelajaran yang
     | sudah tertulis di layar ini untuk .dk-kotak.is-beraksi.
     */
    expect($isi)->toMatch(
        '/\.dk-seksi-kepala \{\s*display: grid; grid-template-columns: auto minmax\(0, 1fr\);/s',
        'kepala seksi tidak memakai kisi di ponsel — ikonnya akan tinggal sendirian di baris pertama'
    );
    expect($isi)->not->toMatch(
        '/\.dk-seksi-kepala \{ flex-wrap: wrap; \}/',
        'flex-wrap kembali ke kepala seksi — ikon sendirian di baris pertama ikut kembali'
    );
    expect($isi)->toContain('.dk-seksi-kepala > .dsb-tombol {
                grid-column: 1 / -1; width: 100%; margin-left: 0; justify-content: center;
            }');

    /*
     | Lebar tombolnya tidak berubah saat labelnya berubah; pengukur tak
     | terlihat, bukan min-width yang ditebak. Pelajaran yang sudah dibayar
     | 22 Des 2026 di tombol salin nomor rekening.
     */
    expect($isi)->toContain('.orcha-pesan-salin-ukur { visibility: hidden; }');
    expect(str_contains($isi, '<span class="orcha-pesan-salin-ukur" aria-hidden="true">Salin pesan</span>'))
        ->toBeTrue('tombol salin kehilangan pengukur lebarnya — labelnya akan menggeser tata letak');

    /*
     | x-data duduk di SEKSINYA: tombolnya di kepala seksi dan teks yang
     | disalinnya di isi seksi, jadi keduanya harus satu lingkup Alpine.
     | Teksnya diambil lewat x-ref, BUKAN disisipkan sebagai argumen — $pesan
     | memuat baris baru dan tanda kutip, dan menaruhnya di
     | x-on:click="salin('…')" memutus atributnya di kutip pertama.
     */
    /*
     | data-wa-pratayang menyusul belakangan: partial salin-wa menukar isinya
     | dengan versi beremoji, dan tombol salin membaca innerText — jadi ia
     | ikut menyalin yang sudah dirakit. Isi awalnya versi POLOS; pratayang
     | yang memperlihatkan "[[E:1F44B]]" lebih buruk daripada tanpa emoji.
     */
    expect(str_contains($isi, '<span x-ref="pesan" data-wa-pratayang="{{ $pesan }}">{{ $pesanPolos }}</span>'))
        ->toBeTrue('teks pesan tidak lagi ditandai untuk disalin lewat x-ref');
    expect($isi)->toContain('const teks = this.$refs.pesan.innerText;');
    expect($isi)->not->toMatch(
        '/x-on:click="salin\(\x27\{\{ \$pesan/',
        'isi pesan disisipkan sebagai argumen Alpine — atributnya putus di kutip pertama'
    );

    /*
     | Jalan cadangan tanpa konteks aman tetap ada, DAN diperiksa di dalam
     | blok x-data pesan: berkas ini punya dua tombol salin, dan bentuk
     | pertama penjaga ini LOLOS HAMPA karena yang satunya masih memuat
     | kalimat yang dicari. Ketahuan lewat uji mutasi — mutasinya selamat.
     |
     | Ujung jendelanya markah kotaknya, bukan jumlah huruf yang ditebak:
     | percobaan berikutnya memakai 1200 huruf dan jatuh 291 huruf terlalu
     | pendek, karena komentar di dalam blok memakan ruangnya.
     */
    $awal = strpos($isi, 'const teks = this.$refs.pesan.innerText;');
    expect($awal)->toBeInt('blok salin pesan tidak ditemukan');
    $akhir = strpos($isi, '<span x-ref="pesan"', $awal);
    expect($akhir)->toBeInt('ujung blok salin pesan tidak ditemukan');
    expect(str_contains(substr($isi, $awal, $akhir - $awal), "document.execCommand('copy')"))
        ->toBeTrue('tombol salin pesan kehilangan jalan cadangannya di luar konteks aman');

    expect($isi)->toContain('Sudah tersusun — salin, atau buka apa adanya lewat tombol WhatsApp di bawah.');
});

test('kotak kembaran: satu kuning dengan pita lain, dan tombolnya berkisi', function () {
    /*
     | Terpotret 24 Des 2026, keluhannya "pastikan clean dan tidak ada space
     | kosong": tiga tombol di dalam d-flex flex-wrap jadi dua di baris satu
     | dan satu di baris dua, dengan lubang selebar separuh kotak di kanan
     | baris kedua.
     |
     | Lubangnya bukan kebetulan — ia persis yang diminta flex-wrap: tiap
     | tombol selebar isinya, dan baris terakhir berhenti di mana pun isinya
     | habis. Pelajaran yang sama sudah tertulis DUA KALI di layar ini
     | (.dk-kotak.is-beraksi, lalu .dk-seksi-kepala); ini yang ketiga.
     */
    $isi = berkasDaftarkanRombongan();

    expect(str_contains($isi, 'class="d-flex flex-wrap gap-2 mt-3"'))->toBeFalse(
        'tombol kembaran kembali memakai flex-wrap — baris terakhirnya berlubang',
    );

    expect($isi)->toMatch(
        '/\.dk-kembar-aksi \{[^}]*display: grid/s',
        'deret tombol kembaran harus kisi, bukan flex',
    );

    /*
     | Tombol pertama membentang dua kolom karena teksnya yang terpanjang
     | (37 huruf). Ditaruh di satu kolom, ia yang menentukan lebar kolom dan
     | tombol tiga-kata di sebelahnya ikut jadi selebar itu.
     */
    expect($isi)->toContain('.dk-kembar-aksi > :first-child { grid-column: 1 / -1; }');

    /*
     | .dsb-tombol memakai white-space: nowrap, dan di kolom 247px teks 37
     | huruf meluber keluar kotaknya TANPA tertangkap tujuh angka — menonjol
     | keluar induk bukan gulir mendatar dan bukan tumpang tindih.
     */
    expect($isi)->toMatch(
        '/\.dk-kembar-aksi > \.dsb-tombol \{[^}]*white-space: normal/s',
        'tombol kembaran tidak boleh nowrap — teks 37 huruf meluber di ponsel',
    );

    /*
     | Kuningnya SATU deklarasi bersama pita peringatan lain. Sebelumnya
     | kotak ini punya garis #f59e0b dan tinta #78350f sendiri, sementara
     | enam pita di layar yang sama memakai #fde68a dan #92400e — dua kuning
     | untuk satu peran membuat "kuning = perlu keputusan" berhenti terbaca
     | sebagai aturan.
     */
    expect($isi)->toContain(".dk-kotak.is-awas,\n        .dk-kembar { background: #fffbeb; border-color: #fde68a; color: #92400e; }");

    /*
     | Warna dicari SESUDAH komentar dibuang, dan itu bukan kelonggaran.
     | Bentuk pertama penjaga ini merah atas komentar yang baru saja
     | ditulisnya sendiri — komentar yang MENYEBUT #f59e0b justru untuk
     | menjelaskan kenapa warna itu dibuang. Penjaga yang menuduh
     | penjelasannya sendiri akan dimatikan orang, dan bersamanya hilang
     | penjagaan atas warnanya.
     |
     | Ini kejadian KETIGA dengan bentuk yang sama di repo ini: komentar
     | mengutip teks UI (dua kali, memerahkan uji render), lalu komentar
     | mengutip nilai yang dijaga. Aturannya satu: penjaga yang membaca
     | berkas sumber membuang komentar lebih dulu.
     */
    $tanpaKomentar = preg_replace('#/\*.*?\*/#s', '', $isi);

    expect(str_contains($tanpaKomentar, '#f59e0b'))->toBeFalse('kuning kedua hidup lagi di layar ini');
    expect(str_contains($tanpaKomentar, '#78350f'))->toBeFalse('tinta cokelat kedua hidup lagi di layar ini');

    /*
     | border-width/style, BUKAN shorthand. "border: 1px solid" mereset
     | border-color ke currentColor, dan blok .dk-kembar ditulis SESUDAH
     | deklarasi warna bersama — jadi garisnya kembali #92400e pekat.
     | Terpotret pada putaran yang justru menyatukan warnanya, dan terbukti
     | hanya lewat getComputedStyle: mata membaca garis cokelat tipis
     | sebagai "memang begitu".
     */
    expect($isi)->toMatch(
        '/\.dk-kembar \{[^}]*border-width: 1px;\s*border-style: solid;/s',
        'shorthand border kembali, dan ia mereset warnanya ke currentColor',
    );
});

test('keterangan di bawah isian: ikon dan kalimatnya dua lajur, jaraknya satu sumber', function () {
    /*
     | Pemilik proyek 24 Des 2026, memotret kartu harga: "berikan span pada
     | teks di bawah inputan atau teks pita nya yang rapi, menarik dan
     | pastikan clean".
     |
     | Yang dipotretnya nyata dan bukan selera. Kalimat keterangan dulu
     | berdiri sebagai text node telanjang di dalam kotaknya, jadi ikon di
     | depannya ikut mengalir sebagai kata pertama: baris KEDUA kalimat
     | menyelinap ke bawah ikon, dan kalimatnya terbaca sebagai dua potongan
     | yang tidak berhubungan. Pembungkus teksnya yang memperbaikinya, bukan
     | jaraknya — tanpa span, lajur ikon dan lajur kalimat tidak pernah jadi
     | dua hal yang terpisah.
     |
     | Dan jaraknya dulu BERCABANG: empat tempat memakai kelas jarak
     | kerangka, tujuh belas tempat tidak punya jarak sama sekali. Keterangan
     | yang menempel kotaknya di sebagian besar kartu sementara di empat
     | tempat tidak — ketidakseragaman itu yang terbaca "kurang rapi", bukan
     | kalimatnya.
     */
    $isi = berkasDaftarkanRombongan();

    // Komentar Blade dibuang dulu, panjangnya dipertahankan supaya nomor
    // barisnya tetap bisa dipakai kalau penjaga ini memerahkan sesuatu.
    $markah = preg_replace_callback(
        '/\{\{--.*?--\}\}/s',
        fn ($m) => preg_replace('/[^\n]/', ' ', $m[0]),
        $isi,
    );

    // …dan blok <style>, supaya nama kelas di CSS tidak terhitung sebagai markah.
    $awalGaya = strpos($markah, '<style>');
    $akhirGaya = strpos($markah, '</style>', (int) $awalGaya);
    $markah = substr($markah, 0, (int) $awalGaya).substr($markah, (int) $akhirGaya);

    preg_match_all('/<div class="dsb-label-ket[^"]*"[^>]*>/', $markah, $ketemu);

    expect($ketemu[0])->not->toBeEmpty('tidak satu pun keterangan isian ditemukan — penjaga ini lolos hampa');
    expect(count($ketemu[0]))->toBeGreaterThanOrEqual(20);

    foreach ($ketemu[0] as $tag) {
        expect(str_contains($tag, ' dk-ket'))->toBeTrue(
            'keterangan tanpa kelas bentuk bersama, jadi ikon dan kalimatnya mengalir jadi satu: '.$tag,
        );

        // Jarak dari satu sumber. mt-1 di sini berarti dua jarak yang berbeda
        // untuk hal yang sama — persis cacat yang baru saja dirapikan.
        expect(str_contains($tag, 'mt-1'))->toBeFalse(
            'jarak keterangan diketik lagi per tempat: '.$tag,
        );
    }

    /*
     | Pembungkus teksnya harus BENAR-BENAR ada. Kelas bentuk bersama tanpa
     | span cuma menjadikan kotaknya flex dengan satu anak teks anonim — dan
     | anak anonim tidak bisa dibatasi lebar bacanya, jadi cacat aslinya
     | kembali tanpa satu pun nama kelas berubah.
     */
    $tanpaSpan = [];
    $berjalan = 0;

    foreach ($ketemu[0] as $tag) {
        /*
         | Offsetnya BERJALAN, tidak dicari ulang dari awal berkas.
         |
         | Bentuk pertama penjaga ini memakai strpos($markah, $tag) — dan
         | karena lima belas keterangan memakai tag yang sama persis, kelima
         | belasnya memeriksa blok yang PERTAMA. Mutasi yang mencabut span
         | dari kartu harga lolos hijau: penjaganya menghitung lima belas
         | kali atas satu blok yang memang masih punya span. Lolos hampa
         | yang hanya ketahuan karena mutasinya dijalankan.
         */
        $dari = strpos($markah, $tag, $berjalan);

        expect($dari)->not->toBeFalse('tag keterangan tidak ditemukan lagi — pelacak offset meleset');

        $berjalan = (int) $dari + strlen($tag);

        $potong = substr($markah, $berjalan, 4000);
        $tutup = strpos($potong, '</div>');

        if (! str_contains(substr($potong, 0, (int) $tutup), '<span>')) {
            $tanpaSpan[] = 1 + substr_count($markah, "\n", 0, (int) $dari);
        }
    }

    expect($tanpaSpan)->toBe([], 'keterangan tanpa pembungkus teks di baris: '.implode(', ', $tanpaSpan));

    /*
     | Bentuk bersamanya: dua lajur, ikon tidak ikut mengecil, kalimatnya
     | boleh menyusut (min-width:0) tapi tidak boleh melebar tanpa batas.
     | 78ch adalah langit-langit baca yang sudah dipakai .dk-kotak di layar
     | yang sama — bukan angka baru.
     */
    expect($isi)->toMatch('/\.dk-ket \{[^}]*display: flex;/s', 'keterangan berhenti berlajur dua');
    expect($isi)->toMatch('/\.dk-ket \{[^}]*align-items: flex-start;/s', 'ikon ikut tertengahkan ke kalimat berbaris banyak');
    expect($isi)->toMatch('/\.dk-ket \{[^}]*margin-top: 6px;/s', 'jarak atas keterangan hilang, jadi ia menempel kotaknya');
    expect($isi)->toMatch('/\.dk-ket > span \{[^}]*min-width: 0;/s', 'kalimatnya tidak bisa menyusut — anak flex melebarkan halaman');
    expect($isi)->toMatch('/\.dk-ket > span \{[^}]*max-width: 78ch;/s', 'lebar baca kalimatnya tidak lagi dibatasi');
    expect($isi)->toMatch('/\.dk-ket > i\.bi \{[^}]*flex: 0 0 auto;/s', 'ikonnya ikut menyusut dan gambarnya gepeng');

    /*
     | Hijau "sudah benar" ditetapkan SEKALI. Dua tempat dulu mengetiknya
     | sendiri — satu lewat gaya baris (#065f46), satu lewat kelas kerangka
     | (text-success-emphasis) — jadi maksud yang sama tampil dengan dua
     | hijau berbeda, dan tidak ada yang mengingatkan saat tempat ketiga
     | memilih hijau ketiga.
     */
    expect(str_contains($markah, 'color:#065f46'))->toBeFalse('warna keterangan diketik lagi lewat gaya baris');
    expect(str_contains($markah, 'text-success-emphasis'))->toBeFalse('hijau kerangka dipakai lagi untuk keterangan');
    expect($isi)->toMatch(
        '/\.dsb-label-ket\.dk-ket\.is-bagus \{[^}]*color: #065f46;/s',
        'varian hijau bersama hilang, dan tiap tempat akan memilih hijaunya sendiri lagi',
    );
});

test('tautan di dalam keterangan: garisnya tipis, keterjangkauannya tidak menunggu hover', function () {
    /*
     | Terpotret pemilik proyek 24 Des 2026: "Ada peserta yang tidak ditagih?"
     | jadi hal paling mencolok di kartu Peserta — lebih mencolok daripada
     | angka sisa kursi yang justru isinya.
     |
     | Sebabnya garis bawah bawaan peramban: setebal hurufnya dan menempel di
     | dasarnya. Pada teks keterangan 0,76rem itu membaca sebagai blok pekat,
     | bukan sebagai garis.
     |
     | Yang TIDAK boleh jadi jalan keluarnya: menghapus garisnya dan
     | memunculkannya saat hover. Layar ini dipakai di tablet, dan di sana
     | hover TIDAK ADA — jadi satu-satunya tanda bahwa kalimat itu bisa
     | ditekan tidak pernah muncul, persis alasan tombol merusak di repo ini
     | dilarang menunggu hover.
     */
    $isi = berkasDaftarkanRombongan();

    // Garis bawahnya ada di aturan DASAR, bukan cuma di :hover.
    expect($isi)->toMatch(
        '/\.dk-tautan \{[^}]*text-decoration: underline;/s',
        'garis bawah tautan pindah ke hover — di tablet ia tidak pernah muncul',
    );

    expect($isi)->toMatch('/\.dk-tautan \{[^}]*text-decoration-thickness: 1px;/s', 'garis bawahnya kembali setebal bawaan');
    expect($isi)->toMatch('/\.dk-tautan \{[^}]*text-underline-offset: \.22em;/s', 'garis bawahnya kembali menempel di dasar huruf');
    expect($isi)->toMatch('/\.dk-tautan:focus-visible \{/s', 'tautan papan tik kehilangan cincin fokusnya');

    /*
     | Keterangan yang ISINYA tautan memakai penanda sendiri, dan ikonnya
     | berdiri sebagai saudara span — bukan di dalamnya. Ikon di dalam span
     | mengalir jadi kata pertama kalimat, dan itu cacat yang baru saja
     | dirapikan di seluruh layar ini.
     */
    preg_match_all('/<div class="dsb-label-ket dk-ket is-aksi">\s*<i class="bi bi-[a-z-]+"><\/i>/', $isi, $aksi);

    expect(count($aksi[0]))->toBeGreaterThanOrEqual(2);

    foreach (['bukaPendamping', 'tutupPendamping'] as $aksiNama) {
        $titik = strpos($isi, 'wire:click="'.$aksiNama.'"');

        expect($titik)->not->toBeFalse("tautan {$aksiNama} tidak ditemukan lagi");

        // Jendela diukur dari MARKAH: 400 karakter ke belakang memuat
        // pembuka keterangannya beserta ikonnya, dan tidak lebih.
        $sebelum = substr($isi, max(0, (int) $titik - 400), min(400, (int) $titik));

        expect(str_contains($sebelum, 'dk-ket is-aksi'))->toBeTrue(
            "keterangan yang memuat {$aksiNama} kehilangan penanda aksinya",
        );
    }

    expect($isi)->toMatch(
        '/\.dk-ket\.is-aksi > i\.bi \{ color: var\(--dsb-utama\); \}/s',
        'ikon keterangan beraksi kembali abu-abu di sebelah kalimat indigo',
    );
});

test('keterangan di bawah isian berbentuk pil, dan tintanya lolos ambang kontras', function () {
    /*
     | Pemilik proyek 24 Des 2026, sesudah bentuk dua lajurnya terpasang:
     | "kenapa belum ada warna nya span nya". Yang dimintanya sejak awal bukan
     | elemen pembungkus — itu tafsiran saya yang meleset dua putaran —
     | melainkan BENTUK BERWARNA.
     |
     | Dan permintaannya menyelesaikan cacat yang nyata. Teks abu-abu yang
     | menggantung tepat di bawah kotak isian tidak punya batas: di kartu
     | harga, keterangan "Dari harga paket tanggal …" berdiri sejajar dengan
     | label "Biaya tetap rombongan" di bawahnya, dengan ukuran huruf yang
     | hampir sama — jadi mata tidak punya tanda mana keterangan kotak di
     | atasnya dan mana label kotak berikutnya.
     */
    $isi = berkasDaftarkanRombongan();

    expect($isi)->toMatch('/\.dsb-label-ket\.dk-ket \{[^}]*background: #f1f5f9;/s', 'pil keterangan kehilangan tintnya');
    expect($isi)->toMatch('/\.dsb-label-ket\.dk-ket \{[^}]*border-radius: 9px;/s', 'pil keterangan kehilangan lengkungnya');
    expect($isi)->toMatch('/\.dsb-label-ket\.dk-ket \{[^}]*padding: 5px 10px;/s', 'tintnya menempel di hurufnya — itu blok warna, bukan pil');

    /*
     | width: fit-content, BUKAN inline-flex.
     |
     | Keduanya membuat pil mengecil mengikuti isinya, tetapi inline-flex
     | menjadikannya elemen sebaris — dan dua keterangan berturut-turut (sisa
     | kursi, lalu tautan "Ada peserta yang tidak ditagih?" di bawahnya) akan
     | berjajar di SATU baris, yang membaca sebagai satu kalimat panjang.
     */
    expect($isi)->toMatch('/\.dsb-label-ket\.dk-ket \{[^}]*width: fit-content;/s', 'pil melebar sepenuh lajurnya lagi');
    expect($isi)->toMatch('/\.dsb-label-ket\.dk-ket \{[^}]*max-width: 100%;/s', 'pil boleh melebihi lajurnya — gulir mendatar');
    expect($isi)->not->toMatch('/\.dsb-label-ket\.dk-ket \{[^}]*display: inline-flex;/s', 'dua keterangan berturut-turut akan berjajar sebaris');

    expect($isi)->toMatch('/\.dsb-label-ket\.dk-ket\.is-bagus \{[^}]*background: #ecfdf5;/s', 'varian hijau kehilangan tintnya');
    /*
     | TINT-nya yang dituntut, bukan sekadar token warnanya.
     |
     | Bentuk pertama asersi ini mencari var(--dsb-utama) di mana pun di
     | dalam blok, dan mutasi yang mencabut background-nya LOLOS HIJAU:
     | color: var(--dsb-utama) masih ada di baris berikutnya. Penjaga yang
     | menguji syarat yang salah, bukan mutasi yang salah sasaran.
     */
    expect($isi)->toMatch(
        '/\.dsb-label-ket\.dk-ket\.is-aksi \{[^}]*background: color-mix\(in srgb, var\(--dsb-utama\)/s',
        'varian aksi kehilangan tintnya',
    );

    /*
     | KONTRASNYA DIHITUNG, bukan dikira.
     |
     | Percobaan pertama memakai --dsb-redup (#6b7280) di atas #f1f5f9: 4,05:1,
     | di bawah ambang 4,5:1 — dan ini teks TERKECIL di layar. Tint membuat
     | latarnya lebih gelap daripada putih, jadi warna tinta yang dulu cukup
     | di atas kartu putih belum tentu cukup di atas pilnya. Itu jenis
     | kemunduran yang tidak terlihat mata dan tidak tersentuh tujuh angka.
     */
    $luminansi = function (string $hex): float {
        $sal = fn (float $c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

        [$r, $g, $b] = array_map(
            fn (string $dua) => $sal(hexdec($dua) / 255),
            str_split(ltrim($hex, '#'), 2),
        );

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    };

    $rasio = function (string $depan, string $belakang) use ($luminansi): float {
        $a = $luminansi($depan);
        $b = $luminansi($belakang);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    };

    // Penjaganya sendiri harus benar: pasangan yang SUDAH diketahui gagal
    // wajib gagal di sini juga, kalau tidak rumusnya yang salah dan setiap
    // warna akan lolos.
    expect($rasio('#6b7280', '#f1f5f9'))->toBeLessThan(4.5);

    foreach ([['#475569', '#f1f5f9'], ['#065f46', '#ecfdf5']] as [$tinta, $latar]) {
        expect($rasio($tinta, $latar))->toBeGreaterThanOrEqual(
            4.5,
            "tinta {$tinta} di atas {$latar} tidak lolos ambang 4,5:1",
        );
    }

    /*
     | …dan warna yang dihitung di atas benar-benar yang dipakai BLOK PILNYA.
     |
     | Bentuk pertama asersi ini mencari 'color: var(--dsb-redup);' di seluruh
     | berkas dan merah seketika: warna itu memang dipakai aturan lain yang
     | tidak ada hubungannya dengan pil. Jarum yang tidak menyasar bloknya
     | menuduh kode yang benar, dan penjaga yang begitu akan dimatikan orang.
     */
    expect($isi)->toMatch('/\.dsb-label-ket\.dk-ket \{[^}]*color: #475569;/s', 'tinta pil bukan lagi yang dihitung di atas');
    expect($isi)->not->toMatch(
        '/\.dsb-label-ket\.dk-ket \{[^}]*color: var\(--dsb-redup\);/s',
        'pil keterangan kembali memakai tinta redup yang tidak lolos kontras',
    );
});
