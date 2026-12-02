<?php

use App\Models\EmployeeDetail;
use App\Models\PengajuanCuti;
use App\Models\User;
use App\Support\Cuti\JenisCuti;
use App\Support\Cuti\PotonganCuti;
use App\Support\Cuti\SaldoCuti;
use Illuminate\Support\Carbon;

/**
 * Mesin hitung cuti.
 *
 * Diuji lebih keras daripada layarnya, karena salahnya tidak kelihatan: saldo
 * yang meleset satu hari tidak memunculkan galat apa pun — ia hanya merugikan
 * seseorang, diam-diam, dan baru ketahuan saat karyawan menghitung sendiri.
 *
 * Aturan yang dipakai (ditetapkan pemilik 1 Des 2026): periode TAHUN KALENDER,
 * berhak setelah masa kerja genap 1 tahun, 12 hari langsung penuh, tahun
 * pertama diprorata, sisa hangus di 31 Desember.
 */
function karyawanCuti(?string $bergabung, string $nama = 'Karyawan Uji'): User
{
    $user = User::factory()->create(['name' => $nama, 'status' => 'active']);

    EmployeeDetail::create([
        'user_id' => $user->id,
        'jabatan' => 'Uji',
        'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01',
        'phone' => '081234567890',
        'alamat' => 'Yogyakarta',
        'tanggal_bergabung' => $bergabung,
    ]);

    return $user->fresh();
}

function ajukanCuti(User $user, string $jenis, string $mulai, string $selesai, string $status = 'disetujui'): PengajuanCuti
{
    $p = PengajuanCuti::create([
        'user_id' => $user->id,
        'jenis' => $jenis,
        'tanggal_mulai' => $mulai,
        'tanggal_selesai' => $selesai,
        'jumlah_hari' => SaldoCuti::hitungHari($jenis, Carbon::parse($mulai), Carbon::parse($selesai)),
        'alasan' => 'Uji',
    ]);

    $p->forceFill(['status' => $status])->save();

    return $p->fresh();
}

/* ------------------------------ SYARAT 1 TAHUN ----------------------------- */

test('belum genap satu tahun belum berhak cuti tahunan', function () {
    Carbon::setTestNow('2026-06-15');

    // Bergabung 6 bulan lalu.
    $user = karyawanCuti('2026-01-01');

    expect(SaldoCuti::sudahBerhak($user))->toBeFalse();
    expect(SaldoCuti::hak($user, 2026))->toBe(0);

    [$boleh, $alasan] = SaldoCuti::periksaJenis($user, 'tahunan');
    expect($boleh)->toBeFalse();
    expect($alasan)->toContain('belum genap 1 tahun');

    Carbon::setTestNow();
});

test('tepat genap satu tahun langsung berhak', function () {
    Carbon::setTestNow('2026-06-15');

    $user = karyawanCuti('2025-06-15');

    expect(SaldoCuti::sudahBerhak($user))->toBeTrue();
    expect(SaldoCuti::periksaJenis($user, 'tahunan')[0])->toBeTrue();

    Carbon::setTestNow();
});

/* --------------------------------- PRORATA --------------------------------- */

test('tahun pertama diprorata menurut bulan hari jadinya', function (string $bergabung, int $harapan) {
    Carbon::setTestNow('2026-12-01');

    expect(SaldoCuti::hak(karyawanCuti($bergabung), 2026))->toBe($harapan);

    Carbon::setTestNow();
})->with([
    // Hari jadi kerja ke-1 jatuh di Januari 2026 → setahun penuh tersisa.
    ['2025-01-10', 12],
    // Jatuh September 2026 → Sep, Okt, Nov, Des = 4 hari.
    ['2025-09-20', 4],
    // Jatuh Desember 2026 → tinggal Desember = 1 hari.
    ['2025-12-05', 1],
]);

test('tahun-tahun berikutnya penuh dua belas hari', function () {
    Carbon::setTestNow('2026-12-01');

    // Hari jadi ke-1 jatuh di 2024 — jauh sebelum 2026 dimulai.
    expect(SaldoCuti::hak(karyawanCuti('2023-09-20'), 2026))->toBe(12);

    Carbon::setTestNow();
});

test('hak tahun sebelum berhak tetap nol', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2025-09-20'); // berhak 20 Sep 2026

    expect(SaldoCuti::hak($user, 2025))->toBe(0);

    Carbon::setTestNow();
});

