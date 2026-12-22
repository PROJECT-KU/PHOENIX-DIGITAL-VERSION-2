<?php

namespace App\Livewire\Pages\Admin\Orcha\VendorSewa\Concerns;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\MembacaNomorKontak;

/**
 * Borang vendor sewa — dipakai daftar maupun halaman rinciannya.
 *
 * SENGAJA bukan MenyuntingVendor milik RAB, walaupun medannya mirip. Pemilik
 * proyek meminta keduanya dipisah: "untuk vendor dll antara trip dengan sewa
 * kendaraan sendirikan saja jangan digabungkan". Yang mirip hari ini akan
 * bercabang besok — vendor RAB punya `jenis` (katering, tiket, asuransi) yang
 * di daftar sewa tidak membedakan apa pun, dan vendor sewa punya daftar harga
 * per unit yang di RAB tidak ada padanannya.
 *
 * Yang tetap dibagi hanya pembaca nomor kontak, dan itu bukan fitur melainkan
 * tiga fungsi pembaca teks.
 */
trait MenyuntingVendorSewa
{
    use MembacaNomorKontak;

    public bool $tambah = false;

    public ?int $sunting = null;

    public array $isian = [];

    /** Sakelar dipegang properti tersendiri — lihat OrchaRujukanList::$aktif. */
    public bool $aktif = true;

    protected function kosongkanVendorSewa(): void
    {
        $this->isian = ['nama' => '', 'kontak' => '', 'provinsi' => '', 'catatan' => ''];
        $this->aktif = true;
    }

    protected function isiDariVendorSewa(array $baris): void
    {
        $this->isian = [
            'nama' => (string) $baris['nama'],
            'kontak' => (string) ($baris['kontak'] ?? ''),
            'provinsi' => (string) ($baris['provinsi'] ?? ''),
            'catatan' => (string) ($baris['catatan'] ?? ''),
        ];
        $this->aktif = ! array_key_exists('aktif', $baris) || (bool) $baris['aktif'];
    }

    public function bukaTambah(): void
    {
        $this->sunting = null;
        $this->tambah = true;
        $this->kosongkanVendorSewa();
        $this->resetValidation();
    }

    public function bukaSunting(int $id, array $baris): void
    {
        $this->tambah = false;
        $this->sunting = $id;
        $this->resetValidation();
        $this->isiDariVendorSewa($baris);
    }

    public function tutup(): void
    {
        $this->sunting = null;
        $this->tambah = false;
        $this->kosongkanVendorSewa();
    }

    /** @return array<string, mixed> */
    protected function periksaVendorSewa(): array
    {
        $this->validate([
            'isian.nama' => 'required|string|min:2|max:120',
            'isian.kontak' => 'nullable|string|max:120',
            'isian.provinsi' => 'nullable|string|max:80',
            'isian.catatan' => 'nullable|string|max:300',
        ], [
            'isian.nama.required' => 'Isi nama vendornya.',
        ], [
            'isian.nama' => 'nama', 'isian.kontak' => 'kontak',
        ]);

        return [
            'nama' => trim($this->isian['nama']),
            // Nomor TIDAK dipaksa berformat angka: "0812xxx (Pak Budi)"
            // justru bentuk yang paling berguna saat menelepon.
            'kontak' => trim($this->isian['kontak']) ?: null,
            // Kosong berarti MELAYANI DI MANA SAJA, bukan belum diisi.
            'provinsi' => trim($this->isian['provinsi']) ?: null,
            'catatan' => trim($this->isian['catatan']) ?: null,
            'aktif' => $this->aktif,
        ];
    }

    public function simpan(): void
    {
        $data = $this->periksaVendorSewa();

        try {
            $balasan = $this->sunting
                ? $this->orcha()->ubah("/vendor-sewa/{$this->sunting}", $data)
                : $this->orcha()->kirim('/vendor-sewa', $data);

            $this->tutup();
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Vendor disimpan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Mematikan atau menghidupkan tanpa membuka borangnya.
     *
     * Barisnya dibaca ULANG dari Orcha, bukan dikirim lewat markah: dialog
     * konfirmasi bersama hanya membawa satu argumen, dan merakit muatan dari
     * markah berarti nilai apa pun di sana bisa ikut tersimpan. PATCH di sini
     * mengirim seluruh medan, jadi satu nilai yang salah ikut menimpa nama
     * atau kontaknya.
     */
    public function setelSakelar(int $id, bool $nyala): void
    {
        try {
            $v = $this->orcha()->ambil("/vendor-sewa/{$id}/rincian")['data']['vendor'] ?? null;

            if ($v === null) {
                $this->dispatch('toast-error', message: 'Vendornya tidak ditemukan.');

                return;
            }

            $this->orcha()->ubah("/vendor-sewa/{$id}", [
                'nama' => $v['nama'],
                'kontak' => $v['kontak'] ?? null,
                'provinsi' => $v['provinsi'] ?? null,
                'catatan' => $v['catatan'] ?? null,
                'aktif' => $nyala,
            ]);

            $this->dispatch('order-updated', message: $nyala
                ? "{$v['nama']} dihidupkan lagi. Unitnya kembali ditawarkan di pesanan sewa."
                : "{$v['nama']} dimatikan. Unitnya berhenti ditawarkan; pesanan lama tetap menyebut namanya.");
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function matikan(int $id): void
    {
        $this->setelSakelar($id, false);
    }

    public function hidupkan(int $id): void
    {
        $this->setelSakelar($id, true);
    }
}
