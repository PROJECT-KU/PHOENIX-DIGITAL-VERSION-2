<?php

namespace App\Support\Cuti;

use App\Models\PengajuanCuti;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Perhitungan hak & saldo cuti — satu tempat, dipakai borang maupun validasi.
 *
 * Aturan yang dipakai (ditetapkan pemilik, 1 Des 2026):
 *
 *   • Periode   TAHUN KALENDER (1 Jan – 31 Des).
 *   • Syarat    Baru berhak setelah masa kerja GENAP 1 TAHUN.
 *   • Jumlah    12 hari kerja, langsung penuh begitu syaratnya terlampaui.
 *   • Tahun 1   DIPRORATA. Yang hari jadinya jatuh di bulan September tidak
 *               boleh dapat 12 hari untuk sisa 4 bulan; ia dapat 4.
 *   • Sisa      HANGUS di 31 Desember.
 *
 * Yang dijaga ketat di sini, karena salahnya tidak kelihatan sampai ada yang
 * dirugikan:
 *
 * 1. Pengajuan yang MASIH MENUNGGU ikut mengurangi sisa. Tanpa itu, karyawan
 *    bisa mengajukan 12 hari tiga kali berturut-turut sebelum satu pun
 *    disetujui, dan saldonya baru minus setelah admin menyetujui ketiganya.
 *
 * 2. Pengajuan yang MELINTASI pergantian tahun dihitung per hari ke tahunnya
 *    masing-masing. Cuti 28 Des–3 Jan bukan milik satu tahun saja; menaruh
 *    semuanya di tahun tanggal mulai membuat jatah tahun berikutnya
 *    terpotong diam-diam — atau tidak terpotong sama sekali.
 *
 * Hari kerja TIDAK termasuk akhir pekan, hari libur nasional, dan libur yang
 * ditetapkan perusahaan di Kalender Kegiatan — lihat HariTidakKerja.
 */
class SaldoCuti
{
    public const JATAH_SETAHUN = 12;

    /** Tanggal karyawan mulai berhak cuti tahunan: mulai kerja + 1 tahun. */
    public static function tanggalBerhak(User $user): ?Carbon
    {
        $mulai = $user->detail?->tanggalMulaiKerja();

        return $mulai ? $mulai->copy()->addYear()->startOfDay() : null;
    }

    /** Sudah lewat masa kerja 1 tahun? */
    public static function sudahBerhak(User $user): bool
    {
        $berhak = self::tanggalBerhak($user);

        return $berhak !== null && $berhak->lte(now()->startOfDay());
    }

    /**
     * Hak cuti tahunan untuk satu tahun kalender.
     *
     * 0 bila hari jadi kerja ke-1 belum terlampaui sepanjang tahun itu;
     * 12 bila sudah terlampaui sebelum tahun itu dimulai; selebihnya
     * diprorata sebanyak bulan tersisa, termasuk bulan hari jadinya.
     */
    public static function hak(User $user, ?int $tahun = null): int
    {
        $tahun ??= (int) now()->year;
        $berhak = self::tanggalBerhak($user);

        if (! $berhak) {
            return 0;
        }

        if ($berhak->year > $tahun) {
            return 0;
        }

        if ($berhak->year < $tahun) {
            return self::JATAH_SETAHUN;
        }

        // Hari jadinya jatuh DI DALAM tahun ini: sisa bulan, bulan itu ikut.
        return self::JATAH_SETAHUN + 1 - $berhak->month;
    }

    /** Hari yang sudah DISETUJUI dan memotong jatah tahunan, pada tahun itu. */
    public static function terpakai(User $user, ?int $tahun = null): int
    {
        return self::hitungPemotong($user, $tahun ?? (int) now()->year, ['disetujui']);
    }

    /** Hari yang MASIH MENUNGGU keputusan — ikut menahan saldo. */
    public static function tertunda(User $user, ?int $tahun = null): int
    {
        return self::hitungPemotong($user, $tahun ?? (int) now()->year, ['diajukan']);
    }

    /** Sisa yang benar-benar bisa dipakai: hak − disetujui − menunggu. */
    public static function sisa(User $user, ?int $tahun = null): int
    {
        $tahun ??= (int) now()->year;

        return max(0, self::hak($user, $tahun)
            - self::terpakai($user, $tahun)
            - self::tertunda($user, $tahun));
    }

    /** Ringkasan untuk ditampilkan di layar karyawan. */
    public static function ringkas(User $user, ?int $tahun = null): array
    {
        $tahun ??= (int) now()->year;

        return [
            'tahun' => $tahun,
            'hak' => self::hak($user, $tahun),
            'terpakai' => self::terpakai($user, $tahun),
            'tertunda' => self::tertunda($user, $tahun),
            'sisa' => self::sisa($user, $tahun),
            'berhak' => self::sudahBerhak($user),
            'tanggal_berhak' => self::tanggalBerhak($user),
        ];
    }

