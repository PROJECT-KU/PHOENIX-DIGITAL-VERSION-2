{{-- Gaya khas layar Cuti & Izin.

     Hanya yang BELUM ada di dasbor-gaya (bahasa rupa dsb-*): kartu penjelasan
     aturan jenis terpilih, deret saringan status, dan petak keputusan admin.
     Kerangka lain — hero, stat, kartu, tabel, lencana, keadaan kosong — memakai
     kelas dsb-* apa adanya supaya layar ini tidak jadi dialek baru.

     Ditulis sebaris di blade, bukan berkas CSS: isi public/build tidak ikut
     terbawa saat deploy. --}}
<style>
    /* ===== Penjelasan aturan jenis yang sedang dipilih ===== */
    .ct-aturan {
        display: flex;
        gap: 12px;
        padding: 14px 16px;
        margin-top: 10px;
        border-radius: 16px;
        background: #f6f7fb;
        border: 1px solid var(--dsb-garis, #e6e8f2);
    }

    .ct-aturan i.bi {
        flex: 0 0 auto;
        font-size: 1.05rem;
        line-height: 1.5;
        color: #7c3aed;
    }

    .ct-aturan-teks {
        font-size: .86rem;
        color: #475569;
        line-height: 1.55;
    }

    .ct-aturan-teks b {
        color: #1c1f26;
    }


    /* ===== Petak keputusan admin ===== */
    .ct-putus {
        margin-top: 10px;
        padding: 14px 16px;
        border-radius: 16px;
        background: #fffbeb;
        border: 1px solid #fde68a;
    }

    .ct-putus-judul {
        margin: 0 0 8px;
        font-size: .9rem;
        font-weight: 700;
        color: #78350f;
    }

    .ct-putus-aksi {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }

    /* ===== Saldo kecil di dalam baris tabel ===== */
    .ct-saldo {
        display: inline-flex;
        align-items: baseline;
        gap: 4px;
        font-size: .78rem;
        color: #64748b;
        white-space: nowrap;
    }

    .ct-saldo b {
        font-size: .95rem;
        color: #1c1f26;
    }

    .ct-saldo.is-habis b {
        color: #dc2626;
    }

    /* ===== Alasan panjang tidak boleh meregangkan tabel ===== */
    .ct-alasan {
        display: block;
        max-width: 320px;
        font-size: .82rem;
        color: #475569;
        line-height: 1.5;
    }

    @media (max-width: 640px) {
        .ct-alasan {
            max-width: none;
        }
    }

    /* ===== Peringatan bentrok tanggal ===== */
    .ct-bentrok {
        display: flex;
        gap: 10px;
        padding: 12px 14px;
        margin-bottom: 12px;
        border-radius: 14px;
        background: #fff1f2;
        border: 1px solid #fecdd3;
        font-size: .86rem;
        color: #881337;
        line-height: 1.5;
    }

    .ct-bentrok i.bi { flex: 0 0 auto; color: #e11d48; line-height: 1.5; }

    .ct-bentrok-orang {
        display: inline-block;
        margin: 4px 6px 0 0;
        padding: 3px 10px;
        border-radius: 999px;
        background: #fff;
        border: 1px solid #fecdd3;
        font-weight: 600;
    }

    .ct-bentrok-orang small { display: block; font-weight: 500; color: #9f1239; }

    /* ===== Pengingat hangus ===== */
    .ct-aturan.ct-aturan-ingat {
        background: #fffbeb;
        border-color: #fde68a;
    }

    .ct-aturan.ct-aturan-ingat i.bi { color: #b45309; }

    /* ===== Penanda tanggal padat ===== */
    .ct-padat {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 4px;
        color: #b45309;
    }

    /* ===== Bilah aksi massal ===== */
    .ct-massal {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px;
        margin-bottom: 12px;
        border-radius: 16px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        font-size: .88rem;
        color: #065f46;
    }

    .ct-massal-aksi { display: flex; flex-wrap: wrap; gap: 8px; }

    /* ===== Riwayat pengajuan (lipatan) ===== */
    .ct-jejak { margin-top: 6px; }

    .ct-jejak summary {
        cursor: pointer;
        font-size: .76rem;
        font-weight: 700;
        color: #7c3aed;
    }

    .ct-jejak ul {
        margin: 6px 0 0;
        padding-left: 14px;
        font-size: .76rem;
        color: #64748b;
        line-height: 1.5;
    }

    .ct-jejak li { margin-bottom: 5px; }
    .ct-jejak li b { color: #334155; }

    /* ===== Penanda mendesak di daftar admin ===== */
    .ct-mendesak {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 3px;
        padding: 2px 8px;
        border-radius: 999px;
        background: #fff1f2;
        color: #be123c;
        font-size: .72rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .ct-mendesak.is-lewat { background: #f1f5f9; color: #475569; }

    /* ===== Kartu saldo: DUA per baris di ponsel =====
       Aturan umum dasbor melebarkan k-3 jadi satu kolom penuh di bawah 768px.
       Untuk empat kartu angka pendek itu berarti "Sisa" — satu-satunya angka
       yang dicari orang — jatuh jadi kartu keempat, di bawah lipatan. */
    @media (max-width: 1199.98px) {
        /* :last-child HARUS ikut disebut.
           Aturan bawaan .dsb-rak > .k-3:last-child melebarkan kartu terakhir
           jadi satu kolom penuh — berguna untuk kartu ganjil, tapi di sini
           kartunya genap empat, dan akibatnya "Sisa" terlempar sendirian ke
           baris paling bawah. Penimpa tanpa :last-child kalah khusus dan
           tidak pernah berlaku. */
        .ct-saldo-rak > .k-3,
        .ct-saldo-rak > .k-3:last-child { grid-column: span 6; }
    }

    @media (max-width: 767.98px) {
        .ct-saldo-rak > .k-3,
        .ct-saldo-rak > .k-3:last-child { grid-column: span 6; }
        .ct-saldo-rak .dsb-stat-nilai { font-size: 1.5rem; }
        .ct-saldo-rak .dsb-stat-ket { font-size: .7rem; }
        /* Tinggi kartu disamakan supaya dua kolomnya rata, walau keterangannya
           ada yang satu baris dan ada yang dua. */
        .ct-saldo-rak > .k-3 { align-self: stretch; }
    }

    /* ===== Baris total di rekap saldo ===== */
    .ct-total td {
        background: #f8fafc;
        border-top: 2px solid var(--dsb-garis, #e6e8f2);
        font-size: .9rem;
    }

    /* ===== Saringan: PETAK, bukan kolom Bootstrap =====
       Versi sebelumnya memakai row/col dan menyisakan separuh kartu kosong di
       layar lebar. Dengan petak, berapa pun jumlah isiannya, lebarnya terbagi
       habis. Mengikuti .pt-saring milik Pesanan Toko. */
    .ct-saring-petak {
        display: grid;
        gap: 12px;
        grid-template-columns: minmax(0, 2fr) minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 1fr);
    }

    @media (max-width: 991.98px) {
        .ct-saring-petak { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ct-saring-petak > .dsb-medan:first-child { grid-column: 1 / -1; }
    }

    @media (max-width: 575.98px) {
        .ct-saring-petak { grid-template-columns: minmax(0, 1fr); }
    }

    .ct-saring-kaki {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid var(--dsb-garis, #e6e8f2);
        font-size: .82rem;
        color: #64748b;
    }

    /* ===== Borang pengajuan: dua kolom =====
       Kiri yang DIISI, kanan yang DIBACA. Versi sebelumnya menaruh kotak
       aturan di kolom kiri di bawah "Jenis", dan seluruh separuh kanan di
       sebelahnya kosong di tiap layar lebar. */
    .ct-borang {
        display: grid;
        gap: 18px;
        grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
        align-items: start;
    }

    .ct-borang-isi { display: grid; gap: 14px; }

    /* Dua isian berdampingan di dalam kolom kiri (tanggal, pengganti+lampiran).
       Melipat jadi satu kolom lebih awal daripada borangnya sendiri, karena
       kolom kiri sudah sempit sebelum layarnya sempit. */
    .ct-tanggal { display: grid; gap: 14px; grid-template-columns: repeat(2, minmax(0, 1fr)); }

    @media (max-width: 1199.98px) {
        .ct-borang { grid-template-columns: minmax(0, 1fr); }
    }

    @media (max-width: 575.98px) {
        .ct-tanggal { grid-template-columns: minmax(0, 1fr); }
    }

    /* ===== Rel kanan ===== */
    .ct-rel { display: grid; gap: 12px; }

    .ct-rel-kartu {
        padding: 16px;
        border-radius: 18px;
        background: #f8f7ff;
        border: 1px solid #e9e5ff;
    }

    .ct-rel-kartu.is-hitung { background: #f0fdf9; border-color: #ccf2e6; }

    .ct-rel-judul {
        margin: 0 0 10px;
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #6d28d9;
    }

    .ct-rel-kartu.is-hitung .ct-rel-judul { color: #0f766e; }

    .ct-rel-teks {
        margin: 10px 0 0;
        font-size: .82rem;
        line-height: 1.55;
        color: #475569;
    }

    /* Angka hari dibuat besar: ini satu-satunya hal di rel kanan yang berubah
       saat tanggalnya diketik, dan yang paling sering salah dikira pemohon. */
    .ct-rel-angka {
        display: flex;
        align-items: baseline;
        gap: 6px;
        margin: 0;
        font-size: 2rem;
        font-weight: 800;
        line-height: 1;
        color: #0f766e;
    }

    .ct-rel-angka span { font-size: .85rem; font-weight: 600; color: #0f766e; }

    .ct-rel-padat {
        display: flex;
        align-items: flex-start;
        gap: 7px;
        margin: 10px 0 0;
        padding-top: 10px;
        border-top: 1px solid #ccf2e6;
        font-size: .8rem;
        line-height: 1.5;
        color: #b45309;
    }

    .ct-rel-padat i.bi { line-height: 1.5; }

    /* Chip "awas" untuk hal yang mengurangi hak atau menuntut berkas. */
    .dsb-chip.is-awas { background: #fff7ed; color: #b45309; border-color: #fed7aa; }

    /* ===== Pembacaan jumlah hari, tepat di bawah isian tanggal =====
       SELALU ada selama borang terbuka. Versi sebelumnya hanya muncul setelah
       kedua tanggal terisi — saat kosong tidak ada apa pun yang memberi tahu
       bahwa angkanya akan muncul, dan pemohon mengira sistemnya tidak membaca
       tanggalnya sama sekali. */
    .ct-baca {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 16px;
        border-radius: 16px;
        border: 1px dashed var(--dsb-garis, #e6e8f2);
        background: #f8fafc;
        font-size: .84rem;
        line-height: 1.5;
        color: #64748b;
    }

    .ct-baca.is-terbaca {
        border-style: solid;
        border-color: #ccf2e6;
        background: #f0fdf9;
        color: #0f766e;
    }

    .ct-baca.is-terbalik {
        border-style: solid;
        border-color: #fecdd3;
        background: #fff1f2;
        color: #9f1239;
    }

    .ct-baca.is-nol {
        border-style: solid;
        border-color: #fde68a;
        background: #fffbeb;
        color: #92400e;
    }

    /* Angkanya dibuat besar: ini satu-satunya hal di borang yang berubah saat
       tanggal diketik, dan yang paling sering salah dikira pemohon — "3 hari"
       versi orang melawan "4 hari kerja" versi sistem. */
    .ct-baca-angka {
        display: flex;
        align-items: baseline;
        gap: 5px;
        flex: 0 0 auto;
        font-size: 1.9rem;
        font-weight: 800;
        line-height: 1;
        color: #0f766e;
    }

    .ct-baca-angka small { font-size: .8rem; font-weight: 700; }

    .ct-baca-ikon { flex: 0 0 auto; font-size: 1.05rem; line-height: 1; }

    .ct-baca-teks { min-width: 0; }

    .ct-baca-teks b { color: inherit; }

    .ct-baca-lebih { color: #b45309; }

    .ct-baca.is-terbaca .ct-baca-lebih { color: #b45309; }

    /* ===== Kartu "tanggal ini padat" di rel kanan ===== */
    .ct-rel-kartu.is-padat { background: #fff7ed; border-color: #fed7aa; }
    .ct-rel-kartu.is-padat .ct-rel-judul { color: #b45309; }
    .ct-rel-kartu.is-padat .ct-rel-angka,
    .ct-rel-kartu.is-padat .ct-rel-angka span { color: #b45309; }

    @media (max-width: 575.98px) {
        .ct-baca { flex-direction: column; align-items: flex-start; gap: 8px; }
    }

    /* ===== Pembacaan hari SAAT berada di dalam kartu aturan =====
       Di dalam kartu ia tidak lagi butuh bingkainya sendiri — kotak di dalam
       kotak membuat rel kanan terbaca seperti tumpukan peringatan. Cukup
       garis pemisah dan latar yang sedikit lebih terang. */
    .ct-rel-kartu .ct-baca {
        margin-top: 14px;
        padding: 12px 0 0;
        border: 0;
        border-top: 1px solid #e9e5ff;
        border-radius: 0;
        background: transparent;
    }

    .ct-rel-kartu .ct-baca.is-terbaca { color: #0f766e; }
    .ct-rel-kartu .ct-baca.is-terbalik { color: #9f1239; }
    .ct-rel-kartu .ct-baca.is-nol { color: #92400e; }
    .ct-rel-kartu .ct-baca.is-kosong { color: #6b7280; }

    /* Rel kanan ikut setinggi kolom isian: kartunya meregang, jadi tidak ada
       lagi ruang menganggur di bawahnya saat borang panjang. */
    .ct-rel { align-content: start; }

    /* ===== Daftar berkas lampiran ===== */
    .ct-berkas {
        display: grid;
        gap: 6px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .ct-berkas li {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 8px 12px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid var(--dsb-garis, #e6e8f2);
        font-size: .82rem;
        color: #334155;
        min-width: 0;
    }

    /* Yang baru dipilih dibedakan tegas dari yang sudah tersimpan: tanpa itu
       pemohon mengira berkasnya sudah aman padahal borangnya belum dikirim. */
    .ct-berkas li.is-baru {
        background: #f5f3ff;
        border-style: dashed;
        border-color: #ddd6fe;
        color: #5b21b6;
    }

    .ct-berkas li > a,
    .ct-berkas li > span:first-of-type {
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .ct-berkas-ukuran { flex: 0 0 auto; font-size: .72rem; color: #94a3b8; }

    .ct-berkas-hapus {
        flex: 0 0 auto;
        width: 24px;
        height: 24px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 0;
        border-radius: 50%;
        background: transparent;
        color: #94a3b8;
        font-size: .7rem;
    }

    @media (hover: hover) and (pointer: fine) {
        .ct-berkas-hapus:hover { background: #fee2e2; color: #dc2626; }
    }

    /* ===== Panel jatah tahunan di rel kanan ===== */
    .ct-rel-kartu.is-jatah { background: #fff; border-color: var(--dsb-garis, #e6e8f2); }
    .ct-rel-kartu.is-jatah .ct-rel-judul { color: #475569; }

    .ct-bilah {
        display: flex;
        height: 10px;
        border-radius: 999px;
        background: #eef2f7;
        overflow: hidden;
    }

    .ct-bilah > span { display: block; height: 100%; }
    .ct-bilah-pakai { background: #7c3aed; }
    .ct-bilah-tunggu { background: #f59e0b; }

    /* Rencana bergaris, bukan pekat: ia belum diajukan, jadi tidak boleh
       terlihat sama tegas dengan yang sudah terpakai. */
    .ct-bilah-rencana {
        background: repeating-linear-gradient(45deg, #0d9488, #0d9488 3px, #5eead4 3px, #5eead4 6px);
    }

    .ct-jatah-kunci {
        display: grid;
        gap: 5px;
        margin: 10px 0 0;
        padding: 0;
        list-style: none;
        font-size: .78rem;
        color: #64748b;
    }

    .ct-jatah-kunci li { display: flex; align-items: center; gap: 7px; }
    .ct-jatah-kunci b { margin-left: auto; color: #1c1f26; font-size: .82rem; }

    .ct-titik { width: 9px; height: 9px; border-radius: 3px; flex: 0 0 auto; }
    .ct-titik.is-pakai { background: #7c3aed; }
    .ct-titik.is-tunggu { background: #f59e0b; }
    .ct-titik.is-rencana { background: #0d9488; }
    .ct-titik.is-sisa { background: #eef2f7; border: 1px solid #cbd5e1; }

    /* ===== Jenis yang belum jadi hak ===== */
    .ct-rel-kartu.is-tolak { background: #fff1f2; border-color: #fecdd3; }
    .ct-rel-kartu.is-tolak .ct-rel-judul { color: #9f1239; }
    .ct-rel-kartu.is-tolak .ct-rel-teks { color: #881337; }

    /* Pilihan yang dimatikan tetap TERBACA, tidak sekadar pudar sampai hilang:
       karyawan perlu tahu jenis itu ADA dan kelak bisa dipakai — bukan mengira
       perusahaan tidak punya cuti tahunan sama sekali. */
    .dsb-isian option:disabled { color: #94a3b8; }

    .ct-kirim-tolak {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-right: auto;
        font-size: .82rem;
        font-weight: 600;
        color: #9f1239;
    }

    /* Tombol kirim yang dimatikan terlihat mati, bukan cuma tidak bereaksi. */
    .dsb-tombol:disabled { opacity: .5; cursor: not-allowed; }
</style>
