<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Lampiran pengajuan cuti — BANYAK berkas, bukan satu.
 |
 | Sebelumnya hanya ada kolom `lampiran_path` di pengajuan_cuti: satu jalur,
 | satu berkas. Memilih berkas kedua di borang tidak menambah, melainkan
 | MENGGANTIKAN yang pertama — dan tidak ada galat apa pun yang menandainya,
 | jadi pemohon mengira keduanya terkirim.
 |
 | Padahal satu pengajuan sakit wajar membawa beberapa: surat dokter, resep,
 | hasil lab, dan rujukan.
 |
 | Kolom lama DIBIARKAN. Baris yang sudah telanjur memakainya tetap terbaca —
 | menghapusnya berarti lampiran lama hilang tanpa bisa dikembalikan, dan
 | memindahkannya butuh perintah migrasi data yang bisa gagal separuh jalan.
 | Pembacanya menggabungkan keduanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_cuti_lampiran', function (Blueprint $t) {
            $t->id();

            $t->foreignId('pengajuan_cuti_id')
                ->constrained('pengajuan_cuti')
                ->cascadeOnDelete();

            $t->string('jalur');

            /*
             | Nama asli DISIMPAN. Berkas di cakram bernama acak (hasil store()),
             | dan tanpa nama aslinya admin menerima unduhan bernama
             | "9fK2x...pdf" — tidak bisa dibedakan satu sama lain saat ada
             | empat lampiran dalam satu pengajuan.
             */
            $t->string('nama_asli');
            $t->unsignedInteger('ukuran')->default(0);
            $t->string('mime', 100)->nullable();

            $t->timestamps();

            $t->index('pengajuan_cuti_id', 'lampiran_cuti_pengajuan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_cuti_lampiran');
    }
};
