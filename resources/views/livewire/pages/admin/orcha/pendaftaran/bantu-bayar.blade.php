@section('title')
Bantu Bayar Pendaftaran || lemon
@stop

<div class="page-heading">
    <style>
        /* Gaya borang, pil jenis, kartu jalur, dan panel hasilnya datang dari
           partials/bayar-gaya — SATU salinan untuk tiga layar (Catat Sewa,
           Bantu Bayar Sewa, dan halaman ini). Yang tinggal di sini cuma yang
           memang hanya berlaku di halaman ini. */
        .pb-bantu-halaman .sw-hasil-tautan { margin-top: 14px; }
        .pb-bantu-halaman .sw-kaki-borang {
            display: flex; flex-wrap: wrap; align-items: center; gap: 12px;
            margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--dsb-tepi);
        }
        .pb-bantu-halaman .sw-kaki-ket {
            flex: 1 1 16rem; min-width: 0; margin: 0;
            font-size: .82rem; line-height: 1.55; color: var(--dsb-redup);
        }
        .pb-bantu-halaman .sw-kaki-aksi { display: flex; gap: 8px; margin-left: auto; }
        .pb-bantu-halaman .sw-lipat { display: contents; }

        /* Ringkasan pesanan: siapa, trip apa, dan berapa sisanya — tiga hal
           yang ditanyakan admin sebelum menyebut angka lewat telepon. Tanpa
           ini halaman ini berdiri tanpa menyebut pesanan siapa, dan admin
           yang membuka dua tab tidak punya cara membedakannya. */
        .pb-bantu-halaman .pb-ringkas { display: grid; gap: 10px 18px; margin-bottom: 4px; }
        @media (min-width: 768px) {
            .pb-bantu-halaman .pb-ringkas { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        .pb-bantu-halaman .pb-ringkas-sel {
            display: grid; gap: 2px; min-width: 0;
            padding: 12px 14px; border-radius: 12px;
            border: 1px solid var(--dsb-tepi); background: #fff;
        }
        .pb-bantu-halaman .pb-ringkas-sel span {
            font-size: .72rem; font-weight: 800; letter-spacing: .05em;
            text-transform: uppercase; color: var(--dsb-redup);
        }
        .pb-bantu-halaman .pb-ringkas-sel b {
            font-size: .95rem; font-weight: 800; font-variant-numeric: tabular-nums;
            overflow-wrap: anywhere;
        }
        /* Pita "ini yang tadi, bukan yang baru". Kuning, karena ia menahan
           satu perbuatan — menekan "Buatkan tautannya" sekali lagi — bukan
           sekadar memberi tahu. */
        .pb-bantu-halaman .pb-tagihan-lama {
            display: flex; align-items: flex-start; gap: 9px;
            margin: 14px 0 0; padding: 11px 14px;
            border: 1px solid #fde68a; border-radius: 12px;
            background: #fffbeb; color: #92400e;
            font-size: .82rem; line-height: 1.55;
        }
        .pb-bantu-halaman .pb-tagihan-lama > i.bi { flex: 0 0 auto; margin-top: .1em; }
        .pb-bantu-halaman .pb-tagihan-lama > span { min-width: 0; }

        /* Kalimat di bawah kotak "Yang ditagih" jadi PITA berikon.

           Diminta pemilik proyek 24 Des 2026 atas tangkapan barisnya:
           "tampilkan alert nya yang menarik". Yang dibaca di situ jawaban
           atas pertanyaan terpenting halaman ini — berapa yang akan
           ditagihkan — dan sebelum ini ia abu-abu setipis keterangan isian,
           sebaris penuh tanpa batas kiri, persis seperti catatan kaki yang
           boleh dilewati. Admin yang membacakannya lewat telepon tidak punya
           satu pun tanda di mana angkanya berada.

           Tiga rupa, karena tiga keadaan yang berbeda — dan menyamakannya
           membuat "belum bisa dicicil" terbaca sama tenangnya dengan angka
           yang sudah pasti.

           Disaring .sw-ditagih-ket.pb-pita (0,3,0), bukan .pb-pita saja:
           aturan bersamanya di partials/bayar-gaya berspesifisitas 0,2,0 DAN
           ditulis SESUDAH blok ini di markah, jadi yang sederajat kalah. */
        /* SELEBAR BARISNYA, dan ini PEMBALIKAN yang disengaja.

           Bentuk sebelumnya `width: fit-content` — pita yang memeluk
           kalimatnya, meniru pil keterangan di layar Daftarkan Rombongan.
           Alasannya waktu itu: pita selebar kartu untuk kalimat sependek ini
           menyisakan tint kosong di kanannya. Pemilik proyek melihat hasilnya
           dan menjawab "masih ada space kosong" (24 Des 2026) — yang terbaca
           lubang bukan tint yang melar, melainkan PUTIH di kanan pitanya.

           Yang menutup ruang itu bukan melebarkan kotaknya melainkan
           MEMBAGINYA: kalimatnya memang dua fakta, dan yang kedua pindah ke
           ujung kanan baris. Pola yang sama dengan panel tautan
           (.sw-hasil-rak) dan sudah melewati koreksi di sana. */
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita {
            display: flex; align-items: flex-start; gap: 4px 14px;
            padding: 10px 13px; border-radius: 12px;
            border: 1px solid transparent;
            font-size: .82rem; line-height: 1.55;
        }
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita > i.bi {
            flex: 0 0 auto; font-size: .95rem; margin-top: .06em;
        }
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita .pb-pita-utama {
            flex: 1 1 auto; min-width: 0;
        }
        /* Fakta kedua menempel ujung kanan — itu yang mengisi ruangnya.
           Tidak pernah menyusut lebih dulu (flex-shrink 0): yang mengalah
           kalimat kirinya, karena ia yang punya tempat untuk membungkus. */
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita .pb-pita-sisi {
            flex: 0 0 auto; margin-left: auto; font-size: .78rem;
        }
        /* Angka uang TIDAK boleh patah dua baris: yang membacanya menduga
           digit yang berpindah baris, lalu menyebutkannya lewat telepon. */
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita strong {
            font-weight: 800; font-variant-numeric: tabular-nums; white-space: nowrap;
        }

        /* Jawabannya: angkanya sudah pasti. Biru, serumpun dengan kartu
           nominal di sebelahnya — keduanya menyebut angka yang sama. */
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.is-angka {
            border-color: #bae6fd; background: #f0f9ff; color: #075985;
        }
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.is-angka > i.bi { color: #0284c7; }
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.is-angka strong { color: #0c4a6e; }
        /* #0369a1 = 5,57:1 di atas tint ini. #0284c7 yang dipakai ikonnya
           cuma 3,84:1 — cukup untuk bentuk, tidak untuk huruf sekecil ini. */
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.is-angka .pb-pita-sisi { color: #0369a1; }

        /* Belum bisa dijawab karena admin belum mengisi — netral, bukan
           peringatan: tidak ada yang salah, cuma belum diketik.

           Tintanya #475569, bukan --dsb-redup. Redup di atas tint INI
           sebenarnya lolos tipis (4,62:1 terukur), tetapi tint yang sedikit
           lebih gelap sudah menjatuhkannya — #6b7280 di atas #f1f5f9 cuma
           4,41:1 — dan ini teks terkecil di kartunya. 7,24:1 tidak
           bergantung pada satu digit latar yang bisa berubah besok. */
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.is-isi {
            border-color: var(--dsb-tepi); background: #f8fafc; color: #475569;
        }
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.is-isi > i.bi { color: #64748b; }
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.is-isi .pb-pita-sisi { color: #475569; }

        /* Titipan yang bisa dipakai: TAWARAN, bukan peringatan dan bukan
           angka yang sudah pasti.

           Hijau-teal, satu-satunya di halaman ini, dan itu disengaja: biru
           sudah dipakai "angkanya sudah pasti" dan kuning "ada yang
           menahan". Tawaran yang berwarna sama dengan salah satunya akan
           dilewati — yang biru dibaca sebagai angka final, yang kuning
           sebagai masalah.

           Terukur, bukan dikira: #115e59 di atas #f0fdfa = 7,27:1, ikonnya
           #0f766e = 5,25:1, dan angka tebalnya #134e4a = 9,09:1. Ketiganya
           lolos sebagai HURUF, jadi tidak ada bagian pita ini yang
           bersandar pada pengecualian "cukup untuk bentuk". */
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.pb-titipan {
            border-color: #99f6e4; background: #f0fdfa; color: #115e59;
            align-items: center;
        }
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.pb-titipan > i.bi { color: #0f766e; }
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.pb-titipan strong { color: #134e4a; }

        /* Tombolnya SEJAJAR kalimatnya, di ujung kanan — tempat yang sama
           dengan .pb-pita-sisi pada pita lain. Tombol yang turun ke barisnya
           sendiri meninggalkan separuh baris kosong di kanan kalimat, cacat
           yang sudah dua kali dilaporkan pemilik proyek di layar ini. */
        .pb-bantu-halaman .pb-titipan-aksi {
            flex: 0 0 auto; margin-left: auto; white-space: nowrap;
        }

        /* Menahan: aturan Orcha, atau Orcha yang tidak menjawab. Kuning
           sama dengan pita "tagihan yang sudah dibuat" di bawah — keduanya
           menahan sebuah perbuatan, bukan sekadar memberi tahu. */
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.is-tahan {
            border-color: #fde68a; background: #fffbeb; color: #92400e;
        }
        .pb-bantu-halaman .sw-ditagih-ket.pb-pita.is-tahan > i.bi { color: #b45309; }

        /* Di bawah 768 kedua bagiannya bertumpuk.

           Di situ kotak "Yang ditagih" sendiri sudah bertumpuk — satu lajur,
           bukan dua — dan fakta kedua yang dipaksa tetap di ujung kanan
           menyisakan baris kiri yang separuh kosong, persis lubang yang baru
           saja ditutup. Bertumpuk, keduanya mengisi lebarnya masing-masing. */
        /* Kepala kartu pencatatan uang masuk: kalimat di kiri, tombol di
           kanan, sejajar — bentuk yang sama dengan kepala kartu Bantu Bayar
           sewa. Tombol yang turun ke barisnya sendiri di lebar meja
           meninggalkan separuh baris kosong di kanan kalimatnya.
           Judulnya sengaja TIDAK dikutip di komentar ini: blok gaya ikut
           terkirim ke peramban, jadi kalimat yang ditulis di sini membuat uji
           yang mencari kalimat itu lolos atau gagal karena komentarnya,
           bukan karena kartunya. */
        .pb-bantu-halaman .pb-masuk-kepala {
            display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px;
        }
        .pb-bantu-halaman .pb-masuk-teks { flex: 1 1 18rem; min-width: 0; }
        .pb-bantu-halaman .pb-masuk-judul {
            margin: 0; font-size: .95rem; font-weight: 800; color: var(--dsb-tinta);
        }
        .pb-bantu-halaman .pb-masuk-ket {
            margin: 3px 0 0; font-size: .82rem; line-height: 1.55; color: var(--dsb-redup);
        }
        .pb-bantu-halaman .pb-masuk-kepala > .dsb-tombol { flex: 0 0 auto; margin-left: auto; }

        @media (max-width: 575.98px) {
            .pb-bantu-halaman .pb-masuk-kepala > .dsb-tombol {
                width: 100%; margin-left: 0; justify-content: center;
            }
        }

        @media (max-width: 575.98px) {
            /* Tombolnya selebar pita, dan tingginya 44px — di ponsel ia
               ditekan dengan jempol, dan tombol yang memeluk labelnya di
               ujung kanan baris menyisakan kalimat yang separuh kosong. */
            .pb-bantu-halaman .pb-titipan-aksi {
                width: 100%; margin-left: 0; margin-top: 2px;
                min-height: 44px; justify-content: center;
            }
            /* Ikonnya kembali rata ATAS: dengan tombol yang turun, pitanya
               setinggi empat baris dan ikon yang di tengah mengambang jauh
               dari kalimat yang ia tandai. */
            .pb-bantu-halaman .sw-ditagih-ket.pb-pita.pb-titipan { align-items: flex-start; }
        }

        @media (max-width: 767.98px) {
            .pb-bantu-halaman .sw-ditagih-ket.pb-pita { flex-wrap: wrap; }
            /* flex: 1 1 0, BUKAN basis mendekati 100%: basis sebesar itu tidak
               muat sebaris dengan ikonnya, jadi ikonnya terdorong ke barisnya
               sendiri dan berdiri sendirian di atas kalimatnya — terpotret
               begitu di 390px. Dengan basis nol ia mengambil sisa baris
               pertama, tepat di sebelah ikonnya. */
            .pb-bantu-halaman .sw-ditagih-ket.pb-pita .pb-pita-utama { flex: 1 1 0; }
            .pb-bantu-halaman .sw-ditagih-ket.pb-pita .pb-pita-sisi {
                flex-basis: 100%; margin-left: 0;
            }
        }

        @media (max-width: 575.98px) {
            .pb-bantu-halaman .sw-kaki-aksi { width: 100%; margin-left: 0; }
            .pb-bantu-halaman .sw-kaki-aksi > .dsb-tombol { flex: 1 1 auto; justify-content: center; }
        }
    </style>

    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')
    @include('livewire.pages.admin.orcha.penyewaan.partials.bayar-gaya')

    <div class="dsb pb-bantu-halaman">
        @if ($galat)
            @include('livewire.pages.admin.orcha.partials.galat-dsb', ['galat' => $galat])
        @endif

        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-hero-judul">Bantu bayar</h1>
                <p class="dsb-hero-ket">
                    Jawab "bayarnya ke mana" untuk pendaftaran
                    <strong>{{ $pendaftaran['kode'] ?? '—' }}</strong>, lalu kirim jawabannya
                    lewat percakapan yang sedang berjalan.
                </p>
            </div>
            <div class="dsb-hero-aksi">
                <a href="{{ $this->tautanRincian() }}" wire:navigate class="dsb-tombol is-lembut"
                    style="--ikon: #64748b">
                    <i class="bi bi-arrow-left"></i><span>Buka rinciannya</span>
                </a>
            </div>
        </header>

        <div class="dsb-kartu">
            <div class="dsb-kartu-isi">
                <div class="pb-ringkas">
                    <div class="pb-ringkas-sel">
                        <span>Pemesan</span>
                        <b>{{ $pendaftaran['nama'] ?? '—' }}</b>
                    </div>
                    <div class="pb-ringkas-sel">
                        <span>Trip</span>
                        <b>{{ $pendaftaran['nama_paket'] ?? data_get($pendaftaran, 'paket.nama', '—') }}</b>
                    </div>
                    <div class="pb-ringkas-sel">
                        <span>Sisa tagihan</span>
                        <b>{{ $pendaftaran['tagihan']['sisa_teks'] ?? '—' }}</b>
                    </div>
                </div>

        @if (! $dokuHidup && ! $rekening)
            {{-- Menolak membuka borangnya berarti halaman kosong tanpa
                 penjelasan, jadi yang hilang DISEBUTKAN beserta apa yang
                 masih bisa dikerjakan: uangnya tetap bisa diterima, yang
                 hilang cuma cara memberitahukannya dari sini. --}}
            <div class="dsb-kosong">
                <span class="dsb-kosong-ikon"><i class="bi bi-wallet2"></i></span>
                <p class="dsb-kosong-judul">Belum ada cara bayar yang aktif</p>
                <p class="dsb-kosong-ket">
                    Nomor rekening belum disetel di Orcha dan pembayaran lewat DOKU sedang
                    dimatikan. Uang yang sudah diterima tetap bisa dicatat di halaman
                    rinciannya — menerima uang tidak menunggu satu pun jalur bayar hidup.
                </p>
            </div>
        @else
        {{-- sw-bayar-blok: pembungkus yang dituju gaya bersamanya di
             partials/bayar-gaya.blade.php — berkas yang sama dengan yang
             dipakai Catat Sewa dan Bantu Bayar Sewa. Tiga layar yang menagih
             hal yang sama dengan bentuk berbeda akan menyimpang diam-diam. --}}
        <div class="sw-bayar-blok">
            <div class="row g-3">
                {{-- Pemilih dan ANGKANYA bersebelahan: admin membacakannya
                     lewat telepon sambil mengganti pilihan, dan angka yang
                     pindah tempat tiap kali membuatnya berhenti di tengah
                     kalimat untuk mencarinya lagi. --}}
                <div class="col-12">
                  <div class="sw-ditagih">
                    <div class="sw-ditagih-medan">
                    <span class="dsb-label" id="pb-jenis-label">Yang ditagih <span class="dsb-wajib">*</span></span>
                    <div class="sw-jenis" role="group" aria-labelledby="pb-jenis-label">
                        @foreach ($this->pilihanJenis() as $pilih)
                            <button type="button"
                                data-jenis="{{ $pilih['nilai'] }}"
                                class="sw-jenis-pil{{ $bantuJenis === $pilih['nilai'] ? ' is-pilih' : '' }}"
                                aria-pressed="{{ $bantuJenis === $pilih['nilai'] ? 'true' : 'false' }}"
                                aria-label="{{ $pilih['aria'] }}"
                                wire:click="$set('bantuJenis', '{{ $pilih['nilai'] }}')">
                                <b>{{ $pilih['judul'] }}</b>
                                <small>{{ $pilih['ket'] }}</small>
                            </button>
                        @endforeach
                    </div>
                    </div>

                    {{-- Kartu nominal: ia yang MENANYAKAN sekaligus MENJAWAB
                         pada jenis "sebagian". --}}
                    <div class="sw-ditagih-angka">
                        <span class="sw-ditagih-label">
                            Nominalnya
                            @if ($bantuJenis === 'sebagian')<span class="dsb-wajib">*</span>@endif
                        </span>
                        @if ($bantuJenis === 'sebagian')
                            <div class="orcha-rupiah">
                                <label class="visually-hidden" for="pb-nominal">Berapa yang ditagih</label>
                                <input id="pb-nominal" type="text" inputmode="numeric"
                                    class="dsb-isian @error('bantuNominal') is-galat @enderror"
                                    wire:model.blur="bantuNominal" value="{{ $bantuNominal }}"
                                    placeholder="mis. 250.000">
                            </div>
                            @error('bantuNominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                            {{-- Batas atasnya disebut SEBELUM diketik, bukan sesudah
                                 ditolak: admin yang sedang di telepon mengetik
                                 angka yang baru saja disebut penelepon, dan
                                 penolakan sesudahnya terbaca sebagai "sistemnya
                                 bermasalah" di hadapan orang yang menunggu. --}}
                            <small>Paling banyak sisa tagihannya, {{ $pendaftaran['tagihan']['sisa_teks'] ?? '—' }}</small>
                        @else
                            {{-- "—", bukan "Rp 0": nol yang tercetak sebagai uang
                                 terbaca sebagai tagihan nol rupiah, dan admin yang
                                 membacakannya lewat telepon menyebut angka itu. --}}
                            <b>{{ $this->nominalDitagih() ?? '—' }}</b>
                            {{-- Satu pintu di komponennya: tiga keadaan uang
                                 muka punya angka pembanding yang berbeda, dan
                                 @if berantai di Blade hanya pernah tahu dua.
                                 Lihat asalNominal(). --}}
                            @if ($asal = $this->asalNominal())
                                <small>{{ $asal }}</small>
                            @endif
                        @endif
                    </div>

                    {{-- Angkanya DIEJA sekali lagi sebagai kalimat utuh, dan di
                         sinilah kode uniknya disebut.

                         Bentuk lamanya mencetak nominal hanya di dalam pemilih
                         <select>, dan di tangkapan layar pemilik proyek pilihan
                         terpanjangnya terbaca "Pelunasan — seluruh sisanya Rp":
                         angka uangnya terpotong habis, di layar yang justru
                         dipakai untuk menagih. <select> tidak membungkus dan
                         tidak memberi elipsis, jadi lebar saja bukan jaminan —
                         baris inilah jaminannya, di tempat yang tidak ada
                         pemotongnya.

                         Kode unik ikut disebut di tempat yang sama: yang masuk
                         rekening nanti BUKAN angka ini persis, dan admin yang
                         menyebutkan nominalnya lewat WhatsApp perlu tahu itu
                         SEBELUM menyebutkannya — sesudah tagihannya terbit,
                         angkanya tidak bisa ditarik lagi. --}}
                    {{-- ===== Titipan pemesan =====

                         DI SINI, bukan hanya di halaman rincian. Halaman
                         inilah tempat tagihannya dibuat, dan sampai pita ini
                         ada ia satu-satunya layar yang tidak pernah menyebut
                         bahwa pemesannya punya uang menganggur. Admin yang
                         lupa membuka rinciannya lebih dulu menerbitkan
                         tagihan sebesar uang muka penuh — pemesan membayar
                         uang yang sudah ia serahkan.

                         Di ATAS pita "yang akan ditagihkan", dan itu urutan
                         yang menentukan: tawarannya mengubah angka di
                         bawahnya, jadi membacanya sesudah angka itu berarti
                         membacanya terlambat. --}}
                    @php
                        $titipan = $this->titipanPemesan();
                        [$awal, $tengah, $akhir] = $this->kalimatTitipan();
                    @endphp

                    @if ($this->tawariPakaiTitipan())
                        <div class="sw-ditagih-ket pb-pita pb-titipan">
                            <i class="bi bi-wallet2"></i>
                            {{-- Dua bentuk kalimat, dirakit di komponennya:
                                 kalau seluruh titipannya muat, angkanya
                                 disebut SEKALI. Bentuk yang mengulangnya
                                 terpotret di 1280px — satu angka uang yang
                                 sama dua kali dalam satu kalimat membuat
                                 pembacanya berhenti mencari bedanya. --}}
                            <span class="pb-pita-utama">
                                {{ $awal }}
                                <strong>{{ $titipan['nominal_teks'] ?? '' }}</strong>
                                @if ($tengah !== '')
                                    {{ $tengah }}
                                    <strong>{{ $titipan['bisa_dipakai_teks'] ?? '' }}</strong>
                                @endif
                                {{ $akhir }}
                            </span>
                            {{-- Satu tombol, satu arti: pakai sebanyak yang
                                 muat. Nominal sebagian tetap di halaman
                                 rincian, tempat kotak isian dan riwayat
                                 titipannya ada — tiga hal yang tidak muat di
                                 sebuah pita, dan yang dibutuhkan justru saat
                                 admin sedang TIDAK di telepon. --}}
                            <button type="button"
                                class="dsb-tombol is-lembut pb-titipan-aksi pcek-konfirmasi"
                                data-action="pakaiTitipan"
                                data-title="Pakai titipan untuk pesanan ini?"
                                data-text="{{ $titipan['bisa_dipakai_teks'] ?? '' }} dari titipan {{ addslashes($pendaftaran['nama'] ?? '') }} akan dicatat sebagai pembayaran pesanan ini, dan tagihan yang Anda buat sesudah ini tinggal kekurangannya. Tidak ada uang yang berpindah rekening."
                                data-confirm="Ya, pakai titipan" data-icon="question">
                                <i class="bi bi-check2-circle"></i>
                                Pakai titipan
                            </button>
                        </div>
                    @elseif ($this->titipanTakTerpakai())
                        {{-- Punya titipan, tidak ada yang muat. Disebut, bukan
                             dihilangkan: pita yang lenyap tanpa sebab membuat
                             admin mengira titipannya sudah terpakai, lalu ia
                             menjanjikan potongan yang tidak ada. --}}
                        <p class="sw-ditagih-ket pb-pita is-isi">
                            <i class="bi bi-wallet2"></i>
                            <span class="pb-pita-utama">
                                Pemesan punya titipan <strong>{{ $titipan['nominal_teks'] ?? '' }}</strong>,
                                tetapi tidak ada yang bisa dipakai di pesanan ini.
                            </span>
                            <span class="pb-pita-sisi">pesanan lunas atau dibatalkan</span>
                        </p>
                    @endif

                    @if ($this->nominalDitagih())
                        {{-- Dua bagian, dan keduanya MENGISI barisnya.

                             Kalimatnya memang dua fakta yang berbeda —
                             nominalnya, dan bahwa yang masuk rekening nanti
                             bukan angka itu persis — jadi memisahnya bukan
                             memanjang-manjangkan isi demi menutup ruang.
                             "Jangan dibulatkan" kata yang sama dengan petak
                             "Asalnya" di panel tautan: transfer yang
                             dibulatkan tidak dikenali gerbangnya, uangnya
                             masuk, pembayarannya tidak pernah tercatat. --}}
                        <p class="sw-ditagih-ket pb-pita is-angka">
                            <i class="bi bi-cash-stack"></i>
                            <span class="pb-pita-utama">
                                Yang akan ditagihkan <strong>{{ $this->nominalDitagih() }}</strong>
                            </span>
                            <span class="pb-pita-sisi">ditambah kode unik dari Orcha — jangan dibulatkan</span>
                        </p>
                    @elseif ($bantuJenis === 'sebagian')
                        {{-- "—", bukan "Rp 0": nol yang tercetak sebagai uang
                             terbaca sebagai tagihan nol rupiah sekaligus sebagai
                             kegagalan hitung. Yang benar menyuruh mengisinya. --}}
                        <p class="sw-ditagih-ket pb-pita is-isi">
                            <i class="bi bi-pencil-square"></i>
                            <span class="pb-pita-utama">Isi dulu berapa yang ditagih</span>
                            <span class="pb-pita-sisi">angkanya muncul di sini</span>
                        </p>
                    @endif

                    @if ($cicilan['gagal'] ?? false)
                        {{-- Keadaan KETIGA, dan ia yang paling membingungkan
                             kalau dibiarkan diam: Orcha tidak menjawab. Tanpa
                             kalimat ini pilihan "Cicilan" lenyap tanpa sebab,
                             dan admin menyimpulkan pendaftarannya memang tidak
                             bisa dicicil. --}}
                        <p class="sw-ditagih-ket pb-pita is-tahan">
                            <i class="bi bi-wifi-off"></i>
                            <span class="pb-pita-utama">
                                Pilihan cicilan belum bisa ditampilkan — Orcha tidak menjawab
                                saat halaman ini dibuka. Muat ulang halamannya untuk mencoba lagi.
                            </span>
                        </p>
                    @elseif (! ($cicilan['boleh_diangsur'] ?? false) && ! ($cicilan['rencana'] ?? null) && ($cicilan['alasan'] ?? null))
                        {{-- Alasannya disebut, bukan disembunyikan: pemesan di
                             telepon baru saja menanyakannya. --}}
                        <p class="sw-ditagih-ket pb-pita is-tahan">
                            <i class="bi bi-info-circle"></i>
                            <span class="pb-pita-utama">Belum bisa dicicil — {{ $cicilan['alasan'] }}</span>
                        </p>
                    @endif
                  </div>
                </div>

                {{-- ===== Rencana cicilan =====

                     TERBIT SENDIRI begitu Orcha mengizinkan, sama persis dengan
                     halaman Bantu Bayar sewa — pil "Yang ditagih" tidak perlu
                     dipindah dulu. Diminta pemilik proyek 24 Des 2026: "untuk
                     cicilan nya kenapa tidak ada ?".

                     Syaratnya tetap milik Orcha: boleh_diangsur sudah memuat
                     ambang harganya SEKALIGUS ruang kalendernya, jadi tidak ada
                     angka ambang yang disalin ke lemon. --}}
                @if ($bantuJenis === 'angsuran' || ($cicilan['boleh_diangsur'] ?? false) || ($cicilan['rencana'] ?? null))
                    <div class="col-12">
                        <div class="sw-cicilan">
                            @if ($cicilan['rencana'] ?? null)
                                {{-- CICILANNYA yang disebut, bukan terminnya: uang muka
                                     bukan cicilan, dan angka ini dibacakan ke pemesan. --}}
                                @php($cicilanBerlaku = $cicilan['rencana']['jumlah_cicilan'] ?? max(0, (int) $cicilan['rencana']['jumlah_termin'] - 1))
                                <div class="sw-cicilan-kepala">
                                    <strong>Dicicil {{ $cicilanBerlaku }}× — rencananya berlaku.</strong>
                                    <span>Yang ditagih termin terdekat yang belum tertutup.</span>
                                </div>
                                <ol class="sw-cicilan-jadwal">
                                    @foreach ($cicilan['rencana']['termin'] as $termin)
                                        <li class="is-{{ $termin['status'] }}">
                                            <span>{{ $termin['urutan'] === 1 ? 'Uang muka' : 'Cicilan ke-'.($termin['urutan'] - 1) }}</span>
                                            <b>{{ $termin['nominal_teks'] }}</b>
                                            <small>{{ $this->tanggalSaja($termin['jatuh_tempo']) }}</small>
                                            <em>{{ ['lunas' => 'Lunas', 'telat' => 'Telat', 'menunggu' => 'Menunggu'][$termin['status']] ?? $termin['status'] }}</em>
                                        </li>
                                    @endforeach
                                </ol>
                                <div class="sw-cicilan-aksi">
                                    {{-- Latar tint merah, bukan tombol merah pekat: ini
                                         pemicu tindakan merusak, bukan tindakan
                                         merusaknya sendiri. --}}
                                    <button type="button" class="dsb-tombol is-lembut sw-cicilan-batal pcek-konfirmasi"
                                        data-action="batalkanRencanaCicilan"
                                        data-title="Batalkan rencana cicilan {{ $cicilanBerlaku }}×?"
                                        data-text="Uang yang sudah masuk TETAP tercatat dan sisanya tetap sisa — yang hilang cuma jadwalnya, dan seluruh sisa jatuh tempo sebelum keberangkatan."
                                        data-confirm="Ya, batalkan" data-icon="warning">
                                        <i class="bi bi-x-circle"></i><span>Batalkan rencananya</span>
                                    </button>
                                </div>
                            @else
                                {{-- Menawarkan, bukan menyuruh: panel ini terbit tanpa
                                     diminta, dan "Pilih berapa kali" di situ terbaca
                                     seperti langkah wajib. Angkanya dari Orcha.

                                     Kalimatnya dirakit lebih dulu, bukan dicabangkan di
                                     tengah kata: Blade menuntut batas bukan-kata sebelum
                                     tanda at, jadi pembukanya tidak pernah dikompilasi
                                     sementara penutupnya ikut — dan satu penutup liar
                                     merusak seluruh berkas.

                                     Nama direktifnya sengaja TIDAK diketik di komentar
                                     ini. Komentar Blade dibuang sesudah direktif di
                                     dalamnya ikut terbaca, jadi menyebutnya di sini
                                     membuat penanda morph timpang — PenandaMorphAdminTest
                                     menangkapnya, dan memang begitulah ia ketahuan. --}}
                                @php($maksCicilan = (int) ($cicilan['maks_cicilan'] ?? max(0, (int) ($cicilan['maks_termin'] ?? 0) - 1)))
                                <div class="sw-cicilan-kepala">
                                    <strong>{{ $maksCicilan > 0 ? 'Boleh dicicil sampai '.$maksCicilan.'×.' : 'Boleh dicicil.' }}</strong>
                                    <span>
                                        {{ ($cicilan['total_teks'] ?? null) ? 'Totalnya '.$cicilan['total_teks'].'.' : '' }}
                                        Uang muka dulu, sisanya dibagi sebanyak yang dipilih
                                        pemesan — belum ada yang ditagih sampai rencananya dibuat.
                                    </span>
                                </div>

                                <div class="sw-cicilan-pilih">
                                    @foreach ($cicilan['pilihan'] ?? [] as $pilih)
                                        <button type="button"
                                            wire:click="pilihTermin({{ $pilih['jumlah_termin'] }})"
                                            class="sw-cicilan-opsi @if ($cicilanTermin === $pilih['jumlah_termin']) is-pilih @endif">
                                            <b>{{ $pilih['jumlah_cicilan'] ?? max(0, (int) $pilih['jumlah_termin'] - 1) }}×</b>
                                            {{-- Nominal termin KEDUA, bukan pertama: yang
                                                 pertama selalu uang muka dan nominalnya sama
                                                 di semua pilihan. "tiap kali", karena angka
                                                 di tombolnya sudah menyebut jumlahnya. --}}
                                            <small>
                                                @if (isset($pilih['termin'][1]['nominal_teks']))
                                                    {{ $pilih['termin'][1]['nominal_teks'] }} tiap kali
                                                @else
                                                    mulai {{ $pilih['termin'][0]['nominal_teks'] }}
                                                @endif
                                            </small>
                                        </button>
                                    @endforeach
                                </div>

                                @foreach ($cicilan['pilihan'] ?? [] as $pilih)
                                    @if ($cicilanTermin === $pilih['jumlah_termin'])
                                        <ol class="sw-cicilan-jadwal">
                                            @foreach ($pilih['termin'] as $termin)
                                                <li>
                                                    <span>{{ $termin['urutan'] === 1 ? 'Uang muka' : 'Cicilan ke-'.($termin['urutan'] - 1) }}</span>
                                                    <b>{{ $termin['nominal_teks'] }}</b>
                                                    <small>{{ $this->tanggalSaja($termin['jatuh_tempo']) }}</small>
                                                </li>
                                            @endforeach
                                        </ol>
                                    @endif
                                @endforeach

                                <div class="sw-cicilan-aksi">
                                    <button type="button" class="dsb-tombol is-lembut sw-cicilan-buat"
                                        style="--ikon: #0284c7"
                                        wire:click="buatRencanaCicilan" wire:target="buatRencanaCicilan"
                                        wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="buatRencanaCicilan" class="sw-lipat">
                                            <i class="bi bi-calendar2-check"></i><span>Buat rencananya</span>
                                        </span>
                                        <span wire:loading wire:target="buatRencanaCicilan">Menyimpan…</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- ===== Jalurnya: transfer atau DOKU =====

                     DUA jalur, diminta pemilik proyek 24 Des 2026: "buatkan
                     ada transfer dan doku juga sama seperti halaman bantu
                     bayar pada daftar rombongan". Sampai halaman ini ada,
                     layar pendaftaran hanya bisa menjawab DOKU — nomor
                     rekening harus diketik dari ingatan. --}}
                <div class="col-12">
                    <div class="sw-bantu-pil">
                        @if ($rekening)
                            <button type="button" wire:click="pilihCara('transfer')"
                                class="sw-bantu-cara @if ($caraBayar === 'transfer') is-pilih @endif">
                                <i class="bi bi-bank2"></i>
                                <span>
                                    <b>Transfer bank</b>
                                    <small>{{ $rekening['bank'] }} — nomornya dibacakan ke pemesan</small>
                                </span>
                            </button>
                        @endif

                        @if ($dokuHidup)
                            <button type="button" wire:click="pilihCara('doku')"
                                class="sw-bantu-cara @if ($caraBayar === 'doku') is-pilih @endif">
                                <i class="bi bi-qr-code"></i>
                                <span>
                                    <b>Lewat DOKU</b>
                                    <small>Virtual account atau QRIS, bayar saat itu juga</small>
                                </span>
                            </button>
                        @endif
                    </div>
                </div>

                {{-- ===== Jalur 1: transfer ===== --}}
                {{-- ===== Tautan DOKU yang tadi MASIH bisa dibayar =====

                     Ditanyakan pemilik proyek 24 Des 2026: pemesan minta QRIS,
                     admin membuatkannya, lalu pemesan berubah pikiran jadi
                     transfer.

                     Tautannya tidak ikut mati karena jalurnya dipindah — ia
                     hidup setengah jam di DOKU, dan selama itu uang bisa masuk
                     lewatnya. Kalau transfernya sudah dicatat DAN QRIS-nya
                     terlanjur dibayar, yang lahir dua baris "diterima" untuk
                     satu tagihan: kelebihan bayar yang harus dikembalikan.

                     Diletakkan di jalur transfer, bukan di panel DOKU: di panel
                     DOKU peringatannya tidak dibutuhkan — di sana tautan itu
                     memang yang sedang dipakai. --}}
                @if ($caraBayar === 'transfer' && $this->adaTagihanDokuHidup())
                    <div class="col-12">
                        <p class="sw-ditagih-ket pb-pita is-tahan">
                            <i class="bi bi-exclamation-triangle"></i>
                            <span class="pb-pita-utama">
                                Tautan DOKU yang tadi <strong>masih bisa dibayar</strong>@if ($jam = $this->dokuHidupSampai()) sampai pukul <strong>{{ $jam }}</strong>@endif —
                                minta pemesan membayar lewat rekening saja. Tautannya tidak bisa
                                dibatalkan dari sini; ia mati sendiri, dan uang yang terlanjur masuk
                                lewat sana harus dikembalikan.
                            </span>
                        </p>
                    </div>
                @endif

                @if ($caraBayar === 'transfer' && $rekening)
                    <div class="col-12">
                        <div class="sw-transfer"
                            @include('livewire.pages.admin.orcha.penyewaan.partials.salin-alpine')>
                            <div class="sw-rek">
                                <div class="sw-rek-bank">
                                    <i class="bi bi-bank2"></i>
                                    <span>{{ $rekening['bank'] }}</span>
                                </div>

                                <div class="sw-rek-nomor-baris">
                                    <span class="sw-rek-nomor">{{ $rekening['nomor'] }}</span>
                                    <button type="button" class="sw-salin"
                                        x-on:click="salin('{{ $rekening['nomor'] }}')">
                                        <i class="bi" x-bind:class="tersalin ? 'bi-check-lg' : 'bi-clipboard'"></i>
                                        {{-- Kata terpanjang ikut dirender, TAK TERLIHAT, menumpuk di
                                             petak yang sama: ia yang menentukan lebar tombolnya, jadi
                                             lebar itu tidak berubah saat "Salin" jadi "Tersalin". --}}
                                        <span class="sw-salin-kata">
                                            <span class="sw-salin-ukur" aria-hidden="true">Tersalin</span>
                                            <span x-text="tersalin ? 'Tersalin' : 'Salin'">Salin</span>
                                        </span>
                                    </button>
                                </div>

                                <div class="sw-rek-nama">
                                    Atas nama
                                    <b>{{ $rekening['atas_nama'] }}</b>
                                </div>
                            </div>

                            <div class="sw-transfer-samping">
                                {{-- Disebut, bukan dianggap sudah diketahui: nama
                                     penerima adalah satu-satunya hal yang bisa dicek
                                     sendiri pemesan di aplikasi banknya sebelum
                                     uangnya berpindah. --}}
                                <p class="sw-bantu-ket">
                                    Minta pemesan mencocokkan <strong>nama penerimanya</strong>
                                    sebelum mengirim — nama selain itu bukan kami.
                                    Begitu uangnya masuk, catat di kartu <strong>"Uangnya sudah
                                    masuk?"</strong> di bawah — bukti transfernya ikut diunggah di situ.
                                </p>

                                @if ($pendaftaran['whatsapp'] ?? null)
                                    <div class="sw-bantu-aksi">
                                        <a href="{{ $this->tautanWa($this->pesanTransfer()) }}"
                                            target="_blank" rel="noopener"
                                            class="dsb-tombol is-aman">
                                            <i class="bi bi-whatsapp"></i><span>Kirim lewat WhatsApp</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- ===== Jalur 2: DOKU ===== --}}
                @if ($caraBayar === 'doku' && $dokuHidup)
                    <div class="col-12">
                        <div class="sw-bantu-panel">
                            {{-- Daftarnya datang dari Orcha dan mengikuti yang
                                 dinyalakan di dasbor DOKU — tidak disalin ke lemon.
                                 Kosong BUKAN kelalaian: yang menjawab "terserah"
                                 tetap harus bisa dibuatkan, dan ia menerima halaman
                                 DOKU biasa berisi seluruh channel yang aktif. --}}
                            <div class="sw-doku-medan">
                                <label class="dsb-label" for="pb-metode">Mau bayar lewat apa</label>
                                <select id="pb-metode" class="dsb-isian" wire:model="bantuMetode">
                                    <option value="" @selected($bantuMetode === '')>Biar pemesan yang memilih</option>
                                    @foreach ($metodeDoku as $satu)
                                        <option value="{{ $satu['kode'] }}" @selected($bantuMetode === $satu['kode'])>
                                            {{ $satu['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="sw-bantu-sub">Tanyakan dulu, lalu pilih — halamannya menampilkan yang itu saja.</span>
                            </div>

                            <div class="sw-doku-samping">
                                <p class="sw-bantu-ket">
                                    Tidak ada uang yang berpindah di sini — yang dibuat
                                    halaman bayarnya. Pembayarannya tercatat sendiri begitu
                                    pemesan menyelesaikannya, dan tautannya tinggal dikirim
                                    lewat percakapan yang sedang berjalan.
                                </p>

                                <div class="sw-bantu-aksi">
                                    <button type="button" class="dsb-tombol is-utama"
                                        wire:click="buatkanTagihan" wire:target="buatkanTagihan"
                                        wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="buatkanTagihan" class="sw-lipat">
                                            <i class="bi bi-link-45deg"></i><span>Buatkan tautannya</span>
                                        </span>
                                        {{-- Tanpa kelas — lihat catatan .sw-lipat di gayanya. --}}
                                        <span wire:loading wire:target="buatkanTagihan">Membuatkan…</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Kaki kartu ini KALIMAT saja, tanpa tombol: jalan pulangnya
                     sudah ada di kepala halaman, dan tombol kedua menuju tempat
                     yang sama tidak menambah satu pilihan pun — yang
                     ditambahkannya cuma pertanyaan "apa bedanya" tepat saat
                     admin sedang membaca nomor rekening lewat telepon. --}}
                <div class="col-12 sw-kaki-borang">
                    <p class="sw-kaki-ket">
                        @if ($caraBayar === '')
                            Pilih dulu jalurnya — keduanya menagih angka yang sama.
                        @else
                            Sudah dikirim? Begitu uangnya masuk, catat di kartu di bawah ini.
                        @endif
                    </p>

                    <div class="sw-kaki-aksi">
                        {{-- Jenis dan nominal yang sedang dipilih IKUT ke suratnya.

                             Inilah yang membuat dua berkas tidak pernah menagih
                             dua angka: tautan WhatsApp dan surat tagihan lahir
                             dari pilihan yang sama di layar yang sama. Tanpa
                             keduanya, admin yang baru memilih "sebagian
                             Rp 2.000.000" tetap mengunduh surat bernominal uang
                             muka — dan bendahara sekolah mengajukan pencairan
                             sebesar angka yang tidak pernah dijanjikan.

                             Tautan biasa, bukan wire:click: berkasnya diunduh,
                             dan Livewire tidak mengunduh. --}}
                        <a href="{{ route('admin.orcha.pendaftaran.tagihan', [
                                $pendaftaranId,
                                'jenis' => $bantuJenis,
                                'nominal' => $bantuJenis === 'sebagian'
                                    ? (int) preg_replace('/\D/', '', $bantuNominal)
                                    : null,
                            ]) }}"
                            target="_blank" rel="noopener" class="dsb-tombol is-lembut"
                            style="--ikon: #0f766e">
                            <i class="bi bi-file-earmark-text"></i><span>Surat tagihan (PDF)</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== Tautan yang sudah jadi =====

             Bentuknya SATU partial dengan Catat Sewa dan Bantu Bayar Sewa.
             Nama, objek, dan kodenya DIKIRIM ke partialnya: pesan yang
             diketik di dalam partial membuat pelanggan trip menerima "ini
             tautan untuk membayar sewanya". --}}
        @if ($tagihanDoku)
            {{-- Yang DIPULIHKAN dibedakan dari yang baru dibuat.

                 Panel yang sama persis berarti dua hal yang berbeda: "ini yang
                 baru saja saya buat, kirim sekarang" dan "ini yang tadi sudah
                 dibuat dan mungkin sudah terkirim". Admin yang tidak bisa
                 membedakannya mengirimkan tautan yang sama dua kali ke orang
                 yang sama — lalu orang itu bertanya mana yang benar. --}}
            @if ($tagihanDokuTersimpan)
                <p class="pb-tagihan-lama">
                    <i class="bi bi-clock-history"></i>
                    <span>
                        <strong>Tagihan yang sudah dibuat</strong> — bukan tagihan baru.
                        Kalau tautannya sudah dikirim, tidak perlu dibuatkan lagi: tagihan
                        kedua sama-sama bisa dibayar, dan yang membayar dua kali harus
                        dikembalikan uangnya.
                    </span>
                </p>
            @endif

            @include('livewire.pages.admin.orcha.penyewaan.partials.hasil-tautan', [
                'tagihan' => $tagihanDoku,
                'sebutan' => 'pemesan',
                'namaPenerima' => $pendaftaran['nama'] ?? null,
                'objekBayar' => 'pendaftaran '
                    .($pendaftaran['nama_paket'] ?? data_get($pendaftaran, 'paket.nama', 'trip')),
                'kodePesanan' => $pendaftaran['kode'] ?? null,
            ])
        @endif
        @endif
            </div>
        </div>

        {{-- ===== Uang yang sudah diterima =====

             DI LUAR cabang "ada jalur bayar", dan itu disengaja: pada keadaan
             paling repot — rekening belum disetel DAN DOKU mati — mencatat uang
             yang sudah masuk justru satu-satunya hal yang masih bisa dikerjakan.
             Menaruhnya di dalam cabang itu membuatnya ikut hilang.

             Diminta pemilik proyek 24 Des 2026: "untuk bantu bayar yang di bantu
             admin baik transfer maupun doku masuk ke bukti pembayaran". Jalur
             DOKU sudah tercatat sendiri — Orcha menuliskannya begitu pemesan
             menyelesaikan pembayarannya. Jalur TRANSFER sampai sekarang berakhir
             di kalimat "catat sendiri di halaman rinciannya": halaman terpanjang
             di lemon, dibuka ulang hanya untuk enam medan yang kodenya sudah ada
             — dan yang terjadi berikutnya bukan admin berpindah halaman,
             melainkan pembayarannya tidak dicatat sama sekali. --}}
        @if (($pendaftaran['status'] ?? '') !== 'batal')
            <div class="dsb-kartu pb-masuk">
                <div class="dsb-kartu-isi">
                    @if (! $bukaBayar)
                        <div class="pb-masuk-kepala">
                            <div class="pb-masuk-teks">
                                <p class="pb-masuk-judul">Uangnya sudah masuk?</p>
                                <p class="pb-masuk-ket">
                                    @if ((int) ($pendaftaran['tagihan']['sisa'] ?? 0) > 0)
                                        Sisa <strong>{{ $pendaftaran['tagihan']['sisa_teks'] ?? '—' }}</strong>.
                                        Catat di sini begitu uangnya diterima — bukti transfernya
                                        ikut diunggah di borang yang sama, dan boleh dilewati.
                                    @else
                                        Tagihannya sudah tertutup. Pembayaran tambahan tetap bisa dicatat.
                                    @endif
                                </p>
                            </div>
                            {{-- Berwarna penuh HANYA kalau tidak ada tindakan utama lain
                                 di layar ini. Pada jalur DOKU "Buatkan tautannya" sudah
                                 .is-utama, dan dua tombol ungu penuh di satu layar membuat
                                 keduanya berhenti berarti. Saat kedua jalur mati tombol ini
                                 satu-satunya yang bisa ditekan, dan di situ meredamnya
                                 justru menyembunyikan satu-satunya jalan keluar. --}}
                            <button type="button" wire:click="bukaFormulirBayar"
                                class="dsb-tombol {{ $dokuHidup || $rekening ? 'is-lembut' : 'is-utama' }}"
                                style="--ikon: #7c3aed">
                                <i class="bi bi-cash-coin"></i><span>Catat pembayaran</span>
                            </button>
                        </div>
                    @else
                        <div class="pb-masuk-kepala">
                            <div class="pb-masuk-teks">
                                <p class="pb-masuk-judul">Catat pembayaran diterima</p>
                                <p class="pb-masuk-ket">
                                    Langsung terhitung sebagai diterima — yang dicatat di sini
                                    hasil pemeriksaan Anda sendiri, bukan klaim pemesan yang masih
                                    perlu dicek. Tercatat di jejak audit atas nama Anda, dan
                                    angkanya boleh berbeda dari yang ditagih di atas.
                                </p>
                            </div>
                        </div>

                        @include('livewire.pages.admin.orcha.pendaftaran.partials.catat-bayar')
                    @endif
                </div>
            </div>
        @endif
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
