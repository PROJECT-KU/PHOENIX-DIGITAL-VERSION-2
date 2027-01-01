@section('title')
Keuangan Trip || lemon
@stop

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon, sama dengan RAB & Itinerary.
         Kelas kt-* hanya untuk yang memang khas layar ini. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.pages.admin.orcha.keuangan.partials.gaya')

    {{-- SELURUH perhitungan di satu blok teratas.

         Berkas ini tidak memakai satu pun pembuka sebaris berkurung, dan itu
         disengaja: pembuka sebaris akan dipasangkan dengan penutup blok
         perhitungan mana pun di bawahnya, dan seluruh markah di antaranya
         tertelan jadi kode PHP — halaman berhenti terkompilasi di situ dan
         galatnya menyebut variabel yang tidak bersalah. Dijaga
         BladePhpSebarisTest. --}}
    @php
        $r = $ringkas;
        $adaRingkas = (int) ($r['jumlah_trip'] ?? 0) !== 0;

        $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');

        $warnaIkon = [
            'is-abu' => '#64748b', 'is-biru' => '#2b7fb8', 'is-hijau' => '#047857',
            'is-ungu' => '#6d28d9', 'is-merah' => '#be123c', 'is-kuning' => '#b45309',
        ];

        $rupaStatus = [
            'disetujui' => ['is-hijau', 'bi-check-circle'],
            'selesai' => ['is-ungu', 'bi-flag-fill'],
        ];

        // Ubin ringkasan sekaligus saringan.
        $kartu = [
            'jumlah' => ['Trip sudah jalan', 'bi-collection', 'var(--dsb-utama)', (int) ($r['jumlah_trip'] ?? 0), false],
            'rugi' => ['Trip merugi', 'bi-graph-down-arrow', 'var(--dsb-bahaya)', (int) ($r['trip_rugi'] ?? 0), true],
            'di_bawah_minimum' => ['Jalan di bawah minimum', 'bi-people', 'var(--dsb-awas)', (int) ($r['trip_di_bawah_minimum'] ?? 0), true],
            'rekap_belum' => ['Rekap belum utuh', 'bi-clipboard2-pulse', 'var(--dsb-telaah)', (int) ($r['jumlah_trip'] ?? 0) - (int) ($r['trip_rekap_lengkap'] ?? 0), true],
            'kurang_bayar' => ['Masih kurang dibayar', 'bi-cash-coin', 'var(--dsb-bahaya)', (int) ($r['kurang_bayar'] ?? 0), true],
        ];
    @endphp

    <div class="dsb">
        @include('livewire.pages.admin.orcha.partials.tab-untung')

        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <span class="dsb-kicker"><i class="bi bi-compass"></i> Mode Orcha Journey</span>
                <h1 class="dsb-salam">Keuangan Trip</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block"><i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    <span class="d-block">
                        Rencana di RAB disandingkan dengan kenyataannya: siapa yang benar-benar
                        mendaftar, berapa yang vendor tagih, dan berapa untungnya setelah trip jalan.
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.rab.tunggakan') }}" wire:navigate class="dsb-tombol is-lembut" style="--ikon: #b45309">
                    <i class="bi bi-hourglass-split"></i><span>Tunggakan Rekap</span>
                </a>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== RINGKASAN SELURUH TRIP ================== --}}
        @if ($adaRingkas)
            @include('livewire.pages.admin.orcha.keuangan.partials.ringkasan', ['r' => $r, 'rp' => $rp])
        @endif

        {{-- ================== UBIN SARINGAN ================== --}}
        @if ($adaRingkas)
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="k-12">
                        <nav class="pt-grup" aria-label="Keadaan yang perlu ditindaklanjuti">
                            <div class="pt-grup-kepala">
                                <span class="pt-grup-judul">Yang perlu dilihat</span>
                                <span class="pt-grup-ket">Tekan untuk menyaring daftarnya; tekan lagi untuk melepas</span>
                            </div>
                            <div class="pt-kartu-deret kt-ubin-deret" style="--n: 5">
                                @foreach ($kartu as $kunci => $isi)
                                    @php
                                        [$label, $ikon, $warna, $nilai, $bisaDiklik] = $isi;
                                        $nyala = $bisaDiklik && $this->ubinNyala($kunci);
                                        // Kurang bayar dihitung dalam RUPIAH, bukan jumlah trip —
                                        // "12 juta menggantung" menuntut tindakan, "3 trip" tidak
                                        // memberi tahu seberapa besar.
                                        $teks = $kunci === 'kurang_bayar' ? $rp($nilai) : number_format($nilai, 0, ',', '.');
                                    @endphp
                                    <button type="button" style="--c: {{ $warna }}"
                                        class="pt-kartu-tab {{ $nyala ? 'is-aktif' : '' }} {{ $nilai ? '' : 'is-nol' }} {{ $bisaDiklik ? '' : 'kt-ubin-diam' }}"
                                        aria-pressed="{{ $nyala ? 'true' : 'false' }}"
                                        @if ($bisaDiklik)
                                            wire:click="pasangUbin('{{ $kunci }}')"
                                            title="{{ $nyala ? 'Lepas saringannya' : 'Lihat yang '.mb_strtolower($label) }}"
                                        @else
                                            disabled title="Trip berstatus disetujui dan selesai"
                                        @endif>
                                        <span class="pt-kartu-ikon"><i class="bi {{ $ikon }}"></i></span>
                                        <span class="pt-kartu-teks">
                                            <span class="pt-kartu-angka kt-ubin-angka">{{ $teks }}</span>
                                            <span class="pt-kartu-label">{{ $label }}</span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </nav>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== SARINGAN ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="kt-saring">
                            <div class="dsb-medan kt-medan-cari">
                                <span class="dsb-label">Cari</span>
                                @include('livewire.pages.admin.orcha.partials.cari', [
                                    'petunjuk' => 'Kode, judul trip, pelanggan, atau daerah…',
                                    'rupa' => 'dsb',
                                ])
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="kt-jenis">Jenis trip</label>
                                <select id="kt-jenis" class="dsb-isian" wire:model.live="jenis">
                                    <option value="" @selected($jenis === '')>Semua jenis</option>
                                    <option value="open" @selected($jenis === 'open')>Open trip</option>
                                    <option value="private" @selected($jenis === 'private')>Private trip</option>
                                </select>
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="kt-dari">Berangkat dari</label>
                                <input id="kt-dari" type="date" class="dsb-isian" wire:model.live="dari">
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="kt-sampai">Sampai</label>
                                <input id="kt-sampai" type="date" class="dsb-isian" wire:model.live="sampai">
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="kt-urut">Urutkan</label>
                                <select id="kt-urut" class="dsb-isian" wire:model.live="urut">
                                    <option value="" @selected($urut === '')>Terbaru berangkat</option>
                                    <option value="rugi" @selected($urut === 'rugi')>Paling merugi dulu</option>
                                    <option value="untung" @selected($urut === 'untung')>Paling untung dulu</option>
                                    <option value="kode" @selected($urut === 'kode')>Kode RAB</option>
                                </select>
                            </div>
                        </div>

                        @if ($this->adaSaringan())
                            <div class="kt-saring-kaki">
                                <span class="dsb-tabel-meta">
                                    Menampilkan {{ number_format(count($daftar), 0, ',', '.') }} dari
                                    {{ number_format((int) ($r['jumlah_trip'] ?? 0), 0, ',', '.') }} trip.
                                    Ringkasan di atas tetap seluruh trip.
                                </span>
                                <button type="button" class="dsb-tombol is-lembut" wire:click="bersihkanSaringan">
                                    <i class="bi bi-x-circle"></i><span>Lepas semua saringan</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== DAFTAR PER TRIP ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12" wire:loading.class="dsb-sedang-muat" wire:target="cari,jenis,keadaan,dari,sampai,urut">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #047857"><i class="bi bi-clipboard-data"></i></span>
                            <div>
                                <h3 class="dsb-kartu-judul">Per trip</h3>
                                <span class="dsb-kartu-sub">Satu baris = satu trip &middot; tekan barisnya untuk melihat sebab selisihnya</span>
                            </div>
                        </div>
                        <span class="dsb-chip"><i class="bi bi-list-check"></i>{{ number_format(count($daftar), 0, ',', '.') }} trip</span>
                    </div>

                    @if ($daftar === [])
                        <div class="dsb-kartu-isi">
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-clipboard-data"></i></span>
                                <p class="dsb-kosong-judul">{{ $this->adaSaringan() ? 'Tidak ada yang cocok' : 'Belum ada trip yang jalan' }}</p>
                                <p class="dsb-kosong-ket">
                                    {{ $this->adaSaringan()
                                        ? 'Coba ubah kata kuncinya, periodenya, atau lepas saringannya.'
                                        : 'Laporan ini mengisi sendiri begitu ada RAB berstatus disetujui atau selesai.' }}
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="dsb-tabel-bungkus">
                            <table class="dsb-tabel kt-tabel">
                                <thead>
                                    <tr>
                                        <th>Trip</th>
                                        <th class="k-sedang">Peserta</th>
                                        <th class="text-end">Uang masuk</th>
                                        <th class="text-end">Pengeluaran</th>
                                        <th class="text-end">Untung nyata</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($daftar as $trip)
                                        @php
                                            [$rupa, $ikon] = $rupaStatus[$trip['status']] ?? ['is-abu', 'bi-circle'];
                                            $warna = $warnaIkon[$rupa] ?? '#64748b';
                                            $ps = $this->rupaPeserta($trip);
                                            $untung = $trip['untung'];
                                            $peserta = $trip['peserta'];
                                            $masuk = $trip['masuk'];
                                            $keluar = $trip['keluar'];
                                            $tandai = $untung['rugi'] || ($peserta['di_bawah_minimum'] ?? false);
                                        @endphp
                                        <tr wire:key="kt-{{ $trip['rab_id'] }}" @class(['is-tanda' => $tandai]) @if ($tandai) style="--c: #be123c" @endif>
                                            <td data-judul="Trip">
                                                <a href="{{ route('admin.orcha.keuangan-trip.rincian', $trip['rab_id']) }}" wire:navigate
                                                    class="dsb-tabel-utama kt-tautan" title="Bedah keuangan {{ $trip['kode'] }}">
                                                    <span class="dsb-ikon is-kecil" style="--c: {{ $warna }}"><i class="bi {{ $ikon }}"></i></span>
                                                    <span class="dsb-tabel-teks">
                                                        <span class="dsb-tabel-judul">{{ $trip['judul'] }}</span>
                                                        <span class="dsb-tabel-meta">
                                                            <span class="orcha-kode">{{ $trip['kode'] }}</span>
                                                            <span class="kt-jenis is-{{ $trip['jenis'] }}">{{ $trip['jenis_label'] }}</span>
                                                            <span>{{ $trip['tanggal_teks'] ?: 'Tanggal belum pasti' }}</span>
                                                            <span class="dsb-tabel-samar">
                                                                <i class="bi bi-geo-alt"></i>{{ $trip['daerah'] ?: $trip['provinsi'] }}
                                                            </span>
                                                        </span>
                                                    </span>
                                                </a>
                                            </td>

                                            <td class="k-sedang" data-judul="Peserta">
                                                @if ($ps)
                                                    <span class="kt-utama">
                                                        <span class="dsb-tabel-judul">
                                                            {{ $peserta['terdaftar'] }} dari {{ $peserta['target'] }} target
                                                        </span>
                                                        <span class="dsb-lencana {{ $ps[2] }}" title="{{ $ps[3] }}">
                                                            <i class="bi {{ $ps[1] }}"></i>{{ $ps[0] }}
                                                        </span>
                                                        @isset($peserta['bep'])
                                                            <span class="dsb-tabel-meta">Impas di {{ $peserta['bep'] }} peserta</span>
                                                        @endisset
                                                    </span>
                                                @else
                                                    {{-- Private trip ditagih lewat invoice sendiri: tidak punya
                                                         baris pendaftaran, dan nol di sana berarti "belum tahu",
                                                         bukan "tidak ada yang ikut". --}}
                                                    <span class="kt-utama">
                                                        <span class="dsb-tabel-meta">Tanpa pendaftaran</span>
                                                        <span class="dsb-tabel-meta">{{ $peserta['target'] }} orang di penawaran</span>
                                                    </span>
                                                @endif
                                            </td>

                                            <td data-judul="Uang masuk" class="text-end">
                                                <span class="kt-utama is-kanan">
                                                    <span class="dsb-tabel-judul dsb-tabel-angka">{{ $masuk['nyata_teks'] }}</span>
                                                    @if ($masuk['sumber'] === 'pendaftaran')
                                                        <span class="dsb-tabel-meta dsb-tabel-angka">
                                                            rencana {{ $masuk['rencana_teks'] }}
                                                        </span>
                                                        @if ($masuk['belum_lunas'] > 0)
                                                            <span class="kt-cap is-awas" title="Sudah ditagihkan ke peserta, uangnya belum utuh">
                                                                belum lunas {{ $masuk['belum_lunas_teks'] }}
                                                            </span>
                                                        @endif
                                                    @else
                                                        <span class="kt-cap" title="Trip ini tidak dijual lewat pendaftaran, jadi angkanya dari penawaran">
                                                            dari penawaran
                                                        </span>
                                                    @endif
                                                    @if ($masuk['lain'] !== 0)
                                                        <span class="dsb-tabel-meta dsb-tabel-angka">+ fee {{ $masuk['lain_teks'] }}</span>
                                                    @endif
                                                </span>
                                            </td>

                                            <td data-judul="Pengeluaran" class="text-end">
                                                <span class="kt-utama is-kanan">
                                                    <span class="dsb-tabel-judul dsb-tabel-angka">{{ $keluar['tagihan_teks'] }}</span>
                                                    <span class="dsb-tabel-meta dsb-tabel-angka">RAB {{ $keluar['rab_teks'] }}</span>
                                                    @if ($keluar['kurang_bayar'] > 0)
                                                        <span class="kt-cap is-bahaya" title="Masih harus dibayar ke vendor">
                                                            kurang {{ $keluar['kurang_bayar_teks'] }}
                                                        </span>
                                                    @endif
                                                </span>
                                            </td>

                                            <td data-judul="Untung nyata" class="text-end">
                                                <span class="kt-utama is-kanan">
                                                    <span class="dsb-tabel-angka kt-untung is-{{ $this->rupaUntung($untung['persen']) }}">
                                                        {{ $untung['nyata_teks'] }}
                                                    </span>
                                                    @isset($untung['persen'])
                                                        <span class="dsb-tabel-meta dsb-tabel-angka">{{ str_replace('.', ',', (string) $untung['persen']) }}%</span>
                                                    @endisset
                                                    <span class="dsb-tabel-meta dsb-tabel-angka">rencana {{ $untung['rencana_teks'] }}</span>
                                                </span>
                                            </td>

                                            <td data-judul="Aksi" class="text-end">
                                                <span class="dsb-tabel-aksi">
                                                    <a href="{{ route('admin.orcha.keuangan-trip.rincian', $trip['rab_id']) }}" wire:navigate
                                                        class="dsb-tabel-btn" style="--c: #047857" title="Bedah sebab selisihnya">
                                                        <i class="bi bi-zoom-in"></i>
                                                    </a>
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
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')

</div>
