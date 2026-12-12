<?php

namespace App\Livewire\Pages\Admin\Orcha\Saldo;

use App\Livewire\Pages\Admin\Orcha\Concerns\IsianRupiah;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Titipan saldo pelanggan: uang yang sudah di kas kami tetapi belum terpakai.
 *
 * Layar ini lahir dari cacat yang DIAM selama berbulan-bulan. Tabel titipannya
 * berdiri di Orcha sejak 25 November 2026, ditulis oleh perpindahan paket yang
 * kelebihan bayar — dan tidak pernah dibaca oleh satu baris kode pun, di kedua
 * sisi. Uang pelanggan tercatat rapi di basis data tanpa seorang pun yang bisa
 * melihatnya.
 *
 * Akibatnya bukan teoretis: pelanggan yang kelebihan bayar menyetor ULANG
 * penuh untuk trip berikutnya sementara titipannya menggantung, dan satu-satunya
 * yang tahu adalah admin yang kebetulan mengerjakannya waktu itu. Begitu ia
 * libur, uang itu hilang dari ingatan organisasi.
 *
 * Mencatat titipan BARU dengan tangan ikut ada di sini, dan itu bukan tambahan
 * yang dipaksakan: kelebihan bayar lahir dari banyak hal yang tidak lewat
 * jalur pindah-paket — peserta berkurang setelah DP masuk, pembatalan yang
 * dananya dipilih disimpan, transfer yang nominalnya dilebihkan sendiri oleh
 * pelanggan. Tanpa jalur manual, semua keadaan itu kembali jadi catatan di
 * buku.
 *
 * MEMAKAINYA tidak di sini, melainkan di layar pesanan yang mau dibayar —
 * tombol "Pakai titipan" di detail pendaftaran. Sebabnya: yang memakainya
 * selalu sedang membuka sebuah pesanan, bukan sedang membuka daftar titipan.
 */
class OrchaSaldoList extends Component
{
    use IsianRupiah;
    use MemanggilOrcha;

    /*
     | Keadaan yang sedang dilihat ikut ke alamat, sama seperti saringan lain.
     |
     | Bawaannya 'tersedia' — yang ditanyakan saat layar ini dibuka adalah
     | "titipan siapa yang masih kami pegang", bukan riwayat seluruh titipan
     | yang pernah ada. Daftar yang bawaannya memuat yang sudah terpakai
     | membuat angka di kepala admin selalu lebih besar daripada kenyataannya.
     */
    #[Url(as: 'keadaan', except: 'tersedia')]
    public string $keadaan = 'tersedia';

    public bool $tambah = false;

    /** @var array<string, string> */
    public array $isian = ['whatsapp' => '', 'nama' => '', 'asal_kode' => '', 'alasan' => ''];

    /** Teks bertitik — "1.500.000", bukan 1500000. Dirapikan di server. */
    public string $nominal = '';

    public function updatedKeadaan(): void
    {
        $this->halaman = 1;
    }

    public function updatedNominal(): void
    {
        $this->nominal = trim($this->nominal) === ''
            ? ''
            : number_format($this->angkaDari($this->nominal), 0, ',', '.');
    }

    public function bukaTambah(): void
    {
        $this->tambah = true;
        $this->isian = ['whatsapp' => '', 'nama' => '', 'asal_kode' => '', 'alasan' => ''];
        $this->nominal = '';
        $this->resetValidation();
    }

    public function tutup(): void
    {
        $this->tambah = false;
        $this->resetValidation();
    }

    public function simpan(): void
    {
        $this->validate([
            'isian.whatsapp' => ['required', 'string', 'max:32'],
            'isian.nama' => ['nullable', 'string', 'max:120'],
            // Titipan tanpa asal tidak bisa dibuktikan kepada siapa pun,
            // termasuk kepada pelanggan yang menanyakannya setengah tahun
            // kemudian — dan ia yang menagih, bukan kami.
            'isian.asal_kode' => ['required', 'string', 'max:32'],
            'isian.alasan' => ['nullable', 'string', 'max:191'],
        ], [], [
            'isian.whatsapp' => 'nomor WhatsApp',
            'isian.asal_kode' => 'kode pesanan asal',
        ]);

        $angka = $this->angkaDari($this->nominal);

        if ($angka < 1000) {
            // Titipan nol tidak menitipkan apa pun, tetapi tetap muncul di
            // daftar sebagai janji kepada pelanggan — dan janji itulah yang
            // dibaca saat ia menagih.
            $this->addError('nominal', 'Sebutkan nominal titipannya, minimal Rp 1.000.');

            return;
        }

        $tersimpan = $this->kirimData('/saldo', [
            'whatsapp' => $this->isian['whatsapp'],
            'nama' => $this->isian['nama'] ?: null,
            'nominal' => $angka,
            'asal_kode' => $this->isian['asal_kode'],
            'alasan' => $this->isian['alasan'] ?: null,
        ], 'Titipan Rp '.number_format($angka, 0, ',', '.').' dicatat.');

        if ($tersimpan) {
            $this->tutup();
            // Titipan baru selalu tersedia, jadi daftar yang sedang menampilkan
            // yang terpakai akan terlihat tidak berubah — dan admin menyimpulkan
            // simpanannya gagal.
            $this->keadaan = 'tersedia';
            $this->halaman = 1;
        }
    }

    public function hapus(int $id): void
    {
        $this->hapusData('/saldo/'.$id, 'Titipan dihapus.');
    }

    public function render()
    {
        $parameter = $this->parameterDaftar(['keadaan' => $this->keadaan]);

        // Layar ini menyaring per keadaan titipan, bukan per status pesanan.
        unset($parameter['status']);

        $hasil = $this->muat('/saldo', $parameter);

        return view('livewire.pages.admin.orcha.saldo.index', [
            'daftar' => $hasil['data'] ?? [],
            'meta' => $hasil['meta'] ?? [],
            'ringkasan' => $hasil['meta']['ringkasan'] ?? [],
        ])->layout('livewire.layout.templateindex');
    }
}
