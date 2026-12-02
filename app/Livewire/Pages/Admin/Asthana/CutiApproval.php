<?php

namespace App\Livewire\Pages\Admin\Asthana;

use App\Exports\CutiExport;
use App\Models\PengajuanCuti;
use App\Models\User;
use App\Support\Cuti\JenisCuti;
use App\Support\Cuti\PeriksaPengajuan;
use App\Support\Cuti\SaldoCuti;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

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

    /** 'pengajuan' = daftar pengajuan, 'saldo' = rekap saldo semua karyawan. */
    #[Url(as: 'tampil', except: 'pengajuan')]
    public string $tampil = 'pengajuan';

    #[Url(as: 'tahun', except: null)]
    public ?int $tahun = null;

    /** Pengajuan yang sedang dibuka keputusannya. */
    public ?int $pilih = null;

    public string $catatan = '';

    /** Tanggal pengganti saat menyetujui dengan pergeseran. Kosong = ikut aslinya. */
    public string $geserMulai = '';

    public string $geserSelesai = '';

    /** Id yang dicentang untuk diputuskan sekaligus. */
    public array $terpilih = [];

    /** Alasan tolak massal — wajib, sama seperti menolak satu per satu. */
    public string $catatanMassal = '';

    /** Saringan tahap: '' semua, 'atasan' tertahan di atasan, 'hr' siap diputuskan. */
    #[Url(as: 'tahap', except: '')]
    public string $tahapSaring = '';

    /** Saringan rentang tanggal cuti. */
    #[Url(as: 'dari', except: '')]
    public string $dari = '';

    #[Url(as: 'sampai', except: '')]
    public string $sampai = '';

    /* ----- Pencatatan cuti oleh admin (atas nama karyawan) ----- */

    public bool $bukaCatat = false;

    public string $catatUser = '';

    public string $catatJenis = 'sakit';

    public string $catatMulai = '';

    public string $catatSelesai = '';

    public string $catatAlasan = '';

    /* ----- Cuti bersama: ditetapkan sekali untuk semua karyawan ----- */

    public bool $bukaBersama = false;

    public string $bersamaMulai = '';

    public string $bersamaSelesai = '';

    public string $bersamaAlasan = '';

    /** Hasil penetapan terakhir, untuk diterangkan setelah dijalankan. */
    public array $hasilBersama = [];

    public function updated($nama): void
    {
        if (in_array($nama, ['status', 'jenis', 'cari', 'tampil', 'tahun', 'tahapSaring', 'dari', 'sampai'], true)) {
            $this->resetPage();
        }
    }

    public function mount(): void
    {
        $this->tahun ??= (int) now()->year;
    }

    public function render()
    {
        $daftar = PengajuanCuti::with(['user.detail', 'pemutus', 'lampiran'])
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->jenis !== '', fn ($q) => $q->where('jenis', $this->jenis))
            ->when($this->cari !== '', fn ($q) => $q->whereHas('user',
                fn ($u) => $u->where('name', 'like', '%'.$this->cari.'%')))
            ->when($this->tahapSaring !== '', fn ($q) => $q
                ->where('status', 'diajukan')->where('tahap', $this->tahapSaring))
            // Rentang: yang BERSINGGUNGAN, bukan yang seluruhnya di dalamnya —
            // cuti 3 bulan tetap harus muncul saat menyaring satu minggu.
            ->when($this->dari !== '', fn ($q) => $q->where('tanggal_selesai', '>=', $this->dari))
            ->when($this->sampai !== '', fn ($q) => $q->where('tanggal_mulai', '<=', $this->sampai))
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 0 ELSE 1 END")
            /*
             | Yang MENDESAK lebih dulu, bukan yang terbaru.
             |
             | Pengajuan yang mulai besok dan yang mulai Maret sebelumnya
             | terlihat sama persis, dan yang tenggatnya paling dekat justru
             | terkubur di bawah. Di antara yang masih menunggu, yang tanggal
             | berangkatnya paling dekat naik ke atas.
             */
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN tanggal_mulai END ASC")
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

            'jumlahMenunggu' => PengajuanCuti::tahap('hr')->count(),

            /*
             | Angka tiap tab, dihitung sekali dengan SATU kueri.
             |
             | Kartu tab tanpa angka memaksa admin mengklik satu per satu
             | untuk tahu mana yang ada isinya — dan tab kosong yang terlihat
             | sama dengan tab berisi membuat tumpukan yang perlu dikerjakan
             | tidak pernah menonjol.
             */
            'hitungStatus' => PengajuanCuti::selectRaw('status, COUNT(*) as n')
                ->groupBy('status')->pluck('n', 'status'),

            'hitungSemua' => PengajuanCuti::count(),

            // Angka di kartu "Rekap saldo". Tahun bukan hitungan, dan
            // kartu berangka yang isinya tahun terbaca seperti jumlah.
            'jumlahKaryawan' => User::whereHas('detail')->count(),

            /*
             | Yang tertahan di atasannya. Angka inilah yang menjawab "kenapa
             | pengajuan si A belum sampai ke saya" — tanpa itu HR tidak punya
             | cara tahu bahwa yang menghambat adalah atasan yang lupa.
             */
            'jumlahTertahan' => PengajuanCuti::tahap('atasan')->count(),

            // Daftar karyawan untuk pencatatan oleh admin. Hanya yang punya
            // data karyawan: tanpa tanggal bergabung, hak cutinya tak terhitung.
            'karyawan' => $this->bukaCatat
                ? User::whereHas('detail')->orderBy('name')->get(['id', 'name'])
                : collect(),

            /*
             | Siapa lagi yang cuti di tanggal yang sama.
             |
             | Dihitung hanya untuk baris yang sedang diputuskan. Tanpa ini
             | admin menyetujui satu per satu tanpa pernah tahu tiga orang
             | satu bagian sudah libur di hari yang sama — dan baru ketahuan
             | pada hari H, saat tidak ada lagi yang bisa diubah.
             */
            'bentrok' => $this->pilih ? $this->bentrokLain($this->pilih) : collect(),

            /*
             | Rekap saldo semua karyawan.
             |
             | Hanya dihitung saat tabnya dibuka: ini satu kueri saldo per
             | orang, dan menghitungnya di tiap render layar persetujuan
             | berarti pekerjaan yang hampir tidak pernah dipakai.
             */
            'rekap' => $this->tampil === 'saldo'
                ? User::whereHas('detail')->with('detail')->orderBy('name')->get()
                    ->map(fn (User $u) => ['user' => $u] + SaldoCuti::ringkas($u, $this->tahun))
                    /*
                     | Diurutkan dari SISA TERBANYAK, bukan abjad.
                     |
                     | Yang dicari HR di layar ini bukan "di mana si A", melainkan
                     | "siapa yang jatahnya akan hangus" — dan urutan abjad
                     | menyembunyikannya di tengah daftar.
                     */
                    ->sortByDesc('sisa')->values()
                : collect(),

            'tahunPilihan' => range((int) now()->year + 1, (int) now()->year - 3),
        ])->layout('livewire.layout.templateindex');
    }

    /**
     * Pengajuan ORANG LAIN yang tanggalnya bersinggungan dengan pengajuan ini.
     *
     * Yang dihitung hanya yang 'diajukan' atau 'disetujui' — yang ditolak dan
     * dibatalkan tidak membuat siapa pun absen.
     */
    public function bentrokLain(int $id)
    {
        $p = PengajuanCuti::find($id);

        if (! $p) {
            return collect();
        }

        return PengajuanCuti::with('user.detail')
            ->where('user_id', '!=', $p->user_id)
            ->whereIn('status', ['diajukan', 'disetujui'])
            ->berlakuPada(Carbon::parse($p->tanggal_mulai), Carbon::parse($p->tanggal_selesai))
            ->get();
    }

    public function buka(int $id): void
    {
        $p = PengajuanCuti::find($id);

        $this->pilih = $id;
        $this->catatan = '';
        // Tanggal diisi dengan aslinya supaya admin menggeser, bukan mengetik ulang.
        $this->geserMulai = $p?->tanggal_mulai?->toDateString() ?? '';
        $this->geserSelesai = $p?->tanggal_selesai?->toDateString() ?? '';
        $this->resetValidation();
    }

    public function tutup(): void
    {
        $this->pilih = null;
        $this->catatan = '';
        $this->geserMulai = '';
        $this->geserSelesai = '';
        $this->resetValidation();
    }

    public function setujui(int $id): void
    {
        $p = $this->ambilYangMasihMenunggu($id);

        if (! $p) {
            return;
        }

        /*
         | Yang masih menunggu atasan TIDAK bisa langsung disetujui HR.
         |
         | Melewatinya diam-diam membuat jenjangnya tidak ada artinya: atasan
         | tidak pernah tahu anak buahnya cuti, dan tidak ada jejak bahwa
         | pendapatnya dilewati. Harus lewat "Ambil alih" yang menuntut alasan
         | dan mencatatnya.
         */
        if ($p->butuhAtasanDulu()) {
            $this->addError('catatan',
                'Pengajuan ini masih menunggu atasan ('.($p->atasan?->name ?? '—')
                .'). Pakai tombol "Ambil alih" bila atasannya tidak kunjung memutuskan.');

            return;
        }

        /*
         | Menyetujui SAMBIL menggeser tanggal.
         |
         | Keadaan yang sangat sering: cutinya boleh, tapi tidak di minggu itu.
         | Tanpa jalan ini admin hanya punya dua pilihan kasar — tolak seluruhnya
         | lalu menyuruh mengajukan ulang, atau setujui tanggal yang sebenarnya
         | tidak disetujui. Pergeserannya diperiksa dengan aturan yang sama,
         | mengecualikan pengajuan ini sendiri supaya ia tidak dianggap bentrok
         | dengan dirinya sendiri.
         */
        $geser = $this->geserMulai !== '' && $this->geserSelesai !== ''
            && ($this->geserMulai !== $p->tanggal_mulai?->toDateString()
                || $this->geserSelesai !== $p->tanggal_selesai?->toDateString());

        if ($geser) {
            $mulai = Carbon::parse($this->geserMulai)->startOfDay();
            $selesai = Carbon::parse($this->geserSelesai)->startOfDay();

            $periksa = PeriksaPengajuan::jalankan($p->user, $p->jenis, $mulai, $selesai, $p);

            if (! $periksa['ok']) {
                $this->addError('geserMulai', $periksa['pesan']);

                return;
            }

            $p->update([
                'tanggal_mulai' => $mulai->toDateString(),
                'tanggal_selesai' => $selesai->toDateString(),
                'jumlah_hari' => $periksa['hari'],
            ]);

            $p->refresh();
        }

        $catatan = $this->catatan !== '' ? $this->catatan : null;

        if ($geser) {
            // Pergeserannya DISEBUT di catatan: karyawan harus tahu tanggal
            // yang disetujui berbeda dari yang ia ajukan.
            $catatan = trim('Tanggal digeser menjadi '.$p->rentang.'. '.($catatan ?? ''));
        }

        $p->setujui(Auth::user(), $catatan);

        $this->tutup();
        session()->flash('success', 'Pengajuan '.$p->jenis_label.' atas nama '.$p->user?->name.' disetujui.');
    }

    /**
     * Ambil alih tahap atasan.
     *
     * Untuk keadaan yang pasti terjadi: atasannya cuti, sakit, atau sekadar
     * lupa, sementara tanggal berangkatnya makin dekat. Alasannya WAJIB dan
     * tercatat di jejak — "disetujui" yang melompati atasannya dan
     * "disetujui" yang melewati keduanya adalah dua hal berbeda.
     */
    public function ambilAlih(int $id): void
    {
        $this->validate(
            ['catatan' => ['required', 'string', 'min:5', 'max:1000']],
            ['catatan.required' => 'Tulis alasan mengambil alih, supaya bisa dijelaskan kalau ditanya.'],
        );

        $p = $this->ambilYangMasihMenunggu($id);

        if (! $p) {
            return;
        }

        if (! $p->butuhAtasanDulu()) {
            session()->flash('error', 'Pengajuan ini sudah tidak di tahap atasan.');

            return;
        }

        $p->ambilAlihAtasan(Auth::user(), $this->catatan);

        // Tetap terbuka: admin biasanya langsung memutuskannya sesudah ini.
        $this->catatan = '';
        session()->flash('success', 'Tahap atasan diambil alih. Sekarang bisa Anda putuskan.');
    }

    /**
     * Tolak beberapa pengajuan sekaligus.
     *
     * Alasannya WAJIB, sama seperti menolak satu per satu — penolakan tanpa
     * alasan tetap berubah jadi percakapan WhatsApp, berapa pun jumlahnya.
     */
    public function tolakTerpilih(): void
    {
        $this->validate(
            ['catatanMassal' => ['required', 'string', 'min:5', 'max:1000']],
            ['catatanMassal.required' => 'Tulis alasan penolakan untuk semua yang dipilih.'],
        );

        $berhasil = 0;
        $dilewati = 0;

        foreach ($this->terpilih as $id) {
            $p = PengajuanCuti::with('user')->find((int) $id);

            if (! $p || $p->status !== 'diajukan') {
                $dilewati++;

                continue;
            }

            $p->tolak(Auth::user(), $this->catatanMassal);
            $berhasil++;
        }

        $this->terpilih = [];
        $this->catatanMassal = '';
        $this->resetPage();

        session()->flash('success', $berhasil.' pengajuan ditolak.'
            .($dilewati > 0 ? ' '.$dilewati.' dilewati karena sudah diputuskan orang lain.' : ''));
    }

    /** Centang semua yang masih menunggu di halaman ini. */
    public function pilihSemua(array $id): void
    {
        $this->terpilih = array_values(array_unique(array_merge($this->terpilih, $id)));
    }

    /**
     * Setujui beberapa pengajuan sekaligus.
     *
     * Yang sudah terlanjur diputuskan orang lain DILEWATI, bukan ditimpa, dan
     * jumlahnya dilaporkan. Memaksa semuanya akan diam-diam membatalkan
     * keputusan admin lain di tengah tumpukan.
     */
    public function setujuiTerpilih(): void
    {
        $berhasil = 0;
        $dilewati = 0;

        foreach ($this->terpilih as $id) {
            $p = PengajuanCuti::with('user')->find((int) $id);

            // Yang masih menunggu atasan dilewati: menyetujuinya massal akan
            // melompati jenjangnya tanpa alasan tercatat.
            if (! $p || $p->status !== 'diajukan' || $p->butuhAtasanDulu()) {
                $dilewati++;

                continue;
            }

            $p->setujui(Auth::user(), 'Disetujui bersama pengajuan lain.');
            $berhasil++;
        }

        $this->terpilih = [];
        $this->resetPage();

        session()->flash('success', $berhasil.' pengajuan disetujui.'
            .($dilewati > 0 ? ' '.$dilewati.' dilewati — sudah diputuskan orang lain, atau masih menunggu atasan.' : ''));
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

    /* ------------------------- CUTI BERSAMA ------------------------- */

    public function bukaCutiBersama(): void
    {
        $this->reset(['bersamaMulai', 'bersamaSelesai', 'bersamaAlasan', 'hasilBersama']);
        $this->resetValidation();
        $this->bukaBersama = true;
        $this->bukaCatat = false;
        $this->pilih = null;
    }

    public function tutupCutiBersama(): void
    {
        $this->bukaBersama = false;
        $this->resetValidation();
    }

    /**
     * Tetapkan cuti bersama untuk SELURUH karyawan sekaligus.
     *
     * Sebelumnya tiap orang harus mengajukannya sendiri — terbalik: cuti
     * bersama ditetapkan perusahaan, bukan diminta karyawan. Akibatnya yang
     * lupa mengajukan tetap terhitung masuk, dan jatahnya tidak terpotong
     * seperti yang lain.
     *
     * Cuti bersama MENGURANGI jatah tahunan (lihat JenisCuti), jadi
     * penetapannya tunduk pada aturan yang sama seperti pengajuan biasa:
     * yang saldonya tidak cukup, yang belum genap setahun, dan yang
     * tanggalnya sudah terisi cuti lain DILEWATI — bukan dipaksa sampai
     * saldonya minus. Nama yang dilewati dilaporkan, tidak didiamkan.
     */
    public function tetapkanCutiBersama(): void
    {
        $this->validate([
            'bersamaMulai' => ['required', 'date'],
            'bersamaSelesai' => ['required', 'date', 'after_or_equal:bersamaMulai'],
            'bersamaAlasan' => ['required', 'string', 'min:3', 'max:255'],
        ], [], [
            'bersamaMulai' => 'tanggal mulai',
            'bersamaSelesai' => 'tanggal selesai',
            'bersamaAlasan' => 'keterangan',
        ]);

        $mulai = Carbon::parse($this->bersamaMulai)->startOfDay();
        $selesai = Carbon::parse($this->bersamaSelesai)->startOfDay();

        $dibuat = 0;
        $dilewati = [];

        foreach (User::whereHas('detail')->with('detail')->orderBy('name')->get() as $pegawai) {
            $periksa = PeriksaPengajuan::jalankan($pegawai, 'bersama', $mulai, $selesai);

            if (! $periksa['ok']) {
                $dilewati[] = $pegawai->name.' — '.$periksa['pesan'];

                continue;
            }

            $p = PengajuanCuti::create([
                'user_id' => $pegawai->id,
                'jenis' => 'bersama',
                'tanggal_mulai' => $mulai->toDateString(),
                'tanggal_selesai' => $selesai->toDateString(),
                'jumlah_hari' => $periksa['hari'],
                'alasan' => $this->bersamaAlasan,
            ]);

            // Langsung disetujui: ini ketetapan perusahaan, bukan permintaan
            // yang perlu dipertimbangkan. Karyawan tetap dikabari — jatahnya
            // berkurang.
            $p->setujui(Auth::user(), 'Cuti bersama ditetapkan perusahaan.');
            $dibuat++;
        }

        $this->hasilBersama = ['dibuat' => $dibuat, 'dilewati' => $dilewati];
        $this->resetPage();

        session()->flash('success', 'Cuti bersama ditetapkan untuk '.$dibuat.' karyawan.'
            .(count($dilewati) > 0 ? ' '.count($dilewati).' dilewati — lihat rinciannya di bawah.' : ''));
    }

    /* ---------------------------- EKSPOR ---------------------------- */

    /**
     * Ekspor MENGIKUTI saringan yang sedang dipakai di layar.
     *
     * Ekspor yang diam-diam mengeluarkan seluruh isi tabel padahal layarnya
     * sedang menyaring adalah cara paling halus membuat laporan yang salah:
     * angkanya rapi, barisnya banyak, dan tidak ada yang curiga.
     */
    public function unduh()
    {
        $nama = $this->tampil === 'saldo'
            ? 'rekap-saldo-cuti-'.$this->tahun.'.xlsx'
            : 'pengajuan-cuti-'.now()->format('Ymd-Hi').'.xlsx';

        return Excel::download(
            new CutiExport($this->tampil, $this->status, $this->jenis, $this->cari, $this->tahun),
            $nama,
        );
    }

    /* -------------------- PENCATATAN OLEH ADMIN -------------------- */

    public function bukaCatatan(): void
    {
        $this->reset(['catatUser', 'catatMulai', 'catatSelesai', 'catatAlasan']);
        $this->resetValidation();
        $this->bukaCatat = true;
        $this->pilih = null;
    }

    public function tutupCatatan(): void
    {
        $this->bukaCatat = false;
        $this->resetValidation();
    }

    /**
     * Catatkan cuti ATAS NAMA karyawan, langsung berstatus disetujui.
     *
     * Keadaan yang paling sering terjadi di lapangan: orang sakit mendadak,
     * mengabari lewat telepon, dan tidak pernah sempat membuka lemon. Tanpa
     * jalan ini, satu-satunya cara mencatatnya adalah menyuruhnya mengajukan
     * surut — yang jarang terjadi — atau menyentuh database langsung.
     *
     * Aturannya DIPERIKSA SAMA seperti pengajuan karyawan (PeriksaPengajuan):
     * jalan masuk kedua yang melewati pemeriksaan akan membuat saldo minus
     * tanpa galat apa pun.
     */
    public function catatkan(): void
    {
        $this->validate([
            'catatUser' => ['required', 'exists:users,id'],
            'catatJenis' => ['required', 'in:'.implode(',', JenisCuti::kunci())],
            'catatMulai' => ['required', 'date'],
            'catatSelesai' => ['required', 'date', 'after_or_equal:catatMulai'],
            'catatAlasan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], [
            'catatUser' => 'karyawan',
            'catatJenis' => 'jenis',
            'catatMulai' => 'tanggal mulai',
            'catatSelesai' => 'tanggal selesai',
            'catatAlasan' => 'keterangan',
        ]);

        $pemohon = User::find($this->catatUser);

        if (! $pemohon) {
            $this->addError('catatUser', 'Karyawan tidak ditemukan.');

            return;
        }

        $mulai = Carbon::parse($this->catatMulai)->startOfDay();
        $selesai = Carbon::parse($this->catatSelesai)->startOfDay();

        $periksa = PeriksaPengajuan::jalankan($pemohon, $this->catatJenis, $mulai, $selesai);

        if (! $periksa['ok']) {
            // Nama isian di layar ini berbeda, jadi medannya dipetakan.
            $this->addError([
                'jenis' => 'catatJenis',
                'tanggal_mulai' => 'catatMulai',
                'tanggal_selesai' => 'catatSelesai',
            ][$periksa['medan']] ?? 'catatUser', $periksa['pesan']);

            return;
        }

        $p = PengajuanCuti::create([
            'user_id' => $pemohon->id,
            'jenis' => $this->catatJenis,
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'jumlah_hari' => $periksa['hari'],
            'alasan' => $this->catatAlasan,
        ]);

        // Langsung disetujui — adminlah yang mencatatkannya, jadi keputusannya
        // sudah ada. Pemohon tetap dikabari: ini memotong saldonya.
        $p->setujui(Auth::user(), 'Dicatatkan oleh '.Auth::user()->name.'.');

        $this->bukaCatat = false;
        $this->resetPage();
        session()->flash('success', 'Cuti '.$pemohon->name.' dicatatkan dan langsung disetujui.');
    }

    /* ----------------------- CABUT KEPUTUSAN ----------------------- */

    /**
     * Kembalikan pengajuan yang sudah diputuskan ke keadaan menunggu.
     *
     * Rencana berubah, dan sebelum ini satu-satunya jalan memperbaikinya
     * adalah menyentuh database. Catatan alasan WAJIB: cuti yang tadinya
     * disetujui lalu tiba-tiba menggantung tanpa penjelasan membuat karyawan
     * tidak tahu harus berbuat apa — dan jatahnya kembali tertahan.
     */
    public function cabutKeputusan(int $id): void
    {
        $this->validate(
            ['catatan' => ['required', 'string', 'min:5', 'max:1000']],
            ['catatan.required' => 'Tulis alasan pencabutan supaya karyawan tahu sebabnya.'],
        );

        $p = PengajuanCuti::with('user')->find($id);

        if (! $p || $p->status === 'diajukan') {
            session()->flash('error', 'Pengajuan ini tidak dalam keadaan sudah diputuskan.');

            return;
        }

        $p->cabutKeputusan(Auth::user(), $this->catatan);

        $this->tutup();
        session()->flash('success', 'Keputusan dicabut. Pengajuan kembali menunggu.');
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
