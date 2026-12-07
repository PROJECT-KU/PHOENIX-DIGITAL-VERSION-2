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

    RUPANYA menumpang bahasa rupa kartu tab Pesanan Toko (partials/
    kartu-tab-gaya), sama persis dengan deret "Keadaan Pendaftaran" yang
    duduk di bawahnya. Sempat berupa pil sendiri — dan dua rupa berbeda
    untuk satu pekerjaan yang sama (memilih apa yang dilihat) membuat admin
    membacanya sebagai dua jenis kendali, padahal keduanya tab.
--}}
{{-- Gayanya hidup di partial bersama. Harus di-include dari SINI, bukan
     disandarkan pada layarnya: Bukti Pembayaran belum memakai bahasa rupa
     dsb-*, jadi kalau bergantung pada layar, tab di sana tergambar tanpa
     gaya sementara halamannya tetap 200. --}}
@include('livewire.pages.admin.partials.kartu-tab-gaya')

@php
    $pmTab = \App\Support\OrchaPemesananPerhatian::perTab();

    // [rute, ikon, label, warna]
    $pmButir = [
        /*
         | "Trip", bukan "Open Trip": daftar ini memuat open trip, private
         | trip, dan study tour sekaligus — dua yang terakhir dimasukkan admin
         | sendiri lewat Daftarkan Rombongan. Nama lamanya membuat admin
         | mencari halaman lain untuk rombongan sekolah, dan halaman itu tidak
         | pernah ada. (Alasan ini pindah ke sini saat ketiga menunya dilebur;
         | labelnya kini tinggal di bilah tab.)
         */
        ['admin.orcha.pendaftaran', 'bi-clipboard-check', 'Pendaftaran Trip', '#7c3aed'],
        ['admin.orcha.penyewaan', 'bi-truck', 'Sewa Kendaraan', '#2563eb'],
        ['admin.orcha.pembayaran', 'bi-cash-coin', 'Bukti Pembayaran', '#059669'],
    ];
@endphp

<div class="pm-tab">
    <nav class="pt-grup" aria-label="Pesanan masuk">
        <div class="pt-grup-kepala">
            {{-- Namanya persis sama dengan menunya di bilah samping. Satu pintu
                 yang dinamai dua cara membuat orang mencari menu yang tidak ada. --}}
            <span class="pt-grup-judul">Pesanan Masuk</span>
            {{-- Angkanya BUKAN jumlah seluruh baris, melainkan yang menunggu
                 dikerjakan — dan di layar Pendaftaran ia duduk tepat di atas
                 kartu "Semua" yang memang jumlah seluruh baris. Tanpa kalimat
                 ini keduanya terbaca sebagai dua angka yang saling bertentangan. --}}
            <span class="pt-grup-ket">Angkanya yang masih menunggu dikerjakan</span>
        </div>

        <div class="pt-kartu-deret" style="--n: {{ count($pmButir) }}">
            @foreach ($pmButir as [$pmRute, $pmIkon, $pmLabel, $pmWarna])
                @php
                    $pmAktif = request()->routeIs($pmRute) || request()->routeIs($pmRute.'.*');
                    $pmAngka = $pmTab[$pmRute]['jumlah'] ?? 0;
                    $pmJudul = $pmTab[$pmRute]['judul'] ?? '';
                @endphp

                {{-- pm-tab-butir dipertahankan di samping pt-kartu-tab: layar
                     ini punya deret kartu lain dengan kelas yang sama persis,
                     jadi tanpa penanda sendiri tidak ada cara membedakan tab
                     fitur dari saringan status — baik oleh gaya maupun oleh uji. --}}
                <a href="{{ route($pmRute) }}" wire:navigate
                    class="pt-kartu-tab pm-tab-butir{{ $pmAktif ? ' is-aktif' : '' }}{{ $pmAngka ? '' : ' is-nol' }}"
                    style="--c: {{ $pmWarna }}"
                    @if ($pmAktif) aria-current="page" @endif
                    @if ($pmJudul !== '') title="{{ $pmJudul }}" @endif>
                    <span class="pt-kartu-ikon"><i class="bi {{ $pmIkon }}"></i></span>
                    <span class="pt-kartu-teks">
                        <span class="pt-kartu-angka">{{ 999 < $pmAngka ? '999+' : number_format($pmAngka, 0, ',', '.') }}</span>
                        <span class="pt-kartu-label pm-tab-teks">{{ $pmLabel }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </nav>
</div>

{{-- wire:ignore: lembar gaya yang berdiri di dalam akar komponen ikut dimorf
     Livewire tiap layar digambar ulang — markah baru bertemu gaya lama, dan
     gejalanya tidak pernah menyebut gaya sebagai sebabnya. --}}
<style wire:ignore>
    .pm-tab { margin-bottom: 18px; }

    /* Tautan, bukan tombol seperti di Pesanan Toko: garis bawah bawaan
       peramban memotong label kartunya. */
    .pm-tab .pt-kartu-tab { text-decoration: none; }

    /* Label kartu di Pesanan Toko satu kata ("Semua", "Diproses"), jadi
       bahasa rupanya mengunci white-space: nowrap. Label di sini dua kata
       dan lebih panjang dari kartunya sendiri di ponsel (kartu 104px lawan
       "Pendaftaran Trip" ±110px) — nowrap membuatnya memanjang keluar kartu,
       tertimpa kartu sebelahnya, tanpa ada yang terlihat salah. */
    .pm-tab .pt-kartu-label { white-space: normal; }

    /* Tiga kartu, bukan tujuh: di ponsel ketiganya muat berjajar tanpa
       perlu digulir, jadi lebar tetap 104px milik bahasa rupa itu justru
       menyisakan ruang kosong di kanan. */
    @media (max-width: 767.98px) {
        .pm-tab .pt-kartu-deret { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); margin: 0; padding: 0; }
        .pm-tab .pt-kartu-tab { flex: 1 1 auto; }
        /* Kabut "masih ada lagi, geser" ikut terbawa dari bahasa rupanya.
           Di sini deretnya tidak digulir, jadi kabutnya cuma memucatkan
           kartu paling kanan. */
        .pm-tab .pt-grup::after { display: none; }
    }
</style>
