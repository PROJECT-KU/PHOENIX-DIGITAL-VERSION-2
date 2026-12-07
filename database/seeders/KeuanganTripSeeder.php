<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

/**
 * Izin melihat laporan keuangan trip Orcha.
 *
 * Dipisah dari PermissionSeeder supaya aman dijalankan di server yang datanya
 * sudah ada — memakai firstOrCreate, jadi tidak menggandakan baris bila
 * dijalankan dua kali.
 *
 *   php artisan db:seed --class=KeuanganTripSeeder
 *
 * Setelah itu berikan izinnya lewat Akun → Role → Permission, HANYA kepada
 * role bagian keuangan. Izin ini membuka angka untung perusahaan per trip
 * dan seluruhnya; 'akses_orcha' saja tidak cukup untuk membukanya.
 */
class KeuanganTripSeeder extends Seeder
{
    public function run(): void
    {
        Permission::firstOrCreate(
            ['name' => 'view_orcha_keuangan_trip'],
            [
                'name' => 'view_orcha_keuangan_trip',
                'display_name' => 'Lihat Keuangan Trip Orcha',
                'group' => 'orcha',
                'description' => 'Dapat membuka laporan keuangan trip: untung rencana vs nyata, pemasukan lain, pengeluaran vendor, dan peserta yang benar-benar mendaftar. Berikan hanya kepada bagian keuangan',
            ],
        );
    }
}
