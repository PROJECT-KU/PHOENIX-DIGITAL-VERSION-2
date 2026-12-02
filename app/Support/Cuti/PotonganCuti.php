<?php

namespace App\Support\Cuti;

use App\Models\PengajuanCuti;
use App\Support\PeriodeGaji;
use Illuminate\Support\Carbon;

/**
 * Sambungan cuti ke GAJI: berapa upah yang dipotong pada satu periode gaji.
 *
 * Hampir semua cuti dibayar 100% dan tidak memotong apa pun. Dua yang paling
 * panjang justru tidak:
 *
 *   Izin sakit            4 bulan pertama 100%, bulan 5–8 75%,
 *                         bulan 9–12 50%, bulan 13 dst 25%.
 *   Cuti melahirkan       bulan 1–4 100%, bulan 5–6 75%.
 *
 * Tanpa sambungan ini, karyawan yang sakit sepuluh bulan tetap dibayar penuh
 * sepuluh bulan. Tidak ada galat yang menandainya — yang menemukannya audit,
 * bertahun kemudian, saat uangnya sudah tidak bisa ditarik kembali.
 *
 * CARA MENGHITUNG, dan kenapa begini:
 *
 * • Periode yang dipakai PERIODE GAJI (21 bulan lalu s/d 20 bulan ini), bukan
 *   bulan kalender — sama dengan presensi dan lembur. Memakai bulan kalender
 *   membuat potongan jatuh di periode yang berbeda dari hari kerjanya.
 *
 * • Pembaginya HARI KERJA (Senin–Jumat) dalam periode itu, dan yang dipotong
 *   juga hanya hari kerja. Dengan begitu cuti sebulan penuh berupah 75%
 *   memotong tepat 25% gaji pokok — berapa pun jumlah akhir pekan di bulan itu.
 *
 * • "Bulan ke berapa" dihitung dari tanggal mulai cuti itu sendiri, 30 hari per
 *   bulan. Jadi tahap upahnya mengikuti lamanya SATU cuti berjalan, bukan
 *   tanggal di kalender.
 *
 * Hari libur nasional dan libur perusahaan TIDAK dipotong — lihat
 * HariTidakKerja; hari itu memang bukan hari kerja, jadi tidak ada upah
 * harian yang berkurang karenanya.
 *
 * Sakit yang terputus-putus disambungkan lewat kolom 'lanjutan_dari_id':
 * episode lanjutan menghitung bulannya dari episode PERTAMA dalam rantai,
 * bukan dari dirinya sendiri. Tanpa itu sakit sepuluh bulan yang diajukan
 * per bulan akan selalu terbaca "bulan ke-1" dan dibayar 100% selamanya.
 */
class PotonganCuti
{
    /**
     * @return array{potongan:int, hari:int, rincian:array<int,array>}
     */
    public static function untukPeriode(int $userId, int $bulan, int $tahun, int $gajiPokok): array
    {
        $kosong = ['potongan' => 0, 'hari' => 0, 'rincian' => []];

        if ($gajiPokok <= 0) {
            return $kosong;
        }

        $awal = PeriodeGaji::mulai($bulan, $tahun);
        $akhir = PeriodeGaji::akhir($bulan, $tahun);

        $hariKerjaPeriode = self::hariKerja($awal, $akhir);

        if ($hariKerjaPeriode === 0) {
            return $kosong;
        }

        $upahSehari = $gajiPokok / $hariKerjaPeriode;

        $pengajuan = PengajuanCuti::where('user_id', $userId)
            ->where('status', 'disetujui')
            ->berlakuPada($awal, $akhir)
            ->get();

        $potongan = 0.0;
        $hariTerpotong = 0;
        $rincian = [];

        foreach ($pengajuan as $p) {
            if (! JenisCuti::upahBertingkat($p->jenis)) {
                continue; // dibayar 100% — tidak ada yang dipotong.
            }

            // Tahap upah dihitung dari episode PERTAMA dalam rantai, bukan
            // dari episode ini. Lihat catatan di kepala kelas.
            $mulaiCuti = Carbon::parse($p->awalRantai())->startOfDay();
            $dariHari = $mulaiCuti->copy()->max($awal->copy()->startOfDay());
            $sampaiHari = Carbon::parse($p->tanggal_selesai)->endOfDay()->min($akhir);

            $potonganIni = 0.0;
            $hariIni = 0;
            $persenTerpakai = [];

            $libur = HariTidakKerja::pada($dariHari, $sampaiHari);

            for ($hari = $dariHari->copy(); $hari->lte($sampaiHari); $hari->addDay()) {
                // Hari libur tidak dipotong: memang bukan hari kerja, jadi
                // tidak ada upah harian yang berkurang karenanya.
                if ($hari->isWeekend() || isset($libur[$hari->toDateString()])) {
                    continue;
                }

                $bulanKe = (int) floor($mulaiCuti->diffInDays($hari) / 30) + 1;
                $persen = JenisCuti::persenUpah($p->jenis, $bulanKe);

                if ($persen >= 100) {
                    continue;
                }

                $potonganIni += $upahSehari * (100 - $persen) / 100;
                $hariIni++;
                $persenTerpakai[$persen] = ($persenTerpakai[$persen] ?? 0) + 1;
            }

            if ($hariIni === 0) {
                continue;
            }

            krsort($persenTerpakai);

            $potongan += $potonganIni;
            $hariTerpotong += $hariIni;

            $rincian[] = [
                'id' => $p->id,
                'jenis' => JenisCuti::label($p->jenis),
                'rentang' => $p->rentang,
                'hari' => $hariIni,
                'tahap' => collect($persenTerpakai)
                    ->map(fn ($n, $persen) => $n.' hari × '.$persen.'%')
                    ->values()->all(),
                'potongan' => (int) round($potonganIni),
            ];
        }

        return [
            'potongan' => (int) round($potongan),
            'hari' => $hariTerpotong,
            'rincian' => $rincian,
        ];
    }

    /**
     * Jumlah hari kerja dalam satu rentang — pembagi upah harian.
     *
     * Hari libur ikut dikeluarkan, sama seperti saat memotong. Kalau
     * pembaginya memakai definisi yang berbeda dari yang dipotong, cuti
     * sebulan penuh berupah 75% tidak lagi memotong tepat 25%.
     */
    public static function hariKerja(Carbon $awal, Carbon $akhir): int
    {
        $libur = HariTidakKerja::pada($awal, $akhir);
        $n = 0;

        for ($h = $awal->copy()->startOfDay(); $h->lte($akhir); $h->addDay()) {
            if (! $h->isWeekend() && ! isset($libur[$h->toDateString()])) {
                $n++;
            }
        }

        return $n;
    }
}
