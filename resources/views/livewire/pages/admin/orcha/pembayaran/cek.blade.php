@section('title')
Cek Bukti Pembayaran || lemon
@stop

@php
    // Berkas bukti tersimpan di Orcha, jadi jalurnya dilengkapi asal servernya.
    $asalOrcha = rtrim(str_replace('/api/v1', '', config('orcha.url')), '/');
    $tautanBukti = fn ($jalur) => $jalur
        ? (str_starts_with($jalur, 'http') ? $jalur : $asalOrcha.$jalur)
        : null;

    $tgl = fn ($t, $f = 'j F Y') => $t
        ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat($f)
        : null;

    $lencanaStatus = ['menunggu' => 'is-kuning', 'diterima' => 'is-hijau', 'ditolak' => 'is-merah'];
@endphp

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon — patokan yang sama dengan daftar
         yang membawa admin ke sini.

         Lembar ini dulu memakai bahasa rupa orcha-* lama: kartu Bootstrap
         putih, tombol orcha-btn, dan 508 baris CSS .orcha-cek-* sendiri. Admin
         menekan satu tombol di daftar ber-dsb lalu tiba di halaman yang
         terlihat dari aplikasi lain — dan pada halaman yang pekerjaannya
         memutuskan uang orang, keraguan "apakah saya masih di tempat yang
         benar" adalah biaya yang tidak perlu dibayar. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    {{-- Masih dibutuhkan: jendela pratinjau bukti & penanda WhatsApp hidup di sana. --}}
    @include('livewire.pages.admin.orcha.partials.gaya')

    <style>
        /* Gaya khusus lembar cek. Dasarnya bahasa rupa dasbor; di sini hanya
           yang tidak ada di sana. Inline, bukan lewat Vite: public/build masuk
           .gitignore dan tidak ikut ter-deploy. */

        /* ===== Angka yang dicocokkan dengan mutasi =====
           Inilah satu-satunya angka di halaman ini yang salah bacanya berakibat
           uang. Ia pantas lebih besar daripada apa pun yang lain. */
        .ck-nominal { border-color: #ddd6fe; background: linear-gradient(135deg, #faf5ff, #fff); }
        .ck-nominal-angka {
            font-size: clamp(1.9rem, 1.3rem + 2vw, 2.6rem); font-weight: 800;
            letter-spacing: -.02em; color: var(--dsb-tinta, #1c1f26); line-height: 1.1;
        }
        .ck-nominal-tgl {
            display: inline-flex; align-items: center; gap: 6px; margin-top: 6px;
            color: var(--dsb-redup, #94a3b8); font-size: .84rem; font-weight: 600;
        }

        /* Pecahan nominal gerbang: pokok + kode unik. */
        .ck-pecahan { margin-top: 14px; border-top: 1px dashed #e9d5ff; padding-top: 10px; }
        .ck-pecahan-baris {
            display: flex; justify-content: space-between; gap: 12px;
            font-size: .82rem; padding: 3px 0; color: #475569;
        }
        .ck-pecahan-baris.is-unik { color: var(--dsb-redup, #94a3b8); }
        .ck-pecahan-baris em { font-style: normal; font-size: .76rem; }
        .ck-pecahan-tagihan {
            margin-top: 8px; display: inline-flex; align-items: center; gap: 6px;
            font-size: .78rem; font-weight: 700; color: #6d28d9;
        }

        /* ===== Posisi tagihan ===== */
        .ck-tagihan { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .ck-tagihan-sel {
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 12px;
            padding: 11px 13px; background: #fff; min-width: 0;
        }
        .ck-tagihan-sel.is-masuk { border-color: #bbf7d0; background: #f0fdf4; }
        .ck-tagihan-sel.is-sisa { border-color: #fde68a; background: #fffbeb; }
        .ck-tagihan-sel.is-lunas { border-color: #bbf7d0; background: #f0fdf4; }
        .ck-tagihan-lbl {
            display: block; color: var(--dsb-redup, #94a3b8);
            font-size: .68rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
        }
        .ck-tagihan-nil {
            display: block; margin-top: 3px; font-weight: 800; font-size: .95rem;
            color: var(--dsb-tinta, #1c1f26); overflow-wrap: anywhere;
        }
        .ck-tagihan-sel.is-masuk .ck-tagihan-nil, .ck-tagihan-sel.is-lunas .ck-tagihan-nil { color: #15803d; }
        .ck-tagihan-sel.is-sisa .ck-tagihan-nil { color: #b45309; }
        @media (max-width: 575.98px) { .ck-tagihan { grid-template-columns: 1fr; } }

        /* Keterangan sampingan. Sengaja TIDAK memakai .dsb-tabel-samar:
           kelas itu display:none di layar lebar — ia memang dibuat untuk
           menyalin isi kolom tabel yang menghilang di layar sempit, bukan
           untuk keterangan yang harus selalu terbaca. */
        .ck-samar { color: var(--dsb-redup, #94a3b8); font-weight: 500; font-size: .78rem; }
        .dsb-data-nilai .ck-samar { display: block; }

        /* .dsb-label adalah inline-flex, jadi keterangan di sebelah judulnya
           menjadi butir kisi tersendiri. Tanpa izin membungkus, yang menyerah
           duluan di layar sempit adalah JUDULNYA — "Catatan / admin" pecah dua
           baris sementara keterangannya tetap utuh di sebelahnya. */
        .ck-label-rangkap { flex-wrap: wrap; }

        /* ===== Catatan pelanggan =====
           Kalimat yang ditulis orang lain, jadi diberi badan sendiri supaya
           tidak terbaca sebagai keterangan dari aplikasi. */
        .ck-kutip {
            border-left: 3px solid #c4b5fd; background: #faf5ff;
            border-radius: 0 12px 12px 0; padding: 10px 13px;
            font-size: .88rem; color: #3f3f46; overflow-wrap: anywhere;
        }

        /* ===== Bukti transfer ===== */
        .ck-bukti {
            position: relative; display: block; width: 100%; cursor: zoom-in;
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 14px;
            overflow: hidden; background: #f8fafc; padding: 0;
        }
        .ck-bukti img { display: block; width: 100%; height: auto; max-height: 420px; object-fit: contain; }
        .ck-bukti-perbesar {
            position: absolute; left: 50%; bottom: 12px; transform: translateX(-50%);
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(15, 23, 42, .82); color: #fff;
            border-radius: 999px; padding: 6px 12px; font-size: .74rem; font-weight: 700;
        }

        /* ===== Jalur gerbang: tidak ada yang perlu dikerjakan ===== */
        .ck-beres {
            display: flex; gap: 12px; align-items: flex-start;
            border: 1px solid #bbf7d0; background: #f0fdf4;
            border-radius: 14px; padding: 13px 15px;
        }
        .ck-beres-ikon {
            flex: 0 0 auto; width: 34px; height: 34px; border-radius: 11px;
            background: #16a34a; color: #fff;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .ck-beres-ikon svg { width: 20px; height: 20px; }
        .ck-beres-judul { margin: 0 0 3px; font-weight: 800; color: #14532d; font-size: .92rem; }
        .ck-beres-isi { margin: 0; font-size: .82rem; color: #3f6212; }

        /* ===== Kelebihan bayar yang belum diputuskan =====

           Bukan toast, dan itu keputusan yang disengaja. Yang ditanyakan di
           sini adalah nasib uang orang lain; pemberitahuan yang hilang sendiri
           setelah empat detik membuat admin menekan Simpan lagi, mendapat
           pesan yang sama, lalu menyimpulkan Orcha sedang rusak.

           Warnanya kuning, bukan merah: ini BUKAN galat. Transfernya sah,
           uangnya sungguh masuk, dan yang kurang cuma satu keputusan. Merah
           di sini mengajari admin bahwa pelanggan melakukan kesalahan. */
        .ck-lebih {
            margin-top: 14px; border: 1px solid #fde68a; border-radius: 14px;
            background: linear-gradient(135deg, #fffbeb, #fff); padding: 14px 16px;
        }
        .ck-lebih-kepala { display: flex; gap: 10px; align-items: flex-start; }
        .ck-lebih-kepala > i { color: #b45309; font-size: 1.05rem; line-height: 1.3; }
        .ck-lebih-judul { margin: 0 0 3px; font-weight: 800; color: #92400e; font-size: .92rem; }
        .ck-lebih-teks { margin: 0; font-size: .83rem; color: #78350f; }
        .ck-lebih-nil {
            display: block; margin: 10px 0 2px; font-weight: 800; color: #92400e;
            font-size: 1.35rem; letter-spacing: -.02em;
            /* Angka uang tidak boleh pecah dua baris: pembacanya menduga digit
               yang hilang lalu memutuskan dengan angka yang salah. */
            white-space: nowrap;
        }
        .ck-lebih-pil { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 12px; }
        /* Lebar penuh di ponsel: dua tombol berdampingan di 390px menyisakan
           ±150px masing-masing, dan "Kembalikan ke pelanggan" terpotong jadi
           "Kembalikan ke pel…" — justru kata yang membedakan kedua pilihan. */
        @media (max-width: 575.98px) {
            .ck-lebih-nil { font-size: 1.15rem; }
            .ck-lebih-pil > .dsb-tombol { flex: 1 1 100%; justify-content: center; }
        }

        /* ===== Keputusan =====

           Pil keputusan dan pemicu pratayang berbagi SATU baris, pemicunya
           didorong ke kanan. Sebelumnya pemicunya berdiri di barisnya sendiri
           dan separuh kanan baris pil ikut kosong — dua baris setengah terisi
           di tempat satu baris penuh. Saat dibuka, pemicunya mengambil baris
           sendiri supaya pesannya terbaca selebar kartu. */
        .ck-putusan-baris { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 9px; }
        .ck-putusan-baris > .ck-lipat { margin-left: auto; }
        .ck-putusan-baris > .ck-lipat[open] { flex: 1 1 100%; margin-left: 0; }
        @media (max-width: 767.98px) {
            /* Didorong ke kanan pada baris yang MEMBUNGKUS cuma membuatnya
               terapung sendirian jauh dari pilnya. */
            .ck-putusan-baris > .ck-lipat { margin-left: 0; }
        }
        .ck-putusan { display: flex; flex-wrap: wrap; gap: 9px; }
        .ck-putusan label { margin: 0; cursor: pointer; }
        .ck-putusan input { position: absolute; opacity: 0; pointer-events: none; }
        .ck-putusan span {
            display: inline-flex; align-items: center; gap: 7px;
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 12px;
            padding: 9px 14px; background: #fff; color: #475569;
            font-size: .84rem; font-weight: 700;
            transition: border-color .15s ease, background .15s ease, color .15s ease;
        }
        .ck-putusan input:focus-visible + span { outline: 2px solid #7c3aed; outline-offset: 2px; }
        .ck-putusan input:checked + span { border-width: 1px; }
        /* Warnanya mengikuti ARTI pilihannya, bukan satu warna sorot seragam:
           menerima dan menolak adalah dua tindakan yang berbeda akibatnya, dan
           keduanya sama-sama tidak bisa ditarik kembali. */
        .ck-pilih-menunggu input:checked + span { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
        .ck-pilih-diterima input:checked + span { background: #f0fdf4; border-color: #86efac; color: #15803d; }
        .ck-pilih-ditolak input:checked + span { background: #fef2f2; border-color: #fca5a5; color: #b91c1c; }

        /* ===== Pratayang pesan & bagian lanjutan =====

           Kotaknya ada di RINGKASANNYA, bukan di wadahnya. Sampai 26 Des 2026
           terbalik: wadahnya berbingkai selebar kartu, jadi "Lihat pesan yang
           akan dikirim" tergambar sebagai kotak 1.100px berisi satu tautan
           pendek — lubang terbesar di layar ini, dan bingkai kedua di dalam
           bingkai kartu yang baru saja digambar 16px di luarnya.

           Tujuh angka TIDAK menangkapnya: wadahnya memang berisi, cuma
           kebanyakan ruang. Yang menemukannya mata, pada PNG-nya. */
        .ck-lipat { border: 0; padding: 0; background: transparent; }
        .ck-lipat > summary {
            cursor: pointer; list-style: none; font-size: .82rem; font-weight: 700; color: #6d28d9;
            display: inline-flex; align-items: center; gap: 7px;
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 999px;
            padding: 8px 15px; background: #fff;
            transition: background .15s ease, border-color .15s ease;
        }
        .ck-lipat[open] > summary { background: #f5f3ff; border-color: #ddd6fe; }
        @media (hover: hover) and (pointer: fine) {
            .ck-lipat > summary:hover { background: #faf5ff; border-color: #ddd6fe; }
        }
        .ck-lipat > summary:focus-visible { outline: 2px solid #7c3aed; outline-offset: 2px; }
        .ck-lipat > summary::-webkit-details-marker { display: none; }
        .ck-lipat pre {
            margin: 11px 0 9px; padding: 11px 13px; background: #f8fafc;
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 10px;
            font-size: .78rem; white-space: pre-wrap; overflow-wrap: anywhere; color: #334155;
        }
        .ck-lipat p { margin: 0; font-size: .76rem; color: var(--dsb-redup, #94a3b8); }

        /* ===== Catatan admin ===== */
        .ck-terbaca {
            display: inline-flex; align-items: center; gap: 5px;
            background: #fef2f2; color: #b91c1c; border-radius: 999px;
            padding: 2px 9px; font-size: .68rem; font-weight: 800;
            letter-spacing: .04em; text-transform: uppercase;
        }

        /* ===== Kaki ===== */
        .ck-kabar {
            display: flex; align-items: flex-start; gap: 9px;
            border: 1px solid #bae6fd; background: #f0f9ff; border-radius: 12px;
            padding: 10px 13px; font-size: .82rem; color: #075985;
        }
        .ck-kaki { display: flex; flex-direction: column; gap: 12px; }
        .ck-tombol-deret { display: flex; flex-wrap: wrap; gap: 9px; }
        /* "Kembali" di ujung kiri, tindakannya di ujung kanan — deretnya
           mengisi lebar kartu alih-alih berhenti di tengah dan meninggalkan
           seperempat baris kosong di kanan.

           Menyandingkan kabar email dengan deret ini pada SATU baris sudah
           dicoba dan diukur: di 1280 kartunya 834px sementara deret tombolnya
           sendiri 595px, jadi kabarnya tinggal 227px dan kalimatnya pecah
           empat baris. Yang muat di kepala belum tentu muat di kartunya.

           Jaraknya di sini BUKAN lubang: ia memisahkan jalan keluar dari
           tindakan yang menyimpan, dan itu urutan yang sama dengan kaki
           borang Bantu bayar. */
        .ck-tombol-deret > :first-child { margin-right: auto; }
        /* Tombolnya melebar merata di ponsel: empat tombol selebar isinya
           masing-masing membentuk tangga yang tepi kanannya tidak pernah rata.

           min-width: 0 bukan hiasan. Anak kisi bawaannya min-width:auto —
           selebar isi terkecilnya — dan .dsb-tombol memakai white-space:
           nowrap, jadi "Simpan Status" menolak menyusut dan tombolnya menjulur
           KELUAR kartunya. Tidak ada galat, tidak ada bilah gulir: tulisannya
           sekadar terpotong di tepi layar. */
        @media (max-width: 575.98px) {
            .ck-tombol-deret { display: grid; grid-template-columns: 1fr 1fr; }
            .ck-tombol-deret > * {
                width: 100%; min-width: 0; justify-content: center;
                padding: 0 10px; font-size: .8rem;
            }
        }
        .ck-tombol-wa { background: #16a34a; color: #fff; border-color: transparent; }
        .ck-tombol-wa i.bi { color: inherit; }
        @media (hover: hover) and (pointer: fine) {
            .ck-tombol-wa:hover { background: #15803d; color: #fff; border-color: transparent; }
        }

        /* Riwayat penggantian bukti. */
        .ck-riwayat-baris {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 6px 0; font-size: .78rem; border-top: 1px solid var(--dsb-tepi, #e9edf3);
        }
        .ck-riwayat-baris:first-of-type { border-top: 0; }
    </style>

    {{-- Pembungkus .dsb WAJIB ada, bukan sekadar penanda.

         Seluruh warna bahasa rupa dasbor — tepi, tinta, dan warna redup —
         hidup sebagai peubah CSS yang ditetapkan PADA kelas .dsb, bukan pada
         :root. Tanpa pembungkus ini `border: 1px solid var(--dsb-tepi)` jadi
         rujukan ke peubah yang tidak ada, dan aturan semacam itu tidak
         dilemahkan melainkan DIBUANG seluruhnya: kotak isian kehilangan
         tepinya sama sekali, bukan cuma berubah warna.

         Gejalanya tidak menyebut sebabnya. Halaman tetap 200, sebagian besar
         kartu tetap benar karena menulis warnanya apa adanya, dan yang
         tersisa cuma satu-dua isian yang "tidak kelihatan kotaknya". --}}
    <div class="dsb">

    @include('livewire.pages.admin.orcha.partials.galat-dsb')

    @if (empty($bukti))
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kosong">
                        <span class="dsb-kosong-ikon"><i class="bi bi-cash-coin"></i></span>
                        <p class="dsb-kosong-judul">Bukti pembayaran ini tidak bisa dibuka</p>
                        <p class="dsb-kosong-ket">
                            Mungkin sudah dihapus di Orcha, atau alamatnya salah ketik.
                        </p>
                        <a href="{{ route('admin.orcha.pembayaran') }}" wire:navigate class="dsb-tombol is-utama">
                            <i class="bi bi-arrow-left"></i><span>Kembali ke daftar</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    @else

        @php
            // Dihitung sekali, dipakai di seluruh lembar: dua jalur ini butuh
            // halaman yang berbeda, bukan halaman sama dengan sedikit tempelan.
            $lewatGerbang = ($bukti['kanal'] ?? 'transfer') === 'doku';
            $tagihanPesanan = $bukti['pesanan']['tagihan'] ?? [];
            $rincianAtas = $bukti['rincian'] ?? null;
            $waPopup = $this->tautanWa($bukti);

            /*
             | Alamat pesanannya, atau null bila kodenya tidak menunjuk apa pun.
             |
             | Jenisnya dari Orcha, BUKAN ditebak dari awalan kodenya di sini.
             | "SK-" memang awalan sewa hari ini, tetapi menebaknya di lemon
             | berarti awalan baru di Orcha diam-diam mengarahkan admin ke
             | layar yang salah — dan layar pendaftaran untuk id penyewaan
             | tidak kosong, ia menampilkan pesanan ORANG LAIN yang kebetulan
             | ber-id sama.
             */
            $tautanPesanan = match (data_get($bukti, 'pesanan.jenis')) {
                'sewa' => route('admin.orcha.penyewaan.detail', data_get($bukti, 'pesanan.id')),
                'pendaftaran' => route('admin.orcha.pendaftaran.detail', data_get($bukti, 'pesanan.id')),
                default => null,
            };
        @endphp

        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <a href="{{ route('admin.orcha.pembayaran') }}" wire:navigate class="dsb-tautan">
                    <i class="bi bi-arrow-left"></i> Semua bukti pembayaran
                </a>

                {{-- Judulnya mengikuti pekerjaan yang benar-benar ada.

                     "Cek Bukti Pembayaran" menyuruh admin memeriksa sesuatu.
                     Untuk pembayaran gerbang tidak ada yang perlu diperiksa —
                     uangnya sudah dipastikan sebelum barisnya lahir — dan judul
                     yang menyuruh memeriksa membuat orang mencari-cari bukti
                     yang memang tidak akan pernah ada. --}}
                <h1 class="dsb-salam">
                    {{ $lewatGerbang ? 'Pembayaran Online' : 'Cek Bukti Pembayaran' }}
                </h1>

                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-hash me-1"></i>{{ $bukti['kode'] }}
                        · {{ $bukti['jenis_label'] }}
                    </span>
                    <span class="d-block">
                        Dikirim {{ $tgl($bukti['dibuat_pada'], 'j F Y, H:i') }}
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <span class="dsb-lencana {{ $lencanaStatus[$bukti['status']] ?? 'is-abu' }}">
                    {{ $bukti['status_label'] }}
                </span>
            </div>
        </header>

        <section class="dsb-bagian">
            <div class="dsb-rak">
                {{-- Kolomnya melebar penuh saat panel bukti tidak ditampilkan.

                     Membiarkannya tetap 7 dari 12 menyisakan separuh halaman
                     kosong di kanan — dan ruang kosong sebesar itu terbaca
                     sebagai sesuatu yang gagal dimuat, bukan sebagai
                     kelegaan. --}}
                <div class="{{ $lewatGerbang ? 'k-12' : 'k-7' }}">
                    <div class="dsb-rak">
                        {{-- Nominal dibesarkan sendiri. Inilah angka yang
                             dicocokkan dengan mutasi rekening, dan salah baca
                             satu digit di sini berarti salah menyatakan pesanan
                             sudah lunas. --}}
                        <div class="dsb-kartu k-12 ck-nominal">
                            <div class="dsb-kartu-isi">
                                {{-- Angka besarnya adalah uang yang BENAR-BENAR
                                     MASUK, termasuk kode uniknya — itu yang akan
                                     dicocokkan admin dengan mutasi atau dashboard
                                     DOKU. Yang masuk ke tagihan lebih kecil, dan
                                     dipecah tepat di bawahnya supaya selisihnya
                                     tidak pernah jadi teka-teki. --}}
                                <span class="dsb-label">
                                    {{ $lewatGerbang ? 'Uang yang diterima' : 'Nominal yang dikirim' }}
                                </span>
                                <div class="ck-nominal-angka">
                                    Rp {{ number_format($rincianAtas['total'] ?? $bukti['nominal'], 0, ',', '.') }}
                                </div>
                                <span class="ck-nominal-tgl">
                                    <i class="bi bi-calendar-event"></i>
                                    {{ $tgl($bukti['tanggal_transfer']) ?: 'tanggal transfer tidak diisi' }}
                                </span>

                                {{-- Pecahan angkanya, untuk pembayaran yang masuk
                                     lewat gerbang.

                                     Satu angka gelondongan memaksa admin menerka
                                     berapa uang mukanya dan berapa yang cuma
                                     penanda — dan pertanyaan itu muncul persis
                                     saat ia menghitung sisa tagihan pelanggan.
                                     Menerkanya menghasilkan sisa yang meleset
                                     beberapa ratus rupiah, cukup untuk membuat
                                     dua orang berdebat tentang siapa yang salah
                                     hitung.

                                     Baris transfer manual tidak punya pecahan,
                                     dan memang tidak seharusnya dikarang:
                                     nominalnya apa adanya seperti di mutasi. --}}
                                @if ($rincian = $bukti['rincian'] ?? null)
                                    <div class="ck-pecahan">
                                        <div class="ck-pecahan-baris">
                                            <span>{{ $bukti['jenis_label'] }} — masuk ke tagihan</span>
                                            <span>Rp {{ number_format($rincian['pokok'], 0, ',', '.') }}</span>
                                        </div>
                                        <div class="ck-pecahan-baris is-unik">
                                            <span>Kode unik <em>(penanda, tidak mengurangi tagihan)</em></span>
                                            <span>+ {{ number_format($rincian['kode_unik'], 0, ',', '.') }}</span>
                                        </div>
                                        <span class="ck-pecahan-tagihan">
                                            <i class="bi bi-receipt-cutoff"></i> {{ $rincian['invoice'] }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Siapa & pesanan apa --}}
                        <div class="dsb-kartu k-12">
                            <div class="dsb-kartu-kepala">
                                <div class="dsb-kartu-kepala-kiri">
                                    <span class="dsb-ikon is-kecil" style="--c: #2b7fb8"><i class="bi bi-person-vcard"></i></span>
                                    <div>
                                        <h2 class="dsb-kartu-judul">Siapa &amp; pesanan apa</h2>
                                        <span class="dsb-kartu-sub">Nama pengirim sering beda dengan nama pemesan.</span>
                                    </div>
                                </div>

                                {{-- Jalan BALIK ke pesanannya.

                                     Sampai 27 Des 2026 layar ini satu arah: admin
                                     masuk dari kartu Uang Masuk, dan keluarnya cuma
                                     lewat tombol Back peramban — yang mengembalikan
                                     dia ke posisi gulung yang hilang, bukan ke tab
                                     Uang yang sedang ia kerjakan.

                                     Tautannya baru bisa dibangun sejak Orcha ikut
                                     mengirim id dan jenis pesanannya. Nama dan
                                     keterangan saja tidak menunjuk baris mana pun,
                                     jadi sebelumnya lemon memang tidak punya bahan
                                     untuk membuatnya — bukan lupa. --}}
                                @if ($tautanPesanan)
                                    <a href="{{ $tautanPesanan }}" wire:navigate
                                        class="dsb-tombol is-lembut" style="--ikon: #2b7fb8"
                                        title="Buka halaman pesanannya">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                        <span>Buka pesanannya</span>
                                    </a>
                                @endif
                            </div>
                            <div class="dsb-kartu-isi">
                                <div class="dsb-data">
                                    @foreach ([
                                        ['bi-person-badge', 'Pengirim', $bukti['atas_nama_pengirim'], null],
                                        [
                                            $lewatGerbang ? 'bi-credit-card-2-front' : 'bi-bank',
                                            $lewatGerbang ? 'Metode pembayaran' : 'Bank pengirim',
                                            $bukti['bank_pengirim'],
                                            null,
                                        ],
                                        ['bi-person-circle', 'Pemesan', $bukti['pesanan']['nama'] ?? '—', $bukti['pesanan']['whatsapp'] ?? null],
                                        ['bi-signpost-split', 'Pesanan', $bukti['pesanan']['keterangan'] ?? '—', null],
                                    ] as [$ikon, $label, $nilai, $tambahan])
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label"><i class="bi {{ $ikon }}"></i>{{ $label }}</span>
                                            <span class="dsb-data-nilai">
                                                {{ $nilai }}
                                                @if ($tambahan)
                                                    <span class="ck-samar">{{ $tambahan }}</span>
                                                @endif
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        @if ($lewatGerbang)
                            {{-- Kalimat yang MENUTUP pekerjaan, bukan yang
                                 menerangkannya.

                                 Admin yang membuka lembar ini sedang bertanya
                                 "saya harus apa?". Untuk pembayaran gerbang
                                 jawabannya "tidak ada", dan jawaban itu harus
                                 datang lebih dulu daripada rinciannya — kalau
                                 tidak, ia terlanjur membaca semuanya untuk
                                 mencari pekerjaan yang tidak ada. --}}
                            <div class="k-12">
                                <div class="ck-beres">
                                    {{-- Centangnya SVG, bukan glif bootstrap-icons.

                                         Glif bi-check-lg digambar di bagian atas
                                         kotak em-nya, jadi line-height:1
                                         menengahkan KOTAKNYA sementara tintanya
                                         tetap duduk tinggi. Terlihat jelas saat
                                         diperbesar 8x: ruang hijau di bawah
                                         centang lebih lebar daripada di atasnya.

                                         Menambalnya dengan translateY sekian
                                         piksel berarti menanam angka sihir yang
                                         akan meleset lagi begitu ukuran kotak
                                         atau versi ikonnya berubah. Jalur yang
                                         digambar sendiri di viewBox simetris
                                         tidak punya masalah itu. --}}
                                    <span class="ck-beres-ikon">
                                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <path d="M6 12.5 L10.5 17 L18 8" stroke="currentColor"
                                                stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="ck-beres-judul">Sudah masuk — tidak ada yang perlu dikerjakan</p>
                                        <p class="ck-beres-isi">
                                            Uangnya dipastikan gerbang pembayaran sebelum catatan ini dibuat.
                                            Tidak ada yang perlu dicocokkan dengan mutasi, dan memang tidak ada
                                            berkas bukti untuk dibuka.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @unless ($bukti['pesanan'])
                            {{-- Kode salah ketik tetap masuk. Yang tidak boleh
                                 terjadi adalah admin menerimanya seolah
                                 pesanannya jelas. --}}
                            <div class="dsb-kartu k-12" style="border-color:#fecaca; background:#fef2f2">
                                <div class="dsb-kartu-isi">
                                    <span class="dsb-lencana is-merah">
                                        <i class="bi bi-exclamation-triangle-fill"></i> Kode tidak dikenal
                                    </span>
                                    <p class="dsb-kartu-sub mt-2 mb-0">
                                        Kode <strong>{{ $bukti['kode'] }}</strong> tidak cocok dengan
                                        pesanan mana pun. Cocokkan dulu dengan pemesannya sebelum
                                        menerima — uang yang diakui ke pesanan yang salah lebih sulit
                                        diurai daripada bukti yang ditunda.
                                    </p>
                                </div>
                            </div>
                        @endunless

                        {{-- Posisi tagihan pesanannya.

                             Inilah yang sebenarnya dicari admin sesudah tahu
                             pembayarannya masuk: "berarti kurang berapa lagi?".
                             Selama angka itu tidak ada di sini, ia membuka
                             halaman pendaftaran hanya untuk satu baris — dan
                             sebagian menghitungnya di kepala, lalu meleset. --}}
                        @if ($tagihanPesanan)
                            <div class="dsb-kartu k-12">
                                <div class="dsb-kartu-kepala">
                                    <div class="dsb-kartu-kepala-kiri">
                                        <span class="dsb-ikon is-kecil" style="--c: #d97706"><i class="bi bi-receipt"></i></span>
                                        <div>
                                            <h2 class="dsb-kartu-judul">Posisi tagihan pesanan ini</h2>
                                            <span class="dsb-kartu-sub">Angkanya dihitung di Orcha.</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="dsb-kartu-isi">
                                    <div class="ck-tagihan">
                                        @foreach ([
                                            ['Total tagihan', $tagihanPesanan['total_teks'], ''],
                                            ['Sudah dibayar', $tagihanPesanan['sudah_teks'], 'is-masuk'],
                                            [$tagihanPesanan['lunas'] ? 'Lunas' : 'Sisa', $tagihanPesanan['sisa_teks'], $tagihanPesanan['lunas'] ? 'is-lunas' : 'is-sisa'],
                                        ] as [$label, $nilai, $rasa])
                                            <div class="ck-tagihan-sel {{ $rasa }}">
                                                <span class="ck-tagihan-lbl">{{ $label }}</span>
                                                <span class="ck-tagihan-nil">{{ $nilai }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($bukti['catatan'])
                            <div class="dsb-kartu k-12">
                                <div class="dsb-kartu-isi">
                                    <span class="dsb-label">Catatan pelanggan</span>
                                    <div class="ck-kutip mt-1">{{ $bukti['catatan'] }}</div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Seluruh kolom bukti TIDAK ditampilkan untuk pembayaran
                     gerbang.

                     Kotak gambar kosong bertuliskan "belum ada berkas bukti"
                     adalah pertanyaan yang tidak punya jawaban: admin
                     membacanya sebagai sesuatu yang hilang dan mulai
                     mencarinya. Isian "lampirkan bukti susulan" di bawahnya
                     lebih buruk lagi — ia menawarkan pekerjaan yang tidak
                     seharusnya ada. --}}
                @unless ($lewatGerbang)
                    <div class="k-5">
                        <div class="dsb-kartu">
                            <div class="dsb-kartu-kepala">
                                <div class="dsb-kartu-kepala-kiri">
                                    <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-receipt-cutoff"></i></span>
                                    <div>
                                        <h2 class="dsb-kartu-judul">Bukti transfer</h2>
                                        <span class="dsb-kartu-sub">Cocokkan nominalnya dengan mutasi rekening.</span>
                                    </div>
                                </div>
                            </div>
                            <div class="dsb-kartu-isi">
                                @if ($bukti['bukti'])
                                    <button type="button" class="ck-bukti"
                                        data-bukti="{{ $tautanBukti($bukti['bukti']) }}"
                                        data-bukti-keterangan="{{ $bukti['kode'] }} · {{ $bukti['nominal_formatted'] }} · {{ $bukti['bank_pengirim'] }} a.n. {{ $bukti['atas_nama_pengirim'] }}">
                                        <img src="{{ $tautanBukti($bukti['bukti']) }}" alt="Bukti transfer">
                                        <span class="ck-bukti-perbesar">
                                            <i class="bi bi-arrows-fullscreen"></i> Klik untuk memperbesar
                                        </span>
                                    </button>
                                @else
                                    <div class="dsb-kosong">
                                        <span class="dsb-kosong-ikon"><i class="bi bi-image"></i></span>
                                        <p class="dsb-kosong-judul">Belum ada berkas bukti</p>
                                        <p class="dsb-kosong-ket">
                                            Pelanggan tidak melampirkannya, atau catatan ini dibuat
                                            admin tanpa gambar.
                                        </p>
                                    </div>
                                @endif

                                {{-- Bukti susulan, atau pengganti bukti yang
                                     sudah ada.

                                     Sebelum ini satu-satunya jalur yang menerima
                                     berkas adalah pencatatan pembayaran BARU.
                                     Admin yang lupa melampirkan buktinya tinggal
                                     punya dua pilihan, dan dua-duanya buruk:
                                     mencatat ulang — yang menghitung uangnya dua
                                     kali sehingga tagihannya salah — atau
                                     membiarkannya tanpa gambar. --}}
                                <div class="dsb-medan mt-3">
                                    <label class="dsb-label" for="ck-bukti-baru">
                                        {{ $bukti['bukti'] ? 'Ganti bukti' : 'Lampirkan bukti susulan' }}
                                    </label>

                                    <input type="file" id="ck-bukti-baru" accept="image/*" wire:model="buktiBaru"
                                        class="dsb-isian @error('buktiBaru') is-galat @enderror">

                                    <div wire:loading wire:target="buktiBaru,unggahBukti" class="dsb-label-ket">
                                        <span class="dsb-putar" aria-hidden="true"></span> Mengunggah…
                                    </div>

                                    @error('buktiBaru')
                                        <div class="dsb-galat">{{ $message }}</div>
                                    @else
                                        <div wire:loading.remove wire:target="buktiBaru,unggahBukti" class="dsb-label-ket">
                                            {{ $bukti['bukti']
                                                ? 'Yang lama tetap tersimpan, tidak dihapus.'
                                                : 'Tangkapan layar mutasi rekening.' }}
                                        </div>
                                    @enderror

                                    @if ($buktiBaru)
                                        <button type="button" wire:click="unggahBukti"
                                            wire:loading.attr="disabled" wire:target="unggahBukti"
                                            class="dsb-tombol is-utama mt-2">
                                            <i class="bi bi-cloud-arrow-up"></i><span>Simpan bukti</span>
                                        </button>
                                    @endif
                                </div>

                                {{-- Riwayat penggantian.

                                     Catatan uang yang buktinya berganti
                                     diam-diam adalah hal yang paling sulit
                                     dijelaskan saat dipersoalkan — dan yang
                                     mempersoalkannya biasanya bukan kita. --}}
                                @if (! empty($bukti['bukti_riwayat']))
                                    <div class="mt-3">
                                        <span class="dsb-label">
                                            <i class="bi bi-clock-history"></i>
                                            Bukti sebelumnya ({{ count($bukti['bukti_riwayat']) }})
                                        </span>

                                        @foreach ($bukti['bukti_riwayat'] as $lama)
                                            <div class="ck-riwayat-baris">
                                                <span class="ck-samar">
                                                    Diganti
                                                    {{ $lama['diganti_pada']
                                                        ? \Carbon\Carbon::parse($lama['diganti_pada'])->locale('id')->diffForHumans()
                                                        : '—' }}
                                                    @if ($lama['oleh'])
                                                        · oleh {{ $lama['oleh'] }}
                                                    @endif
                                                </span>

                                                @if ($lama['bukti'])
                                                    <a class="dsb-tautan" href="{{ $tautanBukti($lama['bukti']) }}"
                                                        target="_blank" rel="noopener">Lihat</a>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endunless
            </div>
        </section>

        {{-- Formulir keputusan: pusat perhatian di jalur manual, disembunyikan
             di jalur gerbang.

             Menawarkan "Diterima / Ditolak" untuk uang yang sudah ada di
             rekening bukan cuma mubazir — ia mengundang admin menolak
             pembayaran yang nyata, dan akibatnya menimpa pelanggan yang tidak
             melakukan kesalahan apa pun. Kemampuannya tetap ada untuk keadaan
             langka (sengketa, dana dikembalikan), tetapi harus dibuka dengan
             sengaja. --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    @if ($lewatGerbang)
                        <div class="dsb-kartu-isi">
                            <details class="ck-lipat">
                                <summary><i class="bi bi-sliders"></i> Perlu mengubah status pembayaran ini?</summary>
                                <p class="mt-2">
                                    Hanya untuk keadaan langka seperti sengketa atau dana yang
                                    dikembalikan. Dalam keadaan biasa, biarkan apa adanya.
                                </p>
                    @else
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #16a34a"><i class="bi bi-clipboard-check"></i></span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Keputusan</h2>
                                    <span class="dsb-kartu-sub">Tersimpan ke Orcha, lalu pelanggan dikabari lewat email.</span>
                                </div>
                            </div>
                        </div>
                        <div class="dsb-kartu-isi">
                    @endif

                    {{-- Ditampilkan sebagai pilihan berdampingan, bukan daftar
                         turun. Menerima dan menolak adalah dua tindakan yang
                         berbeda akibatnya, jadi keduanya pantas terlihat
                         sekaligus — bukan bersembunyi di balik satu klik. --}}
                    <div class="ck-putusan-baris mt-2">
                    <div class="ck-putusan">
                        @foreach ($pilihanStatus as $kunci => $label)
                            <label class="ck-pilih-{{ $kunci }}">
                                {{-- @checked ditulis sendiri: tanpa itu tidak ada
                                     satu pun pilihan yang tersorot saat lembar ini
                                     dibuka, dan admin tidak bisa melihat status
                                     yang berlaku sekarang — padahal itu titik
                                     tolak keputusannya. --}}
                                <input type="radio" wire:model="statusBaru"
                                    value="{{ $kunci }}" @checked($statusBaru === $kunci)>
                                <span>
                                    <i class="bi {{ ['menunggu' => 'bi-hourglass-split', 'diterima' => 'bi-check-circle-fill', 'ditolak' => 'bi-x-circle-fill'][$kunci] ?? 'bi-circle' }}"></i>
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>

                    {{-- Pratayang pesan WhatsApp.

                         Ditampilkan langsung di halaman, bukan lewat tautan.
                         Isinya teks yang sama persis dengan yang akan dikirim,
                         jadi apa yang terlihat di sini adalah yang benar-benar
                         dihasilkan server.

                         Ini sekaligus alat pembanding: bila emojinya utuh di
                         sini tetapi berantakan setelah masuk WhatsApp, yang
                         keliru bukan penyusunan pesannya melainkan cara aplikasi
                         WhatsApp membaca tautan — dan tombol Salin di bawah
                         adalah jalan keluarnya. --}}
                    <details class="ck-lipat">
                        <summary><i class="bi bi-eye"></i> Lihat pesan yang akan dikirim</summary>
                        {{-- Isinya diisi skrip perakit emoji. Cadangannya teks
                             tanpa emoji, supaya kotak ini tidak pernah kosong
                             maupun menampilkan penanda mentah. --}}
                        <pre data-wa-pratayang="{{ $this->pesanWa($bukti) }}">{{ $this->pesanWaPolos($bukti) }}</pre>
                        <p>
                            Emoji di atas tampil benar? Berarti pesannya memang benar.
                            Bila di WhatsApp berubah jadi tanda tanya, pakai
                            <strong>Salin Pesan</strong> lalu tempel (⌘V) di sana.
                        </p>
                    </details>
                    </div>

                    <div class="dsb-medan mt-3">
                        {{-- Labelnya HARUS menyebut siapa yang membacanya, dan
                             jawabannya berubah menurut keputusan yang dipilih.

                             Sebelumnya tertulis "ikut terbaca oleh admin lain" —
                             kalimat yang mengundang orang menuliskan hal
                             internal: dugaan, pengingat, nama rekan yang harus
                             mengecek. Padahal isinya ikut tercetak di kwitansi
                             pelanggan. Janji yang dilanggar diam-diam seperti itu
                             baru ketahuan setelah ada pelanggan membaca sesuatu
                             yang tidak pernah ditujukan padanya.

                             Sekarang catatannya memang internal — kecuali saat
                             Ditolak, dan di situ peringatannya berdiri terang di
                             depan mata. --}}
                        <label class="dsb-label ck-label-rangkap" for="ck-catatan-admin">
                            Catatan admin
                            @if ($statusBaru === 'ditolak')
                                <span class="ck-terbaca">
                                    <i class="bi bi-exclamation-triangle-fill"></i> dibaca pelanggan
                                </span>
                            @else
                                <span class="ck-samar">(internal — hanya dibaca admin)</span>
                            @endif
                        </label>

                        <input type="text" id="ck-catatan-admin" class="dsb-isian" wire:model="catatanAdmin"
                            placeholder="Mis. cocok dengan mutasi rekening 15 Agu.">

                        <div class="dsb-label-ket">
                            @if ($statusBaru === 'ditolak')
                                <strong style="color:#b91c1c">Kalimat ini dikirim ke pelanggan.</strong>
                                Tuliskan apa yang perlu ia perbaiki, bukan catatan untuk rekan Anda.
                            @else
                                Tidak ikut ke kwitansi maupun email pelanggan. Satu-satunya
                                pengecualian: bila statusnya <strong>Ditolak</strong>, catatan ini
                                menjadi alasan yang dikirim kepadanya.
                            @endif
                        </div>
                    </div>

                    @if ($lewatGerbang)
                            </details>
                        </div>
                    @else
                        </div>
                    @endif

                    {{-- ============ KELEBIHAN BAYAR BELUM DIPUTUSKAN ============

                         Orcha MENOLAK menerima buktinya selama blok ini terbuka,
                         jadi tidak ada keadaan setengah jadi: statusnya belum
                         berubah, dan titipannya belum ada.

                         Angkanya datang dari Orcha, tidak dihitung ulang di sini.
                         Dua rumus untuk satu angka uang pasti berselisih pada hari
                         salah satunya diubah, dan yang terbaca admin adalah yang
                         di layar. --}}
                    @if ($kelebihanBayar > 0)
                        <div class="dsb-kartu-isi" style="padding-top:0">
                            <div class="ck-lebih">
                                <div class="ck-lebih-kepala">
                                    <i class="bi bi-piggy-bank-fill"></i>
                                    <div style="min-width:0">
                                        <h3 class="ck-lebih-judul">Transfernya lebih dari tagihan</h3>
                                        <p class="ck-lebih-teks">{{ $peringatanKelebihan }}</p>
                                        <span class="ck-lebih-nil">Rp {{ number_format($kelebihanBayar, 0, ',', '.') }}</span>
                                        <p class="ck-lebih-teks">
                                            Pilih dulu nasibnya, baru buktinya bisa diterima.
                                            <strong>Disimpan jadi titipan</strong> berarti uangnya tercatat atas
                                            nama pemesan dan bisa dipakai untuk pesanan berikutnya;
                                            <strong>dikembalikan</strong> berarti ditransfer balik — dan transfer
                                            itu dikerjakan sendiri, tidak ikut tercatat di sini.
                                        </p>
                                    </div>
                                </div>

                                <div class="ck-lebih-pil">
                                    {{-- Tidak ada yang mendapat fokus awal dan tidak ada
                                         yang berwarna penuh sebelum dipilih: dua tombol
                                         berwarna membuat salah satunya terbaca sebagai
                                         yang "benar", padahal yang benar bergantung pada
                                         apa yang diminta pelanggan. --}}
                                    <button type="button" style="--ikon: #0f766e"
                                        wire:click="$set('perlakuanKelebihan', 'saldo')"
                                        @class(['dsb-tombol', 'is-lembut', 'is-pilih' => $perlakuanKelebihan === 'saldo'])>
                                        <i class="bi bi-wallet2"></i><span>Simpan jadi titipan</span>
                                    </button>
                                    <button type="button" style="--ikon: #b45309"
                                        wire:click="$set('perlakuanKelebihan', 'refund')"
                                        @class(['dsb-tombol', 'is-lembut', 'is-pilih' => $perlakuanKelebihan === 'refund'])>
                                        <i class="bi bi-cash-stack"></i><span>Kembalikan ke pelanggan</span>
                                    </button>

                                    @if ($perlakuanKelebihan !== '')
                                        <button type="button" class="dsb-tombol is-awas"
                                            wire:click="simpan" wire:target="simpan" wire:loading.attr="disabled">
                                            <i class="bi bi-check-lg"></i><span>Lanjutkan, terima buktinya</span>
                                        </button>
                                    @endif

                                    {{-- Jalan keluar. Tanpa ini admin yang sadar
                                         nominalnya salah ketik tidak punya pilihan
                                         selain memilih salah satu — dan keduanya
                                         menerima pembayaran yang keliru. --}}
                                    <button type="button" class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                        wire:click="batalkanKeputusanKelebihan">
                                        <i class="bi bi-x-circle"></i><span>Batal</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Kaki lembar: keputusannya disimpan di sini, dan kabar ke
                         pelanggan berangkat dari sini juga. --}}
                    <div class="dsb-kartu-isi" style="padding-top:0">
                        {{-- Disebutkan sebelum tombolnya ditekan, bukan sesudah:
                             yang menerima email adalah pelanggan, dan email tidak
                             bisa ditarik. --}}
                        <div class="ck-kaki">
                        <div class="ck-kabar">
                            <i class="bi bi-envelope"></i>
                            <span>
                                @if ($lewatGerbang)
                                    Pelanggan sudah menerima tanda terimanya lewat email begitu
                                    pembayaran ini masuk.
                                @else
                                    Pelanggan otomatis dikabari lewat email setelah status disimpan.
                                @endif
                            </span>
                        </div>

                        {{-- Kabar WhatsApp bersebelahan dengan Simpan: begitu
                             statusnya diputuskan, mengabari pelanggan adalah
                             langkah berikutnya yang wajar — bukan sesuatu yang
                             harus dicari lagi di daftar.

                             Isinya mengikuti status yang TERSIMPAN, bukan yang
                             baru dipilih di layar. Mengabari "sudah diterima"
                             untuk sesuatu yang belum disimpan berarti menjanjikan
                             yang belum tercatat. --}}
                        <div class="ck-tombol-deret">
                            <a href="{{ route('admin.orcha.pembayaran') }}" wire:navigate class="dsb-tombol is-lembut">
                                {{-- "Batal" hanya benar bila ada yang sedang
                                     dikerjakan. Di lembar yang cuma dibaca, kata
                                     itu membuat orang mengira ia sedang
                                     membatalkan pembayarannya. --}}
                                <i class="bi bi-arrow-left"></i>
                                <span>{{ $lewatGerbang ? 'Kembali' : 'Batal' }}</span>
                            </a>

                            @if ($waPopup)
                                {{-- Tombol salin berdiri sendiri, tidak hanya
                                     menumpang di tombol WA. Bila emojinya
                                     berantakan di aplikasi WhatsApp, inilah jalan
                                     yang pasti: menempel memindahkan karakter yang
                                     sama persis, tanpa sandi yang perlu dibaca
                                     ulang. --}}
                                <button type="button" class="dsb-tombol is-lembut"
                                    data-wa-pesan="{{ $this->pesanWa($bukti) }}"
                                    title="Salin teks pesannya untuk ditempel di WhatsApp">
                                    <i class="bi bi-clipboard"></i><span>Salin Pesan</span>
                                </button>

                                <a href="{{ $waPopup }}" target="_blank" rel="noopener"
                                    class="dsb-tombol ck-tombol-wa"
                                    data-wa-pesan="{{ $this->pesanWa($bukti) }}">
                                    <i class="bi bi-whatsapp"></i><span>Kabari via WA</span>
                                </a>
                            @endif

                            {{-- Ikonnya berganti pemintal selama disimpan.

                                 Menyimpan status berarti menembak Orcha, dan
                                 Orcha sekaligus mengirim email ke pelanggan —
                                 jadi jedanya terasa. Tombol yang tidak berubah
                                 apa-apa selama itu membuat admin mengira
                                 tekanannya tidak masuk lalu menekannya lagi, dan
                                 email keduanya sudah berangkat sebelum ia sempat
                                 menyesal.

                                 Menyasar simpan() secara khusus: tanpa itu,
                                 tombol ini ikut memintal setiap kali ada
                                 permintaan lain di halaman yang sama. --}}
                            <button type="button" class="dsb-tombol is-utama"
                                wire:click="simpan" wire:target="simpan" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="simpan" class="orcha-ikon-teks">
                                    <i class="bi bi-save"></i> Simpan Status
                                </span>
                                {{-- .orcha-ikon-teks, BUKAN .d-inline-flex
                                     milik Bootstrap.

                                     Keduanya sama-sama menjajarkan ikon dengan
                                     teksnya, tetapi kelas Bootstrap memakai
                                     !important. Itu mengalahkan aturan
                                     penyembunyi [wire:loading]{display:none} di
                                     partial gaya, dan pemintalnya tergambar dari
                                     awal — justru karena kelas tata letaknya.

                                     .orcha-ikon-teks tidak ber-!important dan
                                     ditulis lebih awal di berkas gaya yang sama,
                                     jadi penyembunyinya tetap menang sampai
                                     Livewire sendiri yang menampilkannya. --}}
                                <span wire:loading wire:target="simpan" class="orcha-ikon-teks">
                                    <span class="dsb-putar is-kecil" aria-hidden="true"></span> Menyimpan…
                                </span>
                            </button>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif
    </div>


    @include('livewire.pages.admin.orcha.partials.salin-wa')
    @include('livewire.pages.admin.orcha.partials.pratinjau-bukti')
    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
