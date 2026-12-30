<?php

namespace App\Livewire\Pages\Admin\Orcha\Penyewaan;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\IsianRupiah;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemakaiTitipanPemesan;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Livewire\Pages\Admin\Orcha\Concerns\MembacaRekeningTransfer;
use App\Livewire\Pages\Admin\Orcha\Concerns\MencatatPembayaranSewa;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * "Bantu bayar": satu halaman untuk menjawab "bayarnya ke mana".
 *
 * Alurnya nyata dan sudah berjalan tanpa alat: penyewa bertanya lewat
 * WhatsApp, admin menjawab "transfer ke rekening ini", penyewa mengirim
 * tangkapan layarnya, dan admin mencocokkannya sendiri dengan mutasi
 * rekening. Tiga langkah terakhir itulah yang paling sering gagal.
 *
 * Halaman SENDIRI, bukan panel di dalam halaman rincian — diminta pemilik
 * proyek 22 Des 2026. Rincian penyewaan adalah halaman terpanjang di lemon
 * (tagihan, vendor, serah terima, pemeriksaan, pesan siap kirim), dan borang
 * yang terbuka di tengahnya mendorong separuh isinya ke bawah layar tepat
 * saat admin sedang berbicara di telepon. Di halaman sendiri satu layar
 * cukup: angka yang ditagih, jalurnya, dan tombolnya.
 */
class OrchaSewaBantuBayar extends Component
{
    use IsianRupiah;
    use MemakaiTitipanPemesan;
    use MemanggilOrcha;
    use MembacaRekeningTransfer;
    use MencatatPembayaranSewa;
    use WithFileUploads;

    public int $penyewaanId;

    /** @var array<string, mixed> */
    public array $data = [];

    public function mount(int $penyewaan): void
    {
        $this->penyewaanId = $penyewaan;
    }

    /**
     * Jalur yang dipilihkan saat halaman dibuka.
     *
     * Dipanggil dari render(), bukan dari mount(): rekening dan daftar
     * channel datang dari Orcha, dan mount() jalan sebelum satu pun
     * permintaan itu dibuat.
     *
     * Satu-satunya yang hidup tidak perlu dipilih sendiri — dua kartu yang
     * salah satunya tidak bisa ditekan hanya menambah satu ketukan tanpa
     * menambah satu pilihan.
     */
    private function siapkanJalur(): void
    {
        if ($this->jalurDisiapkan) {
            return;
        }

        $this->jalurDisiapkan = true;

        $this->tautanCara = match (true) {
            ! $this->dokuHidup() => $this->rekeningTransfer() === [] ? '' : 'transfer',
            $this->rekeningTransfer() === [] => 'doku',
            default => '',
        };

        $this->pulihkanTagihanDoku();
    }

    /**
     * Tautan DOKU yang MASIH HIDUP, dipulihkan saat halaman dibuka.
     *
     * Sampai 22 Des 2026 tautan sewa hanya ada di layar yang membuatnya.
     * Menyegarkan halaman membuangnya, dan tidak ada satu pun tempat lain
     * yang menyebutkannya — endpoint penyewaan memang belum memulangkannya.
     *
     * Yang terjadi hari itu terekam di basis data Orcha: satu pesanan, dua
     * baris dalam 48 detik. Panggilan pertama mati di tengah (url kosong),
     * yang kedua BERHASIL lengkap dengan url — tapi prosesnya tetap melewati
     * batas waktu, jadi layar ini menampilkan "Server Orcha tidak bisa
     * dihubungi. Data belum tersimpan." Dua-duanya salah: tersimpan, dan
     * halaman bayarnya hidup.
     *
     * Siapa pemilik tagihannya ditentukan ORCHA, dari kode pesanannya — tidak
     * ada penyaringan di sini yang bisa salah. Tagihan yang tampil di pesanan
     * orang lain pernah benar-benar terjadi di layar pendaftaran.
     */
    private function pulihkanTagihanDoku(): void
    {
        $hidup = $this->data['tagihan_doku'] ?? null;

        if (! is_array($hidup) || $hidup === [] || blank($hidup['url'] ?? null)) {
            return;
        }

        $this->tagihanTautan = $hidup;

        /*
         | Jalurnya ikut dipilihkan ke DOKU, dan borangnya disetel ke tagihan
         | yang sedang tampil.
         |
         | Bukan kerapian: syarat pakai-ulang di Orcha adalah jenis, nominal,
         | DAN channel yang sama. Borang yang menunjuk jenis lain daripada
         | tautan di bawahnya berarti "Buatkan tautannya" melahirkan tagihan
         | KEDUA yang juga bisa dibayar — tepat tombol yang paling mungkin
         | ditekan admin yang ragu.
         */
        $this->tautanCara = 'doku';

        $jenis = (string) ($hidup['jenis'] ?? '');

        if (in_array($jenis, ['dp', 'pelunasan', 'cicilan', 'sebagian'], true)) {
            $this->tautanJenis = $jenis;
        }

        $this->tautanMetode = (string) ($hidup['metode'] ?? '');

        // Hanya 'sebagian' yang nominalnya datang dari admin; jenis lain
        // dihitung Orcha, dan mengisi kotaknya berarti menawarkan angka yang
        // tidak dipakai siapa pun.
        $this->tautanNominal = $this->tautanJenis === 'sebagian'
            ? $this->keRupiah((int) ($hidup['nominal_pokok'] ?? 0))
            : '';
    }

