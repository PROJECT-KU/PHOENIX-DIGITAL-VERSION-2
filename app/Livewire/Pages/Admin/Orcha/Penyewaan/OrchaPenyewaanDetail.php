<?php

namespace App\Livewire\Pages\Admin\Orcha\Penyewaan;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\BagianUnit;
use App\Livewire\Pages\Admin\Orcha\Concerns\IsianRupiah;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Livewire\Pages\Admin\Orcha\Concerns\MembacaRekeningTransfer;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Satu penyewaan, selengkapnya.
 *
 * Daftar sewa menjawab "siapa yang menyewa apa". Halaman ini menjawab yang
 * ditanyakan sesudahnya, dan biasanya saat unitnya sedang berdiri di depan
 * loket: jam berapa seharusnya kembali, sudah telat berapa lama, bagian mana
 * yang rusak dibanding saat diserahkan, dan berapa yang harus ditagih.
 */
class OrchaPenyewaanDetail extends Component
{
    use BagianUnit;
    use IsianRupiah;
    use MemanggilOrcha;
    use MembacaRekeningTransfer;
    use WithFileUploads;

    public int $penyewaanId;

    public array $data = [];

    /**
     * Isian vendor & modal.
     *
     * Dipisah dari $data karena keduanya SEDANG DIKETIK: $data ditulis ulang
     * tiap render dari jawaban Orcha, dan isian yang ikut ditulis ulang
     * kehilangan ketikan admin setiap kali ada permintaan lain lewat.
     */
    public string $vendorId = '';

    public string $modal = '';

    public bool $borangVendor = false;

    /* ---- Uang masuk ---- */

    /**
     * Pembayaran sewa yang diterima admin sendiri.
     *
     * Sampai sekarang halaman ini bisa MEMBACAKAN uang yang sudah masuk —
     * barisnya ada di rincian tagihan — tapi tidak bisa mencatatnya. Satu-
     * satunya cara angka itu terisi adalah penyewa kebetulan mengunggah
     * buktinya sendiri lewat borang publik. Penyewa yang membayar tunai di
     * loket, atau yang cuma mengabari lewat WhatsApp, tidak pernah tercatat:
     * statusnya bisa dimajukan ke "DP Masuk" sementara jumlah uangnya tidak
     * ada di mana pun.
     */
    public bool $borangBayar = false;

    public array $bayar = [];

    /**
     * Tangkapan mutasi rekening; BOLEH kosong — sama seperti di layar trip.
     *
     * Yang mencatat di sini justru orang yang SUDAH mengecek. Mewajibkan
     * gambar berarti pembayaran yang nyata tidak tercatat karena kurang
     * sebuah berkas, dan yang terjadi berikutnya bukan admin mengejar
     * gambarnya melainkan pembayarannya tidak dicatat sama sekali.
     */
    public $buktiBayar;

    /* ---- Borang "tanya vendor": siapa yang sudah ditelepon untuk pesanan ini ---- */

    public bool $borangTanya = false;

    public string $tanyaVendorId = '';

    public string $tanyaJawaban = 'menunggu';

    public string $tanyaHarga = '';

    public string $tanyaCatatan = '';

    /**
     * Borangnya diminta terbuka lewat ?bayar=1.
     *
     * Dipakai lembar serah terima: DP sewa hampir selalu ditransfer di hari
     * unitnya diserahkan — sering sambil admin masih berdiri di samping mobil
     * — dan tanpa ini mencatatnya berarti mencari pesanannya lagi di daftar,
     * membukanya, lalu menekan satu tombol lagi.
     *
     * Sengaja TIDAK publik, persis seperti kembarannya di layar trip: ini
     * permintaan sekali pakai milik permintaan HTTP pertama. Dijadikan
     * properti Livewire, ia bertahan dan borangnya terbuka sendiri lagi
     * setiap kali admin menutupnya.
     */
    private bool $mintaBorangBayar = false;

    /**
     * Borang ubah diminta terbuka lewat ?ubah=1.
     *
     * Dipakai tombol "Ubah" di daftar penyewaan: membetulkan satu tanggal
     * adalah koreksi yang paling sering, dan tanpa ini jalannya buka
     * pesanannya, cari tombolnya, baru mengetik.
     *
     * Sengaja TIDAK publik, dengan alasan yang sama seperti kembarannya di
     * atas: ini permintaan sekali pakai milik permintaan HTTP pertama.
     * Dijadikan properti Livewire, ia bertahan dan borangnya terbuka
     * sendiri lagi setiap kali admin menutupnya.
     */
    private bool $mintaBorangUbah = false;

    public function mount(int $penyewaan): void
    {
        $this->penyewaanId = $penyewaan;
        $this->mintaBorangBayar = request()->boolean('bayar');
        $this->mintaBorangUbah = request()->boolean('ubah');
    }

    /**
     * Buka borang vendor, terisi keadaan yang sekarang.
     *
     * Diisi saat DIBUKA, bukan di mount(): mount hanya jalan sekali, dan
     * sesudah disimpan sekali isinya akan tertinggal di nilai lama.
     */
    public function bukaBorangVendor(): void
    {
        $this->vendorId = (string) (data_get($this->data, 'vendor.id') ?? '');
        $this->modal = ($this->data['modal'] ?? null) !== null
            ? number_format((int) $this->data['modal'], 0, ',', '.')
            : '';
        $this->borangVendor = true;
    }

    public function tutupBorangVendor(): void
    {
        $this->borangVendor = false;
    }

    /**
     * Isi borang dari saran katalog unit.
     *
     * Modal SELALU diisi — itu yang diminta tombolnya. Vendor hanya diisi kalau
     * pemilihnya masih kosong: admin yang sudah memilih vendor lain melakukannya
     * dengan alasan (unit aslinya dipakai pesanan lain, vendornya tidak angkat
     * telepon), dan tombol yang menimpanya membatalkan keputusan itu tanpa
     * memberi tahu.
     *
     * Tidak menyimpan apa pun. Angkanya masih bisa dikoreksi, dan Simpan tetap
     * harus ditekan — saran yang langsung tersimpan adalah saran yang tidak
     * pernah sempat ditolak.
     */
    public function pakaiSaranModal(): void
    {
        $saran = $this->data['saran_modal'] ?? null;

        if (! is_array($saran) || ($saran['jumlah'] ?? null) === null) {
            return;
        }

        $this->modal = number_format((int) $saran['jumlah'], 0, ',', '.');

        $vendorSaran = $saran['vendor']['id'] ?? null;

        if ($vendorSaran !== null && $this->vendorId === '') {
            $this->vendorId = (string) $vendorSaran;
        }

        $this->dispatch('order-updated', message: 'Angka katalog dimasukkan. Periksa dulu, lalu tekan Simpan.');
    }

    public function bukaBorangTanya(?int $vendorId = null): void
    {
        /*
         | Dibuka dengan vendor yang sudah terpilih kalau barisnya yang ditekan
         | — tombol "ubah jawaban" pada baris penawaran memakai jalan yang sama
         | dengan tombol "tanya vendor" di kepala, jadi tidak ada dua borang
         | yang harus dijaga tetap sama.
         */
        $ada = collect($this->data['penawaran'] ?? [])
            ->firstWhere('vendor_id', $vendorId);

        $this->tanyaVendorId = $vendorId !== null ? (string) $vendorId : '';
        $this->tanyaJawaban = $ada['jawaban'] ?? 'menunggu';
        $this->tanyaHarga = ($ada['harga'] ?? null) !== null
            ? number_format((int) $ada['harga'], 0, ',', '.')
            : '';
        $this->tanyaCatatan = (string) ($ada['catatan'] ?? '');
        $this->borangTanya = true;
    }

    public function tutupBorangTanya(): void
    {
        $this->borangTanya = false;
    }

