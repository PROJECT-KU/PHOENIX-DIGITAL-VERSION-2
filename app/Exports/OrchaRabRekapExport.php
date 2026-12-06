<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Rekap pengeluaran satu trip, sebagai lembar kerja.
 *
 * PDF-nya untuk dibaca; lembar ini untuk DIHITUNG ULANG. Keuangan hampir
 * selalu menjumlahkan sendiri, mencocokkan dengan mutasi bank, lalu
 * menambahkan kolomnya sendiri di sebelah kanan — dan dari PDF semua itu
 * dikerjakan dengan menyalin tangan, satu baris demi satu baris. Angka yang
 * disalin tangan dari dua puluh baris hampir selalu meleset di satu tempat
 * yang tidak bisa ditemukan lagi.
 *
 * Angkanya ditulis sebagai ANGKA, bukan "Rp 7.000.000": teks berformat
 * rupiah masuk ke Excel sebagai teks, dan kolom yang isinya teks tidak bisa
 * dijumlahkan — justru satu-satunya alasan lembar ini ada.
 */
class OrchaRabRekapExport implements FromView, ShouldAutoSize, WithTitle
{
    /**
     * @param  array<string, mixed>  $rekap
     */
    public function __construct(private array $rekap) {}

    public function title(): string
    {
        return 'Rekap Pengeluaran';
    }

    public function view(): View
    {
        return view('exports.orcha-rab-rekap', ['r' => $this->rekap]);
    }
}
