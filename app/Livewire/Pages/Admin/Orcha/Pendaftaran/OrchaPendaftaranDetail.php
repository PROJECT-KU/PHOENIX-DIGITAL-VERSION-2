<?php

namespace App\Livewire\Pages\Admin\Orcha\Pendaftaran;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\IsianRupiah;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Models\User;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Satu pelanggan, selengkapnya.
 *
 * Daftar pendaftaran menjawab "siapa saja yang mendaftar"; halaman ini
 * menjawab pertanyaan yang muncul setelahnya, dan hampir selalu datang
 * bersamaan lewat WhatsApp: sudah bayar berapa, siapa saja yang ikut dan
 * dijemput di mana, riwayat kesehatannya sudah lengkap belum, serta apakah
 * ada pengajuan pembatalan. Sebelumnya jawabannya tersebar di empat menu.
 */
class OrchaPendaftaranDetail extends Component
{
    use IsianRupiah, MemanggilOrcha, WithFileUploads;

    public int $pendaftaranId;

    /** Surat pernyataan yang sudah ditandatangani, dipindai atau difoto. */
    public $suratTtd;

    public array $data = [];

    /**
     * Formulir pencatatan pembayaran yang diterima admin sendiri.
     *
     * Private trip dan study tour tidak lewat formulir konfirmasi publik.
     * Panitia mentransfer lalu mengabari lewat WhatsApp, kadang cuma dengan
     * kalimat "sudah ditransfer ya" tanpa tangkapan layar. Yang memastikan
     * uangnya benar-benar masuk adalah admin yang membuka mutasi rekening.
     *
     * Sebelum ini pemeriksaan itu tidak punya tempat pulang: uangnya sudah
     * diterima tetapi statusnya tertahan di "Baru", formulir kesehatannya
     * tetap tertutup, dan laporan keuangan menyebut nol.
     */
    public bool $bukaBayar = false;

    public array $bayar = [];

    /**
     * Tangkapan layar mutasi rekening; BOLEH kosong.
     *
     * Bedanya dengan formulir publik: di sana bukti wajib karena tanpa gambar
     * tidak ada yang bisa dicek. Di sini yang mencatat justru orang yang sudah
     * mengecek — dan sebagian panitia memang cuma menulis "sudah ditransfer
     * ya" tanpa tangkapan layar apa pun.
     *
     * Mewajibkannya berarti pembayaran yang nyata tidak bisa dicatat karena
     * kurang sebuah gambar, dan yang terjadi berikutnya bukan admin mengejar
     * gambarnya melainkan pembayarannya tidak dicatat sama sekali.
     */
    public $buktiBayar;

    /**
     * Membantu pelanggan membayar lewat gerbang, dari sisi admin.
     *
     * Pasangan dari $bukaBayar di atas, dan arahnya berlawanan. Yang itu
     * MENCATAT uang yang sudah masuk lewat transfer manual; yang ini membuka
     * jalan supaya uangnya masuk sendiri — tidak ada mutasi rekening yang
     * perlu dicocokkan siapa pun belakangan.
     *
     * Yang sebenarnya terjadi hari ini: pelanggan bertanya lewat WhatsApp,
     * admin menjawab "mau bayar lewat apa?", lalu menyuruhnya membuka situs
     * dan menekan tombol bayar sendiri. Dua langkah terakhir itu yang paling
     * sering berhenti di tengah — orang yang sudah siap membayar diminta
     * mencari halaman, mengetik kode pesanan, lalu memilih ulang channel yang
     * baru saja ia sebutkan.
     */
    public bool $bukaBantu = false;

    public string $bantuJenis = 'dp';

    /**
     * Channel yang dikunci. Kosong = pelanggan memilih sendiri di halaman DOKU.
     *
     * Dibiarkan boleh kosong dengan sengaja: yang menjawab "terserah" atau
     * belum memutuskan tetap harus bisa dibuatkan tagihan.
     */
    public string $bantuMetode = '';

    /**
     * Nominal untuk jenis 'sebagian' — bertitik, seperti isian uang lain.
     *
     * Dipakai saat panitia menyebut angkanya sendiri ("dua juta dulu, sisanya
     * minggu depan"). dp, pelunasan, dan angsuran TIDAK memakainya: ketiga
     * angka itu dihitung Orcha, dan mengizinkan admin mengetik ulang di
     * sini berarti dua jawaban untuk satu pertanyaan — yang disebutkan ke
     * pelanggan lewat WhatsApp belum tentu yang muncul di halaman bayarnya.
     */
    public string $bantuNominal = '';

    /** Tagihan yang sedang dipegang layar: tautan, nominal, dan kapan matinya. */
    public array $tagihanDoku = [];

    /**
     * Tagihannya sudah ada SEBELUM layar ini dibuka, bukan baru dibuat.
     *
     * Bedanya harus terbaca, dan bukan demi kerapian. Panel yang sama persis
     * berarti dua hal yang berbeda: "ini yang baru saja saya buat, kirim
     * sekarang" dan "ini yang tadi sudah dibuat dan mungkin sudah terkirim".
     * Admin yang tidak bisa membedakannya akan mengirimkan tautan yang sama
     * dua kali ke orang yang sama — dan orang itu bertanya mana yang benar.
     */
    public bool $tagihanDokuTersimpan = false;

    /**
     * Jejak pendaftaran ini, dibuka atas permintaan.
     *
     * Pertanyaan "siapa yang mengubah ini, dan kapan" sampai sekarang dijawab
     * dengan berpindah ke layar Jejak Audit lalu MENCARI kodenya — dan
     * pencarian bebas itu ikut menjaring baris milik pendaftaran lain yang
     * kebetulan menyebut kode ini di kalimatnya.
     *
     * Ditutup secara bawaan, dan itu bukan kehati-hatian berlebih: halaman ini
     * sudah memanggil Orcha untuk datanya, dan satu panggilan lagi pada setiap
     * penggambaran membuat seluruh layar menunggu sesuatu yang biasanya tidak
     * dibaca siapa pun.
     */
    public bool $bukaRiwayat = false;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $riwayatMuat = null;

    /**
     * Formulirnya diminta terbuka lewat ?bayar=1.
     *
     * Dipakai lembar serah terima di Daftarkan Rombongan: DP study tour
     * hampir selalu ditransfer di hari rombongannya didaftarkan — sering
     * sebelum admin menutup layarnya — dan sebelum ini mencatatnya berarti
     * mencari pendaftaran yang baru saja dibuat di daftar, membukanya, lalu
     * menekan satu tombol lagi.
     *
     * Sengaja TIDAK publik: ini permintaan sekali pakai milik permintaan HTTP
     * pertama. Dijadikan properti Livewire, ia bertahan dan formulirnya
     * terbuka sendiri lagi setiap kali admin menutupnya.
     */
    private bool $mintaFormulirBayar = false;

    /**
     * Tagihan DOKU yang masih hidup diminta dipulihkan — sekali, saat dibuka.
     *
     * Sengaja TIDAK publik, dengan alasan yang sama seperti
     * $mintaFormulirBayar di atas dan satu alasan tambahan yang lebih keras:
     * dipulihkan pada SETIAP permintaan Livewire, panel ini terbuka sendiri
     * lagi tiap kali admin menekan "Tutup". Yang dipulihkan cuma keadaan
     * pemuatan halaman — sesudah itu layarnya milik admin.
     */
    private bool $mintaTagihanDoku = false;

    /**
     * Panel bantu bayar diminta terbuka lewat ?bantu=1.
     *
     * Dipakai lembar serah terima di Daftarkan Rombongan, sepadan dengan
     * tombol "Bantu bayar" di layar sewa: pertanyaan "bayarnya ke mana"
     * datang di telepon yang SAMA dengan yang mendaftarkan rombongannya, dan
     * sebelum ini menjawabnya berarti mencari pendaftaran yang baru saja
     * dibuat di daftar, membukanya, membuka tab Uang, lalu menekan satu
     * tombol lagi.
     *
     * Sengaja TIDAK publik, alasannya sama dengan $mintaFormulirBayar:
     * dijadikan properti Livewire ia bertahan, dan panelnya terbuka sendiri
     * lagi tiap kali admin menutupnya.
     */
    private bool $mintaBantuBayar = false;

    public function mount(int $pendaftaran): void
    {
        $this->pendaftaranId = $pendaftaran;
        $this->kosongkanBayar();
        $this->mintaFormulirBayar = request()->boolean('bayar');
        $this->mintaBantuBayar = request()->boolean('bantu');
        $this->mintaTagihanDoku = true;
    }

    private function kosongkanBayar(): void
    {
        $this->bayar = [
            'nominal' => '',
            // Bawaannya HARI INI, bukan kosong. Admin mencatatnya pada hari ia
            // membuka mutasi rekening, dan transfer yang dicek hari ini
            // hampir selalu masuk hari ini atau kemarin.
            'tanggal_transfer' => now()->toDateString(),
            'bank_pengirim' => '',
            'atas_nama_pengirim' => '',
            'jenis' => 'dp',
            'catatan' => '',
        ];
    }

    public function bukaFormulirBayar(): void
    {
        $this->kosongkanBayar();

        // Atas nama pengirim hampir selalu si pemesan. Diisikan lebih dulu
        // supaya yang paling sering benar tidak perlu diketik tiap kali.
        $this->bayar['atas_nama_pengirim'] = (string) ($this->data['nama'] ?? '');

        /*
         | Jenis dan nominalnya diisikan dari tagihan, bukan dikosongkan.
         |
         | Angka yang admin ketik di sini bukan angka bebas: ia sedang
         | mencocokkan mutasi rekening dengan tagihan yang Orcha sudah hitung
         | — besaran DP-nya, atau sisa yang belum masuk. Mengetiknya ulang
         | berarti mengetik ulang angka yang sudah tertulis di layar yang
         | sama, dan pada angka jutaan itulah satu digit paling mudah hilang.
         |
         | Tetap boleh disunting: transfer sering datang tidak persis sebesar
         | tagihan — dicicil, atau dibulatkan panitia.
         */
        $jenis = (string) ($this->data['tagihan']['jenis_disarankan'] ?? 'dp');
        $this->bayar['jenis'] = $jenis;

        $saran = (int) ($this->data['tagihan'][$jenis === 'dp' ? 'dp' : 'sisa'] ?? 0);

        if ($saran > 0) {
            $this->bayar['nominal'] = $this->keRupiah($saran);
        }

        $this->bukaBayar = true;
        $this->resetValidation();
    }

