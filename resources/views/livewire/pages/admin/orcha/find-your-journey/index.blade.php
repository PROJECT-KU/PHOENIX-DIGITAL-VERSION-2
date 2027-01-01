@section('title')
Peserta Find Your Journey || lemon
@stop

<div>
    {{-- Dipindahkan ke bahasa rupa dasbor (dsb-*), sebangun dengan
         Pendaftaran Trip.

         Sebelumnya layar ini memakai kartu Bootstrap mentah
         (card border-0 shadow-sm rounded-4) dengan ikon ber-gradien —
         bahasa rupa yang TIDAK dipakai layar Orcha mana pun lagi. Dua daftar
         peserta yang dibuka bergantian oleh orang yang sama dalam satu sesi
         jadi menuntut dipelajari dua kali: kotak carinya berbeda, tombolnya
         berbeda, dan keadaan kosongnya berbeda. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')
    {{-- Gaya pil keterangan/galat di bawah isian. DISERTAKAN di sini,
         dan itu bukan kelengkapan sopan santun: kelas .ob-galat sudah
         dipakai panel catatan, dan tanpa partial ini ia tidak punya
         gaya sama sekali — pesan validasinya tergambar sebagai teks
         hitam kecil yang terbaca seperti keterangan biasa, bukan
         sebagai galat. @once menjaganya tidak tertulis dua kali. --}}
    @include('livewire.pages.admin.orcha.partials.borang-gaya')

    @php
        $adaSaringan = $this->adaSaringan();
        $tabAktif = $this->tabAktif();
        $targetMuat = 'cari,filterStatus,filterRencana,filterTipe,dari,sampai,setTab,'
            .'tandaiDihubungi,simpanCatatan,bersihkanSaringan,keHalaman';
        // Nol berarti "pemilik belum menetapkan nilainya", bukan nol rupiah.
        $voucherBernilai = (int) ($meta['voucher_potongan'] ?? 0) > 0;
    @endphp

    <div class="dsb fyj-daftar">
        @include('livewire.pages.admin.orcha.partials.tab-calon')

        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Find Your Journey</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        Peserta kuis di website Orcha — biasanya diisi bergantian di booth pameran.
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                {{-- Unduhan mengambil SELURUH peserta yang cocok saringan,
                     bukan halaman yang tampil — itulah gunanya data ini
                     dikumpulkan. Judulnya menyebutkannya supaya admin tidak
                     mengira cuma sepuluh baris yang terbawa. --}}
                <button type="button" class="dsb-tombol is-lembut" style="--ikon: #0284c7"
                    wire:click="unduhCsv" wire:loading.attr="disabled" wire:target="unduhCsv"
                    title="Unduh seluruh peserta yang cocok saringan, bukan hanya halaman ini">
                    <i class="bi bi-download"></i>
                    <span wire:loading.remove wire:target="unduhCsv">Unduh CSV</span>
                    <span wire:loading wire:target="unduhCsv">Menyiapkan…</span>
                </button>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== TAB ==================
             Ketiganya menghitung KESELURUHAN, bukan halaman yang tampil.
             Yang dipakai menilai hasil pameran adalah totalnya; angka yang
             ikut berubah tiap kali saringan ditekan tidak bisa dipakai
             menjawab apa pun.

             Bentuknya kartu tab yang BISA DITEKAN — sama dengan Pendaftaran
             Trip, Pesan Kontak, Daftar Tunggu, Sewa Kendaraan, dan setiap
             daftar Orcha yang lain. Sebelumnya kartu ringkasan mati: layar
             menyebut ada 27 prospek gathering lalu membiarkan orangnya
             menebak sendiri bahwa untuk melihat ke-27 itu ia harus membuka
             pemilih "Gathering kantor" dan memilih jawaban yang bunyinya
             persis "Ya, sedang direncanakan". --}}
        <div class="dsb-rak dsb-bagian">
            <div class="k-12">
                <div class="pt-grup-deret">
                    <nav class="pt-grup" aria-label="Cara melihat daftar">
                        <div class="pt-grup-kepala">
                            <span class="pt-grup-judul">Cara melihat daftar</span>
                            <span class="pt-grup-ket">Menghitung seluruh peserta, bukan halaman ini</span>
                        </div>
                        <div class="pt-kartu-deret" style="--n: 6">
                            @foreach ([
                                ['semua', 'Semua peserta', $meta['total_peserta'] ?? null, 'bi-people-fill', '#7c3aed'],

                                /*
                                 | Satu-satunya tab yang menjawab "apa pekerjaan
                                 | HARI INI".
                                 |
                                 | Lima lainnya menjawab "irisan mana" — berguna
                                 | sesudah pameran, dan tidak berubah dari hari ke
                                 | hari. Tanpa tab ini, janji "telepon saya lagi
                                 | tanggal 10" tersimpan rapi di riwayat panggilan
                                 | dan tidak pernah muncul lagi di depan siapa pun
                                 | pada tanggal 10 — prospek yang terang-terangan
                                 | minta dihubungi justru yang paling mudah hilang.
                                 |
                                 | Yang TERLEWAT ikut terhitung, bukan cuma yang
                                 | jatuh tempo hari ini: janji kemarin yang
                                 | terlewat tidak menjadi tidak perlu ditelepon,
                                 | ia menjadi terlambat.
                                 */
                                ['janji', 'Dijanjikan ditelepon lagi', $meta['perlu_dihubungi_lagi'] ?? null, 'bi-calendar-check', '#d97706'],
                                // Yang paling sering dituju sesudah pameran, dan
                                // sampai 1 Jan 2027 tidak bisa ditanyakan sama sekali.
                                ['belum', 'Belum dihubungi', $meta['belum_dihubungi'] ?? null, 'bi-telephone-outbound', '#b45309'],
                                ['gathering', 'Prospek gathering kantor', $meta['prospek_gathering'] ?? null, 'bi-building', '#16a34a'],
                                ['dekat', 'Mau trip < 3 bulan', $meta['trip_dekat'] ?? null, 'bi-calendar-event', '#0284c7'],
                                // Satu-satunya angka yang menilai apakah boothnya
                                // layak diulang.
                                ['pesanan', 'Jadi pesanan', $meta['jadi_pesanan'] ?? null, 'bi-bag-check', '#0f766e'],
                            ] as [$kunci, $label, $angka, $ikon, $warna])
                                @php $iniAktif = $tabAktif === $kunci; @endphp
                                <button type="button" wire:click="setTab('{{ $kunci }}')" style="--c: {{ $warna }}"
                                    class="pt-kartu-tab {{ $iniAktif ? 'is-aktif' : '' }} {{ $angka === 0 ? 'is-nol' : '' }}"
                                    aria-pressed="{{ $iniAktif ? 'true' : 'false' }}">
                                    <span class="pt-kartu-ikon"><i class="bi {{ $ikon }}"></i></span>
                                    <span class="pt-kartu-teks">
                                        {{-- Angkanya hilang jadi "–", bukan "0", bila Orcha belum
                                             mengirimnya: nol yang keliru lebih buruk daripada
                                             tidak ada angka sama sekali — ia terbaca sebagai
                                             "pameran kemarin tidak menghasilkan siapa pun". --}}
                                        <span class="pt-kartu-angka">
                                            {{ $angka === null ? '–' : (999 < $angka ? '999+' : number_format($angka, 0, ',', '.')) }}
                                        </span>
                                        <span class="pt-kartu-label">{{ $label }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </nav>
                </div>
            </div>
        </div>

        {{-- ===== VOUCHERNYA BERJALAN, TAPI NOMINALNYA BELUM DISETEL =====

             Keadaan yang paling mudah lolos dari semua orang, dan paling mahal
             kalau lolos: mesin vouchernya lengkap — kodenya terbit, tercatat,
             sekali pakai, berakhir masa berlakunya — tetapi nominal potongannya
             (ORCHA_VOUCHER_FYJ_POTONGAN) dimulai dari NOL, karena berapa
             rupiahnya adalah keputusan pemilik, bukan keputusan kode.

             Tanpa pita ini tidak ada satu pun tempat yang mengatakannya. Staf
             membaca "voucher" di layar, menyebut "ada potongan untuk Bapak"
             lewat telepon, lalu tagihan yang terkirim tidak berkurang
             serupiah pun — dan yang menanggung selisih janji itu adalah orang
             yang sudah mengucapkannya.

             Hanya muncul saat vouchernya AKTIF dan potongannya nol. Dimatikan
             seluruhnya, pitanya hilang: tidak ada yang perlu disetel. --}}
        @if (($meta['voucher_aktif'] ?? false) && (int) ($meta['voucher_potongan'] ?? 0) === 0)
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <p class="fyj-pita-voucher">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span>
                                Voucher Find Your Journey sudah terbit untuk tiap peserta, tapi
                                <b>nominal potongannya masih Rp 0</b> — jadi tagihan yang memakainya
                                tidak berkurang. Setel <b>ORCHA_VOUCHER_FYJ_POTONGAN</b> di Orcha
                                dulu, dan sampai itu dilakukan jangan menjanjikan potongan apa pun
                                lewat telepon.
                            </span>
                        </p>
                    </div>
                </div>
            </div>
        @elseif (($meta['voucher_aktif'] ?? false) && (int) ($meta['voucher_dipakai'] ?? 0) > 0)
            {{-- Sudah disetel DAN sudah ada yang menukarkannya: satu kalimat,
                 bukan kartu angka sendiri. Inilah satu-satunya ukuran bahwa
                 vouchernya benar-benar sampai ke pesanan, bukan cuma terbit. --}}
            <p class="fyj-pita-voucher is-jalan">
                <i class="bi bi-ticket-perforated-fill"></i>
                <span>
                    {{ number_format((int) $meta['voucher_dipakai'], 0, ',', '.') }} voucher sudah
                    ditukar, potongannya Rp {{ number_format((int) ($meta['voucher_potongan'] ?? 0), 0, ',', '.') }}
                    per pesanan.
                </span>
            </p>
        @endif

        {{-- ================== SARINGAN ================== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-isi">
                    <div class="fyj-saring">
                        <div class="dsb-medan fyj-medan-cari">
                            <label class="dsb-label">Cari orangnya</label>
                            @include('livewire.pages.admin.orcha.partials.cari', [
                                'petunjuk' => 'Nama, WhatsApp, email, instansi, atau kode voucher',
                                'rupa' => 'dsb',
                            ])
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="fyj-gathering">Gathering kantor</label>
                            <select id="fyj-gathering" wire:model.live="filterStatus" class="dsb-isian">
                                <option value="" @selected((string) $this->filterStatus === '')>Semua jawaban</option>
                                @foreach (['Ya, sedang direncanakan', 'Mungkin', 'Tidak'] as $pilihan)
                                    <option value="{{ $pilihan }}" @selected((string) $this->filterStatus === $pilihan)>{{ $pilihan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="fyj-rencana">Rencana trip</label>
                            <select id="fyj-rencana" wire:model.live="filterRencana" class="dsb-isian">
                                <option value="" @selected((string) $this->filterRencana === '')>Semua rencana</option>
                                @foreach (['< 3 bulan', '3–6 bulan', '> 6 bulan', 'Belum tahu'] as $pilihan)
                                    <option value="{{ $pilihan }}" @selected((string) $this->filterRencana === $pilihan)>{{ $pilihan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="fyj-tipe">Tipe pelancong</label>
                            {{-- Saringan ini SUDAH lama ada di API dan tidak pernah
                                 dipakai layar. Layar rinci menjelaskan panjang lebar
                                 kenapa tipe itu penting, lalu daftarnya tidak
                                 menyediakan satu pun cara mengelompokkannya. --}}
                            <select id="fyj-tipe" wire:model.live="filterTipe" class="dsb-isian">
                                <option value="" @selected((string) $this->filterTipe === '')>Semua tipe</option>
                                @foreach ($tipePilihan as $pilihan)
                                    <option value="{{ $pilihan }}" @selected((string) $this->filterTipe === $pilihan)>{{ $pilihan }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Rentang tanggal = SATU PAMERAN.
                             Itulah satuan kerjanya: satu booth, satu daftar untuk
                             ditelepon. Tanpa ini ketiga angka di atas menghitung
                             sepanjang masa, dan sesudah pameran kedua ia berhenti
                             berarti apa pun tentang salah satunya. --}}
                        <div class="dsb-medan fyj-medan-tanggal">
                            <label class="dsb-label" for="fyj-dari">Mengisi antara</label>
                            <div class="fyj-rentang">
                                <input type="date" id="fyj-dari" wire:model.live="dari" class="dsb-isian"
                                    max="{{ $sampai ?: now()->toDateString() }}" aria-label="Tanggal mulai">
                                <span class="fyj-rentang-sambung" aria-hidden="true">–</span>
                                <input type="date" id="fyj-sampai" wire:model.live="sampai" class="dsb-isian"
                                    min="{{ $dari ?: null }}" max="{{ now()->toDateString() }}" aria-label="Tanggal akhir">
                            </div>
                        </div>

                        @if ($adaSaringan)
                            <div class="dsb-medan fyj-medan-bersih">
                                <label class="dsb-label">&nbsp;</label>
                                <button type="button" class="dsb-tombol is-lembut w-100" style="--ikon: #dc2626"
                                    wire:click="bersihkanSaringan">
                                    <i class="bi bi-x-circle"></i><span>Bersihkan saringan</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ================== DAFTAR ================== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12" wire:loading.class="dsb-sedang-muat" wire:target="{{ $targetMuat }}">
                @if (count($daftar) === 0)
                    <div class="dsb-kartu-isi">
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon">
                                <i class="bi {{ $adaSaringan ? 'bi-funnel' : 'bi-compass' }}"></i>
                            </span>
                            <p class="dsb-kosong-judul">
                                {{ $adaSaringan ? 'Tidak ada yang cocok' : 'Belum ada yang mengisi kuis' }}
                            </p>
                            <p class="dsb-kosong-ket">
                                {{ $adaSaringan
                                    ? 'Coba ganti kata pencarian atau pilih jawaban lain.'
                                    : 'Peserta yang mengisi di booth akan muncul di sini sendiri.' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="dsb-tabel-bungkus">
                        <table class="dsb-tabel fyj-tabel">
                            <thead>
                                <tr>
                                    <th>Peserta</th>
                                    {{-- ===== INSTANSI TIDAK BERKOLOM SENDIRI =====

                                         Ia dulu kolom kedua, dan potret 1280 menunjukkan
                                         akibatnya: "Dinas Pariwisata Kabupaten Banyuwangi"
                                         dalam kolom selebar 68px pecah jadi "Pariwisat / a
                                         Kabupate / n Banyuwangi" — penggalan di TENGAH kata,
                                         empat baris, pada nama instansi pemerintah yang akan
                                         disebut lewat telepon. "Nusantara Yogyakarta" sama:
                                         "Nusantar / a Yogyakar / ta".

                                         Sebabnya bukan satu kolom yang kurang lebar,
                                         melainkan delapan kolom yang tidak muat: minimum
                                         isinya berjumlah 1083px di tabel selebar 878px.
                                         Melebarkan instansi berarti menyempitkan yang lain,
                                         dan lubangnya cuma berpindah.

                                         Jadi instansi jadi BARIS KEDUA di kolom yang
                                         menjelaskannya — pola yang sama dengan sisa lemon:
                                         keterangan panjang tidak berkolom sendiri. Ia memang
                                         milik orangnya, bukan sumbu tersendiri, dan tidak
                                         pernah dipakai mengurutkan maupun menyaring.

                                         Tipe & minat tetap .k-lebar: hilang di bawah 1200px,
                                         dan kembali sebagai baris kartu di bawah 768px. --}}
                                    <th class="k-lebar">Tipe &amp; minat</th>
                                    <th>Destinasi</th>
                                    <th>Rencana</th>
                                    <th>Mengisi</th>
                                    <th>Tindak lanjut</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daftar as $baris)
                                    @php
                                        $waktu = $baris['diisi_pada'] ?? $baris['dibuat_pada'] ?? null;
                                        $urlRinci = route('admin.orcha.find-your-journey.detail', $baris['voucher']);
                                    @endphp
                                    <tr wire:key="fyj-{{ $baris['id'] }}">
                                        {{-- ===== Peserta ===== --}}
                                        <td data-judul="Peserta">
                                            <a wire:navigate href="{{ $urlRinci }}" class="dsb-tabel-utama fyj-tautan">
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ $baris['nama'] }}</span>
                                                    <span class="dsb-tabel-meta">
                                                        <span class="orcha-kode">{{ $baris['voucher'] }}</span>
                                                        <span><i class="bi bi-whatsapp"></i>{{ $baris['wa'] }}</span>
                                                    </span>
                                                    {{-- .fyj-sub, BUKAN .dsb-tabel-samar.

                                                         Kelas samar berarti "salinan kolom yang
                                                         menghilang di layar sempit", jadi gaya
                                                         bersamanya menyembunyikannya di >=1200px DAN
                                                         di <768px — ia cuma tergambar di pita tengah.
                                                         Benar untuk salinan; salah untuk surel, yang
                                                         tidak punya kolom sendiri di mana pun. Terukur
                                                         pada potret 1280: alamat surel peserta tidak
                                                         ada di layar sama sekali, padahal ia satu dari
                                                         dua cara menghubungi orangnya. --}}
                                                    @if ($baris['email'])
                                                        <span class="fyj-sub is-surel"><i class="bi bi-envelope"></i>{{ $baris['email'] }}</span>
                                                    @endif

                                                    {{-- Instansi + jabatan, baris keempat orangnya.
                                                         Jabatan disambung dengan titik tengah, bukan
                                                         barisnya sendiri: dua baris samar berturut-turut
                                                         membuat sel ini setinggi enam baris pada peserta
                                                         yang datanya paling lengkap — dan yang paling
                                                         lengkap justru yang paling sering ditelepon. --}}
                                                    @if ($baris['instansi'])
                                                        <span class="fyj-sub"><i class="bi bi-building"></i>{{ $baris['instansi'] }}@if ($baris['jabatan']) · {{ $baris['jabatan'] }}@endif</span>
                                                    @else
                                                        <span class="fyj-sub fyj-sel-kosong"><i class="bi bi-person"></i>bukan dari instansi</span>
                                                    @endif
                                                </span>
                                            </a>

                                            {{-- Prospek gathering ditandai, bukan sekadar
                                                 ditulis di kolomnya sendiri: inilah
                                                 satu-satunya baris yang biasanya
                                                 ditindaklanjuti lebih dulu, dan kolom
                                                 tersendiri untuknya memakan lebar yang
                                                 sama untuk semua baris yang bukan itu. --}}
                                            @php
                                                $lencana = [];

                                                if (($baris['gathering'] ?? '') === 'Ya, sedang direncanakan') {
                                                    $lencana[] = ['is-hijau', 'bi-building', 'Gathering direncanakan'];
                                                }

                                                // Sudah memesan: yang paling mengubah nada
                                                // teleponnya, jadi ia yang paling terlihat.
                                                if ($baris['pesanan_kode'] ?? null) {
                                                    /*
                                                     | KODENYA saja, tanpa kata "Pesanan"
                                                     | di depan.
                                                     |
                                                     | Terukur: "Pesanan OT-2601-K7QM9P"
                                                     | selebar 192px dan tidak boleh
                                                     | pecah, sementara kolom ini cuma
                                                     | kebagian 112px isi di layar 1280 —
                                                     | lencananya luber ke kolom
                                                     | sebelahnya. Ikon tasnya sudah
                                                     | mengatakan "ini pesanan", dan kode
                                                     | berawalan OT-/SK- memang cuma
                                                     | dipakai untuk itu. */
                                                    $lencana[] = ['is-biru', 'bi-bag-check', $baris['pesanan_kode']];
                                                }

                                                if ($baris['voucher_dipakai_pada'] ?? null) {
                                                    $lencana[] = ['is-ungu', 'bi-ticket-perforated', 'Voucher dipakai'];
                                                }
                                            @endphp

                                            @if ($lencana !== [])
                                                <span class="fyj-cip-deret">
                                                    @foreach ($lencana as [$rupa, $ikon, $teks])
                                                        <span class="dsb-lencana {{ $rupa }}">
                                                            <i class="bi {{ $ikon }}"></i>{{ $teks }}
                                                        </span>
                                                    @endforeach
                                                </span>
                                            @endif
                                        </td>

                                        {{-- ===== Tipe & minat ===== --}}
                                        <td data-judul="Tipe &amp; minat" class="k-lebar">
                                            <span class="dsb-tabel-teks">
                                                {{-- Tanda hubung DIGANTI kalimat, seperti sel kosong
                                                     lain di layar ini. "—" di kolom ini pernah
                                                     terbaca sebagai sel yang gagal dimuat, dan di
                                                     sini ia justru menempati baris paling tebal
                                                     dalam selnya. --}}
                                                @if ($baris['tipe'] ?? '')
                                                    <span class="dsb-tabel-judul">{{ $baris['tipe'] }}</span>
                                                @else
                                                    <span class="fyj-sel-kosong">tipenya tidak tercatat</span>
                                                @endif
                                                @if ($baris['minat'] ?? [])
                                                    {{-- DUA chip, sisanya dihitung.

                                                         Lima chip dalam kolom selebar 130px
                                                         tergambar lima baris, dan barisnya
                                                         menaikkan tinggi SELURUH baris tabel
                                                         jadi dua kali lipat — terukur 230px
                                                         pada tangkapan `fyj` di 1280. Minat
                                                         lengkapnya tetap ada di layar rinci
                                                         dan di berkas CSV; yang dibaca di
                                                         daftar cuma "kira-kira ke mana". --}}
                                                    @php
                                                        $minatTampil = array_slice($baris['minat'], 0, 2);
                                                        $minatSisa = count($baris['minat']) - count($minatTampil);
                                                    @endphp
                                                    <span class="dsb-chip-deret">
                                                        @foreach ($minatTampil as $minat)
                                                            <span class="dsb-chip">{{ $minat }}</span>
                                                        @endforeach
                                                        @if ($minatSisa > 0)
                                                            <span class="dsb-chip fyj-chip-sisa"
                                                                title="{{ implode(', ', $baris['minat']) }}">+{{ $minatSisa }} lagi</span>
                                                        @endif
                                                    </span>
                                                @else
                                                    <span class="fyj-sel-kosong">minatnya tidak diisi</span>
                                                @endif
                                            </span>
                                        </td>

                                        {{-- ===== Destinasi =====
                                             Wilayah = hasil rute dari jawaban kuis;
                                             tempat = satu lokasi yang dipilih peserta di
                                             wilayah itu. Keduanya bisa kosong: peserta
                                             lama mengisi sebelum pertanyaan ini ada.
                                             Kosong disebutkan SEBABNYA, bukan ditandai
                                             '—' saja — tanda hubung di kolom ini pernah
                                             terbaca sebagai sel yang gagal dimuat. --}}
                                        <td data-judul="Destinasi">
                                            @if (($baris['wilayah'] ?? '') !== '')
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ $baris['wilayah'] }}</span>
                                                    @if (($baris['tempat'] ?? '') !== '')
                                                        <span class="dsb-tabel-meta">
                                                            <span><i class="bi bi-pin-map"></i>{{ $baris['tempat'] }}</span>
                                                        </span>
                                                    @endif
                                                </span>
                                            @else
                                                <span class="fyj-sel-kosong">mengisi sebelum kuis punya destinasi</span>
                                            @endif
                                        </td>

                                        {{-- ===== Rencana ===== --}}
                                        <td data-judul="Rencana">
                                            @if (($baris['rencana'] ?? '') === '< 3 bulan')
                                                <span class="dsb-lencana is-merah"><i class="bi bi-hourglass-split"></i>&lt; 3 bulan</span>
                                            @elseif ($baris['rencana'])
                                                <span class="dsb-lencana is-abu">{{ $baris['rencana'] }}</span>
                                            @else
                                                <span class="fyj-sel-kosong">rencananya belum diisi</span>
                                            @endif
                                        </td>

                                        {{-- ===== Mengisi ===== --}}
                                        <td data-judul="Mengisi">
                                            @if ($waktu)
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ \Carbon\Carbon::parse($waktu)->locale('id')->translatedFormat('d M Y') }}</span>
                                                    <span class="dsb-tabel-samar">{{ \Carbon\Carbon::parse($waktu)->format('H:i') }} WIB</span>
                                                </span>
                                            @else
                                                <span class="fyj-sel-kosong">waktunya tidak tercatat</span>
                                            @endif
                                        </td>

                                        {{-- ===== Tindak lanjut =====
                                             Satu kolom yang menjawab "sudah ditelepon
                                             belum, dan apa hasilnya". Sampai 1 Jan 2027
                                             tidak ada satu pun jawabannya di layar ini,
                                             padahal Pesan Kontak dan Daftar Tunggu —
                                             dua saudaranya di menu yang sama — punya
                                             keduanya sejak awal. --}}
                                        <td data-judul="Tindak lanjut">
                                            @if ($baris['dihubungi_pada'] ?? null)
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-lencana is-hijau">
                                                        {{-- Satu kata. "Sudah dihubungi"
                                                             selebar 132px di kolom yang
                                                             kebagian 104px — dan barisnya
                                                             di bawah sudah menyebutkan
                                                             tanggal serta nama penelepon,
                                                             jadi kata "sudah" di sini
                                                             tidak menambah apa pun. --}}
                                                        <i class="bi bi-telephone-fill"></i>Dihubungi
                                                    </span>
                                                    <span class="dsb-tabel-samar">
                                                        {{ \Carbon\Carbon::parse($baris['dihubungi_pada'])->locale('id')->translatedFormat('d M') }}
                                                        @if ($baris['dihubungi_oleh'] ?? null)
                                                            · {{ $baris['dihubungi_oleh'] }}
                                                        @endif
                                                    </span>
                                                </span>
                                            @else
                                                <span class="fyj-sel-kosong">belum ditelepon siapa pun</span>
                                            @endif

                                            {{-- HASIL teleponnya, dan bukan hiasan:
                                                 orang yang sudah bilang tidak berminat
                                                 terbaca persis sama dengan yang tertarik
                                                 selama yang tercatat cuma "dihubungi" —
                                                 lalu ia ditelepon lagi oleh staf
                                                 berikutnya, dan panggilan kedua itu
                                                 merugikan dua-duanya. --}}
                                            @if ($baris['hasil_label'] ?? null)
                                                @php
                                                    $warnaHasil = match ($baris['hasil'] ?? null) {
                                                        'diangkat' => 'is-biru',
                                                        'minta_dihubungi_lagi' => 'is-kuning',
                                                        'nomor_salah', 'tidak_berminat' => 'is-merah',
                                                        'jadi_pesanan' => 'is-hijau',
                                                        default => 'is-abu',
                                                    };
                                                @endphp
                                                <span class="dsb-lencana {{ $warnaHasil }} fyj-hasil-lencana">
                                                    {{ $baris['hasil_label'] }}
                                                </span>
                                            @endif

                                            @if ($baris['hubungi_lagi_pada'] ?? null)
                                                <span class="fyj-catatan">
                                                    <i class="bi bi-calendar-check"></i>Telepon lagi
                                                    {{ \Carbon\Carbon::parse($baris['hubungi_lagi_pada'])->locale('id')->translatedFormat('d M Y') }}
                                                </span>
                                            @endif

                                            @if ($baris['catatan'] ?? null)
                                                <span class="fyj-catatan" title="{{ $baris['catatan'] }}">
                                                    <i class="bi bi-sticky"></i>{{ \Illuminate\Support\Str::limit($baris['catatan'], 60) }}
                                                </span>
                                            @endif
                                        </td>

                                        {{-- ===== Aksi ===== --}}
                                        <td data-judul="Aksi" class="text-end">
                                            {{-- Bentuknya SAMA dengan Pendaftaran Trip: tombol
                                                 ikon 34px di dalam .dsb-tabel-aksi, bukan pil
                                                 berlabel. Dua daftar yang dibuka orang yang sama
                                                 dalam satu sesi tidak boleh menuntut dipelajari
                                                 dua kali — dan pil berlabel "Buka" memakan kolom
                                                 selebar 9% yang di sini lebih berguna untuk nama
                                                 destinasi. Ikonnya pun ikon yang sama: yang
                                                 dibuka memang orangnya. --}}
                                            <span class="dsb-tabel-aksi">
                                                @php $sudah = (bool) ($baris['dihubungi_pada'] ?? null); @endphp

                                                <button type="button" class="dsb-tabel-btn"
                                                    style="--c: {{ $sudah ? '#94a3b8' : '#16a34a' }}"
                                                    wire:click="tandaiDihubungi('{{ $baris['voucher'] }}', {{ $sudah ? 'false' : 'true' }})"
                                                    wire:loading.attr="disabled" wire:target="tandaiDihubungi"
                                                    title="{{ $sudah ? 'Lepas tanda sudah dihubungi' : 'Tandai sudah dihubungi' }}">
                                                    <i class="bi {{ $sudah ? 'bi-arrow-counterclockwise' : 'bi-telephone-plus' }}"></i>
                                                </button>

                                                <button type="button" class="dsb-tabel-btn" style="--c: #b45309"
                                                    wire:click="bukaCatatan('{{ $baris['voucher'] }}', @js($baris['catatan'] ?? ''), @js($baris['nama'] ?? ''))"
                                                    title="Catatan untuk {{ $baris['nama'] }}">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>

                                                {{-- "Daftarkan" SENGAJA tidak ada di baris ini,
                                                     dan letaknya di layar rinci.

                                                     Terukur: empat tombol ikon 34px berjarak 6px
                                                     butuh 154px ditambah 20px padding sel = 174px,
                                                     sementara kolomnya hanya kebagian ±140px pada
                                                     tabel selebar 878px di layar 1280 bersidebar.
                                                     Tombol keempat membungkus ke baris kedua dan
                                                     menaikkan tinggi SELURUH baris.

                                                     Dan letaknya di sana memang lebih benar:
                                                     mendaftarkan orang dilakukan sesudah melihat
                                                     paket yang cocok dengannya — yang cuma ada di
                                                     layar rinci. --}}
                                                <a wire:navigate href="{{ $urlRinci }}" class="dsb-tabel-btn"
                                                    style="--c: #0284c7"
                                                    title="Lihat jawaban kuis {{ $baris['nama'] }}">
                                                    <i class="bi bi-person-lines-fill"></i>
                                                </a>
                                            </span>
                                        </td>
                                    </tr>

                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- Kaki penomoran HANYA saat ada barisnya.

                     Diukur: dengan daftar kosong, partial paginasi tidak
                     menggambar apa pun, dan yang tersisa kotak berisi padding
                     18px di bawah keadaan kosong — satu lubang di tata letak
                     tepat di layar yang sudah menyatakan "tidak ada apa-apa".
                     Ketahuan oleh `wadahKosong: 1`, bukan oleh mata. --}}
                @if (count($daftar) > 0)
                    <div class="dsb-kartu-isi fyj-kaki">
                        @include('livewire.pages.admin.orcha.partials.paginasi')
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ================== JENDELA CATATAN ==================

         Permintaan pemilik proyek: catatan ditulis di jendela, bukan di baris
         yang menumpang di bawah barisnya.

         DI AKAR KOMPONEN, bukan di dalam .dsb-kartu. Kartunya ber-overflow
         hidden — jendela yang lahir di dalamnya ikut terpotong begitu ada
         leluhur yang membuat blok penampung. Alasan yang sama sudah ditulis
         di layar Titipan Saldo, dan kerangkanya pun kerangka yang sama
         (.ts-modal milik dasbor-gaya), supaya dua layar yang dibuka orang
         yang sama dalam satu sesi tidak menuntut dipelajari dua kali.

         Namanya dibawa sebagai properti $catatNama: di sini $baris sudah
         tidak ada, dan judul "Catatan untuk" tanpa nama membuat orang
         menulis catatan untuk baris yang salah tanpa pernah tahu. --}}
    @if ($catatVoucher !== null)
        <div class="ts-modal-back" wire:click="tutupCatatan"></div>
        <div class="ts-modal">
            <div class="ts-modal-card dsb fyj-jendela" role="dialog" aria-modal="true"
                aria-label="Catatan untuk {{ $catatNama !== '' ? $catatNama : 'peserta' }}"
                x-on:keydown.escape.window="$wire.tutupCatatan()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-sticky"></i></span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">
                            Catatan untuk {{ $catatNama !== '' ? $catatNama : 'peserta ini' }}
                        </h5>
                        <span class="dsb-kartu-sub">{{ $catatVoucher }}</span>
                    </span>

                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupCatatan"
                        title="Tutup" aria-label="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi">
                    <div class="dsb-medan">
                        <label class="dsb-label" for="fyj-catat">Catatan</label>
                        {{-- Isinya ditulis sebagai ANAK textarea, bukan hanya
                             wire:model. Cacat yang sama pernah lolos di Daftar
                             Tunggu: kotaknya tergambar kosong, dan menyimpan lalu
                             MENGHAPUS catatan yang sudah ada tanpa satu pun galat. --}}
                        <textarea id="fyj-catat" rows="4" wire:model="catatTeks"
                            class="dsb-isian @error('catatTeks') is-galat @enderror"
                            placeholder="Mis. minta ditelepon sesudah Lebaran, rombongan kantor 30 orang"
                            x-init="$nextTick(() => $el.focus())">{{ $catatTeks }}</textarea>
                        @error('catatTeks')
                            <span class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></span>
                        @enderror
                        <div class="ob-ket">
                            <i class="bi bi-eye"></i>
                            <span>Terbaca di daftar dan di layar rinci. Kosongkan untuk menghapusnya.</span>
                        </div>
                    </div>
                </div>

                <div class="dsb-jendela-kaki">
                    {{-- Pendek, dan itu DIUKUR bukan selera: kaki jendelanya
                         flex-wrap, dan pada kartu selebar 560px tombolnya butuh
                         243px dari 516px ruang dalam. Kalimat 281px membuat
                         kakinya melipat — keterangan di baris sendiri, tombol di
                         baris berikutnya, dan lubang selebar 230px di kanan
                         kalimatnya. Ketujuh angka tidak melihatnya: petak yang
                         kosong di baris flex bukan kotak kosong. --}}
                    <div class="ob-ket fyj-kaki-ket">
                        <i class="bi bi-people"></i>
                        <span>Dibaca rekan yang menelepon.</span>
                    </div>

                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupCatatan" class="dsb-tombol is-lembut">
                            Batal
                        </button>

                        <button type="button" wire:click="simpanCatatan" wire:loading.attr="disabled"
                            wire:target="simpanCatatan" class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpanCatatan">
                                <i class="bi bi-check-lg"></i> Simpan catatan
                            </span>
                            <span wire:loading wire:target="simpanCatatan">
                                <span class="dsb-putar is-kecil" role="status" aria-hidden="true"></span>Menyimpan…
                            </span>
                        </button>
                    </span>
                </div>
            </div>
        </div>
    @endif

    <style>
        /* Saringan: pencarian mengambil sisa lebar, dua pemilih berdampingan.
           Di ponsel semuanya selebar penuh — tiga kontrol sebaris di 390px
           menyisakan ±110px masing-masing, dan "Ya, sedang direncanakan"
           tidak terbaca sama sekali di lebar itu. */
        .fyj-daftar .fyj-saring {
            display: grid; gap: 12px;
            grid-template-columns: 1fr;
        }
        /* ===== TIAP PETAK DI TIAP BARIS TERISI =====

           Bentuk lama `2fr 1fr 1fr auto` memuat empat saringan di baris
           pertama lalu meninggalkan rentang tanggal SENDIRIAN di baris kedua,
           menempel kiri, dengan tiga petak kosong di kanannya — terukur di
           1280: lubang selebar 500px, separuh lebar kartunya.

           `wadahKosong` tidak menangkapnya, dan tidak bisa: petak yang kosong
           di kisi BUKAN kotak kosong, ia memang tidak ada. Yang terlihat cuma
           oleh mata, dan pemilik proyek menyebutnya dua kali.

           Jumlah saringan di sini GANJIL (lima, enam kalau tombol bersihkan
           muncul), jadi kisi yang dibagi rata selalu menyisakan petak di baris
           terakhir. Obatnya bukan memaksa lima sebaris — di 1280 itu memberi
           tiap kotak tanggal 86px sementara "01/01/2027" beserta ikon
           pemilihnya butuh ±120px — melainkan membiarkan dua medan MELEBAR
           mengisi sisanya: pencarian dan rentang tanggal, dua medan yang
           memang paling butuh lebar. */
        @media (min-width: 768px) and (max-width: 991.98px) {
            .fyj-daftar .fyj-saring { grid-template-columns: 1fr 1fr; }
            .fyj-daftar .fyj-medan-cari,
            .fyj-daftar .fyj-medan-bersih { grid-column: 1 / -1; }
        }
        @media (min-width: 992px) {
            .fyj-daftar .fyj-saring { grid-template-columns: repeat(4, 1fr); }

            /* Baris 1: cari (2 petak) · gathering · rencana.
               Baris 2: tipe · rentang tanggal (2 petak) · bersihkan. */
            .fyj-daftar .fyj-medan-cari { grid-column: span 2; }
            .fyj-daftar .fyj-medan-tanggal { grid-column: span 2; }

            /* Tanpa tombol bersihkan — keadaan bawaan, dan yang paling sering
               terlihat — rentang tanggal mengambil sisa barisnya sendiri.
               Tanpa aturan ini lubangnya cuma menyusut dari tiga petak jadi
               satu. :last-child yang menentukannya, bukan kelas tambahan:
               tombol bersihkan memang hanya dirender saat ada saringan aktif,
               jadi "terakhir" persis berarti "tombolnya tidak ada". */
            .fyj-daftar .fyj-medan-tanggal:last-child { grid-column: 2 / -1; }
        }

        /* Sama persis dengan .pd-tautan di Pendaftaran Trip, termasuk warna
           sorotnya: dua daftar yang dibuka orang yang sama dalam satu sesi
           tidak boleh memberi isyarat "bisa diklik" yang berbeda. */
        .fyj-daftar .fyj-tautan { text-decoration: none; color: inherit; display: block; }
        .fyj-daftar .fyj-tautan:hover .dsb-tabel-judul { color: #4f46e5; }
        .fyj-daftar .fyj-cip-deret { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 6px; }
        .fyj-daftar .fyj-kaki { padding-top: 10px; }

        /* Kartu tab ganjil yang terakhir mengisi sisa barisnya.

           Tiga kartu di 390px dibagi dua kolom oleh gaya bersama, jadi kartu
           ketiga duduk sendirian dengan petak kosong selebar kartu di
           sebelahnya — lubang yang `wadahKosong` tidak menangkap karena
           petak itu memang tidak ada, bukan kotak yang kosong. Dilebarkan,
           bukan dipaksa tiga sebaris: "Prospek gathering kantor" di kolom
           98px melipat tiga baris dan menaikkan tinggi ketiganya. */
        @media (max-width: 767.98px) {
            .fyj-daftar .pt-kartu-deret > :last-child:nth-child(odd) { grid-column: 1 / -1; }
        }
        /* Chip penghitung dibedakan supaya tidak terbaca sebagai nama minat
           bernama "+3 lagi" — judulnya memuat daftar lengkapnya. */
        .fyj-daftar .fyj-chip-sisa { background: #fff; border: 1px dashed #cbd5e1; color: #64748b; }

        /* Rentang tanggal: dua kotak dan satu penyambung, SATU baris.
           Dua medan terpisah berlabel "Dari" dan "Sampai" terbaca sebagai dua
           saringan yang berdiri sendiri — dan yang mengisi salah satunya saja
           lalu heran kenapa daftarnya tidak berubah seperti dugaannya. */
        .fyj-daftar .fyj-rentang { display: flex; align-items: center; gap: 8px; min-width: 0; }
        .fyj-daftar .fyj-rentang-sambung { flex: 0 0 auto; color: #94a3b8; font-weight: 700; }
        /* Kedua kotaknya MENGISI lebar medannya, tanpa batas atas.
           Dibatasi (sempat dicoba max-width: 15rem), sisa lebarnya jadi ruang
           kosong di kanan medan — lubang yang sama, cuma pindah dari kisi ke
           dalam medannya. Kotak yang melebar memakai bahasa rupa yang sama
           dengan kotak pencarian di atasnya, dan itu yang membuatnya terbaca
           sebagai sengaja. */
        .fyj-daftar .fyj-rentang > .dsb-isian { flex: 1 1 0; min-width: 0; }

        /* Catatan di dalam sel: dipotong, dan judulnya memuat lengkapnya.
           Catatan panjang yang digambar utuh menaikkan tinggi seluruh baris
           demi tulisan yang dibaca sekali setahun. */
        /* Lencana hasil telepon di sel tindak lanjut. Blok sendiri, bukan
           sebaris dengan lencana "Dihubungi": kolomnya kebagian ±104px di 1280,
           dan dua lencana berdampingan di situ mendorong yang kedua keluar
           tanpa pernah terbaca. */
        .fyj-daftar .fyj-hasil-lencana {
            display: inline-flex; margin-top: 4px;
            white-space: normal; text-align: left; max-width: 100%;
        }

        .fyj-daftar .fyj-catatan {
            display: flex; align-items: flex-start; gap: 5px; margin-top: 6px;
            font-size: .76rem; color: #64748b; line-height: 1.35;
        }
        .fyj-daftar .fyj-catatan i.bi { color: #b45309; margin-top: 1px; flex: 0 0 auto; }

        /* Kaki jendela catatan: keterangan di kiri, tombol di kanan — bentuk
           yang sama dengan jendela di Titipan Saldo. Keterangannya boleh
           menyusut, tombolnya TIDAK: yang tergencet lebih dulu harus kalimat
           yang bisa dibaca sebagian, bukan tombol simpan yang terpotong. */
        .ts-modal-card .fyj-kaki-ket { min-width: 0; }

        /* Di ponsel kakinya menumpuk (aturan bersama), dan tombolnya TIDAK
           ikut melebar: keduanya selebar isinya, menempel kiri, menyisakan
           ±100px kosong di kanan "Simpan catatan". Terukur pada tangkapan
           `fyj-catat` di 390px — dan ketujuh angka melaporkan BERSIH, karena
           sisa ruang di baris flex bukan kotak kosong.

           `flex: 1 1 0`, bukan `width: 100%` pada wadahnya: wadahnya SUDAH
           selebar penuh dari aturan bersama, yang tidak melebar anak-anaknya.
           Dipasang hanya di jendela ini, bukan di lembar bersama: 24 tempat
           memakai .dsb-jendela-aksi, sebagian di luar jendela dan sebagian
           sudah punya aturannya sendiri — menyentuh semuanya berarti mengubah
           layar yang tidak diukur putaran ini. Dicatat di RENCANA. */
        @media (max-width: 575.98px) {
            .fyj-jendela .dsb-jendela-aksi > .dsb-tombol { flex: 1 1 0; }
        }

        /* Teks pengganti sel kosong TIDAK boleh memakai .dsb-tabel-samar.
           Kelas itu sengaja `display:none` di ≥1200px — ia untuk keterangan
           TAMBAHAN (email, jabatan, jam) yang boleh hilang saat kolomnya
           sempit. Dipakai untuk kalimat pengganti, sel yang datanya kosong
           tergambar BENAR-BENAR kosong di layar desktop: lubang di tabel,
           dan `wadahKosong` pun tidak menangkapnya karena teksnya ada di DOM.
           Ketahuan dengan membaca gaya bersamanya, bukan dari angka. */
        /* Baris keterangan di bawah nama — surel dan instansi. Selalu
           tergambar, di semua lebar: keduanya tidak punya kolom sendiri,
           jadi tidak ada tempat lain yang menampungnya. */
        .fyj-daftar .fyj-sub {
            display: inline-flex; align-items: flex-start; gap: 5px;
            font-size: .76rem; color: var(--dsb-redup); line-height: 1.4;
        }
        .fyj-daftar .fyj-sub > i.bi { flex: 0 0 auto; margin-top: .18em; }
        .fyj-daftar .fyj-sub.fyj-sel-kosong { color: #94a3b8; font-style: italic; }

        .fyj-daftar .fyj-sel-kosong {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: .76rem; color: #94a3b8; font-style: italic;
        }

        /* Lebar kolom DIPATOK lagi, dan kali ini dari UKURAN.

           Sempat dilepas dengan alasan yang masuk akal: tombol "Buka" tidak
           lagi berlabel, jadi patokan lama yang memerasnya jadi 9% tinggal
           menyisakan ruginya. Yang keliru kesimpulannya — tanpa patokan,
           tata letak otomatis membagi tujuh kolom menurut kata TERPANJANG
           tiap kolom, bukan menurut yang perlu terbaca.

           Terukur pada tangkapan `fyj` di 1280 (tabelnya 878px): kolom
           Instansi dapat ±70px dan "Dinas Pariwisata Kabupaten Banyuwangi"
           tergambar enam baris dengan kata dipenggal di tengah —
           "Pariwisat / a", "Kabupat / en". Kolom Destinasi dapat ±85px dan
           "Nusa Tenggara Timur & sekitarnya" ikut pecah jadi "sekitarny /
           a". Barisnya setinggi 230px demi dua kolom yang sebenarnya cuma
           butuh 150px. Ketujuh angka melaporkan BERSIH — penggalan kata di
           tengah bukan gulir, bukan tumpang tindih, dan bukan sel kosong.

           Persennya dihitung dari lebar yang benar-benar dibutuhkan isinya,
           bukan dibagi rata: tombol 34px + padding sel 20px = 54px (7%),
           tanggal "28 Des 2026" yang tidak boleh pecah ±85px (12%), lencana
           rencana terpanjang "3–6 bulan" ±78px (11%). Sisanya 70% untuk
           empat kolom bertulisan. */
        @media (min-width: 768px) {
            .fyj-daftar .fyj-tabel { table-layout: fixed; }

            /* Tanggalnya tidak boleh pecah dua baris: "16 Des / 2026"
               menaikkan tinggi SELURUH baris demi satu kata.

               nowrap-nya di ISI selnya, BUKAN di selnya. Dipasang di sel, ia
               ikut mengunci kalimat pengganti saat waktunya tidak tercatat —
               dan kalimat itu lebih lebar daripada kolomnya. Terukur pada
               tangkapan `fyj` di 1280: "waktunya tidak tercatat" terpotong
               jadi "waktunya tidak ter" tepat di tepi kolom, menerus ke bawah
               tombol. Ketujuh angka melaporkan BERSIH — teks terpotong bukan
               gulir dan bukan tumpang tindih. */
            .fyj-daftar .fyj-tabel td[data-judul="Aksi"] { white-space: nowrap; }
            .fyj-daftar .fyj-tabel td[data-judul="Mengisi"] .dsb-tabel-judul,
            .fyj-daftar .fyj-tabel td[data-judul="Mengisi"] .dsb-tabel-samar { white-space: nowrap; }

            /* break-word, BUKAN anywhere.

               `anywhere` memenggal kata begitu baris pertama penuh, tanpa
               menunggu kata itu memang lebih lebar daripada kolomnya — itu
               yang membuat "Banyuwangi" jadi "Banyuwang / i" di kolom yang
               sebenarnya cukup. `break-word` memenggal hanya sebagai jalan
               terakhir. Surel dan kode voucher tetap boleh dipenggal di mana
               saja: keduanya satu kata panjang tanpa spasi, dan tanpa itu
               merekalah yang melebarkan tabelnya. */
            .fyj-daftar .fyj-tabel td { overflow-wrap: break-word; }
            .fyj-daftar .fyj-tabel td .dsb-tabel-samar,
            /* Hanya baris SUREL yang boleh dipenggal di mana saja; instansi
               tidak. Sempat keduanya, dan akibatnya "Dinas Pariwisata
               Kabupaten Banyuwangi" kembali pecah jadi "Pariwisat / a" —
               cacat yang persis baru saja ditutup. */
            .fyj-daftar .fyj-tabel td .fyj-sub.is-surel,
            .fyj-daftar .fyj-tabel td .orcha-kode { overflow-wrap: anywhere; }
        }

        /* Lebar kolom DIPATOK lagi, dan kali ini dari UKURAN.

           Sempat dilepas dengan alasan yang masuk akal: tombol "Buka" tidak
           lagi berlabel, jadi patokan lama yang memerasnya jadi 9% tinggal
           menyisakan ruginya. Yang keliru kesimpulannya — tanpa patokan, tata
           letak otomatis membagi kolom menurut kata TERPANJANG tiap kolom,
           bukan menurut yang perlu terbaca.

           Terukur pada tangkapan `fyj` di 1280 (tabelnya 878px): kolom
           Instansi dapat ±70px dan "Dinas Pariwisata Kabupaten Banyuwangi"
           tergambar enam baris dengan kata dipenggal di tengah —
           "Pariwisat / a", "Kabupat / en". Kolom Destinasi dapat ±85px dan
           "Nusa Tenggara Timur & sekitarnya" ikut pecah jadi "sekitarny / a".
           Barisnya setinggi 230px demi dua kolom yang sebenarnya cuma butuh
           150px. Ketujuh angka melaporkan BERSIH — penggalan kata di tengah
           bukan gulir, bukan tumpang tindih, dan bukan sel kosong.

           SATU PITA SATU DAFTAR PERSEN, dan tiap daftar berjumlah 100 sendiri.
           Kolom yang disembunyikan .k-lebar / .k-sedang tidak boleh ikut
           dihitung: persen yang berjumlah 130 dibagi ulang oleh peramban
           menurut perbandingannya, jadi angka yang ditulis berhenti berarti
           apa pun. `PenjagaLebarKolomFyj` di OrchaFindYourJourneyTest
           memeriksa penjumlahannya.

           Angkanya dihitung dari lebar yang benar-benar dibutuhkan isinya,
           bukan dibagi rata: tombol 34px + padding sel 20px = 54px, tanggal
           "28 Des 2026" yang tidak boleh pecah ±85px, lencana rencana
           terpanjang "3–6 bulan" ±78px. */
        @media (min-width: 1200px) {
            /* Angka di bawah DIHITUNG dari lebar yang benar-benar dibutuhkan
               isinya, diukur di 1280 (tabelnya 878px) dengan probe yang
               membandingkan anak terlebar tiap kolom dengan lebar isi selnya:

                 Peserta 110 · Instansi 69 · Tipe & minat 60 · Destinasi 69
                 Rencana 88 · Mengisi 89 · Tindak lanjut 100 · Aksi 114

               Jumlahnya 699 + 8x20 padding = 859, dan tabelnya 878. Muat,
               tetapi HANYA sesudah tiga hal di atas dikerjakan: padding
               mendatar diturunkan ke 10px, lencana & chip boleh membungkus,
               dan dua lencana terpanjang dipendekkan. Sebelum itu jumlahnya
               1083 — lebih lebar 205px daripada tabelnya, dan selisih itulah
               yang tergambar sebagai chip "Pantai & pulau" yang menindih
               kolom Destinasi sejauh 19px. */
            .fyj-daftar .fyj-tabel thead th:nth-child(1) { width: 21%; }  /* Peserta */
            /* 11, bukan 10. Chip minat tidak bisa menyusut di bawah 66px —
               22px padding+garis ditambah 44px kata "Pantai" yang tidak boleh
               dipecah — dan 10% cuma memberi 68px, nyaris tanpa sisa. */
            .fyj-daftar .fyj-tabel thead th:nth-child(2) { width: 11%; }  /* Tipe & minat */
            .fyj-daftar .fyj-tabel thead th:nth-child(3) { width: 12%; }  /* Destinasi */
            .fyj-daftar .fyj-tabel thead th:nth-child(4) { width: 12%; }  /* Rencana */
            .fyj-daftar .fyj-tabel thead th:nth-child(5) { width: 13%; }  /* Mengisi */
            .fyj-daftar .fyj-tabel thead th:nth-child(6) { width: 15%; }  /* Tindak lanjut */
            .fyj-daftar .fyj-tabel thead th:nth-child(7) { width: 16%; }  /* Aksi */
        }

        /* ===== DELAPAN KOLOM DI 1280 CUMA MUAT KALAU TIGA HAL INI DIKERJAKAN =====

           Terukur, bukan dikira: minimum isi kedelapan kolomnya berjumlah
           1083px sementara tabelnya 878px. Ketiga hal di bawah menutup
           selisih 205px itu, dan tidak satu pun bisa dilewati.

           1) Padding mendatar sel 14px -> 10px. Delapan kolom x dua sisi =
              64px, didapat tanpa menyentuh satu pun isi. Padding TEGAKnya
              tetap 12px: yang dicari lebar, bukan baris yang lebih rapat. */
        @media (min-width: 768px) {
            .fyj-daftar .fyj-tabel thead th,
            .fyj-daftar .fyj-tabel tbody td { padding-inline: 10px; }

            /* 2) Lencana & chip BOLEH membungkus di dalam tabel ini.

                  Bawaannya white-space: nowrap, dan itu benar di tempat lain —
                  lencana yang pecah dua baris di kepala halaman terbaca
                  seperti dua lencana. Di dalam sel selebar 79px ia justru
                  satu-satunya hal yang bisa LUBER keluar kolomnya, dan
                  lubernya tidak tertangkap mata: chip "Pantai & pulau"
                  menindih teks "Labuan Bajo & Komodo" di kolom sebelahnya
                  selama berbulan-bulan tanpa ada yang menyebutnya.

                  break-word, bukan anywhere: yang pertama cuma memecah kata
                  yang memang tidak muat utuh, yang kedua memecah di mana saja
                  dan menghasilkan "Pantai & pul / au". */
            .fyj-daftar .fyj-tabel .dsb-lencana,
            .fyj-daftar .fyj-tabel .dsb-chip {
                white-space: normal;
                overflow-wrap: break-word;
                max-width: 100%;
                text-align: left;
            }
        }
        /* Tipe & minat (.k-lebar) menyingkir: enam kolom membagi 100 sendiri.

           Sejak instansi jadi baris kedua di kolom Peserta, pita ini dan pita
           768-991 memperlihatkan KOLOM YANG SAMA — bedanya cuma lebar tabelnya
           dan min-width yang dilepas di bawah. Angkanya tetap ditulis dua kali,
           bukan digabung: lebar tabelnya berbeda ±200px, dan persen yang pas di
           992 memberi kolom tanggal 69px di 768 — tepat di bawah 89px yang
           dibutuhkan "29 Des 2026" untuk tidak pecah. */
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .fyj-daftar .fyj-tabel thead th:nth-child(1) { width: 24%; }  /* Peserta */
            .fyj-daftar .fyj-tabel thead th:nth-child(3) { width: 14%; }  /* Destinasi */
            .fyj-daftar .fyj-tabel thead th:nth-child(4) { width: 13%; }  /* Rencana */
            .fyj-daftar .fyj-tabel thead th:nth-child(5) { width: 15%; }  /* Mengisi */
            .fyj-daftar .fyj-tabel thead th:nth-child(6) { width: 17%; }  /* Tindak lanjut */
            .fyj-daftar .fyj-tabel thead th:nth-child(7) { width: 17%; }  /* Aksi */
        }
        @media (min-width: 768px) and (max-width: 991.98px) {
            /* min-width 720px bawaan DILEPAS di pita ini.

               Angka itu dipasang di gaya bersama untuk tabel delapan kolom;
               di sini kolomnya tinggal enam dan 720px lebih lebar daripada
               kartunya sendiri (±684px di layar 768). Akibatnya terukur pada
               tangkapan `fyj` di 768: kolom "Buka" beserta tombolnya
               terpotong di tepi kanan kartu, dan baru bisa dijangkau dengan
               menggulir tabelnya ke samping — satu-satunya jalan keluar dari
               baris itu disembunyikan di balik gulir yang tidak ada
               tandanya. Ketujuh angka melaporkan BERSIH: gulirnya terjadi DI
               DALAM .dsb-tabel-bungkus, yang memang dibolehkan. */
            .fyj-daftar .fyj-tabel { min-width: 0; }

            /* Diukur di 768: tabelnya 681px, jadi 561px isi sesudah 6x20
               padding. Minimum tiap kolom — Peserta 110, Destinasi 70,
               Rencana 62, Mengisi 89, Tindak lanjut 95, Aksi 120 — berjumlah
               546, dan sisanya 15px dibagi ke Peserta dan Destinasi.

               Angka Destinasi dan Rencana ditentukan oleh JUDUL kolomnya,
               bukan isinya: judul di .dsb-tabel nowrap dengan overflow
               visible, jadi "Destinasi" selebar 70px di kolom beriisi 54px
               tidak terpotong — ia MELUBER ke judul sebelahnya, dan potret
               768 memajang "Tipe & minatDestinasi" bersambung tanpa spasi.
               Ketujuh angka melaporkan BERSIH: judul yang meluber bukan
               gulir, bukan tumpang tindih kotak, dan bukan sel kosong. */
            .fyj-daftar .fyj-tabel thead th:nth-child(1) { width: 20%; }  /* Peserta */
            .fyj-daftar .fyj-tabel thead th:nth-child(3) { width: 14%; }  /* Destinasi */
            .fyj-daftar .fyj-tabel thead th:nth-child(4) { width: 12%; }  /* Rencana */
            .fyj-daftar .fyj-tabel thead th:nth-child(5) { width: 16%; }  /* Mengisi */
            .fyj-daftar .fyj-tabel thead th:nth-child(6) { width: 17%; }  /* Tindak lanjut */
            .fyj-daftar .fyj-tabel thead th:nth-child(7) { width: 21%; }  /* Aksi */
        }

        /* Di bawah 768px tabelnya jadi kartu — titik potong yang SAMA dengan
           Pendaftaran Trip, dan bentuk yang sama pula.

           Dua hal diperbaiki sekaligus di sini, dan keduanya cacat terukur:

           1. Titik potongnya dulu 992px, jadi antara 768 dan 991 layar ini
              sudah berbentuk kartu sementara setiap daftar Orcha lain masih
              berbentuk tabel. Di tablet yang sama, dua daftar yang dibuka
              bergantian tergambar dua rupa.

           2. Bentuk kartunya dulu petak dua kolom `1fr auto`, dan kolom
              `auto` itu yang merusaknya: lebarnya ditentukan isi TERLEBAR —
              deret chip minat yang boleh melipat punya lebar maksimum
              sebesar JUMLAH seluruh chip-nya. Terukur pada tangkapan `fyj`
              di 390px: kolom kanan mengambil ±250px, kolom kiri tinggal
              ±20px, dan "Sekolah Tinggi Ilmu Pariwisata Nusantara
              Yogyakarta" tergambar SATU HURUF PER BARIS setinggi ±900px,
              dengan judul kolom saling menimpa jadi "INSTANSITIPE & MINAT".
              Ketujuh angka melaporkan BERSIH: tidak ada gulir mendatar
              (petaknya memang muat), dan kotak judul yang bertindihan itu
              anak dari sel yang berbeda, bukan saudara sebaris.

           Bentuk penggantinya flex yang membungkus, sama seperti Pendaftaran
           Trip: tiap sel `flex: 0 1 auto` dengan `min-width: 0`, jadi tidak
           ada satu pun sel yang bisa memeras tetangganya. */
        @media (max-width: 767.98px) {
            /* Tabelnya DIPAKU ke lebar wadahnya.

               Begitu tr jadi flex dan td jadi block, lebar tabelnya tidak
               lagi ditentukan kolom melainkan oleh kotak anonim di dalamnya —
               dan ia tumbuh melewati kartunya. Terukur di 390: tabel 331px di
               dalam pembungkus 313px, jadi 18px kanan tiap kartu hanya bisa
               dicapai dengan menggulir ke samping. Ketujuh angka melaporkan
               BERSIH: gulirnya terjadi DI DALAM .dsb-tabel-bungkus, tempat
               satu-satunya yang memang dibolehkan menggulir mendatar. */
            .fyj-daftar .fyj-tabel { min-width: 0; width: 100%; table-layout: fixed; }

            /* flex-basis 100% DIGANTI width 100%.

               Keduanya terbaca sama, dan tidak sama. `flex: 1 1 100%` membuat
               sumbangan lebar-maksimum sel menjadi 100% dari wadahnya — yang
               saat lebar wadahnya sedang dihitung belum punya nilai, jadi
               peramban memakai isi selnya dan tabelnya tumbuh. Itulah 18px
               yang tersisa: `width: 100%` dipasang pada sel yang sudah
               `flex: 1 1 auto` memberi hasil tampilan yang sama tanpa ikut
               menentukan lebar tabelnya. */
            .fyj-daftar .fyj-tabel tbody tr {
                display: flex; flex-wrap: wrap; align-items: center; gap: 7px 10px;
            }
            .fyj-daftar .fyj-tabel tbody td {
                display: block; padding: 0; flex: 0 1 auto; min-width: 0;
            }
            /* Judul kolom dilepas, seperti di Pendaftaran Trip: isinya sudah
               menyebut dirinya sendiri, dan tujuh label huruf besar memakan
               tujuh baris penuh untuk mengulang yang sudah jelas. Kalimat
               pengganti sel kosong pun ditulis supaya berdiri sendiri —
               "rencananya belum diisi", bukan "belum diisi". */
            .fyj-daftar .fyj-tabel tbody td[data-judul]::before { content: none; }

            /* Tiga sel bertulisan panjang selebar kartu; sisanya berderet di
               baris terakhir bersama tombolnya. */
            .fyj-daftar .fyj-tabel tbody td[data-judul="Peserta"],
            /* "&" APA ADANYA di dalam <style>, bukan &amp;.

               Isi <style> adalah teks mentah: peramban tidak mengurai entitas
               HTML di dalamnya, jadi `[data-judul="Tipe &amp; minat"]`
               mencari atribut yang isinya benar-benar lima huruf "&amp;" —
               dan tidak pernah cocok dengan apa pun. Aturannya diam saja,
               tanpa galat, dan selnya kembali ke `flex: 0 1 auto`. */
            .fyj-daftar .fyj-tabel tbody td[data-judul="Tipe & minat"],
            .fyj-daftar .fyj-tabel tbody td[data-judul="Tindak lanjut"] { flex: 1 1 auto; width: 100%; }
            .fyj-daftar .fyj-tabel tbody td[data-judul="Destinasi"] { flex: 1 1 auto; min-width: 11rem; }
            .fyj-daftar .fyj-tabel tbody td[data-judul="Aksi"] { flex: 0 0 auto; margin-left: auto; }
        }


        /* ===== Pita keadaan voucher =====
           Bentuk PERINGATAN, bukan keterangan: isinya hal yang harus dibaca
           sebelum seseorang menjanjikan potongan lewat telepon. Kuning, bukan
           merah — tidak ada yang rusak; yang ada cuma angka yang belum diisi. */
        .fyj-daftar .fyj-pita-voucher {
            display: flex; align-items: flex-start; gap: 10px; margin: 0;
            padding: 11px 14px; border-radius: 12px;
            background: #fffbeb; color: #92400e;
            box-shadow: inset 0 0 0 1px rgba(217, 119, 6, .22);
            font-size: .85rem; line-height: 1.55; font-weight: 600;
        }
        .fyj-daftar .fyj-pita-voucher > i.bi { flex: 0 0 auto; margin-top: .16em; color: #d97706; font-size: 1rem; }
        .fyj-daftar .fyj-pita-voucher > span { min-width: 0; }
        .fyj-daftar .fyj-pita-voucher b { font-weight: 800; }
        /* Yang sudah berjalan BUKAN peringatan: ia kabar baik, dan kuning di
           sini akan mengajari orang mengabaikan kuning di atasnya. */
        .fyj-daftar .fyj-pita-voucher.is-jalan {
            margin-bottom: 18px;
            background: rgba(15, 118, 110, .08); color: #115e59;
            box-shadow: inset 0 0 0 1px rgba(15, 118, 110, .18);
        }
        .fyj-daftar .fyj-pita-voucher.is-jalan > i.bi { color: #0f766e; }
    </style>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
