<?php

namespace App\Livewire\Pages\Admin\Orcha\Penyewaan;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemakaiTitipanPemesan;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Livewire\Pages\Admin\Orcha\Concerns\MembacaRekeningTransfer;
use App\Support\NomorWa;
use App\Support\TautanWa;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Mencatat penyewaan yang disepakati lewat telepon atau WhatsApp.
 *
 * Sebelum halaman ini ada, penyewaan HANYA bisa lahir dari borang publik —
 * sehingga admin yang menerima pesanan lewat telepon terpaksa mengisikan
 * borang pelanggan atas namanya. Akibatnya pesanan tercatat dengan alamat IP
 * kantor, kena pembatas laju pengunjung umum, dan pelanggan menerima surel
 * pemesanan yang tidak pernah ia minta.
 *
 * Halaman tersendiri, bukan jendela di atas daftar: isiannya enam belas, dan
 * aturan tiap unit berbeda — ada yang tidak punya tarif per jam, ada yang
 * wajib bersopir. Semuanya perlu ruang untuk dibaca, bukan digulung di kotak
 * setinggi layar.
 *
 * Yang TIDAK dihitung di sini: harga, modal, dan tenggat pengembalian.
 * Ketiganya dihitung Orcha dari rumus unit yang sama dengan borang publik.
 * Menghitungnya ulang di lemon berarti dua rumus sejajar yang suatu saat
 * berbeda jawabannya — dan yang pertama ketahuan biasanya keuntungan yang
 * tidak pernah cocok.
 */
class OrchaSewaBaru extends Component
{
    use MemakaiTitipanPemesan;
    use MemanggilOrcha;
    use MembacaRekeningTransfer;

    /**
     * Tanggal yang diklik di Kalender Kegiatan, lewat ?tanggal=YYYY-MM-DD.
     *
     * Berbeda dari pendaftaran rombongan: sewa TIDAK terikat jadwal
     * keberangkatan mana pun, jadi tanggalnya bisa langsung dipakai apa
     * adanya tanpa harus mencocokkannya dengan apa pun.
     */
    #[Url(as: 'tanggal', except: '')]
    public string $tanggalMulai = '';

    public string $unitId = '';

    public string $transmisi = '';

    public string $satuan = 'hari';

    public $durasi = 1;

    public string $jamMulai = '08:00';

    public string $denganSopir = 'ya';

    public bool $luarKota = false;

    public string $lokasiAntar = '';

    public string $lokasiKembali = '';

    public string $tujuan = '';

    public string $nama = '';

    public string $whatsapp = '';

    public string $email = '';

    public string $catatan = '';

    public string $status = 'baru';

    /** Terisi berarti layarnya sudah berpindah ke kabar berhasil. */
    /**
     * Unit ini sudah dipesan orang lain pada jam yang bertabrakan?
     *
     * Diperiksa saat admin masih MEMILIH, bukan sesudah pesanannya tersimpan.
     * Peringatan yang datang sesudahnya tetap berguna, tapi yang datang
     * sebelum itu masih bisa mengubah keputusan — misalnya memilih unit lain
     * yang memang bebas.
     *
     * Tidak pernah menghalangi tombol Simpan, dan itu bukan kelonggaran:
     * armada di katalog bukan unit milik sendiri melainkan CONTOH. Pesanan
     * kedua pada unit yang sama memang sah — ia cuma perlu dicarikan dari
     * vendor lain. Menolaknya berarti menolak pesanan yang sebenarnya bisa
     * dilayani.
     */
    public array $bentrok = [];

    /**
     * Peringatan yang dibawa balasan Orcha SESUDAH pesanannya tersimpan.
     *
     * Dipisah dari $bentrok: yang itu keadaan saat masih mengisi dan hilang
     * tiap kali jadwalnya diubah; yang ini hasil akhir, dan harus bertahan di
     * kartu "Penyewaan tercatat". Admin bisa saja menekan Simpan tanpa pernah
     * melihat pita di borang — misalnya mengisi tanggalnya terakhir lalu
     * langsung menekan Simpan tanpa memindahkan fokus.
     */
    public array $peringatan = [];

    public array $hasil = [];

    /**
     * Perkiraan biaya dari Orcha: estimasi, rinciannya, dan tenggat kembali.
     *
     * Admin yang menerima telepon SEDANG menyebutkan angka ini. Sebelum ada
     * panel ini ia harus membuka borang publik di tab lain untuk mengetahuinya
     * — atau menebak, lalu dibantah nota yang terbit kemudian.
     *
     * Isinya datang utuh dari Orcha dan TIDAK pernah dihitung di sini: dua
     * rumus sejajar untuk satu angka uang sudah pernah baru ketahuan berbeda
     * berbulan-bulan kemudian di repo ini, lewat keuntungan yang tidak pernah
     * cocok.
     *
     * @var array<string, mixed>
     */
    public array $biaya = [];

    public function mount(): void
    {
        if ($this->tanggalMulai === '') {
            $this->tanggalMulai = now()->toDateString();
        }

        /*
         | ?unit=7 — sama seperti borang publik, yang dibuka dari tombol
         | "Pesan unit ini" di halaman armada.
         |
         | Admin yang sedang melihat satu unit lalu ditelepon untuk unit itu
         | kalau tidak harus mencarinya lagi di kotak pilih berisi seluruh
         | armada, sambil menahan telepon.
         |
         | Dicocokkan dengan daftar armada lebih dulu: id yang diketik
         | sembarang di alamat tidak boleh membuat borangnya memilih unit
         | yang tidak ada, lalu mengirimkannya ke Orcha.
         */
        $unit = (string) request()->query('unit', '');

        if ($unit !== '' && collect($this->daftarUnit())->contains(fn ($u) => (string) ($u['id'] ?? '') === $unit)) {
            $this->unitId = $unit;
            $this->updatedUnitId();
        }
    }