    /**
     * Cuti besar: 30 hari kalender setiap 5 tahun masa kerja, sekali per siklus.
     *
     * Memulangkan [boleh, alasan]. Alasannya ikut dipulangkan supaya layar
     * bisa menerangkan penolakannya, bukan sekadar mematikan tombol.
     */
    public static function periksaCutiBesar(User $user): array
    {
        $mulai = $user->detail?->tanggalMulaiKerja();

        if (! $mulai) {
            return [false, 'Tanggal bergabung belum diisi di data karyawan.'];
        }

        $siklus = (int) floor($mulai->diffInMonths(now()) / 60);

        if ($siklus < 1) {
            return [false, 'Cuti besar baru bisa diambil setelah masa kerja 5 tahun.'];
        }

        // Jendela siklus berjalan, dihitung dari tanggal bergabung.
        $awal = $mulai->copy()->addYears($siklus * 5);
        $akhir = $awal->copy()->addYears(5);

        $sudah = PengajuanCuti::where('user_id', $user->id)
            ->where('jenis', 'besar')
            ->whereIn('status', ['diajukan', 'disetujui'])
            ->whereBetween('tanggal_mulai', [$awal->toDateString(), $akhir->toDateString()])
            ->exists();

        if ($sudah) {
            return [false, 'Cuti besar untuk siklus ini sudah pernah diajukan atau diambil.'];
        }

        return [true, null];
    }

    /**
     * Boleh tidaknya satu jenis diajukan oleh orang ini SEKARANG.
     *
     * Dipakai dua kali: mematikan pilihan di borang, dan memeriksa ulang saat
     * disimpan. Pemeriksaan di borang saja tidak cukup — nilai <select> bisa
     * diubah siapa pun dari peramban.
     */
    public static function periksaJenis(User $user, string $jenis): array
    {
        $aturan = JenisCuti::aturan($jenis);

        if (! $aturan) {
            return [false, 'Jenis cuti tidak dikenal.'];
        }

        if ($jenis === 'besar') {
            return self::periksaCutiBesar($user);
        }

        if ($aturan['masa'] > 0) {
            $mulai = $user->detail?->tanggalMulaiKerja();

            if (! $mulai) {
                return [false, 'Tanggal bergabung belum diisi di data karyawan. Hubungi admin.'];
            }

            if ($mulai->diffInMonths(now()) < $aturan['masa']) {
                $berhak = self::tanggalBerhak($user);

                return [false, 'Masa kerja belum genap 1 tahun. '
                    .($berhak ? 'Bisa dipakai mulai '.$berhak->locale('id')->translatedFormat('j F Y').'.' : '')];
            }
        }

        return [true, null];
    }

    /**
     * Jumlah hari sebuah rentang, menurut satuan jenisnya.
     *
     * Untuk jenis bersatuan 'kerja', akhir pekan DAN hari libur tidak dihitung:
     * cuti 3 hari yang menabrak tanggal merah tidak boleh memotong 3 hari
     * jatah, sementara kalender di layar sebelah menandainya merah.
     *
     * Jenis bersatuan 'kalender' (melahirkan, keguguran, cuti besar) menghitung
     * semua hari apa adanya — memang begitu bunyi aturannya.
     */
    public static function hitungHari(string $jenis, Carbon $mulai, Carbon $selesai, ?int $tahun = null): int
    {
        $satuan = JenisCuti::aturan($jenis)['satuan'] ?? 'kerja';
        $libur = $satuan === 'kerja' ? HariTidakKerja::pada($mulai, $selesai) : [];
        $jumlah = 0;

        for ($hari = $mulai->copy()->startOfDay(); $hari->lte($selesai); $hari->addDay()) {
            if ($tahun !== null && $hari->year !== $tahun) {
                continue;
            }

            if ($satuan === 'kerja' && ($hari->isWeekend() || isset($libur[$hari->toDateString()]))) {
                continue;
            }

            $jumlah++;
        }

        return $jumlah;
    }

    /**
     * Total hari pemotong saldo pada satu tahun, untuk status tertentu.
     *
     * Dihitung ULANG dari rentang tanggalnya, bukan dibaca dari kolom
     * jumlah_hari — supaya pengajuan yang melintasi tahun jatuh ke tahun yang
     * benar, bukan seluruhnya ke tahun tanggal mulainya.
     */
    protected static function hitungPemotong(User $user, int $tahun, array $status): int
    {
        $jenisPemotong = array_keys(array_filter(
            JenisCuti::ATURAN,
            fn ($a) => $a['potong']
        ));

        return PengajuanCuti::where('user_id', $user->id)
            ->whereIn('jenis', $jenisPemotong)
            ->whereIn('status', $status)
            ->where('tanggal_selesai', '>=', Carbon::create($tahun, 1, 1)->toDateString())
            ->where('tanggal_mulai', '<=', Carbon::create($tahun, 12, 31)->toDateString())
            ->get()
            ->sum(fn (PengajuanCuti $p) => self::hitungHari(
                $p->jenis,
                Carbon::parse($p->tanggal_mulai),
                Carbon::parse($p->tanggal_selesai),
                $tahun
            ));
    }
}
