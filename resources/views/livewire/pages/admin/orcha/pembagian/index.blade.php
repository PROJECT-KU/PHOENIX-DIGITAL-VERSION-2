@section('title')
Bagi Kursi & Kamar || lemon
@stop

<div>
    {{-- Partial gaya WAJIB disertakan, bukan diandaikan sudah ada.

         Layout templateindex tidak memuat bahasa rupa dsb-* sendiri; tiap layar
         yang memakainya menyertakannya. Tanpa tiga baris ini halaman tetap
         terbuka 200 dengan isi yang benar dan rupa yang hilang seluruhnya —
         galat yang tidak pernah muncul di log. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    {{-- Kartu angka memakai bahasa rupa yang SAMA dengan Pesanan Toko
         (.pt-kartu-tab). Empat kotak .dsb-stat selebar layar penuh — bentuk
         lama layar ini — menyisakan petak putih sepanjang separuh layar untuk
         empat angka yang masing-masing dua digit. --}}
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    {{-- <style> telanjang: layout templateindex tidak punya satu pun stack,
         jadi gaya yang didorong ke sana tidak pernah ikut tergambar. --}}
    <style>
        /* ===== Empat kartu angka berjajar =====
           Bahasa rupa dasbor hanya menyediakan .is-dua dan .is-tiga, dan
           .dsb-deret polos adalah satu kolom — empat kartu lalu menumpuk
           setinggi layar, sehingga angka yang harus dibandingkan satu sama lain
           ("8 dari 22 kursi") tidak pernah terlihat bersamaan. */
        .pbg-angka { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }

        /* ===== Tiga langkah =====
           Penunjuk urutan, bukan tab: isinya memang perlu terlihat bersamaan
           saat membagi. Yang sudah beres menyala hijau sendiri. */
        /* ===== Tiga langkah: tiga kolom atau satu, tidak pernah 2 + 1 =====

           auto-fit menghitung kolom dari lebar, dan pada kartu selebar
           ~690–800px ia memberi DUA — langkah ketiga lalu duduk sendirian
           dengan satu petak kosong di sebelahnya. Tiga hanya habis dibagi
           tiga dan satu. */
        .pbg-langkah {
            display: grid; gap: 10px; margin: 0; padding: 0; list-style: none;
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .pbg-langkah-wadah { container-type: inline-size; container-name: langkah-pembagian; }

        @container langkah-pembagian (max-width: 48rem) {
            .pbg-langkah { grid-template-columns: minmax(0, 1fr); }
        }
        .pbg-langkah > li {
            display: flex; align-items: flex-start; gap: 11px;
            padding: 13px 15px; border-radius: 14px;
            background: #fff; border: 1px solid var(--dsb-tepi);
        }
        .pbg-langkah strong { display: block; font-size: .88rem; color: var(--dsb-tinta); }
        .pbg-langkah small { display: block; margin-top: 2px; font-size: .76rem; line-height: 1.5; color: var(--dsb-redup); }
        .pbg-langkah-no {
            flex-shrink: 0; width: 26px; height: 26px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            background: #f1f5f9; color: #94a3b8; font-size: .8rem; font-weight: 800;
        }
        .pbg-langkah > li.is-kini { border-color: #a78bfa; background: #faf5ff; }
        .pbg-langkah > li.is-kini .pbg-langkah-no { background: #7c3aed; color: #fff; }
        .pbg-langkah > li.is-beres { border-color: #bbf7d0; background: #f0fdf4; }
        .pbg-langkah > li.is-beres .pbg-langkah-no { background: #16a34a; color: #fff; }
        .pbg-langkah > li.is-beres strong { color: #15803d; }

        /* ===== Daftar peserta: kepingan yang bisa dipilih =====
           Dua ketukan, bukan seret-lepas: pilih orangnya, lalu ketuk kursi atau
           kamarnya. Seret-lepas tidak bisa dipakai di ponsel, dan pembagian ini
           justru sering dikerjakan sambil berdiri. */
        /* Tingginya DIBATASI, lalu bergulir sendiri.

           Rombongan enam puluh orang membuat kolom ini menjulang jauh di atas
           petak kursinya, dan bahasa rupa dasbor menyamakan tinggi kartu yang
           bersebelahan — petaknya lalu duduk di pojok kiri atas sebuah kartu
           setinggi dua layar. Bergulir sendiri juga menjaga kepala kartunya
           ("Ketuk satu nama…") tetap terlihat sambil memilih. */
        .pbg-orang-deret {
            display: flex; flex-wrap: wrap; gap: 8px;
            max-height: 340px; overflow-y: auto; padding-right: 4px;
        }

        /* Daftar nama MENGISI kartunya, bukan dipatok 340px.

           Rak dasbor meregangkan kartu yang bersebelahan, dan petak kursi 44
           kursi setinggi ~860px sementara daftarnya berhenti di 340px —
           terukur 530px petak putih di dasar kartu nama pada 1280px, 574px
           pada 1600px.

           Angka 340px itu sendiri yang keliru di sini: ia menahan daftar yang
           SEHARUSNYA sepanjang kartunya. Rombongan 40 orang tetap menggulir,
           tetapi menggulirnya di dalam ruang setinggi kartu, bukan di dalam
           jendela sepertiga kartu dengan dua pertiga sisanya kosong.

           Hanya di ≥1200px, yaitu lebar tempat kedua kartu benar-benar
           bersebelahan. Di bawah itu keduanya bertumpuk, dan daftar tanpa
           batas akan mendorong petak kursinya satu layar penuh ke bawah —
           persis jarak dua ketukan yang susunan ini dibuat untuk menghapus. */
        @media (min-width: 1200px) {
            .pbg-kartu-peserta { display: flex; flex-direction: column; }
            .pbg-kartu-peserta > .dsb-kartu-isi {
                flex: 1; min-height: 0; display: flex; flex-direction: column;
            }
            .pbg-kartu-peserta .pbg-orang-deret {
                flex: 1; min-height: 0; max-height: none; align-content: flex-start;
            }
        }

        /* ===== Seret & lepas =====

           PENAMBAH, bukan pengganti. Ketuk-lalu-ketuk tetap jalan apa adanya,
           dan itu bukan kehati-hatian berlebih: seret-lepas HTML5 tidak jalan
           di layar sentuh sama sekali, sementara layar ini justru dipakai di
           tablet. Kalau seret menggantikan ketuk, fiturnya hilang persis di
           perangkat yang paling sering memakainya.

           Kunci yang sedang diseret disimpan di window, bukan di dataTransfer.
           Bukan kemalasan: peramban SENGAJA menutup isi dataTransfer selama
           dragover demi privasi, jadi sasaran tidak bisa membaca apa yang
           sedang dibawa sampai dilepas — padahal yang dibutuhkan di dragover
           cuma "ada yang dibawa atau tidak". */
        .pbg-orang.is-diseret, .pbg-kursi.is-diseret { opacity: .45; }
        .pbg-kursi.is-sasaran, .pbg-kamar.is-sasaran {
            border-color: #7c3aed; border-style: solid;
            box-shadow: 0 0 0 2px rgba(124, 58, 237, .22);
        }

        /* Petunjuk seret hanya muncul pada perangkat BERTETIKUS.
           Menuliskannya tanpa syarat berarti menjanjikan ke pengguna tablet
           sesuatu yang tidak akan terjadi apa pun yang ia coba. */
        .pbg-petunjuk-seret { display: none; }
        @media (hover: hover) and (pointer: fine) {
            .pbg-petunjuk-seret { display: inline; }
        }

        /* Satu nama satu baris penuh. Sebagai keping yang menyusut mengikuti
           panjang namanya, tepi kanan daftarnya compang-camping dan sasaran
           ketuknya ikut berubah-ubah per baris — padahal justru ketukan itu
           yang dipakai berulang-ulang di layar ini. */
        .pbg-kartu-peserta .pbg-orang { width: 100%; }

        /* Ringkasan armada & kamar saat panelnya tertutup. */
        /* Bilah Bagi Otomatis: tombolnya MELAR, centangnya di ujung kanan.

           Dulu ketiganya selebar tulisannya dan centangnya ditambat kanan
           (ms-auto), jadi di antara keduanya menganga 733px pada 1600px —
           petak kosong terlebar di layar ini, tepat di kartu yang paling
           sering dipakai.

           Basis flex-nya SAMA supaya ketiganya sama lebar: flex-grow saja
           membagi sisa ruang, bukan lebarnya, dan tombol bertulisan panjang
           tetap lebih lebar daripada tetangganya. */
        .pbg-bagi-bilah { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .pbg-bagi-bilah > .dsb-tombol { flex: 1 1 11rem; min-width: 0; justify-content: center; }
        /* Centangnya BERBENTUK sama dengan tombol di sebelahnya.

           Sebagai tulisan telanjang ia jadi satu-satunya benda di baris itu
           yang tanpa bingkai dan tanpa tinggi yang sama — tiga pil besar lalu
           sepotong teks, dan teks itu terbaca sebagai sisa yang lupa
           dirapikan, bukan sebagai pilihan yang bisa ditekan.

           Tingginya 44px, sama dengan .dsb-tombol: bukan ditebak melainkan
           disalin dari aturannya, supaya tetap sejajar kalau tombolnya
           berubah tinggi suatu hari.

           Keadaan TERCENTANG diberi tint ungu — tanpa itu satu-satunya
           penanda bahwa ia menyala adalah kotak centang 16px, dan pilihan
           yang akibatnya menimpa pekerjaan tangan orang tidak boleh
           bergantung pada tanda sekecil itu. */
        .pbg-bagi-timpa {
            flex: 1 1 15rem; min-width: 0; margin-left: auto;
            display: inline-flex; align-items: center; justify-content: center; gap: 9px;
            height: 44px; padding: 0 14px;
            border: 1px solid var(--dsb-tepi); border-radius: 12px; background: #fff;
            font-size: .82rem; font-weight: 600; line-height: 1.25;
            color: var(--dsb-redup); cursor: pointer;
            transition: border-color .18s ease, background .18s ease, color .18s ease;
        }
        .pbg-bagi-timpa:has(input:checked) {
            border-color: #c4b5fd; background: #faf5ff; color: #5b21b6;
        }
        .pbg-bagi-timpa > input { flex: 0 0 auto; }

        /* Di kartu sempit tulisannya boleh dua baris: dipaksa setinggi 44px
           ia terpotong, dan yang hilang justru kata "sendiri" yang membedakan
           artinya. */
        @media (max-width: 575.98px) {
            .pbg-bagi-timpa {
                margin-left: 0; flex: 1 1 100%;
                height: auto; min-height: 44px; padding: 9px 14px;
                justify-content: flex-start;
            }
        }

        /* Kendaraan DI ATAS Kamar, bertumpuk — bukan berdampingan.
           Diminta pemilik proyek, dan sebabnya terukur: berdampingan, kolom
           Kendaraan 736px lebar untuk 146px isi di 1600px. Memberi kiri
           lebar seukuran isinya menutup lubang itu, tapi hanya untuk kasus
           1 bus; pada 2 bus lawan 20 kamar kolom kanan jadi tiga baris dan
           ruang di bawah dua keping bus menganga lagi. 2 lawan 20 tidak
           pernah seimbang berdampingan. Bertumpuk, tiap kelompok memakai
           SELURUH lebar kartu — tidak ada kolom yang disisakan, berapa pun
           perbandingan isinya.

           Yang DIBAYAR: tingginya naik. Terukur pada 1 bus + 10 kamar,
           86px di 1600 melawan 55px berdampingan; pada 2 bus + 20 kamar,
           126px melawan 95px. Itu harga yang disetujui pemilik proyek —
           ruang kosong di bawah satu baris penuh terbaca sebagai jeda,
           ruang kosong di samping kolom tetangga terbaca sebagai lubang.

           Labelnya SEBARIS dengan kepingnya. Bukan karena lebih pendek —
           itu dugaan saya dan ternyata SALAH saat diukur: label di atas
           115px melawan 126px di 1280 (kepingnya dapat lebar penuh,
           barisnya berkurang satu), tapi 154px melawan 126px di 1600.
           Tingginya praktis seri, jadi yang menentukan bacaannya: sebaris,
           tiap kelompok satu baris "Kendaraan: …" yang labelnya menempel
           pada kepingnya. Di atas, kartunya jadi empat blok teks beruntun
           dan pasangan label–keping hanya ditahan oleh kedekatan.

           Garis putus-putus memisahkan keduanya. Tanpa pemisah, dua baris
           berlabel kecil yang warnanya sama terbaca sebagai satu daftar
           panjang, dan keping kamar pertama tampak masih milik Kendaraan. */
        .pbg-fasil-ringkas { display: flex; flex-direction: column; }
        .pbg-fasil-grup {
            display: flex; align-items: baseline; gap: 12px;
            min-width: 0; padding: 10px 0;
        }
        .pbg-fasil-grup:first-child { padding-top: 0; }
        .pbg-fasil-grup:last-child { padding-bottom: 0; }
        .pbg-fasil-grup + .pbg-fasil-grup { border-top: 1px dashed var(--dsb-tepi); }
        .pbg-fasil-label {
            flex: 0 0 5.25rem; margin: 0;
            font-size: .68rem; font-weight: 800; letter-spacing: .04em;
            text-transform: uppercase; color: var(--dsb-redup);
        }
        .pbg-fasil-keping { flex: 1 1 auto; min-width: 0; display: flex; flex-wrap: wrap; gap: 7px; }
        .pbg-fasil-belum { font-size: .78rem; color: var(--dsb-redup); }

        /* Media query ini WAJIB berada SESUDAH aturan dasarnya, bukan di
           blok @media yang sudah ada di atas. Media query tidak menambah
           kekhususan: ditaruh lebih dulu, `gap: 12px` pada aturan dasar
           menimpanya dan seluruh blok ini mati diam-diam. Sudah terjadi —
           ketahuan karena di 390px label masih terukur sebaris (g0 memakai
           242px: label 84 + jarak 12 + keping 146), bukan karena dibaca.

           Di 390px lebar isi kartu cuma 313px. Label sebaris menyisakan
           ±217px untuk kepingnya, dan satu keping bus saja 146px — keping
           kedua pasti turun, dan nama kamar panjang ("Anggrek Belakang")
           pecah. Label naik ke atas supaya kepingnya dapat 313px penuh. */
        @media (max-width: 575.98px) {
            .pbg-fasil-grup { flex-wrap: wrap; gap: 6px; }
            .pbg-fasil-label { flex: 1 0 100%; }
        }

        /* Bilah "belum tersimpan" di badan kartu armada. Bentuknya sengaja
           sama dengan .pbg-fasil-kaki di panel terbukanya — keduanya
           menjawab pertanyaan yang sama ("ini sudah tersimpan belum?"),
           jadi mereka tidak boleh terlihat seperti dua hal berbeda. */
        .pbg-fasil-awas-simpan {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 14px;
            padding: 12px 15px;
            border-radius: 13px;
            background: #fffbeb;
            border: 1px solid #fde68a;
        }
        .pbg-fasil-awas-teks {
            flex: 1 1 260px;
            min-width: 0;
            font-size: .82rem;
            line-height: 1.5;
            color: #78350f;
        }
        /* Satu beda satu baris. Bentuk pertama merangkainya jadi satu kalimat
           bercetak tebal, dan di 390px dua beda berarti tujuh baris tebal
           beruntun — terbaca sebagai paragraf, bukan sebagai daftar yang bisa
           dicocokkan satu per satu dengan apa yang barusan diubah. */
        .pbg-fasil-awas-daftar {
            margin: 0;
            padding-left: 1.1em;
            font-weight: 700;
        }
        .pbg-fasil-awas-daftar li + li { margin-top: 2px; }
        .pbg-fasil-awas-daftar:has(li:only-child) {
            padding-left: 0;
            list-style: none;
        }
        .pbg-fasil-awas-kaki {
            margin: 4px 0 0;
            font-weight: 400;
        }

        /* Tombol tambah SELEBAR BARISNYA, bergaris putus-putus.

           Sebagai pil kecil di ujung kiri ia menyisakan 1321px kosong di
           kanannya pada 1600px — terukur, dan itu petak terbesar di kartu
           yang terbuka. Bergaris putus-putus selebar baris ia sekaligus
           menggambarkan apa yang akan terjadi: satu baris baru muncul di
           situ, tepat di bawah yang sudah ada. */
        .pbg-tambah-baris {
            --c: #64748b;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            width: 100%; min-height: 44px; padding: 10px 14px;
            border: 1px dashed color-mix(in srgb, var(--c) 42%, #fff);
            border-radius: 12px; background: color-mix(in srgb, var(--c) 4%, #fff);
            color: var(--c); font-size: .84rem; font-weight: 700;
            cursor: pointer;
            transition: border-color .18s ease, background .18s ease;
        }
        .pbg-tambah-baris:hover {
            border-color: color-mix(in srgb, var(--c) 68%, #fff);
            background: color-mix(in srgb, var(--c) 9%, #fff);
        }

        /* Kaki kartu armada: keterangan melar + tombol simpan. Bentuknya
           sengaja sama dengan .pbg-simpan-bilah yang sudah dipakai layar ini
           untuk ubahan yang belum tersimpan. */
        .pbg-fasil-kaki {
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
            margin-top: 14px; padding: 12px 15px;
            border-radius: 13px; background: #faf5ff; border: 1px solid #e9d5ff;
        }
        .pbg-fasil-kaki-teks {
            flex: 1 1 260px; min-width: 0; margin: 0;
            font-size: .82rem; line-height: 1.5; color: #4c1d95;
        }
        .pbg-fasil-cip {
            --c: #64748b;
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 11px; border-radius: 999px;
            background: color-mix(in srgb, var(--c) 7%, #fff);
            border: 1px solid color-mix(in srgb, var(--c) 28%, #fff);
            color: var(--c); font-size: .78rem; font-weight: 700;
        }
        .pbg-fasil-cip small { font-weight: 500; opacity: .8; }

        .pbg-orang {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 8px 12px; border-radius: 12px; cursor: pointer;
            background: #fff; border: 1px solid var(--dsb-tepi);
            font-size: .82rem; text-align: left; color: var(--dsb-tinta);
        }
        .pbg-orang-nama { font-weight: 600; }
        .pbg-orang-meta { font-size: .72rem; color: var(--dsb-redup); display: block; }

        /* Jenis kelamin diberi warna, bukan hanya huruf. Pembagian kamar
           seluruhnya bergantung medan ini, dan huruf "L"/"P" sebesar 11px
           tidak bisa dipindai mata pada daftar seratus nama. */
        .pbg-orang.is-laki { border-color: #bae6fd; background: #f0f9ff; }
        .pbg-orang.is-perempuan { border-color: #fbcfe8; background: #fdf2f8; }
        .pbg-orang.is-belum { border-color: #fde68a; background: #fffbeb; }
        .pbg-orang.is-terpilih {
            border-color: #7c3aed; background: #7c3aed; color: #fff;
            box-shadow: 0 8px 18px rgba(124, 58, 237, .26);
        }
        .pbg-orang.is-terpilih .pbg-orang-meta { color: rgba(255, 255, 255, .8); }

        /* Yang berubah tetapi belum tersimpan diberi titik, bukan warna lain:
           warnanya sudah dipakai jenis kelamin, dan dua arti pada satu warna
           membuat keduanya berhenti terbaca. */
        .pbg-belum-simpan { width: 7px; height: 7px; border-radius: 50%; background: #f59e0b; flex-shrink: 0; }

        /* Nama yang juga terdaftar di rombongan lain. Merah, bukan kuning:
           kuning sudah dipakai "belum diisi L/P", dan dua arti pada satu warna
           membuat keduanya berhenti terbaca. */
        .pbg-ganda { color: #dc2626; font-size: .8rem; flex-shrink: 0; }
        .pbg-orang.is-terpilih .pbg-ganda { color: #fecaca; }

        /* ===== Petak kursi ===== */
        .pbg-kendaraan { margin-bottom: 20px; }
        .pbg-kendaraan:last-child { margin-bottom: 0; }
        .pbg-kendaraan-kepala {
            display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 11px;
        }
        .pbg-kendaraan-nama { font-weight: 700; font-size: .92rem; color: var(--dsb-tinta); }

        /* SATU kisi untuk seluruh kendaraan, bukan satu kisi per baris.

           Kisi per baris menentukan lebar kolomnya sendiri-sendiri dari isinya,
           dan bangku belakang — yang berisi dua kursi lalu tiga lorong — jadi
           punya lebar kolom yang berbeda dari baris di atasnya. Kursi 22
           bergeser beberapa piksel dari kursi 18 yang seharusnya tepat di
           atasnya, dan petak yang tidak lurus terbaca sebagai petak yang salah.

           Lebar kolomnya ditulis di atribut style tiap kendaraan, karena posisi
           lorongnya berbeda antara tata 2-2 dan 2-3. */
        /* Lebar kursi & lorong didefinisikan SEKALI, di sini.

           Sebelumnya angkanya ada di dua tempat: CSS untuk kotak kursinya, dan
           PHP yang merakit grid-template-columns petaknya. Saat kursinya
           dilebarkan, yang kedua tertinggal — kolomnya tetap sempit, kursinya
           melimpah ke kursi sebelah, dan nama yang tertimpa terbaca sebagai
           nama yang terpotong. Tidak ada galat; yang salah cuma apa yang
           terbaca di petak. */
        .pbg-petak {
            --pbg-kursi-w: 84px;
            --pbg-kursi-maks: 1fr;
            --pbg-lorong-w: 22px;
            display: grid; gap: 6px; justify-content: start;
        }

        /* Kursinya MELAR mengisi kartunya, dengan 84px sebagai lantai.

           Pada lebar tetap 84px, petak bus 2-2 cuma memakai ~400px dari kartu
           selebar 878px — terukur 460px kosong di kanan petak pada 1600px, dan
           itu lubang terbesar di layar ini.

           Lantainya tetap 84px dan itu bukan angka bebas: di bawahnya nama
           peserta terpotong di huruf kedelapan, dan dua orang yang nama
           depannya sama tidak bisa dibedakan dari petak. Jadi di kartu sempit
           petaknya tetap bergulir seperti sebelumnya, tidak diperas.

           Atapnya 132px, bukan 1fr telanjang: kursi selebar 196px berhenti
           terbaca sebagai kursi bus — tingginya tetap 54px, jadi ubinnya jadi
           3,6:1 dan lebih mirip baris tabel daripada kursi.

           Sisa sesudah atap itu dibagi rata KIRI-KANAN, tidak diberikan ke
           lorongnya. Memberikannya ke lorong sudah dicoba dan terpotret: pada
           1600px lorongnya menyerap ~340px dan petaknya berhenti terbaca
           sebagai satu bus berlorong — yang terlihat dua bus berdampingan.
           Yang menahan sisa itu tidak terbaca sebagai lubang adalah
           simetrinya: petak yang terpusat di kartunya terbaca sebagai denah,
           bukan sebagai isi yang berhenti di tengah jalan. */
        .pbg-petak { --pbg-kursi-maks: 132px; }
        @media (min-width: 1200px) {
            .pbg-petak { justify-content: center; }
        }

        /* 72px, bukan 54px.

           Pada 54px nama terpotong di huruf kedelapan ("Budi S…", "Hendra…"),
           dan dua peserta yang nama depannya sama tidak bisa dibedakan dari
           petak — padahal membedakan mereka justru gunanya. Dua barisnya juga
           dibolehkan, supaya "Rina Wulandari" terbaca utuh. */
        .pbg-kursi {
            /* Lebarnya datang dari LAJUR kisinya, bukan dikunci di ubinnya.
               Dikunci 84px, ubinnya mengambang di tengah lajur yang lebih
               lebar dan jaraknya jadi tidak rata — terpotret sekali. */
            width: auto; min-width: 0; min-height: 54px; border-radius: 9px; cursor: pointer;
            background: #fff; border: 1px dashed #cbd5e1; color: #94a3b8;
            font-size: .7rem; line-height: 1.15; padding: 4px 3px;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 2px; overflow: hidden;
        }
        .pbg-kursi-nomor {
            display: inline-flex; align-items: center; gap: 3px;
            font-weight: 700; font-size: .66rem;
        }
        .pbg-kursi-nomor i.bi { font-size: .6rem; opacity: .55; }
        .pbg-kursi-nama {
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
            /* width, bukan max-width.

               Kotak -webkit-box menentukan lebarnya sendiri dari isi
               terpanjang (max-content) dan mengabaikan max-width, jadi nama
               sepanjang "Doni Saputra" meluber MELEWATI tepi kursinya ke kursi
               sebelah alih-alih turun ke baris kedua — dan yang terbaca di
               petak lalu nama yang salah. Yang lebih panjang lagi kebetulan
               terbungkus, sehingga cacatnya terlihat acak. */
            width: 100%; min-width: 0; font-size: .6rem; font-weight: 600;
            white-space: normal;
            overflow: hidden; text-align: center;
            /* break-word memenggal DI TENGAH KATA lebih dulu: "Budi Santoso"
               jadi "Budi Santos" + "o", dan baris keduanya terpotong clamp
               sehingga yang terbaca cuma nama yang salah eja. normal +
               overflow-wrap memenggal di spasi dulu, dan baru memotong kata
               yang memang tidak muat sendirian. */
            word-break: normal; overflow-wrap: break-word;
        }
        /* Kursi jendela hanya ditandai tipis di sisi luarnya. Pewarnaan penuh
           akan bersaing dengan warna jenis kelamin, dan dua arti pada satu
           warna membuat keduanya berhenti terbaca. */
        .pbg-kursi.is-jendela { box-shadow: inset 2px 0 0 #cbd5e1; }
        .pbg-kursi.is-isi { border-style: solid; }
        .pbg-kursi.is-laki { border-color: #7dd3fc; background: #e0f2fe; color: #075985; }
        .pbg-kursi.is-perempuan { border-color: #f9a8d4; background: #fce7f3; color: #9d174d; }
        .pbg-kursi.is-belum { border-color: #fcd34d; background: #fef3c7; color: #92400e; }
        .pbg-kursi.is-bentrok { border-color: #f87171; background: #fee2e2; color: #991b1b; }
        /* Lorong: ruang kosong, BUKAN kursi kosong. Dua hal yang tidak boleh
           terbaca sama — yang satu bisa diisi orang, yang lain tidak. */
        .pbg-lorong { width: var(--pbg-lorong-w); }

        /* Wadah bergulir untuk petaknya saja.

           Tata 2-3 selebar enam kolom tidak muat di ponsel. Tanpa wadah ini
           yang bergeser SELURUH halaman, dan halaman yang bisa digeser ke
           samping membuat tombol di tepi kanan hilang dari layar. */
        .pbg-petak-gulir { overflow-x: auto; padding-bottom: 6px; }

        /* Keterangan warna, sekali per kendaraan. */
        /* Ditambat ke DASAR kartunya: kartu petak duduk bersebelahan dengan
           daftar peserta yang lebih tinggi, dan keterangan yang menempel tepat
           di bawah petak meninggalkan petak putih di bawahnya sendiri. */
        .pbg-kunci-warna {
            display: flex; flex-wrap: wrap; gap: 13px;
            margin-top: auto; padding-top: 12px;
            font-size: .74rem; color: var(--dsb-redup);
        }
        /* Isi kartu petak memanjang mengisi tinggi kartunya, supaya
           margin-top:auto di atas punya ruang untuk mendorong.

           Kendaraan TERAKHIR ikut dijadikan flex. margin-top:auto hanya
           berlaku di dalam wadah flex atau grid; keterangan warnanya bersarang
           di dalam .pbg-kendaraan yang blok biasa, jadi tanpa baris kedua ini
           ia diam di tempat dan petak putih di bawahnya tetap ada — persis
           yang mau dihilangkan. */
        .pbg-kartu-petak .dsb-kartu-isi { display: flex; flex-direction: column; flex: 1; }
        .pbg-kartu-petak .pbg-kendaraan:last-child { display: flex; flex-direction: column; flex: 1; }

        /* Daftar peserta yang bergulir diberi jalur bilah gulir yang tetap,
           supaya kepingan di tepi kanan tidak bergeser saat bilahnya muncul. */
        .pbg-orang-deret { scrollbar-gutter: stable; }
        .pbg-kunci-warna span { display: inline-flex; align-items: center; gap: 5px; }
        .pbg-titik {
            width: 11px; height: 11px; border-radius: 3px; display: inline-block;
            border: 1px solid #cbd5e1;
        }
        .pbg-titik.is-laki { background: #e0f2fe; border-color: #7dd3fc; }
        .pbg-titik.is-perempuan { background: #fce7f3; border-color: #f9a8d4; }
        .pbg-titik.is-belum { background: #fef3c7; border-color: #fcd34d; }

        @media (hover: hover) and (pointer: fine) {
            .pbg-kursi:hover { border-color: #7c3aed; color: #5b21b6; }
            .pbg-orang:hover { border-color: #a78bfa; }
            .pbg-orang.is-terpilih:hover { border-color: #fff; }
        }

        /* ===== Papan kamar ===== */
        .pbg-kamar-rak {
            display: grid; gap: 11px;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
        }
        .pbg-kamar {
            padding: 11px 13px; border-radius: 13px; cursor: pointer; text-align: left;
            background: #fff; border: 1px solid var(--dsb-tepi);
        }
        .pbg-kamar-kepala {
            display: flex; align-items: baseline; justify-content: space-between; gap: 8px;
            font-size: .84rem; font-weight: 700; color: var(--dsb-tinta);
        }
        .pbg-kamar-sisa { font-size: .7rem; font-weight: 600; color: var(--dsb-redup); }
        .pbg-kamar-isi { display: flex; flex-direction: column; gap: 4px; margin-top: 8px; }
        .pbg-kamar-orang {
            display: flex; align-items: center; justify-content: space-between; gap: 6px;
            font-size: .76rem; color: var(--dsb-tinta);
        }
        .pbg-kamar-kosong { font-size: .74rem; font-style: italic; color: #a3aab5; margin-top: 8px; }
        .pbg-kamar.is-laki { border-color: #bae6fd; background: #f0f9ff; }
        .pbg-kamar.is-perempuan { border-color: #fbcfe8; background: #fdf2f8; }
        .pbg-kamar.is-campur { border-color: #fdba74; background: #fff7ed; }
        .pbg-kamar.is-penuh { opacity: .95; }

        .pbg-keluarkan {
            border: 0; background: none; padding: 0 2px; cursor: pointer;
            color: #cbd5e1; font-size: .72rem; line-height: 1;
        }
        @media (hover: hover) and (pointer: fine) {
            .pbg-keluarkan:hover { color: #dc2626; }
            .pbg-kamar:hover { border-color: #a78bfa; }
        }

        /* ===== Bilah belum tersimpan, menempel di DASAR layar =====

           Papan kamar ada di bagian paling bawah halaman. Dengan tombol Simpan
           yang tinggal di kepala, admin yang baru memindahkan orang harus
           menggulir balik ke atas — dan di situlah ia paling mudah lupa. */
        .pbg-simpan-tempel {
            position: sticky; bottom: 12px; z-index: 30; margin: 16px 0 4px;
        }
        .pbg-simpan-tempel .pbg-simpan-bilah,
        .pbg-simpan-tempel .pbg-pegang-bilah {
            box-shadow: 0 10px 30px rgba(15, 23, 42, .18);
        }
        /* Halaman diberi ruang di dasarnya supaya bilah yang menempel tidak
           menutupi baris terakhir papan kamar. */
        .pbg-layar { padding-bottom: 86px; }
        /* Dua bilah bertumpuk (memegang orang + belum tersimpan) butuh ruang
           dua kali: dengan 86px, baris terakhir papan kamar tertutup justru
           saat admin sedang menempatkan orang ke sana. */
        .pbg-layar.is-dua-bilah { padding-bottom: 164px; }

        /* ===== Peringatan yang diringkas ===== */
        .pbg-awas-lipat {
            padding: 10px 12px; border-radius: 11px;
            background: #fffbeb; border: 1px solid #fde68a; color: #92400e;
            font-size: .82rem; line-height: 1.5;
        }
        .pbg-awas-lipat > summary { cursor: pointer; font-weight: 600; list-style: none; }
        .pbg-awas-lipat > summary::-webkit-details-marker { display: none; }
        .pbg-awas-lipat > summary i.bi { margin-right: 6px; }
        .pbg-awas-lipat[open] > summary { margin-bottom: 4px; }

        /* ===== Riwayat pembagian ===== */
        /* Barisnya MENYAMPING di kartu lebar. Satu kolom selebar kartu penuh
           berarti tiap baris berisi tanggal pendek lalu ekor kosong, dan
           sepuluh baris begitu membuat kartunya menjulang tanpa menambah
           apa pun. Dengan basis lentur, baris terakhir pun melar menutup
           sisanya — tidak pernah ada ekor yang menganga. */
        .pbg-riwayat { display: flex; flex-wrap: wrap; gap: 8px; }
        .pbg-riwayat-baris {
            flex: 1 1 19rem; min-width: 0;
            display: flex; align-items: center; gap: 11px; flex-wrap: wrap;
            padding: 10px 13px; border-radius: 12px;
            background: #fff; border: 1px solid var(--dsb-tepi); font-size: .82rem;
        }
        .pbg-riwayat-teks { flex: 1 1 220px; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
        .pbg-riwayat-teks > strong { font-size: .84rem; color: var(--dsb-tinta); }
        .pbg-riwayat-teks > span { font-size: .74rem; color: var(--dsb-redup); }

        .pbg-simpan-bilah {
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
            padding: 12px 15px; border-radius: 13px;
            background: #fffbeb; border: 1px solid #fde68a; color: #78350f;
        }
        .pbg-simpan-teks { flex: 1 1 240px; min-width: 0; font-size: .84rem; line-height: 1.5; }
        .pbg-simpan-aksi { display: flex; gap: 8px; flex-wrap: wrap; margin-left: auto; }

        /* Bilah "sedang dipegang": sebentuk dengan bilah belum-tersimpan di
           atasnya, tetapi ungu — bukan kuning. Kuning di aplikasi ini berarti
           "ada yang bisa hilang"; memegang nama tidak merugikan apa pun. */
        .pbg-pegang-bilah {
            display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
            padding: 12px 15px; border-radius: 13px; margin-bottom: 8px;
            background: #f5f3ff; border: 1px solid #ddd6fe; color: #5b21b6;
        }
        .pbg-pegang-bilah .pbg-simpan-teks > strong { color: #4c1d95; }
        .pbg-pegang-asal { display: block; font-size: .78rem; opacity: .85; }

        /* ===== Peringatan ===== */
        /* Beberapa peringatan DUA SEBARIS di kartu lebar.

           Satu kalimat pendek selebar kartu menyisakan 772px kosong di
           kanannya pada 1600px — terukur. Dengan basis lentur, dua peringatan
           berbagi baris dan yang ganjil melar menutup sisanya, jadi tidak
           pernah ada petak yang menganga. */
        .pbg-awas { display: flex; flex-direction: row; flex-wrap: wrap; gap: 8px; }
        .pbg-awas > * { flex: 1 1 28rem; min-width: 0; }

        .pbg-awas-baris {
            display: flex; align-items: flex-start; flex-wrap: wrap; gap: 6px 9px;
            padding: 10px 12px; border-radius: 11px; font-size: .82rem; line-height: 1.5;
        }

        /* Keping jenis: yang membuat sepuluh baris kuning bisa dipilah tanpa
           membaca kalimatnya satu per satu. Warnanya mengikuti stripnya, jadi
           ia menegaskan — bukan menambah warna baru yang harus dipelajari. */
        .pbg-awas-jenis {
            flex: 0 0 auto;
            padding: 1px 8px; border-radius: 999px;
            font-size: .68rem; font-weight: 800; letter-spacing: .03em;
            text-transform: uppercase; white-space: nowrap;
        }
        .pbg-awas-baris.is-merah .pbg-awas-jenis { background: #fee2e2; color: #991b1b; }
        .pbg-awas-baris.is-kuning .pbg-awas-jenis { background: #fef3c7; color: #92400e; }
        .pbg-awas-pesan { flex: 1 1 14rem; min-width: 0; }
        .pbg-awas-baris.is-merah { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .pbg-awas-baris.is-kuning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }

        /* ===== Borang kendaraan & kamar ===== */
        .pbg-fasilitas-baris {
            display: grid; gap: 9px; align-items: end; margin-bottom: 9px;
            grid-template-columns: minmax(0, 2fr) minmax(0, 2fr) minmax(0, 1fr) auto;
        }
        /* Empat kolom sejak baris "Terisi" ditambahkan. Lebarnya ditulis
           semuanya: kolom tanpa lebar menyerap SELURUH sisa lebar panel, dan
           lubangnya cuma berpindah tempat — sudah terjadi dua kali di layar
           lain pada repo ini. */
        .pbg-kamar-baris {
            display: grid; gap: 9px; align-items: end; margin-bottom: 9px;
            grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) auto auto;
        }
        @media (max-width: 575.98px) {
            .pbg-fasilitas-baris { grid-template-columns: 1fr 1fr; }
            /* Nama kamar selebar baris, lalu isi · terisi · hapus berbagi baris
               kedua. Dipaksa dua-dua, kolom "Terisi" turun sendirian ke baris
               ketiga dan tombol hapusnya berakhir di baris keempat — satu baris
               kamar jadi setinggi empat. */
            .pbg-kamar-baris { grid-template-columns: minmax(0, 1fr) auto auto; }
            .pbg-kamar-baris > :first-child { grid-column: 1 / -1; }
        }
        /* Lentur, BUKAN grid auto-fit.
           Dengan auto-fit barisnya dibagi empat kolom sama lebar, dan tombol
           "Buat deretnya" cuma seukuran isinya — sisa kolomnya jadi lubang di
           sebelah kanan, terlihat jelas di layar lebar. Ketiga isian yang
           menyerap sisa lebar, tombolnya tetap seukuran isinya; membuat
           tombolnya selebar kolom akan membuatnya menyaingi "Simpan Kendaraan
           & Kamar", padahal satu layar hanya punya satu tindakan utama. */
        .pbg-deret { display: flex; flex-wrap: wrap; gap: 9px; align-items: end; }
        .pbg-deret > div { flex: 100 1 130px; min-width: 0; }
        /* Bobot tumbuh tombolnya 1 lawan 100, bukan 0 — dan itu yang menutup
           DUA lubang sekaligus tanpa satu pun media query:

           - Saat tombolnya sebaris dengan isian, sisa lebarnya jatuh 100:100:100:1,
             jadi tombolnya praktis tetap seukuran isinya dan isianlah yang melebar.
           - Saat tombolnya TURUN SENDIRIAN (terjadi di ±490–675px, terukur), ia
             satu-satunya yang bisa tumbuh di baris itu, jadi ia mengisi penuh —
             sama seperti "Tambah satu kamar" di bawahnya.

           Dengan flex: 0 0 auto lubangnya 341px di 575px; dengan tombol selebar
           kolom di semua lebar ia menyaingi "Simpan Kendaraan & Kamar", padahal
           satu layar hanya punya satu tindakan utama. */
        .pbg-deret > div:last-child { flex: 1 1 auto; }
        .pbg-deret > div:last-child .dsb-tombol { width: 100%; }

        /* Keterangan blok kamar. Bentuknya sengaja sama dengan .pbg-fasil-kaki
           dan .pbg-fasil-awas-simpan — ketiganya menjawab "keadaannya sekarang
           bagaimana", jadi mereka tidak boleh terlihat seperti tiga hal
           berbeda. */
        .pbg-blok-kamar {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
            padding: 11px 14px;
            border-radius: 13px;
            background: #fdf2f8;
            border: 1px solid #fbcfe8;
        }
        .pbg-blok-teks {
            flex: 1 1 260px;
            min-width: 0;
            margin: 0;
            font-size: .82rem;
            line-height: 1.5;
            color: #831843;
        }
        /* Angka terisi. Warnanya tiga tingkat, dan nolnya TIDAK dikelabukan —
           kamar kosong justru yang paling perlu terlihat saat membagi. */
        .pbg-terisi {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 54px;
            height: 48px;
            padding: 0 10px;
            border-radius: 11px;
            font-size: .9375rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
        }
        /* Label dan angkanya sebaris, dan diratakan TENGAH terhadap kotak isian
           di sebelahnya. Dibiarkan mengalir sebagai teks biasa, chipnya duduk di
           garis dasar huruf — 4px lebih tinggi daripada kotak di sampingnya, dan
           selisih sekecil itu justru yang membuat satu baris terbaca miring tanpa
           bisa ditunjuk sebabnya. Tujuh angka kerapian tidak menangkapnya: chip
           ini bukan tombol. */
        .pbg-terisi-sel {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 48px;
        }
        .pbg-terisi-sel .dsb-label { margin: 0; }
        .pbg-terisi.is-kosong { background: #f1f5f9; color: #475569; }
        .pbg-terisi.is-sebagian { background: #fef3c7; color: #92400e; }
        .pbg-terisi.is-penuh { background: #dcfce7; color: #166534; }
    </style>

    <div class="dsb pbg-layar @if ($terpilih !== '' && $this->adaUbahan()) is-dua-bilah @endif">
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Bagi Kursi &amp; Kamar</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-suitcase-lg me-1"></i>{{ $keberangkatan['paket']['nama'] ?? 'Paket' }}
                    </span>
                    <span class="d-block">
                        <i class="bi bi-calendar-event me-1"></i>Rombongan
                        {{ $keberangkatan['rentang_tanggal'] ?? '—' }}
                    </span>
                </p>
            </div>
        </header>

        {{-- ===== BILAH PERBUATAN: kartunya sendiri =====

             Dulu kelima tombol ini berdiri DI DALAM kepala. Dua hal berbeda
             jenis lalu berbagi satu kotak — kepala menjawab "ini layar apa",
             tombol menjawab "apa yang bisa saya lakukan" — dan karena kepala
             layar ini bergradien berhias bulatan, tombolnya berakhir
             menumpang di atas hiasan dengan lebar menganga di kanannya.

             Bentuk bilahnya sama persis dengan layar Detail Pendaftaran, dan
             aturannya memang SATU: keduanya memakai .orcha-bilah dari
             partials/gaya, bukan dua salinan yang akan berbeda diam-diam. --}}
        <div class="dsb-kartu orcha-bilah">
            <div class="orcha-bilah-isi">
                <a href="{{ route('admin.orcha.pendaftaran', array_filter([
                        'rombongan' => $keberangkatan['id'] ?? null,
                    ])) }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                    <i class="bi bi-arrow-left"></i><span>Daftar Pendaftaran</span>
                </a>

                {{-- Dua berkas untuk dua tangan yang berbeda.

                     Denah kursi dibawa sopir dan tour leader; daftar kamar
                     diserahkan ke resepsionis hotel. Sebelum ada keduanya,
                     seluruh pembagian ini berakhir di satu tab peramban —
                     dan tour leader tetap berdiri di parkiran dengan catatan
                     tangan. --}}
                <a href="{{ route('admin.orcha.pembagian.kursi', $keberangkatanId) }}"
                    class="dsb-tombol is-lembut" style="--ikon: #0284c7"
                    title="Denah tempat duduk untuk sopir dan tour leader">
                    <i class="bi bi-filetype-pdf"></i><span>Cetak Denah Kursi</span>
                </a>

                <a href="{{ route('admin.orcha.pembagian.kamar', $keberangkatanId) }}"
                    class="dsb-tombol is-lembut" style="--ikon: #db2777"
                    title="Daftar kamar untuk diserahkan ke hotel">
                    <i class="bi bi-filetype-pdf"></i><span>Cetak Daftar Kamar</span>
                </a>

                {{-- Dan keduanya sekaligus, untuk yang membawa satu map.

                     Bukan pengganti dua tombol di atas: kursi dan kamar
                     diserahkan ke dua orang yang berbeda, dan tidak semua
                     rombongan menginap. Yang ditambahkan lembar untuk admin
                     yang mencetak keduanya berurutan — dua unduhan pada waktu
                     berbeda tidak menjamin kedua bagiannya menggambarkan
                     keadaan yang sama, dan pembagian masih berubah sampai hari
                     terakhir. --}}
                <a href="{{ route('admin.orcha.pembagian.kursi-kamar', $keberangkatanId) }}"
                    class="dsb-tombol is-lembut" style="--ikon: #7c3aed"
                    title="Denah kursi dan pembagian kamar dalam satu berkas">
                    <i class="bi bi-file-earmark-pdf"></i>
                    <span class="d-none d-sm-inline">Cetak Kursi &amp; Kamar</span>
                    <span class="d-sm-none">Kursi &amp; Kamar</span>
                </a>

                {{-- Jalan ke absensi hari H, dari layar yang menyusunnya.

                     Pembagian dikerjakan berhari-hari sebelum keberangkatan,
                     absensi pada hari itu sendiri — tetapi yang membuka
                     keduanya orang yang sama, dan tanpa tautan ini ia harus
                     mengetik alamatnya atau mencari keberangkatannya lagi dari
                     daftar. Letaknya SEBELUM tombol simpan, supaya tidak
                     berdampingan dengan tindakan utama layar ini. --}}
                <a href="{{ route('admin.orcha.rombongan', $keberangkatanId) }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #16a34a"
                    title="Centang siapa yang sudah naik, di hari keberangkatan">
                    <i class="bi bi-person-check"></i><span>Absensi Hari H</span>
                </a>

                <button type="button" class="dsb-tombol {{ $this->adaUbahan() ? 'is-utama' : 'is-lembut is-mati' }}"
                    wire:click="simpan" @disabled(! $this->adaUbahan())>
                    <i class="bi bi-check2-circle"></i><span>Simpan Pembagian</span>
                </button>
            </div>
        </div>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ===== BILAH BELUM TERSIMPAN, MENEMPEL DI DASAR LAYAR =====

             Perubahan ditahan di layar sampai Simpan ditekan — menyimpan setiap
             ketukan berarti satu panggilan ke Orcha per orang untuk pekerjaan
             yang menyentuh seratus orang.

             Menempel di dasar, bukan ikut menggulir. Papan kamar ada di bagian
             paling bawah halaman; dengan tombol Simpan yang tinggal di kepala,
             admin yang baru memindahkan orang harus menggulir balik ke atas —
             dan di situlah ia paling mudah lupa, lalu menutup tab dan
             kehilangan satu jam kerja tanpa pernah tahu ia belum menyimpan. --}}
        {{-- Siapa yang SEDANG DIPEGANG ikut ke bilah tempel ini.

             Sebelumnya nama itu cuma muncul sebagai lencana di kepala kartu
             "Peserta Rombongan Ini". Itu cukup di layar lebar — daftar nama dan
             petak kursinya bersebelahan, keduanya terlihat sekali pandang.
             Tetapi kartu k-5/k-7 melebar penuh sejak 1199,98px ke bawah
             (lihat dasbor-gaya: .k-5, .k-7 → span 12), jadi di TABLET dan ponsel
             daftarnya bertumpuk di ATAS petaknya — dan lencana "sedang
             dipegang" tergulir keluar layar tepat saat admin mengetuk kursinya.
             Justru alat yang dipakai sambil berdiri, menelepon hotel.

             Papan KAMAR bahkan di layar lebar pun ada jauh di bawah petak bus,
             jadi di semua ukuran ada keadaan "memegang orang tanpa bisa
             melihat siapa". Bilah yang menempel di dasar layar adalah satu
             tempat yang terlihat dari semua posisi gulir. --}}
        @php
            $dipegang = $terpilih !== ''
                ? collect($peserta)->firstWhere('kunci', $terpilih)
                : null;
        @endphp

        @if ($this->adaUbahan() || $dipegang)
            <div class="pbg-simpan-tempel">
                @if ($dipegang)
                    {{-- Dibedakan warnanya dari bilah peringatan: memegang orang
                         bukan keadaan yang merugikan, hanya keadaan yang sedang
                         berlangsung. Kuning untuk "ada yang bisa hilang". --}}
                    <div class="pbg-pegang-bilah">
                        <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-hand-index-thumb"></i></span>
                        <div class="pbg-simpan-teks">
                            <strong>{{ $dipegang['nama'] }}</strong> sedang dipegang —
                            ketuk kursi atau kamarnya.
                            @php
                                $tempatPegang = collect([
                                    filled($dipegang['kursi'] ?? null)
                                        ? trim(($dipegang['bus'] ?? '').' kursi '.$dipegang['kursi'])
                                        : null,
                                    filled($dipegang['kamar'] ?? null) ? 'kamar '.$dipegang['kamar'] : null,
                                ])->filter()->implode(' · ');
                            @endphp
                            {{-- Tempatnya yang SEKARANG ikut disebut: ketukan
                                 berikutnya memindahkannya dari situ, dan admin
                                 yang tidak melihat asalnya tidak tahu apa yang
                                 akan ia tinggalkan kosong. --}}
                            @if ($tempatPegang !== '')
                                <span class="pbg-pegang-asal">Sekarang di {{ $tempatPegang }}.</span>
                            @endif
                        </div>
                        <div class="pbg-simpan-aksi">
                            <button type="button" class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                wire:click="lepaskan">
                                <i class="bi bi-x-lg"></i><span>Lepas</span>
                            </button>
                        </div>
                    </div>
                @endif

                @if ($this->adaUbahan())
                    <div class="pbg-simpan-bilah">
                        <span class="dsb-ikon is-kecil" style="--c: #d97706"><i class="bi bi-exclamation-triangle-fill"></i></span>
                        <div class="pbg-simpan-teks">
                            <strong>{{ count($ubahan) }} orang dipindahkan tetapi BELUM tersimpan.</strong>
                            Kalau halaman ini ditutup sekarang, pembagiannya kembali seperti semula.
                        </div>
                        <div class="pbg-simpan-aksi">
                            <button type="button" class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                wire:click="batalkanUbahan">
                                <i class="bi bi-arrow-counterclockwise"></i><span>Buang</span>
                            </button>
                            <button type="button" class="dsb-tombol is-utama" wire:click="simpan">
                                <i class="bi bi-check2-circle"></i><span>Simpan sekarang</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- ===== ANGKA RINGKAS =====

             Lima kartu dalam SATU baris, sebentuk dengan kartu tab Pesanan
             Toko. Bentuk sebelumnya empat kotak .dsb-stat selebar layar penuh
             yang menumpuk ke bawah: empat angka dua digit memakan tinggi
             separuh layar, dan angka yang harus dibandingkan satu sama lain
             ("8 dari 22 kursi") tidak pernah terlihat bersamaan.

             "Belum diisi L/P" diberi warna merah saat ada isinya: ia
             satu-satunya angka di baris ini yang MENGHALANGI pekerjaan. --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="k-12">
                    {{-- Bentuknya SAMA dengan Pesanan Toko: satu kelompok
                         berkepala, deret ubin di dalamnya.

                         Bungkus .pt-grup bukan hiasan — ia yang menggambar
                         kabut di tepi kanan saat deretnya digulir di layar
                         sempit. Tanpa bungkus itu (bentuk layar ini
                         sebelumnya), ubin terakhir terpotong rata di tepi
                         kartu dan terbaca sebagai "memang cuma segitu", bukan
                         "masih ada lagi, geser" — cacat yang justru sudah
                         dicatat di kartu-tab-gaya, dan layar ini
                         mengulanginya. --}}
                    <div class="pt-grup-deret">
                        <nav class="pt-grup" aria-label="Angka ringkas rombongan">
                            <div class="pt-grup-kepala">
                                <span class="pt-grup-judul">Angka Ringkas</span>
                                <span class="pt-grup-ket">Siapa yang ikut, dan berapa yang sudah kebagian</span>
                            </div>

                            <div class="pt-kartu-deret pbg-angka-deret" style="--n: 6">
                        <span class="pt-kartu-tab" style="--c: #16a34a">
                            <span class="pt-kartu-ikon"><i class="bi bi-people-fill"></i></span>
                            <span class="pt-kartu-teks">
                                <span class="pt-kartu-angka">{{ $ringkasan['total_peserta'] }}</span>
                                <span class="pt-kartu-label">Peserta</span>
                            </span>
                        </span>

                        <span class="pt-kartu-tab" style="--c: #0284c7">
                            <span class="pt-kartu-ikon"><i class="bi bi-gender-male"></i></span>
                            <span class="pt-kartu-teks">
                                <span class="pt-kartu-angka">{{ $ringkasan['laki'] }}</span>
                                <span class="pt-kartu-label">Laki-laki</span>
                            </span>
                        </span>

                        <span class="pt-kartu-tab" style="--c: #db2777">
                            <span class="pt-kartu-ikon"><i class="bi bi-gender-female"></i></span>
                            <span class="pt-kartu-teks">
                                <span class="pt-kartu-angka">{{ $ringkasan['perempuan'] }}</span>
                                <span class="pt-kartu-label">Perempuan</span>
                            </span>
                        </span>

                        <span class="pt-kartu-tab {{ $ringkasan['belum_jenis_kelamin'] === 0 ? 'is-nol' : 'is-aktif' }}"
                            style="--c: #dc2626"
                            title="Pembagian kamar otomatis tidak bisa jalan untuk peserta yang jenis kelaminnya belum diisi.">
                            <span class="pt-kartu-ikon"><i class="bi bi-gender-ambiguous"></i></span>
                            <span class="pt-kartu-teks">
                                <span class="pt-kartu-angka">{{ $ringkasan['belum_jenis_kelamin'] }}</span>
                                <span class="pt-kartu-label">Belum diisi L/P</span>
                            </span>
                        </span>

                        <span class="pt-kartu-tab" style="--c: #7c3aed">
                            <span class="pt-kartu-ikon"><i class="bi bi-grid-3x3-gap-fill"></i></span>
                            <span class="pt-kartu-teks">
                                <span class="pt-kartu-angka">{{ $ringkasan['sudah_kursi'] }}<small>/{{ $ringkasan['jumlah_kursi_tersedia'] }}</small></span>
                                <span class="pt-kartu-label">Kursi terisi</span>
                            </span>
                        </span>

                        <span class="pt-kartu-tab" style="--c: #b45309">
                            <span class="pt-kartu-ikon"><i class="bi bi-door-closed-fill"></i></span>
                            <span class="pt-kartu-teks">
                                <span class="pt-kartu-angka">{{ $ringkasan['sudah_kamar'] }}<small>/{{ $ringkasan['daya_tampung_kamar'] }}</small></span>
                                <span class="pt-kartu-label">Kamar terisi</span>
                            </span>
                        </span>
                            </div>
                        </nav>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== TIGA LANGKAH =====

             Layar ini punya tujuh kartu dan tujuh belas tombol. Yang tahu
             urutannya hanya orang yang pernah mengerjakannya; yang baru
             pertama kali membuka melihat semuanya setara dan tidak tahu harus
             mulai dari mana.

             Ketiganya bukan tab — isinya memang perlu terlihat bersamaan saat
             membagi. Ini penunjuk urutan, dan tandanya menyala sendiri
             mengikuti keadaan: langkah yang sudah beres jadi hijau. --}}
        @php
            $langkahSiap = $ringkasan['jumlah_kursi_tersedia'] > 0 || $ringkasan['daya_tampung_kamar'] > 0;
            $langkahBagi = $ringkasan['sudah_kursi'] > 0 || $ringkasan['sudah_kamar'] > 0;
        @endphp

        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="k-12 pbg-langkah-wadah">
                    <ol class="pbg-langkah">
                        <li class="{{ $langkahSiap ? 'is-beres' : 'is-kini' }}">
                            <span class="pbg-langkah-no">{{ $langkahSiap ? '✓' : '1' }}</span>
                            <span>
                                <strong>Siapkan bus &amp; kamar</strong>
                                <small>
                                    {{ $langkahSiap
                                        ? collect($kendaraan)->sum('jumlah_kursi').' kursi · '.count($kamar).' kamar sudah didaftarkan'
                                        : 'Belum ada. Tekan Atur di kartu "Kendaraan & Kamar" di bawah.' }}
                                </small>
                            </span>
                        </li>

                        <li class="{{ $langkahBagi ? 'is-beres' : ($langkahSiap ? 'is-kini' : '') }}">
                            <span class="pbg-langkah-no">{{ $langkahBagi ? '✓' : '2' }}</span>
                            <span>
                                <strong>Bagi pesertanya</strong>
                                <small>
                                    {{ $langkahBagi
                                        ? $ringkasan['sudah_kursi'].' dapat kursi · '.$ringkasan['sudah_kamar'].' dapat kamar'
                                        : 'Tekan "Bagi Kursi & Kamar", atau ketuk nama lalu ketuk kursinya.' }}
                                </small>
                            </span>
                        </li>

                        <li class="{{ $langkahBagi ? 'is-kini' : '' }}">
                            <span class="pbg-langkah-no">3</span>
                            <span>
                                <strong>Cetak untuk tour leader</strong>
                                <small>Denah kursi untuk sopir, daftar kamar untuk hotel — tombolnya di atas.</small>
                            </span>
                        </li>
                    </ol>
                </div>
            </div>
        </section>

        {{-- ===== PERINGATAN ===== --}}
        @if ($peringatan !== [])
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #dc2626"><i class="bi bi-exclamation-octagon-fill"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Perlu Diperiksa</h2>
                                <span class="dsb-kartu-sub">Dihitung dari yang sedang di layar, termasuk yang belum disimpan</span>
                            </span>
                        </div>

                        {{-- Jumlahnya disebut di kepala, bukan dihitung sendiri oleh
                             pembacanya. Pada rombongan besar daftarnya diringkas jadi
                             satu baris lipat, dan tanpa angka di kepala tidak ada
                             tempat lain yang menyebutkan skalanya. --}}
                        <span class="dsb-lencana {{ collect($peringatan)->contains('jenis', 'kursi_kembar') ? 'is-merah' : 'is-kuning' }}">
                            {{ count($peringatan) }} perlu diperiksa
                        </span>
                    </div>
                    <div class="dsb-kartu-isi">
                        {{-- Diringkas dulu, baru bisa dibuka.

                             Rombongan enam puluh orang dengan tiga puluh kamar
                             tercampur menghasilkan tiga puluh baris kuning, dan
                             daftar sepanjang itu berhenti dibaca pada baris
                             kelima — termasuk baris merah yang terselip di
                             antaranya. Yang merah karenanya dihitung terpisah
                             dan disebut lebih dulu. --}}
                        @php
                            $awasMerah = collect($peringatan)->where('jenis', 'kursi_kembar')->values();
                            $awasKuning = collect($peringatan)->where('jenis', '!=', 'kursi_kembar')->values();

                            /*
                             | Jenisnya disebut sebagai keping, bukan dibiarkan
                             | tersembunyi di dalam kalimat.
                             |
                             | Ketiga peringatan ini menuntut tindakan yang BERBEDA —
                             | yang satu dipindah, yang satu diisi datanya, yang satu
                             | salah ketik kursi — dan admin yang membaca sepuluh baris
                             | kuning perlu bisa memilah tanpa membaca kalimatnya satu
                             | per satu. Datanya memang sudah ada ('jenis'); yang kurang
                             | cuma menampilkannya.
                             */
                            $labelAwas = [
                                'kamar_campur' => 'Kamar campur',
                                'kamar_tanpa_kelamin' => 'L/P belum diisi',
                                'kursi_kembar' => 'Kursi kembar',
                            ];
                        @endphp

                        <div class="pbg-awas">
                            @if ($awasMerah->isNotEmpty())
                                {{-- Bentrokan kursi SELALU dibentangkan.

                                     Tidak ada keadaan sah di mana dua orang
                                     menempati satu kursi, jadi ini bukan hal
                                     yang perlu ditimbang admin — dan jumlahnya
                                     tidak pernah banyak. --}}
                                @foreach ($awasMerah as $satu)
                                    <div class="pbg-awas-baris is-merah">
                                        <i class="bi bi-x-octagon-fill"></i>
                                        <span class="pbg-awas-jenis">{{ $labelAwas[$satu['jenis']] ?? 'Perlu diperiksa' }}</span>
                                        <span class="pbg-awas-pesan">{{ $satu['pesan'] }}</span>
                                    </div>
                                @endforeach
                            @endif

                            @if ($awasKuning->count() > 3)
                                <details class="pbg-awas-lipat">
                                    <summary>
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                        {{ $awasKuning->count() }} kamar perlu diperiksa — ketuk untuk melihat daftarnya
                                    </summary>
                                    <div class="pbg-awas mt-2">
                                        @foreach ($awasKuning as $satu)
                                            <div class="pbg-awas-baris is-kuning">
                                                <span class="pbg-awas-jenis">{{ $labelAwas[$satu['jenis']] ?? 'Perlu diperiksa' }}</span>
                                                <span class="pbg-awas-pesan">{{ $satu['pesan'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </details>
                            @else
                                @foreach ($awasKuning as $satu)
                                    <div class="pbg-awas-baris is-kuning">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                        <span class="pbg-awas-jenis">{{ $labelAwas[$satu['jenis']] ?? 'Perlu diperiksa' }}</span>
                                        <span class="pbg-awas-pesan">{{ $satu['pesan'] }}</span>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- ===== BAGI OTOMATIS ===== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-magic"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Bagi Otomatis</h2>
                            <span class="dsb-kartu-sub">
                                Kamar dibagi menurut jenis kelamin — perempuan tidak pernah disatukan
                                dengan laki-laki. Kursi diisi berurutan supaya satu pemesanan duduk berdekatan.
                            </span>
                        </span>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    <div class="pbg-bagi-bilah">
                        <button type="button" class="dsb-tombol is-utama" wire:click="bagiOtomatis('keduanya')">
                            <i class="bi bi-magic"></i><span>Bagi Kursi &amp; Kamar</span>
                        </button>
                        <button type="button" class="dsb-tombol is-lembut" style="--ikon: #0284c7"
                            wire:click="bagiOtomatis('kursi')">
                            <i class="bi bi-bus-front"></i><span>Kursi saja</span>
                        </button>
                        <button type="button" class="dsb-tombol is-lembut" style="--ikon: #db2777"
                            wire:click="bagiOtomatis('kamar')">
                            <i class="bi bi-door-closed"></i><span>Kamar saja</span>
                        </button>

                        {{-- Bawaannya TIDAK menimpa. Admin yang sudah memindahkan
                             tiga orang atas permintaan khusus lalu menekan bagi
                             otomatis untuk sisanya tidak boleh kehilangan ketiga
                             perpindahan itu — dan kehilangannya tidak kelihatan,
                             karena hasilnya tetap berupa pembagian yang rapi. --}}
                        <label class="pbg-bagi-timpa">
                            <input type="checkbox" class="form-check-input m-0"
                                wire:model="timpa" @checked($timpa)>
                            <span>Timpa juga yang sudah saya atur sendiri</span>
                        </label>
                    </div>

                    @if (($laporan['catatan'] ?? []) !== [] || ($laporan['sisa'] ?? []) !== [])
                        <div class="pbg-awas mt-3">
                            @foreach ($laporan['catatan'] ?? [] as $catatan)
                                <div class="pbg-awas-baris is-kuning">
                                    <i class="bi bi-info-circle-fill"></i>
                                    <span>{{ $catatan }}</span>
                                </div>
                            @endforeach

                            @if (($laporan['sisa'] ?? []) !== [])
                                <div class="pbg-awas-baris is-kuning">
                                    <i class="bi bi-person-exclamation"></i>
                                    <span>
                                        Belum kebagian:
                                        {{ collect($laporan['sisa'])->pluck('nama')->implode(', ') }}.
                                    </span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ===== RIWAYAT PEMBAGIAN =====

             Jalan pulang. Satu tekanan "Bagi Otomatis" dengan centang timpa
             menghapus satu jam penyusunan tangan, dan hasilnya tetap berupa
             pembagian yang rapi — jadi tanpa ini, kesalahannya baru ketahuan
             di hari keberangkatan.

             BERTUMPUK, bukan berdampingan — dan ini sudah dua kali salah.

             Keduanya pernah dipasang sebagai dua kartu k-6 dalam satu rak.
             Isinya terlalu timpang untuk itu: kartu armada cuma setinggi
             kepala ditambah sebaris keping (terukur 156px), sedangkan kartu
             riwayat memuat empat sampai sepuluh baris (426px pada empat).
             Dua kartu bersebelahan hanya punya dua akhir, dan keduanya buruk:
             diregangkan sama tinggi, yang pendek dapat 302px petak PUTIH di
             dalam badannya; dibiarkan setinggi isinya, yang pendek dapat
             270px petak LATAR di bawahnya. Perbaikan pertama cuma memindahkan
             petaknya dari dalam kartu ke luar kartu, dan pemilik proyek
             menunjuknya lagi.

             Bertumpuk tidak punya petak itu sama sekali: tidak ada kolom
             sebelah yang harus diisi. Yang tersisa cuma ekor mendatar di
             dalam tiap kartu, dan itu ditangani di tempatnya — baris riwayat
             memakai basis lentur supaya tiap barisnya penuh, badan armada
             dibagi dua kelompok yang sama-sama melar. --}}
        <div class="dsb-rak dsb-bagian">
        {{-- ===== KENDARAAN & KAMAR YANG DISIAPKAN =====

             Dipisahkan dari penempatan orangnya. Armada dan blok kamar
             ditentukan sekali saat dipesan ke vendor; penempatan orangnya
             berubah sampai hari terakhir. --}}
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #0f766e"><i class="bi bi-sliders"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Kendaraan &amp; Kamar yang Disiapkan</h2>
                            <span class="dsb-kartu-sub">
                                {{ count($kendaraan) }} kendaraan
                                ({{ collect($kendaraan)->sum('jumlah_kursi') }} kursi) &middot;
                                {{ count($kamar) }} kamar
                                ({{ collect($kamar)->sum('kapasitas') }} tempat tidur)
                            </span>
                        </span>
                    </div>

                    <button type="button" class="dsb-tombol is-lembut" style="--ikon: #0f766e"
                        wire:click="$toggle('bukaFasilitas')">
                        <i class="bi {{ $bukaFasilitas ? 'bi-chevron-up' : 'bi-chevron-down' }}"></i>
                        <span>{{ $bukaFasilitas ? 'Tutup' : 'Atur' }}</span>
                    </button>
                </div>

                {{-- Tertutup pun badannya TERISI, dan KEDUA sisinya disebut.

                     Daftar armada & blok kamar adalah hal pertama yang
                     ditanya admin sebelum membagi ("busnya berapa?"), jadi
                     ini bukan pengisi.

                     Kamar ikut disebut walau belum ada satu pun. Bentuk
                     lamanya cuma merangkai keping yang ADA, jadi rombongan
                     tanpa kamar melihat satu keping bus lalu ekor kosong
                     selebar kartu — dan tidak ada apa pun di badan kartu yang
                     memberi tahu bahwa kamarnya memang belum didaftarkan,
                     bukan gagal tampil. Dua kelompok yang sama-sama melar
                     mengisi barisnya sekaligus menjawab pertanyaan itu. --}}
                @if (! $bukaFasilitas)
                    @php $fasilBelum = $this->fasilitasBelumTersimpan(); @endphp

                    <div class="dsb-kartu-isi">
                        {{-- Yang terbaca di badan kartu ini adalah keadaan LAYAR.

                             Selama belum disimpan, angka di kepala kartu dan
                             keping di bawahnya menampilkan baris yang tidak
                             ada di mana pun selain layar ini. Tanpa bilah ini,
                             satu-satunya cara mengetahuinya adalah memuat
                             ulang halaman — dan saat itu angkanya sudah
                             terbaca sebagai data yang hilang. --}}
                        @if ($fasilBelum !== [])
                            <div class="pbg-fasil-awas-simpan">
                                <span class="dsb-ikon is-kecil" style="--c: #b45309">
                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                </span>

                                <div class="pbg-fasil-awas-teks">
                                    <ul class="pbg-fasil-awas-daftar">
                                        @foreach ($fasilBelum as $satuPesan)
                                            <li>{{ $satuPesan }}</li>
                                        @endforeach
                                    </ul>

                                    <p class="pbg-fasil-awas-kaki">
                                        Angka dan daftar di kartu ini baru ada di layar — dimuat
                                        ulang tanpa disimpan, semuanya kembali seperti sebelumnya.
                                    </p>
                                </div>

                                <button type="button" class="dsb-tombol is-utama"
                                    wire:click="simpanFasilitas">
                                    <i class="bi bi-check2"></i>
                                    <span>Simpan sekarang</span>
                                </button>
                            </div>
                        @endif

                        @if ($kendaraan === [] && $kamar === [])
                            <p class="orcha-kosong mb-0">
                                Belum ada kendaraan maupun kamar. Tekan <strong>Atur</strong> untuk
                                mendaftarkannya — petak kursi dan papan kamar di bawah baru bisa
                                terisi setelah itu.
                            </p>
                        @else
                            <div class="pbg-fasil-ringkas">
                                <div class="pbg-fasil-grup">
                                    <span class="pbg-fasil-label">Kendaraan</span>

                                    <div class="pbg-fasil-keping">
                                        @forelse ($kendaraan as $satu)
                                            <span class="pbg-fasil-cip" style="--c: #0284c7">
                                                <i class="bi bi-bus-front"></i>
                                                {{ $satu['nama'] ?? '—' }}
                                                <small>{{ (int) ($satu['jumlah_kursi'] ?? 0) }} kursi · {{ $satu['tata'] ?? '' }}</small>
                                            </span>
                                        @empty
                                            <span class="pbg-fasil-belum">
                                                Belum didaftarkan — petak kursinya belum bisa digambar.
                                            </span>
                                        @endforelse
                                    </div>
                                </div>

                                <div class="pbg-fasil-grup">
                                    <span class="pbg-fasil-label">Kamar</span>

                                    <div class="pbg-fasil-keping">
                                        @forelse ($kamar as $satu)
                                            <span class="pbg-fasil-cip" style="--c: #db2777">
                                                <i class="bi bi-door-closed"></i>
                                                {{ $satu['nama'] ?? '—' }}
                                                <small>{{ (int) ($satu['kapasitas'] ?? 0) }} orang</small>
                                            </span>
                                        @empty
                                            <span class="pbg-fasil-belum">
                                                Belum didaftarkan — papan kamarnya belum bisa diisi.
                                            </span>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                @if ($bukaFasilitas)
                    <div class="dsb-kartu-isi">
                        <h3 class="dsb-sub">Kendaraan</h3>

                        @forelse ($kendaraan as $urutan => $satu)
                            <div class="pbg-fasilitas-baris" wire:key="kendaraan-{{ $urutan }}">
                                <div>
                                    <label class="dsb-label">Nama kendaraan</label>
                                    <input type="text" class="dsb-isian" maxlength="60"
                                        wire:model="kendaraan.{{ $urutan }}.nama"
                                        value="{{ $satu['nama'] ?? '' }}" placeholder="Bus 1">
                                </div>
                                <div>
                                    <label class="dsb-label">Tata tempat duduk</label>
                                    <select class="dsb-isian" wire:model="kendaraan.{{ $urutan }}.tata">
                                        @foreach ($pilihanTata as $kunci => $label)
                                            <option value="{{ $kunci }}"
                                                @selected(($satu['tata'] ?? '2-2') === $kunci)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="dsb-label">Jumlah kursi</label>
                                    <input type="number" min="1" max="80" class="dsb-isian"
                                        wire:model="kendaraan.{{ $urutan }}.jumlah_kursi"
                                        value="{{ $satu['jumlah_kursi'] ?? '' }}">
                                </div>
                                <div>
                                    <button type="button" class="orcha-hapus-baris"
                                        wire:click="hapusKendaraan({{ $urutan }})"
                                        title="Hapus kendaraan ini dari daftar">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <p class="orcha-kosong">Belum ada kendaraan. Tambahkan satu supaya petak kursinya tergambar.</p>
                        @endforelse

                        <button type="button" class="pbg-tambah-baris" style="--c: #0284c7"
                            wire:click="tambahKendaraan">
                            <i class="bi bi-plus-lg"></i><span>Tambah kendaraan</span>
                        </button>

                        <hr class="dsb-pisah">

                        <h3 class="dsb-sub">Kamar</h3>

                        {{-- Deret bernomor sekaligus.

                             Hotel memberi blok kamar berurutan ("201 sampai 215"),
                             dan mengetiknya satu per satu lima belas kali adalah
                             pekerjaan yang paling sering membuat fitur seperti ini
                             tidak dipakai sama sekali. --}}
                        {{-- Keterangan bloknya, dalam satu kalimat.

                             Admin yang baru pertama membuka rombongan ini melihat
                             lima belas baris bernomor dan tidak ada satu pun kalimat
                             yang menyebut itu blok apa. Diturunkan dari kamarnya
                             sendiri, jadi tidak mungkin berbeda dari kenyataannya —
                             lihat blokKamar() dan alasan kenapa ini BUKAN kolom. --}}
                        @php $blok = $this->blokKamar(); $isiKamar = $this->isiKamar(); @endphp

                        @if ($blok)
                            <div class="pbg-blok-kamar">
                                <span class="dsb-ikon is-kecil" style="--c: #db2777">
                                    <i class="bi bi-door-closed-fill"></i>
                                </span>

                                <p class="pbg-blok-teks">
                                    Blok yang dipakai sekarang:
                                    <strong>{{ $blok['awal'] }} sampai {{ $blok['akhir'] }}</strong> —
                                    {{ $blok['jumlah'] }} kamar, isi {{ $blok['kapasitas'] }} orang.
                                    Isian di bawah sudah mengikutinya.
                                </p>
                            </div>
                        @endif

                        <div class="pbg-deret mb-3">
                            <div>
                                <label class="dsb-label">Nomor awal</label>
                                {{-- value= ditulis, bukan diserahkan ke wire:model saja.

                                     Tanpa itu ketiga isian ini terbit KOSONG pada
                                     muatan pertama, dan kalimat "Isian di bawah sudah
                                     mengikutinya" tepat di atasnya jadi bohong — yang
                                     persis membatalkan gunanya bagi admin yang baru
                                     pertama membuka rombongan ini. Tidak terlihat dari
                                     tujuh angka; ketahuan dari potretnya. --}}
                                <input type="text" class="dsb-isian" maxlength="20"
                                    wire:model="deretAwal" placeholder="201"
                                    value="{{ $deretAwal }}">
                            </div>
                            <div>
                                <label class="dsb-label">Berapa kamar</label>
                                <input type="number" min="1" max="60" class="dsb-isian"
                                    wire:model="deretJumlah" value="{{ $deretJumlah }}">
                            </div>
                            <div>
                                <label class="dsb-label">Isi per kamar</label>
                                <input type="number" min="1" max="12" class="dsb-isian"
                                    wire:model="deretKapasitas" value="{{ $deretKapasitas }}">
                            </div>
                            <div>
                                <button type="button" class="dsb-tombol is-lembut" style="--ikon: #db2777"
                                    wire:click="tambahDeretKamar">
                                    <i class="bi bi-123"></i><span>Buat deretnya</span>
                                </button>
                            </div>
                        </div>

                        @forelse ($kamar as $urutan => $satu)
                            <div class="pbg-kamar-baris" wire:key="kamar-{{ $urutan }}">
                                <div>
                                    <label class="dsb-label">Nomor / nama kamar</label>
                                    <input type="text" class="dsb-isian" maxlength="60"
                                        wire:model="kamar.{{ $urutan }}.nama"
                                        value="{{ $satu['nama'] ?? '' }}" placeholder="201">
                                </div>
                                <div>
                                    <label class="dsb-label">Isi per kamar</label>
                                    <input type="number" min="1" max="12" class="dsb-isian"
                                        wire:model="kamar.{{ $urutan }}.kapasitas"
                                        value="{{ $satu['kapasitas'] ?? '' }}">
                                </div>
                                <div class="pbg-terisi-sel">
                                    {{-- "Yang sudah kebagi mana" dijawab DI SINI.

                                         Sebelumnya jawabannya cuma ada di papan kamar
                                         di bawah, jadi admin harus menutup panel,
                                         melihat, lalu membukanya lagi sambil
                                         mengingat-ingat — dan yang paling mudah
                                         terlewat justru kamar yang masih kosong. --}}
                                    <label class="dsb-label">Terisi</label>
                                    @php
                                        $terisi = (int) ($isiKamar[trim((string) ($satu['nama'] ?? ''))] ?? 0);
                                        $muat = (int) ($satu['kapasitas'] ?? 0);
                                    @endphp
                                    <span class="pbg-terisi {{ $terisi === 0 ? 'is-kosong' : ($terisi >= $muat && $muat > 0 ? 'is-penuh' : 'is-sebagian') }}">
                                        {{ $terisi }}/{{ $muat ?: '—' }}
                                    </span>
                                </div>
                                <div>
                                    <button type="button" class="orcha-hapus-baris"
                                        wire:click="hapusKamar({{ $urutan }})"
                                        title="{{ $terisi > 0
                                            ? 'Kamar ini masih berisi '.$terisi.' orang — menghapusnya mengeluarkan mereka'
                                            : 'Hapus kamar ini dari daftar' }}">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <p class="orcha-kosong">Belum ada kamar. Pakai "Buat deretnya" kalau hotel memberi blok bernomor.</p>
                        @endforelse

                        <button type="button" class="pbg-tambah-baris" style="--c: #db2777"
                            wire:click="tambahKamar">
                            <i class="bi bi-plus-lg"></i><span>Tambah satu kamar</span>
                        </button>

                        {{-- Kaki yang MENJELASKAN, bukan tombol sendirian.

                             Sebagai satu tombol di ujung kanan ia menyisakan
                             baris kosong selebar kartu, dan kalimat yang
                             menemaninya bukan pengisi: baris yang namanya
                             kosong atau jumlahnya nol memang DIBUANG diam-diam
                             oleh simpanFasilitas(), dan sebelum ini tidak ada
                             satu pun tempat yang mengatakannya. --}}
                        <div class="pbg-fasil-kaki">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-info-circle-fill"></i></span>

                            <p class="pbg-fasil-kaki-teks">
                                Daftar ini baru berlaku setelah disimpan — petak kursi dan papan
                                kamar di bawah mengikutinya. Baris yang namanya kosong atau
                                jumlahnya nol tidak ikut tersimpan.
                            </p>

                            <button type="button" class="dsb-tombol is-utama" wire:click="simpanFasilitas">
                                <i class="bi bi-check2"></i><span>Simpan Kendaraan &amp; Kamar</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

        @if ($riwayat !== [])
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #64748b"><i class="bi bi-clock-history"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Kembalikan ke Pembagian Sebelumnya</h2>
                                <span class="dsb-kartu-sub">
                                    Sepuluh perubahan terakhir. Yang dikembalikan penempatannya —
                                    peserta yang sudah batal tidak ikut dihidupkan lagi.
                                </span>
                            </span>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        <div class="pbg-riwayat">
                            @foreach ($riwayat as $potret)
                                <div class="pbg-riwayat-baris" wire:key="potret-{{ $potret['urutan'] }}">
                                    <span class="dsb-lencana is-abu">
                                        {{ $potret['sebab'] }}
                                    </span>

                                    <div class="pbg-riwayat-teks">
                                        <strong>
                                            {{ ! empty($potret['pada'])
                                                ? \Carbon\Carbon::parse($potret['pada'])->locale('id')->translatedFormat('d F Y, H:i').' WIB'
                                                : 'waktu tidak tercatat' }}
                                        </strong>
                                        <span>
                                            {{ $potret['sudah_kursi'] }} dapat kursi &middot;
                                            {{ $potret['sudah_kamar'] }} dapat kamar
                                            @if (! empty($potret['oleh']))
                                                &middot; oleh {{ $potret['oleh'] }}
                                            @endif
                                        </span>
                                    </div>

                                    <button type="button" class="dsb-tombol is-lembut" style="--ikon: #b45309"
                                        x-data="{ tanya: @js('Pembagian dikembalikan ke keadaan sebelum "'.$potret['sebab'].'". Yang sekarang ikut dipotret dulu, jadi langkah ini juga bisa dibatalkan.') }"
                                        x-on:click="
                                            if (await window.orchaKonfirmasi(tanya, { judul: 'Kembalikan?', tombol: 'Ya, kembalikan' })) {
                                                $wire.kembalikan({{ (int) $potret['urutan'] }});
                                            }
                                        ">
                                        <i class="bi bi-arrow-counterclockwise"></i><span>Kembalikan</span>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
        @endif
        </div>

        {{-- ===== PESERTA & TEMPAT DUDUK, BERDAMPINGAN =====

             Semua peserta ada di daftar ini, yang sudah ditempatkan maupun
             belum — bukan hanya yang belum. Memindahkan orang yang sudah
             ditempatkan adalah separuh pekerjaannya ("tukar kursi Budi dan
             Agus"), dan daftar yang menyembunyikannya memaksa admin mencarinya
             di dalam petak.

             Berdampingan dengan petak kursinya, bukan di atasnya. Cara
             memakainya dua ketukan — pilih nama, lalu ketuk kursinya — dan
             dengan daftar nama di atas petak, kedua ketukan itu berjarak satu
             layar penuh: admin memilih nama, menggulir ke bawah, lalu lupa
             siapa yang sedang dipegangnya. --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-5 pbg-kartu-peserta">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #16a34a"><i class="bi bi-people-fill"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Peserta Rombongan Ini</h2>
                            <span class="dsb-kartu-sub">
                                Ketuk satu nama, lalu ketuk kursi atau kamarnya di bawah<span
                                    class="pbg-petunjuk-seret"> — atau seret namanya ke sana</span>
                            </span>
                        </span>
                    </div>

                    @if ($terpilih !== '')
                        <span class="dsb-lencana is-ungu">
                            <i class="bi bi-hand-index-thumb"></i>
                            {{ collect($peserta)->firstWhere('kunci', $terpilih)['nama'] ?? 'Terpilih' }}
                            sedang dipegang
                        </span>
                    @endif
                </div>

                <div class="dsb-kartu-isi">
                    @if ($peserta === [])
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-person-dash"></i></span>
                            <p class="dsb-kosong-judul">Belum ada peserta di rombongan ini</p>
                            <p class="dsb-kosong-ket">
                                Pendaftarannya mungkin belum dimasukkan, atau nama pesertanya belum didata.
                                Buka daftar pendaftaran lalu lengkapi namanya dulu.
                            </p>
                        </div>
                    @else
                        <div class="pbg-orang-deret">
                            @foreach ($peserta as $satu)
                                @php
                                    $kelamin = $satu['jenis_kelamin'] ?? null;
                                    $rupa = $kelamin === 'Laki-laki' ? 'is-laki'
                                        : ($kelamin === 'Perempuan' ? 'is-perempuan' : 'is-belum');
                                    $tempat = collect([
                                        filled($satu['kursi'] ?? null)
                                            ? trim(($satu['bus'] ?? '').' kursi '.$satu['kursi'])
                                            : null,
                                        filled($satu['kamar'] ?? null) ? 'kamar '.$satu['kamar'] : null,
                                        // Titik jemput ikut terbaca di sini: yang
                                        // dibutuhkan sopir justru keduanya
                                        // bersamaan — siapa naik di mana, duduk
                                        // di mana.
                                        filled($satu['titik_jemput'] ?? null) ? $satu['titik_jemput'] : null,
                                    ])->filter()->implode(' · ');
                                @endphp

                                <button type="button" wire:key="orang-{{ $satu['kunci'] }}"
                                    class="pbg-orang {{ $terpilih === $satu['kunci'] ? 'is-terpilih' : $rupa }}"
                                    wire:click="pilih(@js($satu['kunci']))"
                                    x-data draggable="true"
                                    x-on:dragstart="window.pbgSeret = @js($satu['kunci']); $el.classList.add('is-diseret')"
                                    x-on:dragend="window.pbgSeret = null; $el.classList.remove('is-diseret')"
                                    title="{{ $satu['pemesan'] }} · {{ $satu['kode'] }}">
                                    @if ($satu['berubah'])
                                        <span class="pbg-belum-simpan" title="Belum tersimpan"></span>
                                    @endif

                                    {{-- Nama ini juga terdaftar di rombongan lain
                                         yang belum berangkat.

                                         Keduanya terhitung di kuota, keduanya
                                         dapat kursi, dan yang satu pasti tidak
                                         datang. --}}
                                    @if (! empty($satu['juga_di']))
                                        <i class="bi bi-exclamation-diamond-fill pbg-ganda"
                                            title="Nama ini juga ada di rombongan {{ $satu['juga_di'] }} — periksa, mungkin terdaftar dua kali."></i>
                                    @endif
                                    <span>
                                        <span class="pbg-orang-nama">{{ $satu['nama'] }}</span>
                                        <span class="pbg-orang-meta">
                                            {{ $kelamin ?: 'L/P belum diisi' }}{{ $tempat !== '' ? ' · '.$tempat : '' }}
                                        </span>
                                    </span>
                                </button>
                            @endforeach
                        </div>

                        {{-- Melengkapi jenis kelamin DARI SINI.

                             Pembagian kamar yang berhenti karena tiga orang belum
                             diisi memaksa admin berpindah ke tiga pendaftaran
                             berbeda lalu kembali — dan yang terjadi berikutnya
                             bukan ia melengkapi data, melainkan ia membagi
                             kamarnya dengan tangan. --}}
                        @php
                            $belumKelamin = collect($peserta)->filter(
                                fn ($satu) => ! in_array($satu['jenis_kelamin'] ?? null, ['Laki-laki', 'Perempuan'], true)
                            );
                        @endphp

                        {{-- Yang jenis kelaminnya hanya diketahui dari formulir
                             kesehatan: sekali tekan untuk seluruh rombongan.

                             Layar sudah MENAMPILKAN nilainya, tetapi yang
                             tersimpan di baris pesertanya masih kosong —
                             dan selama begitu, pembagiannya bergantung pada
                             kaitan lewat NAMA. Begitu ejaan nama diperbaiki,
                             kamarnya terbaca "belum diisi" lagi. --}}
                        @php
                            $dariKesehatan = collect($peserta)
                                ->filter(fn ($satu) => ($satu['kelamin_dari_kesehatan'] ?? false)
                                    && filled($satu['jenis_kelamin'] ?? null));
                        @endphp

                        @if ($dariKesehatan->isNotEmpty())
                            <div class="pbg-awas mt-3">
                                <div class="pbg-awas-baris is-kuning">
                                    <i class="bi bi-clipboard-heart"></i>
                                    <span class="flex-grow-1">
                                        <strong>{{ $dariKesehatan->count() }} jenis kelamin masih menumpang
                                        di formulir kesehatan.</strong>
                                        Kalau ejaan namanya nanti dibetulkan, isian itu hilang dan
                                        kamarnya terbaca belum dibagi. Simpan sekarang supaya menempel.
                                    </span>
                                    <button type="button" class="dsb-tombol is-lembut" style="--ikon: #b45309"
                                        wire:click="ambilKelaminDariKesehatan">
                                        <i class="bi bi-download"></i><span>Ambil semuanya</span>
                                    </button>
                                </div>
                            </div>
                        @endif

                        @if ($belumKelamin->isNotEmpty())
                            <div class="pbg-awas mt-3">
                                <div class="pbg-awas-baris is-kuning">
                                    <i class="bi bi-gender-ambiguous"></i>
                                    <span>
                                        <strong>{{ $belumKelamin->count() }} peserta belum diisi jenis kelaminnya.</strong>
                                        Pembagian kamar otomatis tidak menebaknya dari nama — nama Indonesia
                                        sering dipakai keduanya, dan tebakan yang salah berarti satu orang
                                        tidur di kamar yang salah. Isi di bawah ini:
                                    </span>
                                </div>
                            </div>

                            <div class="pbg-orang-deret mt-2">
                                @foreach ($belumKelamin as $satu)
                                    <span class="pbg-orang is-belum" wire:key="kelamin-{{ $satu['kunci'] }}">
                                        <span>
                                            <span class="pbg-orang-nama">{{ $satu['nama'] }}</span>
                                            <span class="pbg-orang-meta">{{ $satu['kode'] }}</span>
                                        </span>
                                        <span class="d-inline-flex gap-1">
                                            <button type="button" class="dsb-tabel-btn"
                                                wire:click="setKelamin(@js($satu['kunci']), 'Laki-laki')"
                                                title="Laki-laki">L</button>
                                            <button type="button" class="dsb-tabel-btn"
                                                wire:click="setKelamin(@js($satu['kunci']), 'Perempuan')"
                                                title="Perempuan">P</button>
                                        </span>
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <div class="dsb-kartu k-7 pbg-kartu-petak">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-bus-front"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Tempat Duduk</h2>
                            <span class="dsb-kartu-sub">
                                Depan di atas, lorong di tengah. Ketuk kursi berpenghuni
                                untuk menukar dengan yang sedang dipegang.
                            </span>
                        </span>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    @if ($petak === [])
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-bus-front"></i></span>
                            <p class="dsb-kosong-judul">Belum ada kendaraan yang didaftarkan</p>
                            <p class="dsb-kosong-ket">
                                Buka <strong>Kendaraan &amp; Kamar yang Disiapkan</strong> di atas,
                                tambahkan busnya, lalu petak kursinya tergambar di sini.
                            </p>
                        </div>
                    @else
                        @php
                            // Penghuni dipetakan sekali untuk SELURUH petak: mencari
                            // di dalam gelung kursi berarti seratus pencarian untuk
                            // satu bus empat puluh empat kursi.
                            $penghuniKursi = [];

                            foreach ($peserta as $satu) {
                                if (blank($satu['kursi'] ?? null)) {
                                    continue;
                                }

                                $kunciKursi = trim((string) ($satu['bus'] ?? '')).'|'.trim((string) $satu['kursi']);
                                $penghuniKursi[$kunciKursi][] = $satu;
                            }
                        @endphp

                        @foreach ($petak as $kendaraanPetak)
                            <div class="pbg-kendaraan" wire:key="petak-{{ $loop->index }}">
                                <div class="pbg-kendaraan-kepala">
                                    <span class="pbg-kendaraan-nama">{{ $kendaraanPetak['nama'] }}</span>
                                    <span class="dsb-lencana is-abu">
                                        {{ $kendaraanPetak['jumlah_kursi'] }} kursi · tata {{ $kendaraanPetak['tata'] }}
                                    </span>
                                    @php
                                        $terisiBus = collect($peserta)->filter(
                                            fn ($satu) => (string) ($satu['bus'] ?? '') === $kendaraanPetak['nama']
                                                && filled($satu['kursi'] ?? null)
                                        )->count();
                                    @endphp
                                    <span class="dsb-lencana {{ $terisiBus === 0 ? 'is-abu' : 'is-hijau' }}">
                                        {{ $terisiBus }} terisi
                                    </span>
                                </div>

                                @php
                                    /* Posisi lorong dibaca dari baris PERTAMA, yang
                                       selalu baris penuh — baris terakhir bisa berupa
                                       bangku belakang yang seluruh sisanya null. */
                                    $posisiLorong = array_search(null, $kendaraanPetak['baris'][0] ?? [], true);

                                    /* Lebarnya dibaca dari peubah CSS, bukan
                                       diketik ulang sebagai angka. Angka yang
                                       ditulis di dua tempat pasti berbeda suatu
                                       hari — dan saat itu terjadi, kursinya
                                       melimpah ke kursi sebelah tanpa satu pun
                                       galat. */
                                    $kolomPetak = collect(range(0, max(0, ($kendaraanPetak['lebar'] ?? 5) - 1)))
                                        ->map(fn ($i) => $i === $posisiLorong
                                            ? 'var(--pbg-lorong-w)'
                                            : 'minmax(var(--pbg-kursi-w), var(--pbg-kursi-maks))')
                                        ->implode(' ');
                                @endphp

                                {{-- Wadah bergulir.

                                     Tata 2-3 selebar 6 kolom tidak muat di
                                     ponsel; tanpa wadah ini yang bergeser
                                     SELURUH halaman, bukan petaknya saja —
                                     dan halaman yang bisa digeser ke samping
                                     membuat tombol di tepi kanan hilang. --}}
                                <div class="pbg-petak-gulir">
                                <div class="pbg-petak" style="grid-template-columns: {{ $kolomPetak }}">
                                    @foreach ($kendaraanPetak['baris'] as $baris)
                                            @foreach ($baris as $sel)
                                                @if ($sel === null)
                                                    <span class="pbg-lorong"></span>
                                                @else
                                                    @php
                                                        /* Kursi jendela: kolom paling kiri dan paling
                                                           kanan. Permintaan yang paling sering datang —
                                                           "ibu saya minta dekat jendela" — sebelumnya
                                                           hanya bisa dijawab dengan menghitung kolom
                                                           pakai jari. */
                                                        $kolomIni = $loop->index;
                                                        $jendela = $kolomIni === 0
                                                            || $kolomIni === count($baris) - 1;

                                                        $isi = $penghuniKursi[$kendaraanPetak['nama'].'|'.$sel] ?? [];
                                                        $orang = $isi[0] ?? null;
                                                        $bentrok = count($isi) > 1;
                                                        $kelaminKursi = $orang['jenis_kelamin'] ?? null;
                                                        $rupaKursi = $bentrok ? 'is-bentrok'
                                                            : ($orang === null ? ''
                                                                : ($kelaminKursi === 'Laki-laki' ? 'is-isi is-laki'
                                                                    : ($kelaminKursi === 'Perempuan' ? 'is-isi is-perempuan' : 'is-isi is-belum')));
                                                    @endphp

                                                    <button type="button"
                                                        class="pbg-kursi {{ $rupaKursi }} {{ $jendela ? 'is-jendela' : '' }}"
                                                        wire:click="tempatkanKursi(@js($kendaraanPetak['nama']), @js($sel))"
                                                        x-data
                                                        @if ($orang)
                                                            draggable="true"
                                                            x-on:dragstart="window.pbgSeret = @js($orang['kunci']); $el.classList.add('is-diseret')"
                                                            x-on:dragend="window.pbgSeret = null; $el.classList.remove('is-diseret')"
                                                        @endif
                                                        x-on:dragover.prevent="$el.classList.add('is-sasaran')"
                                                        x-on:dragleave="$el.classList.remove('is-sasaran')"
                                                        x-on:drop.prevent="
                                                            $el.classList.remove('is-sasaran');
                                                            if (window.pbgSeret) {
                                                                $wire.seretKeKursi(window.pbgSeret, @js($kendaraanPetak['nama']), @js($sel));
                                                                window.pbgSeret = null;
                                                            }
                                                        "
                                                        title="{{ $orang
                                                            ? $orang['nama'].' — '.$orang['pemesan'].' ('.$orang['kode'].')'
                                                            : 'Kursi '.$sel.' masih kosong' }}">
                                                        <span class="pbg-kursi-nomor">
                                                            {{ $sel }}@if ($jendela)<i class="bi bi-window"></i>@endif
                                                        </span>
                                                        @if ($orang)
                                                            <span class="pbg-kursi-nama">{{ $orang['nama'] }}</span>
                                                        @endif
                                                    </button>
                                                @endif
                                            @endforeach
                                    @endforeach
                                </div>
                                </div>

                                {{-- Keterangan warna, sekali per kendaraan.

                                     Petak berwarna tanpa keterangan menuntut
                                     admin menebak artinya dari isi kursinya —
                                     dan tebakan itu salah persis pada kursi
                                     yang jenis kelaminnya belum diisi. --}}
                                <div class="pbg-kunci-warna">
                                    <span><i class="pbg-titik is-laki"></i> Laki-laki</span>
                                    <span><i class="pbg-titik is-perempuan"></i> Perempuan</span>
                                    <span><i class="pbg-titik is-belum"></i> L/P belum diisi</span>
                                    <span><i class="bi bi-window"></i> kursi jendela</span>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>

        {{-- ===== PAPAN KAMAR ===== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #db2777"><i class="bi bi-door-closed-fill"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Kamar</h2>
                            <span class="dsb-kartu-sub">
                                Biru laki-laki, merah muda perempuan, oranye tercampur.
                                Kamar tercampur tidak dilarang — pasangan suami-istri memang satu
                                kamar — hanya ditandai supaya yang tidak disengaja tidak lolos.
                            </span>
                        </span>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    @if ($kamar === [])
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-door-closed"></i></span>
                            <p class="dsb-kosong-judul">Belum ada kamar yang didaftarkan</p>
                            <p class="dsb-kosong-ket">
                                Buka <strong>Kendaraan &amp; Kamar yang Disiapkan</strong> di atas.
                                Kalau hotel memberi blok bernomor, pakai "Buat deretnya".
                            </p>
                        </div>
                    @else
                        <div class="pbg-kamar-rak">
                            @foreach ($kamar as $satuKamar)
                                @php
                                    $namaKamar = (string) ($satuKamar['nama'] ?? '');
                                    $kapasitas = (int) ($satuKamar['kapasitas'] ?? 0);
                                    $penghuni = collect($peserta)->filter(
                                        fn ($satu) => (string) ($satu['kamar'] ?? '') === $namaKamar
                                    )->values();
                                    $kelaminKamar = $penghuni->pluck('jenis_kelamin')->filter()->unique()->values();
                                    $rupaKamar = $penghuni->isEmpty() ? ''
                                        : ($kelaminKamar->count() > 1 ? 'is-campur'
                                            : ($kelaminKamar->first() === 'Laki-laki' ? 'is-laki'
                                                : ($kelaminKamar->first() === 'Perempuan' ? 'is-perempuan' : '')));
                                    $sisa = max(0, $kapasitas - $penghuni->count());
                                @endphp

                                <div class="pbg-kamar {{ $rupaKamar }} {{ $sisa === 0 ? 'is-penuh' : '' }}"
                                    wire:key="papan-kamar-{{ $namaKamar }}"
                                    wire:click="tempatkanKamar(@js($namaKamar))"
                                    x-data
                                    x-on:dragover.prevent="$el.classList.add('is-sasaran')"
                                    x-on:dragleave="$el.classList.remove('is-sasaran')"
                                    x-on:drop.prevent="
                                        $el.classList.remove('is-sasaran');
                                        if (window.pbgSeret) {
                                            $wire.seretKeKamar(window.pbgSeret, @js($namaKamar));
                                            window.pbgSeret = null;
                                        }
                                    "
                                    title="{{ $sisa === 0
                                        ? 'Kamar '.$namaKamar.' sudah penuh'
                                        : 'Ketuk untuk menaruh yang sedang dipegang di kamar '.$namaKamar }}">
                                    <div class="pbg-kamar-kepala">
                                        <span>{{ $namaKamar }}</span>
                                        <span class="pbg-kamar-sisa">
                                            {{ $penghuni->count() }}/{{ $kapasitas }}
                                        </span>
                                    </div>

                                    @if ($penghuni->isEmpty())
                                        <div class="pbg-kamar-kosong">masih kosong</div>
                                    @else
                                        <div class="pbg-kamar-isi">
                                            @foreach ($penghuni as $orangKamar)
                                                <div class="pbg-kamar-orang">
                                                    <span>
                                                        @if ($orangKamar['berubah'])
                                                            <span class="pbg-belum-simpan d-inline-block me-1"></span>
                                                        @endif
                                                        {{ $orangKamar['nama'] }}
                                                    </span>
                                                    {{-- stopPropagation: tanpa itu, mengeluarkan
                                                         seseorang ikut terbaca sebagai ketukan pada
                                                         kamarnya — dan orang yang sedang dipegang
                                                         langsung masuk menggantikannya. --}}
                                                    <button type="button" class="pbg-keluarkan"
                                                        wire:click.stop="kosongkanKamar(@js($orangKamar['kunci']))"
                                                        title="Keluarkan {{ $orangKamar['nama'] }} dari kamar ini">
                                                        <i class="bi bi-x-lg"></i>
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
