{{-- Gaya bersama ketiga lembar cetak rombongan: denah kursi, daftar kamar,
     dan lembar gabungan.

     SATU berkas untuk ketiganya, bukan disalin tiga kali. Sebelum ini kopnya
     disalin ke tiap lembar, dan lembar gabungan menjadi salinan keempat —
     empat tempat yang harus ikut berubah setiap kali satu warna diganti, dan
     yang terlewat baru ketahuan di kertas.

     Seluruh CSS kedua isi ikut di sini, bukan dipecah per isi, karena dompdf
     membaca blok gaya di dalam <head>. Ada untungnya: bentrokan nama kelas
     jadi terlihat di satu layar. Itu bukan kekhawatiran karangan — lembar
     daftar kamar dulu memakai .isi dan .kaki untuk hal yang berbeda dari
     kop ini. --}}

{{-- Nomor halaman dibubuhkan pembungkus PDF (App\Support\PdfBernomorHalaman),
     bukan oleh CSS: jumlah halaman baru diketahui sesudah render, dan
     counter(pages) di dompdf 3.1.4 selalu 0.

     Lembar ini MENGGANTI letak bawaannya. Bawaannya abu-abu tua rata kanan
     di dalam margin bawah — dan margin bawah lembar ini bukan kertas kosong,
     melainkan pita kaki navy yang menempel ke tepi bawah (terukur: pita dari
     1096px sampai tepi kertas 1122,5px). Abu-abu tua di atas navy tidak
     terbaca sama sekali.

     Jadi: biru muda yang sama dengan slogan di pita atas, dan rata TENGAH —
     sisi kiri pita sudah dipakai merek, sisi kanan oleh nama rombongan.

     dari-bawah 14pt bukan angka bulat yang enak dilihat, melainkan hasil
     menyetel: garis dasar nomornya jatuh di 1113,1px sementara garis dasar
     merek di kakinya 1112,8px. Nomor yang rata tengah tapi garis dasarnya
     beda beberapa piksel dari tetangga kiri-kanannya terbaca sebagai
     tempelan, bukan bagian dari pita. --}}
<meta name="nomor-halaman" content="warna:#7fb4d6;rata:tengah;dari-bawah:14">
@php
    $navy = '#0f2d4a';
    $ocean = '#1d6fa5';
    $emas = '#ffc74e';
@endphp