    /**
     * Seluruh unit yang bisa dipilih, apa adanya dari Orcha.
     *
     * Diambil lewat daftar armada, bukan lewat /rujukan: aturan tiap unit —
     * transmisi yang tersedia, boleh-tidaknya lepas kunci, satuan mana yang
     * bertarif — hanya ada di sana, dan tanpanya borang ini cuma bisa
     * menawarkan semua pilihan lalu dibantah Orcha setelah Simpan ditekan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function daftarUnit(): array
    {
        return cache()->remember('orcha.unit-sewa', now()->addMinutes(5), function () {
            return rescue(
                fn () => $this->orcha()->ambil('/kendaraan', ['per_halaman' => 100])['data'] ?? [],
                null,
                false
            );
        }) ?? [];
    }

    /** @return array<string, mixed>|null */
    public function unitTerpilih(): ?array
    {
        if ($this->unitId === '') {
            return null;
        }

        foreach ($this->daftarUnit() as $unit) {
            if ((string) $unit['id'] === $this->unitId) {
                return $unit;
            }
        }

        return null;
    }

    /**
     * Pilihan yang tertinggal dari unit sebelumnya DIBUANG.
     *
     * Tanpa ini, berpindah dari Avanza (Manual & Matic, bertarif per jam) ke
     * bus (Manual saja, tanpa tarif per jam) meninggalkan "Matic" dan "jam"
     * yang masih terpilih — dan Orcha menolaknya setelah Simpan ditekan,
     * dengan galat yang tidak ada hubungannya dengan apa yang baru saja
     * dilakukan admin.
     */
    public function updatedUnitId(): void
    {
        $unit = $this->unitTerpilih();

        if (! $unit) {
            return;
        }

        $transmisi = $unit['transmisi_tersedia'] ?? [];
        if (! in_array($this->transmisi, $transmisi, true)) {
            $this->transmisi = $transmisi[0] ?? '';
        }

        $satuan = $this->satuanTersedia();
        if (! array_key_exists($this->satuan, $satuan)) {
            $this->satuan = array_key_first($satuan) ?? 'hari';
        }

        $this->jepitDurasi();

        // Unit yang tidak boleh lepas kunci dipaksa bersopir di layar juga,
        // bukan cuma ditolak di server: pilihan yang pasti ditolak tidak
        // pantas ditawarkan.
        if (! ($unit['lepas_kunci'] ?? true)) {
            $this->denganSopir = 'ya';
        }

        // Unit berganti, jawabannya berganti.
        $this->periksaBentrok();
    }

    /**
     * Satuan sewa apa adanya dari Orcha: kunci => [label, satuan, maks].
     *
     * Dibaca dari /rujukan, TIDAK disalin ke sini. Batas lamanya (jam 23,
     * paket 12 jam 2, hari 30) adalah aturan harga, dan aturan harga yang
     * ditulis di dua tempat sudah pernah baru ketahuan berbeda
     * berbulan-bulan kemudian di proyek ini.
     *
     * @return array<string, array{label: string, satuan: string, maks: int}>
     */
    public function satuanRinci(): array
    {
        $rinci = [];

        foreach ($this->rujukan('satuan_sewa') as $kunci => $isi) {
            $rinci[$kunci] = is_array($isi)
                ? [
                    'label' => (string) ($isi['label'] ?? $isi['satuan'] ?? $kunci),
                    'satuan' => (string) ($isi['satuan'] ?? 'hari'),
                    'maks' => (int) ($isi['maks'] ?? 30),
                ]
                : ['label' => (string) $isi, 'satuan' => 'hari', 'maks' => 30];
        }

        return $rinci;
    }

    /**
     * Lama sewa terbesar untuk satuan yang sedang dipilih.
     *
     * Terukur sebelum batas ini dipakai: rentang 23 Des 08:00 sampai
     * 24 Des 08:00 berharga Rp 350.000 bila dicatat "Per hari × 1" dan
     * Rp 1.320.000 bila dicatat "Per jam × 24" — rentang yang sama persis,
     * 3,8 kali lipat. Penyewa menelepon menyebut "24 jam" dan admin
     * mengetikkannya apa adanya.
     */
    public function maksDurasi(): int
    {
        return $this->satuanRinci()[$this->satuan]['maks'] ?? 30;
    }

    /** Kata satuannya untuk ditempel di isian lama sewa: jam / hari / × 12 jam. */
    public function kataSatuan(): string
    {
        return $this->satuanRinci()[$this->satuan]['satuan'] ?? 'hari';
    }

    /**
     * Satuan sewa yang benar-benar bertarif untuk unit ini — kunci => label.
     *
     * DISARING lewat daftar satuan Orcha, bukan diambil mentah dari tabel
     * tarif unitnya. Tabel itu memuat lebih dari satuan: 'luar_kota' dan
     * 'sopir_per_hari' adalah biaya yang MENUMPANG pada satuan yang dipilih
     * (ongkos keluar kota, upah sopir per hari), bukan cara menyewa.
     *
     * Dulu seluruh kuncinya ditawarkan, dan akibatnya dua lapis:
     *   1. Kotak Satuan berisi "sopir_per_hari" — kata mesin, lengkap dengan
     *      garis bawahnya, di layar yang dipakai sambil menerima telepon.
     *   2. Memilihnya membuat pesanannya TIDAK BISA DICATAT: Orcha
     *      memvalidasi satuan dengan in:jam,12jam,hari dan membalas 422,
     *      begitu pula pratinjau tenggatnya. Alur macet, bukan cuma kurang
     *      rapi.
     *
     * Labelnya pun dari Orcha ("Per jam", "Paket 12 jam", "Per hari (24
     * jam)"), supaya tidak ada dua daftar kata yang harus dijaga sejajar.
     *
     * @return array<string, string>
     */
    public function satuanTersedia(): array
    {
        $sah = [];

        foreach ($this->satuanRinci() as $kunci => $isi) {
            $sah[$kunci] = (string) ($isi['label'] ?? $kunci);
        }

        /*
         | Orcha tidak terjangkau. Borangnya memang tidak akan bisa disimpan
         | selama itu, tetapi kotak pilih yang KOSONG terbaca sebagai layar
         | yang rusak — dan satu pilihan yang sah lebih jujur daripada nol.
         */
        if ($sah === []) {
            $sah = ['hari' => 'Per hari (24 jam)'];
        }

        /*
         | Luar kota hanya dijual harian — perjalanan ke luar kota tidak
         | selesai dalam dua belas jam. Pilihan lain tidak ditampilkan sama
         | sekali, bukan ditampilkan lalu ditolak: aturan yang tidak terlihat
         | tidak bisa ditebak, dan ini aturan yang sudah berlaku di borang
         | publik.
         */
        if ($this->luarKota) {
            $sah = array_intersect_key($sah, ['hari' => true]) ?: $sah;
        }

        $unit = $this->unitTerpilih();

        if (! $unit) {
            return array_intersect_key($sah, ['hari' => true]) ?: $sah;
        }

        $bertarif = collect($unit['tarif'] ?? [])
            ->filter(fn ($nilai) => filled($nilai))
            ->keys()
            ->all();

        // Urutannya ikut Orcha (jam → 12jam → hari), bukan ikut urutan kolom
        // tarif: yang pertama dipakai sebagai pilihan bawaan saat unitnya
        // berganti.
        return array_intersect_key($sah, array_flip($bertarif))
            ?: array_intersect_key($sah, ['hari' => true])
            ?: $sah;
    }

