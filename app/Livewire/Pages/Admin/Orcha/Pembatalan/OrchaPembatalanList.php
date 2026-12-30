<?php

namespace App\Livewire\Pages\Admin\Orcha\Pembatalan;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Attributes\Url;
use Livewire\Component;

class OrchaPembatalanList extends Component
{
    use MemanggilOrcha;

    /**
     * Saringan jenis pesanan.
     *
     * Tiap baris sudah membawa jenisnya sejak lama — Sewa Kendaraan, Open
     * Trip, Private Trip, Study Tour — tetapi tidak ada cara menyaringnya.
     * Padahal keempatnya beda kebijakan potongannya, dan admin yang sedang
     * mengerjakan pembatalan sewa harus membaca seluruh daftar untuk
     * menemukannya.
     */
    #[Url(as: 'jenis', except: '')]
    public string $filterJenis = '';

    /** Rentang tanggal PENGAJUAN, untuk menjawab "berapa pembatalan bulan lalu". */
    #[Url(as: 'dari', except: '')]
    public string $dari = '';

    #[Url(as: 'sampai', except: '')]
    public string $sampai = '';

    /** Pilihan jenis; kuncinya sama persis dengan yang dikenali Orcha. */
    public function pilihanJenis(): array
    {
        return array_merge(
            ['sewa_kendaraan' => 'Sewa Kendaraan'],
            config('orcha.kategori_paket', [
                'open_trip' => 'Open Trip',
                'private_trip' => 'Private Trip',
                'study_tour' => 'Study Tour',
                'event_kantor' => 'Event Kantor',
            ]),
        );
    }

    public function updatedFilterJenis(): void
    {
        $this->halaman = 1;
    }

    public function updatedDari(): void
    {
        $this->halaman = 1;
    }

    public function updatedSampai(): void
    {
        $this->halaman = 1;
    }

    /**
     * Ikut mengosongkan saringan milik layar ini sendiri.
     *
     * Ditulis utuh, BUKAN memanggil parent::: bersihkanSaringan() datang dari
     * trait, bukan dari kelas induk, jadi parent:: tidak akan pernah
     * menemukannya. Bentuk yang sama dipakai OrchaPendaftaranList.
     */
    public function bersihkanSaringan(): void
    {
        $this->reset(['cari', 'filterStatus', 'filterJenis', 'dari', 'sampai']);
        $this->halaman = 1;
    }

    public function adaSaringan(): bool
    {
        return $this->cari !== '' || $this->filterStatus !== '' || $this->filterJenis !== ''
            || $this->dari !== '' || $this->sampai !== '';
    }

    /**
     * Angka uang di balik daftarnya.
     *
     * Bilah tab sudah menghitung berapa PENGAJUAN yang menunggu, tetapi tidak
     * ada satu tempat pun yang menjawab "berapa rupiah yang sudah dijanjikan
     * kembali tetapi belum berangkat". Pengajuan yang menumpuk cuma bikin
     * repot; uang yang menggantung bikin pelanggan menagih.
     *
     * Gagalnya dibiarkan senyap: yang hilang cuma tiga kartu angka, dan pesan
     * merah di kepala halaman membuat admin menyangka daftarnya sendiri
     * bermasalah.
     */
    public function ringkasan(): array
    {
        try {
            return $this->orcha()->ambil('/pembatalan/ringkasan')['data'] ?? [];
        } catch (OrchaTidakTerjangkau) {
            return [];
        }
    }

    public function render()
    {
        $hasil = $this->muat('/pembatalan', $this->parameterDaftar([
            'jenis' => $this->filterJenis,
            'dari' => $this->dari,
            'sampai' => $this->sampai,
        ]));

        return view('livewire.pages.admin.orcha.pembatalan.index', [
            'daftar' => $hasil['data'] ?? [],
            'meta' => $hasil['meta'] ?? [],
            'pilihanStatus' => $this->rujukan('status_pembatalan'),
        ])->layout('livewire.layout.templateindex');
    }
}