    public function tutupFormulirBayar(): void
    {
        $this->bukaBayar = false;
        $this->buktiBayar = null;
        $this->kosongkanBayar();
    }

    /*
     | Nominalnya diformat ulang saat isiannya ditinggalkan.
     |
     | Nominal transfer sekolah berupa angka jutaan; "5000000" di layar memaksa
     | admin menghitung nolnya dengan jari sambil menatap mutasi rekening di
     | layar sebelah — dan itulah saat paling mudah meleset satu digit.
     */
    public function updatedBayarNominal(): void
    {
        $this->bayar['nominal'] = $this->keRupiah($this->angkaDari($this->bayar['nominal'] ?? ''));
    }

    /*
     | Panel "pakai titipan saldo": terbuka atau tidak, dan berapa yang dipakai.
     |
     | Kosong berarti SEBANYAK YANG MUAT — titipan yang ada, tetapi tidak
     | melebihi sisa tagihan. Itu yang diminta sembilan dari sepuluh kali, dan
     | memaksa admin mengetik angka yang bisa dihitung sendiri cuma menambah
     | peluang salah ketik pada angka uang.
     */
    public bool $bukaSaldo = false;

    public string $saldoNominal = '';

    public function bukaPakaiSaldo(): void
    {
        $this->bukaSaldo = true;
        $this->saldoNominal = '';
        $this->resetValidation();
    }

    public function tutupPakaiSaldo(): void
    {
        $this->bukaSaldo = false;
        $this->saldoNominal = '';
    }

    public function updatedSaldoNominal(): void
    {
        $this->saldoNominal = $this->keRupiah($this->angkaDari($this->saldoNominal));
    }

