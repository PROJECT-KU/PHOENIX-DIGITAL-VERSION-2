@section('title')
Titipan Saldo || lemon
@stop

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon, patokan yang sama dengan
         Pendaftaran Trip dan Pengajuan Pembatalan.

         Titipan tinggal sendirian di antara dua saudaranya: admin berpindah
         dari Pembatalan yang sudah ber-dsb ke Titipan yang masih kartu
         Bootstrap putih bertabel bergaris — satu bilah tab, dua bentuk, dan
         keduanya dikerjakan orang yang sama dalam satu duduk.

         Yang ikut terbetulkan: jendela "Catat titipan" memakai kelas
         .orcha-tirai/.orcha-jendela yang aturannya hidup HANYA di dalam
         lembar gaya layar Pelanggan. Layar ini tidak pernah memuatnya, jadi
         jendelanya selama ini tergambar tanpa tirai, tanpa panel, dan tanpa
         posisi — sekadar blok yang menumpuk di dasar halaman. Terbukti lewat
         render sungguhan: markah 'orcha-tirai' ada, aturan '.orcha-tirai {'
         tidak pernah ikut terkirim. Kerangka jendelanya kini .ts-modal milik
         sistem desain, yang memang didefinisikan di dasbor-gaya. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    {{-- Masih dibutuhkan: .orcha-rupiah (kotak "Rp" di dalam isian) dan
         pendengar perapian angkanya di partials/skrip. --}}
    @include('livewire.pages.admin.orcha.partials.gaya')
    {{-- Pil keterangan .ob-ket / .ob-galat. Dipakai bersama dengan borang
         "Catat pembayaran" — rupa yang sudah disetujui di sana, supaya
         keterangan di bawah isian punya SATU bentuk di seluruh layar Orcha.
         @include-nya WAJIB: tanpa berkas ini kelasnya tetap tertulis di
         markah dan ujinya tetap hijau, sementara layarnya menggambar teks
         telanjang tanpa latar. Sudah terjadi di detail sewa. --}}
    @include('livewire.pages.admin.orcha.partials.borang-gaya')

    <style>
        /* Gaya khusus layar Titipan Saldo.

           Dasarnya bahasa rupa dasbor (partials/dasbor-gaya); di sini hanya
           yang tidak ada di sana. Inline, bukan lewat Vite: public/build masuk
           .gitignore dan tidak ikut ter-deploy. */

        /* ===== Saringan =====
           Dua kendali: pencarian dan keadaan. Kisi enam kolom yang sama dengan
           layar Pembatalan — bukan karena jumlah kendalinya sama, melainkan
           supaya dua layar bersebelahan punya satu irama lebar. Pencarian
           empat kolom, keadaan dua: barisnya HABIS, tidak ada sisa yang
           terbaca sebagai lubang. */
        .sl-saring {
            display: grid; gap: 12px; align-items: end;
            grid-template-columns: repeat(7, minmax(0, 1fr));
        }
        /* Tujuh kolom, bukan enam, dan pembagiannya 3-2-2 bukan rata.
           Dibagi rata bertiga, kotak pencarian tinggal 265px dan
           petunjuknya terpotong di tengah kata ("…atau k") — padahal
           petunjuk itulah yang memberi tahu bahwa nomor WhatsApp pun bisa
           dicari di sini. Dua kotak pilih di sebelahnya menampilkan
           pilihan yang sedang aktif, dan yang aktif selalu lebih pendek
           daripada pilihan terpanjangnya. */
        .sl-saring > .sl-cari { grid-column: span 3; }
        .sl-saring > .sl-keadaan { grid-column: span 2; }
        .sl-saring > .sl-lihat { grid-column: span 2; }

        /* Tampilan per orang tidak punya saringan keadaan — ia SELALU
           menjumlahkan yang masih bisa dipakai. Kotaknya tidak dibiarkan
           berdiri dalam keadaan mati: kendali yang kelabu tetap dibaca
           sebagai kendali, dan yang menekannya menyimpulkan layarnya rusak.
           Kotaknya hilang, dan pencariannya memakai ruang yang ditinggalkan
           supaya barisnya tetap habis. */
        .sl-saring.is-orang > .sl-cari { grid-column: span 5; }

        /* Di bawah 992px keduanya penuh: dropdown yang menentukan DAFTAR MANA
           yang dilihat tidak boleh tinggal 120px — nama keadaannya ("Masih
           bisa dipakai") lebih panjang daripada kotaknya. */
        @media (max-width: 991.98px) {
            .sl-saring { grid-template-columns: minmax(0, 1fr); }
            .sl-saring > .sl-cari,
            .sl-saring.is-orang > .sl-cari,
            .sl-saring > .sl-lihat,
            .sl-saring > .sl-keadaan { grid-column: span 1; }
        }

        /* ===== Kartu angka =====
           Tiga angka yang menjawab tiga pertanyaan berbeda, dan yang pertama
           paling mahal: berapa uang pelanggan yang masih kami pegang. Itu
           KEWAJIBAN, bukan pendapatan — dan satu-satunya angka di layar ini
           yang salah bacanya berakibat uang. */
        .sl-angka { display: grid; gap: 12px; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .sl-angka-sel {
            display: flex; align-items: center; gap: 11px; min-width: 0;
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 14px;
            padding: 13px 15px; background: #fff;
        }
        .sl-angka-teks { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .sl-angka-lbl { font-size: .74rem; font-weight: 700; color: #64748b; }
        /* Angka uang TIDAK boleh pecah dua baris maupun terpotong: pembacanya
           menduga digit yang hilang lalu memakainya untuk memutuskan. */
        .sl-angka-nil {
            font-size: 1.0625rem; font-weight: 800; color: var(--dsb-tinta, #1c1f26);
            white-space: nowrap; font-variant-numeric: tabular-nums;
        }
        /* Yang pertama merah-tua, bukan tinta biasa: ia kewajiban. Merah-tua,
           bukan merah terang — di atas kartu putih yang terang hanya 4,1:1
           sementara yang ini 7,2:1, dan angka uang adalah yang paling perlu
           terbaca sebelum dipakai memutuskan. */
        .sl-angka-nil.is-kewajiban { color: #991b1b; }
        .sl-angka-ket { font-size: .72rem; color: #94a3b8; }
        @media (max-width: 767.98px) {
            .sl-angka { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 374.98px) {
            .sl-angka-nil { font-size: .9375rem; }
        }

        /* ===== Pita "sudah lama diam" =====
           Satu baris di meja, menumpuk di ponsel. Tombolnya TIDAK boleh
           mengecil sampai labelnya terpotong — ia satu-satunya jalan dari
           peringatan ini ke daftar yang dimaksudnya, dan peringatan yang
           tidak bisa ditindaklanjuti cuma bikin cemas. */
        .sl-endap {
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
            background: #fffbeb; border-top: 1px solid #fde68a;
            border-bottom: 1px solid #fde68a;
        }

        /* ===== Pita "menunggu dikembalikan" =====
           Bentuknya sama persis dengan pita di atas — sengaja, supaya
           keduanya terbaca sebagai satu jenis hal. WARNANYA yang berbeda, dan
           bukan karena selera:

           Kuning adalah "pantas dikerjakan minggu ini"; tidak ada yang rusak
           kalau titipan mengendap didiamkan tujuh hari lagi. Yang ini jingga
           karena JANJINYA SUDAH DIBUAT — pelanggannya sudah diberi tahu
           uangnya akan dikembalikan, dan tiap hari yang lewat adalah hari ia
           menunggu sesuatu yang dijanjikan. Dua hal yang berbeda tenggatnya
           dengan satu warna membuat yang mendesak ikut terbaca santai.

           Tetap BUKAN merah: merah di aplikasi ini berarti merusak (hapus,
           batalkan). Pekerjaan yang tertunda bukan kerusakan, dan merah yang
           dipakai untuk hal yang tidak merah membuat merah berhenti berarti
           di layar-layar lain.

           Teksnya #9a3412, bukan #ea580c: di atas tint #fff7ed yang pertama
           7,9:1 dan yang kedua cuma 3,4:1. */
        .sl-janji {
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
            background: #fff7ed; border-top: 1px solid #fdba74;
            border-bottom: 1px solid #fdba74;
        }
        .sl-janji-teks { flex: 1 1 260px; min-width: 0; font-size: .875rem; color: #7c2d12; }
        .sl-janji-nil { white-space: nowrap; }
        .sl-janji-ket { display: block; font-size: .75rem; color: #9a3412; margin-top: 2px; }
        .sl-janji > .dsb-tombol { flex: 0 0 auto; }

        /* Lencana jingga, ditambahkan di sini dan BUKAN di dasbor-gaya.
           Sistem rupa bersama itu dipakai belasan layar; menambah warna di
           sana berarti warna baru yang tidak satu pun layar lain
           memerlukannya. Bentuknya menyalin .dsb-lencana.is-kuning persis,
           cuma warnanya yang bergeser satu langkah ke jingga — #9a3412 di
           atas #ffedd5 terukur 7,0:1. */
        .dsb-lencana.is-jingga { background: #ffedd5; color: #9a3412; }
        @media (max-width: 575.98px) {
            .sl-janji > .dsb-tombol { flex: 1 1 100%; justify-content: center; }
        }
        .sl-endap-teks {
            flex: 1 1 260px; min-width: 0;
            font-size: .8125rem; color: #713f12; line-height: 1.5;
        }
        /* Angka uang tidak pernah pecah dua baris. */
        .sl-endap-nil { white-space: nowrap; }
        .sl-endap-ket { display: block; font-size: .75rem; color: #a16207; margin-top: 2px; }
        .sl-endap > .dsb-tombol { flex: 0 0 auto; }
        @media (max-width: 575.98px) {
            .sl-endap > .dsb-tombol { flex: 1 1 100%; justify-content: center; }
        }

        /* ===== Tabel =====
           Lima kolom, dan lebarnya ditetapkan: tanpa itu kolom "Asalnya"
           menyerap seluruh sisa lebar sementara nominalnya tergencet. */
        /* min-width tabel, DAN pembatalnya di ponsel.

           Ditulis tanpa pembatal, aturan ini berdiri SESUDAH dasbor-gaya dan
           mengalahkan `.dsb-tabel { min-width: 0 }` yang ada di dalam
           @media (max-width: 767.98px) — pagar media tidak menambah
           kekhususan, jadi yang menang urutan sumbernya. Akibatnya di
           ponsel: barisnya memang berubah jadi blok, tetapi tabelnya tetap
           860px, sehingga kartu-kartu itu digulung MENDATAR di dalam
           .dsb-tabel-bungkus. Yang terlihat cuma sisi kiri tiap sel — nomor
           WhatsApp, "oleh siapa", alasan, dan tanggalnya semua duduk di luar
           layar.

           Terukur di 390px sebelum dibetulkan: innerWidth 390, lebar
           barisnya 830. Dan ketujuh angka melaporkan BERSIH, karena
           gulirannya ada DI DALAM pembungkus tabel — satu-satunya tempat
           gulir mendatar memang dibolehkan. Yang menangkapnya probe lebar
           baris, bukan angka itu.

           Bentuknya mengikuti .pb-tabel di layar Pembatalan: aturan penuh di
           atas, pembatalnya di dalam @media bersama aturan ponsel lainnya.
           Dua idiom untuk satu persoalan yang sama membuat orang berikutnya
           mengira keduanya menangani hal yang berbeda. */
        /* Lebarnya naik 860 -> 940 dan aksinya 76 -> 156 sejak baris yang masih
           bisa dipakai punya TIGA tombol (betulkan + kembalikan + hapus).
           Kolom yang kesempitan tidak membuat tombolnya mengecil — ia membuat
           yang terakhir MEMBUNGKUS ke bawah, dan barisnya jadi dua kali lebih
           tinggi daripada tetangganya. Ketujuh angka tetap nol untuk keadaan
           itu (tombolnya memang seragam dan tidak bertumpang tindih, ia cuma
           salah tempat), jadi yang menangkapnya PNG-nya. Diukur ulang tiap
           kali jumlah tombolnya berubah; jangan pakai angka lama. */
        /* ATAP LEBARNYA 878px, dan itu angka TERUKUR, bukan kira-kira: di
           1280px bilah samping memakan 350px, jadi itulah lebar dalam
           .dsb-tabel-bungkus. Tabel yang lebih lebar TIDAK memicu satu pun
           dari ketujuh angka — gulirnya terjadi DI DALAM pembungkus, bukan
           di halaman — ia cuma menyembunyikan kolom paling kanan. Percobaan
           940px hari ini menyembunyikan 62px, yaitu persis tombol hapusnya:
           tombol yang ada di markah, lolos semua penjaga, dan tidak bisa
           ditekan siapa pun. Ketahuan dari PNG, lalu diukur dengan probe. */
        .sl-tabel { min-width: 862px; }
        .sl-kol-pelanggan { width: 185px; }
        .sl-kol-nominal { width: 132px; }
        .sl-kol-keadaan { width: 180px; }
        .sl-kol-aksi { width: 150px; }
        .sl-kol-aksi, .sl-tabel tbody td:last-child { white-space: nowrap; }

        /* Tabel per orang punya empat kolom, bukan lima, jadi lebarnya
           diturunkan sendiri — bukan diwarisi dari tabel per baris. Kolom
           yang lebarnya ditetapkan untuk lima kolom lalu dipakai berempat
           meninggalkan sisa yang diserap kolom tanpa lebar, dan sisanya itu
           terbaca sebagai lubang.

           Jumlahnya 660px, dan angka itu dipilih bukan dari atap 878px di
           1280 melainkan dari yang PALING SEMPIT: di 768px — satu piksel di
           atas batas kartu — pembungkusnya cuma 681px. Tabel per baris yang
           lebarnya 862px memang menggulir di dalam pembungkus di situ, dan
           gulir itu TIDAK terhitung oleh ketujuh angka; tabel ini punya
           empat kolom dan tidak perlu mengulanginya. Terukur:
           bungkus client=681 scroll=660 → gulirDalam=false. */
        .sl-tabel.is-orang { min-width: 660px; }
        /* Ditata ulang 29 Des 2026 saat riwayat uangnya ikut masuk ke kolom
           "Titipannya": "pernah masuk Rp 6.800.000" tidak muat di 155px dan
           akan pecah dua baris di tengah angkanya. JUMLAHNYA TETAP 660 —
           lebarnya digeser antar-kolom, tidak ditambah, karena 660 itu batas
           dari pembungkus 681px di 768px dan bukan angka yang dikarang. */
        .sl-kol-orang-nama { width: 190px; }
        .sl-kol-orang-nominal { width: 195px; }
        .sl-kol-orang-sejak { width: 170px; }
        .sl-kol-orang-aksi { width: 105px; }
        @media (max-width: 767.98px) {
            .sl-tabel.is-orang { min-width: 0; }
        }

        /* Lencana "Diam N hari" dipakai di kedua tabel. Kuning, sama dengan
           pitanya di kepala halaman: dua tanda untuk satu hal yang sama
           dengan dua warna berbeda membuat orang mengira keduanya berbeda. */
        .sl-orang-sub { display: block; font-size: .75rem; color: #64748b; margin-top: 2px; }
        /* Riwayat uangnya: PERNAH masuk, sudah dipakai, sudah dikembalikan.
           Dipisah garis rambut dari angka sisa di atasnya, karena ketiganya
           menjawab pertanyaan yang lain — "berapa yang kami pegang" di atas,
           "ke mana sisanya" di bawah. Tanpa pemisah itu keempat angka
           terbaca sebagai satu daftar setara dan yang paling penting
           (sisanya) kehilangan bobotnya.

           Angkanya tabular-nums supaya digitnya sejajar antar-baris: angka
           uang yang digitnya bergeser dibaca ulang dua kali. */
        .sl-orang-riwayat {
            display: block; margin-top: 6px; padding-top: 6px;
            border-top: 1px dashed #e2e8f0;
            font-size: .72rem; line-height: 1.5; color: #64748b;
        }
        .sl-orang-riwayat > span { display: block; white-space: nowrap; }
        .sl-orang-riwayat b { font-weight: 700; color: #334155; font-variant-numeric: tabular-nums; }
        /* Penanda "tidak ada tindakan" dipusatkan pada kolomnya, sejajar
           dengan tombol tong sampah di baris lain. Rata kiri, ia duduk
           sendirian di tepi dan terbaca seperti sisa potongan. */
        .sl-tanpa-aksi { justify-content: center; }

        /* Di ponsel tiap baris jadi kartu, dan judul kolomnya dicetak dari
           data-judul. Judul didorong ke kiri, nilainya ke kanan. Kolom
           PELANGGAN sengaja tanpa data-judul: nama orangnya adalah judul
           kartu itu sendiri, dan melabelinya "PELANGGAN" cuma menambah satu
           baris yang tidak memberi tahu apa pun. */
        @media (max-width: 767.98px) {
            .sl-tabel { min-width: 0; }
            .sl-tabel tbody td[data-judul]::before { margin-right: auto; }
            .sl-tanpa-aksi { justify-content: flex-end; }
        }
        .sl-kaki { padding-top: 0; }

        /* ===== Jendela catat titipan ===== */
        /* Kotak centang janji. Dibuat dari label yang MEMBUNGKUS inputnya,
           bukan label ber-for di sebelahnya: area yang bisa ditekan jadi
           seluruh barisnya, dan di layar sentuh kotak 16px sendirian adalah
           sasaran yang meleset lebih sering daripada kena. */
        .sl-centang {
            display: flex; align-items: flex-start; gap: 10px; cursor: pointer;
            padding: 12px 14px; border: 1px solid var(--dsb-garis, #e6e9ef);
            border-radius: 12px; font-size: .875rem; font-weight: 600;
            color: var(--dsb-tinta, #1c1f26); min-height: 48px;
        }
        .sl-centang input { width: 18px; height: 18px; margin-top: 2px; flex: 0 0 auto; accent-color: #9a3412; }
        .sl-centang .dsb-label-ket { display: block; margin-top: 4px; font-weight: 500; }

        .sl-jendela-medan { display: grid; gap: 14px 16px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        /* Keterangan menempel ke DASAR selnya. Dua medan bersebelahan hampir
           tidak pernah punya keterangan sepanjang baris yang sama; tanpa ini
           yang pendek berhenti di tengah dan menyisakan lubang di bawahnya —
           lubang yang terbaca sebagai "ada yang belum terisi", bukan sebagai
           jarak. */
        /* .dsb-medan sudah punya gap 7px; margin bawaan pil menambahkannya
           jadi 13px dan pilnya terlepas dari kotak yang dijelaskannya.

           Dan TIDAK didorong ke dasar sel dengan margin-top:auto, walau itu
           meratakan barisnya: pil yang melayang jauh di bawah isiannya
           berhenti terbaca sebagai keterangan ISIAN ITU. Yang meratakan
           barisnya kalimatnya sendiri — tiap pil dua-kolom dipendekkan
           sampai muat SATU baris di ruang 194px (lebar sel paling sempit,
           terukur di 1280px), jadi tingginya sama tanpa dipaksa. */
        .sl-jendela-medan > .dsb-medan > .ob-ket { margin-top: 0; }

        /* Di lebar ponsel pilnya dirampingkan. Bukan selera: jendela
           "Betulkan" punya satu medan lebih banyak daripada "Catat" (kotak
           centang janji, 48px), dan tiap pil memakai 10px lebih tinggi
           daripada teks telanjang yang digantikannya. Terukur di 390×844:
           badan jendelanya jadi menggulir 76px dan pil terakhir tertutup
           kaki jendela — isi yang tidak terlihat di tempat orang mencari
           tombol simpan. */
        @media (max-width: 575.98px) {
            .sl-jendela-medan { gap: 9px; }
            .sl-jendela-medan > .dsb-medan { gap: 5px; }
            .sl-jendela-medan > .dsb-medan > .ob-ket { padding: 2px 9px; }

            /* Dan ruangnya dikembalikan dari tepi, bukan dari isinya: di
               ponsel 3vh di atas DAN di bawah jendela adalah ruang yang
               tidak dipakai apa pun, sementara medan terakhirnya terdorong
               ke balik lipatan. Jendela "Kembalikan jadi uang" punya enam
               medan — ia yang paling dulu kehabisan. */
            .ts-modal { padding: 10px 10px; }
            .ts-modal-card { max-height: calc(100vh - 20px); }
            .ts-modal-card > .dsb-jendela-isi { padding: 13px 14px; }
            .ts-modal-card > .dsb-jendela-kaki { padding: 12px 14px; }
        }

        /* Kaki: keterangannya MENGISI sisa lebar, jadi ia tidak pernah
           terlempar ke barisnya sendiri dan meninggalkan separuh baris kosong
           di sebelah kanannya. Ikonnya sejajar baris PERTAMA teksnya, bukan
           di tengah tinggi dua baris. */
        /* Pita kaki MENGISI sisa lebar, jadi ia tidak terlempar ke barisnya
           sendiri dan meninggalkan separuh baris kosong di sebelah kanannya.

           HANYA selama kakinya masih sebaris. Di bawah 576px kakinya berubah
           jadi KOLOM, dan di kolom `flex-basis` mengatur TINGGI — pernah
           terjadi: keterangannya membengkak jadi 200px dan menimpa dua
           keterangan medan di atasnya. */
        @media (min-width: 576px) {
            .sl-kaki-ket { flex: 1 1 200px; }
        }
        .sl-jendela-medan > .is-penuh { grid-column: span 2; }
        @media (max-width: 575.98px) {
            .sl-jendela-medan { grid-template-columns: minmax(0, 1fr); }
            .sl-jendela-medan > .is-penuh { grid-column: span 1; }
        }
    </style>

    @php
        $adaSaringan = $this->adaSaringan();
        $jumlahBaris = (int) ($meta['total'] ?? count($daftar));

        $tglSl = fn ($t, $f = 'j M Y') => $t
            ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat($f)
            : null;

        /*
         | Bentuk BLOK, dan isinya DI SINI bukan di argumen @foreach.
         |
         | Argumen direktif yang panjang dan berkurung dalam membuat pencocok
         | kurung Blade menyerah TANPA GALAT: direktifnya tidak dikompilasi
         | sama sekali dan tergambar apa adanya sebagai teks. Sudah menggigit
         | sekali di layar Pembatalan.
         */
        $slKartu = [
            ['bi-safe2', '#b91c1c', 'Masih kami pegang',
                $ringkasan['tersedia_teks'] ?? 'Rp 0',
                'Kewajiban, bukan pendapatan.', true],
            ['bi-list-ul', '#0891b2', 'Baris titipan',
                number_format((int) ($ringkasan['tersedia_jumlah'] ?? 0), 0, ',', '.'),
                'Yang belum terpakai.', false],
            ['bi-people', '#7c3aed', 'Orangnya',
                number_format((int) ($ringkasan['orang'] ?? 0), 0, ',', '.'),
                'Pelanggan yang punya titipan.', false],
        ];
    @endphp

    <div class="dsb sl-daftar">
        {{-- Bilah tab "Pembatalan & Titipan". Tab Titipan di dalamnya memang
             menyala di layar ini. --}}
        @include('livewire.pages.admin.orcha.partials.tab-uang-kembali')

        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Titipan Saldo</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        Uang pelanggan yang sudah di kas kami tetapi belum terpakai.
                    </span>
                </p>
            </div>

            {{-- Tombol catat pindah ke kepala halaman, keluar dari baris
                 saringan. Di sana ia satu-satunya benda tanpa label di antara
                 medan berlabel, dan ia menuntut satu petak kisi penuh untuk
                 tombol selebar isinya — menyisakan lubang di sebelahnya pada
                 lebar menengah. Di kepala halaman ia juga terbaca sebagai apa
                 adanya: satu-satunya tindakan yang MENAMBAH di layar ini. --}}
            <div class="dsb-hero-aksi">
                <button type="button" class="dsb-tombol is-lembut" style="--ikon: #16a34a"
                    wire:click="bukaTambah"
                    title="Catat uang pelanggan yang sudah masuk tetapi belum terpakai">
                    <i class="bi bi-plus-lg"></i><span>Catat titipan</span>
                </button>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== KETERANGAN PEMBUKA ==================

             Bukan hiasan. Dua pertanyaan pasti muncul di layar ini dan
             keduanya soal uang: dari mana titipannya datang, dan di mana
             memakainya. Yang kedua paling penting — tombol memakainya TIDAK
             ada di sini, dan admin yang mencarinya di layar ini akan
             menyimpulkan fiturnya belum jadi. --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0891b2"><i class="bi bi-info-circle"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Memakainya di layar pesanan, bukan di sini</h2>
                                <span class="dsb-kartu-sub">
                                    Titipan dipakai dari <strong>detail pendaftaran</strong> yang mau dibayar —
                                    tombol <em>“Pakai titipan”</em> di kartu uangnya. Di sana titipan pemesan
                                    sudah dicocokkan sendiri lewat nomor WhatsApp-nya.
                                    <br>
                                    Sebagian titipan masuk sendiri (kelebihan bayar saat rombongan pindah
                                    paket). Sisanya dicatat tangan di sini: peserta berkurang setelah DP
                                    masuk, pembatalan yang dananya disimpan, atau transfer yang nominalnya
                                    dilebihkan pelanggan.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== MENUNGGU DIKEMBALIKAN ==================

             Di ATAS pita "sudah lama diam", dan urutannya bukan kebetulan:
             yang ini punya janji yang sudah dibuat, yang itu belum. Kalau
             keduanya terbit bersamaan, yang dibaca lebih dulu harus yang
             sudah dijanjikan.

             Sama seperti pita di bawahnya, ia hanya terbit kalau memang ADA.
             Peringatan yang selalu berdiri di sana, termasuk saat angkanya
             nol, berhenti dibaca dalam seminggu. --}}
        @if ((int) ($ringkasan['minta_kembali_jumlah'] ?? 0) > 0)
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-isi sl-janji">
                            <span class="dsb-ikon is-kecil" style="--c: #9a3412">
                                <i class="bi bi-reply-all"></i>
                            </span>

                            <span class="sl-janji-teks">
                                <strong>{{ number_format((int) $ringkasan['minta_kembali_jumlah'], 0, ',', '.') }}
                                    titipan</strong> senilai
                                <strong class="sl-janji-nil">{{ $ringkasan['minta_kembali_teks'] ?? 'Rp 0' }}</strong>
                                sudah dijanjikan kembali ke pelanggannya.
                                <span class="sl-janji-ket">
                                    Uangnya masih di kas kami. Transfer lewat m-banking, lalu catat
                                    di sini lewat tombol "Kembalikan jadi uang" — tanpa itu, satu
                                    orang bisa ditransfer dua kali.
                                </span>
                            </span>

                            <button type="button" wire:click="lihatMintaKembali"
                                class="dsb-tombol is-lembut" style="--ikon: #9a3412">
                                <i class="bi bi-funnel"></i><span>Lihat yang mana</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== TITIPAN YANG SUDAH LAMA DIAM ==================

             Hanya terbit kalau memang ADA. Peringatan yang selalu berdiri di
             sana, termasuk saat angkanya nol, berhenti dibaca dalam seminggu —
             dan yang berhenti dibaca sama saja dengan tidak ada.

             Kenapa ia perlu ada sama sekali: justru karena titipan TIDAK
             PERNAH HANGUS, ia juga tidak pernah mengganggu siapa pun. Ia cuma
             duduk di sana. Satu-satunya yang akhirnya menanyakannya adalah
             pelanggan, setengah tahun kemudian, kepada admin yang tidak tahu
             apa-apa. Pita ini membalik urutannya: kami yang menanyakan dulu.

             Warnanya kuning, bukan merah. Tidak ada yang rusak dan tidak ada
             yang mendesak — ini pekerjaan yang pantas dikerjakan minggu ini,
             dan merah yang dipakai untuk hal yang tidak merah membuat merah
             berhenti berarti di layar-layar lain. --}}
        @if ((int) ($ringkasan['mengendap_jumlah'] ?? 0) > 0)
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-isi sl-endap">
                            <span class="dsb-ikon is-kecil" style="--c: #a16207">
                                <i class="bi bi-hourglass-split"></i>
                            </span>

                            <span class="sl-endap-teks">
                                <strong>{{ number_format((int) $ringkasan['mengendap_jumlah'], 0, ',', '.') }}
                                    titipan</strong> senilai
                                <strong class="sl-endap-nil">{{ $ringkasan['mengendap_teks'] ?? 'Rp 0' }}</strong>
                                sudah lebih dari {{ (int) ($ringkasan['mengendap_hari'] ?? 90) }} hari tidak
                                dipakai.
                                <span class="sl-endap-ket">
                                    Uangnya tidak hangus dan tidak akan pernah hangus. Yang paling
                                    mungkin: pemiliknya tidak tahu titipannya ada — hubungi, tawarkan
                                    dipakai atau dikembalikan.
                                </span>
                            </span>

                            <button type="button" wire:click="lihatMengendap"
                                class="dsb-tombol is-lembut" style="--ikon: #a16207">
                                <i class="bi bi-funnel"></i><span>Lihat yang mana</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== ANGKA RINGKAS ==================

             Dihitung di luar paginasi. Yang ditanyakan saat layar ini dibuka
             adalah "berapa uang pelanggan yang masih kami pegang" — ringkasan
             yang ikut halaman terbaca sebagai total, lalu halaman kedua
             membantahnya. --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="sl-angka">
                            @foreach ($slKartu as [$ikon, $warna, $label, $nilai, $ket, $kewajiban])
                                <div class="sl-angka-sel">
                                    <span class="dsb-ikon is-kecil" style="--c: {{ $warna }}"><i class="bi {{ $ikon }}"></i></span>
                                    <span class="sl-angka-teks">
                                        <span class="sl-angka-lbl">{{ $label }}</span>
                                        <span class="sl-angka-nil{{ $kewajiban ? ' is-kewajiban' : '' }}">{{ $nilai }}</span>
                                        <span class="sl-angka-ket">{{ $ket }}</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== SARINGAN ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="sl-saring{{ $perOrang ? ' is-orang' : '' }}">
                            <div class="dsb-medan sl-cari">
                                <label class="dsb-label" for="sl-cari">Cari titipannya</label>
                                @include('livewire.pages.admin.orcha.partials.cari', [
                                    {{-- Dipendekkan satu kata dari "…atau kode pesanan":
                                         di 1280 dengan tiga kendali sebaris, kotaknya
                                         345px dan huruf terakhirnya terpotong
                                         ("…kode pesanar"). Petunjuk yang terpotong di
                                         tengah kata membuat yang membacanya mengira ada
                                         syarat yang hilang di ujungnya. --}}
                                    'petunjuk' => 'Nama, nomor WhatsApp, atau kode',
                                    'rupa' => 'dsb',
                                ])
                            </div>

                            @if (! $perOrang)
                            <div class="dsb-medan sl-keadaan">
                                <label class="dsb-label" for="sl-keadaan">Keadaan</label>
                                <select id="sl-keadaan" wire:model.live="keadaan" class="dsb-isian">
                                    {{-- @selected pada tiap option, bukan hanya wire:model.

                                         Livewire menyelaraskan nilai terpilih lewat skripnya
                                         SETELAH halaman hidup; tanpa penanda di markahnya,
                                         kotak ini tergambar menunjuk pilihan pertama padahal
                                         keadaannya lain — dan yang membacanya percaya pada
                                         gambarnya. Dijaga SelectCariOrchaTest. --}}
                                    <option value="tersedia" @selected($keadaan === 'tersedia')>Masih bisa dipakai</option>
                                    <option value="terpakai" @selected($keadaan === 'terpakai')>Sudah terpakai</option>
                                    {{-- Keadaan KETIGA, dan ia tidak bisa diturunkan dari dua
                                         yang lain: titipan yang dikembalikan jadi uang bukan
                                         "terpakai" (tidak ada pesanan yang memakainya) dan bukan
                                         "bisa dipakai" (uangnya sudah keluar dari rekening).
                                         Tanpa pilihan ini barisnya tidak bisa ditemukan sama
                                         sekali kecuali dengan memilih Semuanya. --}}
                                    {{-- Irisan dari "masih bisa dipakai", bukan keadaan tersendiri:
                                         titipan yang mengendap TETAP bisa dipakai. Yang membedakan
                                         cuma sudah berapa lama ia diam. --}}
                                    <option value="mengendap" @selected($keadaan === 'mengendap')>Masih bisa dipakai — sudah lama diam</option>
                                    {{-- Irisan KEDUA dari "masih bisa dipakai", dan bukan
                                         lawan dari "sudah dikembalikan": uangnya belum
                                         berpindah ke mana pun. Yang membedakan cuma bahwa
                                         janjinya sudah dibuat. --}}
                                    <option value="minta_kembali" @selected($keadaan === 'minta_kembali')>Masih bisa dipakai — menunggu dikembalikan</option>
                                    <option value="dikembalikan" @selected($keadaan === 'dikembalikan')>Sudah dikembalikan</option>
                                    {{-- Keadaan KEEMPAT, dan seperti yang ketiga ia tidak bisa
                                         diturunkan dari yang lain: titipan yang dilimpahkan ke
                                         orang lain bukan terpakai (tidak ada pesanan yang
                                         memakainya), bukan dikembalikan (tidak ada uang keluar
                                         rekening), dan jelas bukan tersedia. Tanpa pilihan ini
                                         barisnya tidak bisa ditemukan sama sekali kecuali dengan
                                         mengosongkan saringan — padahal justru inilah yang dicari
                                         saat pemiliknya bertanya "titipan saya ke mana". --}}
                                    <option value="dilimpahkan" @selected($keadaan === 'dilimpahkan')>Sudah dilimpahkan</option>
                                    <option value="semua" @selected($keadaan === 'semua')>Semuanya</option>
                                </select>
                            </div>
                            @endif

                            {{-- Kendali KETIGA, dan ia tidak menyaring apa pun: ia
                                 mengubah apa yang dihitung satu baris.

                                 Dipisahkan dari kotak Keadaan karena pertanyaannya
                                 lain. Keadaan menjawab "titipan yang mana"; ini
                                 menjawab "satu baris itu artinya apa" — satu
                                 titipan, atau satu orang. Digabung jadi satu kotak
                                 panjang, kedua pertanyaan itu saling menutupi:
                                 "Sudah terpakai, per orang" adalah gabungan yang
                                 tidak punya arti. --}}
                            <div class="dsb-medan sl-lihat">
                                <label class="dsb-label" for="sl-lihat">Dihitung per</label>
                                <select id="sl-lihat" wire:model.live="kelompok" class="dsb-isian">
                                    {{-- @selected eksplisit, alasannya sama dengan kotak di
                                         sebelahnya: Livewire tidak membubuhkannya sendiri di
                                         render pertama. Dijaga SelectCariOrchaTest. --}}
                                    {{-- Labelnya pendek dengan sengaja. Bentuk panjangnya
                                         ("Orang — satu baris satu pelanggan") terpotong jadi
                                         "…satu pelangga" di kotak selebar 265px, dan kalimat
                                         yang terpotong di tengah kata lebih buruk daripada
                                         kalimat yang memang pendek: yang membacanya tidak
                                         tahu apakah ada syarat yang hilang di ujungnya. --}}
                                    <option value="baris" @selected($kelompok === 'baris')>Titipan (satu setoran)</option>
                                    <option value="orang" @selected($kelompok === 'orang')>Orang (satu pelanggan)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== DAFTAR ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0891b2"><i class="bi bi-wallet2"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Titipan pelanggan</h2>
                                <span class="dsb-kartu-sub">
                                    {{-- Satuannya ikut berubah, bukan cuma angkanya.
                                         "12 baris" pada daftar per orang terbaca sebagai
                                         12 titipan, padahal 12 orang bisa berarti 30
                                         titipan — dan angka itu dipakai untuk menaksir
                                         berapa lama membereskannya. --}}
                                    @if ($jumlahBaris > 0 && $perOrang)
                                        {{ number_format($jumlahBaris, 0, ',', '.') }} orang
                                        — hanya titipan yang masih bisa dipakai yang dijumlahkan.
                                    @elseif ($jumlahBaris > 0)
                                        {{ number_format($jumlahBaris, 0, ',', '.') }} baris
                                        — dicocokkan ke pesanan berikutnya lewat nomor WhatsApp-nya.
                                    @else
                                        Belum ada isinya
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>

                    @if ($daftar === [])
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon">
                                <i class="bi {{ $adaSaringan || $keadaan !== 'tersedia' ? 'bi-funnel' : 'bi-wallet2' }}"></i>
                            </span>
                            <p class="dsb-kosong-judul">
                                @if ($perOrang)
                                    {{ $adaSaringan ? 'Tidak ada orang yang cocok' : 'Tidak ada yang menitipkan uang' }}
                                @else
                                    {{ $adaSaringan || $keadaan !== 'tersedia'
                                        ? 'Tidak ada titipan yang cocok'
                                        : 'Belum ada titipan' }}
                                @endif
                            </p>
                            <p class="dsb-kosong-ket">
                                {{-- Daftar per orang tidak punya kotak Keadaan, jadi
                                     menyuruh orang "kembalikan keadaannya ke Semuanya"
                                     di sini berarti menunjuk kendali yang tidak ada di
                                     layarnya. --}}
                                @if ($perOrang)
                                    {{ $adaSaringan
                                        ? 'Coba ubah kata kuncinya, atau kosongkan pencariannya.'
                                        : 'Bagus — berarti tidak ada uang pelanggan yang menggantung.' }}
                                @else
                                    {{ $adaSaringan || $keadaan !== 'tersedia'
                                        ? 'Coba ubah kata kuncinya, atau kembalikan keadaannya ke Semuanya.'
                                        : 'Bagus — berarti tidak ada uang pelanggan yang menggantung.' }}
                                @endif
                            </p>
                        </div>
                    @else
                        <div class="dsb-tabel-bungkus">
                            @if ($perOrang)
                            {{-- ===== Tabel per ORANG =====

                                 Tabel tersendiri, bukan tabel yang sama dengan
                                 kolom yang disembunyikan. Empat dari lima kolomnya
                                 berisi hal yang berbeda: "Nominal" di sini adalah
                                 JUMLAH beberapa setoran, "Asalnya" tidak ada
                                 artinya (satu orang bisa punya empat asal), dan
                                 aksinya bukan aksi pada baris melainkan turun ke
                                 rinciannya. Menumpuk keduanya di satu tabel
                                 membuat tiap sel harus menjelaskan dirinya sendiri
                                 dua kali. --}}
                            <table class="dsb-tabel sl-tabel is-orang">
                                <thead>
                                    <tr>
                                        <th class="sl-kol-orang-nama">Pelanggan</th>
                                        <th class="sl-kol-orang-nominal">Titipannya</th>
                                        <th class="sl-kol-orang-sejak">Sejak</th>
                                        <th class="sl-kol-orang-aksi">Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($daftar as $orang)
                                        {{-- Kuncinya nomor WhatsApp: di tampilan ini
                                             nomor itulah identitasnya, dan ia yang
                                             dipakai Orcha untuk mengelompokkan. --}}
                                        <tr wire:key="orang-{{ $orang['whatsapp'] }}">
                                            <td>
                                                <span class="dsb-tabel-utama">{{ $orang['nama'] ?: 'Tanpa nama' }}</span>
                                                <span class="dsb-tabel-meta">{{ $orang['whatsapp'] ?: '—' }}</span>
                                            </td>

                                            <td data-judul="Titipannya">
                                                <span class="dsb-tabel-utama dsb-tabel-angka">{{ $orang['nominal_teks'] }}</span>
                                                {{-- Jumlah setorannya ikut disebut, bukan cuma
                                                     totalnya: Rp 3.200.000 dari satu transfer
                                                     dan Rp 3.200.000 dari enam transfer kecil
                                                     adalah dua pekerjaan yang berbeda beratnya
                                                     saat hendak dikembalikan. --}}
                                                <span class="sl-orang-sub">
                                                    {{ number_format((int) $orang['baris'], 0, ',', '.') }} titipan
                                                </span>

                                                {{-- Riwayat uangnya, dan ini LAHIR DARI SELISIH NYATA
                                                     (29 Des 2026): layar menyebut "punya titipan
                                                     Rp 3.575.000", sementara menjumlah tangan
                                                     baris-baris titipan orang yang sama memberi
                                                     Rp 6.800.000. Keduanya benar — yang satu uang
                                                     yang MASIH dipegang, yang satu seluruh yang
                                                     pernah masuk — tapi layar cuma menyebut satu,
                                                     jadi yang menghitung tangan menyimpulkan
                                                     layarnya salah. Selisihnya Rp 3.225.000 yang
                                                     sudah dipakai sebulan sebelumnya, dan tidak
                                                     ada satu pun tempat di layar yang menyebutnya.

                                                     Digambar HANYA kalau pernah > sisa. Kalau tidak
                                                     ada yang keluar, "pernah masuk" sama persis
                                                     dengan angka di atasnya — dan angka yang sama
                                                     ditulis dua kali membuat orang mencari bedanya,
                                                     lalu tidak menemukan apa pun. --}}
                                                @php
                                                    $slPernah = (int) ($orang['pernah'] ?? 0);
                                                    $slDipakai = (int) ($orang['terpakai'] ?? 0);
                                                    $slKembali = (int) ($orang['dikembalikan'] ?? 0);
                                                @endphp

                                                @if ($slPernah > (int) $orang['nominal'])
                                                    <span class="sl-orang-riwayat">
                                                        <span>pernah masuk <b>{{ $orang['pernah_teks'] ?? '—' }}</b></span>

                                                        @if ($slDipakai > 0)
                                                            <span>sudah dipakai <b>{{ $orang['terpakai_teks'] ?? '—' }}</b></span>
                                                        @endif

                                                        @if ($slKembali > 0)
                                                            <span>sudah dikembalikan <b>{{ $orang['dikembalikan_teks'] ?? '—' }}</b></span>
                                                        @endif
                                                    </span>
                                                @endif
                                            </td>

                                            <td data-judul="Sejak">
                                                <span class="dsb-tabel-utama">{{ $tglSl($orang['tertua'] ?? null) ?: '—' }}</span>
                                                {{-- Umurnya dibacakan dari titipan TERTUA, dan
                                                     itu disengaja: yang menentukan seberapa lama
                                                     uang seseorang menganggur adalah setoran
                                                     pertamanya yang belum terpakai, bukan yang
                                                     baru saja masuk. --}}
                                                @if ($orang['mengendap'] ?? false)
                                                    <span class="dsb-lencana is-kuning">
                                                        Diam {{ (int) $orang['umur_hari'] }} hari
                                                    </span>
                                                @endif
                                            </td>

                                            <td data-judul="Aksi">
                                                {{-- Tanpa tombol ini daftar per orang jadi jalan
                                                     buntu: ia menyebut angkanya lalu tidak
                                                     menyediakan satu pun cara melihat titipan
                                                     yang menyusunnya. --}}
                                                <button type="button" class="dsb-tabel-btn"
                                                    wire:click="lihatTitipanOrang('{{ $orang['whatsapp'] }}')"
                                                    title="Lihat titipannya satu per satu"
                                                    aria-label="Lihat titipan {{ $orang['nama'] ?: $orang['whatsapp'] }} satu per satu">
                                                    <i class="bi bi-list-ul"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @else
                            <table class="dsb-tabel sl-tabel">
                                <thead>
                                    <tr>
                                        <th class="sl-kol-pelanggan">Pelanggan</th>
                                        <th class="sl-kol-nominal">Nominal</th>
                                        <th>Asalnya</th>
                                        <th class="sl-kol-keadaan">Keadaan</th>
                                        <th class="sl-kol-aksi">Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($daftar as $baris)
                                        <tr wire:key="saldo-{{ $baris['id'] }}">
                                            <td>
                                                <span class="dsb-tabel-utama">{{ $baris['nama'] ?: 'Tanpa nama' }}</span>
                                                <span class="dsb-tabel-meta">{{ $baris['whatsapp'] ?: '—' }}</span>
                                            </td>

                                            <td data-judul="Nominal">
                                                <span class="dsb-tabel-utama dsb-tabel-angka">{{ $baris['nominal_teks'] }}</span>
                                                <span class="dsb-tabel-meta">
                                                    {{ $baris['dicatat_oleh'] ? 'oleh '.$baris['dicatat_oleh'] : '—' }}
                                                </span>
                                            </td>

                                            <td data-judul="Asalnya">
                                                {{-- Kode asalnya ditautkan ke daftar pendaftaran yang
                                                     sudah tersaring. Titipan yang dipersoalkan selalu
                                                     berujung pada "pesanan mana itu?", dan menyalin
                                                     kodenya ke kotak cari di layar lain adalah langkah
                                                     yang tidak perlu ada. --}}
                                                <a href="{{ route('admin.orcha.pendaftaran', ['cari' => $baris['asal_kode']]) }}"
                                                    class="dsb-tautan" wire:navigate>
                                                    {{ $baris['asal_kode'] ?: '—' }}
                                                </a>
                                                <span class="dsb-tabel-meta">{{ $baris['alasan'] ?: '—' }}</span>
                                            </td>

                                            <td data-judul="Keadaan">
                                                @if ($baris['terpakai'])
                                                    <span class="dsb-lencana is-abu">Terpakai</span>
                                                    <span class="dsb-tabel-meta">
                                                        di {{ $baris['terpakai_kode'] ?: '—' }}
                                                        @if ($tglSl($baris['terpakai_pada'] ?? null))
                                                            · {{ $tglSl($baris['terpakai_pada']) }}
                                                        @endif
                                                    </span>
                                                @elseif ($baris['dikembalikan'] ?? false)
                                                    {{-- Dibacakan nominal YANG KEMBALI, bukan nominal
                                                         barisnya. Pada pengembalian sebagian keduanya
                                                         berbeda, dan yang dicocokkan dengan mutasi bank
                                                         adalah angka yang kembali. --}}
                                                    <span class="dsb-lencana is-biru">Dikembalikan</span>
                                                    <span class="dsb-tabel-meta">
                                                        {{ $baris['dikembalikan_nominal_teks'] ?: '—' }}
                                                        @if ($tglSl($baris['dikembalikan_pada'] ?? null))
                                                            · {{ $tglSl($baris['dikembalikan_pada']) }}
                                                        @endif
                                                    </span>
                                                    <span class="dsb-tabel-meta">{{ $baris['dikembalikan_ke'] ?: '—' }}</span>
                                                @elseif ($baris['dilimpahkan'] ?? false)
                                                    {{-- Dibacakan nominal YANG PINDAH, bukan nominal
                                                         barisnya — pada pelimpahan sebagian keduanya
                                                         berbeda. Dan KEPADA SIAPA disebut di baris
                                                         sendiri: itu satu-satunya hal yang membedakan
                                                         keadaan ini dari "terpakai" di mata admin yang
                                                         sedang mencari ke mana uang seseorang pergi. --}}
                                                    <span class="dsb-lencana is-ungu">Dilimpahkan</span>
                                                    <span class="dsb-tabel-meta">
                                                        {{ $baris['dilimpahkan_nominal_teks'] ?: '—' }}
                                                        @if ($tglSl($baris['dilimpahkan_pada'] ?? null))
                                                            · {{ $tglSl($baris['dilimpahkan_pada']) }}
                                                        @endif
                                                    </span>
                                                    <span class="dsb-tabel-meta">
                                                        ke {{ $baris['dilimpahkan_ke_nama'] ?: ($baris['dilimpahkan_ke'] ?: '—') }}
                                                    </span>
                                                @else
                                                    <span class="dsb-lencana is-hijau">Bisa dipakai</span>
                                                    {{-- Titipan atas nama orang yang tidak pernah
                                                         memesan apa pun selalu memancing pertanyaan
                                                         yang sama: "uang ini dari siapa". Dijawab di
                                                         barisnya, bukan ditinggalkan untuk dicari. --}}
                                                    @if ($baris['dari_limpahan'] ?? false)
                                                        <span class="dsb-lencana is-nila">Limpahan</span>
                                                    @endif
                                                    {{-- Umurnya datang DARI SERVER, tidak dihitung di sini
                                                         dari dibuat_pada: dua tempat yang menghitung umur
                                                         yang sama akan menghitungnya berbeda begitu salah
                                                         satunya lupa soal zona waktu, dan yang dibaca admin
                                                         lalu bukan angka yang menyusun peringatan di atas. --}}
                                                    {{-- Lencana janji LEBIH DULU daripada lencana
                                                         diam. Satu baris bisa punya keduanya — titipan
                                                         yang dijanjikan kembali lalu tidak pernah
                                                         ditransfer justru paling mungkin sudah lama
                                                         diam — dan yang pertama dibaca harus yang
                                                         sudah dijanjikan. --}}
                                                    @if ($baris['minta_kembali'] ?? false)
                                                        <span class="dsb-lencana is-jingga">
                                                            Menunggu dikembalikan
                                                        </span>
                                                    @endif

                                                    @if ($baris['mengendap'] ?? false)
                                                        <span class="dsb-lencana is-kuning">
                                                            Diam {{ (int) $baris['umur_hari'] }} hari
                                                        </span>
                                                    @endif
                                                    <span class="dsb-tabel-meta">
                                                        sejak {{ $tglSl($baris['dibuat_pada'] ?? null) ?: '—' }}
                                                    </span>
                                                    @if ($baris['dari_limpahan'] ?? false)
                                                        <span class="dsb-tabel-meta">
                                                            dari {{ $baris['limpahan_dari_nama'] ?: ($baris['limpahan_dari'] ?: '—') }}
                                                        </span>
                                                    @endif
                                                @endif
                                            </td>

                                            <td data-judul="Aksi">
                                                @if ($baris['terpakai'])
                                                    {{-- Tidak ada tombol hapus, dan itu disengaja: titipan
                                                         yang sudah jadi pembayaran punya baris pembayaran
                                                         yang mengacu kepadanya. Yang perlu dibetulkan ada
                                                         di pesanan yang memakainya. --}}
                                                    {{-- .dsb-tabel-meta, BUKAN .dsb-tabel-samar.

                                                         Yang terakhir itu `display: none` di ≥1200px DAN di
                                                         ≤767px — ia memang salinan kolom yang menghilang di
                                                         lebar menengah, bukan penanda sel kosong. Dipakai di
                                                         sini, sel Aksi baris yang sudah terpakai benar-benar
                                                         kosong di desktop maupun di ponsel, dan penghitung
                                                         selKosong TIDAK menangkapnya karena elemennya ada —
                                                         yang tidak ada cuma tampilannya. Ketahuan dengan
                                                         melihat PNG-nya, bukan dari angkanya. --}}
                                                    <span class="dsb-tabel-meta sl-tanpa-aksi">—</span>
                                                @elseif ($baris['dikembalikan'] ?? false)
                                                    {{-- Tidak ada tombol hapus di sini, dan alasannya
                                                         KEBALIKAN dari baris yang sudah terpakai: di
                                                         situ uangnya jadi pembayaran, di sini uangnya
                                                         BENAR-BENAR keluar dari rekening kantor.
                                                         Barisnya satu-satunya yang menjelaskan transfer
                                                         keluar itu saat mutasi bank dicocokkan. --}}
                                                    <span class="dsb-tabel-meta sl-tanpa-aksi">—</span>
                                                @elseif ($baris['dilimpahkan'] ?? false)
                                                    {{-- Dan tidak ada tombol di sini karena uangnya
                                                         sudah berdiri sebagai titipan ORANG LAIN.
                                                         Yang membatalkannya ada di baris penerima —
                                                         baris yang benar-benar memegang uangnya —
                                                         bukan di sini. --}}
                                                    <span class="dsb-tabel-meta sl-tanpa-aksi">—</span>
                                                @else
                                                    {{-- Konfirmasi memakai bentuk yang sama dengan halaman
                                                         Orcha lain (.pcek-konfirmasi): dua bentuk dialog
                                                         untuk tindakan yang sama berbahayanya membuat
                                                         keduanya berhenti dibaca. Judulnya menyebut APA
                                                         yang dihapus dan berapa nominalnya — "Apakah Anda
                                                         yakin?" membuat orang menekan Ya untuk baris yang
                                                         salah. --}}
                                                    {{-- Membetulkan, bukan mencatat ulang. Yang paling
                                                         sering salah nomor WhatsApp-nya, dan satu digit
                                                         meleset berarti titipannya menempel pada orang
                                                         yang tidak pernah menitipkan apa-apa — pemilik
                                                         yang benar dianggap tidak punya titipan
                                                         selamanya, karena pencariannya juga lewat nomor. --}}
                                                    <button type="button" class="dsb-tabel-btn"
                                                        wire:click="bukaUbah({{ $baris['id'] }})"
                                                        title="Betulkan catatannya"
                                                        aria-label="Betulkan catatan titipan {{ $baris['nominal_teks'] }}">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>

                                                    {{-- Mengembalikan BUKAN menghapus, dan tombolnya
                                                         sengaja berdiri sendiri di sebelah tombol hapus.
                                                         Sebelum tombol ini ada, yang dikerjakan admin
                                                         untuk pelanggan yang minta uangnya balik adalah
                                                         transfer lewat m-banking lalu menekan HAPUS —
                                                         dan hilanglah satu-satunya baris yang
                                                         menjelaskan uang keluar itu. Warnanya bukan
                                                         bahaya: ini mencatat, bukan merusak. --}}
                                                    <button type="button" class="dsb-tabel-btn"
                                                        wire:click="bukaKembalikan({{ $baris['id'] }})"
                                                        title="Kembalikan jadi uang"
                                                        aria-label="Kembalikan titipan {{ $baris['nominal_teks'] }} jadi uang">
                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                    </button>

                                                    {{-- Melimpahkan ke orang lain. Keadaannya: pemiliknya
                                                         punya titipan, saudaranya punya pesanan SENDIRI,
                                                         dan pemiliknya memperbolehkan. Titipan terikat ke
                                                         nomor WhatsApp, jadi tanpa tombol ini admin memilih
                                                         salah satu dari dua jalan pintas yang merusak:
                                                         menulis nomor pemiliknya sebagai kontak pesanan
                                                         orang lain (semua kabar salah alamat), atau
                                                         mencatat titipan kedua tanpa menutup yang pertama
                                                         (uang yang cuma ada sekali tercatat dua kali).

                                                         Warnanya bukan bahaya: ini memindahkan, bukan
                                                         merusak — dan bisa dibatalkan selama penerimanya
                                                         belum memakainya. --}}
                                                    <button type="button" class="dsb-tabel-btn"
                                                        wire:click="bukaLimpahkan({{ $baris['id'] }})"
                                                        title="Limpahkan ke orang lain"
                                                        aria-label="Limpahkan titipan {{ $baris['nominal_teks'] }} ke orang lain">
                                                        <i class="bi bi-arrow-left-right"></i>
                                                    </button>

                                                    {{-- Hanya pada baris yang LAHIR dari pelimpahan.
                                                         Dialognya menyebut kepada siapa uangnya pulang,
                                                         bukan "apakah Anda yakin": yang dibatalkan di
                                                         sini perpindahan uang orang, dan admin harus
                                                         bisa membaca nama yang benar sebelum menekan. --}}
                                                    @if ($baris['dari_limpahan'] ?? false)
                                                        <button type="button"
                                                            class="dsb-tabel-btn pcek-konfirmasi"
                                                            data-action="batalLimpahan" data-arg="{{ $baris['id'] }}"
                                                            data-title="Pulangkan {{ $baris['nominal_teks'] }} ke {{ addslashes($baris['limpahan_dari_nama'] ?: $baris['limpahan_dari']) }}?"
                                                            data-text="Titipan ini akan kembali jadi titipan {{ addslashes($baris['limpahan_dari_nama'] ?: $baris['limpahan_dari']) }}, dan {{ addslashes($baris['nama'] ?: $baris['whatsapp']) }} tidak lagi bisa memakainya. Tidak ada uang yang berpindah rekening."
                                                            data-confirm="Ya, pulangkan" data-icon="question"
                                                            title="Batalkan pelimpahannya"
                                                            aria-label="Batalkan pelimpahan {{ $baris['nominal_teks'] }}">
                                                            <i class="bi bi-arrow-return-left"></i>
                                                        </button>
                                                    @endif

                                                    <button type="button"
                                                        class="dsb-tabel-btn is-bahaya pcek-konfirmasi"
                                                        data-action="hapus" data-arg="{{ $baris['id'] }}"
                                                        data-title="Hapus titipan {{ $baris['nominal_teks'] }}?"
                                                        data-text="Titipan {{ addslashes($baris['nama'] ?: $baris['whatsapp']) }} dari {{ $baris['asal_kode'] }} akan dihapus. Pakai ini hanya untuk titipan yang salah catat — uang yang benar-benar dititipkan tetap jadi kewajiban kami walau barisnya hilang."
                                                        data-confirm="Ya, hapus" data-icon="warning"
                                                        title="Hapus titipan">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @endif
                        </div>

                        <div class="dsb-kartu-isi sl-kaki">
                            @include('livewire.pages.admin.orcha.partials.paginasi')
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>

    {{-- ================== JENDELA CATAT TITIPAN ==================

         Kerangkanya .ts-modal milik sistem desain, yang hidup di dasbor-gaya
         — bukan .orcha-tirai, yang aturannya cuma ada di lembar gaya layar
         Pelanggan dan tidak pernah sampai ke sini.

         Ditaruh di akar komponen, bukan di dalam .dsb-kartu: kartunya
         ber-overflow hidden, dan jendela yang lahir di dalamnya ikut terpotong
         begitu ada leluhur yang membuat blok penampung. --}}
    @if ($tambah)
        <div class="ts-modal-back" wire:click="tutup"></div>
        <div class="ts-modal">
            <div class="ts-modal-card dsb" role="dialog" aria-modal="true" aria-label="Catat titipan"
                x-on:keydown.escape.window="$wire.tutup()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #16a34a"><i class="bi bi-plus-lg"></i></span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">Catat titipan</h5>
                        <span class="dsb-kartu-sub">
                            Uang pelanggan yang sudah masuk tetapi belum terpakai.
                        </span>
                    </span>

                    <button type="button" class="dsb-jendela-tutup" wire:click="tutup"
                        title="Tutup" aria-label="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi">
                    <div class="sl-jendela-medan">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="saldo-wa">
                                Nomor WhatsApp <span class="dsb-wajib">*</span>
                            </label>
                            <input id="saldo-wa" type="text" wire:model="isian.whatsapp"
                                class="dsb-isian @error('isian.whatsapp') is-galat @enderror"
                                placeholder="0812-3456-7890">
                            {{-- Nomornya kunci pemiliknya, bukan namanya: orang yang sama
                                 menulis namanya berbeda-beda ("Eva", "Bu Eva"), sedangkan
                                 nomornya satu. --}}
                            <div class="ob-ket">
                                <i class="bi bi-link-45deg"></i>
                                <span>Untuk mencocokkan pesanan.</span>
                            </div>
                            @error('isian.whatsapp')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="saldo-nama">Nama</label>
                            <input id="saldo-nama" type="text" wire:model="isian.nama"
                                class="dsb-isian" placeholder="Bu Eva">
                            <div class="ob-ket">
                                <i class="bi bi-eye"></i>
                                <span>Boleh kosong.</span>
                            </div>
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="saldo-nominal">
                                Nominal <span class="dsb-wajib">*</span>
                            </label>
                            {{-- .orcha-rupiah menaruh "Rp" DI DALAM kotaknya — pola
                                 yang sudah dipakai seluruh isian uang di lemon, dan
                                 dijaga OrchaIsianRupiahTest. Kotak "Rp" terpisah
                                 membuat layar ini satu-satunya yang berbeda bentuknya.

                                 Isiannya .dsb-isian sekarang, dan itu BOLEH karena
                                 layar ini kini memuat bahasa rupa dasbor dan jendelanya
                                 berada di dalam pembungkus .dsb. Lembar gaya bersama
                                 sudah punya aturan .orcha-rupiah .dsb-isian untuk
                                 ruang "Rp"-nya; dijaga OrchaRabTest. --}}
                            <div class="orcha-rupiah">
                                <input id="saldo-nominal" type="text" inputmode="numeric"
                                    wire:model.blur="nominal"
                                    class="dsb-isian @error('nominal') is-galat @enderror"
                                    placeholder="750.000">
                            </div>
                            {{-- Yang paling sering salah diketik di sini bukan titiknya,
                                 melainkan ANGKANYA: yang masuk total yang dibayar, padahal
                                 yang dititipkan cuma kelebihannya. --}}
                            <div class="ob-ket">
                                <i class="bi bi-cash-coin"></i>
                                <span>Kelebihannya, bukan <strong>totalnya</strong>.</span>
                            </div>
                            @error('nominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="saldo-asal">
                                Kode pesanan asal <span class="dsb-wajib">*</span>
                            </label>
                            <input id="saldo-asal" type="text" wire:model="isian.asal_kode"
                                class="dsb-isian @error('isian.asal_kode') is-galat @enderror"
                                placeholder="OT-20261201-ABCD">
                            <div class="ob-ket">
                                <i class="bi bi-receipt"></i>
                                <span>Pesanan asal uangnya.</span>
                            </div>
                            @error('isian.asal_kode')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        <div class="dsb-medan is-penuh">
                            <label class="dsb-label" for="saldo-alasan">Kenapa dititipkan</label>
                            <input id="saldo-alasan" type="text" wire:model="isian.alasan"
                                class="dsb-isian" placeholder="Peserta berkurang 1 setelah DP masuk">
                            {{-- Yang menagihnya kembali adalah pelanggan, setengah tahun
                                 kemudian. Tanpa alasan tertulis, yang menjawabnya adalah
                                 admin yang tidak ada di sana saat itu. --}}
                            <div class="ob-ket">
                                <i class="bi bi-chat-left-text"></i>
                                <span>Dibaca saat pelanggan menanyakannya kembali.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="dsb-jendela-kaki">
                    <div class="ob-ket sl-kaki-ket">
                        <i class="bi bi-info-circle"></i>
                        <span>Jadi kewajiban sampai dipakai.</span>
                    </div>

                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutup" class="dsb-tombol is-lembut">
                            Batal
                        </button>

                        <button type="button" wire:click="simpan" wire:loading.attr="disabled" wire:target="simpan"
                            class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpan">
                                <i class="bi bi-check-lg"></i> Catat titipan
                            </span>
                            <span wire:loading wire:target="simpan">
                                <span class="dsb-putar is-kecil" role="status" aria-hidden="true"></span>Menyimpan…
                            </span>
                        </button>
                    </span>
                </div>
            </div>
        </div>
    @endif

    {{-- ================== JENDELA BETULKAN CATATAN ==================

         NOMINALNYA sengaja TIDAK ada di sini, dan borangnya mengatakannya
         sendiri supaya admin tidak mencarinya. Dua alasannya: angka yang
         semula dititipkan tidak pernah berubah (justru angka itu yang
         dipersoalkan pelanggan setengah tahun kemudian), dan nominal yang
         bisa disunting membuat "Rp 7.500.000 jadi Rp 750.000" tidak bisa
         dibedakan dari pengurangan diam-diam. --}}
    @if ($ubahId !== null)
        <div class="ts-modal-back" wire:click="tutupUbah"></div>
        <div class="ts-modal">
            <div class="ts-modal-card dsb" role="dialog" aria-modal="true" aria-label="Betulkan catatan titipan"
                x-on:keydown.escape.window="$wire.tutupUbah()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-pencil"></i></span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">
                            Betulkan catatan {{ $ubahBaris['nominal_teks'] ?? '' }}
                        </h5>
                        <span class="dsb-kartu-sub">
                            Tanggal titipannya tidak berubah — hanya catatannya yang dibetulkan.
                        </span>
                    </span>

                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupUbah"
                        title="Tutup" aria-label="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi">
                    <div class="sl-jendela-medan">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="sl-ub-wa">
                                Nomor WhatsApp <span class="dsb-wajib">*</span>
                            </label>
                            <input id="sl-ub-wa" type="text" wire:model="ubah.whatsapp"
                                value="{{ $ubah['whatsapp'] ?? '' }}"
                                class="dsb-isian @error('ubah.whatsapp') is-galat @enderror">
                            <div class="ob-ket">
                                <i class="bi bi-key"></i>
                                <span>Kuncinya. <strong>Jangan sampai salah.</strong></span>
                            </div>
                            @error('ubah.whatsapp')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="sl-ub-nama">Nama</label>
                            <input id="sl-ub-nama" type="text" wire:model="ubah.nama"
                                value="{{ $ubah['nama'] ?? '' }}" class="dsb-isian">
                            <div class="ob-ket">
                                <i class="bi bi-eye"></i>
                                <span>Boleh kosong.</span>
                            </div>
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="sl-ub-asal">
                                Kode pesanan asal <span class="dsb-wajib">*</span>
                            </label>
                            <input id="sl-ub-asal" type="text" wire:model="ubah.asal_kode"
                                value="{{ $ubah['asal_kode'] ?? '' }}"
                                class="dsb-isian @error('ubah.asal_kode') is-galat @enderror">
                            <div class="ob-ket">
                                <i class="bi bi-receipt"></i>
                                <span>Pesanan asal uangnya.</span>
                            </div>
                            @error('ubah.asal_kode')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="sl-ub-alasan">Kenapa dititipkan</label>
                            <input id="sl-ub-alasan" type="text" wire:model="ubah.alasan"
                                value="{{ $ubah['alasan'] ?? '' }}"
                                class="dsb-isian @error('ubah.alasan') is-galat @enderror">
                            <div class="ob-ket">
                                <i class="bi bi-chat-left-text"></i>
                                <span>Dibaca saat ditanyakan lagi.</span>
                            </div>
                            @error('ubah.alasan')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        {{-- Janjinya bisa dibuat belakangan dan dicabut, dan
                             keduanya terjadi sungguhan: yang minta uangnya kembali
                             lalu memutuskan ikut trip berikutnya, dan yang
                             titipannya dicatat biasa lalu seminggu kemudian
                             menelepon minta dikembalikan.

                             Di sini, bukan di jendela "Kembalikan jadi uang":
                             jendela itu mencatat uang yang SUDAH berpindah,
                             sedangkan ini cuma janji. Mencampurnya membuat
                             mencentangnya terasa seperti sudah mentransfer.

                             BARIS PENUH, paling bawah — dan itu KEBALIKAN dari
                             yang tertulis di sini sebelumnya. Alasan lamanya sah
                             pada susunan lama: sebagai baris penuh KEEMPAT ia
                             menambah 106px dan jendelanya menggulir. Yang berubah
                             susunannya, bukan angkanya — "Kenapa dititipkan" naik
                             mengisi kolom di sebelah kode pesanan, jadi barisnya
                             tetap TIGA dan kotak ini tidak menambah baris apa pun.

                             Dan setengah lebar justru merugikan di sini: kotaknya
                             jauh lebih tinggi daripada medan di sebelahnya
                             (terukur 145px lawan 102px), jadi 43px di bawah
                             tetangganya menganga kosong. --}}
                        <div class="dsb-medan is-penuh">
                            <label class="sl-centang" for="sl-ub-janji">
                                {{-- @checked DI BARIS YANG SAMA dengan wire:model-nya.
                                     Dipisah baris, markahnya menyisipkan baris baru dan
                                     spasi indentasi di antara keduanya — penjaganya lalu
                                     harus mencocokkan "checked" sendirian, yang tetap
                                     hijau walau kotaknya tergambar kosong. --}}
                                <input id="sl-ub-janji" type="checkbox" wire:model="ubah.minta_kembali" @checked($ubah['minta_kembali'] ?? false)>
                                <span>
                                    Minta uangnya dikembalikan
                                    <span class="dsb-label-ket">
                                        Menandai janjinya saja. Uang keluarnya dicatat lewat
                                        tombol "Kembalikan jadi uang".
                                    </span>
                                </span>
                            </label>
                        </div>

                    </div>
                </div>

                <div class="dsb-jendela-kaki">
                    <div class="ob-ket sl-kaki-ket">
                        <i class="bi bi-info-circle"></i>
                        <span>Nominalnya tidak bisa diubah. Salah nominal: hapus, catat ulang.</span>
                    </div>

                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupUbah" class="dsb-tombol is-lembut">
                            Batal
                        </button>

                        <button type="button" wire:click="simpanUbah" wire:loading.attr="disabled"
                            wire:target="simpanUbah" class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpanUbah">
                                <i class="bi bi-check-lg"></i> Simpan betulannya
                            </span>
                            <span wire:loading wire:target="simpanUbah">
                                <span class="dsb-putar is-kecil" role="status" aria-hidden="true"></span>Menyimpan…
                            </span>
                        </button>
                    </span>
                </div>
            </div>
        </div>
    @endif

    {{-- ================== JENDELA KEMBALIKAN JADI UANG ==================

         Yang dicatat di sini uang yang SUDAH berpindah, bukan perintah untuk
         memindahkannya. Orcha tidak mentransfer apa pun; admin yang
         melakukannya lewat m-banking, lalu mencatatnya di sini. Karena itu
         borangnya menanyakan KE MANA, bukan menawarkan tombol "transfer
         sekarang" yang tidak akan pernah bisa ditepati. --}}
    @if ($kembaliId !== null)
        <div class="ts-modal-back" wire:click="tutupKembalikan"></div>
        <div class="ts-modal">
            <div class="ts-modal-card dsb" role="dialog" aria-modal="true" aria-label="Kembalikan titipan"
                x-on:keydown.escape.window="$wire.tutupKembalikan()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #0284c7">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">
                            Kembalikan {{ $kembaliBaris['nominal_teks'] ?? '' }}
                        </h5>
                        <span class="dsb-kartu-sub">
                            Titipan {{ $kembaliBaris['nama'] ?: ($kembaliBaris['whatsapp'] ?? '') }}
                            dari {{ $kembaliBaris['asal_kode'] ?? '—' }}.
                        </span>
                    </span>

                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupKembalikan"
                        title="Tutup" aria-label="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi">
                    <div class="sl-jendela-medan">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="sl-kb-nominal">
                                Yang dikembalikan <span class="dsb-wajib">*</span>
                            </label>
                            <div class="orcha-rupiah">
                                {{-- `value` DITULIS, dan itu bukan kemubaziran atas
                                     wire:model: Livewire tidak membubuhkan value sendiri di
                                     render pertama, jadi kolom yang nilainya sudah disiapkan
                                     di server tetap terbit KOSONG di layar. Properti yang
                                     benar + kolom yang kosong adalah bentuk cacat yang lolos
                                     dari assertSet() dan cuma kelihatan di PNG-nya. --}}
                                <input id="sl-kb-nominal" type="text" inputmode="numeric"
                                    wire:model.blur="kembaliNominal"
                                    value="{{ $kembaliNominal }}"
                                    class="dsb-isian @error('kembaliNominal') is-galat @enderror">
                            </div>
                            {{-- Boleh kurang dari isinya. Kalau kurang, sisanya TETAP
                                 jadi titipan sebagai baris baru — bukan hangus. --}}
                            <div class="ob-ket">
                                <i class="bi bi-cash-coin"></i>
                                <span>Sisanya <strong>tetap jadi titipan</strong>.</span>
                            </div>
                            @error('kembaliNominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="sl-kb-cara">
                                Caranya <span class="dsb-wajib">*</span>
                            </label>
                            {{-- @selected DITULIS, sama alasannya dengan `value` di
                                 kolom isian di atas: Livewire tidak menandai pilihan
                                 sendiri di render pertama. Bawaannya memang 'transfer'
                                 dan itu pilihan PERTAMA, jadi cacatnya tidak terlihat
                                 sampai borangnya digambar ulang — misalnya sesudah
                                 validasi gagal — dan kotaknya kembali membaca "Transfer
                                 bank" untuk pengembalian yang sudah dipilih tunai.
                                 SelectCariOrchaTest yang menangkapnya. --}}
                            <select id="sl-kb-cara" wire:model.live="kembali.cara" class="dsb-isian">
                                <option value="transfer" @selected(($kembali['cara'] ?? '') === 'transfer')>Transfer bank</option>
                                <option value="tunai" @selected(($kembali['cara'] ?? '') === 'tunai')>Tunai, diserahkan langsung</option>
                            </select>
                            <div class="ob-ket">
                                <i class="bi bi-arrow-left-right"></i>
                                <span>Yang benar-benar dilakukan.</span>
                            </div>
                            @error('kembali.cara')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        {{-- Bintang wajibnya IKUT SYARATNYA, tidak berdiri terus.
                             Bintang pada medan yang sebenarnya boleh kosong membuat
                             orang berhenti memercayai bintangnya — lalu melewatkan
                             yang sungguh wajib. --}}
                        @if ($kembali['cara'] === 'transfer')
                            <div class="dsb-medan">
                                <label class="dsb-label" for="sl-kb-bank">
                                    Bank <span class="dsb-wajib">*</span>
                                </label>
                                <input id="sl-kb-bank" type="text" wire:model="kembali.bank"
                                    value="{{ $kembali['bank'] ?? '' }}"
                                    class="dsb-isian @error('kembali.bank') is-galat @enderror"
                                    placeholder="BCA">
                                @error('kembali.bank')<span class="dsb-galat">{{ $message }}</span>@enderror
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="sl-kb-rek">
                                    Nomor rekening <span class="dsb-wajib">*</span>
                                </label>
                                <input id="sl-kb-rek" type="text" inputmode="numeric"
                                    wire:model="kembali.nomor_rekening"
                                    value="{{ $kembali['nomor_rekening'] ?? '' }}"
                                    class="dsb-isian @error('kembali.nomor_rekening') is-galat @enderror"
                                    placeholder="1234567890">
                                @error('kembali.nomor_rekening')<span class="dsb-galat">{{ $message }}</span>@enderror
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="sl-kb-an">
                                    Atas nama <span class="dsb-wajib">*</span>
                                </label>
                                <input id="sl-kb-an" type="text" wire:model="kembali.atas_nama"
                                    value="{{ $kembali['atas_nama'] ?? '' }}"
                                    class="dsb-isian @error('kembali.atas_nama') is-galat @enderror"
                                    placeholder="Eva Rahmawati">
                                {{-- Rekening penerima sering bukan atas nama pemesannya
                                     — suami, anak, bendahara rombongan. Diisi awal dengan
                                     nama pemesan karena itu yang paling sering benar,
                                     dan yang berbeda tinggal diperbaiki. --}}
                                <div class="ob-ket">
                                    <i class="bi bi-person-badge"></i>
                                    <span>Sesuai buku tabungannya.</span>
                                </div>
                                @error('kembali.atas_nama')<span class="dsb-galat">{{ $message }}</span>@enderror
                            </div>
                        @endif

                        {{-- Lebarnya IKUT CARANYA, dan itu bukan kepintaran yang
                             dicari-cari — ia memperbaiki lubang yang berpindah.

                             Pada "Transfer bank" medannya ganjil: nominal, cara,
                             bank, nomor rekening, atas nama. Catatan selebar
                             penuh meninggalkan separuh baris kosong di sebelah
                             "Atas nama"; sebagai setengah lebar ia mengisi
                             persis lubang itu, dan barisnya jadi tiga rata.

                             Pada "Tunai" medannya genap — nominal dan cara saja.
                             Di situ catatan setengah lebar yang justru menyisakan
                             separuh baris kosong, jadi di situ ia selebar penuh.
                             Lubangnya satu, letaknya yang berpindah. --}}
                        {{-- @class, bukan @if di dalam atribut: bentuk @if
                             menyisakan spasi ganda di nilai class-nya
                             (`class="dsb-medan  is-penuh "`), dan penjaga yang
                             mencocokkan markah lalu harus menebak spasinya. --}}
                        <div @class(['dsb-medan', 'is-penuh' => $kembali['cara'] !== 'transfer']) data-medan="catatan">
                            <label class="dsb-label" for="sl-kb-catatan">Catatan</label>
                            <input id="sl-kb-catatan" type="text" wire:model="kembali.catatan"
                                value="{{ $kembali['catatan'] ?? '' }}"
                                class="dsb-isian @error('kembali.catatan') is-galat @enderror"
                                placeholder="Diminta lewat WhatsApp 27 Des, tidak jadi berangkat">
                            <div class="ob-ket">
                                <i class="bi bi-chat-left-text"></i>
                                <span>Dibaca saat ditanyakan lagi.</span>
                            </div>
                            @error('kembali.catatan')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>

                <div class="dsb-jendela-kaki">
                    <div class="ob-ket sl-kaki-ket">
                        <i class="bi bi-info-circle"></i>
                        <span>Catat SESUDAH uangnya ditransfer. Orcha tidak mengirim uang.</span>
                    </div>

                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupKembalikan" class="dsb-tombol is-lembut">
                            Batal
                        </button>

                        <button type="button" wire:click="kembalikan" wire:loading.attr="disabled"
                            wire:target="kembalikan" class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="kembalikan">
                                <i class="bi bi-check-lg"></i> Catat pengembalian
                            </span>
                            <span wire:loading wire:target="kembalikan">
                                <span class="dsb-putar is-kecil" role="status" aria-hidden="true"></span>Menyimpan…
                            </span>
                        </button>
                    </span>
                </div>
            </div>
        </div>
    @endif

    @if ($limpahId !== null)
        <div class="ts-modal-back" wire:click="tutupLimpahkan"></div>
        <div class="ts-modal">
            <div class="ts-modal-card dsb" role="dialog" aria-modal="true" aria-label="Limpahkan titipan"
                x-on:keydown.escape.window="$wire.tutupLimpahkan()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #7c3aed">
                        <i class="bi bi-arrow-left-right"></i>
                    </span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">
                            Limpahkan {{ $limpahBaris['nominal_teks'] ?? '' }}
                        </h5>
                        <span class="dsb-kartu-sub">
                            Titipan {{ $limpahBaris['nama'] ?: ($limpahBaris['whatsapp'] ?? '') }}
                            dari {{ $limpahBaris['asal_kode'] ?? '—' }}.
                        </span>
                    </span>

                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupLimpahkan"
                        title="Tutup" aria-label="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi">
                    <div class="sl-jendela-medan">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="sl-lp-nominal">
                                Yang dilimpahkan <span class="dsb-wajib">*</span>
                            </label>
                            <div class="orcha-rupiah">
                                {{-- `value` DITULIS, sama alasannya dengan borang
                                     pengembalian: Livewire tidak membubuhkan value sendiri
                                     di render pertama, jadi kolom yang nilainya sudah
                                     disiapkan di server tetap terbit KOSONG di layar. --}}
                                <input id="sl-lp-nominal" type="text" inputmode="numeric"
                                    wire:model.blur="limpahNominal"
                                    value="{{ $limpahNominal }}"
                                    class="dsb-isian @error('limpahNominal') is-galat @enderror">
                            </div>
                            {{-- Boleh kurang dari isinya. Kalau kurang, sisanya TETAP
                                 jadi titipan pemiliknya sebagai baris baru. --}}
                            <div class="ob-ket">
                                <i class="bi bi-cash-coin"></i>
                                <span>Sisanya <strong>tetap jadi titipan pemiliknya</strong>.</span>
                            </div>
                            @error('limpahNominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="sl-lp-nama">
                                Nama penerima <span class="dsb-wajib">*</span>
                            </label>
                            <input id="sl-lp-nama" type="text" wire:model="limpah.ke_nama"
                                value="{{ $limpah['ke_nama'] ?? '' }}"
                                class="dsb-isian @error('limpah.ke_nama') is-galat @enderror"
                                placeholder="Biwi">
                            {{-- Dibiarkan KOSONG saat panelnya dibuka, tidak ditebak dari
                                 mana pun. Ini satu-satunya medan yang tidak boleh ditebak:
                                 menebaknya berarti menebak kepada siapa uang orang pindah. --}}
                            <div class="ob-ket">
                                <i class="bi bi-person"></i>
                                <span>Yang akan memakai uangnya.</span>
                            </div>
                            @error('limpah.ke_nama')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="sl-lp-wa">
                                Nomor WhatsApp penerima <span class="dsb-wajib">*</span>
                            </label>
                            <input id="sl-lp-wa" type="text" inputmode="numeric"
                                wire:model="limpah.ke_whatsapp"
                                value="{{ $limpah['ke_whatsapp'] ?? '' }}"
                                class="dsb-isian @error('limpah.ke_whatsapp') is-galat @enderror"
                                placeholder="081299990000">
                            {{-- Nomor INILAH yang menentukan, bukan namanya: titipan dicari
                                 lewat nomor pemesan di pesanannya. Satu digit meleset berarti
                                 uangnya menempel pada orang yang tidak pernah dijanjikan
                                 apa-apa, dan penerima yang benar dianggap tidak punya
                                 titipan. --}}
                            <div class="ob-ket">
                                <i class="bi bi-whatsapp"></i>
                                <span>Harus <strong>sama persis</strong> dengan nomor di pesanannya.</span>
                            </div>
                            @error('limpah.ke_whatsapp')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        <div class="dsb-medan" data-medan="catatan">
                            <label class="dsb-label" for="sl-lp-catatan">Catatan</label>
                            <input id="sl-lp-catatan" type="text" wire:model="limpah.catatan"
                                value="{{ $limpah['catatan'] ?? '' }}"
                                class="dsb-isian @error('limpah.catatan') is-galat @enderror"
                                placeholder="Kakak-adik, diizinkan lewat WhatsApp 30 Des">
                            <div class="ob-ket">
                                <i class="bi bi-chat-left-text"></i>
                                <span>Dibaca saat ditanyakan lagi.</span>
                            </div>
                            @error('limpah.catatan')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>

                        {{-- Selebar penuh, dan letaknya PALING BAWAH — ia yang paling
                             besar dan yang paling lama dikerjakan admin. Kotak unggah
                             setengah lebar di tengah borang meninggalkan lubang di
                             sebelahnya pada setiap lebar layar. --}}
                        <div class="dsb-medan is-penuh">
                            <label class="dsb-label" for="sl-lp-bukti">
                                Bukti izin pemiliknya <span class="dsb-wajib">*</span>
                            </label>
                            <x-unggah
                                medan="limpahBukti"
                                :berkas="$limpahBukti"
                                buang="buangLimpahBukti"
                                terima=".jpg,.jpeg,.png,.webp,.pdf"
                                sebutan="berkas"
                                ajakan="Pilih bukti izin" />
                            {{-- INILAH pengamannya, bukan dialog konfirmasinya.

                                 Pertanyaan yang benar-benar datang setengah tahun kemudian
                                 bukan "nominalnya benar atau tidak", melainkan SIAPA yang
                                 mengizinkan — dan yang menjawabnya cuma berkas ini. --}}
                            <div class="ob-ket">
                                <i class="bi bi-shield-check"></i>
                                <span>
                                    Tangkapan percakapan atau surat izinnya. JPG, PNG, WEBP,
                                    atau PDF — paling besar 5 MB.
                                </span>
                            </div>
                            @error('limpahBukti')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>

                <div class="dsb-jendela-kaki">
                    {{-- Dua hal yang HARUS terbaca sebelum tombolnya ditekan, dan
                         keduanya menenangkan: tidak ada uang yang berpindah rekening,
                         dan ini masih bisa dibatalkan. Peringatan yang lebih menakutkan
                         daripada kenyataannya membuat orang berhenti memercayai
                         peringatan berikutnya. --}}
                    <div class="ob-ket sl-kaki-ket">
                        <i class="bi bi-info-circle"></i>
                        <span>
                            Tidak ada uang berpindah rekening. Bisa dibatalkan selama
                            penerimanya belum memakainya.
                        </span>
                    </div>

                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupLimpahkan" class="dsb-tombol is-lembut">
                            Batal
                        </button>

                        <button type="button" wire:click="limpahkan" wire:loading.attr="disabled"
                            wire:target="limpahkan,limpahBukti" class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="limpahkan,limpahBukti">
                                <i class="bi bi-check-lg"></i> Limpahkan
                            </span>
                            <span wire:loading wire:target="limpahkan,limpahBukti">
                                <span class="dsb-putar is-kecil" role="status" aria-hidden="true"></span>Menyimpan…
                            </span>
                        </button>
                    </span>
                </div>
            </div>
        </div>
    @endif

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
