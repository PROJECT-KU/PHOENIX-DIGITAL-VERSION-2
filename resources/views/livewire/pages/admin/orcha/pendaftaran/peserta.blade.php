@section('title')
Daftar Peserta || lemon
@stop

<div>
    {{-- Kerangka mengikuti Pesanan Toko & halaman detail pendaftaran (bahasa
         rupa dsb-*): satu kisi 12 kolom, kartu putih datar berkepala ikon,
         isian .dsb-isian. Tiga layar yang dikerjakan orang yang sama tidak
         perlu dipelajari tiga kali. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    {{-- Gaya khusus layar ini, ditulis INLINE: public/build di-gitignore, jadi
         berkas hasil build tidak pernah sampai ke server. --}}
    <style>
    /* ===== Dua blok dalam satu kartu =====
       Dua cara pengisian berbagi satu kartu melebar, bukan dua kartu menumpuk
       di kolom sempit: keduanya dipakai sekali di awal lalu ditinggalkan,
       sedangkan daftar namanya yang dikerjakan lama. */
    .ps-duo {
        display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
        gap: clamp(16px, 2.2vw, 30px);
    }
    .ps-blok { min-width: 0; display: flex; flex-direction: column; }
    .ps-blok + .ps-blok {
        border-left: 1px solid #f1f5f9; padding-left: clamp(16px, 2.2vw, 30px);
    }
    @media (max-width: 991.98px) {
        .ps-duo { grid-template-columns: minmax(0, 1fr); }
        .ps-blok + .ps-blok {
            border-left: 0; padding-left: 0;
            border-top: 1px solid #f1f5f9; padding-top: 18px;
        }
    }
    .ps-blok-judul {
        display: flex; align-items: center; gap: 7px; margin-bottom: 6px;
        font-size: .72rem; font-weight: 800; letter-spacing: .05em;
        text-transform: uppercase; color: #94a3b8;
    }
    .ps-blok-judul i.bi { color: #7c3aed; font-size: .88rem; line-height: 1; }
    .ps-blok-judul i.bi::before { display: block; line-height: 1; }
    .ps-blok-ket { color: var(--dsb-redup); font-size: .8rem; line-height: 1.6; margin: 0 0 11px; }
    .ps-blok-ket code {
        background: #f1f5f9; color: #6d28d9; padding: 1px 5px;
        border-radius: 5px; font-size: .78rem;
    }
    /* Kaki blok: satu bar bertint — keterangan di kiri, tombolnya di kanan.

       Bentuk yang sama dipakai di kaki kartu Peserta pada halaman detail.
       Sebelumnya tombolnya berdiri sendiri selebar isinya, dan sisa barisnya
       jadi petak putih selebar dua pertiga blok — yang persis dikeluhkan
       sebagai "ada space kosong".

       Kakinya TIDAK ditambat ke dasar blok (margin-top:auto). Sempat begitu,
       dan lubangnya cuma pindah ke tengah blok yang lebih pendek — lubang di
       tengah terbaca seperti ada yang gagal dimuat. Yang meratakan dasar
       kedua blok sekarang kotak tempelannya, yang memanjang mengikuti blok
       di sebelahnya: memanjangkan kotak isian tidak meninggalkan lubang
       apa pun, ia justru jadi lebih lapang untuk dua puluh nama. */
    .ps-blok .orcha-tempel { flex: 1 1 auto; }
    .ps-blok-kaki {
        margin-top: 12px; padding: 11px 13px;
        display: flex; flex-wrap: wrap; gap: 10px; align-items: center;
        border: 1px solid var(--dsb-tepi); border-radius: 13px; background: #f8fafc;
    }
    .ps-blok-kaki > .ps-blok-ket { flex: 1 1 190px; min-width: 0; margin: 0; }
    .ps-blok-kaki > .dsb-tombol { margin-left: auto; flex-shrink: 0; }

    /* ===== Kotak pilih berkas =====
       Bentuk bawaan <input type="file"> ("Choose File / no file selected")
       adalah satu-satunya benda di kartu ini yang tidak berbahasa dsb-*:
       tinggi dan tepinya ditentukan peramban, tulisannya bahasa Inggris, dan
       di Safari bentuknya lain lagi. Yang asli disembunyikan tapi TETAP ada
       dan tetap bisa difokus dari papan tunci — label inilah yang diklik. */
    .ps-unggah {
        position: relative; display: flex; align-items: center; gap: 12px;
        margin: 0; padding: 12px 13px; cursor: pointer;
        border: 1px dashed #cbd5e1; border-radius: 13px; background: #f8fafc;
        transition: border-color .15s ease, background .15s ease;
    }
    .ps-unggah:hover { border-color: #16a34a; background: #f0fdf4; }
    .ps-unggah:focus-within { border-color: #16a34a; box-shadow: 0 0 0 3px rgba(22, 163, 74, .14); }
    .ps-unggah-asli { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .ps-unggah-ikon {
        flex-shrink: 0; width: 38px; height: 38px; border-radius: 11px;
        display: grid; place-items: center;
        background: #dcfce7; color: #15803d; font-size: 1.05rem;
    }
    .ps-unggah-ikon i.bi::before { display: block; line-height: 1; }
    .ps-unggah-teks { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; gap: 1px; }
    .ps-unggah-teks strong { font-size: .86rem; color: var(--dsb-tinta); font-weight: 700; }
    .ps-unggah-teks > span { font-size: .76rem; color: var(--dsb-redup); line-height: 1.45; }
    /* Tombol pura-pura: yang membuka dialog tetap labelnya, jadi klik di atas
       tombol ini harus menembus ke label — bukan berhenti di tombolnya. */
    .ps-unggah > .dsb-tombol { flex-shrink: 0; pointer-events: none; }
    .ps-unggah-baca {
        display: flex; align-items: center; gap: 8px; margin-top: 9px;
        padding: 8px 11px; border-radius: 11px;
        background: #f0fdf4; border: 1px solid #bbf7d0;
        color: #15803d; font-size: .8rem;
    }
    @media (max-width: 479.98px) {
        .ps-unggah { flex-wrap: wrap; }
        .ps-unggah > .dsb-tombol { width: 100%; justify-content: center; }
    }
    @media (max-width: 575.98px) {
        .ps-blok-kaki > .dsb-tombol { margin-left: 0; width: 100%; justify-content: center; }
    }

    /* ===== Contoh isi berkas =====
       Bentuk berkasnya diperlihatkan, bukan cuma disebut — dan sekaligus
       mengisi kaki blok unggah yang kalau tidak jadi petak putih. */
    .ps-contoh {
        margin-top: 12px; border: 1px solid var(--dsb-tepi); border-radius: 11px;
        overflow: hidden; background: #fff;
    }
    .ps-contoh-judul {
        padding: 7px 11px; background: #f8fafc; border-bottom: 1px solid var(--dsb-tepi);
        font-size: .72rem; font-weight: 700; color: #94a3b8;
        letter-spacing: .04em; text-transform: uppercase;
    }
    .ps-contoh-baris {
        display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr) minmax(0, 1fr);
        gap: 8px; padding: 7px 11px; font-size: .78rem; color: var(--dsb-tinta);
    }
    .ps-contoh-baris + .ps-contoh-baris { border-top: 1px solid #f5f7fa; }
    .ps-contoh-baris > span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ps-contoh-baris.is-judul { background: #fbfcfe; color: #64748b; font-weight: 700; font-size: .72rem; }
    .ps-contoh-baris .is-kosong { color: #cbd5e1; }

    /* Di layar sempit contohnya jadi daftar berlabel, bukan tabel tiga kolom.

       Tiga kolom di 320px menyisakan 54px per kolom, dan nama kolomnya sendiri
       yang terpotong: "Menggantikan" butuh 83px (terukur scrollWidth 83 >
       clientWidth 54) sehingga terbaca "Menggantika…". Padahal justru nama
       kolom itulah seluruh gunanya contoh ini — tabel yang judulnya terpotong
       mengajarkan bentuk berkas yang salah. Labelnya pindah ke depan tiap
       nilai, dan baris judulnya tidak diperlukan lagi. */
    @media (max-width: 575.98px) {
        .ps-contoh-baris.is-judul { display: none; }
        .ps-contoh-baris { grid-template-columns: minmax(0, 1fr); gap: 3px; }
        .ps-contoh-baris > span {
            display: flex; gap: 8px; white-space: normal;
            overflow: visible; text-overflow: clip;
        }
        .ps-contoh-baris > span::before {
            content: attr(data-k) ':';
            flex: 0 0 5.6rem; color: #94a3b8; font-weight: 700;
            font-size: .7rem; letter-spacing: .03em; text-transform: uppercase;
        }
    }

    /* ===== Lencana di kepala ===== */
    .ps-lencana-kepala { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; margin-top: 7px; }

    /* ===== Kotak petunjuk =====
       Paragraf biasa, bukan baris lentur. .orcha-tenggat dipasang inline-flex
       ber-gap sehingga tiap potongan kalimat jadi benda terpisah yang
       dibungkus sendiri-sendiri; di layar sempit satu kata bisa berdiri
       sendirian satu baris dan kalimatnya tidak lagi terbaca sebagai kalimat. */
    .ps-petunjuk {
        display: flex; gap: 10px; padding: 12px 14px; border-radius: 13px;
        background: #fffbeb; border: 1px solid #fde68a; color: #92400e;
        font-size: .83rem; line-height: 1.6; margin: 0;
    }
    .ps-petunjuk strong { color: #78350f; }

    /* Catatan kaitan data kesehatan: dulu paragraf lepas tanpa bingkai, jadi
       ia terbaca sebagai sisa teks di bawah kotak kuning alih-alih sebagai
       peringatan kedua yang setara. Diberi bingkai netral supaya keduanya
       terbaca sebagai sepasang. */
    .ps-catatan {
        display: flex; align-items: center; padding: 12px 14px; border-radius: 13px;
        background: #f8fafc; border: 1px solid var(--dsb-tepi);
        color: var(--dsb-redup); font-size: .82rem; line-height: 1.6; margin: 0;
    }
    /* Kedua kotak penjelas setinggi yang tertinggi (itu yang membuat sepasang
       terbaca sebagai sepasang), dan kalimat yang lebih pendek ditaruh di
       TENGAH tinggi itu — bukan menumpuk di atas dan meninggalkan sepertiga
       kotak kosong di bawahnya. Pembungkus sendiri, karena ikonnya tetap harus
       menempel pada BARIS PERTAMA kalimatnya, bukan pada tengah kotaknya. */
    .ps-catatan-isi { display: flex; gap: 10px; }

    /* Dua kotak penjelas berdampingan di layar lebar.

       Ditumpuk, keduanya memakan tinggi dua kotak penuh sebelum satu nama
       pun terlihat — dan sisi kanan masing-masing kotak kosong karena
       kalimatnya tidak sepanjang itu. Di bawah 992px kembali menumpuk:
       dipaksa dua kolom, satu kalimat jadi delapan baris. */
    .ps-wejangan {
        display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
        gap: 12px; margin-bottom: 14px;
    }
    @media (max-width: 991.98px) {
        .ps-wejangan { grid-template-columns: minmax(0, 1fr); }
    }

    /* Ikon pembuka kalimat: ditambat ke ATAS kotaknya, bukan dibiarkan jadi
       anak lentur setinggi kotak — anak setinggi kotak menaruh glifnya di
       tengah tinggi, sehingga pada paragraf empat baris ikonnya mengapung di
       tengah-tengah kalimat, jauh dari kata pertama yang ditunjuknya. Cacat
       yang sama sudah diperbaiki dengan cara ini di kartu Peserta pada
       halaman detail. */
    .ps-petunjuk > i.bi,
    .ps-catatan-isi > i.bi {
        font-size: 1rem; line-height: 1.5; flex-shrink: 0;
        align-self: flex-start; margin-top: 1px;
    }
    .ps-catatan-isi > i.bi { color: #7c3aed; }

    /* ===== Penanda riwayat kesehatan: cip bulat, dan SELALU ada =====

       Dulu selnya DIBIARKAN KOSONG untuk baris yang datanya belum masuk, dan
       alat ukur menandainya `wadahKosong=2` di 390px: kotak 27x24 yang memakan
       tinggi tanpa isi apa pun. Lebih buruk dari sekadar lubang — sel kosong
       di kolom sempit tidak bisa dibedakan dari kolom yang salah dibaca, jadi
       yang melihatnya tidak tahu apakah artinya "belum masuk" atau "kolom ini
       bukan yang saya kira".

       Sekarang tiga keadaannya kelihatan: hati hijau = sudah masuk, hati
       kelabu = belum, titik = kursi yang belum ada namanya. Dicakup
       `.ps-peserta` supaya penanda di halaman detail tidak ikut berubah. */
    .ps-peserta .orcha-tanda-sehat,
    .ps-peserta .ps-tanda-belum {
        display: inline-grid; place-items: center;
        width: 21px; height: 21px; border-radius: 999px;
        font-size: .78rem; line-height: 1; cursor: help;
    }
    .ps-peserta .orcha-tanda-sehat { background: #dcfce7; color: #15803d; }
    .ps-peserta .ps-tanda-belum { background: #f1f5f9; color: #b6c2d2; }
    .ps-peserta .ps-tanda-belum i.bi::before { display: block; line-height: 1; }

    /* ===== Judul kolom daftar =====
       Ditulis sekali di atas, bukan mengandalkan teks bayangan di dalam
       isian: teks bayangan hilang begitu isiannya terisi, dan pada daftar dua
       puluh baris tidak ada lagi yang memberi tahu kolom mana yang mana. */
    /* Padding mendatarnya MENYAMAI .orcha-baris-peserta (.6rem). Dulu 2px, dan
       terukur: judul kolomnya mulai 8px di kiri kolom datanya — cukup untuk
       membuat "Titik jemput" tampak menaungi kolom nama di sebelahnya. */
    .ps-kepala-kolom { padding: 0 .6rem 7px; border-bottom: 1px solid #f1f5f9; margin-bottom: 4px; }
    .ps-kepala-kolom .orcha-label-kecil { margin: 0; }
    /* Tiap kolom daftar punya judulnya, termasuk yang sempit: nomor, penanda
       kesehatan, L/P, dan kolom tombol. Yang dibiarkan kosong tampil sebagai
       petak bolong di baris judul — dan kolom L/P yang tak berjudul membuat
       pilihan "L / P?" di bawahnya tidak jelas menanyakan apa. */
    .ps-kepala-kolom .orcha-label-kecil i.bi { font-size: .78rem; vertical-align: -1px; }

    /* ===== Kaki daftar =====
       Menempel di dasar layar saat daftarnya panjang: pada rombongan empat
       puluh orang, tombol simpan yang hanya ada di ujung bawah berarti
       menggulung seluruh daftar untuk menyimpan satu koreksi. */
    .ps-kaki {
        position: sticky; bottom: 0; z-index: 3;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 10px; margin: 16px -4px -4px; padding: 13px 15px;
        border-radius: 14px; background: #f8fafc; border: 1px solid var(--dsb-tepi);
    }
    .ps-kaki-hitung { color: var(--dsb-redup); font-size: .82rem; }
    .ps-kaki-hitung strong { color: var(--dsb-tinta); }
    .ps-kaki-aksi { display: flex; flex-wrap: wrap; gap: 8px; }
    @media (max-width: 575.98px) {
        .ps-kaki { flex-direction: column; align-items: stretch; }
        .ps-kaki-aksi > * { flex: 1 1 0; justify-content: center; }
    }

    /* Isian daftar memakai bentuk dasbor, bukan .form-control yang dipatok
       48px dengan tepi 2px oleh templateindex — pada daftar empat puluh baris
       selisih tinggi itu menjadi satu layar penuh. */
    .ps-peserta .dsb-isian { min-height: 36px; padding: 7px 11px; font-size: .84rem; }
    .ps-peserta textarea.dsb-isian { min-height: 152px; font-size: .84rem; }
    .ps-peserta .orcha-ganti-gabung .dsb-isian { flex: 1 1 auto; min-width: 0; }

    /* ===== Baris peserta: KARTU dulu, tabel kalau memang muat =====

       Kisi Bootstrap menahan semua kolom pada SATU baris betapa pun sempitnya
       tempatnya. Di HP kolom nama tersisa sekitar 30px — isinya terpotong jadi
       "He", "Ri", "Di", dan daftar yang tidak terbaca sama saja dengan tidak
       ada. Jadi bentuk BAWAANNYA kartu: nomor + penanda kesehatan + nama di
       baris pertama, titik jemput + tombolnya di baris kedua, tiap baris data
       berbingkai sendiri. Bentuk tabelnya menyusul di bawah, hanya kalau
       kolomnya benar-benar muat.

       Dulu batasnya @media lg (992px). Terukur di 768px waktu itu: kolom titik
       jemput tinggal 126px sedangkan "Terminal Giwangan" butuh 162px, jadi
       teks pilihannya terpotong — dan titik jemput yang terbaca separuh adalah
       titik jemput yang salah dipilih. */
    .ps-peserta .orcha-baris-peserta {
        border: 1px solid var(--dsb-tepi); border-radius: 13px;
        padding: 10px; margin-bottom: 9px;
    }
    /* Di mana barisnya PATAH ditentukan, bukan dibiarkan kebetulan.

       Lebar tiap medan ditulis sebagai persen dari barisnya dikurangi selanya,
       sehingga tiap baris terisi PENUH sampai ujung kanan:

           ragam biasa
               baris 1   nomor + penanda + nama ......................
               baris 2   titik jemput ....... L/P ....... tombol

           ragam pembagian bus & kamar
               baris 1   nomor + penanda + nama ......................
               baris 2   titik jemput (60%) ......... L/P (40%)
               baris 3   bus ....... kursi .. kamar ....... tombol

       Sebelum ini lebarnya datang dari kelas Bootstrap ber-breakpoint (col-4,
       col-lg-2, col-6) yang membaca lebar LAYAR, sementara bentuk kartunya
       dipilih menurut lebar KARTU. Di layar lebar dengan kartu sempit kedua
       ukuran itu bertengkar: kolomnya memakai lebar layar lebar, lalu patah di
       tempat yang tidak disengaja — kamar dan tombol terlempar sendirian ke
       baris kedua dengan 700px kosong di kanannya.

       min-width yang mengurus layar sempit: begitu dua medan tidak lagi muat
       berdampingan, yang kedua turun sendiri dan melar memenuhi barisnya. Jadi
       tidak ada satu pun titik lebar yang menyisakan baris separuh kosong, dan
       tidak perlu @container baru untuk tiap langkahnya. */
    .ps-peserta .orcha-baris-peserta > .ps-kol-nama,
    .ps-peserta .orcha-baris-peserta > .ps-kol-titik,
    .ps-peserta .orcha-baris-peserta > .ps-kol-lp,
    .ps-peserta .orcha-baris-peserta > .ps-kol-bus,
    .ps-peserta .orcha-baris-peserta > .ps-kol-kursi,
    .ps-peserta .orcha-baris-peserta > .ps-kol-kamar {
        width: auto;
        max-width: none;
    }

    /* Tombol baris boleh melar supaya saat kartunya terlalu sempit dan ia
       terpaksa turun sendiri, barisnya tetap terisi; isinya tetap rata kanan
       lewat .text-end. */
    .ps-peserta .orcha-baris-peserta > .ps-kol-aksi { flex: 1 1 5.4rem; }

    /* Lebar medan pada bentuk kartu — ragam BIASA.

       Ditulis di dalam @container, bukan sebagai aturan bebas: lebar terkecil
       (min-width) yang bocor ke bentuk tabel membuat sel lebih lebar daripada
       jalur kisinya, dan selnya saling menimpa. Terukur: kotak Bus 96px di
       jalur 76px menimpa kotak Kursi sejauh 12px.

       "+ 8px" pada tiap lebar terkecil itu padding mendatar bawaan .row > *
       (gutter g-2, 4px kiri + 4px kanan). Tanpa menambahkannya, lebar terkecil
       yang diminta terpakai oleh padding dan isinya tetap kurang 8px — terukur
       pada kotak L/P: butuh 121px, dapat 116px. */
    @container daftar-peserta (max-width: 819.98px) {
        .ps-peserta .orcha-baris-peserta:not(.is-bagi) > .ps-kol-nama {
            flex: 1 1 calc(100% - 4.6rem - 16px); min-width: calc(7rem + 8px);
        }
        .ps-peserta .orcha-baris-peserta:not(.is-bagi) > .ps-kol-titik {
            flex: 1 1 calc(60% - 3.3rem); min-width: calc(11.5rem + 8px);
        }
        .ps-peserta .orcha-baris-peserta:not(.is-bagi) > .ps-kol-lp {
            flex: 1 1 calc(40% - 3.3rem); min-width: calc(7.75rem + 8px);
        }
    }

    /* Lebar medan pada bentuk kartu — ragam PEMBAGIAN BUS & KAMAR.

       Tombolnya ikut di baris ketiga bersama bus/kursi/kamar, bukan turun
       sendirian: satu baris yang isinya cuma dua tombol kecil di pojok kanan
       meninggalkan selebar kartu dikurangi 86px kosong — lubang yang justru
       paling kentara karena ada di dalam bingkai. */
    @container daftar-peserta (max-width: 879.98px) {
        .ps-peserta .orcha-baris-peserta.is-bagi > .ps-kol-nama {
            flex: 1 1 calc(100% - 4.6rem - 16px); min-width: calc(7rem + 8px);
        }
        .ps-peserta .orcha-baris-peserta.is-bagi > .ps-kol-titik {
            flex: 1 1 calc(60% - 4px); min-width: calc(11.5rem + 8px);
        }
        .ps-peserta .orcha-baris-peserta.is-bagi > .ps-kol-lp {
            flex: 1 1 calc(40% - 4px); min-width: calc(7.75rem + 8px);
        }
        .ps-peserta .orcha-baris-peserta.is-bagi > .ps-kol-bus,
        .ps-peserta .orcha-baris-peserta.is-bagi > .ps-kol-kamar {
            flex: 1 1 calc(50% - 5rem - 12px); min-width: calc(6rem + 8px);
        }
        .ps-peserta .orcha-baris-peserta.is-bagi > .ps-kol-kursi {
            flex: 0 1 calc(4.5rem + 8px); min-width: calc(4.5rem + 8px);
        }
    }

    /* Lebar kolom sempit: ditulis di kelas, bukan di atribut style sebaris.

       Lebar sebaris mengalahkan selektor apa pun tanpa !important, sehingga
       kolom yang sudah punya TRACK-nya sendiri di kisi tetap dipaksa selebar
       angka lama — dan isinya berhenti di tengah petaknya. */
    .ps-peserta .ps-kol-no { width: 2.9rem; }
    .ps-peserta .ps-kol-hati { width: 1.7rem; }
    .ps-peserta .ps-kol-aksi { width: 5.4rem; }

    /* Baris judul hanya ada pada bentuk tabel: pada bentuk kartu, tiap medan
       sudah menyebut dirinya lewat teks bayangan, dan judul kolom yang tidak
       sejajar dengan apa pun justru membuat orang membaca kolom yang salah. */
    .ps-peserta .ps-kepala-kolom { display: none; }

    /* ===== Bentuk tabel: SATU kisi dipakai baris judul DAN baris datanya =====

       Cacat yang diperbaiki di sini: dengan "bagi bus & kamar" menyala, baris
       datanya memuat sembilan kolom sementara kisi 12-kolom Bootstrap sudah
       terpakai 11 kolom persen (titik 4 + L/P 2 + bus 2 + kursi 1 + kamar 2)
       DITAMBAH 10rem kolom tetap. Jumlahnya lewat dari 100%, jadi Kamar dan
       Aksi terlempar ke baris kedua — dan baris judulnya patah di tempat yang
       BERBEDA dari baris datanya, sehingga "Kamar" di judul berdiri di atas
       kotak nomor kursi. Sisa baris keduanya kosong selebar 700px.

       Persennya tidak bisa diselamatkan: 11 dari 12 kolom plus 10rem tidak
       menyisakan apa pun untuk kolom nama, berapa pun angkanya diatur ulang.
       Karena itu kisinya ditulis dalam rem + fr, dan baris judul memakai kelas
       YANG SAMA dengan baris datanya — bukan daftar kolom kembar yang harus
       diingat orang untuk diubah berdua.

       Ambangnya 880px LEBAR KARTU, dan angkanya diukur bukan dikira: kotak
       pilihan L/P butuh 121px untuk "Perempuan" dan titik jemput 184px untuk
       "Terminal Giwangan" (disalin ke luar layar dengan width:auto lalu
       diukur). Sembilan kolom karena itu butuh 864px — 496 tetap + 64 sela +
       304 lebar terkecil nama & titik — jadi di bawah 880 bentuk kartunya yang
       dipakai. */
    .ps-kisi-wadah { container-type: inline-size; container-name: daftar-peserta; }

    /* Bentuk tabel BIASA (tanpa pembagian bus & kamar): enam kolom.

       Ambangnya 820px lebar kartu — kolomnya butuh 628px, jadi angkanya bukan
       batas muat melainkan pilihan: di bawah itu daftarnya dipakai di tablet
       dan HP, dan di sana kartu lebih enak disentuh daripada tabel yang muat
       tapi sempit. */
    @container daftar-peserta (min-width: 820px) {
        .ps-peserta .ps-kisi:not(.is-bagi) {
            display: grid;
            align-items: center;
            gap: .5rem;
            margin-left: 0;
            margin-right: 0;
            grid-template-columns:
                2.9rem 1.7rem minmax(7.5rem, 1.4fr) minmax(11.5rem, 1.6fr) 7.75rem 5.4rem;
        }

        /* Anak kisi dilepas dari lebar & padding Bootstrap: .col-4 memasang
           width:33.33% yang di dalam petak kisi menyusutkan isinya jadi
           sepertiga petak, dan .row > * memasang padding mendatar yang
           menggandakan sela. */
        .ps-peserta .ps-kisi:not(.is-bagi) > * {
            width: auto;
            max-width: none;
            min-width: 0;
            padding-left: 0;
            padding-right: 0;
        }

        .ps-peserta .ps-kepala-kolom:not(.is-bagi) { display: grid; }

        /* Bentuk tabel: garis pemisah tipis, bukan bingkai per baris. */
        .ps-peserta .orcha-baris-peserta:not(.is-bagi) {
            border: 0;
            border-bottom: 1px solid #f1f5f9;
            border-radius: 12px;
            padding: .5rem .6rem;
            margin-bottom: 0;
        }

        .ps-peserta .orcha-baris-peserta:not(.is-bagi):last-of-type { border-bottom: 0; }
    }

    /* Bentuk tabel DENGAN pembagian bus & kamar: sembilan kolom.

       Ambangnya 880px, dan angkanya diukur bukan dikira: kotak pilihan L/P
       butuh 121px untuk "Perempuan" dan titik jemput 184px untuk "Terminal
       Giwangan" (disalin ke luar layar dengan width:auto lalu diukur).
       Sembilan kolom karena itu butuh 864px — 496 tetap + 64 sela + 304 lebar
       terkecil nama & titik. Di bawah itu bentuk kartunya yang dipakai, dan
       itu memang terjadi pada layar 1280px dengan bilah samping terbuka
       (kartunya 834px). Memaksakan tabel di situ berarti titik jemput yang
       terbaca separuh — dan titik jemput yang terbaca separuh adalah titik
       jemput yang salah dipilih. */
    @container daftar-peserta (min-width: 880px) {
        .ps-peserta .ps-kisi.is-bagi {
            display: grid;
            align-items: center;
            gap: .5rem;
            margin-left: 0;
            margin-right: 0;
            grid-template-columns:
                2.9rem 1.7rem minmax(7.5rem, 1.1fr) minmax(11.5rem, 1.3fr)
                7.75rem 4.75rem 3.75rem 4.75rem 5.4rem;
        }

        .ps-peserta .ps-kisi.is-bagi > * {
            width: auto;
            max-width: none;
            min-width: 0;
            padding-left: 0;
            padding-right: 0;
        }

        .ps-peserta .ps-kepala-kolom.is-bagi { display: grid; }

        .ps-peserta .orcha-baris-peserta.is-bagi {
            border: 0;
            border-bottom: 1px solid #f1f5f9;
            border-radius: 12px;
            padding: .5rem .6rem;
            margin-bottom: 0;
        }

        .ps-peserta .orcha-baris-peserta.is-bagi:last-of-type { border-bottom: 0; }
    }

    </style>

    @php
        $tercatat = (int) ($pendaftaran['jumlah_peserta'] ?? 0);
        $terisi = collect($barisPeserta)->filter(fn ($b) => trim($b['nama'] ?? '') !== '')->count();
        $lengkap = $tercatat > 0 && $terisi >= $tercatat;
    @endphp

    <div class="dsb ps-peserta">

        @if ($galat)
            <div class="alert alert-warning border-0 rounded-4">{{ $galat }}</div>
        @endif

        {{-- ============ KEPALA ============

             Kartu kepala yang lama menyisakan sepertiga lebar kosong di kanan
             judulnya. Di sini sisi kanan itu dipakai tindakannya, dan angka
             "berapa nama yang sudah terisi" naik ke lencana — itu pertanyaan
             pertama yang dibawa orang saat membuka halaman ini. --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Daftar Peserta</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-person-vcard me-1"></i>{{ $pendaftaran['nama'] ?? '' }}
                        · {{ $pendaftaran['paket']['nama'] ?? 'Paket menyusul' }}
                    </span>
                    <span class="d-block ps-lencana-kepala">
                        <span class="orcha-kode">{{ $pendaftaran['kode'] ?? '—' }}</span>
                        <span class="dsb-lencana {{ $lengkap ? 'is-hijau' : 'is-kuning' }}">
                            <i class="bi bi-people"></i>
                            {{ $terisi }} dari {{ $tercatat }} nama sudah diisi
                        </span>
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.pendaftaran.detail', $pendaftaranId) }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                    <i class="bi bi-arrow-left"></i><span>Kembali</span>
                </a>

                {{-- TIDAK ada tombol simpan kedua di sini.

                     Dulu ada, dengan alasan "pada rombongan empat puluh orang
                     admin tidak perlu menggulung untuk menyimpan satu koreksi".
                     Alasan itu sudah dijawab oleh hal lain: kaki daftarnya
                     position:sticky, jadi "Simpan daftar peserta" sudah
                     menempel di dasar layar sepanjang penggulungan. Yang
                     tersisa cuma dua tombol berwarna penuh yang terlihat
                     bersamaan — dan aturan proyek ini tegas, satu layar satu
                     tindakan utama, karena dua tombol penuh membuat keduanya
                     berhenti berarti. Ditanyakan pemilik proyek: "button simpan
                     kenapa ada 2?". --}}
            </div>
        </header>

        {{-- ============ ISI CEPAT ============ --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #16a34a"><i class="bi bi-lightning-charge"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Isi Banyak Nama Sekaligus</h2>
                            <span class="dsb-kartu-sub">Dua cara — pakai yang paling gampang buat Anda</span>
                        </span>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    <div class="ps-duo">
                        <div class="ps-blok">
                            <div class="ps-blok-judul"><i class="bi bi-clipboard-check"></i> Tempel dari Excel atau WhatsApp</div>
                            <p class="ps-blok-ket">
                                Satu nama per baris. Kalau ditulis dua kolom, kolom kedua
                                dianggap titik jemput. Nomor urut daftar WhatsApp dan baris
                                judul tidak ikut terbaca.
                                <br>
                                Mau <strong>mengganti peserta</strong>? Tulis
                                <code>Haha &gt; Wiam</code> — nama lama, panah, nama penggantinya.
                                Titik jemput penggantinya ditulis di kolom kedua seperti biasa:
                                <code>Haha &gt; Wiam, Klaten</code>. Dikosongkan berarti
                                penggantinya naik di titik yang sama.
                            </p>

                            <textarea class="dsb-isian orcha-tempel" rows="6" wire:model="tempelan"
                                placeholder="Budi Santoso&#10;Siti Rahmawati, Stasiun Tugu&#10;Haha &gt; Wiam, Klaten"></textarea>

                            <div class="ps-blok-kaki">
                                <span class="ps-blok-ket">
                                    Isinya diperiksa dulu di daftar bawah — belum tersimpan
                                    sampai Anda menekan <strong>Simpan</strong>.
                                </span>

                                <button type="button" class="dsb-tombol is-lembut" style="--ikon: #16a34a"
                                    wire:click="tempel">
                                    <i class="bi bi-plus-circle"></i><span>Ambil namanya</span>
                                </button>
                            </div>
                        </div>

                        <div class="ps-blok">
                            <div class="ps-blok-judul"><i class="bi bi-file-earmark-arrow-up"></i> Unggah berkas dari panitia</div>
                            <p class="ps-blok-ket">
                                Excel atau CSV, paling besar 2 MB. Baris judulnya diabaikan.
                                Kolom ketiga <strong>Menggantikan</strong> boleh diisi nama lama
                                bila baris itu menggantikan peserta — titik jemput penggantinya
                                tetap di kolom kedua, dan yang dikosongkan ikut titik lamanya.
                            </p>

                            <label class="ps-unggah">
                                <input type="file" class="ps-unggah-asli" wire:model="berkasPeserta"
                                    accept=".xlsx,.xls,.csv,.txt">
                                <span class="ps-unggah-ikon"><i class="bi bi-file-earmark-spreadsheet"></i></span>
                                {{-- Tanpa baris "Excel atau CSV, paling besar 2 MB": paragraf
                                     tepat di atasnya sudah mengatakannya kata demi kata. Diulang
                                     di dalam kotak selebar 145px, kalimatnya pecah tiga baris
                                     dan kotaknya jadi dua kali lebih tinggi tanpa memberi tahu
                                     apa pun yang baru. --}}
                                <span class="ps-unggah-teks">
                                    <strong>Pilih berkas dari komputer</strong>
                                </span>
                                <span class="dsb-tombol is-lembut is-mungil" style="--ikon: #16a34a">
                                    <i class="bi bi-folder2-open"></i><span>Cari berkas</span>
                                </span>
                            </label>

                            <div wire:loading wire:target="berkasPeserta" class="ps-unggah-baca">
                                <span class="dsb-putar is-kecil"></span>
                                <span>Membaca berkasnya…</span>
                            </div>
                            @error('berkasPeserta')
                                <div class="dsb-galat mt-2">{{ $message }}</div>
                            @enderror

                            {{-- Bentuk berkasnya diperlihatkan, bukan cuma disebut.

                                 Tiga kata "kolom pertama, kedua, ketiga" menuntut admin
                                 membayangkan sendiri tabelnya, dan yang salah membayangkan
                                 baru tahu setelah berkasnya ditolak. Contoh sebesar ini
                                 sekaligus mengisi kaki blok yang — karena blok di sebelahnya
                                 berisi kotak tempelan — kalau dibiarkan jadi petak putih
                                 setinggi tombolnya sendiri. --}}
                            <div class="ps-contoh">
                                <div class="ps-contoh-judul">Isi berkasnya kira-kira begini</div>
                                <div class="ps-contoh-baris is-judul">
                                    <span>Nama</span><span>Titik Jemput</span><span>Menggantikan</span>
                                </div>
                                {{-- data-k dipakai label di layar sempit (lihat @media di atas):
                                     nama kolomnya pindah ke depan nilainya alih-alih
                                     berdiri di baris judul yang tidak muat. --}}
                                <div class="ps-contoh-baris">
                                    <span data-k="Nama">Budi Santoso</span>
                                    <span data-k="Titik Jemput">Jogja</span>
                                    <span data-k="Menggantikan" class="is-kosong">—</span>
                                </div>
                                <div class="ps-contoh-baris">
                                    <span data-k="Nama">Wiam</span>
                                    <span data-k="Titik Jemput">Klaten</span>
                                    <span data-k="Menggantikan">Haha</span>
                                </div>
                            </div>

                            <div class="ps-blok-kaki">
                                {{-- Templat dibuat untuk pendaftaran ini: barisnya sebanyak
                                     peserta yang tercatat, dan kolom titik jemputnya sudah
                                     berisi pilihan milik paketnya. Panitia memilih alih-alih
                                     mengetik, sehingga ejaan yang kembali ke sistem sama
                                     dengan yang sudah ditentukan. --}}
                                <span class="ps-blok-ket">
                                    Nama biasa <strong>menambah</strong> daftar di bawah; nama yang
                                    menyatakan menggantikan seseorang <strong>menimpa</strong> barisnya.
                                </span>

                                <a href="{{ route('admin.orcha.pendaftaran.peserta.templat', $pendaftaranId) }}"
                                    class="dsb-tombol is-lembut" style="--ikon: #16a34a">
                                    <i class="bi bi-download"></i><span>Unduh contoh berkasnya</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ DAFTAR NAMA ============ --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-people-fill"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Nama Peserta</h2>
                            <span class="dsb-kartu-sub">Satu baris satu orang — nama dan titik jemputnya</span>
                        </span>
                    </div>

                    <div class="ps-kaki-aksi">
                        {{-- Sakelar pembagian bus & kamar.

                             Disembunyikan sampai diminta: untuk open trip berlima,
                             dua kolom yang selalu kosong hanya menyempitkan kolom
                             nama. Menyala sendiri bila pembagiannya sudah ada —
                             yang membuka rombongan yang sudah dibagi tidak boleh
                             melihat pembagiannya lenyap. --}}
                        <button type="button"
                            class="dsb-tombol {{ $bagiKelompok ? 'is-utama' : 'is-lembut' }}"
                            style="--ikon: #0284c7"
                            wire:click="$toggle('bagiKelompok')"
                            title="Tampilkan kolom pembagian bus dan kamar">
                            <i class="bi bi-bus-front"></i>
                            <span>{{ $bagiKelompok ? 'Sedang membagi bus & kamar' : 'Bagi bus & kamar' }}</span>
                        </button>

                        <button type="button" class="dsb-tombol is-lembut" style="--ikon: #16a34a"
                            wire:click="tambahBaris">
                            <i class="bi bi-plus-lg"></i><span>Tambah baris</span>
                        </button>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    {{-- Penggantian peserta dikerjakan DI SINI, dan itu tidak jelas dengan
                         sendirinya: admin hanya mengetik nama lain lalu menyimpan. Tanpa
                         kalimat ini, yang mencari tombol "ganti peserta" tidak akan
                         menemukan apa pun. --}}
                    <div class="ps-wejangan">
                    <p class="ps-petunjuk">
                        <i class="bi bi-arrow-left-right"></i>
                        <span>
                            <strong>Mau mengganti peserta?</strong> Tekan tombol
                            <i class="bi bi-arrow-left-right"></i> di baris orang yang berhalangan —
                            nama lamanya ditahan, dan nama pengganti diisi di kotak barunya sendiri.
                            Perubahannya dicatat beserta nama lama, dan surat pernyataannya bisa
                            diunduh dari halaman detail. Tidak ada biaya tambahan sepanjang jumlah
                            pesertanya tetap.
                        </span>
                    </p>

                    {{-- Peringatan yang harus dibaca SEBELUM mengetik: kaitan riwayat
                         kesehatan berdasarkan nama, jadi mengubah ejaan nama memutus
                         kaitannya. --}}
                    <p class="ps-catatan">
                        <span class="ps-catatan-isi">
                            <i class="bi bi-info-circle"></i>
                            <span>
                                Peserta yang data kesehatannya sudah masuk ditandai
                                <i class="bi bi-heart-pulse-fill orcha-tanda-sehat"></i>.
                                Mengubah ejaan namanya memutus kaitan dengan data itu — datanya tidak
                                hilang, tetapi tidak lagi dikenali sebagai miliknya.
                            </span>
                        </span>
                    </p>
                    </div>

                    {{-- Baris judul mengikuti kolom baris datanya PERSIS, termasuk
                         kolom yang cuma muncul saat pembagian bus & kamar dinyalakan.
                         Dua kolom sempit di depan dulu dibiarkan kosong dan kolom L/P
                         tidak berjudul sama sekali — jadi pilihan "L / P?" di bawahnya
                         tidak menyatakan sedang menanyakan apa. --}}
                    {{-- Pembungkus kisi: yang menentukan bentuk daftar ini LEBAR
                         KARTUNYA, bukan lebar layar.

                         Keduanya tidak sebanding di panel ini. Bilah samping lebar
                         300px baru muncul pada 1200px, jadi kartu di layar 1200px
                         (808px) justru LEBIH SEMPIT daripada kartu di layar 1100px
                         (1008px) — sebuah @media akan memberi bentuk tabel kepada
                         yang sempit dan bentuk kartu kepada yang lebar, persis
                         terbalik. --}}
                    <div class="ps-kisi-wadah">

                    <div class="row g-2 ps-kepala-kolom ps-kisi {{ $bagiKelompok ? 'is-bagi' : '' }}">
                        <div class="col-auto text-center ps-kol-no">
                            <span class="orcha-label-kecil" title="Nomor urut">No</span>
                        </div>
                        {{-- Judul kolom hati memakai cip yang sama dengan isinya, bukan
                             ikon telanjang. Kolomnya cuma selebar 1,7rem sehingga tidak
                             ada kata yang muat; ikon tanpa cip tidak punya teks maupun
                             latar, jadi alat ukur menandainya petak kosong 27x33 —
                             terukur, bukan dikira. Cipnya sekaligus memberi tahu bahwa
                             yang muncul di bawahnya memang berbentuk cip. --}}
                        <div class="col-auto text-center ps-kol-hati">
                            <span class="ps-tanda-belum" title="Kolom data riwayat kesehatan">
                                <i class="bi bi-heart-pulse"></i>
                            </span>
                        </div>
                        <div class="col ps-kol-nama"><span class="orcha-label-kecil">Nama peserta</span></div>
                        <div class="col-4 ps-kol-titik"><span class="orcha-label-kecil">Titik jemput</span></div>
                        <div class="col-12 col-lg-2 ps-kol-lp">
                            <span class="orcha-label-kecil" title="Dipakai membagi kamar">L / P</span>
                        </div>
                        @if ($bagiKelompok)
                            <div class="col-6 col-lg-2 ps-kol-bus"><span class="orcha-label-kecil">Bus</span></div>
                            <div class="col-6 col-lg-1 ps-kol-kursi"><span class="orcha-label-kecil">Kursi</span></div>
                            <div class="col-12 col-lg-2 ps-kol-kamar"><span class="orcha-label-kecil">Kamar</span></div>
                        @endif
                        <div class="col-auto text-end ps-kol-aksi">
                            <span class="orcha-label-kecil">Aksi</span>
                        </div>
                    </div>

                    @foreach ($barisPeserta as $urutan => $baris)
                        @php
                            $namaBaris = mb_strtolower(trim($baris['nama'] ?? ''));
                            $sudah = $namaBaris !== '' && in_array($namaBaris, $sudahIsi, true);
                        @endphp
                        <div class="row g-2 align-items-center orcha-baris-peserta ps-kisi {{ $bagiKelompok ? 'is-bagi' : '' }}"
                            wire:key="baris-peserta-{{ $urutan }}">
                            <div class="col-auto ps-kol-no">
                                <span class="orcha-nomor-peserta">{{ $urutan + 1 }}</span>
                            </div>

                            {{-- Penanda riwayat kesehatan: satu ikon hati di kolom sempit,
                                 bukan lencana bertulisan.

                                 Lencana bertulisan menuntut kolom selebar 6,6rem yang pada
                                 baris tanpa riwayat berubah jadi lubang di tengah daftar —
                                 rapi barisnya, tapi bolong tampilannya. Kolomnya tetap ada
                                 meski kosong supaya tiap baris setinggi yang lain. --}}
                            <div class="col-auto text-center ps-kol-hati">
                                @if ($sudah)
                                    <i class="bi bi-heart-pulse-fill orcha-tanda-sehat"
                                        title="Data kesehatannya sudah masuk. Mengubah ejaan namanya memutus kaitan itu."></i>
                                @elseif (filled($baris['nama'] ?? null))
                                    <span class="ps-tanda-belum" title="Data kesehatannya belum masuk.">
                                        <i class="bi bi-heart"></i>
                                    </span>
                                @else
                                    <span class="ps-tanda-belum" title="Kursi yang belum ada namanya.">&middot;</span>
                                @endif
                            </div>

                            {{-- value ditulis eksplisit: wire:model sendiri tidak menggambar
                                 nilainya di HTML dari server, dan baris hasil tempelan harus
                                 sudah terlihat sebelum admin menekan simpan — kalau tidak, ia
                                 menyimpan sesuatu yang belum sempat diperiksanya. --}}
                            <div class="col ps-kol-nama">
                                @if (filled($baris['gantikan'] ?? null))
                                    {{-- Nama lama ikut MASUK ke dalam kotaknya, mendahului
                                         panah: satu baris yang terbaca utuh sebagai
                                         "suparjiman → hafid".

                                         Ditaruh di baris terpisah di atas kotak, matanya harus
                                         melompat dua kali untuk merangkai satu kalimat — dan
                                         pada daftar dua puluh orang, lompatan itu berulang dua
                                         puluh kali. --}}
                                    <div class="orcha-ganti-gabung">
                                        <span class="orcha-ganti-lama">{{ $baris['gantikan'] }}</span>
                                        <i class="bi bi-arrow-right"></i>
                                        <input type="text" class="dsb-isian"
                                            wire:model="barisPeserta.{{ $urutan }}.nama"
                                            value="{{ $baris['nama'] ?? '' }}"
                                            placeholder="nama pengganti" autofocus>
                                    </div>
                                @else
                                    <input type="text" class="dsb-isian"
                                        wire:model="barisPeserta.{{ $urutan }}.nama"
                                        value="{{ $baris['nama'] ?? '' }}" placeholder="Nama peserta">
                                @endif
                            </div>

                            <div class="col-4 ps-kol-titik">
                                {{-- Dipilih, bukan diketik.

                                     Mengetik bebas menghasilkan ejaan berbeda-beda untuk tempat
                                     yang sama — "Klaten" dan "klaten" — dan daftar jemputan lalu
                                     mencetak dua kelompok bernama sama, lalu sopir berhenti dua
                                     kali di tempat yang satu. --}}
                                @php
                                    /* Kotaknya tampil selama baris ini sedang diganti — tidak
                                       menunggu titiknya benar-benar berpindah.

                                       Sempat dibuat muncul hanya saat titiknya beda, dan itu
                                       justru yang membingungkan: kolom nama berubah bentuk,
                                       kolom di sebelahnya tidak, dan admin tidak punya cara
                                       tahu apakah titik jemputnya ikut terbawa ke pengganti
                                       atau terlewat sama sekali. Sekarang kedua kolom selalu
                                       berubah bersama-sama. */
                                    $titikPindah = filled($baris['gantikan'] ?? null)
                                        && filled($baris['gantikan_titik'] ?? null);
                                @endphp

                                {{-- Titik lamanya ikut dicoret, sebentuk dengan nama penggantinya
                                     di kolom sebelah: satu baris, dua perubahan, dibaca dengan cara
                                     yang sama. --}}
                                @if ($titikPindah)
                                    <div class="orcha-ganti-gabung">
                                        <span class="orcha-ganti-lama">{{ $baris['gantikan_titik'] }}</span>
                                        <i class="bi bi-arrow-right"></i>
                                @endif

                                @if ($pilihanTitik !== [])
                                    <select class="dsb-isian"
                                        wire:model="barisPeserta.{{ $urutan }}.titik_jemput">
                                        <option value="" @selected((string) ($this->barisPeserta[$urutan]['titik_jemput'] ?? '') === '')>— belum dipilih —</option>
                                        @foreach ($pilihanTitik as $titik)
                                            {{-- Dicocokkan tanpa memedulikan besar-kecil huruf:
                                                 data lama menyimpan "klaten" sedangkan daftar
                                                 pilihannya "Klaten", dan perbandingan persis huruf
                                                 membuat titik yang sudah terisi tampil sebagai
                                                 "belum dipilih" — lalu ikut hilang saat disimpan. --}}
                                            <option value="{{ $titik }}"
                                                @selected(mb_strtolower(trim($baris['titik_jemput'] ?? '')) === mb_strtolower($titik))>
                                                {{ $titik }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    {{-- Paket ini belum menentukan titik jemput mana pun.
                                         Isian bebas dibiarkan supaya admin tidak terkunci
                                         tanpa satu pun pilihan. --}}
                                    <input type="text" class="dsb-isian"
                                        wire:model="barisPeserta.{{ $urutan }}.titik_jemput"
                                        value="{{ $baris['titik_jemput'] ?? '' }}"
                                        placeholder="Titik jemput belum ditentukan paket">
                                @endif

                                @if ($titikPindah)
                                    </div>
                                @endif
                            </div>

                            {{-- Jenis kelamin — SELALU tampil, bukan ikut sakelar
                                 "bagi bus & kamar".

                                 Pembagian kamar baru dikerjakan seminggu sebelum
                                 berangkat, tetapi medan ini harus sudah terisi jauh
                                 sebelum itu: pembagian otomatis tidak menebak jenis
                                 kelamin dari nama, dan rombongan yang baru diisi pada
                                 hari H berarti pembagiannya dikerjakan tangan juga.

                                 Terisi sendiri dari borang riwayat kesehatan bila
                                 pesertanya sudah mengisi. Yang tampil karenanya bukan
                                 kotak kosong yang harus diisi 120 kali, melainkan
                                 beberapa yang tersisa. --}}
                            <div class="col-12 col-lg-2 ps-kol-lp">
                                <select class="dsb-isian pst-kelamin"
                                    wire:model="barisPeserta.{{ $urutan }}.jenis_kelamin"
                                    title="Dipakai membagi kamar. Perempuan tidak pernah disatukan dengan laki-laki oleh pembagian otomatis.">
                                    <option value="" @selected(($baris['jenis_kelamin'] ?? '') === '')>L / P?</option>
                                    @foreach ($pilihanKelamin as $pilihan)
                                        <option value="{{ $pilihan }}"
                                            @selected(($baris['jenis_kelamin'] ?? '') === $pilihan)>
                                            {{ $pilihan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Bus, kursi, dan kamar, hanya saat pembagian dinyalakan.

                                 Untuk open trip berlima, dua kolom yang selalu kosong
                                 hanya menyempitkan kolom nama dan menambah benda yang
                                 harus diabaikan mata. Untuk study tour 120 orang,
                                 inilah yang dikerjakan seminggu sebelum berangkat. --}}
                            @if ($bagiKelompok)
                                <div class="col-6 col-lg-2 ps-kol-bus">
                                    <input type="text" class="dsb-isian"
                                        wire:model="barisPeserta.{{ $urutan }}.bus"
                                        value="{{ $baris['bus'] ?? '' }}"
                                        maxlength="60" placeholder="Bus">
                                </div>

                                {{-- Nomor kursi, terpisah dari nama busnya.

                                     Digabung jadi satu teks ("Bus 1 kursi 12"),
                                     keduanya tidak bisa dipakai lagi: yang satu
                                     dipakai memanggil kelompok di parkiran, yang
                                     lain menggambar petak tempat duduk. --}}
                                <div class="col-6 col-lg-1 ps-kol-kursi">
                                    <input type="text" inputmode="numeric" class="dsb-isian"
                                        wire:model="barisPeserta.{{ $urutan }}.kursi"
                                        value="{{ $baris['kursi'] ?? '' }}"
                                        maxlength="10" placeholder="Kursi">
                                </div>

                                <div class="col-12 col-lg-2 ps-kol-kamar">
                                    <input type="text" class="dsb-isian"
                                        wire:model="barisPeserta.{{ $urutan }}.kamar"
                                        value="{{ $baris['kamar'] ?? '' }}"
                                        maxlength="60" placeholder="Kamar">
                                </div>
                            @endif

                            <div class="col-auto text-end ps-kol-aksi">
                                @if (filled($baris['gantikan'] ?? null))
                                    <button type="button" class="orcha-hapus-baris orcha-tombol-batal"
                                        wire:click="batalGanti({{ $urutan }})"
                                        title="Batal mengganti, kembalikan nama lamanya">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                @elseif (filled($baris['nama'] ?? null))
                                    <button type="button" class="orcha-hapus-baris orcha-tombol-ganti"
                                        wire:click="mulaiGanti({{ $urutan }})"
                                        title="Peserta ini berhalangan, digantikan orang lain">
                                        <i class="bi bi-arrow-left-right"></i>
                                    </button>
                                @endif

                                <button type="button" class="orcha-hapus-baris"
                                    wire:click="hapusBaris({{ $urutan }})" title="Hapus baris ini">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach

                    </div>{{-- /.ps-kisi-wadah --}}

                    <div class="ps-kaki">
                        <span class="ps-kaki-hitung">
                            <strong>{{ $terisi }}</strong> nama sudah diisi dari
                            <strong>{{ $tercatat }}</strong> peserta yang tercatat
                        </span>

                        <div class="ps-kaki-aksi">
                            <a href="{{ route('admin.orcha.pendaftaran.detail', $pendaftaranId) }}"
                                wire:navigate class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                <i class="bi bi-x-lg"></i><span>Batal</span>
                            </a>
                            <button type="button" class="dsb-tombol is-utama" wire:click="simpan"
                                wire:loading.attr="disabled" wire:target="simpan">
                                <span wire:loading.remove wire:target="simpan" class="orcha-ikon-teks">
                                    <i class="bi bi-check-lg"></i> Simpan daftar peserta
                                </span>
                                <span wire:loading wire:target="simpan" class="orcha-ikon-teks">
                                    <span class="dsb-putar is-kecil"></span> Menyimpan…
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
