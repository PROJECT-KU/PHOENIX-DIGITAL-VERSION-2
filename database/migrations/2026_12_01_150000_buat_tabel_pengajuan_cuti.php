<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Pengajuan cuti & izin karyawan.
 |
 | Satu tabel untuk keduanya. Bedanya cuti dan izin hanya pengelompokan di
 | layar; alurnya sama persis (diajukan → disetujui/ditolak), dan memisahkannya
 | jadi dua tabel berarti dua layar persetujuan, dua rekap, dan dua tempat yang
 | harus diubah tiap kali alurnya berubah.
 |
 | 'jenis' dan 'status' sengaja STRING, bukan ENUM. ENUM di MySQL menolak nilai
 | yang belum terdaftar, jadi menambah satu jenis cuti menuntut migrasi ALTER —
 | dan uji di SQLite tidak pernah menangkapnya karena SQLite mengabaikan ENUM.
 | Daftar nilainya dijaga App\Support\Cuti\JenisCuti, bukan skema.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_cuti', function (Blueprint $t) {
            $t->id();

            $t->foreignId('user_id')->constrained()->cascadeOnDelete();

            $t->string('jenis', 40);
            $t->date('tanggal_mulai');
            $t->date('tanggal_selesai');

            /*
             | Jumlah hari DISIMPAN, tapi bukan sumber kebenaran: saldo dihitung
             | ulang dari rentang tanggalnya (lihat SaldoCuti). Kolom ini untuk
             | ditampilkan di daftar tanpa menghitung ulang tiap baris.
             */
            $t->unsignedSmallInteger('jumlah_hari')->default(0);

            $t->text('alasan');
            $t->string('lampiran_path')->nullable();

            $t->string('status', 20)->default('diajukan');
            $t->text('catatan_admin')->nullable();

            $t->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('diputuskan_at')->nullable();

            $t->timestamps();

            // Nama indeks ditulis pendek & eksplisit: nama otomatis Laravel untuk
            // gabungan kolom di tabel ini melewati batas 64 huruf MySQL, dan
            // migrasinya berhenti di tengah — tabel terbuat, migrasi tak tercatat.
            $t->index(['user_id', 'status'], 'cuti_user_status');
            $t->index(['tanggal_mulai', 'tanggal_selesai'], 'cuti_rentang');
            $t->index('status', 'cuti_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_cuti');
    }
};