    /**
     * Memakai titipan saldo pemesan untuk membayar pendaftaran ini.
     *
     * Yang MENENTUKAN tetap Orcha: ia yang mengunci baris titipannya, memakai
     * yang tertua lebih dulu, dan menolak yang melebihi sisa tagihan. Penjagaan
     * di sini cuma supaya penolakan yang sudah bisa diketahui dari angka yang
     * tertera di layar ini tidak perlu menempuh perjalanan ke server dulu —
     * bukan pengganti penjagaan di sana.
     */
    public function pakaiSaldo(): void
    {
        $saldo = $this->data['saldo_pemesan'] ?? [];
        $bisa = (int) ($saldo['bisa_dipakai'] ?? 0);

        if ($bisa < 1000) {
            $this->dispatch('toast-error',
                message: 'Tidak ada titipan yang bisa dipakai untuk pesanan ini.');

            return;
        }

        $nominal = $this->saldoNominal === '' ? null : $this->angkaDari($this->saldoNominal);

        if ($nominal !== null && $nominal < 1000) {
            $this->addError('saldoNominal', 'Minimal Rp 1.000, atau kosongkan untuk memakai sebanyak yang muat.');

            return;
        }

        if ($nominal !== null && $nominal > $bisa) {
            $this->addError('saldoNominal',
                'Paling banyak Rp '.number_format($bisa, 0, ',', '.')
                .' — itu yang muat di sisa tagihan pesanan ini.');

            return;
        }

        $isi = [];

        if ($nominal !== null) {
            $isi['nominal'] = $nominal;
        }

        try {
            $hasil = $this->orcha()->kirim("/pendaftaran/{$this->pendaftaranId}/pakai-saldo", $isi);

            cache()->forget('orcha.perlu-ditindak');
            \App\Support\HitunganOrcha::lupakanSemua();

            $this->tutupPakaiSaldo();
            $this->dispatch('order-updated',
                message: $hasil['pesan'] ?? 'Titipan dipakai.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /*
     | SETORAN PESERTA: pembukuan panitia yang kami bantu simpan.
     |
     | Bukan pembayaran kepada kami, dan bedanya bukan tata kata: uangnya masih
     | di tangan panitia sampai ia mentransfernya. Orcha menyimpannya di tabel
     | tersendiri dan TIDAK menjumlahkannya ke tagihan — layar ini tidak boleh
     | menyatukan keduanya juga, sekalipun angkanya bersebelahan.
     */

    /** Nama peserta yang formulirnya sedang terbuka; kosong berarti tertutup. */
    public string $setorUntuk = '';

    /** @var array<string, string> */
    public array $setor = ['nominal' => '', 'tanggal' => '', 'cara' => 'tunai', 'catatan' => ''];

    public bool $bukaRiwayatSetor = false;

    public function bukaSetor(string $nama): void
    {
        $this->setorUntuk = trim($nama);
        $this->setor = [
            'nominal' => '',
            // Bawaannya HARI INI: setoran dicatat pada hari uangnya diterima
            // panitia, dan itu hampir selalu hari ini.
            'tanggal' => now()->toDateString(),
            'cara' => 'tunai',
            'catatan' => '',
        ];
        $this->resetValidation();
    }

    public function tutupSetor(): void
    {
        $this->setorUntuk = '';
        $this->setor['nominal'] = '';
        $this->setor['catatan'] = '';
    }

    public function updatedSetorNominal(): void
    {
        $this->setor['nominal'] = $this->keRupiah($this->angkaDari($this->setor['nominal'] ?? ''));
    }

    public function togelRiwayatSetor(): void
    {
        $this->bukaRiwayatSetor = ! $this->bukaRiwayatSetor;
    }

    public function catatSetoran(): void
    {
        $this->validate([
            'setorUntuk' => 'required|string|max:120',
            'setor.nominal' => 'required|string',
            'setor.tanggal' => 'required|date|before_or_equal:today',
            'setor.cara' => 'nullable|in:tunai,transfer',
            'setor.catatan' => 'nullable|string|max:191',
        ], [], [
            'setorUntuk' => 'nama peserta',
            'setor.nominal' => 'nominal',
            'setor.tanggal' => 'tanggal setor',
        ]);

        $nominal = $this->angkaDari($this->setor['nominal']);

        if ($nominal < 1000) {
            // Setoran nol tidak menyetor apa pun tetapi ikut menandai
            // pesertanya "sudah setor" — jawaban yang salah untuk pertanyaan
            // utama kartu ini.
            $this->addError('setor.nominal', 'Minimal Rp 1.000.');

            return;
        }

        try {
            $hasil = $this->orcha()->kirim("/pendaftaran/{$this->pendaftaranId}/setoran", [
                'nama_peserta' => $this->setorUntuk,
                'nominal' => $nominal,
                'tanggal' => $this->setor['tanggal'],
                'cara' => $this->setor['cara'] ?: null,
                'catatan' => $this->setor['catatan'] ?: null,
            ]);

            $this->tutupSetor();
            $this->dispatch('order-updated', message: $hasil['pesan'] ?? 'Setoran dicatat.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function hapusSetoran(int $id): void
    {
        $this->hapusData("/pendaftaran/{$this->pendaftaranId}/setoran/{$id}", 'Setoran dihapus.');
    }

    /**
     * Riwayat tiap kali setor — diambil HANYA saat panelnya dibuka.
     *
     * Rombongan 45 orang yang menyetor dua kali masing-masing berarti 90 baris
     * yang ikut terkirim di setiap pembukaan halaman, untuk daftar yang tidak
     * tampil sebelum ada yang mengetuknya. Karena itu detail pendaftaran hanya
     * mengirim ringkasannya.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function riwayatSetoran(): array
    {
        if (! $this->bukaRiwayatSetor) {
            return [];
        }

        return $this->muat("/pendaftaran/{$this->pendaftaranId}/setoran")['data']['riwayat'] ?? [];
    }

    public function bukaBantuBayar(): void
    {
        /*
         | Jenisnya ditebak dari tagihan, bukan selalu "dp".
         |
         | Yang belum bayar sama sekali hampir selalu ditagih DP; yang sudah
         | DP ditagih pelunasan. Orcha sudah menghitungnya di
         | tagihan.jenis_disarankan — dipakai di sini supaya admin tidak
         | perlu memutuskan ulang hal yang sudah diputuskan di tempat lain,
         | dan supaya kedua aplikasi tidak pernah menagih jenis yang berbeda
         | untuk pesanan yang sama.
         */
        $this->bantuJenis = (string) ($this->data['tagihan']['jenis_disarankan'] ?? 'dp');
        $this->bantuMetode = '';
        $this->bantuNominal = '';
        $this->tagihanDoku = [];
        $this->tagihanDokuTersimpan = false;
        $this->bukaBantu = true;
        $this->resetValidation();

        /*
         | Yang sudah ada ditampilkan, bukan dikosongkan.
         |
         | Admin yang menekan "Tutup" lalu membukanya lagi — karena pelanggan
         | menanyakan nominalnya sekali lagi, misalnya — tidak boleh menemukan
         | kartu kosong untuk tagihan yang masih hidup. Kartu kosong itu yang
         | membuatnya menekan "Buatkan Tagihan" lagi.
         */
        $this->pulihkanTagihanDoku();
    }

    public function tutupBantuBayar(): void
    {
        $this->bukaBantu = false;
        $this->tagihanDoku = [];
        $this->tagihanDokuTersimpan = false;
    }

    /**
     * Mengisi panel tagihan dari tagihan hidup yang dikirim Orcha.
     *
     * Yang diperbaiki: tautan Bantu Bayar dulu hanya ada di layar yang
     * MEMBUATNYA. Ia tersimpan di properti Livewire, jadi menyegarkan halaman
     * membuangnya — dan admin yang membukanya lagi tidak menemukan apa pun.
     * Yang ia lakukan lalu menekan "Buatkan Tagihan" sekali lagi, menyangka
     * yang tadi gagal, padahal tautannya hidup dan sudah terkirim.
     *
     * Orcha memakai ulang tagihan yang setara, jadi klik kedua itu biasanya
     * memulangkan tautan yang sama dan tidak ada ruginya. "Biasanya" itu yang
     * jadi soal: begitu jenis atau channel-nya berbeda dari yang tadi, yang
     * lahir tagihan KEDUA yang juga hidup — dan dua tautan hidup untuk satu
     * pesanan berarti keduanya bisa dibayar.
     *
     * Siapa pemilik tagihannya ditentukan ORCHA, dari kode pesanannya. Tidak
     * ada penyaringan di sini yang bisa salah, dan itu disengaja: tagihan yang
     * tampil di pendaftaran orang lain pernah benar-benar terjadi di layar ini.
     */
    private function pulihkanTagihanDoku(): void
    {
        $hidup = $this->data['tagihan_doku'] ?? null;

        if (! is_array($hidup) || $hidup === [] || blank($hidup['url'] ?? null)) {
            return;
        }

        $this->tagihanDoku = $hidup;
        $this->tagihanDokuTersimpan = true;

        /*
         | Borangnya ikut disetel ke tagihan yang sedang tampil.
         |
         | Bukan kerapian: syarat pakai-ulang di Orcha adalah jenis, nominal,
         | DAN channel yang sama. Borang yang menunjuk jenis lain daripada
         | panel di bawahnya berarti "Buatkan Tagihan" melahirkan tagihan
         | KEDUA yang juga bisa dibayar — tepat tombol yang paling mungkin
         | ditekan admin yang ragu. Disetel begini, tombol itu memulangkan
         | tautan yang sama persis dengan yang sudah tampil.
         */
        $jenis = (string) ($hidup['jenis'] ?? '');

        if (in_array($jenis, ['dp', 'pelunasan', 'angsuran', 'sebagian'], true)) {
            $this->bantuJenis = $jenis;
        }

        $this->bantuMetode = (string) ($hidup['metode'] ?? '');

        // Hanya 'sebagian' yang nominalnya datang dari admin; tiga jenis lain
        // dihitung Orcha, dan mengisi kotaknya di situ berarti menawarkan
        // angka yang tidak dipakai siapa pun.
        $this->bantuNominal = $this->bantuJenis === 'sebagian'
            ? $this->keRupiah((int) ($hidup['nominal_pokok'] ?? 0))
            : '';

        $this->bukaBantu = true;
    }

    public function togelRiwayat(): void
    {
        $this->bukaRiwayat = ! $this->bukaRiwayat;
    }

    /**
     * Jejak yang disaring PADA KODE, bukan lewat pencarian bebas.
     *
     * Penyaring kode mencocokkan kolomnya sendiri; pencarian bebas
     * mencocokkan kalimat ringkasannya juga, jadi ia memulangkan baris milik
     * pendaftaran lain yang menyebut kode ini — misalnya pemindahan rombongan,
     * yang ringkasannya memuat kode asal DAN kode tujuan. Daftar audit yang
     * mencampur dua benda lebih buruk daripada tidak ada daftarnya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function riwayatPendaftaran(): array
    {
        if (! $this->bukaRiwayat) {
            return [];
        }

        if ($this->riwayatMuat !== null) {
            return $this->riwayatMuat;
        }

        $kode = (string) ($this->data['kode'] ?? '');

        if ($kode === '') {
            return $this->riwayatMuat = [];
        }

        try {
            $hasil = $this->orcha()->ambil('/jejak-audit', [
                'kode' => $kode,
                'per_halaman' => 30,
            ]);

            return $this->riwayatMuat = array_values($hasil['data'] ?? []);
        } catch (OrchaTidakTerjangkau) {
            // Dibiarkan kosong, TANPA menimpa $this->galat: yang gagal cuma
            // satu kartu tambahan, dan menaruh pesan merah di kepala halaman
            // membuat admin menyangka data pendaftarannya sendiri bermasalah.
            return $this->riwayatMuat = [];
        }
    }

    /** Pilihan channel yang ditawarkan, apa kata Orcha. */
    public function metodeDoku(): array
    {
        return $this->rujukan('doku')['metode'] ?? [];
    }

    /** Apakah gerbangnya memang hidup di server Orcha. */
    public function dokuHidup(): bool
    {
        return (bool) ($this->rujukan('doku')['aktif'] ?? false);
    }

    /*
     | Nominalnya diformat ulang saat isiannya ditinggalkan, sama seperti
     | isian uang lain di layar ini: "2000000" memaksa admin menghitung nolnya
     | dengan jari sambil menyebut angkanya lewat telepon.
     */
    public function updatedBantuNominal(): void
    {
        $this->bantuNominal = $this->keRupiah($this->angkaDari($this->bantuNominal));
    }

    public function buatkanTagihan(): void
    {
        $this->validate([
            'bantuJenis' => 'required|string|in:dp,pelunasan,angsuran,sebagian',
            'bantuMetode' => 'nullable|string',
        ], [], [
            'bantuJenis' => 'jenis pembayaran',
            'bantuMetode' => 'cara bayar',
        ]);

        $nominal = null;

        if ($this->bantuJenis === 'sebagian') {
            $nominal = $this->angkaDari($this->bantuNominal);
            $sisa = (int) ($this->data['tagihan']['sisa'] ?? 0);

            /*
             | Dijaga DI SINI juga, walau Orcha menolaknya sendiri.
             |
             | Bukan pengulangan yang sia-sia: penolakan Orcha datang sebagai
             | toast setelah satu perjalanan jaringan, dan admin yang sedang
             | berbicara di telepon membacanya sebagai "sistemnya bermasalah".
             | Yang di sini menempel pada isiannya, menyebut angka yang
             | berlaku, dan muncul sebelum ada yang menunggu.
             |
             | Yang berwenang tetap Orcha: ia yang tahu sisa tagihan
             | sebenarnya, termasuk pembayaran yang baru masuk dari layar lain
             | semenit lalu.
             */
            if ($nominal < 1000) {
                $this->addError('bantuNominal', 'Sebutkan berapa yang mau ditagih, minimal Rp 1.000.');

                return;
            }

            if ($sisa > 0 && $nominal > $sisa) {
                $this->addError('bantuNominal',
                    'Lebih besar daripada sisa tagihan ('.$this->keRupiah($sisa).'). '
                    .'Kalau memang mau menagih seluruhnya, pilih pelunasan.');

                return;
            }
        }

        try {
            /*
             | 'metode' tetap dikirim walau null — itu penjagaan tersendiri,
             | lihat uji "metode dikirim kosong, bukan tidak dikirim sama
             | sekali". Yang bersyarat cuma 'nominal': mengirimkannya pada
             | jenis yang nominalnya dihitung Orcha berarti admin menentukan
             | sendiri besar uang mukanya.
             */
            $isi = [
                'jenis' => $this->bantuJenis,
                'metode' => $this->bantuMetode ?: null,
            ];

            if ($nominal !== null) {
                $isi['nominal'] = $nominal;
            }

            $hasil = $this->orcha()->kirim("/pendaftaran/{$this->pendaftaranId}/bayar-doku", $isi);

            $this->tagihanDoku = $hasil['data'] ?? [];

            // Baru dibuat, jadi BUKAN tagihan tersimpan — walau Orcha mungkin
            // memulangkan yang tadi karena memakainya ulang. Yang dibedakan
            // di layar bukan umur tagihannya, melainkan apakah admin baru
            // saja menekan tombolnya: yang baru menekan tahu itu miliknya.
            $this->tagihanDokuTersimpan = false;

            $this->dispatch('order-updated',
                message: $hasil['pesan'] ?? 'Halaman pembayaran dibuatkan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Pesan WhatsApp siap kirim berisi tautan, nominal, dan batas waktunya.
     *
     * Batas waktunya DISEBUTKAN, bukan dibiarkan jadi kejutan. Tautan DOKU
     * hanya hidup setengah jam, dan pelanggan yang membukanya tiga jam
     * kemudian menemukan halaman mati — lalu bertanya lagi lewat WhatsApp,
     * yang justru pekerjaan yang hendak dihemat layar ini.
     */
    public function pesanWaTagihan(): string
    {
        if ($this->tagihanDoku === []) {
            return '';
        }

        $t = $this->tagihanDoku;
        $nama = $this->data['nama'] ?? '';

        /*
         | Jenisnya dibaca dari jawaban Orcha, bukan diterjemahkan ulang di
         | sini.
         |
         | Bentuk lama berupa rantai ternary dengan DP sebagai jatuhan
         | terakhir: jenis yang belum dikenalnya — 'sebagian', misalnya —
         | dikirim ke pelanggan sebagai "tautan pembayaran uang muka (DP)"
         | untuk setoran yang sama sekali bukan uang muka. Salah tanpa galat,
         | dan yang membacanya pelanggan.
         */
        $jenis = (string) ($t['jenis_label'] ?? 'pembayaran');

        $baris = [
            'Halo '.$nama.', berikut tautan pembayaran '.$jenis.' untuk '
                .($this->data['nama_paket'] ?? $this->data['paket']['nama'] ?? 'trip Anda').'.',
            '',
            'Jumlah: '.($t['nominal_teks'] ?? ''),
        ];

        if (! empty($t['metode_label'])) {
            $baris[] = 'Cara bayar: '.$t['metode_label'];
        }

        $baris[] = '';
        $baris[] = (string) ($t['url'] ?? '');

        if (! empty($t['kedaluwarsa_pada'])) {
            $baris[] = '';
            $baris[] = 'Tautan ini berlaku sampai pukul '
                .\Carbon\Carbon::parse($t['kedaluwarsa_pada'])->locale('id')->translatedFormat('H:i')
                .'. Kalau sudah lewat, kabari saya ya — nanti saya buatkan lagi.';
        }

        return implode("\n", $baris);
    }

    /**
     * Lewat TautanWa, bukan wa.me rakitan sendiri.
     *
     * Penyalin bersama di partial salin-wa merakit ulang emoji pesannya di
     * peramban, dan ia hanya mengenali tautan api.whatsapp.com. Tautan wa.me
     * tetap terbuka, tetapi pesannya terkirim tanpa emoji — tanpa galat, dan
     * tanpa apa pun yang menandainya.
     */
    public function tautanWaTagihan(): ?string
    {
        if ($this->tagihanDoku === [] || empty($this->data['whatsapp'])) {
            return null;
        }

        return \App\Support\TautanWa::kirim($this->data['whatsapp'], $this->pesanWaTagihan());
    }

    public function catatBayar(): void
    {
        $this->validate([
            // Bentuknya bertitik, jadi yang divalidasi keberadaannya —
            // angkanya diperiksa di bawah, setelah titiknya dibuang.
            'bayar.nominal' => 'required|string',
            'bayar.tanggal_transfer' => 'required|date|before_or_equal:today',
            'bayar.bank_pengirim' => 'required|string|max:60',
            'bayar.atas_nama_pengirim' => 'required|string|max:120',
            'bayar.jenis' => 'required|string',
            'bayar.catatan' => 'nullable|string|max:1000',
            'buktiBayar' => 'nullable|image|max:4096',
        ], [], [
            'bayar.nominal' => 'nominal',
            'bayar.tanggal_transfer' => 'tanggal transfer',
            'bayar.bank_pengirim' => 'bank pengirim',
            'bayar.atas_nama_pengirim' => 'atas nama pengirim',
            'buktiBayar' => 'bukti transfer',
        ]);

        $nominal = $this->angkaDari($this->bayar['nominal']);

        if ($nominal < 1) {
            $this->addError('bayar.nominal', 'Nominal harus lebih dari nol.');

            return;
        }

        $isi = [
            'nominal' => $nominal,
            'tanggal_transfer' => $this->bayar['tanggal_transfer'],
            'bank_pengirim' => $this->bayar['bank_pengirim'],
            'atas_nama_pengirim' => $this->bayar['atas_nama_pengirim'],
            'jenis' => $this->bayar['jenis'],
            'catatan' => $this->bayar['catatan'] ?: null,
        ];

        try {
            /*
             | Dua jalur karena unggah() memang menuntut sebuah berkas.
             |
             | unggah() mengirim multipart bernama dan meratakan seluruh
             | nilainya jadi teks; kirim() mengirim JSON dengan tipe aslinya.
             | Keduanya diterima Orcha — aturan integer di sana menerima
             | "5000000" bertipe teks — tetapi memaksa multipart saat tidak ada
             | berkasnya cuma menambah satu bentuk kiriman yang harus ikut
             | dipikirkan setiap kali jalur ini disunting.
             */
            $hasil = $this->buktiBayar
                ? $this->orcha()->unggah(
                    "/pendaftaran/{$this->pendaftaranId}/pembayaran",
                    'bukti',
                    $this->buktiBayar,
                    $isi,
                )
                : $this->orcha()->kirim("/pendaftaran/{$this->pendaftaranId}/pembayaran", $isi);

            cache()->forget('orcha.perlu-ditindak');

            $this->tutupFormulirBayar();
            $this->dispatch('order-updated',
                message: $hasil['pesan'] ?? 'Pembayaran dicatat.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Menyimpan surat pernyataan yang sudah ditandatangani.
     *
     * Sistem sudah bisa menerbitkan suratnya, tetapi berkas yang kembali —
     * bermaterai, bertanda tangan pemesan dan para pengganti — sebelumnya tidak
     * punya tempat pulang. Selama itu ia cuma ada di percakapan WhatsApp satu
     * admin, dan hilang begitu ponselnya berganti.
     */
    public function updatedSuratTtd(): void
    {
        $this->validate([
            'suratTtd' => 'file|mimes:pdf,jpg,jpeg,png,webp|max:8192',
        ], [], ['suratTtd' => 'berkas surat']);

        try {
            $this->orcha()->unggah(
                "/pendaftaran/{$this->pendaftaranId}/surat-penggantian-ttd",
                'surat',
                $this->suratTtd,
            );

            $this->dispatch('toast-sukses', message: 'Surat bertanda tangan tersimpan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }

        $this->suratTtd = null;
    }

    /** Mencabut surat yang salah unggah. */
    public function hapusSuratTtd(): void
    {
        try {
            $this->orcha()->hapus("/pendaftaran/{$this->pendaftaranId}/surat-penggantian-ttd");

            $this->dispatch('toast-sukses', message: 'Surat bertanda tangan dihapus.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Pilihan pesan WhatsApp yang pantas dikirim untuk keadaan pendaftaran ini.
     *
     * Tombol WhatsApp dulunya membuka percakapan kosong, dan admin mengetik
     * ulang kalimat yang sama berpuluh kali sehari — dengan angka yang harus
     * disalin sendiri dari layar sebelah. Salah satu angka salah ketik berarti
     * pelanggan mentransfer nominal yang keliru.
     *
     * Yang muncul hanya yang berlaku: pendaftaran lunas tidak menawarkan
     * tagihan, dan yang tidak pernah berganti peserta tidak menawarkan surat
     * pernyataan. Pilihan yang tidak relevan bukan sekadar mubazir — ia membuat
     * admin ragu apakah ia melewatkan sesuatu.
     *
     * @return array<int, array{kunci: string, judul: string, ringkas: string, ikon: string, rupa: string, pesan: string}>
     */
    public function pilihanPesan(): array
    {
        $tagihan = $this->data['tagihan'] ?? [];
        $kode = $this->data['kode'] ?? '';
        $nama = $this->data['nama'] ?? 'Kak';
        $paket = data_get($this->data, 'paket.nama') ?: 'perjalanan Anda';

        $berangkat = ! empty($this->data['tanggal_berangkat'])
            ? \Carbon\Carbon::parse($this->data['tanggal_berangkat'])->locale('id')->translatedFormat('l, j F Y')
            : null;

        /*
         | Emoji ditulis sebagai TITIK KODE, bukan huruf emojinya langsung.
         |
         | Pola yang sudah dipakai halaman detail order dan daftar pembayaran,
         | dengan alasan yang sudah diuji di sana: emoji rusak jadi tanda tanya
         | dalam perjalanan lewat respons server, sementara tiap pemeriksaan di
         | sisi kami tampak bersih. Penandanya dirakit jadi emoji di peramban
         | dengan String.fromCodePoint — lihat partial salin-wa.
         |
         | Bila skripnya tidak sempat jalan, penandanya dibuang begitu saja dan
         | kalimatnya tetap utuh. Kalimat lengkap tanpa emoji jauh lebih baik
         | daripada kalimat penuh tanda tanya.
         */
        $pakaiEmoji = (bool) config('orcha.emoji_wa', true);
        $e = fn (string $titikKode) => $pakaiEmoji ? "[[E:{$titikKode}]] " : '';

        $salam = 'Halo Kak '.$nama.($pakaiEmoji ? ' [[E:1F44B]]' : '')
            ."\n\nTerima kasih sudah mendaftar *{$paket}* bersama Orcha Journey."
            ."\nKode pendaftaran Anda: *{$kode}*";
        $penutup = "\n\n".$e('1F64F')."Terima kasih\n_Orcha Journey_";

        $pilihan = [];

        // ---------- Posisi pembayaran ----------
        $lunas = $tagihan['lunas'] ?? false;
        $pembatalan = $this->data['pembatalan'] ?? null;

        /*
         | Empat keadaan, empat kabar yang berbeda — dan sebelumnya cuma dua
         | yang punya pesan.
         |
         | Yang sudah lunas dan yang mengajukan pembatalan sama-sama tidak
         | menawarkan apa pun, sehingga popupnya berkata "tidak ada yang perlu
         | dikirimkan" justru pada dua keadaan yang paling sering ditanyakan
         | pelanggan lewat WhatsApp: "sudah lunas belum?" dan "uang saya
         | bagaimana?".
         */
        if ($pembatalan) {
            $sudahTeks = $tagihan['sudah_teks'] ?? null;
            $adaUang = ($tagihan['sudah'] ?? 0) > 0;

            $pilihan[] = [
                'kunci' => 'pembatalan',
                'judul' => 'Kabar pengajuan pembatalan',
                'ringkas' => 'Status: '.($pembatalan['status'] ?? 'diajukan')
                    .($adaUang ? ' · sudah membayar '.$sudahTeks : ' · belum ada pembayaran'),
                'ikon' => 'bi-x-octagon',
                'rupa' => 'orcha-ikon-awas',
                'pesan' => $salam
                    ."\n\n".$e('1F4CB')."*Pengajuan pembatalan*\n"
                    .'Pengajuan pembatalan Anda berstatus *'.($pembatalan['status'] ?? 'diajukan')."*.\n"
                    .($adaUang
                        // Pertanyaan pertama orang yang membatalkan bukan status
                        // pengajuannya, melainkan nasib uang yang sudah dikirim.
                        ? "Pembayaran yang sudah masuk: *{$sudahTeks}*.\n"
                            .'Pengembaliannya mengikuti Kebijakan Pengembalian dan Pembatalan '
                            .'Orcha Journey, dan akan kami kabari setelah diperiksa.'
                        : 'Belum ada pembayaran yang masuk untuk pendaftaran ini, jadi tidak ada '
                            .'dana yang perlu dikembalikan.')
                    .$penutup,
            ];
        } elseif ($lunas && $tagihan !== []) {
            $totalTeks = $tagihan['total_teks'] ?? '—';

            $pilihan[] = [
                'kunci' => 'lunas',
                'judul' => 'Konfirmasi pembayaran lunas',
                'ringkas' => 'Sudah lunas '.$totalTeks.' — tidak ada sisa',
                'ikon' => 'bi-patch-check',
                'rupa' => 'orcha-ikon-aman',
                'pesan' => $salam
                    ."\n\n".$e('2705')."*Pembayaran Anda sudah LUNAS*\n"
                    ."Total yang telah kami terima: *{$totalTeks}*.\nTidak ada sisa pembayaran."
                    .($berangkat ? "\n\n".$e('1F5D3')."Keberangkatan: {$berangkat}" : '')
                    ."\n\nSampai jumpa di titik jemput ya."
                    .$penutup,
            ];
        }

        // ---------- Tagihan ----------
        if ($tagihan !== [] && ! $lunas && ! $pembatalan) {
            $konfirmasi = $this->data['konfirmasi_pembayaran_tautan'] ?? null;
            $jenis = $tagihan['jenis_disarankan'] ?? 'dp';
            $sudahBayar = ($tagihan['sudah'] ?? 0) > 0;

            /*
             | Tiap medan diambil dengan nilai cadangan.
             |
             | Bentuk tagihan dari Orcha tidak selalu lengkap — pesanan tanpa
             | paket berharga mengembalikan larik kosong, dan sebagian jalur
             | mengirim angkanya tanpa versi teks. Mengambilnya langsung
             | membuat SELURUH halaman detail gagal 500 hanya karena satu kunci
             | hilang, dan yang hilang bukan bagian pentingnya.
             */
            $totalTeks = $tagihan['total_teks'] ?? '—';
            $sudahTeks = $tagihan['sudah_teks'] ?? '—';
            $sisaTeks = $tagihan['sisa_teks'] ?? '—';
            $dpTeks = $tagihan['dp_teks'] ?? '—';
            $dpPersen = $tagihan['dp_persen'] ?? null;

            $rincian = "\n\n".$e('1F4B0')."*Rincian biaya*\n"
                ."Total: {$totalTeks}\n"
                .($sudahBayar ? "Sudah dibayar: {$sudahTeks}\n" : '')
                .($jenis === 'dp'
                    ? 'Uang muka'.($dpPersen ? " ({$dpPersen}%)" : '').": *{$dpTeks}*"
                    : "Sisa pelunasan: *{$sisaTeks}*");

            $tenggat = $this->tenggatPelunasan();

            $pilihan[] = [
                'kunci' => 'tagihan',
                'judul' => $jenis === 'dp' ? 'Tagihan uang muka (DP)' : 'Tagihan pelunasan',
                'ringkas' => ($jenis === 'dp'
                    ? 'Menyebut nominal DP '.$dpTeks
                    : 'Menyebut sisa '.$sisaTeks.' yang harus dilunasi')
                    .($konfirmasi ? ' · membawa tautan kirim bukti' : ''),
                'ikon' => 'bi-cash-coin',
                'rupa' => 'orcha-ikon-omzet',
                'pesan' => $salam.$rincian
                    .($berangkat ? "\n\n".$e('1F5D3')."Keberangkatan: {$berangkat}" : '')
                    .($tenggat ? "\n".$e('23F3')."Mohon diselesaikan paling lambat *{$tenggat}*" : '')
                    ."\n\nPembayaran lewat transfer bank."
                    /*
                     | Buktinya dikirim lewat formulir, bukan dibalas ke percakapan.
                     |
                     | "Kirim buktinya ke sini" membuat gambar transfer menumpuk di
                     | percakapan lalu dicatat tangan satu per satu — dan yang
                     | terlewat baru ketahuan saat pelanggan menagih. Lewat formulir
                     | ia langsung masuk ke daftar Bukti Pembayaran, lengkap dengan
                     | nominal dan tanggalnya.
                     |
                     | Kode, jenis, dan nominalnya sudah terisi dari tautan; yang
                     | membuka tinggal melampirkan berkasnya.
                     */
                    .($konfirmasi
                        ? "\nSetelah transfer, mohon kirim bukti lewat tautan berikut:\n{$konfirmasi}"
                            ."\nKode dan nominalnya sudah terisi otomatis."
                        : "\nSetelah transfer, mohon kirim buktinya supaya kami catat.")
                    .$penutup,
            ];
        }

        // ---------- Riwayat kesehatan ----------
        $belumIsi = collect($this->data['peserta_belum_isi'] ?? [])->filter()->values();

        if ($belumIsi->isNotEmpty()) {
            /*
             | Tiap nama dibawakan tautan pribadinya, bukan cuma disebut.
             |
             | Sebelumnya pesannya menyuruh "buka menu Riwayat Kesehatan lalu
             | masukkan kode" — tiga langkah, dan kodenya mudah salah ketik.
             | Tautan yang sudah membawa kode dan nama membuat peserta tinggal
             | mengisi kondisinya sendiri, dan pemesan tinggal meneruskan tautan
             | yang tepat ke orang yang tepat.
             |
             | Tautannya dibuat Orcha, pemilik rutenya. Menyusunnya di sini
             | berarti menebak bentuk alamat yang sewaktu-waktu berubah tanpa
             | ada yang memberi tahu.
             */
            $tautanPeserta = $this->data['peserta_belum_isi_tautan'] ?? [];

            $daftar = $belumIsi
                ->map(function ($nama) use ($tautanPeserta) {
                    $tautan = $tautanPeserta[$nama] ?? null;

                    return $tautan ? "• *{$nama}*\n  {$tautan}" : "• {$nama}";
                })
                ->implode("\n\n");

            // Tanpa satu pun tautan — data lama, atau Orcha versi lawas — pesannya
            // kembali ke petunjuk manual daripada menyuruh mengetuk yang tidak ada.
            $adaTautan = collect($tautanPeserta)->filter()->isNotEmpty();

            $penutupIsi = $adaTautan
                ? "\n\nCukup buka tautan di atas, nama dan kodenya sudah terisi otomatis."
                    ."\nMohon diisi sebelum keberangkatan — data ini kami perlukan untuk "
                    .'keselamatan selama perjalanan.'
                : "\n\nMohon diisi sebelum keberangkatan lewat menu *Riwayat Kesehatan* di "
                    ."website kami, cukup dengan kode *{$kode}*.\nData ini kami perlukan untuk "
                    .'keselamatan selama perjalanan.';

            $pilihan[] = [
                'kunci' => 'kesehatan',
                'judul' => 'Riwayat kesehatan belum diisi',
                'ringkas' => $adaTautan
                    ? $belumIsi->count().' peserta belum mengisi — pesannya membawa tautan tiap orang'
                    : $belumIsi->count().' peserta belum mengisi',
                'ikon' => 'bi-heart-pulse',
                'rupa' => 'orcha-ikon-awas',
                'pesan' => $salam
                    ."\n\n".$e('1FA7A')."*Riwayat kesehatan peserta*\nPeserta berikut belum mengisi:\n\n{$daftar}"
                    .$penutupIsi
                    .$penutup,
            ];
        }

        // ---------- Kwitansi ----------
        if (! empty($this->data['kwitansi_tautan'])) {
            $pilihan[] = [
                'kunci' => 'kwitansi',
                'judul' => 'Kirim kwitansi',
                'ringkas' => 'Tautan unduh, berlaku 30 hari',
                'ikon' => 'bi-receipt',
                'rupa' => 'orcha-ikon-catat',
                'pesan' => $salam
                    ."\n\n".$e('1F9FE')."Berikut kwitansi pendaftaran Anda:\n{$this->data['kwitansi_tautan']}"
                    ."\n\nSimpan tautannya ya — berlaku 30 hari.".$penutup,
            ];
        }

        // ---------- Surat penggantian yang menunggu tanda tangan ----------
        if (! empty($this->data['surat_penggantian_kosong_tautan'])) {
            $sudahDitandatangani = ! empty($this->data['surat_penggantian']);

            $jumlahGanti = count($this->data['riwayat_penggantian'] ?? []);

            $pilihan[] = [
                'kunci' => 'surat-kosong',
                'judul' => 'Kirim surat pernyataan untuk ditandatangani',
                'ringkas' => $sudahDitandatangani
                    ? 'Sudah ada yang bertanda tangan — kirim ulang bila perlu diperbaiki'
                    : 'Belum ada yang bertanda tangan masuk',
                'ikon' => 'bi-pencil-square',
                'rupa' => $sudahDitandatangani ? 'orcha-ikon-catat' : 'orcha-ikon-awas',
                'pesan' => $salam
                    ."\n\n".$e('270D')."*Surat pernyataan penggantian peserta*\n"
                    ."Sehubungan dengan penggantian {$jumlahGanti} peserta pada pendaftaran ini, "
                    .'mohon surat berikut dicetak, ditandatangani di atas materai Rp10.000 oleh '
                    ."pemesan dan peserta pengganti, lalu dikirim kembali ke kami:\n"
                    ."{$this->data['surat_penggantian_kosong_tautan']}"
                    ."\n\nPenggantian peserta tidak dikenakan biaya sepanjang jumlah pesertanya tetap."
                    .$penutup,
            ];
        }

        // ---------- Salinan surat yang sudah ditandatangani ----------
        if (! empty($this->data['surat_penggantian'])) {
            $pilihan[] = [
                'kunci' => 'surat',
                'judul' => 'Kirim salinan surat bertanda tangan',
                'ringkas' => 'Salinan arsip, untuk pegangan pemesan',
                'ikon' => 'bi-file-earmark-pdf',
                'rupa' => 'orcha-ikon-aman',
                'pesan' => $salam
                    ."\n\n".$e('1F4C4').'Berikut salinan surat pernyataan penggantian peserta yang sudah '
                    ."ditandatangani:\n{$this->data['surat_penggantian']}".$penutup,
            ];
        }

        /*
         | Tiap pilihan membawa dua bentuk pesan.
         |
         | 'pesan' berpenanda, dipakai skrip untuk merakit emoji dan menyalin ke
         | papan tempel. 'polos' tanpa penanda, dipakai href sebagai cadangan
         | bila skripnya tidak sempat jalan.
         */
        return array_map(function ($satu) {
            $satu['polos'] = trim(preg_replace('/[ \t]+$/m', '',
                preg_replace('/\[\[E:[0-9A-F]+\]\] ?/', '', $satu['pesan'])));

            return $satu;
        }, $pilihan);
    }

    /** Tautan WhatsApp lewat api.whatsapp.com, bukan wa.me. */
    public function tautanWa(string $pesan): string
    {
        return \App\Support\TautanWa::kirim($this->data['whatsapp'] ?? null, $pesan);
    }

    /**
     * Tautan WhatsApp berisi alamat pengisian kesehatan milik SATU peserta.
     *
     * Tautan pribadinya sudah lama dikirim Orcha di `peserta_belum_isi_tautan`,
     * dan sampai sekarang hanya terpakai di pesan borongan "ingatkan semua
     * yang belum mengisi". Pada rombongan besar pesan borongan itu benar;
     * pada satu-dua orang yang tertinggal ia salah alamat — pemesan menerima
     * daftar dua puluh nama untuk menagih satu orang, lalu harus mencari
     * sendiri baris yang ia butuhkan.
     *
     * Dikirim ke WhatsApp PEMESAN, bukan ke pesertanya: nomor tiap peserta
     * tidak pernah kami minta. Yang diterima pemesan adalah satu tautan siap
     * teruskan, bukan kode yang harus diketik ulang orang lain.
     *
     * Null kalau pesertanya sudah mengisi, atau kalau Orcha tidak mengirimkan
     * tautannya — tombol yang mengirim pesan tanpa alamat lebih buruk
     * daripada tombol yang tidak ada.
     */
    public function waPesertaKesehatan(string $nama): ?string
    {
        $tautan = $this->data['peserta_belum_isi_tautan'][$nama] ?? null;

        if (blank($tautan)) {
            return null;
        }

        $panggil = trim(explode(' ', trim((string) ($this->data['nama'] ?? '')))[0] ?? '');
        $sapaan = $panggil !== '' ? "Halo Kak {$panggil}, " : 'Halo, ';

        $pesan = $sapaan."ini tautan pengisian riwayat kesehatan untuk *{$nama}*:\n\n"
            .$tautan."\n\n"
            .'Nama dan kode pemesanannya sudah terisi otomatis — tinggal melengkapi golongan '
            .'darah, alergi, dan kontak darurat. Mohon diisi sebelum keberangkatan.';

        return $this->tautanWa($pesan);
    }

    /** Tenggat pelunasan menurut aturan Orcha, dalam kalimat siap kirim. */
    private function tenggatPelunasan(): ?string
    {
        $hari = (int) ($this->rujukan('pembayaran')['pelunasan_hari_sebelum'] ?? 0);

        if ($hari <= 0 || empty($this->data['tanggal_berangkat'])) {
            return null;
        }

        return \Carbon\Carbon::parse($this->data['tanggal_berangkat'])
            ->subDays($hari)
            ->locale('id')
            ->translatedFormat('j F Y');
    }

    /* --------------------------------------------------------------------
     | Angsuran
     |
     | BERAPA KALI DITENTUKAN ORCHA, bukan diketik di sini. Layar ini hanya
     | menampilkan yang diizinkan berikut nominalnya, dan mengirim balik
     | pilihan admin. Batasnya bergantung pada tanggal berangkat — dan Orcha
     | menolak lagi di endpointnya, karena tanggal itu bisa berubah antara
     | layar dibuka dan tombol ditekan.
     -------------------------------------------------------------------- */

    /** Jumlah termin yang sedang dipilih di layar. */
    public ?int $terminDipilih = null;

    public string $catatanAngsuran = '';

    public bool $formulirAngsuran = false;

    public function bukaFormulirAngsuran(): void
    {
        $this->formulirAngsuran = true;

        // Pilihan terbesar dipasang lebih dulu: yang meminta keringanan
        // biasanya membutuhkan yang paling ringan, dan admin yang ingin
        // memperketat tinggal menurunkannya.
        $pilihan = $this->angsuran()['pilihan'] ?? [];
        $this->terminDipilih = $pilihan ? (int) end($pilihan)['jumlah_termin'] : null;
    }

    public function tutupFormulirAngsuran(): void
    {
        $this->formulirAngsuran = false;
        $this->catatanAngsuran = '';
        $this->resetErrorBag();
    }

    public function simpanAngsuran(): void
    {
        if (! $this->terminDipilih) {
            $this->dispatch('toast-error', message: 'Pilih dulu berapa kali angsurannya.');

            return;
        }

        try {
            $jawaban = $this->orcha()->kirim("/pendaftaran/{$this->pendaftaranId}/angsuran", [
                'jumlah_termin' => $this->terminDipilih,
                'catatan' => $this->catatanAngsuran ?: null,
            ]);

            $this->tutupFormulirAngsuran();
            \App\Support\HitunganOrcha::lupakanSemua();
            $this->dispatch('order-updated', message: $jawaban['pesan'] ?? 'Rencana angsuran dibuat.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function batalkanAngsuran(): void
    {
        try {
            $jawaban = $this->orcha()->hapus("/pendaftaran/{$this->pendaftaranId}/angsuran");

            \App\Support\HitunganOrcha::lupakanSemua();
            $this->dispatch('order-updated', message: $jawaban['pesan'] ?? 'Rencana angsuran dibatalkan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Keadaan angsuran pesanan ini menurut Orcha.
     *
     * Disimpan sebentar di properti supaya satu kali gambar ulang tidak
     * menembak Orcha berkali-kali — render() memanggilnya, dan begitu pula
     * bukaFormulirAngsuran().
     *
     * @return array<string, mixed>
     */
    private function angsuran(): array
    {
        return $this->angsuranTersimpan ??= ($this->muat("/pendaftaran/{$this->pendaftaranId}/angsuran")['data'] ?? []);
    }

    /** @var array<string, mixed>|null */
    private ?array $angsuranTersimpan = null;

    public function ubahStatus(string $status): void
    {
        $this->kirimPerubahan(
            "/pendaftaran/{$this->pendaftaranId}/status",
            ['status' => $status],
            'Status pendaftaran diperbarui di Orcha.'
        );
    }

    /*
     |--------------------------------------------------------------------------
     | Membetulkan data pendaftaran
     |--------------------------------------------------------------------------
     |
     | Sebelum ini tidak ada jalannya sama sekali. Nomor WhatsApp yang salah
     | satu angka, nama yang salah ketik, atau jumlah peserta yang berubah dari
     | tiga jadi lima hanya bisa diselesaikan dengan membatalkan lalu mendaftar
     | ulang — dan itu membuang kode pemesanan, riwayat pembayaran, angsuran,
     | serta riwayat kesehatan yang sudah diisi peserta.
     */

    public bool $bukaUbah = false;

    /** @var array<string, string> */
    public array $ubah = [];

    public function bukaFormulirUbah(): void
    {
        $this->ubah = [
            'nama' => (string) ($this->data['nama'] ?? ''),
            'whatsapp' => (string) ($this->data['whatsapp'] ?? ''),
            'email' => (string) ($this->data['email'] ?? ''),
            'jumlah_peserta' => (string) ($this->data['jumlah_peserta'] ?? ''),
            'pendamping_gratis' => (string) ($this->data['pendamping_gratis'] ?? 0),
            'titik_jemput' => (string) ($this->data['titik_jemput'] ?? ''),
            'catatan' => (string) ($this->data['catatan'] ?? ''),
        ];

        $this->bukaUbah = true;
        $this->resetValidation();
    }

    public function tutupFormulirUbah(): void
    {
        $this->bukaUbah = false;
        $this->ubah = [];
        $this->resetValidation();
    }

    public function simpanUbah(): void
    {
        $this->validate([
            'ubah.nama' => 'required|string|max:120',
            'ubah.whatsapp' => 'required|string|max:30',
            'ubah.email' => 'nullable|email|max:191',
            'ubah.jumlah_peserta' => 'required|integer|min:1|max:200',
            'ubah.pendamping_gratis' => 'nullable|integer|min:0|max:200',
            'ubah.titik_jemput' => 'nullable|string|max:191',
            'ubah.catatan' => 'nullable|string|max:2000',
        ], [], [
            'ubah.nama' => 'nama pemesan',
            'ubah.whatsapp' => 'nomor WhatsApp',
            'ubah.email' => 'email',
            'ubah.jumlah_peserta' => 'jumlah peserta',
            'ubah.pendamping_gratis' => 'pendamping gratis',
            'ubah.titik_jemput' => 'titik jemput',
            'ubah.catatan' => 'catatan pemesan',
        ]);

        /*
         | Pendamping gratis TIDAK boleh melebihi jumlah peserta.
         |
         | Kalau lewat, peserta yang ditagih jadi angka negatif — dan tagihan
         | negatif tidak ditolak di mana pun, ia cuma muncul sebagai total
         | minus di kwitansi yang sudah dikirim ke sekolah.
         */
        if ((int) ($this->ubah['pendamping_gratis'] ?? 0) >= (int) $this->ubah['jumlah_peserta']) {
            $this->addError('ubah.pendamping_gratis',
                'Pendamping gratis harus lebih sedikit daripada jumlah peserta — kalau tidak, tidak ada yang ditagih.');

            return;
        }

        try {
            $balasan = $this->orcha()->ubah("/pendaftaran/{$this->pendaftaranId}", [
                'nama' => trim($this->ubah['nama']),
                'whatsapp' => trim($this->ubah['whatsapp']),
                'email' => trim($this->ubah['email'] ?? '') ?: null,
                'jumlah_peserta' => (int) $this->ubah['jumlah_peserta'],
                'pendamping_gratis' => (int) ($this->ubah['pendamping_gratis'] ?? 0),
                'titik_jemput' => trim($this->ubah['titik_jemput'] ?? '') ?: null,
                'catatan' => trim($this->ubah['catatan'] ?? '') ?: null,
            ]);

            \App\Support\HitunganOrcha::lupakanSemua();
            cache()->forget('orcha.perlu-ditindak');

            $this->bukaUbah = false;
            $this->dispatch('order-updated',
                message: $balasan['pesan'] ?? 'Data pendaftaran tersimpan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /*
     |--------------------------------------------------------------------------
     | Pindah rombongan
     |--------------------------------------------------------------------------
     */

    public bool $bukaPindah = false;

    public string $rombonganTujuan = '';

    /**
     * Pesan dari Orcha saat kuota tujuannya tidak cukup.
     *
     * Disimpan supaya tombol "lanjutkan saja" bisa muncul bersama ALASANNYA.
     * Tombol paksa tanpa angka yang disebut membuat admin menekannya tanpa
     * tahu ia sedang menjual kursi ke-41 dari bus 40 kursi.
     */
    public string $peringatanKuota = '';

    public function bukaFormulirPindah(): void
    {
        $this->rombonganTujuan = (string) ($this->data['keberangkatan_id'] ?? '');
        $this->peringatanKuota = '';
        $this->bukaPindah = true;
    }

    public function tutupFormulirPindah(): void
    {
        $this->bukaPindah = false;
        $this->rombonganTujuan = '';
        $this->peringatanKuota = '';
    }

    /**
     * Rombongan lain milik paket yang sama.
     *
     * Hanya paket yang sama: pindah paket berarti harga dan isi perjalanan
     * yang berbeda, jadi yang benar adalah pemesanan baru — bukan baris lama
     * yang tagihannya dihitung dari harga paket yang sudah tidak dipakainya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pilihanRombongan(): array
    {
        $paketId = (int) ($this->data['paket']['id'] ?? 0);

        if ($paketId === 0) {
            return [];
        }

        $paket = collect($this->rujukan('paket_wisata'))->firstWhere('id', $paketId);

        // Kursinya ditanyakan ulang: daftar ini dipakai untuk MEMINDAHKAN
        // rombongan, dan salinan sepuluh menit bisa menawarkan tanggal yang
        // kursinya sudah habis. Lihat MemanggilOrcha::kursiTerkini().
        return collect($this->denganKursiTerkini($paket['keberangkatan'] ?? [], $paketId))
            ->values()->all();
    }

    public function pindahRombongan(bool $paksa = false): void
    {
        if ($this->rombonganTujuan === '') {
            $this->dispatch('toast-error', message: 'Pilih dulu rombongan tujuannya.');

            return;
        }

        if ((int) $this->rombonganTujuan === (int) ($this->data['keberangkatan_id'] ?? 0)) {
            $this->dispatch('toast-error', message: 'Rombongannya sudah yang itu.');

            return;
        }

        try {
            $balasan = $this->orcha()->ubah("/pendaftaran/{$this->pendaftaranId}", array_filter([
                'keberangkatan_id' => (int) $this->rombonganTujuan,
                'paksa' => $paksa ?: null,
            ], fn ($nilai) => $nilai !== null));

            \App\Support\HitunganOrcha::lupakanSemua();
            cache()->forget('orcha.perlu-ditindak');

            $this->tutupFormulirPindah();
            $this->dispatch('order-updated',
                message: $balasan['pesan'] ?? 'Rombongannya dipindahkan.');
        } catch (OrchaTidakTerjangkau $e) {
            /*
             | Penolakan kuota TIDAK diperlakukan sebagai kegagalan biasa.
             |
             | Ia satu-satunya penolakan yang masih bisa dilanjutkan admin, dan
             | menampilkannya sebagai toast merah yang hilang sendiri membuat
             | pilihan itu tidak pernah terlihat — yang terjadi berikutnya
             | adalah admin mencoba lagi dengan cara yang sama lalu menyerah.
             */
            if ($e->butuhPaksa()) {
                $this->peringatanKuota = $e->getMessage();

                return;
            }

            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /*
     |--------------------------------------------------------------------------
     | Catatan internal
     |--------------------------------------------------------------------------
     |
     | Terpisah dari catatan pemesan, yang ikut tercetak di kwitansi. Satu
     | kolom untuk keduanya berarti "nomornya tidak aktif, sudah ditelepon 2x"
     | berpeluang tercetak di dokumen yang diserahkan ke orangnya sendiri.
     */

    /* ===================== PINDAH PAKET =====================
     |
     | Berbeda dari pindah ROMBONGAN di atas: yang ini berpindah paket —
     | open trip jadi private trip, atau sebaliknya.
     |
     | Tidak digabung dengan borang itu walau keduanya "memindahkan". Pindah
     | rombongan cuma menggeser tanggal di dalam paket yang sama dan tidak
     | pernah mengubah tagihan; pindah paket mengubah harga, batas pelunasan,
     | dan bisa melahirkan kelebihan bayar. Satu borang untuk dua hal dengan
     | akibat sejauh itu membuat yang ringan terasa seberat yang berat, dan
     | yang berat terlanjur dilakukan karena terasa ringan.
     */
    public bool $bukaPindahPaket = false;

    public string $paketTujuan = '';

    public string $keberangkatanTujuan = '';

    public string $hargaJualBaru = '';

    /** 'refund' atau 'saldo'; hanya terpakai bila tagihannya turun. */
    public string $perlakuanKelebihan = '';

    /** Terisi berarti Orcha menolak dan menunggu keputusan/penegasan. */
    public string $peringatanPindahPaket = '';

    public int $kelebihanBayar = 0;

    /** RAB yang dijadikan sumber angka. Kosong = isi paket & tanggalnya sendiri. */
    public string $rabTujuan = '';

    /** @var array<int, array<string, mixed>>|null Memo sepanjang satu permintaan. */
    private ?array $memoRab = null;

    public function bukaFormulirPindahPaket(): void
    {
        $this->rabTujuan = '';
        $this->paketTujuan = '';
        $this->keberangkatanTujuan = '';
        $this->hargaJualBaru = '';
        $this->perlakuanKelebihan = '';
        $this->peringatanPindahPaket = '';
        $this->kelebihanBayar = 0;
        $this->bukaPindahPaket = true;
    }

    public function tutupFormulirPindahPaket(): void
    {
        $this->bukaPindahPaket = false;
    }

    /**
     * Seluruh paket yang bisa dituju — TERMASUK yang sedang dipakai.
     *
     * Dulu paket yang sedang dipakai dibuang dari daftar, dengan alasan
     * "memindahkan ke tempat yang sama bukan perpindahan". Itu keliru: satu
     * paket bisa dijual untuk beberapa tanggal, dan paket yang sama bisa
     * BERUBAH — Open Trip Dieng 350rb yang diubah menjadi Private Trip Dieng
     * 395rb tetap paket yang sama, sementara pendaftar lamanya masih memegang
     * harga lama yang dibekukan saat ia mendaftar.
     *
     * Dengan saringan itu, satu-satunya tujuan yang benar justru tidak pernah
     * muncul di daftar, dan layarnya terbaca seperti fiturnya rusak.
     * Perpindahan yang benar-benar tidak mengubah apa pun tetap ditolak
     * Orcha, dengan kalimatnya sendiri.
     */
    public function pilihanPaket(): array
    {
        return collect($this->rujukan('paket_wisata'))->values()->all();
    }

    /**
     * RAB disetujui milik pelanggan yang sama.
     *
     * Disaring di Orcha, bukan di sini: daftar RAB berisi nama dan nomor
     * seluruh pelanggan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pilihanRab(): array
    {
        if ($this->memoRab !== null) {
            return $this->memoRab;
        }

        try {
            $balasan = $this->orcha()->ambil("/pendaftaran/{$this->pendaftaranId}/rab-cocok")['data'] ?? [];

            /*
             | Isi yang bentuknya lain DIBUANG, bukan diteruskan ke layar.
             |
             | Ini pemilih tambahan di halaman yang sudah penuh: satu baris
             | yang bukan larik membuat seluruh halaman detail 500 — pembayaran,
             | peserta, angsuran, semuanya — padahal yang rusak cuma satu
             | pilihan yang bisa saja tidak ada.
             */
            $this->memoRab = collect($balasan)
                ->filter(fn ($b) => is_array($b) && isset($b['id'], $b['kode']))
                ->values()
                ->all();
        } catch (OrchaTidakTerjangkau) {
            // Orcha mati bukan alasan menutup jalur manual: paket dan
            // tanggalnya tetap bisa dipilih sendiri di bawah.
            $this->memoRab = [];
        }

        return $this->memoRab;
    }

    /** RAB yang sedang dipilih, untuk menampilkan angkanya sebelum ditekan. */
    public function rabDipilih(): ?array
    {
        if ($this->rabTujuan === '') {
            return null;
        }

        return collect($this->pilihanRab())->firstWhere('id', (int) $this->rabTujuan) ?: null;
    }

    /**
     * Memilih RAB mengosongkan isian manual.
     *
     * Paket, tanggal, dan harga semuanya datang dari RAB. Membiarkan isian
     * lama tetap terisi berarti layar menampilkan satu angka sementara yang
     * terkirim angka lain.
     */
    public function updatedRabTujuan(): void
    {
        if ($this->rabTujuan !== '') {
            $this->paketTujuan = '';
            $this->keberangkatanTujuan = '';
            $this->hargaJualBaru = '';
        }

        $this->peringatanPindahPaket = '';
        $this->kelebihanBayar = 0;
    }

    /*
     | Harga jualnya ditampilkan bertitik begitu isiannya ditinggalkan, sama
     | seperti SELURUH isian uang di layar ini (lihat updatedBayarNominal,
     | updatedSetorNominal, updatedBantuNominal).
     |
     | Satu-satunya isian uang yang tertinggal justru yang ini, dan akibatnya
     | bukan cuma kurang rapi: "8000000" di layar memaksa admin menghitung
     | nolnya dengan jari sambil menyebutkan angkanya lewat telepon, tepat
     | pada medan yang menentukan tagihan seluruh rombongan.
     |
     | Yang terkirim ke Orcha tetap angka mentahnya — titik pemisah dibuang
     | di pindahPaket() lewat angkaDari().
     */
    public function updatedHargaJualBaru(): void
    {
        $this->hargaJualBaru = $this->keRupiah($this->angkaDari($this->hargaJualBaru));
    }

    /** Tanggal milik paket tujuan yang sedang dipilih. */
    public function pilihanKeberangkatanTujuan(): array
    {
        if ($this->paketTujuan === '') {
            return [];
        }

        $paket = collect($this->rujukan('paket_wisata'))
            ->firstWhere('id', (int) $this->paketTujuan);

        // Sama seperti pilihanRombongan(): ini tujuan PERPINDAHAN, jadi
        // kursinya harus yang sekarang, bukan yang sepuluh menit lalu.
        return collect($this->denganKursiTerkini($paket['keberangkatan'] ?? [], $this->paketTujuan))
            ->values()->all();
    }

    /**
     * Pilihan tanggal yang tertinggal dari paket sebelumnya DIBUANG.
     *
     * Tanpa ini, berganti paket meninggalkan id tanggal milik paket lama —
     * dan Orcha menolaknya dengan "tanggal itu bukan milik paket ini", galat
     * yang tidak ada hubungannya dengan apa yang baru saja dilakukan admin.
     */
    public function updatedPaketTujuan(): void
    {
        $daftar = $this->pilihanKeberangkatanTujuan();

        // Terisi sendiri bila memang cuma satu: memilih dari daftar berisi
        // satu pilihan adalah pekerjaan yang tidak menambah apa pun.
        $this->keberangkatanTujuan = count($daftar) === 1 ? (string) $daftar[0]['id'] : '';
        $this->peringatanPindahPaket = '';
        $this->kelebihanBayar = 0;
    }

    public function pindahPaket(bool $paksa = false): void
    {
        $lewatRab = $this->rabTujuan !== '';

        if (! $lewatRab && ($this->paketTujuan === '' || $this->keberangkatanTujuan === '')) {
            $this->dispatch('toast-error', message: 'Pilih dulu RAB-nya, atau paket dan tanggalnya.');

            return;
        }

        try {
            $balasan = $this->orcha()->kirim("/pendaftaran/{$this->pendaftaranId}/pindah-paket", array_filter([
                'rab_id' => $lewatRab ? (int) $this->rabTujuan : null,
                'travel_package_id' => $this->paketTujuan !== '' ? (int) $this->paketTujuan : null,
                'keberangkatan_id' => $this->keberangkatanTujuan !== '' ? (int) $this->keberangkatanTujuan : null,
                'harga_jual' => $this->hargaJualBaru !== '' ? $this->angkaDari($this->hargaJualBaru) : null,
                'kelebihan' => $this->perlakuanKelebihan ?: null,
                'paksa' => $paksa ?: null,
            ], fn ($nilai) => $nilai !== null));

            \App\Support\HitunganOrcha::lupakanSemua();
            cache()->forget('orcha.perlu-ditindak');

            $this->tutupFormulirPindahPaket();
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Pendaftarannya dipindahkan.');
        } catch (OrchaTidakTerjangkau $e) {
            /*
             | Tiga keadaan berbeda, dan hanya satu yang benar-benar galat.
             |
             | Kuota kurang dan kelebihan bayar keduanya penolakan yang masih
             | bisa dilanjutkan admin — yang pertama dengan penegasan, yang
             | kedua dengan memilih nasib uangnya. Dibaca dari PENANDANYA,
             | bukan dari kalimatnya: mencocokkan kata akan patah pada hari
             | kalimatnya diperhalus.
             */
            if ($e->butuhKeputusanKelebihan()) {
                $this->peringatanPindahPaket = $e->getMessage();
                $this->kelebihanBayar = $e->kelebihan();

                return;
            }

            if ($e->butuhPaksa()) {
                $this->peringatanPindahPaket = $e->getMessage();

                return;
            }

            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public bool $bukaCatatan = false;

    public string $catatanInternal = '';

    public function bukaFormulirCatatan(): void
    {
        $this->catatanInternal = (string) ($this->data['catatan_internal'] ?? '');
        $this->bukaCatatan = true;
        $this->resetValidation();
    }

    public function tutupFormulirCatatan(): void
    {
        $this->bukaCatatan = false;
        $this->catatanInternal = '';
    }

    public function simpanCatatanInternal(): void
    {
        $this->validate(
            ['catatanInternal' => 'nullable|string|max:2000'],
            [],
            ['catatanInternal' => 'catatan internal'],
        );

        try {
            $this->orcha()->ubah("/pendaftaran/{$this->pendaftaranId}", [
                'catatan_internal' => trim($this->catatanInternal) ?: null,
            ]);

            $this->bukaCatatan = false;
            $this->dispatch('order-updated', message: 'Catatan internal tersimpan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /*
     |--------------------------------------------------------------------------
     | Hapus pendaftaran
     |--------------------------------------------------------------------------
     */

    /**
     * Menghapus pendaftaran — untuk kiriman ganda dan salah masuk.
     *
     * Penjaganya ada di Orcha, bukan di sini: yang uangnya sudah masuk ditolak
     * di sana lengkap dengan nominalnya, dan penolakan itu ditampilkan apa
     * adanya. Memeriksanya DUA KALI di dua aplikasi berarti dua aturan yang
     * cepat atau lambat berbeda — dan yang di layar ini yang akan salah,
     * karena ia membaca data yang sudah berumur sepanjang halaman terbuka.
     */
    public function hapusPendaftaran(): void
    {
        try {
            $balasan = $this->orcha()->hapus("/pendaftaran/{$this->pendaftaranId}");

            \App\Support\HitunganOrcha::lupakanSemua();
            cache()->forget('orcha.perlu-ditindak');

            $this->dispatch(
                'orcha-sukses-pindah',
                message: $balasan['pesan'] ?? 'Pendaftaran dihapus.',
                url: route('admin.orcha.pendaftaran'),
            );
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $hasil = $this->muat("/pendaftaran/{$this->pendaftaranId}");
        $this->data = $hasil['data'] ?? [];

        /*
         | HANYA kalau datanya ada. Menulis kunci ke larik yang KOSONG
         | membuatnya berhenti kosong.
         |
         | Lembar tampilannya menjaga diri dengan `@if (empty($pendaftaran))`
         | lalu menggambar keadaan kosong yang sopan — "Sambungan ke Orcha
         | sedang tidak bisa dipakai, atau pendaftarannya sudah dihapus".
         | Baris ini dulu berjalan tanpa syarat, sehingga data kosong dari
         | Orcha yang mati berubah jadi ['riwayat_penggantian' => []]:
         | penjaganya lewat begitu saja, dan halamannya pecah di baris
         | pertama yang menyentuh identitas — ErrorException "Undefined array
         | key nama". Admin melihat layar galat merah, bukan kalimat yang
         | memberitahunya bahwa Orcha-lah yang perlu dinyalakan.
         */
        if ($this->data !== []) {
            $this->data['riwayat_penggantian'] = $this->bernama($this->data['riwayat_penggantian'] ?? []);
        }

        /*
         | Dibuka DI SINI, bukan di mount(): nominal sarannya datang dari
         | $this->data, dan data itu baru ada setelah baris di atas.
         */
        if ($this->mintaFormulirBayar) {
            $this->mintaFormulirBayar = false;
            $this->bukaFormulirBayar();
        }

        /*
         | Juga DI SINI dan bukan di mount(), karena bukaBantuBayar() membaca
         | tagihan.jenis_disarankan dari $this->data. Dipanggil di mount, ia
         | selalu jatuh ke 'dp' — termasuk untuk rombongan yang DP-nya sudah
         | masuk, yang seharusnya ditagih pelunasan.
         */
        if ($this->mintaBantuBayar) {
            $this->mintaBantuBayar = false;
            $this->bukaBantuBayar();
        }

        /*
         | Juga DI SINI, bukan di mount(): tagihannya datang bersama
         | $this->data, dan data itu baru ada setelah baris di atas.
         |
         | Dibuka sendiri kalau memang ada yang masih hidup. Kartunya duduk di
         | dalam tab "Uang", jadi yang datang untuk urusan lain tidak melihat
         | apa pun — sementara yang datang untuk menagih menemukan layarnya
         | persis seperti yang ia tinggalkan.
         */
        if ($this->mintaTagihanDoku) {
            $this->mintaTagihanDoku = false;
            $this->pulihkanTagihanDoku();
        }

        return view('livewire.pages.admin.orcha.pendaftaran.detail', [
            'pilihanPesan' => $this->pilihanPesan(),
            'pendaftaran' => $this->data,
            'pilihanStatus' => $this->rujukan('status_pendaftaran'),
            // Batas pelunasan diambil dari aturan Orcha, bukan ditulis angkanya
            // di sini: sekali H-5 diubah di config sana, halaman ini ikut —
            // dan tenggat yang berbeda antara dua aplikasi adalah janji yang
            // saling bertentangan di depan pelanggan yang sama.
            'aturanBayar' => $this->rujukan('pembayaran'),
            // Pilihan jenis pembayaran datang dari Orcha, bukan diketik di
            // sini: kunci yang berbeda antara kedua aplikasi ditolak validasi
            // di sana, dan penolakannya sampai ke admin sebagai pesan yang
            // tidak menunjuk apa pun.
            'pilihanJenisBayar' => $this->rujukan('jenis_pembayaran'),
            'angsuran' => $this->angsuran(),
            'riwayatSetor' => $this->riwayatSetoran(),
            // Pilihan channel DOKU datang dari Orcha, bukan ditulis ulang di
            // sini: menawarkan channel yang tidak aktif di merchant tidak
            // menghasilkan pesan galat, melainkan halaman DOKU kosong di
            // tangan pelanggan.
            'dokuHidup' => $this->dokuHidup(),
            'metodeDoku' => $this->metodeDoku(),
        ])->layout('livewire.layout.templateindex');
    }

    /**
     * Menerjemahkan pencatat penggantian dari surel menjadi nama.
     *
     * Penggantian yang tercatat sebelum Agustus 2026 menyimpan SUREL admin,
     * karena itu yang dikirim OrchaClient waktu itu. Nilainya sudah terlanjur
     * menempel di data Orcha dan tidak bisa dibetulkan dari sana: Orcha tidak
     * mengenal pengguna lemon, jadi bagi dia surel itu sekadar teks.
     *
     * Yang mengenal keduanya justru halaman ini. Diterjemahkan saat ditampilkan,
     * bukan lewat penulisan ulang data — riwayat penggantian adalah arsip yang
     * menyatakan apa yang terjadi, dan menyuntingnya di belakang layar merusak
     * satu-satunya hal yang membuatnya berguna. Surel yang penggunanya sudah
     * dihapus dibiarkan apa adanya; menggantinya dengan "tidak diketahui"
     * membuang keterangan yang masih bisa dilacak.
     *
     * @param  array<int, array<string, mixed>>  $riwayat
     * @return array<int, array<string, mixed>>
     */
    private function bernama(array $riwayat): array
    {
        $surel = collect($riwayat)
            ->pluck('oleh')
            ->filter(fn ($oleh) => filled($oleh) && str_contains((string) $oleh, '@'))
            ->unique()
            ->values();

        if ($surel->isEmpty()) {
            return $riwayat;
        }

        $nama = User::whereIn('email', $surel)->pluck('name', 'email');

        return collect($riwayat)
            ->map(function ($satu) use ($nama) {
                $satu['oleh'] = $nama[$satu['oleh'] ?? ''] ?? ($satu['oleh'] ?? null);

                return $satu;
            })
            ->all();
    }
}