    /** Sekali per daur hidup komponen, bukan tiap render. */
    public bool $jalurDisiapkan = false;

    public function render()
    {
        $hasil = $this->muat("/penyewaan/{$this->penyewaanId}");
        $this->data = $hasil['data'] ?? [];

        $this->siapkanJalur();

        /*
         | Saran jenis dibaca ULANG kalau titipan baru saja dipakai —
         | penandanya dipasang MemakaiTitipanPemesan::pakaiTitipan().
         |
         | jenis_disarankan dari Orcha cuma pernah berisi 'dp' atau
         | 'pelunasan' (TagihanPesanan), dan keduanya nama pil yang sah di
         | layar ini. Nama 'angsuran' tidak pernah sampai ke sini, jadi tidak
         | ada penerjemahan ke 'cicilan' yang perlu dilakukan.
         */
        if ($saran = $this->saranJenisSesudahTitipan()) {
            $this->tautanJenis = $saran;
        }

        return view('livewire.pages.admin.orcha.penyewaan.bantu-bayar', [
            'sewa' => $this->data,
            'rekening' => $this->rekeningTransfer(),
            'dokuHidup' => $this->dokuHidup(),
            'metodeDoku' => $this->metodeDoku(),
            /*
             | Dibaca sekali per daur, dan hanya di halaman ini: pertanyaan
             | tentang cicilan tidak punya tempat lain untuk ditanyakan, dan
             | halaman rincian — yang dulu memanggilnya — sudah termasuk yang
             | paling banyak memanggil Orcha.
             */
            'cicilan' => $this->cicilan(),
            /*
             | Jenis pembayaran untuk borang "catat uang masuk".
             |
             | Daftarnya dari Orcha, sama dengan halaman rincian dan Detail
             | Pendaftaran Trip. Menyalinnya ke lemon berarti jenis yang
             | ditambahkan di Orcha diam-diam tidak muncul di sini, dan yang
             | terjadi berikutnya bukan admin melapor melainkan ia memilih
             | jenis yang paling mendekati.
             */
            'pilihanJenisBayar' => $this->rujukan('jenis_pembayaran'),
        ])->layout('livewire.layout.templateindex');
    }

    /** Tautan WhatsApp lewat api.whatsapp.com, bukan wa.me. */
    public function tautanWa(string $pesan): string
    {
        return \App\Support\TautanWa::kirim($this->data['whatsapp'] ?? null, $pesan);
    }

    /** Kembali ke rinciannya; dipakai tombol di kaki halaman. */
    public function tautanRincian(): string
    {
        return route('admin.orcha.penyewaan.detail', $this->penyewaanId);
    }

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

    /** @return array<string, mixed>|null */
    public function rencanaCicilan(): ?array
    {
        return $this->cicilan()['rencana'] ?? null;
    }

