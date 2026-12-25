{{-- ====== GAYA BERSAMA BORANG UANG: keterangan medan & kotak unggah ======

     Dipakai borang "catat pembayaran" pendaftaran DAN sewa. Ditulis @once
     supaya dua borang di satu halaman tidak menuliskan blok gaya yang sama
     dua kali.

     Di sini, BUKAN di gaya layarnya: selektor yang menyebut nama layar
     (.pd-detail / .sw-bantu-halaman) tidak bisa dipakai layar lain, dan itu
     persis yang membuat gaya disalin alih-alih dipakai bersama. --}}
@once
<style>
    /* ===== Keterangan di bawah medan adalah PIL, bukan teks menggantung =====

       Permintaan pemilik proyek, dua kali: "berikan span pada teks di bawah
       inputan", lalu "kenapa belum ada warna nya span nya". Yang dimintanya
       bukan elemen pembungkus — itu tafsiran yang meleset dua putaran —
       melainkan BENTUK BERWARNA, seperti lencana.

       Dan permintaannya menyelesaikan cacat yang nyata. Teks abu yang
       menggantung di bawah kotak isian tidak punya batas: pada borang ini
       "Sesuai yang tertera di mutasi rekening." berdiri sejajar dengan label
       "Catatan" di bawahnya, ukuran hurufnya hampir sama, jadi mata tidak
       punya tanda mana keterangan kotak di atasnya dan mana label kotak
       berikutnya. Pil memberi tanda itu tanpa satu kata pun tambahan.

       Bentuk, warna, dan jaraknya disamakan dengan .dk-ket di layar Daftarkan
       Rombongan — pil yang sudah disetujui di sana. Dua pil keterangan dengan
       dua rupa berbeda membuat yang satu terbaca sebagai sesuatu yang lain.

       width: fit-content, bukan inline-flex: keduanya membuat pil mengecil
       mengikuti isinya, tetapi inline-flex menjadikannya elemen sebaris —
       dan dua keterangan berturut-turut akan berjajar di SATU baris. */
    .ob-ket {
        display: flex; align-items: flex-start; gap: 6px;
        width: fit-content; max-width: 100%;
        margin-top: 6px; padding: 5px 10px;
        border-radius: 9px;
        /* Tintanya #475569, bukan --dsb-redup. Terukur: #6b7280 di atas
           #f1f5f9 hanya 4,05:1 — di bawah ambang 4,5:1, dan ini teks
           terkecil di borang. #475569 mencapai 6,3:1. */
        background: #f1f5f9; color: #475569;
        font-size: .76rem; font-weight: 500; line-height: 1.5;
    }
    .ob-ket > i.bi { flex: 0 0 auto; margin-top: .12em; color: #64748b; }
    .ob-ket > span { min-width: 0; }
    .ob-ket strong { color: #334155; font-weight: 700; }

    /* Tautan di dalam pil: warna tindakan, bukan tinta keterangan. Tautan
       sewarna teks sekitarnya tidak terbaca sebagai sesuatu yang bisa
       ditekan — dan pil ini kadang satu-satunya jalan ke layar tempat
       datanya ditambahkan. */
    /* Namanya tidak boleh terbelah. Terukur di 390px: "Vendor Sewa" pecah
       jadi dua baris (getClientRects → 2 kotak), dan nama menu yang terputus
       di tengah berhenti terbaca sebagai nama menu — yang dicari orang di
       sidebar jadi "Vendor", yang daftarnya bukan ini. */
    .ob-ket a { color: var(--dsb-utama); font-weight: 700; text-decoration: none; white-space: nowrap; }
    .ob-ket a:hover { text-decoration: underline; }

    /* Galat memakai pil yang sama bentuknya, merah. Pesan galat yang
       bentuknya lain dari keterangannya membuat baris di bawah medan
       berganti rupa tepat pada saat admin paling perlu membacanya. */
    .ob-galat {
        display: flex; align-items: flex-start; gap: 6px;
        width: fit-content; max-width: 100%;
        margin-top: 6px; padding: 5px 10px;
        border-radius: 9px;
        background: #fef2f2; color: #991b1b;
        font-size: .76rem; font-weight: 600; line-height: 1.5;
    }
    .ob-galat > i.bi { flex: 0 0 auto; margin-top: .12em; }

    /* ===== Kotak unggah bukti =====

       Yang ada sebelumnya <input type="file"> apa adanya: tombol kelabu
       "Choose File" dengan tulisan "no file selected" di sebelahnya — satu-
       satunya kendali di borang ini yang rupanya ditentukan peramban, bukan
       lemon, dan satu-satunya yang berbahasa Inggris. Di layar yang seluruh
       medannya berkotak 11px bertepi rambut, ia terbaca seperti potongan
       halaman lain yang tak sengaja ikut tertempel.

       Tepinya PUTUS-PUTUS, bukan utuh: itu yang membedakan "tempat menaruh
       sesuatu" dari "kotak yang menunggu diketik" tanpa perlu kata-kata, dan
       bentuk yang sama sudah dipakai di seluruh web. Tingginya mengikuti
       .dsb-isian supaya ia sejajar dengan medan di sebelahnya — kotak unggah
       yang lebih tinggi membuat barisnya miring. */
    .ub-kotak {
        display: flex; align-items: center; gap: 10px;
        /* Tingginya DISAMAKAN dengan .dsb-isian, bukan dikira-kira: ikon
           26px + padding 6+6 + tepi 1+1 = 40px, angka yang sama dengan
           min-height isian biasa. Terukur sebelumnya 44 lawan 41, dan selisih
           tiga piksel itu cukup membuat baris terakhir borang terbaca
           miring. */
        width: 100%; min-height: 40px; padding: 6px 12px;
        border: 1px dashed #cbd5e1; border-radius: 11px;
        background: #fbfcfe; cursor: pointer;
        transition: border-color .15s ease, background .15s ease;
    }
    .ub-kotak:hover { border-color: #c4b5fd; background: #faf7ff; }

    /* Fokusnya WAJIB terlihat: isiannya tersembunyi, jadi tanpa ini
       keyboard sampai di medan ini tanpa satu pun tanda. */
    .ub-kotak:focus-within {
        border-color: #c4b5fd; box-shadow: 0 0 0 3px rgba(124, 58, 237, .14);
    }
    .ub-kotak.is-galat { border-color: #fca5a5; background: #fef2f2; }

    /* Tersembunyi tetapi masih bisa difokus keyboard — bukan display:none,
       yang mencabutnya dari urutan tab sama sekali. */
    .ub-berkas {
        position: absolute; width: 1px; height: 1px;
        padding: 0; margin: -1px; overflow: hidden;
        clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
    }

    .ub-ikon {
        display: inline-flex; align-items: center; justify-content: center;
        width: 26px; height: 26px; flex: 0 0 26px; border-radius: 8px;
        background: color-mix(in srgb, var(--dsb-utama) 10%, transparent);
        color: var(--dsb-utama); font-size: .82rem;
    }
    .ub-teks { min-width: 0; line-height: 1.3; }
    .ub-teks > strong {
        display: block; font-size: .82rem; font-weight: 700; color: var(--dsb-tinta);
    }
    .ub-teks > small { font-size: .72rem; font-weight: 500; color: var(--dsb-redup); }

    /* ===== Sesudah berkasnya terpilih =====
       Nama berkas saja tidak cukup: "IMG_20261225_0931.jpg" tidak memberi
       tahu apa pun tentang isinya, dan bukti yang salah unggah baru ketahuan
       sesudah tersimpan di Orcha. Petaknya sendiri yang diperlihatkan. */
    .ub-terisi {
        display: flex; align-items: center; gap: 10px;
        width: 100%; min-height: 40px; padding: 4px 6px 4px 4px;
        border: 1px solid var(--dsb-tepi); border-radius: 11px; background: #fff;
    }
    /* Petak: ikon di dasar, gambar ditumpuk di atasnya. Gambar yang gagal
       membuang dirinya sendiri dan yang di bawah muncul kembali. */
    .ub-petak {
        position: relative;
        display: inline-flex; align-items: center; justify-content: center;
        width: 30px; height: 30px; flex: 0 0 30px;
        border-radius: 8px; overflow: hidden;
        background: #f1f5f9; color: #64748b; font-size: .85rem;
    }
    .ub-gambar {
        position: absolute; inset: 0;
        width: 100%; height: 100%; border-radius: 8px; object-fit: cover;
    }
    .ub-gambar-kosong {
        display: inline-flex; align-items: center; justify-content: center;
        width: 30px; height: 30px; flex: 0 0 30px; border-radius: 8px;
        background: #f1f5f9; color: #64748b; font-size: .85rem;
    }
    .ub-nama {
        flex: 1 1 auto; min-width: 0;
        font-size: .8rem; font-weight: 600; color: var(--dsb-tinta);
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    }

    /* Membuang bukti BUKAN tindakan merusak: berkasnya belum tersimpan di
       mana pun, dan menggantinya adalah hal yang paling sering dilakukan di
       sini. Merah pekat untuk ini akan membuat merah berhenti berarti di
       layar yang punya tombol batalkan nota sungguhan. */
    .ub-buang {
        display: inline-flex; align-items: center; justify-content: center;
        width: 30px; height: 30px; flex: 0 0 30px;
        border: 0; border-radius: 8px;
        background: #f1f5f9; color: #64748b; font-size: .72rem;
        transition: background .15s ease, color .15s ease;
    }
    .ub-buang:hover { background: #fee2e2; color: #991b1b; }
</style>
@endonce
