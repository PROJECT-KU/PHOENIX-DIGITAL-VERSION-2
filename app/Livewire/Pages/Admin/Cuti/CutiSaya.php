<?php

namespace App\Livewire\Pages\Admin\Cuti;

use App\Models\JejakCuti;
use App\Models\LampiranCuti;
use App\Models\PengajuanCuti;
use App\Models\User;
use App\Support\Cuti\JenisCuti;
use App\Support\Cuti\PeriksaPengajuan;
use App\Support\Cuti\SaldoCuti;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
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

    /**
     * Lampiran — SENARAI, bukan satu berkas.
     *
     * Satu pengajuan sakit wajar membawa beberapa: surat dokter, resep,
     * hasil lab, rujukan. Dengan satu properti tunggal, memilih berkas kedua
     * MENGGANTIKAN yang pertama tanpa galat apa pun — pemohon mengira
     * keduanya terkirim.
     */
    public array $lampiran = [];

    /** Batas banyaknya berkas per pengajuan. */
    public const MAKS_LAMPIRAN = 5;

    public bool $bukaForm = false;

    /** Id pengajuan yang sedang DIUBAH; null berarti membuat baru. */
    public ?int $ubahId = null;

    /** Siapa yang mengambil alih pekerjaan selama cuti. Opsional. */
    public string $pengganti_id = '';

    /** Sakit ini sambungan dari episode mana. Opsional, hanya untuk izin sakit. */
    public string $lanjutan_dari_id = '';

    /** 'saya' = pengajuan sendiri, 'tim' = yang menunggu keputusan saya. */
    public string $tab = 'saya';

    /** Pengajuan tim yang sedang dibuka keputusannya. */
    public ?int $pilihTim = null;

    public string $catatanTim = '';

    /**
     * Jenis apa saja yang BOLEH diajukan orang ini sekarang, beserta alasannya
     * bila tidak boleh.
     *
     * Dihitung sekali per render dan dipakai tiga tempat: mematikan pilihan di
     * daftar, memilih bawaan yang benar, dan mematikan tombol kirim. Spanduk
     * peringatan saja tidak menghentikan siapa pun — karyawan awam tetap
     * memilih "Cuti Tahunan" (bawaan lama), mengisi borangnya, menekan Kirim,
     * lalu ditolak. Yang menghentikan adalah pilihannya tidak bisa dipilih.
     *
     * @return array<string, array{boleh:bool, alasan:?string}>
     */
    public function izinJenis(): array
    {
        $user = Auth::user();
        $out = [];

        foreach (JenisCuti::kunci() as $kunci) {
            [$boleh, $alasan] = SaldoCuti::periksaJenis($user, $kunci);
            $out[$kunci] = ['boleh' => $boleh, 'alasan' => $alasan];
        }

        return $out;
    }

    /**
     * Jenis pertama yang benar-benar bisa dipakai orang ini.
     *
     * Dipakai sebagai bawaan borang, menggantikan 'tahunan' yang ditulis
     * tetap. Karyawan baru yang membuka borang langsung mendapat jenis yang
     * memang boleh ia ajukan, bukan yang pasti ditolak.
     */
    protected function jenisPertamaYangBoleh(array $izin): string
    {
        foreach ($izin as $kunci => $k) {
            if ($k['boleh']) {
                return $kunci;
            }
        }

        // Tidak mungkin tercapai: jenis izin tidak bersyarat masa kerja.
        return 'sakit';
    }

    public function render()
    {
        $user = Auth::user();
        $izinJenis = $this->izinJenis();

        return view('livewire.pages.admin.cuti.cuti-saya', [
            'saldo' => SaldoCuti::ringkas($user),
            'kelompok' => JenisCuti::perKelompok(),
            'izinJenis' => $izinJenis,

            // Jenis yang sedang dipilih boleh diajukan? Dipakai mematikan
            // tombol kirim beserta alasannya, bukan menolak sesudah ditekan.
            'bolehJenisIni' => $izinJenis[$this->jenis]['boleh'] ?? false,
            'alasanTolakJenis' => $izinJenis[$this->jenis]['alasan'] ?? null,
            'aturanTerpilih' => JenisCuti::aturan($this->jenis),
            'teksUpah' => JenisCuti::teksUpah($this->jenis),
            'rentangBaca' => $this->bacaRentang(),

            // Lampiran yang SUDAH tersimpan pada pengajuan yang sedang diubah —
            // dibedakan dari yang baru dipilih dan belum terkirim.
            'lampiranTersimpan' => $this->ubahId
                ? LampiranCuti::where('pengajuan_cuti_id', $this->ubahId)->orderBy('id')->get()
                : collect(),
            'daftar' => PengajuanCuti::with(['jejak.penulis', 'lampiran', 'pengganti'])
                ->where('user_id', $user->id)
                ->latest('tanggal_mulai')
                ->paginate(10),

            /*
             | Pengajuan anak buah yang menunggu keputusan orang ini.
             |
             | Atasan tidak butuh izin khusus: yang menjadikannya atasan adalah
             | data karyawan, bukan peran. Memberi izin tersendiri berarti tiap
             | pengangkatan atasan baru menuntut admin ingat memberinya izin —
             | dan selama lupa, pengajuan timnya menggantung tanpa ada yang tahu.
             */
            'daftarTim' => $this->tab === 'tim'
                ? PengajuanCuti::with(['user.detail', 'pengganti', 'lampiran'])
                    ->menungguAtasan($user->id)
                    ->orderBy('tanggal_mulai')
                    ->get()
                : collect(),

            'jumlahTim' => PengajuanCuti::menungguAtasan($user->id)->count(),

            /** Rekan untuk dipilih sebagai pengganti — selain diri sendiri. */
            'rekan' => $this->bukaForm
                ? User::whereHas('detail')->where('id', '!=', $user->id)
                    ->orderBy('name')->get(['id', 'name'])
                : collect(),

            /** Episode sakit sebelumnya milik sendiri, untuk disambungkan. */
            'sakitSebelumnya' => $this->bukaForm && $this->jenis === 'sakit'
                ? PengajuanCuti::where('user_id', $user->id)
                    ->where('jenis', 'sakit')
                    ->whereIn('status', ['diajukan', 'disetujui'])
                    ->when($this->ubahId, fn ($q) => $q->whereKeyNot($this->ubahId))
                    ->latest('tanggal_mulai')->limit(10)->get()
                : collect(),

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
        return $this->bacaRentang()['hari'];
    }

    /**
     * Pembacaan hidup atas tanggal yang sedang diketik.
     *
     * Memulangkan KEADAAN, bukan cuma angka: layar perlu membedakan "belum
     * diisi", "terbalik", dan "sudah terbaca" — tiga hal yang semuanya
     * berjumlah 0 hari tapi menuntut kalimat yang berbeda. Versi sebelumnya
     * hanya memulangkan int, jadi ketiganya tampil sebagai ketiadaan: tidak
     * ada apa pun di layar, dan pemohon tidak tahu apakah sistemnya membaca
     * tanggalnya atau tidak.
     *
     * @return array{keadaan:string, hari:int, mulai:?Carbon, selesai:?Carbon, rentang:?string}
     */
    public function bacaRentang(): array
    {
        $kosong = ['keadaan' => 'kosong', 'hari' => 0, 'mulai' => null, 'selesai' => null, 'rentang' => null];

        if (! $this->tanggal_mulai || ! $this->tanggal_selesai) {
            return $kosong;
        }

        try {
            $mulai = Carbon::parse($this->tanggal_mulai)->startOfDay();
            $selesai = Carbon::parse($this->tanggal_selesai)->startOfDay();
        } catch (\Throwable) {
            return $kosong;
        }

        if ($selesai->lt($mulai)) {
            return ['keadaan' => 'terbalik', 'hari' => 0, 'mulai' => $mulai, 'selesai' => $selesai, 'rentang' => null];
        }

        $hari = SaldoCuti::hitungHari($this->jenis, $mulai, $selesai);

        return [
            // 0 hari pada rentang yang sah berarti seluruhnya jatuh di akhir
            // pekan atau tanggal merah — itu jawaban, bukan ketiadaan jawaban.
            'keadaan' => $hari > 0 ? 'terbaca' : 'nol',
            'hari' => $hari,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'rentang' => $mulai->isSameDay($selesai)
                ? $mulai->locale('id')->translatedFormat('j F Y')
                : $mulai->locale('id')->translatedFormat('j M').' – '.$selesai->locale('id')->translatedFormat('j M Y'),
        ];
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
        $this->reset(['tanggal_mulai', 'tanggal_selesai', 'alasan', 'lampiran', 'ubahId',
            'pengganti_id', 'lanjutan_dari_id']);

        /*
         | Bawaan dipilih dari yang BOLEH, bukan 'tahunan' yang ditulis tetap.
         |
         | Karyawan yang masa kerjanya belum setahun dulu membuka borang dan
         | langsung mendapat "Cuti Tahunan" terpilih — satu-satunya jenis yang
         | pasti ditolak untuknya.
         */
        $izin = $this->izinJenis();

        if (! ($izin[$this->jenis]['boleh'] ?? false)) {
            $this->jenis = $this->jenisPertamaYangBoleh($izin);
        }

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
        $this->pengganti_id = (string) ($p->pengganti_id ?? '');
        $this->lanjutan_dari_id = (string) ($p->lanjutan_dari_id ?? '');
        $this->tanggal_mulai = $p->tanggal_mulai?->toDateString() ?? '';
        $this->tanggal_selesai = $p->tanggal_selesai?->toDateString() ?? '';
        $this->alasan = $p->alasan;
        $this->lampiran = [];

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
            'pengganti_id' => ['nullable', 'exists:users,id'],
            'lanjutan_dari_id' => ['nullable', 'exists:pengajuan_cuti,id'],
            /*
             | Saat MENGUBAH, lampiran tidak wajib diunggah ulang kalau yang
             | lama masih ada. Mewajibkannya berarti karyawan harus mencari
             | lagi surat dokter yang sudah dikirimnya hanya untuk membetulkan
             | satu tanggal.
             */
            /*
             | Dua aturan, bukan satu: senarainya sendiri, lalu tiap berkas
             | di dalamnya. Tanpa 'lampiran.*', Laravel memeriksa seluruh
             | senarai sebagai satu berkas dan tidak pernah menolak berkas
             | kedua yang kebesaran.
             */
            'lampiran' => [
                ($aturan && $aturan['lampiran'] && ! $this->lampiranLamaAda()) ? 'required' : 'nullable',
                'array', 'max:'.self::MAKS_LAMPIRAN,
            ],
            'lampiran.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'lampiran.max' => 'Maksimal '.self::MAKS_LAMPIRAN.' berkas per pengajuan.',
            'lampiran.*.max' => 'Tiap berkas maksimal 2 MB.',
            'lampiran.*.mimes' => 'Berkas harus PDF, JPG, atau PNG.',
        ], [
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'lampiran' => 'lampiran',
            'lampiran.*' => 'lampiran',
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
            'pengganti_id' => $this->pengganti_id !== '' ? (int) $this->pengganti_id : null,
            /*
             | Sambungan hanya berarti untuk izin sakit: hanya jenis itu yang
             | tahap upahnya bergantung pada lamanya cuti berjalan.
             */
            'lanjutan_dari_id' => $this->jenis === 'sakit' && $this->lanjutan_dari_id !== ''
                ? (int) $this->lanjutan_dari_id
                : null,
        ];

        if ($lama) {
            // Lampiran lama DIPERTAHANKAN bila tidak ada yang baru diunggah.
            $lama->update($isi);
            $this->simpanLampiran($lama);
            JejakCuti::catat($lama, 'diubah', ['isi' => 'Tanggal/keterangan diperbarui pemohon.']);
            $pesan = 'Pengajuan diperbarui. Masih menunggu keputusan.';
        } else {
            /*
             | Atasan DISALIN saat pengajuan dibuat, bukan dibaca ulang nanti.
             |
             | Struktur organisasi berubah. Kalau dibaca ulang, pengajuan lama
             | tiba-tiba "menunggu" orang yang baru menjabat bulan ini, dan
             | riwayat siapa menyetujui apa ikut tertulis ulang diam-diam.
             |
             | Yang tidak punya atasan langsung mulai di tahap HR: menahannya
             | di tahap yang tidak ada orangnya berarti pengajuannya tidak
             | akan pernah bisa diputuskan siapa pun.
             */
            $atasanId = $user->detail?->atasan_id;
            $isi['atasan_id'] = $atasanId;

            $baru = PengajuanCuti::create($isi);
            $baru->forceFill(['tahap' => $atasanId ? 'atasan' : 'hr'])->save();

            JejakCuti::catat($baru, 'diajukan', [
                'ke_status' => 'diajukan',
                'isi' => $atasanId
                    ? 'Menunggu persetujuan atasan.'
                    : 'Langsung ke HR (tidak punya atasan langsung).',
            ]);

            $this->simpanLampiran($baru);

            \App\Notifications\PengajuanCutiBaru::kirim($baru);

            $pesan = $atasanId
                ? 'Pengajuan terkirim. Menunggu persetujuan atasan Anda.'
                : 'Pengajuan terkirim. Menunggu persetujuan admin.';
        }

        $this->bukaForm = false;
        $this->ubahId = null;
        $this->reset(['tanggal_mulai', 'tanggal_selesai', 'alasan', 'lampiran',
            'pengganti_id', 'lanjutan_dari_id']);
        $this->resetPage();

        session()->flash('success', $pesan);
    }

    /** Pengajuan yang sedang diubah sudah punya lampiran? */
    protected function lampiranLamaAda(): bool
    {
        if (! $this->ubahId) {
            return false;
        }

        $p = PengajuanCuti::where('user_id', Auth::id())->find($this->ubahId);

        return $p ? $p->punyaLampiran() : false;
    }

    /**
     * Simpan berkas yang baru diunggah, MENAMBAH yang sudah ada.
     *
     * Menambah, bukan mengganti: pemohon yang menyusulkan satu hasil lab
     * tidak boleh kehilangan surat dokter yang sudah dikirim kemarin.
     * Menghapus satu-satu lewat tombol hapus di daftarnya.
     *
     * Cakram PRIVAT ('local'), bukan 'public': isinya surat dokter — data
     * kesehatan. Di cakram public ia bisa diunduh siapa pun yang tahu URL-nya
     * tanpa login, selamanya. Lihat BerkasPrivatController.
     */
    protected function simpanLampiran(PengajuanCuti $p): void
    {
        foreach ($this->lampiran as $berkas) {
            if (! $berkas) {
                continue;
            }

            $p->lampiran()->create([
                'jalur' => $berkas->store('cuti', 'local'),
                'nama_asli' => $berkas->getClientOriginalName(),
                'ukuran' => (int) $berkas->getSize(),
                'mime' => $berkas->getMimeType(),
            ]);
        }
    }

    /**
     * Hapus satu lampiran milik pengajuan yang masih menunggu.
     *
     * Hanya selama 'diajukan': berkas yang sudah jadi dasar keputusan tidak
     * boleh dicabut pemohonnya — admin menyetujui berdasarkan sesuatu yang
     * kemudian hilang.
     */
    public function hapusLampiran(int $id): void
    {
        $l = LampiranCuti::with('pengajuan')->find($id);

        if (! $l || $l->pengajuan?->user_id !== Auth::id()) {
            return;
        }

        if (! $l->pengajuan->bisaDibatalkan()) {
            session()->flash('error', 'Lampiran pengajuan yang sudah diputuskan tidak bisa dihapus.');

            return;
        }

        Storage::disk('local')->delete($l->jalur);
        $l->delete();

        session()->flash('success', 'Lampiran dihapus.');
    }

    /* ---------------------- KEPUTUSAN SEBAGAI ATASAN ---------------------- */

    public function bukaTim(int $id): void
    {
        $this->pilihTim = $id;
        $this->catatanTim = '';
        $this->resetValidation();
    }

    public function tutupTim(): void
    {
        $this->pilihTim = null;
        $this->catatanTim = '';
        $this->resetValidation();
    }

    /**
     * Ambil pengajuan yang BENAR-BENAR menunggu keputusan orang ini.
     *
     * Kepemilikannya diperiksa ulang di sini, bukan dipercayakan pada daftar
     * yang digambar: id-nya datang dari peramban dan bisa diganti siapa pun.
     */
    protected function ambilTim(int $id): ?PengajuanCuti
    {
        $p = PengajuanCuti::with('user')
            ->menungguAtasan((int) Auth::id())
            ->find($id);

        if (! $p) {
            $this->tutupTim();
            session()->flash('error', 'Pengajuan ini sudah tidak menunggu keputusan Anda.');
        }

        return $p;
    }

    public function setujuiTim(int $id): void
    {
        if (! $p = $this->ambilTim($id)) {
            return;
        }

        $p->setujuiAtasan(Auth::user(), $this->catatanTim !== '' ? $this->catatanTim : null);

        $this->tutupTim();
        session()->flash('success', 'Disetujui dan diteruskan ke HR.');
    }

    public function tolakTim(int $id): void
    {
        $this->validate(
            ['catatanTim' => ['required', 'string', 'min:5', 'max:1000']],
            ['catatanTim.required' => 'Tulis alasan penolakan supaya anggota tim Anda tahu sebabnya.'],
        );

        if (! $p = $this->ambilTim($id)) {
            return;
        }

        $p->tolak(Auth::user(), $this->catatanTim);

        $this->tutupTim();
        session()->flash('success', 'Pengajuan ditolak.');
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
