<?php

/**
 * Perkakas bersama untuk uji layar Sewa Kendaraan di lemon.
 *
 * BUKAN berkas uji, dan itu yang penting: `require_once` ke sebuah berkas UJI
 * mendaftarkan ulang seluruh test()-nya di bawah berkas yang me-require, dan
 * itu sudah menggigit sekali di repo ini — KopPdfBerulangTest ikut merah di
 * suite penuh padahal hijau sendirian. Berkas tanpa test() tidak bisa
 * melakukannya.
 */

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

function jvAdmin(): User
{
    $role = Role::create(['name' => 'uji-jejak-'.uniqid(), 'description' => 'uji jejak vendor']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);
    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

/** Satu pesanan sewa secukupnya untuk membuka borang vendornya. */
function jvSewa(array $ubah = []): array
{
    return array_merge([
        'id' => 5, 'kode' => 'SW-0001', 'nama' => 'Budi', 'whatsapp' => '0812', 'email' => null,
        'kendaraan' => ['id' => 1, 'nama' => 'Avanza', 'transmisi' => 'Matic', 'sebutan' => 'Mobil',
            'kapasitas' => 6, 'kursi_total' => 7],
        'sopir_label' => 'Lepas kunci', 'operasional_label' => '-', 'satuan' => 'hari',
        'satuan_label' => 'Hari', 'durasi' => 2, 'durasi_label' => '2 hari',
        'tanggal_mulai' => '2026-09-01', 'jam_mulai' => '08:00', 'dengan_sopir' => false,
        'lokasi_antar' => 'Jogja', 'lokasi_kembali' => 'Jogja', 'tujuan' => null, 'luar_kota' => false,
        'tanggal_selesai' => '2026-09-03', 'jam_selesai' => '08:00', 'jadwal_selesai' => null,
        'terlambat' => false, 'terlambat_menit' => 0,
        'denda_keterlambatan_usulan' => 0, 'denda_kerusakan_usulan' => 0,
        'rincian_denda_kerusakan' => [], 'rincian_denda' => [],
        'diserahkan_pada' => null, 'dikembalikan_pada' => null,
        'kilometer_awal' => null, 'kilometer_akhir' => null,
        'bahan_bakar_awal' => null, 'bahan_bakar_akhir' => null,
        'jaminan' => null, 'berkas_jaminan' => null,
        'kondisi_awal' => [], 'kondisi_akhir' => [], 'kerusakan_baru' => [],
        'kondisi_unit_terkini' => [], 'estimasi_biaya' => 500000,
        'denda_keterlambatan' => 0, 'denda_kerusakan' => 0, 'denda_lain' => 0,
        'catatan_denda' => null, 'total_denda' => 0, 'total_tagihan' => 500000,
        'catatan' => null, 'status' => 'baru', 'status_label' => 'Baru',
        'dibuat_pada' => '2026-08-25T09:00:00+07:00',
    ], $ubah);
}

/**
 * Admin lengkap TANPA izin akses_orcha.
 *
 * Punya role dan EmployeeDetail — keduanya diperlukan, karena pengguna yang
 * kekurangan salah satunya dialihkan middleware LAIN lebih dulu (302), dan
 * penjaga izin yang mengujinya lolos hampa: ia tetap "merah" seandainya
 * izinnya dicabut dari rutenya, tetapi merah karena sebab yang berbeda.
 */
function jvAdminTanpaIzin(): User
{
    $role = Role::create(['name' => 'uji-tanpa-izin-'.uniqid(), 'description' => 'uji tanpa izin orcha']);

    $user = User::factory()->create(['role_id' => $role->id]);
    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}
