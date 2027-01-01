@section('title')
{{ $peserta['nama'] ?? 'Peserta' }} || Find Your Journey || lemon
@stop

<div>
    {{-- Bahasa rupa yang sama dengan Pendaftaran Trip. Dua layar yang
         dikerjakan orang yang sama dalam satu sesi tidak boleh menuntut
         dipelajari dua kali. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')
    {{-- Gaya pil keterangan/galat di bawah isian. DISERTAKAN di sini,
         dan itu bukan kelengkapan sopan santun: kelas .ob-galat sudah
         dipakai panel catatan, dan tanpa partial ini ia tidak punya
         gaya sama sekali — pesan validasinya tergambar sebagai teks
         hitam kecil yang terbaca seperti keterangan biasa, bukan
         sebagai galat. @once menjaganya tidak tertulis dua kali. --}}
    @include('livewire.pages.admin.orcha.partials.borang-gaya')

    @php
        $rinci = $peserta['jawaban_rinci'] ?? [];
        $kecenderungan = $this->kecenderungan($rinci);
        $wa = $this->tautanWa($peserta['wa'] ?? null);
        $waktu = $peserta['diisi_pada'] ?? $peserta['dibuat_pada'] ?? null;
        $warnaTipe = ['E' => '#0284c7', 'F' => '#d97706', 'K' => '#16a34a', 'T' => '#7c3aed'];
        $adaDominan = $kecenderungan[0]['dominan'] ?? false;
        $rute = $peserta['rute'] ?? [];
        $alternatif = $peserta['alternatif'] ?? [];
        $sudahDihubungi = $peserta['dihubungi_pada'] ?? null;
        $catatan = trim((string) ($peserta['catatan'] ?? ''));
        $voucherSebab = $peserta['voucher_sebab'] ?? null;
        $voucherBerlaku = (bool) ($peserta['voucher_berlaku'] ?? false);
        $paketCocok = $peserta['paket_cocok'] ?? [];
        $pengisianLain = $peserta['pengisian_lain'] ?? [];
        $pesananNya = $peserta['pesanan'] ?? [];

        // ===== Voucher: nilainya dan tenggatnya =====
        // Nol potongan berarti PEMILIK BELUM MENETAPKAN nilainya, bukan
        // potongan nol rupiah — dan kalimat di layar membedakan keduanya.
        $voucherBernilai = (bool) ($peserta['voucher_bernilai'] ?? false);
        $voucherPotongan = (int) ($peserta['voucher_potongan'] ?? 0);
        $voucherSampai = $peserta['voucher_berlaku_sampai'] ?? null;
        $voucherSisa = $peserta['voucher_sisa_hari'] ?? null;

        // ===== Tindak lanjut =====
        $riwayatTl = $peserta['tindak_lanjut'] ?? [];
        $hasilPilihan = $this->hasilPilihan($peserta);
        $hasilKini = $peserta['hasil'] ?? null;
        $hasilLabel = $peserta['hasil_label'] ?? null;
        $hubungiLagi = $peserta['hubungi_lagi_pada'] ?? null;
        $telatHubungi = $hubungiLagi !== null
            && \Carbon\Carbon::parse($hubungiLagi)->startOfDay()->lte(now()->startOfDay());

        // Tautan WhatsApp yang pesannya SUDAH tertulis.
        $waPesan = $this->tautanWaBerpesan($peserta);

        // Rute tanpa pil kembar di ujungnya — lihat ruteRapi().
        $ruteRapi = $this->ruteRapi($rute, $peserta['wilayah'] ?? null);
    @endphp

    <div class="dsb fyj-rinci">
        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        @if (empty($peserta))
            {{-- Dua sebab, satu tampilan — tapi pitanya di atas sudah
                 membedakannya: kalau Orcha yang tidak menyahut, pita kuning
                 menyebutkannya. Tanpa pita, yang berlaku sebab kedua. --}}
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-compass"></i></span>
                            <p class="dsb-kosong-judul">Peserta ini tidak ditemukan</p>
                            <p class="dsb-kosong-ket">
                                Kode <b>{{ $voucher }}</b> tidak ada di data Find Your Journey.
                                Periksa lagi kodenya, atau cari namanya di daftar.
                            </p>
                            <a href="{{ route('admin.orcha.find-your-journey') }}" wire:navigate
                                class="dsb-tombol is-lembut mt-3" style="--ikon: #0284c7">
                                <i class="bi bi-arrow-left"></i><span>Kembali ke daftar</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @else

        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks fyj-kepala">
                {{-- Huruf awal namanya, bukan gambar. Kepala halaman ini dulu
                     mulai langsung dengan nama rata kiri, dan di layar lebar
                     itu berarti satu blok teks yang menggantung sendirian
                     dengan separuh pita kosong di kanannya. Medali ini
                     menjangkarnya, dan bentuknya sama dengan medali di kartu
                     destinasi — satu bahasa rupa, bukan dua. --}}
                <span class="fyj-medali" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) ($peserta['nama'] ?? '')), 0, 1)) ?: '?' }}</span>

                <div class="fyj-kepala-teks">
                <h1 class="dsb-salam">{{ $peserta['nama'] }}</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>Mengisi
                        {{ $waktu
                            ? \Carbon\Carbon::parse($waktu)->locale('id')->translatedFormat('l, d F Y · H:i').' WIB'
                            : 'pada waktu yang tidak tercatat' }}
                    </span>
                    <span class="fyj-lencana-kepala">
                        {{-- Kode voucher diberi wadahnya sendiri. Telanjang di
                             antara lencana berwarna, ia terbaca seperti lencana
                             yang lupa diberi warna — padahal ia bukan status,
                             melainkan nomor yang dibacakan peserta lewat
                             telepon. --}}
                        {{-- Kodenya DISALIN satu ketuk, bukan diketik ulang.

                             Ia dibacakan lewat telepon lalu harus masuk ke
                             borang pendaftaran: satu huruf salah dan
                             potongannya gagal di langkah terakhir, di depan
                             pelanggan yang menunggu. Tombolnya memakai
                             clipboard peramban dengan jalan mundur ke
                             execCommand — halaman admin dibuka juga lewat
                             alamat LAN (http, bukan https), dan di konteks
                             tak aman navigator.clipboard TIDAK ADA. --}}
                        <button type="button" class="orcha-kode fyj-kode fyj-salin"
                            x-data="{ tersalin: false }"
                            x-on:click="
                                const teks = @js($peserta['voucher']);
                                const pulih = () => { tersalin = true; setTimeout(() => tersalin = false, 1600) };
                                if (navigator.clipboard && window.isSecureContext) {
                                    navigator.clipboard.writeText(teks).then(pulih);
                                } else {
                                    const k = document.createElement('textarea');
                                    k.value = teks; k.style.position = 'fixed'; k.style.opacity = '0';
                                    document.body.appendChild(k); k.select();
                                    try { document.execCommand('copy'); pulih(); } finally { k.remove() }
                                }
                            "
                            x-bind:title="tersalin ? 'Tersalin' : 'Salin kode voucher'">
                            <i class="bi" x-bind:class="tersalin ? 'bi-check2' : 'bi-ticket-perforated'"></i>{{ $peserta['voucher'] }}
                        </button>

                        {{-- Keadaan vouchernya, tepat di sebelah kodenya.

                             Kodenya sendiri tidak memberitahu apa pun; yang
                             menentukan percakapan telepon adalah apakah ia
                             MASIH bisa dipakai. Staf yang menyebut "ada
                             potongan untuk Bapak" lalu mendapati kodenya sudah
                             terpakai di pesanan lain sudah menjanjikan sesuatu
                             yang tidak bisa ditepati. --}}
                        @if ($voucherBerlaku)
                            {{-- BERAPA dan SAMPAI KAPAN, bukan cuma "masih bisa
                                 dipakai".

                                 Cacat nyata, dan soal uang: lencana lama tidak
                                 menyebut satu pun dari keduanya, padahal Orcha
                                 sudah menghitung keduanya dan sudah
                                 mengirimkannya ke borang pendaftaran. Staf
                                 menjanjikan "ada potongan untuk Bapak" tanpa
                                 tahu nominalnya belum ditetapkan pemilik
                                 (masih Rp 0), dan tanpa bisa menyebut tenggat
                                 kepada orang yang vouchernya tinggal tiga hari.

                                 Nol DIBEDAKAN dari nol rupiah: selama pemilik
                                 belum menetapkannya, yang disebut kodenya saja
                                 — menjanjikan "potongan Rp 0" lebih buruk
                                 daripada tidak menyebut potongan sama sekali. --}}
                            @if ($voucherBernilai)
                                <span class="dsb-lencana is-hijau">
                                    <i class="bi bi-patch-check"></i>Potongan {{ $this->rupiah($voucherPotongan) }}
                                </span>
                            @else
                                <span class="dsb-lencana is-kuning">
                                    <i class="bi bi-patch-exclamation"></i>Nominal potongannya belum disetel
                                </span>
                            @endif

                            @if ($voucherSampai)
                                {{-- Merah di tujuh hari terakhir. Angkanya
                                     dihitung dari AWAL HARI di sisi Orcha, jadi
                                     voucher yang hari ini masih sah memulangkan
                                     0 — bukan bilangan negatif. --}}
                                <span class="dsb-lencana {{ $voucherSisa !== null && $voucherSisa <= 7 ? 'is-merah' : 'is-abu' }}">
                                    <i class="bi bi-hourglass-split"></i>Berlaku sampai {{ $this->tanggalSaja($voucherSampai) }}@if ($voucherSisa !== null) · {{ $voucherSisa }} hari lagi @endif
                                </span>
                            @endif
                        @elseif ($voucherSebab)
                            <span class="dsb-lencana is-abu"><i class="bi bi-patch-exclamation"></i>{{ $voucherSebab }}</span>
                        @endif

                        {{-- Hasil telepon TERAKHIR, di kepala halaman.

                             Di sini, bukan cuma di kartu tindak lanjut: yang
                             menentukan apakah orang ini pantas ditelepon sama
                             sekali adalah hasil panggilan terakhir, dan itu
                             harus terbaca sebelum tangan bergerak ke tombol
                             WhatsApp yang letaknya persis di sebelahnya. --}}
                        @if ($hasilLabel)
                            @php $rupaHasil = $this->rupaHasil($hasilKini); @endphp
                            <span class="dsb-lencana {{ $rupaHasil['warna'] }}">
                                <i class="bi {{ $rupaHasil['ikon'] }}"></i>{{ $hasilLabel }}
                            </span>
                        @endif

                        @if ($hubungiLagi)
                            <span class="dsb-lencana {{ $telatHubungi ? 'is-merah' : 'is-kuning' }}">
                                <i class="bi bi-calendar-check"></i>{{ $telatHubungi ? 'Mestinya dihubungi' : 'Dihubungi lagi' }} {{ $this->tanggalSaja($hubungiLagi) }}
                            </span>
                        @endif

                        {{-- Sudah jadi pesanan: satu-satunya kabar di halaman
                             ini yang membuat telepon penawaran TIDAK perlu
                             dilakukan sama sekali. --}}
                        @if (($peserta['pesanan_kode'] ?? '') !== '')
                            <span class="dsb-lencana is-ungu"><i class="bi bi-bag-check"></i>Jadi pesanan {{ $peserta['pesanan_kode'] }}</span>
                        @endif

                        @if ($peserta['tipe'] ?? '')
                            <span class="dsb-lencana is-biru"><i class="bi bi-person-badge"></i>{{ $peserta['tipe'] }}</span>
                        @endif

                        {{-- Prospek gathering ditandai di kepala, bukan
                             disembunyikan di salah satu baris data: ia
                             satu-satunya hal di halaman ini yang mengubah
                             siapa yang seharusnya menelepon. --}}
                        @if (($peserta['gathering'] ?? '') === 'Ya, sedang direncanakan')
                            <span class="dsb-lencana is-hijau">
                                <i class="bi bi-building"></i>Gathering kantor sedang direncanakan
                            </span>
                        @endif

                        @if (($peserta['rencana'] ?? '') === '< 3 bulan')
                            <span class="dsb-lencana is-merah"><i class="bi bi-hourglass-split"></i>Mau berangkat &lt; 3 bulan</span>
                        @endif
                    </span>
                </p>
                </div>
            </div>
        </header>

        {{-- ================== BILAH PERBUATAN ==================

             Kartunya SENDIRI, di bawah kepala. Permintaan pemilik proyek
             sesudah memotret kepalanya: "di buat card sendiri saja seperti
             pendaftaran trip".

             Kelasnya BERSAMA (.orcha-bilah), bukan bentuk yang dikarang di
             berkas ini: Detail Pendaftaran Trip, Detail Sewa, Pembagian, dan
             Detail Pesan sudah memakainya. Empat layar yang menggambar kotak
             yang sama dengan empat salinan CSS pasti berbeda rupa pada hari
             salah satunya disentuh — dan aturan "empat tombol: dua-dua,
             tidak pernah tiga lalu satu" yang sudah diukur di Detail Sewa
             berlaku di sini tanpa satu baris pun ditulis ulang.

             Bentuknya BILAH, bukan kartu berjudul: padding rendah, tanpa
             kepala, isinya perbuatan saja. Kartu berjudul memberi sederet
             tombol bobot yang sama dengan kartu yang berisi angka.

             Keberatan yang dulu dipakai untuk menaruhnya di kepala —
             "separuh kanan kepala jadi menganga" — tidak berlaku di layar
             ini: yang mengisi sisi kanan kepala di sini deret lencana
             (voucher, nominal, tenggat, hasil telepon terakhir, janji
             menelepon, tipe), dan deret itu justru SELAMA INI terdesak ke
             lajur sempit oleh tombol-tombol ini. --}}
        <div class="dsb-kartu orcha-bilah fyj-bilah">
            <div class="orcha-bilah-isi">
                <a href="{{ route('admin.orcha.find-your-journey') }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                    <i class="bi bi-arrow-left"></i><span class="fyj-kata-lebar">Daftar peserta</span><span class="fyj-kata-sempit">Kembali</span>
                </a>

                {{-- Tautan WhatsApp, bukan nomor yang harus disalin sendiri.
                     Inilah satu-satunya perbuatan yang benar-benar dilakukan
                     orang sesudah membuka halaman ini. Hilang kalau nomornya
                     kosong — tombol yang membuka percakapan ke nomor hampa
                     membuat staf mengira pesannya terkirim. --}}
                {{-- Pesannya SUDAH tertulis.

                     Tombol ini dulu membuka percakapan kosong, dan layar ini
                     tahu nama orangnya, kode vouchernya, destinasi impiannya,
                     dan nominal potongannya — lalu staf mengetik ulang
                     semuanya, tiap kali, pada perbuatan yang PALING SERING
                     dilakukan sesudah membuka halaman ini.

                     Tetap bisa disunting sebelum dikirim: wa.me menaruh teksnya
                     di kotak ketik, bukan mengirimkannya. --}}
                @if ($waPesan !== '')
                    <a href="{{ $waPesan }}" target="_blank" rel="noopener"
                        class="dsb-tombol is-lembut" style="--ikon: #16a34a"
                        title="Buka WhatsApp ke {{ $peserta['nama'] }} dengan pesan pembuka yang sudah tertulis">
                        <i class="bi bi-whatsapp"></i><span class="fyj-kata-lebar">Chat WhatsApp</span><span class="fyj-kata-sempit">WhatsApp</span>
                    </a>
                @endif

                {{-- Lembar telepon yang bisa dicetak.

                     Untuk pameran dengan puluhan prospek, staf yang menelepon
                     bergantian memegang layar — dan layar yang dipegang
                     bergantian berarti satu orang menelepon dan yang lain
                     menunggu. Gaya cetaknya menyembunyikan bilah samping,
                     tombol, dan panel ketik; yang tersisa bahan bicaranya. --}}
                <button type="button" class="dsb-tombol is-lembut fyj-cetak" style="--ikon: #475569"
                    x-on:click="window.print()"
                    title="Cetak lembar telepon: jawaban kuis, destinasi, dan paket yang cocok">
                    <i class="bi bi-printer"></i><span class="fyj-kata-penuh">Cetak lembar telepon</span><span class="fyj-kata-potong">Cetak lembar</span><span class="fyj-kata-sempit">Cetak</span>
                </button>

                {{-- Satu tindakan utama di layar ini, dan inilah dia:
                     mendaftarkan orangnya. Letaknya di sini, bukan di baris
                     daftar peserta — terukur: empat tombol ikon 34px berjarak
                     6px butuh 174px dengan padding sel, sementara kolom aksi
                     cuma kebagian +-140px pada layar 1280 bersidebar. Dan
                     tempatnya memang di sini: mendaftarkan orang dilakukan
                     SESUDAH melihat paket mana yang cocok dengan jawabannya,
                     dan paket itu cuma ada di halaman ini. --}}
                <button type="button" wire:click="daftarkanOrang" wire:loading.attr="disabled"
                    class="dsb-tombol is-utama" style="--ikon: #ffffff"
                    title="Buka borang pendaftaran dengan nama, nomor, dan vouchernya sudah terisi">
                    <i class="bi bi-person-plus"></i><span class="fyj-kata-penuh">Daftarkan jadi pesanan</span><span class="fyj-kata-potong">Jadikan pesanan</span><span class="fyj-kata-sempit">Daftarkan</span>
                </button>
            </div>
        </div>

        {{-- ================== DUA TUMPUKAN, BUKAN DUA BARIS ==================

             Dulu ini dua baris grid terpisah: Jawaban+Condong, lalu
             Destinasi+Data. Karena tiap baris setinggi kartu TERTINGGI di
             dalamnya, yang pendek meninggalkan lubang — terukur di 1280:
             172px menganggur di kanan baris pertama, 214px di kiri baris
             kedua.

             Sekarang satu grid dengan DUA TUMPUKAN yang mengalir sendiri.
             Pembagiannya dipilih dari tinggi yang DIUKUR, bukan dikira-kira:
             Jawaban 437 + Destinasi 161 = 614 di kiri, Condong 265 + Data
             375 = 656 di kanan. Selisihnya 42px, dan tidak ada lubang.

             Isinya juga berpasangan menurut arti, bukan cuma menurut tinggi:
             kiri apa yang DIHASILKAN kuis (jawaban lalu destinasinya), kanan
             bagaimana membacanya dan siapa orangnya. --}}
        <div class="fyj-susun dsb-bagian">
            <div class="fyj-kolom">
                <article class="dsb-kartu">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-ui-checks"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Jawaban kuisnya</h2>
                                <span class="dsb-kartu-sub">Bahan pembuka saat meneleponnya</span>
                            </span>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        @if ($rinci === [])
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-question-circle"></i></span>
                                <p class="dsb-kosong-judul">Jawabannya tidak tercatat</p>
                                <p class="dsb-kosong-ket">
                                    Peserta ini mengisi borangnya tanpa menyelesaikan kuis,
                                    atau datanya masuk sebelum jawaban kuis ikut disimpan.
                                </p>
                            </div>
                        @else
                            <ol class="fyj-tanya">
                                @foreach ($rinci as $baris)
                                    <li class="fyj-tanya-baris" style="--c: {{ $warnaTipe[$baris['tipe']] ?? '#64748b' }}">
                                        <span class="fyj-tanya-nomor">{{ $baris['nomor'] }}</span>
                                        <span class="fyj-tanya-teks">
                                            {{-- Pertanyaan yang sudah tidak ada lagi di kuis
                                                 tetap ditampilkan barisnya. Dibuang, peserta
                                                 itu kehilangan jejak bahwa ia pernah
                                                 menjawabnya, dan jumlah jawaban di layar
                                                 diam-diam berbeda dari yang tersimpan. --}}
                                            <span class="fyj-tanya-judul">
                                                {{ $baris['pertanyaan'] ?? 'Pertanyaan ini sudah tidak ada di kuis' }}
                                            </span>
                                            <span class="fyj-tanya-jawab">
                                                {{ $baris['jawaban'] ?? '—' }}
                                            </span>
                                        </span>
                                        @if ($baris['tipe_nama'])
                                            <span class="dsb-lencana fyj-tipe" style="--c: {{ $warnaTipe[$baris['tipe']] ?? '#64748b' }}">
                                                {{ $baris['tipe_nama'] }}
                                            </span>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                </article>
                {{-- ===== KECENDERUNGAN — di tumpukan KIRI =====

                     Pindah ke sini dari tumpukan kanan. Topiknya memang di
                     sini: ia menafsirkan JAWABAN KUIS, yang kartunya persis
                     di atasnya. Alasan tingginya ada di catatan keseimbangan
                     di .fyj-susun.

                     Berguna justru ketika hasilnya TIDAK bulat: peserta yang
                     3 jawabannya Penjelajah dan 2 Penjaga Kenangan tetap
                     diberi label "The Explorer" di layar hasil, padahal
                     separuh jawabannya mengarah ke trip keluarga — dan itu
                     persis yang perlu diketahui orang yang menawarinya
                     paket. --}}
                @if ($kecenderungan !== [])
                    <article class="dsb-kartu">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-bar-chart-steps"></i></span>
                                <span>
                                    <h2 class="dsb-kartu-judul">Condongnya ke mana</h2>
                                    <span class="dsb-kartu-sub">Label di layar hasil cuma yang terbanyak</span>
                                </span>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            @foreach ($kecenderungan as $c)
                                <div class="fyj-condong{{ $c['dominan'] ? ' is-dominan' : '' }}"
                                    style="--c: {{ $warnaTipe[$c['tipe']] ?? '#64748b' }}">
                                    <div class="fyj-condong-kepala">
                                        <span class="fyj-condong-nama">
                                            {{ $c['nama'] }}
                                            {{-- Ditandai yang mana yang jadi label di layar hasil.
                                                 Tanpa penanda, staf membaca bar teratas sebagai
                                                 "ini tipenya" — padahal pada hasil seri tidak ada
                                                 yang teratas, dan lencana biru di kepala halaman
                                                 menyebut tipe yang lain. --}}
                                            @if ($c['dominan'])
                                                <span class="fyj-condong-tanda">
                                                    <i class="bi bi-check-circle-fill"></i>dipakai di hasilnya
                                                </span>
                                            @endif
                                        </span>
                                        <span class="fyj-condong-angka">{{ $c['jumlah'] }} jawaban · {{ $c['persen'] }}%</span>
                                    </div>
                                    <div class="fyj-bar"><span style="width: {{ $c['persen'] }}%"></span></div>
                                </div>
                            @endforeach

                            @unless ($adaDominan)
                                {{-- Seri. Disebutkan, bukan didiamkan: kalau tidak,
                                     bar yang kebetulan di atas terbaca sebagai pemenang. --}}
                                <p class="fyj-condong-seri">
                                    <i class="bi bi-info-circle"></i>
                                    Jawabannya terbagi rata — tidak ada tipe yang menonjol.
                                    Layar hasil tetap memberinya satu label, jadi jangan dibaca
                                    sebagai satu-satunya minatnya.
                                </p>
                            @endunless
                        </div>
                    </article>
                @endif

                <article class="dsb-kartu">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0f766e"><i class="bi bi-geo-alt"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Destinasi dari kuisnya</h2>
                                <span class="dsb-kartu-sub">Disusun halaman kuis dari jawabannya</span>
                            </span>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        @if (($peserta['wilayah'] ?? '') === '')
                            {{-- Kosong SAH, bukan galat: peserta lama mengisi
                                 sebelum pertanyaan ini ada. Disebutkan sebabnya,
                                 kalau tidak staf mengira datanya gagal dimuat. --}}
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-signpost"></i></span>
                                <p class="dsb-kosong-judul">Belum ada destinasi</p>
                                <p class="dsb-kosong-ket">
                                    Peserta ini mengisi sebelum halaman kuis mulai menyusun destinasi.
                                </p>
                            </div>
                        @else
                            {{-- Peniti besar di kiri, bukan nama yang berdiri
                                 sendirian. Tanpa ia, isi kartu ini cuma dua
                                 baris teks rata kiri dengan dua pertiga lebar
                                 kartu kosong di kanannya — dan nama destinasi,
                                 satu-satunya hal yang dicari orang saat membuka
                                 halaman ini, tidak punya apa pun yang
                                 menunjuknya. --}}
                            <div class="fyj-dest">
                                <span class="fyj-dest-peniti"><i class="bi bi-geo-alt-fill"></i></span>
                                <div class="fyj-dest-teks">
                                    <p class="fyj-wilayah">{{ $peserta['wilayah'] }}</p>
                                    @if (($peserta['tempat'] ?? '') !== '')
                                        <p class="fyj-tempat"><i class="bi bi-flag-fill"></i>Mau mulai dari <b>{{ $peserta['tempat'] }}</b></p>
                                    @else
                                        <p class="fyj-tempat is-samar"><i class="bi bi-dash-circle"></i>Tempat pertamanya belum sempat dipilih</p>
                                    @endif
                                </div>
                            </div>
                        @endif

                        {{-- ===== DUA ALTERNATIF =====
                             Ditaruh tepat di bawah destinasinya, karena ia
                             dibaca di saat yang sama: begitu tawaran pertama
                             ditolak di telepon, inilah gantinya. Dan tidak
                             dikarang staf sendiri — halaman kuis sudah
                             menyaringnya ke katalog Orcha dan ke waktu yang
                             dipunya peserta, dengan aturan penilaian yang
                             sama persis dengan destinasi akhirnya. --}}
                        @if ($alternatif !== [])
                            <div class="fyj-alt">
                                <p class="fyj-alt-judul"><i class="bi bi-arrow-left-right"></i>Kalau bukan ke sana</p>
                                <div class="dsb-chip-deret">
                                    @foreach ($alternatif as $a)
                                        <span class="dsb-chip"><i class="bi bi-geo-alt"></i>{{ $a }}</span>
                                    @endforeach
                                </div>
                                <p class="fyj-alt-ket">Sudah disaring ke katalog Orcha dan ke waktu yang ia punya — langsung bisa ditawarkan.</p>
                            </div>
                        @endif
                    </div>
                </article>


            </div>

            <div class="fyj-kolom">
                {{-- ===== TINDAK LANJUT — paling atas di tumpukan kanan =====

                     Dulu halaman ini murni membaca, dan akibatnya terukur di
                     data nyata: 78 peserta, nol tanda "sudah dihubungi", dan
                     tidak ada satu pun tempat untuk menuliskannya. Jadi orang
                     yang sama ditelepon berkali-kali oleh staf yang berbeda
                     sementara yang lain tidak pernah ditelepon sama sekali —
                     dan tidak ada yang bisa membuktikan yang mana.

                     Di PUNCAK tumpukan kanan, bukan di bawah: inilah satu-satunya
                     kartu yang menjawab "apa yang harus saya lakukan sekarang",
                     dan kartu yang menjawab itu tidak boleh berada di bawah
                     garis lipat. --}}
                <article class="dsb-kartu fyj-lanjut-kartu">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0f766e"><i class="bi bi-telephone-outbound"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Tindak lanjut</h2>
                                <span class="dsb-kartu-sub">Satu-satunya bagian halaman ini yang kami tulis sendiri</span>
                            </span>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        <p class="fyj-lanjut-status {{ $sudahDihubungi ? 'is-sudah' : 'is-belum' }}">
                            <i class="bi {{ $sudahDihubungi ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' }}"></i>
                            <span>
                                @if ($sudahDihubungi)
                                    Sudah dihubungi {{ $this->tanggalTerbaca($sudahDihubungi) }}@if (($peserta['dihubungi_oleh'] ?? '') !== '') oleh <b>{{ $peserta['dihubungi_oleh'] }}</b>@endif.
                                @else
                                    Belum dihubungi siapa pun. Tandai sesudah menelepon, supaya staf lain tidak menelepon orang yang sama.
                                @endif
                            </span>
                        </p>

                        <div class="fyj-lanjut-aksi">
                            {{-- Tindakan utama kartu ini BERGANTI.

                                 "Tandai sudah dihubungi" dulu tombol utamanya,
                                 dan itu benar selama yang bisa dicatat cuma
                                 sudah/belum. Sekarang yang dicatat PANGGILAN:
                                 hasilnya, janji menelepon lagi, dan catatan
                                 panggilan itu sendiri — dan mencatat panggilan
                                 ikut menandai "sudah dihubungi" sekaligus.
                                 Saklar lamanya tetap ada untuk yang sekadar
                                 ingin menandai tanpa bercerita, tapi ia bukan
                                 lagi tindakan utamanya. --}}
                            @unless ($tlBuka)
                                <button type="button" wire:click="bukaTindakLanjut" wire:loading.attr="disabled"
                                    class="dsb-tombol is-utama" style="--ikon: #ffffff">
                                    <i class="bi bi-telephone-plus"></i><span>Catat panggilan</span>
                                </button>
                            @endunless

                            @if ($sudahDihubungi)
                                <button type="button" wire:click="tandaiDihubungi(false)" wire:loading.attr="disabled"
                                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                    <i class="bi bi-arrow-counterclockwise"></i><span>Lepas tanda</span>
                                </button>
                            @else
                                <button type="button" wire:click="tandaiDihubungi(true)" wire:loading.attr="disabled"
                                    class="dsb-tombol is-lembut" style="--ikon: #16a34a">
                                    <i class="bi bi-check2-circle"></i><span>Tandai saja</span>
                                </button>
                            @endif

                            @unless ($catatBuka)
                                <button type="button" wire:click="bukaCatatan(@js($catatan))"
                                    class="dsb-tombol is-lembut" style="--ikon: #d97706">
                                    <i class="bi bi-pencil-square"></i><span>{{ $catatan !== '' ? 'Ubah catatan' : 'Tulis catatan' }}</span>
                                </button>
                            @endunless
                        </div>

                        @if ($catatBuka)
                            {{-- Panel ketik dibuka DI TEMPAT, bukan di dialog.
                                 Catatan telepon ditulis sambil membaca jawaban
                                 kuisnya yang ada di kartu sebelah; dialog yang
                                 menutupi halaman memaksa orang menutupnya dulu
                                 untuk membaca, lalu mengetik dari ingatan. --}}
                            <div class="fyj-catat">
                                <label class="dsb-label" for="fyj-catat-teks">Catatan telepon</label>
                                <textarea id="fyj-catat-teks" class="dsb-isian" rows="4" maxlength="2000"
                                    wire:model="catatTeks"
                                    placeholder="Mis. minta ditelepon lagi lewat tanggal 10, anggarannya sekitar Rp 2 juta per orang">{{ $catatTeks }}</textarea>
                                <span class="ob-ket"><i class="bi bi-info-circle"></i><span>Terbaca juga di daftar peserta, dan ikut terbawa ke berkas CSV.</span></span>
                                @error('catatTeks')
                                    <span class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></span>
                                @enderror

                                <div class="fyj-catat-aksi">
                                    <button type="button" wire:click="simpanCatatan" wire:loading.attr="disabled"
                                        class="dsb-tombol is-utama" style="--ikon: #ffffff">
                                        <i class="bi bi-check2"></i><span>Simpan catatan</span>
                                    </button>
                                    <button type="button" wire:click="tutupCatatan"
                                        class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                        <i class="bi bi-x-lg"></i><span>Batal</span>
                                    </button>
                                </div>
                            </div>
                        @elseif ($catatan !== '')
                            <blockquote class="fyj-catatan">{{ $catatan }}</blockquote>
                        @else
                            <p class="fyj-lanjut-hampa"><i class="bi bi-journal-text"></i>Belum ada catatan telepon.</p>
                        @endif

                        {{-- ===== CATAT SATU PANGGILAN =====

                             Di TEMPAT, bukan di dialog, dengan alasan yang sama
                             seperti panel catatan di atasnya: hasil telepon
                             ditulis sambil membaca jawaban kuisnya yang ada di
                             kartu sebelah.

                             Bedanya dengan panel catatan — dan keduanya memang
                             tetap ada: catatan peserta adalah apa yang perlu
                             diketahui siapa pun yang membuka layar ini nanti,
                             sedangkan ini adalah apa yang terjadi pada SATU
                             panggilan. Menggabungkannya berarti panggilan kedua
                             menimpa yang pertama — persis cacat yang putaran
                             ini hentikan. --}}
                        @if ($tlBuka)
                            {{-- TANPA Alpine, dan itu bukan kesederhanaan yang
                                 dicari-cari: pemilihnya sudah wire:model.live,
                                 jadi servernya memang menggambar ulang kartu ini
                                 tiap pilihan berganti — menambah salinan keadaan
                                 di Alpine berarti dua sumber kebenaran untuk
                                 satu kotak pilih.

                                 @entangle sempat dipakai di sini dan DITARIK
                                 kembali: ia menuliskan id komponennya ke dalam
                                 markah, jadi kartu yang dipotong ke tangkapan
                                 pratinjau memanggil Livewire.find() atas id yang
                                 tidak ada di halaman itu — tiga kekecualian tak
                                 tertangkap, dan alat ukurnya menandai seluruh
                                 tangkapannya TIDAK SAH. --}}
                            <div class="fyj-catat fyj-tl-borang">
                                <label class="dsb-label" for="fyj-tl-hasil">
                                    Hasil teleponnya <span class="dsb-wajib">*</span>
                                </label>
                                <select id="fyj-tl-hasil" class="dsb-isian" wire:model.live="tlHasil">
                                    {{-- Penampungnya ikut ber-@selected, bukan
                                         karena kerapian: SelectCariOrchaTest
                                         menuntut TIAP pilihan membawa
                                         penandanya sendiri, dan tuntutan itu
                                         lahir dari cacat nyata — kategori
                                         transportasi yang tergambar
                                         "Tiket & Retribusi" lalu berubah
                                         diam-diam begitu Simpan ditekan.

                                         Kata kunci markahnya sengaja TIDAK
                                         ditulis utuh di komentar ini: penjaga
                                         itu menghitung kemunculannya dengan
                                         substr_count, jadi prosa yang
                                         menyebutnya ikut terhitung dan
                                         ujinya merah oleh penjelasannya
                                         sendiri. Sudah terjadi, di sini. --}}
                                    <option value="" @selected($tlHasil === '')>Pilih hasilnya…</option>
                                    {{-- @selected WAJIB, dan ketahuannya dari
                                         potret.

                                         Livewire TIDAK menuliskan atribut
                                         selected dari propertinya saat menggambar
                                         di server; ia menyetel nilainya lewat JS
                                         sesudah halaman hidup. Jadi tiap
                                         penggambaran ulang dari server
                                         mengirimkan kotak pilih yang kembali ke
                                         pilihan pertama — dan pilihan pertama di
                                         sini "Pilih hasilnya…". Gejalanya
                                         menyesatkan: medan tanggal MUNCUL (server
                                         tahu hasilnya) sementara kotak pilihnya
                                         tampak kosong, jadi yang terbaca "borang
                                         ini rusak". --}}
                                    @foreach ($hasilPilihan as $kunci => $pilih)
                                        <option value="{{ $kunci }}" @selected($tlHasil === $kunci)>{{ $pilih['label'] }}</option>
                                    @endforeach
                                </select>
                                <span class="ob-ket"><i class="bi bi-info-circle"></i><span>Yang sudah menolak atau nomornya salah dikeluarkan dari daftar telepon — tidak akan ditelepon lagi oleh staf lain.</span></span>
                                @error('tlHasil')
                                    <span class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></span>
                                @enderror

                                {{-- Tanggalnya MUNCUL saat syaratnya aktif, dan
                                     yang tahu syaratnya servernya, bukan Alpine. --}}
                                {{-- Bintangnya ikut muncul bersamanya, dan
                                     bintangnya ikut muncul bersamanya. Bintang
                                     pada medan yang sebenarnya boleh kosong
                                     membuat orang berhenti memercayai bintang
                                     berikutnya — dan yang berikutnya itu medan
                                     hasil di atas. --}}
                                @if ($tlHasil === 'minta_dihubungi_lagi')
                                    <div class="fyj-tl-tanggal">
                                        <label class="dsb-label" for="fyj-tl-lagi">
                                            Hubungi lagi tanggal <span class="dsb-wajib">*</span>
                                        </label>
                                        {{-- value= ikut, alasannya sama dengan
                                             @selected di atas: tanpa itu saran
                                             tanggal yang disetel bukaTindakLanjut()
                                             tidak pernah terlihat, dan kotak
                                             tanggal kosong di layar yang dipakai
                                             sambil menelepon adalah kotak yang
                                             dilewati. --}}
                                        <input id="fyj-tl-lagi" type="date" class="dsb-isian"
                                            wire:model="tlTanggal" value="{{ $tlTanggal }}">
                                        <span class="ob-ket"><i class="bi bi-calendar-event"></i><span>Muncul di daftar peserta pada harinya. Tanpa tanggal, janji "telepon saya lagi" tidak pernah muncul lagi di mana pun.</span></span>
                                        @error('tlTanggal')
                                            <span class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></span>
                                        @enderror
                                    </div>
                                @endif

                                <label class="dsb-label" for="fyj-tl-catatan">Catatan panggilan ini</label>
                                <textarea id="fyj-tl-catatan" class="dsb-isian" rows="3" maxlength="2000"
                                    wire:model="tlCatatan"
                                    placeholder="Mis. anggarannya sekitar Rp 2 juta/orang, berangkat ber-4 sesudah lebaran">{{ $tlCatatan }}</textarea>
                                <span class="ob-ket"><i class="bi bi-clock-history"></i><span>Disimpan sebagai riwayat — tidak menimpa catatan panggilan sebelumnya.</span></span>
                                @error('tlCatatan')
                                    <span class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></span>
                                @enderror

                                <div class="fyj-catat-aksi">
                                    <button type="button" wire:click="simpanTindakLanjut" wire:loading.attr="disabled"
                                        class="dsb-tombol is-utama" style="--ikon: #ffffff">
                                        <i class="bi bi-check2"></i><span>Simpan panggilan</span>
                                    </button>
                                    <button type="button" wire:click="tutupTindakLanjut"
                                        class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                        <i class="bi bi-x-lg"></i><span>Batal</span>
                                    </button>
                                </div>
                            </div>
                        @endif

                        {{-- ===== RIWAYAT PANGGILAN =====

                             "Sudah tiga kali tidak diangkat" adalah keterangan
                             yang MENGUBAH KEPUTUSAN — berhenti menelepon, ganti
                             nomor, kirim WhatsApp saja — dan keterangan itu
                             hanya ada kalau ketiganya masih tersimpan.

                             Terbaru lebih dulu; urutannya ditetapkan di relasi
                             sisi Orcha, bukan di sini. --}}
                        @if ($riwayatTl !== [])
                            <h3 class="fyj-jejak-judul"><i class="bi bi-telephone-outbound"></i>Riwayat panggilan ({{ count($riwayatTl) }})</h3>
                            <ul class="fyj-tl-riwayat">
                                @foreach ($riwayatTl as $tl)
                                    @php $rupa = $this->rupaHasil($tl['hasil'] ?? null); @endphp
                                    {{-- Lencana DI ATAS catatannya, bukan di
                                         sebelahnya.

                                         Bentuk pertama menaruh keduanya
                                         berdampingan, dan ketujuh angka
                                         melaporkan BERSIH — tidak ada yang
                                         tertimpa, tidak ada yang kosong. PNG-nya
                                         yang menunjukkan cacatnya: lencana
                                         "Minta dihubungi lagi" 175px di kartu
                                         selebar 310px menyisakan 135px untuk
                                         catatannya, dan satu kalimat pecah jadi
                                         sebelas baris selebar tiga kata.

                                         Kartu ini memang SELALU di lajur sempit
                                         (5 dari 12 petak), jadi tidak ada lebar
                                         di mana bentuk berdampingan itu muat. --}}
                                    <li class="fyj-tl-baris">
                                        <span class="fyj-tl-kepala">
                                            <span class="dsb-lencana {{ $rupa['warna'] }}">
                                                <i class="bi {{ $rupa['ikon'] }}"></i>{{ $tl['hasil_label'] ?? 'Tidak tercatat' }}
                                            </span>
                                            <span class="fyj-tl-waktu">
                                                {{ $this->tanggalTerbaca($tl['pada'] ?? null) }}@if (($tl['oleh'] ?? '') !== '') · {{ $tl['oleh'] }}@endif
                                            </span>
                                        </span>

                                        @if (($tl['hubungi_lagi_pada'] ?? null))
                                            <span class="fyj-tl-janji"><i class="bi bi-calendar-check"></i>Dijanjikan dihubungi lagi {{ $this->tanggalSaja($tl['hubungi_lagi_pada']) }}</span>
                                        @endif
                                        @if (trim((string) ($tl['catatan'] ?? '')) !== '')
                                            <span class="fyj-tl-catatan">{{ $tl['catatan'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </article>

                {{-- ===== JEJAK ORANG INI — di tumpukan KANAN =====

                     Pindah ke sini dari tumpukan kiri; alasannya diukur, ada
                     di catatan keseimbangan di .fyj-susun.

                     Dua daftar pendek yang mengubah seluruh nada telepon:
                     "orang ini sudah pernah berangkat dengan kami atau belum"
                     adalah pertanyaan pertama yang mestinya dijawab sebelum
                     menelepon, dan dulu jawabannya cuma ada di layar
                     pendaftaran yang harus dicari sendiri dengan mengetik
                     ulang nomornya. --}}
                @if ($pengisianLain !== [] || $pesananNya !== [])
                    <article class="dsb-kartu">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #475569"><i class="bi bi-clock-history"></i></span>
                                <span>
                                    <h2 class="dsb-kartu-judul">Jejak nomor ini</h2>
                                    <span class="dsb-kartu-sub">Dicocokkan dari nomor WhatsApp-nya, bukan dari namanya</span>
                                </span>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            @if ($pesananNya !== [])
                                <h3 class="fyj-jejak-judul"><i class="bi bi-bag-check"></i>Pernah memesan</h3>
                                <ul class="fyj-jejak">
                                    @foreach ($pesananNya as $p)
                                        <li class="fyj-jejak-butir">
                                            <a href="{{ route('admin.orcha.pendaftaran') }}?cari={{ urlencode($p['kode'] ?? '') }}" wire:navigate
                                                class="orcha-kode fyj-jejak-kode">{{ $p['kode'] ?? '—' }}</a>
                                            <span class="fyj-jejak-teks">
                                                <span class="fyj-jejak-nama">{{ ($p['paket'] ?? '') !== '' ? $p['paket'] : 'Paketnya tidak tercatat' }}</span>
                                                <span class="fyj-jejak-ket">
                                                    {{ ($p['berangkat'] ?? null) ? 'Berangkat '.$this->tanggalSaja($p['berangkat']) : 'Tanggal berangkatnya belum ada' }}
                                                    · {{ ($p['status'] ?? '') !== '' ? $p['status'] : 'status tidak tercatat' }}
                                                </span>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            @if ($pengisianLain !== [])
                                <h3 class="fyj-jejak-judul"><i class="bi bi-arrow-repeat"></i>Pernah mengisi kuisnya lagi</h3>
                                <ul class="fyj-jejak">
                                    @foreach ($pengisianLain as $lain)
                                        <li class="fyj-jejak-butir">
                                            <a href="{{ route('admin.orcha.find-your-journey.detail', ['voucher' => $lain['voucher'] ?? '']) }}" wire:navigate
                                                class="orcha-kode fyj-jejak-kode">{{ $lain['voucher'] ?? '—' }}</a>
                                            <span class="fyj-jejak-teks">
                                                <span class="fyj-jejak-nama">{{ ($lain['tipe'] ?? '') !== '' ? $lain['tipe'] : 'Tipenya tidak tercatat' }}</span>
                                                <span class="fyj-jejak-ket">
                                                    {{ ($lain['wilayah'] ?? '') !== '' ? 'Maunya ke '.$lain['wilayah'] : 'Wilayahnya belum diisi' }}
                                                    · diisi {{ $this->tanggalSaja($lain['diisi_pada'] ?? null) }}
                                                </span>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </article>
                @endif

                <article class="dsb-kartu">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #d97706"><i class="bi bi-person-lines-fill"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Data yang diisinya</h2>
                                <span class="dsb-kartu-sub">Apa adanya — layar ini tidak mengubah apa pun</span>
                            </span>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        <div class="dsb-data">
                            {{-- '—' untuk yang kosong, bukan baris yang dihilangkan:
                                 baris yang hilang terbaca sebagai data yang gagal
                                 dimuat, dan staf mencarinya lagi di tempat lain. --}}

                            {{-- Nomornya punya barisnya sendiri karena ia satu-satunya
                                 yang BISA DISALIN. Ia diketik ulang ke borang
                                 pendaftaran dan ke WhatsApp di ponsel yang lain;
                                 satu angka salah berarti menelepon orang asing. --}}
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label"><i class="bi bi-whatsapp me-1"></i>WhatsApp</span>
                                <span class="dsb-data-nilai">
                                    @if (($peserta['wa'] ?? '') !== '')
                                        <button type="button" class="fyj-salin-teks"
                                            x-data="{ tersalin: false }"
                                            x-on:click="
                                                const teks = @js($peserta['wa']);
                                                const pulih = () => { tersalin = true; setTimeout(() => tersalin = false, 1600) };
                                                if (navigator.clipboard && window.isSecureContext) {
                                                    navigator.clipboard.writeText(teks).then(pulih);
                                                } else {
                                                    const k = document.createElement('textarea');
                                                    k.value = teks; k.style.position = 'fixed'; k.style.opacity = '0';
                                                    document.body.appendChild(k); k.select();
                                                    try { document.execCommand('copy'); pulih(); } finally { k.remove() }
                                                }
                                            "
                                            x-bind:title="tersalin ? 'Tersalin' : 'Salin nomor'">
                                            <span>{{ $peserta['wa'] }}</span>
                                            <i class="bi" x-bind:class="tersalin ? 'bi-check2' : 'bi-clipboard'"></i>
                                        </button>
                                    @else
                                        —
                                    @endif
                                </span>
                            </div>

                            @foreach ([
                                ['Email', $peserta['email'] ?? '', 'bi-envelope'],
                                ['Instansi', $peserta['instansi'] ?? '', 'bi-building'],
                                ['Jabatan', $peserta['jabatan'] ?? '', 'bi-briefcase'],
                                ['Rencana trip', $peserta['rencana'] ?? '', 'bi-calendar-event'],
                                ['Gathering kantor', $peserta['gathering'] ?? '', 'bi-people'],
                            ] as [$label, $nilai, $ikon])
                                <div class="dsb-data-baris">
                                    <span class="dsb-data-label"><i class="bi {{ $ikon }} me-1"></i>{{ $label }}</span>
                                    <span class="dsb-data-nilai">{{ $nilai !== '' ? $nilai : '—' }}</span>
                                </div>
                            @endforeach

                            <div class="dsb-data-baris">
                                <span class="dsb-data-label"><i class="bi bi-bookmark-star me-1"></i>Minat</span>
                                <span class="dsb-data-nilai">
                                    @forelse ($peserta['minat'] ?? [] as $minat)
                                        <span class="dsb-chip">{{ $minat }}</span>
                                    @empty
                                        —
                                    @endforelse
                                </span>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </div>

        {{-- ===== PAKET YANG COCOK =====

             Cacat terbesar yang ditemukan saat mengaudit fitur ini, dan yang
             paling mahal: halaman ini tahu persis ke mana orangnya ingin pergi
             — "Labuan Bajo", plus dua alternatif yang SUDAH disaring ke
             katalog Orcha oleh halaman kuisnya — lalu berhenti di situ. Staf
             yang menelepon memegang destinasi impian prospeknya dan tidak
             punya satu pun tawaran di tangan, jadi ia membuka layar paket di
             tab lain dan mencari sendiri sambil teleponnya berdering.

             Dicocokkan di sisi Orcha (PaketUntukProspek): tempat pilihan,
             kedua alternatif, dan destinasi populer di wilayah yang sama,
             diadu dengan destination_list tiap paket yang TAYANG. Diurutkan
             dari yang paling banyak cocok, baru dari yang termurah.

             Keberangkatan terdekat ikut, dan tanpa itu tawarannya setengah:
             "ada paketnya" dijawab pelanggan dengan "kapan berangkat?".
             Paket yang tayang tapi belum punya tanggal DISEBUT apa adanya —
             menawarkan tanggal yang tidak ada lebih buruk daripada mengatakan
             tanggalnya belum dibuka.

             SELEBAR HALAMAN, di bawah kedua tumpukan, dengan alasan yang sama
             dengan kartu rute: ditaruh di salah satu kolom ia memaksa kolom
             satunya memanjang, dan deret kartu paket memang butuh lebar. --}}
        @if ($paketCocok !== [])
            <article class="dsb-kartu dsb-bagian fyj-paket-kartu">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #16a34a"><i class="bi bi-box-seam"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Paket yang cocok dengan jawabannya</h2>
                            <span class="dsb-kartu-sub">Dicocokkan dari destinasi pilihan dan alternatifnya — siap dibacakan lewat telepon</span>
                        </span>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    <div class="fyj-paket-deret">
                        @foreach ($paketCocok as $paket)
                            <article class="fyj-paket">
                                <h3 class="fyj-paket-nama">{{ $paket['nama'] ?? 'Paket tanpa nama' }}</h3>

                                {{-- Kategorinya lewat jenisPaket(), bukan dicetak apa
                                     adanya. Potret 1280 memajang "open_trip" dan
                                     "private_trip" — nama kolom basis data, di layar
                                     yang dibaca sambil menelepon pelanggan. Pembantu
                                     ini sudah dipakai Pendaftaran Trip dan Pembatalan,
                                     jadi satu kategori tampil dengan satu nama di
                                     seluruh lemon. --}}
                                @php $jenis = $this->jenisPaket($paket); @endphp
                                <p class="fyj-paket-meta">
                                    <span><i class="bi {{ $jenis['ikon'] ?? 'bi-tag' }}"></i>{{ $jenis['label'] ?? 'Tanpa kategori' }}</span>
                                    <span><i class="bi bi-clock"></i>{{ ($paket['durasi'] ?? '') !== '' ? $paket['durasi'] : 'durasi tidak tercatat' }}</span>
                                </p>

                                {{-- Tempat yang KENA disebutkan satu per satu.
                                     "Cocok" tanpa menyebut cocoknya di mana
                                     memaksa staf menebak alasan paket ini
                                     muncul, dan tebakan itu dibacakan ke
                                     pelanggan sebagai alasan. --}}
                                @if (($paket['cocok'] ?? []) !== [])
                                    <p class="fyj-paket-cocok">
                                        <i class="bi bi-check2-circle"></i>
                                        <span>Lewat
                                            @foreach ($paket['cocok'] as $kena)
                                                <b>{{ $kena }}</b>@if (! $loop->last), @endif
                                            @endforeach
                                        </span>
                                    </p>
                                @endif

                                <p class="fyj-paket-harga">{{ $this->rupiah($paket['harga'] ?? 0) }}<span>/orang</span></p>

                                @if ($paket['berangkat'] ?? null)
                                    @php $sisaKursi = $paket['berangkat']['sisa_kursi'] ?? null; @endphp
                                    {{-- "sisa 0 kursi" BUKAN tawaran, dan warnanya tidak
                                         boleh sama dengan yang masih bisa dijual. Potret
                                         1280 memajangnya dengan biru yang sama persis —
                                         staf yang membaca sambil menelepon menyebutkan
                                         tanggal 10 Februari kepada pelanggan, dan baru
                                         tahu rombongannya penuh sesudah menjanjikannya. --}}
                                    <p class="fyj-paket-berangkat {{ $sisaKursi === 0 ? 'is-penuh' : 'is-ada' }}">
                                        <i class="bi {{ $sisaKursi === 0 ? 'bi-calendar-x' : 'bi-calendar-check' }}"></i>
                                        <span>
                                            @if ($sisaKursi === 0)
                                                Tanggal terdekatnya ({{ $this->tanggalSaja($paket['berangkat']['tanggal'] ?? null) }}) sudah penuh
                                            @else
                                                Berangkat {{ $this->tanggalSaja($paket['berangkat']['tanggal'] ?? null) }}
                                                @if ($sisaKursi !== null)
                                                    · sisa {{ $sisaKursi }} kursi
                                                @endif
                                            @endif
                                        </span>
                                    </p>
                                @else
                                    <p class="fyj-paket-berangkat">
                                        <i class="bi bi-calendar-x"></i>
                                        <span>Tanggal berangkatnya belum dibuka</span>
                                    </p>
                                @endif

                                {{-- ===== KARTUNYA BISA DITEKAN =====

                                     Cacat terbesar yang ditemukan di audit 1 Jan
                                     2027, dan yang paling mahal: keenam kartu ini
                                     dulu TEKS MURNI — tidak ada tautan, tidak ada
                                     tombol, tidak ada satu pun wire:click. Staf
                                     membaca "Open Trip Komodo, Rp 2.500.000,
                                     berangkat 22 Januari", menekan "Daftarkan jadi
                                     pesanan" di kepala halaman, lalu mendapati
                                     borang dengan kotak paket KOSONG — jadi ia
                                     mencari paketnya lagi dengan mengetik namanya,
                                     sambil teleponnya berdering. Tiap pengetikan
                                     ulang itu peluang memilih paket yang harganya
                                     lain.

                                     Borangnya SUDAH menerima paket_id dan
                                     keberangkatan_id sejak jalur Daftar Tunggu
                                     dibangun; yang kurang cuma titipannya. --}}
                                @php
                                    $paketId = (int) ($paket['id'] ?? 0);
                                    $berangkatId = (int) ($paket['berangkat']['id'] ?? 0);
                                    // Dibaca ULANG dari muatannya, bukan menumpang
                                    // $sisaKursi yang disetel di dalam cabang di
                                    // atas: yang menumpang akan memakai nilai
                                    // iterasi SEBELUMNYA pada paket yang tanggalnya
                                    // belum dibuka — dan yang salah di situ adalah
                                    // tombol mana yang muncul.
                                    $adaKursi = ($paket['berangkat'] ?? null)
                                        && ($paket['berangkat']['sisa_kursi'] ?? null) !== 0;
                                @endphp

                                {{-- BUKAN .is-utama, walau inilah tindakan yang
                                     paling diinginkan di kartu ini.

                                     Deretnya memuat sampai enam kartu, jadi
                                     .is-utama di tiap kartu berarti enam tombol
                                     berwarna penuh — plus satu lagi di kepala
                                     halaman. "Satu tindakan utama per layar"
                                     bukan selera: tujuh tombol ungu membuat
                                     ketujuhnya berhenti berarti, dan yang
                                     dicari mata jadi tombol yang paling dekat,
                                     bukan yang paling benar.

                                     .is-lembut, bukan .is-pilih: yang kedua
                                     menambahkan centang lewat ::after dan
                                     artinya "sedang TERPILIH" — enam kartu
                                     bercentang terbaca seperti enam paket yang
                                     sudah dipilih, padahal belum satu pun. --}}
                                @if ($paketId > 0)
                                    <div class="fyj-paket-aksi">
                                        {{-- Tanggalnya hanya dititipkan kalau masih
                                             ada kursinya. Paket tetap boleh dipilih
                                             walau tanggal terdekatnya penuh —
                                             rombongan lain mungkin dibuka — tapi
                                             tanggal yang penuh tidak boleh terisi
                                             sendiri di borang. --}}
                                        <button type="button"
                                            wire:click="daftarkanOrang({{ $paketId }}{{ $adaKursi && $berangkatId > 0 ? ', '.$berangkatId : '' }})"
                                            wire:loading.attr="disabled"
                                            wire:target="daftarkanOrang({{ $paketId }}{{ $adaKursi && $berangkatId > 0 ? ', '.$berangkatId : '' }})"
                                            class="dsb-tombol is-lembut" style="--ikon: #7c3aed"
                                            title="Buka borang pendaftaran dengan paket ini, nama, nomor, dan vouchernya sudah terisi">
                                            <i class="bi bi-person-plus"></i><span>Daftarkan dengan paket ini</span>
                                        </button>

                                        {{-- Jalan keluar dari satu-satunya jalan
                                             buntu di layar ini: paket yang COCOK
                                             tetapi tanggalnya belum dibuka atau
                                             sudah penuh. Kartunya dulu menyebutkannya
                                             dengan jujur lalu berhenti — dan prospek
                                             yang destinasinya belum punya
                                             keberangkatan hilang begitu saja,
                                             padahal ia justru yang paling pantas
                                             dikabari saat tanggalnya dibuka. --}}
                                        @unless ($adaKursi)
                                            <button type="button"
                                                wire:click="masukkanDaftarTunggu({{ $paketId }}{{ $berangkatId > 0 ? ', '.$berangkatId : '' }})"
                                                wire:loading.attr="disabled"
                                                wire:target="masukkanDaftarTunggu({{ $paketId }}{{ $berangkatId > 0 ? ', '.$berangkatId : '' }})"
                                                class="dsb-tombol is-lembut" style="--ikon: #d97706"
                                                title="Masuk antrean paket ini — dikabari otomatis saat tanggalnya dibuka atau kursinya bertambah">
                                                <i class="bi bi-hourglass-split"></i><span>Masukkan ke daftar tunggu</span>
                                            </button>
                                        @endunless
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>

                    {{-- Kalimatnya DIBUNGKUS satu <span>. Tanpa itu tiap anak
                         elemen — termasuk <b> di tengah kalimat — jadi item flex
                         sendiri, dan potret 1280 memajangnya sebagai tiga kolom
                         yang memecah satu kalimat jadi tiga potongan yang tidak
                         bisa dibaca berurutan. Ketujuh angka melaporkan BERSIH:
                         tidak ada yang tertimpa, tidak ada yang kosong. --}}
                    <p class="fyj-paket-kaki">
                        <i class="bi bi-info-circle"></i>
                        <span>
                            Hanya paket yang sedang tayang. Kalau tidak ada yang pas, pakai
                            <b>Lewat mana saja di peta</b> di bawah sebagai bahan obrolan —
                            singgahan di situ boleh memuat wilayah yang tidak dilayani Orcha,
                            jadi jangan dibacakan sebagai tawaran.
                        </span>
                    </p>
                </div>
            </article>
        @else
            {{-- ===== TIDAK ADA SATU PUN PAKET YANG COCOK =====

                 Kartunya dulu HILANG seluruhnya di keadaan ini, dan hilangnya
                 menyesatkan dua arah: staf tidak bisa membedakan "belum
                 dicocokkan" dari "sudah dicocokkan, memang tidak ada", dan
                 prospek yang destinasinya belum dilayani tidak punya langkah
                 berikutnya sama sekali.

                 Keduanya dijawab di sini, dan yang kedua dengan tindakan:
                 destinasi yang diminta dicatat sebagai permintaan lewat Daftar
                 Tunggu paket terdekat nanti, atau — kalau memang belum ada
                 paketnya — dicatat di catatan panggilan supaya muncul saat
                 pemilik menyusun katalog berikutnya. --}}
            <article class="dsb-kartu dsb-bagian fyj-paket-kartu">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-box-seam"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Belum ada paket yang cocok</h2>
                            <span class="dsb-kartu-sub">Sudah dicocokkan — bukan belum diperiksa</span>
                        </span>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    <div class="dsb-kosong">
                        <span class="dsb-kosong-ikon"><i class="bi bi-compass"></i></span>
                        <p class="dsb-kosong-judul">
                            @if (($peserta['tempat'] ?? '') !== '')
                                Tidak ada paket tayang yang menyinggahi {{ $peserta['tempat'] }}
                            @else
                                Destinasinya belum diisi, jadi tidak ada yang bisa dicocokkan
                            @endif
                        </p>
                        <p class="dsb-kosong-ket">
                            Yang dicocokkan: destinasi pilihannya, kedua alternatifnya, dan destinasi
                            populer di wilayah yang sama — diadu dengan daftar tempat tiap paket yang
                            sedang <b>tayang</b>. Paket yang masih draf tidak ikut.
                            Catat permintaannya lewat <b>Catat panggilan</b> supaya destinasi ini
                            terbaca saat katalog berikutnya disusun.
                        </p>
                        <a href="{{ route('admin.orcha.paket') }}" wire:navigate
                            class="dsb-tombol is-lembut mt-3" style="--ikon: #0284c7">
                            <i class="bi bi-box-seam"></i><span>Lihat katalog paket</span>
                        </a>
                    </div>
                </div>
            </article>
        @endif

        {{-- ===== SINGGAHAN DI PETA =====

             Kartu SENDIRI, bukan disambung ke kartu destinasi, dan itu
             disengaja. Isinya dipilih dari kecocokan jawaban DIKURANGI jarak
             dari singgahan sebelumnya, ditambah undian kecil pemecah seri —
             jadi ia bercerita tentang perjalanan di layar, bukan tentang minat
             peserta, dan BOLEH memuat wilayah yang tidak ada di katalog Orcha.
             Halaman kuisnya menyebutnya sendiri: "singgahan cuma pemandangan
             di peta, bukan tawaran."

             Disatukan dengan destinasi, deretan nama ini terbaca sebagai
             daftar tawaran, dan staf menjanjikan tempat yang tidak dilayani.
             Janji yang tidak bisa ditepati lebih buruk daripada tidak
             menjanjikan apa-apa.

             SELEBAR HALAMAN, di bawah kedua tumpukan. Ditaruh di salah satu
             kolom, terukur di 1280, kolom kiri jadi 1256px sementara kanan
             661px — lubang 595px, persis cacat yang baru saja ditutup.
             Selebar halaman, kedua tumpukan tetap 692 lawan 643, dan rutenya
             justru mendapat bentuk yang lebih cocok: mendatar, searah
             perjalanannya dibaca. --}}
        @if ($rute !== [])
            <article class="dsb-kartu dsb-bagian fyj-rute-kartu">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-signpost-split"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Lewat mana saja di peta</h2>
                            <span class="dsb-kartu-sub">Bahan pembuka obrolan, bukan daftar tawaran</span>
                        </span>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    <ol class="fyj-rute">
                        {{-- Titik berangkat ikut digambar walau tidak
                             disimpan: sama untuk semua peserta, dan
                             tanpa ia singgahan pertama terbaca seperti
                             tempat peserta memulai. --}}
                        <li class="fyj-rute-butir is-awal">
                            <span class="fyj-rute-titik"><i class="bi bi-airplane-engines"></i></span>
                            <span class="fyj-rute-nama">Yogyakarta</span>
                            <span class="fyj-rute-ket">berangkat</span>
                        </li>

                        {{-- Nomornya BUKAN hiasan: mendatar, deretnya bisa
                             membungkus ke baris berikutnya, dan di situ urutan
                             hilang kalau cuma mengandalkan letak — mata membaca
                             kiri-ke-kanan lalu turun, jadi singgahan di ujung
                             kanan terbaca sesudah singgahan di awal baris
                             berikutnya. Nomornya yang menahan urutannya. --}}
                        {{-- $ruteRapi, bukan $rute mentah.

                             Nit lama yang akhirnya ditutup: kalau singgahan
                             TERAKHIR sama dengan wilayah tujuan, pil yang sama
                             digambar dua kali bersebelahan — dan dua pil kembar
                             terbaca sebagai "datanya rusak", bukan sebagai
                             "memang berhenti di situ". Yang dibuang cuma
                             pengulangan BERURUTAN; rute yang sungguh kembali ke
                             kota yang sama di tengah perjalanan tetap utuh. --}}
                        @foreach ($ruteRapi as $singgah)
                            <li class="fyj-rute-butir">
                                <span class="fyj-rute-titik">{{ $loop->iteration }}</span>
                                <span class="fyj-rute-nama">{{ $singgah }}</span>
                            </li>
                        @endforeach

                        @if (($peserta['wilayah'] ?? '') !== '')
                            <li class="fyj-rute-butir is-akhir">
                                <span class="fyj-rute-titik"><i class="bi bi-geo-alt-fill"></i></span>
                                <span class="fyj-rute-nama">{{ $peserta['wilayah'] }}</span>
                                <span class="fyj-rute-ket">destinasinya</span>
                            </li>
                        @endif
                    </ol>
                </div>
            </article>
        @endif

        @endif
    </div>

    <style>
        /* Gaya khusus layar ini. Tidak disebar ke berkas gaya bersama: yang
           di bawah hanya berarti di halaman yang isinya jawaban kuis. */
        /* ===== Kepala halaman =====
           Medali huruf + blok teks, sejajar di atas supaya medalinya berbaris
           dengan nama, bukan melayang di tengah dua baris keterangan. */
        .fyj-rinci .fyj-kepala { display: flex; align-items: flex-start; gap: 14px; }
        .fyj-rinci .fyj-kepala-teks { min-width: 0; }
        .fyj-rinci .fyj-medali {
            flex: 0 0 52px; height: 52px; border-radius: 16px;
            display: grid; place-items: center;
            font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif;
            font-size: 1.45rem; font-weight: 800; line-height: 1;
            color: #475569; background: rgba(255, 255, 255, .72);
            box-shadow: inset 0 0 0 1px rgba(15, 23, 42, .08);
        }
        @media (max-width: 575.98px) {
            /* 52px dari 358px lebar isi di 390px terlalu mahal untuk sebuah
               jangkar: nama sepanjang "Bagas Dwi Prakoso" lalu pecah tiga
               baris. Dikecilkan, tidak dihilangkan. */
            .fyj-rinci .fyj-kepala { gap: 11px; }
            .fyj-rinci .fyj-medali { flex-basis: 42px; height: 42px; font-size: 1.2rem; border-radius: 13px; }
        }

        /* Jarak antar lencana DIRENGGANGKAN, dan bukan demi lapang semata.
           Tiap lencana punya latarnya sendiri; berjarak 6px, dua latar yang
           bersebelahan hampir bersentuhan dan terbaca sebagai satu blok
           panjang — "The Explorer Gathering kantor sedang direncanakan"
           butuh sepersekian detik untuk dipisahkan mata. 10px cukup untuk
           memisahkannya tanpa membuat barisnya pecah lebih cepat.

           Jarak BARIS jauh lebih besar daripada jarak kolom (18 lawan 10),
           dan itu bukan ketidakrapian.

           Dua lencana bersebelahan sudah dipisahkan oleh ujung bulatnya
           masing-masing: di sela 10px itu masih ada lengkung dua pil, jadi
           putihnya terbaca lebih lebar daripada angkanya. Dua lencana yang
           BERTUMPUK tidak punya lengkung itu — sisi atas dan sisi bawahnya
           lurus sepanjang pil, jadi 10px yang sama terbaca sebagai garis
           tipis dan keduanya menempel jadi satu blok warna.

           Angkanya sudah dinaikkan dua kali. 14px pun masih terbaca rapat
           oleh pemilik proyek — dan itu masuk akal: lencananya 26px, jadi
           14px cuma 54% tinggi pil. 18px (69%) barulah terbaca sebagai dua
           baris yang berbeda, bukan satu blok yang terpotong. */
        .fyj-rinci .fyj-lencana-kepala { display: flex; flex-wrap: wrap; align-items: center; gap: 18px 10px; margin-top: 14px; }
        /* Tinggi SEMUA penanda di baris ini disamakan. Terukur sebelumnya:
           kode voucher 26px bersebelahan dengan lencana 21–23px — tiga pil
           sebaris yang tidak satu pun setinggi tetangganya. Tidak tertangkap
           angka mana pun (itu bukan tumpang tindih dan bukan wadah kosong),
           dan jarak yang baru direnggangkan justru membuatnya lebih kelihatan:
           begitu pil-pilnya tidak lagi berdempetan, tepi atas-bawahnya yang
           tidak lurus mulai terbaca. */
        .fyj-rinci .fyj-lencana-kepala > * { min-height: 26px; }

        /* Di lebar ponsel: lencana boleh PECAH DUA BARIS, dan jarak barisnya
           kembali 10px.

           Dua hal, satu sebab — di 390px petak lencananya cuma 254px, jadi
           tiap pil berdiri sendiri di barisnya.

           1. `.dsb-lencana` memakai white-space: nowrap, dan sebagai anak
              flex ia MENYUSUT sampai selebar petaknya lalu hurufnya
              terpotong: "Berlaku sampai 29 Mar 2027 · 87 hari lag" —
              terukur 254px pas, tanpa elipsis, tanpa gulir mendatar, dan
              tanpa satu pun dari ketujuh angka bergerak. Yang terpotong
              TANGGAL KEDALUWARSA voucher, yaitu angka yang dibacakan staf
              lewat telepon.
           2. Jarak baris 18px dipilih untuk memisahkan dua pil yang
              BERTUMPUK di dalam baris yang berisi beberapa pil — di situ
              lengkung kiri-kanannya tidak menolong. Saat tiap baris cuma
              berisi satu pil, yang terbaca bukan lagi dua baris yang perlu
              dipisahkan melainkan sebuah daftar menurun, dan 18px x 7
              menambah 56px kosong ke layar pertama. Delapan pil jadi 334px
              sebelum satu pun isi halaman terlihat.

           Kode voucher TIDAK ikut boleh pecah: ia dibacakan lewat telepon,
           dan nomor yang patah di tengah dibacakan salah. */
        @media (max-width: 575.98px) {
            .fyj-rinci .fyj-lencana-kepala { gap: 10px 8px; }
            .fyj-rinci .fyj-lencana-kepala > .dsb-lencana {
                white-space: normal; text-align: left;
            }
        }
        /* Baris tanggal dan baris lencana dipisah lebih lebar daripada 2px
           bawaan: keduanya jenis keterangan yang berbeda — yang satu kalimat,
           yang satu deretan penanda — dan berdempetan keduanya terbaca
           sebagai satu paragraf yang terpotong. */
        .fyj-rinci .dsb-hero-ket span.d-block + span.d-block { margin-top: 14px; }
        /* Jarak ikon ke kalimatnya ditulis di sini, tidak dititipkan ke
           `me-1` punya Bootstrap: kelas itu milik berkas lain yang bisa
           berubah tanpa halaman ini ikut diperiksa, dan kalau ia hilang
           ikonnya menempel ke huruf pertama tanpa ada yang menyadarinya. */
        .fyj-rinci .dsb-hero-ket .bi-calendar3 { margin-right: 7px; }
        /* Kode voucher: wadah sendiri, bukan teks telanjang di antara lencana
           berwarna. Garisnya samar dan latarnya putih — ia harus terbaca
           sebagai NOMOR yang disalin, bukan sebagai status seperti
           tetangganya. */
        .fyj-rinci .fyj-kode {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 3px 10px; border-radius: 8px;
            background: rgba(255, 255, 255, .78);
            box-shadow: inset 0 0 0 1px rgba(15, 23, 42, .1);
            font-size: .8rem; letter-spacing: .01em;
        }
        .fyj-rinci .fyj-kode i { font-size: .82rem; color: #94a3b8; }

        /* ===== DUA TUMPUKAN, DAN KARTU TERAKHIR MENGISI SISANYA =====

           Empat bentuk dicoba sebelum ini, dan tiap kegagalannya terukur:

           1. `.dsb-rak` (grid 12 kolom) dua baris. Tiap baris setinggi kartu
              TERTINGGI di baris itu: 172px kosong di kanan baris satu, 214px
              di kiri baris dua.
           2. Dua tumpukan yang masing-masing mengalir. Seimbang pada data
              yang dipakai mengukurnya (614 lawan 656) — lalu peserta yang
              nomornya belum pernah memesan: 648 lawan 1212, lubang 564px.
           3. Kartu pilihan ditukar sisinya. Terburuk 564 jadi 192 — lalu
              peserta dengan LIMA jawaban (kuisnya memang lima) membuatnya
              348, kali ini ke sisi sebaliknya.
           4. `columns: 2`, titik potongnya dipilih peramban. Terbaik di
              ketiga bentuk data sekaligus (137 / 221 / 112), tapi 221 itu
              LANTAINYA: peramban memotong di batas kartu, jadi tinggi
              lajurnya cuma bisa bernilai jumlah-awalan 307/909/1259/1609 dari
              total 2033, dan yang terdekat ke setengahnya (1016) adalah 909.

           Jadi sisa itu tidak bisa dihabiskan dengan MEMINDAH kartu. Keputusan
           pemilik proyek: dua lajur tetap, dan kartu terakhir di lajur yang
           lebih pendek DIPANJANGKAN mengisi sisanya.

           Cara kerjanya: kedua tumpukan diregangkan setinggi yang tertinggi
           (`align-items: stretch`, bukan `start`), lalu anak TERAKHIR tiap
           tumpukan `flex: 1` sehingga ia yang memakan sisanya. Isinya ikut
           memanjang dan disebar `space-between` — kalau hanya kotaknya yang
           memanjang, yang berubah cuma letak lubangnya, dari luar kartu jadi
           di dalam kartu.

           Hanya di >=992px. Di bawah itu tumpukannya satu lajur, tidak ada
           lajur kedua yang menentukan tinggi, dan `flex: 1` akan memanjangkan
           kartu terakhir tanpa alasan. */
        .fyj-rinci .fyj-susun {
            display: grid;
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            gap: clamp(14px, 1.6vw, 18px);
            align-items: stretch;
        }
        .fyj-rinci .fyj-kolom {
            display: flex;
            flex-direction: column;
            gap: clamp(14px, 1.6vw, 18px);
            min-width: 0;
        }
        @media (min-width: 992px) {
            .fyj-rinci .fyj-kolom > :last-child {
                flex: 1 1 auto;
                display: flex;
                flex-direction: column;
            }
            .fyj-rinci .fyj-kolom > :last-child > .dsb-kartu-isi {
                flex: 1 1 auto;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }

            /* Badan yang isinya SATU pembungkus: `space-between` di atas tidak
               punya apa pun untuk disebar, jadi pembungkusnya yang memanjang.
               Tanpa baris ini lubangnya cuma pindah tempat — terukur: kartu
               "Data yang diisinya" memanjang 465 jadi 813px dengan 330px putih
               di bawah barisnya, persis lubang yang mau dihilangkan, cuma
               sekarang di DALAM kartu. */
            .fyj-rinci .fyj-kolom > :last-child > .dsb-kartu-isi > :only-child {
                flex: 1 1 auto;
                display: flex;
                flex-direction: column;
            }

            /* Badan yang isinya BEBERAPA blok: sisanya diberikan ke blok
               PERTAMA, yang lalu memusatkan isinya sendiri — bukan dibiarkan
               jatuh sebagai jarak di antara blok. Terukur pada kartu
               "Destinasi dari kuisnya" yang memanjang 297 jadi 489px:
               `space-between` saja menaruh 190px putih persis di tengah kartu,
               antara nama destinasinya dan daftar alternatifnya, dan itu
               terbaca sebagai kartu yang isinya gagal dimuat. Diberikan ke
               blok pertama, yang terlihat cuma destinasinya yang lebih lega —
               dan alternatifnya tetap menempel di kaki kartu.

               `margin-block: auto`, BUKAN `flex: 1` + `justify-content`.
               Yang kedua mengubah blok itu sendiri jadi flex-column, dan
               isinya — ikon di kiri, nama di kanan — jadi TERTUMPUK: ikon di
               atas, nama di bawahnya, rata tengah. Bentuk yang berbeda dari
               kartu yang sama di lajur satunya, dan melanggar aturan "ikon
               selalu sebaris dengan teks". Margin auto menyerap sisanya tanpa
               menyentuh tata letak dalamnya. */
            .fyj-rinci .fyj-kolom > :last-child > .dsb-kartu-isi > :first-child:not(:only-child) {
                margin-block: auto;
            }

            /* Daftar label→nilai: sisanya dibagi rata ke SETIAP baris, bukan
               ditaruh sebagai jarak antar-baris. Tiap baris punya garis bawah;
               disebar dengan `space-between`, garisnya berjauhan tidak beraturan
               dan terbaca sebagai daftar yang rusak. Dibagi rata, yang berubah
               cuma kelegaannya. `center` wajib ikut: baris setinggi 80px dengan
               `align-items: baseline` menempelkan isinya ke atas. */
            .fyj-rinci .fyj-kolom > :last-child .dsb-data-baris {
                flex: 1 1 auto;
                align-items: center;
            }
        }
        /* Satu lajur di bawah 992px. Dipaksa dua, lajur kanan tinggal ~150px
           dan nama tipe pelancong di bar kecenderungan tidak terbaca. */
        @media (max-width: 991.98px) {
            .fyj-rinci .fyj-susun { grid-template-columns: minmax(0, 1fr); }
        }

        .fyj-rinci .fyj-tanya { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
        .fyj-rinci .fyj-tanya-baris {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 10px 12px; border-radius: 12px;
            border: 1px solid #e2e8f0; border-left: 4px solid var(--c);
            /* Semburat 4% saja. Lebih pekat, lima baris berwarna di satu kartu
               berhenti terbaca sebagai daftar dan jadi tumpukan kotak warna;
               4% cukup untuk menyatukan baris dengan garis kirinya. */
            background: color-mix(in srgb, var(--c) 4%, #fff);
        }
        .fyj-rinci .fyj-tanya-nomor {
            flex: 0 0 24px; height: 24px; border-radius: 50%;
            display: grid; place-items: center;
            background: color-mix(in srgb, var(--c) 14%, #fff);
            color: var(--c); font-size: .74rem; font-weight: 700;
        }
        .fyj-rinci .fyj-tanya-teks { display: flex; flex-direction: column; gap: 2px; min-width: 0; flex: 1 1 auto; }
        .fyj-rinci .fyj-tanya-judul { font-size: .76rem; color: #64748b; }
        /* Jawabannya yang besar, bukan pertanyaannya: pertanyaannya sama untuk
           semua orang, jawabannya satu-satunya yang membedakan peserta ini. */
        .fyj-rinci .fyj-tanya-jawab { font-size: .92rem; font-weight: 600; color: #0f172a; }
        .fyj-rinci .fyj-tipe { flex: 0 0 auto; align-self: center; }

        .fyj-rinci .fyj-condong + .fyj-condong { margin-top: 12px; }
        .fyj-rinci .fyj-condong-kepala {
            display: flex; justify-content: space-between;
            align-items: baseline; gap: 10px; margin-bottom: 4px;
        }
        .fyj-rinci .fyj-condong-nama {
            font-size: .86rem; font-weight: 600; color: #0f172a;
            display: flex; flex-wrap: wrap; align-items: center; gap: 6px; min-width: 0;
        }
        .fyj-rinci .fyj-condong-tanda {
            display: inline-flex; align-items: center; gap: 4px;
            font-size: .68rem; font-weight: 700; letter-spacing: .02em;
            padding: 2px 7px; border-radius: 99px;
            color: var(--c); background: color-mix(in srgb, var(--c) 12%, #fff);
        }
        /* Bar yang menang lebih tebal. Satu-satunya yang membedakannya kalau
           angkanya nyaris sama — 3 lawan 2 adalah 60% lawan 40%, dan dua bar
           setebal 8px dengan panjang mirip terbaca sebagai imbang. */
        .fyj-rinci .fyj-condong.is-dominan .fyj-bar { height: 10px; }
        .fyj-rinci .fyj-condong-seri {
            display: flex; gap: 7px; margin: 14px 0 0;
            padding: 10px 12px; border-radius: 10px;
            background: #f8fafc; border: 1px solid #eef2f7;
            font-size: .76rem; line-height: 1.5; color: #64748b;
        }
        .fyj-rinci .fyj-condong-seri i { color: #94a3b8; margin-top: 1px; }
        .fyj-rinci .fyj-condong-angka { font-size: .76rem; color: #64748b; white-space: nowrap; }
        .fyj-rinci .fyj-bar { height: 8px; border-radius: 99px; background: #f1f5f9; overflow: hidden; }
        .fyj-rinci .fyj-bar span { display: block; height: 100%; border-radius: 99px; background: var(--c); }

        .fyj-rinci .fyj-wilayah { font-size: 1.24rem; font-weight: 700; color: #0f172a; margin: 0 0 3px; line-height: 1.22; letter-spacing: -.01em; }
        /* Baris ini ALIRAN TEKS BIASA, bukan flex.
           Sebagai flex, "Mau mulai dari" dan nama tempatnya jadi dua butir
           yang tidak berbagi satu baris teks: di 390px kalimatnya pecah jadi
           "Mau mulai / dari" di kiri dan nama tempatnya menumpuk dua baris di
           kanan. Tidak ada angka tata letak yang bergerak — terlihat hanya
           di tangkapan 390. Ikonnya cukup inline dengan jarak kanan. */
        .fyj-rinci .fyj-tempat { font-size: .85rem; color: #475569; margin: 0; line-height: 1.45; }
        .fyj-rinci .fyj-tempat i { color: #0f766e; font-size: .76rem; margin-right: 6px; }
        .fyj-rinci .fyj-tempat.is-samar { color: #94a3b8; font-style: italic; }
        .fyj-rinci .fyj-tempat.is-samar i { color: #cbd5e1; }

        /* ===== Blok destinasi =====
           Peniti sebagai jangkar visual di kiri, teksnya di kanan. Bentuk
           sebelumnya cuma dua baris rata kiri, dan di kartu selebar 540px itu
           berarti dua pertiga lebarnya kosong dengan nama destinasi — hal
           yang paling dicari orang di halaman ini — tidak punya apa pun yang
           menunjuknya. */
        .fyj-rinci .fyj-dest { display: flex; align-items: center; gap: 14px; min-width: 0; }
        .fyj-rinci .fyj-dest-peniti {
            flex: 0 0 46px; height: 46px; border-radius: 14px;
            display: grid; place-items: center;
            background: linear-gradient(140deg, #ccfbf1, #e0f2fe);
            color: #0f766e; font-size: 1.22rem;
            box-shadow: inset 0 0 0 1px rgba(15, 118, 110, .12);
        }
        .fyj-rinci .fyj-dest-teks { min-width: 0; }

        .fyj-rinci .fyj-alt { margin-top: 14px; padding-top: 13px; border-top: 1px dashed #e2e8f0; }
        .fyj-rinci .fyj-alt-judul {
            display: flex; align-items: center; gap: 6px;
            margin: 0 0 8px; font-size: .72rem; font-weight: 700;
            letter-spacing: .06em; text-transform: uppercase; color: #94a3b8;
        }
        .fyj-rinci .fyj-alt-judul i { font-size: .8rem; }
        /* `--c` HARUS diisi di sini. `.dsb-chip` merakit garis dan warnanya
           dengan `color-mix(... var(--c) ...)`, dan tanpa `--c` seluruh
           deklarasi itu TIDAK SAH — chip-nya kehilangan garis dan warnanya
           sekaligus, lalu tergambar sebagai teks tebal yang mengambang.
           Tidak ada galat, tidak ada angka tata letak yang bergerak; terlihat
           hanya kalau kartunya dipandang. */
        .fyj-rinci .fyj-alt { --c: #0f766e; }
        .fyj-rinci .fyj-alt .dsb-chip-deret { margin-top: 0; }
        .fyj-rinci .fyj-alt .dsb-chip { font-size: .78rem; padding: 6px 12px; }
        .fyj-rinci .fyj-alt-ket { margin: 9px 0 0; font-size: .74rem; color: #94a3b8; line-height: 1.5; }

        /* Rute digambar MENDATAR, searah perjalanannya dibaca, dan boleh
           membungkus. Yang menahan urutannya nomor di tiap butir, bukan
           letaknya — lihat komentar di markupnya. */
        .fyj-rinci .fyj-rute {
            list-style: none; margin: 0; padding: 0;
            display: flex; flex-wrap: wrap; align-items: center; gap: 10px 4px;
        }
        .fyj-rinci .fyj-rute-butir {
            display: inline-flex; align-items: center; gap: 8px;
            /* Tinggi DIKUNCI, bukan dibiarkan tumbuh dari isinya. Dibiarkan,
               satu nama yang pecah dua baris meninggikan pilnya sendiri dan
               deretnya jadi bergerigi — "Bali" 34px bersebelahan dengan
               "Bandung & Lembang" 56px. */
            min-height: 34px; padding: 0 13px 0 5px; border-radius: 99px;
            border: 1px solid #e8edf4; background: #fff;
        }
        /* Penyambung antar singgahan: GARIS PUTUS-PUTUS berujung panah, bukan
           tanda '›'.

           Glifnya dulu memang sebuah tanda lebih-besar yang diperkecil, dan
           di antara dua pil ia terbaca sebagai tanda baca yang nyasar —
           bukan sebagai perjalanan. Bentuk ini meminjam garis putus-putus
           yang dipakai peta di halaman kuisnya sendiri untuk menggambar rute
           penerbangan, jadi kartunya bercerita hal yang sama dengan layar
           yang dilihat peserta.

           Digambar sebagai SVG sebaris di ::after: tidak ada elemen kosong di
           DOM (`wadahKosong` menghitungnya, dan benar — elemen yang isinya
           cuma hiasan tidak punya urusan di sana), dan tidak ada satu pun
           permintaan jaringan untuk sebuah hiasan. */
        .fyj-rinci .fyj-rute-butir:not(:last-child)::after {
            content: ''; flex: none; width: 26px; height: 10px; margin: 0 -1px 0 5px;
            background: no-repeat center/26px 10px url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='26' height='10'%3E%3Cpath d='M1 5h14' stroke='%23cbd5e1' stroke-width='2' stroke-linecap='round' stroke-dasharray='1 4.5'/%3E%3Cpath d='M19 1.8 22.2 5 19 8.2' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        }
        /* Penyambung SESUDAH titik berangkat dan SEBELUM destinasi diberi
           warna singgahannya sendiri, supaya kedua ujung perjalanan terbaca
           sebagai ujung: biru di pangkal, toska di muara. */
        .fyj-rinci .fyj-rute-butir.is-awal::after {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='26' height='10'%3E%3Cpath d='M1 5h14' stroke='%23bae6fd' stroke-width='2' stroke-linecap='round' stroke-dasharray='1 4.5'/%3E%3Cpath d='M19 1.8 22.2 5 19 8.2' fill='none' stroke='%230284c7' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        }
        .fyj-rinci .fyj-rute-butir:nth-last-child(2)::after {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='26' height='10'%3E%3Cpath d='M1 5h14' stroke='%2399f6e4' stroke-width='2' stroke-linecap='round' stroke-dasharray='1 4.5'/%3E%3Cpath d='M19 1.8 22.2 5 19 8.2' fill='none' stroke='%230f766e' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        }
        .fyj-rinci .fyj-rute-titik {
            flex: 0 0 20px; height: 20px; border-radius: 50%;
            display: grid; place-items: center;
            background: #f1f5f9; color: #64748b;
            font-size: .66rem; font-weight: 700;
        }
        .fyj-rinci .fyj-rute-butir.is-awal { background: #f8fafc; border-color: #e2e8f0; }
        .fyj-rinci .fyj-rute-butir.is-awal .fyj-rute-titik { background: #e0f2fe; color: #0284c7; }
        .fyj-rinci .fyj-rute-butir.is-akhir { border-color: #99f6e4; background: #f0fdfa; }
        .fyj-rinci .fyj-rute-butir.is-akhir .fyj-rute-titik { background: #ccfbf1; color: #0f766e; }
        /* Nama singgahan TIDAK boleh pecah di dalam pilnya. Pecah, pil itu
           jadi dua baris sementara tetangganya satu, dan deret yang
           seharusnya terbaca sebagai satu perjalanan jadi tumpukan kotak
           yang tingginya berbeda-beda. Yang mengalah barisnya: kalau tidak
           muat, pil berikutnya turun utuh — dan urutannya tetap terbaca
           karena nomornya ikut turun bersamanya. */
        .fyj-rinci .fyj-rute-nama { font-size: .84rem; color: #475569; white-space: nowrap; }
        .fyj-rinci .fyj-rute-butir.is-akhir .fyj-rute-nama { font-weight: 700; color: #0f172a; }
        .fyj-rinci .fyj-rute-ket { font-size: .7rem; color: #94a3b8; white-space: nowrap; }
        /* Di layar sempit nama BOLEH pecah lagi — dan itu bukan pengecualian
           yang malas.

           Yang dicegah nowrap di layar lebar adalah deret BERGERIGI: satu pil
           dua baris di antara pil-pil satu baris. Di 390px tidak ada deret:
           pilnya turun satu-satu, jadi pecah baris tidak membuat apa pun
           bergerigi.

           Dicoba lebih dulu memotongnya dengan elipsis supaya tetap satu
           baris. Terukur: "Taman Nasional Bromo Tengger Semeru" butuh 265px
           dan cuma dapat 187px — sepertiga namanya hilang, pada kartu yang
           seluruh isinya nama tempat. Nama yang terpotong lebih buruk
           daripada pil yang dua baris. */
        @media (max-width: 575.98px) {
            .fyj-rinci .fyj-rute-butir { max-width: 100%; }
            .fyj-rinci .fyj-rute-nama { white-space: normal; min-width: 0; }
        }

        @media (max-width: 575.98px) {
            /* Lencana tipe turun ke bawah jawabannya. Sebaris, ia menyisakan
               ±90px untuk jawaban di layar 390px, dan jawaban sepanjang
               "Tempat yang nyaman untuk semua umur" pecah jadi empat baris.

               GRID, bukan flex-wrap. Dengan flex-wrap hasilnya bergantung
               panjang jawaban: jawaban yang panjang mendorong seluruh blok
               teks ke baris flex berikutnya dan meninggalkan nomornya
               sendirian di atas — kartu ketiga jadi 145px sementara dua
               tetangganya 100px. Terlihat di tangkapan 390px, dan tidak
               tersentuh satu pun angka tata letak. Grid menetapkan letaknya,
               jadi tinggi kartunya hanya bergantung jumlah baris teks. */
            .fyj-rinci .fyj-tanya-baris {
                display: grid; grid-template-columns: 24px minmax(0, 1fr);
                gap: 4px 12px; align-items: start;
            }
            .fyj-rinci .fyj-tanya-nomor { grid-row: 1; }
            .fyj-rinci .fyj-tanya-teks { grid-column: 2; }
            .fyj-rinci .fyj-tipe { grid-column: 2; justify-self: start; align-self: start; }
        }

        /* ===== TINDAK LANJUT =====
           Pita keadaan, deret tombol, lalu catatan. Urutannya disengaja:
           yang pertama dibaca adalah APAKAH orang ini sudah ditelepon. */
        .fyj-rinci .fyj-lanjut-status {
            display: flex; align-items: flex-start; gap: 9px; margin: 0 0 12px;
            padding: 10px 13px; border-radius: 12px;
            font-size: .86rem; line-height: 1.5; font-weight: 600;
        }
        .fyj-rinci .fyj-lanjut-status > i.bi { flex: 0 0 auto; margin-top: .14em; font-size: 1rem; }
        .fyj-rinci .fyj-lanjut-status > span { min-width: 0; }
        .fyj-rinci .fyj-lanjut-status.is-sudah { background: rgba(22, 163, 74, .1); color: #166534; }
        .fyj-rinci .fyj-lanjut-status.is-sudah > i.bi { color: #16a34a; }
        /* Belum dihubungi BUKAN galat — jadi bukan merah. Merah di sini
           membuat seluruh daftar peserta baru terbaca sebagai kesalahan, dan
           sesudah dua kali begitu merahnya berhenti berarti di tempat yang
           sungguh merah (voucher hangus, pesanan batal). */
        .fyj-rinci .fyj-lanjut-status.is-belum { background: rgba(217, 119, 6, .1); color: #92400e; }
        .fyj-rinci .fyj-lanjut-status.is-belum > i.bi { color: #d97706; }

        /* ===== Tombol tindak lanjut: KISI dua kolom, bukan deret mengalir =====

           Deret mengalir (flex-wrap) tidak punya cara menghindari baris
           terakhir yang isinya satu tombol, dan di kartu selebar ini itu
           BUKAN kasus tepi melainkan keadaan biasanya. Terukur di 1280,
           lebar kartunya 359px dan petak tombolnya 313px:

               "Catat panggilan"  169   "Tandai saja"  137   "Tulis catatan" 148

           Ketiganya berjumlah 470px, jadi tidak pernah muat sebaris. Yang
           tergambar: "Catat panggilan" sendirian di baris pertama dengan
           LUBANG 145px di kanannya — persis yang dipotret pemilik proyek.
           Tiga tombol dengan lebar sewajarnya tidak punya susunan mengalir
           yang rata; yang bisa rata cuma kisi.

           Bentuknya: tindakan UTAMA selebar kartu, dua tindakan pendamping
           berbagi baris di bawahnya. Itu bukan sekadar menutup lubang — ia
           menyatakan mana yang dimaksudkan. "Catat panggilan" yang sebaris
           dengan dua tombol lembut terbaca seperti salah satu dari tiga
           pilihan setara.

           Nama terpanjang yang bisa muncul di sel itu "Ubah catatan" (113,8),
           bukan "Tulis catatan" (110,3): labelnya berganti begitu catatannya
           sudah ada. Yang diukur harus yang terpanjang yang MUNGKIN, bukan
           yang kebetulan tergambar di tangkapan pertama.

           Aturan lama "satu kolom di bawah 576px" DIHAPUS, bukan terlupa:
           ia lahir saat tombolnya masih dua dan yang terpanjang "Tandai
           sudah dihubungi" (196px). Nama itu sudah dipendekkan jadi "Tandai
           saja", dan dua kolom sekarang muat di 390px. */
        /* Kartunya jadi patokan ukur (@container), BUKAN lebar layar.

           Lebar kartu ini tidak bisa diturunkan dari lebar layar: di 390px
           ia 315px (satu lajur), di 1280px justru 359px (lajur kanan dari
           dua tumpukan), dan di antara keduanya — layar 576–991 yang masih
           satu lajur — ia 500–900px. Aturan bersandar @media akan memberi
           jawaban yang sama untuk tiga keadaan yang berbeda. */
        .fyj-rinci .fyj-lanjut-kartu { container-type: inline-size; container-name: lanjut; }

        .fyj-rinci .fyj-lanjut-aksi {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px;
        }

        /* Di bawah 22rem: satu kolom.

           Terukur di 390px — kartunya 315px, petaknya 281px, jadi separuh
           baris menyisakan 98,5px di dalam tombol sementara "Tulis catatan"
           butuh 110,3. Dua kolom butuh 2 x 148,3 + 8 = 304,6px petak, yaitu
           kartu selebar 350,6px; 22rem (352px) ambang terdekat di atasnya. */
        /* Padding mendatar tombolnya DIPANGKAS di dalam kedua petak kisi ini.

           Di kisi, lebar selnya yang menentukan — padding 18px bawaan tidak
           lagi "jarak supaya tombolnya tidak sempit", melainkan 36px yang
           dipotong dari tempat tulisannya. Terukur di 1280: sel 152,5px
           menyisakan 114,6px untuk "Ubah catatan" yang butuh 113,8 — lolos
           0,8px, yaitu batas yang akan jatuh pada huruf mana pun yang sedikit
           lebih lebar. Dengan 10px sisanya 130,5px. */
        .fyj-rinci .fyj-lanjut-aksi > .dsb-tombol,
        .fyj-rinci .fyj-catat-aksi > .dsb-tombol { padding-left: 10px; padding-right: 10px; }

        /* Di bawah 21rem: satu kolom.

           Dua kolom butuh 2 x (113,8 + 22) + 8 = 279,6px petak, yaitu kartu
           selebar 325,6px; 21rem (336px) ambang terdekat di atasnya. Di 390px
           kartunya 315px — di bawah ambang, jadi satu kolom, dan terukur
           tidak ada satu pun nama yang meluber. */
        @container lanjut (max-width: 21rem) {
            .fyj-rinci .fyj-lanjut-aksi { grid-template-columns: minmax(0, 1fr); }
        }
        .fyj-rinci .fyj-lanjut-aksi > .dsb-tombol.is-utama { grid-column: 1 / -1; }

        /* Tombol terakhir yang akan tertinggal SENDIRIAN di barisnya ikut
           melebar penuh. Dua bentuknya dipisah karena CSS tidak bisa
           menghitung baris sendiri: sesudah satu tombol melebar penuh,
           ganjil-genapnya tidak lagi menjawab "siapa yang sendirian".

             - ada tombol utama + tepat dua anak  -> yang kedua sendirian
             - tanpa tombol utama + satu anak     -> ia sendirian

           Susunan anaknya berubah-ubah: tombol utama hilang saat panel catat
           panggilan terbuka, dan "Tulis catatan" hilang saat panel catatan
           terbuka. Jadi empat susunan yang mungkin, dan tidak satu pun boleh
           meninggalkan separuh baris kosong. */
        .fyj-rinci .fyj-lanjut-aksi:has(> .dsb-tombol.is-utama):has(> :nth-child(2):last-child) > :last-child,
        .fyj-rinci .fyj-lanjut-aksi:not(:has(> .dsb-tombol.is-utama)):has(> :nth-child(1):last-child) > :last-child {
            grid-column: 1 / -1;
        }

        .fyj-rinci .fyj-catat { display: flex; flex-direction: column; gap: 8px; margin-top: 12px; }
        .fyj-rinci .fyj-catat textarea.dsb-isian { min-height: 92px; resize: vertical; }
        /* Simpan MELAR, Batal seukuran katanya.

           Deret mengalir meninggalkan 27px kosong di kanan "Batal" (terukur
           di 1280), dan kisi dua kolom sama lebar tidak bisa dipakai: sel
           152,5px tidak cukup untuk "Simpan panggilan" yang butuh 166,5.
           `1fr auto` menjawab keduanya sekaligus — dan kebetulan juga
           menyatakan mana yang dimaksudkan. */
        .fyj-rinci .fyj-catat-aksi {
            display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 8px;
        }

        /* Catatan telepon digambar sebagai KUTIPAN, bukan paragraf biasa:
           isinya ditulis orang lain pada waktu lain, dan garis di kiri itulah
           yang memisahkannya dari kalimat aplikasi di sekitarnya. */
        .fyj-rinci .fyj-catatan {
            margin: 12px 0 0; padding: 10px 13px;
            border-left: 3px solid #d97706; border-radius: 0 10px 10px 0;
            background: rgba(217, 119, 6, .07);
            color: #78350f; font-size: .86rem; line-height: 1.55;
            white-space: pre-line; word-break: break-word;
        }
        .fyj-rinci .fyj-lanjut-hampa {
            display: flex; align-items: center; gap: 7px;
            margin: 12px 0 0; color: var(--dsb-redup); font-size: .82rem; font-weight: 600;
        }

        /* ===== RIWAYAT PANGGILAN =====

           Deret baris, bukan tabel: isinya dua sampai lima baris dan panjang
           catatannya berbeda-beda, sementara tabel menuntut tiap kolom selebar
           isi terpanjangnya di seluruh baris — lencana hasil yang 180px
           memaksa kolom waktu menyempit di kartu selebar 430px. */
        .fyj-rinci .fyj-tl-riwayat {
            list-style: none; margin: 0; padding: 0;
            display: grid; gap: 8px;
        }
        .fyj-rinci .fyj-tl-baris {
            display: flex; flex-direction: column; gap: 5px;
            padding: 9px 11px; border-radius: 11px;
            box-shadow: inset 0 0 0 1px rgba(15, 23, 42, .07);
            background: rgba(255, 255, 255, .55);
        }
        /* Lencana dan waktunya sebaris SELAMA MUAT, lalu membungkus. Keduanya
           menjawab pertanyaan yang sama ("panggilan yang mana ini"), jadi
           memisahkannya ke dua baris tetap sesudah ada ruang membuat tiap
           riwayat setinggi empat baris tanpa sebab. */
        .fyj-rinci .fyj-tl-kepala {
            display: flex; flex-wrap: wrap; align-items: center; gap: 6px 9px;
            min-width: 0;
        }
        /* .dsb-lencana memakai white-space: nowrap, dan "Nomornya salah atau
           tidak aktif" selebar 214px. Di kartu 310px ia mendorong barisnya
           melewati tepi — gulir mendatar yang tidak akan terbaca sebagai cacat
           kartunya, melainkan sebagai cacat halamannya. */
        .fyj-rinci .fyj-tl-kepala > .dsb-lencana {
            white-space: normal; text-align: left; max-width: 100%;
        }
        .fyj-rinci .fyj-tl-waktu { font-size: .78rem; font-weight: 700; color: var(--dsb-redup); }
        .fyj-rinci .fyj-tl-janji {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: .78rem; font-weight: 700; color: #92400e;
        }
        .fyj-rinci .fyj-tl-catatan {
            font-size: .84rem; line-height: 1.5; color: var(--dsb-teks);
            white-space: pre-line; word-break: break-word;
        }

        /* Medan tanggal yang MUNCUL hanya saat hasilnya menuntutnya. Jaraknya
           ikut di sini, bukan di .fyj-catat: ia anak <template>, jadi gap
           induknya tidak berlaku sampai Alpine menanamnya. */
        .fyj-rinci .fyj-tl-tanggal { display: flex; flex-direction: column; gap: 8px; }
        .fyj-rinci .fyj-tl-borang select.dsb-isian { cursor: pointer; }

        /* ===== TOMBOL SALIN =====

           Kode voucher dan nomor WhatsApp: keduanya diketik ulang di tempat
           lain, dan satu huruf salah pada yang pertama berarti potongannya
           gagal di langkah terakhir. Bentuknya MENIRU yang digantikannya —
           .orcha-kode tetap terbaca sebagai nomor, bukan sebagai tombol
           berwarna — dan yang menandainya bisa ditekan cuma kursornya dan
           ikonnya yang berganti centang sesudah tersalin. */
        /* Tombol salin TIDAK mewarisi hurufnya sama sekali.

           Bentuk lamanya `font: inherit`, dimaksudkan untuk "membuang huruf
           bawaan tombol". Shorthand itu menulis ulang EMPAT hal sekaligus,
           dan ketiganya yang tidak dimaksudkan semuanya terukur salah:

             font-size   -> menimpa `.fyj-kode { font-size: .8rem }` yang
                            tertulis di atasnya (kekhususan sama, yang
                            belakangan menang). Kodenya tergambar 14,4px di
                            antara lencana 10,88px, dan pilnya 28,3px di
                            antara pil-pil 26px — satu pil yang menjulang
                            2px di tengah barisnya.
             font-family -> menimpa monospace punya `.orcha-kode`. Kode yang
                            dibacakan lewat telepon justru yang paling butuh
                            monospace: di sana 0 dan O, 1 dan l harus beda.
             font-weight -> menimpa 700 punya `.orcha-kode`. Satu-satunya
                            pil tidak tebal di barisan pil tebal.

           Tidak ada yang perlu diwarisi: `.orcha-kode` sudah menentukan
           keluarga dan ketebalan, `.fyj-kode` sudah menentukan ukuran, dan
           gaya pembuat peramban kalah dari keduanya tanpa dibantu. Yang
           benar-benar perlu dibuang dari tombolnya cuma garis tepinya. */
        .fyj-rinci .fyj-salin { border: 0; cursor: pointer; }
        .fyj-rinci .fyj-salin:hover { filter: brightness(.97); }
        .fyj-rinci .fyj-salin-teks {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 0; border: 0; background: none; cursor: pointer;
            /* font-size IKUT diwarisi di sini — beda dengan .fyj-salin di
               atas. Tombol ini memang harus segelap dan sebesar teks di
               sekitarnya (nomor WhatsApp di dalam daftar data), jadi yang
               dilarang cuma shorthand-nya, bukan pewarisannya. */
            font-family: inherit; font-size: inherit; font-weight: inherit;
            line-height: inherit; color: inherit; text-align: inherit;
        }
        .fyj-rinci .fyj-salin-teks > i.bi { font-size: .82rem; color: var(--dsb-redup); }
        .fyj-rinci .fyj-salin-teks:hover > i.bi { color: #0284c7; }

        /* ===== AKSI DI KARTU PAKET =====

           Di DALAM kartunya, di kaki, dan memenuhi lebarnya. Kartu paket
           selebar 318px di ponsel: dua tombol berdampingan tinggal 151px
           masing-masing, dan "Daftarkan dengan paket ini" terpotong jadi
           "Daftarkan dengan paket…" — tepat bagian yang memberi tahu paket
           MANA yang akan terisi. */
        .fyj-rinci .fyj-paket-aksi {
            display: grid; gap: 8px; margin-top: 12px;
            padding-top: 11px; border-top: 1px solid rgba(15, 23, 42, .08);
        }
        .fyj-rinci .fyj-paket-aksi .dsb-tombol { width: 100%; }

        /* ===== Nama tombol bilah: TIGA bentuk, ambangnya DIUKUR =====

           Tidak satu pun dari angka di bawah ini bisa dilihat. `.dsb-tombol`
           memakai white-space: nowrap, jadi nama yang kepanjangan TIDAK
           membuat tombolnya lebih tinggi dan TIDAK memunculkan elipsis — ia
           cuma keluar dari tepinya, sementara ketujuh angka penjaga tetap
           melaporkan BERSIH. Dan `scrollWidth > clientWidth` pun BUTA di
           sini: tombolnya overflow: visible, sehingga scrollWidth sama
           persis dengan clientWidth walaupun hurufnya meluber. Yang
           menangkapnya membandingkan jumlah lebar ANAK-anaknya dengan lebar
           dalam tombolnya — probe yang ditulis khusus putaran ini.

           Terukur (huruf .86rem/700; isi = ikon + jarak 8px, lebar tombol =
           isi + padding 36px + garis 2px):

               Kembali           72    Cetak lembar        150
               WhatsApp          80    Jadikan pesanan     168
               Cetak            101    Cetak lembar telepon    207
               Daftarkan        125    Daftarkan jadi pesanan  217
               Daftar peserta   160    Chat WhatsApp           168

           Dari situ tiga pita, dan tiap ambangnya hasil pembagian, bukan
           pilihan dari daftar breakpoint bawaan:

             >=60rem  nama PENUH. Empat tombol 217px + tiga jarak 8px +
                      padding bilah 32px = 926px, jadi 960px memberi sisa
                      8px per tombol.
             48-60rem dua nama terpanjang DIPENDEKKAN. Di 48rem tombolnya
                      (768-56)/4 = 178px, cukup untuk 168 tapi tidak untuk
                      217 — dan pita inilah layar yang paling sering
                      dipakai: 1280 bersidebar menyisakan bilah 880px.
                      Tanpa pita ini, di situ tergambar "Daftarkan jadi
                      pesana" dengan huruf terakhir di luar tombolnya.
                      Benar-benar terukur putaran ini, dan lolos dari
                      ketujuh angka.
             <48rem   nama PENDEK. Di 390px separuh baris cuma menyisakan
                      113px di dalam tombol; "Daftar peserta" butuh 122.

           Dipendekkan, bukan dipotong: "Daftarkan jadi pesana" terbaca
           sebagai layar rusak, sedangkan "Jadikan pesanan" dan "Kembali"
           tetap kalimat utuh — dan ikon di kirinya (panah, printer, orang
           bertambah) sudah menyatakan sisanya. */
        @container bilah-aksi (max-width: 59.98rem) {
            .fyj-rinci .fyj-bilah .fyj-kata-penuh { display: none; }
        }
        @container bilah-aksi (min-width: 60rem) {
            .fyj-rinci .fyj-bilah .fyj-kata-potong { display: none; }
        }
        @container bilah-aksi (max-width: 47.98rem) {
            .fyj-rinci .fyj-bilah .fyj-kata-potong,
            .fyj-rinci .fyj-bilah .fyj-kata-lebar { display: none; }
        }
        @container bilah-aksi (min-width: 48rem) {
            .fyj-rinci .fyj-bilah .fyj-kata-sempit { display: none; }
        }

        /* Berempat sebaris sudah mulai 38rem, bukan 48rem bersama.

           Ambang bersama diukur untuk nama Detail Sewa. Di sini, pada pita
           nama PENDEK, tombol 138px sudah cukup untuk yang terpanjang
           ("Daftarkan", butuh 125): 4 x 138 + 3 x 8 + 32 = 608px = 38rem.
           Mewarisi 48rem berarti tablet 768px (bilahnya 683px) menggambar
           DUA tombol selebar 323px untuk kata "Cetak" yang cuma butuh 101 —
           dua baris perkakas, dan 222px kosong di dalam satu tombol.
           Terukur dalam putaran ini.

           Di bawah 38rem tetap dua-dua: berempat di 390px menyisakan 65px
           per tombol, tidak cukup untuk satu kata pun. */
        @container bilah-aksi (min-width: 38rem) and (max-width: 47.98rem) {
            .fyj-rinci .fyj-bilah .orcha-bilah-isi:has(> :nth-child(4):last-child) > .dsb-tombol {
                flex: 1 1 calc(25% - 6px); min-width: 0; justify-content: center;
            }
        }

        /* ===== LEMBAR CETAK =====

           Yang dicetak BAHAN BICARANYA, bukan tangkapan layar aplikasi.
           Dibuang: bilah samping, bilah atas, semua tombol, panel ketik, dan
           kartu yang isinya tindakan. Yang tinggal: siapa orangnya, jawaban
           kuisnya, destinasinya, paket yang cocok, dan riwayat panggilannya.

           Kartunya dipaksa tampil SATU LAJUR dan tanpa bayangan — tata letak
           dua tumpukan lahir dari lebar layar, dan di kertas A4 ia memotong
           kartu di tengah halaman. */
        @media print {
            body { background: #fff !important; }

            .dsb-sidebar, .dsb-topbar, #sidebar, .sidebar, .topbar,
            .fyj-rinci .fyj-bilah,
            .fyj-rinci .fyj-lanjut-aksi,
            .fyj-rinci .fyj-catat,
            .fyj-rinci .fyj-paket-aksi,
            .fyj-rinci .dsb-kosong .dsb-tombol,
            .ts-modal-back, .ts-modal { display: none !important; }

            .fyj-rinci .fyj-susun { display: block !important; }
            .fyj-rinci .dsb-kartu {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
                break-inside: avoid;
                margin-bottom: 10px !important;
            }

            /* Deret kartu paket jadi daftar menurun: tiga kartu 78% di satu
               jalur geser mendatar tidak punya arti di kertas — yang kedua
               dan ketiga tercetak di luar halaman. */
            .fyj-rinci .fyj-paket-deret {
                display: block !important;
                overflow: visible !important;
            }
            .fyj-rinci .fyj-paket {
                width: auto !important;
                break-inside: avoid;
                margin-bottom: 8px;
            }

            /* Tombol salin tercetak sebagai teks biasa: kodenya yang penting,
               bukan bahwa ia bisa ditekan. */
            .fyj-rinci .fyj-salin-teks > i.bi { display: none !important; }
        }

        /* ===== JEJAK NOMOR INI ===== */
        .fyj-rinci .fyj-jejak-judul {
            display: flex; align-items: center; gap: 7px;
            margin: 0 0 9px; font-size: .78rem; font-weight: 800;
            text-transform: uppercase; letter-spacing: .04em; color: var(--dsb-redup);
        }
        .fyj-rinci .fyj-jejak-judul + .fyj-jejak { margin-bottom: 16px; }
        .fyj-rinci .fyj-jejak:last-child { margin-bottom: 0; }
        .fyj-rinci .fyj-jejak { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
        .fyj-rinci .fyj-jejak-butir {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 9px 11px; border-radius: 11px;
            box-shadow: inset 0 0 0 1px rgba(15, 23, 42, .07);
            background: rgba(255, 255, 255, .55);
        }
        .fyj-rinci .fyj-jejak-kode { flex: 0 0 auto; text-decoration: none; }
        .fyj-rinci .fyj-jejak-teks { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .fyj-rinci .fyj-jejak-nama {
            font-size: .85rem; font-weight: 700; color: var(--dsb-teks);
            overflow-wrap: break-word;
        }
        .fyj-rinci .fyj-jejak-ket { font-size: .76rem; color: var(--dsb-redup); font-weight: 600; }
        @media (max-width: 479.98px) {
            /* Kode 108px + nama di sampingnya menyisakan 160px untuk nama
               paket sepanjang "Open Trip Labuan Bajo 3H2M" — pecah empat
               baris. Ditumpuk, keduanya dapat lebar penuh. */
            .fyj-rinci .fyj-jejak-butir { flex-direction: column; gap: 6px; }
        }

        /* ===== PAKET YANG COCOK =====
           Deret kartu, bukan tabel. Tiap paket punya lima baris keterangan
           yang panjangnya berbeda-beda; tabel memaksa kolom harga selebar
           kolom nama paket, dan nama paket yang panjang memecah semuanya. */
        .fyj-rinci .fyj-paket-deret {
            display: grid; gap: 12px;
            grid-template-columns: repeat(auto-fill, minmax(236px, 1fr));
        }
        .fyj-rinci .fyj-paket {
            display: flex; flex-direction: column; gap: 7px;
            padding: 13px 14px; border-radius: 14px;
            background: rgba(255, 255, 255, .62);
            box-shadow: inset 0 0 0 1px rgba(15, 23, 42, .08);
        }
        .fyj-rinci .fyj-paket-nama {
            margin: 0; font-size: .92rem; font-weight: 800; line-height: 1.35;
            color: var(--dsb-teks); overflow-wrap: break-word;
        }
        .fyj-rinci .fyj-paket-meta {
            display: flex; flex-wrap: wrap; gap: 4px 12px; margin: 0;
            font-size: .76rem; font-weight: 600; color: var(--dsb-redup);
        }
        .fyj-rinci .fyj-paket-meta span { display: inline-flex; align-items: center; gap: 5px; }
        .fyj-rinci .fyj-paket-cocok {
            display: flex; align-items: flex-start; gap: 7px; margin: 0;
            font-size: .79rem; line-height: 1.45; color: #166534;
        }
        .fyj-rinci .fyj-paket-cocok > i.bi { flex: 0 0 auto; margin-top: .14em; color: #16a34a; }
        .fyj-rinci .fyj-paket-cocok > span { min-width: 0; overflow-wrap: break-word; }
        /* Harga didorong ke BAWAH kartu, dan kartunya setinggi yang tertinggi
           di barisnya — jadi harga semua paket berbaris pada garis yang sama.
           Tanpa margin-top: auto ia melayang di tengah dan mata harus
           mencarinya ulang di tiap kartu. */
        .fyj-rinci .fyj-paket-harga {
            margin: auto 0 0; padding-top: 4px;
            font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif;
            font-size: 1.02rem; font-weight: 800; color: var(--dsb-teks);
            white-space: nowrap;
        }
        .fyj-rinci .fyj-paket-harga span { font-size: .74rem; font-weight: 600; color: var(--dsb-redup); }
        .fyj-rinci .fyj-paket-berangkat {
            display: flex; align-items: flex-start; gap: 7px; margin: 0;
            padding: 7px 10px; border-radius: 10px;
            background: rgba(100, 116, 139, .1);
            font-size: .77rem; font-weight: 600; line-height: 1.4; color: #475569;
        }
        .fyj-rinci .fyj-paket-berangkat > i.bi { flex: 0 0 auto; margin-top: .14em; }
        .fyj-rinci .fyj-paket-berangkat > span { min-width: 0; }
        .fyj-rinci .fyj-paket-berangkat.is-ada { background: rgba(2, 132, 199, .1); color: #075985; }
        /* Penuh: merah bertint. Bukan abu seperti "tanggalnya belum dibuka" —
           keduanya sama-sama "tidak bisa dijual hari ini", tetapi yang satu
           menunggu dibuka dan yang satu sudah habis, dan staf yang menelepon
           mengatakan dua kalimat yang berbeda. #991b1b di atas tint merah 10%
           terukur 7,20:1. */
        .fyj-rinci .fyj-paket-berangkat.is-penuh { background: rgba(220, 38, 38, .1); color: #991b1b; }
        .fyj-rinci .fyj-paket-kaki {
            display: flex; align-items: flex-start; gap: 8px;
            margin: 14px 0 0; padding-top: 12px;
            border-top: 1px dashed rgba(15, 23, 42, .12);
            font-size: .79rem; line-height: 1.5; color: var(--dsb-redup);
        }
        .fyj-rinci .fyj-paket-kaki > i.bi { flex: 0 0 auto; margin-top: .14em; }
        .fyj-rinci .fyj-paket-kaki > span { min-width: 0; }
    </style>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
