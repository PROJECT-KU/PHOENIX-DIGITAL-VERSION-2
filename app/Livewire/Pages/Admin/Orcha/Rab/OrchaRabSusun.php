<?php

namespace App\Livewire\Pages\Admin\Orcha\Rab;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\IsianRupiah;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Penyusun RAB: itinerary di kiri, angka di kanan, keduanya bergerak bersama.
 *
 * Setiap klik langsung tersimpan ke Orcha dan layar digambar ulang dari
 * jawabannya — bukan dari hitungan di sini. Hitungan RAB hanya ada di satu
 * tempat (HitungRab di Orcha); menghitung ulang di lemon berarti suatu hari
 * layar dan PDF menyebut harga yang berbeda.
 */
class OrchaRabSusun extends Component
{
    use IsianRupiah;
    use MemanggilOrcha;

    public int $rabId;

    /**
     * Bentuk RAB terakhir dari Orcha — satu-satunya sumber angka di layar.
     *
     * Bukan $rab: nama itu milik parameter rute, dan Livewire mengisi
     * properti bernama sama dengan angka id-nya.
     */
    public array $dataRab = [];

    /** Destinasi, master harga, dan paket untuk provinsi RAB ini. */
    public array $katalog = [];

    /** Salinan itinerary yang bisa disunting; disimpan utuh tiap berubah. */
    public array $itinerary = [];

    public int $hariAktif = 1;

    public string $cariDestinasi = '';

    /**
     * Hasil pencarian tempat dari Orcha — katalog destinasi DAN master harga,
     * lintas provinsi.
     *
     * Kotak ini dulu hanya menyaring katalog milik provinsi RAB, dan itu dua
     * pembatasan sekaligus. "Baluran" punya tiket di master harga tetapi
     * belum pernah masuk katalog, jadi mencarinya memulangkan "tidak ada
     * destinasi bernama baluran" — admin lalu mengetiknya sebagai kegiatan
     * bebas, dan tiketnya tidak pernah ikut tertarik. Perjalanan lintas
     * provinsi pun tidak bisa disusun, padahal RAB cuma punya satu kolom
     * provinsi sementara Jogja-Bromo melewati dua.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $hasilCari = [];

    /**
     * Yang cocok di master harga tetapi BUKAN tempat: armada, hotel, pemandu.
     *
     * Mengetik "hiace" wajar dilakukan. Menjadikannya kegiatan di itinerary
     * adalah kesalahan yang terlihat benar, jadi ia ditampilkan terpisah
     * dengan tombol yang menambahkannya ke rincian biaya.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $bukanTempat = [];

    /** Pencariannya sedang menunggu jawaban Orcha. */
    public bool $sedangCari = false;

    public function updatedCariDestinasi(): void
    {
        $kata = trim($this->cariDestinasi);

        /*
         | Satu huruf tidak ditembakkan ke peladen: ia mencocokkan hampir
         | segalanya, dan daftar sepanjang itu bukan hasil pencarian.
         | Di bawah dua huruf, penyaringan katalog provinsi di layar sudah
         | cukup dan langsung terasa.
         */
        if (mb_strlen($kata) < 2) {
            $this->hasilCari = [];
            $this->bukanTempat = [];
            $this->sedangCari = false;

            return;
        }

        try {
            $balasan = $this->orcha()->ambil('/rab/cari-tempat', ['q' => $kata]);

            $this->hasilCari = $balasan['data'] ?? [];
            $this->bukanTempat = $balasan['bukan_tempat'] ?? [];
        } catch (OrchaTidakTerjangkau) {
            /*
             | Orcha tak terjangkau TIDAK mengosongkan layar.
             |
             | Katalog provinsi sudah ada di tangan; menyaringnya sendiri
             | tetap menolong, dan pesan galat di tengah kotak cari hanya
             | menghentikan pekerjaan yang sebenarnya masih bisa jalan.
             */
            $this->hasilCari = [];
            $this->bukanTempat = [];
        }

        $this->sedangCari = false;
    }

    /** Menambahkan biaya dari hasil pencarian yang bukan tempat. */
    /**
     * Memakai hasil cari yang BUKAN tempat.
     *
     * Sebagian di antaranya biaya SEKALIGUS kejadian berwaktu: "Makan di
     * Restoku Chen-Chen" menempati jam di hari itu, dan admin yang
     * mengkliknya memang berharap jadwalnya ikut terisi — sebelum ini ia
     * cuma masuk rincian biaya, dan jadwalnya tetap kosong tanpa penjelasan.
     *
     * Yang menentukan Orcha lewat `bisa_jadi_kegiatan`, bukan daftar kategori
     * yang disalin ke sini: dua tebakan untuk hal yang sama suatu hari akan
     * berselisih.
     */
    public function pakaiBiayaDariCari(int $id): void
    {
        $bt = collect($this->bukanTempat)->firstWhere('id', $id);

        $this->pakaiBiaya($id, (bool) ($bt['bisa_jadi_kegiatan'] ?? false), (string) ($bt['nama'] ?? ''));
    }

    /**
     * Menarik satu biaya yang dipilih dari jendela pencarian.
     *
     * Jendelanya memuat SELURUH master harga lintas provinsi, bukan cuma yang
     * sempat dijawab pencarian peladen — jadi penggolong "sekaligus kegiatan"
     * dibaca dari daftar itu, bukan dari $bukanTempat yang hanya terisi saat
     * kotak cari lama dipakai.
     */
    public function pakaiBiayaPemilih(int $id): void
    {
        $m = collect($this->katalog['master_cari'] ?? [])->firstWhere('id', $id);

        /*
         | Destinasi yang tercakup harga ini — bisa lebih dari satu, karena
         | tiket terusan memang satu harga untuk beberapa tempat.
         |
         | Dipakai menggantikan nama baris harganya: yang pantas tertulis di
         | jadwal adalah "Kawah Ijen", bukan "Tiket Masuk Kawah Ijen |
         | Banyuwangi". Nama baris harga ditulis untuk dibaca di rincian
         | biaya, dan di jadwal ia terbaca seperti kuitansi yang nyasar.
         */
        $destinasi = collect([$m['destinasi'] ?? null])
            ->merge($m['destinasi_lain'] ?? [])
            ->map(fn ($d) => trim((string) $d))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $this->pakaiBiaya(
            $id,
            (bool) ($m['bisa_jadi_kegiatan'] ?? false),
            (string) ($m['nama'] ?? ''),
            $destinasi,
            (string) ($m['kategori'] ?? ''),
        );
    }

    /**
     * Dipakai dua jalur di atas; bentuknya satu supaya keduanya tidak berbeda.
     *
     * @param  array<int, string>  $destinasi  tempat yang tercakup harga ini
     */
    private function pakaiBiaya(
        int $id,
        bool $jugaKegiatan,
        string $nama,
        array $destinasi = [],
        string $kategori = '',
    ): void {
        /*
         | Yang BELUM ada di jadwal saja.
         |
         | Menarik tiket terusan dua kali — atau menarik tiket untuk tempat
         | yang sudah dimasukkan lewat chip destinasi — tidak boleh membuat
         | tempatnya berdiri dua kali di hari yang sama. Biayanya sendiri
         | memang boleh ditarik lagi; yang tidak boleh ganda adalah
         | perhentiannya.
         */
        $baru = array_values(array_filter(
            $destinasi,
            fn (string $d) => ! $this->adaDiItinerary($d),
        ));

        /*
         | Tiket yang tempatnya belum dicatat DIKATAKAN, bukan didiamkan.
         |
         | Tanpa nama destinasi di master harga, yang masuk jadwal adalah nama
         | baris harganya — "Tiket Masuk Mikutopia" — bertanda kegiatan biasa,
         | bukan destinasi. Hasilnya benar-benar membingungkan: admin melihat
         | kuitansi di jadwalnya dan bertanya kenapa jenisnya bukan destinasi,
         | sementara layar tidak pernah menyebut sebabnya.
         |
         | Disebutkan berikut jalan keluarnya, karena memperbaikinya cuma
         | mengisi satu kolom di Master Harga — dan sesudah itu tempatnya ikut
         | muncul sebagai chip bertiket di sini.
         */
        $tiketTanpaTempat = $destinasi === [] && $kategori === 'tiket';

        $pesan = match (true) {
            $baru !== [] => 'Masuk rincian biaya, dan '.(count($baru) > 1 ? count($baru).' tempatnya' : 'tempatnya')
                .' ikut ditambahkan ke jadwal hari '.$this->hariAktif.'.',
            $tiketTanpaTempat => 'Masuk rincian biaya dan jadwal hari '.$this->hariAktif
                .' — tetapi tempatnya belum dicatat di Master Harga, jadi ia masuk sebagai kegiatan biasa.'
                .' Isi kolom Destinasi pada harga ini supaya ia jadi destinasi.',
            $jugaKegiatan => 'Masuk rincian biaya, dan ikut ditambahkan ke jadwal hari '.$this->hariAktif.'.',
            default => 'Biaya ditambahkan.',
        };

        if (! $this->kirimKe('kirim', "/rab/{$this->rabId}/biaya", ['master_harga_id' => $id], $pesan)) {
            return;
        }

        /*
         | Punya destinasi = masuk jadwal sebagai TEMPAT, bukan kegiatan
         | bernama. Bedanya bukan kosmetik: kegiatan ber-jenis 'destinasi'
         | membawa nama tempatnya di kolom destinasi, dan dari situlah layar
         | tahu tiketnya sudah terhitung.
         */
        if ($baru !== []) {
            /*
             | SEKALI simpan untuk semuanya, bukan sekali per tempat.
             |
             | Tiket terusan membawa beberapa tempat sekaligus; menyimpannya
             | satu per satu berarti tiga bolak-balik ke peladen untuk satu
             | tekanan tombol, dan tiap jawaban menggambar ulang jadwal di
             | tengah jalan — tempat kedua disisipkan ke daftar yang baru saja
             | ditimpa jawaban penyimpanan pertama.
             */
            foreach ($baru as $satu) {
                $this->taruhDestinasi($satu);
            }

            $this->simpanItinerary();

            return;
        }

        // Tempatnya sudah ada di jadwal: biayanya saja yang ditambahkan, dan
        // tidak ada kegiatan baru yang perlu dibuat.
        if ($destinasi !== []) {
            return;
        }

        if ($jugaKegiatan && trim($nama) !== '') {
            $this->tambahKegiatanBernama(trim($nama));
        }
    }

    /** Tempat ini sudah berdiri di jadwal, hari mana pun? */
    private function adaDiItinerary(string $nama): bool
    {
        $cari = mb_strtolower(trim($nama));

        return collect($this->itinerary)->contains(
            fn ($k) => mb_strtolower(trim((string) ($k['destinasi'] ?? ''))) === $cari
                || mb_strtolower(trim((string) ($k['nama'] ?? ''))) === $cari,
        );
    }

    /**
     * Menambahkan nama yang diketik di jendela sebagai kegiatan biasa.
     *
     * Jalan keluar saat yang dicari memang belum ada di mana pun. Tiketnya
     * tidak ikut tertarik — itu disebutkan di jendelanya, bukan dibiarkan
     * jadi kejutan saat rincian biayanya ternyata kosong.
     */
    public function tambahKegiatanDariPemilih(string $nama): void
    {
        $nama = trim(preg_replace('/\s+/', ' ', $nama));

        if ($nama === '') {
            return;
        }

        $this->tambahKegiatanBernama($nama);
    }