    /**
     * Catat satu vendor sebagai sudah ditanya, atau perbarui jawabannya.
     *
     * Satu baris per vendor per pesanan — peladen yang menegakkannya, jadi
     * menekan ini dua kali untuk vendor yang sama memperbarui barisnya, bukan
     * menambah baris kembar.
     */
    public function simpanTanya(): void
    {
        if ($this->tanyaVendorId === '') {
            $this->dispatch('toast-error', message: 'Pilih dulu vendor yang ditanya.');

            return;
        }

        $angka = preg_replace('/\D/', '', $this->tanyaHarga);

        $this->kirimPerubahan(
            "/penyewaan/{$this->penyewaanId}/penawaran",
            [
                'vendor_id' => (int) $this->tanyaVendorId,
                'jawaban' => $this->tanyaJawaban,
                /*
                 | Kosong dikirim sebagai null, BUKAN nol. Vendor yang menjawab
                 | "bisa" tanpa menyebut harga adalah keadaan sehari-hari; nol
                 | di situ terbaca sebagai unit gratis begitu angkanya dipakai
                 | jadi modal.
                 */
                'harga' => $angka === '' ? null : (int) $angka,
                'catatan' => $this->tanyaCatatan !== '' ? $this->tanyaCatatan : null,
            ],
            'Jawaban vendor dicatat di Orcha.',
            metode: 'post',
        );

        $this->borangTanya = false;
    }

    public function hapusTanya(int $penawaranId): void
    {
        $this->kirimPerubahan(
            "/penyewaan/{$this->penyewaanId}/penawaran/{$penawaranId}",
            [],
            'Catatan penawaran dihapus.',
            metode: 'delete',
        );
    }

    /**
     * Pakai harga satu penawaran sebagai modal, dan vendornya sebagai vendor.
     *
     * Hanya MENGISI borangnya — Simpan tetap ditekan sendiri. Penawaran adalah
     * proses mencari; memasang vendor begitu tombol ini ditekan menghapus
     * langkah di mana admin masih bisa berubah pikiran.
     */
    public function pakaiPenawaran(int $vendorId): void
    {
        $baris = collect($this->data['penawaran'] ?? [])->firstWhere('vendor_id', $vendorId);

        if (! is_array($baris)) {
            return;
        }

        $this->bukaBorangVendor();
        $this->vendorId = (string) $vendorId;

        // Harga yang belum disebut tidak mengosongkan modal yang sudah ada:
        // yang diminta tombolnya adalah memakai penawaran ini, dan penawaran
        // tanpa harga tidak punya angka untuk dipakai.
        if (($baris['harga'] ?? null) !== null) {
            $this->modal = number_format((int) $baris['harga'], 0, ',', '.');
        }

        $this->dispatch('order-updated', message: 'Vendor dan harganya dimasukkan. Periksa dulu, lalu tekan Simpan.');
    }

    /**
     * Vendor mana saja yang bisa memasok unit pesanan ini.
     *
     * Datang utuh dari Orcha — lemon TIDAK menghitung ulang modal maupun
     * untungnya. Menghitungnya di sini berarti rumus kedua untuk angka uang
     * yang sama, dan selisihnya muncul sebagai dua angka berbeda di dua layar
     * untuk pesanan yang sama tanpa satu pun galat.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pilihanVendor(): array
    {
        return array_values(array_filter(
            (array) ($this->data['pilihan_vendor'] ?? []),
            'is_array',
        ));
    }

    /**
     * Pakai satu baris pilihan vendor: vendornya dan modal hitungannya.
     *
     * Hanya MENGISI borangnya — Simpan tetap ditekan sendiri, sebentuk dengan
     * pakaiPenawaran(). Memasang vendor begitu tombol ini ditekan menghapus
     * langkah di mana admin masih bisa berubah pikiran, dan di layar yang
     * memperlihatkan tiga vendor berdampingan langkah itu justru intinya.
     */
    public function pakaiPilihanVendor(int $vendorId): void
    {
        $baris = collect($this->pilihanVendor())->firstWhere('vendor_id', $vendorId);

        if (! is_array($baris)) {
            return;
        }

        $this->bukaBorangVendor();
        $this->vendorId = (string) $vendorId;

        /*
         | Modal diisi HANYA dari baris yang modalnya benar-benar terhitung.
         |
         | Baris riwayat sengaja tidak punya modal — angkanya untuk durasi
         | yang lain. Memakai modal_terakhir di sini berarti mengisikan harga
         | sewa 2 hari ke pesanan 5 hari, dan angka itu akan tersimpan sebagai
         | modal yang dipakai menghitung untung.
         */
        if (($baris['modal'] ?? null) !== null) {
            $this->modal = number_format((int) $baris['modal'], 0, ',', '.');

            $this->dispatch('order-updated', message: 'Vendor dan modalnya dimasukkan. Periksa dulu, lalu tekan Simpan.');

            return;
        }

        $this->dispatch('order-updated', message: 'Vendornya dimasukkan. Modalnya belum ada angkanya — isi sendiri, lalu tekan Simpan.');
    }

    /**
     * Simpan vendor pemasok unit dan modal yang dibayarkan kepadanya.
     *
     * Modal kosong dikirim sebagai null, BUKAN nol. Nol berarti gratis;
     * kosong berarti belum dicatat, dan hanya yang kedua yang membuat layar
     * ini jujur mengatakan untungnya belum diketahui.
     */
    public function simpanVendor(): void
    {
        $angka = preg_replace('/\D/', '', $this->modal);

        $this->kirimPerubahan(
            "/penyewaan/{$this->penyewaanId}/vendor",
            [
                'vendor_id' => $this->vendorId !== '' ? (int) $this->vendorId : null,
                'modal' => $angka === '' ? null : (int) $angka,
            ],
            'Vendor dan modal sewa disimpan di Orcha.'
        );

        $this->borangVendor = false;
    }

    public function bukaFormulirBayar(): void
    {
        $this->kosongkanBayar();

        // Atas nama pengirim hampir selalu si penyewa. Diisikan lebih dulu
        // supaya yang paling sering benar tidak perlu diketik tiap kali.
        $this->bayar['atas_nama_pengirim'] = (string) ($this->data['nama'] ?? '');

        /*
         | Jenis dan nominalnya diisikan dari tagihan, bukan dikosongkan.
         |
         | Angka yang diketik di sini bukan angka bebas: admin sedang
         | mencocokkan mutasi rekening dengan tagihan yang Orcha sudah hitung.
         | Mengetiknya ulang berarti mengetik ulang angka yang sudah tertulis
         | di layar yang sama — dan pada angka jutaan itulah satu digit paling
         | mudah hilang. Tetap boleh disunting: transfer sering datang tidak
         | persis sebesar tagihan.
         */
        $tagihan = $this->data['tagihan'] ?? [];
        $jenis = (string) ($tagihan['jenis_disarankan'] ?? 'dp');
        $this->bayar['jenis'] = $jenis;

        $saran = (int) ($tagihan[$jenis === 'dp' ? 'dp' : 'sisa'] ?? 0);

        if ($saran > 0) {
            $this->bayar['nominal'] = $this->keRupiah($saran);
        }

        $this->borangBayar = true;
        $this->resetValidation();
    }

    public function tutupFormulirBayar(): void
    {
        $this->borangBayar = false;
        $this->kosongkanBayar();
        $this->resetValidation();
    }

    private function kosongkanBayar(): void
    {
        $this->bayar = [
            'nominal' => '',
            'tanggal_transfer' => now()->toDateString(),
            'bank_pengirim' => '',
            'atas_nama_pengirim' => '',
            'jenis' => 'dp',
            'catatan' => '',
        ];

        $this->buktiBayar = null;
    }

    /**
     * Mencatat uang yang sudah diterima.
     *
     * Bentuknya sengaja sama persis dengan layar Detail Pendaftaran Trip,
     * sampai ke pesan galatnya: admin yang sama memakai kedua layar, dan dua
     * borang yang menanyakan hal yang sama dengan cara berbeda membuat yang
     * satu terasa salah setiap kali ia pindah dari yang lain.
     */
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
            // Dua jalur karena unggah() memang menuntut sebuah berkas, dan
            // memaksa multipart saat tidak ada berkasnya cuma menambah satu
            // bentuk kiriman yang harus ikut dipikirkan setiap kali disunting.
            $hasil = $this->buktiBayar
                ? $this->orcha()->unggah(
                    "/penyewaan/{$this->penyewaanId}/pembayaran",
                    'bukti',
                    $this->buktiBayar,
                    $isi,
                )
                : $this->orcha()->kirim("/penyewaan/{$this->penyewaanId}/pembayaran", $isi);

            cache()->forget('orcha.perlu-ditindak');