/* --------------------------------- SALDO ----------------------------------- */

test('cuti yang disetujui mengurangi sisa, akhir pekan tidak dihitung', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2024-01-01');

    // Sen 7 Des s/d Jum 11 Des 2026 = 5 hari kerja.
    ajukanCuti($user, 'tahunan', '2026-12-07', '2026-12-11');

    expect(SaldoCuti::terpakai($user, 2026))->toBe(5);
    expect(SaldoCuti::sisa($user, 2026))->toBe(7);

    Carbon::setTestNow();
});

test('akhir pekan di tengah rentang tidak ikut memotong jatah', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2024-01-01');

    // Jum 11 Des s/d Sen 14 Des: 4 hari kalender, tapi Sabtu & Minggu
    // di tengahnya bukan hari kerja — yang dipotong hanya 2.
    ajukanCuti($user, 'tahunan', '2026-12-11', '2026-12-14');

    expect(SaldoCuti::terpakai($user, 2026))->toBe(2);

    Carbon::setTestNow();
});

test('pengajuan yang masih menunggu ikut menahan sisa', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2024-01-01');

    ajukanCuti($user, 'tahunan', '2026-12-07', '2026-12-11', 'diajukan');

    // Belum disetujui, jadi belum "terpakai" — tapi tidak boleh bisa diajukan lagi.
    expect(SaldoCuti::terpakai($user, 2026))->toBe(0);
    expect(SaldoCuti::tertunda($user, 2026))->toBe(5);
    expect(SaldoCuti::sisa($user, 2026))->toBe(7);

    Carbon::setTestNow();
});

test('pengajuan yang ditolak atau dibatalkan tidak memotong apa pun', function (string $status) {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2024-01-01');
    ajukanCuti($user, 'tahunan', '2026-12-07', '2026-12-11', $status);

    expect(SaldoCuti::sisa($user, 2026))->toBe(12);

    Carbon::setTestNow();
})->with(['ditolak', 'dibatalkan']);

test('cuti yang melintasi pergantian tahun dibagi ke tahunnya masing-masing', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2024-01-01');

    // Sen 28 Des 2026 s/d Jum 1 Jan 2027.
    // 2026: Sen 28, Sel 29, Rab 30, Kam 31 = 4 hari kerja.
    // 2027: Jum 1 Januari = Tahun Baru, hari libur nasional — TIDAK dihitung,
    //       jadi tahun 2027 tidak terpotong sama sekali oleh cuti ini.
    ajukanCuti($user, 'tahunan', '2026-12-28', '2027-01-01');

    expect(SaldoCuti::terpakai($user, 2026))->toBe(4);
    expect(SaldoCuti::terpakai($user, 2027))->toBe(0);

    Carbon::setTestNow();
});

test('jenis yang tidak memotong jatah tidak menyentuh saldo tahunan', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2024-01-01');

    ajukanCuti($user, 'menikah', '2026-12-07', '2026-12-09');
    ajukanCuti($user, 'sakit', '2026-12-14', '2026-12-18');

    expect(SaldoCuti::sisa($user, 2026))->toBe(12);

    Carbon::setTestNow();
});

test('cuti bersama memotong jatah tahunan', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2024-01-01');
    ajukanCuti($user, 'bersama', '2026-12-07', '2026-12-08');

    expect(SaldoCuti::sisa($user, 2026))->toBe(10);

    Carbon::setTestNow();
});

/* ------------------------------- CUTI BESAR -------------------------------- */

test('cuti besar ditolak sebelum masa kerja lima tahun', function () {
    Carbon::setTestNow('2026-12-01');

    [$boleh, $alasan] = SaldoCuti::periksaJenis(karyawanCuti('2023-01-01'), 'besar');

    expect($boleh)->toBeFalse();
    expect($alasan)->toContain('5 tahun');

    Carbon::setTestNow();
});

test('cuti besar boleh sekali per siklus lima tahun', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2020-01-01'); // masa kerja ~6 tahun 11 bulan

    expect(SaldoCuti::periksaJenis($user, 'besar')[0])->toBeTrue();

    ajukanCuti($user, 'besar', '2026-03-02', '2026-03-31');

    [$boleh, $alasan] = SaldoCuti::periksaJenis($user, 'besar');
    expect($boleh)->toBeFalse();
    expect($alasan)->toContain('siklus ini sudah pernah');

    Carbon::setTestNow();
});