    public string $kegiatanBaru = '';

    public string $marginJenis = 'persen';

    public string $marginNilai = '';

    public int $pembulatan = 1000;

    /** Harga & jumlah per baris biaya, dikunci id barisnya. */
    public array $hargaBaris = [];

    public array $jumlahBaris = [];

    /**
     * Jumlah kamar/unit per baris, bila admin menentukannya sendiri.

     *

     * Kosong berarti sistem menurunkannya dari jumlah peserta seperti

     * biasa. Diisi hanya saat rombongannya memakai campuran — dua kamar

     * Family dan tiga Standard di hotel yang sama.

     *

     * @var array<int, string>
     */
    public array $unitBaris = [];

    /**
     * Berapa malam/hari tiap baris dipakai, bila admin menentukannya sendiri.
     *
     * Kosong berarti sepanjang perjalanan — perilaku lama. Diisi saat
     * rombongannya PINDAH menginap: Homestay semalam lalu Sans Hotel dua
     * malam. Tanpa ini keduanya tertagih tiga malam, dan tidak ada satu pun
     * angka yang terlihat salah.
     *
     * @var array<int, string>
     */
    public array $malamBaris = [];

    /**
     * Satuan tiap baris — "dihitung per apa".
     *
     * Dulu hanya bisa ditentukan sekali, saat barisnya dibuat. Begitu salah,
     * satu-satunya jalan adalah menghapus barisnya lalu mengetik ulang
     * seluruh isinya: nama, vendor, harga hasil negosiasi, catatan, hari
     * pemakaiannya. Yang terjadi berikutnya bukan admin mengetik ulang,
     * melainkan barisnya dibiarkan salah dan jumlahnya "dibetulkan" dengan
     * angka karangan.
     *
     * @var array<int, string>
     */
    public array $satuanBaris = [];

    /**
     * Berapa orang muat dalam satu kamar/unit.
     *
     * Hanya berarti untuk satuan berkapasitas. Ikut bisa disunting karena
     * tanpa itu admin terkunci: memilih "per kamar per malam" ditolak sebab
     * kapasitasnya belum ada, sementara kotak kapasitasnya sendiri dulu
     * hanya muncul untuk baris yang SUDAH bersatuan kamar.
     *
     * @var array<int, string>
     */
    public array $kapasitasBaris = [];

    /**
     * Baris yang satuannya sudah dipilih tetapi belum bisa disimpan.
     *
     * Isinya kalimat yang memberi tahu apa yang kurang. Disimpan per baris,
     * bukan sebagai toast sekali lewat: yang membacanya sedang menatap
     * barisnya, dan toast yang hilang tiga detik kemudian membuat layar
     * tampak diam saja.
     *
     * @var array<int, string>
     */
    public array $satuanTertahan = [];

    public string $pilihMaster = '';

    public bool $bukaManual = false;

    public array $manual = [];

    /*
     | Tiket yang baru dihapus sementara tempatnya MASIH ada di itinerary.
     |
     | Tanpa tanda, ia akan tertarik lagi pada "Tarik ulang" berikutnya —
     | penghapusan yang hidup lagi tanpa ada yang menyadarinya.
     */
    public string $tiketTertinggal = '';

    /*
     | Kegiatan yang baru saja dihapus, disimpan untuk dikembalikan.
     |
     | Satu kegiatan bisa berisi jam, keterangan, dan destinasi yang
     | diketik tangan. Dialog konfirmasi menahan kesalahan yang disadari;
     | yang tidak disadari — klik meleset di baris sebelahnya — hanya bisa
     | ditolong oleh urungkan.
     */
    public array $kegiatanTerhapus = [];

    /** Semua hari ditampilkan sekaligus, bukan satu tab per hari. */
    public bool $semuaHari = false;

    /** Destinasi di itinerary yang belum punya harga tiket di master. */
    public array $tanpaTiket = [];

    public string $paketId = '';

    /**
     * Persetujuan sadar untuk tetap berangkat di bawah titik impas.
     *
     * Tidak pernah menyala sendiri: yang menekan "Jadikan Pendaftaran"
     * biasanya sedang mengejar tenggat, dan centang yang sudah tercentang
     * lebih dulu bukan persetujuan — ia sekadar penghalang yang sudah
     * disingkirkan untuknya.
     */
    public bool $abaikanImpas = false;

    /*
    |---------------------------------------------------------------------
    | Negosiasi
    |---------------------------------------------------------------------
    |
    | Harga jual biasanya DITURUNKAN dari modal + margin. Saat pelanggan
    | menawar, yang diketahui admin justru angkanya — bukan margin berapa
    | persen yang kebetulan menghasilkan angka itu. Panel ini membalik
    | arahnya, dan hitungan untungnya ikut dibalik oleh Orcha.
    */
    public bool $bukaNego = false;

    public string $hargaNego = '';

    public string $alasanNego = '';

    /** Catatan per baris: kenapa harganya berbeda dari master. */
    public array $catatanBaris = [];

    public function mount(int $rab): void
    {
        $this->rabId = $rab;
        $this->kosongkanManual();

        try {
            $this->terapkan($this->orcha()->ambil("/rab/{$rab}")['data'] ?? []);
            $this->katalog = $this->orcha()->ambil('/rab/katalog', ['provinsi' => $this->dataRab['provinsi'] ?? ''])['data'] ?? [];
            // Daftar sarannya baru ada SESUDAH katalog ditarik; penyelarasan
            // di terapkan() tadi berjalan tanpanya dan harus diulang.
            $this->selaraskanPembulatan();
        } catch (OrchaTidakTerjangkau $e) {
            $this->galat = $e->getMessage();
        }
    }

    /** Menyalin jawaban Orcha ke seluruh isian layar. */
    private function terapkan(array $data): void
    {
        if ($data === []) {
            return;
        }

        $this->dataRab = $data;
        $this->itinerary = collect($data['itinerary'] ?? [])->map(fn ($k) => [
            'hari_ke' => (int) $k['hari_ke'],
            'jam' => (string) ($k['jam'] ?? ''),
            'jam_selesai' => (string) ($k['jam_selesai'] ?? ''),
            // Lamanya datang dari Orcha, tidak dihitung lagi di sini:
            // hitungan yang diulang di dua tempat akan berbeda suatu hari.
            'durasi_teks' => (string) ($k['durasi_teks'] ?? ''),
            /*
             | Jenis kegiatan datang dari Orcha, tidak ditebak di sini.
             | Penggolongnya satu untuk layar dan kedua PDF — dua tebakan
             | untuk perjalanan yang sama suatu hari akan berselisih.
             */
            'jenis' => (string) ($k['jenis'] ?? 'lain'),
            'nama' => (string) $k['nama'],
            'keterangan' => (string) ($k['keterangan'] ?? ''),
            'destinasi' => (string) ($k['destinasi'] ?? ''),
        ])->values()->all();

        $this->marginJenis = (string) $data['margin_jenis'];
        $this->marginNilai = $data['margin_jenis'] === 'persen'
            ? (string) $data['margin_nilai']
            : $this->keRupiah($data['margin_nilai']);
        $this->pembulatan = (int) $data['pembulatan'];
        $this->selaraskanPembulatan();
        $this->hariAktif = min(max(1, $this->hariAktif), max(1, (int) $data['jumlah_hari']));

        $this->hargaBaris = [];
        $this->jumlahBaris = [];
        $this->unitBaris = [];
        $this->malamBaris = [];
        $this->satuanBaris = [];
        $this->kapasitasBaris = [];
        $this->satuanTertahan = [];
        $this->catatanBaris = [];
        foreach ($data['ringkasan']['baris'] ?? [] as $b) {
            $this->hargaBaris[$b['id']] = $this->keRupiah($b['harga_satuan']) ?: '0';
            $this->jumlahBaris[$b['id']] = (string) $b['jumlah'];
            // Kosong berarti "hitung dari jumlah peserta", bukan nol kamar.
            $this->unitBaris[$b['id']] = (string) ($b['unit_manual'] ?? '');
            /*
             | Kosong berarti "sepanjang perjalanan", bukan nol malam.
             |
             | Dibaca dengan ?? '' dan BUKAN diisi angka perjalanan: kotak
             | yang terisi "3" pada baris yang sebenarnya otomatis akan
             | terkirim sebagai 3 pada suntingan berikutnya — lalu diam saat
             | perjalanannya diperpanjang, dan penawarannya kurang semalam.
             */
            $this->malamBaris[$b['id']] = ($b['malam_manual'] ?? null) === null
                ? '' : (string) $b['malam_manual'];
            $this->satuanBaris[$b['id']] = (string) ($b['satuan'] ?? '');
            // Kosong berarti belum ditentukan — bukan nol orang per kamar.
            $this->kapasitasBaris[$b['id']] = (string) ($b['kapasitas'] ?? '');
            $this->catatanBaris[$b['id']] = (string) ($b['catatan'] ?? '');
        }

        // Dibaca dengan ?? : Orcha yang belum dideploy tidak mengirim kunci
        // ini sama sekali, dan layar yang mati karenanya jauh lebih buruk
        // daripada panel nego yang belum berfungsi.
        $this->hargaNego = $this->keRupiah($data['harga_nego'] ?? 0);
        $this->alasanNego = (string) ($data['alasan_nego'] ?? '');
        // Panelnya dibuka sendiri bila kesepakatannya sudah ada: angka yang
        // mengubah harga jual tidak boleh bersembunyi di balik tombol.
        $this->bukaNego = $this->bukaNego || $this->hargaNego !== '';

    }

    /**
     * Satu pintu untuk setiap perubahan: kirim, lalu gambar ulang dari
     * jawabannya. Gagal berarti layar dimuat ulang dari Orcha, supaya yang
     * terlihat tidak pernah angka yang sebenarnya tidak tersimpan.
     */
    private function kirimKe(string $cara, string $jalur, array $data = [], ?string $pesan = null): ?array
    {
        $versi = $this->versiSekarang();

        if ($versi > 0) {
            /*
             | Penanda versi ikut di SETIAP perubahan, disisipkan di sini dan
             | bukan di 40-an pemanggilnya.
             |
             | Gunanya satu: supaya Orcha bisa menolak suntingan yang ditulis
             | di atas data yang sudah basi. Dua admin yang mengerjakan satu
             | RAB bersamaan dulu saling menimpa tanpa suara — yang menyimpan
             | belakangan menang, dan angka orang pertama kembali sendiri ke
             | nilai lama saat layarnya dimuat ulang.
             |
             | DELETE tidak punya badan permintaan, jadi penandanya menempel
             | sebagai query. Laravel membaca keduanya lewat $request->filled().
             */
            if ($cara === 'hapus') {
                $jalur .= (str_contains($jalur, '?') ? '&' : '?').'versi='.$versi;
            } else {
                $data['versi'] = $versi;
            }
        }

        try {
            $balasan = match ($cara) {
                'ubah' => $this->orcha()->ubah($jalur, $data),
                'kirim' => $this->orcha()->kirim($jalur, $data),
                'hapus' => $this->orcha()->hapus($jalur),
            };
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
            $this->muatUlang();

            return null;
        }

        $this->terapkan($balasan['data'] ?? []);

        if ($pesan) {
            $this->dispatch('order-updated', message: $pesan);
        }

        return $balasan;
    }

