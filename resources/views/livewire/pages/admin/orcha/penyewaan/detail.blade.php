@section('title')
Detail Sewa Kendaraan || lemon
@stop

@php
    $rp = fn ($angka) => 'Rp ' . number_format((int) $angka, 0, ',', '.');

    $tenggat = ($sewa['jadwal_selesai'] ?? null) ? \Carbon\Carbon::parse($sewa['jadwal_selesai']) : null;
    // Perbandingan kondisi awal-akhir kosong lagi setelah unit diperiksa
    // ulang: keadaan barunya sudah jadi patokan. Rincian yang sudah ditetapkan
    // admin tetap ada, dan itulah yang masih ditagihkan — jadi dipakai sebagai
    // gantinya supaya halaman ini tidak menampilkan denda tanpa sebab.
    $kerusakan = $sewa['kerusakan_baru'] ?: ($sewa['rincian_denda'] ?? []);
@endphp

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon — patokan yang sama dengan layar
         Pesanan Toko dan daftar sewa. Kelas orcha-* disisakan untuk yang memang
         khas Orcha: chip cakupan, medan berkotak, rincian tagihan, lencana
         kondisi, dan popup pilihan WhatsApp. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    <style>
        /* Gaya khusus layar Detail Sewa. Inline, bukan lewat Vite: public/build
           masuk .gitignore dan tidak ikut ter-deploy. */

        /* Pemilih keadaan duduk sebaris dengan tombol di kepala, jadi lebarnya
           mengikuti isinya — bukan melar memenuhi baris seperti .dsb-isian
           bawaan yang dipakai di dalam borang. */
        /* Kaki borang: keterangan menyerap sisa lebar, tombol di tepi kanan.

           flex: 1 1 240px pada keterangannya — BUKAN flex: 0 1 auto. Dengan
           lebar sewajarnya, sisa barisnya kembali menganga di antara
           kalimatnya dan tombol, dan lubangnya cuma pindah ke tengah. Basis
           240px, bukan 0: di bawah itu kalimatnya pecah per dua-tiga kata
           dan terbaca seperti kolom koran.

           margin-left: auto pada kelompok tombolnya mempertahankan tombolnya
           di kanan juga ketika kalimatnya pendek atau tidak terbit. */
        .sw-detail .sw-kaki-borang {
            display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
        }
        .sw-detail .sw-kaki-ket {
            flex: 1 1 240px; min-width: 0; margin: 0;
            font-size: .78rem; line-height: 1.5; color: var(--dsb-redup);
        }
        .sw-detail .sw-kaki-ket strong { color: var(--dsb-tinta); }
        .sw-detail .sw-kaki-aksi { display: flex; gap: 8px; margin-left: auto; }

        /* Di bawah 768px kalimatnya memakai barisnya sendiri dan kedua tombol
           MEMBAGI baris berikutnya.

           Ambangnya 768, bukan 576, dan itu diukur. Satu baris baru muat
           kalau isi kakinya >= 240 (basis kalimat) + 10 (jarak) + 216
           (kedua tombol) = 466px. Lebar isi kaki terukur begini:

               360 → 252   390 → 281   576 → 462   768 → 647
               1024 → 885  1200 → 756  1440 → 994  1920 → 1474

           Jadi 576 MELESET 4px dan membungkus — dan begitu membungkus,
           kalimatnya memanjang penuh sementara kedua tombol duduk 216px di
           kanan baris berikutnya: 246px kosong di kirinya, yaitu lubang yang
           sama yang dipotret pemilik proyek, cuma di lebar lain. Dengan
           ambang 768 tidak ada satu pun lebar terukur yang membungkus
           setengah-setengah.

           Perhatikan 1200 lebih sempit daripada 1024: sidebar 300px baru
           muncul pada >=1200px. Karena itu angkanya diukur, bukan diurutkan
           dari daftar breakpoint. */
        @media (max-width: 767.98px) {
            /* Tombolnya MEMBAGI baris, tapi tidak boleh menyusut di bawah
               labelnya.

               min-width:0 di sini dulu memotong tombol utamanya tanpa suara:
               terukur, "Simpan perubahan" menuntut 189px sementara di layar
               390px ia cuma diberi 137px — yang tergambar "Simpan perubaha".
               Ketujuh angka tetap BERSIH, karena teks yang terpotong DI DALAM
               tombol tidak diukur siapa pun; yang menemukannya mata, di
               potret 390px.

               Dibetulkan tanpa ambang baru: min-width:max-content menahan
               tombolnya selebar labelnya, dan flex-wrap membuat yang tidak
               muat turun ke barisnya sendiri lalu melebar penuh. Ambang
               piksel akan basi begitu labelnya berganti — ini tidak. */
            .sw-detail .sw-kaki-aksi {
                width: 100%; margin-left: 0; flex-wrap: wrap;
            }
            .sw-detail .sw-kaki-aksi > .dsb-tombol {
                flex: 1 1 calc(50% - 4px); min-width: max-content;
                justify-content: center;
            }
        }

        /* Teks bantu di bawah isian, menggantikan .form-text Bootstrap.

           Bukan sekadar ganti nama: .form-text membawa ukuran dan warna
           Bootstrap yang tidak sepadan dengan .dsb-label di atasnya — di
           kartu yang seluruh isinya bahasa rupa dasbor, satu keterangan
           berwarna lain terbaca sebagai sisa dari layar yang belum selesai
           dipindahkan. Angkanya disamakan dengan .pd-bantu di Detail
           Pendaftaran Trip supaya kedua layar terbaca satu tangan. */
        .sw-detail .sw-bantu {
            margin-top: 5px; font-size: .76rem; line-height: 1.5;
            color: var(--dsb-redup);
        }

        /* Pembungkus yang TIDAK membentuk kotak: anak-anaknya tetap jadi
           anak tombolnya, jadi flex gap 8px milik .dsb-tombol tetap berlaku
           di antara ikon dan tulisannya.

           HANYA untuk wire:loading.remove — JANGAN dipasang pada elemen
           wire:loading biasa. Livewire menyembunyikan elemen wire:loading
           pada keadaan diam lewat gaya yang ia suntikkan sendiri:

               [wire\:loading][wire\:loading] { display: none }

           Pemilih itu memakai atribut yang sama DUA KALI, jadi
           kekhususannya (0,2,0) — persis sama dengan .sw-detail .sw-lipat.
           Seri dimenangkan urutan sumber, dan gaya Livewire ada di <head>
           sementara gaya layar ini ditulis inline di <body> (aset build
           tidak ikut deploy). Yang menang gaya layar ini, penyembunyinya
           kalah, dan "Menyimpan…" berdiri permanen di sebelah "Simpan".

           Sudah terjadi dalam putaran ini: dipasang pada keduanya, dan
           terpotret. wire:loading.remove TIDAK ikut pemilih di atas —
           nama atributnya berbeda — jadi di sana aturan ini aman.
           Penyembunyian saat sedang memuat tetap jalan di kedua elemen
           karena Livewire memakai gaya INLINE (el.style.display), yang
           mengalahkan kelas apa pun. */
        .sw-detail .sw-lipat { display: contents; }

        /* Ajakan mencatat uang masuk: keterangan kiri + tombol kanan, bentuk
           yang sama dengan kaki borang. Satu baris, bukan kartu sendiri —
           kartu untuk satu kalimat dan satu tombol meninggalkan petak putih
           sebesar dirinya sendiri. */
        /* ===== Bilah tab =====

           Menyalin layar Pendaftaran Trip, bukan mengarang bentuk kedua untuk
           hal yang sama: dua layar sejenis dengan tab yang berbeda rupa
           membuat admin mengira keduanya bekerja berbeda.

           grid + minmax(0, 1fr), BUKAN flex: 1. Keduanya membagi rata, tetapi
           anak flex punya min-width: auto, jadi "Unit & Serah Terima" menolak
           menyempit dan ketiga kolomnya berhenti sama lebar.

           Menempel di atas supaya tetap terjangkau dari bagian mana pun. */
        .sw-detail .sw-tab-bilah {
            position: sticky; top: 0; z-index: 25;
            margin: 0 0 18px; padding: 10px 0 12px;
            background: linear-gradient(#f6f7fb 78%, rgba(246, 247, 251, 0));
        }
        .sw-detail .sw-tab-deret {
            display: grid; grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr);
            gap: 4px; padding: 4px;
            border: 1px solid var(--dsb-tepi); border-radius: 15px; background: #fff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
        }
        .sw-detail .sw-tab {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            cursor: pointer; min-height: 42px; padding: 0 12px;
            border: 0; border-radius: 11px; background: transparent;
            color: #475569; font-size: .88rem; font-weight: 700;
            white-space: nowrap; overflow: hidden;
            transition: background .15s ease, color .15s ease;
        }
        .sw-detail .sw-tab i.bi { color: #94a3b8; font-size: .95rem; flex-shrink: 0; }
        .sw-detail .sw-tab.is-aktif {
            background: #7c3aed; color: #fff;
            box-shadow: 0 6px 14px rgba(124, 58, 237, .24);
        }
        .sw-detail .sw-tab.is-aktif i.bi { color: #fff; }
        .sw-detail .sw-tab:focus-visible { outline: 2px solid #7c3aed; outline-offset: -2px; }
        @media (hover: hover) and (pointer: fine) {
            .sw-detail .sw-tab:not(.is-aktif):hover { background: #f4f1fe; color: #1c1f26; }
        }

        /* Nama panjang punya bentuk pendek di layar sempit. Menumpuknya jadi
           tiga baris bukan jawaban — bilah ini MENEMPEL, jadi tingginya
           dibayar sepanjang halaman digulir.

           Ambangnya 768px, BUKAN 576px seperti layar Trip, dan angkanya
           diukur bukan disalin: nama terpanjang di sini "Unit & Serah
           Terima" butuh 182px, sementara kolomnya cuma 159px di layar 576
           dan 180px di 640 — meluber di keduanya. Yang membuatnya sulit
           terlihat: .sw-tab memakai white-space: nowrap dan overflow:
           hidden, jadi hurufnya hilang tanpa tombolnya berubah tinggi.
           Di 768 kolomnya 222px, lega 40px. */
        .sw-detail .sw-tab-pendek { display: none; }
        @media (max-width: 767.98px) {
            .sw-detail .sw-tab { gap: 6px; padding: 0 8px; font-size: .82rem; }
            .sw-detail .sw-tab-panjang { display: none; }
            .sw-detail .sw-tab-pendek { display: inline; }
        }

        /* ===== Tautan bayar ===== */
        .sw-detail .sw-tautan-borang { margin-top: 14px; padding-top: 14px; border-top: 1px solid #eef2f7; }
        .sw-detail .sw-tautan-jadi { display: flex; gap: 10px; align-items: flex-start; margin-top: 14px; }
        .sw-detail .sw-tautan-url {
            margin-top: 7px; padding: 8px 11px; border-radius: 9px;
            background: #fff; border: 1px solid #e6eaf1;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: .76rem; word-break: break-all; line-height: 1.6;
        }
        .sw-detail .sw-tautan-kirim { margin-top: 10px; }

        /* ===== Panel ubah pesanan ===== */
        .sw-detail .sw-ubah { margin-bottom: 16px; }

        /* Kepala seksi di dalam borang.

           Bentuknya sama dengan eyebrow yang sudah dipakai halaman ini
           ("PESANAN MASUK", "KEADAAN PEMESANAN"), bukan bahasa rupa baru:
           yang membaca borang ini sudah melihat bentuk itu dua kali di layar
           yang sama. Menggantikan <hr> telanjang — garis memisahkan tanpa
           mengatakan apa yang dipisahkan. */
        .sw-detail .sw-seksi {
            font-size: .68rem; font-weight: 800; letter-spacing: .08em;
            text-transform: uppercase; color: var(--dsb-redup);
            padding-top: 6px; border-top: 1px solid #eef2f7; margin-top: 2px;
        }
        .sw-detail .row > .col-12:first-child > .sw-seksi {
            padding-top: 0; border-top: 0; margin-top: 0;
        }

        /* Bilah pilihan: dua centang + Tujuan dalam satu baris penuh.

           Lihat catatan di markup-nya. Yang menentukan di sini flex-nya:
           pilihannya menyusut ke isinya (flex: 0 0 auto) dan Tujuan memakan
           SISANYA (flex: 1 1 18rem), jadi tidak ada lebar kartu yang
           menyisakan lubang di kanan. min-width:0 wajib — tanpa itu medan
           teks di dalam anak flex menolak menyusut dan bilahnya melebar
           keluar kartu. */
        .sw-detail .sw-bilah-pilih {
            display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
            padding: 10px 12px; border: 1px solid var(--dsb-tepi, #e6eaf1);
            border-radius: 12px; background: #fcfdff;
        }
        .sw-detail .sw-pilih {
            flex: 0 0 auto;
            display: inline-flex; align-items: center; gap: 8px; margin: 0;
            padding: 9px 12px; border: 1px solid var(--dsb-tepi, #e6eaf1);
            border-radius: 10px; background: #fff;
            font-size: .86rem; font-weight: 600; cursor: pointer;
        }
        .sw-detail .sw-pilih input { width: 17px; height: 17px; accent-color: #7c3aed; }

        /* Tanda terpilih yang TIDAK menuntut putaran ke server.

           "Keluar kota" memakai wire:model biasa (bukan .live), jadi kelas
           dari PHP baru berganti saat borangnya disimpan — pilihannya akan
           terlihat tidak menyala padahal centangnya sudah masuk. :has()
           menjawabnya di peramban, seketika.

           Peramban yang belum punya :has() cuma kehilangan tint-nya; kotak
           centangnya sendiri tetap tergambar tercentang, jadi tidak ada
           keadaan yang hilang — menurun dengan baik, bukan patah. */
        .sw-detail .sw-pilih:has(input:checked) {
            border-color: #ddd6fe; background: #faf8ff; color: #5b21b6;
        }

        .sw-detail .sw-pilih-tujuan {
            flex: 1 1 18rem; min-width: 0;
            display: flex; align-items: center; gap: 10px;
        }
        .sw-detail .sw-pilih-tujuan .dsb-label { margin: 0; white-space: nowrap; }
        .sw-detail .sw-pilih-tujuan .dsb-isian { flex: 1 1 auto; min-width: 0; }
        .sw-detail .sw-pilih-galat { flex: 1 1 100%; margin: 0; }

        /* Mengisi tempat Tujuan saat sewanya lepas kunci. Rata kanan supaya
           terbaca sebagai keterangan bilah, bukan sebagai pilihan ketiga. */
        .sw-detail .sw-pilih-ket {
            flex: 1 1 14rem; min-width: 0; margin: 0;
            font-size: .76rem; line-height: 1.5; color: var(--dsb-redup);
            text-align: right;
        }

        /* Tinggi kotak catatan dipatok supaya keduanya sama, apa pun isinya.
           Tanpa ini kotak yang isinya panjang tumbuh sendiri dan sepasangnya
           tertinggal pendek. */
        .sw-detail .sw-catatan-ubah { min-height: 92px; resize: vertical; }

        @media (max-width: 575.98px) {
            /* Rata kiri di ponsel: bilahnya menumpuk, jadi tidak ada sisi
               kanan untuk dirapatkan. */
            .sw-detail .sw-pilih-ket { text-align: left; }
            .sw-detail .sw-pilih-tujuan { flex-wrap: wrap; gap: 4px; }
            .sw-detail .sw-pilih-tujuan .dsb-isian { flex: 1 1 100%; }
        }

        /* ===== Peringatan sesudah diubah ===== */
        .sw-detail .sw-ingat { margin-bottom: 16px; border-color: #fde68a; }
        .sw-detail .sw-ingat-baris { display: flex; gap: 10px; align-items: flex-start; }
        .sw-detail .sw-ingat-baris + .sw-ingat-baris { margin-top: 10px; }
        .sw-detail .sw-ingat-ket { margin-top: 5px; font-size: .82rem; line-height: 1.6; }
        .sw-detail .sw-ingat-aksi { display: flex; justify-content: flex-end; margin-top: 12px; }

        /* ===== Panel alasan pembatalan ===== */
        .sw-detail .sw-batal { margin-bottom: 16px; border-color: #fecaca; }
        .sw-detail .sw-batal-kepala { display: flex; gap: 10px; align-items: flex-start; }
        .sw-detail .sw-batal-pita {
            display: flex; gap: 10px; align-items: flex-start; margin-bottom: 16px;
        }
        .sw-detail .sw-batal-ket { margin-top: 4px; font-size: .82rem; line-height: 1.5; }

        .sw-detail .sw-bayar-ajak {
            display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
            margin-top: 12px; padding-top: 12px;
            border-top: 1px solid var(--dsb-tepi);
        }
        .sw-detail .sw-bayar-ajak .sw-kaki-ket { flex: 1 1 240px; }

        /* ===== Rencana cicilan =====
           Bentuknya sengaja sama persis dengan layar Catat Sewa: dua layar
           yang menunjukkan jadwal yang sama dengan rupa berbeda membuat
           admin mengira salah satunya menampilkan hal lain. */
        .sw-detail .sw-cicilan {
            padding: 14px; border-radius: 12px;
            border: 1px solid var(--dsb-tepi); background: #fbfdff;
        }
        .sw-detail .sw-cicilan-kepala { display: grid; gap: 2px; font-size: .84rem; }
        .sw-detail .sw-cicilan-kepala span { font-size: .8rem; color: var(--dsb-redup); }
        .sw-detail .sw-cicilan-pilih {
            display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px;
        }
        .sw-detail .sw-cicilan-opsi {
            display: grid; gap: 2px; padding: 8px 14px; cursor: pointer;
            border: 1px solid var(--dsb-tepi); border-radius: 10px; background: #fff;
            color: inherit; text-align: left;
        }
        .sw-detail .sw-cicilan-opsi:hover { border-color: #cbd5e1; }
        .sw-detail .sw-cicilan-opsi.is-pilih { border-color: #bae6fd; background: #f0f9ff; }
        .sw-detail .sw-cicilan-opsi b { font-size: .95rem; font-weight: 800; }
        .sw-detail .sw-cicilan-opsi small { font-size: .74rem; color: var(--dsb-redup); }
        .sw-detail .sw-cicilan-jadwal {
            list-style: none; margin: 12px 0 0; padding: 0; display: grid; gap: 6px;
        }
        .sw-detail .sw-cicilan-jadwal li {
            display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 10px;
            padding: 8px 12px; border-radius: 10px; background: #fff;
            border: 1px solid var(--dsb-tepi); font-size: .82rem;
        }
        .sw-detail .sw-cicilan-jadwal li span { flex: 1 1 8rem; min-width: 0; }
        .sw-detail .sw-cicilan-jadwal li b { font-weight: 800; font-variant-numeric: tabular-nums; }
        .sw-detail .sw-cicilan-jadwal li small { font-size: .76rem; color: var(--dsb-redup); }
        /* Statusnya kata, bukan warna saja: "lunas" dan "telat" yang cuma
           dibedakan hijau/merah hilang untuk yang tidak membedakan keduanya. */
        .sw-detail .sw-cicilan-jadwal li em {
            flex: 0 0 auto; font-style: normal; font-size: .72rem; font-weight: 800;
            padding: 2px 8px; border-radius: 999px;
            background: #f1f5f9; color: var(--dsb-redup);
        }
        .sw-detail .sw-cicilan-jadwal li.is-lunas em { background: #dcfce7; color: #15803d; }
        .sw-detail .sw-cicilan-jadwal li.is-telat em { background: #fee2e2; color: #b91c1c; }
        .sw-detail .sw-cicilan-aksi { margin-top: 12px; }
        /* Pemicu tindakan merusak: latar tint, bukan merah pekat. Yang pekat
           dipakai tombol pembenar di dalam dialognya. */
        .sw-detail .sw-cicilan-batal {
            background: rgba(220, 38, 38, .1); color: #991b1b; --ikon: #991b1b;
        }

        .sw-detail .sw-bayar-borang {
            margin-top: 12px; padding-top: 14px;
            border-top: 1px solid var(--dsb-tepi);
        }

        @media (max-width: 767.98px) {
            .sw-detail .sw-bayar-ajak > .dsb-tombol { width: 100%; justify-content: center; }
        }

        /* ===== Bilah perbuatan: nama pendek, dan lima sebaris lebih awal =====

           Dua hal, satu sebab: nama terpanjang di bilah INI lebih pendek
           daripada di layar Pembagian, yang jadi dasar ambang 54rem bersama.

           1. Nama pendek di bawah 48rem. Dengan empat tombol di layar 390px,
              tiap tombol tinggal 140px dan "Hubungi Penyewa" meluber keluar —
              dan karena .dsb-tombol memakai white-space: nowrap, luberan itu
              TIDAK terlihat dari tingginya. Tombolnya tetap 44px sementara
              hurufnya keluar; yang menangkapnya probe scrollWidth >
              clientWidth, bukan mata. Dipendekkan, bukan dipotong: "Hubungi
              Penye…" terbaca sebagai layar rusak, "Penyewa" tetap kata utuh,
              dan ikon telepon di kirinya sudah menyatakan "hubungi".

           2. Lima sebaris mulai 42rem, bukan 54rem. Ambang bersama itu
              diukur untuk "Daftar Pendaftaran" (butuh 166px/tombol). Di sini
              nama terpanjangnya "Nota Akhir", jadi lima sebaris sudah muat
              lebih awal — terukur tanpa luberan sampai 130px/tombol.
              Mewarisi 54rem berarti bilah lima tombol menumpuk SATU-SATU di
              layar 1200px: sidebar 300px baru muncul di >=1200px, jadi
              bilahnya di sana cuma 800px (<864px) — terukur lima baris
              penuh, ±260px perkakas sebelum satu pun angka terlihat. */
        @container bilah-aksi (min-width: 48rem) {
            .sw-detail .sw-bilah .sw-kata-pendek { display: none; }
        }

        @container bilah-aksi (max-width: 47.98rem) {
            .sw-detail .sw-bilah .sw-kata-panjang { display: none; }
        }

        @container bilah-aksi (min-width: 42rem) {
            .sw-detail .sw-bilah .orcha-bilah-isi:has(> :nth-child(5):last-child) > .dsb-tombol {
                flex: 1 1 calc(20% - 7px); min-width: 0; justify-content: center;
            }
        }

        /* Di bawah 42rem, lima tombol dua-dua — tiga baris, bukan lima.

           Aturan bersamanya memilih satu-satu di sini, dan alasannya sah:
           lima cuma habis dibagi lima dan satu, jadi baris terakhir pasti
           berisi satu tombol yang melar selebar bilahnya. Yang BISA diperbaiki
           bukan baris sendirian itu, melainkan JUMLAHNYA: dengan nama pendek
           dua tombol muat sebaris di 360px (terukur 125px masing-masing,
           tanpa luberan), jadi lima tombol jadi 3 baris — 156px, bukan 260px.
           Di layar 844px itu selisih seperlima halaman pertama.

           Dibatasi ke .sw-bilah: layar Pembagian memakai aturan bersamanya
           dengan nama yang lebih panjang, dan di sana dua sebaris BELUM
           terukur muat. Melebarkan ini ke sana berarti menebak untuk layar
           yang tidak sedang saya ukur. */
        @container bilah-aksi (max-width: 41.98rem) {
            .sw-detail .sw-bilah .orcha-bilah-isi:has(> :nth-child(5):last-child) > .dsb-tombol {
                flex: 1 1 calc(50% - 4px); min-width: 0; justify-content: center;
            }
        }

        /* Keadaan di sepertiga kanan kepala, berlabel — bentuk yang sama
           dengan .pd-keadaan di Detail Pendaftaran Trip. Tanpa label, kotak
           pilih yang berdiri sendiri di sudut kanan kepala terbaca sebagai
           saringan, bukan sebagai keadaan pesanan yang sedang dibuka. */
        .sw-detail .sw-keadaan-kepala { align-self: flex-start; }
        .sw-detail .sw-keadaan { display: inline-flex; align-items: center; gap: 9px; }
        .sw-detail .sw-keadaan .orcha-label-kecil { margin: 0; white-space: nowrap; }

        @media (max-width: 767.98px) {
            /* Melebar penuh di bawah nama: kotak pilih 150px yang berbagi
               baris dengan labelnya membuat keduanya terpotong. */
            .sw-detail .sw-keadaan-kepala { width: 100%; }
            .sw-detail .sw-keadaan { flex: 1 1 100%; justify-content: space-between; }
            .sw-detail .sw-status { flex: 1 1 auto; min-width: 0; max-width: 60%; }
        }

        .sw-detail .sw-status { width: auto; min-width: 150px; flex: 0 0 auto; }

        /* …dan setinggi tombol-tombol itu. Bentuk ringkasnya 34px, dibuat
           untuk BARIS TABEL di daftar sewa, dan di sana ia benar. Di kepala
           halaman ini ia berdiri sebagai sesama benda yang bisa ditekan di
           antara lima tombol 44px — terukur, dan `tombolTakSeragam` menandainya
           di 390, 768, dan 1440px sekaligus. Yang 10px lebih pendek tidak
           terbaca sebagai "lebih kecil", melainkan sebagai tidak sejajar.

           Hanya di kepala halaman ini: daftar sewa tetap memakai yang 34px. */
        .sw-detail .dsb-hero-aksi .sw-status {
            height: 44px !important; min-height: 44px; font-size: .84rem;
        }

        /* Catatan untuk yang membaca ini nanti: empat tombol di kepala halaman
           SEMPAT memakai .orcha-aksi-sewa juga. Kelas itu 34px, dan tempatnya
           memang bukan di sini — ia berpasangan dengan .orcha-btn (lihat
           pesan/detail dan pendaftaran/detail, dua-duanya memakainya begitu).
           Di kepala halaman ini ia menempel pada .dsb-tombol yang 44px, jadi
           dua aturan tinggi bertengkar pada satu elemen dan garis bawah
           kelimanya tidak pernah sejajar — terukur di 390, 768, dan 1440px.

           Kelasnya DICABUT, bukan ditimpa tingginya: menimpa berarti
           menambah aturan tinggi ketiga, dan yang berikutnya membaca kode ini
           harus menelusuri tiga tempat untuk tahu kenapa tombolnya setinggi
           itu. Larangan menggabungkan keduanya dijaga lintas berkas di
           OrchaSewaTest. */

        .sw-detail .dsb-stat-nilai.sw-belum-ada {
            font-size: .95rem; font-weight: 600; color: #94a3b8; letter-spacing: 0;
        }

        /* Medan berkotak Orcha dipakai di dalam kartu dsb. Disamakan tingginya
           supaya baris yang isinya pendek tidak lebih cebol dari tetangganya. */
        .sw-detail .orcha-medan { height: 100%; }

        /* Empat ubin angka jadi 2x2 di bawah 1400px.

           Ubin layar ini memuat rupiah penuh (Rp 10.000.000), bukan cacahan
           satu-dua digit seperti di dasbor. Berempat sebaris pada 1280px,
           tiap kartu menyisakan sekitar 116px untuk nilainya — dan karena
           .dsb-stat ber-overflow:hidden, angkanya terpotong di tengah
           ("Rp 10.000.00") tanpa satu pun tanda bahwa ada digit yang hilang.
           Terukur pada 1280px; pada 1440px keempatnya masih muat. */
        @media (max-width: 1399.98px) {
            .sw-detail .dsb-rak > .dsb-stat { grid-column: span 6; }
        }

        /* Dan SATU per baris di ponsel — cacat yang sama, satu tingkat lagi.

           Aturan di atas diukur pada 1280px dan berhenti di situ; separuh
           baris di 390px menyisakan 60px untuk nilainya sementara
           "Rp 15.000.000" butuh 107px. Angkanya meluber dan dipangkas oleh
           overflow kartunya jadi "Rp 15.000.0" — hilangnya dua digit
           TERAKHIR, yang membuat lima belas juta terbaca sebagai lima belas
           ribu. Tujuh angka pengukur TIDAK menangkapnya: nilainya sendiri
           overflow: visible, jadi probe terpotong melewatinya, dan yang
           memangkas justru nenek moyangnya. Ketahuan dengan membuka PNG-nya.

           Satu per baris, bukan huruf diperkecil: 107px tidak muat di 60px
           berapa pun ukurannya yang masih terbaca. Juga bukan dipecah dua
           baris — nominal yang patah di tengah dibaca ulang dengan salah.

           Ambangnya 620px, bukan 576px. Pertama kali dipasang di 576 dan itu
           MELESET: pada 576px tepat, ubinnya kembali berdua sebaris dan
           nilainya dapat 138px sementara "Rp 15.000.000" butuh ~160px — ia
           tidak terpotong (jadi probe terpotong diam) melainkan PATAH DUA
           BARIS, "Rp" sendirian di atas angkanya. Persis yang dilarang
           kalimat di atas, dibuat oleh perbaikannya sendiri, dan ketahuan
           lagi-lagi dari PNG-nya. Terukur per lebar:

               480 → 311px 1 baris    576 → 138px 2 BARIS
               640 → 169px 1 baris    700 → 198px 1 baris

           Dipakai 640, bukan 620. Pada 620 nilainya dapat 159px dan muat —
           tapi muat dengan sisa SATU piksel, dan ambang setipis itu akan
           patah oleh perubahan sekecil apa pun pada paddingnya. Pada 640
           sisanya 169px.

           Catatan untuk yang mengubahnya nanti: angka ini diukur untuk
           nominal delapan digit. Nominal yang lebih panjang (ratusan juta)
           butuh pengukuran ulang, bukan penyesuaian kira-kira. */
        @media (max-width: 639.98px) {
            .sw-detail .dsb-rak > .dsb-stat { grid-column: span 12; }
        }

        /* Pita saran katalog di borang vendor.

           Biru, bukan kuning seperti pita "ada yang perlu dibereskan": ini
           keterangan, bukan peringatan, dan warna yang sama membuat keduanya
           berhenti berarti. Tombolnya is-lembut, bukan is-utama — satu layar
           satu tindakan utama, dan tindakan utama di borang ini Simpan. */
        .sw-saran {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 12px;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            background: #f0f9ff;
            color: #0c4a6e;
        }

        /* min-width:0 bukan hiasan: tanpa itu anak flex memakai min-width:auto,
           dan keterangan panjang melebarkan seluruh borang. */
        .sw-saran-isi { flex: 1 1 16rem; min-width: 0; }

        .sw-saran-judul {
            display: block;
            font-size: .75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .02em;
            opacity: .85;
        }

        .sw-saran-isi b {
            font-size: 1.0625rem;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .sw-saran-ket { display: block; font-size: .8125rem; line-height: 1.45; }

        .sw-saran-aksi { flex: 0 0 auto; margin-left: auto; }

        @media (max-width: 575.98px) {
            .sw-saran-aksi { width: 100%; margin-left: 0; }
        }

        /* Daftar vendor yang sudah ditanya. Dipisahkan dari isi kartu di
           atasnya dengan garis rambut, bukan dengan latar berwarna: ia bagian
           dari kartu yang sama, cuma bagian yang berbeda. */
        /* ---- Pilihan vendor per unit ---- */

        .sw-vdr-blok { margin-top: 14px; padding-top: 14px; border-top: 1px solid #e5e7eb; }

        .sw-vdr-kepala > strong { display: block; }

        /*
         | text-align DISEBUT, tidak diwariskan. Terukur: tanpa baris ini
         | keterangannya mewarisi text-align:right dari aturan lain di layar
         | ini dan berdiri rata kanan di bawah judulnya yang rata kiri —
         | terbaca sebagai dua hal yang tidak berhubungan, bukan sebagai
         | judul dan keterangannya.
         */
        .sw-vdr-ket {
            display: block;
            text-align: left;
            font-size: .8125rem;
            line-height: 1.45;
            color: #6b7280;
        }

        /*
         | Jalur geser mendatar di <lg, grid di atasnya.
         |
         | Kartunya 78% supaya kartu berikutnya MENYEMBUL — tanpa potongan itu
         | tidak ada yang tahu jalurnya bisa digeser, dan vendor kedua tidak
         | pernah terlihat. scroll-padding WAJIB menyertai padding: tanpa itu
         | snap mengabaikan padding dan jalurnya menggeser sendiri saat dimuat.
         */
        .sw-vdr-jalur {
            margin-top: 12px;
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: 78%;
            gap: 10px;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            padding-bottom: 4px;
            scroll-padding-left: 0;
            /*
             | Tiap kartu setinggi ISINYA, tidak diregangkan menyamai yang
             | tertinggi. Terukur pada bentuk sebelumnya: kartu tanpa catatan
             | menyisakan lubang tegak 75px dan 101px sebelum baris kakinya —
             | tepat bentuk "space kosong" yang dikeluhkan pemilik proyek di
             | layar-layar sebelumnya, dan yang TIDAK tersentuh satu pun dari
             | tujuh angka alat ukur.
             */
            align-items: start;
        }

        @media (min-width: 992px) {
            .sw-vdr-jalur {
                grid-auto-flow: row;
                grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr));
                grid-auto-columns: auto;
                overflow-x: visible;
            }
        }

        .sw-vdr-kartu {
            scroll-snap-align: start;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 12px 14px;
            border: 1px solid var(--dsb-tepi, #e5e7eb);
            border-radius: 12px;
            background: #fff;
        }

        /* Yang sedang terpasang diberi garis, bukan latar: latar berwarna di
           kartu yang juga memuat angka uang membuat angkanya yang kalah. */
        .sw-vdr-kartu.is-terpasang { border-color: #c2410c; box-shadow: 0 0 0 1px #c2410c inset; }

        .sw-vdr-nama {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            font-weight: 600;
            line-height: 1.35;
            min-width: 0;
        }

        .sw-vdr-nama > span:first-child { min-width: 0; overflow-wrap: anywhere; }

        .sw-vdr-tanda {
            flex: 0 0 auto;
            font-size: .6875rem;
            font-weight: 600;
            line-height: 1;
            padding: 4px 7px;
            border-radius: 999px;
        }

        .sw-vdr-tanda.is-riwayat { background: #eef2ff; color: #3730a3; }
        .sw-vdr-tanda.is-terpasang { background: #fff7ed; color: #9a3412; }

        .sw-vdr-angka { display: flex; flex-wrap: wrap; gap: 10px 18px; }

        .sw-vdr-angka > div { min-width: 0; }

        .sw-vdr-label {
            display: block;
            font-size: .6875rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #6b7280;
        }

        /* Angka uang TIDAK boleh pecah dua baris: pembacanya menduga digit
           yang hilang lalu memakainya memutuskan vendor. */
        .sw-vdr-angka strong { font-size: .9375rem; white-space: nowrap; }

        .sw-vdr-untung strong { color: #15803d; }
        .sw-vdr-untung.is-rugi strong { color: #991b1b; }

        .sw-vdr-margin { font-weight: 600; font-size: .8125rem; opacity: .85; }

        .sw-vdr-riwayat, .sw-vdr-catatan {
            font-size: .8125rem;
            line-height: 1.45;
            color: #6b7280;
        }

        .sw-vdr-catatan { padding-left: 10px; border-left: 2px solid #e5e7eb; }

        .sw-vdr-kaki {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .sw-vdr-kontak { font-size: .8125rem; color: #6b7280; min-width: 0; overflow-wrap: anywhere; }

        .sw-vdr-jawab {
            font-size: .75rem;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 999px;
        }

        .sw-vdr-jawab.is-bisa { background: #dcfce7; color: #166534; }
        .sw-vdr-jawab.is-tidak { background: #fee2e2; color: #991b1b; }
        .sw-vdr-jawab.is-menunggu { background: #fef3c7; color: #92400e; }

        .sw-vdr-aksi { margin-left: auto; flex: 0 0 auto; }

        .sw-tanya-blok { margin-top: 14px; padding-top: 14px; border-top: 1px solid #e5e7eb; }

        .sw-tanya-kepala {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            gap: 10px;
        }

        .sw-tanya-kepala > div:first-child { flex: 1 1 14rem; min-width: 0; }

        .sw-tanya-ket { display: block; font-size: .8125rem; line-height: 1.45; color: #6b7280; }

        .sw-tanya-aksi { flex: 0 0 auto; margin-left: auto; }

        .sw-tanya-borang { margin-top: 12px; }

        .sw-tanya-daftar { list-style: none; margin: 12px 0 0; padding: 0; }

        .sw-tanya-baris {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            gap: 8px;
            padding: 9px 0;
            border-top: 1px solid #f1f5f9;
        }

        .sw-tanya-baris:first-child { border-top: 0; }

        .sw-tanya-isi { flex: 1 1 15rem; min-width: 0; }

        .sw-tanya-nama { font-weight: 600; margin-right: 6px; }

        .sw-tanya-harga { font-variant-numeric: tabular-nums; white-space: nowrap; }

        .sw-tanya-catatan { display: block; font-size: .8125rem; color: #6b7280; line-height: 1.45; }

        .sw-tanya-tombol { display: flex; flex-wrap: wrap; gap: 6px; margin-left: auto; }

        /* Lencana jawaban. Warnanya mengikuti kosakata yang sudah dipakai
           status pesanan — hijau selesai, kuning menunggu, merah batal — supaya
           admin tidak perlu belajar palet kedua di layar yang sama.
           Merah yang dipakai 9b2530 (6,36:1 di atas fee2e2), bukan merah pekat
           yang cuma 4,15:1: baris yang paling perlu dibaca sebelum memutuskan
           tidak boleh jadi yang paling sulit dibaca. */
        .sw-lencana-jawab {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 999px;
            font-size: .75rem;
            font-weight: 600;
            border: 1px solid transparent;
            margin-right: 6px;
        }

        .sw-lencana-jawab.is-bisa { border-color: #cbe8d4; background: #e6f4ea; color: #1f7a44; }
        .sw-lencana-jawab.is-menunggu { border-color: #f3ddb0; background: #fff4e0; color: #8a5a09; }
        .sw-lencana-jawab.is-tidak { border-color: #f6c9cd; background: #fee2e2; color: #9b2530; }

        @media (max-width: 575.98px) {
            .sw-tanya-aksi { width: 100%; margin-left: 0; }
            .sw-tanya-tombol { width: 100%; margin-left: 0; }
        }
    </style>

    @include('livewire.pages.admin.orcha.penyewaan.partials.bayar-gaya')

    <div class="dsb sw-detail" x-data="{ tab: 'uang' }">

        @if ($galat)
            <div class="dsb-galat">{{ $galat }}</div>
        @endif

        @if (empty($sewa))
            <div class="dsb-kartu">
                <div class="dsb-kartu-isi dsb-kosong">
                    <span class="dsb-kosong-ikon"><i class="bi bi-truck"></i></span>
                    <p class="dsb-kosong-judul">Data penyewaan tidak bisa ditampilkan</p>
                    <p class="dsb-kosong-ket">
                        Nomornya mungkin sudah dihapus, atau alamatnya disalin dari catatan lama.
                    </p>
                    <a href="{{ route('admin.orcha.penyewaan') }}" class="dsb-tombol is-lembut mt-3">
                        <i class="bi bi-arrow-left"></i><span>Kembali ke daftar</span>
                    </a>
                </div>
            </div>
        @else

            {{-- ============ KEPALA ============
                 Isinya SIAPA dan APA: nama, kode, unit, dan chip apa saja yang
                 sudah termasuk tarif. Di kanannya satu benda saja — keadaan
                 pesanan. Perbuatannya pindah ke bilah di bawah kepala.

                 Riwayatnya bolak-balik dan sebaiknya ditulis apa adanya.
                 Tombolnya pernah berada di kartu terpisah, lalu dipindah KE
                 kepala karena kartu polos membuatnya berhimpit dengan nama
                 penyewa dan layout lama memaksa tiap .form-select setinggi
                 48px. Sekarang dipisah lagi, atas permintaan pemilik proyek,
                 mengikuti Detail Pendaftaran Trip.

                 Keberatan yang dulu dipakai untuk menolak pemisahan —
                 "separuh kanan kepala menganga di sepanjang layar" — terjawab
                 bukan dengan menyatukan dua hal yang berbeda jenis, melainkan
                 dengan mengisinya: pemilih keadaan berdiri di sana, bertetangga
                 dengan chip-chip di kirinya, yang sama-sama menyatakan keadaan
                 dan bukan perbuatan. --}}
            <header class="dsb-hero">
                <div class="dsb-hero-teks">
                    <h1 class="dsb-salam">{{ $sewa['nama'] }}</h1>
                    <p class="dsb-hero-ket">
                        <span class="d-block">
                            <span class="orcha-kode">{{ $sewa['kode'] }}</span>
                            {{ data_get($sewa, 'kendaraan.nama') }} ·
                            {{ data_get($sewa, 'kendaraan.transmisi') }} ·
                            {{ $sewa['dengan_sopir'] ? 'dengan sopir' : 'lepas kunci' }} ·
                            {{ ($sewa['luar_kota'] ?? false) ? 'luar kota' : 'dalam kota' }}
                        </span>
                    </p>

                    @include('livewire.pages.admin.orcha.penyewaan.partials.termasuk')
                </div>

                {{-- Yang tinggal di kepala cuma KEADAAN, dan itu mengikuti
                     Detail Pendaftaran Trip persis: keadaan bukan perbuatan
                     sekali tekan melainkan sesuatu yang sedang berlaku, jadi
                     tetangganya yang benar lencana di kirinya — bukan tombol
                     Kwitansi. Labelnya ikut dibawa; tanpa label, kotak pilih
                     di sudut kanan kepala terbaca sebagai saringan. --}}
                <div class="dsb-hero-aksi sw-keadaan-kepala">
                    <span class="sw-keadaan">
                        <span class="orcha-label-kecil">Keadaan</span>
                        {{-- Warnanya mengikuti keadaan pesanan, sama seperti di
                             daftar sewa, supaya yang dilihat admin di kedua layar
                             benda yang sama. --}}
                        <select class="dsb-isian sw-status orcha-status-ringkas"
                            data-status="{{ $sewa['status'] }}"
                            wire:change="ubahStatus($event.target.value)">
                            @foreach ($pilihanStatus as $kunci => $label)
                                <option value="{{ $kunci }}" @selected($sewa['status'] === $kunci)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </span>
                </div>
            </header>

            {{-- ============ PERINGATAN SESUDAH DIUBAH ============

                 BUKAN galat: perubahannya sudah tersimpan. Ini hal yang jadi
                 usang karenanya — modal ke vendor yang sengaja tidak ikut
                 dihitung ulang, jadwal yang kini bentrok, tenggat yang
                 bergeser sesudah unitnya diserahkan.

                 Di halaman, bukan lewat toast: kalimat sepanjang ini tidak
                 akan terbaca sampai habis dalam popup yang menutup sendiri,
                 dan yang hilang justru angka yang salah di laporan. --}}
            @if ($peringatanUbah)
                <div class="dsb-kartu sw-ingat">
                    <div class="dsb-kartu-isi">
                        @foreach ($peringatanUbah as $satu)
                            <div class="orcha-alasan orcha-alasan-sedang sw-ingat-baris">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                <div>
                                    <strong>{{ $satu['pesan'] ?? '' }}</strong>
                                    @if (($satu['pesanan'] ?? []) !== [])
                                        <div class="sw-ingat-ket">
                                            Bentrok dengan:
                                            @foreach ($satu['pesanan'] as $bentrok)
                                                <span class="orcha-kode">{{ $bentrok['kode'] ?? '—' }}</span>@if (! $loop->last), @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        <div class="sw-ingat-aksi">
                            <button type="button" class="dsb-tombol is-lembut"
                                style="--ikon: #64748b" wire:click="tutupPeringatanUbah">
                                <i class="bi bi-check2"></i><span>Sudah saya periksa</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ============ UBAH PESANAN ============

                 Di halaman, bukan dialog mengapung: yang diubah sering baru
                 jelas sesudah membaca ulang jadwal dan vendornya di bawah,
                 dan dialog yang menutupi halaman memaksa admin menutupnya
                 untuk mengingat apa yang sedang ia ubah. --}}
            @if ($borangUbah)
                <div class="dsb-kartu sw-ubah">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-pencil-square"></i></span>
                            <div>
                                <div class="dsb-kartu-judul">Ubah pesanan {{ $sewa['kode'] ?? '' }}</div>
                                <div class="dsb-kartu-sub">
                                    Unitnya tidak bisa ditukar di sini — unit lain berarti tarif,
                                    vendor, dan modal lain sekaligus. Untuk itu pakai pencarian vendor.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        <div class="row g-3">
                            {{-- Seksi berjudul, bukan garis telanjang.

                                 Lima belas medan berderet tanpa penanda apa pun
                                 terbaca sebagai satu tumpukan: yang mencari
                                 "jam mulai" memindai semuanya. Judulnya memakai
                                 bentuk yang sudah dipakai halaman ini (eyebrow
                                 huruf kecil renggang), jadi tidak ada bahasa
                                 rupa baru yang harus dipelajari. --}}
                            <div class="col-12"><div class="sw-seksi">Penyewa</div></div>

                            <div class="col-12 col-lg-5">
                                <label class="dsb-label">Nama penyewa <span class="dsb-wajib">*</span></label>
                                <input type="text" class="dsb-isian @error('ubah.nama') is-galat @enderror"
                                    wire:model="ubah.nama" value="{{ $ubah['nama'] ?? '' }}">
                                @error('ubah.nama')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="dsb-label">Nomor WhatsApp <span class="dsb-wajib">*</span></label>
                                <input type="text" class="dsb-isian @error('ubah.whatsapp') is-galat @enderror"
                                    wire:model="ubah.whatsapp" value="{{ $ubah['whatsapp'] ?? '' }}">
                                @error('ubah.whatsapp')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-sm-6 col-lg-3">
                                <label class="dsb-label">Email <span class="text-muted fw-normal">(opsional)</span></label>
                                <input type="email" class="dsb-isian @error('ubah.email') is-galat @enderror"
                                    wire:model="ubah.email" value="{{ $ubah['email'] ?? '' }}">
                                @error('ubah.email')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12"><div class="sw-seksi">Jadwal &amp; tarif</div></div>

                            <div class="col-12 col-sm-6 col-lg-3">
                                <label class="dsb-label">Tanggal mulai <span class="dsb-wajib">*</span></label>
                                <input type="date" class="dsb-isian @error('ubah.tanggal_mulai') is-galat @enderror"
                                    wire:model="ubah.tanggal_mulai" value="{{ $ubah['tanggal_mulai'] ?? '' }}">
                                @error('ubah.tanggal_mulai')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-sm-6 col-lg-2">
                                <label class="dsb-label">Jam mulai <span class="dsb-wajib">*</span></label>
                                <input type="time" class="dsb-isian @error('ubah.jam_mulai') is-galat @enderror"
                                    wire:model="ubah.jam_mulai" value="{{ $ubah['jam_mulai'] ?? '' }}">
                                @error('ubah.jam_mulai')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-sm-6 col-lg-3">
                                <label class="dsb-label">Satuan <span class="dsb-wajib">*</span></label>
                                <select class="dsb-isian" wire:model="ubah.satuan">
                                    @foreach ($pilihanSatuan as $kunci => $label)
                                        <option value="{{ $kunci }}" @selected(($ubah['satuan'] ?? '') === (string) $kunci)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-sm-6 col-lg-2">
                                <label class="dsb-label">Lama <span class="dsb-wajib">*</span></label>
                                <input type="number" min="1" max="30"
                                    class="dsb-isian @error('ubah.durasi') is-galat @enderror"
                                    wire:model="ubah.durasi" value="{{ $ubah['durasi'] ?? '' }}">
                                @error('ubah.durasi')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-lg-2">
                                <label class="dsb-label">Transmisi</label>
                                <select class="dsb-isian" wire:model="ubah.transmisi">
                                    @foreach (['Manual', 'Matic'] as $t)
                                        <option value="{{ $t }}" @selected(($ubah['transmisi'] ?? '') === $t)>{{ $t }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12"><div class="sw-seksi">Jemput &amp; antar</div></div>

                            <div class="col-12 col-lg-6">
                                <label class="dsb-label">Titik jemput <span class="dsb-wajib">*</span></label>
                                <input type="text" class="dsb-isian @error('ubah.lokasi_antar') is-galat @enderror"
                                    wire:model="ubah.lokasi_antar" value="{{ $ubah['lokasi_antar'] ?? '' }}">
                                @error('ubah.lokasi_antar')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-lg-6">
                                <label class="dsb-label">
                                    Titik kembali <span class="text-muted fw-normal">(kosong = sama dengan jemput)</span>
                                </label>
                                <input type="text" class="dsb-isian @error('ubah.lokasi_kembali') is-galat @enderror"
                                    wire:model="ubah.lokasi_kembali" value="{{ $ubah['lokasi_kembali'] ?? '' }}">
                                @error('ubah.lokasi_kembali')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            {{-- Dua pilihan dan Tujuan dalam SATU bilah selebar
                                 kartunya.

                                 Dulu keduanya kolom col-lg-6 terpisah, dan itu
                                 meninggalkan lubang yang paling terlihat di layar
                                 ini: pada sewa lepas kunci SELURUH separuh kanan
                                 kosong, pada sewa bersopir ada ±570px hampa antara
                                 "Keluar kota" dan medan Tujuan. Sebagai bilah, dua
                                 pilihannya menyusut ke isinya dan Tujuan memakan
                                 sisanya — berapa pun lebar kartunya.

                                 Tujuan hanya berarti pada sewa bersopir: pada lepas
                                 kunci unitnya diserahkan dan penyewa pergi ke mana
                                 saja, dan Orcha membuangnya sendiri. Dulu ia cuma
                                 LENYAP; sekarang tempatnya diisi kalimat yang
                                 menjelaskan kenapa — hilang tanpa sebab membuat
                                 admin mengira borangnya yang rusak. --}}
                            <div class="col-12">
                                <div class="sw-bilah-pilih">
                                    <label class="sw-pilih">
                                        <input type="checkbox" wire:model.live="ubah.dengan_sopir"
                                            @checked($ubah['dengan_sopir'] ?? false)>
                                        <span>Pakai sopir</span>
                                    </label>
                                    <label class="sw-pilih">
                                        <input type="checkbox" wire:model="ubah.luar_kota"
                                            @checked($ubah['luar_kota'] ?? false)>
                                        <span>Keluar kota</span>
                                    </label>

                                    @if ($ubah['dengan_sopir'] ?? false)
                                        <div class="sw-pilih-tujuan">
                                            <label class="dsb-label" for="ubah-tujuan">
                                                Tujuan <span class="text-muted fw-normal">(opsional)</span>
                                            </label>
                                            <input id="ubah-tujuan" type="text"
                                                class="dsb-isian @error('ubah.tujuan') is-galat @enderror"
                                                wire:model="ubah.tujuan" value="{{ $ubah['tujuan'] ?? '' }}"
                                                placeholder="Mis. Bali, lewat Probolinggo">
                                        </div>
                                        @error('ubah.tujuan')<div class="dsb-galat sw-pilih-galat">{{ $message }}</div>@enderror
                                    @else
                                        <p class="sw-pilih-ket">
                                            Lepas kunci: unitnya diserahkan dan penyewa pergi sendiri,
                                            jadi tujuannya tidak ditanyakan.
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="col-12"><div class="sw-seksi">Catatan</div></div>

                            <div class="col-12 col-lg-6">
                                <label class="dsb-label">Catatan penyewa</label>
                                <textarea class="dsb-isian sw-catatan-ubah" rows="3" wire:model="ubah.catatan"
                                    placeholder="Mis. tolong mobilnya yang bersih">{{ $ubah['catatan'] ?? '' }}</textarea>
                                <p class="sw-bantu">Ini yang DITULIS penyewa, dan ia bisa membacanya lagi.</p>
                            </div>

                            <div class="col-12 col-lg-6">
                                <label class="dsb-label">Catatan internal</label>
                                {{-- Contohnya pindah ke placeholder, dan itu mengerjakan
                                     dua hal sekaligus: keterangannya jadi satu baris —
                                     sama dengan tetangganya, jadi dasar kedua kolom rata,
                                     dulu bergerigi karena yang ini dua baris — dan kotak
                                     yang kosong tidak lagi menganga tanpa petunjuk. --}}
                                <textarea class="dsb-isian sw-catatan-ubah" rows="3" wire:model="ubah.catatan_internal"
                                    placeholder="Mis. pernah telat 2 hari, minta jaminan KTP asli">{{ $ubah['catatan_internal'] ?? '' }}</textarea>
                                <p class="sw-bantu">Hanya untuk admin — penyewa tidak pernah melihatnya.</p>
                            </div>

                            <div class="col-12 sw-kaki-borang">
                                <p class="sw-kaki-ket">
                                    Modal ke vendor TIDAK ikut dihitung ulang — itu angka yang
                                    Anda sepakati sendiri. Kalau lamanya berubah, periksa lagi
                                    modalnya.
                                </p>
                                <div class="sw-kaki-aksi">
                                    <button type="button" class="dsb-tombol is-lembut"
                                        style="--ikon: #64748b" wire:click="tutupFormulirUbah">
                                        <i class="bi bi-x-lg"></i><span>Batal</span>
                                    </button>
                                    <button type="button" class="dsb-tombol is-utama"
                                        wire:click="simpanUbah" wire:target="simpanUbah"
                                        wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="simpanUbah" class="sw-lipat">
                                            <i class="bi bi-check-lg"></i><span>Simpan perubahan</span>
                                        </span>
                                        {{-- Tanpa kelas, dan itu bukan kelupaan — lihat
                                             catatan .sw-lipat di gayanya. --}}
                                        <span wire:loading wire:target="simpanUbah">
                                            <span class="spinner-border spinner-border-sm me-2" role="status"
                                                aria-hidden="true"></span>Menyimpan…
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Pesanan yang SUDAH batal menyebut sebabnya di sini.

                 Tanpa pita ini, alasan yang susah payah diminta saat
                 membatalkan tidak pernah terbaca lagi oleh siapa pun yang
                 membuka pesanannya — dan admin berikutnya menelepon vendor
                 untuk menanyakan hal yang sudah tercatat. --}}
            @if (($sewa['status'] ?? '') === 'batal' && ($sewa['alasan_pembatalan_label'] ?? null))
                <div class="orcha-alasan orcha-alasan-tinggi sw-batal-pita">
                    <i class="bi bi-x-octagon-fill"></i>
                    <div>
                        <strong>Dibatalkan — {{ $sewa['alasan_pembatalan_label'] }}</strong>
                        @if ($sewa['catatan_pembatalan'] ?? null)
                            <div class="sw-batal-ket">{{ $sewa['catatan_pembatalan'] }}</div>
                        @endif
                        @if ($sewa['dibatalkan_pada'] ?? null)
                            <div class="sw-batal-ket">
                                {{ \Illuminate\Support\Carbon::parse($sewa['dibatalkan_pada'])->locale('id')->translatedFormat('j F Y, H:i') }}
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- ============ ALASAN PEMBATALAN ============

                 Memilih "Batal" di kotak keadaan membuka borang ini, bukan
                 langsung membatalkan. Status batal yang terpasang tanpa satu
                 kata pun membuat pertanyaan tiga bulan kemudian tidak bisa
                 dijawab — dan yang dicari saat itu bukan satu pesanan
                 melainkan POLANYA: vendor yang sering membatalkan karena
                 unitnya ternyata tidak ada.

                 Di SINI, bukan di dialog mengapung: alasannya sering baru
                 jelas setelah membaca ulang jadwal dan vendornya, dan dialog
                 yang menutupi halaman memaksa admin menutupnya untuk
                 mengingat apa yang sedang ia batalkan. --}}
            @if ($borangBatal)
                <div class="dsb-kartu sw-batal">
                    <div class="dsb-kartu-isi">
                        <div class="orcha-alasan orcha-alasan-tinggi sw-batal-kepala">
                            <i class="bi bi-x-octagon-fill"></i>
                            <div>
                                <strong>Batalkan {{ $sewa['kode'] ?? 'pesanan ini' }}?</strong>
                                <div class="sw-batal-ket">
                                    Pesanannya tetap tersimpan dan tetap muncul di laporan —
                                    yang berubah keadaannya. Bisa dihidupkan kembali, dan
                                    alasannya ikut tercabut kalau itu terjadi.
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-12 col-lg-5">
                                <label class="dsb-label">Kenapa dibatalkan <span class="dsb-wajib">*</span></label>
                                <select class="dsb-isian @error('batal.alasan') is-galat @enderror"
                                    wire:model="batal.alasan">
                                    <option value="" @selected(($batal['alasan'] ?? '') === '')>— pilih alasan —</option>
                                    @foreach ($pilihanAlasanBatal as $kunci => $label)
                                        <option value="{{ $kunci }}" @selected(($batal['alasan'] ?? '') === (string) $kunci)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('batal.alasan')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-lg-7">
                                <label class="dsb-label">
                                    Keterangan <span class="text-muted fw-normal">(opsional)</span>
                                </label>
                                <input type="text" class="dsb-isian @error('batal.catatan') is-galat @enderror"
                                    wire:model="batal.catatan" value="{{ $batal['catatan'] ?? '' }}"
                                    placeholder="mis. vendor bilang Avanza-nya sedang dipakai">
                                @error('batal.catatan')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 sw-kaki-borang">
                                <p class="sw-kaki-ket">
                                    Alasannya dipakai menjawab pertanyaan yang baru muncul
                                    berbulan kemudian — bukan sekarang.
                                </p>
                                <div class="sw-kaki-aksi">
                                    <button type="button" class="dsb-tombol is-lembut"
                                        style="--ikon: #64748b" wire:click="tutupFormulirBatal">
                                        <i class="bi bi-arrow-left"></i><span>Jangan jadi</span>
                                    </button>
                                    <button type="button" class="dsb-tombol is-bahaya"
                                        wire:click="batalkan" wire:target="batalkan"
                                        wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="batalkan" class="sw-lipat">
                                            <i class="bi bi-x-octagon"></i><span>Ya, batalkan</span>
                                        </span>
                                        {{-- Tanpa kelas, dan itu bukan kelupaan — lihat
                                             catatan .sw-lipat di gayanya. --}}
                                        <span wire:loading wire:target="batalkan">
                                            <span class="spinner-border spinner-border-sm me-2" role="status"
                                                aria-hidden="true"></span>Membatalkan…
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ============ BILAH PERBUATAN ============
                 Kartunya sendiri, di bawah kepala — bentuk yang sama dengan
                 Detail Pendaftaran Trip dan layar Pembagian, lewat kelas
                 bersama .orcha-bilah supaya ketiganya tidak menjawab
                 pertanyaan yang sama dengan tiga cara berbeda.

                 Permintaan pemilik proyek. Perlu dicatat bahwa ini MEMBALIK
                 keputusan sebelumnya — tombolnya memang pernah dipindah dari
                 kartu terpisah KE kepala, dan keberatan waktu itu: "separuh
                 kanan kepala menganga di sepanjang layar". Keberatan itu
                 sekarang terjawab oleh isi, bukan oleh menyatukan dua hal
                 yang berbeda jenis: pemilih keadaan yang mengisinya.

                 Bilah, bukan kartu berjudul: padding rendah, tanpa kepala,
                 isinya perbuatan saja. Kartu berjudul memberi sederet tombol
                 bobot yang sama dengan kartu yang berisi angka. --}}
            <div class="dsb-kartu orcha-bilah sw-bilah">
                <div class="orcha-bilah-isi">
                    <a href="{{ route('admin.orcha.penyewaan') }}" wire:navigate
                        class="dsb-tombol is-lembut" style="--ikon: #64748b">
                        <i class="bi bi-arrow-left"></i><span>Kembali</span>
                    </a>

                    {{-- Mengubah pesanannya. Duduk di bilah perbuatan, bukan
                         di kepala: ia satu jenis dengan Kwitansi dan Jejak —
                         hal yang dilakukan TERHADAP pesanan ini — sementara
                         kepala hanya memuat keadaannya.

                         Tidak terbit untuk pesanan BATAL: catatan pesanan
                         batal adalah buktinya, dan bukti yang masih bisa
                         ditulis ulang bukan bukti. Tombolnya hilang supaya
                         tidak ada yang mencoba; yang benar-benar menolaknya
                         komponen ini dan orcha (422), bukan hilangnya
                         tombol ini. --}}
                    @if ($bisaDiubah)
                        <button type="button" class="dsb-tombol is-lembut"
                            style="--ikon: #7c3aed" wire:click="bukaFormulirUbah">
                            <i class="bi bi-pencil-square"></i><span>Ubah pesanan</span>
                        </button>
                    @endif

                    {{-- Membuka pilihan pesan, bukan langsung melompat ke
                         percakapan kosong. Tautannya pun bukan wa.me: lewat
                         wa.me, emoji dan sebagian tanda baca sampai dalam
                         keadaan rusak tanpa admin pernah tahu. --}}
                    <button type="button" class="dsb-tombol is-aman"
                        onclick="orchaBukaLembar('pilihanWa')">
                        <i class="bi bi-whatsapp"></i><span class="sw-kata-panjang">Hubungi Penyewa</span><span class="sw-kata-pendek">Penyewa</span>
                    </button>

                    {{-- Hanya muncul bila vendornya sudah dicatat: tombol yang
                         membuka daftar kosong mengajari admin bahwa menekannya
                         tidak ada gunanya, dan sesudah itu ia tidak ditekan lagi
                         pada hari ia berisi. --}}
                    @if (data_get($sewa, 'vendor.kontak'))
                        <button type="button" class="dsb-tombol is-lembut" style="--ikon: #b45309"
                            onclick="orchaBukaLembar('pilihanWaVendor')">
                            <i class="bi bi-building"></i><span class="sw-kata-panjang">Hubungi Vendor</span><span class="sw-kata-pendek">Vendor</span>
                        </button>
                    @endif

                    {{-- Nota akhir bisa diunduh kapan saja: sebelum unit kembali
                         isinya estimasi sewa, sesudahnya total termasuk denda. --}}
                    <a href="{{ route('admin.orcha.penyewaan.kwitansi', $penyewaanId) }}"
                        class="dsb-tombol is-lembut" style="--ikon: #0284c7"
                        title="Kwitansi / nota akhir sewa">
                        <i class="bi bi-receipt"></i>
                        <span>{{ $sewa['dikembalikan_pada'] ? 'Nota Akhir' : 'Kwitansi' }}</span>
                    </a>

                    {{-- Jalan ke jejak pesanan INI, bukan ke seluruh jejak:
                         kodenya dibawa di alamat, jadi yang terbuka sudah
                         tersaring. --}}
                    <a href="{{ route('admin.orcha.jejak-audit', ['kode' => $sewa['kode']]) }}"
                        class="dsb-tombol is-lembut" style="--ikon: #7c3aed"
                        title="Siapa mengubah apa pada pesanan ini">
                        <i class="bi bi-clock-history"></i><span>Jejak</span>
                    </a>
                </div>
            </div>

            {{-- Enam angka yang menentukan percakapan dengan penyewa — dan,
                 sejak modal dicatat, juga percakapan dengan diri sendiri soal
                 apakah sewa ini pantas diambil lagi lain kali.

                 Barisnya k-4, tiga per baris: dua baris penuh tanpa lubang.
                 Dengan k-3 yang lama, enam ubin berarti empat di baris pertama
                 dan dua di baris kedua, menyisakan separuh baris kosong. --}}
            @php
                $adaModal = ($sewa['modal'] ?? null) !== null;
                $untung = $sewa['untung'] ?? null;
            @endphp
            <div class="dsb-rak dsb-bagian">
                @foreach ([
                    ['Biaya sewa', $rp($sewa['estimasi_biaya']), 'bi-cash', '#0f766e', false],

                    /*
                     | Modal dan untung yang BELUM DICATAT disebut apa adanya,
                     | bukan ditulis "Rp 0". Nol berarti gratis, dan untung
                     | sebesar seluruh harga sewa adalah angka yang akan
                     | dipercaya karena tampil seperti hasil hitungan.
                     */
                    ['Modal ke vendor', $adaModal ? $rp($sewa['modal']) : 'Belum dicatat',
                        'bi-wallet2', $adaModal ? '#b45309' : '#94a3b8', ! $adaModal],
                    ['Untung kotor', $untung === null
                        ? 'Belum diketahui'
                        : $rp($untung).(($sewa['margin_persen'] ?? null) !== null
                            ? ' · '.$sewa['margin_persen'].'%' : ''),
                        'bi-graph-up-arrow',
                        $untung === null ? '#94a3b8' : ($untung < 0 ? '#b91c1c' : '#047857'),
                        $untung === null],

                    ['Total denda', $rp($sewa['total_denda'] ?? 0), 'bi-exclamation-triangle',
                        ($sewa['total_denda'] ?? 0) > 0 ? '#b45309' : '#64748b', false],
                    ['Total tagihan', $rp($sewa['total_tagihan'] ?? 0), 'bi-receipt', '#4f46e5', false],

                    /*
                     | "Tepat waktu" TIDAK ditandai kosong, walaupun ia kata
                     | bukan angka: itu jawabannya, bukan ketiadaan jawaban.
                     | Yang diredam hanya yang belum diketahui.
                     */
                    ['Keterlambatan', ($sewa['terlambat'] ?? false)
                        ? \App\Support\LamaTerlambat::ringkas((int) ($sewa['terlambat_menit'] ?? 0))
                        : 'Tepat waktu', 'bi-hourglass-split',
                        ($sewa['terlambat'] ?? false) ? '#b91c1c' : '#047857', false],
                ] as [$label, $nilai, $ikon, $warna, $belumAda])
                    <article class="dsb-stat k-4" style="--c: {{ $warna }}">
                        <span class="dsb-ikon"><i class="bi {{ $ikon }}"></i></span>
                        <span class="dsb-stat-label">{{ $label }}</span>
                        {{-- Yang belum ada ditulis lebih kecil dan lebih redup.
                             Kalimatnya tetap — "Rp 0" di sini berarti gratis, dan
                             untung sebesar seluruh harga sewa akan dipercaya karena
                             tampil seperti hasil hitungan. Yang berubah cuma
                             bobotnya: "Belum dicatat" setebal dan sebesar
                             "Rp 15.000.000" terbaca sebagai nilai, dan deretan enam
                             ubin kehilangan mana yang berisi angka. --}}
                        <span class="dsb-stat-nilai {{ $belumAda ? 'sw-belum-ada' : '' }}">{{ $nilai }}</span>

                        {{-- Pembanding, hanya di ubin untung dan hanya bila ADA
                             pembandingnya. Persentase sendirian tidak bisa dinilai:
                             28,6% itu bagus atau pas-pasan tergantung biasanya berapa.

                             Diam saat rata-ratanya belum ada — menampilkan "0%"
                             sebagai patokan justru membuat sewa apa pun terbaca
                             luar biasa. --}}
                        @if ($label === 'Untung kotor'
                            && $marginRataRata !== null
                            && ($sewa['margin_persen'] ?? null) !== null)
                            @php
                                $selisih = round($sewa['margin_persen'] - $marginRataRata, 1);
                            @endphp
                            <span class="dsb-stat-ket">
                                <i class="bi {{ $selisih >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                                <span>
                                    {{ $selisih >= 0 ? '+' : '' }}{{ $selisih }} poin dari rata-rata
                                    ({{ $marginRataRata }}%)
                                </span>
                            </span>
                        @endif
                    </article>
                @endforeach
            </div>

            {{-- ============ VENDOR & MODAL ============
                 Orcha belum punya kendaraan sendiri: unitnya dicarikan ke
                 vendor begitu ada yang memesan. Sampai sekarang kenyataan itu
                 tidak ada di layar mana pun — admin yang ditanya "unit ini
                 dari siapa" harus bertanya ke orang, dan saat unit kembali
                 lecet tidak ada catatan siapa yang perlu dikabari. --}}

            {{-- ============ TAB ============

                 Satu bagian di layar, bukan gulungan empat ribu piksel. Di
                 390px halaman ini 4242px tinggi; admin yang mencari satu angka
                 harus melewati enam kartu yang tidak ia perlukan.

                 Bentuknya menyalin layar Pendaftaran Trip, bukan mengarang
                 sendiri: kendali bersegmen yang MENGISI lebar, grid dengan
                 minmax(0, 1fr) — bukan flex: 1, karena anak flex punya
                 min-width: auto dan nama terpanjang menolak menyempit,
                 sehingga kolomnya berhenti sama lebar.

                 Ditandai lewat x-show (display:none), BUKAN opacity: panel
                 yang disembunyikan dengan opacity tetap memakan tinggi, dan
                 halamannya tidak pernah memendek. --}}
            @php
                $tabSewa = [
                    ['uang', 'Uang', 'bi-cash-coin', 'Uang'],
                    ['unit', 'Unit & Serah Terima', 'bi-truck-front', 'Unit'],
                    ['penyewa', 'Penyewa', 'bi-person-vcard', 'Penyewa'],
                ];
            @endphp

            <div class="sw-tab-bilah">
                <div class="sw-tab-deret" role="tablist">
                    @foreach ($tabSewa as $satu)
                        <button type="button" class="sw-tab" role="tab"
                            x-bind:class="{ 'is-aktif': tab === '{{ $satu[0] }}' }"
                            x-bind:aria-selected="tab === '{{ $satu[0] }}'"
                            x-on:click="tab = '{{ $satu[0] }}'">
                            <i class="bi {{ $satu[2] }}"></i>
                            <span class="sw-tab-panjang">{{ $satu[1] }}</span>
                            <span class="sw-tab-pendek">{{ $satu[3] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="dsb-rak dsb-bagian" x-show="tab === 'uang'" x-cloak>
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-building"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Vendor &amp; Modal</h2>
                                <span class="dsb-kartu-sub">
                                    Dari mana unitnya dicarikan, dan berapa yang dibayarkan ke sana.
                                </span>
                            </div>
                        </div>

                        @if (! ($sewa['milik_sendiri'] ?? false) && ! $borangVendor)
                            <button type="button" class="dsb-tombol is-lembut" style="--ikon: #b45309"
                                wire:click="bukaBorangVendor">
                                <i class="bi bi-pencil-square"></i><span>Catat</span>
                            </button>
                        @endif
                    </div>

                    <div class="dsb-kartu-isi">
                        @if ($sewa['milik_sendiri'] ?? false)
                            {{-- Unit milik sendiri tidak punya vendor, dan layar ini
                                 tidak boleh terus menagih admin mengisinya. --}}
                            <div class="orcha-alasan orcha-alasan-tenang mb-0">
                                <i class="bi bi-house-check"></i>
                                Unit ini milik Orcha sendiri, jadi tidak ada vendor yang perlu dicatat.
                            </div>
                        @elseif ($borangVendor)
                            <div class="row g-3">
                                <div class="col-12 col-lg-6">
                                    <label class="dsb-label">Vendor pemasok unit</label>
                                    <select class="dsb-isian" wire:model="vendorId">
                                        <option value="" @selected($this->vendorId === '')>— belum ditentukan —</option>
                                        {{-- TIDAK lagi dikelompokkan "armada" lawan "lain".

                                             Pengelompokan itu lahir saat daftarnya masih satu
                                             tabel dengan vendor RAB — katering, tiket masuk, dan
                                             asuransi berebut tempat dengan pemilik armada. Sejak
                                             vendor sewa dipisah (22 Des 2026) seluruh isinya
                                             pemilik armada, jadi optgroup "Vendor lain" menamai
                                             mereka dengan sebutan yang salah.

                                             Dan ia sudah RUSAK diam-diam: daftarVendorOrcha()
                                             tidak lagi mengirim kunci `armada`, sehingga
                                             where('armada', true) selalu kosong dan
                                             where('armada', false) menampung semuanya hanya
                                             karena null == false pada perbandingan longgar.
                                             Satu perbandingan yang diperketat, dan SELURUH opsi
                                             vendor lenyap tanpa satu pun galat. --}}
                                        @php
                                            $vSemua = collect($daftarVendor);

                                            /*
                                             | Rekam jejak di teks opsinya sendiri.
                                             |
                                             | Di dalam sebuah opsi hanya teks yang dirender, jadi
                                             | keterangannya ikut di baris yang sama — bukan di
                                             | panel terpisah di bawah select. Panel itu sempat
                                             | dipertimbangkan dan dibuang: vendorId terikat
                                             | wire:model BIASA (bukan .live), jadi panelnya baru
                                             | ikut berubah setelah borang disimpan — ia akan
                                             | memperlihatkan rekam jejak vendor LAMA sementara
                                             | yang terpilih di layar sudah vendor lain.
                                             */
                                            $jejakVendor = function (array $v): string {
                                                if (($v['pesanan'] ?? null) === null) {
                                                    return '';
                                                }

                                                if ($v['pesanan'] === 0) {
                                                    return ' · belum pernah dipakai';
                                                }

                                                $teks = ' · '.$v['pesanan'].'× dipakai';

                                                // Margin null berarti "belum bisa dihitung" —
                                                // modalnya belum pernah dicatat. Menuliskannya
                                                // 0% membuat vendor yang belum tercatat terbaca
                                                // sebagai vendor paling merugi.
                                                if (($v['margin'] ?? null) !== null) {
                                                    $teks .= ', untung '.rtrim(rtrim(number_format($v['margin'], 1, ',', '.'), '0'), ',').'%';
                                                } else {
                                                    $teks .= ', modal belum dicatat';
                                                }

                                                return $teks;
                                            };

                                            /*
                                             | Nonaktif dilumpuhkan, KECUALI yang sedang terpasang.
                                             |
                                             | Vendor yang sudah tidak bekerja sama tidak boleh
                                             | dipilih lagi — tetapi pesanan lama yang memang
                                             | memakainya harus tetap punya opsinya. Tanpa
                                             | pengecualian ini <select> kehilangan nilai
                                             | terpilihnya, peramban jatuh ke "belum ditentukan",
                                             | dan menyimpan borang MENGHAPUS vendor yang
                                             | sebenarnya memasok unit itu.
                                             */
                                            $lumpuh = fn (array $v): bool => ! ($v['aktif'] ?? true)
                                                && (string) $this->vendorId !== (string) $v['id'];

                                            /*
                                             | Berapa unit yang terdaftar padanya.
                                             |
                                             | Nol berarti vendor itu tidak akan pernah muncul di
                                             | "Vendor yang punya unit ini" di bawah — ia masih
                                             | bisa dipilih di sini, tetapi harganya belum
                                             | diketahui aplikasi, jadi modalnya harus diketik
                                             | tangan. Disebut di teks opsinya supaya pilihan itu
                                             | dibuat sadar, bukan ditemukan belakangan sebagai
                                             | kartu pilihan vendor yang tetap kosong.
                                             */
                                            $unitVendor = function (array $v): string {
                                                $unit = $v['unit'] ?? null;

                                                if ($unit === null) {
                                                    return '';
                                                }

                                                return $unit === 0
                                                    ? ' · belum ada harga unit'
                                                    : ' · '.$unit.' unit berharga';
                                            };
                                        @endphp
                                        @foreach ($vSemua as $v)
                                            <option value="{{ $v['id'] }}" @selected((string) $this->vendorId === (string) $v['id']) @disabled($lumpuh($v))>
                                                {{ $v['nama'] }}{{ ($v['aktif'] ?? true) ? '' : ' (nonaktif)' }}{{ $unitVendor($v) }}{{ $jejakVendor($v) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    {{-- Menunjuk menu VENDOR SEWA, bukan menu Vendor.

                                         Sejak kedua daftar dipisah, menambahkan vendor di menu
                                         Vendor tidak akan pernah memunculkannya di kotak ini —
                                         itu daftar katering, tiket, dan asuransi untuk paket
                                         wisata. Petunjuk yang menyuruh ke sana membuat admin
                                         mengerjakan sesuatu yang tidak bisa berhasil, lalu
                                         menyimpulkan kotak pilih ini yang rusak. --}}
                                    <div class="sw-bantu">
                                        Angka di samping nama = berapa unit yang harganya sudah
                                        didaftarkan, lalu rekam jejaknya di sewa kendaraan: berapa
                                        kali dipakai dan untungnya berapa persen. Pesanan yang
                                        batal tidak ikut dihitung.
                                        Belum ada di daftar? Tambahkan dulu di
                                        <a href="{{ route('admin.orcha.vendor-sewa') }}" wire:navigate>Vendor Sewa</a>.
                                    </div>
                                </div>

                                <div class="col-12 col-lg-6">
                                    <label class="dsb-label">Modal dibayarkan ke vendor</label>
                                    <div class="orcha-rupiah">
                                        <input type="text" inputmode="numeric" class="dsb-isian orcha-uang"
                                            wire:model.blur="modal" placeholder="Kosongkan bila belum tahu">
                                    </div>
                                    {{-- Kosong dan nol dibedakan, dan bedanya disebut
                                         supaya admin tidak mengisi 0 untuk "belum tahu". --}}
                                    <div class="sw-bantu">
                                        Dikosongkan berarti <strong>belum dicatat</strong>; diisi 0 berarti
                                        unitnya benar-benar gratis.
                                    </div>
                                </div>

                                {{-- Saran dari katalog unitnya: angka pembanding SEBELUM
                                     menelepon vendor. Sebelumnya borang ini terbuka kosong
                                     dan apa pun yang diketik di situ tidak bisa dibandingkan
                                     dengan apa pun. --}}
                                @php
                                    $saranModal = $data['saran_modal'] ?? null;

                                    /*
                                     | Keterangannya dirangkai di PHP, bukan lewat @if beruntun
                                     | di dalam kalimat.
                                     |
                                     | Bentuk itu sudah dicoba dan RUSAK: Blade tidak mengenali
                                     | `@endif@if` yang berdempetan tanpa spasi — yang pertama
                                     | terkompilasi, sisanya tinggal sebagai teks harfiah, dan
                                     | halamannya mati dengan "unexpected end of file, expecting
                                     | endif". php -l pada berkas blade TIDAK menangkapnya;
                                     | yang menangkap adalah php -l pada hasil kompilasinya.
                                     */
                                    $saranSyarat = collect([
                                        $data['durasi_label'] ?? null,
                                        ! empty($data['luar_kota']) ? 'luar kota' : null,
                                        ! empty($data['dengan_sopir']) ? 'dengan sopir' : null,
                                    ])->filter()->implode(', ');
                                @endphp
                                @if (is_array($saranModal) && ($saranModal['jumlah'] ?? null) !== null)
                                    <div class="col-12">
                                        <div class="sw-saran">
                                            <div class="sw-saran-isi">
                                                <span class="sw-saran-judul">Menurut katalog unit ini</span>
                                                <b>Rp {{ number_format((int) $saranModal['jumlah'], 0, ',', '.') }}</b>
                                                <span class="sw-saran-ket">
                                                    untuk {{ $saranSyarat !== '' ? $saranSyarat : 'masa sewa ini' }}.
                                                    @if (! empty($saranModal['vendor']['nama']))
                                                        Unitnya tercatat milik
                                                        <strong>{{ $saranModal['vendor']['nama'] }}</strong>{{ ($saranModal['vendor']['aktif'] ?? true) ? '' : ' (sudah nonaktif)' }}.
                                                    @endif
                                                    {{-- Disebut supaya tombolnya tidak terbaca sebagai "simpan". --}}
                                                    Ini perkiraan, bukan kesepakatan — angkanya masih bisa diubah.
                                                </span>
                                            </div>
                                            <button type="button" class="dsb-tombol is-lembut sw-saran-aksi"
                                                wire:click="pakaiSaranModal">
                                                <i class="bi bi-arrow-down-left-square"></i><span>Pakai angka ini</span>
                                            </button>
                                        </div>
                                    </div>
                                @endif

                {{-- Kaki borang: keterangan di kiri, tombol di kanan.

                     Dua bentuk sudah dicoba dan DUA-DUANYA berlubang, dan itu
                     sebabnya bentuk ketiga ini bukan selera:

                       rata kiri  → sisa 786px menganga di kanan Batal (1440px),
                                    1266px di 1920px — terukur, dan dipotret.
                       rata kanan → lubang yang sama pindah ke kiri. Dipotret juga.

                     Menggeser baris tidak pernah menutup lubang; yang menutupnya
                     MENGISI baris itu. Keterangannya flex: 1 1 240px, jadi ia
                     yang menyerap seluruh sisa lebar berapa pun layarnya, dan
                     tombolnya tetap berakhir di tepi kanan kartu.

                     Kalimatnya dipilih yang benar-benar menambah, bukan penyumbat
                     ruang: ia menyebut APA yang berubah setelah disimpan, dan itu
                     berbeda menurut keadaan pesanannya. --}}
                <div class="col-12 sw-kaki-borang">
                    <p class="sw-kaki-ket">
                        @if ($sewa['vendor_ditentukan'] ?? false)
                            Modal yang dicatat di sini yang dipakai menghitung untung kotor.
                        @else
                            Begitu vendornya dipilih dan disimpan, pesanan ini keluar dari
                            tab <strong>Belum ada vendor</strong>.
                        @endif
                    </p>
                    <div class="sw-kaki-aksi">
                                        <button type="button" class="dsb-tombol is-lembut"
                                            wire:click="tutupBorangVendor">
                                            <i class="bi bi-x-lg"></i><span>Batal</span>
                                        </button>
                                        <button type="button" class="dsb-tombol is-utama"
                                            wire:click="simpanVendor" wire:target="simpanVendor"
                                            wire:loading.attr="disabled">
                                            {{-- display:contents, bukan span biasa.

                                                 .dsb-tombol memberi jarak 8px antar ANAK-nya lewat
                                                 flex gap. Dibungkus satu <span>, ikon dan tulisan
                                                 berhenti jadi anak tombol — keduanya jadi isi span
                                                 itu, gap-nya tidak berlaku lagi, dan yang terbaca
                                                 "⤓Simpan" tanpa spasi. Terpotret pemilik proyek.
                                                 Pembungkusnya dibutuhkan wire:loading, jadi yang
                                                 dibuang BOBOT KOTAKNYA, bukan pembungkusnya. --}}
                                            <span class="sw-lipat" wire:loading.remove wire:target="simpanVendor">
                                                <i class="bi bi-save"></i><span>Simpan</span>
                                            </span>
                                            {{-- Yang INI sengaja tanpa .sw-lipat, dan itu bukan
                                                 kelupaan — lihat catatan di gayanya. --}}
                                            <span wire:loading wire:target="simpanVendor">
                                                <span class="spinner-border spinner-border-sm me-2"
                                                    role="status" aria-hidden="true"></span>Menyimpan…
                                            </span>
                                        </button>
                    </div>
                                </div>
                            </div>
                        @else
                            {{-- Empat baris strip TIDAK diterbitkan saat vendornya
                                 belum dicatat. Sebelumnya terbit, dan tepat di
                                 bawahnya berdiri keterangan yang mengatakan hal yang
                                 sama dengan kalimat penuh ("Unitnya belum dicarikan
                                 ke vendor mana pun") — jadi yang dibaca admin empat
                                 baris kosong dulu, baru kalimatnya. Baris kosong
                                 tidak menambah satu pun keterangan yang belum ada di
                                 kalimat itu; ia cuma menunda kalimatnya. --}}
                            @if ($sewa['vendor_ditentukan'] ?? false)
                            <div class="dsb-data">
                                @include('livewire.pages.admin.orcha.partials.baris-data', [
                                    'label' => 'Vendor pemasok',
                                    'nilai' => data_get($sewa, 'vendor.nama'),
                                    'tautan' => null,
                                ])
                                @include('livewire.pages.admin.orcha.partials.baris-data', [
                                    'label' => 'Kontak vendor',
                                    'nilai' => data_get($sewa, 'vendor.kontak'),
                                    'tautan' => null,
                                ])
                                @include('livewire.pages.admin.orcha.partials.baris-data', [
                                    'label' => 'Modal dibayarkan',
                                    'nilai' => $adaModal ? $rp($sewa['modal']) : null,
                                    'tautan' => null,
                                ])
                                @include('livewire.pages.admin.orcha.partials.baris-data', [
                                    'label' => 'Untung kotor',
                                    'nilai' => $untung === null ? null : $rp($untung),
                                    'tautan' => null,
                                ])
                            </div>
                            @endif

                            @unless ($sewa['vendor_ditentukan'] ?? false)
                                {{-- Pesanan yang unitnya tidak pernah dicarikan berakhir
                                     dibatalkan di hari H. Disebut di sini, bukan hanya
                                     dihitung di tab daftar. --}}
                                {{-- Tanpa mt-3, dan itu bukan kelalaian.

                                     Jarak itu dulu memisahkan notis ini dari empat baris data
                                     di atasnya. Baris-baris itu sekarang TIDAK terbit saat
                                     vendornya belum dicatat (mereka cuma empat strip yang
                                     mengatakan hal yang sama), jadi yang tersisa di atas notis
                                     tinggal garis kepala kartu — dan 16px tambahan di situ jadi
                                     pita kosong: terukur 38px dari garis kepala ke notis,
                                     sementara borang di keadaan lain cuma 22px. Pemilik proyek
                                     memotretnya sebagai "space kosong". --}}
                                <div class="orcha-alasan orcha-alasan-sedang mb-0 d-flex gap-2 align-items-start">
                                    <i class="bi bi-exclamation-circle-fill"></i>
                                    <div>
                                        <strong>Unitnya belum dicarikan ke vendor mana pun.</strong>
                                        <div style="font-size:.88rem" class="mt-1">
                                            Selama ini belum dicatat, pesanan ini muncul di tab
                                            <strong>Belum ada vendor</strong> di daftar sewa, dan untungnya
                                            tidak bisa dihitung.
                                        </div>
                                    </div>
                                </div>
                            @endunless

                            @if ($untung !== null && $untung < 0)
                                <div class="orcha-alasan orcha-alasan-tinggi mt-3 mb-0 d-flex gap-2 align-items-start">
                                    <i class="bi bi-graph-down-arrow"></i>
                                    <div>
                                        <strong>Modalnya lebih besar daripada harga sewanya.</strong>
                                        <div style="font-size:.88rem" class="mt-1">
                                            Bisa memang begitu — unit pengganti dadakan sering lebih mahal.
                                            Disebut di sini supaya tidak lewat tanpa disadari.
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endif

                        {{-- Jejak pencarian unitnya: siapa sudah ditanya, jawabannya apa.
                             Tanpa ini layar cuma memperlihatkan vendor yang AKHIRNYA
                             dipakai — tiga vendor yang menolak lebih dulu tidak terekam,
                             jadi admin berikutnya menelepon ulang yang kemarin menolak.

                             Tidak terbit untuk unit milik sendiri: unit itu tidak perlu
                             dicarikan ke siapa pun. --}}
                        {{-- Siapa yang BISA memasok unit ini, berikut harga vendornya
                             dan untungnya untuk pesanan INI.

                             Permintaan pemilik proyek 22 Des 2026: "misal cust sewa
                             Xpander Ultimate, di vendor A tidak ada tapi vendor B dan C
                             ada, maka ditampilkan langsung vendor B dan C serta harganya
                             supaya kelihatan yang harus dibayar ke vendor dan untungnya
                             berapa. Admin tinggal pilih."

                             Yang digantikannya: kartu kosong dengan satu tombol "Tanya
                             vendor" yang menuntut admin SUDAH TAHU siapa yang punya
                             unitnya — pengetahuan yang hidup di kepala satu-dua orang.

                             Angka modal, untung, dan marginnya datang UTUH dari Orcha.
                             Dihitung di sini, ia jadi rumus kedua untuk angka uang yang
                             sama. --}}
                        @unless ($sewa['milik_sendiri'] ?? false)
                            @if ($pilihanVendor !== [])
                                <div class="sw-vdr-blok">
                                    <div class="sw-vdr-kepala">
                                        <strong>Vendor yang punya unit ini</strong>
                                        <span class="sw-vdr-ket">
                                            {{ count($pilihanVendor) }} vendor. Pilih satu untuk mengisi
                                            borang di atas — belum tersimpan sampai Simpan ditekan.
                                        </span>
                                    </div>

                                    <div class="sw-vdr-jalur">
                                        @foreach ($pilihanVendor as $pv)
                                            @php
                                                $riwayat = ($pv['sumber'] ?? '') === 'riwayat';
                                                $terpasang = (string) ($sewa['vendor']['id'] ?? '') === (string) $pv['vendor_id'];
                                            @endphp
                                            <div class="sw-vdr-kartu @if ($terpasang) is-terpasang @endif">
                                                <div class="sw-vdr-nama">
                                                    <span>{{ $pv['nama'] }}</span>
                                                    @if ($riwayat)
                                                        {{-- Penanda sumber, dan bukan hiasan: baris riwayat
                                                             TIDAK punya angka untung, dan tanpa penanda ini
                                                             kekosongan itu terbaca sebagai data yang hilang. --}}
                                                        <span class="sw-vdr-tanda is-riwayat">Pernah dipakai</span>
                                                    @endif
                                                    @if ($terpasang)
                                                        <span class="sw-vdr-tanda is-terpasang">Terpasang</span>
                                                    @endif
                                                </div>

                                                @if (($pv['modal'] ?? null) !== null)
                                                    <div class="sw-vdr-angka">
                                                        <div>
                                                            <span class="sw-vdr-label">Bayar ke vendor</span>
                                                            <strong>{{ $rp($pv['modal']) }}</strong>
                                                        </div>
                                                        <div class="sw-vdr-untung @if ((int) ($pv['untung'] ?? 0) < 0) is-rugi @endif">
                                                            <span class="sw-vdr-label">Untung</span>
                                                            <strong>
                                                                {{ $rp($pv['untung'] ?? 0) }}
                                                                @if (($pv['margin_persen'] ?? null) !== null)
                                                                    <span class="sw-vdr-margin">{{ $pv['margin_persen'] }}%</span>
                                                                @endif
                                                            </strong>
                                                        </div>
                                                    </div>
                                                @elseif ($riwayat)
                                                    {{-- Angka apa adanya berikut DURASINYA. Tanpa durasinya
                                                         ia terbaca sebagai harga untuk pesanan ini, dan
                                                         itulah satu-satunya cara angka ini menyesatkan. --}}
                                                    <div class="sw-vdr-riwayat">
                                                        Terakhir Rp {{ number_format((int) ($pv['modal_terakhir'] ?? 0), 0, ',', '.') }}
                                                        untuk {{ $pv['durasi_terakhir'] ?? '—' }}
                                                        @if ($pv['terakhir_dipakai'] ?? null)
                                                            ({{ $this->tanggalSaja($pv['terakhir_dipakai']) }})
                                                        @endif
                                                    </div>
                                                @else
                                                    <div class="sw-vdr-riwayat">
                                                        Harganya belum dicatat untuk satuan sewa ini.
                                                    </div>
                                                @endif

                                                @if ($pv['catatan'] ?? null)
                                                    <div class="sw-vdr-catatan">{{ $pv['catatan'] }}</div>
                                                @endif

                                                <div class="sw-vdr-kaki">
                                                    @if ($pv['sudah_ditanya'] ?? null)
                                                        <span class="sw-vdr-jawab is-{{ $pv['sudah_ditanya'] }}">
                                                            {{ $pv['sudah_ditanya_label'] ?? $pv['sudah_ditanya'] }}
                                                        </span>
                                                    @elseif ($pv['kontak'] ?? null)
                                                        <span class="sw-vdr-kontak">{{ $pv['kontak'] }}</span>
                                                    @else
                                                        <span class="sw-vdr-kontak">Nomornya belum dicatat</span>
                                                    @endif

                                                    <button type="button" class="dsb-tombol is-lembut sw-vdr-aksi"
                                                        wire:click="pakaiPilihanVendor({{ (int) $pv['vendor_id'] }})">
                                                        <i class="bi bi-check2-circle"></i><span>Pakai</span>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                {{-- Kekosongan yang MENJELASKAN dirinya.

                                     Panel ini hanya terbit kalau ada vendor yang harganya
                                     terdaftar untuk unit ini, atau yang pernah dipakai untuk
                                     unit ini. Keduanya kosong pada pemasangan yang baru — dan
                                     tanpa kalimat ini yang terlihat admin cuma kartu tanpa
                                     pilihan, yang dibacanya sebagai fitur yang tidak jalan.
                                     Pertanyaan itu benar-benar diajukan. --}}
                                <div class="sw-vdr-blok">
                                    <div class="sw-vdr-kepala">
                                        <strong>Vendor yang punya unit ini</strong>
                                        <span class="sw-vdr-ket">
                                            Belum ada satu pun vendor yang harganya terdaftar untuk unit ini,
                                            dan unit ini juga belum pernah disewa lewat vendor mana pun.
                                            Daftarkan vendornya beserta harga per unit di
                                            <a href="{{ route('admin.orcha.vendor-sewa') }}" wire:navigate>Vendor Sewa</a>,
                                            lalu modal dan untungnya terisi sendiri di sini.
                                        </span>
                                    </div>
                                </div>
                            @endif
                        @endunless

                        @unless ($sewa['milik_sendiri'] ?? false)
                            @php
                                $penawaran = $sewa['penawaran'] ?? [];
                                $menunggu = (int) ($sewa['penawaran_menunggu'] ?? 0);
                            @endphp
                            <div class="sw-tanya-blok">
                                <div class="sw-tanya-kepala">
                                    <div>
                                        <strong>Vendor yang sudah ditanya</strong>
                                        <span class="sw-tanya-ket">
                                            @if ($penawaran === [])
                                                Belum ada satu pun yang dicatat. Dicatat di sini supaya
                                                admin berikutnya tidak menelepon ulang vendor yang sudah menolak.
                                            @else
                                                {{-- Dirangkai di PHP, BUKAN "dicatat@if (…)" di tengah
                                                     kalimat. Bentuk itu yang berdiri di sini sebelumnya,
                                                     dan ia rusak dengan cara yang paling sulit dilihat:
                                                     `@if` yang didahului huruf TIDAK dikompilasi (tinggal
                                                     teks), sementara `@endif` yang didahului huruf JUSTRU
                                                     dikompilasi — jadi endif itu menutup @if DI LUARNYA.
                                                     Akibatnya cabang @else bocor ke cabang yang satunya:
                                                     halaman mencetak ". @endif" di bawah kalimat "Belum
                                                     ada satu pun yang dicatat", dan hitungan "N belum
                                                     membalas" tidak pernah terbit sama sekali.

                                                     php -l pada berkas blade TIDAK menangkapnya, dan
                                                     halamannya tetap 200. Yang menangkap: membuka
                                                     tangkapannya dan membaca tulisannya. --}}
                                                @php
                                                    $kalimatTanya = count($penawaran).' vendor dicatat'
                                                        .($menunggu > 0 ? ', '.$menunggu.' belum membalas' : '')
                                                        .'.';
                                                @endphp
                                                {{ $kalimatTanya }}
                                            @endif
                                        </span>
                                    </div>
                                    @unless ($borangTanya)
                                        <button type="button" class="dsb-tombol is-lembut sw-tanya-aksi"
                                            wire:click="bukaBorangTanya">
                                            <i class="bi bi-telephone-plus"></i><span>Tanya vendor</span>
                                        </button>
                                    @endunless
                                </div>

                                @if ($borangTanya)
                                    <div class="row g-3 sw-tanya-borang">
                                        <div class="col-12 col-lg-6">
                                            <label class="dsb-label" for="sw-tanya-vendor">
                                                Vendor yang ditanya
                                            </label>
                                            <select class="dsb-isian" id="sw-tanya-vendor" wire:model="tanyaVendorId">
                                                <option value="" @selected($this->tanyaVendorId === '')>— pilih vendor —</option>
                                                @foreach ($daftarVendor as $v)
                                                    <option value="{{ $v['id'] }}" @selected((string) $this->tanyaVendorId === (string) $v['id']) @disabled(! ($v['aktif'] ?? true) && (string) $this->tanyaVendorId !== (string) $v['id'])>
                                                        {{ $v['nama'] }}{{ ($v['aktif'] ?? true) ? '' : ' (nonaktif)' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12 col-lg-6">
                                            <label class="dsb-label" for="sw-tanya-jawaban">
                                                Jawabannya
                                            </label>
                                            <select class="dsb-isian" id="sw-tanya-jawaban" wire:model="tanyaJawaban">
                                                @foreach (['menunggu' => 'Belum menjawab', 'bisa' => 'Bisa', 'tidak' => 'Tidak bisa'] as $kunci => $label)
                                                    <option value="{{ $kunci }}" @selected($this->tanyaJawaban === $kunci)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12 col-lg-6">
                                            <label class="dsb-label" for="sw-tanya-harga">
                                                Harga yang disebut vendor
                                            </label>
                                            <input type="text" inputmode="numeric" class="dsb-isian orcha-uang"
                                                id="sw-tanya-harga" wire:model.blur="tanyaHarga"
                                                value="{{ $this->tanyaHarga }}"
                                                placeholder="Kosongkan bila belum menyebut">
                                            {{-- Kosong dan nol dibedakan di sini juga: vendor yang
                                                 bilang "bisa" tanpa menyebut harga itu biasa. --}}
                                            <div class="sw-bantu">
                                                Dikosongkan berarti <strong>belum menyebut harga</strong>.
                                            </div>
                                        </div>
                                        <div class="col-12 col-lg-6">
                                            <label class="dsb-label" for="sw-tanya-catatan">
                                                Catatan
                                            </label>
                                            <input type="text" class="dsb-isian" id="sw-tanya-catatan"
                                                wire:model.blur="tanyaCatatan"
                                                value="{{ $this->tanyaCatatan }}"
                                                placeholder="mis. bisa tapi tanpa sopir">
                                        </div>
                                        <div class="col-12 d-flex flex-wrap gap-2">
                                            <button type="button" class="dsb-tombol is-utama"
                                                wire:click="simpanTanya" wire:target="simpanTanya"
                                                wire:loading.attr="disabled">
                                                <span wire:loading.remove wire:target="simpanTanya">
                                                    <i class="bi bi-save"></i><span>Simpan</span>
                                                </span>
                                                <span wire:loading wire:target="simpanTanya">
                                                    <span class="spinner-border spinner-border-sm me-2"
                                                        role="status" aria-hidden="true"></span>Menyimpan…
                                                </span>
                                            </button>
                                            <button type="button" class="dsb-tombol is-lembut"
                                                wire:click="tutupBorangTanya">
                                                <i class="bi bi-x-lg"></i><span>Batal</span>
                                            </button>
                                        </div>
                                    </div>
                                @endif

                                @if ($penawaran !== [])
                                    <ul class="sw-tanya-daftar">
                                        @foreach ($penawaran as $t)
                                            <li class="sw-tanya-baris">
                                                <div class="sw-tanya-isi">
                                                    <span class="sw-tanya-nama">{{ $t['vendor'] ?? 'Vendor terhapus' }}</span>
                                                    <span class="sw-lencana-jawab is-{{ $t['jawaban'] }}">{{ $t['jawaban_label'] }}</span>
                                                    <span class="sw-tanya-harga">
                                                        {{-- null disebut apa adanya. "Rp 0" di sini akan
                                                             dipakai jadi modal dan membuat untung terbaca
                                                             sebesar seluruh harga sewa. --}}
                                                        {{ ($t['harga'] ?? null) !== null ? 'Rp '.number_format((int) $t['harga'], 0, ',', '.') : 'harga belum disebut' }}
                                                    </span>
                                                    @if (! empty($t['catatan']))
                                                        <span class="sw-tanya-catatan">{{ $t['catatan'] }}</span>
                                                    @endif
                                                </div>
                                                <div class="sw-tanya-tombol">
                                                    @if ($t['jawaban'] === 'bisa')
                                                        <button type="button" class="dsb-tombol is-lembut"
                                                            wire:click="pakaiPenawaran({{ (int) $t['vendor_id'] }})">
                                                            <i class="bi bi-check2-square"></i><span>Pakai ini</span>
                                                        </button>
                                                    @endif
                                                    <button type="button" class="dsb-tombol is-lembut"
                                                        wire:click="bukaBorangTanya({{ (int) $t['vendor_id'] }})">
                                                        <i class="bi bi-pencil"></i><span>Ubah</span>
                                                    </button>
                                                    {{-- Konfirmasi seragam repo: Swal lewat pcek-konfirmasi,
                                                         judulnya menyebut APA yang dihapus. Dialognya bukan
                                                         pengamannya — wewenangnya diperiksa di Orcha. --}}
                                                    <button type="button" class="dsb-tombol is-lembut pcek-konfirmasi"
                                                        data-action="hapusTanya" data-arg="{{ (int) $t['id'] }}"
                                                        data-title="Hapus catatan {{ $t['vendor'] ?? 'vendor ini' }}?"
                                                        data-text="Catatan bahwa vendor ini pernah ditanya akan hilang. Pesanan dan vendor yang terpasang tidak ikut berubah."
                                                        data-confirm="Ya, hapus" data-icon="warning">
                                                        <i class="bi bi-trash3"></i><span>Hapus</span>
                                                    </button>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endunless
                    </div>
                </div>
            </div>

            {{-- Unit sudah kembali, sistem punya usulan denda, tetapi tidak ada
                 satu rupiah pun yang ditetapkan. Tanpa penanda ini, angka di
                 lembar serah terima terlihat berbeda dengan nota dan halaman
                 ini — dan yang mengira ada yang rusak adalah admin, padahal
                 yang kurang cuma satu tekanan tombol Simpan. --}}
            @php
                $usulanBelumDitetapkan = ($sewa['dikembalikan_pada'] ?? null)
                    && ($sewa['total_denda'] ?? 0) === 0
                    && (($sewa['denda_keterlambatan_usulan'] ?? 0) + ($sewa['denda_kerusakan_usulan'] ?? 0)) > 0;
            @endphp

            @if ($usulanBelumDitetapkan)
                {{-- Nadanya diturunkan menyamai peringatan di lembar serah terima.
                     Sebagai pita merah/kuning pekat setinggi kartu, ia berteriak
                     lebih keras daripada angka tagihan di atasnya — padahal yang
                     dikabarkan cuma satu tombol Simpan yang belum ditekan. --}}
                <div class="orcha-alasan orcha-alasan-sedang d-flex gap-2 align-items-start mb-4">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <div>
                        <strong>Ada usulan denda yang belum ditetapkan</strong>
                        <div style="font-size:.88rem" class="mt-1">
                            Sistem menghitung
                            @if (($sewa['denda_keterlambatan_usulan'] ?? 0) > 0)
                                keterlambatan {{ $rp($sewa['denda_keterlambatan_usulan']) }}
                            @endif
                            @if (($sewa['denda_keterlambatan_usulan'] ?? 0) > 0 && ($sewa['denda_kerusakan_usulan'] ?? 0) > 0)
                                dan
                            @endif
                            @if (($sewa['denda_kerusakan_usulan'] ?? 0) > 0)
                                kerusakan {{ $rp($sewa['denda_kerusakan_usulan']) }}
                            @endif
                            — tapi yang tercatat masih Rp 0, jadi nota dan tagihan belum memuatnya.
                        </div>
                        <div style="font-size:.85rem" class="mt-1">
                            Buka <a href="{{ route('admin.orcha.penyewaan.serah-terima', $penyewaanId) }}"
                                wire:navigate class="fw-bold text-decoration-none">lembar serah terima</a>,
                            periksa angkanya, lalu simpan agar ikut ditagihkan.
                        </div>
                    </div>
                </div>
            @endif

            {{-- ============ KERUSAKAN BARU ============
                 Tiap bagian jadi barisnya sendiri: namanya di kiri, perubahan
                 kondisinya di kanan sebagai dua lencana.

                 Sebelumnya tiga kalimat berderet — "Bodi samping kiri : baik →
                 lecet / minor" — yang harus dibaca satu per satu sampai habis.
                 Nama bagian, kondisi awal, dan kondisi akhir bercampur dalam satu
                 baris tanpa kolom, jadi mata tidak bisa menyusurinya ke bawah;
                 padahal yang dicari admin cuma satu hal: bagian mana yang
                 memburuk, dan jadi apa. --}}
            @if ($kerusakan)
                <div class="orcha-alasan orcha-alasan-tinggi mb-4">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="orcha-label-kecil" style="color:#b91c1c">
                            <i class="bi bi-tools"></i> Kerusakan baru selama masa sewa
                        </span>
                        <span class="orcha-rusak-jumlah">{{ count($kerusakan) }} bagian</span>
                    </div>

                    <div class="orcha-rusak">
                        @foreach ($kerusakan as $satu)
                            <div class="orcha-rusak-baris">
                                <span class="orcha-rusak-bagian">{{ $satu['bagian'] }}</span>

                                {{-- Baris ketetapan lama belum tentu menyimpan perubahan
                                     kondisinya; namanya saja sudah cukup menjelaskan. --}}
                                @if (($satu['dari'] ?? null) && ($satu['jadi'] ?? null))
                                    <span class="orcha-rusak-ubah">
                                        <span class="orcha-cip-kondisi awal">{{ $satu['dari'] }}</span>
                                        <span class="panah"><i class="bi bi-arrow-right"></i></span>
                                        <span class="orcha-cip-kondisi akhir">{{ $satu['jadi'] }}</span>
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-2" style="font-size:.8rem">
                        Lecet yang sudah ada sejak unit diserahkan tidak ikut terhitung di sini.
                    </div>
                </div>
            @endif


            {{-- ============ TAGIHAN & PEMBAYARAN ============

                 Dulu duduk DI DALAM kartu "Serah Terima", dan tempatnya itu
                 yang salah: serah terima soal keadaan unit, tagihan soal uang.
                 Admin yang datang untuk menagih harus membuka kartu yang
                 namanya tidak menyebut uang sama sekali — dan begitu halaman
                 ini dibagi jadi tab, uangnya ikut terkubur di tab "Unit". --}}
            <div class="dsb-rak dsb-bagian" x-show="tab === 'uang'" x-cloak>
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0f766e"><i class="bi bi-receipt"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Tagihan &amp; Pembayaran</h2>
                                <span class="dsb-kartu-sub">Berapa yang ditagih, berapa yang sudah masuk, dan sisanya.</span>
                            </div>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                    {{-- ============ RINCIAN TAGIHAN ============
                         Satu daftar untuk seluruh tagihannya: biaya sewa, tiap denda,
                         lalu uang yang sudah diterima sebagai pengurang.

                         Sebelumnya halaman ini berhenti di kartu "Total tagihan
                         Rp 2.150.000" — benar sebagai angka, tetapi tidak menyebut
                         bahwa penyewa sudah membayar uang muka. Admin yang membacakan
                         angka itu saat menagih menagih lebih dari yang seharusnya, dan
                         penyewa mendengar dirinya diminta membayar DP dua kali. --}}
                    @php
                        $tagihanSewa = $sewa['tagihan'] ?? [];
                        $diterimaSewa = (int) ($tagihanSewa['sudah'] ?? 0);
                        $totalSewa = (int) ($sewa['total_tagihan'] ?? 0);
                        $sisaSewa = max(0, $totalSewa - $diterimaSewa);
                    @endphp

                    <div class="orcha-alasan orcha-alasan-tenang">
                        <table class="orcha-rincian-sewa">
                            @forelse ($sewa['rincian_estimasi'] ?? [] as $pos)
                                <tr>
                                    <td>
                                        {{ $pos['label'] }}
                                        @if (! empty($pos['keterangan']))
                                            <span class="catatan">{{ $pos['keterangan'] }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $rp($pos['jumlah']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td>
                                        Biaya sewa
                                        <span class="catatan">{{ $sewa['durasi_label'] ?? '' }}</span>
                                    </td>
                                    <td>{{ $rp($sewa['estimasi_biaya'] ?? 0) }}</td>
                                </tr>
                            @endforelse

                            @foreach ([
                                ['Denda keterlambatan', $sewa['denda_keterlambatan'] ?? 0,
                                    ($sewa['terlambat'] ?? false)
                                        ? \App\Support\LamaTerlambat::jam((int) ($sewa['terlambat_menit'] ?? 0)).' lewat tenggat'
                                        : null],
                                ['Denda kerusakan', $sewa['denda_kerusakan'] ?? 0,
                                    collect($kerusakan)->pluck('bagian')->filter()->implode(', ') ?: null],
                                ['Denda lain', $sewa['denda_lain'] ?? 0, null],
                            ] as [$label, $nilai, $keterangan])
                                @if ($nilai > 0)
                                    <tr>
                                        <td style="color:#b91c1c">
                                            {{ $label }}
                                            @if ($keterangan)
                                                <span class="catatan">{{ $keterangan }}</span>
                                            @endif
                                        </td>
                                        <td style="color:#b91c1c">{{ $rp($nilai) }}</td>
                                    </tr>
                                @endif
                            @endforeach

                            <tr class="jumlah">
                                <td>Total tagihan</td>
                                <td>{{ $rp($totalSewa) }}</td>
                            </tr>

                            {{-- Hanya yang bukti transfernya sudah DITERIMA. Yang masih
                                 menunggu dicek belum uang, dan mengurangkannya berarti
                                 mengakui pembayaran berdasarkan gambar yang belum
                                 diperiksa siapa pun. --}}
                            @if ($diterimaSewa > 0)
                                {{-- $masuk, BUKAN $bayar. $bayar adalah properti borang
                                     "Catat pembayaran" di bawah, dan Blade meninggalkan
                                     variabel perulangan tetap terisi sesudah loopnya
                                     selesai: dinamai $bayar, medan borangnya tergambar
                                     berisi pembayaran TERAKHIR, bukan isian admin —
                                     tapi hanya pada pesanan yang sudah pernah dibayar,
                                     jadi layar kosong tetap terlihat benar. --}}
                                @forelse ($sewa['pembayaran_diterima'] ?? [] as $masuk)
                                    <tr>
                                        <td style="color:#1f7a44">
                                            {{ $masuk['label'] }}
                                            @if ((int) ($masuk['berkas'] ?? 1) > 1)
                                                <span class="catatan">{{ $masuk['berkas'] }} bukti transfer</span>
                                            @endif
                                        </td>
                                        <td style="color:#1f7a44">&minus; {{ $rp($masuk['nominal']) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td style="color:#1f7a44">Sudah dibayar</td>
                                        <td style="color:#1f7a44">&minus; {{ $rp($diterimaSewa) }}</td>
                                    </tr>
                                @endforelse

                                <tr class="jumlah">
                                    <td>{{ $sisaSewa <= 0 ? 'Lunas' : 'Sisa yang harus dibayar' }}</td>
                                    <td class="{{ $sisaSewa <= 0 ? '' : 'sisa' }}">
                                        {{ $sisaSewa <= 0 ? '—' : $rp($sisaSewa) }}
                                    </td>
                                </tr>
                            @endif
                        </table>

                        @if ($sewa['catatan_denda'])
                            <div class="mt-2" style="font-size:.82rem">{{ $sewa['catatan_denda'] }}</div>
                        @endif
                    </div>

                    {{-- ============ CATAT UANG MASUK ============
                         Ditaruh TEPAT di bawah rincian tagihan, bukan di kartunya
                         sendiri. Angka yang diketik di sini bukan angka bebas: admin
                         sedang mencocokkan mutasi rekening dengan sisa yang baru saja
                         dibacakan dua baris di atasnya. Kartu terpisah berarti angka
                         itu harus diingat sambil menggulir.

                         Sebelum putaran ini halaman ini bisa MEMBACAKAN uang yang
                         sudah masuk tapi tidak bisa mencatatnya — satu-satunya cara
                         barisnya terisi adalah penyewa kebetulan mengunggah buktinya
                         sendiri di borang publik. Yang membayar tunai di loket tidak
                         pernah tercatat. --}}
                    @if (! $borangBayar)
                        <div class="sw-bayar-ajak">
                            <p class="sw-kaki-ket">
                                @if ($sisaSewa > 0)
                                    Sisa <strong>{{ $rp($sisaSewa) }}</strong>. Catat di sini begitu
                                    uangnya diterima — tunai di loket pun dicatat dari sini.
                                @else
                                    Tagihannya sudah tertutup. Pembayaran tambahan tetap bisa dicatat.
                                @endif
                            </p>
                            {{-- Dua tombol, dua pekerjaan yang berbeda arah:
                                 "Catat" untuk uang yang SUDAH masuk, "Kirim tautan"
                                 untuk uang yang belum. Tautan sengaja is-lembut —
                                 satu tindakan utama per layar, dan yang paling
                                 sering tetap mencatat uang yang sudah diterima. --}}
                            {{-- Syaratnya KEDUA jalur, bukan DOKU saja.

                                 Sampai 22 Des 2026 tombol ini cuma membuka jalur DOKU,
                                 jadi ia disembunyikan begitu DOKU dimatikan — padahal
                                 nomor rekening tetap ada di Orcha dan transfer tetap
                                 jalan. Sejak tombolnya membuka KEDUA jalur, yang
                                 menyembunyikannya adalah keduanya mati sekaligus.

                                 Yang tidak berubah: tombol yang pasti gagal lebih buruk
                                 daripada tombol yang tidak ada — 422 "Pembayaran lewat
                                 DOKU sedang tidak aktif" dibaca admin sebagai sistem
                                 yang rusak, bukan sebagai setelan yang mati. --}}
                            @if ($sisaSewa > 0 && ($dokuHidup || $rekening))
                                <button type="button" class="dsb-tombol is-lembut"
                                    style="--ikon: #0284c7" wire:click="bukaFormulirTautan">
                                    <i class="bi bi-wallet2"></i><span>Bantu bayar</span>
                                </button>
                            @endif

                            <button type="button" class="dsb-tombol is-utama" wire:click="bukaFormulirBayar">
                                <i class="bi bi-cash-coin"></i><span>Catat pembayaran</span>
                            </button>
                        </div>

                        {{-- ===== Borang tautan bayar ===== --}}
                        @if ($borangTautan)
                            {{-- sw-bayar-blok: pembungkus yang dituju gaya bersamanya
                                 di partials/bayar-gaya.blade.php. --}}
                            <div class="sw-tautan-borang sw-bayar-blok">
                                {{-- Kepala yang SAMA dengan "Catat Sewa", dan bukan hiasan:
                                     tanpa kalimat ini dua kartu jalur bayar muncul begitu saja
                                     di bawah kotak "Yang ditagih" dan terbaca sebagai bagian
                                     dari borang, bukan sebagai jawaban atas pertanyaan yang
                                     sedang ditanyakan penyewa di telepon. --}}
                                <div class="sw-bantu-kepala mb-3">
                                    <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-wallet2"></i></span>
                                    <div>
                                        <h3 class="sw-bantu-judul">Bantu bayar</h3>
                                        <span class="sw-bantu-sub">Jawab "bayarnya ke mana" dari sini, tanpa pindah halaman.</span>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    {{-- Pemilih dan ANGKANYA bersebelahan, sama persis dengan
                                         "Catat Sewa": admin membacakannya lewat telepon sambil
                                         mengganti pilihan, dan angka yang pindah tempat tiap
                                         kali membuatnya berhenti di tengah kalimat untuk
                                         mencarinya lagi. Sebelum ini kolom kanan di sini
                                         KOSONG — pemilihnya 5 dari 12 kolom, sisanya putih. --}}
                                    <div class="col-12">
                                      <div class="sw-ditagih">
                                        <div class="sw-ditagih-medan">
                                        <label class="dsb-label">Yang ditagih <span class="dsb-wajib">*</span></label>
                                        <select class="dsb-isian" wire:model.live="tautanJenis">
                                            {{-- Persen dan nominal uang mukanya DISEBUT.

                                                 Angkanya dari Orcha (30%, sama dengan pendaftaran
                                                 trip) — lemon tidak menghitungnya sendiri. "Uang
                                                 muka" tanpa nominal bukan uang muka, cuma istilah,
                                                 dan yang membacakannya lewat telepon harus
                                                 menyebut angkanya. --}}
                                            <option value="dp" @selected($tautanJenis === 'dp')>
                                                Uang muka (DP){{ isset($sewa['tagihan']['dp_persen']) ? ' '.$sewa['tagihan']['dp_persen'].'%' : '' }}{{ isset($sewa['tagihan']['dp_teks']) ? ' — '.$sewa['tagihan']['dp_teks'] : '' }}
                                            </option>
                                            <option value="pelunasan" @selected($tautanJenis === 'pelunasan')>
                                                Pelunasan — seluruh sisanya{{ isset($sewa['tagihan']['sisa_teks']) ? ' ('.$sewa['tagihan']['sisa_teks'].')' : '' }}
                                            </option>
                                            {{-- Cicilan hanya kalau Orcha mengizinkan: pilihan yang
                                                 ditawarkan lalu ditolak servernya sendiri membuat
                                                 admin menjanjikan sesuatu yang tidak bisa ia
                                                 tepati semenit kemudian. --}}
                                            @if (($cicilan['boleh_diangsur'] ?? false) || ($cicilan['rencana'] ?? null))
                                                <option value="cicilan" @selected($tautanJenis === 'cicilan')>
                                                    Cicilan — termin berikutnya
                                                </option>
                                            @endif
                                            <option value="sebagian" @selected($tautanJenis === 'sebagian')>
                                                Sebagian — saya sebutkan sendiri
                                            </option>
                                        </select>

                                        </div>

                                        {{-- Kartu nominal: ia yang MENANYAKAN sekaligus MENJAWAB
                                             pada jenis "sebagian". Dua petak untuk satu angka —
                                             kartu yang cuma menulis "sebutkan di bawah" dan isian
                                             terpisah di bawahnya — sudah dicoba dan meninggalkan
                                             482px kosong di sebelahnya. --}}
                                        <div class="sw-ditagih-angka">
                                            <span class="sw-ditagih-label">
                                                Nominalnya
                                                @if ($tautanJenis === 'sebagian')<span class="dsb-wajib">*</span>@endif
                                            </span>
                                            @if ($tautanJenis === 'sebagian')
                                                <div class="orcha-rupiah">
                                                    <label class="visually-hidden" for="sw-tautan-nominal">Berapa yang ditagih</label>
                                                    <input id="sw-tautan-nominal" type="text" inputmode="numeric"
                                                        class="dsb-isian @error('tautanNominal') is-galat @enderror"
                                                        wire:model.blur="tautanNominal" value="{{ $tautanNominal }}"
                                                        placeholder="mis. 250.000">
                                                </div>
                                                @error('tautanNominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                                            @else
                                                <b>{{ $this->nominalDitagihTautan() ?? '—' }}</b>
                                                @if ($tautanJenis === 'dp' && ($sewa['tagihan']['total_teks'] ?? null))
                                                    <small>dari {{ $sewa['tagihan']['total_teks'] }}</small>
                                                @elseif ($tautanJenis === 'cicilan')
                                                    <small>mengikuti rencana cicilannya</small>
                                                @endif
                                            @endif
                                        </div>

                                        @if (! ($cicilan['boleh_diangsur'] ?? false) && ! ($cicilan['rencana'] ?? null) && ($cicilan['alasan'] ?? null))
                                            {{-- Alasannya disebut, bukan disembunyikan: penyewa di
                                                 telepon baru saja menanyakannya. Selebar kedua kolom,
                                                 supaya kartu nominal tetap sejajar dengan pemilihnya. --}}
                                            <p class="sw-ditagih-ket">Belum bisa dicicil — {{ $cicilan['alasan'] }}</p>
                                        @endif
                                      </div>
                                    </div>

                                    {{-- ===== Rencana cicilan ===== --}}
                                    @if ($tautanJenis === 'cicilan')
                                        <div class="col-12">
                                            <div class="sw-cicilan">
                                                @if ($cicilan['rencana'] ?? null)
                                                    <div class="sw-cicilan-kepala">
                                                        <strong>Rencana {{ $cicilan['rencana']['jumlah_termin'] }}× berlaku.</strong>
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
                                                        {{-- Latar tint merah, bukan tombol merah pekat:
                                                             ini pemicu tindakan merusak, bukan tindakan
                                                             merusaknya sendiri. --}}
                                                        <button type="button" class="dsb-tombol is-lembut sw-cicilan-batal pcek-konfirmasi"
                                                            data-action="batalkanRencanaCicilan"
                                                            data-title="Batalkan rencana cicilan {{ $cicilan['rencana']['jumlah_termin'] }}×?"
                                                            data-text="Uang yang sudah masuk TETAP tercatat dan sisanya tetap sisa — yang hilang cuma jadwalnya, dan seluruh sisa jatuh tempo saat unit diserahkan."
                                                            data-confirm="Ya, batalkan" data-icon="warning">
                                                            <i class="bi bi-x-circle"></i><span>Batalkan rencananya</span>
                                                        </button>
                                                    </div>
                                                @else
                                                    <div class="sw-cicilan-kepala">
                                                        <strong>Pilih berapa kali.</strong>
                                                        <span>Jadwalnya terlihat dulu, baru dibuat.</span>
                                                    </div>

                                                    <div class="sw-cicilan-pilih">
                                                        @foreach ($cicilan['pilihan'] ?? [] as $pilih)
                                                            <button type="button"
                                                                wire:click="$set('cicilanTermin', {{ $pilih['jumlah_termin'] }})"
                                                                class="sw-cicilan-opsi @if ($cicilanTermin === $pilih['jumlah_termin']) is-pilih @endif">
                                                                <b>{{ $pilih['jumlah_termin'] }}×</b>
                                                                {{-- Termin KEDUA, bukan pertama: yang pertama
                                                                     selalu uang muka dan nominalnya sama di
                                                                     semua pilihan. --}}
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

                                                    <div class="sw-cicilan-aksi">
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
                                        </div>
                                    @endif

                                    {{-- ===== Jalurnya: transfer atau DOKU =====

                                         Bentuk yang sama persis dengan "Catat Sewa", dan
                                         gayanya berkas yang sama (partials/bayar-gaya):
                                         admin yang baru saja memakai layar itu tidak boleh
                                         menemukan pertanyaan yang sama dalam bentuk lain di
                                         sini. Sampai 22 Des 2026 layar ini hanya menawarkan
                                         DOKU — dilaporkan pemilik proyek, karena begitu
                                         halaman Catat Sewa ditinggalkan nomor rekening cuma
                                         bisa diketik dari ingatan. --}}
                                    <div class="col-12">
                                        <div class="sw-bantu-pil">
                                            @if ($rekening)
                                                <button type="button" wire:click="pilihCaraTautan('transfer')"
                                                    class="sw-bantu-cara @if ($tautanCara === 'transfer') is-pilih @endif">
                                                    <i class="bi bi-bank2"></i>
                                                    <span>
                                                        <b>Transfer bank</b>
                                                        <small>{{ $rekening['bank'] }} — nomornya dibacakan ke penyewa</small>
                                                    </span>
                                                </button>
                                            @endif

                                            @if ($dokuHidup)
                                                <button type="button" wire:click="pilihCaraTautan('doku')"
                                                    class="sw-bantu-cara @if ($tautanCara === 'doku') is-pilih @endif">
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
                                    @if ($tautanCara === 'transfer' && $rekening)
                                        <div class="col-12">
                                            <div class="sw-transfer"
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
                                                             alamat LAN (http) tidak punya itu. --}}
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
                                                        Pembayarannya masih harus dicatat sendiri di sini
                                                        setelah uangnya diterima.
                                                    </p>

                                                    @if ($this->tautanWa($this->pesanTransferTautan()))
                                                        <div class="sw-bantu-aksi">
                                                            <a href="{{ $this->tautanWa($this->pesanTransferTautan()) }}"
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
                                    @if ($tautanCara === 'doku' && $dokuHidup)
                                        <div class="col-12">
                                            <div class="sw-bantu-panel">
                                                {{-- Daftarnya datang dari Orcha dan mengikuti yang
                                                     dinyalakan di dasbor DOKU — tidak disalin ke lemon.
                                                     Kosong BUKAN kelalaian: yang menjawab "terserah"
                                                     tetap harus bisa dibuatkan, dan ia menerima halaman
                                                     DOKU biasa berisi seluruh channel yang aktif. --}}
                                                <div class="sw-doku-medan">
                                                    <label class="dsb-label" for="sw-tautan-metode">Mau bayar lewat apa</label>
                                                    <select id="sw-tautan-metode" class="dsb-isian" wire:model="tautanMetode">
                                                        <option value="" @selected($tautanMetode === '')>Biar penyewa yang memilih</option>
                                                        @foreach ($metodeDoku as $satu)
                                                            <option value="{{ $satu['kode'] }}" @selected($tautanMetode === $satu['kode'])>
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
                                                        penyewa menyelesaikannya, dan tautannya tinggal dikirim
                                                        lewat percakapan yang sedang berjalan.
                                                    </p>

                                                    <div class="sw-bantu-aksi">
                                                        <button type="button" class="dsb-tombol is-utama"
                                                            wire:click="buatkanTautan" wire:target="buatkanTautan"
                                                            wire:loading.attr="disabled">
                                                            <span wire:loading.remove wire:target="buatkanTautan" class="sw-lipat">
                                                                <i class="bi bi-link-45deg"></i><span>Buatkan tautannya</span>
                                                            </span>
                                                            {{-- Tanpa kelas — lihat catatan .sw-lipat di gayanya. --}}
                                                            <span wire:loading wire:target="buatkanTautan">Membuatkan…</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    <div class="col-12 sw-kaki-borang">
                                        <p class="sw-kaki-ket">
                                            @if ($tautanCara === '')
                                                Pilih dulu jalurnya — keduanya menagih angka yang sama.
                                            @else
                                                Tutup kalau sudah; yang ditagih di atas tetap tersimpan
                                                sampai halaman ini ditinggalkan.
                                            @endif
                                        </p>
                                        <div class="sw-kaki-aksi">
                                            <button type="button" class="dsb-tombol is-lembut"
                                                style="--ikon: #64748b" wire:click="tutupFormulirTautan">
                                                <i class="bi bi-x-lg"></i><span>Tutup</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- ===== Tautan yang sudah jadi =====

                             Tautannya ditampilkan SEBAGAI TEKS yang bisa disalin,
                             bukan cuma tombol "buka". Yang dikirim admin ke penyewa
                             adalah tautannya, lewat percakapan yang sedang berjalan —
                             tombol yang membuka halaman di tab admin tidak menolong
                             sama sekali. --}}
                        @if ($tagihanTautan)
                            <div class="orcha-alasan orcha-alasan-tenang sw-tautan-jadi">
                                <i class="bi bi-link-45deg"></i>
                                <div>
                                    <strong>Halaman bayarnya siap.</strong>
                                    @if ($tagihanTautan['nominal_teks'] ?? null)
                                        <span>Menagih {{ $tagihanTautan['nominal_teks'] }}.</span>
                                    @endif
                                    @if ($tagihanTautan['url'] ?? null)
                                        <div class="sw-tautan-url">{{ $tagihanTautan['url'] }}</div>
                                        <a href="{{ $this->tautanWa('Halo, ini tautan untuk membayar sewanya: '.$tagihanTautan['url']) }}"
                                            target="_blank" rel="noopener"
                                            class="dsb-tombol is-aman sw-tautan-kirim">
                                            <i class="bi bi-whatsapp"></i><span>Kirim lewat WhatsApp</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="sw-bayar-borang">
                            <div class="row g-3">
                                <div class="col-12 col-lg-4">
                                    <label class="dsb-label">Nominal diterima <span class="dsb-wajib">*</span></label>
                                    <div class="orcha-rupiah">
                                        {{-- value= DITULIS, bukan diserahkan ke wire:model.
                                             Livewire tidak menuliskan nilai awal medan sendiri:
                                             borang yang terisi di komponen tergambar KOSONG, dan
                                             admin mengetik ulang angka yang sudah benar. Ketahuan
                                             dari potret, bukan dari uji — ujinya memeriksa
                                             propertinya, dan properti itu memang sudah terisi. --}}
                                        <input type="text" inputmode="numeric" wire:model.blur="bayar.nominal"
                                            value="{{ $bayar['nominal'] ?? '' }}" placeholder="350.000"
                                            class="dsb-isian orcha-uang @error('bayar.nominal') is-galat @enderror">
                                    </div>
                                    @error('bayar.nominal')<div class="dsb-galat">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12 col-lg-4">
                                    <label class="dsb-label">Jenis <span class="dsb-wajib">*</span></label>
                                    <select wire:model="bayar.jenis"
                                        class="dsb-isian @error('bayar.jenis') is-galat @enderror">
                                        @foreach ($pilihanJenisBayar as $nilai => $label)
                                            <option value="{{ $nilai }}"
                                                @selected(($bayar['jenis'] ?? '') === (string) $nilai)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('bayar.jenis')<div class="dsb-galat">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12 col-lg-4">
                                    <label class="dsb-label">Tanggal transfer <span class="dsb-wajib">*</span></label>
                                    <input type="date" wire:model="bayar.tanggal_transfer"
                                        value="{{ $bayar['tanggal_transfer'] ?? '' }}"
                                        class="dsb-isian @error('bayar.tanggal_transfer') is-galat @enderror">
                                    @error('bayar.tanggal_transfer')<div class="dsb-galat">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12 col-lg-6">
                                    <label class="dsb-label">Bank pengirim <span class="dsb-wajib">*</span></label>
                                    <input type="text" wire:model="bayar.bank_pengirim" placeholder="BCA, atau Tunai"
                                        value="{{ $bayar['bank_pengirim'] ?? '' }}"
                                        class="dsb-isian @error('bayar.bank_pengirim') is-galat @enderror">
                                    {{-- Disebut di sini supaya pembayaran tunai tidak
                                         tertahan hanya karena medannya bernama "bank". --}}
                                    <div class="sw-bantu">Tulis <strong>Tunai</strong> kalau uangnya diterima langsung di loket.</div>
                                    @error('bayar.bank_pengirim')<div class="dsb-galat">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12 col-lg-6">
                                    <label class="dsb-label">Atas nama pengirim <span class="dsb-wajib">*</span></label>
                                    <input type="text" wire:model="bayar.atas_nama_pengirim"
                                        value="{{ $bayar['atas_nama_pengirim'] ?? '' }}"
                                        class="dsb-isian @error('bayar.atas_nama_pengirim') is-galat @enderror">
                                    @error('bayar.atas_nama_pengirim')<div class="dsb-galat">{{ $message }}</div>@enderror
                                </div>

                                {{-- Bukti transfer OPSIONAL, dan medannya memang ada.
                                     Sebelumnya komponennya menerima berkasnya tetapi
                                     layarnya tidak pernah menggambar medannya: jalur
                                     unggahnya mati, sementara kalimat di kaki borang
                                     menyebut "bukti transfer boleh dilewati" — menunjuk
                                     sesuatu yang tidak ada. Mewajibkannya juga keliru:
                                     yang terjadi bukan admin mengejar gambarnya,
                                     melainkan pembayarannya tidak dicatat sama sekali. --}}
                                <div class="col-12 col-lg-6">
                                    <label class="dsb-label">
                                        Bukti transfer <span class="text-muted fw-normal">(opsional)</span>
                                    </label>

                                    <input type="file" accept="image/*" wire:model="buktiBayar"
                                        class="dsb-isian @error('buktiBayar') is-galat @enderror">

                                    <div wire:loading wire:target="buktiBayar" class="sw-bantu">
                                        <span class="spinner-border spinner-border-sm me-1" role="status"
                                            aria-hidden="true"></span>Mengunggah…
                                    </div>

                                    @error('buktiBayar')
                                        <div class="dsb-galat">{{ $message }}</div>
                                    @else
                                        <div wire:loading.remove wire:target="buktiBayar" class="sw-bantu">
                                            Tangkapan layar mutasi rekening, bila ada.
                                        </div>
                                    @enderror
                                </div>

                                <div class="col-12 col-lg-6">
                                    <label class="dsb-label">Catatan</label>
                                    <textarea rows="2" wire:model="bayar.catatan"
                                        class="dsb-isian @error('bayar.catatan') is-galat @enderror">{{ $bayar['catatan'] ?? '' }}</textarea>
                                    @error('bayar.catatan')<div class="dsb-galat">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12 sw-kaki-borang">
                                    <p class="sw-kaki-ket">
                                        Bukti transfernya boleh dilewati — yang mencatat di sini
                                        sudah melihat mutasinya sendiri. Catatannya langsung
                                        terhitung, tidak masuk antrean.
                                    </p>
                                    <div class="sw-kaki-aksi">
                                        <button type="button" class="dsb-tombol is-lembut"
                                            style="--ikon: #64748b" wire:click="tutupFormulirBayar">
                                            <i class="bi bi-x-lg"></i><span>Batal</span>
                                        </button>
                                        <button type="button" class="dsb-tombol is-utama"
                                            wire:click="catatBayar" wire:target="catatBayar"
                                            wire:loading.attr="disabled">
                                            <span class="sw-lipat" wire:loading.remove wire:target="catatBayar">
                                                <i class="bi bi-check2"></i><span>Simpan</span>
                                            </span>
                                            <span wire:loading wire:target="catatBayar">
                                                <span class="spinner-border spinner-border-sm me-2"
                                                    role="status" aria-hidden="true"></span>Menyimpan…
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                    </div>
                </div>
            </div>

            {{-- ============ UNIT & LAYANAN ============
                 Dipisah dari jadwalnya. Sebelumnya keduabelas keterangan — merek
                 unit, kapasitas, aturan sopir, pos biaya, tanggal, jam, lokasi —
                 berderet dalam satu kartu bernama "Jadwal & Lokasi", padahal
                 separuhnya bukan jadwal dan bukan lokasi. Admin yang mencari satu
                 hal harus memindai semuanya.

                 Bentuknya mengikuti lembar serah terima: kartu per urusan, kepala
                 berikon, dan medan berkotak. --}}
            <div class="dsb-rak dsb-bagian" x-show="tab === 'unit'" x-cloak>
                <div class="dsb-kartu k-6">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #4f46e5"><i class="bi bi-truck-front"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Unit &amp; Layanan</h2>
                                <span class="dsb-kartu-sub">Kendaraan yang dipesan, dan apa saja yang tercakup harganya.</span>
                            </div>
                        </div>
                    </div>
                    <div class="dsb-kartu-isi">

                    <div class="dsb-data">
                        {{-- Keterangan unitnya disebut selengkap surat penyewa.

                             Admin sebelumnya membaca "HiAce Commuter" sementara penyewa
                             memegang surat yang menyebut merek, tipe, tahun, kapasitas,
                             dan siapa menanggung BBM. Ketika penyewa menelepon menanyakan
                             salah satunya, admin tidak punya jawabannya di layar yang
                             sedang dibukanya. --}}
                        @foreach ([
                            ['Unit', $sewa['kendaraan']['sebutan'] ?? $sewa['kendaraan']['nama'] ?? null],
                            ['Transmisi', $sewa['kendaraan']['transmisi'] ?? null],
                            ['Kapasitas', ($sewa['kendaraan']['kapasitas'] ?? null)
                                ? $sewa['kendaraan']['kapasitas'].' penumpang'
                                    .(($sewa['kendaraan']['kursi_total'] ?? null) !== ($sewa['kendaraan']['kapasitas'] ?? null)
                                        ? ' ('.$sewa['kendaraan']['kursi_total'].' kursi)' : '')
                                : null],
                            ['Wilayah', ($sewa['luar_kota'] ?? false) ? 'Luar kota' : 'Dalam kota'],
                            ['Keterangan sopir', $sewa['kendaraan']['sopir_label'] ?? null],
                            ['BBM, tol, parkir', $sewa['kendaraan']['operasional_label'] ?? null],
                        ] as [$label, $nilai])
                            @include('livewire.pages.admin.orcha.partials.baris-data', [
                                'label' => $label, 'nilai' => $nilai, 'tautan' => null,
                            ])
                        @endforeach
                    </div>
                    </div>
                </div>

            {{-- ============ JADWAL & LOKASI ============ --}}
                <div class="dsb-kartu k-6">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-calendar-range"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Jadwal &amp; Lokasi</h2>
                                <span class="dsb-kartu-sub">Kapan unit berangkat, kapan ditunggu kembali, dan dari mana.</span>
                            </div>
                        </div>
                    </div>
                    <div class="dsb-kartu-isi">

                    <div class="dsb-data">
                        @foreach ([
                            ['Mulai', ($sewa['tanggal_mulai'] ?? null)
                                ? \Carbon\Carbon::parse($sewa['tanggal_mulai'])->locale('id')->translatedFormat('l, d F Y').' · '.$sewa['jam_mulai']
                                : null],
                            ['Ditunggu kembali', $tenggat
                                ? $tenggat->locale('id')->translatedFormat('l, d F Y').' · '.$tenggat->format('H:i')
                                : null],
                            ['Durasi', $sewa['durasi_label'] ?? null],
                            ['Kembali pada', ($sewa['dikembalikan_pada'] ?? null)
                                ? \Carbon\Carbon::parse($sewa['dikembalikan_pada'])->locale('id')->translatedFormat('d F Y, H:i')
                                : 'Belum kembali'],
                            {{-- Sebutannya mengikuti moda sewanya. Pada sewa bersopir unitnya
                                 tidak diserahkan ke penyewa, jadi "lokasi pengantaran unit"
                                 menyebut hal yang tidak terjadi. --}}
                            [($sewa['dengan_sopir'] ?? false) ? 'Titik penjemputan' : 'Lokasi pengantaran',
                                $sewa['lokasi_antar'] ?: null],
                            [($sewa['dengan_sopir'] ?? false) ? 'Tujuan perjalanan' : 'Lokasi pengembalian',
                                (($sewa['dengan_sopir'] ?? false) ? ($sewa['tujuan'] ?? null) : $sewa['lokasi_kembali']) ?: null],
                        ] as [$label, $nilai])
                            @include('livewire.pages.admin.orcha.partials.baris-data', [
                                'label' => $label, 'nilai' => $nilai, 'tautan' => null,
                            ])
                        @endforeach
                    </div>

                    </div>
                </div>
            </div>

            {{-- ============ PENYEWA ============ --}}
            <div class="dsb-rak dsb-bagian" x-show="tab === 'penyewa'" x-cloak>
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0f766e"><i class="bi bi-person-vcard"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Penyewa</h2>
                                <span class="dsb-kartu-sub">Siapa yang memesan, dan apa yang ditahan selama masa sewa.</span>
                            </div>
                        </div>
                    </div>
                    <div class="dsb-kartu-isi">

                    <div class="dsb-data">
                        @foreach ([
                            ['Nama', $sewa['nama'] ?? null, null],
                            {{-- Lewat api.whatsapp.com juga, bukan wa.me — satu aturan
                                 untuk seluruh halaman, supaya tidak ada satu tautan
                                 tersisa yang diam-diam berperilaku lain. --}}
                            ['WhatsApp', $sewa['whatsapp'] ?? null, $this->tautanWa('')],
                            ['Email', $sewa['email'] ?: null, $sewa['email'] ? 'mailto:'.$sewa['email'] : null],
                            ['Jaminan dititipkan', $sewa['jaminan'] ?: null, null],
                        ] as [$label, $nilai, $tautan])
                            @include('livewire.pages.admin.orcha.partials.baris-data', [
                                'label' => $label, 'nilai' => $nilai, 'tautan' => $tautan,
                            ])
                        @endforeach
                    </div>
                    @if ($sewa['catatan'])
                        <div class="orcha-alasan orcha-alasan-tenang mt-3">
                            <span class="orcha-label-kecil" style="color: var(--orc-tinta)">
                                <i class="bi bi-chat-left-text"></i> Catatan dari penyewa
                            </span>
                            <div class="mt-1">{{ $sewa['catatan'] }}</div>
                        </div>
                    @endif
                    </div>
                </div>
            </div>

            {{-- ============ SERAH TERIMA ============
                 Dua kolom berdampingan, persis seperti di lembar pengisiannya:
                 kiri keadaan waktu diserahkan, kanan waktu kembali. Sebagai enam
                 medan berderet, pasangan yang seharusnya dibandingkan terputus —
                 dan membandingkan itulah satu-satunya guna angka-angka ini. --}}
            <div class="dsb-rak dsb-bagian" x-show="tab === 'unit'" x-cloak>
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-speedometer2"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Serah Terima</h2>
                                <span class="dsb-kartu-sub">Keadaan unit saat diserahkan dan saat kembali.</span>
                            </div>
                        </div>
                    </div>
                    <div class="dsb-kartu-isi">

                    <div class="row g-3">
                        @foreach ([
                            ['ya', 'Saat diserahkan', 'bi-box-arrow-right', '', [
                                ['Waktu', ($sewa['diserahkan_pada'] ?? null)
                                    ? \Carbon\Carbon::parse($sewa['diserahkan_pada'])->locale('id')->translatedFormat('d M Y, H:i')
                                    : null],
                                ['Kilometer', $sewa['kilometer_awal'] ? number_format((int) $sewa['kilometer_awal'], 0, ',', '.') : null],
                                ['Bahan bakar', $sewa['bahan_bakar_awal'] ?: null],
                            ]],
                            ['tidak', 'Saat kembali', 'bi-box-arrow-in-left', 'kembali', [
                                ['Waktu', ($sewa['dikembalikan_pada'] ?? null)
                                    ? \Carbon\Carbon::parse($sewa['dikembalikan_pada'])->locale('id')->translatedFormat('d M Y, H:i')
                                    : null],
                                ['Kilometer', $sewa['kilometer_akhir'] ? number_format((int) $sewa['kilometer_akhir'], 0, ',', '.') : null],
                                ['Bahan bakar', $sewa['bahan_bakar_akhir'] ?: null],
                            ]],
                        ] as [$penanda, $judulKolom, $ikon, $ragam, $medan])
                            <div class="col-12 col-lg-6">
                                <div class="orcha-keadaan {{ $ragam }}">
                                    <div class="orcha-keadaan-kepala">
                                        <i class="bi {{ $ikon }}"></i> {{ $judulKolom }}
                                    </div>
                                    <div class="row g-2">
                                        @foreach ($medan as $urut => [$label, $nilai])
                                            <div class="{{ $urut === 0 ? 'col-12' : 'col-6' }}">
                                                @include('livewire.pages.admin.orcha.partials.medan', [
                                                    'label' => $label, 'nilai' => $nilai, 'tautan' => null,
                                                ])
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        {{-- Jarak tempuh dihitungkan; kedua angkanya sudah ada di layar. --}}
                        @php
                            $kmAwal = (int) ($sewa['kilometer_awal'] ?? 0);
                            $kmAkhir = (int) ($sewa['kilometer_akhir'] ?? 0);
                        @endphp
                        @if ($kmAwal > 0 && $kmAkhir > $kmAwal)
                            <div class="col-12">
                                <span class="orcha-selisih">
                                    <i class="bi bi-signpost-split"></i>
                                    {{ number_format($kmAkhir - $kmAwal, 0, ',', '.') }} km ditempuh
                                </span>
                            </div>
                        @endif
                    </div>

                    </div>
                </div>
            </div>

            {{-- ============ PEMERIKSAAN FISIK ============
                 Dua kolom berdampingan, bukan dua daftar terpisah: yang dicari
                 admin adalah barisnya yang BERUBAH, dan itu hanya terlihat kalau
                 keduanya sejajar. --}}
            <div class="dsb-rak dsb-bagian" x-show="tab === 'unit'" x-cloak>
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-clipboard-check"></i></span>
                            <div>
                                <h2 class="dsb-kartu-judul">Pemeriksaan Fisik</h2>
                                <span class="dsb-kartu-sub">Bagian yang <strong>memburuk</strong> selama masa sewa ditandai merah.</span>
                            </div>
                        </div>
                    </div>
                    <div class="dsb-kartu-isi">

                    @if (empty($sewa['kondisi_awal']) && empty($sewa['kondisi_akhir']))
                        <div class="orcha-alasan orcha-alasan-tenang mb-0">
                            Belum ada pemeriksaan yang dicatat. Isi lewat
                            <a href="{{ route('admin.orcha.penyewaan.serah-terima', $penyewaanId) }}" wire:navigate
                                class="fw-bold text-decoration-none">lembar serah terima</a>.
                        </div>
                    @else
                        <div class="orcha-gulung">
                            <table class="table table-sm align-middle orcha-tabel mb-0">
                                <thead>
                                    <tr>
                                        <th>Bagian</th>
                                        <th style="width:28%">Saat diserahkan</th>
                                        <th style="width:28%">Saat kembali</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($bagianPeriksa as $kunci => $label)
                                        @php
                                            $urutan = array_keys($pilihanKondisi);
                                            $awal = data_get($sewa, "kondisi_awal.$kunci");
                                            $akhir = data_get($sewa, "kondisi_akhir.$kunci");
                                            $memburuk = $awal && $akhir
                                                && array_search($akhir, $urutan, true) > array_search($awal, $urutan, true);
                                        @endphp
                                        <tr class="{{ $memburuk ? 'table-danger' : '' }}">
                                            <td class="small">{{ $label }}</td>
                                            <td class="small">{{ $pilihanKondisi[$awal] ?? '—' }}</td>
                                            <td class="small fw-semibold">
                                                {{ $pilihanKondisi[$akhir] ?? '—' }}
                                                @if ($memburuk)
                                                    <span class="orcha-lencana-awas ms-1">
                                                        <i class="bi bi-exclamation-triangle-fill"></i> kerusakan baru
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- ============ PILIHAN PESAN WHATSAPP ============

         Popup berdiri sendiri, bukan modal Bootstrap: kelasnya memang terpasang,
         tetapi JS-nya tidak pernah dimuat di repo ini, dan aset Vite pun tidak
         ikut ter-deploy. Tombol ber-data-bs-toggle karenanya diam saja di server.

         Pesannya disusun di komponen, bukan di sini: nominal, tenggat, dan aturan
         dendanya berasal dari rujukan Orcha yang sama dengan yang dipakai kwitansi,
         jadi angka di percakapan tidak pernah berbeda dari angka di berkas. --}}
    @if (! empty($sewa))
        <div class="orcha-lembar" id="pilihanWa" hidden>
            <div class="orcha-lembar-tirai" onclick="orchaTutupLembar('pilihanWa')"></div>

            <div class="orcha-lembar-isi" role="dialog" aria-modal="true" aria-label="Kirim pesan WhatsApp">
                <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                    <div>
                        <div class="fw-bold orcha-judul-ikon" style="font-size:1.05rem">
                            <i class="bi bi-whatsapp" style="color:#25d366"></i>
                            Kirim pesan ke {{ $sewa['nama'] ?? 'penyewa' }}
                        </div>
                        <div class="text-muted" style="font-size:.8rem">
                            Pesannya sudah terisi lengkap dengan angka dan jadwalnya — tinggal periksa lalu kirim.
                        </div>
                    </div>

                    <button type="button" class="orcha-hapus-baris" aria-label="Tutup"
                        onclick="orchaTutupLembar('pilihanWa')">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                @foreach ($this->pilihanPesan() as $pilihan)
                    {{-- href memuat versi POLOS; data-wa-pesan memuat yang berpenanda.

                         Skrip di partial salin-wa merakit emojinya di peramban lalu
                         menyusun ulang tautannya saat diklik — emoji tidak pernah ikut
                         melewati respons server, dan justru di perjalanan itulah ia
                         berubah jadi tanda tanya. Bila skripnya tidak sempat jalan,
                         yang terkirim tetap kalimat utuh tanpa emoji. --}}
                    <a class="orcha-pilihan-wa"
                        href="{{ $this->tautanWa($pilihan['polos']) }}"
                        data-wa-pesan="{{ $pilihan['pesan'] }}"
                        target="_blank" rel="noopener">
                        <span class="orcha-ikon {{ $pilihan['rupa'] }}">
                            <i class="bi {{ $pilihan['ikon'] }}"></i>
                        </span>

                        <span class="flex-grow-1">
                            <span class="d-block fw-bold" style="font-size:.92rem;color: var(--orc-tinta)">
                                {{ $pilihan['judul'] }}
                            </span>
                            <span class="d-block text-muted" style="font-size:.78rem">
                                {{ $pilihan['ringkas'] }}
                            </span>
                        </span>

                        <i class="bi bi-box-arrow-up-right text-muted"></i>
                    </a>
                @endforeach

                {{-- Selalu ada, di bawah pilihan yang sudah terisi: kadang yang perlu
                     disampaikan memang tidak ada di daftar mana pun. --}}
                <a class="orcha-pilihan-wa orcha-pilihan-wa-polos"
                    href="{{ $this->tautanWa('') }}"
                    target="_blank" rel="noopener">
                    <span class="orcha-ikon orcha-ikon-netral">
                        <i class="bi bi-chat-dots"></i>
                    </span>

                    <span class="flex-grow-1">
                        <span class="d-block fw-bold" style="font-size:.92rem;color: var(--orc-tinta)">
                            Buka percakapan kosong
                        </span>
                        <span class="d-block text-muted" style="font-size:.78rem">
                            Menulis sendiri, tanpa pesan siap pakai
                        </span>
                    </span>

                    <i class="bi bi-box-arrow-up-right text-muted"></i>
                </a>
            </div>
        </div>
    @endif

    {{-- ============ PILIHAN PESAN KE VENDOR ============

         Terpisah dari popup penyewa, bukan digabung jadi satu daftar panjang.
         Keduanya menuju NOMOR yang berbeda, dan satu salah kirim berarti
         harga modal terkirim ke penyewa. --}}
    @if (! empty($sewa) && data_get($sewa, 'vendor.kontak'))
        <div class="orcha-lembar" id="pilihanWaVendor" hidden>
            <div class="orcha-lembar-tirai" onclick="orchaTutupLembar('pilihanWaVendor')"></div>

            <div class="orcha-lembar-isi" role="dialog" aria-modal="true" aria-label="Kirim pesan ke vendor">
                <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                    <div>
                        <div class="fw-bold orcha-judul-ikon" style="font-size:1.05rem">
                            <i class="bi bi-building" style="color:#b45309"></i>
                            Kirim pesan ke {{ data_get($sewa, 'vendor.nama') }}
                        </div>
                        <div class="text-muted" style="font-size:.8rem">
                            Nama dan nomor penyewa tidak ikut dikirim — vendor cukup tahu unit,
                            waktu, dan titik jemputnya.
                        </div>
                    </div>

                    <button type="button" class="orcha-hapus-baris" aria-label="Tutup"
                        onclick="orchaTutupLembar('pilihanWaVendor')">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                @foreach ($this->pilihanPesanVendor() as $pilihan)
                    <a class="orcha-pilihan-wa"
                        href="{{ $this->tautanWaVendor($pilihan['polos']) }}"
                        data-wa-pesan="{{ $pilihan['pesan'] }}"
                        target="_blank" rel="noopener">
                        <span class="orcha-ikon {{ $pilihan['rupa'] }}">
                            <i class="bi {{ $pilihan['ikon'] }}"></i>
                        </span>

                        <span class="flex-grow-1">
                            <span class="d-block fw-bold" style="font-size:.92rem;color: var(--orc-tinta)">
                                {{ $pilihan['judul'] }}
                            </span>
                            <span class="d-block text-muted" style="font-size:.78rem">
                                {{ $pilihan['ringkas'] }}
                            </span>
                        </span>

                        <i class="bi bi-box-arrow-up-right text-muted"></i>
                    </a>
                @endforeach

                <a class="orcha-pilihan-wa orcha-pilihan-wa-polos"
                    href="{{ $this->tautanWaVendor('') }}"
                    target="_blank" rel="noopener">
                    <span class="orcha-ikon orcha-ikon-netral">
                        <i class="bi bi-chat-dots"></i>
                    </span>

                    <span class="flex-grow-1">
                        <span class="d-block fw-bold" style="font-size:.92rem;color: var(--orc-tinta)">
                            Buka percakapan kosong
                        </span>
                        <span class="d-block text-muted" style="font-size:.78rem">
                            Menulis sendiri, tanpa pesan siap pakai
                        </span>
                    </span>

                    <i class="bi bi-box-arrow-up-right text-muted"></i>
                </a>
            </div>
        </div>
    @endif

    @include('livewire.pages.admin.orcha.partials.salin-wa')
    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
