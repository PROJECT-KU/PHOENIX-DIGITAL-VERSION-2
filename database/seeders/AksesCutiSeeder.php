<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Izin persetujuan cuti & izin karyawan.
 *
 *   php artisan db:seed --class=AksesCutiSeeder --force
 *
 * Membuat izin 'approve_cuti' di grup 'asthana', lalu memberikannya kepada
 * peran yang SUDAH memegang 'view_karyawan'. Alasannya: orang yang berwenang
 * melihat data karyawan adalah orang yang sama yang memutuskan cutinya, dan
 * tanpa pemberian otomatis ini layar persetujuan terbit dalam keadaan tidak
 * bisa dibuka siapa pun — termasuk pemilik — sampai ada yang menyadarinya.
 *
 * Mengajukan cuti TIDAK butuh izin apa pun: rutenya hanya 'auth', karena tiap
 * karyawan berhak mengajukan cuti untuk dirinya sendiri.
 *
 * Aman dijalankan berulang (firstOrCreate + syncWithoutDetaching).
 */
class AksesCutiSeeder extends Seeder
{
    public function run(): void
    {
        $approve = Permission::firstOrCreate(['name' => 'approve_cuti'], [
            'display_name' => 'Setujui Cuti & Izin',
            'group' => 'asthana',
            'description' => 'Menyetujui atau menolak pengajuan cuti dan izin karyawan.',
        ]);

        // Pastikan grupnya benar meski izinnya sudah ada lebih dulu.
        $approve->forceFill(['group' => 'asthana'])->save();

        $viewKaryawan = Permission::where('name', 'view_karyawan')->value('id');

        if (! $viewKaryawan) {
            return;
        }

        Role::whereHas('permissions', fn ($q) => $q->where('permissions.id', $viewKaryawan))
            ->get()
            ->each(fn (Role $r) => $r->permissions()->syncWithoutDetaching([$approve->id]));
    }
}
