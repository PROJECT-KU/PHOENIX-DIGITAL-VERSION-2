<?php

namespace App\Livewire\Pages\Admin\Orcha\Penyewaan;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;

/**
 * Rekap pembatalan sewa: kenapa pesanan batal, dan berapa sering.
 *
 * Alasan yang diminta satu per satu saat membatalkan hanya berguna kalau
 * bisa DIJUMLAHKAN. Satu pesanan yang batal karena unitnya tidak ada
 * terlihat sebagai kesialan; dua belas pesanan yang batal karena hal yang
 * sama dari vendor yang sama adalah keputusan yang menunggu diambil.
 *
 * Yang sengaja TIDAK dibangun di sini: daftar pesanannya satu per satu.
 * Itu sudah ada di layar Penyewaan dengan saringan status — layar ini
 * menjawab "kenapa", bukan "yang mana".
 */
class OrchaRekapBatalSewa extends Component
{
    use MemanggilOrcha;

    public string $dari = '';

    public string $sampai = '';

    /** Rentang siap pakai — mengetik dua tanggal untuk "bulan ini" itu kerja sia-sia. */
    public function pilihRentang(string $nama): void
    {
        [$this->dari, $this->sampai] = match ($nama) {
            'bulan-ini' => [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
            'bulan-lalu' => [
                now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                now()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
            'tahun-ini' => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
            // Bawaan server: 90 hari terakhir. Dikosongkan, bukan diisi di
            // sini — satu tempat yang menentukan bawaannya, bukan dua.
            default => ['', ''],
        };
    }

    public function rentangAktif(): string
    {
        return match ([$this->dari, $this->sampai]) {
            [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()] => 'bulan-ini',
            [
                now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                now()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ] => 'bulan-lalu',
            [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()] => 'tahun-ini',
            ['', ''] => 'bawaan',
            default => '',
        };
    }

    public function render()
    {
        $rekap = $this->muat('/penyewaan/rekap-pembatalan', array_filter([
            'dari' => $this->dari,
            'sampai' => $this->sampai,
        ], fn ($nilai) => $nilai !== ''))['data'] ?? [];

        return view('livewire.pages.admin.orcha.penyewaan.rekap-batal', [
            'rekap' => $rekap,
            'perAlasan' => $rekap['per_alasan'] ?? [],
            'perVendor' => $rekap['per_vendor'] ?? [],
        ])->layout('livewire.layout.templateindex');
    }
}
