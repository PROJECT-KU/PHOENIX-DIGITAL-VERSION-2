<?php

namespace App\Livewire\Pages\Admin\Orcha\Concerns;

use App\Exceptions\OrchaTidakTerjangkau;

/**
 * Borang "catat pembayaran diterima" pendaftaran — satu sumber, dua layar.
 *
 * Dipakai halaman rincian pendaftaran DAN halaman "Bantu bayar". Alasannya
 * bukan penghematan baris: borang ini menanyakan enam hal tentang UANG, dan
 * dua salinan yang menyimpang satu medan saja berarti pembayaran tercatat
 * berbeda tergantung dari layar mana admin membukanya.
 *
 * Kembarannya untuk sewa: MencatatPembayaranSewa. Dua trait, bukan satu,
 * karena jalur Orcha-nya berbeda (/pendaftaran vs /penyewaan) dan kedua
 * komponen memegang id dengan nama berbeda — yang disamakan bentuk borang
 * dan pesan galatnya, bukan kodenya.
 *
 * Yang memakainya WAJIB punya:
 *   - $pendaftaranId dan $data (jawaban /pendaftaran/{id} dari Orcha)
 *   - trait IsianRupiah, MemanggilOrcha, dan Livewire\WithFileUploads
 *
 * WithFileUploads sengaja TIDAK di-use dari sini: trait yang diam-diam
 * membawa trait Livewire lain membuat daftar `use` di kepala komponen
 * berhenti menceritakan apa yang sebenarnya menempel padanya.
 */
trait MencatatPembayaranPendaftaran
{
    /**
     * Pembayaran yang diterima dan DIPERIKSA admin sendiri.
     *
     * Private trip dan study tour tidak lewat formulir konfirmasi publik:
     * panitia mentransfer lalu mengabari lewat WhatsApp, kadang cuma dengan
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

    protected function kosongkanBayar(): void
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

        $this->buktiBayar = null;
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

    /**
     * Membuang bukti yang sudah terunggah, tanpa menutup borangnya.
     *
     * Ada karena kotak unggahnya menggantikan <input type="file"> bawaan:
     * pada bentuk bawaan, memilih berkas lain adalah satu-satunya cara
     * membatalkan pilihan, dan "tidak jadi melampirkan apa pun" TIDAK bisa
     * dilakukan sama sekali — satu-satunya jalan keluar membatalkan seluruh
     * borang dan mengetik ulang enam medan.
     */
    public function buangBuktiBayar(): void
    {
        $this->buktiBayar = null;
        $this->resetValidation('buktiBayar');
    }

    public function tutupFormulirBayar(): void
    {
        $this->bukaBayar = false;
        $this->kosongkanBayar();
        $this->resetValidation();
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

    /** Pilihan jenis pembayaran, apa kata Orcha. */
    public function pilihanJenisBayar(): array
    {
        return $this->rujukan('jenis_pembayaran');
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
}
