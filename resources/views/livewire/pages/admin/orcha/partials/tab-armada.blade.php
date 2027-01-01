{{--
    Armada: Daftar Unit, Vendor Sewa, Bagian Pemeriksaan.

    Ketiganya mengurus unit yang sama dari tiga sisi — harga yang kita JUAL,
    harga yang kita BAYAR untuk unit yang sama, dan apa yang diperiksa saat
    unit diserahkan dan kembali.

    Tab pertamanya bernama "Daftar Unit", BUKAN "Armada". Menu bernama
    Armada yang tab pertamanya juga bernama Armada membuat dua tab lainnya
    terbaca sebagai bagian dari daftar unit, bukan sebagai layar tersendiri —
    dan itu kesalahan yang sama dengan menamai satu pintu dengan nama salah
    satu isinya.

    Vendor (katering, tiket, asuransi) SENGAJA tidak ada di sini: ia memasok
    paket wisata, orangnya berbeda, dan tabelnya berbeda di Orcha.
--}}
@include('livewire.pages.admin.orcha.partials.tab-fitur', [
    'tfJudul' => 'Armada',
    'tfKet' => 'Unitnya, pemiliknya, dan apa yang diperiksa',
    'tfTanpaAngka' => true,
    'tfButir' => [
        ['admin.orcha.armada', 'bi-bus-front', 'Daftar Unit', '#0f766e'],
        ['admin.orcha.vendor-sewa', 'bi-truck', 'Vendor Sewa', '#d97706'],
        ['admin.orcha.bagian', 'bi-list-check', 'Bagian Pemeriksaan', '#0284c7'],
    ],
])