/* --------------------------------- UPAH ------------------------------------ */

test('persentase upah izin sakit turun bertahap', function (int $bulanKe, int $persen) {
    expect(JenisCuti::persenUpah('sakit', $bulanKe))->toBe($persen);
})->with([
    [1, 100], [4, 100],
    [5, 75], [8, 75],
    [9, 50], [12, 50],
    [13, 25], [30, 25],
]);

test('perpanjangan cuti melahirkan turun ke tujuh puluh lima persen di bulan kelima', function (int $bulanKe, int $persen) {
    expect(JenisCuti::persenUpah('melahirkan', $bulanKe))->toBe($persen);
})->with([[1, 100], [3, 100], [4, 100], [5, 75], [6, 75]]);

test('jenis tanpa tahap selalu seratus persen', function () {
    foreach (['tahunan', 'besar', 'haid', 'menikah', 'duka_serumah'] as $jenis) {
        expect(JenisCuti::persenUpah($jenis, 1))->toBe(100);
        expect(JenisCuti::persenUpah($jenis, 99))->toBe(100);
    }
});

/* ---------------------------- SAMBUNGAN KE GAJI ---------------------------- */

test('cuti berupah penuh tidak memotong gaji sama sekali', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2024-01-01');
    ajukanCuti($user, 'tahunan', '2026-11-23', '2026-11-27');

    $hasil = PotonganCuti::untukPeriode($user->id, 12, 2026, 5_000_000);

    expect($hasil['potongan'])->toBe(0);
    expect($hasil['rincian'])->toBe([]);

    Carbon::setTestNow();
});

test('sakit bulan kelima memotong seperempat gaji pokok untuk hari yang terkena', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2020-01-01');

    /*
     | Sakit mulai 1 Juli 2026 dan berlanjut. Periode gaji Desember 2026 =
     | 21 Nov s/d 20 Des. Pada rentang itu cuti sudah berjalan 143–172 hari,
     | yaitu bulan ke-5 dan ke-6 → 75% upah, jadi 25% dipotong.
     */
    ajukanCuti($user, 'sakit', '2026-07-01', '2026-12-31');

    $gajiPokok = 5_000_000;
    $hasil = PotonganCuti::untukPeriode($user->id, 12, 2026, $gajiPokok);

    expect($hasil['potongan'])->toBeGreaterThan(0);
    expect($hasil['hari'])->toBeGreaterThan(0);

    // Seluruh hari kerja periode ini terkena, jadi potongannya tepat 25%.
    expect($hasil['potongan'])->toBe((int) round($gajiPokok * 0.25));
    expect($hasil['rincian'][0]['jenis'])->toBe('Izin Sakit');

    Carbon::setTestNow();
});

test('sakit empat bulan pertama belum memotong gaji', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2020-01-01');

    // Mulai 1 Des 2026: sepanjang periode gaji Desember masih bulan ke-1.
    ajukanCuti($user, 'sakit', '2026-12-01', '2026-12-20');

    expect(PotonganCuti::untukPeriode($user->id, 12, 2026, 5_000_000)['potongan'])->toBe(0);

    Carbon::setTestNow();
});

test('pengajuan yang belum disetujui tidak memotong gaji', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2020-01-01');
    ajukanCuti($user, 'sakit', '2026-07-01', '2026-12-31', 'diajukan');

    expect(PotonganCuti::untukPeriode($user->id, 12, 2026, 5_000_000)['potongan'])->toBe(0);

    Carbon::setTestNow();
});

test('gaji pokok nol tidak pernah menghasilkan potongan', function () {
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2020-01-01');
    ajukanCuti($user, 'sakit', '2026-07-01', '2026-12-31');

    expect(PotonganCuti::untukPeriode($user->id, 12, 2026, 0)['potongan'])->toBe(0);

    Carbon::setTestNow();
});

/* ------------------------------ HARI LIBUR --------------------------------- */

/*
 | Hari libur tidak memotong jatah.
 |
 | Sebelum ini cuti 3 hari yang menabrak tanggal merah tetap memotong 3 hari,
 | padahal kalender di layar sebelah sudah menandainya merah. Dua layar yang
 | bercerita beda soal hari yang sama, tanpa galat apa pun.
 */
