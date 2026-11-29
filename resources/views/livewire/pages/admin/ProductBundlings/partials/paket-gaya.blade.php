{{-- Gaya khas layar Paket Bundling.

     Hanya yang BELUM ada di dasbor-gaya (bahasa rupa dsb-*): kartu keadaan,
     ubin gambar di tabel, deret isi paket, dan zona unggah. Semua kerangka
     lain — hero, kartu, tabel, tombol, lencana, keadaan kosong — memakai
     kelas dsb-* apa adanya, supaya layar ini tidak menjadi dialek baru.

     Ditulis inline di blade, bukan di berkas CSS: isi public/build tidak ikut
     terbawa saat deploy. --}}
<style>
    /* ===== Kartu keadaan (sekaligus saringan) ===== */
    .pb-keadaan {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 14px;
    }

    .pb-keadaan-btn {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        border: 1px solid var(--dsb-garis, #e6e8f2);
        border-radius: 16px;
        background: #fff;
        text-align: left;
        cursor: pointer;
        transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
    }

    .pb-keadaan-btn:hover {
        transform: translateY(-1px);
        border-color: var(--c);
    }

    .pb-keadaan-btn.is-aktif {
        border-color: var(--c);
        box-shadow: 0 0 0 1px var(--c) inset, 0 8px 18px rgba(31, 45, 61, .08);
    }

    .pb-keadaan-ikon {
        flex: 0 0 auto;
        width: 36px;
        height: 36px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        color: #fff;
        background: var(--c);
        font-size: 1rem;
    }

    .pb-keadaan-ikon i.bi,
    .pb-keadaan-ikon i.bi::before {
        display: block;
        line-height: 1;
    }

    .pb-keadaan-teks {
        display: flex;
        flex-direction: column;
        min-width: 0;
        line-height: 1.25;
    }

    .pb-keadaan-teks b {
        font-size: 1.15rem;
        font-weight: 800;
        color: #1c1f26;
    }

    .pb-keadaan-teks span {
        font-size: .76rem;
        color: #6b7280;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* ===== Baris tabel ===== */
    .pb-ubin {
        flex: 0 0 auto;
        width: 46px;
        height: 46px;
        border-radius: 12px;
        overflow: hidden;
        background: #f1f5f9;
        display: grid;
        place-items: center;
        border: 1px solid #e6e8f2;
        padding: 0;
        cursor: zoom-in;
    }

    .pb-ubin img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .pb-ubin.is-kosong {
        cursor: default;
        color: #94a3b8;
        font-size: 1.1rem;
    }

    /* Isi paket: nama produk sebagai pil kecil, bukan kalimat panjang. */
    .pb-isi {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
    }

    .pb-isi-pil {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        max-width: 190px;
        padding: 2px 9px;
        border-radius: 999px;
        background: #f3f4f8;
        border: 1px solid #e6e8f2;
        font-size: .74rem;
        font-weight: 600;
        color: #374151;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .pb-isi-pil small {
        color: #6b7280;
        font-weight: 600;
    }

    /* Harga: yang dibayar tebal, harga awal dicoret di bawahnya.

       nowrap + lebar minimum wajib: tanpanya "Rp 125.000" patah jadi dua baris
       ("Rp" sendirian di atas angkanya) begitu kolom isi paket melebar. */
    .pb-harga,
    .pb-harga b,
    .pb-harga s,
    .pb-hemat {
        white-space: nowrap;
    }

    .dsb-tabel th.pb-k-harga,
    .dsb-tabel td.pb-k-harga {
        min-width: 148px;
    }

    .dsb-tabel th.pb-k-keadaan,
    .dsb-tabel td.pb-k-keadaan {
        min-width: 120px;
    }

    .pb-harga b {
        display: block;
        font-weight: 800;
        color: #1c1f26;
        font-size: .95rem;
    }

    .pb-harga s {
        display: block;
        color: #9ca3af;
        font-size: .78rem;
    }

    .pb-hemat {
        display: inline-block;
        margin-top: 2px;
        font-size: .72rem;
        font-weight: 700;
        color: #16a34a;
    }

    /* Saklar aktif/non-aktif, sama bentuknya dengan daftar Banner. */
    .pb-saklar {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 0;
        background: none;
        padding: 0;
        cursor: pointer;
        font-size: .78rem;
        font-weight: 700;
        color: #6b7280;
    }

    .pb-saklar-jalur {
        width: 36px;
        height: 20px;
        border-radius: 999px;
        background: #cbd5e1;
        position: relative;
        transition: background .18s ease;
        flex: 0 0 auto;
    }

    .pb-saklar-bulat {
        position: absolute;
        top: 2px;
        left: 2px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #fff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .25);
        transition: transform .18s ease;
    }

    .pb-saklar.is-hidup {
        color: #16a34a;
    }

    .pb-saklar.is-hidup .pb-saklar-jalur {
        background: #16a34a;
    }

    .pb-saklar.is-hidup .pb-saklar-bulat {
        transform: translateX(16px);
    }

    .pb-saklar:disabled {
        opacity: .55;
        cursor: progress;
    }

    /* ===== Formulir ===== */
    .pb-tata {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 340px;
        gap: 16px;
        align-items: start;
    }

    .pb-utama,
    .pb-samping {
        display: flex;
        flex-direction: column;
        gap: 16px;
        min-width: 0;
    }

    .pb-kepala {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 14px;
    }

    /* Hanya ANAK LANGSUNG yang jadi blok. Aturan lama ikut mengenai <b> di
       dalam kalimat keterangan, sehingga kata yang ditebalkan ("jasa",
       "jumlah pengecekan") pindah ke barisnya sendiri dan paragrafnya pecah
       jadi tangga. */
    .pb-kepala > div > b {
        display: block;
        font-size: .98rem;
        color: #1c1f26;
    }

    .pb-kepala > div > span {
        display: block;
        font-size: .8rem;
        color: #6b7280;
        line-height: 1.5;
    }

    .pb-kepala span b,
    .pb-kepala b span {
        display: inline;
        font-size: inherit;
    }

    .pb-medan + .pb-medan {
        margin-top: 14px;
    }

    .pb-bantu {
        display: block;
        margin-top: 5px;
        font-size: .76rem;
        color: #6b7280;
        line-height: 1.5;
    }

    .pb-galat {
        display: block;
        margin-top: 5px;
        font-size: .78rem;
        font-weight: 600;
        color: #dc2626;
    }

    .pb-dua {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    /* Isian harga: "Rp" sebagai awalan menempel, bukan bagian nilai. */
    .pb-rupiah {
        display: flex;
        align-items: stretch;
        border: 1px solid var(--dsb-garis, #e6e8f2);
        border-radius: 12px;
        overflow: hidden;
        background: #fff;
    }

    .pb-rupiah span {
        display: grid;
        place-items: center;
        padding: 0 12px;
        background: #f3f4f8;
        border-right: 1px solid var(--dsb-garis, #e6e8f2);
        font-weight: 700;
        color: #6b7280;
        font-size: .88rem;
    }

    .pb-rupiah input {
        border: 0 !important;
        border-radius: 0 !important;
        flex: 1 1 auto;
        min-width: 0;
    }

    .pb-rupiah input:focus {
        box-shadow: none !important;
    }

    /* ===== Slot produk ===== */
    .pb-slot {
        display: grid;
        /* 230px, bukan 150px: dua isian berdampingan di dalamnya, dan pada
           150px pemilih satuan menyempit sampai "Bulan" terbaca "Bul…". */
        grid-template-columns: minmax(0, 1fr) 230px;
        gap: 10px;
        align-items: end;
        padding: 12px;
        border: 1px solid var(--dsb-garis, #e6e8f2);
        border-radius: 14px;
        background: #fbfbfe;
    }

    .pb-slot + .pb-slot {
        margin-top: 10px;
    }

    .pb-slot.is-kosong {
        background: #fff;
        border-style: dashed;
    }

    .pb-slot-nomor {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: #7c3aed;
        margin-bottom: 6px;
    }

    .pb-pilih-btn {
        width: 100%;
        text-align: left;
        border: 1px solid var(--dsb-garis, #e6e8f2);
        border-radius: 12px;
        background: #fff;
        padding: .62rem .85rem;
        min-height: 42px;
        font-weight: 600;
        color: #1c1f26;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .pb-pilih-btn.is-kosong {
        color: #9ca3af;
        font-weight: 500;
    }

    .pb-pilih-btn:hover {
        border-color: #7c3aed;
    }

    .pb-satuan-tetap {
        display: grid;
        place-items: center;
        min-height: 42px;
        border: 1px dashed var(--dsb-garis, #e6e8f2);
        border-radius: 12px;
        background: #f3f4f8;
        color: #6b7280;
        font-size: .82rem;
        font-weight: 600;
    }

    /* ===== Unggah gambar ===== */
    .pb-unggah {
        position: relative;
        border: 2px dashed #cbd5e1;
        border-radius: 16px;
        background: #f8fafc;
        aspect-ratio: 4 / 3;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        overflow: hidden;
        text-align: center;
        padding: 14px;
        transition: border-color .18s ease, background .18s ease;
    }

    .pb-unggah:hover {
        border-color: #7c3aed;
        background: #f5f3ff;
    }

    .pb-unggah input[type="file"] {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
        z-index: 3;
    }

    .pb-unggah img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #fff;
        z-index: 1;
    }

    .pb-unggah.is-isi {
        border-style: solid;
        border-color: #e6e8f2;
    }

    .pb-unggah-ikon {
        font-size: 1.6rem;
        color: #7c3aed;
        line-height: 1;
    }

    .pb-unggah b {
        font-size: .86rem;
        color: #1c1f26;
    }

    .pb-unggah small {
        font-size: .74rem;
        color: #6b7280;
    }

    .pb-unggah-ganti {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 2;
        padding: 7px 10px;
        background: rgba(17, 24, 39, .72);
        color: #fff;
        font-size: .74rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .pb-unggah.is-galat {
        border-color: #dc2626;
        background: #fef2f2;
    }

    /* Penanda sedang mengunggah. Tanpa ini unggahan 2 MB terlihat seperti
       "tidak terjadi apa-apa", dan admin menekan Simpan sebelum berkasnya
       sampai — paket tersimpan dengan gambar LAMA tanpa satu pun pesan. */
    .pb-unggah-muat {
        display: none;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
        padding: 9px 12px;
        border-radius: 12px;
        background: #eef2ff;
        color: #4338ca;
        font-size: .8rem;
        font-weight: 700;
    }

    .pb-siap {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
        padding: 9px 12px;
        border-radius: 12px;
        background: #ecfdf5;
        color: #15803d;
        font-size: .8rem;
        font-weight: 700;
    }

    .pb-simpan {
        width: 100%;
        justify-content: center;
        min-height: 46px;
        font-size: .95rem;
    }

    .pb-tips {
        margin: 12px 0 0;
        padding-left: 18px;
        font-size: .78rem;
        color: #6b7280;
        line-height: 1.6;
    }

    .pb-tips li + li {
        margin-top: 4px;
    }

    .pb-kicker {
        display: block;
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #9ca3af;
        margin-bottom: 8px;
    }

    /* ===== Daftar di dalam pemilih produk (SweetAlert) ===== */
    .pb-pick-list {
        max-height: 320px;
        overflow-y: auto;
        text-align: left;
        display: flex;
        flex-direction: column;
        gap: .4rem;
        padding: .2rem;
    }

    .pb-pick-item {
        display: block;
        width: 100%;
        text-align: left;
        border: 1px solid #e6e8f2;
        background: #fff;
        border-radius: 12px;
        padding: .7rem .9rem;
        font-weight: 600;
        color: #1c1f26;
        cursor: pointer;
    }

    .pb-pick-item:hover {
        border-color: #7c3aed;
        background: #f5f3ff;
    }

    .pb-pick-kosong {
        padding: 1rem;
        color: #6b7280;
        text-align: center;
    }

    /* ===== Lebar layar ===== */
    @media (max-width: 1200px) {
        .pb-tata {
            grid-template-columns: 1fr;
        }

        .pb-keadaan {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 820px) {
        .pb-keadaan {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .pb-dua {
            grid-template-columns: 1fr;
        }

        .pb-slot {
            grid-template-columns: 1fr;
            align-items: stretch;
        }
    }

    @media (max-width: 480px) {
        .pb-keadaan {
            grid-template-columns: 1fr;
        }
    }
</style>