            $this->tutupFormulirBayar();
            $this->dispatch('order-updated',
                message: $hasil['pesan'] ?? 'Pembayaran dicatat.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Borang alasan pembatalan sedang terbuka.
     *
     * Memilih "Batal" di kotak keadaan TIDAK langsung membatalkan: ia membuka
     * borang ini. Tanpa itu, status batal terpasang tanpa satu kata pun, dan
     * tiga bulan kemudian tidak ada yang bisa menjawab kenapa — padahal yang
     * dicari nanti bukan satu pesanan melainkan POLANYA: vendor yang sering
     * membatalkan karena unitnya ternyata tidak ada.
     */
    public bool $borangBatal = false;

    /** @var array<string, string> */
    public array $batal = ['alasan' => '', 'catatan' => ''];

    /* ---- Tautan bayar: penyewa membayar sendiri, tanpa transfer manual ---- */

    /**
     * Alurnya nyata dan sudah berjalan tanpa alat: penyewa bertanya lewat
     * WhatsApp, admin menjawab "transfer ke rekening ini", penyewa
     * mengirim tangkapan layarnya, dan admin mencocokkannya sendiri
     * dengan mutasi rekening. Tiga langkah terakhir itulah yang paling
     * sering gagal.
     *
     * Mesinnya (MulaiPembayaranDoku) sudah menerima pesanan sewa sejak
     * lama; yang belum ada cuma pintunya.
     */
    public bool $borangTautan = false;

    public string $tautanJenis = 'dp';

    public string $tautanNominal = '';

    /**
     * Kode channel DOKU. Kosong = penyewa memilih sendiri di halaman DOKU.
     *
     * Ditambahkan supaya layar ini sebentuk dengan "Catat Sewa": dua layar
     * yang menagih hal yang sama dengan pilihan yang berbeda adalah dua layar
     * yang akan menyimpang diam-diam — dan admin yang berpindah di antaranya
     * mengira salah satunya rusak.
     */
    public string $tautanMetode = '';

    /**
     * Jalur yang dipilih admin: '' (belum), 'transfer', atau 'doku'.
     *
     * Sampai 22 Des 2026 layar ini hanya menawarkan DOKU, sementara "Catat
     * Sewa" menawarkan keduanya. Akibatnya nyata dan dilaporkan pemilik
     * proyek: begitu halaman Catat Sewa ditinggalkan, satu-satunya jalan
     * menjawab "bayarnya ke mana" lewat transfer adalah mengetik ulang nomor
     * rekening dari ingatan — padahal pesanannya persis sama. Pertanyaan
     * penyewa tidak berubah hanya karena admin berpindah halaman.
     */
    public string $tautanCara = '';

    /** @var array<string, mixed> */
    public array $tagihanTautan = [];

    /**
     * Berapa kali cicilan yang dipilih admin. 0 = belum memilih.
     *
     * Admin MEMILIH dari yang diizinkan Orcha. Batasnya ditentukan harga
     * pesanan dan jarak sampai unit diserahkan, keduanya hidup di sana.
     */
    public int $cicilanTermin = 0;

    /** @var array<string, mixed>|null Jawaban /angsuran, dibaca sekali per daur. */
    private ?array $cicilanTersimpan = null;

    /**
     * Keadaan cicilan pesanan ini menurut Orcha.
     *
     * Syaratnya TIDAK diketik di lemon: ambang satu juta hidup di
     * orcha.pembayaran.angsuran.tangga, satu tangga untuk trip maupun sewa.
     * Ambang kedua yang disalin ke sini akan ketinggalan diubah.
     *
     * @return array<string, mixed>
     */
    public function cicilan(): array
    {
        /*
         | ambil() langsung, BUKAN muat(): muat() menuliskan kegagalannya ke
         | $this->galat, pita merah yang di layar ini berarti "pesanannya
         | gagal dimuat". Yang gagal cuma pertanyaan tambahan tentang
         | cicilan, dan halamannya sendiri sudah tergambar lengkap.
         */
        try {
            return $this->cicilanTersimpan ??= (array) ($this->orcha()->ambil(
                "/penyewaan/{$this->penyewaanId}/angsuran"
            )['data'] ?? []);
        } catch (OrchaTidakTerjangkau) {
            return $this->cicilanTersimpan = [];
        }
    }

    /** @return array<string, mixed>|null */
    public function rencanaCicilan(): ?array
    {
        return $this->cicilan()['rencana'] ?? null;
    }

    public function bolehDicicil(): bool
    {
        return (bool) ($this->cicilan()['boleh_diangsur'] ?? false);
    }

    /**
     * Terbitkan rencana cicilannya.
     *
     * Jumlah terminnya tetap diperiksa Orcha: batasnya bergantung pada
     * tanggal mulai sewa, dan tanggal itu bisa berubah antara layar dibuka
     * dan tombol ditekan.
     */
    public function buatRencanaCicilan(): void
    {
        if ($this->cicilanTermin < 2) {
            $this->dispatch('toast-error', message: 'Pilih dulu berapa kali cicilannya.');

            return;
        }

        try {
            $jawaban = $this->orcha()->kirim(
                "/penyewaan/{$this->penyewaanId}/angsuran",
                ['jumlah_termin' => $this->cicilanTermin],
            );
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        $this->cicilanTersimpan = null;

        $this->dispatch('order-updated',
            message: $jawaban['pesan'] ?? 'Rencana cicilan dibuat.');
    }

    /**
     * Batalkan rencananya.
     *
     * Tagihannya TIDAK ikut berubah, dan Orcha yang menyebutkannya di pesan
     * balasan — uang yang sudah masuk tetap masuk, sisanya tetap sisa.
     */
    public function batalkanRencanaCicilan(): void
    {
        try {
            $jawaban = $this->orcha()->hapus("/penyewaan/{$this->penyewaanId}/angsuran");
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        $this->cicilanTersimpan = null;
        $this->cicilanTermin = 0;

        $this->dispatch('order-updated',
            message: $jawaban['pesan'] ?? 'Rencana cicilan dibatalkan.');
    }

    public function bukaFormulirTautan(): void
    {
        /*
         | Syaratnya KEDUA jalur, bukan DOKU saja.
         |
         | Sebelumnya borang ini menolak terbuka begitu DOKU dimatikan —
         | padahal yang mati cuma satu dari dua jalurnya, dan nomor rekening
         | tetap ada di Orcha. Admin lalu mengetiknya dari ingatan, dan nomor
         | rekening yang diketik dari ingatan adalah nomor yang cepat atau
         | lambat salah satu digitnya.
         |
         | Yang tetap: borang yang terbuka lalu menolak saat disimpan lebih
         | membingungkan daripada borang yang tidak terbuka. Karena itu ia
         | tidak terbuka saat KEDUANYA mati.
         */
        if (! $this->dokuHidup() && $this->rekeningTransfer() === []) {
            $this->dispatch('toast-error',
                message: 'Belum ada cara bayar yang aktif — rekening maupun DOKU.');

            return;
        }

        $this->tautanJenis = 'dp';
        $this->tautanNominal = '';
        $this->tautanMetode = '';
        $this->cicilanTermin = 0;

        /*
         | Jalurnya dipilih sendiri oleh admin, KECUALI kalau cuma satu yang
         | hidup: menampilkan dua kartu pilihan yang salah satunya tidak bisa
         | ditekan hanya menambah satu ketukan tanpa menambah satu pilihan.
         */
        $this->tautanCara = match (true) {
            ! $this->dokuHidup() => 'transfer',
            $this->rekeningTransfer() === [] => 'doku',
            default => '',
        };

        $this->resetValidation();
        $this->borangTautan = true;
    }

    /**
     * Pilih jalur bayarnya; menekan yang sama lagi menutupnya.
     *
     * Menutup kembali itu disengaja, sama seperti di "Catat Sewa": panel yang
     * tidak bisa ditutup memaksa admin menggulir melewatinya setiap kali ia
     * salah tekan.
     */
    public function pilihCaraTautan(string $cara): void
    {
        if (! in_array($cara, ['transfer', 'doku'], true)) {
            return;
        }

        // Diperiksa DI SINI juga, bukan hanya saat menggambar kartunya:
        // muatan Livewire bisa dikirim tanpa pernah melewati kartu apa pun.
        if ($cara === 'doku' && ! $this->dokuHidup()) {
            $this->dispatch('toast-error', message: 'Pembayaran lewat DOKU sedang dimatikan.');

            return;
        }

        if ($cara === 'transfer' && $this->rekeningTransfer() === []) {
            $this->dispatch('toast-error', message: 'Nomor rekening belum disetel di Orcha.');

            return;
        }

        $this->tautanCara = $this->tautanCara === $cara ? '' : $cara;
        $this->resetValidation();
    }

    /**
     * Teks nominal yang sedang ditagih, untuk DIBACAKAN — bukan untuk dihitung.
     *
     * null berarti "tidak bisa disebut angkanya di sini", dan pemanggilnya
     * wajib diam soal angka alih-alih menebak. Cicilan masuk kategori itu:
     * nominal terminnya ditentukan rencana yang hidup di Orcha, dan angka
     * yang ditebak lemon adalah angka yang berbeda dari yang ditagih.
     */
    public function nominalDitagihTautan(): ?string
    {
        $tagihan = $this->data['tagihan'] ?? [];

        return match ($this->tautanJenis) {
            'dp' => $tagihan['dp_teks'] ?? null,
            'pelunasan' => $tagihan['sisa_teks'] ?? null,
            'sebagian' => ($angka = $this->angkaDari($this->tautanNominal)) > 0
                ? 'Rp '.number_format($angka, 0, ',', '.')
                : null,
            default => null,
        };
    }

    /**
     * Pesan siap kirim berisi rekeningnya.
     *
     * Disusun di sini, bukan diketik admin — alasan yang sama dengan di
     * "Catat Sewa": nomor rekening yang diketik ulang tiap percakapan adalah
     * nomor yang cepat atau lambat salah satu digitnya.
     */
    public function pesanTransferTautan(): string
    {
        $rekening = $this->rekeningTransfer();

        if ($rekening === []) {
            return '';
        }

        $unit = data_get($this->data, 'kendaraan.sebutan')
            ?: data_get($this->data, 'kendaraan.nama', 'kendaraan');

        $baris = [
            'Halo '.($this->data['nama'] ?? '').', untuk sewa '.$unit
                .(($this->data['kode'] ?? null) ? ' dengan kode '.$this->data['kode'] : '').':',
            '',
            'Pembayarannya bisa ditransfer ke:',
            $rekening['bank'],
            $rekening['nomor'],
            'a.n. '.$rekening['atas_nama'],
        ];

        $ditagih = $this->nominalDitagihTautan();

        if ($ditagih !== null) {
            $tagihan = $this->data['tagihan'] ?? [];

            $baris[] = '';
            $baris[] = match ($this->tautanJenis) {
                'dp' => 'Uang mukanya '.($tagihan['dp_persen'] ?? 30).'% = '.$ditagih.'.',
                'pelunasan' => 'Yang ditransfer '.$ditagih.' — seluruh sisanya.',
                default => 'Yang ditransfer '.$ditagih.'.',
            };
        }

        $baris[] = '';
        $baris[] = 'Setelah transfer, mohon kirimkan buktinya ke nomor ini ya. Terima kasih.';

        return implode("\n", $baris);
    }

    public function tutupFormulirTautan(): void
    {
        $this->borangTautan = false;
        $this->tautanCara = '';
        $this->resetValidation();
    }

    public function buatkanTautan(): void
    {
        /*
         | Diperiksa DI SINI juga, bukan hanya saat menggambar tombolnya.
         |
         | Tombolnya memang sudah disembunyikan saat DOKU mati, tapi dialog
         | bukan pengaman dan tombol yang hilang juga bukan: muatan Livewire
         | bisa dikirim tanpa pernah melewati tombol apa pun — borangnya juga
         | bisa sudah terbuka saat DOKU dimatikan di dasbor DOKU semenit lalu.
         | Tanpa ini yang muncul galat 422 dari Orcha, yang terbaca sebagai
         | sistem rusak, bukan sebagai setelan yang sedang mati.
         */
        if (! $this->dokuHidup()) {
            $this->borangTautan = false;

            $this->dispatch('toast-error', message: 'Pembayaran lewat DOKU sedang dimatikan. Minta penyewa transfer '
                .'ke rekening, lalu catat uangnya di sini begitu diterima.');

            return;
        }

        $this->validate([
            'tautanJenis' => 'required|in:dp,pelunasan,cicilan,sebagian',
        ], [], ['tautanJenis' => 'jenis pembayaran']);

        /*
         | 'cicilan' di layar, 'angsuran' di Orcha — kata layarnya memakai
         | kata yang dipakai penyewa, nama jenis di API tetap sama dengan
         | jalur trip. Satu peta, di satu tempat.
         */
        $jenis = $this->tautanJenis === 'cicilan' ? 'angsuran' : $this->tautanJenis;

        /*
         | Tanpa rencana tidak ada termin yang bisa ditagih. Orcha menjawab
         | "Tidak ada tagihan yang bisa dibayar untuk pilihan itu" — benar,
         | tapi tidak memberi tahu admin apa yang harus ia lakukan.
         */
        if ($jenis === 'angsuran' && ! $this->rencanaCicilan()) {
            $this->dispatch('toast-error', message: 'Buat dulu rencana cicilannya — tagihan per termin baru ada setelah itu.');

            return;
        }

        $isi = ['jenis' => $jenis];

        if ($this->tautanJenis === 'sebagian') {
            $nominal = $this->angkaDari($this->tautanNominal);
            $sisa = (int) ($this->data['tagihan']['sisa'] ?? 0);

            /*
             | Dijaga DI SINI juga, walau Orcha menolaknya sendiri.
             |
             | Bukan pengulangan sia-sia: penolakan Orcha datang sebagai
             | toast sesudah satu perjalanan jaringan, dan admin yang
             | sedang berbicara di telepon membacanya sebagai "sistemnya
             | bermasalah". Yang di sini menempel pada isiannya, menyebut
             | angka yang berlaku, dan muncul sebelum ada yang menunggu.
             |
             | Yang berwenang tetap Orcha: ia yang tahu sisa tagihan
             | sebenarnya, termasuk pembayaran yang masuk semenit lalu
             | dari layar lain.
             */
            if ($nominal < 1000) {
                $this->addError('tautanNominal', 'Sebutkan berapa yang mau ditagih, minimal Rp 1.000.');

                return;
            }

            if ($sisa > 0 && $nominal > $sisa) {
                $this->addError('tautanNominal',
                    'Lebih besar daripada sisa tagihan ('.$this->keRupiah($sisa).'). '
                    .'Kalau memang mau menagih seluruhnya, pilih pelunasan.');

                return;
            }

            $isi['nominal'] = $nominal;
        }

        /*
         | Kosong TIDAK dikirim, dan itu bukan kelalaian: daftar channel
         | divalidasi 'in:' di Orcha, jadi metode kosong berarti 422 untuk
         | penyewa yang justru menjawab "terserah".
         */
        if ($this->tautanMetode !== '') {
            $isi['metode'] = $this->tautanMetode;
        }

        try {
            $hasil = $this->orcha()->kirim("/penyewaan/{$this->penyewaanId}/bayar-doku", $isi);
        } catch (OrchaTidakTerjangkau $e) {
            // Borangnya TETAP terbuka, dengan alasan yang sama seperti di
            // borang ubah: ditutup, admin kehilangan apa yang diketiknya.
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        $this->tagihanTautan = $hasil['data'] ?? [];
        $this->borangTautan = false;

        $this->dispatch('order-updated',
            message: $hasil['pesan'] ?? 'Halaman pembayaran dibuatkan.');
    }

    /* ---- Borang "ubah pesanan": jadwal, harga, dan penyewanya ---- */

    /**
     * Sampai sekarang pesanan sewa tidak bisa diubah sama sekali.
     *
     * Salah ketik tanggal, penyewa minta mundur sehari, nomor WhatsApp
     * keliru — satu-satunya jalan keluar membatalkan lalu mencatat ulang.
     * Kodenya berganti, jejaknya putus, dan pesanan yang sebenarnya jalan
     * tercatat sebagai batal, ikut mengotori rekap pembatalan yang dipakai
     * menilai vendor.
     */
    public bool $borangUbah = false;

    /** @var array<string, mixed> */
    public array $ubah = [];

    /**
     * Peringatan yang dibawa balasan Orcha sesudah perubahan tersimpan.
     *
     * Bukan galat: perubahannya SUDAH tersimpan. Ini hal yang jadi usang
     * karenanya — modal ke vendor yang tidak ikut dihitung ulang, jadwal
     * yang kini bentrok, tenggat yang bergeser sesudah unitnya diserahkan.
     * Lewat toast, kalimat sepanjang ini tidak akan terbaca sampai habis.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $peringatanUbah = [];

    /**
     * Buka borang ubah, terisi keadaan yang sekarang.
     *
     * Diisi saat DIBUKA, bukan di mount(): mount hanya jalan sekali, dan
     * sesudah disimpan sekali isinya akan tertinggal di nilai lama.
     */
    /**
     * Pesanan ini masih boleh diubah isinya?
     *
     * Satu tempat, dipakai oleh tombolnya, oleh pintu ?ubah=1, dan oleh
     * penyimpanannya. Ditulis tiga kali, ketiganya akan bergeser
     * sendiri-sendiri — dan yang bergeser paling diam-diam selalu yang
     * menyimpan.
     */
    public function bisaDiubah(): bool
    {
        return ($this->data['status'] ?? '') !== 'batal';
    }

    public function bukaFormulirUbah(): void
    {
        /*
         | Pesanan batal tidak bisa diubah.
         |
         | Catatan pesanan batal adalah buktinya: layar "Kenapa Sewa Batal"
         | dan rekap vendor membacanya untuk menjawab "apa yang dibatalkan,
         | dan kenapa". Jawabannya berubah diam-diam kalau isinya masih bisa
         | ditulis ulang sesudah pembatalan — alasannya tetap, hal yang
         | dibatalkan berganti.
         |
         | Dijaga di SINI juga, bukan cuma dengan menyembunyikan tombolnya:
         | muatan Livewire bisa dikirim tanpa pernah melewati satu tombol pun.
         | Orcha menolaknya sekali lagi (422) — tiga lapis, dan yang terakhir
         | yang berwenang.
         */
        if (! $this->bisaDiubah()) {
            $this->dispatch('toast-error', message: 'Pesanan yang sudah dibatalkan tidak bisa diubah lagi.');

            return;
        }

        $d = $this->data;

        $this->ubah = [
            'nama' => (string) ($d['nama'] ?? ''),
            'whatsapp' => (string) ($d['whatsapp'] ?? ''),
            'email' => (string) ($d['email'] ?? ''),
            'transmisi' => (string) ($d['transmisi'] ?? 'Manual'),
            'satuan' => (string) ($d['satuan'] ?? 'hari'),
            'durasi' => (string) ($d['durasi'] ?? 1),
            // Hanya bagian tanggalnya: medan <input type="date"> menolak
            // "2027-03-10T00:00:00+07:00" dan tergambar KOSONG — tanpa satu
            // pun pesan, jadi yang terbaca "tanggalnya hilang".
            'tanggal_mulai' => substr((string) ($d['tanggal_mulai'] ?? ''), 0, 10),
            'jam_mulai' => substr((string) ($d['jam_mulai'] ?? '08:00'), 0, 5),
            'dengan_sopir' => (bool) ($d['dengan_sopir'] ?? false),
            'luar_kota' => (bool) ($d['luar_kota'] ?? false),
            'lokasi_antar' => (string) ($d['lokasi_antar'] ?? ''),
            'lokasi_kembali' => (string) ($d['lokasi_kembali'] ?? ''),
            'tujuan' => (string) ($d['tujuan'] ?? ''),
            'catatan' => (string) ($d['catatan'] ?? ''),
            'catatan_internal' => (string) ($d['catatan_internal'] ?? ''),
        ];

        $this->peringatanUbah = [];
        $this->resetValidation();
        $this->borangUbah = true;
    }

    public function tutupFormulirUbah(): void
    {
        $this->borangUbah = false;
        $this->ubah = [];
        $this->resetValidation();
    }

    public function tutupPeringatanUbah(): void
    {
        $this->peringatanUbah = [];
    }

    /**
     * Simpan perubahannya.
     *
     * Memanggil klien Orcha LANGSUNG, bukan lewat kirimPerubahan():
     * kirimPerubahan() mengembalikan void dan menelan isi balasannya, jadi
     * borangnya tidak bisa tahu apakah ia boleh menutup — dan peringatan
     * yang dibawa balasan itu hilang seluruhnya.
     */
    public function simpanUbah(): void
    {
        // Diperiksa lagi: borang bisa saja sudah terbuka saat pesanannya
        // dibatalkan dari tab lain, dan muatan simpan bisa dikirim tangan.
        if (! $this->bisaDiubah()) {
            $this->borangUbah = false;
            $this->dispatch('toast-error', message: 'Pesanan yang sudah dibatalkan tidak bisa diubah lagi.');

            return;
        }

        $this->validate([
            'ubah.nama' => 'required|string|min:3|max:120',
            'ubah.whatsapp' => 'required|string|max:25',
            'ubah.email' => 'nullable|email|max:150',
            'ubah.satuan' => 'required|string',
            'ubah.durasi' => 'required|integer|min:1|max:30',
            'ubah.tanggal_mulai' => 'required|date',
            'ubah.jam_mulai' => 'required|date_format:H:i',
            'ubah.lokasi_antar' => 'required|string|min:4|max:191',
            'ubah.lokasi_kembali' => 'nullable|string|min:4|max:191',
            'ubah.tujuan' => 'nullable|string|min:3|max:191',
            'ubah.catatan' => 'nullable|string|max:1000',
            'ubah.catatan_internal' => 'nullable|string|max:1000',
        ], [], [
            'ubah.nama' => 'nama penyewa',
            'ubah.whatsapp' => 'nomor WhatsApp',
            'ubah.durasi' => 'lama sewa',
            'ubah.tanggal_mulai' => 'tanggal mulai',
            'ubah.jam_mulai' => 'jam mulai',
            'ubah.lokasi_antar' => 'titik jemput',
            'ubah.lokasi_kembali' => 'titik kembali',
        ]);

        try {
            $balasan = $this->orcha()->ubah("/penyewaan/{$this->penyewaanId}", [
                'nama' => $this->ubah['nama'],
                'whatsapp' => $this->ubah['whatsapp'],
                'email' => $this->ubah['email'] ?: null,
                'transmisi' => $this->ubah['transmisi'],
                'satuan' => $this->ubah['satuan'],
                'durasi' => (int) $this->ubah['durasi'],
                'tanggal_mulai' => $this->ubah['tanggal_mulai'],
                'jam_mulai' => $this->ubah['jam_mulai'],
                'dengan_sopir' => (bool) $this->ubah['dengan_sopir'],
                'luar_kota' => (bool) $this->ubah['luar_kota'],
                'lokasi_antar' => $this->ubah['lokasi_antar'],
                'lokasi_kembali' => $this->ubah['lokasi_kembali'] ?: null,
                'tujuan' => $this->ubah['tujuan'] ?: null,
                'catatan' => $this->ubah['catatan'] ?: null,
                'catatan_internal' => $this->ubah['catatan_internal'] ?: null,
            ]);
        } catch (OrchaTidakTerjangkau $e) {
            // Borangnya TETAP terbuka: ditutup, admin kehilangan apa yang
            // sudah diketiknya dan tidak pernah membaca kenapa ia ditolak.
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        cache()->forget('orcha.perlu-ditindak');
        \App\Support\HitunganOrcha::lupakanSemua();

        $this->peringatanUbah = $balasan['peringatan'] ?? [];
        $this->borangUbah = false;
        $this->ubah = [];

        $this->dispatch('order-updated', message: 'Pesanan sewa diperbarui.');
    }

    public function ubahStatus(string $status): void
    {
        if ($status === 'batal') {
            $this->batal = ['alasan' => '', 'catatan' => ''];
            $this->resetValidation();
            $this->borangBatal = true;

            return;
        }

        $this->borangBatal = false;

        $this->kirimPerubahan(
            "/penyewaan/{$this->penyewaanId}/status",
            ['status' => $status],
            'Status pemesanan sewa diperbarui di Orcha.'
        );
    }

    public function tutupFormulirBatal(): void
    {
        $this->borangBatal = false;
        $this->batal = ['alasan' => '', 'catatan' => ''];
        $this->resetValidation();
    }

    /**
     * Membatalkan pesanan, beserta alasannya.
     *
     * Alasannya diperiksa di SINI juga, bukan diserahkan ke Orcha saja:
     * muatan Livewire bisa dikirim tanpa pernah melewati borang apa pun,
     * dan pesan galat yang datang dari API tiba sebagai toast merah yang
     * tidak menunjuk medan mana yang kosong.
     */
    public function batalkan(): void
    {
        $this->validate([
            'batal.alasan' => 'required|string',
            'batal.catatan' => 'nullable|string|max:500',
        ], [
            'batal.alasan.required' => 'Sebutkan kenapa pesanan ini dibatalkan.',
        ], [
            'batal.alasan' => 'alasan pembatalan',
            'batal.catatan' => 'catatan',
        ]);

        $this->kirimPerubahan(
            "/penyewaan/{$this->penyewaanId}/status",
            [
                'status' => 'batal',
                'alasan_pembatalan' => $this->batal['alasan'],
                'catatan_pembatalan' => $this->batal['catatan'] ?: null,
            ],
            'Pesanan dibatalkan, beserta alasannya.'
        );

        $this->tutupFormulirBatal();
    }

    /**
     * Pesan siap kirim untuk penyewa, disusun menurut keadaan pesanannya.
     *
     * Disusun di sini, bukan di blade: nominal, tenggat, dan aturan dendanya
     * berasal dari rujukan Orcha yang sama dengan yang dipakai kwitansi — jadi
     * angka di percakapan tidak pernah berbeda dari angka di berkas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pilihanPesan(): array
    {
        $sewa = $this->data;

        if ($sewa === []) {
            return [];
        }

        $rp = fn ($angka) => 'Rp '.number_format((int) $angka, 0, ',', '.');
        $nama = $sewa['nama'] ?? 'Kak';
        $kode = $sewa['kode'] ?? '';
        $unit = data_get($sewa, 'kendaraan.sebutan') ?: data_get($sewa, 'kendaraan.nama', 'unit');

        /*
         | Emoji ditulis sebagai TITIK KODE, bukan huruf emojinya langsung.
         |
         | Pola yang sama dengan halaman pendaftaran, dengan alasan yang sudah
         | diuji di sana: emoji rusak jadi tanda tanya dalam perjalanan lewat
         | respons server, sementara tiap pemeriksaan di sisi kami tampak bersih.
         | Penandanya dirakit jadi emoji di peramban dengan String.fromCodePoint
         | — lihat partial salin-wa.
         |
         | Bila skripnya tidak sempat jalan, penandanya dibuang begitu saja dan
         | kalimatnya tetap utuh. Kalimat lengkap tanpa emoji jauh lebih baik
         | daripada kalimat penuh tanda tanya.
         */
        $pakaiEmoji = (bool) config('orcha.emoji_wa', true);
        $e = fn (string $titikKode) => $pakaiEmoji ? "[[E:{$titikKode}]] " : '';

        $salam = 'Halo Kak '.$nama.($pakaiEmoji ? ' [[E:1F44B]]' : '')
            ."\n\nTerima kasih sudah memesan sewa *{$unit}* di Orcha Journey."
            ."\nKode pesanan Anda: *{$kode}*";
        $penutup = "\n\n".$e('1F64F')."Terima kasih\n_Orcha Journey_";

        $mulai = ($sewa['tanggal_mulai'] ?? null)
            ? \Carbon\Carbon::parse($sewa['tanggal_mulai'])->locale('id')->translatedFormat('l, j F Y')
                .' pukul '.($sewa['jam_mulai'] ?? '')
            : null;

        $tenggat = ($sewa['jadwal_selesai'] ?? null)
            ? \Carbon\Carbon::parse($sewa['jadwal_selesai'])->locale('id')
                ->translatedFormat('l, j F Y').' pukul '.\Carbon\Carbon::parse($sewa['jadwal_selesai'])->format('H:i')
            : null;

        $tagihan = $sewa['tagihan'] ?? [];
        $konfirmasi = $sewa['konfirmasi_pembayaran_tautan'] ?? null;
        $pilihan = [];

        // 1. Ringkasan pesanan. Selalu berguna: inilah yang dicocokkan penyewa
        //    dengan ingatannya sebelum hari H.
        $pilihan[] = [
            'kunci' => 'rincian',
            'judul' => 'Kirim rincian pesanan',
            'ringkas' => 'Unit, jadwal, titik jemput, dan tenggat kembali',
            'ikon' => 'bi-truck-front',
            'rupa' => 'orcha-ikon-netral',
            'pesan' => $salam
                ."\n\n".$e('1F697').'*Unit:* '.$unit
                .($mulai ? "\n".$e('1F4C5').'*Mulai:* '.$mulai : '')
                .($tenggat ? "\n".$e('23F0').'*Ditunggu kembali:* '.$tenggat : '')
                .($sewa['durasi_label'] ?? null ? "\n".$e('1F4CF').'*Durasi:* '.$sewa['durasi_label'] : '')
                .($sewa['lokasi_antar'] ?? null
                    ? "\n".$e('1F4CD').'*'.(($sewa['dengan_sopir'] ?? false) ? 'Titik penjemputan' : 'Lokasi pengantaran').":* {$sewa['lokasi_antar']}"
                    : '')
                .(($sewa['dengan_sopir'] ?? false) && ($sewa['tujuan'] ?? null)
                    ? "\n".$e('1F6E3').'*Tujuan:* '.$sewa['tujuan'] : '')
                ."\n\n".$e('1F4B0').'*Biaya sewa:* '.$rp($sewa['estimasi_biaya'] ?? 0)
                .$this->kalimatTermasuk()
                .$penutup,
        ];

        // 2. Tagihan. Hanya bila masih ada yang harus dibayar — menagih orang
        //    yang sudah lunas adalah cara tercepat kehilangan kepercayaannya.
        if ($tagihan !== [] && ! ($tagihan['lunas'] ?? false)) {
            $sisa = (int) ($tagihan['sisa'] ?? 0);
            $sudah = (int) ($tagihan['sudah'] ?? 0);

            $pilihan[] = [
                'kunci' => 'tagihan',
                'judul' => $sudah > 0 ? 'Tagih sisa pembayaran' : 'Tagih pembayaran',
                'ringkas' => $sudah > 0
                    ? 'Sisa '.$rp($sisa).' · membawa tautan kirim bukti'
                    : $rp($sisa).' · membawa tautan kirim bukti',
                'ikon' => 'bi-cash-coin',
                'rupa' => 'orcha-ikon-awas',
                'pesan' => $salam
                    ."\n\n".$e('1F4B3').'*Total sewa:* '.$rp($tagihan['total'] ?? 0)
                    .($sudah > 0 ? "\n".$e('2705').'*Sudah diterima:* '.$rp($sudah) : '')
                    ."\n".$e('1F534').'*Yang perlu ditransfer:* '.$rp($sisa)
                    ."\n\nPembayaran hanya sah ke rekening atas nama *PT ASTHANA CIPTA MANDIRI*. "
                    .'Nomor rekeningnya kami kirim lewat percakapan ini.'
                    .($konfirmasi
                        ? "\n\n".$e('1F4E4')."Setelah transfer, mohon kirim buktinya lewat tautan berikut:\n{$konfirmasi}"
                        : '')
                    .$penutup,
            ];
        }

        // 3. Pengingat pengembalian. Hanya selama unit masih di tangan penyewa;
        //    sesudah kembali, pengingat ini hanya membingungkan.
        if (($sewa['diserahkan_pada'] ?? null) && ! ($sewa['dikembalikan_pada'] ?? null) && $tenggat) {
            $aturan = $this->rujukan('denda_sewa');
            $tenggang = (int) ($aturan['tenggang_menit'] ?? 0);
            $persen = (int) ($aturan['persen_tarif_harian_per_jam'] ?? 0);

            $pilihan[] = [
                'kunci' => 'pengingat',
                'judul' => 'Ingatkan jadwal pengembalian',
                'ringkas' => 'Jam kembali dan aturan keterlambatan',
                'ikon' => 'bi-alarm',
                'rupa' => 'orcha-ikon-awas',
                'pesan' => $salam
                    ."\n\n".$e('23F0').'Unit ditunggu kembali *'.$tenggat.'*'
                    .(($sewa['lokasi_kembali'] ?? null) ? ' di '.$sewa['lokasi_kembali'] : '').'.'
                    .($tenggang > 0 && $persen > 0
                        ? "\n\n".$e('26A0')."Ada tenggang *{$tenggang} menit*. Lewat dari itu dikenakan denda "
                            ."keterlambatan *{$persen}% tarif harian per jam*."
                        : '')
                    ."\n\nBila perlu perpanjangan, mohon kabari kami sebelum jam tersebut supaya bisa kami atur."
                    .$penutup,
            ];
        }

        // 4. Tagihan denda. Hanya sesudah unit diperiksa DAN dendanya ditetapkan
        //    — usulan yang belum disimpan bukan tagihan, dan mengirimkannya
        //    berarti menagih angka yang belum tentu jadi.
        if (($sewa['dikembalikan_pada'] ?? null) && (int) ($sewa['total_denda'] ?? 0) > 0) {
            $baris = '';

            foreach ([
                ['Keterlambatan', $sewa['denda_keterlambatan'] ?? 0],
                ['Kerusakan', $sewa['denda_kerusakan'] ?? 0],
                ['Lain-lain', $sewa['denda_lain'] ?? 0],
            ] as [$label, $nilai]) {
                if ((int) $nilai > 0) {
                    $baris .= "\n· {$label}: ".$rp($nilai);
                }
            }

            $pilihan[] = [
                'kunci' => 'denda',
                'judul' => 'Kirim tagihan denda',
                'ringkas' => 'Rincian per jenis, '.$rp($sewa['total_denda']),
                'ikon' => 'bi-exclamation-triangle',
                'rupa' => 'orcha-ikon-bahaya',
                'pesan' => $salam
                    ."\n\nUnit sudah kembali dan selesai kami periksa. Ada denda yang perlu kami sampaikan:"
                    .$baris
                    ."\n\n".$e('1F4B0').'*Total denda:* '.$rp($sewa['total_denda'])
                    .(($sewa['catatan_denda'] ?? null) ? "\n\n".$e('1F4DD').'*Catatan:* '.$sewa['catatan_denda'] : '')
                    ."\n\nBila menurut Anda ada yang tidak sesuai, mohon hubungi kami sebelum membayar — "
                    .'hasil pemeriksaan saat unit diserahkan kami simpan dan bisa dibandingkan.'
                    .$penutup,
            ];
        }

        // 5. Terima kasih. Untuk unit yang kembali bersih; pesan yang paling
        //    jarang dikirim padahal paling murah dampaknya.
        if (($sewa['dikembalikan_pada'] ?? null) && (int) ($sewa['total_denda'] ?? 0) === 0) {
            $pilihan[] = [
                'kunci' => 'selesai',
                'judul' => 'Ucapkan terima kasih',
                'ringkas' => 'Unit kembali tanpa denda',
                'ikon' => 'bi-emoji-smile',
                'rupa' => 'orcha-ikon-aman',
                'pesan' => $salam
                    ."\n\n".$e('2705').'Unit sudah kembali dan diperiksa — tidak ada denda. '
                    .'Terima kasih sudah menjaga kendaraannya.'
                    ."\n\nSemoga perjalanannya menyenangkan, dan kami tunggu pesanan berikutnya."
                    .$penutup,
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

    /**
     * Satu kalimat tentang pos biaya yang ditanggung penyewa.
     *
     * Yang tidak tertulis di mana pun paling mudah dipersoalkan saat menagih,
     * dan BBM adalah pos yang paling sering diperselisihkan.
     */
    private function kalimatTermasuk(): string
    {
        $daftar = collect(data_get($this->data, 'kendaraan.termasuk') ?: []);

        if ($daftar->isEmpty()) {
            return '';
        }

        $ditanggung = $daftar->reject(fn ($pos) => $pos['termasuk'])->pluck('label');

        return $ditanggung->isEmpty()
            ? "\n_Sudah termasuk ".$daftar->pluck('label')->implode(', ').'._'
            : "\n_Sudah termasuk ".$daftar->filter(fn ($pos) => $pos['termasuk'])->pluck('label')->implode(', ')
                .'. '.$ditanggung->implode(' dan ').' ditanggung penyewa._';
    }

    /** Tautan WhatsApp lewat api.whatsapp.com, bukan wa.me. */
    public function tautanWa(string $pesan): string
    {
        return \App\Support\TautanWa::kirim($this->data['whatsapp'] ?? null, $pesan);
    }

    /** Tautan WhatsApp ke VENDOR, bukan ke penyewa. */
    public function tautanWaVendor(string $pesan): string
    {
        return \App\Support\TautanWa::kirim(data_get($this->data, 'vendor.kontak'), $pesan);
    }

    /**
     * Pesan siap kirim untuk VENDOR.
     *
     * Kelima templat yang sudah ada semuanya ditujukan ke penyewa. Padahal
     * dalam model kerja sekarang — Orcha belum punya unit sendiri — percakapan
     * yang paling sering diulang justru ke vendor, dan isinya selalu enam hal
     * yang sama: unit apa, kapan, berapa lama, jemput di mana, pakai sopir
     * atau tidak, dan harga berapa.
     *
     * Mengetiknya ulang tiap pesanan bukan cuma lambat. Salah ketik jam di
     * pesan ke vendor berarti unitnya datang di jam yang salah, dan yang
     * menanggung kekacauannya penyewa yang sudah berdiri menunggu.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pilihanPesanVendor(): array
    {
        $sewa = $this->data;

        if (! data_get($sewa, 'vendor.nama')) {
            return [];
        }

        /*
         | Penanda [[E:...]], bukan emoji mentah — konvensi yang sama dengan
         | pilihanPesan(). Emoji yang dikirim apa adanya rusak jadi tanda tanya
         | dalam perjalanan lewat respons server, dan tiap pemeriksaan di sisi
         | kami tampak bersih. Penandanya dirakit jadi emoji di peramban.
         */
        $pakaiEmoji = (bool) config('orcha.emoji_wa', true);
        $e = fn (string $titikKode) => $pakaiEmoji ? "[[E:{$titikKode}]] " : '';
        $rp = fn ($angka) => 'Rp '.number_format((int) $angka, 0, ',', '.');

        $tgl = fn (?string $waktu) => $waktu
            ? \Carbon\Carbon::parse($waktu)->locale('id')->translatedFormat('l, j F Y')
                .' pukul '.\Carbon\Carbon::parse($waktu)->format('H:i')
            : null;

        $mulai = $tgl($sewa['jadwal_mulai'] ?? null);
        $tenggat = $tgl($sewa['jadwal_selesai'] ?? null);
        $unit = data_get($sewa, 'kendaraan.sebutan') ?: data_get($sewa, 'kendaraan.nama');

        $salam = 'Halo '.data_get($sewa, 'vendor.nama').', dari Orcha Journey.';
        $penutup = "\n\nTerima kasih.";

        /*
         | Nama dan nomor PENYEWA tidak ikut dikirim ke vendor.
         |
         | Vendor perlu tahu unit, waktu, dan titik jemput — bukan siapa
         | penyewanya. Mengirimkan datanya berarti membagikan data pelanggan
         | ke pihak ketiga tanpa pernah diminta, dan sekali terkirim tidak
         | bisa ditarik. Kalau vendor memang perlu menghubungi penyewa di
         | lapangan, itu keputusan tersendiri yang diambil sadar.
         */
        $rincianUnit = $e('1F697').'*Unit:* '.$unit
            .($mulai ? "\n".$e('1F4C5').'*Mulai:* '.$mulai : '')
            .($tenggat ? "\n".$e('23F0').'*Selesai:* '.$tenggat : '')
            .(($sewa['durasi_label'] ?? null) ? "\n".$e('1F4CF').'*Durasi:* '.$sewa['durasi_label'] : '')
            .(($sewa['lokasi_antar'] ?? null) ? "\n".$e('1F4CD').'*Titik jemput:* '.$sewa['lokasi_antar'] : '')
            .(($sewa['dengan_sopir'] ?? false) && ($sewa['tujuan'] ?? null)
                ? "\n".$e('1F6E3').'*Tujuan:* '.$sewa['tujuan'] : '')
            ."\n".$e('1F9D1').'*Sopir:* '.(($sewa['dengan_sopir'] ?? false) ? 'ya, dengan sopir' : 'lepas kunci');

        $pilihan = [];

        $pilihan[] = [
            'kunci' => 'vendor-pesan',
            'judul' => 'Pesan unit ke vendor',
            'ringkas' => 'Unit, jadwal, titik jemput, sopir, dan harga sepakat',
            'ikon' => 'bi-send',
            'rupa' => 'orcha-ikon-netral',
            'pesan' => $salam."\n\nMohon disiapkan unit berikut:\n\n".$rincianUnit
                .(($sewa['modal'] ?? null) !== null
                    ? "\n\n".$e('1F4B0').'*Harga disepakati:* '.$rp($sewa['modal'])
                    // Harga yang belum dicatat TIDAK ditulis "Rp 0": itu akan
                    // terbaca sebagai penawaran gratis.
                    : "\n\n".$e('1F4B0').'*Harga:* mohon dikonfirmasi')
                ."\n\nMohon dikonfirmasi ketersediaannya.".$penutup,
        ];

        $pilihan[] = [
            'kunci' => 'vendor-ingat',
            'judul' => 'Ingatkan vendor menjelang hari H',
            'ringkas' => 'Pengingat singkat berisi unit dan jam jemput',
            'ikon' => 'bi-alarm',
            'rupa' => 'orcha-ikon-netral',
            'pesan' => $salam."\n\nMengingatkan pesanan unit yang sudah disepakati:\n\n"
                .$rincianUnit."\n\nMohon unitnya siap tepat waktu.".$penutup,
        ];

        // Hanya setelah unit kembali, dan hanya bila ADA yang rusak. Templat
        // yang selalu tampil membuat admin mengirimkannya juga saat tidak ada
        // apa-apa — dan vendor yang tiap kali dikabari "ada kerusakan" berhenti
        // membacanya.
        if (($sewa['dikembalikan_pada'] ?? null) && ! empty($sewa['kerusakan_baru'])) {
            $bagian = collect($sewa['kerusakan_baru'])->pluck('bagian')->filter()->implode(', ');

            $pilihan[] = [
                'kunci' => 'vendor-rusak',
                'judul' => 'Kabari kerusakan ke vendor',
                'ringkas' => 'Bagian yang memburuk selama masa sewa',
                'ikon' => 'bi-tools',
                'rupa' => 'orcha-ikon-awas',
                'pesan' => $salam."\n\nUnit *".$unit.'* sudah kembali.'
                    ."\n\n".$e('1F527').'*Yang memburuk selama masa sewa:* '.$bagian
                    ."\n\nMohon dicek bersama saat serah terima unit.".$penutup,
            ];
        }

        // Dua bentuk pesan, sama seperti pilihanPesan(): 'polos' dipakai href
        // sebagai cadangan bila skrip perakit emoji tidak sempat jalan.
        return array_map(function ($satu) {
            $satu['polos'] = trim(preg_replace('/[ \t]+$/m', '',
                preg_replace('/\[\[E:[0-9A-F]+\]\] ?/', '', $satu['pesan'])));

            return $satu;
        }, $pilihan);
    }

    /**
     * Vendor yang bisa dipilih.
     *
     * Gagal memuat tidak menjatuhkan halaman: yang hilang cuma pemilihnya,
     * sementara seluruh keterangan sewa di layar ini tetap berguna.
     *
     * @return array<int, array<string, mixed>>
     */
    private function daftarVendor(): array
    {
        return $this->daftarVendorOrcha();
    }

    /**
     * Satuan sewa sebagai kunci => label yang bisa dicetak.
     *
     * Menerima kedua bentuk dengan sengaja: larik ber-'label' seperti yang
     * dikirim orcha, dan teks biasa. Bukan karena bentuknya diragukan,
     * melainkan karena satu-satunya akibat salah tebak di sini adalah
     * SELURUH halaman detail mati — dan yang mematikannya cuma daftar pilihan
     * yang isinya tiga baris tetap.
     */
    protected function satuanTerbaca(): array
    {
        $satuan = [];

        foreach ($this->rujukan('satuan_sewa') as $kunci => $isi) {
            $satuan[$kunci] = is_array($isi)
                ? (string) ($isi['label'] ?? $isi['satuan'] ?? $kunci)
                : (string) $isi;
        }

        return $satuan;
    }

    public function render()
    {
        $hasil = $this->muat("/penyewaan/{$this->penyewaanId}");
        $this->data = $hasil['data'] ?? [];

        /*
         | Margin rata-rata seluruh sewa, dipakai sebagai PEMBANDING.
         |
         | "28,6%" sendirian tidak bisa dinilai: admin tidak tahu itu bagus
         | atau pas-pasan tanpa tahu biasanya berapa. Dihitung Orcha, bukan di
         | sini — datanya ada di sana, dan menghitungnya di lemon berarti
         | menarik seluruh tabel sewa lewat API hanya untuk satu angka.
         */
        $marginRataRata = data_get($hasil, 'meta.margin_rata_rata');

        /*
         | Dibuka DI SINI, bukan di mount(): jenis dan nominal sarannya datang
         | dari $this->data, dan data itu baru ada sesudah baris di atas.
         */
        if ($this->mintaBorangBayar) {
            $this->mintaBorangBayar = false;
            $this->bukaFormulirBayar();
        }

        if ($this->mintaBorangUbah) {
            $this->mintaBorangUbah = false;
            $this->bukaFormulirUbah();
        }

        return view('livewire.pages.admin.orcha.penyewaan.detail', [
            'sewa' => $this->data,
            'pilihanStatus' => $this->rujukan('status_penyewaan'),
            // Bagian yang berlaku untuk unit ini, bukan seluruh daftar:
            // sewa bus yang menampilkan dua belas baris "—" untuk bagian mobil
            // membuat yang benar-benar diperiksa tenggelam di antaranya.
            'bagianPeriksa' => $this->bagianUntukUnit(
                data_get($this->data, 'kendaraan.jenis'),
                (array) ($this->data['kondisi_awal'] ?? []),
                (array) ($this->data['kondisi_akhir'] ?? []),
            ),
            'pilihanKondisi' => $this->rujukan('kondisi_pemeriksaan'),
            // Daftar jenis pembayaran diambil dari rujukan Orcha, bukan
            // diketik di sini: ia dipakai juga oleh layar trip, dan dua
            // salinan akan berbeda begitu satu jenis ditambahkan di sana.
            'pilihanJenisBayar' => $this->rujukan('jenis_pembayaran'),
            // Channel DOKU yang aktif, mengikuti dasbor DOKU — tidak disalin
            // ke lemon. Keduanya lewat trait, supaya layar ini dan "Catat
            // Sewa" memeriksa hal yang sama dari satu tempat.
            'metodeDoku' => $this->metodeDoku(),
            'dokuHidup' => $this->dokuHidup(),
            // Rekening transfer, dari trait yang sama dengan "Catat Sewa".
            // Larik kosong = belum disetel di Orcha, dan jalur transfernya
            // tidak digambar sama sekali.
            'rekening' => $this->rekeningTransfer(),
            /*
             | Hanya saat borang tautan TERBUKA.
             |
             | render() berjalan pada setiap pembaruan Livewire di halaman
             | ini — tiap ketikan di borang ubah, tiap panel dibuka. Memanggil
             | Orcha di situ berarti satu perjalanan jaringan tambahan untuk
             | pertanyaan yang hanya ditanyakan borang tautan, dan halaman
             | ini sudah termasuk yang paling banyak memanggil.
             */
            'cicilan' => $this->borangTautan ? $this->cicilan() : [],
            // Daftar alasan SEWA, bukan daftar perjalanan: pembatalan sewa
            // paling sering soal unitnya, bukan soal penyewanya.
            'pilihanAlasanBatal' => $this->rujukan('alasan_pembatalan_sewa'),
            // Satuan sewa DIRATAKAN jadi kunci => label di sini, bukan di Blade.
            //
            // Rujukan orcha mengirim tiap satuan sebagai larik —
            // ['label' => 'Per hari (24 jam)', 'satuan' => 'hari', 'maks' => 30]
            // — bukan sebagai teks. Blade yang mencetaknya apa adanya melempar
            // "htmlspecialchars(): Argument #1 must be of type string, array
            // given", dan SELURUH halaman detail mati begitu borang ubah dibuka.
            // Itu sudah terjadi di layar sungguhan: pensil di daftar membuka
            // halaman galat, bukan borang.
            //
            // Lolos dari uji karena fake-nya memalsukan bentuk yang SALAH
            // (teks, bukan larik). Bentuk sebenarnya sekarang dijaga oleh
            // OrchaSewaUbahSatuanTest.
            'bisaDiubah' => $this->bisaDiubah(),
            'pilihanSatuan' => $this->satuanTerbaca(),
            // Daftar vendor untuk pemilihnya. Hanya yang aktif: vendor yang
            // sudah tidak bekerja sama tidak boleh bisa dipilih lagi, tetapi
            // tetap tampil pada pesanan lama yang memang memakainya.
            'daftarVendor' => $this->daftarVendor(),
            // Siapa yang BISA memasok unit ini, berikut harga dan untungnya.
            // Dibedakan dari daftarVendor di atas: itu seluruh vendor untuk
            // <select>, ini hanya yang punya unitnya.
            'pilihanVendor' => $this->pilihanVendor(),
            'marginRataRata' => $marginRataRata,
        ])->layout('livewire.layout.templateindex');
    }
}
