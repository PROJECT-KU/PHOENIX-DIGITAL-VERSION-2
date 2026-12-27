{{-- Tab berbentuk KARTU STATUS, dikelompokkan.

     Dipakai bersama Pesanan Toko dan Master Harga. Dipisah ke sini supaya
     satu rupa punya satu definisi: disalin ke dua berkas, yang satu pasti
     tertinggal begitu yang lain disentuh, dan dua layar yang seharusnya
     kembar mulai berbeda tanpa ada yang memutuskannya.

     Dasarnya bahasa rupa dasbor (partials/dasbor-gaya) — di sini hanya yang
     tidak ada di sana. Inline, bukan lewat Vite: public/build masuk
     .gitignore dan tidak ikut ter-deploy. --}}
@once
<style>
    /* ===== Judul kecil di dalam kartu tabel =====
       Hidup di sini, bukan di toko-gaya: ia dipakai layar mana pun yang
       memakai kartu tab — Pendaftaran Trip dan Lowongan ikut memakainya,
       dan keduanya sempat menggambarnya TANPA GAYA karena aturannya cuma
       ada di berkas gaya Pesanan Toko. Halamannya tetap 200, jadi tidak ada
       satu pun tanda bahwa rupanya hilang. */
    .pt-daftar-kepala {
        display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
        padding: 14px clamp(14px, 2vw, 18px); border-bottom: 1px solid #f1f5f9;
    }
    .pt-daftar-judul { flex: 1 1 auto; min-width: 0; }
    .pt-daftar-judul b { display: block; font-size: 1rem; font-weight: 800; color: #1c1f26; }
    .pt-daftar-judul span { display: block; font-size: .76rem; color: #94a3b8; }

    /* Lencana angka kecil — dipakai tombol "Saringan lainnya" di kedua layar. */
    .pt-tab-jumlah {
        min-width: 24px; height: 22px; padding: 0 7px; border-radius: 999px;
        display: inline-flex; align-items: center; justify-content: center;
        background: #f1f5f9; color: #475569; font-size: .72rem; font-weight: 800;
    }
    .pt-tab-jumlah.is-isi { background: #7c3aed; color: #fff; min-width: 20px; height: 20px; }

    /* ===== Tab sebagai kartu status (dua kelompok) ===== */
    /* Lebar kedua kelompok bisa disetel per layar lewat --grup-kolom.
       Pesanan Toko punya 7 tab lawan 3, jadi bawaannya 7fr/3fr; layar yang
       kelompoknya sama besar menyetelnya jadi 1fr/1fr. Dikunci di sini, satu
       kelompok yang isinya tiga kartu akan melar jadi dua kali lebar isinya. */
    .pt-grup-deret {
        display: grid; gap: 12px;
        grid-template-columns: var(--grup-kolom, minmax(0, 7fr) minmax(0, 3fr));
    }
    /* SATU kelompok mengisi lebar penuh.

       Bawaannya dua kolom (7fr + 3fr) karena layar Pesanan Toko memang punya
       dua kelompok. Layar yang cuma punya satu — Pelamar — meninggalkan
       kolom kedua menganggur: petak putih selebar sepertiga kartu di sebelah
       kanan deret tabnya, tanpa galat apa pun.

       Dipasang di sini supaya layar berikutnya tidak perlu mengingat
       menimpa --grup-kolom sendiri. */
    .pt-grup-deret:has(> .pt-grup:only-child) { grid-template-columns: minmax(0, 1fr); }
    @media (max-width: 1199.98px) { .pt-grup-deret { grid-template-columns: minmax(0, 1fr); } }
    /* Kolom, dan deret kartunya didorong ke bawah lewat margin-top: auto.

       Sejak keterangan kelompok boleh turun baris (lihat .pt-grup-kepala di
       bawah), kepala kiri bisa setinggi satu baris sementara kepala kanan dua
       baris — dan kartunya ikut bergeser, jadi dua deret yang berjajar
       berangkat dari garis yang berbeda. Petaknya sendiri sudah sama tinggi
       (grid merenggangkannya), jadi cukup kartunya yang dirapatkan ke dasar. */
    .pt-grup {
        min-width: 0; padding: 12px; background: #fff;
        border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 18px;
        display: flex; flex-direction: column;
    }
    .pt-grup > .pt-kartu-deret { margin-top: auto; }
    /* flex-wrap: keterangannya turun baris sendiri kalau tidak muat, bukan
       dipotong jadi "Jangan didia…".

       Judul kelompok ("Perlu dikerjakan hari ini") panjang dan tidak boleh
       menyusut, jadi pada kelompok sempit keterangannya nyaris tidak kebagian
       ruang — dan yang tersisa cuma elipsis. Keterangan itulah satu-satunya
       kalimat yang menjelaskan apa bedanya kelompok ini dengan kelompok di
       sebelahnya; dipotong, ia berhenti menjelaskan apa pun sambil tetap
       memakan tempat. Elipsisnya tetap ada sebagai jaring terakhir. */
    .pt-grup-kepala { display: flex; flex-wrap: wrap; align-items: baseline; gap: 2px 8px; padding: 0 4px 10px; min-width: 0; }
    .pt-grup-judul { flex: 0 0 auto; font-size: .7rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #f26522; }
    .pt-grup-ket { min-width: 0; font-size: .74rem; color: #94a3b8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pt-kartu-deret { display: grid; gap: 8px; grid-template-columns: repeat(var(--n, 4), minmax(0, 1fr)); }
    .pt-kartu-tab {
        --c: #7c3aed;
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;
        min-height: 104px; padding: 12px 8px; border-radius: 14px; cursor: pointer; text-align: center;
        background: #f8fafc; border: 1px solid transparent; color: #475569;
        transition: background .15s ease, border-color .15s ease, box-shadow .15s ease, transform .15s ease;
    }
    .pt-kartu-ikon {
        width: 38px; height: 38px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center;
        font-size: 1.05rem; color: var(--c); background: color-mix(in srgb, var(--c) 13%, #fff);
        transition: background .15s ease, color .15s ease;
    }
    /* Glif ditengahkan DI SINI, bukan disandarkan pada layarnya.

       Kotak ikonnya sudah flex dan memang menengahkan anaknya — tetapi yang
       ditengahkan adalah KOTAK BARIS si <i>, bukan glifnya. Kotak itu
       setinggi line-height halaman (25,2px di font 16,8px), dan kerangka
       template menyetel `.bi::before { vertical-align: sub }`, yang
       menurunkan glifnya lagi. Hasilnya glif duduk di bawah: terukur ruang
       16,5px di atas lawan 4,5px di bawah pada kotak 38px — pada tangkapan
       layar Titipan Saldo, 5px di bawah pusat kotaknya.

       Kenapa baru terlihat di sebagian layar: pembatalnya SUDAH ada, tapi
       berpagar `.dsb` dan `.bt-panel` di dasbor-gaya. Layar yang tidak
       memuat lembar itu — Titipan Saldo salah satunya — mewarisi bentuk
       template apa adanya, jadi bilah tab yang SAMA tergambar dua rupa
       tergantung layar mana yang membukanya. Itu persis yang diperingatkan
       di kepala tab-fitur: gaya bilah ini tidak boleh bergantung pada
       lembar gaya milik layarnya.

       display:flex pada <i> membuat kotaknya menyusut sepas glifnya, dan
       vertical-align tidak lagi berlaku pada anak wadah flex. vertical-align
       pada ::before tetap dinolkan supaya pembatalnya tidak bergantung pada
       satu mekanisme saja. */
    .pt-kartu-ikon i.bi { display: flex; align-items: center; justify-content: center; line-height: 1; }
    .pt-kartu-ikon i.bi::before { display: block; line-height: 1; vertical-align: baseline; }

    .pt-kartu-teks { display: flex; flex-direction: column; align-items: center; gap: 1px; min-width: 0; }
    .pt-kartu-angka { font-size: 1.2rem; font-weight: 800; line-height: 1.1; color: #1c1f26; font-variant-numeric: tabular-nums; }
    /* Label BOLEH melipat, dan itu koreksi — dulunya white-space: nowrap.

       nowrap pada petak grid minmax(0, 1fr) tidak membuat petaknya melebar;
       ia membuat tulisannya KELUAR dari kartunya dan menimpa label tetangga.
       Terukur di layar Sewa Kendaraan pada 1200px, tujuh pil dalam kartu
       selebar ~660px: enam label meluber dan empat pasang benar-benar
       bertindihan — "Baru masukSudah dijawabaru bayar DPedang dipakai".
       Pada 1280px masih tiga pasang. Yang hilang bukan kerapiannya: label
       itu satu-satunya yang menyebut angka di atasnya menghitung apa.

       break-word, bukan anywhere: satu kata yang memang lebih lebar daripada
       kartunya baru dipenggal sebagai jalan terakhir, bukan setiap kata
       dipenggal begitu baris pertama penuh. */
    .pt-kartu-label {
        font-size: .76rem; font-weight: 700; line-height: 1.25; color: #64748b;
        overflow-wrap: break-word;
    }
    .pt-kartu-tab.is-nol .pt-kartu-angka { color: #cbd5e1; }
    .pt-kartu-tab.is-aktif {
        background: color-mix(in srgb, var(--c) 8%, #fff); border-color: color-mix(in srgb, var(--c) 45%, #fff);
        box-shadow: 0 6px 16px -8px color-mix(in srgb, var(--c) 60%, transparent);
    }
    .pt-kartu-tab.is-aktif .pt-kartu-ikon { background: var(--c); color: #fff; }
    .pt-kartu-tab.is-aktif .pt-kartu-angka, .pt-kartu-tab.is-aktif .pt-kartu-label { color: var(--c); }
    .pt-kartu-tab:focus-visible { outline: 2px solid var(--c); outline-offset: 2px; }
    @media (hover: hover) and (pointer: fine) {
        .pt-kartu-tab:not(.is-aktif):hover { background: #fff; border-color: color-mix(in srgb, var(--c) 30%, #fff); transform: translateY(-1px); }
    }
    /* Layar sempit: kartu MEMBUNGKUS ke baris berikutnya, tidak digulir.

       Dulu di sini satu jalur mendatar yang bisa digeser, lengkap dengan
       kabut penanda di tepi kanannya. Bentuk itu dibuang, dan alasannya
       terukur pada daftar Sewa Kendaraan di 390px: dari tujuh pil, yang
       terlihat cuma "Semua", "Baru masuk", dan separuh "Sudah dijawab".
       Empat sisanya — termasuk "Belum ada vendor" dan "Belum kembali",
       dua yang paling sering dituju — baru ada kalau seseorang menggesernya.

       Pil yang harus dicari dengan menggeser sama saja dengan tidak ada.
       Dan yang hilang bersamanya bukan cuma namanya: ANGKA di sebelah nama
       itulah isi utamanya, satu-satunya yang menjawab "ada pekerjaan di sana
       atau tidak" tanpa menekan apa pun dulu. Kabut penanda tadi mengakui
       masalahnya tanpa menyelesaikannya — ia memberi tahu ada yang
       tersembunyi, bukan menampilkannya.

       Yang ditukar cuma tinggi: tiga baris pil menggantikan satu jalur yang
       setengah isinya di luar layar. Menggulir ke bawah memang sudah menjadi
       cara orang membaca halaman; menggulir ke samping tidak. */
    @media (max-width: 767.98px) {
        /* Tetap petak, cuma jumlah kolomnya yang dihitung sendiri oleh
           browser: --n (tujuh) tidak muat di ponsel mana pun.

           auto-fill, BUKAN flex-wrap. Keduanya sama-sama membungkus, tapi
           pada flex baris terakhir yang isinya satu akan MELAR selebar
           kartunya — "Batal" sendirian terbaca seperti pengumuman, bukan
           seperti salah satu dari tujuh pilihan yang setara. Dengan petak,
           kolomnya tetap selebar yang lain dan sisanya kosong begitu saja,
           persis seperti baris terakhir daftar mana pun.

           minmax(104px, 1fr) + min-width: 0 pada kartunya: tanpa itu nama
           terpanjang ("Belum ada vendor") menolak menyusut di bawah lebar
           katanya dan deretnya melebarkan dirinya sendiri — gulir mendatar
           yang sama, lewat pintu lain. */
        .pt-kartu-deret { grid-template-columns: repeat(auto-fill, minmax(104px, 1fr)); }
        .pt-kartu-tab { min-width: 0; min-height: 96px; }
    }
</style>
@endonce