    /**
     * Admin memilih berapa termin — dan itu SEKALIGUS memilih cicilan.
     *
     * Bentuknya sama persis dengan "Catat Sewa": pilihan terminnya terbit
     * begitu Orcha mengizinkan, tanpa menunggu kotak "Yang ditagih"
     * dipindahkan lebih dulu. Karena itu menekan terminnya harus ikut
     * memindahkan kotaknya, kalau tidak layar menjanjikan jadwal cicilan
     * sambil tetap menagih uang muka.
     */
    public function pilihTermin(int $termin): void
    {
        $this->cicilanTermin = $termin;
        $this->tautanJenis = 'cicilan';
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

        // Tombolnya bisa ditekan tanpa kotak pilihnya pernah disentuh.
        $this->tautanJenis = 'cicilan';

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
     * Keempat pilihan "Yang ditagih", berikut angkanya.
     *
     * Kembarannya di OrchaSewaBaru::pilihanJenis(); keterangan lengkap
     * kenapa kotak pilihnya diganti pil ada di sana. Bentuknya WAJIB sama
     * karena markup .sw-ditagih dan gayanya memang satu, dipakai dua layar.
     *
     * Yang berbeda cuma katanya, dan tiap bedanya ada sebabnya: di sini
     * pelunasan berarti "seluruh SISAnya" karena uang bisa saja sudah masuk,
     * dan cicilan berarti "termin BERIKUTNYA" karena rencananya mungkin
     * sudah berjalan. Di layar Catat Sewa belum ada yang berjalan.
     *
     * @return list<array{nilai: string, judul: string, ket: string, aria: string}>
     */
    public function pilihanJenis(): array
    {
        $tagihan = $this->data['tagihan'] ?? [];
        $cicilan = $this->cicilan();

        /*
         | Persen DAN nominal, keduanya dari Orcha.
         |
         | Dijaga uji "uang muka di borang tautan menyebut persen DAN
         | nominalnya": layar yang menghitung 30% sendiri akan terus
         | menjanjikan angka lama ketika Orcha mengubah aturannya.
         */
        $dpKet = collect([
            isset($tagihan['dp_persen']) ? $tagihan['dp_persen'].'%' : null,
            $tagihan['dp_teks'] ?? null,
        ])->filter()->implode(' — ');

        $pilihan = [
            [
                'nilai' => 'dp',
                'judul' => 'Uang muka (DP)',
                'ket' => $dpKet !== '' ? $dpKet : 'dibayar di muka',
            ],
            [
                'nilai' => 'pelunasan',
                'judul' => 'Pelunasan',
                // "sisanya", bukan "seluruh sisanya": katanya harus muat
                // sebaris bersama tiga pil lain, dan "seluruh" tidak
                // menambah apa pun yang tidak sudah dikatakan "Pelunasan".
                'ket' => isset($tagihan['sisa_teks'])
                    ? 'sisanya '.$tagihan['sisa_teks']
                    : 'seluruh sisanya',
            ],
        ];

        // Rencana yang SUDAH berlaku ikut membuka pilihan ini, bukan cuma
        // izin Orcha: terminnya masih harus ditagih satu per satu.
        if (($cicilan['boleh_diangsur'] ?? false) || ($cicilan['rencana'] ?? null)) {
            $pilihan[] = ['nilai' => 'cicilan', 'judul' => 'Cicilan', 'ket' => 'termin berikutnya'];
        }

        // Sependek kembarannya di OrchaSewaBaru, dan karena alasan yang
        // sama: keterangan terpanjang yang menentukan apakah keempat pil
        // muat sebaris.
        $pilihan[] = ['nilai' => 'sebagian', 'judul' => 'Sebagian', 'ket' => 'saya sebutkan'];

        return array_map(
            fn (array $p): array => $p + ['aria' => $p['judul'].' — '.$p['ket']],
            $pilihan
        );
    }

    /*
     |--------------------------------------------------------------------------
     | Titipan saldo penyewa, di tempat tagihannya dibuat
     |--------------------------------------------------------------------------
     |
     | Pitanya, kalimatnya, dan tombolnya hidup di MemakaiTitipanPemesan —
     | SATU berkas yang dipakai halaman ini bersama Bantu Bayar pendaftaran
     | trip. Yang tinggal di sini cuma yang memang berbeda antara dua jenis
     | pesanan: jalur Orcha-nya, nama properti jenis yang dipilih admin, dan
     | satu kata sebutan.
     |
     | Titipan tidak mengenal jenis pesanan — ia uang pelanggan yang sudah ada
     | di kas kami, dikenali lewat nomor WhatsApp-nya saja. Orcha sudah
     | melayani keduanya sejak 28 Des 2026 (PakaiSaldo menerima PenyewaanKendaraan
     | lewat TagihanPesanan yang memang polimorfik), dan endpoint penyewaan
     | sudah mengirim saldo_pemesan — yang belum ada cuma pintunya di layar ini.
     */

    protected function jalurPakaiTitipan(): string
    {
        return "/penyewaan/{$this->penyewaanId}/pakai-saldo";
    }

    protected function jenisDitagihSekarang(): string
    {
        return $this->tautanJenis;
    }

    /** Orang yang membayar di layar ini MENYEWA, dan sisa halamannya menyebutnya begitu. */
    public function sebutanPemilikTitipan(): string
    {
        return 'Penyewa';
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
            // Kekurangan uang mukanya, bukan uang muka penuh: penyewa yang
            // terbantu titipan dibacakan angka yang sudah ia bayar sebagian.
            // Rumusnya di MemanggilOrcha::nominalUangMuka().
            'dp' => ($dp = $this->nominalUangMuka($tagihan)) !== null
                ? 'Rp '.number_format($dp, 0, ',', '.')
                : null,
            'pelunasan' => $tagihan['sisa_teks'] ?? null,
            'sebagian' => ($angka = $this->angkaDari($this->tautanNominal)) > 0
                ? 'Rp '.number_format($angka, 0, ',', '.')
                : null,
            default => null,
        };
    }