    public function updatedTanggalMulai(): void
    {
        $this->periksaBentrok();
    }

    public function updatedJamMulai(): void
    {
        $this->periksaBentrok();
    }

    public function updatedSatuan(): void
    {
        $this->jepitDurasi();
        $this->periksaBentrok();
    }

    /**
     * Lama sewa dijepit ke batas satuannya.
     *
     * Dipanggil tiap satuannya berganti, bukan cuma divalidasi saat Simpan:
     * "24" yang bertahan dari satuan jam akan ditolak dengan pesan yang
     * menyebut angka yang tidak pernah dipilih admin — dan sepanjang itu
     * panel perkiraan menggambar harga yang tidak bisa disimpan.
     */
    public function jepitDurasi(): void
    {
        if ((int) $this->durasi > $this->maksDurasi()) {
            $this->durasi = (string) $this->maksDurasi();
        }
    }

    /**
     * Sopir mengubah HARGA, bukan jadwal — dan panel perkiraan harus ikut.
     *
     * Dulu pemicunya cuma yang mengubah jadwal (unit, satuan, durasi, tanggal,
     * jam) karena yang diminta memang cuma peringatan bentrok. Sejak panel
     * biayanya ada, pilihan yang tidak memicu apa-apa meninggalkan angka milik
     * pilihan SEBELUMNYA di layar — dan angka lama yang terlihat masih segar
     * lebih buruk daripada tidak ada angka.
     */
    /**
     * Nomor dirapikan jadi 0812-3456-7890, apa pun cara admin menuliskannya.
     *
     * Bentuk bakunya milik Orcha (App\Support\NomorTelepon di sana, dan
     * sejak sekarang controller-nya yang merapikan saat menyimpan). Yang
     * dikerjakan di sini cuma menampilkannya lebih awal: admin membaca nomor
     * yang sama dengan yang dibacakan penyewa, dan salah ketik terlihat
     * sebelum Simpan ditekan, bukan sesudah.
     */
    public function updatedWhatsapp(): void
    {
        $this->whatsapp = NomorWa::rapi($this->whatsapp);
    }

    public function updatedDenganSopir(): void
    {
        $this->periksaBentrok();
    }

    public function updatedLuarKota(): void
    {
        /*
         | Luar kota hanya dijual harian — aturan yang sudah berlaku di borang
         | publik, bukan aturan baru. Satuannya dipindahkan, bukan dibiarkan
         | lalu ditolak: admin tidak bisa menebak aturan yang tidak terlihat,
         | dan perkiraan "Rp sekian × 3 jam" untuk tarif luar kota yang harian
         | adalah angka yang tidak akan pernah cocok dengan notanya.
         */
        if ($this->luarKota && $this->satuan !== 'hari') {
            $this->satuan = 'hari';
        }

        $this->jepitDurasi();
        $this->periksaBentrok();
    }

    public function updatedDurasi(): void
    {
        $this->periksaBentrok();
    }

    /**
     * Bertanya ke Orcha, bukan menghitung sendiri.
     *
     * Tenggat selesainya ditentukan aturan durasi yang sudah ada di satu
     * tempat (PenyewaanKendaraan::hitungSelesai). Menghitungnya ulang di sini
     * berarti dua rumus sejajar untuk satu tenggat — dan dua rumus sejajar di
     * repo ini sudah pernah baru ketahuan berbeda berbulan-bulan kemudian,
     * lewat keuntungan yang tidak pernah cocok.
     *
     * Gagal menghubungi Orcha = TIDAK ada peringatan, bukan peringatan palsu.
     * Peringatan yang muncul karena jaringan putus akan diabaikan sesudah dua
     * kali, termasuk pada hari ia benar.
     */
    public function periksaBentrok(): void
    {
        $this->bentrok = [];
        $this->biaya = [];

        if (! $this->unitId || ! $this->tanggalMulai || ! $this->jamMulai) {
            return;
        }

        if ((int) $this->durasi < 1) {
            return;
        }

        $jawab = rescue(fn () => $this->orcha()->ambil('/penyewaan/cek-bentrok', [
            'car_id' => (int) $this->unitId,
            'satuan' => $this->satuan,
            'durasi' => (int) $this->durasi,
            'tanggal_mulai' => $this->tanggalMulai,
            'jam_mulai' => $this->jamMulai,

            // Dua pilihan yang mengubah harga. Tanpa keduanya Orcha tetap
            // menjawab, cuma perkiraannya tanpa sopir dan dalam kota — dan
            // itu bukan pesanan yang sedang dicatat.
            'dengan_sopir' => $this->denganSopir === 'ya' ? 1 : 0,
            'luar_kota' => $this->luarKota ? 1 : 0,
        ]), null, false);

        if (($jawab['data']['bentrok'] ?? false) === true) {
            $this->bentrok = $jawab['data'];
        }

        /*
         | Perkiraannya disimpan apa adanya, termasuk saat estimasinya null.
         |
         | null berarti "belum bisa diperkirakan" — satuan yang tidak dijual
         | unit ini — dan itu keterangan yang harus SAMPAI ke layar. Menyaring
         | null di sini membuat panelnya diam seolah Orcha tidak terjangkau,
         | dua keadaan yang menuntut tindakan berbeda.
         */
        if (is_array($jawab['data'] ?? null)) {
            $this->biaya = [
                'estimasi' => $jawab['data']['estimasi'] ?? null,
                'rincian' => $jawab['data']['rincian'] ?? [],
                'sampai' => $jawab['data']['sampai'] ?? null,
            ];
        }
    }

