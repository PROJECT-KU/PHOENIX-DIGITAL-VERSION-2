@section('title')
Detail Pembatalan || lemon
@stop

@php
    $rp = fn ($angka) => 'Rp '.number_format((int) $angka, 0, ',', '.');
    $asalOrcha = rtrim(str_replace('/api/v1', '', config('orcha.url')), '/');
    $tautanBukti = fn ($jalur) => $jalur
        ? (str_starts_with($jalur, 'http') ? $jalur : $asalOrcha.$jalur)
        : null;

    /*
     | Apakah buktinya gambar?
     |
     | Pratinjau dalam halaman hanya bisa menggambar <img>. Bukti transfer
     | boleh PDF (kwitansi bank), dan PDF di dalam pratinjau itu tampil sebagai
     | "gagal dimuat" — pesan yang menuduh berkas yang sebenarnya baik-baik
     | saja. Jadi yang gambar dibuka di tempat, yang PDF di tab baru, dan
     | tombolnya menyebut mana yang mana.
     |
     | Tanda tangan URL-nya dipotong lebih dulu: tanpa itu "x.webp?sig=..."
     | tidak pernah cocok dengan satu pun ekstensi.
     */
    $buktiGambar = function ($jalur) {
        $bersih = strtok((string) $jalur, '?');

        return in_array(strtolower(pathinfo($bersih, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    };

    /*
     | Langkah yang TIDAK MUNGKIN, dikatakan sebelum ditekan.
     |
     | Kedua pagarnya ada di Orcha dan memang harus di sana — muatan bisa
     | dikirim tanpa pernah melewati layar ini. Yang kurang cuma kabarnya:
     | admin menekan pilnya, menyimpan, lalu membaca penolakan, dan sampai saat
     | itu layar tidak pernah menyebut aturannya ada.
     |
     | Pil yang sedang berlaku TIDAK PERNAH dikunci: menguncinya membuat
     | keadaan sekarang tidak bisa disimpan ulang, dan membetulkan catatan
     | admin pada pengajuan yang sudah selesai adalah hal yang sering.
     */
    $statusSekarang = $pembatalan['status'] ?? 'diajukan';
    $transferTercatat = (bool) ($pembatalan['pengembalian']['tercatat'] ?? false);

    $alasanTerkunci = function (string $kunci) use ($statusSekarang, $transferTercatat) {
        if ($kunci === $statusSekarang) {
            return null;
        }

        if ($kunci === 'dana_dikirim' && ! $transferTercatat) {
            return 'Catat dulu pengembalian dananya — nominal, tanggal, dan buktinya.';
        }

        if ($statusSekarang === 'dana_dikirim' && $transferTercatat) {
            return 'Dananya sudah tercatat dikirim. Betulkan dulu catatan pengembaliannya '
                .'sebelum menurunkan statusnya.';
        }

        return null;
    };

    $p = $pembatalan['perkiraan'] ?? null;

    // Jejak transfer pengembaliannya. Dipisahkan dari $p dengan sengaja:
    // $p adalah perkiraan yang boleh berubah, ini peristiwa yang sudah terjadi.
    $kembali = $pembatalan['pengembalian'] ?? [];

    /*
     | Dananya DISIMPAN jadi titipan, bukan ditransfer balik.
     |
     | Dibaca dari nilai yang dikirim Orcha, bukan disimpulkan dari ada
     | tidaknya bukti transfer. Menyimpulkannya berarti setiap pengembalian
     | yang buktinya belum sempat diunggah terbaca sebagai titipan — dan
     | layar menuliskan "disimpan" untuk uang yang sebenarnya sudah berangkat.
     */
    $dititipkan = (bool) ($kembali['disimpan_jadi_titipan'] ?? false);
    $pesanan = $pembatalan['pesanan'] ?? null;
    $rekening = $pembatalan['rekening'] ?? [];

    $tgl = fn ($t, $f = 'j M Y') => $t
        ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat($f)
        : null;

    $ikonStatus = [
        'diajukan' => 'bi-hourglass-split',
        'diproses' => 'bi-arrow-repeat',
        'disetujui' => 'bi-check2-circle',
        'dana_dikirim' => 'bi-send-check',
        'ditolak' => 'bi-x-circle',
    ];
@endphp

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon, patokan yang sama dengan Pesanan
         Toko — dan dengan daftar pembatalan yang membawa admin ke sini.

         Halaman ini memutuskan berapa uang orang yang dikirim balik. Datang
         dari daftar ber-dsb lalu tiba di kartu Bootstrap putih bernomor
         bagian membuat admin membaca ulang bentuk yang sebenarnya sudah ia
         kenal, persis saat ia harusnya memeriksa angka. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    {{-- Masih dibutuhkan: awalan "Rp" di isian potongan, jendela pratinjau
         bukti, dan penanda WhatsApp semuanya hidup di sana. --}}
    @include('livewire.pages.admin.orcha.partials.gaya')
    {{-- Pil keterangan (.ob-ket), pil galat (.ob-galat), dan kotak unggah
         (.ub-*) hidup di sana. Di-include DARI SINI, bukan disandarkan pada
         partial unggah yang kebetulan juga memuatnya: yang bersandar akan
         kehilangan gayanya begitu partial itu dipindah atau dibungkus @if,
         dan halamannya tetap 200 — pilnya cuma berubah jadi tulisan telanjang
         tanpa satu pun tanda bahwa ada yang salah. --}}
    @include('livewire.pages.admin.orcha.partials.borang-gaya')

    <style>
        /* Gaya khusus lembar Tindak Lanjut Pembatalan.

           Dasarnya bahasa rupa dasbor; di sini hanya yang tidak ada di sana.
           Inline, bukan lewat Vite: public/build masuk .gitignore dan tidak
           ikut ter-deploy. */

        /* ===== Empat angka perhitungan =====
           Inilah yang dibuka admin: berapa yang harus dikirim balik. Bentuknya
           sengaja sama dengan petak "Posisi tagihan" di lembar Cek Bukti
           Pembayaran — satu keluarga, satu cara membacanya. */
        .pb-ringkas { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        .pb-sel {
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 12px;
            padding: 11px 13px; background: #fff; min-width: 0;
        }
        .pb-sel.is-potong { border-color: #fecaca; background: #fef2f2; }
        .pb-sel.is-kembali { border-color: #bbf7d0; background: #f0fdf4; }
        .pb-sel.is-habis { border-color: #fecaca; background: #fef2f2; }
        .pb-sel-lbl {
            display: flex; align-items: center; gap: 6px;
            color: var(--dsb-redup, #94a3b8);
            font-size: .68rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
        }
        .pb-sel-lbl i.bi { font-size: .78rem; line-height: 1; }
        .pb-sel-nil {
            display: block; margin-top: 4px; font-weight: 800; font-size: 1rem;
            color: var(--dsb-tinta, #1c1f26); overflow-wrap: anywhere;
        }
        .pb-sel.is-potong .pb-sel-nil, .pb-sel.is-habis .pb-sel-nil { color: #b91c1c; }
        .pb-sel.is-kembali .pb-sel-nil { color: #15803d; }
        @media (max-width: 991.98px) { .pb-ringkas { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 479.98px) { .pb-ringkas { grid-template-columns: 1fr; } }

        /* ===== Kotak keterangan =====
           Kalimat, bukan angka: dasar perhitungan, penjelasan pemohon, catatan
           di bawah rekening. Diberi badan sendiri supaya tidak terbaca sebagai
           keterangan sambil lalu di bawah kartu. */
        .pb-kotak {
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 12px;
            padding: 11px 14px; background: #f8fafc; font-size: .86rem; color: #334155;
        }
        .pb-kotak.is-awas { border-color: #fde68a; background: #fffbeb; color: #92400e; }
        .pb-kotak.is-bahaya { border-color: #fecaca; background: #fef2f2; color: #991b1b; }
        .pb-kotak.is-kabar { border-color: #bae6fd; background: #f0f9ff; color: #075985; }
        /* Pembatalan sebagian: warna sendiri, bukan kuning "awas".
           Ini bukan peringatan bahwa ada yang salah — ini keadaan yang mengubah
           arti seluruh angka di atasnya, dan kuning di sebelah angka uang
           terbaca sebagai "angkanya bermasalah". */
        .pb-kotak.is-sebagian { border-color: #c7d2fe; background: #eef2ff; color: #3730a3; }
        .pb-kotak.is-sebagian strong { color: #312e81; }
        .pb-kotak-baris { display: flex; align-items: flex-start; gap: 9px; }
        .pb-kotak-baris > i.bi { line-height: 1.5; flex: 0 0 auto; }

        /* Kalimat yang ditulis pemohon. Dikutip, bukan diterangkan. */
        .pb-kutip {
            border-left: 3px solid #c4b5fd; background: #faf5ff;
            border-radius: 0 12px 12px 0; padding: 10px 13px;
            font-size: .88rem; color: #3f3f46; overflow-wrap: anywhere;
        }

        /* ===== Riwayat pembayaran ===== */
        .pb-bayar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 10px; border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 12px;
            padding: 11px 13px; background: #fff;
        }
        .pb-bayar + .pb-bayar { margin-top: 9px; }
        /* Bukti yang masih menunggu ditandai: memutuskannya akan MENGUBAH
           angka pengembalian di atas, jadi ia bukan sekadar baris riwayat. */
        .pb-bayar.is-menunggu { border-color: #fde68a; background: #fffbeb; }
        .pb-bayar-nominal { font-weight: 800; color: var(--dsb-tinta, #1c1f26); font-size: .95rem; }
        .pb-bayar-ket { display: block; color: var(--dsb-redup, #94a3b8); font-size: .78rem; }
        .pb-bayar-kanan { display: inline-flex; align-items: center; gap: 8px; }

        /* ===== Tindak lanjut ===== */

        /* Kolom kiri jadi TIANG, dan kotak pengembaliannya yang memanjang.

           Kolom kanan memuat lima pil status dan kotak catatan tiga baris;
           kolom kiri cuma satu isian, satu pil, dan satu kotak. Terpotret di
           1280: petak putih ±350px di dasar kolom kiri, sepertiga lebar
           kartu. Raknya sudah align-items: stretch, jadi petaknya memang
           sudah sama tinggi — yang perlu cuma isinya ikut memakainya. */
        .pb-tl-kiri { display: flex; flex-direction: column; height: 100%; }
        .pb-tl-kiri > .pb-kembali-kotak { flex: 1 1 auto; }

        .pb-usulan {
            display: flex; flex-wrap: wrap; align-items: center;
            justify-content: space-between; gap: 8px; margin-top: 9px;
        }
        /* Pil usulannya memakai sisa lebar baris, bukan menyusut mengikuti
           isinya: di sebelahnya ada tombol, dan pil yang mengecil
           meninggalkan celah di antara keduanya yang berubah-ubah mengikuti
           panjang angkanya. */
        .pb-usulan > .ob-ket { flex: 1 1 200px; width: auto; margin-top: 0; }
        /* Di ponsel tombolnya selebar kolomnya: pil usulan sudah selebar
           penuh di atasnya, dan tombol seukuran isinya di bawahnya
           meninggalkan petak kosong ±190px di kanannya — tepi bergerigi di
           satu-satunya tempat yang semua barisnya rata. */
        @media (max-width: 575.98px) {
            .pb-usulan > .dsb-tombol { width: 100%; justify-content: center; }
        }

        /* Angka pengembalian yang berubah sambil admin mengetik. Nama kelas
           lunas/sisa dipertahankan: skrip di bawah halaman menyalakannya
           dengan classList.toggle('lunas') — mengganti namanya di sini saja
           membuat warnanya berhenti mengikuti ketikan, tanpa galat apa pun. */
        .pb-kembali-kotak {
            /* Isinya di TENGAH tegak, karena kotaknya memanjang mengikuti
               kolom. Label menempel atas dan angka menggantung di bawahnya
               membuat kotak yang tinggi terbaca seperti kotak yang isinya
               kurang; di tengah, ia terbaca sebagai petak angka utama —
               yang memang peran angka ini di kartu ini. */
            display: flex; flex-direction: column; justify-content: center;
            gap: 2px; min-height: 86px;
            margin-top: 12px; border: 1px solid var(--dsb-tepi, #e9edf3);
            border-radius: 14px; padding: 13px 15px; background: #fff;
        }
        .pb-kembali-kotak.lunas { border-color: #bbf7d0; background: #f0fdf4; }
        .pb-kembali-kotak.sisa { border-color: #fecaca; background: #fef2f2; }
        .pb-kembali-angka {
            display: block; margin-top: 4px; font-weight: 800;
            font-size: clamp(1.4rem, 1rem + 1.6vw, 1.9rem); letter-spacing: -.02em;
            color: var(--dsb-tinta, #1c1f26); line-height: 1.15;
        }
        .pb-kembali-kotak.lunas .pb-kembali-angka { color: #15803d; }
        .pb-kembali-kotak.sisa .pb-kembali-angka { color: #b91c1c; }
        .pb-belum-simpan {
            display: inline-flex; align-items: center; gap: 5px;
            background: #fef2f2; color: #b91c1c; border-radius: 999px;
            padding: 2px 9px; font-size: .66rem; font-weight: 800;
            letter-spacing: .04em; text-transform: uppercase;
        }
        .pb-belum-simpan[hidden] { display: none; }

        /* ===== Pengembalian dana ===== */
        .pb-lencana-tercatat {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            background: #dcfce7;
            color: #166534;
            font-size: .74rem;
            font-weight: 800;
            white-space: nowrap;
        }
        /* Keempat butirnya melar sama rata dan membungkus — bukan grid empat
           kolom tetap. Di 390px empat kolom menyisakan ±85px per butir, dan
           angka rupiahnya pecah dua baris; pembacanya menduga digit yang
           hilang, lalu memakainya untuk menjawab tagihan pelanggan. */
        .pb-jejak {
            display: flex;
            flex-wrap: wrap;
            gap: 12px 18px;
            margin-bottom: 16px;
            padding: 14px 16px;
            border-radius: 13px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .pb-jejak-butir {
            flex: 1 1 11rem;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .pb-jejak-angka { font-size: 1.0625rem; color: #166534; }
        /* ===== Tiga medan Pengembalian Dana: dasar pilnya RATA =====

           Ketiga keterangannya berbeda panjang — empat baris, tiga, tiga —
           jadi .ob-ket apa adanya (width: fit-content, tinggi mengikuti isi)
           meninggalkan dua petak kosong di bawah pil kedua dan ketiga, dan
           tepi kanan ketiganya bergerigi. Tidak terbaca sebagai cacat satu
           per satu; terbaca sebagai baris yang "kurang rapi" begitu ketiganya
           dilihat bersamaan.

           Raknya sudah align-items: stretch, jadi ketiga petaknya memang sama
           tinggi — yang perlu cuma pilnya ikut memakai sisa tinggi petaknya.
           width: auto menimpa fit-content supaya lebarnya juga sama; pil yang
           menyusut mengikuti isinya benar untuk keterangan yang berdiri
           sendiri, dan salah untuk tiga yang berjajar. */
        .pb-medan-rak .dsb-medan { display: flex; flex-direction: column; height: 100%; }
        .pb-medan-rak .ob-ket { flex: 1 1 auto; width: auto; }

        /* ===== Kaki kartu: kabar + tombolnya sebaris =====
           Dipakai kartu Pengembalian Dana DAN Tindak Lanjut; keduanya punya
           satu pita penjelas dan satu tombol simpan, dan dua bentuk berbeda
           untuk dua kaki yang berurutan di layar yang sama terbaca sebagai
           dua jenis kendali.
           Lihat markahnya untuk sebabnya. basis 320px dipilih dari kalimat
           terpanjangnya: di bawah itu pitanya tinggal empat baris kurus dan
           lebih baik ia turun membawa tombolnya. */
        .pb-kaki {
            display: flex; flex-wrap: wrap; align-items: center;
            gap: 12px; margin-top: 12px;
        }
        .pb-kaki > .pb-kotak { flex: 1 1 320px; min-width: 0; }
        /* Sebangun dengan .pb-kaki supaya dua baris penutup kartu ini punya
           irama yang sama — bukan satu rapat dan satu renggang. */
        .pb-titip {
            display: flex; flex-wrap: wrap; align-items: center;
            gap: 12px; margin-top: 12px;
        }
        .pb-titip > .pb-kotak { flex: 1 1 320px; min-width: 0; }
        .pb-titip > .dsb-tombol { flex: 0 0 auto; }
        @media (max-width: 575.98px) { .pb-titip > .dsb-tombol { width: 100%; justify-content: center; } }
        .pb-kaki > .dsb-tombol { flex: 0 0 auto; }
        /* Di ponsel tombolnya selebar layar: sendirian di bawah pita selebar
           kartu, tombol seukuran isinya terbaca seperti tautan sambil lalu,
           padahal ia satu-satunya tindakan kartu ini. */
        @media (max-width: 575.98px) {
            .pb-kaki > .dsb-tombol { width: 100%; justify-content: center; }
        }

        .pb-wajib { color: #dc2626; font-weight: 800; }

        /* Medan alasan melampaui kebijakan. Berdiri sendiri selebar kartu,
           bukan ikut rak tiga kolom di atasnya: ia muncul dan hilang menurut
           angka yang diketik, dan petak yang timbul-tenggelam di tengah rak
           membuat dua medan tetangganya ikut berpindah lebar tiap kali. */
        .pb-alasan-lebih { margin-top: 12px; }
        .pb-alasan-lebih textarea.dsb-isian {
            min-height: 72px; height: auto; padding-top: 10px; padding-bottom: 10px;
            line-height: 1.5; resize: vertical;
        }
        .pb-alasan-tersimpan { margin-top: 12px; }

        /* Pilihan status berdampingan, bukan daftar turun: menyetujui dan
           menolak adalah dua tindakan yang berbeda akibatnya, dan yang
           disetujui ikut membatalkan pesanannya. */
        /* Kisi, bukan flex-wrap. Dengan flex-wrap kelima pilihan jatuh 4 + 1,
           dan baris kedua menyisakan lubang selebar tiga perempat kartu —
           lubang itu yang terbaca sebagai "kurang rapi", bukan pilnya.
           Enam kolom dipakai supaya KEDUA baris penuh: tiga pil pertama
           masing-masing dua kolom (3 sebaris), dua terakhir masing-masing
           tiga kolom (2 sebaris). */
        .pb-pilihan { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 9px; }
        .pb-pil { margin: 0; cursor: pointer; display: block; grid-column: span 2; }
        /* Hanya berlaku saat pilihannya memang LIMA. Daftar status datang dari
           Orcha, jadi jumlahnya bisa berubah; dengan penanda ganda ini, daftar
           berjumlah lain jatuh kembali ke tiga-sebaris yang rata, bukan ke
           tata letak yang timpang. */
        .pb-pil:nth-child(4):nth-last-child(2),
        .pb-pil:nth-child(5):nth-last-child(1) { grid-column: span 3; }
        .pb-pil input { position: absolute; opacity: 0; pointer-events: none; }
        .pb-pil span {
            display: flex; width: 100%; height: 100%; align-items: center; justify-content: center; gap: 7px;
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 12px;
            padding: 9px 14px; background: #fff; color: #475569;
            font-size: .84rem; font-weight: 700;
            transition: border-color .15s ease, background .15s ease, color .15s ease;
        }
        .pb-pil input:focus-visible + span { outline: 2px solid #7c3aed; outline-offset: 2px; }
        .pb-pil.is-terkunci { cursor: not-allowed; }
        .pb-pil.is-terkunci span {
            background: #f8fafc; border-style: dashed; color: #94a3b8;
        }
        .pb-pil-gembok { font-size: .72rem; color: #cbd5e1; }
        /* Warna baru muncul saat dipilih; sebelum admin memutuskan, tidak ada
           pilihan yang pantas terlihat seperti sudah dipilih. */
        .pb-pil-diajukan input:checked + span,
        .pb-pil-diproses input:checked + span { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
        .pb-pil-disetujui input:checked + span,
        .pb-pil-dana_dikirim input:checked + span { background: #f0fdf4; border-color: #86efac; color: #15803d; }
        .pb-pil-ditolak input:checked + span { background: #fef2f2; border-color: #fca5a5; color: #b91c1c; }
        /* Mulai 1200px .k-7 kembali jadi tujuh dari dua belas kolom, dan isinya
           tinggal ±480px — terukur. Tiga sebaris di situ memberi tiap pil 154px
           sementara "Sedang Diproses" butuh ±168px, jadi labelnya pecah dua
           baris dan tinggi pil dalam satu baris tidak lagi sama. Dua sebaris
           memberi 235px: satu baris, rata. Pil kelima melebar penuh supaya
           baris terakhir tidak berlubang. */
        @media (min-width: 1200px) {
            .pb-pilihan { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .pb-pil,
            .pb-pil:nth-child(4):nth-last-child(2) { grid-column: span 1; }
            .pb-pil:nth-child(5):nth-last-child(1) { grid-column: span 2; }
        }

        /* Di antara 992px dan 1199,98px kolomnya melebar penuh (.k-7 jadi span 12),
           jadi kelimanya muat sebaris tanpa satu label pun menyempit. Diukur:
           label terpanjang "Sedang Diproses" butuh ±148px, dan di lebar itu tiap
           kolom dapat 180–220px. */
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .pb-pilihan { grid-template-columns: repeat(5, minmax(0, 1fr)); }
            .pb-pil,
            .pb-pil:nth-child(4):nth-last-child(2),
            .pb-pil:nth-child(5):nth-last-child(1) { grid-column: span 1; }
        }
        @media (max-width: 575.98px) {
            .pb-pilihan { grid-template-columns: 1fr; }
            .pb-pil,
            .pb-pil:nth-child(4):nth-last-child(2),
            .pb-pil:nth-child(5):nth-last-child(1) { grid-column: span 1; }
        }

        /* Tombol WhatsApp: hijaunya terlihat tanpa harus di-hover, sama dengan
           lembar Cek Bukti Pembayaran. */
        .pb-tombol-wa { background: #16a34a; color: #fff; border-color: transparent; }
        .pb-tombol-wa i.bi { color: inherit; }
        @media (hover: hover) and (pointer: fine) {
            .pb-tombol-wa:hover { background: #15803d; color: #fff; border-color: transparent; }
        }

        /* ===== Kepala halaman =====
           Deret lencana di bawah judul, sebangun dengan .pt-lencana-kepala di
           detail Pesanan Toko. Aturan ini bukan hiasan: tanpa display:flex
           ketiga lencana jadi anak sebaris biasa, dan .dsb-hero-ket hanya
           mengatur jarak antar BARIS keterangan, bukan antar lencana — jadi
           ketiganya menempel tanpa sela. */
        .pb-lencana-kepala { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px; }

        @media (max-width: 767.98px) {
            /* Di bawah 768px dasbor memaksa tombol kepala berbagi satu baris
               lewat flex: 1 1 0. Anak flex bawaannya selebar isi terkecilnya,
               dan .dsb-tombol memakai white-space:nowrap — dengan tiga tombol,
               "Kirim Perhitungan" menjulur keluar kepala tanpa galat apa pun.
               Kisi dua lajur + min-width:0 memaksanya mengalah. */
            .pb-aksi-kepala { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }
            .pb-aksi-kepala > * {
                width: 100%; min-width: 0; justify-content: center;
                padding: 8px 9px; font-size: .78rem;
                /* .dsb-tombol dikunci height:44px + white-space:nowrap. Pada
                   lajur selebar separuh layar 390px, "Salin Perhitungan"
                   menyembul melewati tepi tombolnya sendiri — terbaca utuh,
                   tapi hurufnya duduk di luar kotak. Dibiarkan melipat dua
                   baris: tulisannya tetap utuh, dan tingginya ikut. */
                height: auto; min-height: 44px; white-space: normal; line-height: 1.2;
            }
            /* Perbuatan utamanya melebar penuh di baris bawah: sasaran
               sentuhnya paling besar, dan urutan bacanya tetap. */
            .pb-aksi-kepala > :last-child { grid-column: 1 / -1; }
        }
    </style>

    <div class="dsb">
        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        @if (empty($pembatalan))
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-x-circle"></i></span>
                            <p class="dsb-kosong-judul">Data pengajuan pembatalan tidak bisa ditampilkan.</p>
                            <p class="dsb-kosong-ket">
                                Mungkin sudah dihapus di Orcha, atau alamatnya salah ketik.
                            </p>
                            <a href="{{ route('admin.orcha.pembatalan') }}" wire:navigate class="dsb-tombol is-utama">
                                <i class="bi bi-arrow-left"></i><span>Kembali ke daftar</span>
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @else

            {{-- Kepala halaman disusun persis seperti detail Pesanan Toko:
                 judul, satu baris waktu, lalu deret lencana DI BAWAH judul —
                 bukan satu lencana yang berdiri sendirian di pojok kanan — dan
                 tombol perbuatan berjajar di sisi kanan kepala.

                 Lencana di pojok kanan membuat keadaan pengajuan terbaca
                 sebagai hiasan sudut, padahal ia hal pertama yang menentukan
                 apakah halaman ini masih perlu dikerjakan. --}}
            <header class="dsb-hero">
                <div class="dsb-hero-teks">
                    <h1 class="dsb-salam">{{ $pembatalan['nama_pemohon'] }}</h1>

                    <p class="dsb-hero-ket">
                        <span class="d-block">
                            <i class="bi bi-calendar3 me-1"></i>Diajukan
                            {{ \Carbon\Carbon::parse($pembatalan['dibuat_pada'])->locale('id')->translatedFormat('l, d F Y · H:i') }}
                        </span>
                        <span class="d-block pb-lencana-kepala">
                            {{-- Warnanya mengikuti statusnya sendiri, bukan dipetakan
                                 paksa ke tiga warna milik bukti pembayaran. Lima status
                                 pembatalan yang diperas jadi tiga membuat "Sedang
                                 Diproses" dan "Dana Dikirim" tampil dengan warna yang
                                 sama, padahal yang satu masih menunggu dikerjakan dan
                                 yang satu lagi sudah selesai. Aturannya hidup di partial
                                 gaya bersama; kelasnya sama dengan daftarnya supaya
                                 keduanya sewarna. --}}
                            <span class="dsb-lencana pb-status" data-status="{{ $pembatalan['status'] }}">
                                <i class="bi {{ $ikonStatus[$pembatalan['status']] ?? 'bi-circle' }}"></i>
                                {{ $pembatalan['status_label'] }}
                            </span>
                            <span class="dsb-lencana is-abu">
                                <i class="bi bi-hash"></i>{{ $pembatalan['kode_pendaftaran'] }}
                            </span>
                            <span class="dsb-lencana is-abu">
                                <i class="bi {{ ($pembatalan['jenis'] ?? '') === 'sewa_kendaraan' ? 'bi-truck' : 'bi-signpost-split' }}"></i>
                                {{ $pembatalan['jenis_label'] }}
                            </span>
                        </span>
                    </p>
                </div>

                {{-- Perbuatan, bukan keterangan — jadi tempatnya di kepala,
                     sejajar dengan tombol Kembali, sama seperti Pesanan Toko.

                     Sebelumnya keduanya berdiri di kartu "Tindakan" sendiri di
                     tengah halaman: satu pita setinggi kartu yang isinya cuma
                     dua tombol, menyela antara angka perhitungan dan data
                     pemohon yang seharusnya dibaca berurutan. --}}
                <div class="dsb-hero-aksi pb-aksi-kepala">
                    <a href="{{ route('admin.orcha.pembatalan') }}" wire:navigate
                        class="dsb-tombol is-lembut" style="--ikon: #64748b">
                        <i class="bi bi-arrow-left"></i><span>Kembali</span>
                    </a>

                    @if ($this->tautanWa())
                        {{-- Tombol salin berdiri sendiri, tidak hanya menumpang
                             di tombol WA. Bila emojinya berantakan di aplikasi
                             WhatsApp, inilah jalan yang pasti: menempel
                             memindahkan karakter yang sama persis. --}}
                        <button type="button" class="dsb-tombol is-lembut"
                            data-wa-pesan="{{ $this->pesanWa() }}"
                            title="Salin teks perhitungannya untuk ditempel di WhatsApp">
                            <i class="bi bi-clipboard"></i><span>Salin Perhitungan</span>
                        </button>

                        <a href="{{ $this->tautanWa() }}" target="_blank" rel="noopener"
                            class="dsb-tombol pb-tombol-wa"
                            title="Kirimkan perhitungan pengembaliannya ke pemohon lewat WhatsApp"
                            data-wa-pesan="{{ $this->pesanWa() }}">
                            <i class="bi bi-whatsapp"></i><span>Kirim Perhitungan</span>
                        </a>
                    @endif
                </div>
            </header>

            {{-- ============ PERHITUNGAN PENGEMBALIAN ============
                 Kartu tersendiri, dan yang pertama.

                 Inilah yang dibuka admin: berapa yang harus dikirim balik.
                 Berbagi kartu dengan identitas pengajuan membuat empat angka
                 terpenting di halaman ini terbaca sebagai keterangan tambahan
                 di bawah judul. --}}
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-calculator"></i></span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Perhitungan Pengembalian</h2>
                                    <span class="dsb-kartu-sub">Berapa yang harus dikirim balik, dan atas dasar apa.</span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            @if ($p)
                                <div class="pb-ringkas">
                                    @foreach ([
                                        ['Sudah dibayar', $p['dibayar_teks'], '', 'bi-cash-stack'],
                                        [$p['ditetapkan'] ? 'Potongan ditetapkan' : 'Potongan '.$p['persen'].'%',
                                            '− '.$p['potongan_teks'], 'is-potong', 'bi-scissors'],
                                        /*
                                         | "Seharusnya kembali", BUKAN "Dikembalikan".
                                         |
                                         | Kata lamanya berbentuk lampau: ia terbaca sebagai uang
                                         | yang SUDAH berangkat, padahal ini hitungan menurut
                                         | kebijakan dan belum tentu ada yang ditransfer. Di layar
                                         | yang sama ada angka kedua yang memang peristiwa (kartu
                                         | Pengembalian Dana), dan di layar Pendaftaran ada kartu
                                         | Uang Masuk yang barisnya memang bernama "Dikembalikan ke
                                         | pelanggan" — di sana artinya sungguh-sungguh sudah
                                         | kembali. Satu frasa untuk dua arti, di layar yang
                                         | dibuka bergantian oleh orang yang sama.
                                         */
                                        ['Seharusnya kembali', $p['kembali_teks'], $p['kembali'] > 0 ? 'is-kembali' : 'is-habis', 'bi-arrow-return-left'],
                                        ['Total biaya', $p['total_teks'], '', 'bi-receipt'],
                                    ] as [$label, $nilai, $rasa, $ikon])
                                        <div class="pb-sel {{ $rasa }}">
                                            <span class="pb-sel-lbl"><i class="bi {{ $ikon }}"></i>{{ $label }}</span>
                                            <span class="pb-sel-nil">{{ $nilai }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- PEMBATALAN SEBAGIAN.
                                     Angka yang paling menentukan keputusan ini dulu tidak ada di
                                     layar sama sekali: berapa ORANG yang dibatalkan. Yang
                                     terpampang justru "Jumlah peserta" milik pesanannya, dan itu
                                     terbaca sebagai jumlah yang batal. --}}
                                @if ($p['sebagian'] ?? false)
                                    <div class="pb-kotak is-sebagian pb-kotak-baris mt-3">
                                        <i class="bi bi-people-fill"></i>
                                        <span>
                                            <strong>Yang dibatalkan {{ $p['dibatalkan'] }} dari {{ $p['peserta'] }} peserta.</strong>
                                            Bagian {{ $p['dibatalkan'] }} orang itu {{ $p['bagian_teks'] }};
                                            {{ $p['sisa_tagihan_teks'] }} sisanya tetap jadi tagihan
                                            {{ $p['peserta'] - $p['dibatalkan'] }} orang yang berangkat, jadi tidak
                                            ikut dikembalikan.
                                            <br>
                                            Pesanannya <strong>tidak ditandai batal</strong> — sesuaikan jumlah
                                            pesertanya jadi {{ $p['peserta'] - $p['dibatalkan'] }} di layar pesanan,
                                            supaya tagihan dan kuotanya ikut benar.
                                        </span>
                                    </div>
                                @endif

                                <div class="pb-kotak mt-3">
                                    <span class="dsb-label">
                                        <i class="bi bi-calculator"></i> Dasar perhitungan
                                    </span>
                                    <div class="mt-1">
                                        @if ($p['sebagian'] ?? false)
                                            <strong>{{ $p['batas'] }}</strong> — potongan {{ $p['persen'] }}% dari
                                            {{ $p['bagian_teks'] }}, yaitu bagian {{ $p['dibatalkan'] }} dari
                                            {{ $p['peserta'] }} peserta atas total biaya {{ $p['total_teks'] }}.
                                        @else
                                            <strong>{{ $p['batas'] }}</strong> — potongan {{ $p['persen'] }}% dari total biaya
                                            {{ $p['total_teks'] }}, dibatasi sebesar pembayaran yang sudah masuk.
                                        @endif
                                        @if ($p['lewat'])
                                            Waktu mulainya sudah lewat, jadi dihitung sebagai tidak datang tanpa kabar.
                                        @endif
                                    </div>
                                    <div class="dsb-label-ket mt-1">
                                        Angka ini perkiraan menurut kebijakan. Periksa dulu biaya yang sudah
                                        terlanjur dikeluarkan sebelum menetapkannya.
                                    </div>
                                </div>
                            @else
                                <div class="pb-kotak is-awas pb-kotak-baris">
                                    <i class="bi bi-exclamation-circle"></i>
                                    <span>
                                        Perkiraan belum bisa dihitung — pesanannya tidak ditemukan atau belum punya
                                        tanggal mulai. Cocokkan kodenya dengan pemohon lebih dulu.
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>


            <section class="dsb-bagian">
                <div class="dsb-rak">
                    {{-- ============ PEMOHON ============ --}}
                    <div class="dsb-kartu k-6">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #2b7fb8"><i class="bi bi-person-lines-fill"></i></span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Pemohon</h2>
                                    <span class="dsb-kartu-sub">Siapa yang mengajukan, dan alasannya.</span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            <div class="dsb-data">
                                @foreach ([
                                    ['bi-person-badge', 'Nama pemohon', $pembatalan['nama_pemohon']],
                                    ['bi-whatsapp', 'WhatsApp', $pembatalan['whatsapp']],
                                    ['bi-envelope', 'Email', $pembatalan['email'] ?: '—'],
                                    ['bi-chat-left-text', 'Alasan', $pembatalan['alasan_label']],
                                ] as [$ikon, $label, $nilai])
                                    <div class="dsb-data-baris">
                                        <span class="dsb-data-label"><i class="bi {{ $ikon }}"></i>{{ $label }}</span>
                                        <span class="dsb-data-nilai">{{ $nilai }}</span>
                                    </div>
                                @endforeach
                            </div>

                            @if ($pembatalan['penjelasan'])
                                <div class="mt-3">
                                    <span class="dsb-label">Penjelasan pemohon</span>
                                    <div class="pb-kutip mt-1">{{ $pembatalan['penjelasan'] }}</div>
                                </div>
                            @endif

                            {{-- Nama pemohon dan nama pemesan tidak selalu sama, dan
                                 perbedaannya perlu diperiksa sebelum dana dikirim. --}}
                            @if ($pesanan && $pesanan['nama'] !== $pembatalan['nama_pemohon'])
                                <div class="pb-kotak is-bahaya mt-3">
                                    <span class="dsb-label" style="color:#b91c1c">
                                        <i class="bi bi-exclamation-triangle-fill"></i> Nama pemohon berbeda dari pemesan
                                    </span>
                                    <div class="mt-1">
                                        Pemesannya <strong>{{ $pesanan['nama'] }}</strong>, sedangkan yang mengajukan
                                        <strong>{{ $pembatalan['nama_pemohon'] }}</strong>. Pastikan pengajuan ini
                                        memang dari pihak yang berhak sebelum dana dikirim.
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- ============ REKENING ============ --}}
                    <div class="dsb-kartu k-6">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #64748b"><i class="bi bi-bank"></i></span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Rekening Pengembalian</h2>
                                    <span class="dsb-kartu-sub">Ke mana dananya dikirim balik.</span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            <div class="dsb-data">
                                @foreach ([
                                    ['bi-bank', 'Bank', $rekening['bank'] ?? '—'],
                                    ['bi-credit-card-2-front', 'Nomor rekening', $rekening['nomor'] ?? '—'],
                                    ['bi-person-badge', 'Atas nama', $rekening['atas_nama'] ?? '—'],
                                ] as [$ikon, $label, $nilai])
                                    <div class="dsb-data-baris">
                                        <span class="dsb-data-label"><i class="bi {{ $ikon }}"></i>{{ $label }}</span>
                                        <span class="dsb-data-nilai">{{ $nilai }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="pb-kotak pb-kotak-baris mt-3">
                                <i class="bi bi-shield-check"></i>
                                <span>
                                    Dana hanya dikirim ke rekening atas nama pemesan yang melakukan pembayaran.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ============ BUKTI PEMBAYARAN ============
                 Riwayat pembayaran = dasar angka yang dikirim balik. Bukti yang
                 masih menunggu ditandai, karena memutuskannya akan mengubah
                 perhitungan di atas. --}}
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #16a34a"><i class="bi bi-cash-coin"></i></span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Bukti Pembayaran</h2>
                                    <span class="dsb-kartu-sub">Uang yang sudah masuk — dasar besarnya pengembalian.</span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            @forelse ($pembatalan['pembayaran'] ?? [] as $bayar)
                                <div class="pb-bayar {{ $bayar['status'] === 'menunggu' ? 'is-menunggu' : '' }}">
                                    <div>
                                        <span class="pb-bayar-nominal">{{ $bayar['nominal_formatted'] }}</span>
                                        <span class="pb-bayar-ket">
                                            {{ $bayar['jenis_label'] }} ·
                                            {{ $bayar['bank_pengirim'] }} a.n. {{ $bayar['atas_nama_pengirim'] }} ·
                                            {{ $tgl($bayar['tanggal_transfer']) ?: '—' }}
                                        </span>
                                        @if ($bayar['catatan_admin'])
                                            <span class="pb-bayar-ket">{{ $bayar['catatan_admin'] }}</span>
                                        @endif
                                    </div>

                                    <div class="pb-bayar-kanan">
                                        <span class="dsb-lencana {{ ['menunggu' => 'is-kuning', 'diterima' => 'is-hijau', 'ditolak' => 'is-merah'][$bayar['status']] ?? 'is-abu' }}">
                                            {{ $bayar['status_label'] }}
                                        </span>

                                        @if ($bayar['bukti'])
                                            <button type="button" class="dsb-tabel-btn" style="--c: #0284c7"
                                                title="Lihat bukti transfer"
                                                aria-label="Lihat bukti transfer {{ $bayar['atas_nama_pengirim'] }}"
                                                data-bukti="{{ $tautanBukti($bayar['bukti']) }}"
                                                data-bukti-keterangan="{{ $pembatalan['kode_pendaftaran'] }} · {{ $bayar['nominal_formatted'] }} · {{ $bayar['bank_pengirim'] }}">
                                                <i class="bi bi-receipt"></i>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="dsb-kosong">
                                    <span class="dsb-kosong-ikon"><i class="bi bi-cash-coin"></i></span>
                                    <p class="dsb-kosong-judul">Belum ada bukti pembayaran untuk kode ini</p>
                                    <p class="dsb-kosong-ket">
                                        Tanpa uang yang masuk, tidak ada yang perlu dikembalikan.
                                    </p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>

            {{-- ============ PESANAN YANG DIBATALKAN ============ --}}
            @if ($pesanan)
                <section class="dsb-bagian">
                    <div class="dsb-rak">
                        <div class="dsb-kartu k-12">
                            <div class="dsb-kartu-kepala">
                                <div class="dsb-kartu-kepala-kiri">
                                    <span class="dsb-ikon is-kecil" style="--c: #d97706">
                                        <i class="bi {{ $pesanan['jenis'] === 'sewa_kendaraan' ? 'bi-truck' : 'bi-signpost-split' }}"></i>
                                    </span>
                                    <div>
                                        <h2 class="dsb-kartu-judul">Pesanan yang Dibatalkan</h2>
                                        <span class="dsb-kartu-sub">
                                            @if ($p['sebagian'] ?? false)
                                                Tetap berjalan — yang dibatalkan hanya sebagian pesertanya.
                                            @else
                                                Yang ikut ditandai batal bila pengajuan ini disetujui.
                                            @endif
                                        </span>
                                    </div>
                                </div>

                                <span class="dsb-lencana {{ $pesanan['status'] === 'batal' ? 'is-merah' : 'is-hijau' }}">
                                    {{ $pesanan['status_label'] }}
                                </span>
                            </div>

                            <div class="dsb-kartu-isi">
                                <div class="dsb-data">
                                    @foreach (array_filter([
                                        ['bi-person-circle', 'Pemesan', $pesanan['nama']],
                                        [$pesanan['jenis'] === 'sewa_kendaraan' ? 'bi-truck' : 'bi-signpost-split',
                                            $pesanan['jenis'] === 'sewa_kendaraan' ? 'Kendaraan' : 'Paket',
                                            $pesanan['keterangan'] ?: '—'],
                                        ['bi-calendar-event',
                                            $pesanan['jenis'] === 'sewa_kendaraan' ? 'Mulai sewa' : 'Tanggal berangkat',
                                            $pesanan['mulai']
                                                ? \Carbon\Carbon::parse($pesanan['mulai'])->locale('id')->translatedFormat($pesanan['jenis'] === 'sewa_kendaraan' ? 'j M Y, H:i' : 'j M Y')
                                                : 'Menyusul'],
                                        $pesanan['jenis'] === 'sewa_kendaraan'
                                            ? ['bi-clock-history', 'Lama sewa', $pesanan['durasi_label'] ?: '—']
                                            /*
                                             | Barisnya menyebut BERAPA YANG BATAL, bukan cuma
                                             | jumlah peserta pesanannya. Sebelumnya di sini
                                             | tertulis "2 orang" — jumlah peserta — tepat di layar
                                             | yang memutuskan berapa uang kembali, dan itu terbaca
                                             | sebagai jumlah yang dibatalkan. Angka yang paling
                                             | menentukan keputusan ini tidak ada di layar sama
                                             | sekali sebelum ini.
                                             */
                                            : ['bi-people', 'Peserta',
                                                ($p['sebagian'] ?? false)
                                                    ? $p['dibatalkan'].' dari '.$pesanan['jumlah_peserta'].' orang dibatalkan'
                                                    : $pesanan['jumlah_peserta'].' orang — seluruhnya dibatalkan'],
                                    ]) as [$ikon, $label, $nilai])
                                        <div class="dsb-data-baris">
                                            <span class="dsb-data-label"><i class="bi {{ $ikon }}"></i>{{ $label }}</span>
                                            <span class="dsb-data-nilai">{{ $nilai }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Status pesanan berubah sendiri hanya ketika pembatalannya
                                     disetujui. Selama masih diajukan, pesanannya sengaja
                                     dibiarkan berjalan — tim masih boleh menolak. --}}
                                {{-- Pembatalan SEBAGIAN tidak membatalkan pesanannya, dan itu
                                     disengaja — tanpa pengecualian ini peringatan di bawah menyala
                                     pada tiap pembatalan sebagian dan menyuruh admin "menyelaraskan"
                                     sesuatu yang sudah benar. Admin yang menurutinya akan
                                     membatalkan pesanan orang yang tetap berangkat. --}}
                                @if ($pesanan['status'] !== 'batal'
                                    && ! ($p['sebagian'] ?? false)
                                    && in_array($pembatalan['status'], ['disetujui', 'dana_dikirim']))
                                    <div class="pb-kotak is-awas mt-3">
                                        Pembatalan sudah disetujui tetapi pesanannya belum tercatat batal.
                                        Simpan ulang statusnya untuk menyelaraskan.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            {{-- ============ TINDAK LANJUT ============ --}}
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    {{-- ===== PENGEMBALIAN DANA =====

                         Kartu tersendiri, dan letaknya SEBELUM Tindak Lanjut dengan
                         sengaja: urutan bacanya jadi hitung → transfer → putuskan
                         statusnya. Status "Dana dikirim" ditolak Orcha selama kartu ini
                         belum diisi, jadi menaruhnya sesudah Tindak Lanjut berarti admin
                         membaca penolakan lebih dulu dan baru mencari tempat mengisinya.

                         Dipisahkan dari potongan karena keduanya hal yang berbeda:
                         potongan adalah niat dan boleh berubah berkali-kali, ini
                         peristiwa — uang yang sudah berangkat. --}}
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-cash-stack"></i></span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Pengembalian Dana</h2>
                                    <span class="dsb-kartu-sub">{{ $dititipkan
                                        ? 'Dananya disimpan jadi titipan — tidak ada uang yang berpindah rekening.'
                                        : 'Berapa yang benar-benar ditransfer, kapan, dan buktinya.' }}</span>
                                </div>
                            </div>

                            @if ($kembali['tercatat'] ?? false)
                                {{-- Lencananya menyebut MANA dari dua cara yang terjadi.
                                     "Sudah tercatat" saja membuat admin berikutnya mengira
                                     uangnya sudah ditransfer, lalu mencari mutasi yang
                                     memang tidak akan pernah ada. --}}
                                <span class="pb-lencana-tercatat">
                                    <i class="bi {{ $dititipkan ? 'bi-piggy-bank-fill' : 'bi-patch-check-fill' }}"></i>
                                    {{ $dititipkan ? 'Disimpan jadi titipan' : 'Sudah tercatat' }}
                                </span>
                            @endif
                        </div>

                        <div class="dsb-kartu-isi">
                            {{-- Jejak yang sudah ada ditampilkan UTUH sebelum isiannya.

                                 Yang ditanyakan berbulan-bulan kemudian selalu empat hal
                                 yang sama — berapa, kapan, buktinya mana, siapa yang
                                 memutuskan — dan tanpa menampilkan keempatnya di satu
                                 tempat, jawabannya dicari ke jejak audit yang bisa
                                 terpangkas prune. --}}
                            @if ($kembali['tercatat'] ?? false)
                                <div class="pb-jejak">
                                    <div class="pb-jejak-butir">
                                        <span class="dsb-label">{{ $dititipkan ? 'Disimpan jadi titipan' : 'Sudah ditransfer' }}</span>
                                        <strong class="pb-jejak-angka">{{ $kembali['nominal_teks'] ?? '—' }}</strong>
                                    </div>

                                    <div class="pb-jejak-butir">
                                        <span class="dsb-label">{{ $dititipkan ? 'Tanggal dicatat' : 'Tanggal transfer' }}</span>
                                        <strong>{{ $tgl($kembali['pada'] ?? null, 'j F Y') ?? '—' }}</strong>
                                    </div>

                                    <div class="pb-jejak-butir">
                                        <span class="dsb-label">Dicatat oleh</span>
                                        <strong>{{ $kembali['dicatat_oleh'] ?: 'tidak diketahui' }}</strong>
                                    </div>

                                    <div class="pb-jejak-butir">
                                        <span class="dsb-label">{{ $dititipkan ? 'Di mana uangnya' : 'Bukti transfer' }}</span>
                                        @if ($dititipkan)
                                            {{-- Tidak ada bukti transfer untuk ditampilkan, dan
                                                 tidak akan pernah ada. Yang menggantikannya jalan
                                                 ke tempat uangnya sekarang berada — tanpa itu
                                                 admin mencari buktinya sampai menyerah. --}}
                                            <a href="{{ route('admin.orcha.saldo', ['cari' => $pembatalan['kode_pendaftaran'] ?? '']) }}"
                                                class="dsb-tombol is-lembut">
                                                <i class="bi bi-piggy-bank"></i><span>Lihat titipannya</span>
                                            </a>
                                        @elseif ($kembali['bukti'] ?? null)
                                            {{-- Dibuka dengan cara yang SAMA seperti bukti bayar di
                                                 kartu di atasnya. Dulu yang ini tautan ke tab baru
                                                 sementara yang itu pratinjau dalam halaman: dua
                                                 gerakan berbeda untuk hal yang sama, berjarak satu
                                                 kartu, di layar yang dipakai orang yang sama. --}}
                                            @if ($buktiGambar($kembali['bukti']))
                                                <button type="button" class="dsb-tombol is-lembut"
                                                    data-bukti="{{ $tautanBukti($kembali['bukti']) }}"
                                                    data-bukti-keterangan="{{ $pembatalan['kode_pendaftaran'] }} · {{ $kembali['nominal_teks'] }} · {{ $tgl($kembali['pada'] ?? null, 'j F Y') }}">
                                                    <i class="bi bi-receipt"></i><span>Lihat bukti</span>
                                                </button>
                                            @else
                                                <a href="{{ $tautanBukti($kembali['bukti']) }}" target="_blank" rel="noopener"
                                                    class="dsb-tombol is-lembut">
                                                    <i class="bi bi-filetype-pdf"></i><span>Buka PDF</span>
                                                </a>
                                            @endif
                                        @else
                                            {{-- Rp 0 tidak punya transfer untuk dibuktikan, dan itu
                                                 disebut apa adanya — bukan dibiarkan kosong lalu
                                                 terbaca sebagai bukti yang hilang. --}}
                                            <strong>{{ (int) ($kembali['nominal'] ?? 0) === 0 ? 'Tidak ada transfer' : '—' }}</strong>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div class="dsb-rak pb-medan-rak">
                                <div class="k-4">
                                    <div class="dsb-medan">
                                        {{-- "Yang sudah ditransfer", bukan "Nominal yang
                                             ditransfer": yang membedakannya dari angka di kartu
                                             Tindak Lanjut bukan kata "nominal" melainkan kata
                                             SUDAH. Keduanya rupiah, keduanya tentang pengembalian
                                             yang sama, dan nilainya sering berbeda — biaya admin
                                             bank, transfer yang dicicil, transfer yang baru
                                             berangkat tiga hari kemudian. --}}
                                        <label class="dsb-label" for="pb-nominal-kembali">
                                            Yang sudah ditransfer
                                        </label>
                                        <div class="orcha-rupiah">
                                            <input type="text" id="pb-nominal-kembali" inputmode="numeric"
                                                class="dsb-isian" wire:model.blur="nominalKembali">
                                        </div>
                                        {{-- Pil, bukan tulisan kelabu telanjang.

                                             .ob-ket — bentuk yang sama dengan keterangan di
                                             borang catat-pembayaran dan di Daftarkan Rombongan.
                                             Tiga rupa berbeda untuk satu jenis kalimat membuat
                                             yang satu terbaca sebagai sesuatu yang lain, dan
                                             tintanya #475569 (6,3:1), bukan --dsb-redup yang
                                             hanya 4,05:1 — ini teks terkecil di kartunya. --}}
                                        {{-- Keterangannya menyebut ANGKA KEBIJAKANNYA, bukan
                                             cuma batas atas yang paling longgar.

                                             Sebelum ini yang tertulis di sini hanya "tidak boleh
                                             melebihi yang pernah dibayar" — batas yang hampir
                                             tidak pernah mengikat. Tangga di
                                             /kebijakan-pengembalian tetap dihitung, ditampilkan di
                                             kartu Tindak Lanjut, lalu tidak disebut lagi di tempat
                                             angkanya benar-benar diketik. Admin mengetik di sini,
                                             dan di sinilah dasarnya harus terbaca. --}}
                                        <div class="ob-ket">
                                            <i class="bi bi-info-circle"></i>
                                            <span>
                                                @if ($this->batasKebijakan() !== null)
                                                    Menurut kebijakan ({{ $pembatalan['perkiraan']['batas'] ?? '—' }},
                                                    potongan {{ (int) ($pembatalan['perkiraan']['persen'] ?? 0) }}%),
                                                    yang kembali paling banyak
                                                    <strong class="pb-batas-kebijakan">{{ $pembatalan['perkiraan']['kembali_kebijakan_teks'] ?? '—' }}</strong>.
                                                    Boleh dilebihkan bila ada alasannya.
                                                @else
                                                    Tidak boleh melebihi yang pernah dibayar pelanggan.
                                                    Isi <strong>0</strong> bila potongannya sebesar seluruh pembayaran.
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="k-4">
                                    <div class="dsb-medan">
                                        <label class="dsb-label" for="pb-tanggal-kembali">
                                            Tanggal transfer <span class="pb-wajib" aria-hidden="true">*</span>
                                            <span class="visually-hidden">(wajib diisi)</span>
                                        </label>
                                        <input type="date" id="pb-tanggal-kembali" class="dsb-isian"
                                            wire:model="tanggalKembali">
                                        {{-- Keterangan yang BUKAN basa-basi pengisi lubang.

                                             Dua kolom tetangganya punya keterangan dua baris dan
                                             yang ini dulu tidak punya sama sekali — petak kosong
                                             selebar sepertiga kartu, tepat di tengah barisnya.
                                             Tapi yang ditulis di sini memang perlu ditulis:
                                             tanggal keputusan dan tanggal uang berangkat sering
                                             berjarak berhari-hari, dan yang dipakai Orcha untuk
                                             menghitung lama pengembalian yang kedua. --}}
                                        <div class="ob-ket">
                                            <i class="bi bi-info-circle"></i>
                                            <span>
                                                Tanggal uang benar-benar keluar dari rekening kami —
                                                bukan tanggal pengajuannya disetujui.
                                            </span>
                                        </div>
                                        @error('tanggalKembali')
                                            <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="k-4">
                                    <div class="dsb-medan">
                                        <span class="dsb-label" id="pb-bukti-kembali-label">Bukti transfer</span>
                                        {{-- Kotak unggah GLOBAL, bukan input berkas apa adanya
                                             dan bukan lagi partial unggah-bukti.

                                             Yang berdiri di sini mula-mula tombol kelabu "Choose
                                             File" dengan "no file selected" di sebelahnya: satu-
                                             satunya kendali di kartu ini yang rupanya ditentukan
                                             peramban, satu-satunya yang berbahasa Inggris, dan
                                             satu-satunya yang tidak setinggi .dsb-isian.

                                             Komponen ini menambahkan empat hal yang tidak pernah
                                             ada di panel ini: persen + bilah + perkiraan waktu,
                                             "Coba lagi" yang MENYAMBUNG dari byte terakhir, keping
                                             hasil yang menyebut jenis dan ukuran berkasnya, dan
                                             pemeriksaan keutuhan isi. Layar inilah yang paling
                                             membutuhkannya: buktinya difoto di jalan, diunggah
                                             dari HP, dan nominalnya tidak bisa dicatat tanpa
                                             buktinya ikut masuk. --}}
                                        <x-unggah
                                            medan="buktiKembali"
                                            :berkas="$buktiKembali"
                                            buang="buangBuktiKembali"
                                            terima=".jpg,.jpeg,.png,.webp,.pdf"
                                            sebutan="berkas"
                                            ajakan="Pilih bukti transfer" />
                                        <div class="ob-ket">
                                            <i class="bi bi-paperclip"></i>
                                            <span>
                                                JPG, PNG, WEBP, atau PDF — paling besar 5 MB.
                                                Wajib bila nominalnya di atas nol.
                                            </span>
                                        </div>
                                        @error('buktiKembali')
                                            <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- ===== Alasan melampaui kebijakan =====

                                 Hanya muncul saat angkanya benar-benar melampaui. Medan yang
                                 selalu berdiri di sana akan diisi "sesuai kesepakatan" setiap
                                 kali, lalu berhenti berarti pada yang sungguh perlu dibaca —
                                 persis seperti bintang wajib pada medan yang sebenarnya
                                 nullable.

                                 Bintangnya ikut muncul BERSAMA medannya, bukan sebelum: ini
                                 wajib BERSYARAT, dan syaratnya baru aktif di sini.

                                 Warnanya kuning (.pb-kotak.is-awas sebelahnya), bukan merah:
                                 melampaui kebijakan BUKAN kesalahan — kebijakannya sendiri
                                 menyebut pembatalan dari pihak kami, unit rusak tanpa
                                 pengganti, dan kesepakatan menjadwal ulang. Yang merah di sini
                                 akan terbaca sebagai larangan, dan admin yang menghadapi
                                 larangan palsu mencari jalan memutarnya. --}}
                            @if ($this->perluAlasan())
                                <div class="dsb-medan pb-alasan-lebih">
                                    <label class="dsb-label" for="pb-alasan-lebih">
                                        Kenapa dilebihkan dari kebijakan?
                                        <span class="pb-wajib" aria-hidden="true">*</span>
                                        <span class="visually-hidden">(wajib diisi)</span>
                                    </label>
                                    <textarea id="pb-alasan-lebih" rows="2" class="dsb-isian"
                                        wire:model.blur="alasanLebih"
                                        placeholder="Mis. tripnya kami batalkan sendiri karena cuaca ekstrem"></textarea>
                                    <div class="ob-ket">
                                        <i class="bi bi-journal-text"></i>
                                        <span>
                                            Tersimpan di pengajuan ini dan di jejak auditnya.
                                            Yang membacanya nanti biasanya orang lain, berbulan-bulan
                                            kemudian — tulis yang cukup untuk dimengerti tanpa bertanya.
                                        </span>
                                    </div>
                                    @error('alasanLebih')
                                        <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
                                    @enderror
                                </div>
                            @endif

                            {{-- Alasan yang SUDAH tersimpan tetap terbaca sesudah halaman
                                 dimuat ulang. Tanpa ini pengecualian yang pernah diputuskan
                                 hilang dari layar dan hanya ada di dalam tabel — dan yang
                                 membuka pembatalan itu enam bulan kemudian melihat angka yang
                                 menyimpang tanpa satu kata pun penjelasnya. --}}
                            @if (filled($pembatalan['alasan_di_luar_kebijakan'] ?? null))
                                <div class="pb-kotak is-awas pb-alasan-tersimpan">
                                    <i class="bi bi-journal-text"></i>
                                    <span>
                                        <strong>Dilebihkan dari kebijakan.</strong>
                                        {{ $pembatalan['alasan_di_luar_kebijakan'] }}
                                    </span>
                                </div>
                            @endif

                            {{-- Peringatannya HILANG begitu tercatat.

                                 Dibiarkan tergambar, ia berbunyi "ditolak selama ketiganya
                                 belum tercatat" tepat di bawah jejak yang menunjukkan
                                 ketiganya SUDAH tercatat — dan peringatan yang menyangkal
                                 apa yang terlihat di layar yang sama membuat orang berhenti
                                 memercayai peringatan berikutnya. --}}
                            {{-- Kabar dan tombolnya SEBARIS selama muat.

                                 Dulu dua baris bertumpuk: pita selebar kartu, lalu tombol
                                 ±230px sendirian di bawahnya — dan di 1280 itu
                                 meninggalkan petak kosong selebar enam ratusan piksel di
                                 kanan tombol, tepat di dasar kartu. Yang menutupnya bukan
                                 lebar tombolnya, melainkan kabar yang pindah ke sebelahnya.

                                 flex-wrap + basis 320px, BUKAN media query: yang menentukan
                                 muat atau tidak lebar KARTUNYA, dan kartu ini duduk di
                                 lebar yang berbeda-beda tergantung kolom di sebelahnya.
                                 Titik putus yang diketik akan benar di satu layar dan
                                 salah di layar berikutnya. --}}
                            <div class="pb-kaki">
                                @if ($kembali['tercatat'] ?? false)
                                    <div class="pb-kotak is-kabar pb-kotak-baris">
                                        <i class="bi bi-info-circle"></i>
                                        <span>
                                            Menyimpan lagi akan <strong>menimpa</strong> catatan di atas.
                                            Catatan lama tidak disimpan di mana pun — yang tersisa hanya
                                            jejak auditnya.
                                        </span>
                                    </div>
                                @else
                                    <div class="pb-kotak is-awas pb-kotak-baris">
                                        <i class="bi bi-shield-exclamation"></i>
                                        <span>
                                            Status <strong>Dana dikirim</strong> ditolak selama ketiganya belum tercatat.
                                            Pengembalian tanpa angka dan bukti tidak bisa dibantahkan saat
                                            pelanggan menagih untuk kedua kalinya.
                                        </span>
                                    </div>
                                @endif

                                <button type="button" class="dsb-tombol is-utama"
                                    wire:click="catatPengembalian" wire:target="catatPengembalian,buktiKembali"
                                    wire:loading.attr="disabled">
                                    {{-- Labelnya menyebut yang benar-benar terjadi. "Catat" di
                                         atas catatan yang sudah ada menyembunyikan bahwa
                                         tekanannya MENIMPA, bukan menambah. --}}
                                    <span wire:loading.remove wire:target="catatPengembalian,buktiKembali" class="orcha-ikon-teks">
                                        <i class="bi bi-cash-stack"></i>
                                        {{ ($kembali['tercatat'] ?? false) ? 'Perbarui Catatan' : 'Catat Pengembalian' }}
                                    </span>
                                    <span wire:loading wire:target="catatPengembalian,buktiKembali" class="orcha-ikon-teks">
                                        <span class="dsb-putar is-kecil" aria-hidden="true"></span> Menyimpan…
                                    </span>
                                </button>
                            </div>

                            {{-- ===== Titipkan saja, jangan transfer =====

                                 Pilihan yang selama ini ada di dunia nyata tetapi tidak ada di
                                 layar: pelanggan yang membatalkan satu trip sering langsung
                                 menanyakan trip berikutnya, dan uangnya lebih baik tinggal
                                 daripada bolak-balik lewat bank. Tanpa jalur ini admin membuka
                                 layar Titipan Saldo lalu mengetik ulang nama, nomor, kode, dan
                                 nominal — empat medan yang semuanya sudah terpampang di sini.

                                 Hanya muncul bila memang ada yang bisa dititipkan, dan hanya
                                 selama transfernya BELUM dicatat: menawarkan menitipkan uang
                                 yang sudah berangkat adalah tawaran untuk mencatatnya dua kali. --}}
                            @if (! ($kembali['tercatat'] ?? false) && 1000 <= $this->kembaliSekarang())
                                <div class="pb-titip">
                                    <div class="pb-kotak pb-kotak-baris">
                                        <i class="bi bi-piggy-bank"></i>
                                        <span>
                                            Pelanggan tidak mau ditransfer dan memilih uangnya disimpan
                                            untuk pesanan berikutnya? Catat sebagai <strong>titipan
                                            saldo</strong> — nominalnya ikut yang di atas, dan statusnya
                                            TIDAK ikut naik jadi Dana Dikirim karena memang tidak ada
                                            dana yang dikirim.
                                        </span>
                                    </div>

                                    <button type="button" class="dsb-tombol is-lembut pcek-konfirmasi"
                                        data-action="titipkanSaldo"
                                        data-title="Titipkan {{ $rp($this->kembaliSekarang()) }} untuk {{ $pembatalan['nama_pemohon'] ?? 'pelanggan ini' }}?"
                                        data-text="Uangnya tetap di kas kami dan tercatat sebagai titipan atas nomor WhatsApp pelanggan. Bisa dipakai di pesanan berikutnya, dan bisa dihapus lagi dari layar Titipan Saldo."
                                        data-confirm="Ya, titipkan" data-icon="question">
                                        <i class="bi bi-piggy-bank"></i><span>Titipkan saldonya</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: #16a34a"><i class="bi bi-check2-square"></i></span>
                                <div>
                                    <h2 class="dsb-kartu-judul">Tindak Lanjut</h2>
                                    <span class="dsb-kartu-sub">Tetapkan potongannya, lalu putuskan pengajuannya.</span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            {{-- Dua kolom: kiri menghitung, kanan memutuskan.
                                 Sebelumnya seluruh panel ini menumpuk di kolom kanan yang
                                 sempit — pilihan statusnya patah jadi dua baris,
                                 keterangannya berdesakan, dan kolom kiri berakhir jauh
                                 lebih pendek sehingga separuh halaman kosong. --}}
                            <div class="dsb-rak pb-tl-rak">
                                <div class="k-5 pb-tl-kiri">
                                    {{-- Hitung manual.

                                         Usulan kebijakan sudah terisi supaya admin melanjutkan,
                                         bukan menaksir dari nol. Tapi sistem tidak tahu segalanya:
                                         tiket masuk yang sudah dibayarkan ke pihak ketiga tidak bisa
                                         ditarik, dan ada kelonggaran yang memang layak diberikan
                                         ketika alasannya musibah. Yang memutuskan tetap manusia. --}}
                                    @if ($p)
                                        <div class="dsb-medan">
                                            <label class="dsb-label" for="pb-potongan">Potongan yang ditetapkan</label>
                                            <div class="orcha-rupiah">
                                                {{-- data-dibayar dan data-tersimpan dipakai skrip di bawah untuk
                                                     menghitung ulang angka pengembalian sambil admin mengetik.
                                                     wire:model tetap .blur: mengirim tiap ketikan ke server akan
                                                     menulis ulang isian di tengah pengetikan dan memindahkan
                                                     kursor. --}}
                                                <input type="text" id="pb-potongan" inputmode="numeric" class="dsb-isian"
                                                    wire:model.blur="potongan"
                                                    data-potongan
                                                    data-dibayar="{{ (int) ($p['dapat_dikembalikan'] ?? $p['dibayar']) }}"
                                                    data-tersimpan="{{ (int) ($pembatalan['potongan_ditetapkan'] ?? $p['usulan']) }}">
                                            </div>
                                        </div>

                                        {{-- Pil, bukan tulisan kelabu telanjang — sebangun dengan
                                             keterangan medan di kartu Pengembalian Dana tepat di
                                             atasnya. Tintanya #475569 (6,3:1), bukan --dsb-redup
                                             yang hanya 4,05:1; angka usulan kebijakan adalah
                                             titik tolak keputusan uang, bukan hiasan. --}}
                                        <div class="pb-usulan">
                                            <div class="ob-ket">
                                                <i class="bi bi-lightbulb"></i>
                                                <span>
                                                    Usulan kebijakan: <strong>{{ $p['usulan_teks'] }}</strong>
                                                    ({{ $p['persen'] }}% dari total)
                                                </span>
                                            </div>
                                            <button type="button" class="dsb-tombol is-lembut"
                                                wire:click="$set('potongan', '{{ number_format($p['usulan'], 0, ',', '.') }}')">
                                                <i class="bi bi-arrow-counterclockwise"></i><span>Pakai usulan</span>
                                            </button>
                                        </div>

                                        {{-- Memakai SISA tinggi kolomnya, bukan setinggi isinya.

                                             Kolom kanan memuat lima pil status, kotak catatan tiga
                                             baris, dan keterangannya — jauh lebih tinggi daripada
                                             kolom ini. Terpotret: petak putih ±350px di bawah kotak
                                             ini, sepertiga lebar kartu, tanpa satu pun galat. Yang
                                             mengisinya angka pengembalian itu sendiri — angka yang
                                             memang paling pantas besar di kartu ini. --}}
                                        <div class="pb-kembali-kotak {{ $this->kembaliSekarang() > 0 ? 'lunas' : 'sisa' }}"
                                            data-kotak-kembali>
                                            <span class="dsb-label">
                                                <i class="bi bi-arrow-return-left"></i> Seharusnya kembali
                                                {{-- Selalu ada di HTML, disembunyikan bila tidak perlu:
                                                     skrip di halaman menyalakannya sambil admin mengetik,
                                                     tanpa menunggu jawaban server. --}}
                                                <span class="pb-belum-simpan" data-lencana-belum {{ $this->belumTersimpan() ? '' : 'hidden' }}>belum tersimpan</span>
                                            </span>
                                            <span class="pb-kembali-angka" data-angka-kembali>
                                                Rp {{ number_format($this->kembaliSekarang(), 0, ',', '.') }}
                                            </span>
                                        </div>

                                        @if ($this->belumTersimpan())
                                            <div class="pb-kotak is-awas pb-kotak-baris mt-2">
                                                <i class="bi bi-exclamation-circle"></i>
                                                <span>
                                                    Angka ini belum tersimpan. Yang tercatat di Orcha masih
                                                    <strong>{{ $rp((int) ($pembatalan['potongan_ditetapkan'] ?? $p['usulan'])) }}</strong>,
                                                    dan itulah yang dipakai pesan ke pelanggan.
                                                </span>
                                            </div>
                                        @endif
                                    @endif
                                </div>

                                <div class="k-7">
                                    <span class="dsb-label">Status pengajuan</span>

                                    <div class="pb-pilihan mt-2">
                                        @foreach ($pilihanStatus as $kunci => $label)
                                            @php($terkunci = $alasanTerkunci($kunci))
                                            <label class="pb-pil pb-pil-{{ $kunci }} {{ $terkunci ? 'is-terkunci' : '' }}"
                                                @if ($terkunci) title="{{ $terkunci }}" @endif>
                                                {{-- @checked ditulis sendiri: tanpa itu tidak ada satu pun
                                                     pilihan yang tersorot saat lembar ini dibuka, dan admin
                                                     tidak bisa melihat status yang berlaku sekarang —
                                                     padahal itu titik tolak keputusannya. --}}
                                                <input type="radio" wire:model="statusBaru"
                                                    value="{{ $kunci }}" @checked($statusBaru === $kunci)
                                                    @disabled($terkunci)>
                                                <span>
                                                    <i class="bi {{ [
                                                        'diajukan' => 'bi-hourglass-split',
                                                        'diproses' => 'bi-arrow-repeat',
                                                        'disetujui' => 'bi-check-circle-fill',
                                                        'dana_dikirim' => 'bi-send-check-fill',
                                                        'ditolak' => 'bi-x-circle-fill',
                                                    ][$kunci] ?? 'bi-circle' }}"></i>
                                                    {{ $label }}
                                                    {{-- Gemboknya ikut tergambar, bukan cuma warnanya
                                                         diredam: pil yang pucat saja terbaca sebagai
                                                         "belum dipilih", bukan sebagai "tidak bisa". --}}
                                                    @if ($terkunci)
                                                        <i class="bi bi-lock-fill pb-pil-gembok" aria-hidden="true"></i>
                                                        <span class="visually-hidden">tidak bisa dipilih: {{ $terkunci }}</span>
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>

                                    <div class="dsb-medan mt-3">
                                        <label class="dsb-label" for="pb-catatan">Catatan admin</label>
                                        <textarea id="pb-catatan" class="dsb-isian" rows="3" wire:model="catatanAdmin"
                                            placeholder="Mis. potongan 25% sesuai kebijakan."></textarea>
                                        {{-- Berpil juga, sebangun dengan ketiga keterangan di
                                             kartu Pengembalian Dana tepat di atasnya: dua rupa
                                             keterangan dalam satu layar yang sama terbaca
                                             sebagai dua jenis kalimat yang berbeda. --}}
                                        <div class="ob-ket">
                                            <i class="bi bi-info-circle"></i>
                                            <span>
                                                Catatan ini ikut terbaca admin lain, dan menjadi penjelasan bila
                                                perhitungannya dipersoalkan kemudian.
                                            </span>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            {{-- Kabar akibatnya dan tombolnya SEBARIS, bentuk yang sama
                                 dengan kaki kartu Pengembalian Dana di atasnya.

                                 Kabar ini dulu tinggal di kolom kanan, di bawah Catatan admin —
                                 dan di situ ia melakukan dua hal yang merugikan sekaligus:
                                 memanjangkan kolom kanan sehingga lubang di dasar kolom kiri
                                 makin lebar, dan menjauh dari tombol yang akibatnya ia
                                 terangkan. Yang dijelaskannya memang apa yang terjadi BEGITU
                                 tombol ini ditekan, jadi di sinilah tempatnya; sekalian menutup
                                 petak kosong di kanan tombol. --}}
                            <div class="pb-kaki">
                                <div class="pb-kotak is-kabar pb-kotak-baris">
                                    <i class="bi bi-info-circle"></i>
                                    <span>
                                        Status <strong>Disetujui</strong> atau <strong>Dana dikirim</strong> ikut
                                        menandai pesanannya batal. Bukti bayar yang masih menunggu tidak diputuskan
                                        sendiri — jumlah yang benar-benar masuk menentukan besar pengembalian.
                                    </span>
                                </div>

                                {{-- Ikonnya berganti pemintal selama disimpan: menyimpan di sini
                                     menembak Orcha dan ikut menandai pesanannya batal, jadi
                                     jedanya terasa. Tombol yang diam selama itu membuat admin
                                     menekannya lagi — dan pembatalan yang terkirim dua kali
                                     bukan perkara tampilan.

                                     Pemintalnya disembunyikan lewat gaya di partial gaya, bukan
                                     hanya oleh skrip Livewire, supaya ia tidak tergambar sebelum
                                     tombolnya ditekan. --}}
                                <button type="button" class="dsb-tombol is-utama"
                                    wire:click="simpan" wire:target="simpan" wire:loading.attr="disabled">
                                    {{-- .orcha-ikon-teks, BUKAN .d-inline-flex milik Bootstrap:
                                         kelas Bootstrap memakai !important dan mengalahkan aturan
                                         penyembunyi [wire:loading]{display:none} di partial gaya,
                                         sehingga pemintalnya tergambar dari awal. --}}
                                    <span wire:loading.remove wire:target="simpan" class="orcha-ikon-teks">
                                        <i class="bi bi-save"></i> Simpan Tindak Lanjut
                                    </span>
                                    <span wire:loading wire:target="simpan" class="orcha-ikon-teks">
                                        <span class="dsb-putar is-kecil" aria-hidden="true"></span> Menyimpan…
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ============ RIWAYAT KEPUTUSAN ============

                 Pertanyaan yang dijawab kartu ini selalu datang belakangan, dan
                 selalu mendesak: "siapa yang menyetujui pembatalan ini, kapan?".
                 Sebelum ini tidak ada yang bisa menjawabnya — jejaknya memang
                 dicatat, tetapi dengan kunci yang salah sehingga kolom kodenya
                 kosong dan pencarian lewat kode pesanan memulangkan nol baris.

                 Kartunya sama persis dengan yang di layar pendaftaran: satu
                 partial, bukan dua salinan. --}}
            <div class="dsb-rak dsb-bagian">
                @include('livewire.pages.admin.orcha.partials.kartu-riwayat', [
                    'rwId' => 'pb-riwayat',
                    'rwJudul' => 'Riwayat Keputusan',
                    'rwKode' => $pembatalan['kode_pendaftaran'] ?? '',
                    'rwJejak' => $bukaRiwayat ? $this->riwayatPembatalan() : [],
                    'rwBuka' => $bukaRiwayat,
                    'rwTogel' => 'togelRiwayat',
                ])
            </div>
        @endif
    </div>

    {{-- Angka pengembalian mengikuti ketikan, bukan menunggu isian ditinggalkan.

         Hitungannya sederhana — yang boleh kembali dikurangi potongan — jadi dikerjakan di
         peramban saja. Mengirim tiap ketikan ke server berarti Livewire menulis
         ulang isiannya di tengah pengetikan; kursor melompat ke ujung dan angka
         yang sedang diketik berantakan.

         Server tetap yang berwenang: saat isian ditinggalkan, wire:model.blur
         mengirimkan nilainya dan seluruh kotak ini digambar ulang dari sana.
         Yang di sini hanya supaya admin melihat akibat ketikannya seketika.

         Ditulis inline sesuai aturan repo: public/build tidak ikut ter-deploy. --}}
    <script>
        if (! window.orchaHitungKembaliSiap) {
            window.orchaHitungKembaliSiap = true;

            const angka = (teks) => parseInt(String(teks || '').replace(/\D/g, ''), 10) || 0;

            const titik = (n) => n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');

            document.addEventListener('input', function (e) {
                const isian = e.target.closest('[data-potongan]');
                if (! isian) return;

                // data-dibayar memuat YANG BOLEH KEMBALI, bukan seluruh yang
                // pernah dibayar: pada pembatalan sebagian keduanya berbeda
                // sebesar bagian peserta yang tetap berangkat.
                const dibayar = parseInt(isian.dataset.dibayar, 10) || 0;
                const tersimpan = parseInt(isian.dataset.tersimpan, 10) || 0;
                const potongan = Math.min(angka(isian.value), dibayar);
                const kembali = Math.max(0, dibayar - potongan);

                const kotak = document.querySelector('[data-kotak-kembali]');
                const teks = document.querySelector('[data-angka-kembali]');
                const lencana = document.querySelector('[data-lencana-belum]');

                if (teks) teks.textContent = 'Rp ' + titik(kembali);

                // Warnanya ikut berubah: hijau bila masih ada yang dikembalikan,
                // merah bila habis — sama seperti yang digambar server.
                if (kotak) {
                    kotak.classList.toggle('lunas', kembali > 0);
                    // Pembandingnya ditulis memakai tanda lebih-besar; tanda
                    // kurang-dari yang telanjang di dalam skrip membuat
                    // strip_tags() menelan sisa halaman, dan penjaga yang
                    // memakai assertSeeText jadi buta tanpa ada yang tahu.
                    kotak.classList.toggle('sisa', 0 >= kembali);
                }

                if (lencana) lencana.hidden = angka(isian.value) === tersimpan;
            });
        }
    </script>

    @include('livewire.pages.admin.orcha.partials.pratinjau-bukti')
    @include('livewire.pages.admin.orcha.partials.salin-wa')
    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
