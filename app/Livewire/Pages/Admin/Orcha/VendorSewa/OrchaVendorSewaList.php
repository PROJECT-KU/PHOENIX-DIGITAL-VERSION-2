<?php

namespace App\Livewire\Pages\Admin\Orcha\VendorSewa;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Livewire\Pages\Admin\Orcha\VendorSewa\Concerns\MenyuntingVendorSewa;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Vendor sewa: dari siapa sebuah unit disewa, dan berapa harganya.
 *
 * Fitur tersendiri, terpisah dari daftar vendor RAB. Pemilik proyek memintanya
 * tegas: "untuk vendor dll antara trip dengan sewa kendaraan sendirikan saja
 * jangan digabungkan". Daftar vendor RAB memuat katering, tiket masuk, dan
 * asuransi — tidak satu pun akan pernah memasok sebuah Xpander, dan memilih
 * vendor unit dari daftar yang isinya begitu berarti menggulir melewati
 * belasan baris yang tidak mungkin benar.
 *
 * Yang dikerjakan di sini HARGA DARI VENDOR, bukan harga jual kami. Harga jual
 * tetap tinggal di layar Armada. Dua angka itu sengaja hidup di dua tempat
 * karena dua orang berbeda yang mengubahnya: harga jual berubah saat kami
 * menaikkan tarif, harga vendor berubah saat vendornya menaikkan tarif.
 *
 * Angka di sinilah yang membuat kartu "Vendor yang punya unit ini" di tiap
 * pesanan sewa bisa langsung menyebut berapa yang harus dibayar ke vendor dan
 * berapa untungnya — tanpa daftar ini, kartu itu kosong.
 */
class OrchaVendorSewaList extends Component
{
    use MemanggilOrcha;
    use MenyuntingVendorSewa;

    #[Url(as: 'provinsi', except: '')]
    public string $filterProvinsi = '';

    /** '', 'aktif', atau 'nonaktif'. */
    #[Url(as: 'status', except: '')]
    public string $filterAktif = '';

    /** 'tanpa' = hanya vendor yang belum punya nomor. */
    #[Url(as: 'kontak', except: '')]
    public string $filterKontak = '';

    /** 'tanpa' = hanya vendor yang belum punya satu pun harga unit. */
    #[Url(as: 'unit', except: '')]
    public string $filterUnit = '';

    public function mount(): void
    {
        $this->kosongkanVendorSewa();
    }

    public function updatedFilterProvinsi(): void
    {
        $this->halaman = 1;
    }

    public function bersihkanSaringan(): void
    {
        $this->cari = '';
        $this->filterProvinsi = '';
        $this->filterAktif = '';
        $this->filterKontak = '';
        $this->filterUnit = '';
        $this->halaman = 1;
    }

    public function adaSaringan(): bool
    {
        return $this->cari !== '' || $this->filterProvinsi !== ''
            || $this->filterAktif !== '' || $this->filterKontak !== ''
            || $this->filterUnit !== '';
    }

    /**
     * Tab di kepala daftar: satu ketukan, satu kumpulan vendor.
     *
     * Tab MENGGANTI saringan, bukan menambahnya — sebangun dengan daftar
     * vendor RAB, dan karena alasan yang sama: tab yang menumpuk di atas
     * saringan yang sedang terpasang memulangkan daftar kosong, dan admin
     * membacanya sebagai "tidak ada vendor nonaktif" padahal yang terjadi dua
     * saringan saling meniadakan. Kata pencarian sengaja DIPERTAHANKAN: itu
     * satu-satunya saringan yang diketik sendiri.
     */
    public function pilihTab(string $tab): void
    {
        $this->filterAktif = '';
        $this->filterKontak = '';
        $this->filterUnit = '';
        $this->halaman = 1;

        match ($tab) {
            'aktif' => $this->filterAktif = 'aktif',
            'nonaktif' => $this->filterAktif = 'nonaktif',
            'tanpa_unit' => $this->filterUnit = 'tanpa',
            'tanpa_kontak' => $this->filterKontak = 'tanpa',
            default => null,
        };
    }

    /** Tab mana yang sedang terbuka — dibaca dari saringannya, bukan disimpan sendiri. */
    public function tabKini(): string
    {
        return match (true) {
            $this->filterUnit === 'tanpa' => 'tanpa_unit',
            $this->filterKontak === 'tanpa' => 'tanpa_kontak',
            $this->filterAktif === 'aktif' => 'aktif',
            $this->filterAktif === 'nonaktif' => 'nonaktif',
            $this->filterProvinsi !== '' => '',
            default => 'semua',
        };
    }

    /**
     * Menghapus vendor — ditahan Orcha bila masih dipakai pesanan.
     *
     * Balasan 422 dari sana bukan kegagalan melainkan tawaran: matikan saja
     * supaya tidak ditawarkan lagi. Yang hampir selalu dimaksud admin memang
     * itu, dan menghapusnya membuat pesanan lama kehilangan keterangan dari
     * siapa unitnya datang — tanpa bisa dibatalkan.
     */
    public function hapus(int $id): void
    {
        $this->hapusData("/vendor-sewa/{$id}", 'Vendor dihapus.');
    }

    /** Dipaksa, karena baris salah ketik memang pantas dibuang. */
    public function hapusPaksa(int $id): void
    {
        $this->hapusData(
            "/vendor-sewa/{$id}?paksa=1",
            'Vendor dihapus. Pesanan yang memakainya tetap ada, hanya kehilangan keterangan vendornya.',
        );
    }

    public function render()
    {
        $hasil = $this->muat('/vendor-sewa', $this->parameterDaftar([
            // $filterStatus milik trait TIDAK dipakai di layar ini; yang
            // dikirim saringan sendiri supaya namanya menyebut apa yang
            // disaring, bukan "status" yang di daftar lain berarti status
            // pesanan.
            'status' => $this->filterAktif,
            'provinsi' => $this->filterProvinsi,
            'tanpa_kontak' => $this->filterKontak === 'tanpa' ? 1 : null,
            'tanpa_unit' => $this->filterUnit === 'tanpa' ? 1 : null,
        ]));

        return view('livewire.pages.admin.orcha.vendor-sewa.index', [
            'daftar' => $hasil['data'] ?? [],
            'meta' => $hasil['meta'] ?? [],
            'ringkas' => $hasil['meta']['ringkas'] ?? [],
        ])->layout('livewire.layout.templateindex');
    }
}