    /**
     * @return bool Benar kalau datanya benar-benar terbaca ulang dari Orcha.
     */
    private function muatUlang(): bool
    {
        try {
            $this->terapkan($this->orcha()->ambil("/rab/{$this->rabId}")['data'] ?? []);
        } catch (OrchaTidakTerjangkau) {
            // Pesan galatnya sudah tampil lewat toast.
            return false;
        }

        return true;
    }

    /**
     * Versi RAB yang sedang terbaca di layar ini.
     *
     * Nol berarti Orcha belum mengirimkannya — versi Orcha yang belum
     * dideploy. Penandanya lalu tidak dikirim sama sekali, dan Orcha lama
     * berjalan seperti sebelumnya: menambahkan kunci yang tidak ia kenal ke
     * setiap permintaan akan mematikan layar ini di server yang belum naik.
     */
    private function versiSekarang(): int
    {
        return (int) ($this->dataRab['versi'] ?? 0);
    }

    /**
     * Dipanggil penanda (komponen kecil yang mengintip tiap 10 detik) begitu
     * ia melihat RAB ini diubah orang lain.
     *
     * Yang dimuat ulang HANYA data dari Orcha; isian yang sedang diketik tidak
     * disentuh, dan keputusan boleh-tidaknya memuat ulang diambil di peramban
     * (lihat skrip di layar susun) supaya ketikan yang belum selesai tidak
     * hilang di tengah kalimat.
     */
    #[On('rab-muat-ulang')]
    public function muatUlangDariPenanda(): void
    {
        /*
         | Penandanya dikabari HANYA kalau datanya sungguh terbaca ulang.
         |
         | Orcha yang sedang tidak bisa dihubungi membuat layar ini tetap
         | memegang angka yang lama. Bilahnya harus tetap berdiri di situ:
         | bilah yang hilang adalah pernyataan bahwa layar ini sudah mutakhir,
         | dan admin akan menyunting di atas data basi dengan yakin.
         */
        if (! $this->muatUlang()) {
            return;
        }

        $this->dispatch('rab-sudah-dimuat', versi: $this->versiSekarang());
    }

    /* ------------------------------ ITINERARY ------------------------------ */

    public function pilihHari(int $hari): void
    {
        $this->hariAktif = max(1, min($hari, (int) ($this->dataRab['jumlah_hari'] ?? 1)));
    }

    /**
     * Kegiatan yang muncul di hampir setiap itinerary.
     *
     * Bukan destinasi — tidak ada tiketnya, tidak ada di master harga — tetapi
     * selalu ada di jadwal, dan selama ini diketik ulang kata demi kata pada
     * tiap RAB. Satu klik mengganti sekitar lima belas ketukan, dan kalimatnya
     * jadi sama di semua penawaran.
     */
    /**
     * Pintasan kegiatan, DIKELOMPOKKAN menurut jenisnya.
     *
     * Ruas perjalanan sebelumnya tidak ada sama sekali — padahal separuh
     * jadwal sebenarnya perpindahan: ke destinasi, ke tempat makan, balik ke
     * hotel. Yang terjadi tanpa pintasannya: admin mengetik "Perjalanan
     * Menuju Restoku Chen-Chen Ceria" huruf demi huruf, tiap hari, tiap RAB.
     *
     * Namanya sengaja PENDEK dan umum ("Menuju destinasi"), bukan lengkap:
     * yang lengkap tetap harus disunting begitu tempatnya diketahui, dan
     * nama panjang melipat jadi tiga baris di cip selebar 120px.
     *
     * Urutannya mengikuti kelompok, bukan jam: deretnya dipindai mata untuk
     * mencari sesuatu yang SEJENIS, dan kelompok yang berselang-seling
     * memaksa pembacanya membaca seluruhnya. Jenis & warnanya ditebak Orcha
     * dari namanya sendiri (BerkasRab::jenis) — kata "menuju", "ishoma", dan
     * "oleh-oleh" sudah dikenalnya, jadi tidak ada yang perlu diubah di sana.
     */
    public const KEGIATAN_BAKU = [
        // Perpindahan
        'Penjemputan peserta',
        'Menuju destinasi',
        'Menuju tempat makan',
        'Kembali ke hotel',
        'Perjalanan pulang',
        // Makan
        'Sarapan',
        'Makan siang',
        'Makan malam',
        'ISHOMA',
        'Belanja oleh-oleh',
        // Jeda & penginapan
        'Check-in hotel',
        'Check-out hotel',
        'Acara bebas',
        'Foto bersama',
    ];

    public function tambahDestinasi(string $nama): void
    {
        $this->sisipkanDestinasi($nama);

        /*
         | Biayanya ditarik sekalian.
         |
         | Menambahkan destinasi dan menarik biayanya adalah satu maksud, bukan
         | dua: tidak ada yang memasukkan Candi Prambanan ke itinerary lalu
         | bermaksud TIDAK menghitung tiketnya. Dulu dua tekanan tombol, dan
         | yang lupa menekan tombol kedua mengirim penawaran dengan modal yang
         | kurang — kesalahan yang baru ketahuan saat uangnya kurang.
         |
         | Aman diulang: penarikan melewati master harga yang sudah ada di RAB.
         */
        $this->tarikBiaya(diam: true);

        $this->isiDaerahDari($nama);
    }

    /**
     * Menaruh satu tempat di jadwal hari yang sedang dibuka.
     *
     * Dipisah dari tambahDestinasi() supaya jalur "tarik tiket dari master
     * harga" bisa memakainya TANPA ikut menarik biaya lagi — biayanya sudah
     * ditambahkan tepat sebelum ini, dan menariknya sekali lagi adalah
     * pekerjaan sia-sia yang suatu saat akan menggandakan sesuatu.
     */
    private function sisipkanDestinasi(string $nama): void
    {
        $this->taruhDestinasi($nama);
        $this->simpanItinerary();
    }

    /**
     * Menaruh satu tempat di daftar, TANPA menyimpannya.
     *
     * Dipisah supaya beberapa tempat sekaligus — tiket terusan — bisa
     * disimpan dalam satu kiriman.
     */
    private function taruhDestinasi(string $nama): void
    {
        $mulai = $this->jamBerikutnya($this->hariAktif);

        $this->taruh([
            'hari_ke' => $this->hariAktif,
            'jam' => $mulai,
            'jam_selesai' => $this->tambahJam($mulai, 120),
            'nama' => $nama,
            'keterangan' => '',
            'destinasi' => $nama,
            // Sementara, sampai jawaban penyimpanan membawa jenis dari Orcha.
            'jenis' => 'destinasi',
        ]);
    }

    /**
     * Kota RAB terisi dari destinasi pertama yang dipilih.
     *
     * Kotanya sudah diketahui — ia melekat pada destinasi di katalog. Dibiarkan
     * kosong, ia muncul sebagai provinsi di daftar RAB dan di kepala penawaran
     * ("DI Yogyakarta" alih-alih "Sleman"), lalu diisi tangan belakangan oleh
     * orang yang menyadarinya. Yang sudah diisi TIDAK ditimpa: pilihan admin
     * lebih tahu daripada tebakan ini.
     */
    private function isiDaerahDari(string $nama): void
    {
        if (trim((string) ($this->dataRab['daerah'] ?? '')) !== '') {
            return;
        }

        /*
         | Hasil pencarian ikut dibaca, bukan cuma katalog provinsi.
         |
         | Tempat yang hanya hidup di master harga tidak ada di katalog, jadi
         | daerahnya tidak akan pernah ketemu di sana — dan kolom Kota RAB
         | tetap kosong justru untuk tempat yang baru saja dipilih.
         */
        $daerah = collect($this->katalog['destinasi'] ?? [])
            ->firstWhere('nama', $nama)['daerah']
            ?? (collect($this->hasilCari)->firstWhere('nama', $nama)['daerah'] ?? null);

        if (! is_string($daerah) || trim($daerah) === '') {
            return;
        }

        $this->kirimKe('ubah', "/rab/{$this->rabId}", ['daerah' => trim($daerah)]);
    }

