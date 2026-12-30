{{--
 | Bahasa rupa blok "Bantu bayar", DIPAKAI DUA LAYAR.
 |
 | Catat Sewa memakainya sesudah pesanan tersimpan; halaman rincian memakainya
 | saat admin menekan "Bantu bayar" berhari-hari kemudian. Dua layar yang
 | menagih hal yang sama dengan bentuk yang berbeda adalah dua layar yang akan
 | menyimpang diam-diam — dan admin yang berpindah di antaranya mengira salah
 | satunya rusak. Alasan itu sudah ditulis di OrchaPenyewaanDetail untuk daftar
 | channel-nya; ia berlaku sama untuk bentuknya.
 |
 | Pembungkusnya .sw-bayar-blok, BUKAN .sw-baru atau .sw-detail: selektor yang
 | menyebut layarnya tidak bisa dipakai layar lain, dan itu yang membuat gaya
 | disalin alih-alih dipakai bersama.
 |
 | Isinya dipindah apa adanya dari sewa-baru.blade.php 22 Des 2026; setiap
 | komentar di bawah lahir dari cacat yang sudah pernah terjadi di sana.
--}}
<style>
        /* Kepala blok: ikon, judul, dan satu baris yang menjelaskan untuk apa
           blok ini ada. Dipakai kedua layar sejak 22 Des 2026 — tanpa kepala,
           dua kartu jalur bayar di halaman rincian muncul begitu saja di
           bawah kotak "Yang ditagih" dan terbaca sebagai bagian dari borang,
           bukan sebagai jawaban atas pertanyaan "bayarnya ke mana". */
        .sw-bayar-blok .sw-bantu-kepala { display: flex; gap: 10px; align-items: flex-start; }
        .sw-bayar-blok .sw-bantu-judul { margin: 0; font-size: .95rem; font-weight: 800; }
        .sw-bayar-blok .sw-bantu-sub { font-size: .8rem; color: var(--dsb-redup); }

        /* Dua jalur berdampingan di meja, bertumpuk di ponsel. Keduanya
           setara — tidak ada yang "benar": yang menanyakan rekening dan yang
           mau membayar saat itu juga sama-sama sering. */
        .sw-bayar-blok .sw-bantu-pil {
            display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px;
        }
        .sw-bayar-blok .sw-bantu-cara {
            flex: 1 1 15rem; min-width: 0;
            display: flex; gap: 10px; align-items: flex-start; text-align: left;
            padding: 12px 14px; border: 1px solid var(--dsb-tepi); border-radius: 12px;
            background: #fff; color: inherit; cursor: pointer;
        }
        .sw-bayar-blok .sw-bantu-cara:hover { border-color: #cbd5e1; }
        .sw-bayar-blok .sw-bantu-cara.is-pilih { border-color: #bae6fd; background: #f0f9ff; }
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
        .sw-bayar-blok .sw-bantu-cara i {
            flex: 0 0 auto; display: flex; align-items: center;
            height: calc(.88rem * 1.5);
            font-size: 1.1rem; color: #0284c7;
        }
        .sw-bayar-blok .sw-bantu-cara b { display: block; font-size: .88rem; line-height: 1.5; }

        .sw-bayar-blok .sw-bantu-cara small { display: block; font-size: .78rem; color: var(--dsb-redup); }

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
        /* Bingkai panelnya DIHAPUS 23 Des 2026, atas usul pemilik proyek:
           "bagaimana kalau di buat card terpisah seperti transfer bank?".

           Bentuknya jadi sama persis dengan jalur transfer — dua kartu
           bersebelahan, bukan satu panel berisi dua kolom. Itu sekaligus
           menyelesaikan keberatan yang menahan perbaikan sebelumnya: kolom
           kanan jalur DOKU tidak bisa diberi kartu selama panel luarnya
           masih berbingkai, karena kartu di dalam kartu membuat keduanya
           berhenti berarti. Yang dibuang bingkai luarnya, bukan kartunya.

           Pembungkusnya TETAP ada dan tetap gridnya: ia yang memegang dua
           kolom, jaraknya, dan baris ketiga untuk panel hasil tautan. */
        .sw-bayar-blok .sw-bantu-panel {
            margin-top: 14px;
            display: grid; gap: 14px; align-items: stretch;
        }
        /* 992px, BUKAN 768px seperti jalur transfer.

           Dua kolomnya sudah dicoba mulai 768: di situ sisa untuk kolom kanan
           tinggal 231px sementara tombol "Buatkan halaman bayarnya" butuh
           244px — terukur meluber 12px melewati tepi dalam panel. Jalur
           transfer tidak kena karena kolom kirinya 19rem dan tombolnya lebih
           pendek; angka yang sama tidak berlaku untuk dua isi yang berbeda.

           Di bawah 992 keduanya bertumpuk selebar panel: kotak pilihan yang
           melebar penuh bukan lubang, sedangkan tombol yang meluber adalah.

           Masih 992 SESUDAH bingkai luarnya dibuang (23 Des 2026), dan itu
           dihitung ulang, bukan dibiarkan: padding 2×14px yang lepas dari
           panel seluruhnya jatuh ke kolom kanan karena kolom kirinya lebar
           tetap, jadi 231 → 259px — lalu kartu kolom kanan mengambil 2×16px
           lagi, menyisakan 227px untuk tombol yang butuh 244px. Paddingnya
           PINDAH, tidak hilang. Menurunkannya ke 768 mengembalikan luberan
           yang sama. */
        @media (min-width: 992px) {
            .sw-bayar-blok .sw-bantu-panel {
                grid-template-columns: minmax(0, 23rem) minmax(0, 1fr); gap: 18px;
            }
        }
        /* Kedua kolom berkartu, dan kartunya SAMA — bentuk yang sama dengan
           kolom kanan jalur transfer: putih, garis rambut, 14px/16px.

           Putih keduanya, bukan satu bertint seperti slip rekening: yang
           bertint di jalur transfer adalah slip yang memuat NOMOR REKENING,
           dan di jalur ini tidak ada angka yang perlu dibacakan. Yang paling
           berat di sini tombol ungunya, dan menambah kotak berwarna di
           sebelahnya cuma membuat keduanya bersaing. */
        .sw-bayar-blok .sw-doku-medan {
            display: grid; gap: 6px; align-content: start; min-width: 0;
            padding: 14px 16px; border: 1px solid var(--dsb-tepi);
            border-radius: 14px; background: #fff;
        }
        /* Kolom kanan jalur DOKU: kalimat di atas, tombol menempel dasar.

           Cacat yang sama dengan jalur transfer, dan dilaporkan sehari
           sesudahnya (23 Des 2026): tombol ungu berakhir di tengah panel
           dengan sisa baris menganggur di kanannya — terukur ±600px pada
           1280 — sementara kolom kirinya berhenti di tempat lain lagi, jadi
           dasar keduanya tidak pernah bertemu.

           BEDA dari jalur transfer: di sini TIDAK ada kartu baru untuk kolom
           kanannya. Panel luarnya sudah berbingkai, dan kartu di dalam kartu
           membuat keduanya berhenti berarti. Jalur transfer boleh karena di
           sana memang tidak ada panel luar — slipnya berdiri sendiri.

           Kolom KIRI tetap align-content:start, bukan space-between:
           keterangan "Tanyakan dulu, lalu pilih" milik kotak pilih tepat di
           atasnya, dan mendorongnya ke dasar panel memutus hubungan itu
           demi meratakan sesuatu yang tidak perlu rata. */
        .sw-bayar-blok .sw-doku-samping {
            display: grid; gap: 12px; align-content: space-between; min-width: 0;
            padding: 14px 16px; border: 1px solid var(--dsb-tepi);
            border-radius: 14px; background: #fff;
        }
        .sw-bayar-blok .sw-doku-samping .sw-bantu-ket { margin: 0; }
        .sw-bayar-blok .sw-doku-samping .sw-bantu-aksi { margin: 0; }

        /* Tombolnya selebar kolomnya — sama alasannya dengan jalur transfer,
           dan dilingkupi .sw-doku-samping karena alasan yang sama pula:
           .sw-bantu-aksi memuat DUA tombol di tempat lain. */
        .sw-bayar-blok .sw-doku-samping .sw-bantu-aksi { display: grid; }
        .sw-bayar-blok .sw-doku-samping .sw-bantu-aksi .dsb-tombol {
            width: 100%; justify-content: center;
        }
        .sw-bayar-blok .sw-bantu-ket { margin: 12px 0 0; font-size: .8rem; color: var(--dsb-redup); }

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
        .sw-bayar-blok .sw-transfer {
            margin-top: 14px; display: grid; gap: 14px; align-items: stretch;
        }
        /* 20rem, bukan 19rem — dan angkanya DIUKUR, bukan dipilih.

           Pada 19rem barisnya 270px sementara nomor + tombol Salin butuh 277px:
           kurang 7px, jadi tombolnya membungkus ke baris sendiri dan menempel
           kanan (margin-left:auto), terbaca sebagai tombol yang terlempar.
           Satu rem menambah 16px — selisih 9px, bukan 1px, jadi ia tidak
           kembali membungkus begitu nomor rekeningnya berganti jadi lebih
           panjang satu digit. Kolom kanannya ikut diukur: tombol WhatsApp-nya
           tetap tidak meluber di 768px. */
        @media (min-width: 768px) {
            .sw-bayar-blok .sw-transfer {
                grid-template-columns: minmax(0, 20rem) minmax(0, 1fr); gap: 18px;
            }
        }

        .sw-bayar-blok .sw-rek {
            display: grid; gap: 8px; margin: 0;
            padding: 14px 16px; border-radius: 14px;
            border: 1px solid #bae6fd; background: #f0f9ff;
        }
        .sw-bayar-blok .sw-rek-bank {
            display: flex; align-items: center; gap: 8px;
            font-size: .78rem; font-weight: 800; color: #075985;
            text-transform: uppercase; letter-spacing: .05em;
        }
        .sw-bayar-blok .sw-rek-bank i {
            flex: 0 0 auto; display: flex; align-items: center;
            height: calc(.78rem * 1.5); font-size: .95rem;
        }

        /* Nomor rekening: baris sendiri, berjarak huruf, dan BESAR.

           Ia dibacakan digit per digit sementara lawan bicara mengetiknya di
           aplikasi bank. Nomor seukuran teks biasa membuat 0 dan 8 bertukar
           di layar yang dipegang miring, dan yang menanggung akibatnya bukan
           yang membacakan. */
        .sw-bayar-blok .sw-rek-nomor-baris {
            display: flex; flex-wrap: wrap; align-items: center; gap: 8px;
        }
        .sw-bayar-blok .sw-rek-nomor {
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
            .sw-bayar-blok .sw-rek-nomor { font-size: 1.05rem; letter-spacing: .04em; }
        }
        .sw-bayar-blok .sw-rek-nama { font-size: .8rem; color: #0c4a6e; }
        .sw-bayar-blok .sw-rek-nama b { display: block; font-size: .88rem; font-weight: 800; }

        /* margin-left:auto — tombolnya menempel tepi kanan slip, jadi tidak ada
           sisa putih menganggur di antara nomor dan tepi kartu. */
        .sw-bayar-blok .sw-salin {
            display: inline-flex; align-items: center; gap: 6px; margin-left: auto;
            padding: 4px 10px; border: 1px solid #bae6fd; border-radius: 8px;
            background: #fff; font-size: .76rem; color: #075985; cursor: pointer;
        }
        .sw-bayar-blok .sw-salin:hover { border-color: #7dd3fc; color: #0c4a6e; }

        /* Lebar tombol Salin TIDAK berubah saat labelnya berubah.

           "Salin" jadi "Tersalin" menambah tiga huruf, dan di kolom selebar
           19rem tiga huruf itu cukup untuk melewati batas: .sw-rek-nomor-baris
           membungkus, tombolnya turun ke baris berikutnya, dan yang baru saja
           menekannya membaca itu sebagai layar yang rusak — tepat pada detik
           ia sedang membacakan nomor rekening lewat telepon. Dilaporkan
           pemilik proyek 22 Des 2026.

           Yang menahannya kata terpanjang yang IKUT DIRENDER tapi tak
           terlihat, menumpuk di petak yang sama. Lebarnya jadi lebar kata
           terpanjang, diukur peramban — bukan min-width yang ditebak, yang
           pasti basi begitu font atau kata gantinya berubah, dan basinya tidak
           kelihatan sampai ada yang menekan tombolnya lagi. */
        .sw-bayar-blok .sw-salin { white-space: nowrap; }
        .sw-bayar-blok .sw-salin-kata { display: grid; }
        .sw-bayar-blok .sw-salin-kata > * { grid-area: 1 / 1; }
        .sw-bayar-blok .sw-salin-ukur { visibility: hidden; }

        /* Kolom kanan jalur transfer: PUNYA PERMUKAAN, dan setinggi slipnya.

           Bentuk sebelumnya kalimat telanjang di atas latar halaman dengan
           tombol WhatsApp menggantung di bawahnya — dan karena gridnya
           align-items:start, kolomnya berhenti setinggi isinya sementara slip
           di sebelahnya menerus ke bawah. Hasilnya dua lubang sekaligus: satu
           di bawah tombol sampai sejajar dasar slip, satu lagi di kanan
           tombol sampai tepi panel. Dilaporkan pemilik proyek 23 Des 2026.

           Tiga hal yang memperbaikinya, dan ketiganya perlu:

             stretch   — kolomnya setinggi baris, bukan setinggi isinya;
             kartu     — ruang sisanya jadi BAGIAN DALAM sebuah bentuk, bukan
                         petak kosong di sebelah kartu lain. Garis rambut dan
                         latar putih, supaya slip biru di kirinya tetap yang
                         pertama dibaca — ia yang memuat nomor rekening;
             space-between — kalimatnya di atas, tombolnya menempel dasar,
                         sejajar dasar slip. Jaraknya jadi jarak antar dua
                         hal, bukan sisa di ujung.

           Dua bingkai BERSEBELAHAN, bukan bersarang: catatan di atas yang
           menolak bingkai panel menolak bingkai yang MEMBUNGKUS slip, dan itu
           tetap tidak ada. */
        .sw-bayar-blok .sw-transfer-samping {
            display: grid; gap: 12px; align-content: space-between;
            padding: 14px 16px; border: 1px solid var(--dsb-tepi);
            border-radius: 14px; background: #fff;
        }
        .sw-bayar-blok .sw-transfer-samping .sw-bantu-ket { margin: 0; }
        .sw-bayar-blok .sw-transfer-samping .sw-bantu-aksi { margin: 0; }

        /* Tombolnya selebar kolomnya. Satu tombol di baris flex berarti sisa
           baris menganggur di kanannya — di 1280 terukur ratusan piksel, dan
           itu lubang yang sama yang baru saja ditutup di bawah tombol.
           Dilingkupi .sw-transfer-samping: wadah .sw-bantu-aksi yang sama
           memuat DUA tombol di tempat lain, dan di situ melebarkan keduanya
           akan membuat dua tindakan berbeda terlihat sama penting. */
        .sw-bayar-blok .sw-transfer-samping .sw-bantu-aksi { display: grid; }
        .sw-bayar-blok .sw-transfer-samping .sw-bantu-aksi .dsb-tombol {
            width: 100%; justify-content: center;
        }

        .sw-bayar-blok .sw-bantu-aksi {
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
        .sw-bayar-blok .sw-lipat { display: contents; }

        /* ===== Panel hasil: tautan bayar yang sudah jadi =====

           Diminta pemilik proyek 22 Des 2026: "perbaiki tampilannya supaya
           rapi, menarik, dan clean. pastikan tidak ada space kosong".

           Bentuk sebelumnya empat baris bertumpuk dengan tepi kanan
           compang-camping: petak kode uniknya berhenti jauh dari tepi panel,
           kalimatnya berhenti di tempat lain lagi, dan sisanya putih. Yang
           mengisi ruang itu bukan melebarkan kotaknya melainkan MEMBAGINYA
           jadi fakta berlabel — auto-fit membuat dua petak atau tiga sama-sama
           memenuhi barisnya, jadi tidak ada kolom yang menganggur berapa pun
           isinya.

           Disaring NAMANYA SENDIRI, bukan pembungkus salah satu layar. Blok
           hasil di halaman Bantu bayar berdiri di luar .sw-bayar-blok, dan
           rule yang bersandar padanya berlaku di satu layar lalu diam-diam
           tidak berlaku di layar lain — sudah terjadi sekali, terukur sebagai
           tumpangTindih=1 di 768 dan 1280.

           grid-column: 1 / -1 — di Catat Sewa induknya kisi dua kolom. Pada
           induk satu kolom "1 / -1" tetap berarti kolom itu, jadi aman di
           halaman Bantu bayar yang induknya blok biasa. */
        .sw-hasil-tautan {
            grid-column: 1 / -1;
            display: grid; gap: 10px;
            padding: 12px 14px; border-radius: 14px;
            background: #f0fdf4; border: 1px solid #bbf7d0;
        }
        .sw-hasil-kepala { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .sw-hasil-untuk { font-size: .8rem; color: #2f7152; }

        .sw-hasil-rak {
            display: grid; gap: 8px;
            grid-template-columns: repeat(auto-fit, minmax(min(190px, 100%), 1fr));
        }
        .sw-hasil-rak .petak {
            display: flex; flex-direction: column; gap: 1px; min-width: 0;
            padding: 8px 11px; border: 1px solid #d9eee4; border-radius: 11px; background: #fff;
        }
        .sw-hasil-rak .lbl {
            font-size: .62rem; letter-spacing: .05em; text-transform: uppercase;
            font-weight: 700; color: #2f7152;
        }
        .sw-hasil-rak .nilai {
            font-size: .9rem; font-weight: 800; color: var(--dsb-tinta);
            font-variant-numeric: tabular-nums; overflow-wrap: anywhere;
        }
        .sw-hasil-rak .ket { font-size: .66rem; color: #5f7c6e; }
        .sw-hasil-rak .is-utama .nilai { color: #14683f; }

        /* Tautannya dan kedua tombolnya DI DALAM satu bilah putih. Tautannya
           cuma mengisi separuh bilah; tombol yang mengantar alamat yang sama
           persis itulah isi yang paling pantas menempati sisanya.

           flex: 1 1 12rem + min-width: 0 pada <code> — ia yang mengalah lebih
           dulu, tombolnya tidak pernah ikut menyusut di bawah target sentuh. */
        .sw-hasil-bilah {
            display: flex; align-items: center; gap: 9px;
            padding: 7px 7px 7px 13px; border-radius: 11px;
            background: #fff; border: 1px solid #d9eee4;
        }
        .sw-hasil-bilah code {
            flex: 1 1 12rem; min-width: 0; overflow-wrap: anywhere;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: .8rem; line-height: 1.55; color: #0f172a;
        }
        .sw-hasil-bilah .dsb-tombol { flex: 0 0 auto; }

        /* Di bawah 768 bilahnya menumpuk. Dibiarkan sebaris, tautan 97 huruf
           menyisakan ±90px untuk dua tombol dan keduanya turun di bawah
           target sentuh 44px — atau, kalau dilarang menyusut, tombol
           keduanya TERPOTONG tepi panel. Yang kedua sudah terjadi dan tidak
           tertangkap satu pun dari tujuh angka: lebar dokumennya tidak ikut
           melebar dan tidak ada teks yang bertindihan. */
        @media (max-width: 767.98px) {
            .sw-hasil-bilah { flex-direction: column; align-items: stretch; padding: 10px 11px; }
            .sw-hasil-bilah .dsb-tombol { justify-content: center; }

            /* flex: 0 0 auto WAJIB menyertai pembalikan arahnya.

               flex-basis bekerja pada SUMBU UTAMA, dan sumbu utama kolom
               adalah TINGGI: 12rem yang di meja berarti "lebar awal tautan"
               berubah jadi "tinggi awal tautan" begitu bilahnya menumpuk.
               Terpotret 22 Des 2026 sebagai lubang putih ±190px di antara
               tautan dan tombol Salin — persis ruang kosong yang diminta
               hilang. Tidak satu pun dari tujuh angka menangkapnya: kotaknya
               memang berisi teks, jadi ia tidak terhitung wadah kosong. */
            .sw-hasil-bilah code { flex: 0 0 auto; }
        }

        /* Penahan lebar tombol Salin, salinan kedua DENGAN SENGAJA: yang di
           atas disaring .sw-bayar-blok untuk slip rekening, dan panel hasil
           tidak selalu ada di dalamnya. Nilainya harus sama persis —
           keterangan lengkap kenapa ia ada di catatan .sw-salin-kata. */
        .sw-hasil-tautan .sw-salin-kata { display: grid; }
        .sw-hasil-tautan .sw-salin-kata > * { grid-area: 1 / 1; }
        .sw-hasil-tautan .sw-salin-ukur { visibility: hidden; }

        /* ===== Yang ditagih: pemilih + angkanya, sebaris di meja =====

           Angkanya dipasang BERSAMA pemilihnya, bukan di bawahnya. Admin
           sedang membacakannya lewat telepon sambil mengubah pilihan, dan
           angka yang pindah tempat tiap kali pilihannya berubah membuatnya
           berhenti di tengah kalimat untuk mencarinya lagi. */
        .sw-bayar-blok .sw-ditagih {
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
            .sw-bayar-blok .sw-ditagih { grid-template-columns: minmax(0, 1fr) 17rem; }
        }
        .sw-bayar-blok .sw-ditagih-medan {
            display: flex; flex-direction: column; gap: 7px; min-width: 0;
        }
        /*
         | ===== Pilihan "Yang ditagih": pil berderet, bukan kotak pilih =====
         |
         | Keluhan 23 Des 2026: "pastikan tidak ada space kosong". Kotak
         | pilihnya selebar 750px di meja sementara isinya dua puluh huruf.
         | Mengecilkan kotaknya TIDAK menutup lubangnya, cuma memindahkannya
         | ke kanan — kartu "Nominalnya" lebarnya dipatok dan tidak boleh
         | ikut melar (alasannya di catatan grid di atas). Yang menutupnya:
         | mengisi lebar itu dengan keempat pilihannya sekaligus.
         |
         | Pilnya MELAR setinggi barisnya (flex: 1 pada wadah + stretch),
         | supaya dasarnya bertemu dasar kartu nominal di sebelahnya. Tanpa
         | itu ada sisa 6–30px di bawah deretan pil, berubah-ubah mengikuti
         | isi kartu kanan — persis lubang yang sedang ditutup.
         */
        .sw-bayar-blok .sw-ditagih-medan .sw-jenis {
            flex: 1 1 auto; display: grid; gap: 8px;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        /*
         | Pil terakhir mengisi barisnya kalau jumlahnya GANJIL.
         |
         | Jumlahnya tidak tetap: "Cicilan" cuma ada kalau Orcha mengizinkan,
         | jadi barisnya berisi empat pil atau tiga. Tanpa aturan ini yang
         | tiga meninggalkan satu sel kosong di kanan bawah — terpotret di
         | 768 pada halaman Bantu bayar, dan itu lubang yang persis sama
         | dengan yang sedang ditutup, cuma pindah tempat.
         |
         | Tujuh angka TIDAK menangkapnya: sel yang tidak pernah ada
         | elemennya bukan wadah kosong, ia cuma ruang grid.
         */
        .sw-bayar-blok .sw-jenis-pil:last-child:nth-child(odd) {
            grid-column: 1 / -1;
        }
        /*
         | Sebaris penuh baru di ≥768, dua-dua di bawahnya.
         |
         | Empat pil dibagi 390px menyisakan ±90px masing-masing, dan
         | keterangan seperti "angkanya saya sebutkan" pecah empat baris di
         | lebar itu — pil yang isinya tidak terbaca sama saja tidak ada.
         */
        /*
         | Sebaris penuh baru di >=1100px: flex nowrap, lebar MENURUT ISI.
         |
         | Dua bentuk lain sudah dicoba dan dipotret, dan keduanya membuat
         | lubang baru di tempat yang berbeda:
         |
         | 1. Empat kolom grid sama lebar (127px): pil uang muka —
         |    satu-satunya yang memuat angka — pecah EMPAT baris sementara
         |    tetangganya memakai dua. Pilnya sama lebar, isinya tidak.
         | 2. flex-wrap: pil keempat turun sendirian dan flex-grow
         |    melebarkannya jadi 530px. Satu pil selebar barisnya terbaca
         |    sebagai tombol raksasa, bukan pilihan keempat dari empat.
         |
         | nowrap + flex: 1 1 auto membagi lebarnya menurut isi dan menyusut
         | bersama-sama kalau kurang, jadi keempatnya tetap sebaris dan
         | barisnya tetap penuh.
         |
         | 1100, bukan 768: di 768 kolom kirinya tinggal +-410px, dan empat
         | pil di situ masing-masing 95px — "angkanya saya sebutkan" pecah
         | empat baris lagi. Di bawah ambang itu dua-dua, yang di 410px
         | memberi tiap pil 200px.
         */
        @media (min-width: 1100px) {
            .sw-bayar-blok .sw-ditagih-medan .sw-jenis {
                display: flex; flex-wrap: nowrap;
            }
            .sw-bayar-blok .sw-jenis-pil { flex: 1 1 auto; }
        }
        .sw-bayar-blok .sw-jenis-pil {
            display: flex; flex-direction: column; justify-content: center; gap: 2px;
            min-width: 0; padding: 9px 12px; text-align: left;
            border: 1px solid var(--dsb-tepi); border-radius: 12px;
            background: #fff; cursor: pointer;
            transition: border-color .15s ease, background .15s ease;
        }
        .sw-bayar-blok .sw-jenis-pil b {
            font-size: .86rem; font-weight: 700; color: var(--dsb-tinta);
            line-height: 1.25;
        }
        /* tabular-nums: keterangan dp memuat angka, dan digit yang lebarnya
           berbeda membuat deretan pil bergoyang saat pilihannya diganti. */
        .sw-bayar-blok .sw-jenis-pil small {
            font-size: .74rem; color: var(--dsb-redup); line-height: 1.3;
            font-variant-numeric: tabular-nums;
        }
        .sw-bayar-blok .sw-jenis-pil:hover { border-color: #7dd3fc; }
        /*
         | Yang terpilih ditandai GARIS TEBAL + latar, bukan latar saja.
         |
         | Latar biru muda sendirian cuma 1,2:1 terhadap putih di sebelahnya;
         | di layar warung yang dipakai sambil berdiri, pil aktifnya tidak
         | kelihatan. Garisnya yang membawa tandanya, latarnya menegaskan.
         */
        .sw-bayar-blok .sw-jenis-pil.is-pilih {
            border-color: #0284c7; background: #f0f9ff;
            box-shadow: inset 0 0 0 1px #0284c7;
        }
        .sw-bayar-blok .sw-jenis-pil.is-pilih b { color: #075985; }
        .sw-bayar-blok .sw-jenis-pil.is-pilih small { color: #0c4a6e; }
        .sw-bayar-blok .sw-ditagih-angka {
            display: flex; flex-direction: column; justify-content: center; gap: 5px;
            padding: 12px 16px; border-radius: 12px;
            border: 1px solid #bae6fd; background: #f0f9ff; min-width: 0;
        }
        .sw-bayar-blok .sw-ditagih-label {
            display: flex; align-items: center; gap: 4px;
            font-size: .72rem; font-weight: 800;
            letter-spacing: .05em; text-transform: uppercase; color: #075985;
        }
        /* tabular-nums: angkanya berubah tiap pilihan diganti, dan digit
           yang lebarnya berbeda membuat seluruh kotak bergoyang. */
        .sw-bayar-blok .sw-ditagih-angka b {
            font-size: 1.05rem; font-weight: 800; font-variant-numeric: tabular-nums;
            line-height: 1.25;
        }
        .sw-bayar-blok .sw-ditagih-angka small { font-size: .76rem; color: #0c4a6e; }
        .sw-bayar-blok .sw-ditagih-angka .orcha-rupiah { margin-top: 1px; }
        .sw-bayar-blok .sw-ditagih-angka .dsb-isian { min-height: 38px; background: #fff; }
        /*
         | Keterangan mengambil SELURUH lebar, di bawah kedua kolom.
         |
         | Sebelumnya ia tinggal di dalam kolom kiri, sehingga kolom itu lebih
         | tinggi daripada tetangganya dan kartu nominal tidak pernah bisa
         | sejajar dengan kotak pilihnya. Di bawah keduanya, tinggi kedua
         | kolom sama dan kalimatnya punya lebar penuh untuk dibaca.
         */
        .sw-bayar-blok .sw-ditagih-ket {
            grid-column: 1 / -1; margin: 0;
            font-size: .8rem; line-height: 1.5; color: var(--dsb-redup);
        }
        .sw-bayar-blok .sw-ditagih-ket + .sw-ditagih-ket { margin-top: -6px; }

        /* ===== Rencana cicilan =====

           TANPA awalan layar, dan itu yang penting: markupnya sama persis di
           Catat Sewa dan di Bantu bayar. Selama aturannya bersarang di
           .sw-baru, panel yang sama tergambar di Bantu bayar sebagai daftar
           bernomor telanjang — tanpa kartu, tanpa garis, nomor "1. 2. 3."
           yang justru dihindari di sini. Tujuh angka melaporkannya BERSIH,
           karena elemen tanpa gaya tidak menumpuk dan tidak melebar; yang
           menemukannya PNG-nya.

           Pilihannya GRID yang mengisi lebar, bukan flex-wrap. Dengan
           flex-wrap kartunya selebar isinya, dan sejak teksnya berubah jadi
           "Rp 1.750.000 tiap kali" ia tidak muat dua di 390px — jadi
           menumpuk satu-satu dengan sepertiga baris menganga di kanannya.
           Persis "space kosong" yang berkali-kali diminta hilang. */
        .sw-cicilan {
            margin-top: 14px; padding: 14px; border-radius: 12px;
            border: 1px solid var(--dsb-tepi); background: #fbfdff;
        }
        .sw-cicilan-kepala { display: grid; gap: 2px; font-size: .84rem; }
        .sw-cicilan-kepala span { font-size: .8rem; color: var(--dsb-redup); }
        .sw-cicilan-pilih {
            display: grid; gap: 8px; margin-top: 12px;
            grid-template-columns: repeat(auto-fit, minmax(min(150px, 100%), 1fr));
        }
        .sw-cicilan-opsi {
            display: grid; gap: 2px; padding: 8px 14px; cursor: pointer;
            border: 1px solid var(--dsb-tepi); border-radius: 10px; background: #fff;
            color: inherit; text-align: left;
        }
        .sw-cicilan-opsi:hover { border-color: #cbd5e1; }
        .sw-cicilan-opsi.is-pilih { border-color: #bae6fd; background: #f0f9ff; }
        .sw-cicilan-opsi b { font-size: .95rem; font-weight: 800; }
        .sw-cicilan-opsi small { font-size: .74rem; color: var(--dsb-redup); }

        /* Jadwalnya daftar bernomor, dan nomornya DISEMBUNYIKAN: tiap baris
           sudah menyebut namanya sendiri ("Uang muka", "Cicilan ke-2"), dan
           nomor di depannya membuat "1. Uang muka" terbaca seperti cicilan
           pertama dari sekian — padahal uang muka bukan cicilan. */
        .sw-cicilan-jadwal {
            list-style: none; margin: 12px 0 0; padding: 0;
            display: grid; gap: 6px;
        }
        .sw-cicilan-jadwal li {
            display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 10px;
            padding: 8px 12px; border-radius: 10px; background: #fff;
            border: 1px solid var(--dsb-tepi); font-size: .82rem;
        }
        .sw-cicilan-jadwal li span { flex: 1 1 8rem; min-width: 0; }
        .sw-cicilan-jadwal li b {
            font-weight: 800; font-variant-numeric: tabular-nums;
        }
        .sw-cicilan-jadwal li small {
            flex: 0 0 auto; font-size: .76rem; color: var(--dsb-redup);
        }
        /* Baris aksinya berjarak dari apa pun yang ada di atasnya.

           Dilaporkan pemilik proyek 24 Des 2026: "berikan jarak antara card
           dengan button nya". Wadah ini tidak punya satu pun aturan jarak,
           jadi tombolnya menempel pada deret kartu pilihan termin di atasnya —
           dan karena tombolnya selebar panel sementara kartunya berderet,
           keduanya terbaca seperti SATU blok bersambung: baris kelima dari
           deret kartu, bukan tindakan yang menutup blok.

           12px, angka yang sama dengan jarak .sw-cicilan-pilih dan
           .sw-cicilan-jadwal dari apa pun di atasnya. Irama satu blok tidak
           boleh ditentukan oleh anak mana yang kebetulan sedang tergambar:
           tanpa jadwal yang terbuka, tombolnya mengikuti deret kartu; dengan
           jadwal, ia mengikuti baris jadwal terakhir — jaraknya harus sama. */
        .sw-cicilan-aksi { margin-top: 12px; }

        /* Tombol "Buat rencananya" SELEBAR baris aksinya.

           Sebelum ini ia berdiri sendiri di baris terakhir, selebar isinya,
           dengan empat perlima baris menganga di kanannya — dilaporkan
           pemilik proyek 23 Des 2026: "samping button buat rencana masih ada
           space kosong". Ketujuh angka tidak menyentuhnya: wadah yang isinya
           satu tombol bukan wadah kosong.

           Melebarkannya, bukan memindahkannya ke sebelah judul: ia tindakan
           TERAKHIR blok ini, dan admin menekannya sesudah membaca jadwal yang
           terbit di atasnya. Tombol di kepala seksi memaksa mata naik lagi
           melewati lima baris jadwal — jauh lebih mahal daripada ruang kosong.

           Yang DITULIS kelasnya sendiri, bukan wadahnya — lihat aturan
           "Batalkan rencananya" di bawah, yang memakai wadah yang sama. */
        .sw-cicilan-buat { width: 100%; justify-content: center; }

        /* Jarak antar-kartu di halaman Bantu Bayar — dan kenapa ia di sini.

           Kedua halaman Bantu Bayar menaruh kartu pencatatan uang masuk
           sebagai SAUDARA kartu bayarnya, langsung di bawah pembungkus
           halaman. Pembungkus itu bukan .dsb-rak, jadi tidak ada gap yang
           memisahkan keduanya: terukur NOL piksel — bawah kartu pertama 1176,
           atas kartu kedua 1176. Yang terlihat cuma dua garis tepi yang
           berhimpit, dan dilaporkan pemilik proyek 24 Des 2026: "berikan
           jarak antar card nya".

           Ketujuh angka tidak menyentuhnya: dua kartu yang berhimpit tidak
           menumpuk, tidak melebar, dan tidak meninggalkan wadah kosong.

           Judul kartunya sengaja TIDAK dikutip di komentar ini: blok gaya
           ikut terkirim ke peramban, jadi kalimat yang ditulis di sini
           membuat uji yang mencari judul itu lolos atau gagal karena
           komentarnya. Sudah menggigit sekali pagi ini.

           Angkanya SAMA dengan jarak hero ke kartu pertama — clamp(18px,
           2.6vw, 26px) milik .dsb-hero di dasbor-gaya — supaya halaman ini
           punya satu irama, bukan dua. Dan ditulis untuk KEDUA halaman di
           satu tempat: nilai yang disalin akan berbeda suatu saat. */
        .pb-bantu-halaman > .dsb-kartu + .dsb-kartu,
        .sw-bantu-halaman > .dsb-kartu + .dsb-kartu {
            margin-top: clamp(18px, 2.6vw, 26px);
        }

        /* "Batalkan rencananya" SELEBAR barisnya juga.

           Sampai 24 Des 2026 tombol ini sengaja dibiarkan selebar isinya,
           dengan alasan "tombol merusak selebar panel adalah tombol yang
           berteriak". Pemilik proyek menolak alasan itu pada tangkapan
           layarnya: "perbaiki button batalkan rencana nya supaya panjang
           saja" — yang terlihat di layar bukan tombol yang menahan diri,
           melainkan satu tombol kecil di kiri dengan empat perlima baris
           menganga di kanannya, persis lubang yang sudah ditutup pada
           tombol di atasnya.

           Yang menahannya tetap tidak memancing ditekan bukan lebarnya,
           melainkan bobotnya: latar tint merah muda, bukan merah pekat, dan
           dialog konfirmasi yang fokus awalnya jatuh ke tombol batal.

           Tintnya DIPINDAH ke sini dari layar rincian sewa. Sebelumnya cuma
           layar itu yang memilikinya, sementara komentar di kedua layar
           Bantu Bayar sudah menyebut "latar tint merah" untuk tombol yang
           di sana tergambar PUTIH polos — komentar yang berbohong, dan
           ketahuan dari tangkapan layar pemilik proyek, bukan dari uji.

           Selektornya .dsb-tombol.sw-cicilan-batal, BUKAN .sw-cicilan-batal
           sendirian. Yang sendirian berspesifisitas 0,1,0 dan kalah dari
           .dsb-tombol.is-lembut (0,2,0) milik dasbor-gaya, yang menyetel
           background: #fff — hasilnya tombol PUTIH yang lebarnya sudah
           benar. Terukur lewat getComputedStyle: rgb(255,255,255), bukan
           tintnya. Ketahuan dari potret, bukan dari uji sumber yang cuma
           memastikan aturannya tertulis. */
        .dsb-tombol.sw-cicilan-batal {
            width: 100%; justify-content: center;
            background: rgba(220, 38, 38, .1); color: #991b1b; --ikon: #991b1b;
        }


        /* ===== Pita "Pakai titipan" — SATU aturan untuk DUA layar =====

           Dipasang di Bantu Bayar pendaftaran trip 30 Des 2026, lalu diminta
           pemilik proyek untuk sewa pada hari yang sama. Aturannya DIPINDAH ke
           berkas ini alih-alih disalin: dua salinan yang lahir berjarak sehari
           sudah cukup untuk berbeda, dan yang berbeda di sini warnanya — yaitu
           satu-satunya hal yang memberi tahu admin bahwa pita ini sebuah
           TAWARAN, bukan angka final (biru) dan bukan penahan (kuning).

           Tanpa awalan layar, dengan sengaja: .pb-bantu-halaman tidak ada di
           halaman sewa, dan selektor yang menyebut layarnya adalah selektor
           yang akan disalin. Spesifisitasnya (0,3,0) pada aturan yang bentrok
           dengan .sw-bayar-blok .sw-ditagih-ket (0,2,0) di atas, dan blok ini
           ditulis PALING AKHIR — jadi yang sederajat pun kalah urutan.

           Terukur, bukan dikira: #115e59 di atas #f0fdfa = 7,27:1, ikonnya
           #0f766e = 5,25:1, dan angka tebalnya #134e4a = 9,09:1. Ketiganya
           lolos sebagai HURUF, jadi tidak ada bagian pita ini yang bersandar
           pada pengecualian "cukup untuk bentuk". */
        .sw-ditagih-ket.pb-pita.pb-titipan {
            display: flex; align-items: center; gap: 4px 14px;
            margin: 0; padding: 10px 13px; border-radius: 12px;
            border: 1px solid #99f6e4; background: #f0fdfa; color: #115e59;
            font-size: .82rem; line-height: 1.55;
        }
        .pb-pita.pb-titipan > i.bi {
            flex: 0 0 auto; font-size: .95rem; margin-top: .06em; color: #0f766e;
        }
        .pb-pita.pb-titipan .pb-pita-utama { flex: 1 1 auto; min-width: 0; }
        /* Angka uang TIDAK boleh patah dua baris: yang membacanya menduga
           digit yang berpindah baris, lalu menyebutkannya lewat telepon. */
        .pb-pita.pb-titipan strong {
            font-weight: 800; font-variant-numeric: tabular-nums;
            white-space: nowrap; color: #134e4a;
        }
        .pb-pita.pb-titipan .pb-pita-sisi {
            flex: 0 0 auto; margin-left: auto; font-size: .78rem;
        }
        /* Tombolnya SEJAJAR kalimatnya, di ujung kanan — tempat yang sama
           dengan .pb-pita-sisi. Tombol yang turun ke barisnya sendiri
           meninggalkan separuh baris kosong di kanan kalimat, cacat yang sudah
           dua kali dilaporkan pemilik proyek di layar Bantu Bayar. */
        .pb-pita.pb-titipan .pb-titipan-aksi {
            flex: 0 0 auto; margin-left: auto; white-space: nowrap;
        }

        /* Punya titipan, tetapi tidak ada yang bisa dipakai di pesanan ini.

           Abu-abu, bukan teal: tidak ada yang ditawarkan, jadi tidak ada yang
           perlu ditekan. Kalimatnya TETAP ada — pita yang lenyap tanpa sebab
           membuat admin mengira titipannya sudah terpakai.

           #475569, bukan --dsb-redup: redup di atas tint ini lolos tipis
           (4,62:1 terukur) dan tint yang sedikit lebih gelap sudah
           menjatuhkannya. 7,24:1 tidak bergantung pada satu digit latar. */
        .sw-ditagih-ket.pb-pita.pb-titipan.is-mati {
            border-color: var(--dsb-tepi); background: #f8fafc; color: #475569;
            align-items: flex-start;
        }
        .pb-pita.pb-titipan.is-mati > i.bi { color: #64748b; }
        .pb-pita.pb-titipan.is-mati strong { color: #334155; }
        .pb-pita.pb-titipan.is-mati .pb-pita-sisi { color: #475569; }

        @media (max-width: 767.98px) {
            /* flex: 1 1 0, BUKAN basis mendekati 100%: basis sebesar itu tidak
               muat sebaris dengan ikonnya, jadi ikonnya terdorong ke barisnya
               sendiri dan berdiri sendirian di atas kalimatnya — terpotret
               begitu di 390px. Dengan basis nol ia mengambil sisa baris
               pertama, tepat di sebelah ikonnya. */
            .pb-pita.pb-titipan { flex-wrap: wrap; }
            .pb-pita.pb-titipan .pb-pita-utama { flex: 1 1 0; }
            .pb-pita.pb-titipan .pb-pita-sisi { flex-basis: 100%; margin-left: 0; }
        }

        @media (max-width: 575.98px) {
            /* Tombolnya selebar pita, dan tingginya 44px — di ponsel ia
               ditekan dengan jempol, dan tombol yang memeluk labelnya di ujung
               kanan baris menyisakan kalimat yang separuh kosong. */
            .pb-pita.pb-titipan .pb-titipan-aksi {
                width: 100%; margin-left: 0; margin-top: 2px;
                min-height: 44px; justify-content: center;
            }
            /* Ikonnya kembali rata ATAS: dengan tombol yang turun, pitanya
               setinggi empat baris dan ikon yang di tengah mengambang jauh
               dari kalimat yang ia tandai. */
            .sw-ditagih-ket.pb-pita.pb-titipan { align-items: flex-start; }
        }
</style>
