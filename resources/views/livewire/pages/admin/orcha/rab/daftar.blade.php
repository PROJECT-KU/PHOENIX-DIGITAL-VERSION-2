@section('title')
RAB & Itinerary || lemon
@stop

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon — patokan yang sama dengan
         dasbor Orcha dan jejak audit. Kelas orcha-* hanya untuk hal yang
         memang khas Orcha (kode pesanan, paginasi API). --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    @php
        $jumlahData = (int) ($meta['total'] ?? count($daftar));
        $adaSaringan = $this->adaSaringan();

        /*
         | Warna per status, dinamai menurut PERAN — kosakata yang sama dengan
         | Pesanan Toko dan dasbor. Sebelumnya kode warnanya ditempel langsung
         | di sini, jadi hijau di layar ini bisa bergeser dari hijau di layar
         | lain tanpa ada yang menyadarinya.
         |
         | Bukan satu peta untuk seluruh Orcha: "baru" di pendaftaran dan
         | "draf" di RAB bukan keadaan yang sama, dan menyamakan warnanya
         | menyamakan artinya.
         |
         | 'selesai' sempat TIDAK ada di sini, dan akibatnya tidak berbunyi:
         | tripnya jatuh ke warna cadangan abu dengan ikon lingkaran kosong —
         | persis sama dengan draf. Padahal justru status inilah yang menuntut
         | rekap keuangan.
         */
        $rupaStatus = [
            'draf' => ['is-abu', 'bi-pencil'],
            'dikirim' => ['is-biru', 'bi-send'],
            'disetujui' => ['is-hijau', 'bi-check-circle'],
            'selesai' => ['is-ungu', 'bi-flag-fill'],
            'batal' => ['is-merah', 'bi-x-circle'],
        ];

        /*
         | Kode warna untuk ikon bulat di sel pertama: .dsb-ikon memakai --c,
         | bukan kelas peran. Satu peta, satu tempat diubah.
         */
        $warnaIkon = [
            'is-abu' => '#64748b', 'is-biru' => '#2b7fb8', 'is-hijau' => '#047857',
            'is-ungu' => '#6d28d9', 'is-merah' => '#be123c', 'is-kuning' => '#b45309',
        ];
    @endphp

    <div class="dsb">
        @include('livewire.pages.admin.orcha.partials.tab-rab')

        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <span class="dsb-kicker"><i class="bi bi-compass"></i> Mode Orcha Journey</span>
                {{-- Bentuknya mengikuti Pesanan Toko: sapaan besar, tanggal
                     hari ini, lalu satu kalimat yang menjelaskan layarnya. --}}
                <h1 class="dsb-salam">RAB &amp; Itinerary</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block"><i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    <span class="d-block">
                        Susun jadwal perjalanan, hitung anggarannya, lalu kirim penawarannya.
                        Harganya dirakit dari Master Harga — tidak diketik ulang tiap penawaran.
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.master-harga') }}" wire:navigate class="dsb-tombol is-lembut" style="--ikon: #b45309">
                    <i class="bi bi-tags"></i><span>Master Harga</span>
                </a>
                <a href="{{ route('admin.orcha.dashboard') }}" wire:navigate class="dsb-tombol is-lembut" style="--ikon: #2b7fb8">
                    <i class="bi bi-speedometer2"></i><span>Dashboard Orcha</span>
                </a>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== KARTU STATUS ==================

             Bentuknya SAMA dengan tab di Pesanan Toko: ikon berwarna, angka
             besar, label di bawahnya, dikelompokkan dengan judul kecil.
             Definisi rupanya satu, di partials/kartu-tab-gaya.

             Kartunya SARINGAN, bukan tab: menekan yang sedang menyala
             melepaskannya kembali. Angka yang menunjuk pekerjaan tetapi
             tidak membawa ke sana cuma menambah beban. --}}
        @include('livewire.pages.admin.partials.kartu-tab-gaya')

        @if ($ringkas !== [])
            @php
                $angka = fn ($k) => (int) ($ringkas[$k] ?? 0);

                $kartu = [
                    'jumlah' => ['Semua penawaran', 'bi-journals', 'var(--dsb-utama)', $angka('jumlah'), false],
                    'draf' => ['Masih draf', 'bi-pencil-square', 'var(--dsb-netral)', $angka('draf'), true],
                    'dikirim' => ['Sudah dikirim', 'bi-send', 'var(--dsb-telaah)', $angka('dikirim'), true],
                    'disetujui' => ['Disetujui', 'bi-check2-circle', 'var(--dsb-aman)', $angka('disetujui'), true],
                    'kedaluwarsa' => ['Lewat masa berlaku', 'bi-alarm-fill', 'var(--dsb-awas)', $angka('kedaluwarsa'), true],
                    'belum_direkap' => ['Keuangan belum direkap', 'bi-clipboard2-x', 'var(--dsb-bahaya)', $angka('belum_direkap'), true],
                ];

                $grupKartu = [
                    ['Sedang berjalan', 'Penawaran yang masih dikerjakan', ['jumlah', 'draf', 'dikirim']],
                    ['Perlu ditindaklanjuti', 'Yang menunggu jawaban atau keputusan', ['disetujui', 'kedaluwarsa', 'belum_direkap']],
                ];
            @endphp

            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="k-12">
                        <div class="pt-grup-deret rb-kartu-status" style="--grup-kolom: minmax(0, 1fr) minmax(0, 1fr)">
                            @foreach ($grupKartu as [$judulGrup, $ketGrup, $kunciGrup])
                                <nav class="pt-grup" aria-label="{{ $judulGrup }}">
                                    <div class="pt-grup-kepala">
                                        <span class="pt-grup-judul">{{ $judulGrup }}</span>
                                        <span class="pt-grup-ket">{{ $ketGrup }}</span>
                                    </div>
                                    <div class="pt-kartu-deret" style="--n: {{ count($kunciGrup) }}">
                                        @foreach ($kunciGrup as $kunci)
                                            @php
                                                [$label, $ikon, $warna, $nilai, $bisaDiklik] = $kartu[$kunci];
                                                $nyala = $bisaDiklik && $this->ubinNyala($kunci);
                                            @endphp
                                            <button type="button" style="--c: {{ $warna }}"
                                                class="pt-kartu-tab {{ $nyala ? 'is-aktif' : '' }} {{ $nilai ? '' : 'is-nol' }} {{ $bisaDiklik ? '' : 'rb-kartu-diam' }}"
                                                aria-pressed="{{ $nyala ? 'true' : 'false' }}"
                                                @if ($bisaDiklik)
                                                    wire:click="pasangUbin('{{ $kunci }}')"
                                                    title="{{ $nyala ? 'Lepas saringannya' : 'Lihat yang '.mb_strtolower($label) }}"
                                                @else
                                                    disabled title="Seluruh penawaran yang tersimpan"
                                                @endif>
                                                <span class="pt-kartu-ikon"><i class="bi {{ $ikon }}"></i></span>
                                                <span class="pt-kartu-teks">
                                                    <span class="pt-kartu-angka">{{ number_format($nilai, 0, ',', '.') }}</span>
                                                    <span class="pt-kartu-label">{{ $label }}</span>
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
        @endif

        {{-- ================== SARINGAN ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        {{-- Cari dulu, sisanya dilipat — pola yang sama dengan
                             Pesanan Toko. Empat kotak saringan berjajar membuat
                             baris pertamanya penuh benda yang jarang disentuh,
                             dan daftarnya terdorong jauh ke bawah layar. --}}
                        <div x-data="{ buka: {{ $this->jumlahSaringLanjut() ? 'true' : 'false' }} }">
                        <div class="rb-saring rb-saring-utama">
                            {{-- Label dipasang sebagai <span>, bukan <label for>:
                                 kotak carinya datang dari partial bersama dan
                                 tidak punya id. Pembacanya tetap terlayani —
                                 partialnya memasang aria-label sendiri. --}}
                            <div class="dsb-medan rb-medan-cari">
                                <span class="dsb-label">Cari</span>
                                @include('livewire.pages.admin.orcha.partials.cari', [
                                    'petunjuk' => 'Kode, nama pelanggan, judul, atau WhatsApp…',
                                    'rupa' => 'dsb',
                                ])
                            </div>

                            <a href="{{ route('admin.orcha.rab.tambah') }}" class="dsb-tombol is-utama" wire:navigate>
                                <i class="bi bi-plus-lg"></i><span>RAB Baru</span>
                            </a>

                            <button type="button" class="dsb-tombol is-lembut" x-on:click="buka = !buka" :aria-expanded="buka">
                                <i class="bi bi-sliders"></i><span>Saringan lainnya</span>
                                @if ($this->jumlahSaringLanjut())
                                    <span class="pt-tab-jumlah is-isi">{{ $this->jumlahSaringLanjut() }}</span>
                                @endif
                                <i class="bi bi-chevron-down rb-lanjutan-panah" :class="buka && 'is-buka'"></i>
                            </button>

                            {{-- Tombol pengosong saringan hanya SATU, dan ada di
                                 kaki kartu ini bersama keterangannya. Dua tombol
                                 yang mengerjakan hal sama di satu kartu membuat
                                 orang berhenti menebak bedanya — lalu tidak
                                 menekan satu pun. --}}
                        </div>

                        {{-- Terbuka sendiri bila ada saringan yang aktif: saringan
                             yang bekerja tetapi tersembunyi membuat daftar yang
                             "kurang" terlihat seperti data hilang. --}}
                        <div class="rb-saring rb-saring-lanjut" x-show="buka" x-cloak>
                            {{-- Tiap kotak diberi LABEL, pola yang sama dengan
                                 Pesanan Toko.

                                 Sebelumnya enam kotak berjajar tanpa satu pun
                                 keterangan, dan yang terbaca hanya pilihan yang
                                 sedang aktif: "Private & open", "Jualan: semua".
                                 Siapa pun yang belum hafal layar ini tidak bisa
                                 tahu kotak mana mengatur apa tanpa membukanya
                                 satu per satu. --}}
                            <div class="dsb-medan">
                                <label class="dsb-label" for="rb-status">Status penawaran</label>
                                <select id="rb-status" class="dsb-isian rb-pilih" wire:model.live="filterStatus">
                                    <option value="" @selected((string) $this->filterStatus === '')>Semua status</option>
                                    @foreach ($status as $kunci => $label)
                                        <option value="{{ $kunci }}" @selected((string) $this->filterStatus === (string) $kunci)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="rb-provinsi">Provinsi</label>
                                <select id="rb-provinsi" class="dsb-isian rb-pilih" wire:model.live="filterProvinsi">
                                    <option value="" @selected((string) $this->filterProvinsi === '')>Semua provinsi</option>
                                    @foreach ($provinsi as $p)
                                        <option value="{{ $p }}" @selected((string) $this->filterProvinsi === (string) $p)>{{ $p }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="dsb-medan">
                                {{-- Tanpa .dsb-label-ket: keterangan tambahan di
                                     dalam label didorong ke kanan, dan pada medan
                                     selebar 180px ia meluber ke kolom sebelahnya
                                     sambil memecah labelnya jadi dua baris. --}}
                                <label class="dsb-label" for="rb-jenis">Jenis trip</label>
                                <select id="rb-jenis" class="dsb-isian rb-pilih" wire:model.live="filterJenis">
                                    <option value="" @selected((string) $this->filterJenis === '')>Semua jenis</option>
                                    <option value="private" @selected((string) $this->filterJenis === 'private')>Private trip</option>
                                    <option value="open" @selected((string) $this->filterJenis === 'open')>Open trip</option>
                                </select>
                            </div>

                            {{-- Sudah dijual di publik? Patokannya paket yang
                                 TAYANG, bukan sekadar punya paket: paket draf
                                 cuma wadah supaya pendaftarannya punya tempat
                                 bergantung — lihat rupaJualan() di komponennya. --}}
                            <div class="dsb-medan">
                                <label class="dsb-label" for="rb-jualan">Sudah dijual di publik?</label>
                                <select id="rb-jualan" class="dsb-isian rb-pilih" wire:model.live="filterJualan">
                                    <option value="" @selected((string) $this->filterJualan === '')>Semua</option>
                                    <option value="tayang" @selected((string) $this->filterJualan === 'tayang')>Tayang di publik</option>
                                    <option value="draf" @selected((string) $this->filterJualan === 'draf')>Paket belum tayang</option>
                                    <option value="belum" @selected((string) $this->filterJualan === 'belum')>Belum jadi paket</option>
                                </select>
                            </div>

                            {{-- Keadaan rekap pengeluaran. Satu-satunya cara
                                 menjawab "mana yang uangnya masih menggantung"
                                 tanpa membuka tiap RAB satu per satu. --}}
                            <div class="dsb-medan">
                                <label class="dsb-label" for="rb-rekap">Rekap keuangan</label>
                                <select id="rb-rekap" class="dsb-isian rb-pilih" wire:model.live="filterRekap">
                                    <option value="" @selected((string) $this->filterRekap === '')>Semua</option>
                                    <option value="belum" @selected((string) $this->filterRekap === 'belum')>Belum direkap</option>
                                    <option value="sebagian" @selected((string) $this->filterRekap === 'sebagian')>Baru sebagian</option>
                                    <option value="lengkap" @selected((string) $this->filterRekap === 'lengkap')>Rekap lengkap</option>
                                </select>
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="rb-urut">Urutkan</label>
                                <select id="rb-urut" class="dsb-isian rb-pilih" wire:model.live="urut">
                                    <option value="" @selected((string) $this->urut === '')>Terbaru di atas</option>
                                    <option value="berangkat" @selected((string) $this->urut === 'berangkat')>Berangkat terdekat</option>
                                    <option value="pelanggan" @selected((string) $this->urut === 'pelanggan')>Nama pelanggan</option>
                                    <option value="lama" @selected((string) $this->urut === 'lama')>Paling lama</option>
                                </select>
                            </div>

                        </div>{{-- /.rb-saring-lanjut --}}

                        {{-- Kaki saringan, mengikuti Pesanan Toko — tetapi
                             kalimatnya KEBALIKANNYA, dan itu disengaja.

                             Di Pesanan Toko angka pada kartu ikut saringan. Di
                             sini tidak: Orcha menghitungnya dari seluruh tabel
                             (lihat ringkasRab()). Tanpa kalimat ini, admin yang
                             menyaring lalu melihat "17 Semua penawaran" di atas
                             tetapi 2 baris di bawah akan mengira datanya hilang
                             — dan angka besarlah yang biasanya dipercaya. --}}
                        @if ($adaSaringan)
                            <div class="rb-saring-kaki">
                                <span class="dsb-kartu-sub">
                                    <i class="bi bi-info-circle"></i>
                                    Daftar di bawah sedang disaring. Angka pada kartu di atas tetap
                                    menghitung SELURUH RAB, bukan yang tampil.
                                </span>
                                <button type="button" wire:click="bersihkanSaringan" class="dsb-tombol is-lembut">
                                    <i class="bi bi-x-circle"></i><span>Kosongkan saringan</span>
                                </button>
                            </div>
                        @endif
                        </div>{{-- /x-data --}}
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== SALIN PENAWARAN ==================

             Penawaran serupa untuk pelanggan lain adalah pekerjaan yang
             paling sering diulang di layar ini. Yang dikosongkan ikut
             nilai aslinya — menyalin biasanya berarti "sama, kecuali
             satu-dua hal". --}}
        @if ($salinDari !== null)
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: var(--dsb-awas)"><i class="bi bi-files"></i></span>
                                <div>
                                    <h3 class="dsb-kartu-judul">Salin penawaran</h3>
                                    <span class="dsb-kartu-sub">
                                        Itinerary dan seluruh baris biayanya ikut tersalin. Salinannya berstatus
                                        <strong>draf</strong> dengan kode dan masa berlaku baru. Kotak yang dibiarkan
                                        kosong memakai isi penawaran aslinya.
                                    </span>
                                </div>
                            </div>
                            <button type="button" wire:click="tutupSalin" class="dsb-tombol is-lembut">
                                <i class="bi bi-x-lg"></i><span>Tutup</span>
                            </button>
                        </div>

                        <div class="dsb-kartu-isi">
                            <div class="rb-salin">
                                <div class="dsb-medan">
                                    <label class="dsb-label" for="rb-salin-nama">
                                        Nama pelanggan <span class="dsb-label-ket">boleh dikosongkan</span>
                                    </label>
                                    <input id="rb-salin-nama" type="text" maxlength="120"
                                        wire:model="salinIsian.nama_pelanggan"
                                        class="dsb-isian @error('salinIsian.nama_pelanggan') is-galat @enderror"
                                        placeholder="Ikut penawaran aslinya">
                                </div>

                                <div class="dsb-medan">
                                    <label class="dsb-label" for="rb-salin-wa">WhatsApp</label>
                                    <input id="rb-salin-wa" type="text" maxlength="32" wire:model="salinIsian.whatsapp"
                                        class="dsb-isian" placeholder="Ikut penawaran aslinya">
                                </div>

                                <div class="dsb-medan">
                                    <label class="dsb-label" for="rb-salin-tgl">Tanggal berangkat</label>
                                    <input id="rb-salin-tgl" type="date" wire:model="salinIsian.tanggal_mulai"
                                        class="dsb-isian">
                                </div>

                                <span class="rb-salin-tombol">
                                    <button type="button" wire:click="salin"
                                        wire:loading.attr="disabled" wire:target="salin"
                                        class="dsb-tombol is-utama">
                                        <i class="bi bi-files" wire:loading.remove wire:target="salin"></i>
                                        <span class="dsb-putar" wire:loading wire:target="salin"></span>
                                        <span>Salin</span>
                                    </button>
                                </span>
                            </div>

                            @error('salinIsian.nama_pelanggan')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== VERSI PENAWARAN ================== --}}
        @if ($versiUntuk !== null)
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: var(--dsb-telaah)"><i class="bi bi-clock-history"></i></span>
                                <div>
                                    <h3 class="dsb-kartu-judul">Versi yang pernah dikirim — {{ $versiMeta['kode'] ?? '' }}</h3>
                                    <span class="dsb-kartu-sub">
                                        Direkam tiap kali status berpindah ke <strong>dikirim</strong>.
                                        Sekarang {{ $versiMeta['harga_kini_teks'] ?? '-' }}.
                                    </span>
                                </div>
                            </div>
                            <button type="button" wire:click="tutupVersi" class="dsb-tombol is-lembut">
                                <i class="bi bi-x-lg"></i><span>Tutup</span>
                            </button>
                        </div>

                        @if ($versi === [])
                            <div class="dsb-kartu-isi">
                                <p class="rb-nihil">
                                    <i class="bi bi-clock-history"></i>
                                    Penawaran ini belum pernah dikirim, jadi belum ada versi yang direkam.
                                </p>
                            </div>
                        @else
                            <div class="dsb-tabel-bungkus">
                                <table class="dsb-tabel">
                                    <thead>
                                        <tr>
                                            <th>Versi</th>
                                            <th class="text-end">Harga saat itu</th>
                                            <th class="text-end">Untung</th>
                                            <th>Oleh</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($versi as $v)
                                            <tr wire:key="versi-{{ $v['id'] }}">
                                                <td data-judul="Versi">
                                                    <span class="rb-utama">
                                                        <span class="dsb-tabel-judul">Versi {{ $v['urutan'] }}</span>
                                                        <span class="dsb-tabel-meta">{{ $v['pada'] }} · {{ $v['pada_teks'] }}</span>
                                                    </span>
                                                </td>
                                                <td data-judul="Harga saat itu" class="text-end">
                                                    <span class="rb-utama is-kanan">
                                                        <span class="dsb-tabel-judul dsb-tabel-angka">{{ $v['harga_total_teks'] }}</span>
                                                        <span class="dsb-tabel-meta dsb-tabel-angka">{{ $v['harga_per_orang_teks'] }}/org · {{ $v['jumlah_peserta'] }} peserta</span>
                                                        @if ($v['beda_kini'])
                                                            {{-- Yang dicari saat pelanggan menyebut angka
                                                                 yang tidak lagi ada di layar. --}}
                                                            <span class="rb-beda">{{ $v['beda_kini'] }}</span>
                                                        @endif
                                                    </span>
                                                </td>
                                                <td data-judul="Untung" class="text-end">
                                                    <span class="rb-utama is-kanan">
                                                        <span class="dsb-tabel-angka rb-untung is-{{ $this->rupaUntung($v['persen_untung'] ?? null) }}">{{ $v['untung_teks'] }}</span>
                                                        @isset($v['persen_untung'])
                                                            <span class="dsb-tabel-meta dsb-tabel-angka">{{ str_replace('.', ',', (string) $v['persen_untung']) }}%</span>
                                                        @endisset
                                                    </span>
                                                </td>
                                                <td data-judul="Oleh">{{ $v['oleh'] ?: 'tidak tercatat' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== DAFTAR ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12" wire:loading.class="dsb-sedang-muat"
                    wire:target="cari,filterStatus,bersihkanSaringan,bersihkanCari,keHalaman">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #4f46e5"><i class="bi bi-calculator"></i></span>
                            <div>
                                <h3 class="dsb-kartu-judul">Rencana anggaran</h3>
                                <span class="dsb-kartu-sub">Terbaru di atas · satu baris = satu penawaran</span>
                            </div>
                        </div>
                        <span class="dsb-chip"><i class="bi bi-list-check"></i>{{ number_format($jumlahData, 0, ',', '.') }} RAB</span>
                    </div>

                    @if ($daftar === [])
                        <div class="dsb-kartu-isi">
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-calculator"></i></span>
                                <p class="dsb-kosong-judul">{{ $adaSaringan ? 'Tidak ada yang cocok' : 'Belum ada RAB' }}</p>
                                <p class="dsb-kosong-ket">
                                    {{ $adaSaringan
                                        ? 'Coba ubah kata kuncinya atau pilih status lain.'
                                        : 'Tekan "RAB Baru" saat ada pelanggan meminta private trip.' }}
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="dsb-tabel-bungkus">
                            <table class="dsb-tabel rb-tabel">
                                <thead>
                                    <tr>
                                        {{-- Ikon status memimpin sel pertama (pola Pesanan
                                             Toko), jadi kolom Status tidak lagi menanggung
                                             sendirian. Yang paling bisa dilepas di layar
                                             sempit: Berangkat ke dan Untung — keduanya
                                             punya salinan di baris lencana. --}}
                                        <th>Perjalanan</th>
                                        <th class="k-lebar">Berangkat ke</th>
                                        <th class="text-end">Harga</th>
                                        <th class="k-sedang text-end">Untung</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($daftar as $baris)
                                        @php
                                            [$rupa, $ikon] = $rupaStatus[$baris['status']] ?? ['is-abu', 'bi-circle'];
                                            $warna = $warnaIkon[$rupa] ?? '#64748b';
                                            [$jLabel, $jIkon, $jRupa, $jKet] = $this->rupaJualan($baris);
                                            $rk = $this->rupaRekap($baris);
                                            // Baris yang uangnya menggantung ditandai garis merah di
                                            // tepi kiri — pola "is-tanda" dari Pesanan Toko. Daftar
                                            // yang hanya mengandalkan lencana kecil di kolom kelima
                                            // menuntut mata membaca tiap baris sampai habis.
                                            $perluRekap = ($baris['rekap']['perlu'] ?? false)
                                                && in_array($baris['rekap']['keadaan'] ?? '', ['belum', 'tanpa_biaya'], true);
                                            $bisaDihapus = empty($baris['kode_pendaftaran']);
                                            $tanggal = $baris['tanggal_mulai']
                                                ? \Illuminate\Support\Carbon::parse($baris['tanggal_mulai'])->locale('id')->translatedFormat('j M Y')
                                                : 'Tanggal belum pasti';
                                        @endphp
                                        <tr wire:key="rab-{{ $baris['id'] }}" @class(['is-tanda' => $perluRekap]) @if ($perluRekap) style="--c: #be123c" @endif>
                                            <td data-judul="Perjalanan">
                                                {{-- SELURUH sel jadi satu tautan, pola Pesanan Toko.
                                                     Sebelumnya hanya judulnya yang bisa diklik: sasaran
                                                     setebal satu baris teks, dan tidak ada apa pun yang
                                                     memberi tahu bahwa barisnya memang bisa dibuka. --}}
                                                <a href="{{ route('admin.orcha.rab.susun', $baris['id']) }}" wire:navigate
                                                    class="dsb-tabel-utama rb-tautan"
                                                    title="Buka penyusun {{ $baris['kode'] }}">
                                                    <span class="dsb-ikon is-kecil" style="--c: {{ $warna }}">
                                                        <i class="bi {{ $ikon }}"></i>
                                                    </span>
                                                    <span class="dsb-tabel-teks">
                                                        <span class="dsb-tabel-judul">{{ $baris['judul'] }}</span>

                                                        <span class="dsb-tabel-meta">
                                                            <span class="orcha-kode">{{ $baris['kode'] }}</span>

                                                            {{-- Jenisnya dari KOLOM jenis, bukan dari judul.
                                                                 Tulisan "Open Trip" / "Private Trip" yang
                                                                 terbaca di judul diketik tangan, sementara
                                                                 saringan jenis memakai kolomnya — dua sumber
                                                                 untuk satu hal. Sekali judulnya keliru, daftarnya
                                                                 berbohong tanpa galat apa pun dan hasil
                                                                 saringannya jadi tidak masuk akal. --}}
                                                            <span class="rb-jenis is-{{ $baris['jenis'] }}">{{ $baris['jenis_label'] }}</span>

                                                            {{-- Atas nama siapa. Open trip berbunyi "Umum" —
                                                                 diisi sistem, bukan admin yang mengarang. --}}
                                                            <span>{{ $baris['nama_pelanggan'] }}</span>
                                                            <span>{{ $baris['jumlah_peserta'] }} orang</span>

                                                            {{-- Salinan kolom yang disembunyikan di layar
                                                                 sempit — tanpa ini tujuan & untungnya
                                                                 hilang sama sekali, bukan cuma pindah. --}}
                                                            <span class="dsb-tabel-samar">
                                                                <i class="bi bi-geo-alt"></i>{{ $baris['daerah'] ?: $baris['provinsi'] }}
                                                            </span>
                                                            <span class="dsb-tabel-samar">
                                                                <i class="bi bi-graph-up-arrow"></i>{{ $baris['untung_teks'] }}
                                                            </span>
                                                        </span>
                                                    </span>
                                                </a>
                                            </td>
                                            <td class="k-lebar" data-judul="Berangkat ke">
                                                <span class="rb-utama">
                                                    <span>{{ $baris['daerah'] ?: $baris['provinsi'] }}</span>
                                                    <span class="dsb-tabel-meta">{{ $tanggal }} · {{ $baris['jumlah_hari'] }}H{{ $baris['jumlah_malam'] }}M</span>
                                                </span>
                                            </td>
                                            <td data-judul="Harga" class="text-end">
                                                <span class="rb-utama is-kanan">
                                                    <span class="dsb-tabel-judul dsb-tabel-angka">{{ $baris['harga_total_teks'] }}</span>
                                                    <span class="dsb-tabel-meta dsb-tabel-angka">
                                                        {{ $baris['harga_per_orang_teks'] }}/org
                                                        {{-- Harga hasil kesepakatan tidak bergerak saat margin
                                                             diubah. Tanpa tanda ini, baris yang "tidak ikut naik"
                                                             saat harga massal dinaikkan terbaca seperti kelewat. --}}
                                                        @if (! empty($baris['harga_nego']))
                                                            <span class="rb-nego-cap" title="Harga disepakati, bukan dihitung dari margin">nego</span>
                                                        @endif
                                                    </span>
                                                </span>
                                            </td>
                                            <td data-judul="Untung" class="k-sedang text-end">
                                                <span class="rb-utama is-kanan">
                                                    {{-- Warnanya ikut tipisnya margin. Selalu hijau
                                                         membuat penawaran yang merugi pun tergambar
                                                         meyakinkan — padahal ini satu-satunya angka
                                                         yang bisa mencegahnya terkirim. --}}
                                                    <span class="dsb-tabel-angka rb-untung is-{{ $this->rupaUntung($baris['persen_untung'] ?? null) }}">
                                                        {{ $baris['untung_teks'] }}
                                                    </span>
                                                    @isset($baris['persen_untung'])
                                                        <span class="dsb-tabel-meta dsb-tabel-angka">{{ str_replace('.', ',', $baris['persen_untung']) }}%</span>
                                                    @endisset
                                                </span>
                                            </td>
                                            <td data-judul="Status">
                                                {{-- DUA TINGKAT, bukan satu tumpukan rata.

                                                     Empat lencana sebobot yang ditumpuk membuat kolom ini
                                                     jadi dinding kata dengan tepi kanan bergerigi, dan
                                                     tidak ada satu pun yang menonjol — mata harus membaca
                                                     keempatnya sebelum tahu mana yang penting.

                                                     Tingkat pertama menjawab "penawaran ini sampai mana".
                                                     Tingkat kedua dua keterangan kerja — sudah dijual
                                                     belum, dan uangnya sudah direkap belum — dicetak
                                                     lebih kecil dan mengalir mendatar. --}}
                                                <span class="rb-status-rak">
                                                    <span class="rb-status-utama">
                                                        <span class="dsb-lencana {{ $rupa }}">
                                                            <i class="bi {{ $ikon }}"></i>{{ $baris['status_label'] }}
                                                        </span>
                                                        @if ($baris['kedaluwarsa'])
                                                            <span class="dsb-lencana is-kuning">
                                                                <i class="bi bi-hourglass-bottom"></i>Lewat masa berlaku
                                                            </span>
                                                        @endif
                                                    </span>

                                                    <span class="rb-status-sisip">
                                                        {{-- Sudah dijual di publik atau belum. Datanya sudah
                                                             lama dikirim Orcha; yang belum ada cuma yang
                                                             menggambarnya, jadi selama ini harus dibuka satu
                                                             per satu. --}}
                                                        <span class="rb-fakta" style="--c: {{ $warnaIkon[$jRupa] ?? '#64748b' }}" title="{{ $jKet }}">
                                                            <i class="bi {{ $jIkon }}"></i>{{ $jLabel }}
                                                        </span>

                                                        {{-- Keadaan rekap keuangan. Kosong pada baris yang
                                                             belum dituntut rekapnya: menandai semua baris
                                                             sekaligus sama dengan tidak menandai apa pun. --}}
                                                        @if ($rk)
                                                            <span class="rb-fakta" style="--c: {{ $warnaIkon[$rk[2]] ?? '#64748b' }}" title="{{ $rk[3] }}">
                                                                <i class="bi {{ $rk[1] }}"></i>{{ $rk[0] }}
                                                            </span>
                                                        @endif

                                                        @if ($baris['kode_pendaftaran'])
                                                            <span class="rb-fakta" style="--c: #94a3b8"
                                                                title="Sudah dijadikan pendaftaran {{ $baris['kode_pendaftaran'] }}">
                                                                <i class="bi bi-link-45deg"></i>{{ $baris['kode_pendaftaran'] }}
                                                            </span>
                                                        @endif

                                                        {{-- Yang TIDAK akan pernah menandai dirinya selesai.

                                                             Trip yang sudah pulang dipindahkan ke "Selesai"
                                                             sendiri tiap daftar ini dibuka — itulah penanda
                                                             yang membuka rekap pengeluaran, dan tanpa
                                                             penyapu itu satu-satunya trip yang pernah
                                                             ditandai adalah trip yang kebetulan diingat.

                                                             Penyapunya berhenti pada RAB tanpa tanggal, dan
                                                             harus: tanpa tanggal tidak ada yang bisa
                                                             disimpulkan, dan menebaknya dari tanggal dibuat
                                                             akan menandai selesai trip yang justru masih
                                                             bulan depan. Sisanya cuma bisa ditandai tangan,
                                                             jadi barisnya mengatakan itu — bukan menunggu
                                                             admin menyimpulkan sendiri kenapa yang satu
                                                             berpindah dan yang lain tidak. --}}
                                                        {{-- Syaratnya dihitung lebih dulu, bukan ditulis
                                                             langsung di dalam percabangannya.

                                                             Kondisi berkurung bersarang yang potongan awalnya
                                                             SAMA dengan percabangan lain di berkas ini — di
                                                             sini "(($baris['status'] ?? '') ..." yang juga
                                                             dipakai tombol Versi di bawah — membuat penyisip
                                                             penanda morph Livewire mencari kurung penutupnya
                                                             lewat pencarian teks dari AWAL berkas. Yang ketemu
                                                             potongan milik percabangan ini, jadi percabangan
                                                             yang satunya kehilangan penanda pembukanya
                                                             sementara penutupnya tetap bertanda. Halamannya
                                                             tetap termuat; yang rusak setiap pembaruan Livewire
                                                             sesudahnya, di Block.appendChild.

                                                             Sebagai peubah, kurungnya seimbang sejak percobaan
                                                             pertama dan pencarian itu tidak pernah jalan.

                                                             CATATAN: nama direktif sengaja ditulis TANPA "@"
                                                             di komentar ini. Penyisipnya membaca sumber mentah,
                                                             komentar Blade ikut terbaca, dan sebuah penutup
                                                             palsu di dalam komentar ikut diberi penanda. --}}
                                                        @php($belumBertanggal = ($baris['status'] ?? '') === 'disetujui' && empty($baris['tanggal_mulai']))

                                                        @if ($belumBertanggal)
                                                            <span class="rb-fakta" style="--c: var(--dsb-awas)"
                                                                title="Trip yang sudah pulang ditandai selesai sendiri, tetapi RAB ini belum punya tanggal mulai — buka rekapnya untuk menandainya tangan.">
                                                                <i class="bi bi-calendar-x"></i>Tanpa tanggal
                                                            </span>
                                                        @endif
                                                    </span>
                                                </span>
                                            </td>
                                            <td data-judul="Aksi" class="text-end">
                                                <span class="dsb-tabel-aksi">
                                                    <a href="{{ route('admin.orcha.rab.susun', $baris['id']) }}" wire:navigate
                                                        class="dsb-tabel-btn" style="--c: #4f46e5" title="Buka penyusun">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    {{-- Keadaan rekapnya sudah lama dicetak di baris ini,
                                                         tetapi jalan menuju layarnya tidak pernah ada:
                                                         satu-satunya pintu masuk ada di dalam penyusun
                                                         RAB, dan yang mencari pekerjaan rekap harus
                                                         membuka penyusunnya dulu untuk sampai ke sana. --}}
                                                    <a href="{{ route('admin.orcha.rab.rekap', $baris['id']) }}" wire:navigate
                                                        class="dsb-tabel-btn" style="--c: #16a34a" title="Rekap pengeluaran">
                                                        <i class="bi bi-receipt"></i>
                                                    </a>
                                                    <a href="{{ route('admin.orcha.rab.ubah', ['rab' => $baris['id'], 'dari' => 'daftar']) }}" wire:navigate
                                                        class="dsb-tabel-btn" style="--c: var(--dsb-telaah)" title="Ubah data perjalanan">
                                                        <i class="bi bi-sliders"></i>
                                                    </a>
                                                    <a href="{{ route('admin.orcha.rab.pdf', ['rab' => $baris['id'], 'jenis' => 'penawaran']) }}"
                                                        class="dsb-tabel-btn" style="--c: #0369a1" title="Unduh PDF penawaran">
                                                        <i class="bi bi-file-earmark-pdf"></i>
                                                    </a>
                                                    {{-- Nomornya sudah tersimpan dan PDF-nya sudah ada,
                                                         tetapi mengirimnya masih manual di SETIAP
                                                         penawaran: unduh, buka WA, cari nomor, ketik. --}}
                                                    @php($wa = $this->tautanWa($baris))
                                                    @if ($wa)
                                                        <a href="{{ $wa }}" target="_blank" rel="noopener"
                                                            class="dsb-tabel-btn" style="--c: var(--dsb-aman)"
                                                            title="Kirim penawarannya lewat WhatsApp">
                                                            <i class="bi bi-whatsapp"></i>
                                                        </a>
                                                    @endif
                                                    {{-- Hanya bila pernah dikirim: tombol yang selalu
                                                         membuka panel kosong mengajari orang untuk
                                                         tidak menekannya lagi. --}}
                                                    @if (($baris['status'] ?? '') !== 'draf')
                                                        <button type="button" wire:click="bukaVersi({{ $baris['id'] }})"
                                                            class="dsb-tabel-btn" style="--c: var(--dsb-telaah)"
                                                            title="Versi penawaran yang pernah dikirim">
                                                            <i class="bi bi-clock-history"></i>
                                                        </button>
                                                    @endif
                                                    <button type="button" wire:click="bukaSalin({{ $baris['id'] }}, {{ json_encode($baris) }})"
                                                        class="dsb-tabel-btn" style="--c: var(--dsb-awas)"
                                                        title="Buat penawaran baru dari salinan ini">
                                                        <i class="bi bi-files"></i>
                                                    </button>
                                                    @if ($bisaDihapus)
                                                        <button type="button" class="dsb-tabel-btn pcek-konfirmasi" style="--c: #be123c"
                                                            data-action="hapus" data-arg="{{ $baris['id'] }}"
                                                            data-title="Hapus RAB {{ $baris['kode'] }}?"
                                                            data-text="Itinerary dan seluruh rincian biayanya ikut terhapus."
                                                            data-confirm="Ya, hapus" data-icon="warning" title="Hapus RAB ini">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    @endif
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <div class="rb-halaman">
                        <label class="rb-baris-pilih">
                            <span>Tampilkan</span>
                            <select class="dsb-isian" wire:model.live="barisHalaman" aria-label="Jumlah baris per halaman">
                                @foreach ([10, 25, 50, 100] as $n)
                                    <option value="{{ $n }}" @selected((int) $this->barisHalaman === $n)>{{ $n }} baris</option>
                                @endforeach
                            </select>
                        </label>
                        @include('livewire.pages.admin.orcha.partials.paginasi')
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- wire:ignore, dan itu bukan kehati-hatian teori.

         Lembar gaya ini berdiri di dalam akar komponen, jadi Livewire ikut
         memorfnya tiap kali layar digambar ulang. Yang terjadi di layar
         rekap: markah BARU tertinggal dengan gaya LAMA — gambar tiba-tiba
         ter-zoom, jarak label berubah, tabel menyusun ulang kolomnya — dan
         tidak satu pun gejalanya menyebut gaya sebagai sebabnya. --}}
    <style wire:ignore>
        /* Saringan: satu baris di layar lebar, melipat sendiri saat sempit. */
        .rb-saring { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .rb-saring > .rb-medan-cari { flex: 1 1 260px; min-width: 0; }
        /* Baris utama: lebar dasarnya dikecilkan supaya cari + tiga tombol
           muat sebaris, bukan menyisakan separuh baris menganggur di kanan.
           Angkanya sama dengan Master Harga, yang kartunya menyempit sampai
           756px pada layar 1200px. */
        .rb-saring-utama > .rb-medan-cari { flex: 1 1 200px; }
        .rb-saring .dsb-tombol { flex: 0 0 auto; }

        /* Tiap kotak saringan berdiri di dalam .dsb-medan bersama labelnya —
           sama dengan Pesanan Toko. Yang melar sekarang MEDANnya, bukan
           kotaknya: label dan kotak harus bergerak bersama, kalau tidak
           labelnya tertinggal di atas kotak yang sudah pindah baris. */
        .rb-saring-lanjut > .dsb-medan { flex: 1 1 180px; min-width: 160px; max-width: 240px; }
        .rb-saring-lanjut > .dsb-medan > .rb-pilih { width: 100%; }

        /* Ponsel: DUA kotak sebaris, bukan enam baris bertumpuk.
           Lebarnya dipatok persis separuh, bukan diserahkan ke flex-basis:
           180px dua kali plus jarak 10px melebihi lebar kartu sekitar empat
           piksel, jadi yang kedua melompat ke baris berikutnya dan daftarnya
           terdorong enam baris ke bawah layar — kurang sedikit, tetapi
           akibatnya sama dengan kurang banyak. */
        @media (max-width: 575.98px) {
            .rb-saring-lanjut > .dsb-medan { flex: 1 1 calc(50% - 5px); min-width: 0; max-width: none; }
        }

        /* Tombol di baris pertama disejajarkan dengan KOTAK carinya, bukan
           dengan labelnya: tanpa ini tombol tergeser naik setinggi label dan
           barisnya terbaca miring. */
        .rb-saring-utama { align-items: flex-end; }

        /* Kaki saringan: keterangan di kiri, tombol kosongkan di kanan. Di
           layar sempit keduanya bertumpuk — tombol yang terdorong keluar
           kartu adalah tombol yang tidak ada. */
        .rb-saring-kaki {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 10px; margin-top: 14px; padding-top: 12px;
            border-top: 1px dashed var(--dsb-tepi, #e9edf3);
        }
        .rb-saring-kaki .dsb-kartu-sub { flex: 1 1 260px; min-width: 0; }

        /* Kotak cari bersama memakai .form-control Bootstrap; yang disamakan
           rupanya saja — markup & perilakunya tetap milik partial. */
        .rb-saring .form-control {
            width: 100%; min-height: 42px; padding: 9px 14px 9px 40px;
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 12px;
            background: #fff; color: var(--dsb-tinta, #1c1f26); font-size: .88rem; box-shadow: none;
        }
        .rb-saring .form-control:focus { border-color: #c7d2fe; box-shadow: 0 0 0 3px rgba(99, 102, 241, .12); outline: 0; }
        .rb-saring .form-control-icon {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            color: #94a3b8; pointer-events: none; z-index: 2;
        }

        /* Isian RAB baru: grid yang membagi habis lebar kartunya, bukan flex
           yang menyisakan ruang kosong di kanan baris terakhir. */
        /* Sel bertumpuk: judul tegas di atas, keterangannya di bawah. */
        .rb-utama { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .rb-utama.is-kanan { align-items: flex-end; }
        .rb-tautan { text-decoration: none; }
        .rb-tautan:hover { color: #4338ca; }
        /* Warna untung mengikuti tipisnya margin — lihat rupaUntung() di
           komponennya. Yang merugi tidak boleh tergambar seperti yang
           sehat. */
        .rb-nego-cap {
            display: inline-block; margin-left: 4px; padding: 0 6px; border-radius: 999px;
            background: #eef2ff; color: #4338ca; font-size: .68rem; font-weight: 700;
            letter-spacing: .03em; text-transform: uppercase; vertical-align: 1px;
        }
        /* Lencana jenis trip: sekecil "nego", karena ia penyerta jati diri
           baris — bukan keadaan yang menuntut keputusan. Warnanya membedakan
           dua hal yang alurnya memang berbeda: open trip dijual ke umum,
           private trip jalan atas nama seseorang. */
        .rb-jenis {
            display: inline-block; padding: 0 7px; border-radius: 999px;
            font-size: .68rem; font-weight: 700; letter-spacing: .02em;
            text-transform: uppercase; white-space: nowrap;
        }
        .rb-jenis.is-open { background: #ecfdf5; color: #047857; }
        .rb-jenis.is-private { background: #eff6ff; color: #1d4ed8; }

        .rb-untung { font-weight: 700; }
        .rb-untung.is-sehat { color: var(--dsb-aman, #047857); }
        .rb-untung.is-tipis { color: var(--dsb-awas, #b45309); }
        .rb-untung.is-rugi { color: var(--dsb-bahaya, #be123c); }
        .rb-untung.is-netral { color: var(--dsb-redup, #6b7280); }

        /* ===== Ringkasan ===== */
        /* Label BOLEH melipat di layar ini: bawaannya nowrap, dan itu ukuran
           kata bahasa Inggris. "Lewat masa berlaku" tidak muat, dan ia
           terpotong di tengah kata tanpa ada yang terlihat salah. */
        .rb-kartu-status .pt-kartu-label { white-space: normal; }
        .rb-kartu-status .pt-kartu-tab { min-height: 118px; }

        /* Kartu "Semua penawaran" bukan saringan, cuma jumlah seluruhnya —
           dibuat tidak terlihat bisa ditekan supaya tidak ada yang menunggu
           sesuatu terjadi. */
        .rb-kartu-diam { cursor: default; }
        .rb-kartu-diam .pt-kartu-ikon { background: #f1f5f9; color: #94a3b8; }

        /* Lebar kolom DIPATOK, dan table-layout: fixed supaya dipatuhi.

           Dengan layout auto, width cuma saran: peramban membaginya menurut
           isi terpanjang, dan yang menang kolom yang isinya tidak bisa
           melipat — empat tombol aksi dan lencana status. Diukur: kolom
           Perjalanan cuma 20,8% sementara Aksi 21,4%, padahal di sanalah
           nama, kode, pelanggan, dan jumlah pesertanya harus muat.

           Angkanya berjumlah 100% dan diturunkan dari isi sebenarnya: aksi
           butuh 154px pada tabel 1038px. */
        .rb-tabel { table-layout: fixed; }
        .rb-tabel thead th { white-space: normal; }
        .rb-tabel th:nth-child(1), .rb-tabel td:nth-child(1) { width: 24%; }
        .rb-tabel th:nth-child(2), .rb-tabel td:nth-child(2) { width: 13%; }
        .rb-tabel th:nth-child(3), .rb-tabel td:nth-child(3) { width: 13%; }
        .rb-tabel th:nth-child(4), .rb-tabel td:nth-child(4) { width: 11%; }
        .rb-tabel th:nth-child(5), .rb-tabel td:nth-child(5) { width: 16%; }
        .rb-tabel th:nth-child(6), .rb-tabel td:nth-child(6) { width: 23%; }

        /* Tombol aksi dirapatkan DI SEMUA LEBAR, bukan cuma di layar kecil.

           Diukur: jumlah kebutuhan minimum keenam kolom 1075px pada tabel
           1038px — tiga puluh tujuh piksel lebih panjang daripada tempatnya.
           Baris yang statusnya "dikirim" punya LIMA tombol, dan lima tombol
           34px butuh 222px; dirapatkan jadi 30px, cukup 194px. Selisihnya
           persis yang kurang. */
        .rb-tabel .dsb-tabel-aksi { gap: 3px; }
        .rb-tabel .dsb-tabel-aksi .dsb-tabel-btn { width: 28px; height: 28px; }

        /* Yang BOLEH melipat di dalam selnya.

           Dengan lebar yang dipatok, isi ber-nowrap meluber keluar sel dan
           menindih tetangganya tanpa satu pun tanda bahwa ada yang salah:
           dua lencana status berdampingan butuh 159px di kolom 138px, dan
           "Rp 558.000/org · NEGO" butuh 168px di kolom 156px. */
        .rb-tabel .rb-utama .dsb-tabel-meta,
        /* Lencana statusnya juga. "Dikirim ke pelanggan" adalah KALIMAT,
           bukan kata: 159px sendirian, lebih lebar daripada kolom mana pun
           yang masuk akal diberikan kepadanya. Hanya di tabel ini — lencana
           di tempat lain memang pendek dan nowrap-nya menolong. */
        .rb-tabel .rb-status-utama .dsb-lencana { white-space: normal; }

        /* Lebar yang ditinggalkan kolom tersembunyi diberikan ke sel jati
           diri, bukan dibagi rata: di sanalah isinya paling banyak. */
        /* Di laptop kecil tombolnya dikecilkan lagi, dan kolom Aksi justru
           DILEBARKAN. Lima tombol tetap lima tombol betapa pun sempit
           layarnya; yang bisa mengalah kolom lain, bukan tombol yang hilang
           di balik tepi kartu. */
        @media (max-width: 1399.98px) {
            .rb-tabel .dsb-tabel-aksi { gap: 2px; }
            .rb-tabel .dsb-tabel-aksi .dsb-tabel-btn { width: 26px; height: 26px; }
            /* Tidak boleh lebih sempit dari ini: kode "RAB-2609-R24J" selebar
               95px dan tidak bisa dipatahkan — memecahnya di tengah membuat
               nomor rujukan yang justru paling sering disalin jadi tak
               terbaca. Satu persen sisanya diambil dari Status, yang
               lencananya memang boleh melipat. */
            .rb-tabel th:nth-child(1), .rb-tabel td:nth-child(1) { width: 21%; }
            .rb-tabel th:nth-child(5), .rb-tabel td:nth-child(5) { width: 14%; }
            /* Nama daerah sering SATU KATA yang panjang — "Yogyakarta" 81px di
               1200 — dan satu kata tidak bisa dipatahkan tanpa memotongnya di
               tengah. Jadi kolomnya yang diberi ruang, bukan katanya yang
               dipotong; yang dua persen itu diambil dari Perjalanan, satu-
               satunya kolom yang isinya memang boleh melipat. */
            .rb-tabel th:nth-child(2), .rb-tabel td:nth-child(2) { width: 15%; }
            .rb-tabel th:nth-child(6), .rb-tabel td:nth-child(6) { width: 26%; }
        }

        /* Berangkat ke tersembunyi: lebarnya dibagi antara sel jati diri dan
           kolom aksi, bukan diberikan semuanya ke salah satunya. */
        /* Ikon status di sel jati diri dilepas lebih dulu, sebelum satu
           kolom pun dipersempit lagi: ia memakan 46px untuk mengulang apa
           yang kolom Status sudah katakan dengan kata-kata. Tanpa ini kode
           "RAB-2609-R24J" kurang 4px dari muat, dan 4px itu hanya bisa
           diambil dari kolom yang isinya tidak boleh melipat. */
        @media (max-width: 1299.98px) {
            .rb-tabel tbody .dsb-tabel-utama > .dsb-ikon { display: none; }
        }

        @media (max-width: 1199.98px) {
            .rb-tabel th:nth-child(1), .rb-tabel td:nth-child(1) { width: 35%; }
            .rb-tabel th:nth-child(6), .rb-tabel td:nth-child(6) { width: 28%; }
        }
        @media (max-width: 991.98px) {
            .rb-tabel th:nth-child(1), .rb-tabel td:nth-child(1) { width: 44%; }
            .rb-tabel th:nth-child(5), .rb-tabel td:nth-child(5) { width: 18%; }
        }

        /* Saringan yang dilipat, pola yang sama dengan Master Harga. */
        .rb-lanjutan-panah { transition: transform .15s ease; }
        .rb-lanjutan-panah.is-buka { transform: rotate(180deg); }
        .rb-saring-lanjut {
            margin-top: 12px; padding-top: 12px;
            border-top: 1px dashed var(--dsb-tepi, #e9edf3);
        }

        /* ===== Salin & versi ===== */
        .rb-salin { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px 14px; }
        .rb-salin > .dsb-medan { flex: 1 1 200px; min-width: 0; }
        .rb-salin-tombol { flex: 0 0 auto; }
        .rb-beda { font-size: .74rem; color: var(--dsb-awas, #b45309); }
        .rb-nihil {
            display: flex; align-items: center; gap: 8px; margin: 0;
            font-size: .84rem; color: var(--dsb-redup, #6b7280);
        }
        .rb-baris-pilih {
            display: inline-flex; align-items: center; gap: 7px; margin-right: auto;
            font-size: .8rem; color: var(--dsb-redup, #6b7280);
        }
        .rb-baris-pilih .dsb-isian { width: auto; height: 36px; padding: 0 30px 0 11px; font-size: .8rem; }
        .rb-baru { margin-left: auto; }
        /* Kolom status dibaca DUA TINGKAT — lihat alasannya di markupnya.
           Jaraknya dibuat lebih lega daripada jarak antarlencana di dalam
           satu tingkat (6px lawan 4px): itulah yang membuat keduanya terbaca
           sebagai dua kelompok, bukan enam benda sederet. */
        .rb-status-rak { display: flex; flex-direction: column; align-items: flex-start; gap: 6px; }
        .rb-status-utama { display: flex; flex-wrap: wrap; gap: 4px; }
        .rb-status-sisip { display: flex; flex-direction: column; gap: 3px; }

        /*
         | Tingkat kedua BUKAN pil berwarna, dan itu seluruh inti penataan ini.
         |
         | Empat pil yang ditumpuk masing-masing selebar tulisannya sendiri
         | meninggalkan tepi kanan bergerigi, dan empat bidang warna di satu
         | sel sempit membuat tidak ada satu pun yang menonjol — padahal
         | hanya satu yang benar-benar perlu menonjol, yaitu status
         | penawarannya. Kolomnya jadi dinding warna yang harus dibaca habis
         | sebelum bisa disimpulkan.
         |
         | Jadi: SATU pil berwarna di atas, sisanya baris keterangan yang
         | semuanya bertulisan sama besar, berwarna sama redup, dan mulai dari
         | garis kiri yang sama. Warnanya pindah ke IKON — artinya tetap
         | terbaca sekilas, tanpa empat kotak berebut perhatian.
         */
        .rb-fakta {
            display: flex; align-items: flex-start; gap: 5px;
            font-size: .74rem; line-height: 1.35; color: var(--dsb-redup, #6b7280);
        }
        .rb-fakta i { color: var(--c, #64748b); font-size: .82rem; line-height: 1.3; flex-shrink: 0; }

        .rb-halaman {
            display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
            padding: 12px clamp(14px, 2vw, 20px); border-top: 1px solid #f1f5f9;
        }
        .rb-halaman > * { margin-bottom: 0 !important; }

        @media (max-width: 991.98px) {
            .rb-saring > .rb-medan-cari { flex: 1 1 100%; }
            .rb-saring > .rb-pilih { flex: 1 1 160px; max-width: none; }
        }

        /* Di ponsel tabel berhenti jadi tabel: tiap baris jadi kartu
           bertumpuk, aturan yang sama dengan daftar lemon lain. */
        @media (max-width: 767.98px) {
            /* table-layout: fixed TERUS BERLAKU walau barisnya sudah jadi
               blok: kotak tabelnya masih ada, jadi persentase kolom di atas
               tetap mengunci lebar sel. Sel "Perjalanan" dapat 24% dari 546px
               — 131px — dan judul perjalanan meluap keluar kartunya tanpa
               satu pun tanda. Kotak tabelnya ikut dibubarkan di sini, dan
               lebar selnya dikembalikan ke isi. */
            .rb-tabel { min-width: 0; display: block; table-layout: auto; }
            .rb-tabel tbody { display: block; }
            .rb-tabel thead { display: none; }
            .rb-tabel tbody tr { display: block; padding: 13px 15px; border-bottom: 1px solid #f2f5f9; }
            /* !important: aturan persentase di atas memakai :nth-child, dan
               bobotnya lebih tinggi daripada pemilih mana pun yang masuk akal
               di sini. */
            .rb-tabel tbody td { width: auto !important; }
            .rb-tabel tbody td {
                display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
                padding: 4px 0; border: 0; text-align: left !important;
            }
            .rb-tabel tbody td[data-judul]::before {
                content: attr(data-judul);
                color: var(--dsb-redup, #6b7280); font-size: .72rem; font-weight: 700;
                letter-spacing: .03em; text-transform: uppercase; flex-shrink: 0;
            }
            /* Isi sel harus boleh menyempit; medan flex yang mempertahankan
               lebar isinya mendorong kartunya keluar layar. */
            .rb-tabel tbody td > * { min-width: 0; overflow-wrap: anywhere; }
            .rb-utama, .rb-status-rak { align-items: flex-end; text-align: right; }
            /* Barisnya ikut rata kanan: tanpa ini kedua tingkat tetap mulai
               dari kiri sementara kotaknya sudah pindah ke kanan, dan yang
               terlihat lencana menggantung di tengah sel. */
            .rb-status-utama { justify-content: flex-end; }
            /* Tingkat kedua adalah flex KOLOM: yang mengatur kiri/kanan di
               situ align-items, bukan justify-content. Tanpa ini tiap baris
               keterangan melar selebar baris terpanjang dan tulisannya
               kembali mulai dari kiri. */
            .rb-status-sisip { align-items: flex-end; text-align: right; }
        }

        @media (max-width: 575.98px) {
            .rb-tabel tbody td { flex-direction: column; align-items: stretch; gap: 2px; }
            .rb-tabel tbody td .rb-utama,
            .rb-tabel tbody td .rb-status-rak { align-items: flex-start; text-align: left; }
            .rb-tabel tbody td .rb-status-utama { justify-content: flex-start; }
            .rb-tabel tbody td .rb-status-sisip { align-items: flex-start; text-align: left; }
        }
    </style>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
