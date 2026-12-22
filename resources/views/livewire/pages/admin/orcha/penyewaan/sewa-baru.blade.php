@section('title')
Catat Sewa Kendaraan || lemon
@stop

<div class="page-heading">
    {{-- Bahasa rupa dsb-* milik dasbor lemon — patokan yang sama dengan
         Detail Sewa dan lembar Serah Terima.

         Layar ini sebelumnya kartu Bootstrap polos, dan bedanya terbaca
         berdampingan: kartu tanpa kepala berikon, isian 38px di sebelah
         isian 40px, dan tombol yang bentuknya bukan bentuk tombol di layar
         yang dibuka sesudahnya. Admin yang berpindah dari daftar ke sini
         lalu ke detail melewati tiga rupa untuk satu pekerjaan.

         Kelas orcha-* disisakan untuk yang memang khas Orcha: pita alasan
         berwarna, kode pesanan. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    <style>
        /* Inline, bukan lewat Vite: public/build di-gitignore, jadi berkas
           hasil bangunan tidak pernah sampai ke server. */

        .sw-baru .dsb-label { margin-bottom: .35rem; }

        /* Keterangan di bawah isian, sebentuk dengan .sw-bantu di Detail
           Sewa dan lembar Serah Terima. */
        .sw-baru .sw-bantu {
            margin-top: 5px; font-size: .76rem; line-height: 1.5; color: var(--dsb-redup);
        }
        .sw-baru .sw-bantu.is-ingat { color: #92400e; }

        /* Pemisah antar-kelompok di dalam satu kartu: garis rambut, bukan
           <hr> Bootstrap yang membawa marginnya sendiri. */
        .sw-baru .sw-pisah {
            margin: 22px 0 18px; border: 0; border-top: 1px solid var(--dsb-tepi);
        }
        .sw-baru .sw-kelompok {
            margin: 0 0 14px; font-size: .78rem; font-weight: 800;
            letter-spacing: .06em; text-transform: uppercase; color: var(--dsb-redup);
        }

        /* Bilah Sopir + pilihan perjalanan.

           Yang menentukan di sini flex-nya: medan Sopir memakan SISA lebar
           (flex: 1 1 16rem) dan pilihannya menyusut ke isinya
           (flex: 0 0 auto), jadi tidak ada lebar kartu yang menyisakan
           lubang di kanan. min-width:0 wajib — tanpa itu kotak pilih di
           dalam anak flex menolak menyusut dan bilahnya melebar keluar
           kartu.

           align-items: flex-end supaya kotak pilihnya mendarat sebaris
           dengan kotak Sopir, bukan dengan labelnya. */
        .sw-baru .sw-bilah-sopir {
            display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px;
        }
        .sw-baru .sw-medan-sopir { flex: 1 1 16rem; min-width: 0; }

        /* Kotak centang: bawaan Bootstrap 16px, terlalu kecil untuk disentuh
           dan tidak sejajar dengan isian 40px di sebelahnya. Bentuknya
           sengaja sama persis dengan .sw-pilih di borang ubah pesanan. */
        .sw-baru .sw-pilih {
            flex: 0 0 auto;
            display: inline-flex; align-items: center; gap: 9px; margin: 0;
            min-height: 40px; padding: 9px 12px;
            border: 1px solid var(--dsb-tepi, #e6eaf1); border-radius: 10px; background: #fff;
            font-size: .86rem; font-weight: 600; color: var(--dsb-tinta); cursor: pointer;
        }
        .sw-baru .sw-pilih input {
            width: 17px; height: 17px; flex-shrink: 0; accent-color: #7c3aed; cursor: pointer;
        }

        /* Tanda terpilih yang tidak menunggu putaran ke server. Peramban
           tanpa :has() cuma kehilangan tint-nya — centangnya sendiri tetap
           tergambar, jadi tidak ada keadaan yang hilang. */
        .sw-baru .sw-pilih:has(input:checked) {
            border-color: #ddd6fe; background: #faf8ff; color: #5b21b6;
        }

        /* Catatan MEMANJANG mengisi sisa tinggi kartu Penyewa.

           Kartu Penyewa lebih pendek daripada Unit & Jadwal di sebelahnya,
           dan .dsb-rak merentangkannya setinggi tetangga itu — jadi sisanya
           jatuh sebagai petak putih di dalam tepinya sendiri, terukur 84px di
           1280 dan 103px di 1440, tepat di bawah kotak Catatan. Petak putih di
           DALAM garis kartu terbaca sebagai isi yang hilang; ruang kosong di
           luar kartu tidak.

           Sempat ditutup dengan align-items: start — kartunya berhenti
           direntangkan, lubangnya pindah ke LUAR kartu. Pemilik proyek minta
           bentuk yang lain: kedua kartu tetap sama tinggi dan ruang sisanya
           diberikan kepada Catatan, satu-satunya medan yang memang lebih enak
           kalau lebih besar. Jadi kotaknya yang tumbuh, bukan kartunya yang
           menyusut.

           Catatannya karena itu DI LUAR .row g-3: di dalam kisi berbungkus,
           memberi flex pada satu kolom akan ikut merenggangkan kolom lain
           pada baris yang sama. margin-top 1rem menyamai jarak g-3.

           Catatan untuk yang mengukurnya nanti: lubang semacam ini TIDAK
           terlihat oleh tujuh angka maupun periksa-lubang.js — ia mengukur
           lebar. Pakai tests/browser/periksa-lubang-tegak.js. */
        .sw-baru .sw-catatan {
            margin-top: 1rem; flex: 1 1 auto;
            display: flex; flex-direction: column; min-height: 0;
        }
        .sw-baru .sw-catatan textarea.dsb-isian {
            flex: 1 1 auto; min-height: 5.75rem; resize: vertical;
        }

        /* Lama sewa: satuannya menempel di dalam isian, tombol naik-turun
           bawaan disembunyikan supaya tidak bertumpuk dengan tulisannya. */
        .sw-baru .sw-lama { position: relative; }
        .sw-baru .sw-lama .dsb-isian {
            padding-right: 4.6rem;
            -moz-appearance: textfield; appearance: textfield;
        }
        .sw-baru .sw-lama .dsb-isian::-webkit-outer-spin-button,
        .sw-baru .sw-lama .dsb-isian::-webkit-inner-spin-button {
            -webkit-appearance: none; margin: 0;
        }
        .sw-baru .sw-lama-satuan {
            position: absolute; top: 0; right: 12px; bottom: 0;
            display: flex; align-items: center; pointer-events: none;
            font-size: .82rem; font-weight: 700; color: var(--dsb-redup);
        }

        /* Dua angka di kartu "Penyewaan tercatat". */
        .sw-baru .sw-tuntas-angka {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 10px;
            margin-top: 16px;
        }
        .sw-baru .sw-tuntas-pos {
            flex: 1 1 11rem; min-width: 0;
            padding: 10px 14px; border: 1px solid var(--dsb-tepi); border-radius: 12px;
            background: #fcfdff; text-align: left;
        }
        .sw-baru .sw-tuntas-pos-label {
            display: block; font-size: .7rem; font-weight: 800;
            letter-spacing: .06em; text-transform: uppercase; color: var(--dsb-redup);
        }
        .sw-baru .sw-tuntas-pos-nilai {
            display: block; margin-top: 2px; font-size: .98rem; font-weight: 800;
            font-variant-numeric: tabular-nums;
        }

        /* ===== Panel perkiraan biaya =====

           Bentuknya mengikuti panel yang sama di borang publik: rincian baris
           demi baris di kiri, total yang menonjol di kanan. Angka tunggal
           tanpa perincian membuat admin ditanya "kok segitu" dan tidak punya
           jawabannya — di borang publik pertanyaan itu datang lewat WhatsApp,
           di sini lewat telepon yang sedang berlangsung.

           Dua anak yang SAMA-SAMA tumbuh: tanpa itu kartu selebar 1440
           menyisakan lubang di kanan rinciannya. */
        .sw-baru .sw-hitung {
            display: flex; flex-wrap: wrap; align-items: stretch; gap: 16px;
        }
        .sw-baru .sw-rincian { flex: 1 1 22rem; min-width: 0; margin: 0; }
        .sw-baru .sw-rincian-baris {
            display: flex; align-items: baseline; justify-content: space-between; gap: 12px;
            padding: 9px 0; border-bottom: 1px dashed var(--dsb-tepi, #e6eaf1);
        }
        .sw-baru .sw-rincian-baris:last-child { border-bottom: 0; }
        .sw-baru .sw-rincian-label { min-width: 0; font-size: .86rem; font-weight: 600; }
        .sw-baru .sw-rincian-ket {
            display: block; margin-top: 2px;
            font-size: .74rem; font-weight: 500; color: var(--dsb-redup);
            font-variant-numeric: tabular-nums;
        }
        .sw-baru .sw-rincian-angka {
            flex: 0 0 auto; font-size: .9rem; font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .sw-baru .sw-total {
            flex: 1 1 15rem; min-width: 0;
            display: flex; flex-direction: column; justify-content: center;
            padding: 16px 18px; border-radius: 14px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed); color: #fff;
        }
        .sw-baru .sw-total-label {
            font-size: .72rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase;
            color: #ddd6fe;
        }
        .sw-baru .sw-total-angka {
            margin-top: 4px; font-size: 1.6rem; font-weight: 800; line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }
        .sw-baru .sw-total-ket { margin: 6px 0 0; font-size: .78rem; color: #e9e5ff; }

        /* Tenggat kembali: keterlambatan didenda, jadi jamnya disebut sejak
           sebelum pesanannya tercatat — bukan dicari lagi di detail. */
        .sw-baru .sw-tenggat {
            display: flex; align-items: flex-start; gap: 8px;
            margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--dsb-tepi);
            font-size: .82rem; color: var(--dsb-redup);
        }
        /* Kalimatnya yang membungkus ke baris berikutnya, BUKAN dirinya sendiri.
           Tanpa min-width: 0 lebar terkecilnya adalah tanggal utuh, dan di 390px
           ia tidak muat di sebelah ikon — jadi ia pindah baris dan meninggalkan
           ikon jam sendirian di baris atas, terbaca sebagai butir yang hilang
           isinya. Terlihat di tangkapan 390px; tujuh angka tidak melihatnya. */
        .sw-baru .sw-tenggat span { flex: 1 1 auto; min-width: 0; }
        .sw-baru .sw-tenggat i { line-height: 1.5; }
        .sw-baru .sw-tenggat b { color: var(--dsb-tinta); font-variant-numeric: tabular-nums; }

        .sw-baru .sw-ingat-perkiraan {
            margin: 12px 0 0; font-size: .76rem; line-height: 1.6; color: var(--dsb-redup);
        }

        /* Panel berhasil: satu kolom di tengah, lebarnya dibatasi supaya
           kalimatnya tidak terbentang selebar layar 1920. */
        .sw-baru .sw-tuntas { max-width: 34rem; margin: 0 auto; text-align: center; }
        /* Centang dalam lingkaran bertint, sama seperti lencana ikon lain di
           lemon — bukan ikon telanjang.

           Bukan kerapian saja: tanpa latar, kotaknya 544×40 yang tidak memuat
           teks, gambar, latar, maupun garis, dan periksa-rapi.js menghitungnya
           sebagai wadahKosong — ikon font digambar lewat ::before, yang tidak
           terlihat oleh alat ukur mana pun. Diameter tetap juga menghentikan
           kotaknya melebar selebar kartu untuk isi selebar satu ikon. */
        .sw-baru .sw-tuntas-ikon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 56px; height: 56px; border-radius: 50%;
            background: #dcfce7; color: #15803d; font-size: 1.75rem; line-height: 1;
        }
        .sw-baru .sw-tuntas-judul { margin: 12px 0 4px; font-size: 1.05rem; font-weight: 800; }
        .sw-baru .sw-tuntas-ket { margin: 0; font-size: .88rem; color: var(--dsb-redup); }
        .sw-baru .sw-tuntas-aksi {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-top: 18px;
        }

        /* ===== Bantu bayar =====

           Rata KIRI walau kartunya rata tengah. Yang di atas satu kalimat
           kabar baik; yang di sini isian dan nomor rekening yang dibacakan
           digit per digit lewat telepon — teks rata tengah membuat mata
           kehilangan tepi kiri tiap pindah baris, dan di nomor rekening
           kehilangan tempat berhenti berarti mengulang dari awal. */
        .sw-baru .sw-bantu {
            margin-top: 22px; padding-top: 18px;
            border-top: 1px solid var(--dsb-tepi); text-align: left;
        }
        .sw-baru .sw-bantu-kepala { display: flex; gap: 10px; align-items: flex-start; }
        .sw-baru .sw-bantu-judul { margin: 0; font-size: .95rem; font-weight: 800; }
        .sw-baru .sw-bantu-sub { font-size: .8rem; color: var(--dsb-redup); }

        /* ===== Yang ditagih: pemilih + angkanya, sebaris di meja =====

           Angkanya dipasang BERSAMA pemilihnya, bukan di bawahnya. Admin
           sedang membacakannya lewat telepon sambil mengubah pilihan, dan
           angka yang pindah tempat tiap kali pilihannya berubah membuatnya
           berhenti di tengah kalimat untuk mencarinya lagi. */
        .sw-baru .sw-ditagih {
            display: grid; gap: 12px 16px; margin-top: 14px;
        }
        /*
         | Kolom kanan DIPATOK lebarnya, tidak `auto`.
         |
         | Dengan `auto` lebarnya mengikuti isi kartunya, dan isi itu berubah
         | tiap pilihan diganti — terukur di 1280: kotak pilihnya sendiri ikut
         | bergoyang 470 → 542 → 479 px antara "Uang muka", "Sebagian", dan
         | "Cicilan". Admin sedang membacakan angkanya lewat telepon sambil
         | mengganti pilihan, dan kotak yang berpindah lebar tiap kali membuat
         | matanya kehilangan tempat.
         |
         | align-items: stretch (bawaan) — kartu kanan setinggi kolom kirinya,
         | jadi tidak ada sisa ruang menganga di bawahnya.
         */
        @media (min-width: 768px) {
            .sw-baru .sw-ditagih { grid-template-columns: minmax(0, 1fr) 17rem; }
        }
        .sw-baru .sw-ditagih-medan {
            display: flex; flex-direction: column; gap: 7px; min-width: 0;
        }
        .sw-baru .sw-ditagih-angka {
            display: flex; flex-direction: column; justify-content: center; gap: 5px;
            padding: 12px 16px; border-radius: 12px;
            border: 1px solid #bae6fd; background: #f0f9ff; min-width: 0;
        }
        .sw-baru .sw-ditagih-label {
            display: flex; align-items: center; gap: 4px;
            font-size: .72rem; font-weight: 800;
            letter-spacing: .05em; text-transform: uppercase; color: #075985;
        }
        /* tabular-nums: angkanya berubah tiap pilihan diganti, dan digit
           yang lebarnya berbeda membuat seluruh kotak bergoyang. */
        .sw-baru .sw-ditagih-angka b {
            font-size: 1.05rem; font-weight: 800; font-variant-numeric: tabular-nums;
            line-height: 1.25;
        }
        .sw-baru .sw-ditagih-angka small { font-size: .76rem; color: #0c4a6e; }
        .sw-baru .sw-ditagih-angka .orcha-rupiah { margin-top: 1px; }
        .sw-baru .sw-ditagih-angka .dsb-isian { min-height: 38px; background: #fff; }
        /*
         | Keterangan mengambil SELURUH lebar, di bawah kedua kolom.
         |
         | Sebelumnya ia tinggal di dalam kolom kiri, sehingga kolom itu lebih
         | tinggi daripada tetangganya dan kartu nominal tidak pernah bisa
         | sejajar dengan kotak pilihnya. Di bawah keduanya, tinggi kedua
         | kolom sama dan kalimatnya punya lebar penuh untuk dibaca.
         */
        .sw-baru .sw-ditagih-ket {
            grid-column: 1 / -1; margin: 0;
            font-size: .8rem; line-height: 1.5; color: var(--dsb-redup);
        }
        .sw-baru .sw-ditagih-ket + .sw-ditagih-ket { margin-top: -6px; }

        /* ===== Rencana cicilan ===== */
        .sw-baru .sw-cicilan {
            margin-top: 14px; padding: 14px; border-radius: 12px;
            border: 1px solid var(--dsb-tepi); background: #fbfdff;
        }
        .sw-baru .sw-cicilan-kepala { display: grid; gap: 2px; font-size: .84rem; }
        .sw-baru .sw-cicilan-kepala span { font-size: .8rem; color: var(--dsb-redup); }
        .sw-baru .sw-cicilan-pilih {
            display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px;
        }
        .sw-baru .sw-cicilan-opsi {
            display: grid; gap: 2px; padding: 8px 14px; cursor: pointer;
            border: 1px solid var(--dsb-tepi); border-radius: 10px; background: #fff;
            color: inherit; text-align: left;
        }
        .sw-baru .sw-cicilan-opsi:hover { border-color: #cbd5e1; }
        .sw-baru .sw-cicilan-opsi.is-pilih { border-color: #bae6fd; background: #f0f9ff; }
        .sw-baru .sw-cicilan-opsi b { font-size: .95rem; font-weight: 800; }
        .sw-baru .sw-cicilan-opsi small { font-size: .74rem; color: var(--dsb-redup); }

        /* Jadwalnya daftar bernomor, dan nomornya DISEMBUNYIKAN: tiap baris
           sudah menyebut namanya sendiri ("Uang muka", "Cicilan ke-2"), dan
           nomor di depannya membuat "1. Uang muka" terbaca seperti cicilan
           pertama dari sekian — padahal uang muka bukan cicilan. */
        .sw-baru .sw-cicilan-jadwal {
            list-style: none; margin: 12px 0 0; padding: 0;
            display: grid; gap: 6px;
        }
        .sw-baru .sw-cicilan-jadwal li {
            display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 10px;
            padding: 8px 12px; border-radius: 10px; background: #fff;
            border: 1px solid var(--dsb-tepi); font-size: .82rem;
        }
        .sw-baru .sw-cicilan-jadwal li span { flex: 1 1 8rem; min-width: 0; }
        .sw-baru .sw-cicilan-jadwal li b {
            font-weight: 800; font-variant-numeric: tabular-nums;
        }
        .sw-baru .sw-cicilan-jadwal li small {
            flex: 0 0 auto; font-size: .76rem; color: var(--dsb-redup);
        }

        /* Dua jalur berdampingan di meja, bertumpuk di ponsel. Keduanya
           setara — tidak ada yang "benar": yang menanyakan rekening dan yang
           mau membayar saat itu juga sama-sama sering. */
        .sw-baru .sw-bantu-pil {
            display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px;
        }
        .sw-baru .sw-bantu-cara {
            flex: 1 1 15rem; min-width: 0;
            display: flex; gap: 10px; align-items: flex-start; text-align: left;
            padding: 12px 14px; border: 1px solid var(--dsb-tepi); border-radius: 12px;
            background: #fff; color: inherit; cursor: pointer;
        }
        .sw-baru .sw-bantu-cara:hover { border-color: #cbd5e1; }
        .sw-baru .sw-bantu-cara.is-pilih { border-color: #bae6fd; background: #f0f9ff; }
        /* Ikon SEJAJAR dengan baris pertama judulnya, bukan dengan seluruh
           blok dua baris.

           Ikonnya lebih besar daripada judulnya, jadi kotak barisnya sendiri
           lebih tinggi — dan karena kedua kotak dimulai dari atas yang sama
           (align-items: flex-start), pusat gambar ikon jatuh lebih RENDAH
           daripada pusat judulnya. Terukur 2,7px, dan terlihat: ikonnya
           seperti melayang di antara judul dan keterangannya.

           Caranya: kotak ikonnya setinggi SATU baris judul, isinya ditengahkan
           di dalam kotak itu. Dua pusat yang dihitung dari tinggi yang sama
           tidak bisa berselisih. Karena itu line-height judulnya ditulis
           EKSPLISIT — kalau diwariskan, angka yang dipakai di sini menebak. */
        .sw-baru .sw-bantu-cara i {
            flex: 0 0 auto; display: flex; align-items: center;
            height: calc(.88rem * 1.5);
            font-size: 1.1rem; color: #0284c7;
        }
        .sw-baru .sw-bantu-cara b { display: block; font-size: .88rem; line-height: 1.5; }

        /* Aturan yang SAMA untuk ikon pita peringatan, dan bukan kebetulan ia
           butuh: pita juga rata-atas, ikonnya juga lebih besar daripada baris
           pertamanya. Terukur 3,3px terlalu tinggi, dan ditemukan oleh
           tests/browser/periksa-ikon-sejajar.js — bukan oleh mata, bukan oleh
           tujuh angka. Tingginya dari .orcha-alasan: font-size .84rem,
           line-height 1.5. */
        .sw-baru .orcha-alasan.d-flex > i {
            flex: 0 0 auto; display: flex; align-items: center;
            height: calc(.84rem * 1.5);
        }
        .sw-baru .sw-bantu-cara small { display: block; font-size: .78rem; color: var(--dsb-redup); }

        /* ===== Jalur DOKU: kotak channel + keterangannya, BERDAMPINGAN.

           Bentuk pertamanya satu kotak pilihan selebar separuh panel dengan
           kolom kedua grid yang TIDAK PERNAH diisi — terukur 409px putih di
           kanan kotaknya pada 1280, dan 561px di kanan tombolnya, di panel
           setinggi 173px yang separuh kanannya kosong dari atas sampai bawah.

           Dibentuk ulang mengikuti jalur transfer di atasnya, bukan dikarang
           sendiri: kiri medan yang ditanyakan, kanan kalimat yang harus
           terbaca sebelum tautannya dikirim beserta tombolnya. Dua jalur yang
           dipilih dari dua tombol bersebelahan sebaiknya juga berakhir pada
           bentuk yang sama.

           23rem, bukan 19rem seperti slip rekening: isinya kotak pilihan, dan
           nama channel terpanjang ("QRIS (semua e-wallet & m-banking)") harus
           terbaca utuh. Kotak yang memotong nama channel membuat admin
           menjanjikan yang salah. */
        .sw-baru .sw-bantu-panel {
            margin-top: 14px; padding: 14px; border: 1px solid var(--dsb-tepi);
            border-radius: 12px; background: var(--dsb-latar, #fbfdff);
            display: grid; gap: 14px; align-items: start;
        }
        /* 992px, BUKAN 768px seperti jalur transfer.

           Dua kolomnya sudah dicoba mulai 768: di situ sisa untuk kolom kanan
           tinggal 231px sementara tombol "Buatkan halaman bayarnya" butuh
           244px — terukur meluber 12px melewati tepi dalam panel. Jalur
           transfer tidak kena karena kolom kirinya 19rem dan tombolnya lebih
           pendek; angka yang sama tidak berlaku untuk dua isi yang berbeda.

           Di bawah 992 keduanya bertumpuk selebar panel: kotak pilihan yang
           melebar penuh bukan lubang, sedangkan tombol yang meluber adalah. */
        @media (min-width: 992px) {
            .sw-baru .sw-bantu-panel {
                grid-template-columns: minmax(0, 23rem) minmax(0, 1fr); gap: 18px;
            }
        }
        .sw-baru .sw-doku-medan { display: grid; gap: 6px; align-content: start; min-width: 0; }
        .sw-baru .sw-doku-samping { display: grid; gap: 12px; align-content: start; min-width: 0; }
        .sw-baru .sw-doku-samping .sw-bantu-ket { margin: 0; }
        .sw-baru .sw-doku-samping .sw-bantu-aksi { margin: 0; }
        .sw-baru .sw-bantu-ket { margin: 12px 0 0; font-size: .8rem; color: var(--dsb-redup); }

        /* ===== Jalur transfer: slip rekening + keterangannya, BERDAMPINGAN.

           Bentuk pertamanya tiga baris label-nilai selebar panel, dan tiga
           nilainya pendek semua — terukur 401px putih di kanannya pada 1280,
           722px pada 1440. Mata membacanya sebagai layar yang belum selesai,
           dan di panel yang isinya nomor rekening kesan itu paling tidak
           boleh ada.

           Sisi kiri dibatasi 19rem: slip rekening tidak perlu melebar, dan
           melebarkannya justru mengembalikan petak putih yang sama. Sisi
           kanan mengambil sisanya untuk keterangan dan tombolnya — ruang yang
           dulu kosong sekarang memuat kalimat yang memang harus terbaca
           sebelum uang berpindah.

           Bingkai panelnya DIHAPUS di sini: slipnya sudah berbingkai, dan dua
           bingkai bersarang membuat keduanya berhenti berarti. */
        .sw-baru .sw-transfer {
            margin-top: 14px; display: grid; gap: 14px; align-items: start;
        }
        @media (min-width: 768px) {
            .sw-baru .sw-transfer {
                grid-template-columns: minmax(0, 19rem) minmax(0, 1fr); gap: 18px;
            }
        }

        .sw-baru .sw-rek {
            display: grid; gap: 8px; margin: 0;
            padding: 14px 16px; border-radius: 14px;
            border: 1px solid #bae6fd; background: #f0f9ff;
        }
        .sw-baru .sw-rek-bank {
            display: flex; align-items: center; gap: 8px;
            font-size: .78rem; font-weight: 800; color: #075985;
            text-transform: uppercase; letter-spacing: .05em;
        }
        .sw-baru .sw-rek-bank i {
            flex: 0 0 auto; display: flex; align-items: center;
            height: calc(.78rem * 1.5); font-size: .95rem;
        }

        /* Nomor rekening: baris sendiri, berjarak huruf, dan BESAR.

           Ia dibacakan digit per digit sementara lawan bicara mengetiknya di
           aplikasi bank. Nomor seukuran teks biasa membuat 0 dan 8 bertukar
           di layar yang dipegang miring, dan yang menanggung akibatnya bukan
           yang membacakan. */
        .sw-baru .sw-rek-nomor-baris {
            display: flex; flex-wrap: wrap; align-items: center; gap: 8px;
        }
        .sw-baru .sw-rek-nomor {
            font-size: 1.22rem; font-weight: 800; letter-spacing: .07em;
            font-variant-numeric: tabular-nums; word-break: break-all;
            color: var(--dsb-tinta);
        }
        /* Di lebar ponsel nomor + tombol Salin tidak muat sebaris, dan tombol
           yang terlempar ke baris sendiri meninggalkan ±160px putih di
           kanannya — persis lubang yang diminta hilang. Nomornya dikecilkan
           sedikit supaya keduanya tetap sebaris; 1,05rem masih jauh di atas
           teks biasa, jadi alasan nomor dibuat besar tetap terpenuhi. */
        @media (max-width: 575.98px) {
            .sw-baru .sw-rek-nomor { font-size: 1.05rem; letter-spacing: .04em; }
        }
        .sw-baru .sw-rek-nama { font-size: .8rem; color: #0c4a6e; }
        .sw-baru .sw-rek-nama b { display: block; font-size: .88rem; font-weight: 800; }

        /* margin-left:auto — tombolnya menempel tepi kanan slip, jadi tidak ada
           sisa putih menganggur di antara nomor dan tepi kartu. */
        .sw-baru .sw-salin {
            display: inline-flex; align-items: center; gap: 6px; margin-left: auto;
            padding: 4px 10px; border: 1px solid #bae6fd; border-radius: 8px;
            background: #fff; font-size: .76rem; color: #075985; cursor: pointer;
        }
        .sw-baru .sw-salin:hover { border-color: #7dd3fc; color: #0c4a6e; }

        .sw-baru .sw-transfer-samping { display: grid; gap: 12px; align-content: start; }
        .sw-baru .sw-transfer-samping .sw-bantu-ket { margin: 0; }
        .sw-baru .sw-transfer-samping .sw-bantu-aksi { margin: 0; }

        .sw-baru .sw-bantu-aksi {
            display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px;
        }
        /* Ikon + teks di dalam satu <span> pembungkus wire:loading.remove.

           display: contents membuat pembungkusnya hilang dari tata letak,
           sehingga ikon dan teksnya jadi anak langsung tombol dan mendapat
           gap-nya. Tanpa ini keduanya menempel — terpotret sebagai
           "(ikon)Buatkan halaman bayarnya" tanpa spasi.

           HANYA untuk wire:loading.remove, JANGAN dipasang pada elemen
           wire:loading biasa: gaya suntikan Livewire untuk menyembunyikannya
           berkekhususan (0,2,0), persis sama dengan pemilih ini, dan gaya
           layar ini ditulis inline di <body> sehingga MENANG atas yang di
           <head> — penyembunyinya kalah dan "Menghubungi DOKU…" berdiri
           permanen di sebelah tombolnya. Keterangan panjangnya ada di
           detail.blade.php; sudah pernah terjadi dan terpotret di sana. */
        .sw-baru .sw-lipat { display: contents; }

        /* Selebar panel, bukan setengahnya: isinya URL yang panjang dan tidak
           boleh dipaksa membungkus empat baris di kolom sempit. grid-column
           di luar @media pun aman — pada satu kolom "1 / -1" tetap berarti
           kolom itu. */
        .sw-baru .sw-bantu-jadi {
            grid-column: 1 / -1; margin-top: 0; padding: 12px 14px; border-radius: 10px;
            background: #f0fdf4; border: 1px solid #bbf7d0;
        }
        .sw-baru .sw-bantu-url {
            margin-top: 8px; padding: 8px 10px; border-radius: 8px;
            background: #fff; border: 1px solid var(--dsb-tepi);
            font-size: .82rem; word-break: break-all; font-family: ui-monospace, monospace;
        }
        /* flex-wrap, bukan dua kolom tetap: di lebar ponsel tautan dan tombol
           tidak muat sebaris, dan tombol yang menyusut di bawah 44px tidak
           lagi bisa ditekan dengan ibu jari. Membungkus adalah jawabannya,
           bukan mengecilkan. 18rem sebagai basis tautan supaya ia yang
           mengalah lebih dulu — tombolnya tidak pernah ikut menyusut. */
        .sw-baru .sw-jadi-baris {
            display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 8px;
        }
        .sw-baru .sw-jadi-baris .sw-bantu-url { flex: 1 1 18rem; min-width: 0; margin-top: 0; }
        .sw-baru .sw-jadi-baris .sw-bantu-aksi { flex: 0 0 auto; margin: 0; }

        /* Kaki borang. Simpan mengisi sisa lebar — ia tindakan utamanya —
           dan di ponsel keduanya dua-duaan, bukan satu melebar penuh di atas
           yang lain. */
        .sw-baru .sw-kaki {
            display: flex; flex-wrap: wrap; gap: 8px;
            margin-top: 22px; padding-top: 16px; border-top: 1px solid var(--dsb-tepi);
        }
        .sw-baru .sw-kaki > .dsb-tombol:first-child { flex: 1 1 auto; justify-content: center; }
        @media (max-width: 575.98px) {
            /* min-width: max-content, BUKAN 0. Dengan 0 tombolnya boleh
               menyusut di bawah labelnya sendiri dan teksnya terpotong —
               cacat yang sama sudah terukur di kaki borang ubah pesanan.
               flex-wrap di atas yang menolongnya: kalau dua tombol tidak
               muat sebaris, yang kedua turun utuh. */
            .sw-baru .sw-kaki > .dsb-tombol {
                flex: 1 1 calc(50% - 4px); min-width: max-content; justify-content: center;
            }

            /* Pilihan perjalanan selebar bilahnya saat bilahnya menumpuk:
               sendirian di satu baris, kotak selebar isinya meninggalkan
               lubang yang baru saja ditutup di lebar lain. */
            .sw-baru .sw-pilih { flex: 1 1 100%; }

            /* Kotak total ikut melebar penuh: 15rem di layar 360px
               menyisakan rincian selebar satu kata di sebelahnya. */
            .sw-baru .sw-total { flex: 1 1 100%; }
        }
    </style>

    <div class="dsb sw-baru">
            <header class="dsb-hero">
                <div class="dsb-hero-teks">
                    <h1 class="dsb-salam">Catat Sewa Kendaraan</h1>
                    <p class="dsb-hero-ket">
                        Untuk pesanan yang masuk lewat telepon atau WhatsApp. Harga, modal, dan
                        tenggat pengembaliannya dihitung Orcha dari tarif unitnya — sama persis
                        dengan pesanan yang datang dari situs.
                    </p>
                </div>
                <div class="dsb-hero-aksi">
                    <a href="{{ route('admin.orcha.penyewaan') }}" wire:navigate
                        class="dsb-tombol is-lembut" style="--ikon: #64748b">
                        <i class="bi bi-arrow-left"></i><span>Semua penyewaan</span>
                    </a>
                </div>
            </header>

            {{-- .dsb-bagian, bukan margin bikinan sendiri.

                 .orcha-alasan tidak membawa jarak bawah sama sekali, jadi pita
                 ini menempel pada kartu di bawahnya — terbaca seolah pita dan
                 kartu itu satu benda. Angkanya diambil dari irama antar-seksi
                 yang sudah dipakai seluruh layar ini; jarak yang diketik
                 sendiri di sini akan berbeda tipis dari tetangganya dan
                 perbedaan tipis itulah yang terbaca "kurang rapi". --}}
            @if ($galat)
                <div class="orcha-alasan orcha-alasan-tinggi dsb-bagian">
                    <i class="bi bi-exclamation-triangle-fill"></i> {{ $galat }}
                </div>
            @endif

            {{-- ===== Unit sudah terpesan =====
                 MEMPERINGATKAN, tidak menghalangi. Armada di katalog bukan unit
                 milik sendiri melainkan contoh: pesanan kedua pada unit yang sama
                 memang sah, ia cuma perlu dicarikan dari vendor lain. Yang
                 dibutuhkan admin bukan penghalang, melainkan tahu SEKARANG —
                 bukan di pagi keberangkatan, saat unitnya sudah dibawa orang
                 pertama.

                 Kuning, bukan merah: merah dipakai untuk yang tidak bisa
                 dilanjutkan, dan peringatan ini bisa. --}}
            @if ($bentrok)
                <div class="orcha-alasan orcha-alasan-sedang dsb-bagian d-flex gap-2 align-items-start">
                    <i class="bi bi-calendar-x-fill"></i>
                    <div>
                        <strong>Unit ini sudah dipesan pada jam yang bertabrakan.</strong>
                        <div style="font-size:.88rem" class="mt-1">
                            @foreach ($bentrok['pesanan'] ?? [] as $lain)
                                <div>
                                    <b>{{ $lain['kode'] }}</b> — {{ $lain['nama'] }}
                                    ({{ $lain['status_label'] ?? $lain['status'] }}),
                                    {{-- "2026-12-22 08:00" adalah tanggal yang dibaca MESIN.
                                         Layar yang sama menulis "12 Maret 2027, 08:00" di
                                         kartu tuntas dan panel perkiraan; dua bentuk tanggal
                                         dalam satu layar membuat yang membacanya berhenti
                                         sejenak tiap kali, dan di pita peringatan jeda itu
                                         jatuh tepat saat ia sedang buru-buru. --}}
                                    {{ $this->tanggalTerbaca($lain['mulai'] ?? null) }}
                                    sampai {{ $this->tanggalTerbaca($lain['selesai'] ?? null) }}
                                </div>
                            @endforeach
                            <div class="mt-1">
                                Pesanan ini tetap bisa dicatat — unitnya tinggal dicarikan ke vendor lain.
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ===== Berhasil ===== --}}
            @if ($hasil)
                <div class="dsb-rak dsb-bagian">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-isi">
                            <div class="sw-tuntas">
                                <div class="sw-tuntas-ikon"><i class="bi bi-check-circle-fill"></i></div>
                                <h2 class="sw-tuntas-judul">Penyewaan tercatat</h2>
                                <p class="sw-tuntas-ket">
                                    Kode <span class="orcha-kode">{{ $hasil['kode'] ?? '—' }}</span>
                                    — {{ $hasil['nama_kendaraan'] ?? '' }} untuk {{ $hasil['nama'] ?? '' }}.
                                </p>

                                @if ($peringatan)
                                    {{-- Diulang di sini, bukan dianggap sudah terbaca di
                                         borang: admin bisa saja menekan Simpan tanpa pernah
                                         melihat pita di atas — misalnya karena mengisi
                                         tanggalnya terakhir lalu langsung menekan Simpan
                                         tanpa memindahkan fokus. --}}
                                    <div class="orcha-alasan orcha-alasan-sedang text-start d-flex gap-2 align-items-start mt-3">
                                        <i class="bi bi-calendar-x-fill"></i>
                                        <div>
                                            <strong>Unitnya perlu dicarikan ke vendor lain.</strong>
                                            <div style="font-size:.88rem" class="mt-1">{{ $peringatan['pesan'] ?? '' }}</div>
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($hasil['estimasi_biaya']) || !empty($hasil['jadwal_selesai']))
                                    {{-- Dua angka yang baru saja dihitung, disebutkan lagi di
                                         sini — teleponnya belum ditutup saat kartu ini muncul.
                                         Tanpa keduanya admin harus membuka halaman detail untuk
                                         menjawab "jadi berapa, dan kapan saya kembalikan?". --}}
                                    <div class="sw-tuntas-angka">
                                        @if (!empty($hasil['estimasi_biaya']))
                                            <div class="sw-tuntas-pos">
                                                <span class="sw-tuntas-pos-label">Perkiraan total</span>
                                                <span class="sw-tuntas-pos-nilai">Rp {{ number_format((float) $hasil['estimasi_biaya'], 0, ',', '.') }}</span>
                                            </div>
                                        @endif
                                        @if (!empty($hasil['jadwal_selesai']))
                                            <div class="sw-tuntas-pos">
                                                <span class="sw-tuntas-pos-label">Ditunggu kembali</span>
                                                <span class="sw-tuntas-pos-nilai">{{ \Carbon\Carbon::parse($hasil['jadwal_selesai'])->locale('id')->translatedFormat('j F Y, H:i') }}</span>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                            </div>

                            {{-- ============ BANTU BAYAR ============

                                 Teleponnya belum ditutup saat kartu ini muncul, dan
                                 pertanyaan berikutnya selalu sama: "bayarnya ke mana?".

                                 Sebelum ada seksi ini jawabannya menuntut admin membuka
                                 halaman detail di tab lain, atau mengetik nomor rekening
                                 dari ingatan — dan satu digit salah di situ memindahkan
                                 uang penyewa ke rekening orang lain, yang tidak bisa
                                 ditarik kembali oleh siapa pun.

                                 Dua jalur, keduanya memang dipakai, dan memilih satu
                                 TIDAK mengunci yang lain: tagihan DOKU yang dibuatkan
                                 tidak membatalkan transfer yang terlanjur dikirim.

                                 Seluruh seksi hilang kalau Orcha tidak terjangkau —
                                 rekening dan daftar channel sama-sama datang dari sana,
                                 dan panel kosong berbingkai terbaca sebagai fitur rusak.
                                 Pesanannya sendiri TETAP tersimpan. --}}
                            @if ($rekening || $dokuHidup)
                                <div class="sw-bantu">
                                    <div class="sw-bantu-kepala">
                                        <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-wallet2"></i></span>
                                        <div>
                                            <h3 class="sw-bantu-judul">Bantu bayar</h3>
                                            <span class="sw-bantu-sub">Jawab "bayarnya ke mana" dari sini, tanpa pindah halaman.</span>
                                        </div>
                                    </div>

                                    {{-- ===== Yang ditagih — SATU kali, di atas kedua jalur =====

                                         Pertanyaannya sama untuk transfer maupun DOKU: berapa
                                         yang dibayar sekarang. Ditanyakan di dalam masing-masing
                                         jalur, admin yang berpindah jalur kehilangan jawabannya
                                         dan dua panel menjawab hal yang sama dengan kata yang
                                         berbeda.

                                         Angkanya DARI ORCHA, tidak dihitung di sini — uang muka
                                         30% adalah aturan yang sama dengan pendaftaran trip
                                         (orcha.pembayaran.dp_persen), dan salinan kedua akan
                                         ketinggalan diubah. --}}
                                    <div class="sw-ditagih">
                                        <div class="sw-ditagih-medan">
                                            <label class="dsb-label" for="sw-bantu-jenis">
                                                Yang ditagih sekarang <span class="dsb-wajib">*</span>
                                            </label>
                                            <select id="sw-bantu-jenis" class="dsb-isian" wire:model.live="bantuJenis">
                                                <option value="dp" @selected($bantuJenis === 'dp')>
                                                    Uang muka (DP){{ isset($tagihan['dp_persen']) ? ' — '.$tagihan['dp_persen'].'%' : '' }}
                                                </option>
                                                <option value="pelunasan" @selected($bantuJenis === 'pelunasan')>
                                                    Pelunasan — seluruhnya
                                                </option>
                                                {{-- Cicilan hanya kalau Orcha mengizinkan. Pilihan yang
                                                     ditawarkan lalu ditolak servernya sendiri membuat admin
                                                     menjanjikan sesuatu di telepon yang tidak bisa ia
                                                     tepati semenit kemudian. --}}
                                                @if ($cicilan['boleh_diangsur'] ?? false)
                                                    <option value="cicilan" @selected($bantuJenis === 'cicilan')>
                                                        Cicilan — dibayar bertahap
                                                    </option>
                                                @endif
                                                <option value="sebagian" @selected($bantuJenis === 'sebagian')>
                                                    Sebagian — angkanya saya sebutkan
                                                </option>
                                            </select>

                                        </div>

                                        {{-- Angkanya DISEBUT, bukan cuma istilahnya. "Uang muka"
                                             tanpa nominal bukan uang muka, cuma istilah — dan yang
                                             membacakannya lewat telepon harus menyebut angkanya.

                                             Pada jenis "sebagian" kartu ini BERISI ISIANNYA,
                                             bukan kalimat "sebutkan di bawah" yang menyuruh mata
                                             turun ke medan terpisah. Medan terpisah itu selebar
                                             22rem di blok selebar 834px — terukur 482px menganga
                                             di kanannya — dan ia menambah satu baris untuk
                                             menjawab pertanyaan yang kartunya sendiri ajukan. --}}
                                        <div class="sw-ditagih-angka">
                                            <span class="sw-ditagih-label">
                                                Nominalnya
                                                @if ($bantuJenis === 'sebagian')
                                                    <span class="dsb-wajib">*</span>
                                                @endif
                                            </span>

                                            @if ($bantuJenis === 'sebagian')
                                                <div class="orcha-rupiah">
                                                    <label class="visually-hidden" for="sw-bantu-nominal">Berapa yang ditagih</label>
                                                    <input id="sw-bantu-nominal" type="text" inputmode="numeric"
                                                        class="dsb-isian @error('bantuNominal') is-galat @enderror"
                                                        wire:model.blur="bantuNominal" value="{{ $bantuNominal }}"
                                                        placeholder="mis. 250.000">
                                                </div>
                                                @error('bantuNominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                                            @else
                                                <b>{{ $this->nominalDitagihTeks() }}</b>
                                                @if ($bantuJenis === 'dp' && ($tagihan['total_teks'] ?? null))
                                                    <small>dari {{ $tagihan['total_teks'] }}</small>
                                                @endif
                                            @endif
                                        </div>

                                        {{-- Keterangan di baris sendiri, selebar kedua kolom.

                                             Alasan cicilan tidak ditawarkan DISEBUTKAN, bukan
                                             disembunyikan: penyewa di telepon baru saja
                                             menanyakannya, dan admin butuh kalimatnya sekarang. --}}
                                        @if (! ($cicilan['boleh_diangsur'] ?? false) && ($cicilan['alasan'] ?? null))
                                            <p class="sw-ditagih-ket">Belum bisa dicicil — {{ $cicilan['alasan'] }}</p>
                                        @endif

                                        @if ($bantuJenis === 'sebagian')
                                            <p class="sw-ditagih-ket">Kode unik tetap ditambahkan Orcha di atas angka ini.</p>
                                        @endif
                                    </div>

                                    {{-- ===== Rencana cicilan ===== --}}
                                    @if ($bantuJenis === 'cicilan')
                                        <div class="sw-cicilan">
                                            @if ($this->rencanaCicilan())
                                                @php($rencana = $this->rencanaCicilan())
                                                <div class="sw-cicilan-kepala">
                                                    <strong>Rencana {{ $rencana['jumlah_termin'] }}× sudah dibuat.</strong>
                                                    <span>Yang ditagih sekarang termin pertamanya.</span>
                                                </div>
                                                <ol class="sw-cicilan-jadwal">
                                                    @foreach ($rencana['termin'] as $termin)
                                                        <li>
                                                            <span>{{ $termin['urutan'] === 1 ? 'Uang muka' : 'Cicilan ke-'.($termin['urutan'] - 1) }}</span>
                                                            <b>{{ $termin['nominal_teks'] }}</b>
                                                            <small>{{ $this->tanggalSaja($termin['jatuh_tempo']) }}</small>
                                                        </li>
                                                    @endforeach
                                                </ol>
                                            @else
                                                <div class="sw-cicilan-kepala">
                                                    <strong>Pilih berapa kali.</strong>
                                                    {{-- Jadwalnya diperlihatkan SEBELUM disepakati:
                                                         menjanjikan "boleh 3×" tanpa menyebut nominalnya
                                                         adalah janji yang tidak bisa dinilai orang yang
                                                         sedang menghitung kemampuannya. --}}
                                                    <span>Jadwalnya terlihat dulu, baru dibuat.</span>
                                                </div>

                                                <div class="sw-cicilan-pilih">
                                                    @foreach ($cicilan['pilihan'] ?? [] as $pilih)
                                                        <button type="button"
                                                            wire:click="$set('cicilanTermin', {{ $pilih['jumlah_termin'] }})"
                                                            class="sw-cicilan-opsi @if ($cicilanTermin === $pilih['jumlah_termin']) is-pilih @endif">
                                                            <b>{{ $pilih['jumlah_termin'] }}×</b>
                                                            {{-- Yang disebut termin KEDUA, bukan pertama.

                                                                 Termin pertama selalu uang muka, nominalnya
                                                                 sama di semua pilihan — menyebutnya membuat
                                                                 2× dan 3× terbaca persis sama, dan admin
                                                                 memilih tanpa ada yang membedakan. Yang
                                                                 benar-benar berbeda cicilan sesudahnya. --}}
                                                            <small>
                                                                @if (isset($pilih['termin'][1]['nominal_teks']))
                                                                    lalu {{ $pilih['jumlah_termin'] - 1 }}× {{ $pilih['termin'][1]['nominal_teks'] }}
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

                                                <div class="sw-bantu-aksi">
                                                    <button type="button" class="dsb-tombol is-lembut"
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
                                    @endif

                                    <div class="sw-bantu-pil">
                                        @if ($rekening)
                                            <button type="button" wire:click="pilihCara('transfer')"
                                                class="sw-bantu-cara @if ($bantuCara === 'transfer') is-pilih @endif">
                                                <i class="bi bi-bank"></i>
                                                <span>
                                                    <b>Transfer bank</b>
                                                    <small>{{ $rekening['bank'] }} — nomornya dibacakan ke penyewa</small>
                                                </span>
                                            </button>
                                        @endif

                                        @if ($dokuHidup)
                                            <button type="button" wire:click="pilihCara('doku')"
                                                class="sw-bantu-cara @if ($bantuCara === 'doku') is-pilih @endif">
                                                <i class="bi bi-qr-code"></i>
                                                <span>
                                                    <b>Lewat DOKU</b>
                                                    <small>Virtual account atau QRIS, bayar saat itu juga</small>
                                                </span>
                                            </button>
                                        @endif
                                    </div>

                                    {{-- ===== Jalur 1: transfer ===== --}}
                                    @if ($bantuCara === 'transfer' && $rekening)
                                        <div class="sw-transfer">
                                            {{-- Slip rekening. Dibatasi lebarnya: melebarkannya
                                                 cuma mengembalikan petak putih di kanannya, dan
                                                 tidak satu pun dari ketiga barisnya jadi lebih
                                                 mudah dibaca karenanya. --}}
                                            <div class="sw-rek"
                                                x-data="{
                                                    tersalin: false,
                                                    salin(teks) {
                                                        const jadi = () => {
                                                            this.tersalin = true;
                                                            setTimeout(() => this.tersalin = false, 1600);
                                                        };
                                                        if (navigator.clipboard && window.isSecureContext) {
                                                            navigator.clipboard.writeText(teks).then(jadi);
                                                            return;
                                                        }
                                                        {{-- execCommand bukan peninggalan: clipboard API hanya
                                                             ada di konteks aman, dan tablet yang membuka lemon
                                                             lewat alamat LAN (http) tidak punya itu. Tombol
                                                             salin yang diam di situ lebih buruk daripada tidak
                                                             ada — admin mengira nomornya tersalin lalu menempel
                                                             yang lama. --}}
                                                        const kotak = document.createElement('textarea');
                                                        kotak.value = teks;
                                                        kotak.setAttribute('readonly', '');
                                                        kotak.style.position = 'fixed';
                                                        kotak.style.opacity = '0';
                                                        document.body.appendChild(kotak);
                                                        kotak.select();
                                                        document.execCommand('copy');
                                                        kotak.remove();
                                                        jadi();
                                                    },
                                                }">
                                                <div class="sw-rek-bank">
                                                    <i class="bi bi-bank2"></i>
                                                    <span>{{ $rekening['bank'] }}</span>
                                                </div>

                                                <div class="sw-rek-nomor-baris">
                                                    <span class="sw-rek-nomor">{{ $rekening['nomor'] }}</span>
                                                    {{-- Tombol salin BERSAMA nomornya, bukan di kaki
                                                         panel: yang disalin nomor itu, dan tombol yang
                                                         jauh dari angkanya menimbulkan pertanyaan "ini
                                                         menyalin yang mana". --}}
                                                    <button type="button" class="sw-salin"
                                                        x-on:click="salin('{{ $rekening['nomor'] }}')">
                                                        <i class="bi" x-bind:class="tersalin ? 'bi-check-lg' : 'bi-clipboard'"></i>
                                                        <span x-text="tersalin ? 'Tersalin' : 'Salin'">Salin</span>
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
                                                     sendiri penyewa di aplikasi banknya sebelum
                                                     uangnya berpindah. --}}
                                                <p class="sw-bantu-ket">
                                                    Minta penyewa mencocokkan <strong>nama penerimanya</strong>
                                                    sebelum mengirim — nama selain itu bukan kami.
                                                    Pembayarannya masih harus dicatat sendiri di halaman
                                                    rincian setelah uangnya diterima.
                                                </p>

                                                @if ($this->tautanWa($this->pesanTransfer()))
                                                    {{-- is-aman, bukan is-utama: hijau adalah peran
                                                         "menghubungi" di seluruh lemon, dan tindakan
                                                         utama kartu ini bukan di sini. --}}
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
                                    @endif

                                    {{-- ===== Jalur 2: DOKU ===== --}}
                                    @if ($bantuCara === 'doku' && $dokuHidup)
                                        <div class="sw-bantu-panel">
                                            {{-- "Yang ditagih" TIDAK ditanyakan lagi di sini: ia
                                                 sudah dijawab di atas, satu kali, untuk kedua jalur.
                                                 Yang khas DOKU cuma channel-nya. --}}
                                            <div class="sw-doku-medan">
                                                <label class="dsb-label" for="sw-bantu-metode">Mau bayar lewat apa</label>
                                                <select id="sw-bantu-metode" class="dsb-isian" wire:model="bantuMetode">
                                                    {{-- Kosong BUKAN kelalaian: yang menjawab "terserah"
                                                         tetap harus bisa dibuatkan, dan ia menerima halaman
                                                         DOKU biasa berisi seluruh channel yang aktif. --}}
                                                    <option value="" @selected($bantuMetode === '')>Biar penyewa yang memilih</option>
                                                    @foreach ($metodeDoku as $satu)
                                                        <option value="{{ $satu['kode'] }}" @selected($bantuMetode === $satu['kode'])>
                                                            {{ $satu['label'] }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                {{-- Daftarnya datang dari Orcha, mengikuti yang dinyalakan
                                                     di dasbor DOKU — tidak disalin ke lemon. Daftar yang
                                                     basi di sini berarti admin menjanjikan channel yang
                                                     halamannya sendiri tidak menawarkan. --}}
                                                <span class="sw-bantu-sub">Tanyakan dulu, lalu pilih — halamannya menampilkan yang itu saja.</span>
                                            </div>

                                            <div class="sw-doku-samping">
                                                {{-- Kalimat yang sama persis dengan borang tautan di
                                                     halaman rincian, dan sengaja: yang membedakan jalur
                                                     ini dari transfer bukan channel-nya, melainkan bahwa
                                                     pembayarannya TIDAK perlu dicatat lagi. Admin yang
                                                     mengira harus mencatatnya akan mencatat dua kali. --}}
                                                <p class="sw-bantu-ket">
                                                    Tidak ada uang yang berpindah di sini — yang dibuat
                                                    halaman bayarnya. Pembayarannya tercatat sendiri begitu
                                                    penyewa menyelesaikannya, dan tautannya tinggal dikirim
                                                    lewat percakapan yang sedang berjalan.
                                                </p>

                                                <div class="sw-bantu-aksi">
                                                    <button type="button" class="dsb-tombol is-utama"
                                                        wire:click="buatkanTagihan" wire:target="buatkanTagihan"
                                                        wire:loading.attr="disabled">
                                                        <span wire:loading.remove wire:target="buatkanTagihan" class="sw-lipat">
                                                            <i class="bi bi-link-45deg"></i><span>Buatkan halaman bayarnya</span>
                                                        </span>
                                                        {{-- Tanpa kelas — lihat catatan .sw-lipat di gayanya. --}}
                                                        <span wire:loading wire:target="buatkanTagihan">Menghubungi DOKU…</span>
                                                    </button>
                                                </div>
                                            </div>

                                            {{-- Tautannya ditampilkan SEBAGAI TEKS yang bisa disalin, bukan
                                                 cuma tombol "buka". Yang dikirim admin ke penyewa adalah
                                                 tautannya, lewat percakapan yang sedang berjalan — tombol
                                                 yang membuka halaman di tab admin tidak menolong sama
                                                 sekali. --}}
                                            @if ($tagihanBantu)
                                                <div class="sw-bantu-jadi">
                                                    <strong>Halaman bayarnya siap.</strong>
                                                    <span>
                                                        {{ $tagihanBantu['jenis_label'] ?? 'Pembayaran' }}
                                                        @if ($tagihanBantu['nominal_teks'] ?? null)
                                                            — menagih {{ $tagihanBantu['nominal_teks'] }}
                                                        @endif
                                                        {{-- Titiknya MENEMPEL pada @endif, tanpa baris
                                                             baru di antaranya: Blade meninggalkan spasi
                                                             dari pergantian baris, dan terpotret sebagai
                                                             "… Virtual Account Mandiri ." --}}
                                                        @if ($tagihanBantu['metode_label'] ?? null)
                                                            lewat {{ $tagihanBantu['metode_label'] }}@endif.
                                                    </span>

                                                    @if ($tagihanBantu['url'] ?? null)
                                                        {{-- Tautannya dan tombol kirimnya SEBARIS: keduanya
                                                             satu pekerjaan, dan dipisah ke dua baris keduanya
                                                             meninggalkan lubang — kotak tautan yang melar
                                                             sendirian ±310px, tombolnya ±560px. --}}
                                                        <div class="sw-jadi-baris">
                                                            <div class="sw-bantu-url">{{ $tagihanBantu['url'] }}</div>
                                                            @if ($this->tautanWa('Halo, ini tautan untuk membayar sewanya: '.$tagihanBantu['url']))
                                                                <div class="sw-bantu-aksi">
                                                                    <a href="{{ $this->tautanWa('Halo, ini tautan untuk membayar sewanya: '.$tagihanBantu['url']) }}"
                                                                        target="_blank" rel="noopener" class="dsb-tombol is-aman">
                                                                        <i class="bi bi-whatsapp"></i><span>Kirim lewat WhatsApp</span>
                                                                    </a>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div class="sw-tuntas-aksi">
                                @if (!empty($hasil['id']))
                                    {{-- Mundur jadi is-lembut saat salah satu panel bantu bayar
                                         terbuka: di situ tindakan utamanya ada DI DALAM panel, dan
                                         dua tombol berwarna penuh membuat keduanya berhenti berarti.
                                         Saat tidak ada panel terbuka, inilah tindakan utamanya. --}}
                                    <a href="{{ route('admin.orcha.penyewaan.detail', $hasil['id']) }}"
                                        wire:navigate
                                        class="dsb-tombol {{ $bantuCara === '' ? 'is-utama' : 'is-lembut' }}"
                                        @if ($bantuCara !== '') style="--ikon: #64748b" @endif>
                                        <i class="bi bi-box-arrow-up-right"></i><span>Buka rinciannya</span>
                                    </a>
                                @endif
                                <button type="button" class="dsb-tombol is-lembut"
                                    style="--ikon: #64748b" wire:click="lagi">
                                    <i class="bi bi-plus-lg"></i><span>Catat satu lagi</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @else

                {{-- ===== Borang ===== --}}
                <form wire:submit="simpan">
                    <div class="dsb-rak dsb-bagian">
                        <div class="dsb-kartu k-7">
                            <div class="dsb-kartu-kepala">
                                <div class="dsb-kartu-kepala-kiri">
                                    <span class="dsb-ikon is-kecil" style="--c: #4f46e5"><i class="bi bi-truck-front"></i></span>
                                    <div>
                                        <h2 class="dsb-kartu-judul">Unit &amp; Jadwal</h2>
                                        <span class="dsb-kartu-sub">Kendaraan apa, berapa lama, dan mulai kapan.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="dsb-kartu-isi">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="dsb-label">Unit <span class="dsb-wajib">*</span></label>
                                        {{-- @selected pada SETIAP kotak pilih di layar ini.

                                             wire:model saja tidak menulis atribut selected ke
                                             HTML: nilainya baru dipasang JavaScript setelah
                                             Livewire hidup. Pada gambar pertama halaman — dan
                                             pada potret layar — kotaknya memperlihatkan
                                             pilihan PERTAMA, bukan yang sebenarnya terpilih. --}}
                                        <select class="dsb-isian" wire:model.live="unitId">
                                            <option value="" @selected($unitId === '')>— pilih unit —</option>
                                            @foreach ($daftarUnit as $u)
                                                <option value="{{ $u['id'] }}" @selected($unitId === (string) $u['id'])>{{ $u['sebutan'] ?? $u['nama'] }}</option>
                                            @endforeach
                                        </select>
                                        @error('unitId')<div class="dsb-galat">{{ $message }}</div>@enderror

                                        @if (empty($daftarUnit))
                                            {{-- Daftar kosong berarti Orcha tidak terjangkau, BUKAN
                                                 bahwa armadanya habis. Dibedakan karena keduanya
                                                 menuntut tindakan yang sama sekali berbeda. --}}
                                            <div class="sw-bantu is-ingat">
                                                <i class="bi bi-exclamation-triangle"></i>
                                                Daftar armada belum bisa diambil dari Orcha. Coba muat ulang sebentar lagi.
                                            </div>
                                        @endif
                                    </div>

                                    @if ($unit)
                                        {{-- Aturan unitnya ditulis terang-terangan. Admin yang
                                             menerima telepon harus bisa menjawab "boleh lepas
                                             kunci?" tanpa membuka halaman armada di tab lain. --}}
                                        <div class="col-12">
                                            <div class="orcha-alasan orcha-alasan-tenang">
                                                <div><b>{{ $unit['kapasitas'] ?? '?' }} penumpang</b> · {{ $unit['jenis_label'] ?? '' }}</div>
                                                <div>{{ $unit['lepas_kunci_label'] ?? '' }} · {{ $unit['sopir_label'] ?? '' }}</div>
                                            </div>
                                        </div>
                                    @endif

                                    <div class="col-sm-6">
                                        <label class="dsb-label">Transmisi <span class="dsb-wajib">*</span></label>
                                        <select class="dsb-isian" wire:model="transmisi">
                                            @foreach ($unit['transmisi_tersedia'] ?? ['Manual', 'Matic'] as $t)
                                                <option value="{{ $t }}" @selected($transmisi === $t)>{{ $t }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-sm-6">
                                        <label class="dsb-label">Satuan <span class="dsb-wajib">*</span></label>
                                        {{-- Labelnya, bukan kuncinya. "sopir_per_hari"
                                             pernah tergambar apa adanya di sini — kata
                                             mesin lengkap dengan garis bawahnya, di
                                             layar yang dipakai sambil menerima
                                             telepon. --}}
                                        <select class="dsb-isian" wire:model.live="satuan">
                                            @foreach ($satuanPilihan as $kunci => $label)
                                                <option value="{{ $kunci }}" @selected($satuan === $kunci)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-sm-4">
                                        <label class="dsb-label">Lama sewa <span class="dsb-wajib">*</span></label>

                                        {{-- Satuannya ditulis DI DALAM isian, bukan sebagai
                                             keterangan di bawahnya — bentuk yang sama dengan
                                             borang publik, dan alasannya sama:

                                             angka tanpa satuan mudah salah baca. "2" pada
                                             paket 12 jam berarti 24 jam, bukan dua hari. Di
                                             layar ini pembacanya sedang menyebut harga lewat
                                             telepon.

                                             Batasnya pun ikut satuannya: di atas 23 jam
                                             satuannya memang hari, dan "Per jam × 24" berharga
                                             3,8 kali lipat "Per hari × 1" untuk rentang yang
                                             sama persis. --}}
                                        <div class="sw-lama">
                                            <input type="number" min="1" max="{{ $maksDurasi }}" class="dsb-isian"
                                                wire:model.blur="durasi" value="{{ $durasi }}">
                                            <span class="sw-lama-satuan">{{ $kataSatuan }}</span>
                                        </div>
                                        @error('durasi')<div class="dsb-galat">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-sm-4">
                                        <label class="dsb-label">Tanggal mulai <span class="dsb-wajib">*</span></label>
                                        <input type="date" class="dsb-isian"
                                            wire:model.blur="tanggalMulai" value="{{ $tanggalMulai }}">
                                        @error('tanggalMulai')<div class="dsb-galat">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-sm-4">
                                        <label class="dsb-label">Jam mulai <span class="dsb-wajib">*</span></label>
                                        <input type="time" class="dsb-isian"
                                            wire:model.blur="jamMulai" value="{{ $jamMulai }}">
                                        @error('jamMulai')<div class="dsb-galat">{{ $message }}</div>@enderror
                                    </div>

                                    {{-- Sopir dan "luar kota" SATU bilah, bukan dua kolom
                                         setengah-setengah.

                                         Terukur sebelum diubah: kotak centangnya cuma
                                         selebar isinya (159px) di dalam kolom yang tetap
                                         setengah kartu, jadi ada 126px hampa di 1440,
                                         172px di 768, dan 138px di 390 — di sebelah kanan
                                         satu-satunya pilihan di baris itu. Tujuh angka
                                         periksa-rapi.js tidak melihatnya: kolomnya BERISI,
                                         cuma tidak pernah terisi penuh.

                                         Sekarang medan Sopir memakan sisanya
                                         (flex: 1 1 16rem) dan pilihannya menyusut ke
                                         isinya — bentuk yang sama dengan bilah pilihan di
                                         borang ubah pesanan, supaya dua layar yang dipakai
                                         berurutan tidak berbeda rupa. --}}
                                    <div class="col-12">
                                        <div class="sw-bilah-sopir">
                                            <div class="sw-medan-sopir">
                                                <label class="dsb-label" for="dengan-sopir">Sopir</label>
                                                <select id="dengan-sopir" class="dsb-isian" wire:model.live="denganSopir"
                                                    @if ($unit && ! ($unit['lepas_kunci'] ?? true)) disabled @endif>
                                                    <option value="ya" @selected($denganSopir === 'ya')>Dengan sopir kami</option>
                                                    <option value="tidak" @selected($denganSopir === 'tidak')>Lepas kunci</option>
                                                </select>
                                            </div>

                                            <label class="sw-pilih" for="luar-kota">
                                                <input type="checkbox" id="luar-kota" wire:model.live="luarKota"
                                                    @checked($luarKota)>
                                                <span>Perjalanan luar kota</span>
                                            </label>
                                        </div>

                                        @if ($unit && ! ($unit['lepas_kunci'] ?? true))
                                            {{-- Di luar bilahnya: di dalam, keterangan ini
                                                 menumbuhkan medan Sopir sehingga pilihan di
                                                 sebelahnya tidak lagi sejajar dengan kotak
                                                 pilihnya. --}}
                                            <div class="sw-bantu">Unit ini hanya disewakan bersama sopir.</div>
                                        @endif
                                    </div>
                                </div>

                                <hr class="sw-pisah">
                                <p class="sw-kelompok">Antar &amp; jemput</p>

                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="dsb-label">
                                            {{ $denganSopir === 'ya' ? 'Titik penjemputan' : 'Lokasi pengantaran' }}
                                            <span class="dsb-wajib">*</span>
                                        </label>
                                        <input type="text" class="dsb-isian" wire:model="lokasiAntar"
                                            value="{{ $lokasiAntar }}"
                                            placeholder="Mis. Bandara YIA / Jl. Kaliurang km 5">
                                        @error('lokasiAntar')<div class="dsb-galat">{{ $message }}</div>@enderror
                                    </div>

                                    @if ($denganSopir === 'ya')
                                        <div class="col-12">
                                            {{-- Bintangnya muncul HANYA saat syaratnya aktif —
                                                 tujuan wajib pada sewa bersopir, tidak pada
                                                 lepas kunci. Bintang pada medan yang sebenarnya
                                                 boleh kosong membuat orang berhenti memercayai
                                                 bintangnya. --}}
                                            <label class="dsb-label">Tujuan <span class="dsb-wajib">*</span></label>
                                            <input type="text" class="dsb-isian" wire:model.blur="tujuan"
                                                value="{{ $tujuan }}" placeholder="Mis. Bromo">
                                            @error('tujuan')<div class="dsb-galat">{{ $message }}</div>@enderror
                                            <div class="sw-bantu">
                                                Sopir dan lembar serah terima membacanya dari sini.
                                            </div>
                                        </div>
                                    @else
                                        <div class="col-12">
                                            <label class="dsb-label">Lokasi pengembalian</label>
                                            <input type="text" class="dsb-isian" wire:model="lokasiKembali"
                                                value="{{ $lokasiKembali }}"
                                                placeholder="Kosongkan bila sama dengan lokasi pengantaran">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu k-5">
                            <div class="dsb-kartu-kepala">
                                <div class="dsb-kartu-kepala-kiri">
                                    <span class="dsb-ikon is-kecil" style="--c: #0f766e"><i class="bi bi-person-vcard"></i></span>
                                        <div>
                                            <h2 class="dsb-kartu-judul">Penyewa</h2>
                                            <span class="dsb-kartu-sub">Siapa yang memesan, dan ke mana dihubungi.</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="dsb-kartu-isi is-tegak">
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="dsb-label">Nama <span class="dsb-wajib">*</span></label>
                                            <input type="text" class="dsb-isian" wire:model="nama" value="{{ $nama }}">
                                            @error('nama')<div class="dsb-galat">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="col-12">
                                            <label class="dsb-label">WhatsApp <span class="dsb-wajib">*</span></label>
                                            <input type="text" class="dsb-isian" wire:model="whatsapp"
                                                value="{{ $whatsapp }}" placeholder="0812-3456-7890">
                                            @error('whatsapp')<div class="dsb-galat">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="col-12">
                                            <label class="dsb-label">
                                                Email <span class="text-muted fw-normal">(opsional)</span>
                                            </label>
                                            {{-- Opsional di sini, wajib di borang publik: penyewa
                                                 yang menelepon kerap tidak punya surel, dan menolak
                                                 pesanannya karena itu berarti kehilangan pesanan
                                                 yang sudah disepakati. --}}
                                            <input type="email" class="dsb-isian" wire:model="email" value="{{ $email }}">
                                            @error('email')<div class="dsb-galat">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="col-12">
                                            <label class="dsb-label">Status</label>
                                            {{-- Boleh langsung 'dp_masuk': pesanan telepon kerap
                                                 sudah disertai transfer sebelum barisnya dibuat. --}}
                                            <select class="dsb-isian" wire:model="status">
                                                @foreach ($daftarStatus as $kunci => $label)
                                                    <option value="{{ $kunci }}" @selected($status === $kunci)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                    </div>

                                    <div class="sw-catatan">
                                        <label class="dsb-label">Catatan</label>
                                        <textarea rows="3" class="dsb-isian" wire:model="catatan">{{ $catatan }}</textarea>
                                        @error('catatan')<div class="dsb-galat">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="sw-kaki">
                                        <button type="submit" class="dsb-tombol is-utama" wire:loading.attr="disabled">
                                            <span wire:loading.remove wire:target="simpan"><i class="bi bi-check-lg"></i> Simpan</span>
                                            {{-- Tanpa kelas, dan itu bukan kelupaan: Livewire
                                                 menyembunyikan medan wire:loading lewat aturan
                                                 (0,2,0) di <head>, dan kelas apa pun di <body>
                                                 dengan kekhususan sama menang karena urutan —
                                                 spinnernya lalu berputar sebelum ditekan. --}}
                                            <span wire:loading wire:target="simpan">Menyimpan…</span>
                                        </button>
                                        <a href="{{ route('admin.orcha.penyewaan') }}" wire:navigate
                                            class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                            <i class="bi bi-x-lg"></i><span>Batal</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- ===== Perkiraan biaya =====

                             Isinya SAMA dengan panel di borang publik, dan itu
                             disengaja: admin yang menerima telepon sedang
                             menyebutkan angka ini sementara penyewa membacanya
                             sendiri di situs. Dua angka yang berbeda untuk satu
                             pesanan adalah percakapan yang tidak bisa
                             diselesaikan lewat telepon.

                             Seluruhnya dihitung Orcha — lihat catatan di
                             $biaya.

                             Tempatnya di DASAR borang, selebar penuh. Sempat
                             dipindah ke kolom kanan supaya berdampingan dengan
                             isian yang mengubahnya — jaraknya terukur turun
                             dari 558px ke −74px — dan dikembalikan ke sini
                             atas permintaan pemilik proyek, yang sudah melihat
                             kedua bentuknya berdampingan. --}}
                        <div class="dsb-kartu k-12">
                            <div class="dsb-kartu-kepala">
                                <div class="dsb-kartu-kepala-kiri">
                                    <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-calculator"></i></span>
                                    <div>
                                        <h2 class="dsb-kartu-judul">Perkiraan biaya</h2>
                                        <span class="dsb-kartu-sub">Ikut berubah tiap pilihan di atas diubah.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="dsb-kartu-isi">
                                @if (($biaya['rincian'] ?? []) !== [])
                                    <div class="sw-hitung">
                                        <dl class="sw-rincian">
                                            @foreach ($biaya['rincian'] as $pos)
                                                <div class="sw-rincian-baris">
                                                    <dt class="sw-rincian-label">
                                                        {{ $pos['label'] }}
                                                        <span class="sw-rincian-ket">{{ $pos['keterangan'] }}</span>
                                                    </dt>
                                                    <dd class="sw-rincian-angka">Rp {{ number_format((float) $pos['jumlah'], 0, ',', '.') }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>

                                        <div class="sw-total">
                                            <span class="sw-total-label">Perkiraan total</span>
                                            <span class="sw-total-angka">Rp {{ number_format((float) ($biaya['estimasi'] ?? 0), 0, ',', '.') }}</span>
                                            <p class="sw-total-ket">
                                                {{ $unit['sebutan'] ?? $unit['nama'] ?? '' }}
                                                · {{ $denganSopir === 'ya' ? 'dengan sopir' : 'lepas kunci' }}@if ($luarKota) · luar kota @endif
                                            </p>
                                        </div>
                                    </div>

                                    @if (! empty($biaya['sampai']))
                                        <div class="sw-tenggat">
                                            <i class="bi bi-clock-history"></i>
                                            <span>Unit ditunggu kembali
                                                <b>{{ \Carbon\Carbon::parse($biaya['sampai'])->locale('id')->translatedFormat('j F Y, H:i') }}</b></span>
                                        </div>
                                    @endif

                                    <p class="sw-ingat-perkiraan">
                                        Angka ini perkiraan. Biaya final dipastikan setelah ketersediaan
                                        unitnya dicek, dan belum termasuk BBM, tol, parkir, serta tiket
                                        masuk lokasi.
                                    </p>
                                @elseif ($unitId === '')
                                    {{-- Bukan keadaan kosong yang perlu digambar besar-besar:
                                         ini urutan kerja yang wajar, unitnya memang dipilih
                                         lebih dulu. --}}
                                    <p class="sw-ingat-perkiraan">
                                        Pilih unitnya dulu — perkiraan biayanya langsung terhitung di sini.
                                    </p>
                                @else
                                    {{-- Dua sebab yang berbeda, dan keduanya disebutkan: satuan
                                         yang tidak bertarif di unit itu, atau Orcha yang sedang
                                         tidak terjangkau. "Rp 0" TIDAK pernah digambar — nol
                                         rupiah adalah harga, dan admin akan menyebutkannya. --}}
                                    <p class="sw-ingat-perkiraan">
                                        Perkiraannya belum bisa dihitung untuk pilihan ini. Biasanya karena
                                        unitnya tidak bertarif pada satuan yang dipilih — atau Orcha sedang
                                        tidak terjangkau.
                                    </p>
                                @endif
                            </div>
                        </div>

                </form>
            @endif
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
