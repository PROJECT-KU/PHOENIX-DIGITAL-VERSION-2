<?php

namespace App\Livewire\Pages\Admin\Orcha\Pembayaran;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Livewire\Pages\Admin\Orcha\Pembayaran\Concerns\KabarPembayaran;
use Livewire\Component;

/**
 * Bukti transfer yang dikirim pelanggan lewat formulir di website.
 *
 * Menggantikan kebiasaan mengumpulkan bukti di percakapan WhatsApp: satu open
 * trip berisi enam peserta yang masing-masing membayar dua kali, dan pada H-5
 * pertanyaan "siapa yang belum lunas" harus bisa dijawab dalam hitungan menit.
 */
class OrchaPembayaranList extends Component
{
    use KabarPembayaran;
    use MemanggilOrcha;

    /**
     * Kata cari boleh datang dari alamatnya.
     *
     * Dipakai tautan "Kelola pembayaran ini" di halaman detail pendaftaran:
     * admin yang menekannya sedang melihat SATU pesanan, dan mendaratkannya di
     * seluruh daftar berarti menyuruhnya mengetik ulang kode yang barusan ada
     * di layarnya.
     *
     * Hanya dibaca saat halaman dibuka. Sesudah itu kotak carinya milik admin
     * sepenuhnya — Livewire tidak memuat ulang halaman, jadi ketikannya tidak
     * pernah tertimpa oleh alamat yang sudah lewat.
     *
     * Dipasang di sini, bukan sebagai #[Url] di MemanggilOrcha: trait itu
     * dipakai enam daftar lain, dan menambahkan pengikatan alamat di sana
     * mengubah perilaku semuanya sekaligus demi satu tautan.
     */
    public function mount(): void
    {
        $this->cari = trim((string) request()->query('cari', ''));
    }

    /**
     * Hanya bukti yang kodenya tidak menunjuk pesanan mana pun.
     *
     * Bukan status, melainkan pertanyaan tersendiri — dan satu-satunya perkara
     * di layar ini yang uangnya sudah berpindah sementara catatannya belum
     * menempel ke pesanan siapa pun. Selama ini menemukannya berarti membaca
     * daftar baris demi baris sampai terlihat tulisan merahnya.
     */
    public bool $takDikenal = false;

    public string $tabAktif = 'semua';

    /**
     * Trip saja, sewa saja, atau dua-duanya.
     *
     * Satu daftar memuat bukti dari dua jenis pesanan yang pekerjaannya
     * berbeda: bukti trip dicocokkan dengan peserta dan kursi, bukti sewa
     * dengan unit dan jadwal serah-terima. Mencarinya satu per satu di daftar
     * campuran berarti membaca kolomnya baris demi baris.
     *
     * BUKAN tab. Tab di layar ini menjawab "sudah dicek atau belum"; ini
     * menjawab "pesanan yang mana" — dua pertanyaan yang boleh ditanyakan
     * bersamaan, dan menggabungkannya jadi satu deret memaksa admin memilih
     * salah satu.
     *
     * '' berarti dua-duanya.
     */
    public string $jenisPesanan = '';

    /** Label pemilihnya; kuncinya sama dengan yang diterima Orcha. */
    public const JENIS_PESANAN = [
        '' => 'Trip & sewa',
        'trip' => 'Pendaftaran trip',
        'sewa' => 'Sewa kendaraan',
    ];

    /**
     | Tab yang tersedia: label, ikon, warna.
     |
     | Dikelompokkan dua, sama seperti Pendaftaran Trip dan Sewa Kendaraan:
     | yang pertama CARA MELIHAT daftar, yang kedua DAFTAR PEKERJAAN. Digabung
     | begitu saja, "Kode tak dikenal" tenggelam jadi salah satu pilihan
     | menonton — padahal ia satu-satunya yang uangnya sudah masuk tanpa
     | tercatat pada pesanan siapa pun.
     */
    public const TAB = [
        'semua' => ['Semua', 'bi-grid-fill', '#7c3aed'],
        'menunggu' => ['Menunggu dicek', 'bi-hourglass-split', '#d97706'],
        'diterima' => ['Diterima', 'bi-check-circle-fill', '#16a34a'],
        'ditolak' => ['Ditolak', 'bi-x-circle-fill', '#e11d48'],
        'tak_dikenal' => ['Kode tak dikenal', 'bi-patch-question-fill', '#b45309'],
    ];