    public function simpan(): void
    {
        $this->galat = '';

        $this->validate([
            'unitId' => 'required',
            'transmisi' => 'required',
            'satuan' => 'required',
            'durasi' => 'required|integer|min:1|max:'.$this->maksDurasi(),
            'tanggalMulai' => 'required|date',
            'jamMulai' => 'required|date_format:H:i',
            'lokasiAntar' => 'required|string|min:4|max:191',
            'nama' => 'required|string|min:3|max:120',
            'whatsapp' => ['required', 'string', 'max:25', fn ($a, $nilai, $gagal) => NomorWa::sah($nilai)
                ? null
                : $gagal('Nomor WhatsApp belum benar. Contoh: 0812-3456-7890.')],

            /*
             | Wajib pada sewa BERSOPIR, sama seperti borang publik dan sama
             | seperti API-nya. Sewa bersopir tanpa tujuan adalah perintah
             | jalan tanpa alamat: lembar serah terima dan sopirnya sama-sama
             | tidak tahu ke mana.
             */
            'tujuan' => [
                Rule::requiredIf(fn () => $this->denganSopir === 'ya'),
                'nullable', 'string', 'min:3', 'max:191',
            ],
            'email' => 'nullable|email|max:150',
            'catatan' => 'nullable|string|max:1000',
        ], [], [
            'unitId' => 'unit',
            'tanggalMulai' => 'tanggal mulai',
            'jamMulai' => 'jam mulai',
            'lokasiAntar' => 'lokasi antar',
            'tujuan' => 'tujuan perjalanan',
            'durasi' => 'lama sewa',
        ]);

        try {
            $balasan = $this->orcha()->kirim('/penyewaan', [
                'car_id' => (int) $this->unitId,
                'nama' => $this->nama,
                'whatsapp' => NomorWa::rapi($this->whatsapp),
                'email' => $this->email ?: null,
                'transmisi' => $this->transmisi,
                'satuan' => $this->satuan,
                'durasi' => (int) $this->durasi,
                'tanggal_mulai' => $this->tanggalMulai,
                'jam_mulai' => $this->jamMulai,
                'dengan_sopir' => $this->denganSopir === 'ya',
                'luar_kota' => $this->luarKota,
                'lokasi_antar' => $this->lokasiAntar,
                'lokasi_kembali' => $this->lokasiKembali ?: null,
                'tujuan' => $this->tujuan ?: null,
                'catatan' => $this->catatan ?: null,
                'status' => $this->status,
            ]);
        } catch (OrchaTidakTerjangkau $e) {
            // Pesannya ditampilkan apa adanya: Orcha kerap sudah menjelaskan
            // sendiri apa yang salah — "Unit ini tidak disewakan dengan satuan
            // jam" jauh lebih berguna daripada "gagal menyimpan".
            $this->galat = $e->getMessage();

            return;
        }

        $this->hasil = $balasan['data'] ?? [];
        $this->peringatan = $balasan['peringatan'] ?? [];
    }

    /* ===================== BANTU BAYAR =====================
     |
     | Telepon belum ditutup saat kartu "Penyewaan tercatat" muncul, dan
     | pertanyaan berikutnya selalu sama: "bayarnya ke mana?". Sebelum ini
     | jawabannya menuntut admin membuka halaman detail di tab lain, atau
     | mengetik nomor rekening dari ingatan — dan satu digit salah di situ
     | memindahkan uang pelanggan ke rekening orang lain.
     |
     | Dua jalur, dan keduanya memang dipakai: transfer biasa untuk yang
     | menanyakan rekening, DOKU untuk yang mau membayar saat itu juga dari
     | ponselnya. Memilih salah satu TIDAK mengunci yang lain — tagihan DOKU
     | yang dibuatkan tidak membatalkan transfer yang terlanjur dikirim.
     */

    /** '' belum memilih, 'transfer', atau 'doku'. */
    public string $bantuCara = '';

    public string $bantuJenis = 'dp';

    public string $bantuNominal = '';

    /** Kode channel DOKU. Kosong = pelanggan memilih sendiri di halaman DOKU. */
    public string $bantuMetode = '';

    /** @var array<string, mixed> */
    public array $tagihanBantu = [];

    /**
     * Berapa termin cicilan yang dipilih admin. 0 = belum memilih.
     *
     * Admin MEMILIH dari yang diizinkan Orcha, tidak pernah mengetik
     * angkanya. Batasnya ditentukan dua hal sekaligus — harga pesanan dan
     * jarak sampai unit diserahkan — dan keduanya hidup di Orcha.
     */
    public int $cicilanTermin = 0;

    /** @var array<string, mixed>|null Jawaban /angsuran, dibaca sekali per daur. */
    private ?array $cicilanTersimpan = null;

    public function pilihCara(string $cara): void
    {
        // Ditekan lagi = ditutup. Panel yang hanya bisa dibuka memaksa admin
        // menggulir melewatinya setiap kali ia salah tekan.
        $this->bantuCara = $this->bantuCara === $cara ? '' : $cara;
        $this->resetValidation();
    }

    /*
     |--------------------------------------------------------------------------
     | Titipan saldo penyewa, di layar yang mencatat pesanannya
     |--------------------------------------------------------------------------
     |
     | Diminta pemilik proyek 30 Des 2026 ("pasang juga di catat sewa dan
     | daftarkan"), sesudah pitanya terpasang di kedua halaman Bantu Bayar.
     |
     | Di sini pesanannya BARU SAJA tersimpan, dan justru itu saatnya: kartu
     | "Yang ditagih" dan pesan WhatsApp-nya terbit di layar yang sama, admin
     | masih memegang telepon, dan angka yang ia sebut di detik itu yang
     | dipegang penyewa. Pita yang baru muncul di halaman Bantu Bayar berarti
     | admin harus pindah layar dulu untuk tahu — dan kalau ia tidak pindah,
     | yang tersebut uang muka penuh atas orang yang uangnya sudah ada di kas.
     |
     | Pita, kalimat, dan tombolnya di MemakaiTitipanPemesan, satu berkas
     | bersama tiga layar lain. Yang tinggal di sini cuma dari mana angkanya
     | dibaca, dan apa yang dikerjakan sesudah titipannya dipakai.
     */

    protected function jalurPakaiTitipan(): string
    {
        return "/penyewaan/{$this->hasil['id']}/pakai-saldo";
    }

    protected function jenisDitagihSekarang(): string
    {
        return $this->bantuJenis;
    }

    /** Orang yang membayar di layar ini MENYEWA, dan sisa halamannya menyebutnya begitu. */
    public function sebutanPemilikTitipan(): string
    {
        return 'Penyewa';
    }

