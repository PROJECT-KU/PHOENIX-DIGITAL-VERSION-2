<?php

namespace App\Support;

/**
 * Berapa lama sebuah unit telat, dalam kalimat yang bisa dibaca.
 *
 * Lahir dari satu baris di layar daftar sewa yang berbunyi "telat 2670 jam".
 * Angkanya benar — 111 hari memang 2.670 jam — tetapi tidak ada orang yang
 * membaca 2.670 jam lalu tahu artinya. Pembacanya harus membagi sendiri dengan
 * 24, di layar yang gunanya justru supaya ia TIDAK perlu menghitung apa pun.
 * Dan karena lencana itu merah dan paling mencolok di barisnya, yang paling
 * keras di layar justru yang paling tidak terbaca.
 *
 * Menitnya TIDAK dibuang begitu saja. Denda sewa dihitung per jam lewat
 * tenggat, jadi pada keterlambatan yang wajar "3 jam 15 menit" adalah angka
 * yang dipakai menghitung uang — membulatkannya jadi "3 jam" membuat layar
 * dan nota menyebut dua angka berbeda. Yang dibuang hanya ketelitian yang
 * sudah tidak berarti: pada keterlambatan 111 hari, 15 menit tidak mengubah
 * satu keputusan pun.
 */
class LamaTerlambat
{
    /**
     * Ambang pindah satuan ke hari.
     *
     * 48 jam, bukan 24: "36 jam" masih terbaca sebagai sehari setengah,
     * sementara "1 hari 12 jam" pada keterlambatan sehari terasa berlebihan.
     * Di atas dua hari, jam sudah berhenti membantu.
     */
    private const AMBANG_HARI = 48 * 60;

    /**
     * Bentuk pendek untuk lencana di daftar: satu satuan saja.
     *
     * Satu satuan karena lencananya duduk di dalam sel tabel yang sempit —
     * "111 hari 4 jam" membungkus jadi dua baris dan menaikkan tinggi seluruh
     * barisnya. Yang dicari admin saat menyapu daftar bukan ketelitiannya,
     * melainkan apakah ini telat sejam atau telat berbulan-bulan.
     */
    public static function ringkas(int $menit): string
    {
        if ($menit >= self::AMBANG_HARI) {
            return intdiv($menit, 1440).' hari';
        }

        if ($menit >= 60) {
            return intdiv($menit, 60).' jam';
        }

        // Nol menit tetap disebut "0 menit", bukan dikosongkan: yang memanggil
        // sudah memutuskan baris ini telat, dan lencana telat tanpa angka
        // terbaca sebagai angka yang gagal dimuat.
        return max(0, $menit).' menit';
    }

    /**
     * Bentuk jam-menit untuk layar yang MENJELASKAN denda. Tidak pernah hari.
     *
     * Terdengar seperti mengulang cacat yang kelas ini dibuat untuk
     * memperbaiki, dan memang sengaja: di baris rincian denda, angka ini
     * bukan keterangan melainkan SUKU dari perkaliannya. Denda keterlambatan
     * dihitung per jam lewat tenggat, jadi "77 jam 38 menit lewat tenggat"
     * bisa dicocokkan sendiri oleh admin dengan rupiah di sebelahnya —
     * sementara "3 hari 5 jam" memutus kaitan itu dan admin yang ditanya
     * penyewa "kok segitu?" kehilangan jalan menjawabnya.
     *
     * Jadi pembagiannya bukan panjang-pendek, melainkan GUNANYA:
     * ringkas() untuk menyapu daftar, jam() untuk mencocokkan hitungan.
     */
    public static function jam(int $menit): string
    {
        $menit = max(0, $menit);

        return intdiv($menit, 60).' jam '.($menit % 60).' menit';
    }
}
