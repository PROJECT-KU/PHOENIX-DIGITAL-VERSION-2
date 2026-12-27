@section('title')
Pembatalan Orcha || lemon
@stop

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon, patokan yang sama dengan Pesanan
         Toko dan Bukti Pembayaran.

         Pembatalan tinggal sendirian di antara layar "Pesanan Masuk": admin
         berpindah dari daftar bukti yang sudah ber-dsb ke daftar pembatalan
         yang masih kartu Bootstrap putih bertabel bergaris, dan harus membaca
         ulang bentuk yang sebenarnya sudah ia kenal. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    {{-- Masih dibutuhkan: lencana status pembatalan & jendela pratinjau. --}}
    @include('livewire.pages.admin.orcha.partials.gaya')

    @php
        $jumlah = (int) ($meta['total'] ?? count($daftar));
        $adaSaringan = $this->adaSaringan();

        $tgl = fn ($t, $f = 'd M Y') => $t
            ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat($f)
            : null;

        /*
         | Dikelompokkan menurut jenis pesanannya.
         |
         | Empat jenis bercampur dalam satu daftar — open trip, private trip,
         | study tour, sewa kendaraan — dan kebijakan potongannya berbeda-beda.
         | Admin yang membacanya berurutan harus memeriksa kolom "Kode" tiap
         | baris hanya untuk tahu aturan mana yang berlaku.
         |
         | Pengelompokan hanya berlaku dalam satu halaman, sama seperti di
         | daftar bukti pembayaran: yang terlempar ke halaman berikutnya tidak
         | ikut terhitung, jadi jumlah di kepala kelompok disebut apa adanya.
         */
        $urutanJenis = ['open_trip', 'private_trip', 'study_tour', 'sewa_kendaraan'];

        $kelompok = collect($daftar)
            ->groupBy(fn ($satu) => $satu['jenis'] ?? 'open_trip')
            ->sortBy(fn ($isi, $jenis) => array_search($jenis, $urutanJenis, true));

        $ikonJenis = [
            'open_trip' => 'bi-signpost-split',
            'private_trip' => 'bi-people',
            'study_tour' => 'bi-mortarboard',
            'sewa_kendaraan' => 'bi-truck',
        ];

        $ikonStatus = [
            'diajukan' => 'bi-hourglass-split',
            'diproses' => 'bi-arrow-repeat',
            'disetujui' => 'bi-check2-circle',
            'dana_dikirim' => 'bi-send-check',
            'ditolak' => 'bi-x-circle',
        ];
    @endphp

    <style>
        /* Gaya khusus layar Pengajuan Pembatalan.

           Dasarnya bahasa rupa dasbor (partials/dasbor-gaya); di sini hanya
           yang tidak ada di sana. Inline, bukan lewat Vite: public/build masuk
           .gitignore dan tidak ikut ter-deploy. */

        /* ===== Saringan ===== */
        .pb-saring {
            display: grid; gap: 12px; align-items: end;
            grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) auto;
        }
        .pb-medan-aksi { display: flex; align-items: flex-end; }
        @media (max-width: 767.98px) {
            .pb-saring { grid-template-columns: minmax(0, 1fr); }
        }

        /* ===== Kepala kelompok =====
           Satu <tbody> per jenis: barisnya tetap baris tabel yang sah, dan
           pemisah antar-kelompok tidak bersandar pada hitungan baris yang
           bergeser tiap kali satu pengajuan masuk atau keluar halaman. */
        .pb-tabel tbody.pb-blok + tbody.pb-blok tr.pb-grup > td { border-top: 1px solid #e9edf3; }
        .pb-tabel tr.pb-grup > td {
            padding: 11px 14px; background: #f8fafc;
            border-bottom: 1px solid #eef2f7;
        }
        .pb-grup-isi {
            display: flex; flex-wrap: wrap; align-items: center;
            justify-content: space-between; gap: 8px 14px;
        }
        .pb-grup-kiri { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; min-width: 0; }
        .pb-grup-nama {
            display: inline-flex; align-items: center; gap: 6px;
            font-weight: 800; color: var(--dsb-tinta, #1c1f26); font-size: .9rem;
        }
        .pb-grup-nama i.bi { color: #7c3aed; font-size: .9rem; line-height: 1; }
        .pb-grup-ket { color: var(--dsb-redup, #94a3b8); font-size: .78rem; }

        /* Anak kelompok diberi garis kiri: tanpanya baris pertama kelompok
           berikutnya terbaca sebagai masih milik kelompok sebelumnya begitu
           kepala kelompoknya tergulir ke luar layar. */
        .pb-tabel tr.pb-anggota > td:first-child { box-shadow: inset 2px 0 0 #e2e8f0; }

        /* ===== Tabel ===== */
        .pb-tabel { min-width: 1040px; }

        /* Kolom perkiraan diberi lebar sendiri dan TIDAK dirata-kanan.

           Rata kanan benar untuk sel yang isinya cuma angka. Di sini angkanya
           diikuti dua baris kalimat yang menerangkan dasarnya, dan rata kanan
           membuat ketiganya berakhir di titik yang sama sementara awalnya
           berbeda-beda — mata tidak punya satu pun garis untuk bersandar, dan
           kalimatnya terbaca seperti potongan yang tercecer. */
        .pb-kol-kembali { width: 215px; }

        /* Kolom rekening diberi lebar sendiri juga. Tanpa itu ia menyusut ke
           sisa ruang dan nomor rekeningnya pecah jadi empat baris — dan nomor
           rekening yang terpotong baris adalah tepat jenis data yang paling
           berbahaya salah dibaca di layar ini. */
        .pb-kol-rekening { width: 165px; }
        .pb-kaki { padding-top: 0; }
        .pb-aksi { display: inline-flex; align-items: center; gap: 7px; justify-content: flex-end; }

        /* Tombol aksi bertulisan, setinggi tombol ikon di sebelahnya. Tetap
           .dsb-tabel-btn supaya warna, tepi, dan perilaku hover-nya satu
           definisi dengan tombol ikon di layar Orcha lainnya. */
        .pb-btn-teks {
            width: auto; gap: 6px; padding: 0 11px;
            font-size: .78rem; font-weight: 700;
            text-decoration: none; white-space: nowrap;
        }
        /* Yang belum diputuskan sedikit lebih menonjol: ia satu-satunya tombol
           di layar ini yang menuntut keputusan, bukan sekadar membuka. */
        .pb-btn-teks.is-perlu { background: #faf5ff; }

        /* ===== Angka pengembalian =====
           Inilah yang dicari admin di tiap baris: "kembalinya berapa". Ia
           pantas lebih berbobot daripada sel di sebelahnya. */
        .pb-kembali { font-weight: 800; color: #15803d; font-size: .88rem; white-space: nowrap; }
        .pb-habis { font-weight: 800; color: #b91c1c; font-size: .82rem; }
        .pb-dasar { display: block; color: var(--dsb-redup, #94a3b8); font-size: .72rem; }
        .pb-belum-hitung { color: var(--dsb-redup, #94a3b8); font-size: .78rem; font-style: italic; }

        {{-- Warna lencana statusnya TIDAK di sini melainkan di partial gaya
             bersama (.pb-status): halaman detail memakai lencana yang sama,
             dan ia tidak memuat berkas ini. Ditinggal di sini, lencananya
             tergambar abu-abu polos di detail tanpa satu pun galat. --}}

        /* Alasan yang ditulis pemohon, dan catatan yang ditulis admin:
           keduanya kalimat orang, jadi dibedakan dari keterangan aplikasi. */
        .pb-penjelasan { display: block; color: var(--dsb-redup, #94a3b8); font-size: .76rem; }

        /* ===== HP =====
           TIDAK ada kolom yang disembunyikan lewat :nth-child — nomor kolom
           adalah patokan yang diam-diam berubah arti begitu satu kolom
           disisipkan. Yang dipakai kelas kolomnya (.k-sedang / .k-lebar), dan
           bahasa rupa dasbor sudah mengurusnya. */
        @media (max-width: 767.98px) {
            .pb-tabel { min-width: 0; }

            /* Kepala kelompok tetap jadi SATU bidang, bukan ikut dipecah jadi
               baris berlabel seperti sel biasa: ia memang bukan data baris,
               melainkan judul atas beberapa baris di bawahnya. */
            .pb-tabel tr.pb-grup { display: block; padding: 0; }
            .pb-tabel tr.pb-grup > td { display: block; padding: 10px 15px; }
            .pb-grup-isi { flex-direction: column; align-items: flex-start; gap: 6px; }

            .pb-tabel tbody td { flex-wrap: wrap; justify-content: flex-end; }
            .pb-tabel tbody td[data-judul]::before { margin-right: auto; }
            .pb-tabel tbody td:first-child { justify-content: flex-start; }

            .pb-tabel tr.pb-anggota { box-shadow: inset 2px 0 0 #e2e8f0; }
            .pb-tabel tr.pb-anggota > td:first-child { box-shadow: none; }
            .pb-tabel .pb-aksi { width: 100%; justify-content: flex-end; }
        }
    </style>

    <div class="dsb">
        {{-- Bilah tab "Pembatalan & Titipan", BUKAN "Pesanan Masuk".

             Tab Pesanan Masuk milik tiga layar yang menjawab satu pertanyaan
             yang sama lewat kode pesanan; menumpangkannya di sini akan
             tergambar tanpa satu pun tab menyala — admin membacanya sebagai
             tab keempat yang gagal dipilih. Yang di bawah ini bilahnya
             sendiri, dan tab Pembatalan di dalamnya memang menyala. --}}
        @include('livewire.pages.admin.orcha.partials.tab-uang-kembali')

        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Pengajuan Pembatalan</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        Permintaan pembatalan beserta rekening pengembalian dananya.
                    </span>
                </p>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== SARINGAN ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="pb-saring">
                            <div class="dsb-medan">
                                <label class="dsb-label" for="pb-cari">Cari pengajuannya</label>
                                @include('livewire.pages.admin.orcha.partials.cari', [
                                    'petunjuk' => 'Kode pendaftaran, nama, atau WhatsApp',
                                    'rupa' => 'dsb',
                                ])
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="pb-status">Keadaan pengajuan</label>
                                <select id="pb-status" wire:model.live="filterStatus" class="dsb-isian">
                                    <option value="" @selected((string) $this->filterStatus === '')>Semua status</option>
                                    @foreach ($pilihanStatus as $kunci => $label)
                                        <option value="{{ $kunci }}" @selected((string) $this->filterStatus === (string) $kunci)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- @if DI LUAR <div>: Blade meninggalkan spasi di dalamnya saat
                                 bernilai salah, dan :empty menolak elemen yang berisi spasi
                                 sekalipun — petaknya tetap berdiri sebagai lubang di ujung
                                 baris saringan. Riwayat lengkapnya di pendaftaran/index. --}}
                            @if ($adaSaringan)
                                <div class="dsb-medan pb-medan-aksi">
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
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #b91c1c"><i class="bi bi-x-octagon"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Pengajuan yang masuk</h2>
                                <span class="dsb-kartu-sub">
                                    @if ($jumlah > 0)
                                        {{ number_format($jumlah, 0, ',', '.') }} pengajuan
                                        — angka pengembaliannya dihitung Orcha menurut kebijakan yang berlaku.
                                    @else
                                        Belum ada isinya
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>

                    @if ($daftar === [])
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon">
                                <i class="bi {{ $adaSaringan ? 'bi-funnel' : 'bi-x-circle' }}"></i>
                            </span>
                            <p class="dsb-kosong-judul">
                                {{ $adaSaringan ? 'Tidak ada pengajuan yang cocok' : 'Belum ada pengajuan pembatalan' }}
                            </p>
                            <p class="dsb-kosong-ket">
                                {{ $adaSaringan
                                    ? 'Coba ubah kata kuncinya, atau kembalikan statusnya ke Semua.'
                                    : 'Pengajuan yang dikirim pelanggan lewat website Orcha akan muncul di sini.' }}
                            </p>
                        </div>
                    @else
                        <div class="dsb-tabel-bungkus">
                            <table class="dsb-tabel pb-tabel">
                                <thead>
                                    <tr>
                                        <th>Pemohon</th>
                                        {{-- Urutannya mengikuti selnya: perkiraan pengembalian lebih
                                             dulu, baru alasan. Sebelumnya kedua judul ini tertukar —
                                             "Alasan" berdiri di atas kolom rupiah dan "Perkiraan
                                             Kembali" di atas kalimat alasannya. --}}
                                        <th class="pb-kol-kembali">Perkiraan Kembali</th>
                                        <th class="k-sedang">Alasan</th>
                                        <th class="k-lebar pb-kol-rekening">Rekening</th>
                                        <th>Keadaan</th>
                                        <th style="text-align: right;">Aksi</th>
                                    </tr>
                                </thead>

                                @foreach ($kelompok as $jenis => $barisJenis)
                                    {{-- Satu <tbody> per jenis. Kelompok yang dipisah hanya
                                         lewat gaya baris pertama akan ikut pecah begitu
                                         Livewire menggambar ulang separuh tabel; <tbody>
                                         membuat batasnya jadi struktur, bukan penampilan. --}}
                                    <tbody class="pb-blok" wire:key="jenis-{{ $jenis }}">
                                        <tr class="pb-grup">
                                            <td colspan="6">
                                                <div class="pb-grup-isi">
                                                    <div class="pb-grup-kiri">
                                                        <span class="pb-grup-nama">
                                                            <i class="bi {{ $ikonJenis[$jenis] ?? 'bi-signpost-split' }}"></i>
                                                            {{ $barisJenis->first()['jenis_label'] ?? 'Open Trip' }}
                                                        </span>
                                                    </div>

                                                    <span class="pb-grup-ket">
                                                        {{ $barisJenis->count() }} pengajuan di halaman ini
                                                    </span>
                                                </div>
                                            </td>
                                        </tr>

                                        @foreach ($barisJenis as $baris)
                                            @php
                                                $belumDiputuskan = in_array($baris['status'], ['diajukan', 'diproses'], true);
                                                $p = $baris['perkiraan'] ?? null;
                                                $rek = $baris['rekening'] ?? [];
                                            @endphp

                                            <tr class="pb-anggota" wire:key="pembatalan-{{ $baris['id'] }}">
                                                <td>
                                                    <span class="dsb-tabel-utama">
                                                        <span class="dsb-ikon is-kecil" style="--c: {{ $belumDiputuskan ? '#d97706' : '#64748b' }}">
                                                            <i class="bi {{ $ikonStatus[$baris['status']] ?? 'bi-circle' }}"></i>
                                                        </span>
                                                        <span class="dsb-tabel-teks">
                                                            <span class="dsb-tabel-judul">{{ $baris['nama_pemohon'] }}</span>
                                                            <span class="dsb-tabel-meta">
                                                                <span class="dsb-lencana is-abu">{{ $baris['kode_pendaftaran'] }}</span>
                                                                {{-- Nomor, jumlah, dan tanggal jadi SATU butir, bukan tiga.

                                                                     Tiga butir terpisah berarti tiga titik tempat barisnya
                                                                     boleh patah, dan di kolom selebar ini ketiganya patah —
                                                                     satu nama pemohon menghabiskan lima baris. Digabung,
                                                                     patahnya tinggal satu dan letaknya bisa ditebak.

                                                                     "1 peserta" pada sewa kendaraan menyesatkan: yang
                                                                     dibatalkan unitnya, bukan orangnya. --}}
                                                                <span>
                                                                    {{ $baris['whatsapp'] }} ·
                                                                    @if (($baris['jenis'] ?? 'open_trip') !== 'sewa_kendaraan')
                                                                        {{ $baris['jumlah_dibatalkan'] }} peserta
                                                                    @else
                                                                        1 unit
                                                                    @endif
                                                                    · diajukan {{ $tgl($baris['dibuat_pada']) }}
                                                                </span>

                                                                {{-- Salinan kolom yang menghilang di layar sempit. --}}
                                                                <span class="dsb-tabel-samar">
                                                                    <i class="bi bi-chat-left-text"></i>{{ $baris['alasan_label'] }}
                                                                </span>
                                                                <span class="dsb-tabel-samar">
                                                                    <i class="bi bi-bank"></i>{{ $rek['bank'] ?? '—' }} {{ $rek['nomor'] ?? '' }}
                                                                </span>
                                                            </span>
                                                        </span>
                                                    </span>
                                                </td>

                                                <td class="pb-kol-kembali" data-judul="Perkiraan Kembali">
                                                    {{-- Perkiraan potongan menurut tangga yang berlaku,
                                                         dihitung Orcha. Pertanyaan pertama pada tiap
                                                         pengajuan selalu "kembalinya berapa", dan sebelum
                                                         ini jawabannya dihitung tangan satu per satu. --}}
                                                    @if ($p)
                                                        {{-- Nol ditulis sebagai kalimat, bukan "Rp 0".

                                                             Angka nol di kolom rupiah terbaca seperti data yang
                                                             belum terisi, dan admin yang awam menyangka
                                                             perhitungannya gagal. Yang sebenarnya terjadi:
                                                             potongannya sebesar seluruh pembayaran, jadi memang
                                                             tidak ada yang dikirim balik. --}}
                                                        @if ($p['kembali'] > 0)
                                                            <span class="pb-kembali">{{ $p['kembali_teks'] }}</span>
                                                            <span class="pb-dasar">
                                                                dari {{ $p['dibayar_teks'] }} yang sudah dibayar,
                                                                dipotong {{ $p['persen'] }}%
                                                            </span>
                                                        @else
                                                            <span class="pb-habis">Tidak ada pengembalian</span>
                                                            <span class="pb-dasar">
                                                                {{ $p['dibayar_teks'] }} yang sudah dibayar dipotong
                                                                {{ $p['persen'] }}% — habis
                                                            </span>
                                                        @endif

                                                        <span class="pb-dasar">{{ $p['batas'] }}</span>
                                                    @else
                                                        {{-- Tanpa tanggal berangkat tidak ada jarak yang bisa
                                                             dihitung; menebak angka pengembalian lebih buruk
                                                             daripada mengosongkannya. --}}
                                                        <span class="pb-belum-hitung">belum bisa dihitung</span>
                                                    @endif
                                                </td>

                                                <td class="k-sedang" data-judul="Alasan">
                                                    <span class="dsb-tabel-angka">{{ $baris['alasan_label'] }}</span>
                                                    @if ($baris['penjelasan'])
                                                        <span class="pb-penjelasan">
                                                            {{ \Illuminate\Support\Str::limit($baris['penjelasan'], 60) }}
                                                        </span>
                                                    @endif
                                                </td>

                                                <td class="k-lebar pb-kol-rekening" data-judul="Rekening">
                                                    <span class="dsb-tabel-angka">{{ $rek['bank'] ?? '—' }}</span>
                                                    <span class="pb-penjelasan">
                                                        {{ $rek['nomor'] ?? '' }}
                                                        @if ($rek['atas_nama'] ?? null)
                                                            · a.n. {{ $rek['atas_nama'] }}
                                                        @endif
                                                    </span>
                                                </td>

                                                <td data-judul="Keadaan">
                                                    {{-- Warnanya mengikuti maknanya. Sebelumnya semuanya
                                                         lencana abu-abu yang sama: "Diajukan", "Disetujui",
                                                         dan "Ditolak" terlihat serupa, padahal ketiganya
                                                         menuntut perbuatan yang sama sekali berbeda. --}}
                                                    <span class="dsb-lencana pb-status" data-status="{{ $baris['status'] }}">
                                                        <i class="bi {{ $ikonStatus[$baris['status']] ?? 'bi-circle' }}"></i>
                                                        {{ $baris['status_label'] }}
                                                    </span>
                                                    @if ($baris['catatan_admin'])
                                                        <span class="pb-penjelasan">
                                                            {{ \Illuminate\Support\Str::limit($baris['catatan_admin'], 40) }}
                                                        </span>
                                                    @endif
                                                </td>

                                                <td style="text-align: right;">
                                                    <span class="pb-aksi">
                                                        {{-- Satu tombol, berlabel.

                                                             Sempat ada dua ikon bersebelahan — mata dan ceklis —
                                                             yang keduanya menuju halaman yang sama. Admin yang
                                                             awam menyangka keduanya berbeda lalu menebak-nebak
                                                             mana yang benar. Labelnya mengikuti keadaan
                                                             pengajuannya: yang belum diputuskan mengajak
                                                             menindaklanjuti, yang sudah tinggal dilihat.

                                                             Tautan biasa, bukan jendela di atas daftar: yang
                                                             menentukan keputusan adalah angka pengembaliannya,
                                                             dan angka itu hanya ada di detail. Admin yang
                                                             memutuskan dari daftar memutuskan tanpa melihat
                                                             uangnya. --}}
                                                        <a href="{{ route('admin.orcha.pembatalan.detail', $baris['id']) }}"
                                                            wire:navigate
                                                            class="dsb-tabel-btn pb-btn-teks {{ $belumDiputuskan ? 'is-perlu' : '' }}"
                                                            style="--c: {{ $belumDiputuskan ? '#7c3aed' : '#64748b' }}"
                                                            title="Buka perhitungan lengkapnya">
                                                            <i class="bi {{ $belumDiputuskan ? 'bi-check2-square' : 'bi-eye' }}"></i>
                                                            <span>{{ $belumDiputuskan ? 'Tindak lanjuti' : 'Lihat' }}</span>
                                                        </a>
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                @endforeach
                            </table>
                        </div>

                        <div class="dsb-kartu-isi pb-kaki">
                            @include('livewire.pages.admin.orcha.partials.paginasi')
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
