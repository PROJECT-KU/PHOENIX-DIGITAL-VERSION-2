{{--
    Tiga wajah satu fitur: Master Harga, Hari Libur, Musim Harga.

    Ketiganya menjawab satu pertanyaan — satu baris harga hari itu berapa —
    dan dua di antaranya TIDAK BERGUNA tanpa yang pertama: hari libur hanya
    memilih antara dua tarif yang sudah diisi di Master Harga.

    Yang sungguh membuatnya satu pintu bukan kemiripan itu, melainkan catatan
    lama di bilah samping: Hari Libur dan Musim Harga "paling mudah
    TERTUKAR". Nataru yang diisi sebagai tanggal merah akan dibayar tarif
    hari Sabtu, dan tidak ada apa pun yang berbunyi. Selama pintunya tiga,
    bedanya hanya terbaca kalau orangnya kebetulan menggulir bilah samping;
    sebagai bilah tab, ketiganya berdampingan tepat pada saat memilih.

    TANPA ANGKA: ini data master, tidak ada yang "menunggu dikerjakan".
--}}
@include('livewire.pages.admin.orcha.partials.tab-fitur', [
    'tfJudul' => 'Harga & Kalender',
    'tfKet' => 'Tarif dasarnya, tanggal merahnya, dan musimnya',
    'tfTanpaAngka' => true,
    'tfButir' => [
        ['admin.orcha.master-harga', 'bi-tags', 'Master Harga', '#0f766e'],
        ['admin.orcha.hari-libur', 'bi-calendar3', 'Hari Libur', '#dc2626'],
        ['admin.orcha.musim-harga', 'bi-graph-up-arrow', 'Musim Harga', '#d97706'],
    ],
])
