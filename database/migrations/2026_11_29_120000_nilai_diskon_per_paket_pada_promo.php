<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Nilai diskon PER PAKET di dalam satu promo.
 |
 | Sebelum ini nilai diskon hanya ada di tingkat promo, jadi satu promo =
 | satu angka untuk semua sasarannya. Admin yang ingin "Gebyar 12.12" memberi
 | potongan berbeda untuk tiga paket terpaksa membuat TIGA promo bernama sama
 | — dan pita flash sale di beranda hanya menampilkan satu promo, sehingga dua
 | di antaranya tidak pernah terlihat pengunjung.
 |
 | Kolom ini BOLEH kosong, dan itu keadaan normal: kosong berarti paket itu
 | mengikuti nilai diskon promonya, persis seperti sebelumnya. Dengan begitu
 | seluruh promo yang sudah ada tetap berperilaku sama tanpa perlu disentuh.
 |
 | Disimpan di tabel penghubung, bukan di tabel paket: nilainya milik
 | PASANGAN promo-dan-paket. Paket yang sama bisa ikut dua promo berbeda
 | dengan potongan berbeda, dan menaruhnya di tabel paket membuat yang satu
 | menimpa yang lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_product_bundling', function (Blueprint $tabel) {
            /*
             | Kosong = ikut promonya. Hanya diisi bila paket ini memang
             | dibedakan dari sasaran lain pada promo yang sama.
             */
            $tabel->enum('tipe_diskon', ['nominal', 'persen'])->nullable()->after('product_bundling_id');

            // Dua angka, bukan empat: member dan non-member, masing-masing
            // dibaca sesuai tipe_diskon di atas. Memisahkan nominal dan
            // persen jadi kolom sendiri berarti dua kolom selalu kosong dan
            // dua sumber kebenaran untuk satu angka.
            $tabel->decimal('diskon_member', 12, 2)->nullable()->after('tipe_diskon');
            $tabel->decimal('diskon_non_member', 12, 2)->nullable()->after('diskon_member');
        });
    }

    public function down(): void
    {
        Schema::table('promo_product_bundling', function (Blueprint $tabel) {
            $tabel->dropColumn(['tipe_diskon', 'diskon_member', 'diskon_non_member']);
        });
    }
};
