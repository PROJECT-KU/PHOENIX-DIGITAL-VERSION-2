<?php

namespace App\Livewire\Pages\Admin\BotTurnitin;

use App\Support\SetelanFilterTurnitin as Setelan;
use Livewire\Component;

/**
 * Setelan global saringan Turnitin.
 *
 * Halaman tersendiri, BUKAN kartu di dalam panel bot di dasbor: panel itu
 * ber-wire:poll 30 detik, dan borang yang dirender ulang tiap setengah menit
 * membuang isian admin di tengah mengetik — tanpa galat, dan tanpa satu pun
 * petunjuk bahwa itu yang terjadi.
 */
class SetelanFilterTurnitinPage extends Component
{
    /** @var array<string, string> kode saringan => keadaan */
    public array $filter = [];

    public int $sumberNilai = 5;

    public string $sumberSatuan = 'persen';

    public int $kecocokanNilai = 10;

    public function mount(): void
    {
        abort_unless($this->bolehAtur(), 403);

        $setelan = Setelan::semua();

        $this->filter = $setelan['filter'];
        $this->sumberNilai = (int) $setelan['ambang']['sumber_nilai'];
        $this->sumberSatuan = (string) $setelan['ambang']['sumber_satuan'];
        $this->kecocokanNilai = (int) $setelan['ambang']['kecocokan_nilai'];
    }

    private function bolehAtur(): bool
    {
        return (bool) auth()->user()?->hasPermission('edit_pemesanantoko');
    }

    /**
     * Mengubah satu saringan.
     *
     * Lewat metode, bukan wire:model langsung ke $filter[...]: nilainya
     * disaring di sini, jadi keadaan asing dari peramban tidak pernah sampai
     * ke penyimpanan.
     */
    public function pilih(string $kode, string $keadaan): void
    {
        abort_unless($this->bolehAtur(), 403);

        if (! array_key_exists($kode, Setelan::FILTER) || ! array_key_exists($keadaan, Setelan::KEADAAN)) {
            return;
        }

        $this->filter[$kode] = $keadaan;
    }

    public function simpan(): void
    {
        abort_unless($this->bolehAtur(), 403);

        $this->validate([
            'sumberNilai' => ['required', 'integer', 'min:1', $this->sumberSatuan === 'persen' ? 'max:100' : 'max:9999'],
            'sumberSatuan' => ['required', 'in:persen,kata'],
            'kecocokanNilai' => ['required', 'integer', 'min:1', 'max:9999'],
        ], [
            'sumberNilai.required' => 'Isi dulu angka ambang Exclude Source.',
            'sumberNilai.min' => 'Ambang Exclude Source minimal 1.',
            'sumberNilai.max' => $this->sumberSatuan === 'persen'
                ? 'Ambang persen maksimal 100.'
                : 'Ambang kata maksimal 9999.',
            'kecocokanNilai.required' => 'Isi dulu jumlah kata Exclude Matches.',
            'kecocokanNilai.min' => 'Jumlah kata minimal 1.',
            'kecocokanNilai.max' => 'Jumlah kata maksimal 9999.',
        ]);

        Setelan::simpan($this->filter, [
            'sumber_nilai' => $this->sumberNilai,
            'sumber_satuan' => $this->sumberSatuan,
            'kecocokan_nilai' => $this->kecocokanNilai,
        ]);

        // swal-success: penanda yang sama dengan 137 layar admin lain, bukan
        // order-updated milik layar Orcha — penangannya hidup di partial Orcha
        // yang tidak dimuat halaman ini, jadi pesannya tidak akan pernah muncul.
        $this->dispatch('swal-success', message: 'Setelan saringan Turnitin disimpan. Berlaku untuk pengecekan yang masuk setelah ini.');
    }

    public function render()
    {
        return view('livewire.pages.admin.bot-turnitin.setelan-filter-turnitin')
            ->layout('livewire.layout.templateindex');
    }
}
