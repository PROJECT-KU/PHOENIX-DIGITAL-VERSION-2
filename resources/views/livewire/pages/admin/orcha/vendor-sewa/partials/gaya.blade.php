{{--
    Gaya layar Vendor Sewa — dipakai bersama daftar dan halaman rinciannya.

    Awalan vsw-, BUKAN vs- dan bukan sw-. Pelajaran dari panel pilihan vendor
    di detail penyewaan: di sana awalan sw-pilih- bertabrakan dengan kelas yang
    sudah dipakai layar itu untuk hal lain, dan akibatnya BUKAN galat melainkan
    keterangan kepala yang rata kanan — satu-satunya cara menemukannya adalah
    mengukur getComputedStyle. Awalan ini diperiksa belum dipakai di seluruh
    resources/views sebelum ditulis.

    @once supaya tidak tertulis dua kali bila satu halaman memuat partialnya
    lebih dari sekali.
--}}
@once
    <style>
        /* ===== Keterangan pembuka: apa bedanya dengan daftar vendor biasa ===== */
        .vsw-beda { display: flex; gap: 12px; align-items: flex-start; }
        .vsw-beda-ikon {
            flex: 0 0 auto; width: 34px; height: 34px; border-radius: 10px;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(59, 130, 246, .1); color: #1d4ed8; font-size: 1rem;
        }
        .vsw-beda-teks { min-width: 0; font-size: .82rem; line-height: 1.6; color: var(--dsb-redup, #6b7280); }
        .vsw-beda-teks strong { color: var(--dsb-tinta, #1c1f26); }
        .vsw-beda-teks a { color: #1d4ed8; font-weight: 600; text-decoration: none; }
        .vsw-beda-teks a:hover { text-decoration: underline; }

        /* ===== Saringan =====
           Pencarian selebar penuh di ponsel, dropdown wilayah di bawahnya.
           Memaksa keduanya sebaris di 390px menyisakan ±150px untuk nama
           provinsi — "DI Yogyakarta" terpotong jadi "DI Yogyak…". */
        .vsw-saring { display: grid; grid-template-columns: 1fr; gap: 12px 14px; align-items: end; }
        @media (min-width: 768px) {
            .vsw-saring { grid-template-columns: 2fr 1fr auto; }
        }
        .vsw-saring .dsb-medan { min-width: 0; }
        .vsw-saring-ket {
            margin: 10px 0 0; font-size: .76rem; line-height: 1.5;
            color: var(--dsb-redup, #6b7280);
        }
        .vsw-saring .dsb-label-ket { margin-left: 4px; font-weight: 500; }

        /* ===== Borang vendor ===== */
        .vsw-medan-rak { display: flex; flex-wrap: wrap; gap: 14px 16px; align-items: flex-start; }
        .vsw-medan-rak > .dsb-medan { flex: 1 1 240px; min-width: 0; }
        .vsw-medan-rak > .dsb-medan.is-lebar { flex-basis: 100%; }
        .vsw-medan-rak .dsb-galat { display: block; margin-top: 5px; }
        .vsw-medan-rak .dsb-label-ket { margin-left: 4px; font-weight: 500; }
        .vsw-sakelar { margin-top: 14px; }
        .vsw-borang-aksi {
            display: flex; justify-content: flex-end; gap: 10px;
            margin-top: 16px; padding-top: 14px; border-top: 1px solid #f1f5f9;
        }

        /* ===== Satu baris vendor =====
           Kartu, bukan baris tabel. Tujuh angka per vendor (unit, pesanan,
           margin, kontak, wilayah, keadaan) tidak muat sebagai kolom di 390px
           tanpa gulir mendatar, dan tabel yang digulir mendatar menyembunyikan
           tepat kolom yang paling dicari. */
        .vsw-baris {
            display: flex; flex-direction: column; gap: 10px;
            padding: 14px; border-radius: 14px;
            border: 1px solid var(--dsb-tepi, #e9edf3); background: #fff;
        }
        .vsw-baris + .vsw-baris { margin-top: 10px; }
        .vsw-baris.is-mati { background: #fcfcfd; }
        /* Yang dimatikan diredupkan ISINYA, bukan seluruh kartunya: kartu yang
           ikut pudar membuat tombol "Hidupkan" di dalamnya ikut pudar, padahal
           justru itu yang dicari saat membuka tab Nonaktif. */
        .vsw-baris.is-mati .vsw-nama-teks,
        .vsw-baris.is-mati .vsw-angka { opacity: .62; }

        .vsw-baris-utama {
            display: flex; flex-wrap: wrap; gap: 8px 14px;
            align-items: center; justify-content: space-between;
        }
        .vsw-nama { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; min-width: 0; }
        .vsw-nama-teks {
            font-size: .95rem; font-weight: 700; color: var(--dsb-tinta, #1c1f26); text-decoration: none;
        }
        .vsw-nama-teks:hover { color: #1d4ed8; text-decoration: underline; }

        .vsw-tanda {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 3px 9px; border-radius: 999px;
            background: #f1f5f9; color: var(--dsb-redup, #6b7280);
            font-size: .72rem; font-weight: 600; white-space: nowrap;
        }
        .vsw-tanda.is-mati { background: #e2e8f0; color: #475569; }

        .vsw-kontak { display: flex; align-items: center; gap: 8px; min-width: 0; }
        .vsw-wa {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 11px; border-radius: 999px;
            background: rgba(22, 163, 74, .1); color: #15803d;
            font-size: .78rem; font-weight: 600; text-decoration: none; white-space: nowrap;
        }
        .vsw-wa:hover { background: rgba(22, 163, 74, .16); color: #166534; }
        /* Nomor yang panjangnya di luar wajar ditandai, bukan ditolak — tetapi
           tandanya harus terlihat SEBELUM ditekan, karena yang keliru di sini
           adalah ke nomor siapa pesannya terkirim. */
        .vsw-wa.is-janggal { background: rgba(217, 119, 6, .12); color: #92400e; }
        .vsw-kontak-teks { font-size: .8rem; color: var(--dsb-redup, #6b7280); }
        .vsw-kontak-kosong {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: .76rem; font-weight: 600; color: #b45309; white-space: nowrap;
        }

        /* ===== Tiga angka per vendor ===== */
        .vsw-angka { display: flex; flex-wrap: wrap; gap: 8px; }
        .vsw-angka-butir {
            display: inline-flex; align-items: baseline; gap: 6px;
            padding: 6px 11px; border-radius: 10px; background: #f8fafc;
            border: 1px solid #f1f5f9;
        }
        .vsw-angka-nilai {
            font-size: .9rem; font-weight: 800; color: var(--dsb-tinta, #1c1f26);
            font-variant-numeric: tabular-nums;
        }
        .vsw-angka-label { font-size: .72rem; color: var(--dsb-redup, #6b7280); }
        .vsw-angka-butir.is-sepi { background: rgba(217, 119, 6, .08); border-color: rgba(217, 119, 6, .18); }
        .vsw-angka-butir.is-sepi .vsw-angka-nilai { color: #92400e; }

        .vsw-sepi {
            margin: 0; font-size: .78rem; line-height: 1.55; color: #92400e;
        }
        .vsw-catatan {
            margin: 0; font-size: .78rem; line-height: 1.55; color: var(--dsb-redup, #6b7280);
        }

        .vsw-aksi { display: flex; flex-wrap: wrap; gap: 8px; }
        .vsw-aksi .dsb-tombol { flex: 0 0 auto; }
        .vsw-terkunci {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 0 11px; min-height: 36px; border-radius: 10px;
            background: #f1f5f9; color: var(--dsb-redup, #6b7280);
            font-size: .76rem; font-weight: 600; white-space: nowrap;
        }

        @media (max-width: 575.98px) {
            /* Tombol selebar penuh di ponsel. Empat tombol yang seukuran isinya
               membungkus jadi dua baris dengan lebar yang berbeda-beda, dan
               tepi kanannya bergerigi. */
            .vsw-aksi .dsb-tombol,
            .vsw-aksi .vsw-terkunci { flex: 1 1 100%; justify-content: center; }
            .vsw-baris-utama { flex-direction: column; align-items: flex-start; }
        }

        /* ===== Rincian: daftar harga unit ===== */
        .vsw-harga-kepala {
            display: flex; flex-wrap: wrap; gap: 8px 14px;
            align-items: center; justify-content: space-between; margin-bottom: 12px;
        }
        .vsw-unit {
            display: flex; flex-direction: column; gap: 10px;
            padding: 14px; border-radius: 14px;
            border: 1px solid var(--dsb-tepi, #e9edf3); background: #fff;
        }
        .vsw-unit + .vsw-unit { margin-top: 10px; }
        .vsw-unit.is-mati { background: #fcfcfd; }
        .vsw-unit.is-mati .vsw-unit-nama,
        .vsw-unit.is-mati .vsw-tarif { opacity: .62; }
        .vsw-unit-kepala {
            display: flex; flex-wrap: wrap; gap: 8px 14px;
            align-items: center; justify-content: space-between;
        }
        .vsw-unit-nama { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; min-width: 0; }
        .vsw-unit-teks { font-size: .92rem; font-weight: 700; color: var(--dsb-tinta, #1c1f26); }

        /* Tarif per satuan: grid yang isinya muat, bukan tabel.
           Lima satuan × tiga angka tidak muat sebagai kolom di 390px. */
        .vsw-tarif { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        @media (min-width: 576px) { .vsw-tarif { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (min-width: 992px) { .vsw-tarif { grid-template-columns: repeat(5, minmax(0, 1fr)); } }
        @media (min-width: 992px) { .vsw-tarif.is-tiga { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        .vsw-tarif-butir {
            display: flex; flex-direction: column; gap: 2px;
            padding: 9px 11px; border-radius: 11px; background: #f8fafc; border: 1px solid #f1f5f9;
        }
        .vsw-tarif-label {
            font-size: .68rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
            color: var(--dsb-redup, #6b7280);
        }
        .vsw-tarif-nilai {
            font-size: .86rem; font-weight: 700; color: var(--dsb-tinta, #1c1f26);
            font-variant-numeric: tabular-nums;
        }
        /* Satuan yang TIDAK dilayani diredupkan dan ditulis apa adanya —
           "Tidak dilayani", bukan angka nol. Nol berarti gratis, dan sekali
           angka itu terbaca sebagai modal, untungnya tampil sebesar seluruh
           harga jual sambil terlihat seperti hasil hitungan.

           Redaksinya sengaja TIDAK memuat contoh rupiahnya: komentar CSS ikut
           terkirim ke peramban, dan penjaga uji yang melarang sebuah teks akan
           merah karena komentar ini, bukan karena tampilannya. Sudah terjadi
           sekali di panel pilihan vendor. */
        .vsw-tarif-butir.is-kosong { background: #fff; border-style: dashed; }
        .vsw-tarif-butir.is-kosong .vsw-tarif-nilai { color: var(--dsb-redup, #6b7280); font-weight: 600; }

        .vsw-margin {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 10px; border-radius: 999px;
            font-size: .74rem; font-weight: 700; white-space: nowrap;
        }
        .vsw-margin.is-untung { background: rgba(22, 163, 74, .1); color: #15803d; }
        .vsw-margin.is-tipis { background: rgba(217, 119, 6, .12); color: #92400e; }
        /* Margin NEGATIF: dijual lebih murah daripada modalnya. Merah, dan
           tidak diredam — angka inilah satu-satunya yang wajib terbaca sebelum
           pesanan berikutnya diberikan ke vendor ini. */
        .vsw-margin.is-rugi { background: rgba(220, 38, 38, .12); color: #991b1b; }

        .vsw-banding {
            margin: 0; font-size: .76rem; line-height: 1.5; color: var(--dsb-redup, #6b7280);
        }
        .vsw-banding strong { color: var(--dsb-tinta, #1c1f26); }
    </style>
@endonce
