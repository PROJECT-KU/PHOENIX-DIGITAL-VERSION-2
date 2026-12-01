<?php

namespace App\Livewire\Pages\Admin\Asthana;

use App\Models\PengajuanCuti;
use App\Support\Cuti\JenisCuti;
use App\Support\Cuti\SaldoCuti;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Persetujuan cuti & izin — layar admin, di mode Asthana.
 *
 * Yang membedakannya dari daftar biasa: tiap baris membawa SALDO pemohonnya.
 * Tanpa itu admin harus membuka layar lain untuk tahu apakah orang ini masih
 * punya jatah — dan dalam praktiknya tidak dibuka, lalu disetujui begitu saja.
 * Pemeriksaan saldo tetap dilakukan sistem saat pengajuan dibuat, tapi
 * menampilkannya di sini membuat keputusan admin berdasar, bukan menebak.
 */
class CutiApproval extends Component
{
    use WithPagination;

    #[Url(as: 'status', except: 'diajukan')]
    public string $status = 'diajukan';

    #[Url(as: 'jenis', except: '')]
    public string $jenis = '';

    #[Url(as: 'cari', except: '')]
    public string $cari = '';

    /** Pengajuan yang sedang dibuka keputusannya. */
    public ?int $pilih = null;

    public string $catatan = '';

    public function updated($nama): void
    {
        if (in_array($nama, ['status', 'jenis', 'cari'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $daftar = PengajuanCuti::with(['user.detail', 'pemutus'])
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->jenis !== '', fn ($q) => $q->where('jenis', $this->jenis))
            ->when($this->cari !== '', fn ($q) => $q->whereHas('user',
                fn ($u) => $u->where('name', 'like', '%'.$this->cari.'%')))
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 0 ELSE 1 END")
            ->latest('tanggal_mulai')
            ->paginate(15);

        return view('livewire.pages.admin.asthana.cuti-approval', [
            'daftar' => $daftar,
            'jenisSemua' => JenisCuti::ATURAN,

            /*
             | Saldo dihitung sekali per PEMOHON di halaman ini, bukan per baris.
             | Satu orang bisa punya beberapa pengajuan di layar yang sama, dan
             | menghitungnya ulang tiap baris berarti kueri yang sama berjalan
             | berkali-kali untuk jawaban yang persis sama.
             */
            'saldoPerUser' => $daftar->pluck('user')->filter()->unique('id')
                ->mapWithKeys(fn ($u) => [$u->id => SaldoCuti::ringkas($u)]),

            'jumlahMenunggu' => PengajuanCuti::menunggu()->count(),
        ])->layout('livewire.layout.templateindex');
    }

    public function buka(int $id): void
    {
        $this->pilih = $id;
        $this->catatan = '';
        $this->resetValidation();
    }

    public function tutup(): void
    {
        $this->pilih = null;
        $this->catatan = '';
        $this->resetValidation();
    }

    public function setujui(int $id): void
    {
        $p = $this->ambilYangMasihMenunggu($id);

        if (! $p) {
            return;
        }

        $p->setujui(Auth::user(), $this->catatan !== '' ? $this->catatan : null);

        $this->tutup();
        session()->flash('success', 'Pengajuan '.$p->jenis_label.' atas nama '.$p->user?->name.' disetujui.');
    }

    public function tolak(int $id): void
    {
        // Alasan WAJIB saat menolak. Penolakan tanpa alasan selalu berubah jadi
        // percakapan WhatsApp — dan jawabannya tidak pernah tercatat di mana pun.
        $this->validate(
            ['catatan' => ['required', 'string', 'min:5', 'max:1000']],
            ['catatan.required' => 'Tulis alasan penolakan supaya karyawan tahu harus bagaimana.'],
        );

        $p = $this->ambilYangMasihMenunggu($id);

        if (! $p) {
            return;
        }

        $p->tolak(Auth::user(), $this->catatan);

        $this->tutup();
        session()->flash('success', 'Pengajuan '.$p->jenis_label.' atas nama '.$p->user?->name.' ditolak.');
    }

    /**
     * Ambil pengajuan yang BENAR-BENAR masih menunggu.
     *
     * Dua admin bisa membuka layar ini bersamaan. Tanpa pemeriksaan ini, yang
     * kedua menimpa keputusan yang pertama tanpa tahu keputusan itu pernah ada.
     */
    protected function ambilYangMasihMenunggu(int $id): ?PengajuanCuti
    {
        $p = PengajuanCuti::with('user')->find($id);

        if (! $p) {
            session()->flash('error', 'Pengajuan tidak ditemukan.');

            return null;
        }

        if ($p->status !== 'diajukan') {
            $this->tutup();
            session()->flash('error', 'Pengajuan ini sudah diputuskan ('.$p->status_label.') oleh '
                .($p->pemutus?->name ?? 'admin lain').'.');

            return null;
        }

        return $p;
    }
}