    /**
     * Titipannya datang dari jawaban POST /penyewaan — bukan dari GET susulan.
     *
     * Orcha membalasnya di situ sejak 30 Des 2026 justru supaya layar ini
     * tidak perlu satu perjalanan jaringan lagi: pertanyaannya lahir dari
     * perbuatan yang baru saja selesai, dan satu jeda tambahan di layar yang
     * dipakai sambil menelepon adalah jeda yang terlihat.
     *
     * @return array<string, mixed>
     */
    public function titipanPemesan(): array
    {
        return (array) ($this->hasil['saldo_pemesan'] ?? []);
    }

    /** @return array<string, mixed> */
    protected function tagihanSekarang(): array
    {
        return $this->tagihan();
    }

    /**
     * Angka di layar ikut maju sesudah titipannya dipakai.
     *
     * Layar ini tidak pernah memuat ulang apa pun — seluruh angkanya berasal
     * dari jawaban penyimpanan tadi. Tanpa pembacaan ulang ini tombolnya
     * bekerja di server sementara kartu "Yang ditagih" tetap menyebut uang
     * muka penuh, dan admin membacakan angka yang sudah tidak berlaku.
     *
     * Kegagalannya DIAM, seperti cicilan(): titipannya sudah terpakai di
     * Orcha, dan pita merah di kepala layar ini berarti "pesanannya gagal
     * disimpan" — kalimat yang membuat admin mencatat ulang pesanan yang
     * sudah ada.
     */
    protected function sesudahTitipanDipakai(): void
    {
        if (empty($this->hasil['id'])) {
            return;
        }

        try {
            $baru = (array) ($this->orcha()->ambil("/penyewaan/{$this->hasil['id']}")['data'] ?? []);
        } catch (OrchaTidakTerjangkau) {
            return;
        }

        // Ditimpa per kunci, bukan diganti seluruhnya: jawaban penyimpanan
        // membawa hal yang show() tidak punya, dan membuangnya berarti
        // peringatan bentrok unit lenyap karena sebuah tombol titipan.
        $this->hasil = $baru + $this->hasil;

        // Cicilan ikut berubah artinya: titipan yang menutup seluruh tagihan
        // membuat pesanan ini tidak bisa diangsur lagi.
        $this->cicilanTersimpan = null;
    }

    /**
     * Posisi tagihan pesanan yang baru tercatat, APA ADANYA dari Orcha.
     *
     * Termasuk uang mukanya: Orcha menghitungnya 30% dari total
     * (orcha.pembayaran.dp_persen) — angka yang sama dengan pendaftaran
     * trip. Lemon TIDAK menghitungnya sendiri; dua tempat yang menghitung
     * uang muka adalah dua tempat yang bisa berbeda, dan yang membacakannya
     * lewat telepon tidak punya cara tahu mana yang benar.
     *
     * @return array<string, mixed>
     */
    public function tagihan(): array
    {
        return (array) ($this->hasil['tagihan'] ?? []);
    }

    /**
     * Keadaan cicilan pesanan ini menurut Orcha: boleh atau tidak, berapa
     * kali, berapa nominal tiap terminnya, dan alasannya bila tidak boleh.
     *
     * Syaratnya TIDAK diketik di lemon. Ambang satu juta hidup di
     * orcha.pembayaran.angsuran.tangga, dan ambang kedua yang disalin ke
     * sini akan ketinggalan diubah — yang membacanya lalu menjanjikan
     * cicilan untuk pesanan yang ditolak servernya sendiri.
     *
     * @return array<string, mixed>
     */
    public function cicilan(): array
    {
        if (empty($this->hasil['id'])) {
            return [];
        }

        /*
         | ambil() langsung, BUKAN muat().
         |
         | muat() menuliskan kegagalannya ke $this->galat — pita merah besar
         | di kepala layar ini, yang artinya "pesanannya gagal disimpan".
         | Pesanannya justru sudah tersimpan; yang gagal cuma pertanyaan
         | tambahan tentang cicilan. Pita yang berbohong tentang hal sebesar
         | itu membuat admin mencatat ulang pesanan yang sudah ada.
         */
        try {
            return $this->cicilanTersimpan = (array) ($this->orcha()->ambil(
                "/penyewaan/{$this->hasil['id']}/angsuran"
            )['data'] ?? []);
        } catch (OrchaTidakTerjangkau) {
            /*
             | GAGAL BERTANYA bukan "tidak boleh", dan bedanya harus terbaca.
             |
             | Sebelum ini kegagalan memulangkan array kosong — sama persis
             | dengan jawaban yang belum pernah diminta. Akibatnya di layar:
             | pilihan "Cicilan" hilang DAN kalimat alasannya ikut hilang, jadi
             | yang terlihat admin cuma pilihan yang lenyap tanpa sebab. Ia lalu
             | menyimpulkan cicilan tidak mungkin untuk pesanan itu — padahal
             | Orcha cuma tidak terjawab sedetik, dan memuat ulang halamannya
             | sudah cukup. Dilaporkan pemilik proyek 22 Des 2026: "ketika
             | memilih transfer termin nya juga tidak muncul", pada pesanan yang
             | ketika diperiksa ternyata BOLEH diangsur 2x.
             |
             | Penandanya kunci sendiri, bukan nilai palsu pada boleh_diangsur:
             | menawarkan cicilan yang servernya belum tentu izinkan membuat
             | admin menjanjikan sesuatu di telepon yang bisa ditolak semenit
             | kemudian.
             */
            return $this->cicilanTersimpan = ['gagal' => true];
        }
    }

    /** Rencana cicilan yang sedang berlaku, kalau ada. */
    public function rencanaCicilan(): ?array
    {
        return $this->cicilan()['rencana'] ?? null;
    }

    public function bolehDicicil(): bool
    {
        return (bool) ($this->cicilan()['boleh_diangsur'] ?? false);
    }

