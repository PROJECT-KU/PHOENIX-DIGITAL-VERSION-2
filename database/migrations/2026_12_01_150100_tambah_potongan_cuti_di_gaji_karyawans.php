<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Potongan upah akibat cuti berupah sebagian.
 |
 | Hampir semua cuti dibayar 100% dan kolom ini tetap 0. Yang tidak: izin sakit
 | panjang (bulan 5–8 75%, 9–12 50%, 13 dst 25%) dan perpanjangan cuti
 | melahirkan (bulan 5–6 75%).
 |
 | Kolom TERPISAH, bukan ditambahkan ke 'potongan' yang sudah ada. Alasannya
 | slip gaji: karyawan yang gajinya berkurang harus bisa melihat BERAPA yang
 | dipotong karena cuti dan berapa karena hal lain. Dicampur jadi satu angka,
 | satu-satunya jalan menjelaskannya adalah menghitung ulang dengan tangan.
 |
 | Default 0 dan nullable=false: baris gaji lama tidak berubah artinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gaji_karyawans', function (Blueprint $t) {
            $t->decimal('potongan_cuti', 15, 2)->default(0)->after('potongan_pinjaman');
        });
    }

    public function down(): void
    {
        Schema::table('gaji_karyawans', function (Blueprint $t) {
            $t->dropColumn('potongan_cuti');
        });
    }
};
