@section('title')
Susun RAB || lemon
@stop

{{-- Penyusun RAB.

     Semua perbandingan dirakit jadi boolean di blok php di bawah ini, bukan
     ditulis di kondisi direktif: tanda "lebih besar" di kondisi direktif blok
     membuat Livewire melewatkan penanda morph-nya (PenandaMorphAdminTest). --}}
@php
    $ada = $rab !== [];
    $r = $rab['ringkasan'] ?? [];
    $jumlahHari = max(1, (int) ($rab['jumlah_hari'] ?? 1));
    $sudahPendaftaran = ! empty($rab['kode_pendaftaran']);
    $statusKini = $rab['status'] ?? 'draf';
    $kosakata = $katalog['kosakata'] ?? [];

    $kegiatanPerHari = [];
    foreach ($itinerary as $i => $k) {
        $kegiatanPerHari[$k['hari_ke']][$i] = $k;
    }
    $kegiatanAktif = $kegiatanPerHari[$hariAktif] ?? [];

    /*
     | Hari mana saja yang digambar.
     |
     | Dihitung DI SINI, bukan lewat direktif php sebaris di tengah berkas:
     | blok php berikutnya akan ikut tertelan sampai penutupnya, dan
     | galatnya menunjuk penutup perulangan yang tidak bersalah.
     |
     | Nama direktifnya sengaja TIDAK ditulis utuh di komentar ini —
     | penjaga penanda morph memindai sumbernya mentah, dan kata di dalam
     | komentar pun ikut terhitung sebagai direktif.
     */
    $hariDitampilkan = $semuaHari ? $kegiatanPerHari : [$hariAktif => $kegiatanAktif];

    // Dirakit di sini juga, dengan alasan yang sama: direktif php sebaris
    // di tengah berkas membuat blok php berikutnya ikut tertelan.
    $tautanWa = $ada ? $this->tautanWa() : null;
    $hariAktifKosong = $kegiatanAktif === [];
    $idxPertama = array_key_first($kegiatanAktif);
    $idxTerakhir = array_key_last($kegiatanAktif);

    $destinasiDipakai = collect($itinerary)->pluck('destinasi')->filter()->flip()->all();
    $kata = mb_strtolower(trim($cariDestinasi));
    $semuaDestinasi = collect($katalog['destinasi'] ?? []);
    $destinasi = $semuaDestinasi
        ->filter(fn ($d) => $kata === '' || str_contains(mb_strtolower($d['nama'].' '.($d['daerah'] ?? '')), $kata))
        ->values()->all();

    /*
     | Dua keadaan kosong yang berbeda, dan sebelumnya keduanya diberi
     | kalimat yang sama.
     |
     | Katalognya memang kosong untuk provinsi ini — itu pekerjaan di menu
     | Destinasi Populer. Atau katalognya penuh tetapi pencariannya tidak
     | menemukan apa-apa — itu bukan pekerjaan siapa pun, cuma kata yang
     | tidak ada di daftar. Mengaku "tidak ada destinasi katalog untuk
     | provinsi ini" padahal ada sepuluh membuat admin pergi mengisi data
     | yang sudah terisi.
     */
    /*
     | Sedang mencari? Hasil dari Orcha yang dipakai, bukan saringan lokal.
     |
     | Jawaban peladen sudah memuat katalog SELURUH provinsi digabung dengan
     | destinasi yang hanya hidup di master harga — lebih lengkap daripada
     | apa pun yang bisa disaring di layar. Saringan lokal tetap dipakai saat
     | kotaknya kosong, dan untuk satu huruf yang sengaja tidak ditembakkan
     | ke peladen.
     */
    $sedangMencari = $kata !== '';
    $pakaiHasilServer = mb_strlen($kata) >= 2;
    $daftarTempat = $pakaiHasilServer ? $hasilCari : $destinasi;

    $katalogKosong = $semuaDestinasi->isEmpty();
    $cariTanpaHasil = $sedangMencari && $daftarTempat === [];
    $tanpaDestinasi = $daftarTempat === [];

    /*
     | Item wajib yang BELUM ada di RAB ini.
     |
     | Master harga bertanda `otomatis` ikut sendiri ke RAB yang BARU dibuat.
     | RAB yang sudah ada tidak disentuh — penawaran yang mungkin sudah
     | terkirim tidak boleh berubah harganya sendiri — jadi untuk RAB lama
     | item itu masuk lewat tombol "Ambil ulang". Tanpa baris ini tidak ada
     | apa pun yang memberi tahu bahwa ada yang belum ikut, dan tombolnya
     | tidak akan pernah ditekan.
     */
    $sudahDariMaster = collect($r['baris'] ?? [])->pluck('master_harga_id')->filter()->map(fn ($x) => (int) $x)->all();
    $wajibBelum = collect($katalog['master'] ?? [])
        ->filter(fn ($m) => ! empty($m['otomatis']) && ($m['satuan'] ?? '') !== 'unit')
        ->reject(fn ($m) => in_array((int) $m['id'], $sudahDariMaster, true))
        ->pluck('nama')->values()->all();

    $masterPerKategori = collect($katalog['master'] ?? [])->groupBy('kategori_label')->all();
    // Urutan kategorinya sudah dari Orcha (tiket, transportasi, akomodasi, …).
    $barisPerKategori = collect($r['baris'] ?? [])->groupBy('kategori_label')->all();
    /*
     | Warna pita kartu biaya, per kategori. Sama perannya dengan warna
     | jenis kegiatan di itinerary: yang perlu dibedakan sekilas cuma
     | GOLONGANnya — tiket, armada, kamar — bukan tiap barisnya.
     */
    $warnaKategori = [
        'tiket' => '#b45309',
        'transportasi' => '#1d4ed8',
        'akomodasi' => '#047857',
        'konsumsi' => '#be123c',
        'pemandu' => '#7c3aed',
    ];
    $tanpaBiaya = $barisPerKategori === [];
    $adaTanpaTiket = $tanpaTiket !== [];
    $hargaBasi = (bool) ($r['ada_harga_basi'] ?? false);
    /* Ada baris yang harga bekunya tidak cocok lagi dengan tanggal
       kunjungannya — tanggal berangkat atau itinerary-nya digeser sesudah
       biaya ditarik. Harganya TIDAK ikut bergeser; itu aturannya. */
    $hargaSalahHari = (bool) ($r['ada_harga_salah_hari'] ?? false);

    /* Musim yang memuat tanggal berangkat, dan baris yang jatuh di dalamnya
       tanpa punya tarif musim. Keduanya dari ringkasan, bukan dihitung di
       layar: aturan "tanggal mana menentukan harga" tinggal di HargaHari,
       dan salinannya di sini akan berselisih begitu salah satunya diubah. */
    $musimPerjalanan = $r['musim_perjalanan'] ?? null;
    $musimBelum = $r['musim_belum_diisi'] ?? [];

    /* Akomodasi menutup berapa malam dari perjalanan ini. null berarti tidak
       ada yang bisa dikatakan — belum ada baris menginap, atau perjalanannya
       memang sehari. Dibaca dengan ?? supaya Orcha yang belum dideploy tidak
       mematikan layarnya. */
    $malamAkomodasi = $r['malam_akomodasi'] ?? null;
    /* Baris yang harganya masih Rp 0 — umumnya item wajib yang baru masuk
       sendiri (dokumentasi, P3K, banner, tour leader) dan belum diisi
       harganya di Master Harga. Nol bukan galat, jadi yang benar menyebut
       namanya, bukan menolak menghitung. */
    $hargaNol = array_values(array_filter((array) ($r['harga_nol'] ?? [])));
    // Daftarnya dari kosakata Orcha — lihat OrchaRabSusun::satuanBerkapasitas().
    $manualBerkapasitas = in_array($manual['satuan'] ?? '', $this->satuanBerkapasitas(), true);

    /* Vendor untuk jendela biaya lain-lain.
       -------------------------------------------------------------------
       DIHITUNG DI SINI, bukan di sebelah markahnya — dan itu bukan selera.

       Blade mengambil blok PHP dengan satu pola tak rakus yang berjalan dari
       ATAS berkas: pembuka pertama dipasangkan dengan penutup pertama yang
       ditemukannya. Berkas ini memakai tiga pembuka SEBARIS berkurung (saran
       kendaraan, tawaran tiket, sisi master) yang memang tidak punya penutup
       sendiri. Begitu ada satu blok berpenutup baru DI BAWAHNYA, pembuka
       sebaris yang pertama mendapat pasangan: seluruh isi di antara keduanya
       — ribuan baris markah — tertelan jadi satu blok PHP mentah, dan yang
       muncul cuma "Undefined variable" yang menunjuk variabel tidak bersalah.

       Blok paling atas ini berdiri SEBELUM ketiga pembuka sebaris itu, jadi
       aman. Nama direktifnya sengaja TIDAK ditulis mentah di komentar ini:
       penutup yang tertulis di sini pun ikut dihitung polanya, dan komentar
       yang menjelaskan jebakan itu akan menghidupkannya kembali. Dijaga
       BladePhpSebarisTest. */
    $daftarVendor = collect($katalog['vendor'] ?? []);
    $vendorTerpilih = (string) ($manual['vendor_id'] ?? '');
    $vendorKiniManual = $daftarVendor->firstWhere('id', (int) $vendorTerpilih);

    $barisVendorManual = $daftarVendor->map(fn ($v) => [
        'nilai' => (string) $v['id'],
        'label' => $v['nama'],
        // Jenis dan nomor ikut DICARI, bukan cuma dibaca: vendor kerap
        // diingat lewat nomornya, bukan namanya.
        'ket' => trim(implode(' · ', array_filter([$v['jenis'] ?? null, $v['kontak'] ?? null]))),
        'lencana' => null,
        'hapus' => null,
        'sunting' => null,
    ])->values();
    // Kedua jenis persen memakai kotak isian bersatuan "%", bukan rupiah.
    $marginPersen = in_array($marginJenis, ['persen', 'persen_harga'], true);
    $marginDariHarga = $marginJenis === 'persen_harga';
    $marginBelumTersimpan = $marginJenis !== ($rab['margin_jenis'] ?? $marginJenis);

    $tanggalTeks = ! empty($rab['tanggal_mulai'])
        ? \Illuminate\Support\Carbon::parse($rab['tanggal_mulai'])->locale('id')->translatedFormat('j M Y')
        : 'Tanggal belum pasti';
    $bolehJadiPendaftaran = ! $sudahPendaftaran && $statusKini !== 'batal' && ! $tanpaBiaya;
    /*
     | Paket wisata publik yang dirakit dari RAB ini.
     |
     | Status tayangnya ikut dibaca, bukan cuma keberadaannya: paket draf
     | tidak pernah muncul di halaman pendaftaran, dan admin yang mengira
     | tripnya sudah terbuka baru tahu saat tidak ada satu pun yang mendaftar.
     */
    $paketRab = $rab['paket'] ?? null;
    $paketTayang = (bool) ($paketRab['tayang'] ?? false);

    $openTrip = ($rab['jenis'] ?? 'private') === 'open';
    $pesertaDasar = (int) ($r['peserta_dasar'] ?? ($rab['jumlah_peserta'] ?? 1));
    $simulasi = $r['simulasi'] ?? [];
    $impasPeserta = $r['bep_peserta'] ?? null;
    $adaImpas = $impasPeserta !== null;
    $impasTercapai = (bool) ($r['bep_tercapai'] ?? false);
    $dibawahImpas = $openTrip && $impasPeserta !== null && ! $impasTercapai;

    // Negosiasi. Dirakit di sini bersama perbandingan lain, bukan di @php
    // sebaris di antara direktif — lihat catatan di bawah.
    $negoAktif = (bool) ($r['nego_aktif'] ?? false);
    $negoRugi = (bool) ($r['nego_rugi'] ?? false);
    // Seluruh angka perbandingan dibaca dari SATU blok. Sempat ada
    // kembarannya sebagai kunci datar, dan kembaran itu langsung menuliskan
    // "turun Rp 0" di atas tabel yang menunjukkan turun Rp 26.000.
    $nego = $r['nego'] ?? null;
    $perOrang = $r['per_orang'] ?? [];
    $tambahanBulat = (int) ($r['tambahan_pembulatan'] ?? 0);
    $pembulatanTeks = 'Rp '.number_format((int) $pembulatan, 0, ',', '.');
    /*
     | Cadangannya seminimal mungkin — hanya "tanpa pembulatan" dan nilai
     | yang sedang dipakai RAB ini. Menyalin ulang daftar panjang di sini
     | akan jadi daftar kedua yang diam-diam melenceng dari Orcha, persis
     | masalah yang baru saja dibereskan.
     */
    $pilihanPembulatan = $kosakata['pembulatan'] ?? [1 => 'Rp 1 · tanpa pembulatan', (int) $pembulatan => $pembulatanTeks];
    $bulatMelampauiMargin = $tambahanBulat > (int) ($r['margin_diminta'] ?? 0);
    $untungSehat = (float) ($r['persen_untung'] ?? 0) >= 10;
    $untungRugi = (float) ($r['persen_untung'] ?? 0) < 0;
    // Persen ditulis dengan %, nominal dengan Rp — jenisnya yang menentukan,
    // bukan tebakan dari besar angkanya.
    $marginDimintaKet = match ($rab['margin_jenis'] ?? 'persen') {
        'persen' => ($rab['margin_nilai'] ?? 0).'% dari modal',
        'persen_harga' => ($rab['margin_nilai'] ?? 0).'% dari harga jual',
        'per_orang' => 'Rp '.number_format((int) ($rab['margin_nilai'] ?? 0), 0, ',', '.').' per orang',
        default => 'ditetapkan untuk rombongan',
    };
    $negoSelisih = (int) ($nego['selisih']['harga_per_orang'] ?? 0);
    $negoTurun = $negoSelisih < 0;
    $negoSelisihTeks = 'Rp '.number_format(abs($negoSelisih), 0, ',', '.');

    /*
     | Perbandingannya dirakit di sini, BUKAN di @php sebaris di antara
     | direktif. Tanda "lebih besar" di sana membuat Livewire melewatkan
     | penanda morph @foreach-nya, dan tiap pembaruan sesudahnya rusak di
     | Block.appendChild — tanpa satu pun galat yang menyebut sebabnya.
     | Dijaga PenandaMorphAdminTest.
     */
    $amanLaba = fn (array $s) => $s['laba'] >= 0;

    /*
     | Angka pendek untuk tabel simulasi.
     |
     | Panel ringkasannya cuma selebar sepertiga layar, dan tiga kolom
     | rupiah penuh membuat kolom terakhir — justru yang paling dicari —
     | terpotong tepi kartu. Yang dibaca di tabel ini besarannya, bukan
     | rupiah ke rupiah; angka telitinya sudah ada di atas.
     */
    $pendek = function ($angka) {
        $n = (int) $angka;
        $tanda = $n < 0 ? '−' : '';
        $a = abs($n);

        if ($a >= 1_000_000) {
            return $tanda.'Rp '.rtrim(rtrim(number_format($a / 1_000_000, 1, ',', '.'), '0'), ',').' jt';
        }

        if ($a >= 1_000) {
            return $tanda.'Rp '.number_format($a / 1_000, 0, ',', '.').' rb';
        }

        return $tanda.'Rp '.number_format($a, 0, ',', '.');
    };

    /*
     | Warna per jenis kegiatan — peta yang SAMA dengan kedua PDF, supaya
     | satu perjalanan tidak memakai warna berbeda untuk hal yang sama di
     | layar dan di berkas yang dicetak dari layar itu.
     |
     | Jenisnya datang dari Orcha (BerkasRab::jenis), tidak ditebak di sini.
     */
    $rupaKegiatan = [
        'destinasi' => ['Destinasi', '#1f7a44'],
        // Bukan biru merek lama: menuliskannya langsung dilarang di layar
        // Orcha (OrchaTampilanSeragamTest), dan satu tempat yang terlewat
        // cukup untuk meninggalkan biru di tengah halaman ungu. Birunya
        // diganti di sini DAN di kedua PDF, supaya tetap sepasang.
        //
        // Kodenya sengaja tidak dikutip di komentar ini: pemindainya membaca
        // seluruh berkas, jadi menyebut yang dilarang untuk menjelaskan
        // larangannya justru melanggarnya.
        'perjalanan' => ['Perjalanan', '#0369a1'],
        'makan' => ['Makan / singgah', '#e0912f'],
        'snack' => ['Snack', '#0e7490'],
        'istirahat' => ['Istirahat', '#6d28d9'],
        'lain' => ['Kegiatan', '#64748b'],
    ];
    $rupaDari = fn (array $k) => $rupaKegiatan[$k['jenis'] ?? 'lain'] ?? $rupaKegiatan['lain'];

    // Total tiap kategori, dikunci labelnya — supaya pita kategori di tabel
    // biaya membawa angkanya sendiri, bukan cuma nama yang melintang.
    $totalKategori = collect($r['per_kategori'] ?? [])->keyBy('label')->all();
@endphp

