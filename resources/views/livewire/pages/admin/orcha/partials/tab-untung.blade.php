{{--
    Laporan Untung: Keuntungan Paket, Keuntungan Sewa, Keuangan Trip.

    Tiga laporan, satu pertanyaan — jadinya untung berapa. Ketiganya hanya
    DIBACA, tidak ada yang diisi di sana, dan yang membuka salah satunya pada
    akhir bulan membuka ketiganya.

    Keuangan Trip cuma muncul untuk yang izinnya memang ada. Disaring di sini
    DAN di routes/web.php: yang ini supaya tidak ada yang menekan pintu
    terkunci, yang di sana yang benar-benar menjaga. Kalau tabnya tetap
    tergambar untuk semua, separuh pemegang akses Orcha akan menekannya satu
    kali, dan penolakan yang muncul terbaca sebagai aplikasi yang rusak.
--}}
@php
    $tuButir = [
        ['admin.orcha.keuntungan', 'bi-graph-up-arrow', 'Keuntungan Paket', '#16a34a'],
        ['admin.orcha.keuntungan-sewa', 'bi-cash-stack', 'Keuntungan Sewa', '#0284c7'],
    ];

    if (auth()->user()?->hasPermission('view_orcha_keuangan_trip')) {
        $tuButir[] = ['admin.orcha.keuangan-trip', 'bi-clipboard-data', 'Keuangan Trip', '#7c3aed'];
    }
@endphp

@include('livewire.pages.admin.orcha.partials.tab-fitur', [
    'tfJudul' => 'Laporan Untung',
    'tfKet' => 'Selisih jual dan modal, per paket dan per unit',
    'tfTanpaAngka' => true,
    'tfButir' => $tuButir,
])
