@section('title')
Absensi Hari H || lemon
@stop

<div>
    {{-- Kerangka mengikuti Pesanan Toko (bahasa rupa dsb-*), sama seperti
         Bagi Kursi & Kamar yang jadi pasangannya.

         Sebelumnya layar ini memakai kartu Bootstrap polos: kepala setinggi
         seperempat layar dengan separuh kanannya kosong, kotak cari sendirian
         di satu kartu, lalu daftar nama yang menaruh SELURUH isinya di tepi
         kiri — di 1280px itu menyisakan lajur putih selebar 900px di kanan
         tiap baris. Bukan soal selera: yang dicari mata di hari H adalah
         kursi, kamar, dan titik jemput orang yang berdiri di depannya, dan
         ketiganya dulu berdesakan jadi satu kalimat kecil abu-abu.

         Kartu tab dipakai bersama lewat partial — satu rupa, satu definisi. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    {{-- Gayanya ditulis di sini, bukan di berkas Vite.

         Dua sebab, dan yang kedua yang menentukan: aset build tidak ikut
         deploy di server ini, jadi CSS dari Vite tidak sampai ke peramban —
         dan layar yang dipakai di parkiran tidak boleh kehilangan rupanya di
         tempat yang justru paling sulit diperbaiki.

         Yang hidup di sini HANYA yang tidak ada di bahasa rupa dasbor. --}}
    <style>
        /* ===== Palang jumlah yang menempel di atas daftar ==========

           Angka "sudah berapa" ditanya terus-menerus, dan menggulir ke atas
           untuk melihatnya berarti kehilangan posisi di daftar 44 nama.

           Palangnya BUKAN anak .dsb-kartu, dan itu bukan kelalaian: .dsb-kartu
           memakai overflow:hidden untuk memotong sudutnya, dan ancestor
           ber-overflow membuat position:sticky berhenti bekerja terhadap
           layar — tanpa satu pun galat, palangnya cuma ikut menggulir pergi.
           Jadi ia duduk SEBELAH kartunya, dengan sudut bawah disiku dan kartu
           daftarnya kehilangan sudut atas, sehingga keduanya terbaca sebagai
           satu kartu. */
        .hh-blok { display: flex; flex-direction: column; min-width: 0; }

        .hh-lekat {
            position: sticky;
            top: 0;
            z-index: 6;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            padding: 13px clamp(14px, 2vw, 18px);
            background: #fff;
            border: 1px solid var(--dsb-tepi);
            border-bottom-color: #f1f5f9;
            border-radius: 18px 18px 0 0;
        }

        .hh-daftar {
            border-top: 0;
            border-top-left-radius: 0;
            border-top-right-radius: 0;
        }

        .hh-lekat-teks { flex: 1 1 14rem; min-width: 0; }
        .hh-lekat-teks b { display: block; font-size: 1rem; font-weight: 800; color: var(--dsb-tinta); }
        .hh-lekat-teks span { display: block; font-size: .76rem; color: #94a3b8; }

        /* Kotak cari duduk DI DALAM palang, bukan di kartunya sendiri.

           Satu-satunya saringan yang berupa isian; diberi kartu sendiri ia
           menempati satu baris penuh dan menyisakan lubang selebar dua
           pertiga layar di kanannya. Di sini ia justru mengisi sisa palang,
           dan ikut menempel — mencari nama tidak lagi menuntut gulir balik
           ke atas. */
        .hh-cari { flex: 0 1 17rem; min-width: 11rem; }

        @media (max-width: 575.98px) {
            .hh-cari { flex: 1 1 100%; }
        }

        /* ===== Bilah perbuatan di ponsel: SATU per baris ===========

           Bentuk bersamanya (.orcha-bilah-isi) menaruh dua tombol sebaris di
           bawah 768px — benar untuk layar yang nama tombolnya pendek, salah
           untuk yang ini. Terukur di 390px: bilahnya 313px, tiap tombol
           kebagian kotak 140px, sementara isi "Daftar Pendaftaran" dan
           "Bagi Kursi & Kamar" masing-masing 145px. Meluber 7px, dan karena
           .dsb-tombol memakai white-space: nowrap, luberannya BUKAN turun
           baris melainkan menindih tombol di sebelahnya — terlihat jelas di
           PNG 390px sebagai dua tulisan yang bertabrakan.

           Ketujuh angka kerapian melaporkan tumpangTindih=0 untuk keadaan
           ini: yang bertabrakan TEKS yang meluber keluar kotaknya, sedangkan
           kotak tombolnya sendiri memang tidak berpotongan.

           Dipendekkan namanya? Tidak: dua dari tiga tombol di sini berujung
           pada singkatan yang sama ("Kursi & Kamar"), dan dua tombol
           bersebelahan dengan nama yang sama lebih merugikan daripada satu
           baris tambahan. Jadi satu per baris — dan di 288px ketiganya muat
           dengan nama penuhnya. */
        @media (max-width: 575.98px) {
            .hh-bilah .orcha-bilah-isi > .dsb-tombol { flex: 1 1 100%; }
        }

        /* ===== Lebar terkecil tabel ================================

           .dsb-tabel bawaannya min-width:720px — angka yang pas untuk
           Pesanan Toko yang punya tujuh kolom. Di sini ia merugikan.

           Terukur di 768px (iPad tegak): lajur isinya 680px, tabelnya tetap
           dipaksa 720px, jadi .dsb-tabel-bungkus menggulir mendatar dan
           kolom "Naik" berhenti di 764px — DI LUAR layar. Tombol centang
           adalah satu-satunya alasan layar ini ada, dan di tablet ia harus
           dicari dengan menggeser. Di lebar itu dua kolom ber-.k-lebar
           sudah disembunyikan, jadi yang tersisa cuma empat kolom dan 680px
           lebih dari cukup — 720px-nya warisan, bukan kebutuhan.

           DIBUNGKUS @media (min-width: 768px), dan itu bukan kehati-hatian
           berlebih — tanpanya aturan ini MEMBATALKAN mode kartu. Di bawah
           768px dasbor-gaya menyetel .dsb-tabel { min-width: 0 } supaya
           tabelnya jadi tumpukan kartu; kekhususan .hh-tabel sama persis
           dengan .dsb-tabel (satu kelas), dan blok gaya ini ditulis SESUDAH
           dasbor-gaya — jadi pada seri yang sama, yang belakangan menang,
           media query atau bukan. Terukur di 390px: tabelnya tetap selebar
           640px di dalam lajur 314px, dan isi kolom Bus/Kamar/Titik jemput
           berhenti di x=602..643 — di luar layar, hanya terjangkau dengan
           menggeser. Jebakan yang sama pernah menggigit di layar Bagi Kursi
           & Kamar. */
        @media (min-width: 768px) {
            .hh-tabel { min-width: 620px; }
        }

        /* ===== Angka uang di kartu sempit ==========================

           Terukur, bukan dikira: di 1280px dengan bilah samping terbuka,
           kartu k-3 cuma selebar ~200px dan lajur teksnya ~115px. Pada
           ukuran bawaan .dsb-stat-nilai (1,65rem), "Rp 3.037.500" memakan
           ±150px — ia pecah jadi "Rp" lalu "3.037.500", dan baris keduanya
           TERPOTONG tepi kartu (.dsb-kartu memotong isinya).

           Yang hilang digitnya, dan pembacanya menduga sendiri angka yang
           hilang lalu memakainya untuk menjawab "boleh naik?". Jadi uang
           diperkecil, bukan dipotong — dan tidak pernah pecah dua baris.

           Ketujuh angka kerapian TIDAK melihat ini: teksnya meluber dari
           elemen yang overflow-nya sendiri masih `visible`, dan yang
           memotongnya leluhurnya. Ketahuan dari PNG-nya, lalu dipaku
           dengan probe tepi-leluhur. */
        .hh-uang {
            font-size: clamp(.9rem, 1.2vw, 1.3rem);
            white-space: nowrap;
        }

        /* Baris kedua di dalam sel tabel: "kursi 3" di bawah "Bus 1", catatan
           absen di bawah lencana "Naik 05:10".

           BUKAN .dsb-tabel-samar — yang itu sengaja hilang di layar lebar
           (ia salinan kolom yang disembunyikan). Yang ini keterangan yang
           selalu berlaku, jadi ia harus selalu terbaca. */
        .hh-sub { font-size: .76rem; color: var(--dsb-redup); line-height: 1.35; }

        /* Penanda sel yang memang tidak berisi. Selalu ADA isinya — sel
           kosong membuat mata menduga datanya hilang, bukan belum diisi. */
        .hh-redup { color: #b4bcc8; }

        /* ===== Tombol centang =====================================

           Yang mengetuknya berdiri, bergerak, satu tangan, kadang sambil
           memegang berkas. Target ketuk .dsb-tabel-btn (32/36px) terlalu
           kecil untuk itu: ketukan yang meleset ke baris sebelahnya berarti
           centang pada orang yang salah, dan itu tidak ketahuan sampai
           busnya kurang satu orang.

           BERWARNA SEJAK AWAL, tidak menunggu hover — layar ini dipakai di
           ponsel, dan di sana hover tidak ada. */
        .hh-ketuk {
            flex: 0 0 auto;
            width: 46px;
            height: 46px;
            border-radius: 14px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #64748b;
            font-size: 1.2rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background .15s, border-color .15s, color .15s;
        }

        .hh-ketuk i.bi { display: block; line-height: 1; }
        .hh-ketuk i.bi::before { display: block; line-height: 1; }

        .hh-ketuk.is-hadir {
            background: #16a34a;
            border-color: #15803d;
            color: #fff;
        }

        .hh-ketuk:focus-visible { outline: 2px solid #16a34a; outline-offset: 2px; }

        /* Kolom aksinya dikunci selebar tombolnya supaya tidak ikut melar dan
           meninggalkan petak kosong di ujung kanan tiap baris. */
        .hh-kolom-aksi { width: 76px; text-align: center; }
        .hh-kolom-aksi .hh-ketuk { margin-inline: auto; }

        /* Di lebar kartu (<=767,98px) tombolnya melebar penuh: di sana baris
           berubah jadi kartu, dan tombol 46px yang berdiri sendiri di sudut
           kanan bawah kartu adalah target yang harus DICARI, bukan yang
           langsung ada di bawah jempol. */
        @media (max-width: 767.98px) {
            .hh-kolom-aksi { width: auto; }
            .hh-kolom-aksi .hh-ketuk { width: 100%; border-radius: 12px; gap: 8px; }
            .hh-ketuk-kata { font-size: .82rem; font-weight: 700; }
            /* Jarak atas, menggantikan padding-bottom yang biasanya
               datang dari sel berjudul di atasnya. */
            .hh-kolom-aksi { padding-top: 9px; }
        }

        @media (min-width: 768px) {
            .hh-ketuk-kata { display: none; }
        }

        /* ===============================================================
           RUPA APLIKASI (PWA) — penyesuaian khusus layar ini
           ===============================================================

           Bahasa rupanya datang dari berkas gaya bersama Orcha. Yang perlu
           disesuaikan di sini satu hal, dan ia lahir dari bentuk layar ini
           sendiri: .hh-lekat sengaja MENYATU dengan kartu daftar di bawahnya
           — sudut bawahnya persegi, garis bawahnya nyaris tak terlihat,
           supaya keduanya terbaca sebagai satu kotak dengan kepala yang
           menempel.

           Begitu kartu daftarnya dibuat tembus dan tiap baris jadi kartunya
           sendiri, tidak ada lagi yang bisa disatukan: yang tersisa bilah
           putih bersudut bawah persegi yang menggantung di atas kanvas.
           Jadi di dalam aplikasi ia berdiri sendiri — membulat penuh dan
           mengambang, sama seperti kartu lain. */
        @media (display-mode: standalone) and (max-width: 767.98px) {
            .hh-lekat {
                border: 0; border-radius: 20px; margin-bottom: 10px;
                box-shadow: 0 1px 2px rgba(16, 24, 40, .04), 0 10px 26px -14px rgba(16, 24, 40, .4);
            }
        }
    </style>

    @php
        $hadir = (int) ($ringkasan['hadir'] ?? 0);
        $jumlahPeserta = (int) ($ringkasan['peserta'] ?? 0);
        $belumHadir = (int) ($ringkasan['belum_hadir'] ?? 0);
        $kursiTanpaNama = (int) ($ringkasan['kursi_tanpa_nama'] ?? 0);
        $belumLunas = (int) ($ringkasan['pesanan_belum_lunas'] ?? 0);
        $persen = $jumlahPeserta > 0 ? (int) round($hadir / $jumlahPeserta * 100) : 0;
        $adaSaringan = $this->adaSaringan();
        $targetMuat = 'cari,filterBus,hanyaBelum,bersihkanSaringan,bersihkanCari';

        // Jumlah per bus dihitung dari daftar SEBELUM disaring — angka pada
        // kartu bus yang ikut menyusut saat salah satunya dipilih tidak lagi
        // menjawab "bus mana yang paling banyak belum naik".
        $semuaPeserta = collect($this->data['peserta'] ?? []);
        $jumlahPerBus = $semuaPeserta->groupBy(fn ($satu) => $satu['bus'] ?: '')->map->count();

        // Warna kartu bus berputar, bukan satu warna untuk semua: di hari H
        // tour leader menyebut busnya dengan warna lebih dulu daripada
        // namanya ("yang biru"), dan kartu sewarna semua memaksa membaca
        // tulisannya satu per satu.
        $warnaBus = ['#0284c7', '#7c3aed', '#16a34a', '#d97706', '#db2777', '#0d9488'];
    @endphp

    <div class="dsb">
        {{-- ================== KEPALA ==================
             Bentuknya sama persis dengan Bagi Kursi & Kamar: keduanya layar
             SATU rombongan, dibuka orang yang sama, dan yang pertama dicari
             di keduanya adalah "ini rombongan yang mana". --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Absensi Hari H</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-suitcase-lg me-1"></i>{{ $keberangkatan['paket']['nama'] ?? 'Paket' }}
                    </span>
                    <span class="d-block">
                        <i class="bi bi-calendar-event me-1"></i>Rombongan
                        {{ $keberangkatan['rentang_tanggal'] ?? '—' }}
                        · {{ $ringkasan['pesanan'] ?? 0 }} pemesanan
                    </span>
                </p>
            </div>
        </header>

        {{-- Bilah perbuatan: kartunya sendiri, bukan menumpang kepala.

             Kepala menjawab "ini layar apa", tombol menjawab "apa yang bisa
             saya lakukan". Bentuknya sama dengan Bagi Kursi & Kamar dan
             Detail Pendaftaran — satu .orcha-bilah dari partials/gaya. --}}
        <div class="dsb-kartu orcha-bilah hh-bilah">
            <div class="orcha-bilah-isi">
                <a href="{{ route('admin.orcha.pendaftaran', array_filter([
                        'rombongan' => $keberangkatan['id'] ?? null,
                    ])) }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                    <i class="bi bi-arrow-left"></i><span>Daftar Pendaftaran</span>
                </a>

                <a href="{{ route('admin.orcha.pembagian', $keberangkatanId) }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #0284c7"
                    title="Siapa duduk di kursi mana, dan siapa sekamar dengan siapa">
                    <i class="bi bi-grid-3x3-gap"></i><span>Bagi Kursi &amp; Kamar</span>
                </a>

                {{-- Lembar yang DIBAWA, untuk jaringan yang mati di parkiran.
                     Tanpa ini absensinya bergantung pada sinyal di tempat yang
                     justru paling sering tidak punya sinyal. --}}
                <a href="{{ route('admin.orcha.pembagian.kursi-kamar', $keberangkatanId) }}"
                    class="dsb-tombol is-lembut" style="--ikon: #7c3aed"
                    title="Denah kursi dan pembagian kamar dalam satu berkas, untuk dibawa">
                    {{-- Nama penuh di SEMUA lebar, tanpa bentuk pendek.

                         Bentuk pendeknya ("Kursi & Kamar") dipakai di layar
                         sebelah karena di sana tombolnya berbagi baris berdua.
                         Di sini tombolnya selebar penuh begitu barisnya sempit,
                         jadi tidak ada yang dihemat — dan singkatan itu justru
                         membuatnya kembar dengan tombol "Bagi Kursi & Kamar"
                         tepat di atasnya. Dua tombol bernama sama, satu
                         mencetak dan satu membuka layar lain. --}}
                    <i class="bi bi-file-earmark-pdf"></i><span>Cetak Kursi &amp; Kamar</span>
                </a>
            </div>
        </div>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== ANGKA YANG MENENTUKAN ==================

             Empat angka yang dipakai memutuskan bus boleh jalan atau tidak.
             Dulu keempatnya berdesakan di satu palang: dua jadi lencana kecil
             di ujung kanan, dan dua lagi hanya bisa didapat dengan membuka
             layar lain satu per satu sambil bus menunggu. --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="k-3">
                    <article class="dsb-stat is-utama" style="--c: #16a34a">
                        <span class="dsb-ikon"><i class="bi bi-person-check-fill"></i></span>
                        <p class="dsb-stat-label">Sudah naik</p>
                        <p class="dsb-stat-nilai is-hijau">
                            {{ $hadir }}<span class="dsb-stat-satuan">dari {{ $jumlahPeserta }}</span>
                        </p>
                        <span class="dsb-kemajuan" role="img"
                            aria-label="{{ $persen }} persen rombongan sudah naik">
                            <span style="width: {{ $persen }}%"></span>
                        </span>
                        <p class="dsb-stat-ket">
                            <i class="bi bi-graph-up-arrow"></i>{{ $persen }}% sudah di bus
                        </p>
                    </article>
                </div>

                <div class="k-3">
                    <article class="dsb-stat" style="--c: #ea580c">
                        <span class="dsb-ikon"><i class="bi bi-hourglass-split"></i></span>
                        <p class="dsb-stat-label">Belum naik</p>
                        <p class="dsb-stat-nilai">
                            {{ $belumHadir }}<span class="dsb-stat-satuan">orang</span>
                        </p>
                        <p class="dsb-stat-ket">
                            <i class="bi bi-people"></i>
                            {{ $belumHadir > 0 ? 'Masih ditunggu.' : 'Semua sudah naik.' }}
                        </p>
                    </article>
                </div>

                {{-- Kartunya TETAP ADA walau angkanya nol.

                     Dulu kedua peringatan ini cuma muncul saat angkanya di
                     atas nol, dan akibatnya bukan kerapian: tidak adanya
                     lencana terbaca sama dengan belum sempat memeriksa.
                     "0 kursi belum bernama" adalah jawaban; tidak ada apa-apa
                     di situ bukan jawaban. --}}
                <div class="k-3">
                    <article class="dsb-stat" style="--c: {{ $kursiTanpaNama > 0 ? '#d97706' : '#64748b' }}">
                        <span class="dsb-ikon"><i class="bi bi-person-dash"></i></span>
                        <p class="dsb-stat-label">Kursi belum bernama</p>
                        <p class="dsb-stat-nilai">
                            {{ $kursiTanpaNama }}<span class="dsb-stat-satuan">kursi</span>
                        </p>
                        <p class="dsb-stat-ket">
                            <i class="bi {{ $kursiTanpaNama > 0 ? 'bi-exclamation-triangle' : 'bi-check-circle' }}"></i>
                            {{ $kursiTanpaNama > 0
                                ? 'Terbayar, belum ada namanya.'
                                : 'Semua kursi terbayar sudah ada namanya.' }}
                        </p>
                    </article>
                </div>

                <div class="k-3">
                    <article class="dsb-stat" style="--c: {{ $belumLunas > 0 ? '#dc2626' : '#16a34a' }}">
                        <span class="dsb-ikon"><i class="bi bi-cash-coin"></i></span>
                        <p class="dsb-stat-label">Belum lunas</p>
                        <p class="dsb-stat-nilai hh-uang {{ $belumLunas > 0 ? 'is-merah' : 'is-hijau' }}">
                            {{ $belumLunas > 0 ? ($ringkasan['sisa_tagihan_teks'] ?? 'Rp 0') : 'Rp 0' }}
                        </p>
                        <p class="dsb-stat-ket">
                            <i class="bi {{ $belumLunas > 0 ? 'bi-receipt' : 'bi-check-circle' }}"></i>
                            {{ $belumLunas > 0
                                ? 'Dari '.$belumLunas.' pesanan.'
                                : 'Seluruh pemesanan sudah lunas.' }}
                        </p>
                    </article>
                </div>
            </div>
        </section>

        {{-- ================== SARINGAN SEBAGAI KARTU ==================

             Pil polos diganti kartu berangka, sama seperti Pesanan Toko.
             Yang bertambah bukan rupanya: pil hanya menyebut NAMA busnya,
             sedangkan yang ditanya di parkiran adalah "bus mana yang paling
             banyak belum naik" — dan itu hanya terjawab kalau angkanya ikut
             tertulis di kendalinya sendiri. --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="k-12">
                    <div class="pt-grup-deret"
                        style="--grup-kolom: minmax(0, 2fr) minmax(0, {{ max(2, count($pilihanBus) + 1) }}fr)">
                        <nav class="pt-grup" aria-label="Kehadiran">
                            <div class="pt-grup-kepala">
                                <span class="pt-grup-judul">Kehadiran</span>
                                <span class="pt-grup-ket">Siapa yang ditampilkan</span>
                            </div>
                            <div class="pt-kartu-deret" style="--n: 2">
                                <button type="button" wire:click="$set('hanyaBelum', false)"
                                    style="--c: #7c3aed"
                                    class="pt-kartu-tab {{ $hanyaBelum ? '' : 'is-aktif' }} {{ $jumlahPeserta ? '' : 'is-nol' }}"
                                    aria-pressed="{{ $hanyaBelum ? 'false' : 'true' }}">
                                    <span class="pt-kartu-ikon"><i class="bi bi-people-fill"></i></span>
                                    <span class="pt-kartu-teks">
                                        <span class="pt-kartu-angka">{{ $jumlahPeserta }}</span>
                                        <span class="pt-kartu-label">Semua</span>
                                    </span>
                                </button>

                                <button type="button" wire:click="$set('hanyaBelum', true)"
                                    style="--c: #ea580c"
                                    class="pt-kartu-tab {{ $hanyaBelum ? 'is-aktif' : '' }} {{ $belumHadir ? '' : 'is-nol' }}"
                                    aria-pressed="{{ $hanyaBelum ? 'true' : 'false' }}">
                                    <span class="pt-kartu-ikon"><i class="bi bi-hourglass-split"></i></span>
                                    <span class="pt-kartu-teks">
                                        <span class="pt-kartu-angka">{{ $belumHadir }}</span>
                                        <span class="pt-kartu-label">Belum naik</span>
                                    </span>
                                </button>
                            </div>
                        </nav>

                        {{-- Kelompok bus muncul hanya kalau pembagiannya sudah ada.

                             Rombongan yang belum dibagi busnya tidak punya apa
                             pun untuk dipilih di sini, dan satu kartu "Semua
                             bus" yang berdiri sendirian adalah kendali yang
                             tidak mengendalikan apa-apa. Tanpa kelompok kedua,
                             kelompok pertama melebar penuh dengan sendirinya
                             (lihat .pt-grup-deret:has di kartu-tab-gaya). --}}
                        @if ($pilihanBus !== [])
                            <nav class="pt-grup" aria-label="Bus">
                                <div class="pt-grup-kepala">
                                    <span class="pt-grup-judul">Bus</span>
                                    <span class="pt-grup-ket">Satu tour leader satu bus</span>
                                </div>
                                <div class="pt-kartu-deret" style="--n: {{ count($pilihanBus) + 1 }}"
                                    x-data x-init="const t = $el.querySelector('.is-aktif'); if (t) $el.scrollLeft = t.offsetLeft - 8">
                                    <button type="button" wire:click="$set('filterBus', '')"
                                        style="--c: #475569"
                                        class="pt-kartu-tab {{ $filterBus === '' ? 'is-aktif' : '' }}"
                                        aria-pressed="{{ $filterBus === '' ? 'true' : 'false' }}">
                                        <span class="pt-kartu-ikon"><i class="bi bi-grid-fill"></i></span>
                                        <span class="pt-kartu-teks">
                                            <span class="pt-kartu-angka">{{ $jumlahPeserta }}</span>
                                            <span class="pt-kartu-label">Semua bus</span>
                                        </span>
                                    </button>

                                    @foreach ($pilihanBus as $nomor => $bus)
                                        <button type="button" wire:click="$set('filterBus', @js($bus))"
                                            style="--c: {{ $warnaBus[$nomor % count($warnaBus)] }}"
                                            class="pt-kartu-tab {{ $filterBus === $bus ? 'is-aktif' : '' }}"
                                            aria-pressed="{{ $filterBus === $bus ? 'true' : 'false' }}">
                                            <span class="pt-kartu-ikon"><i class="bi bi-bus-front-fill"></i></span>
                                            <span class="pt-kartu-teks">
                                                <span class="pt-kartu-angka">{{ $jumlahPerBus[$bus] ?? 0 }}</span>
                                                <span class="pt-kartu-label">{{ $bus }}</span>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </nav>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== DAFTAR ORANGNYA ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="k-12 hh-blok" wire:loading.class="dsb-sedang-muat" wire:target="{{ $targetMuat }}">
                    <div class="hh-lekat">
                        <span class="dsb-ikon is-kecil" style="--c: #16a34a"><i class="bi bi-person-check"></i></span>

                        <div class="hh-lekat-teks">
                            <b>{{ $hadir }} dari {{ $jumlahPeserta }} naik</b>
                            {{-- Jumlah SETELAH disaring disebut terpisah: "12 dari 44" pada
                                 daftar yang sedang disaring per bus terbaca sebagai seluruh
                                 rombongan. --}}
                            <span>
                                @if ($adaSaringan)
                                    Menampilkan {{ $jumlahTersaring }} dari {{ $jumlahPeserta }} peserta.
                                @else
                                    Seluruh rombongan, dari {{ $ringkasan['pesanan'] ?? 0 }} pemesanan.
                                @endif
                            </span>
                        </div>

                        <div class="hh-cari">
                            @include('livewire.pages.admin.orcha.partials.cari', [
                                'petunjuk' => 'Cari nama, pemesan, atau kode…',
                                'rupa' => 'dsb',
                            ])
                        </div>

                        @if ($adaSaringan)
                            <button type="button" wire:click="bersihkanSaringan"
                                class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                title="Tampilkan seluruh rombongan lagi">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                <span class="d-none d-sm-inline">Tampilkan semua</span>
                            </button>
                        @endif

                        <span class="dsb-chip" wire:loading.inline-flex wire:target="{{ $targetMuat }}">
                            <span class="dsb-putar is-kecil"></span>Memuat…
                        </span>
                    </div>

                    <div class="dsb-kartu hh-daftar">
                        @if ($peserta === [])
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon">
                                    <i class="bi {{ $adaSaringan ? 'bi-funnel' : 'bi-people' }}"></i>
                                </span>
                                @if ($adaSaringan)
                                    <p class="dsb-kosong-judul">Tidak ada peserta yang cocok dengan saringan ini.</p>
                                    <p class="dsb-kosong-ket">Coba ubah kata kunci, atau pilih bus yang lain.</p>
                                    <button type="button" wire:click="bersihkanSaringan" class="dsb-tombol is-utama" style="margin-top: 14px;">
                                        <i class="bi bi-x-circle"></i><span>Kosongkan saringan</span>
                                    </button>
                                @elseif ($kursiTanpaNama > 0)
                                    <p class="dsb-kosong-judul">Nama peserta belum didata.</p>
                                    <p class="dsb-kosong-ket">
                                        Rombongan ini tercatat {{ $kursiTanpaNama }} kursi, tetapi belum ada
                                        satu nama pun — sehingga tidak ada yang bisa dicentang di sini.
                                    </p>
                                @else
                                    <p class="dsb-kosong-judul">Belum ada pendaftaran di rombongan ini.</p>
                                    <p class="dsb-kosong-ket">Begitu ada yang mendaftar, namanya muncul di sini.</p>
                                @endif
                            </div>
                        @else
                            <div class="dsb-tabel-bungkus">
                                <table class="dsb-tabel hh-tabel">
                                    <thead>
                                        <tr>
                                            <th>Peserta</th>
                                            <th class="k-sedang">Bus &amp; kursi</th>
                                            <th class="k-lebar">Kamar</th>
                                            <th class="k-lebar">Titik jemput</th>
                                            <th>Keadaan</th>
                                            <th class="hh-kolom-aksi">Naik</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($peserta as $satu)
                                            @php
                                                $sudah = (bool) $satu['hadir'];
                                                $jamNaik = $sudah && $satu['hadir_pada']
                                                    ? \Carbon\Carbon::parse($satu['hadir_pada'])->locale('id')->translatedFormat('H:i')
                                                    : null;
                                            @endphp

                                            {{-- Baris yang sudah naik diberi pita hijau di tepi kiri,
                                                 bukan seluruh barisnya diwarnai: latar hijau penuh pada
                                                 40 baris membuat yang BELUM naik — yang justru dicari —
                                                 jadi yang paling sulit ditemukan. --}}
                                            <tr wire:key="absen-{{ $satu['kunci'] }}"
                                                @class(['is-tanda' => $sudah])
                                                @if ($sudah) style="--c: #16a34a" @endif>
                                                <td>
                                                    <span class="dsb-tabel-utama">
                                                        <span class="dsb-ikon is-kecil" style="--c: {{ $sudah ? '#16a34a' : '#94a3b8' }}">
                                                            <i class="bi {{ $sudah ? 'bi-person-check-fill' : 'bi-person' }}"></i>
                                                        </span>
                                                        <span class="dsb-tabel-teks">
                                                            <span class="dsb-tabel-judul">{{ $satu['nama'] ?: '—' }}</span>
                                                            <span class="dsb-tabel-meta">
                                                                <span class="dsb-lencana is-abu">{{ $satu['kode'] }}</span>
                                                                <span><i class="bi bi-person-badge"></i>{{ $satu['pemesan'] ?: '—' }}</span>
                                                                {{-- Salinan kolom yang disembunyikan di layar sempit. --}}
                                                                <span class="dsb-tabel-samar">
                                                                    <i class="bi bi-geo-alt"></i>{{ $satu['titik_jemput'] ?: 'Titik jemput belum dipilih' }}
                                                                </span>
                                                            </span>
                                                        </span>
                                                    </span>
                                                </td>

                                                <td class="k-sedang" data-judul="Bus &amp; kursi">
                                                    @if ($satu['bus'] || $satu['kursi'])
                                                        <span class="dsb-tabel-teks">
                                                            <span class="dsb-tabel-angka">{{ $satu['bus'] ?: 'Bus belum dibagi' }}</span>
                                                            <span class="hh-sub">
                                                                {{ $satu['kursi'] ? 'kursi '.$satu['kursi'] : 'kursi belum dipilih' }}
                                                            </span>
                                                        </span>
                                                    @else
                                                        <span class="dsb-tabel-angka hh-redup">—</span>
                                                    @endif
                                                </td>

                                                <td class="k-lebar" data-judul="Kamar">
                                                    <span class="dsb-tabel-angka {{ $satu['kamar'] ? '' : 'hh-redup' }}">
                                                        {{ $satu['kamar'] ?: '—' }}
                                                    </span>
                                                </td>

                                                <td class="k-lebar" data-judul="Titik jemput">
                                                    <span class="{{ $satu['titik_jemput'] ? '' : 'hh-redup' }}">
                                                        {{ $satu['titik_jemput'] ?: '—' }}
                                                    </span>
                                                </td>

                                                <td data-judul="Keadaan">
                                                    @if ($sudah)
                                                        <span class="dsb-tabel-teks">
                                                            <span class="dsb-lencana is-hijau">
                                                                <i class="bi bi-check-circle-fill"></i>Naik{{ $jamNaik ? ' '.$jamNaik : '' }}
                                                            </span>
                                                            @if ($satu['catatan_absen'])
                                                                <span class="hh-sub">{{ $satu['catatan_absen'] }}</span>
                                                            @endif
                                                        </span>
                                                    @else
                                                        <span class="dsb-lencana is-abu">
                                                            <i class="bi bi-hourglass"></i>Belum naik
                                                        </span>
                                                    @endif
                                                </td>

                                                {{-- Tanpa dialog konfirmasi, dan itu disengaja: mencentang
                                                     kehadiran bukan tindakan merusak — salah centang
                                                     dibetulkan dengan satu ketuk lagi di baris yang sama.
                                                     Dialog berarti dua ketuk per orang untuk 44 orang sambil
                                                     bus menunggu, dan yang terjadi berikutnya bukan admin
                                                     lebih hati-hati melainkan absensinya tidak dipakai. --}}
                                                {{-- TANPA wire:loading.attr="disabled".

                                                     Mematikannya butuh wire:target yang menyebut
                                                     parameternya, dan parameternya lewat @js — tanda
                                                     kutipnya tertulis sebagai &quot; di dalam atribut.
                                                     Target yang tidak terbaca Livewire bisa berarti
                                                     SELURUH 44 tombol mati setiap kali satu nama
                                                     dicentang, dan di hari H itu lebih merugikan
                                                     daripada ketukan kedua yang tidak sengaja —
                                                     ketukan kedua aman: Orcha menyimpannya dengan
                                                     updateOrCreate, jadi mengirim nilai yang sama dua
                                                     kali tidak mengubah apa pun. --}}
                                                {{-- SATU-SATUNYA sel tanpa data-judul, dan itu disengaja.

                                                     Di bawah 768px .dsb-tabel mencetak data-judul sebagai
                                                     label kiri dan isinya di kanan. Tombol ini selebar
                                                     penuh, jadi ia tidak muat di sebelah labelnya dan turun
                                                     baris — meninggalkan "NAIK" sendirian dengan ruang
                                                     kosong selebar kartu di kanannya. Terlihat di PNG 390px;
                                                     ketujuh angka kerapian TIDAK menangkapnya karena selnya
                                                     memang berisi, cuma isinya melipat.

                                                     Labelnya dibuang, bukan dilawan dengan kekhususan CSS:
                                                     tombolnya sudah berkata sendiri ("Tandai sudah naik"),
                                                     dan judul kolomnya tetap ada di <thead> untuk mode
                                                     tabel. --}}
                                                <td class="hh-kolom-aksi">
                                                    <button type="button"
                                                        class="hh-ketuk {{ $sudah ? 'is-hadir' : '' }}"
                                                        wire:click="tandai(@js($satu['kunci']), {{ $sudah ? 'false' : 'true' }})"
                                                        aria-pressed="{{ $sudah ? 'true' : 'false' }}"
                                                        title="{{ $sudah ? 'Cabut kehadiran '.$satu['nama'] : $satu['nama'].' sudah naik' }}">
                                                        <i class="bi {{ $sudah ? 'bi-check-lg' : 'bi-circle' }}"></i>
                                                        <span class="hh-ketuk-kata">{{ $sudah ? 'Sudah naik' : 'Tandai sudah naik' }}</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== PEMESANAN & SISA TAGIHANNYA ==================

             Yang memegang daftar ini di parkiran juga ditanya "boleh naik?" oleh
             peserta yang belum melunasi. Tanpa angkanya di sini ia membuka layar
             pesanan satu per satu — belasan pemesanan, sambil bus menunggu. --}}
        @if ($pesanan !== [])
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="pt-daftar-kepala" style="--c: #7c3aed">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-receipt"></i></span>
                            <div class="pt-daftar-judul">
                                <b>Pemesanan di rombongan ini</b>
                                <span>Sisa tagihan masing-masing, untuk pertanyaan “boleh naik?” di parkiran.</span>
                            </div>
                        </div>

                        <div class="dsb-tabel-bungkus">
                            <table class="dsb-tabel hh-tabel">
                                <thead>
                                    <tr>
                                        <th>Pemesan</th>
                                        <th class="k-sedang">Sudah naik</th>
                                        <th class="k-lebar">Kursi belum bernama</th>
                                        <th>Pembayaran</th>
                                        <th style="text-align: right;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pesanan as $satu)
                                        @php $kursiKosong = $satu['jumlah_peserta'] - $satu['nama_terdata']; @endphp

                                        <tr wire:key="pesanan-{{ $satu['id'] }}"
                                            @class(['is-tanda' => ! $satu['lunas']])
                                            @if (! $satu['lunas']) style="--c: #dc2626" @endif>
                                            <td>
                                                <a wire:navigate href="{{ route('admin.orcha.pendaftaran.detail', $satu['id']) }}"
                                                    class="dsb-tabel-utama">
                                                    <span class="dsb-ikon is-kecil" style="--c: {{ $satu['lunas'] ? '#16a34a' : '#dc2626' }}">
                                                        <i class="bi bi-person-badge"></i>
                                                    </span>
                                                    <span class="dsb-tabel-teks">
                                                        <span class="dsb-tabel-judul">{{ $satu['pemesan'] }}</span>
                                                        <span class="dsb-tabel-meta">
                                                            <span class="dsb-lencana is-abu">{{ $satu['kode'] }}</span>
                                                        </span>
                                                    </span>
                                                </a>
                                            </td>

                                            <td class="k-sedang" data-judul="Sudah naik">
                                                <span class="dsb-tabel-angka">
                                                    {{ $satu['hadir'] }} dari {{ $satu['nama_terdata'] }} nama
                                                </span>
                                            </td>

                                            <td class="k-lebar" data-judul="Kursi belum bernama">
                                                @if ($kursiKosong > 0)
                                                    <span class="dsb-lencana is-kuning">
                                                        <i class="bi bi-person-dash"></i>{{ $kursiKosong }} kursi
                                                    </span>
                                                @else
                                                    <span class="dsb-tabel-angka hh-redup">—</span>
                                                @endif
                                            </td>

                                            <td data-judul="Pembayaran">
                                                @if ($satu['lunas'])
                                                    <span class="dsb-lencana is-hijau">
                                                        <i class="bi bi-check-circle-fill"></i>Lunas
                                                    </span>
                                                @else
                                                    <span class="dsb-lencana is-merah">
                                                        <i class="bi bi-cash-coin"></i>Sisa {{ $satu['sisa_teks'] }}
                                                    </span>
                                                @endif
                                            </td>

                                            <td data-judul="Aksi" style="text-align: right;">
                                                <a href="{{ route('admin.orcha.pendaftaran.detail', $satu['id']) }}" wire:navigate
                                                    class="dsb-tabel-btn" title="Buka pesanan {{ $satu['kode'] }}">
                                                    <i class="bi bi-box-arrow-up-right"></i>
                                                </a>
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

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
