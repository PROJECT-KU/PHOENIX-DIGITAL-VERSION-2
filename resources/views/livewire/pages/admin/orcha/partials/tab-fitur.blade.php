{{--
    Bilah tab satu menu bertab — bentuk bersama, dipakai tiga menu Orcha.

    Awalnya hanya ada satu (Pesanan Masuk). Begitu menu kedua dan ketiga
    berbentuk sama, menyalinnya berarti tiga lembar gaya yang harus disunting
    bersamaan tiap kali rupanya digeser — dan yang ketiga pasti tertinggal.

    Parameter:
      $tfJudul  judul kelompoknya; WAJIB sama persis dengan nama menunya di
                bilah samping — satu pintu yang dinamai dua cara membuat orang
                mencari menu yang tidak ada.
      $tfKet    satu kalimat di bawah judul, menerangkan angkanya.
      $tfButir  [rute, ikon, label, warna] per tab.
      $tfTab    hasil PerhatianBertab::perTab() — berkunci nama rute.

    RUPANYA menumpang bahasa rupa kartu tab Pesanan Toko (partials/
    kartu-tab-gaya). Sempat berupa pil sendiri — dan dua rupa berbeda untuk
    satu pekerjaan yang sama (memilih apa yang dilihat) membuat admin
    membacanya sebagai dua jenis kendali, padahal keduanya tab.
--}}
{{-- Gayanya hidup di partial bersama. Harus di-include dari SINI, bukan
     disandarkan pada layarnya: sebagian layar belum memakai bahasa rupa
     dsb-*, jadi kalau bergantung pada layar, tab di sana tergambar tanpa
     gaya sementara halamannya tetap 200. --}}
@include('livewire.pages.admin.partials.kartu-tab-gaya')

@php
    /*
     | Halaman mana yang sedang dibuka — DARI LIVEWIRE, bukan dari request().
     |
     | request()->routeIs() benar pada pemuatan halaman dan hanya itu. Begitu
     | ada aksi Livewire apa pun — menekan sebuah tombol, mengetik di kotak
     | cari, berpindah halaman daftar — bilah ini digambar ulang DI DALAM
     | permintaan Livewire, dan request() di sana adalah POST ke
     | /livewire/update. routeIs() lalu palsu untuk SEMUA tab sekaligus, jadi
     | tidak ada satu pun yang menyala: admin melihat bilah tab yang kehilangan
     | penanda "Anda di sini" tanpa pernah berpindah ke mana-mana.
     |
     | Dilaporkan pemilik proyek pada tombol "Catat titipan", tetapi sebabnya
     | sama sekali bukan tombol itu — terbukti mengetik satu huruf di kotak
     | cari pun mematikannya, di SEMUA layar yang memakai bilah ini.
     |
     | Livewire::originalPath() menyimpan jalur halaman aslinya di dalam
     | snapshot komponen, jadi ia benar di kedua keadaan. Ini cacat yang sama
     | dengan yang sudah tercatat di partials/paginasi (href dari
     | request()->fullUrlWithQuery()) dan yang membuat NotifPoller sengaja
     | dipisah dari bilah samping — ketiganya satu sebab.
     */
    $ftJalurKini = '/'.trim(\Livewire\Livewire::originalPath(), '/');

    /*
     | Dicocokkan lewat JALUR, bukan nama rute.
     |
     | Nama rute tidak bisa diturunkan dari jalur tanpa menjalankan pencocok
     | rute Laravel di dalam Blade. Jalur sudah cukup: dibandingkan persis,
     | atau sebagai awalan diikuti "/" supaya halaman anak ikut menyalakan
     | tab induknya (/admin/orcha/pembatalan/6 menyalakan Pembatalan).
     |
     | Diperiksa terhadap SELURUH rute bernama di bawah kedelapan tab:
     | satu-satunya yang berbeda dari routeIs($rute.'.*') adalah tiga rute
     | unduhan (pendaftaran-manifes, -manifes-excel, -rekap) yang jalurnya
     | memakai tanda hubung, bukan garis miring. Ketiganya mengirim BERKAS
     | dan tidak pernah menggambar halaman, jadi bilah ini tidak pernah
     | tergambar di sana. Dijaga TabFiturAktifTest.
     */
    /*
     | Yang menyala tab dengan jalur TERPANJANG yang cocok, bukan setiap tab
     | yang cocok.
     |
     | Sebelumnya tiap tab menjawab sendiri "apakah saya aktif", dan itu benar
     | selama tidak ada jalur tab yang jadi awalan jalur tab lain. Begitu
     | menu RAB & Itinerary lahir, syarat itu patah: /admin/orcha/rab adalah
     | awalan dari /admin/orcha/rab/tunggakan, jadi membuka Tunggakan
     | menyalakan DUA kartu sekaligus. Penanda "Anda di sini" yang menunjuk
     | dua tempat tidak menunjuk satu pun.
     |
     | Awalan tetap dipakai — halaman anak memang harus menyalakan tab
     | induknya (/admin/orcha/pembatalan/6 menyalakan Pembatalan) — yang
     | berubah cuma: kalau ada beberapa yang cocok, yang paling khusus
     | menang.
     */
    $ftAktif = null;
    $ftPanjang = -1;

    foreach ($tfButir as $ftSatu) {
        $ftJalur = '/'.trim((string) parse_url(route($ftSatu[0]), PHP_URL_PATH), '/');

        $ftCocok = $ftJalurKini === $ftJalur || str_starts_with($ftJalurKini, $ftJalur.'/');

        if ($ftCocok && strlen($ftJalur) > $ftPanjang) {
            $ftAktif = $ftSatu[0];
            $ftPanjang = strlen($ftJalur);
        }
    }

    /*
     | Deret tanpa angka sama sekali, untuk menu DATA MASTER.
     |
     | Tiga menu pertama yang memakai bilah ini antrean pekerjaan: angkanya
     | menjawab "berapa yang menunggu saya". Lima menu berikutnya data master
     | — harga, promo, unit — dan di sana tidak ada yang menunggu dikerjakan
     | sama sekali. Tanpa saklar ini tiap kartunya menggambar "—", dan satu
     | deret berisi lima tanda hubung terbaca sebagai lima kartu yang gagal
     | memuat angkanya, bukan sebagai "di sini memang tidak ada angka".
     */
    $ftTanpaAngka = $tfTanpaAngka ?? false;
    $ftTab = $tfTab ?? [];
