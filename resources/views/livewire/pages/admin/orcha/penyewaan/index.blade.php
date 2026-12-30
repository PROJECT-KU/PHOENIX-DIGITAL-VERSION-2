@section('title')
Sewa Kendaraan Masuk || lemon
@stop

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon, patokan yang sama dengan layar
         Pesanan Toko. Kelas orcha-* hanya untuk yang memang khas Orcha —
         di layar ini tinggal paginasi API dan pil statusnya. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    {{-- Kartu tab berangka, bahasa rupa yang sama dengan Pesanan Toko dan
         Pendaftaran Trip. Tiga daftar yang dikerjakan orang yang sama tidak
         perlu dipelajari tiga kali. --}}
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    @php
        $jumlah = (int) ($meta['total'] ?? count($daftar));

        /* Dibaca dari komponennya, bukan dihitung ulang di sini: layar ini
           punya tiga saringan (cari, status, belum kembali) dan salinan yang
           ketinggalan satu membuat tombol "tampilkan semua lagi" hilang persis
           saat ia paling dibutuhkan. */
        $adaSaringan = $this->adaSaringan();

        $warnaTab = $tabs[$tabAktif][2] ?? '#7c3aed';

        // Unit yang seharusnya sudah kembali tetapi belum. Inilah yang dicek
        // admin tiap pagi, jadi angkanya disebut di kepala halaman — bukan
        // ditemukan dengan membaca sepuluh baris satu per satu.
        $telat = collect($daftar)->filter(fn ($b) => ! empty($b['terlambat']) && empty($b['dikembalikan_pada']))->count();
    @endphp

    <style>
        /* Gaya khusus layar Sewa Kendaraan.

           Dasarnya bahasa rupa dasbor (partials/dasbor-gaya); di sini hanya
           yang tidak ada di sana. Inline, bukan lewat Vite: public/build masuk
           .gitignore dan tidak ikut ter-deploy. */

        /* ===== Saringan =====

           Patokannya .pd-saring di Pendaftaran Trip, titik demi titik: flex
           ber-container query, bukan grid berkolom tetap.

           Grid dua kolom yang dipakai sebelumnya lahir saat bilah ini cuma
           punya satu medan, dan petak keduanya diisi tombol tanpa label —
           separuh kartu berdiri kosong di sebelah kotak cari. Dengan flex,
           medan yang bertambah membagi barisnya sendiri tanpa template kolom
           yang harus ditulis ulang tiap kali. */
        .sw-saring {
            display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;
            container-type: inline-size; container-name: saring-penyewaan;
        }
        .sw-saring > .dsb-medan { flex: 1 1 100%; min-width: 0; }

        /* Dua-dua begitu kartunya cukup lebar. Empat medan sebaris di lebar
           ini menyisakan ±120px masing-masing, dan medan tanggal tidak muat
           menampilkan hh/bb/tttt di situ. */
        @container saring-penyewaan (min-width: 34rem) {
            .sw-saring > .dsb-medan { flex-basis: calc(50% - 6px); }
        }

        /* Kotak cari dua kali lebih lebar daripada medan pilihan: yang
           diketik di sana nama orang, bukan pilihan dari daftar. Sama dengan
           patokan .pd-saring. */
        @container saring-penyewaan (min-width: 58rem) {
            .sw-saring > .dsb-medan { flex: 1 1 11rem; }
            .sw-saring > .dsb-medan:first-child { flex: 2 1 20rem; }
        }

        /* ===== Pita ringkasan rentang =====

           Disalin dari .pd-ringkas di Pendaftaran Trip, termasuk dua keputusan
           yang di sana lahir dari pengukuran — bukan ditulis ulang dengan
           angka karangan sendiri. */

        /* Tanpa jarak bawah, pita ini menempel rapat ke kepala tabel dan
           "PENYEWA" terbaca seolah bagian dari pita, bukan judul kolom. */
        .sw-ringkas-wadah { padding-bottom: 14px; }

        .sw-ringkas {
            display: flex; align-items: center; gap: 13px; flex-wrap: wrap;
            padding: 13px 15px; border-radius: 14px;
            background: #f0f9ff; border: 1px solid #bae6fd;
            container-type: inline-size; container-name: ringkas-rentang;
        }
        .sw-ringkas-judul { display: flex; flex-direction: column; gap: 1px; flex: 0 1 auto; min-width: 0; }
        .sw-ringkas-judul > strong { font-size: .9rem; color: #0c4a6e; }
        .sw-ringkas-judul > span { font-size: .76rem; color: #0369a1; }

        .sw-ringkas-angka {
            flex: 1 1 22rem; min-width: 0;
            display: flex; flex-wrap: wrap; gap: 10px; margin-left: auto;
        }

        /* Basis yang SAMA, bukan lebar menurut isi: dengan basis sama dan
           flex-grow sama, tiap ubin pada satu baris berakhir selebar
           tetangganya — persis yang tidak terjadi kalau lebarnya mengikuti
           panjang angkanya. Dan di sini angkanya memang panjang tak seragam:
           "Rp 27.150.000" di sebelah "3". */
        .sw-ringkas-angka > span {
            flex: 1 1 7.5rem; min-width: 0;
            display: flex; flex-direction: column; gap: 1px;
            padding: 7px 11px; border-radius: 10px;
            background: #fff; border: 1px solid #bae6fd;
        }

        /* Satu ubin per baris begitu pitanya sesempit ponsel — bukan dua.
           Alasannya terukur di Pendaftaran Trip: pada jumlah ubin GANJIL yang
           terakhir duduk sendirian lalu melar dua kali lipat (beda 228px), dan
           satu-satunya hal yang dijanjikan kelompok ini — bahwa angkanya
           sebanding — justru hilang. */
        @container ringkas-rentang (max-width: 30rem) {
            .sw-ringkas-angka > span { flex-basis: 100%; }
        }

        .sw-ringkas-angka small {
            font-size: .68rem; font-weight: 700; letter-spacing: .04em;
            text-transform: uppercase; color: #0369a1;
        }

        /* tabular-nums: tanpa itu angka rupiah di empat ubin bersebelahan
           tidak pernah sejajar titik ribuannya. */
        .sw-ringkas-angka b {
            font-size: .95rem; color: #0c4a6e;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .sw-ringkas-angka b i { font-style: normal; font-weight: 600; opacity: .55; margin-left: 2px; }
        .sw-ringkas-angka b.is-denda { color: #b91c1c; }
        .sw-ringkas-angka b.is-perlu { color: #b45309; }
        .sw-ringkas-angka b.is-beres { color: #15803d; }

        /* ===== Bilah "sedang disaring" =====

           Sebentuk dengan .pd-catatan. Tombol "Tampilkan semua lagi" tinggal
           DI SINI, bukan jadi medan kedua di baris saringan.

           Di baris saringan ia satu-satunya benda tanpa label, jadi ia
           menuntut satu petak penuh untuk tombol selebar 205px dan menyisakan
           lubang di sebelah kotak cari. Cacat yang sama sudah diperbaiki
           lebih dulu di Pendaftaran Trip; layar ini masih mengulanginya.
           Di bilah ini ia menempel pada kalimat yang menerangkan kenapa ia
           ada. */
        .sw-catatan {
            display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 12px;
            padding: 9px 11px; border-radius: 10px; font-size: .8rem; line-height: 1.5;
            background: #fffbeb; border: 1px solid #fde68a; color: #92400e;
        }
        .sw-catatan > span { flex: 1 1 14rem; min-width: 0; }

        /* Ikon mengikuti baris pertama kalimatnya: sebagai benda sebaris ia
           duduk pada garis dasar huruf, bukan pada tepi atas bilahnya. */
        .sw-catatan > span > i.bi { margin-right: 6px; }
        .sw-catatan-aksi { flex: 0 0 auto; margin-left: auto; }

        /* Di lebar ponsel tombolnya selebar bilahnya: ditambat ke kanan, ia
           turun ke barisnya sendiri dan menyisakan separuh bilah kosong di
           kirinya. @media, bukan @container — bilah ini di luar .sw-saring. */
        @media (max-width: 575.98px) {
            .sw-catatan-aksi { width: 100%; margin-left: 0; justify-content: center; }
        }

        /* Kolom kendaraan diberi lebar terendah.

           Tanpanya "Avanza 2022 · AB 1234 CD" terbungkus jadi tiga baris
           sementara kolom di sebelahnya menyisakan ruang kosong — nama unit
           dan nomor polisinya justru yang dicari mata saat menyapu daftar.

           165px, dan JANGAN dinaikkan lagi.

           Diukur ulang 7 Des 2026 pada 1440px: 200px membuat tabelnya melebihi
           kartunya, dan yang terpotong di tepi kanan adalah kolom Aksi —
           tombol "Catat kembali" tinggal "Catat kembal", judul kolomnya
           tinggal "AK". Pembungkusnya memang bisa digulir mendatar, jadi tidak
           ada galat apa pun; tombolnya hanya tidak terlihat sampai ada yang
           kebetulan menggeser tabelnya.

           Akibatnya nama unit yang panjang turun dua baris. Itu pilihan yang
           sadar: dua baris nama masih terbaca, tombol yang hilang tidak. */
        .sw-tabel th.k-lebar, .sw-tabel td.k-lebar { min-width: 165px; }

        /* Kolom aksi tidak boleh terbungkus.

           165px pada kolom kendaraan sempat 190px, dan tabelnya melebihi
           kartunya sampai tombol di tepi kanan terpotong — terukur pada
           1440px. Dua patokan itu saling tarik; yang dipatok di sini kolom
           aksinya, supaya pelebaran berikutnya memakan ruang kolom lain
           dulu sebelum memakan tombol. */
        .sw-tabel td:last-child, .sw-tabel th:last-child { white-space: nowrap; }

        /* Penanda vendor di kolom kendaraan. Sengaja sekecil meta barisnya:
           ia keterangan, bukan tindakan — yang menuntut tindakan sudah punya
           tabnya sendiri di atas. */
        .sw-vendor { display: inline-flex; align-items: center; gap: 4px; font-weight: 600; }
        .sw-vendor i.bi { font-size: .9em; }
        .sw-vendor.is-kosong { color: #b45309; }

        /* Varian lembut untuk baris yang urusannya sudah selesai. */
        .sw-lanjut.is-lembut {
            background: #fff; border: 1px solid var(--dsb-tepi); color: #475569;
            box-shadow: none;
        }
        .sw-lanjut.is-lembut i.bi { color: #94a3b8; }
        @media (hover: hover) and (pointer: fine) {
            .sw-lanjut.is-lembut:hover { border-color: #cbd5e1; color: #1c1f26; }
        }

        /* ===== Tabel ===== */
        .sw-kaki { padding-top: 0; }
        .sw-tagihan { font-weight: 800; color: var(--dsb-tinta, #1c1f26); }

        /* ===== Pilih banyak ===== */
        /* Lebarnya diurus di blok >=768px bersama kolom lain: di bawah itu
           barisnya kartu berlabel, dan width pada anak flex di sana
           menyusutkan SEL-nya, bukan kolomnya. */
        .sw-tabel th.k-centang, .sw-tabel td.k-centang { text-align: center; }
        .sw-centang-kotak { width: 17px; height: 17px; accent-color: #7c3aed; cursor: pointer; }

        .sw-massal {
            display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
            margin: 0 0 12px; padding: 11px 14px;
            background: #faf8ff; border: 1px solid #ddd6fe; border-radius: 13px;
        }
        .sw-massal-jumlah { font-size: .84rem; font-weight: 800; color: #5b21b6; white-space: nowrap; }
        .sw-massal-jumlah i.bi { margin-right: 5px; }
        .sw-massal-pilih { width: auto; min-width: 150px; }

        /* Keterangan mengambil sisa baris di layar lebar, dan turun sendiri
           di layar sempit — bukan dipaksa sebaris sampai tombolnya tergencet. */
        .sw-massal-ket { flex: 1 1 240px; min-width: 0; font-size: .76rem; color: #6b7280; line-height: 1.5; }

        @media (max-width: 575.98px) {
            .sw-massal { gap: 8px; }
            .sw-massal-pilih { flex: 1 1 100%; }
            .sw-massal-ket { flex-basis: 100%; }
        }

        /* Keadaan uang di bawah angka tagihan: sebaris sendiri, sekecil meta
           barisnya. Sewarna dengan artinya, bukan sewarna semuanya — "Belum
           dibayar" yang sama kelabunya dengan "Lunas" berhenti terbaca. */
        .sw-lunas, .sw-sisa, .sw-belum {
            display: block; margin-top: 3px; font-size: .74rem; font-weight: 700;
            white-space: nowrap;
        }
        .sw-lunas { color: #047857; }
        .sw-lunas i.bi { margin-right: 3px; font-size: .9em; }
        .sw-sisa { color: #b45309; }
        .sw-belum { color: #94a3b8; }

        /* Titipan pemesan, di kolom PENYEWA bersama keterangan baris lainnya.

           Bukan di kolom Keadaan (164px, sudah dipenuhi kotak pilih status)
           dan bukan di kolom Tagihan (127px) walau ini angka uang: terukur,
           127px memecah "Titipan Rp 1.500.000 — menunggu dikembalikan" jadi
           EMPAT baris dan barisnya ikut menjulur. Yang dijelaskannya memang
           ORANGNYA — titipan menempel pada nomor WhatsApp, bukan pada
           pesanan — jadi tempatnya memang di sebelah namanya. */
        .sw-titipan {
            display: block; margin-top: 3px; font-size: .74rem; font-weight: 700;
            color: #0f766e;
        }
        .sw-titipan i.bi { margin-right: 3px; font-size: .9em; }
        /* Yang sudah dijanjikan kembali: warnanya bergeser, dan kalimatnya
           ikut. Uang yang sudah punya tujuan lain tidak boleh terbaca sebagai
           potongan yang tinggal dipakai. */
        .sw-titipan.is-janji { color: #9a3412; }
        /* Kelebihan bayar yang belum tercatat: kuning, sama dengan pita
           kelebihan bayar di halaman detail yang dituju. Lencana dan pita
           yang berbeda warna untuk satu hal yang sama membuat orang mencari
           sesuatu yang tidak ada di sana. */
        .sw-titipan.is-lebih { color: #92400e; }
        /* Penjelas jumlah pesanan yang berbagi titipan.

           Lahir dari keluhan 29 Des 2026 atas daftar pendaftaran: beberapa
           baris atas nama orang yang sama, semuanya berlencana angka yang
           sama, dan yang membaca menjumlahkannya. Dipasang di SINI juga —
           penanda yang cuma ada di salah satu daftar mengajari admin satu
           kesimpulan yang benar di satu layar dan salah di sebelahnya.

           Lebih redup dan tidak tebal: ia keterangan, bukan angka. */
        /* Kalimatnya sama persis dengan yang di daftar pendaftaran, termasuk
           bentuk pendeknya. Dua layar bersebelahan yang menyebut satu hal
           dengan dua kalimat berbeda membuat yang membaca mengira keduanya
           hal yang berbeda. */
        .sw-titipan-bersama {
            /* Tanpa titik pemisah "·" di depannya, 29 Des 2026. Titik itu
               benar untuk keterangan SEBARIS; di baris sendiri ia berdiri
               tanpa apa pun di kirinya untuk dipisahkan, dan terbaca sebagai
               butir daftar yang cuma satu. Yang memisahkannya di sini sudah
               barisnya sendiri — bobot dan kepekatan yang lebih rendah. */
            display: block; margin-top: 1px; font-weight: 600; opacity: .85;
        }

        /* Penanda "tidak ada tombol" pada baris batal. Sel yang dibiarkan
           hampa terbaca sebagai data yang belum terisi. */
        .sw-takada { color: #cbd5e1; font-weight: 700; }

        /* Tombol ubah: ikon saja, seukuran tombol ikon rumah (36px meja).
           Berlabel, ia mendorong kolom Aksi keluar kartu — sudah terjadi. */
        .sw-ubah-baris {
            display: inline-flex; align-items: center; justify-content: center;
            width: 36px; height: 36px; border-radius: 10px;
            border: 1px solid #e6eaf1; color: #64748b; background: #fff;
            text-decoration: none; flex-shrink: 0;
        }
        .sw-ubah-baris:hover { color: #7c3aed; border-color: #ddd6fe; background: #faf8ff; }
        @media (max-width: 991.98px) { .sw-ubah-baris { width: 40px; height: 40px; } }

        /* Pemilih keadaan di baris: dsb-isian yang dipendekkan, bukan
           .form-select-sm. Satu-satunya sisa Bootstrap di layar ini, dan
           kotak pilih yang bentuknya beda sendiri di tengah tabel terbaca
           sebagai kotak yang fungsinya juga beda. */
        .sw-isian-ringkas {
            min-height: 34px; padding: 5px 30px 5px 10px; font-size: .78rem;
            font-weight: 700;
        }
        /* nowrap + kolom yang cukup lebar untuk menampungnya.

           Tanpa keduanya angkanya patah di tengah — "+ denda Rp" di satu baris,
           "150.000" di baris berikutnya — dan itu persis angka yang paling
           tidak boleh salah dibaca di layar ini. */
        .sw-denda { display: block; margin-top: 2px; font-size: .74rem; font-weight: 700; color: #b91c1c; white-space: nowrap; }
        .sw-tabel th.k-tagihan, .sw-tabel td.k-tagihan { min-width: 142px; }

        /* Pil status dibuat selebar kolomnya, bukan selebar isinya: sederet
           pil yang panjangnya berbeda-beda terbaca sebagai daftar yang
           berantakan, padahal isinya cuma satu kata. */
        .sw-tabel .orcha-status-ringkas { min-width: 112px; }

        /* ===== HP =====
           TIDAK ada kolom yang disembunyikan lewat :nth-child.

           Nomor kolom adalah patokan yang diam-diam berubah arti: begitu satu
           kolom dilebur atau disisipkan, nomornya bergeser dan aturan yang
           dulu menyembunyikan "Mulai" berpindah menyembunyikan "Aksi" — tanpa
           galat dan tanpa uji yang merah. Master Harga pernah kehilangan tombol
           ubah & hapus persis begitu.

           Jadi yang dipakai kelas kolomnya (.k-sedang), dan bahasa rupa dasbor
           sudah mengurusnya: tersembunyi di layar menengah, lalu kembali
           sebagai baris berlabel di ponsel. Di sini cukup memastikan salinan
           samarnya tidak ikut berdiri dua kali. */
        @media (max-width: 767.98px) {
            .sw-tabel .dsb-tabel-samar { display: none !important; }

            /* Sel ponsel bawaannya satu baris flex tanpa wrap, dan isinya di
               sini kerap lebih dari satu benda: tanggal + jam + lencana telat,
               atau tagihan + dendanya. Tanpa wrap keduanya didorong keluar
               tepi kanan — terukur di 390px: "+ denda Rp 150.0…" dan tombol
               "Serah terim…" terpotong. Labelnya tetap di kiri lewat
               margin-right:auto, nilainya mengalir ke kanan dan turun baris
               bila tidak muat. */
            .sw-tabel tbody td { flex-wrap: wrap; justify-content: flex-end; }
            .sw-tabel tbody td[data-judul]::before { margin-right: auto; }
            /* Kelas, bukan :first-child — alasannya sama dengan lantai
               280px di bawah. Keduanya disebut karena keduanya memang rata
               kiri: centangnya kotak kecil, Penyewa blok tautan. */
            .sw-tabel tbody td.k-centang, .sw-tabel tbody td.k-penyewa { justify-content: flex-start; }

            /* Denda selalu turun baris sendiri: ia keterangan atas angka di
               atasnya, bukan angka kedua yang sejajar. */
            .sw-tabel .sw-denda { flex: 0 0 100%; text-align: right; }

            .sw-tabel .sw-aksi { width: 100%; justify-content: flex-end; flex-wrap: wrap; }
        }

        /* Nomor telepon TIDAK boleh patah.

           Terlihat di tangkapan 1440px: "0895-4217-" di satu baris dan "35441"
           di baris berikutnya. Nomor yang terbelah salah dibaca saat diketik
           ulang ke telepon, dan salah tersalin saat diblok dengan tetikus —
           dua kesalahan yang tidak meninggalkan jejak apa pun selain panggilan
           yang tidak nyambung. Ia juga yang menaikkan tinggi seluruh barisnya. */
        .sw-wa { display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }

        /* Salinan kolom diurus bersama kolomnya di blok @container di bawah:
           keduanya harus berpatokan pada hal yang SAMA, kalau tidak ada lebar
           yang menulis tanggalnya dua kali dan lebar lain yang tidak menulisnya
           sama sekali. Dulu di sini ada aturan @media (min-width: 992px) yang
           menebak kapan kolomnya hilang; tebakan itulah yang salah. */

        /* Salinan penanda vendor mewarisi warna peringatannya, TIDAK display-nya.

           Memakai .sw-vendor apa adanya di sini sudah dicoba dan salah:
           display:inline-flex miliknya menimpa display:none milik
           .dsb-tabel-samar — kedua pemilih sama kuat dan gaya layar ini
           dimuat belakangan — sehingga penandanya terbit di SEMUA lebar dan
           tertulis dua kali berdampingan pada 1440px. Terukur: tinggi baris
           naik 86px → 93px tanpa satu pun keterangan baru. */
        .sw-salin-vendor { color: #b45309; font-weight: 600; }
        .sw-salin-vendor i.bi { font-size: .9em; }

        /* Penanda vendor sebaris, dengan alasan yang sama: "Vendor belum
           dicarikan" terbelah jadi dua baris di kolom selebar 165px, dan itu
           sendirian menambah satu baris tinggi pada setiap pesanan yang
           vendornya memang belum dicari — yaitu baris yang paling banyak. */
        .sw-vendor { white-space: nowrap; }

        /* ===== Pembagian lebar kolom (hanya saat benar-benar tabel) =====

           Sebelum ini tidak ada satu kolom pun yang dipatok selain min-width,
           jadi seluruh sisa lebar jatuh ke kolom Keadaan — kolom yang isinya
           satu pil selebar 128px. Akibatnya terlihat di 1440px: ada lubang
           kosong selebar jari di antara pil keadaan dan tombol aksinya,
           sementara kolom Penyewa di sebelah kiri begitu sempit sampai nomor
           WhatsApp-nya patah dua.

           Caranya bukan menetapkan persen untuk semuanya — itu menuntut
           dihitung ulang setiap kali ada kolom ditambah. Yang dipatok cukup
           kolom yang isinya memang setetap itu (tanggal, angka, pil, tombol):
           width:1% membuatnya menyusut ke isinya, dan seluruh sisa lebar
           otomatis jatuh ke dua kolom yang isinya tulisan orang.

           Dibatasi ke >=768px: di bawah itu barisnya bukan tabel lagi
           melainkan kartu berlabel, dan width pada anak flex di sana
           menyusutkan selnya alih-alih kolomnya. */
        @media (min-width: 768px) {
            /* ===== Kolom dilepas menurut lebar KARTUNYA, bukan lebar layar ====

               Ini cacat yang paling mahal di layar ini, dan @media tidak akan
               pernah bisa memperbaikinya. Terukur pada potret statis:

                   layar  1024px → kartu 929px
                   layar  1200px → kartu 800px   ← MENYEMPIT
                   layar  1366px → kartu 964px
                   layar  1440px → kartu 1038px

               Kartunya MENYUSUT 129px saat layar MELEBAR dari 1024 ke 1200,
               karena di situlah sidebar terbit. Dan persis di lebar itu juga
               bahasa rupa dasbor mengembalikan kolom Kendaraan (.k-lebar,
               min 215px), sebab aturannya @media (max-width: 1199.98px).
               Jadi pada 1200px tabel kehilangan 129px ruang dan menambah satu
               kolom 215px dalam satu langkah: butuh 1248px di dalam 800px, dan
               448px paling kanan — SELURUH kolom Aksi, satu-satunya tombol
               baris ini — hanya bisa dicapai dengan menggeser tabel ke samping.
               Terukur di lima lebar: geser 45 / 104 / 448 / 284 / 210px.

               Yang menentukan muat atau tidak adalah lebar KARTU, dan hanya
               @container yang bisa menanyakannya. Ambangnya bukan selera,
               melainkan jumlah min-width kolom yang tampil pada bentuk itu
               (diukur, lihat tiap angka di bawah).

               revert, bukan table-cell: .k-sedang juga dipakai pada <span>
               label di dalam tombol Aksi — label itu ikut hilang saat kolom
               tanggalnya hilang, dan itu memang yang diinginkan (tombolnya
               tinggal ikon, 178px → 68px). table-cell akan merusak span-nya. */
            .sw-bungkus { container-type: inline-size; container-name: swtabel; }

            /* Bawaan di >=768px: dua kolom terlebar DILEPAS, salinannya yang
               berdiri. Bentuk tersempit — Penyewa + Tagihan + Keadaan + tombol
               ikon — butuh 649px, dan kartu tersempit yang masih berbentuk
               tabel (layar 768px) menyediakan 681px. */
            .sw-tabel .k-lebar, .sw-tabel .k-sedang { display: none; }
            .sw-tabel .dsb-tabel-samar { display: inline-flex; }

            /* Lantai 720px milik tabel dasbor dilepas di layar ini.

               Angka itu menjaga tabel enam kolom supaya kolomnya tidak remuk,
               dan benar untuk tabel yang kolomnya tetap. Di sini kolomnya
               dilepas lebih dulu, jadi bentuk tersempit cuma butuh 649px —
               sementara lantainya memaksa 720px ke dalam kartu selebar 681px
               pada layar 768px. Terukur: geser 39px, persis selisihnya, dan
               satu-satunya yang digeser adalah lantai itu sendiri. */
            .sw-tabel { min-width: 0; }

            /* Lima kolom butuh 280+198+147+170+178 = 973px — diukur, bukan
               dijumlah dari min-width (pil keadaan 112px duduk di dalam sel
               ber-padding 14px, jadi kolomnya 170px). Ambangnya 980px: pernah
               960px, dan pada layar 1366px kartunya 964px — lolos ambang,
               tetap kurang 9px. Ambang yang lebih rendah daripada kebutuhannya
               bukan toleransi, melainkan cacat yang sama dalam ukuran kecil.

               980px -> 1020px sejak ada kolom centang. Diukur ulang pada
               bentuk lima kolom: 29+280+198+142+164+201 = 1014px. Ambang lama
               980px lebih RENDAH daripada kebutuhannya, jadi kartu selebar
               980-1013px melepas kolom Dipakai lalu menggulir — cacat yang
               sama persis dengan yang dilarang kalimat di atas, cuma 34px. */
            @container swtabel (min-width: 1020px) {
                .sw-tabel .k-sedang { display: revert; }
                .sw-tabel .sw-salin-dipakai { display: none; }
            }

            /* Enam kolom butuh 973+200 = 1173px. Di bawah itu nama unit dan
               penanda "vendor belum dicarikan" pindah ke baris meta — bukan
               lenyap: itu janji bahasa rupa dasbor, dan melanggarnya pernah
               membuat nama unit tidak ada di mana pun pada 1024px.

               1180px -> 1220px, alasan yang sama: enam kolom kini
               1014+200 = 1214px. Terukur pada layar 1600px (kartu 1198px)
               sebelum diperbaiki: tabel 1214px, geser 16px. */
            @container swtabel (min-width: 1220px) {
                .sw-tabel .k-lebar { display: revert; }
                .sw-tabel .sw-salin-unit, .sw-tabel .sw-salin-vendor { display: none; }
            }

            .sw-tabel th.k-sedang, .sw-tabel td.k-sedang,
            .sw-tabel th.k-tagihan, .sw-tabel td.k-tagihan,
            .sw-tabel th.k-keadaan, .sw-tabel td.k-keadaan,
            .sw-tabel th:last-child, .sw-tabel td:last-child { width: 1%; }

            /* Kolom centang: 29px, bukan 45px.

               Padding baris dasbor 14px kiri-kanan, jadi kotak centang 17px
               menempati kolom 45px — 28px di antaranya ruang kosong di kolom
               yang isinya memang cuma satu kotak. Terukur pada 768px, 45px itu
               yang mengubah tabel 699px (sudah 18px lebih lebar daripada
               kartunya) jadi 744px. Dipangkas ke 6px kiri-kanan: 29px, hemat
               16px di SETIAP lebar, dan kotaknya tetap berjarak dari tepi
               kartu. Sasaran sentuhnya tidak terpengaruh — di layar sentuh
               barisnya kartu berlabel, bukan tabel. */
            .sw-tabel th.k-centang, .sw-tabel td.k-centang {
                width: 1%; padding-left: 6px; padding-right: 6px;
            }

            /* Nama unit "Medium Bus Pariwisata" + barisan metanya patah tiga
               baris pada 165px. 215px memuat metanya dalam dua baris, dan
               sisanya tetap mengalir ke kolom Penyewa karena kolom lain sudah
               menyusut ke isinya.

               200px, turun dari 215px: enam kolom butuh 973+215 = 1188px,
               sementara kartu pada layar 1600px — layar terlebar yang lazim
               dipakai di kantor ini — cuma 1198px. Selisih 10px itu akan
               memutuskan kolom Kendaraan terbit atau tidak, dan memutuskannya
               dengan cara yang tidak bisa ditebak siapa pun yang membaca
               kodenya. 200px membuat kebutuhannya 1173px, jadi ambang 1180px
               punya jarak yang sama dengan ambang lima kolom. */
            .sw-tabel th.k-lebar, .sw-tabel td.k-lebar { min-width: 200px; }

            /* Kolom pertama dipatok, karena width:1% saja tidak cukup.

               Pada tabel ber-layout auto, width:1% cuma SARAN: browser tetap
               membagi menurut isi, dan isi kolom pertama boleh membungkus —
               jadi ia yang mengalah, bukan kolom tanggal yang isinya tidak
               bisa patah. Hasilnya di 1024px kolom pertama cuma ~245px dan
               salinan unitnya pecah dua baris.

               280px, turun dari 340px. 340px diukur saat kolom Dipakai masih
               ikut berdesakan di 1024px; sesudah kolom itu pindah ke baris meta
               menurut lebar kartunya, desakan itu tidak ada lagi, dan 340px
               berubah dari penyelamat jadi 60px yang menahan tabel supaya tidak
               muat. Yang dijaga 280px tetap sama: nomor WhatsApp dan kode
               pesanan tidak patah.

               Dipatok lewat KELAS, bukan :first-child. Aturan ini dulu memang
               :first-child, dan itu benar selama kolom Penyewa yang pertama.
               Begitu kolom centang disisipkan di depannya, lantai 280px pindah
               ke kolom selebar 40px: terukur pada 1440px, kolom centang jadi
               280px, kolom Penyewa jatuh ke 152px, dan tabelnya 1136px di
               dalam kartu 1038px — 98px paling kanan, termasuk sebagian kolom
               Aksi, hanya bisa dicapai dengan menggeser tabel ke samping.
               240px terbuang di kolom yang isinya satu kotak centang.

               Ini persis cacat yang sudah diperingatkan di blok ponsel di atas
               ("kolom dilebur atau disisipkan, nomornya bergeser"); di sana
               nth-child sudah diganti kelas, di sini :first-child terlewat. */
            .sw-tabel th.k-penyewa, .sw-tabel td.k-penyewa { min-width: 280px; }

            /* ===== Kartu paling sempit: lantai lebarnya DILEPAS =====

               Pada layar 768px kartunya 681px, dan di situ tabelnya menggulir
               63px — sebagian kolom Aksi hanya bisa dicapai dengan menggeser
               tabel ke samping. Diukur terpisah supaya sebabnya tidak dikira:

                   sekarang              744px di dalam 681px → geser 63px
                   tanpa kolom centang   699px di dalam 681px → geser 18px

               Jadi 18px-nya SUDAH ADA sebelum kolom centang; kolom centang
               menambah 45px di atasnya. Angka "649px" di komentar bawaan blok
               ini sudah basi.

               Yang menuntut kelebihan itu bukan isinya melainkan dua lantai
               min-width. Lebar alami tiap kolom pada 768px, diukur dengan
               semua lantai dilepas:

                   centang 45 + Penyewa 232 + Tagihan 127 + Keadaan 164
                   + Aksi 113 = 681px — persis selebar kartunya

               Lantai Penyewa 280px (+48) dan Tagihan 142px (+15) = 63px,
               persis kelebihannya. Dan kedua lantai itu memang tidak ada
               gunanya di lebar ini: keduanya dipasang untuk melawan width:1%
               di kartu LEBAR, tempat sisa lebar harus diarahkan ke kolom yang
               isinya tulisan orang. Di kartu sempit semua kolom sudah menyusut
               ke isinya, jadi lantainya tidak mengarahkan apa pun — ia cuma
               memaksa lebar yang tidak ada.

               Ambang 760px, bukan 744px: dengan kolom centang 29px kebutuhan
               berlantai turun ke 728px, dan 760 memberi jarak yang sama
               dengan dua ambang di bawahnya.

               LETAKNYA PALING BAWAH, dan itu bukan selera. Kekhususannya sama
               persis dengan lantai yang dilepasnya (satu kelas + satu elemen),
               jadi yang menang adalah yang belakangan di berkas. Ditaruh di
               atas, blok ini kalah tanpa satu pun galat: terukur pada 768px,
               kolom Penyewa tetap 280px dan tabelnya tetap menggulir 32px. */
            @container swtabel (max-width: 759.98px) {
                .sw-tabel th.k-penyewa, .sw-tabel td.k-penyewa,
                .sw-tabel th.k-tagihan, .sw-tabel td.k-tagihan { min-width: 0; }
            }
        }

        .sw-aksi { display: inline-flex; align-items: center; gap: 7px; justify-content: flex-end; }
        .sw-lanjut {
            display: inline-flex; align-items: center; gap: 6px;
            height: 34px; padding: 0 12px;
            border: 0; border-radius: 10px;
            background: #7c3aed; color: #fff;
            font-size: .78rem; font-weight: 700; line-height: 1;
            text-decoration: none; white-space: nowrap;
        }
        .sw-lanjut:hover { background: #6d28d9; color: #fff; }
        .sw-lanjut > i.bi { font-size: .88rem; line-height: 1; }
        .sw-lanjut > i.bi::before { display: block; line-height: 1; }
    </style>

    <div class="dsb">
        @include('livewire.pages.admin.orcha.partials.tab-pemesanan')

        {{-- Kepala persis sebentuk dengan Pendaftaran Trip dan Bukti
             Pembayaran: judul + tanggal + satu kalimat di kiri, tombolnya di
             kanan.

             Cip "Mode Orcha Journey" DIBUANG. Bilah samping sudah menyebutnya,
             bilah tab tepat di atas kepala ini sudah menyebut "Pesanan Masuk",
             dan label ketiga di antara keduanya cuma menunda mata sampai ke
             judulnya. Dua tab tetangganya juga tidak memakainya.

             Tombolnya pindah ke .dsb-hero-aksi. Di dalam blok teks ia duduk di
             bawah kalimat, rata kiri — satu-satunya tombol di seluruh admin
             yang letaknya begitu, jadi admin yang pindah dari tab sebelah
             mencarinya di kanan dan tidak menemukannya. --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Sewa Kendaraan</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        {{-- Kalimatnya diperbarui: sejak ada tombol "Catat sewa",
                             daftar ini tidak lagi hanya berisi pesanan dari
                             website. Keterangan yang bertahan padahal isinya sudah
                             berubah membuat admin mengira pesanan teleponnya
                             hilang. --}}
                        Pemesanan sewa dari website Orcha, dan yang dicatat sendiri dari telepon atau WhatsApp.
                    </span>
                </p>

                {{-- Cip jumlah & telat DIBUANG dari sini.

                     Keduanya kini ada di kartu tab, lengkap dengan angkanya —
                     dan dua tempat untuk satu angka adalah dua angka yang
                     suatu saat berbeda. Yang di tab lebih benar pula: ia
                     dihitung dari seluruh data, sedangkan cip "telat" di sini
                     hanya menghitung baris di halaman yang sedang tampil. --}}
            </div>

            <div class="dsb-hero-aksi">
                {{-- Pintu masuk satu-satunya ke rekap pembatalan. Laporan yang
                     tidak punya tautan dari layar yang dipakai sehari-hari
                     tidak pernah dibuka — alasan yang susah payah diminta
                     saat membatalkan berhenti jadi angka yang dibaca siapa
                     pun. Tetap "lembut": satu tindakan utama per layar. --}}
                <a href="{{ route('admin.orcha.penyewaan.rekap-batal') }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #dc2626">
                    <i class="bi bi-x-octagon"></i><span>Kenapa batal</span>
                </a>
                <a href="{{ route('admin.orcha.penyewaan.baru') }}" wire:navigate
                    class="dsb-tombol is-utama">
                    <i class="bi bi-plus-lg"></i><span>Catat sewa</span>
                </a>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== TAB ==================

             Dua kelompok, dan pemisahannya disengaja: yang atas cara MELIHAT
             daftar, yang bawah DAFTAR PEKERJAAN. Digabung, "Belum kembali"
             tenggelam jadi salah satu pilihan menonton — padahal ia
             satu-satunya yang uangnya bisa hilang kalau didiamkan.

             Menggantikan pemilih status yang lama. Pemilih menyembunyikan
             enam pilihan di balik satu kotak dan tidak pernah menyebut berapa
             isinya; kartu berangka menjawab "ada pekerjaan di sana atau
             tidak" tanpa ditekan dulu. --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="k-12">
                    <div class="pt-grup-deret">
                        @foreach ($grupTab as [$judulGrup, $ketGrup, $kunciGrup])
                            <nav class="pt-grup" aria-label="{{ $judulGrup }}">
                                <div class="pt-grup-kepala">
                                    <span class="pt-grup-judul">{{ $judulGrup }}</span>
                                    <span class="pt-grup-ket">{{ $ketGrup }}</span>
                                </div>
                                <div class="pt-kartu-deret" style="--n: {{ count($kunciGrup) }}">
                                    @foreach ($kunciGrup as $kunci)
                                        @php
                                            [$label, $ikon, $warna] = $tabs[$kunci];
                                            $angka = $jumlahTab[$kunci] ?? null;
                                            $iniAktif = $tabAktif === $kunci;
                                        @endphp
                                        <button type="button" wire:click="setTab('{{ $kunci }}')" style="--c: {{ $warna }}"
                                            class="pt-kartu-tab {{ $iniAktif ? 'is-aktif' : '' }} {{ $angka === 0 ? 'is-nol' : '' }}"
                                            aria-pressed="{{ $iniAktif ? 'true' : 'false' }}">
                                            <span class="pt-kartu-ikon"><i class="bi {{ $ikon }}"></i></span>
                                            <span class="pt-kartu-teks">
                                                {{-- Angkanya hilang, bukan jadi "0", bila Orcha
                                                     belum mengirimnya: nol yang keliru lebih buruk
                                                     daripada tidak ada angka sama sekali. --}}
                                                <span class="pt-kartu-angka">
                                                    {{ $angka === null ? '–' : (999 < $angka ? '999+' : number_format($angka, 0, ',', '.')) }}
                                                </span>
                                                <span class="pt-kartu-label">{{ $label }}</span>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </nav>
                        @endforeach
                    </div>
                </div>

                {{-- ================== SARINGAN ==================
                     Statusnya sudah pindah ke tab; yang tinggal di sini
                     pertanyaan yang tidak bisa dijawab tab: siapa orangnya,
                     kapan dipakai, dan mau dilihat dari mana urutannya. --}}
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="sw-saring">
                            <div class="dsb-medan">
                                <label class="dsb-label" for="sw-cari">Cari penyewa</label>
                                @include('livewire.pages.admin.orcha.partials.cari', [
                                    'petunjuk' => 'Nama, nomor WhatsApp, kode, atau unitnya',
                                    'rupa' => 'dsb',
                                ])
                            </div>

                            {{-- Rentang pemakaian, dua medan berdampingan.

                                 Menyaring yang BERSINGGUNGAN dengan rentangnya,
                                 bukan yang mulai di dalamnya: sewa lima hari yang
                                 berangkat akhir bulan masih berjalan sepanjang awal
                                 bulan berikutnya, dan unitnya memang sedang di luar
                                 pada minggu yang sedang ditanyakan. Aturannya hidup
                                 di Orcha; di sini cuma dikirim.

                                 Keduanya boleh diisi sendiri-sendiri — "dari" saja
                                 berarti sejak tanggal itu sampai kapan pun. --}}
                            <div class="dsb-medan">
                                <label class="dsb-label" for="sw-dari">Dipakai dari</label>
                                <input type="date" id="sw-dari" class="dsb-isian"
                                    wire:model.live="dari" max="{{ $sampai ?: '' }}">
                            </div>

                            <div class="dsb-medan">
                                <label class="dsb-label" for="sw-sampai">Sampai</label>
                                <input type="date" id="sw-sampai" class="dsb-isian"
                                    wire:model.live="sampai" min="{{ $dari ?: '' }}">
                            </div>

                            {{-- Pemilih urutan, berlabel dan bertulisan penuh.

                                 Sebelum ini urutan daftar terkunci pada yang terbaru
                                 memesan, dan pertanyaan "mana yang paling dekat
                                 dipakai" cuma bisa dijawab dengan membuka halaman
                                 satu per satu. --}}
                            <div class="dsb-medan">
                                <label class="dsb-label" for="sw-urut">Urutkan</label>
                                <select id="sw-urut" wire:model.live="urut" class="dsb-isian">
                                    @foreach ($pilihanUrut as $kunci => $label)
                                        <option value="{{ $kunci }}" @selected($urut === $kunci)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Bilah "sedang disaring", beserta tombol pembersihnya —
                             sebentuk dengan Pendaftaran Trip.

                             Tombolnya DULU jadi medan kedua di baris saringan di
                             atas, dan di sana ia satu-satunya benda tanpa label: ia
                             menuntut satu petak penuh dan menyisakan lubang di
                             sebelah kotak cari. Di sini ia menempel pada kalimat
                             yang menerangkan kenapa ia ada.

                             Kalimatnya menyebut AKIBATNYA, bukan sekadar "ada
                             saringan": angka di kepala daftar ikut tersaring, jadi
                             "3 pemesanan" di bawah bukan jumlah seluruhnya. --}}
                        @if ($adaSaringan)
                            <div class="sw-catatan">
                                <span>
                                    <i class="bi bi-funnel-fill"></i>
                                    Daftar sedang disaring — jumlah di bawah menghitung yang
                                    lolos saringan saja, bukan seluruh pemesanan sewa.
                                </span>

                                <button type="button" wire:click="bersihkanSaringan"
                                    class="dsb-tombol is-lembut sw-catatan-aksi">
                                    <i class="bi bi-arrow-counterclockwise"></i><span>Tampilkan semua lagi</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== DAFTAR ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    {{-- Kepala daftar seperti Pesanan Toko: nama tab yang
                         sedang menyala, lalu berapa isinya. Judul tetap
                         ("Pemesanan Sewa") tidak memberi tahu apa pun yang
                         belum terbaca dari tabnya. --}}
                    <div class="pt-daftar-kepala" style="--c: {{ $warnaTab }}">
                        <div class="pt-daftar-judul">
                            <b>{{ $tabs[$tabAktif][0] ?? 'Semua' }}</b>
                            <span>
                                @if ($jumlah > 0)
                                    {{ number_format($jumlah, 0, ',', '.') }} pemesanan
                                    @if ($tabAktif === 'telat')
                                        — sudah lewat tenggat dan belum dicatat kembali.
                                        Dendanya berjalan terus, dan unitnya belum bisa disewakan lagi.
                                    @endif
                                @else
                                    Belum ada isinya
                                @endif
                            </span>
                        </div>
                    </div>

                    {{-- ===== Pita ringkasan rentang =====

                         Sebentuk dengan .pd-ringkas di Pendaftaran Trip, dan
                         terbit dengan syarat yang sama: hanya saat daftarnya
                         sudah dipersempit. Di sana per rombongan, di sini per
                         rentang pemakaian. Orcha yang memutuskan — ia tidak
                         mengirim meta.rentang kalau tak ada tanggal diminta,
                         karena menjumlahkan seluruh sewa yang pernah ada
                         menghasilkan angka yang tidak bisa dipakai memutuskan
                         apa pun.

                         Angkanya menjawab RENTANGNYA, bukan daftar yang sedang
                         tampil: saringan cari dan tab sengaja tidak ikut. Yang
                         batal juga tidak ikut — pesanan yang dibatalkan bukan
                         uang, dan minggu yang banyak batalnya akan terbaca
                         seperti minggu yang ramai.

                         Tidak satu pun angkanya mengulang kartu tab di atas
                         ("Belum kembali", "Belum ada vendor"). Cip jumlah &
                         telat pernah dibuang dari kepala layar ini persis
                         karena itu: dua tempat untuk satu angka adalah dua
                         angka yang suatu saat berbeda. --}}
                    @if ($ringkasanRentang)
                        @php
                            $tglPita = fn ($t) => $t
                                ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('j M Y')
                                : null;

                            $mulaiPita = $tglPita($ringkasanRentang['dari'] ?? null);
                            $sampaiPita = $tglPita($ringkasanRentang['sampai'] ?? null);

                            // Satu batas saja tetap sebuah rentang, dan
                            // kalimatnya harus tetap terbaca sebagai kalimat.
                            $labelPita = match (true) {
                                $mulaiPita && $sampaiPita => $mulaiPita.' → '.$sampaiPita,
                                (bool) $mulaiPita => 'Sejak '.$mulaiPita,
                                default => 'Sampai '.$sampaiPita,
                            };
                        @endphp

                        <div class="dsb-kartu-isi sw-ringkas-wadah">
                            <div class="sw-ringkas">
                                <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-calendar-range"></i></span>

                                <div class="sw-ringkas-judul">
                                    <strong>Dipakai {{ $labelPita }}</strong>
                                    <span>
                                        {{ number_format($ringkasanRentang['pemesanan'], 0, ',', '.') }} pemesanan,
                                        yang batal tidak dihitung
                                    </span>
                                </div>

                                <div class="sw-ringkas-angka">
                                    <span>
                                        <small>Sewa</small>
                                        <b>Rp {{ number_format($ringkasanRentang['sewa'], 0, ',', '.') }}</b>
                                    </span>

                                    {{-- Merah hanya kalau memang ada dendanya. Denda
                                         Rp 0 yang tetap merah membuat merahnya
                                         berhenti berarti di baris berikutnya. --}}
                                    <span>
                                        <small>Denda</small>
                                        <b class="{{ $ringkasanRentang['denda'] > 0 ? 'is-denda' : '' }}">
                                            Rp {{ number_format($ringkasanRentang['denda'], 0, ',', '.') }}
                                        </b>
                                    </span>

                                    <span>
                                        <small>Tagihan</small>
                                        <b>Rp {{ number_format($ringkasanRentang['tagihan'], 0, ',', '.') }}</b>
                                    </span>

                                    {{-- Sebuah HITUNGAN, bukan uang, dan itu disengaja:
                                         menjumlahkan untung dari sebagian pesanan saja
                                         sementara tagihannya dari semuanya menghasilkan
                                         dua angka yang tidak bisa dibandingkan. --}}
                                    <span>
                                        <small>Modal belum dicatat</small>
                                        <b class="{{ $ringkasanRentang['modal_kosong'] > 0 ? 'is-perlu' : 'is-beres' }}">
                                            {{ number_format($ringkasanRentang['modal_kosong'], 0, ',', '.') }}
                                            @if ($ringkasanRentang['modal_kosong'] > 0)<i>pesanan</i>@endif
                                        </b>
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($daftar === [])
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi {{ $adaSaringan ? 'bi-funnel' : 'bi-truck' }}"></i></span>
                            <p class="dsb-kosong-judul">
                                {{ $adaSaringan ? 'Tidak ada pemesanan yang cocok' : 'Belum ada pemesanan sewa' }}
                            </p>
                            <p class="dsb-kosong-ket">
                                {{ $adaSaringan
                                    ? 'Coba ubah kata kunci atau statusnya.'
                                    : 'Pemesanan yang dikirim lewat formulir di website Orcha akan muncul di sini.' }}
                            </p>
                        </div>
                    @else
                        {{-- ===== Bilah untuk yang dicentang =====

                             Muncul hanya saat ada yang dicentang. Bilah yang
                             selalu ada memakan tinggi di tiap kunjungan untuk
                             pekerjaan yang jarang — dan di 390px itu mendorong
                             baris pertama keluar pandangan.

                             "Batal" sengaja TIDAK ada di pilihannya: tiap
                             pembatalan sewa wajib menyebut sebabnya, dan sebab
                             yang disalin dua puluh kali membuat rekap "Kenapa
                             Sewa Batal" menghitung satu kejadian sebagai dua
                             puluh — lalu dipakai menilai vendor. --}}
                        @if ($dipilih !== [])
                            <div class="sw-massal">
                                <span class="sw-massal-jumlah">
                                    <i class="bi bi-check2-square"></i>
                                    {{ count($dipilih) }} pesanan dicentang
                                </span>

                                <select class="dsb-isian sw-isian-ringkas sw-massal-pilih"
                                    wire:model="keadaanMassal"
                                    aria-label="Keadaan untuk pesanan yang dicentang">
                                    <option value="" @selected($keadaanMassal === '')>Jadikan…</option>
                                    @foreach ($pilihanKeadaanMassal as $kunci => $label)
                                        <option value="{{ $kunci }}" @selected($keadaanMassal === (string) $kunci)>{{ $label }}</option>
                                    @endforeach
                                </select>

                                <button type="button" class="dsb-tombol is-utama"
                                    wire:click="ubahKeadaanMassal" wire:target="ubahKeadaanMassal"
                                    wire:loading.attr="disabled">
                                    <i class="bi bi-check-lg"></i><span>Terapkan</span>
                                </button>

                                <button type="button" class="dsb-tombol is-lembut"
                                    style="--ikon: #64748b" wire:click="kosongkanPilihan">
                                    <i class="bi bi-x-lg"></i><span>Lepas semua</span>
                                </button>

                                {{-- Pesanan yang sudah batal tidak ikut berubah, dan
                                     itu disebutkan SEBELUM ditekan — bukan cuma di
                                     balasan sesudahnya. --}}
                                <span class="sw-massal-ket">
                                    Yang sudah batal dilewati. Membatalkan tetap satu per satu,
                                    karena sebabnya harus disebut.
                                </span>
                            </div>
                        @endif

                        <div class="dsb-tabel-bungkus sw-bungkus">
                            <table class="dsb-tabel sw-tabel">
                                <thead>
                                    <tr>
                                        {{-- ENAM kolom, bukan tujuh.

                                             "Mulai" dan "Kembali" berdiri sendiri-sendiri
                                             membuat tabelnya lebih lebar daripada layar:
                                             terukur 1440px, tombol Aksi terpotong di tepi
                                             kanan dan judul kolomnya ikut hilang. Keduanya
                                             memang satu hal — rentang pemakaian — dan
                                             dibaca begitu juga oleh orang. --}}
                                        <th class="k-centang">
                                            {{-- Mencentang SELURUH yang tampil, bukan
                                                 seluruh hasil saringan: mencentang lintas
                                                 halaman berarti admin menekan "terapkan"
                                                 pada baris yang tidak pernah ia lihat. --}}
                                            @php $idTampil = collect($daftar)->pluck('id')->all(); @endphp
                                            <input type="checkbox" class="sw-centang-kotak"
                                                aria-label="Centang semua yang tampil"
                                                wire:click="pilihSemuaTampil({{ json_encode($idTampil) }})"
                                                @checked($dipilih !== [] && count(array_diff(
                                                    collect($idTampil)->map(fn ($i) => (string) $i)->all(),
                                                    $dipilih
                                                )) === 0)>
                                        </th>
                                        <th class="k-penyewa">Penyewa</th>
                                        <th class="k-lebar">Kendaraan</th>
                                        <th class="k-sedang">Dipakai</th>
                                        <th class="k-tagihan" style="text-align: right;">Tagihan</th>
                                        <th class="k-keadaan">Keadaan</th>
                                        <th style="text-align: right;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($daftar as $baris)
                                        @php
                                            $sudahKembali = ! empty($baris['dikembalikan_pada']);
                                            $telatBaris = ! $sudahKembali && ! empty($baris['terlambat']);

                                            // Warna ikonnya mengikuti KEADAAN unitnya, bukan
                                            // status administratifnya: yang dicari admin saat
                                            // menyapu daftar adalah unit mana yang belum pulang.
                                            $warnaIkon = $telatBaris ? '#dc2626' : ($sudahKembali ? '#16a34a' : '#0284c7');
                                            $urlDetail = route('admin.orcha.penyewaan.detail', $baris['id']);
                                            $tgl = fn ($t, $f = 'd M Y') => $t
                                                ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat($f)
                                                : null;
                                        @endphp
                                        <tr wire:key="penyewaan-{{ $baris['id'] }}"
                                            @class(['is-tanda' => $telatBaris])
                                            @if ($telatBaris) style="--c: #dc2626" @endif>
                                            <td class="k-centang" data-judul="Centang">
                                                <input type="checkbox" class="sw-centang-kotak"
                                                    value="{{ $baris['id'] }}" wire:model.live="dipilih"
                                                    aria-label="Centang pesanan {{ $baris['kode'] }}">
                                            </td>

                                            <td class="k-penyewa">
                                                <a wire:navigate href="{{ $urlDetail }}" class="dsb-tabel-utama">
                                                    <span class="dsb-ikon is-kecil" style="--c: {{ $warnaIkon }}"><i class="bi bi-truck-front-fill"></i></span>
                                                    <span class="dsb-tabel-teks">
                                                        <span class="dsb-tabel-judul">{{ $baris['nama'] }}</span>
                                                        <span class="dsb-tabel-meta">
                                                            <span class="dsb-lencana is-abu">{{ $baris['kode'] }}</span>
                                                            {{-- Nomornya SELALU terlihat, bukan .dsb-tabel-samar.

                                                                 Samar sengaja disembunyikan di layar lebar — tempatnya
                                                                 untuk salinan kolom yang memang sudah tampil di
                                                                 sebelahnya. Nomor WhatsApp tidak punya kolom sendiri,
                                                                 jadi menyamarkannya berarti ia hilang sama sekali di
                                                                 desktop, padahal itu yang dipakai menghubungi penyewa. --}}
                                                            <span class="sw-wa"><i class="bi bi-whatsapp"></i>{{ $baris['whatsapp'] }}</span>
                                                            {{-- ===== Salinan kolom yang menghilang =====

                                                                 Bahasa rupa dasbor menjanjikan satu hal tentang kolom
                                                                 yang disembunyikan: "yang disembunyikan selalu punya
                                                                 salinan di baris meta, jadi tidak ada informasi yang
                                                                 lenyap bersama kolomnya". Layar ini melanggarnya.

                                                                 .dsb-tabel-samar terbit tepat pada 768–1199,98px — band
                                                                 yang sama persis dengan band tersembunyinya .k-lebar,
                                                                 yaitu kolom KENDARAAN. Tetapi yang ditaruh di sini
                                                                 tanggalnya, milik .k-sedang yang baru hilang di bawah
                                                                 992px. Akibatnya terukur pada 1024px: nama unitnya
                                                                 TIDAK ADA di mana pun pada barisnya — tidak ada cara
                                                                 tahu pesanan itu Bus OH 1526 atau Brio — sementara
                                                                 tanggalnya tertulis DUA KALI berdampingan.

                                                                 Jadi salinan unit yang duduk di sini, dan salinan
                                                                 tanggal diberi kelasnya sendiri supaya hanya terbit
                                                                 saat kolom Dipakai benar-benar hilang. --}}
                                                            <span class="dsb-tabel-samar sw-salin-unit"><i class="bi bi-truck-front"></i>{{ $baris['kendaraan']['nama'] }} · {{ $baris['kendaraan']['transmisi'] }} · {{ $baris['durasi_label'] }}</span>
                                                            {{-- Penanda vendor ikut hilang bersama kolomnya, dan itu
                                                                 penanda yang menuntut tindakan — bukan keterangan. --}}
                                                            @if (! ($baris['milik_sendiri'] ?? false)
                                                                && ! data_get($baris, 'vendor.nama')
                                                                && ! in_array($baris['status'] ?? '', ['selesai', 'batal'], true))
                                                                <span class="dsb-tabel-samar sw-salin-vendor"><i class="bi bi-building-exclamation"></i>Vendor belum dicarikan</span>
                                                            @endif
                                                            <span class="dsb-tabel-samar sw-salin-dipakai"><i class="bi bi-calendar-event"></i>{{ $tgl($baris['tanggal_mulai']) ?: '—' }} → {{ $tgl($baris['tanggal_selesai']) ?: '—' }}</span>

                                                            {{-- Titipan pemesan — pintu semi-otomatis ketiga.

                                                                 Tombol "Pakai titipan" sudah berdiri di halaman
                                                                 detail; yang belum ada adalah cara mengetahui
                                                                 pesanan MANA yang perlu dibuka. Tanpa penanda ini
                                                                 jawabannya "buka semuanya satu per satu", yang
                                                                 berarti tidak ada yang melakukannya — dan pelanggan
                                                                 menyetor ulang penuh sementara titipannya
                                                                 menggantung.

                                                                 DI KOLOM PENYEWA, bukan di kolom Tagihan, walau ini
                                                                 angka uang. Terukur: kolom Tagihan 127px memecah
                                                                 "Titipan Rp 1.500.000 — menunggu dikembalikan" jadi
                                                                 EMPAT baris dan barisnya ikut menjulur. Kolom ini
                                                                 sudah memuat baris-baris keterangan sepanjang
                                                                 "Vendor belum dicarikan" dalam satu baris, dan yang
                                                                 dijelaskan penanda ini memang ORANGNYA — titipan
                                                                 menempel pada nomor WhatsApp, bukan pada pesanan.

                                                                 Pesanan BATAL tidak menyebutnya: tidak ada yang akan
                                                                 dibayar dari titipan itu. --}}
                                                            {{-- Kelebihan bayar yang belum tercatat. Dua daftar, satu
                                                                 perlakuan — lihat lencana yang sama di daftar trip. --}}
                                                            @if ($this->kelebihanBelumDicatat($baris) && ($baris['status'] ?? '') !== 'batal')
                                                                <span class="sw-titipan is-lebih"
                                                                    title="Uang yang masuk untuk pesanan ini {{ $baris['kelebihan']['nominal_teks'] ?? '' }} lebih banyak daripada tagihannya, dan kelebihan itu belum tercatat sebagai titipan siapa pun. Buka pesanannya, lalu pakai tombol Simpan jadi titipan di pita kuningnya."><i class="bi bi-cash-stack"></i>{{ 'Kelebihan bayar '.($baris['kelebihan']['belum_dicatat_teks'] ?? '') }}
                                                                    <span class="sw-titipan-bersama">belum jadi titipan</span></span>
                                                            @endif

                                                            {{-- Lencana titipan hanya pada pesanan yang MASIH bertagihan:
                                                                 pada yang lunas, tidak ada yang bisa dibayar dari titipan. --}}
                                                            @if ($this->tawariTitipan($baris) && ($baris['status'] ?? '') !== 'batal')
                                                                @if ($baris['titipan']['minta_kembali'] ?? false)
                                                                    <span class="sw-titipan is-janji"
                                                                        title="Angka ini milik PEMESANNYA, bukan pesanan ini. Pemesan punya titipan {{ $baris['titipan']['nominal_teks'] }}, tetapi sudah minta uangnya dikembalikan. Tanyakan dulu sebelum dipakai untuk pesanan ini.{{ $this->riwayatTitipanTeks($baris['titipan'] ?? []) }}{{ $this->titipanBersamaTeks($this->kunciPemesan($baris), $pesananPerPemesan) }}"><i class="bi bi-piggy-bank-fill"></i>{{ 'Titipan pemesan '.$baris['titipan']['nominal_teks'] }} — menunggu dikembalikan
                                                                        @if (($pesananPerPemesan[$this->kunciPemesan($baris)] ?? 1) > 1)
                                                                            <span class="sw-titipan-bersama">satu titipan, {{ (int) $pesananPerPemesan[$this->kunciPemesan($baris)] }} pesanan</span>
                                                                        @endif</span>
                                                                @else
                                                                    <span class="sw-titipan"
                                                                        title="Angka ini milik PEMESANNYA, bukan pesanan ini. Pemesan punya titipan {{ $baris['titipan']['nominal_teks'] }} yang masih bisa dipakai, dari {{ (int) $baris['titipan']['jumlah'] }} setoran.{{ $this->riwayatTitipanTeks($baris['titipan'] ?? []) }}{{ $this->titipanBersamaTeks($this->kunciPemesan($baris), $pesananPerPemesan) }} Buka pesanannya, lalu pakai tombol Pakai titipan di kartu uangnya."><i class="bi bi-piggy-bank-fill"></i>{{ 'Titipan pemesan '.$baris['titipan']['nominal_teks'] }}
                                                                        @if (($pesananPerPemesan[$this->kunciPemesan($baris)] ?? 1) > 1)
                                                                            <span class="sw-titipan-bersama">satu titipan, {{ (int) $pesananPerPemesan[$this->kunciPemesan($baris)] }} pesanan</span>
                                                                        @endif</span>
                                                                @endif
                                                            @endif
                                                        </span>
                                                    </span>
                                                </a>
                                            </td>

                                            <td class="k-lebar" data-judul="Kendaraan">
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ $baris['kendaraan']['nama'] }}</span>
                                                    <span class="dsb-tabel-meta">
                                                        <span>{{ $baris['kendaraan']['transmisi'] }} · {{ $baris['durasi_label'] }} · {{ $baris['dengan_sopir'] ? 'dengan sopir' : 'lepas kunci' }}</span>
                                                    </span>

                                                    {{-- Dari mana unitnya.

                                                         Daftar ini sudah punya tab "Belum ada
                                                         vendor", tetapi barisnya sendiri tidak
                                                         pernah menyebut vendor — jadi satu-
                                                         satunya cara tahu adalah membuka
                                                         pesanannya satu per satu, persis
                                                         pekerjaan yang hendak dihemat tabnya.

                                                         Unit milik sendiri tidak diberi penanda
                                                         apa pun: ia tidak punya vendor, dan
                                                         lencana "—" cuma menambah benda yang
                                                         harus diabaikan mata. --}}
                                                    @if (! ($baris['milik_sendiri'] ?? false))
                                                        <span class="dsb-tabel-meta">
                                                            @if (data_get($baris, 'vendor.nama'))
                                                                <span class="sw-vendor">
                                                                    <i class="bi bi-building"></i>
                                                                    {{ data_get($baris, 'vendor.nama') }}
                                                                </span>
                                                            @elseif (! in_array($baris['status'] ?? '', ['selesai', 'batal'], true))
                                                                <span class="sw-vendor is-kosong">
                                                                    <i class="bi bi-building-exclamation"></i>
                                                                    Vendor belum dicarikan
                                                                </span>
                                                            @endif
                                                        </span>
                                                    @endif
                                                </span>
                                            </td>

                                            {{-- Satu kolom untuk rentangnya.

                                                 Tenggat pengembalian tetap yang paling tebal
                                                 di dalamnya — itu yang dicek admin tiap pagi
                                                 untuk tahu unit mana yang seharusnya sudah
                                                 kembali — tetapi tanggal mulainya tidak
                                                 pantas memakan kolom sendiri selebar itu. --}}
                                            <td class="k-sedang" data-judul="Dipakai">
                                                @if ($baris['tanggal_selesai'])
                                                    <span class="dsb-tabel-angka">
                                                        {{ $tgl($baris['tanggal_mulai'], 'd M') ?: '—' }}
                                                        &rarr;
                                                        {{ $tgl($baris['tanggal_selesai']) }}
                                                    </span>
                                                    <span class="dsb-tabel-samar">
                                                        {{ $baris['jam_mulai'] ?: '—' }}–{{ $baris['jam_selesai'] ?: '—' }}
                                                    </span>
                                                    @if ($sudahKembali)
                                                        <span class="dsb-lencana is-hijau">
                                                            <i class="bi bi-check-circle-fill"></i>
                                                            kembali {{ $tgl($baris['dikembalikan_pada'], 'd M, H:i') }}
                                                        </span>
                                                    @elseif ($telatBaris)
                                                        <span class="dsb-lencana is-merah">
                                                            <i class="bi bi-exclamation-triangle-fill"></i>
                                                            telat {{ \App\Support\LamaTerlambat::ringkas((int) $baris['terlambat_menit']) }}
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="dsb-tabel-angka">{{ $tgl($baris['tanggal_mulai']) ?: '—' }}</span>
                                                    <span class="dsb-tabel-samar">tanggal kembalinya belum diisi</span>
                                                @endif
                                            </td>

                                            <td class="k-tagihan" style="text-align: right;" data-judul="Tagihan">
                                                <span class="dsb-tabel-angka sw-tagihan">
                                                    {{ $baris['estimasi_biaya'] ? 'Rp '.number_format($baris['estimasi_biaya'], 0, ',', '.') : '—' }}
                                                </span>
                                                @if (($baris['total_denda'] ?? 0) > 0)
                                                    <span class="sw-denda">+ denda Rp {{ number_format($baris['total_denda'], 0, ',', '.') }}</span>
                                                @endif

                                                {{-- Berapa yang SUDAH masuk, di baris yang sama.

                                                     Saringan "Baru bayar DP" sudah lama ada, tetapi
                                                     barisnya sendiri tidak pernah menyebut sisanya —
                                                     jadi admin menyaring pesanan yang baru DP lalu
                                                     membuka satu per satu hanya untuk tahu kurang
                                                     berapa. Angkanya sudah ikut di tiap baris sejak
                                                     pencatatan pembayaran ada; yang belum cuma
                                                     menggambarnya.

                                                     Yang batal tidak menyebut sisa apa pun: tidak ada
                                                     yang ditagih, dan "Sisa Rp 500.000" pada pesanan
                                                     batal adalah tagihan yang tidak pernah ada. --}}
                                                @php $tg = $baris['tagihan'] ?? null; @endphp
                                                @if ($tg && ($baris['status'] ?? '') !== 'batal')
                                                    @if ($tg['lunas'] ?? false)
                                                        <span class="sw-lunas"><i class="bi bi-check-circle-fill"></i>Lunas</span>
                                                    @elseif ((int) ($tg['sudah'] ?? 0) > 0)
                                                        <span class="sw-sisa">Sisa {{ $tg['sisa_teks'] ?? '—' }}</span>
                                                    @else
                                                        <span class="sw-belum">Belum dibayar</span>
                                                    @endif
                                                @endif

                                            </td>

                                            <td class="k-keadaan" data-judul="Status">
                                                {{-- Bila daftar statusnya TIDAK sampai, yang digambar
                                                     tulisannya — bukan kotak pilih kosong.

                                                     Daftar itu datang dari /rujukan milik Orcha, dan
                                                     saat Orcha sedang tidak bisa dihubungi
                                                     rujukan() mengembalikan senarai kosong. Kotak
                                                     pilih tanpa satu pun pilihan tergambar sebagai
                                                     pil berwarna yang benar-benar kosong: statusnya
                                                     lenyap dari layar tanpa satu pun kalimat yang
                                                     menjelaskan sebabnya, dan admin membacanya
                                                     sebagai data yang hilang.

                                                     Statusnya sendiri selalu ada — ia datang bersama
                                                     barisnya, bukan dari rujukan. --}}
                                                @if ($pilihanStatus === [])
                                                    <span class="orcha-status-diam" data-status="{{ $baris['status'] }}"
                                                        title="Daftar status belum bisa diambil dari Orcha, jadi statusnya belum bisa diubah dari sini.">
                                                        <i class="bi bi-wifi-off"></i>
                                                        {{ App\Support\LabelKeadaanSewa::label($baris) }}
                                                    </span>
                                                @else
                                                    {{-- Konfirmasi dulu.

                                                         Pemilih ini duduk di jalur jempol saat
                                                         menggulir, dan "Batal" di dalamnya
                                                         melepas unitnya dari jadwal — tindakan
                                                         yang tidak bisa dibatalkan dengan
                                                         memilih ulang.

                                                         Nilainya dikembalikan saat dibatalkan;
                                                         pemilih yang tetap menampilkan pilihan
                                                         baru padahal tidak tersimpan adalah
                                                         kebohongan yang bertahan sampai halaman
                                                         dimuat ulang. Pola yang sama dipakai
                                                         Pendaftaran Trip. --}}
                                                    <select class="dsb-isian sw-isian-ringkas orcha-status-ringkas"
                                                        data-status="{{ $baris['status'] }}"
                                                        data-lunas="{{ App\Support\LabelKeadaanSewa::tertutup($baris) ? '1' : '0' }}"
                                                        aria-label="Ubah keadaan {{ $baris['kode'] }}"
                                                        x-data="{ semula: @js($baris['status']) }"
                                                        x-on:change="
                                                            const pilih = $event.target;
                                                            const label = pilih.options[pilih.selectedIndex].text.trim();
                                                            if (await window.orchaKonfirmasi(@js($baris['nama']) + ' diubah keadaannya menjadi ' + label + '.', { judul: 'Ubah keadaan?', tombol: 'Ya, ubah' })) {
                                                                semula = pilih.value;
                                                                $wire.ubahStatus(@js((int) $baris['id']), pilih.value);
                                                            } else {
                                                                pilih.value = semula;
                                                            }
                                                        ">
                                                        {{-- Dirakit PER BARIS, bukan sekali untuk
                                                             seluruh tabel: "DP Masuk" dibacakan
                                                             "Sudah dibayar" hanya pada pesanan yang
                                                             tagihannya memang sudah tertutup, dan satu
                                                             daftar bersama akan mengatakannya pada
                                                             baris yang belum lunas juga. Kuncinya
                                                             tetap dp_masuk — yang terkirim saat
                                                             dipilih tidak berubah. --}}
                                                        @foreach (App\Support\LabelKeadaanSewa::pilihan($pilihanStatus, $baris) as $kunci => $label)
                                                            <option value="{{ $kunci }}" @selected($baris['status'] === $kunci)>
                                                                {{ $label }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                            </td>

                                            <td style="text-align: right;">
                                                <span class="sw-aksi">
                                                    {{-- Tombol ikon "lihat detail" DIBUANG dari sini.

                                                         Nama penyewanya di kolom pertama sudah
                                                         menjadi tautan ke halaman yang sama, jadi
                                                         ikon ini mengulang jalan yang sudah ada —
                                                         sambil memakan 44px yang membuat tombol
                                                         sebelahnya terpotong di tepi kartu. Dua
                                                         jalan ke satu tempat juga membuat admin
                                                         yang awam ragu apakah keduanya berbeda. --}}
                                                    {{-- Tautan biasa, bukan tombol Livewire. Lembarnya kini
                                                         halaman tersendiri, jadi membukanya tidak bergantung
                                                         pada JavaScript yang harus hidup lebih dulu di
                                                         halaman daftar. --}}
                                                    {{-- Tombolnya menyebut LANGKAH BERIKUTNYA baris ini,
                                                         bukan nama layarnya.

                                                         Sebelumnya "Serah terima" berwarna utama di SETIAP
                                                         baris — termasuk yang unitnya sudah pulang dan
                                                         urusannya selesai. Sederet tombol utama yang
                                                         semuanya menuntut perhatian sama saja dengan tidak
                                                         ada yang menuntut perhatian, dan untuk admin yang
                                                         tidak setiap hari memakai aplikasi, itu yang
                                                         membuat ia menekan yang salah.

                                                         Yang batal tidak diberi tombol sama sekali:
                                                         tidak ada unit yang diserahterimakan. --}}
                                                    @if (($baris['status'] ?? '') !== 'batal')
                                                        {{-- Ubah: koreksi yang paling sering, dan sampai
                                                             sekarang tidak ada jalannya sama sekali —
                                                             pesanan sewa hanya bisa dibatalkan lalu
                                                             dicatat ulang. Ikon saja; tombol berlabel
                                                             kedua akan mendorong kolomnya keluar kartu,
                                                             dan itu sudah pernah terjadi di sini.

                                                             TIDAK untuk pesanan batal. Catatan pesanan
                                                             batal adalah buktinya: layar "Kenapa Sewa
                                                             Batal" dan rekap vendor membacanya untuk
                                                             menjawab "apa yang dibatalkan, dan kenapa",
                                                             dan jawabannya berubah diam-diam kalau
                                                             isinya masih bisa ditulis ulang sesudahnya.
                                                             Orcha menolaknya juga (422) — menyembunyikan
                                                             tombol BUKAN pengamannya. --}}
                                                        <a href="{{ route('admin.orcha.penyewaan.detail', $baris['id']) }}?ubah=1"
                                                            wire:navigate class="sw-ubah-baris"
                                                            title="Betulkan jadwal, harga, atau data penyewanya"
                                                            aria-label="Ubah pesanan {{ $baris['kode'] }}">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>

                                                        <a href="{{ route('admin.orcha.penyewaan.serah-terima', $baris['id']) }}"
                                                            wire:navigate
                                                            class="{{ $sudahKembali ? 'sw-lanjut is-lembut' : 'sw-lanjut' }}"
                                                            title="{{ $sudahKembali
                                                                ? 'Lihat atau betulkan catatan serah terima & dendanya'
                                                                : 'Catat unit ini kembali, sekalian dendanya kalau ada' }}">
                                                            <i class="bi {{ $sudahKembali ? 'bi-clipboard-check' : 'bi-box-arrow-in-left' }}"></i>
                                                            <span class="k-sedang">
                                                                {{ $sudahKembali ? 'Lihat catatannya' : 'Catat kembali' }}
                                                            </span>
                                                        </a>
                                                    @else
                                                        {{-- Penanda, bukan sel kosong.

                                                             Keputusan tidak memberi tombol di sini
                                                             betul — tidak ada unit yang
                                                             diserahterimakan pada pesanan batal, dan
                                                             isinya tidak boleh diubah lagi. Yang salah
                                                             selnya dibiarkan HAMPA: terbaca sebagai
                                                             data yang belum terisi, dan alat ukur
                                                             menandainya selKosong=1 di 390 maupun 1440.

                                                             Tanda ini sempat berdiri BERSAMA tombol
                                                             pensil, dan itu satu sel yang berkata "ada
                                                             tindakan" dan "tidak ada tindakan"
                                                             sekaligus. Sekarang ia benar-benar
                                                             sendirian. --}}
                                                        <span class="sw-takada">—</span>
                                                    @endif
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="dsb-kartu-isi sw-kaki">
                            @include('livewire.pages.admin.orcha.partials.paginasi')
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
