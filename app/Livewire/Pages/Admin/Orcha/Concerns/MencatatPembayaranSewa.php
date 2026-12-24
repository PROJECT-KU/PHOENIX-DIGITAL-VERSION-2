<?php

namespace App\Livewire\Pages\Admin\Orcha\Concerns;

use App\Exceptions\OrchaTidakTerjangkau;

/**
 * Borang "catat uang masuk" sewa — satu sumber untuk dua layar.
 *
 * Dipakai halaman rincian penyewaan DAN halaman "Bantu bayar". Alasannya
 * bukan penghematan baris: borang ini menanyakan enam hal tentang UANG, dan
 * dua salinan yang menyimpang satu medan saja berarti pembayaran yang
 * tercatat berbeda tergantung dari layar mana admin membukanya.
 *
 * Yang memakainya WAJIB punya:
 *   - $penyewaanId dan $data (jawaban /penyewaan/{id} dari Orcha)
 *   - trait IsianRupiah, MemanggilOrcha, dan Livewire\WithFileUploads
 *
 * WithFileUploads sengaja TIDAK di-use dari sini: trait yang diam-diam
 * membawa trait Livewire lain membuat daftar `use` di kepala komponen
 * berhenti menceritakan apa yang sebenarnya menempel padanya.
 */
trait MencatatPembayaranSewa
{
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
}
