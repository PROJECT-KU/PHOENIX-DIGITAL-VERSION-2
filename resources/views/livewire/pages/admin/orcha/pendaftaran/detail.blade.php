@section('title')
Detail Pendaftaran || lemon
@stop

@php
    $asalOrcha = rtrim(str_replace('/api/v1', '', config('orcha.url')), '/');
    $tautanBukti = fn ($jalur) => $jalur
        ? (str_starts_with($jalur, 'http') ? $jalur : $asalOrcha . $jalur)
        : null;

    $wa = fn ($nomor) => 'https://wa.me/' . preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $nomor));

    $tagihan = $pendaftaran['tagihan'] ?? [];
    $pembayaran = $pendaftaran['pembayaran'] ?? [];
    $pembatalan = $pendaftaran['pembatalan'] ?? null;
    $peserta = $pendaftaran['peserta'] ?? [];
    $belumIsi = collect($pendaftaran['peserta_belum_isi'] ?? [])
        ->map(fn ($nama) => mb_strtolower(trim($nama)))
        ->all();

    /* Berapa PESERTA TERDATA yang riwayat kesehatannya sudah masuk.

       Bukan kesehatan_terisi, yang menghitung BARIS riwayat kesehatan. Dua
       angka itu berbeda begitu ada riwayat yang namanya tidak cocok dengan satu
       pun peserta — dan itu terjadi setiap kali seorang peserta diganti orang
       lain: riwayat milik yang digantikan tetap tersimpan. Dulu kepala kartu
       membaca angka yang kedua sementara lencana per baris membaca yang
       pertama, sehingga kartunya bisa berbunyi "3 dari 4 sudah mengisi" dengan
       hanya dua baris bertanda hijau, tanpa ada yang menjelaskan selisihnya. */
    /* Kursi yang sudah dibayar tetapi belum punya nama. Dihitung di sini,
       sekali, karena dipakai dua tempat: baris kosong di daftar peserta dan
       keterangan di bawahnya. */
    $kursiTanpaNama = max(0, (int) ($pendaftaran['jumlah_peserta'] ?? 0) - count($peserta));

    $sudahIsiJumlah = collect($peserta)
        ->pluck('nama')
        ->map(fn ($nama) => mb_strtolower(trim((string) $nama)))
        ->reject(fn ($nama) => in_array($nama, $belumIsi, true))
        ->count();

    /* Riwayat kesehatan yang tidak lagi dimiliki siapa pun di daftar peserta.

       Tidak disembunyikan: isinya data kesehatan orang sungguhan, dan yang
       perlu tahu bahwa ia masih tersimpan adalah admin — bukan tidak ada
       siapa-siapa. */
    $kesehatanYatim = max(0, (int) ($pendaftaran['kesehatan_terisi'] ?? 0) - $sudahIsiJumlah);

    $persenBayar = ($tagihan['total'] ?? 0) > 0
        ? min(100, round(($tagihan['sudah'] ?? 0) / $tagihan['total'] * 100))
        : 0;

    // Jarak ke keberangkatan dan tenggat pelunasannya. Inilah yang menentukan
    // tindakan admin hari ini — bukan tanggalnya sendiri — dan menghitungnya
    // dari kalender adalah pekerjaan yang berulang setiap kali halaman dibuka.
    /*
     | ->locale('id') DIPASANG DI SINI, bukan di tiap pemakaian.
     |
     | APP_LOCALE=en, jadi translatedFormat() pada Carbon yang locale-nya
     | belum disetel memulangkan nama bulan Inggris — tanpa galat, tanpa
     | tanda apa pun. Halaman ini sempat menulis "Berangkat 28 Dec 2026" di
     | lencana kepala sementara kartu di bawahnya menulis "Senin, 28 Desember
     | 2026", karena yang satu menyetel locale dan yang lain lupa.
     |
     | Disetel di sumbernya supaya pemakaian berikutnya — termasuk yang belum
     | ditulis — ikut benar. $tenggat memakai copy(), dan copy() membawa
     | locale-nya serta.
     */
    $berangkat = ! empty($pendaftaran['tanggal_berangkat'])
        ? \Carbon\Carbon::parse($pendaftaran['tanggal_berangkat'])->locale('id')->startOfDay()
        : null;
    $sisaHari = $berangkat ? now()->startOfDay()->diffInDays($berangkat, false) : null;

    $hariPelunasan = (int) ($aturanBayar['pelunasan_hari_sebelum'] ?? 0);
    $tenggat = $berangkat && $hariPelunasan > 0 ? $berangkat->copy()->subDays($hariPelunasan) : null;
    $lunas = $tagihan['lunas'] ?? false;
    $tenggatLewat = $tenggat && ! $lunas && $tenggat->isPast();

    /*
     | Nominal tiap pilihan Bantu Bayar, dirakit DI SINI.
     |
     | Kartunya dulu cuma menyebut "Uang muka (DP)" tanpa satu angka pun, dan
     | berapa rupiah yang benar-benar ditagihkan baru terlihat SESUDAH
     | tautannya jadi — saat tagihannya sudah terbit di DOKU dan tidak bisa
     | ditarik. Admin yang ingin memastikan uang mukanya memang 30% tidak
     | punya apa pun untuk dibaca; ditanyakan 8 Des 2026.
     |
     | Yang MENGHITUNG tetap Orcha (TagihanPesanan::nominalUntukJenis);
     | ini cuma membacakan angka yang sudah dikirimnya. Dua rumus sejajar
     | untuk satu angka uang pasti berselisih suatu saat, dan yang terbaca
     | admin di sini harus persis yang akan ditagihkan di sana.
     |
     | Begitu ada uang yang masuk, "uang muka" berarti SISANYA — bukan 30%
     | lagi. Itu aturan Orcha, dan menyebutnya 30% di sini akan membuat admin
     | menjanjikan angka yang tidak akan muncul di halaman bayarnya.
     */
    $bbRp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $bbSudah = (int) ($tagihan['sudah'] ?? 0);
    $bbAdaMasuk = 0 < $bbSudah;
    $bbSisa = (int) ($tagihan['sisa'] ?? 0);
    $bbPersenDp = (int) ($tagihan['dp_persen'] ?? 0);
    $bbDp = $bbAdaMasuk ? $bbSisa : (int) ($tagihan['dp'] ?? 0);

    $bbLabelDp = 'Uang muka (DP) — '.$bbRp($bbDp)
        .($bbAdaMasuk
            ? ' · sisa tagihannya'
            : ' · '.$bbPersenDp.'% dari '.$bbRp($tagihan['total'] ?? 0));

    $bbLabelLunas = 'Pelunasan — seluruh sisanya '.$bbRp($bbSisa);

    $bbTermin = collect($angsuran['rencana']['termin'] ?? [])
        ->first(fn ($t) => ($t['status'] ?? '') !== 'lunas');

    $bbLabelAngsuran = 'Angsuran — termin berikutnya'
        .($bbTermin ? ' '.$bbRp($bbTermin['kurang'] ?? 0) : '');

    /*
     | Angka yang akan ditagihkan untuk jenis yang SEDANG dipilih.
     |
     | Dibaca dari variabel yang sama dengan ketiga label di atas — BUKAN
     | dihitung ulang. Dua rumus sejajar untuk satu angka uang pasti
     | berselisih suatu saat, dan selisihnya baru ketahuan sesudah tagihannya
     | terbit di DOKU dan tidak bisa ditarik.
     |
     | Perlu ada karena angkanya di dalam <select> BISA TERPOTONG: elemen itu
     | tidak membungkus dan tidak memberi elipsis, ia memotong begitu saja.
     | Sudah terjadi dan dilaporkan lewat tangkapan layar — yang terbaca
     | "Pelunasan — seluruh sisanya Rp", angkanya hilang seluruhnya. Lebarnya
     | sudah dibetulkan di bawah, tetapi lebar bukan jaminan: nama jenis yang
     | lebih panjang atau layar yang lebih sempit mengembalikan cacat yang
     | sama. Baris ini yang membuat angkanya selalu terbaca utuh.
     */
    $bbNominalTerpilih = match ($bantuJenis) {
        'dp' => $bbDp,
        'pelunasan' => $bbSisa,
        'angsuran' => (int) ($bbTermin['kurang'] ?? 0),
        'sebagian' => (int) preg_replace('/\D/', '', (string) $bantuNominal),
        default => 0,
    };
