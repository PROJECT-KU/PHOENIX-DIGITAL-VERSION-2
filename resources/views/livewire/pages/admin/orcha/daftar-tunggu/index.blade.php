@section('title')
Daftar Tunggu || lemon
@stop

<div>
    {{-- Kerangka mengikuti Pendaftaran Trip (bahasa rupa dsb-*) — permintaan
         pemilik proyek 31 Des 2026: "perbaiki tampilan untuk fitur daftar
         tunggu nya seperti pendaftaran trip".

         Sesudah Pesan Kontak pindah, layar ini satu-satunya yang tersisa di
         jalur Calon Pelanggan yang masih memakai kartu Bootstrap (card
         rounded-4, form-select, badge bg-*-subtle) di bawah pita tab yang
         SUDAH memakai bahasa rupa baru. Dua bahasa dalam satu layar, dan
         sambungannya terlihat tepat di tengah halaman.

         Yang dipindah RUPANYA. Perilaku layar ini tidak disentuh: tawaran
         kursi, penanda "sudah dihubungi" yang menempel pada tombol WhatsApp,
         dan urutan pemeriksaan kabar tetap sama persis — ketiganya lahir dari
         cacat nyata dan alasannya ikut dibawa ke markah yang baru. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')
    {{-- Pil keterangan .ob-ket: dipakai dua kalimat "yang perlu Anda kerjakan
         sendiri" di kartu pembuka. Bentuk yang sama dengan keterangan di bawah
         isian di seluruh Orcha. --}}
    @include('livewire.pages.admin.orcha.partials.borang-gaya')

    @php
        $jumlahAntre = (int) ($meta['total'] ?? 0);
        $perluDihubungi = (int) ($meta['perlu_dihubungi'] ?? 0);

        /* Dipakai dua kali — penanda muat di kartu daftar dan di kartu
           saringan — jadi dirangkai sekali. */
        $targetMuat = 'cari,filterPaket,bersihkanSaringan,keHalaman,'
            .'tahanKursi,lepasTahanan,keluarkan';
    @endphp

    <div class="dsb dt-daftar">
        @include('livewire.pages.admin.orcha.partials.tab-calon')

        {{-- ================== KEPALA ==================
             .dsb-hero, sama dengan Pendaftaran Trip — bukan partials/kepala
             yang lama. Tanggal hari ini ikut dibawa: layar ini dibaca untuk
             memutuskan "sudah berapa lama orang ini menunggu", dan tanggal
             acuannya harus ada di layar yang sama dengan lamanya menunggu. --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Daftar Tunggu</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        Peminat yang menunggu kursi terbuka di trip yang sudah penuh.
                    </span>
                </p>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== APA YANG SUDAH DIKERJAKAN SISTEM ==================

             Keterangan pembuka, bukan hiasan.

             Yang membuka layar ini akan bertanya apakah ia harus menghubungi
             mereka satu per satu. Jawabannya tidak — sistem sudah
             melakukannya. Dijawab di sini supaya tidak ada pekerjaan ganda,
             dan supaya yang MEMANG perlu dikerjakan manusia terlihat jelas. --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #0369a1">
                            <i class="bi bi-broadcast"></i>
                        </span>
                        <div>
                            <h2 class="dsb-kartu-judul">Mereka dikabari otomatis</h2>
                            <span class="dsb-kartu-sub">
                                Begitu ada kursi yang dilepas — biasanya karena pendaftar lain
                                tidak membayar — yang paling lama menunggu langsung dikabari
                                lewat email, sebanyak kursi yang terbuka saja.
                            </span>
                        </div>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    <span class="dt-kerja-judul">Yang perlu Anda kerjakan sendiri</span>

                    <div class="dt-kerja">
                        <div class="ob-ket">
                            <i class="bi bi-telephone-outbound"></i>
                            <span>
                                Menghubungi mereka yang <strong>kursinya sudah terbuka tetapi
                                tanpa email</strong> — merekalah yang tidak bisa dijangkau
                                sistem, dan angkanya yang tampil di menu.
                            </span>
                        </div>

                        <div class="ob-ket">
                            <i class="bi bi-calendar-plus"></i>
                            <span>
                                Memutuskan apakah antrean yang panjang layak dibukakan
                                <strong>keberangkatan tambahan</strong>.
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================== SARINGAN ================== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-isi">
                    <div class="dt-saring">
                        <div class="dsb-medan">
                            <label class="dsb-label">Cari peminatnya</label>
                            {{-- Kotak carinya memakai partial bersama, bukan markup
                                 sendiri.

                                 Layar ini sempat memasang ikon kaca pembesarnya
                                 sendiri — position-absolute tanpa memberi padding
                                 kiri pada isiannya — sehingga ikonnya menindih
                                 tulisan petunjuknya. Partial bersama sudah mengurus
                                 jaraknya, dan sekalian membawa tombol pengosong yang
                                 muncul saat ada isinya. --}}
                            @include('livewire.pages.admin.orcha.partials.cari', [
                                'petunjuk' => 'Nama atau nomor WhatsApp',
                                'rupa' => 'dsb',
                            ])
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="dt-paket">Trip</label>
                            <select id="dt-paket" wire:model.live="filterPaket" class="dsb-isian">
                                <option value="" @selected((string) $this->filterPaket === '')>Semua trip</option>
                                @foreach ($paketPilihan as $id => $nama)
                                    {{-- @selected ditulis meski nilainya diikat wire:model:
                                         tanpa itu markup dari server tidak pernah menandai
                                         pilihan yang sedang aktif, dan kotaknya memajang
                                         trip lama sementara daftarnya sudah tidak
                                         disaring. --}}
                                    <option value="{{ $id }}" @selected((string) $this->filterPaket === (string) $id)>
                                        {{ $nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================== ANTREAN ================== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12" wire:loading.class="dsb-memuat"
                wire:target="{{ $targetMuat }}">

                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #7c3aed">
                            <i class="bi bi-hourglass-split"></i>
                        </span>
                        <div>
                            <h2 class="dsb-kartu-judul">Antrean</h2>
                            <span class="dsb-kartu-sub">
                                Yang belum dikabari didahulukan, lalu yang paling lama menunggu.
                            </span>
                        </div>
                    </div>

                    {{-- DUA angka, berdampingan, dan itu yang menghilangkan
                         kebingungannya.

                         Sebelumnya layar cuma menyebut "1 menunggu kursi"
                         sementara penanda di menu kosong — dan yang melihatnya
                         menyimpulkan keduanya tidak sinkron. Padahal keduanya
                         menjawab pertanyaan yang berbeda: yang satu seberapa
                         besar antreannya, yang satu berapa yang menunggu
                         ditelepon.

                         Angka merah di sini SAMA PERSIS dengan yang di menu.
                         Menaruhnya berdampingan membuat hubungan keduanya
                         terlihat sendiri, tanpa satu kalimat penjelasan pun.

                         Yang ungu bukan keadaan baik maupun buruk, cuma ukuran
                         — karena itu warnanya berbeda dari lencana keadaan di
                         dalam tabel yang memakai hijau dan merah. --}}
                    <div class="dt-angka">
                        <span class="dsb-lencana is-ungu"
                            title="Seluruh peminat yang masih menunggu kursi terbuka">
                            <i class="bi bi-people"></i>{{ $jumlahAntre }} menunggu kursi
                        </span>

                        @if ($perluDihubungi > 0)
                            <span class="dsb-lencana is-merah"
                                title="Kursinya sudah terbuka tetapi mereka tanpa email — angka inilah yang tampil di menu">
                                <i class="bi bi-telephone-outbound"></i>{{ $perluDihubungi }} perlu dihubungi
                            </span>
                        @endif
                    </div>
                </div>

                @if (count($daftar) === 0)
                    <div class="dsb-kartu-isi">
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon">
                                <i class="bi {{ $this->adaSaringan() ? 'bi-funnel' : 'bi-hourglass-split' }}"></i>
                            </span>
                            {{-- Kalimatnya mengikuti SEBAB kosongnya. Antrean kosong
                                 karena tidak ada yang menunggu adalah kabar yang
                                 berbeda dari antrean kosong karena saringannya
                                 terlalu sempit — dan yang kedua menuntut perbuatan
                                 yang berbeda pula. --}}
                            <p class="dsb-kosong-judul">
                                {{ $this->adaSaringan() ? 'Tidak ada yang cocok' : 'Belum ada yang menunggu' }}
                            </p>
                            <p class="dsb-kosong-ket">
                                {{ $this->adaSaringan()
                                    ? 'Coba ganti kata pencarian, atau pilih "Semua trip".'
                                    : 'Daftar ini terisi sendiri saat ada trip yang kursinya habis.' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="dsb-tabel-bungkus">
                        <table class="dsb-tabel dt-tabel">
                            <thead>
                                <tr>
                                    <th>Peminat</th>
                                    <th class="k-sedang">Trip</th>
                                    {{-- "Menunggu", bukan "Menunggu sejak".

                                         Terukur 31 Des 2026 di layar 1280: judul kolomnya
                                         130px di kolom 123px, dan karena judul tabel ini
                                         white-space: nowrap dengan overflow visible, kata
                                         yang kelebihan TIDAK terpotong melainkan MELUBER ke
                                         judul sebelahnya — yang terbaca "MENUNGGU SEJAK
                                         KABAR", satu judul untuk dua kolom. Ketujuh angka
                                         alat ukur melaporkan BERSIH: tidak ada perpotongan
                                         kotak, tidak ada gulir mendatar, tidak ada yang
                                         tersembunyi. Isinya sendiri sudah berbunyi "6 hari
                                         yang lalu", jadi kata "sejak" tidak menambah apa
                                         pun. --}}
                                    <th class="k-lebar">Menunggu</th>
                                    <th>Kabar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daftar as $baris)
                                    @php
                                        /* Pesannya dirakit di komponen, bukan di sini.

                                           Saat admin datang dari layar Pendaftaran karena
                                           satu kursi baru kosong, kalimatnya harus sudah
                                           menyebut TANGGALNYA — pesan tanpa tanggal
                                           menghasilkan percakapan bolak-balik tentang satu
                                           keterangan yang sudah ada di tangan admin sejak
                                           awal. */
                                        $wa = 'https://api.whatsapp.com/send?phone='
                                            .preg_replace('/^0/', '62', preg_replace('/\D/', '', $baris['whatsapp']))
                                            .'&text='.rawurlencode($this->pesanTawaran($baris));

                                        $tawaran = $baris['keadaan_tawaran'] ?? 'belum';

                                        /* Baris yang menuntut perbuatan: kursinya sudah
                                           terbuka, orangnya tanpa email, dan belum ada yang
                                           meneleponnya. Inilah yang dihitung penanda di
                                           bilah samping. */
                                        $perluTelepon = empty($baris['dihubungi_pada'])
                                            && ! empty($baris['dikabari_pada'])
                                            && blank($baris['email'] ?? null);

                                        /* Kedua label ini dirangkai DI SINI, bukan dengan
                                           direktif bersyarat yang menempel pada kata
                                           sebelumnya di dalam markah.

                                           Tanpa spasi di depannya Blade tidak mengenalinya
                                           sebagai direktif — yang tergambar tulisannya apa
                                           adanya, sementara penutupnya yang berdiri sendiri
                                           membuat SELURUH berkas gagal dikompilasi dengan
                                           galat di baris yang tidak bersalah. Sudah menggigit
                                           di layar Pesan Kontak, dan menggigit lagi di sini
                                           pada putaran pertama. */
                                        $labelDitahan = 'Kursi '.$baris['rombongan'].' ditahan'
                                            .(($baris['ditahan_sampai'] ?? null)
                                                ? ' sampai '.\Carbon\Carbon::parse($baris['ditahan_sampai'])
                                                    ->locale('id')->translatedFormat('d M, H:i')
                                                : '');

                                        $labelDihubungi = ($baris['dihubungi_pada'] ?? null)
                                            ? 'Sudah dihubungi '
                                                .\Carbon\Carbon::parse($baris['dihubungi_pada'])->locale('id')->diffForHumans()
                                                .(($baris['dihubungi_oleh'] ?? null) ? ' · '.$baris['dihubungi_oleh'] : '')
                                            : '';
                                    @endphp

                                    <tr wire:key="tunggu-{{ $baris['id'] }}"
                                        class="dt-baris {{ $perluTelepon ? 'perlu' : '' }}">

                                        <td data-judul="Peminat">
                                            <span class="dsb-tabel-teks">
                                                <span class="dsb-tabel-judul">{{ $baris['nama'] }}</span>
                                                <span class="dsb-tabel-ket">
                                                    {{ $baris['whatsapp'] }} · {{ $baris['jumlah_peserta'] }} orang
                                                </span>
                                            </span>
                                        </td>

                                        <td class="k-sedang" data-judul="Trip">
                                            <span class="dsb-tabel-ket">{{ $baris['paket'] ?? '—' }}</span>
                                        </td>

                                        <td class="k-lebar" data-judul="Menunggu">
                                            <span class="dsb-tabel-ket">
                                                {{ $baris['menunggu_sejak']
                                                    ? \Carbon\Carbon::parse($baris['menunggu_sejak'])->locale('id')->diffForHumans()
                                                    : '—' }}
                                            </span>
                                        </td>

                                        <td data-judul="Kabar">
                                            {{-- Urutan pemeriksaannya MENENTUKAN, dan sempat salah.

                                                 dikabari_pada tidak berarti "sudah dikabari".
                                                 Artinya "kursi terbuka dan orang ini yang dipilih
                                                 sistem". Untuk yang punya email, surat memang
                                                 terkirim; untuk yang TANPA email, penandanya
                                                 dipasang lalu tidak ada apa pun yang dikirim —
                                                 sengaja, supaya tim menelepon.

                                                 Sebelumnya dikabari_pada diperiksa lebih dulu,
                                                 sehingga orang yang tidak bisa dijangkau siapa pun
                                                 tergambar hijau "Dikabari 2 jam lalu". Layarnya
                                                 mengatakan kebalikan dari kenyataan, tepat untuk
                                                 orang yang paling membutuhkan admin. --}}
                                            <span class="dt-kabar">
                                                {{-- Keadaan TAWARAN didahulukan.

                                                     Kursi yang sedang ditahan untuk orang ini adalah
                                                     hal paling penting di barisnya — ia menahan admin
                                                     lain menawarkan kursi yang sama. Penanda "sudah
                                                     dihubungi" di bawah menjawab pertanyaan yang lain
                                                     dan boleh menyusul. --}}
                                                @if ($tawaran === 'ditahan')
                                                    <span class="dsb-lencana is-biru">
                                                        <i class="bi bi-bookmark-check"></i>{{ $labelDitahan }}
                                                    </span>
                                                @elseif ($tawaran === 'lewat')
                                                    {{-- Tahanannya habis dan orangnya tidak membalas.
                                                         Kursinya boleh ditawarkan ke yang berikutnya —
                                                         dan tanpa keadaan ketiga ini, ia menggantung
                                                         selamanya atas nama orang yang diam. --}}
                                                    <span class="dsb-lencana is-kuning">
                                                        <i class="bi bi-hourglass-bottom"></i>
                                                        Tahanan kursi {{ $baris['rombongan'] }} sudah lewat
                                                    </span>
                                                @endif

                                                @if ($baris['dihubungi_pada'] ?? null)
                                                    <span class="dsb-lencana is-hijau">
                                                        <i class="bi bi-check2-circle"></i>{{ $labelDihubungi }}
                                                    </span>
                                                @elseif ($perluTelepon)
                                                    <span class="dsb-lencana is-merah">
                                                        <i class="bi bi-telephone-outbound"></i>
                                                        Kursi terbuka — belum bisa dikabari
                                                    </span>
                                                @elseif ($baris['dikabari_pada'] ?? null)
                                                    <span class="dsb-lencana is-hijau">
                                                        <i class="bi bi-envelope-check"></i>
                                                        Dikabari
                                                        {{ \Carbon\Carbon::parse($baris['dikabari_pada'])->locale('id')->diffForHumans() }}
                                                    </span>
                                                @elseif (blank($baris['email'] ?? null))
                                                    {{-- Tanpa email, tetapi kursinya belum terbuka.
                                                         Belum ada yang bisa dikabarkan, jadi belum ada
                                                         yang perlu dikerjakan — ditandai netral, bukan
                                                         awas. --}}
                                                    <span class="dsb-lencana is-abu">
                                                        <i class="bi bi-hourglass"></i>
                                                        Menunggu kursi · tanpa email
                                                    </span>
                                                @else
                                                    <span class="dsb-lencana is-abu">
                                                        <i class="bi bi-hourglass"></i>
                                                        Menunggu kursi
                                                    </span>
                                                @endif
                                            </span>
                                        </td>

                                        <td data-judul="Aksi">
                                            <span class="dsb-tabel-aksi">
                                                @php
                                                    $rombonganBisa = $this->rombonganPaket((int) $baris['paket_id']);
                                                @endphp

                                                {{-- Menahan kursi satu rombongan untuk orang ini.

                                                     Dicatat SEBELUM WhatsApp dibuka, bukan sesudah
                                                     balasannya datang: yang menahan admin kedua
                                                     menawarkan kursi yang sama adalah catatan
                                                     niatnya, dan menunggu balasan justru membuat
                                                     jendela bentroknya selebar waktu menunggu. --}}
                                                @if ($tawaran !== 'belum')
                                                    <button type="button" class="dsb-tabel-btn" style="--c: #b45309"
                                                        wire:click="lepasTahanan({{ $baris['id'] }})"
                                                        wire:loading.attr="disabled"
                                                        title="Lepas tahanannya supaya kursinya boleh ditawarkan ke orang lain">
                                                        <i class="bi bi-bookmark-x"></i>
                                                    </button>
                                                @elseif (count($rombonganBisa) === 1)
                                                    {{-- Satu tanggal: langsung, tanpa memilih. --}}
                                                    <button type="button" class="dsb-tabel-btn" style="--c: #7c3aed"
                                                        wire:click="tahanKursi({{ $baris['id'] }}, {{ $rombonganBisa[0]['id'] }})"
                                                        wire:loading.attr="disabled"
                                                        title="Tahan kursi {{ $rombonganBisa[0]['rentang_tanggal'] }} untuk {{ $baris['nama'] }} selama 6 jam">
                                                        <i class="bi bi-bookmark-plus"></i>
                                                    </button>
                                                @elseif (count($rombonganBisa) > 1)
                                                    {{-- ===== Pemilih rombongan: LEMBAR, bukan laci =====

                                                         Dulu elemen rincian ber-panel absolut. Panelnya
                                                         TERPANGKAS pembungkus tabel: ia menulis
                                                         `overflow-x: auto` saja, dan CSS memaksa
                                                         overflow-y ikut `auto` — jadi ia memangkas TEGAK
                                                         tanpa seorang pun pernah menuliskannya. Terukur:
                                                         panel 115px, 97px di antaranya keluar kotak di
                                                         1280; di 768 masih 86px ke bawah dan 60px ke
                                                         kanan.

                                                         Tidak bisa dibetulkan dengan overflow:visible:
                                                         gulung mendatar itu satu-satunya alasan
                                                         pembungkusnya ada, dan mencabutnya membuat tabel
                                                         lebar mendorong seluruh halaman.

                                                         popover menggambar di LAPIS ATAS, di luar setiap
                                                         pemangkas dan setiap konteks penumpukan. Tanpa
                                                         JS: layar ini memang tidak memuat Alpine untuk
                                                         apa pun yang lain, dan Esc, klik di luar, serta
                                                         pindah fokus sudah bawaan peramban.

                                                         Pemangkasnya sekarang .dsb-tabel-bungkus, bukan
                                                         .orcha-gulung — namanya berganti saat layar ini
                                                         pindah ke bahasa rupa dsb-*, tetapi
                                                         pemangkasannya persis sama. --}}
                                                    @php $idLembar = 'dt-tahan-'.$baris['id']; @endphp

                                                    <button type="button" class="dsb-tabel-btn" style="--c: #7c3aed"
                                                        popovertarget="{{ $idLembar }}"
                                                        title="Tahan kursi salah satu rombongan untuk {{ $baris['nama'] }}">
                                                        <i class="bi bi-bookmark-plus"></i>
                                                    </button>

                                                    <div id="{{ $idLembar }}" popover class="dt-lembar">
                                                        <span class="dt-lembar-judul">Tahan kursi rombongan</span>
                                                        {{-- Namanya disebut. Lembar yang melayang di tengah
                                                             layar kehilangan barisnya: tanpa nama di sini,
                                                             yang menekannya tidak lagi tahu kursi itu
                                                             ditahan untuk siapa. --}}
                                                        <span class="dt-lembar-nama">untuk {{ $baris['nama'] }}</span>

                                                        @foreach ($rombonganBisa as $kb)
                                                            <button type="button" class="dt-lembar-pilih"
                                                                popovertarget="{{ $idLembar }}" popovertargetaction="hide"
                                                                wire:click="tahanKursi({{ $baris['id'] }}, {{ $kb['id'] }})">
                                                                <i class="bi bi-calendar-event"></i>
                                                                <span>{{ $kb['rentang_tanggal'] }}</span>
                                                                @if (($kb['sisa_kursi'] ?? null) !== null)
                                                                    <small>sisa {{ $kb['sisa_kursi'] }}</small>
                                                                @endif
                                                            </button>
                                                        @endforeach

                                                        <button type="button" class="dt-lembar-batal"
                                                            popovertarget="{{ $idLembar }}" popovertargetaction="hide">
                                                            Batal
                                                        </button>
                                                    </div>
                                                @endif

                                                {{-- Menekan tombol ini SEKALIGUS menandai bahwa orangnya
                                                     sudah dihubungi.

                                                     Tanpa itu, satu-satunya cara menurunkan penanda di
                                                     bilah samping adalah mengeluarkannya dari antrean —
                                                     padahal orang yang menjawab "nanti saya kabari lagi"
                                                     memang belum boleh dikeluarkan. Tombol tersendiri
                                                     untuk menandainya juga tidak dipakai: langkah
                                                     tambahan yang harus diingat adalah langkah yang
                                                     akhirnya terlewat.

                                                     x-on:click, BUKAN wire:click. Livewire menahan
                                                     perilaku bawaan tautan, sehingga WhatsApp-nya tidak
                                                     jadi terbuka; Alpine tidak. Jadi tautannya terbuka
                                                     seperti biasa oleh peramban, dan penandanya dipasang
                                                     di belakangnya. --}}
                                                <a href="{{ $wa }}" target="_blank" rel="noopener"
                                                    class="dsb-tabel-btn" style="--c: #16a34a"
                                                    x-on:click="$wire.tandaiDihubungi({{ $baris['id'] }})"
                                                    title="Hubungi {{ $baris['nama'] }} lewat WhatsApp — sekaligus menandainya sudah dihubungi">
                                                    <i class="bi bi-whatsapp"></i>
                                                </a>

                                                {{-- Konfirmasinya lewat SweetAlert, bukan wire:confirm.

                                                     Dialog bawaan peramban menampilkan alamat servernya
                                                     di atas kalimatnya — terbaca seperti peringatan
                                                     sistem yang bocor, bukan bagian dari aplikasi. --}}
                                                <button type="button" class="dsb-tabel-btn pcek-konfirmasi"
                                                    style="--c: #dc2626"
                                                    data-action="keluarkan" data-arg="{{ $baris['id'] }}"
                                                    data-title="Keluarkan {{ addslashes($baris['nama']) }} dari daftar tunggu?"
                                                    data-text="Ia tidak akan dikabari lagi saat ada kursi terbuka."
                                                    data-confirm="Ya, keluarkan" data-icon="warning"
                                                    title="Keluarkan {{ $baris['nama'] }} dari antrean">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="dsb-kartu-isi dt-kaki">
                        @include('livewire.pages.admin.orcha.partials.paginasi')
                    </div>
                @endif
            </div>
        </div>
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')

    <style>
        /* ===== Saringan =====
           Bentuk yang SAMA dengan .pd-saring di Pendaftaran Trip dan
           .ps-saring di Pesan Kontak, termasuk @container-nya — bukan @media.
           Lebar yang menentukan di sini lebar KARTUNYA, dan kartu ini
           menyempit saat bilah samping terbuka walau layarnya tidak berubah. */
        .dt-saring {
            display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;
            container-type: inline-size; container-name: saring-tunggu;
        }
        .dt-saring > .dsb-medan { flex: 1 1 100%; min-width: 0; }

        /* Kotak cari dua kali lebih lebar daripada kotak pilih: yang diketik
           di sana nama orang atau sepenggal nomor, bukan pilihan dari
           daftar. */
        @container saring-tunggu (min-width: 34rem) {
            .dt-saring > .dsb-medan { flex: 1 1 12rem; }
            .dt-saring > .dsb-medan:first-child { flex: 2 1 18rem; }
        }

        /* ===== Dua pekerjaan manusia di kartu pembuka ===== */
        .dt-kerja-judul {
            display: block; margin-bottom: 8px;
            font-size: .74rem; font-weight: 700; letter-spacing: .04em;
            text-transform: uppercase; color: var(--dsb-redup);
        }

        /* Dua pil berdampingan di layar lebar, bertumpuk di sempit. Keduanya
           SEJAJAR, bukan satu di atas satu: keduanya pekerjaan yang setara,
           dan yang bertumpuk terbaca sebagai urutan langkah. */
        .dt-kerja { display: flex; flex-wrap: wrap; gap: 8px; }
        .dt-kerja > .ob-ket { flex: 1 1 22rem; margin-top: 0; }

        /* ===== Dua angka di kepala kartu antrean ===== */
        .dt-angka { display: flex; flex-wrap: wrap; gap: 8px; }

        /* ===== Tabel =====
           Lebar kolom persen + table-fixed, jumlahnya 100. Kolom tanpa lebar
           menyerap SELURUH sisa lebar kartu, dan lubangnya cuma berpindah
           tempat. */
        @media (min-width: 768px) {
            .dt-tabel { table-layout: fixed; }
            .dt-tabel thead th,
            .dt-tabel tbody td { padding-left: 10px; padding-right: 10px; }

            .dt-tabel thead th:nth-child(1) { width: 26%; }
            .dt-tabel thead th:nth-child(2) { width: 20%; }
            .dt-tabel thead th:nth-child(3) { width: 12%; }
            .dt-tabel thead th:nth-child(4) { width: 26%; }
            .dt-tabel thead th:nth-child(5) { width: 16%; }
        }

        /* Lebar minimumnya BERTINGKAT, mengikuti berapa kolom yang
           benar-benar tergambar.

           .dsb-tabel menyembunyikan .k-lebar di bawah 1200px dan .k-sedang di
           bawah 992px — di sini itu berarti lima kolom, lalu empat, lalu
           tiga. Satu angka minimum untuk ketiganya membuat tabel tiga kolom
           tetap dipaksa selebar yang lima, pembungkusnya menggulir mendatar,
           dan kolom AKSI terdorong keluar layar. gulirMendatar halaman tetap
           nol, karena yang menggulung pembungkusnya, bukan halamannya. */
        @media (min-width: 1200px) {
            .dt-tabel { min-width: 840px; }
        }
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .dt-tabel { min-width: 660px; }
        }
        @media (min-width: 768px) and (max-width: 991.98px) {
            .dt-tabel { min-width: 440px; }
        }

        /* Lencana keadaan bertumpuk, rata kiri. Satu baris bisa membawa dua:
           kursi yang ditahan DAN penanda sudah dihubungi menjawab dua
           pertanyaan yang berbeda. */
        .dt-kabar { display: flex; flex-direction: column; align-items: flex-start; gap: 5px; }

        /* Lencana di kolom ini MEMBUNGKUS. .dsb-lencana memakai
           white-space: nowrap — benar untuk "Dibalas", salah untuk "Kursi
           20–22 Jan 2027 ditahan sampai 31 Des, 18:00", yang di kolom 24%
           akan meluber menindih kolom Aksi di sebelahnya. Perpotongan kotak
           tidak menangkapnya: keduanya sel yang BERSEBELAHAN. */
        .dt-kabar > .dsb-lencana {
            max-width: 100%;
            white-space: normal;
            text-align: left;
            line-height: 1.35;
        }
        .dt-kabar > .dsb-lencana > i.bi { flex: 0 0 auto; }

        /* Baris yang menuntut telepon diberi latar, bukan hanya lencana
           merah.

           Di layar penuh dua puluh baris, lencana selebar 220px di kolom
           keempat tidak cukup menarik mata — yang dicari admin saat membuka
           layar ini justru baris-baris inilah. Latarnya merah paling muda
           yang masih terlihat di atas putih, dan tintanya tidak diubah:
           baris yang ikut berganti warna huruf terbaca sebagai nonaktif. */
        .dt-baris.perlu > td { background: #fff5f5; }

        .dt-kaki { padding-top: 14px; }

        /* ---------- Lembar pemilih rombongan ----------
           TANPA JS, seperti elemen rincian yang digantikannya: layar ini
           tidak memuat Alpine untuk apa pun yang lain, dan satu menu yang
           menuntut skrip hidup berarti satu tombol yang diam saat skripnya
           tidak sempat termuat. popover memberi Esc, klik di luar, dan pindah
           fokus dari peramban — tanpa satu baris skrip pun.

           display:none sebagai bawaan, bukan sekadar mengandalkan aturan UA.
           Di peramban yang belum mengenal popover, :popover-open adalah
           pemilih yang TIDAK SAH dan seluruh aturannya dibuang — lembarnya
           tetap tersembunyi, dan isinya tidak tumpah ke dalam tabel. */
        .dt-lembar { display: none; }
        .dt-lembar:popover-open {
            display: flex; flex-direction: column; gap: 3px;
            /* text-align DIPAKSA kiri: lembarnya tinggal di dalam sel aksi,
               yang isinya rata kanan — dan karena popover cuma berpindah
               LAPIS, bukan berpindah induk, perataan itu ikut terwarisi.
               Terpotret: judul dan nama orangnya menempel ke tepi kanan
               lembar. */
            text-align: left;
            width: min(22rem, calc(100vw - 2rem));
            padding: 14px; border: 1px solid var(--dsb-tepi); border-radius: 16px;
            background: #fff; box-shadow: 0 26px 60px -18px rgba(15, 23, 42, .4);
        }
        .dt-lembar::backdrop { background: rgba(15, 23, 42, .32); }

        .dt-lembar-judul {
            font-size: .72rem; font-weight: 700; letter-spacing: .04em;
            text-transform: uppercase; color: var(--dsb-redup);
        }
        .dt-lembar-nama {
            padding-bottom: 8px; margin-bottom: 4px; border-bottom: 1px solid #eef2f7;
            font-size: .88rem; font-weight: 700; color: var(--dsb-tinta);
        }

        .dt-lembar-pilih {
            display: flex; align-items: center; gap: 9px; width: 100%;
            /* 44px: target sentuh. Lembarnya juga dipakai di tablet, dan
               daftar tanggal berdempetan di layar sentuh menghasilkan kursi
               yang ditahan pada rombongan yang salah. */
            min-height: 44px; padding: 9px 11px;
            border: 0; border-radius: 10px; cursor: pointer;
            background: none; text-align: left; color: #334155;
            font-size: .86rem; font-weight: 600;
        }
        .dt-lembar-pilih > span { min-width: 0; }
        .dt-lembar-pilih small { margin-left: auto; font-weight: 500; color: var(--dsb-redup); }
        .dt-lembar-pilih:hover { background: #f1f5f9; }

        .dt-lembar-batal {
            align-self: stretch; min-height: 40px; margin-top: 6px;
            border: 1px solid var(--dsb-tepi); border-radius: 10px; cursor: pointer;
            background: #fff; color: #475569; font-size: .83rem; font-weight: 600;
        }
        .dt-lembar-batal:hover { background: #f8fafc; }
    </style>
</div>
