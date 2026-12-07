@section('title')
Keuangan Trip || lemon
@stop

<div>
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')
    @include('livewire.pages.admin.orcha.keuangan.partials.gaya')

    {{-- Seluruh perhitungan di satu blok teratas; berkas ini tidak memakai
         pembuka sebaris berkurung sama sekali. Lihat alasannya di
         trip-daftar.blade.php. --}}
    @php
        $ada = $trip !== [];
        $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');

        $peserta = $trip['peserta'] ?? [];
        $masuk = $trip['masuk'] ?? [];
        $keluar = $trip['keluar'] ?? [];
        $untung = $trip['untung'] ?? [];
        $sebab = $untung['sebab'] ?? [];
        $rekap = $trip['rekap'] ?? [];

        /*
         | Semuanya lewat ?? [], dan itu bukan kehati-hatian teori: lemon dan
         | Orcha dideploy terpisah, dan urutannya bisa terbalik. Muatan Orcha
         | versi lama tidak punya kunci-kunci ini sama sekali — tanpa payung
         | di sini, layarnya bukan "kurang satu kartu" melainkan galat 500.
         */
        $simulasi = $trip['simulasi'] ?? [];
        $pendaftar = $trip['pendaftar'] ?? [];
        $perKategori = $trip['per_kategori'] ?? [];
        $pemasukanLain = $trip['pemasukan'] ?? [];

        $untungNyata = (int) ($untung['nyata'] ?? 0);
        $geser = (int) ($untung['geser'] ?? 0);
        $adaPendaftaran = (bool) ($peserta['ada_pendaftaran'] ?? false);
        $bep = $peserta['bep'] ?? null;
        $terdaftar = (int) ($peserta['terdaftar'] ?? 0);
        $target = (int) ($peserta['target'] ?? 0);
        $minimum = (int) ($peserta['minimum'] ?? 0);

        $barisSebab = collect([
            ['peserta', 'Peserta yang mendaftar', 'bi-people'],
            ['tagihan', 'Tagihan vendor', 'bi-receipt'],
            ['lain', 'Pemasukan lain', 'bi-arrow-down-left-circle'],
            ['sisa', 'Promo, nego, pembulatan', 'bi-three-dots'],
        ])->map(fn ($b) => [
            'label' => $b[1],
            'ikon' => $b[2],
            'nilai' => (int) ($sebab[$b[0]] ?? 0),
            'teks' => $sebab[$b[0].'_teks'] ?? 'Rp 0',
        ])->sortByDesc(fn ($b) => abs($b['nilai']))->values();
    @endphp

    <div class="dsb">
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <span class="dsb-kicker"><i class="bi bi-compass"></i> Mode Orcha Journey</span>
                <h1 class="dsb-salam">{{ $ada ? ($trip['judul'] ?? 'Trip') : 'Keuangan Trip' }}</h1>
                <p class="dsb-hero-ket">
                    @if ($ada)
                        <span class="d-block">
                            <span class="orcha-kode">{{ $trip['kode'] ?? '-' }}</span>
                            &middot; {{ $trip['jenis_label'] ?? '-' }}
                            &middot; {{ ($trip['tanggal_teks'] ?? '') ?: 'Tanggal belum pasti' }}
                            &middot; {{ $trip['jumlah_hari'] ?? 0 }}H{{ $trip['jumlah_malam'] ?? 0 }}M
                        </span>
                        <span class="d-block">{{ ($trip['daerah'] ?? '') ?: ($trip['provinsi'] ?? '-') }} &middot; {{ $trip['status_label'] ?? '-' }}</span>
                    @else
                        <span class="d-block">Data tripnya belum bisa diambil.</span>
                    @endif
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.keuangan-trip') }}" wire:navigate class="dsb-tombol is-lembut" style="--ikon: #2b7fb8">
                    <i class="bi bi-arrow-left"></i><span>Kembali ke daftar</span>
                </a>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        @if ($ada)
            {{-- ================== SPANDUK KEADAAN ==================

                 Dipasang di paling atas, sebelum angka mana pun. Trip yang
                 jalan di bawah minimum adalah seluruh sebab laporan ini
                 dibuat, dan menyebutnya sebagai lencana kecil di tengah
                 tabel berarti menyebutnya kepada orang yang sudah terlanjur
                 membaca angkanya tanpa tahu konteksnya. --}}
            @if ($peserta['di_bawah_minimum'] ?? false)
                <section class="dsb-bagian">
                    <div class="dsb-rak">
                        <div class="dsb-kartu k-12 kt-spanduk is-bahaya">
                            <div class="dsb-kartu-isi kt-spanduk-isi">
                                <span class="dsb-ikon is-kecil" style="--c: #be123c"><i class="bi bi-exclamation-triangle-fill"></i></span>
                                <div>
                                    <p class="dsb-kartu-judul mb-1">Trip ini jalan di bawah peserta minimum</p>
                                    <p class="dsb-kartu-sub mb-0">
                                        Yang mendaftar {{ $terdaftar }} orang, minimumnya {{ $minimum }}.
                                        Biaya rombongan — carter kendaraan, pemandu, perizinan — tidak ikut
                                        menyusut saat pesertanya berkurang, sementara uang masuknya menyusut
                                        penuh. Itulah yang digambar di bawah ini.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            @elseif ($peserta['di_bawah_bep'] ?? false)
                <section class="dsb-bagian">
                    <div class="dsb-rak">
                        <div class="dsb-kartu k-12 kt-spanduk is-awas">
                            <div class="dsb-kartu-isi kt-spanduk-isi">
                                <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-graph-down-arrow"></i></span>
                                <div>
                                    <p class="dsb-kartu-judul mb-1">Pesertanya di bawah titik impas</p>
                                    <p class="dsb-kartu-sub mb-0">
                                        {{ $terdaftar }} peserta mendaftar, sementara biayanya baru tertutup
                                        pada {{ $bep }} peserta — meski minimum di RAB-nya terpenuhi.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            {{-- ================== TIGA KOLOM UANG ================== --}}
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #047857"><i class="bi bi-cash-stack"></i></span>
                                <div>
                                    <h3 class="dsb-kartu-judul">Uang trip ini</h3>
                                    <span class="dsb-kartu-sub">Rencana di penawaran, disandingkan dengan yang benar-benar terjadi</span>
                                </div>
                            </div>
                            @if ($rekap['terkunci'] ?? false)
                                <span class="dsb-lencana is-abu"><i class="bi bi-lock-fill"></i>Rekap ditutup</span>
                            @endif
                        </div>

                        <div class="dsb-kartu-isi">
                            <div class="kt-uang">
                                <div class="kt-uang-kolom">
                                    <span class="orcha-label-kecil">Uang masuk</span>

                                    <div class="dsb-data kt-uang-data">
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label">Rencana di penawaran</span>
                                            <span class="dsb-data-nilai">{{ $masuk['rencana_teks'] ?? '-' }}</span>
                                        </div>
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label">
                                                @if ($adaPendaftaran)
                                                    Ditagihkan ke peserta
                                                @else
                                                    Ditagihkan ke pelanggan
                                                @endif
                                            </span>
                                            <span class="dsb-data-nilai">{{ $masuk['nyata_teks'] ?? '-' }}</span>
                                        </div>
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label">Sudah lunas</span>
                                            <span class="dsb-data-nilai">{{ $masuk['lunas_teks'] ?? '-' }}</span>
                                        </div>
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label">Pemasukan lain (fee, komisi)</span>
                                            <span class="dsb-data-nilai">{{ $masuk['lain_teks'] ?? '-' }}</span>
                                        </div>
                                    </div>

                                    <div class="kt-uang-bilah is-masuk">
                                        <span class="kt-uang-bilah-label">Total masuk</span>
                                        <span class="kt-uang-bilah-nilai">{{ $masuk['total_teks'] ?? '-' }}</span>
                                    </div>
                                </div>

                                <div class="kt-uang-kolom">
                                    <span class="orcha-label-kecil">Uang keluar</span>

                                    <div class="dsb-data kt-uang-data">
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label">Modal rencana (RAB)</span>
                                            <span class="dsb-data-nilai">{{ $keluar['rab_teks'] ?? '-' }}</span>
                                        </div>
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label">Sudah dibayar ke vendor</span>
                                            <span class="dsb-data-nilai">{{ $keluar['dibayar_teks'] ?? '-' }}</span>
                                        </div>
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label">
                                                @if ((int) ($keluar['kurang_bayar'] ?? 0) < 0)
                                                    Kelebihan bayar
                                                @else
                                                    Masih kurang dibayar
                                                @endif
                                            </span>
                                            <span class="dsb-data-nilai {{ (int) ($keluar['kurang_bayar'] ?? 0) > 0 ? 'kt-uang-awas' : '' }}">
                                                {{ $keluar['kurang_bayar_teks'] ?? '-' }}
                                            </span>
                                        </div>
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label">Biaya rombongan (tidak ikut menyusut)</span>
                                            <span class="dsb-data-nilai">{{ $trip['biaya_tetap_teks'] ?? '-' }}</span>
                                        </div>
                                    </div>

                                    <div class="kt-uang-bilah is-keluar">
                                        <span class="kt-uang-bilah-label">Pengeluaran nyata</span>
                                        <span class="kt-uang-bilah-nilai">{{ $keluar['tagihan_teks'] ?? '-' }}</span>
                                    </div>
                                </div>

                                <div class="kt-uang-kolom">
                                    <span class="orcha-label-kecil">Hasilnya</span>

                                    <div class="kt-uang-hasil {{ $untungNyata < 0 ? 'is-rugi' : '' }}">
                                        <span class="kt-uang-hasil-label">{{ $untungNyata < 0 ? 'Rugi' : 'Untung nyata' }}</span>
                                        <span class="kt-uang-hasil-nilai">{{ $untung['nyata_teks'] ?? '-' }}</span>
                                        @isset($untung['persen'])
                                            <span class="kt-uang-hasil-ket">
                                                {{ str_replace('.', ',', (string) $untung['persen']) }}% dari pengeluaran
                                            </span>
                                        @endisset
                                    </div>

                                    <div class="dsb-data kt-uang-data">
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label">Untung rencana (saat menawar)</span>
                                            <span class="dsb-data-nilai">{{ $untung['rencana_teks'] ?? '-' }}</span>
                                        </div>
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label">Harga jual per orang</span>
                                            <span class="dsb-data-nilai">{{ $trip['harga_per_orang_teks'] ?? '-' }}</span>
                                        </div>
                                    </div>

                                    @if ($geser < 0)
                                        <div class="kt-uang-nota is-turun">
                                            <i class="bi bi-arrow-down-right-circle"></i>
                                            <span>Untungnya <strong>{{ $untung['geser_teks'] ?? '-' }}</strong> lebih kecil daripada rencana.</span>
                                        </div>
                                    @elseif ($geser > 0)
                                        <div class="kt-uang-nota is-naik">
                                            <i class="bi bi-arrow-up-right-circle"></i>
                                            <span>Untungnya <strong>{{ $untung['geser_teks'] ?? '-' }}</strong> lebih besar daripada rencana.</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @if ($geser !== 0)
                                <div class="kt-sebab">
                                    <div class="kt-sebab-kepala">
                                        <span class="orcha-label-kecil">Kenapa bergeser</span>
                                        <span class="dsb-tabel-meta">Keempatnya berjumlah persis sama dengan pergeserannya</span>
                                    </div>

                                    <div class="kt-sebab-deret">
                                        @foreach ($barisSebab as $b)
                                            <div class="kt-sebab-butir {{ $b['nilai'] < 0 ? 'is-turun' : ($b['nilai'] > 0 ? 'is-naik' : 'is-diam') }}">
                                                <span class="kt-sebab-ikon"><i class="bi {{ $b['ikon'] }}"></i></span>
                                                <span class="kt-sebab-teks">
                                                    <span class="kt-sebab-label">{{ $b['label'] }}</span>
                                                    <span class="kt-sebab-nilai">
                                                        @if ($b['nilai'] < 0)
                                                            &minus;{{ $b['teks'] }}
                                                        @elseif ($b['nilai'] > 0)
                                                            +{{ $b['teks'] }}
                                                        @else
                                                            {{ $b['teks'] }}
                                                        @endif
                                                    </span>
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="kt-kaki">
                                @if ($adaPendaftaran)
                                    <span class="kt-kaki-baris">
                                        <i class="bi bi-people"></i>
                                        <span>
                                            Uang masuknya dihitung dari {{ $peserta['jumlah_pendaftaran'] ?? 0 }} pendaftaran
                                            ({{ $terdaftar }} orang) yang berangkat pada tanggal trip ini — bukan dari
                                            target {{ $target }} orang di penawaran.
                                        </span>
                                    </span>
                                @else
                                    <span class="kt-kaki-baris is-awas">
                                        <i class="bi bi-info-circle"></i>
                                        <span>
                                            Trip ini tidak dijual lewat pendaftaran, jadi uang masuknya memakai harga
                                            di penawaran. Angka itu RENCANA: kalau pelanggan membayar berbeda, selisihnya
                                            belum terbaca di sini.
                                        </span>
                                    </span>
                                @endif

                                @if (! ($rekap['lengkap'] ?? false))
                                    <span class="kt-kaki-baris is-awas">
                                        <i class="bi bi-clipboard2-pulse"></i>
                                        <span>
                                            Rekap vendornya baru {{ $rekap['sudah_direkap'] ?? 0 }} dari {{ $rekap['jumlah_baris'] ?? 0 }} baris.
                                            Baris yang belum direkap dihitung sebesar RAB-nya, jadi pengeluaran di atas belum final.
                                        </span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ================== PESERTA & TITIK IMPAS ================== --}}
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-6">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #2b7fb8"><i class="bi bi-people"></i></span>
                                <div>
                                    <h3 class="dsb-kartu-judul">Peserta</h3>
                                    <span class="dsb-kartu-sub">Target, minimum, titik impas, dan yang benar-benar datang</span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            <div class="dsb-data kt-uang-data">
                                <div class="dsb-data-baris">
                                    <span class="dsb-data-label">Target di RAB</span>
                                    <span class="dsb-data-nilai">{{ $target }} orang</span>
                                </div>
                                <div class="dsb-data-baris">
                                    <span class="dsb-data-label">Minimum berangkat</span>
                                    <span class="dsb-data-nilai">{{ $minimum !== 0 ? $minimum.' orang' : 'tidak dipatok' }}</span>
                                </div>
                                <div class="dsb-data-baris">
                                    <span class="dsb-data-label">Titik impas (biaya tertutup)</span>
                                    <span class="dsb-data-nilai">{{ $bep !== null ? $bep.' orang' : 'di luar jangkauan simulasi' }}</span>
                                </div>
                                <div class="dsb-data-baris">
                                    <span class="dsb-data-label">Mendaftar</span>
                                    <span class="dsb-data-nilai {{ $adaPendaftaran && $terdaftar < $target ? 'kt-uang-awas' : '' }}">
                                        {{ $adaPendaftaran ? $terdaftar.' orang' : 'tanpa pendaftaran' }}
                                    </span>
                                </div>
                                @if ($adaPendaftaran)
                                    <div class="dsb-data-baris">
                                        <span class="dsb-data-label">Sudah lunas</span>
                                        <span class="dsb-data-nilai">{{ $peserta['lunas'] ?? 0 }} orang</span>
                                    </div>
                                @endif
                            </div>

                            @if ($simulasi !== [])
                                {{-- Tabel untung-rugi pada tiap jumlah peserta, dipotong di
                                     sekitar titik impas. Angka impas tanpa tabelnya menuntut
                                     orang percaya begitu saja; dengan tabelnya, ia bisa
                                     melihat sendiri di mana garisnya berpindah. --}}
                                <div class="dsb-tabel-bungkus kt-simulasi kt-ramping">
                                    <table class="dsb-tabel">
                                        <thead>
                                            <tr>
                                                <th>Peserta</th>
                                                <th class="text-end">Uang masuk</th>
                                                <th class="text-end">Modal</th>
                                                <th class="text-end">Laba</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($simulasi as $s)
                                                @php
                                                    $iniBep = $bep !== null && (int) $s['peserta'] === (int) $bep;
                                                    $iniNyata = $adaPendaftaran && (int) $s['peserta'] === $terdaftar;
                                                @endphp
                                                <tr wire:key="sim-{{ $s['peserta'] }}" @class(['kt-sim-bep' => $iniBep, 'kt-sim-nyata' => $iniNyata])>
                                                    <td data-judul="Peserta">
                                                        {{ $s['peserta'] }} orang
                                                        @if ($iniNyata)
                                                            <span class="kt-cap is-awas">yang mendaftar</span>
                                                        @endif
                                                        @if ($iniBep)
                                                            <span class="kt-cap">titik impas</span>
                                                        @endif
                                                    </td>
                                                    <td data-judul="Uang masuk" class="text-end dsb-tabel-angka">{{ $s['pemasukan_teks'] }}</td>
                                                    <td data-judul="Modal" class="text-end dsb-tabel-angka">{{ $s['modal_teks'] }}</td>
                                                    <td data-judul="Laba" class="text-end dsb-tabel-angka kt-untung is-{{ $s['laba'] < 0 ? 'rugi' : 'sehat' }}">
                                                        {{ $s['laba_teks'] }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- ================== PENDAFTAR ================== --}}
                    <div class="dsb-kartu k-6">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #6d28d9"><i class="bi bi-person-check"></i></span>
                                <div>
                                    <h3 class="dsb-kartu-judul">Yang mendaftar</h3>
                                    <span class="dsb-kartu-sub">Sumber uang masuk trip ini, satu baris per pendaftaran</span>
                                </div>
                            </div>
                        </div>

                        @if ($pendaftar === [])
                            <div class="dsb-kartu-isi">
                                <div class="dsb-kosong">
                                    <span class="dsb-kosong-ikon"><i class="bi bi-person-x"></i></span>
                                    <p class="dsb-kosong-judul">Tidak ada pendaftaran</p>
                                    <p class="dsb-kosong-ket">
                                        Trip ini ditagih di luar sistem pendaftaran — uang masuknya memakai
                                        harga di penawaran.
                                    </p>
                                </div>
                            </div>
                        @else
                            <div class="dsb-tabel-bungkus kt-ramping">
                                <table class="dsb-tabel">
                                    <thead>
                                        <tr>
                                            <th>Pendaftar</th>
                                            <th class="text-end">Orang</th>
                                            <th class="text-end">Ditagihkan</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($pendaftar as $p)
                                            <tr wire:key="daftar-{{ $p['id'] }}">
                                                <td data-judul="Pendaftar">
                                                    <span class="kt-utama">
                                                        <span class="dsb-tabel-judul">{{ $p['nama'] }}</span>
                                                        <span class="dsb-tabel-meta"><span class="orcha-kode">{{ $p['kode'] }}</span></span>
                                                        @if ($p['potongan_promo'] !== 0 || $p['potongan_rujukan'] !== 0)
                                                            <span class="kt-cap">
                                                                potongan {{ $rp($p['potongan_promo'] + $p['potongan_rujukan']) }}
                                                            </span>
                                                        @endif
                                                    </span>
                                                </td>
                                                <td data-judul="Orang" class="text-end">{{ $p['jumlah_peserta'] }}</td>
                                                <td data-judul="Ditagihkan" class="text-end dsb-tabel-angka">{{ $p['omzet_teks'] }}</td>
                                                <td data-judul="Status">
                                                    <span class="dsb-lencana {{ $p['lunas'] ? 'is-hijau' : 'is-kuning' }}">
                                                        <i class="bi {{ $p['lunas'] ? 'bi-check-circle' : 'bi-hourglass-split' }}"></i>{{ $p['status_label'] }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- ================== BIAYA PER KATEGORI ================== --}}
            @if ($perKategori !== [])
                <section class="dsb-bagian">
                    <div class="dsb-rak">
                        <div class="dsb-kartu k-12">
                            <div class="dsb-kartu-kepala">
                                <div class="dsb-kartu-kepala-kiri">
                                    <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-receipt"></i></span>
                                    <div>
                                        <h3 class="dsb-kartu-judul">Pengeluaran per kategori</h3>
                                        <span class="dsb-kartu-sub">Rencana di RAB lawan tagihan vendor yang sebenarnya</span>
                                    </div>
                                </div>
                            </div>

                            <div class="dsb-tabel-bungkus">
                                <table class="dsb-tabel">
                                    <thead>
                                        <tr>
                                            <th>Kategori</th>
                                            <th class="text-end">RAB</th>
                                            <th class="text-end">Tagihan</th>
                                            <th class="text-end">Dibayar</th>
                                            <th class="text-end">Selisih</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($perKategori as $k)
                                            <tr wire:key="kat-{{ $k['kategori'] }}">
                                                <td data-judul="Kategori">
                                                    <span class="kt-utama">
                                                        <span class="dsb-tabel-judul">{{ $k['label'] }}</span>
                                                        @if ($k['belum_direkap'] !== 0)
                                                            <span class="kt-cap is-awas">{{ $k['belum_direkap'] }} baris belum direkap</span>
                                                        @endif
                                                        @if ($k['di_luar_rab'] !== 0)
                                                            <span class="kt-cap">{{ $k['di_luar_rab'] }} baris di luar RAB</span>
                                                        @endif
                                                    </span>
                                                </td>
                                                <td data-judul="RAB" class="text-end dsb-tabel-angka">{{ $k['rab_teks'] }}</td>
                                                <td data-judul="Tagihan" class="text-end dsb-tabel-angka">{{ $k['tagihan_teks'] }}</td>
                                                <td data-judul="Dibayar" class="text-end dsb-tabel-angka">{{ $k['dibayar_teks'] }}</td>
                                                <td data-judul="Selisih" class="text-end dsb-tabel-angka kt-untung is-{{ $k['selisih'] < 0 ? 'rugi' : ($k['selisih'] > 0 ? 'sehat' : 'netral') }}">
                                                    @if ($k['selisih'] < 0)
                                                        &minus;{{ $k['selisih_teks'] }}
                                                    @elseif ($k['selisih'] > 0)
                                                        +{{ $k['selisih_teks'] }}
                                                    @else
                                                        {{ $k['selisih_teks'] }}
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            {{-- ================== PEMASUKAN LAIN ================== --}}
            @if ($pemasukanLain !== [])
                <section class="dsb-bagian">
                    <div class="dsb-rak">
                        <div class="dsb-kartu k-12">
                            <div class="dsb-kartu-kepala">
                                <div class="dsb-kartu-kepala-kiri">
                                    <span class="dsb-ikon is-kecil" style="--c: #047857"><i class="bi bi-arrow-down-left-circle"></i></span>
                                    <div>
                                        <h3 class="dsb-kartu-judul">Pemasukan lain</h3>
                                        <span class="dsb-kartu-sub">Fee, komisi, cashback — uang masuk yang tidak pernah ada di penawaran</span>
                                    </div>
                                </div>
                            </div>

                            <div class="dsb-tabel-bungkus">
                                <table class="dsb-tabel">
                                    <thead>
                                        <tr>
                                            <th>Keterangan</th>
                                            <th>Dari</th>
                                            <th>Tanggal</th>
                                            <th class="text-end">Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($pemasukanLain as $m)
                                            <tr wire:key="masuk-{{ $m['id'] }}">
                                                <td data-judul="Keterangan">{{ $m['nama'] }}</td>
                                                <td data-judul="Dari">{{ $m['vendor'] ?: 'tidak dicatat' }}</td>
                                                <td data-judul="Tanggal">{{ $m['tanggal_teks'] ?: '-' }}</td>
                                                <td data-judul="Nominal" class="text-end dsb-tabel-angka">{{ $m['nominal_teks'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            @endif
        @endif
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')

    <style wire:ignore>
        .kt-spanduk.is-bahaya { border-color: #fecaca; background: #fef2f2; }
        .kt-spanduk.is-awas { border-color: #fde68a; background: #fffbeb; }
        .kt-spanduk-isi { display: flex; align-items: flex-start; gap: 12px; }

        .kt-simulasi { margin-top: 14px; }

        /* Dua tabel ini duduk di kartu setengah lebar, sementara .dsb-tabel
           bawaan minta 720px. Tanpa pengecualian ini kolom terakhirnya —
           justru kolom labanya — terpotong di tepi kartu dan hanya ketemu
           kalau orangnya menggulung ke samping. Jadi di sini saja: pelit
           ruang, angka tidak boleh patah di tengah. */
        .kt-ramping .dsb-tabel { min-width: 0; }
        .kt-ramping .dsb-tabel thead th { padding: 9px 10px; font-size: .68rem; }
        .kt-ramping .dsb-tabel tbody td { padding: 10px 10px; font-size: .85rem; }
        .kt-ramping .dsb-tabel-angka { white-space: nowrap; }
        .kt-ramping .dsb-lencana { padding: 3px 8px; font-size: .7rem; }
        /* Dua baris yang dicari mata: yang benar-benar mendaftar, dan garis
           tempat trip berhenti merugi. */
        .kt-sim-bep { background: #f8fafc; }
        .kt-sim-nyata { background: #fff7ed; }
        .kt-sim-nyata td { font-weight: 700; }
    </style>
</div>