<style>
    @page { margin: 80px 0 56px; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #475569; margin: 0; }
    .isi { padding: 0 30px 10px; }
    .pita { background-color: {{ $navy }}; padding: 16px 30px 14px; }
    .merek { font-size: 15px; font-weight: bold; color: #fff; letter-spacing: .5px; }
    .merek span { color: {{ $emas }}; }
    .slogan { font-size: 7px; color: #7fb4d6; letter-spacing: 1.8px; text-transform: uppercase; padding-top: 2px; }
    .garis-emas { height: 3px; background-color: {{ $emas }}; font-size: 0; line-height: 0; }
    .judul { font-size: 19px; font-weight: bold; color: {{ $navy }}; }
    .label { font-size: 8px; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }
    .nilai { font-size: 11.5px; color: {{ $navy }}; font-weight: bold; }
    .bagian { font-size: 8.5px; letter-spacing: 2px; text-transform: uppercase; color: {{ $ocean }}; font-weight: bold; }
    .rule { height: 2px; width: 30px; background-color: {{ $emas }}; font-size: 0; line-height: 0; margin-top: 4px; }
    .kotak-kuning { background-color: #fffaf0; border-left: 4px solid {{ $emas }}; }
    .kotak-kuning td { padding: 10px 18px 10px 20px; }
    /* ===== Kop tetap: tercetak di SETIAP halaman =====

       Pita kepala yang MENGALIR cuma tergambar sekali, di halaman 1. Denah
       kursi satu rombongan besar, daftar kamar, dan manifes hampir selalu
       lebih dari satu halaman — dan halaman 2 dan seterusnya terbit tanpa
       kepala: tanpa nama rombongan, tanpa tanggal cetak, tanpa lambang.
       Lembar-lembar ini dibagikan TERCERAI ke panitia; yang tanpa kepala
       tidak bisa dikenali lagi milik rombongan mana.

       dompdf menggambar ULANG elemen position:fixed di tiap halaman; itu
       satu-satunya cara punya kop berulang di sini. Kakinya sudah memakai
       cara yang sama sejak awal — kop ini menyusul, tidak menemukan apa pun
       yang baru.

       `top` dihitung dari tepi DALAM margin halaman, sama seperti `bottom`
       pada kaki. Margin atas 80px dengan `top: -80px` menempelkan pita ke
       tepi kertas, persis seperti saat ia masih mengalir. Margin itu WAJIB
       >= tinggi pita; kalau kurang, pitanya ikut naik dan terpotong tepi
       kertas. Dijaga KopPdfBerulangTest. */
    .kop-luar { position: fixed; top: -80px; left: 0; right: 0; }
    .kaki-luar { position: fixed; bottom: -56px; left: 0; right: 0; }
    .kaki-emas { height: 2px; background-color: {{ $emas }}; font-size: 0; line-height: 0; }
    .kaki { background-color: {{ $navy }}; padding: 8px 30px; font-size: 8px; color: #7fb4d6; }
    .kaki-merek { color: #fff; font-weight: bold; font-size: 9px; letter-spacing: .6px; }
    .kaki-merek span { color: {{ $emas }}; }
    .kaki-nilai { color: {{ $emas }}; font-weight: bold; font-size: 9px; }

    /* ===== Denah kursi ===== */
    .bus { margin-top: 16px; page-break-inside: avoid; }
    .bus-nama { background-color: {{ $navy }}; color: #fff; padding: 6px 12px;
        font-size: 11px; font-weight: bold; margin: 0 0 6px; }
    .depan { font-size: 8px; color: #94a3b8; margin: 0 0 5px;
        letter-spacing: 1.6px; text-transform: uppercase; }
    table.petak { border-collapse: separate; border-spacing: 3px; }
    table.petak td { width: 86px; vertical-align: middle; }
    /* Tingginya ANGKA TETAP, bukan 100%.
       Cacat lama: height:100% pada kotak di dalam sel bertinggi tetap membuat
       dompdf menghitung satu sel setinggi satu halaman penuh, dan petak 16
       kursi terbit TERBELAH satu baris per halaman — empat halaman untuk satu
       bus. Terbukti dengan menghapus baris itu saja: 5 halaman jadi 1. */
    .kursi { border: 1px solid #cbd9e5; border-radius: 5px; padding: 4px 5px;
        height: 32px; box-sizing: border-box; }
    .kursi .no { font-size: 7.5px; color: #94a3b8; letter-spacing: .5px; }
    .kursi .nm { font-size: 9px; font-weight: bold; line-height: 1.15; color: {{ $navy }}; }
    /* Kursi kosong putus-putus DAN pucat, bukan salah satunya: di cetakan
       hitam-putih warna tintnya hilang, dan garis putus-putus itulah yang
       tersisa untuk membedakan terisi dari belum. */
    .kursi.kosong { border-style: dashed; border-color: #cbd9e5; color: #94a3b8; }
    .kursi.L { background-color: #eaf2f9; border-color: #9cc3de; }
    .kursi.P { background-color: #fdf0f6; border-color: #e3a8c6; }
    .lorong { width: 22px; }
    table.daftar { width: 100%; border-collapse: collapse; margin-top: 4px; }
    table.daftar th { padding: 5px 10px; font-size: 7.5px; letter-spacing: 1px;
        text-transform: uppercase; color: #94a3b8; text-align: left;
        border-bottom: 1px solid #e9eff5; }
    table.daftar td { padding: 6px 10px; font-size: 10.5px;
        border-bottom: 1px solid #e9eff5; }
    /* Posisi kursi diberi lencana, bukan sekadar kata: kolom ini dibaca sambil
       mencari satu baris tertentu, dan kata abu-abu di antara nama-nama hilang
       dari pandangan. */
    .posisi { display: inline-block; padding: 1px 6px; border-radius: 8px;
        font-size: 8px; font-weight: bold; letter-spacing: .3px; }
    .posisi.jendela { background-color: #e0f2fe; color: #075985; }
    .posisi.lorong { background-color: #f1f5f9; color: #475569; }
    .posisi.tengah { background-color: #f1f5f9; color: #475569; }
    .posisi.belakang { background-color: #fef3c7; color: #92400e; }

    /* ===== Daftar kamar =====
       Dua kelas DIGANTI namanya, bukan dibiarkan: lembar ini dulu memakai
       .isi untuk sel penghuni dan .kaki untuk baris "hubungi", dan kedua nama
       itu sudah dipakai kop bersama untuk hal yang sama sekali berbeda. */
    table.kamar { width: 100%; border-collapse: collapse; margin-top: 8px; }
    table.kamar th { background-color: {{ $navy }}; color: #fff; padding: 6px 10px;
        font-size: 7.5px; letter-spacing: 1px; text-transform: uppercase; text-align: left; }
    table.kamar td { padding: 7px 10px; border-bottom: 1px solid #e9eff5;
        vertical-align: top; font-size: 10.5px; }
    .nomor { font-weight: bold; font-size: 12px; color: {{ $navy }}; }
    .penghuni { line-height: 1.5; }
    /* Kamar tercampur: tint DAN garis tepi kiri. Di cetakan hitam-putih
       tintnya hilang, dan garisnya itulah yang tersisa — justru baris ini yang
       paling perlu terlihat saat kunci diserahkan. */
    .campur td { background-color: #fffaf0; }
    .campur td:first-child { border-left: 3px solid {{ $emas }}; }
    .kosong { color: #94a3b8; font-style: italic; }
    .catat { font-size: 9.5px; color: #8a6410; }
    .hubungi { margin-top: 14px; font-size: 9.5px; color: #64748b; }
</style>
