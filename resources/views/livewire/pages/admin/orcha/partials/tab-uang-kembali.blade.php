{{--
    Dua wajah satu fitur: Pengajuan Pembatalan dan Titipan Saldo.

    Keduanya tentang uang yang ada di kas kami tetapi BUKAN pendapatan kami,
    dan di situlah sebagian besar titipan lahir: dana pembatalan yang dipilih
    disimpan, dan kelebihan bayar saat rombongan pindah paket. Admin yang
    baru menyetujui sebuah pembatalan lalu harus memeriksa titipannya; dua
    menu berjauhan membuat tiap perpindahan kembali ke bilah samping.

    Angkanya datang dari OrchaUangKembaliPerhatian, satu-satunya tempat
    hitungannya ditulis; bilah samping membaca yang sama. Titipan Saldo
    sengaja tanpa angka — alasannya di kelas itu.
--}}
@include('livewire.pages.admin.orcha.partials.tab-fitur', [
    'tfJudul' => 'Pembatalan & Titipan',
    'tfKet' => 'Angkanya yang masih menunggu diputuskan',
    'tfTab' => \App\Support\OrchaUangKembaliPerhatian::perTab(),
    'tfButir' => [
        ['admin.orcha.pembatalan', 'bi-x-circle', 'Pembatalan', '#dc2626'],
        ['admin.orcha.saldo', 'bi-wallet2', 'Titipan Saldo', '#0891b2'],
    ],
])
