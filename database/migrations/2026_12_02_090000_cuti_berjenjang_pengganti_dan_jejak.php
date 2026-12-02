<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Persetujuan berjenjang, pengganti, sambungan sakit, dan jejak riwayat.
 |
 | Empat hal sekaligus karena keempatnya menyentuh tabel yang sama dan dirilis
 | bersama; memecahnya jadi empat migrasi hanya menambah empat langkah deploy
 | yang harus dijalankan berurutan tanpa menambah keamanan apa pun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_cuti', function (Blueprint $t) {
            /*
             | Atasan DISALIN saat pengajuan dibuat, bukan dibaca ulang dari
             | data karyawan tiap kali.
             |
             | Struktur organisasi berubah. Kalau atasannya dibaca ulang,
             | pengajuan tahun lalu tiba-tiba "menunggu" orang yang baru
             | menjabat bulan ini — dan riwayat siapa menyetujui apa ikut
             | tertulis ulang secara diam-diam.
             */
            $t->foreignId('atasan_id')->nullable()->after('user_id')
                ->constrained('users')->nullOnDelete();

            /*
             | Tahap yang sedang ditunggu selama status masih 'diajukan'.
             |
             | 'atasan' = menunggu atasan langsung.
             | 'hr'     = menunggu pemegang approve_cuti.
             |
             | Karyawan yang tidak punya atasan langsung mulai di 'hr';
             | menahannya di tahap yang tidak punya orangnya berarti
             | pengajuannya tidak akan pernah bisa diputuskan siapa pun.
             */
            $t->string('tahap', 10)->default('hr')->after('status');

            $t->timestamp('atasan_setuju_at')->nullable()->after('tahap');
            $t->foreignId('atasan_oleh')->nullable()->after('atasan_setuju_at')
                ->constrained('users')->nullOnDelete();

            /*
             | Benar bila tahap atasan dilewati oleh administrator.
             |
             | Dicatat, bukan didiamkan: "disetujui" yang melompati atasannya
             | dan "disetujui" yang melewati keduanya adalah dua hal berbeda,
             | dan yang pertama perlu bisa dijelaskan kalau ditanya.
             */
            $t->boolean('diambil_alih')->default(false)->after('atasan_oleh');

            /*
             | Siapa yang mengambil alih pekerjaannya selama cuti.
             |
             | Opsional: tidak semua cuti perlu pengganti, dan mewajibkannya
             | akan menghalangi izin sehari yang tidak menitipkan apa pun.
             */
            $t->foreignId('pengganti_id')->nullable()->after('alasan')
                ->constrained('users')->nullOnDelete();

            /*
             | Sambungan episode sakit.
             |
             | Tahap upah izin sakit (100/75/50/25%) dihitung dari lamanya satu
             | cuti berjalan. Sakit panjang yang diajukan per bulan akan selalu
             | terbaca sebagai "bulan ke-1" dan dibayar 100% selamanya. Dengan
             | penunjuk ini, episode lanjutan menghitung bulannya dari episode
             | PERTAMA dalam rantai.
             |
             | Disebut EKSPLISIT oleh yang mengajukan, bukan ditebak dari
             | kedekatan tanggal: menebak akan menyambungkan dua sakit yang
             | tidak berhubungan dan memotong upah orang tanpa dasar.
             */
            $t->foreignId('lanjutan_dari_id')->nullable()->after('lampiran_path')
                ->constrained('pengajuan_cuti')->nullOnDelete();

            $t->index(['tahap', 'status'], 'cuti_tahap_status');
            $t->index('atasan_id', 'cuti_atasan');
        });

        /*
         | Riwayat tiap pengajuan.
         |
         | Sebelum ini, satu-satunya jejak adalah kolom catatan_admin — yang
         | DITIMPA tiap kali keputusannya berubah. Mencabut persetujuan
         | menghapus catatan persetujuannya, jadi tidak ada lagi yang bisa
         | menjelaskan apa yang pernah terjadi pada cuti yang sudah terlanjur
         | dipakai orang untuk memesan tiket.
         |
         | Nama penulis DISALIN, tidak cuma user_id: akun bisa dihapus atau
         | namanya berubah, sementara riwayat justru harus terbaca apa adanya
         | bertahun kemudian.
         */
        Schema::create('pengajuan_cuti_jejak', function (Blueprint $t) {
            $t->id();

            $t->foreignId('pengajuan_cuti_id')->constrained('pengajuan_cuti')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('nama_penulis')->nullable();

            $t->string('jenis', 20);
            $t->string('dari_status', 20)->nullable();
            $t->string('ke_status', 20)->nullable();
            $t->text('isi')->nullable();

            $t->timestamps();

            $t->index('pengajuan_cuti_id', 'jejak_cuti_pengajuan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_cuti_jejak');

        Schema::table('pengajuan_cuti', function (Blueprint $t) {
            $t->dropConstrainedForeignKey('atasan_id');
            $t->dropConstrainedForeignKey('atasan_oleh');
            $t->dropConstrainedForeignKey('pengganti_id');
            $t->dropConstrainedForeignKey('lanjutan_dari_id');
            $t->dropColumn(['tahap', 'atasan_setuju_at', 'diambil_alih']);
        });
    }
};
