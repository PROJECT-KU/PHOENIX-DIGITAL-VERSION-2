@section('title')
Vendor Sewa || lemon
@stop

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon — patokan yang sama dengan daftar
         vendor RAB. Yang dipisah antara keduanya DATANYA, bukan rupanya:
         admin yang berpindah antar dua daftar vendor tidak perlu belajar dua
         tata letak. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    @php
        $rp = fn ($n) => $n === null ? null : 'Rp '.number_format((int) $n, 0, ',', '.');

        $jumlahData = (int) ($meta['total'] ?? count($daftar));
        $adaSaringan = $this->adaSaringan();
        $formTerbuka = $tambah || $sunting;

        // Dihitung Orcha dari SELURUH tabel, bukan dari halaman ini — tab yang
        // angkanya ikut berubah saat disaring tidak memberi tahu apa pun.
        $semua = (int) ($ringkas['semua'] ?? 0);
        $hidup = (int) ($ringkas['aktif'] ?? 0);
        $provinsiAda = collect($ringkas['provinsi'] ?? [])->filter()->values();

        $tabKini = $this->tabKini();
        $tabs = [
            'semua' => ['Semua', 'bi-shop', 'var(--dsb-utama)'],
            'aktif' => ['Aktif', 'bi-check2-circle', 'var(--dsb-aman)'],
            'nonaktif' => ['Nonaktif', 'bi-slash-circle', 'var(--dsb-netral)'],
            'tanpa_unit' => ['Tanpa Unit', 'bi-car-front', 'var(--dsb-awas)'],
            'tanpa_kontak' => ['Tanpa Nomor', 'bi-telephone-x', 'var(--dsb-bahaya)'],
        ];
        $jumlahTab = [
            'semua' => $semua,
            'aktif' => $hidup,
            // Dihitung dari dua angka yang SUDAH ada, bukan diminta sebagai
            // angka ketiga: selisihnya selalu tepat, dan satu permintaan
            // peladen lebih sedikit.
            'nonaktif' => max(0, $semua - $hidup),
            'tanpa_unit' => (int) ($ringkas['tanpa_unit'] ?? 0),
            'tanpa_kontak' => (int) ($ringkas['tanpa_kontak'] ?? 0),
        ];
        $grupTab = [
            ['Keadaan vendor', 'Memilah seluruh daftar', ['semua', 'aktif', 'nonaktif']],
            ['Perlu dilengkapi', 'Data yang belum selesai diisi', ['tanpa_unit', 'tanpa_kontak']],
        ];
    @endphp

    <div class="dsb">
        @include('livewire.pages.admin.orcha.partials.tab-armada')

        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <span class="dsb-kicker"><i class="bi bi-compass"></i> Mode Orcha Journey</span>
                <h1 class="dsb-judul">Vendor Sewa</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">Dari siapa unit disewa, dan berapa yang kita bayar ke mereka.</span>
                    <span class="d-block">Harga yang dicatat di sini yang membuat setiap pesanan langsung menyebut untungnya.</span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.armada') }}" wire:navigate class="dsb-tombol is-lembut">
                    <i class="bi bi-bus-front"></i><span>Armada</span>
                </a>
                <button type="button" wire:click="bukaTambah" class="dsb-tombol is-utama">
                    <i class="bi bi-plus-lg"></i><span>Vendor Baru</span>
                </button>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- Keterangan pembuka, bukan hiasan.

             Yang membuka halaman ini akan bertanya satu hal lebih dulu: apa
             bedanya dengan daftar Vendor yang sudah ada, dan apa bedanya
             dengan harga di layar Armada. Dijawab di sini, sekali, supaya
             tidak ditemukan sebagai kebingungan saat angkanya sudah terisi di
             tempat yang salah. --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="vsw-beda">
                            <span class="vsw-beda-ikon"><i class="bi bi-info-circle"></i></span>
                            <div class="vsw-beda-teks">
                                <strong class="d-block">Ini daftar vendor UNIT, terpisah dari daftar Vendor biasa</strong>
                                <span class="d-block">
                                    Daftar <a href="{{ route('admin.orcha.vendor') }}" wire:navigate>Vendor</a> memuat
                                    katering, tiket masuk, dan asuransi untuk paket wisata — tidak satu pun memasok
                                    kendaraan. Yang di sini pemilik armada, dan harga yang dicatat
                                    <strong>harga dari vendor</strong>: yang kita bayar, bukan yang kita jual.
                                </span>
                                <span class="d-block">
                                    Harga jual tetap diisi di <a href="{{ route('admin.orcha.armada') }}" wire:navigate>Armada</a>.
                                    Dua angka itu berubah karena dua sebab berbeda, jadi tempatnya memang dua.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== TAB ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="k-12">
                    <div class="pt-grup-deret">
                        @foreach ($grupTab as [$judulGrup, $ketGrup, $kunciGrup])
                            <nav class="pt-grup" aria-label="{{ $judulGrup }}">
                                <div class="pt-grup-kepala">
                                    <span class="pt-grup-judul">{{ $judulGrup }}</span>
                                    <span class="pt-grup-ket">{{ $ketGrup }}</span>
                                </div>
                                <div class="pt-kartu-deret" style="--n: {{ count($kunciGrup) }}">
                                    @foreach ($kunciGrup as $kunci)
                                        @php
                                            [$labelTab, $ikonTab, $warnaTab] = $tabs[$kunci];
                                            $angkaTab = $jumlahTab[$kunci];
                                            $iniAktif = $tabKini === $kunci;
                                        @endphp
                                        <button type="button" wire:click="pilihTab('{{ $kunci }}')" style="--c: {{ $warnaTab }}"
                                            class="pt-kartu-tab {{ $iniAktif ? 'is-aktif' : '' }} {{ $angkaTab === 0 ? 'is-nol' : '' }}"
                                            aria-pressed="{{ $iniAktif ? 'true' : 'false' }}">
                                            <span class="pt-kartu-ikon"><i class="bi {{ $ikonTab }}"></i></span>
                                            <span class="pt-kartu-teks">
                                                <span class="pt-kartu-angka">{{ 999 < $angkaTab ? '999+' : number_format($angkaTab, 0, ',', '.') }}</span>
                                                <span class="pt-kartu-label">{{ $labelTab }}</span>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </nav>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== SARINGAN ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="vsw-saring">
                            <div class="dsb-medan vsw-saring-cari">
                                <label class="dsb-label" for="vsw-cari">Cari vendor</label>
                                @include('livewire.pages.admin.orcha.partials.cari', [
                                    'petunjuk' => 'Nama vendor atau nomornya…',
                                    'rupa' => 'dsb',
                                ])
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="vsw-provinsi">Wilayah layanan</label>
                                {{-- @selected pada SETIAP option, termasuk yang kosong.
                                     <select> + wire:model tidak menandai nilai yang
                                     dipegang komponen: Blade merender seluruh option
                                     tanpa `selected`, dan peramban menampilkan pilihan
                                     PERTAMA. Halamannya tetap rapi — yang salah baru
                                     ketahuan saat saringannya terbaca lain daripada
                                     daftar yang terbit. --}}
                                <select id="vsw-provinsi" class="dsb-isian" wire:model.live="filterProvinsi">
                                    <option value="" @selected((string) $this->filterProvinsi === '')>Semua wilayah</option>
                                    @foreach ($provinsiAda as $prov)
                                        <option value="{{ $prov }}" @selected((string) $this->filterProvinsi === (string) $prov)>{{ $prov }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if ($adaSaringan)
                                <div class="dsb-medan vsw-saring-bersih">
                                    <button type="button" class="dsb-tombol is-lembut w-100" wire:click="bersihkanSaringan">
                                        <i class="bi bi-x-circle"></i><span>Bersihkan saringan</span>
                                    </button>
                                </div>
                            @endif
                        </div>

                        {{-- Keterangan wilayah DI BAWAH grid saringan, bukan di dalam
                             kolomnya.

                             Di dalam kolom, ia membuat kolom itu lebih tinggi daripada
                             tetangganya — dan karena barisnya diratakan ke bawah (supaya
                             tombol sejajar kotak isian), kotak "Cari vendor" ikut
                             terdorong turun dan meninggalkan lubang setinggi dua baris
                             teks di atasnya. Terlihat saat potret 1280 dibuka; tujuh
                             angka tidak menangkapnya karena tidak ada elemen di lubang
                             itu untuk dihitung. --}}
                        <p class="vsw-saring-ket">
                            Vendor yang wilayahnya dikosongkan ikut tampil pada saringan wilayah mana pun —
                            kosong di sana berarti melayani di mana saja, bukan belum diisi.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== BORANG ================== --}}
        @if ($formTerbuka)
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: var(--dsb-telaah)">
                                    <i class="bi bi-{{ $sunting ? 'pencil' : 'plus-lg' }}"></i>
                                </span>
                                <div>
                                    <h3 class="dsb-kartu-judul">{{ $sunting ? 'Ubah Vendor' : 'Vendor Sewa Baru' }}</h3>
                                    <span class="dsb-kartu-sub">
                                        Unitnya didaftarkan belakangan, di halaman vendor ini — satu baris harga per unit.
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            @include('livewire.pages.admin.orcha.vendor-sewa.partials.medan')

                            <div class="vsw-borang-aksi">
                                <button type="button" class="dsb-tombol is-lembut" wire:click="tutup">
                                    <i class="bi bi-x-lg"></i><span>Batal</span>
                                </button>
                                <button type="button" class="dsb-tombol is-utama" wire:click="simpan"
                                    wire:target="simpan" wire:loading.attr="disabled">
                                    <i class="bi bi-check2-circle" wire:loading.remove wire:target="simpan"></i>
                                    <span class="dsb-putar" wire:loading wire:target="simpan"></span>
                                    <span>{{ $sunting ? 'Simpan perubahan' : 'Simpan' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== DAFTAR ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: var(--dsb-utama)"><i class="bi bi-shop"></i></span>
                            <div>
                                <h3 class="dsb-kartu-judul">Daftar Vendor Sewa</h3>
                                <span class="dsb-kartu-sub">
                                    {{ $jumlahData === 0 ? 'Belum ada yang cocok' : number_format($jumlahData, 0, ',', '.').' vendor' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        @forelse ($daftar as $baris)
                            @php
                                $nomor = $this->nomorDari($baris['kontak'] ?? null);
                                $wa = $this->nomorWa($baris['kontak'] ?? null);
                                $janggal = $this->nomorJanggal($baris['kontak'] ?? null);
                                $unit = (int) ($baris['jumlah_unit'] ?? 0);
                                $dipakai = (int) ($baris['sewa_pesanan'] ?? 0);
                                $margin = $baris['sewa_margin_persen'] ?? null;
                                $hidupBaris = ! array_key_exists('aktif', $baris) || (bool) $baris['aktif'];
                            @endphp

                            <article class="vsw-baris {{ $hidupBaris ? '' : 'is-mati' }}" wire:key="vsw-{{ $baris['id'] }}">
                                <div class="vsw-baris-utama">
                                    <div class="vsw-nama">
                                        <a href="{{ route('admin.orcha.vendor-sewa.detail', $baris['id']) }}" wire:navigate
                                            class="vsw-nama-teks">{{ $baris['nama'] }}</a>
                                        @unless ($hidupBaris)
                                            <span class="vsw-tanda is-mati"><i class="bi bi-slash-circle"></i> Nonaktif</span>
                                        @endunless
                                        @if ($baris['provinsi'] ?? null)
                                            <span class="vsw-tanda"><i class="bi bi-geo-alt"></i> {{ $baris['provinsi'] }}</span>
                                        @else
                                            <span class="vsw-tanda"><i class="bi bi-globe-americas"></i> Di mana saja</span>
                                        @endif
                                    </div>

                                    {{-- Kontak dan jumlah unit sebaris dengan namanya: keduanya
                                         yang ditanyakan lebih dulu, dan menaruhnya di baris
                                         kedua membuat daftar sepuluh vendor setinggi dua layar. --}}
                                    <div class="vsw-kontak">
                                        @if ($nomor)
                                            <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener"
                                                class="vsw-wa {{ $janggal ? 'is-janggal' : '' }}"
                                                title="{{ $janggal ? 'Panjang nomornya di luar wajar — periksa lagi sebelum menelepon' : 'Buka WhatsApp' }}">
                                                <i class="bi bi-whatsapp"></i>{{ $baris['kontak'] }}
                                            </a>
                                        @elseif (($baris['kontak'] ?? '') !== '')
                                            <span class="vsw-kontak-teks">{{ $baris['kontak'] }}</span>
                                        @else
                                            {{-- Bukan sel kosong: yang kosong di daftar terbaca sebagai
                                                 data yang gagal dimuat, bukan sebagai pekerjaan. --}}
                                            <span class="vsw-kontak-kosong"><i class="bi bi-telephone-x"></i> Belum ada nomor</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="vsw-angka">
                                    <span class="vsw-angka-butir {{ $unit === 0 ? 'is-sepi' : '' }}">
                                        <span class="vsw-angka-nilai">{{ $unit }}</span>
                                        <span class="vsw-angka-label">unit terdaftar</span>
                                    </span>
                                    <span class="vsw-angka-butir">
                                        <span class="vsw-angka-nilai">{{ $dipakai }}</span>
                                        <span class="vsw-angka-label">pesanan</span>
                                    </span>
                                    <span class="vsw-angka-butir">
                                        {{-- null, BUKAN 0%: "belum bisa dihitung" dan "dijual
                                             seharga modalnya" adalah dua jawaban yang sangat
                                             berbeda, dan yang kedua membuat vendor yang belum
                                             pernah dicatat modalnya terbaca sebagai yang
                                             terburuk. --}}
                                        <span class="vsw-angka-nilai">{{ $margin === null ? '—' : number_format((float) $margin, 1, ',', '.').'%' }}</span>
                                        <span class="vsw-angka-label">{{ $margin === null ? 'margin belum terhitung' : 'margin rata-rata' }}</span>
                                    </span>
                                </div>

                                @if ($unit === 0)
                                    <p class="vsw-sepi">
                                        Belum ada satu pun harga unit — vendor ini tidak akan muncul di pilihan vendor
                                        pesanan mana pun sampai unitnya didaftarkan.
                                    </p>
                                @endif

                                @if (($baris['catatan'] ?? '') !== '')
                                    <p class="vsw-catatan">{{ $baris['catatan'] }}</p>
                                @endif

                                <div class="vsw-aksi">
                                    <a href="{{ route('admin.orcha.vendor-sewa.detail', $baris['id']) }}" wire:navigate
                                        class="dsb-tombol is-lembut">
                                        <i class="bi bi-car-front"></i><span>{{ $unit === 0 ? 'Daftarkan unit' : 'Unit & harga' }}</span>
                                    </a>

                                    <button type="button" class="dsb-tombol is-lembut"
                                        wire:click='bukaSunting({{ $baris['id'] }}, @json($baris))'>
                                        <i class="bi bi-pencil"></i><span>Ubah</span>
                                    </button>

                                    {{-- Mematikan dan menghidupkan lewat tombol yang sama
                                         tempatnya, bukan dua tombol yang keduanya selalu ada:
                                         yang satu selalu tidak berlaku, dan tombol yang tidak
                                         berlaku tetap bisa ditekan lebih dulu. --}}
                                    @if ($hidupBaris)
                                        <button type="button" class="dsb-tombol is-lembut pcek-konfirmasi"
                                            data-action="matikan" data-arg="{{ $baris['id'] }}"
                                            data-title="Matikan {{ addslashes($baris['nama']) }}?"
                                            data-text="Unitnya berhenti ditawarkan di pesanan baru. Pesanan lama tetap menyebut namanya, dan daftar harganya tidak dihapus."
                                            data-confirm="Ya, matikan" data-icon="question">
                                            <i class="bi bi-slash-circle"></i><span>Matikan</span>
                                        </button>
                                    @else
                                        <button type="button" class="dsb-tombol is-aman" wire:click="hidupkan({{ $baris['id'] }})">
                                            <i class="bi bi-arrow-counterclockwise"></i><span>Hidupkan</span>
                                        </button>
                                    @endif

                                    {{-- Hapus hanya ditawarkan kalau belum dipakai pesanan.
                                         Menawarkannya lalu ditolak Orcha cuma memindahkan
                                         kekecewaan; yang perlu diketahui admin adalah bahwa
                                         jalannya memang mematikan. --}}
                                    @if ($dipakai === 0)
                                        <button type="button" class="dsb-tombol is-bahaya pcek-konfirmasi"
                                            data-action="hapus" data-arg="{{ $baris['id'] }}"
                                            data-title="Hapus {{ addslashes($baris['nama']) }}?"
                                            data-text="Daftar harga unitnya ikut terhapus. Belum dipakai satu pesanan pun, jadi tidak ada pesanan yang kehilangan keterangan vendornya."
                                            data-confirm="Ya, hapus" data-icon="warning">
                                            <i class="bi bi-trash"></i><span>Hapus</span>
                                        </button>
                                    @else
                                        <span class="vsw-terkunci" title="Sudah dipakai {{ $dipakai }} pesanan — matikan saja supaya tidak ditawarkan lagi">
                                            <i class="bi bi-lock"></i> Dipakai {{ $dipakai }} pesanan
                                        </span>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-shop"></i></span>
                                <p class="dsb-kosong-judul">
                                    {{ $adaSaringan ? 'Tidak ada vendor yang cocok' : 'Belum ada vendor sewa' }}
                                </p>
                                <p class="dsb-kosong-ket">
                                    {{ $adaSaringan
                                        ? 'Coba bersihkan saringannya.'
                                        : 'Daftarkan pemilik armada yang biasa memasok unit, lalu catat harga per unitnya.' }}
                                </p>
                                @if ($adaSaringan)
                                    <button type="button" class="dsb-tombol is-lembut" wire:click="bersihkanSaringan">
                                        <i class="bi bi-x-circle"></i><span>Bersihkan saringan</span>
                                    </button>
                                @else
                                    <button type="button" class="dsb-tombol is-utama" wire:click="bukaTambah">
                                        <i class="bi bi-plus-lg"></i><span>Vendor Baru</span>
                                    </button>
                                @endif
                            </div>
                        @endforelse

                        @include('livewire.pages.admin.orcha.partials.paginasi')
                    </div>
                </div>
            </div>
        </section>
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
    @include('livewire.pages.admin.orcha.vendor-sewa.partials.gaya')
</div>
