@section('title')
Pendaftaran Trip || lemon
@stop

<div>
    {{-- Kerangka mengikuti Pesanan Toko (bahasa rupa dsb-*), supaya dua
         daftar yang dikerjakan orang yang sama tidak perlu dipelajari dua
         kali. Kartu tab dipakai bersama lewat partial — satu rupa, satu
         definisi. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    @php
        $bolehKesehatan = auth()->user()->hasPermission('view_orcha_kesehatan');
        $adaSaringan = $this->adaSaringan();
        $warnaTab = $tabs[$tabAktif][2] ?? '#7c3aed';
        $targetMuat = 'cari,filterPaket,setTab,bersihkanSaringan,keHalaman';
    @endphp

    <div class="dsb pd-daftar">
        @include('livewire.pages.admin.orcha.partials.tab-pemesanan')

        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Pendaftaran Trip</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        Semua orang yang mendaftar trip — dari website maupun yang Anda masukkan sendiri.
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.pendaftaran.daftarkan') }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #16a34a"
                    title="Masukkan rombongan yang sudah sepakat lewat WhatsApp">
                    <i class="bi bi-person-plus"></i><span>Daftarkan Rombongan</span>
                </a>

                {{-- Jalan ke daftar tunggu, dari tempat pertanyaannya muncul.

                     Antrean sudah punya layarnya sendiri, tetapi tidak ada
                     jalan ke sana dari sini — padahal saat yang orang teringat
                     daftar tunggu adalah saat ia baru membatalkan satu
                     pendaftaran dan satu kursi menganggur. Saringannya ikut
                     dibawa supaya yang terbuka antrean rombongan yang sama. --}}
                {{-- Tanggal rombongan ikut dibawa saat ada yang disaring.

                     Saat yang orang teringat daftar tunggu adalah saat ia baru
                     membatalkan satu pendaftaran dan satu kursi menganggur —
                     dan yang ia butuhkan pada saat itu bukan daftar antrean,
                     melainkan kalimat yang siap dikirim lengkap dengan
                     tanggalnya. --}}
                @php
                    $rombonganTerpilih = collect($this->keberangkatanPaket())
                        ->firstWhere('id', (int) $this->filterKeberangkatan);
                @endphp

                <a href="{{ route('admin.orcha.daftar-tunggu', array_filter([
                        'paket_id' => $this->filterPaket,
                        'tawarkan' => $rombonganTerpilih['rentang_tanggal'] ?? null,
                    ])) }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #7c3aed"
                    title="{{ $rombonganTerpilih
                        ? 'Tawarkan kursi rombongan '.$rombonganTerpilih['rentang_tanggal'].' ke yang mengantre'
                        : 'Orang yang menunggu kursi — tawarkan ke mereka begitu ada yang membatalkan' }}">
                    <i class="bi bi-hourglass-split"></i>
                    <span>{{ $rombonganTerpilih ? 'Tawarkan ke Daftar Tunggu' : 'Daftar Tunggu' }}</span>
                </a>

                {{-- Pembagian kursi & kamar, muncul hanya setelah satu
                     rombongan dipilih.

                     Satuannya rombongan: tanpa saringan itu, tombol ini tidak
                     punya satuan untuk dibagi — dan tombol yang menanyakan
                     "rombongan mana?" setelah ditekan lebih buruk daripada
                     tombol yang belum ada. --}}
                @if ($this->filterKeberangkatan !== '')
                    <a href="{{ route('admin.orcha.pembagian', $this->filterKeberangkatan) }}"
                        wire:navigate class="dsb-tombol is-lembut" style="--ikon: #0284c7"
                        title="Bagi tempat duduk bus dan kamar hotel untuk rombongan yang sedang disaring">
                        <i class="bi bi-grid-3x3-gap"></i><span>Bagi Kursi &amp; Kamar</span>
                    </a>
                @endif

                {{-- ===== BERKAS YANG BISA DIUNDUH, DALAM SATU LACI =====

                     Tiga tombol unduh berjajar di kepala halaman berarti tiga
                     hal yang harus dibaca sebelum menekan satu — dan ketiganya
                     berbunyi mirip. Dikelompokkan, dengan kalimat yang menyebut
                     UNTUK SIAPA berkasnya, bukan nama berkasnya. --}}
                <details class="pd-laci">
                    <summary class="dsb-tombol is-lembut" style="--ikon: #0284c7">
                        <i class="bi bi-download"></i><span>Unduh</span>
                        <i class="bi bi-chevron-down" style="font-size:.7rem"></i>
                    </summary>

                    <div class="pd-laci-isi">
                        @if ($bolehKesehatan)
                            <span class="pd-laci-judul">Untuk tour leader di lapangan</span>

                            <a href="{{ route('admin.orcha.pendaftaran.manifes', $this->saringanTampil()) }}">
                                <i class="bi bi-filetype-pdf" style="color:#dc2626"></i>
                                {{-- "Manifes" kata kami, bukan kata admin.

                                     Yang mencari berkas ini admin yang tidak
                                     setiap hari memakai aplikasi, dan ia
                                     mencari "daftar peserta". Yang memakainya
                                     tour leader — jadi disebut untuk siapa. --}}
                                Unduh Daftar Peserta untuk tour leader (PDF)
                                <small>dibawa berdiri — dikelompokkan per titik jemput</small>
                            </a>

                            <a href="{{ route('admin.orcha.pendaftaran.manifes.excel', $this->saringanTampil()) }}">
                                <i class="bi bi-file-earmark-spreadsheet" style="color:#16a34a"></i>
                                Unduh Daftar Peserta untuk tour leader (Excel)
                                <small>isinya sama persis — untuk disaring di laptop</small>
                            </a>
                        @endif

                        <span class="pd-laci-judul">Untuk kantor</span>

                        <a href="{{ route('admin.orcha.pendaftaran.rekap', $this->saringanTampil()) }}">
                            <i class="bi bi-cash-stack" style="color:#0284c7"></i>
                            Rekap uang per pemesanan (Excel)
                            <small>tanpa data kesehatan</small>
                        </a>
                    </div>
                </details>

            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== TAB ==================

             Dua kelompok, dan pemisahannya disengaja: yang atas cara MELIHAT
             daftar, yang bawah DAFTAR PEKERJAAN. Digabung, "Perlu ditelepon"
             tenggelam jadi salah satu pilihan menonton — padahal ia
             satu-satunya yang uangnya bisa hangus kalau didiamkan. --}}
        <div class="dsb-rak dsb-bagian">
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
                                        [$label, $ikon, $warna] = $tabs[$kunci];
                                        $angka = $jumlahTab[$kunci] ?? null;
                                        $iniAktif = $tabAktif === $kunci;
                                    @endphp
                                    <button type="button" wire:click="setTab('{{ $kunci }}')" style="--c: {{ $warna }}"
                                        class="pt-kartu-tab {{ $iniAktif ? 'is-aktif' : '' }} {{ $angka === 0 ? 'is-nol' : '' }}"
                                        aria-pressed="{{ $iniAktif ? 'true' : 'false' }}">
                                        <span class="pt-kartu-ikon"><i class="bi {{ $ikon }}"></i></span>
                                        <span class="pt-kartu-teks">
                                            {{-- Angkanya hilang, bukan jadi "0", bila Orcha belum
                                                 mengirimnya: nol yang keliru lebih buruk daripada
                                                 tidak ada angka sama sekali. --}}
                                            <span class="pt-kartu-angka">
                                                {{ $angka === null ? '–' : (999 < $angka ? '999+' : number_format($angka, 0, ',', '.')) }}
                                            </span>
                                            <span class="pt-kartu-label">{{ $label }}</span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </nav>
                    @endforeach
                </div>
            </div>

            {{-- ================== SARINGAN ================== --}}
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-isi">
                    <div class="pd-saring">
                        <div class="dsb-medan">
                            <label class="dsb-label">Cari orangnya</label>
                            @include('livewire.pages.admin.orcha.partials.cari', [
                                'petunjuk' => 'Nama, nomor WhatsApp, atau kode pendaftaran',
                                'rupa' => 'dsb',
                            ])
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="pd-paket">Keberangkatan</label>
                            <select id="pd-paket" wire:model.live="filterPaket" class="dsb-isian">
                                <option value="" @selected((string) $this->filterPaket === '')>Semua keberangkatan</option>
                                @foreach ($pilihanPaket as $paket)
                                    {{-- ?? null, bukan hiasan: tanggal_berangkat itu kolom
                                         PENINGGALAN di paket — tanggalnya sekarang hidup di
                                         keberangkatan. Begitu Orcha berhenti mengirimnya,
                                         membacanya langsung menjatuhkan SELURUH halaman daftar
                                         ke 500, bukan sekadar mengosongkan satu baris pilihan. --}}
                                    <option value="{{ $paket['id'] }}" @selected((string) $this->filterPaket === (string) $paket['id'])>
                                        {{ $paket['nama'] }}@if ($paket['tanggal_berangkat'] ?? null)
                                            · {{ \Carbon\Carbon::parse($paket['tanggal_berangkat'])->locale('id')->translatedFormat('d M Y') }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Saringan rombongan, satu tingkat di bawah paket.

                             Muncul hanya sesudah paketnya dipilih dan memang punya
                             lebih dari satu rombongan: menawarkan seluruh rombongan
                             dari semua paket sekaligus menghasilkan daftar panjang
                             yang tanggalnya tidak bisa dibedakan satu sama lain. --}}
                        @php $pilihanKb = $this->keberangkatanPaket(); @endphp

                        @if (1 < count($pilihanKb))
                            <div class="dsb-medan">
                                <label class="dsb-label" for="pd-rombongan">Rombongan</label>
                                <select id="pd-rombongan" wire:model.live="filterKeberangkatan" class="dsb-isian">
                                    <option value="" @selected($this->filterKeberangkatan === '')>Semua rombongan</option>
                                    @foreach ($pilihanKb as $kb)
                                        <option value="{{ $kb['id'] }}" @selected($this->filterKeberangkatan === (string) $kb['id'])>
                                            {{ $kb['rentang_tanggal'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        {{-- Pemilih urutan, berlabel dan bertulisan penuh.

                             Kepala kolom yang bisa diklik juga ada (lihat
                             tabelnya), tetapi tidak terlihat bisa diklik sampai
                             dicoba — dan admin yang belum pernah mencobanya
                             tidak akan menemukan urutan sama sekali. --}}
                        <div class="dsb-medan">
                            <label class="dsb-label" for="pd-urut">Urutkan</label>
                            <select id="pd-urut" wire:model.live="urut" class="dsb-isian">
                                @foreach ($pilihanUrut as $kunci => $pilihan)
                                    <option value="{{ $kunci }}" @selected($urut === $kunci)>{{ $pilihan[0] }}</option>
                                @endforeach
                            </select>
                        </div>

                    </div>

                    {{-- Bilah "sedang disaring" — beserta tombol pembersihnya.

                         Tombolnya DULU jadi medan keempat di baris saringan, dan di
                         sana ia satu-satunya benda tanpa label: ia menuntut satu petak
                         penuh untuk tombol selebar 205px dan menyisakan lubang di
                         sebelahnya, atau terlempar sendirian ke baris kedua saat
                         medannya bertambah. Di sini ia menempel pada kalimat yang
                         menerangkan kenapa ia ada.

                         Bilahnya kini muncul untuk SETIAP saringan hidup, bukan hanya
                         bagi yang boleh melihat kesehatan: dulu syaratnya
                         $adaSaringan && $bolehKesehatan, dan tombol pembersihnya
                         berdiri terpisah. Menggabungkan keduanya tanpa melonggarkan
                         syaratnya akan MENGHILANGKAN tombol itu bagi admin tanpa izin
                         kesehatan — kehilangan yang tidak ada hubungannya dengan izin
                         apa pun. Kalimat unduhannya yang bersyarat, bukan bilahnya. --}}
                    @if ($adaSaringan)
                        <div class="pd-catatan">
                            {{-- Ikon DI DALAM kalimatnya, bukan di sebelahnya.

                                 Sebagai anak bilah, tingginya cuma satu baris sementara
                                 barisnya setinggi tombol (41px) — ditambat ke atas ia
                                 melayang 14px di atas huruf pertama (terukur), dan
                                 dipusatkan ia melayang di tengah paragraf begitu
                                 kalimatnya dua baris. Di dalam kalimat, ia duduk tepat
                                 pada baris pertama berapa pun panjang kalimatnya. --}}
                            <span>
                                <i class="bi bi-funnel-fill"></i>
                                Daftar sedang disaring.
                                @if ($bolehKesehatan)
                                    {{-- Akibat yang tidak terlihat dari layar: berkas yang
                                         diunduh mengikuti saringan yang sedang hidup. Tour
                                         leader yang membawa daftar hasil saringan lupa akan
                                         berdiri di parkiran dengan daftar yang kurang satu
                                         rombongan. --}}
                                    <strong>Unduh Daftar Peserta</strong> ikut tersaring juga —
                                    kosongkan dulu kalau tour leader butuh daftar lengkapnya.
                                @endif
                            </span>

                            <button type="button" wire:click="bersihkanSaringan"
                                class="dsb-tombol is-lembut pd-catatan-aksi">
                                <i class="bi bi-arrow-counterclockwise"></i><span>Tampilkan semua lagi</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ================== DAFTARNYA ================== --}}
        <div class="dsb-rak">
            <div class="dsb-kartu k-12" wire:loading.class="dsb-sedang-muat" wire:target="{{ $targetMuat }}">
                <div class="pt-daftar-kepala" style="--c: {{ $warnaTab }}">
                    <div class="pt-daftar-judul">
                        <b>{{ $tabs[$tabAktif][0] ?? 'Semua' }}</b>
                        <span>
                            @if (($meta['total'] ?? 0) > 0)
                                {{ number_format($meta['total'], 0, ',', '.') }} pendaftaran
                                @if ($tabAktif === 'perlu_ditagih')
                                    — sudah bayar DP, belum lunas, dan tanggalnya sudah dekat. Yang paling mepet di atas.
                                @endif
                            @else
                                Belum ada isinya
                            @endif
                        </span>
                    </div>
                </div>

                {{-- ===== RINGKASAN ROMBONGAN =====

                     Muncul hanya saat satu rombongan sedang disaring. Inilah
                     angka yang dipakai memutuskan rombongan jadi berangkat
                     atau tidak — dan sebelum ini admin merakitnya sendiri dari
                     daftar, satu baris demi satu baris. --}}
                @if ($ringkasanRombongan)
                    {{-- pb-0 DIGANTI: tanpa jarak bawah, pita ini menempel
                         rapat ke kepala tabel — terukur 0px — sehingga
                         "YANG MENDAFTAR" terbaca seolah bagian dari pita,
                         bukan judul kolom daftarnya. --}}
                    <div class="dsb-kartu-isi pd-ringkas-wadah">
                        <div class="pd-ringkas">
                            <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-calendar-event"></i></span>

                            <div class="pd-ringkas-judul">
                                <strong>Rombongan {{ $ringkasanRombongan['rentang_tanggal'] }}</strong>
                                <span>{{ $ringkasanRombongan['pendaftaran'] }} pemesanan</span>
                            </div>

                            <div class="pd-ringkas-angka">
                                <span>
                                    <small>Peserta</small>
                                    <b>{{ $ringkasanRombongan['peserta'] }}@if ($ringkasanRombongan['kuota'])<i>/{{ $ringkasanRombongan['kuota'] }}</i>@endif</b>
                                </span>

                                @if ($ringkasanRombongan['sisa_kursi'] !== null)
                                    <span>
                                        <small>Kursi sisa</small>
                                        <b class="{{ $ringkasanRombongan['sisa_kursi'] === 0 ? 'is-penuh' : '' }}">
                                            {{ $ringkasanRombongan['sisa_kursi'] }}
                                        </b>
                                    </span>
                                @endif

                                <span>
                                    <small>Sudah masuk</small>
                                    <b class="is-hijau">Rp {{ number_format($ringkasanRombongan['masuk'], 0, ',', '.') }}</b>
                                </span>

                                <span>
                                    <small>Masih kurang</small>
                                    <b class="{{ $ringkasanRombongan['kurang'] > 0 ? 'is-kurang' : 'is-hijau' }}">
                                        Rp {{ number_format($ringkasanRombongan['kurang'], 0, ',', '.') }}
                                    </b>
                                </span>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Urutan yang DITIMPA oleh tab pekerjaan.

                     Di tab "Perlu ditelepon", Orcha memaksa yang paling mepet
                     di atas apa pun yang dipilih di pemilih urutan — daftar
                     pekerjaan yang urutannya bisa diacak berhenti jadi daftar
                     pekerjaan. Disebut di sini supaya pemilih yang tampak
                     diabaikan tidak terbaca sebagai fitur yang rusak. --}}
                @if ($tabAktif === 'perlu_ditagih' && $urut !== 'terbaru')
                    <div class="dsb-kartu-isi pb-0">
                        <div class="pd-catatan">
                            <span>
                                <i class="bi bi-info-circle-fill"></i>
                                Di tab <strong>Perlu ditelepon</strong>, yang berangkatnya paling dekat
                                selalu di atas — pilihan urutan Anda dipakai sebagai pemisah saja.
                            </span>
                        </div>
                    </div>
                @endif

                {{-- ===== TINDAKAN UNTUK YANG DICENTANG =====

                     Mengabari dua puluh pendaftar satu rombongan sebelumnya
                     berarti membuka dua puluh halaman dan menyalin dua puluh
                     pesan. Yang disiapkan di sini bukan pengiriman massal —
                     WhatsApp tidak mengizinkannya dari peramban — melainkan
                     satu pesan yang sama beserta daftar nomornya, sehingga yang
                     tersisa menekan kirim satu per satu. --}}
                @if ($dipilih !== [])
                    <div class="dsb-kartu-isi pb-0">
                        <div class="pd-massal">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-check2-square"></i></span>

                            <div class="pd-massal-teks">
                                <strong>{{ count($dipilih) }} pendaftaran dicentang</strong>
                                @if (count($barisDipilih) < count($dipilih))
                                    {{-- Selisihnya DISEBUT. Admin yang mencentang lima
                                         lalu melihat tiga tautan perlu tahu dua sisanya
                                         ada di halaman sebelumnya — bukan menduga
                                         tautannya gagal dirakit. --}}
                                    <span>
                                        {{ count($barisDipilih) }} di halaman ini;
                                        {{ count($dipilih) - count($barisDipilih) }} lagi di halaman lain
                                        dan nomornya belum terbaca dari sini.
                                    </span>
                                @else
                                    <span>Semuanya ada di halaman ini.</span>
                                @endif
                            </div>

                            <div class="pd-massal-aksi">
                                <button type="button" class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                    wire:click="kosongkanPilihan">
                                    <i class="bi bi-x-circle"></i><span>Kosongkan</span>
                                </button>

                                {{-- Menggabungkan menuntut TEPAT DUA.

                                     Tombolnya tetap terlihat di luar itu supaya
                                     admin tahu fiturnya ada — yang ditolak
                                     adalah penekanannya, lengkap dengan
                                     sebabnya. Tombol yang baru muncul pada
                                     jumlah centangan tertentu tidak pernah
                                     ditemukan orang yang tidak mencarinya. --}}
                                @if (count($dipilih) === 2)
                                    <button type="button" class="dsb-tombol is-lembut" style="--ikon: #b45309"
                                        wire:click="bukaFormulirGabung"
                                        title="Satukan dua pemesanan yang sebenarnya satu rombongan">
                                        <i class="bi bi-union"></i><span>Gabungkan</span>
                                    </button>
                                @endif

                                <button type="button" class="dsb-tombol is-aman" wire:click="bukaKirimMassal">
                                    <i class="bi bi-whatsapp"></i><span>Siapkan pesan WhatsApp</span>
                                </button>
                            </div>
                        </div>

                        {{-- Menandai keadaan beberapa sekaligus.

                             "Batal" tidak ada di daftar ini: membatalkan melepas
                             kursi dan mengabari daftar tunggu, dan dua puluh
                             pembatalan dari satu salah klik tidak bisa
                             dibatalkan. Yang itu tetap satu per satu. --}}
                        @if ($pilihanKeadaanMassal !== [])
                            <div class="pd-massal-keadaan">
                                <span><i class="bi bi-tag"></i> Tandai semuanya sebagai</span>

                                <select wire:model="keadaanMassal" class="dsb-isian">
                                    <option value="" @selected($keadaanMassal === '')>— pilih keadaan —</option>
                                    @foreach ($pilihanKeadaanMassal as $kunci => $label)
                                        <option value="{{ $kunci }}" @selected($this->keadaanMassal === $kunci)>{{ $label }}</option>
                                    @endforeach
                                </select>

                                <button type="button" class="dsb-tombol is-lembut" style="--ikon: #7c3aed"
                                    x-data="{ tanya: @js('Keadaan '.count($dipilih).' pendaftaran yang dicentang akan diubah.') }"
                                    x-on:click="
                                        if (await window.orchaKonfirmasi(tanya, { judul: 'Tandai sekaligus?', tombol: 'Ya, tandai' })) {
                                            $wire.ubahKeadaanMassal();
                                        }
                                    ">
                                    <i class="bi bi-check2-all"></i><span>Terapkan</span>
                                </button>
                            </div>
                        @endif

                        {{-- Panel gabung: admin memilih mana yang BERTAHAN.

                             Tidak ditebak dari yang lebih tua atau yang lebih
                             banyak pesertanya — yang menentukan biasanya
                             kwitansi mana yang sudah terlanjur dikirim ke
                             pemesan, dan itu tidak terbaca dari data. --}}
                        @if ($bukaGabung && count($barisDipilih) === 2)
                            <div class="pd-massal-panel">
                                <div class="orcha-bagian-kepala">
                                    <div class="orcha-bagian-nomor"><i class="bi bi-union"></i></div>
                                    <div>
                                        <div class="orcha-bagian-judul">Pilih pendaftaran yang BERTAHAN</div>
                                        <div class="orcha-bagian-sub">
                                            Kode pemesanannya yang dipakai seterusnya. Pembayaran, riwayat
                                            kesehatan, dan nama peserta dari yang satunya dipindahkan ke sini,
                                            lalu barisnya dihapus. Kode yang hilang dicatat di catatan internal.
                                        </div>
                                    </div>
                                </div>

                                <div class="pd-gabung-pilih">
                                    @foreach ($barisDipilih as $satu)
                                        <button type="button" class="pd-gabung-kartu"
                                            x-data="{ tanya: @js('Pendaftaran yang satunya digabungkan ke '.$satu['kode'].' ('.$satu['nama'].'), lalu barisnya dihapus. Ini tidak bisa dibatalkan.') }"
                                            x-on:click="
                                                if (await window.orchaKonfirmasi(tanya, { judul: 'Gabungkan?', tombol: 'Ya, gabungkan' })) {
                                                    $wire.gabungkan({{ (int) $satu['id'] }});
                                                }
                                            ">
                                            <span class="orcha-kode">{{ $satu['kode'] }}</span>
                                            <strong>{{ $satu['nama'] }}</strong>
                                            <span>pakai kode ini</span>
                                        </button>
                                    @endforeach
                                </div>

                                <button type="button" class="dsb-tautan mt-2" wire:click="tutupFormulirGabung">
                                    <i class="bi bi-x"></i> Batal menggabungkan
                                </button>
                            </div>
                        @endif

                        @if ($bukaPesanMassal)
                            <div class="pd-massal-panel">
                                <label class="dsb-label">Pesan yang sama untuk semuanya</label>
                                <textarea rows="4" wire:model.live.debounce.400ms="pesanMassal"
                                    class="dsb-isian"></textarea>
                                <p class="pd-massal-ket">
                                    Tiap nama di bawah membuka percakapan WhatsApp-nya sendiri dengan pesan
                                    ini sudah terisi. Yang sudah Anda buka berubah warna, jadi tidak ada
                                    yang terlewat atau terkirim dua kali.
                                </p>

                                <div class="pd-massal-nomor">
                                    @foreach ($barisDipilih as $satu)
                                        @php
                                            $nomor = preg_replace('/^0/', '62', preg_replace('/\D/', '', $satu['whatsapp']));
                                        @endphp
                                        @if ($nomor !== '')
                                            <a class="pd-nomor" target="_blank" rel="noopener"
                                                href="https://api.whatsapp.com/send?phone={{ $nomor }}&text={{ rawurlencode($pesanMassal) }}"
                                                x-on:click="$el.classList.add('is-dibuka')">
                                                <i class="bi bi-whatsapp"></i>
                                                <span>{{ $satu['nama'] }}</span>
                                                <small>{{ $satu['kode'] }}</small>
                                            </a>
                                        @else
                                            <span class="pd-nomor is-mati" title="Nomor WhatsApp-nya belum terisi">
                                                <i class="bi bi-telephone-x"></i>
                                                <span>{{ $satu['nama'] }}</span>
                                                <small>tanpa nomor</small>
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                @if (count($daftar) === 0)
                    <div class="dsb-kartu-isi">
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon">
                                <i class="bi {{ $adaSaringan ? 'bi-funnel' : 'bi-inbox' }}"></i>
                            </span>
                            <p class="dsb-kosong-judul">
                                {{ $adaSaringan ? 'Tidak ada yang cocok' : 'Belum ada pendaftaran di sini' }}
                            </p>
                            <p class="dsb-kosong-ket">
                                {{ $adaSaringan
                                    ? 'Coba ganti kata pencarian atau pilih keberangkatan lain.'
                                    : 'Pendaftaran yang masuk lewat website akan muncul di sini sendiri.' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="dsb-tabel-bungkus">
                        <table class="dsb-tabel pd-tabel">
                            <thead>
                                <tr>
                                    {{-- Kolom centang.

                                         Lebarnya dipatok supaya tidak ikut
                                         melebar bersama nama: kolom centang
                                         yang melebar meninggalkan kotaknya
                                         jauh dari barisnya, dan yang diklik
                                         lalu bukan kotaknya. --}}
                                    <th class="pd-th-centang">
                                        <input type="checkbox" class="form-check-input"
                                            aria-label="Centang semua yang tampil"
                                            title="Centang semua yang tampil di halaman ini"
                                            @checked($idTampil !== [] && count(array_diff($idTampil, $dipilih)) === 0)
                                            wire:click="pilihSemuaTampil(@js($idTampil))">
                                    </th>

                                    {{-- Kepala yang bisa diurut.

                                         Memakai .dsb-tabel-urut milik bahasa
                                         rupa dasbor, yang sudah menyediakan
                                         keadaan "aktif" beserta panahnya —
                                         bukan tombol yang digambar ulang di
                                         sini dan lama-lama berbeda rupanya dari
                                         layar lain. --}}
                                    <th>
                                        <button type="button" wire:click="urutkanKolom('nama', 'nama_z')"
                                            class="dsb-tabel-urut {{ in_array($urut, ['nama', 'nama_z'], true) ? 'aktif' : '' }}"
                                            title="Urutkan menurut nama pemesan">
                                            Yang mendaftar
                                            <i class="bi {{ $urut === 'nama_z' ? 'bi-sort-alpha-up' : 'bi-sort-alpha-down' }}"></i>
                                        </button>
                                    </th>
                                    <th>Ikut trip</th>
                                    <th>
                                        <button type="button" wire:click="urutkanKolom('berangkat_dekat', 'berangkat_jauh')"
                                            class="dsb-tabel-urut {{ in_array($urut, ['berangkat_dekat', 'berangkat_jauh'], true) ? 'aktif' : '' }}"
                                            title="Urutkan menurut tanggal keberangkatan">
                                            Berangkat
                                            <i class="bi {{ $urut === 'berangkat_jauh' ? 'bi-sort-down-alt' : 'bi-sort-down' }}"></i>
                                        </button>
                                    </th>
                                    <th>Data kesehatan</th>
                                    <th>Keadaan</th>
                                    <th class="text-end">Buka</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daftar as $baris)
                                    @php
                                        $berangkat = $baris['tanggal_berangkat']
                                            ? \Carbon\Carbon::parse($baris['tanggal_berangkat'])->startOfDay()
                                            : null;
                                        $selisihHari = $berangkat ? now()->startOfDay()->diffInDays($berangkat, false) : null;
                                        $terisi = (int) ($baris['kesehatan_terisi'] ?? 0);
                                        $totalPeserta = max(1, (int) $baris['jumlah_peserta']);
                                        $lengkap = $baris['kesehatan_lengkap'] ?? false;
                                        $titikJemput = $baris['jemput_per_titik'] ?? [];
                                        $angsuran = $baris['angsuran'] ?? null;
                                        $temponBerikutnya = ! empty($angsuran['berikutnya'])
                                            ? \Carbon\Carbon::parse($angsuran['berikutnya'])->locale('id')->translatedFormat('d M')
                                            : null;
                                        $urlDetail = route('admin.orcha.pendaftaran.detail', $baris['id']);
                                    @endphp
                                    <tr wire:key="pendaftaran-{{ $baris['id'] }}"
                                        @class(['pd-baris-dipilih' => in_array((string) $baris['id'], $dipilih, true)])>
                                        {{-- ===== Centang ===== --}}
                                        <td class="pd-td-centang" data-judul="Pilih">
                                            <input type="checkbox" class="form-check-input"
                                                value="{{ $baris['id'] }}" wire:model.live="dipilih"
                                                aria-label="Centang {{ $baris['nama'] }}">
                                        </td>

                                        {{-- ===== Yang mendaftar ===== --}}
                                        <td data-judul="Yang mendaftar">
                                            <a wire:navigate href="{{ $urlDetail }}" class="dsb-tabel-utama pd-tautan">
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ $baris['nama'] }}</span>
                                                    <span class="dsb-tabel-meta">
                                                        <span class="orcha-kode">{{ $baris['kode'] }}</span>
                                                        <span><i class="bi bi-whatsapp"></i>{{ $baris['whatsapp'] }}</span>
                                                    </span>
                                                    <span class="dsb-tabel-samar">
                                                        <i class="bi bi-clock"></i>daftar
                                                        {{ \Carbon\Carbon::parse($baris['dibuat_pada'])->locale('id')->translatedFormat('d M Y') }}
                                                    </span>
                                                </span>
                                            </a>

                                            <span class="pd-cip-deret">
                                                <span class="dsb-lencana is-abu">
                                                    <i class="bi bi-people-fill"></i>{{ $baris['jumlah_peserta'] }} orang
                                                </span>

                                                {{-- Rombongan tanpa nama peserta tidak masuk daftar
                                                     panggil-nama. Ditandai di sini supaya ketemu
                                                     sebelum hari berangkat, bukan di lapangan.
                                                     Cipnya sekaligus jalan keluarnya. --}}
                                                @if (empty($baris['peserta']))
                                                    <a href="{{ route('admin.orcha.pendaftaran.peserta', $baris['id']) }}"
                                                        wire:navigate class="dsb-lencana is-kuning text-decoration-none"
                                                        title="Nama pesertanya belum ditulis — klik untuk mengisinya">
                                                        <i class="bi bi-person-dash"></i>nama belum ditulis
                                                    </a>
                                                @endif

                                                {{-- Hanya di daftar telepon: yang mengangkat gagang
                                                     perlu tahu mana yang sudah dikirimi pengingat dan
                                                     tetap diam, dan mana yang memang belum pernah
                                                     dihubungi. Dua keadaan itu menuntut kalimat
                                                     pembuka yang berbeda. --}}
                                                @if ($perluDitagih)
                                                    @if (! empty($baris['pengingat_pelunasan_pada']))
                                                        <span class="dsb-lencana is-biru">
                                                            <i class="bi bi-envelope-check"></i>sudah diingatkan
                                                            {{ \Carbon\Carbon::parse($baris['pengingat_pelunasan_pada'])->locale('id')->diffForHumans() }}
                                                        </span>
                                                    @else
                                                        <span class="dsb-lencana is-abu">
                                                            <i class="bi bi-envelope"></i>belum pernah diingatkan
                                                        </span>
                                                    @endif
                                                @endif
                                            </span>
                                        </td>

                                        {{-- ===== Ikut trip ===== --}}
                                        <td data-judul="Ikut trip">
                                            <span class="dsb-tabel-teks">
                                                {{-- ===== Jenis paketnya, sebagai LENCANA =====

                                                     Sebelum ini satu-satunya cara membedakan open
                                                     trip, private trip dan study tour adalah MEMBACA
                                                     nama paketnya. Namanya ditulis orang, jadi tidak
                                                     bisa diandalkan: "Dieng Sunrise Open Trip" dan
                                                     "Open Trip Dieng Sunrise" menaruh jenisnya di
                                                     tempat berbeda, dan paket study tour yang dipesan
                                                     sekolah sering tidak menyebutnya sama sekali.
                                                     Admin yang memindai dua puluh baris tidak
                                                     membaca — ia melihat.

                                                     IKON dulu, baru warna. Warna sendirian tidak
                                                     cukup: layar ini sudah memakai kuning untuk
                                                     "perlu dikerjakan" dan merah untuk "batal", jadi
                                                     warna keempat akan ikut terbaca sebagai status.
                                                     Yang membedakannya dari lencana status: ia
                                                     BERGARIS (status tidak) dan BERIKON tetap.

                                                     Ditampilkan WALAUPUN namanya sudah menyebut
                                                     jenisnya. Penanda yang kadang-kadang hilang
                                                     lebih buruk daripada tidak ada: barisnya jadi
                                                     terbaca seolah jenisnya belum diketahui.

                                                     Labelnya dari Orcha, tidak diterjemahkan di
                                                     sini — tabel terjemahan yang digandakan akan
                                                     ketinggalan begitu kategori keempat lahir, dan
                                                     yang ketinggalan tidak bersuara. --}}
                                                @php
                                                    $jenis = $baris['paket']['kategori'] ?? null;
                                                    [$ikonJenis, $warnaJenis] = match ($jenis) {
                                                        'private_trip' => ['bi-lock-fill', '#5b21b6'],
                                                        'study_tour' => ['bi-mortarboard-fill', '#92400e'],
                                                        'open_trip' => ['bi-people-fill', '#115e59'],
                                                        default => [null, null],
                                                    };
                                                @endphp

                                                @if ($ikonJenis)
                                                    <span class="dsb-lencana pd-jenis" style="--c: {{ $warnaJenis }}">
                                                        <i class="bi {{ $ikonJenis }}"></i>{{ $baris['paket']['kategori_label'] }}
                                                    </span>
                                                @endif

                                                <span class="dsb-tabel-judul">{{ $baris['paket']['nama'] }}</span>
                                                @if (! empty($titikJemput))
                                                    <span class="dsb-tabel-meta"
                                                        title="@foreach ($titikJemput as $titik => $orang){{ $titik }}: {{ implode(', ', $orang) }}&#10;@endforeach">
                                                        {{-- Ikon dan tulisannya DI DALAM SATU <span>, tanpa spasi
                                                             di antaranya. .dsb-tabel-meta itu flex ber-flex-wrap:
                                                             ikon dan tulisan yang jadi dua keping terpisah boleh
                                                             dipisah ke dua baris, dan yang terjadi di kolom sempit
                                                             memang itu — ikon pin berdiri SENDIRIAN di baris
                                                             pertama, tulisannya di bawahnya. Terukur: 9 dari 19
                                                             keterangan begitu di 1280 maupun 1440.
                                                             Dibungkus satu span, keduanya jadi SATU keping dan
                                                             ikonnya tidak bisa lagi ditinggal sendiri. --}}
                                                        <span><i class="bi bi-geo-alt-fill"></i>dijemput di {{ count($titikJemput) }} tempat</span>
                                                    </span>
                                                @elseif ($baris['titik_jemput'])
                                                    <span class="dsb-tabel-meta">
                                                        {{-- Satu keping, sama seperti di atas. --}}
                                                        <span><i class="bi bi-geo-alt-fill"></i>{{ $baris['titik_jemput'] }}</span>
                                                    </span>
                                                @else
                                                    <span class="dsb-tabel-samar">tempat jemput belum diisi</span>
                                                @endif
                                            </span>
                                        </td>

                                        {{-- ===== Berangkat ===== --}}
                                        <td data-judul="Berangkat">
                                            @if ($berangkat)
                                                <span class="dsb-tabel-teks">
                                                    {{-- RENTANGNYA, bukan satu tanggal.

                                                         "11 Des 2026" tidak memberi tahu tripnya sampai
                                                         kapan, dan pada paket yang menjual beberapa
                                                         rombongan berdekatan dua baris bertanggal mirip
                                                         terbaca seperti salah satunya salah ketik.
                                                         Kalimat yang dipakai sama persis dengan yang
                                                         dibaca pelanggan di website dan yang tertulis di
                                                         borang paket — satu rombongan, satu sebutan.

                                                         Pendaftaran lama yang belum punya keberangkatan
                                                         tetap memakai tanggalnya sendiri. --}}
                                                    <span class="dsb-tabel-angka">
                                                        {{ $baris['keberangkatan']['rentang_tanggal']
                                                            ?? $berangkat->locale('id')->translatedFormat('d M Y') }}
                                                    </span>

                                                    {{-- Pendaftaran yang belum punya rombongan DITANDAI.

                                                         Ia peninggalan dari masa sebelum satu paket boleh
                                                         dijual untuk beberapa tanggal, dan batas
                                                         pelunasannya dihitung lewat jalur mundur yang
                                                         berbeda. Tanpa penanda, barisnya terlihat sama
                                                         saja dengan yang normal — dan admin tidak punya
                                                         cara tahu kenapa tenggatnya tidak seperti
                                                         tetangganya. --}}
                                                    @if (empty($baris['keberangkatan_id']))
                                                        <span class="dsb-lencana is-kuning"
                                                            title="Belum terhubung ke salah satu tanggal keberangkatan. Buka detailnya lalu pakai Pindah Rombongan.">
                                                            <i class="bi bi-link-45deg"></i>belum punya rombongan
                                                        </span>
                                                    @endif
                                                    {{-- Hitungan mundur, bukan tanggal saja: yang
                                                         menentukan tindakan hari ini adalah jarak ke
                                                         keberangkatan, dan menghitungnya sendiri dari
                                                         kalender itu pekerjaan yang berulang belasan
                                                         kali sehari. --}}
                                                    @if ($selisihHari > 0)
                                                        <span class="dsb-lencana {{ $selisihHari <= 5 ? 'is-merah' : 'is-abu' }}">
                                                            {{ $selisihHari <= 5 ? 'tinggal' : '' }} {{ $selisihHari }} hari lagi
                                                        </span>
                                                    @elseif ($selisihHari === 0)
                                                        <span class="dsb-lencana is-merah"><i class="bi bi-airplane"></i>berangkat hari ini</span>
                                                    @else
                                                        <span class="dsb-lencana is-abu">sudah berangkat</span>
                                                    @endif
                                                </span>
                                            @else
                                                <span class="dsb-tabel-samar">tanggalnya belum ditentukan</span>
                                            @endif
                                        </td>

                                        {{-- ===== Data kesehatan ===== --}}
                                        <td data-judul="Data kesehatan">
                                            {{-- Harus terlihat jauh sebelum hari berangkat, bukan
                                                 saat rombongan sudah berkumpul. --}}
                                            <span class="dsb-tabel-teks">
                                                <span class="dsb-lencana {{ $lengkap ? 'is-hijau' : ($terisi === 0 ? 'is-merah' : 'is-kuning') }}"
                                                    @if (! empty($baris['peserta_belum_isi']))
                                                        title="Belum mengisi: {{ implode(', ', $baris['peserta_belum_isi']) }}"
                                                    @endif>
                                                    <i class="bi {{ $lengkap ? 'bi-heart-pulse-fill' : 'bi-heart-pulse' }}"></i>
                                                    {{ $terisi }} dari {{ $baris['jumlah_peserta'] }} orang
                                                </span>
                                                <span class="pd-batang {{ $lengkap ? 'is-lengkap' : '' }}">
                                                    <span style="width: {{ min(100, $terisi / $totalPeserta * 100) }}%"></span>
                                                </span>
                                            </span>
                                        </td>

                                        {{-- ===== Keadaan ===== --}}
                                        <td data-judul="Keadaan">
                                            <span class="dsb-tabel-teks">
                                                {{-- Bila daftar statusnya TIDAK sampai, yang digambar
                                                     tulisannya — bukan kotak pilih kosong. Daftar itu
                                                     datang dari Orcha, dan saat Orcha sedang tidak
                                                     bisa dihubungi kotak pilih tanpa satu pun pilihan
                                                     tergambar benar-benar kosong: statusnya lenyap
                                                     tanpa satu pun kalimat yang menjelaskan sebabnya.
                                                     Statusnya sendiri selalu ada — ia datang bersama
                                                     barisnya. --}}
                                                @if ($pilihanStatus === [])
                                                    <span class="dsb-lencana is-abu"
                                                        title="Daftar pilihan belum bisa diambil dari Orcha, jadi keadaannya belum bisa diubah dari sini.">
                                                        <i class="bi bi-wifi-off"></i>{{ $baris['status_label'] ?? $baris['status'] }}
                                                    </span>
                                                @else
                                                    {{-- Konfirmasi dulu.

                                                         Pemilih ini duduk di jalur jempol saat
                                                         menggulir, dan "Batal" di dalamnya melepas
                                                         kursi orang lalu mengabari daftar tunggu —
                                                         tindakan yang menyentuh orang ketiga dan
                                                         tidak bisa dibatalkan dengan memilih ulang.

                                                         Nilainya dikembalikan saat dibatalkan;
                                                         pemilih yang tetap menampilkan pilihan baru
                                                         padahal tidak tersimpan adalah kebohongan
                                                         yang bertahan sampai halaman dimuat ulang. --}}
                                                    <select class="dsb-isian pd-pilih-status status-{{ $baris['status'] }}"
                                                        x-data="{ semula: @js($baris['status']) }"
                                                        x-on:change="
                                                            const pilih = $event.target;
                                                            const label = pilih.options[pilih.selectedIndex].text.trim();
                                                            if (await window.orchaKonfirmasi(@js($baris['nama']) + ' diubah keadaannya menjadi ' + label + '.', { judul: 'Ubah keadaan?', tombol: 'Ya, ubah' })) {
                                                                semula = pilih.value;
                                                                $wire.ubahStatus(@js((int) $baris['id']), pilih.value);
                                                            } else {
                                                                pilih.value = semula;
                                                            }
                                                        "
                                                        title="Ubah keadaan pendaftaran ini">
                                                        @foreach ($pilihanStatus as $kunci => $label)
                                                            <option value="{{ $kunci }}" @selected($baris['status'] === $kunci)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                @endif

                                                {{-- Pesanan yang belum lunas menjelang berangkat berarti
                                                     dua hal yang sangat berbeda: ia menunggak, atau ia
                                                     sedang menjalani jadwal yang kita sendiri berikan.
                                                     Menelepon orang yang membayar tepat waktu dengan
                                                     nada penagihan merusak kesepakatan yang baru
                                                     dibuat. Tiga keadaan, tiga kalimat. --}}
                                                {{-- Jumlah cicilan telat dihitung lebih dulu, bukan
                                                     dibandingkan di dalam percabangannya.

                                                     Penyisip penanda morph Livewire MELEWATI sebuah
                                                     percabangan bila teks sesudahnya sampai "<"
                                                     berikutnya memuat ">" — dan ">" di perbandingan
                                                     baris berikutnya terhitung. Akibatnya percabangan
                                                     luar kehilangan penanda pembukanya sementara
                                                     penutupnya tetap bertanda; halamannya tetap
                                                     termuat, tetapi setiap pembaruan Livewire
                                                     sesudahnya rusak di Block.appendChild. --}}
                                                @php($cicilanTelat = (int) ($angsuran['telat'] ?? 0))

                                                @if ($angsuran)
                                                    @if ($cicilanTelat !== 0)
                                                        <span class="dsb-lencana is-merah"
                                                            title="Dicicil {{ $angsuran['jumlah_termin'] }} kali. {{ $angsuran['telat'] }} cicilan sudah lewat tanggalnya dan belum dibayar.">
                                                            <i class="bi bi-exclamation-triangle-fill"></i>
                                                            telat bayar cicilan {{ $angsuran['telat'] }}×
                                                        </span>
                                                    @elseif ($angsuran['selesai'])
                                                        <span class="dsb-lencana is-hijau" title="Semua cicilan sudah dibayar.">
                                                            <i class="bi bi-calendar2-check-fill"></i>cicilan lunas
                                                        </span>
                                                    @else
                                                        <span class="dsb-lencana is-biru"
                                                            title="Dicicil {{ $angsuran['jumlah_termin'] }} kali. Cicilan berikutnya jatuh tempo {{ $temponBerikutnya }}.">
                                                            <i class="bi bi-calendar2-range-fill"></i>
                                                            cicilan {{ $angsuran['lunas'] }} dari {{ $angsuran['jumlah_termin'] }}
                                                            @if ($temponBerikutnya) · berikutnya {{ $temponBerikutnya }} @endif
                                                        </span>
                                                    @endif
                                                @endif

                                                {{-- ===== Titipan pemesan =====

                                                     Pintu semi-otomatis ketiga. Tombol "Pakai titipan"
                                                     sudah berdiri di halaman detail, dan itu
                                                     menyelesaikan separuh persoalan: ia bekerja untuk
                                                     admin yang SUDAH membuka pesanan yang tepat. Yang
                                                     tidak diselesaikannya adalah bagaimana admin tahu
                                                     pesanan mana yang perlu dibuka — tanpa lencana ini
                                                     jawabannya "buka semuanya satu per satu", yang
                                                     berarti tidak ada yang melakukannya.

                                                     Warnanya sama dengan tombol yang dituju di halaman
                                                     detail (#0f766e). Lencana dan tombol yang berbeda
                                                     warna untuk satu hal yang sama membuat orang
                                                     mencari tombol yang tidak ada.

                                                     Yang punya janji pengembalian diberi kalimat yang
                                                     BERBEDA, bukan cuma warna: menawarkan "pakai saja"
                                                     atas uang yang sudah dijanjikan balik berarti
                                                     memakai uang yang sudah punya tujuan lain, dan
                                                     yang mengetahuinya belakangan pelanggannya. --}}
                                                {{-- LENCANA KELEBIHAN BAYAR, 29 Des 2026.

                                                     Ditemukan pemilik proyek dari layarnya sendiri: satu
                                                     pesanan berstatus LUNAS, tagihan Rp 675.000, uang masuk
                                                     Rp 1.000.000 — dan Rp 325.000 yang masih kami pegang
                                                     tidak tercatat sebagai kewajiban kepada siapa pun.
                                                     Tombolnya sudah ada di halaman detail; yang tidak ada
                                                     adalah cara mengetahui pesanan mana yang perlu dibuka.

                                                     Didahulukan daripada lencana titipan karena ia menuntut
                                                     TINDAKAN, sementara titipan cuma menawarkan kemudahan.
                                                     Warnanya kuning, sama dengan pita kelebihan bayar di
                                                     halaman detail yang dituju. --}}
                                                @if ($this->kelebihanBelumDicatat($baris))
                                                    <span class="dsb-lencana pd-lencana-titipan" style="--c: #92400e"
                                                        title="Uang yang masuk untuk pesanan ini {{ $baris['kelebihan']['nominal_teks'] ?? '' }} lebih banyak daripada tagihannya, dan kelebihan itu belum tercatat sebagai titipan siapa pun. Buka pesanannya, lalu pakai tombol Simpan jadi titipan di pita kuningnya.">
                                                        <span class="pd-titipan-isi"><i class="bi bi-cash-stack"></i>kelebihan bayar {{ $baris['kelebihan']['belum_dicatat_teks'] ?? '' }}
                                                            <span class="pd-titipan-bersama">belum jadi titipan</span>
                                                        </span>
                                                    </span>
                                                @endif

                                                {{-- Lencana titipan hanya pada pesanan yang MASIH punya
                                                     tagihan. Ia menawarkan "uangnya bisa dipakai untuk
                                                     pesanan ini", dan pada pesanan yang sudah lunas tawaran
                                                     itu tidak ada artinya — tidak ada yang bisa dibayar.
                                                     Pemilik proyek menanyakannya persis begitu: kenapa
                                                     baris yang lunas tetap diberi lencana titipan.

                                                     Dibaca dari ANGKA sisa tagihan, bukan dari statusnya:
                                                     status bisa saja "lunas" karena ditandai tangan,
                                                     sementara uangnya belum masuk. Baris lama dari Orcha
                                                     yang belum mengirim kunci ini dianggap MASIH bertagihan
                                                     — lencana yang kelebihan lebih baik daripada lencana
                                                     yang hilang tanpa ada yang tahu. --}}
                                                @if ($this->tawariTitipan($baris))
                                                    @if ($baris['titipan']['minta_kembali'] ?? false)
                                                        <span class="dsb-lencana pd-lencana-titipan" style="--c: #9a3412"
                                                            title="Angka ini milik PEMESANNYA, bukan pesanan ini. Pemesan ini punya titipan {{ $baris['titipan']['nominal_teks'] }}, tetapi sudah minta uangnya dikembalikan. Tanyakan dulu sebelum dipakai untuk pesanan ini.{{ $this->riwayatTitipanTeks($baris['titipan'] ?? []) }}{{ $this->titipanBersamaTeks($this->kunciPemesan($baris), $pesananPerPemesan) }}">
                                                            <span class="pd-titipan-isi"><i class="bi bi-piggy-bank-fill"></i>{{ 'titipan pemesan '.$baris['titipan']['nominal_teks'] }}
                                                                <span class="pd-titipan-bersama">menunggu dikembalikan</span>
                                                                @if (($pesananPerPemesan[$this->kunciPemesan($baris)] ?? 1) > 1)
                                                                    <span class="pd-titipan-bersama">satu titipan, {{ (int) $pesananPerPemesan[$this->kunciPemesan($baris)] }} pesanan</span>
                                                                @endif
                                                            </span>
                                                        </span>
                                                    @else
                                                        <span class="dsb-lencana pd-lencana-titipan" style="--c: #0f766e"
                                                            title="Angka ini milik PEMESANNYA, bukan pesanan ini. Pemesan ini punya titipan {{ $baris['titipan']['nominal_teks'] }} yang masih bisa dipakai, dari {{ (int) $baris['titipan']['jumlah'] }} setoran.{{ $this->riwayatTitipanTeks($baris['titipan'] ?? []) }}{{ $this->titipanBersamaTeks($this->kunciPemesan($baris), $pesananPerPemesan) }} Buka pesanannya, lalu pakai tombol Pakai titipan di kartu uangnya.">
                                                            <span class="pd-titipan-isi"><i class="bi bi-piggy-bank-fill"></i>{{ 'titipan pemesan '.$baris['titipan']['nominal_teks'] }}
                                                                @if (($pesananPerPemesan[$this->kunciPemesan($baris)] ?? 1) > 1)
                                                                    <span class="pd-titipan-bersama">satu titipan, {{ (int) $pesananPerPemesan[$this->kunciPemesan($baris)] }} pesanan</span>
                                                                @endif
                                                            </span>
                                                        </span>
                                                    @endif
                                                @endif
                                            </span>
                                        </td>

                                        {{-- ===== Buka ===== --}}
                                        <td data-judul="Buka" class="text-end">
                                            <span class="dsb-tabel-aksi">
                                                <a wire:navigate href="{{ $urlDetail }}" class="dsb-tabel-btn"
                                                    title="Lihat semuanya: pembayaran, peserta, pembatalan">
                                                    <i class="bi bi-person-lines-fill"></i>
                                                </a>

                                                {{-- Bagi kursi & kamar, LANGSUNG dari baris ini.

                                                     Pembagiannya milik rombongan, bukan milik satu
                                                     pemesanan — tetapi admin selalu tiba di sini
                                                     lewat orangnya, bukan lewat tanggalnya. Sebelum
                                                     tombol ini ada, ia harus membuka detail satu
                                                     pendaftaran dulu hanya untuk sampai ke papan
                                                     pembagian rombongannya.

                                                     Baris yang belum punya rombongan tidak punya
                                                     satuan untuk dibagi, jadi tombolnya memang tidak
                                                     ada — penandanya sudah ada di kolom Berangkat. --}}
                                                @if (! empty($baris['keberangkatan_id']))
                                                    <a wire:navigate
                                                        href="{{ route('admin.orcha.pembagian', $baris['keberangkatan_id']) }}"
                                                        class="dsb-tabel-btn" style="--c: #0284c7"
                                                        title="Bagi tempat duduk & kamar rombongan {{ $baris['keberangkatan']['rentang_tanggal'] ?? '' }}">
                                                        <i class="bi bi-grid-3x3-gap"></i>
                                                    </a>
                                                @endif

                                                @if ($bolehKesehatan && ($baris['jumlah_riwayat_kesehatan'] ?? 0) > 0)
                                                    <a wire:navigate href="{{ route('admin.orcha.pendaftaran.kesehatan', $baris['id']) }}"
                                                        class="dsb-tabel-btn pd-btn-sehat"
                                                        title="Lihat data kesehatan {{ $baris['jumlah_riwayat_kesehatan'] }} peserta">
                                                        <i class="bi bi-heart-pulse"></i>
                                                    </a>
                                                @endif
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="dsb-kartu-isi pd-kaki">
                        @include('livewire.pages.admin.orcha.partials.paginasi')
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- <style> telanjang: layout templateindex tidak punya satu pun stack,
         jadi gaya yang didorong ke sana tidak pernah ikut tergambar. --}}
    <style>
        /* Saringan: pencarian melebar, keberangkatan tetap, tombol di ujung.
           Grid, bukan flex bebas — dengan flex tombolnya sempat terlempar ke
           baris kedua persis saat saringan dinyalakan, yaitu saat tangan
           sedang di sana. */
        /* PECAHAN yang melar, bukan kolom minimum 190px.

           Jumlah saringannya berubah-ubah: Rombongan hanya muncul setelah
           paketnya dipilih. Dengan minimum, kolom yang muat dihitung dari
           lebar — jadi ada keadaan yang menyisakan petak kosong di ujung
           kanan baris, dan ada keadaan yang melemparkan satu medan ke baris
           sendiri selebar kartu. Dengan pecahan + flex-grow, baris mana pun
           selalu terisi penuh berapa pun jumlah medannya.

           Patokannya lebar KARTU (@container), bukan lebar layar: sidebar
           300px baru muncul pada >=1200px, jadi kartu pada layar 1200px
           lebih sempit daripada kartu pada layar 1100px — @media memberi
           bentuk lebar justru kepada yang sempit. */
        /* Tombol kepala MENGISI barisnya begitu ia turun sendiri.

           Empat tombol + judul tidak muat sebaris pada kartu selebar ~1020px
           (layar 1366 dengan sidebar 300px terbuka — ukuran paling lazim di
           meja admin). Tombolnya turun ke baris sendiri, dan karena
           .dsb-hero memakai justify-content: space-between, baris berisi satu
           benda itu merapat ke KIRI: 144px kosong di kanannya, tepat di atas
           bulatan hiasan, sehingga terbaca sebagai bagian yang lupa diisi.

           Melar, bukan ditambat kanan: ditambat kanan cuma memindahkan
           lubangnya ke kiri. Hanya di layar ini — .dsb-hero dipakai banyak
           layar lemon, dan yang punya tombol sedikit tidak perlu tombol
           selebar sepertiga kartu. */
        .pd-daftar .dsb-hero { container-type: inline-size; container-name: kepala-pendaftaran; }

        /* KISI, bukan flex-grow.

           flex-grow membagi SISA ruang rata — bukan lebarnya. Tombol yang
           tulisannya panjang tetap lebih lebar daripada tetangganya, jadi
           empat tombol sebaris berakhir dengan empat ukuran berbeda. Kisi
           berkolom pecahan membuat keempatnya persis sama, dan barisnya tetap
           terisi penuh.

           Dua kolom, bukan empat: pada kartu selebar ~1340px petak tombolnya
           hanya ~736px, dan empat kolom di situ tinggal 175px — "Daftarkan
           Rombongan" pecah dua baris di dalam tombolnya sendiri. */
        .pd-daftar .dsb-hero-aksi {
            flex: 1 1 34rem;
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;
        }
        .pd-daftar .dsb-hero-aksi > * { width: 100%; justify-content: center; }
        .pd-daftar .dsb-hero-aksi > details.pd-laci > summary { width: 100%; justify-content: center; }

        /* Jumlah tombolnya GANJIL — dan itu keadaan yang BIASA, bukan tepi.

           "Bagi Kursi & Kamar" hanya muncul saat ada rombongan yang disaring,
           jadi sehari-hari tombolnya tiga. Pada kisi dua kolom, yang ketiga
           duduk sendirian dan menyisakan satu petak kosong selebar tombol
           (terukur 380px pada kartu 1340px). Tiga kolom sama lebar mengisinya
           habis — asal petaknya memang cukup lebar; kalau tidak, yang
           terakhir melebar menutup petak kosongnya. */
        @container kepala-pendaftaran (min-width: 40rem) {
            .pd-daftar .dsb-hero-aksi:has(> :nth-child(3):last-child) {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        .pd-daftar .dsb-hero-aksi > *:last-child:nth-child(odd) { grid-column: 1 / -1; }

        @container kepala-pendaftaran (min-width: 40rem) {
            .pd-daftar .dsb-hero-aksi:has(> :nth-child(3):last-child) > *:last-child {
                grid-column: auto;
            }
        }

        /* Satu kolom begitu kartunya sesempit ponsel: dua tombol berdampingan
           di 380px menyisakan 150px untuk tulisan yang butuh 200px. */
        @container kepala-pendaftaran (max-width: 34rem) {
            .pd-daftar .dsb-hero-aksi { grid-template-columns: minmax(0, 1fr); }
        }

        .pd-saring {
            display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;
            container-type: inline-size; container-name: saring-pendaftaran;
        }
        .pd-saring > .dsb-medan { flex: 1 1 100%; min-width: 0; }

        @container saring-pendaftaran (min-width: 34rem) {
            .pd-saring > .dsb-medan { flex-basis: calc(50% - 6px); }
        }

        /* Kotak cari dua kali lebih lebar: yang diketik di sana nama orang,
           bukan pilihan dari daftar. */
        @container saring-pendaftaran (min-width: 58rem) {
            .pd-saring > .dsb-medan { flex: 1 1 11rem; }
            .pd-saring > .dsb-medan:first-child { flex: 2 1 20rem; }
        }

        /* Lencana jenis paket. Hanya soal JARAK: warnanya datang dari --c
           lewat aturan bersama .dsb-lencana[style*="--c"], yang memberinya
           latar tint 12% dan garis 26% — garis itulah yang memisahkannya dari
           lencana status, yang tidak bergaris.

           Kontras teksnya diukur, bukan dikira: teal #115e59 6,29:1, ungu
           #5b21b6 7,25:1, amber #92400e 5,88:1 di atas tint-nya sendiri.
           Amber-700 yang lebih terang cuma 4,25:1 dan karena itu TIDAK
           dipakai — lencana yang perlu dibaca sambil lalu justru yang paling
           tidak boleh samar. */
        .pd-jenis { align-self: flex-start; margin-bottom: 3px; }

        /* Lencana titipan: satu-satunya lencana di layar ini yang BOLEH
           membungkus.

           Terukur, bukan diduga: bentuk panjangnya ("titipan Rp 1.500.000 —
           menunggu dikembalikan") selebar 314px, dan .dsb-lencana bawaannya
           nowrap. Satu lencana itu sendirian mendorong lebar tabel ke 1040px
           melawan pembungkus 878px — kolom paling kanan jadi di luar
           pandangan, dan ketujuh angka tetap melaporkan BERSIH karena
           gulirnya terjadi DI DALAM .dsb-tabel-bungkus.

           Yang dipotong bukan kalimatnya: "menunggu dikembalikan" adalah
           bagian yang menahan admin memakai uang yang sudah punya tujuan
           lain. Yang diubah cuma izinnya membungkus. */
        .pd-lencana-titipan {
            white-space: normal; max-width: 212px; text-align: left; line-height: 1.4;

            /* BENTUKNYA, 29 Des 2026 — dari tangkapan pemilik proyek.

               `.dsb-lencana` membulat 999px dan berjarak dalam 3px 9px.
               Keduanya benar untuk lencana SATU BARIS, dan keduanya salah
               begitu isinya jadi tiga baris: lengkung penuh pada kotak
               setinggi 56px menyisakan empat pojok kosong selebar ±18px yang
               tidak bisa diisi teks, sementara jarak dalam 3px membuat baris
               pertama dan terakhir menempel tepi — jarak atas-bawah yang
               lebih kecil daripada jarak antar-barisnya sendiri terbaca
               seperti teks yang kesempitan, bukan seperti kotak.

               11px menyamai radius `.pd-catatan` di layar yang sama, jadi
               dua kotak keterangan di satu halaman tidak membulat berbeda. */
            border-radius: 11px; padding: 6px 8px;

            /* 196px -> 212px: terukur pada bentuk terpanjang yang sungguh
               muncul — baris nominalnya 174px, penjelasnya 167px. Kalimatnya
               sengaja TIDAK disalin ke komentar ini: komentar di dalam
               <style> ikut terkirim ke peramban, dan penjaga yang mencari
               kalimat itu di HTML akan menemukannya di sini lalu merah atas
               layar yang benar. Sudah terjadi, beberapa kali.
               Pada 196px lebar dalamnya cuma 153px, jadi KEDUANYA
               membungkus dan lencananya jadi empat baris dengan tepi kanan
               compang-camping — persis yang dipersoalkan. Pada 212px lebar
               dalamnya 180px dan masing-masing muat satu baris.

               Yang menahan angka ini naik lagi bukan selera: kolom ini ikut
               menentukan lebar tabel, dan tabel yang melebihi pembungkusnya
               menggulir DI DALAM `.dsb-tabel-bungkus` — gulir yang tidak
               tertangkap ketujuh angka. Diukur sesudah diubah: 1280px tetap
               tanpa gulir dalam. */
            /* Ikon di kiri, SELURUH teks sebagai satu blok di kanannya.

               `.dsb-lencana` adalah inline-flex satu baris, jadi dua
               percobaan sebelumnya gagal dan keduanya terlihat di tangkapan
               1280px: tanpa apa-apa, penjelasnya jadi KOLOM KETIGA (ikon,
               teks, penjelas berdampingan ±55px masing-masing, nominal pecah
               tiga baris); dengan `flex-wrap` saja, ikon berdiri SENDIRIAN di
               baris pertama karena teksnya tidak muat di sisanya. Yang
               menutup keduanya pembungkus `.pd-titipan-isi` yang boleh
               menyusut — ikon tidak pernah ikut turun, dan penjelas jadi
               baris di dalam blok teks, bukan anak lencana. */
            align-items: flex-start;
        }
        /* Ikon SEBARIS di dalam blok teksnya, bukan kolom tersendiri.

           Sebagai anak lencana ia memaksa seluruh teks menepi ke kanan
           selebar dirinya + jaraknya (20px), dan karena kolom Keadaan cuma
           memberi ±142px, 20px itu sepertujuh dari seluruh lebar yang ada —
           terukur: dengan ikon sebagai kolom, kalimatnya memakan LIMA baris;
           sebaris, tiga. Yang hilang bersamanya jalur kosong setinggi dua
           baris di bawah ikon, yaitu lubang yang dipersoalkan.

           Risikonya dulu nyata dan sekarang tidak ada lagi: sebagai anak
           lencana (inline-flex) ikon berebut tempat dengan teks dan
           penjelasnya. Di dalam blok teks ia benda sebaris biasa — ia ikut
           baris pertama dan tidak pernah berdiri sendiri. */
        .pd-lencana-titipan > i.bi,
        .pd-titipan-isi > i.bi { margin-right: 5px; }
        .pd-titipan-isi {
            flex: 1 1 auto; min-width: 0;
            /* `text-wrap: balance` sempat dipasang di sini dan DICABUT lagi
               setelah dilihat hasilnya: pada lencana kelebihan bayar ia
               membagi "kelebihan bayar Rp 325.000" jadi "kelebihan" +
               "bayar Rp 325.000", menyisakan separuh baris pertama kosong di
               sebelah ikon. Pembagian serakah bawaannya justru yang benar di
               sini — ia mengisi baris pertama sampai penuh, dan yang tersisa
               di baris kedua angkanya, yang memang pantas berdiri sendiri. */
        }
        /* Penjelas jumlah pesanan yang berbagi titipan — baris SENDIRI di dalam
           lencana, bukan sambungan kalimat.

           Lahir dari keluhan 29 Des 2026: tiga baris pesanan atas nama orang
           yang sama, ketiganya berlencana angka yang sama, dan yang membaca
           menjumlahkan ketiganya. Yang kurang bukan angkanya melainkan
           pemiliknya — titipan milik ORANG, bukan milik pesanan.

           Dibuat lebih kecil dan 85% opak: ia keterangan, bukan angka. Yang
           dicari mata di lencana ini tetap nominalnya. */
        /* KALIMATNYA DIPENDEKKAN, 29 Des 2026 — ukurannya yang memutuskan,
           bukan selera. Lebar dalam lencana ini 124px; bentuk panjangnya
           selebar 171px dan karena itu SELALU dua baris, dengan baris
           keduanya cuma dua kata. Bentuk pendeknya 122px — satu baris,
           dan lencananya turun dari empat baris jadi tiga.

           Yang dipotong kata sambungnya, bukan isinya: "satu titipan" tetap
           di depan, dan justru itu yang menahan orang menjumlahkan angka yang
           sama di beberapa baris. Kalimat utuhnya tetap ada di title lencana
           ("…semuanya menunjuk titipan YANG SAMA — jangan dijumlahkan"), jadi
           yang perlu keterangan lebih tetap mendapatkannya.

           Angka pesanan dua digit membuatnya membungkus lagi jadi dua baris.
           Itu kemunduran yang ditanggung, bukan yang diperbaiki dengan
           memendekkannya lagi: satu pemesan dengan sepuluh pesanan di satu
           halaman jarang, dan membungkus tetap terbaca. */
        .pd-titipan-bersama {
            display: block;
            /* Garis rambut menggantikan titik pemisah "·".

               Titik itu peninggalan bentuk SEBARIS. Begitu penjelasnya jadi
               baris sendiri, ia berdiri di awal baris tanpa ada apa pun di
               kirinya untuk dipisahkan — terbaca sebagai butir daftar yang
               cuma satu, atau sebagai salah ketik. Garisnya mengerjakan hal
               yang sama (memisahkan angka dari keterangannya) dan sekaligus
               menutup tepi kanan yang compang-camping: ia membentang selebar
               blok teksnya, jadi mata punya tepi lurus untuk berhenti.

               Warnanya diturunkan dari warna lencananya sendiri (24% atas
               latar), bukan abu-abu tetap — satu garis abu di dalam kotak
               teal akan terbaca sebagai bagian dari sesuatu yang lain. */
            margin-top: 4px; padding-top: 4px;
            border-top: 1px solid color-mix(in srgb, currentColor 24%, transparent);
            font-size: .92em; font-weight: 600; opacity: .85;

            /* Renggang huruf .03em bawaan `.dsb-lencana` dicabut di sini, dan
               itu bukan kerapian belaka: pada lebar dalam 124px ia yang
               memutuskan keterangannya satu baris atau dua. "menunggu
               dikembalikan" dengan renggang itu 129px — membungkus, dan
               baris keduanya satu kata; tanpa renggang 122px — satu baris.

               Renggang huruf memang untuk label pendek yang dibaca sekilas,
               bukan untuk kalimat. Ukurannya tidak ikut dikecilkan justru
               karena itu: keterangan 9px akan berhenti dibaca sama sekali. */
            letter-spacing: 0;
        }
        /* Keterangan kedua menempel pada yang pertama tanpa garis lagi.

           Dua garis di dalam satu lencana setinggi empat baris membaginya
           jadi tiga petak dan membuatnya terbaca sebagai tabel kecil, bukan
           sebagai satu catatan. Yang dipisahkan garis cuma satu hal: angka
           di atasnya dari keterangan di bawahnya. */
        .pd-titipan-bersama + .pd-titipan-bersama {
            margin-top: 1px; padding-top: 0; border-top: 0;
        }

        .pd-catatan {
            display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 12px;
            padding: 9px 11px; border-radius: 10px; font-size: .8rem; line-height: 1.5;
            background: #fffbeb; border: 1px solid #fde68a; color: #92400e;
        }
        .pd-catatan > span { flex: 1 1 14rem; min-width: 0; }

        /* Ikon mengikuti baris pertama kalimatnya: sebagai benda sebaris ia
           duduk pada garis dasar huruf, bukan pada tepi atas bilahnya. */
        .pd-catatan > span > i.bi { margin-right: 6px; }

        /* Tombol pembersih tinggal DI SINI, bukan jadi medan keempat di baris
           saringan.

           Di baris saringan ia satu-satunya benda tanpa label, jadi ia
           menuntut satu petak penuh untuk tombol selebar 205px dan
           menyisakan lubang di sebelahnya — dan kalau barisnya penuh, ia
           terlempar sendirian ke baris kedua. Di bilah ini ia justru
           menempel pada kalimat yang menerangkan kenapa ia ada. */
        .pd-catatan-aksi { flex: 0 0 auto; margin-left: auto; }

        /* Di lebar ponsel tombolnya selebar bilahnya: ditambat ke kanan, ia
           turun ke barisnya sendiri dan menyisakan separuh bilah kosong di
           kirinya. @media, bukan @container — bilah ini di luar .pd-saring,
           dan pada lebar ponsel sidebar 300px memang tidak pernah ada, jadi
           patokan layar di sini tidak bisa menipu. */
        @media (max-width: 575.98px) {
            .pd-catatan-aksi { width: 100%; margin-left: 0; justify-content: center; }
        }

        /* ===== Laci berkas unduhan =====
           Bentuknya sama dengan laci di halaman detail; gayanya disalin karena
           tiap layar membawa <style>-nya sendiri.

           Dan menyalinnya setengah itulah cacatnya: .dsb-hero memakai
           overflow:hidden supaya dua bulatan hiasnya terpangkas tepi
           membulatnya, jadi laci yang terbuka ikut terpangkas di sana. Yang
           terlihat bukan laci terpotong melainkan laci yang SEOLAH TIDAK
           PERNAH TERBUKA — orang menekannya dua tiga kali lalu menyerah,
           dan tiga berkas unduhan jadi tak terjangkau sama sekali.

           Halaman detail sudah memperbaikinya; yang ikut tersalin ke sini cuma
           rupa lacinya, bukan jalan keluarnya. Di sana lacinya sudah PINDAH
           lagi — dari kepala ke .pd-bilah, kartu perbuatannya sendiri — dan
           aturan ini ikut pindah bersamanya. Di halaman INI lacinya masih di
           .dsb-hero, jadi di sini yang dibuka tetap kepalanya.

           Dibuka HANYA selama ada laci yang terbuka: kalau selamanya,
           bulatan hiasnya menyembul keluar sudut membulat sepanjang waktu.

           TANPA z-index, berbeda dengan .pd-bilah di halaman detail. Di sana
           z-index:30 memang perlu karena ada bilah tab sticky ber-z-index 25
           yang akan menimpa lacinya; halaman ini tidak punya bilah begitu.
           Diukur: dengan overflow:visible saja, tidak ada yang menimpa
           lacinya di 1280 maupun 768. Menyalin z-index-nya ke sini berarti
           menambah konteks penumpukan yang tidak dibutuhkan siapa pun —
           dan yang berikutnya akan menyalinnya lagi ke tempat ketiga. */
        .dsb-hero:has(.pd-laci[open]) { overflow: visible; }
        .dsb-hero:has(.pd-laci[open])::before,
        .dsb-hero:has(.pd-laci[open])::after { display: none; }

        .pd-laci { position: relative; }
        .pd-laci > summary { list-style: none; cursor: pointer; }
        .pd-laci > summary::-webkit-details-marker { display: none; }
        .pd-laci-isi {
            position: absolute; z-index: 40; top: calc(100% + 6px); right: 0;
            min-width: 310px; padding: 8px; border-radius: 14px;
            background: #fff; border: 1px solid var(--dsb-tepi);
            box-shadow: 0 18px 36px -12px rgba(15, 23, 42, .28);
            display: flex; flex-direction: column; gap: 2px; text-align: left;
        }
        .pd-laci-judul {
            padding: 7px 10px 3px; font-size: .68rem; font-weight: 700;
            letter-spacing: .05em; text-transform: uppercase; color: #94a3b8;
        }
        .pd-laci-isi > a {
            display: grid; grid-template-columns: 20px 1fr; gap: 3px 9px;
            padding: 9px 11px; border-radius: 10px; text-decoration: none;
            color: #334155; font-size: .84rem; font-weight: 600;
        }
        .pd-laci-isi > a i.bi { grid-row: span 2; font-size: .95rem; padding-top: 2px; }
        .pd-laci-isi > a small {
            grid-column: 2; font-size: .74rem; font-weight: 500; color: var(--dsb-redup);
        }
        @media (hover: hover) and (pointer: fine) {
            .pd-laci-isi > a:hover { background: #f1f5f9; }
        }

        /* ===== Ringkasan rombongan ===== */
        /* Pita ringkasan rombongan: judul di kiri, ANGKANYA MENGISI sisanya.

           Dulu angkanya ditambat ke kanan (margin-left: auto) dalam ukuran
           seadanya menurut panjang tulisannya. Dua akibatnya terukur: lubang
           di tengah pita selebar 753px pada kartu 1600px — "3 pemesanan" di
           kiri, "PESERTA" nun jauh di kanan — dan empat angka berlebar
           berbeda-beda (54/68/103/103) yang tidak terbaca sebagai satu
           kelompok.

           Sekarang tiap angka jadi ubin berdasar putih dengan basis flex yang
           SAMA, jadi lebarnya sama persis dan deretnya mengisi pita sampai
           ujung. */
        .pd-ringkas-wadah { padding-bottom: 14px; }

        .pd-ringkas {
            display: flex; align-items: center; gap: 13px; flex-wrap: wrap;
            padding: 13px 15px; border-radius: 14px;
            background: #f0f9ff; border: 1px solid #bae6fd;
            container-type: inline-size; container-name: ringkas-rombongan;
        }
        .pd-ringkas-judul { display: flex; flex-direction: column; gap: 1px; flex: 0 1 auto; min-width: 0; }
        .pd-ringkas-judul > strong { font-size: .9rem; color: #0c4a6e; }
        .pd-ringkas-judul > span { font-size: .76rem; color: #0369a1; }

        .pd-ringkas-angka {
            flex: 1 1 22rem; min-width: 0;
            display: flex; flex-wrap: wrap; gap: 10px; margin-left: auto;
        }

        /* Basis yang SAMA, bukan lebar menurut isi: dengan basis sama dan
           flex-grow sama, tiap ubin pada satu baris berakhir selebar
           tetangganya — persis yang tidak terjadi kalau lebarnya mengikuti
           panjang angkanya. */
        .pd-ringkas-angka > span {
            flex: 1 1 7.5rem; min-width: 0;
            display: flex; flex-direction: column; gap: 1px;
            padding: 7px 11px; border-radius: 10px;
            background: #fff; border: 1px solid #bae6fd;
        }

        /* Satu ubin per baris begitu pitanya sesempit ponsel — bukan dua.

           Dua per baris terlihat masuk akal sampai jumlah ubinnya GANJIL:
           yang terakhir duduk sendirian lalu melar dua kali lipat (terukur
           beda 228px), dan satu-satunya hal yang dijanjikan kelompok ini —
           bahwa keempat angkanya sebanding — justru hilang. "Kursi sisa"
           memang tidak selalu ada, jadi ganjil itu keadaan biasa. */
        @container ringkas-rombongan (max-width: 30rem) {
            .pd-ringkas-angka > span { flex-basis: 100%; }
        }

        .pd-ringkas-angka small {
            font-size: .68rem; font-weight: 700; letter-spacing: .04em;
            text-transform: uppercase; color: #0369a1;
        }
        .pd-ringkas-angka b { font-size: .95rem; color: #0c4a6e; font-variant-numeric: tabular-nums; }
        .pd-ringkas-angka b i { font-style: normal; font-weight: 600; opacity: .55; }
        .pd-ringkas-angka b.is-hijau { color: #15803d; }
        .pd-ringkas-angka b.is-kurang { color: #b45309; }
        .pd-ringkas-angka b.is-penuh { color: #b91c1c; }

        /* ===== Kolom centang =====
           Lebarnya dipatok. Kolom centang yang ikut melebar bersama nama
           meninggalkan kotaknya jauh dari barisnya, dan yang diklik lalu bukan
           kotaknya melainkan ruang kosong di sebelahnya. */
        .pd-th-centang, .pd-td-centang { width: 34px; padding-right: 0; }
        .pd-td-centang .form-check-input { margin: 0; cursor: pointer; }
        .pd-baris-dipilih { background: #faf5ff; }

        @media (max-width: 991.98px) {
            /* Di kartu ponsel, kolom centang jadi baris pertama yang berlabel
               — kotak centang telanjang tanpa label tidak memberi tahu apa
               yang sedang dicentang. */
            .pd-td-centang { width: auto; }
        }

        /* ===== Tindakan untuk yang dicentang ===== */
        .pd-massal {
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
            padding: 12px 14px; border-radius: 13px;
            background: #faf5ff; border: 1px solid #e9d5ff;
        }
        .pd-massal-teks { flex: 1 1 240px; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
        .pd-massal-teks > strong { font-size: .9rem; color: #5b21b6; }
        .pd-massal-teks > span { font-size: .78rem; line-height: 1.5; color: #6d28d9; }
        .pd-massal-aksi { display: flex; gap: 8px; flex-wrap: wrap; margin-left: auto; }

        .pd-massal-keadaan {
            display: flex; align-items: center; gap: 9px; flex-wrap: wrap;
            margin-top: 10px; padding: 10px 12px;
            border-radius: 12px; background: #fff; border: 1px solid var(--dsb-tepi);
            font-size: .82rem; color: var(--dsb-redup);
        }
        .pd-massal-keadaan .dsb-isian { width: auto; min-width: 170px; }

        /* Dua kartu berdampingan, dan yang ditekan menentukan kode mana yang
           bertahan. Bukan pemilih: dua pilihan yang akibatnya berbeda jauh
           pantas terlihat berdampingan dengan ukuran yang sama, bukan
           bersembunyi di dalam daftar yang harus dibuka dulu. */
        .pd-gabung-pilih {
            display: grid; gap: 10px; margin-top: 12px;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        }
        .pd-gabung-kartu {
            display: flex; flex-direction: column; gap: 4px; align-items: flex-start;
            padding: 12px 14px; border-radius: 13px; cursor: pointer; text-align: left;
            background: #fff; border: 1px solid var(--dsb-tepi);
        }
        .pd-gabung-kartu strong { font-size: .9rem; color: var(--dsb-tinta); }
        .pd-gabung-kartu > span:last-child { font-size: .76rem; color: #7c3aed; font-weight: 600; }
        @media (hover: hover) and (pointer: fine) {
            .pd-gabung-kartu:hover { border-color: #7c3aed; background: #faf5ff; }
        }

        .pd-massal-panel {
            margin-top: 11px; padding: 14px;
            border-radius: 13px; background: #fff; border: 1px solid var(--dsb-tepi);
        }
        .pd-massal-ket { margin: 8px 0 0; font-size: .78rem; line-height: 1.5; color: var(--dsb-redup); }
        .pd-massal-nomor { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }

        .pd-nomor {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 7px 11px; border-radius: 999px; text-decoration: none;
            background: #fff; border: 1px solid #bbf7d0; color: #15803d;
            font-size: .8rem; font-weight: 600;
        }
        .pd-nomor small { font-weight: 500; opacity: .7; font-size: .72rem; }
        /* Yang sudah dibuka berubah warna, supaya tidak ada yang terlewat atau
           terkirim dua kali. Ditandai di peramban, bukan disimpan: daftarnya
           hidup selama satu sesi mengabari, dan menyimpannya berarti penanda
           yang masih menyala besok untuk pesan yang berbeda. */
        .pd-nomor.is-dibuka { background: #f1f5f9; border-color: #e2e8f0; color: #94a3b8; }
        .pd-nomor.is-mati { background: #fff1f2; border-color: #fecdd3; color: #9f1239; cursor: not-allowed; }
        @media (hover: hover) and (pointer: fine) {
            .pd-nomor:hover { background: #15803d; border-color: transparent; color: #fff; }
            .pd-nomor.is-dibuka:hover { background: #e2e8f0; color: #475569; }
            .pd-nomor.is-mati:hover { background: #fff1f2; border-color: #fecdd3; color: #9f1239; }
        }

        /* Baris tabel: nama di atas, keterangan menumpuk di bawahnya. */
        .pd-tautan { text-decoration: none; color: inherit; display: block; }
        .pd-tautan:hover .dsb-tabel-judul { color: #4f46e5; }
        .pd-cip-deret { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 6px; }

        /* Batang kemajuan data kesehatan. Angka saja ("7 dari 11") menuntut
           pembagian di kepala untuk tahu seberapa jauh; batangnya menjawab
           itu sebelum angkanya dibaca. */
        .pd-batang {
            display: block; height: 4px; border-radius: 999px;
            background: #eef2f7; overflow: hidden; margin-top: 5px; max-width: 150px;
        }
        .pd-batang > span { display: block; height: 100%; background: #f59e0b; border-radius: 999px; }
        .pd-batang.is-lengkap > span { background: #16a34a; }

        /* Kotak pilih keadaan: selebar isinya, bukan selebar sel — kotak
           sepanjang kolom membuat lencana di bawahnya terlihat menggantung. */
        /* Tinggi, lekuk, dan isi-dalamnya datang dari partial gaya Orcha —
           ukuran yang sama dengan pemilih status Sewa Kendaraan. Yang tersisa
           di sini cuma batas lebarnya; padding sebelumnya ditulis ulang di
           sini dan sejak itu tidak pernah berlaku, sebab aturan bersamanya
           memakai !important. */
        .pd-pilih-status { max-width: 170px; }
        .pd-btn-sehat { color: #be123c; }

        /* Kaki kartu: penomoran halaman menempel ke tepi bawah tanpa ini,
           dan kartunya terbaca seperti terpotong. */
        .pd-kaki { padding-top: 4px; }

        /* ===================================================================
           LUBANG 544px DI KEPALA — berlaku di website maupun PWA.

           .dsb-hero adalah flex; di bawah 768px bahasa rupa dasbor
           mengubahnya jadi flex-direction: column. Pada baris, flex-basis
           mengatur LEBAR — dan `flex: 1 1 34rem` di .dsb-hero-aksi memang
           ditulis untuk itu. Pada KOLOM, sumbu utamanya tinggi: nilai yang
           sama berubah arti jadi "tinggi 544px", dan kisi tombol di dalamnya
           (align-content bawaan: stretch) membagikan sisa tingginya ke tiga
           barisnya.

           Terukur di 390px: tiga tombol setinggi 48px duduk di dalam petak
           setinggi 544px, jadi ±130px kosong di ANTARA tombol dan ±110px lagi
           di bawahnya — kepala halaman yang isinya setengah udara. Tujuh
           angka kerapian tidak menangkapnya: lubangnya jarak antar-baris
           kisi, bukan wadah kosong maupun tumpang tindih.

           Diperbaiki dengan menolak basis itu saat sumbunya tinggi, dan
           menambatkan baris kisinya ke atas. Dua baris, bukan satu:
           align-content sendiri tidak cukup kalau petaknya memang
           terlanjur setinggi 544px. */
        @media (max-width: 767.98px) {
            .pd-daftar .dsb-hero-aksi { flex: 0 0 auto; align-content: start; }
        }

        /* ===================================================================
           RUPA PWA — aplikasi yang dipasang, bukan website yang dikecilkan
           ===================================================================

           Dipisah memakai @media (display-mode: standalone): peramban
           melaporkannya hanya saat halaman berjalan sebagai aplikasi yang
           sudah dipasang (ikon di layar depan, tanpa bilah alamat). Di tab
           peramban biasa pertanyaan itu TIDAK pernah cocok, jadi seluruh blok
           ini mati total dan tampilan website tidak tersentuh satu piksel pun
           — itu sebabnya pemisahannya ditulis sebagai CSS dan bukan sebagai
           cabang di PHP: tidak ada yang perlu dideteksi di server, tidak ada
           sesi yang perlu diingat, dan tidak ada keadaan yang bisa meleset.

           DAN max-width 767.98px, bukan display-mode saja. Aplikasi yang
           dipasang di Chrome desktop JUGA melaporkan standalone — di jendela
           selebar 1400px. Tanpa batas lebar, meja kerja akan mendapat daftar
           berbentuk kartu ponsel. Yang dibedakan di sini "aplikasi di
           genggaman", bukan "aplikasi".

           Patokannya: yang dipegang satu tangan, dibaca sambil berdiri, dan
           ditekan dengan ibu jari. Judul jadi bilah yang menempel, keterangan
           panjang yang cuma menerangkan dirinya sendiri dilepas, dan satu
           pendaftaran dibaca sebagai SATU benda — bukan tujuh baris berlabel
           yang masing-masing menyisakan ruang di kanannya. */
        @media (display-mode: standalone) and (max-width: 767.98px) {

            /* Rupa aplikasinya sendiri — kanvas, kartu mengambang, bentuk
               bulat, tiap baris jadi kartu — datang dari berkas gaya bersama
               Orcha (partials/gaya.blade.php), yang dimuat oleh ketiga puluh
               lima layar ber-dsb. Yang tinggal di sini HANYA yang tidak
               berlaku untuk layar lain. */

            /* --- Tombol aksi di kepala -------------------------------
               Dua kolom, bukan satu. Petak @container memberi satu kolom di
               bawah 34rem — benar untuk tombol selebar meja, berlebihan
               untuk tombol yang tulisannya boleh melipat. Tiga tombol
               setinggi 44px dalam dua kolom = dua baris, bukan tiga. */
            .pd-daftar .dsb-hero-aksi {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px; margin-top: 2px;
            }
            .pd-daftar .dsb-hero-aksi .dsb-tombol,
            .pd-daftar .dsb-hero-aksi > details.pd-laci > summary {
                /* Melipat, BUKAN nowrap. .dsb-tombol bawaannya
                   white-space: nowrap, dan "Tawarkan ke Daftar Tunggu" butuh
                   ±168px sementara petaknya ±173px — akan luber menimpa
                   tetangganya tanpa satu pun galat, persis cacat yang sudah
                   pernah terjadi di bilah Absensi Hari H. */
                white-space: normal; line-height: 1.25; text-align: center;
                min-height: 44px; padding: 8px 10px; font-size: .78rem; gap: 6px;
            }

            /* Satu tindakan utama berwarna pekat.

               Tombol pertama satu-satunya yang MEMBUAT sesuatu; dua lainnya
               memindahkan ke tempat lain. Dipakai :first-child, bukan kelas
               baru, karena ketiganya .dsb-tombol.is-lembut di markah dan
               tidak ada yang perlu diubah di HTML-nya. Warnanya dari
               --orc-primer, sama dengan tombol utama di layar Orcha lain. */
            .pd-daftar .dsb-hero-aksi > a:first-child {
                background: var(--orc-primer, #7c3aed);
                border-color: var(--orc-primer, #7c3aed); color: #fff;
                box-shadow: 0 6px 16px -6px color-mix(in srgb, var(--orc-primer, #7c3aed) 55%, transparent);
            }
            .pd-daftar .dsb-hero-aksi > a:first-child i.bi { color: #fff; }

            /* --- Saringan --------------------------------------------

               Ketiganya TETAP selebar baris, dan dua pemilih dua-dua sudah
               DICOBA lalu dibatalkan karena terukur: dalam setengah baris,
               "Semua keberangkatan" butuh 148px sementara yang tersedia 87px
               — kurang 61px — dan "Terbaru mendaftar" kurang 38px. Pemilih
               yang isinya terpotong jadi "Semua kebera…" menyembunyikan
               justru hal yang dipilih; menghemat 60px tinggi dengan membuat
               saringan tidak terbaca bukan penghematan.

               Yang dipersempit jaraknya saja. */
            .pd-daftar .pd-saring { gap: 10px; }
            .pd-daftar .dsb-label { font-size: .74rem; margin-bottom: 4px; }

            /* --- Daftar: satu pendaftaran = satu benda ----------------

               Bentuk kartu bawaan bahasa rupa dasbor menaruh JUDUL KOLOM di
               kiri dan nilainya di kanan, satu baris per kolom. Untuk tabel
               enam kolom itu tepat. Di sini kolomnya tujuh, dan hasilnya
               terukur: satu pendaftaran setinggi ±390px — hampir satu layar
               penuh untuk satu orang — dengan tujuh label huruf besar
               ("YANG MENDAFTAR", "DATA KESEHATAN") yang mengulang hal yang
               sudah jelas dari isinya sendiri.

               PELEPASAN JUDUL KOLOM TINGGAL DI LAYAR INI, tidak disebarkan
               ke berkas gaya bersama. Di sini isinya menyebut dirinya
               sendiri — "4 – 6 Des 2026" tidak perlu diberi tahu bahwa ia
               tanggal berangkat. Di layar keuangan, "Rp 2.000.000" tanpa
               label "Sisa" adalah angka tanpa arti, dan menebak salah di situ
               berarti menagih orang yang sudah membayar. */
            .pd-daftar .pd-tabel tbody tr {
                display: flex; flex-wrap: wrap; align-items: center;
                gap: 7px 10px;
            }
            .pd-daftar .pd-tabel tbody td {
                display: block; padding: 0; flex: 0 1 auto; min-width: 0;
            }
            .pd-daftar .pd-tabel tbody td[data-judul]::before { content: none; }

            /* Nama + kode + nomor: judulnya, selebar baris. Ruang di kanan
               dikosongkan untuk kotak centang yang ditambatkan ke sana. */
            .pd-daftar .pd-tabel tbody td[data-judul="Yang mendaftar"] {
                flex: 1 1 100%; padding-right: 32px;
            }
            .pd-daftar .pd-tabel tbody td[data-judul="Ikut trip"] { flex: 1 1 100%; }

            /* SUDAH DICOBA, DITOLAK ANGKANYA: menaruh tanggal dan lencana
               "20 hari lagi" berdampingan (flex-direction: row pada
               .dsb-tabel-teks di sel Berangkat) memang menghapus satu baris
               setengah kosong — tetapi mendorong lencana "0 dari 2 orang"
               turun ke baris sendiri, dan tinggi satu pendaftaran NAIK dari
               236px ke 253px. Dibiarkan bertumpuk. */

            /* Kotak centang pindah ke pojok, bukan jadi baris sendiri.
               Sebagai baris berlabel "PILIH" ia memakan 30px di paling atas
               tiap kartu untuk satu kotak 16px — dan ia yang pertama dibaca,
               padahal yang dicari nama orangnya. */
            .pd-daftar .pd-tabel tbody td.pd-td-centang {
                position: absolute; top: 12px; right: 14px;
                flex: 0 0 auto; padding: 0;
            }
            .pd-daftar .pd-tabel tbody tr { position: relative; }

            /* Keadaan dan tombol buka turun ke baris terakhir bersama:
               yang satu menyatakan keadaannya, yang lain jalan keluarnya. */
            .pd-daftar .pd-tabel tbody td[data-judul="Keadaan"] { flex: 1 1 10rem; }
            .pd-daftar .pd-tabel tbody td[data-judul="Buka"] {
                flex: 0 0 auto; margin-left: auto;
            }
            .pd-daftar .pd-pilih-status { max-width: none; width: 100%; }

            /* Kaki (penomoran halaman) duduk di kanvas, bukan di dalam kotak
               yang sudah dibuat tembus oleh gaya bersama. */
            .pd-daftar .pd-kaki { padding-top: 10px; }

            /* SUDAH DICOBA, DITOLAK ANGKANYA: kepala yang menempel (sticky).
               Dengan judul, tanggal, dan tiga tombol di dalamnya, kepala ini
               setinggi 215px — seperempat layar 844px yang tidak pernah bisa
               digulir pergi. Bilah menempel baru menguntungkan kalau ia
               setinggi satu baris. */
        }
    </style>
    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
