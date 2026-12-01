<?php

namespace App\Livewire\Pages\Admin\Cuti;

use App\Models\PengajuanCuti;
use App\Support\Cuti\JenisCuti;
use App\Support\Cuti\SaldoCuti;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * "Cuti & Izin Saya" — layar karyawan.
 *
 * Satu halaman untuk dua pertanyaan yang selama ini dijawab lewat WhatsApp:
 * "sisa cuti saya berapa?" dan "pengajuan saya sudah disetujui belum?".
 *
 * Semua pemeriksaan aturan dilakukan DUA KALI: sekali untuk menerangkan di
 * layar (jenis yang belum boleh ditandai, sisa saldo ditampilkan), dan sekali
 * lagi saat disimpan. Yang kedua bukan pengulangan sia-sia — nilai <select>
 * dan tanggal bisa diubah siapa pun dari peramban, dan pemeriksaan yang hanya
 * ada di tampilan sama saja dengan tidak ada.
 */
class CutiSaya extends Component
{
    use WithFileUploads, WithPagination;

    public string $jenis = 'tahunan';

    public string $tanggal_mulai = '';

    public string $tanggal_selesai = '';

    public string $alasan = '';

    public $lampiran;

    public bool $bukaForm = false;

    public function render()
    {
        $user = Auth::user();

        return view('livewire.pages.admin.cuti.cuti-saya', [
            'saldo' => SaldoCuti::ringkas($user),
            'kelompok' => JenisCuti::perKelompok(),
            'aturanTerpilih' => JenisCuti::aturan($this->jenis),
            'teksUpah' => JenisCuti::teksUpah($this->jenis),
            'perkiraanHari' => $this->perkiraanHari(),
            'daftar' => PengajuanCuti::where('user_id', $user->id)
                ->latest('tanggal_mulai')
                ->paginate(10),
        ])->layout('livewire.layout.templateindex');
    }

    /**
     * Berapa hari rentang yang sedang diketik — dihitung hidup.
     *
     * Ditampilkan sebelum dikirim karena "3 hari" versi karyawan dan versi
     * sistem bisa berbeda: akhir pekan tidak dihitung untuk jenis bersatuan
     * hari kerja, dan selisih itu baru terasa saat saldonya terpotong.
     */
    public function perkiraanHari(): int
    {
        if (! $this->tanggal_mulai || ! $this->tanggal_selesai) {
            return 0;
        }

        try {
            $mulai = Carbon::parse($this->tanggal_mulai);
            $selesai = Carbon::parse($this->tanggal_selesai);
        } catch (\Throwable) {
            return 0;
        }

        return $selesai->lt($mulai) ? 0 : SaldoCuti::hitungHari($this->jenis, $mulai, $selesai);
    }

    public function bukaFormulir(): void
    {
        $this->reset(['tanggal_mulai', 'tanggal_selesai', 'alasan', 'lampiran']);
        $this->resetValidation();
        $this->bukaForm = true;
    }

    public function tutupFormulir(): void
    {
        $this->bukaForm = false;
        $this->resetValidation();
    }

    public function ajukan(): void
    {
        $user = Auth::user();
        $aturan = JenisCuti::aturan($this->jenis);

        $this->validate([
            'jenis' => ['required', 'in:'.implode(',', JenisCuti::kunci())],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'lampiran' => [
                $aturan && $aturan['lampiran'] ? 'required' : 'nullable',
                'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048',
            ],
        ], [], [
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
        ]);

        // Pemeriksaan ulang di server — lihat catatan kelas.
        [$boleh, $alasanTolak] = SaldoCuti::periksaJenis($user, $this->jenis);

        if (! $boleh) {
            $this->addError('jenis', $alasanTolak);

            return;
        }

        $mulai = Carbon::parse($this->tanggal_mulai)->startOfDay();
        $selesai = Carbon::parse($this->tanggal_selesai)->startOfDay();
        $hari = SaldoCuti::hitungHari($this->jenis, $mulai, $selesai);

        if ($hari < 1) {
            $this->addError('tanggal_mulai', 'Rentang yang dipilih tidak memuat satu hari pun yang bisa dihitung.');

            return;
        }

        if ($aturan['maks'] !== null && $hari > $aturan['maks']) {
            $this->addError('tanggal_selesai',
                'Jatah '.$aturan['label'].' maksimal '.$aturan['maks'].' hari, Anda mengajukan '.$hari.' hari.');

            return;
        }

        /*
         | Tumpang tindih ditolak.
         |
         | Dua pengajuan untuk hari yang sama membuat saldo terpotong dua kali
         | untuk satu hari yang sama — dan admin melihat dua baris tanpa tahu
         | yang mana yang dimaksud.
         */
        $bentrok = PengajuanCuti::where('user_id', $user->id)
            ->whereIn('status', ['diajukan', 'disetujui'])
            ->berlakuPada($mulai, $selesai)
            ->first();

        if ($bentrok) {
            $this->addError('tanggal_mulai',
                'Tanggal ini bertabrakan dengan pengajuan '.$bentrok->jenis_label.' ('.$bentrok->rentang.').');

            return;
        }

        // Saldo diperiksa PER TAHUN: cuti yang melintasi pergantian tahun
        // memotong jatah dua tahun yang berbeda.
        if (JenisCuti::memotongSaldo($this->jenis)) {
            foreach (range((int) $mulai->year, (int) $selesai->year) as $tahun) {
                $pakai = SaldoCuti::hitungHari($this->jenis, $mulai, $selesai, $tahun);

                if ($pakai > 0 && $pakai > SaldoCuti::sisa($user, $tahun)) {
                    $this->addError('tanggal_selesai',
                        'Sisa cuti tahun '.$tahun.' tinggal '.SaldoCuti::sisa($user, $tahun)
                        .' hari, sedangkan pengajuan ini memakai '.$pakai.' hari.');

                    return;
                }
            }
        }

        $pengajuan = PengajuanCuti::create([
            'user_id' => $user->id,
            'jenis' => $this->jenis,
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'jumlah_hari' => $hari,
            'alasan' => $this->alasan,
            /*
             | Cakram PRIVAT ('local'), bukan 'public'.
             |
             | Lampiran di sini surat dokter — data kesehatan. Di cakram public
             | ia bisa diunduh siapa pun yang tahu URL-nya, tanpa login,
             | selamanya; nama berkasnya memang acak, tapi sekali URL bocor
             | (riwayat peramban, tautan disalin, header referrer) tidak ada
             | lagi yang menahannya. Repo ini sudah pernah memindahkan CV
             | pelamar & bukti bayar keluar dari sana — lihat
             | BerkasPrivatController. Berkas cuti menyusul ke jalur yang sama.
             */
            'lampiran_path' => $this->lampiran
                ? $this->lampiran->store('cuti', 'local')
                : null,
        ]);

        \App\Notifications\PengajuanCutiBaru::kirim($pengajuan);

        $this->bukaForm = false;
        $this->reset(['tanggal_mulai', 'tanggal_selesai', 'alasan', 'lampiran']);
        $this->resetPage();

        session()->flash('success', 'Pengajuan terkirim. Menunggu persetujuan admin.');
    }

    public function batalkan(int $id): void
    {
        $p = PengajuanCuti::where('user_id', Auth::id())->findOrFail($id);

        if (! $p->bisaDibatalkan()) {
            session()->flash('error', 'Pengajuan yang sudah diputuskan tidak bisa dibatalkan.');

            return;
        }

        $p->batalkan();

        session()->flash('success', 'Pengajuan dibatalkan.');
    }
}
