<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Riwayat poin pelanggan.
 |
 | Sebelum ini poin hanya punya SALDO — satu angka di kolom `customers.point`,
 | ditimpa tiap kali berubah. Tidak ada cara menjawab "poin saya kok berkurang"
 | selain menebak, dan saat ada pesanan yang potongannya tidak bisa dijelaskan
 | (INV-20261202-0001, Rp 16.000 tanpa promo) tidak ada satu pun catatan yang
 | bisa memastikan apakah itu poin atau bukan.
 |
 | NILAI RUPIAH DISIMPAN, bukan dihitung ulang dari saldo × tarif. Tarif poin
 | (Customer::NILAI_PER_POIN) bisa berubah sewaktu-waktu, dan riwayat yang
 | menghitung ulang akan menulis ulang masa lalu: transaksi tahun lalu
 | mendadak bernilai lain.
 |
 | SALDO SESUDAH juga disimpan. Tanpa itu, satu baris yang hilang atau
 | tersisip membuat seluruh rangkaian setelahnya tidak bisa dicocokkan lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_riwayat_poin', function (Blueprint $t) {
            $t->id();

            /*
             | UUID, bukan foreignId().
             |
             | customers.id dan orders.id di aplikasi ini char(36) — bukan
             | bigint. foreignId() membuat kolom bigint, dan kunci asingnya
             | ditolak MySQL SETELAH tabelnya terlanjur terbuat: migrasi
             | berhenti di tengah, tabel ada, catatan migrasinya tidak, dan
             | galat pada percobaan berikutnya berbunyi "table already exists"
             | yang sama sekali tidak menyebut sebab aslinya.
             */
            $t->uuid('customer_id');
            $t->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();

            /*
             | Pesanan terkait, bila ada. UUID — orders memakai kunci UUID.
             | nullOnDelete, bukan cascade: pesanan yang dihapus tidak boleh
             | menghapus bukti bahwa poinnya pernah terpakai.
             */
            $t->uuid('order_id')->nullable();
            $t->foreign('order_id')->references('id')->on('orders')->nullOnDelete();

            // 'masuk' = poin diperoleh, 'keluar' = ditukarkan, 'hangus' = kedaluwarsa
            // tahunan. String, bukan ENUM: menambah jenis baru tidak boleh
            // menuntut migrasi ALTER, dan SQLite mengabaikan ENUM sehingga uji
            // tidak pernah menangkapnya.
            $t->string('jenis', 10);

            $t->integer('jumlah');          // poin, selalu positif
            $t->integer('saldo_sesudah');   // saldo poin setelah baris ini
            $t->unsignedBigInteger('nilai_rupiah')->default(0);

            $t->string('keterangan')->nullable();

            $t->timestamps();

            $t->index(['customer_id', 'id'], 'poin_pelanggan');
            $t->index('order_id', 'poin_pesanan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_riwayat_poin');
    }
};