@endphp
<div>
    {{-- Kerangka mengikuti Pesanan Toko (bahasa rupa dsb-*): satu kisi 12
         kolom, kartu putih datar, kepala kartu berikon. Dua layar yang
         dikerjakan orang yang sama tidak perlu dipelajari dua kali. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    {{-- Gaya khusus layar ini. Ditulis INLINE, bukan lewat Vite: public/build
         di-gitignore sehingga berkas hasil build tidak pernah sampai ke
         server. --}}
    <style>
    /* ===== Bilah perbuatan, kartunya sendiri =====

       Bentuknya BILAH, bukan kartu isi: padding rendah dan tanpa judul, jadi
       ia terbaca sebagai perkakas dan bukan sebagai "ada isi di sini".
       Itulah yang dulu membuatnya dipindah ke kepala — bukan karena ia
       berdiri sendiri, melainkan karena ia memakai bobot kartu isi untuk
       sederet tombol. */
    /* Tata letaknya PINDAH ke partials/gaya: layar Pembagian memakai bentuk
       yang sama, dan dua salinan yang terpisah pasti berbeda jawabannya suatu
       hari. Nama .pd-bilah tetap dipakai di sini dan ikut dicocokkan di sana.
       Yang tinggal di berkas ini hanya yang memang khas layar ini: penjaga
       laci dan dua tombol yang perlakuannya berbeda. */

    /* Keadaan, di sepertiga kanan kepala.

       Lebar itu memang kosong selama ini — keberatan yang dulu dipakai untuk
       menolak memisahkan bilah perbuatan ("yang atas menyisakan sepertiga
       lebar kosong di kanan nama"). Sekarang keberatan itu terjawab oleh
       isi, bukan oleh menyatukan dua hal yang berbeda jenis. */
    .pd-keadaan-kepala { align-self: flex-start; }
    .pd-teks-pendek { display: none; }
    .pd-keadaan { display: inline-flex; align-items: center; gap: 9px; }
    .pd-keadaan .orcha-label-kecil { margin: 0; white-space: nowrap; }
    .pd-pilih-status { width: auto; min-width: 170px; font-weight: 700; }

    /* Dua pangkas yang MENJEBAK laci, dan mengikutinya ke mana pun ia pindah.

       .dsb-kartu memangkas isinya (overflow) supaya sudut membulatnya rapi.
       Laci yang terbuka ikut terpangkas di sana, dan yang terlihat bukan laci
       terpotong melainkan laci yang seolah tidak pernah terbuka.

       Begitu kartunya diberi z-index selain auto ia jadi KONTEKS PENUMPUKAN
       sendiri, dan z-index 40 milik .pd-laci-isi cuma berlaku DI DALAM
       kartunya — lawannya .pd-tab-bilah yang sticky dengan z-index 25.
       Riwayatnya panjang: masalah yang sama sudah muncul di kartu perkakas
       lama dan di kepala, dan tiap kali bilahnya pindah tempat, aturan ini
       HARUS ikut pindah. Kalau tidak, laci Ubah dan Unduh berhenti bekerja
       tanpa satu pun galat.

       Keduanya dibuka HANYA selama ada laci yang terbuka. Kalau selamanya,
       bilahnya akan menutupi tab yang menempel tiap kali halaman digulir. */
    .pd-bilah:has(.pd-laci[open]) { overflow: visible; z-index: 30; position: relative; }

    @media (max-width: 767.98px) {
        /* Melebar penuh di bawah nama: kotak pilih selebar 170px yang berbagi
           baris dengan label membuat keduanya terpotong. */
        .pd-keadaan-kepala { width: 100%; }
        .pd-keadaan { flex: 1 1 100%; justify-content: space-between; }
        .pd-pilih-status { flex: 1 1 auto; min-width: 0; max-width: 60%; }
    }
    /* Tiga pita lebar, dan batasnya DIUKUR — bukan dipilih dari daftar
       breakpoint bawaan.

       Enam tombolnya memakai 943px (116+185+190+116+125+171, plus lima jarak
       8px). Lebar isi bilahnya terukur begini:

           768 → 655    1024 → 899    1200 → 768    1280 → 846
           1470 → 1036  1920 → 1486   2560 → 2126

       Jadi satu baris baru muat mulai ±1400px. Di bawah itu ia MEMBUNGKUS,
       dan yang membungkus sendirian di baris terakhir jadi satu tombol
       selebar layar. Karena itu jumlah per barisnya ditentukan, bukan
       dibiarkan: tiga-tiga di tengah, dua-dua di sempit — keduanya habis
       dibagi enam, jadi tidak pernah ada baris yang isinya cuma satu. */

    /* ≥1400px: enam sebaris, MENGISI penuh.

       flex: 1 1 auto, bukan lebar sewajarnya. Dengan lebar sewajarnya ada
       sisa 92px di 1470, 542px di 1920, dan 1182px di 2560 — menganga di
       kanan "Kirim WhatsApp", dan itu yang dipotret pemilik proyek. Sisa itu
       sekarang dibagi rata ke keenam tombol, jadi lebarnya tetap sebanding
       dengan panjang namanya dan tidak ada yang menganga. */

    /* 768–1399.98px: tiga sebaris, dua baris penuh.

       Sepertiga dari 655 (lebar tersempit di pita ini) = 213px, dan nama
       terpanjang — "Bagi Kursi & Kamar" — memakai 190px. Muat tanpa
       memendekkan namanya, jadi di pita ini namanya TIDAK dipendekkan. */

    /* Di bawah 768px: DUA tombol sebaris, bukan satu.

       Bentuk lamanya flex: 1 1 auto, dan di 390px itu berarti tiap tombol
       melebar sendiri sampai hampir selalu memakan satu baris penuh: enam
       tombol jadi lima baris, ±330px tinggi yang harus dilewati SEBELUM satu
       pun angka terlihat. Di layar 844px itu dua perlima halaman pertama
       dipakai oleh perkakas.

       Basisnya calc(50% - 6px), bukan 50%: jarak 8px di antara keduanya ikut
       dihitung dari lebar baris. Dengan 50% mereka berjumlah 100% + 8px dan
       membungkus satu per baris lagi — gagal dengan cara yang terlihat persis
       seperti sebelum dibetulkan. Dikurangi 6, bukan 4, supaya pembulatan
       sub-piksel tidak menjatuhkannya kembali. */

    /* Hanya di bawah 576px namanya dipendekkan dan Kembali jadi ikon saja.
       Di 576–767 separuh baris masih ≥231px — nama panjangnya muat, jadi
       tidak ada alasan memendekkannya. */
    @media (max-width: 575.98px) {

        /* Kembali menyusut jadi ikon saja — ia jalan keluar, bukan tindakan
           yang dicari orang di layar ini, dan satu baris penuh untuknya
           mendorong angka yang dicari ke bawah lipatan. Namanya tetap ada
           lewat aria-label.

           Pemilihnya HARUS ikut anak-langsung, .pd-bilah-isi > …: aturan
           basis 50% di atas memakai dua kelas, jadi .pd-bilah-kembali
           sendirian kalah khusus dan kalah. Terpotret sekali dalam putaran
           ini — tombol panah kosong selebar setengah baris, yaitu persis
           lubang yang sedang dibetulkan, dibuat oleh perbaikannya sendiri. */
        .pd-bilah-isi > .pd-bilah-kembali { flex: 0 0 auto; }

        /* Tindakan utama mengisi sisa baris pertama di sebelah Kembali.

           Basisnya tetap separuh baris, bukan auto. Dengan auto basisnya
           sekecil tulisannya, dan di 575px tombol KETIGA ikut muat di baris
           pertama — pasangannya berantakan dan "Kirim WhatsApp" tinggal
           sendirian di baris terakhir selebar 467px. Terukur dalam putaran
           ini: 41 154 256 229 229 467. Dengan basis separuh, tombol ketiga
           tidak pernah muat, dan grow-nya tetap membuatnya menyerap sisa di
           sebelah Kembali yang cuma selebar ikon. */
        .pd-bilah-isi > .pd-bilah-utama { flex: 1 1 calc(50% - 6px); }

        /* Nama panjang punya bentuk pendek, bukan dipotong.
           Dipotong, "Bagi Kursi & Kam…" terbaca sebagai layar yang rusak;
           bentuk pendeknya tetap kalimat utuh. */
        .pd-teks-panjang { display: none; }
        .pd-teks-pendek { display: inline; }
    }

    /* ===== Bantu Bayar (DOKU) ===== */

    /* Medan dan tombol DIPISAH jadi dua baris.

       Dulu ketiganya satu kisi `1fr 1fr auto`, dan kolom `auto` itu tiga
       tombol berdampingan — "Buatkan Tagihan", "Surat tagihan (PDF)",
       "Tutup" — yang menghabiskan separuh lebar kartu. Dua dropdown-nya
       tinggal ±255px, dan `<select>` yang kesempitan TIDAK membungkus dan
       TIDAK memberi elipsis: ia memotong. Yang terbaca di tangkapan layar
       pemilik proyek "Pelunasan — seluruh sisanya Rp" — angka uangnya hilang
       seluruhnya, di layar yang justru dipakai untuk menagih.

       Kisinya juga tidak lagi dipatok dua kolom: jenis "Sebagian" memunculkan
       medan ketiga, dan medan keempat di kisi tiga kolom membungkus
       sendirian. auto-fit membagi rata berapa pun jumlahnya. */
    /* .pd-bantu-bayar, BUKAN .pd-bantu.

       Nama yang kedua sudah dipakai sepuluh kali di layar ini untuk
       KETERANGAN KECIL di bawah isian, dan dipakai ulang di sini ia menabrak
       keduanya sekaligus: wadah Bantu Bayar mewarisi `font-size: .76rem` dan
       warna redup milik keterangan, sementara sepuluh keterangan itu
       mendadak jadi `display: flex` bergap 16px — yang pada keterangan
       berisi lebih dari satu anak membuka celah 16px di tengah kalimat.
       Dua-duanya lolos dari tujuh angka: tidak ada yang tertimpa, tidak ada
       yang menggulir, cuma ukuran huruf yang salah di tempat yang salah. */
    .pd-bantu-bayar { display: flex; flex-direction: column; gap: 16px; }

    .pd-bantu-medan {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(260px, 100%), 1fr));
        align-items: start; gap: 14px;
    }

    /* Satu BILAH bertint, bukan dua benda yang dipisah garis.

       Isinya memang berjauhan — keterangan di kiri, tombol di kanan — dan di
       layar lebar jaraknya sampai ratusan piksel. Di atas latar putih itu
       terbaca sebagai lubang; di atas bilah bertint ia terbaca sebagai satu
       benda yang isinya di kedua ujung. Yang berubah cuma latarnya. */
    .pd-bantu-kaki {
        display: flex; flex-wrap: wrap; align-items: center; gap: 12px;
        padding: 11px 14px;
        border: 1px solid var(--dsb-tepi); border-radius: 13px; background: #f8fafc;
    }

    /* Angka yang akan ditagihkan, di luar <select> supaya tidak bisa
       terpotong oleh apa pun. */
    .pd-bantu-tegas { margin: 0; font-size: .84rem; color: var(--dsb-redup); }
    .pd-bantu-tegas strong {
        font-size: 1.02rem; color: var(--orc-tinta); font-variant-numeric: tabular-nums;
    }

    /* margin-left:auto, bukan justify-content:space-between pada induknya:
       saat angkanya belum ada, barisnya TIDAK merender apa pun di kiri, dan
       space-between lalu melempar tombolnya ke kiri. */
    /* flex-wrap WAJIB di sini.

       Tanpa itu tombolnya tidak punya pilihan selain MENYUSUT, dan di 390px
       ketiganya berbagi ±320px: labelnya meluber keluar kotaknya dan saling
       menimpa — "Buatkan Tag", "Surat tagihan (P", "Tutup". Ketujuh angka
       kerapian baku TIDAK menangkapnya, karena yang bertabrakan teksnya,
       bukan kotaknya. */
    .pd-bantu-tombol {
        display: flex; flex-wrap: wrap; align-items: center; gap: 9px; margin-left: auto;
    }

    /* Tagihan yang SUDAH jadi: panel tersendiri, bukan lanjutan borangnya.

       Keadaannya memang lain — borang di atas masih bisa diubah, yang ini
       sudah terbit di DOKU dan tidak bisa ditarik. Dulu keduanya satu
       tumpukan putih yang cuma dipisah garis putus-putus, jadi batas antara
       "masih bisa diubah" dan "sudah terkirim ke gerbang" tidak terbaca. */
    .pd-tagihan {
        margin-top: 16px; padding: 14px 15px;
        border: 1px solid #c7ecd8; border-radius: 14px; background: #f6fcf9;
        display: flex; flex-direction: column; gap: 11px;
    }

    .pd-tagihan-atas { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }

    /* Tenggatnya ke ujung kanan: kepala panel lalu berisi di kedua ujungnya,
       bukan empat lencana berkerumun di kiri dengan separuh baris kosong. */
    .pd-tagihan-tenggat { margin-left: auto; }

    /* Fakta tagihannya jadi PETAK berlabel yang mengisi lebar.

       Bentuknya sengaja sama dengan rak pecahan di kartu Uang Masuk: dua
       tempat yang menjawab pertanyaan sejenis — "berapa, dari mana angkanya"
       — tidak perlu dipelajari dua kali. Dituliskan sendiri di sini, tidak
       memakai kelas kartu sebelah, supaya kedua layar bisa berubah
       masing-masing tanpa saling menyeret. */
    .pd-tagihan-rak {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(190px, 100%), 1fr));
        gap: 8px;
    }
    .pd-tagihan-rak .petak {
        display: flex; flex-direction: column; gap: 1px; min-width: 0;
        padding: 8px 11px; border: 1px solid #d9eee4; border-radius: 11px; background: #fff;
    }
    .pd-tagihan-rak .lbl {
        font-size: .62rem; letter-spacing: .05em; text-transform: uppercase;
        font-weight: 700; color: #2f7152;
    }
    .pd-tagihan-rak .nilai {
        font-size: .9rem; font-weight: 800; color: var(--orc-tinta);
        font-variant-numeric: tabular-nums; overflow-wrap: anywhere;
    }
    .pd-tagihan-rak .ket { font-size: .66rem; color: #5f7c6e; }
    .pd-tagihan-rak .is-utama .nilai { color: #14683f; }

    .pd-tagihan-ket { margin: 0; color: var(--dsb-redup); font-size: .82rem; line-height: 1.55; }

    /* Keterangan penutup jadi bilah selebar panel, bukan satu baris pendek
       yang menyisakan dua pertiga baris kosong di kanannya. */
    .pd-tagihan-nota {
        display: flex; gap: 9px; align-items: flex-start;
        padding: 9px 12px; border-radius: 11px; background: #fff; border: 1px solid #d9eee4;
        color: #45635a; font-size: .78rem; line-height: 1.55;
    }
    .pd-tagihan-nota > i { color: #2f7152; margin-top: 1px; }
    /* flex:1 supaya paragrafnya MERENTANG selebar bilahnya. Tanpa ini ia
       menyusut seukuran teksnya, dan di layar lebar barisnya berhenti 207px
       sebelum tepi — terukur di 1920. Latarnya memang tetap penuh, tapi
       teks yang berhenti di tengah bilah terbaca sebagai bilah yang
       separuhnya kosong. */
    .pd-tagihan-nota p { margin: 0; flex: 1 1 auto; min-width: 0; }

    /* Tautannya ditampilkan UTUH, bukan disembunyikan di balik tombol salin.
       Admin yang menyalin lalu menempel ke WhatsApp perlu bisa memastikan
       yang tersalin memang tautan pembayaran, bukan sisa papan klip
       sebelumnya — dan kalau penyalinnya gagal, masih ada yang bisa diblok
       dengan tetikus.

       "Lihat Halamannya" PINDAH ke dalam kotaknya. Tautannya cuma mengisi
       separuh kotak dan separuh sisanya kosong melompong; tombol yang menuju
       alamat yang sama persis itulah isi yang paling pantas menempatinya —
       dan deret tombol di bawah berkurang satu, jadi dua yang tersisa bisa
       mengisi barisnya tanpa sisa. */
    .pd-tagihan-tautan {
        display: flex; align-items: center; gap: 10px;
        background: #fff; border: 1px solid #d9eee4; border-radius: 11px;
        padding: 7px 7px 7px 13px;
    }
    .pd-tagihan-tautan code {
        flex: 1 1 auto; min-width: 0; overflow-wrap: anywhere;
        color: #0f172a; font-size: .82rem;
    }
    .pd-tagihan-tautan .dsb-tombol { flex: 0 0 auto; }

    /* Dua tombol MENGISI barisnya. Kirim ke Pelanggan dua kali lebih lebar:
       ia tindakan utama di sini, dan satu baris berisi dua tombol sama besar
       membuat keduanya berhenti menunjuk mana yang dimaksud. */
    .pd-tagihan-tombol { display: flex; flex-wrap: wrap; gap: 9px; }
    .pd-tagihan-tombol > * { flex: 1 1 auto; min-width: 0; justify-content: center; }
    .pd-tagihan-tombol > .pd-tombol-wa { flex-grow: 2; }

    /* Hijaunya terlihat tanpa harus di-hover, sama dengan layar Pembatalan. */
    .pd-tombol-wa { background: #16a34a; color: #fff; border-color: transparent; }
    .pd-tombol-wa i.bi { color: inherit; }
    @media (hover: hover) and (pointer: fine) {
        .pd-tombol-wa:hover { background: #15803d; color: #fff; border-color: transparent; }
    }

    @media (max-width: 575.98px) {
        /* Tindakan utamanya selebar penuh, dua sisanya berbagi baris
           berikutnya — 2+1, bukan tiga berdesakan.

           calc(50% - 5px), bukan 50%: gap 9px ikut menghitung lebar baris,
           jadi dua item 50% berjumlah 100%+9px dan membungkus satu per
           baris. Patokan yang sama dipakai bilah perbuatan di kepala. */
        .pd-bantu-tombol { width: 100%; margin-left: 0; }
        .pd-bantu-tombol > * {
            flex: 1 1 calc(50% - 5px); min-width: 0; justify-content: center;
        }
        .pd-bantu-tombol > .is-utama { flex-basis: 100%; }

        /* Kotak tautan bertumpuk. Berdampingan, alamatnya tinggal ±120px —
           dan alamat pembayaran adalah hal yang paling perlu terbaca utuh
           sebelum disalin. */
        .pd-tagihan-tautan { flex-direction: column; align-items: stretch; padding: 10px 11px; }
        .pd-tagihan-tautan .dsb-tombol { justify-content: center; }

        .pd-tagihan-tombol > * { flex: 1 1 100%; }

        /* Begitu kepalanya membungkus, tenggatnya tidak lagi "di ujung kanan
           baris yang sama" melainkan satu lencana menggantung sendirian di
           kanan baris keduanya. Di sini ia ikut rata kiri. */
        .pd-tagihan-tenggat { margin-left: 0; }
    }

    /* ===== Deret lencana di kepala ===== */
    .pd-lencana-kepala {
        display: flex; flex-wrap: wrap; align-items: center; gap: 7px; margin-top: 7px;
    }

    /* ===== Kisi fakta: SATU aliran, bukan dua kolom =====

       Dulu kartu ini dibelah dua kolom: keterangan pemesan di kiri, keterangan
       perjalanan di kanan. Keduanya tidak pernah sama panjang — pemesan punya
       empat medan, perjalanan punya empat BARIS berikon yang jauh lebih tinggi
       — jadi kolom yang lebih pendek berakhir di tengah jalan sementara
       tetangganya terus ke bawah. Terukur: 113px petak putih pada 1280px, dan
       181px begitu ada catatan pemesan.

       Yang menipu: tujuh angka baku menyebut tampilan itu BERSIH. Petak putih
       di dasar kolom bukan wadah kosong (kolomnya berisi), bukan tumpang
       tindih, dan tidak membuat halaman menggulir. Mata melihatnya, alat tidak
       — maka dibuatkan probe sendiri (ruangMati).

       Perbaikannya bukan menambal jaraknya, melainkan membubarkan kolomnya:
       semua fakta jadi ubin dalam satu aliran lentur, judul kelompoknya selebar
       kartu. Ubin yang melar (flex-grow) membuat baris terakhir selalu penuh
       berapa pun jumlah ubinnya — kisi auto-fit tidak bisa begitu, ia
       meninggalkan sel kosong saat jumlah ubin tidak habis dibagi kolom. */
    .pd-fakta {
        display: flex; flex-wrap: wrap; gap: 10px;
        container-type: inline-size; container-name: fakta-pemesan;
    }

    /* Judul kelompok selebar kartu: ia yang mematahkan baris, sehingga
       kelompoknya tetap terbaca walau ubinnya mengalir bebas. */
    .pd-fakta > .pd-blok-judul { flex: 1 1 100%; margin-bottom: 0; }
    .pd-fakta > .pd-blok-judul.is-lanjut { margin-top: 8px; }
    .pd-fakta > .pd-blok-judul.is-jalan i.bi { color: #2563eb; }

    /* Catatan & blok lain yang memang selebar kartu. */
    .pd-fakta > .pd-fakta-lebar { flex: 1 1 100%; margin-top: 4px; }

    /* Lebarnya PECAHAN, bukan patokan minimum — dan patokannya lebar KARTU,
       bukan lebar layar.

       Dua-duanya lahir dari cacat nyata. Dengan `flex-basis` minimum, jumlah
       ubin per baris berubah-ubah menurut lebar: pada satu ukuran empat ubin
       jadi 3 + 1, dan ubin yang sendirian itu melar selebar kartu untuk
       memuat dua kata. Dengan pecahan, empat ubin selalu jatuh 4 atau 2 per
       baris — habis dibagi, tidak pernah ada yang sendirian.

       Dan patokannya @container: panel ini bersanding dengan sidebar 300px
       yang baru muncul pada ≥1200px, jadi kartu pada layar 1200px justru
       LEBIH SEMPIT daripada kartu pada layar 1100px. @media akan memberi
       bentuk lebar kepada yang sempit, persis terbalik. */
    .pd-ubin {
        flex: 1 1 calc(50% - 5px); min-width: 0;
        display: flex; align-items: center; gap: 11px;
        padding: 10px 12px;
        border: 1px solid #eef2f7; border-radius: 12px; background: #f8fafc;
    }
    @container fakta-pemesan (min-width: 62rem) {
        .pd-ubin { flex-basis: calc(25% - 7.5px); }
    }
    @container fakta-pemesan (max-width: 30rem) {
        .pd-ubin { flex-basis: 100%; }
    }
    .pd-ubin-isi { min-width: 0; }
    .pd-ubin .orcha-label-kecil { margin-bottom: 1px; }

    /* overflow-wrap: email sepanjang 44 huruf tidak boleh melebarkan kartunya
       — satu alamat panitia sekolah sudah cukup membuat halaman menggulir
       mendatar di tablet. */
    .pd-ubin-nilai {
        display: block; font-weight: 700; font-size: .9rem; line-height: 1.35;
        color: var(--orc-tinta); overflow-wrap: anywhere;
    }
    a.pd-ubin-nilai { color: var(--orc-primer); text-decoration: none; }
    a.pd-ubin-nilai:hover { text-decoration: underline; }

    .pd-ubin-ikon {
        width: 34px; height: 34px; flex: 0 0 34px;
        border-radius: 10px; display: inline-flex; align-items: center;
        justify-content: center; font-size: .95rem; line-height: 1; color: #fff;
    }
    .pd-ubin-ikon > i { display: inline-flex; line-height: 1; }
    .pd-ubin-ikon.is-pemesan { background: linear-gradient(135deg, #a78bfa, #6d28d9); }
    .pd-ubin-ikon.is-jalan { background: linear-gradient(135deg, #60a5fa, #2563eb); }

    /* Catatan pemesan: sebahasa dengan ubin di atasnya.

       Sebelumnya `bg-light` bawaan Bootstrap — satu slab kelabu pekat yang
       jadi benda paling mencolok di kartu, padahal isinya keterangan
       tambahan. Warnanya sekarang sama dengan ubin fakta, dan yang
       membedakannya ikon kutip, bukan bobot warna. */
    .pd-catatan-pemesan {
        padding: 11px 13px; border: 1px solid #eef2f7;
        border-radius: 12px; background: #f8fafc;
    }

    .pd-blok-judul {
        display: flex; align-items: center; gap: 7px; margin-bottom: 14px;
        font-size: .72rem; font-weight: 800; letter-spacing: .05em;
        text-transform: uppercase; color: #94a3b8;
    }
    .pd-blok-judul i.bi { color: #7c3aed; font-size: .88rem; line-height: 1; }
    .pd-blok-judul i.bi::before { display: block; line-height: 1; }

    /* ===== Kartu pembatalan =====
       Pita merah di tepi kiri, bukan bingkai merah seluruh kartu: yang perlu
       ditandai urgensinya, bukan seluruh isinya. */
    .pd-kartu-batal { border-left: 4px solid #dc2626; }

    /* ===== Keterangan kecil di bawah isian ===== */
    .pd-bantu { color: var(--dsb-redup); font-size: .76rem; margin-top: 5px; }

    /* Lencana keadaan pembayaran: bentuk Bootstrap dilepas, warnanya tetap
       dari .orcha-lencana-bayar-* supaya satu arti satu warna di seluruh
       panel Orcha. */
    .pd-lencana-bayar { border-radius: 999px; padding: 5px 10px; font-size: .72rem; font-weight: 700; }

    /* Dua tombol kaki kartu peserta: setengah lebar masing-masing, ditambat
       ke dasar kartu lewat .dsb-kartu-isi.is-tegak. */

    /* Ubin ringkasan uang sama tinggi walau kalimatnya beda panjang. */
    .pd-detail .orcha-ringkas { height: 100%; }

    /* Kalimat tenggat: paragraf biasa, bukan baris lentur.

       .orcha-tenggat dipasang inline-flex ber-gap, jadi tiap potongan kalimat
       jadi benda terpisah yang dibungkus sendiri-sendiri. Di layar sempit "Rp"
       berdiri sendirian satu baris dengan jarak ganjil di kanannya, dan
       kalimatnya tidak lagi terbaca sebagai kalimat. */
    .pd-detail .orcha-tenggat { display: block; line-height: 1.65; }
    .pd-detail .orcha-tenggat > i { margin-right: 5px; }

    /* ===== Pita jemputan =====
       Selebar kartu, berubin. Satu ubin per titik, melebar sendiri mengisi
       baris supaya tidak ada sisa ruang di ujung kanan. */
    .pd-jemput { margin-top: clamp(16px, 2vw, 22px); padding-top: clamp(16px, 2vw, 22px); border-top: 1px solid #f1f5f9; }
    .pd-jemput-rak { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 10px; }
    .pd-jemput-rak > .orcha-jemput-blok { margin: 0; }

    /* ===== Kaki kartu pembayaran =====
       Tiga angka penutup, ditambat ke dasar kartu oleh is-tegak. */
    /* Jarak sebelum kaki kartu dipasang dari ATAS — pada baris terakhir,
       bukan pada kakinya sendiri.

       Kakinya sudah meminta `margin-top: 16px` di bawah ini, dan permintaan itu
       TIDAK PERNAH SAMPAI: `.dsb-kartu-isi.is-tegak > :last-child` menyetel
       `margin-top: auto` dengan kekhususan yang sama persis dan dimuat lebih
       dulu — auto yang menang. Di kartu yang punya kelebihan tinggi, auto
       mendorong kaki ke dasar dan jaraknya kebetulan ada. Di kartu yang pas
       setinggi isinya — satu pembayaran saja — tidak ada kelebihan tinggi,
       auto jadi NOL, dan kakinya menempel rapat ke petak pembayaran terakhir.
       Itu yang terlihat di tangkapan layar pemilik proyek.

       Dipasang di baris terakhir supaya `margin-top: auto` tetap hidup:
       dorongan ke dasar itu sengaja, ia yang mencegah petak putih di kaki
       kartu yang direntangkan setinggi tetangganya. Margin tidak saling
       meluruh di dalam flex, jadi keduanya berlaku — 16px sebagai LANTAI,
       auto sebagai dorongan. */
    .orcha-bayar-baris:has(+ .pd-kaki-bayar) { margin-bottom: 16px; }

    .pd-kaki-bayar {
        margin-top: 16px; padding: 13px 15px; border-radius: 13px;
        background: #f8fafc; border: 1px solid var(--dsb-tepi);
        display: flex; flex-direction: column; gap: 7px; font-size: .82rem;
    }
    .pd-kaki-bayar .baris { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; }
    .pd-kaki-bayar .baris > span:first-child { color: var(--dsb-redup); }
    .pd-kaki-bayar strong { font-variant-numeric: tabular-nums; }
    .pd-kaki-bayar .is-redup { font-size: .76rem; color: #94a3b8; }
    .pd-kaki-bayar .is-redup em { font-style: normal; }
    .pd-kaki-bayar .is-lunas strong { color: #15803d; }
    .pd-kaki-bayar .is-kurang strong { color: #b45309; }
    .pd-kaki-bayar .baris + .baris:last-child { border-top: 1px dashed #e2e8f0; padding-top: 8px; }

    /* ===== Tab halaman detail =====

       Tiga tab, dan namanya kata sehari-hari. Menempel di atas supaya tetap
       terjangkau dari bagian mana pun. */
    .pd-tab-bilah {
        position: sticky; top: 0; z-index: 25;
        margin: 0 0 18px; padding: 10px 0 12px;
        background: linear-gradient(#f6f7fb 78%, rgba(246, 247, 251, 0));
    }

    /* Satu kendali bersegmen yang MENGISI lebar, bukan tiga pil berkerumun
       di kiri.

       Bentuk lamanya flex + gap dengan pil seukuran isinya, jadi di 1470px
       ketiganya memakai sepertiga lebar dan dua pertiga sisanya kosong —
       dipotret pemilik proyek, dan keluhannya sama persis dengan yang sudah
       dibetulkan di layar Daftarkan Rombongan.

       grid dengan minmax(0, 1fr) per kolom, bukan flex: 1. Keduanya membagi
       rata, tetapi anak flex punya min-width: auto, jadi "Pemesan & Catatan"
       menolak menyempit dan ketiga kolomnya berhenti sama lebar. minmax(0,
       …) yang membuat pembagiannya benar-benar rata. */
    .pd-tab-deret {
        display: grid; grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr);
        gap: 4px; padding: 4px;
        border: 1px solid var(--dsb-tepi); border-radius: 15px; background: #fff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
    }
    .pd-tab {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        cursor: pointer; min-height: 42px; padding: 0 12px;
        border: 0; border-radius: 11px; background: transparent;
        color: #475569; font-size: .88rem; font-weight: 700;
        white-space: nowrap; overflow: hidden;
        transition: background .15s ease, color .15s ease;
    }
    .pd-tab i.bi { color: #94a3b8; font-size: .95rem; flex-shrink: 0; }
    .pd-tab.is-aktif {
        background: #7c3aed; color: #fff;
        box-shadow: 0 6px 14px rgba(124, 58, 237, .24);
    }
    .pd-tab.is-aktif i.bi { color: #fff; }
    .pd-tab:focus-visible { outline: 2px solid #7c3aed; outline-offset: -2px; }
    @media (hover: hover) and (pointer: fine) {
        .pd-tab:not(.is-aktif):hover { background: #f4f1fe; color: #1c1f26; }
    }

    /* Nama panjang punya bentuk pendek di layar sempit.

       Di 390px tiap kolom tinggal ±120px, dan "Pemesan & Catatan" tidak muat
       — dipotong, yang tersisa di layar "Pemesan & Cat…". Menumpuk ketiganya
       jadi tiga baris penuh juga bukan jawaban: bilah ini MENEMPEL di atas,
       jadi tingginya dibayar sepanjang halaman digulir. */
    .pd-tab-pendek { display: none; }
    @media (max-width: 575.98px) {
        .pd-tab { gap: 6px; padding: 0 8px; font-size: .82rem; }
        .pd-tab-panjang { display: none; }
        .pd-tab-pendek { display: inline; }
    }

    /* x-cloak: tanpa ini SELURUH tab tergambar sekejap sebelum Alpine
       menyalakan x-show — halaman berkedip panjang lalu memendek, dan yang
       melihatnya mengira sesuatu hilang. */
    [x-cloak] { display: none !important; }

    /* ===== Tombol yang dikelompokkan =====

       Bilah perkakas sempat memuat sepuluh tombol sejajar. Untuk orang yang
       tidak setiap hari memakai aplikasi, sepuluh pilihan setara berarti
       sepuluh hal yang harus dibaca sebelum menekan satu. Yang sering dipakai
       tinggal di luar; sisanya masuk ke dua laci berlabel. */
    .pd-laci { position: relative; }
    .pd-laci > summary {
        list-style: none; cursor: pointer;
    }
    .pd-laci > summary::-webkit-details-marker { display: none; }
    .pd-laci-isi {
        position: absolute; z-index: 40; top: calc(100% + 6px); left: 0;
        min-width: 230px; padding: 7px; border-radius: 14px;
        background: #fff; border: 1px solid var(--dsb-tepi);
        box-shadow: 0 18px 36px -12px rgba(15, 23, 42, .28);
        display: flex; flex-direction: column; gap: 3px;
    }
    .pd-laci-isi > a, .pd-laci-isi > button {
        display: flex; align-items: center; gap: 9px; width: 100%;
        padding: 9px 11px; border-radius: 10px; border: 0; cursor: pointer;
        background: none; text-align: left; text-decoration: none;
        color: #334155; font-size: .84rem; font-weight: 600;
    }
    .pd-laci-isi i.bi { font-size: .95rem; width: 18px; text-align: center; }
    @media (hover: hover) and (pointer: fine) {
        .pd-laci-isi > a:hover, .pd-laci-isi > button:hover { background: #f1f5f9; }
    }

    /* ===== Catatan internal =====
       Ungu, bukan kuning atau abu-abu. Kuning sudah berarti "ada yang perlu
       dikerjakan" di layar ini, dan abu-abu sudah berarti "tidak ada datanya".
       Catatan internal bukan keduanya: ia keterangan yang sengaja ditulis
       seseorang, dan satu-satunya yang perlu menonjol darinya adalah bahwa ia
       tidak terbaca pelanggan. */
    .pd-catatan-dalam {
        padding: 13px 15px; border-radius: 13px;
        background: #faf5ff; border: 1px solid #e9d5ff;
    }
    .pd-catatan-dalam .orcha-label-kecil { color: #7c3aed; margin-bottom: 0; }
    .pd-catatan-dalam .dsb-tautan { font-size: .78rem; }

    .pd-catatan-kepala {
        display: flex; flex-wrap: wrap; align-items: center;
        justify-content: space-between; gap: .4rem .75rem;
        margin-bottom: .25rem;
    }

    /* ===== Zona hapus =====
       Merahnya terlihat tanpa hover. Tombol hapus yang baru berubah warna saat
       disentuh tidak membedakan dirinya dari tombol lain justru pada saat ia
       paling perlu dibedakan: sebelum ditekan. */
    .pd-zona-hapus {
        display: flex; align-items: flex-start; gap: 13px; flex-wrap: wrap;
        padding: 15px; border-radius: 14px;
        background: #fef2f2; border: 1px solid #fecaca;
    }
    .pd-zona-teks { flex: 1 1 280px; min-width: 0; display: flex; flex-direction: column; gap: 3px; }
    .pd-zona-teks > strong { font-size: .92rem; color: #991b1b; }
    .pd-zona-teks > span { font-size: .8rem; line-height: 1.55; color: #7f1d1d; }
    .pd-zona-hapus .dsb-tombol { margin-left: auto; align-self: center; }

    /* ===== Teks bantu di bawah isian =====
       Bahasa rupa dasbor hanya punya .dsb-label-ket, yang duduk DI DALAM
       labelnya. Yang dibutuhkan borang di layar ini kalimat penuh di bawah
       kotaknya — "angka ini yang mengalikan harga paket jadi tagihan" tidak
       muat sebagai kurungan di sebelah label, dan justru kalimat itulah yang
       mencegah satu angka diketik sembarangan. */
    .pd-bantu {
        margin-top: 5px; font-size: .76rem; line-height: 1.5;
        color: var(--dsb-redup);
    }

    /* ===== Nota: penolakan yang masih bisa dilanjutkan =====
       Bukan toast. Toast hilang sendiri, dan satu-satunya penolakan yang
       menawarkan jalan keluar ("lanjutkan, lebihi kuota") tidak boleh hilang
       sebelum dibaca. */
    .pd-nota {
        display: flex; align-items: flex-start; gap: 11px; flex-wrap: wrap;
        padding: 13px 15px; border-radius: 14px;
        background: #fffbeb; border: 1px solid #fde68a;
        color: #78350f; font-size: .84rem; line-height: 1.55;
    }
    .pd-nota strong { color: #713f12; }
    .pd-nota i.bi:first-child { color: #d97706; font-size: 1rem; margin-top: 1px; }
    .pd-nota .dsb-tombol { margin-left: auto; }

    /* ===== Pita: kartu setinggi satu baris =====
       Dipakai bagian yang isinya memang cuma satu kalimat. Kartu penuh untuk
       satu kalimat meninggalkan petak putih sebesar dirinya sendiri. */
    /* Pita = catatan setinggi isinya, BUKAN kartu yang kebetulan hampir kosong.

       Padding kartu bawaan 16–22px, dan untuk isi setinggi dua baris itu
       menghasilkan kotak setinggi ±90px yang tiga perempatnya putih — terbaca
       seperti kartu yang gagal dimuat, bukan seperti catatan satu kalimat.
       Yang diperkecil ruangnya, bukan hurufnya: kalimatnya tetap harus
       terbaca oleh admin yang menjelaskannya ke pelanggan lewat telepon. */
    .dsb-kartu-isi.pd-pita { padding: 13px 16px; }

    .pd-pita { display: flex; align-items: center; gap: 13px; flex-wrap: wrap; }
    /* Ikon dan teks satu benda: hanya tombolnya yang boleh turun baris. */
    .pd-pita-utama { display: flex; align-items: center; gap: 13px; flex: 1 1 260px; min-width: 0; }
    .pd-pita > .dsb-tombol { margin-left: auto; flex-shrink: 0; }
    .pd-pita .dsb-ikon { flex-shrink: 0; }
    .pd-pita-teks { min-width: 0; display: flex; flex-direction: column; gap: 2px; }
    .pd-pita-teks > strong { font-size: .92rem; color: var(--dsb-tinta); }
    .pd-pita-teks > span { font-size: .82rem; color: var(--dsb-redup); line-height: 1.5; }
    .pd-pita-teks b { color: var(--dsb-tinta); }

    /* ===== Bilah tautan pengisian kesehatan =====

       Alamatnya MENGISI barisnya dan tombolnya duduk di dalam kotak yang sama.
       Bentuk lama (alamat kiri, tombol kanan, space-between) meninggalkan
       lubang selebar dua pertiga kartu, karena alamatnya cuma sepertiga lebar.

       Bentuknya sengaja kembar dengan .pd-tagihan-tautan di kartu Bantu Bayar:
       yang ditampilkan memang benda yang sama — satu alamat berikut perbuatan
       atasnya. Belum disatukan jadi satu kelas bersama karena yang satu lagi
       baru saja diukur dan diuji; penyatuannya dicatat di docs/RENCANA.md. */
    .pd-tautan-kesehatan {
        display: flex; flex-direction: column; gap: 9px;
        padding: 12px 14px; margin-bottom: 16px;
        border: 1px solid var(--dsb-tepi); border-radius: 14px; background: #f8fafc;
    }
    .pd-tautan-kepala { display: flex; flex-direction: column; gap: 2px; }
    .pd-tautan-kepala .lbl {
        display: inline-flex; align-items: center; gap: 6px;
        font-size: .72rem; font-weight: 800; letter-spacing: .04em;
        text-transform: uppercase; color: #475569;
    }
    .pd-tautan-kepala .lbl i.bi { color: #16a34a; font-size: .9rem; }
    .pd-tautan-kepala .ket { font-size: .78rem; color: var(--dsb-redup); line-height: 1.5; }

    .pd-tautan-isi {
        display: flex; align-items: center; gap: 8px;
        padding: 7px 7px 7px 13px;
        border: 1px solid #e2e8f0; border-radius: 11px; background: #fff;
    }
    /* min-width: 0 wajib — tanpa itu anak flex memakai min-width:auto dan
       alamat panjang melebarkan halaman alih-alih membungkus. */
    .pd-tautan-isi code {
        flex: 1 1 auto; min-width: 0; overflow-wrap: anywhere;
        font-size: .8rem; color: #334155;
    }
    .pd-tautan-isi .dsb-tombol { flex: 0 0 auto; }

    /* ===== Baris peserta: titik jemput punya kolomnya sendiri di ≥768px ===== */
    .pd-peserta-nama { font-weight: 600; min-width: 0; overflow-wrap: anywhere; }
    .pd-peserta-nama.is-redup { color: var(--dsb-redup); font-weight: 600; }
    .pd-peserta-titik {
        display: flex; align-items: center; gap: 5px; min-width: 0;
        font-size: .78rem; color: var(--dsb-redup);
    }
    .pd-peserta-titik > i.bi { flex-shrink: 0; }
    .pd-peserta-titik > span { min-width: 0; overflow-wrap: anywhere; }
    .pd-peserta-aksi {
        display: flex; flex-wrap: wrap; align-items: center; gap: 8px;
        justify-content: flex-end;
    }

    /* ===== Sepasang keterangan di kartu Setoran Peserta =====
       Lentur dengan basis 320px, bukan kisi dua kolom: masing-masing
       bersyarat sendiri, jadi kisi akan menyisakan separuh baris kosong
       pada pendaftaran yang cuma memunculkan satu di antaranya. Berdua
       mereka berbagi baris; sendirian ia mengisi penuh. */
    .pd-setoran-ket { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 14px; }
    .pd-setoran-awas,
    .pd-setoran-ancar {
        flex: 1 1 320px; min-width: 0; margin: 0;
        display: flex; gap: 10px; padding: 12px 14px; border-radius: 13px;
        font-size: .82rem; line-height: 1.6;
    }
    .pd-setoran-awas { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
    .pd-setoran-awas strong { color: #78350f; }
    .pd-setoran-ancar {
        background: #f8fafc; border: 1px solid var(--dsb-tepi); color: var(--dsb-redup);
    }
    /* Ikon ditambat ke BARIS PERTAMA kalimatnya. Dibiarkan jadi anak lentur
       setinggi kotak, glifnya duduk di tengah tinggi — pada paragraf empat
       baris ia mengapung jauh dari kata pertama yang ditunjuknya. Cacat yang
       sama sudah diperbaiki begini di kartu Peserta dan di layar formulir. */
    .pd-setoran-awas > i.bi,
    .pd-setoran-ancar > i.bi {
        font-size: 1rem; line-height: 1.5; flex-shrink: 0;
        align-self: flex-start; margin-top: 1px;
    }
    .pd-setoran-ancar > i.bi { color: #7c3aed; }

    /* ===== Panel riwayat setoran =====
       Berbingkai dan berkepala, bukan daftar telanjang di bawah garis: tanpa
       bingkai ia terbaca sebagai teks yang tercecer di bawah kartu alih-alih
       bagian dari kartunya. */
    .pd-riwayat-setor {
        padding: 14px; border-radius: 15px;
        border: 1px solid var(--dsb-tepi); background: #fbfcfe;
    }
    /* Jarak atasnya ditulis dengan pemilih SETARA, bukan `.pd-riwayat-setor`
       saja.

       Panel ini anak TERAKHIR .dsb-kartu-isi.is-tegak, dan di sana berlaku
       `.dsb-kartu-isi.is-tegak > :last-child { margin-top: auto }` yang
       berkekhususan (0,3,0). `margin-top: 16px` dengan kekhususan (0,1,0)
       kalah tanpa galat apa pun: terukur jaraknya 0px, panelnya menempel
       pada bilah kaki di atasnya, dan dua kotak bergaris yang bersentuhan
       terbaca sebagai satu kotak yang garisnya patah. Pemilih di bawah
       berkekhususan sama (0,3,0) dan ditulis BELAKANGAN, jadi ia yang
       menang. Jebakan yang sama sudah menggigit `.pd-kaki` di kartu ini —
       di situ jalan keluarnya padding, karena padding tidak ikut ditimpa. */
    .dsb-kartu-isi.is-tegak > .pd-riwayat-setor { margin-top: 16px; }
    .pd-riwayat-kepala {
        display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px;
        margin-bottom: 11px;
    }
    .pd-riwayat-judul {
        display: inline-flex; align-items: center; gap: 7px;
        font-size: .72rem; font-weight: 800; letter-spacing: .05em;
        text-transform: uppercase; color: #94a3b8;
    }
    .pd-riwayat-judul i.bi { color: #7c3aed; font-size: .85rem; }
    /* Jumlah catatan + totalnya didorong ke kanan: tanpa itu sisi kanan
       kepala panel jadi dua pertiga baris yang kosong. */
    .pd-riwayat-hitung {
        margin-left: auto; font-size: .78rem; color: var(--dsb-redup);
    }
    .pd-riwayat-hitung strong { color: var(--dsb-tinta); }

    /* Petak bernama, sama seperti .orcha-peserta — dan karena alasan yang
       sama: anak kisi yang tidak menyebut petaknya ditaruh otomatis, lalu
       melar mengikuti kolom yang berlebar 1fr. */
    .pd-setor-baris {
        display: grid;
        grid-template-columns: 34px minmax(0, 1fr);
        grid-template-areas: "awal angka" "awal meta" "aksi aksi";
        align-items: center; gap: 3px 11px;
        padding: 10px 12px; border: 1px solid var(--dsb-tepi);
        border-radius: 13px; background: #fff;
    }
    /* 12px, satu angka dengan baris peserta di kartu yang sama. Dua irama
       berbeda di satu kartu membuat mata mencari aturannya dan tidak
       menemukan apa pun. */
    .pd-setor-baris + .pd-setor-baris { margin-top: 12px; }

    /* ===== Panel isian "Catat setoran" =====
       Jaraknya 12px ATAS dan BAWAH, satu angka dengan jarak antar-baris.
       Tanpa margin atas ia menempel persis di bawah baris namanya — dua
       kotak bergaris yang bersentuhan terbaca sebagai satu kotak yang
       garisnya patah di tengah. */
    .pd-setor-form {
        margin: 12px 0; padding: 14px; border-radius: 15px;
        border: 1px solid var(--dsb-tepi); background: #f8fafc;
    }
    .pd-setor-form-kaki {
        display: flex; flex-wrap: wrap; gap: 9px; justify-content: flex-end;
        margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--dsb-tepi);
    }
    @media (max-width: 575.98px) {
        .pd-setor-form-kaki > .dsb-tombol { flex: 1 1 0; justify-content: center; }
    }

    /* ===== Setoran bernama di luar daftar peserta ===== */
    .pd-setor-luar {
        margin-top: 12px; padding: 13px 14px; border-radius: 15px;
        background: #fffbeb; border: 1px solid #fde68a; color: #92400e;
    }
    .pd-setor-luar-baris {
        display: flex; flex-wrap: wrap; align-items: baseline;
        justify-content: space-between; gap: 4px 12px; font-size: .86rem;
    }
    .pd-setor-luar-baris + .pd-setor-luar-baris { margin-top: 6px; }
    .pd-setor-ikon {
        grid-area: awal; width: 34px; height: 34px; border-radius: 11px;
        display: grid; place-items: center;
        background: #ecfdf5; color: #047857; font-size: .95rem;
    }
    .pd-setor-ikon i.bi::before { display: block; line-height: 1; }
    .pd-setor-angka {
        grid-area: angka; min-width: 0;
        display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 8px;
    }
    .pd-setor-angka strong { font-size: .92rem; color: var(--dsb-tinta); }
    .pd-setor-angka > span {
        font-size: .82rem; color: var(--dsb-redup); min-width: 0;
        overflow-wrap: anywhere;
    }
    .pd-setor-meta {
        grid-area: meta; min-width: 0;
        display: flex; flex-wrap: wrap; align-items: center; gap: 3px 12px;
        font-size: .76rem; color: var(--dsb-redup);
    }
    .pd-setor-meta > span {
        display: inline-flex; align-items: center; gap: 5px;
        min-width: 0; overflow-wrap: anywhere;
    }
    .pd-setor-meta i.bi { flex-shrink: 0; }
    .pd-setor-catatan { color: #7c3aed; }
    .pd-setor-aksi { grid-area: aksi; display: flex; justify-content: flex-start; }

    @media (min-width: 768px) {
        .pd-setor-baris {
            grid-template-columns: 34px minmax(0, 1fr) minmax(0, 1.25fr) auto;
            grid-template-areas: "awal angka meta aksi";
            gap: 12px;
        }

        .pd-setor-aksi { justify-content: flex-end; }
    }

    /* ===== Kaki kartu: SATU bilah, keterangan kiri + perbuatan kanan =====

       Bentuknya sama dengan .pd-bantu-kaki, dan itu bukan kebetulan: tiga kaki
       kartu berbeda bentuk di satu halaman membuat mata mencari aturannya dan
       tidak menemukan apa pun. Kisi 1fr 1fr yang lama merentangkan tiap tombol
       sampai separuh kartu — pada kartu selebar 2000px itu dua slab raksasa,
       salah satunya bahkan tidak bisa ditekan. */
    /* 20px, bukan 18 — dan bukan selera.

       Jaraknya dulu terbaca 8px karena penunjuknya cuma paragraf telanjang
       yang menempel ke baris peserta terakhir, sehingga kalimat tentang
       MENGGANTI peserta terbaca sebagai keterangan milik peserta di atasnya.
       Sekarang ia benda tersendiri, dan jaraknya disamakan dengan irama di
       dalam kartu ini: 16px antar-blok, 20px sebelum kakinya.

       PADDING, bukan margin — dan itu bukan selera.
       `.dsb-kartu-isi.is-tegak > :last-child { margin-top: auto }` di
       dasbor-gaya berkebobotan (0,3,0) dan MENIMPA margin-top mana pun yang
       ditulis di sini; pada flex tanpa ruang sisa, auto berarti nol. Terukur:
       jarak baris peserta ke kakinya 0px walau rulenya menyebut 20. Padding
       tidak ikut ditimpa, dan margin-top: auto tetap hidup menjalankan
       tugasnya menambatkan kaki ke dasar kartu. Jebakan yang sama sudah
       menggigit di kaki kartu Bantu Bayar, dan di situ jalan keluarnya
       berbeda (margin-bawah pada baris SEBELUMNYA) karena di sana yang
       mendahuluinya selalu benda yang sama. */
    .pd-kaki { padding-top: 20px; }
    .pd-kaki-peserta {
        display: flex; flex-wrap: wrap; align-items: center; gap: 12px;
        padding: 11px 14px;
        border: 1px solid var(--dsb-tepi); border-radius: 13px; background: #f8fafc;
    }
    .pd-kaki-tombol { display: flex; flex-wrap: wrap; gap: 9px; margin-left: auto; }

    .pd-penunjuk {
        display: flex; gap: 8px; margin: 0 0 12px;
        color: var(--dsb-redup); font-size: .8rem; line-height: 1.55;
    }
    /* Di dalam bilah ia jadi kolom kiri yang melar, tanpa jarak bawah: yang
       memisahkannya dari tombol sekarang gap bilahnya. 320px basisnya supaya
       di layar sempit ia turun utuh, bukan terjepit jadi lajur satu kata. */
    .pd-kaki-peserta > .pd-penunjuk { flex: 1 1 320px; min-width: 0; margin: 0; }
    /* align-self: flex-start — ikonnya menempel ke BARIS PERTAMA.
       Tanpa itu, di dalam bilah ber-align-items: center ia melayang di tengah
       paragraf empat baris, terbaca sebagai tanda yang tidak menunjuk apa pun
       dan bukan sebagai awal kalimat. Terlihat di 390px. */
    .pd-penunjuk > i.bi {
        color: #7c3aed; line-height: 1.45; flex-shrink: 0;
        align-self: flex-start; margin-top: 1px;
    }
    .pd-penunjuk strong { color: var(--dsb-tinta); }

    /* Ragam sempit untuk kedua blok di atas — dan letaknya DI SINI, sesudah
       aturan dasarnya, bukan di blok @media yang sudah ada di atas berkas.

       Kebobotannya sama (0,1,0), jadi yang menang yang belakangan. Ditaruh di
       blok media yang lebih awal, `align-items: center` milik aturan dasar
       menimpa `stretch` milik ragam sempitnya: tombol di kotak tautan tetap
       mengecil dan berdiri di tengah alih-alih mengisi barisnya. Terukur di
       390px, dan tujuh angka melaporkan BERSIH untuk itu — tombol yang
       mengecil tidak menimpa apa pun dan tidak menggulirkan apa pun. */
    @media (max-width: 575.98px) {
        /* Kotak tautan: alamat di atas, tombolnya sebaris penuh di bawah.
           Berdampingan, alamatnya tinggal ±150px dan terpotong di tengah. */
        .pd-tautan-isi { flex-direction: column; align-items: stretch; padding: 10px 11px; }
        .pd-tautan-isi .dsb-tombol { justify-content: center; }

        /* Kaki kartu: tombol turun ke barisnya sendiri, dua-dua, dengan
           tindakan utama selebar penuh — pola yang sama dengan
           .pd-bantu-tombol di kartu Bantu Bayar. */
        .pd-kaki-tombol { width: 100%; margin-left: 0; }
        .pd-kaki-tombol > * { flex: 1 1 calc(50% - 5px); min-width: 0; justify-content: center; }
        .pd-kaki-tombol > .is-utama { flex-basis: 100%; }
    }

    /* Tombol yang tidak bisa ditekan. Tetap terbaca, tetapi tidak menjanjikan
       apa-apa: abu rata, tanpa angkatan saat disentuh. */
    .dsb-tombol.is-mati {
        background: #f8fafc; color: #94a3b8; border-color: var(--dsb-tepi);
        cursor: default; box-shadow: none;
    }
    .dsb-tombol.is-mati i.bi { color: #cbd5e1; }
    @media (hover: hover) and (pointer: fine) {
        .dsb-tombol.is-mati:hover { transform: none; border-color: var(--dsb-tepi); color: #94a3b8; }
    }
    /* ---- ringkasan angka RAB di formulir pindah paket ---- */
    /* Empat angka, dan jumlah kolomnya harus HABIS MEMBAGI empat.

       Dengan repeat(auto-fit, minmax(10rem, 1fr)) kolomnya jadi tiga pada
       kartu selebar ±690px: "Untung RAB" tertinggal sendirian di baris kedua
       dengan 69% lebar kosong di kanannya (terukur pada 768px). Pecahan
       tetap — dua, lalu empat — tidak pernah meninggalkan satu ubin
       sendirian. */
    .orcha-rab-ringkas {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .75rem 1.25rem;
        padding: .9rem 1.1rem;
        border: 1px solid #e3d9fb;
        border-radius: .9rem;
        background: #faf7ff;
    }
    .orcha-rab-ringkas > div { display: flex; flex-direction: column; gap: .1rem; min-width: 0; }
    .orcha-rab-ringkas strong { font-size: 1.02rem; color: #1f2937; }
    .orcha-rab-ringkas .text-muted { font-size: .78rem; }
    @container pindah-paket (min-width: 44rem) {
        .orcha-rab-ringkas { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    .orcha-rab-label {
        font-size: .72rem; font-weight: 600; letter-spacing: .04em;
        text-transform: uppercase; color: #7c3aed;
    }
    /* Rugi diberi warna supaya terbaca sebagai keadaan, bukan sebagai
       angka yang kebetulan bertanda minus. */
    .orcha-rab-rugi { color: #b91c1c; }
    .orcha-rab-catatan { margin: .6rem 0 0; font-size: .82rem; color: #92400e; }

    /* ===== Formulir Pindah Paket =====

       Dulu kisi Bootstrap: pemilih RAB col-12, lalu paket dan tanggal
       col-lg-6 berdampingan, lalu harga jual col-lg-6 SENDIRIAN. Medan
       terakhir itu menyisakan separuh kartu kosong — pada layar 2100px
       berarti pita putih selebar 1000px tepat di atas tombol yang paling
       menentukan di panel ini.

       Tiga medannya kini sebaris penuh, dan patokannya lebar KARTU: panel
       ini dipakai di layar dengan sidebar 300px yang baru muncul pada
       ≥1200px, jadi @media memberi bentuk lebar justru kepada kartu yang
       sempit. */
    .pd-pindah { container-type: inline-size; container-name: pindah-paket; }

    .pd-pindah-kisi { display: flex; flex-wrap: wrap; gap: .85rem; }

    /* <p> bawaan Bootstrap membawa margin bawah 1rem; keterangan medan harus
       menempel pada kotaknya, bukan mengambang setengah baris di bawahnya. */
    .pd-pindah-kisi .pd-bantu { margin-bottom: 0; }

    /* Selebar kartu: pemilih RAB, ringkasan angkanya, dan kaki tombol. */
    .pd-pindah-kisi > .pd-pindah-lebar { flex: 1 1 100%; min-width: 0; }

    /* Satu medan per baris pada kartu sempit; tiga sebaris begitu muat.
       Pecahan, bukan patokan minimum: dengan minimum, tiga medan jatuh
       2 + 1 pada lebar tertentu dan yang sendirian melar selebar kartu. */
    .pd-pindah-kisi > .pd-pindah-medan { flex: 1 1 100%; min-width: 0; }

    @container pindah-paket (min-width: 48rem) {
        .pd-pindah-kisi > .pd-pindah-medan { flex-basis: calc(33.333% - .57rem); }
    }

    /* Garis tipis memisahkan isian dari tindakannya: tanpa itu tombol
       "Pindahkan" menempel langsung di bawah medan harga dan terbaca
       sebagai bagian dari medan itu. */
    .pd-pindah-kaki {
        display: flex; flex-wrap: wrap; gap: .5rem;
        justify-content: flex-end; align-items: center;
        margin-top: .15rem; padding-top: .85rem;
        border-top: 1px dashed #eef2f7;
    }

    /* Riwayat: garis kiri sebagai runtun waktu, bukan kotak per baris.
       Kotak bergaris penuh memberi tiap baris berat yang sama dengan kartu di
       atasnya, padahal yang dibaca di sini urutannya. */
    /* ===== Riwayat pendaftaran: satu baris satu kejadian =====

       Dulu tiap kejadian memakan DUA baris: baris pertama lencana aksi +
       waktu + nama, baris kedua "ringkasan" yang — karena Orcha merakitnya
       sebagai "<aksi> — kunci: nilai" — diawali kalimat yang persis sama
       dengan lencananya. Pada jejak yang tidak punya rincian (membuka riwayat
       kesehatan, unduh kwitansi), baris kedua itu MURNI pengulangan: tiga
       puluh tiga kejadian jadi enam puluh enam baris, separuhnya tidak
       menambah satu pun keterangan.

       Sekarang: awalan yang mengulang lencananya dibuang, sisanya duduk di
       baris yang sama, dan tanggalnya naik jadi judul kelompok — jam saja
       yang tersisa di tiap baris. Nama pengubahnya ditambat ke tepi KANAN,
       jadi lebar kartu terpakai dari ujung ke ujung alih-alih berhenti di
       sepertiga kiri. */
    /* Penampungnya yang jadi patokan ukur, BUKAN kisinya sendiri.

       Container query tidak boleh mengubah elemen yang jadi containernya —
       aturannya diabaikan diam-diam. Pernah terjadi di sini: kisinya tetap
       grid di lebar ponsel sementara barisnya sudah jadi flex, jadi tiap
       baris mendarat di satu sel dan bertumpuk satu sama lain (terukur:
       tumpangTindih=3 pada 390px). Penampung terpisah menutup pintu itu. */
    .pd-jejak { container-type: inline-size; container-name: jejak-pendaftaran; }

    .pd-jejak-kisi {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) auto;
        align-items: baseline;
        /* Jarak antarkolom dari PADDING sel, bukan column-gap: garis pemisah
           digambar di tiap sel, dan gap membuatnya putus-putus tepat di
           antara kolom. */
        column-gap: 0;
    }

    /* Barisnya cuma pengelompok markah: selnya yang masuk kisi, supaya jam
       dan nama berjajar lurus antarbaris. Tanpa display:contents tiap baris
       jadi kisinya sendiri dan kolomnya tidak pernah sejajar. */
    .pd-jejak-baris { display: contents; }
    .pd-jejak-baris > * { padding: .4rem 0; border-top: 1px dashed #f1f5f9; }
    .pd-jejak-baris > .pd-jejak-jam,
    .pd-jejak-baris > .pd-jejak-teks { padding-right: .75rem; }

    .pd-jejak-hari {
        grid-column: 1 / -1;
        display: flex; align-items: center; gap: .5rem;
        margin-top: .9rem; padding-bottom: .15rem;
        font-size: .72rem; font-weight: 800; letter-spacing: .04em;
        text-transform: uppercase; color: #7c3aed;
    }
    .pd-jejak-hari:first-child { margin-top: 0; }
    .pd-jejak-hari .jumlah {
        font-size: .66rem; font-weight: 700; letter-spacing: 0;
        text-transform: none; color: #94a3b8;
        background: #f5f3ff; border-radius: 999px; padding: .05rem .45rem;
    }
    /* Garis tipis mengisi sisa lebar judul hari — tanpa itu, judul pendek
       seperti "13 Desember 2026" menyisakan pita kosong selebar kartu. */
    .pd-jejak-hari .garis { flex: 1 1 auto; height: 1px; background: #ede9fe; }

    .pd-jejak-jam {
        font-size: .76rem; font-weight: 700; color: #94a3b8;
        font-variant-numeric: tabular-nums; white-space: nowrap;
    }

    .pd-jejak-teks {
        display: flex; flex-wrap: wrap; align-items: center; gap: .4rem;
        min-width: 0;
    }

    /* flex, bukan inline-flex: sebagai sel kisi ia melar selebar kolomnya,
       dan isinya ditambat ke KANAN. Dengan inline-flex nama pendek berhenti
       di tengah kolom, jadi tepi kanan daftarnya bergerigi. */
    .pd-jejak-oleh {
        display: flex; align-items: center; justify-content: flex-end; gap: .3rem;
        font-size: .76rem; color: #64748b; white-space: nowrap;
    }
    .pd-jejak-oleh > i { color: #c4b5fd; }
    .pd-jejak-oleh .tanpa { color: #b6c0cc; font-style: italic; }

    /* Di kartu sempit kisinya dibubarkan: tiga kolom pada 320px menyisakan
       80px untuk kalimat. Patokannya lebar KARTU, bukan lebar layar —
       sidebar 300px baru muncul pada ≥1200px, jadi layar lebar belum tentu
       kartu lebar. */
    @container jejak-pendaftaran (max-width: 34rem) {
        .pd-jejak-kisi { display: block; }
        .pd-jejak-baris {
            display: flex; flex-wrap: wrap; align-items: center; gap: .4rem;
            padding: .45rem 0; border-top: 1px dashed #f1f5f9;
        }
        .pd-jejak-baris > * { padding: 0; border-top: 0; }
        .pd-jejak-oleh { margin-left: auto; }
    }
    /* Baris tanpa nama dibedakan dengan latar bergaris putus, bukan cuma
       tulisan abu: pada daftar empat puluh baris, warna tulisan saja tidak
       cukup memisahkan "ada tetapi belum terisi" dari "sudah terisi".

       Kalimat ini sengaja tidak memakai tulisan yang tergambar di lencananya.
       Komentar di <style> sebaris IKUT terkirim sebagai isi halaman, jadi
       menyebutnya di sini membuat uji "lencana itu tidak muncul" selalu
       merah — menunjuk markah, padahal yang cocok komentarnya. */
    .pd-kursi-kosong {
        /* !important bukan kemalasan: gaya .orcha-peserta datang dari partial
           gaya.blade.php yang disisipkan SESUDAH blok ini, dan kebobotannya
           sama (0,1,0) — jadi tanpa ini urutan berkas yang menentukan, dan
           urutan itu berubah begitu partialnya dipindah. */
        border-style: dashed !important;
        background: #fafafa !important;
    }
    .pd-kursi-kosong .orcha-inisial {
        background: #f1f5f9 !important;
        color: #94a3b8 !important;
    }

    .pd-jejak-ringkas {
        font-size: .84rem;
        color: #334155;
        min-width: 0;
        overflow-wrap: anywhere;
    }
    </style>

    <div class="dsb pd-detail" x-data="{ tab: 'uang' }">

        @if ($galat)
            <div class="alert alert-warning border-0 rounded-4">{{ $galat }}</div>
        @endif

        @if (empty($pendaftaran))
            <div class="dsb-kartu">
                <div class="dsb-kartu-isi dsb-kosong">
                    <span class="dsb-kosong-ikon"><i class="bi bi-person-x"></i></span>
                    <p class="dsb-kosong-judul">Data pendaftaran ini belum bisa ditampilkan</p>
                    <p class="dsb-kosong-ket">
                        Sambungan ke Orcha sedang tidak bisa dipakai, atau pendaftarannya sudah dihapus.
                    </p>
                    <a href="{{ route('admin.orcha.pendaftaran') }}" class="dsb-tombol is-lembut mt-3"
                        style="--ikon: #64748b">
                        <i class="bi bi-arrow-left"></i><span>Kembali ke daftar</span>
                    </a>
                </div>
            </div>
        @else

            {{-- ============ KEPALA ============

                 Mengikuti detail Pesanan Toko: nama besar, baris tanggal
                 berikon, lalu deret lencana keadaan — yang dicari mata saat
                 layar dibuka adalah "sudah sampai mana orang ini", bukan
                 judul halamannya.

                 Identitas dan bilah tindakan DISATUKAN. Dulu keduanya dua
                 kartu bertumpuk, dan yang atas menyisakan sepertiga lebar
                 kosong di kanan nama. --}}
            <header class="dsb-hero">
                <div class="dsb-hero-teks">
                    <h1 class="dsb-salam">{{ $pendaftaran['nama'] }}</h1>
                    <p class="dsb-hero-ket">
                        <span class="d-block">
                            <i class="bi bi-calendar3 me-1"></i>Mendaftar
                            {{ \Carbon\Carbon::parse($pendaftaran['dibuat_pada'])->locale('id')->translatedFormat('l, d F Y · H:i') }}
                        </span>
                        <span class="d-block pd-lencana-kepala">
                            <span class="orcha-kode">{{ $pendaftaran['kode'] }}</span>

                            @if ($berangkat)
                                <span class="dsb-lencana {{ $sisaHari !== null && $sisaHari < 0 ? 'is-abu' : ($sisaHari !== null && $sisaHari <= $hariPelunasan ? 'is-merah' : 'is-biru') }}">
                                    <i class="bi bi-calendar-event"></i>
                                    @if ($sisaHari > 0)
                                        Berangkat {{ $berangkat->translatedFormat('d M Y') }} · {{ $sisaHari }} hari lagi
                                    @elseif ($sisaHari === 0)
                                        Berangkat hari ini
                                    @else
                                        Sudah berangkat {{ $berangkat->translatedFormat('d M Y') }}
                                    @endif
                                </span>
                            @endif

                            {{-- Keadaan pembayaran disebut di kepala, bukan cuma
                                 di kartu biaya jauh di bawah: itu pertanyaan
                                 pertama yang dibawa orang saat membuka halaman
                                 ini. --}}
                            @if ($lunas)
                                <span class="dsb-lencana is-hijau"><i class="bi bi-check-circle-fill"></i>Sudah lunas</span>
                            @elseif ($tenggatLewat)
                                <span class="dsb-lencana is-merah">
                                    <i class="bi bi-exclamation-octagon-fill"></i>Lewat tanggal pelunasan
                                </span>
                            @elseif (($tagihan['sisa'] ?? 0) > 0)
                                <span class="dsb-lencana is-kuning">
                                    <i class="bi bi-cash-coin"></i>Kurang {{ $tagihan['sisa_teks'] ?? '' }}
                                </span>
                            @endif
                        </span>
                    </p>
                </div>

                {{-- Keadaan duduk di KEPALA, bukan di bilah perbuatan.

                     Ia bukan perbuatan sekali tekan melainkan keadaan yang
                     sedang berlaku — tetangganya yang benar lencana "Sudah
                     berangkat" dan "Lewat tanggal pelunasan" tepat di
                     kirinya, bukan tombol Unduh.

                     Dan di bilah ia TERUKUR tidak muat. Enam tombolnya
                     memakai ±895px, keadaannya ±250px, sedangkan lebar isi
                     kartu di 1470 cuma ±1040. Jadi ia membungkus ke baris
                     kedua, ditambat kanan oleh margin-left: auto, dan
                     meninggalkan satu baris kosong selebar layar di
                     bawah tombol — persis lubang yang sedang dibetulkan.
                     Di kepala ia justru MENGISI sepertiga kanan yang selama
                     ini kosong di sebelah nama. --}}
                <div class="dsb-hero-aksi pd-keadaan-kepala">
                    <span class="pd-keadaan">
                        <span class="orcha-label-kecil">Keadaan</span>
                        @if ($pilihanStatus === [])
                            <span class="dsb-lencana is-abu"
                                title="Daftar pilihan belum bisa diambil dari Orcha, jadi keadaannya belum bisa diubah dari sini.">
                                <i class="bi bi-wifi-off"></i>
                                {{ $pendaftaran['status_label'] ?? $pendaftaran['status'] }}
                            </span>
                        @else
                            {{-- Konfirmasi dulu, karena satu di antara
                                 pilihannya melepas kursi orang.

                                 "Batal" di sini mengembalikan kursi ke
                                 kuota lalu mengabari daftar tunggu —
                                 tindakan yang menyentuh orang lain, dan
                                 tidak bisa dibatalkan dengan memilih
                                 ulang. Pemilihnya duduk di jalur jempol
                                 saat menggulir.

                                 Nilainya dikembalikan saat dibatalkan;
                                 pemilih yang tetap menampilkan pilihan
                                 baru padahal tidak tersimpan adalah
                                 kebohongan yang bertahan sampai halaman
                                 dimuat ulang. --}}
                            <select class="dsb-isian pd-pilih-status status-{{ $pendaftaran['status'] }}"
                                x-data="{ semula: @js($pendaftaran['status']) }"
                                x-on:change="
                                    const pilih = $event.target;
                                    const label = pilih.options[pilih.selectedIndex].text.trim();
                                    if (await window.orchaKonfirmasi('Keadaan pendaftaran ini diubah menjadi ' + label + '.', { judul: 'Ubah keadaan?', tombol: 'Ya, ubah' })) {
                                        semula = pilih.value;
                                        $wire.ubahStatus(pilih.value);
                                    } else {
                                        pilih.value = semula;
                                    }
                                ">
                                @foreach ($pilihanStatus as $kunci => $label)
                                    <option value="{{ $kunci }}" @selected($pendaftaran['status'] === $kunci)>{{ $label }}</option>
                                @endforeach
                            </select>
                        @endif
                    </span>
                </div>
            </header>

            {{-- ============ BILAH PERBUATAN ============

                 Kartunya SENDIRI, di bawah kepala. Permintaan pemilik proyek
                 pada 13 Des 2026 sesudah memotret kepalanya: "di buat card
                 sendiri saja supaya rapi".

                 Keberatan lama tetap berlaku dan karena itu ditangani, bukan
                 diabaikan. Dulu bilah ini memang berdiri sendiri lalu
                 dipindah ke kepala, sebab bentuknya waktu itu kartu setinggi
                 penuh yang isinya hanya tombol — dan kartu di aplikasi ini
                 berarti "ada isi di sini". Yang salah bukan memisahkannya,
                 melainkan memberinya bobot kartu isi: padding tinggi, tombol
                 berkerumun di kiri, dan sisa lebar menganga di kanan.

                 Jadi bentuknya BILAH: padding rendah, tanpa judul, dan isinya
                 PERBUATAN saja. Pemilih keadaan pindah ke kepala, tempat
                 lencana keadaan lain sudah berdiri — bukan karena lebih
                 cantik di sana, melainkan karena terukur tidak muat di sini:
                 enam tombolnya ±895px, keadaannya ±250px, sedangkan lebar isi
                 kartu di 1470 cuma ±1040. --}}
            <div class="dsb-kartu pd-bilah">
                <div class="pd-bilah-isi">
                    <a href="{{ route('admin.orcha.pendaftaran') }}" wire:navigate
                        class="dsb-tombol is-lembut pd-bilah-kembali" style="--ikon: #64748b"
                        aria-label="Kembali ke daftar pendaftaran">
                        <i class="bi bi-arrow-left"></i><span class="pd-teks-panjang">Kembali</span>
                    </a>

                        {{-- Dua tombol yang dipakai TIAP HARI tinggal di
                             luar; sisanya masuk ke dua laci berlabel.

                             Bilah ini sempat memuat sepuluh tombol
                             sejajar — dan sepuluh pilihan setara berarti
                             sepuluh hal yang harus dibaca sebelum menekan
                             satu. Untuk admin yang tidak setiap hari
                             memakai aplikasi, itu yang membuat orang
                             berhenti menekan apa pun. --}}
                        {{-- Tabnya DIGESER ke "Uang" sekalian, bukan cuma borangnya
                             dibuka.

                             Borang catat uang masuk tinggal di dalam kartu
                             Ringkasan Uang, yaitu panel x-show="tab === 'uang'".
                             Tombol ini sendiri ada di kepala, jadi terlihat di
                             SEMUA tab — ditekan dari tab Peserta atau Pemesan,
                             borangnya terbuka di balik display:none dan tombol
                             utama halaman ini tampak tidak melakukan apa pun.
                             Satu-satunya petunjuk bahwa sesuatu terjadi adalah
                             tab lain yang harus ditebak sendiri. --}}
                        @if (! $lunas && ($pendaftaran['status'] ?? '') !== 'batal')
                            <button type="button" wire:click="bukaFormulirBayar"
                                x-on:click="tab = 'uang'"
                                class="dsb-tombol is-utama pd-bilah-utama"
                                title="Untuk transfer yang dikabari lewat WhatsApp dan sudah Anda cocokkan dengan mutasi rekening">
                                <i class="bi bi-cash-coin"></i>
                                <span class="pd-teks-panjang">Catat Uang Masuk</span>
                                <span class="pd-teks-pendek">Catat Uang</span>
                            </button>
                        @endif

                        @if (! empty($pendaftaran['keberangkatan_id']))
                            <a href="{{ route('admin.orcha.pembagian', $pendaftaran['keberangkatan_id']) }}"
                                wire:navigate class="dsb-tombol is-lembut" style="--ikon: #0284c7"
                                title="Bagi tempat duduk bus dan kamar hotel untuk seluruh rombongan">
                                <i class="bi bi-grid-3x3-gap"></i>
                                <span class="pd-teks-panjang">Bagi Kursi &amp; Kamar</span>
                                <span class="pd-teks-pendek">Kursi &amp; Kamar</span>
                            </a>
                        @endif

                        {{-- Laci 1: mengubah data. --}}
                        <details class="pd-laci">
                            <summary class="dsb-tombol is-lembut" style="--ikon: #0f766e">
                                <i class="bi bi-pencil-square"></i><span>Ubah</span>
                                <i class="bi bi-chevron-down" style="font-size:.7rem"></i>
                            </summary>

                            <div class="pd-laci-isi">
                                <button type="button" wire:click="bukaFormulirUbah">
                                    <i class="bi bi-person-vcard" style="color:#0f766e"></i>
                                    Betulkan data pemesan
                                </button>

                                @if (count($this->pilihanRombongan()) > 1)
                                    <button type="button" wire:click="bukaFormulirPindah">
                                        <i class="bi bi-arrow-left-right" style="color:#b45309"></i>
                                        Pindah ke tanggal lain
                                    </button>
                                @endif

                                {{-- Pindah PAKET, bukan sekadar tanggal.

                                     Dipisah dari "Pindah ke tanggal lain" di atas
                                     walau keduanya memindahkan: yang itu menggeser
                                     tanggal di dalam paket yang sama dan tidak pernah
                                     mengubah tagihan, sedangkan yang ini mengubah
                                     harga, batas pelunasan, dan bisa melahirkan
                                     kelebihan bayar. --}}
                                <button type="button" wire:click="bukaFormulirPindahPaket">
                                    <i class="bi bi-signpost-split" style="color:#7c3aed"></i>
                                    Pindah paket (open ⇄ private)
                                </button>

                                <button type="button" wire:click="bukaFormulirCatatan">
                                    <i class="bi {{ filled($pendaftaran['catatan_internal'] ?? null) ? 'bi-sticky-fill' : 'bi-sticky' }}"
                                        style="color:#7c3aed"></i>
                                    Catatan internal{{ filled($pendaftaran['catatan_internal'] ?? null) ? ' •' : '' }}
                                </button>

                                <a href="{{ route('admin.orcha.pendaftaran.peserta', $pendaftaranId) }}" wire:navigate>
                                    <i class="bi bi-people" style="color:#16a34a"></i>
                                    Daftar nama peserta
                                </a>
                            </div>
                        </details>

                        {{-- Laci 2: berkas yang bisa diunduh. --}}
                        <details class="pd-laci">
                            <summary class="dsb-tombol is-lembut" style="--ikon: #0284c7">
                                <i class="bi bi-download"></i><span>Unduh</span>
                                <i class="bi bi-chevron-down" style="font-size:.7rem"></i>
                            </summary>

                            <div class="pd-laci-isi">
                                <a href="{{ route('admin.orcha.pendaftaran.kwitansi', $pendaftaranId) }}">
                                    <i class="bi bi-receipt" style="color:#0284c7"></i>
                                    Bukti pembayaran (kwitansi)
                                </a>

                                {{-- Dua berkas untuk dua pembaca.

                                     Kwitansi di atas menjawab "berapa yang sudah
                                     dibayar"; yang ini menjawab "berapa yang harus
                                     saya cairkan sekarang" — lembar yang dibawa
                                     bendahara sekolah ke bagian keuangan sebelum
                                     uangnya keluar dari kas.

                                     Tanpa parameter di sini: yang ditagih adalah yang
                                     Orcha sarankan sendiri, sama dengan Bantu Bayar.
                                     Yang mau menagih angka tertentu memakai tombol di
                                     kartu Bantu Bayar, tempat angkanya sudah dipilih.

                                     Disembunyikan saat lunas atau batal: Orcha menolak
                                     keduanya dengan 422, dan tombol yang pasti gagal
                                     lebih buruk daripada tombol yang tidak ada. --}}
                                @if (! $lunas && ($pendaftaran['status'] ?? '') !== 'batal')
                                    <a href="{{ route('admin.orcha.pendaftaran.tagihan', $pendaftaranId) }}">
                                        <i class="bi bi-file-earmark-text" style="color:#b45309"></i>
                                        Surat tagihan (yang masih harus dibayar)
                                    </a>
                                @endif

                                @if (auth()->user()->hasPermission('view_orcha_kesehatan'))
                                    <a href="{{ route('admin.orcha.pendaftaran.pdf', $pendaftaranId) }}">
                                        <i class="bi bi-filetype-pdf" style="color:#dc2626"></i>
                                        Daftar peserta untuk tour leader
                                    </a>
                                    <a href="{{ route('admin.orcha.pendaftaran.excel', $pendaftaranId) }}">
                                        <i class="bi bi-file-earmark-spreadsheet" style="color:#16a34a"></i>
                                        Data lengkap untuk kantor (Excel)
                                    </a>
                                @endif

                                {{-- Disaring pada KODE, bukan lewat pencarian bebas:
                                     pencarian bebas ikut menjaring baris milik
                                     pendaftaran lain yang menyebut kode ini di
                                     kalimat ringkasannya — pemindahan rombongan,
                                     misalnya, menyebut kode asal dan kode tujuan
                                     sekaligus. --}}
                                <a href="{{ route('admin.orcha.jejak-audit', ['kode' => $pendaftaran['kode']]) }}">
                                    <i class="bi bi-clock-history" style="color:#7c3aed"></i>
                                    Siapa mengubah apa di sini
                                </a>
                            </div>
                        </details>

                    <button type="button" class="dsb-tombol is-aman" onclick="orchaBukaLembar('pilihanWa')"
                        title="Kirim pesan siap pakai lewat WhatsApp — nominalnya terisi sendiri">
                        <i class="bi bi-whatsapp"></i>
                        <span class="pd-teks-panjang">Kirim WhatsApp</span>
                        <span class="pd-teks-pendek">WhatsApp</span>
                    </button>

                </div>
            </div>

            @include('livewire.pages.admin.orcha.partials.galat-dsb')

            {{-- ============ TAB ============

                 Satu bagian di layar, bukan gulungan dua ribu baris.

                 Bilah "loncat ke" sebelumnya hanya memindahkan mata; isinya
                 tetap seluruhnya terpampang, dan admin yang mencari satu angka
                 harus melewati enam kartu yang tidak ia perlukan. Untuk orang
                 yang tidak setiap hari memakai aplikasi, halaman sepanjang itu
                 terbaca sebagai "banyak sekali yang harus saya mengerti".

                 Tiga tab saja, dan namanya kata sehari-hari — bukan nama
                 bagian di basis data. Ditandai lewat x-show (display:none),
                 BUKAN opacity: panel yang disembunyikan dengan opacity tetap
                 memakan tinggi, dan halamannya tidak pernah memendek. --}}
            @php
                $tabDetail = collect([
                    ['uang', 'Uang', 'bi-cash-coin', true, 'Uang'],
                    ['peserta', 'Peserta', 'bi-people-fill', true, 'Peserta'],
                    // Bentuk pendeknya dipakai di bawah 576px; lihat .pd-tab-pendek.
                    ['pemesan', 'Pemesan & Catatan', 'bi-person-vcard', true, 'Pemesan'],
                ])->filter(fn ($satu) => $satu[3])->values();
            @endphp

            <div class="pd-tab-bilah">
                <div class="pd-tab-deret" role="tablist">
                    @foreach ($tabDetail as $satu)
                        <button type="button" class="pd-tab" role="tab"
                            x-bind:class="{ 'is-aktif': tab === '{{ $satu[0] }}' }"
                            x-bind:aria-selected="tab === '{{ $satu[0] }}'"
                            x-on:click="tab = '{{ $satu[0] }}'">
                            <i class="bi {{ $satu[2] }}"></i>
                            <span class="pd-tab-panjang">{{ $satu[1] }}</span>
                            <span class="pd-tab-pendek">{{ $satu[4] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- ============ PANEL UBAH DATA ============

                 Panel yang melebar di tempat, bukan jendela mengapung. Isinya
                 tujuh isian dan harus dibandingkan dengan angka di kartu-kartu
                 di bawahnya — jendela yang menutupi halaman memaksa admin
                 menutupnya untuk mengingat jumlah peserta yang sedang
                 dibetulkannya. --}}
            @if ($bukaUbah)
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0f766e"><i class="bi bi-pencil-square"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Betulkan Data Pendaftaran</h2>
                                <span class="dsb-kartu-sub">Perubahannya tercatat di jejak audit atas nama Anda</span>
                            </span>
                        </div>
                        <button type="button" class="orcha-hapus-baris" aria-label="Tutup"
                            wire:click="tutupFormulirUbah"><i class="bi bi-x-lg"></i></button>
                    </div>

                    <div class="dsb-kartu-isi">
                        <div class="row g-3">
                            <div class="col-12 col-lg-4">
                                {{-- id + name + autocomplete="off": sama dengan yang dipasang di
                                     Daftarkan Rombongan 23 Des 2026, dan karena sebab yang sama —
                                     tanpa ketiganya Safari menebak nama/WhatsApp/email satu grup
                                     kartu kontak dan mengisinya sekaligus. Di layar INI akibatnya
                                     lebih mahal: yang tertimpa data pemesan yang SUDAH tersimpan. --}}
                                <label class="dsb-label" for="pd-ubah-nama">Nama pemesan <span class="dsb-wajib">*</span></label>
                                <input type="text" id="pd-ubah-nama" name="pemesan_ubah_nama" autocomplete="off"
                                    wire:model="ubah.nama"
                                    class="dsb-isian @error('ubah.nama') is-galat @enderror">
                                @error('ubah.nama')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-lg-4">
                                <label class="dsb-label" for="pd-ubah-whatsapp">Nomor WhatsApp <span class="dsb-wajib">*</span></label>
                                <input type="text" id="pd-ubah-whatsapp" name="pemesan_ubah_whatsapp" autocomplete="off"
                                    inputmode="tel" wire:model="ubah.whatsapp"
                                    class="dsb-isian @error('ubah.whatsapp') is-galat @enderror">
                                @error('ubah.whatsapp')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-lg-4">
                                {{-- type="text", bukan type="email": jangkar terkuat AutoFill
                                     kartu kontak Safari. Keterangan lengkapnya di
                                     daftarkan.blade.php, putaran kedua 23 Des 2026. --}}
                                <label class="dsb-label" for="pd-ubah-surel">Email</label>
                                <input type="text" inputmode="email" id="pd-ubah-surel" name="pemesan_ubah_surel"
                                    autocomplete="off" wire:model="ubah.email"
                                    class="dsb-isian @error('ubah.email') is-galat @enderror">
                                @error('ubah.email')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-lg-3">
                                <label class="dsb-label">Jumlah peserta <span class="dsb-wajib">*</span></label>
                                <input type="number" min="1" max="200" wire:model="ubah.jumlah_peserta"
                                    class="dsb-isian @error('ubah.jumlah_peserta') is-galat @enderror">
                                {{-- Peringatan yang disebut SEBELUM disimpan,
                                     bukan sesudah. Angka inilah yang mengalikan
                                     harga paket jadi tagihan. --}}
                                <div class="pd-bantu">Angka ini yang mengalikan harga paket jadi tagihan.</div>
                                @error('ubah.jumlah_peserta')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-lg-3">
                                <label class="dsb-label">Pendamping gratis</label>
                                <input type="number" min="0" max="200" wire:model="ubah.pendamping_gratis"
                                    class="dsb-isian @error('ubah.pendamping_gratis') is-galat @enderror">
                                <div class="pd-bantu">Ikut berangkat, tidak ikut ditagih.</div>
                                @error('ubah.pendamping_gratis')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-lg-6">
                                <label class="dsb-label">Titik jemput rombongan</label>
                                <input type="text" wire:model="ubah.titik_jemput"
                                    class="dsb-isian @error('ubah.titik_jemput') is-galat @enderror">
                                <div class="pd-bantu">Titik per peserta diatur di layar Peserta.</div>
                                @error('ubah.titik_jemput')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label class="dsb-label">Catatan dari pemesan</label>
                                <textarea rows="2" wire:model="ubah.catatan"
                                    class="dsb-isian @error('ubah.catatan') is-galat @enderror"></textarea>
                                <div class="pd-bantu">
                                    Ini catatan milik pemesan dan ikut tercetak di kwitansi.
                                    Untuk catatan Anda sendiri, pakai Catatan Internal.
                                </div>
                                @error('ubah.catatan')<div class="dsb-galat">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 justify-content-end mt-3">
                            <button type="button" class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                wire:click="tutupFormulirUbah">
                                <i class="bi bi-x-circle"></i><span>Batal</span>
                            </button>
                            <button type="button" class="dsb-tombol is-utama" wire:click="simpanUbah">
                                <i class="bi bi-check2"></i><span>Simpan Perubahan</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- ============ PANEL PINDAH ROMBONGAN ============ --}}
            @if ($bukaPindah)
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-arrow-left-right"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Pindah ke Rombongan Lain</h2>
                                <span class="dsb-kartu-sub">
                                    Kode pemesanan, pembayaran, angsuran, dan riwayat kesehatan ikut terbawa
                                </span>
                            </span>
                        </div>
                        <button type="button" class="orcha-hapus-baris" aria-label="Tutup"
                            wire:click="tutupFormulirPindah"><i class="bi bi-x-lg"></i></button>
                    </div>

                    <div class="dsb-kartu-isi">
                        <div class="row g-3 align-items-end">
                            <div class="col-12 col-lg-7">
                                <label class="dsb-label">Rombongan tujuan</label>
                                {{-- Tiap <option> membawa penandanya sendiri, dan
                                     penandanya dibaca lewat $this->.

                                     <select> + wire:model tidak menandai nilai yang
                                     dipegang komponen: Blade merender seluruh
                                     <option> tanpa `selected`, jadi peramban
                                     menampilkan pilihan PERTAMA. Di sini artinya
                                     "— pilih tanggal —" terlihat terpilih padahal
                                     rombongan sekarang sudah ada.

                                     $this-> dipakai karena Blade membocorkan
                                     variabel @foreach ke sisa berkasnya; penanda
                                     yang menulis "$satu" bisa membandingkan sesuatu
                                     yang lain sama sekali pada hari ada properti
                                     bernama sama. Dijaga SelectCariOrchaTest. --}}
                                <select wire:model="rombonganTujuan" class="dsb-isian">
                                    <option value="" @selected($this->rombonganTujuan === '')>— pilih tanggal —</option>
                                    @foreach ($this->pilihanRombongan() as $satu)
                                        <option value="{{ $satu['id'] }}"
                                            @selected($this->rombonganTujuan === (string) $satu['id'])>
                                            {{ $satu['rentang_tanggal'] ?? $satu['tanggal_berangkat'] ?? ('#' . $satu['id']) }}
                                            @if ((int) $satu['id'] === (int) ($pendaftaran['keberangkatan_id'] ?? 0))
                                                (sekarang)
                                            @endif
                                            @if (array_key_exists('sisa_kursi', $satu) && $satu['sisa_kursi'] !== null)
                                                · sisa {{ $satu['sisa_kursi'] }} kursi
                                            @endif
                                            {{-- Tanggal yang ditutup tetap boleh jadi tujuan:
                                                 memindahkan orang ke rombongan yang sudah tidak
                                                 dijual lagi adalah hal yang memang kadang perlu
                                                 (rombongan gabungan, atau penutupan yang cuma
                                                 menghentikan penjualan baru). Yang tidak boleh
                                                 adalah admin tidak tahu ia melakukannya. --}}
                                            @if (array_key_exists('aktif', $satu) && ! $satu['aktif'])
                                                · DITUTUP
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-lg-5">
                                <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                                    <button type="button" class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                        wire:click="tutupFormulirPindah">
                                        <i class="bi bi-x-circle"></i><span>Batal</span>
                                    </button>
                                    <button type="button" class="dsb-tombol is-utama" wire:click="pindahRombongan(false)">
                                        <i class="bi bi-arrow-right-circle"></i><span>Pindahkan</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Penolakan kuota tampil DI SINI, bukan sebagai toast
                             merah yang hilang sendiri — ia satu-satunya
                             penolakan yang masih bisa dilanjutkan, dan pilihan
                             itu harus terlihat bersama angkanya. --}}
                        @if ($peringatanKuota !== '')
                            <div class="pd-nota mt-3">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                <div class="flex-grow-1">
                                    <strong>Kuotanya tidak cukup.</strong>
                                    {{ $peringatanKuota }}
                                    Kalau busnya memang masih ada bangku tambahan, lanjutkan saja.
                                </div>
                                <button type="button" class="dsb-tombol is-awas"
                                    wire:click="pindahRombongan(true)">
                                    <i class="bi bi-arrow-right-circle"></i><span>Lanjutkan, lebihi kuota</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- ============ PANEL PINDAH PAKET ============ --}}
            @if ($bukaPindahPaket)
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-signpost-split"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Pindah Paket</h2>
                                <span class="dsb-kartu-sub">
                                    Kode pemesanannya TETAP, jadi pembayaran, angsuran, dan kwitansi
                                    tidak perlu dipindahkan — hanya tagihan dan tanggalnya yang dihitung ulang
                                </span>
                            </span>
                        </div>
                        <button type="button" class="orcha-hapus-baris" aria-label="Tutup"
                            wire:click="tutupFormulirPindahPaket"><i class="bi bi-x-lg"></i></button>
                    </div>

                    <div class="dsb-kartu-isi">
                        {{-- Bentuk BLOK, bukan pembuka SEBARIS berkurung: satu
                             pembuka sebaris membuat blok PHP berikutnya di berkas
                             ini tertelan sampai penutupnya, dan yang gagal adalah
                             variabel lain yang jauh di bawah — galatnya menyebut
                             nama yang tidak bersalah.

                             Nama direktifnya sengaja tidak ditulis mentah di sini:
                             Blade memanen blok PHP SEBELUM membuang komentar, jadi
                             penutup yang tertulis di komentar pun ikut dihitung.
                             Dijaga BladePhpSebarisTest. --}}
                        @php
                            $daftarRab = $this->pilihanRab();
                            $rabAktif = $this->rabDipilih();
                        @endphp

                        <div class="pd-pindah">
                        <div class="pd-pindah-kisi">
                            @if ($daftarRab !== [])
                            <div class="pd-pindah-lebar">
                                <label class="dsb-label">Ambil dari RAB</label>
                                <select wire:model.live="rabTujuan" class="dsb-isian">
                                    <option value="" @selected($this->rabTujuan === '')>
                                        — tidak pakai RAB, isi sendiri di bawah —
                                    </option>
                                    @foreach ($daftarRab as $satu)
                                        <option value="{{ $satu['id'] }}"
                                            @selected($this->rabTujuan === (string) $satu['id'])
                                            @disabled($satu['terpakai'] || ! $satu['peserta_cocok'])>
                                            {{ $satu['kode'] }} · {{ $satu['judul'] }}
                                            · {{ $satu['tanggal_teks'] }}
                                            · {{ $satu['jumlah_peserta'] }} orang
                                            · Rp {{ number_format($satu['harga_jual'], 0, ',', '.') }}/org
                                            @if ($satu['terpakai'])
                                                · sudah dipakai {{ $satu['terpakai'] }}
                                            @elseif (! $satu['peserta_cocok'])
                                                · jumlah pesertanya beda
                                            @elseif (! $satu['punya_paket'])
                                                · belum punya paket
                                            @endif
                                        </option>
                                    @endforeach
                                </select>

                                <p class="pd-bantu">Paket, tanggal, harga jual, dan MODAL-nya ikut RAB.</p>
                            </div>
                            @endif

                            @if ($rabAktif)
                            {{-- Angkanya diperlihatkan SEBELUM ditekan. Yang
                                 dipindahkan di sini adalah tagihan orang, dan
                                 tombol yang hasilnya baru terlihat sesudah
                                 ditekan adalah tombol yang ditekan ragu-ragu. --}}
                            <div class="pd-pindah-lebar">
                                <div class="orcha-rab-ringkas">
                                    <div>
                                        <span class="orcha-rab-label">Harga jual</span>
                                        <strong>Rp {{ number_format($rabAktif['harga_jual'], 0, ',', '.') }}</strong>
                                        <span class="text-muted">/orang</span>
                                    </div>
                                    <div>
                                        {{-- Modal TOTAL, bukan per orang. Pada rombongan kecil
                                             hampir semua biaya dibayar per rombongan (kendaraan,
                                             penginapan), sehingga modal per orang sering nol
                                             dengan benar — dan "Modal Rp 0" terbaca sebagai trip
                                             tanpa biaya. --}}
                                        <span class="orcha-rab-label">Modal</span>
                                        <strong>Rp {{ number_format($rabAktif['modal_total'] ?? 0, 0, ',', '.') }}</strong>
                                        <span class="text-muted">seluruh rombongan</span>
                                    </div>
                                    <div>
                                        <span class="orcha-rab-label">Tagihan baru</span>
                                        <strong>
                                            Rp {{ number_format($rabAktif['harga_jual'] * $rabAktif['jumlah_peserta'], 0, ',', '.') }}
                                        </strong>
                                        <span class="text-muted">{{ $rabAktif['jumlah_peserta'] }} orang</span>
                                    </div>
                                    <div>
                                        <span class="orcha-rab-label">Untung RAB</span>
                                        <strong @class(['orcha-rab-rugi' => $rabAktif['untung'] < 0])>
                                            Rp {{ number_format($rabAktif['untung'], 0, ',', '.') }}
                                        </strong>
                                    </div>
                                </div>
                                @if (! $rabAktif['punya_paket'])
                                    <p class="orcha-rab-catatan">
                                        RAB ini belum tertaut ke paket wisata. Pilih paket tujuannya di bawah —
                                        tanggal dan angkanya tetap diambil dari RAB.
                                    </p>
                                @endif
                            </div>
                            @endif

                            <div class="pd-pindah-medan">
                                <label class="dsb-label">Paket tujuan</label>
                                {{-- @selected pada tiap <option>, dan dibaca lewat
                                     $this->: alasannya sama dengan pemilih rombongan
                                     di atas — wire:model tidak menulis `selected` ke
                                     HTML, dan Blade membocorkan variabel @foreach ke
                                     sisa berkasnya. Dijaga SelectCariOrchaTest. --}}
                                <select wire:model.live="paketTujuan" class="dsb-isian"
                                    @disabled($rabAktif && $rabAktif['punya_paket'])>
                                    <option value="" @selected($this->paketTujuan === '')>
                                        @if ($rabAktif && $rabAktif['punya_paket'])
                                            — ikut paket milik {{ $rabAktif['kode'] }} —
                                        @else
                                            — pilih paket —
                                        @endif
                                    </option>
                                    @foreach ($this->pilihanPaket() as $satu)
                                        <option value="{{ $satu['id'] }}"
                                            @selected($this->paketTujuan === (string) $satu['id'])>
                                            {{ $satu['nama'] }}
                                            @if (! empty($satu['kategori']))
                                                · {{ str_replace('_', ' ', $satu['kategori']) }}
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="pd-pindah-medan">
                                <label class="dsb-label">Tanggal keberangkatan</label>
                                <select wire:model="keberangkatanTujuan" class="dsb-isian"
                                    @disabled($rabAktif || $this->paketTujuan === '')>
                                    <option value="" @selected($this->keberangkatanTujuan === '')>
                                        @if ($rabAktif)
                                            — {{ $rabAktif['tanggal_teks'] }}, dari {{ $rabAktif['kode'] }} —
                                        @else
                                            — pilih tanggal —
                                        @endif
                                    </option>
                                    @foreach ($this->pilihanKeberangkatanTujuan() as $satu)
                                        <option value="{{ $satu['id'] }}"
                                            @selected($this->keberangkatanTujuan === (string) $satu['id'])>
                                            {{ $satu['rentang_tanggal'] ?? $satu['tanggal_berangkat'] ?? ('#' . $satu['id']) }}
                                            @if (array_key_exists('sisa_kursi', $satu) && $satu['sisa_kursi'] !== null)
                                                · sisa {{ $satu['sisa_kursi'] }} kursi
                                            @endif
                                            @if (array_key_exists('aktif', $satu) && ! $satu['aktif'])
                                                · DITUTUP
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="pd-pindah-medan">
                                {{-- Label SATU BARIS, keterangannya pindah ke bawah kotak.

                                     Keterangan di sebelah label membuat label medan ini
                                     setinggi dua baris sementara dua medan di kirinya satu
                                     baris — isiannya ikut turun, dan tiga kotak yang
                                     seharusnya sebaris jadi bertingkat. --}}
                                <label class="dsb-label">Harga jual per orang</label>

                                {{-- .orcha-rupiah menaruh "Rp" DI DALAM kotaknya, dan
                                     angkanya ditampilkan bertitik begitu isiannya
                                     ditinggalkan (updatedHargaJualBaru) — pola yang sudah
                                     dipakai seluruh isian uang di lemon. Ini satu-satunya
                                     yang tertinggal, dan akibatnya admin menghitung nol
                                     dengan jari pada medan yang menentukan tagihan
                                     seluruh rombongan.

                                     Boleh disebut sendiri: rombongan yang sudah telanjur
                                     sepakat di angka lain lewat WhatsApp tidak boleh
                                     dipaksa mengikuti daftar harga. --}}
                                <div class="orcha-rupiah">
                                    <input type="text" inputmode="numeric" class="dsb-isian"
                                        wire:model.blur="hargaJualBaru" value="{{ $hargaJualBaru }}"
                                        placeholder="450.000" @disabled($rabAktif !== null)>
                                </div>

                                <p class="pd-bantu">
                                    @if ($rabAktif)
                                        Dikunci — angkanya dari {{ $rabAktif['kode'] }}
                                    @else
                                        Kosongkan kalau mau ikut harga paket tujuan
                                    @endif
                                </p>
                            </div>

                            <div class="pd-pindah-lebar pd-pindah-kaki">
                                <button type="button" class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                    wire:click="tutupFormulirPindahPaket">
                                    <i class="bi bi-x-circle"></i><span>Batal</span>
                                </button>
                                <button type="button" class="dsb-tombol is-utama" wire:click="pindahPaket(false)">
                                    <i class="bi bi-arrow-right-circle"></i><span>Pindahkan</span>
                                </button>
                            </div>
                        </div>
                        </div>

                        {{-- Penolakan yang MASIH BISA dilanjutkan tampil di sini,
                             bersama angkanya — bukan sebagai toast merah yang
                             hilang sendiri sebelum sempat dibaca. --}}
                        @if ($peringatanPindahPaket !== '')
                            <div class="pd-nota mt-3">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                <div class="flex-grow-1">
                                    {{ $peringatanPindahPaket }}
                                </div>
                            </div>

                            @if ($kelebihanBayar > 0)
                                {{-- Dua pilihan, dan keduanya harus dipilih sadar.
                                     Uang lebih yang tidak diputuskan nasibnya akan
                                     diingat pelanggan dan dilupakan kantor. --}}
                                <div class="d-flex flex-wrap gap-2 mt-2 justify-content-lg-end">
                                    <button type="button" class="dsb-tombol is-lembut" style="--ikon: #0f766e"
                                        wire:click="$set('perlakuanKelebihan', 'saldo')"
                                        @class(['is-utama' => $perlakuanKelebihan === 'saldo'])>
                                        <i class="bi bi-wallet2"></i><span>Simpan jadi saldo</span>
                                    </button>
                                    <button type="button" class="dsb-tombol is-lembut" style="--ikon: #b45309"
                                        wire:click="$set('perlakuanKelebihan', 'refund')"
                                        @class(['is-utama' => $perlakuanKelebihan === 'refund'])>
                                        <i class="bi bi-cash-stack"></i><span>Kembalikan ke pelanggan</span>
                                    </button>
                                    @if ($perlakuanKelebihan !== '')
                                        <button type="button" class="dsb-tombol is-awas" wire:click="pindahPaket(false)">
                                            <i class="bi bi-check-lg"></i><span>Lanjutkan pindah</span>
                                        </button>
                                    @endif
                                </div>
                            @else
                                <div class="d-flex flex-wrap gap-2 mt-2 justify-content-lg-end">
                                    <button type="button" class="dsb-tombol is-awas" wire:click="pindahPaket(true)">
                                        <i class="bi bi-arrow-right-circle"></i><span>Lanjutkan, lebihi kuota</span>
                                    </button>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- ============ PANEL CATATAN INTERNAL ============ --}}
            @if ($bukaCatatan)
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-sticky-fill"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Catatan Internal</h2>
                                <span class="dsb-kartu-sub">Hanya dibaca admin — tidak pernah tercetak di kwitansi atau dikirim ke pemesan</span>
                            </span>
                        </div>
                        <button type="button" class="orcha-hapus-baris" aria-label="Tutup"
                            wire:click="tutupFormulirCatatan"><i class="bi bi-x-lg"></i></button>
                    </div>

                    <div class="dsb-kartu-isi">
                        <textarea rows="4" wire:model="catatanInternal"
                            placeholder="Mis. sudah ditelepon 2x tanggal 15 & 16, minta ditelepon sore. Nomor WA aktif, panggilan tidak diangkat."
                            class="dsb-isian @error('catatanInternal') is-galat @enderror"></textarea>
                        @error('catatanInternal')<div class="dsb-galat">{{ $message }}</div>@enderror

                        <div class="d-flex flex-wrap gap-2 justify-content-end mt-3">
                            <button type="button" class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                wire:click="tutupFormulirCatatan">
                                <i class="bi bi-x-circle"></i><span>Batal</span>
                            </button>
                            <button type="button" class="dsb-tombol is-utama" wire:click="simpanCatatanInternal">
                                <i class="bi bi-check2"></i><span>Simpan Catatan</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- ============ RINGKASAN UANG ============ --}}
            @if ($tagihan)
            <div class="dsb-rak dsb-bagian" x-show="tab === 'uang'" x-cloak>
                <div class="dsb-kartu k-12" id="bg-uang">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0ea5e9"><i class="bi bi-receipt"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Ringkasan Uang</h2>
                                <span class="dsb-kartu-sub">Berapa yang ditagih, berapa yang sudah masuk, berapa yang masih ditunggu</span>
                            </span>
                        </div>
                    </div>
                    <div class="dsb-kartu-isi">
                        <div class="row g-3">
                            @foreach ([
                                ['Total tagihan', $tagihan['total_teks'], '', 'bi-receipt'],
                                ['Sudah dibayar', $tagihan['sudah_teks'], 'lunas', 'bi-cash-coin'],
                                ['Belum dibayar', $tagihan['sisa_teks'], ($tagihan['lunas'] ?? false) ? 'lunas' : 'sisa', 'bi-hourglass-split'],
                                /* Dua angka yang memang berbeda, dan keduanya disebut.

                                   "42 orang" pada rombongan yang dua di antaranya guru
                                   pendamping gratis membuat siapa pun mengalikannya dengan
                                   harga satuan dan mendapat angka yang tidak cocok dengan
                                   total tagihan di sebelahnya — lalu menyimpulkan salah
                                   satunya salah. */
                                ['Peserta', ($pendaftaran['pendamping_gratis'] ?? 0) > 0
                                    ? $pendaftaran['jumlah_peserta'].' orang · '.$pendaftaran['peserta_dibayar'].' ditagih'
                                    : $pendaftaran['jumlah_peserta'].' orang', '', 'bi-people'],
                            ] as [$label, $nilai, $kelas, $ikon])
                                <div class="col-6 col-lg-3">
                                    <div class="orcha-ringkas {{ $kelas }}">
                                        <div class="orcha-label-kecil">
                                            <i class="bi {{ $ikon }}"></i> {{ $label }}
                                        </div>
                                        <div class="angka">{{ $nilai }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3">
                            <div class="d-flex justify-content-between" style="font-size:.78rem">
                                <span class="text-muted">Sudah terbayar</span>
                                <span class="fw-bold text-dark">{{ $persenBayar }}%</span>
                            </div>
                            <div class="orcha-palang mt-1 {{ $lunas ? 'lunas' : '' }}">
                                <span style="width: {{ $persenBayar }}%"></span>
                            </div>

                            {{-- Persen saja belum menjawab pertanyaan berikutnya: kapan
                                 sisanya harus masuk. Tenggatnya dihitung dari aturan Orcha
                                 (H-{{ $hariPelunasan }}), bukan angka yang ditulis di sini. --}}
                            <div class="mt-2" style="font-size:.8rem">
                                @if ($lunas)
                                    <span class="orcha-tenggat lunas">
                                        <i class="bi bi-check-circle-fill"></i> Sudah lunas — tidak ada sisa yang perlu ditagih.
                                    </span>
                                @elseif ($tenggat)
                                    <span class="orcha-tenggat {{ $tenggatLewat ? 'lewat' : '' }}">
                                        <i class="bi bi-{{ $tenggatLewat ? 'exclamation-triangle-fill' : 'clock-history' }}"></i>
                                        Sisa <strong>{{ $tagihan['sisa_teks'] }}</strong>
                                        {{ $tenggatLewat ? 'sudah melewati batas pelunasan' : 'dilunasi paling lambat' }}
                                        <strong>{{ $tenggat->translatedFormat('d M Y') }}</strong>
                                        (H-{{ $hariPelunasan }} sebelum berangkat)
                                    </span>
                                @elseif (! $berangkat)
                                    <span class="text-muted">
                                        Sisa <strong>{{ $tagihan['sisa_teks'] }}</strong> — batas pelunasan
                                        mengikuti tanggal berangkat, yang belum dijadwalkan.
                                    </span>
                                @else
                                    {{-- Tanggalnya ada, tapi aturan pelunasan tidak terbaca
                                         (rujukan dari Orcha gagal diambil). Kalimatnya berhenti
                                         di yang memang diketahui: menuduh jadwalnya belum ada
                                         padahal tanggalnya tertulis di layar yang sama membuat
                                         admin meragukan seluruh halaman. --}}
                                    <span class="text-muted">
                                        Sisa yang perlu ditagih <strong>{{ $tagihan['sisa_teks'] }}</strong>.
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- ===== TITIPAN SALDO PEMESAN =====

                             Muncul hanya kalau pemesannya memang punya titipan.

                             Sebelum blok ini ada, titipan pelanggan tercatat di
                             basis data Orcha tanpa satu pun layar yang
                             membacanya — dan yang terjadi di meja kerja adalah
                             pelanggan menyetor ULANG penuh untuk trip berikutnya
                             sementara titipannya menggantung. Ditaruh di kartu
                             uang, tepat di bawah sisa tagihannya: di situlah
                             pertanyaan "ini mau dibayar pakai apa" muncul. --}}
                        @php
                            $saldoPemesan = $pendaftaran['saldo_pemesan'] ?? [];
                            $saldoAda = (int) ($saldoPemesan['nominal'] ?? 0);
                            $saldoBisa = (int) ($saldoPemesan['bisa_dipakai'] ?? 0);
                        @endphp

                        @if ($saldoAda > 0)
                            <div class="pt-3 mt-3 border-top pd-saldo" id="pd-saldo-titipan">
                                <div class="orcha-bagian-kepala">
                                    <div class="orcha-bagian-nomor"><i class="bi bi-wallet2"></i></div>
                                    <div>
                                        <div class="orcha-bagian-judul">
                                            Pemesan ini punya titipan {{ $saldoPemesan['nominal_teks'] ?? '' }}
                                        </div>
                                        <div class="orcha-bagian-sub">
                                            Uangnya sudah ada di kas kami dari pesanan sebelumnya
                                            ({{ $saldoPemesan['jumlah'] ?? 0 }} baris titipan).
                                            @if ($saldoBisa > 0)
                                                Yang muat di sisa tagihan pesanan ini
                                                <strong>{{ $saldoPemesan['bisa_dipakai_teks'] ?? '' }}</strong>.
                                            @else
                                                {{-- Disebut sebabnya, bukan cuma tombolnya
                                                     dihilangkan: titipan yang terlihat ada tetapi
                                                     tidak bisa dipakai, tanpa keterangan, terbaca
                                                     sebagai kerusakan. --}}
                                                Tidak ada yang bisa dipakai di sini — pesanan ini
                                                sudah tidak punya sisa tagihan.
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                @if ($saldoBisa > 0)
                                    @if (! $bukaSaldo)
                                        <button type="button" wire:click="bukaPakaiSaldo"
                                            class="orcha-btn orcha-btn-lembut">
                                            <i class="bi bi-wallet2"></i>
                                            Pakai titipan
                                        </button>
                                    @else
                                        <div class="row g-3 align-items-end">
                                            <div class="col-12 col-lg-4">
                                                <label class="dsb-label" for="pd-saldo-nominal">
                                                    Berapa yang dipakai
                                                    <span class="text-muted fw-normal">(opsional)</span>
                                                </label>
                                                <div class="orcha-rupiah">
                                                    <input id="pd-saldo-nominal" type="text" inputmode="numeric"
                                                        wire:model.blur="saldoNominal"
                                                        placeholder="{{ number_format($saldoBisa, 0, ',', '.') }}"
                                                        class="dsb-isian @error('saldoNominal') is-galat @enderror">
                                                </div>
                                                @error('saldoNominal')
                                                    <div class="dsb-galat">{{ $message }}</div>
                                                @else
                                                    {{-- Kosong = sebanyak yang muat. Itu yang
                                                         diminta hampir selalu, dan memaksa admin
                                                         mengetik angka yang bisa dihitung sendiri
                                                         cuma menambah peluang salah ketik pada
                                                         angka uang. --}}
                                                    <div class="pd-bantu">
                                                        Kosongkan untuk memakai
                                                        {{ $saldoPemesan['bisa_dipakai_teks'] ?? '' }} sekaligus.
                                                    </div>
                                                @enderror
                                            </div>

                                            <div class="col-12 col-lg-8 d-flex gap-2 justify-content-lg-end">
                                                <button type="button" wire:click="tutupPakaiSaldo"
                                                    class="orcha-btn orcha-btn-lembut">Batal</button>

                                                {{-- Dikonfirmasi lewat bentuk yang sama dengan
                                                     tindakan uang lain di layar ini. Dialognya
                                                     BUKAN pengamannya — wewenang dan angkanya
                                                     tetap diperiksa Orcha — ia cuma menahan
                                                     salah-tekan, dan karena itu judulnya menyebut
                                                     ANGKANYA. --}}
                                                <button type="button"
                                                    class="orcha-btn orcha-btn-utama pcek-konfirmasi"
                                                    data-action="pakaiSaldo"
                                                    data-title="Pakai titipan untuk pesanan ini?"
                                                    data-text="{{ $saldoNominal !== '' ? 'Rp '.$saldoNominal : ($saldoPemesan['bisa_dipakai_teks'] ?? '') }} dari titipan {{ addslashes($pendaftaran['nama'] ?? '') }} akan dicatat sebagai pembayaran pesanan ini, dan baris titipannya ditutup. Tidak ada uang yang berpindah rekening."
                                                    data-confirm="Ya, pakai titipan" data-icon="question">
                                                    <i class="bi bi-check2-circle"></i>
                                                    Pakai titipan
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        @endif

                        {{-- Mencatat pembayaran yang diterima admin sendiri.

                             Private trip dan study tour tidak lewat formulir
                             konfirmasi publik: panitia mentransfer lalu mengabari
                             lewat WhatsApp, kadang tanpa tangkapan layar. Yang
                             memastikan uangnya masuk adalah admin yang membuka
                             mutasi rekening — dan sebelum ini pemeriksaan itu
                             tidak punya tempat pulang.

                             Disembunyikan saat sudah lunas: tombol yang selalu ada
                             tetapi tidak selalu berguna hanya menambah benda yang
                             harus diabaikan mata, dan mencatat pembayaran pada
                             pesanan yang sudah lunas hampir selalu salah orang. --}}
                        @if (! $lunas && ($pendaftaran['status'] ?? '') !== 'batal')
                            {{-- Tombol pembukanya kini di bilah perkakas atas; yang
                                 tinggal di sini formulirnya, tepat di bawah angka yang
                                 sedang diubahnya. --}}
                            <div @class(['pt-3 mt-3 border-top' => $bukaBayar])>
                                @if ($bukaBayar)
                                    <div class="orcha-bagian-kepala">
                                        <div class="orcha-bagian-nomor"><i class="bi bi-cash-coin"></i></div>
                                        <div>
                                            <div class="orcha-bagian-judul">Catat pembayaran diterima</div>
                                            <div class="orcha-bagian-sub">
                                                Langsung terhitung sebagai diterima — yang dicatat di sini
                                                adalah hasil pemeriksaan Anda sendiri, bukan klaim pelanggan
                                                yang masih perlu dicek. Tercatat di jejak audit atas nama Anda.
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-12 col-lg-4">
                                            <label class="dsb-label">Nominal <span class="dsb-wajib">*</span></label>
                                            {{-- .orcha-rupiah menaruh "Rp" DI DALAM kotaknya —
                                                 pola yang sudah dipakai seluruh isian uang di
                                                 lemon. Kotak "Rp" terpisah membuat layar ini
                                                 satu-satunya yang berbeda bentuknya. --}}
                                            <div class="orcha-rupiah">
                                                <input type="text" inputmode="numeric"
                                                    wire:model.blur="bayar.nominal"
                                                    value="{{ $bayar['nominal'] }}" placeholder="5.000.000"
                                                    class="dsb-isian @error('bayar.nominal') is-galat @enderror">
                                            </div>
                                            @error('bayar.nominal')
                                                <div class="dsb-galat">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-12 col-lg-4">
                                            <label class="dsb-label">Tanggal transfer <span class="dsb-wajib">*</span></label>
                                            <input type="date" wire:model="bayar.tanggal_transfer"
                                                value="{{ $bayar['tanggal_transfer'] }}"
                                                max="{{ now()->toDateString() }}"
                                                class="dsb-isian @error('bayar.tanggal_transfer') is-galat @enderror">
                                            @error('bayar.tanggal_transfer')
                                                <div class="dsb-galat">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-12 col-lg-4">
                                            <label class="dsb-label">Jenis <span class="dsb-wajib">*</span></label>
                                            <select wire:model="bayar.jenis" class="dsb-isian">
                                                @foreach ($pilihanJenisBayar as $kunci => $label)
                                                    <option value="{{ $kunci }}" @selected($bayar['jenis'] === $kunci)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="col-12 col-lg-4">
                                            <label class="dsb-label">Bank pengirim <span class="dsb-wajib">*</span></label>
                                            <input type="text" maxlength="60" wire:model="bayar.bank_pengirim"
                                                value="{{ $bayar['bank_pengirim'] }}" placeholder="BCA"
                                                class="dsb-isian @error('bayar.bank_pengirim') is-galat @enderror">
                                            @error('bayar.bank_pengirim')
                                                <div class="dsb-galat">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-12 col-lg-8">
                                            <label class="dsb-label">Atas nama pengirim <span class="dsb-wajib">*</span></label>
                                            <input type="text" maxlength="120" wire:model="bayar.atas_nama_pengirim"
                                                value="{{ $bayar['atas_nama_pengirim'] }}"
                                                class="dsb-isian @error('bayar.atas_nama_pengirim') is-galat @enderror">
                                            {{-- Keduanya yang dipakai mencocokkan dengan mutasi
                                                 rekening saat ada yang mempersoalkan. Catatan
                                                 uang tanpa asal-usulnya cuma angka yang harus
                                                 dipercaya. --}}
                                            <div class="pd-bantu">Sesuai yang tertera di mutasi rekening.</div>
                                            @error('bayar.atas_nama_pengirim')
                                                <div class="dsb-galat">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-12 col-lg-8">
                                            <label class="dsb-label">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                                            <input type="text" maxlength="200" wire:model="bayar.catatan"
                                                value="{{ $bayar['catatan'] }}" class="dsb-isian"
                                                placeholder="Cicilan ke-2, dana komite tahap 1, ...">
                                        </div>

                                        {{-- Bukti transfer, dan sengaja TIDAK wajib.

                                             Di formulir publik bukti wajib karena tanpa gambar
                                             tidak ada yang bisa dicek. Di sini yang mencatat
                                             justru orang yang sudah mengecek — dan sebagian
                                             panitia memang cuma menulis "sudah ditransfer ya"
                                             tanpa tangkapan layar apa pun.

                                             Mewajibkannya berarti pembayaran yang nyata tidak
                                             bisa dicatat karena kurang sebuah gambar, dan yang
                                             terjadi berikutnya bukan admin mengejar gambarnya
                                             melainkan pembayarannya tidak dicatat sama sekali. --}}
                                        <div class="col-12 col-lg-4">
                                            <label class="dsb-label">
                                                Bukti transfer <span class="text-muted fw-normal">(opsional)</span>
                                            </label>

                                            <input type="file" accept="image/*" wire:model="buktiBayar"
                                                class="dsb-isian @error('buktiBayar') is-galat @enderror">

                                            <div wire:loading wire:target="buktiBayar" class="pd-bantu">
                                                <span class="spinner-border spinner-border-sm me-1" role="status"
                                                    aria-hidden="true"></span>Mengunggah…
                                            </div>

                                            @error('buktiBayar')
                                                <div class="dsb-galat">{{ $message }}</div>
                                            @else
                                                <div wire:loading.remove wire:target="buktiBayar" class="pd-bantu">
                                                    Tangkapan layar mutasi rekening, bila ada.
                                                </div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="d-flex gap-2 justify-content-end pt-3 mt-3 border-top">
                                        <button type="button" wire:click="tutupFormulirBayar"
                                            class="orcha-btn orcha-btn-lembut">Batal</button>

                                        <button type="button" wire:click="catatBayar"
                                            wire:loading.attr="disabled" wire:target="catatBayar"
                                            class="orcha-btn orcha-btn-utama">
                                            <span wire:loading.remove wire:target="catatBayar">
                                                <i class="bi bi-check2-circle"></i>
                                                Catat pembayaran
                                            </span>
                                            <span wire:loading wire:target="catatBayar">
                                                <span class="spinner-border spinner-border-sm me-2" role="status"
                                                    aria-hidden="true"></span>Menyimpan…
                                            </span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            @if ($pembatalan)
            @php
                /*
                 | Rekeningnya HANYA ditunjukkan bila memang ada yang dikirim.
                 |
                 | Dulu ia selalu tampil sebagai "Rekening pengembalian: ...".
                 | Pada pengajuan yang potongannya sebesar seluruh pembayaran —
                 | kembali Rp 0 — kalimat itu terbaca sebagai perintah
                 | mentransfer ke sana, padahal di fitur Pembatalan memang tidak
                 | ada yang dikembalikan. Admin yang awam mengerjakannya.
                 |
                 | Yang menentukan ANGKANYA, bukan ada tidaknya rekening.
                 */
                $perkiraan = $pembatalan['perkiraan'] ?? null;

                /*
                 | Dibalik jadi "0 <", dan itu BUKAN gaya penulisan.
                 |
                 | Penyisip penanda morph Livewire melewati sebuah percabangan
                 | bila teks sesudahnya — sampai "<" berikutnya — memuat ">".
                 | Dengan "... > 0" di sini, ">" itu terbaca oleh percabangan
                 | dua baris di atas blok ini maupun penutup blok sebelumnya:
                 | keduanya kehilangan penandanya, dan seluruh kartu Pengajuan
                 | Pembatalan rusak di Block.appendChild pada pembaruan
                 | Livewire berikutnya — tanpa galat saat halaman dimuat.
                 |
                 | Ditulis "0 <", pemindaiannya berhenti tepat di "<" ini dan
                 | tidak pernah sampai ke tanda bandingnya. Artinya sama persis.
                 */
                $adaKembali = 0 < ($perkiraan['kembali'] ?? 0);
                $sudahDikirim = ($pembatalan['status'] ?? '') === 'dana_dikirim';
            @endphp

            <div class="dsb-rak dsb-bagian" x-show="tab === 'pemesan'" x-cloak>
                <div class="dsb-kartu k-12 pd-kartu-batal" id="bg-pembatalan">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #dc2626"><i class="bi bi-x-octagon"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Ada Pengajuan Pembatalan</h2>
                                <span class="dsb-kartu-sub">Diajukan dari halaman Pembatalan — yang perlu Anda putuskan ada di bawah</span>
                            </span>
                        </div>
                    </div>
                    <div class="dsb-kartu-isi">
                        <div class="orcha-bagian-kepala mb-3">
                            <div class="orcha-bagian-nomor batal"><i class="bi bi-x-octagon"></i></div>
                            <div class="flex-grow-1">
                                <div class="orcha-bagian-judul d-flex flex-wrap align-items-center gap-2">
                                    Ada pengajuan pembatalan
                                    <span class="orcha-status-batal" data-status="{{ $pembatalan['status'] }}">
                                        {{ $pembatalan['status_label'] ?? $pembatalan['status'] }}
                                    </span>
                                </div>
                                <div class="orcha-bagian-sub">
                                    {{ $pembatalan['jumlah_dibatalkan'] }} peserta ·
                                    {{ $pembatalan['alasan_label'] }} · diajukan
                                    {{ \Carbon\Carbon::parse($pembatalan['dibuat_pada'])->locale('id')->translatedFormat('j M Y') }}
                                    oleh {{ $pembatalan['nama_pemohon'] }}
                                </div>
                            </div>
                        </div>

                        @if ($pembatalan['penjelasan'])
                            <div class="orcha-alasan orcha-alasan-tenang mb-3">
                                <span class="orcha-label-kecil mb-0">
                                    <i class="bi bi-chat-quote"></i> Penjelasan pemohon
                                </span>
                                <div class="mt-1">"{{ $pembatalan['penjelasan'] }}"</div>
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                @include('livewire.pages.admin.orcha.partials.medan', [
                                    'label' => 'Sudah dibayar',
                                    'nilai' => $perkiraan['dibayar_teks'] ?? null,
                                ])
                            </div>
                            <div class="col-12 col-md-4">
                                @include('livewire.pages.admin.orcha.partials.medan', [
                                    'label' => 'Potongan' . (isset($perkiraan['persen']) ? ' (' . $perkiraan['persen'] . '%)' : ''),
                                    'nilai' => $perkiraan['potongan_teks'] ?? null,
                                ])
                            </div>
                            <div class="col-12 col-md-4">
                                @include('livewire.pages.admin.orcha.partials.medan', [
                                    'label' => 'Dikembalikan',
                                    'nilai' => $perkiraan['kembali_teks'] ?? null,
                                ])
                            </div>
                        </div>

                        {{-- Kalimatnya menyebut PERBUATANNYA, bukan sekadar angka:
                             yang membaca kartu ini sedang memutuskan mau berbuat apa. --}}
                        @if (! $adaKembali)
                            <div class="orcha-alasan orcha-alasan-tenang mt-3">
                                <span class="orcha-label-kecil mb-0">
                                    <i class="bi bi-slash-circle"></i> Tidak ada dana yang dikembalikan
                                </span>
                                <div class="mt-1">
                                    Potongannya sebesar seluruh pembayaran yang sudah masuk, jadi
                                    <strong>tidak ada yang perlu ditransfer</strong>. Rekening pemohon
                                    sengaja tidak ditampilkan supaya tidak terlanjur dikirimi.
                                </div>
                            </div>
                        @elseif ($sudahDikirim)
                            <div class="orcha-alasan orcha-alasan-tenang mt-3">
                                <span class="orcha-label-kecil mb-0">
                                    <i class="bi bi-check2-circle"></i> Dana sudah ditandai terkirim
                                </span>
                                <div class="mt-1">
                                    Dikirim ke <strong>{{ $pembatalan['rekening'] }}</strong>.
                                    Tidak perlu ditransfer lagi.
                                </div>
                            </div>
                        @else
                            <div class="orcha-alasan orcha-alasan-sedang mt-3">
                                <span class="orcha-label-kecil mb-0">
                                    <i class="bi bi-send-exclamation"></i> Perlu ditransfer ke pemohon
                                </span>
                                <div class="mt-1">
                                    <strong>{{ $perkiraan['kembali_teks'] }}</strong> ke
                                    <strong>{{ $pembatalan['rekening'] }}</strong>.
                                </div>
                            </div>
                        @endif

                        <a href="{{ route('admin.orcha.pembatalan.detail', $pembatalan['id']) }}" wire:navigate
                            class="orcha-btn orcha-btn-lembut orcha-aksi-sewa mt-3">
                            <i class="bi bi-box-arrow-up-right"></i> Buka pengajuannya
                        </a>
                    </div>
                </div>
            </div>
            @endif

            {{-- ============ PEMESAN & PERJALANAN ============

                 Dua kartu yang dulu bertumpuk di dua kolom berbeda, kini satu.
                 Keduanya berisi keterangan tetap yang dibaca sekali di awal, dan
                 masing-masing terlalu pendek untuk berdiri sendiri — kartu yang
                 isinya empat baris pada kolom setinggi daftar peserta meninggalkan
                 petak putih sepanjang setengah layar. --}}
            <div class="dsb-rak dsb-bagian" x-show="tab === 'pemesan'" x-cloak>
                <div class="dsb-kartu k-12" id="bg-pemesan">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-person-vcard"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Pemesan & Perjalanan</h2>
                                <span class="dsb-kartu-sub">Siapa yang dihubungi, dan rombongan ini berangkat ke mana</span>
                            </span>
                        </div>
                    </div>
                    <div class="dsb-kartu-isi">
                        <div class="pd-fakta">
                            <div class="pd-blok-judul"><i class="bi bi-person-lines-fill"></i> Yang memesan</div>

                            @php
                                /*
                                 | Titik patah yang MASUK AKAL untuk alamat panjang.
                                 |
                                 | Tanpa ini "bertojunikrisnanto@gmail.com" dipatahkan di
                                 | tengah kata — "…@gma / il.com" — karena satu-satunya
                                 | jalan keluar yang tersisa bagi peramban adalah memotong
                                 | di mana saja (overflow-wrap: anywhere). Alamat yang
                                 | terpotong begitu tidak bisa dibaca ulang dengan yakin,
                                 | padahal admin menyalinnya untuk mengirim kwitansi.
                                 |
                                 | <wbr> cuma MENAWARKAN tempat patah; peramban memakainya
                                 | lebih dulu daripada memotong di tengah kata, dan
                                 | mengabaikannya kalau memang muat satu baris.
                                 */
                                $patahkan = fn (string $teks) => str_replace(
                                    ['@', '.'], ['<wbr>@', '.<wbr>'], e($teks),
                                );
                            @endphp

                            @foreach ([
                                ['Nama lengkap', $pendaftaran['nama'], null, 'bi-person-fill', false],
                                ['Nomor WhatsApp', $pendaftaran['whatsapp'], $wa($pendaftaran['whatsapp']), 'bi-whatsapp', false],
                                ['Email', $pendaftaran['email'] ?: '—', $pendaftaran['email'] ? 'mailto:' . $pendaftaran['email'] : null, 'bi-envelope-fill', true],
                                ['Keadaan sekarang', $pendaftaran['status_label'], null, 'bi-activity', false],
                            ] as [$label, $nilai, $tautan, $ikon, $panjang])
                                <div class="pd-ubin">
                                    <span class="pd-ubin-ikon is-pemesan"><i class="bi {{ $ikon }}"></i></span>
                                    <div class="pd-ubin-isi">
                                        <div class="orcha-label-kecil">{{ $label }}</div>
                                        @if ($tautan)
                                            <a href="{{ $tautan }}" target="_blank" rel="noopener"
                                                class="pd-ubin-nilai">{!! $panjang ? $patahkan($nilai) : e($nilai) !!}</a>
                                        @else
                                            <span class="pd-ubin-nilai">{{ $nilai }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach

                                {{-- Catatan pemesan dan catatan sistem berbagi SATU kolom
                                     di basis data, dan itu tidak bisa diubah dari sini.

                                     Yang bisa diubah labelnya. Sebelum ini seluruh isinya
                                     diberi judul "Catatan dari pemesan" — termasuk baris
                                     "[Sistem] Kursi dilepas otomatis … tidak ada pembayaran
                                     dalam 72 jam" yang ditulis LepaskanKursiTertahan. Admin
                                     yang membuka pemesanan batal lalu membaca alasan
                                     pembatalan seolah pelanggan sendiri yang mengetiknya.

                                     Dipisah di sini, bukan di Orcha: memecah kolomnya berarti
                                     memindahkan data lama, dan yang rusak sekarang cuma
                                     keterangannya. --}}
                                @php
                                    $barisCatatan = preg_split('/\r?\n/', (string) $pendaftaran['catatan']);
                                    $catatanSistem = array_values(array_filter(
                                        $barisCatatan,
                                        fn ($b) => str_starts_with(trim($b), '[Sistem]')
                                    ));
                                    $catatanPemesan = trim(implode("\n", array_filter(
                                        $barisCatatan,
                                        fn ($b) => ! str_starts_with(trim($b), '[Sistem]')
                                    )));
                                @endphp

                            @if ($catatanPemesan !== '')
                                <div class="pd-fakta-lebar pd-catatan-pemesan">
                                    <div class="orcha-label-kecil">
                                        <i class="bi bi-chat-left-quote"></i> Catatan dari pemesan
                                    </div>
                                    <div style="font-size:.9rem;white-space:pre-line">{{ $catatanPemesan }}</div>
                                </div>
                            @endif

                                {{-- Catatan internal admin.

                                     Kolom tersendiri, bukan bagian dari catatan
                                     di atas: yang di atas milik pemesan dan ikut
                                     tercetak di kwitansi. Satu kolom untuk
                                     keduanya berarti "nomornya tidak aktif,
                                     sudah ditelepon 2x" berpeluang tercetak di
                                     dokumen yang diserahkan ke orangnya sendiri.

                                     Ditandai jelas sebagai tidak terbaca
                                     pelanggan — tanpa kalimat itu, admin tidak
                                     tahu apakah boleh menulis apa adanya. --}}
                            @if (filled($pendaftaran['catatan_internal'] ?? null))
                                <div class="pd-catatan-dalam pd-fakta-lebar">
                                    {{-- Tombolnya SEJAJAR judul, bukan di baris sendiri di
                                         bawah catatannya: satu catatan sebaris jadi blok
                                         setinggi tiga baris, dan yang paling memakan tempat
                                         justru keterangan yang paling jarang dibaca. --}}
                                    <div class="pd-catatan-kepala">
                                        <span class="orcha-label-kecil">
                                            <i class="bi bi-eye-slash"></i> Catatan internal &middot; tidak terbaca pelanggan
                                        </span>
                                        <button type="button" class="dsb-tautan" wire:click="bukaFormulirCatatan">
                                            <i class="bi bi-pencil"></i> Ubah catatan
                                        </button>
                                    </div>
                                    <div style="font-size:.88rem;white-space:pre-line">{{ $pendaftaran['catatan_internal'] }}</div>
                                </div>
                            @endif

                                @if ($catatanSistem !== [])
                                    {{-- Warna berbeda, dan itu perlu: yang membacanya sedang
                                         mencari sebab, dan sebab yang ditulis mesin tidak boleh
                                         tertukar dengan kalimat orang. --}}
                                <div class="orcha-catatan-sistem pd-fakta-lebar">
                                    <div class="orcha-label-kecil">
                                        <i class="bi bi-robot"></i> Dicatat sistem
                                    </div>
                                    @foreach ($catatanSistem as $baris)
                                        <div style="font-size:.86rem">
                                            {{ trim(str_replace('[Sistem]', '', $baris)) }}
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="pd-blok-judul is-lanjut is-jalan"><i class="bi bi-suitcase-lg"></i> Perjalanannya</div>

                            @foreach ([
                                ['Paket', $pendaftaran['paket']['nama'] ?: '—', 'bi-map'],
                                ['Tanggal berangkat', $berangkat
                                    ? $berangkat->locale('id')->translatedFormat('l, d F Y')
                                        . ($sisaHari > 0 ? ' · ' . $sisaHari . ' hari lagi' : ($sisaHari === 0 ? ' · hari ini' : ''))
                                    : 'Menyusul', 'bi-calendar-event'],
                                /*
                                 | Rombongan mana, disebut terpisah dari hari berangkatnya.
                                 |
                                 | Baris di atas menjawab "kapan dia berangkat"; baris ini
                                 | menjawab "ikut rombongan yang mana" — dua pertanyaan
                                 | berbeda sejak satu paket dijual untuk beberapa tanggal.
                                 | Disebut HANYA bila ada: pendaftaran lama tidak punya
                                 | rombongan, dan ubin bertuliskan "—" cuma menambah benda
                                 | yang harus diabaikan mata.
                                 */
                                ...(($pendaftaran['keberangkatan']['rentang_tanggal'] ?? null)
                                    ? [['Rombongan', $pendaftaran['keberangkatan']['rentang_tanggal'], 'bi-people']]
                                    : []),
                                ['Titik jemput rombongan', $pendaftaran['titik_jemput'] ?: 'Dikonfirmasi tim', 'bi-geo-alt'],
                            ] as [$label, $nilai, $ikon])
                                <div class="pd-ubin">
                                    <span class="pd-ubin-ikon is-jalan"><i class="bi {{ $ikon }}"></i></span>
                                    <div class="pd-ubin-isi">
                                        <div class="orcha-label-kecil">{{ $label }}</div>
                                        <span class="pd-ubin-nilai">{{ $nilai }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Siapa dijemput di mana, selebar kartu.

                             Dulu ia tinggal di kolom kanan dan memanjangkannya sendirian;
                             kolom kiri yang cuma empat baris lalu menyisakan petak putih
                             setengah kartu. Satu pita mendatar memakai ruang yang sama
                             tanpa meninggalkan lubang — dan memang begitu cara sopir
                             membacanya: per titik, bukan per orang. --}}
                        @if (! empty($pendaftaran['jemput_per_titik']))
                            <div class="pd-jemput">
                                <div class="pd-blok-judul"><i class="bi bi-sign-turn-right"></i> Siapa dijemput di mana</div>
                                <div class="pd-jemput-rak">
                                    @foreach ($pendaftaran['jemput_per_titik'] as $titik => $orang)
                                        <div class="orcha-jemput-blok">
                                            <div class="orcha-jemput-judul">
                                                <i class="bi bi-geo-alt-fill"></i>
                                                {{ $titik }}
                                                <span class="orcha-jemput-jumlah">{{ count($orang) }} orang</span>
                                            </div>
                                            <div class="orcha-jemput-nama">{{ implode(' · ', $orang) }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ============ PESERTA & PEMBAYARAN ============

                 Dipisah raknya sejak halaman ini bertab: Peserta masuk tab
                 "Peserta", Uang Masuk masuk tab "Uang". Dua kartu yang
                 berdampingan tetapi berada di tab berbeda akan menyisakan
                 separuh kisi kosong di kedua tab sekaligus. --}}
            <div class="dsb-rak dsb-bagian" x-show="tab === 'peserta'" x-cloak>
                <div class="dsb-kartu k-12" id="bg-peserta">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #16a34a"><i class="bi bi-people-fill"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Peserta & Titik Jemput</h2>
                                <span class="dsb-kartu-sub">Nama yang berangkat, dari mana dijemput, dan siapa yang belum mengisi kesehatannya</span>
                            </span>
                        </div>
                        <span class="d-inline-flex flex-wrap gap-1 justify-content-end">
                            <span class="dsb-lencana {{ ($pendaftaran['kesehatan_lengkap'] ?? false) ? 'is-hijau' : 'is-kuning' }}">
                                <i class="bi bi-heart-pulse"></i>
                                {{ $sudahIsiJumlah }} dari {{ $pendaftaran['jumlah_peserta'] }} sudah mengisi kesehatan
                            </span>

                            @if ($kesehatanYatim > 0)
                                <span class="dsb-lencana is-abu"
                                    title="Riwayat kesehatan yang namanya tidak cocok dengan satu pun peserta di daftar ini — biasanya milik peserta yang sudah diganti orang lain.">
                                    <i class="bi bi-person-x"></i>
                                    +{{ $kesehatanYatim }} tanpa nama yang cocok
                                </span>
                            @endif
                        </span>
                    </div>
                    <div class="dsb-kartu-isi is-tegak">

                    {{-- Tautan pengisian, siap dikirim ulang.

                         Yang paling sering diminta bukan pengiriman pertama
                         melainkan pengiriman ULANG, berhari-hari kemudian,
                         kepada peserta yang belum juga mengisi. Sebelum ini
                         admin merangkainya sendiri dari ingatan — dan kode
                         enam huruf acak yang salah satu hurufnya membawa
                         orang ke halaman yang menolaknya.

                         Muncul hanya selama masih ada yang belum mengisi:
                         tautan yang tetap terpampang setelah semuanya lengkap
                         cuma menambah benda yang harus diabaikan mata. --}}
                    @if (! ($pendaftaran['kesehatan_lengkap'] ?? false) && ($pendaftaran['tautan_kesehatan'] ?? null))
                        @php
                            $panggil = trim(explode(' ', trim($pendaftaran['nama'] ?? ''))[0] ?? '');

                            $pesanKesehatan = "Halo Kak {$panggil}, mohon tiap peserta mengisi riwayat "
                                . "kesehatan sebelum berangkat ya.\n\n"
                                . 'Kode pemesanan: ' . ($pendaftaran['kode'] ?? '') . "\n"
                                . $pendaftaran['tautan_kesehatan'] . "\n\n"
                                . 'Yang kami butuhkan golongan darah, alergi, dan kontak darurat.';

                            $waKesehatan = 'https://api.whatsapp.com/send?phone='
                                . preg_replace('/^0/', '62', preg_replace('/\D/', '', $pendaftaran['whatsapp'] ?? ''))
                                . '&text=' . rawurlencode($pesanKesehatan);
                        @endphp

                        {{-- Alamatnya MENGISI barisnya, tombolnya duduk DI DALAM kotak itu.

                             Bentuk lama menaruh alamat di kiri dan tombol di kanan dengan
                             justify-content: space-between — dan alamat yang cuma
                             sepertiga lebar kartu meninggalkan lubang selebar dua pertiga
                             di tengah, tepat di kartu yang paling sering dibuka saat
                             rombongannya besar. Pola yang dipakai di sini sama dengan
                             kotak tautan di kartu Bantu Bayar, karena yang ditampilkan
                             sama: satu alamat berikut perbuatan atasnya. --}}
                        <div class="pd-tautan-kesehatan">
                            <div class="pd-tautan-kepala">
                                <span class="lbl"><i class="bi bi-link-45deg"></i>Tautan pengisian riwayat kesehatan</span>
                                {{-- Apa yang diminta disebutkan DI LAYAR, bukan cuma di dalam
                                     pesan WhatsApp-nya. Admin yang ditanya "disuruh isi apa?"
                                     lewat telepon tidak punya tempat membaca jawabannya. --}}
                                <span class="ket">Peserta mengisinya sendiri: golongan darah, alergi, dan kontak darurat.</span>
                            </div>

                            <div class="pd-tautan-isi">
                                <code>{{ $pendaftaran['tautan_kesehatan'] }}</code>
                                <a href="{{ $pendaftaran['tautan_kesehatan'] }}" target="_blank" rel="noopener"
                                    class="dsb-tombol is-lembut is-mungil" style="--ikon: #64748b"
                                    title="Buka halamannya sendiri untuk memastikan tautannya masih benar">
                                    <i class="bi bi-box-arrow-up-right"></i><span>Lihat</span>
                                </a>
                                <a href="{{ $waKesehatan }}" target="_blank" rel="noopener"
                                    class="dsb-tombol is-mungil pd-tombol-wa">
                                    <i class="bi bi-whatsapp"></i><span>Kirim ulang</span>
                                </a>
                            </div>
                        </div>
                    @endif

                    @forelse ($peserta as $satu)
                        @php
                            $sudahIsi = ! in_array(mb_strtolower(trim($satu['nama'] ?? '')), $belumIsi, true);
                            $inisial = collect(explode(' ', trim($satu['nama'] ?? '?')))->filter()->take(2)
                                ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
                        @endphp
                        {{-- Titik jemput punya KOLOMNYA SENDIRI mulai 768px.

                             Sebelumnya nama dan titik jemput menumpuk di satu kolom yang
                             melar, dan lencananya ditambat ke tepi kanan — pada rombongan
                             satu-dua orang itu berarti dua kata di kiri, satu lencana di
                             kanan, dan seluruh lebar di antaranya kosong. Titik jemput
                             justru keterangan yang paling sering dicari saat menyusun
                             armada, jadi ia yang mengisi ruang itu. --}}
                        <div class="orcha-peserta">
                            <span class="orcha-inisial">{{ $inisial ?: '?' }}</span>
                            <div class="pd-peserta-nama">{{ $satu['nama'] ?: '—' }}</div>
                            <div class="pd-peserta-titik">
                                <i class="bi bi-geo-alt"></i>
                                <span>{{ $satu['titik_jemput'] ?: 'Titik jemput belum dipilih' }}</span>
                            </div>
                            <div class="pd-peserta-aksi">
                                @if ($sudahIsi)
                                    <span class="orcha-lencana-aman"><i class="bi bi-check-circle-fill"></i> Kesehatan terisi</span>
                                @else
                                    <span class="orcha-lencana-awas"><i class="bi bi-clock-history"></i> Belum mengisi</span>

                                    {{-- Tautan pribadi peserta ini, siap diteruskan.

                                         Orcha sudah mengirimkannya sejak lama; sampai
                                         sekarang ia cuma terpakai di pesan borongan
                                         "ingatkan semua yang belum mengisi". Pada satu-dua
                                         orang yang tertinggal pesan borongan itu salah
                                         alamat — pemesan menerima daftar dua puluh nama
                                         untuk menagih satu orang. --}}
                                    {{-- Blok, bukan bentuk sebaris berkurung.

                                         Bentuk sebaris sudah tidak didukung Blade di versi
                                         ini: ia memulangkan pembuka PHP yang tidak pernah
                                         ditutup, dan seluruh halaman mati dengan "unexpected
                                         end of file". Blade::compileString TIDAK melemparkan
                                         apa pun untuk itu — yang menangkapnya php -l pada
                                         hasil KOMPILASINYA, bukan pada berkas sumbernya.

                                         Nama direktifnya sengaja tidak ditulis di komentar
                                         ini: compileStatements berjalan SEBELUM
                                         compileComments, jadi direktif di dalam komentar Blade
                                         tetap ikut dikompilasi. Sudah menggigit di perbaikan
                                         yang sama ini, persis seperti komentar di dalam
                                         <style> yang ikut terkirim sebagai isi halaman. --}}
                                    @php
                                        $waPeserta = $this->waPesertaKesehatan((string) ($satu['nama'] ?? ''));
                                    @endphp

                                    @if ($waPeserta)
                                        <a href="{{ $waPeserta }}" target="_blank" rel="noopener"
                                            class="dsb-tombol is-mungil pd-tombol-wa"
                                            title="Kirim tautan pengisian milik {{ $satu['nama'] }} ke WhatsApp pemesan, untuk diteruskan">
                                            <i class="bi bi-whatsapp"></i><span>Kirim tautannya</span>
                                        </a>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @empty
                        {{-- Keadaan ini yang dulu membuat rombongannya hilang dari
                             daftar absen keberangkatan. Sekarang disebutkan apa adanya,
                             lengkap dengan jalan keluarnya di tombol bawah. --}}
                        <div class="orcha-kosong-peserta">
                            <i class="bi bi-person-dash"></i>
                            <div>
                                <strong>Nama peserta belum didata.</strong>
                                Pendaftaran ini tercatat {{ $pendaftaran['jumlah_peserta'] }} orang,
                                tetapi namanya belum ada satu pun — sehingga rombongan ini
                                belum bisa masuk daftar absen keberangkatan.
                            </div>
                        </div>
                    @endforelse

                    {{-- Kursi yang belum punya nama digambar sebagai baris kosong.

                         Sebelum ini daftar ini hanya memuat nama yang tercatat,
                         jadi rombongan 40 orang dengan 12 nama terbaca sebagai
                         rombongan 12 orang yang lengkap. Lencana "12 dari 40
                         sudah mengisi kesehatan" di kepala kartu memang
                         menyebut angkanya, tetapi ia terbaca sebagai soal
                         kesehatan — bukan sebagai 28 nama yang belum ada.

                         Yang menanggung akibatnya tour leader di hari
                         keberangkatan: absennya kurang 28 baris, dan tidak ada
                         yang bisa dihubungi untuk melengkapinya. --}}
                    @if ($kursiTanpaNama > 0)
                        @foreach (range(1, $kursiTanpaNama) as $urutanKosong)
                            <div class="orcha-peserta pd-kursi-kosong">
                                <span class="orcha-inisial">{{ count($peserta) + $urutanKosong }}</span>
                                <div class="pd-peserta-nama is-redup">Nama belum didata</div>
                                <div class="pd-peserta-titik">
                                    <i class="bi bi-geo-alt"></i><span>Titik jemput belum dipilih</span>
                                </div>
                                <div class="pd-peserta-aksi">
                                    <span class="dsb-lencana is-abu">
                                        <i class="bi bi-person-dash"></i> Kursi kosong
                                    </span>
                                </div>
                            </div>
                        @endforeach

                        <div class="dsb-label-ket mt-2">
                            {{ count($peserta) }} dari {{ (int) ($pendaftaran['jumlah_peserta'] ?? 0) }}
                            nama sudah didata — {{ $kursiTanpaNama }} kursi belum bernama, dan
                            kursi tanpa nama tidak bisa masuk daftar absen keberangkatan.
                        </div>
                    @endif

                    {{-- Kaki kartu: penunjuk arah dan dua tombolnya satu blok, jadi
                         keduanya ditambat bersama ke DASAR kartu (is-tegak). Pada kisi
                         yang menyamakan tinggi kartu, kaki yang mengapung di tengah
                         meninggalkan petak putih di bawahnya. --}}
                    {{-- Penunjuk dan tombolnya SATU bilah, bukan dua benda bertumpuk.

                         Bentuk lama: kalimat penunjuk selebar kartu, lalu dua tombol
                         berkisi 1fr 1fr di bawahnya. Pada kartu selebar 2000px itu
                         berarti sebaris kalimat, lalu sebaris tombol yang masing-masing
                         direntangkan sampai separuh kartu — termasuk satu tombol MATI
                         yang tidak bisa ditekan. Bilah bertint ini bentuk yang sama
                         dengan kaki kartu Bantu Bayar: keterangan mengisi kiri, perbuatan
                         berkumpul di kanan. --}}
                    <div class="pd-kaki">
                        <div class="pd-kaki-peserta">
                            {{-- Papan penunjuk untuk yang mencari "ganti peserta": tindakannya
                                 ada di halaman daftar peserta, bukan di tombol tersendiri. --}}
                            <p class="pd-penunjuk">
                                <i class="bi bi-arrow-left-right"></i>
                                <span>
                                    Ada yang berhalangan dan diganti orang lain? Ganti namanya lewat
                                    <strong>{{ $peserta === [] ? 'Isi nama peserta' : 'Ubah nama peserta' }}</strong>.
                                    Nama lamanya tetap tersimpan, dan surat pernyataannya muncul di halaman ini.
                                </span>
                            </p>

                            <div class="pd-kaki-tombol">
                                {{-- Nama peserta bukan data kesehatan, jadi tidak dijaga izin
                                     khusus itu: siapa pun yang boleh mengurus pendaftaran boleh
                                     melengkapinya. --}}
                                <a href="{{ route('admin.orcha.pendaftaran.peserta', $pendaftaranId) }}"
                                    wire:navigate class="dsb-tombol is-utama">
                                    <i class="bi bi-pencil-square"></i>
                                    <span>{{ $peserta === [] ? 'Isi nama peserta' : 'Ubah nama peserta' }}</span>
                                </a>

                                {{-- Tombol MATI hanya untuk yang terkunci izin — di situ ia
                                     menjawab pertanyaan "kenapa saya tidak bisa membukanya",
                                     dan jawaban itu tidak ada di tempat lain.

                                     Yang dulu berdiri di sini saat datanya belum ada —
                                     "Belum ada yang mengisi kesehatan" — sudah DIBUANG: ia
                                     mengulang lencana di kepala kartu yang sudah menyebut
                                     "0 dari 1 sudah mengisi kesehatan", lebih tepat pula
                                     karena menyebut angkanya. Yang tersisa cuma slab abu
                                     selebar separuh kartu yang tidak bisa ditekan. --}}
                                @if (! auth()->user()->hasPermission('view_orcha_kesehatan'))
                                    <span class="dsb-tombol is-lembut is-mati"
                                        title="Butuh izin khusus untuk membuka data kesehatan">
                                        <i class="bi bi-lock"></i><span>Data kesehatan terkunci</span>
                                    </span>
                                @elseif (($pendaftaran['jumlah_riwayat_kesehatan'] ?? 0) > 0)
                                    {{-- Halaman tersendiri, bukan popup: isinya panjang, dan
                                         rombongan dua belas orang tidak muat di jendela yang
                                         separuhnya sudah terpakai bingkai. --}}
                                    <a href="{{ route('admin.orcha.pendaftaran.kesehatan', $pendaftaranId) }}"
                                        wire:navigate class="dsb-tombol is-lembut" style="--ikon: #e11d48">
                                        <i class="bi bi-heart-pulse"></i>
                                        <span>Lihat data kesehatan ({{ $pendaftaran['jumlah_riwayat_kesehatan'] }})</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            </div>

            {{-- ============ SETORAN PESERTA ============

                 Siapa di rombongan yang sudah menyetor ke PANITIANYA.

                 Pertanyaan ini ditanyakan setiap hari pada rombongan study
                 tour dan sebelum ini tidak punya tempat di mana pun. Yang
                 tersimpan hanya uang yang sampai ke kami — satu baris
                 "transfer Rp 20.000.000 dari panitia" — sementara yang
                 ditanyakan bendahara kelas adalah "Rani sudah bayar belum?".
                 Jawabannya ada di buku tulis, dan buku tulis itu hilang
                 bersama orangnya.

                 Ditaruh di tab PESERTA, bukan di tab Uang, dan itu disengaja:
                 angka di sini BUKAN uang kami. Bersebelahan dengan kartu
                 Ringkasan Uang ia akan terbaca sebagai bagian dari tagihan,
                 dan itu persis kesalahan yang harus dicegah. --}}
            @php $setoran = $pendaftaran['setoran'] ?? []; @endphp

            @if ($setoran !== [])
            <div class="dsb-rak dsb-bagian" x-show="tab === 'peserta'" x-cloak>
                <div class="dsb-kartu k-12" id="bg-setoran">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0d9488"><i class="bi bi-piggy-bank"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Setoran Peserta</h2>
                                <span class="dsb-kartu-sub">Siapa yang sudah menyetor ke panitia — bukan uang yang masuk ke kami</span>
                            </span>
                        </div>

                        @if (($setoran['belum_setor'] ?? 0) > 0)
                            <span class="dsb-lencana is-kuning">
                                <i class="bi bi-person-exclamation"></i>
                                {{ $setoran['belum_setor'] }} belum menyetor
                            </span>
                        @else
                            <span class="dsb-lencana is-hijau">
                                <i class="bi bi-check-circle"></i>
                                Semua sudah menyetor
                            </span>
                        @endif
                    </div>

                    <div class="dsb-kartu-isi is-tegak">
                        {{-- Tiga angka, dan yang ketiga yang paling berguna.

                             Perkara yang paling sering terjadi: panitia yakin sudah
                             mengumpulkan hampir semuanya, kami mencatat baru separuh,
                             dan keduanya benar. Sebelum kartu ini selisih itu tidak
                             bisa dihitung siapa pun. --}}
                        <div class="row g-3">
                            <div class="col-6 col-lg-4">
                                <div class="orcha-ringkas">
                                    <div class="orcha-label-kecil">
                                        <i class="bi bi-piggy-bank"></i> Terkumpul panitia
                                    </div>
                                    <div class="angka">{{ $setoran['terkumpul_teks'] ?? 'Rp 0' }}</div>
                                </div>
                            </div>

                            <div class="col-6 col-lg-4">
                                <div class="orcha-ringkas lunas">
                                    <div class="orcha-label-kecil">
                                        <i class="bi bi-bank"></i> Sudah sampai ke kami
                                    </div>
                                    <div class="angka">{{ $setoran['sampai_ke_kami_teks'] ?? 'Rp 0' }}</div>
                                </div>
                            </div>

                            <div class="col-12 col-lg-4">
                                <div class="orcha-ringkas {{ ($setoran['di_tangan_panitia'] ?? 0) > 0 ? 'sisa' : '' }}">
                                    <div class="orcha-label-kecil">
                                        <i class="bi bi-wallet2"></i>
                                        {{ ($setoran['di_tangan_panitia'] ?? 0) < 0
                                            ? 'Belum dicatat setorannya'
                                            : 'Masih di tangan panitia' }}
                                    </div>
                                    <div class="angka">{{ $setoran['di_tangan_panitia_teks'] ?? 'Rp 0' }}</div>
                                </div>
                            </div>
                        </div>

                        {{-- Minusnya disebut artinya, bukan dibiarkan jadi angka
                             bertanda. Panitia yang sudah mentransfer lebih banyak
                             daripada yang tercatat terkumpul berarti ada setoran yang
                             BELUM dicatat — keterangan yang berguna, dan tidak terbaca
                             dari angkanya sendiri. --}}
                        {{-- Dua keterangan ini BERDAMPINGAN kalau keduanya muncul.

                             Ditumpuk sebagai paragraf lepas, keduanya memakan lima baris
                             penuh sebelum satu nama pun terlihat, dan sisi kanan masing-
                             masing kosong karena kalimatnya tidak sepanjang itu. Dibuat
                             lentur, bukan kisi dua kolom: masing-masing bersyarat sendiri,
                             dan kisi dua kolom menyisakan separuh baris kosong pada
                             pendaftaran yang cuma memunculkan satu di antaranya. --}}
                        @if ((($setoran['di_tangan_panitia'] ?? 0) < 0) || ($setoran['jatah_rata_teks'] ?? null))
                            <div class="pd-setoran-ket">
                                @if (($setoran['di_tangan_panitia'] ?? 0) < 0)
                                    <p class="pd-setoran-awas">
                                        <i class="bi bi-exclamation-circle"></i>
                                        <span>
                                            Yang sudah ditransfer panitia melebihi yang tercatat terkumpul
                                            di sini: berarti ada setoran peserta yang belum dicatat.
                                            Ini <strong>bukan kelebihan bayar</strong>.
                                        </span>
                                    </p>
                                @endif

                                @if ($setoran['jatah_rata_teks'] ?? null)
                                    {{-- ANCAR-ANCAR, bukan dasar status lunas: rombongan dengan
                                         pendamping gratis atau peserta berharga beda membuat
                                         pembagian rata ini salah untuk sebagian orang, dan
                                         menandai seseorang "belum lunas" dengan angka yang salah
                                         lebih buruk daripada tidak menandai apa pun. --}}
                                    <p class="pd-setoran-ancar">
                                        <i class="bi bi-calculator"></i>
                                        <span>
                                            Ancar-ancar jatah rata <strong>{{ $setoran['jatah_rata_teks'] }}</strong> per orang
                                            (total tagihan dibagi {{ $pendaftaran['peserta_dibayar'] ?? 0 }} orang yang ditagih).
                                            Bukan patokan lunas — rombongan dengan pendamping gratis atau harga
                                            berbeda per orang tidak terbagi rata.
                                        </span>
                                    </p>
                                @endif
                            </div>
                        @endif

                        @if (($setoran['peserta'] ?? []) === [])
                            <div class="orcha-kosong-peserta mt-3">
                                <i class="bi bi-person-dash"></i>
                                <div>
                                    <strong>Nama peserta belum didata.</strong>
                                    Setoran dicatat per nama, jadi namanya perlu masuk lebih dulu.
                                </div>
                            </div>
                        @else
                            <div class="mt-3">
                                @foreach ($setoran['peserta'] as $orang)
                                    <div class="orcha-peserta" wire:key="setor-{{ md5($orang['nama']) }}">
                                        <span class="orcha-inisial">
                                            {{ collect(explode(' ', trim($orang['nama'])))->filter()->take(2)
                                                ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('') ?: '?' }}
                                        </span>

                                        {{-- Memakai petak bernama yang SAMA dengan dua baris
                                             peserta lain di halaman ini (awal / nama / titik /
                                             aksi).

                                             Dulu isinya anak lentur biasa — benar selama
                                             .orcha-peserta masih flex. Begitu ia jadi kisi,
                                             anak yang tidak menyebut petaknya ditaruh otomatis
                                             oleh kisi: lencana "Belum setor" mendarat di kolom
                                             tengah yang berlebar minmax(0, 1fr) dan MELAR
                                             selebar setengah kartu — pil merah muda raksasa
                                             yang ditunjuk pemilik proyek. Petak bernama
                                             menutup pintu itu: anak yang tidak menyebutnya
                                             tidak akan pernah mendarat di kolom yang melar. --}}
                                        <div class="pd-peserta-nama">{{ $orang['nama'] }}</div>

                                        <div class="pd-peserta-titik">
                                            <i class="bi bi-cash-coin"></i>
                                            <span>
                                                @if ($orang['belum_setor'])
                                                    Belum ada setoran yang tercatat
                                                @else
                                                    {{ $orang['terkumpul_teks'] }}@if ($orang['kali'] > 1) · {{ $orang['kali'] }} kali setor @endif
                                                @endif
                                            </span>
                                        </div>

                                        <div class="pd-peserta-aksi">
                                            @if ($orang['belum_setor'])
                                                <span class="orcha-lencana-awas">
                                                    <i class="bi bi-clock-history"></i> Belum setor
                                                </span>
                                            @else
                                                <span class="orcha-lencana-aman">
                                                    <i class="bi bi-check-circle-fill"></i> Sudah setor
                                                </span>
                                            @endif

                                            @if (($pendaftaran['status'] ?? '') !== 'batal')
                                                <button type="button" class="dsb-tabel-btn"
                                                    wire:click="bukaSetor(@js($orang['nama']))"
                                                    title="Catat setoran {{ $orang['nama'] }}">
                                                    <i class="bi bi-plus-lg"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($setorUntuk === $orang['nama'])
                                        {{-- Panel isian menempel PERSIS di bawah baris
                                             namanya tanpa jarak sama sekali: baris peserta
                                             tidak punya margin bawah, dan `.orcha-peserta +
                                             .orcha-peserta` cuma berlaku antara dua baris —
                                             bukan antara baris dan panel ini. Dua kotak
                                             bergaris yang bersentuhan terbaca sebagai satu
                                             kotak yang garisnya patah di tengah. Dikeluhkan
                                             pemilik proyek: "berikan jarak antar card nya". --}}
                                        <div class="pd-setor-form">
                                            <div class="row g-3">
                                                <div class="col-12 col-lg-3">
                                                    <label class="dsb-label">Nominal <span class="dsb-wajib">*</span></label>
                                                    <div class="orcha-rupiah">
                                                        <input type="text" inputmode="numeric"
                                                            wire:model.blur="setor.nominal" placeholder="500.000"
                                                            class="dsb-isian @error('setor.nominal') is-galat @enderror">
                                                    </div>
                                                    @error('setor.nominal')
                                                        <div class="dsb-galat">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <div class="col-12 col-lg-3">
                                                    <label class="dsb-label">Tanggal setor <span class="dsb-wajib">*</span></label>
                                                    <input type="date" wire:model="setor.tanggal"
                                                        max="{{ now()->toDateString() }}"
                                                        class="dsb-isian @error('setor.tanggal') is-galat @enderror">
                                                    @error('setor.tanggal')
                                                        <div class="dsb-galat">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <div class="col-12 col-lg-2">
                                                    <label class="dsb-label">Cara</label>
                                                    {{-- Tunai atau transfer KE PANITIA, bukan ke kami.
                                                         Uang tunai tidak punya mutasi yang bisa dibuka,
                                                         dan itu perlu terlihat sebelum dipersoalkan. --}}
                                                    <select wire:model="setor.cara" class="dsb-isian">
                                                        <option value="tunai" @selected(($setor['cara'] ?? '') === 'tunai')>Tunai</option>
                                                        <option value="transfer" @selected(($setor['cara'] ?? '') === 'transfer')>Transfer</option>
                                                    </select>
                                                </div>

                                                <div class="col-12 col-lg-4">
                                                    <label class="dsb-label">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                                                    <input type="text" maxlength="191" wire:model="setor.catatan"
                                                        class="dsb-isian" placeholder="Cicilan ke-2, lewat bendahara kelas, ...">
                                                </div>
                                            </div>

                                            {{-- Tombolnya .dsb-tombol, sama dengan seluruh
                                                 kartu ini. Sebelumnya .orcha-btn — dua
                                                 keluarga tombol di satu kartu membuat mata
                                                 mencari aturannya dan tidak menemukan apa
                                                 pun, dan tingginya pun berbeda. --}}
                                            <div class="pd-setor-form-kaki">
                                                <button type="button" wire:click="tutupSetor"
                                                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                                    <i class="bi bi-x-lg"></i><span>Batal</span>
                                                </button>

                                                <button type="button" wire:click="catatSetoran"
                                                    wire:loading.attr="disabled" wire:target="catatSetoran"
                                                    class="dsb-tombol is-utama">
                                                    <span wire:loading.remove wire:target="catatSetoran"
                                                        class="orcha-ikon-teks">
                                                        <i class="bi bi-check2-circle"></i>
                                                        Catat setoran {{ $orang['nama'] }}
                                                    </span>
                                                    <span wire:loading wire:target="catatSetoran"
                                                        class="orcha-ikon-teks">
                                                        <span class="dsb-putar is-kecil"></span> Menyimpan…
                                                    </span>
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        {{-- Setoran yang namanya tidak ada di daftar peserta TETAP
                             disebut, bukan dibuang diam-diam.

                             Muncul dari dua keadaan yang sama-sama nyata: nama peserta
                             diganti setelah setorannya dicatat, dan panitia salah ketik.
                             Membuangnya membuat totalnya tidak pernah cocok dengan isi
                             tabelnya — dan yang mencari sebabnya tidak punya petunjuk. --}}
                        @if (($setoran['luar_daftar'] ?? []) !== [])
                            <div class="pd-setor-luar">
                                <div class="fw-semibold" style="font-size:.86rem">
                                    <i class="bi bi-person-x"></i>
                                    Setoran dengan nama yang tidak ada di daftar peserta
                                </div>
                                <div class="dsb-label-ket mb-2">
                                    Biasanya peserta yang sudah diganti orang lain, atau namanya
                                    salah ketik. Angkanya tetap ikut terhitung di total di atas.
                                </div>

                                @foreach ($setoran['luar_daftar'] as $luar)
                                    <div class="pd-setor-luar-baris">
                                        <span>{{ $luar['nama'] }}</span>
                                        <strong>{{ $luar['terkumpul_teks'] }}</strong>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Bilah yang sama dengan kaki kartu Peserta dan Bantu Bayar.
                             Dua bentuk kaki yang berbeda di satu halaman membuat mata
                             mencari aturannya dan tidak menemukan apa pun. --}}
                        <div class="pd-kaki">
                            <div class="pd-kaki-peserta">
                                <p class="pd-penunjuk">
                                    <i class="bi bi-info-circle"></i>
                                    <span>
                                        Angka di kartu ini <strong>tidak mengurangi tagihan</strong>. Uangnya
                                        masih di tangan panitia sampai ia mentransfernya — transfer itulah
                                        yang dicatat di <strong>Catat Uang Masuk</strong> pada tab Uang.
                                    </span>
                                </p>

                                <div class="pd-kaki-tombol">
                                    <button type="button" wire:click="togelRiwayatSetor"
                                        class="dsb-tombol is-lembut">
                                        <i class="bi bi-clock-history"></i>
                                        <span>{{ $bukaRiwayatSetor ? 'Sembunyikan riwayat setoran' : 'Lihat riwayat setoran' }}</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Riwayatnya memakai bentuk yang SAMA dengan baris peserta
                             di kartu ini: petak bernama, bukan anak lentur.

                             Bentuk lamanya cuma kelas utilitas Bootstrap — nominal dan
                             nama di satu baris, keterangan di baris kedua, lalu seluruh
                             sisa lebar kosong sampai tombol hapus di tepi kanan. Pada
                             kartu selebar 1070px itu lebih dari separuh baris yang tidak
                             mengatakan apa-apa, dan daftarnya tidak berbingkai sehingga
                             terbaca sebagai teks yang tercecer di bawah kartu, bukan
                             sebagai bagiannya. --}}
                        @if ($bukaRiwayatSetor)
                            <div class="pd-riwayat-setor">
                                <div class="pd-riwayat-kepala">
                                    <span class="pd-riwayat-judul">
                                        <i class="bi bi-clock-history"></i> Riwayat setoran
                                    </span>

                                    {{-- Jumlah catatan dan totalnya, di sisi kanan kepala
                                         yang kalau tidak jadi ruang kosong. Totalnya angka
                                         yang SUDAH ada di kartu ini (terkumpul panitia) —
                                         bukan hitungan kedua yang bisa berbeda sendiri. --}}
                                    <span class="pd-riwayat-hitung">
                                        {{ count($riwayatSetor) }} catatan
                                        @if ($setoran['terkumpul_teks'] ?? null)
                                            · total <strong>{{ $setoran['terkumpul_teks'] }}</strong>
                                        @endif
                                    </span>
                                </div>

                                @forelse ($riwayatSetor as $satu)
                                    <div class="pd-setor-baris" wire:key="riwayat-setor-{{ $satu['id'] }}">
                                        <span class="pd-setor-ikon"><i class="bi bi-cash-coin"></i></span>

                                        <div class="pd-setor-angka">
                                            <strong>{{ $satu['nominal_teks'] }}</strong>
                                            <span>{{ $satu['nama_peserta'] }}</span>
                                        </div>

                                        {{-- Tanggal, cara, dan catatan jadi tiga butir
                                             terpisah di kolomnya sendiri. Dirangkai dengan
                                             titik tengah dalam satu kalimat, ketiganya
                                             terbaca sebagai satu teks panjang dan yang
                                             dicari (tanggalnya) harus ditemukan dulu. --}}
                                        <div class="pd-setor-meta">
                                            <span>
                                                <i class="bi bi-calendar3"></i>
                                                {{ $satu['tanggal']
                                                    ? \Carbon\Carbon::parse($satu['tanggal'])->locale('id')->translatedFormat('d M Y')
                                                    : 'Tanggal tidak dicatat' }}
                                            </span>

                                            <span>
                                                <i class="bi bi-{{ ($satu['cara'] ?? '') === 'transfer' ? 'bank' : 'wallet2' }}"></i>
                                                {{ $satu['cara'] ? ucfirst($satu['cara']) : 'Cara tidak dicatat' }}
                                            </span>

                                            @if ($satu['catatan'])
                                                <span class="pd-setor-catatan">
                                                    <i class="bi bi-chat-left-text"></i>
                                                    {{ $satu['catatan'] }}
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Boleh dihapus, dan itu berbeda dari pembayaran:
                                             baris ini bukan uang yang masuk ke kas kami,
                                             melainkan catatan pembukuan panitia. Salah ketik
                                             nominal setoran satu anak harus bisa dibetulkan
                                             tanpa menyisakan baris penyeimbang yang tidak
                                             dimengerti siapa pun. --}}
                                        <div class="pd-setor-aksi">
                                            <button type="button" class="dsb-tabel-btn is-bahaya pcek-konfirmasi"
                                                data-action="hapusSetoran" data-arg="{{ $satu['id'] }}"
                                                data-title="Hapus setoran {{ $satu['nominal_teks'] }}?"
                                                data-text="Setoran {{ addslashes($satu['nama_peserta']) }} dihapus dari pembukuan panitia. Tagihan pesanan ini tidak berubah — angka ini memang tidak pernah menguranginya."
                                                data-confirm="Ya, hapus" data-icon="warning"
                                                title="Hapus setoran">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                @empty
                                    {{-- Keadaan kosong yang menyebut jalan keluarnya, bukan
                                         satu baris teks kelabu. Yang membuka riwayat lalu
                                         menemukannya kosong sedang mencari sesuatu; ia perlu
                                         tahu di mana setoran dicatat, bukan cuma bahwa
                                         tidak ada. --}}
                                    <div class="orcha-kosong-peserta">
                                        <i class="bi bi-inbox"></i>
                                        <div>
                                            <strong>Belum ada setoran yang dicatat.</strong>
                                            Setoran dicatat lewat tombol <i class="bi bi-plus-lg"></i>
                                            di baris nama peserta di atas.
                                        </div>
                                    </div>
                                @endforelse
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- ============ BANTU BAYAR (DOKU) ============

                 Kebalikan arah dari "Catat Uang Masuk" tepat di atasnya. Yang
                 itu mencatat uang yang SUDAH masuk lewat transfer manual dan
                 menuntut admin membuka mutasi rekening; yang ini membuka jalan
                 supaya uangnya masuk sendiri lewat gerbang — tidak ada yang
                 perlu dicocokkan siapa pun belakangan.

                 Yang terjadi sebelum ada layar ini: pelanggan bertanya lewat
                 WhatsApp, admin menjawab "mau bayar lewat apa?", lalu
                 menyuruhnya membuka situs dan menekan tombol bayar sendiri.
                 Dua langkah terakhir itu yang paling sering berhenti di
                 tengah — orang yang sudah siap membayar diminta mencari
                 halaman, mengetik kode pesanan, lalu memilih ulang channel
                 yang baru saja ia sebutkan di WhatsApp.

                 Disembunyikan saat sudah lunas atau batal, dan saat DOKU
                 memang belum hidup di server Orcha: tombol yang pasti gagal
                 lebih buruk daripada tombol yang tidak ada. --}}
            @if ($dokuHidup && ! $lunas && ($pendaftaran['status'] ?? '') !== 'batal')
                <div class="dsb-rak dsb-bagian" x-show="tab === 'uang'" x-cloak>
                    <div class="dsb-kartu k-12" id="bg-bantu-bayar">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-qr-code"></i></span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Bantu Bayar</h2>
                                    <span class="dsb-kartu-sub">Buatkan nomor VA atau QRIS-nya, lalu kirim ke pelanggan.</span>
                                </div>
                            </div>

                            @unless ($bukaBantu)
                                <button type="button" wire:click="bukaBantuBayar" class="dsb-tombol is-lembut"
                                    style="--ikon: #0284c7">
                                    <i class="bi bi-credit-card-2-back"></i><span>Buatkan Pembayaran</span>
                                </button>
                            @endunless
                        </div>

                        @if ($bukaBantu)
                            <div class="dsb-kartu-isi">
                                <div class="pd-bantu-bayar">
                                  <div class="pd-bantu-medan">
                                    <div class="dsb-medan">
                                        <label class="dsb-label" for="pd-bantu-jenis">Yang ditagih</label>
                                        <select id="pd-bantu-jenis" wire:model="bantuJenis" class="dsb-isian">
                                            <option value="dp" @selected($bantuJenis === 'dp')>{{ $bbLabelDp }}</option>
                                            <option value="pelunasan" @selected($bantuJenis === 'pelunasan')>{{ $bbLabelLunas }}</option>
                                            {{-- Hanya saat rencana angsurannya memang sudah
                                                 ada: menagih "termin berikutnya" pada pesanan
                                                 yang tidak punya jadwal ditolak Orcha, dan
                                                 penolakannya sampai ke admin sebagai kalimat
                                                 yang tidak menunjuk apa pun. --}}
                                            @if (! empty($angsuran['rencana']))
                                                <option value="angsuran" @selected($bantuJenis === 'angsuran')>{{ $bbLabelAngsuran }}</option>
                                            @endif
                                            {{-- Setoran yang angkanya disebut panitia sendiri.

                                                 Tiga pilihan di atas nominalnya dihitung Orcha,
                                                 dan memang harus begitu. Yang tidak punya tempat
                                                 di antaranya: "dua juta dulu, sisanya minggu
                                                 depan" di luar jadwal angsuran apa pun. Sebelum
                                                 ada pilihan ini, jalan satu-satunya adalah
                                                 transfer manual yang harus dicocokkan sendiri
                                                 dengan mutasi rekening — yaitu pekerjaan yang
                                                 justru hendak dihapus kartu ini.

                                                 Diletakkan paling bawah: ia yang paling jarang,
                                                 dan satu-satunya yang menuntut isian tambahan. --}}
                                            <option value="sebagian" @selected($bantuJenis === 'sebagian')>
                                                Sebagian — angkanya saya sebutkan sendiri
                                            </option>
                                        </select>
                                        <span class="dsb-label-ket">
                                            @if ($bbAdaMasuk)
                                                Sudah ada {{ $bbRp($bbSudah) }} yang masuk, jadi "uang muka" di sini
                                                berarti sisa tagihannya — bukan {{ $bbPersenDp }}% lagi.
                                            @else
                                                Uang muka dipatok {{ $bbPersenDp }}% dari total oleh Orcha, sama
                                                seperti yang dibayar pelanggan sendiri lewat situs. Tidak bisa
                                                diubah di sini.
                                            @endif
                                        </span>
                                    </div>

                                    @if ($bantuJenis === 'sebagian')
                                        {{-- Isian uang, jadi bertitik — sama seperti isian uang
                                             lain di layar ini. "2000000" memaksa admin menghitung
                                             nolnya dengan jari sambil menyebut angkanya lewat
                                             telepon, dan di situlah satu digit paling mudah
                                             hilang. --}}
                                        <div class="dsb-medan">
                                            <label class="dsb-label" for="pd-bantu-nominal">
                                                Berapa yang ditagih
                                            </label>
                                            {{-- .orcha-rupiah, bukan awalan bikinan sendiri:
                                                 ia yang menaruh "Rp" di dalam kotak dan sudah
                                                 menyediakan ruangnya untuk isian dsb-*. --}}
                                            <div class="orcha-rupiah">
                                                <input id="pd-bantu-nominal" type="text" inputmode="numeric"
                                                    wire:model.blur="bantuNominal" value="{{ $bantuNominal }}"
                                                    placeholder="{{ $bbSisa > 0 ? number_format($bbSisa, 0, ',', '.') : '2.000.000' }}"
                                                    class="dsb-isian @error('bantuNominal') is-galat @enderror">
                                            </div>
                                            @error('bantuNominal')
                                                <span class="dsb-galat">{{ $message }}</span>
                                            @enderror
                                            <span class="dsb-label-ket">
                                                Paling banyak sisa tagihannya, {{ $bbRp($bbSisa) }} — lebih dari itu
                                                menjadi kelebihan bayar yang harus dikembalikan atau disimpan jadi
                                                saldo. Kode unik tetap ditambahkan Orcha di atas angka ini.
                                            </span>
                                        </div>
                                    @endif

                                    <div class="dsb-medan">
                                        <label class="dsb-label" for="pd-bantu-metode">Mau bayar lewat apa</label>
                                        <select id="pd-bantu-metode" wire:model="bantuMetode" class="dsb-isian">
                                            {{-- Kosong BUKAN kelalaian: yang menjawab
                                                 "terserah" tetap harus bisa dibuatkan. --}}
                                            <option value="" @selected($bantuMetode === '')>Biar pelanggan yang memilih</option>
                                            @foreach ($metodeDoku as $satu)
                                                <option value="{{ $satu['kode'] }}" @selected($bantuMetode === $satu['kode'])>
                                                    {{ $satu['label'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <span class="dsb-label-ket">Tanyakan dulu ke pelanggan, lalu pilih di sini — halamannya langsung menampilkan yang itu saja.</span>
                                    </div>
                                  </div>

                                  <div class="pd-bantu-kaki">
                                    {{-- Angka yang akan ditagihkan, DI LUAR dropdown.

                                         Di dalam <select> ia bisa terpotong tanpa sisa —
                                         elemen itu tidak membungkus dan tidak memberi
                                         elipsis. Yang terbaca di tangkapan layar pemilik
                                         proyek "Pelunasan — seluruh sisanya Rp", angkanya
                                         hilang. Lebar dropdown-nya sudah dibetulkan, tapi
                                         lebar bukan jaminan; baris inilah jaminannya.

                                         Kode unik disebut di sini juga: yang masuk rekening
                                         nanti BUKAN angka ini persis, dan admin yang
                                         menyebutkan nominalnya lewat WhatsApp perlu tahu itu
                                         sebelum menyebutkannya, bukan sesudah. --}}
                                    @if ($bbNominalTerpilih > 0)
                                        <p class="pd-bantu-tegas">
                                            Yang akan ditagihkan <strong>{{ $bbRp($bbNominalTerpilih) }}</strong>,
                                            ditambah kode unik dari Orcha.
                                        </p>
                                    @elseif ($bantuJenis === 'sebagian')
                                        <p class="pd-bantu-tegas">Isi dulu berapa yang ditagih — angkanya muncul di sini.</p>
                                    @endif

                                    <div class="pd-bantu-tombol">
                                        <button type="button" wire:click="buatkanTagihan"
                                            wire:target="buatkanTagihan" wire:loading.attr="disabled"
                                            class="dsb-tombol is-utama">
                                            <span wire:loading.remove wire:target="buatkanTagihan" class="orcha-ikon-teks">
                                                <i class="bi bi-magic"></i> Buatkan Tagihan
                                            </span>
                                            <span wire:loading wire:target="buatkanTagihan" class="orcha-ikon-teks">
                                                <span class="dsb-putar is-kecil" aria-hidden="true"></span> Menghubungi DOKU…
                                            </span>
                                        </button>
                                        {{-- Jalan kedua untuk tagihan yang SAMA.

                                             Panitia yang membayar dari ponselnya
                                             memakai tautan di atas; bendahara yang
                                             harus mengajukan pencairan butuh lembar
                                             bertanda tangan lebih dulu. Keduanya
                                             menagih angka yang sama — jenis dan
                                             nominal yang sedang dipilih di atas ikut
                                             ke suratnya, jadi tidak ada kemungkinan
                                             dua angka beredar untuk satu kesepakatan.

                                             Tautan biasa, bukan wire:click: berkasnya
                                             diunduh, dan Livewire tidak mengunduh. --}}
                                        <a class="dsb-tombol is-lembut" style="--ikon: #b45309"
                                            href="{{ route('admin.orcha.pendaftaran.tagihan', [
                                                $pendaftaranId,
                                                'jenis' => $bantuJenis,
                                                'nominal' => $bantuJenis === 'sebagian'
                                                    ? (int) preg_replace('/\D/', '', $bantuNominal)
                                                    : null,
                                            ]) }}">
                                            {{-- Bentuk pendek di bawah 576px: berbagi baris dengan
                                                 "Tutup", slotnya cuma 119px di 390 dan 85px di 320,
                                                 sementara labelnya butuh 138px. Pola yang sama
                                                 dipakai bilah perbuatan di kepala halaman. --}}
                                            <i class="bi bi-file-earmark-text"></i>
                                            <span class="pd-teks-panjang">Surat tagihan (PDF)</span>
                                            <span class="pd-teks-pendek">PDF</span>
                                        </a>

                                        <button type="button" wire:click="tutupBantuBayar" class="dsb-tombol is-lembut">
                                            <i class="bi bi-x-lg"></i><span>Tutup</span>
                                        </button>
                                    </div>
                                  </div>
                                </div>

                                @if ($tagihanDoku !== [])
                                    @php
                                        $mati = ! empty($tagihanDoku['kedaluwarsa_pada'])
                                            ? \Carbon\Carbon::parse($tagihanDoku['kedaluwarsa_pada'])->locale('id')
                                            : null;
                                    @endphp

                                    <div class="pd-tagihan">
                                        {{-- Kepala panel berisi di KEDUA ujungnya: keadaannya
                                             di kiri, tenggatnya di kanan. Dulu empat lencana
                                             berjajar di kiri dan separuh barisnya kosong. --}}
                                        <div class="pd-tagihan-atas">
                                            {{-- Lencananya menyebut ASAL tagihannya, bukan cuma
                                                 bahwa ia siap.

                                                 Panel yang sama persis berarti dua hal yang
                                                 berbeda. "Tautan siap dikirim" pada tagihan yang
                                                 sudah dibuat setengah jam lalu — dan mungkin sudah
                                                 terkirim — membuat admin mengirimkannya sekali
                                                 lagi ke orang yang sama, lalu orang itu bertanya
                                                 mana yang benar. --}}
                                            @if ($tagihanDokuTersimpan)
                                                <span class="dsb-lencana is-kuning">
                                                    <i class="bi bi-clock-history"></i>Tagihan yang sudah dibuat
                                                </span>
                                            @else
                                                <span class="dsb-lencana is-hijau">
                                                    <i class="bi bi-check-circle-fill"></i>Tautan siap dikirim
                                                </span>
                                            @endif
                                            @if ($mati)
                                                <span class="dsb-lencana is-kuning pd-tagihan-tenggat">
                                                    <i class="bi bi-hourglass-split"></i>Berlaku sampai {{ $mati->translatedFormat('H:i') }}
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Fakta tagihannya jadi PETAK berlabel, bukan deretan
                                             lencana ditambah satu kalimat.

                                             Nominalnya diterangkan, tidak cuma disebut: kode unik
                                             membuat angka yang ditagih tidak bulat, dan admin yang
                                             membacakannya lewat telepon perlu tahu 1256-nya dari
                                             mana — kalau tidak, yang ia lakukan adalah
                                             membulatkannya, dan transfer yang dibulatkan tidak
                                             dikenali sendiri oleh sistem. --}}
                                        <div class="pd-tagihan-rak">
                                            <div class="petak is-utama">
                                                <span class="lbl">Yang ditransfer</span>
                                                <strong class="nilai">{{ $tagihanDoku['nominal_teks'] ?? '—' }}</strong>
                                                <span class="ket">angka ini persis</span>
                                            </div>

                                            @if (! empty($tagihanDoku['kode_unik']))
                                                <div class="petak">
                                                    <span class="lbl">Asalnya</span>
                                                    <strong class="nilai">
                                                        {{ 'Rp '.number_format((int) ($tagihanDoku['nominal_pokok'] ?? 0), 0, ',', '.') }}
                                                        + {{ $tagihanDoku['kode_unik'] }}
                                                    </strong>
                                                    <span class="ket">tagihan + kode unik</span>
                                                </div>
                                            @endif

                                            @if (! empty($tagihanDoku['metode_label']))
                                                <div class="petak">
                                                    <span class="lbl">Lewat</span>
                                                    <strong class="nilai">{{ $tagihanDoku['metode_label'] }}</strong>
                                                    <span class="ket">halamannya langsung ke sini</span>
                                                </div>
                                            @endif
                                        </div>

                                        {{-- "Lihat Halamannya" duduk DI DALAM kotak tautannya.

                                             Tautannya cuma mengisi separuh kotak; tombol yang
                                             menuju alamat yang sama persis itulah isi yang paling
                                             pantas menempati sisanya. Deret tombol di bawah pun
                                             berkurang satu, jadi dua yang tersisa mengisi
                                             barisnya tanpa sisa. --}}
                                        <div class="pd-tagihan-tautan">
                                            <code>{{ $tagihanDoku['url'] ?? '' }}</code>
                                            <a href="{{ $tagihanDoku['url'] ?? '#' }}" target="_blank" rel="noopener"
                                                class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                                title="Buka halaman bayarnya sendiri untuk memastikan channel-nya sudah benar">
                                                <i class="bi bi-box-arrow-up-right"></i><span>Lihat Halamannya</span>
                                            </a>
                                        </div>

                                        <div class="pd-tagihan-tombol">
                                            <button type="button" class="dsb-tombol is-lembut"
                                                data-wa-pesan="{{ $this->pesanWaTagihan() }}"
                                                title="Salin pesannya lengkap dengan tautan, nominal, dan batas waktunya">
                                                <i class="bi bi-clipboard"></i><span>Salin Pesan</span>
                                            </button>

                                            @if ($this->tautanWaTagihan())
                                                <a href="{{ $this->tautanWaTagihan() }}" target="_blank" rel="noopener"
                                                    class="dsb-tombol pd-tombol-wa">
                                                    <i class="bi bi-whatsapp"></i><span>Kirim ke Pelanggan</span>
                                                </a>
                                            @endif
                                        </div>

                                        {{-- Kalimat yang mencegah tagihan KEDUA.

                                             Syarat pakai-ulang di Orcha adalah jenis, nominal,
                                             dan channel yang sama. Borang di atas sudah disetel
                                             ke tagihan ini supaya tombolnya memulangkan tautan
                                             yang sama — tapi admin yang mengubah salah satu
                                             pilihannya lalu menekan tombol itu melahirkan tautan
                                             kedua yang juga bisa dibayar. Yang menahannya bukan
                                             tombol yang dimatikan, melainkan admin yang tahu
                                             tautannya sudah ada. --}}
                                        @if ($tagihanDokuTersimpan)
                                            <p class="pd-tagihan-ket">
                                                Ini tagihan yang sudah dibuat sebelumnya dan masih berlaku —
                                                bukan tagihan baru. Kalau tautannya sudah dikirim, tidak perlu
                                                dibuatkan lagi: tagihan kedua sama-sama bisa dibayar, dan yang
                                                membayar dua kali harus dikembalikan uangnya.
                                            </p>
                                        @endif

                                        <div class="pd-tagihan-nota">
                                            <i class="bi bi-info-circle-fill"></i>
                                            <p>
                                                Jangan dibulatkan — angka kode uniknya yang membuat transfer ini
                                                dikenali sendiri oleh sistem. Uangnya pun tercatat sendiri begitu
                                                pelanggan membayar, tidak perlu dicatat lagi lewat
                                                <em>Catat Uang Masuk</em>.
                                            </p>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="dsb-rak dsb-bagian" x-show="tab === 'uang'" x-cloak>
                <div class="dsb-kartu k-12" id="bg-pembayaran">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-cash-stack"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Uang Masuk</h2>
                                <span class="dsb-kartu-sub">Tiap transfer yang sudah tercatat</span>
                            </span>
                        </div>
                        <a href="{{ route('admin.orcha.pembayaran', ['cari' => $pendaftaran['kode']]) }}"
                            class="dsb-tombol is-lembut" style="--ikon: #0284c7"
                            title="Halaman pembayaran, sudah tersaring ke pemesanan ini">
                            <i class="bi bi-list-check"></i><span>Buka daftarnya</span>
                        </a>
                    </div>
                    <div class="dsb-kartu-isi is-tegak">

                    @php
                        /*
                         | Total kode unik seluruh pemesanan ini.
                         |
                         | Kode unik TIDAK mengurangi tagihan — ia penanda, bukan
                         | cicilan. Tetapi uangnya nyata masuk ke rekening, dan
                         | selisih antara "uang diterima" dan "masuk ke tagihan"
                         | itulah yang bikin admin ragu saat mencocokkan dengan
                         | dashboard DOKU. Dijumlahkan sekali di sini supaya
                         | selisihnya punya angka, bukan jadi teka-teki.
                         */
                        $totalKodeUnik = collect($pembayaran)
                            ->sum(fn ($b) => (int) ($b['rincian']['kode_unik'] ?? 0));
                        $totalDiterima = collect($pembayaran)
                            ->where('status', 'diterima')
                            ->sum(fn ($b) => (int) ($b['rincian']['total'] ?? $b['nominal']));
                    @endphp

                    @forelse ($pembayaran as $bayar)
                        @php
                            $lewatGerbang = ($bayar['kanal'] ?? 'transfer') === 'doku';
                            // Dibayar dari titipan pelanggan: tidak ada uang yang
                            // berpindah rekening hari itu, jadi tidak ada mutasi yang
                            // bisa dicocokkan dan tidak ada bukti yang bisa dilampirkan.
                            $dariTitipan = ($bayar['kanal'] ?? '') === 'saldo';
                            // Dibaca di dua tempat sekarang — baris keterangan
                            // (nomor tagihan) dan rak pecahan — jadi diambil sekali
                            // di sini, bukan di dalam @if seperti dulu.
                            $rincian = $bayar['rincian'] ?? null;
                        @endphp

                        {{-- Satu pembayaran = satu PETAK, bukan tumpukan baris lepas.

                             Bentuk lamanya enam baris beruntun yang masing-masing
                             bergaya sendiri — angka besar, keping jingga, tulisan ungu
                             berikon, rumus berkeping dua warna, kode mono, lalu kutipan
                             abu — dipisah dari pembayaran berikutnya cuma oleh satu
                             garis. Yang terbaca bukan "satu pembayaran" melainkan enam
                             hal yang kebetulan bertumpuk, dan semuanya merapat ke kiri
                             sementara lebih dari separuh lebar kartunya kosong. --}}
                        {{-- Tidak ada kolom gambar di kiri, jadi tiap baris MULAI DI
                             TEMPAT YANG SAMA.

                             Dulu kolom itu ada, tetapi hanya untuk transfer manual —
                             pembayaran gerbang dan titipan saldo tidak menempatinya,
                             dan sengaja: kotak apa pun di sana terbaca sebagai tempat
                             gambar, lalu admin mencari berkas yang memang tidak akan
                             pernah ada. Akibatnya terukur di tangkapan layar: tiga
                             nominal berjajar ke bawah pada tiga tepi kiri yang
                             berbeda, selisih 80px, pada kartu yang justru sedang
                             dirapikan.

                             Buktinya tidak hilang, ia pindah ke deret penanda sebagai
                             keping — lihat di bawah. Yang hilang cuma pratinjau 80px
                             yang memang tidak pernah terbaca tanpa diperbesar. --}}
                        <div class="orcha-bayar-baris">
                                {{-- Nominal yang MASUK TAGIHAN, dan itu yang paling besar
                                     di baris ini. Untuk pembayaran gerbang ia berbeda
                                     dari uang yang diterima — pecahannya menyusul di
                                     bawah, tetapi yang pertama ditangkap mata harus
                                     angka yang menggerakkan sisa tagihan. --}}
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <span class="orcha-nominal-utama">{{ $bayar['nominal_formatted'] }}</span>
                                    <span class="badge orcha-lencana-bayar-{{ $bayar['status'] }} pd-lencana-bayar">
                                        {{ $bayar['status_label'] }}
                                    </span>
                                </div>

                                {{-- SATU deret keterangan, bukan tiga baris sendiri-sendiri.

                                     Jenisnya tetap keping berwarna dan tanggalnya tetap
                                     redup: jenis yang menentukan arti baris ini — uang
                                     muka, angsuran, dan pelunasan menggerakkan status
                                     pesanan dengan cara berbeda — sedangkan tanggalnya
                                     cuma keterangan.

                                     Jenis, tanggal, metode, dan nomor tagihan semuanya
                                     penanda — bukan angka — jadi tempatnya sama dan
                                     bacanya sekali lirik. Dulu ketiganya baris terpisah
                                     yang masing-masing berhenti di sepertiga lebar
                                     kartu, jadi tiga lubang bertumpuk di kanannya. --}}
                                <div class="orcha-bayar-meta">
                                    <span class="jenis jenis-{{ $bayar['jenis'] }}">{{ $bayar['jenis_label'] }}</span>
                                    <span class="tgl">
                                        {{ $bayar['tanggal_transfer'] ? \Carbon\Carbon::parse($bayar['tanggal_transfer'])->locale('id')->translatedFormat('d M Y') : '—' }}
                                    </span>
                                {{-- Untuk pembayaran gerbang, yang berguna bukan
                                     "a.n. siapa" — nama itu nama pemesannya sendiri —
                                     melainkan pecahan angkanya. --}}
                                @if ($lewatGerbang)
                                    {{-- Metodenya naik ke sini, menggantikan kolom
                                         gambar yang sudah tidak ada. --}}
                                    {{-- Metodenya berwarna merek, bukan abu.

                                         Ia satu-satunya keterangan yang menggantikan
                                         kolom gambar yang sudah dihapus — kalau ikut
                                         redup seperti sisanya, kolom itu terbaca
                                         kosong begitu saja. --}}
                                    <span class="orcha-metode-bayar">
                                        <i class="bi bi-lightning-charge-fill"></i>
                                        {{ $bayar['bank_pengirim'] }}
                                    </span>

                                    @if ($rincian)
                                        <span class="orcha-nomor-tagihan">
                                            <i class="bi bi-receipt-cutoff"></i> {{ $rincian['invoice'] }}
                                        </span>
                                    @endif

                                @elseif ($dariTitipan)
                                    {{-- Ikonnya dompet, bukan bank, dan tidak ada
                                         "a.n." di belakangnya.

                                         Baris ini bukan transfer: uangnya sudah lama di
                                         kas kami, dari pesanan yang disebut di catatan
                                         admin di bawah. Ikon bank membuat admin membuka
                                         mutasi rekening mencari uang masuk yang memang
                                         tidak akan pernah ada di sana. --}}
                                    <span class="orcha-metode-bayar">
                                        <i class="bi bi-wallet2"></i>
                                        Titipan saldo
                                    </span>
                                @else
                                    {{-- Jalur manual: banknya adalah METODE-nya, jadi
                                         diberi bobot yang sama dengan metode gerbang.
                                         Nama pengirim tetap redup — ia yang dicocokkan
                                         saat ragu, bukan yang dipindai sekilas. --}}
                                    <span class="orcha-metode-bayar bank">
                                        <i class="bi bi-bank"></i>
                                        {{ $bayar['bank_pengirim'] }}
                                        <span class="atas-nama">a.n. {{ $bayar['atas_nama_pengirim'] }}</span>
                                    </span>

                                    {{-- Bukti transfer: keping, bukan kolom.

                                         Hanya cabang ini yang punya bukti. Gerbang dan
                                         titipan tidak kehilangan apa pun — di gerbang
                                         angkanya dicocokkan lewat nomor tagihan, di
                                         titipan tidak ada uang yang berpindah rekening
                                         hari itu — jadi keduanya tidak menyebut bukti
                                         sama sekali, bukan menyebutnya "tidak ada". --}}
                                    @if ($bayar['bukti'])
                                        {{-- Dibuka menumpang di halaman ini, bukan di tab
                                             baru: admin yang sedang mencocokkan
                                             pembayaran tidak perlu kehilangan posisi
                                             gulungnya. --}}
                                        <span class="orcha-bukti-keping">
                                            <img src="{{ $tautanBukti($bayar['bukti']) }}" alt="Bukti transfer"
                                                data-bukti="{{ $tautanBukti($bayar['bukti']) }}"
                                                data-bukti-keterangan="{{ $bayar['nominal_formatted'] }} · {{ $bayar['jenis_label'] }} · {{ $bayar['bank_pengirim'] }} a.n. {{ $bayar['atas_nama_pengirim'] }}">
                                            Lihat bukti
                                        </span>
                                    @else
                                        {{-- Disebutkan apa adanya: di sini memang ADA yang
                                             hilang, dan admin yang mencocokkan mutasi
                                             perlu tahu ia tidak akan menemukannya. --}}
                                        <span class="orcha-bukti-keping is-kosong">
                                            <i class="bi bi-image"></i>
                                            <span>Tanpa bukti</span>
                                        </span>
                                    @endif
                                @endif
                                </div>

                                {{-- Pecahan nominal jadi TIGA PETAK yang mengisi lebar.

                                     Dulu satu rumus sebaris, "Dibayar Rp 203.304 =
                                     Rp 202.500 + kode unik 804" — terbaca sebagai
                                     kalimat, persis yang tidak diinginkan, dan
                                     berhenti di separuh lebar kartu. Sebagai petak
                                     berlabel, ketiganya punya pertanyaannya sendiri:
                                     berapa yang masuk rekening, berapa yang mengurangi
                                     tagihan, berapa yang cuma penanda.

                                     Warnanya tetap per peran — itu yang mencegah kode
                                     unik terbaca sebagai uang yang mengurangi tagihan.

                                     Labelnya "Dibayar", bukan "Diterima": lencana
                                     status di kanan atas sudah berbunyi DITERIMA dan
                                     artinya lain sama sekali — yang satu keadaan
                                     catatannya, yang satu uang yang masuk. --}}
                                @if ($lewatGerbang && $rincian)
                                    <div class="orcha-pecah-rak">
                                        <div class="petak">
                                            <span class="lbl">Dibayar</span>
                                            <strong class="nilai">Rp {{ number_format($rincian['total'], 0, ',', '.') }}</strong>
                                            <span class="ket">masuk rekening</span>
                                        </div>
                                        <div class="petak is-pokok">
                                            <span class="lbl">Masuk tagihan</span>
                                            <strong class="nilai">Rp {{ number_format($rincian['pokok'], 0, ',', '.') }}</strong>
                                            <span class="ket">mengurangi sisa</span>
                                        </div>
                                        <div class="petak is-unik">
                                            <span class="lbl">Kode unik</span>
                                            <strong class="nilai">Rp {{ number_format($rincian['kode_unik'], 0, ',', '.') }}</strong>
                                            <span class="ket">penanda, bukan cicilan</span>
                                        </div>
                                    </div>
                                @endif

                                {{-- Catatan admin diredam menjadi baris terakhir yang
                                     paling ringan. Ia keterangan, bukan angka — dan
                                     baris yang seberat angkanya membuat mata berhenti
                                     di tempat yang salah. --}}
                                @if ($bayar['catatan_admin'])
                                    <div class="orcha-catatan-baris">
                                        <span class="lbl">Catatan admin</span>
                                        {{ $bayar['catatan_admin'] }}
                                    </div>
                                @endif
                        </div>
                    @empty
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-cash-coin"></i></span>
                            <p class="dsb-kosong-judul">Belum ada uang yang masuk</p>
                            <p class="dsb-kosong-ket">
                                Begitu transfer tercatat — dari pelanggan sendiri maupun yang
                                Anda catat lewat <em>Catat Uang Masuk</em> — barisnya muncul di sini.
                            </p>
                        </div>
                    @endforelse

                    {{-- Kaki kartu: penutup hitungan, ditambat ke DASAR kartu.

                         Dua gunanya sekaligus. Yang pertama menutup pertanyaan
                         "jadi totalnya berapa" tanpa menyuruh admin menjumlah
                         sendiri baris-baris di atasnya. Yang kedua mengisi kaki
                         kartu yang — karena kartu di sebelahnya lebih panjang —
                         kalau dibiarkan jadi petak putih sepertiga kartu.

                         Kode unik disebut hanya bila memang ada. Inilah selisih
                         antara uang yang masuk rekening dan angka yang mengurangi
                         tagihan; tanpa baris ini, admin yang mencocokkan dengan
                         dasbor DOKU menemukan selisih beberapa ribu dan tidak
                         punya cara tahu itu wajar. --}}
                    @if ($pembayaran !== [])
                        <div class="pd-kaki-bayar">
                            <div class="baris">
                                <span>Sudah diterima</span>
                                <strong>Rp {{ number_format($totalDiterima, 0, ',', '.') }}</strong>
                            </div>
                            @if ($totalKodeUnik > 0)
                                <div class="baris is-redup">
                                    <span>Di antaranya kode unik <em>(penanda, bukan cicilan)</em></span>
                                    <span>Rp {{ number_format($totalKodeUnik, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            <div class="baris {{ ($tagihan['lunas'] ?? false) ? 'is-lunas' : 'is-kurang' }}">
                                <span>{{ ($tagihan['lunas'] ?? false) ? 'Tidak ada sisa' : 'Masih ditunggu' }}</span>
                                <strong>{{ ($tagihan['lunas'] ?? false) ? 'Lunas' : ($tagihan['sisa_teks'] ?? '—') }}</strong>
                            </div>
                        </div>
                    @endif
                    </div>
                </div>
            </div>

            {{-- ============ ANGSURAN ============

                 BERAPA KALI DITENTUKAN SISTEM. Layar ini menampilkan yang
                 diizinkan berikut nominalnya, dan admin memilih dari situ —
                 tidak pernah mengetik angkanya sendiri.

                 Nominalnya ikut ditampilkan untuk tiap pilihan, bukan hanya
                 jumlah terminnya. Admin yang menjelaskan lewat WhatsApp butuh
                 angka itu di layarnya; "boleh 3x" tanpa nominal adalah janji
                 yang tidak bisa dinilai orang yang sedang menghitung
                 kemampuannya. --}}
            {{-- Kartu ini TIDAK ditampilkan untuk pesanan yang sudah lunas.

                 Tidak ada sisa tagihan yang bisa diangsur, jadi tidak ada
                 keputusan yang menunggu admin — dan kartu yang isinya hanya
                 penolakan menyuruh orang membaca sesuatu yang tidak
                 berkonsekuensi apa pun.

                 Pengecualiannya: pesanan yang lunas LEWAT angsuran. Di sana
                 jadwalnya adalah riwayat, dan riwayat yang hilang begitu lunas
                 justru yang dicari saat ada yang dipersoalkan. --}}
            @if (empty($angsuran['lunas']) || ! empty($angsuran['rencana']))
            @php
                // Dihitung dari terminnya sendiri, bukan dari status
                // pesanan: yang ditanyakan kartu ini "jadwalnya sudah
                // tuntas belum", dan itu dijawab baris-barisnya.
                $terminRencana = $angsuran['rencana']['termin'] ?? [];
                $rencanaSelesai = $terminRencana !== []
                    && collect($terminRencana)->every(fn ($t) => $t['status'] === 'lunas');
                $adaTelat = collect($terminRencana)->contains(fn ($t) => $t['status'] === 'telat');

                // Dirakit di sini, bukan disusun dari potongan di dalam
                // markup: "{{ n }}×" pada baris terpisah dari katanya
                // menghasilkan baris baru di tengah label, dan yang
                // membaca sumbernya tidak melihat kalimat utuhnya.
                $labelRencana = ($angsuran['rencana']['jumlah_termin'] ?? 0).'× '
                    .($rencanaSelesai ? 'selesai' : ($adaTelat ? 'ada yang telat' : 'berjalan'));

                /*
                 | Kartu penuh hanya bila memang ada isinya.
                 |
                 | Selama belum ada jadwal dan formulirnya belum dibuka, seluruh isi
                 | kartu ini satu kalimat. Kartu selebar layar untuk satu kalimat
                 | meninggalkan petak putih sebesar dirinya sendiri — dan petak itu
                 | terbaca seperti ada yang gagal dimuat, bukan seperti "memang
                 | belum ada apa-apa di sini".
                 */
                $angsuranPita = empty($angsuran['rencana']) && ! $formulirAngsuran;
                $bolehAngsur = (bool) ($angsuran['boleh_diangsur'] ?? false);
            @endphp

            {{-- x-show="tab === 'uang'", sama dengan ragam kartu penuhnya di bawah.

                 Tanpa itu pita ini tergambar di KETIGA tab: ia muncul di bawah
                 kartu Peserta dan di bawah kartu Pemesan, menyela dua layar yang
                 tidak ada hubungannya dengan cicilan. Ketahuan dari tangkapan
                 layar pemilik proyek pada tab Peserta — di situ ia terbaca
                 seperti kartu yang gagal dimuat, karena tidak ada apa pun di
                 sekitarnya yang menjelaskan kenapa soal cicilan muncul di
                 daftar nama. Ragam kartu penuhnya sudah benar sejak awal;
                 hanya ragam pitanya yang terlewat. --}}
            @if ($angsuranPita)
                <div class="dsb-rak dsb-bagian" x-show="tab === 'uang'" x-cloak>
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-isi pd-pita">
                            {{-- Ikon dan teksnya satu benda, supaya hanya TOMBOLNYA yang
                                 boleh turun baris. Sebelumnya ketiganya anak langsung
                                 pita ber-flex-wrap, dan di 390px ikonnya turun sendiri ke
                                 barisnya — bulatan berwarna menggantung di atas kalimat,
                                 tanpa apa pun di sebelahnya. --}}
                            <div class="pd-pita-utama">
                                <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-calendar2-week"></i></span>

                                <div class="pd-pita-teks">
                                    <strong>Bayar bertahap (angsuran)</strong>
                                    @if ($bolehAngsur)
                                        <span>
                                            Pesanan ini boleh dicicil sampai
                                            <b>{{ $angsuran['maks_termin'] }} kali</b>. Berikan hanya bila
                                            pelanggan memang memintanya.
                                        </span>
                                    @else
                                        {{-- Alasannya disebut, bukan sekadar "tidak boleh": admin yang
                                             harus menjelaskan ke pelanggan butuh kalimatnya. --}}
                                        <span>{{ $angsuran['alasan'] ?? 'Pesanan ini belum bisa dicicil.' }}</span>
                                    @endif
                                </div>
                            </div>

                            @if ($bolehAngsur)
                                <button type="button" class="dsb-tombol is-utama"
                                    wire:click="bukaFormulirAngsuran">
                                    <i class="bi bi-plus-lg"></i><span>Buat jadwal cicilan</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @else

            <div class="dsb-rak dsb-bagian" x-show="tab === 'uang'" x-cloak>
                <div class="dsb-kartu k-12" id="bg-angsuran">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-calendar2-week"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Bayar Bertahap (Angsuran)</h2>
                                <span class="dsb-kartu-sub">Jadwal cicilan untuk pemesanan ini — berapa kali dan kapan batasnya</span>
                            </span>
                        </div>
                        @if (! empty($angsuran['rencana']))
                            <span class="dsb-lencana {{ $adaTelat ? 'is-merah' : 'is-hijau' }}">{{ $labelRencana }}</span>
                        @endif
                    </div>
                    <div class="dsb-kartu-isi">

                    @if (! empty($angsuran['rencana']))
                        @php $rencana = $angsuran['rencana']; @endphp

                        <ul class="orcha-termin">
                            @foreach ($rencana['termin'] as $termin)
                                <li class="baris {{ $termin['status'] }}">
                                    <span class="urut">{{ $termin['urutan'] }}</span>

                                    <div class="isi">
                                        <div class="fw-semibold">
                                            {{ $termin['urutan'] === 1 ? 'Uang muka' : 'Angsuran ke-' . ($termin['urutan'] - 1) }}
                                        </div>
                                        <div class="text-muted" style="font-size:.76rem">
                                            Jatuh tempo
                                            {{ \Carbon\Carbon::parse($termin['jatuh_tempo'])->locale('id')->translatedFormat('j F Y') }}
                                            @if ($termin['kurang'] > 0 && $termin['kurang'] < $termin['nominal'])
                                                · kurang Rp {{ number_format($termin['kurang'], 0, ',', '.') }}
                                            @endif
                                        </div>
                                    </div>

                                    <div class="text-end">
                                        <div class="fw-bold">{{ $termin['nominal_teks'] }}</div>
                                        <span class="tanda">
                                            {{ ['lunas' => 'Lunas', 'telat' => 'Telat', 'menunggu' => 'Menunggu'][$termin['status']] }}
                                        </span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        @if ($rencana['catatan'])
                            <div class="orcha-cek-catatan mt-3">{{ $rencana['catatan'] }}</div>
                        @endif

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                            <span class="text-muted" style="font-size:.76rem">
                                Dibuat {{ $rencana['dibuat_oleh'] ?: 'admin' }}
                                @if ($rencana['dibuat_pada'])
                                    · {{ \Carbon\Carbon::parse($rencana['dibuat_pada'])->locale('id')->translatedFormat('j M Y') }}
                                @endif
                            </span>

                            {{-- Tidak ada yang bisa dibatalkan dari jadwal yang sudah
                                 tuntas, dan menawarkannya bukan sekadar tidak berguna
                                 — merusak. Yang tersisa dari rencana selesai cuma
                                 catatannya: bukti bahwa pelanggan diberi keringanan,
                                 jadwalnya apa, dan ia menyelesaikannya. Itu persis
                                 yang dicari saat belakangan ada yang dipersoalkan.

                                 Endpoint-nya juga menolak, bukan cuma tombolnya yang
                                 disembunyikan — layar boleh dilewati. --}}
                            @if ($rencanaSelesai)
                                <span class="orcha-rencana-tuntas">
                                    <i class="bi bi-check-circle-fill"></i>
                                    Seluruh termin lunas — jadwalnya disimpan sebagai riwayat
                                </span>
                            @else
                                {{-- Membatalkan rencana TIDAK mengubah tagihannya, dan itu
                                     disebut di dialognya — admin yang mengira ia sedang
                                     menghapus utang pelanggan akan ragu menekannya. --}}
                                <button type="button" class="orcha-btn orcha-btn-bahaya pcek-konfirmasi"
                                    data-action="batalkanAngsuran"
                                    data-title="Batalkan rencana angsuran?"
                                    data-text="Jadwalnya dihapus, tetapi tagihannya tidak berubah — uang yang sudah masuk tetap masuk, dan sisanya kembali jatuh tempo H-{{ $aturanBayar['pelunasan_hari_sebelum'] ?? 5 }} sebelum berangkat."
                                    data-confirm="Ya, batalkan">
                                    <i class="bi bi-x-circle"></i> Batalkan rencana
                                </button>
                            @endif
                        </div>

                    @else
                        {{-- Angka yang sedang DIBAGI, disebut lebih dulu.

                             Admin yang memilih "3×" sedang membagi sebuah angka, dan
                             angka itu harus ada di layar yang sama — bukan diingat
                             dari kartu lain yang sudah tergulung ke atas. --}}
                        <div class="orcha-angsuran-konteks">
                            <span class="lbl">Yang dibagi</span>
                            <span class="nil">{{ $angsuran['total_teks'] }}</span>
                            <span class="ket">seluruh tagihan pesanan ini</span>

                            {{-- Batasnya disebut di pita yang sama dengan angkanya.

                                 Pertanyaan kedua admin — sesudah "berapa totalnya" —
                                 selalu "boleh dipecah berapa kali", dan jawabannya
                                 sebelum ini hanya bisa disimpulkan dengan menghitung
                                 sendiri berapa kartu pilihan yang muncul di bawah. --}}
                            @if (($angsuran['maks_termin'] ?? 0) >= 2)
                                <span class="batas">
                                    <i class="bi bi-calendar-check"></i>
                                    Boleh dicicil sampai {{ $angsuran['maks_termin'] }}×
                                </span>
                            @endif
                        </div>

                        {{-- Arti "jatuh tempo" dijelaskan sekali di sini, bukan
                             diulang di tiap baris.

                             Yang ditanyakan admin bukan tanggalnya melainkan sifatnya:
                             apakah itu hari pelanggan harus membayar, atau batas
                             akhirnya. Perbedaannya nyata — yang mengira itu tanggal
                             pasti akan menelepon pelanggan yang sebenarnya belum
                             terlambat. --}}
                        <p class="orcha-angsuran-arahan">
                            Pilih berapa kali pelanggan akan membayar. Termin pertama selalu
                            sebesar uang muka — kursinya baru ditahan setelah itu masuk.
                            Tanggal di bawah adalah <strong>batas akhir tiap termin</strong>;
                            pelanggan boleh membayar lebih awal, dan termin terakhir selalu
                            jatuh tepat di batas pelunasan.
                        </p>

                        <div class="orcha-pilih-termin">
                            @foreach ($angsuran['pilihan'] as $opsi)
                                @php $terpilih = $terminDipilih === $opsi['jumlah_termin']; @endphp

                                <label class="opsi {{ $terpilih ? 'aktif' : '' }}">
                                    <input type="radio" wire:model.live="terminDipilih"
                                        value="{{ $opsi['jumlah_termin'] }}" class="d-none">

                                    <div class="kepala">
                                        <div>
                                            <span class="judul">{{ $opsi['jumlah_termin'] }}× pembayaran</span>
                                            {{-- Diterjemahkan jadi kalimat, karena "3×" saja
                                                 tidak memberi tahu apa isinya. --}}
                                            <span class="sub">
                                                uang muka + {{ $opsi['jumlah_termin'] - 1 }} angsuran
                                            </span>
                                        </div>

                                        <span class="tandanya">
                                            <i class="bi {{ $terpilih ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>
                                        </span>
                                    </div>

                                    <ul class="rinci">
                                        @foreach ($opsi['termin'] as $t)
                                            <li>
                                                <span class="urut">{{ $t['urutan'] }}</span>
                                                <span class="apa">{{ $t['label'] }}</span>
                                                {{-- Tanggalnya DIBERI LABEL, tidak berdiri
                                                     telanjang.

                                                     "26 Sep 2026" sendirian tidak menjawab
                                                     pertanyaan pertama yang muncul: itu
                                                     tanggal apa — hari bayarnya, atau batas
                                                     akhirnya? Admin yang menebak salah akan
                                                     menjanjikan hal yang salah pula ke
                                                     pelanggan.

                                                     Kata yang dipakai "jatuh tempo", sama
                                                     dengan jadwal berjalan, halaman
                                                     pembayaran pelanggan, dan surat
                                                     pengingatnya. Dua istilah untuk satu hal
                                                     lebih membingungkan daripada satu
                                                     istilah yang perlu dipelajari sekali. --}}
                                                <span class="kapan">
                                                    <span class="lbl">Jatuh tempo</span>
                                                    {{ \Carbon\Carbon::parse($t['jatuh_tempo'])->locale('id')->translatedFormat('j M Y') }}
                                                </span>
                                                <span class="berapa">{{ $t['nominal_teks'] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </label>
                            @endforeach
                        </div>

                        {{-- Akibat yang akan terjadi, disebut SEBELUM tombolnya ditekan.

                             Admin awam tidak tahu apa yang berubah bagi pelanggan setelah
                             ia menekan Terbitkan — dan yang tidak tahu cenderung tidak
                             menekan sama sekali, lalu mengurus angsurannya lewat
                             percakapan seperti sebelum fitur ini ada. --}}
                        <div class="orcha-angsuran-akibat">
                            <i class="bi bi-info-circle"></i>
                            <div>
                                Setelah diterbitkan, pelanggan melihat jadwal ini di halaman
                                pembayaran dan membayar tiap termin sendiri. Ia diingatkan lewat
                                email <strong>{{ $angsuran['ingatkan_hari_sebelum'] }} hari</strong>
                                sebelum tiap jatuh tempo, dan <strong>kotak surat kantor</strong>
                                dikabari bila ada termin yang terlewat.
                            </div>
                        </div>

                        <div class="mt-3">
                            <label class="dsb-label">
                                Catatan <span class="text-muted fw-normal">(internal — hanya dibaca admin)</span>
                            </label>
                            <input type="text" class="dsb-isian" wire:model="catatanAngsuran"
                                placeholder="Mis. diminta wali murid, dibayar per gajian.">
                            <div class="pd-bantu">
                                Alasan keringanan ini diberikan — berguna saat admin lain
                                membukanya berbulan-bulan kemudian.
                            </div>
                        </div>

                        {{-- Terbitkan di kanan, Batal di kiri — urutan yang sama
                             dengan kaki lembar cek pembayaran, supaya tangan admin
                             tidak perlu belajar dua kebiasaan di satu panel. --}}
                        {{-- Dua tombol setengah lebar, bukan sepasang tombol kecil di
                             pojok kanan. Kaki kartu yang separuhnya kosong terbaca
                             seperti ada yang gagal dimuat — dan tombol lebar juga lebih
                             mudah ditekan di layar sentuh, tempat sebagian admin
                             mengurus pesanan. --}}
                        <div class="row g-2 mt-3">
                            <div class="col-6">
                                <button type="button"
                                    class="orcha-btn orcha-btn-lembut orcha-tombol-lembar"
                                    wire:click="tutupFormulirAngsuran">
                                    <i class="bi bi-x-lg"></i> Batal
                                </button>
                            </div>

                            <div class="col-6">
                                <button type="button"
                                    class="orcha-btn orcha-btn-utama orcha-tombol-lembar"
                                    wire:click="simpanAngsuran" wire:target="simpanAngsuran"
                                    wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="simpanAngsuran"
                                        class="orcha-ikon-teks">
                                        <i class="bi bi-check-lg"></i> Terbitkan jadwal
                                    </span>
                                    <span wire:loading wire:target="simpanAngsuran">Menyimpan…</span>
                                </button>
                            </div>
                        </div>
                    @endif
                    </div>
                </div>
            </div>
            @endif
            @endif

            {{-- ============ RIWAYAT PERUBAHAN NAMA ============
                 Nama lama tidak hilang saat peserta diganti. Ia yang membayar,
                 atau yang riwayat kesehatannya sudah masuk — dan pertanyaan
                 "dulu siapa yang didaftarkan" hampir selalu muncul belakangan,
                 saat tidak ada lagi yang mengingatnya. --}}
            @if (! empty($pendaftaran['riwayat_penggantian']))
            @php
                $riwayat = $pendaftaran['riwayat_penggantian'];
                $jumlahGanti = count($riwayat);
            @endphp

            <div class="dsb-rak dsb-bagian" x-show="tab === 'pemesan'" x-cloak>
                <div class="dsb-kartu k-12" id="bg-penggantian">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #4f46e5"><i class="bi bi-arrow-left-right"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Peserta yang Diganti Orang Lain</h2>
                                <span class="dsb-kartu-sub">Nama lamanya tetap tercatat, dan surat pernyataannya bisa diunduh di sini</span>
                            </span>
                        </div>
                        <span class="dsb-lencana is-ungu">{{ $jumlahGanti }} kali penggantian</span>
                    </div>
                    <div class="dsb-kartu-isi">

                    <p class="text-muted small mb-3">
                        Penggantian peserta tidak dikenakan biaya sepanjang jumlahnya tetap.
                        Surat pernyataannya berbentuk PDF resmi bermaterai — tinggal
                        dicetak, ditandatangani para pihak, lalu diarsipkan.
                    </p>

                    {{-- Terbaru di atas, dan nomornya dihitung dari yang terlama:
                         baris teratas menyandang nomor terbesar. Urutan bacanya
                         mengikuti yang dicari admin, penomorannya mengikuti urutan
                         kejadian — dua hal berbeda yang keduanya perlu benar. --}}
                    <div class="orcha-ganti-runtun">
                    @foreach (array_reverse($riwayat) as $urutanBalik => $ganti)
                        <div class="orcha-ganti-baris">
                            <span class="orcha-ganti-nomor">{{ $jumlahGanti - $urutanBalik }}</span>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="orcha-ganti-lama">{{ $ganti['dari'] ?: '—' }}</span>
                                <i class="bi bi-arrow-right" style="color:#14a06a"></i>
                                <span class="orcha-ganti-baru">{{ $ganti['ke'] ?: 'tanpa pengganti' }}</span>

                            </div>

                            {{-- Titik jemputnya disebut di barisnya sendiri, bukan
                                 ditumpuk di baris nama: yang membacanya sedang mencari
                                 satu hal — di mana orang ini naik. --}}
                            @if (! empty($ganti['dari_titik']) || ! empty($ganti['ke_titik']))
                                @php
                                    $titikTetap = ! empty($ganti['dari_titik'])
                                        && mb_strtolower(trim($ganti['dari_titik']))
                                            === mb_strtolower(trim($ganti['ke_titik'] ?? ''));
                                @endphp

                                <div class="orcha-ganti-titik">
                                    <span><i class="bi bi-geo-alt"></i> Titik jemput</span>

                                    {{-- Titik yang tidak berpindah tidak dicoret. Coretan
                                         berarti "sudah tidak berlaku", dan titik yang justru
                                         masih dipakai pengganti tidak boleh terbaca begitu —
                                         sopir membaca kartu ini untuk tahu di mana berhenti. --}}
                                    @if ($titikTetap)
                                        <span class="orcha-ganti-baru">{{ $ganti['ke_titik'] }}</span>
                                        <span>tetap, tidak berpindah</span>
                                    @else
                                        <span class="orcha-ganti-lama">{{ $ganti['dari_titik'] ?: '—' }}</span>
                                        <i class="bi bi-arrow-right" style="color:#14a06a"></i>
                                        <span class="orcha-ganti-baru">{{ $ganti['ke_titik'] ?: 'belum dipilih' }}</span>
                                    @endif
                                </div>
                            @endif
                            <div class="orcha-ganti-jejak">
                                <i class="bi bi-clock-history"></i>
                                {{ ! empty($ganti['pada'])
                                    ? \Carbon\Carbon::parse($ganti['pada'])->locale('id')->translatedFormat('d F Y, H:i').' WIB'
                                    : 'waktu tidak tercatat' }}
                                @if (! empty($ganti['oleh']))
                                    &middot; dicatat oleh {{ $ganti['oleh'] }}
                                @endif
                            </div>
                        </div>
                    @endforeach
                    </div>

                    {{-- Satu surat untuk seluruh pendaftaran, bukan satu per baris.

                         Pihak yang menyatakan sama, pendaftaran yang dirujuk sama,
                         kebijakan yang mendasarinya sama — yang berbeda cuma barisnya.
                         Tombol di tiap baris membuat pemesan menandatangani dua berkas
                         bermaterai untuk satu pemesanan yang sama. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3"
                        style="border-top:1px dashed #eef2f7">
                        <span class="text-muted" style="font-size:.78rem">
                            <i class="bi bi-info-circle"></i>
                            Satu surat memuat seluruh
                            {{ $jumlahGanti }} penggantian di atas — cukup ditandatangani sekali.
                        </span>

                        <a class="orcha-btn orcha-btn-lembut orcha-btn-kecil"
                            href="{{ route('admin.orcha.pendaftaran.surat-penggantian', $pendaftaranId) }}">
                            <i class="bi bi-file-earmark-pdf"></i> Unduh surat pernyataan
                        </a>
                    </div>

                    {{-- ===== SURAT YANG SUDAH DITANDATANGANI =====

                         Surat yang sudah dicetak dan ditandatangani perlu jalan pulang
                         ke sistem. Tanpa ini ia cuma ada di percakapan WhatsApp satu
                         admin, dan hilang begitu ponselnya berganti — padahal justru
                         berkas inilah buktinya, bukan PDF kosong yang diunduh tadi. --}}
                    @if (! empty($pendaftaran['surat_penggantian']))
                        <div class="orcha-surat-ttd orcha-surat-ttd-ada mt-3">
                            <i class="bi bi-patch-check-fill"></i>

                            <div class="flex-grow-1">
                                <div class="fw-bold" style="font-size:.84rem;color:#0b7a4b">
                                    Surat bertanda tangan sudah diarsipkan
                                </div>
                                <div class="text-muted" style="font-size:.75rem">
                                    @if (! empty($pendaftaran['surat_penggantian_pada']))
                                        Diunggah
                                        {{ \Carbon\Carbon::parse($pendaftaran['surat_penggantian_pada'])
                                            ->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                                    @else
                                        Waktu unggahnya tidak tercatat
                                    @endif
                                </div>
                            </div>

                            <a class="orcha-btn orcha-btn-lembut orcha-btn-kecil"
                                href="{{ $pendaftaran['surat_penggantian'] }}" target="_blank">
                                <i class="bi bi-box-arrow-up-right"></i> Lihat
                            </a>

                            {{-- Mengganti berkas memakai isian yang sama dengan mengunggah
                                 pertama kali: yang lama otomatis tergantikan, jadi admin
                                 tidak perlu menghapus dulu baru mengunggah. --}}
                            <label class="orcha-btn orcha-btn-lembut orcha-btn-kecil mb-0"
                                style="cursor:pointer">
                                <i class="bi bi-arrow-repeat"></i> Ganti
                                <input type="file" wire:model="suratTtd" class="d-none"
                                    accept=".pdf,.jpg,.jpeg,.png,.webp">
                            </label>

                            {{-- Sama seperti galeri: SweetAlert, bukan dialog bawaan
                                 peramban yang menampilkan nama host di atas
                                 kalimatnya. --}}
                            <button type="button" class="orcha-btn orcha-btn-kecil orcha-btn-bahaya orcha-btn-ikon pcek-konfirmasi"
                                data-action="hapusSuratTtd"
                                data-title="Hapus surat bertanda tangan?"
                                data-text="Berkasnya ikut terhapus dari server. Surat kosongnya tetap bisa diunduh ulang untuk ditandatangani lagi."
                                data-confirm="Ya, hapus" data-icon="warning">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    @else
                        <div class="orcha-surat-ttd mt-3">
                            <i class="bi bi-cloud-arrow-up"></i>

                            <div class="flex-grow-1">
                                <div class="fw-bold" style="font-size:.84rem;color: var(--orc-tinta)">
                                    Sudah ditandatangani? Unggah ke sini
                                </div>
                                <div class="text-muted" style="font-size:.75rem">
                                    Hasil pindaian atau foto dari WhatsApp sama-sama diterima
                                    — PDF, JPG, atau PNG, maksimal 8 MB.
                                </div>
                            </div>

                            <label class="orcha-btn orcha-btn-lembut orcha-btn-kecil mb-0"
                                style="cursor:pointer">
                                <i class="bi bi-upload"></i> Pilih berkas
                                <input type="file" wire:model="suratTtd" class="d-none"
                                    accept=".pdf,.jpg,.jpeg,.png,.webp">
                            </label>
                        </div>
                    @endif

                    <div wire:loading wire:target="suratTtd" class="text-muted mt-2"
                        style="font-size:.78rem">
                        <i class="bi bi-arrow-repeat"></i> Mengunggah berkas…
                    </div>

                    @error('suratTtd')
                        <div class="text-danger mt-2" style="font-size:.78rem">{{ $message }}</div>
                    @enderror
                    </div>
                </div>
            </div>
            @endif

            {{-- ============ RIWAYAT PENDAFTARAN INI ============

                 Jejaknya dibaca DI SINI, bukan dengan berpindah layar.

                 Pertanyaan yang dijawab kartu ini selalu muncul di tengah
                 percakapan: "nominalnya kok beda dari yang saya setor?",
                 "siapa yang memindahkan rombongan kami?", "kapan statusnya
                 jadi lunas?". Sebelum ini jawabannya menuntut berpindah ke
                 layar Jejak Audit, kehilangan seluruh konteks pendaftaran yang
                 sedang dibuka, lalu mencari kodenya di sana.

                 Tertutup secara bawaan: satu panggilan Orcha lagi pada setiap
                 penggambaran berarti seluruh layar menunggu sesuatu yang
                 biasanya tidak dibaca siapa pun. --}}
            <div class="dsb-rak dsb-bagian" x-show="tab === 'pemesan'" x-cloak>
                <div class="dsb-kartu k-12" id="bg-riwayat">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-clock-history"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Riwayat Pendaftaran Ini</h2>
                                <span class="dsb-kartu-sub">Siapa mengubah apa, kapan — disaring tepat pada kode {{ $pendaftaran['kode'] ?? '' }}</span>
                            </span>
                        </div>

                        <button type="button" class="dsb-tombol is-lembut" wire:click="togelRiwayat"
                            wire:loading.attr="disabled" wire:target="togelRiwayat">
                            @if ($bukaRiwayat)
                                <i class="bi bi-chevron-up"></i><span>Sembunyikan</span>
                            @else
                                <i class="bi bi-chevron-down"></i><span>Tampilkan riwayat</span>
                            @endif
                        </button>
                    </div>

                    @if ($bukaRiwayat)
                        <div class="dsb-kartu-isi is-tegak">
                            {{-- Bentuk BLOK, bukan pembuka php sebaris berkurung.

                                 Pembuka sebaris berkurung di berkas ini mencuri
                                 penutup milik blok di bawahnya: 21 ribu huruf
                                 markah — termasuk seluruh kartu Ringkasan Uang
                                 dan Pembatalan — ikut tertelan sebagai PHP dan
                                 tidak pernah tergambar, tanpa satu pun galat.

                                 Nama direktifnya sengaja ditulis TANPA tanda di
                                 depannya: ditulis utuh di komentar pun ia tetap
                                 dikompilasi, dan komentar ini sendiri yang jadi
                                 pembuka tak berpenutup. Dijaga
                                 BladePhpSebarisTest. --}}
                            @php
                                $riwayatJejak = $this->riwayatPendaftaran();
                            @endphp

                            <div wire:loading wire:target="togelRiwayat" class="text-muted small">
                                <span class="dsb-putar is-kecil me-1" aria-hidden="true"></span>Mengambil riwayat…
                            </div>

                            @php
                                /*
                                 | Dikelompokkan per hari, dan keterangannya dibersihkan
                                 | dari pengulangan.
                                 |
                                 | Orcha merakit `ringkasan` sebagai
                                 | "<aksi> (dari → ke) — kunci: nilai" (ApiController::jejak),
                                 | jadi awalannya SELALU sama dengan lencana di baris yang
                                 | sama, dan pada jejak tanpa rincian ia tidak menambah apa
                                 | pun. Yang dibuang cuma awalan yang benar-benar cocok —
                                 | kalau suatu hari Orcha mengubah bentuknya, kalimatnya
                                 | tergambar utuh, bukan hilang separuh.
                                 */
                                $riwayatPerHari = [];

                                foreach ($riwayatJejak as $satuJejak) {
                                    $waktuJejak = ! empty($satuJejak['waktu'])
                                        ? \Illuminate\Support\Carbon::parse($satuJejak['waktu'])
                                        : null;

                                    $aksiJejak = trim((string) ($satuJejak['aksi'] ?? ''));
                                    $rincianJejak = trim((string) ($satuJejak['ringkasan'] ?? ''));

                                    if ($aksiJejak !== '' && str_starts_with($rincianJejak, $aksiJejak)) {
                                        $rincianJejak = preg_replace(
                                            '/^[\s\x{2014}\x{2013}\x{00B7}\-]+/u', '',
                                            substr($rincianJejak, strlen($aksiJejak)),
                                        );
                                    }

                                    $hariJejak = $waktuJejak
                                        ? $waktuJejak->locale('id')->translatedFormat('j F Y')
                                        : ($satuJejak['waktu_teks'] ?? 'Waktu tidak tercatat');

                                    $riwayatPerHari[$hariJejak][] = [
                                        'jam' => $waktuJejak?->format('H:i')
                                            ?? \Illuminate\Support\Str::after((string) ($satuJejak['waktu_teks'] ?? ''), ', '),
                                        'aksi' => $aksiJejak,

                                        /*
                                         | "nominal: 472500" ditulis sebagai uang.
                                         |
                                         | Aturannya satu dengan daftar Jejak Audit
                                         | (OrchaUangJejak) — kartu ini sempat memajang
                                         | angka mentahnya karena aturannya cuma ada di
                                         | layar sebelah, dan itu tidak pernah terbaca
                                         | sebagai kerusakan.
                                         */
                                        'rincian' => \App\Support\OrchaUangJejak::rapikan($rincianJejak),
                                        'admin' => $satuJejak['admin'] ?? null,
                                    ];
                                }
                            @endphp

                            @if ($riwayatPerHari)
                                {{-- SATU kisi untuk semua hari, bukan satu kisi per hari:
                                     kolom hanya sejajar di dalam kisinya sendiri, jadi kisi
                                     per hari membuat jam dan nama bergeser tiap ganti
                                     tanggal. --}}
                                <div class="pd-jejak">
                                <div class="pd-jejak-kisi">
                                @foreach ($riwayatPerHari as $hariJejak => $jejakSehari)
                                    <div class="pd-jejak-hari">
                                        <span>{{ $hariJejak }}</span>
                                        <span class="jumlah">{{ count($jejakSehari) }} catatan</span>
                                        <span class="garis"></span>
                                    </div>

                                    @foreach ($jejakSehari as $jejak)
                                        <div class="pd-jejak-baris">
                                            <span class="pd-jejak-jam">{{ $jejak['jam'] ?: '—' }}</span>

                                            <span class="pd-jejak-teks">
                                                <span class="dsb-lencana is-nila">{{ $jejak['aksi'] ?: '—' }}</span>

                                                @if ($jejak['rincian'] !== '')
                                                    <span class="pd-jejak-ringkas">{{ $jejak['rincian'] }}</span>
                                                @endif
                                            </span>

                                            <span class="pd-jejak-oleh">
                                                @if (! empty($jejak['admin']))
                                                    <i class="bi bi-person-circle"></i>{{ $jejak['admin'] }}
                                                @else
                                                    <span class="tanpa">tanpa nama</span>
                                                @endif
                                            </span>
                                        </div>
                                    @endforeach
                                @endforeach
                                </div>
                                </div>
                            @else
                                <p class="text-muted small mb-0">
                                    Belum ada jejak yang tercatat untuk kode ini — atau Orcha sedang
                                    tidak bisa dihubungi. Daftar lengkapnya ada di
                                    <a href="{{ route('admin.orcha.jejak-audit', ['kode' => $pendaftaran['kode'] ?? '']) }}"
                                        wire:navigate>layar Jejak Audit</a>.
                                </p>
                            @endif

                            @if ($riwayatJejak)
                                <div class="pt-3 mt-1" style="border-top:1px dashed #eef2f7">
                                    <a href="{{ route('admin.orcha.jejak-audit', ['kode' => $pendaftaran['kode'] ?? '']) }}"
                                        wire:navigate class="dsb-tombol is-lembut">
                                        <i class="bi bi-box-arrow-up-right"></i><span>Buka di Jejak Audit</span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endif

            {{-- ============ HAPUS PENDAFTARAN ============

                 Di DASAR halaman, dan hanya di sini. Tindakan yang tidak bisa
                 dibatalkan tidak boleh berdampingan dengan tombol yang dipakai
                 setiap hari — bilah perkakas atas dipakai berkali-kali sehari,
                 dan tombol hapus di sana cepat atau lambat tertekan saat yang
                 dimaksud adalah tombol sebelahnya.

                 Pembatasannya ada di Orcha, bukan di sini: yang uangnya sudah
                 masuk ditolak di sana lengkap dengan nominalnya. --}}
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="pd-zona-hapus">
                            <span class="dsb-ikon is-kecil" style="--c: #dc2626"><i class="bi bi-trash3"></i></span>

                            <div class="pd-zona-teks">
                                <strong>Hapus pendaftaran ini</strong>
                                <span>
                                    Hanya untuk borang yang terkirim dua kali atau yang dimasukkan
                                    ke pelanggan yang salah. Untuk pelanggan yang membatalkan,
                                    pakai pembatalan — refundnya terhitung dan jejaknya tetap
                                    terbaca di laporan. Pendaftaran yang pernah menerima uang
                                    tidak bisa dihapus.
                                </span>
                            </div>

                            {{-- Kalimatnya dirakit di PHP lalu dioper lewat @js.

                                 Nama pemesan bisa memuat apostrof ("Ma'ruf"),
                                 dan apostrof di dalam string JavaScript yang
                                 ditulis langsung di atribut memutus skripnya —
                                 tombolnya lalu diam tanpa satu pun galat yang
                                 terlihat admin. @js yang mengurus pelariannya. --}}
                            <button type="button" class="dsb-tombol is-bahaya"
                                x-data="{ tanya: @js('Pendaftaran '.($pendaftaran['kode'] ?? '').' atas nama '.($pendaftaran['nama'] ?? '').' dihapus beserta riwayat kesehatan pesertanya. Ini tidak bisa dibatalkan.') }"
                                x-on:click="
                                    if (await window.orchaKonfirmasi(tanya, { judul: 'Hapus pendaftaran?', tombol: 'Ya, hapus' })) {
                                        $wire.hapusPendaftaran();
                                    }
                                ">
                                <i class="bi bi-trash3"></i><span>Hapus Pendaftaran</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
    </div>

    @include('livewire.pages.admin.orcha.partials.pratinjau-bukti')
    {{-- ============ PILIHAN PESAN WHATSAPP ============

         Pesannya disusun di komponen, bukan di sini: nominal dan tenggatnya
         berasal dari aturan Orcha yang sama dengan yang dipakai kwitansi, jadi
         angka di percakapan tidak pernah berbeda dari angka di berkas. --}}
    {{-- ============ PILIHAN PESAN WHATSAPP ============

         Popup berdiri sendiri, bukan modal Bootstrap.

         Kelasnya memang terpasang, tetapi JS-nya tidak pernah dimuat —
         resources/js/bootstrap.js di repo ini berisi axios, bukan Bootstrap —
         dan aset Vite pun tidak ikut ter-deploy. Tombol ber-data-bs-toggle
         karenanya diam saja di server, dan itu baru ketahuan setelah dipakai.

         Pesannya disusun di komponen, bukan di sini: nominal dan tenggatnya
         berasal dari aturan Orcha yang sama dengan yang dipakai kwitansi, jadi
         angka di percakapan tidak pernah berbeda dari angka di berkas. --}}
    {{-- Hanya kalau pendaftarannya BERHASIL dimuat.

         Popup ini berdiri di luar penjaga `@if (empty($pendaftaran))` di atas,
         dan ia menyentuh $pendaftaran['whatsapp'] apa adanya. Jadi saat Orcha
         mati, keadaan kosong yang sopan tergambar lebih dulu — lalu halamannya
         tetap pecah di sini, beberapa ribu baris di bawahnya. Nomor WhatsApp
         pemesan yang tidak pernah termuat memang tidak ada isinya untuk
         ditawarkan. --}}
    @if (! empty($pendaftaran))
    <div class="orcha-lembar" id="pilihanWa" hidden>
        <div class="orcha-lembar-tirai" onclick="orchaTutupLembar('pilihanWa')"></div>

        <div class="orcha-lembar-isi" role="dialog" aria-modal="true" aria-label="Kirim pesan WhatsApp">
            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div>
                    <div class="fw-bold orcha-judul-ikon" style="font-size:1.05rem">
                        <i class="bi bi-whatsapp" style="color:#25d366"></i>
                        Kirim pesan ke {{ $pendaftaran['nama'] ?? 'pemesan' }}
                    </div>
                    <div class="text-muted" style="font-size:.8rem">
                        Pesannya sudah terisi lengkap dengan angka dan tautannya — tinggal periksa lalu kirim.
                    </div>
                </div>

                <button type="button" class="orcha-hapus-baris" aria-label="Tutup"
                    onclick="orchaTutupLembar('pilihanWa')">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            @forelse ($pilihanPesan as $pilihan)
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
            @empty
                <p class="text-muted text-center mb-0 py-2" style="font-size:.88rem">
                    Tidak ada yang perlu ditagih atau dikirimkan untuk pendaftaran ini —
                    pembayarannya lunas dan riwayat kesehatannya sudah lengkap.
                </p>
            @endforelse

            {{-- Selalu ada, di bawah pilihan yang sudah terisi: kadang yang perlu
                 disampaikan memang tidak ada di daftar mana pun. --}}
            <a class="orcha-pilihan-wa orcha-pilihan-wa-polos"
                href="{{ $this->tautanWa('') ?: $wa($pendaftaran['whatsapp']) }}"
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
