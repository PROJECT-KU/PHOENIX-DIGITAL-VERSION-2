<?php

namespace App\Livewire\Pages\Admin\Orcha\VendorSewa;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Livewire\Pages\Admin\Orcha\VendorSewa\Concerns\MenyuntingVendorSewa;
use Livewire\Component;

/**
 * Satu vendor sewa: unit apa saja yang ia punya, dan berapa harganya.
 *
 * Di sinilah "vendor B punya Xpander Rp 300.000 per hari" benar-benar dicatat.
 * Sebelum halaman ini ada, jalur API-nya sudah lengkap di Orcha tetapi tidak
 * ada satu pun layar yang bisa mengisinya — jadi kartu "Vendor yang punya unit
 * ini" di tiap pesanan sewa selalu kosong, dan admin tetap harus mengingat
 * sendiri vendor mana yang punya unit apa.
 *
 * Harga yang diisi di sini HARGA DARI VENDOR — yang kami bayar. Harga jual
 * kami tetap di layar Armada, dan ditampilkan di sebelahnya sebagai pembanding
 * supaya marginnya terbaca saat angkanya diketik, bukan sesudah tersimpan.
 */
class OrchaVendorSewaDetail extends Component
{
    use MemanggilOrcha;
    use MenyuntingVendorSewa;

    public int $vendorId;

    public array $data = [];

    /** Borang harga unit; null berarti tertutup. */
    public bool $bukaHarga = false;

    /** Id baris harga yang sedang diubah; null berarti baris baru. */
    public ?int $hargaId = null;

    public array $hargaIsian = [];

    public bool $hargaAktif = true;

    /** Katalog unit untuk kotak pilih; dimuat sekali saat borang dibuka. */
    public array $unitPilihan = [];

    public function mount(int $vendor): void
    {
        $this->vendorId = $vendor;
        $this->kosongkanVendorSewa();
        $this->kosongkanHarga();
        $this->muatRincian();
    }

    private function muatRincian(): void
    {
        try {
            $this->data = $this->orcha()->ambil("/vendor-sewa/{$this->vendorId}/rincian")['data'] ?? [];
            $this->galat = '';
        } catch (OrchaTidakTerjangkau $e) {
            $this->galat = $e->getMessage();
        }
    }

    /** @return array<string, mixed> */
    public function vendor(): array
    {
        return $this->data['vendor'] ?? [];
    }

    /** @return array<int, array<string, mixed>> */
    public function harga(): array
    {
        return $this->data['harga'] ?? [];
    }

    private function kosongkanHarga(): void
    {
        $this->hargaIsian = [
            'car_id' => '',
            'harga_per_hari' => '',
            'harga_12_jam' => '',
            'harga_per_jam' => '',
            'harga_sopir' => '',
            'harga_luar_kota' => '',
            'catatan' => '',
            'berlaku_sejak' => '',
        ];
        $this->hargaAktif = true;
    }

