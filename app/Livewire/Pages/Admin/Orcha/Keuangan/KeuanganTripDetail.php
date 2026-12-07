<?php

namespace App\Livewire\Pages\Admin\Orcha\Keuangan;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;

/**
 * Satu trip, dibedah: kenapa untungnya tidak seperti rencana.
 *
 * "Untung rencana 1,5jt, untung nyata -200rb" adalah kalimat yang membuat
 * orang bertanya, bukan kalimat yang menjawab. Layar ini menjawabnya dengan
 * empat sebab yang berdiri sendiri-sendiri — peserta, tagihan vendor,
 * pemasukan lain, dan sisanya (promo, nego, pembulatan) — dan keempatnya
 * selalu berjumlah persis sama dengan pergeserannya.
 *
 * Tabel simulasi peserta ada di bawahnya, sebab pertanyaan berikutnya selalu
 * sama: "berapa peserta sebenarnya yang kita butuhkan supaya tidak rugi".
 */
class KeuanganTripDetail extends Component
{
    use MemanggilOrcha;

    public int $rab;

    public function mount(int $rab): void
    {
        $this->rab = $rab;
    }

    /** Warna untung — kosakata yang sama dengan daftarnya. */
    public function rupaUntung(?float $persen): string
    {
        if ($persen === null) {
            return 'netral';
        }

        return match (true) {
            $persen < 0 => 'rugi',
            $persen < 10 => 'tipis',
            default => 'sehat',
        };
    }

    public function render()
    {
        $trip = $this->muat('/rab/keuangan-trip/'.$this->rab)['data'] ?? [];

        return view('livewire.pages.admin.orcha.keuangan.trip-rincian', [
            'trip' => $trip,
        ])->layout('livewire.layout.templateindex');
    }
}