    /**
     * Parameter surat tagihan untuk jenis dan nominal yang SEDANG dipilih.
     *
     * Inilah yang membuat dua berkas tidak pernah menagih dua angka: tautan
     * WhatsApp dan surat tagihan lahir dari pilihan yang sama di layar yang
     * sama. Tanpa ini, admin yang baru memilih "sebagian Rp 500.000" tetap
     * mengunduh surat bernominal uang muka — dan penyewa mentransfer angka
     * yang tidak pernah dijanjikan.
     *
     * Satu penerjemahan yang tidak boleh dilewatkan: layar sewa menamai
     * pilihannya 'cicilan', Orcha menamainya 'angsuran'. Keduanya sudah
     * dipakai dan tidak diseragamkan di sini — mengganti nama pil berarti
     * menyentuh uji JS dan dua layar yang tidak dikeluhkan. Yang dikirim
     * mentah membuat Orcha menolaknya dengan 422 "jenis tagihan tidak
     * sah", dan admin membaca itu sebagai berkasnya yang rusak.
     *
     * @return array<string, int|string>
     */
    public function parameterSuratTagihan(): array
    {
        $jenis = $this->tautanJenis === 'cicilan' ? 'angsuran' : $this->tautanJenis;

        return array_filter([
            'jenis' => $jenis,
            'nominal' => $jenis === 'sebagian' ? $this->angkaDari($this->tautanNominal) : 0,
        ]);
    }

    /**
     * Apakah masih ada yang bisa ditagih lewat surat.
     *
     * Hitungannya SAMA DENGAN YANG MENOLAK DI ORCHA, bukan diperkirakan:
     * `tagihan` hanya menghitung uang yang sudah diterima, sementara surat
     * tagihan ikut memperhitungkan bukti yang masih menunggu dicek — orang
     * yang buktinya baru masuk satu jam lalu tidak boleh ditagih lagi.
     *
     * Tombol yang pasti gagal lebih buruk daripada tombol yang tidak ada:
     * yang menekannya menyimpulkan berkasnya rusak, bukan bahwa uangnya
     * sudah masuk.
     */
    public function bisaBuatSuratTagihan(): bool
    {
        $tagihan = $this->data['tagihan'] ?? [];

        if ($tagihan === [] || ($this->data['status'] ?? '') === 'batal') {
            return false;
        }

        $menunggu = (int) data_get($this->data, 'menunggu_dicek.nominal', 0);

        return max(0, (int) ($tagihan['sisa'] ?? 0) - $menunggu) > 0;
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
            $baris[] = '';
            /*
             | Kalimatnya di MemakaiTitipanPemesan, satu pintu bersama layar
             | pendaftaran trip.
             |
             | Bentuk lamanya di sini SATU kalimat untuk uang muka — "Uang
             | mukanya 30% = Rp 1.000.000" — dan itu salah begitu titipan ikut
             | membantu: yang ditransfer Rp 1.000.000 memang benar, tetapi ia
             | KEKURANGAN uang mukanya, bukan 30% dari apa pun. Pesan ini
             | dibaca penyewa apa adanya, dan ia tidak punya cara memeriksanya.
             */
            $baris[] = $this->kalimatNominalDitransfer($ditagih);
        }

        $baris[] = '';
        $baris[] = 'Setelah transfer, mohon kirimkan buktinya ke nomor ini ya. Terima kasih.';

        return implode("\n", $baris);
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
            /*
             | Borangnya TETAP terbuka, dengan alasan yang sama seperti di
             | borang ubah: ditutup, admin kehilangan apa yang diketiknya.
             |
             | Kalimat keduanya ditambahkan 22 Des 2026, dan bukan karena
             | sopan-santun. Permintaan yang mati karena batas waktu BISA
             | sudah berhasil di sisi Orcha: terekam satu pesanan yang
             | halaman bayarnya jadi lengkap dengan url, sementara layar ini
             | menyatakan "data belum tersimpan". Admin yang percaya kalimat
             | itu menekan lagi, dan yang ia tidak tahu adalah tautannya sudah
             | ada sejak tadi.
             |
             | "Buka lagi halaman ini" bukan basa-basi: sejak endpoint
             | penyewaan memulangkan tagihan_doku, tautan yang hidup memang
             | akan tergambar sendiri begitu halamannya dimuat ulang.
             */
            $this->dispatch('toast-error', message: $e->getMessage()
                .' Kalau yang gagal batas waktunya, tautannya bisa jadi SUDAH dibuat — '
                .'buka lagi halaman ini sebelum mencoba sekali lagi.');

            return;
        }

        $this->tagihanTautan = $hasil['data'] ?? [];

        $this->dispatch('order-updated',
            message: $hasil['pesan'] ?? 'Halaman pembayaran dibuatkan.');
    }
}