<div>
    {{-- Bahasa rupa dsb-* milik dasbor lemon — patokan yang sama dengan
         dasbor Orcha, jejak audit, dan daftar RAB. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')
    {{-- Jendela pencarian master harga memakai pilihPopup(); gaya DAN
         perilakunya hidup di partial yang sama, jadi memuat salah satunya
         saja tidak pernah cukup. --}}
    @include('livewire.pages.admin.orcha.partials.pilih-popup')

    <style>
        /* Dua kolom lewat sistem 12 kolom rak dsb (k-8 / k-4), bukan grid
           bikinan sendiri: ".dsb-rak > *" memaksa span 12 pada tiap anaknya,
           jadi template kolom buatan sendiri kalah tanpa satu pun tanda —
           keduanya tetap bertumpuk dan terbaca seperti CSS yang tidak sampai. */
        .rb-kolom { display: flex; flex-direction: column; gap: clamp(12px, 1.2vw, 16px); min-width: 0; }

        /* Isian yang bergandengan dengan tombol atau satuannya.

           Bukan .input-group Bootstrap lagi: aturan lebarnya dirancang untuk
           .form-control, dan .dsb-isian yang selebar penuh melempar pasangannya
           ke baris berikutnya — terbaca seperti tata letak yang jebol. */
        .rb-gandeng { display: flex; align-items: stretch; gap: 8px; }
        .rb-gandeng > .dsb-isian { flex: 1 1 auto; min-width: 0; }
        .rb-gandeng > .dsb-tombol, .rb-gandeng > .rb-gandeng-teks { flex: 0 0 auto; }
        /* Dua kolom: jadwal yang sedang disusun, dan persediaan yang tinggal
           diklik. Lebar kanannya dipatok supaya cip-cipnya melipat rapat —
           deret cip yang melebar membuat baris terakhirnya hampir kosong. */
        /* Jadwal selebar kartu, pemilih di BAWAHnya — bukan dua kolom.

           Dua kolom sempat dicoba dan salah: baris kegiatan butuh lebar
           (rentang jam + nama + keterangan + empat tombol), dan dijepit jadi
           sepertiga kartu ia meluber keluar kolomnya. Yang menyebabkan ruang
           kosong di susunan lama bukan arah tumpukannya, melainkan deret cip
           yang melipat ragged — itu yang diperbaiki di bawah. */
        .rb-itin-jadwal { min-width: 0; display: flex; flex-direction: column; }
        .rb-kegiatan-bebas { margin-top: 10px; }

        .rb-itin-pilih {
            margin-top: 14px; padding: 13px; border-radius: 13px;
            background: #fbfcfe; border: 1px solid var(--dsb-tepi, #e9edf3);
        }
        /* Kepala pemilih: judul di kiri, kotak cari di kanan — satu baris,
           bukan dua, karena keduanya pendek. */
        .rb-pilih-kepala {
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 4px 12px; margin-bottom: 10px;
        }
        .rb-pilih-judul { display: flex; flex-direction: column; gap: 1px; min-width: 0; }
        .rb-pilih-kepala strong { font-size: .86rem; color: var(--dsb-tinta, #1c1f26); }
        .rb-pilih-kepala .rab-tiket { color: #b7791f; }
        .rb-pilih-cari { width: auto; min-width: 220px; flex: 0 1 260px; }
        /* Pesan kosong duduk di dalam grid cip, jadi ia harus MEMBENTANG
           seluruh kolomnya. Tanpa itu ia terjepit selebar satu cip (120px)
           dan kalimatnya terpotong di tengah — pesan yang menjelaskan
           keadaan justru jadi keadaan yang perlu dijelaskan. */
        .rb-pilih-kosong {
            /* Selebar penuh. Dulu grid-column: 1 / -1; deretnya kini flex,
               dan di flex yang menyatakan "sebaris sendiri" adalah basis 100%. */
            flex: 1 1 100%; font-size: .76rem;
            color: var(--dsb-redup, #6b7280); line-height: 1.5;
        }
        /* Kedua tombolnya MEMANJANG mengisi barisnya: dipaku lebar isinya,
           separuh baris menganga di kanannya — pola yang sama dengan bilah
           tindakan dan baris tab hari. */
        .rb-kosong-aksi { display: flex; flex-wrap: wrap; gap: 6px; }
        .rb-kosong-aksi .dsb-tombol { flex: 1 1 auto; justify-content: center; }

        .rb-pilih-pisah {
            margin: 11px 0 7px; padding-top: 10px; border-top: 1px solid var(--dsb-tepi, #e9edf3);
            font-size: .7rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
            color: var(--dsb-redup, #6b7280);
        }

        /* Hari kosong: kotak berpenanda, bukan satu baris miring yang
           melayang — yang melayang terbaca sebagai sisa, bukan sebagai
           keadaan yang disengaja. */
        .rb-hari-kosong {
            /* flex: 1 — mengisi sisa tinggi kolomnya, jadi hari yang masih
               kosong tampil sebagai bidang yang memang disediakan, bukan
               sebagai kekosongan yang tertinggal. */
            flex: 1; display: flex; align-items: center; gap: 10px;
            padding: 13px; border-radius: 12px;
            background: #f8fafc; border: 1px dashed var(--dsb-tepi, #e9edf3);
        }
        .rb-hari-kosong strong { display: block; font-size: .86rem; color: var(--dsb-tinta, #1c1f26); }
        .rb-hari-kosong .dsb-kartu-sub { line-height: 1.45; }

        /* Deret kegiatan baku. Chip, bukan tombol penuh: ia pilihan cepat,
           bukan tindakan utama di kartu ini. */

        .rb-chip-tombol { cursor: pointer; border: 1px solid var(--dsb-tepi, #e9edf3); background: #fff; }
        .rb-chip-tombol:hover { border-color: #c7d2fe; color: #4338ca; }
        .rb-chip-tombol:disabled { opacity: .5; cursor: default; }

        .rb-gandeng-teks {
            display: inline-flex; align-items: center; padding: 0 12px;
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 11px;
            background: #f8fafc; color: var(--dsb-redup, #6b7280); font-size: .85rem; font-weight: 600;
        }
        .rb-kartu { margin-bottom: 0; }
        .rb-isian-ringkas { width: auto; min-width: 128px; }

        @media (max-width: 991.98px) {
            .rab-lengket { position: static; }
        }

        /* Kolom kiri yang MENYERAP sisa ruang. Tanpa ini
           justify-content-between menyisakan lubang di tengah kartu, dan
           keping faktanya terlipat lebih awal daripada seharusnya. */
        .rb-kepala-info { flex: 1 1 auto; min-width: 0; }
        /* Baris satu: jati diri di kiri, status di kanan. Statusnya KEADAAN,
           bukan tindakan — di bilah bawah ia terbaca seperti salah satu tombol. */
        .rb-kepala-atas { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; }
        .rb-kepala-status { flex: 0 0 auto; width: auto; min-width: 150px; }
        /* Bilah tindakan: tombolnya MEMANJANG mengisi barisnya.

           Sembilan tombol butuh 1.219px dari 994px yang ada, jadi dua baris
           tidak bisa dihindari. Yang bisa dihindari lubangnya.

           justify-content: space-between menaruh sisanya di TENGAH baris —
           dua lubang melintang yang terbaca seperti ada yang hilang.
           flex-start menaruhnya di ujung — satu lubang, tetapi tetap lubang.
           Dengan flex-grow, sisanya dibagi rata ke tombolnya sendiri: tiap
           baris penuh, dan tidak ada ruang yang perlu dijelaskan.

           Grup PDF mengambil satu baris penuh untuk dirinya sendiri: ia
           satu-satunya yang berlatar, dan latar yang separuh baris terbaca
           seperti kotak yang gagal melebar. */
        .rb-kepala-bar {
            display: flex; flex-wrap: wrap; align-items: stretch;
            gap: .5rem; margin-top: .85rem; padding-top: .8rem;
            border-top: 1px solid #f1f5f9;
        }
        .rb-kepala-bar > .dsb-tombol { flex: 1 1 auto; justify-content: center; }
        .rb-aksi-berkas { flex: 1 1 100%; }
        .rb-aksi-berkas .dsb-tombol { flex: 1 1 auto; justify-content: center; }

        .rb-aksi-baris { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .rb-aksi-label {
            font-size: .68rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase;
            color: var(--dsb-redup, #94a3b8); white-space: nowrap;
        }
        /* Satu latar membuat ketiga tombol terbaca sebagai SATU kelompok,
           jadi "Penawaran" dan "Internal" tidak perlu mengulang kata PDF. */
        .rb-aksi-berkas {
            background: #f8fafc; border: 1px solid var(--dsb-tepi, #e9edf3);
            border-radius: 15px; padding: .35rem .6rem;
        }
        @media (max-width: 575.98px) {
            /* Di ponsel statusnya turun ke bawah judulnya: berdampingan, kotak
               pilihnya menyisakan 90px untuk judul perjalanan. */
            .rb-kepala-atas { flex-direction: column; align-items: stretch; }
            .rb-kepala-status { width: 100%; }
            .rb-kepala-bar > .dsb-tombol,
            .rb-aksi-berkas .dsb-tombol { flex: 1 1 100%; }
        }

        .rb-kepala-jenis { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px 9px; margin-top: 2px; }
        .rb-jenis-cap {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 2px 10px; border-radius: 999px;
            background: #eef2ff; color: #4338ca;
            font-size: .74rem; font-weight: 700; white-space: nowrap;
        }
        .rb-jenis-cap.is-open { background: #fff7ed; color: #b45309; }
        .rb-kepala-jenis-ket { font-size: .78rem; color: var(--dsb-redup, #6b7280); line-height: 1.45; }

        .rab-fakta { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; margin-top: .7rem; }
        /* Nama pelanggan memimpin barisnya: ia keterangan paling penting
           di antara keping-keping itu, dan tanpa penegasan ia tenggelam
           jadi salah satu dari enam keping yang terlihat sama. */
        .rb-fakta-pelanggan { font-weight: 700; color: var(--dsb-tinta, #1c1f26) !important; }
        .rab-fakta span.is-lewat {
            background: #fffbeb; border-color: #fde68a; color: #92400e;
        }
        .rab-fakta span {
            background: var(--orc-panel-latar); border: var(--orc-panel-garis); border-radius: 999px;
            padding: .28rem .7rem; font-size: .8rem; color: var(--orc-tinta); white-space: nowrap;
        }
        .rab-fakta i { color: var(--dsb-redup, #94a3b8); margin-right: .15rem; }
        /* Tab hari MEMANJANG mengisi barisnya, sama seperti bilah tindakan
           di kartu kepala.

           Sebelumnya dua tombol di ujung masing-masing dipaku dengan
           margin-left:auto — "Semua" terdorong ke tengah dan "Simpan jadi
           templat" ke ujung kanan, jadi lubangnya DUA, bukan satu. Dengan
           flex-grow, sisanya dibagi ke tombolnya sendiri menurut lebar
           isinya: barisnya penuh dan tidak ada yang perlu dipaku. */
        .rab-hari-tab { display: flex; flex-wrap: wrap; align-items: stretch; gap: .5rem; }
        .rab-hari-tab > * { flex: 1 1 auto; justify-content: center; text-align: center; }
        .rab-hari-tab button { border: 2px solid #e2e8f0; background: #fff; border-radius: 12px; padding: .45rem .9rem; font-weight: 600; font-size: .85rem; color: var(--orc-tinta); }
        .rab-hari-tab button.aktif { border-color: var(--orc-primer); background: var(--orc-gradien); color: #fff; }
        .rab-hari-tab small { opacity: .75; font-weight: 500; margin-left: .25rem; }
        /* Flex-wrap, bukan grid berkolom tetap: media query mengukur lebar
           LAYAR, sementara yang menjepit baris ini lebar WADAHnya. Di layar
           lebar dengan wadah sempit, aturan ponselnya tidak pernah menyala
           dan barisnya meluber tanpa satu pun tanda. */
        /* Kartu biaya: idiom yang sama dengan .rab-kegiatan — pita warna di
           tepi kiri, bukan latar penuh, supaya kotak isian di dalamnya tetap
           terbaca. */
        .rb-biaya-kartu {
            padding: .75rem .85rem; border: var(--orc-panel-garis);
            border-radius: 14px; background: #fff; margin-bottom: .55rem;
            box-shadow: inset 4px 0 0 var(--c, #64748b);
        }
        .rb-biaya-utama { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem .9rem; }
        .rb-biaya-judul { flex: 1 1 200px; min-width: 0; }
        .rb-biaya-isian { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .5rem; }
        .rb-biaya-medan { display: flex; flex-direction: column; gap: 3px; }
        .rb-biaya-medan > span:first-child {
            font-size: .66rem; font-weight: 700; letter-spacing: .04em;
            text-transform: uppercase; color: var(--dsb-redup, #94a3b8);
        }
        .rb-biaya-medan .dsb-isian { width: 118px; text-align: right; }
        /* 96px, bukan 64: petunjuk "otomatis" terpotong jadi "otor" di 64px
           — dan kata yang terpenggal terbaca sebagai sampah, bukan sebagai
           petunjuk. Sudah begitu sejak kotak Unit ada; kotak Malam di
           sebelahnya membuat dua potongan bersebelahan, dan barulah
           kelihatan.

           Melebarkannya aman karena .rb-biaya-isian memang membungkus:
           di layar sempit barisnya turun, tidak terpotong. */
        .rb-kepala-jenis-ubah {
            margin-left: 5px; font-weight: 700; color: #4f46e5; text-decoration: underline;
            white-space: nowrap;
        }
        .rb-biaya-medan.is-sempit .dsb-isian { width: 96px; }
        /* Kotak satuan lebih lebar dan rata kiri: isinya kalimat ("per kamar
           per malam"), bukan angka. Rata kanan seperti kotak uang membuat
           kata-katanya menempel ke panah kotak pilih. */
        .rb-biaya-medan.is-satuan .dsb-isian {
            /* 196px, bukan 168: "per kamar per malam" terpotong jadi "per
               kamar per mala" — dan satuan yang terbaca separuh adalah
               satuan yang salah dibaca, bukan sekadar jelek. */
            width: 196px; text-align: left; font-size: .8rem;
        }

        /* Perubahan satuan yang DITAHAN, di barisnya sendiri.
           Bukan toast: yang membacanya sedang menatap baris ini, dan toast
           yang hilang tiga detik kemudian membuat layar tampak diam saja
           padahal perubahannya memang tidak jadi. */
        .rb-satuan-tertahan {
            display: flex; align-items: flex-start; gap: 7px;
            margin-top: .55rem; padding: .5rem .7rem;
            border-radius: 10px; background: #fffbeb; border: 1px solid #fde68a;
            color: #92400e; font-size: .78rem; line-height: 1.5;
        }
        .rb-satuan-tertahan > i.bi { line-height: 1.45; flex-shrink: 0; }
        /* Petunjuknya lebih kecil daripada angkanya, dan itu bukan hiasan:
           "otomatis" di ukuran penuh terpotong jadi "otoma" di kotak
           sesempit ini — dan kata yang terpenggal terbaca sebagai sampah,
           bukan sebagai petunjuk. Angka yang diketik tetap seukuran
           angka di kotak lain. */
        .rb-biaya-medan.is-sempit .dsb-isian::placeholder {
            font-size: .72rem; letter-spacing: -.01em;
        }
        .rb-biaya-sub { display: flex; flex-direction: column; gap: 3px; min-width: 96px; text-align: right; }
        .rb-biaya-sub > span {
            font-size: .66rem; font-weight: 700; letter-spacing: .04em;
            text-transform: uppercase; color: var(--dsb-redup, #94a3b8);
        }
        .rb-biaya-sub strong { font-size: .95rem; color: var(--dsb-tinta, #1c1f26); font-variant-numeric: tabular-nums; }
        /* margin-left:auto supaya ia tetap menempel tepi kanan kartu, juga
           pada lebar yang memaksanya turun ke baris sendiri. */
        .rb-biaya-aksi { display: flex; gap: .25rem; align-items: center; flex: 0 0 auto; margin-left: auto; }

        /* Pita kategori membawa angkanya sendiri: sebagai nama yang
           melintang sendirian ia cuma garis pemisah yang kebetulan
           bertulisan. */
        .rb-biaya-kat {
            display: flex; align-items: baseline; justify-content: space-between; gap: 10px;
            margin: 14px 0 7px; font-size: .68rem; font-weight: 700;
            letter-spacing: .05em; text-transform: uppercase; color: var(--orc-primer, #4f46e5);
        }
        .rb-biaya-kat strong { font-size: .82rem; letter-spacing: 0; }
        .rb-biaya-total {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            margin-top: 12px; padding: 11px 14px; border-radius: 13px;
            background: #f8fafc; border: 1px solid var(--dsb-tepi, #e9edf3);
            font-weight: 700; color: var(--dsb-tinta, #1c1f26);
        }
        .rb-biaya-total strong { font-size: 1rem; font-variant-numeric: tabular-nums; }

        /* Rincian modal per kategori: dulu kartu tersendiri di rel kanan, jauh
           dari angka yang dipecahnya. Di sini ia duduk TEPAT di atas Modal
           total, berjajar sebagai keping supaya lebar kolom kiri terpakai
           tanpa menambah tinggi. */
        .rb-modal-pecah {
            display: flex; flex-wrap: wrap; gap: 7px; margin-top: 12px;
        }
        .rb-modal-keping {
            display: inline-flex; align-items: baseline; gap: 7px;
            padding: 7px 12px; border-radius: 11px;
            background: #fff; border: 1px solid var(--dsb-tepi, #e9edf3);
            font-size: .82rem; color: var(--dsb-redup, #5b6477);
        }
        .rb-modal-keping b {
            font-weight: 700; color: var(--dsb-tinta, #1c1f26);
            font-variant-numeric: tabular-nums;
        }
        .rb-modal-pecah + .rb-biaya-total { margin-top: 7px; }

        /* SATU daftar berpembatas, bukan kartu-kartu lepas berjarak.

           Lepas, tiap kartu punya bingkai sendiri DAN jarak 8px di antaranya
           — dua penanda untuk satu pemisahan, dan jaraknya terbaca sebagai
           ruang kosong berulang di sepanjang kolom. Satu bingkai luar dengan
           garis tipis antar-baris memisahkan dengan tegas tanpa menyisakan
           apa pun. */
        .rab-kegiatan-daftar {
            border: var(--orc-panel-garis); border-radius: 14px;
            background: #fff; overflow: hidden;
        }
        .rab-kegiatan-daftar + .rab-kegiatan-daftar { margin-top: 10px; }

        .rab-kegiatan {
            display: flex; flex-wrap: wrap; align-items: center; gap: .45rem .55rem;
            padding: .6rem .7rem .6rem .85rem; background: #fff;
            /* Pita warna di tepi kiri, bukan latar penuh: sepuluh baris
               berlatar warna membuat kotak isian di dalamnya susah dibaca,
               dan yang perlu dibedakan cuma JENISnya — bukan seluruh
               barisnya. Warnanya sama dengan yang dipakai kedua PDF. */
            box-shadow: inset 4px 0 0 var(--c, #64748b);
        }
        /* Pembatasnya di ATAS baris kedua dan seterusnya: border-bottom pada
           semua baris menyisakan satu garis menggantung di dasar daftar. */
        .rab-kegiatan + .rab-kegiatan { border-top: 1px solid var(--dsb-tepi, #e9edf3); }
        .rab-kegiatan:hover { background: #fcfdff; }
        .rab-kegiatan .rab-jam { order: 1; flex: 0 0 auto; }
        /* Basis 140px, bukan 200: flex memutuskan pindah baris dari JUMLAH
           basis, bukan dari lebar setelah tumbuh. Dengan 200, jumlahnya
           melewati lebar kartu sedikit saja — dan tombolnya terlempar ke
           baris sendiri walau ruangnya sebenarnya cukup. */
        .rab-kegiatan .rab-nama { order: 2; flex: 1 1 200px; min-width: 0; }
        /* Tombol di baris PERTAMA bersama jam dan namanya; keterangan turun
           sendiri ke baris kedua.

           Tanpa order, keterangan yang selebar penuh berdiri lebih dulu dan
           mendorong tombolnya ke baris KETIGA — satu kegiatan jadi setinggi
           tiga baris, dan sepuluh kegiatan jadi layar yang harus digulir
           dua kali. */
        /* Blok aksi kini anak .rab-ket-baris, bukan anak kartu — order-nya
           tidak lagi berarti di sini. Dibiarkan menempel di ujung barisnya. */
        .rab-kegiatan .rab-kegiatan-aksi { flex: 0 0 auto; margin-left: auto; }

        .rab-waktu { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
        .rab-waktu-isian { display: flex; align-items: center; gap: 4px; min-width: 0; }
        .rab-waktu-isian .dsb-isian { min-width: 0; padding-left: 8px !important; padding-right: 4px; }
        .rab-waktu-pisah { color: #94a3b8; font-size: .8rem; flex: 0 0 auto; }
        /* Baris kedua: penanda jenis, lamanya, lalu keterangannya. */
        .rab-ket-baris {
            /* align-items: stretch — pil jenis dan pil lama setinggi kotak
               isian di sebelahnya, bukan lencana kecil yang melayang di
               tengahnya. Diregangkan, bukan dipatok angka: tinggi .dsb-isian
               milik sistem desain dan boleh berubah tanpa memberi tahu
               berkas ini. */
            order: 4; display: flex; flex-wrap: wrap; align-items: stretch;
            gap: 6px; flex: 1 1 100%; min-width: 0;
        }
        /* Basis 180px: di kartu lebar keterangannya sebaris dengan kedua pil,
           di ponsel ia turun sendiri ke baris berikutnya. Tanpa itu kotaknya
           terjepit jadi selebar dua kata — kotak isian yang tidak bisa
           dibaca isinya sama saja dengan tidak ada. */
        .rab-ket-baris .rab-ket { flex: 1 1 180px; min-width: 0; }
        .rab-ket-tambah {
            flex: 1 1 180px; min-width: 0;
            display: inline-flex; align-items: center; gap: 6px;
            padding: 0 12px; min-height: 34px; border-radius: 11px; cursor: pointer;
            background: #fbfcfe; border: 1px dashed var(--dsb-tepi, #e9edf3);
            color: var(--dsb-redup, #94a3b8); font-size: .8rem; text-align: left;
        }
        /* Putus-putus, bukan garis penuh: ia TEMPAT yang belum terisi, dan
           garis penuh membuatnya terbaca sebagai kotak isian yang sudah siap
           diketik — padahal masih harus diklik sekali. */
        .rab-ket-tambah:hover { border-color: #c7d2fe; color: #4338ca; background: #f6f5ff; }
        .rab-ket-tambah i { font-size: .72rem; }

        .rab-pil-jenis, .rab-pil-lama {
            flex: 0 0 auto; display: inline-flex; align-items: center;
            /* Sudutnya menyamai .dsb-isian, bukan bulat penuh: setinggi kotak
               isian, bentuk kapsul membuat ketiganya terbaca seperti tiga
               benda yang kebetulan bersebelahan.
               Tingginya TIDAK dipatok angka — kotak isian di baris ini
               dipatok 34px oleh aturan di bawah, bukan 40px bawaan sistem
               desain, dan angka yang disalin tangan akan meleset lagi begitu
               salah satunya berubah. Biar diregangkan oleh barisnya.

               min-height di sini LANTAI, bukan patokan: saat kotak isiannya
               turun ke baris sendiri di layar sempit, tidak ada lagi yang
               bisa diikuti — tanpa lantai keduanya menciut jadi 18px dan
               kembali terbaca sebagai lencana kecil. Angkanya menyamai
               tinggi kotak isian, supaya saat ikut turun ia tetap sebaris
               rapi dengan yang lain. */
            padding: 0 11px; min-height: 34px; border-radius: 10px;
            font-size: .72rem; font-weight: 700; white-space: nowrap;
        }
        /* color-mix memberi latar setipis warnanya sendiri; peramban yang
           belum mengenalnya mengabaikan baris ini dan menyisakan tulisan
           berwarna tanpa latar — masih terbaca, cuma kurang tegas. */
        .rab-pil-jenis { color: var(--c, #64748b); background: color-mix(in srgb, var(--c, #64748b) 10%, transparent); }
        .rab-pil-lama { color: var(--dsb-redup, #6b7280); background: #f1f5f9; }
        .rab-kegiatan .dsb-isian { height: 34px !important; min-height: 34px; font-size: .85rem; padding-left: .7rem !important; }
        .rab-kegiatan-aksi { display: flex; gap: .3rem; align-items: center; }
        .rab-kegiatan-aksi .btn { width: 30px; height: 30px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
        .rab-kegiatan-aksi .dsb-isian { width: 70px; padding-right: 1.5rem; }
        /* Cip dalam FLEX yang MEMANJANG, bukan grid auto-fill.

           Grid memang membagi lebar tiap baris rata — tetapi hanya baris yang
           PENUH. Begitu jumlah cipnya bukan kelipatan jumlah kolom, baris
           terakhir menyisakan sel kosong: empat belas cip di empat kolom
           meninggalkan dua sel menganga di ujung.

           Flex-wrap polos memang lebih buruk lagi (sisa di tiap baris), tetapi
           flex-wrap dengan flex-grow tidak: sisanya dibagi ke cip di baris itu
           sendiri, jadi SETIAP baris habis — termasuk yang terakhir.

           Basis 120px: di kartu lebar memberi empat per baris, di ponsel masih
           muat dua. Angkanya dihitung dari ruang yang BENAR-BENAR tersedia —
           lebar panel dikurangi padding 13px di kedua sisinya. */
        .rab-destinasi,
        .rb-baku-deret {
            display: flex; flex-wrap: wrap; align-items: stretch;
            gap: 6px; padding: 1px;
        }
        .rab-destinasi > button,
        .rb-baku-deret > button { flex: 1 1 120px; }
        .rab-destinasi { max-height: 196px; overflow-y: auto; }
        /* Dibiarkan membungkus, bukan dipotong.

           Nama yang panjang ("Penjemputan peserta") terpotong di kedua
           ujungnya karena isinya ditengahkan — dan tombol yang namanya tidak
           terbaca utuh tidak bisa dipilih dengan yakin. Satu baris yang
           menjadi dua lebih murah daripada nama yang hilang. */
        .rab-destinasi > button, .rb-baku-deret > button {
            width: 100%; justify-content: center; text-align: center;
            white-space: normal; line-height: 1.3;
        }
        .rab-destinasi button { border: 1px solid #dbe3ec; background: #fff; border-radius: 999px; padding: .4rem .8rem; font-size: .83rem; color: var(--orc-tinta); display: inline-flex; gap: .35rem; align-items: center; }
        .rab-destinasi button:hover { border-color: var(--orc-primer); color: var(--orc-primer); }
        .rab-destinasi button.dipakai { background: #eafaf1; border-color: #9fd6b4; color: #14683f; font-weight: 600; }
        .rab-destinasi .tiket { color: #b7791f; }
        /* Jaraknya diberikan KOLOMNYA, bukan margin tiap kartu.

           .rb-kartu sengaja bermargin nol supaya tidak menggandakan jarak
           saat berada di dalam .dsb-rak yang sudah punya gap sendiri. Di
           kolom kanan tidak ada rak, jadi keenam kartunya menempel tanpa
           celah sedikit pun — diukur 0px di kelima sambungannya. */
        .rab-lengket { display: flex; flex-direction: column; gap: 14px; }

        /* Lengket tanpa gulirnya sendiri.
           Diukur 28 Okt 2026: panel ini SELALU mengisi layar saat halaman
           digulir (398-900px terlihat di tiap posisi), jadi tidak pernah ada
           ruang mati di sebelahnya. Memberinya max-height + overflow justru
           memperbesar ruang kosong di bawahnya dan menambah satu bidang
           gulir yang tidak diminta siapa pun. */
        .rab-lengket { position: sticky; top: 90px; }

        .rab-muat {
            display: none; align-items: center; gap: 9px;
            margin-bottom: 14px; padding: 10px 15px; border-radius: 13px;
            background: #eef2ff; border: 1px solid #c7d2fe;
            font-size: .83rem; font-weight: 600; color: #3730a3;
        }
        .rb-pegangan {
            display: inline-flex; align-items: center; justify-content: center;
            width: 24px; height: 32px; color: #cbd5e1; flex: 0 0 auto;
        }
        .rb-pegangan:hover { color: #94a3b8; }

        /* Bilah alat hari: berlatar, bukan melayang.

           Label di kiri dan kendali di kanan dengan margin-right:auto
           menyisakan lubang melintang di tengahnya — sama persis dengan yang
           terjadi di bilah tindakan kartu kepala. Diberi latar, ruang itu
           berhenti jadi lubang dan jadi badan bilahnya sendiri. */
        .rb-hari-aksi {
            display: flex; flex-wrap: wrap; align-items: center; gap: 8px;
            padding: 7px 8px 7px 12px; border-radius: 12px;
            background: #f6f8fb; border: 1px solid var(--dsb-tepi, #e9edf3);
        }
        .rb-hari-aksi-label {
            display: inline-flex; align-items: baseline; gap: 8px; flex-wrap: wrap;
            font-size: .72rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase;
            color: var(--dsb-redup, #6b7280); flex: 0 0 auto;
        }
        .rb-hari-aksi-ket {
            font-weight: 600; letter-spacing: 0; text-transform: none;
            font-size: .78rem; color: var(--dsb-tinta, #1c1f26);
        }
        .rb-hari-aksi .dsb-isian,
        .rb-hari-aksi .btn { background: #fff; }
        /* Kotak pilihnya yang MEMANJANG, bukan labelnya yang dipaku ke kiri
           dengan margin-right:auto. Dipaku, sisanya menganga di tengah
           bilah; direntangkan, sisanya jadi badan kendalinya sendiri. */
        .rb-hari-salin { flex: 1 1 160px; min-width: 0; width: auto; height: 34px; padding: 0 30px 0 11px; font-size: .8rem; }

        .rb-hari-kepala {
            display: flex; align-items: baseline; gap: 8px; margin: 14px 0 8px;
            padding-bottom: 6px; border-bottom: 1px solid #eef2f7;
        }
        .rb-hari-kepala span {
            font-size: .78rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase;
            color: var(--orc-primer, #4f46e5);
        }
        .rb-hari-kepala small { font-size: .72rem; color: var(--dsb-redup, #6b7280); }

        /* Urungkan: biru, bukan merah. Ia jalan keluar dari kesalahan,
           bukan kesalahan itu sendiri. */
        .rb-versi { margin-top: 12px; padding-top: 11px; border-top: 1px solid #eef1f6; }
        .rb-versi-tabel { width: 100%; border-collapse: collapse; font-size: .78rem; margin-bottom: 9px; }
        .rb-versi-tabel td { padding: 5px 0; vertical-align: top; }
        .rb-versi-tabel td:last-child { text-align: right; font-weight: 700; white-space: nowrap; }
        .rb-versi-tabel tr + tr td { border-top: 1px solid #f1f5f9; }
        /* Tombol pulihkan duduk DI DALAM sel harga, bukan sebagai kolom
           ketiga: rel kanan hanya 336px, dan kolom ketiga memaksa harga dan
           tanggalnya melipat jadi dua baris masing-masing. */
        .rb-versi-pulih {
            display: inline-flex; align-items: center; gap: 5px; margin-top: 5px;
            padding: 3px 9px; border-radius: 999px; cursor: pointer;
            background: #eef2ff; border: 1px solid #c7d2fe; color: #4338ca;
            font-size: .7rem; font-weight: 700; white-space: nowrap;
        }
        .rb-versi-pulih:hover { background: #e0e7ff; }
        .rb-versi-tabel small {
            display: block; font-size: .7rem; font-weight: 400;
            color: var(--dsb-redup, #94a3b8); line-height: 1.35;
        }

        /* Dibedakan dari tab hari di sebelahnya: ia bukan penyaring tampilan,
           melainkan tindakan yang meninggalkan sesuatu. */
        .rb-simpan-templat { color: #4338ca !important; border-color: #c7d2fe !important; }

        .rb-paket {
            display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
            margin-bottom: 12px; padding: 11px 14px; border-radius: 13px;
            background: #f8f9ff; border: 1px solid #c7d2fe;
        }
        .rb-paket-teks { display: flex; flex-direction: column; flex: 1 1 200px; min-width: 0; }
        .rb-paket-teks strong { font-size: .86rem; color: var(--dsb-tinta, #1c1f26); }
        .rb-paket-panel {
            display: flex; flex-direction: column; gap: 9px;
            margin-bottom: 12px; padding: 12px 14px; border-radius: 13px;
            background: #fff; border: 1px solid var(--dsb-tepi, #e9edf3);
        }
        .rb-paket-aksi { display: flex; flex-wrap: wrap; gap: 8px; }

        .rb-urung {
            display: flex; flex-wrap: wrap; align-items: center; gap: 9px;
            padding: 10px 13px; border-radius: 12px;
            background: #eff6ff; border: 1px solid #bfdbfe;
        }
        .rb-urung > i { color: #1d4ed8; }
        .rb-urung-teks { flex: 1 1 180px; min-width: 0; font-size: .82rem; color: #1e3a8a; }

        .rab-tertinggal {
            display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
            margin-bottom: 14px; padding: 11px 14px; border-radius: 13px;
            background: #eff6ff; border: 1px solid #bfdbfe;
        }
        .rab-tertinggal > i { color: #1d4ed8; font-size: 1.02rem; }
        .rab-tertinggal-teks { flex: 1 1 240px; min-width: 0; font-size: .83rem; line-height: 1.45; color: #1e3a8a; }

        .rab-harga-besar { font-size: 1.9rem; font-weight: 800; color: var(--orc-primer); line-height: 1.1; }
        .rab-baris-angka { display: flex; justify-content: space-between; font-size: .88rem; padding: .3rem 0; color: var(--orc-tinta); }
        .rab-baris-angka.garis { border-top: 1px dashed #e2e8f0; margin-top: .3rem; padding-top: .55rem; }
        /* DUA kolom, bukan tiga: pilihannya ada empat, jadi tiga kolom selalu
           meninggalkan satu sendirian di baris kedua — dan jalur selebar 70px
           memotong kata "rombongan" tanpa tanda. Dua kali dua rata. */
        .rab-pilih-margin { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .4rem; }
        .rab-pilih-margin label { border: 2px solid #e2e8f0; border-radius: 10px; padding: .45rem .3rem; text-align: center; font-size: .78rem; font-weight: 600; cursor: pointer; color: var(--orc-tinta); }
        .rab-pilih-margin label.aktif { border-color: var(--orc-primer); color: var(--orc-primer); background: #f5f0ff; }
        .rab-pilih-margin input { display: none; }
        .rab-tabel-biaya .dsb-isian { height: 36px !important; min-height: 36px; font-size: .85rem; padding-left: .6rem !important; text-align: right; }
        /* Pita kategori: namanya di kiri, totalnya di kanan. */
        .rab-kat td {
            background: var(--orc-panel-latar) !important; font-size: .74rem; letter-spacing: .07em;
            text-transform: uppercase; font-weight: 700; color: var(--orc-primer);
            padding-top: .45rem !important; padding-bottom: .45rem !important;
        }
        /* Angkanya tidak ikut text-transform pitanya: "RP 100.000" bukan cara
           menulis rupiah, dan huruf besar pada singkatan mata uang terbaca
           seperti salah ketik. */
        .rab-kat td:nth-child(2) { font-variant-numeric: tabular-nums; letter-spacing: 0; text-transform: none; }

        /* Kaki tabel: angka yang dicari mata sesudah membaca rinciannya. */
        .rab-kaki td {
            background: #f8fafc; border-top: 2px solid var(--dsb-tepi, #e9edf3);
            font-size: .82rem; font-weight: 800; color: var(--dsb-tinta, #1c1f26);
            padding-top: .6rem !important; padding-bottom: .6rem !important;
        }
        .rab-kaki td:nth-child(2) { font-variant-numeric: tabular-nums; }

        /* Kotak pilih master TIDAK boleh tumbuh sesuka hati.

           Dengan flex-grow bebas ia memakan seluruh sisa baris, dan tombol
           terakhir ("Biaya manual") terlempar ke baris sendiri dengan ruang
           kosong selebar kartu di sebelahnya. Basis 300px membuat jumlah
           basis seluruh bilah muat satu baris; sisanya tetap diberikan
           kepadanya. */
        .rb-biaya-pilih { flex: 1 1 300px; min-width: 0; }

        /* Nama biaya + penjelasan hitungannya, bertumpuk di satu sel. */
        /* Panel kendaraan: satu baris per pilihan, angkanya sejajar supaya
           yang dibandingkan memang kolomnya — bukan mata yang melompat. */
        .rb-armada {
            margin-bottom: 14px; padding: 12px 14px;
            background: #f5fafd; border: 1px solid #cfe6f3; border-radius: 13px;
        }
        /* Tiket gerbang DIBEDAKAN warnanya dari sewa armada.

           Keduanya panel "pilih kendaraan" yang berdampingan, dan dua panel
           sewarna di tempat yang sama terbaca sebagai satu panel yang
           terpotong — lalu salah satunya dilewati. */
        .rb-tiket-kend { background: #fffbeb; border-color: #fde68a; }

        .rb-armada-kepala { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 10px; }
        .rb-armada-teks { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .rb-armada-teks strong { font-size: .9rem; color: var(--dsb-tinta, #1c1f26); }
        /* Berapa banyak pilihannya. Tanpa angka ini, yang melihat empat baris
           tidak tahu masih ada enam lagi di balik gulungannya. */
        .rb-armada-jumlah {
            display: inline-block; margin-left: 6px; padding: 1px 8px 2px;
            border-radius: 999px; background: #e0f2fe; color: #0369a1;
            font-size: .68rem; font-weight: 700; vertical-align: 1px;
        }
        /* DIGULUNG, bukan memanjang sepanjang daftarnya.

           Daftar armada tumbuh mengikuti isi Master Harga — sepuluh pilihan
           membuat panelnya setinggi 700px, dan rincian biaya di bawahnya
           terdorong keluar layar. Yang dicari di sini cuma satu baris: yang
           dipakai. Empat baris pertama cukup untuk memilih, sisanya digulung.

           max-height, bukan tinggi pasti: daftar pendek tidak perlu digulung
           sama sekali, dan kotak bergulir yang isinya cuma dua baris
           menyisakan ruang kosong di dalamnya sendiri. */
        .rb-armada-deret {
            display: flex; flex-direction: column; gap: 6px;
            /* 310px, bukan 268px. Satu pil setinggi 84px: 268 memotong tepat
               di batas pil ketiga, dan potongan yang jatuh pas di sambungan
               terbaca seperti daftarnya memang habis di situ. Dengan 310,
               pil keempat MENGINTIP — itu satu-satunya tanda yang tidak
               perlu dibaca untuk dimengerti. */
            max-height: 310px; overflow-y: auto;
            /* Ruang untuk bayangan fokus pil pertama supaya tidak terpotong
               tepi kotak gulirnya. */
            padding: 3px; margin: -3px;
            overscroll-behavior: contain;
        }
        .rb-armada-pil {
            display: grid; grid-template-columns: minmax(0, 1fr) auto auto auto;
            align-items: center; gap: 10px;
            padding: 9px 11px; border-radius: 11px;
            background: #fff; border: 1px solid var(--dsb-tepi, #e9edf3);
        }
        .rb-armada-pil.is-saran { border-color: #7cc0e0; box-shadow: 0 0 0 3px rgba(3, 105, 161, .08); }
        .rb-armada-pil.is-dipakai { background: #f8fafc; }
        .rb-armada-nama { font-weight: 700; font-size: .85rem; color: var(--dsb-tinta, #1c1f26); min-width: 0; }
        .rb-armada-tanda {
            display: inline-block; margin-left: 6px; padding: 1px 7px 2px; border-radius: 7px;
            background: #e0f2fe; color: #0369a1; font-size: .66rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .03em;
            /* Utuh atau pindah baris sekalian — "PALING / MURAH" terbelah dua
               baris terbaca seperti dua lencana yang berbeda. */
            white-space: nowrap;
        }
        /* min-width: 0 — tanpanya kolom ini menolak menyempit di bawah lebar
           kalimat terpanjangnya ("muat 6/unit · 1 kursi kosong"), dan di
           layar 390px ia meluap keluar pilnya. Kalimatnya boleh melipat;
           yang tidak boleh cuma angkanya. */
        .rb-armada-hitung {
            display: flex; flex-direction: column; gap: 1px; text-align: right;
            min-width: 0;
        }
        .rb-armada-hitung .dsb-kartu-sub { white-space: normal; }
        .rb-armada-unit { font-weight: 700; font-size: .82rem; color: #0369a1; }
        /* Cara menghargainya: pil kecil, bukan kalimat. Yang dijawabnya satu
           pertanyaan sempit — "kenapa yang ini jauh lebih mahal?" */
        .rb-armada-cara {
            display: inline-flex; align-self: flex-start; margin-top: 2px;
            padding: 1px 7px 2px; border-radius: 999px;
            background: #eef2ff; color: #4338ca;
            font-size: .67rem; font-weight: 700; white-space: nowrap;
        }
        .rb-armada-angka { font-weight: 700; font-size: .88rem; white-space: nowrap; }
        .rb-armada-sudah {
            display: inline-flex; align-items: center; gap: 4px;
            font-size: .75rem; font-weight: 600; color: #047857; white-space: nowrap;
        }

        /* Di bawah 1400px kolom kiri menyempit sampai jalur nama tinggal 91px,
           sementara lencana "paling murah" sendirian sudah 103px: namanya
           terpotong tanpa satu pun tanda bahwa ada yang hilang. Pilnya disusun
           ulang persis seperti di ponsel — nama sebaris penuh, hitungan dan
           angkanya di bawahnya. */
        @media (max-width: 1399.98px) {
            .rb-armada-pil { grid-template-columns: minmax(0, 1fr) auto; }
            .rb-armada-hitung { grid-column: 1; text-align: left; }
            .rb-armada-angka { grid-column: 2; grid-row: 2; }
        }

        @media (max-width: 575.98px) {
            /* "carter per rute, sekali bayar" selebar 166px tidak muat di
               jalur 124px, dan nowrap membuatnya meluap keluar pil alih-alih
               melipat. Boleh melipat DI SINI saja: di layar lebar ia memang
               harus utuh sebaris, karena di sanalah ia dibaca sambil
               membandingkan harga antar-armada. */
            .rb-armada-cara { white-space: normal; }
        }

        .rab-biaya-nama { font-weight: 700; color: var(--dsb-tinta, #1c1f26); font-size: .88rem; }
        .rab-biaya-hitung { display: flex; flex-wrap: wrap; align-items: center; gap: 5px; margin-top: 3px; }
        /* Vendor adalah KETERANGAN baris, bukan judulnya.
           Dulu ia biru tebal 600 di bawah nama biaya yang lebih kecil, jadi
           mata membaca nama vendor lebih dulu — padahal yang dicari orang
           saat memindai tabel adalah barisnya. */
        .rab-biaya-vendor {
            display: inline-flex; align-items: center; flex-wrap: wrap; gap: 5px; margin-top: 3px;
            font-size: .74rem; font-weight: 500; color: var(--dsb-redup, #6b7280);
        }
        .rab-biaya-vendor .bi { color: #94a3b8; }
        /* Syarat vendor & master: biru keterangan, BUKAN merah peringatan.
           Isinya aturan yang memang berlaku, bukan kesalahan yang harus
           dibereskan — dicat merah, sepuluh baris biaya terbaca seperti
           sepuluh masalah. */
        .rab-biaya-syarat {
            display: flex; align-items: flex-start; gap: 6px; margin-top: 5px;
            padding: 6px 10px; border-radius: 9px;
            background: #eff6ff; border: 1px solid #dbeafe;
            font-size: .76rem; line-height: 1.45; color: #1e3a8a;
        }
        .rab-biaya-syarat .bi { color: #3b82f6; flex: 0 0 auto; margin-top: 1px; }
        /* Pil hari: ungu, warna yang sama dengan nomor bagian "Jadwal
           perjalanan" di sebelahnya — ia memang menunjuk ke sana. */
        .rab-pil-hari {
            flex: 0 0 auto; display: inline-flex; align-items: center;
            padding: 2px 9px 3px; border-radius: 999px;
            background: #eef2ff; color: #4338ca;
            font-size: .7rem; font-weight: 700; white-space: nowrap;
        }
        /* "Seluruh perjalanan" bukan hari tertentu, jadi warnanya netral —
           ungu yang sama akan membuatnya terbaca seolah menunjuk satu hari. */
        .rab-pil-hari.is-semua { background: #f1f5f9; color: var(--dsb-redup, #64748b); }
        /* pre-line: kedua syarat dirakit jadi satu teks berpemisah baris
           baru, supaya markahnya tidak perlu direktif bersarang. */
        .rab-syarat-teks { white-space: pre-line; min-width: 0; }
        /* Di kunjungan jadwal: satu baris yang dipotong, bukan paragraf.
           Barisnya sudah padat, dan syarat yang panjang akan menggeser
           seluruh jadwal jadi dua kali lebih tinggi. Selengkapnya ada di
           title-nya, dan di rincian biaya ia ditulis utuh. */
        .rab-keg-syarat {
            flex: 1 1 100%; min-width: 0; display: inline-flex; align-items: center; gap: 5px;
            font-size: .74rem; color: #1d4ed8;
            overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        }
        .rab-keg-syarat .bi { flex: 0 0 auto; color: #3b82f6; }

        /* Provinsi lain, disebut kecil di tombol tempatnya. Pencarian kini
           lintas provinsi; tanpa penanda ini "Pantai Melasti" di tengah
           perjalanan Banyuwangi terbaca sebagai salah klik. */
        .rb-tempat-prov {
            margin-left: 5px; padding: 0 6px 1px; border-radius: 999px;
            background: #eef2ff; color: #4338ca; font-size: .66rem; font-weight: 700;
        }

        /* Hasil yang BUKAN tempat: dipisah dari deret destinasi, dan
           tombolnya dibedakan supaya tidak terklik sebagai kegiatan. */
        .rb-bukan-tempat {
            /* SELEBAR kisinya, bukan satu kolom.

               Blok ini anak .rab-destinasi, yang cipnya berbasis 120px.
               Tanpa baris ini ia ikut mengecil seukuran cip — dan nama panjang
               seperti "Makan di Restoku Chen-Chen Ceria" melipat jadi enam
               baris di dalam pil berujung bulat, yang terbaca seperti lonjong
               berdiri, bukan seperti tombol. */
            flex: 1 1 100%;
            display: flex; flex-wrap: wrap; align-items: center; gap: 6px;
            margin-top: 10px; padding-top: 10px;
            border-top: 1px dashed var(--dsb-tepi, #e9edf3);
        }
        .rb-bukan-tempat > .orcha-label-kecil { flex: 1 1 100%; }
        .rb-bukan-pil {
            /* flex-shrink 0: di baris yang padat, pil yang boleh menyusut
               akan memotong namanya sendiri alih-alih pindah baris — dan
               nama yang tidak terbaca utuh tidak bisa dipilih dengan yakin. */
            flex: 0 0 auto; max-width: 100%;
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 10px; border-radius: 999px; cursor: pointer;
            background: #fffbeb; border: 1px solid #fde68a; color: #92400e;
            font-size: .76rem; font-weight: 600; text-align: left;
        }
        .rb-bukan-pil:hover { background: #fef3c7; }
        .rb-bukan-kat {
            padding: 0 6px 1px; border-radius: 999px;
            background: #fef3c7; font-size: .66rem; font-weight: 700;
        }

        /* Sebab harga: pil kecil, bukan paragraf.

           Yang dijawabnya satu pertanyaan sempit — "kok Rp 31.000?" — dan
           jawaban setingkat paragraf di tiap baris biaya akan membuat
           rinciannya tidak terbaca sama sekali. */
        .rb-sebab { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 4px; }
        .rb-sebab-pil {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 2px 8px 3px; border-radius: 999px;
            background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8;
            font-size: .71rem; font-weight: 600; line-height: 1.35;
        }
        .rb-sebab-pil .bi { font-size: .73rem; }
        /* Yang perlu DIPUTUSKAN admin dibedakan warnanya dari yang cuma
           menjelaskan — kalau tidak, keduanya terbaca sama lalu dilewati. */
        .rb-sebab-pil.is-awas {
            background: #fffbeb; border-color: #fde68a; color: #92400e;
            cursor: help;
        }

        /* Beda harga dari master: kalimatnya satu blok, aksinya tombol
           tersendiri — bukan tautan yang tenggelam di tengah kalimat. */
        .rb-beda {
            margin-top: 6px; padding: 7px 9px; border-radius: 10px;
            background: #f8fafc; border: 1px solid var(--dsb-tepi, #e9edf3);
        }
        /* Kuning, bukan merah: harga nol bukan galat — yang gratis memang ada.
           Yang dituju cuma supaya tidak terlewat saat RAB-nya dikirim. */
        .rb-tayang { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: .72rem; font-weight: 600; }
        .rb-tayang.is-ya { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .rb-tayang.is-belum { background: #fffbeb; color: #92400e; border: 1px solid #fcd34d; }
        .rb-wajib { align-items: center; }
        .rb-wajib-btn {
            flex: 0 0 auto; margin-left: auto; white-space: nowrap;
            padding: 5px 12px; border-radius: 999px; font-size: .76rem; font-weight: 600;
            border: 1px solid #d97706; background: #fff; color: #92400e;
        }
        .rb-wajib-btn:hover { background: #fef3c7; }
        .rb-beda.is-nol { background: #fffbeb; border-color: #fcd34d; }
        .rb-beda.is-nol .rb-beda-teks { color: #92400e; }
        .rb-beda.is-nol .rb-beda-teks strong { color: #78350f; }
        .rb-beda-teks { font-size: .75rem; color: var(--dsb-redup, #6b7280); line-height: 1.45; }
        .rb-beda-teks strong { color: var(--dsb-tinta, #1c1f26); }
        .rb-beda-teks span { display: block; font-size: .7rem; opacity: .9; }
        .rb-beda-aksi { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 6px; }
        .rb-beda-aksi button {
            padding: 3px 9px; border-radius: 999px; font-size: .72rem; font-weight: 600;
            border: 1px solid #c7d2fe; background: #fff; color: #4338ca;
        }
        .rb-beda-aksi button:hover { background: #eef2ff; }
        .rb-beda .rb-catatan-baris { margin-top: 7px; }

        .rb-beda-banner {
            display: flex; align-items: flex-start; gap: 8px;
            margin-bottom: 12px; padding: 10px 13px; border-radius: 12px;
            background: #f8fafc; border: 1px solid var(--dsb-tepi, #e9edf3);
            font-size: .8rem; line-height: 1.5; color: var(--dsb-redup, #6b7280);
        }
        .rb-beda-banner i { margin-top: 2px; color: #4f46e5; }
        .rb-beda-banner strong { color: var(--dsb-tinta, #1c1f26); }
        /* Spanduk yang menuntut KEPUTUSAN dibedakan dari yang menjelaskan.
           "Beda dari master" sering kabar baik; "tanggalnya bergeser" selalu
           sesuatu yang harus dikerjakan sebelum penawaran dikirim. */
        .rb-beda-banner.is-awas {
            background: #fffbeb; border-color: #fde68a; color: #92400e;
        }
        .rb-beda-banner.is-awas i { color: #b45309; }
        .rb-beda-banner.is-awas strong { color: #78350f; }

        /* Panah naik/turun: kotaknya 40px sementara isinya 50px, dan
           overflow:hidden memotong sisanya. Paddingnya yang dipersempit,
           bukan ikonnya yang dikecilkan. */
        .rab-geser-btn { padding: .3rem .4rem; min-width: 0; }
        /* Empat tombol di sel selebar 140px melipat jadi tumpukan tegak,
           dan baris biaya jadi setinggi empat tombol. Dipaksa satu baris
           dengan jarak rapat; kolomnya yang dilebarkan. */
        /* !important-nya TERPAKSA dan sempit: lembar gaya global memberi
           .btn padding 20px ber-!important, dan empat tombol selebar 62px
           memakan 260px dari ~680px kartunya — cukup untuk melempar
           tombolnya ke barisnya sendiri. */
        .rb-biaya-aksi .btn { padding: 6px 9px !important; }

        /* Blok beda-master memakai lebar kolomnya, tidak menyempit sendiri
           mengikuti teks terpanjang di atasnya. */
        .rb-beda { width: 100%; }
        /* Baris tersendiri: di dalam sel nama ia cuma kebagian 127px, dan
           kalimatnya patah tiap dua kata. */
        .rb-beda-baris td { padding-top: 0 !important; border-top: 0 !important; }
        .rb-beda-aksi { margin-top: 0; }
        .rb-beda { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .rb-beda-teks { flex: 1 1 240px; }
        .rb-beda .rb-catatan-baris { flex: 1 1 100%; margin-top: 0; }
        .rab-vendor-tautan { color: inherit; text-decoration: none; }
        .rab-vendor-tautan:hover { text-decoration: underline; }
        .rab-vendor-nomor {
            padding: 1px 7px 2px; border-radius: 7px;
            background: #e0f2fe; color: #075985; font-size: .72rem; font-weight: 700;
        }
        .rab-hitung-teks { font-size: .76rem; color: var(--dsb-redup, #6b7280); }

        /* Di ponsel tabel biaya berhenti jadi tabel: tiap baris jadi kartu
           bertumpuk, aturan yang sama dengan daftar lemon lain. Tanpa ini ia
           menggulir mendatar di dalam pembungkusnya — dan subtotal berikut
           tombol hapusnya tidak pernah terlihat tanpa digeser lebih dulu,
           padahal subtotal itulah yang dicari mata. */
        @media (max-width: 767.98px) {
            .rab-tabel-biaya { min-width: 0; }
            .rab-tabel-biaya thead { display: none; }
            .rab-tabel-biaya tbody tr, .rab-tabel-biaya tfoot tr {
                display: block; padding: 11px 13px; border-bottom: 1px solid #f2f5f9;
            }
            .rab-tabel-biaya tbody td, .rab-tabel-biaya tfoot td {
                display: flex; align-items: center; justify-content: space-between; gap: 10px;
                padding: 3px 0 !important; border: 0; text-align: left !important;
            }
            .rab-tabel-biaya td[data-judul]::before {
                content: attr(data-judul);
                color: var(--dsb-redup, #6b7280); font-size: .7rem; font-weight: 700;
                letter-spacing: .03em; text-transform: uppercase; flex-shrink: 0;
            }
            /* Isian tidak selebar penuh di ponsel: labelnya di kiri, kotaknya
               di kanan — sama seperti baris lain yang berpasangan. */
            .rab-tabel-biaya td[data-judul] .dsb-isian { width: 130px; flex: 0 0 auto; }
            .rab-tabel-biaya .rab-sel-aksi { justify-content: flex-end; }

            /* Sel nama biaya tetap blok: dengan space-between namanya
               terlempar ke kiri dan keterangannya ke kanan, padahal
               keduanya satu kalimat yang dibaca berurutan. */
            .rab-tabel-biaya tbody td:first-child { display: block; }

            /* Bilah atas: kotak pilih sebaris penuh, dua tombolnya membagi
               baris berikutnya — kalau tidak, "Tarik ulang" berdiri sendiri
               dengan separuh baris kosong di sebelahnya. */
            .rb-biaya-pilih { flex: 1 1 100%; }
            .rb-biaya-bilah .dsb-tombol { flex: 1 1 auto; justify-content: center; }

            /* Pita kategori & kaki tetap satu baris: nama di kiri, angka di
               kanan. Sel ketiganya kosong dan hanya menambah baris hampa. */
            .rab-tabel-biaya tr.rab-kat, .rab-tabel-biaya tr.rab-kaki { display: flex; align-items: center; justify-content: space-between; }
            .rab-tabel-biaya tr.rab-kat td, .rab-tabel-biaya tr.rab-kaki td { display: block; }
            .rab-tabel-biaya tr.rab-kat td:last-child, .rab-tabel-biaya tr.rab-kaki td:last-child { display: none; }
        }
        .rab-basi { font-size: .75rem; color: #b42318; }
        /* Beda harga BUKAN peringatan: ia bisa berarti harga master naik
           ATAU tim menemukan yang lebih murah. Merah membuat kabar baik
           terbaca seperti kesalahan. */
        .rab-basi.is-beda { color: #64748b; }
        .rab-basi.is-beda a { color: #4f46e5; }
        .rb-catatan-baris { margin-top: 5px; font-size: .78rem; padding-top: 5px; padding-bottom: 5px; }

        /* ------------------------------ NEGOSIASI ------------------------------ */
        .rb-nego-tanda {
            display: flex; align-items: flex-start; gap: 7px; margin: -8px 0 14px;
            font-size: .8rem; color: #4338ca; line-height: 1.45;
        }
        .rb-nego-tanda i { margin-top: 2px; }
        .rb-nego {
            margin: 14px 0; border: 1px solid var(--dsb-tepi, #e9edf3);
            border-radius: 14px; background: #fff; overflow: hidden;
        }
        .rb-nego.is-hidup { border-color: #c7d2fe; background: #f8f9ff; }
        .rb-nego-kepala {
            display: flex; align-items: center; gap: 10px; width: 100%;
            padding: 10px 12px; border: 0; background: transparent; text-align: left;
        }
        .rb-nego-judul { display: flex; flex-direction: column; min-width: 0; flex: 1 1 auto; }
        .rb-nego-judul strong { font-size: .88rem; color: var(--dsb-tinta, #1c1f26); }
        .rb-nego-judul .dsb-kartu-sub { line-height: 1.4; }
        .rb-nego-panah { font-size: .7rem; color: #94a3b8; transition: transform .18s ease; }
        .rb-nego-panah.is-buka { transform: rotate(180deg); }
        .rb-nego-isi {
            display: flex; flex-direction: column; gap: 10px;
            padding: 0 12px 12px; border-top: 1px solid #eef1f6; padding-top: 12px;
        }
        .rb-nego-batas {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
            padding: 9px 11px; border-radius: 11px; background: #fffbeb; border: 1px solid #fde68a;
            font-size: .78rem; color: #92400e; line-height: 1.45;
        }
        .rb-nego-lepas { align-self: flex-start; }
        /* Pembanding di dalam kartu untung: sengaja lebih kecil & redup —
           yang dibaca pertama tetap angka besarnya, bukan riwayatnya. */
        .rb-untung-banding {
            margin-top: 9px; padding-top: 8px;
            border-top: 1px solid color-mix(in srgb, var(--c) 22%, transparent);
            display: flex; flex-direction: column; gap: 3px;
        }
        .rb-untung-baris {
            display: flex; align-items: baseline; justify-content: space-between; gap: 8px;
            font-size: .74rem; color: var(--dsb-redup, #6b7280);
        }
        .rb-untung-dulu { font-weight: 600; color: var(--dsb-tinta, #1c1f26); white-space: nowrap; }
        .rb-untung-lepas { font-weight: 600; color: var(--dsb-bahaya, #be123c); white-space: nowrap; }

        /* Peringatan, bukan galat: tidak ada yang rusak — kotaknya cuma
           sedang tidak menentukan apa-apa. */
        /* Bukan baris modal, bukan baris untung — jalan di antaranya.
           Dibedakan supaya terbaca sebagai penjelas, bukan biaya baru. */
        .rb-tambahan { color: var(--dsb-redup, #6b7280); }
        .rb-tambahan small { display: block; font-size: .7rem; opacity: .85; }

        /* Pemisah BERNAMA. Garis polos memisahkan tanpa menjelaskan apa yang
           dipisahkan; nama bagiannya yang membuat kolom ini bisa dibaca dari
           atas ke bawah tanpa dituntun. */
        /* Aturan .orcha-rupiah di lembar gaya bersama menyasar .form-control;
           seluruh isian di layar ini memakai .dsb-isian, jadi tanpa aturan
           ini angkanya duduk di atas awalan "Rp" — bukan di sebelahnya.

           Yang umum ditulis lebih dulu; varian kecilnya menimpa sesudahnya,
           dan keduanya berbobot sama sehingga urutannya yang menentukan. */
        .orcha-rupiah .dsb-isian { padding-left: 2.45rem; font-weight: 600; }
        .rb-uang-sel .dsb-isian { padding-left: 1.95rem; }
        /* Pembungkus "Rp" harus jadi kotak supaya ::before-nya punya acuan
           tinggi; <span> polos tingginya mengikuti huruf, dan "Rp"-nya
           melayang di tengah baris, bukan di tengah kotaknya. */
        .orcha-rupiah { display: block; }
        .rb-nego-uang { display: block; }

        .rb-bulat-medan { margin-top: 2px; }
        .rb-bulat-medan .dsb-label { margin-bottom: 4px; }
        .rb-bulat-ketik { margin-top: 9px; }
        .rb-bulat-ketik .dsb-label { margin-bottom: 4px; }
        /* Kotak ini berukuran penuh, jadi "Rp"-nya duduk di .85rem — padding
           sempit milik isian tabel membuat angkanya menempel ke awalannya. */
        .rb-bulat-ketik .dsb-isian { padding-left: 2.45rem; }

        /* Hitungan per peserta: dua kolom, angkanya rata kanan dan sejajar
           angkanya satu sama lain (tabular-nums) supaya bisa dibandingkan
           sekilas tanpa menghitung digit. */
        .rb-beda-persen {
            display: flex; align-items: flex-start; gap: 7px; margin-bottom: 10px;
            padding: 9px 11px; border-radius: 11px;
            background: #f8fafc; border: 1px solid var(--dsb-tepi, #e9edf3);
            font-size: .75rem; line-height: 1.5; color: var(--dsb-redup, #6b7280);
        }
        .rb-beda-persen i { margin-top: 2px; color: #b45309; }
        .rb-beda-persen strong { color: var(--dsb-tinta, #1c1f26); }

        .rb-pax { width: 100%; border-collapse: collapse; font-size: .82rem; }
        .rb-pax td { padding: 6px 0; vertical-align: top; }
        .rb-pax td:last-child {
            text-align: right; font-weight: 600; white-space: nowrap;
            font-variant-numeric: tabular-nums; color: var(--dsb-tinta, #1c1f26);
        }
        .rb-pax tr + tr td { border-top: 1px solid #eef1f6; }
        .rb-pax small {
            display: block; font-size: .7rem; font-weight: 400;
            color: var(--dsb-redup, #94a3b8); line-height: 1.35;
        }
        /* Baris yang diubah admin & baris hasilnya ditandai, seperti sel
           kuning & hijau di lembar kerja yang sudah dipakai tim. */
        .rb-pax-atur td { background: #fffbeb; }
        .rb-pax-atur td:first-child { border-radius: 8px 0 0 8px; padding-left: 8px; }
        .rb-pax-atur td:last-child { border-radius: 0 8px 8px 0; padding-right: 8px; color: #92400e; }
        /* Sub-jumlah, bukan hasil akhir: lebih tenang daripada baris harga
           jual di bawahnya, tetapi tetap bertanda "=" supaya terbaca sebagai
           penutup dua baris + di atasnya. */
        .rb-pax-untung td { color: var(--dsb-aman, #047857); font-weight: 600; }
        .rb-pax-untung small { color: var(--dsb-redup, #94a3b8); font-weight: 400; }

        .rb-pax-jual td { background: #f0fdf4; font-weight: 700; }
        .rb-pax-jual small { color: #15803d; font-weight: 500; opacity: .85; }
        .rb-pax-jual td:first-child { border-radius: 8px 0 0 8px; padding-left: 8px; }
        .rb-pax-jual td:last-child { border-radius: 0 8px 8px 0; padding-right: 8px; color: #166534; }
        .rb-pax-total td:last-child { color: var(--dsb-aman, #047857); }

        /* .rb-pisah DIHAPUS, bukan ditinggalkan menganggur: tiap bagian
           kini punya kartunya sendiri, dan gaya yang tidak lagi menempel
           pada apa pun akan dipakai ulang keliru oleh orang berikutnya
           yang menemukannya. */
        /* Baris hitungan: keterangannya di bawah namanya, bukan di sebelah
           angkanya — kolom ini cuma 300px, dan keterangan yang bersaing
           dengan angka membuat keduanya terpotong. */
        .rb-hitung-baris small {
            display: block; font-size: .7rem; font-weight: 400;
            color: var(--dsb-redup, #94a3b8); line-height: 1.35;
        }
        .rb-hitung-baris > span:first-child { line-height: 1.3; }
        .rb-tambah { font-variant-numeric: tabular-nums; white-space: nowrap; }

        .rb-bulat-dominan {
            display: flex; align-items: flex-start; gap: 6px; margin: 6px 0 2px;
            padding: 8px 10px; border-radius: 10px;
            background: #fffbeb; border: 1px solid #fde68a;
            font-size: .74rem; line-height: 1.45; color: #92400e;
        }
        .rb-bulat-dominan i { margin-top: 2px; }

        .rb-margin-nonaktif {
            display: flex; align-items: flex-start; gap: 7px; margin-bottom: 10px;
            padding: 9px 11px; border-radius: 11px;
            background: #fffbeb; border: 1px solid #fde68a;
            font-size: .78rem; line-height: 1.5; color: #92400e;
        }
        .rb-margin-nonaktif i { margin-top: 2px; }
        .rb-margin-lepas {
            display: inline; padding: 0; border: 0; background: none;
            color: #92400e; font-weight: 700; text-decoration: underline;
        }

        .rb-banding-bungkus { padding: 11px 12px 12px; border-top: 1px solid #eef1f6; }
        /* Tiga kolom di lebar 300px: label sempit, dua angka rata kanan. */
        .rb-banding { width: 100%; border-collapse: collapse; font-size: .74rem; }
        .rb-banding th {
            padding: 0 0 4px; font-size: .64rem; font-weight: 700; letter-spacing: .04em;
            text-transform: uppercase; color: var(--dsb-redup, #94a3b8); text-align: right;
        }
        .rb-banding th:first-child { text-align: left; }
        .rb-banding td { padding: 3px 0; text-align: right; color: var(--dsb-redup, #6b7280); white-space: nowrap; }
        .rb-banding td:first-child { text-align: left; color: var(--dsb-tinta, #1c1f26); }
        .rb-banding tbody tr + tr td { border-top: 1px solid #eef1f6; }
        .rb-banding td.is-kini { font-weight: 700; color: var(--dsb-tinta, #1c1f26); }
        .rb-banding-kaki {
            margin-top: 8px; font-size: .74rem; line-height: 1.5;
            color: var(--dsb-redup, #6b7280);
        }
        .rb-nego-rugi {
            display: flex; align-items: flex-start; gap: 7px;
            padding: 9px 12px; background: #fef2f2; border-top: 1px solid #fecaca;
            font-size: .78rem; color: #b42318; line-height: 1.45;
        }
        .rb-nego-rugi i { margin-top: 2px; }

        /* Titik impas: hijau bila rombongan yang ada sudah menutup biaya
           tetapnya, kuning bila belum. Bukan angka telanjang — yang
           ditanyakan admin "aman atau belum", dan warna menjawabnya sebelum
           satu angka pun dibaca. */
        .rb-impas {
            display: flex; align-items: flex-start; gap: 10px;
            margin-top: 12px; padding: 11px 13px; border-radius: 13px;
            border: 1px solid; 
        }
        .rb-impas.is-aman { background: #f6fbf8; border-color: #d1fae5; }
        .rb-impas.is-waspada { background: #fffbeb; border-color: #fde68a; }
        .rb-impas-teks { display: flex; flex-direction: column; gap: 1px; min-width: 0; }
        .rb-impas-teks strong { font-size: .95rem; color: var(--dsb-tinta, #1c1f26); }
        .rb-impas-teks .dsb-kartu-sub { line-height: 1.45; }

        .rb-dasar {
            display: flex; align-items: flex-start; gap: 7px; margin-bottom: 12px;
            padding: 8px 11px; border-radius: 11px; background: #fffbeb; border: 1px solid #fde68a;
            font-size: .78rem; color: #92400e; line-height: 1.45;
        }

        /* Simulasi: baris yang sudah tidak rugi berlatar hijau tipis, baris
           titik impasnya bergaris kiri — angka saja menuntut pembacanya
           membandingkan belasan baris dengan mata. */
        /* Digulung di dalam kotaknya: enam belas baris membuat panel
           ringkasan memanjang keluar layar, dan yang pertama hilang dari
           pandangan justru harga jualnya di paling atas. */
        .rb-sim-bungkus { max-height: 232px; overflow-y: auto; border-radius: 10px; border: 1px solid #eef2f7; }

        /* Jawaban satu kalimat, tabelnya di balik tombol. */
        .rb-sim-jawab { margin: 0 0 9px; font-size: .84rem; line-height: 1.5; color: var(--dsb-tinta, #1c1f26); }
        .rb-sim-buka {
            display: inline-flex; align-items: center; gap: 7px; width: 100%;
            padding: 8px 11px; border-radius: 10px; cursor: pointer;
            background: #fff; border: 1px solid var(--dsb-tepi, #e9edf3);
            font-size: .8rem; font-weight: 600; color: var(--dsb-redup, #5b6477);
        }
        .rb-sim-buka:hover { border-color: #c7d2fe; }
        .rb-sim-panah { margin-left: auto; transition: transform .15s ease; }
        .rb-sim-panah.is-buka { transform: rotate(180deg); }
        .rb-sim { width: 100%; border-collapse: collapse; font-size: .76rem; }
        .rb-sim thead th {
            position: sticky; top: 0; z-index: 1;
            padding: 6px 8px; background: #f8fafc; border-bottom: 1px solid #e9edf3;
            font-size: .67rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase;
            color: var(--dsb-redup, #6b7280); white-space: nowrap;
        }
        .rb-sim td { padding: 4px 8px; border-bottom: 1px solid #f4f7fa; white-space: nowrap; }
        .rb-sim tbody tr:last-child td { border-bottom: 0; }
        .rb-sim tr.is-aman td { background: #f3faf6; }
        .rb-sim tr.is-impas td { background: #ecfdf5; }
        .rb-sim tr.is-impas td:first-child { box-shadow: inset 2px 0 0 #047857; font-weight: 700; }
        .rb-sim-pax { color: var(--dsb-redup, #6b7280); }
        .rb-sim-tanda {
            display: inline-block; margin-left: 5px; padding: 0 5px; border-radius: 999px;
            background: #d1fae5; color: #047857; font-size: .6rem; font-weight: 800;
            letter-spacing: .04em; text-transform: uppercase;
        }
        .rb-sim-modal { color: #94a3b8; text-align: right; font-variant-numeric: tabular-nums; }
        .rb-sim-laba { text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; }
        .rb-sim-laba.is-untung { color: #047857; }
        .rb-sim-laba.is-rugi { color: #be123c; }

        /* ===== Untung: jawaban layar ini, bukan baris keempat ===== */
        .rb-untung-kartu {
            display: flex; flex-direction: column; gap: 1px;
            margin: 10px 0 2px; padding: 11px 13px; border-radius: 13px;
            border: 1px solid var(--c); background: color-mix(in srgb, var(--c) 7%, #fff);
        }
        .rb-untung-kartu.is-sehat { --c: #047857; }
        .rb-untung-kartu.is-tipis { --c: #b45309; }
        .rb-untung-kartu.is-rugi { --c: #be123c; }
        .rb-untung-kepala {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            font-size: .72rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase;
            color: var(--c);
        }
        .rb-untung-persen {
            padding: 1px 7px; border-radius: 999px; letter-spacing: 0;
            background: color-mix(in srgb, var(--c) 14%, #fff);
        }
        .rb-untung-nilai { font-size: 1.22rem; font-weight: 800; color: var(--c); line-height: 1.2; }
        .rb-untung-kaki { font-size: .74rem; color: var(--dsb-redup, #6b7280); }

        /* ===== Belum ada biaya ===== */
        .rb-belum {
            display: flex; flex-direction: column; align-items: center; gap: 5px;
            padding: 22px 16px; text-align: center;
        }
        .rb-belum-ikon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 42px; height: 42px; margin-bottom: 3px; border-radius: 13px;
            background: #f1f5f9; color: #94a3b8; font-size: 1.1rem;
        }
        .rb-belum strong { font-size: .92rem; color: var(--dsb-tinta, #1c1f26); }
        .rb-belum span:last-child { font-size: .78rem; line-height: 1.5; color: var(--dsb-redup, #6b7280); }

        .rb-sadar {
            display: flex; align-items: flex-start; gap: 8px; margin-bottom: 10px;
            padding: 9px 11px; border-radius: 11px; background: #fef2f2; border: 1px solid #fecaca;
            font-size: .76rem; color: #991b1b; line-height: 1.45; cursor: pointer;
        }
        /* Ukurannya dipatok 1rem supaya sama dengan ceklis lain di admin;
           Bootstrap memberinya 1em, dan em di sini mengikuti huruf induknya
           yang kecil (.76rem) — hasilnya ceklis 12px yang nyaris tak terlihat
           pada kalimat yang justru paling perlu disadari. */
        .rb-sadar input {
            flex: 0 0 auto; margin-top: 2px;
            width: 1rem; height: 1rem; border-radius: .25rem;
        }
        @media (max-width: 575.98px) {
            .rab-kegiatan-aksi { justify-content: flex-end; }
        }

        /* ===== Jendela biaya lain-lain =====
           Kerangka jendelanya milik bersama (.ts-modal*); yang di sini cuma
           penataan medannya. Satu kolom, dengan dua pasang yang memang saling
           menjelaskan berdampingan: kelompok & satuan, lalu harga & kapasitas.

           Enam medan sederet seperti borang sebaris yang lama tidak dipakai
           lagi: di jendela selebar 560px tiap kotak tinggal selebar 80px, dan
           label yang ditambahkan justru memaksa teksnya patah dua baris. */
        .rb-jmanual { display: flex; flex-direction: column; gap: 14px; }
        /* Nomor vendor terpilih, dibaca di bawah kotaknya. Bukan disambung ke
           nama di dalam tombol: nama vendor sudah panjang, dan yang disambung
           di belakangnya mendorong keduanya jadi satu baris terpotong. */
        .rb-jm-kontak {
            display: inline-flex; align-items: center; gap: 6px;
            color: var(--dsb-redup, #6b7280); font-size: .78rem; font-weight: 600;
        }
        .rb-jm-kontak i { color: #94a3b8; }

        /* Kaki jendela: keterangan MELIPAT DI TEMPATNYA, tombolnya tidak ikut
           turun.

           Kaki bersama boleh melipat, dan di jendela selebar 560px kalimat
           keterangan + dua tombol memang tidak muat satu baris. Yang melipat
           lalu bukan cuma kalimatnya: seluruh kelompok tombol pindah ke baris
           bawah. Di sini kalimatnya yang mengalah — ia boleh jadi dua baris di
           kolomnya sendiri, dan tombol keputusan tetap duduk di kanan, sejajar
           dengannya. */
        .rb-jmanual-kaki { flex-wrap: nowrap; align-items: center; }
        .rb-jmanual-kaki .dsb-jendela-kaki-ket { flex: 1 1 auto; align-items: flex-start; }
        .rb-jmanual-kaki .dsb-jendela-kaki-ket i { margin-top: 2px; flex-shrink: 0; }
        .rb-jmanual-kaki .dsb-jendela-aksi { flex: 0 0 auto; flex-wrap: nowrap; }
        /* Dua tombol keputusan dibaca sebagai PASANGAN. Tanpa lebar minimum,
           "Batal" tinggal sepertiga lebar "Tambahkan" dan terbaca seperti
           tombol kelas dua yang kebetulan nyangkut di sebelahnya — padahal
           membatalkan adalah pilihan yang sah. */
        .rb-jmanual-kaki .dsb-tombol { min-width: 110px; }

        @media (max-width: 575.98px) {
            /* Di ponsel kaki bersama sudah menumpuk jadi kolom; yang perlu
               dijaga tinggal tombolnya mengisi lebar penuh dan terbagi rata. */
            .rb-jmanual-kaki { flex-wrap: wrap; }
            .rb-jmanual-kaki .dsb-jendela-aksi { width: 100%; }
            .rb-jmanual-kaki .dsb-tombol { flex: 1 1 0; min-width: 0; }
        }
        .rb-jmanual-rak {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;
        }
        @media (max-width: 575.98px) {
            .rb-jmanual-rak { grid-template-columns: minmax(0, 1fr); }
        }
    </style>

{{-- Pemisah ribuan SAAT DIKETIK.

     Ditempelkan di document, bukan di tiap isian: morph Livewire membuang
     dan memasang ulang node-nya tiap kali layar digambar, dan pendengar
     yang menempel di node akan ikut hilang tanpa sepatah galat.

     Posisi kursor dihitung dari BANYAKNYA ANGKA sebelum kursor, bukan dari
     jumlah huruf: menambah satu titik menggeser seluruh huruf sesudahnya,
     dan memulihkan kursor ke posisi huruf yang sama membuat kursor melompat
     mundur satu tiap kali ribuan bertambah. --}}
@once
    <script>
        document.addEventListener('input', function (e) {
            const el = e.target;

            if (! el || ! el.matches || ! el.matches('input[data-uang]')) {
                return;
            }

            const angkaSebelumKursor = el.value.slice(0, el.selectionStart).replace(/\D/g, '').length;
            const bersih = el.value.replace(/\D/g, '');
            el.value = bersih === '' ? '' : Number(bersih).toLocaleString('id-ID');

            let taruh = 0;
            let terhitung = 0;
            while (taruh < el.value.length && terhitung < angkaSebelumKursor) {
                if (el.value.charCodeAt(taruh) >= 48 && el.value.charCodeAt(taruh) <= 57) {
                    terhitung++;
                }
                taruh++;
            }

            el.setSelectionRange(taruh, taruh);
        });
    </script>
@endonce

    <div class="dsb">
        {{-- Menarik biaya dari master dan menyimpan kepala adalah panggilan
             ke Orcha yang bisa makan waktu. Tanpa tanda, layarnya terbaca
             seperti membeku dan orang menekan tombolnya lagi.
             display:none ditulis sendiri — lihat catatan "wire:loading kalah
             bobot CSS". --}}
        <div class="rab-muat" wire:loading.flex
            wire:target="tarikBiaya,tambahDariMaster,tambahManual,pakaiKendaraan,pakaiTiketKendaraan,pakaiBiayaDariCari,ubahStatus,jadikanPendaftaran,hapusBiaya,simpanItinerary">
            <span class="dsb-putar"></span>
            <span>Sedang menyimpan ke Orcha…</span>
        </div>

        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <span class="dsb-kicker"><i class="bi bi-compass"></i> Mode Orcha Journey</span>
                {{-- .dsb-salam, bukan .dsb-judul: judul layar ini sempat tercetak
                     sepertiga lebih kecil daripada "RAB & Itinerary" di daftarnya
                     dan judul di borangnya, jadi berpindah antar-ketiganya terasa
                     seperti berpindah antar-aplikasi. --}}
                <h1 class="dsb-salam">Susun Perjalanan</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block"><i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    <span class="d-block">
                        Klik tempat yang dikunjungi — jam, tiket, dan harganya ikut terisi sendiri.
                        Semua tersimpan begitu diklik, jadi tidak ada tombol Simpan yang bisa terlupa.
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.rab') }}" wire:navigate class="dsb-tombol is-lembut" style="--ikon: #4f46e5">
                    <i class="bi bi-arrow-left"></i><span>Daftar RAB</span>
                </a>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        @if ($ada)
            {{-- ========================= KEPALA RAB ========================= --}}
            <section class="dsb-bagian">
            <div class="dsb-rak">
            <div class="dsb-kartu k-12 rb-kartu">
                <div class="dsb-kartu-isi">
                    {{-- TIGA baris penuh, bukan dua kolom berdampingan.

                         Dua kolom tidak akan pernah sama tinggi: blok tombol dua
                         baris (155px) melawan teks jati diri tiga baris (82px),
                         jadi salah satunya SELALU menyisakan pita kosong — dan
                         menukar isinya cuma memindahkan pitanya ke sisi sebelah.
                         Dalam satu lajur, tiap baris selebar kartunya dan tidak
                         ada tinggi yang perlu disamakan. --}}
                    <div class="rb-kepala-atas">
                        <div class="rb-kepala-info">
                            {{-- Statusnya TIDAK dilencanakan di sini: kotak pilih di
                                 sebelah kanan sudah menuliskannya, dan dua kata yang
                                 sama di satu kartu terbaca seperti salah satunya basi. --}}
                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                <span class="orcha-kode">{{ $rab['kode'] }}</span>
                                @if ($rab['kedaluwarsa'])
                                    <span class="badge bg-warning-subtle text-warning-emphasis">Lewat masa berlaku</span>
                                @endif
                            </div>
                            <h5 class="fw-bold mb-1">{{ $rab['judul'] }}</h5>
                            {{-- Jenis perjalanan tidak pernah tertulis di layar ini,
                                 padahal ia yang menentukan atas dasar jumlah berapa
                                 harganya dihitung. Sekaligus mengisi ruang di bawah
                                 judul yang sebelumnya kosong karena kolom aksi di
                                 sebelahnya dua kali lebih tinggi. --}}
                            <div class="rb-kepala-jenis">
                                <span class="rb-jenis-cap {{ $openTrip ? 'is-open' : '' }}">
                                    <i class="bi {{ $openTrip ? 'bi-megaphone-fill' : 'bi-people-fill' }}"></i>
                                    {{ $rab['jenis_label'] ?? ($openTrip ? 'Open Trip' : 'Private Trip') }}
                                </span>
                                <span class="rb-kepala-jenis-ket">
                                    @if ($openTrip)
                                        {{-- Angka pembaginya disebut BERIKUT jalan mengubahnya.

                                             Biaya rombongan — satu HiAce Rp 8.500.000 — dibagi ke
                                             angka ini, dan itulah sebabnya open trip 13 orang bisa
                                             menampilkan untung 99%: dipatok untuk 5, lalu datang 13.
                                             Kalimat yang cuma menyebutkan angkanya membuat orang
                                             mencari-cari di mana menggantinya. --}}
                                        Biaya rombongan dibagi ke <strong>{{ $pesertaDasar }} peserta</strong>
                                        @if (($rab['harga_dasar'] ?? 'minimum') === 'minimum')
                                            — jumlah paling rendah yang masih mau diberangkatkan.
                                        @else
                                            — target pesertanya.
                                        @endif
                                        <a href="{{ route('admin.orcha.rab.ubah', $rabId) }}" wire:navigate
                                            class="rb-kepala-jenis-ubah">Ubah dasarnya</a>
                                    @else
                                        Rombongannya sudah pasti, jadi harga dihitung atas
                                        {{ $rab['jumlah_peserta'] }} peserta.
                                    @endif
                                </span>
                            </div>

                        </div>

                        {{-- Statusnya naik ke baris jati diri: ia KEADAAN, bukan
                             tindakan, dan berdiri di antara tombol membuatnya
                             terbaca seperti salah satunya. --}}
                        <select class="dsb-isian rb-isian-ringkas rb-kepala-status" wire:change="ubahStatus($event.target.value)" title="Status RAB">
                            @foreach ($kosakata['status'] ?? [] as $kunci => $label)
                                <option value="{{ $kunci }}" @selected($kunci === $statusKini)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                {{-- Barisnya sendiri, selebar kartu: kepingnya melipat
                     mengikuti ruang yang ada, bukan mengikuti sisa lebar
                     sesudah kolom tombol. --}}
                    <div class="rab-fakta">
                        <span class="rb-fakta-pelanggan">
                            <i class="bi bi-person"></i>
                            {{ $rab['nama_pelanggan'] }}@if ($rab['whatsapp']) · {{ $rab['whatsapp'] }}@endif
                        </span>
                        <span><i class="bi bi-geo-alt"></i> {{ $rab['daerah'] ? $rab['daerah'].', ' : '' }}{{ $rab['provinsi'] }}</span>
                        <span><i class="bi bi-calendar3"></i> {{ $tanggalTeks }}</span>
                        <span><i class="bi bi-moon-stars"></i> {{ $rab['jumlah_hari'] }} hari {{ $rab['jumlah_malam'] }} malam</span>
                        <span><i class="bi bi-people"></i> {{ $rab['jumlah_peserta'] }} peserta</span>
                        {{-- Masa berlaku sudah lama jadi alasan lencana peringatan
                             di atas, tetapi tanggalnya sendiri tidak pernah
                             ditampilkan di mana pun di layar ini. --}}
                        @if (! empty($rab['berlaku_sampai']))
                            <span class="{{ $rab['kedaluwarsa'] ? 'is-lewat' : '' }}">
                                <i class="bi bi-hourglass-split"></i>
                                Berlaku sampai {{ \Illuminate\Support\Carbon::parse($rab['berlaku_sampai'])->locale('id')->translatedFormat('j M Y') }}
                            </span>
                        @endif
                        {{-- "Dibuat oleh" sempat ikut di sini dan membuat barisnya
                             butuh 1113px dari 1024px yang ada — melipat jadi dua, dan
                             menambah tinggi kartu alih-alih merapikannya. Namanya
                             sudah terbaca di Jejak Audit. --}}
                    </div>

                    {{-- Bilah tindakan selebar kartu, rata kanan. Enam kendali
                         berjajar butuh 720px dari 1040px yang ada, jadi keenamnya
                         muat dalam satu baris — dulu terpaksa dua baris karena
                         hanya kebagian sisa lebar di sebelah teks jati diri. --}}
                    <div class="rb-kepala-bar">
                                {{-- Halaman tersendiri, bukan panel yang terbuka di
                                     sini. Lima belas isian yang mekar di tengah layar
                                     penyusun mendorong itinerary keluar pandangan, dan
                                     perubahan yang hanya tersimpan saat Simpan ditekan
                                     hilang tanpa sepatah kata begitu admin berpindah. --}}
                                <a href="{{ route('admin.orcha.rab.ubah', $rabId) }}" wire:navigate
                                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                    <i class="bi bi-sliders"></i> Data perjalanan
                                </a>
                                {{-- Penawaran SELESAI disiapkan di layar ini, dan di
                                     sinilah orang menekan kirim — bukan di daftar. --}}
                                @if ($tautanWa)
                                    <a href="{{ $tautanWa }}" target="_blank" rel="noopener"
                                        class="dsb-tombol is-lembut" style="--ikon: #1f7a44"
                                        title="Kirim penawarannya lewat WhatsApp">
                                        <i class="bi bi-whatsapp"></i> WhatsApp
                                    </a>
                                @endif

                                {{-- Email pelanggan dulu dikumpulkan di borang lalu
                                     tidak pernah dipakai. Tombolnya tetap TERLIHAT
                                     walau alamatnya kosong, cuma mati: yang hilang
                                     sama sekali tidak mengajari siapa pun bahwa
                                     jalurnya ada dan tinggal diisi alamatnya. --}}
                                @if ($this->adaEmail())
                                    <button type="button" class="dsb-tombol is-lembut pcek-konfirmasi" style="--ikon: #0369a1"
                                        data-action="kirimEmail"
                                        data-title="Kirim penawaran ke email pelanggan?"
                                        data-text="PDF penawarannya ikut dilampirkan. Yang internal tidak pernah ikut."
                                        data-confirm="Ya, kirim" data-icon="question">
                                        <i class="bi bi-envelope-arrow-up"></i> Email
                                    </button>
                                @else
                                    <button type="button" class="dsb-tombol is-lembut" style="--ikon: #cbd5e1" disabled
                                        title="Belum ada alamat email pelanggan — isi dulu di Data perjalanan">
                                        <i class="bi bi-envelope"></i> Email
                                    </button>
                                @endif


                            {{-- Menyalin & menghapus sudah lama ada di daftar, tetapi
                                 justru SAAT MENYUSUN-lah orang paling sering ingin
                                 menyalin — membuat varian 10 peserta di sebelah varian
                                 15 peserta. Keduanya di tepi SEBERANG: yang satu
                                 mengerjakan RAB ini, yang satu lagi memperlakukan
                                 RAB-nya sebagai benda. --}}
                                <button type="button" class="dsb-tombol is-lembut pcek-konfirmasi" style="--ikon: #b45309"
                                    data-action="salinRab"
                                    data-title="Salin RAB ini?"
                                    data-text="Jadwal dan seluruh rincian biayanya ikut disalin. Salinannya draf, dengan masa berlaku baru."
                                    data-confirm="Ya, salin" data-icon="question">
                                    <i class="bi bi-files"></i> Salin
                                </button>

                                @if (empty($rab['kode_pendaftaran']))
                                    <button type="button" class="dsb-tombol is-lembut pcek-konfirmasi" style="--ikon: #be123c"
                                        data-action="hapusRab"
                                        data-title="Hapus {{ $rab['kode'] }}?"
                                        data-text="Jadwal dan seluruh rincian biayanya ikut terhapus. Ini tidak bisa dibatalkan."
                                        data-confirm="Ya, hapus" data-icon="warning">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                @endif


                            {{-- Siapa mengubah apa pada RAB ini. Jejaknya selama ini
                                 tercatat, tetapi layar auditnya tidak punya penyaring
                                 per benda — jadi tidak pernah dibuka dari sini.
                                 Bandingkan Master Harga, yang panel riwayatnya justru
                                 sudah lengkap dengan pelakunya. --}}
                                <a href="{{ route('admin.orcha.jejak-audit', ['kode' => $rab['kode']]) }}" wire:navigate
                                    class="dsb-tombol is-lembut" style="--ikon: #0ea5e9"
                                    title="Siapa mengubah apa pada RAB ini">
                                    <i class="bi bi-clock-history"></i> Riwayat perubahan
                                </a>

                            <div class="rb-aksi-baris rb-aksi-berkas">
                                {{-- Nama tombolnya dipendekkan jadi "Penawaran" dan
                                     "Internal"; label inilah yang menyebut PDF sekali
                                     untuk ketiganya. --}}
                                <span class="rb-aksi-label">PDF</span>
                                {{-- Dilihat dulu. Memeriksa hasilnya berarti unduh → buka →
                                     tutup → ulang, berkali-kali dalam satu penawaran. --}}
                                <a href="{{ route('admin.orcha.rab.pdf', ['rab' => $rabId, 'jenis' => 'penawaran', 'pratinjau' => 1]) }}"
                                    target="_blank" rel="noopener" class="dsb-tombol is-lembut" style="--ikon: #0369a1"
                                    title="Lihat penawarannya tanpa mengunduh">
                                    <i class="bi bi-eye"></i> Lihat
                                </a>
                                <a href="{{ route('admin.orcha.rab.pdf', ['rab' => $rabId, 'jenis' => 'penawaran']) }}" class="dsb-tombol is-lembut" style="--ikon: #4f46e5">
                                    <i class="bi bi-file-earmark-pdf"></i> Penawaran
                                </a>
                                <a href="{{ route('admin.orcha.rab.pdf', ['rab' => $rabId, 'jenis' => 'internal']) }}" class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                    title="Berisi modal & margin — jangan dikirim ke pelanggan">
                                    <i class="bi bi-lock"></i> Internal
                                </a>
                                {{-- Rekap pengeluaran sesudah trip jalan.

                                     Di sini, bersama PDF, karena ketiganya dibuka
                                     pada saat yang berbeda dari menyusun biayanya:
                                     penawaran saat menawar, internal saat
                                     memeriksa, rekap saat trip sudah pulang. --}}
                                <a href="{{ route('admin.orcha.rab.rekap', $rabId) }}" wire:navigate
                                    class="dsb-tombol is-lembut" style="--ikon: #0f766e"
                                    title="Tagihan vendor yang sebenarnya, pembayaran, dan untung nyata">
                                    <i class="bi bi-receipt"></i> Rekap Pengeluaran
                                </a>

                            </div>
                        </div>
                </div>
            </div>

            </div>
            </section>

            <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="k-8 rb-kolom">
                    {{-- ========================= ITINERARY ========================= --}}
                    <div class="dsb-kartu k-12 rb-kartu">
                        <div class="dsb-kartu-isi">
                            <div class="orcha-bagian-kepala">
                                <div class="orcha-bagian-nomor">1</div>
                                <div>
                                    <div class="orcha-bagian-judul">Jadwal perjalanan</div>
                                    <div class="orcha-bagian-sub">Pilih harinya, lalu klik tempat yang dikunjungi. Jamnya diisikan sendiri (mulai 08.00, tiap tempat +2 jam) dan harga tiketnya langsung ikut terhitung.</div>
                                </div>
                            </div>

                            {{-- Dua kolom: jadwal yang sedang disusun di kiri, benda
                                 yang bisa diklik di kanan.

                                 Sebelumnya semuanya bertumpuk satu kolom — deret cip
                                 melipat jadi dua baris yang baris keduanya hampir
                                 kosong, dan kartunya memanjang sampai jadwalnya sendiri
                                 terdorong keluar layar. Yang dipakai sekarang ruang
                                 mendatar yang tadinya menganggur. --}}
                            <div class="rb-itin">
                            <div class="rb-itin-jadwal">
                            {{-- Hanya saat itinerary masih kosong.

                                 Menyambungkan agenda paket ke agenda yang sudah
                                 disusun menghasilkan hari dengan dua sarapan dan dua
                                 check-in, dan membereskannya lebih lama daripada
                                 menyusun dari nol. --}}
                            @if ($itinerary === [])
                                <div class="rb-paket">
                                    <span class="dsb-ikon is-kecil" style="--c: #4f46e5"><i class="bi bi-box-seam"></i></span>
                                    <span class="rb-paket-teks">
                                        <strong>Mulai dari jadwal yang sudah ada?</strong>
                                        <span class="dsb-kartu-sub">Templat yang pernah tim simpan, atau agenda paket wisata. Isinya disalin ke sini, lalu boleh disunting.</span>
                                    </span>
                                    <button type="button" wire:click="bukaDariPaket" wire:loading.attr="disabled" wire:target="bukaDariPaket"
                                        class="dsb-tombol is-lembut" style="--ikon: #4f46e5">
                                        <i class="bi bi-box-seam" wire:loading.remove wire:target="bukaDariPaket"></i>
                                        <span class="dsb-putar" wire:loading wire:target="bukaDariPaket"></span>
                                        <span>Pilih jadwal</span>
                                    </button>
                                </div>

                                @if ($bukaPaket)
                                    <div class="rb-paket-panel">
                                        @if ($paketSumber === [])
                                            <span class="dsb-kartu-sub">Belum ada jadwal tersimpan untuk provinsi ini — susun saja dari nol, nanti bisa disimpan jadi templat.</span>
                                        @else
                                            <div class="dsb-medan">
                                                <label class="dsb-label" for="rb-paket">Paket</label>
                                                <select id="rb-paket" wire:model="paketTerpilih" class="dsb-isian">
                                                    {{-- Yang kosong pun menandai dirinya: tanpa @selected,
                                                         pilihan yang dipulihkan dari server tidak tergambar
                                                         sebagai terpilih. Dijaga SelectCariOrchaTest. --}}
                                                    <option value="" @selected($this->paketTerpilih === '')>Pilih paket…</option>
                                                    {{-- Asalnya DISEBUT: templat disusun tim untuk
                                                         pekerjaan ini, paket disusun untuk dijual. --}}
                                                    @foreach ($paketSumber as $pk)
                                                        <option value="{{ $pk['id'] }}" @selected((string) $this->paketTerpilih === (string) $pk['id'])>{{ ($pk['asal'] ?? 'paket') === 'templat' ? 'Templat tim' : 'Paket' }} · {{ $pk['nama'] }} — {{ $pk['jumlah_hari'] }} hari, {{ $pk['jumlah_kegiatan'] }} kegiatan</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="rb-paket-aksi">
                                                <button type="button" wire:click="pakaiPaket" @disabled($paketTerpilih === '')
                                                    class="dsb-tombol is-lembut" style="--ikon: #047857">
                                                    <i class="bi bi-check2"></i><span>Pakai agendanya</span>
                                                </button>
                                                <button type="button" wire:click="tutupPaket" class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                                    <i class="bi bi-x-lg"></i><span>Batal</span>
                                                </button>
                                            </div>
                                            <span class="dsb-kartu-sub">Hari yang melebihi {{ $rab['jumlah_hari'] }} hari perjalanan ini tidak ikut disalin.</span>
                                        @endif
                                    </div>
                                @endif
                            @endif

                            <div class="rab-hari-tab mb-3">
                                @for ($h = 1; $h <= $jumlahHari; $h++)
                                    <button type="button" wire:click="pilihHari({{ $h }})"
                                        class="{{ $h === $hariAktif && ! $semuaHari ? 'aktif' : '' }}">
                                        Hari {{ $h }}<small>{{ count($kegiatanPerHari[$h] ?? []) }}</small>
                                    </button>
                                @endfor

                                {{-- Memeriksa alur lima hari berarti lima kali klik, dan
                                     membandingkan antarhari mustahil. --}}
                                <button type="button" wire:click="$toggle('semuaHari')"
                                    class="rb-semua-hari {{ $semuaHari ? 'aktif' : '' }}"
                                    title="Tampilkan seluruh hari sekaligus">
                                    <i class="bi bi-list-ul"></i> Semua
                                </button>

                                {{-- Jalurnya dulu SATU ARAH: jadwal bisa diambil dari
                                     paket, tetapi yang baru disusun tidak bisa disimpan
                                     ke mana pun — jadi tiap "Jogja 3H2M" berikutnya
                                     disusun dari nol lagi. --}}
                                @if ($itinerary !== [])
                                    <button type="button" wire:click="bukaSimpanTemplat"
                                        class="rb-semua-hari rb-simpan-templat"
                                        title="Simpan jadwal ini supaya bisa dipakai di RAB berikutnya">
                                        <i class="bi bi-bookmark-plus"></i> Simpan jadi templat
                                    </button>
                                @endif
                            </div>

                            @if ($bukaTemplat)
                                <div class="rb-paket-panel mb-3">
                                    <div class="dsb-medan">
                                        <label class="dsb-label" for="rb-nama-templat">Nama templat</label>
                                        <input id="rb-nama-templat" type="text" maxlength="150"
                                            wire:model="namaTemplat" wire:keydown.enter="simpanTemplat"
                                            class="dsb-isian @error('namaTemplat') is-galat @enderror"
                                            placeholder="Jogja Heritage 3 hari">
                                        @error('namaTemplat')<span class="dsb-galat">{{ $message }}</span>@enderror
                                        <span class="dsb-kartu-sub">
                                            Nama inilah yang Anda cari lain kali. Harganya tidak ikut disimpan —
                                            ia selalu diambil ulang dari Master Harga.
                                        </span>
                                    </div>
                                    <div class="d-flex gap-2 justify-content-end mt-2">
                                        <button type="button" wire:click="tutupSimpanTemplat"
                                            class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                            <i class="bi bi-x-lg"></i><span>Batal</span>
                                        </button>
                                        <button type="button" wire:click="simpanTemplat"
                                            wire:loading.attr="disabled" wire:target="simpanTemplat"
                                            class="dsb-tombol is-lembut" style="--ikon: #4f46e5">
                                            <i class="bi bi-bookmark-plus" wire:loading.remove wire:target="simpanTemplat"></i>
                                            <span class="dsb-putar" wire:loading wire:target="simpanTemplat"></span>
                                            <span>Simpan</span>
                                        </button>
                                    </div>
                                </div>
                            @endif

                            @unless ($semuaHari)
                                <div class="rb-hari-aksi mb-2">
                                    {{-- Labelnya membawa KETERANGAN, bukan cuma nomor
                                         harinya. Nomor saja menyisakan lubang melintang
                                         sampai ke kendali di ujung kanan; jumlah
                                         kegiatan dan rentang jamnya mengisi ruang itu
                                         dengan sesuatu yang memang dicari mata sebelum
                                         membaca daftarnya. --}}
                                    {{-- Kalimatnya dirakit di PHP, bukan lewat direktif
                                         sebaris di tengah teks.

                                         Direktif yang MENEMPEL huruf tidak dikompilasi
                                         Blade, sementara penutupnya — yang didahului
                                         spasi — tetap dikompilasi. Hasilnya sepasang
                                         yang timpang, dan halamannya mati dengan
                                         ParseError yang menunjuk berkas kompilasi,
                                         bukan berkas ini.

                                         Direktifnya sengaja TIDAK ditulis di komentar
                                         ini: penjaga PenandaMorphAdminTest membaca
                                         berkasnya mentah, jadi contoh yang ditulis
                                         apa adanya akan menimpangkan hitungannya. --}}
                                    @php
                                        $jamMulai = collect($kegiatanAktif)->pluck('jam')->filter()->min();
                                        $jamAkhir = collect($kegiatanAktif)->pluck('jam_selesai')->filter()->max()
                                            ?: collect($kegiatanAktif)->pluck('jam')->filter()->max();

                                        $jam = fn ($t) => str_replace(':', '.', (string) $t);
                                        $ketHari = $hariAktifKosong
                                            ? 'belum ada kegiatan'
                                            : count($kegiatanAktif).' kegiatan'
                                                .($jamMulai && $jamAkhir ? ' · '.$jam($jamMulai).'–'.$jam($jamAkhir) : '');
                                    @endphp
                                    <span class="rb-hari-aksi-label">
                                        Hari {{ $hariAktif }}
                                        <span class="rb-hari-aksi-ket">{{ $ketHari }}</span>
                                    </span>

                                    @if ($jumlahHari > 1)
                                        <select class="dsb-isian rb-hari-salin"
                                            wire:change="salinHari($event.target.value); $event.target.value = ''"
                                            aria-label="Salin hari ini ke hari lain">
                                            <option value="">Salin ke hari…</option>
                                            @for ($h = 1; $h <= $jumlahHari; $h++)
                                                @if ($h !== $hariAktif)
                                                    <option value="{{ $h }}">Hari {{ $h }}</option>
                                                @endif
                                            @endfor
                                        </select>
                                    @endif

                                    @unless ($hariAktifKosong)
                                        <button type="button" class="btn btn-sm orcha-aksi orcha-aksi-hapus pcek-konfirmasi"
                                            data-action="kosongkanHari"
                                            data-title="Kosongkan hari {{ $hariAktif }}?"
                                            data-text="{{ count($kegiatanAktif) }} kegiatan akan dibuang, dan ini tidak bisa diurungkan."
                                            data-confirm="Ya, kosongkan" data-icon="warning"
                                            title="Buang seluruh kegiatan hari ini">
                                            <i class="bi bi-eraser"></i>
                                        </button>
                                    @endunless
                                </div>
                            @endunless

                            {{-- Urungkan: dialog menahan kesalahan yang disadari; yang
                                 tidak disadari — klik meleset di baris sebelahnya — hanya
                                 bisa ditolong oleh ini. --}}
                            @if ($kegiatanTerhapus !== [])
                                <div class="rb-urung mb-3">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                    <span class="rb-urung-teks">
                                        <strong>{{ $kegiatanTerhapus['nama'] ?: 'Kegiatan tanpa nama' }}</strong> dihapus.
                                    </span>
                                    <button type="button" wire:click="urungkanHapus" class="dsb-tombol is-awas">
                                        <i class="bi bi-arrow-counterclockwise"></i><span>Kembalikan</span>
                                    </button>
                                    <button type="button" wire:click="lupakanUrungkan" class="dsb-tombol is-lembut" title="Tutup">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                            @endif

                            @if ($hariAktifKosong)
                                <div class="rb-hari-kosong">
                                    <span class="dsb-ikon is-kecil" style="--c: #94a3b8"><i class="bi bi-calendar-x"></i></span>
                                    <div>
                                        <strong>Hari {{ $hariAktif }} masih kosong</strong>
                                        <span class="dsb-kartu-sub">Klik destinasi atau kegiatan di bawah. Dibiarkan kosong, di PDF tertulis "waktu bebas".</span>
                                    </div>
                                </div>
                            @endif

                            @foreach ($hariDitampilkan as $hariIni => $kegiatanHari)
                                @if ($semuaHari)
                                    {{-- Kepala hari hanya muncul di mode semua hari: pada
                                         satu hari ia mengulang apa yang sudah tertulis di
                                         tab yang sedang menyala. --}}
                                    <div class="rb-hari-kepala">
                                        <span>Hari {{ $hariIni }}</span>
                                        <small>{{ count($kegiatanHari) }} kegiatan</small>
                                    </div>
                                @endif

                            {{-- Seret hanya pada satu hari: di mode semua hari, urutan
                                 yang dikirim akan bercampur antarhari dan hasilnya
                                 susunan yang tidak diminta siapa pun. --}}
                            <div class="rab-kegiatan-daftar" @if (! $semuaHari) x-data x-init="pasangSeretUrut($el, 'susunUlang')" @endif>
                            @foreach ($kegiatanHari as $i => $k)
                                @php [$labelJenis, $warnaJenis] = $rupaDari($k); @endphp
                                <div class="rab-kegiatan" style="--c: {{ $warnaJenis }}"
                                    data-urut="{{ $i }}"
                                    wire:key="kg-{{ $i }}-{{ md5($k['nama'].$k['hari_ke']) }}">
                                    {{-- Rentang waktu, bukan satu jam. Yang ditanyakan
                                         pembaca jadwal bukan "mulai kapan" melainkan
                                         "memakan waktu berapa lama, dan kapan rombongan
                                         bisa bergerak lagi". Lamanya dihitung Orcha dari
                                         kedua jam ini — tidak disimpan, jadi tidak bisa
                                         berselisih dengan jamnya. --}}
                                    <div class="rab-jam rab-waktu">
                                        <div class="rab-waktu-isian">
                                            <input type="time" wire:model.blur="itinerary.{{ $i }}.jam"
                                                class="dsb-isian" title="Jam mulai" aria-label="Jam mulai">
                                            <span class="rab-waktu-pisah">–</span>
                                            <input type="time" wire:model.blur="itinerary.{{ $i }}.jam_selesai"
                                                class="dsb-isian" title="Jam selesai" aria-label="Jam selesai">
                                        </div>
                                    </div>
                                    <input type="text" wire:model.blur="itinerary.{{ $i }}.nama" maxlength="150" class="dsb-isian fw-semibold rab-nama"
                                        title="{{ $k['destinasi'] ? 'Destinasi: '.$k['destinasi'] : 'Kegiatan' }}">
                                    {{-- Lamanya di sini, bukan menggantung di bawah kotak
                                         jam: di sana ia menambah satu baris sendiri dan
                                         menyisakan ruang kosong di sebelahnya. Di sini ia
                                         mengisi baris yang memang sudah ada. --}}
                                    <div class="rab-ket-baris">
                                        <span class="rab-pil-jenis">{{ $labelJenis }}</span>
                                        @if (($k['durasi_teks'] ?? '') !== '')
                                            <span class="rab-pil-lama">{{ $k['durasi_teks'] }}</span>
                                        @endif
                                        {{-- Kotak isian kosong selebar baris, dikalikan
                                             sepuluh kegiatan, membuat kolom jadwal
                                             terbaca seperti deretan lubang. Yang kosong
                                             diganti satu tombol yang MEMANJANG mengisi
                                             sisa baris: ia mengatakan "boleh diisi" tanpa
                                             menyediakan ruang kosong untuk dipandangi,
                                             dan jejak ruangnya sama persis dengan kotak
                                             yang akan menggantikannya. --}}
                                        @if ($this->catatanKegiatanTerbuka($i))
                                            <input type="text" wire:model.blur="itinerary.{{ $i }}.keterangan" maxlength="500"
                                                class="dsb-isian rab-ket" placeholder="Catatan untuk pelanggan">
                                        @else
                                            <button type="button" wire:click="bukaCatatanKegiatan({{ $i }})"
                                                class="rab-ket-tambah" title="Tulis catatan untuk pelanggan">
                                                <i class="bi bi-plus-lg"></i> Catatan untuk pelanggan
                                            </button>
                                        @endif

                                        {{-- Catatan master harga TEMPAT ini — "pendakian
                                             ditutup pukul 02.00". Ditulis admin di Master
                                             Harga berbulan-bulan lalu, lalu tidak pernah
                                             terlihat justru saat jadwalnya disusun. --}}
                                        @if (! empty($k['catatan_master']))
                                            <span class="rab-keg-syarat" title="{{ $k['catatan_master'] }}">
                                                <i class="bi bi-info-circle-fill"></i>{{ $k['catatan_master'] }}
                                            </span>
                                        @endif

                                    {{-- Tombolnya DI BARIS KEDUA bersama pil dan catatan,
                                         bukan di baris pertama bersama jam dan nama.

                                         Di atas, ia mengambil 200px dari baris yang sama
                                         dengan kotak nama — dan nama perjalanan tinggal
                                         kebagian sisa yang tidak cukup untuk dibaca. Di
                                         sini, baris pertama seluruhnya milik jam & nama,
                                         dan baris kedua terisi penuh sampai ujung. --}}
                                    <div class="rab-kegiatan-aksi">
                                        @unless ($semuaHari)
                                            <span class="rb-pegangan" data-seret-pegangan title="Seret untuk memindahkan">
                                                <i class="bi bi-grip-vertical"></i>
                                            </span>
                                        @endunless
                                        <button type="button" class="btn btn-sm orcha-aksi orcha-aksi-lihat rab-geser-btn" wire:click="geser({{ $i }}, -1)"
                                            title="Naikkan" @disabled($i === $idxPertama)><i class="bi bi-arrow-up"></i></button>
                                        <button type="button" class="btn btn-sm orcha-aksi orcha-aksi-lihat rab-geser-btn" wire:click="geser({{ $i }}, 1)"
                                            title="Turunkan" @disabled($i === $idxTerakhir)><i class="bi bi-arrow-down"></i></button>
                                        <select class="dsb-isian" title="Pindah ke hari lain"
                                            wire:change="pindahHari({{ $i }}, $event.target.value)">
                                            @for ($h = 1; $h <= $jumlahHari; $h++)
                                                <option value="{{ $h }}" @selected($h === $hariAktif)>H{{ $h }}</option>
                                            @endfor
                                        </select>
                                        {{-- Dikonfirmasi, sama seperti menghapus biaya di
                                             sebelahnya. Satu kegiatan bisa berisi jam,
                                             keterangan, dan destinasi yang diketik tangan. --}}
                                        <button type="button" class="btn btn-sm orcha-aksi orcha-aksi-hapus pcek-konfirmasi"
                                            data-action="hapusKegiatan" data-arg="{{ $i }}"
                                            data-title="Hapus kegiatan ini?"
                                            data-text="{{ $k['nama'] ?: 'Kegiatan tanpa nama' }}"
                                            data-confirm="Ya, hapus" data-icon="warning" title="Hapus kegiatan">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                    </div>
                                </div>
                            @endforeach
                            </div>
                            @endforeach

                            {{-- Kegiatan yang tidak ada di daftar mana pun. Tetap di
                                 kolom jadwal, karena ia menambah ke hari yang sedang
                                 dibuka — bukan memilih dari persediaan. --}}
                            <div class="rb-gandeng rb-kegiatan-bebas">
                                <input type="text" wire:model="kegiatanBaru" wire:keydown.enter.prevent="tambahKegiatan" maxlength="150"
                                    class="dsb-isian" placeholder="Kegiatan lain…">
                                <button type="button" wire:click="tambahKegiatan" class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                    <i class="bi bi-plus-lg"></i> Tambah
                                </button>
                            </div>
                            </div>

                            {{-- Kolom kanan: persediaan yang tinggal diklik. Satu klik
                                 mengganti sekitar lima belas ketukan, dan jamnya ikut
                                 ditebak — yang tersisa cuma membetulkan yang memang
                                 perlu dibetulkan. --}}
                            <aside class="rb-itin-pilih">
                                <div class="rb-pilih-kepala">
                                    <div class="rb-pilih-judul">
                                        <strong>Tambah ke Hari {{ $hariAktif }}</strong>
                                        <span class="dsb-kartu-sub">
                                            <i class="bi bi-ticket-perforated rab-tiket"></i> bertiket = harganya sudah ada
                                        </span>
                                    </div>
                                    @php
                                        /*
                                         | Daftar untuk jendela pencarian: destinasi katalog
                                         | DAN seluruh master harga lintas provinsi, dalam satu
                                         | daftar yang sama.
                                         |
                                         | Admin yang mengetik "hiace", nama vendor, atau "13
                                         | kursi" sedang mencari barangnya — bukan menyaring
                                         | provinsi. Memisahkannya jadi dua kotak berarti ia
                                         | harus menebak lebih dulu termasuk golongan mana yang
                                         | dicarinya, dan tebakan itu sering salah.
                                         */
                                        $barisCari = collect($semuaDestinasi)->map(fn ($d) => [
                                            'nilai' => $d['nama'],
                                            'label' => $d['nama'],
                                            'aksi' => 'tambahDestinasi',
                                            'ket' => trim(implode(' · ', array_filter([
                                                $d['daerah'] ?? null, $d['provinsi'] ?? null,
                                            ]))) ?: 'Destinasi',
                                            'lencana' => ($d['punya_tiket'] ?? false) ? 'bertiket' : null,
                                            'catatan' => null,
                                            'cari' => 'destinasi tempat',
                                        ])->values();

                                        $barisCari = $barisCari->concat(
                                            collect($katalog['master_cari'] ?? [])->map(function ($m) {
                                                // Keterangannya menyebut yang dipakai admin untuk
                                                // membedakan dua harga bernama mirip: dari siapa,
                                                // di mana, per apa, muat berapa, dan berapanya.
                                                $ket = array_filter([
                                                    $m['kategori_label'] ?? null,
                                                    $m['vendor'] ?? null,
                                                    trim(implode(' ', array_filter([$m['daerah'] ?? null, $m['provinsi'] ?? null]))) ?: null,
                                                    $m['satuan_label'] ?? null,
                                                    ! empty($m['kapasitas']) ? 'muat '.$m['kapasitas'] : null,
                                                    $m['harga_teks'] ?? null,
                                                ]);

                                                return [
                                                    'nilai' => (string) $m['id'],
                                                    'label' => $m['nama'],
                                                    'aksi' => 'pakaiBiayaPemilih',
                                                    'ket' => implode(' · ', $ket),
                                                    'lencana' => ! empty($m['destinasi']) ? 'bertiket' : null,
                                                    'catatan' => $m['catatan'] ?? null,
                                                    // Ikut DICARI meski tidak semuanya tertulis.
                                                    'cari' => trim(implode(' ', array_filter([
                                                        $m['destinasi'] ?? null,
                                                        implode(' ', $m['destinasi_lain'] ?? []),
                                                        $m['vendor_kontak'] ?? null,
                                                        $m['tipe'] ?? null,
                                                        $m['satuan'] ?? null,
                                                        ! empty($m['kapasitas']) ? $m['kapasitas'].' kursi orang unit' : null,
                                                        'biaya harga master',
                                                    ]))),
                                                ];
                                            })
                                        )->values();
                                    @endphp

                                    <div class="op-pilih rb-pilih-cari">
                                        <button type="button"
                                            onclick="pilihPopup(this)"
                                            class="op-pilih-tombol is-kosong"
                                            data-ke="cariDestinasi"
                                            data-terpilih=""
                                            data-judul="Cari di Master Harga"
                                            data-keterangan="Cari apa saja: nama tempat, vendor, provinsi, daerah, satuan, muat berapa, atau isi catatannya."
                                            data-cari="Ketik nama, vendor, daerah, kapasitas…"
                                            data-tambah-aksi="tambahKegiatanDariPemilih"
                                            data-tambah-label="Tidak ada? Tambah sebagai kegiatan"
                                            data-tambah-medan="Nama kegiatan"
                                            data-daftar="{{ $barisCari->toJson(JSON_UNESCAPED_UNICODE) }}">
                                            <i class="bi bi-search"></i>
                                            <span class="op-pilih-nilai">Cari destinasi, vendor, atau biaya…</span>
                                            <i class="bi bi-chevron-down"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="rab-destinasi">
                                @foreach ($daftarTempat as $d)
                                    <button type="button" wire:key="ds-{{ md5($d['nama']) }}"
                                        wire:click="tambahDestinasi(@js($d['nama']))"
                                        class="{{ isset($destinasiDipakai[$d['nama']]) ? 'dipakai' : '' }}"
                                        title="{{ trim(($d['daerah'] ?? '').' '.($d['provinsi'] ?? '')) }}">
                                        @if ($d['punya_tiket'])<i class="bi bi-ticket-perforated tiket"></i>@endif
                                        {{ $d['nama'] }}
                                        @if ($pakaiHasilServer && ! empty($d['provinsi']) && $d['provinsi'] !== ($rab['provinsi'] ?? null))
                                            {{-- Provinsi lain disebut di tombolnya.
                                                 Pencarian kini lintas provinsi, dan
                                                 "Pantai Melasti" di tengah perjalanan
                                                 Banyuwangi harus terbaca sebagai pilihan
                                                 yang disengaja, bukan salah klik. --}}
                                            <span class="rb-tempat-prov">{{ $d['provinsi'] }}</span>
                                        @endif
                                    </button>
                                @endforeach
                                @if ($cariTanpaHasil)
                                    {{-- Hasilnya nihil DAN jalan keluarnya ditawarkan.
                                         Pencariannya kini sudah melihat katalog seluruh
                                         provinsi beserta master harga, jadi nihil di
                                         sini benar-benar berarti namanya belum ada di
                                         mana pun — bukan sekadar belum di provinsi ini. --}}
                                    <div class="rb-pilih-kosong">
                                        <p class="mb-2">
                                            Tidak ada tempat bernama <strong>{{ $cariDestinasi }}</strong> —
                                            baik di katalog destinasi maupun di master harga, provinsi mana pun.
                                        </p>
                                        <div class="rb-kosong-aksi">
                                            <button type="button" wire:click="tambahDariCari" class="dsb-tombol is-lembut" style="--ikon: #047857">
                                                <i class="bi bi-plus-lg"></i> Tambah sebagai kegiatan
                                            </button>
                                            <button type="button" wire:click="$set('cariDestinasi', '')" class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                                <i class="bi bi-x-circle"></i> Kosongkan pencarian
                                            </button>
                                        </div>
                                        <p class="mt-2 mb-0">Ditambahkan sebagai kegiatan, tiketnya tidak ikut tertarik — isi dulu harganya di <strong>Master Harga</strong> kalau tempat ini berbayar.</p>
                                    </div>
                                @elseif ($katalogKosong && ! $sedangMencari)
                                    <div class="rb-pilih-kosong">Tidak ada destinasi katalog untuk provinsi ini. Tambahkan lewat menu Destinasi Populer, atau ketik sebagai kegiatan lain.</div>
                                @endif

                                {{-- Yang cocok di master harga tetapi BUKAN tempat.

                                     Mengetik "hiace" di kotak ini wajar dilakukan, dan
                                     menjadikannya kegiatan di itinerary adalah kesalahan
                                     yang terlihat benar — kegiatannya bernama Hiace,
                                     tiketnya tidak ada, dan tidak ada yang janggal
                                     sampai armadanya tidak pernah masuk rincian biaya.
                                     Jadi ditawarkan sebagai BIAYA, bukan ditolak. --}}
                                @if ($bukanTempat !== [])
                                    <div class="rb-bukan-tempat">
                                        <span class="orcha-label-kecil">Bukan tempat — ini biaya di master harga</span>
                                        @foreach ($bukanTempat as $bt)
                                            <button type="button" wire:key="bt-{{ $bt['id'] }}"
                                                wire:click="pakaiBiayaDariCari({{ $bt['id'] }})"
                                                wire:loading.attr="disabled" wire:target="pakaiBiayaDariCari"
                                                class="rb-bukan-pil" title="Tambahkan ke rincian biaya">
                                                <i class="bi bi-plus-circle"></i>
                                                <span>{{ $bt['nama'] }}</span>
                                                <span class="rb-bukan-kat">{{ $bt['kategori_label'] }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                </div>

                                <div class="rb-pilih-pisah">Kegiatan umum</div>
                                <div class="rb-baku-deret">
                                    @foreach ($this::KEGIATAN_BAKU as $kb)
                                        <button type="button" wire:key="kb-{{ md5($kb) }}"
                                            wire:click="tambahKegiatanBaku(@js($kb))"
                                            wire:loading.attr="disabled" wire:target="tambahKegiatanBaku"
                                            class="dsb-chip rb-chip-tombol">{{ $kb }}</button>
                                    @endforeach
                                </div>
                            </aside>
                            </div>
                        </div>
                    </div>

                    {{-- ========================= BIAYA ========================= --}}
                    <div class="dsb-kartu k-12 rb-kartu">
                        <div class="dsb-kartu-isi">
                            <div class="orcha-bagian-kepala">
                                <div class="orcha-bagian-nomor">2</div>
                                <div>
                                    <div class="orcha-bagian-judul">Rincian biaya</div>
                                    <div class="orcha-bagian-sub">Tiket tempat yang tadi dipilih sudah masuk sendiri — ikut hilang sendiri juga kalau tempatnya dibuang. Sisanya, seperti kendaraan, hotel, dan pemandu, diambil dari Master Harga.</div>
                                </div>
                            </div>

                            {{-- ===== Tiket dihapus, tempatnya masih dikunjungi =====

                                 Arah sebaliknya. Dibiarkan begitu, tiketnya akan
                                 tertarik lagi pada "Tarik ulang" berikutnya —
                                 penghapusan yang hidup lagi tanpa ada yang
                                 menyadarinya. Itinerary tidak diubah diam-diam:
                                 ia rencana yang dibaca pelanggan. --}}
                            @if ($tiketTertinggal !== '')
                                <div class="rab-tertinggal">
                                    <i class="bi bi-info-circle-fill"></i>
                                    <span class="rab-tertinggal-teks">
                                        <strong>{{ $tiketTertinggal }}</strong> masih ada di jadwal, jadi tiketnya
                                        akan masuk lagi begitu Anda menekan <strong>Ambil ulang</strong>.
                                    </span>
                                    <button type="button" wire:click="buangKunjungan"
                                        wire:loading.attr="disabled" wire:target="buangKunjungan"
                                        class="dsb-tombol is-awas">
                                        <i class="bi bi-calendar-x" wire:loading.remove wire:target="buangKunjungan"></i>
                                        <span class="dsb-putar" wire:loading wire:target="buangKunjungan"></span>
                                        <span>Buang juga dari jadwal</span>
                                    </button>
                                    <button type="button" wire:click="lupakanTertinggal" class="dsb-tombol is-lembut"
                                        title="Biarkan kunjungannya">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                            @endif

                            {{-- ===== Kendaraan yang muat untuk rombongan ini =====

                                 Master harga menyimpan "kendaraan ini muat berapa";
                                 di sinilah angka itu bertemu jumlah peserta. Tanpa
                                 panel ini admin membagi di kepala setiap kali — dan
                                 yang paling sering terjadi bukan salah hitung,
                                 melainkan tidak dihitung sama sekali: dipilih Hiace
                                 karena itu yang biasa, satu unit, lalu dua belas
                                 orang tidak kebagian kursi. --}}
                            @php($saranKendaraan = $this->saranKendaraan())
                            @if ($saranKendaraan !== [])
                                <div class="rb-armada">
                                    <div class="rb-armada-kepala">
                                        <span class="dsb-ikon is-kecil" style="--c: #0369a1"><i class="bi bi-bus-front"></i></span>
                                        <div class="rb-armada-teks">
                                            <strong>
                                                Kendaraan untuk {{ $rab['jumlah_peserta'] }} peserta
                                                <span class="rb-armada-jumlah">{{ count($saranKendaraan) }} pilihan</span>
                                            </strong>
                                            <span class="dsb-kartu-sub">
                                                Yang termurah ditaruh paling atas. Harganya sudah harga jadi:
                                                sewa harian sudah dikali {{ $rab['jumlah_hari'] }} hari, sedangkan
                                                yang dibayar borongan per rute dihitung sekali untuk seluruh perjalanan.
                                            </span>
                                        </div>
                                    </div>

                                    <div class="rb-armada-deret">
                                        @foreach ($saranKendaraan as $i => $k)
                                            <div class="rb-armada-pil {{ $i === 0 ? 'is-saran' : '' }} {{ $k['sudah'] ? 'is-dipakai' : '' }}">
                                                <div class="rb-armada-nama">
                                                    {{ $k['nama'] }}
                                                    @if ($i === 0)<span class="rb-armada-tanda">paling murah</span>@endif
                                                </div>
                                                <div class="rb-armada-hitung">
                                                    <span class="rb-armada-unit">{{ $k['unit'] }} unit</span>
                                                    <span class="dsb-kartu-sub">
                                                        muat {{ $k['muat'] }}/unit ·
                                                        @if ($k['sisa'] === 0)
                                                            pas, tanpa kursi kosong
                                                        @else
                                                            {{ $k['sisa'] }} kursi kosong
                                                        @endif
                                                    </span>
                                                    {{-- Cara menghargainya DISEBUT. Rp 8.500.000 di sebelah
                                                         Rp 4.800.000 terbaca seperti salah hitung sampai
                                                         terlihat bahwa yang satu carter seluruh perjalanan
                                                         dan yang lain tarif harian dikali empat. --}}
                                                    <span class="rb-armada-cara">
                                                        {{ $k['sekali'] ? 'carter per rute, sekali bayar' : 'sewa harian × '.$rab['jumlah_hari'].' hari' }}
                                                    </span>
                                                </div>
                                                <div class="rb-armada-angka">{{ 'Rp '.number_format($k['total'], 0, ',', '.') }}</div>
                                                @if ($k['sudah'])
                                                    <span class="rb-armada-sudah"><i class="bi bi-check2"></i> sudah di RAB</span>
                                                @else
                                                    <button type="button" wire:click="pakaiKendaraan({{ $k['id'] }})"
                                                        wire:loading.attr="disabled" wire:target="pakaiKendaraan"
                                                        class="dsb-tombol is-lembut" style="--ikon: #0369a1">
                                                        <i class="bi bi-plus-lg"></i><span>Pakai</span>
                                                    </button>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- TIKET masuk per kendaraan — bukan sewa armada.

                                 Satu destinasi bisa memungut beberapa sekaligus:
                                 Alas Purwo menagih roda 4 Rp 10.000 dan bus
                                 Rp 50.000, dan keduanya terdaftar atas destinasi
                                 yang sama. Ditarik semua, rombongan bermobil ikut
                                 membayar tiket bus yang tidak pernah datang.

                                 Jadi ditawarkan, bukan ditarik: jenis kendaraannya
                                 keputusan rombongan ini, bukan sifat tempatnya. --}}
                            @php($tawaranTiket = $this->tawaranKendaraan())
                            @if ($tawaranTiket !== [])
                                <div class="rb-armada rb-tiket-kend">
                                    <div class="rb-armada-kepala">
                                        <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-ticket-perforated"></i></span>
                                        <div class="rb-armada-teks">
                                            <strong>Tiket masuk kendaraan</strong>
                                            <span class="dsb-kartu-sub">
                                                Tidak ditarik sendiri — pilih yang benar-benar dibawa rombongan ini.
                                                Dibayar sekali di gerbang, tidak dikali hari.
                                            </span>
                                        </div>
                                    </div>

                                    <div class="rb-armada-deret">
                                        @foreach ($tawaranTiket as $tk)
                                            <div class="rb-armada-pil" wire:key="tk-{{ $tk['master_harga_id'] }}">
                                                <div class="rb-armada-nama">
                                                    {{ $tk['nama'] }}
                                                    @if (! empty($tk['destinasi']))
                                                        <span class="dsb-kartu-sub d-block">{{ $tk['destinasi'] }}</span>
                                                    @endif
                                                </div>
                                                <div class="rb-armada-hitung">
                                                    @if ($tk['kapasitas'])
                                                        <span class="rb-armada-unit">muat {{ $tk['kapasitas'] }}</span>
                                                    @endif
                                                    @if (! empty($tk['harga_sebab']))
                                                        {{-- Sebab tarifnya ikut, supaya tawaran akhir
                                                             pekan tidak terbaca sebagai harga master
                                                             yang salah. --}}
                                                        <span class="dsb-kartu-sub">{{ $tk['harga_sebab'] }}</span>
                                                    @endif
                                                </div>
                                                <div class="rb-armada-angka">{{ $tk['harga_teks'] }}</div>
                                                <button type="button" wire:click="pakaiTiketKendaraan({{ $tk['master_harga_id'] }})"
                                                    wire:loading.attr="disabled" wire:target="pakaiTiketKendaraan"
                                                    class="dsb-tombol is-lembut" style="--ikon: #b45309">
                                                    <i class="bi bi-plus-lg"></i><span>Pakai</span>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Urungkan, sama seperti itinerary. Di sinilah salah
                                 klik paling mahal: yang hilang bukan satu baris agenda,
                                 melainkan satu komponen harga — dan hilangnya langsung
                                 menggeser harga jual tanpa ada yang menyadari baris mana
                                 yang pergi. --}}
                            @if ($biayaTerhapus !== [])
                                <div class="rb-urung mb-3">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                    <span class="rb-urung-teks">
                                        <strong>{{ $biayaTerhapus['nama'] }}</strong> dihapus dari rincian biaya.
                                    </span>
                                    <button type="button" wire:click="urungkanHapusBiaya" class="dsb-tombol is-lembut" style="--ikon: #1d4ed8">
                                        <i class="bi bi-arrow-counterclockwise"></i><span>Kembalikan</span>
                                    </button>
                                    <button type="button" wire:click="lupakanHapusBiaya" class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                        <i class="bi bi-x-lg"></i><span>Tutup</span>
                                    </button>
                                </div>
                            @endif

                            {{-- Yang belum ikut disebut NAMANYA, berikut tombolnya.
                                 Memberi tahu bahwa "ada yang kurang" tanpa menunjuk apa
                                 dan tanpa jalan memperbaikinya hanya memindahkan
                                 pekerjaan mencari ke admin. --}}
                            @if ($wajibBelum !== [])
                                <div class="rb-beda-banner is-awas rb-wajib">
                                    <i class="bi bi-plus-circle"></i>
                                    <span>
                                        <strong>{{ implode(', ', $wajibBelum) }}</strong>
                                        belum ada di RAB ini. Itu biaya yang selalu ikut, tapi RAB ini dibuat
                                        sebelum biayanya didaftarkan — jadi tidak ditambahkan sendiri supaya
                                        harga penawaran yang mungkin sudah terkirim tidak berubah diam-diam.
                                    </span>
                                    <button type="button" wire:click="tarikBiaya" wire:loading.attr="disabled" wire:target="tarikBiaya"
                                        class="rb-wajib-btn">Tambahkan sekarang</button>
                                </div>
                            @endif

                            <div class="d-flex flex-wrap gap-2 align-items-center mb-3 rb-biaya-bilah">
                                <button type="button" wire:click="tarikBiaya" wire:loading.attr="disabled" wire:target="tarikBiaya"
                                    class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                    title="Ambil tiket destinasi di jadwal yang harganya baru diisi di Master Harga, sekaligus biaya yang selalu ikut tiap trip — dokumentasi, P3K, banner, tour leader">
                                    <i class="bi bi-arrow-repeat"></i> Ambil ulang
                                </button>
                                <div class="rb-biaya-pilih">
                                    <div class="rb-gandeng">
                                        <select wire:model="pilihMaster" class="dsb-isian">
                                            <option value="" @selected((string) $this->pilihMaster === '')>Pilih dari master harga…</option>
                                            @foreach ($masterPerKategori as $label => $isi)
                                                <optgroup label="{{ $label }}">
                                                    @foreach ($isi as $m)
                                                        <option value="{{ $m['id'] }}" @selected((string) $this->pilihMaster === (string) $m['id'])>{{ $m['nama'] }} — {{ $m['harga_teks'] }} / {{ $m['satuan_label'] }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                        <button type="button" wire:click="tambahDariMaster" class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                            <i class="bi bi-plus-lg"></i> Tambah
                                        </button>
                                    </div>
                                </div>

                                {{-- Di bilah ini, bukan sebagai tautan menggantung di
                                     kiri bawah kartu. Ia sejenis dengan dua tombol di
                                     sebelahnya — sama-sama cara memasukkan biaya — dan
                                     kartunya jadi bisa ditutup oleh angkanya. --}}
                                <button type="button" wire:click="bukaJendelaManual"
                                    class="dsb-tombol is-lembut" style="--ikon: #b45309"
                                    title="Untuk biaya yang belum ada di master harga">
                                    <i class="bi bi-pencil"></i> Biaya lain-lain
                                </button>
                            </div>

                            @if ($adaTanpaTiket)
                                <div class="alert alert-warning border-0 rounded-3 small py-2">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    Belum ada harga tiket di master untuk: <strong>{{ implode(', ', $tanpaTiket) }}</strong>.
                                    Bila memang berbayar, tambahkan manual di bawah atau isi di
                                    <a href="{{ route('admin.orcha.master-harga') }}" target="_blank">Master Harga</a>.
                                </div>
                            @endif

                            {{-- Merah dicabut: harga master yang bergerak BUKAN galat.
                                 Sejak baris bisa "disimpan ke master", bedanya bahkan
                                 sering berarti tim menemukan yang lebih murah — dan
                                 mengecatnya merah membuat kabar baik terbaca seperti
                                 kesalahan yang harus dibereskan. --}}
                            @if ($hargaBasi)
                                <div class="rb-beda-banner">
                                    <i class="bi bi-arrow-left-right"></i>
                                    <span>
                                        Ada harga di bawah yang <strong>tidak sama dengan Master Harga</strong>.
                                        Itu wajar — harganya mungkin baru naik, atau tim memang dapat yang lebih murah.
                                        Barisnya ditandai sendiri, dan Anda tinggal pilih mana yang dipakai.
                                    </span>
                                </div>
                            @endif

                            {{-- Tanggalnya bergeser sesudah biaya ditarik.

                                 Bukan galat, dan bukan sesuatu yang dibetulkan
                                 sistem: harga penawaran dibekukan supaya tidak
                                 bergerak sendiri. Tetapi penawaran yang terkirim
                                 dengan tarif akhir pekan untuk kunjungan hari Senin
                                 adalah kemahalan Rp 10.000 per orang yang tidak
                                 akan pernah dicurigai siapa pun. --}}
                            @if ($hargaSalahHari)
                                <div class="rb-beda-banner is-awas">
                                    <i class="bi bi-calendar-event"></i>
                                    <span>
                                        Tanggal perjalanan bergeser setelah biaya ditarik, jadi ada baris
                                        yang masih memakai <strong>tarif hari yang lama</strong>.
                                        Harganya sengaja tidak berubah sendiri — barisnya ditandai
                                        satu per satu di bawah; sunting angkanya, atau hapus barisnya
                                        lalu tarik biaya lagi.
                                    </span>
                                </div>
                            @endif

                            {{-- Akomodasinya tidak menutup seluruh malam perjalanan.

                                 Kesalahan yang BARU MUNGKIN sejak malam bisa
                                 diisi tangan: sebelumnya tiap baris kamar_malam
                                 otomatis sepanjang perjalanan, jadi selalu
                                 tertutup. Sekarang perjalanan 3 malam dengan
                                 Homestay 1 malam dan Sans Hotel 1 malam berarti
                                 SATU MALAM rombongan tidak tidur di mana pun —
                                 dan tidak ada satu pun angka yang salah, jadi
                                 tidak ada yang berbunyi. Yang menemukannya
                                 adalah tour leader pada pukul sembilan malam. --}}
                            @if ($malamAkomodasi && ! $malamAkomodasi['cukup'])
                                <div class="rb-beda-banner is-awas">
                                    <i class="bi bi-moon-stars"></i>
                                    <span>
                                        Perjalanan ini <strong>{{ $malamAkomodasi['perjalanan'] }} malam</strong>,
                                        tetapi akomodasinya baru menutup
                                        <strong>{{ $malamAkomodasi['tertutup'] }} malam</strong>.
                                        Periksa kotak <em>Malam</em> di baris akomodasi — kalau memang ada malam
                                        yang tidak menginap, biarkan saja.
                                    </span>
                                </div>
                            @endif

                            {{-- Perjalanannya jatuh di musim bertarif tinggi.

                                 Disebut WALAU semua tarifnya sudah terpasang:
                                 yang membaca penawaran Nataru berhak tahu bahwa
                                 angkanya memang angka Nataru, bukan angka hari
                                 biasa yang lupa dinaikkan. --}}
                            @if ($musimPerjalanan)
                                <div class="rb-beda-banner">
                                    <i class="bi bi-graph-up-arrow"></i>
                                    <span>
                                        Tanggal perjalanan ini masuk <strong>{{ $musimPerjalanan['nama'] }}</strong>
                                        ({{ $musimPerjalanan['rentang_teks'] }}), jadi harga yang ditarik memakai
                                        tarif musim itu — bukan tarif akhir pekan.
                                    </span>
                                </div>
                            @endif

                            {{-- Jatuh di musim, tetapi tarif musimnya belum ada.

                                 BUKAN galat: tiket Candi Arjuna memang tetap
                                 Rp 10.000 pada 25 Desember, dan sebagian besar
                                 baris memang tidak naik. Tetapi "memang tidak
                                 naik" dan "lupa diisi" terlihat persis sama dari
                                 angkanya, dan yang kedua baru terbaca di meja
                                 resepsionis hotel saat rombongannya sudah berdiri
                                 di sana.

                                 Namanya disebut satu per satu; menyuruh "periksa
                                 lagi" tanpa menunjuk yang mana sama saja dengan
                                 tidak memberi tahu. --}}
                            @if ($musimBelum !== [])
                                <div class="rb-beda-banner is-awas">
                                    <i class="bi bi-cash-stack"></i>
                                    <span>
                                        <strong>{{ implode(', ', array_column($musimBelum, 'nama')) }}</strong>
                                        belum punya tarif {{ $musimBelum[0]['musim'] }}, jadi masih dihitung
                                        harga hari biasa. Kalau memang tidak naik, biarkan saja — kalau naik,
                                        isi tarifnya di
                                        <a href="{{ route('admin.orcha.musim-harga') }}">Musim Harga</a>
                                        lalu tarik biayanya lagi.
                                    </span>
                                </div>
                            @endif

                            {{-- Harganya masih Rp 0.

                                 Barisnya ADA di layar dan IKUT tercetak di penawaran
                                 sebagai yang sudah termasuk — tetapi tidak menyumbang
                                 satu rupiah pun ke modal. Itulah bentuk kerugian yang
                                 paling sulit terlihat: penawaran yang menjanjikan
                                 banner dan P3K dengan harga jual yang tidak pernah
                                 menghitung keduanya. Namanya disebut satu per satu;
                                 menyuruh "periksa lagi" tanpa menunjuk yang mana
                                 sama saja dengan tidak memberi tahu. --}}
                            @if ($hargaNol !== [])
                                <div class="rb-beda-banner is-awas">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    <span>
                                        <strong>{{ implode(', ', $hargaNol) }}</strong>
                                        masih berharga Rp 0, jadi belum ikut terhitung ke harga jual. Kalau memang gratis, biarkan saja.
                                        Kalau tidak, isi angkanya di baris bawah atau di menu Master Harga.
                                    </span>
                                </div>
                            @endif

                            {{-- Kamar yang dipesan tidak cukup untuk seluruh rombongan.

                                 Begitu jumlah kamarnya ditentukan sendiri, penurunan
                                 otomatis yang dulu menjamin "semua kebagian" tidak
                                 berlaku lagi — dan dua kamar Family berisi 8 orang
                                 untuk rombongan 20 adalah kesalahan yang tidak
                                 menampakkan diri di satu angka pun. --}}
                            {{-- Beberapa tipe kamar, jumlahnya belum dipilah.

                                 Keadaan yang persis dialami sesudah menarik dua tipe
                                 dari master: keduanya masih menghitung diri dari jumlah
                                 peserta, jadi masing-masing menginapkan SELURUH
                                 rombongan dan modalnya berlipat. Bukan galat, bukan
                                 angka merah — cuma angka yang salah. --}}
                            @if (($r['kamar_belum_dipilah'] ?? []) !== [])
                                <div class="rb-beda-banner is-awas">
                                    <i class="bi bi-door-open"></i>
                                    <span>
                                        <strong>{{ implode(', ', $r['kamar_belum_dipilah']) }}</strong>
                                        masih dihitung untuk <strong>seluruh rombongan masing-masing</strong>,
                                        jadi kamarnya terhitung dobel. Isi kotak <strong>Kamar</strong> di tiap
                                        barisnya — berapa kamar tipe itu yang benar-benar dipesan.
                                    </span>
                                </div>
                            @endif

                            @if (($r['daya_tampung']['kurang'] ?? 0) > 0)
                                <div class="rb-beda-banner is-awas">
                                    <i class="bi bi-people"></i>
                                    <span>
                                        Kamar yang dipesan muat <strong>{{ $r['daya_tampung']['muat'] }} orang</strong>,
                                        sementara pesertanya {{ $r['daya_tampung']['peserta'] }} —
                                        <strong>{{ $r['daya_tampung']['kurang'] }} orang belum kebagian.</strong>
                                        Tambah kamarnya, atau kosongkan kotak "Kamar" supaya dihitung sendiri dari jumlah peserta.
                                    </span>
                                </div>
                            @endif

                            {{-- KARTU, bukan tabel.

                                 Satu baris biaya membawa delapan hal: nama, vendor,
                                 nomornya, satuan, kapasitas, perhitungan, harga,
                                 jumlah, subtotal, dan empat tombol. Dipaksa masuk
                                 lima kolom, tiga perempatnya menumpuk di kolom
                                 pertama dan kolom lain berdiri hampir kosong —
                                 yang terbaca bukan tabel, melainkan paragraf
                                 bergaris.

                                 Idiomnya disamakan dengan itinerary di atas: satu
                                 kartu per baris, pita warna di tepi kiri menurut
                                 kategorinya. --}}
                            @foreach ($barisPerKategori as $label => $isi)
                                <div class="rb-biaya-kat">
                                    <span>{{ $label }}</span>
                                    <strong>{{ $totalKategori[$label]['total_teks'] ?? '' }}</strong>
                                </div>

                                @foreach ($isi as $b)
                                    <div class="rb-biaya-kartu" wire:key="by-{{ $b['id'] }}"
                                        style="--c: {{ $warnaKategori[$b['kategori']] ?? '#64748b' }}">
                                        <div class="rb-biaya-utama">
                                            <div class="rb-biaya-judul">
                                                <div class="rab-biaya-nama">{{ $b['nama'] }}</div>
                                                {{-- Dari siapa biaya ini dibeli, berikut nomornya.
                                                     Dibaca hidup dari daftar vendor, jadi yang
                                                     tertulis selalu nomor yang berlaku hari ini. --}}
                                                @if (! empty($b['vendor']))
                                                    <div class="rab-biaya-vendor">
                                                        <i class="bi bi-shop"></i>
                                                        <a href="{{ route('admin.orcha.vendor.detail', $b['vendor_id']) }}" wire:navigate
                                                            class="rab-vendor-tautan">{{ $b['vendor'] }}</a>
                                                        @if (! empty($b['vendor_kontak']))
                                                            <span class="rab-vendor-nomor">{{ $b['vendor_kontak'] }}</span>
                                                        @endif
                                                    </div>
                                                @endif
                                                {{-- Syarat yang sudah lama diketik di Master Harga
                                                     dan di Vendor, lalu tidak pernah terlihat lagi:
                                                     "tutup hari Senin", "DP 50% H-3". Dibaca hidup,
                                                     jadi yang tertulis selalu syarat hari ini —
                                                     bukan syarat saat penawarannya dibuat. --}}
                                                @if (! empty($b['master_catatan']) || ! empty($b['vendor_catatan']))
                                                    <div class="rab-biaya-syarat">
                                                        <i class="bi bi-info-circle-fill"></i>
                                                        {{-- SATU ekspresi, bukan dua @if bersarang di
                                                             dalam <span>. Direktif bersarang di sini
                                                             membuat penanda morph Livewire timpang —
                                                             pembukanya bertanda, penutupnya tidak — dan
                                                             pembaruan berikutnya rusak tanpa galat.
                                                             Dijaga PenandaMorphAdminTest.

                                                             Dirakit di sini pula, bukan di blok PHP
                                                             tersendiri: berkas ini punya dua @php
                                                             sebaris di atasnya, dan blok @php yang
                                                             menyusul salah satunya ikut tertelan. --}}
                                                        <span class="rab-syarat-teks">{{ trim(trim((string) ($b['master_catatan'] ?? ''))."\n".(empty($b['vendor_catatan']) ? '' : (($b['vendor'] ?: 'Vendor').': '.$b['vendor_catatan']))) }}</span>
                                                    </div>
                                                @endif
                                                <div class="rab-biaya-hitung">
                                                    {{-- Hari ke berapa biaya ini terpakai. Rinciannya
                                                         dikelompokkan per KATEGORI, jadi tanpa pil ini
                                                         tidak ada satu pun tanda kapan sebuah biaya
                                                         dipakai — dan admin harus menggulung balik ke
                                                         jadwal untuk tahu.

                                                         Kalimatnya dirakit di PHP, bukan lewat direktif
                                                         bersarang: direktif di dalam direktif membuat
                                                         penanda morph Livewire timpang. --}}
                                                    @if (($b['hari'] ?? []) !== [])
                                                        <span class="rab-pil-hari">{{ count($b['hari']) > 1 ? 'Hari '.implode(', ', $b['hari']) : 'Hari '.$b['hari'][0] }}</span>
                                                    @elseif ($b['seluruh_perjalanan'] ?? false)
                                                        <span class="rab-pil-hari is-semua">Seluruh perjalanan</span>
                                                    @endif
                                                    {{-- Keping "per kamar per malam" dan "kapasitas 2"
                                                         DIBUANG dari sini: keduanya kini kotak isian di
                                                         bawah. Baris yang menyebut hal yang sama dua kali
                                                         membuat yang satu terbaca sebagai keterangan yang
                                                         tidak ikut berubah — lalu admin mengira
                                                         suntingannya tidak tersimpan.

                                                         Yang tinggal kalimat penjelasannya, dan ia memang
                                                         menyebutkan hitungannya utuh: "Rp 337.500 × 4
                                                         kamar × 1 malam". --}}
                                                    <span class="rab-hitung-teks">{{ $b['penjelasan'] }}</span>
                                                </div>

                                                {{-- MENGAPA harganya sekian.

                                                     Tiket Rp 31.000 di sebelah master yang
                                                     tertulis Rp 21.000 terbaca sebagai salah
                                                     ketik — lalu "dibetulkan" ke angka yang
                                                     justru keliru. Sebabnya dibekukan bersama
                                                     harganya, jadi ia tetap terbaca bulan depan. --}}
                                                {{-- Kondisi luar DITULIS BERBEDA dari yang di dalam,
                                                     bukan sekadar lebih panjang: penanda morph Livewire
                                                     dilewati kalau potongan awal kondisi berkurung
                                                     bersarang sama dengan direktif sebelumnya, dan
                                                     penanda timpang merusak tiap pembaruan sesudahnya
                                                     tanpa menggagalkan muat halaman. --}}
                                                @if (($b['harga_sebab'] ?? null) !== null || ($b['harga_sebab_seharusnya'] ?? null) !== null)
                                                    <div class="rb-sebab">
                                                        @if (! empty($b['harga_sebab']))
                                                            <span class="rb-sebab-pil">
                                                                <i class="bi bi-calendar-event"></i>{{ $b['harga_sebab'] }}
                                                            </span>
                                                        @endif

                                                        @if (! empty($b['harga_sebab_seharusnya']))
                                                            {{-- Harga TETAP beku — itu aturannya. Yang
                                                                 dikatakan hanya bahwa tanggalnya sudah
                                                                 bergeser, supaya penawaran tidak terkirim
                                                                 dengan tarif hari yang salah. --}}
                                                            <span class="rb-sebab-pil is-awas"
                                                                title="Harganya tidak berubah sendiri. Sunting angkanya kalau mau mengikuti tanggal yang baru.">
                                                                <i class="bi bi-exclamation-triangle"></i>tanggalnya bergeser —
                                                                sekarang {{ $b['harga_sebab_seharusnya'] }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>

                                            {{-- Kedua isian diberi label sendiri. Di tabel,
                                                 judul kolomnya ada di puncak layar — pada baris
                                                 kesepuluh, yang terlihat cuma dua kotak angka
                                                 tanpa nama. --}}
                                            <div class="rb-biaya-isian">
                                                {{-- "Dihitung per apa" — paling kiri, karena ia yang
                                                     menentukan kotak-kotak di sebelahnya.

                                                     Dulu satuan hanya bisa ditentukan sekali, saat
                                                     barisnya dibuat. Begitu salah, satu-satunya jalan
                                                     adalah menghapus barisnya lalu mengetik ulang nama,
                                                     vendor, harga hasil negosiasi, catatan, dan hari
                                                     pemakaiannya — dan yang terjadi berikutnya bukan
                                                     admin mengetik ulang, melainkan barisnya dibiarkan
                                                     salah lalu jumlahnya "dibetulkan" dengan angka
                                                     karangan. --}}
                                                <label class="rb-biaya-medan is-satuan">
                                                    <span>Dihitung per</span>
                                                    <select wire:model.live="satuanBaris.{{ $b['id'] }}" class="dsb-isian">
                                                        @foreach ($kosakata['satuan'] ?? [] as $kunci => $label)
                                                            <option value="{{ $kunci }}" @selected((string) ($this->satuanBaris[$b['id']] ?? '') === (string) $kunci)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </label>

                                                {{-- Berapa orang muat dalam satu kamar/unit.

                                                     Tampilnya mengikuti satuan yang SEDANG DIPILIH,
                                                     bukan yang sudah tersimpan — kalau tidak, admin
                                                     terkunci: memilih "per kamar per malam" ditahan
                                                     karena kapasitasnya belum ada, sementara kotak
                                                     kapasitasnya sendiri belum muncul. --}}
                                                @if (in_array((string) ($this->satuanBaris[$b['id']] ?? ''), $this->satuanBerkapasitas(), true))
                                                    <label class="rb-biaya-medan is-sempit">
                                                        <span>Isi {{ (string) ($this->satuanBaris[$b['id']] ?? '') === 'kamar_malam' ? 'kamar' : 'unit' }}</span>
                                                        <input type="number" min="1" max="1000" placeholder="orang"
                                                            wire:model.blur="kapasitasBaris.{{ $b['id'] }}" class="dsb-isian">
                                                    </label>
                                                @endif

                                                <label class="rb-biaya-medan">
                                                    <span>Harga satuan</span>
                                                    <span class="orcha-rupiah orcha-rupiah-kecil rb-uang-sel">
                                                        <input type="text" inputmode="numeric" data-uang wire:model.blur="hargaBaris.{{ $b['id'] }}" class="dsb-isian">
                                                    </span>
                                                </label>
                                                {{-- Jumlah kamar/unit, hanya untuk satuan yang
                                                     memang menghitungnya.

                                                     Dikosongkan = diturunkan dari jumlah peserta
                                                     seperti biasa. Diisi saat rombongannya memakai
                                                     campuran: dua kamar Family dan tiga Standard di
                                                     hotel yang sama tidak bisa ditulis tanpa ini,
                                                     karena kedua barisnya akan menginapkan SELURUH
                                                     rombongan. --}}
                                                @if (in_array($b['satuan'], $this->satuanBerkapasitas(), true))
                                                    <label class="rb-biaya-medan is-sempit">
                                                        <span>{{ $b['satuan'] === 'kamar_malam' ? 'Kamar' : 'Unit' }}</span>
                                                        <input type="number" min="1" max="500" placeholder="otomatis"
                                                            wire:model.blur="unitBaris.{{ $b['id'] }}" class="dsb-isian">
                                                    </label>
                                                @endif

                                                {{-- Berapa malam/hari baris ini dipakai.

                                                     Dikosongkan = sepanjang perjalanan, seperti
                                                     sebelumnya. Diisi saat rombongannya PINDAH
                                                     menginap: tanpa kotak ini, Homestay semalam
                                                     dan Sans Hotel dua malam KEDUANYA tertagih
                                                     tiga malam — enam malam dibayar untuk tiga
                                                     malam menginap, dan tidak ada satu pun angka
                                                     yang terlihat salah.

                                                     Hanya untuk satuan yang memang dikali durasi;
                                                     daftarnya dari peladen (pakai_durasi), bukan
                                                     dirakit di sini. --}}
                                                @if ($b['pakai_durasi'] ?? false)
                                                    <label class="rb-biaya-medan is-sempit">
                                                        <span>{{ ucfirst($b['durasi_sebutan'] ?? 'hari') }}</span>
                                                        <input type="number" min="0" max="365" placeholder="otomatis"
                                                            wire:model.blur="malamBaris.{{ $b['id'] }}" class="dsb-isian">
                                                    </label>
                                                @endif
                                                <label class="rb-biaya-medan is-sempit">
                                                    <span>Jumlah</span>
                                                    <input type="number" min="1" max="100" wire:model.blur="jumlahBaris.{{ $b['id'] }}" class="dsb-isian">
                                                </label>
                                                <div class="rb-biaya-sub">
                                                    <span>Subtotal</span>
                                                    <strong>{{ $b['subtotal_teks'] }}</strong>
                                                </div>
                                            </div>

                                            {{-- Apa yang kurang, di barisnya sendiri.

                                                 Bukan toast: yang membacanya sedang menatap baris ini,
                                                 dan toast yang hilang tiga detik kemudian membuat layar
                                                 tampak diam saja padahal perubahannya memang ditahan. --}}
                                            @if (! empty($satuanTertahan[$b['id']]))
                                                <div class="rb-satuan-tertahan">
                                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                                    <span>{{ $satuanTertahan[$b['id']] }}</span>
                                                </div>
                                            @endif

                                            <div class="rb-biaya-aksi">
                                                <button type="button" class="btn btn-sm orcha-aksi orcha-aksi-lihat rab-geser-btn"
                                                    wire:click="geserBiaya({{ $b['id'] }}, -1)" title="Naikkan"
                                                    @disabled(! $this->bisaGeserBiaya($b['id'], -1))><i class="bi bi-arrow-up"></i></button>
                                                <button type="button" class="btn btn-sm orcha-aksi orcha-aksi-lihat rab-geser-btn"
                                                    wire:click="geserBiaya({{ $b['id'] }}, 1)" title="Turunkan"
                                                    @disabled(! $this->bisaGeserBiaya($b['id'], 1))><i class="bi bi-arrow-down"></i></button>
                                                <button type="button" class="btn btn-sm orcha-aksi orcha-aksi-lihat rab-geser-btn"
                                                    wire:click="duplikatBiaya({{ $b['id'] }})" title="Salin baris ini">
                                                    <i class="bi bi-copy"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm orcha-aksi orcha-aksi-hapus pcek-konfirmasi rab-geser-btn"
                                                    data-action="hapusBiaya" data-arg="{{ $b['id'] }}"
                                                    data-title="Hapus {{ $b['nama'] }}?" data-confirm="Ya, hapus" data-icon="warning"
                                                    title="Hapus biaya">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </div>

                                        {{-- Penanda di barisnya sendiri, bukan hanya di spanduk atas.
                                             Spanduk menyebut namanya; yang dicari admin sesudah membaca
                                             spanduk adalah BARIS MANA yang harus diketik. --}}
                                        @if ((int) ($b['harga_satuan'] ?? 0) === 0)
                                            <div class="rb-beda is-nol">
                                                <div class="rb-beda-teks">
                                                    Harganya masih <strong>Rp 0</strong>
                                                    <span>ikut tercetak di penawaran, tapi belum menambah modal</span>
                                                </div>
                                            </div>
                                        @endif

                                        @isset($b['harga_master_kini'])
                                            <div class="rb-beda">
                                                <div class="rb-beda-teks">
                                                    Beda dari master: <strong>Rp {{ $this->selisihMasterTeks($b) }}
                                                    lebih {{ $this->temuanLebihMurah($b) ? 'murah' : 'mahal' }}</strong>
                                                    <span>master Rp {{ number_format($b['harga_master_kini'], 0, ',', '.') }}</span>
                                                </div>
                                                <div class="rb-beda-aksi">
                                                    <button type="button" wire:click="pakaiHargaMaster({{ $b['id'] }})"
                                                        title="Baris ini ikut harga master">Pakai harga master</button>
                                                    {{-- Masternya punya DUA harga → sisinya DITANYAKAN.

                                                         Penanda baris benar untuk yang ditarik sendiri dari
                                                         jadwal: tanggal kunjungannya diketahui. Ia tidak benar
                                                         untuk baris yang digandakan tangan — admin menggandakan
                                                         justru untuk menutup hari yang jenisnya berbeda, lalu
                                                         mengetik harga hari itu. Tanpa pertanyaan ini, harga
                                                         akhir pekan tertulis ke kolom hari kerja, dan SELURUH
                                                         RAB berikutnya memakainya di hari Selasa. --}}
                                                    {{-- Daftar sisinya dari PELADEN, bukan dirakit di sini.

                                                         Sejak ada tarif musim, sisinya bukan lagi dua
                                                         yang bisa ditulis tangan: tiap musim yang punya
                                                         tarif di baris ini adalah satu sisi lagi, dan
                                                         musim bertambah sendiri. Merakitnya di layar
                                                         berarti layar harus tahu bahwa musim TANPA tarif
                                                         tidak boleh ditawarkan — aturan yang akan
                                                         berselisih dengan yang dipakai peladen saat
                                                         menyimpannya, lalu tombol "simpan" membuat tarif
                                                         musim yang tidak pernah diminta siapa pun. --}}
                                                    @php($sisiMaster = $this->sisiMaster($b))
                                                    @if (count($sisiMaster) !== 1 && $sisiMaster !== [])
                                                        @foreach ($sisiMaster as $sisi)
                                                            <button type="button"
                                                                wire:click="simpanKeMaster({{ $b['id'] }}, @js($sisi['nilai']))"
                                                                title="Tulis angka ini ke {{ mb_strtolower($sisi['label']) }} di Master Harga">
                                                                Simpan ke {{ mb_strtolower(preg_replace('/^Harga /', '', $sisi['label'])) }}
                                                            </button>
                                                        @endforeach
                                                    @else
                                                        <button type="button" wire:click="simpanKeMaster({{ $b['id'] }})"
                                                            title="Master ikut harga baris ini, dan RAB berikutnya memakainya">Simpan ke master</button>
                                                    @endif
                                                    @if (! $this->catatanTerbuka($b['id']))
                                                        <button type="button" wire:click="bukaCatatan({{ $b['id'] }})"
                                                            title="Catat kenapa harganya berbeda">+ Catatan</button>
                                                    @endif
                                                </div>
                                                @if ($this->catatanTerbuka($b['id']))
                                                    <input type="text" maxlength="200" class="dsb-isian rb-catatan-baris"
                                                        wire:model.blur="catatanBaris.{{ $b['id'] }}"
                                                        placeholder="mis. hasil nego vendor, low season">
                                                @endif
                                            </div>
                                        @endisset
                                    </div>
                                @endforeach
                            @endforeach

                            @if ($tanpaBiaya)
                                <div class="dsb-kosong">
                                    Belum ada biaya. Klik satu destinasi di atas — tiketnya ikut terhitung sendiri.
                                </div>
                            @else
                                {{-- Pecahannya dulu, totalnya sesudahnya. Keduanya
                                     dibaca sekali turun; dulu pecahannya ada di rel
                                     kanan, 1.300px di bawah angka yang dipecahnya. --}}
                                @if (! empty($r['per_kategori']))
                                    <div class="rb-modal-pecah">
                                        @foreach ($r['per_kategori'] as $kat)
                                            <span class="rb-modal-keping">
                                                {{ $kat['label'] }} <b>{{ $kat['total_teks'] }}</b>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                                {{-- Angka yang dicari mata sesudah membaca rinciannya. --}}
                                <div class="rb-biaya-total">
                                    <span>Modal total</span>
                                    <strong>{{ $r['modal_total_teks'] ?? 'Rp 0' }}</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ========================= RINGKASAN ========================= --}}
                <div class="k-4 rb-kolom">
                    <div class="rab-lengket">
                        <div class="dsb-kartu k-12 rb-kartu">
                            <div class="dsb-kartu-isi">
                                {{-- $tanpaBiaya yang sudah dipakai tabel di sebelah,
                                     bukan penanda kembar: dua penanda untuk keadaan yang
                                     sama akan berselisih begitu salah satunya diubah. --}}
                                @if ($tanpaBiaya)
                                    {{-- Satu kalimat, bukan sembilan angka nol berjajar.

                                         Angka nol yang berderet terbaca seperti hitungan
                                         yang gagal, bukan seperti pekerjaan yang belum
                                         dimulai — dan inilah yang pertama dilihat admin
                                         saat RAB-nya baru dibuat. --}}
                                    <div class="rb-belum">
                                        <span class="rb-belum-ikon"><i class="bi bi-calculator"></i></span>
                                        <strong>Angkanya muncul setelah ada biaya</strong>
                                        <span>
                                            Tarik tiket dari itinerary, atau pilih armada &amp; hotel di
                                            <strong>Rincian biaya</strong>. Harga jual, untung, dan titik
                                            impasnya dihitung dari situ.
                                        </span>
                                    </div>
                                @else
                                    <div class="orcha-label-kecil mb-1">Harga per orang</div>
                                    <div class="rab-harga-besar">{{ $r['harga_per_orang_teks'] ?? 'Rp 0' }}</div>
                                    <div class="text-muted small mb-3">Total {{ $r['harga_total_teks'] ?? 'Rp 0' }} untuk {{ $rab['jumlah_peserta'] }} peserta</div>

                                    {{-- Angka besar di atas berhenti jadi hasil hitungan
                                         begitu ada kesepakatan. Tanpa baris ini, admin yang
                                         mengubah margin lalu melihat harganya tidak bergerak
                                         akan mengira layarnya rusak. --}}
                                    @if ($negoAktif)
                                        <div class="rb-nego-tanda">
                                            <i class="bi bi-hand-thumbs-up"></i>
                                            <span>Harga <strong>disepakati</strong>, bukan dihitung — hitungannya {{ $nego['sebelum']['harga_per_orang_teks'] ?? 'Rp 0' }}.</span>
                                        </div>
                                    @endif

                                    {{-- Pada open trip harga dan modal dihitung dari jumlah
                                         yang BERBEDA; tanpa disebut, angka di atas terbaca
                                         seolah dibagi jumlah peserta yang sama. --}}
                                    @if ($openTrip)
                                        {{-- Kalimatnya dibungkus satu <span>: pembungkusnya
                                             flex, dan tanpa ini tiap potongan teks jadi item
                                             flex sendiri — kata bercetak tebal di tengah
                                             kalimat terlempar ke kolomnya sendiri. --}}
                                        <div class="rb-dasar">
                                            <i class="bi bi-megaphone"></i>
                                            <span>Open trip · harga dihitung atas dasar <strong>{{ $pesertaDasar }} peserta</strong>, modal di bawah ini atas {{ $rab['jumlah_peserta'] }} peserta.</span>
                                        </div>
                                    @endif

                                    {{-- SATU rantai, dalam satuan per orang.

                                         Dulu ada dua: satu dalam total rombongan, satu lagi
                                         per peserta. Keduanya benar dan keduanya mengatakan
                                         hal yang sama dengan angka berbeda — pembacanya
                                         harus memastikan sendiri bahwa keduanya cocok
                                         sebelum percaya salah satunya.

                                         Per orang yang dipertahankan: itu satuan yang
                                         dipakai menawar, dan yang tertulis besar di atas. --}}
                                    <div class="orcha-label-kecil mb-2">Dari mana harganya</div>

                                    <table class="rb-pax">
                                        <tbody>
                                            <tr>
                                                {{-- "Per kepala", bukan "per orang" — dan bedanya ditulis.

                                                     Angka ini memikul bagian biaya tetap: carter bus, guide,
                                                     dan sopir dibagi rata ke pesertanya. Layar Daftarkan
                                                     Rombongan memakai kata "modal per orang" untuk angka yang
                                                     BERBEDA — hanya yang ikut bertambah tiap peserta — dan dua
                                                     angka bernama sama terbaca sebagai salah satunya keliru.
                                                     Ditanyakan 8 Des 2026 atas RAB-2612-3Z9P: Rp 541.250 di
                                                     sini dan Rp 80.000 di sana, dua angka yang keduanya benar. --}}
                                                <td>
                                                    Modal per kepala
                                                    <small>termasuk bagian biaya tetap yang dibagi rata ke pesertanya</small>
                                                </td>
                                                <td>{{ $perOrang['modal_teks'] ?? 'Rp 0' }}</td>
                                            </tr>
                                            <tr class="rb-pax-atur">
                                                <td>
                                                    Untung yang diminta
                                                    <small>{{ $marginDimintaKet }}</small>
                                                </td>
                                                <td>+{{ $perOrang['margin_teks'] ?? 'Rp 0' }}</td>
                                            </tr>
                                            @if ($tambahanBulat > 0)
                                                <tr class="rb-tambahan">
                                                    <td>
                                                        Tambahan dari pembulatan
                                                        <small>harga naik ke kelipatan {{ $pembulatanTeks }}</small>
                                                    </td>
                                                    <td>+{{ $perOrang['pembulatan_teks'] ?? 'Rp 0' }}</td>
                                                </tr>
                                            @endif
                                            {{-- Penjumlahan untungnya ditulis terang-terangan:
                                                 479 + 21 = 500. Tanpa baris ini, "untung Rp 500
                                                 per orang" di kartu bawah berdiri tanpa hubungan
                                                 yang terlihat dengan dua baris + di atasnya —
                                                 dan yang membacanya harus menjumlahkan sendiri
                                                 untuk tahu angkanya nyambung. --}}
                                            <tr class="rb-pax-untung">
                                                <td>
                                                    Untung per orang
                                                    <small>
                                                        {{ $perOrang['margin_teks'] ?? 'Rp 0' }}
                                                        @if (($perOrang['pembulatan'] ?? 0) != 0)
                                                            + {{ $perOrang['pembulatan_teks'] ?? 'Rp 0' }} pembulatan
                                                        @endif
                                                    </small>
                                                </td>
                                                <td>= {{ $perOrang['untung_teks'] ?? 'Rp 0' }}</td>
                                            </tr>
                                            <tr class="rb-pax-jual">
                                                <td>
                                                    {{-- "dibulatkan dari Rp 15.979" DIBUANG: baris
                                                         "Tambahan dari pembulatan +Rp 21" tepat di atasnya
                                                         sudah menyatakan hal yang sama, dan mengulang
                                                         aritmetika yang sama terbalik membuat kolom ini
                                                         terbaca lebih sibuk daripada isinya. --}}
                                                    {{ $negoAktif ? 'Harga hitungan per orang' : 'Harga jual per orang' }}
                                                </td>
                                                <td>{{ $perOrang['harga_teks'] ?? 'Rp 0' }}</td>
                                            </tr>
                                            {{-- Saat ada kesepakatan, rantai di atas menjelaskan
                                                 harga HITUNGAN. Tanpa baris ini ia menjumlah ke
                                                 angka yang bukan harga jualnya. --}}
                                            @if ($negoAktif)
                                                <tr class="rb-pax-jual">
                                                    <td>Harga disepakati per orang</td>
                                                    <td>{{ $r['harga_per_orang_teks'] ?? 'Rp 0' }}</td>
                                                </tr>
                                            @endif
                                        </tbody>
                                    </table>

                                    @if ($bulatMelampauiMargin && ! $negoAktif)
                                        <div class="rb-bulat-dominan">
                                            <i class="bi bi-info-circle"></i>
                                            <span>
                                                Pembulatan menambah lebih banyak daripada untung yang
                                                diminta. Kelipatan {{ $pembulatanTeks }} terlalu kasar
                                                untuk harga sebesar ini — pilih kelipatan lebih kecil
                                                di bawah kalau mau untungnya mengikuti target.
                                            </span>
                                        </div>
                                    @endif

                                                                    </div>
                            </div>

                            <div class="dsb-kartu k-12 rb-kartu">
                                <div class="dsb-kartu-isi">
                                    <div class="orcha-label-kecil mb-2">Hasilnya</div>


                                    {{-- Untung diangkat jadi kartunya sendiri: ia jawaban
                                         dari seluruh layar ini, bukan baris keempat dalam
                                         deretan yang semuanya berbobot sama. --}}
                                    <div class="rb-untung-kartu {{ $untungRugi ? 'is-rugi' : ($untungSehat ? 'is-sehat' : 'is-tipis') }}">
                                        <div class="rb-untung-kepala">
                                            <span>Untung</span>
                                            @isset($r['persen_untung'])
                                                <span class="rb-untung-persen">{{ str_replace('.', ',', $r['persen_untung']) }}%</span>
                                            @endisset
                                        </div>
                                        <strong class="rb-untung-nilai">{{ $r['untung_teks'] ?? 'Rp 0' }}</strong>
                                        {{-- Persennya diukur dari MODAL. Tanpa disebut, ia
                                             bertabrakan dengan "target margin 5% dari harga
                                             jual" di bawahnya: dua angka berbeda untuk
                                             perjalanan yang sama, tanpa ada yang menjelaskan
                                             keduanya mengukur hal yang berlainan. --}}
                                        {{-- Totalnya dulu ada di baris "Untung rombongan"
                                             pada tabel kedua yang kini dibuang; ia pindah ke
                                             sini supaya tidak hilang. --}}
                                        <span class="rb-untung-kaki">
                                            {{ $r['untung_per_orang_teks'] ?? 'Rp 0' }} per orang
                                            × {{ $rab['jumlah_peserta'] }} peserta ·
                                            persennya diukur dari modal
                                        </span>

                                        {{-- Untung sesudah kesepakatan tidak berarti apa-apa
                                             sendirian. Angka ini adalah jawaban dari seluruh
                                             layar, dan begitu harganya ditawar, pertanyaannya
                                             berubah jadi "dibanding berapa?" — jadi
                                             pembandingnya ikut di sini, bukan cuma di tabel
                                             yang harus dicari. --}}
                                        @if ($negoAktif && $nego)
                                            <div class="rb-untung-banding">
                                                <div class="rb-untung-baris">
                                                    <span>Sebelum ditawar</span>
                                                    <span class="rb-untung-dulu">
                                                        {{ $nego['sebelum']['untung_teks'] }}
                                                        @isset($nego['sebelum']['persen_untung'])
                                                            · {{ $this->persenTeks($nego['sebelum']['persen_untung']) }}
                                                        @endisset
                                                    </span>
                                                </div>
                                                <div class="rb-untung-baris">
                                                    <span>Dilepas</span>
                                                    <span class="rb-untung-lepas">
                                                        {{ $this->rupiahTeks(abs((int) $nego['selisih']['untung'])) }}
                                                        @isset($nego['selisih']['bagian_untung_dilepas'])
                                                            ({{ $this->persenTeks($nego['selisih']['bagian_untung_dilepas']) }})
                                                        @endisset
                                                    </span>
                                                </div>
                                                <div class="rb-untung-baris">
                                                    {{-- "Per orang" saja ambigu di kartu untung:
                                                         ia bisa terbaca sebagai untung per orang,
                                                         yang nilainya sudah tertulis di atas. --}}
                                                    <span>Dilepas/orang</span>
                                                    <span class="rb-untung-lepas">
                                                        {{ $this->rupiahTeks(abs((int) $nego['selisih']['untung_per_orang'])) }}
                                                    </span>
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Titik impas.

                                         Sewa bus, honor koordinator, dan dokumentasi dibayar
                                         sama saja entah yang berangkat sepuluh atau lima belas
                                         orang — dan itulah yang membuat rombongan kecil
                                         diam-diam merugi walau harganya terlihat untung di
                                         atas kertas. --}}
                                    <div class="rb-impas {{ $impasTercapai ? 'is-aman' : 'is-waspada' }}">
                                        <span class="dsb-ikon is-kecil" style="--c: {{ $impasTercapai ? '#047857' : '#b45309' }}">
                                            <i class="bi {{ $impasTercapai ? 'bi-check2-circle' : 'bi-exclamation-triangle' }}"></i>
                                        </span>
                                        <div class="rb-impas-teks">
                                            <span class="dsb-label mb-0">Balik modal mulai</span>
                                            @if ($adaImpas)
                                                <strong>{{ $impasPeserta }} peserta</strong>
                                                <span class="dsb-kartu-sub">
                                                    Biaya tetap {{ $r['modal_tetap_teks'] ?? 'Rp 0' }} ·
                                                    tiap kepala menyumbang {{ $r['sumbangan_per_orang_teks'] ?? 'Rp 0' }}
                                                </span>
                                            @else
                                                <strong>Belum bisa dihitung</strong>
                                                <span class="dsb-kartu-sub">
                                                    Harga jualnya belum menutup biaya yang menempel per orang —
                                                    menambah peserta tidak menolong.
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                                                    </div>
                            </div>

                            <div class="dsb-kartu k-12 rb-kartu">
                                <div class="dsb-kartu-isi">
                                    <div class="orcha-label-kecil mb-2">Kalau pelanggan menawar</div>


                                    {{-- PELANGGAN MENAWAR.

                                         Harga jual biasanya diturunkan dari modal + margin.
                                         Saat menawar arahnya terbalik: yang diketahui admin
                                         adalah angkanya, bukan margin berapa persen yang
                                         kebetulan menghasilkan angka itu. Tanpa panel ini
                                         satu-satunya jalan adalah mengutak-atik margin
                                         sampai harganya kebetulan jatuh pas — dan karena
                                         pembulatannya ke atas, angka persis sering memang
                                         tidak bisa dicapai. --}}
                                    <div class="rb-nego {{ $negoAktif ? 'is-hidup' : '' }}">
                                        <button type="button" wire:click="$toggle('bukaNego')" class="rb-nego-kepala">
                                            <span class="dsb-ikon is-kecil" style="--c: {{ $negoAktif ? '#4f46e5' : '#94a3b8' }}">
                                                <i class="bi bi-chat-left-dots"></i>
                                            </span>
                                            <span class="rb-nego-judul">
                                                <strong>Pelanggan menawar</strong>
                                                <span class="dsb-kartu-sub">
                                                    @if ($negoAktif)
                                                        Disepakati {{ $r['harga_per_orang_teks'] ?? 'Rp 0' }} · {{ $negoTurun ? 'turun' : 'naik' }} {{ $negoSelisihTeks }}
                                                    @else
                                                        Ketik harga yang diminta, untungnya dihitung ulang
                                                    @endif
                                                </span>
                                            </span>
                                            <i class="bi bi-chevron-down rb-nego-panah {{ $bukaNego ? 'is-buka' : '' }}"></i>
                                        </button>

                                        @if ($bukaNego)
                                            <div class="rb-nego-isi">
                                                <div class="dsb-medan">
                                                    <label class="dsb-label" for="rb-nego-harga">Harga disepakati per orang</label>
                                                    {{-- Tersimpan saat kursor keluar, sama seperti isian
                                                         rupiah lain di layar ini — angka setengah ketik tidak
                                                         boleh tercatat sebagai harga yang disepakati. Enter
                                                         ditambahkan karena tanpa itu orang harus menebak harus
                                                         mengklik ke mana supaya angkanya berlaku. --}}
                                                    <span class="orcha-rupiah rb-nego-uang">
                                                        <input id="rb-nego-harga" type="text" inputmode="numeric" data-uang class="dsb-isian"
                                                            wire:model.blur="hargaNego" x-on:keydown.enter="$el.blur()"
                                                            placeholder="{{ (int) str_replace(['Rp', '.', ' '], '', $nego['sebelum']['harga_per_orang_teks'] ?? '0') ? number_format((int) str_replace(['Rp', '.', ' '], '', $nego['sebelum']['harga_per_orang_teks']), 0, ',', '.') : '0' }}">
                                                    </span>
                                                    <span class="dsb-kartu-sub">
                                                        Tekan <strong>Enter</strong> atau klik di luar kotak supaya berlaku.
                                                        Kosongkan untuk kembali ke harga hitungan.
                                                    </span>
                                                </div>

                                                <div class="dsb-medan">
                                                    <label class="dsb-label" for="rb-nego-alasan">Alasan</label>
                                                    <input id="rb-nego-alasan" type="text" maxlength="200" class="dsb-isian"
                                                        wire:model.blur="alasanNego" placeholder="mis. pelanggan lama, rombongan ketiga tahun ini">
                                                    <span class="dsb-kartu-sub">Ikut tercetak di PDF internal, tidak di penawaran.</span>
                                                </div>

                                                {{-- Batas aman diberikan sebagai TOMBOL, bukan sekadar
                                                     angka yang harus diketik ulang. Mengetik ulang angka
                                                     yang tertulis di sebelahnya adalah kesempatan salah
                                                     ketik yang tidak perlu ada — dan salah ketiknya
                                                     berupa harga di bawah modal. --}}
                                                <div class="rb-nego-batas">
                                                    <span>
                                                        Di bawah <strong>{{ $nego['batas']['harga_teks'] ?? 'Rp 0' }}</strong> per orang, trip ini rugi.
                                                    </span>
                                                    <button type="button" wire:click="pakaiBatasAman" class="dsb-tombol is-lembut" style="--ikon: #b45309">
                                                        <i class="bi bi-shield-check"></i><span>Pakai batas aman</span>
                                                    </button>
                                                </div>

                                                @if ($negoAktif)
                                                    <button type="button" wire:click="hapusNego" class="dsb-tombol is-lembut rb-nego-lepas" style="--ikon: #64748b">
                                                        <i class="bi bi-arrow-counterclockwise"></i><span>Lepas kesepakatan</span>
                                                    </button>
                                                @endif
                                            </div>
                                        @endif

                                        {{-- PERBANDINGAN, bukan satu kalimat ringkasan.

                                             "Turun Rp 500 per orang" tidak menjawab yang
                                             sebenarnya ditanyakan saat tawaran disetujui:
                                             untungnya tinggal berapa, marginnya masih sehat
                                             atau tidak, dan berapa kepala yang kini
                                             dibutuhkan untuk balik modal. --}}
                                        @if ($negoAktif && $nego)
                                            <div class="rb-banding-bungkus">
                                            <table class="rb-banding">
                                                <thead>
                                                    <tr>
                                                        <th></th>
                                                        <th>Hitungan</th>
                                                        <th>Disepakati</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td>Harga/org</td>
                                                        <td>{{ $nego['sebelum']['harga_per_orang_teks'] }}</td>
                                                        <td class="is-kini">{{ $nego['sesudah']['harga_per_orang_teks'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td>Total</td>
                                                        <td>{{ $nego['sebelum']['harga_total_teks'] }}</td>
                                                        <td class="is-kini">{{ $nego['sesudah']['harga_total_teks'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td>Untung</td>
                                                        <td>{{ $nego['sebelum']['untung_teks'] }}</td>
                                                        <td class="is-kini">{{ $nego['sesudah']['untung_teks'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td>Untung/org</td>
                                                        <td>{{ $nego['sebelum']['untung_per_orang_teks'] }}</td>
                                                        <td class="is-kini">{{ $nego['sesudah']['untung_per_orang_teks'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td>Margin</td>
                                                        <td>{{ $this->persenTeks($nego['sebelum']['persen_untung']) }}</td>
                                                        <td class="is-kini">{{ $this->persenTeks($nego['sesudah']['persen_untung']) }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td>Balik modal</td>
                                                        <td>{{ $this->impasTeks($nego['sebelum']['bep_peserta']) }}</td>
                                                        <td class="is-kini">{{ $this->impasTeks($nego['sesudah']['bep_peserta']) }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>

                                            {{-- Angka yang paling sering mengejutkan: yang
                                                 dipotong adalah selisihnya, bukan harganya,
                                                 jadi potongan kecil bisa melepas separuh
                                                 untung. --}}
                                            @isset($nego['selisih']['bagian_untung_dilepas'])
                                                <div class="rb-banding-kaki">
                                                    Potongan {{ $negoSelisihTeks }}/orang melepas
                                                    <strong>{{ $this->persenTeks($nego['selisih']['bagian_untung_dilepas']) }} dari untung</strong>.
                                                    @if (! $negoRugi)
                                                        Masih {{ $nego['batas']['jarak_teks'] }}/orang di atas batas aman.
                                                    @endif
                                                </div>
                                            @endisset
                                            </div>
                                        @endif

                                        {{-- Kesepakatan di bawah modal TIDAK ditolak: kadang
                                             memang itu keputusannya. Yang wajib adalah
                                             angkanya terlihat. --}}
                                        @if ($negoRugi)
                                            <div class="rb-nego-rugi">
                                                <i class="bi bi-exclamation-octagon"></i>
                                                <span>Harga ini <strong>di bawah modal</strong> — trip ini rugi {{ $r['untung_teks'] ?? 'Rp 0' }}.</span>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Tabel yang menjawab pertanyaan sebenarnya sebelum
                                         memberangkatkan open trip: "dapat sekian orang, kita
                                         untung atau rugi?"

                                         Dihitung ulang di tiap jumlah, bukan dibagi rata —
                                         biaya tetapnya ikut berubah saat kamar atau armada
                                         bertambah, dan tangga itulah yang membuat satu
                                         peserta tambahan kadang justru menambah rugi. --}}
                                    {{-- Riwayat penawaran DI SINI, bukan cuma di daftar
                                         RAB: "versi mana yang dia setujui" ditanyakan
                                         justru sambil menatap angka yang sekarang. --}}
                                    <div class="rb-versi">
                                        @if (! $bukaVersi)
                                            <button type="button" wire:click="bukaRiwayatVersi" wire:loading.attr="disabled" wire:target="bukaRiwayatVersi"
                                                class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                                <i class="bi bi-clock-history" wire:loading.remove wire:target="bukaRiwayatVersi"></i>
                                                <span class="dsb-putar" wire:loading wire:target="bukaRiwayatVersi"></span>
                                                <span>Riwayat penawaran</span>
                                            </button>
                                        @else
                                            @if ($versi === [])
                                                <span class="dsb-kartu-sub">
                                                    Belum pernah dikirim. Angkanya terekam saat statusnya
                                                    diubah jadi &ldquo;Dikirim ke pelanggan&rdquo;.
                                                </span>
                                            @else
                                                <table class="rb-versi-tabel">
                                                    <tbody>
                                                        @foreach ($versi as $v)
                                                            <tr>
                                                                <td>
                                                                    <strong>#{{ $v['urutan'] }}</strong>
                                                                    <small>{{ $v['pada_teks'] ?? $v['pada'] ?? '' }}@if (! empty($v['oleh'])) · {{ $v['oleh'] }}@endif</small>
                                                                </td>
                                                                <td>
                                                                    {{ $v['harga_per_orang_teks'] ?? '' }}/org
                                                                    <small>{{ $v['beda_kini'] ?? '' }}</small>
                                                                    {{-- Memulihkan, bukan cuma melihat. Tanpa ini tim
                                                                         yang menurunkan harga lalu menyesal harus
                                                                         mengetik ulang seluruh angkanya dari
                                                                         tangkapan layar. Versi lama — dicatat
                                                                         sebelum rinciannya ikut disimpan — menyebut
                                                                         sebabnya, bukan menyodorkan tombol yang
                                                                         gagal diam-diam. --}}
                                                                    @if ($v['bisa_dipulihkan'] ?? false)
                                                                        <button type="button" class="rb-versi-pulih pcek-konfirmasi"
                                                                            data-action="pulihkanVersi" data-arg="{{ $v['id'] }}"
                                                                            data-title="Pasang kembali penawaran #{{ $v['urutan'] }}?"
                                                                            data-text="Seluruh rincian biaya yang sekarang diganti dengan rincian versi itu. Jadwal perjalanannya tidak ikut diubah."
                                                                            data-confirm="Ya, pasang kembali" data-icon="question">
                                                                            <i class="bi bi-arrow-counterclockwise"></i> Pulihkan
                                                                        </button>
                                                                    @else
                                                                        <small>rinciannya tidak tersimpan</small>
                                                                    @endif
                                                                </td>

                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            @endif
                                            <button type="button" wire:click="tutupVersi" class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                                <i class="bi bi-x-lg"></i><span>Tutup</span>
                                            </button>
                                        @endif
                                    </div>

                                    @if ($openTrip && $simulasi !== [])
                                </div>
                            </div>

                            <div class="dsb-kartu k-12 rb-kartu">
                                <div class="dsb-kartu-isi">
                                    <div class="orcha-label-kecil mb-2">Kalau yang datang sekian</div>

                                            {{-- Enam belas baris angka adalah RUJUKAN, bukan
                                                 kendali: pertanyaan yang sebenarnya ditanyakan
                                                 cuma satu — "mulai berapa orang kita tidak
                                                 nombok?" — dan itu dijawab satu kalimat di
                                                 bawah ini. Tabelnya dilipat supaya yang
                                                 membacanya memang sedang mencarinya. --}}
                                            <div x-data="{ buka: false }">
                                                <p class="rb-sim-jawab">
                                                    @if ($impasPeserta)
                                                        Mulai <strong>{{ $impasPeserta }} orang</strong> perjalanan ini sudah balik modal.
                                                        Di bawah itu kantor masih nombok.
                                                    @else
                                                        Dengan harga sekarang, berapa pun yang datang kantor masih nombok.
                                                    @endif
                                                </p>
                                                <button type="button" class="rb-sim-buka"
                                                    x-on:click="buka = !buka" :aria-expanded="buka">
                                                    <i class="bi bi-table"></i>
                                                    <span x-text="buka ? 'Sembunyikan rinciannya' : 'Lihat rincian per jumlah orang'"></span>
                                                    <i class="bi bi-chevron-down rb-sim-panah" :class="buka && 'is-buka'"></i>
                                                </button>
                                            <div class="rb-sim-bungkus mt-2" x-show="buka" x-cloak>
                                                <table class="rb-sim">
                                                    <thead>
                                                        <tr>
                                                            <th>Datang</th>
                                                            <th class="text-end">Modal</th>
                                                            <th class="text-end">Untung</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($simulasi as $s)
                                                            <tr class="{{ $amanLaba($s) ? 'is-aman' : '' }} {{ $s['peserta'] === $impasPeserta ? 'is-impas' : '' }}">
                                                                <td class="rb-sim-pax">
                                                                    {{ $s['peserta'] }} org
                                                                    @if ($s['peserta'] === $impasPeserta)<span class="rb-sim-tanda">impas</span>@endif
                                                                </td>
                                                                <td class="rb-sim-modal" title="{{ $s['modal_teks'] }}">{{ $pendek($s['modal']) }}</td>
                                                                <td class="rb-sim-laba {{ $amanLaba($s) ? 'is-untung' : 'is-rugi' }}" title="{{ $s['laba_teks'] }}">{{ $pendek($s['laba']) }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                            </div>
                                    @endif
                                @endif

                                </div>
                            </div>

                            <div class="dsb-kartu k-12 rb-kartu">
                                <div class="dsb-kartu-isi">
                                    <div class="orcha-label-kecil mb-2">Atur untung &amp; pembulatan</div>


                                    {{-- Kotak ini BERHENTI menentukan harga begitu ada
                                         kesepakatan, dan itu tidak terlihat dari mana pun.

                                         Yang terjadi tanpa peringatan ini: tim mengisi 20%,
                                         kartu untung menulis 10%, dan dua angka itu
                                         bertentangan di layar yang sama tanpa ada yang
                                         menjelaskan mana yang benar. Pembacanya bukan orang
                                         yang tahu bahwa harga nego menimpa margin. --}}
                                    @if ($negoAktif && $nego)
                                        <div class="rb-margin-nonaktif">
                                            <i class="bi bi-info-circle"></i>
                                            <span>
                                                Angka di bawah <strong>tidak sedang dipakai</strong>.
                                                Harganya memakai kesepakatan
                                                <strong>{{ $nego['sesudah']['harga_per_orang_teks'] }}</strong>/orang,
                                                jadi margin yang benar-benar didapat
                                                <strong>{{ $this->persenTeks($nego['sesudah']['persen_untung']) }}</strong>,
                                                bukan {{ $marginPersen ? $marginNilai.'%' : 'angka di bawah' }}.
                                                Margin ini tinggal jadi pembanding — kolom
                                                &ldquo;Hitungan&rdquo; di tabel perbandingan.
                                                <button type="button" wire:click="hapusNego" class="rb-margin-lepas">
                                                    Lepas kesepakatan
                                                </button>
                                            </span>
                                        </div>
                                    @endif

                                    <div class="rab-pilih-margin mb-2">
                                        @foreach ($kosakata['margin_jenis'] ?? [] as $kunci => $label)
                                            <label class="{{ $marginJenis === $kunci ? 'aktif' : '' }}">
                                                <input type="radio" value="{{ $kunci }}" wire:model.live="marginJenis">{{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                    {{-- Dua kata yang sama untuk dua hitungan berbeda.
                                         Yang mengetik "20" sambil memikirkan margin dagang
                                         akan mendapat harga lebih rendah daripada yang
                                         dimaksudnya, dan tidak ada satu pun tanda bahwa
                                         yang dihitung bukan yang dimaksud. --}}
                                    @if ($marginPersen)
                                        <div class="rb-beda-persen">
                                            <i class="bi bi-lightbulb"></i>
                                            <span>
                                                <strong>Dari modal</strong> menambah di atas modal —
                                                modal Rp 100.000 + 20% = Rp 120.000.
                                                <strong>Dari harga jual</strong> menyisakan persennya di dalam harga —
                                                Rp 100.000 ÷ 0,8 = Rp 125.000.
                                                Pakai yang kedua bila angka Anda datang dari target margin dagang.
                                            </span>
                                        </div>
                                    @endif

                                    @if ($marginPersen)
                                        <div class="rb-gandeng mb-2">
                                            <input type="text" inputmode="numeric" wire:model.blur="marginNilai" class="dsb-isian" placeholder="20">
                                            <span class="rb-gandeng-teks">%</span>
                                        </div>
                                    @else
                                        <div class="orcha-rupiah mb-2">
                                            <input type="text" inputmode="numeric" data-uang wire:model.blur="marginNilai" class="orcha-uang dsb-isian" placeholder="150.000">
                                        </div>
                                    @endif
                                    @if ($marginBelumTersimpan)
                                        <div class="small text-warning-emphasis mb-2"><i class="bi bi-info-circle"></i> Isi angkanya — jenis margin baru tersimpan setelah angkanya diisi.</div>
                                    @endif
                                    {{-- Label di ATAS kotaknya, bukan di sebelahnya: kolom
                                         ini 300px, dan berdampingan membuat labelnya patah
                                         jadi "Bulatkan ke atas / per". --}}
                                    <div class="rb-bulat-medan">
                                        <label class="dsb-label" for="rb-bulat">Bulatkan harga ke atas, kelipatan</label>
                                        {{-- Daftarnya dari kosakata Orcha, BUKAN ditulis ulang
                                             di sini. Dulu empat nilai di layar melawan enam
                                             di validasi, jadi Rp 100 dan Rp 500 diterima API
                                             tetapi tidak pernah bisa dipilih siapa pun. --}}
                                        <select id="rb-bulat" wire:model.live="pilihanBulat" class="dsb-isian">
                                            @foreach ($pilihanPembulatan as $nilai => $teks)
                                                <option value="{{ $nilai }}" @selected($this->pilihanBulat === (string) $nilai)>{{ $teks }}</option>
                                            @endforeach
                                            {{-- Daftarnya SARAN, bukan pagar. Kelipatan yang
                                                 belum terdaftar — Rp 2.500, Rp 250.000 —
                                                 tidak perlu menunggu config Orcha diubah dan
                                                 dideploy lebih dulu. --}}
                                            <option value="lainnya" @selected($this->pilihanBulat === 'lainnya')>Lainnya…</option>
                                        </select>
                                    </div>
                                    @if ($this->pilihanBulat === 'lainnya')
                                        <div class="rb-bulat-ketik">
                                            <label class="dsb-label" for="rb-bulat-lain">Kelipatan sendiri</label>
                                            <div class="orcha-rupiah rb-uang-sel">
                                                <input id="rb-bulat-lain" type="text" inputmode="numeric" data-uang class="dsb-isian"
                                                    wire:model.blur="pembulatanLain" x-on:keydown.enter="$el.blur()"
                                                    placeholder="2.500">
                                            </div>
                                            <span class="dsb-kartu-sub">
                                                Paling kecil Rp 1, paling besar Rp 1.000.000.
                                                Tekan <strong>Enter</strong> atau klik di luar kotak supaya berlaku.
                                            </span>
                                        </div>
                                    @endif

                                    {{-- Kendali ini sebelumnya berdiri tanpa sepatah
                                         keterangan pun, dan ditanyakan dua kali: yang
                                         dibulatkan HANYA harga per orang, modalnya tidak
                                         ikut, jadi untungnya justru bertambah sedikit. --}}
                                    <div class="dsb-kartu-sub mt-1">
                                        Yang dibulatkan hanya <strong>harga per orang</strong> —
                                        naik ke kelipatan terdekat, supaya tidak jadi angka
                                        seperti Rp 164.400. Modal tidak ikut dibulatkan, jadi
                                        untungnya bertambah sedikit.
                                        @if ($negoAktif)
                                            <strong>Tidak berlaku untuk harga kesepakatan</strong> —
                                            angka yang disepakati dipakai apa adanya.
                                        @endif
                                    </div>
                                </div>
                            </div>

                        {{-- ===================== BUKA UNTUK UMUM ===================== --}}
                        {{-- Hanya open trip. Private trip dipesan atas nama satu
                             rombongan — membukanya ke publik bukan sekadar tidak
                             berguna, melainkan salah. --}}
                        @if ($openTrip)
                            <div class="dsb-kartu k-12 rb-kartu">
                                <div class="dsb-kartu-isi">
                                    <div class="orcha-label-kecil mb-2"><i class="bi bi-globe2"></i> Buka untuk umum?</div>
                                    @if ($paketRab)
                                        <p class="small mb-2">
                                            Paket <strong>{{ $paketRab['nama'] }}</strong>
                                            @if ($paketTayang)
                                                <span class="rb-tayang is-ya">sudah tayang</span> — orang bisa mendaftar lewat halaman publik.
                                            @else
                                                <span class="rb-tayang is-belum">masih draf</span> — belum bisa didaftari siapa pun.
                                            @endif
                                        </p>
                                        <p class="small text-muted mb-2">
                                            Harga, jadwal, destinasi, dan daftar fasilitasnya ikut berubah
                                            sendiri setiap RAB ini disunting. Yang sudah telanjur mendaftar
                                            tidak terpengaruh — harganya dibekukan saat mereka mendaftar.
                                        </p>
                                        <a href="{{ route('admin.orcha.paket.ubah', $paketRab['id']) }}" class="dsb-tombol is-lembut w-100 justify-content-center" style="--ikon: #0369a1" wire:navigate>
                                            <i class="bi bi-box-arrow-up-right"></i> {{ $paketTayang ? 'Buka paketnya' : 'Lengkapi lalu terbitkan' }}
                                        </a>
                                    @elseif ($tanpaBiaya || $itinerary === [])
                                        <p class="small text-muted mb-0">
                                            Tersedia setelah RAB berisi biaya dan jadwalnya terisi — halaman
                                            paket menampilkan itinerary hari per hari.
                                        </p>
                                    @else
                                        <p class="small text-muted mb-2">
                                            Nama, durasi, tanggal, harga jual, modal, destinasi, daftar fasilitas,
                                            dan seluruh jadwalnya disalin dari RAB ini — tidak ada yang diketik ulang.
                                        </p>
                                        <button type="button" class="dsb-tombol is-lembut w-100 justify-content-center pcek-konfirmasi" style="--ikon: #0369a1"
                                            data-action="jadikanPaket"
                                            data-title="Buat paket wisata dari RAB ini?"
                                            data-text="Paketnya dibuat sebagai DRAF — belum bisa didaftari siapa pun. Anda lengkapi dulu foto, kuota, dan titik jemputnya, baru terbitkan."
                                            data-confirm="Ya, buat paketnya" data-icon="question">
                                            <i class="bi bi-globe2"></i> Jadikan Paket Wisata
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endif

                        {{-- ===================== JADIKAN PENDAFTARAN ===================== --}}
                        <div class="dsb-kartu k-12 rb-kartu">
                            <div class="dsb-kartu-isi">
                                <div class="orcha-label-kecil mb-2"><i class="bi bi-clipboard-check"></i> Pelanggan setuju?</div>
                                @if ($sudahPendaftaran)
                                    <p class="small mb-2">Sudah dijadikan pendaftaran <span class="orcha-kode">{{ $rab['kode_pendaftaran'] }}</span>.</p>
                                    @if ($rab['pendaftaran_id'])
                                        <a href="{{ route('admin.orcha.pendaftaran.detail', $rab['pendaftaran_id']) }}" class="dsb-tombol is-lembut" style="--ikon: #64748b" wire:navigate>
                                            <i class="bi bi-box-arrow-up-right"></i> Buka pendaftaran
                                        </a>
                                    @endif
                                @elseif ($bolehJadiPendaftaran)
                                    <p class="small text-muted mb-2">
                                        Harga jual, modal per orang, dan biaya tetapnya terisi sendiri dari RAB ini — laporan keuntungan akan sama persis.
                                    </p>
                                    <select wire:model="paketId" class="dsb-isian mb-2 @error('paketId') is-galat @enderror">
                                        <option value="" @selected((string) $this->paketId === '')>Pilih paket induk…</option>
                                        @foreach ($katalog['paket'] ?? [] as $p)
                                            <option value="{{ $p['id'] }}" @selected((string) $this->paketId === (string) $p['id'])>{{ $p['nama'] }}</option>
                                        @endforeach
                                    </select>
                                    @error('paketId')<div class="dsb-galat mb-2">{{ $message }}</div>@enderror

                                    {{-- Tidak pernah tercentang sendiri. Yang menekan
                                         tombol ini biasanya sedang mengejar tenggat, dan
                                         centang yang sudah disingkirkan untuknya bukan
                                         persetujuan. --}}
                                    @if ($dibawahImpas)
                                        <label class="rb-sadar">
                                            {{-- form-check-input: tanpanya yang tergambar
                                                 kontrol bawaan peramban — lebih kecil,
                                                 bersudut tajam, dan tidak ikut berwarna saat
                                                 dicentang. Pada pengakuan "saya menerima
                                                 ruginya", ceklis yang terbaca seperti cacat
                                                 adalah ceklis yang tidak dipercaya. --}}
                                            <input type="checkbox" class="form-check-input" wire:model.live="abaikanImpas">
                                            <span>
                                                Peserta baru {{ $rab['jumlah_peserta'] }} orang, balik modal mulai
                                                {{ $impasPeserta }} orang. Saya tetap memberangkatkan dan menerima ruginya.
                                            </span>
                                        </label>
                                    @endif
                                    <button type="button" class="dsb-tombol is-lembut w-100 justify-content-center pcek-konfirmasi" style="--ikon: #047857"
                                        data-action="jadikanPendaftaran"
                                        data-title="Jadikan pendaftaran?"
                                        data-text="RAB ditandai disetujui dan pendaftaran baru dibuat dengan harga {{ $r['harga_per_orang_teks'] ?? '' }} per orang."
                                        data-confirm="Ya, buat pendaftaran" data-icon="question">
                                        <i class="bi bi-check2-circle"></i> Jadikan Pendaftaran
                                    </button>
                                @else
                                    <p class="small text-muted mb-0">Tersedia setelah RAB berisi biaya dan tidak berstatus batal.</p>
                                @endif
                            </div>
                        </div>

                    </div>
                </div>
            </div>
            </section>
        @endif
    </div>

    {{--
        Pengintip versi: komponen TERPISAH, supaya pengintipan tiap 10 detik
        tidak membawa seluruh keadaan layar ini naik-turun. Alasan panjangnya
        ada di OrchaRabPenanda.

        :versi diambil dari data RAB. Orcha yang belum dideploy tidak
        mengirimkannya, nilainya jadi 0, dan pengintipnya diam sama sekali.
    --}}
    @if ($ada)
        <livewire:pages.admin.orcha.rab.orcha-rab-penanda
            :rab-id="$rabId"
            :versi="(int) ($rab['versi'] ?? 0)"
            :key="'penanda-rab-'.$rabId" />
    @endif

    {{--
        ============ JENDELA: BIAYA LAIN-LAIN ============

        Dulu borang ini terbuka SEBARIS di bawah tabel biaya. Tabelnya sendiri
        sudah panjang — satu RAB wajar berisi dua puluh baris lebih — jadi
        menekan "Biaya lain-lain" di bilah paling ATAS kartu memunculkan enam
        kotak isian di luar layar, di bawah segalanya. Yang terlihat: tombol
        ditekan, tidak terjadi apa-apa.

        Di jendela, borangnya datang ke mata, bukan sebaliknya. Dan karena
        menambah biaya adalah satu perbuatan yang punya awal dan akhir —
        diketik, lalu ditambahkan atau dibatalkan — jendela memang bentuk yang
        tepat untuknya.

        Ditaruh di akar komponen, bukan di dalam .dsb-kartu: kartunya
        ber-overflow hidden, dan jendela yang lahir di dalamnya ikut terpotong
        begitu ada leluhur yang membuat blok penampung.
    --}}
    @if ($bukaManual)
        <div class="ts-modal-back" wire:click="tutupJendelaManual"></div>
        <div class="ts-modal">
            <form class="ts-modal-card dsb is-datar" role="dialog" aria-modal="true"
                aria-label="Tambah biaya lain-lain"
                wire:submit="tambahManual"
                x-on:keydown.escape.window="$wire.tutupJendelaManual()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-pencil"></i></span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">Biaya lain-lain</h5>
                        <span class="dsb-kartu-sub">
                            Untuk biaya yang belum ada di Master Harga — sewa perahu dadakan,
                            dokumentasi drone, pemandu lokal.
                        </span>
                    </span>
                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupJendelaManual" title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi rb-jmanual">
                    <div class="dsb-medan">
                        <label class="dsb-label" for="rb-jm-nama">
                            Nama biaya <span class="dsb-wajib">*</span>
                        </label>
                        <input id="rb-jm-nama" type="text" maxlength="150" wire:model="manual.nama"
                            class="dsb-isian @error('manual.nama') is-galat @enderror"
                            placeholder="Dokumentasi drone">
                        @error('manual.nama')<span class="dsb-galat">{{ $message }}</span>@enderror
                    </div>

                    <div class="rb-jmanual-rak">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rb-jm-kategori">Masuk kelompok</label>
                            <select id="rb-jm-kategori" wire:model="manual.kategori" class="dsb-isian">
                                @foreach ($kosakata['kategori'] ?? [] as $kunci => $label)
                                    <option value="{{ $kunci }}" @selected((string) ($this->manual['kategori'] ?? '') === (string) $kunci)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rb-jm-satuan">Dihitung per</label>
                            <select id="rb-jm-satuan" wire:model.live="manual.satuan" class="dsb-isian">
                                @foreach ($kosakata['satuan'] ?? [] as $kunci => $label)
                                    <option value="{{ $kunci }}" @selected((string) ($this->manual['satuan'] ?? '') === (string) $kunci)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="rb-jmanual-rak">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rb-jm-harga">
                                Harga satuan <span class="dsb-wajib">*</span>
                            </label>
                            <span class="orcha-rupiah">
                                <input id="rb-jm-harga" type="text" inputmode="numeric" data-uang
                                    wire:model.blur="manual.harga_satuan"
                                    class="dsb-isian @error('manual.harga_satuan') is-galat @enderror"
                                    placeholder="0">
                            </span>
                            @error('manual.harga_satuan')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>
                        {{-- Bintangnya IKUT satuan: kapasitas cuma wajib pada
                             satuan yang memang punya daya tampung (unit, kamar).
                             Bintang yang selalu menyala di kotak yang separuh
                             waktu mati mengajari orang mengabaikannya. --}}
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rb-jm-kapasitas">
                                Kapasitas @if ($manualBerkapasitas)<span class="dsb-wajib">*</span>@endif
                            </label>
                            <input id="rb-jm-kapasitas" type="number" min="1" wire:model="manual.kapasitas"
                                class="dsb-isian @error('manual.kapasitas') is-galat @enderror"
                                placeholder="{{ $manualBerkapasitas ? 'Isi daya tampung per unit' : 'Tidak dipakai satuan ini' }}"
                                @disabled(! $manualBerkapasitas)>
                            @error('manual.kapasitas')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    {{-- Justru di biaya manual vendor dadakan muncul: sewa
                         perahu, jip, pemandu lokal. Tanpa kotak ini biaya
                         manual tidak pernah bisa punya kontak.

                         Pemilihnya yang SAMA dengan Master Harga, bukan kotak
                         pilih polos. Dua sebab, dan keduanya justru paling
                         menggigit di sini:

                         1. Vendor sering diingat lewat NOMORNYA, bukan
                            namanya. Kotak pilih polos cuma bisa dilompati
                            dengan mengetik huruf pertama nama.
                         2. Biaya dadakan hampir selalu dari vendor yang belum
                            terdaftar. Tanpa "Tambah vendor baru" di dalam
                            jendela pilihnya, satu-satunya jalan adalah
                            meninggalkan RAB ini — dan seluruh isian jendela
                            yang sedang diketik hilang bersamanya. --}}
                    <div class="dsb-medan">
                        <label class="dsb-label" for="rb-jm-vendor">
                            Vendor
                            <span class="dsb-label-ket">boleh dikosongkan</span>
                        </label>
                        {{-- wire:key memuat jumlah vendornya: sesudah satu vendor
                             baru dibuat, tombolnya harus tergambar ulang dengan
                             daftar yang baru — kalau tidak, vendor yang barusan
                             ditambahkan tidak ada di jendela pilihnya sendiri. --}}
                        <div class="op-pilih" wire:key="rb-jm-ven-{{ $vendorTerpilih }}-{{ $daftarVendor->count() }}">
                            <button type="button" id="rb-jm-vendor"
                                onclick="pilihPopup(this)"
                                class="op-pilih-tombol @if (! $vendorKiniManual) is-kosong @endif"
                                data-ke="manual.vendor_id"
                                data-terpilih="{{ $vendorTerpilih }}"
                                data-judul="Pilih Vendor"
                                data-cari="Cari nama atau nomor vendor…"
                                data-kosong="Belum ditentukan"
                                data-tambah-aksi="tambahVendorManual"
                                data-tambah-label="Tambah vendor baru"
                                data-tambah-medan="Nama vendor"
                                {{-- Vendor punya nomor; destinasi tidak. --}}
                                data-pakai-kontak="1"
                                data-daftar="{{ $barisVendorManual->toJson(JSON_UNESCAPED_UNICODE) }}">
                                <i class="bi bi-shop"></i>
                                <span class="op-pilih-nilai">{{ $vendorKiniManual['nama'] ?? 'Belum ditentukan' }}</span>
                                <i class="bi bi-chevron-down"></i>
                            </button>
                        </div>
                        @if ($vendorKiniManual && ! empty($vendorKiniManual['kontak']))
                            <span class="rb-jm-kontak">
                                <i class="bi bi-telephone"></i>{{ $vendorKiniManual['kontak'] }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="dsb-jendela-kaki rb-jmanual-kaki">
                    <span class="dsb-jendela-kaki-ket">
                        <i class="bi bi-info-circle"></i>
                        {{-- Pendek, supaya muat satu baris di sebelah tombolnya.
                             Bahwa barisnya masuk ke tabel biaya sudah terlihat
                             sendiri begitu jendelanya tertutup; yang TIDAK
                             terlihat adalah bahwa ia ikut menaikkan modal. --}}
                        <span>Ikut dihitung ke modal trip.</span>
                    </span>
                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupJendelaManual"
                            class="dsb-tombol is-lembut">Batal</button>
                        {{-- type=submit, bukan wire:click: Enter di kotak nama
                             adalah cara paling wajar menutup borang sependek
                             ini, dan tombol yang cuma ber-wire:click tidak
                             pernah terpanggil olehnya. --}}
                        {{-- Tandanya ada DI TOMBOL, bukan di bilah "Sedang
                             menyimpan ke Orcha" di puncak halaman: bilah itu
                             berdiri di belakang tirai jendela dan tidak pernah
                             terlihat selama jendelanya terbuka.

                             Tulisannya dibungkus <span> sendiri, bukan
                             dibiarkan jadi teks telanjang: anak teks di dalam
                             flex jadi anak semu, ikut kena gap, dan baris
                             barunya di sumber ikut terbaca jadi satu spasi —
                             jarak ikon ke tulisan jadi hampir dua kali lipat
                             dari tombol lain. --}}
                        <button type="submit" wire:loading.attr="disabled" wire:target="tambahManual"
                            class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="tambahManual"><i class="bi bi-plus-lg"></i></span>
                            <span class="dsb-putar is-kecil" wire:loading wire:target="tambahManual"></span>
                            <span>Tambahkan</span>
                        </button>
                    </span>
                </div>
            </form>
        </div>
    @endif

    @include('livewire.pages.admin.orcha.partials.seret-urut')
    @include('livewire.pages.admin.orcha.partials.skrip')

    {{--
        Siapa yang memutuskan memuat ulang sendiri.

        Penanda cuma mengabarkan bahwa orang lain mengubah RAB ini. Yang tahu
        kursornya sedang di mana hanya peramban: memuat ulang saat admin
        sedang di tengah mengetik harga akan mengganti angka yang sedang ia
        tulis — persis kerugian yang fitur ini mau cegah.

        Jadi: tidak ada yang sedang diketik -> muat ulang seketika, admin tidak
        perlu melakukan apa-apa. Sedang mengetik -> diamkan, bilah "Diubah oleh
        X - Muat ulang" sudah berdiri dan admin yang memilih kapan.
    --}}
    <script>
        /* Dipasang LANGSUNG kalau Livewire sudah hidup, dan hanya menunggu
           `livewire:initialized` kalau belum.

           Sama seperti penangan di partials/skrip: peristiwa itu dikirim
           SEKALI seumur halaman. Admin yang masuk lewat bilah samping
           (wire:navigate) menjalankan ulang skrip ini di body yang baru, lalu
           mendaftar menunggu peristiwa yang sudah lewat dan tidak akan datang
           lagi. Akibatnya muat ulang otomatis mati justru pada jalur masuk
           yang paling biasa, sementara F5 memperbaikinya sendiri — jadi
           pengujian manual selalu melihatnya bekerja. */
        (() => {
            const pasang = () => {
                if (window.__rabPenandaBound) return;
                window.__rabPenandaBound = true;

                const sedangMengetik = () => {
                    const f = document.activeElement;

                    if (! f || f === document.body) {
                        return false;
                    }

                    /* contentEditable ikut dihitung: catatan per baris dan
                       per kegiatan memakainya, dan isinya yang paling panjang
                       ditulis — paling mahal kalau hilang di tengah. */
                    return f.isContentEditable
                        || ['INPUT', 'TEXTAREA', 'SELECT'].includes(f.tagName);
                };

                Livewire.on('rab-diubah-orang-lain', () => {
                    if (sedangMengetik()) {
                        return;
                    }

                    Livewire.dispatch('rab-muat-ulang');
                });
            };

            if (window.Livewire) {
                pasang();
            } else {
                document.addEventListener('livewire:initialized', pasang);
            }
        })();
    </script>
</div>
