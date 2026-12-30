@section('title')
Serah Terima Kendaraan || lemon
@stop

@php
    // Berkas jaminan tersimpan di Orcha, jadi jalurnya dilengkapi asal servernya.
    $asalOrcha = rtrim(str_replace('/api/v1', '', config('orcha.url')), '/');
    $tautanBukti = fn ($jalur) => $jalur
        ? (str_starts_with($jalur, 'http') ? $jalur : $asalOrcha . $jalur)
        : null;
@endphp

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon — patokan yang sama dengan
         Pendaftaran Trip dan Detail sewa. Lembar ini satu-satunya layar Orcha
         yang masih memakai kartu Bootstrap polos, dan bedanya terbaca: kartu
         tanpa kepala berikon, ubin angka rata tanpa penanda warna, dan tombol
         yang bentuknya bukan bentuk tombol di layar sebelahnya.

         Kelas orcha-* disisakan untuk yang memang khas Orcha: chip cakupan,
         medan berkotak, rincian tagihan, lencana kondisi. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    <style>
        /* Gaya khusus lembar Serah Terima. Inline, bukan lewat Vite:
           public/build di-gitignore, jadi berkas hasil bangunan tidak pernah
           sampai ke server. */

        /* Label sedikit lebih rapat daripada bawaan dsb: lembar ini punya
           dua kolom isian yang gunanya memang dibandingkan menyamping, dan
           jarak label yang lebih longgar membuat baris kiri dan kanan tidak
           berangkat dari garis yang sama begitu salah satunya berketerangan. */
        .sw-serah .dsb-label { margin-bottom: .35rem; }

        /* Keterangan di bawah isian. Bentuk .form-text punya ukuran dan warna
           Bootstrap; berdampingan dengan .dsb-isian ia terbaca sebagai sisa
           halaman lama yang belum ikut dikerjakan. Sama persis dengan
           .sw-bantu di Detail Sewa — dua layar bersaudara, satu rupa. */
        .sw-serah .sw-bantu {
            margin-top: 5px; font-size: .76rem; line-height: 1.5; color: var(--dsb-redup);
        }

        /* Bentuk ringkas, pengganti .form-control-sm / .form-select-sm.

           Dipakai HANYA di dalam sel tabel pemeriksaan: tiga belas baris
           dengan isian 40px membuat tabelnya setinggi dua layar, dan yang
           dibandingkan admin adalah baris di atas dengan baris di bawahnya.
           Di luar tabel, isian tetap 40px seperti layar lain. */
        .sw-serah .sw-isian-kecil {
            min-height: 34px; padding: 6px 10px; font-size: .8rem;
        }
        .sw-serah select.sw-isian-kecil { padding-right: 28px; background-position: right 9px center; }

        /* Jarak ikon ke tulisannya DI DALAM tombol yang isinya berganti.

           .dsb-tombol memberi gap 8px di antara ANAK LANGSUNGNYA, dan anak
           langsung tombol simpan bukan ikonnya melainkan dua pembungkus
           wire:loading. Tanpa aturan ini yang tergambar "⤓Simpan Serah
           Terima" — ikon menempel di huruf pertama. Terlihat di tangkapan
           1440px. */
        .sw-tombol-isi { display: inline-flex; align-items: center; gap: 8px; }

        /* Tabel pemeriksaan BERHENTI jadi tabel di ponsel.

           Tiga belas baris berisi dua pemilih tidak muat di 390px: terukur
           .orcha-gulung menggeser 319px — kolom "Saat kembali" seluruhnya di
           luar layar, padahal itu justru kolom yang diisi saat unit pulang.
           Menggeser ke samping untuk mengisi borang berarti pengisinya tidak
           pernah melihat nama bagian dan pemilihnya sekaligus.

           Patokannya sama dengan tabel dasbor: tiap baris jadi kartu, dan
           judul kolom pindah ke depan nilainya lewat data-judul. */
        @media (max-width: 767.98px) {
            .sw-serah .orcha-gulung { overflow-x: visible; }
            .sw-serah .orcha-tabel thead { display: none; }
            .sw-serah .orcha-tabel,
            .sw-serah .orcha-tabel tbody,
            .sw-serah .orcha-tabel tr { display: block; width: 100%; }
            .sw-serah .orcha-tabel tr {
                border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 14px;
                padding: 10px 12px; margin-bottom: 10px;
            }
            .sw-serah .orcha-tabel td {
                display: flex; align-items: center; justify-content: space-between;
                gap: 10px; padding: 4px 0; border: 0;
            }
            .sw-serah .orcha-tabel td[data-judul]::before {
                content: attr(data-judul);
                flex: 0 0 auto; color: var(--dsb-redup, #64748b);
                font-size: .72rem; font-weight: 700; letter-spacing: .03em; text-transform: uppercase;
            }
            /* Nama bagiannya judul kartu, bukan salah satu barisnya. */
            .sw-serah .orcha-tabel td.sw-periksa-nama {
                display: block; font-weight: 700; padding-bottom: 8px;
            }
            /* Pemilihnya boleh menyusut; tanpa ini nama kondisi terpanjang
               melebarkan barisnya dan kartunya menggeser ke samping lagi,
               lewat pintu lain. */
            .sw-serah .orcha-tabel td select.dsb-isian { min-width: 0; max-width: 62%; }
        }

        /* Tombol yang berdiri SEBARIS dengan isian disamakan tingginya.

           .dsb-tombol tingginya 44px, medan borang di lembar ini 48px. Beda
           4px pada dua benda yang bersebelahan terbaca sebagai salah pasang,
           bukan sebagai pilihan — dan di kolom "Waktu kembali" tombolnya
           tepat di sebelah isian yang ia isi. */
        .sw-serah .sw-tombol-sejajar { height: 48px; }
        .sw-serah .sw-tombol-ikon { padding: 0; width: 48px; flex: 0 0 48px; }

        /* ===== Pengunggah foto jaminan =====

           Menggantikan <input type="file"> apa adanya. Dua hal yang
           diperbaikinya, keduanya terukur:

           1. Tulisannya milik peramban dan tidak bisa diterjemahkan —
              "Choose File / no file selected" berdiri dalam bahasa Inggris
              di tengah layar berbahasa Indonesia, dan berganti rupa di tiap
              peramban.
           2. Lebarnya tetap 230px dan tidak bisa menyusut. Berbagi baris
              dengan tombol kamera dan Simpan, ia tersisa 135px pada layar
              390px dan tulisannya terpotong tanpa satu pun tanda.

           Isiannya tidak dibuang, hanya dilepas dari aliran tata letak:
           opacity 0 dan ukuran nol MASIH bisa menerima fokus papan tik,
           sementara display:none tidak — dan isian yang tidak bisa ditab
           membuat lembar ini tidak bisa diisi tanpa tetikus. */
        /* Kotak jaminan menyerap sisa tinggi kolomnya.

           .row Bootstrap sudah align-items: stretch, jadi kolom kiri setinggi
           kolom kanan — yang tidak ikut memanjang cuma isinya. Tanpa ini,
           kotak setinggi 48px berdiri di samping tiga benda bertumpuk dan
           menyisakan lubang setinggi dua tombol. Terlihat oleh mata, TIDAK
           oleh tujuh angka: wadahnya tidak kosong, ia cuma kurang terisi. */
        /* Kotak pemberitahuan di dalam kartu.

           Sebelumnya .alert .alert-warning Bootstrap: slab kuning pekat
           selebar kartu, tanpa ikon, dengan sudut dan bobot yang bukan milik
           bahasa rupa halaman ini. Di layar yang punya DUA pemberitahuan
           bertumpuk — usulan denda dan "belum tersimpan" — keduanya sama
           beratnya dengan kartu yang memuatnya, dan mata kehilangan mana
           yang isi mana yang catatan.

           Warnanya BUKAN warna baru: persis .orcha-alasan-sedang dan
           -tinggi yang sudah dipakai di layar ini untuk alasan penandaan.
           Yang ditambahkan cuma tempat ikon, supaya jenis catatannya
           terbaca sebelum kalimatnya dibaca. */
        .sw-serah .sw-nota {
            display: flex; gap: 10px; align-items: flex-start;
            font-size: .85rem; line-height: 1.55;
            padding: 12px 14px; border-radius: 14px;
            border-left: 3px solid var(--aksen);
            background: var(--latar); color: var(--tinta);
        }
        .sw-serah .sw-nota > i {
            flex: 0 0 auto; font-size: 1rem; line-height: 1.5; color: var(--aksen);
        }
        .sw-serah .sw-nota > div { min-width: 0; }
        .sw-serah .sw-nota.is-awas { --aksen: #f59e0b; --latar: #fffaf0; --tinta: #78350f; }
        .sw-serah .sw-nota.is-bahaya { --aksen: #dc2626; --latar: #fff5f5; --tinta: #7f1d1d; }

        /* Tabel kerusakan berhenti jadi tabel di ponsel.

           Terukur di 390px: tabelnya 600px lebar di dalam kartu selebar
           282px, dan isian biayanya duduk di 509..669 — SELURUHNYA di luar
           kartu. Bukan "kurang rapi": kolom yang berisi UANG, dan yang harus
           disunting agar cocok dengan nota bengkel, tidak bisa dicapai sama
           sekali dari ponsel. Yang tampak cuma nama bagian dan panahnya,
           lalu "Total kerusakan" tanpa angka — terbaca seperti nol.

           Tidak tertangkap tujuh angka: tidak ada gulir mendatar yang
           terbentuk karena kelebihannya terpotong, bukan menggulung. Yang
           menemukannya tangkapan layar yang dibuka dan DILIHAT. */
        @media (max-width: 767.98px) {
            /* min-width:0 WAJIB ikut, bukan kelebihan. Tema admin memberi
               .table min-width 600px, dan min-width selalu mengalahkan
               width — tanpa ini, width:auto tidak berpengaruh sama sekali
               dan tabelnya tetap 600px di dalam kartu selebar 282px.
               Terukur: itu persis yang terjadi pada percobaan pertama. */
            .sw-serah .sw-tabel-rusak,
            .sw-serah .sw-tabel-rusak tbody,
            .sw-serah .sw-tabel-rusak tr,
            .sw-serah .sw-tabel-rusak td {
                display: block; width: auto !important; min-width: 0 !important;
            }
            .sw-serah .sw-tabel-rusak tr {
                padding: 8px 0; border-bottom: 1px solid rgba(185, 28, 28, .16);
            }
            .sw-serah .sw-tabel-rusak tr:last-child { border-bottom: 0; padding-bottom: 0; }
            .sw-serah .sw-tabel-rusak td { padding: 2px 0 !important; text-align: left !important; }
            .sw-serah .sw-tabel-rusak .orcha-rupiah { margin-top: 4px; }
        }

        /* Catatan denda: kalimat yang DIBACAKAN ke penyewa saat menagih,
           bukan sepotong keterangan. Dua baris memaksa menggulung di dalam
           kotak untuk membaca ulang apa yang sudah ditulis — tepat sebelum
           membacakannya kepada orang yang sedang berdiri menunggu. */
        .sw-serah .sw-catatan-denda { min-height: 132px; resize: vertical; }

        /* Tombol pengisi waktu: BARIS SENDIRI di bawah isiannya, bukan di
           sampingnya.

           Sebaris dengan isiannya, dua tombol menyisakan 44px untuk isian
           waktu di 1200px dan 80px di 1280 — terukur. Isian datetime-local
           butuh ±180px untuk menampilkan "20/12/2026, 12:30"; di bawah itu
           peramban memotong angkanya sendiri, dan pemotongan itu tidak
           terbaca oleh probe scrollWidth karena yang terpotong bagian dalam
           isian, bukan teksnya.

           Menyembunyikan kata pada tombolnya sempat dicoba dan ditolak: yang
           tersisa dua ikon kelabu tanpa satu kata pun, di layar sentuh yang
           tidak punya hover untuk membaca title-nya — padahal salah satunya
           menentukan denda.

           Kedua panel sama-sama punya baris ini, dan itu yang menjaga baris
           Kilometer tetap sejajar: panel yang bertambah 56px sendirian
           membuat dua kolom yang gunanya dibandingkan tidak lagi bisa dibaca
           menyamping. */
        .sw-serah .sw-waktu-aksi {
            display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap;
        }
        .sw-serah .sw-waktu-aksi .dsb-tombol { flex: 1 1 auto; white-space: nowrap; }

        /* Angka yang datang dari jadwal ditandai, karena ia belum kenyataan. */
        .sw-serah .sw-dari-jadwal { color: #7c3aed; font-weight: 600; }

        .sw-serah .sw-jaminan-kiri { display: flex; flex-direction: column; }
        .sw-serah .sw-jaminan-kiri textarea.dsb-isian {
            flex: 1 1 auto; min-height: 92px; resize: vertical;
        }

        .sw-serah .sw-unggah { position: relative; }
        .sw-serah .sw-unggah-isian {
            position: absolute; width: 1px; height: 1px; opacity: 0;
            left: 14px; bottom: 6px; pointer-events: none;
        }
        .sw-serah .sw-unggah-lahan {
            display: flex; align-items: center; gap: 14px; width: 100%; margin: 0;
            padding: 14px; cursor: pointer;
            border: 1.5px dashed var(--dsb-tepi, #e9edf3); border-radius: 14px;
            background: #fbfcfe;
            transition: border-color .15s ease, background .15s ease;
        }
        /* Kotak fokusnya di LAHAN, bukan di isian yang tidak terlihat.
           Tanpa ini, pemakai papan tik menekan Tab dan tidak ada apa pun
           yang berubah di layar. */
        .sw-serah .sw-unggah-isian:focus-visible + .sw-unggah-lahan {
            outline: 2px solid #7c3aed; outline-offset: 2px;
        }
        @media (hover: hover) and (pointer: fine) {
            .sw-serah .sw-unggah-lahan:hover { border-color: #c4b5fd; background: #faf8ff; }
        }
        .sw-serah .sw-unggah.is-seret .sw-unggah-lahan {
            border-color: #7c3aed; background: #f5f3ff; border-style: solid;
        }
        .sw-serah .sw-unggah.is-terisi .sw-unggah-lahan {
            border-style: solid; border-color: #bbf7d0; background: #f6fef9;
        }

        .sw-serah .sw-unggah-ubin {
            flex: 0 0 46px; width: 46px; height: 46px; border-radius: 12px;
            display: inline-flex; align-items: center; justify-content: center;
            overflow: hidden; background: color-mix(in srgb, #b45309 13%, #fff);
            color: #b45309; font-size: 1.15rem;
        }
        .sw-serah .sw-unggah-ubin i.bi::before { display: block; line-height: 1; }
        .sw-serah .sw-unggah-pratinjau { width: 100%; height: 100%; object-fit: cover; }

        /* min-width: 0 — tanpa ini nama berkas panjang menolak menyusut dan
           melebarkan seluruh kartunya. */
        .sw-serah .sw-unggah-teks { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .sw-serah .sw-unggah-judul {
            font-size: .88rem; font-weight: 700; color: var(--dsb-tinta, #1c1f26);
        }
        /* Elipsis hanya untuk NAMA BERKAS, tidak untuk ajakannya.

           Sempat dipasang pada keduanya, dan terukur salah: "Pilih foto,
           seret ke sini, atau jepret" terpotong jadi "...atau je" di 360,
           390, 768, dan 1200px — kalimat yang justru satu-satunya petunjuk
           bahwa lahan ini bisa diseret. Nama berkas memang harus dipenggal:
           ia bisa sepanjang apa pun dan tidak ada gunanya melipat tiga baris. */
        .sw-serah .sw-unggah-nama {
            overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        }
        .sw-serah .sw-unggah-ket { font-size: .78rem; color: var(--dsb-redup, #64748b); }

        /* margin-left: auto — menempel ke tepi kanan lahan, dan hilang di
           ponsel karena di sana seluruh lahannya memang sudah bisa ditekan. */
        .sw-serah .sw-unggah-pilih {
            margin-left: auto; flex: 0 0 auto;
            padding: 8px 14px; border-radius: 10px; border: 1px solid var(--dsb-tepi, #e9edf3);
            background: #fff; color: #475569; font-size: .8rem; font-weight: 700;
        }
        @media (max-width: 575.98px) {
            .sw-serah .sw-unggah-pilih { display: none; }
        }

        .sw-serah .sw-unggah-maju {
            height: 4px; margin-top: 8px; border-radius: 99px; background: #ede9fe; overflow: hidden;
        }
        .sw-serah .sw-unggah-maju > span {
            display: block; height: 100%; background: #7c3aed; transition: width .2s ease;
        }

        /* Tombolnya turun ke barisnya sendiri di bawah lahan — bukan
           berdesakan di sampingnya. Keduanya tindakan atas berkas yang baru
           dipilih, jadi tempatnya memang sesudahnya. */
        .sw-serah .sw-unggah-aksi { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
        .sw-serah .sw-unggah-aksi > .dsb-tombol { flex: 1 1 auto; }

        /* Penutup lembar: dua tombol sama lebar, bukan sepasang tombol kecil
           yang didorong ke kanan. Lembar ini panjang — yang menutupnya harus
           terlihat sebagai penutup. */
        .sw-serah-tutup { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .sw-serah-tutup > .dsb-tombol { width: 100%; justify-content: center; height: 46px; }
        @media (max-width: 575.98px) {
            .sw-serah-tutup { grid-template-columns: minmax(0, 1fr); }
        }
    </style>

    {{-- Perilaku pengunggah foto jaminan.

         window.*, bukan Alpine.data lewat alpine:init: Alpine di sini dibawa
         Livewire dan dimulai setelah skripnya dimuat, sementara <script> ini
         dijalankan saat halaman dibaca — jadi fungsinya sudah berdiri sebelum
         Alpine menyentuh x-data. Mendaftar lewat alpine:init menuntut skrip
         ini berjalan lebih dulu daripada Alpine, dan itu urutan yang tidak
         bisa dijamin dari dalam komponen.

         Seluruh isinya TAMBAHAN. Yang mengunggah tetap isian berkas dengan
         wire:model; kalau skrip ini tidak jalan, labelnya masih menyalakan
         isiannya dan unggahannya tetap bisa. --}}
    <script>
        window.unggahJaminan = function () {
            return {
                nama: '', ukuran: '', pratinjau: '', seret: false, maju: 0,

                pilih(berkas) {
                    this.seret = false;

                    if (! berkas) {
                        this.nama = this.ukuran = this.pratinjau = '';
                        return;
                    }

                    this.nama = berkas.name;
                    this.ukuran = this.besar(berkas.size) + ' \u00b7 siap diunggah';

                    // Pratinjau dibaca di perangkat, tidak dikirim ke mana pun.
                    // Foto KTP tidak boleh melewati satu pun layanan luar.
                    if (berkas.type && berkas.type.indexOf('image/') === 0) {
                        const pembaca = new FileReader();
                        pembaca.onload = (e) => { this.pratinjau = e.target.result; };
                        pembaca.readAsDataURL(berkas);
                    } else {
                        this.pratinjau = '';
                    }
                },

                jatuhkan(e) {
                    this.seret = false;

                    const berkas = e.dataTransfer && e.dataTransfer.files
                        ? e.dataTransfer.files[0]
                        : null;
                    if (! berkas) { return; }

                    /*
                     | Berkasnya dimasukkan ke isian yang sudah ada, lalu event
                     | change dibunyikan — persis jalan yang dipakai tombol
                     | kamera. Memanggil Livewire langsung dari sini akan
                     | membuat dua jalur unggah yang harus dirawat terpisah,
                     | dan yang satu pasti tertinggal.
                     */
                    const isian = this.$el.querySelector('.sw-unggah-isian');
                    const wadah = new DataTransfer();
                    wadah.items.add(berkas);
                    isian.files = wadah.files;
                    isian.dispatchEvent(new Event('change', { bubbles: true }));
                },

                besar(byte) {
                    if (byte < 1024) { return byte + ' B'; }
                    if (byte < 1024 * 1024) { return Math.round(byte / 1024) + ' KB'; }
                    return (byte / 1024 / 1024).toFixed(1).replace('.', ',') + ' MB';
                },
            };
        };
    </script>

    <div class="dsb sw-serah">

        @if ($galat)
            <div class="alert alert-warning border-0 rounded-4">{{ $galat }}</div>
        @endif

        @if (empty($sewa))
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi text-center py-5">
                        <div class="empty-state-icon-wrapper mx-auto mb-2"><i class="bi bi-clipboard-check"></i></div>
                        <p class="text-muted mb-3">Lembar serah terima ini tidak bisa dibuka.</p>
                        <a href="{{ route('admin.orcha.penyewaan') }}" wire:navigate class="dsb-tombol is-utama">
                            <i class="bi bi-arrow-left"></i><span>Kembali ke daftar</span>
                        </a>
                    </div>
                </div>
            </div>
        @else

            {{-- ============ LEMBAR SERAH TERIMA ============
                 Diisi dua kali untuk satu unit: saat diserahkan, dan saat kembali.
                 Bentuknya sengaja sama persis di kedua kolom supaya yang
                 dibandingkan adalah bagian yang sama — "baret di pintu kanan"
                 yang ditulis sebagai kalimat bebas tidak pernah bisa
                 dibandingkan, dan di situlah sengketa dengan penyewa bermula. --}}
            {{-- ============ KEPALA LEMBAR ============
                 Bentuknya disamakan dengan Pesanan Toko dan halaman Detail
                 sewa: SATU kartu yang memuat jalan kembali, judul, kode,
                 chip cakupan, dan angka ringkasnya sekaligus.

                 Sebelumnya judul dan angka tinggal di dua kartu berturutan.
                 Dua kartu untuk satu kepala membuat layar ini terbaca berbeda
                 dari dua layar tetangganya yang dikerjakan orang yang sama,
                 sambil menyisipkan satu lapis bantalan kosong di antaranya —
                 bantalan yang di layar 1440px memakan tinggi satu kartu penuh
                 tanpa memuat apa pun. --}}
            <header class="dsb-hero">
                <div class="dsb-hero-teks">
                    <h1 class="dsb-salam">Serah Terima Kendaraan</h1>
                    <p class="dsb-hero-ket">
                        <span class="d-block">
                            <span class="orcha-kode">{{ $sewa['kode'] ?? '' }}</span>
                            {{ data_get($sewa, 'kendaraan.nama') }} · {{ $sewa['nama'] ?? '' }}
                        </span>
                    </p>

                    {{-- Dipasang di lembar ini juga, bukan cuma di halaman
                         detail. Saat unit kembali dan BBM-nya tinggal 1/4,
                         pertanyaannya langsung: itu tanggungan siapa. Admin
                         yang harus berpindah halaman untuk mengeceknya
                         cenderung menebak. --}}
                    @include('livewire.pages.admin.orcha.penyewaan.partials.termasuk')
                </div>

                {{-- Dua jalan, dan keduanya menuju tempat yang BERBEDA:
                     "Kembali" ke daftar, "Detail sewa" ke halaman sewanya.
                     Dulu jalan ke daftar ditulis dua kali — tautan teks di
                     kiri dan tombol di kanan — dan dua jalan ke satu tempat
                     membuat admin awam ragu apakah keduanya berbeda. Yang
                     dibuang salinannya, bukan jalannya. --}}
                <div class="dsb-hero-aksi">
                    <a href="{{ route('admin.orcha.penyewaan') }}" wire:navigate
                        class="dsb-tombol is-lembut" style="--ikon: #64748b">
                        <i class="bi bi-arrow-left"></i><span>Semua penyewaan</span>
                    </a>

                    <a href="{{ route('admin.orcha.penyewaan.detail', $serahTerimaUntuk) }}" wire:navigate
                        class="dsb-tombol is-lembut" style="--ikon: #7c3aed">
                        <i class="bi bi-truck-front"></i><span>Detail sewa</span>
                    </a>

                    {{-- Langsung ke borang uang masuk, bukan cuma ke halamannya.
                         DP sewa hampir selalu ditransfer di hari unitnya
                         diserahkan — sering sambil admin masih berdiri di
                         samping mobil. Tanpa ?bayar=1 ia harus membuka detail,
                         menggulir ke tagihan, lalu menekan satu tombol lagi.
                         Bentuk yang sama sudah dipakai lembar study tour. --}}
                    <a href="{{ route('admin.orcha.penyewaan.detail', $serahTerimaUntuk) }}?bayar=1"
                        wire:navigate class="dsb-tombol is-lembut" style="--ikon: #0f766e">
                        <i class="bi bi-cash-coin"></i><span>Catat uang masuk</span>
                    </a>
                </div>
            </header>

            {{-- Tenggat & keterlambatan tetap yang pertama dibaca: itu yang
                 menentukan ada tidaknya denda. Bentuknya ubin angka, sama
                 persis dengan Detail sewa — ikon berwarna di kiri, label di
                 atas, angka di bawah. Sebelumnya kotak rata tanpa ikon, dan
                 di layar yang kartunya sudah dsb-* itu terbaca seperti sisa
                 halaman lama yang belum ikut dikerjakan. --}}
            @php
                $tenggat = ($sewa['jadwal_selesai'] ?? null)
                    ? \Carbon\Carbon::parse($sewa['jadwal_selesai'])
                    : null;

                $telat = (bool) ($sewa['terlambat'] ?? false);
                $denganSopir = (bool) ($sewa['dengan_sopir'] ?? false);
            @endphp

            <div class="dsb-rak dsb-bagian">
                @foreach ([
                    ['Ditunggu kembali',
                        $tenggat ? $tenggat->locale('id')->translatedFormat('d M Y, H:i') : '—',
                        'bi-calendar-check', '#4f46e5'],

                    /*
                     | ringkas(), bukan jam(). Ubin ini dibaca SEKILAS, dan
                     | "2674 jam 35 menit" menuntut pembacanya membagi sendiri
                     | dengan 24 — di tempat yang justru ada supaya ia tidak
                     | perlu menghitung. Bentuk berjam tetap dipakai di baris
                     | rincian denda di bawah, karena di sana angkanya suku
                     | perkalian (denda per jam), bukan keterangan.
                     */
                    ['Keterlambatan',
                        $telat
                            ? \App\Support\LamaTerlambat::ringkas((int) ($sewa['terlambat_menit'] ?? 0))
                            : 'Tepat waktu',
                        'bi-hourglass-split', $telat ? '#b91c1c' : '#047857'],

                    // Sewa bersopir tidak "dikembalikan" ke mana pun: yang
                    // berguna dilihat sekilas adalah tujuannya.
                    [$denganSopir ? 'Tujuan' : 'Dikembalikan di',
                        ($denganSopir ? ($sewa['tujuan'] ?? null) : ($sewa['lokasi_kembali'] ?? null)) ?: '—',
                        $denganSopir ? 'bi-signpost-2' : 'bi-geo-alt', '#0f766e'],
                ] as [$label, $nilai, $ikon, $warna])
                    <article class="dsb-stat k-4" style="--c: {{ $warna }}">
                        <span class="dsb-ikon"><i class="bi {{ $ikon }}"></i></span>
                        <span class="dsb-stat-label">{{ $label }}</span>
                        <span class="dsb-stat-nilai">{{ $nilai }}</span>
                    </article>
                @endforeach
            </div>

            {{-- ============ POSISI PEMBAYARAN ============
                 Unit diserahkan di loket, dan yang paling sering ditanya di sana
                 justru tidak ada di lembar ini sama sekali: uangnya sudah masuk
                 atau belum.

                 Perkara yang membingungkan: status pesanan hanya maju ke "DP
                 Masuk" setelah bukti transfernya DITERIMA admin, bukan saat
                 penyewa mengunggahnya. Aturan itu memang disengaja — kalau
                 tidak, siapa pun bisa memajukan statusnya sendiri hanya dengan
                 mengunggah gambar. Akibatnya penyewa yang benar-benar sudah
                 mentransfer tetap berstatus "Baru", dan admin di loket menyimpulkan
                 orangnya belum bayar. Padahal buktinya ada, hanya belum dibuka.

                 Maka keduanya disebut terpisah, dengan namanya masing-masing. --}}
            @php
                $tagihan = $sewa['tagihan'] ?? [];
                $menunggu = $sewa['menunggu_dicek'] ?? ['nominal' => 0, 'berkas' => 0];
                $adaMenunggu = (int) ($menunggu['berkas'] ?? 0) > 0;
                $diterima = (int) ($tagihan['sudah'] ?? 0);
                $rp = fn ($angka) => 'Rp '.number_format((int) $angka, 0, ',', '.');

                /*
                 | Angka uang dihitung SEKALI di sini, lalu dipakai kartu Posisi
                 | Pembayaran di atas dan rincian tagihan di bawah.
                 |
                 | Dulu keduanya menghitung sendiri-sendiri dari sumber berbeda:
                 | yang atas dari angka tersimpan di Orcha, yang bawah dari isian
                 | denda yang sedang diketik. Hasilnya dua angka untuk satu
                 | tagihan yang sama, di layar yang sama — dan admin yang
                 | membacakannya ke penyewa harus menebak mana yang benar.
                 |
                 | Yang dipakai adalah angka DI LAYAR, karena itulah yang sedang
                 | diputuskan admin. Bila berbeda dengan yang tersimpan, lencana
                 | "belum tersimpan" sudah mengabarkannya.
                 */
                $angka = fn ($nilai) => (int) preg_replace('/\D/', '', (string) $nilai);
                $totalDenda = $angka($dendaKeterlambatan) + $angka($dendaKerusakan) + $angka($dendaLain);
                $biayaSewa = (int) ($sewa['estimasi_biaya'] ?? 0);
                $totalTagihan = $biayaSewa + $totalDenda;

                // Uang yang sudah benar-benar diterima mengurangi tagihannya.
                // Sebelumnya rinciannya berhenti di total, seolah penyewa belum
                // membayar sepeser pun — padahal DP-nya sudah masuk.
                $sisaBayar = max(0, $totalTagihan - $diterima);
                $lunasSemua = $totalTagihan > 0 && $sisaBayar <= 0;

                // Yang tersimpan di Orcha vs yang sedang tampil di layar. Angka
                // usulan terisi sendiri saat lembar ini dibuka, dan selama belum
                // disimpan, nota serta halaman detail masih memakai angka lama.
                $dendaTersimpan = (int) ($sewa['total_denda'] ?? 0);
                $belumTersimpan = $totalDenda !== $dendaTersimpan;
            @endphp

            @if ($tagihan)
                <div class="dsb-rak dsb-bagian">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #0f766e"><i class="bi bi-wallet2"></i></span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Posisi Pembayaran</h2>
                                    <span class="dsb-kartu-sub">Keadaan uangnya sebelum unit diserahkan.</span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            <div class="row g-3">
                                <div class="col-12 col-md-4">
                                    <div class="orcha-ringkas {{ $tagihan['lunas'] ? 'lunas' : '' }}">
                                        <div class="orcha-label-kecil">
                                            <i class="bi bi-check2-circle"></i> Sudah diterima
                                        </div>
                                        <div class="angka" style="font-size:1.05rem">{{ $rp($diterima) }}</div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="orcha-ringkas {{ $lunasSemua ? 'lunas' : 'sisa' }}">
                                        <div class="orcha-label-kecil">
                                            <i class="bi bi-hourglass-bottom"></i> Sisa tagihan
                                        </div>
                                        <div class="angka" style="font-size:1.05rem">
                                            {{ $lunasSemua ? 'Lunas' : $rp($sisaBayar) }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="orcha-ringkas">
                                        <div class="orcha-label-kecil">
                                            <i class="bi bi-tag"></i> Status pesanan
                                        </div>
                                        <div class="angka" style="font-size:1.05rem">
                                            {{-- Satu kata dengan daftar & rincian sewa: lunas
                                                 dibacakan "Sudah dibayar", bukan "DP Masuk". --}}
                                            {{ App\Support\LabelKeadaanSewa::label($sewa) }}
                                        </div>
                                    </div>
                                </div>

                                {{-- Inilah keterangan yang dicari saat penyewa bersikeras
                                     sudah mentransfer padahal statusnya masih "Baru". --}}
                                @if ($adaMenunggu)
                                    <div class="col-12">
                                        <div class="sw-nota is-awas">
                                            <i class="bi bi-clock-history"></i>
                                            <div>
                                                <strong>{{ $rp($menunggu['nominal']) }} sudah dilaporkan penyewa, tapi buktinya belum dicek.</strong>
                                                Selama belum diterima, angkanya tidak dihitung dan status pesanannya
                                                memang belum maju — bukan berarti penyewa belum membayar.
                                                <div class="mt-1">
                                                    <a href="{{ route('admin.orcha.pembayaran') }}" wire:navigate
                                                        class="orcha-tautan-wa">
                                                        <i class="bi bi-box-arrow-up-right"></i>
                                                        Buka Bukti Pembayaran{{ (int) $menunggu['berkas'] > 1 ? ' ('.$menunggu['berkas'].' berkas)' : '' }}
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @elseif ($diterima <= 0)
                                    <div class="col-12">
                                        <div class="sw-nota is-bahaya">
                                            <i class="bi bi-exclamation-octagon-fill"></i>
                                            <div>
                                                <strong>Belum ada pembayaran yang masuk.</strong>
                                                Tidak ada bukti transfer yang menunggu dicek. Pastikan dulu sebelum
                                                kunci diserahkan.
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ============ KEADAAN UNIT ============
                 Dulu keenam isiannya berderet menyamping — waktu, waktu, kilometer
                 awal, kilometer akhir, BBM awal, BBM akhir — sehingga pasangan
                 "saat diserahkan" dan "saat kembali" terputus dan yang sejajar di
                 layar justru dua hal yang tidak dibandingkan.

                 Sekarang bentuknya sama dengan tabel pemeriksaan di bawah: kiri
                 keadaan waktu diserahkan, kanan waktu kembali. --}}
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #4f46e5"><i class="bi bi-speedometer2"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Keadaan Unit</h2>
                                <span class="dsb-kartu-sub">Kolom kiri diisi saat unit diserahkan, kolom kanan saat unit kembali.</span>
                            </div>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        <div class="row g-3">
                            <div class="col-12 col-lg-6">
                                <div class="orcha-keadaan">
                                    <div class="orcha-keadaan-kepala">
                                        <i class="bi bi-box-arrow-right"></i> Saat diserahkan
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="dsb-label">Waktu diserahkan</label>
                                            {{-- value= ditulis sendiri, dan itu bukan kelebihan.
                                                 Livewire TIDAK merender value untuk wire:model —
                                                 isiannya baru diisi skrip sesudah halaman hidup.
                                                 Untuk isian yang diketik admin itu tidak apa-apa;
                                                 untuk yang TERISI SENDIRI dari jadwal, artinya
                                                 angkanya tidak ada di HTML sama sekali: tidak
                                                 terlihat sebelum skrip jalan, dan tidak bisa
                                                 diperiksa tanpa menjalankan peramban. --}}
                                            <input type="datetime-local" class="dsb-isian"
                                                value="{{ $diserahkanPada }}" wire:model.blur="diserahkanPada">
                                            {{-- Keterangan sepadan dengan kolom sebelah. Tanpa ini
                                                 baris kilometer di kedua kolom tidak sejajar, dan
                                                 dua kolom yang gunanya dibandingkan justru tidak
                                                 bisa dibaca menyamping.

                                                 Satu baris, dua kemungkinan isi — bukan dua baris
                                                 yang muncul bergantian: tinggi kolomnya harus tetap
                                                 sama apa pun keadaannya. --}}
                                            <div class="sw-bantu">
                                                @if ($diserahkanDariJadwal)
                                                    <span class="sw-dari-jadwal">
                                                        <i class="bi bi-magic"></i> Terisi dari jadwal — ubah kalau tidak sesuai.
                                                    </span>
                                                @else
                                                    Diisi saat unit keluar, sebelum kunci diserahkan.
                                                @endif
                                            </div>
                                            <div class="sw-waktu-aksi">
                                                <button type="button" class="dsb-tombol is-lembut sw-tombol-sejajar" style="--ikon: #64748b"
                                                    wire:click="diserahkanSekarang" title="Isi dengan waktu sekarang">
                                                    <i class="bi bi-clock"></i><span>Sekarang</span>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <label class="dsb-label">Kilometer</label>
                                            <input type="number" min="0" class="dsb-isian" wire:model="kilometerAwal">
                                        </div>
                                        <div class="col-6">
                                            <label class="dsb-label">Bahan bakar</label>
                                            <input type="text" class="dsb-isian" placeholder="Mis. penuh / 1/2"
                                                wire:model="bahanBakarAwal">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-lg-6">
                                <div class="orcha-keadaan kembali">
                                    <div class="orcha-keadaan-kepala">
                                        <i class="bi bi-box-arrow-in-left"></i> Saat kembali
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="dsb-label">Waktu kembali</label>
                                            <input type="datetime-local" class="dsb-isian"
                                                value="{{ $dikembalikanPada }}" wire:model.live="dikembalikanPada">
                                            {{-- Kalimatnya sependek kolom sebelah, dan itu bukan
                                                 selera. Sempat ditambahi "Jadwalnya 3 Sep 2026,
                                                 08:00" supaya jadwalnya terbaca tanpa menekan
                                                 apa pun — terukur: di 992–1399px kalimat itu
                                                 melipat dua baris, panel kanan memanjang 21px,
                                                 dan baris Kilometer di kedua panel berhenti
                                                 sejajar. Padahal membandingkan kedua panel
                                                 menyamping itulah gunanya layar ini. --}}
                                            <div class="sw-bantu">
                                                Statusnya otomatis menjadi <strong>Selesai</strong> begitu ini terisi.
                                            </div>
                                            <div class="sw-waktu-aksi">
                                                {{-- Serah terima dicatat saat unitnya ada di depan admin,
                                                     jadi "sekarang" hampir selalu jawaban yang benar.
                                                     Mengetik sendiri hanya menambah peluang salah ketik —
                                                     dan salah ketik di sini berarti denda yang salah. --}}
                                                <button type="button" class="dsb-tombol is-lembut sw-tombol-sejajar" style="--ikon: #64748b"
                                                    wire:click="kembaliSekarang" title="Isi dengan waktu sekarang">
                                                    <i class="bi bi-clock"></i><span>Sekarang</span>
                                                </button>
                                                {{-- Dan ini yang menutup denda palsu: unit kembali 08:00
                                                     sesuai jadwal, admin baru sempat mencatat 09:30.
                                                     "Sekarang" di situ menagih satu setengah jam yang
                                                     tidak pernah terjadi, dan satu-satunya jalan lain
                                                     mengetik sendiri — yang paling mudah salah. --}}
                                                @if ($jadwalSelesai !== '')
                                                    <button type="button" class="dsb-tombol is-lembut sw-tombol-sejajar" style="--ikon: #64748b"
                                                        wire:click="kembaliSesuaiJadwal"
                                                        title="Isi dengan waktu jadwal: {{ \Carbon\Carbon::parse($jadwalSelesai)->translatedFormat('j M Y, H:i') }}">
                                                        <i class="bi bi-calendar-check"></i><span>Sesuai jadwal</span>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <label class="dsb-label">Kilometer</label>
                                            <input type="number" min="0" class="dsb-isian" wire:model.blur="kilometerAkhir">
                                            {{-- Jarak tempuh dihitungkan. Selama ini admin
                                                 mengurangkannya sendiri di kepala, padahal kedua
                                                 angkanya sudah ada di layar. --}}
                                            @php
                                                $kmAwal = (int) preg_replace('/\D/', '', (string) $kilometerAwal);
                                                $kmAkhir = (int) preg_replace('/\D/', '', (string) $kilometerAkhir);
                                            @endphp
                                            @if ($kmAwal > 0 && $kmAkhir > $kmAwal)
                                                <div class="mt-1">
                                                    <span class="orcha-selisih">
                                                        <i class="bi bi-signpost-split"></i>
                                                        {{ number_format($kmAkhir - $kmAwal, 0, ',', '.') }} km ditempuh
                                                    </span>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="col-6">
                                            <label class="dsb-label">Bahan bakar</label>
                                            <input type="text" class="dsb-isian" placeholder="Mis. 1/4"
                                                wire:model="bahanBakarAkhir">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            {{-- ============ JAMINAN ============ --}}
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-person-vcard"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Jaminan Penyewa</h2>
                                <span class="dsb-kartu-sub">Yang ditahan selama masa sewa, berikut fotonya sebagai bukti.</span>
                            </div>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        <div class="row g-3">
                            {{-- 5/7, bukan 6/6. Kolom kanan memuat tiga benda — isian
                                 berkas, tombol kamera, tombol simpan — sementara kolom
                                 kiri cuma satu kotak. Dibagi rata, yang kanan berdesakan
                                 sampai tombolnya terjepit.

                                 Kotaknya MEMANJANG mengikuti tinggi kolom kanan, dan itu
                                 bukan sekadar menambal lubang: jaminan jarang cuma satu
                                 barang. "KTP asli + fotokopi KK + STNK" pada satu baris
                                 harus digeser untuk dibaca ulang — padahal ini justru
                                 daftar yang dicocokkan satu per satu saat unit kembali.
                                 Sebelumnya kotak sebaris, dan sisanya ruang kosong
                                 setinggi dua tombol. --}}
                            <div class="col-12 col-md-5 sw-jaminan-kiri">
                                <label class="dsb-label">Jaminan yang dititipkan</label>
                                <textarea class="dsb-isian" rows="3" wire:model="jaminan"
                                    placeholder="Mis. KTP asli&#10;Fotokopi KK&#10;STNK motor"></textarea>
                            </div>

                            {{-- Tulisan "KTP asli" cukup untuk mengingat, tidak cukup untuk
                                 membuktikan. Saat unit tidak kembali, yang dibutuhkan adalah
                                 gambarnya: nama, alamat, dan nomor yang bisa dibaca. Bisa
                                 dipotret langsung lewat kamera ponsel. --}}
                            <div class="col-12 col-md-7">
                                <label class="dsb-label">Foto berkas jaminan (KTP/SIM)</label>
                                {{-- ===== Pengunggah foto =====

                                     Yang berdiri di sini dulu <input type="file"> apa
                                     adanya, dan itu satu-satunya benda di seluruh layar
                                     yang rupanya ditentukan peramban, bukan oleh kita:
                                     kotak abu-abu bertuliskan "Choose File / no file
                                     selected" — bahasa Inggris, di aplikasi berbahasa
                                     Indonesia, dan tidak bisa diterjemahkan karena
                                     tulisannya milik peramban. Rupanya pun berbeda-beda
                                     di Chrome, Safari, dan Firefox.

                                     Isiannya TETAP ADA dan tetap yang mengunggah —
                                     cuma disembunyikan dari mata, bukan dari papan tik:
                                     ia masih bisa ditab, dan labelnya yang menyalakannya.
                                     Jalur unggahnya tidak berubah sedikit pun, jadi
                                     tombol kamera yang menyuntikkan berkas lewat
                                     input.files + event change tetap bekerja seperti
                                     sebelumnya.

                                     Alpine di sini HANYA menambah: nama berkas,
                                     pratinjau, dan seret-lepas. Tanpa Alpine, yang
                                     tersisa label berisi ajakan dan isian berkas yang
                                     berfungsi penuh — bukan layar yang tidak bisa
                                     dipakai. Karena itu teks ajakannya ditulis di HTML
                                     dan Alpine yang menggantinya, bukan sebaliknya. --}}
                                <div class="sw-unggah" x-data="unggahJaminan()"
                                    x-on:dragover.prevent="seret = true"
                                    x-on:dragleave.prevent="seret = false"
                                    x-on:drop.prevent="jatuhkan($event)"
                                    x-on:livewire-upload-start="maju = 1"
                                    x-on:livewire-upload-finish="maju = 0"
                                    x-on:livewire-upload-error="maju = 0"
                                    x-on:livewire-upload-progress="maju = $event.detail.progress"
                                    x-bind:class="{ 'is-seret': seret, 'is-terisi': nama }">

                                    <input type="file" id="orcha-jaminan" class="sw-unggah-isian" accept="image/*"
                                        wire:model="berkasJaminan" x-on:change="pilih($event.target.files[0])">

                                    <label for="orcha-jaminan" class="sw-unggah-lahan">
                                        <span class="sw-unggah-ubin">
                                            <img class="sw-unggah-pratinjau" x-cloak x-show="pratinjau"
                                                x-bind:src="pratinjau" alt="">
                                            <i class="bi bi-card-image" x-show="! pratinjau"></i>
                                        </span>

                                        <span class="sw-unggah-teks">
                                            {{-- Dua pasang: yang statis terbaca tanpa Alpine,
                                                 yang ber-x-cloak baru terbit kalau Alpine hidup
                                                 DAN berkasnya sudah dipilih. --}}
                                            <span class="sw-unggah-judul" x-show="! nama">
                                                Pilih foto, seret ke sini, atau jepret
                                            </span>
                                            <span class="sw-unggah-judul sw-unggah-nama" x-cloak x-show="nama" x-text="nama"></span>

                                            <span class="sw-unggah-ket" x-show="! nama">
                                                JPG atau PNG, paling besar 8 MB
                                            </span>
                                            <span class="sw-unggah-ket" x-cloak x-show="nama" x-text="ukuran"></span>
                                        </span>

                                        <span class="sw-unggah-pilih" aria-hidden="true">Pilih berkas</span>
                                    </label>

                                    {{-- Bilah kemajuan, bukan pemintal.

                                         Foto KTP dari kamera ponsel kerap 3–5 MB, dan di
                                         jaringan warung unggahannya bisa belasan detik.
                                         Pemintal yang berputar tanpa angka tidak bisa
                                         dibedakan dari macet — dan yang menunggu lalu
                                         menekan Simpan sekali lagi. --}}
                                    <div class="sw-unggah-maju" x-cloak x-show="maju > 0" aria-hidden="true">
                                        <span x-bind:style="`width: ${maju}%`"></span>
                                    </div>
                                </div>

                                <div class="sw-unggah-aksi">
                                    {{-- Kamera dibuka sendiri lewat peramban. Isian berkas biasa
                                         hanya membuka pemilih berkas; di laptop tidak ada jalan
                                         ke kamera sama sekali, padahal admin di loket memang
                                         ingin memotret KTP saat itu juga. --}}
                                    <button type="button" class="dsb-tombol is-lembut sw-tombol-sejajar" style="--ikon: #64748b"
                                        data-kamera-untuk="orcha-jaminan" title="Ambil foto lewat kamera perangkat">
                                        <i class="bi bi-camera-fill"></i><span>Jepret</span>
                                    </button>

                                    <button type="button" class="dsb-tombol is-utama sw-tombol-sejajar"
                                        wire:click="simpanJaminan" wire:loading.attr="disabled"
                                        @disabled(! $berkasJaminan)>
                                        <i class="bi bi-upload"></i><span>Simpan</span>
                                    </button>
                                </div>

                                @error('berkasJaminan')
                                    <div class="text-danger" style="font-size:.8rem">{{ $message }}</div>
                                @enderror
                                <div class="sw-bantu">
                                    @if ($sewa['berkas_jaminan'] ?? null)
                                        <a href="{{ $tautanBukti($sewa['berkas_jaminan']) }}" target="_blank"
                                            rel="noopener" class="orcha-tautan-wa">
                                            <i class="bi bi-image"></i> Foto tersimpan — klik untuk melihat
                                        </a>
                                    @else
                                        Data pribadi; pengunggahannya tercatat di Orcha.
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============ PEMERIKSAAN FISIK ============ --}}
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0ea5e9"><i class="bi bi-clipboard-check"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Pemeriksaan Fisik</h2>
                                <span class="dsb-kartu-sub">Yang ditagihkan ke penyewa hanya bagian yang <strong>memburuk</strong> — lecet yang sudah ada sejak awal tidak ikut terhitung.</span>
                            </div>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        {{-- Siapa yang dikabari kalau ada yang rusak.

                             Unitnya milik vendor, bukan milik Orcha. Selama ini
                             kenyataan itu tidak ada di layar mana pun, sehingga
                             admin yang menemukan baret baru harus bertanya dulu ke
                             orang lain — dan pertanyaan itu muncul tepat saat
                             penyewanya masih berdiri di loket menunggu. --}}
                        @if (data_get($sewa, 'vendor.nama'))
                            <div class="orcha-alasan orcha-alasan-tenang mb-3 d-flex flex-wrap gap-2 align-items-center">
                                <span class="orcha-label-kecil" style="color: var(--orc-tinta)">
                                    <i class="bi bi-building"></i> Unit dari
                                </span>
                                <strong style="font-size:.88rem">{{ data_get($sewa, 'vendor.nama') }}</strong>
                                @if (data_get($sewa, 'vendor.kontak'))
                                    <span class="text-muted" style="font-size:.82rem">
                                        · {{ data_get($sewa, 'vendor.kontak') }}
                                    </span>
                                @endif
                            </div>
                        @elseif (! ($sewa['milik_sendiri'] ?? false))
                            <div class="orcha-alasan orcha-alasan-sedang mb-3 d-flex gap-2 align-items-start">
                                <i class="bi bi-exclamation-circle-fill"></i>
                                <div style="font-size:.86rem">
                                    <strong>Vendor unit ini belum dicatat.</strong>
                                    Kalau ada bagian yang rusak, belum ada catatan siapa yang perlu dikabari.
                                    Isi lewat
                                    <a href="{{ route('admin.orcha.penyewaan.detail', $serahTerimaUntuk) }}"
                                        wire:navigate class="fw-bold text-decoration-none">halaman detail sewa</a>.
                                </div>
                            </div>
                        @endif

                        <div>
                            <div class="orcha-gulung">
                                <table class="table table-sm align-middle orcha-tabel mb-0">
                                    <thead>
                                        {{-- Tiga kolom, bukan empat.

                                             Kolom "Perubahan" hanya terisi pada baris yang
                                             memburuk — dan selama unitnya belum diperiksa,
                                             itu berarti TIDAK SATU PUN dari tiga belas
                                             barisnya terisi. Yang tergambar: satu lajur
                                             kosong selebar 16% di sepanjang tabel, persis
                                             di sebelah dua pemilih yang justru terjepit.

                                             Penandanya sekarang menempel di bawah nama
                                             bagiannya, jadi ia muncul hanya saat memang ada
                                             yang perlu disebut, dan lebarnya kembali ke dua
                                             pemilih yang dipakai mengisi. --}}
                                        <tr>
                                            <th>Bagian</th>
                                            <th style="width:31%">Saat diserahkan</th>
                                            <th style="width:31%">Saat kembali</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($bagianPeriksa as $kunci => $label)
                                            @php
                                                $urutan = array_keys($pilihanKondisi);
                                                $awal = $kondisiAwal[$kunci] ?? 'baik';
                                                $akhir = $kondisiAkhir[$kunci] ?? null;
                                                $memburuk = $akhir !== null
                                                    && array_search($akhir, $urutan, true) > array_search($awal, $urutan, true);
                                            @endphp
                                            <tr class="{{ $memburuk ? 'table-danger' : '' }}">
                                                <td class="small sw-periksa-nama">
                                                    {{ $label }}
                                                    @if ($memburuk)
                                                        <div class="mt-1">
                                                            <span class="orcha-lencana-awas">
                                                                <i class="bi bi-exclamation-triangle-fill"></i> kerusakan baru
                                                            </span>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td data-judul="Saat diserahkan">
                                                    <select class="dsb-isian sw-isian-kecil"
                                                        wire:model="kondisiAwal.{{ $kunci }}">
                                                        @foreach ($pilihanKondisi as $k => $l)
                                                            <option value="{{ $k }}" @selected((string) ($this->kondisiAwal[$kunci] ?? '') === (string) $k)>{{ $l }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td data-judul="Saat kembali">
                                                    <select class="dsb-isian sw-isian-kecil"
                                                        wire:model.live="kondisiAkhir.{{ $kunci }}">
                                                        <option value="" @selected((string) ($this->kondisiAkhir[$kunci] ?? '') === '')>— belum diperiksa —</option>
                                                        @foreach ($pilihanKondisi as $k => $l)
                                                            <option value="{{ $k }}" @selected((string) ($this->kondisiAkhir[$kunci] ?? '') === (string) $k)>{{ $l }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============ DENDA & TAGIHAN ============
                 Angka usulan sistem sudah terisi, tetapi tetap bisa diubah: alasan
                 telat kadang di luar kuasa penyewa, dan yang memutuskan tetap
                 manusia. --}}
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #b91c1c"><i class="bi bi-cash-coin"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Denda &amp; Tagihan</h2>
                                <span class="dsb-kartu-sub">Angka di sini yang dibacakan ke penyewa saat menagih.</span>
                            </div>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        <div>
                            @if (($sewa['denda_keterlambatan_usulan'] ?? 0) > 0)
                                <div class="sw-nota is-awas mt-2">
                                    <i class="bi bi-lightbulb-fill"></i>
                                    <div>
                                    Usulan sistem untuk keterlambatan:
                                    <strong>Rp {{ number_format($sewa['denda_keterlambatan_usulan'], 0, ',', '.') }}</strong>
                                    — {{ config('orcha.denda_sewa.persen_tarif_harian_per_jam', 10) }}% tarif harian per jam,
                                    setelah tenggang {{ config('orcha.denda_sewa.tenggang_menit', 30) }} menit.
                                    Ubah bila keterlambatannya bukan kesalahan penyewa.
                                    </div>
                                </div>
                            @endif

                            {{-- Usulan denda kerusakan dirinci per bagian, bukan satu angka
                                 gelondongan: baris inilah yang ditunjukkan ke penyewa saat
                                 menagih. Yang dihitung hanya SELISIH kondisinya — unit yang
                                 diserahkan sudah lecet lalu kembali rusak tidak ditagih
                                 seolah sebelumnya mulus. --}}
                            @if (! empty($sewa['rincian_denda_kerusakan']))
                                <div class="orcha-alasan orcha-alasan-tinggi mt-2">
                                    <span class="orcha-label-kecil" style="color:#b91c1c">
                                        {{-- Sesudah unit diperiksa ulang, keadaan barunya jadi
                                             patokan dan tidak ada lagi selisih untuk diusulkan.
                                             Yang tampil sejak itu adalah ketetapan yang sudah
                                             ditagihkan — dan itu perlu disebut apa adanya. --}}
                                        @if ($dariKetetapan)
                                            Denda kerusakan yang sudah ditetapkan
                                        @else
                                            Usulan denda kerusakan — dari hasil pemeriksaan
                                        @endif
                                    </span>
                                    {{-- Tiap baris bisa disunting. Daftar tarif hanya perkiraan;
                                         harga bengkel berbeda tiap kejadian. Kalau admin hanya
                                         bisa mengubah totalnya, rincian yang ditunjukkan ke
                                         penyewa jadi tidak cocok dengan angka yang ditagih — dan
                                         rincian yang tidak cocok lebih buruk daripada tidak ada
                                         rincian sama sekali. --}}
                                    <table class="table table-sm mb-0 mt-1 sw-tabel-rusak" style="font-size:.82rem">
                                        @foreach ($sewa['rincian_denda_kerusakan'] as $satu)
                                            <tr>
                                                <td class="ps-0 border-0 align-middle">{{ $satu['bagian'] }}</td>
                                                <td class="border-0 text-muted align-middle">
                                                    {{ strtolower($satu['dari']) }} → {{ strtolower($satu['jadi']) }}
                                                </td>
                                                <td class="pe-0 border-0" style="width:11rem">
                                                    <div class="orcha-rupiah orcha-rupiah-kecil">
                                                        <input type="text" inputmode="numeric"
                                                            class="dsb-isian sw-isian-kecil text-end orcha-uang"
                                                            wire:model.blur="biayaKerusakan.{{ $satu['kunci'] ?? \Illuminate\Support\Str::slug($satu['bagian'], '_') }}">
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                        <tr>
                                            <td colspan="2" class="ps-0 border-0 fw-bold align-middle">Total kerusakan</td>
                                            <td class="pe-0 border-0 text-end fw-bold align-middle">
                                                Rp {{ $dendaKerusakan }}
                                            </td>
                                        </tr>
                                    </table>
                                    <div class="mt-1" style="font-size:.78rem">
                                        @if ($dariKetetapan)
                                            Angka ini yang sudah tercatat dan ditagihkan ke penyewa.
                                            Masih bisa diperbaiki bila nota bengkelnya berbeda.
                                        @else
                                            Angka awal diambil dari daftar tarif — perkiraan, bukan tagihan.
                                            Sesuaikan tiap baris dengan nota bengkel; totalnya ikut sendiri.
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div class="row g-3 mt-1">
                                <div class="col-12 col-md-4">
                                    <label class="dsb-label">Denda keterlambatan</label>
                                    <div class="orcha-rupiah">
                                        <input type="text" inputmode="numeric" class="dsb-isian orcha-uang"
                                            wire:model.blur="dendaKeterlambatan">
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="dsb-label">Denda kerusakan</label>
                                    <div class="orcha-rupiah">
                                        <input type="text" inputmode="numeric" class="dsb-isian orcha-uang"
                                            wire:model.blur="dendaKerusakan">
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="dsb-label">Denda lain</label>
                                    <div class="orcha-rupiah">
                                        <input type="text" inputmode="numeric" class="dsb-isian orcha-uang"
                                            wire:model.blur="dendaLain">
                                    </div>
                                </div>
                                {{-- Total ikut berubah begitu salah satu denda diubah.
                                     Angka inilah yang dibacakan ke penyewa; menjumlahkannya
                                     di kepala sambil orangnya menunggu di loket adalah cara
                                     paling mudah untuk salah. --}}
                                @if ($belumTersimpan)
                                    <div class="col-12">
                                        <div class="sw-nota is-awas">
                                            <i class="bi bi-exclamation-circle-fill"></i>
                                            <div>
                                                <strong>Angka di bawah ini belum tersimpan.</strong>
                                                Yang tercatat di Orcha masih
                                                <strong>Rp {{ number_format($dendaTersimpan, 0, ',', '.') }}</strong>,
                                                dan itulah yang dipakai nota serta halaman detail.
                                                Tekan <strong>Simpan Serah Terima</strong> supaya dendanya benar-benar
                                                ditagihkan.
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <div class="col-12">
                                    <div class="orcha-ringkas {{ $totalDenda > 0 ? 'sisa' : '' }}">
                                        {{-- Satu angka saja di baris ini, dan sisi kanannya
                                             memang dibiarkan lapang.

                                             Sempat diisi "Sisa yang harus dibayar" supaya
                                             separuh kanannya tidak menganga. Itu keliru dua
                                             kali: angka sisa jadi tercetak KETIGA kalinya di
                                             satu layar (kartu Posisi Pembayaran dan baris
                                             penutup rincian sudah memuatnya), dan saat
                                             tagihannya tertutup penuh layar ini jadi menyebut
                                             kata "sisa" — padahal yang benar "Lunas".
                                             Keduanya dijaga uji di OrchaDashboardTest. --}}
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div>
                                                <div class="orcha-label-kecil">
                                                    <i class="bi bi-calculator"></i> Total tagihan penyewa
                                                    @if ($belumTersimpan)
                                                        <span class="orcha-lencana-catat ms-1">belum tersimpan</span>
                                                    @endif
                                                </div>
                                                <div class="angka">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</div>
                                            </div>
                                        </div>

                                        {{-- Satu daftar untuk seluruh tagihannya: biaya sewa
                                             dirinci baris demi baris, lalu tiap denda di
                                             bawahnya, ditutup satu total.

                                             Sebelumnya angka besar itu berdiri sendiri dengan
                                             keterangan "Biaya sewa + denda" di pojok — benar,
                                             tetapi tidak menjawab apa pun. Admin yang ditanya
                                             penyewa "kok segitu?" harus membuka tiga kotak
                                             berbeda di layar untuk menyusun jawabannya.

                                             Biaya sewanya bacaan, bukan isian: ditetapkan saat
                                             penyewa memesan dan tidak diubah dari sini. Yang
                                             boleh disunting di lembar ini hanya dendanya. --}}
                                        <div class="orcha-alasan orcha-alasan-tenang mt-2">
                                            <span class="orcha-label-kecil" style="color: var(--orc-tinta)">
                                                <i class="bi bi-receipt"></i> Rincian tagihan
                                            </span>

                                            <table class="orcha-rincian-sewa mt-1">
                                                @forelse ($sewa['rincian_estimasi'] ?? [] as $pos)
                                                    <tr>
                                                        <td>
                                                            {{ $pos['label'] }}
                                                            @if (! empty($pos['keterangan']))
                                                                <span class="catatan">{{ $pos['keterangan'] }}</span>
                                                            @endif
                                                        </td>
                                                        <td>Rp {{ number_format((int) $pos['jumlah'], 0, ',', '.') }}</td>
                                                    </tr>
                                                @empty
                                                    {{-- Pesanan lama, dibuat sebelum perinciannya
                                                         disimpan: satu baris seperti sedia kala. --}}
                                                    <tr>
                                                        <td>
                                                            Biaya sewa
                                                            <span class="catatan">
                                                                {{ $sewa['durasi_label'] ?? '' }}
                                                            </span>
                                                        </td>
                                                        <td>Rp {{ number_format((int) ($sewa['estimasi_biaya'] ?? 0), 0, ',', '.') }}</td>
                                                    </tr>
                                                @endforelse

                                                {{-- Denda yang nol tidak ditampilkan: daftar penuh
                                                     baris "Rp 0" membuat yang benar-benar ditagih
                                                     jadi sulit ditemukan. --}}
                                                @foreach ([
                                                    ['Denda keterlambatan', $angka($dendaKeterlambatan),
                                                        ($sewa['terlambat'] ?? false)
                                                            {{-- Dua bentuk sekaligus, dan dua-duanya perlu.
                                                                 "2677 jam 41 menit" tidak bisa dibaca sebagai
                                                                 lama waktu — tidak ada yang tahu itu berapa
                                                                 hari tanpa membagi di kepala. Tapi jam-nya
                                                                 TIDAK boleh hilang: tarifnya per jam, dan
                                                                 penyewa yang menanyakan asal angkanya berhak
                                                                 melihat suku yang dikalikan. --}}
                                                            ? 'Lewat '.\App\Support\LamaTerlambat::ringkas((int) ($sewa['terlambat_menit'] ?? 0))
                                                                .' — '.\App\Support\LamaTerlambat::jam((int) ($sewa['terlambat_menit'] ?? 0)).' dihitung'
                                                            : null],
                                                    ['Denda kerusakan', $angka($dendaKerusakan),
                                                        collect($sewa['rincian_denda_kerusakan'] ?? [])
                                                            ->pluck('bagian')->filter()->implode(', ') ?: null],
                                                    ['Denda lain', $angka($dendaLain), null],
                                                ] as [$label, $nilai, $keterangan])
                                                    @if ($nilai > 0)
                                                        <tr>
                                                            <td style="color:#b91c1c">
                                                                {{ $label }}
                                                                @if ($keterangan)
                                                                    <span class="catatan">{{ $keterangan }}</span>
                                                                @endif
                                                            </td>
                                                            <td style="color:#b91c1c">
                                                                Rp {{ number_format($nilai, 0, ',', '.') }}
                                                            </td>
                                                        </tr>
                                                    @endif
                                                @endforeach

                                                <tr class="jumlah">
                                                    <td>Total tagihan</td>
                                                    <td>Rp {{ number_format($totalTagihan, 0, ',', '.') }}</td>
                                                </tr>

                                                {{-- Uang yang sudah masuk mengurangi tagihannya.

                                                     Tanpa dua baris ini rinciannya berhenti di total,
                                                     seolah penyewa belum membayar sepeser pun —
                                                     padahal DP-nya sudah diterima. Admin yang
                                                     membacakan angka itu saat menagih akan menagih
                                                     lebih dari yang seharusnya.

                                                     Yang dikurangkan hanya yang bukti transfernya
                                                     SUDAH DITERIMA. Yang masih menunggu dicek belum
                                                     uang — dan itu sudah disebut di kartu Posisi
                                                     Pembayaran di atas. --}}
                                                @if ($diterima > 0)
                                                    {{-- Dipecah per jenis: uang muka dan pelunasan
                                                         disebut namanya masing-masing. Satu baris
                                                         "sudah dibayar" menjawab berapa, tetapi tidak
                                                         menjawab yang ditanyakan berikutnya — itu DP
                                                         atau pelunasan — dan jawabannya menentukan
                                                         kalimat yang dipakai admin saat menagih.

                                                         Pesanan lama yang jenisnya tidak terkirim
                                                         tetap dapat satu baris gabungan. --}}
                                                    @forelse ($sewa['pembayaran_diterima'] ?? [] as $bayar)
                                                        <tr>
                                                            <td style="color:#1f7a44">
                                                                {{ $bayar['label'] }}
                                                                @if ((int) ($bayar['berkas'] ?? 1) > 1)
                                                                    <span class="catatan">
                                                                        {{ $bayar['berkas'] }} bukti transfer
                                                                    </span>
                                                                @endif
                                                            </td>
                                                            <td style="color:#1f7a44">
                                                                &minus; Rp {{ number_format((int) $bayar['nominal'], 0, ',', '.') }}
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td style="color:#1f7a44">
                                                                Sudah dibayar
                                                                <span class="catatan">
                                                                    bukti transfer yang sudah diterima
                                                                </span>
                                                            </td>
                                                            <td style="color:#1f7a44">
                                                                &minus; Rp {{ number_format($diterima, 0, ',', '.') }}
                                                            </td>
                                                        </tr>
                                                    @endforelse

                                                    <tr class="jumlah">
                                                        <td>{{ $lunasSemua ? 'Lunas' : 'Sisa yang harus dibayar' }}</td>
                                                        <td class="{{ $lunasSemua ? '' : 'sisa' }}">
                                                            {{ $lunasSemua ? '—' : 'Rp '.number_format($sisaBayar, 0, ',', '.') }}
                                                        </td>
                                                    </tr>
                                                @endif
                                            </table>

                                            <div class="mt-1" style="font-size:.78rem">
                                                BBM, tol, dan parkir yang tidak tercantum di atas
                                                ditanggung penyewa dan tidak ikut terhitung di sini.
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="dsb-label">Catatan denda</label>
                                    <textarea rows="4" class="dsb-isian sw-catatan-denda" wire:model="catatanDenda"
                                        placeholder="Mis. kaca spion kanan retak, diganti di bengkel langganan."></textarea>
                                    <div class="sw-bantu">
                                        Catatan ini yang dibacakan ke penyewa saat menagih. Sebutkan bagian dan
                                        alasannya, bukan hanya angkanya.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol simpan diulang di bawah lembar: yang panjang begini
                         jarang digulung balik ke atas hanya untuk menyimpan. --}}
                    <div class="dsb-kartu-isi pt-0">
                        {{-- Dibagi dua sama lebar, bukan didorong ke kanan sebagai
                             sepasang tombol kecil. Ini penutup lembar yang panjang;
                             yang menutupnya harus terlihat sebagai penutup. --}}
                        <div class="sw-serah-tutup">
                            <a href="{{ route('admin.orcha.penyewaan') }}" wire:navigate
                                class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                <i class="bi bi-x-lg"></i><span>Batal</span>
                            </a>

                                {{-- Ikonnya berganti pemintal selama disimpan.

                                     Menyimpan lembar ini menembak Orcha dengan seluruh
                                     isinya — kilometer, bahan bakar, hasil pemeriksaan tiap
                                     bagian, dan rincian dendanya — jadi jedanya terasa.
                                     Tombol yang tidak berubah apa-apa selama itu membuat
                                     admin mengira tekanannya tidak masuk lalu menekannya
                                     lagi, dan lembar sepanjang ini terkirim dua kali.

                                     Menyasar simpanSerahTerima() secara khusus: tanpa itu,
                                     tombol ini ikut memintal saat unggahan foto jaminan
                                     sedang berjalan.

                                     Pemintalnya disembunyikan lewat gaya di partial gaya
                                     ([wire:loading] { display: none }), bukan hanya oleh
                                     skrip Livewire — kalau tidak, ia tergambar dari awal
                                     sebelum tombolnya sempat ditekan. --}}
                            <button type="button" class="dsb-tombol is-utama"
                                wire:click="simpanSerahTerima" wire:target="simpanSerahTerima"
                                wire:loading.attr="disabled">
                                <span class="sw-tombol-isi" wire:loading.remove wire:target="simpanSerahTerima">
                                    <i class="bi bi-save"></i><span>Simpan Serah Terima</span>
                                </span>
                                <span class="sw-tombol-isi" wire:loading wire:target="simpanSerahTerima">
                                    <span class="spinner-border spinner-border-sm me-2"
                                        role="status" aria-hidden="true"></span>Menyimpan...
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @include('livewire.pages.admin.orcha.partials.kamera')

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