    /**
     * Berapa yang akan ditagih dengan pilihan sekarang, dalam rupiah.
     *
     * null berarti angkanya belum bisa disebut — admin yang mengetik
     * sendiri, atau rencana cicilannya belum dibuat. Angka yang DIKARANG
     * untuk mengisi tempat kosong jauh lebih mahal daripada tanda pisah:
     * ia dibacakan lewat telepon dan jadi janji.
     */
    public function nominalDitagih(): ?int
    {
        $tagihan = $this->tagihan();

        return match ($this->bantuJenis) {
            // Lewat satu pintu bersama kedua layar Bantu Bayar. Untuk sewa
            // yang BARU angkanya sama saja — belum ada uang masuk — dan itu
            // justru gunanya: rumus yang bercabang per layar menyimpang
            // begitu salah satunya diperbaiki.
            'dp' => $this->nominalUangMuka($tagihan),
            'pelunasan' => isset($tagihan['sisa']) ? (int) $tagihan['sisa'] : null,
            'cicilan' => isset($this->rencanaCicilan()['termin'][0]['nominal'])
                ? (int) $this->rencanaCicilan()['termin'][0]['nominal']
                : null,
            // Yang diketik admin sendiri ikut disebut di pesan WhatsApp —
            // itu gunanya ia mengetiknya. Di bawah seribu dianggap belum
            // selesai mengetik, bukan angka.
            'sebagian' => ($n = (int) preg_replace('/\D/', '', $this->bantuNominal)) >= 1000 ? $n : null,
            default => null,
        };
    }

    /**
     * Nominal yang akan ditagih, sudah berbentuk rupiah.
     *
     * Kalau belum bisa disebut, yang keluar KALIMAT — bukan tanda pisah.
     * Kotak berjudul "Nominalnya" yang isinya satu garis adalah petak kosong
     * yang terbaca sebagai layar rusak, dan admin yang melihatnya menekan
     * tombolnya lagi untuk "memperbaiki". Kalimatnya menyebut langkah yang
     * kurang, jadi ia tahu apa yang harus dilakukannya.
     */
    public function nominalDitagihTeks(): string
    {
        $nominal = $this->nominalDitagih();

        if ($nominal !== null) {
            return 'Rp '.number_format($nominal, 0, ',', '.');
        }

        return match ($this->bantuJenis) {
            'cicilan' => 'setelah rencananya dibuat',
            /*
             | 'sebagian' TIDAK punya kalimatnya sendiri lagi, dan itu
             | disengaja: kartu "Nominalnya" pada jenis itu berisi KOTAK
             | ISIANNYA, bukan kalimat. Kalimat lama "sebutkan di bawah"
             | menunjuk medan terpisah yang sudah tidak ada — petunjuk yang
             | menyuruh melihat ke tempat kosong.
             |
             | Nilai '—' di bawah karena itu tidak pernah sampai ke layar
             | untuk jenis ini; yang menjaganya penjaga di OrchaSewaBaruTest,
             | bukan kebetulan. Metodenya tetap dipakai jenis itu lewat jalan
             | lain: begitu nominalnya diisi, cabang di atas sudah memulangkan
             | "Rp …" sebelum match ini tersentuh.
             */
            default => '—',
        };
    }

    /**
     * Keempat pilihan "Yang ditagih sekarang", berikut angkanya.
     *
     * Dipindah ke sini dari kotak pilih di Blade pada 23 Des 2026, atas
     * keluhan pemilik proyek: "perbaiki tampilan nya supaya lebih rapi,
     * menarik, dan clean. pastikan tidak ada space kosong". Kotak pilih
     * selebar 750px yang isinya dua puluh huruf adalah lubang, dan lubang
     * itu tidak bisa ditutup dengan mengecilkan kotaknya — mengecilkannya
     * memindahkan lubangnya ke kanan. Yang menutupnya: mengisi lebar itu
     * dengan keempat pilihannya sekaligus.
     *
     * Dan itu bukan cuma soal rapi. Admin sedang menelepon; pilihan yang
     * tersembunyi di balik kotak harus DIBUKA dulu untuk dibacakan, satu
     * per satu, sambil penyewa menunggu di saluran.
     *
     * Angkanya DARI ORCHA, tidak dihitung di sini — sama dengan alasan
     * nominalDitagih(): salinan kedua aturan 30% akan ketinggalan diubah.
     *
     * @return list<array{nilai: string, judul: string, ket: string, aria: string}>
     */
    public function pilihanJenis(): array
    {
        $tagihan = $this->tagihan();
        $cicilan = $this->cicilan();

        $rupiah = fn (int $n): string => 'Rp '.number_format($n, 0, ',', '.');

        /*
         | Keterangan uang muka: persennya DAN nominalnya, karena penyewa
         | menanyakan keduanya dan yang satu tidak bisa diperiksa tanpa yang
         | lain. Kalau Orcha tidak mengirim salah satunya, yang ada saja yang
         | disebut — keterangan kosong membuat pilnya tinggi sendiri.
         */
        // Dirakit MemakaiTitipanPemesan::ketUangMuka(): sejak titipan bisa
        // dipakai dari layar ini, "30% — Rp 1.500.000" bisa membantah kartu
        // nominal di sebelahnya, yang menyebut kekurangannya.
        $dpKet = $this->ketUangMuka();

        $pilihan = [
            [
                'nilai' => 'dp',
                'judul' => 'Uang muka (DP)',
                'ket' => $dpKet !== '' ? $dpKet : 'dibayar di muka',
            ],
            [
                'nilai' => 'pelunasan',
                'judul' => 'Pelunasan',
                /*
                 | "Rp 5.000.000" saja, tanpa "seluruhnya": judulnya sudah
                 | mengatakan itu, dan kata yang mengulang judul memakan
                 | lebar yang dibutuhkan pil uang muka di sebelahnya —
                 | terukur, "Uang muka (DP)" pecah dua baris karenanya.
                 */
                'ket' => isset($tagihan['sisa'])
                    ? $rupiah((int) $tagihan['sisa'])
                    : 'seluruhnya',
            ],
        ];

        // Cicilan hanya kalau Orcha mengizinkan. Pilihan yang ditawarkan lalu
        // ditolak servernya sendiri membuat admin menjanjikan sesuatu di
        // telepon yang tidak bisa ia tepati semenit kemudian.
        if ($cicilan['boleh_diangsur'] ?? false) {
            $pilihan[] = ['nilai' => 'cicilan', 'judul' => 'Cicilan', 'ket' => 'dibayar bertahap'];
        }

        /*
         | "saya sebutkan", bukan "angkanya saya sebutkan".
         |
         | Terukur, bukan selera: keempat pil berbagi +-530px di meja, dan
         | keterangan terpanjanglah yang menentukan apakah SEMUANYA muat
         | sebaris. Dengan "angkanya" di depan, total lebar alaminya 543px —
         | lewat 13px, dan keempat keterangan pecah dua baris karenanya,
         | termasuk "Rp 5.000.000" yang jadi "Rp" lalu "5.000.000".
         | Tanpa kata itu totalnya 491px dan keempatnya muat sebaris.
         | Judulnya sudah mengatakan apa yang disebutkan.
         */
        $pilihan[] = ['nilai' => 'sebagian', 'judul' => 'Sebagian', 'ket' => 'saya sebutkan'];

        /*
         | aria-label memuat kalimat UTUHNYA.
         |
         | Judul dan keterangannya terpisah dua baris supaya terbaca sekilas,
         | dan pembaca layar yang mengeja keduanya tanpa jeda menghasilkan
         | "Cicilan dibayar bertahap" — kalimat yang bisa terdengar seperti
         | pernyataan, bukan pilihan. Tanda pisahnya mengembalikan jedanya.
         */
        return array_map(
            fn (array $p): array => $p + ['aria' => $p['judul'].' — '.$p['ket']],
            $pilihan
        );
    }

