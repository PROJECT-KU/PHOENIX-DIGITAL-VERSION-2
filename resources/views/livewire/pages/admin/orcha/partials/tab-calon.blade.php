{{--
    Tiga wajah satu fitur: Pesan Kontak, Daftar Tunggu, Find Your Journey.

    Tak satu pun dari ketiganya pesanan — tidak ada kode, tidak ada uang,
    tidak ada jadwal — dan semuanya berakhir sama: seseorang mengangkat
    telepon. Dulu ketiganya tiga baris menu berderet, dan yang mengerjakannya
    membuka ketiganya berurutan tiap pagi.

    Angkanya datang dari OrchaCalonPerhatian, satu-satunya tempat hitungannya
    ditulis; bilah samping membaca yang sama. Find Your Journey sengaja tanpa
    angka — alasannya di kelas itu.
--}}
@include('livewire.pages.admin.orcha.partials.tab-fitur', [
    'tfJudul' => 'Calon Pelanggan',
    'tfKet' => 'Angkanya yang masih menunggu dihubungi',
    'tfTab' => \App\Support\OrchaCalonPerhatian::perTab(),
    'tfButir' => [
        ['admin.orcha.pesan', 'bi-inbox', 'Pesan Kontak', '#2563eb'],
        ['admin.orcha.daftar-tunggu', 'bi-hourglass-split', 'Daftar Tunggu', '#d97706'],
        ['admin.orcha.find-your-journey', 'bi-compass', 'Find Your Journey', '#7c3aed'],
    ],
])