    /*
     | "Dicek", bukan "diperiksa".
     |
     | Satu layar ini memakai tiga tulisan untuk satu pekerjaan yang sama:
     | status_label dari Orcha berbunyi "Menunggu dicek" dan tidak bisa diubah
     | dari lemon, sedangkan tulisan buatan sendiri di sini dan di tombol
     | barisnya sempat berbunyi "diperiksa". Dua kata untuk satu pekerjaan
     | memaksa pembaca menduga-duga apakah keduanya hal yang berbeda — dan
     | yang paling sering salah menduga justru admin yang paling jarang
     | membuka layar ini.
     */
    public const GRUP_TAB = [
        ['Keadaan bukti', 'Sudah dicek atau belum', ['semua', 'menunggu', 'diterima', 'ditolak']],
        ['Perlu dikerjakan hari ini', 'Jangan didiamkan', ['tak_dikenal']],
    ];

    /**
     * Pindah tab.
     *
     * Menerjemahkan satu pilihan jadi dua keadaan di balik layar. Admin tidak
     * perlu tahu bahwa "Kode tak dikenal" sebenarnya saringan lain jenisnya
     * daripada "Diterima".
     */
    public function setTab(string $tab): void
    {
        $this->tabAktif = array_key_exists($tab, self::TAB) ? $tab : 'semua';

        $this->takDikenal = $this->tabAktif === 'tak_dikenal';
        $this->filterStatus = in_array($this->tabAktif, ['semua', 'tak_dikenal'], true)
            ? ''
            : $this->tabAktif;

        $this->halaman = 1;
    }

    /**
     * Saringan ikut dikosongkan, termasuk tabnya.
     *
     * Menimpa milik trait: layar ini punya saringan di luar cari & status, dan
     * tombol yang menyisakan satu saringan hidup justru membingungkan —
     * daftarnya tetap terpotong padahal admin merasa sudah membersihkan
     * semuanya.
     */
    public function bersihkanSaringan(): void
    {
        $this->reset(['cari', 'filterStatus', 'takDikenal', 'jenisPesanan']);
        $this->tabAktif = 'semua';
        $this->halaman = 1;
    }

    public function adaSaringan(): bool
    {
        return $this->cari !== '' || $this->filterStatus !== ''
            || $this->takDikenal || $this->jenisPesanan !== '';
    }

    /**
     * Ganti jenis pesanan, selalu kembali ke halaman 1.
     *
     * Tanpa ini admin yang sedang di halaman 4 lalu menyaring ke sewa
     * mendarat di halaman 4 dari daftar yang cuma punya satu halaman — dan
     * yang terbaca "tidak ada bukti sewa sama sekali".
     */
    public function updatedJenisPesanan(): void
    {
        $this->jenisPesanan = array_key_exists($this->jenisPesanan, self::JENIS_PESANAN)
            ? $this->jenisPesanan
            : '';

        $this->halaman = 1;
    }

    public function render()
    {
        $hasil = $this->muat('/pembayaran', $this->parameterDaftar(array_filter([
            // Dikirim hanya saat menyala. Mengirim 0 membuat Orcha membaca
            // parameternya ada, dan daftar biasa ikut tersaring.
            'tak_dikenal' => $this->takDikenal ? 1 : null,

            // Sama alasannya: '' yang terkirim membuat Orcha membaca
            // parameternya ada. Di sana nilai tak dikenal memang tidak
            // menyaring apa pun, tapi bergantung pada itu berarti menitipkan
            // perilaku layar ini pada cabang default di seberang.
            'pesanan' => $this->jenisPesanan ?: null,
        ], fn ($nilai) => $nilai !== null)));

        $meta = $hasil['meta'] ?? [];

        return view('livewire.pages.admin.orcha.pembayaran.index', [
            'daftar' => $hasil['data'] ?? [],
            'meta' => $meta,
            /*
             | $pilihanStatus TIDAK lagi dikirim.
             |
             | Dulu mengisi satu pemilih status di bilah saringan; statusnya
             | sekarang jadi tab, dan labelnya datang dari self::TAB supaya
             | ikon serta warnanya hidup di satu tempat yang sama. Membiarkan
             | kirimannya berarti satu panggilan /rujukan ke Orcha untuk
             | mengisi sesuatu yang tidak digambar siapa pun.
             */
            'tabs' => self::TAB,
            'grupTab' => self::GRUP_TAB,
            'jenisPesananPilihan' => self::JENIS_PESANAN,
            /*
             | Angka di tab. Dibaca dengan ?? : Orcha yang belum dideploy tidak
             | mengirim kunci ini sama sekali, dan tab tanpa angka masih
             | berguna — sedangkan halaman yang mati karenanya tidak.
             */
            'jumlahTab' => $meta['jumlah_tab'] ?? [],
        ])->layout('livewire.layout.templateindex');
    }
}
