{{--
    Bahasa rupa layar Keuangan Trip (kt-*).

    Satu berkas, dipakai daftar DAN rincian. Disalin ke dua berkas, hijau di
    satu layar akan bergeser dari hijau di layar sebelahnya tanpa ada yang
    menyadarinya — dan di layar yang isinya untung-rugi, warna adalah arti.

    wire:ignore: lembar gaya di dalam akar komponen ikut dimorf Livewire,
    dan markah baru yang bertemu gaya lama bergeser tanpa satu pun gejala
    yang menyebut gaya sebagai sebabnya.
--}}
<style wire:ignore>
    .kt-ubin-deret .pt-kartu-tab { min-height: 112px; }
    .kt-ubin-deret .pt-kartu-label { white-space: normal; }
    .kt-ubin-angka { font-variant-numeric: tabular-nums; }
    .kt-ubin-diam { cursor: default; }
    .kt-ubin-diam .pt-kartu-ikon { background: #f1f5f9; color: #94a3b8; }

    .kt-saring { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; }
    .kt-saring > .dsb-medan { flex: 1 1 170px; min-width: 0; }
    .kt-saring > .kt-medan-cari { flex: 2 1 260px; }
    .kt-saring-kaki {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 10px; margin-top: 14px; padding-top: 12px;
        border-top: 1px dashed var(--dsb-tepi, #e9edf3);
    }

    /* Lebar kolom dipatok dari depan: tanpa itu kolom angka yang tidak
       bisa dipatahkan merebut lebar lebih dulu, dan judul trip — satu-
       satunya yang BOLEH melipat — diremas sampai seratus piksel. */
    /* 1000px, bukan lebih: di layar 1440 kartunya hanya selebar 1040px, dan
       patokan yang melewatinya membuat kolom terakhir — tombolnya — menjulur
       keluar kartu dan terpotong tanpa ada yang terlihat salah. */
    .kt-tabel { min-width: 1000px; table-layout: fixed; }
    .kt-tabel thead th:nth-child(1) { width: 28%; }
    .kt-tabel thead th:nth-child(2) { width: 17%; }
    .kt-tabel thead th:nth-child(3) { width: 15%; }
    .kt-tabel thead th:nth-child(4) { width: 15%; }
    .kt-tabel thead th:nth-child(5) { width: 15%; }
    .kt-tabel thead th:nth-child(6) { width: 10%; }
    .kt-tabel tbody td { overflow-wrap: break-word; padding-top: 11px; padding-bottom: 11px; }
    .kt-tabel .dsb-tabel-angka { white-space: nowrap; }

    .kt-utama { display: flex; flex-direction: column; gap: 4px; align-items: flex-start; }
    .kt-utama.is-kanan { align-items: flex-end; text-align: right; }
    .kt-tautan { text-decoration: none; color: inherit; }

    .kt-jenis {
        padding: 1px 7px; border-radius: 999px;
        font-size: .68rem; font-weight: 700; letter-spacing: .02em;
        text-transform: uppercase; white-space: nowrap;
    }
    .kt-jenis.is-open { background: #ecfdf5; color: #047857; }
    .kt-jenis.is-private { background: #eff6ff; color: #1d4ed8; }

    .kt-cap {
        font-size: .7rem; font-weight: 700; white-space: nowrap;
        color: var(--dsb-redup, #6b7280);
    }
    .kt-cap.is-awas { color: #b45309; }
    .kt-cap.is-bahaya { color: #be123c; }

    .kt-untung { font-weight: 800; font-size: 1rem; }
    .kt-untung.is-sehat { color: var(--dsb-aman, #047857); }
    .kt-untung.is-tipis { color: var(--dsb-awas, #b45309); }
    .kt-untung.is-rugi { color: var(--dsb-bahaya, #be123c); }
    .kt-untung.is-netral { color: var(--dsb-redup, #6b7280); }

    /* ===== Kartu uang: masuk, keluar, hasilnya ===== */
    .kt-uang {
        display: grid; gap: 16px;
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    @media (max-width: 991.98px) { .kt-uang { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575.98px) { .kt-uang { grid-template-columns: minmax(0, 1fr); } }

    .kt-uang-kolom {
        display: flex; flex-direction: column; gap: 9px;
        padding: 14px; border-radius: 14px;
        background: #fbfcfe; border: 1px solid var(--dsb-tepi, #e9edf3);
    }
    .kt-uang-data { margin: 0; }
    /* Yang MELIPAT labelnya, bukan angkanya. Bawaan .dsb-data-baris memberi
       lebar sisa kepada angka dan melarang labelnya melipat — pada kolom
       selebar sepertiga kartu itu membuat "Rp 3.150.000" patah jadi tiga
       baris, dan angka yang dipatahkan berhenti terbaca sebagai angka. */
    .kt-uang-data .dsb-data-baris { grid-template-columns: minmax(0, 1fr) auto; }
    .kt-uang-data .dsb-data-label { white-space: normal; }
    .kt-uang-data .dsb-data-nilai { white-space: nowrap; overflow-wrap: normal; }
    .kt-uang-awas { color: var(--dsb-bahaya, #be123c); font-weight: 700; }

    .kt-uang-bilah {
        margin-top: auto;
        display: flex; align-items: baseline; justify-content: space-between;
        gap: 10px; padding: 10px 12px; border-radius: 11px;
        background: #f1f5f9; border: 1px solid var(--dsb-tepi, #e9edf3);
    }
    .kt-uang-bilah-label {
        font-size: .72rem; font-weight: 800; letter-spacing: .04em;
        text-transform: uppercase; color: #475569;
    }
    .kt-uang-bilah-nilai {
        font-size: 1.05rem; font-weight: 800; color: #0f172a;
        font-variant-numeric: tabular-nums; white-space: nowrap;
    }
    .kt-uang-bilah.is-masuk { background: #eff6ff; border-color: #bfdbfe; }
    .kt-uang-bilah.is-masuk .kt-uang-bilah-label { color: #1d4ed8; }
    .kt-uang-bilah.is-keluar { background: #fff7ed; border-color: #fed7aa; }
    .kt-uang-bilah.is-keluar .kt-uang-bilah-label { color: #b45309; }

    /* Angka yang dicari mata saat layar dibuka. */
    .kt-uang-hasil {
        display: flex; flex-direction: column; gap: 2px;
        padding: 13px 14px; border-radius: 13px;
        background: #f0fdf4; border: 1px solid #bbf7d0;
    }
    .kt-uang-hasil.is-rugi { background: #fef2f2; border-color: #fecaca; }
    .kt-uang-hasil-label {
        font-size: .72rem; font-weight: 800; letter-spacing: .04em;
        text-transform: uppercase; color: #15803d;
    }
    .kt-uang-hasil.is-rugi .kt-uang-hasil-label { color: #b91c1c; }
    .kt-uang-hasil-nilai {
        font-size: 1.5rem; font-weight: 800; line-height: 1.15; color: #15803d;
        font-variant-numeric: tabular-nums;
    }
    .kt-uang-hasil.is-rugi .kt-uang-hasil-nilai { color: #b91c1c; }
    .kt-uang-hasil-ket { font-size: .76rem; color: var(--dsb-redup, #6b7280); }

    .kt-uang-nota {
        display: flex; align-items: flex-start; gap: 7px;
        padding: 8px 10px; border-radius: 10px;
        font-size: .8rem; line-height: 1.5;
        background: #f8fafc; border: 1px solid var(--dsb-tepi, #e9edf3);
    }
    .kt-uang-nota.is-naik { background: #f0fdf4; border-color: #bbf7d0; color: #166534; }
    .kt-uang-nota.is-turun { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
    .kt-uang-nota i { flex: 0 0 auto; margin-top: 2px; }

    /* ===== Sebab pergeseran ===== */
    .kt-sebab { margin-top: 18px; }
    /* Judul di ATAS keterangannya, bukan di sampingnya: sejajar, keterangan
       yang panjang mendorong judul kecilnya sampai terbaca seperti awalan
       kalimat yang sama. */
    .kt-sebab-kepala { display: flex; flex-direction: column; align-items: flex-start; gap: 3px; margin-bottom: 10px; }
    .kt-sebab-kepala .dsb-tabel-meta { font-size: .79rem; line-height: 1.5; }
    .kt-sebab-deret {
        display: grid; gap: 10px;
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
    @media (max-width: 991.98px) { .kt-sebab-deret { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575.98px) { .kt-sebab-deret { grid-template-columns: minmax(0, 1fr); } }

    .kt-sebab-butir {
        display: flex; align-items: center; gap: 10px;
        padding: 11px 12px; border-radius: 12px;
        background: #f8fafc; border: 1px solid var(--dsb-tepi, #e9edf3);
    }
    .kt-sebab-ikon {
        flex: 0 0 auto; width: 32px; height: 32px; border-radius: 10px;
        display: inline-flex; align-items: center; justify-content: center;
        background: #eef2f7; color: #64748b; font-size: .95rem;
    }
    .kt-sebab-teks { display: flex; flex-direction: column; gap: 1px; min-width: 0; }
    .kt-sebab-label { font-size: .76rem; color: var(--dsb-redup, #6b7280); }
    .kt-sebab-nilai { font-weight: 800; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .kt-sebab-butir.is-naik { background: #f0fdf4; border-color: #bbf7d0; }
    .kt-sebab-butir.is-naik .kt-sebab-ikon { background: #dcfce7; color: #15803d; }
    .kt-sebab-butir.is-naik .kt-sebab-nilai { color: #15803d; }
    .kt-sebab-butir.is-turun { background: #fef2f2; border-color: #fecaca; }
    .kt-sebab-butir.is-turun .kt-sebab-ikon { background: #fee2e2; color: #b91c1c; }
    .kt-sebab-butir.is-turun .kt-sebab-nilai { color: #b91c1c; }

    /* ===== Kaki keterangan ===== */
    .kt-kaki {
        display: flex; flex-direction: column; gap: 6px;
        margin-top: 16px; padding-top: 12px;
        border-top: 1px dashed var(--dsb-tepi, #e9edf3);
    }
    .kt-kaki-baris {
        display: flex; align-items: flex-start; gap: 7px;
        font-size: .79rem; line-height: 1.5; color: var(--dsb-redup, #6b7280);
    }
    .kt-kaki-baris i { flex: 0 0 auto; margin-top: 2px; }
    .kt-kaki-baris.is-awas { color: #b45309; }
    .kt-kaki-baris a { color: inherit; font-weight: 700; text-decoration: underline; }
</style>
