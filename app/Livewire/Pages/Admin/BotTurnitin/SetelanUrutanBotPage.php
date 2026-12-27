<?php

namespace App\Livewire\Pages\Admin\BotTurnitin;

use App\Support\SetelanUrutanBot as Setelan;
use Livewire\Component;

/**
 * Setelan urutan pengecekan bot.
 *
 * Halaman tersendiri, BUKAN kartu di panel bot di dasbor — alasannya sama
 * dengan halaman Saringan: panel itu ber-wire:poll 30 detik, dan susunan yang
 * sedang diatur admin akan dirender ulang di tengah jalan.
 *
 * Perubahan urutan di sini BARU tersimpan saat tombol Simpan ditekan. Naik /
 * turun / nyala-mati hanya mengubah susunan di layar, jadi admin bisa menata
 * dulu lalu melihat rantainya sebagai kalimat sebelum memutuskan.
 */
class SetelanUrutanBotPage extends Component
{
    /** @var array<int, string> kode langkah, berurutan */
    public array $urutan = [];

    /** @var array<string, bool> kode langkah => dipakai? */
    public array $aktif = [];

    public function mount(): void
    {
        abort_unless($this->bolehAtur(), 403);

        $setelan = Setelan::semua();

        $this->urutan = $setelan['urutan'];
        $this->aktif = $setelan['aktif'];
    }

    private function bolehAtur(): bool
    {
        return (bool) auth()->user()?->hasPermission('edit_pemesanantoko');
    }

    /**
     * Geser satu langkah.
     *
     * Lewat metode, bukan wire:model ke $urutan: isinya menentukan ke penyedia
     * mana uang pergi, jadi susunan asing dari peramban tidak boleh pernah
     * sampai ke penyimpanan. Kode yang tidak dikenal diabaikan diam-diam —
     * tidak ada yang perlu diberi tahu tentang kode yang tidak pernah ada.
     */
    public function geser(string $kode, int $arah): void
    {
        abort_unless($this->bolehAtur(), 403);

        $dari = array_search($kode, $this->urutan, true);
        if ($dari === false) {
            return;
        }

        $ke = $dari + ($arah < 0 ? -1 : 1);
        if ($ke < 0 || $ke >= count($this->urutan)) {
            return;
        }

        [$this->urutan[$dari], $this->urutan[$ke]] = [$this->urutan[$ke], $this->urutan[$dari]];
    }

    public function naik(string $kode): void
    {
        $this->geser($kode, -1);
    }

    public function turun(string $kode): void
    {
        $this->geser($kode, 1);
    }

    public function pilih(string $kode, bool $nyala): void
    {
        abort_unless($this->bolehAtur(), 403);

        if (! array_key_exists($kode, Setelan::LANGKAH)) {
            return;
        }

        $this->aktif[$kode] = $nyala;
    }

    /** Langkah yang aktif, berurutan — dipakai blade untuk menulis rantainya. */
    public function rantai(): array
    {
        return array_values(array_filter($this->urutan, fn ($kode) => $this->aktif[$kode] ?? false));
    }

    public function simpan(): void
    {
        abort_unless($this->bolehAtur(), 403);

        /*
         * Menolak rantai kosong, dan menyebut alat yang benar untuk maksud itu.
         *
         * Mematikan semuanya berarti bot tidak punya satu pun cara mengerjakan
         * pesanan — persis maksud tombol "Jeda", yang sudah ada dan yang
         * TERLIHAT di panel dasbor sebagai lampu "Dijeda". Dibiarkan tersimpan,
         * pesanan akan menumpuk di antrean sementara panelnya tetap berlampu
         * "Aktif": keadaan yang benar-benar berhenti tanpa satu pun tanda.
         */
        if ($this->rantai() === []) {
            $this->dispatch('swal-error', message: 'Setidaknya satu langkah harus dipakai. Kalau maksudnya menghentikan bot untuk sementara, pakai tombol "Jeda" di panel bot — di sana keadaannya terlihat sebagai lampu "Dijeda".');

            return;
        }

        Setelan::simpan($this->urutan, $this->aktif);

        $this->dispatch('swal-success', message: 'Urutan pengecekan disimpan: '.Setelan::ringkas().'. Berlaku untuk pengecekan yang diambil bot setelah ini.');
    }

    public function render()
    {
        return view('livewire.pages.admin.bot-turnitin.setelan-urutan-bot')
            ->layout('livewire.layout.templateindex');
    }
}