test('hari libur nasional tidak memotong jatah cuti', function () {
    \App\Support\Cuti\HariTidakKerja::lupakan();
    Carbon::setTestNow('2026-07-01');

    $user = karyawanCuti('2024-01-01');

    // Kam 13 s/d Sen 17 Agustus 2026. Hari kerjanya Kam 13, Jum 14, Sen 17 —
    // tapi 17 Agustus HUT Kemerdekaan, jadi yang terpotong hanya 2.
    ajukanCuti($user, 'tahunan', '2026-08-13', '2026-08-17');

    expect(SaldoCuti::terpakai($user, 2026))->toBe(2);

    Carbon::setTestNow();
});

test('hari peringatan tetap hari kerja dan tetap memotong', function () {
    \App\Support\Cuti\HariTidakKerja::lupakan();
    Carbon::setTestNow('2026-04-01');

    $user = karyawanCuti('2024-01-01');

    // 21 April 2026 Hari Kartini — hari PERINGATAN, bukan tanggal merah.
    // Orang tetap masuk, jadi cuti di hari itu tetap memotong jatah.
    ajukanCuti($user, 'tahunan', '2026-04-21', '2026-04-21');

    expect(SaldoCuti::terpakai($user, 2026))->toBe(1);

    Carbon::setTestNow();
});

test('libur yang ditetapkan perusahaan di kalender ikut dikecualikan', function () {
    \App\Support\Cuti\HariTidakKerja::lupakan();
    Carbon::setTestNow('2026-03-01');

    $user = karyawanCuti('2024-01-01');

    // Rab 18 s/d Jum 20 Maret 2026 = 3 hari kerja.
    ajukanCuti($user, 'tahunan', '2026-03-18', '2026-03-20');
    expect(SaldoCuti::terpakai($user, 2026))->toBe(3);

    // Admin menandai 19 Maret sebagai Libur di Kalender Kegiatan (mis. SKB
    // yang belum masuk daftar tetap). Jatahnya harus ikut menyesuaikan.
    \App\Models\Kegiatan::create([
        'judul' => 'Cuti Bersama Nyepi',
        'jenis' => 'libur',
        'mulai' => '2026-03-19 00:00:00',
        'selesai' => '2026-03-19 23:59:59',
        'seharian' => true,
        'dibuat_oleh' => $user->id,
    ]);

    \App\Support\Cuti\HariTidakKerja::lupakan();

    expect(SaldoCuti::terpakai($user, 2026))->toBe(2);

    Carbon::setTestNow();
});

test('jenis bersatuan kalender tetap menghitung hari libur', function () {
    \App\Support\Cuti\HariTidakKerja::lupakan();
    Carbon::setTestNow('2026-08-01');

    $user = karyawanCuti('2024-01-01');

    // Cuti melahirkan dihitung KALENDER: 90 hari berarti 90 hari, termasuk
    // akhir pekan dan tanggal merah. Memang begitu bunyi aturannya.
    expect(SaldoCuti::hitungHari('melahirkan',
        Carbon::parse('2026-08-15'), Carbon::parse('2026-08-21')))->toBe(7);

    Carbon::setTestNow();
});

/* --------------------------- SAKIT BERSAMBUNG ------------------------------ */

test('episode sakit lanjutan menghitung bulannya dari episode pertama', function () {
    \App\Support\Cuti\HariTidakKerja::lupakan();
    Carbon::setTestNow('2026-12-01');

    $user = karyawanCuti('2020-01-01');

    // Episode pertama: Juli–November. Diajukan terpisah, bukan satu rentang.
    $pertama = ajukanCuti($user, 'sakit', '2026-07-01', '2026-11-20');

    // Episode kedua menyambung yang pertama.
    $kedua = ajukanCuti($user, 'sakit', '2026-11-23', '2026-12-31');
    $kedua->forceFill(['lanjutan_dari_id' => $pertama->id])->save();

    // Tanpa sambungan, episode kedua akan terbaca "bulan ke-1" dan dibayar
    // 100% — sakit sepuluh bulan yang diajukan per bulan tidak akan pernah
    // turun ke 75%. Dengan sambungan, bulannya dihitung dari 1 Juli.
    $hasil = \App\Support\Cuti\PotonganCuti::untukPeriode($user->id, 12, 2026, 5_000_000);

    expect($hasil['potongan'])->toBeGreaterThan(0);

    Carbon::setTestNow();
});