@endphp

<div class="ft-tab">
    <nav class="pt-grup" aria-label="{{ $tfJudul }}">
        <div class="pt-grup-kepala">
            <span class="pt-grup-judul">{{ $tfJudul }}</span>
            <span class="pt-grup-ket">{{ $tfKet }}</span>
        </div>

        <div class="pt-kartu-deret" style="--n: {{ count($tfButir) }}">
            @foreach ($tfButir as [$tfRute, $tfIkon, $tfLabel, $tfWarna])
                @php
                    $tfAktif = $tfRute === $ftAktif;
                    $tfAngka = $ftTab[$tfRute]['jumlah'] ?? 0;
                    $tfTempel = $ftTab[$tfRute]['judul'] ?? '';

                    /*
                     | NULL bukan nol.
                     |
                     | Sebagian daftar memang tidak punya hitungan "menunggu
                     | dikerjakan" — titipan saldo menunggu DIPAKAI, peserta
                     | kuis tidak punya penanda sudah-dihubungi di mana pun.
                     | Angka 0 yang menetap di kartunya terbaca sebagai
                     | "tidak ada isinya", dan untuk titipan itu kesimpulan
                     | yang salah tentang uang pelanggan yang masih kami
                     | pegang. Jadi tanpa hitungan digambar "—", penanda yang
                     | sama dengan sel tabel yang memang tidak berisi.
                     */
                    $tfTanpaHitungan = ! $ftTanpaAngka && ! isset($ftTab[$tfRute]['jumlah']);
                @endphp

                {{-- ft-tab-butir dipertahankan di samping pt-kartu-tab:
                     sebagian layar ini punya deret kartu lain dengan kelas
                     yang sama persis, jadi tanpa penanda sendiri tidak ada
                     cara membedakan tab fitur dari saringan status — baik
                     oleh gaya maupun oleh uji. --}}
                <a href="{{ route($tfRute) }}" wire:navigate
                    class="pt-kartu-tab ft-tab-butir{{ $tfAktif ? ' is-aktif' : '' }}{{ $ftTanpaAngka ? ' ft-tab-polos' : ($tfAngka ? '' : ' is-nol') }}{{ $tfTanpaHitungan ? ' is-tanpa-angka' : '' }}"
                    style="--c: {{ $tfWarna }}"
                    @if ($tfAktif) aria-current="page" @endif
                    @if ($tfTanpaHitungan)
                        title="Daftar ini tidak punya angka yang menunggu dikerjakan"
                    @elseif (! $ftTanpaAngka && $tfTempel !== '')
                        title="{{ $tfTempel }}"
                    @endif>
                    <span class="pt-kartu-ikon"><i class="bi {{ $tfIkon }}"></i></span>
                    <span class="pt-kartu-teks">
                        @unless ($ftTanpaAngka)
                        <span class="pt-kartu-angka">
                            @if ($tfTanpaHitungan)
                                —
                            @else
                                {{ 999 < $tfAngka ? '999+' : number_format($tfAngka, 0, ',', '.') }}
                            @endif
                        </span>
                        @endunless
                        <span class="pt-kartu-label ft-tab-teks">{{ $tfLabel }}</span>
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
    .ft-tab { margin-bottom: 18px; }

    /* Tautan, bukan tombol seperti di Pesanan Toko: garis bawah bawaan
       peramban memotong label kartunya. */
    .ft-tab .pt-kartu-tab { text-decoration: none; }

    /* Label kartu di Pesanan Toko satu kata ("Semua", "Diproses"), jadi
       bahasa rupanya mengunci white-space: nowrap. Label di sini dua kata
       dan lebih panjang dari kartunya sendiri di ponsel (kartu 104px lawan
       "Pendaftaran Trip" ±110px) — nowrap membuatnya memanjang keluar kartu,
       tertimpa kartu sebelahnya, tanpa ada yang terlihat salah. */
    .ft-tab .pt-kartu-label { white-space: normal; }

    /* Tanda hubung pengganti angka: lebih gelap daripada angka nol.

       is-nol memucatkan angkanya sampai #cbd5e1 — 1,6:1 di atas kartunya.
       Untuk bilangan itu memang maunya: nol yang redup justru membantu yang
       bukan nol menonjol. Tapi "—" bukan bilangan, ia PERNYATAAN bahwa di
       sini tidak ada hitungan sama sekali, dan terpotret nyaris tak terlihat
       di 390 maupun 1280 — terbaca seperti kartu yang gagal memuat angkanya.
       #94a3b8 ≈ 3,1:1: tetap jelas sekunder, tetapi terbaca sebagai sesuatu
       yang memang ditulis di situ. */
    .ft-tab .is-tanpa-angka .pt-kartu-angka { color: #94a3b8; }

    /* Deret POLOS: data master, tidak ada yang menunggu dikerjakan.

       Angkanya tidak dipucatkan melainkan TIDAK ADA, jadi kartunya kehilangan
       baris pertamanya dan tingginya tinggal separuh. Tanpa penyetelan ini
       ikon dan labelnya terdampar di tepi atas kartu, dengan lubang setinggi
       satu baris angka di bawahnya — lubang yang lahir justru dari
       menghilangkan angka yang tidak berarti apa-apa. */
    .ft-tab .ft-tab-polos { justify-content: center; }
    .ft-tab .ft-tab-polos .pt-kartu-teks { justify-content: center; }

    /* Dua sampai tiga kartu, bukan tujuh: di ponsel semuanya muat berjajar
       tanpa perlu digulir, jadi lebar tetap 104px milik bahasa rupa itu
       justru menyisakan ruang kosong di kanan.

       Jumlah kolomnya dari --n, BUKAN angka tetap. Dulu tertulis repeat(3,…)
       sewaktu hanya ada satu bilah bertiga tab; bilah berdua tab yang
       memakainya kemudian akan menyisakan satu kolom kosong di kanan —
       lubang tata letak yang tidak menimbulkan galat apa pun. */
    @media (max-width: 767.98px) {
        .ft-tab .pt-kartu-deret { display: grid; grid-template-columns: repeat(var(--n), minmax(0, 1fr)); margin: 0; padding: 0; }
        .ft-tab .pt-kartu-tab { flex: 1 1 auto; }
        /* Kabut "masih ada lagi, geser" ikut terbawa dari bahasa rupanya.
           Di sini deretnya tidak digulir, jadi kabutnya cuma memucatkan
           kartu paling kanan. */
        .ft-tab .pt-grup::after { display: none; }
    }
</style>
