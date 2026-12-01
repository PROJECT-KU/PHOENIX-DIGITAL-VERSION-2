<?php

namespace App\Exports;

use App\Models\PengajuanCuti;
use App\Models\User;
use App\Support\Cuti\SaldoCuti;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;

/**
 * Ekspor cuti & izin — dua bentuk dalam satu kelas.
 *
 *   'pengajuan' → daftar pengajuan, mengikuti saringan yang sedang dipakai
 *                 di layar persetujuan.
 *   'saldo'     → rekap saldo semua karyawan untuk satu tahun.
 *
 * Saringannya DIBAWA ikut, bukan diabaikan. Ekspor yang diam-diam
 * mengeluarkan seluruh isi tabel padahal layarnya sedang menyaring adalah
 * salah satu cara paling halus membuat laporan yang salah: angkanya rapi,
 * jumlahnya banyak, dan tidak ada yang curiga.
 */
class CutiExport implements FromView
{
    public function __construct(
        protected string $bentuk = 'pengajuan',
        protected string $status = '',
        protected string $jenis = '',
        protected string $cari = '',
        protected ?int $tahun = null,
    ) {
        $this->tahun ??= (int) now()->year;
    }

    public function view(): View
    {
        if ($this->bentuk === 'saldo') {
            return view('exports.cuti-saldo', [
                'tahun' => $this->tahun,
                'baris' => User::whereHas('detail')->orderBy('name')->get()
                    ->map(fn (User $u) => [
                        'nama' => $u->name,
                        'jabatan' => $u->detail?->jabatan ?? '-',
                        'bergabung' => $u->detail?->tanggalMulaiKerja()?->format('d/m/Y') ?? '-',
                        'masa_kerja' => $u->detail?->masaKerja() ?? '-',
                    ] + SaldoCuti::ringkas($u, $this->tahun)),
            ]);
        }

        return view('exports.cuti-pengajuan', [
            'tahun' => $this->tahun,
            'daftar' => PengajuanCuti::with(['user.detail', 'pemutus'])
                ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
                ->when($this->jenis !== '', fn ($q) => $q->where('jenis', $this->jenis))
                ->when($this->cari !== '', fn ($q) => $q->whereHas('user',
                    fn ($u) => $u->where('name', 'like', '%'.$this->cari.'%')))
                ->orderBy('tanggal_mulai', 'desc')
                ->get(),
        ]);
    }
}
