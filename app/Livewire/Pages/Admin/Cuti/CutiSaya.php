<?php

namespace App\Livewire\Pages\Admin\Cuti;

use App\Models\PengajuanCuti;
use App\Support\Cuti\JenisCuti;
use App\Support\Cuti\PeriksaPengajuan;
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

    /** Id pengajuan yang sedang DIUBAH; null berarti membuat baru. */
    public ?int $ubahId = null;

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

            /*
             | Berapa orang lain yang liburnya bersinggungan dengan tanggal
             | yang sedang dipilih. JUMLAHNYA saja, bukan namanya — karyawan
             | tidak perlu tahu siapa dan cuti apa, tapi perlu tahu bahwa
             | tanggal itu padat sebelum terlanjur memesan tiket.
             */
            'bentrokOrang' => $this->hitungBentrokOrang(),

            /*
             | Pengingat hangus. Hanya muncul kalau memang ada yang akan
             | hilang: menampilkannya sepanjang tahun membuatnya diabaikan
             | justru pada bulan ia paling penting.
             */
            'ingatHangus' => now()->month >= 11
                && SaldoCuti::sudahBerhak($user)
                && SaldoCuti::sisa($user) > 0,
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

    /** Jumlah orang LAIN yang cutinya bersinggungan dengan tanggal terpilih. */
    public function hitungBentrokOrang(): int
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

        if ($selesai->lt($mulai)) {
            return 0;
        }

        return PengajuanCuti::where('user_id', '!=', Auth::id())
            ->whereIn('status', ['diajukan', 'disetujui'])
            ->berlakuPada($mulai, $selesai)
            ->distinct('user_id')
            ->count('user_id');
    }

    public function bukaFormulir(): void
    {
        $this->reset(['tanggal_mulai', 'tanggal_selesai', 'alasan', 'lampiran', 'ubahId']);
        $this->resetValidation();
        $this->bukaForm = true;
    }

    /**
     * Buka pengajuan yang masih menunggu untuk DIUBAH.
     *
     * Sebelumnya satu-satunya cara memperbaiki salah tanggal adalah
     * membatalkan lalu mengajukan ulang — dan pengajuan yang dibatalkan tetap
     * tertinggal di riwayat, sehingga daftarnya penuh baris yang tidak pernah
     * terjadi.
     */
    public function bukaUbah(int $id): void
    {
        $p = PengajuanCuti::where('user_id', Auth::id())->findOrFail($id);

        if (! $p->bisaDibatalkan()) {
            session()->flash('error', 'Pengajuan yang sudah diputuskan tidak bisa diubah.');

            return;
        }

        $this->ubahId = $p->id;
        $this->jenis = $p->jenis;
        $this->tanggal_mulai = $p->tanggal_mulai?->toDateString() ?? '';
        $this->tanggal_selesai = $p->tanggal_selesai?->toDateString() ?? '';
        $this->alasan = $p->alasan;
        $this->lampiran = null;

        $this->resetValidation();
        $this->bukaForm = true;
    }

    public function tutupFormulir(): void
    {
        $this->bukaForm = false;
        $this->ubahId = null;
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
            /*
             | Saat MENGUBAH, lampiran tidak wajib diunggah ulang kalau yang
             | lama masih ada. Mewajibkannya berarti karyawan harus mencari
             | lagi surat dokter yang sudah dikirimnya hanya untuk membetulkan
             | satu tanggal.
             */
            'lampiran' => [
                ($aturan && $aturan['lampiran'] && ! $this->lampiranLamaAda()) ? 'required' : 'nullable',
                'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048',
            ],
        ], [], [
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
        ]);

        /*
         | Pemeriksaan ulang di server, lewat PeriksaPengajuan — kelas yang
         | sama yang dipakai admin saat mencatatkan cuti orang lain. Dua jalur
         | masuk yang punya aturannya sendiri-sendiri pasti berbeda pendapat
         | cepat atau lambat, dan bedanya tidak memunculkan galat apa pun.
         */
        $mulai = Carbon::parse($this->tanggal_mulai)->startOfDay();
        $selesai = Carbon::parse($this->tanggal_selesai)->startOfDay();

        $lama = $this->ubahId
            ? PengajuanCuti::where('user_id', $user->id)->find($this->ubahId)
            : null;

        if ($this->ubahId && (! $lama || ! $lama->bisaDibatalkan())) {
            session()->flash('error', 'Pengajuan yang sudah diputuskan tidak bisa diubah.');
            $this->tutupFormulir();

            return;
        }

        $periksa = PeriksaPengajuan::jalankan($user, $this->jenis, $mulai, $selesai, $lama);

        if (! $periksa['ok']) {
            $this->addError($periksa['medan'], $periksa['pesan']);

            return;
        }

        $hari = $periksa['hari'];

        $isi = [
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
        ];

        if ($this->lampiran) {
            $isi['lampiran_path'] = $this->lampiran->store('cuti', 'local');
        } elseif (! $lama) {
            $isi['lampiran_path'] = null;
        }

        if ($lama) {
            // Lampiran lama DIPERTAHANKAN bila tidak ada yang baru diunggah.
            $lama->update($isi);
            $pesan = 'Pengajuan diperbarui. Masih menunggu persetujuan admin.';
        } else {
            \App\Notifications\PengajuanCutiBaru::kirim(PengajuanCuti::create($isi));
            $pesan = 'Pengajuan terkirim. Menunggu persetujuan admin.';
        }

        $this->bukaForm = false;
        $this->ubahId = null;
        $this->reset(['tanggal_mulai', 'tanggal_selesai', 'alasan', 'lampiran']);
        $this->resetPage();

        session()->flash('success', $pesan);
    }

    /** Pengajuan yang sedang diubah sudah punya lampiran? */
    protected function lampiranLamaAda(): bool
    {
        return $this->ubahId
            && PengajuanCuti::where('user_id', Auth::id())
                ->whereKey($this->ubahId)
                ->whereNotNull('lampiran_path')
                ->exists();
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
