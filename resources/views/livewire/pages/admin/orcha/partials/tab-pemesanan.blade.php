{{--
    Tiga wajah satu fitur: Pendaftaran Trip, Sewa Kendaraan, Bukti Pembayaran.

    Dulu tiga menu berderet di bilah samping. Ketiganya menjawab satu
    pertanyaan yang sama — "pesanan masuk, uangnya sudah atau belum" — dan
    yang menyambungkannya cuma satu hal: KODE pesanan. Bukti pembayaran di
    Orcha memang tidak berelasi keras ke pendaftaran maupun penyewaan, ia
    hanya memegang kodenya, lalu menempel ke salah satu dari keduanya.
    Jadi admin yang sedang memeriksa satu kode pasti berpindah-pindah di
    antara ketiganya, dan dulu tiap perpindahan berarti kembali ke bilah
    samping.

    Tab, BUKAN tiga daftar yang dilebur jadi satu tabel: isi ketiganya
    berbeda jauh (peserta & manifes lawan serah-terima & denda lawan bukti
    transfer), dan yang sama cuma kode, nama, dan statusnya. Meleburnya
    berarti membuang saringan khas masing-masing.

    Tiap tab tetap halamannya sendiri — tidak ada komponen yang disarangkan.
    Perpindahannya lewat wire:navigate, jadi rasanya tetap seperti tab.

    Angkanya datang dari OrchaPemesananPerhatian, satu-satunya tempat
    hitungannya ditulis; bilah samping membaca yang sama.

    Rupanya dari partials/tab-fitur, dipakai bersama dua menu bertab lain.
--}}
@include('livewire.pages.admin.orcha.partials.tab-fitur', [
    {{-- Namanya persis sama dengan menunya di bilah samping. Satu pintu yang
         dinamai dua cara membuat orang mencari menu yang tidak ada. --}}
    'tfJudul' => 'Pesanan Masuk',

    {{-- Angkanya BUKAN jumlah seluruh baris, melainkan yang menunggu
         dikerjakan — dan di layar Pendaftaran ia duduk tepat di atas kartu
         "Semua" yang memang jumlah seluruh baris. Tanpa kalimat ini keduanya
         terbaca sebagai dua angka yang saling bertentangan. --}}
    'tfKet' => 'Angkanya yang masih menunggu dikerjakan',

    'tfTab' => \App\Support\OrchaPemesananPerhatian::perTab(),

    'tfButir' => [
        /*
         | "Trip", bukan "Open Trip": daftar ini memuat open trip, private
         | trip, dan study tour sekaligus — dua yang terakhir dimasukkan admin
         | sendiri lewat Daftarkan Rombongan. Nama lamanya membuat admin
         | mencari halaman lain untuk rombongan sekolah, dan halaman itu tidak
         | pernah ada.
         */
        ['admin.orcha.pendaftaran', 'bi-clipboard-check', 'Pendaftaran Trip', '#7c3aed'],
        ['admin.orcha.penyewaan', 'bi-truck', 'Sewa Kendaraan', '#2563eb'],
        ['admin.orcha.pembayaran', 'bi-cash-coin', 'Bukti Pembayaran', '#059669'],
    ],
])
