@section('title')
Bukti Pembayaran Orcha || lemon
@stop

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon, patokan yang sama dengan Pesanan
         Toko, Pendaftaran Trip, dan Sewa Kendaraan. Layar ini yang terakhir
         pindah: ketiganya sudah sebangun sementara tab ketiga masih berupa
         kartu Bootstrap putih dengan tabel bergaris — satu fitur bertab yang
         tab ketiganya terasa seperti aplikasi lain. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    {{-- Masih dibutuhkan: lencana status bayar, lencana kanal, dan jendela
         pratinjau bukti semuanya hidup di sana. --}}
    @include('livewire.pages.admin.orcha.partials.gaya')

    @php
        $asalOrcha = rtrim(str_replace('/api/v1', '', config('orcha.url')), '/');
        $tautanBukti = fn ($jalur) => $jalur
            ? (str_starts_with($jalur, 'http') ? $jalur : $asalOrcha.$jalur)
            : null;

        $rupiah = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
        $jumlah = (int) ($meta['total'] ?? count($daftar));
        $adaSaringan = $this->adaSaringan();
        $warnaTab = $tabs[$tabAktif][2] ?? '#7c3aed';

        $tgl = fn ($t, $f = 'd M Y') => $t
            ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat($f)
            : null;

        /*
         | Satu pesanan hampir selalu berbuah lebih dari satu bukti: DP dulu,
         | pelunasan menyusul, kadang ditambah kiriman ulang karena yang
         | pertama buram. Berderet menurut waktu kirim, ketiganya terpisah jauh
         | di layar padahal pertanyaannya selalu satu — pesanan ini sudah masuk
         | berapa.
         |
         | Pengelompokan hanya berlaku dalam satu halaman. Bukti yang terlempar
         | ke halaman berikutnya tidak ikut terjumlah, jadi angka di kepala
         | kelompok disebut apa adanya: yang tampil di halaman ini.
         */
        $kelompok = collect($daftar)
            ->groupBy('kode')
            ->map(fn ($bukti) => $bukti->sortBy('dibuat_pada')->values());

        $lencanaStatus = ['menunggu' => 'is-kuning', 'diterima' => 'is-hijau', 'ditolak' => 'is-merah'];
    @endphp

    <style>
        /* Gaya khusus layar Bukti Pembayaran.

           Dasarnya bahasa rupa dasbor (partials/dasbor-gaya); di sini hanya
           yang tidak ada di sana. Inline, bukan lewat Vite: public/build masuk
           .gitignore dan tidak ikut ter-deploy. */

        /* ===== Saringan =====
           Pencarian, jenis pesanan, dan tombol bersihkan. Statusnya tidak di
           sini — ia sudah jadi tab.

           Pencariannya yang melebar (1fr), pemilih jenisnya seukuran isinya:
           kotak cari adalah yang paling sering diketik, dan dua kolom yang
           sama lebar membuat pemilih tiga pilihan menuntut ruang sebanyak
           kotak yang menampung kode, nama, dan nama bank sekaligus. */
        .bb-saring {
            display: grid; gap: 12px; align-items: end;
            grid-template-columns: minmax(0, 1fr) minmax(0, 14rem) auto;
        }
        .bb-medan-aksi { display: flex; align-items: flex-end; }
        @media (max-width: 767.98px) {
            /* Pencariannya selebar penuh, pemilih dan tombol berbagi baris
               kedua. Tiga kontrol sebaris di 390px menyisakan ±120px
               masing-masing, dan "Pendaftaran trip" tidak terbaca di situ. */
            .bb-saring { grid-template-columns: minmax(0, 1fr) auto; }
            .bb-saring > .dsb-medan:first-child { grid-column: 1 / -1; }
        }
        @media (max-width: 575.98px) {
            .bb-saring { grid-template-columns: minmax(0, 1fr); }
            .bb-saring > .dsb-medan:first-child { grid-column: auto; }
        }

        /* ===== Kepala kelompok =====
           Satu <tbody> per kode: barisnya tetap baris tabel yang sah, dan
           pemisah antar-kelompok tidak bersandar pada hitungan baris yang
           bergeser tiap kali satu bukti masuk atau keluar halaman. */
        .bb-tabel tbody.bb-blok + tbody.bb-blok tr.bb-grup > td { border-top: 1px solid #e9edf3; }
        .bb-tabel tr.bb-grup > td {
            padding: 11px 14px; background: #f8fafc;
            border-bottom: 1px solid #eef2f7;
        }
        .bb-grup-isi {
            display: flex; flex-wrap: wrap; align-items: center;
            justify-content: space-between; gap: 8px 14px;
        }
        .bb-grup-kiri, .bb-grup-kanan {
            display: flex; flex-wrap: wrap; align-items: center; gap: 7px; min-width: 0;
        }
        .bb-grup-nama { font-weight: 800; color: var(--dsb-tinta, #1c1f26); font-size: .9rem; }
        .bb-grup-ket { color: var(--dsb-redup, #94a3b8); font-size: .78rem; }
        .bb-grup-ket.is-miring { font-style: italic; }

        /* Label kecil di depan kode pesanan. Huruf kapital kecil, bukan huruf
           biasa: ia keterangan atas benda di sebelahnya, dan kalau seukuran
           teks lain ia ikut terbaca sebagai data. */
        .bb-grup-label {
            color: var(--dsb-redup, #94a3b8); font-size: .68rem;
            font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
        }

        /* Uang yang SUDAH diterima — satu-satunya angka di kepala kelompok
           yang benar-benar uang, jadi ia yang paling berbobot di sana. Nol
           ditulis sebagai kalimat, bukan "Sudah masuk Rp 0": angka nol
           berwarna hijau membaca seperti kabar baik. */
        .bb-diterima {
            display: inline-flex; align-items: center; gap: 5px;
            font-weight: 800; color: #15803d; font-size: .84rem; white-space: nowrap;
        }
        .bb-diterima i.bi { font-size: .82rem; line-height: 1; }
        .bb-belum { color: #94a3b8; font-size: .78rem; font-style: italic; white-space: nowrap; }

        /* Anak kelompok diberi garis kiri: tanpanya baris pertama kelompok
           berikutnya terbaca sebagai masih milik kelompok sebelumnya begitu
           kepala kelompoknya tergulir ke luar layar. */
        .bb-tabel tr.bb-anggota > td:first-child { box-shadow: inset 2px 0 0 #e2e8f0; }
        .bb-urutan { color: var(--dsb-redup, #94a3b8); font-size: .72rem; font-weight: 700; white-space: nowrap; }

        /* ===== Tabel ===== */
        .bb-tabel { min-width: 880px; }
        .bb-nominal { font-weight: 800; color: var(--dsb-tinta, #1c1f26); }
        .bb-kaki { padding-top: 0; }
        .bb-aksi { display: inline-flex; align-items: center; gap: 7px; justify-content: flex-end; }

        /* Tombol aksi bertulisan, setinggi tombol ikon di sebelahnya.

           Tetap .dsb-tabel-btn supaya warna, tepi, dan perilaku hover-nya satu
           definisi dengan tombol ikon — yang ditambahkan hanya lebar yang
           mengikuti isinya dan jarak antara ikon dan tulisannya. */
        .bb-btn-teks {
            width: auto; gap: 6px; padding: 0 11px;
            font-size: .78rem; font-weight: 700;
            text-decoration: none; white-space: nowrap;
        }
        /* Yang menunggu diperiksa sedikit lebih menonjol: ia satu-satunya
           tombol di layar ini yang menuntut keputusan, bukan sekadar membuka. */
        .bb-btn-teks.is-perlu { background: #faf5ff; }

        @media (max-width: 991.98px), (pointer: coarse) {
            .bb-btn-teks { width: auto; }
        }

        /* ===== HP =====
           TIDAK ada kolom yang disembunyikan lewat :nth-child — nomor kolom
           adalah patokan yang diam-diam berubah arti begitu satu kolom
           disisipkan. Yang dipakai kelas kolomnya (.k-sedang), dan bahasa rupa
           dasbor sudah mengurusnya. */
        @media (max-width: 767.98px) {
            .bb-tabel { min-width: 0; }

            /* Kepala kelompok tetap jadi SATU bidang, bukan ikut dipecah jadi
               baris berlabel seperti sel biasa: ia memang bukan data baris,
               melainkan judul atas beberapa baris di bawahnya. */
            .bb-tabel tr.bb-grup { display: block; padding: 0; }
            .bb-tabel tr.bb-grup > td { display: block; padding: 10px 15px; }
            .bb-grup-isi { flex-direction: column; align-items: flex-start; gap: 6px; }

            /* Sel ponsel bawaannya satu baris flex tanpa wrap, dan isinya di
               sini kerap lebih dari satu benda. Tanpa wrap keduanya didorong
               keluar tepi kanan. Labelnya tetap di kiri lewat
               margin-right:auto, nilainya mengalir ke kanan dan turun baris
               bila tidak muat. */
            .bb-tabel tbody td { flex-wrap: wrap; justify-content: flex-end; }
            .bb-tabel tbody td[data-judul]::before { margin-right: auto; }
            .bb-tabel tbody td:first-child { justify-content: flex-start; }

            .bb-tabel tr.bb-anggota { box-shadow: inset 2px 0 0 #e2e8f0; }
            .bb-tabel tr.bb-anggota > td:first-child { box-shadow: none; }
            .bb-tabel .bb-aksi { width: 100%; justify-content: flex-end; }
        }
    </style>

    <div class="dsb">
        @include('livewire.pages.admin.orcha.partials.tab-pemesanan')

        {{-- ================== KEPALA ================== --}}
        {{-- Tanpa cip "Mode Orcha Journey": bilah samping sudah menyebutnya,
             bilah tab tepat di atas sudah menyebut "Pesanan Masuk", dan label
             ketiga di antara keduanya cuma menunda mata sampai ke judulnya.
             Ketiga tab kini sama bentuknya di sini. --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Bukti Pembayaran</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        Bukti transfer yang dikirim pelanggan lewat formulir di website, dan pembayaran
                        yang masuk sendiri lewat gerbang pembayaran.
                    </span>
                </p>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== TAB ==================

             Dua kelompok, dan pemisahannya disengaja: yang atas cara MELIHAT
             daftar, yang bawah DAFTAR PEKERJAAN. Digabung, "Kode tak dikenal"
             tenggelam jadi salah satu pilihan menonton — padahal ia
             satu-satunya yang uangnya sudah masuk tanpa tercatat pada pesanan
             siapa pun.

             Menggantikan pemilih status yang lama. Pemilih menyembunyikan tiga
             pilihan di balik satu kotak dan tidak pernah menyebut berapa
             isinya; kartu berangka menjawab "ada pekerjaan di sana atau tidak"
             tanpa ditekan dulu. --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="k-12">
                    {{-- 4 kartu lawan 1, bukan 7 lawan 3 seperti bawaannya:
                         dibiarkan, kelompok kanan melar jadi dua kali lebar
                         isinya dan kartu tunggalnya berenang di tengah petak
                         putih. --}}
                    <div class="pt-grup-deret" style="--grup-kolom: minmax(0, 4fr) minmax(0, 1.5fr)">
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
                                                {{-- Angkanya hilang, bukan jadi "0", bila Orcha
                                                     belum mengirimnya: nol yang keliru lebih buruk
                                                     daripada tidak ada angka sama sekali. --}}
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
                        <div class="bb-saring">
                            <div class="dsb-medan">
                                <label class="dsb-label" for="bb-cari">Cari buktinya</label>
                                @include('livewire.pages.admin.orcha.partials.cari', [
                                    'petunjuk' => 'Kode pesanan, nama pengirim, atau banknya',
                                    'rupa' => 'dsb',
                                ])
                            </div>

                            {{-- Trip saja, sewa saja, atau dua-duanya.

                                 Bukan tab: tab di layar ini menjawab "sudah dicek
                                 atau belum", sedangkan ini menjawab "pesanan yang
                                 mana". Dua pertanyaan yang boleh ditanyakan
                                 bersamaan — digabung jadi satu deret, admin
                                 dipaksa memilih salah satu. --}}
                            <div class="dsb-medan">
                                <label class="dsb-label" for="bb-jenis">Jenis pesanan</label>
                                <select id="bb-jenis" class="dsb-isian" wire:model.live="jenisPesanan">
                                    {{-- @selected ditulis sendiri: kotak pilih ber-wire:model
                                         TIDAK menandai nilai yang dipegang komponen,
                                         jadi Blade merender seluruh pilihannya tanpa
                                         penanda dan peramban memperlihatkan yang
                                         PERTAMA. Gejalanya menipu — daftarnya tetap
                                         tersaring ke sewa sementara pemilihnya berbunyi
                                         "Trip & sewa".

                                         Kata "pilihan", bukan nama tagnya: pemindai di
                                         SelectCariOrchaTest menghitung kemunculan tag itu
                                         di dalam badan kotak pilih, dan komentar yang
                                         menyebutnya ikut terhitung — penjaganya lalu
                                         merah untuk kalimat, bukan untuk kode. --}}
                                    @foreach ($jenisPesananPilihan as $nilai => $label)
                                        <option value="{{ $nilai }}" @selected($jenisPesanan === $nilai)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- @if DI LUAR <div>: Blade meninggalkan spasi di dalamnya saat
                                 bernilai salah, dan :empty menolak elemen yang berisi spasi
                                 sekalipun — petaknya tetap berdiri sebagai lubang di ujung
                                 baris saringan. Riwayat lengkapnya di pendaftaran/index. --}}
                            @if ($adaSaringan)
                                <div class="dsb-medan bb-medan-aksi">
                                    <button type="button" wire:click="bersihkanSaringan" class="dsb-tombol is-lembut">
                                        <i class="bi bi-arrow-counterclockwise"></i><span>Tampilkan semua lagi</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== DAFTAR ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    {{-- Kepala daftar seperti Pesanan Toko: nama tab yang sedang
                         menyala, lalu berapa isinya. Judul tetap ("Bukti
                         Pembayaran") tidak memberi tahu apa pun yang belum
                         terbaca dari tabnya. --}}
                    <div class="pt-daftar-kepala" style="--c: {{ $warnaTab }}">
                        <div class="pt-daftar-judul">
                            <b>{{ $tabs[$tabAktif][0] ?? 'Semua' }}</b>
                            <span>
                                @if ($jumlah > 0)
                                    {{ number_format($jumlah, 0, ',', '.') }} bukti
                                    @if ($tabAktif === 'tak_dikenal')
                                        — kodenya tidak cocok dengan pesanan mana pun.
                                        Uangnya mungkin sudah masuk, tetapi belum tercatat atas nama siapa.
                                    @elseif ($tabAktif === 'menunggu')
                                        — belum ada yang memeriksanya, jadi uangnya belum dihitung sebagai masuk.
                                    @endif
                                @else
                                    Belum ada isinya
                                @endif
                            </span>
                        </div>
                    </div>

                    @if ($daftar === [])
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi {{ $adaSaringan ? 'bi-funnel' : 'bi-cash-coin' }}"></i></span>
                            <p class="dsb-kosong-judul">
                                {{ $adaSaringan ? 'Tidak ada bukti yang cocok' : 'Belum ada bukti pembayaran' }}
                            </p>
                            <p class="dsb-kosong-ket">
                                {{ $adaSaringan
                                    ? 'Coba ubah kata kuncinya, atau kembali ke tab Semua.'
                                    : 'Bukti yang dikirim lewat formulir di website Orcha akan muncul di sini.' }}
                            </p>
                        </div>
                    @else
                        <div class="dsb-tabel-bungkus">
                            <table class="dsb-tabel bb-tabel">
                                <thead>
                                    <tr>
                                        <th>Pengirim</th>
                                        <th class="k-sedang">Jenis</th>
                                        <th style="text-align: right;">Nominal</th>
                                        {{-- "Transfer" sendirian tidak menyebut isinya tanggal; satu
                                             kolom di sebelahnya berisi uang, jadi pembaca cepat
                                             mengiranya nominal transfer. --}}
                                        <th class="k-sedang">Tgl transfer</th>
                                        <th>Keadaan</th>
                                        <th style="text-align: right;">Aksi</th>
                                    </tr>
                                </thead>

                                @foreach ($kelompok as $kode => $bukti)
                                    @php
                                        $utama = $bukti->first();
                                        $diterima = $bukti->where('status', 'diterima')->sum('nominal');
                                        $menunggu = $bukti->where('status', 'menunggu')->count();
                                    @endphp

                                    {{-- Satu <tbody> per kode. Kelompok yang dipisah hanya
                                         lewat gaya baris pertama akan ikut pecah begitu
                                         Livewire menggambar ulang separuh tabel; <tbody>
                                         membuat batasnya jadi struktur, bukan penampilan. --}}
                                    <tbody class="bb-blok" wire:key="blok-{{ $kode }}">
                                        <tr class="bb-grup">
                                            <td colspan="6">
                                                <div class="bb-grup-isi">
                                                    <div class="bb-grup-kiri">
                                                        {{-- Kodenya diberi label. Deretan huruf-angka tanpa
                                                             keterangan apa pun ("OT-1608-ZT8K") tidak memberi
                                                             tahu admin baru bahwa itu kode PESANAN, bukan nomor
                                                             bukti atau nomor transaksi bank. --}}
                                                        {{-- Kode yang TIDAK dikenal tidak dilabeli "Pesanan":
                                                             labelnya akan menyatakan sesuatu yang justru sedang
                                                             dibantah lencana merah di sebelahnya. --}}
                                                        <span class="bb-grup-label">{{ $utama['pesanan'] ? 'Pesanan' : 'Kode ditulis' }}</span>
                                                        <span class="dsb-lencana is-abu">{{ $kode }}</span>

                                                        @if ($utama['pesanan'])
                                                            <span class="bb-grup-nama">{{ $utama['pesanan']['nama'] }}</span>
                                                            @if ($utama['pesanan']['keterangan'])
                                                                <span class="bb-grup-ket">{{ $utama['pesanan']['keterangan'] }}</span>
                                                            @endif
                                                        @else
                                                            {{-- Kode salah ketik tetap masuk; ditandai supaya
                                                                 dicocokkan manual. Tab "Kode tak dikenal"
                                                                 mengumpulkan semuanya. --}}
                                                            <span class="dsb-lencana is-merah">
                                                                <i class="bi bi-exclamation-triangle-fill"></i>
                                                                kode tak dikenal
                                                            </span>
                                                        @endif
                                                    </div>

                                                    {{-- Satu kalimat uang, lalu sisanya.

                                                         Sebelumnya tiga serpihan berbaris dengan bobot yang
                                                         hampir sama — "2 bukti di halaman ini", angka hijau,
                                                         dan lencana kuning — sehingga tidak ada yang terbaca
                                                         lebih dulu. Yang paling ingin diketahui admin selalu
                                                         sama: pesanan ini uangnya sudah masuk berapa. Itu
                                                         ditaruh paling akhir (paling dekat tepi kanan, tempat
                                                         mata berhenti) dan diberi bobot sendiri.

                                                         "Sudah masuk", bukan "diterima": kata diterima di sini
                                                         bertabrakan dengan lencana status Diterima di baris
                                                         bawahnya, dan sebagai kata kerja ia terbaca seperti
                                                         perintah. --}}
                                                    <div class="bb-grup-kanan">
                                                        <span class="bb-grup-ket">{{ $bukti->count() }} bukti di halaman ini</span>

                                                        @if ($menunggu > 0)
                                                            <span class="dsb-lencana is-kuning">
                                                                <i class="bi bi-hourglass-split"></i>
                                                                {{ $menunggu }} menunggu dicek
                                                            </span>
                                                        @endif

                                                        {{-- Yang menentukan pesanan sudah dibayar hanya
                                                             bukti yang DITERIMA; yang menunggu belum
                                                             uang. --}}
                                                        @if ($diterima > 0)
                                                            <span class="bb-diterima">
                                                                <i class="bi bi-check-circle-fill"></i>
                                                                Sudah masuk {{ $rupiah($diterima) }}
                                                            </span>
                                                        @else
                                                            <span class="bb-belum">Belum ada uang yang masuk</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>

                                        @foreach ($bukti as $baris)
                                            @php
                                                $doku = ($baris['kanal'] ?? 'transfer') === 'doku';
                                                $wa = $this->tautanWa($baris);

                                                /*
                                                 | Ikon baris menyatakan CARA UANGNYA MASUK, bukan statusnya.
                                                 |
                                                 | Sebelumnya ia memakai satu ikon yang sama untuk semua baris
                                                 | dan hanya warnanya yang berganti mengikuti status — padahal
                                                 | status sudah punya lencana bertulisan di kolom Keadaan dua
                                                 | jengkal di sebelahnya. Tiga warna untuk bentuk yang sama
                                                 | persis bukan informasi, cuma hiasan yang harus dihafalkan
                                                 | lebih dulu sebelum berguna.
                                                 |
                                                 | Cara bayar justru TIDAK tertulis di mana pun pada baris
                                                 | transfer, dan itulah yang menentukan ada-tidaknya gambar
                                                 | bukti untuk dibuka.
                                                 */
                                                $ikonKanal = $doku ? 'bi-lightning-charge-fill' : 'bi-bank';
                                                $warnaKanal = $doku ? '#6366f1' : '#64748b';

                                                // Yang menunggu = satu-satunya yang menuntut keputusan admin.
                                                $perluDicek = $baris['status'] === 'menunggu';
                                            @endphp

                                            <tr class="bb-anggota" wire:key="bayar-{{ $baris['id'] }}">
                                                <td>
                                                    <span class="dsb-tabel-utama">
                                                        <span class="dsb-ikon is-kecil" style="--c: {{ $warnaKanal }}">
                                                            <i class="bi {{ $ikonKanal }}"></i>
                                                        </span>
                                                        <span class="dsb-tabel-teks">
                                                            <span class="dsb-tabel-judul">{{ $baris['atas_nama_pengirim'] }}</span>
                                                            <span class="dsb-tabel-meta">
                                                                <span>{{ $baris['bank_pengirim'] }}</span>
                                                                <span class="bb-urutan">bukti {{ $loop->iteration }} dari {{ $bukti->count() }}</span>

                                                                {{-- Dari mana uangnya masuk.

                                                                     Baris DOKU tidak punya bukti untuk dibuka dan
                                                                     memang tidak perlu dicek — uangnya sudah
                                                                     dipastikan gerbang pembayaran sebelum barisnya
                                                                     lahir. Tanpa penanda ini admin membuka baris itu
                                                                     mencari gambar bukti yang tidak akan pernah ada,
                                                                     lalu mengira datanya rusak. --}}
                                                                @if ($doku)
                                                                    {{-- Tanpa ikon: petirnya sudah jadi ikon baris
                                                                         di kiri, dan dua petir dalam satu baris
                                                                         terbaca seperti dua hal berbeda. --}}
                                                                    <span class="dsb-lencana is-nila">
                                                                        Dibayar online, tanpa bukti transfer
                                                                    </span>
                                                                @endif

                                                                {{-- Salinan kolom Jenis & Transfer, yang menghilang
                                                                     di layar sempit. --}}
                                                                <span class="dsb-tabel-samar">
                                                                    <i class="bi bi-tag"></i>{{ $baris['jenis_label'] }}
                                                                </span>
                                                                <span class="dsb-tabel-samar">
                                                                    <i class="bi bi-calendar-event"></i>{{ $tgl($baris['tanggal_transfer']) ?: '—' }}
                                                                </span>
                                                            </span>
                                                        </span>
                                                    </span>
                                                </td>

                                                <td class="k-sedang" data-judul="Jenis">
                                                    <span class="dsb-tabel-angka">{{ $baris['jenis_label'] }}</span>
                                                </td>

                                                <td style="text-align: right;" data-judul="Nominal">
                                                    <span class="dsb-tabel-angka bb-nominal">{{ $baris['nominal_formatted'] }}</span>
                                                </td>

                                                <td class="k-sedang" data-judul="Tgl transfer">
                                                    <span class="dsb-tabel-angka">{{ $tgl($baris['tanggal_transfer']) ?: '—' }}</span>
                                                    <span class="dsb-tabel-samar">
                                                        dikirim {{ $tgl($baris['dibuat_pada'], 'd M, H:i') }}
                                                    </span>
                                                </td>

                                                <td data-judul="Keadaan">
                                                    <span class="dsb-lencana {{ $lencanaStatus[$baris['status']] ?? 'is-abu' }}">
                                                        {{ $baris['status_label'] }}
                                                    </span>
                                                </td>

                                                <td style="text-align: right;">
                                                    <span class="bb-aksi">
                                                        {{-- Kabar lewat WhatsApp.

                                                             Surat sudah dikirim otomatis tiap status berubah,
                                                             tapi tidak semua pelanggan membuka kotak suratnya.
                                                             Pesannya dibuka dulu di WhatsApp, tidak langsung
                                                             terkirim — yang menekan kirim tetap admin. --}}
                                                        @if ($wa)
                                                            <a href="{{ $wa }}" target="_blank" rel="noopener"
                                                                class="dsb-tabel-btn" style="--c: #25d366"
                                                                data-wa-pesan="{{ $this->pesanWa($baris) }}"
                                                                title="Kabari pelanggan lewat WhatsApp — pesannya sekaligus disalin">
                                                                <i class="bi bi-whatsapp"></i>
                                                            </a>
                                                        @endif

                                                        @if ($baris['bukti'])
                                                            {{-- Menumpang di halaman ini, bukan tab baru: daftar
                                                                 yang sudah digulung tidak ikut kembali ke atas. --}}
                                                            <button type="button" class="dsb-tabel-btn" style="--c: #0284c7"
                                                                title="Lihat foto bukti transfernya"
                                                                aria-label="Lihat foto bukti transfer {{ $baris['atas_nama_pengirim'] }}"
                                                                data-bukti="{{ $tautanBukti($baris['bukti']) }}"
                                                                data-bukti-keterangan="{{ $baris['kode'] }} · {{ $baris['nominal_formatted'] }} · {{ $baris['bank_pengirim'] }} a.n. {{ $baris['atas_nama_pengirim'] }}">
                                                                <i class="bi bi-receipt"></i>
                                                            </button>
                                                        @endif

                                                        {{-- Tautan biasa, bukan tombol Livewire. Lembar ceknya kini
                                                             halaman tersendiri, jadi membukanya tidak bergantung
                                                             pada JavaScript yang harus hidup lebih dulu di halaman
                                                             daftar.

                                                             Sebelumnya seluruh baris dititipkan sebagai JSON di
                                                             dalam wire:click — kode, nominal, nama pengirim,
                                                             catatan bebas pelanggan, sampai jalur berkas buktinya
                                                             — disalin utuh untuk SETIAP baris di halaman. Itu data
                                                             pribadi, dan tidak satu pun darinya perlu berkeliling
                                                             ke peramban hanya supaya admin bisa membuka satu
                                                             lembar. --}}
                                                        {{-- BERTULISAN, bukan ikon sendirian.

                                                             Ini tombol terpenting di barisnya, dan sebelumnya ia
                                                             sebuah kotak ungu bergaris berdampingan dengan kotak
                                                             biru bergaris seukurannya — dua benda yang nyaris
                                                             kembar, dan yang satu membuka gambar sementara yang
                                                             lain membuka halaman keputusan menerima atau menolak
                                                             uang. Admin yang tidak tiap hari memakai layar ini
                                                             harus menebak, dan tebakan yang salah di kolom aksi
                                                             mahal. Aturan yang sama sudah lama dipakai tombol
                                                             aksi Orcha yang lain (lihat partials/gaya).

                                                             Tulisannya mengikuti keadaan barisnya: yang menunggu
                                                             MINTA diputuskan, yang sudah selesai tinggal dilihat.
                                                             Satu kata untuk keduanya membuat baris yang sudah
                                                             beres tetap terbaca seperti pekerjaan.

                                                             Kata "Cek" dipilih mengikuti status_label dari Orcha
                                                             ("Menunggu dicek"), yang tidak bisa diubah dari sini.
                                                             Tombol bertuliskan "Periksa" di sebelah lencana
                                                             "Menunggu dicek" memaksa pembaca menduga-duga apakah
                                                             keduanya pekerjaan yang sama. --}}
                                                        <a href="{{ route('admin.orcha.pembayaran.cek', $baris['id']) }}"
                                                            wire:navigate
                                                            class="dsb-tabel-btn bb-btn-teks {{ $perluDicek ? 'is-perlu' : '' }}"
                                                            style="--c: {{ $perluDicek ? '#7c3aed' : '#64748b' }}"
                                                            title="{{ $perluDicek
                                                                ? 'Buka untuk mengecek buktinya, lalu terima atau tolak'
                                                                : 'Buka untuk melihat rinciannya' }}">
                                                            <i class="bi {{ $perluDicek ? 'bi-clipboard-check' : 'bi-eye' }}"></i>
                                                            <span>{{ $perluDicek ? 'Cek' : 'Lihat' }}</span>
                                                        </a>
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                @endforeach
                            </table>
                        </div>

                        <div class="dsb-kartu-isi bb-kaki">
                            @include('livewire.pages.admin.orcha.partials.paginasi')
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>

    @include('livewire.pages.admin.orcha.partials.salin-wa')
    @include('livewire.pages.admin.orcha.partials.pratinjau-bukti')
    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
