<?php

namespace App\Livewire\Pages\Admin\Orcha\Rab;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Trip selesai yang uangnya masih menggantung.
 *
 * Pertanyaan operasionalnya bukan "trip ini untung berapa" — itu dijawab
 * layar rekap masing-masing — melainkan "trip MANA yang belum beres".
 * Tanpa daftar ini, jawabannya hanya bisa didapat dengan membuka trip satu
 * per satu, dan yang terlupa selalu yang paling lama uangnya menggantung:
 * justru yang paling perlu diurus.
 *
 * Jalurnya sudah ada di Orcha sejak rekap dibuat; yang belum ada cuma
 * layarnya.
 */
class OrchaRabTunggakan extends Component
{
    use MemanggilOrcha;

    /**
     * Saringan: semua | belum-direkap | belum-lunas | tanpa-bukti.
     *
     * Tiga keadaan yang menuntut orang BERBEDA. "Belum direkap" pekerjaan
     * admin keuangan, "belum lunas" pekerjaan yang memegang uang, "tanpa
     * bukti" pekerjaan yang memegang kertasnya.
     */
    #[Url(as: 'saring', except: 'semua')]
    public string $saring = 'semua';

    #[Url(as: 'cari', except: '')]
    public string $cari = '';

    public function pakaiSaringan(string $saring): void
    {
        $this->saring = $saring;
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftar
     * @return array<int, array<string, mixed>>
     */
    private function saringDaftar(array $daftar): array
    {
        $cari = trim(mb_strtolower($this->cari));

        return array_values(array_filter($daftar, function ($t) use ($cari) {
            $cocok = match ($this->saring) {
                'belum-direkap' => ($t['belum_direkap'] ?? 0) > 0,
                'belum-lunas' => ($t['kurang_bayar'] ?? 0) !== 0,
                'tanpa-bukti' => ($t['tanpa_bukti'] ?? 0) > 0,
                default => true,
            };

            if (! $cocok) {
                return false;
            }

            if ($cari === '') {
                return true;
            }

            return str_contains(mb_strtolower((string) $t['kode']), $cari)
                || str_contains(mb_strtolower((string) $t['judul']), $cari)
                || str_contains(mb_strtolower((string) ($t['nama_pelanggan'] ?? '')), $cari);
        }));
    }

    public function render()
    {
        $daftar = $this->muat('/rab/rekap-tunggakan')['data'] ?? [];

        return view('livewire.pages.admin.orcha.rab.tunggakan', [
            'semua' => $daftar,
            'daftar' => $this->saringDaftar($daftar),
            'kurangTotal' => (int) collect($daftar)->sum('kurang_bayar'),
        ])->layout('livewire.layout.templateindex');
    }
}