    /** Menggeser "08:00" sekian menit; kosong tetap kosong. */
    private function tambahJam(string $jam, int $menit): string
    {
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $jam, $c) !== 1) {
            return '';
        }

        $total = ((int) $c[1] * 60 + (int) $c[2] + $menit) % (24 * 60);

        return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
    }

    /**
     * Jam berikutnya untuk hari itu: 08.00, lalu +2 jam tiap kegiatan.
     *
     * Tebakan, bukan keputusan — admin menimpanya kapan saja. Tetapi tebakan
     * yang hampir benar jauh lebih cepat diperbaiki daripada kotak kosong yang
     * harus diisi dari nol delapan belas kali per RAB.
     */
    private function jamBerikutnya(int $hari): string
    {
        /*
         | Kegiatan yang SUDAH punya jam selesai menyambung di situ — ia
         | memberi tahu kapan rombongan bebas, dan jeda yang dikarang di
         | atasnya cuma menggeser seluruh jadwal.
         |
         | Yang baru punya jam mulai belum memberi tahu apa pun tentang
         | lamanya, jadi dipakai tebakan dua jam. Tanpa pembedaan ini,
         | kegiatan berikutnya mulai pada jam yang SAMA dengan yang sedang
         | berlangsung — dua kegiatan bertabrakan di jadwal yang sama.
         */
        $jam = fn ($j) => preg_match('/^(\d{1,2}):(\d{2})$/', (string) $j, $c) === 1
            ? (int) $c[1] * 60 + (int) $c[2]
            : null;

        $menit = collect($this->itinerary)
            ->where('hari_ke', $hari)
            ->map(function ($k) use ($jam) {
                $selesai = $jam($k['jam_selesai'] ?? '');

                if ($selesai !== null) {
                    return $selesai;
                }

                $mulai = $jam($k['jam'] ?? '');

                return $mulai === null ? null : $mulai + 120;
            })
            ->filter(fn ($m) => $m !== null)
            ->max();

        if ($menit === null) {
            return '08:00';
        }

        // Lewat tengah malam berarti tebakannya sudah tidak masuk akal;
        // lebih baik kosong daripada menuliskan jam yang salah.
        return $menit >= 24 * 60 ? '' : sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60);
    }

    public function tambahKegiatan(): void
    {
        $nama = trim($this->kegiatanBaru);

        if ($nama === '') {
            return;
        }

        $this->kegiatanBaru = '';
        $this->tambahKegiatanBernama($nama);
    }

    /**
     * Menambahkan kata yang dicari sebagai kegiatan biasa.
     *
     * Yang diketik di kotak cari sering memang bukan destinasi katalog —
     * nama di rincian biaya, misalnya, datang dari master harga. Tanpa jalan
     * keluar ini admin harus menghapus ketikannya, pindah ke kotak lain, dan
     * mengetik ulang kata yang sama.
     */
    public function tambahDariCari(): void
    {
        $nama = trim($this->cariDestinasi);

        if ($nama === '') {
            return;
        }

        $this->cariDestinasi = '';
        $this->tambahKegiatanBernama($nama);
    }

    /** Kegiatan baku yang diklik dari deretnya. */
    public function tambahKegiatanBaku(string $nama): void
    {
        if (! in_array($nama, self::KEGIATAN_BAKU, true)) {
            return;
        }

        $this->tambahKegiatanBernama($nama);
    }

    private function tambahKegiatanBernama(string $nama): void
    {
        $mulai = $this->jamBerikutnya($this->hariAktif);

        $this->sisipkan([
            'hari_ke' => $this->hariAktif,
            'jam' => $mulai,
            'jam_selesai' => $this->tambahJam($mulai, 120),
            'nama' => mb_substr($nama, 0, 150),
            'keterangan' => '',
            'destinasi' => '',
            'jenis' => 'lain',
        ]);
    }

    /** Disisipkan di akhir harinya, bukan di akhir seluruh daftar. */
    private function sisipkan(array $kegiatan): void
    {
        $this->taruh($kegiatan);
        $this->simpanItinerary();
    }

    /** Menaruh saja, tanpa menyimpan — lihat taruhDestinasi(). */
    private function taruh(array $kegiatan): void
    {
        $posisi = count($this->itinerary);
        foreach ($this->itinerary as $i => $k) {
            if ($k['hari_ke'] <= $kegiatan['hari_ke']) {
                $posisi = $i + 1;
            }
        }

        array_splice($this->itinerary, $posisi, 0, [$kegiatan]);
    }

    public function hapusKegiatan(int $i): void
    {
        if (! isset($this->itinerary[$i])) {
            return;
        }

        $this->kegiatanTerhapus = $this->itinerary[$i];

        unset($this->itinerary[$i]);
        $this->itinerary = array_values($this->itinerary);
        $this->simpanItinerary();
    }

    /**
     * Tautan WhatsApp berisi pesan yang sudah terketik.
     *
     * Ada di daftar sejak kemarin, tetapi penawaran justru SELESAI
     * disiapkan di layar ini — dan di sinilah orang menekan kirim.
     */
    public function tautanWa(): ?string
    {
        $angka = preg_replace('/\D/', '', (string) ($this->dataRab['whatsapp'] ?? ''));

        if (strlen($angka) < 8) {
            return null;
        }

        if (str_starts_with($angka, '0')) {
            $angka = '62'.ltrim($angka, '0');
        }

        $r = $this->dataRab['ringkasan'] ?? [];

        $pesan = 'Halo'.($this->dataRab['nama_pelanggan'] ? ' '.$this->dataRab['nama_pelanggan'] : '')
            .', berikut penawaran '.($this->dataRab['judul'] ?: 'perjalanan').' ('.$this->dataRab['kode'].'). '
            .'Harga '.($r['harga_per_orang_teks'] ?? '-').' per orang untuk '.$this->dataRab['jumlah_peserta'].' peserta. '
            .'Berkas rinciannya menyusul ya.';

        return 'https://wa.me/'.$angka.'?text='.rawurlencode($pesan);
    }

    /** Mengembalikan kegiatan yang baru saja dihapus. */
    public function urungkanHapus(): void
    {
        if ($this->kegiatanTerhapus === []) {
            return;
        }

        $this->sisipkan($this->kegiatanTerhapus);
        $this->kegiatanTerhapus = [];
    }

    public function lupakanUrungkan(): void
    {
        $this->kegiatanTerhapus = [];
    }

    /**
     * Menyalin seluruh kegiatan satu hari ke hari lain.
     *
     * Trip tiga hari yang polanya mirip — sarapan, destinasi, makan siang,
     * hotel — diketik tiga kali tanpa ini. Yang disalin susunannya; jam dan
     * destinasinya ikut, karena justru itulah yang membuat menyalin lebih
     * cepat daripada mengetik ulang.
     */
    public function salinHari(int $ke): void
    {
        $sumber = collect($this->itinerary)->where('hari_ke', $this->hariAktif)->values();

        if ($sumber->isEmpty() || $ke === $this->hariAktif) {
            return;
        }

        foreach ($sumber as $kegiatan) {
            $kegiatan['hari_ke'] = $ke;
            $this->itinerary[] = $kegiatan;
        }

        $this->simpanItinerary($sumber->count().' kegiatan disalin ke hari '.$ke.'.');
        $this->hariAktif = $ke;
    }

    /** Mengosongkan satu hari sekaligus. */
    public function kosongkanHari(): void
    {
        $jumlah = collect($this->itinerary)->where('hari_ke', $this->hariAktif)->count();

        if ($jumlah === 0) {
            return;
        }

        $this->itinerary = collect($this->itinerary)
            ->reject(fn ($k) => (int) $k['hari_ke'] === $this->hariAktif)
            ->values()->all();

        // Satu hari penuh tidak muat di penyangga urungkan satu kegiatan —
        // dikatakan apa adanya supaya tidak ada yang mengira bisa dibatalkan.
        $this->kegiatanTerhapus = [];
        $this->simpanItinerary("Hari {$this->hariAktif} dikosongkan ({$jumlah} kegiatan). Tidak bisa diurungkan.");
    }

    /**
     * Menyusun ulang kegiatan satu hari menurut urutan yang diseret.
     *
     * Memindahkan kegiatan dari urutan delapan ke satu berarti tujuh kali
     * menekan panah. Yang dikirim dari layar urutan indeksnya; yang
     * disusun di sini barisnya.
     */
    public function susunUlang(array $indeks): void
    {
        $baru = [];

        foreach ($indeks as $i) {
            if (isset($this->itinerary[(int) $i])) {
                $baru[] = $this->itinerary[(int) $i];
            }
        }

        // Kegiatan hari LAIN tidak ikut dikirim — ditambahkan kembali apa
        // adanya, kalau tidak seluruh hari di luar yang sedang dibuka
        // hilang begitu satu baris digeser.
        foreach ($this->itinerary as $i => $kegiatan) {
            if (! in_array((string) $i, array_map('strval', $indeks), true)) {
                $baru[] = $kegiatan;
            }
        }

        $this->itinerary = $baru;
        $this->simpanItinerary();
    }

    /** Menggeser kegiatan naik (-1) atau turun (+1) di dalam harinya. */
    public function geser(int $i, int $arah): void
    {
        $j = $i + ($arah < 0 ? -1 : 1);

        if (! isset($this->itinerary[$i], $this->itinerary[$j])
            || $this->itinerary[$i]['hari_ke'] !== $this->itinerary[$j]['hari_ke']) {
            return;
        }

        [$this->itinerary[$i], $this->itinerary[$j]] = [$this->itinerary[$j], $this->itinerary[$i]];
        $this->simpanItinerary();
    }

    public function pindahHari(int $i, int $hari): void
    {
        if (! isset($this->itinerary[$i])) {
            return;
        }

        $kegiatan = $this->itinerary[$i];
        unset($this->itinerary[$i]);
        $this->itinerary = array_values($this->itinerary);
        $kegiatan['hari_ke'] = $hari;
        $this->sisipkan($kegiatan);
    }

    /** Jam, nama, atau keterangan disunting lalu ditinggalkan. */
    public function updatedItinerary(): void
    {
        $this->simpanItinerary();
    }

    private function simpanItinerary(?string $pesan = null): void
    {
        $data = collect($this->itinerary)
            ->filter(fn ($k) => trim((string) $k['nama']) !== '')
            ->sortBy('hari_ke', SORT_NUMERIC)   // stabil: urutan di dalam hari tetap
            ->map(fn ($k) => [
                'hari_ke' => (int) $k['hari_ke'],
                'jam' => $k['jam'] !== '' ? substr($k['jam'], 0, 5) : null,
                'jam_selesai' => ($k['jam_selesai'] ?? '') !== '' ? substr($k['jam_selesai'], 0, 5) : null,
                'nama' => trim($k['nama']),
                'keterangan' => trim($k['keterangan']) ?: null,
                'destinasi' => $k['destinasi'] ?: null,
            ])->values()->all();

        $balasan = $this->kirimKe('ubah', "/rab/{$this->rabId}/itinerary", ['itinerary' => $data], $pesan);

        /*
         | Tiket yang ikut terbuang DIKATAKAN.
         |
         | Baris biaya yang hilang sendiri tanpa sepatah kata membuat total
         | berubah tanpa sebab yang terlihat — dan yang pertama dicurigai
         | justru hitungannya.
         */
        $dibuang = $balasan['tiket_dibuang'] ?? [];

        if ($dibuang !== [] && $pesan === null) {
            $this->dispatch('order-updated', message: count($dibuang) === 1
                ? "Tiket {$dibuang[0]} ikut dibuang — tempatnya tidak lagi dikunjungi."
                : count($dibuang).' tiket ikut dibuang karena tempatnya tidak lagi dikunjungi.');
        }
    }

    /* -------------------------------- BIAYA -------------------------------- */

    /**
     * @param  bool  $diam  true saat dipanggil sebagai ikutan klik lain:
     *                      kabar "0 biaya ditarik" pada tiap destinasi yang
     *                      tiketnya sudah ada cuma kebisingan.
     */
    public function tarikBiaya(bool $diam = false): void
    {
        $balasan = $this->kirimKe('kirim', "/rab/{$this->rabId}/tarik-biaya", [], null);

        if (! $balasan) {
            return;
        }

        $this->tanpaTiket = $balasan['tanpa_tiket'] ?? [];

        if ($diam) {
            return;
        }

        $pesan = $balasan['pesan'] ?? 'Biaya ditarik.';

        /*
         | Baris yang harinya CAMPURAN disebut namanya.
         |
         | Perjalanan Jumat–Minggu yang menyewa bus per hari membayar satu
         | hari tarif biasa dan dua hari tarif akhir pekan — tidak ada satu
         | angka pun yang benar untuk baris tunggal. Orcha sengaja tidak
         | memilih salah satunya diam-diam; keputusannya milik admin, dan
         | jalan keluarnya (gandakan barisnya) ikut disebut, karena saran
         | tanpa jalan keluar cuma membuat orang bingung lebih lama.
         */
        $campuran = $balasan['harga_campuran'] ?? [];

        if ($campuran !== []) {
            $pesan .= ' Perjalanan ini melewati hari kerja dan akhir pekan sekaligus, jadi '
                .implode(', ', $campuran).' terpasang satu tarif saja. '
                .'Gandakan barisnya kalau tarifnya memang berbeda per hari.';
        }

        $this->dispatch('order-updated', message: $pesan);
    }

    /**
     * Kendaraan mana yang muat untuk jumlah peserta RAB ini.
     *
     * Master harga menyimpan "kendaraan ini muat berapa"; yang belum ada
     * adalah jembatan ke jumlah peserta. Tanpa itu admin menghitung sendiri
     * di kepala — 42 peserta dibagi 14 kursi — setiap kali menyusun RAB, dan
     * yang paling sering terjadi bukan salah hitung melainkan tidak dihitung
     * sama sekali: dipilih Hiace karena itu yang biasa, lalu satu unit, lalu
     * dua belas orang tidak kebagian kursi.
     *
     * Rumusnya SAMA PERSIS dengan HitungRab::faktor() di Orcha — unit =
     * ceil(peserta / muat), biaya = harga × unit × hari. Kalau berbeda,
     * angka di panel ini akan berselisih dengan angka di rincian biaya tepat
     * di bawahnya, dan yang dipercaya admin jadi yang mana saja.
     *
     * Dihitung di Phoenix, bukan diminta ke Orcha: seluruh bahannya sudah
     * ikut di /rab/katalog yang memang sudah ditarik layar ini.
     */
    public function saranKendaraan(): array
    {
        $peserta = max(1, (int) ($this->dataRab['jumlah_peserta'] ?? 1));
        $hari = max(1, (int) ($this->dataRab['jumlah_hari'] ?? 1));

        $dipakai = collect($this->dataRab['ringkasan']['baris'] ?? [])
            ->pluck('master_harga_id')->filter()->flip();

        /*
         | Dua cara kendaraan dihargai, dan keduanya milik panel ini.
         |
         | 'unit_hari' — sewa harian: harga x unit x hari.
         | 'unit'      — carter per rute: "Hiace Jogja-Banyuwangi 4D3N
         |               Rp 8.500.000", dibayar SEKALI untuk seluruh
         |               perjalanan, jadi TIDAK dikali hari.
         |
         | Yang bersatuan 'unit' tetapi PUNYA destinasi bukan kendaraan yang
         | disewa melainkan tiket gerbang di sebuah tempat — ia sudah punya
         | panelnya sendiri (tawaran tiket kendaraan). Dimasukkan ke sini
         | juga, satu baris yang sama ditawarkan dua kali di layar yang sama,
         | dan yang membacanya mengira keduanya hal yang berbeda.
         */
        return collect($this->katalog['master'] ?? [])
            ->filter(function ($m) {
                $satuan = $m['satuan'] ?? '';
                $punyaDestinasi = trim((string) ($m['destinasi'] ?? '')) !== '';

                return (int) ($m['kapasitas'] ?? 0) > 0
                    && ($satuan === 'unit_hari' || ($satuan === 'unit' && ! $punyaDestinasi));
            })
            ->map(function (array $m) use ($peserta, $hari, $dipakai) {
                $muat = (int) $m['kapasitas'];
                $unit = (int) ceil($peserta / $muat);
                $kursi = $unit * $muat;
                $sekali = ($m['satuan'] ?? '') === 'unit';

                return [
                    'id' => (int) $m['id'],
                    'nama' => $m['nama'],
                    'muat' => $muat,
                    'unit' => $unit,
                    'sisa' => $kursi - $peserta,
                    // Carter per rute tidak dikali hari; harganya sudah
                    // untuk seluruh perjalanan.
                    'total' => (int) $m['harga'] * $unit * ($sekali ? 1 : $hari),
                    'sekali' => $sekali,
                    'sudah' => $dipakai->has((int) $m['id']),
                ];
            })
            // Termurah dulu; bila seri, yang kursinya paling sedikit
            // menganggur. Urutannya memang urutan rekomendasinya.
            ->sortBy([['total', 'asc'], ['sisa', 'asc']])
            ->values()->all();
    }

    public function tambahDariMaster(): void
    {
        if ($this->pilihMaster === '') {
            return;
        }

        $this->kirimKe('kirim', "/rab/{$this->rabId}/biaya", ['master_harga_id' => (int) $this->pilihMaster], 'Biaya ditambahkan.');
        $this->pilihMaster = '';
    }

    /** Memakai kendaraan yang disarankan, tanpa mencarinya lagi di kotak pilih. */
    public function pakaiKendaraan(int $id): void
    {
        $this->kirimKe('kirim', "/rab/{$this->rabId}/biaya", ['master_harga_id' => $id], 'Kendaraan ditambahkan ke biaya.');
    }

    /**
     * Tiket masuk per kendaraan di tempat yang dikunjungi.
     *
     * Daftarnya datang dari Orcha, tidak dirakit di sini: yang menentukan
     * mana yang belum terpakai dan berapa tarifnya pada tanggal kunjungan
     * adalah peladen, dan menebaknya ulang di lemon berarti dua jawaban
     * untuk satu pertanyaan.
     */
    public function tawaranKendaraan(): array
    {
        return $this->dataRab['tawaran_kendaraan'] ?? [];
    }

    /**
     * Memilih satu tiket kendaraan.
     *
     * Pesannya dibedakan dari pakaiKendaraan(): yang satu menyewa armada,
     * yang satu membayar gerbang — dan admin yang membaca "Kendaraan
     * ditambahkan" sesudah menekan tiket akan mengira salah tombol.
     */
    public function pakaiTiketKendaraan(int $id): void
    {
        $this->kirimKe('kirim', "/rab/{$this->rabId}/biaya", ['master_harga_id' => $id], 'Tiket kendaraan ditambahkan ke biaya.');
    }

    private function kosongkanManual(): void
    {
        $this->manual = [
            'kategori' => 'lainnya', 'nama' => '', 'satuan' => 'rombongan',
            'harga_satuan' => '', 'kapasitas' => '', 'vendor_id' => '',
        ];
    }

    /**
     * Satuan yang kapasitasnya WAJIB diisi.
     *
     * Daftarnya datang dari kosakata Orcha, bukan ditulis ulang di sini:
     * satuan berkapasitas yang kelak ditambahkan di config Orcha tidak akan
     * terbaca kalau aturannya ikut dikunci di lemon — dan 40 peserta akan
     * dihitung naik SATU kendaraan tanpa satu pun tanda.
     */
    public function satuanBerkapasitas(): array
    {
        return $this->katalog['kosakata']['satuan_berkapasitas'] ?? ['unit', 'unit_hari', 'kamar_malam'];
    }

    /**
     * Membuka jendela biaya lain-lain.
     *
     * Bukan $set('bukaManual', true) lagi: percobaan yang gagal meninggalkan
     * pesan galatnya di medan, dan jendela yang dibuka ulang akan berdiri
     * dengan tiga kotak bertepi merah sebelum penggunanya mengetik apa pun —
     * terbaca seperti jendela yang rusak sejak dibuka.
     *
     * Isiannya TIDAK dikosongkan di sini. Jendela bisa tertutup karena
     * tirainya tidak sengaja tertekan atau Esc terpencet, dan mengosongkan
     * saat dibuka berarti ketikan yang hilang itu tidak pernah bisa
     * diselamatkan. Yang mengosongkan tetap penambahan yang berhasil.
     */
    public function bukaJendelaManual(): void
    {
        $this->resetValidation();
        $this->bukaManual = true;
    }

    public function tutupJendelaManual(): void
    {
        $this->bukaManual = false;
        $this->resetValidation();
    }

    /**
     * Menambah vendor tanpa meninggalkan jendela biaya lain-lain.
     *
     * Dipanggil dari dalam jendela pilih vendor (pilih-popup), bukan lewat
     * tombol terpisah. Biaya dadakan — sewa perahu, jip, pemandu lokal —
     * hampir selalu dari vendor yang belum terdaftar, dan satu-satunya jalan
     * sebelumnya adalah membuka layar Vendor di tab lain lalu kembali ke sini
     * dan memuat ulang. Nama biaya dan harga yang sudah diketik tidak selamat
     * melewati itu.
     *
     * Katalognya ditarik ULANG sesudahnya, bukan ditambahi di memori: daftar
     * yang disusun sendiri di sisi lemon akan berselisih dengan milik Orcha
     * begitu Orcha mengubah cara mengurutkannya.
     */
    public function tambahVendorManual(string $nama, ?string $kontak = null): void
    {
        $nama = trim(preg_replace('/\s+/', ' ', $nama));

        if (mb_strlen($nama) < 2) {
            $this->dispatch('toast-error', message: 'Nama vendor minimal 2 huruf.');

            return;
        }

        try {
            $balasan = $this->orcha()->kirim('/vendor', [
                'nama' => $nama,
                'kontak' => trim((string) $kontak) ?: null,
            ]);

            // Katalog disimpan sepuluh menit di tempat lain; tanpa dilupakan,
            // vendor yang baru dibuat tidak muncul di kotak pilihnya sendiri.
            cache()->forget('orcha.rab.katalog');

            $this->katalog = $this->orcha()->ambil('/rab/katalog', [
                'provinsi' => $this->dataRab['provinsi'] ?? '',
            ])['data'] ?? $this->katalog;
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        // Langsung terpilih. Vendor yang dibuat lalu harus dicari lagi di
        // kotak pilih adalah pekerjaan yang dikerjakan dua kali.
        $this->manual['vendor_id'] = (string) ($balasan['data']['id'] ?? '');

        $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Vendor ditambahkan.');
    }

    public function tambahManual(): void
    {
        $berkapasitas = in_array($this->manual['satuan'], $this->satuanBerkapasitas(), true);

        $this->validate([
            'manual.nama' => 'required|string|max:150',
            'manual.harga_satuan' => 'required',
            'manual.kapasitas' => $berkapasitas ? 'required|integer|min:1' : 'nullable',
        ], [], ['manual.nama' => 'nama biaya', 'manual.harga_satuan' => 'harga', 'manual.kapasitas' => 'kapasitas']);

        $hasil = $this->kirimKe('kirim', "/rab/{$this->rabId}/biaya", [
            'kategori' => $this->manual['kategori'],
            'nama' => trim($this->manual['nama']),
            'satuan' => $this->manual['satuan'],
            'harga_satuan' => $this->angkaDari($this->manual['harga_satuan']),
            'kapasitas' => $berkapasitas ? (int) $this->manual['kapasitas'] : null,
            // Justru di biaya manual vendor dadakan muncul: sewa perahu, jip,
            // pemandu lokal. Kosong dikirim sebagai null — kolomnya kunci
            // asing, dan "" bukan id yang ada di tabel vendor.
            'vendor_id' => ($this->manual['vendor_id'] ?? '') !== '' ? (int) $this->manual['vendor_id'] : null,
        ], 'Biaya ditambahkan.');

        if ($hasil) {
            $this->kosongkanManual();
            $this->bukaManual = false;
        }
    }

    public function updatedManualHargaSatuan(): void
    {
        $this->manual['harga_satuan'] = $this->keRupiah($this->angkaDari($this->manual['harga_satuan']));
    }

    public function updatedHargaBaris($nilai, $id): void
    {
        $this->kirimKe('ubah', "/rab/{$this->rabId}/biaya/{$id}", ['harga_satuan' => $this->angkaDari((string) $nilai)]);
    }

    public function updatedJumlahBaris($nilai, $id): void
    {
        $this->kirimKe('ubah', "/rab/{$this->rabId}/biaya/{$id}", ['jumlah' => max(1, min(100, (int) $nilai))]);
    }

    /**
     * Jumlah kamar/unit yang ditentukan sendiri.
     *
     * Kotak yang DIKOSONGKAN mengirim null, bukan nol — artinya "kembalikan
     * ke hitungan dari jumlah peserta". Nol akan menggratiskan barisnya.
     */
    public function updatedUnitBaris($nilai, $id): void
    {
        $bersih = trim((string) $nilai);

        $this->kirimKe('ubah', "/rab/{$this->rabId}/biaya/{$id}", [
            'unit_manual' => $bersih === '' ? null : max(1, min(500, (int) $bersih)),
        ]);
    }

    /**
     * Berapa malam/hari baris ini dipakai.
     *
     * Kosong mengembalikannya ke panjang perjalanan. NOL tetap nol dan tidak
     * dinaikkan jadi satu: "0 malam" adalah jawaban yang sah untuk baris
     * yang batal dipakai tetapi sengaja ditahan di penawaran sebagai
     * catatan. Karena itu min-nya 0 di sini, berbeda dari kotak unit.
     */
    public function updatedMalamBaris($nilai, $id): void
    {
        $bersih = trim((string) $nilai);

        $this->kirimKe('ubah', "/rab/{$this->rabId}/biaya/{$id}", [
            'malam_manual' => $bersih === '' ? null : max(0, min(365, (int) $bersih)),
        ]);
    }

    /**
     * Mengganti satuan baris: "dihitung per apa".
     *
     * Satuan dan kapasitas dikirim BERSAMAAN, bukan dua panggilan berurutan.
     * Berurutan, admin terkunci: memilih "per kamar per malam" ditolak sebab
     * kapasitasnya belum ada, dan kapasitasnya tidak bisa diisi karena
     * satuannya belum berganti. Kalau kapasitasnya memang belum ada, layar
     * MENAHAN perubahannya dan mengatakan apa yang kurang — tidak menebak
     * angkanya, karena 40 peserta dibagi kapasitas tebakan 1 menghasilkan 40
     * kamar yang terlihat seperti hitungan sungguhan.
     */
    public function updatedSatuanBaris($nilai, $id): void
    {
        $satuan = trim((string) $nilai);
        $kapasitas = trim((string) ($this->kapasitasBaris[$id] ?? ''));

        if (in_array($satuan, $this->satuanBerkapasitas(), true) && $kapasitas === '') {
            $this->satuanTertahan[$id] = 'Isi dulu berapa orang per '
                .($satuan === 'kamar_malam' ? 'kamar' : 'unit').' di kotak sebelah.';

            return;
        }

        unset($this->satuanTertahan[$id]);

        $muatan = ['satuan' => $satuan];
        if ($kapasitas !== '') {
            $muatan['kapasitas'] = max(1, min(1000, (int) $kapasitas));
        }

        $this->kirimKe('ubah', "/rab/{$this->rabId}/biaya/{$id}", $muatan);
    }

    /**
     * Berapa orang muat dalam satu kamar/unit.
     *
     * Ikut membawa satuan yang sedang dipilih bila ia belum tersimpan —
     * inilah yang melepaskan kunci di atas: admin memilih satuannya dulu,
     * lalu mengisi kapasitasnya, dan keduanya berangkat sekali jalan.
     */
    public function updatedKapasitasBaris($nilai, $id): void
    {
        $bersih = trim((string) $nilai);
        $muatan = ['kapasitas' => $bersih === '' ? null : max(1, min(1000, (int) $bersih))];

        $dipilih = trim((string) ($this->satuanBaris[$id] ?? ''));
        if ($dipilih !== '' && isset($this->satuanTertahan[$id])) {
            $muatan['satuan'] = $dipilih;
        }

        if ($bersih === '' && in_array($dipilih, $this->satuanBerkapasitas(), true)) {
            // Mengosongkan kapasitas pada satuan berkapasitas akan membuat
            // seluruh rombongan dihitung muat dalam satu kamar. Ditahan di
            // sini, bukan dikirim lalu ditolak peladen.
            $this->satuanTertahan[$id] = 'Kapasitas tidak boleh kosong untuk satuan ini.';

            return;
        }

        unset($this->satuanTertahan[$id]);
        $this->kirimKe('ubah', "/rab/{$this->rabId}/biaya/{$id}", $muatan);
    }

    public function pakaiHargaMaster(int $id): void
    {
        $this->kirimKe('ubah', "/rab/{$this->rabId}/biaya/{$id}", ['pakai_harga_master' => true], 'Harga diperbarui ke harga master.');
    }

    /**
     * Membawa harga temuan tim PULANG ke master harga.
     *
     * Kebalikan dari pakaiHargaMaster(). Tim yang menemukan hotel lebih
     * murah menyuntingnya di RAB ini, dan tanpa tombol ini temuannya mati di
     * satu penawaran: RAB berikutnya menarik harga lama, dan negosiasi yang
     * sama diulang bulan depan oleh orang yang tidak tahu jawabannya sudah
     * pernah ditemukan.
     *
     * Orcha yang menolak bila barisnya tidak punya master atau harganya
     * sudah sama; alasannya sampai ke layar sebagai toast.
     */
    /**
     * Membawa harga baris ini pulang ke master harga.
     *
     * $sisi boleh 'hari_kerja', 'akhir_pekan', atau 'musim:<id>'. Daftarnya
     * TIDAK dirakit di sini maupun di layar: ia datang dari ringkasan RAB
     * (`sisi_master`), karena hanya peladen yang tahu musim mana yang
     * benar-benar punya tarif di baris itu — dan menawarkan musim yang tidak
     * punya tarif berarti tombol "simpan" MEMBUAT tarif baru, lalu seluruh
     * RAB berikutnya memakainya.
     *
     * $sisi hanya berarti bila masternya punya lebih dari satu harga. Pada baris yang
     * ditarik sendiri dari jadwal, sisinya sudah pasti dari tanggal
     * kunjungannya dan $sisi dibiarkan kosong. Pada baris yang digandakan
     * tangan ia tidak pasti sama sekali — admin menggandakan justru untuk
     * menutup hari yang jenisnya berbeda — jadi layar menanyakannya.
     */
    public function simpanKeMaster(int $id, string $sisi = ''): void
    {
        $this->kirimKe('kirim', "/rab/{$this->rabId}/biaya/{$id}/ke-master",
            $sisi !== '' ? ['sisi' => $sisi] : []);
    }

    /* ----------------------------- KIRIM EMAIL ----------------------------- */

    /**
     * Mengirim penawaran ke email pelanggan.
     *
     * Alamatnya ditentukan Orcha dari RAB-nya sendiri, tidak dikirim dari
     * sini — layar tidak boleh jadi tempat mengetik alamat tujuan berkas
     * yang berisi harga.
     */
    public function kirimEmail(): void
    {
        $this->kirimKe('kirim', "/rab/{$this->rabId}/kirim-email", [],
            'Penawaran terkirim ke email pelanggan, berikut PDF-nya.');
    }

    /** Ada alamat email yang sah untuk dikirimi. */
    public function adaEmail(): bool
    {
        return filter_var(trim((string) ($this->dataRab['email'] ?? '')), FILTER_VALIDATE_EMAIL) !== false;
    }

    /* --------------------------- SALIN & HAPUS RAB -------------------------- */

    /**
     * Menyalin RAB ini jadi penawaran baru, lalu membuka salinannya.
     *
     * Keduanya sudah lama ada di daftar, tetapi justru SAAT MENYUSUN-lah
     * orang paling sering ingin menyalin — membuat varian 10 peserta di
     * sebelah varian 15 peserta. Dari daftar, jalannya: kembali → cari
     * barisnya → salin → buka lagi.
     */
    public function salinRab(): void
    {
        try {
            $baru = $this->orcha()->kirim("/rab/{$this->rabId}/salin")['data'] ?? null;
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        $this->dispatch('orcha-sukses-pindah',
            message: 'Disalin jadi '.($baru['kode'] ?? 'RAB baru').'. Statusnya draf, dengan masa berlaku baru.',
            url: route('admin.orcha.rab.susun', $baru['id']));
    }

    /** Membuang RAB ini, lalu kembali ke daftarnya. */
    public function hapusRab(): void
    {
        try {
            $this->orcha()->hapus("/rab/{$this->rabId}");
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        $this->dispatch('orcha-sukses-pindah',
            message: 'RAB dihapus beserta jadwal dan seluruh rincian biayanya.',
            url: route('admin.orcha.rab'));
    }

    /**
     * Baris ini lebih murah daripada harga master — temuan, bukan harga basi.
     *
     * Arahnya yang menentukan tawaran mana yang masuk akal di layar: lebih
     * mahal berarti harga master sudah bergerak dan baris inilah yang usang;
     * lebih murah berarti sebaliknya.
     *
     * Dihitung di sini, bukan di Blade: perbandingan di dalam direktif
     * adalah jenis penanda yang membuat morph Livewire timpang.
     */
    public function temuanLebihMurah(array $baris): bool
    {
        return (int) ($baris['selisih_master'] ?? 0) < 0;
    }

    /**
     * Sisi master yang bisa dipilih "Simpan ke master" untuk sebuah baris.
     *
     * Datang dari Orcha (`sisi_master`), karena hanya peladen yang tahu musim
     * mana yang BENAR-BENAR punya tarif di baris itu — dan menawarkan musim
     * yang tidak punya tarif berarti tombol "simpan" membuat tarif baru,
     * lalu seluruh RAB berikutnya memakainya.
     *
     * Jalan mundurnya bukan kemewahan: Orcha dan lemon tidak naik ke server
     * pada detik yang sama. Lemon baru yang bicara dengan Orcha lama tidak
     * menerima `sisi_master` sama sekali, dan tanpa rakitan ini kedua tombol
     * sisi HILANG dari layar — "Simpan ke master" kembali menebak sisinya,
     * yaitu kemunduran yang persis dicegah tombol itu dibuat.
     *
     * @return array<int, array{nilai: string, label: string, harga: int}>
     */
    public function sisiMaster(array $baris): array
    {
        if (! empty($baris['sisi_master'])) {
            return $baris['sisi_master'];
        }

        if (! ($baris['master_dua_harga'] ?? false)) {
            return [];
        }

        /*
         | Tanpa angkanya: Orcha lama tidak mengirimkannya, dan menebaknya
         | dari harga baris ini akan menampilkan angka yang bukan angka
         | master. Judulnya saja sudah cukup untuk memilih sisi.
         */
        return [
            ['nilai' => 'hari_kerja', 'label' => 'Harga hari kerja', 'harga' => 0],
            ['nilai' => 'akhir_pekan', 'label' => 'Harga akhir pekan', 'harga' => 0],
        ];
    }

    /**
     * Persen dengan koma, dan tanda hubung bila memang tidak ada angkanya.
     *
     * null di sini berarti "tidak punya arti" — margin atas modal nol, atau
     * untung semula yang tidak positif. Menuliskannya sebagai 0% adalah
     * jawaban yang salah untuk pertanyaan yang tidak bisa dijawab.
     */
    /**
     * Rupiah lengkap dengan awalannya.
     *
     * keRupiah() memulangkan angkanya saja, dan memulangkan string kosong
     * untuk nol — benar untuk kotak isian, salah untuk kalimat: "Dilepas"
     * yang nilainya hilang terbaca seperti data yang belum dimuat.
     */
    public function rupiahTeks($angka): string
    {
        return 'Rp '.number_format((int) $angka, 0, ',', '.');
    }

    public function persenTeks($persen): string
    {
        return $persen === null ? '—' : str_replace('.', ',', (string) $persen).'%';
    }

    /**
     * Titik impas yang berada di luar rentang simulasi disebut apa adanya.
     *
     * "0 peserta" akan terbaca sebagai kabar paling baik yang mungkin,
     * padahal artinya justru tidak pernah balik modal.
     */
    public function impasTeks($peserta): string
    {
        return $peserta ? $peserta.' org' : 'tak tercapai';
    }

    public function selisihMasterTeks(array $baris): string
    {
        return $this->keRupiah(abs((int) ($baris['selisih_master'] ?? 0)));
    }

    /** Baris yang kotak catatannya sedang dibuka admin. */
    public array $catatanDibuka = [];

    /** Indeks kegiatan yang kotak catatannya sedang dibuka admin. */
    public array $catatanKegiatanDibuka = [];

    /**
     * Kotak catatan terbuka bila SUDAH berisi, atau baru saja diminta.
     *
     * Dipaksa tampil di tiap baris yang harganya beda, kolom biaya terbaca
     * penuh pekerjaan yang belum dikerjakan — padahal catatannya memang
     * hanya sesekali dipakai.
     */
    public function catatanTerbuka(int $id): bool
    {
        return in_array($id, $this->catatanDibuka, true)
            || trim((string) ($this->catatanBaris[$id] ?? '')) !== '';
    }

    public function bukaCatatan(int $id): void
    {
        $this->catatanDibuka[] = $id;
    }

    /**
     * Kotak catatan kegiatan hanya digambar saat memang dipakai.
     *
     * Pola yang sama dengan catatan baris biaya di atas, dan alasannya sama:
     * kotak isian kosong selebar baris, dikalikan sepuluh kegiatan, membuat
     * kolom jadwal terbaca seperti deretan lubang. Yang kosong diganti satu
     * tombol — ia mengatakan "boleh diisi" tanpa menyediakan ruang kosong
     * untuk dipandangi.
     */
    public function catatanKegiatanTerbuka(int $i): bool
    {
        return in_array($i, $this->catatanKegiatanDibuka, true)
            || trim((string) ($this->itinerary[$i]['keterangan'] ?? '')) !== '';
    }

    public function bukaCatatanKegiatan(int $i): void
    {
        $this->catatanKegiatanDibuka[] = $i;
    }

    public function updatedCatatanBaris($nilai, $id): void
    {
        $this->kirimKe('ubah', "/rab/{$this->rabId}/biaya/{$id}", [
            'catatan' => trim((string) $nilai) ?: null,
        ]);
    }

    /* --------------------------- MULAI DARI PAKET --------------------------- */

    public bool $bukaPaket = false;

    public array $paketSumber = [];

    public string $paketTerpilih = '';

    /**
     * Agenda paket yang bisa dipakai sebagai titik mulai itinerary.
     *
     * Menyusun ulang dari nol padahal agenda yang mirip sudah tersimpan di
     * katalog paket adalah pekerjaan yang diulang tiap penawaran dibuat —
     * dan tiap pengulangan adalah kesempatan satu kegiatan terlewat.
     */
    public function bukaDariPaket(): void
    {
        $this->bukaPaket = true;

        if ($this->paketSumber !== []) {
            return;
        }

        try {
            $this->paketSumber = $this->orcha()->ambil('/rab/sumber-itinerary', [
                'provinsi' => $this->dataRab['provinsi'] ?? '',
            ])['data'] ?? [];
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function tutupPaket(): void
    {
        $this->bukaPaket = false;
        $this->paketTerpilih = '';
    }

    /**
     * Menyalin agenda paket ke itinerary RAB ini.
     *
     * MENGGANTI, tidak menyambung: menyambungkan agenda paket ke agenda
     * yang sudah disusun menghasilkan hari dengan dua sarapan dan dua
     * check-in, dan membereskannya lebih lama daripada menyusun dari nol.
     * Karena itu tombolnya hanya ditawarkan saat itinerary masih kosong.
     */
    public function pakaiPaket(): void
    {
        $paket = collect($this->paketSumber)->firstWhere('id', (int) $this->paketTerpilih);

        if (! $paket) {
            return;
        }

        $hari = max(1, (int) ($this->dataRab['jumlah_hari'] ?? 1));

        // Hari yang melebihi lamanya perjalanan dibuang, bukan dipaksa
        // masuk: RAB tiga hari tidak bisa memuat agenda hari keempat.
        $this->itinerary = collect($paket['itinerary'] ?? [])
            ->filter(fn ($k) => (int) ($k['hari_ke'] ?? 1) <= $hari)
            ->map(fn ($k) => [
                'hari_ke' => (int) ($k['hari_ke'] ?? 1),
                'jam' => (string) ($k['jam'] ?? ''),
                'jam_selesai' => (string) ($k['jam_selesai'] ?? ''),
                'durasi_teks' => '',
                'jenis' => (string) ($k['jenis'] ?? 'lain'),
                'nama' => (string) ($k['nama'] ?? ''),
                'keterangan' => (string) ($k['keterangan'] ?? ''),
                'destinasi' => (string) ($k['destinasi'] ?? ''),
            ])->values()->all();

        $this->bukaPaket = false;
        $this->paketTerpilih = '';
        $this->simpanItinerary('Agenda paket disalin. Periksa jamnya, lalu tarik biayanya.');
    }

    /* ------------------------------- VERSI --------------------------------- */

    public bool $bukaVersi = false;

    /** Panel "simpan jadwal jadi templat". */
    public bool $bukaTemplat = false;

    public string $namaTemplat = '';

    public array $versi = [];

    public array $versiMeta = [];

    /**
     * Angka penawaran pada tiap kali ia dikirim.
     *
     * Ada di daftar RAB, tetapi tidak di layar tempat penawaran benar-benar
     * dikirim — padahal "versi mana yang dia setujui" ditanyakan justru
     * sambil menatap angka yang sekarang.
     */
    public function bukaRiwayatVersi(): void
    {
        $this->bukaVersi = true;

        try {
            $balasan = $this->orcha()->ambil("/rab/{$this->rabId}/versi");
            $this->versi = $balasan['data'] ?? [];
            $this->versiMeta = $balasan['meta'] ?? [];
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
            $this->bukaVersi = false;
        }
    }

    public function tutupVersi(): void
    {
        $this->bukaVersi = false;
    }

    /**
     * Memasang kembali penawaran yang pernah dikirim.
     *
     * Jadwal perjalanannya TIDAK ikut mundur — itu aturan Orcha, dan
     * disebut di pesan suksesnya supaya tidak ada yang mengira jadwalnya
     * ikut hilang.
     */
    public function pulihkanVersi(int $versi): void
    {
        if ($this->kirimKe('kirim', "/rab/{$this->rabId}/versi/{$versi}/pulihkan")) {
            $this->bukaVersi = false;
        }
    }

    /* ------------------------- TEMPLAT JADWAL ------------------------- */

    /**
     * Menyimpan jadwal yang baru disusun supaya bisa dipakai lagi.
     *
     * Jalurnya dulu satu arah: jadwal bisa diambil dari paket, tetapi yang
     * baru disusun tidak bisa disimpan ke mana pun — jadi tiap "Jogja 3H2M"
     * berikutnya disusun dari nol lagi.
     */
    public function simpanTemplat(): void
    {
        $this->validate(
            ['namaTemplat' => 'required|string|min:3|max:150'],
            ['namaTemplat.required' => 'Beri namanya dulu — nama itulah yang Anda cari lain kali.'],
        );

        try {
            $this->orcha()->kirim("/rab/{$this->rabId}/simpan-templat", ['nama' => trim($this->namaTemplat)]);
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        // Daftar sumber dikosongkan supaya ditarik lagi: ia hanya diambil
        // sekali per kunjungan halaman, jadi tanpa ini templat yang baru
        // disimpan tidak muncul di panel "ambil jadwal" sampai halamannya
        // dimuat ulang — dan admin akan mengira penyimpanannya gagal.
        $this->paketSumber = [];

        $this->dispatch('order-updated',
            message: 'Jadwal disimpan sebagai "'.trim($this->namaTemplat).'". '
                .'Mulai sekarang ia muncul di panel "ambil jadwal" RAB mana pun.');

        $this->bukaTemplat = false;
        $this->namaTemplat = '';
    }

    public function bukaSimpanTemplat(): void
    {
        $this->bukaTemplat = true;
        $this->namaTemplat = (string) ($this->dataRab['judul'] ?? '');
        $this->resetValidation();
    }

    public function tutupSimpanTemplat(): void
    {
        $this->bukaTemplat = false;
        $this->namaTemplat = '';
        $this->resetValidation();
    }

    /* ------------------------------ NEGOSIASI ------------------------------ */

    /**
     * Harga yang disepakati, bukan harga yang dihitung.
     *
     * Tidak menolak angka yang membuat rugi: kadang memang itu keputusannya
     * — menutup kerugian lewat trip lain, atau menjaga pelanggan lama. Yang
     * wajib adalah angkanya terlihat, dan itu tugas panel di layar.
     */
    public function simpanNego(): void
    {
        $nilai = $this->angkaDari($this->hargaNego);

        if ($nilai <= 0) {
            $this->hapusNego();

            return;
        }

        $this->kirimKe('ubah', "/rab/{$this->rabId}", [
            'harga_nego' => $nilai,
            'alasan_nego' => trim($this->alasanNego) ?: null,
        ], 'Harga kesepakatan disimpan.');
    }

    public function updatedHargaNego(): void
    {
        $this->simpanNego();
    }

    public function updatedAlasanNego(): void
    {
        // Alasan tanpa harga tidak menyimpan apa pun: yang disimpan adalah
        // kesepakatannya, dan alasan adalah keterangannya.
        if ($this->angkaDari($this->hargaNego) > 0) {
            $this->simpanNego();
        }
    }

    /** Kembali ke harga hitungan modal + margin. */
    public function hapusNego(): void
    {
        $this->hargaNego = '';
        $this->alasanNego = '';

        $this->kirimKe('ubah', "/rab/{$this->rabId}", [
            'harga_nego' => null,
            'alasan_nego' => null,
        ], 'Kesepakatan dilepas — harga kembali dihitung dari modal & margin.');
    }

    /**
     * Mengisi harga kesepakatan dengan batas aman terendah.
     *
     * Angka ini sudah dihitung Orcha. Menyuruh admin mengetik ulang angka
     * yang tertulis persis di sebelahnya adalah kesempatan salah ketik yang
     * tidak perlu ada — dan salah ketiknya berupa harga di bawah modal.
     */
    public function pakaiBatasAman(): void
    {
        $batas = (int) ($this->dataRab['ringkasan']['nego']['batas']['harga'] ?? 0);

        if ($batas <= 0) {
            return;
        }

        $this->hargaNego = $this->keRupiah($batas);
        $this->simpanNego();
    }

    /** Baris biaya yang baru dihapus, untuk diurungkan. */
    public array $biayaTerhapus = [];

    /**
     * Mengembalikan baris biaya yang baru saja dihapus.
     *
     * Itinerary sudah punya urungkan; biaya hanya punya konfirmasi. Padahal
     * di sinilah salah klik paling mahal — yang hilang bukan satu baris
     * agenda, melainkan satu komponen harga, dan hilangnya langsung
     * menggeser harga jual tanpa ada yang menyadari baris mana yang pergi.
     */
    public function urungkanHapusBiaya(): void
    {
        if ($this->biayaTerhapus === []) {
            return;
        }

        $b = $this->biayaTerhapus;
        $this->biayaTerhapus = [];

        /*
         | Dikirim sebagai biaya BARU, bukan dihidupkan kembali: Orcha
         | menghapusnya betulan, dan id lamanya tidak bisa dipakai lagi.
         | Harganya dibawa apa adanya supaya angkanya kembali persis —
         | menariknya ulang dari master akan memulangkan harga hari ini.
         */
        $this->kirimKe('kirim', "/rab/{$this->rabId}/biaya", [
            'master_harga_id' => $b['master_harga_id'] ?? null,
            'vendor_id' => $b['vendor_id'] ?? null,
            'kategori' => $b['kategori'],
            'nama' => $b['nama'],
            'satuan' => $b['satuan'],
            'harga_satuan' => (int) $b['harga_satuan'],
            'kapasitas' => $b['kapasitas'] ?? null,
            'jumlah' => (int) $b['jumlah'],
            'catatan' => $b['catatan'] ?? null,
        ], 'Baris biaya dikembalikan.');
    }

    public function lupakanHapusBiaya(): void
    {
        $this->biayaTerhapus = [];
    }

    /**
     * Menyalin satu baris biaya.
     *
     * Dua kamar beda tipe, dua armada, dua hari sewa — seluruh isinya sama
     * kecuali satu angka, dan tanpa ini semuanya diketik ulang dari awal.
     */
    public function duplikatBiaya(int $id): void
    {
        $b = collect($this->dataRab['ringkasan']['baris'] ?? [])->firstWhere('id', $id);

        if (! $b) {
            return;
        }

        $this->kirimKe('kirim', "/rab/{$this->rabId}/biaya", [
            'master_harga_id' => $b['master_harga_id'] ?? null,
            'vendor_id' => $b['vendor_id'] ?? null,
            'kategori' => $b['kategori'],
            'nama' => $b['nama'].' (salinan)',
            'satuan' => $b['satuan'],
            'harga_satuan' => (int) $b['harga_satuan'],
            'kapasitas' => $b['kapasitas'] ?? null,
            'jumlah' => (int) $b['jumlah'],
        ], 'Baris disalin — ganti namanya & angkanya.');
    }

    /**
     * Memindahkan satu baris biaya ke atas atau ke bawah.
     *
     * Urutan di layar adalah urutan di PDF penawaran, dan itu keputusan
     * admin — bukan urutan baris kebetulan ditambahkan.
     *
     * Hanya DI DALAM kategorinya. Barisnya dikelompokkan per kategori
     * (tiket, transportasi, akomodasi, …) menurut urutan di config Orcha;
     * memindahkan tiket ke tengah akomodasi tidak akan terlihat terjadi,
     * karena pengelompokannya menyusunnya kembali.
     */
    public function geserBiaya(int $id, int $arah): void
    {
        $baris = collect($this->dataRab['ringkasan']['baris'] ?? [])->values();
        $dari = $baris->search(fn ($b) => (int) $b['id'] === $id);

        if ($dari === false) {
            return;
        }

        $ke = $dari + $arah;

        // Tetangganya harus ada DAN sekategori.
        if (! $baris->has($ke) || $baris[$ke]['kategori'] !== $baris[$dari]['kategori']) {
            return;
        }

        $urut = $baris->pluck('id')->all();
        [$urut[$dari], $urut[$ke]] = [$urut[$ke], $urut[$dari]];

        $this->kirimKe('kirim', "/rab/{$this->rabId}/biaya/urutkan", ['urutan' => $urut]);
    }

    /** Baris pertama/terakhir dalam kategorinya tidak bisa digeser lagi. */
    public function bisaGeserBiaya(int $id, int $arah): bool
    {
        $baris = collect($this->dataRab['ringkasan']['baris'] ?? [])->values();
        $dari = $baris->search(fn ($b) => (int) $b['id'] === $id);

        if ($dari === false) {
            return false;
        }

        $ke = $dari + $arah;

        return $baris->has($ke) && $baris[$ke]['kategori'] === $baris[$dari]['kategori'];
    }

    public function hapusBiaya(int $id): void
    {
        // Isinya disalin SEBELUM permintaan hapus dikirim: sesudah layar
        // digambar ulang dari jawaban Orcha, barisnya sudah tidak ada di
        // mana pun dan tidak ada lagi yang bisa dikembalikan.
        $this->biayaTerhapus = collect($this->dataRab['ringkasan']['baris'] ?? [])
            ->firstWhere('id', $id) ?? [];

        $balasan = $this->kirimKe('hapus', "/rab/{$this->rabId}/biaya/{$id}", [], 'Biaya dihapus.');

        // Itinerary TIDAK diubah diam-diam: ia rencana yang dibaca
        // pelanggan. Yang ditawarkan pilihannya, bukan akibatnya.
        $this->tiketTertinggal = (string) ($balasan['destinasi_tertinggal'] ?? '');
    }

    /** Membuang kunjungan yang tiketnya baru saja dihapus. */
    public function buangKunjungan(): void
    {
        if ($this->tiketTertinggal === '') {
            return;
        }

        $kunci = mb_strtolower(trim($this->tiketTertinggal));

        $this->itinerary = collect($this->itinerary)
            ->reject(fn ($k) => mb_strtolower(trim((string) ($k['destinasi'] ?? ''))) === $kunci)
            ->values()->all();

        $this->tiketTertinggal = '';
        $this->simpanItinerary('Kunjungannya ikut dibuang dari itinerary.');
    }

    public function lupakanTertinggal(): void
    {
        $this->tiketTertinggal = '';
    }

    /* -------------------------------- MARGIN ------------------------------- */

    public function updatedMarginJenis(): void
    {
        /*
         | Angka lama tidak dibawa pindah jenis: "20" persen yang berubah jadi
         | Rp 20 per orang bukan yang dimaksud siapa pun.
         |
         | Belum disimpan di sini. Menyimpan jenis baru dengan nilai kosong
         | membuat harga sesaat jatuh ke modal — dan PDF yang diunduh pada
         | saat itu menawarkan perjalanan tanpa untung. Disimpan begitu
         | angkanya diisi.
         */
        $this->marginNilai = '';
    }

    public function updatedMarginNilai(): void
    {
        $this->simpanMargin();
    }

    /*
    |---------------------------------------------------------------------
    | Kelipatan pembulatan
    |---------------------------------------------------------------------
    |
    | Kotak pilihnya menyimpan PILIHAN, bukan nilainya: ia bisa berisi
    | angka, atau sandi 'lainnya' yang membuka kotak ketik. Nilai yang
    | sebenarnya tetap $pembulatan, dan itulah yang dikirim ke Orcha.
    */
    public const BULAT_LAIN = 'lainnya';

    public string $pilihanBulat = '';

    public string $pembulatanLain = '';

    /** Kelipatan saran dari Orcha; kosong bila Orcha belum mengirimnya. */
    private function saranPembulatan(): array
    {
        return array_map('intval', array_keys($this->katalog['kosakata']['pembulatan'] ?? []));
    }

    /** Menyelaraskan kotak pilih & kotak ketik dengan nilai yang berlaku. */
    private function selaraskanPembulatan(): void
    {
        $saran = $this->saranPembulatan();
        $diDaftar = $saran === [] || in_array($this->pembulatan, $saran, true);

        $this->pilihanBulat = $diDaftar ? (string) $this->pembulatan : self::BULAT_LAIN;
        $this->pembulatanLain = $diDaftar ? '' : $this->keRupiah($this->pembulatan);
    }

    public function updatedPilihanBulat($nilai): void
    {
        /*
         | "Lainnya" belum menyimpan apa pun — ia hanya membuka kotaknya.
         | Menyimpan nilai lama sebagai "pilihan baru" membuat harga sesaat
         | bergeser padahal admin belum memutuskan apa-apa.
         */
        if ((string) $nilai === self::BULAT_LAIN) {
            $this->pembulatanLain = $this->keRupiah($this->pembulatan);

            return;
        }

        $this->pembulatan = max(1, (int) $nilai);
        $this->pembulatanLain = '';
        $this->simpanMargin();
    }

    public function updatedPembulatanLain($nilai): void
    {
        $angka = $this->angkaDari((string) $nilai);

        // Batas yang sama dengan Orcha, dijaga di sini juga supaya galatnya
        // muncul sebagai angka yang dibetulkan, bukan sebagai toast merah.
        $this->pembulatan = max(1, min(1_000_000, $angka));
        $this->pembulatanLain = $this->keRupiah($this->pembulatan);
        $this->simpanMargin();
    }

    public function updatedPembulatan(): void
    {
        $this->simpanMargin();
    }

    private function simpanMargin(): void
    {
        // Dua jenis persen, satu cara membaca angkanya: bilangan bulat,
        // bukan rupiah bertitik.
        $nilai = in_array($this->marginJenis, ['persen', 'persen_harga'], true)
            ? (int) round((float) str_replace(',', '.', $this->marginNilai))
            : $this->angkaDari($this->marginNilai);

        $this->kirimKe('ubah', "/rab/{$this->rabId}", [
            'margin_jenis' => $this->marginJenis,
            'margin_nilai' => $nilai,
            'pembulatan' => $this->pembulatan,
        ]);
    }

    /* ------------------------------ KEPALA RAB ----------------------------- */

    public function ubahStatus(string $status): void
    {
        $this->kirimKe('ubah', "/rab/{$this->rabId}", ['status' => $status], 'Status diubah.');
    }

    public function jadikanPendaftaran(): void
    {
        $this->validate(['paketId' => 'required'], ['paketId.required' => 'Pilih paket induknya dulu.']);

        try {
            $baru = $this->orcha()->kirim("/rab/{$this->rabId}/jadikan-pendaftaran", [
                'travel_package_id' => (int) $this->paketId,
                'abaikan_impas' => $this->abaikanImpas,
            ])['data'] ?? [];
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        \App\Support\HitunganOrcha::lupakanSemua();
        $this->dispatch('orcha-sukses-pindah',
            message: 'Pendaftaran '.($baru['kode'] ?? '').' dibuat dari RAB ini.',
            url: route('admin.orcha.pendaftaran.detail', $baru['id']));
    }

    /**
     * Merakit paket wisata publik dari RAB ini.
     *
     * Sampai sekarang open trip yang sudah lengkap di RAB tetap harus diketik
     * ulang ke borang paket — dua puluhan kolom berikut seluruh itinerary —
     * supaya bisa didaftari lewat halaman publik.
     *
     * Paketnya lahir DRAF, dan layar langsung membawa admin ke borangnya:
     * foto, kuota, dan titik jemput tidak ada di RAB, dan paket yang tayang
     * tanpa ketiganya terlihat rusak di mata calon pelanggan. Mengantarkannya
     * ke sana lebih jujur daripada memberi kabar "berhasil" lalu meninggalkan
     * paket setengah jadi yang tidak kelihatan dari mana pun.
     */
    public function jadikanPaket(): void
    {
        try {
            $baru = $this->orcha()->kirim("/rab/{$this->rabId}/jadikan-paket")['data'] ?? [];
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        \App\Support\HitunganOrcha::lupakanSemua();
        $this->dispatch('orcha-sukses-pindah',
            message: 'Paket dibuat sebagai draf. Lengkapi foto, kuota, dan titik jemputnya, lalu terbitkan.',
            url: route('admin.orcha.paket.ubah', $baru['id'] ?? 0));
    }

    public function render()
    {
        return view('livewire.pages.admin.orcha.rab.susun', ['rab' => $this->dataRab])
            ->layout('livewire.layout.templateindex');
    }
}
