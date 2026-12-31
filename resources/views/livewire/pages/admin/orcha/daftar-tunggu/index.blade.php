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
                            <h2 class="dsb-kartu-judul">Yang punya email dikabari otomatis</h2>
                            {{-- Judulnya dulu "Mereka dikabari otomatis", dan itu tidak benar.

                                 Sampai 31 Des 2026 borang antrean di situs TIDAK PERNAH
                                 menanyakan email, jadi seluruh antrean tidak punya alamat
                                 dan nol surat pernah terkirim — sementara layar ini
                                 mengatakan mereka sudah dikabari. Admin yang
                                 memercayainya tidak menelepon siapa pun.

                                 Borangnya sekarang menanyakannya (opsional), jadi
                                 kalimatnya harus menyebut SYARATNYA, bukan menjanjikan
                                 sesuatu untuk semua orang. --}}
                            <span class="dsb-kartu-sub">
                                Begitu ada kursi yang dilepas — biasanya karena pendaftar lain
                                tidak membayar — yang paling lama menunggu langsung dikabari
                                lewat email, sebanyak kursi yang terbuka saja.
                                <strong>Yang tidak mencantumkan email hanya ditandai di sini</strong>,
                                dan merekalah yang perlu Anda telepon.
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

                        {{-- ===== Pil saringan: angka yang akhirnya BISA DITEKAN =====

                             Angka "perlu dihubungi" sudah lama tampil di dua tempat —
                             penanda di menu dan lencana merah di kepala kartu — tanpa
                             pernah mengantar ke pekerjaannya. Ia menyebut ada tujuh orang
                             yang perlu ditelepon lalu membiarkan admin mencari sendiri
                             yang mana di antara dua puluh baris, dan di halaman kedua
                             tidak ada yang mencarinya sama sekali.

                             Disaring di SERVER. Menyaring baris yang kebetulan sedang
                             tampil akan menampilkan "3 dari 7" seolah itu seluruhnya.

                             Wadahnya mengisi lebar penuh dan MEMBUNGKUS, tidak digulir
                             mendatar: pil yang harus dicari dengan menggeser sama saja
                             tidak ada. --}}
                        <div class="dsb-medan dt-medan-pil">
                            <label class="dsb-label">Yang ditampilkan</label>
                            <div class="dt-pil">
                                <button type="button" wire:click="saringPerlu(false)"
                                    class="dt-pil-btn @if (! $perluSaja) aktif @endif">
                                    <i class="bi bi-list-ul"></i>
                                    <span>Semua</span>
                                    <small>{{ $jumlahAntre }}</small>
                                </button>

                                <button type="button" wire:click="saringPerlu(true)"
                                    class="dt-pil-btn is-awas @if ($perluSaja) aktif @endif">
                                    <i class="bi bi-telephone-outbound"></i>
                                    <span>Perlu dihubungi</span>
                                    <small>{{ $perluDihubungi }}</small>
                                </button>
                            </div>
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

        {{-- ================== TAMBAH KE ANTREAN ==================

             Borang publiknya hanya terbuka pada paket yang kuotanya HABIS, dan
             hanya bisa dipakai orang yang membuka halaman itu sendiri. Yang
             MENELEPON kantor — sebagian besar peminat — tidak punya jalan masuk
             sama sekali, jadi antrean yang dipakai memutuskan "layakkah dibuka
             keberangkatan tambahan" selama ini cuma memuat sebagian dari
             permintaan yang sebenarnya tertahan.

             Tertutup secara bawaan: layar ini dibuka untuk MEMBACA antrean,
             bukan untuk mengisinya, dan borang sembilan isian yang selalu
             terbentang mendorong daftarnya ke bawah lipatan. --}}
        @if ($borangTambah)
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0f766e">
                                <i class="bi bi-person-plus"></i>
                            </span>
                            <div>
                                <h2 class="dsb-kartu-judul">Tambah ke antrean</h2>
                                <span class="dsb-kartu-sub">
                                    Untuk yang menelepon atau datang langsung — mereka tidak punya
                                    borang sendiri.
                                </span>
                            </div>
                        </div>

                        <button type="button" class="dsb-tombol is-lembut" wire:click="tutupBorangTambah">
                            <i class="bi bi-x-lg"></i>
                            <span>Tutup</span>
                        </button>
                    </div>

                    <div class="dsb-kartu-isi">
                        <div class="dt-borang">
                            <div class="dsb-medan dt-m-lebar">
                                <label class="dsb-label" for="dt-t-paket">
                                    Trip yang ditunggu <span class="dsb-wajib" aria-hidden="true">*</span><span class="visually-hidden">wajib diisi</span>
                                </label>
                                <select id="dt-t-paket" wire:model.live="tPaket"
                                    class="dsb-isian @error('tPaket') is-galat @enderror">
                                    {{-- @selected ditulis juga pada pilihan kosongnya:
                                         tanpa itu markup dari server tidak menandai apa pun,
                                         dan kotaknya memajang trip pertama seolah sudah
                                         dipilih. Dijaga SelectCariOrchaTest. --}}
                                    <option value="" @selected((string) $this->tPaket === '')>Pilih trip...</option>
                                    @foreach ($this->rujukan('paket_wisata') as $paket)
                                        <option value="{{ $paket['id'] }}"
                                            @selected((string) $this->tPaket === (string) $paket['id'])>
                                            {{ $paket['name'] ?? $paket['nama'] ?? '—' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('tPaket')
                                    <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
                                @enderror
                            </div>

                            @php
                                /* Tanggalnya hanya ditanyakan kalau tripnya PUNYA lebih
                                   dari satu — satu tanggal berarti pertanyaan yang
                                   jawabannya cuma satu, dan isian seperti itu melatih
                                   orang menekan lanjut tanpa membaca. */
                                $tgl = $this->tPaket !== '' ? $this->rombonganPaket((int) $this->tPaket) : [];
                            @endphp

                            @if (count($tgl) > 1)
                                <div class="dsb-medan dt-m-lebar">
                                    <label class="dsb-label" for="dt-t-tanggal">Tanggal yang ditunggu</label>
                                    <select id="dt-t-tanggal" wire:model.live="tTanggal" class="dsb-isian">
                                        <option value="" @selected((string) $this->tTanggal === '')>Tanggal mana saja</option>
                                        @foreach ($tgl as $kb)
                                            <option value="{{ $kb['id'] }}"
                                                @selected((string) $this->tTanggal === (string) $kb['id'])>
                                                {{ $kb['rentang_tanggal'] ?? '—' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="ob-ket">
                                        <i class="bi bi-info-circle"></i>
                                        <span>
                                            Isi hanya kalau ia memang cuma bisa di tanggal tertentu —
                                            kabar kursi terbuka disaring memakai ini.
                                        </span>
                                    </div>
                                </div>
                            @endif

                            <div class="dsb-medan">
                                <label class="dsb-label" for="dt-t-nama">Nama <span class="dsb-wajib" aria-hidden="true">*</span><span class="visually-hidden">wajib diisi</span></label>
                                <input id="dt-t-nama" type="text" wire:model="tNama"
                                    class="dsb-isian @error('tNama') is-galat @enderror"
                                    placeholder="Nama yang menelepon">
                                @error('tNama')
                                    <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
                                @enderror
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="dt-t-wa">Nomor WhatsApp <span class="dsb-wajib" aria-hidden="true">*</span><span class="visually-hidden">wajib diisi</span></label>
                                <input id="dt-t-wa" type="text" inputmode="tel" wire:model="tWa"
                                    class="dsb-isian @error('tWa') is-galat @enderror"
                                    placeholder="0812…">
                                @error('tWa')
                                    <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
                                @enderror
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="dt-t-email">Email</label>
                                <input id="dt-t-email" type="email" wire:model="tEmail"
                                    class="dsb-isian @error('tEmail') is-galat @enderror"
                                    placeholder="boleh dikosongkan">
                                @error('tEmail')
                                    <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
                                @enderror
                                {{-- Ditanyakan, dan alasannya disebut: inilah satu-satunya
                                     keterangan yang membedakan antrean yang dikabari
                                     sendiri oleh sistem dari antrean yang harus ditelepon
                                     admin satu per satu. --}}
                                <div class="ob-ket">
                                    <i class="bi bi-envelope"></i>
                                    <span>Kalau diisi, kabar kursi terbuka terkirim sendiri — tidak perlu ditelepon.</span>
                                </div>
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="dt-t-jumlah">Jumlah peserta <span class="dsb-wajib" aria-hidden="true">*</span><span class="visually-hidden">wajib diisi</span></label>
                                <input id="dt-t-jumlah" type="number" min="1" max="60" inputmode="numeric"
                                    wire:model="tJumlah"
                                    class="dsb-isian @error('tJumlah') is-galat @enderror">
                                @error('tJumlah')
                                    <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
                                @enderror
                                {{-- Alasannya disebut: inilah angka yang dibandingkan dengan
                                     kursi yang terbuka, dan yang terlalu besar membuat ia
                                     dilewati tanpa kabar sama sekali. --}}
                                <div class="ob-ket">
                                    <i class="bi bi-people"></i>
                                    <span>Dibandingkan dengan kursi yang terbuka — yang tidak muat dilewati.</span>
                                </div>
                            </div>

                            <div class="dsb-medan dt-m-lebar">
                                <label class="dsb-label" for="dt-t-catatan">Catatan</label>
                                {{-- Sama seperti penyunting catatan di tabel: isinya ditulis
                                     di dalam elemennya, kalau tidak kalimat yang sudah diketik
                                     hilang begitu borangnya digambar ulang oleh galat
                                     validasi medan lain. --}}
                                <textarea id="dt-t-catatan" rows="2" wire:model="tCatatan"
                                    class="dsb-isian @error('tCatatan') is-galat @enderror"
                                    placeholder="Yang ia sebutkan di telepon">{{ $tCatatan }}</textarea>
                                @error('tCatatan')
                                    <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
                                @enderror
                            </div>
                        </div>

                        <div class="dt-borang-kaki">
                            <button type="button" class="dsb-tombol is-utama"
                                wire:click="simpanAntreBaru" wire:loading.attr="disabled"
                                wire:target="simpanAntreBaru">
                                <i class="bi bi-check2"></i>
                                <span wire:loading.remove wire:target="simpanAntreBaru">Masukkan ke antrean</span>
                                <span wire:loading wire:target="simpanAntreBaru">Menyimpan…</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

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

                    {{-- Dua angka yang dulu berdiri di sini sekarang ada di PIL
                         saringan di atas, lengkap dengan angkanya.

                         Dipajang di dua tempat sekaligus, keduanya berhenti
                         berarti: yang membaca harus memeriksa apakah kedua
                         angka itu sama, dan kalau berbeda ia tidak tahu mana
                         yang benar. Yang di pil bisa DITEKAN, jadi itu yang
                         tinggal.

                         Tempatnya diisi tombol tambah — satu tindakan utama per
                         layar, dan tindakan itu ada di kartu yang isinya
                         ditambahi. --}}
                    @unless ($borangTambah)
                        <button type="button" class="dsb-tombol is-utama" wire:click="bukaBorangTambah">
                            <i class="bi bi-person-plus"></i>
                            <span class="d-none d-sm-inline">Tambah ke antrean</span>
                            <span class="d-sm-none">Tambah</span>
                        </button>
                    @endunless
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
                                                <span class="dt-nama">
                                                    {{-- Nomor antreannya, dari Orcha.

                                                         "Saya nomor berapa" adalah pertanyaan pertama
                                                         orang yang menelepon, dan sebelum ini tidak ada
                                                         jawabannya di layar mana pun — admin menghitung
                                                         baris dengan jari, pada daftar yang berhalaman
                                                         dan bisa disaring, jadi hitungannya salah begitu
                                                         halamannya bukan yang pertama.

                                                         Dihitung per TRIP di sisi Orcha, bukan nomor urut
                                                         baris di layar: yang kedua menjawab pertanyaan
                                                         yang tidak pernah ditanyakan siapa pun. --}}
                                                    @if ($baris['antrean_ke'] ?? null)
                                                        <span class="dt-urut"
                                                            title="Antrean ke-{{ $baris['antrean_ke'] }} dari {{ $baris['antrean_dari'] }} yang menunggu trip ini">
                                                            {{ $baris['antrean_ke'] }}
                                                        </span>
                                                    @endif
                                                    <span class="dsb-tabel-judul">{{ $baris['nama'] }}</span>
                                                </span>

                                                <span class="dsb-tabel-ket dt-baris2">
                                                    <span>{{ $baris['whatsapp'] }}</span>
                                                    {{-- Jumlah pesertanya KEPING tersendiri, bukan
                                                         lanjutan kalimat sesudah titik tengah.

                                                         Inilah angka yang menentukan apakah kursi yang
                                                         terbuka cukup untuk orang ini — dibandingkan
                                                         dengan "sisa 2" di lembar penahan kursi, pada
                                                         setiap penahanan. Ditulis sebagai ekor nomor
                                                         telepon, ia terbaca belakangan, dan sudah pernah
                                                         menghasilkan kursi yang ditahan untuk rombongan
                                                         yang tidak muat. --}}
                                                    <span class="dt-orang">
                                                        <i class="bi bi-people-fill"></i>{{ $baris['jumlah_peserta'] }} orang
                                                    </span>
                                                </span>

                                                {{-- Catatan ditampilkan DI BARISNYA, bukan hanya di
                                                     penyuntingnya.

                                                     Catatan yang harus dibuka dulu untuk dibaca adalah
                                                     catatan yang tidak dibaca: yang menelepon dua puluh
                                                     orang tidak membuka dua puluh panel lebih dulu. --}}
                                                @if (filled($baris['catatan'] ?? null))
                                                    <span class="dt-catatan" title="{{ $baris['catatan'] }}">
                                                        <i class="bi bi-sticky"></i>{{ $baris['catatan'] }}
                                                    </span>
                                                @endif
                                            </span>
                                        </td>

                                        <td class="k-sedang" data-judul="Trip">
                                            <span class="dsb-tabel-teks">
                                                <span class="dsb-tabel-ket">{{ $baris['paket'] ?? '—' }}</span>

                                                {{-- Tanggal yang DIA minta sendiri — bukan tawaran admin
                                                     di kolom Kabar.

                                                     Sejak kabar kursi terbuka disaring memakainya, ini
                                                     yang menentukan apakah orang ini ikut dikabari saat
                                                     satu rombongan kehilangan kursinya. Tanpa
                                                     ditampilkan, admin menahan kursi tanggal yang justru
                                                     sudah ia tolak lewat borang. --}}
                                                <span class="dsb-tabel-ket dt-diminati">
                                                    <i class="bi bi-calendar-check"></i>
                                                    {{ ($baris['diminati'] ?? null) ?: 'Tanggal mana saja' }}
                                                </span>
                                            </span>
                                        </td>

                                        <td class="k-lebar" data-judul="Menunggu">
                                            <span class="dsb-tabel-teks">
                                                {{-- "3 bulan", bukan "3 bulan yang lalu".

                                                     Judul kolomnya SUDAH berbunyi "Menunggu", jadi
                                                     "yang lalu" mengulang hal yang sama dengan harga
                                                     yang nyata: ia membuat kalimatnya pecah dua baris
                                                     di kolom 13%, dan barisnya jadi setinggi dua baris
                                                     teks untuk satu angka. Terpotret 31 Des 2026. --}}
                                                <span class="dsb-tabel-ket">
                                                    {{ $baris['menunggu_sejak']
                                                        ? \Carbon\Carbon::parse($baris['menunggu_sejak'])->locale('id')
                                                            ->diffForHumans(['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE])
                                                        : '—' }}
                                                </span>
                                                {{-- Tanggal mutlaknya menyertai yang nisbi.

                                                     "6 hari yang lalu" tidak bisa dibacakan di telepon
                                                     dan tidak bisa dicocokkan dengan catatan siapa pun —
                                                     yang ditanyakan orang yang menelepon justru "sejak
                                                     kapan", dan admin menjawabnya dengan menghitung
                                                     mundur di kepalanya. --}}
                                                @if ($baris['menunggu_sejak'] ?? null)
                                                    <span class="dsb-tabel-ket dt-tanggal">
                                                        {{ $this->tanggalSaja($baris['menunggu_sejak']) }}
                                                    </span>
                                                @endif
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
                                                        <span class="dt-btn-teks">Lepas</span>
                                                    </button>
                                                @elseif (count($rombonganBisa) === 1)
                                                    {{-- Satu tanggal: langsung, tanpa memilih. --}}
                                                    <button type="button" class="dsb-tabel-btn" style="--c: #7c3aed"
                                                        wire:click="tahanKursi({{ $baris['id'] }}, {{ $rombonganBisa[0]['id'] }})"
                                                        wire:loading.attr="disabled"
                                                        title="Tahan kursi {{ $rombonganBisa[0]['rentang_tanggal'] }} untuk {{ $baris['nama'] }} selama 6 jam">
                                                        <i class="bi bi-bookmark-plus"></i>
                                                        <span class="dt-btn-teks">Tahan kursi</span>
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
                                                        <span class="dt-btn-teks">Tahan kursi</span>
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
                                                    <span class="dt-btn-teks">WhatsApp</span>
                                                </a>

                                                {{-- Catatan: apa yang ia ucapkan di telepon.

                                                     Sebelum ini tidak punya tempat sama sekali — "minta
                                                     dikabari Februari saja", "rombongan kantor, kalau
                                                     bisa bus sendiri", "nomornya ganti". Admin
                                                     menuliskannya di buku sendiri, dan admin BERIKUTNYA
                                                     yang menelepon orang yang sama memulai dari nol. --}}
                                                <button type="button" class="dsb-tabel-btn" style="--c: #0f766e"
                                                    wire:click="bukaCatatan({{ $baris['id'] }}, @js($baris['catatan'] ?? ''))"
                                                    title="Catatan tentang {{ $baris['nama'] }}">
                                                    <i class="bi {{ filled($baris['catatan'] ?? null) ? 'bi-sticky-fill' : 'bi-sticky' }}"></i>
                                                    <span class="dt-btn-teks">Catatan</span>
                                                </button>

                                                {{-- Jadi mendaftar: borangnya terbuka SUDAH TERISI.

                                                     Inilah yang paling sering dikerjakan sesudah
                                                     menelepon. Tanpa tombol ini admin membuka layar
                                                     pendaftaran lalu mengetik ulang nama, nomor, dan
                                                     jumlah peserta yang baru saja ada di layarnya — dan
                                                     nomor WhatsApp yang diketik ulang adalah nomor yang
                                                     bisa salah satu digit, pada satu-satunya keterangan
                                                     yang dipakai menghubungi orangnya. --}}
                                                <button type="button" class="dsb-tabel-btn" style="--c: #2563eb"
                                                    wire:click="daftarkanOrang({{ $baris['id'] }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="daftarkanOrang({{ $baris['id'] }})"
                                                    title="Buka borang pendaftaran yang sudah terisi untuk {{ $baris['nama'] }}">
                                                    <i class="bi bi-clipboard-plus"></i>
                                                    <span class="dt-btn-teks">Daftarkan</span>
                                                </button>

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
                                                    <span class="dt-btn-teks">Keluarkan</span>
                                                </button>
                                            </span>
                                        </td>
                                    </tr>

                                    {{-- ===== Penyunting catatan: BARIS TAMBAHAN, bukan lembar melayang

                                         Lembar popover tertutup sendiri setiap kali Livewire
                                         menggambar ulang, dan yang mengetik kalimat panjang
                                         kehilangannya di tengah jalan. Baris tambahan tetap
                                         terbuka, dan tempatnya tepat di bawah orang yang
                                         dicatat — tidak ada kebingungan catatan ini milik
                                         siapa.

                                         colspan 5: di <768px tabel ini jadi kartu bertumpuk
                                         dan colspan diabaikan sendiri oleh aturan yang
                                         menjadikan tiap td satu baris. --}}
                                    @if ($catatId === (int) $baris['id'])
                                        <tr wire:key="catat-{{ $baris['id'] }}" class="dt-baris-catat">
                                            <td colspan="5" data-judul="Catatan">
                                                <div class="dt-catat-kotak">
                                                    <label class="dsb-label" for="dt-catat-{{ $baris['id'] }}">
                                                        Catatan tentang {{ $baris['nama'] }}
                                                    </label>
                                                    {{-- Isinya DITULIS di dalam elemennya.

                                                         wire:model tanpa .live tidak mengisi textarea dari
                                                         sisi klien: yang tergambar isi elemennya, dan
                                                         elemen kosong tetap kosong walau propertinya
                                                         berisi. Akibatnya membuka catatan yang SUDAH ADA
                                                         memajang kotak kosong, dan menekan simpan di situ
                                                         menghapus catatannya — tanpa satu pun galat.
                                                         Terlihat hanya dengan membuka PNG-nya. --}}
                                                    <textarea id="dt-catat-{{ $baris['id'] }}" rows="2"
                                                        wire:model="catatTeks"
                                                        class="dsb-isian @error('catatTeks') is-galat @enderror"
                                                        placeholder="Yang ia sebutkan di telepon — mis. hanya bisa Februari">{{ $catatTeks }}</textarea>
                                                    @error('catatTeks')
                                                        <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
                                                    @enderror
                                                    <div class="ob-ket">
                                                        <i class="bi bi-search"></i>
                                                        <span>Ikut tercari di kotak pencarian di atas.</span>
                                                    </div>

                                                    <div class="dt-catat-aksi">
                                                        <button type="button" class="dsb-tombol is-utama"
                                                            wire:click="simpanCatatan" wire:loading.attr="disabled"
                                                            wire:target="simpanCatatan">
                                                            <i class="bi bi-check2"></i>
                                                            <span>Simpan catatan</span>
                                                        </button>
                                                        <button type="button" class="dsb-tombol is-lembut"
                                                            wire:click="tutupCatatan">
                                                            <i class="bi bi-x-lg"></i>
                                                            <span>Batal</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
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

        /* DUA baris, bukan tiga.
           Kotak cari sebaris penuh — yang diketik di sana nama orang atau
           sepenggal nomor, dan kotak sempit memotong keduanya di tengah.
           Pil saringan dan kotak trip BERBAGI baris kedua: dipasang
           bertumpuk, pil yang cuma dua butir meninggalkan lubang selebar
           separuh kartu di sebelah kanannya, dan kotak trip turun sendirian
           ke baris ketiga. Terpotret 31 Des 2026 — lubangnya tidak tersentuh
           ketujuh angka karena tidak ada apa pun di sana untuk ditimpa. */
        @container saring-tunggu (min-width: 34rem) {
            .dt-saring > .dsb-medan { flex: 1 1 14rem; }
            .dt-saring > .dsb-medan:first-child { flex: 1 1 100%; }
            .dt-saring > .dt-medan-pil { flex: 2 1 20rem; }

            /* Pilnya MELEBAR mengisi jatahnya. Hanya aman karena jumlahnya
               dua: tujuh pil yang dibagi rata menyisakan ±50px masing-masing
               dan angka di sebelah namanya hilang — padahal angka itu isi
               utamanya. */
            /* Di kartu lebar keduanya dibuat SAMA lebar, bukan sekadar
               mengisi: dua pil yang lebarnya berbeda-beda membuat tepi
               kanannya bergerak tiap kali angkanya berubah dari 9 ke 10. */
            .dt-pil-btn { flex: 1 1 0; justify-content: center; min-width: 0; }
            .dt-pil-btn > span { overflow: hidden; text-overflow: ellipsis; }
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

            /* Dibagi ulang 31 Des 2026 dari potret pemilik proyek.

               Trip 16% = 166px pada kartu 1040px, dan "Open Trip Banyuwangi"
               butuh ±190px — nama tripnya pecah dua baris sementara kolom
               Aksi di ujung menyisakan 60px kosong di belakang tombol
               terakhir. Barisnya jadi setinggi dua baris teks untuk satu
               keterangan yang muat sebaris.

               Yang dikurangi Aksi, bukan Kabar: lima tombol 36px berjarak
               6px butuh 204px, dan 21% sudah 218px. */
            .dt-tabel thead th:nth-child(1) { width: 20%; }
            .dt-tabel thead th:nth-child(2) { width: 22%; }
            .dt-tabel thead th:nth-child(3) { width: 12%; }
            .dt-tabel thead th:nth-child(4) { width: 21%; }
            /* Lima tombol ikon 36px berjarak 6px butuh 204px. Sempat 22% =
               193px, dan yang terpotong tombol TERAKHIR — "Keluarkan" —
               terpangkas pembungkus tabel yang menggulir mendatar sendiri.
               Ketujuh angka melaporkan BERSIH: yang menggulung pembungkusnya,
               bukan halamannya. Terlihat hanya dengan membuka PNG-nya. */
            /* 25%, DIUKUR bukan dikira: tombolnya 34px dengan jarak 6px — lima
               butir butuh 194px — dan selnya memakan 10px padding di tiap
               sisi. Jadi kolomnya harus ≥214px, dan 24% pada tabel 878px di
               1280 cuma 211px. Kurang 3px, dan yang turun ke baris kedua
               sendirian tombol "Keluarkan". */
            .dt-tabel thead th:nth-child(5) { width: 25%; }
        }

        /* Di 992–1199px kolom Menunggu (.k-lebar) disembunyikan .dsb-tabel,
           jadi yang tersisa empat — dan empat kolom harus berjumlah 100
           sendiri. Persen yang sama meninggalkan Aksi 184px pada tabel 700px,
           dan lima tombol 36px berjarak 6px butuh 204px: tombol kelima
           ("Keluarkan") turun ke baris kedua SENDIRIAN, rata kanan di bawah
           tombol keempat. Terpotret 31 Des 2026 — ketujuh angka tetap nol,
           karena membungkus memang bukan cacat bagi alat ukurnya. */
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .dt-tabel thead th:nth-child(1) { width: 26%; }
            .dt-tabel thead th:nth-child(2) { width: 24%; }
            .dt-tabel thead th:nth-child(4) { width: 24%; }
            /* 26%: tabelnya ±897px di ujung sempit pita ini, dan kolom Aksi
               tetap harus memuat 194px tombol + 20px padding sel = 214px. */
            .dt-tabel thead th:nth-child(5) { width: 26%; }
        }

        /* Di 768–991px hanya TIGA kolom yang tergambar — .dsb-tabel
           menyembunyikan .k-sedang dan .k-lebar. Persen yang sama membuat
           kolom Aksi tinggal 22% dari tabel 620px = 136px, dan di lebar itu
           tombol berlabel bertumpuk satu per baris: barisnya setinggi lima
           tombol. */
        @media (min-width: 768px) and (max-width: 991.98px) {
            .dt-tabel thead th:nth-child(1) { width: 34%; }
            .dt-tabel thead th:nth-child(4) { width: 32%; }
            .dt-tabel thead th:nth-child(5) { width: 34%; }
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
            /* 620px, bukan 440: di pita ini tombol aksinya BERLABEL, dan
               kolomnya butuh ruang untuk dua tombol sebaris. */
            .dt-tabel { min-width: 620px; }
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


        /* ===== Pil saringan =====
           Wadahnya mengisi lebar penuh dan MEMBUNGKUS ke baris berikutnya,
           tidak digulir mendatar: pil yang harus dicari dengan menggeser sama
           saja tidak ada.

           Tanpa flex-1: dua pil dibagi 390px masih muat, tetapi aturan yang
           sama dipakai layar lain dengan tujuh pil — dan di sana angkanya,
           yang justru isi utamanya, hilang lebih dulu. */
        .dt-pil { display: flex; flex-wrap: wrap; gap: 8px; }

        /* Pilnya MENGISI baris yang ditempatinya, juga saat membungkus.
           Di 390px keduanya berjumlah 326px pada kartu 326px — pas tidak
           muat, jadi yang kedua turun dan meninggalkan lubang selebar
           separuh kartu di sebelah yang pertama.

           flex: 1 0 auto, BUKAN flex-1 (1 1 0). Yang kedua memangkas lebar
           dasarnya jadi nol: tujuh pil dibagi 390px menyisakan ±50px
           masing-masing dan ANGKA di sebelah namanya hilang — padahal angka
           itu isi utamanya. Yang dipakai di sini cuma TUMBUH, tidak pernah
           menyusut di bawah isinya. */
        .dt-pil-btn { flex: 1 0 auto; }

        /* Pil selebar kartu: angkanya ke tepi kanan, seperti baris daftar.
           Dibiarkan menempel pada namanya, sisa lebarnya menganggur di
           belakang angka dan pilnya terbaca seperti tombol yang kebetulan
           kepanjangan.

           Dibatasi @container max-width, BUKAN ditimpa aturan di blok lebar.
           Blok lebarnya ditulis lebih AWAL di lembar ini (di bagian
           Saringan), jadi aturan tak bersyarat di sini menang di semua
           lebar — angkanya tetap terlempar ke tepi kanan pil 143px dan
           terbaca sebagai milik kotak di sebelahnya. Terpotret sekali. */
        @container saring-tunggu (max-width: 33.99rem) {
            .dt-pil-btn > small { margin-left: auto; }
        }

        .dt-pil-btn {
            display: inline-flex; align-items: center; gap: 7px;
            min-height: 40px; padding: 0 13px;
            border: 1px solid var(--dsb-tepi); border-radius: 999px; cursor: pointer;
            background: #fff; color: #475569;
            font-size: .82rem; font-weight: 600; white-space: nowrap;
        }
        .dt-pil-btn > i.bi { font-size: .95rem; }
        .dt-pil-btn > small {
            padding: 1px 7px; border-radius: 999px;
            background: #f1f5f9; color: #475569;
            font-size: .74rem; font-weight: 700;
        }
        .dt-pil-btn:hover { background: #f8fafc; }

        .dt-pil-btn.aktif {
            border-color: #7c3aed; background: #7c3aed; color: #fff;
        }
        /* Angkanya pada pil aktif WAJIB kontras — putih tembus pandang di atas
           warna pekat menghilang, dan angka itulah isi utamanya. */
        .dt-pil-btn.aktif > small { background: rgba(255, 255, 255, .22); color: #fff; }

        .dt-pil-btn.is-awas.aktif { border-color: #b91c1c; background: #b91c1c; }
        .dt-pil-btn.is-awas:not(.aktif) > i.bi { color: #b91c1c; }


        /* ===== Borang tambah =====
           DUA kolom tepat di ≥768px, bukan "sebanyak yang muat".

           Dengan flex-basis seukuran isinya, empat medan sempit menghasilkan
           baris 3 + 1: medan keempat berdiri sendiri selebar kartu, dan kotak
           angka sepanjang 830px terbaca seperti medan yang salah pasang.
           Dipasang tepat dua, tiap baris selalu penuh. */
        .dt-borang { display: flex; flex-wrap: wrap; gap: 12px; }
        .dt-borang > .dsb-medan { flex: 1 1 100%; min-width: 0; }

        @media (min-width: 768px) {
            .dt-borang > .dsb-medan { flex: 1 1 calc(50% - 6px); }
            /* Kotak pilih yang menentukan ke mana datanya TERSIMPAN tetap
               selebar penuh — salah pilih di sini berarti antrean yang
               menunggu trip yang tidak pernah ia sebut. */
            .dt-borang > .dt-m-lebar { flex: 1 1 100%; }
        }
        .dt-borang-kaki { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }

        /* ===== Nama + nomor antrean ===== */
        .dt-nama { display: flex; align-items: center; gap: 7px; min-width: 0; }
        .dt-nama > .dsb-tabel-judul { min-width: 0; }

        .dt-urut {
            display: inline-flex; align-items: center; justify-content: center;
            flex: 0 0 auto; min-width: 22px; height: 22px; padding: 0 5px;
            border-radius: 7px; background: #ede9fe; color: #5b21b6;
            font-size: .72rem; font-weight: 700; font-variant-numeric: tabular-nums;
        }

        .dt-baris2 { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }

        /* Jumlah peserta: keping tersendiri. Inilah angka yang dibandingkan
           dengan "sisa 2" di lembar penahan kursi, pada setiap penahanan. */
        .dt-orang {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 1px 7px; border-radius: 7px;
            background: #f1f5f9; color: #334155;
            font-size: .74rem; font-weight: 700; white-space: nowrap;
        }
        .dt-orang > i.bi { font-size: .78rem; }

        /* Catatan di baris: dipangkas dua baris, bukan satu — kalimat
           "minta dikabari Februari saja, rombongan kantor" terpotong di kata
           kedua tidak menyampaikan apa pun. */
        .dt-catatan {
            display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2;
            overflow: hidden; margin-top: 4px;
            font-size: .76rem; line-height: 1.35; color: #0f766e;
        }
        .dt-catatan > i.bi { margin-right: 4px; }

        .dt-diminati { margin-top: 2px; font-size: .74rem; color: var(--dsb-redup); }
        .dt-diminati > i.bi { margin-right: 4px; }

        /* Tanggal mutlak di bawah yang nisbi, sedikit lebih redup: yang dibaca
           lebih dulu tetap "6 hari yang lalu". */
        .dt-tanggal { margin-top: 2px; font-size: .72rem; color: var(--dsb-redup); }

        /* ===== Tombol aksi BERLABEL =====

           Ikon tanpa label cuma bisa dibaca dari title, dan title muncul saat
           disorot — hover yang TIDAK ADA di tablet maupun ponsel, tepat di
           tempat salah-tekan paling mungkin. Lencana bookmark tidak
           mengatakan "tahan kursi" kepada siapa pun yang belum pernah
           diberitahu.

           Labelnya tampil sampai 991.98px, dan disembunyikan di atasnya:
           ≥992px tabel ini memajang lima kolom dan pola ikonnya sama dengan
           layar Pendaftaran Trip — satu layar yang memilih bentuk tombol
           sendiri membuat ikon yang sama berarti dua hal di dua layar. */
        .dt-btn-teks { display: none; }

        /* Tombol aksinya MEMBUNGKUS, di lebar berapa pun.
           Tanpa ini, tombol yang tidak muat tidak pindah baris melainkan
           terpangkas diam-diam oleh .dsb-tabel-bungkus — dan yang hilang
           selalu tombol terakhir, yang di sini "Keluarkan". */
        /* Sel aksi MENGISI kolomnya, bukan sekadar seukuran isinya.

           .dsb-tabel-aksi bawaannya `inline-flex`, jadi justify-content tidak
           berpengaruh apa pun: tombolnya menumpuk di tepi KIRI kolom dan
           menyisakan 56px kosong di belakang tombol terakhir — terukur di
           1440. Dibuat flex selebar penuh, tombolnya rapat ke tepi kanan dan
           lubangnya hilang.

           Membungkus juga: tombol yang tidak muat pindah baris, bukan
           terpangkas diam-diam oleh .dsb-tabel-bungkus — dan yang hilang
           selalu tombol terakhir, yang di sini "Keluarkan". */
        .dt-tabel .dsb-tabel-aksi {
            display: flex; width: 100%;
            flex-wrap: wrap; justify-content: flex-end; gap: 6px;
        }

        /* Judul kolomnya ikut ke KANAN, mengikuti tombolnya — hanya di lebar
           tempat tombolnya memang rata kanan. Di ≤991,98px tombolnya berlabel
           dan rata KIRI; judul yang tetap di kanan di situ memberi dua tepi
           berbeda pada kolom yang sama. */
        @media (min-width: 992px) {
            .dt-tabel thead th:nth-child(5) { text-align: right; }
        }

        @media (max-width: 991.98px) {
            .dt-tabel .dsb-tabel-aksi { flex-wrap: wrap; justify-content: flex-start; gap: 6px; }

            /* DUA tombol sebaris, sama lebar.

               Dibiarkan seukuran isinya, lima tombol berlabel membungkus jadi
               1–2–2 dengan tepi kiri yang berbeda di tiap baris — tergambar
               sebagai tumpukan yang tidak disengaja. Lebarnya disamakan supaya
               barisnya rata, dan supaya tombol yang sama ada di tempat yang
               sama pada setiap baris tabel: yang menekan dua puluh kali
               berhenti membaca labelnya dan mulai menghafal letaknya. */
            .dt-tabel .dsb-tabel-btn {
                flex: 0 1 calc(50% - 3px);
                width: auto; padding: 0 10px; gap: 6px;
                justify-content: flex-start;
            }
            .dt-tabel .dt-btn-teks {
                display: inline; font-size: .76rem; font-weight: 600; white-space: nowrap;
            }
        }

        /* ===== Penyunting catatan ===== */
        .dt-baris-catat > td { background: #f8fafc; }
        .dt-catat-kotak { display: flex; flex-direction: column; gap: 0; padding: 4px 0 8px; }
        .dt-catat-aksi { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }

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
