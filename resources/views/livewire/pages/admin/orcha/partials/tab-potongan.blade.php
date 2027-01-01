{{--
    Potongan Harga: Promo Rombongan dan Kode Rujukan.

    Catatan lama di bilah samping sudah menyebut alasannya: keduanya
    menurunkan harga, dan "yang membuka salah satunya hampir selalu sedang
    menimbang keduanya". Bedanya promo berlaku dalam satu pendaftaran,
    rujukan berlaku lintas pendaftaran — dan beda itu baru berguna kalau
    keduanya terlihat pada saat memilih.

    TANPA ANGKA: keduanya aturan yang berlaku, bukan antrean pekerjaan.
--}}
@include('livewire.pages.admin.orcha.partials.tab-fitur', [
    'tfJudul' => 'Potongan Harga',
    'tfKet' => 'Dua cara harga turun, dan kapan dipakainya',
    'tfTanpaAngka' => true,
    'tfButir' => [
        ['admin.orcha.promo', 'bi-gift', 'Promo Rombongan', '#d97706'],
        ['admin.orcha.rujukan', 'bi-share', 'Kode Rujukan', '#0284c7'],
    ],
])
