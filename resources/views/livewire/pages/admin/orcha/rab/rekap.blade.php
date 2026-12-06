@section('title')
Rekap Pengeluaran || lemon
@stop

<div>
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    {{-- Kerangkanya mengikuti layar Pesanan Toko (pt-detail): judul dsb-salam,
         baris tanggal berikon, deret lencana keadaan, lalu tiap bagian dibuka
         .dsb-kepala berwarna. Satu bahasa rupa untuk dua layar yang sama-sama
         "satu catatan uang dibuka penuh". --}}
    <div class="dsb rk-detail">
        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">{{ $rab['kode'] ?? 'Rekap Pengeluaran' }}</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ $rab['judul'] ?? '' }}
                        @if ($rab && $rab['tanggal_mulai'])
                            &middot; berangkat
                            {{ \Carbon\Carbon::parse($rab['tanggal_mulai'])->locale('id')->translatedFormat('l, d F Y') }}
                        @endif
                        @if ($rab && $rab['jumlah_peserta']) &middot; {{ $rab['jumlah_peserta'] }} peserta @endif
                    </span>

                    {{-- Deret lencana keadaan, seperti kepala detail pesanan:
                         yang dicari mata saat layar dibuka adalah "sudah beres
                         atau belum", bukan judulnya. --}}
                    <span class="d-block rk-lencana-kepala">
                        <span class="dsb-lencana {{ ($rab['status'] ?? '') === 'selesai' ? 'is-hijau' : 'is-kuning' }}">
                            <i class="bi {{ ($rab['status'] ?? '') === 'selesai' ? 'bi-flag-fill' : 'bi-hourglass-split' }}"></i>
                            {{ $rab['status_label'] ?? '—' }}
                        </span>

                        @if ($rekap['lengkap'] ?? false)
                            <span class="dsb-lencana is-hijau"><i class="bi bi-check2-circle"></i>Rekap lengkap</span>
                        @else
                            <span class="dsb-lencana is-kuning">
                                <i class="bi bi-list-check"></i>{{ count($rekap['belum_direkap'] ?? []) }} belum direkap
                            </span>
                        @endif

                        @php($kurangKepala = (int) ($rekap['kurang_bayar'] ?? 0))
                        @if ($kurangKepala > 0)
                            <span class="dsb-lencana is-merah">
                                <i class="bi bi-exclamation-octagon"></i>Kurang bayar
                                Rp {{ number_format($kurangKepala, 0, ',', '.') }}
                            </span>
                        @elseif (($rekap['jumlah_baris'] ?? 0) > 0)
                            <span class="dsb-lencana is-hijau"><i class="bi bi-check2"></i>Vendor lunas</span>
                        @endif

                        @if (($rekap['bayar_tanpa_bukti'] ?? 0) > 0)
                            <span class="dsb-lencana is-kuning">
                                <i class="bi bi-paperclip"></i>{{ $rekap['bayar_tanpa_bukti'] }} tanpa bukti
                            </span>
                        @endif
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                {{-- Tutup buku. Terbit paling kiri karena ia tindakan yang
                     mengubah ARTI seluruh layar, bukan sekadar satu tombol
                     lagi di antara tombol cetak. --}}
                @if ($terkunci)
                    <button type="button" class="dsb-tombol is-lembut pcek-konfirmasi"
                        style="--ikon: var(--dsb-awas)"
                        data-action="bukaKunciRekap"
                        data-title="Buka kunci rekap?"
                        data-text="Angkanya bisa diubah lagi, dan setiap perubahan sesudah ini tercatat di jejak audit beserta nama Anda."
                        data-confirm="Buka kunci" data-icon="warning">
                        <i class="bi bi-unlock"></i><span>Buka kunci</span>
                    </button>
                @else
                    <button type="button" class="dsb-tombol is-lembut pcek-konfirmasi"
                        style="--ikon: #15803d"
                        data-action="kunciRekap"
                        data-title="Tutup buku rekap ini?"
                        data-text="Angkanya tidak bisa diubah lagi sampai kuncinya dibuka. Membacanya dan mencetaknya tetap bisa."
                        data-confirm="Tutup buku" data-icon="question">
                        <i class="bi bi-lock"></i><span>Tutup buku</span>
                    </button>
                @endif
                <a href="{{ route('admin.orcha.rab.susun', $rabId) }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                    <i class="bi bi-arrow-left"></i><span>Kembali ke RAB</span>
                </a>
                {{-- Dua cetakan yang berbeda ISINYA, bukan dua tampilan dari
                     berkas yang sama. "RAB internal" masih rencana belanja;
                     yang dibawa ke rapat keuangan adalah REALISASI. Selama
                     satu-satunya tombol di layar ini bernama "PDF Internal",
                     angka rencana yang dicetak lalu dibacakan sebagai hasil. --}}
                <a href="{{ route('admin.orcha.rab.pdf', ['rab' => $rabId, 'jenis' => 'rekap']) }}"
                    class="dsb-tombol is-utama" style="--ikon: #fff"
                    title="Realisasi: tagihan vendor, pembayaran, untung nyata — internal">
                    <i class="bi bi-file-earmark-text"></i><span>PDF Rekap</span>
                </a>
                {{-- Lembar kerja, bukan bacaan. Keuangan menjumlahkan sendiri
                     dan mencocokkannya dengan mutasi bank; dari PDF itu
                     dikerjakan dengan menyalin tangan. --}}
                <a href="{{ route('admin.orcha.rab.rekap.excel', $rabId) }}"
                    class="dsb-tombol is-lembut" style="--ikon: #15803d"
                    title="Lembar kerja Excel — angkanya bisa dijumlahkan ulang">
                    <i class="bi bi-file-earmark-spreadsheet"></i><span>Excel</span>
                </a>
                <a href="{{ route('admin.orcha.rab.pdf', ['rab' => $rabId, 'jenis' => 'internal']) }}"
                    class="dsb-tombol is-lembut" style="--ikon: #4f46e5"
                    title="Rencana belanja, berisi modal & margin — jangan dikirim ke pelanggan">
                    <i class="bi bi-lock"></i><span>PDF RAB rencana</span>
                </a>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- Rekap yang ditutup HARUS mengatakannya di atas, bukan membiarkan
             orang menemukannya lewat tombol yang hilang. Tombol yang lenyap
             tanpa penjelasan terbaca sebagai layar yang rusak. --}}
        @if ($terkunci)
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12 rk-kartu-kunci">
                        <div class="dsb-kartu-isi">
                            <div class="rk-guna">
                                <span class="dsb-ikon is-kecil" style="--c: #15803d">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <div class="rk-guna-teks">
                                    <strong>Buku rekap ini sudah ditutup.</strong>
                                    Angkanya tidak bisa diubah lagi.
                                    <span class="dsb-kartu-sub d-block">
                                        Ditutup {{ $rekap['dikunci_pada_teks'] ?? '—' }}@if (! empty($rekap['dikunci_oleh'])) oleh {{ $rekap['dikunci_oleh'] }}@endif.
                                        Membacanya, mencetaknya, dan mengunduh buktinya tetap bisa.
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- Dihitung sekali di sini, dipakai di tiga tempat: catatan di kartu
             untung, cip di kepala rincian, dan rupa barisnya sendiri.

             Dihitung lewat penanda sebaris berkurung, bukan blok bertanda
             penutup: kepala layar ini sudah memakai penanda sebaris, dan
             penutup mana pun yang ditambahkan di bawahnya akan dipasangkan
             dengan pembuka yang salah — seluruh markah di antaranya tertelan
             jadi kode. --}}
        @php($luarBaris = collect($baris)->where('di_luar_rab', true))
        @php($luarTotal = (int) $luarBaris->sum('tagihan'))
        {{-- Muatan Orcha lama belum punya kuncinya; layar rekap tidak boleh
             jatuh hanya karena urutan deploy terbalik. --}}
        @php($pemasukan = $rekap['pemasukan'] ?? [])
        @php($masukTotal = (int) ($rekap['pemasukan_total'] ?? 0))

        {{-- ========= BELUM SELESAI =========

             Rekap pada trip yang belum jalan adalah angka yang belum ada.
             Tombolnya di sini, bukan cuma di layar RAB: yang membuka rekap
             dan yang menemukan statusnya belum selesai adalah orang yang
             sama, pada detik yang sama. --}}
        @if ($rab && $rab['status'] !== 'selesai')
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12 rk-kartu-awas">
                        <div class="dsb-kartu-isi">
                            <div class="rk-guna">
                                <span class="dsb-ikon is-kecil" style="--c: var(--dsb-awas)">
                                    <i class="bi bi-hourglass-split"></i>
                                </span>
                                <div class="rk-guna-teks">
                                    <strong>Trip ini belum ditandai selesai.</strong>
                                    Statusnya masih <em>{{ $rab['status_label'] }}</em>. Rekapnya boleh diisi
                                    sekarang, tetapi trip ini belum masuk daftar
                                    <em>yang perlu direkap</em> sampai ditandai selesai — dan yang tidak
                                    masuk daftar itulah yang paling lama uangnya menggantung.
                                </div>
                                <button type="button" wire:click="tandaiSelesai" class="dsb-tombol is-utama">
                                    <i class="bi bi-check2-circle"></i><span>Tandai Selesai</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== ANGKA BESARNYA ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-6">
                    <div class="dsb-kartu-isi">
                        <span class="orcha-label-kecil">Untung</span>

                        {{-- Baris label–nilai bertitik lalu satu bilah total
                             berwarna: bentuk yang sama dengan ringkasan biaya
                             di layar Pesanan Toko. Angka yang dicari mata
                             berdiri sendiri di bawah, bukan berdesakan
                             sejajar dengan angka antara. --}}
                        <div class="dsb-data rk-data">
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Harga jual ke pelanggan</span>
                                <span class="dsb-data-nilai">{{ 'Rp '.number_format($rekap['harga_jual'] ?? 0, 0, ',', '.') }}</span>
                            </div>
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Modal rencana (RAB)</span>
                                <span class="dsb-data-nilai">&minus; {{ 'Rp '.number_format($rekap['rab_total'] ?? 0, 0, ',', '.') }}</span>
                            </div>
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Untung rencana</span>
                                <span class="dsb-data-nilai">{{ 'Rp '.number_format($rekap['untung_rencana'] ?? 0, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        {{-- Yang NYATA ditaruh di bilahnya sendiri. Dua angka
                             bertumpuk tanpa penanda terbaca sebagai "sebelum &
                             sesudah pajak", dan yang dipakai orang selalu yang
                             atas — padahal yang benar justru yang bawah. --}}
                        @php($untungNyata = (int) ($rekap['untung_nyata'] ?? 0))
                        <div class="rk-total {{ $untungNyata < 0 ? 'is-rugi' : '' }}">
                            <span class="rk-total-label">Untung nyata</span>
                            <span class="rk-total-nilai">{{ 'Rp '.number_format($untungNyata, 0, ',', '.') }}</span>
                            <span class="rk-total-ket">dari tagihan yang sebenarnya, bukan dari RAB</span>
                        </div>

                        @php($hemat = (int) ($rekap['hemat'] ?? 0))
                        <div class="rk-selisih {{ $hemat > 0 ? 'is-hemat' : ($hemat < 0 ? 'is-rugi' : '') }}">
                            @if ($hemat > 0)
                                <i class="bi bi-arrow-down-circle"></i>
                                <span>Hemat <strong>{{ 'Rp '.number_format($hemat, 0, ',', '.') }}</strong>
                                    — vendor menagih lebih murah daripada RAB.</span>
                            @elseif ($hemat < 0)
                                <i class="bi bi-arrow-up-circle"></i>
                                <span>Tagihan <strong>{{ 'Rp '.number_format(abs($hemat), 0, ',', '.') }}</strong>
                                    lebih mahal daripada RAB.</span>
                            @else
                                <i class="bi bi-dash-circle"></i>
                                <span>Tagihannya pas dengan RAB.</span>
                            @endif
                        </div>

                        {{-- Kalau ada pengeluaran tak terduga, "hemat" di atas
                             sudah ikut dikurangi olehnya — dan tanpa disebut,
                             angka itu terbaca sebagai vendor yang menagih lebih
                             mahal. Dua sebab yang sama sekali berbeda: yang satu
                             salah menawar, yang satu ban bocor di jalan. --}}
                        {{-- Pemasukan lain DISEBUT, karena ia satu-satunya angka
                             di kartu ini yang menaikkan untung nyata tanpa
                             pernah ada di penawaran. Tanpa disebut, selisih
                             antara untung rencana dan untung nyata terbaca
                             seperti salah hitung. --}}
                        @if ($masukTotal > 0)
                            <div class="rk-selisih is-hemat">
                                <i class="bi bi-arrow-down-left-circle"></i>
                                <span>Termasuk
                                    <strong>{{ 'Rp '.number_format($masukTotal, 0, ',', '.') }}</strong>
                                    pemasukan lain ({{ count($pemasukan) }} catatan) — fee, komisi,
                                    atau cashback. Ia menaikkan untung nyata; tagihan vendor dan harga
                                    jual ke pelanggan tidak tersentuh.</span>
                            </div>
                        @endif

                        @if ($luarBaris->count() > 0)
                            <div class="rk-selisih is-luar">
                                <i class="bi bi-exclamation-diamond"></i>
                                <span>Termasuk
                                    <strong>{{ 'Rp '.number_format($luarTotal, 0, ',', '.') }}</strong>
                                    pengeluaran di luar RAB
                                    ({{ $luarBaris->count() }} baris) — tak terduga, jadi tidak pernah
                                    masuk penawaran. Ia menurunkan untung nyata, bukan untung rencana.</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="dsb-kartu k-6">
                    <div class="dsb-kartu-isi">
                        <span class="orcha-label-kecil">Uang keluar</span>

                        <div class="dsb-data rk-data">
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Direncanakan (RAB)</span>
                                <span class="dsb-data-nilai">{{ 'Rp '.number_format($rekap['rab_total'] ?? 0, 0, ',', '.') }}</span>
                            </div>
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Ditagih vendor</span>
                                <span class="dsb-data-nilai">{{ 'Rp '.number_format($rekap['tagihan_total'] ?? 0, 0, ',', '.') }}</span>
                            </div>
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Sudah dibayar</span>
                                <span class="dsb-data-nilai">&minus; {{ 'Rp '.number_format($rekap['dibayar_total'] ?? 0, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        @php($kurang = (int) ($rekap['kurang_bayar'] ?? 0))

                        {{-- Sisa utang ke vendor, di bilah yang sama bentuknya
                             dengan untung nyata di sebelah. Nol pun tetap
                             ditulis: bilah yang hilang saat lunas membuat
                             kedua kartu jadi tidak sejajar, dan yang membaca
                             sekilas menyangka angkanya belum dimuat. --}}
                        <div class="rk-total {{ $kurang > 0 ? 'is-rugi' : 'is-aman' }}">
                            <span class="rk-total-label">
                                {{ $kurang < 0 ? 'Kelebihan bayar' : 'Masih kurang bayar' }}
                            </span>
                            <span class="rk-total-nilai">{{ 'Rp '.number_format(abs($kurang), 0, ',', '.') }}</span>
                            <span class="rk-total-ket">
                                {{ $kurang > 0 ? 'uang yang masih harus keluar' : ($kurang < 0 ? 'catat refundnya kalau sudah kembali' : 'semua tagihan vendor sudah lunas') }}
                            </span>
                        </div>

                        {{-- Angkanya sudah berdiri di bilah atas, jadi yang
                             ditulis di sini cuma ARTINYA — dan arti itulah
                             seluruh gunanya layar ini. Uang yang masih harus
                             keluar terbaca sebagai untung kalau tagihannya
                             tidak dicatat terpisah. --}}
                        @if ($kurang > 0)
                            <div class="rk-selisih is-rugi">
                                <i class="bi bi-exclamation-triangle"></i>
                                <span>Ini utang, bukan untung. Selama belum dibayar, untung nyata
                                    di sebelah belum benar-benar ada di tangan.</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ========= YANG BELUM DIREKAP =========

             Satu hotel yang terlewat membuat seluruh laporannya salah, dan
             angkanya tetap terlihat masuk akal. Jadi namanya disebut. --}}
        @if (! empty($rekap['belum_direkap']))
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12 rk-kartu-awas">
                        <div class="dsb-kartu-isi">
                            <div class="rk-guna">
                                <span class="dsb-ikon is-kecil" style="--c: var(--dsb-awas)">
                                    <i class="bi bi-list-check"></i>
                                </span>
                                <div class="rk-guna-teks">
                                    <strong>{{ count($rekap['belum_direkap']) }} biaya belum diisi tagihannya:</strong>
                                    {{ implode(', ', $rekap['belum_direkap']) }}.
                                    <span class="dsb-kartu-sub d-block">
                                        Sementara ini dihitung sebesar RAB-nya, jadi untung nyata di atas
                                        masih angka sementara.
                                    </span>
                                </div>
                                {{-- Tombolnya SEJAJAR kalimatnya, di luar blok teks.

                                     Di dalam blok teks ia jadi baris keempat dan
                                     kartunya tumbuh setinggi dua kali lipat untuk
                                     satu tombol — padahal ruang di kanan kalimat
                                     itu kosong melompong.

                                     Peringatan yang menyebut nama tetapi tidak bisa
                                     membawa ke barisnya menyisakan pekerjaan
                                     terakhir pada pembacanya: mencarinya satu per
                                     satu di tabel dua puluh baris. --}}
                                <button type="button" wire:click="pakaiSaringan('belum-direkap')"
                                    class="dsb-tombol is-lembut is-kecil rk-guna-tombol">
                                    <i class="bi bi-funnel"></i><span>Tampilkan barisnya saja</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        @if (($rekap['bayar_tanpa_bukti'] ?? 0) > 0)
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-isi">
                            <div class="rk-guna">
                                <span class="dsb-ikon is-kecil" style="--c: var(--dsb-netral)">
                                    <i class="bi bi-paperclip"></i>
                                </span>
                                <div class="rk-guna-teks">
                                    <strong>{{ $rekap['bayar_tanpa_bukti'] }} pembayaran belum ada buktinya.</strong>
                                    Angkanya tetap terhitung — yang belum ada cuma lampirannya.
                                </div>
                                <button type="button" wire:click="pakaiSaringan('tanpa-bukti')"
                                    class="dsb-tombol is-lembut is-kecil rk-guna-tombol">
                                    <i class="bi bi-funnel"></i><span>Tampilkan barisnya saja</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== BARIS BIAYA ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kepala rk-kepala" style="--c: #16a34a">
                    <span class="dsb-kepala-ikon"><i class="bi bi-receipt"></i></span>
                    <div class="dsb-kepala-teks">
                        <span class="dsb-kicker">Rincian</span>
                        <h2 class="dsb-judul">Rincian per biaya</h2>
                        <div class="dsb-chip-deret">
                            <span class="dsb-chip"><i class="bi bi-list-ul"></i>{{ ($rekap['jumlah_baris'] ?? 0) - $luarBaris->count() }} baris dari RAB</span>
                            @if ($luarBaris->count() > 0)
                                <span class="dsb-chip" style="--c: var(--dsb-awas)">
                                    <i class="bi bi-exclamation-diamond"></i>{{ $luarBaris->count() }} di luar RAB
                                </span>
                            @endif
                            <span class="dsb-chip is-samar">Isi tagihan vendor, lalu catat tiap pembayarannya</span>
                        </div>
                    </div>

                    {{-- Tombolnya di kepala bagian, bukan di bawah dua puluh
                         baris: yang baru membayar parkir dadakan membuka layar
                         ini untuk mencatatnya, dan yang harus digulir dulu
                         sampai dasar tidak pernah ditemukan. --}}
                    <span class="rk-kepala-aksi">
                        {{-- Terbit hanya saat ADA yang berubah. Tombol simpan
                             yang selalu ada membuat "sudah saya simpan"
                             berarti "sudah saya klik", bukan "sudah
                             tersimpan". --}}
                        @if ($this->jumlahKotor > 0)
                            <button type="button" wire:click="simpanSemua" @disabled($terkunci)
                                wire:loading.attr="disabled" wire:target="simpanSemua"
                                class="dsb-tombol is-utama">
                                <i class="bi bi-check2-all" wire:loading.remove wire:target="simpanSemua"></i>
                                <span class="dsb-putar" wire:loading wire:target="simpanSemua"></span>
                                <span>Simpan semua ({{ $this->jumlahKotor }})</span>
                            </button>
                        @endif
                        {{-- Satu transfer untuk beberapa tagihan. Tombolnya di
                             kepala bagian, bukan di dalam baris: yang membayar
                             borongan belum tahu baris mana saja yang ikut —
                             memilihnya justru pekerjaan pertamanya. --}}
                        <button type="button" wire:click="bukaBorong" @disabled($terkunci)
                            class="dsb-tombol is-lembut" style="--ikon: #6d28d9">
                            <i class="bi bi-layers"></i><span>Bayar borongan</span>
                        </button>
                        <button type="button" wire:click="bukaJendelaLuar" @disabled($terkunci)
                            class="dsb-tombol is-lembut" style="--ikon: #b45309">
                            <i class="bi bi-plus-circle"></i><span>Pengeluaran di luar RAB</span>
                        </button>
                    </span>
                </div>

                <div class="dsb-kartu k-12">

                    {{-- Bilah saringan. Pertanyaan yang dibawa orang ke layar ini
                         hampir selalu sempit — "mana yang belum dibayar", "mana
                         yang belum ada buktinya" — dan menjawabnya dengan
                         menggulir dua puluh baris berarti yang terlewat selalu
                         yang di tengah. --}}
                    @if (count($barisSemua) > 0)
                        <div class="dsb-kartu-isi rk-saring">
                            <span class="rk-saring-tombol">
                                @foreach ([
                                    'semua' => 'Semua',
                                    'belum-direkap' => 'Belum direkap',
                                    'belum-lunas' => 'Belum lunas',
                                    'tanpa-bukti' => 'Tanpa bukti',
                                    'luar-rab' => 'Di luar RAB',
                                ] as $kunci => $label)
                                    <button type="button" wire:click="pakaiSaringan('{{ $kunci }}')"
                                        class="rk-saring-cip {{ $saring === $kunci ? 'is-nyala' : '' }}">
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </span>
                            <span class="rk-saring-cari">
                                <i class="bi bi-search"></i>
                                <input type="search" wire:model.live.debounce.300ms="cari"
                                    class="dsb-isian" placeholder="cari biaya, vendor, atau PIC"
                                    aria-label="Cari baris biaya">
                            </span>
                        </div>
                    @endif

                    {{-- Ditulis "=== []", bukan "count(...) === 0". Pemindai
                         penanda morph Livewire melewatkan penanda PEMBUKA sebuah
                         syarat yang awalan teksnya sama dengan syarat sebelumnya —
                         dan "count($barisSemua)" sudah dipakai bilah saringan di
                         atas. Penutupnya tetap dipasang, jadi halamannya tergambar
                         utuh dan yang rusak pembaruan Livewire sesudahnya. --}}
                    @if ($barisSemua === [])
                        <div class="dsb-kartu-isi">
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-inbox"></i></span>
                                <p class="dsb-kosong-judul">RAB ini belum punya baris biaya</p>
                                <p class="dsb-kosong-ket">
                                    Tidak ada yang bisa direkap sampai biayanya disusun di layar RAB.
                                </p>
                            </div>
                        </div>
                    @elseif ($baris === [])
                        {{-- Kosong KARENA saringannya, bukan karena tidak ada
                             data. Dua keadaan yang terlihat sama persis kalau
                             kalimatnya satu. --}}
                        <div class="dsb-kartu-isi">
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-funnel"></i></span>
                                <p class="dsb-kosong-judul">Tidak ada baris yang cocok</p>
                                <p class="dsb-kosong-ket">
                                    {{ count($barisSemua) }} baris disaring keluar.
                                    <button type="button" wire:click="pakaiSaringan('semua')"
                                        class="rk-saring-lepas">Tampilkan semua</button>
                                </p>
                            </div>
                        </div>
                    @else
                        {{-- Tabel, bukan satu kartu per baris.

                             Dua puluh kartu yang masing-masing mengulang label
                             RAB / TAGIHAN / PIC / DIBAYAR berarti label itu
                             terbaca delapan puluh kali, dan angkanya tidak
                             pernah sejajar — mata tidak bisa menuruni satu
                             kolom. Bentuknya disamakan dengan Item Pesanan di
                             layar Pesanan Toko: kepala kolom sekali di atas,
                             angka rata kanan, aksi jadi tombol ikon.

                             Di ponsel .dsb-tabel berhenti jadi tabel sendiri —
                             tiap baris jadi kartu bertumpuk dan data-judul yang
                             mencetak nama kolomnya. --}}
                        <div class="dsb-kartu-isi rk-tabel-isi">
                            <div class="dsb-tabel-bungkus">
                                <table class="dsb-tabel rk-tabel">
                                    <thead>
                                        <tr>
                                            <th>Biaya</th>
                                            <th class="k-sedang">RAB</th>
                                            <th>Tagihan vendor</th>
                                            <th>Dibayar</th>
                                            <th>Keadaan</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($baris as $b)
                                            {{-- Pita warna di tepi kiri, bukan seluruh barisnya
                                                 diwarnai: latar berwarna penuh di dalam tabel
                                                 terbaca sebagai peringatan galat. --}}
                                            <tr wire:key="rk-{{ $b['biaya_id'] }}"
                                                class="{{ ! empty($b['di_luar_rab']) ? 'is-tanda' : '' }}"
                                                style="--c: #b45309">
                                                <td data-judul="Biaya">
                                                    <div class="dsb-tabel-teks">
                                                        {{-- Nama, penanda, dan kategori pada SATU baris.

                                                             Kategorinya dulu berdiri sebagai keping
                                                             pertama di baris meta, dan karena nama vendor
                                                             bisa sepanjang apa saja, ia terdorong sendirian
                                                             ke satu baris penuh. Satu baris untuk dua kata
                                                             yang tidak pernah jadi pertanyaan. --}}
                                                        <span class="rk-nama-baris">
                                                            <span class="dsb-tabel-judul">{{ $b['nama'] }}</span>
                                                            @if (! empty($b['di_luar_rab']))
                                                                <span class="rk-tag-luar">
                                                                    <i class="bi bi-exclamation-diamond"></i>di luar RAB
                                                                </span>
                                                            @endif
                                                            <span class="rk-kat">{{ $b['kategori_label'] }}</span>
                                                        </span>

                                                        {{-- Vendor sebarisnya sendiri, DIPOTONG dengan titik
                                                             tiga kalau kepanjangan. Nama vendor berasal dari
                                                             katalog dan bisa sepanjang apa saja; dibiarkan
                                                             membungkus, satu nama panjang menentukan tinggi
                                                             seluruh barisnya. Lengkapnya tetap terbaca lewat
                                                             title. --}}
                                                        @if ($b['vendor'])
                                                            <span class="rk-vendor" title="{{ $b['vendor'] }}">
                                                                <i class="bi bi-shop"></i>{{ $b['vendor'] }}
                                                            </span>
                                                        @endif
                                                        <span class="dsb-tabel-meta">
                                                            <span>{{ $b['penjelasan'] }}</span>
                                                            {{-- Siapa yang mengisi tagihannya. Saat angkanya
                                                                 dipersoalkan berminggu kemudian, tanpa baris
                                                                 ini tidak ada yang bisa ditanya. --}}
                                                            @if (! empty($b['oleh']))
                                                                <span class="is-ikon" title="Tagihan terakhir disimpan {{ $b['oleh'] }}">
                                                                    {{-- Dirangkai dalam SATU ungkapan, bukan
                                                                         dengan @if: Livewire menyisipkan
                                                                         penanda morph di antara dua keluaran,
                                                                         dan "Berto, 6 Des" jadi terpotong
                                                                         komentar HTML di tengahnya. --}}
                                                                    <i class="bi bi-person"></i>{{ $b['oleh'].(empty($b['diperbarui_teks']) ? '' : ', '.$b['diperbarui_teks']) }}
                                                                </span>
                                                            @endif
                                                        </span>
                                                        {{-- Salinan kolom yang menghilang di layar
                                                             menengah. Kolomnya boleh hilang, isinya
                                                             tidak. --}}
                                                        <span class="dsb-tabel-samar">
                                                            <span>RAB {{ ! empty($b['di_luar_rab']) ? '—' : $b['rab_teks'] }}</span>
                                                        </span>

                                                        {{-- PIC dan catatan: dua isian SENYAP di sel yang
                                                             sama dengan namanya, bukan dua kolom sendiri.

                                                             PIC sebagai kolom menuntut seratus piksel
                                                             tetap — diambil dari kolom nama biaya, satu
                                                             satunya kolom yang isinya panjang — padahal
                                                             sembilan dari sepuluh baris membiarkannya
                                                             kosong. Senyap sampai disentuh karena alasan
                                                             yang sama: dua puluh kotak berbingkai penuh
                                                             membuat tabel terbaca seperti borang. --}}
                                                        <span class="rk-isian-senyap">
                                                            <input type="text" maxlength="120"
                                                                wire:model.blur="pic.{{ $b['biaya_id'] }}" @disabled($terkunci)
                                                                value="{{ $pic[$b['biaya_id']] ?? '' }}"
                                                                class="rk-isian-tipis is-pic"
                                                                placeholder="+ PIC"
                                                                aria-label="PIC untuk {{ $b['nama'] }}">
                                                            <input type="date"
                                                                wire:model.blur="tempo.{{ $b['biaya_id'] }}" @disabled($terkunci)
                                                                value="{{ $tempo[$b['biaya_id']] ?? '' }}"
                                                                class="rk-isian-tipis is-tempo"
                                                                title="Jatuh tempo tagihan"
                                                                aria-label="Jatuh tempo untuk {{ $b['nama'] }}">
                                                            <input type="text" maxlength="500"
                                                                wire:model.blur="catatan.{{ $b['biaya_id'] }}" @disabled($terkunci)
                                                                value="{{ $catatan[$b['biaya_id']] ?? '' }}"
                                                                class="rk-isian-tipis is-catatan"
                                                                placeholder="+ catatan"
                                                                aria-label="Catatan untuk {{ $b['nama'] }}">

                                                            {{-- Dokumen TAGIHANNYA — invoice atau penawaran
                                                                 vendor. Berdiri sebaris dengan PIC dan
                                                                 catatan karena ketiganya satu jenis: hal
                                                                 kecil yang MENERANGKAN barisnya, bukan
                                                                 angka yang dibaca sekilas. Di bawah kotak
                                                                 tagihan ia menambah satu baris sendiri pada
                                                                 kolom yang isinya cuma satu angka. --}}
                                                            <button type="button" wire:click="bukaDokumen({{ $b['biaya_id'] }})" @disabled($terkunci)
                                                                class="rk-dok {{ ($b['dokumen_jumlah'] ?? 0) > 0 ? 'is-ada' : '' }}"
                                                                title="Dokumen tagihan — invoice atau penawaran vendor">
                                                                <i class="bi bi-paperclip"></i>{{ ($b['dokumen_jumlah'] ?? 0) > 0 ? $b['dokumen_jumlah'].' dokumen' : '+ dokumen' }}
                                                            </button>
                                                        </span>
                                                    </div>
                                                </td>

                                                {{-- "Rp 0" dan "tidak berlaku" adalah dua arti yang
                                                     berbeda: yang satu lupa diisi harganya, yang satu
                                                     memang di luar rencana. --}}
                                                <td class="k-sedang" data-judul="RAB">
                                                    <span class="dsb-tabel-angka {{ ! empty($b['di_luar_rab']) ? 'rk-nihil' : '' }}"
                                                        @if (! empty($b['di_luar_rab'])) title="Tak terduga — tidak pernah ada di RAB" @endif>
                                                        {{ ! empty($b['di_luar_rab']) ? '—' : $b['rab_teks'] }}
                                                    </span>
                                                </td>

                                                <td data-judul="Tagihan vendor">
                                                    <div class="orcha-rupiah rk-sel-isian">
                                                        <input type="text" inputmode="numeric"
                                                            wire:model.blur="tagihan.{{ $b['biaya_id'] }}" @disabled($terkunci)
                                                            value="{{ $tagihan[$b['biaya_id']] ?? '' }}"
                                                            class="orcha-uang dsb-isian {{ $this->kotor($b['biaya_id']) ? 'is-kotor' : '' }}"
                                                            placeholder="belum diisi"
                                                            aria-label="Tagihan vendor untuk {{ $b['nama'] }}">
                                                    </div>

                                                </td>

                                                <td data-judul="Dibayar">
                                                    <span class="dsb-tabel-angka rk-kuat">{{ $b['dibayar_teks'] }}</span>
                                                    {{-- "Rp 7.000.000" sendirian tidak berarti apa-apa tanpa
                                                         menoleh ke kolom tagihan. Yang dicari mata bukan
                                                         angkanya melainkan rasionya — dan rasio paling cepat
                                                         dibaca sebagai panjang, bukan sebagai angka. --}}
                                                    @if (($b['tagihan'] ?? null) !== null && $b['tagihan'] > 0)
                                                        <span class="rk-bilah" aria-hidden="true">
                                                            <span class="rk-bilah-isi {{ $b['dibayar'] > $b['tagihan'] ? 'is-lebih' : '' }}"
                                                                style="width: {{ min(100, (int) round($b['dibayar'] / $b['tagihan'] * 100)) }}%"></span>
                                                        </span>
                                                        <span class="dsb-tabel-meta">dari {{ $b['tagihan_teks'] }}</span>
                                                    @endif
                                                </td>

                                                <td data-judul="Keadaan">
                                                    <span class="rk-keadaan">
                                                        {{-- Paling depan, mendahului segalanya: selama
                                                             ketikannya belum tersimpan, semua lencana
                                                             lain di baris ini menggambarkan angka LAMA
                                                             dan akan membantah apa yang terbaca di
                                                             kotaknya. --}}
                                                        @if ($this->kotor($b['biaya_id']))
                                                            <span class="dsb-lencana rk-lencana-kotor" style="--c: var(--dsb-awas)">
                                                                <i class="bi bi-pencil"></i>belum disimpan
                                                            </span>
                                                        @endif

                                                        @if (! $b['sudah_direkap'])
                                                            <span class="dsb-lencana" style="--c: var(--dsb-awas)">
                                                                <i class="bi bi-dash-circle"></i>belum direkap
                                                            </span>
                                                        @elseif ($b['lunas'])
                                                            <span class="dsb-lencana" style="--c: var(--dsb-aman)">
                                                                <i class="bi bi-check2"></i>lunas
                                                            </span>
                                                        @elseif ($b['kurang_bayar'] > 0)
                                                            <span class="dsb-lencana" style="--c: var(--dsb-bahaya)">
                                                                <i class="bi bi-exclamation-triangle"></i>kurang
                                                                {{ 'Rp '.number_format($b['kurang_bayar'], 0, ',', '.') }}
                                                            </span>
                                                        @else
                                                            <span class="dsb-lencana" style="--c: var(--dsb-netral)">
                                                                <i class="bi bi-arrow-counterclockwise"></i>lebih bayar
                                                            </span>
                                                        @endif

                                                        {{-- Hemat bukan KEADAAN baris, melainkan keterangan
                                                             tentang angkanya — dan sebagai lencana sederajat
                                                             ia membuat baris lunas-dan-hemat punya dua
                                                             lencana hijau yang terbaca seperti dua kabar
                                                             berbeda. --}}
                                                        {{-- Jatuh tempo hanya terbit saat masih menuntut
                                                             sesuatu. Orcha mengosongkan sisa_tempo begitu
                                                             tagihannya lunas — tanggal pada tagihan yang
                                                             sudah dibayar bukan peringatan, cuma catatan
                                                             sejarah. --}}
                                                        @if (($b['sisa_tempo'] ?? null) !== null)
                                                            <span class="dsb-lencana"
                                                                style="--c: {{ $b['sisa_tempo'] < 0 ? 'var(--dsb-bahaya)' : ($b['sisa_tempo'] <= 7 ? 'var(--dsb-awas)' : 'var(--dsb-netral)') }}"
                                                                title="Jatuh tempo {{ $b['jatuh_tempo_teks'] }}">
                                                                <i class="bi bi-calendar-event"></i>{{ $b['sisa_tempo'] < 0 ? 'lewat '.abs($b['sisa_tempo']).' hari' : 'tempo '.$b['sisa_tempo'].' hari' }}
                                                            </span>
                                                        @endif

                                                        @if ($b['hemat'] !== null && $b['hemat'] > 0)
                                                            <span class="rk-hemat">
                                                                <i class="bi bi-piggy-bank"></i>hemat
                                                                {{ 'Rp '.number_format($b['hemat'], 0, ',', '.') }}
                                                            </span>
                                                        @endif
                                                    </span>
                                                </td>

                                                <td data-judul="Aksi">
                                                    <span class="dsb-tabel-aksi">
                                                        {{-- Kedua tombol bertulisan dibungkus SATU wadah
                                                             yang tidak bisa dipecah. Sebagai dua anak lepas
                                                             dari wadah yang boleh berganti baris, keduanya
                                                             bertumpuk begitu kolomnya kurang beberapa
                                                             piksel — dan "Bayar" di bawah "Simpan" terbaca
                                                             seperti lanjutannya, bukan sebagai tindakan
                                                             yang lain sama sekali. --}}
                                                        <span class="rk-aksi-utama">
                                                            {{-- "Simpan" tetap bertulisan, tidak jadi ikon
                                                                 centang. Yang mengetik di kotak tagihan harus
                                                                 tahu ketikannya belum tersimpan, dan centang
                                                                 sendirian bisa berarti apa saja. --}}
                                                            <button type="button" wire:click="simpanTagihan({{ $b['biaya_id'] }})" @disabled($terkunci)
                                                                wire:loading.attr="disabled" wire:target="simpanTagihan({{ $b['biaya_id'] }})"
                                                                class="dsb-tombol is-kecil {{ $this->kotor($b['biaya_id']) ? 'is-utama' : 'is-lembut' }}">
                                                                <i class="bi bi-check2"></i><span>Simpan</span>
                                                            </button>
                                                            <button type="button" wire:click="bukaBayar({{ $b['biaya_id'] }})" @disabled($terkunci)
                                                                class="dsb-tombol is-kecil rk-btn-bayar" title="Catat pembayaran">
                                                                <i class="bi bi-plus-lg"></i><span>Bayar</span>
                                                            </button>
                                                        </span>

                                                        {{-- Hanya baris di luar RAB yang boleh dihapus dari
                                                             sini. Baris RAB yang sebenarnya dibuang di layar
                                                             penyusun — menghapusnya dari rekap berarti
                                                             mengubah penawaran dari tempat yang tidak
                                                             memperlihatkan akibatnya. --}}
                                                        @if (! empty($b['di_luar_rab']))
                                                            <button type="button" wire:click="bukaUbahLuar({{ $b['biaya_id'] }})" @disabled($terkunci)
                                                                class="dsb-tabel-btn" title="Ubah pengeluaran ini">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                            <button type="button"
                                                                class="dsb-tabel-btn is-bahaya pcek-konfirmasi" @disabled($terkunci)
                                                                data-action="hapusLuar" data-arg="{{ $b['biaya_id'] }}"
                                                                data-title="Hapus pengeluaran ini?"
                                                                data-text="{{ $b['nama'] }} — {{ $b['tagihan_teks'] ?? 'Rp 0' }}. Pembayaran yang sudah dicatat ikut terhapus; berkas buktinya tetap tersimpan di arsip."
                                                                data-confirm="Hapus" data-icon="warning" title="Hapus pengeluaran">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        @endif
                                                    </span>
                                                </td>
                                            </tr>

                                            {{-- Pembayaran & panel "catat pembayaran" berdiri di
                                                 baris selebar tabel, bukan dijejalkan ke dalam sel:
                                                 isinya punya lebarnya sendiri dan akan meremas
                                                 seluruh kolom kalau dipaksa masuk satu kolom. --}}
                                            {{-- "0 <", bukan tanda lebih-dari. Pemindai penanda morph
                                                 Livewire membaca teks sesudah direktif sampai "<"
                                                 berikutnya; tanda lebih-dari di situ membuatnya
                                                 melewatkan penanda PEMBUKA sementara penutupnya tetap
                                                 dipasang. Halamannya tetap tergambar dengan penanda
                                                 timpang; yang rusak pembaruan Livewire sesudahnya. --}}
                                            @if (0 < count($b['bayar']))
                                                <tr class="rk-subbaris" wire:key="rks-{{ $b['biaya_id'] }}">
                                                    <td colspan="6">
                                    {{-- Pembayaran yang sudah tercatat --}}
                                    @if (0 < count($b['bayar']))
                                        <div class="rk-bayar-daftar">
                                            @foreach ($b['bayar'] as $p)
                                                <div class="rk-bayar {{ $p['arah'] < 0 ? 'is-kembali' : '' }}"
                                                    wire:key="rkb-{{ $p['id'] }}">
                                                    <span class="rk-bayar-jenis">{{ $p['jenis_label'] }}</span>
                                                    <span class="rk-bayar-nominal">
                                                        {{ $p['arah'] < 0 ? '− ' : '' }}{{ $p['nominal_teks'] }}
                                                    </span>
                                                    <span class="dsb-tabel-meta">{{ $p['tanggal_teks'] ?? '—' }}</span>
                                                    <span class="dsb-tabel-meta">{{ $p['oleh'] ?? '' }}</span>

                                                    {{-- Lembar buktinya bisa lebih dari satu, dan
                                                         digambar sebagai PRATINJAU, bukan tautan
                                                         bertulis.

                                                         Yang dicari orang saat membuka rekap bukan
                                                         "adakah buktinya" melainkan "bukti yang mana" —
                                                         dan pertanyaan itu dijawab gambarnya sendiri
                                                         dalam sekejap, sementara deret tautan bertulis
                                                         sama semua dan harus dibuka satu per satu. --}}
                                                    {{-- Daftar lembar dirakit SEKALI untuk pembayaran ini,
                                                         lalu dibawa utuh oleh tiap ubin. Kaca pembesarnya
                                                         jadi bisa pindah lembar tanpa ditutup dulu — lima
                                                         lembar yang harus dibuka-tutup lima kali adalah
                                                         lima lembar yang tidak pernah dibandingkan.

                                                         @php sebaris, bukan blok: berkas ini dijaga
                                                         BladePhpSebarisTest, dan blok @php di sini
                                                         membuat seluruh layar menggantung sampai 500. --}}
                                                    @php($lembarKaca = array_merge(
                                                        $p['bukti'] ? [[
                                                            'src' => $p['bukti'],
                                                            'unduh' => $p['bukti_unduh'] ?? $p['bukti'],
                                                            'jenis' => $p['bukti_jenis'] ?? 'gambar',
                                                            'judul' => $p['jenis_label'].' '.$p['nominal_teks'].' · lembar 1',
                                                        ]] : [],
                                                        collect($p['bukti_lain'] ?? [])->map(fn ($lb) => [
                                                            'src' => $lb['tautan'],
                                                            'unduh' => $lb['unduh'] ?? $lb['tautan'],
                                                            'jenis' => $lb['jenis'] ?? 'gambar',
                                                            'judul' => $p['jenis_label'].' '.$p['nominal_teks'].' · lembar '.$lb['urutan'],
                                                        ])->all(),
                                                    ))
                                                    <span @class(['rk-lembar', 'is-hampa' => ! $p['bukti'], 'is-jamak' => count($p['bukti_lain'] ?? [])])>
                                                        @if ($p['bukti'])
                                                            {{-- Berkunci: tanpa itu morf Livewire boleh
                                                                 memasangkan ubin baris ini dengan ubin
                                                                 baris lain, dan yang berpindah bukan cuma
                                                                 gambarnya melainkan atribut-atributnya. --}}
                                                            <button type="button" class="rk-ubin"
                                                                wire:key="rku-{{ $p['id'] }}"
                                                                title="Lembar 1 dari {{ $p['bukti_jumlah'] ?? 1 }} — klik untuk memperbesar"
                                                                {{-- window.dispatchEvent, BUKAN $dispatch.

                                                                     Di dalam komponen Livewire 3, $dispatch
                                                                     adalah sihir Livewire — ia mengirim
                                                                     peristiwa ke komponen, bukan peristiwa DOM
                                                                     yang bisa ditangkap x-on:...window di
                                                                     bawah. Tombolnya akan diam tanpa satu pun
                                                                     galat. --}}
                                                                data-jenis="{{ $p['bukti_jenis'] ?? 'gambar' }}"
                                                                x-on:click="window.dispatchEvent(new CustomEvent('rk-lihat', {
                                                                    detail: { lembar: @js($lembarKaca), i: 0 },
                                                                }))">
                                                                {{-- PDF digambar sebagai ubin dokumen.
                                                                     <img> yang menunjuk PDF cuma
                                                                     menghasilkan ikon gambar rusak, dan
                                                                     deret bukti jadi terlihat seperti
                                                                     berkasnya hilang. --}}
                                                                @if (($p['bukti_jenis'] ?? 'gambar') === 'pdf')
                                                                    <span class="rk-ubin-pdf"><i class="bi bi-filetype-pdf"></i></span>
                                                                @else
                                                                    {{-- lazy: layar rekap bisa memuat puluhan
                                                                         lembar sekaligus, dan semuanya gambar
                                                                         1920px. Ubinnya terlihat, jadi tidak
                                                                         kena jebakan lazy di display:none. --}}
                                                                    <img src="{{ $p['bukti'] }}" alt="Lembar 1" loading="lazy" width="46" height="46">
                                                                @endif
                                                                {{-- Lapis kaca pembesar: satu-satunya petunjuk bahwa
                                                                     ubinnya BISA diklik. Tanpa itu ia terbaca sebagai
                                                                     hiasan, dan tidak ada yang mencoba menekannya. --}}
                                                                <span class="rk-ubin-kaca"><i class="bi bi-zoom-in"></i></span>
                                                                <span class="rk-ubin-no">1</span>
                                                            </button>
                                                        @else
                                                            <span class="rk-bukti is-kosong">
                                                                <i class="bi bi-paperclip"></i>belum ada bukti
                                                            </span>
                                                        @endif

                                                        @foreach ($p['bukti_lain'] ?? [] as $lb)
                                                            <span class="rk-ubin-bingkai"
                                                                wire:key="rkl-{{ $p['id'] }}-{{ $lb['urutan'] }}">
                                                                <button type="button" class="rk-ubin"
                                                                    title="Lembar ke-{{ $lb['urutan'] }} — klik untuk memperbesar"
                                                                    data-jenis="{{ $lb['jenis'] ?? 'gambar' }}"
                                                                    x-on:click="window.dispatchEvent(new CustomEvent('rk-lihat', {
                                                                        detail: { lembar: @js($lembarKaca), i: {{ $loop->index + ($p['bukti'] ? 1 : 0) }} },
                                                                    }))">
                                                                    @if (($lb['jenis'] ?? 'gambar') === 'pdf')
                                                                        <span class="rk-ubin-pdf"><i class="bi bi-filetype-pdf"></i></span>
                                                                    @else
                                                                        <img src="{{ $lb['tautan'] }}"
                                                                            alt="Lembar {{ $lb['urutan'] }}" loading="lazy" width="46" height="46">
                                                                    @endif
                                                                    <span class="rk-ubin-kaca"><i class="bi bi-zoom-in"></i></span>
                                                                    <span class="rk-ubin-no">{{ $lb['urutan'] }}</span>
                                                                </button>
                                                                {{-- Melepas lembar TIDAK menghapus berkasnya dari
                                                                     cakram — ia pindah ke arsip. Kalimat itu ikut
                                                                     di kotak konfirmasinya, karena yang menekan
                                                                     tombol ini sedang memegang catatan uang. --}}
                                                                <button type="button" class="rk-ubin-lepas pcek-konfirmasi" @disabled($terkunci)
                                                                    data-action="lepasLampiran" data-arg="{{ $p['id'] }}"
                                                                    data-arg2="{{ $lb['jalur'] }}"
                                                                    data-title="Lepas lembar ke-{{ $lb['urutan'] }}?"
                                                                    data-text="Berkasnya tetap tersimpan di arsip, hanya tidak lagi tampil di sini."
                                                                    data-confirm="Lepas" data-icon="question"
                                                                    title="Lepas lembar ke-{{ $lb['urutan'] }}">
                                                                    <i class="bi bi-x-lg"></i>
                                                                </button>
                                                            </span>
                                                        @endforeach

                                                        @if ($p['bukti_diganti'] > 0)
                                                            <span class="rk-diganti"
                                                                title="Lembar utamanya pernah diganti {{ $p['bukti_diganti'] }} kali; yang lama tersimpan di arsip">
                                                                diganti {{ $p['bukti_diganti'] }}×
                                                            </span>
                                                        @endif
                                                    </span>

                                                    <div class="rk-bayar-aksi">
                                                        {{-- Memperbaiki angka dan mengganti lembar bukti
                                                             dipisah jadi dua tombol, karena artinya
                                                             berbeda. Dulu satu-satunya cara membetulkan
                                                             satu digit adalah MENGHAPUS pembayarannya —
                                                             dan buktinya ikut lepas, jadi semua
                                                             kwitansinya harus diunggah ulang. Yang
                                                             terjadi: angkanya dibiarkan salah. --}}
                                                        {{-- dsb-tabel-btn, BUKAN dsb-tombol is-kecil: tombol
                                                             ikon tanpa tulisan memakai bantalan tombol
                                                             bertulisan jadi kotak 44px, dan tiga kotak
                                                             sebesar itu di baris pembayaran berteriak lebih
                                                             keras daripada nominalnya sendiri. Ukurannya
                                                             disamakan dengan tombol di kartu Pemasukan
                                                             lain. --}}
                                                        <button type="button" wire:click="bukaUbahBayar({{ $p['id'] }})" @disabled($terkunci)
                                                            class="dsb-tabel-btn" title="Perbaiki nominal / tanggal">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <button type="button" wire:click="bukaGanti({{ $p['id'] }})" @disabled($terkunci)
                                                            class="dsb-tabel-btn"
                                                            title="{{ $p['bukti'] ? 'Ganti bukti' : 'Unggah bukti' }}">
                                                            <i class="bi bi-upload"></i>
                                                        </button>
                                                        <button type="button" class="dsb-tabel-btn is-bahaya pcek-konfirmasi" @disabled($terkunci)
                                                            data-action="hapusBayar" data-arg="{{ $p['id'] }}"
                                                            data-title="Hapus pembayaran ini?"
                                                            data-text="{{ $p['jenis_label'] }} {{ $p['nominal_teks'] }}. Berkas buktinya tetap tersimpan di arsip."
                                                            data-confirm="Hapus" data-icon="warning" title="Hapus">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </div>

                                                    {{-- Catatan pembayaran: DIKETIK, dikirim, disimpan Orcha —
                                                         lalu tidak pernah digambar lagi. Kotaknya ada di panel
                                                         "Bayar" di bawah, jadi yang mengisinya yakin catatannya
                                                         tersimpan; yang membuka rekap sebulan kemudian tidak
                                                         pernah tahu ia ada. Justru di situ gunanya: "transfer
                                                         dari rekening pribadi, diganti kantor" adalah kalimat
                                                         yang dicari saat uangnya dipersoalkan. --}}
                                                    @if (! empty($p['catatan']))
                                                        <span class="rk-bayar-catatan">
                                                            <i class="bi bi-chat-left-text"></i>{{ $p['catatan'] }}
                                                        </span>
                                                    @endif

                                                    {{-- DUA tindakan, dan labelnya sengaja tidak
                                                         sama-sama "unggah".

                                                         Menambah lembar membiarkan yang sudah ada tetap
                                                         tampil; mengganti lembar utama mengarsipkannya —
                                                         berkasnya aman, tetapi hilang dari layar. Selama
                                                         yang tersedia cuma tombol ganti, orang
                                                         memakainya untuk menambah, dan lembar
                                                         pertamanya hilang tanpa ada yang terasa
                                                         salah. --}}

                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Panel tambah pembayaran --}}
                                                    </td>
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>

                                    {{-- Kaki tabel menjumlahkan kolomnya sendiri. Dua puluh angka
                                         tanpa jumlah di bawahnya memaksa orang menjumlahkannya di
                                         kepala untuk mencocokkannya dengan kartu di atas. --}}
                                    <tfoot>
                                        <tr>
                                            <td data-judul="Total">Total {{ count($baris) }} baris</td>
                                            <td class="k-sedang" data-judul="RAB">
                                                <span class="dsb-tabel-angka">{{ 'Rp '.number_format($rekap['rab_total'] ?? 0, 0, ',', '.') }}</span>
                                            </td>
                                            <td data-judul="Tagihan vendor">
                                                <span class="dsb-tabel-angka">{{ 'Rp '.number_format($rekap['tagihan_total'] ?? 0, 0, ',', '.') }}</span>
                                            </td>
                                            <td data-judul="Dibayar">
                                                <span class="dsb-tabel-angka">{{ 'Rp '.number_format($rekap['dibayar_total'] ?? 0, 0, ',', '.') }}</span>
                                            </td>
                                            <td class="is-kosong"></td>
                                            <td class="is-kosong"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- ================== PEMASUKAN LAIN ==================

             Fee booking, komisi resto, cashback vendor. Uang yang MASUK
             karena trip ini berjalan — satu-satunya angka di layar ini yang
             arahnya ke dalam, jadi ia berdiri di bagiannya sendiri dan tidak
             pernah bercampur dengan tabel biaya. --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kepala rk-kepala" style="--c: #15803d">
                    <span class="dsb-kepala-ikon"><i class="bi bi-arrow-down-left-circle"></i></span>
                    <div class="dsb-kepala-teks">
                        <span class="dsb-kicker">Rekap</span>
                        <h2 class="dsb-judul">Pemasukan lain</h2>
                        <div class="dsb-chip-deret">
                            @if ($masukTotal > 0)
                                <span class="dsb-chip" style="--c: var(--dsb-aman)">
                                    <i class="bi bi-plus-circle"></i>{{ 'Rp '.number_format($masukTotal, 0, ',', '.') }}
                                </span>
                            @endif
                            <span class="dsb-chip is-samar">Fee, komisi, cashback — menaikkan untung nyata</span>
                        </div>
                    </div>

                    <span class="rk-kepala-aksi">
                        <button type="button" wire:click="bukaJendelaMasuk" @disabled($terkunci)
                            class="dsb-tombol is-lembut" style="--ikon: #15803d">
                            <i class="bi bi-plus-circle"></i><span>Catat pemasukan</span>
                        </button>
                    </span>
                </div>

                <div class="dsb-kartu k-12">
                    @if (count($pemasukan) === 0)
                        <div class="dsb-kartu-isi">
                            {{-- Keadaan kosong yang MENJELASKAN, bukan cuma
                                 bilang kosong: jalur ini baru, dan yang membuka
                                 layar ini belum tentu tahu bahwa fee vendor
                                 punya tempatnya sendiri sekarang. --}}
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-arrow-down-left-circle"></i></span>
                                <p class="dsb-kosong-judul">Belum ada pemasukan lain</p>
                                <p class="dsb-kosong-ket">
                                    Fee booking, komisi resto, cashback vendor — uang yang masuk karena
                                    trip ini berjalan. Dicatat di sini, bukan dengan menurunkan tagihan
                                    vendornya: invoice tetap tercatat apa adanya.
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="dsb-kartu-isi rk-tabel-isi">
                            <div class="dsb-tabel-bungkus">
                                <table class="dsb-tabel rk-masuk-tabel">
                                    <thead>
                                        <tr>
                                            <th>Pemasukan</th>
                                            <th>Nominal</th>
                                            <th>Bukti terima</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($pemasukan as $m)
                                            <tr wire:key="rkm-{{ $m['id'] }}">
                                                <td data-judul="Pemasukan">
                                                    <div class="dsb-tabel-teks">
                                                        <span class="dsb-tabel-judul">{{ $m['nama'] }}</span>
                                                        <span class="dsb-tabel-meta">
                                                            @if ($m['vendor'])
                                                                <span><i class="bi bi-shop"></i>{{ $m['vendor'] }}</span>
                                                            @endif
                                                            <span>{{ $m['tanggal_teks'] ?? '—' }}</span>
                                                            @if (! empty($m['oleh']))
                                                                <span class="is-ikon"><i class="bi bi-person"></i>{{ $m['oleh'] }}</span>
                                                            @endif
                                                        </span>
                                                        @if (! empty($m['catatan']))
                                                            <span class="rk-masuk-catatan">
                                                                <i class="bi bi-chat-left-text"></i>{{ $m['catatan'] }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td data-judul="Nominal">
                                                    <span class="dsb-tabel-angka rk-masuk-nilai">+ {{ $m['nominal_teks'] }}</span>
                                                </td>
                                                <td data-judul="Bukti terima">
                                                    @php($lembarMasuk = array_merge(
                                                        $m['bukti'] ? [[
                                                            'src' => $m['bukti'],
                                                            'unduh' => $m['bukti_unduh'] ?? $m['bukti'],
                                                            'jenis' => $m['bukti_jenis'] ?? 'gambar',
                                                            'judul' => $m['nama'].' · lembar 1',
                                                        ]] : [],
                                                        collect($m['bukti_lain'] ?? [])->map(fn ($lb) => [
                                                            'src' => $lb['tautan'],
                                                            'unduh' => $lb['unduh'] ?? $lb['tautan'],
                                                            'jenis' => $lb['jenis'] ?? 'gambar',
                                                            'judul' => $m['nama'].' · lembar '.$lb['urutan'],
                                                        ])->all(),
                                                    ))
                                                    <span @class(['rk-lembar', 'is-hampa' => ! $m['bukti'], 'is-jamak' => count($m['bukti_lain'] ?? [])])>
                                                        @if ($m['bukti'])
                                                            <button type="button" class="rk-ubin"
                                                                wire:key="rkmu-{{ $m['id'] }}"
                                                                data-jenis="{{ $m['bukti_jenis'] ?? 'gambar' }}"
                                                                title="Lembar 1 dari {{ $m['bukti_jumlah'] ?? 1 }}"
                                                                x-on:click="window.dispatchEvent(new CustomEvent('rk-lihat', {
                                                                    detail: { lembar: @js($lembarMasuk), i: 0 },
                                                                }))">
                                                                @if (($m['bukti_jenis'] ?? 'gambar') === 'pdf')
                                                                    <span class="rk-ubin-pdf"><i class="bi bi-filetype-pdf"></i></span>
                                                                @else
                                                                    <img src="{{ $m['bukti'] }}" alt="Lembar 1" loading="lazy" width="46" height="46">
                                                                @endif
                                                                <span class="rk-ubin-kaca"><i class="bi bi-zoom-in"></i></span>
                                                                <span class="rk-ubin-no">1</span>
                                                            </button>
                                                        @else
                                                            <span class="rk-bukti is-kosong">
                                                                <i class="bi bi-paperclip"></i>belum ada bukti
                                                            </span>
                                                        @endif

                                                        @foreach ($m['bukti_lain'] ?? [] as $lb)
                                                            <span class="rk-ubin-bingkai"
                                                                wire:key="rkml-{{ $m['id'] }}-{{ $lb['urutan'] }}">
                                                                <button type="button" class="rk-ubin"
                                                                    data-jenis="{{ $lb['jenis'] ?? 'gambar' }}"
                                                                    title="Lembar ke-{{ $lb['urutan'] }}"
                                                                    x-on:click="window.dispatchEvent(new CustomEvent('rk-lihat', {
                                                                        detail: { lembar: @js($lembarMasuk), i: {{ $loop->index + ($m['bukti'] ? 1 : 0) }} },
                                                                    }))">
                                                                    @if (($lb['jenis'] ?? 'gambar') === 'pdf')
                                                                        <span class="rk-ubin-pdf"><i class="bi bi-filetype-pdf"></i></span>
                                                                    @else
                                                                        <img src="{{ $lb['tautan'] }}"
                                                                            alt="Lembar {{ $lb['urutan'] }}" loading="lazy" width="46" height="46">
                                                                    @endif
                                                                    <span class="rk-ubin-kaca"><i class="bi bi-zoom-in"></i></span>
                                                                    <span class="rk-ubin-no">{{ $lb['urutan'] }}</span>
                                                                </button>
                                                                <button type="button" class="rk-ubin-lepas pcek-konfirmasi" @disabled($terkunci)
                                                                    data-action="lepasLembarMasuk" data-arg="{{ $m['id'] }}"
                                                                    data-arg2="{{ $lb['jalur'] }}"
                                                                    data-title="Lepas lembar ke-{{ $lb['urutan'] }}?"
                                                                    data-text="Berkasnya tetap tersimpan di arsip, hanya tidak lagi tampil di sini."
                                                                    data-confirm="Lepas" data-icon="question"
                                                                    title="Lepas lembar ke-{{ $lb['urutan'] }}">
                                                                    <i class="bi bi-x-lg"></i>
                                                                </button>
                                                            </span>
                                                        @endforeach
                                                    </span>
                                                </td>
                                                <td data-judul="Aksi">
                                                    <span class="dsb-tabel-aksi">
                                                        <button type="button" wire:click="bukaUbahMasuk({{ $m['id'] }})" @disabled($terkunci)
                                                            class="dsb-tabel-btn" title="Ubah pemasukan ini">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <button type="button"
                                                            class="dsb-tabel-btn is-bahaya pcek-konfirmasi" @disabled($terkunci)
                                                            data-action="hapusMasuk" data-arg="{{ $m['id'] }}"
                                                            data-title="Hapus pemasukan ini?"
                                                            data-text="{{ $m['nama'] }} — {{ $m['nominal_teks'] }}. Berkas buktinya tetap tersimpan di arsip."
                                                            data-confirm="Hapus" data-icon="warning" title="Hapus pemasukan">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td data-judul="Total">Total {{ count($pemasukan) }} pemasukan</td>
                                            <td data-judul="Nominal">
                                                <span class="dsb-tabel-angka rk-masuk-nilai">+ {{ 'Rp '.number_format($masukTotal, 0, ',', '.') }}</span>
                                            </td>
                                            <td class="is-kosong"></td>
                                            <td class="is-kosong"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- ================== PER VENDOR ==================

             Per kategori menjawab "uangnya habis ke mana" — pertanyaan
             laporan. Pertanyaan hariannya lain sama sekali: "siapa yang
             belum dilunasi, dan berapa". Vendor yang sama bisa muncul di
             dua kategori (bus dan tambahan armada), jadi selama rekapnya
             cuma per kategori, utang ke satu orang tidak pernah berdiri
             sebagai satu angka. --}}
        @if (! empty($rekap['per_vendor']))
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kepala rk-kepala" style="--c: #b45309">
                        <span class="dsb-kepala-ikon"><i class="bi bi-shop"></i></span>
                        <div class="dsb-kepala-teks">
                            <span class="dsb-kicker">Rekap</span>
                            <h2 class="dsb-judul">Per vendor</h2>
                            <div class="dsb-chip-deret">
                                <span class="dsb-chip is-samar">Diurutkan dari utang terbesar, bukan abjad</span>
                            </div>
                        </div>
                    </div>

                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-isi rk-tabel-isi">
                            <div class="dsb-tabel-bungkus">
                                <table class="dsb-tabel">
                                    <thead>
                                        <tr>
                                            <th>Vendor</th>
                                            <th>Tagihan</th>
                                            <th>Dibayar</th>
                                            <th>Masih kurang</th>
                                            <th>Keadaan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rekap['per_vendor'] as $v)
                                            <tr wire:key="rkv-{{ $loop->index }}">
                                                <td data-judul="Vendor">
                                                    <div class="dsb-tabel-teks">
                                                        <span class="dsb-tabel-judul">{{ $v['label'] }}</span>
                                                        <span class="dsb-tabel-meta">
                                                            <span>{{ $v['jumlah_baris'] }} baris</span>
                                                            @if ($v['kontak'])
                                                                <span><i class="bi bi-telephone"></i>{{ $v['kontak'] }}</span>
                                                            @endif
                                                            @if ($v['belum_direkap'] > 0)
                                                                <span>{{ $v['belum_direkap'] }} belum direkap</span>
                                                            @endif
                                                        </span>
                                                    </div>
                                                </td>
                                                <td data-judul="Tagihan">
                                                    <span class="dsb-tabel-angka">{{ $v['tagihan_teks'] }}</span>
                                                </td>
                                                <td data-judul="Dibayar">
                                                    <span class="dsb-tabel-angka">{{ $v['dibayar_teks'] }}</span>
                                                </td>
                                                <td data-judul="Masih kurang">
                                                    <span class="dsb-tabel-angka rk-kuat">
                                                        {{ $v['kurang_bayar'] === 0 ? '—' : $v['kurang_bayar_teks'] }}
                                                    </span>
                                                </td>
                                                <td data-judul="Keadaan">
                                                    @if ($v['lunas'])
                                                        <span class="dsb-lencana" style="--c: var(--dsb-aman)">
                                                            <i class="bi bi-check2"></i>lunas
                                                        </span>
                                                    @elseif ($v['kurang_bayar'] > 0)
                                                        <span class="dsb-lencana" style="--c: var(--dsb-bahaya)">
                                                            <i class="bi bi-exclamation-triangle"></i>belum lunas
                                                        </span>
                                                    @else
                                                        <span class="dsb-lencana" style="--c: var(--dsb-netral)">
                                                            <i class="bi bi-arrow-counterclockwise"></i>lebih bayar
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== PER KATEGORI ================== --}}
        @if (! empty($rekap['per_kategori']))
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kepala rk-kepala" style="--c: #2563eb">
                        <span class="dsb-kepala-ikon"><i class="bi bi-diagram-3"></i></span>
                        <div class="dsb-kepala-teks">
                            <span class="dsb-kicker">Rekap</span>
                            <h2 class="dsb-judul">Per kategori</h2>
                            <div class="dsb-chip-deret">
                                <span class="dsb-chip is-samar">Dari mana hemat atau selisihnya datang</span>
                            </div>
                        </div>
                    </div>

                    <div class="dsb-kartu k-12">
                        <div class="dsb-tabel-bungkus">
                            <table class="dsb-tabel">
                                <thead>
                                    <tr>
                                        <th>Kategori</th>
                                        <th>RAB</th>
                                        <th>Tagihan</th>
                                        <th>Dibayar</th>
                                        <th>Selisih</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rekap['per_kategori'] as $k)
                                        <tr wire:key="rkk-{{ $k['kategori'] }}">
                                            <td data-judul="Kategori">
                                                <span class="dsb-tabel-judul">{{ $k['label'] }}</span>
                                                @if ($k['belum_direkap'] > 0)
                                                    <span class="dsb-tabel-meta">{{ $k['belum_direkap'] }} belum direkap</span>
                                                @endif
                                                {{-- Tanpa baris ini, "RAB Rp 0 → tagihan Rp 350.000 →
                                                     selisih MERAH" terbaca sebagai vendor menagih di
                                                     atas kesepakatan. RAB-nya nol karena memang tidak
                                                     pernah direncanakan. --}}
                                                @if (! empty($k['di_luar_rab']))
                                                    <span class="dsb-tabel-meta rk-meta-luar">
                                                        {{ $k['di_luar_rab'] }} baris di luar RAB
                                                    </span>
                                                @endif
                                            </td>
                                            <td data-judul="RAB"><span class="dsb-tabel-meta">{{ $k['rab_teks'] }}</span></td>
                                            <td data-judul="Tagihan"><span class="dsb-tabel-meta">{{ $k['tagihan_teks'] }}</span></td>
                                            <td data-judul="Dibayar"><span class="dsb-tabel-meta">{{ $k['dibayar_teks'] }}</span></td>
                                            <td data-judul="Selisih">
                                                @if ($k['hemat'] > 0)
                                                    <span class="dsb-lencana" style="--c: var(--dsb-aman)">
                                                        <i class="bi bi-arrow-down"></i>{{ 'Rp '.number_format($k['hemat'], 0, ',', '.') }}
                                                    </span>
                                                @elseif ($k['hemat'] < 0)
                                                    <span class="dsb-lencana" style="--c: var(--dsb-bahaya)">
                                                        <i class="bi bi-arrow-up"></i>{{ 'Rp '.number_format(abs($k['hemat']), 0, ',', '.') }}
                                                    </span>
                                                @else
                                                    <span class="dsb-tabel-meta">—</span>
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
    </div>


    {{-- ================== JENDELA: PENGELUARAN DI LUAR RAB ==================

         Ditaruh di akar komponen, bukan di dalam .dsb-kartu: kartunya
         ber-overflow hidden, dan jendela yang lahir di dalamnya ikut
         terpotong begitu ada leluhur yang membuat blok penampung. --}}
    @if ($bukaLuar)
        <div class="ts-modal-back" wire:click="tutupJendelaLuar"></div>
        <div class="ts-modal">
            <form class="ts-modal-card dsb is-datar" role="dialog" aria-modal="true"
                aria-label="Catat pengeluaran di luar RAB"
                wire:submit="simpanLuar"
                x-on:keydown.escape.window="$wire.tutupJendelaLuar()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #b45309">
                        <i class="bi bi-exclamation-diamond"></i>
                    </span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">
                            {{ $luarUbahId ? 'Perbaiki pengeluaran di luar RAB' : 'Pengeluaran di luar RAB' }}
                        </h5>
                        <span class="dsb-kartu-sub">
                            @if ($luarUbahId)
                                Nama, kategori, dan nominalnya. Pembayaran yang sudah tercatat
                                tidak ikut berubah — ia punya barisnya sendiri.
                            @else
                                Yang tak terduga di jalan — ban bocor, parkir dadakan, denda,
                                tip porter. Tidak menyentuh penawaran pelanggan.
                            @endif
                        </span>
                    </span>
                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupJendelaLuar" title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi rk-jendela-isi">
                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-jl-nama">
                            Pengeluarannya apa <span class="dsb-wajib">*</span>
                        </label>
                        <input id="rk-jl-nama" type="text" maxlength="150" wire:model="luar.nama"
                            class="dsb-isian @error('luar.nama') is-galat @enderror"
                            placeholder="Ban bocor di Sapuangin">
                        @error('luar.nama')<span class="dsb-galat">{{ $message }}</span>@enderror
                    </div>

                    <div class="rk-jendela-rak">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-jl-nominal">
                                Nominal <span class="dsb-wajib">*</span>
                            </label>
                            <div class="orcha-rupiah">
                                <input id="rk-jl-nominal" type="text" inputmode="numeric"
                                    wire:model.blur="luar.nominal" data-uang
                                    class="orcha-uang dsb-isian @error('luar.nominal') is-galat @enderror"
                                    placeholder="350.000">
                            </div>
                            @error('luar.nominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-jl-kategori">Masuk kelompok</label>
                            <select id="rk-jl-kategori" wire:model="luar.kategori" class="dsb-isian">
                                @foreach ($kategori as $kunci => $label)
                                    <option value="{{ $kunci }}" @selected((string) ($this->luar['kategori'] ?? '') === (string) $kunci)>{{ $label }}</option>
                                @endforeach
                            </select>
                            {{-- Daftarnya memang tertutup, dan itu disengaja: kelompok yang
                                 sama dipakai RAB, Master Harga, dan rekap per kategori, jadi
                                 kelompok karangan sendiri membuat tiga layar itu berhenti
                                 bisa dijumlahkan. "Lain-lain" adalah pintunya — yang
                                 menjelaskan apa persisnya adalah nama di atas. --}}
                            <span class="dsb-label-ket">Tidak ada yang cocok? Pilih Lain-lain.</span>
                        </div>
                    </div>

                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-jl-pic">PIC</label>
                        <input id="rk-jl-pic" type="text" maxlength="120" wire:model="luar.pic"
                            class="dsb-isian" placeholder="siapa yang mengeluarkan uangnya">
                    </div>

                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-jl-catatan">Catatan</label>
                        <input id="rk-jl-catatan" type="text" maxlength="500" wire:model="luar.catatan"
                            class="dsb-isian @error('luar.catatan') is-galat @enderror"
                            placeholder="mis. dibayar tunai Pak Dul, nota ada">
                        @error('luar.catatan')<span class="dsb-galat">{{ $message }}</span>@enderror
                    </div>

                    {{-- ===== Uangnya sudah keluar belum =====

                         Dimulai dari "sudah", bukan "belum". Pengeluaran tak
                         terduga hampir selalu sudah dibayar saat dicatat —
                         sering tunai, sering dari kantong orang. Dimulai dari
                         "belum", barisnya menggantung sebagai kurang bayar
                         pada uang yang sebenarnya lunas di tempat.

                         @checked ditulis sendiri: wire:model pada kotak
                         centang hanya menyalin DOM ke properti saat ditekan,
                         tidak pernah menggambar balik keadaannya. --}}
                    {{-- Bagian pembayaran TIDAK terbit saat memperbaiki baris.
                         Pembayaran punya barisnya sendiri yang bisa diperbaiki di
                         tempatnya; membiarkannya di sini membuat "namanya salah ketik"
                         diam-diam juga mencatat pembayaran kedua untuk uang yang cuma
                         keluar sekali. --}}
                    <div class="rk-jluar-bayar" @if ($luarUbahId) hidden @endif>
                        <label class="rk-jluar-centang">
                            <input type="checkbox" wire:model.live="luarSudahBayar" @checked($luarSudahBayar)>
                            <span>
                                <strong>Uangnya sudah dibayar</strong>
                                <span class="dsb-kartu-sub">Lepas centangnya kalau masih berupa tagihan yang belum dilunasi.</span>
                            </span>
                        </label>

                        @if ($luarSudahBayar)
                            <div class="rk-jendela-rak">
                                <div class="dsb-medan">
                                    <label class="dsb-label" for="rk-jl-jenis">Jenis pembayaran</label>
                                    <select id="rk-jl-jenis" wire:model.live="luar.bayar_jenis" class="dsb-isian">
                                        {{-- Refund tidak termasuk: uang yang baru saja keluar
                                             tidak bisa sekaligus kembali. Kalau vendornya
                                             mengembalikan sebagian, itu peristiwa kedua —
                                             dicatat lewat tombol bayar di barisnya. --}}
                                        @foreach ($jenisBayar as $kunci => $label)
                                            @if ($kunci !== 'refund')
                                                <option value="{{ $kunci }}" @selected((string) ($this->luar['bayar_jenis'] ?? '') === (string) $kunci)>{{ $label }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                                <div class="dsb-medan">
                                    <label class="dsb-label" for="rk-jl-tanggal">Tanggal bayar</label>
                                    <input id="rk-jl-tanggal" type="date" wire:model="luar.bayar_tanggal"
                                        class="dsb-isian @error('luar.bayar_tanggal') is-galat @enderror">
                                    @error('luar.bayar_tanggal')<span class="dsb-galat">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            {{-- Pelunasan tidak punya kotak nominal sendiri: artinya
                                 SELURUH pengeluarannya. Kotak kedua berisi angka yang
                                 sama dengan kotak di atasnya cuma menambah satu tempat
                                 untuk salah ketik — dan salah ketiknya tidak kelihatan:
                                 barisnya tetap wajar, cuma kurang bayar seratus ribu
                                 entah dari mana. --}}
                            @if ($luar['bayar_jenis'] !== 'pelunasan')
                                <div class="dsb-medan">
                                    <label class="dsb-label" for="rk-jl-dibayar">
                                        Baru dibayar <span class="dsb-wajib">*</span>
                                    </label>
                                    <div class="orcha-rupiah">
                                        <input id="rk-jl-dibayar" type="text" inputmode="numeric"
                                            wire:model.blur="luar.bayar_nominal" data-uang
                                            class="orcha-uang dsb-isian @error('luar.bayar_nominal') is-galat @enderror"
                                            placeholder="100.000">
                                    </div>
                                    @error('luar.bayar_nominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                                    <span class="dsb-label-ket">Sisanya tetap terbaca sebagai kurang bayar di barisnya.</span>
                                </div>
                            @endif

                            <div class="dsb-medan">
                                <label class="dsb-label" for="rk-jl-bukti">
                                    Kwitansi atau bukti transfer
                                    <span class="dsb-label-ket">boleh beberapa lembar, boleh menyusul</span>
                                </label>
                                {{-- Jamak: pengeluaran dadakan justru yang paling sering
                                     berkertas banyak — kwitansi bengkel, nota suku cadang,
                                     dan foto struk parkirnya sekalian. --}}
                                <input id="rk-jl-bukti" type="file" accept="image/*,.pdf" multiple
                                    wire:model="luarBukti"
                                    class="dsb-isian @error('luarBukti') is-galat @enderror">
                                @error('luarBukti')<span class="dsb-galat">{{ $message }}</span>@enderror
                                @error('luarBukti.*')<span class="dsb-galat">{{ $message }}</span>@enderror
                            </div>
                        @endif
                    </div>

                    {{-- Disebut di dalam jendelanya, bukan cuma di layar
                         sesudahnya: yang ragu "apakah ini menggeser penawaran
                         yang sudah disetujui" ragu TEPAT saat hendak menekan
                         tombolnya. --}}
                    <div class="rk-jluar-guna">
                        <i class="bi bi-shield-check"></i>
                        <span>Tersimpan sebagai pengeluaran nyata: ia menurunkan
                            <strong>untung nyata</strong>. RAB, harga jual, dan untung rencana
                            tidak bergeser sedikit pun — penawaran yang sudah disetujui
                            pelanggan tetap seperti yang ditandatangani.</span>
                    </div>
                </div>

                <div class="dsb-jendela-kaki rk-jluar-kaki">
                    <span class="dsb-jendela-kaki-ket">
                        <i class="bi bi-info-circle"></i>
                        <span>Pembayaran lain menyusul dari barisnya.</span>
                    </span>
                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupJendelaLuar" class="dsb-tombol is-lembut">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="simpanLuar,luarBukti"
                            class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpanLuar,luarBukti"><i class="bi bi-check2-circle"></i></span>
                            <span class="dsb-putar is-kecil" wire:loading wire:target="simpanLuar,luarBukti"></span>
                            <span>{{ $luarUbahId ? 'Simpan Perbaikan' : 'Catat' }}</span>
                        </button>
                    </span>
                </div>
            </form>
        </div>
    @endif

    {{-- ============ JENDELA: CATAT / PERBAIKI / UNGGAH PEMBAYARAN ============

         Ketiganya dulu panel yang mekar DI DALAM tabel. Satu panel terbuka
         mendorong seluruh baris di bawahnya turun setengah layar, dan yang
         sedang dibandingkan orang — baris biaya di atas dan di bawahnya —
         terdorong keluar pandangan tepat saat ia mengetik angkanya.

         @php DI LUAR @if: pemindai penanda morph membaca teks sesudah
         direktif sampai "<" berikutnya, dan "->firstWhere(...)" penuh tanda
         lebih-dari. --}}
    @php($barisBayar = collect($barisSemua)->firstWhere('biaya_id', $bayarUntuk) ?? [])
    @php($semuaBayar = collect($barisSemua)->flatMap(fn ($b) => $b['bayar'] ?? []))
    @php($pUbah = $semuaBayar->firstWhere('id', $ubahBayarUntuk) ?? [])
    @php($pGanti = $semuaBayar->firstWhere('id', $gantiUntuk) ?? [])

    @if ($bayarUntuk !== null)
        <div class="ts-modal-back" wire:click="tutupBayar"></div>
        <div class="ts-modal">
            <form class="ts-modal-card dsb is-datar" role="dialog" aria-modal="true"
                aria-label="Catat pembayaran ke vendor"
                wire:submit="simpanBayar"
                x-on:keydown.escape.window="$wire.tutupBayar()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #6d28d9">
                        <i class="bi bi-plus-circle"></i>
                    </span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">Catat pembayaran</h5>
                        <span class="dsb-kartu-sub">
                            {{ $barisBayar['nama'] ?? '' }}@if (! empty($barisBayar['vendor'])) — {{ $barisBayar['vendor'] }}@endif
                        </span>
                    </span>
                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupBayar" title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi rk-jendela-isi">
                    <div class="rk-jendela-rak">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-bayar-jenis">Jenis</label>
                            <select id="rk-bayar-jenis" wire:model="bayar.jenis" class="dsb-isian">
                                @foreach ($jenisBayar as $kunci => $label)
                                    <option value="{{ $kunci }}" @selected($this->bayar['jenis'] === (string) $kunci)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-bayar-nominal">Nominal</label>
                            <div class="orcha-rupiah">
                                <input id="rk-bayar-nominal" type="text" inputmode="numeric"
                                    wire:model.blur="bayar.nominal"
                                    class="orcha-uang dsb-isian @error('bayar.nominal') is-galat @enderror"
                                    placeholder="500.000">
                            </div>
                            @error('bayar.nominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="rk-jendela-rak">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-bayar-tanggal">Tanggal</label>
                            <input id="rk-bayar-tanggal" type="date" wire:model="bayar.tanggal" class="dsb-isian">
                        </div>
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-bayar-catatan">Catatan</label>
                            <input id="rk-bayar-catatan" type="text" maxlength="300" wire:model="bayar.catatan"
                                class="dsb-isian" placeholder="mis. transfer BCA a.n. Fave">
                        </div>
                    </div>

                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-bayar-bukti">
                            Bukti transfer
                            <span class="dsb-label-ket">gambar atau PDF, boleh beberapa lembar, boleh menyusul</span>
                        </label>
                        <input id="rk-bayar-bukti" type="file" accept="image/*,.pdf" multiple
                            wire:model="bukti" class="dsb-isian @error('bukti') is-galat @enderror">
                        @error('bukti')<span class="dsb-galat">{{ $message }}</span>@enderror
                        @error('bukti.*')<span class="dsb-galat">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="dsb-jendela-kaki rk-jluar-kaki">
                    <span class="dsb-jendela-kaki-ket">
                        <i class="bi bi-info-circle"></i>
                        <span>Buktinya boleh menyusul — yang belum berbukti disebut di layar.</span>
                    </span>
                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupBayar" class="dsb-tombol is-lembut">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="simpanBayar,bukti"
                            class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpanBayar,bukti"><i class="bi bi-check2-circle"></i></span>
                            <span class="dsb-putar is-kecil" wire:loading wire:target="simpanBayar,bukti"></span>
                            <span>Catat Pembayaran</span>
                        </button>
                    </span>
                </div>
            </form>
        </div>
    @endif

    @if ($ubahBayarUntuk !== null)
        <div class="ts-modal-back" wire:click="tutupBayar"></div>
        <div class="ts-modal">
            <form class="ts-modal-card dsb is-datar" role="dialog" aria-modal="true"
                aria-label="Perbaiki pembayaran"
                wire:submit="simpanUbahBayar"
                x-on:keydown.escape.window="$wire.tutupBayar()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #818cf8">
                        <i class="bi bi-pencil"></i>
                    </span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">Perbaiki pembayaran</h5>
                        <span class="dsb-kartu-sub">
                            {{ $pUbah['jenis_label'] ?? '' }} {{ $pUbah['nominal_teks'] ?? '' }}
                            @if (! empty($pUbah['tanggal_teks'])) · {{ $pUbah['tanggal_teks'] }}@endif
                        </span>
                    </span>
                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupBayar" title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi rk-jendela-isi">
                    <div class="rk-jendela-rak">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-ubah-jenis">Jenis</label>
                            <select id="rk-ubah-jenis" wire:model="bayar.jenis" class="dsb-isian">
                                @foreach ($jenisBayar as $kunci => $label)
                                    <option value="{{ $kunci }}" @selected($this->bayar['jenis'] === (string) $kunci)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-ubah-nominal">Nominal</label>
                            <div class="orcha-rupiah">
                                <input id="rk-ubah-nominal" type="text" inputmode="numeric"
                                    wire:model.blur="bayar.nominal"
                                    class="orcha-uang dsb-isian @error('bayar.nominal') is-galat @enderror">
                            </div>
                            @error('bayar.nominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="rk-jendela-rak">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-ubah-tanggal">Tanggal</label>
                            <input id="rk-ubah-tanggal" type="date" wire:model="bayar.tanggal" class="dsb-isian">
                        </div>
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-ubah-catatan">Catatan</label>
                            <input id="rk-ubah-catatan" type="text" maxlength="300"
                                wire:model="bayar.catatan" class="dsb-isian">
                        </div>
                    </div>

                    {{-- Disebut, bukan diandaikan: yang memperbaiki nominal sering
                         mengira buktinya ikut terhapus, lalu mengunggah ulang
                         semuanya. --}}
                    <div class="rk-jluar-guna">
                        <i class="bi bi-paperclip"></i>
                        <span>Lembar buktinya <strong>tidak tersentuh</strong> — menggantinya lewat
                            tombol unggah di baris pembayarannya.</span>
                    </div>
                </div>

                <div class="dsb-jendela-kaki rk-jluar-kaki">
                    <span class="dsb-jendela-kaki-ket">
                        <i class="bi bi-clock-history"></i>
                        <span>Nilai lamanya ikut tercatat di jejak audit.</span>
                    </span>
                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupBayar" class="dsb-tombol is-lembut">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="simpanUbahBayar"
                            class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpanUbahBayar"><i class="bi bi-check2-circle"></i></span>
                            <span class="dsb-putar is-kecil" wire:loading wire:target="simpanUbahBayar"></span>
                            <span>Simpan Perbaikan</span>
                        </button>
                    </span>
                </div>
            </form>
        </div>
    @endif

    @if ($gantiUntuk !== null)
        <div class="ts-modal-back" wire:click="tutupBayar"></div>
        <div class="ts-modal">
            <div class="ts-modal-card dsb is-datar" role="dialog" aria-modal="true"
                aria-label="Lembar bukti pembayaran"
                x-on:keydown.escape.window="$wire.tutupBayar()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #0369a1">
                        <i class="bi bi-upload"></i>
                    </span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">Lembar bukti pembayaran</h5>
                        <span class="dsb-kartu-sub">
                            {{ $pGanti['jenis_label'] ?? '' }} {{ $pGanti['nominal_teks'] ?? '' }}
                        </span>
                    </span>
                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupBayar" title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi rk-jendela-isi">
                    {{-- DUA tindakan, dan labelnya sengaja tidak sama-sama
                         "unggah". Menambah lembar membiarkan yang sudah ada tetap
                         tampil; mengganti lembar utama mengarsipkannya — berkasnya
                         aman, tetapi hilang dari layar. Selama yang tersedia cuma
                         tombol ganti, orang memakainya untuk menambah, dan lembar
                         pertamanya hilang tanpa ada yang terasa salah. --}}
                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-lampiran">
                            Tambah lembar
                            <span class="dsb-label-ket">yang sudah ada tetap tampil</span>
                        </label>
                        <span class="dsb-kartu-sub">
                            Kwitansi, nota, atau bukti transfer lain untuk pembayaran yang sama.
                            Boleh pilih beberapa sekaligus.
                        </span>
                        <input id="rk-lampiran" type="file" accept="image/*,.pdf" multiple
                            wire:model="lampiranBaru" class="dsb-isian @error('lampiranBaru') is-galat @enderror">
                        @error('lampiranBaru')<span class="dsb-galat">{{ $message }}</span>@enderror
                        @error('lampiranBaru.*')<span class="dsb-galat">{{ $message }}</span>@enderror
                        <span class="rk-unggah-aksi">
                            <button type="button" wire:click="tambahLampiran"
                                wire:loading.attr="disabled" wire:target="tambahLampiran,lampiranBaru"
                                class="dsb-tombol is-utama is-kecil">
                                <span class="dsb-putar" wire:loading wire:target="tambahLampiran,lampiranBaru"></span>
                                <span>Tambah Lembar</span>
                            </button>
                        </span>
                    </div>

                    <div class="dsb-medan rk-jendela-pisah">
                        <label class="dsb-label" for="rk-ganti">
                            {{ ($pGanti['bukti'] ?? null) ? 'Ganti lembar utama' : 'Unggah lembar utama' }}
                        </label>
                        <span class="dsb-kartu-sub">
                            Untuk lembar pertama yang salah foto. Yang lama tetap tersimpan di arsip,
                            tetapi tidak lagi tampil di sini.
                        </span>
                        <input id="rk-ganti" type="file" accept="image/*,.pdf" wire:model="buktiBaru"
                            class="dsb-isian @error('buktiBaru') is-galat @enderror">
                        @error('buktiBaru')<span class="dsb-galat">{{ $message }}</span>@enderror
                        <span class="rk-unggah-aksi">
                            <button type="button" wire:click="simpanGantiBukti"
                                wire:loading.attr="disabled" wire:target="simpanGantiBukti,buktiBaru"
                                class="dsb-tombol is-lembut is-kecil">
                                <span class="dsb-putar" wire:loading wire:target="simpanGantiBukti,buktiBaru"></span>
                                <span>Simpan Lembar Utama</span>
                            </button>
                        </span>
                    </div>
                </div>

                <div class="dsb-jendela-kaki rk-jluar-kaki">
                    <span class="dsb-jendela-kaki-ket">
                        <i class="bi bi-shield-check"></i>
                        <span>Lembar yang diganti tetap tersimpan di arsip.</span>
                    </span>
                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupBayar" class="dsb-tombol is-lembut">Tutup</button>
                    </span>
                </div>
            </div>
        </div>
    @endif

    {{-- ================== JENDELA: BAYAR BORONGAN ================== --}}
    {{-- @php DI LUAR @if, dan itu syarat.

         Pemindai penanda morph Livewire membaca teks sesudah sebuah direktif
         sampai "<" berikutnya; tanda lebih-dari di situ — dan "->filter(...)
         > 0" penuh dengannya — membuatnya melewatkan penanda PEMBUKA
         sementara penutupnya tetap dipasang. Halamannya tetap tergambar;
         yang rusak pembaruan Livewire sesudahnya. --}}
    @php($bisaBayar = collect($barisSemua)->filter(fn ($b) => ($b['kurang_bayar'] ?? 0) > 0))
    @if ($borongBuka)
        <div class="ts-modal-back" wire:click="tutupBorong"></div>
        <div class="ts-modal">
            <form class="ts-modal-card dsb is-datar is-lebar" role="dialog" aria-modal="true"
                aria-label="Bayar beberapa tagihan sekaligus"
                wire:submit="simpanBorong"
                x-on:keydown.escape.window="$wire.tutupBorong()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #6d28d9">
                        <i class="bi bi-layers"></i>
                    </span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">Bayar beberapa tagihan sekaligus</h5>
                        <span class="dsb-kartu-sub">
                            Satu transfer, beberapa vendor. Buktinya diunggah sekali dan menempel
                            pada tiap pembayarannya.
                        </span>
                    </span>
                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupBorong" title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi rk-jendela-isi">
                    @if ($bisaBayar->isEmpty())
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-check2-circle"></i></span>
                            <p class="dsb-kosong-judul">Tidak ada tagihan yang menggantung</p>
                            <p class="dsb-kosong-ket">
                                Semua baris yang sudah direkap tagihannya lunas. Baris yang belum
                                diisi tagihannya tidak bisa dibayar borongan — isi tagihannya dulu.
                            </p>
                        </div>
                    @else
                        <div class="dsb-medan">
                            <span class="dsb-label">
                                Tagihan yang ikut dibayar
                                <span class="dsb-label-ket">kosongkan nominalnya untuk melewati baris itu</span>
                            </span>

                            {{-- Dipilih lewat ANGKANYA, bukan lewat centang
                                 tersendiri: centang dan nominal yang berdiri
                                 sendiri-sendiri membuat baris tercentang
                                 bernominal kosong, dan itu keadaan yang harus
                                 dijelaskan dengan pesan galat yang tidak perlu
                                 ada. --}}
                            <div class="rk-borong">
                                @foreach ($bisaBayar as $b)
                                    <label class="rk-borong-baris" wire:key="rkbg-{{ $b['biaya_id'] }}">
                                        <span class="rk-borong-nama">
                                            <strong>{{ $b['nama'] }}</strong>
                                            <span class="dsb-tabel-meta">
                                                @if ($b['vendor'])
                                                    <span>{{ $b['vendor'] }}</span>
                                                @endif
                                                <span>kurang {{ 'Rp '.number_format($b['kurang_bayar'], 0, ',', '.') }}</span>
                                            </span>
                                        </span>
                                        <span class="orcha-rupiah rk-borong-isian">
                                            <input type="text" inputmode="numeric"
                                                wire:model.blur="borong.{{ $b['biaya_id'] }}"
                                                value="{{ $borong[$b['biaya_id']] ?? '' }}"
                                                class="orcha-uang dsb-isian" placeholder="0"
                                                aria-label="Nominal untuk {{ $b['nama'] }}">
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('borong')<span class="dsb-galat">{{ $message }}</span>@enderror

                            <button type="button" wire:click="isiSisaBorong"
                                class="dsb-tombol is-lembut is-kecil rk-borong-isi">
                                <i class="bi bi-magic"></i><span>Isikan sisa kurang bayar semuanya</span>
                            </button>
                        </div>

                        <div class="rk-jendela-rak">
                            <div class="dsb-medan">
                                <label class="dsb-label" for="rk-bg-jenis">Jenis</label>
                                <select id="rk-bg-jenis" wire:model="borongBayar.jenis" class="dsb-isian">
                                    @foreach ($jenisBayar as $kunci => $label)
                                        <option value="{{ $kunci }}" @selected($this->borongBayar['jenis'] === (string) $kunci)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="dsb-medan">
                                <label class="dsb-label" for="rk-bg-tanggal">Tanggal</label>
                                <input id="rk-bg-tanggal" type="date" wire:model="borongBayar.tanggal" class="dsb-isian">
                            </div>
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-bg-catatan">Catatan</label>
                            <input id="rk-bg-catatan" type="text" maxlength="300"
                                wire:model="borongBayar.catatan" class="dsb-isian"
                                placeholder="mis. satu transfer BCA 10 juta">
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-bg-bukti">
                                Bukti transfer
                                <span class="dsb-label-ket">satu bukti untuk semuanya, boleh beberapa lembar</span>
                            </label>
                            <input id="rk-bg-bukti" type="file" accept="image/*,.pdf" multiple
                                wire:model="borongBukti"
                                class="dsb-isian @error('borongBukti') is-galat @enderror">
                            @error('borongBukti')<span class="dsb-galat">{{ $message }}</span>@enderror
                            @error('borongBukti.*')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        <div class="rk-jluar-guna">
                            <i class="bi bi-info-circle"></i>
                            <span>Tiap baris tetap jadi pembayarannya sendiri — bisa diperbaiki
                                dan dihapus satu per satu nanti. Yang dibagi cuma
                                <strong>berkas buktinya</strong>, disimpan sekali.</span>
                        </div>
                    @endif
                </div>

                <div class="dsb-jendela-kaki rk-jluar-kaki">
                    <span class="dsb-jendela-kaki-ket">
                        <i class="bi bi-shield-check"></i>
                        <span>Gagal di tengah berarti tidak satu pun tersimpan.</span>
                    </span>
                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupBorong" class="dsb-tombol is-lembut">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="simpanBorong,borongBukti"
                            class="dsb-tombol is-utama" @disabled($bisaBayar->isEmpty())>
                            <span wire:loading.remove wire:target="simpanBorong,borongBukti"><i class="bi bi-check2-circle"></i></span>
                            <span class="dsb-putar is-kecil" wire:loading wire:target="simpanBorong,borongBukti"></span>
                            <span>Catat Pembayaran</span>
                        </button>
                    </span>
                </div>
            </form>
        </div>
    @endif

    {{-- ================== JENDELA: DOKUMEN TAGIHAN ================== --}}
    @php($barisDok = collect($barisSemua)->firstWhere('biaya_id', $dokumenUntuk) ?? [])
    @if ($dokumenUntuk !== null)
        <div class="ts-modal-back" wire:click="tutupDokumen"></div>
        <div class="ts-modal">
            <form class="ts-modal-card dsb is-datar" role="dialog" aria-modal="true"
                aria-label="Dokumen tagihan vendor"
                wire:submit="simpanDokumen"
                x-on:keydown.escape.window="$wire.tutupDokumen()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #0369a1">
                        <i class="bi bi-file-earmark-text"></i>
                    </span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">Dokumen tagihan</h5>
                        <span class="dsb-kartu-sub">
                            {{ $barisDok['nama'] ?? '' }} — invoice atau penawaran vendor yang jadi
                            dasar angka tagihannya.
                        </span>
                    </span>
                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupDokumen" title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi rk-jendela-isi">
                    {{-- Jalur MENTAH ikut dibawa tiap lembar, bukan cuma alamat
                         tampilnya: yang dipakai saat melepas lembar adalah
                         jalurnya, dan alamat bertanda tangan berubah tiap kali
                         dibuat — jadi ia tidak bisa menunjuk berkas. --}}
                    @php($lembarDok = array_merge(
                        ($barisDok['dokumen'] ?? null) ? [[
                            'src' => $barisDok['dokumen'],
                            'unduh' => $barisDok['dokumen_unduh'] ?? $barisDok['dokumen'],
                            'jenis' => $barisDok['dokumen_jenis'] ?? 'gambar',
                            'jalur' => $barisDok['dokumen_jalur'] ?? '',
                            'judul' => ($barisDok['nama'] ?? 'Tagihan').' · lembar 1',
                        ]] : [],
                        collect($barisDok['dokumen_lain'] ?? [])->map(fn ($lb) => [
                            'src' => $lb['tautan'],
                            'unduh' => $lb['unduh'] ?? $lb['tautan'],
                            'jenis' => $lb['jenis'] ?? 'gambar',
                            'jalur' => $lb['jalur'],
                            'judul' => ($barisDok['nama'] ?? 'Tagihan').' · lembar '.$lb['urutan'],
                        ])->all(),
                    ))

                    @if (count($lembarDok) > 0)
                        <div class="dsb-medan">
                            <span class="dsb-label">Yang sudah terlampir</span>
                            <span @class(['rk-lembar', 'is-jamak' => count($lembarDok) > 1])>
                                @foreach ($lembarDok as $i => $ld)
                                    <span class="rk-ubin-bingkai" wire:key="rkd-{{ $dokumenUntuk }}-{{ $i }}">
                                        <button type="button" class="rk-ubin"
                                            data-jenis="{{ $ld['jenis'] }}"
                                            title="Lembar ke-{{ $i + 1 }}"
                                            x-on:click="window.dispatchEvent(new CustomEvent('rk-lihat', {
                                                detail: { lembar: @js($lembarDok), i: {{ $i }} },
                                            }))">
                                            @if ($ld['jenis'] === 'pdf')
                                                <span class="rk-ubin-pdf"><i class="bi bi-filetype-pdf"></i></span>
                                            @else
                                                <img src="{{ $ld['src'] }}" alt="Lembar {{ $i + 1 }}" loading="lazy" width="46" height="46">
                                            @endif
                                            <span class="rk-ubin-kaca"><i class="bi bi-zoom-in"></i></span>
                                            <span class="rk-ubin-no">{{ $i + 1 }}</span>
                                        </button>
                                        <button type="button" class="rk-ubin-lepas pcek-konfirmasi" @disabled($terkunci)
                                            data-action="lepasDokumen" data-arg="{{ $dokumenUntuk }}"
                                            data-arg2="{{ $ld['jalur'] }}"
                                            data-title="Lepas lembar ini?"
                                            data-text="Berkasnya tetap tersimpan di arsip, hanya tidak lagi tampil di sini."
                                            data-confirm="Lepas" data-icon="question" title="Lepas lembar">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </span>
                                @endforeach
                            </span>
                        </div>
                    @endif

                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-dok-berkas">
                            Tambah lembar
                            <span class="dsb-label-ket">gambar atau PDF, boleh beberapa sekaligus</span>
                        </label>
                        <input id="rk-dok-berkas" type="file" accept="image/*,.pdf" multiple
                            wire:model="dokumenBaru"
                            class="dsb-isian @error('dokumenBaru') is-galat @enderror">
                        @error('dokumenBaru')<span class="dsb-galat">{{ $message }}</span>@enderror
                        @error('dokumenBaru.*')<span class="dsb-galat">{{ $message }}</span>@enderror
                    </div>

                    {{-- Dikatakan di jendelanya, karena dua jenis berkas di layar
                         ini paling mudah tertukar — dan yang tertukar membuat
                         hitungan "pembayaran tanpa bukti" salah tanpa gejala. --}}
                    <div class="rk-jluar-guna">
                        <i class="bi bi-info-circle"></i>
                        <span>Ini dokumen <strong>tagihannya</strong>, bukan bukti pembayaran.
                            Bukti transfer menempel pada pembayarannya masing-masing di bawah
                            baris ini.</span>
                    </div>
                </div>

                <div class="dsb-jendela-kaki rk-jluar-kaki">
                    <span class="dsb-jendela-kaki-ket">
                        <i class="bi bi-shield-check"></i>
                        <span>Lembar yang dilepas tetap tersimpan di arsip.</span>
                    </span>
                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupDokumen" class="dsb-tombol is-lembut">Tutup</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="simpanDokumen,dokumenBaru"
                            class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpanDokumen,dokumenBaru"><i class="bi bi-upload"></i></span>
                            <span class="dsb-putar is-kecil" wire:loading wire:target="simpanDokumen,dokumenBaru"></span>
                            <span>Lampirkan</span>
                        </button>
                    </span>
                </div>
            </form>
        </div>
    @endif

    {{-- ================== JENDELA: PEMASUKAN LAIN ================== --}}
    @if ($bukaMasuk)
        <div class="ts-modal-back" wire:click="tutupJendelaMasuk"></div>
        <div class="ts-modal">
            <form class="ts-modal-card dsb is-datar" role="dialog" aria-modal="true"
                aria-label="Catat pemasukan lain"
                wire:submit="simpanMasuk"
                x-on:keydown.escape.window="$wire.tutupJendelaMasuk()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #15803d">
                        <i class="bi bi-arrow-down-left-circle"></i>
                    </span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">
                            {{ $masukUbahId ? 'Perbaiki pemasukan' : 'Pemasukan lain' }}
                        </h5>
                        <span class="dsb-kartu-sub">
                            Fee booking, komisi resto, cashback vendor — uang yang masuk
                            karena trip ini berjalan.
                        </span>
                    </span>
                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupJendelaMasuk" title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi rk-jendela-isi">
                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-jm-nama">Pemasukan apa</label>
                        <input id="rk-jm-nama" type="text" maxlength="150" wire:model="masuk.nama"
                            class="dsb-isian @error('masuk.nama') is-galat @enderror"
                            placeholder="mis. Fee booking BJ Pool">
                        @error('masuk.nama')<span class="dsb-galat">{{ $message }}</span>@enderror
                    </div>

                    <div class="rk-jendela-rak">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-jm-nominal">Nominal</label>
                            <div class="orcha-rupiah">
                                <input id="rk-jm-nominal" type="text" inputmode="numeric"
                                    wire:model.blur="masuk.nominal"
                                    class="orcha-uang dsb-isian @error('masuk.nominal') is-galat @enderror"
                                    placeholder="300.000">
                            </div>
                            @error('masuk.nominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-jm-tanggal">Tanggal terima</label>
                            <input id="rk-jm-tanggal" type="date" wire:model="masuk.tanggal" class="dsb-isian">
                        </div>
                    </div>

                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-jm-catatan">Catatan</label>
                        <input id="rk-jm-catatan" type="text" maxlength="500" wire:model="masuk.catatan"
                            class="dsb-isian @error('masuk.catatan') is-galat @enderror"
                            placeholder="mis. diterima tunai Pak Dul, dari invoice 2 jt">
                        @error('masuk.catatan')<span class="dsb-galat">{{ $message }}</span>@enderror
                    </div>

                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-jm-bukti">
                            Bukti terima
                            <span class="dsb-label-ket">gambar atau PDF, boleh beberapa lembar, boleh menyusul</span>
                        </label>
                        <input id="rk-jm-bukti" type="file" accept="image/*,.pdf" multiple
                            wire:model="masukBukti"
                            class="dsb-isian @error('masukBukti') is-galat @enderror">
                        @error('masukBukti')<span class="dsb-galat">{{ $message }}</span>@enderror
                        @error('masukBukti.*')<span class="dsb-galat">{{ $message }}</span>@enderror
                        @if ($masukUbahId)
                            {{-- Dikatakan, bukan diandaikan: yang memperbaiki
                                 nominal sering mengira lembar lamanya terbuang
                                 kalau ia memilih berkas baru di sini. --}}
                            <span class="dsb-kartu-sub">
                                Lembar yang sudah ada tetap tersimpan — yang dipilih di sini
                                DITAMBAHKAN.
                            </span>
                        @endif
                    </div>

                    {{-- Disebut di dalam jendelanya, bukan cuma di layar
                         sesudahnya. Yang mencatat fee sedang memegang dua angka
                         sekaligus — invoice vendor dan fee-nya — dan godaan
                         terbesarnya adalah mengurangkan yang satu dari yang
                         lain. --}}
                    <div class="rk-jluar-guna is-masuk">
                        <i class="bi bi-shield-check"></i>
                        <span>Tersimpan sebagai pemasukan: ia menaikkan
                            <strong>untung nyata</strong>. Tagihan vendor TIDAK diturunkan —
                            invoice tetap tercatat apa adanya — dan harga jual ke pelanggan
                            tidak bergeser sedikit pun.</span>
                    </div>
                </div>

                <div class="dsb-jendela-kaki rk-jluar-kaki">
                    <span class="dsb-jendela-kaki-ket">
                        <i class="bi bi-info-circle"></i>
                        <span>Boleh dari pihak yang tidak punya baris di RAB.</span>
                    </span>
                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupJendelaMasuk" class="dsb-tombol is-lembut">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="simpanMasuk,masukBukti"
                            class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpanMasuk,masukBukti"><i class="bi bi-check2-circle"></i></span>
                            <span class="dsb-putar is-kecil" wire:loading wire:target="simpanMasuk,masukBukti"></span>
                            <span>{{ $masukUbahId ? 'Simpan Perbaikan' : 'Catat' }}</span>
                        </button>
                    </span>
                </div>
            </form>
        </div>
    @endif

    {{-- Kaca pembesar lembar bukti.

         SATU di seluruh layar, diisi lewat peristiwa dari ubin mana pun —
         bukan satu jendela per lembar. Lima pembayaran berlembar lima
         berarti dua puluh lima jendela tersembunyi di markah, masing-masing
         memuat gambarnya sendiri.

         Berdiri di luar tabel supaya tidak terperangkap konteks penumpukan
         selnya: position:fixed pun tetap terpotong kalau leluhurnya punya
         transform atau z-index sendiri. --}}
    <div class="rk-kaca" x-data="{
            buka: false, lembar: [], i: 0, penuh: false,
            get kini() { return this.lembar[this.i] || {}; },
            get jenis() { return this.kini.jenis || 'gambar'; },
            geser(n) { this.i = (this.i + n + this.lembar.length) % this.lembar.length; this.penuh = false; },
        }"
        x-on:rk-lihat.window="buka = true; penuh = false;
            lembar = $event.detail.lembar || []; i = $event.detail.i || 0"
        x-on:keydown.escape.window="buka = false"
        {{-- Panah kiri/kanan: yang membandingkan kwitansi dengan notanya
             melakukannya berkali-kali, dan menggapai tombol tiap kali
             membuat perbandingannya berhenti di lembar kedua. --}}
        x-on:keydown.arrow-left.window="buka && lembar.length > 1 && geser(-1)"
        x-on:keydown.arrow-right.window="buka && lembar.length > 1 && geser(1)"
        x-show="buka" x-cloak x-on:click.self="buka = false">
        <div class="rk-kaca-kotak" role="dialog" aria-modal="true">
            <div class="rk-kaca-kepala">
                <span class="rk-kaca-teks">
                    <span class="rk-kaca-judul" x-text="kini.judul"></span>
                    {{-- Tidak ada yang menebak bahwa gambarnya bisa diklik
                         lagi; tanpa kalimat ini tombol "buka di tab baru"
                         dipakai untuk membaca tulisan tangan — dan di tab
                         baru tombol unduhnya hilang. --}}
                    <span class="rk-kaca-petunjuk" x-show="jenis !== 'pdf'">
                        <i class="bi bi-zoom-in"></i>Klik gambarnya untuk ukuran asli
                    </span>
                    <span class="rk-kaca-petunjuk" x-show="jenis === 'pdf'" x-cloak>
                        <i class="bi bi-filetype-pdf"></i>Lembar PDF
                    </span>
                </span>
                <span class="rk-kaca-aksi">
                    {{-- Pindah lembar TANPA menutup jendelanya. --}}
                    <span class="rk-kaca-geser" x-show="lembar.length > 1" x-cloak>
                        <button type="button" class="dsb-tombol is-lembut is-kecil"
                            x-on:click="geser(-1)" title="Lembar sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <span class="rk-kaca-hitung" x-text="(i + 1) + ' / ' + lembar.length"></span>
                        <button type="button" class="dsb-tombol is-lembut is-kecil"
                            x-on:click="geser(1)" title="Lembar berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </span>
                    {{-- Alamat unduhnya DITANDATANGANI sendiri di Orcha.
                         Atribut download="" tidak dipakai: lemon dan Orcha
                         beda asal, dan peramban mengabaikan atribut itu
                         untuk tautan lintas asal — tombolnya akan membuka
                         gambar, bukan mengunduhnya. --}}
                    <a class="dsb-tombol is-utama is-kecil" x-bind:href="kini.unduh">
                        <i class="bi bi-download"></i><span>Unduh</span>
                    </a>
                    <a class="dsb-tombol is-lembut is-kecil" x-bind:href="kini.src"
                        target="_blank" rel="noopener" title="Buka di tab baru">
                        <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                    <button type="button" class="dsb-tombol is-lembut is-kecil"
                        x-on:click="buka = false" title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </span>
            </div>
            {{-- PDF dibaca di dalam jendelanya, bukan dipaksa jadi <img>.
                 Sumbernya baru diisi saat jenisnya memang PDF: iframe
                 bersumber kosong tetap memuat halaman kosong, dan iframe
                 yang selalu bersumber memuat berkasnya walau tak pernah
                 dibuka. --}}
            <div class="rk-kaca-isi is-pdf" x-show="jenis === 'pdf'" x-cloak>
                <iframe x-bind:src="jenis === 'pdf' ? kini.src : ''" x-bind:title="kini.judul"></iframe>
            </div>
            <div class="rk-kaca-isi" x-show="jenis !== 'pdf'" x-bind:class="penuh ? 'is-penuh' : ''"
                x-on:click="penuh = ! penuh"
                title="Klik gambarnya untuk ukuran asli">
                <img x-bind:src="jenis === 'pdf' ? '' : kini.src" x-bind:alt="kini.judul">
            </div>
        </div>
    </div>

    {{-- <style> telanjang: layout templateindex tidak punya stack, jadi gaya
         yang didorong ke sana tidak pernah tergambar.

         wire:ignore, dan itu BUKAN penghematan.

         Lembar gaya ini hidup DI DALAM akar komponen, jadi ia ikut dimorf
         tiap kali Livewire memperbarui layar — dan halaman yang sudah lama
         terbuka bisa berakhir memegang markah BARU dengan gaya LAMA.
         Gejalanya tidak terbaca sebagai masalah gaya sama sekali: tombol
         yang mestinya rata kanan jadi rata kiri, garis pemisah hilang, dan
         ubin bukti 46px tiba-tiba tergambar sebesar gambar aslinya di
         belakang jendela. Isinya tidak pernah berubah tanpa deploy, jadi
         tidak ada yang hilang dengan membiarkannya tak tersentuh. --}}
    <style wire:ignore>
        /* Kepala bagian & deret lencana kepala: mengikuti layar Pesanan Toko,
           supaya dua layar yang sama-sama membuka satu catatan uang tidak
           perlu dipelajari dua kali. */
        .rk-kepala { grid-column: 1 / -1; margin: 0 0 14px; }
        .rk-lencana-kepala { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 7px; }

        .rk-guna { display: flex; align-items: flex-start; gap: 11px; flex-wrap: wrap; }
        .rk-guna-teks { flex: 1 1 280px; min-width: 0; font-size: .85rem; line-height: 1.55; }
        .rk-kartu-awas { border-color: #fcd9a4; background: #fffdf7; }

        /* Baris label–nilai & bilah total: bentuk ringkasan biaya di layar
           Pesanan Toko. Angka antara mengalir ke bawah dengan tenang, lalu
           SATU angka berdiri di kotaknya sendiri — yang itulah yang dicari
           mata saat layar dibuka. */
        .rk-data { margin-top: 4px; }
        .rk-total {
            display: grid; grid-template-columns: minmax(0, 1fr) auto;
            align-items: baseline; gap: 4px 12px; margin-top: 11px;
            padding: 12px 14px; border-radius: 13px;
            background: #f0fdf4; border: 1px solid #bbf7d0;
        }
        .rk-total.is-rugi { background: #fef2f2; border-color: #fecaca; }
        .rk-total.is-aman { background: #f0fdf4; border-color: #bbf7d0; }
        .rk-total-label {
            font-size: .72rem; font-weight: 800; letter-spacing: .04em;
            text-transform: uppercase; color: #15803d;
        }
        .rk-total.is-rugi .rk-total-label { color: #b91c1c; }
        .rk-total-nilai {
            /* grid-column WAJIB disebut. Dengan grid-row saja, petaknya ikut
               penempatan otomatis dan mendarat di kolom PERTAMA — angkanya
               pindah ke kiri, labelnya terdorong ke kanan, dan susunannya
               terbaca terbalik tanpa satu pun galat. */
            grid-column: 2; grid-row: 1 / span 2;
            align-self: center; text-align: right;
            font-size: 1.5rem; font-weight: 800; line-height: 1.15;
            font-variant-numeric: tabular-nums; color: #15803d;
        }
        .rk-total.is-rugi .rk-total-nilai { color: #b91c1c; }
        .rk-total-ket { font-size: .76rem; line-height: 1.4; color: var(--dsb-redup, #6b7280); }
        @media (max-width: 575.98px) {
            .rk-total { grid-template-columns: minmax(0, 1fr); text-align: center; }
            .rk-total-nilai { grid-column: 1; grid-row: auto; text-align: center; }
        }

        .rk-selisih {
            display: flex; align-items: flex-start; gap: 7px; margin-top: 11px;
            padding: 9px 11px; border-radius: 10px; font-size: .82rem; line-height: 1.5;
            background: #f8fafc; border: 1px solid var(--dsb-tepi, #e9edf3);
        }
        .rk-selisih.is-hemat { background: #f0fdf4; border-color: #bbf7d0; color: #166534; }
        .rk-selisih.is-rugi { background: #fef2f2; border-color: #fecaca; color: #991b1b; }

        /* ===== Tabel rincian, sebentuk dengan Item Pesanan di Pesanan Toko =====

           Kartunya tidak diberi bantalan dalam: tabel menempel ke tepi kartu
           supaya pita kepala kolomnya melebar penuh, persis seperti di sana. */
        .rk-tabel-isi { padding: 0 !important; }
        /* table-layout: fixed, dan itu syarat — bukan pilihan rupa.

           Dengan tata letak bawaan, persen di bawah cuma USULAN: kolom yang
           isinya tidak bisa dipatahkan (tombol, lencana) tetap merebut lebar
           lebih dulu, dan kolom PIC yang isinya kotak melar menyusut sampai
           empat puluh piksel. Fixed membuat pembagian di bawah berlaku apa
           adanya. */
        .rk-tabel { min-width: 1060px; table-layout: fixed; }
        /* Konsekuensi fixed: isi yang tidak muat MENJOROK keluar selnya,
           bukan melebarkan kolomnya. Jadi semuanya harus boleh dipatahkan. */
        .rk-tabel tbody td { overflow-wrap: break-word; padding-top: 11px; padding-bottom: 11px; }

        /* LEBAR KOLOM, dan ini bukan kerapian belaka.

           Dengan tata letak tabel bawaan, kolom yang isinya tidak bisa
           dipatahkan — tombol "Simpan"/"Bayar", lencana "belum direkap",
           kotak isian — merebut lebar lebih dulu, dan satu-satunya kolom
           yang isinya BISA dipatahkan, yaitu nama biaya, diremas sampai
           seratus piksel. Akibatnya nama vendor menurun enam baris, kata
           "prambanan" patah jadi "prambana/n", dan satu baris setinggi
           setengah layar. Lebarnya karena itu dibagi dari depan.

           Diberikan pada <th>, bukan <td>: baris pertama yang menentukan
           pembagian lebar seluruh tabel, dan <td> baris pertama kebetulan
           bisa berisi apa saja. */
        .rk-tabel thead th:nth-child(1) { width: 31%; }
        .rk-tabel thead th:nth-child(2) { width: 10%; }
        .rk-tabel thead th:nth-child(3) { width: 14%; }
        .rk-tabel thead th:nth-child(4) { width: 13%; }
        .rk-tabel thead th:nth-child(5) { width: 14%; }
        .rk-tabel thead th:nth-child(6) { width: 18%; }

        /* "Simpan" dan "Bayar" SEJAJAR, bukan bertumpuk: keduanya tindakan
           sederajat pada baris yang sama, dan yang ditaruh di bawah terbaca
           seperti lanjutan dari yang di atas. Kolomnya karena itu 18% —
           cukup untuk keduanya berdampingan — sementara tombol ikon
           (ubah/hapus baris di luar RAB) turun sendiri ke baris kedua.

           display:flex, bukan inline-flex bawaannya: sebagai inline-flex
           lebarnya ditentukan isinya, dan perataan ke kanan tidak berarti
           apa-apa pada kotak yang persis selebar isinya. */
        .rk-tabel .dsb-tabel-aksi {
            display: flex; width: 100%; flex-wrap: wrap;
            justify-content: flex-end; gap: 6px;
        }
        .rk-tabel .dsb-tabel-aksi > .rk-aksi-utama {
            display: flex; flex: 0 0 auto; gap: 6px;
        }
        .rk-tabel .dsb-tabel-aksi .dsb-tombol {
            padding-left: 10px; padding-right: 10px; font-size: .78rem; white-space: nowrap;
        }

        /* Lencana keadaan boleh berganti baris: "kurang Rp 2.000.000" lebih
           panjang daripada kolomnya, dan angka yang menjorok keluar sel
           menimpa kolom sebelahnya. */
        .rk-keadaan .dsb-lencana { white-space: normal; text-align: left; }

        /* Sel biaya dibaca MENURUN, empat baris dengan peran masing-masing:
           nama + kategori, vendor, keterangan + jejak, lalu dua isian
           senyap. Sebelumnya keenam hal itu berebut di satu aliran meta
           yang sama, dan urutannya berubah-ubah mengikuti panjang nama
           vendor — jadi tidak ada yang bisa dibaca sekilas. */
        .rk-tabel .dsb-tabel-teks { gap: 4px; width: 100%; }
        .rk-nama-baris { display: flex; align-items: baseline; flex-wrap: wrap; gap: 7px; }
        .rk-kat {
            padding: 1px 8px; border-radius: 999px; background: #f1f5f9;
            color: var(--dsb-redup, #64748b); font-size: .68rem; font-weight: 700;
            letter-spacing: .02em; white-space: nowrap;
        }
        .rk-vendor {
            display: block; max-width: 100%;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            color: var(--dsb-redup, #64748b); font-size: .76rem;
        }
        .rk-vendor > i.bi { margin-right: 5px; }

        /* Nama biaya hanya dipatahkan kalau SATU KATANYA memang tidak muat.
           Bawaan sistem desain memakai "anywhere", yang memotong "prambanan"
           di tengah begitu kolomnya sempit — dan nama yang terpotong di
           tengah terbaca seperti data yang rusak. */
        .rk-tabel .dsb-tabel-judul { overflow-wrap: break-word; }
        .rk-tabel .dsb-tabel-meta { row-gap: 2px; }
        .rk-tabel .dsb-tabel-meta span { overflow-wrap: break-word; min-width: 0; }
        /* Hanya kolom yang isinya ANGKA SAJA yang dirata kanan. Kolom
           tagihan & PIC berisi kotak isian — kotak yang didorong ke kanan
           membuat deret kotaknya bergerigi mengikuti lebar isinya. */
        .rk-tabel thead th:nth-child(2),
        .rk-tabel thead th:nth-child(4) { text-align: right; }
        /* Kepala kolom AKSI ikut ke kanan: tombolnya rata kanan, dan judul
           yang berdiri sendirian di kiri terbaca seperti judul kolom lain. */
        .rk-tabel thead th:nth-child(6) { text-align: right; }
        .rk-tabel tbody td:nth-child(2),
        .rk-tabel tbody td:nth-child(4) { text-align: right; }
        /* Lebar kolomnya sudah dibagi di <th> di atas. Lebar piksel di sini
           dulu ikut dipasang, dan karena yang terbesar yang menang, empat
           kolom sempit itu diam-diam membatalkan pembagian persen tadi. */
        .rk-tabel .rk-kuat { font-weight: 700; color: var(--dsb-tinta, #1c1f26); }
        /* Kolom RAB yang TIDAK BERLAKU: tanda pisahnya diredupkan supaya ia
           terbaca sebagai "tidak ada angkanya", bukan sebagai angka nol yang
           kebetulan ditulis aneh. */
        .rk-tabel .rk-nihil { color: var(--dsb-redup, #94a3b8); }
        .rk-sel-isian { width: 100%; }
        .rk-tabel input.dsb-isian { font-variant-numeric: tabular-nums; }
        .rk-keadaan { display: inline-flex; flex-wrap: wrap; gap: 5px; }
        /* Pemisah antar-keping di baris meta. Tanpa ini "Lain-lain dicatat
           setelah trip jalan" terbaca sebagai satu kalimat, bukan sebagai
           kategori diikuti keterangan. Keping berikon tidak butuh pemisah —
           ikonnya sendiri sudah membatasi. */
        .rk-tabel .dsb-tabel-meta > span + span::before {
            content: '·'; margin-right: 6px; color: #cbd5e1;
        }
        /* Keping yang SUDAH berikon tidak diberi titik pemisah. Dua gunanya:
           ikonnya sendiri sudah membatasi, dan begitu barisnya membungkus,
           titik itu berdiri sendirian di awal baris berikutnya seperti
           tanda baca yang nyasar. */
        .rk-tabel .dsb-tabel-meta > span.is-ikon::before { content: none; }
        .rk-btn-bayar { color: #6d28d9; border-color: #ddd6fe; background: #f5f3ff; }
        @media (hover: hover) and (pointer: fine) {
            /* --ikon ikut diputihkan, bukan cuma color.

               Bahasa rupa dasbor mewarnai ikon tombol lewat var(--ikon),
               TERPISAH dari warna tulisannya — jadi tombol yang latarnya
               berubah jadi ungun pekat sementara ikonnya tetap ungu
               kehilangan ikonnya sama sekali. Tulisannya tetap terbaca, dan
               itu yang membuat hilangnya tidak langsung terasa sebagai
               cacat. */
            .rk-btn-bayar:hover {
                --ikon: #fff;
                background: #7c3aed; color: #fff; border-color: #7c3aed;
            }
        }

        /* Baris pembayaran: selebar tabel, berlatar lebih redup supaya ia
           terbaca sebagai lampiran barisnya, bukan sebagai baris biaya lain. */
        .rk-subbaris > td { background: #fbfcfe; padding: 0 14px 13px !important; }
        .rk-tabel tbody tr.rk-subbaris + tr > td { border-top: 1px solid #f2f5f9; }

        /* Kaki tabel: jumlah tiap kolom, bentuk yang sama dengan baris
           ringkasan biaya di Pesanan Toko.

           Berlaku untuk KEDUA tabel di layar ini. Sel kaki tanpa aturan
           sama sekali tidak mewarisi bantalan sel isi — dan baris totalnya
           lalu melenceng beberapa piksel dari kolom di atasnya, cukup untuk
           terbaca salah tanpa cukup untuk terlihat sebagai bug. */
        .rk-tabel tfoot td,
        .rk-masuk-tabel tfoot td {
            padding: 12px 14px; background: #f8fafc;
            border-top: 2px solid var(--dsb-tepi, #e9edf3);
            font-weight: 800; color: var(--dsb-tinta, #1c1f26); font-size: .86rem;
        }
        .rk-tabel tfoot td:first-child,
        .rk-masuk-tabel tfoot td:first-child {
            color: var(--dsb-redup, #6b7280); font-weight: 700;
            border-bottom-left-radius: 12px;
        }
        .rk-tabel tfoot td:last-child,
        .rk-masuk-tabel tfoot td:last-child { border-bottom-right-radius: 12px; }
        .rk-tabel tfoot td:nth-child(2),
        .rk-tabel tfoot td:nth-child(4) { text-align: right; }

        @media (max-width: 767.98px) {
            /* table-layout BERTAHAN sampai ke kartu ponsel kalau tidak
               dikembalikan: lebar persen tadi tetap mengunci sel yang sudah
               bukan sel tabel lagi. */
            .rk-tabel { min-width: 0; table-layout: auto; }
            .rk-tabel .dsb-tabel-aksi > .dsb-tombol { flex: 0 0 auto; }
            .rk-isian-senyap { flex-wrap: wrap; gap: 4px 14px; }
            .rk-isian-senyap .is-pic { flex: 1 1 100%; }
            /* Nama vendor BOLEH membungkus lagi di kartu ponsel.

               Dipotong titik tiga, lebar terkecilnya adalah seluruh nama
               dalam satu baris — dan di kartu yang melebar mengikuti isinya,
               satu nama panjang mendorong SELURUH kartu melewati tepi layar.
               Di tabel ia menolong; di kartu ia merusak. */
            .rk-vendor { white-space: normal; overflow: visible; }
            /* Label "BIAYA" sejajar baris PERTAMA namanya, bukan melayang di
               tengah blok tiga baris. */
            .rk-tabel tbody td:first-child { align-items: flex-start; }
            .rk-tabel tbody td:nth-child(2),
            .rk-tabel tbody td:nth-child(3),
            .rk-tabel tbody td:nth-child(4) { width: auto; text-align: left; }
            /* Di kartu ponsel isiannya tidak boleh melebar penuh sampai
               menempel ke labelnya. */
            .rk-sel-isian { width: auto; max-width: 190px; }
            .rk-tabel input.dsb-isian { max-width: 190px; }
            .rk-subbaris > td { padding: 0 0 4px !important; background: transparent; }
            .rk-subbaris > td::before { content: none; }
            .rk-tabel tfoot td { padding: 7px 15px; }
            .rk-tabel tfoot tr { display: block; padding: 6px 0; }
            .rk-tabel tfoot td {
                display: flex; justify-content: space-between; gap: 12px;
                border-top: 0; background: transparent;
            }
            .rk-tabel tfoot tr { background: #f8fafc; border-top: 2px solid var(--dsb-tepi, #e9edf3); }
            .rk-tabel tfoot td[data-judul]::before {
                content: attr(data-judul); color: var(--dsb-redup, #94a3b8);
                font-size: .72rem; font-weight: 700; letter-spacing: .03em;
                text-transform: uppercase;
            }
            .rk-tabel tfoot td.is-kosong { display: none; }
        }
        /* Masih dipakai panel "catat pembayaran" di dalam sub-baris. */
        .rk-medan { display: flex; flex-direction: column; gap: 3px; flex: 0 1 170px; min-width: 0; }
        .rk-medan.is-lebar { flex: 1 1 280px; }
        .rk-medan > span:first-child {
            font-size: .66rem; font-weight: 700; letter-spacing: .04em;
            text-transform: uppercase; color: var(--dsb-redup, #94a3b8);
        }

        .rk-kartu-kunci { border-color: #bbf7d0; background: #f0fdf4; }

        /* Daftar tagihan di jendela bayar borongan. */
        .rk-borong {
            display: flex; flex-direction: column; gap: 6px;
            max-height: 320px; overflow-y: auto;
            padding: 8px; border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 12px;
            background: #f8fafc;
        }
        .rk-borong-baris {
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
            padding: 7px 10px; border-radius: 10px; background: #fff;
            border: 1px solid var(--dsb-tepi, #e9edf3); cursor: text;
        }
        .rk-borong-nama { flex: 1 1 220px; min-width: 0; font-size: .84rem; }
        .rk-borong-isian { flex: 0 0 170px; }
        .rk-borong-isi { margin-top: 9px; }

        /* Tombol dokumen tagihan: senyap saat belum ada, biru saat sudah.
           Ia berdiri tepat di bawah angkanya, jadi warnanya harus cukup
           pelan untuk tidak merebut perhatian dari angka itu sendiri. */
        .rk-dok {
            display: inline-flex; align-items: center; gap: 5px;
            flex: 0 0 auto; align-self: center;
            padding: 2px 8px; border: 1px dashed var(--dsb-tepi, #e9edf3);
            border-radius: 999px; background: transparent; cursor: pointer;
            font-size: .7rem; font-weight: 600; color: #94a3b8;
        }
        .rk-dok:hover { border-color: #93c5fd; color: #0369a1; }
        .rk-dok.is-ada {
            border-style: solid; border-color: #bae6fd;
            background: #f0f9ff; color: #0369a1;
        }

        /* Pemasukan: hijau, dan nominalnya bertanda plus. Satu-satunya angka
           di layar ini yang arahnya ke dalam, dan tanpa tanda ia terbaca
           sebagai biaya seperti angka lain di sekelilingnya. */
        .rk-masuk-nilai { color: var(--dsb-aman, #15803d); font-weight: 700; }
        .rk-masuk-catatan {
            display: inline-flex; align-items: flex-start; gap: 5px; margin-top: 3px;
            font-size: .76rem; color: var(--dsb-redup, #6b7280);
        }
        .rk-masuk-tabel { min-width: 760px; table-layout: fixed; }
        .rk-masuk-tabel thead th:nth-child(1) { width: 42%; }
        .rk-masuk-tabel thead th:nth-child(2) { width: 18%; }
        .rk-masuk-tabel thead th:nth-child(3) { width: 26%; }
        .rk-masuk-tabel thead th:nth-child(4) { width: 14%; }
        /* Uang dirata KANAN — kepala, isi, dan totalnya sekaligus. Angka
           rupiah yang rata kiri tidak bisa dituruni mata: digitnya tidak
           pernah berdiri di kolom yang sama, dan total di bawah berhenti
           sejajar dengan angka yang dijumlahkannya. */
        .rk-masuk-tabel thead th:nth-child(2),
        .rk-masuk-tabel tbody td:nth-child(2),
        .rk-masuk-tabel tfoot td:nth-child(2) { text-align: right; }
        .rk-masuk-tabel thead th:nth-child(4) { text-align: right; }
        .rk-masuk-tabel tbody td { overflow-wrap: break-word; }
        .rk-masuk-tabel .dsb-tabel-aksi { display: flex; width: 100%; justify-content: flex-end; }
        @media (max-width: 767.98px) {
            .rk-masuk-tabel { table-layout: auto; }
            .rk-masuk-tabel thead th:nth-child(2),
            .rk-masuk-tabel tbody td:nth-child(2),
            .rk-masuk-tabel tfoot td:nth-child(2) { text-align: left; }
        }
        .rk-jluar-guna.is-masuk { border-color: #bbf7d0; background: #f0fdf4; }
        @media (max-width: 767.98px) {
            .rk-masuk-tabel { min-width: 0; }
        }

        /* Bilah saringan. */
        .rk-saring {
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
            border-bottom: 1px solid var(--dsb-tepi, #e9edf3);
        }
        .rk-saring-tombol { display: inline-flex; gap: 6px; flex-wrap: wrap; }
        .rk-saring-cip {
            padding: 5px 12px; border-radius: 999px; cursor: pointer;
            border: 1px solid var(--dsb-tepi, #e9edf3); background: #fff;
            font-size: .78rem; font-weight: 600; color: var(--dsb-redup, #6b7280);
            transition: background .12s, color .12s, border-color .12s;
        }
        .rk-saring-cip:hover { border-color: #c7d2fe; color: #4338ca; }
        .rk-saring-cip.is-nyala { background: #4f46e5; border-color: #4f46e5; color: #fff; }
        /* Tanpa batas lebar: bilah saringnya melebar penuh, dan kotak cari
           yang berhenti di 320px menyisakan lubang di kanan sementara
           tulisan di dalamnya justru terpotong. */
        .rk-saring-cari { position: relative; flex: 1 1 240px; min-width: 0; }
        .rk-saring-cari i {
            position: absolute; left: 11px; top: 50%; transform: translateY(-50%);
            color: var(--dsb-redup, #94a3b8); font-size: .85rem; pointer-events: none;
        }
        .rk-saring-cari .dsb-isian { padding-left: 32px; }
        .rk-saring-lepas {
            border: 0; background: transparent; padding: 0; cursor: pointer;
            color: #4f46e5; font-weight: 700; text-decoration: underline;
        }
        /* Didorong ke tepi kanan dan disejajarkan ke tengah kalimatnya.
           flex: 0 0 auto supaya ia tidak ikut melar; di layar sempit
           .rk-guna yang ber-flex-wrap menurunkannya sendiri. */
        .rk-guna-tombol { margin-left: auto; align-self: center; flex: 0 0 auto; }
        @media (max-width: 575.98px) {
            .rk-guna-tombol { margin-left: 0; }
        }

        /* "Di luar RAB" sebagai SIFAT baris, bukan lencana keadaan — dan
           berdiri di sebelah NAMANYA, karena itu yang pertama dibaca. */
        .rk-tag-luar {
            padding: 1px 8px; border-radius: 999px; font-weight: 700;
            font-size: .68rem; white-space: nowrap;
            background: #fff7ed; color: var(--dsb-awas, #b45309);
        }
        /* Hemat: keterangan tentang angkanya, bukan keadaan barisnya. */
        .rk-hemat {
            display: block; margin-top: 3px;
            font-size: .72rem; font-weight: 600; color: var(--dsb-aman, #15803d);
        }

        /* Rasio dibayar/tagihan dibaca sebagai PANJANG, bukan sebagai angka. */
        .rk-bilah {
            display: block; width: 100%; max-width: 110px; height: 4px; margin: 5px 0 3px auto;
            border-radius: 999px; background: var(--dsb-tepi, #e9edf3); overflow: hidden;
        }
        .rk-bilah-isi { display: block; height: 100%; background: #4f46e5; border-radius: 999px; }
        .rk-bilah-isi.is-lebih { background: var(--dsb-awas, #b45309); }

        /* Catatan baris: garis tipis yang baru jadi kotak saat disentuh.
           Dua puluh kotak berbingkai penuh di kolom nama membuat tabel
           terbaca seperti borang kosong, padahal yang terisi biasanya satu
           dua baris. */
        /* Empat benda sebaris — PIC, jatuh tempo, catatan, tombol dokumen —
           dan di kolom selebar 330px keempatnya tidak muat tanpa dipepet.
           Dipepet, "Berto" tercetak "Bertc" dan tanggalnya terpotong di
           tengah: keterangan yang terpotong lebih buruk daripada keterangan
           yang turun satu baris. Jadi barisnya BOLEH patah sekarang, dengan
           jarak antar-baris yang rapat supaya keempatnya tetap terbaca
           sebagai satu kelompok. */
        .rk-isian-senyap {
            display: flex; width: 100%; flex-wrap: wrap;
            gap: 3px 14px; margin-top: 2px;
        }
        .rk-isian-senyap .rk-isian-tipis { min-width: 0; }
        .rk-isian-senyap .is-pic { flex: 0 1 90px; min-width: 64px; }
        /* Dipilih lewat KELASNYA, bukan lewat :last-child: begitu ada tombol
           dokumen sesudahnya, catatan berhenti jadi anak terakhir dan
           diam-diam kehilangan lebarnya. */
        .rk-isian-senyap .is-catatan { flex: 1 1 140px; min-width: 110px; }
        /* Kotak tanggal tidak punya "placeholder": kosong pun ia menampilkan
           dd/mm/yyyy. Diredupkan sampai disentuh supaya ia tidak terbaca
           sebagai isian yang menuntut diisi di SETIAP baris. */
        /* flex-shrink NOL: tanggal yang menyusut terpotong di tengah
           ("06/1"), dan tanggal setengah tidak berarti apa-apa. */
        .rk-isian-senyap .is-tempo {
            flex: 0 0 122px; color: #cbd5e1; font-size: .72rem;
        }
        .rk-isian-senyap .is-tempo:hover, .rk-isian-senyap .is-tempo:focus,
        .rk-isian-senyap .is-tempo:valid { color: var(--dsb-teks, #1f2937); }


        .rk-isian-catatan, .rk-isian-tipis {
            /* align-self: kolom teksnya ber-align-items: flex-start, jadi
               kotak selebar 100% tetap menyusut sampai selebar
               tulisannya — dan ajakan "+ catatan…" terpotong di tengah. */
            width: 100%; align-self: stretch; min-width: 0; padding: 3px 0;
            border: 0; border-bottom: 1px dashed transparent; background: transparent;
            font-size: .76rem; color: var(--dsb-teks, #1f2937); outline: none;
        }
        .rk-isian-catatan::placeholder, .rk-isian-tipis::placeholder { color: #cbd5e1; font-style: italic; }
        .rk-isian-catatan:hover, .rk-isian-tipis:hover { border-bottom-color: var(--dsb-tepi, #e9edf3); }
        .rk-isian-catatan:focus, .rk-isian-tipis:focus {
            border-bottom-color: #818cf8; border-bottom-style: solid;
        }

        /* Kotak yang ketikannya belum tersimpan. Warnanya sama dengan lencana
           "belum disimpan" supaya keduanya terbaca sebagai satu peringatan,
           bukan dua hal yang kebetulan bersamaan. */
        .dsb-isian.is-kotor {
            border-color: #fcd34d !important; background: #fffbeb;
        }
        .rk-lencana-kotor { animation: rk-kedip 1.6s ease-in-out infinite; }
        @keyframes rk-kedip { 0%, 100% { opacity: 1 } 50% { opacity: .55 } }
        @media (prefers-reduced-motion: reduce) {
            .rk-lencana-kotor { animation: none; }
        }

        /* Panel PERBAIKAN dibedakan dari panel "catat pembayaran": keduanya
           berisi kotak yang sama persis, dan yang mengira sedang menambah
           padahal sedang memperbaiki akan mencatat uang keluar dua kali. */
        /* Panel ini duduk di DALAM baris pembayaran, dan baris itu flex —
           tanpa basis 100% ia selebar isinya saja, dan separuh kanan
           barisnya tinggal kosong. Sama seperti .rk-unggah. */
        .rk-tambah.is-ubah {
            flex: 1 1 100%; width: 100%;
            margin-top: 9px; padding: 11px 14px;
            border-top: 0; border-left: 3px solid #818cf8;
            border-radius: 0 10px 10px 0; background: #f5f6ff;
        }

        .rk-bayar-daftar { display: flex; flex-direction: column; gap: 6px; margin-top: 11px; }
        .rk-bayar {
            display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
            padding: 7px 10px; border-radius: 10px; background: #f8fafc;
            border: 1px solid var(--dsb-tepi, #e9edf3); font-size: .82rem;
        }
        /* Uang yang KEMBALI dibedakan warnanya: deretan angka yang semuanya
           terlihat sama membuat refund ikut terbaca sebagai uang keluar. */
        .rk-bayar.is-kembali { background: #f0fdf4; border-color: #bbf7d0; }
        /* Jenis pembayaran dijadikan LENCANA, bukan sekadar huruf tebal:
           deret pembayaran yang semuanya hitam-tebal harus dibaca kata demi
           kata, sedangkan warnanya terbaca sekilas. Hijaunya menyusul warna
           baris refund yang sudah ada, supaya dua penanda itu tidak pernah
           saling membantah. */
        .rk-bayar-jenis {
            padding: 3px 9px; border-radius: 999px; background: #eef2ff; color: #4338ca;
            font-size: .68rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
        }
        .rk-bayar.is-kembali .rk-bayar-jenis { background: #dcfce7; color: #15803d; }
        .rk-bayar-nominal { font-variant-numeric: tabular-nums; font-weight: 700; font-size: .9rem; }
        .rk-bayar-aksi { display: inline-flex; gap: 5px; margin-left: auto; }

        .rk-bukti { display: inline-flex; align-items: center; gap: 5px; font-size: .74rem; }
        .rk-bukti.is-ada { color: #4f46e5; text-decoration: underline; }
        /* Yang BELUM ada bukti disebut, bukan dibiarkan kosong: baris tanpa
           penanda terbaca sebagai baris yang lengkap. */
        .rk-bukti.is-kosong {
            padding: 3px 9px; border-radius: 999px; font-weight: 600;
            background: #fffbeb; color: var(--dsb-awas, #b45309);
        }

        /* Deret pratinjau lembar bukti, dibaki jadi SATU benda. Lima ubin
           yang berdiri lepas di tengah baris terbaca seperti stiker yang
           tercecer; begitu dibingkai, ia jadi satu kolom "bukti" yang punya
           batas awal dan akhir. */
        .rk-lembar {
            display: inline-flex; align-items: center; gap: 5px; flex-wrap: wrap;
            padding: 4px; border-radius: 13px;
            background: #fff; border: 1px solid var(--dsb-tepi, #e9edf3);
        }
        /* Tanpa satu pun ubin, bakinya cuma jadi bingkai kedua di sekeliling
           lencana "belum ada bukti" — dua kotak bertumpuk untuk satu kalimat. */
        .rk-lembar.is-hampa { padding: 0; background: transparent; border-color: transparent; }

        /* Ubin persegi, bukan gambar seukuran aslinya: kwitansi potret dan
           struk memanjang berdampingan akan membuat tinggi barisnya
           melompat-lompat, dan deret pembayaran yang tadinya sejajar jadi
           patah-patah. object-fit menyeragamkan bingkainya tanpa menggepengkan
           isinya. */
        /* Ukurannya juga ditulis sebagai ATRIBUT width/height pada <img>-nya,
           dan itu bukan pengulangan yang malas: kalau lembar gaya ini sampai
           tidak terpakai — halaman lama yang memegang markah baru, misalnya —
           gambar bukti 1920px akan tergambar sebesar aslinya di tengah
           layar. Atribut ukuran tetap berlaku tanpa satu baris CSS pun, dan
           sekalian menahan layar tidak melompat sementara gambarnya dimuat. */
        .rk-ubin {
            position: relative; display: block; width: 46px; height: 46px; padding: 0;
            overflow: hidden; border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 10px;
            background: #f1f5f9; cursor: zoom-in;
            transition: border-color .14s, box-shadow .14s, transform .14s;
        }
        .rk-ubin img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .rk-ubin:hover, .rk-ubin:focus-visible {
            border-color: #818cf8; transform: translateY(-2px);
            box-shadow: 0 6px 14px rgb(79 70 229 / .22);
        }

        /* Ubin untuk lembar PDF. Bukan gambar, jadi tidak ada yang bisa
           dilihat sebelum dibuka — yang digambar ikonnya, bukan kotak abu
           kosong yang terbaca seperti gambar gagal dimuat. */
        .rk-ubin-pdf {
            display: flex; align-items: center; justify-content: center;
            width: 100%; height: 100%;
            background: #fef2f2; color: #b91c1c; font-size: 1.15rem;
        }

        /* Lapis kaca pembesar. Ubin gambar tidak terlihat seperti tombol;
           tanpa penanda ini ia terbaca sebagai hiasan dan tidak ada yang
           mengkliknya. Ia hanya terbit saat disentuh supaya tidak menutupi
           gambar yang justru hendak dilihat. */
        .rk-ubin-kaca {
            position: absolute; inset: 0; display: flex;
            align-items: center; justify-content: center;
            background: rgb(49 46 129 / .55); color: #fff; font-size: .8rem;
            opacity: 0; transition: opacity .14s; pointer-events: none;
        }
        .rk-ubin:hover .rk-ubin-kaca, .rk-ubin:focus-visible .rk-ubin-kaca { opacity: 1; }

        /* Nomor lembar, hanya saat lembarnya lebih dari satu — angka "1"
           sendirian pada pembayaran berbukti selembar cuma menambah ramai.
           Nomornya cocok dengan judul di kaca pembesar ("· lembar 3"), jadi
           yang mengunduh tahu lembar mana yang sedang dipegangnya. */
        .rk-ubin-no {
            position: absolute; left: 0; bottom: 0; min-width: 16px; padding: 0 4px;
            display: none; align-items: center; justify-content: center;
            background: rgb(15 23 42 / .68); color: #fff; border-top-right-radius: 7px;
            font-size: .6rem; font-weight: 700; line-height: 15px;
        }
        .rk-lembar.is-jamak .rk-ubin-no { display: flex; }

        /* Bingkai hanya untuk lembar TAMBAHAN: tombol lepasnya menempel di
           pojoknya, dan lembar utama memang tidak punya tombol itu — ia
           diganti, bukan dilepas. */
        .rk-ubin-bingkai { position: relative; display: inline-block; line-height: 0; }
        /* Tombol lepasnya DI DALAM ubin, bukan menjorok keluar: lima bulatan
           merah yang menggantung di pojok saling bertindihan dengan ubin
           sebelahnya, dan deret buktinya terbaca seperti peringatan padahal
           tidak ada yang salah. Merahnya disimpan untuk saat tombolnya
           benar-benar disentuh. */
        .rk-ubin-lepas {
            position: absolute; top: 3px; right: 3px; z-index: 1;
            display: inline-flex; align-items: center; justify-content: center;
            width: 16px; height: 16px; padding: 0; border: 0;
            border-radius: 50%; background: rgb(15 23 42 / .6); color: #fff;
            font-size: .55rem; line-height: 1; cursor: pointer;
            transition: background .14s;
        }
        /* Terlihat tanpa hover: di layar sentuh tidak ada hover sama sekali,
           dan tombol yang baru muncul saat disentuh tidak pernah ditemukan. */
        .rk-ubin-lepas:hover, .rk-ubin-lepas:focus-visible { background: #dc2626; }

        /* Garis pemisah supaya hitungan "diganti n×" tidak terbaca sebagai
           keterangan ubin yang kebetulan berdiri di sebelahnya. */
        .rk-diganti {
            padding: 0 7px; font-size: .68rem; font-weight: 700;
            color: var(--dsb-redup, #6b7280);
        }
        .rk-ubin + .rk-diganti, .rk-ubin-bingkai + .rk-diganti {
            margin-left: 2px; padding-left: 9px;
            border-left: 1px solid var(--dsb-tepi, #e9edf3);
        }

        /* KACA PEMBESAR. z-index di atas kerai jendela "pengeluaran di luar
           RAB" (1055/1056) supaya ia tidak pernah terbit di belakangnya, dan
           di bawah SweetAlert (1060) supaya konfirmasi "lepas lembar" tetap
           bisa dibaca. */
        .rk-kaca {
            position: fixed; inset: 0; z-index: 1058;
            display: flex; align-items: center; justify-content: center;
            padding: 18px; background: rgb(15 23 42 / .72);
            backdrop-filter: blur(2px);
        }
        .rk-kaca[x-cloak] { display: none; }
        .rk-kaca-kotak {
            display: flex; flex-direction: column; gap: 0;
            width: min(960px, 100%); max-height: 100%;
            border-radius: 16px; overflow: hidden; background: #fff;
            box-shadow: 0 24px 60px rgb(15 23 42 / .4);
        }
        .rk-kaca-kepala {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; flex-wrap: wrap; padding: 12px 14px;
            border-bottom: 1px solid var(--dsb-tepi, #e9edf3); background: #fff;
        }
        .rk-kaca-teks { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .rk-kaca-judul {
            font-weight: 700; font-size: .9rem; color: var(--dsb-teks, #1f2937);
            overflow-wrap: anywhere;
        }
        .rk-kaca-petunjuk {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: .72rem; color: var(--dsb-redup, #94a3b8);
        }
        .rk-kaca-aksi { display: inline-flex; gap: 7px; flex-wrap: wrap; align-items: center; }
        .rk-kaca-geser {
            display: inline-flex; align-items: center; gap: 4px;
            padding-right: 7px; margin-right: 2px;
            border-right: 1px solid var(--dsb-tepi, #e9edf3);
        }
        .rk-kaca-hitung {
            min-width: 38px; text-align: center; font-size: .74rem; font-weight: 700;
            font-variant-numeric: tabular-nums; color: var(--dsb-redup, #6b7280);
        }
        .rk-kaca-isi {
            flex: 1 1 auto; min-height: 0; overflow: auto;
            display: flex; align-items: center; justify-content: center;
            padding: 18px; background: #f1f5f9; cursor: zoom-in;
        }
        /* Kanvasnya KELABU MUDA, bukan hitam. Hitam memang lazim untuk foto,
           tetapi yang dibuka di sini kwitansi — kertas putih di atas latar
           hitam menyilaukan, dan jendelanya jadi benda asing di tengah layar
           yang seluruhnya terang. */
        .rk-kaca-isi img {
            max-width: 100%; max-height: 72vh; object-fit: contain;
            background: #fff; border-radius: 10px;
            box-shadow: 0 10px 28px rgb(15 23 42 / .16);
        }
        .rk-kaca-isi.is-pdf { padding: 0; cursor: default; display: block; }
        .rk-kaca-isi.is-pdf iframe { width: 100%; height: 72vh; border: 0; display: block; }

        /* Ukuran asli: kwitansi tulisan tangan sering tidak terbaca pada
           lebar jendela, dan memperbesarnya di tab baru kehilangan tombol
           unduhnya. */
        .rk-kaca-isi.is-penuh { cursor: zoom-out; align-items: flex-start; justify-content: flex-start; }
        .rk-kaca-isi.is-penuh img { max-width: none; max-height: none; }

        @media (max-width: 575.98px) {
            .rk-kaca { padding: 0; }
            .rk-kaca-kotak { width: 100%; height: 100%; max-height: 100%; border-radius: 0; }
            .rk-kaca-isi img { max-height: none; }
        }

        /* Baris sendiri di bawah angkanya, bukan disisipkan di deretnya:
           catatan panjangnya tidak tentu, dan yang disambung di tengah deret
           mendorong bukti serta tombolnya ke baris berikutnya — deret uang
           yang tadinya sejajar jadi patah-patah. */
        .rk-bayar-catatan {
            flex: 1 1 100%; display: flex; align-items: flex-start; gap: 6px;
            margin-top: 2px; padding-top: 6px; border-top: 1px dashed var(--dsb-tepi, #e9edf3);
            color: var(--dsb-redup, #6b7280); font-size: .78rem; line-height: 1.45;
            overflow-wrap: anywhere;
        }
        .rk-bayar-catatan i { color: #94a3b8; margin-top: 2px; flex-shrink: 0; }

        .rk-unggah { flex: 1 1 100%; display: flex; flex-direction: column; gap: 6px; margin-top: 6px; }
        .rk-unggah-aksi { display: flex; justify-content: flex-end; gap: 8px; flex-wrap: wrap; margin-top: 10px; }

        /* Dua bagian dipisahkan garis, bukan cuma dijejer: keduanya berisi
           kotak berkas yang mirip, dan yang dibedakan di sini justru
           AKIBATNYA — menambah membiarkan semuanya tampil, mengganti
           mengarsipkan yang lama. */
        .rk-unggah-bagian { display: flex; flex-direction: column; gap: 5px; }
        .rk-unggah-bagian + .rk-unggah-bagian {
            margin-top: 10px; padding-top: 10px;
            border-top: 1px dashed var(--dsb-tepi, #e9edf3);
        }
        .rk-unggah-judul { font-weight: 700; font-size: .8rem; color: var(--dsb-teks, #1f2937); }

        .rk-tambah {
            margin-top: 11px; padding-top: 11px;
            border-top: 1px dashed var(--dsb-tepi, #e9edf3);
        }
        .rk-tambah-rak { display: flex; flex-wrap: wrap; gap: .6rem; align-items: flex-end; }
        /* Medannya MELEBAR mengisi barisnya. Dipatok 170px, tiga kotak di
           panel perbaikan berhenti di sepertiga lebar dan sisanya kosong
           melompong — borang yang terlihat setengah jadi. */
        .rk-tambah-rak > .rk-medan { flex: 1 1 170px; }

        /* Tombol di kepala bagian didorong ke tepi kanan; di ponsel ia turun
           jadi tombol selebar kartu. */
        .rk-kepala-aksi { margin-left: auto; display: inline-flex; align-items: center; gap: 8px; }
        @media (max-width: 575.98px) {
            .rk-kepala-aksi { width: 100%; margin-left: 0; }
            .rk-kepala-aksi .dsb-tombol { width: 100%; justify-content: center; }
        }

        .rk-selisih.is-luar { background: #fffdf7; border-color: #fcd9a4; color: #92400e; }
        .rk-meta-luar { color: var(--dsb-awas, #b45309); }

        /* Jarak antar-medan di dalam jendela. Tanpa ini medan-medan menempel
           satu sama lain: label baris berikutnya duduk persis di bawah kotak
           isian baris sebelumnya, dan keduanya terbaca sebagai satu blok. */
        .rk-jendela-isi { display: flex; flex-direction: column; gap: 18px; }
        /* Jarak label ke kotaknya sendiri. Bawaan bahasa rupa 7px, dan
           dengan label yang tebal itu membuat keduanya terbaca sebagai satu
           benda yang menempel. Yang menentukan bukan angka mutlaknya
           melainkan PERBANDINGANNYA dengan jarak antar-medan di atas: label
           harus jelas lebih dekat ke kotaknya sendiri daripada ke kotak di
           atasnya, kalau tidak ia terbaca milik keduanya. */
        .rk-jendela-isi .dsb-medan { gap: 10px; }
        /* Dua tindakan yang BERLAWANAN arti dipisahkan garis, bukan cuma
           dijejer: menambah membiarkan semuanya tampil, mengganti
           mengarsipkan yang lama. Jaraknya dibuat LEBIH lega daripada jarak
           antar-medan biasa — tombol dan judul bagian berikutnya yang cuma
           berjarak sekian piksel terbaca sebagai satu kelompok, dan tombol
           itu lalu tampak milik judul di bawahnya. */
        .rk-jendela-pisah {
            margin-top: 8px; padding-top: 22px;
            border-top: 1px dashed var(--dsb-tepi, #e9edf3);
        }
        .rk-jendela-rak { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px 16px; }
        @media (max-width: 575.98px) {
            .rk-jendela-rak { grid-template-columns: minmax(0, 1fr); }
        }
        /* Bagian "sudah dibayar" dipisahkan garis, bukan dibiarkan menyambung
           dengan medan di atasnya: yang di atas menjelaskan UANG KELUARNYA,
           yang di bawah menjelaskan UANGNYA SUDAH PINDAH ATAU BELUM — dua
           pertanyaan berbeda yang kalau menyatu terbaca sebagai satu daftar
           isian panjang tanpa ujung. */
        /* Jaraknya HARUS sama dengan .rk-jendela-isi di atasnya.
           Bagian ini pembungkus tersendiri, jadi jarak antar-medan milik
           jendela tidak sampai ke dalamnya — dan selama angkanya berbeda,
           separuh bawah jendela terasa lebih rapat daripada separuh atas
           tanpa ada yang bisa menunjuk sebabnya. */
        .rk-jluar-bayar {
            display: flex; flex-direction: column; gap: 18px;
            padding-top: 18px; border-top: 1px dashed var(--dsb-tepi, #e9edf3);
        }
        .rk-jluar-centang { display: flex; align-items: flex-start; gap: 10px; cursor: pointer; margin: 0; }
        .rk-jluar-centang input { margin-top: 3px; width: 17px; height: 17px; flex-shrink: 0; accent-color: #7c3aed; }
        .rk-jluar-centang > span { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .rk-jluar-centang strong { font-size: .88rem; color: var(--dsb-tinta, #1c1f26); }

        .rk-jluar-guna {
            display: flex; align-items: flex-start; gap: 8px;
            padding: 10px 12px; border-radius: 11px;
            background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534;
            font-size: .8rem; line-height: 1.5;
        }
        .rk-jluar-guna i { margin-top: 2px; flex-shrink: 0; }

        /* Kaki jendela: tombolnya tetap di kanan walau keterangannya melipat.
           .dsb-jendela-kaki ber-flex-wrap, dan anak tunggal yang sudah
           melipat jatuh ke flex-start — tombol keputusan berakhir di kiri
           bawah, tempat yang tidak pernah dicari mata. */
        .rk-jluar-kaki { flex-wrap: nowrap; align-items: center; }
        .rk-jluar-kaki .dsb-jendela-kaki-ket { flex: 1 1 auto; align-items: flex-start; }
        .rk-jluar-kaki .dsb-jendela-kaki-ket i { margin-top: 2px; flex-shrink: 0; }
        .rk-jluar-kaki .dsb-jendela-aksi { flex: 0 0 auto; flex-wrap: nowrap; }
        .rk-jluar-kaki .dsb-tombol { min-width: 104px; }
        @media (max-width: 575.98px) {
            .rk-jluar-kaki { flex-wrap: wrap; }
            .rk-jluar-kaki .dsb-jendela-aksi { width: 100%; }
            .rk-jluar-kaki .dsb-tombol { flex: 1 1 0; min-width: 0; }
        }
    </style>
    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
