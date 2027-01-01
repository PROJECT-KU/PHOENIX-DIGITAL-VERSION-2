@section('title')
Daftarkan Rombongan || lemon
@stop

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon — patokan yang sama dengan
         daftar pendaftaran yang membawa admin ke sini.

         Layar ini sempat jadi satu-satunya di seluruh Orcha yang masih
         memakai rupa lama: judul gradasi ungu, breadcrumb, dan kepala bagian
         bernomor bulat. Tombol yang membukanya duduk di kepala ber-dsb,
         sehingga admin menekan tombol di layar baru lalu mendarat di layar
         yang terasa aplikasi lain. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    {{-- Masih dibutuhkan: awalan "Rp" di isian harga dan penanda WhatsApp. --}}
    @include('livewire.pages.admin.orcha.partials.gaya')
    {{-- Pil keterangan .ob-ket: dipakai pita "datang dari daftar tunggu" di
         bawah. Partialnya dibungkus @once, jadi layar yang sudah memuatnya
         lewat jalan lain tidak memuat dua kali. --}}
    @include('livewire.pages.admin.orcha.partials.borang-gaya')

    <style>
        /* .dsb-kartu tidak membawa jarak dalam sendiri — yang memberi jarak
           biasanya .dsb-kartu-isi. Layar ini tidak memakainya supaya jumlah
           <div> tetap sama dengan markah lamanya, jadi jaraknya dipasang di
           kartunya. */
        .dk-kartu { padding: 18px; }
        @media (min-width: 992px) { .dk-kartu { padding: 22px 24px; } }

        /* Kepala bagian tanpa garis bawah dan tanpa jarak dalam: ia sudah
           berada DI DALAM kartu yang punya jaraknya sendiri. */
        .dk-kepala { padding: 0; border-bottom: 0; margin-bottom: 16px; }

        /* Nomor langkah tetap ada, tetapi sebagai angka di dalam ubin ikon
           dsb — bukan bulatan biru bergradasi yang jadi penanda rupa lama. */
        .dk-nomor { font-weight: 800; font-size: .95rem; line-height: 1; }

        /* Pita peringatan dalam bahasa rupa dasbor. Dasbor belum punya kelas
           bersama untuknya; dua yang dipakai di sini bentuknya sama dengan
           .pb-kotak di layar Pembatalan. */
        .dk-kotak {
            display: flex; align-items: flex-start; gap: 11px;
            border: 1px solid var(--dsb-tepi); border-radius: 13px;
            padding: 12px 14px; margin-bottom: 14px;
            font-size: .85rem; line-height: 1.55; color: var(--dsb-tinta);
        }
        /* Ikonnya DIBERI petak bertint, tidak telanjang di tepi kalimat.

           Dua sebabnya, keduanya sudah tercatat di layar ini. Pertama, bentuk
           yang sama sudah dipakai .dk-rab-kosong dan kepala seksi — ikon
           telanjang di sebelah kalimat bold membuat pita ini terbaca sebagai
           bentuk lain, padahal perannya sama. Kedua, petaknya memberi kalimat
           pangkal yang tetap: tanpa itu, baris kedua kalimat mulai di tempat
           yang berbeda dari ikonnya dan pita dua baris terbaca miring.

           currentColor: tiap ragam (awas/bahaya/aman) sudah membawa warnanya
           sendiri, jadi tintnya ikut tanpa satu pun warna diketik ulang. */
        .dk-kotak > i.bi {
            flex: 0 0 auto;
            display: flex; align-items: center; justify-content: center;
            width: 28px; height: 28px; border-radius: 9px;
            font-size: .95rem; line-height: 1;
            background: color-mix(in srgb, currentColor 13%, transparent);
        }

        /* Kotak yang berdiri sebagai KOLOM di dalam .row, bukan menumpuk di
           dalam kolom lain.

           .dk-kotak membawa margin-bottom: 14px untuk tumpukan di dalam satu
           kolom. Dipakai sebagai col-12 terakhir di dalam row g-3, margin itu
           menumpuk di atas jarak kisinya dan menyisakan lajur kosong di dasar
           kartu — lubang yang persis sama dengan yang hendak dihilangkan. */
        .dk-kotak-baris > .dk-kotak,
        .dk-kotak-baris > .dsb-label-ket { margin-bottom: 0; }

        /* Nama paket yang lebih panjang daripada pemilihnya dipotong di tengah
           huruf oleh <select> bawaan: "Open Trip Dieng Sunrise (UJI COBA) · 21 D".
           Terpotret 23 Des 2026. Elipsis tidak memanjangkan tempatnya, tapi ia
           MENGATAKAN bahwa ada yang terpotong — tanpa itu "21 D" terbaca sebagai
           tanggal yang memang begitu bunyinya. */
        .dk-kartu select.dsb-isian { text-overflow: ellipsis; }
        /* min-width: 0 pada kalimatnya.

           .dk-kotak adalah flex, dan anak flex memakai min-width: auto — jadi
           ia TIDAK bisa menyusut di bawah lebar isi terlebarnya. Begitu sebuah
           tombol ditaruh di dalam kalimat, tombol itulah yang menjadi lantai
           lebarnya: terukur 23 Des 2026 di 390px, tombol "Catat DP yang sudah
           masuk" menonjol 14px melewati tepi kotak kuningnya.

           Tidak tersentuh tujuh angka — menonjol keluar kotak induk bukan
           gulir mendatar dan bukan tumpang tindih. */
        .dk-kotak > span { min-width: 0; }

        /* Ikon yang ikut mengalir di dalam kalimat — lihat catatan di kotak draf. */
        .dk-kotak-ikon { margin-right: 6px; }
        .dk-kotak.is-bahaya { background: #fef2f2; border-color: #fecaca; color: #9b2530; }
        /* Hijau, bukan kuning: "tidak ada yang perlu dipilih di sini" adalah
           keadaan yang BENAR, bukan sesuatu yang kurang. Diberi warna awas, ia
           terbaca sebagai langkah yang terlewat, dan admin akan mencari-cari
           pemilih yang memang sengaja tidak ada. */
        .dk-kotak.is-aman { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }

        /* Bilah sumber angka uang TIDAK punya gaya sendiri lagi.
         *
         * Ia memakai .dk-kotak.is-beraksi — bentuk yang sudah melewati
         * belasan koreksi pemilik proyek: ikon berpetak bertint, tombol
         * berjangkar kanan dan sebaris dengan kalimatnya, turun melebar penuh
         * di bawah 576px. Yang dulu ditulis di sini mengulang semuanya dengan
         * angka yang sedikit berbeda (padding 11/13 vs 12/14, radius 12 vs
         * 13, huruf .82 vs .85rem, dan tombolnya sendiri), jadi satu peran
         * tergambar dua rupa.
         *
         * Yang hilang bersama gaya lamanya, dan itu disengaja: aturan
         * "tombolnya TIDAK menyusut". Tombol .dsb-tombol memang tidak
         * menyusut, dan di bawah 576px ia turun ke barisnya sendiri melebar
         * penuh — bentuk yang sudah dipakai pita lain dan terukur. */

        /* Kotak uang yang terkunci: terbaca terkunci, tetap terbaca ISINYA.
         *
         * Angkanya TIDAK diredupkan. Yang diredupkan latarnya. Angka uang yang
         * dipudarkan adalah angka yang dibacakan salah ke pelanggan. */
        .orcha-rupiah input[readonly] { background: #f8fafc; cursor: default; }
        .orcha-rupiah input[readonly]:focus { box-shadow: none; }

        /* Tombol yang menyamar jadi tautan, di dalam baris keterangan.

           <button> karena yang dilakukannya memang bukan berpindah halaman —
           <a href="#"> di tempat ini menambah "#" ke alamat, dan tombol
           kembali peramban lalu dipakai admin untuk membatalkan isian yang
           sudah panjang. Rupanya tautan supaya tidak bersaing perhatian
           dengan tombol simpan. */
        .dk-tautan {
            background: none; border: 0; padding: 0;
            font: inherit; color: var(--dsb-utama);
            font-weight: 600;
            text-decoration: underline;
            cursor: pointer;
        }
        .dk-tautan:hover { color: var(--dsb-tinta); }

        /* Garis bawahnya DITIPISKAN dan diturunkan, bukan dihapus.

           Terpotret pemilik proyek 24 Des 2026 di kartu Peserta: "Ada peserta
           yang tidak ditagih?" jadi hal paling mencolok di kartu itu — lebih
           mencolok daripada angka sisa kursi yang justru isinya. Sebabnya
           garis bawah bawaan peramban: setebal hurufnya dan menempel di
           dasarnya, jadi pada teks keterangan 0,76rem ia membaca sebagai blok
           pekat, bukan sebagai garis.

           Dihapus sama sekali bukan jalan keluarnya. Yang menandai sesuatu
           bisa ditekan di layar sentuh hanya bentuknya — hover TIDAK ADA di
           tablet, dan aturan yang sama sudah ditulis untuk tombol merusak. */
        .dk-tautan {
            text-decoration-thickness: 1px;
            text-underline-offset: .22em;
            text-decoration-color: color-mix(in srgb, var(--dsb-utama) 45%, transparent);
        }
        .dk-tautan:hover { text-decoration-color: currentColor; }
        .dk-tautan:focus-visible {
            outline: 2px solid color-mix(in srgb, var(--dsb-utama) 55%, transparent);
            outline-offset: 3px;
            border-radius: 4px;
        }

        /* ===================== KARTU RAB =====================

           Ubin angka RAB yang dipilih. Warnanya dari peubah dsb, bukan
           heksa sendiri: kartu ini duduk di antara kartu-kartu dsb, dan
           satu-satunya yang berwarna lain akan terbaca sebagai tempelan. */
        .dk-rab {
            border: 1px solid var(--dsb-tepi);
            border-radius: 14px;
            padding: 14px 16px;
            background: #f8fafc;
        }

        .dk-rab-kepala {
            display: flex; align-items: center; flex-wrap: wrap; gap: 6px;
            margin-bottom: 8px;
        }

        /* ms-auto pada tombol "Lepas RAB" baru berlaku kalau barisnya memang
           belum penuh; di ponsel ia turun ke baris sendiri dan rata kiri,
           dan itu memang yang diinginkan. */
        .dk-rab-judul {
            font-weight: 700; font-size: .95rem; line-height: 1.4;
            color: var(--dsb-tinta); margin-bottom: 12px;
        }

        /* 128px, bukan 150px — diukur, bukan ditaksir.

           Di layar 390px ruang dalam kartunya tinggal 290px: dua kolom
           150px berikut selanya butuh 316px, jadi auto-fit jatuh ke SATU
           kolom dan kelima selnya menumpuk jadi kartu setinggi layar.
           Dengan 128px keduanya muat (128+16+128 = 272), dan angka yang
           dibandingkan admin berdiri berdampingan seperti di desktop. */
        .dk-rab-angka {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(128px, 1fr));
            gap: 10px 16px;
        }

        /* min-width: 0 pada selnya, bukan hanya pada petaknya.

           Anak grid bawaannya min-width: auto, jadi sel berisi nama
           pelanggan yang panjang melebarkan kolomnya melewati kartunya —
           dan yang terjadi bukan teks terpotong melainkan gulir mendatar di
           seluruh halaman. */
        .dk-rab-sel { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .dk-rab-sel .lbl { font-size: .72rem; color: var(--dsb-redup); text-transform: uppercase; letter-spacing: .04em; }
        .dk-rab-sel .nil { font-size: .9rem; font-weight: 700; color: var(--dsb-tinta); overflow-wrap: anywhere; }
        .dk-rab-sel .nil.hijau { color: #15803d; }
        .dk-rab-sel .nil.merah { color: #b91c1c; }

        .dk-rab-ket {
            margin: 12px 0 0; font-size: .78rem; line-height: 1.6;
            color: var(--dsb-redup);
        }

        /* Centang "tanpa RAB": seluruh barisnya bisa diklik, bukan cuma
           kotak 13 piksel di ujung kiri. */

        /* ===== Keadaan "belum ada RAB" — SATU blok, bukan tiga =====

           Keluhan pemilik proyek 23 Des 2026: "pastikan tidak ada space kosong
           seperti [Catat Sewa] yang clean".

           Yang terpotret bukan jarak yang kurang rapi melainkan KONTROL YANG
           TIDAK PUNYA ISI: pemilih RAB selebar lajurnya (±700px di layar 1470)
           berisi satu baris ajakan memilih dan tidak satu pun pilihan di
           baliknya — lalu di bawahnya pita kuning yang mengatakan persis itu
           sekali lagi. Dua blok untuk satu kabar, dan yang paling menonjol di
           antaranya justru yang paling kosong.

           Kalimat ajakannya sengaja TIDAK dikutip di komentar ini: komentar CSS
           ikut terender ke dalam HTML, dan penjaga assertDontSee atas kalimat
           itu memerah karena komentar — bukan karena pemilihnya terbit. Sudah
           terjadi saat blok ini ditulis.

           Mengecilkan pemilihnya bukan jawabannya: pemilih kecil yang tetap
           tidak bisa dipilih hanya memindahkan lubangnya ke kanan. Yang benar
           TIDAK MERENDERNYA — dan menaruh di tempatnya satu-satunya tindakan
           yang memang tersedia.

           Bertint dan bergaris, bukan teks telanjang: kotak tanpa latar dan
           tanpa garis terhitung wadahKosong oleh periksa-rapi.js, catatan yang
           sudah menggigit dua kali di layar ini. */
        .dk-rab-kosong {
            /* KISI tiga lajur, bukan baris lentur.

               Bentuk lenturnya menyisakan dua lubang sekaligus, dan keduanya
               terpotret 23 Des 2026. Kalimat keterangannya berbagi lajur
               dengan tombol, jadi ia pecah dua baris padahal pitanya selebar
               1400px — lalu baris keduanya pendek, dan di sebelah kanannya
               menganga ruang sampai ke tombol.

               Dengan kisi: judul dan tombol berbagi baris PERTAMA, dan
               kalimatnya menempati baris kedua SELEBAR sisa pita — termasuk
               ruang di bawah tombolnya. Keduanya hilang sekaligus, dan
               pitanya turun dari tiga baris jadi dua. */
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            column-gap: 12px; row-gap: 2px;
            padding: 13px 16px; border-radius: 12px;
            background: #fffbeb; border: 1px solid #fde68a; color: #92400e;
        }
        /* Ketiganya di baris pertama dan ditengahkan satu sama lain. Pusat
           yang dihitung dari tinggi baris yang SAMA tidak bisa berselisih —
           pelajaran yang sudah ditulis di .sw-bantu-cara i, dan di bentuk
           lentur sebelumnya ikon ini meleset 7px dari judulnya. */
        .dk-rab-kosong-ikon {
            grid-row: 1; grid-column: 1; align-self: center;
            display: inline-flex; align-items: center; justify-content: center;
            width: 36px; height: 36px; border-radius: 10px;
            background: #fef3c7; color: #b45309; font-size: 1rem; line-height: 1;
        }
        .dk-rab-kosong-judul {
            grid-row: 1; grid-column: 2; align-self: center;
            font-weight: 800; font-size: .9rem; line-height: 1.4; min-width: 0;
        }
        .dk-rab-kosong .dsb-tombol { grid-row: 1; grid-column: 3; align-self: center; }
        /* Kalimatnya menembus sampai lajur tombol — itu yang menutup lubang di
           bawah tombol. Lajur pertama dibiarkan kosong supaya ia menjorok
           sejajar judulnya, bukan sejajar ikonnya. */
        .dk-rab-kosong-ket {
            grid-row: 2; grid-column: 2 / -1;
            font-size: .82rem; line-height: 1.55; min-width: 0;
        }
        @media (max-width: 575.98px) {
            /* Tombol turun ke barisnya sendiri DAN melebar penuh: tombol
               selebar isinya yang berdiri sendiri di satu baris meninggalkan
               lubang yang baru saja ditutup di lebar lain. */
            .dk-rab-kosong { grid-template-columns: auto minmax(0, 1fr); row-gap: 10px; }
            .dk-rab-kosong .dsb-tombol {
                grid-row: 3; grid-column: 1 / -1; justify-content: center;
            }
            .dk-rab-kosong-ket { row-gap: 2px; }
        }

        /* Pernyataan "tanpa RAB" berwadah garis rambut, bukan kalimat
           telanjang.

           Sebelumnya ia satu baris teks yang menggantung di bawah pita kuning,
           panjangnya ±1150px di pita selebar 1400 — dan sisanya kosong tanpa
           ada yang menutupnya. Berwadah, barisnya penuh selebar kartu dan
           kartu 1 berisi DUA benda yang sengaja, bukan satu panel berwarna
           ditambah kalimat yang tercecer.

           Garis rambut, bukan latar berwarna: ia bukan peringatan dan bukan
           tindakan utama — ia pilihan yang sengaja dibuat tidak memanggil. */
        .dk-tanpa-kotak {
            padding: 11px 14px; border: 1px solid var(--dsb-tepi); border-radius: 12px;
            background: #fff;
        }

        .dk-tanpa {
            display: flex; align-items: flex-start; gap: 9px;
            font-size: .85rem; line-height: 1.6; color: var(--dsb-tinta);
            cursor: pointer; margin: 0;
        }
        .dk-tanpa input { margin-top: 4px; flex-shrink: 0; }


        /* ===== Kepala "Rombongan terdaftar" — seragam dengan Catat Sewa =====

           Pola yang sama persis dengan .sw-tuntas di layar sewa: satu kolom di
           tengah, lebarnya dibatasi supaya kalimatnya tidak terbentang selebar
           layar 1920. Permintaan pemilik proyek 23 Des 2026, dan sebabnya
           terbaca sekali pakai: kedua layar menjawab pertanyaan yang sama —
           pesanannya jadi, inilah kodenya, inilah angkanya. */
        /* width: 100% DINYATAKAN, tidak dibiarkan ke bawaan.

           Induknya (.dk-kartu) adalah flex, jadi anak flex ini menyusut ke
           lebar ISINYA — terukur 394px di layar 1280, bukan 544px yang
           dijanjikan max-width. Akibatnya dua kartu angka tidak muat
           bersebelahan dan bertumpuk, masing-masing selebar penuh dengan
           separuh kanan putih. Terukur 23 Des 2026. */
        .dk-tuntas { width: 100%; max-width: 34rem; margin: 0 auto 4px; text-align: center; }
        /* Diameter tetap, dan bertint. Tanpa latar, kotaknya tidak memuat teks,
           gambar, latar, maupun garis menurut periksa-rapi.js — ikon font
           digambar lewat ::before, yang tidak terlihat oleh alat ukur mana pun —
           jadi ia terhitung wadahKosong. Sudah menggigit di layar sewa. */
        .dk-tuntas-ikon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 56px; height: 56px; border-radius: 50%;
            background: #dcfce7; color: #15803d; font-size: 1.75rem; line-height: 1;
        }
        .dk-tuntas-judul { margin: 12px 0 4px; font-size: 1.05rem; font-weight: 800; }
        .dk-tuntas-ket { margin: 0; font-size: .88rem; color: var(--dsb-redup); }
        .dk-tuntas-angka {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 10px;
            margin-top: 16px;
        }
        /* Ikon SEBARIS dengan teksnya, bukan ditumpuk: label terpanjangnya
           ("Total tagihan") jauh lebih pendek daripada kartunya, dan tanpa ikon
           separuh kanan tiap kartu putih. */
        .dk-tuntas-pos {
            flex: 1 1 12.5rem; min-width: 0;
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; border: 1px solid var(--dsb-tepi); border-radius: 12px;
            background: #fcfdff; text-align: left;
        }
        .dk-tuntas-pos-ikon {
            display: inline-flex; align-items: center; justify-content: center;
            flex: 0 0 auto; width: 36px; height: 36px; border-radius: 10px;
            background: #eff6ff; color: #1d4ed8; font-size: 1rem; line-height: 1;
        }
        /* min-width: 0 — tanpa ini anak flex memakai min-content dan angka
           terpanjang mendorong kartunya melewati tepi barisnya. */
        .dk-tuntas-pos-teks { display: grid; min-width: 0; }
        .dk-tuntas-pos-label {
            font-size: .7rem; font-weight: 800; letter-spacing: .06em;
            text-transform: uppercase; color: var(--dsb-redup);
        }
        /* nowrap, dan basis kartunya dinaikkan supaya nowrap itu tidak pernah
           perlu memotong apa pun.

           Terukur 23 Des 2026 di 768 dan 1280: "Rp 31.500.000" pecah jadi "Rp"
           di baris satu dan angkanya di baris dua. Yang membacanya menduga
           digit yang hilang lalu memakainya untuk memutuskan — dan di layar
           ini angkanya adalah seluruh tagihan satu rombongan.

           Tujuh angka periksa-rapi.js TIDAK menyentuh ini: tidak ada yang
           tertimpa, tidak ada yang kosong, tidak ada gulir. Yang
           menangkapnya probe tinggi baris. */
        .dk-tuntas-pos-nilai {
            margin-top: 2px; font-size: .98rem; font-weight: 800;
            font-variant-numeric: tabular-nums; white-space: nowrap;
        }

        /* ===== Lembar serah: kode di kiri, tautan di kanan =====

           Sebelumnya bertumpuk satu kolom, dan separuh kanan kartunya kosong di
           meja — kode pemesanan cuma 13 huruf. Yang mengisinya pekerjaan yang
           memang dilakukan di sini: keduanya disalin.

           Percobaan pertama menyejajarkan tombolnya dengan align-content:
           space-between di tiap kolom. Tombolnya memang berjajar, tapi caranya
           salah: kolom yang isinya lebih pendek DIREGANGKAN, jadi di bawah
           tautan satu baris menganga ±60px sebelum tombolnya. Terpotret
           pemilik proyek 23 Des 2026, "pastikan tidak ada space kosong".

           Sekarang ketiga barisnya milik kisi LUAR: label sebaris label, nilai
           sebaris nilai, tombol sebaris tombol. display: contents menaikkan
           anak tiap kolom jadi anak kisi luar, dan grid-auto-flow: column
           mengisinya kolom demi kolom. Tombolnya berjajar karena memang satu
           baris kisi — bukan karena kolomnya diregangkan. Nilainya dipusatkan
           di barisnya supaya tautan setinggi 18px tidak menggantung di atas
           baris setinggi kode 1,6rem. */
        /* DUA KARTU, bukan satu kotak berisi dua kolom. Permintaan pemilik
           proyek 23 Des 2026: "bisa di buat card yang berbeda supaya rapi dan
           clean". Keduanya memang dua pekerjaan yang terpisah — kode dibacakan
           lewat telepon, tautan ditempel ke WhatsApp — dan sebelumnya cuma
           dipisahkan oleh jarak di dalam satu kotak.

           Tingginya disamakan dari BARIS NILAINYA, bukan dari kartunya.
           Menyamakan tinggi kartu (align-items: stretch) mengembalikan cacat
           yang baru saja diperbaiki: kartu yang isinya lebih pendek punya
           ruang menganga di bawah tombolnya. Dengan .dk-serah-nilai bertinggi
           minimum tetap, kode 1,6rem dan tautan 0,82rem menempati baris yang
           sama tingginya — kartunya jadi sama tinggi dengan sendirinya, dan
           tidak ada yang diregangkan. */
        .dk-serah { display: grid; gap: 12px; }
        /* Kartu setinggi baris, dan medan nilainya yang menyerap selisihnya
           (grid-template-rows: auto 1fr). Kalau kartunya yang disamakan tanpa
           itu, kartu yang isinya lebih pendek menyisakan ruang menganga di
           bawah tombolnya — cacat yang persis baru diperbaiki. Di sini
           selisihnya jatuh ke DALAM medan bergaris, dan di sana ia terbaca
           sebagai tinggi medan, bukan sebagai lubang. */
        .dk-serah-pos {
            display: grid; grid-template-rows: auto 1fr; gap: 9px;
            min-width: 0; padding: 14px 16px; border-radius: 16px;
            border: 1px solid #bbf7d0; background: #f0fdf4;
        }
        /* Label jadi kapital kecil berikon: ia judul kartunya sekarang, bukan
           keterangan yang menggantung di atas angka. */
        .dk-serah-label {
            display: flex; align-items: center; gap: 7px;
            font-size: .72rem; font-weight: 800; letter-spacing: .06em;
            text-transform: uppercase; color: #15803d;
        }
        .dk-serah-label i { font-size: .95rem; line-height: 1; }
        /* Nilai dan tombol salin SEBARIS di dalam satu medan putih: nilainya
           mengisi kiri, tombolnya berjangkar di kanan. Sebelumnya tombol
           ditaruh di baris sendiri dan keduanya menumpuk di kiri — kartu
           selebar 503px dengan kode 259px menyisakan separuh kanannya kosong,
           dan itu yang dikeluhkan "masih kurang rapi". */
        .dk-serah-nilai {
            display: flex; align-items: center; gap: 10px;
            min-width: 0; padding: 6px 6px 6px 14px; border-radius: 12px;
            border: 1px solid #bbf7d0; background: #fff;
        }
        .dk-serah-nilai > :first-child { flex: 1 1 auto; min-width: 0; }
        .dk-serah-salin { flex: 0 0 auto; margin: 0; }
        .dk-serah-tautan {
            font-size: .82rem; line-height: 1.5; overflow-wrap: anywhere; min-width: 0;
        }
        @media (min-width: 768px) {
            .dk-serah { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        }
        /* Di ponsel tombol berlabel tidak muat sebaris dengan kodenya
           (131px + 191px + jarak > 245px): medannya dibuat dua baris, nilainya
           di atas dan tombolnya di bawah MELEBAR penuh — target sentuh yang
           lebih besar, dan tetap tidak ada sisi yang kosong. */
        @media (max-width: 575.98px) {
            .dk-serah-nilai { flex-wrap: wrap; padding: 10px; }
            .dk-serah-salin { width: 100%; justify-content: center; }
        }

        /* Kode pemesanannya dibuat besar dan berjarak huruf: ia dibacakan lewat
           telepon dan disalin dengan mata, bukan diklik. */
        .orcha-kode-serah {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 1.6rem;
            font-weight: 700;
            letter-spacing: .12em;
            color: #0f172a;
            white-space: nowrap;
        }
        /* Di ponsel kartunya 277px dan kode 15 huruf berjarak .12em butuh
           ±285px — ia patah dua baris. Kode yang patah dibacakan salah lewat
           telepon, dan yang menanggungnya pemesan yang membayar ke kode yang
           tidak ada. Dikecilkan, bukan dibiarkan patah: 1,25rem/.08em butuh
           ±225px di ruang 245px. */
        @media (max-width: 575.98px) {
            .orcha-kode-serah { font-size: 1.25rem; letter-spacing: .08em; }
        }

        /* Pratinjau pesan: SATU kotak yang mengisi lajurnya, dengan kalimat
           yang dibatasi lebar baca di dalamnya.

           Bentuk gelembung-di-atas-rak dicoba 24 Des 2026 dan DIBUANG di
           putaran berikutnya. Alasannya sudah tertulis di layar ini sebagai
           pelajaran, dan saya melanggarnya sendiri: "bukan kekosongan dalam
           yang terbaca sebagai lubang — tepi kanan prosa yang bergerigi
           dibaca sebagai hal biasa, tint yang berhenti sebelum lajurnya
           dibaca sebagai salah." Gelembung 645px di dalam rak 1020px persis
           permukaan yang berhenti sebelum lajurnya, dan pemilik proyek
           melaporkannya dengan kalimat yang sama seperti sebelumnya:
           "pastikan clean dan tidak ada space kosong".

           Yang dipertahankan dari putaran itu batas bacanya, karena itu yang
           memang terukur salah: baris 795px ≈ 120 huruf. Batas itu kini
           dipegang KALIMATNYA, bukan kotaknya — pola yang sama persis dengan
           .dk-kotak > span di layar ini, yang sudah melewati koreksi dan
           bertahan. */
        .orcha-pesan-siap {
            font-size: .82rem;
            line-height: 1.6;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: .85rem 1rem;
            color: #334155;
        }

        .orcha-pesan-siap > span {
            display: block;
            white-space: pre-wrap;
            max-width: 78ch;
        }

        /* Tombol salin berdiri SEJAJAR JUDUL seksinya, bukan di sebelah
           kotaknya.

           Di sebelah kotaknya ia menuntut kotak itu menyempit, dan kotak yang
           menyempit meninggalkan latar kosong — lingkaran yang baru saja
           ditempuh. Di kepala seksi ia tidak menuntut apa-apa: judul di kiri,
           aksi di kanan adalah bentuk yang sudah dipakai tiap kepala kartu di
           aplikasi ini. */
        .dk-seksi-kepala > .dsb-tombol { flex: 0 0 auto; margin-left: auto; }

        /* Lebar tombolnya TIDAK berubah saat labelnya berubah — kata
           terpanjang ikut dirender tapi tak terlihat, menumpuk di petak yang
           sama. Keterangan lengkapnya di catatan .sw-salin-kata di bayar-gaya;
           ringkasnya: min-width yang ditebak basi begitu font atau kata
           gantinya berubah, dan basinya baru kelihatan saat ada yang menekan
           tombolnya. */
        .orcha-pesan-salin-kata { display: grid; }
        .orcha-pesan-salin-kata > * { grid-area: 1 / 1; }
        .orcha-pesan-salin-ukur { visibility: hidden; }

        .orcha-baris-peserta {
            display: grid;
            /* Kolom kelamin dipatok 7.5rem: "Perempuan" pada 14px memakan
               sekitar 76px, ditambah tanda panah select dan padding kiri-kanan
               dsb-isian. Dibiarkan 1fr ia menyusut di bawah itu dan tulisannya
               terpotong jadi "Perempua". */
            grid-template-columns: 2.2rem 1fr 1fr 7.5rem 2.5rem;
            gap: .5rem;
            align-items: center;
        }

        /* Tombol buang baris: merahnya TETAP terlihat tanpa disentuh, yang
           turun bobotnya.

           Bentuk lamanya berlatar merah muda pekat dengan garis merah, dan
           itu benar di tabel Orcha lain — satu-dua tombol per baris, di antara
           aksi lain yang juga berwarna. Di sini ia berulang pada TIAP peserta:
           empat puluh nama berarti empat puluh blok merah, dan di potret
           24 Des 2026 unsur paling menonjol di seluruh daftar adalah kolom
           buang — bukan nama, yang justru isi daftarnya. Tindakan paling
           jarang mendapat bobot terbesar.

           Yang dicabut latar dan garisnya, bukan merahnya: ikonnya tetap
           merah sejak awal, jadi tidak ada tanda bahaya yang baru muncul saat
           disentuh — di tablet dan HP hover tidak ada, tepat di tempat
           salah-tekan paling mungkin. Latar merahnya kembali pada hover dan
           pada fokus papan ketik.

           align-self: stretch, bukan tinggi yang diketik: isiannya 40,64px
           (bukan 41), dan angka yang diketik di sini akan meleset lagi begitu
           padding .dsb-isian berubah. Terukur 24 Des 2026: tombolnya 42px di
           sebelah isian 40,64px — tepi atas dan bawahnya melewati isian.

           !important pada width dan padding, dan itu bukan kemalasan: tata
           letak admin memasang padding 10px 20px pada .btn dengan !important,
           dan padding itulah yang membuat tombolnya 42px di sebelah isian
           40,64px dan 42px lebar di kolom 40px. Preseden yang sama sudah
           dipakai .kg-btn-kecil dan .rb-biaya-aksi .btn, masing-masing dengan
           catatannya sendiri.

           Komentar ini SENGAJA di luar blok dan tanpa kurung kurawal: penjaga
           di OrchaDaftarkanTataLetakTest mencocokkan isi blok dengan [^}]*,
           dan satu kurung tutup di dalam komentar memutus cocokannya — ujinya
           merah atas aturan yang sebenarnya ada. Terjadi saat penjaga ini
           ditulis. */
        .orcha-baris-peserta .orcha-aksi-hapus {
            align-self: stretch;
            height: auto;
            width: 100% !important;
            padding: 0 !important;
            background: transparent;
            border-color: transparent;
            color: #c2323c;
            box-shadow: none;
        }

        .orcha-baris-peserta .orcha-aksi-hapus:hover,
        .orcha-baris-peserta .orcha-aksi-hapus:focus-visible {
            background: #fdecee;
            border-color: #f6c9cd;
            color: #9b2530;
        }

        /* Tombol penambah baris seukuran isinya, tidak selebar lajurnya.

           Labelnya SENGAJA tidak dikutip di komentar ini. CSS layar ini ditulis
           inline, jadi komentarnya ikut terkirim ke HTML terender, dan
           OrchaRombonganLengkapTest menuntut label itu TIDAK tergelar saat cara
           mengisi yang dipilih bukan ketik manual. Mengutipnya membuat uji itu
           merah atas tombol yang memang sudah tersembunyi — terjadi saat aturan
           ini ditulis, dan sebab yang sama sudah pernah memerahkan
           OrchaRombonganPerJenisTest.

           Terukur 24 Des 2026: 673px dari lajur 673 — tombol sekunder dengan
           lebar maksimum, berlatar putih bergaris dan berbayang, yang terbaca
           sebagai kotak besar kosong di bawah daftar. Keluhan yang sama sudah
           tiga kali muncul di layar ini dengan bentuk berbeda.

           Dibungkus wadah flex, BUKAN diberi width/display sendiri: .dsb-tombol
           di layar ini computed-nya display: flex (bukan inline-flex bawaannya),
           jadi sebagai anak blok ia melebar penuh. Melawan itu dengan menebak
           selector yang menimpanya adalah perang spesifisitas yang kalah diam-
           diam begitu salah satunya berubah. Anak flex menyusut ke kontennya
           apa pun nilai display-nya. */
        /* Tombol penambah baris peserta MENGISI lajurnya, di semua lebar.

           Labelnya sengaja TIDAK dikutip di komentar ini. CSS inline ikut
           terkirim ke HTML terender, dan uji yang menuntut label itu tidak
           muncul di tab lain (OrchaRombonganLengkapTest) jadi merah atas
           komentar. Itu sudah terjadi EMPAT kali di repo ini dengan bentuk
           yang sama; aturannya: komentar di CSS inline tidak mengutip teks
           UI, dan tidak mengutip nilai yang dijaga sebuah uji.

           Permintaan pemilik proyek 24 Des 2026: "di buat panjang saja
           button nya", sesudah "samping button nya masih ada space kosong".

           Putaran sebelumnya mengecilkannya dari selebar lajur (673px) jadi
           seukuran isinya (131px), dan alasannya masih benar sejauh soal
           bobot: tombol selebar lajur bisa terbaca sebagai tindakan utama.
           Yang membuatnya tetap tidak begitu di sini bukan lebarnya
           melainkan ragamnya — is-lembut berlatar putih, bukan solid
           berwarna. Yang salah dari putaran itu akibatnya: 542px kosong di
           kanan tombol, tepat di bawah baris-baris tabel yang mengisi lajur
           penuh. Tepi yang berhenti separuh jalan persis di bawah tepi yang
           tidak berhenti.

           Komentar yang berdiri di sini sebelumnya sudah MENYEBUT sebabnya
           — "sisi kanannya tidak jadi kosong" — lalu menyelesaikannya hanya
           untuk ponsel. Lubang yang diketahui dan dibiarkan di satu
           breakpoint tetap lubang.

           Isinya di TENGAH: ikon dan label yang menempel kiri pada tombol
           selebar 673px terbaca seperti tombol yang gagal menyusut. Bentuk
           yang sama sudah dipakai .dk-seksi-kepala > .dsb-tombol saat ia
           melebar penuh. */
        .dk-tambah-baris { display: flex; }

        .dk-tambah-baris > .dsb-tombol {
            flex: 1 1 auto;
            justify-content: center;
        }

        @media (max-width: 767.98px) {
            .orcha-baris-peserta {
                grid-template-columns: 2.2rem 1fr 2.5rem;
            }

            /* Letak tiap sel DISEBUT, tidak diserahkan ke penempatan otomatis.
               Sebelumnya hanya jemput dan kelamin yang dipaksa ke kolom 2/4,
               dan tombol buang — anak terakhir — jatuh ke tempat kosong
               berikutnya: baris KEEMPAT, KOLOM PERTAMA, tepat di bawah angka
               nomornya, dengan dua pertiga lajur kosong di kanannya.

               Terpotret 24 Des 2026 di 390px, dan ketujuh angka melaporkan
               BERSIH: wadahKosong memeriksa elemen yang tidak berisi, bukan
               ruang yang menganggur di sebelah elemen yang berisi. Mata yang
               menemukannya, sesudah angkanya nol. */
            .orcha-baris-peserta .kolom-nomor { grid-column: 1; grid-row: 1; }
            .orcha-baris-peserta .kolom-nama { grid-column: 2; grid-row: 1; }
            .orcha-baris-peserta .orcha-aksi-hapus { grid-column: 3; grid-row: 1; }
            .orcha-baris-peserta .kolom-jemput { grid-column: 2 / 4; grid-row: 2; }
            .orcha-baris-peserta .kolom-kelamin { grid-column: 2 / 4; grid-row: 3; }
        }

        /* Kotak kembaran: SATU kuning, SATU bentuk, dan tombolnya berkisi.

           Tiga hal yang diperbaiki sekaligus, 24 Des 2026, atas keluhan
           "pastikan clean dan tidak ada space kosong":

           1. Kuningnya tadinya milik sendiri — garis #f59e0b dan tinta
              #78350f, sementara enam pita peringatan di layar yang SAMA
              memakai #fde68a dan #92400e. Dua kuning untuk satu peran
              membuat "kuning = perlu keputusan" berhenti terbaca sebagai
              aturan; warnanya kini satu deklarasi bersama .dk-kotak.is-awas,
              jadi menyimpang lagi butuh mengetiknya dua kali.
           2. Bentuknya tadinya judul-tebal-lalu-paragraf dengan ikon
              telanjang di tepi judul. Pita lain memakai ikon BERPETAK, dan
              sebabnya sudah tertulis di .dk-kotak > i.bi: petaknya memberi
              kalimat pangkal yang tetap, sehingga baris kedua tidak mulai di
              tempat yang berbeda dari ikonnya.
           3. Tombolnya memakai d-flex flex-wrap, dan ITU yang dikeluhkan.
              flex-wrap memberi tiap tombol lebar seukuran isinya lalu
              menghentikan baris terakhir di mana pun isinya habis —
              terpotret: dua tombol di baris satu, satu di baris dua dengan
              lubang selebar separuh kotak di kanannya. Lubangnya bukan
              kebetulan, melainkan persis yang diminta flex-wrap.

           Pelajaran nomor 3 sudah tertulis DUA KALI di berkas ini sebelum
           hari ini (.dk-kotak.is-beraksi, lalu .dk-seksi-kepala). Ini yang
           ketiga. */
        .dk-kotak.is-awas,
        .dk-kembar { background: #fffbeb; border-color: #fde68a; color: #92400e; }

        .dk-kembar {
            display: grid;
            grid-template-columns: 28px minmax(0, 1fr);
            gap: 6px 11px;
            align-items: start;
            /* border-width/style, BUKAN shorthand "border: 1px solid".
               Shorthand-nya mereset border-color ke currentColor, dan karena
               blok ini ditulis SESUDAH deklarasi warna bersama di atas, ia
               menang — garisnya jadi #92400e pekat, bukan #fde68a milik pita
               peringatan lain. Terpotret 24 Des 2026, pada putaran yang
               justru menyatukan warnanya. */
            border-width: 1px;
            border-style: solid;
            border-radius: 13px;
            padding: 12px 14px;
            font-size: .85rem;
            line-height: 1.55;
        }

        /* Petak ikon disalin apa adanya dari .dk-kotak > i.bi — currentColor,
           jadi tintnya ikut warna kotaknya tanpa satu pun warna diketik
           ulang. */
        .dk-kembar > i.bi {
            grid-column: 1; grid-row: 1;
            display: flex; align-items: center; justify-content: center;
            width: 28px; height: 28px; border-radius: 9px;
            font-size: .95rem; line-height: 1;
            background: color-mix(in srgb, currentColor 13%, transparent);
        }

        .dk-kembar-judul {
            grid-column: 2; grid-row: 1;
            align-self: center;
            font-weight: 600;
            margin: 0;
        }

        .dk-kembar-ket { grid-column: 2; grid-row: 2; margin: 0; }

        /* KISI, bukan flex-wrap: tiap baris berakhir di tepi yang sama, jadi
           tidak ada baris terakhir yang berhenti separuh jalan. Tombol
           pertama membentang dua kolom karena teksnya yang terpanjang (37
           huruf) — ditaruh di satu kolom, ia yang menentukan lebar kolom
           dan tombol di sebelahnya jadi terlalu lebar untuk tiga katanya. */
        .dk-kembar-aksi {
            grid-column: 2; grid-row: 3;
            display: grid; gap: 8px; margin-top: 8px;
        }

        /* .dsb-tombol memakai white-space: nowrap, dan di kolom 210px teks
           37 huruf meluber keluar kotaknya TANPA tertangkap tujuh angka —
           menonjol keluar induk bukan gulir mendatar dan bukan tumpang
           tindih. Sebab yang sama sudah tercatat dua kali di gaya.blade.php.
           Preseden bentuknya .orcha-tombol-lembar. */
        .dk-kembar-aksi > .dsb-tombol {
            width: 100%; min-width: 0;
            justify-content: center; text-align: center;
            white-space: normal;
        }

        /* Di ponsel keterangan dan tombolnya memakai lebar penuh: indentasi
           39px di dalam kotak 249px menyisakan 210px untuk kalimat, dan
           tombol yang membungkus jadi tiga baris. Ikon dan judul tetap
           sebaris — itu yang membuat kotaknya terbaca sebagai peringatan
           sejak pandangan pertama. */
        @media (max-width: 575.98px) {
            .dk-kembar-ket { grid-column: 1 / -1; }
            .dk-kembar-aksi { grid-column: 1 / -1; }
        }

        /* Letaknya SESUDAH .dk-kembar-aksi di atas: kueri media tidak
           menambah spesifisitas, dan blok yang ditulis lebih awal kalah dari
           aturan dasar yang ditulis belakangan. Sudah menggigit sekali di
           layar ini, pada .dk-seksi-kepala. */
        @media (min-width: 576px) {
            .dk-kembar-aksi { grid-template-columns: 1fr 1fr; }
            .dk-kembar-aksi > :first-child { grid-column: 1 / -1; }
        }

        .dk-isi-peserta {
            font-size: .82rem;
            color: var(--dsb-redup);
        }
        /* Pita cara mengisi duduk di dalam kolom milik .row g-3, dan g-3 sudah
           memberi 16px di bawahnya. margin-bottom bawaan .dk-tab menumpuk di
           atas gutter itu jadi 30px — pita yang terlihat terapung jauh dari
           daftar yang diaturnya. Pita jenis rombongan TIDAK terkena: ia berdiri
           di luar row, jadi marginnya sendiri yang mengatur jaraknya. */
        .dk-kartu .row > [class*="col-"] > .dk-tab:only-child { margin-bottom: 0; }

        /* ============ PENANDA LANGKAH DI KEPALA ============

           Borang ini empat kartu dan bisa empat puluh baris. "Masih kurang
           apa" tidak bisa dijawab dengan melihat, dan yang terjadi admin
           menekan Daftarkan untuk MENCARI TAHU — lalu ditolak. */

        /* ============ BILAH SIMPAN YANG MENEMPEL ============

           Tombol Daftarkan dulu hanya ada di dasar halaman. Untuk
           menekannya sesudah menempel empat puluh nama, admin harus
           menggulir melewati seluruh daftar yang baru saja ia periksa — dan
           totalnya tertinggal jauh di atas, di kartu 4. */
        .dk-bilah {
            position: sticky; bottom: 0; z-index: 20;
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 12px;
            margin-top: 18px; padding: 12px 16px;
            border: 1px solid var(--dsb-tepi); border-radius: 16px;
            background: rgba(255, 255, 255, .94);
            backdrop-filter: blur(8px);
            box-shadow: 0 -6px 22px rgba(15, 23, 42, .07);
        }
        .dk-bilah-angka { display: flex; flex-direction: column; line-height: 1.25; min-width: 0; }
        .dk-bilah-angka strong { font-size: 1.05rem; color: var(--dsb-tinta); }
        .dk-bilah-angka span { font-size: .76rem; color: var(--dsb-redup); }
        .dk-bilah-aksi { display: flex; gap: 8px; flex-wrap: wrap; }
        @media (max-width: 575.98px) {
            .dk-bilah { padding: 10px 12px; }
            .dk-bilah-aksi { width: 100%; }
            .dk-bilah-aksi .dsb-tombol { flex: 1 1 auto; justify-content: center; }
        }

        /* Isian yang baru saja ditolak, disorot sebentar.

           Menggulir ke sana saja belum cukup: di kartu yang berisi enam
           isian, "yang mana" tetap jadi pertanyaan. */
        .dk-disorot {
            animation: dk-sorot 2.2s ease-out 1;
            border-radius: 14px;
        }
        @keyframes dk-sorot {
            0%, 55% { box-shadow: 0 0 0 3px rgba(220, 38, 38, .28); }
            100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
        }

        /* Ringkasan galat: satu daftar, di atas, sebelum kartu mana pun. */
        .dk-galat-ringkas { border-color: #fecaca; background: #fef2f2; }
        .dk-galat-ringkas ul { margin: 6px 0 0; padding-left: 18px; }
        .dk-galat-ringkas li { font-size: .84rem; line-height: 1.6; color: #9b2530; }

        /* Tab cara mengisi peserta. */
        /* ============ TIGA CARA MENGISI PESERTA: SATU JALUR PENUH ============

           Dulu tiga pil terpisah yang berkumpul di kiri, dan yang aktif hitam
           pekat. Dua akibatnya terpotret pemilik proyek: separuh kanan barisnya
           kosong melompong, dan pil hitam itu berbobot sama dengan tombol
           "Daftarkan rombongan" di bilah bawah — padahal memilih cara mengetik
           bukan tindakan utama layar ini.

           Bentuk barunya pengalih bersegmen: satu jalur berbingkai selebar
           barisnya, tiga ruas sama besar, dan yang aktif ditandai kartu PUTIH di
           atas jalur kelabu — penanda yang sama dipakai pengalih bawaan iOS dan
           macOS, jadi tidak perlu dipelajari. */
        .dk-tab {
            display: grid; grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr);
            gap: 4px; margin-bottom: 14px; padding: 4px;
            border: 1px solid var(--dsb-tepi); border-radius: 14px; background: #f6f8fb;
        }
        .dk-tab button {
            border: 0; background: transparent; color: var(--dsb-redup);
            border-radius: 10px; min-height: 40px; padding: 0 10px;
            font-size: .82rem; font-weight: 700; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 7px;
            white-space: nowrap; overflow: hidden;
            transition: background-color .15s ease, color .15s ease;
        }
        .dk-tab button:hover { color: var(--dsb-tinta); }
        .dk-tab button.is-aktif {
            background: #fff; color: var(--dsb-tinta);
            box-shadow: 0 1px 2px rgba(15, 23, 42, .09), 0 0 0 1px var(--dsb-tepi);
        }
        .dk-tab button:focus-visible { outline: 2px solid #7c3aed; outline-offset: -2px; }
        /* Lencana angka di dalam pengalih yang SUDAH ADA — bukan pengalih baru.

           Layar ini sudah punya satu bentuk tab (Ketik / Tempel / Unggah), dan
           tab jenis rombongan memakai bentuk yang sama persis. Percobaan
           pertama 23 Des 2026 memberinya bentuk pil sendiri; selain melanggar
           "satu layar satu bentuk", kelasnya .dk-tab bertabrakan dengan yang
           sudah ada di berkas ini — .dk-tab button (0,1,1) menang atas
           .dk-tab-pil (0,1,0), jadi pilnya tergambar separuh jadi.

           Angkanya kontras di KEDUA keadaan. Angka yang diredam opacity hilang
           justru di ruas aktif, padahal angka itulah isi utamanya: ia yang
           memberi tahu jenis mana yang belum punya paket SEBELUM ditekan. */
        .dk-tab-angka {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 21px; height: 21px; padding: 0 6px; border-radius: 999px;
            background: #e7ebf1; color: #475569;
            font-size: .74rem; font-weight: 800; font-variant-numeric: tabular-nums;
        }
        .dk-tab button.is-aktif .dk-tab-angka { background: #ede9fe; color: #4c1d95; }
        /* Ponsel: "Tempel dari WhatsApp" tidak muat di sepertiga 390px — tiga
           ruas bertumpuk, masing-masing setinggi target sentuh. */
        @media (max-width: 575.98px) {
            .dk-tab { grid-auto-flow: row; grid-auto-columns: auto; }
            .dk-tab button { min-height: 44px; justify-content: flex-start; }
        }

        /* ===== Pita jenis rombongan: tab bergaris yang MENGISI barisnya =====

           Empat putaran, dan tiga di antaranya salah karena saya salah membaca
           keluhannya. Yang dikatakan pemilik proyek, tiga kali berturut-turut:

             "di samping kanan tabs jadi ada space kosong"
             "di samping kanan tabs open trip jadi ada space kosong"
             "di samping kanan open trip masih ada space kosong"

           Tiga kali menyebut SISI KANAN RUAS TERAKHIR, dan tiga kali saya
           memperbaiki hal lain: mengecilkan baki, lalu melebarkannya lagi,
           lalu membuang bakinya. Yang terakhir memang menghilangkan kotaknya,
           tapi garisnya tetap berjalan terus sesudah "Open Trip" — tetap ada
           sesuatu yang kosong di kanan ruas terakhir.

           Yang diminta cuma satu hal: ruasnya habis sampai tepi kanan. Jadi
           ruasnya membagi lebar barisnya (flex: 1 1 0), dan garis bawah tiap
           ruas bersambung jadi satu garis tanpa sisa. Label di tengah ruasnya.

           Catatan untuk putaran berikutnya: ruas yang lebar di sini TIDAK sama
           dengan "kotak setengah kosong" yang dulu saya kira dikeluhkan. Dulu
           ruas aktifnya berupa kotak putih bertepi, dan kotak itulah yang
           memamerkan ruang dalamnya. Sekarang penandanya garis — ruas lebar
           tidak menggambar batas apa pun selain garis di bawahnya, jadi tidak
           ada ruang yang terlihat menganga.

           Bentuk dasar .dk-tab TIDAK diubah: "Ketik satu-satu / Tempel dari
           WhatsApp / Unggah berkas" memang tiga label panjang yang mengisi
           bagiannya, dan pita itu tidak pernah dikeluhkan. */
        .dk-tab-jenis {
            display: flex; flex-wrap: nowrap; justify-content: flex-start;
            gap: 0; padding: 0;
            border: 0; border-bottom: 1px solid var(--dsb-tepi);
            border-radius: 0; background: transparent;
        }
        /* flex: 1 1 0 — ruasnya MEMBAGI lebar barisnya sampai habis. Mengganti
           ini dengan 0 0 auto mengembalikan sisa kosong di kanan ruas
           terakhir, yang sudah dikeluhkan tiga kali. min-width: 0 supaya ruas
           yang labelnya panjang tidak mendorong barisnya melebar. */
        .dk-tab-jenis button {
            flex: 1 1 0; min-width: 0; padding: 0 10px; min-height: 42px;
            border-radius: 10px 10px 0 0;
            box-shadow: inset 0 -2px 0 transparent;
        }
        .dk-tab-jenis button:hover { background: #f6f8fb; }
        /* Penanda ruas aktif: garis di bawahnya, bukan kotak putih bertepi.
           Kotak itulah yang dulu membuat ruas lebar terbaca setengah kosong. */
        .dk-tab-jenis button.is-aktif {
            background: transparent; color: var(--dsb-tinta);
            box-shadow: inset 0 -2px 0 #7c3aed;
        }
        @media (max-width: 575.98px) {
            /* Empat ruas dibagi 277px tinggal 69px masing-masing, dan "Private
               Trip" + angkanya butuh ±100px — dibagi rata di ponsel berarti
               namanya terpotong. Jadi di sini ditumpuk, satu ruas satu baris
               PENUH: tetap tidak ada sisa di kanan, dan tidak ada yang
               terpotong. Sama seperti yang sudah dilakukan .dk-tab di lebar
               ini untuk pita Ketik/Tempel/Unggah.

               Terukur di 390px: 4 baris, 277×44px, tidak ada yang terpotong
               dan angka di tiap ruas tetap terlihat. */
            .dk-tab-jenis { flex-direction: column; }
            .dk-tab-jenis button {
                flex: 0 0 auto; min-height: 44px;
                justify-content: flex-start; padding: 0 12px;
                border-radius: 10px 10px 0 0;
            }
        }

        /* Kotak unggah bawaan peramban: tombolnya disewarnakan tombol lembut
           dasbor. Yang bawaan abu-abu kotak, dan di antara isian berbingkai
           lembut ia terbaca seperti potongan halaman lain. */
        .dk-berkas { padding: 7px 9px; }
        .dk-berkas::file-selector-button {
            margin-right: 10px; padding: 7px 13px; border: 1px solid var(--dsb-tepi);
            border-radius: 9px; background: #f8fafc; color: var(--dsb-tinta);
            font-size: .82rem; font-weight: 700; cursor: pointer;
        }
        .dk-berkas::file-selector-button:hover { background: #eef2f7; }

        /* Pemisah tiap lima baris peserta: empat puluh kotak seragam membuat
           "nama ke-23" dicari dengan menghitung dari atas. */
        .orcha-baris-peserta.is-pemisah { border-top: 1px dashed var(--dsb-tepi); padding-top: 10px; }

        /* Hasil pencarian pemesan. */
        .dk-pemesan { border: 1px solid var(--dsb-tepi); border-radius: 14px; overflow: hidden; margin-top: 8px; }
        .dk-pemesan button {
            display: block; width: 100%; text-align: left; border: 0; background: #fff;
            padding: 9px 12px; font-size: .84rem; cursor: pointer;
        }
        .dk-pemesan button + button { border-top: 1px solid var(--dsb-tepi); }
        .dk-pemesan button:hover { background: #f8fafc; }
        .dk-pemesan .dk-pemesan-ket { font-size: .76rem; color: var(--dsb-redup); }

        /* ============ DUA LAJUR: langkahnya di kiri, angkanya di kanan ============

           Semula setiap kartu k-12 dan bertumpuk satu lajur. Terukur di 1440:
           halaman setinggi 2565px (2,9 layar), pemilih RAB selebar 990px, dan
           lima paragraf yang barisnya sampai 151 karakter. Di layar 2380px yang
           dipakai pemilik proyek angkanya jauh lebih buruk — pemilih itu 1650px
           dan paragrafnya lewat 200 karakter — jadi separuh kanan layar kosong
           sepanjang halaman sementara mata kehilangan barisnya tiap kali kembali
           ke kiri.

           Lajur kanan bukan pengisi ruang. Isinya dua hal yang memang sudah ada
           tapi salah tempat: angka tagihan yang selama ini cuma terbaca sebagai
           SATU baris di bilah bawah, dan keterangan layar yang semula memakan
           satu kartu selebar halaman di puncak — dibaca sekali, lalu dilewati
           ratusan kali. */
        .dk-tata { min-width: 0; }
        .dk-rel { min-width: 0; }
        .dk-rel > * + * { margin-top: clamp(12px, 1.2vw, 16px); }

        /* 1360px, bukan 1200px seperti kisi k-N.

           Diukur: pada 1200px lajur kirinya tinggal ~500px, dan sepasang
           col-lg-6 di dalamnya (Bootstrap masih menghitung dari lebar LAYAR,
           bukan lebar kolomnya) menyusut jadi ~240px — label "Modal per orang
           (yang bertambah tiap peserta — opsional)" lalu patah empat baris.
           Dua lajur baru menguntungkan setelah kirinya masih lebih dari 600px. */
        @media (min-width: 1360px) {
            .dk-tata {
                display: grid; align-items: start;
                grid-template-columns: minmax(0, 1fr) clamp(300px, 22vw, 360px);
                gap: clamp(16px, 1.6vw, 24px);
            }
            /* Menempel: angka tagihan dipakai sambil mengetik di kartu mana pun,
               dan tidak ada topbar lengket yang perlu dihindari di tata letak ini. */
            .dk-rel { position: sticky; top: 16px; }
        }
        @media (max-width: 1359.98px) {
            /* Satu lajur: relnya turun ke bawah kartu terakhir, tepat di atas
               bilah simpan yang memang sudah berdiri di situ. */
            .dk-rel { margin-bottom: clamp(20px, 3vw, 32px); }
        }

        /* Angka ringkasan di rel. */
        .dk-ring-total {
            display: flex; flex-direction: column; gap: 2px;
            padding: 12px 14px; margin-bottom: 12px;
            border: 1px solid #ede9fe; border-radius: 14px; background: #faf5ff;
        }
        .dk-ring-total strong {
            font-size: 1.35rem; font-weight: 800; line-height: 1.15;
            color: #5b21b6; overflow-wrap: anywhere;
        }
        .dk-ring-total span { font-size: .76rem; line-height: 1.5; color: var(--dsb-redup); }
        .dk-ring-total.is-kosong { background: #f8fafc; border-color: var(--dsb-tepi); }
        .dk-ring-total.is-kosong strong { font-size: 1rem; color: var(--dsb-redup); }
        .dk-ring-baris {
            display: flex; align-items: baseline; justify-content: space-between;
            gap: 10px; padding: 7px 0; font-size: .82rem;
        }
        .dk-ring-baris + .dk-ring-baris { border-top: 1px dashed var(--dsb-tepi); }
        .dk-ring-baris .k { min-width: 0; color: var(--dsb-redup); }
        .dk-ring-baris .n { font-weight: 700; color: var(--dsb-tinta); white-space: nowrap; }
        .dk-ring-baris .n.hijau { color: #15803d; }
        .dk-ring-baris .n.merah { color: #b91c1c; }
        .dk-rel-prosa { margin: 0; max-width: 74ch; font-size: .82rem; line-height: 1.65; color: var(--dsb-redup); }

        /* Panjang baris prosa DIBATASI, bukan dibiarkan selebar kartunya.

           Terukur sebelum ini: lima paragraf keterangan sampai 151 karakter per
           baris di 1440, dan lebih dari 200 di layar pemilik proyek. Mata yang
           sampai di ujung kanan baris sepanjang itu kehilangan jejak barisnya
           saat kembali ke kiri — ia membaca ulang baris yang sama atau
           melompatinya. Ruang yang tersisa di kanannya bukan lubang: ia tepi
           paragraf, dan tiap buku di rak menyetujuinya. */
        .dk-kartu .dsb-kartu-sub { max-width: 74ch; }
        .dk-kotak > span { max-width: 78ch; }
        .dsb-hero-ket { max-width: 78ch; }

        /* Pita BERTINT ikut menyempit bersama kalimatnya.

           Alinea di atas benar untuk prosa: ruang di kanan baris yang dibatasi
           78ch bukan lubang, ia tepi paragraf, dan latarnya sama dengan latar
           kartunya. Di dalam pita bertint hal itu BERBEDA — kotaknya tetap
           selebar barisnya sementara kalimatnya berhenti di 668px, jadi yang
           tersisa 284px KUNING KOSONG. Tint yang kosong terbaca sebagai lubang,
           bukan sebagai tepi paragraf. Terukur 23 Des 2026 di lembar serah
           selebar 1020px, dan itu yang dikeluhkan "masih kurang rapi".

           width: fit-content membuat tintnya berhenti di tempat kalimatnya
           berhenti; sisa di kanannya kembali jadi latar kartu. max-width: 100%
           menjaga ia tidak pernah melebihi wadahnya di layar sempit. */
        /* Langit-langitnya SATU untuk semua pita, dan angkanya bukan pilihan
           baru: 78ch adalah lebar prosa yang sudah dipakai .dsb-kartu-sub dan
           .dsb-hero-ket di atas, 69px adalah bingkainya (padding 14+14, ikon
           28, jarak 11, garis 1+1). Ditulis di KOTAKNYA, bukan di kalimatnya,
           supaya pita yang membawa tombol berakhir di garis yang sama dengan
           pita tetangganya — tombolnya memakan sebagian lebar itu, kalimatnya
           membungkus lebih awal, dan tumpukannya tetap rata. Pita bertumpuk
           yang lebarnya berbeda-beda terbaca sebagai tangga, bukan daftar. */
        /* Pitanya MENGISI lajurnya. Berhenti menyempit mengikuti kalimatnya.

           Putaran ketiga atas keluhan yang bunyinya sama: "masih ada space
           kosong". Yang dua kali sebelumnya memindahkan lubangnya, bukan
           menutupnya — 23 Des kotaknya dibuat fit-content supaya kuning kosong
           DI DALAM pita hilang, dan lubang itu pindah ke LUAR: terukur 24 Des
           2026, pita "Paket ini tidak lahir dari RAB" 564px di dalam lajur
           830px menyisakan 267px putih di kanannya. Lima pita lain yang
           berdiri sendiri bolong 65-267px dengan sebab yang sama.

           Yang memutuskan arahnya UKURAN, bukan selera, dan angkanya
           mengejutkan: pita yang sudah dipakai tiap hari di layar hasil —
           yang tidak pernah dikeluhkan — justru punya kekosongan DALAM yang
           lebih besar daripada yang dikeluhkan di sini (518px vs 303px di
           1470). Jadi bukan kekosongan dalam yang terbaca sebagai lubang:
           mata membaca tepi kanan prosa yang bergerigi sebagai hal biasa,
           dan tint yang berhenti sebelum lajurnya sebagai hal yang salah.

           Langit-langit 78ch TETAP, tapi pada KALIMATNYA saja (lihat
           .dk-kotak > span di atas) — itu lebar baca, dan mencabutnya membuat
           baris 951px di 1470. Hasilnya bentuk yang sama persis dengan pita
           di dalam rak, yang memang sudah diterima.

           width: auto, bukan 100%: anak flex/grid dengan width 100% mengabaikan
           lajurnya sendiri saat ada gap. */
        .dk-kotak { width: auto; max-width: 100%; }
        /* ===== Rak pita: DUA peringatan bersebelahan, SATU peringatan penuh =====

           Permintaan pemilik proyek 23 Des 2026: "masih ada space kosong
           mungkin bisa di buat bersebelahan jika ada 2 alert".

           Sebelum ini tiap pita menyempit mengikuti kalimatnya (width:
           fit-content), dan itu memang menutup kuning kosong DI DALAM pitanya
           — tapi memindahkan lubangnya keluar: pita 737px di dalam lajur
           1020px menyisakan 283px putih di kanannya, dan dua pita bertumpuk
           menyisakannya dua kali. Lubang yang pindah tempat tetap lubang;
           sudah dua kali begitu di layar ini.

           Yang mengisinya bukan pelebaran pitanya melainkan pita KEDUA, dan
           kalau cuma ada satu ia memakai lajurnya sendiri. auto-fit yang
           memutuskan, bukan jumlah yang diketik: satu pita -> satu lajur
           penuh, dua pita -> dua lajur sejajar, dan di bawah 420px per lajur
           keduanya kembali bertumpuk tanpa satu pun media query.

           min(420px, 100%), bukan 420px telanjang: lantai mutlak meluber
           keluar kartu di ponsel 390px. Sebab yang sama sudah tercatat di
           .dk-rab-baris. */
        .dk-pita-rak {
            display: grid; gap: 12px; margin-bottom: 14px;
            grid-template-columns: repeat(auto-fit, minmax(min(340px, 100%), 1fr));
            align-items: stretch;
            /* Raknya jadi WADAH TERUKUR, supaya bentuk pita di dalamnya
               ditentukan lebar LAJURNYA — bukan lebar jendela. Lihat blok
               @container di bawah; tanpa ini kueri itu tidak punya acuan. */
            container-type: inline-size;
        }
        /* Di dalam rak, pitanya MENGISI lajurnya: fit-content dan langit-langit
           78ch-nya dilepas, karena yang membatasi lebar bacanya sekarang lajur
           itu sendiri. Tingginya disamakan supaya dua pita bersebelahan
           berakhir di garis yang sama walau barisnya tidak sama banyak. */
        .dk-pita-rak > .dk-kotak {
            width: auto; max-width: none; margin-bottom: 0; height: 100%;
        }

        /* ===== Pita yang MEMBAWA TOMBOL =====

           Tombolnya anak langsung pitanya dan berjangkar di kanan, sebaris
           dengan kalimatnya. Bentuk sebelumnya menaruhnya satu baris di BAWAH
           kalimat, menempel kiri: terukur 23 Des 2026, ia duduk 418px dari
           tepi kanan pitanya di 1470 dan 326px di 768 — kuning kosong selebar
           dua pertiga pita, dan pitanya 122px tinggi untuk dua kalimat.

           margin-left: auto, bukan justify-content: space-between: pita ini
           punya TIGA anak (ikon, kalimat, tombol), dan space-between akan
           melempar ikonnya menjauh dari kalimat yang ia tandai.

           align-items: center hanya di pita beraksi. Di pita biasa ikonnya
           sejajar baris PERTAMA (flex-start) karena di situlah kalimatnya
           mulai; di sini tingginya ditentukan tombol 42px, dan ikon yang
           menempel atas terbaca melayang — sebab yang sama sudah tercatat di
           kotak draf. */
        .dk-kotak.is-beraksi { align-items: center; }
        /* Kalimatnya melepas batas 78ch-nya sendiri: batas itu sekarang
           dipegang KOTAKNYA, dan kalimat yang tetap memakainya akan mendorong
           tombolnya keluar. flex: 1 1 auto membuatnya menyerahkan lebar yang
           dipakai tombol, bukan memaksa kotaknya melebar. */
        .dk-kotak.is-beraksi > span { max-width: none; flex: 1 1 auto; }
        .dk-kotak.is-beraksi > .dsb-tombol { flex: 0 0 auto; margin-left: auto; }

        /* Tombolnya menumpuk saat LAJURNYA sempit — bukan saat jendelanya
           sempit. Percobaan pertama memakai :not(:only-child) telanjang, dan
           itu salah di 1280: raknya 830px, dua pitanya belum muat
           bersebelahan jadi bertumpuk selebar penuh, tapi tombolnya tetap
           dipaksa turun seolah lajurnya sempit. Terukur 23 Des 2026.

           Yang menentukan lebar lajur cuma dua hal, dan keduanya milik rak:
             satu pita -> lajur = lebar rak
             dua pita  -> lajur = (lebar rak - 12) / 2, terbentuk sejak rak
                          692px (2 x lantai 340 + jarak 12)
           Ambangnya 576px: di bawah itu tombol 251px menyisakan kurang dari
           260px untuk kalimatnya — tujuh kata per baris.

           Deklarasinya sengaja sama persis dengan blok jendela sempit di
           bawah; kalau salah satu diubah, ubah dua-duanya. */
        @container (max-width: 575.98px) {
            .dk-kotak.is-beraksi {
                display: grid; grid-template-columns: auto minmax(0, 1fr);
                align-items: start; row-gap: 10px;
            }
            .dk-kotak.is-beraksi > .dsb-tombol {
                grid-column: 1 / -1; width: 100%; margin-left: 0; justify-content: center;
            }
        }
        @container (min-width: 692px) and (max-width: 1163.98px) {
            .dk-kotak.is-beraksi:not(:only-child) {
                display: grid; grid-template-columns: auto minmax(0, 1fr);
                align-items: start; row-gap: 10px;
            }
            .dk-kotak.is-beraksi:not(:only-child) > .dsb-tombol {
                grid-column: 1 / -1; width: 100%; margin-left: 0; justify-content: center;
            }
        }

        /* Di ponsel tombol berlabel tidak muat di sebelah kalimatnya — pitanya
           cuma 277px di 390. Ia turun ke barisnya sendiri dan MELEBAR penuh:
           target sentuhnya lebih besar, dan sisi kanannya tetap tidak kosong.
           Bentuk yang sama dipakai medan salin di lembar serah.

           Blok ini jaring pengaman untuk pita bertombol yang berdiri di LUAR
           rak — di dalam rak, kueri wadah di atas yang memutuskan, dan di
           jendela 390px kedua-duanya memberi bentuk yang sama.

           KISI, bukan flex-wrap. flex-wrap memutus barisnya di tempat yang
           salah: lebar dasar kalimatnya max-content, jadi ia tidak muat di
           sebelah ikon dan turun — ikonnya tinggal SENDIRIAN di baris pertama
           dengan kalimat mulai di bawahnya. Terpotret 23 Des 2026 di 390px.
           Memaksakan flex-basis: 0 memperbaiki itu tapi merusak yang lain:
           ikon 28 + kalimat 0 + tombol 194 muat dalam 247px, jadi tombolnya
           tidak pernah turun. Kisi menyatakan maunya langsung — ikon dan
           kalimat di baris satu, tombol membentang dua kolom di baris dua. */
        @media (max-width: 575.98px) {
            .dk-kotak.is-beraksi {
                display: grid; grid-template-columns: auto minmax(0, 1fr);
                align-items: start; row-gap: 10px;
            }
            .dk-kotak.is-beraksi > .dsb-tombol {
                grid-column: 1 / -1; width: 100%; margin-left: 0; justify-content: center;
            }
        }

        /* text-wrap: balance SUDAH DICOBA di sini dan DIBUANG — jangan
           ditambahkan lagi. Ia memang menyeimbangkan kedua barisnya, tetapi
           width: fit-content sudah memilih lebar kotaknya dari batas 78ch
           SEBELUM barisnya diseimbangkan: kotaknya tetap 737px sementara
           teksnya menyusut jadi ±480px, dan kuning kosong di kanannya kembali
           — lebih lebar daripada sebelum diperbaiki. Terukur 23 Des 2026. */

        /* Isian TUNGGAL tidak ikut melebar sampai tepi kartunya.

           Pemilih selebar 1650px tidak membuat pilihannya lebih mudah dibaca;
           yang terbaca cuma kotak panjang yang hampir seluruhnya kosong. Yang
           berpasangan (col-lg-6) tidak disentuh — di sana lebarnya memang
           ditentukan pasangannya. */
        /* .dk-medan-ringkas DIHAPUS, dan alasannya layak dicatat supaya tidak
           dibangun ulang: membatasi lebar isian tunggal sampai 640px memang
           mencegah pemilih yang memanjang konyol, tetapi ia MEMBUAT lubang yang
           sedang diperangi. Terukur di 1920: baris "Paket" menyisakan 462px
           kosong di kanannya sementara sepasang "Nama pemesan / Nomor WhatsApp"
           tepat di bawahnya mengisi penuh — yang terbaca barisnya yang bolong,
           bukan kotaknya yang rapi.

           Yang benar bukan membatasi kotaknya, melainkan memberinya teman di
           barisnya kalau memang ada (lihat .dk-rab-baris), dan membiarkannya
           mengisi kalau tidak ada. */
        /* Pemilih RAB dan keterangannya: membelah sendiri saat muat.
           380px = lebar terkecil yang masih membuat kotak peringatannya tiga
           baris, bukan lima. Di bawah itu keduanya menumpuk, dan pemilihnya
           memakai seluruh lebar — tanpa lubang di bawahnya. */
        .dk-rab-baris {
            display: grid; align-items: start; gap: 14px;
            /* min(380px, 100%), bukan 380px telanjang.

               minmax(380px, …) adalah lantai MUTLAK: di kartu selebar 315px
               (ponsel 390px) kolomnya tetap dipaksa 380px dan meluber keluar
               kartunya — terukur, pemilihnya 380px di dalam kartu 315px.
               min() membuat lantainya menyerah pada lebar yang ada. */
            grid-template-columns: repeat(auto-fit, minmax(min(380px, 100%), 1fr));
        }

        /* ============ LABEL SETINGGI DUA BARIS, SUPAYA KOTAKNYA SEJAJAR ============

           Terpotret pemilik proyek di kartu 3: "Harga per orang" satu baris,
           "Modal per orang (yang bertambah tiap peserta — opsional)" dua baris —
           jadi kotak di kanan turun ±28px dan sepasang isian yang seharusnya
           sebaris tampak melorot sebelah.

           Keterangannya sudah dipendekkan (lihat catatan di labelnya), tetapi
           memendekkan tulisan BUKAN penjaga: label berikutnya yang kebetulan
           panjang mengulang cacat yang sama dan tidak ada yang mengingatkan.
           Jadi tingginya yang dikunci — keterangan selalu turun ke barisnya
           sendiri, dan tiap label dipesan setinggi dua baris. Yang satu baris
           mendapat ruang kosong di bawahnya; pasangannya tidak terdorong.

           Hanya di dalam .dk-kartu: .dsb-label dipakai seluruh dasbor, dan
           mengunci tingginya di mana-mana membuat setiap borang ikut melar. */
        .dk-kartu .dsb-label {
            display: flex; flex-wrap: wrap; align-items: baseline; gap: 0 6px;
            line-height: 1.35; margin-bottom: 5px;
        }
        /* Tinggi dua baris DICADANGKAN hanya pada baris yang memang memuat
           label berketerangan.

           Dulu dicadangkan di SEMUA label, supaya sepasang medan sebaris tidak
           melorot sebelah ketika yang satu punya keterangan dan yang lain
           tidak. Itu benar untuk barisnya, dan salah untuk kartu yang tidak
           punya keterangan sama sekali: labelnya satu baris, kotaknya tetap
           didorong turun satu baris penuh. Pemilik proyek 23 Des 2026, melihat
           kartu 2 sesudah teks bantunya dicabut: "jarak label dengan inputan
           jangan terlalu jauh" — 22px kosong yang mencadangkan baris yang
           tidak pernah datang.

           :has() memindahkan keputusannya ke barisnya sendiri. Baris yang
           masih punya label berketerangan (kartu harga, kartu catatan) tetap
           sejajar; baris yang tidak, kotaknya naik merapat ke labelnya. */
        .dk-kartu .row:has(.dsb-label > .dsb-label-ket) .dsb-label,
        .dk-kartu .row:has(.dsb-label > .text-muted) .dsb-label {
            min-height: calc(2 * 1.35em);
        }
        /* Keterangannya MEWARISI ukuran huruf dan tinggi baris labelnya.

           Percobaan pertama membiarkannya .76rem dengan tinggi baris bawaan:
           label berketerangan jadi 43px sementara min-height-nya cuma 34,6px,
           jadi "Modal per orang" tetap melorot 9px dari "Harga per orang" di
           sebelahnya — terukur, bukan dikira. Begitu kedua barisnya 1,35em,
           tinggi dua baris SAMA PERSIS dengan min-height-nya dan hitungannya
           berhenti bergantung pada tinggi baris bawaan peramban.

           Warna dan bobotnya tetap dibedakan; itu yang membuatnya terbaca
           sebagai keterangan, bukan ukurannya yang 0,04rem lebih kecil. */
        .dk-kartu .dsb-label > .dsb-label-ket,
        .dk-kartu .dsb-label > .text-muted {
            flex-basis: 100%; font-size: inherit; line-height: inherit;
            font-weight: 500; color: var(--dsb-redup);
        }

        /* ===== Keterangan DI BAWAH isian — satu bentuk untuk kedua puluh satu

           Sebelum ini kalimatnya text node telanjang di dalam kotaknya, jadi
           ikon di depannya ikut mengalir sebagai kata pertama: baris kedua
           menyelinap ke BAWAH ikon dan kalimatnya terbaca sebagai dua
           potongan yang tidak berhubungan. Yang memperbaikinya pembungkus
           teksnya, bukan jaraknya — lajur ikon dan lajur kalimat jadi dua
           hal terpisah, dan setiap baris kalimat mulai di tempat yang sama.

           Lebar bacanya dibatasi. Di lajur penuh 1280px kalimat terpanjang di
           kartu harga melintasi 830px tanpa jeda; mata yang harus melompat
           balik sekali berhenti membacanya sama sekali.

           Jaraknya ditetapkan SEKALI di sini. Sebelumnya empat tempat memakai
           kelas jarak Bootstrap dan tujuh belas tempat tidak punya jarak sama
           sekali, jadi keterangannya menempel pada kotaknya di sebagian besar
           kartu sementara di empat tempat tidak — dan ketidakseragaman itu
           yang terbaca sebagai "kurang rapi", bukan kalimatnya. */
        .dk-ket {
            display: flex;
            align-items: flex-start;
            gap: 6px;
            margin-top: 6px;
            line-height: 1.5;
        }
        .dk-ket > span { min-width: 0; max-width: 78ch; }
        .dk-ket > i.bi { flex: 0 0 auto; margin-top: .12em; }

        /* ===== Keterangan itu PIL, bukan teks menggantung =====

           Pemilik proyek 24 Des 2026, sesudah bentuk dua lajurnya terpasang:
           "kenapa belum ada warna nya span nya". Yang dimintanya sejak awal
           bukan elemen pembungkus — itu tafsiran saya yang meleset dua
           putaran — melainkan BENTUK BERWARNA, seperti lencana.

           Dan permintaannya menyelesaikan cacat yang nyata. Teks abu-abu yang
           menggantung tepat di bawah kotak isian tidak punya batas: pada
           kartu harga, keterangan "Dari harga paket tanggal 11 – 12 Januari
           2027" berdiri sejajar dengan label "Biaya tetap rombongan" di
           bawahnya, dengan ukuran huruf yang hampir sama, jadi mata tidak
           punya tanda mana keterangan kotak di atasnya dan mana label kotak
           berikutnya. Pil memberi tanda itu tanpa satu kata pun tambahan.

           width: fit-content, bukan inline-flex. Keduanya membuat pil
           mengecil mengikuti isinya, tetapi inline-flex menjadikannya elemen
           sebaris — dan dua keterangan berturut-turut (sisa kursi, lalu
           tautan di bawahnya) akan berjajar di SATU baris. */
        .dsb-label-ket.dk-ket {
            width: fit-content;
            max-width: 100%;
            padding: 5px 10px;
            border-radius: 9px;
            background: #f1f5f9;
            color: #475569;
        }

        /* Tintanya #475569, bukan --dsb-redup.

           Terukur, bukan dikira: #6b7280 di atas #f1f5f9 hanya 4,05:1 —
           di bawah ambang 4,5:1, dan ini teks terkecil di layar. #475569
           mencapai 6,3:1 tanpa mengubah kesan "ini keterangan, bukan isi". */
        .dsb-label-ket.dk-ket.is-bagus {
            background: #ecfdf5;
            color: #065f46;
            font-weight: 600;
        }
        /* Kuning "sah tapi belum berbuat apa-apa" — dipakai voucher yang
           kodenya benar sementara nominal potongannya belum disetel.

           Bukan hijau: hijau terbaca "potongannya sudah masuk", dan itulah
           kalimat yang dibacakan admin lewat telepon. Bukan merah juga:
           kodenya memang sah dan memang akan tercatat di pesanan.

           Tintanya #92400e di atas #fffbeb, bukan #d97706: terukur, #d97706
           di atas latar itu cuma 3,07:1 sementara #92400e mencapai 6,84:1 —
           dan ini keterangan yang harus dibaca SEBELUM seseorang menjanjikan
           potongan kepada pelanggan. */
        .dsb-label-ket.dk-ket.is-awas {
            background: #fffbeb;
            color: #92400e;
            font-weight: 600;
        }
        .dk-ket.is-awas > i.bi { color: #d97706; }

        .dsb-label-ket.dk-ket.is-aksi {
            background: color-mix(in srgb, var(--dsb-utama) 9%, transparent);
            color: var(--dsb-utama);
        }

        /* Keterangan yang ISINYA tautan: ikonnya ikut berwarna tautan.
           Ikon abu-abu di sebelah kalimat indigo terbaca sebagai dua hal yang
           tidak sengaja bertetangga. */
        .dk-ket.is-aksi > i.bi { color: var(--dsb-utama); }

        /* Hijau yang berarti "sudah benar", ditetapkan sekali juga. Dua tempat
           mengetiknya sendiri — satu lewat gaya baris, satu lewat kelas
           kerangka — jadi maksud yang sama tampil dengan dua hijau berbeda.
           Warnanya ada di blok pil di atas. */

        /* ===== Seksi di kartu hasil — SATU bentuk untuk ketiganya =====

           Lahir dari keluhan pemilik proyek 23 Des 2026: "tampilan nya masih
           belum sama seperti [Catat Sewa]. perbaiki supaya rapi, menarik, dan
           clean".

           Yang membuat kedua layar terbaca berbeda bukan warnanya dan bukan
           jaraknya. Di Catat Sewa isi kartunya BERSEKSI — satu kepala berikon
           yang menyebut untuk apa blok di bawahnya ada, lalu isinya. Di sini
           isinya setumpuk pita berwarna, satu kotak hijau, dan satu label
           abu-abu sebesar huruf kaki — tiga bentuk yang berbeda untuk tiga
           hal yang sama-sama "lakukan ini sekarang". Mata tidak punya
           pegangan, jadi semuanya dibaca ulang dari atas setiap kali.

           Garis atas, bukan kartu di dalam kartu: kartu bersarang membuat
           keduanya berhenti berarti — catatan yang sama sudah ditulis di
           bayar-gaya saat bingkai luar jalur DOKU dibuang. */
        .dk-seksi { margin-top: 22px; padding-top: 18px; border-top: 1px solid var(--dsb-tepi); }
        .dk-seksi-kepala { display: flex; gap: 10px; align-items: flex-start; }
        .dk-seksi-judul { margin: 0; font-size: .95rem; font-weight: 800; }
        .dk-seksi-sub { font-size: .8rem; color: var(--dsb-redup); }
        /* Isi seksi berjarak dari kepalanya, SEKALI — tiap seksi menyetelnya
           sendiri berarti tiga jarak yang akan menyimpang. */
        .dk-seksi-isi { margin-top: 14px; }

        /* Letak blok ini PENTING: ia harus berdiri SESUDAH .dk-seksi-kepala
           di atas. Kueri media tidak menambah spesifisitas, jadi waktu blok
           ini masih ditulis bersama gaya pesan — 800 baris lebih awal —
           `display: flex` di sini menimpanya dan kisinya tidak pernah
           menyala. Terpotret 24 Des 2026: judul "Pesan yang akan dikirim"
           pecah satu kata per baris dengan tombol tetap bertahan di kanan. */
        @media (max-width: 575.98px) {
            /* Di ponsel kepala seksinya menumpuk: ikon dan judul di baris
               pertama, tombol melebar penuh di bawahnya. Tombol 139px di
               sebelah judul yang tinggal 100px membuat judulnya pecah tiga
               baris — bentuk yang sudah terukur salah di kepala kartu lain.

               KISI, bukan flex-wrap. Pelajaran ini sudah tertulis di layar
               ini untuk .dk-kotak.is-beraksi, dan saya melanggarnya lagi di
               sini: dengan flex-wrap, judul berikut keterangannya punya lebar
               dasar max-content, jadi ia tidak muat di sebelah ikon dan turun
               — ikonnya tinggal SENDIRIAN di baris pertama dengan lajur
               kosong di kanannya, dan judulnya mulai di bawahnya. Terpotret
               24 Des 2026 di 390px, pada putaran yang keluhannya justru
               "pastikan clean dan tidak ada space kosong".

               Kisi menyatakan maunya langsung: ikon dan judul di baris satu,
               tombol membentang dua kolom di baris dua. */
            .dk-seksi-kepala {
                display: grid; grid-template-columns: auto minmax(0, 1fr);
                align-items: start; row-gap: 10px;
            }
            .dk-seksi-kepala > .dsb-tombol {
                grid-column: 1 / -1; width: 100%; margin-left: 0; justify-content: center;
            }
        }

        /* Kaki kartu hasil: rata TENGAH, sama dengan .sw-tuntas-aksi di Catat
           Sewa. Dulu rata kanan, dan itu satu-satunya blok di kartu ini yang
           rata kanan — jadi tiga tombol terakhir menggantung di sisi yang
           tidak dipakai apa pun di atasnya. */
        .dk-tuntas-kaki {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 8px;
            margin-top: 22px; padding-top: 16px; border-top: 1px solid var(--dsb-tepi);
        }
    </style>

    {{-- Bahasa rupa blok "Bantu bayar", DIPAKAI BERSAMA dengan Catat Sewa dan
         halaman rincian penyewaan.

         Jalurnya masih menyebut penyewaan/, dan itu bukan kelalaian: dua layar
         lain sudah memakainya dari situ, dan dua uji menyebut jalurnya apa
         adanya (OrchaSewaTest, OrchaSewaBaruTest). Memindahkannya berarti
         menyentuh empat berkas untuk keuntungan yang nol hari ini. Yang
         membuatnya tetap sah dipakai layar ini: pembungkusnya .sw-bayar-blok —
         nama yang sengaja TIDAK menyebut layar mana pun, persis supaya layar
         ketiga bisa memakainya tanpa menyalin satu baris gaya pun. Dicatat di
         docs/RENCANA.md untuk dipindah saat ada yang menyentuh ketiganya. --}}
    @include('livewire.pages.admin.orcha.penyewaan.partials.bayar-gaya')

    {{-- Pembungkus .dsb WAJIB ada, bukan sekadar penanda: --dsb-tepi,
         --dsb-tinta, dan --dsb-redup didefinisikan PADA .dsb, bukan di :root.
         Tanpa pembungkus ini seluruh `border: 1px solid var(--dsb-tepi)`
         menjadi tidak sah saat dihitung, dan yang terjadi bukan garis pudar
         melainkan garisnya hilang sama sekali — tanpa galat. --}}
    {{-- Pendengar penuntun galat.

         Alpine, bukan <script>: skrip sebaris di akar komponen ikut dimorf
         Livewire, dan tanda tutupnya pernah memecah halaman ini jadi
         beberapa akar. Alpine juga yang memasang ulang penangannya sesudah
         wire:navigate — penangan yang dipasang sekali pada livewire:initialized
         akan mati di halaman kedua, dan F5 menyembunyikannya. --}}
    <div class="dsb" x-data
        x-on:gulir-ke-galat.window="
            const sasaran = document.querySelector('[data-isian=' + JSON.stringify($event.detail.isian) + ']');
            if (sasaran) {
                sasaran.scrollIntoView({ behavior: 'smooth', block: 'center' });
                sasaran.classList.remove('dk-disorot');
                void sasaran.offsetWidth;
                sasaran.classList.add('dk-disorot');
            }
        ">
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Daftarkan Rombongan</h1>
                <p class="dsb-hero-ket">
                    Open trip, private trip, study tour, trip kantor — rombongan apa pun
                    yang disepakati lewat WhatsApp, bukan lewat formulir di website.
                </p>

            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.pendaftaran') }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                    <i class="bi bi-arrow-left"></i><span>Kembali</span>
                </a>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- Datang dari daftar tunggu: DISEBUTKAN, bukan diisi diam-diam.

             Borang yang tiba-tiba sudah terisi tanpa menyebut dari mana membuat
             admin mengira ia salah membuka draf orang lain, lalu mengosonginya
             satu per satu — persis pekerjaan yang hendak dihemat tombolnya.

             Isiannya tetap bisa diubah semuanya: yang datang dari antrean cuma
             titik mulai, dan orang yang menelepon sering mengubah jumlah
             pesertanya di percakapan yang sama. --}}
        @if ($dariAntreanNama !== '' && ! $hasil)
            <div class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12 dk-kartu">
                        <div class="dsb-kartu-isi">
                            <div class="ob-ket" style="width: 100%;">
                                <i class="bi bi-hourglass-split"></i>
                                <span>
                                    Isian ini diambil dari <strong>daftar tunggu</strong> —
                                    {{ $dariAntreanNama }}. Periksa dulu jumlah pesertanya dan
                                    tanggalnya sebelum menyimpan; keduanya bisa berubah sejak ia
                                    masuk antrean.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Isian yang datang dari Find Your Journey.

             Disebut dengan alasan yang sama dengan pita antrean di atas, dan
             satu alasan tambahan yang khusus di sini: yang dibawa jalur ini
             bukan paket dan tanggal, melainkan VOUCHER. Admin yang tidak
             diberitahu akan mengetik ulang kode vouchernya dari ingatan — dan
             kode yang salah satu huruf tidak ditolak dengan galat merah,
             melainkan diam-diam dibuang Orcha beserta potongannya. --}}
        @if ($dariFyjNama !== '' && ! $hasil)
            <div class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12 dk-kartu">
                        <div class="dsb-kartu-isi">
                            <div class="ob-ket" style="width: 100%;">
                                <i class="bi bi-compass"></i>
                                <span>
                                    Isian ini diambil dari <strong>Find Your Journey</strong> —
                                    {{ $dariFyjNama }}.
                                    @if ($voucherFyj !== '')
                                        Voucher <strong>{{ $voucherFyj }}</strong> ikut terisi di bawah;
                                        potongannya baru dihitung Orcha saat disimpan.
                                    @else
                                        Vouchernya TIDAK ikut terisi — sudah dipakai atau sudah hangus.
                                        Periksa di layar peserta kalau pelanggan menanyakannya.
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Draf yang tertinggal: DIBERITAHUKAN, tidak dipulihkan sendiri.

             Memulihkannya tanpa diminta berarti admin yang membuka layar
             untuk rombongan BARU mendapati nama-nama rombongan kemarin sudah
             terisi — dan yang paling mungkin terjadi, ia menimpanya satu per
             satu tanpa menyadari ada yang tertinggal di bawah. --}}
        @if ($drafPada && ! $hasil)
            <div class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12 dk-kartu">
                        {{-- Ikonnya DI DALAM kalimatnya, bukan di samping blok.

                             Kotak ini satu-satunya .dk-kotak yang memuat tombol
                             sebaris, dan tombol itu membuat baris pertamanya
                             setinggi 32px sementara ikonnya 16px. Sebagai anak
                             langsung .dk-kotak (align-items: flex-start) ikonnya
                             menempel di tepi ATAS kotak, jadi garis tengahnya
                             jatuh 8px di atas garis tengah kalimatnya — terukur
                             di 768 dan 1470, dan matanya membaca itu sebagai
                             ikon yang melayang.

                             Ditaruh di dalam kalimat, ia sejajar karena memang
                             satu baris dengan kata-katanya — bukan karena ada
                             angka tinggi yang dicocokkan dengan tangan dan akan
                             basi begitu tombolnya berganti ukuran. --}}
                        <div class="dk-kotak is-awas mb-0">
                            <span class="d-flex flex-wrap align-items-center gap-2">
                                <span>
                                    <i class="bi bi-clock-history dk-kotak-ikon"></i>
                                    <strong>Ada isian yang belum sempat disimpan</strong>
                                    dari {{ \Carbon\Carbon::parse($drafPada)->locale('id')->diffForHumans() }}.
                                </span>
                                <button type="button" wire:click="pulihkanDraf" class="dsb-tombol is-lembut is-mungil">
                                    <i class="bi bi-arrow-counterclockwise"></i> Pulihkan
                                </button>
                                <button type="button" wire:click="buangDraf" class="dk-tautan">Buang saja</button>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Ringkasan galat, di atas, sebelum kartu mana pun.

             Pesan merah di tempatnya saja tidak cukup pada borang setinggi
             ini: yang ditolak bisa berada empat kartu di atas layar yang
             sedang dilihat. --}}
        @if ($errors->any() && ! $hasil)
            <div class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12 dk-kartu dk-galat-ringkas">
                        <div class="d-flex align-items-start gap-2">
                            <span class="dsb-ikon is-kecil" style="--c: #dc2626">
                                <i class="bi bi-exclamation-octagon-fill"></i>
                            </span>
                            <div>
                                <p class="dsb-kartu-judul mb-0">
                                    Belum bisa didaftarkan — {{ $errors->count() }} isian perlu dibetulkan
                                </p>
                                <ul>
                                    @foreach ($errors->all() as $pesan)
                                        <li>{{ $pesan }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($hasil)
            {{-- Layar berpindah ke SERAH TERIMA begitu tersimpan.

                 Formulir yang tetap terbuka dengan pesan hijau kecil di atasnya
                 membuat admin ragu apakah tersimpan, lalu menekan Simpan lagi —
                 dan rombongan yang sama masuk dua kali dengan dua kode berbeda.

                 Yang tergambar di sini cuma satu hal, karena cuma satu hal yang
                 perlu dikerjakan berikutnya: mengirimkan kodenya. --}}
            {{-- Pesannya TIDAK diketik di sini lagi.

                 PELAJARAN ALAT, dan mahal: direktif di dalam komentar Blade
                 TETAP DIKOMPILASI. Blade menjalankan compileStatements SEBELUM
                 compileComments, jadi kata "@" + "php" yang ditulis di sini
                 sebagai penjelasan berubah jadi pembuka blok PHP sungguhan dan
                 memutus blok di bawahnya — gejalanya "Undefined variable $kode"
                 di baris 160 berikutnya, yang sama sekali tidak menyebut
                 komentar. Delapan berkas uji merah sekaligus. Jadi: komentar
                 Blade tidak menuliskan nama direktif apa pun.

                 Yang tadinya berdiri di blok PHP di bawah ini mengirim "Halo Kak joko"
                 — nama apa adanya dari isian admin — tanpa menyebut Orcha
                 Journey sama sekali, tanpa menebalkan kodenya, dan tanpa
                 menyebut satu pun isi pendaftarannya. Pelanggan yang sama
                 menerima pesan kedua dari layar rincian dengan nada yang
                 sama sekali berbeda.

                 Penyusunnya sekarang App\Support\PesanPendaftaranRombongan,
                 dan bentuk salam serta tanda tangannya milik App\Support\KabarWa
                 bersama layar-layar lain. Pesan yang diketik di Blade tidak
                 pernah ikut diuji dan tidak pernah ikut dibaca ulang. --}}
            @php
                $kode = $hasil['kode'] ?? '';
                $tautan = $hasil['tautan_kesehatan'] ?? '';

                $pesan = $this->pesanPendaftaran();
                $pesanPolos = $this->pesanPendaftaranPolos();

                // href memuat versi POLOS; data-wa-pesan memuat yang berpenanda,
                // dan skrip di partial salin-wa menyusun ulang href-nya dengan
                // emoji yang dirakit di peramban. Bila skripnya tidak sempat
                // jalan, yang terkirim kalimat lengkap tanpa emoji — jauh lebih
                // baik daripada kalimat penuh tanda tanya.
                $tautanWa = \App\Support\TautanWa::kirim($hasil['whatsapp'] ?? null, $pesanPolos);
            @endphp

            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12 dk-kartu">
                    {{-- Kepalanya SERAGAM dengan "Penyewaan tercatat" di Catat Sewa.

                         Permintaan pemilik proyek 23 Des 2026: "buat seperti sewa
                         kendaraan supaya seragam". Keduanya menjawab pertanyaan yang
                         sama — pesanannya jadi, inilah kodenya, dan inilah angkanya —
                         jadi bentuk yang berbeda memaksa admin membaca ulang tata
                         letak yang sebenarnya sudah ia kenal.

                         Dua kartu angka BERIKON, dan ikonnya sebaris: label
                         terpanjangnya jauh lebih pendek daripada kartunya, dan tanpa
                         ikon separuh kanan tiap kartu putih. Bertint, bukan ikon
                         telanjang — kotak yang cuma memuat ikon font terhitung
                         wadahKosong oleh periksa-rapi.js karena ::before tidak
                         terlihat olehnya. --}}
                    @php
                        $totalTagihan = $hasil['keuntungan']['omzet'] ?? null;
                    @endphp
                    <div class="dk-tuntas">
                        <div class="dk-tuntas-ikon"><i class="bi bi-check2-circle"></i></div>
                        <h2 class="dk-tuntas-judul">Rombongan terdaftar</h2>
                        <p class="dk-tuntas-ket">
                            {{ $hasil['nama'] ?? '' }} — {{ $hasil['paket']['nama'] ?? 'paket belum disebut' }}.
                        </p>

                        <div class="dk-tuntas-angka">
                            <div class="dk-tuntas-pos">
                                <span class="dk-tuntas-pos-ikon"><i class="bi bi-people"></i></span>
                                <span class="dk-tuntas-pos-teks">
                                    <span class="dk-tuntas-pos-label">Peserta</span>
                                    <span class="dk-tuntas-pos-nilai">{{ (int) ($hasil['jumlah_peserta'] ?? 0) }} orang</span>
                                </span>
                            </div>

                            @if ($totalTagihan)
                                <div class="dk-tuntas-pos">
                                    <span class="dk-tuntas-pos-ikon"><i class="bi bi-cash-stack"></i></span>
                                    <span class="dk-tuntas-pos-teks">
                                        <span class="dk-tuntas-pos-label">Total tagihan</span>
                                        <span class="dk-tuntas-pos-nilai">Rp {{ number_format((float) $totalTagihan, 0, ',', '.') }}</span>
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- RAB-nya disebut di lembar serah terima.

                         Bukan hiasan: inilah satu-satunya tempat admin bisa
                         melihat bahwa tautannya benar-benar jadi. Kalau yang
                         tercetak di sini "tanpa RAB", rombongan ini tidak akan
                         muncul di layar keuangan mana pun — dan mengetahuinya
                         SEKARANG jauh lebih murah daripada mengetahuinya saat
                         rekap pengeluaran dibuka berbulan kemudian. --}}
                    @if (! empty($hasil['rab']['kode']))
                        <div class="dsb-label-ket dk-ket mb-2">
                            <span>
                                <span class="dsb-lencana is-biru">
                                    <i class="bi bi-link-45deg"></i>{{ $hasil['rab']['kode'] }}
                                </span>
                                Tertaut ke RAB — rombongan ini sudah masuk Rekap Pengeluaran dan Keuangan Trip.
                            </span>
                        </div>
                    @else
                        <div class="dk-pita-rak">
                            <div class="dk-kotak is-awas is-beraksi">
                                <i class="bi bi-exclamation-triangle"></i>
                                {{-- Dipendekkan 23 Des 2026: "tampilan nya masih kurang rapi".
                                     Kalimat lamanya 158 huruf dan pecah dua baris di lebar
                                     mana pun. Yang dipangkas kata penyambungnya, bukan
                                     isinya — ketiga tempat yang kehilangan rombongan ini
                                     tetap disebut namanya, dan jalan keluarnya tetap ada. --}}
                                <span>
                                    <strong>Tidak tertaut RAB</strong> — belum masuk Rekap Pengeluaran,
                                    Tunggakan, dan Keuangan Trip.
                                </span>

                                {{-- Kalimat "Tautkan dari halaman detailnya" diganti TOMBOL
                                     yang membawanya ke sana.

                                     Dua hal sekaligus, dan keduanya diminta. Pertama, ia
                                     mengisi sisi kanan pita yang sebelumnya kosong —
                                     keluhan 23 Des 2026. Kedua, kalimat yang menyuruh
                                     orang pergi ke suatu tempat tanpa memberi jalannya
                                     adalah pekerjaan yang ditinggalkan setengah: admin
                                     harus mengingat nama rombongannya, kembali ke daftar,
                                     dan mencarinya.

                                     Bukan tombol mati: pemilih "Ambil dari RAB" memang
                                     berdiri di halaman rincian itu. --}}
                                <a href="{{ route('admin.orcha.pendaftaran.detail', $hasil['id'] ?? '') }}"
                                    class="dsb-tombol is-awas">
                                    <i class="bi bi-link-45deg"></i>
                                    <span>Tautkan ke RAB</span>
                                </a>
                            </div>
                        </div>
                    @endif

                    {{-- Wadah yang dibuat sendiri DISEBUT.

                         Paket baru yang muncul tanpa ada yang mengaku membuatnya
                         adalah pertanyaan yang tidak punya jawaban di layar mana
                         pun — dan admin yang tidak menemukannya di daftar paket
                         terbit akan membuat satu lagi dengan tangan. --}}
                    @if (! empty($hasil['paket_baru']['nama']))
                        <div class="dsb-label-ket dk-ket mb-2">
                            <i class="bi bi-magic"></i>
                            <span>
                                Paket <strong>{{ $hasil['paket_baru']['nama'] }}</strong> dibuatkan sendiri dari
                                RAB-nya sebagai <strong>draf</strong> — tidak tayang untuk umum,
                                kuotanya sudah dipatok.
                            </span>
                        </div>
                    @endif

                    {{-- Dua kolom, dan masing-masing punya tombol salinnya.

                         Sebelumnya kode dan tautan bertumpuk di satu kolom, dan
                         separuh kanan kartunya kosong di meja — kode pemesanan
                         cuma 13 huruf. Yang mengisi ruang itu BUKAN pelebaran
                         hurufnya melainkan pekerjaan yang memang dilakukan di
                         sini: keduanya disalin, satu ke WhatsApp dan satu ke
                         percakapan panitia.

                         Teks tombolnya TETAP saat ditekan, cuma ikonnya yang
                         berubah jadi centang. Teks yang berganti jadi "Tersalin"
                         mengubah lebar tombolnya dan mendorong isinya — persis
                         yang dilaporkan di layar sewa ("tulisan salin nya kenapa
                         jadi turun ke bawah?"). --}}
                    {{-- ===== Seksi 1: yang dikirim ke pemesan =====

                         Kepala berikon, sama bentuknya dengan "Bantu bayar" di
                         bawahnya dan dengan Catat Sewa. Sebelum ada kepala ini,
                         kotak hijau berisi kode muncul begitu saja di bawah pita
                         peringatan — dan dibaca sebagai bagian dari peringatan
                         itu, bukan sebagai bahan yang memang harus dikirim. --}}
                    <div class="dk-seksi">
                        <div class="dk-seksi-kepala">
                            <span class="dsb-ikon is-kecil" style="--c: #15803d"><i class="bi bi-send-check"></i></span>
                            <div>
                                <h3 class="dk-seksi-judul">Yang dikirim ke pemesan</h3>
                                <span class="dk-seksi-sub">Kodenya untuk membayar, tautannya untuk mengisi riwayat kesehatan.</span>
                            </div>
                        </div>

                        <div class="dk-seksi-isi">
                    <div class="dk-serah mb-3">
                        <div class="dk-serah-pos">
                            <span class="dk-serah-label">
                                <i class="bi bi-upc-scan"></i>Kode pemesanan
                            </span>
                            <div class="dk-serah-nilai">
                                <div class="orcha-kode-serah">{{ $kode }}</div>
                                <button type="button" class="dsb-tombol is-lembut dk-serah-salin"
                                    x-data="{ oke: false }"
                                    x-on:click="navigator.clipboard.writeText($el.dataset.teks)
                                        .then(() => { oke = true; setTimeout(() => oke = false, 1600) })"
                                    data-teks="{{ $kode }}">
                                    <i class="bi" x-bind:class="oke ? 'bi-check2' : 'bi-clipboard'"></i>
                                    <span>Salin kode</span>
                                </button>
                            </div>
                        </div>

                        <div class="dk-serah-pos">
                            <span class="dk-serah-label">
                                <i class="bi bi-link-45deg"></i>Tautan riwayat kesehatan
                            </span>
                            <div class="dk-serah-nilai">
                                <a class="dk-serah-tautan" href="{{ $tautan }}" target="_blank" rel="noopener">{{ $tautan }}</a>
                                <button type="button" class="dsb-tombol is-lembut dk-serah-salin"
                                    x-data="{ oke: false }"
                                    x-on:click="navigator.clipboard.writeText($el.dataset.teks)
                                        .then(() => { oke = true; setTimeout(() => oke = false, 1600) })"
                                    data-teks="{{ $tautan }}">
                                    <i class="bi" x-bind:class="oke ? 'bi-check2' : 'bi-clipboard'"></i>
                                    <span>Salin tautan</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Tautan yang menunjuk mesin lokal ditahan sebelum terkirim.

                         route() merakit alamatnya dari APP_URL di server Orcha.
                         Bila kunci itu masih berisi localhost — hal yang lolos
                         diam-diam karena seluruh sisi lain aplikasi tetap jalan —
                         tautan ini terkirim ke empat puluh siswa dan tidak bisa
                         dibuka siapa pun kecuali orang yang duduk di server itu.

                         Kegagalannya baru ketahuan lewat keluhan, dan yang
                         menanggung malunya panitia yang menyebarkannya. --}}
                    {{-- SATU rak untuk keduanya: bersebelahan kalau dua-duanya
                         muncul, dan pita kuningnya memakai lajur penuh kalau
                         ia sendirian — yang justru keadaan di server, karena
                         pita merah cuma menyala saat APP_URL masih localhost. --}}
                    <div class="dk-pita-rak">
                        @if (\Illuminate\Support\Str::contains($tautan, ['localhost', '127.0.0.1', '://0.0.0.0']))
                            {{-- Seluruh kalimatnya DI DALAM satu <span>.

                                 .dk-kotak adalah flex, dan tiap elemen di dalamnya jadi
                                 item tersendiri — termasuk potongan teks di antara dua
                                 elemen, yang jadi item anonim. Ditulis tanpa pembungkus,
                                 kalimat ini pecah jadi empat kolom: ikon | "...Betulkan"
                                 | APP_URL | "di server Orcha...". Terpotret 23 Des 2026.
                                 Kotak is-awas di bawah sudah memakai <span> sejak awal;
                                 yang ini terlewat. --}}
                            <div class="dk-kotak is-bahaya">
                                <i class="bi bi-exclamation-octagon"></i>
                                <span>
                                    <strong>Jangan kirim tautan ini</strong> — alamatnya menunjuk mesin
                                    lokal, tidak bisa dibuka siapa pun. Betulkan <code>APP_URL</code>
                                    di server Orcha.
                                </span>
                            </div>
                        @endif

                        {{-- Peringatan yang menentukan, dan yang paling mudah terlewat.

                             Formulir riwayat kesehatan menolak kode yang pesanannya
                             belum membayar — penjagaan yang memang diminta, supaya
                             kode yang bocor tidak jadi jalan menumpang. Akibatnya
                             tautan ini belum berguna sampai statusnya dimajukan, dan
                             yang menemukan penolakannya bukan admin melainkan
                             panitia yang sudah menyebarkannya ke empat puluh siswa. --}}
                        {{-- Tombolnya anak LANGSUNG pitanya, bukan disimpan di
                             dalam kalimatnya.

                             Sebagai baris sendiri di bawah kalimat, ia duduk 418px
                             dari tepi kanan pitanya di 1470 — kuning kosong selebar
                             dua pertiga pita, dan itu yang dikeluhkan "masih kurang
                             rapi". Terukur 23 Des 2026. Sebagai anak langsung, ia
                             berjangkar di kanan dan ruang itu terpakai habis; yang
                             mengaturnya .dk-kotak.is-beraksi, lihat catatannya. --}}
                        <div class="dk-kotak is-awas is-beraksi">
                            <i class="bi bi-exclamation-triangle"></i>
                            <span>
                                <strong>Tautannya belum bisa dipakai sebelum pembayaran tercatat.</strong>
                                {{-- Kalimat keduanya dipendekkan 67 -> 49 huruf. Bukan
                                     perapian: lajur teksnya tinggal 474px sesudah
                                     tombolnya mengambil tempat di kanan, dan kalimat
                                     yang lama membungkus jadi TIGA baris sementara
                                     pita merah di atasnya dua — tumpukannya terbaca
                                     sebagai tangga. "di sini" yang dilepas sudah
                                     dikatakan tombol di sebelahnya. --}}
                                Begitu DP-nya dicatat, tautan ini langsung jalan.
                            </span>

                            {{-- Tombol, bukan cuma keterangan.

                                 DP study tour biasanya ditransfer di hari yang
                                 sama — sering sebelum admin menutup layar ini.
                                 Sebelum ada tombol ini, mencatatnya berarti
                                 mencari pendaftaran yang baru saja dibuat di
                                 daftar, membukanya, menekan "Catat pembayaran",
                                 lalu mengetik nominal yang sudah dihitung Orcha.

                                 ?bayar=1 membuka formulirnya sekalian, dengan
                                 jenis dan nominalnya terisi dari tagihan. --}}
                            {{-- SATU tautan sekarang, bukan dua.

                                 "Catat DP" untuk uang yang SUDAH masuk — study tour
                                 kerap mentransfer sebelum admin menutup layar ini, dan
                                 mencatatnya memang pekerjaan halaman rincian.

                                 Tautan "Bantu bayar" yang dulu berdiri di sebelahnya
                                 DICABUT: jawabannya sekarang ada di seksi berikutnya,
                                 di layar yang sama. Dibiarkan tinggal, ia mengirim
                                 admin ke halaman lain untuk hal yang sudah terbentang
                                 setengah layar di bawah jarinya — dan yang menempuhnya
                                 kehilangan kode serta tautan riwayat kesehatan yang
                                 belum sempat ia kirim. --}}
                            <a href="{{ route('admin.orcha.pendaftaran.detail', $hasil['id'] ?? '') }}?bayar=1"
                                class="dsb-tombol is-awas">
                                <i class="bi bi-cash-coin"></i>
                                {{-- Bentuk pendek di ponsel. Memotongnya dengan
                                     ellipsis membuat tombol terbaca "Catat DP yang
                                     suda…", yang justru menahan tangan. --}}
                                {{-- SATU item, bukan tiga.

                                     .dsb-tombol adalah flex dengan gap, dan tiap
                                     potongan teks di antara dua elemen jadi item
                                     tersendiri — jadi gap-nya ikut disisipkan di
                                     kedua sisi <span>, dan tombolnya terbaca
                                     "Catat DP  yang sudah  masuk". Terpotret
                                     23 Des 2026. Sama sebabnya dengan kotak
                                     "Jangan kirim tautan ini" di atas. --}}
                                <span>Catat DP<span class="d-none d-sm-inline"> yang sudah</span> masuk</span>
                            </a>
                        </div>
                    </div>
                        </div>
                    </div>

                    {{-- ===== Seksi 2: Bantu bayar =====

                         Permintaan pemilik proyek 23 Des 2026: "buatkan juga untuk
                         bantu bayar ada transfer bank dan lewat doku sama seperti
                         bantu bayar di sewa kendaraan".

                         Bentuknya BUKAN disalin — gayanya berkas yang sama persis
                         dengan yang dipakai Catat Sewa dan halaman rincian penyewaan
                         (partials/bayar-gaya), dipanggil lewat pembungkus
                         .sw-bayar-blok. Salinan ketiga akan menyimpang suatu hari,
                         dan admin yang berpindah di antaranya mengira salah satunya
                         rusak.

                         Seluruh seksi hilang kalau Orcha tidak terjangkau: rekening
                         dan daftar channel sama-sama datang dari sana, dan panel
                         kosong berbingkai terbaca sebagai fitur rusak. Pendaftarannya
                         sendiri TETAP tersimpan. --}}
                    @if ($rekening || $dokuHidup)
                        <div class="dk-seksi sw-bayar-blok">
                            <div class="dk-seksi-kepala">
                                <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-wallet2"></i></span>
                                <div>
                                    <h3 class="dk-seksi-judul">Bantu bayar</h3>
                                    <span class="dk-seksi-sub">Jawab "bayarnya ke mana" dari sini, tanpa pindah halaman.</span>
                                </div>
                            </div>

                            <div class="dk-seksi-isi">
                                {{-- ===== Yang ditagih — SATU kali, di atas kedua jalur =====

                                     Pertanyaannya sama untuk transfer maupun DOKU: berapa
                                     yang dibayar sekarang. Ditanyakan di dalam masing-masing
                                     jalur, admin yang berpindah jalur kehilangan jawabannya
                                     dan dua panel menjawab hal yang sama dengan kata yang
                                     berbeda.

                                     Angkanya DARI ORCHA, tidak dihitung di sini — uang muka
                                     study tour memakai persen yang berbeda dari trip biasa
                                     (dp_persen_study_tour), dan salinan kedua aturan itu di
                                     lemon akan ketinggalan diubah. --}}
                                <div class="sw-ditagih">
                                    <div class="sw-ditagih-medan">
                                        <span class="dsb-label" id="dk-bantu-jenis-label">
                                            Yang ditagih sekarang <span class="dsb-wajib">*</span>
                                        </span>
                                        <div class="sw-jenis" role="group" aria-labelledby="dk-bantu-jenis-label">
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

                                    {{-- Angkanya DISEBUT, bukan cuma istilahnya. "Uang muka"
                                         tanpa nominal bukan uang muka, cuma istilah — dan yang
                                         membacakannya lewat telepon harus menyebut angkanya.

                                         Pada jenis "sebagian" kartu ini BERISI ISIANNYA, bukan
                                         kalimat yang menyuruh mata turun ke medan terpisah. --}}
                                    <div class="sw-ditagih-angka">
                                        <span class="sw-ditagih-label">
                                            Nominalnya
                                            @if ($bantuJenis === 'sebagian')
                                                <span class="dsb-wajib">*</span>
                                            @endif
                                        </span>

                                        @if ($bantuJenis === 'sebagian')
                                            <div class="orcha-rupiah">
                                                <label class="visually-hidden" for="dk-bantu-nominal">Berapa yang ditagih</label>
                                                <input id="dk-bantu-nominal" type="text" inputmode="numeric"
                                                    class="dsb-isian @error('bantuNominal') is-galat @enderror"
                                                    wire:model.blur="bantuNominal" value="{{ $bantuNominal }}"
                                                    placeholder="mis. 2.500.000">
                                            </div>
                                            @error('bantuNominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                                        @else
                                            <b>{{ $this->nominalDitagihTeks() }}</b>
                                            {{-- Dari mana angka itu — TIGA keadaan, bukan satu.

                                                 Bentuk lamanya satu kalimat "dari <total>", dan itu benar
                                                 selama angkanya memang persentase dari total. Salah begitu
                                                 yang ditagih KEKURANGAN uang muka — yang bisa terjadi di
                                                 layar ini sejak titipan bisa dipakai dari sini. Kalimatnya
                                                 di MemakaiTitipanPemesan, bersama ketiga layar lain. --}}
                                            @if ($asal = $this->asalNominal())
                                                <small>{{ $asal }}</small>
                                            @endif
                                        @endif
                                    </div>

                                    {{-- ===== Titipan saldo pemesan =====

                                         DI SINI, bukan cuma di halaman Bantu Bayar: rombongannya baru
                                         saja tersimpan, kartu "Yang ditagih" dan pesan WhatsApp-nya
                                         terbit di layar yang sama, dan admin masih memegang telepon.
                                         Angka yang ia sebut di detik itu yang dipegang pemesannya.

                                         Selebar kedua kolom, tepat di bawah angka yang ia ubah: tawaran
                                         yang tergambar jauh dari angkanya dibaca sebagai catatan kaki,
                                         bukan sebagai sesuatu yang bisa ditekan.

                                         Markup dan gayanya sama persis dengan ketiga layar lain — satu
                                         berkas gaya, satu trait. --}}
                                    @php
                                        $titipan = $this->titipanPemesan();
                                        [$awal, $tengah, $akhir] = $this->kalimatTitipan();
                                    @endphp

                                    @if ($this->tawariPakaiTitipan())
                                        <div class="sw-ditagih-ket pb-pita pb-titipan">
                                            <i class="bi bi-wallet2"></i>
                                            <span class="pb-pita-utama">
                                                {{ $awal }}
                                                <strong>{{ $titipan['nominal_teks'] ?? '' }}</strong>
                                                @if ($tengah !== '')
                                                    {{ $tengah }}
                                                    <strong>{{ $titipan['bisa_dipakai_teks'] ?? '' }}</strong>
                                                @endif
                                                {{ $akhir }}
                                            </span>
                                            <button type="button"
                                                class="dsb-tombol is-lembut pb-titipan-aksi pcek-konfirmasi"
                                                data-action="pakaiTitipan"
                                                data-title="Pakai titipan untuk pesanan ini?"
                                                data-text="{{ $titipan['bisa_dipakai_teks'] ?? '' }} dari titipan {{ addslashes($this->hasil['nama'] ?? '') }} akan dicatat sebagai pembayaran pesanan ini, dan tagihan yang Anda buat sesudah ini tinggal kekurangannya. Tidak ada uang yang berpindah rekening."
                                                data-confirm="Ya, pakai titipan" data-icon="question">
                                                <i class="bi bi-check2-circle"></i>
                                                Pakai titipan
                                            </button>
                                        </div>
                                    @elseif ($this->titipanTakTerpakai())
                                        {{-- Punya titipan, tidak ada yang muat. Disebut, bukan
                                             dihilangkan: pita yang lenyap tanpa sebab membuat admin
                                             mengira titipannya sudah terpakai, lalu ia menjanjikan
                                             potongan yang tidak ada. --}}
                                        <p class="sw-ditagih-ket pb-pita pb-titipan is-mati">
                                            <i class="bi bi-wallet2"></i>
                                            <span class="pb-pita-utama">
                                                {{ $this->sebutanPemilikTitipan() }} punya titipan
                                                <strong>{{ $titipan['nominal_teks'] ?? '' }}</strong>,
                                                tetapi tidak ada yang bisa dipakai di pesanan ini.
                                            </span>
                                            <span class="pb-pita-sisi">pesanan lunas atau dibatalkan</span>
                                        </p>
                                    @endif

                                    {{-- Keadaan yang paling membingungkan kalau dibiarkan diam:
                                         Orcha tidak menjawab saat tagihannya diminta. Tanpa
                                         kalimat ini kedua angka di atas jadi tanda pisah tanpa
                                         sebab, dan admin menyimpulkan tagihannya memang belum
                                         ada — padahal menekan "Buka rinciannya" sudah cukup. --}}
                                    @if ($tagihan === [])
                                        <p class="sw-ditagih-ket">
                                            Angka tagihannya belum bisa diambil dari Orcha — pendaftarannya
                                            sendiri sudah tersimpan. Nominalnya ada di halaman rinciannya.
                                        </p>
                                    @endif

                                    {{-- GAGAL BERTANYA bukan "tidak boleh", dan bedanya harus
                                         terbaca. Tanpa kalimat ini pilihan "Cicilan" hilang tanpa
                                         sebab, dan admin menyimpulkan rombongan ini memang tidak
                                         bisa dicicil — padahal memuat ulang halamannya sudah
                                         cukup. --}}
                                    @if ($cicilan['gagal'] ?? false)
                                        <p class="sw-ditagih-ket">
                                            Pilihan cicilan belum bisa ditampilkan — Orcha tidak
                                            menjawab saat halaman ini dibuka. Muat ulang halamannya
                                            untuk mencoba lagi; pendaftarannya sendiri sudah tersimpan.
                                        </p>
                                    @elseif (! ($cicilan['boleh_diangsur'] ?? false) && ($cicilan['alasan'] ?? null))
                                        {{-- Alasannya APA ADANYA dari Orcha. Admin yang harus
                                             menjelaskannya ke pemesan butuh kalimatnya, bukan
                                             "tidak memenuhi syarat". --}}
                                        <p class="sw-ditagih-ket">Belum bisa dicicil — {{ $cicilan['alasan'] }}</p>
                                    @endif

                                    @if ($bantuJenis === 'sebagian')
                                        <p class="sw-ditagih-ket">Kode unik tetap ditambahkan Orcha di atas angka ini.</p>
                                    @endif
                                </div>

                                {{-- ===== Rencana cicilan =====

                                     Permintaan pemilik proyek 23 Des 2026: "sekarang buatkan
                                     cicilan, buatkan aturan nya seperti sewa kendaraan".
                                     Bentuknya memang disamakan dengan Catat Sewa — gayanya pun
                                     berkas yang sama (partials/bayar-gaya, .sw-cicilan*), bukan
                                     disalin.

                                     TERBIT SENDIRI begitu Orcha mengizinkan; kotak "Yang ditagih
                                     sekarang" tidak perlu dipindah dulu. Sebabnya ada di telepon
                                     yang masih tersambung saat kartu ini muncul: pemesan yang
                                     baru mendengar totalnya langsung bertanya "bisa dicicil
                                     tidak", dan admin yang harus membuka kotak pilih dulu untuk
                                     tahu jawabannya menjawab "sebentar ya" pada pertanyaan yang
                                     layarnya sudah tahu.

                                     Satu pun ambangnya TIDAK ditulis di sini: boleh_diangsur
                                     sudah memuat ambang harga SEKALIGUS ruang kalendernya (trip
                                     dilunasi H-5 sebelum berangkat). Menuliskan "di atas sejuta"
                                     di lemon berarti dua tempat yang harus diubah bersamaan, dan
                                     yang satu akan ketinggalan. --}}
                                @if ($bantuJenis === 'cicilan' || $this->bolehDicicil() || $this->rencanaCicilan())
                                    <div class="sw-cicilan">
                                        {{-- TANPA blok php sebaris berkurung, dan itu BUKAN gaya.

                                             Bentuk berkurung di berkas INI merusak seluruh halaman:
                                             Blade memasangkan tiap pembuka dengan penutup berikutnya
                                             sebelum apa pun dikompilasi, dan berkas ini punya lima
                                             belas penutup di bawah sini. Yang berkurung tidak punya
                                             penutupnya sendiri, jadi ia mencuri pasangan milik blok
                                             lain, lalu ratusan baris di antaranya ditelan jadi satu
                                             blok PHP mentah. Terjadi 23 Des 2026; galatnya muncul di
                                             penutup perulangan pemilih RAB, 400 baris DI ATAS
                                             sebabnya. Di layar sewa bentuk yang sama aman cuma
                                             karena di sana penutupnya tinggal satu dan letaknya di
                                             atas. BladePhpSebarisTest sudah menjaganya, dan ia juga
                                             menolak nama direktifnya ditulis mentah di komentar —
                                             penyisip penanda morph membaca sumber mentah, komentar
                                             ikut terbaca.
                                             Rencananya dibaca dari $cicilan, yang memang sudah
                                             dikirim render() dan dibaca sekali per daur. --}}
                                        @if ($cicilan['rencana'] ?? null)
                                            {{-- CICILANNYA yang disebut, bukan terminnya. Uang muka
                                                 termin pertama dan BUKAN cicilan — begitu pemilik
                                                 proyek menghitungnya, dan begitu pula yang dibacakan
                                                 admin lewat telepon. Angkanya dari Orcha. --}}
                                            <div class="sw-cicilan-kepala">
                                                <strong>Dicicil {{ $cicilan['rencana']['jumlah_cicilan'] ?? max(0, (int) $cicilan['rencana']['jumlah_termin'] - 1) }}× — rencananya sudah dibuat.</strong>
                                                <span>Yang ditagih sekarang uang mukanya.</span>
                                            </div>
                                            <ol class="sw-cicilan-jadwal">
                                                @foreach ($cicilan['rencana']['termin'] as $termin)
                                                    <li>
                                                        <span>{{ $termin['urutan'] === 1 ? 'Uang muka' : 'Cicilan ke-'.($termin['urutan'] - 1) }}</span>
                                                        <b>{{ $termin['nominal_teks'] }}</b>
                                                        <small>{{ $this->tanggalSaja($termin['jatuh_tempo']) }}</small>
                                                    </li>
                                                @endforeach
                                            </ol>
                                        @else
                                            {{-- Kepalanya MENAWARKAN, bukan menyuruh. Sejak panel ini
                                                 terbit tanpa diminta, "Pilih berapa kali" terbaca
                                                 seperti langkah wajib — dan admin yang sebenarnya cuma
                                                 mau menagih uang muka berhenti mencari cara
                                                 melewatinya. --}}
                                            {{-- Angkanya dari komponen (maksCicilan()), bukan dari
                                                 blok php sebaris — sebabnya di catatan panjang di
                                                 atas: blok php sebaris di berkas ini mencuri
                                                 pasangan penutup milik blok lain. --}}
                                            <div class="sw-cicilan-kepala">
                                                <strong>{{ $this->maksCicilan() > 0 ? 'Boleh dicicil sampai '.$this->maksCicilan().'×.' : 'Boleh dicicil.' }}</strong>
                                                {{-- Jadwalnya diperlihatkan SEBELUM disepakati:
                                                     menjanjikan "boleh 3×" tanpa menyebut nominalnya
                                                     adalah janji yang tidak bisa dinilai orang yang
                                                     sedang menghitung kemampuannya. --}}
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
                                                        {{-- Nominal termin KEDUA, bukan pertama: termin
                                                             pertama selalu uang muka dan nominalnya sama
                                                             di semua pilihan, jadi menyebutnya membuat 2×
                                                             dan 3× terbaca persis sama. Yang benar-benar
                                                             berbeda cicilan sesudahnya. --}}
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

                                            <div class="sw-bantu-aksi">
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
                                @endif

                                <div class="sw-bantu-pil">
                                    @if ($rekening)
                                        <button type="button" wire:click="pilihBantuCara('transfer')"
                                            class="sw-bantu-cara @if ($bantuCara === 'transfer') is-pilih @endif">
                                            <i class="bi bi-bank"></i>
                                            <span>
                                                <b>Transfer bank</b>
                                                <small>{{ $rekening['bank'] }} — nomornya dibacakan ke pemesan</small>
                                            </span>
                                        </button>
                                    @endif

                                    @if ($dokuHidup)
                                        <button type="button" wire:click="pilihBantuCara('doku')"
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
                                                    {{-- execCommand bukan peninggalan: clipboard API hanya ada
                                                         di konteks aman, dan tablet yang membuka lemon lewat
                                                         alamat LAN (http) tidak punya itu. Tombol salin yang
                                                         diam di situ lebih buruk daripada tidak ada — admin
                                                         mengira nomornya tersalin lalu menempel yang lama. --}}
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
                                                <button type="button" class="sw-salin"
                                                    x-on:click="salin('{{ $rekening['nomor'] }}')">
                                                    <i class="bi" x-bind:class="tersalin ? 'bi-check-lg' : 'bi-clipboard'"></i>
                                                    {{-- Kata terpanjang ikut dirender, TAK TERLIHAT, menumpuk di
                                                         petak yang sama. Ia yang menentukan lebar tombolnya, jadi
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
                                            {{-- Disebut, bukan dianggap sudah diketahui: nama penerima
                                                 adalah satu-satunya hal yang bisa dicek sendiri pemesan
                                                 di aplikasi banknya sebelum uangnya berpindah. --}}
                                            <p class="sw-bantu-ket">
                                                Minta pemesan mencocokkan <strong>nama penerimanya</strong>
                                                sebelum mengirim — nama selain itu bukan kami. Pembayarannya
                                                masih harus dicatat sendiri di halaman rincian setelah
                                                uangnya diterima.
                                            </p>

                                            @if ($this->tautanWa($this->pesanTransfer()))
                                                {{-- is-aman, bukan is-utama: hijau adalah peran
                                                     "menghubungi" di seluruh lemon, dan tindakan utama
                                                     kartu ini bukan di sini. --}}
                                                <div class="sw-bantu-aksi">
                                                    {{-- href polos, data-wa-pesan berpenanda — sama
                                                         dengan tombol WhatsApp di kartu hasil. --}}
                                                    <a href="{{ $this->tautanWa($this->pesanTransferPolos()) }}"
                                                        target="_blank" rel="noopener"
                                                        data-wa-pesan="{{ $this->pesanTransfer() }}"
                                                        class="dsb-tombol is-aman">
                                                        <i class="bi bi-whatsapp"></i><span>Kirim rekeningnya</span>
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                {{-- ===== Jalur 2: DOKU ===== --}}
                                @if ($bantuCara === 'doku' && $dokuHidup)
                                    <div class="sw-bantu-panel">
                                        {{-- "Yang ditagih" TIDAK ditanyakan lagi di sini: ia sudah
                                             dijawab di atas, satu kali, untuk kedua jalur. Yang khas
                                             DOKU cuma channel-nya. --}}
                                        <div class="sw-doku-medan">
                                            <label class="dsb-label" for="dk-bantu-metode">Mau bayar lewat apa</label>
                                            <select id="dk-bantu-metode" class="dsb-isian" wire:model="bantuMetode">
                                                {{-- Kosong BUKAN kelalaian: yang menjawab "terserah" tetap
                                                     harus bisa dibuatkan, dan ia menerima halaman DOKU biasa
                                                     berisi seluruh channel yang aktif. --}}
                                                <option value="" @selected($bantuMetode === '')>Biar pemesan yang memilih</option>
                                                @foreach ($metodeDoku as $satu)
                                                    <option value="{{ $satu['kode'] }}" @selected($bantuMetode === $satu['kode'])>
                                                        {{ $satu['label'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            {{-- Daftarnya datang dari Orcha, mengikuti yang dinyalakan di
                                                 dasbor DOKU — tidak disalin ke lemon. Daftar yang basi di
                                                 sini berarti admin menjanjikan channel yang halamannya
                                                 sendiri tidak menawarkan. --}}
                                            <span class="dk-seksi-sub">Tanyakan dulu, lalu pilih — halamannya menampilkan yang itu saja.</span>
                                        </div>

                                        <div class="sw-doku-samping">
                                            <p class="sw-bantu-ket">
                                                Tidak ada uang yang berpindah di sini — yang dibuat halaman
                                                bayarnya. Pembayarannya tercatat sendiri begitu pemesan
                                                menyelesaikannya, dan tautannya tinggal dikirim lewat
                                                percakapan yang sedang berjalan.
                                            </p>

                                            <div class="sw-bantu-aksi">
                                                <button type="button" class="dsb-tombol is-utama"
                                                    wire:click="buatkanTagihan" wire:target="buatkanTagihan"
                                                    wire:loading.attr="disabled">
                                                    <span wire:loading.remove wire:target="buatkanTagihan" class="sw-lipat">
                                                        <i class="bi bi-link-45deg"></i><span>Buatkan halaman bayarnya</span>
                                                    </span>
                                                    <span wire:loading wire:target="buatkanTagihan">Menghubungi DOKU…</span>
                                                </button>
                                            </div>
                                        </div>

                                        {{-- Tautannya ditampilkan SEBAGAI TEKS yang bisa disalin, bukan
                                             cuma tombol "buka". Yang dikirim admin ke pemesan adalah
                                             tautannya, lewat percakapan yang sedang berjalan — tombol yang
                                             membuka halaman di tab admin tidak menolong sama sekali. --}}
                                        @if ($tagihanBantu)
                                            {{-- 'sebutan' DIKIRIM: panel bersamanya menyebut "penyewa", kata yang
                                                 benar di layar sewa dan salah di sini — yang membayar
                                                 trip pemesan rombongan, bukan penyewa kendaraan. Satu
                                                 kata yang bisa diganti pemanggilnya, bukan salinan
                                                 kedua panelnya. --}}
                                            @include('livewire.pages.admin.orcha.penyewaan.partials.hasil-tautan', [
                                                'tagihan' => $tagihanBantu,
                                                'sebutan' => 'pemesan',
                                                {{-- Nama, objek, dan kodenya DIKIRIM: tanpa ketiganya
                                                     pesan WhatsApp-nya menyapa tanpa nama dan menyebut
                                                     "halaman pembayarannya" tanpa menyebut pembayaran
                                                     APA — dan pemesan yang punya dua pesanan berjalan
                                                     tidak punya cara tahu yang mana. --}}
                                                'namaPenerima' => $hasil['nama'] ?? null,
                                                'objekBayar' => 'pendaftaran rombongan '
                                                    .($hasil['paket']['nama'] ?? 'trip ini'),
                                                'kodePesanan' => $hasil['kode'] ?? null,
                                            ])
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- ===== Seksi 3: pesan siap kirim ===== --}}
                    {{-- x-data duduk di SEKSINYA, bukan di kotak pesannya: tombol
                         salin berdiri di kepala seksi dan teks yang disalinnya di
                         isi seksi, jadi keduanya harus berada dalam satu lingkup
                         Alpine. Teksnya diambil lewat x-ref, BUKAN disisipkan
                         sebagai argumen — $pesan memuat baris baru dan tanda kutip,
                         dan menaruhnya di x-on:click="salin('…')" memutus atributnya
                         di kutip pertama; yang rusak bukan tombolnya saja melainkan
                         seluruh blok x-data. --}}
                    <div class="dk-seksi"
                        x-data="{
                            tersalin: false,
                            salin() {
                                const teks = this.$refs.pesan.innerText;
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
                                     lewat alamat LAN (http) tidak punya itu. Sebab yang
                                     sama sudah tertulis di bantu-bayar. --}}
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
                        <div class="dk-seksi-kepala">
                            <span class="dsb-ikon is-kecil" style="--c: #4f46e5"><i class="bi bi-chat-left-text"></i></span>
                            <div>
                                <h3 class="dk-seksi-judul">Pesan yang akan dikirim</h3>
                                {{-- Keterangannya menyebut KEDUA jalan sejak tombol salin ada.
                                     Kalimat lama ("tombol WhatsApp di bawah membukanya apa
                                     adanya") menyebut satu-satunya jalan yang dulu memang
                                     satu-satunya; dibiarkan, ia jadi keterangan yang
                                     menyangkal tombol yang berdiri di sebelahnya. --}}
                                <span class="dk-seksi-sub">Sudah tersusun — salin, atau buka apa adanya lewat tombol WhatsApp di bawah.</span>
                            </div>

                            <button type="button" class="dsb-tombol is-lembut"
                                x-on:click="salin()">
                                <i class="bi" x-bind:class="tersalin ? 'bi-check-lg' : 'bi-clipboard'"></i>
                                <span class="orcha-pesan-salin-kata">
                                    <span class="orcha-pesan-salin-ukur" aria-hidden="true">Salin pesan</span>
                                    <span x-text="tersalin ? 'Tersalin' : 'Salin pesan'">Salin pesan</span>
                                </span>
                            </button>
                        </div>

                        <div class="dk-seksi-isi">
                            {{-- data-wa-pratayang: partial salin-wa menukar isinya
                                 dengan versi beremoji begitu skripnya jalan, jadi
                                 yang DILIHAT admin sama persis dengan yang akan
                                 terkirim. Isi awalnya versi polos — pratayang yang
                                 memperlihatkan "[[E:1F44B]]" lebih buruk daripada
                                 pratayang tanpa emoji. Tombol salin membaca
                                 innerText, jadi ia ikut menyalin yang sudah
                                 dirakit. --}}
                            <div class="orcha-pesan-siap">
                                <span x-ref="pesan" data-wa-pratayang="{{ $pesan }}">{{ $pesanPolos }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Kaki rata TENGAH, sama dengan Catat Sewa. --}}
                    <div class="dk-tuntas-kaki">
                        <button type="button" wire:click="lagi" class="dsb-tombol is-lembut">
                            <i class="bi bi-plus-lg"></i>
                            Daftarkan rombongan lain
                        </button>

                        <a href="{{ route('admin.orcha.pendaftaran') }}" wire:navigate
                            class="dsb-tombol is-lembut">
                            <i class="bi bi-list-ul"></i>
                            Lihat di daftar
                        </a>

                        <a href="{{ $tautanWa }}" target="_blank" rel="noopener"
                            data-wa-pesan="{{ $pesan }}"
                            class="dsb-tombol is-utama">
                            <i class="bi bi-whatsapp"></i>
                            Kirim lewat WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        @else
            {{-- Dua lajur: empat langkahnya di kiri, angka yang sedang dirakit
                 di kanan. Kartu keterangan yang dulu berdiri di sini pindah ke
                 lajur kanan — lihat catatan .dk-tata di blok gaya. --}}
            <div class="dk-tata">
            <div class="dk-utama">

            {{-- ============ RAB ROMBONGAN INI ============

                 Kartu pertama, dan itu disengaja: angka yang dipilih di sini
                 menentukan isi dua kartu di bawahnya.

                 Sebelum ada kartu ini, rombongan yang dicatat di layar ini
                 lahir tanpa tautan ke rencana anggarannya. Yang hilang bukan
                 kerapian: harga, modal, dan biaya tetapnya diketik ulang
                 tangan padahal ketiganya sudah dihitung baris per baris di
                 RAB, jadi laporan keuntungan membaca angka ketikan — bukan
                 angka yang disepakati pelanggan.

                 Akibat keduanya lebih sunyi lagi. Tanpa kode_pendaftaran
                 terisi di RAB, rombongannya tidak pernah muncul di Rekap
                 Pengeluaran, Tunggakan, maupun Keuangan Trip. Tripnya jalan,
                 uang vendornya keluar, dan tidak satu pun layar keuangan tahu
                 ia ada. --}}
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12 dk-kartu">
                    <div class="dsb-kartu-kepala dk-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0284c7"><span class="dk-nomor">1</span></span>
                            <div>
                                {{-- Kepalanya ikut jenisnya, karena kalau tidak ia
                                     MEMBANTAH kotak di bawahnya.

                                     Terpotret 23 Des 2026 pada open trip: kotaknya berkata
                                     "RAB-nya sudah ditentukan paket ini", sementara dua baris
                                     di atasnya kepala kartu masih menjanjikan daftar RAB
                                     "yang belum dipakai rombongan lain" — persis lawan dari
                                     yang benar, karena RAB open trip memang dipakai bersama
                                     seluruh keberangkatan. Tujuh angka kerapian tidak
                                     menyentuh hal seperti ini; yang menemukannya PNG-nya. --}}
                                @if ($this->rabDitanya())
                                    <h2 class="dsb-kartu-judul">RAB rombongan ini</h2>
                                    <span class="dsb-kartu-sub">Yang sudah <strong>disetujui</strong> dan
                                    belum dipakai rombongan lain.</span>
                                @else
                                    <h2 class="dsb-kartu-judul">RAB yang mengaturnya</h2>
                                    <span class="dsb-kartu-sub">Ditentukan paketnya,
                                    bukan dipilih di sini.</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Open trip TIDAK menautkan RAB ke satu rombongan.

                         Bukan pengecualian yang dilonggarkan, melainkan
                         perbedaan yang nyata antara dua cara berjualan. Private
                         trip dan study tour dijual per rombongan: satu RAB,
                         satu rombongan, dan tanpa tautannya rombongan itu tidak
                         punya angka modal di mana pun.

                         Open trip dijual per kursi. Satu keberangkatan diisi
                         banyak pendaftaran yang tidak saling kenal, dan RAB-nya
                         menghitung seluruh bus — bukan empat orang yang
                         kebetulan mendaftar paling dulu. Menautkannya ke salah
                         satu dari mereka membuat modal satu bus penuh tercatat
                         atas nama mereka, dan RAB-nya hilang dari daftar untuk
                         pendaftar berikutnya.

                         Yang TIDAK boleh ikut tersirat: bahwa open trip tidak
                         punya RAB. Ia punya, satu untuk seluruh tanggal
                         keberangkatan paketnya, dan itinerary serta angkanya
                         tidak berganti dari tanggal ke tanggal. Yang tidak ada
                         cuma tautan satu-lawan-satu ke satu pendaftaran.

                         Jadi yang ditampilkan di sini bukan pemilih, melainkan
                         keterangan tentang RAB mana yang sudah mengaturnya. --}}
                    {{-- Ditanyakan atau tidak, diputuskan SEBELUM paket dipilih juga.

                         Dulu syaratnya paketPerKeberangkatan(), yang membaca RAB di
                         belakang paket — jadi selama paketnya belum dipilih, pemilih
                         RAB tetap tergelar lengkap dengan bintang merahnya, termasuk
                         di tab Open Trip. Dan yang ditawarkannya justru RAB PRIVATE:
                         /rab/siap-pendaftaran memang mengecualikan yang berjenis open.
                         Memilih salah satunya membuat RAB rombongan lain terpakai.

                         Begitu paketnya dipilih, yang memutuskan kembali RAB di
                         belakang paket itu — bukan kategorinya. Lihat rabDitanya(). --}}
                    @if (! $this->rabDitanya())
                        <div class="dk-kotak is-aman">
                            <i class="bi bi-check2-circle"></i>
                            <span>
                                {{-- TIGA keadaan, bukan dua — dan pemisahannya diminta pemilik
                                     proyek setelah membaca kalimat yang lama.

                                     Yang lama berbunyi "Open trip tidak menautkan RAB ke satu
                                     rombongan", dan itu terbaca sebagai "open trip tidak punya
                                     RAB". Keduanya hal yang berbeda: RAB-nya ADA, ia mengatur
                                     seluruh tanggal keberangkatan paket itu, dan itinerary serta
                                     angkanya tidak pernah berganti per rombongan. Yang tidak ada
                                     cuma tautan satu-lawan-satu ke satu pendaftaran.

                                     Terbukti di Orcha, bukan diduga: KeuanganTrip::pendaftaran()
                                     menarik pendaftar lewat travel_package_id RAB-nya, lalu
                                     menyaringnya ke tanggal_berangkat yang sama dengan tanggal
                                     RAB — tidak ada rab_id di kueri itu sama sekali.

                                     Admin yang membaca "tidak punya RAB" akan membuatkan RAB baru
                                     untuk satu rombongan open trip; dan RAB itulah yang kemudian
                                     terhitung sebagai bus kedua yang tidak pernah jalan. --}}
                                @if ($paketId === '')
                                    <strong>RAB-nya mengikuti paketnya.</strong>
                                    Open trip memakai satu RAB untuk seluruh tanggal keberangkatannya —
                                    pilih paketnya dulu, RAB-nya ikut sendiri.
                                @elseif ($rabPaket !== [])
                                    <strong>RAB-nya sudah ditentukan paket ini:
                                    {{ $rabPaket['kode'] ?? 'RAB-nya' }}.</strong>
                                    {{-- Pemenggalan barisnya BUKAN selera: assertSee membaca teks
                                         terender apa adanya, baris barunya ikut. "dikelompokkan per /
                                         tanggal berangkat" membuat jarum tiga katanya merah padahal
                                         kalimatnya benar. Sudah dua kali menggigit layar ini. --}}
                                    Satu RAB untuk seluruh tanggal keberangkatannya — itinerary dan
                                    angkanya tidak berganti, dan rekap keuangannya dikelompokkan
                                    per tanggal berangkat.
                                @else
                                    <strong>Open trip memakai RAB paketnya, bukan RAB per rombongan.</strong>
                                    Paket yang dipilih belum punya RAB, jadi tidak ada yang bisa
                                    ditautkan di sini.
                                @endif
                            </span>
                        </div>

                        {{-- RAB yang masih tertaut padahal kartunya sudah tidak
                             menanyakannya: DISEBUT, bukan dibuang diam-diam.

                             Terjadi tanpa satu pun tanda sebelum ini — admin memilih RAB
                             private, lalu memilih paket open trip, dan kartu ini lenyap
                             seluruhnya sementara rabId tetap ikut terkirim. Dibuang
                             sendiri pun salah: yang dipilih admin tidak boleh hilang
                             tanpa ia tahu, karena mungkin justru paketnya yang keliru. --}}
                        @if ($this->rabNyasar())
                            <div class="dk-kotak is-bahaya mt-2">
                                <i class="bi bi-exclamation-octagon"></i>
                                <span>
                                    <strong>Masih ada RAB tertaut:
                                    {{ $rabTerpilih['kode'] ?? 'RAB-nya' }}.</strong>
                                    Ikut tersimpan, RAB itu terhitung terpakai rombongan ini dan hilang
                                    dari daftar RAB siap pakai.
                                    <button type="button" wire:click="lepasRabNyasar" class="dk-tautan">
                                        Lepas RAB sekarang
                                    </button>
                                </span>
                            </div>
                        @endif
                    @else

                    <div class="row g-3">
                        {{-- Pemilih dan keterangannya berbagi baris — TAPI hanya
                             kalau keduanya memang muat.

                             Percobaan pertama memakai col-xl-6, dan titik ubah
                             Bootstrap menghitung dari lebar LAYAR, bukan lebar
                             kolom tempat ia duduk. Di layar 1470px milik pemilik
                             proyek lajur kirinya cuma ~700px, jadi dua kolom
                             col-xl-6 tinggal ~340px masing-masing: kotak
                             peringatannya memanjang jadi lima baris sementara
                             pemilihnya tetap satu baris, dan lubang di bawah
                             pemilih justru LEBIH tinggi daripada sebelum
                             dipasangkan. Terpotret, dilaporkan.

                             repeat(auto-fit, minmax(380px, 1fr)) menghitung dari
                             lebar yang BENAR-BENAR tersedia: ia membelah hanya
                             bila tiap sisi masih dapat 380px, dan menumpuk tanpa
                             sisa bila tidak. Tidak ada titik ubah yang perlu
                             dijaga sendiri. --}}
                        {{-- Pemilihnya TIDAK dirender saat tidak ada yang bisa
                             dipilih — lihat .dk-rab-kosong di blok gaya. Yang
                             berdiri di tempatnya satu blok: kabarnya, sebabnya,
                             dan satu-satunya tindakan yang memang tersedia. --}}
                        @if ($pilihanRab === [])
                            <div class="col-12">
                                {{-- Tiga anak LANGSUNG, tanpa pembungkus: masing-masing
                                     ditempatkan sendiri di kisinya — judul dan tombol di
                                     baris pertama, kalimatnya di baris kedua selebar sisa
                                     pita. Pembungkus teks yang dulu ada di sini justru yang
                                     memaksa kalimatnya berbagi lajur dengan tombol. --}}
                                <div class="dk-rab-kosong">
                                    <span class="dk-rab-kosong-ikon"><i class="bi bi-exclamation-triangle"></i></span>
                                    <strong class="dk-rab-kosong-judul">Belum ada RAB yang bisa dipakai</strong>
                                    <a href="{{ route('admin.orcha.rab') }}" wire:navigate
                                        class="dsb-tombol is-lembut">
                                        <i class="bi bi-box-arrow-up-right"></i><span>Buka daftar RAB</span>
                                    </a>
                                    {{-- Dua sebabnya DISEBUT, dan nasihatnya memang berbeda:
                                         belum ada yang disetujui, atau semuanya sudah terpakai
                                         rombongan lain. Kabar tanpa sebab terbaca sebagai layar
                                         rusak, dan yang membacanya mencentang "tanpa RAB" —
                                         jalan keluar yang paling mahal di layar ini. --}}
                                    <span class="dk-rab-kosong-ket">
                                        Yang muncul di sini hanya RAB berstatus <em>Disetujui</em> dan belum
                                        dipakai rombongan lain.
                                    </span>
                                </div>

                                {{-- Galatnya tetap punya rumah di sini: menyimpan tanpa RAB
                                     dan tanpa mencentang kotak di bawah ditolak validasi, dan
                                     pesan yang tidak tergambar membuat tombol Simpan terbaca
                                     seperti mati. --}}
                                @error('rabId')
                                    <div class="dsb-galat">{{ $message }}</div>
                                @enderror
                            </div>
                        @else

                        <div class="col-12 dk-rab-baris">
                            <div>
                            <label class="dsb-label">
                                Pilih RAB
                                @if (! $tanpaRab)<span class="dsb-wajib">*</span>@endif
                            </label>

                            <select wire:model.live="rabId"
                                class="dsb-isian @error('rabId') is-galat @enderror"
                                @disabled($tanpaRab)>
                                <option value="" @selected($this->rabId === '')>Pilih RAB...</option>
                                @foreach ($pilihanRab as $r)
                                    <option value="{{ $r['id'] }}" @selected($this->rabId === (string) $r['id'])>
                                        {{-- Dirakit di PHP, bukan ditempel dari direktif.

                                             Percabangan yang menempel huruf — "org" lalu
                                             langsung direktifnya — tidak pernah dikompilasi:
                                             Blade membiarkannya apa adanya, dan penutupnya lalu
                                             jadi syntax error. Pola yang sama sudah pernah
                                             menjatuhkan halaman lain.

                                             Nama direktif sengaja ditulis tanpa "@" di sini:
                                             penyisip penanda morph Livewire membaca sumber
                                             mentah, komentar ikut terbaca, dan penutup palsu di
                                             dalamnya ikut diberi penanda. --}}
                                        @php
                                            $labelRab = $r['kode'].' · '.$r['judul'].' · '
                                                .$r['jumlah_peserta'].' org'
                                                .($r['tanggal_teks'] ? ' · '.$r['tanggal_teks'] : '');
                                        @endphp
                                        {{ $labelRab }}
                                    </option>
                                @endforeach
                            </select>

                            @error('rabId')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror

                            {{-- Daftar kosong DIJELASKAN, bukan dibiarkan jadi
                                 pemilih yang cuma berisi "Pilih RAB...".

                                 Dua sebabnya berbeda jauh dan nasihatnya pun
                                 berbeda: belum ada yang disetujui, atau semuanya
                                 sudah terpakai rombongan lain. Pemilih kosong
                                 tanpa keterangan terbaca sebagai layar yang
                                 rusak, dan yang membacanya memilih "tanpa RAB"
                                 — tepat jalan keluar yang paling mahal. --}}
                            </div>

                            {{-- Rata ATAS, bukan disejajarkan dengan pemilihnya.

                                 Ganjalan setinggi label yang dipakai sebelumnya
                                 menuntut tahu kapan kedua sisi bersebelahan —
                                 pengetahuan yang tidak dimiliki auto-fit, dan
                                 ganjalan yang tertinggal saat menumpuk adalah
                                 lubang baru. Kotak keterangan yang mulai sejajar
                                 dengan labelnya terbaca wajar; lubang tidak. --}}
                            <div>
                                <div class="dsb-label-ket dk-ket">
                                    <span>
                                        {{ count($pilihanRab) }} RAB siap dipakai. Memilihnya mengisi sendiri
                                        jumlah peserta dan ketiga angka uangnya.
                                    </span>
                                </div>
                            </div>
                        </div>

                        @endif

                        {{-- Angka RAB-nya ditampilkan, bukan cuma dipakai.

                             Inilah tempat admin memeriksa bahwa RAB yang
                             dipilihnya memang RAB rombongan yang sedang
                             ditangani — kode enam huruf di pemilih tidak cukup
                             untuk itu, dan RAB yang salah pilih menghasilkan
                             tagihan yang masuk akal untuk rombongan lain. --}}
                        @if ($rabTerpilih)
                            <div class="col-12">
                                <div class="dk-rab">
                                    <div class="dk-rab-kepala">
                                        <span class="dsb-lencana is-biru">
                                            <i class="bi bi-link-45deg"></i>{{ $rabTerpilih['kode'] }}
                                        </span>
                                        <span class="dsb-lencana is-abu">{{ $rabTerpilih['jenis_label'] }}</span>
                                        <button type="button" wire:click="lepasRab"
                                            class="dsb-tombol is-lembut is-mungil ms-auto">
                                            <i class="bi bi-x-lg"></i><span>Lepas RAB</span>
                                        </button>
                                    </div>

                                    <div class="dk-rab-judul">{{ $rabTerpilih['judul'] }}</div>

                                    <div class="dk-rab-angka">
                                        <div class="dk-rab-sel">
                                            <span class="lbl">Pelanggan di RAB</span>
                                            <span class="nil">{{ $rabTerpilih['nama_pelanggan'] ?: '—' }}</span>
                                        </div>
                                        <div class="dk-rab-sel">
                                            <span class="lbl">Peserta</span>
                                            <span class="nil">{{ $rabTerpilih['jumlah_peserta'] }} orang</span>
                                        </div>
                                        <div class="dk-rab-sel">
                                            <span class="lbl">Harga per orang</span>
                                            <span class="nil">Rp {{ number_format($rabTerpilih['harga_jual'], 0, ',', '.') }}</span>
                                        </div>
                                        <div class="dk-rab-sel">
                                            {{-- Modal TOTAL, bukan per orang.

                                                 Modal per orang sering nol dengan
                                                 benar: Hiace dan homestay dibayar
                                                 per rombongan, jadi seluruhnya
                                                 masuk biaya tetap. "Rp 0/orang" di
                                                 layar akan terbaca sebagai trip
                                                 tanpa biaya. --}}
                                            {{-- "Total modal", bukan "modal seluruh trip":
                                                 label tiga kata membungkus jadi dua baris di
                                                 kolom 128px, dan nilainya lalu turun sendiri
                                                 sehingga angka-angka sebarisnya tidak lagi
                                                 sejajar. Dua kata tetap menolak dibaca sebagai
                                                 angka per orang. --}}
                                            <span class="lbl">Total modal</span>
                                            <span class="nil">Rp {{ number_format($rabTerpilih['modal_total'], 0, ',', '.') }}</span>
                                        </div>
                                        <div class="dk-rab-sel">
                                            <span class="lbl">Untung di RAB</span>
                                            <span class="nil {{ $rabTerpilih['untung'] < 0 ? 'merah' : 'hijau' }}">
                                                Rp {{ number_format($rabTerpilih['untung'], 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>

                                    <p class="dk-rab-ket">
                                        Angka inilah yang dipakai — yang diketik di bawah diabaikan. Kalau ada yang
                                        salah, betulkan di RAB-nya, jangan di sini: dua sumber untuk angka yang sama
                                        suatu hari berselisih, dan yang satu pasti tertinggal.
                                    </p>
                                </div>
                            </div>
                        @endif

                        {{-- Pernyataan sadar, bukan jalan pintas.

                             Study tour yang disepakati di telepon kadang memang
                             belum punya RAB, dan menolaknya sama sekali berarti
                             rombongannya kembali dicatat di kertas. Tetapi ia
                             harus DISEBUT — pola yang sama dengan "abaikan
                             titik impas" di Orcha — supaya pertanyaan "kenapa
                             trip ini tidak ada di Keuangan Trip?" punya
                             jawaban, dan jawabannya ada di jejak audit. --}}
                        <div class="col-12">
                            {{-- Berwadah garis rambut — lihat .dk-tanpa-kotak di blok
                                 gaya. Sebagai kalimat telanjang ia menggantung di bawah
                                 pita kuning dan sisanya kosong tanpa ada yang menutupnya. --}}
                            <div class="dk-tanpa-kotak">
                            <label class="dk-tanpa">
                                {{-- @checked WAJIB di sini: markup dari server tidak
                                     memuat keadaan centang yang diikat wire:model,
                                     jadi centangan yang disetel dari sisi server
                                     tergambar kosong. --}}
                                <input type="checkbox" wire:model.live="tanpaRab" @checked($tanpaRab)>
                                <span>
                                    <strong>Rombongan ini memang tidak punya RAB.</strong>
                                    Harga dan modalnya saya isi tangan di bawah.
                                </span>
                            </label>

                            @if ($tanpaRab)
                                <div class="dk-kotak is-bahaya mt-2">
                                    <i class="bi bi-exclamation-octagon"></i>
                                    <span>
                                        <strong>Tanpa RAB, rombongan ini tidak akan muncul di layar keuangan
                                        mana pun</strong> — Rekap Pengeluaran, Tunggakan, maupun Keuangan
                                        Trip. Dicatat di jejak audit atas nama Anda.
                                    </span>
                                </div>
                            @endif
                            </div>
                        </div>
                    </div>

                    @endif
                </div>
            </div>

            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12 dk-kartu">
                    <div class="dsb-kartu-kepala dk-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><span class="dk-nomor">2</span></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Paket dan pemesan</h2>
                                <span class="dsb-kartu-sub">Siapa yang menghubungi, dan untuk trip yang mana.</span>
                            </div>
                        </div>
                    </div>

                    @php
                        /*
                         | Dirakit SEBELUM kisinya, karena ia yang menentukan
                         | lebar kolom paket: bersebelahan dengan tanggal saat
                         | tanggalnya memang ditanyakan, selebar baris saat
                         | tidak.
                         */
                        $pilihanKb = $this->keberangkatanPaket();
                        $adaPilihanTanggal = 1 < count($pilihanKb);
                        $titikPaket = $this->titikJemputPaket();
                    @endphp

                    {{-- Tab jenis rombongan: SELEBAR KARTU, di atas kedua pemilihnya.

                         Permintaan pemilik proyek 23 Des 2026: "buatkan tabs untuk
                         pendaftaran rombongan private trip, open trip dan study tour
                         supaya admin tidak bingung nantinya". Sebelumnya ketiganya cuma
                         optgroup di dalam <select>, jadi jenis rombongan baru terbaca
                         SESUDAH pemilihnya dibuka — padahal jenis itulah yang admin
                         sudah tahu lebih dulu dari percakapan WhatsApp-nya.

                         ANGKANYA ikut, dan itu bukan hiasan: ia yang membuat tab kosong
                         terbaca sebelum diklik. Tab tanpa angka memaksa admin menekannya
                         untuk tahu, menemukannya kosong, lalu menyimpulkan jenis itu
                         tidak didukung.

                         KENAPA PINDAH KE SINI, terpotret 23 Des 2026: di dalam kolom
                         paket, pita ini menambah ~54px tinggi HANYA di kolom kiri, jadi
                         pemilih paket turun jauh di bawah pemilih tanggal yang sebaris
                         dengannya — dua isian setara yang tergambar bertingkat. Dan
                         dibagi tiga di kolom setengah lebar, tiap ruasnya tinggal ~130px:
                         "Private Trip" beserta angkanya terpotong oleh overflow:hidden
                         milik ruasnya sendiri.

                         Selebar kartu, ruasnya ~280px — muat utuh — dan kedua pemilih
                         kembali sebaris.

                         Diukur ulang sesudah jenis KEEMPAT ("Event Kantor") lahir, karena
                         ruasnya membagi lebar yang sama: 208px di 1280 dan 161px di 768,
                         sebaris, tanpa satu pun label terpotong dan angkanya tetap
                         terlihat. Di 390 keempatnya ditumpuk 277×44px. Jenis KELIMA tidak
                         akan muat sebaris di 768 — ukur lagi, jangan pakai angka ini. --}}
                    <div class="dk-tab dk-tab-jenis" role="tablist" aria-label="Jenis rombongan">
                        @foreach ($this->tabKategori() as $tab)
                            <button type="button" role="tab"
                                wire:key="tab-{{ $tab['kunci'] }}"
                                wire:click="pilihKategori('{{ $tab['kunci'] }}')"
                                aria-selected="{{ $this->kategoriAktif() === $tab['kunci'] ? 'true' : 'false' }}"
                                class="{{ $this->kategoriAktif() === $tab['kunci'] ? 'is-aktif' : '' }}">
                                {{ $tab['label'] }}
                                <span class="dk-tab-angka">{{ $tab['jumlah'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="row g-3">
                        {{-- 7/5, bukan 6/6. Nama paket jauh lebih panjang daripada
                             rentang tanggalnya ("Open Trip Dieng Sunrise (UJI COBA) ·
                             21 Des 2026" lawan "21 Des – 23 Des 2026 — sisa 12 kursi"),
                             jadi lebar yang dibagi rata memotong yang panjang sambil
                             menyisakan ruang pada yang pendek. --}}
                        <div class="col-12{{ $adaPilihanTanggal ? ' col-lg-7' : '' }}" data-isian="paketId">
                            {{-- Wajibnya IKUT berubah, bukan cuma pesannya.

                                 Bintang merah di sebelah isian yang sebenarnya
                                 boleh kosong membuat admin mencari paket yang
                                 tidak ada — lalu memilih yang namanya mirip. --}}
                            @if ($this->paketDibuatkan())
                                <label class="dsb-label">Paket</label>

                                <div class="dk-kotak is-aman mb-2">
                                    <i class="bi bi-magic"></i>
                                    <span>
                                        <strong>Paketnya dibuatkan sendiri dari {{ $rabTerpilih['kode'] }}.</strong>
                                        Nama, tanggal
                                        @if ($rabTerpilih['tanggal_teks'])
                                            ({{ $rabTerpilih['tanggal_teks'] }}),
                                        @endif
                                        harga, dan modalnya dari sana; kuota
                                        {{ $rabTerpilih['jumlah_peserta'] }} orang.
                                        Paketnya lahir sebagai draf, tidak tayang untuk umum.
                                    </span>
                                </div>
                            @else
                                <label class="dsb-label">Paket <span class="dsb-wajib">*</span></label>
                            @endif

                            @php
                                $paketTab = $this->paketTab();
                                $diLuar = $this->paketTerpilihDiLuarTab();
                                $labelAktif = $this->labelKategori()[$this->kategoriAktif()];
                            @endphp

                            <select wire:model.live="paketId"
                                class="dsb-isian @error('paketId') is-galat @enderror">
                                <option value="" @selected((string) $this->paketId === '')>Pilih paket...</option>

                                @foreach ($paketTab as $paket)
                                    <option value="{{ $paket['id'] }}"
                                        @selected((string) $this->paketId === (string) $paket['id'])>
                                        {{ $paket['nama'] ?? 'Paket' }}@if (! empty($paket['tanggal_berangkat']))
                                            · {{ \Carbon\Carbon::parse($paket['tanggal_berangkat'])->locale('id')->translatedFormat('d M Y') }}
                                        @endif
                                    </option>
                                @endforeach

                                {{-- Paket terpilih dari tab LAIN tetap ditawarkan.

                                     Tanpa ini pemilihnya menggambar "Pilih paket..."
                                     padahal paketId terisi — layar berbohong tentang
                                     keadaannya sendiri, dan admin memilih ulang paket
                                     yang sebenarnya tidak pernah lepas. --}}
                                @if ($diLuar !== [])
                                    {{-- Kuncinya dibaca dengan ?? , bukan langsung.

                                         Paket dari Orcha TIDAK dijamin memuat 'kategori'
                                         maupun 'tanggal_berangkat' — dan $this->label[...]
                                         pada kunci yang tidak ada mati dengan "Undefined
                                         array key" SEBELUM ?? sempat berguna. Seluruh
                                         layar putih, bukan satu baris yang hilang.
                                         Tertangkap 23 Des 2026 oleh OrchaSewaBaruTest,
                                         bukan oleh uji layar ini sendiri. --}}
                                    <optgroup label="Sudah dipilih — {{ $this->labelKategori()[$diLuar['kategori'] ?? ''] ?? 'lainnya' }}">
                                        <option value="{{ $diLuar['id'] }}"
                                            @selected((string) $this->paketId === (string) $diLuar['id'])>
                                            {{ $diLuar['nama'] ?? 'Paket' }}@if (! empty($diLuar['tanggal_berangkat']))
                                                · {{ \Carbon\Carbon::parse($diLuar['tanggal_berangkat'])->locale('id')->translatedFormat('d M Y') }}
                                            @endif
                                        </option>
                                    </optgroup>
                                @endif
                            </select>

                            {{-- Keadaan kosong menyebut JALAN KELUARNYA, bukan cuma
                                 keadaannya. "Belum ada paket Study Tour" tanpa memberi
                                 tahu ke mana harus pergi meninggalkan admin di layar
                                 yang sama tanpa langkah berikutnya.

                                 Tidak ditampilkan saat wadahnya akan dibuatkan dari
                                 RAB: di situ "Buat paketnya dulu" justru menyuruh admin
                                 mengerjakan pekerjaan yang baru saja diambil alih
                                 sistem. --}}
                            @if ($paketTab === [] && ! $this->paketDibuatkan())
                                <div class="dsb-label-ket dk-ket">
                                    <span>
                                        Belum ada paket {{ $labelAktif }}.
                                        {{-- Ditulis rapat tanpa baris baru: Blade meneruskan
                                             baris baru apa adanya, dan koma di sebelahnya
                                             jadi terpisah spasi. --}}
                                        <a href="{{ route('admin.orcha.paket.tambah') }}" wire:navigate>Buat paketnya dulu</a>,
                                        lalu kembali ke sini.
                                    </span>
                                </div>
                            @endif

                            @error('paketId')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror

                            {{-- Paket ini sendiri lahir dari RAB atau tidak.

                                 Pertanyaan yang BERBEDA dari pemilih di atas:
                                 yang di atas menanyakan RAB rombongan ini, yang di
                                 sini menanyakan RAB paketnya. Paket yang diketik
                                 langsung di borang paket tidak punya angka modal
                                 yang bisa ditelusuri ke mana pun — bukan kesalahan,
                                 tetapi keadaan yang harus bisa dikatakan dengan
                                 terang daripada dibiarkan terbaca sebagai normal.

                                 Tidak ditampilkan saat rombongannya sudah punya
                                 RAB sendiri: di situ angkanya sudah pasti punya
                                 asal, dan peringatan tentang paketnya cuma akan
                                 membuat admin mengira ada yang salah. --}}
                        </div>

                        {{-- Tanggal keberangkatan.

                             Muncul hanya bila paketnya memang punya lebih dari satu
                             rombongan; satu rombongan sudah terisi sendiri dan tidak
                             perlu ditanyakan.

                             Tanpa isian ini, Orcha menaruh rombongan di keberangkatan
                             TERDEKAT milik paketnya — jadi rombongan yang sudah sepakat
                             11–13 Desember lewat WhatsApp tercatat di 27–29 November,
                             dan tanggal yang salah itu mengalir ke kuota, batas
                             pelunasan, serta surat konfirmasinya. Tidak ada galat; yang
                             salah cuma tanggalnya, dan itu baru ketahuan di hari
                             keberangkatan. --}}
                        @if ($adaPilihanTanggal)
                            <div class="col-12 col-lg-5" data-isian="keberangkatanId">
                                <label class="dsb-label">
                                    Tanggal keberangkatan <span class="dsb-wajib">*</span>
                                </label>
                                <select wire:model.live="keberangkatanId"
                                    class="dsb-isian @error('keberangkatanId') is-galat @enderror">
                                    <option value="" @selected($this->keberangkatanId === '')>Pilih tanggal...</option>
                                    @foreach ($pilihanKb as $kb)
                                        <option value="{{ $kb['id'] }}"
                                            @selected($this->keberangkatanId === (string) $kb['id'])>
                                            {{-- Keempat kunci dibaca dengan ?? — Orcha yang belum
                                                 mengirim salah satunya membuat SELURUH layar ini
                                                 melempar, bukan cuma kehilangan satu keterangan.
                                                 Ketahuan saat menulis uji rantai tanggal berangkat:
                                                 tiruan tanpa rentang_tanggal menjatuhkan halamannya
                                                 dengan "Undefined array key". --}}
                                            {{ $kb['rentang_tanggal'] ?? \Carbon\Carbon::parse($kb['tanggal_berangkat'])->locale('id')->translatedFormat('j M Y') }}@if (! ($kb['aktif'] ?? true))
                                                — ditutup
                                            @elseif ($kb['penuh'] ?? false)
                                                — penuh
                                            @elseif (($kb['sisa_kursi'] ?? null) !== null)
                                                — sisa {{ $kb['sisa_kursi'] }} kursi
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                {{-- Dulu ada satu baris bantu di sini: "Tanggal ini yang
                                     dipakai kuota dan batas pelunasan." Dicabut 23 Des
                                     2026 atas permintaan pemilik proyek — dan dengan itu
                                     kolom tanggal berhenti lebih tinggi daripada kolom
                                     paket di sebelahnya, yang memang sudah jadi keluhan
                                     tersendiri ("pastikan tidak ada space kosong"):
                                     kolom kiri berhenti di kotaknya, kolom kanan
                                     meneruskan satu baris lagi, dan lubangnya di kiri. --}}
                                @error('keberangkatanId')
                                    <div class="dsb-galat">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif

                        {{-- Asal-usul paketnya: SELEBAR BARIS, bukan di dalam kolom paket.

                             Terpotret 23 Des 2026. Di dalam kolom kiri yang cuma
                             setengah lebar, kalimat satu baris ini pecah jadi tiga —
                             dan karena kolom kanan (tanggal) berhenti di baris
                             petunjuknya, dua pertiga lebar kartu di sebelahnya kosong.
                             Lubang itu bukan selera: kotak kuning yang berdiri sendiri
                             di separuh kiri terbaca seperti galat milik isian paket,
                             padahal ia keterangan tentang paket yang sudah dipilih.

                             Dipindah ke col-12 sesudah kedua kolom: kalimatnya kembali
                             satu baris, lubangnya hilang, dan jaraknya diurus g-3 milik
                             row — jadi mt-2 ikut dicabut, kalau tidak jaraknya dobel. --}}
                        @if ($paketId !== '' && ! $rabTerpilih)
                            <div class="col-12 dk-kotak-baris">
                                @if ($rabPaket === [])
                                    <div class="dk-kotak is-awas">
                                        <i class="bi bi-diagram-3"></i>
                                        <span>
                                            <strong>Paket ini tidak lahir dari RAB.</strong>
                                            Untungnya sebaik angka yang diketik di bawah.
                                        </span>
                                    </div>
                                @elseif (! ($rabPaket['disetujui'] ?? false))
                                    <div class="dk-kotak is-awas">
                                        <i class="bi bi-hourglass-split"></i>
                                        <span>
                                            Paket ini dirakit dari <strong>{{ $rabPaket['kode'] }}</strong>, dan
                                            statusnya masih
                                            {{-- Dibaca dengan ??, bukan langsung: kunci yang tidak
                                                 ada mati dengan "Undefined array key" dan SELURUH
                                                 layar jadi putih, bukan satu baris yang hilang.
                                                 Jebakan yang sama sudah dua kali menggigit layar
                                                 ini — pada hasilPemesan dan pada kategori paket. --}}
                                            <strong>{{ $rabPaket['status_label'] ?? 'belum disetujui' }}</strong> —
                                            angkanya masih boleh berubah.
                                        </span>
                                    </div>
                                @else
                                    <div class="dsb-label-ket dk-ket">
                                        <i class="bi bi-check2-circle text-success"></i>
                                        <span>
                                            Paket ini dirakit dari <strong>{{ $rabPaket['kode'] }}</strong>
                                            ({{ $rabPaket['status_label'] ?? 'belum disetujui' }}).
                                        </span>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Paket yang semua tanggalnya sudah lewat.

                             Tanpa kalimat ini layarnya diam: pemilih tanggalnya
                             tidak muncul (tidak ada yang bisa dipilih), dan admin
                             menyimpulkan paket ini memang cuma punya satu
                             rombongan — lalu menyimpan, dan Orcha menolaknya
                             dengan kalimat yang muncul terlambat. --}}
                        @if ($this->semuaTanggalLewat())
                            <div class="col-12">
                                <div class="dk-kotak is-awas">
                                    <i class="bi bi-calendar-x"></i>
                                    <span>
                                        <strong>Semua tanggal paket ini sudah lewat.</strong>
                                        Tambahkan tanggal baru di
                                        <a href="{{ route('admin.orcha.paket') }}" wire:navigate>Paket Wisata</a>,
                                        lalu kembali ke sini.
                                    </span>
                                </div>
                            </div>
                        @endif

                        {{-- Pemesan yang sudah pernah memesan, dicari — bukan diketik ulang.

                             Sekolah yang sama mengirim rombongan tiap tahun, dan
                             namanya diketik ulang tiap kali lengkap dengan nomor yang
                             bisa meleset satu angka. Nomor yang meleset satu angka
                             berarti DUA pelanggan berbeda di seluruh laporan, dan
                             riwayat pemesanannya terpotong jadi dua — padahal "sudah
                             berapa kali ikut" itulah yang dipakai memutuskan diskon. --}}
                        {{-- Tanpa .dk-medan-ringkas: barisnya isinya kotak cari DAN
                             tombolnya, jadi tepi kanannya berjangkar di tombol —
                             bukan kotak sendirian yang memanjang. Dengan cap 640px
                             ia menyisakan 464px kosong di 1920 sementara sepasang
                             "Nama pemesan / Nomor WhatsApp" tepat di bawahnya
                             mengisi penuh; yang terbaca justru barisnya yang
                             bolong, bukan kotaknya yang rapi. --}}
                        <div class="col-12">
                            <label class="dsb-label">
                                Pernah memesan sebelumnya?
                            </label>

                            <div class="d-flex gap-2 flex-wrap">
                                <input type="text" wire:model="pemesanCari" wire:keydown.enter.prevent="cariPemesan"
                                    maxlength="60" value="{{ $pemesanCari }}"
                                    class="dsb-isian" style="flex: 1 1 240px"
                                    placeholder="Nama sekolah, nama panitia, atau nomornya">

                                <button type="button" wire:click="cariPemesan"
                                    wire:loading.attr="disabled" wire:target="cariPemesan"
                                    class="dsb-tombol is-lembut">
                                    <i class="bi bi-search"></i>
                                    <span wire:loading.remove wire:target="cariPemesan">Cari</span>
                                    <span wire:loading wire:target="cariPemesan">Mencari...</span>
                                </button>
                            </div>

                            @if ($hasilPemesan)
                                <div class="dk-pemesan">
                                    @foreach ($hasilPemesan as $nomor => $orang)
                                        <button type="button" wire:click="pakaiPemesan({{ $nomor }})"
                                            wire:key="pemesan-{{ $nomor }}">
                                            <strong>{{ $orang['nama'] ?: 'Tanpa nama' }}</strong>
                                            — {{ $orang['whatsapp'] ?? '' }}
                                            <span class="dk-pemesan-ket d-block">
                                                {{ (int) ($orang['jumlah_trip'] ?? 0) }} trip ·
                                                {{ (int) ($orang['jumlah_sewa'] ?? 0) }} sewa
                                                @if (! empty($orang['email']))
                                                    · {{ $orang['email'] }}
                                                @endif
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                                <div class="dsb-label-ket dk-ket">
                                    <span>
                                        <button type="button" wire:click="tutupCariPemesan" class="dk-tautan">Tutup daftar</button>
                                    </span>
                                </div>
                            @elseif ($pemesanDicari)
                                {{-- Hasil kosong DISEBUT. Daftar yang tidak muncul
                                     terbaca sebagai tombol yang tidak berfungsi, dan
                                     yang membacanya menekannya berulang kali. --}}
                                <div class="dsb-label-ket dk-ket">
                                    <span>
                                        @if ($pemesanGagal)
                                            {{-- Keadaan KETIGA, dan ia yang paling menyesatkan
                                                 kalau disamarkan: Orcha tidak menjawab.
                                                 Dilaporkan 23 Des 2026 ("belum jalan untuk
                                                 pencarian nya"). Dengan kalimat "tidak ada yang
                                                 cocok", admin menyimpulkan sekolah langganannya
                                                 belum pernah memesan lalu mengetik ulang nomornya
                                                 dari ingatan — dan nomor yang meleset satu angka
                                                 memecah riwayatnya jadi dua pelanggan, persis yang
                                                 hendak dicegah kotak ini. --}}
                                            Pencariannya belum bisa dijalankan — Orcha tidak menjawab.
                                            Coba tekan Cari sekali lagi; kalau tetap begini, nomornya
                                            masih boleh diketik langsung di bawah.
                                        @elseif (mb_strlen(trim($pemesanCari)) < 3)
                                            Ketik minimal tiga huruf dulu.
                                        @else
                                            Tidak ada yang cocok dengan "{{ $pemesanCari }}" — berarti pemesan baru,
                                            tinggal diketik di bawah.
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </div>

                        <div class="col-12 col-lg-6" data-isian="nama">
                            {{-- id + name + autocomplete="off" pada ketiga medan kontak, dan itu
                                 BUKAN kerapian markup.

                                 Dilaporkan 23 Des 2026: "saat mengetik nama pemesan di nomor
                                 whatsapp juga ikut ke ketik ... saat ketik nomor whatsapp nama
                                 dan email juga ikut ke ketik". Komponennya bersih — dibuktikan
                                 uji "mengetik satu medan pemesan tidak menyentuh dua medan
                                 lainnya" — yang menyalin peramban: tanpa name, id, maupun
                                 autocomplete, Safari menebak ketiganya satu grup kartu kontak
                                 dan mengisinya sekaligus dengan nilai yang sama.

                                 autocomplete="off", bukan "name"/"tel"/"email": yang diketik di
                                 sini data PELANGGAN, diisi oleh ADMIN. Kartu kontak admin yang
                                 tersalin ke sini bukan kemudahan, melainkan nomor orang lain di
                                 pesanan orang lain — dan nomor itulah yang dikirimi kode
                                 pemesanan.

                                 name-nya berawalan "pemesan_" supaya tidak menyerupai medan
                                 standar mana pun; heuristik peramban berpegang pada nama itu
                                 lebih dulu daripada pada labelnya. --}}
                            <label class="dsb-label" for="dk-nama">Nama pemesan <span class="dsb-wajib">*</span></label>
                            {{-- Contohnya mengikuti jenisnya, karena yang diminta memang
                                 berbeda. Study tour: yang ditagih dan yang namanya tercetak
                                 di surat konfirmasi adalah SEKOLAHNYA, sementara contoh
                                 "panitia / guru pendamping" menuntun admin mengetik nama
                                 orang — lalu invoice atas nama Bu Sri, dan bendahara
                                 sekolah menolaknya. --}}
                            {{-- .blur, bukan polos dan bukan .live.

                                 Polos, namanya baru sampai ke server pada aksi
                                 berikutnya — dan baris peserta pertama yang
                                 mengikutinya baru terisi entah kapan. .live membayar
                                 satu perjalanan bolak-balik TIAP KETUKAN di borang
                                 terpanjang di lemon. .blur mengirimnya sekali, saat
                                 medannya ditinggalkan, yaitu tepat saat namanya
                                 memang sudah selesai diketik. --}}
                            <input type="text" id="dk-nama" name="pemesan_nama" autocomplete="off"
                                wire:model.blur="nama" maxlength="120" value="{{ $nama }}"
                                class="dsb-isian @error('nama') is-galat @enderror"
                                placeholder="{{ $this->contohPemesan() }}">
                            {{-- Dulu ada satu baris bantu di sini untuk study tour
                                 ("tulis nama sekolahnya"). Dicabut 23 Des 2026 atas
                                 permintaan pemilik proyek. Yang menuntunnya sekarang
                                 contoh di dalam kotaknya — placeholder "SMA Negeri 1
                                 Klaten" — yang dijaga OrchaRombonganPerJenisTest. --}}
                            @error('nama')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-lg-6" data-isian="whatsapp">
                            <label class="dsb-label" for="dk-whatsapp">Nomor WhatsApp <span class="dsb-wajib">*</span></label>
                            <input type="text" id="dk-whatsapp" name="pemesan_whatsapp" autocomplete="off"
                                inputmode="tel" wire:model="whatsapp" maxlength="32" value="{{ $whatsapp }}"
                                class="dsb-isian @error('whatsapp') is-galat @enderror"
                                placeholder="0812-3456-7890">
                            @error('whatsapp')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-lg-6" data-isian="email">
                            {{-- type="text" + inputmode="email", BUKAN type="email", dan namanya
                                 "surel" bukan "email".

                                 Putaran kedua, 23 Des 2026: "masih sama saja di safari,
                                 ganti type email nya". Putaran pertama memasang id, name,
                                 for, dan autocomplete="off" — tidak cukup. AutoFill kartu
                                 kontak Safari terbentuk dari JANGKAR yang dikenalinya, dan
                                 type="email" adalah jangkar terkuatnya; begitu satu medan
                                 dikenali sebagai email, medan teks di sekitarnya ikut
                                 diisi sebagai nama dan nomor. Kata "email" di name dan id
                                 adalah jangkar kedua — heuristiknya membaca keduanya.

                                 Yang hilang cuma gelembung validasi peramban. Aturan
                                 nullable|email tetap berjalan di server, jadi alamat yang
                                 salah tetap ditolak — dan ditolaknya di tempat yang sama
                                 dengan semua galat lain, bukan di gelembung yang tidak
                                 bisa dibaca pembaca layar.

                                 inputmode="email" dipertahankan: ia cuma memilih papan
                                 ketik di tablet, bukan petunjuk bagi AutoFill. --}}
                            {{-- Tanpa keterangan di kurung labelnya.

                                 Pemilik proyek 23 Des 2026, melihat kartu ini utuh:
                                 "untuk pita teks hilang kan saja supaya clean. jarak
                                 label dengan inputan jangan terlalu jauh". Yang
                                 membedakan wajib dari tidak di kartu ini tinggal bintang
                                 merahnya — dan itu memang aturan rumah: required
                                 berbintang, nullable tidak pernah.

                                 Yang hilang bersamanya, dan dicatat di RENCANA supaya
                                 tidak lenyap diam-diam: faktur pembayaran hanya terkirim
                                 kalau alamatnya ada, dan layar tidak lagi mengatakannya. --}}
                            <label class="dsb-label" for="dk-surel">Email</label>
                            <input type="text" inputmode="email" id="dk-surel" name="pemesan_surel" autocomplete="off"
                                wire:model="email" maxlength="150" value="{{ $email }}"
                                class="dsb-isian @error('email') is-galat @enderror"
                                placeholder="panitia@sekolah.sch.id">
                            @error('email')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-lg-6">
                            <label class="dsb-label">Titik jemput utama</label>

                            {{-- Titik jemput paket DIPILIH, tidak diketik ulang.

                                 Open trip menjual titik jemputnya di halaman paket —
                                 "Terminal Jombor Jogja", "Masjid Al-Aqsa Klaten" — dan
                                 nama itu dipakai mengelompokkan peserta jadi daftar
                                 jemput sopir. Diketik ulang dari ingatan, satu huruf
                                 beda sudah cukup membuat pesertanya berdiri sendirian
                                 di kelompok yang tidak ada isinya, dan yang
                                 menemukannya sopir pagi itu di jalan.

                                 Ketikan bebas TIDAK dicabut: private trip & study tour
                                 titiknya memang dirundingkan per rombongan, dan open
                                 trip pun kadang menambah titik dadakan. --}}
                            {{-- Bawaannya mengikuti JENIS, bukan seragam.

                                 Dulu daftarnya selalu jadi bawaan begitu paketnya punya
                                 titik — jadi study tour, yang titiknya hampir selalu
                                 "halaman sekolah", memaksa admin menekan "Titiknya tidak
                                 ada di daftar?" tiap kali mendaftarkan rombongan. Lihat
                                 modeJemput(); pilihan admin tetap menang atas bawaan. --}}
                            @if ($this->modeJemput() === 'daftar')
                                <select wire:model.live="titikJemput" class="dsb-isian">
                                    <option value="" @selected($titikJemput === '')>Belum ditentukan</option>
                                    @foreach ($titikPaket as $titik)
                                        <option value="{{ $titik }}" @selected($titikJemput === $titik)>{{ $titik }}</option>
                                    @endforeach
                                </select>
                                <div class="dsb-label-ket dk-ket">
                                    <span>
                                        <button type="button" wire:click="ketikJemputSendiri" class="dk-tautan">
                                            Titiknya tidak ada di daftar?
                                        </button>
                                    </span>
                                </div>
                            @else
                                <input type="text" wire:model.blur="titikJemput" maxlength="191" value="{{ $titikJemput }}"
                                    @if ($titikPaket !== []) list="dk-titik-jemput" @endif
                                    class="dsb-isian" placeholder="{{ $this->contohJemput() }}">
                                @if ($titikPaket !== [])
                                    <div class="dsb-label-ket dk-ket">
                                        <span>
                                            <button type="button" wire:click="pakaiDaftarJemput" class="dk-tautan">
                                                Kembali ke daftar paket
                                            </button>
                                        </span>
                                    </div>
                                @endif
                            @endif
                        </div>

                        {{-- Dipasang sekali, dipakai isian titik jemput utama
                             maupun seluruh baris peserta: <datalist> dirujuk
                             lewat id dari mana pun di halaman, dan ia sendiri
                             tidak menggambar apa pun. --}}
                        @if ($titikPaket !== [])
                            <datalist id="dk-titik-jemput">
                                @foreach ($titikPaket as $titik)
                                    <option value="{{ $titik }}"></option>
                                @endforeach
                            </datalist>
                        @endif
                    </div>
                </div>
            </div>

            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12 dk-kartu">
                    <div class="dsb-kartu-kepala dk-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0f766e"><span class="dk-nomor">3</span></span>
                            <div>
                                {{-- Judulnya mengikuti jenisnya: private trip & study tour
                                     harganya memang sedang DIRUNDINGKAN sambil menelepon,
                                     sedangkan harga open trip sudah tayang di website dan
                                     sudah dibaca pelanggan. "Rundingan" di atas harga yang
                                     sudah tayang mengundang admin mengubahnya. --}}
                                <h2 class="dsb-kartu-judul">{{ $this->judulHarga() }}</h2>
                                {{-- Keterangannya TIDAK lagi berganti mengikuti sumber angkanya.

                                     Dulu ia berbunyi "Terisi dari RAB-2612-4FXU. Per orang,
                                     bukan per rombongan." — dan pita hijau tepat di bawahnya
                                     membuka dengan kalimat yang sama persis, "Terisi dari
                                     RAB-2612-4FXU". Dua baris sama bersebelahan, terpotret
                                     24 Des 2026 saat pemilik proyek melaporkan "tampilan nya
                                     masih kurang rapi, menarik dan clean".

                                     Yang dicabut yang DI SINI, bukan yang di pita: pitanya
                                     membawa tombol pembuka kuncinya dan peringatan kode unik,
                                     jadi ia harus menyebut sumbernya sendiri. Keterangan ini
                                     tidak membawa apa-apa selain pengulangan.

                                     Yang dijaga ketiga uji yang menuntut "Terisi dari" tetap
                                     terbit — ia memang masih terbit, dari pitanya. --}}
                                <span class="dsb-kartu-sub">Per orang, bukan per rombongan.</span>
                            </div>
                        </div>
                    </div>

                    @php
                        $hargaPublik = $this->hargaPublik();
                        $modalPublik = $this->modalPublik();
                        $angkaOto = $this->angkaOtomatis();
                        $terkunci = $this->angkaTerkunci();
                        $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
                    @endphp

                    <div class="row g-3">
                        {{-- Bilah sumber angka: ketiga kotak di bawah TERISI, dan dari
                             mana terisinya DISEBUT.

                             Dulu bentuknya placeholder abu-abu, dan placeholder bukan
                             nilai — yang terbaca admin adalah tiga kotak KOSONG dengan
                             contoh di dalamnya, dua di antaranya bahkan dikarang
                             ("500.000", "3.000.000"). Kotak kosong lalu diisi angka dari
                             ingatan: open trip yang dijual Rp 785.000 di website masuk
                             dengan harga tahun lalu, tanpa satu pun galat, dan
                             selisihnya ditanggung perusahaan tiap orang.

                             Urutannya memang begini di lapangan: RAB & itinerary disusun
                             DULU, nama paketnya menyusul. Jadi angka yang sah ada di RAB,
                             dan layar ini mengikutinya — bukan memintanya diketik ulang. --}}
                        @if ($angkaOto['sumber'] !== null || $angkaManual)
                            <div class="col-12">
                                {{-- Bentuknya SAMA dengan pita bertint lain di layar ini,
                                     dan itu bukan kerapian belaka.

                                     Bilah ini dulu punya bentuknya sendiri: ikon telanjang di
                                     tepi kalimat, padding 11/13, radius 12, huruf .82rem, dan
                                     tombolnya sendiri (.dk-sumber-tombol). Pita bertint lain —
                                     yang sudah melewati belasan koreksi pemilik proyek — memakai
                                     ikon berpetak bertint, padding 12/14, radius 13, huruf
                                     .85rem, dan .dsb-tombol. Perannya identik: kalimat bertint
                                     yang menerangkan keadaan, dengan satu tindakan di kanannya.

                                     Dua bentuk untuk satu peran membuat yang satu terbaca
                                     sebagai komponen lain yang entah kenapa mirip — sebab yang
                                     persis sama sudah tercatat saat ikon pita diberi petak.
                                     Dilaporkan pemilik proyek 24 Des 2026: "tampilan nya masih
                                     kurang rapi, menarik dan clean", dan ukurannya memang bersih
                                     (sisaLuar 0) — yang kurang keseragamannya, bukan lebarnya. --}}
                                {{-- mb-0: raknya row g-3, dan jarak antar-pitanya datang dari gutter itu.
                                     .dk-kotak membawa margin-bottom: 14px untuk tumpukan di
                                     luar row; dibiarkan di sini ia menumpuk dengan gutter dan
                                     pita di bawahnya jatuh 30px — pita tetangganya sudah
                                     memakai mb-0 dengan sebab yang sama. --}}
                                <div class="dk-kotak {{ $terkunci ? 'is-aman' : 'is-awas' }} is-beraksi mb-0">
                                    <i class="bi bi-{{ $terkunci ? 'lock-fill' : 'pencil-fill' }}"></i>
                                    <span>
                                        @if ($terkunci)
                                            <strong>Terisi dari {{ $this->sumberAngkaLabel() }}</strong>
                                            — yang salah dibetulkan di sana, bukan di sini.
                                        @else
                                            <strong>Diubah manual</strong> — ketiga angka di bawah tidak
                                            lagi mengikuti
                                            {{ $angkaOto['sumber'] !== null ? $this->sumberAngkaLabel() : 'RAB mana pun' }}.
                                        @endif
                                        {{-- Angkanya DIPERIKSA ke sumbernya, bukan dikira:
                                             PembayaranDoku::kodeUnikAcak() mengembalikan
                                             random_int(500, 1500), dan MulaiPembayaranDoku
                                             menjumlahkannya ke pokok — $nominal = $pokok +
                                             $kodeUnik. Jadi "kode unik tiga angka di belakang
                                             nominalnya" salah dua kali: 1.500 empat angka, dan
                                             ia DITAMBAHKAN ke nominalnya, bukan ditempel di
                                             belakangnya. Admin yang membaca kalimat lama lalu
                                             melihat tagihan Rp 2.501.213 akan mengira harganya
                                             yang salah. --}}
                                        Saat membayar nominalnya bertambah
                                        <strong>Rp 500 – Rp 1.500</strong> sebagai penanda, bukan biaya.
                                    </span>

                                    @if ($terkunci)
                                        <button type="button" wire:click="ubahAngkaManual"
                                            class="dsb-tombol is-aman">
                                            <i class="bi bi-pencil"></i>
                                            <span>Ubah manual</span>
                                        </button>
                                    @elseif ($angkaOto['sumber'] !== null)
                                        <button type="button" wire:click="pakaiAngkaOtomatis"
                                            class="dsb-tombol is-awas">
                                            <i class="bi bi-arrow-counterclockwise"></i>
                                            <span>Ikuti {{ $angkaOto['kode'] ?: 'harga paket' }} lagi</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endif

                        {{-- Harga paket BERBEDA dari harga jual di RAB-nya: disebut, tidak
                             dipilih diam-diam.

                             Keduanya seharusnya angka yang sama — satu dibaca pelanggan di
                             website, satu disetujui di RAB. Layar yang memilih sendiri
                             salah satunya membuat kelupaan memperbarui hidup berbulan-bulan
                             tanpa ada yang tahu, dan yang menanggung selisihnya pelanggan
                             atau perusahaan. --}}
                        @if ($this->hargaPaketBedaDariRab())
                            <div class="col-12">
                                <div class="dk-kotak is-awas mb-0">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    <span>
                                        <strong>Harga paket dan harga RAB berbeda.</strong>
                                        Website <strong>{{ $rp($hargaPublik) }}</strong>,
                                        {{ $angkaOto['kode'] ?: 'RAB paket ini' }}
                                        <strong>{{ $rp($angkaOto['harga']) }}</strong>. Kotak di bawah memakai
                                        angka RAB — ubah manual kalau yang benar harga website.
                                    </span>
                                </div>
                            </div>
                        @endif

                        {{-- Isian uang memakai .orcha-rupiah, yang menaruh "Rp" DI DALAM
                             kotaknya — pola yang sudah dipakai seluruh formulir uang di
                             lemon. Kotak "Rp" terpisah bergaya Bootstrap membuat layar
                             ini satu-satunya yang berbeda bentuknya.

                             wire:model.blur, bukan .live: memformat tiap ketukan membuat
                             kursor melompat ke ujung setiap kali pemisah ribuan
                             bertambah, dan yang membetulkan satu digit di tengah angka
                             harus mengetik ulang seluruhnya. --}}
                        <div class="col-12 col-lg-6" data-isian="hargaJual">
                            <label class="dsb-label">Harga per orang</label>
                            <div class="orcha-rupiah">
                                {{-- readonly, BUKAN disabled.

                                     disabled tidak terkirim, tidak bisa disalin, dan
                                     tidak bisa difokus — jadi angka yang terlihat di
                                     layar bukan angka yang sampai ke server, dan admin
                                     yang ingin menyalin harga ke WhatsApp tidak bisa
                                     menyeleksinya. readonly mengunci pengetikan saja. --}}
                                <input type="text" inputmode="numeric" wire:model.blur="hargaJual"
                                    @readonly($terkunci)
                                    value="{{ $hargaJual }}"
                                    @if (! $terkunci && $angkaOto['sumber'] === null) placeholder="Harga rundingannya" @endif
                                    class="dsb-isian @error('hargaJual') is-galat @enderror">
                            </div>
                            {{-- Paket private trip dan study tour sering belum berharga
                                 di sistem karena memang dihitung per rombongan. Tanpa
                                 jalan memasukkannya, pendaftarannya masuk dengan
                                 tagihan nol dan laporan keuntungan ikut salah. --}}
                            {{-- ASAL ANGKANYA tetap disebut; yang pindah cuma tuntunan
                                 untuk kotak yang masih kosong.

                                 Pemilik proyek 23 Des 2026: "untuk pita teks hilang kan
                                 saja supaya clean". Di kotak UANG itu tidak boleh berarti
                                 membisu — jadi tuntunannya pindah ke DALAM kotaknya
                                 (placeholder "Harga rundingannya"), yang tidak menambah
                                 satu piksel pun tinggi dan hilang sendiri begitu diketik.

                                 Asal angka BUKAN teks bantu dan TIDAK ikut dicabut: ia
                                 memberi tahu bahwa yang tertulis di kotak uang ini datang
                                 dari RAB. Tanpa itu, angka terkunci terbaca seperti angka
                                 yang diketik seseorang. Barisnya cuma terbit kalau memang
                                 ada yang disebut — wadah kosong juga cacat di sini. --}}
                            @if ($terkunci || $angkaOto['sumber'] !== null)
                                <div class="dsb-label-ket dk-ket">
                                    <span>
                                        @if ($terkunci)
                                            Dari {{ $this->sumberAngkaLabel() }}.
                                        @else
                                            Diubah manual — {{ $this->sumberAngkaLabel() }} menyebut
                                            {{ $rp($angkaOto['harga']) }}.
                                        @endif
                                    </span>
                                </div>
                            @endif
                            @error('hargaJual')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-lg-6">
                            {{-- Bunyi kurungnya menyebut ARTINYA, bukan cuma bahwa ia
                                 opsional.

                                 RAB memajang "modal per kepala" — modal total dibagi
                                 jumlah peserta, jadi bagian carter bus ikut di dalamnya.
                                 Kotak ini meminta yang lain: hanya biaya yang bertambah
                                 tiap kepala. Pada RAB-2612-3Z9P keduanya Rp 541.250 dan
                                 Rp 80.000, dan admin yang melihat dua angka bernama sama
                                 menyimpulkan salah satu layarnya rusak. --}}
                            {{-- Artinya pindah ke DALAM kotaknya. "Yang bertambah tiap
                                 peserta: tiket, makan, kamar" dulu satu baris abu-abu di
                                 bawah medan; sekarang contoh di dalam kotaknya. Arti itu
                                 tidak boleh hilang — RAB memajang "modal per kepala" yang
                                 SUDAH termasuk bagian carter bus, kotak ini meminta yang
                                 lain, dan dua angka bernama sama membuat admin menyimpulkan
                                 salah satu layarnya rusak. --}}
                            <label class="dsb-label">Modal per orang</label>
                            <div class="orcha-rupiah">
                                <input type="text" inputmode="numeric" wire:model.blur="hargaModal"
                                    @readonly($terkunci)
                                    value="{{ $hargaModal }}"
                                    @unless ($terkunci) placeholder="Tiket, makan, kamar" @endunless
                                    class="dsb-isian @error('hargaModal') is-galat @enderror">
                            </div>
                            @if ($terkunci || $angkaOto['sumber'] !== null)
                                <div class="dsb-label-ket dk-ket">
                                    <span>
                                        @if ($terkunci)
                                            Dari {{ $this->sumberAngkaLabel() }}.
                                        @else
                                            Diubah manual — {{ $this->sumberAngkaLabel() }} menyebut
                                            {{ $rp($angkaOto['modal']) }}.
                                        @endif
                                    </span>
                                </div>
                            @endif
                            @error('hargaModal')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Biaya tetap, satu-satunya angka di layar ini yang PER ROMBONGAN.

                             Punya kolomnya sendiri karena memaksanya masuk ke "modal per
                             orang" menuntut admin membagi sendiri tiap kali. Selama ia
                             ingat, hasilnya benar. Yang benar-benar terjadi adalah ia
                             memakai ulang angka rombongan sebelumnya — dan rombongan
                             bertiga lalu dilaporkan untung besar padahal satu carter
                             busnya saja lebih mahal daripada seluruh omzetnya. --}}
                        <div class="col-12 col-lg-6" data-isian="biayaTetap">
                            <label class="dsb-label">Biaya tetap rombongan</label>
                            <div class="orcha-rupiah">
                                <input type="text" inputmode="numeric" wire:model.blur="biayaTetap"
                                    @readonly($terkunci)
                                    value="{{ $biayaTetap }}"
                                    @unless ($terkunci) placeholder="Bus, guide, tol" @endunless
                                    class="dsb-isian @error('biayaTetap') is-galat @enderror">
                            </div>
                            @if ($terkunci || $angkaOto['sumber'] !== null)
                            <div class="dsb-label-ket dk-ket">
                                <span>
                                    {{-- Kotak KOSONG yang TERKUNCI wajib dijelaskan.

                                         keRupiah() menampilkan nol sebagai kosong — benar
                                         untuk isian opsional yang memang dibiarkan, tetapi di
                                         sini kotaknya terkunci: kosong + tidak bisa diketik
                                         terbaca sebagai layar yang rusak, dan yang
                                         membacanya menekannya berulang kali sebelum
                                         menyerah.

                                         Dan nolnya DUA ARTI. Dari RAB, 0 berarti rombongan
                                         ini memang tidak punya biaya tetap. Dari harga paket,
                                         0 berarti sumbernya tidak punya kolomnya sama sekali
                                         — paket tidak menyimpan biaya tetap, hanya RAB yang
                                         punya. Menyamakan keduanya berarti separuhnya
                                         dibaca salah. --}}
                                    @if ($terkunci && $angkaOto['sumber'] === 'paket')
                                        0 karena harga paket tidak menyimpan biaya tetap — ubah manual
                                        kalau rombongan ini memang menanggungnya.
                                    @elseif ($terkunci && $angkaOto['tetap'] === 0)
                                        {{ $this->sumberAngkaLabel() }} menyebut Rp 0 — rombongan ini tidak
                                        punya biaya tetap.
                                    @elseif ($terkunci)
                                        Dari {{ $this->sumberAngkaLabel() }}.
                                    @else
                                        Diubah manual — {{ $this->sumberAngkaLabel() }} menyebut
                                        {{ $rp($angkaOto['tetap']) }}.
                                    @endif
                                </span>
                            </div>
                            @endif
                            @error('biayaTetap')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Kode rujukan — yang sebelumnya HANYA bisa lewat formulir
                             publik.

                             Rombongan yang dibawa mitra lewat WhatsApp lalu dicatat di
                             layar ini kehilangan dua hal sekaligus: potongan untuk
                             pelanggannya, dan komisi untuk yang membawanya. Keduanya
                             hilang tanpa satu pun galat — dan yang menagih belakangan
                             pemilik kode, dengan perhitungannya sendiri, karena kita
                             tidak punya catatan untuk membandingkannya. --}}
                        <div class="col-12 col-lg-6" data-isian="kodeRujukan">
                            <label class="dsb-label">Kode rujukan</label>
                            <input type="text" wire:model.blur="kodeRujukan" maxlength="32"
                                value="{{ $kodeRujukan }}" style="text-transform: uppercase"
                                class="dsb-isian @error('kodeRujukan') is-galat @enderror"
                                placeholder="BUDI-K7QM">

                            @php $rujukanSah = $perkiraan['rujukan_sah'] ?? null; @endphp

                            @if ($kodeRujukan !== '' && $rujukanSah === true)
                                <div class="dsb-label-ket dk-ket is-bagus">
                                    <i class="bi bi-check-circle-fill"></i>
                                    <span>
                                        Kode {{ $perkiraan['rujukan_kode'] }} — milik
                                        <strong>{{ $perkiraan['rujukan_nama'] }}</strong>.
                                        Pelanggan dapat potongan
                                        Rp {{ number_format((int) ($perkiraan['rujukan_potongan'] ?? 0), 0, ',', '.') }},
                                        komisinya
                                        Rp {{ number_format((int) ($perkiraan['rujukan_imbalan'] ?? 0), 0, ',', '.') }}
                                        (dibayar setelah lunas).
                                    </span>
                                </div>
                            @elseif ($kodeRujukan !== '' && ! empty($perkiraan['rujukan_sebab']))
                                {{-- Sebab penolakannya DISEBUT. Kode yang ditolak tanpa
                                     keterangan membuat admin mengetik ulang tiga kali
                                     lalu menyerah — dan yang menyerah di sini adalah
                                     komisi orang lain. --}}
                                <div class="dsb-galat">{{ $perkiraan['rujukan_sebab'] }}</div>
                            @endif

                            @error('kodeRujukan')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Voucher Find Your Journey.

                             Medan SENDIRI, bukan digabung ke kode rujukan, walaupun
                             keduanya "kode yang memotong harga". Keduanya bisa dipakai
                             BERSAMAAN — mitra yang membawa rombongan dari pameran
                             membawa keduanya — dan satu medan untuk dua kode berarti
                             salah satunya diam-diam hilang.

                             Hurufnya dibesarkan di layar seperti kode rujukan: kodenya
                             dibacakan lewat telepon, dan 'orcha-k7qm' yang diketik kecil
                             terbaca berbeda dari yang difoto peserta. --}}
                        <div class="col-12 col-lg-6" data-isian="voucherFyj">
                            <label class="dsb-label" for="dk-voucher-fyj">Voucher Find Your Journey</label>
                            <input type="text" id="dk-voucher-fyj" wire:model.blur="voucherFyj" maxlength="24"
                                value="{{ $voucherFyj }}" style="text-transform: uppercase"
                                class="dsb-isian @error('voucherFyj') is-galat @enderror"
                                placeholder="ORCHA-K7QM">

                            @php $voucherSah = $perkiraan['voucher_sah'] ?? null; @endphp

                            @if ($voucherFyj !== '' && $voucherSah === true && (int) ($perkiraan['voucher_potongan'] ?? 0) > 0)
                                <div class="dsb-label-ket dk-ket is-bagus">
                                    <i class="bi bi-check-circle-fill"></i>
                                    <span>
                                        Voucher milik <strong>{{ $perkiraan['voucher_nama'] }}</strong>.
                                        Pelanggan dapat potongan
                                        Rp {{ number_format((int) ($perkiraan['voucher_potongan'] ?? 0), 0, ',', '.') }}.
                                    </span>
                                </div>
                            @elseif ($voucherFyj !== '' && $voucherSah === true)
                                {{-- Sah, tapi potongannya NOL. Keadaan yang nyata, bukan
                                     galat: nominalnya sengaja dimulai dari nol sampai
                                     pemilik menetapkannya. Dibiarkan terbaca sebagai
                                     "berhasil", admin menyebutkan potongan yang tidak
                                     pernah dipotong. --}}
                                <div class="dsb-label-ket dk-ket is-awas">
                                    <i class="bi bi-exclamation-circle-fill"></i>
                                    <span>
                                        Kodenya sah dan akan tercatat, tapi nominal potongannya
                                        <strong>belum disetel</strong> — jadi tagihannya tidak berkurang.
                                        Jangan menjanjikan potongan sebelum nominalnya diisi.
                                    </span>
                                </div>
                            @elseif ($voucherFyj !== '' && ! empty($perkiraan['voucher_sebab']))
                                {{-- Sebabnya DISEBUT, sama seperti kode rujukan. Kode yang
                                     ditolak tanpa keterangan membuat admin mengetiknya ulang
                                     tiga kali lalu menyerah — dan yang menyerah di sini
                                     adalah potongan yang sudah dijanjikan di booth. --}}
                                <div class="dsb-galat">{{ $perkiraan['voucher_sebab'] }}</div>
                            @endif

                            @error('voucherFyj')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Akibat dari angka yang barusan diketik, dihitung hidup.

                             Inilah satu-satunya tempat admin bisa melihat bahwa harga
                             yang ia sepakati ternyata merugi — sebelum rombongannya
                             masuk, bukan berbulan-bulan kemudian saat laporan dibuka. --}}
                        @if ($this->modalPerKepala() > 0 && (int) $jumlahPeserta > 0)
                            @php $untung = $this->perkiraanUntung(); @endphp
                            <div class="col-12">
                                <div @class([
                                    'orcha-akibat-modal',
                                    'rugi' => $untung < 0,
                                ])>
                                    <div class="baris">
                                        <span class="lbl">Modal sesungguhnya per kepala</span>
                                        <span class="nil">Rp {{ number_format($this->modalPerKepala(), 0, ',', '.') }}</span>
                                    </div>
                                    <div class="baris">
                                        <span class="lbl">Perkiraan untung rombongan</span>
                                        <span class="nil {{ $untung < 0 ? 'merah' : 'hijau' }}">
                                            Rp {{ number_format($untung, 0, ',', '.') }}
                                        </span>
                                    </div>
                                    @if ($untung < 0)
                                        <p class="peringatan">
                                            Harga ini <strong>merugi</strong>. Biaya tetapnya dibagi
                                            {{ (int) $jumlahPeserta }} orang, jadi rombongan kecil
                                            menanggung jauh lebih berat per kepalanya.
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12 dk-kartu">
                    <div class="dsb-kartu-kepala dk-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #b45309"><span class="dk-nomor">4</span></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Peserta</h2>
                                <span class="dsb-kartu-sub">Namanya boleh menyusul, jumlahnya tidak —
                                angka itulah yang mengalikan harga jadi tagihan.</span>
                            </div>
                        </div>
                    </div>

                    @php
                        /*
                         | Lebar kolomnya IKUT berubah saat pendamping gratis tidak
                         | ditanyakan. Dua isian yang tetap col-lg-4 menyisakan lubang
                         | selebar sepertiga kartu, dan lubang di tengah formulir
                         | terbaca sebagai sesuatu yang belum selesai dimuat — persis
                         | cacat yang dulu melahirkan kotak Total tagihan di sini.
                         */
                        $pendampingDitanya = $this->pendampingDitanya();
                        $kolomPeserta = $pendampingDitanya ? 'col-lg-4' : 'col-lg-6';
                    @endphp

                    <div class="row g-3 mb-3">
                        <div class="col-12 {{ $kolomPeserta }}">
                            <label class="dsb-label" data-isian="jumlahPeserta">Jumlah peserta <span class="dsb-wajib">*</span></label>
                            {{-- value= ditulis meski nilainya sudah diikat wire:model.

                                 Markup dari server TIDAK memuat nilai isian yang
                                 diikat wire:model; yang mengisinya skrip Livewire
                                 setelah halaman hidup. Akibatnya angka yang baru
                                 disetel dari sisi server — di sini oleh tempel() —
                                 tergambar kosong, dan admin mengetiknya ulang.

                                 Pola yang sama sudah dipakai @selected pada pemilih
                                 paket di layar Pendaftaran, dengan alasan yang sama. --}}
                            <input type="number" min="1" max="200" wire:model.live="jumlahPeserta"
                                value="{{ $jumlahPeserta }}"
                                class="dsb-isian @error('jumlahPeserta') is-galat @enderror">
                            @error('jumlahPeserta')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror

                            {{-- Sisa kursi disebut di SINI, bukan cuma di daftar tanggal.

                                 Di pemilih tanggal sisa kursinya sudah tertulis, tetapi
                                 pemilih itu tidak muncul bila paketnya hanya punya satu
                                 rombongan — padahal kuotanya tetap ada. Jadi justru pada
                                 paket satu-rombongan, yang paling sering dipakai study
                                 tour, angka kuotanya tidak pernah terlihat sama sekali.

                                 Dan diperingatkan sebelum dikirim: Orcha memang menolak
                                 rombongan yang melebihi kuota, tetapi penolakan itu tiba
                                 setelah empat puluh nama diketik. --}}
                            @php
                                $sisaKursi = $this->sisaKursi();
                                $kursiKurang = $sisaKursi !== null && $sisaKursi < (int) $jumlahPeserta;
                            @endphp

                            @if ($sisaKursi !== null)
                                @if ($kursiKurang)
                                    <div class="dsb-galat">
                                        Sisa kursinya cuma {{ $sisaKursi }}, sedangkan yang didaftarkan
                                        {{ (int) $jumlahPeserta }} orang. Orcha akan menolaknya —
                                        tambah kuota keberangkatannya dulu, atau kurangi jumlahnya.
                                    </div>
                                @else
                                    <div class="dsb-label-ket dk-ket">
                                        <span>
                                            Sisa kursi keberangkatan ini: <strong>{{ $sisaKursi }}</strong>
                                        </span>
                                    </div>
                                @endif
                            @endif

                            {{-- Pintu ke pendamping gratis untuk jenis yang tidak
                                 menggelarnya. Ditaruh DI SINI, menempel pada angka yang
                                 dikoreksinya: "berapa orang berangkat" dan "berapa yang
                                 tidak ditagih" adalah dua jawaban atas satu pertanyaan
                                 yang sama, dan tautan yang berdiri jauh dari angkanya
                                 tidak akan ditemukan oleh yang sedang mengisinya. --}}
                            @if (! $pendampingDitanya)
                                <div class="dsb-label-ket dk-ket is-aksi">
                                    <i class="bi bi-plus-circle"></i>
                                    <span>
                                        <button type="button" wire:click="bukaPendamping" class="dk-tautan">
                                            Ada peserta yang tidak ditagih?
                                        </button>
                                    </span>
                                </div>
                            @endif
                        </div>

                        {{-- Pendamping gratis: TERGELAR untuk study tour, di balik
                             tautan untuk jenis lain.

                             Di study tour guru pendamping memang selalu ada, jadi
                             pertanyaannya wajar tergelar. Private trip dan open trip
                             tidak dicabut haknya — panitia kantor yang ikut tanpa
                             dibayar itu nyata, dan tanpa pintunya satu-satunya cara
                             menyatakannya adalah MENURUNKAN jumlah peserta, yang
                             membuat orangnya hilang dari kursi bus, manifes, dan
                             riwayat kesehatan sekaligus.

                             Tetap tergelar kalau angkanya sudah terisi: medan
                             tersembunyi yang berisi tetap ikut terkirim, dan "2 orang
                             tidak ditagih" yang tak pernah terlihat adalah tagihan
                             salah tanpa sebab yang bisa ditunjuk. Lihat
                             pendampingDitanya(). --}}
                        @if ($pendampingDitanya)
                        <div class="col-12 col-lg-4">
                            <label class="dsb-label">
                                {{ $this->jenisRombongan() === 'study_tour' ? 'Guru pendamping gratis' : 'Peserta gratis' }}
                            </label>
                            <input type="number" min="0" wire:model.live="pendampingGratis"
                                value="{{ $pendampingGratis }}"
                                class="dsb-isian @error('pendampingGratis') is-galat @enderror">

                            {{-- Terjemahannya ditampilkan hidup, bukan cuma diterangkan sekali.

                                 Dua angka yang berbeda cuma satu kata — "berangkat" dan
                                 "ditagih" — dan tanpa hitungannya terlihat, admin harus
                                 menyimpulkan sendiri bahwa gurunya tetap dapat kursi. --}}
                            @if ((int) $pendampingGratis > 0 && (int) $jumlahPeserta > (int) $pendampingGratis)
                                <div class="dsb-label-ket dk-ket is-bagus">
                                    <i class="bi bi-arrow-return-right"></i>
                                    <span>
                                        {{ $jumlahPeserta }} berangkat, {{ (int) $jumlahPeserta - (int) $pendampingGratis }} ditagih
                                    </span>
                                </div>
                            @endif

                            @error('pendampingGratis')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror

                            {{-- Jalan PULANG dari tautan yang membukanya.

                                 Sebelum ini pintunya satu arah: yang menekan
                                 "Ada peserta yang tidak ditagih?" untuk melihat
                                 isinya terjebak dengan kotak yang tidak ia
                                 butuhkan sampai akhir pengisian, karena
                                 satu-satunya yang menutupnya lagi adalah tombol
                                 yang membuang seluruh isian.

                                 Tombolnya hanya ada saat angkanya NOL, dan itu
                                 syarat bukan kerapian: medan tersembunyi yang
                                 berisi tetap ikut terkirim. Lihat
                                 pendampingBolehDitutup(). --}}
                            @if ($this->pendampingBolehDitutup())
                                <div class="dsb-label-ket dk-ket is-aksi">
                                    <i class="bi bi-dash-circle"></i>
                                    <span>
                                        <button type="button" wire:click="tutupPendamping"
                                            class="dk-tautan">
                                            Sembunyikan lagi
                                        </button>
                                    </span>
                                </div>
                            @endif
                        </div>
                        @endif

                        {{-- Kolom ketiga TIDAK dibiarkan menganga.

                             Dua isian pada baris bertiga menyisakan ruang kosong
                             sepertiga lebar layar, dan ruang kosong di tengah formulir
                             terbaca sebagai sesuatu yang belum selesai dimuat.

                             Yang ditaruh di sini bukan pengisi: total tagihan adalah
                             angka yang admin hitung sendiri dengan kalkulator saat
                             merundingkan harga per orang dengan sekolah — dan
                             menghitungnya sendiri di kepala itulah yang paling sering
                             meleset. --}}
                        <div class="col-12 {{ $kolomPeserta }}">
                            <label class="dsb-label">Total tagihan</label>

                            @php $total = $this->totalTagihan(); @endphp

                            <div class="dsb-isian d-flex align-items-center"
                                style="background:#f8fafc;font-weight:700;{{ $total > 0 ? '' : 'color:#94a3b8;font-weight:400' }}">
                                {{ $total > 0 ? 'Rp '.number_format($total, 0, ',', '.') : 'menunggu harga & jumlah' }}
                            </div>

                            <div class="dsb-label-ket dk-ket">
                                <span>
                                    @if (0 < $total)
                                        {{ $jumlahPeserta }} berangkat ·
                                        {{ max(0, (int) $jumlahPeserta - (int) ($pendampingGratis ?: 0)) }} ditagih
                                        {{-- Dari mana angkanya DISEBUT: tanpa itu, total yang
                                             muncul sendiri terbaca seperti sisa isian
                                             sebelumnya.

                                             Syarat lamanya `hargaJual === ''` — benar selama
                                             kotak harganya memang dibiarkan kosong. Sejak
                                             ketiganya TERISI dari RAB, syarat itu tidak pernah
                                             benar lagi dan barisnya mati diam-diam. --}}
                                        @if ($this->angkaTerkunci())
                                            · dari {{ $this->sumberAngkaLabel() }}
                                        @elseif ($angkaManual)
                                            · angka manual
                                        @endif
                                    @else
                                        Terhitung dari harga per orang dikali yang ditagih.
                                    @endif
                                </span>
                            </div>

                            {{-- Potongan yang dikurangkan Orcha, DISEBUT satu per satu.

                                 Tanpa ini layar menampilkan harga x orang, sementara
                                 yang ditagihkan lebih kecil — dan angka di layar inilah
                                 yang dibacakan admin ke pelanggan di WhatsApp. Yang
                                 harus menjelaskan selisihnya admin yang sama, tanpa
                                 tahu dari mana selisihnya datang. --}}
                            @if ($this->adaPotongan())
                                <div class="dsb-label-ket dk-ket">
                                    <span>
                                        @if (0 < $this->potonganPromo())
                                            <span class="d-block">
                                                <i class="bi bi-gift"></i>
                                                {{ $perkiraan['promo_label'] ?? 'Promo rombongan' }} —
                                                Rp {{ number_format($this->potonganPromo(), 0, ',', '.') }}
                                            </span>
                                        @endif
                                        @if (0 < $this->potonganRujukan())
                                            <span class="d-block">
                                                <i class="bi bi-person-check"></i>
                                                Potongan rujukan —
                                                Rp {{ number_format($this->potonganRujukan(), 0, ',', '.') }}
                                            </span>
                                        @endif
                                        <span class="d-block">sudah ikut dikurangkan dari total di atas.</span>
                                    </span>
                                </div>
                            @endif

                            {{-- DP-nya BERBEDA menurut jenis: study tour 25%, selebihnya
                                 30%. Angkanya tidak dihitung di sini dan tidak disalin —
                                 ia datang dari /pendaftaran/perkiraan, yang membacanya
                                 dari config Orcha yang sama dengan yang nanti benar-benar
                                 menagih. Dua sumber untuk satu angka suatu hari
                                 berselisih, dan yang satu pasti tertinggal.

                                 Disebut di sini karena inilah angka yang dibacakan admin
                                 ke sekolah di telepon. Tanpa itu ia menghitung 30% dari
                                 total di atas dengan kalkulator, lalu menyebut nominal
                                 yang lebih besar daripada yang ditagihkan sistem. --}}
                            @if ($this->dpPersen() !== null && 0 < $this->dpNominal())
                                <div class="dsb-label-ket dk-ket">
                                    <i class="bi bi-wallet2"></i>
                                    <span>
                                        DP {{ $this->dpPersen() }}% —
                                        <strong>Rp {{ number_format($this->dpNominal(), 0, ',', '.') }}</strong>
                                    </span>
                                </div>
                            @endif
                        </div>

                        {{-- Tiga cara mengisi peserta, SATU yang tergelar.

                             Ketiganya dulu tampil sekaligus: kotak tempelan, pengunggah
                             berkas, lalu empat puluh baris ketikan. Kartunya jadi
                             sangat panjang, dan admin baru harus memilih sebelum ia
                             tahu bedanya — yang paling sering dilakukannya menggulir
                             melewati dua yang pertama tanpa pernah mencobanya.

                             Dirender SERVER, bukan disembunyikan dengan CSS: panel
                             yang cuma disembunyikan tetap mengirimkan isinya, dan
                             daftar tempelan yang tertinggal di tab lain ikut terkirim
                             tanpa pernah terlihat. --}}
                        {{-- Yang TERBUKA bawaannya mengikuti jenis rombongan.

                             Study tour terbuka di Tempel: daftar empat puluh siswa
                             datang sebagai satu blok teks dari WhatsApp atau satu kolom
                             dari Excel, tidak pernah diketik satu-satu. Terbuka di
                             Ketik, yang tergelar lebih dulu adalah empat puluh kotak
                             kosong — dan yang membacanya menyimpulkan memang begitu
                             caranya, lalu mengetiknya.

                             $set diganti pilihCara(): tanpa penanda "sudah dipilih
                             sendiri", tabnya akan melompat kembali ke bawaan jenisnya
                             pada penggambaran berikutnya dan membuang teks yang sedang
                             ditempel. --}}
                        @php $caraAktif = $this->caraAktif(); @endphp

                        <div class="col-12">
                            <div class="dk-tab">
                                <button type="button" wire:click="pilihCara('ketik')"
                                    class="{{ $caraAktif === 'ketik' ? 'is-aktif' : '' }}">
                                    <i class="bi bi-pencil"></i> Ketik satu-satu
                                </button>
                                <button type="button" wire:click="pilihCara('tempel')"
                                    class="{{ $caraAktif === 'tempel' ? 'is-aktif' : '' }}">
                                    <i class="bi bi-clipboard"></i> Tempel dari WhatsApp
                                </button>
                                <button type="button" wire:click="pilihCara('berkas')"
                                    class="{{ $caraAktif === 'berkas' ? 'is-aktif' : '' }}">
                                    <i class="bi bi-file-earmark-spreadsheet"></i> Unggah berkas
                                </button>
                            </div>
                        </div>

                        @if ($caraAktif === 'tempel')
                        <div class="col-12">
                            {{-- Tempel daftar dari WhatsApp.

                                 Daftar peserta study tour datang sebagai satu blok
                                 teks — satu nama per baris, kadang bernomor.
                                 Mengetiknya ulang untuk empat puluh siswa adalah
                                 pekerjaan yang membuat layar ini tidak dipakai sama
                                 sekali, dan rombongannya kembali dicatat di kertas. --}}
                            <label class="dsb-label">
                                Tempel daftar peserta
                                <span class="text-muted fw-normal">(satu orang per baris)</span>
                            </label>
                            <textarea rows="3" class="dsb-isian" x-data
                                x-on:change="$wire.tempel($event.target.value); $event.target.value = ''"
                                placeholder="Budi Santoso, Terminal Bungurasih&#10;Sari Dewi, Stasiun Gubeng&#10;Rian Pratama"></textarea>

                            {{-- Titik jemput boleh menyusul di baris yang sama.

                                 Kolom Excel yang disalin datang dipisah tab, daftar
                                 ketikan tangan dipisah koma atau titik koma. Ketiganya
                                 diterima — memaksa admin merapikan dulu berarti
                                 pekerjaan yang sama tetap dikerjakan tangan, hanya
                                 pindah tempat. --}}
                            <div class="dsb-label-ket dk-ket">
                                <span>
                                    Boleh sekalian titik jemputnya: <em>Nama, Titik jemput</em>.
                                    Nomor urut di depan dibuang sendiri.
                                </span>
                            </div>
                        </div>
                        @endif

                        @if ($caraAktif === 'berkas')
                        {{-- Unggah berkas, sejajar dengan kotak tempelan.

                             Daftar study tour biasanya sudah berbentuk berkas sejak
                             awal — dikirim panitia sebagai lampiran, bukan diketik di
                             badan pesan. Menyuruh admin membukanya lalu menyalin
                             isinya ke kotak di atas hanya memindahkan pekerjaan, dan
                             pada empat puluh baris pekerjaan itu cukup melelahkan
                             untuk akhirnya dilewati. --}}
                        <div class="col-12">
                            <label class="dsb-label">
                                Atau unggah berkas
                                <span class="text-muted fw-normal">(Excel / CSV)</span>
                            </label>

                            <input type="file" accept=".xlsx,.xls,.csv,.txt"
                                wire:model="berkasPeserta"
                                class="dsb-isian dk-berkas @error('berkasPeserta') is-galat @enderror">

                            <div wire:loading wire:target="berkasPeserta" class="dsb-label-ket">
                                <span class="dsb-putar is-kecil me-1" aria-hidden="true"></span>Membaca berkas…
                            </div>

                            @error('berkasPeserta')
                                <div class="dsb-galat">{{ $message }}</div>
                            @else
                                <div wire:loading.remove wire:target="berkasPeserta" class="dsb-label-ket">
                                    Kolom pertama nama, kolom kedua titik jemput. Baris judul
                                    seperti "Nama" dilewati sendiri.
                                </div>
                            @enderror
                        </div>
                        @endif
                    </div>

                    @php
                        $pesertaTerisi = collect($peserta)
                            ->filter(fn ($b) => trim((string) ($b['nama'] ?? '')) !== '')
                            ->count();
                    @endphp

                    {{-- Berapa nama yang sudah terisi, disebut angkanya.

                         Baris kosong di layar ini SENGAJA ada — jumlah peserta
                         sering sudah pasti jauh sebelum namanya lengkap, dan
                         rombongan tetap boleh didaftarkan begitu. Tetapi empat
                         puluh kotak yang sebagian kosong tidak bisa dihitung
                         dengan mata; tanpa angka ini admin menutup layar sambil
                         menyangka semuanya sudah terisi. --}}
                    <div class="dk-isi-peserta mb-2">
                        <i class="bi bi-people"></i>
                        {{-- Angkanya saja. Klausa "sisanya boleh menyusul, kursinya
                             sudah dihitung" dicabut 23 Des 2026 ("untuk pita teks hilang
                             kan saja supaya clean") — yang menahan admin menutup layar
                             sambil menyangka semuanya terisi adalah ANGKANYA, bukan
                             kalimat yang menenangkannya. --}}
                        {{ $pesertaTerisi }} dari {{ count($peserta) }} nama terisi
                    </div>

                    @if ($caraAktif === 'ketik')
                    <div class="orcha-baris-peserta mb-2 text-muted small fw-semibold d-none d-md-grid">
                        <div>#</div>
                        <div>Nama peserta</div>
                        <div>Titik jemput</div>
                        <div>Kelamin</div>
                        <div></div>
                    </div>

                    {{-- Garis tipis tiap lima baris.

                         Empat puluh kotak seragam tanpa penanda membuat "nama ke-23"
                         dicari dengan menghitung dari atas — dan hitungan yang meleset
                         satu baris berarti titik jemput yang dipindahkan ke orang
                         lain. --}}
                    @foreach ($peserta as $nomor => $baris)
                        <div class="orcha-baris-peserta mb-2 {{ 0 < $nomor && $nomor % 5 === 0 ? 'is-pemisah' : '' }}"
                            wire:key="peserta-{{ $nomor }}">
                            <div class="text-muted small kolom-nomor">{{ $nomor + 1 }}</div>

                            {{-- value= wajib di sini, bukan hiasan.

                                 Tanpa itu, empat puluh nama yang baru ditempel
                                 tergambar sebagai empat puluh kotak kosong — dan yang
                                 melihatnya menyimpulkan tempelannya gagal, lalu
                                 mengetiknya satu per satu. --}}
                            {{-- Baris pertama MENGIKUTI pemesan; baris 2 ke bawah tidak.

                                 Placeholder-nya yang mengatakan itu, bukan baris
                                 keterangan baru di bawah kartunya — pemilik proyek
                                 23 Des 2026 minta teks bantu hanya di beberapa medan.
                                 Dan ia cuma terlihat selama barisnya memang kosong,
                                 yaitu persis saat keterangannya masih dibutuhkan. --}}
                            <input type="text" maxlength="120"
                                wire:model="peserta.{{ $nomor }}.nama"
                                value="{{ $baris['nama'] ?? '' }}"
                                class="dsb-isian kolom-nama"
                                placeholder="{{ $nomor === 0 && $this->pemesanJadiPesertaPertama() ? 'Sama dengan pemesan' : 'Nama lengkap' }}">

                            {{-- list= menawarkan titik jemput paketnya sambil tetap
                                 menerima ketikan bebas: sebagian peserta open trip
                                 memang minta titik dadakan, dan dropdown yang
                                 menolaknya akan membuat barisnya dikosongkan. --}}
                            <input type="text" maxlength="191"
                                wire:model="peserta.{{ $nomor }}.titik_jemput"
                                value="{{ $baris['titik_jemput'] ?? '' }}"
                                @if ($titikPaket !== []) list="dk-titik-jemput" @endif
                                class="dsb-isian kolom-jemput" placeholder="Titik jemput">

                            {{-- Ejaannya WAJIB sama dengan borang kesehatan
                                 ("Laki-laki"/"Perempuan"): pembagian kamar dan
                                 kursi menyaring tepat pada dua kata itu, dan
                                 "L" atau "Pria" di sini membuat pesertanya
                                 jatuh ke kelompok "belum diketahui" tanpa
                                 galat. --}}
                            <select wire:model="peserta.{{ $nomor }}.jenis_kelamin"
                                class="dsb-isian kolom-kelamin">
                                <option value="" @selected(($baris['jenis_kelamin'] ?? '') === '')>—</option>
                                <option value="Laki-laki" @selected(($baris['jenis_kelamin'] ?? '') === 'Laki-laki')>Laki-laki</option>
                                <option value="Perempuan" @selected(($baris['jenis_kelamin'] ?? '') === 'Perempuan')>Perempuan</option>
                            </select>

                            <button type="button" class="btn btn-sm orcha-aksi orcha-aksi-hapus"
                                wire:click="hapusBaris({{ $nomor }})" title="Hapus baris ini">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    @endforeach

                    <div class="dk-tambah-baris mt-2">
                        <button type="button" wire:click="tambahBaris"
                            class="dsb-tombol is-lembut orcha-btn-kecil">
                            <i class="bi bi-plus-lg"></i> Tambah baris
                        </button>
                    </div>
                    @endif

                    <div class="row g-3 mt-1">
                        <div class="col-12 col-lg-6">
                            <label class="dsb-label">Catatan</label>
                            {{-- Isi textarea ditulis sebagai isi elemen, bukan atribut
                                 value — tetapi alasannya sama dengan isian lain:
                                 markup dari server tidak memuat nilai yang diikat
                                 wire:model. --}}
                            <textarea rows="2" wire:model="catatan" maxlength="2000"
                                class="dsb-isian" placeholder="Kesepakatan harga, permintaan khusus, nomor kontak cadangan...">{{ $catatan }}</textarea>
                        </div>

                        {{-- Catatan yang TIDAK dibaca pelanggan.

                             Alasan nego harga, siapa yang menyetujui diskonnya,
                             "tagihannya atas nama yayasan" — hal yang diketahui saat
                             menelepon dan hilang dalam seminggu. Kolomnya sudah lama
                             ada di Orcha dan bisa disunting di halaman detail, tetapi
                             tidak ada jalan mengisinya SAAT rombongannya dicatat,
                             yaitu satu-satunya saat semuanya masih diingat. --}}
                        <div class="col-12 col-lg-6" data-isian="catatanInternal">
                            {{-- "(opsional — tidak dilihat pelanggan)" dicabut 23 Des 2026.
                                 Kata "internal" di labelnya sendiri yang mengatakannya, dan
                                 contoh di dalam kotaknya — "Harga disetujui siapa, kenapa
                                 dinego" — tidak mungkin terbaca sebagai catatan untuk
                                 pelanggan. --}}
                            <label class="dsb-label">Catatan internal</label>
                            <textarea rows="2" wire:model="catatanInternal" maxlength="2000"
                                class="dsb-isian @error('catatanInternal') is-galat @enderror"
                                placeholder="Harga disetujui siapa, kenapa dinego, hal yang perlu diingat tim...">{{ $catatanInternal }}</textarea>
                            @error('catatanInternal')
                                <div class="dsb-galat">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    {{-- Kembaran: pertanyaan, bukan penolakan.

                         Nomor yang sama di paket dan tanggal yang sama hampir
                         selalu berarti tombolnya tertekan dua kali — tetapi
                         tidak selalu: satu panitia memang kadang mendaftarkan
                         dua bus. Karena itu yang muncul di sini bukan galat
                         yang mesti diakali, melainkan tombol kedua yang
                         menyatakan pilihannya, dan Orcha mencatat pernyataan
                         itu di jejaknya. --}}
                    @if ($kembaran)
                        <div class="dk-kembar mt-4">
                            <i class="bi bi-exclamation-triangle"></i>

                            <div class="dk-kembar-judul">
                                Nomor ini sudah pernah didaftarkan di trip yang sama
                            </div>

                            <p class="dk-kembar-ket">{{ $kembaranPesan }}</p>

                            <div class="dk-kembar-aksi">
                                <button type="button" wire:click="simpan"
                                    wire:loading.attr="disabled" wire:target="simpan"
                                    class="dsb-tombol is-awas">
                                    <i class="bi bi-check2-circle"></i>
                                    Ini rombongan kedua, tetap daftarkan
                                </button>

                                <a href="{{ route('admin.orcha.pendaftaran.detail', $kembaran['id'] ?? '') }}"
                                    wire:navigate class="dsb-tombol is-lembut">
                                    Lihat {{ $kembaran['kode'] ?? 'pendaftaran itu' }}
                                </a>

                                <button type="button" wire:click="lupakanKembaran"
                                    class="dsb-tombol is-lembut">
                                    Batalkan, saya betulkan dulu
                                </button>
                            </div>
                        </div>
                    @endif

                </div>
            </div>

            </div>{{-- /.dk-utama --}}

            {{-- ============ LAJUR KANAN ============

                 Dua kartu, dan keduanya pindahan — bukan tambahan yang dikarang
                 untuk menutup ruang kosong.

                 Yang pertama angka. Sebelum ini satu-satunya tempat total
                 tagihan terbaca adalah bilah bawah, sebagai SATU baris: "Rp
                 12.750.000 · 17 orang ditagih". Angka pembentuknya — harga per
                 orang yang benar-benar dipakai, modal yang sudah menanggung
                 biaya tetap, untung yang tersisa — hanya ada di kepala orang
                 yang mengetiknya, padahal justru itu yang diperiksa sebelum
                 menekan Daftarkan. Harga yang kelebihan satu nol lolos dari
                 satu baris; ia tidak lolos dari untung yang tiba-tiba sepuluh
                 kali lipat.

                 Yang kedua keterangan layar. Ia dulu kartu selebar halaman di
                 PUNCAK: delapan baris prosa yang dibaca sekali lalu dilewati
                 setiap hari sesudahnya, sementara isian pertama terdorong ke
                 bawah lipatan. --}}
            <aside class="dk-rel">
                <div class="dsb-kartu dk-kartu">
                    <div class="dsb-kartu-kepala dk-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-receipt"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Yang akan ditagih</h2>
                                <span class="dsb-kartu-sub">Ikut berubah tiap kali angka di sebelah kiri disentuh.</span>
                            </div>
                        </div>
                    </div>

                    @php
                        $ringTotal = $this->totalTagihan();
                        $ringHarga = $this->hargaDipakai();
                        $ringModal = $this->modalDipakai();
                        $ringKepala = $this->modalPerKepala();
                        $ringUntung = $this->perkiraanUntung();
                        $ringPotong = $this->potonganPromo() + $this->potonganRujukan();
                        $ringDitagih = max(0, (int) $jumlahPeserta - (int) ($pendampingGratis ?: 0));
                        $ringSisa = $this->sisaKursi();
                    @endphp

                    @if (0 < $ringTotal || 0 < $ringHarga)
                        <div class="dk-ring-total">
                            <strong>Rp {{ number_format($ringTotal, 0, ',', '.') }}</strong>
                            <span>
                                total tagihan · {{ $ringDitagih }} orang ditagih
                                @if (0 < (int) ($pendampingGratis ?: 0))
                                    · {{ (int) $pendampingGratis }} pendamping gratis
                                @endif
                            </span>
                        </div>

                        <div class="dk-ring-baris">
                            <span class="k">Harga per orang</span>
                            <span class="n">Rp {{ number_format($ringHarga, 0, ',', '.') }}</span>
                        </div>

                        @if (0 < $ringPotong)
                            <div class="dk-ring-baris">
                                <span class="k">Potongan</span>
                                <span class="n hijau">−Rp {{ number_format($ringPotong, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        <div class="dk-ring-baris">
                            <span class="k">Modal per orang</span>
                            <span class="n">Rp {{ number_format($ringModal, 0, ',', '.') }}</span>
                        </div>

                        {{-- Modal per kepala, bukan cuma modal per orang: biaya
                             tetap rombongan (carter bus, guide, sopir) tidak ikut
                             bertambah tiap peserta, jadi ia tidak pernah muncul di
                             angka per orang — padahal justru ia yang menentukan
                             untung-rugi rombongan kecil. --}}
                        <div class="dk-ring-baris">
                            <span class="k">Modal per kepala <br><small>termasuk biaya tetap</small></span>
                            <span class="n">Rp {{ number_format($ringKepala, 0, ',', '.') }}</span>
                        </div>

                        <div class="dk-ring-baris">
                            <span class="k">Perkiraan untung</span>
                            <span class="n {{ $ringUntung < 0 ? 'merah' : 'hijau' }}">
                                Rp {{ number_format($ringUntung, 0, ',', '.') }}
                            </span>
                        </div>
                    @else
                        <div class="dk-ring-total is-kosong">
                            <strong>Belum ada angka</strong>
                            <span>Pilih paketnya dulu, atau isi harga per orangnya di kartu 3.</span>
                        </div>
                    @endif

                    {{-- Sisa kursi ikut di sini, bukan cuma di pemilih tanggal:
                         jumlah peserta diketik di kartu 4, jauh di bawah tempat
                         tanggalnya dipilih, dan penolakan karena kuota baru
                         terbaca sesudah Daftarkan ditekan. --}}
                    @if ($ringSisa !== null)
                        <div class="dk-ring-baris">
                            <span class="k">Sisa kursi tanggal ini</span>
                            <span class="n {{ $ringSisa < (int) $jumlahPeserta ? 'merah' : '' }}">
                                {{ $ringSisa }} kursi
                            </span>
                        </div>
                    @endif
                </div>

                <div class="dsb-kartu dk-kartu">
                    <div class="dsb-kartu-kepala dk-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-info-circle"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Untuk rombongan yang sudah disepakati</h2>
                            </div>
                        </div>
                    </div>
                    <p class="dk-rel-prosa">
                        Berlaku untuk semua layanan. Private trip dan study tour memang tidak pernah
                        lewat formulir publik — harganya dirundingkan dan pesertanya berubah sampai
                        menit terakhir. Tetapi open trip pun sering dipesan rombongan kecil lewat
                        chat, dan mendaftarkan mereka satu-satu di website hanya memindahkan
                        pekerjaan. Layar ini yang memasukkannya ke sistem, supaya rombongannya punya
                        kode pemesanan, bisa mengisi riwayat kesehatan, masuk manifes tour leader,
                        dan terhitung di laporan keuntungan.
                    </p>
                </div>
            </aside>
            </div>{{-- /.dk-tata --}}

            {{-- Bilah simpan yang MENEMPEL di bawah layar.

                 Tombol Daftarkan dulu hanya ada di dasar halaman. Untuk
                 menekannya sesudah menempel empat puluh nama, admin harus
                 menggulir melewati seluruh daftar yang baru saja ia periksa —
                 dan totalnya tertinggal jauh di atas, di kartu 4, padahal
                 angka itulah yang paling sering dicari.

                 Totalnya ikut di sini supaya keduanya terlihat bersamaan:
                 yang akan ditagih, dan tombol yang menagihkannya. --}}
            <div class="dk-bilah">
                <div class="dk-bilah-angka">
                    @php $totalBilah = $this->totalTagihan(); @endphp

                    @if (0 < $totalBilah)
                        <strong>Rp {{ number_format($totalBilah, 0, ',', '.') }}</strong>
                        <span>
                            total tagihan ·
                            {{ max(0, (int) $jumlahPeserta - (int) ($pendampingGratis ?: 0)) }} orang ditagih
                            @if ($this->adaPotongan())
                                · sudah dipotong
                            @endif
                        </span>
                    @else
                        <strong class="text-muted">Belum ada angka</strong>
                        <span>Pilih paketnya dulu, atau isi harga per orangnya.</span>
                    @endif
                </div>

                <div class="dk-bilah-aksi">
                    <a href="{{ route('admin.orcha.pendaftaran') }}" wire:navigate
                        class="dsb-tombol is-lembut">
                        Batal
                    </a>

                    {{-- Tombol utamanya DISEMBUNYIKAN selama pertanyaan
                         kembaran belum dijawab, dan itu bukan hiasan:
                         penanda paksa dikirim begitu kembaran tercatat,
                         jadi tombol ini — yang tulisannya tidak menyebut
                         apa pun soal rombongan kedua — akan menerobos
                         penjaganya diam-diam. Jawabannya harus lewat
                         tombol yang menyatakan apa yang dipilih. --}}
                    @if (! $kembaran)
                        <button type="button" wire:click="simpan" wire:loading.attr="disabled"
                            wire:target="simpan" class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpan">
                                <i class="bi bi-check2-circle"></i>
                                Daftarkan rombongan
                            </span>
                            <span wire:loading wire:target="simpan">
                                <span class="dsb-putar is-kecil me-2" aria-hidden="true"></span>Menyimpan…
                            </span>
                        </button>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- Perakit emoji + penyalin papan tempel, DIPAKAI BERSAMA dengan empat
         layar Orcha lain. Pesan WhatsApp layar ini memakai penanda [[E:…]],
         dan tanpa partial ini penandanya terkirim apa adanya ke pelanggan. --}}
    @include('livewire.pages.admin.orcha.partials.salin-wa')

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