    /**
     * Katalog unit, dimuat saat borang dibuka — bukan di setiap render.
     *
     * Daftar armada tidak berubah selama satu layar terbuka, dan memintanya
     * ulang pada tiap ketukan tombol membuat borang ini menunggu Orcha untuk
     * hal yang sudah ada di tangan.
     */
    private function muatUnit(): void
    {
        if ($this->unitPilihan !== []) {
            return;
        }

        try {
            $balasan = $this->orcha()->ambil('/kendaraan', ['per_halaman' => 200]);

            $this->unitPilihan = collect($balasan['data'] ?? [])
                ->filter(fn ($u) => is_array($u) && isset($u['id'], $u['nama']))
                ->map(fn ($u) => [
                    'id' => (int) $u['id'],
                    'nama' => (string) $u['nama'],
                    // Sebutan lengkap (merek, varian, tahun) dipakai di kotak
                    // pilih: katalog memuat beberapa Xpander yang berbeda
                    // varian, dan "Xpander" saja tidak memilih satu pun.
                    'sebutan' => (string) ($u['sebutan'] ?? $u['nama']),
                    /*
                     | Harga jual KAMI, dibawa ke borang sebagai pembanding —
                     | margin yang baru terbaca sesudah tersimpan datang
                     | terlambat untuk mengubah keputusannya.
                     |
                     | Letaknya di `tarif.hari`, BUKAN `harga_per_hari`:
                     | resource kendaraan mengelompokkan tarifnya, dan kunci
                     | yang salah di sini tidak melempar apa pun — ia cuma
                     | selalu null, sehingga pembandingnya diam-diam hilang
                     | dan borangnya tampak memang tidak punya pembanding.
                     */
                    'harga_per_hari' => $u['tarif']['hari'] ?? null,
                ])
                ->values()
                ->all();
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function bukaHargaBaru(): void
    {
        $this->bukaHarga = true;
        $this->hargaId = null;
        $this->kosongkanHarga();
        $this->resetValidation();
        $this->muatUnit();
    }

    /**
     * Mengubah satu baris harga — barisnya dibaca dari data yang SUDAH dimuat.
     *
     * Bukan dari markah: muatan Livewire bisa dikirim tanpa pernah melewati
     * tombol mana pun, dan baris yang dirakit dari markah berarti nilai apa
     * pun di sana ikut tersimpan.
     */
    public function bukaHargaUbah(int $id): void
    {
        $baris = collect($this->harga())->firstWhere('id', $id);

        if ($baris === null) {
            $this->dispatch('toast-error', message: 'Baris harganya tidak ditemukan.');

            return;
        }

        $this->bukaHarga = true;
        $this->hargaId = $id;
        $this->resetValidation();
        $this->muatUnit();

        $this->hargaIsian = [
            'car_id' => (string) $baris['car_id'],
            // Kosong, BUKAN nol, untuk harga yang belum dicatat: nol berarti
            // gratis, dan mengubahnya jadi nol di sini akan membuat modal
            // terbaca sebesar seluruh harga jual.
            'harga_per_hari' => $this->angkaIsian($baris['harga_per_hari'] ?? null),
            'harga_12_jam' => $this->angkaIsian($baris['harga_12_jam'] ?? null),
            'harga_per_jam' => $this->angkaIsian($baris['harga_per_jam'] ?? null),
            'harga_sopir' => $this->angkaIsian($baris['harga_sopir'] ?? null),
            'harga_luar_kota' => $this->angkaIsian($baris['harga_luar_kota'] ?? null),
            'catatan' => (string) ($baris['catatan'] ?? ''),
            'berlaku_sejak' => (string) ($baris['berlaku_sejak'] ?? ''),
        ];
        $this->hargaAktif = ! array_key_exists('aktif', $baris) || (bool) $baris['aktif'];
    }

    private function angkaIsian($nilai): string
    {
        return $nilai === null || $nilai === '' ? '' : (string) ((int) $nilai);
    }

    public function tutupHarga(): void
    {
        $this->bukaHarga = false;
        $this->hargaId = null;
        $this->kosongkanHarga();
        $this->resetValidation();
    }

    /**
     * Menyimpan harga satu unit — menambah ATAU memperbarui lewat satu jalan.
     *
     * Orcha yang memutuskan mana di antara keduanya (upsert pada pasangan
     * vendor+unit), jadi layar ini tidak perlu tahu lebih dulu apakah
     * barisnya sudah ada — tebakan itu salah tepat saat dua admin menyimpan
     * bersamaan.
     */
    public function simpanHarga(): void
    {
        $this->validate([
            'hargaIsian.car_id' => 'required|integer|min:1',
            // Semua harga boleh kosong, dan kosong berarti vendornya TIDAK
            // MELAYANI satuan itu. Batas atasnya menahan satu nol kelebihan —
            // harga sewa harian tertinggi di katalog masih di bawah 4 juta.
            'hargaIsian.harga_per_hari' => 'nullable|numeric|min:0|max:100000000',
            'hargaIsian.harga_12_jam' => 'nullable|numeric|min:0|max:100000000',
            'hargaIsian.harga_per_jam' => 'nullable|numeric|min:0|max:100000000',
            'hargaIsian.harga_sopir' => 'nullable|numeric|min:0|max:100000000',
            'hargaIsian.harga_luar_kota' => 'nullable|numeric|min:0|max:100000000',
            'hargaIsian.catatan' => 'nullable|string|max:300',
            'hargaIsian.berlaku_sejak' => 'nullable|date',
        ], [
            'hargaIsian.car_id.required' => 'Pilih dulu unitnya.',
        ]);

        $angka = ['harga_per_hari', 'harga_12_jam', 'harga_per_jam', 'harga_sopir', 'harga_luar_kota'];

        /*
         | Baris tanpa satu pun harga unit ditahan DI SINI juga, bukan hanya di
         | Orcha. Penolakan 422 memang sampai sebagai toast, tetapi isian yang
         | sudah diketik ikut hilang bersama borang yang tertutup — dan yang
         | ditolak di sini bukan kecerobohan melainkan baris yang akan tampil
         | di pilihan vendor tanpa menjawab apa pun.
         |
         | harga_sopir TIDAK ikut dihitung: sopir saja tanpa harga unit bukan
         | penawaran unit.
         */
        $adaAngka = collect($angka)
            ->reject(fn ($k) => $k === 'harga_sopir')
            ->contains(fn ($k) => trim((string) ($this->hargaIsian[$k] ?? '')) !== '');

        if (! $adaAngka) {
            $this->addError(
                'hargaIsian.harga_per_hari',
                'Isi minimal satu harga unit — per hari, 12 jam, per jam, atau luar kota. Harga sopir saja belum cukup untuk menghitung modal.',
            );

            return;
        }

        $muatan = ['car_id' => (int) $this->hargaIsian['car_id']];

        foreach ($angka as $kunci) {
            $nilai = trim((string) ($this->hargaIsian[$kunci] ?? ''));
            // null, bukan 0: kosong berarti satuan itu tidak dilayani.
            $muatan[$kunci] = $nilai === '' ? null : (int) $nilai;
        }

        $muatan['catatan'] = trim((string) ($this->hargaIsian['catatan'] ?? '')) ?: null;
        $muatan['berlaku_sejak'] = trim((string) ($this->hargaIsian['berlaku_sejak'] ?? '')) ?: null;
        $muatan['aktif'] = $this->hargaAktif;

        try {
            $balasan = $this->orcha()->kirim("/vendor-sewa/{$this->vendorId}/harga", $muatan);
            $this->tutupHarga();
            $this->muatRincian();
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Harga unit disimpan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function hapusHarga(int $id): void
    {
        if ($this->hapusData("/vendor-sewa/{$this->vendorId}/harga/{$id}", 'Harga unit dihapus.')) {
            $this->muatRincian();
        }
    }

    public function matikanIni(): void
    {
        $this->matikan($this->vendorId);
        $this->muatRincian();
    }

    public function hidupkanIni(): void
    {
        $this->hidupkan($this->vendorId);
        $this->muatRincian();
    }

    /**
     * Menyimpan borang vendornya sendiri, lalu memuat ulang rinciannya.
     *
     * Tanpa pemuatan ulang, nama yang baru diubah masih yang lama di kepala
     * halaman — dan admin membacanya sebagai "tidak tersimpan" lalu
     * menyimpannya lagi.
     */
    public function simpanVendor(): void
    {
        $this->simpan();

        if (! $this->tambah && $this->sunting === null) {
            $this->muatRincian();
        }
    }

    public function render()
    {
        return view('livewire.pages.admin.orcha.vendor-sewa.detail')
            ->layout('livewire.layout.templateindex');
    }
}