    /**
     * Admin memilih berapa termin — dan itu SEKALIGUS memilih cicilan.
     *
     * Sejak 22 Des 2026 pilihan terminnya terbit BEGITU Orcha mengizinkan,
     * tanpa menunggu "Cicilan" dipilih di kotak "Yang ditagih sekarang".
     * Permintaan pemilik proyek, dan sebabnya terbaca di telepon: penyewa
     * yang mendengar totalnya langsung bertanya "bisa dicicil tidak", dan
     * admin yang harus membuka kotak pilih dulu untuk tahu jawabannya
     * menjawab "sebentar ya" pada pertanyaan yang layarnya sudah tahu.
     *
     * Karena kotak pilihnya tidak lagi tersentuh lebih dulu, menekan
     * terminnya harus ikut memindahkannya. Tanpa baris itu layarnya
     * menawarkan jadwal 3x sambil tetap menulis "Nominalnya: uang muka" —
     * dua jawaban berbeda untuk satu pertanyaan, di layar yang sama.
     */
    public function pilihTermin(int $termin): void
    {
        $this->cicilanTermin = $termin;
        $this->bantuJenis = 'cicilan';
    }

    /**
     * Terbitkan rencana cicilannya di Orcha.
     *
     * Jumlah terminnya tetap diperiksa Orcha, bukan hanya di sini: batasnya
     * bergantung pada tanggal mulai sewa, dan tanggal itu bisa berubah
     * antara layar dibuka dan tombol ditekan.
     */
    public function buatRencanaCicilan(): void
    {
        if (empty($this->hasil['id'])) {
            return;
        }

        if ($this->cicilanTermin < 2) {
            $this->dispatch('toast-error', message: 'Pilih dulu berapa kali cicilannya.');

            return;
        }

        try {
            $jawaban = $this->orcha()->kirim(
                "/penyewaan/{$this->hasil['id']}/angsuran",
                ['jumlah_termin' => $this->cicilanTermin],
            );
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        // Dibaca ulang dari Orcha, bukan ditambal dari jawaban POST: yang
        // dipakai layar ini bukan cuma rencananya melainkan posisi tiap
        // termin terhadap uang yang sudah masuk, dan itu dihitung di sana.
        $this->cicilanTersimpan = null;

        // Rencananya jadi; yang ditagih sekarang termin pertamanya. Tombol
        // ini bisa ditekan tanpa kotak pilihnya pernah disentuh, jadi
        // pemindahannya di sini juga — bukan cuma di pilihTermin().
        $this->bantuJenis = 'cicilan';

        $this->dispatch('order-updated', message: $jawaban['pesan'] ?? 'Rencana cicilan dibuat.');
    }

    /**
     * Pesan siap kirim berisi rekeningnya.
     *
     * Disusun di sini, bukan diketik admin: nomor rekening yang diketik ulang
     * tiap percakapan adalah nomor yang cepat atau lambat salah satu
     * digitnya.
     */
    public function pesanTransfer(): string
    {
        $rekening = $this->rekeningTransfer();

        if ($rekening === []) {
            return '';
        }

        $baris = [
            'Halo '.($this->hasil['nama'] ?? '').', pesanan sewa '
                .($this->hasil['nama_kendaraan'] ?? 'kendaraan').' sudah kami catat'
                .(($this->hasil['kode'] ?? null) ? ' dengan kode '.$this->hasil['kode'] : '').'.',
            '',
            'Pembayarannya bisa ditransfer ke:',
            $rekening['bank'],
            $rekening['nomor'],
            'a.n. '.$rekening['atas_nama'],
        ];

        /*
         | Angkanya disebut sebagai PERKIRAAN, bukan sebagai tagihan.
         |
         | Yang dihitung Orcha di layar sebelumnya memang perkiraan — belum
         | termasuk BBM, tol, parkir, dan tiket masuk. Menyebutnya "total yang
         | harus ditransfer" lewat WhatsApp membuat selisih di akhir sewa jadi
         | tuduhan menaikkan harga, dan yang menanggungnya admin yang sama.
         */
        /*
         | Yang ditagih SEKARANG disebut lebih dulu, baru perkiraan totalnya.
         |
         | Sebelum ini pesannya cuma menyebut total, dan admin yang sudah
         | menyepakati "DP dulu ya" lewat telepon mengirim angka penuh —
         | penyewa lalu mentransfer seluruhnya atau, lebih sering, tidak
         | mentransfer sama sekali karena uangnya belum ada. Uang muka yang
         | tidak pernah disebut angkanya bukan uang muka, cuma istilah.
         |
         | Angkanya dari Orcha (30% dari total, orcha.pembayaran.dp_persen),
         | tidak dihitung di sini.
         */
        $ditagih = $this->nominalDitagih();

        if ($ditagih !== null) {
            $baris[] = '';
            /*
             | Uang muka dan pelunasan lewat kalimat BERSAMA empat layar
             | (MemakaiTitipanPemesan), cicilan tetap di sini.
             |
             | Yang dibetulkan kalimat uang mukanya. Bentuk lamanya satu
             | kalimat — "Uang mukanya 30% = Rp 1.000.000" — dan itu salah
             | begitu titipan ikut membantu: angkanya memang benar, tetapi ia
             | KEKURANGAN uang muka, bukan 30% dari apa pun. Yang membacanya
             | penyewa, dan ia tidak punya cara memeriksanya.
             |
             | Cicilan tidak ikut karena kalimatnya memang beda di sini:
             | rencananya baru dibuat, jadi yang disebut termin PERTAMA.
             */
            $baris[] = match ($this->bantuJenis) {
                'cicilan' => 'Cicilan pertamanya '.$this->nominalDitagihTeks().'.',
                default => $this->kalimatNominalDitransfer($this->nominalDitagihTeks()),
            };
        }

        if (! empty($this->hasil['estimasi_biaya'])) {
            $baris[] = '';
            $baris[] = 'Perkiraan totalnya Rp '
                .number_format((float) $this->hasil['estimasi_biaya'], 0, ',', '.')
                .'. Nominal pastinya kami konfirmasi setelah unitnya dipastikan.';
        }

        $baris[] = '';
        $baris[] = 'Setelah transfer, mohon kirimkan buktinya ke nomor ini ya. Terima kasih.';

        return implode("\n", $baris);
    }

    public function tautanWa(string $pesan): string
    {
        return TautanWa::kirim($this->hasil['whatsapp'] ?? null, $pesan);
    }

    /**
     * Minta Orcha membuatkan halaman bayarnya.
     *
     * Nominal dan kode uniknya dihitung Orcha. Lemon tidak pernah menghitung
     * uang sendiri — dua mesin yang menghitung angka yang sama adalah dua
     * angka yang bisa berbeda.
     */
    public function buatkanTagihan(): void
    {
        if (empty($this->hasil['id'])) {
            return;
        }

        $this->validate([
            'bantuJenis' => 'required|in:dp,pelunasan,cicilan,sebagian',
        ], [], ['bantuJenis' => 'yang ditagih']);

        /*
         | 'cicilan' di layar, 'angsuran' di Orcha.
         |
         | Kata layarnya sengaja berbeda: yang dibaca admin dan dibacakannya
         | lewat telepon adalah kata yang dipakai penyewa, dan tidak ada
         | penyewa yang bertanya "boleh diangsur?". Nama jenis di API tidak
         | ikut diganti — itu nama yang sama dengan jalur trip, dan
         | menggantinya berarti migrasi tanpa menambah satu pun kejelasan.
         */
        $jenis = $this->bantuJenis === 'cicilan' ? 'angsuran' : $this->bantuJenis;

        /*
         | Tanpa rencana, tidak ada termin yang bisa ditagih — Orcha menjawab
         | "Tidak ada tagihan yang bisa dibayar untuk pilihan itu", kalimat
         | yang tidak memberi tahu admin apa yang harus ia lakukan. Yang di
         | sini menyebut langkahnya.
         */
        if ($jenis === 'angsuran' && ! $this->rencanaCicilan()) {
            $this->dispatch('toast-error', message: 'Buat dulu rencana cicilannya — tagihan per termin baru ada setelah itu.');

            return;
        }

        $isi = ['jenis' => $jenis];

        if ($this->bantuJenis === 'sebagian') {
            $nominal = (int) preg_replace('/\D/', '', $this->bantuNominal);

            /*
             | Dijaga DI SINI juga, walau Orcha menolaknya sendiri.
             |
             | Penolakan Orcha datang sebagai toast sesudah satu perjalanan
             | jaringan, dan admin yang sedang berbicara di telepon membacanya
             | sebagai "sistemnya bermasalah". Yang di sini menempel pada
             | isiannya dan muncul sebelum ada yang menunggu.
             */
            if ($nominal < 1000) {
                $this->addError('bantuNominal', 'Sebutkan berapa yang ditagih, minimal Rp 1.000.');

                return;
            }

            $isi['nominal'] = $nominal;
        }

        if ($this->bantuMetode !== '') {
            $isi['metode'] = $this->bantuMetode;
        }

        try {
            $hasil = $this->orcha()->kirim("/penyewaan/{$this->hasil['id']}/bayar-doku", $isi);
        } catch (OrchaTidakTerjangkau $e) {
            // Panelnya TETAP terbuka: ditutup, admin kehilangan pilihan yang
            // baru saja ia sepakati lewat telepon.
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        $this->tagihanBantu = $hasil['data'] ?? [];
    }

    /** Mencatat satu lagi tanpa mengetik ulang keterangan unitnya. */
    public function lagi(): void
    {
        $this->hasil = [];
        $this->peringatan = [];
        $this->tagihanBantu = [];
        $this->bantuCara = '';
        $this->bantuMetode = '';
        $this->bantuNominal = '';
        $this->bantuJenis = 'dp';
        // Rencana cicilan milik pesanan yang TADI. Dibawa ke pesanan
        // berikutnya, admin melihat jadwal milik orang lain di layar yang
        // judulnya nama penyewa baru.
        $this->cicilanTermin = 0;
        $this->cicilanTersimpan = null;
        $this->reset(['nama', 'whatsapp', 'email', 'catatan', 'tujuan', 'lokasiKembali']);
        $this->status = 'baru';

        // Dihitung ulang, bukan dikosongkan: unit dan jadwalnya memang masih
        // terisi — itu gunanya "Catat satu lagi" — jadi panel yang mendadak
        // kosong di sebelahnya terbaca sebagai layar yang rusak.
        $this->periksaBentrok();
    }

    public function render()
    {
        /*
         | Saran jenis dibaca ULANG kalau titipan baru saja dipakai —
         | penandanya dipasang MemakaiTitipanPemesan::pakaiTitipan().
         |
         | jenis_disarankan dari Orcha cuma pernah berisi 'dp' atau
         | 'pelunasan', dan keduanya nama pil yang sah di layar ini.
         */
        if ($saran = $this->saranJenisSesudahTitipan()) {
            $this->bantuJenis = $saran;
        }

        return view('livewire.pages.admin.orcha.penyewaan.sewa-baru', [
            'daftarUnit' => $this->daftarUnit(),
            'unit' => $this->unitTerpilih(),
            'satuanPilihan' => $this->satuanTersedia(),
            'maksDurasi' => $this->maksDurasi(),
            'kataSatuan' => $this->kataSatuan(),
            'daftarStatus' => $this->rujukan('status_penyewaan'),
            'rekening' => $this->rekeningTransfer(),
            'dokuHidup' => $this->dokuHidup(),
            'metodeDoku' => $this->metodeDoku(),
            'tagihan' => $this->tagihan(),
            'cicilan' => $this->cicilan(),
        ])->layout('livewire.layout.templateindex');
    }
}
