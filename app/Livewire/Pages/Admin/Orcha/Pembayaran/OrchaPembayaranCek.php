<?php

namespace App\Livewire\Pages\Admin\Orcha\Pembayaran;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Livewire\Pages\Admin\Orcha\Pembayaran\Concerns\KabarPembayaran;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Lembar cek satu bukti pembayaran.
 *
 * Halaman tersendiri, bukan jendela di atas daftar.
 *
 * Yang dikerjakan di sini adalah memutuskan uang orang lain: nominalnya
 * dicocokkan dengan mutasi rekening, buktinya diperbesar dan dibaca, lalu
 * statusnya ditetapkan — dan penetapan itu mengirim email ke pelanggan yang
 * tidak bisa ditarik kembali. Pekerjaan sepanjang itu pantas mendapat
 * halamannya sendiri, dengan alamat yang bisa disalin dan dibagikan ke admin
 * lain.
 *
 * Ia juga dibuka lewat alamat biasa, jadi tombolnya di daftar cukup berupa
 * tautan: tidak ada yang perlu berhasil lebih dulu sebelum halamannya terbuka.
 */
class OrchaPembayaranCek extends Component
{
    use KabarPembayaran;
    use MemanggilOrcha;
    use WithFileUploads;

    public int $pembayaranId;

    public array $bukti = [];

    public string $statusBaru = '';

    public string $catatanAdmin = '';

    /**
     * Bukti susulan, atau pengganti bukti yang sudah ada.
     *
     * Sebelum ini satu-satunya jalur yang menerima berkas adalah pencatatan
     * pembayaran BARU. Admin yang lupa melampirkan buktinya tinggal punya dua
     * pilihan, dan dua-duanya buruk: mencatat ulang — yang menghitung uangnya
     * dua kali sehingga tagihannya salah — atau membiarkannya tanpa gambar,
     * sehingga tidak ada yang bisa ditelusuri kalau suatu saat dipersoalkan.
     */
    public $buktiBaru;

    public function mount(int $pembayaran): void
    {
        $this->pembayaranId = $pembayaran;

        $baris = $this->muat("/pembayaran/{$pembayaran}")['data'] ?? [];

        if ($baris === []) {
            $this->galat = $this->galat ?: 'Bukti pembayaran itu tidak ditemukan di Orcha.';

            return;
        }

        $this->bukti = $baris;
        $this->statusBaru = $baris['status'] ?? 'menunggu';
        $this->catatanAdmin = (string) ($baris['catatan_admin'] ?? '');
    }

    /*
     | Kelebihan bayar yang nasibnya belum diputuskan.
     |
     | Nol berarti tidak ada yang perlu diputuskan — blok keputusannya tidak
     | digambar sama sekali. Lebih dari nol berarti Orcha MENOLAK menerima
     | buktinya sampai admin memilih, dan angkanya datang dari Orcha, bukan
     | dihitung ulang di sini: dua rumus untuk satu angka uang pasti berselisih
     | pada hari salah satunya diubah.
     */
    public int $kelebihanBayar = 0;

    public string $perlakuanKelebihan = '';

    public string $peringatanKelebihan = '';

    /**
     * Menyimpan keputusan atas bukti ini.
     *
     * TIDAK memakai kirimPerubahan() seperti aksi lain di layar ini, dan itu
     * disengaja: pembungkus itu menerjemahkan setiap penolakan jadi toast
     * merah, sedangkan kelebihan bayar bukan galat — ia permintaan memilih.
     * Admin yang cuma melihat toast akan menekan tombolnya lagi dan lagi,
     * mendapat pesan yang sama, lalu menyimpulkan Orcha sedang rusak.
     */
    public function simpan(): void
    {
        try {
            $this->orcha()->ubah("/pembayaran/{$this->pembayaranId}/status", [
                'status' => $this->statusBaru,
                'catatan_admin' => $this->catatanAdmin,
                'kelebihan' => $this->perlakuanKelebihan ?: null,
            ]);

            cache()->forget('orcha.perlu-ditindak');
            \App\Support\HitunganOrcha::lupakanSemua();

            $this->tutupKeputusanKelebihan();
            $this->dispatch('order-updated', message: 'Status pembayaran diperbarui di Orcha.');
        } catch (OrchaTidakTerjangkau $e) {
            /*
             | Dibaca dari PENANDANYA, bukan dari kalimatnya — mencocokkan kata
             | akan patah pada hari kalimatnya diperhalus. Pola yang sama sudah
             | dipakai pindah paket.
             */
            if ($e->butuhKeputusanKelebihan()) {
                $this->peringatanKelebihan = $e->getMessage();
                $this->kelebihanBayar = $e->kelebihan();

                return;
            }

            $this->dispatch('toast-error', message: $e->getMessage());

            // Tidak disegarkan: yang gagal tersimpan tidak mengubah apa pun di
            // Orcha, dan memuat ulang di sini cuma menambah satu panggilan yang
            // pasti memulangkan data yang sama.
            return;
        }

        // Data di layar disegarkan supaya lencana status dan pesan WhatsApp-nya
        // mengikuti yang BARU tersimpan. Tanpa ini admin membaca kabar lama dan
        // mengirimkannya ke pelanggan.
        $this->bukti = $this->muat("/pembayaran/{$this->pembayaranId}")['data'] ?? $this->bukti;
    }

    /**
     * Membatalkan keputusan yang sedang ditanyakan.
     *
     * Bukan hiasan: tanpa jalan keluar, admin yang terlanjur membuka blok ini
     * dan sadar nominalnya salah ketik tidak punya cara lain selain memilih
     * salah satu — dan keduanya menerima pembayaran yang nominalnya keliru.
     */
    public function batalkanKeputusanKelebihan(): void
    {
        $this->tutupKeputusanKelebihan();
    }

    private function tutupKeputusanKelebihan(): void
    {
        $this->kelebihanBayar = 0;
        $this->perlakuanKelebihan = '';
        $this->peringatanKelebihan = '';
    }

    /**
     * Melampirkan bukti susulan, atau mengganti yang sudah ada.
     *
     * Terpisah dari simpan(): menyimpan status mengirim email ke pelanggan
     * yang tidak bisa ditarik kembali, sedangkan melampirkan bukti tidak
     * mengabari siapa pun. Menggabungkannya berarti admin yang cuma ingin
     * menyusulkan gambar ikut mengirim surat.
     */
    public function unggahBukti(): void
    {
        $this->validate([
            'buktiBaru' => 'required|image|max:4096',
        ], [], ['buktiBaru' => 'bukti transfer']);

        try {
            $hasil = $this->orcha()->unggah(
                "/pembayaran/{$this->pembayaranId}/bukti",
                'bukti',
                $this->buktiBaru,
            );

            $this->buktiBaru = null;

            // Buktinya disegarkan dari jawaban Orcha, bukan ditebak dari
            // berkas yang baru diunggah: alamat gambarnya dirakit di sana, dan
            // menebaknya di sini berarti tautan yang salah begitu jalurnya
            // berubah.
            $this->bukti = $hasil['data'] ?? $this->bukti;

            $this->dispatch('order-updated',
                message: $hasil['pesan'] ?? 'Bukti transfer tersimpan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->buktiBaru = null;
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /** Kembali ke daftar. Dulu menutup jendela; sekarang berpindah halaman. */
    public function tutup(): void
    {
        $this->redirectRoute('admin.orcha.pembayaran', navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.admin.orcha.pembayaran.cek', [
            'pilihanStatus' => $this->rujukan('status_pembayaran'),
        ])->layout('livewire.layout.templateindex');
    }
}
