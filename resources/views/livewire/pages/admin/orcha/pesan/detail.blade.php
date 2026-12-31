@section('title')
Detail Pesan Kontak || lemon
@stop

<div>
    {{-- Kerangka mengikuti kotak masuknya sendiri dan Detail Pendaftaran
         (bahasa rupa dsb-*) — permintaan pemilik proyek 30 Des 2026, lanjutan
         dari "perbaiki tampilan ini supaya seragam dengan pendaftaran trip".

         Sampai hari ini daftarnya sudah memakai bahasa rupa baru sedangkan
         halaman INI masih kartu Bootstrap: menekan tombol mata memindahkan
         admin ke rupa yang lama, dan sambungan dua bahasa itu terlihat tepat
         pada perpindahan halamannya. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')
    {{-- Pil keterangan .ob-ket. Keterangan di bawah isian dan pita teks
         memakai SATU bentuk di seluruh Orcha — permintaan pemilik proyek,
         dan yang dimintanya bukan elemen pembungkus melainkan bentuk
         berwarna seperti lencana. Rupanya yang sudah disetujui di borang
         "Catat pembayaran"; @include-nya WAJIB, tanpa berkas ini kelasnya
         tertulis tanpa satu pun aturan yang menggayainya. --}}
    @include('livewire.pages.admin.orcha.partials.borang-gaya')

    @php
        $terkait = $pesan['pesanan_terkait'] ?? [];
        $lain = $pesan['pesan_lain'] ?? [];
        $sudahDibaca = $pesan['sudah_dibaca'] ?? false;

        /* Keadaan tindak lanjut — empat hal yang sampai hari ini tidak punya
           tempat di mana pun, dan karena itu hidup di kepala satu orang:
           sudah dijawab atau belum, siapa yang memegangnya, apa yang sudah
           dikerjakan, dan apakah pesannya masih perlu muncul di kotak masuk. */
        $sudahDibalas = $pesan['sudah_dibalas'] ?? false;
        $ditangani = trim((string) ($pesan['ditangani_oleh'] ?? ''));
        $diarsip = $pesan['diarsip'] ?? false;

        /* Umurnya dihitung dari BELUM DIBALAS, bukan dari 'menganggur'.

           Orcha menghitung menganggur = belum dibaca DAN sudah lewat sehari.
           Di DAFTAR itu tepat; di sini tidak pernah menyala: membuka halaman
           ini menandai pesannya dibaca sendiri, jadi pada render pertama
           menganggur sudah false dan lencananya tidak akan pernah terlihat
           siapa pun. Terbukti di putaran ini — lencananya dipasang, lalu tidak
           muncul di uji maupun di potret.

           Yang benar-benar tersisa sesudah pesan dibuka adalah BALASANNYA,
           jadi itulah yang dihitung umurnya di layar ini.

           startOfDay di kedua sisi supaya angkanya bilangan bulat hari
           kalender — "terlantar 0 hari" pada pesan yang masuk tadi pagi adalah
           kalimat yang tidak berarti apa-apa, dan pecahan hari di belakang
           koma lebih buruk lagi. */
        $umurHari = (int) \Carbon\Carbon::parse($pesan['dibuat_pada'] ?? now())
            ->startOfDay()->diffInDays(now()->startOfDay());
        $terlantar = ! $sudahDibalas && $umurHari >= 1;

        /* Ikon per keperluan datang dari App\Support\KeperluanKontak —
           SATU daftar untuk kotak masuk dan halaman detailnya.

           Dulu diketik dua kali. Saat Orcha menambah keperluan ketujuh
           ("Tanya Event Kantor") pada Des 2026, kedua salinan ketinggalan
           tanpa satu pun galat: saringannya tetap punya tujuh pilihan karena
           diambil dari API, tetapi lencananya jatuh ke ikon cadangan dan
           warna abu dasar — "Event Kantor" tampak persis seperti "Lainnya".
           WARNANYA tetap di partials/gaya lewat data-keperluan. */
        $keperluan = $pesan['keperluan'] ?? 'lainnya';

        /* Ikon, nada, dan RUTE per jenis pesanan.
           Dua jenis saja karena PesanResource memang hanya mencocokkan dua:
           pendaftaran open trip dan penyewaan kendaraan. */
        $rupaJenis = [
            'open_trip' => ['bi-signpost-split', '#0f766e', 'admin.orcha.pendaftaran'],
            'sewa_kendaraan' => ['bi-truck', '#2a3f8f', 'admin.orcha.penyewaan'],
        ];
    @endphp

    <div class="dsb ps-rinci">

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        @if (empty($pesan))
            <div class="dsb-kartu">
                <div class="dsb-kartu-isi dsb-kosong">
                    <span class="dsb-kosong-ikon"><i class="bi bi-inbox"></i></span>
                    <p class="dsb-kosong-judul">Pesan ini belum bisa ditampilkan</p>
                    <p class="dsb-kosong-ket">
                        Sambungan ke Orcha sedang tidak bisa dipakai, atau pesannya sudah dihapus.
                    </p>
                    <a href="{{ route('admin.orcha.pesan') }}" class="dsb-tombol is-lembut mt-3"
                        style="--ikon: #64748b">
                        <i class="bi bi-arrow-left"></i><span>Kembali ke kotak masuk</span>
                    </a>
                </div>
            </div>
        @else

            {{-- ================== KEPALA ==================
                 Nama besar, satu baris waktu, lalu deret lencana keadaan —
                 bentuk yang sama dengan Detail Pendaftaran. Yang berupa
                 PERBUATAN turun ke bilah di bawahnya: berdesakan di pojok
                 kanan nama pengirim, ketiganya terbaca sebagai hiasan judul.
                 (Keberatan itu sudah pernah dicatat pada bentuk Bootstrap-nya
                 dan tetap berlaku di bentuk ini.) --}}
            <header class="dsb-hero">
                <div class="dsb-hero-teks">
                    <h1 class="dsb-salam">{{ $pesan['nama'] ?? '—' }}</h1>
                    <p class="dsb-hero-ket">
                        <span class="d-block">
                            <i class="bi bi-calendar3 me-1"></i>Masuk
                            {{ \Carbon\Carbon::parse($pesan['dibuat_pada'])->locale('id')->translatedFormat('l, j F Y · H:i') }}
                        </span>
                        <span class="d-block ps-lencana-kepala">
                            <span class="dsb-lencana ps-keperluan" data-keperluan="{{ $keperluan }}">
                                <i class="bi {{ \App\Support\KeperluanKontak::ikon($keperluan) }}"></i>
                                {{ $pesan['keperluan_label'] ?? 'Lainnya' }}
                            </span>

                            @if ($sudahDibaca)
                                <span class="dsb-lencana is-hijau">
                                    <i class="bi bi-check2-all"></i>
                                    @if ($pesan['dibaca_pada'] ?? null)
                                        Dibaca
                                        {{ \Carbon\Carbon::parse($pesan['dibaca_pada'])->locale('id')->translatedFormat('j M, H:i') }}
                                    @else
                                        Sudah dibaca
                                    @endif
                                </span>
                            @else
                                <span class="dsb-lencana is-biru">
                                    <i class="bi bi-envelope-fill"></i>Belum dibaca
                                </span>
                            @endif

                            {{-- "Sudah dibalas" berdiri sendiri di sebelah
                                 "Dibaca", bukan menggantikannya.

                                 Keduanya memang dua hal: pesan yang dibuka
                                 pagi-pagi untuk dilihat isinya sudah DIBACA
                                 tetapi belum DIJAWAB, dan selama hanya ada
                                 satu lencana, pesan seperti itu hilang dari
                                 kotak masuk tanpa pernah dibalas siapa pun. --}}
                            {{-- WAKTUNYA, bukan namanya.

                                 Namanya sempat ikut di sini dan hasilnya
                                 terpotret: "Dibalas oleh Rina Puspitasari"
                                 berdampingan dengan lencana penanggung jawab
                                 "Rina Puspitasari" — nama yang sama dua kali
                                 dalam satu baris, dan yang membacanya mencari
                                 beda di antara keduanya padahal tidak ada.

                                 Deret lencana ini menjawab "sudah sampai
                                 mana", dan untuk itu jamnya yang menentukan:
                                 dibaca 07:15, dibalas 08:05. Siapa yang
                                 membalas tetap tertulis lengkap di kartu
                                 Tindak Lanjut. --}}
                            @if ($sudahDibalas)
                                <span class="dsb-lencana is-ungu">
                                    <i class="bi bi-reply-fill"></i>
                                    @if ($pesan['dibalas_pada'] ?? null)
                                        Dibalas
                                        {{ \Carbon\Carbon::parse($pesan['dibalas_pada'])->locale('id')->translatedFormat('j M, H:i') }}
                                    @else
                                        Sudah dibalas
                                    @endif
                                </span>
                            @endif

                            @if ($ditangani !== '')
                                <span class="dsb-lencana is-biru">
                                    <i class="bi bi-person-check"></i>{{ $ditangani }}
                                </span>
                            @endif

                            @if ($diarsip)
                                <span class="dsb-lencana is-abu">
                                    <i class="bi bi-archive"></i>Diarsipkan
                                </span>
                            @endif

                            {{-- Umurnya disebut dengan ANGKA HARI, bukan cuma
                                 kata "terlantar": "sudah 1 hari" dan "sudah 9
                                 hari" menuntut dua nada balasan yang sama
                                 sekali berbeda, dan yang sembilan hari
                                 sebaiknya dibuka dengan permintaan maaf. --}}
                            @if ($terlantar)
                                <span class="dsb-lencana is-merah">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    Terlantar {{ $umurHari }} hari
                                </span>
                            @endif
                        </span>
                    </p>
                </div>
            </header>

            {{-- ================== BILAH PERBUATAN ==================
                 .orcha-bilah — bilah bersama yang sudah dipakai Detail
                 Pendaftaran dan Detail Sewa, lengkap dengan aturan "empat
                 sebaris / dua-dua" yang tinggal di partials/gaya.

                 Pita emas di tepi kiri muncul selama pesannya belum DIBALAS:
                 penanda bahwa masih ada yang harus dikerjakan, bukan bahwa ada
                 yang salah. Dipasang lewat box-shadow inset, idiom yang sama
                 dengan penanda baris di kotak masuk — border kiri akan
                 menggeser isi bilahnya 3px dan membuat tombol Kembali tidak
                 lagi segaris dengan kartu di bawahnya.

                 Dulu yang diikutinya "belum dibaca", dan sejak membuka pesan
                 berarti membacanya, pita itu TIDAK AKAN PERNAH terlihat lagi:
                 pada render pertama pesannya sudah tertandai dibaca. Penanda
                 yang tidak pernah muncul sama saja tidak ada — sementara
                 pekerjaan yang sebenarnya tersisa justru balasannya. --}}
            <div class="dsb-kartu orcha-bilah ps-bilah {{ $sudahDibalas ? '' : 'ada' }}">
                <div class="orcha-bilah-isi">
                    <a href="{{ route('admin.orcha.pesan') }}" wire:navigate
                        class="dsb-tombol is-lembut" style="--ikon: #64748b">
                        <i class="bi bi-arrow-left"></i>
                        <span class="ps-teks-panjang">Kotak masuk</span>
                        <span class="ps-teks-pendek">Kembali</span>
                    </a>

                    {{-- Dua arah dari satu tempat, dan tombolnya SELALU ada.

                         Sejak putaran ini membuka pesan sudah berarti
                         membacanya (OrchaPesanDetail::bacaOtomatis), jadi yang
                         dibutuhkan admin di bilah ini bukan lagi "tandai
                         dibaca" melainkan jalan pulangnya: pesan yang terbuka
                         tak sengaja — dari tautan lonceng, atau tombol kembali
                         peramban — harus bisa dikembalikan ke kotak masuk,
                         kalau tidak penandaan otomatis itu justru
                         MENGHILANGKAN pekerjaan.

                         Bentuk "Tandai Dibaca" tetap disediakan untuk satu
                         keadaan yang nyata: penandaan otomatisnya gagal karena
                         Orcha sedang tidak terjangkau. Halamannya tetap
                         terbaca (datanya sudah di tangan), dan tombol ini yang
                         menyelesaikannya begitu sambungannya pulih. --}}
                    @if ($sudahDibaca)
                        <button type="button" class="dsb-tombol is-lembut"
                            style="--ikon: #2563eb"
                            wire:click="tandaiBelumDibaca" wire:target="tandaiBelumDibaca"
                            wire:loading.attr="disabled"
                            title="Kembalikan pesan ini ke kotak masuk sebagai belum dibaca">
                            <span wire:loading.remove wire:target="tandaiBelumDibaca" class="ps-tombol-isi">
                                <i class="bi bi-envelope"></i>
                                <span class="ps-teks-panjang">Tandai Belum Dibaca</span>
                                <span class="ps-teks-pendek">Belum dibaca</span>
                            </span>

                            <span wire:loading wire:target="tandaiBelumDibaca">
                                <span class="ps-tombol-isi">
                                    <span class="spinner-border spinner-border-sm" role="status"
                                        aria-hidden="true"></span><span>Menyimpan…</span>
                                </span>
                            </span>
                        </button>
                    @else
                        <button type="button" class="dsb-tombol is-telaah"
                            wire:click="tandaiDibaca" wire:target="tandaiDibaca"
                            wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="tandaiDibaca" class="ps-tombol-isi">
                                <i class="bi bi-check2"></i><span>Tandai Dibaca</span>
                            </span>

                            {{-- Kelas tata letaknya di anak, BUKAN di simpul
                                 wire:loading — dan itu bukan selera.

                                 Livewire menyembunyikan keadaan "sedang
                                 memuat" lewat satu aturan CSS yang disuntik
                                 di kepala halaman:
                                 [wire\:loading][wire\:loading] { display: none }.
                                 Pemilihnya dua atribut, jadi kekhususannya
                                 0,2,0 — persis sama dengan ".ps-rinci
                                 .ps-tombol-isi", yang ditulis BELAKANGAN dan
                                 karena itu MENANG. Akibatnya tombolnya
                                 berbunyi "Tandai Dibaca ⟳ Menyimpan…"
                                 sekaligus, selamanya, tanpa satu pun galat.
                                 Terpotret dalam putaran ini. --}}
                            <span wire:loading wire:target="tandaiDibaca">
                                <span class="ps-tombol-isi">
                                    <span class="spinner-border spinner-border-sm" role="status"
                                        aria-hidden="true"></span><span>Menyimpan…</span>
                                </span>
                            </span>
                        </button>
                    @endif

                    @if ($this->tautanWa())
                        <button type="button" class="dsb-tombol is-lembut"
                            style="--ikon: #475569"
                            data-wa-pesan="{{ $this->pesanWa() }}"
                            title="Salin teks balasannya untuk ditempel di WhatsApp">
                            <i class="bi bi-clipboard"></i><span>Salin Balasan</span>
                        </button>

                        <a href="{{ $this->tautanWa() }}" target="_blank" rel="noopener"
                            class="dsb-tombol is-aman" data-wa-pesan="{{ $this->pesanWa() }}">
                            <i class="bi bi-whatsapp"></i><span>Balas via WA</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- ================== ISI PESAN & PENGIRIM ================== --}}
            <section class="dsb-bagian">
                <div class="dsb-rak">

                    <div class="dsb-kartu k-8">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #0f766e">
                                    <i class="bi bi-chat-left-quote"></i>
                                </span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Isi Pesan</h2>
                                    <span class="dsb-kartu-sub">
                                        Ditulis sendiri oleh pengirim lewat formulir kontak, apa adanya
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- is-tegak + .ps-isi yang melar: kartu ini berdampingan
                             dengan kartu Pengirim dan direntangkan setinggi
                             tetangganya. Pesan kontak kebanyakan satu-dua
                             kalimat, jadi tanpa ini petak putih setinggi
                             separuh kartu menganga di bawah kutipannya. --}}
                        <div class="dsb-kartu-isi is-tegak">
                            <div class="ps-isi">{{ $pesan['pesan'] ?? '—' }}</div>
                        </div>
                    </div>

                    <div class="dsb-kartu k-4">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #2563eb">
                                    <i class="bi bi-person-lines-fill"></i>
                                </span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Pengirim</h2>
                                    <span class="dsb-kartu-sub">Ke mana balasannya dikirim</span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi ps-kirim-isi">
                            <div class="dsb-data">
                                <div class="dsb-data-baris">
                                    <span class="dsb-data-label">
                                        <i class="bi bi-person"></i>Nama
                                    </span>
                                    <span class="dsb-data-nilai">{{ $pesan['nama'] ?: '—' }}</span>
                                </div>
                                <div class="dsb-data-baris">
                                    <span class="dsb-data-label">
                                        <i class="bi bi-whatsapp"></i>WhatsApp
                                    </span>
                                    <span class="dsb-data-nilai">
                                        @php($waNomor = $pesan['whatsapp'] ?? null)
                                        @php($waTautan = \App\Support\TautanWa::kirim($waNomor, '') ?: null)
                                        @php($waAngka = \App\Support\NomorWa::angka($waNomor))
                                        @if ($waTautan)
                                            <a href="{{ $waTautan }}" target="_blank" rel="noopener">{{ $waNomor }}</a>
                                        @else
                                            {{ $waNomor ?: '—' }}
                                        @endif

                                        {{-- Ditelepon, bukan cuma di-WhatsApp.

                                             Sebagian pengirim tidak membalas
                                             pesan berhari-hari lalu mengangkat
                                             telepon pada dering kedua —
                                             terutama rombongan kantor dan
                                             sekolah, yang justru pesanan
                                             terbesarnya. Selama hanya ada
                                             tautan WA, nomornya disalin tangan
                                             ke aplikasi telepon, dan nomor
                                             yang disalin tangan adalah nomor
                                             yang bisa salah satu digit. --}}
                                        @if ($waAngka !== '')
                                            <a href="tel:{{ $waAngka }}" class="ps-telepon"
                                                title="Telepon {{ $pesan['nama'] ?? 'pengirim' }} di {{ $waNomor }}">
                                                <i class="bi bi-telephone"></i><span>Telepon</span>
                                            </a>
                                        @endif
                                    </span>
                                </div>
                                <div class="dsb-data-baris">
                                    <span class="dsb-data-label">
                                        <i class="bi bi-envelope"></i>Email
                                    </span>
                                    <span class="dsb-data-nilai">
                                        @if ($pesan['email'] ?? null)
                                            <a href="mailto:{{ $pesan['email'] }}">{{ $pesan['email'] }}</a>
                                        @else
                                            —
                                        @endif
                                    </span>
                                </div>

                                {{-- Alamat IP-nya, untuk satu pertanyaan yang
                                     memang muncul: "ini orang atau robot".

                                     Kiriman sampah datang berkelompok dari IP
                                     yang sama dalam hitungan menit, dan tanpa
                                     angka ini admin hanya bisa menebaknya dari
                                     gaya tulisan — lalu mengarsipkan pesan
                                     sungguhan yang kebetulan pendek. Formulir
                                     kontaknya sudah menyimpan IP sejak awal;
                                     yang belum ada cuma tempat melihatnya. --}}
                                <div class="dsb-data-baris">
                                    <span class="dsb-data-label">
                                        <i class="bi bi-hdd-network"></i>Dikirim dari
                                    </span>
                                    <span class="dsb-data-nilai">
                                        {{-- ?? null, bukan akses langsung: lemon dan Orcha terbit
                                             terpisah, jadi layar ini harus tetap tergambar
                                             pada versi Orcha yang belum memulangkan kuncinya.
                                             Terbukti di putaran ini — dua belas uji merah
                                             dengan "Undefined array key" begitu kuncinya
                                             diakses apa adanya. --}}
                                        <span class="ps-ip">{{ ($pesan['ip'] ?? null) ?: '—' }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ================== TINDAK LANJUT ==================
                 Empat keterangan yang sampai 31 Des 2026 tidak punya tempat di
                 mana pun — sudah dijawab atau belum, siapa yang memegangnya,
                 apa yang sudah dikerjakan, dan apakah pesannya masih perlu
                 muncul di kotak masuk — jadi keempatnya hidup di kepala satu
                 orang dan ikut hilang saat orang itu libur.

                 SATU kartu, bukan empat kartu k-3 berderet. Keempatnya memang
                 satu pekerjaan yang sama, dan empat kartu terpisah berarti
                 empat kepala kartu yang mengambil tinggi dua kali isinya.

                 Dan BUKAN di bilah perbuatan: bilah itu sudah memegang empat
                 tombol, dan yang di sini sebagian butuh diketik (catatan,
                 alasan arsip) — bilah bukan tempat mengetik. --}}
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #d97706">
                                    <i class="bi bi-list-check"></i>
                                </span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Tindak Lanjut</h2>
                                    <span class="dsb-kartu-sub">
                                        Sudah dijawab atau belum, siapa yang memegang, dan apa yang sudah dikerjakan
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi ps-lanjut-bungkus">
                            <div class="ps-lanjut">

                                {{-- ---------- Keadaan balasan ---------- --}}
                                <div class="ps-lanjut-kotak">
                                    <span class="ps-lanjut-judul">
                                        <i class="bi bi-reply-fill"></i>Balasan
                                    </span>

                                    @if ($sudahDibalas)
                                        <span class="dsb-lencana is-hijau">
                                            <i class="bi bi-check2-circle"></i>Sudah dibalas
                                        </span>
                                        <div class="ob-ket">
                                            <i class="bi bi-clock-history"></i>
                                            <span>
                                                {{ ($pesan['dibalas_oleh'] ?? '') !== '' ? $pesan['dibalas_oleh'] : 'Tidak tercatat siapa' }}@if ($pesan['dibalas_pada'] ?? null),
                                                    {{ \Carbon\Carbon::parse($pesan['dibalas_pada'])->locale('id')->translatedFormat('j M Y, H:i') }}
                                                @endif
                                            </span>
                                        </div>
                                        <button type="button" class="dsb-tombol is-lembut"
                                            style="--ikon: #64748b"
                                            wire:click="tandaiBelumDibalas" wire:target="tandaiBelumDibalas"
                                            wire:loading.attr="disabled">
                                            <i class="bi bi-arrow-counterclockwise"></i><span>Ternyata belum</span>
                                        </button>
                                    @else
                                        <span class="dsb-lencana is-kuning">
                                            <i class="bi bi-hourglass-split"></i>Belum dibalas
                                        </span>
                                        {{-- Disebut "sesudah terkirim", bukan "sesudah
                                             dibuka": penanda yang dipasang saat balasan
                                             baru diketik akan menandai pesan yang WhatsApp-nya
                                             gagal terkirim sebagai selesai. --}}
                                        <div class="ob-ket">
                                            <i class="bi bi-info-circle"></i>
                                            <span>Tekan sesudah balasannya benar-benar terkirim. Nama Anda ikut tercatat.</span>
                                        </div>
                                        <button type="button" class="dsb-tombol is-aman"
                                            wire:click="tandaiDibalas" wire:target="tandaiDibalas"
                                            wire:loading.attr="disabled">
                                            <i class="bi bi-check2-circle"></i><span>Tandai sudah dibalas</span>
                                        </button>
                                    @endif
                                </div>

                                {{-- ---------- Penanggung jawab ---------- --}}
                                <div class="ps-lanjut-kotak">
                                    <span class="ps-lanjut-judul">
                                        <i class="bi bi-person-check"></i>Penanggung jawab
                                    </span>

                                    @if ($ditangani !== '')
                                        <span class="dsb-lencana is-biru">
                                            <i class="bi bi-person-fill"></i>{{ $ditangani }}
                                        </span>
                                        <div class="ob-ket">
                                            <i class="bi bi-eye"></i>
                                            <span>Admin lain melihat nama ini juga, jadi pesan ini tidak dibalas dua kali.</span>
                                        </div>
                                        <button type="button" class="dsb-tombol is-lembut"
                                            style="--ikon: #64748b"
                                            wire:click="lepasTangani" wire:target="lepasTangani"
                                            wire:loading.attr="disabled">
                                            <i class="bi bi-person-dash"></i><span>Lepas</span>
                                        </button>
                                    @else
                                        <span class="dsb-lencana is-abu">
                                            <i class="bi bi-person"></i>Belum ada yang memegang
                                        </span>
                                        <div class="ob-ket">
                                            <i class="bi bi-exclamation-triangle"></i>
                                            <span>Dua orang membalas pesan yang sama adalah dua jawaban berbeda
                                                ke satu pelanggan.</span>
                                        </div>
                                        <button type="button" class="dsb-tombol is-telaah"
                                            wire:click="tanganiSaya" wire:target="tanganiSaya"
                                            wire:loading.attr="disabled">
                                            <i class="bi bi-hand-index-thumb"></i><span>Saya yang tangani</span>
                                        </button>
                                    @endif
                                </div>

                                {{-- ---------- Arsip ----------
                                     Arsip, BUKAN hapus — dan dialognya menyebut itu.
                                     Peringatan yang lebih menakutkan daripada
                                     kenyataannya membuat orang berhenti memercayai
                                     peringatan berikutnya. Warnanya pun bukan merah:
                                     merah di aplikasi ini berarti merusak, dan yang
                                     ini bisa dipulihkan kapan saja. --}}
                                <div class="ps-lanjut-kotak">
                                    <span class="ps-lanjut-judul">
                                        <i class="bi bi-archive"></i>Arsip
                                    </span>

                                    @if ($diarsip)
                                        <span class="dsb-lencana is-abu">
                                            <i class="bi bi-archive-fill"></i>
                                            Diarsipkan{{ ($pesan['diarsip_pada'] ?? null) ? ' '.\Carbon\Carbon::parse($pesan['diarsip_pada'])->locale('id')->translatedFormat('j M Y') : '' }}
                                        </span>
                                        <div class="ob-ket">
                                            <i class="bi bi-card-text"></i>
                                            <span>{{ ($pesan['arsip_alasan'] ?? '') !== '' ? 'Alasannya: '.$pesan['arsip_alasan'] : 'Tanpa alasan tertulis.' }}</span>
                                        </div>
                                        <button type="button" class="dsb-tombol is-telaah"
                                            wire:click="pulihkan" wire:target="pulihkan"
                                            wire:loading.attr="disabled">
                                            <i class="bi bi-arrow-counterclockwise"></i><span>Pulihkan</span>
                                        </button>
                                    @else
                                        <label class="dsb-label" for="ps-alasan-arsip">
                                            Kenapa diarsip
                                        </label>
                                        <input type="text" id="ps-alasan-arsip" class="dsb-isian"
                                            maxlength="160" wire:model="alasanArsip"
                                            placeholder="Mis. kiriman sampah">
                                        <div class="ob-ket">
                                            <i class="bi bi-info-circle"></i>
                                            <span>Boleh dikosongkan. Pesannya tetap tersimpan dan bisa dipulihkan kapan saja.</span>
                                        </div>
                                        <button type="button" class="dsb-tombol is-awas pcek-konfirmasi"
                                            data-action="arsipkan"
                                            data-title="Arsipkan pesan dari {{ addslashes($pesan['nama'] ?? 'pengirim ini') }}?"
                                            data-text="Pesannya keluar dari kotak masuk tetapi TIDAK dihapus — isinya, riwayatnya, dan catatannya tetap tersimpan, dan tombol Pulihkan mengembalikannya kapan saja."
                                            data-confirm="Ya, arsipkan" data-icon="question">
                                            <i class="bi bi-archive"></i><span>Arsipkan</span>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            {{-- ---------- Catatan ----------
                                 Selebar kartu, di bawah ketiga kotak: yang ditulis di
                                 sini kalimat, bukan satu nilai, dan kolom selebar
                                 sepertiga memaksa kalimatnya dipenggal tiap empat kata. --}}
                            <div class="ps-catat">
                                <label class="dsb-label" for="ps-catatan">
                                    Catatan untuk tim
                                </label>
                                <textarea id="ps-catatan" class="dsb-isian ps-catatan-isian" rows="3"
                                    maxlength="2000" wire:model="catatan"
                                    placeholder="Mis. sudah ditelepon dua kali tidak diangkat, penawaran dikirim lewat WA 2 Jan."></textarea>
                                <div class="ob-ket">
                                    <i class="bi bi-search"></i>
                                    <span>Ikut tercari dari kotak pencarian kotak masuk, jadi tulis kata yang
                                        akan Anda cari nanti — nama paket, tanggal, atau "menunggu balasan".</span>
                                </div>

                                <div class="ps-catat-aksi">
                                    <button type="button" class="dsb-tombol is-utama"
                                        wire:click="simpanCatatan" wire:target="simpanCatatan"
                                        wire:loading.attr="disabled">
                                        <i class="bi bi-save"></i><span>Simpan catatan</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ================== RIWAYAT PENGIRIM ==================
                 Inilah yang menentukan nada balasan: calon pelanggan ditawari,
                 pemesan ditenangkan.

                 Keduanya berupa DAFTAR BARIS (.dsb-daftar), bukan kisi kartu.
                 Kisi kartu meninggalkan petak kosong begitu isinya tidak habis
                 dibagi jumlah kolomnya — satu pesanan di kisi bertiga berarti
                 dua pertiga lebar menganga — dan baris daftar menampung isi
                 yang sama tanpa pernah menyisakan lubang.

                 Kartu "Pesan Lain" SELALU tergambar, juga saat kosong. Dulu ia
                 di balik @if dan hilang sama sekali; hilangnya meninggalkan
                 kartu Pesanan sendirian selebar setengah rak dengan petak
                 kosong di sebelahnya. Dan "ini satu-satunya pesan dari orang
                 ini" adalah keterangan yang berguna, bukan ketiadaan data —
                 alasan yang sama dengan "Belum pernah memesan" di sebelahnya. --}}
            <section class="dsb-bagian">
                <div class="dsb-rak">

                    <div class="dsb-kartu k-6">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #7c3aed">
                                    <i class="bi bi-bag-check"></i>
                                </span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Pesanan Pengirim</h2>
                                    <span class="dsb-kartu-sub">Dicocokkan dari nomor WhatsApp dan emailnya</span>
                                </div>
                            </div>
                            @if ($terkait)
                                <span class="dsb-lencana is-ungu">{{ count($terkait) }} pesanan</span>
                            @endif
                        </div>

                        @if ($terkait)
                            <div class="dsb-daftar">
                                @foreach ($terkait as $satu)
                                    @php($rupa = $rupaJenis[$satu['jenis'] ?? ''] ?? ['bi-bag', '#64748b', null])
                                    <div class="dsb-baris">
                                        <span class="dsb-ikon is-kecil" style="--c: {{ $rupa[1] }}">
                                            <i class="bi {{ $rupa[0] }}"></i>
                                        </span>
                                        <span class="dsb-baris-isi">
                                            {{-- Kodenya TAUTAN, bukan tulisan.

                                                 Sebagai tulisan ia memaksa admin
                                                 pindah layar lalu mengetik ulang
                                                 kode yang baru saja dilihatnya —
                                                 dan kode pesanan panjang serta
                                                 mudah salah ketik. Daftar
                                                 Pendaftaran dan Sewa sudah
                                                 menerima ?cari=, jadi ini tidak
                                                 menuntut apa pun dari Orcha.

                                                 Jenis yang belum dikenal tetap
                                                 tampil sebagai tulisan: tautan
                                                 yang mendarat di tempat salah
                                                 lebih buruk daripada tidak ada
                                                 tautan. --}}
                                            @if ($rupa[2])
                                                <a class="dsb-baris-judul ps-kode"
                                                    href="{{ route($rupa[2], ['cari' => $satu['kode']]) }}"
                                                    wire:navigate
                                                    title="Buka {{ $satu['kode'] }} di daftar {{ $satu['jenis_label'] }}">
                                                    {{ $satu['kode'] }}<i class="bi bi-box-arrow-up-right"></i>
                                                </a>
                                            @else
                                                <span class="dsb-baris-judul">{{ $satu['kode'] }}</span>
                                            @endif
                                            <span class="dsb-baris-meta ps-meta-tumpuk">
                                                <span>{{ $satu['keterangan'] ?: $satu['jenis_label'] }}</span>
                                                @if ($satu['mulai'] ?? null)
                                                    <span>mulai
                                                        {{ \Carbon\Carbon::parse($satu['mulai'])->locale('id')->translatedFormat('j M Y') }}</span>
                                                @endif
                                            </span>
                                        </span>
                                        <span class="dsb-baris-kanan">
                                            <span class="dsb-lencana {{ ($satu['status'] ?? '') === 'batal' ? 'is-merah' : ((($satu['status'] ?? '') === 'selesai') ? 'is-hijau' : 'is-biru') }}">
                                                {{ $satu['status_label'] ?? '—' }}
                                            </span>
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="dsb-kartu-isi ps-kaki">
                                <span class="ps-catatan">
                                    Kode yang dipesan dengan nomor atau email berbeda tidak ikut muncul di sini.
                                    {{-- Orcha memulangkan paling banyak lima trip dan lima sewa.
                                         Tanpa kalimat ini, pemesan yang sudah dua belas kali
                                         memesan terlihat sepuluh kali — dan tidak ada apa pun di
                                         layar yang memberi tahu bahwa daftarnya dipotong. --}}
                                    @if (count($terkait) >= 5)
                                        Yang ditampilkan {{ count($terkait) }} pesanan terbaru saja.
                                    @endif
                                </span>
                            </div>
                        @else
                            {{-- Bukan kekurangan data, melainkan keterangan yang
                                 berguna: orang ini belum pernah memesan, jadi
                                 pesannya pertanyaan calon pelanggan. --}}
                            <div class="dsb-kartu-isi dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-person-plus"></i></span>
                                <p class="dsb-kosong-judul">Belum pernah memesan</p>
                                <p class="dsb-kosong-ket">
                                    Nomor dan email ini belum tercatat pada pesanan mana pun.
                                    Perlakukan sebagai pertanyaan calon pelanggan.
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="dsb-kartu k-6">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #b45309">
                                    <i class="bi bi-clock-history"></i>
                                </span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Pesan Lain</h2>
                                    <span class="dsb-kartu-sub">Dari pengirim yang sama, terbaru lebih dulu</span>
                                </div>
                            </div>
                            @if ($lain)
                                <span class="dsb-lencana is-kuning">{{ count($lain) }} pesan</span>
                            @endif
                        </div>

                        @if ($lain)
                            <div class="dsb-daftar">
                                @foreach ($lain as $satu)
                                    <a href="{{ route('admin.orcha.pesan.detail', $satu['id']) }}" wire:navigate
                                        class="dsb-baris ps-baris-lain">
                                        <span class="dsb-baris-isi">
                                            <span class="dsb-baris-judul">{{ $satu['keperluan_label'] }}</span>
                                            <span class="dsb-baris-meta">
                                                <span>{{ \Carbon\Carbon::parse($satu['dibuat_pada'])->locale('id')->translatedFormat('j M Y, H:i') }}</span>
                                                @unless ($satu['sudah_dibaca'])
                                                    <span class="dsb-lencana is-biru">
                                                        <i class="bi bi-envelope-fill"></i>Belum dibaca
                                                    </span>
                                                @endunless
                                            </span>
                                            <span class="ps-cuplikan">
                                                {{ \Illuminate\Support\Str::limit($satu['pesan'], 160) }}
                                            </span>
                                        </span>
                                        <span class="dsb-baris-kanan">
                                            <i class="bi bi-arrow-right ps-panah"></i>
                                        </span>
                                    </a>
                                @endforeach
                            </div>

                            @if (count($lain) >= 5)
                                <div class="dsb-kartu-isi ps-kaki">
                                    <span class="ps-catatan">
                                        Yang ditampilkan {{ count($lain) }} pesan terbaru saja.
                                    </span>
                                </div>
                            @endif
                        @else
                            <div class="dsb-kartu-isi dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-chat-square-text"></i></span>
                                <p class="dsb-kosong-judul">Baru pertama kali menulis</p>
                                <p class="dsb-kosong-ket">
                                    Belum ada pesan lain dari nomor atau email ini, jadi yang di layar
                                    ini satu-satunya yang perlu dibalas.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif
    </div>

    @include('livewire.pages.admin.orcha.partials.salin-wa')
    @include('livewire.pages.admin.orcha.partials.skrip')

    <style>
        /* Pita emas selama pesannya belum dibaca. Inset, bukan border:
           border kiri menggeser seluruh isi bilah 3px dan tombol Kembali
           berhenti segaris dengan kartu di bawahnya. */
        .ps-rinci .ps-bilah.ada { box-shadow: inset 3px 0 0 #d97706; }

        /* Deret lencana di kepala: jaraknya sendiri, karena .dsb-hero-ket
           mengatur baris teks dan bukan deret kotak. */
        .ps-rinci .ps-lencana-kepala {
            display: flex; flex-wrap: wrap; align-items: center; gap: 7px;
            margin-top: 8px;
        }

        /* Isi tombol: ikon & teks sebaris.
           Pembungkus wire:loading adalah SATU anak .dsb-tombol, jadi gap tombol
           tidak berlaku di dalamnya — tanpa ini ikonnya menempel ke hurufnya. */
        .ps-rinci .ps-tombol-isi { display: inline-flex; align-items: center; gap: 8px; }
        .ps-rinci .ps-teks-pendek { display: none; }

        /* Isi pesan dibaca utuh, jadi diberi ruang dan jarak baris yang lega —
           bukan diperlakukan seperti keterangan kecil di sekitarnya.

           Selebar kartunya. Sempat dibatasi 78ch demi kenyamanan membaca baris
           panjang, tetapi pesan kontak kebanyakan pendek — satu-dua kalimat —
           sehingga yang terlihat justru separuh kartu menganga kosong di
           sebelah kanannya. Yang panjang pun lebih baik muat utuh. */
        .ps-rinci .ps-isi {
            flex: 1 1 auto;
            white-space: pre-line;
            font-size: .95rem;
            line-height: 1.7;
            color: #24384a;
            background: #f7f9fb;
            border: 1px solid #e3ecf3;
            border-left: 4px solid var(--orc-primer);
            border-radius: .8rem;
            padding: 1rem 1.15rem;
        }

        /* Tautan di dalam nilai: biru, tanpa garis bawah — sebentuk dengan
           .dsb-tautan tanpa menjadi tombol. */
        .ps-rinci .dsb-data-nilai a { color: #1d4ed8; text-decoration: none; }
        @media (hover: hover) and (pointer: fine) {
            .ps-rinci .dsb-data-nilai a:hover { text-decoration: underline; }
        }

        /* Kode pesanan yang bisa dibuka: tetap sebesar judul baris, dengan
           panah kecil yang menyebut bahwa ia memindahkan halaman. Warnanya
           ikut tinta judul, bukan biru tautan — sederet biru di kolom judul
           membuat kodenya terbaca sebagai hiasan, bukan sebagai identitas. */
        .ps-rinci .ps-kode {
            display: inline-flex; align-items: center; gap: 6px;
            color: var(--dsb-tinta); text-decoration: none;
        }
        .ps-rinci .ps-kode i.bi { font-size: .72rem; color: #94a3b8; line-height: 1; }
        @media (hover: hover) and (pointer: fine) {
            .ps-rinci .ps-kode:hover { color: #1d4ed8; }
            .ps-rinci .ps-kode:hover i.bi { color: #1d4ed8; }
        }

        /* Kaki kartu: catatan kecil di bawah daftar, bukan baris daftar lagi. */
        .ps-rinci .ps-kaki { padding-top: 12px; }
        .ps-rinci .ps-catatan { display: block; color: var(--dsb-redup); font-size: .76rem; }

        /* Kartu yang berdampingan direntangkan sama tinggi, dan daftar yang
           barisnya lebih sedikit meninggalkan petak putih di bawah baris
           terakhirnya — terukur 120px pada kartu Pesan Lain di 1280.
           Barisnya ikut memanjang, jadi tinggi kartu habis terpakai dan
           garis pemisahnya berjarak rata. Isi tiap baris tetap di tengah
           (.dsb-baris sudah align-items: center), bukan menggantung di atas
           ruang kosongnya sendiri. */
        .ps-rinci .dsb-daftar { flex: 1 1 auto; }
        .ps-rinci .dsb-daftar > .dsb-baris { flex: 1 1 auto; }

        /* Alasan yang sama pada kartu Pengirim: tiga baris keterangan di
           kartu setinggi kartu Isi Pesan di sebelahnya menyisakan sepertiga
           kartu kosong di bawah Email. */
        .ps-rinci .ps-kirim-isi { display: flex; }
        .ps-rinci .ps-kirim-isi > .dsb-data { flex: 1 1 auto; }
        .ps-rinci .ps-kirim-isi .dsb-data-baris { flex: 1 1 auto; align-content: center; }

        /* Nama paket & tanggal mulai: DUA BARIS, tanpa pemisah "·".

           Sebaris dengan titik pemisah, keduanya ikut dibungkus flex-wrap
           milik .dsb-baris-meta — dan nama paket jarang pendek. Terpotret
           dalam putaran ini: di 390px titiknya mendarat SENDIRIAN di satu
           baris, dan sesudah titiknya dijadikan ::before milik butir
           berikutnya ia cuma berpindah jadi titik yang MENGAWALI baris.
           Keduanya salah dengan cara yang sama.

           Lebar mana yang membungkus tidak bisa ditebak — kartunya ±430px di
           1280 dan ±300px di 390 — jadi yang diperbaiki bukan ambangnya,
           melainkan bentuknya: dua keterangan, dua baris, di lebar berapa
           pun. Pemisah antarbaris tidak pernah dibutuhkan. */
        .ps-rinci .ps-meta-tumpuk { flex-direction: column; align-items: flex-start; gap: 2px; }

        /* Baris pesan lain: isinya tiga tingkat (judul, meta, cuplikan). */
        .ps-rinci .ps-baris-lain .dsb-baris-kanan { align-self: center; }
        .ps-rinci .ps-panah { color: #94a3b8; font-size: .9rem; line-height: 1; }
        .ps-rinci .ps-cuplikan {
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
            overflow: hidden;
            margin-top: 4px;
            font-size: .82rem; line-height: 1.45; color: #64748b;
        }

        /* Di bawah 576px tombol Kembali memakai nama pendeknya: separuh baris
           di 390px tinggal ±171px, dan "Kotak masuk" beserta panahnya meluber
           keluar tombolnya tanpa menambah tingginya (white-space: nowrap),
           jadi luberan itu tidak terlihat — hanya terukur. */
        /* ===== Tindak lanjut =====
           Tiga kotak sejajar, dan @container — BUKAN @media.

           Alasannya sama dengan .ps-saring di kotak masuk, dan sudah terukur
           di sana: yang menentukan di sini lebar KARTUNYA, dan kartu ini
           menyempit sampai 834px saat bilah samping terbuka walau layarnya
           tetap 1280. Dengan @media, ketiga kotak tetap dipaksa sebaris di
           lebar itu dan tombol "Saya yang tangani" tergambar dua baris. */
        .ps-rinci .ps-lanjut-bungkus {
            container-type: inline-size;
            container-name: lanjut-pesan;
        }

        .ps-rinci .ps-lanjut { display: grid; gap: 12px; grid-template-columns: 1fr; }

        @container lanjut-pesan (min-width: 42rem) {
            /* minmax(0, 1fr), bukan 1fr: anak grid berlebar auto tidak boleh
               menyusut di bawah isinya, jadi alamat IP atau nama panjang satu
               kotak akan MELEBARKAN seluruh halaman — gulir mendatar yang
               sumbernya tidak kelihatan dari tampilannya. */
            .ps-rinci .ps-lanjut { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        .ps-rinci .ps-lanjut-kotak {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
            min-width: 0;
            padding: 14px;
            border: 1px solid var(--dsb-tepi);
            border-radius: 14px;
            background: #fbfdfe;
        }

        /* Tombolnya didorong ke dasar kotak: ketiga keterangannya beda
           panjang, dan tanpa ini ketiga tombolnya berdiri di tiga ketinggian
           berbeda — tepat jenis ketidakrapian yang dihitung tombolTakSeragam. */
        .ps-rinci .ps-lanjut-kotak > .dsb-tombol { margin-top: auto; }

        .ps-rinci .ps-lanjut-judul {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: .74rem; font-weight: 700; letter-spacing: .04em;
            text-transform: uppercase; color: var(--dsb-redup);
        }

        .ps-rinci .ps-lanjut-kotak .dsb-label,
        .ps-rinci .ps-lanjut-kotak .dsb-isian { width: 100%; }

        /* ===== Catatan ===== */
        .ps-rinci .ps-catat { display: flex; flex-direction: column; gap: 6px; margin-top: 14px; }
        .ps-rinci .ps-catatan-isian { width: 100%; min-height: 92px; resize: vertical; }
        .ps-rinci .ps-catat-aksi { display: flex; justify-content: flex-end; margin-top: 4px; }

        /* Keterangan di kartu ini memakai pil bersama .ob-ket, bukan gaya
           sendiri.

           Dua putaran sebelumnya ia cuma span abu yang menggantung, dengan
           komentar yang mengutip permintaan pemilik proyek seolah sudah
           dipenuhi. Yang dimintanya bentuk BERWARNA seperti lencana, dan
           bentuk itu sudah ada di partials/borang-gaya — dipakai borang catat
           pembayaran, jendela titipan saldo, dan sekarang kartu ini.

           margin-top: 0 karena wadahnya sudah memberi jarak lewat gap;
           6px bawaan pil menambahinya jadi dua jarak yang berbeda di satu
           kolom. */
        .ps-rinci .ps-lanjut-kotak > .ob-ket,
        .ps-rinci .ps-catat > .ob-ket { margin-top: 0; }

        /* Di kotak selebar sepertiga kartu, pil yang mengecil mengikuti
           isinya justru membuat tiga kotak bertepi kanan berbeda-beda.
           Di sini ia selebar kotaknya. */
        .ps-rinci .ps-lanjut-kotak > .ob-ket { width: 100%; }

        /* ===== Pengirim: telepon & IP ===== */
        .ps-rinci .ps-telepon {
            display: inline-flex; align-items: center; gap: 5px; margin-left: 8px;
            font-size: .78rem; color: #0f766e; text-decoration: none; white-space: nowrap;
        }
        .ps-rinci .ps-telepon:hover { text-decoration: underline; }
        .ps-rinci .ps-ip {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: .82rem; color: var(--dsb-redup);
        }

        @media (max-width: 575.98px) {
            .ps-rinci .ps-teks-panjang { display: none; }
            .ps-rinci .ps-teks-pendek { display: inline; }
        }
    </style>
</div>
