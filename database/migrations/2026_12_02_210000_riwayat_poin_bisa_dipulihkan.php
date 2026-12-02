<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Baris riwayat poin yang DIPULIHKAN dari pesanan lama.
 |
 | 24 pesanan (1 Sep – 2 Des 2026, Rp 92.500) menyimpan potongan poin tanpa
 | rinciannya: kolom poin tidak terdaftar di Order::$fillable sehingga dibuang
 | diam-diam. Rinciannya diisikan belakangan dari selisih yang tersisa di
 | total_discount, yang semuanya kelipatan tepat Rp 500 — tarif satu poin.
 |
 | DUA hal yang membuat baris pulihan berbeda dari baris biasa, dan keduanya
 | harus terlihat:
 |
 | 1. `saldo_sesudah` BOLEH KOSONG. Saldo poin pelanggan pada saat transaksi
 |    itu tidak pernah tercatat di mana pun dan tidak bisa dihitung mundur —
 |    poin juga bertambah dari pesanan lain di sela-selanya. Mengisi angka
 |    tebakan di kolom ini berarti memalsukan catatan yang justru dipakai
 |    untuk mencocokkan rangkaian; kolom kosong jujur, angka karangan tidak.
 |
 | 2. `dipulihkan` menandai asal-usulnya. Jumlah poinnya DITURUNKAN dari
 |    rupiah (Rp 16.000 / Rp 500 = 32 poin), bukan dibaca dari catatan asli —
 |    bukti kuat, tapi tetap turunan. Tanpa penanda ini, layar akan
 |    menampilkannya sebagai catatan asli dan tidak ada yang bisa membedakan
 |    lagi di kemudian hari.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_riwayat_poin', function (Blueprint $t) {
            $t->integer('saldo_sesudah')->nullable()->change();
            $t->boolean('dipulihkan')->default(false)->after('keterangan');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_riwayat_poin', function (Blueprint $t) {
            $t->dropColumn('dipulihkan');
        });

        /*
         | saldo_sesudah SENGAJA dibiarkan nullable saat mundur. Mengembalikannya
         | ke NOT NULL akan gagal selama masih ada baris pulihan berkolom kosong,
         | dan migrasi yang gagal di tengah meninggalkan tabel setengah jadi.
         */
    }
};
