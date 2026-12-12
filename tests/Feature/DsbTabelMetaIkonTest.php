<?php

/**
 * Ikon di keterangan baris tabel tidak boleh berdiri sendiri.
 *
 * .dsb-tabel-meta itu flex ber-flex-wrap — wajar, karena satu keterangan
 * sering memuat BEBERAPA keping. Harganya: ikon dan tulisan yang ditulis
 * sebagai dua keping terpisah boleh dipisahkan ke dua baris. Di kolom
 * sempit itulah yang terjadi: ikon pin berdiri SENDIRIAN di baris pertama
 * dan tulisannya turun ke bawahnya, terbaca seperti sel yang rusak.
 *
 * Terukur sebelum diperbaiki: 9 dari 19 keterangan di layar daftar
 * pendaftaran, sama di 992, 1280 dan 1440 — jadi bukan soal satu lebar
 * tertentu.
 *
 * Bentuk yang benar sudah LAMA disiapkan dan tinggal tidak dipakai:
 * aturan `.dsb-tabel-meta span > i.bi { margin-right: 4px }` di
 * dasbor-gaya ada justru untuk ikon yang dibungkus bersama tulisannya.
 * Jadi yang kurang bukan gayanya, melainkan markahnya:
 *
 *     SALAH  <span class="dsb-tabel-meta"><i class="bi bi-x"></i>teks</span>
 *     BENAR  <span class="dsb-tabel-meta"><span><i class="bi bi-x"></i>teks</span></span>
 *
 * Tanpa spasi di antara </i> dan teksnya: spasi itu sendiri sebuah
 * kesempatan patah baris.
 */
test('tiap ikon di dsb-tabel-meta dibungkus bersama tulisannya', function () {
    $akar = resource_path('views/livewire/pages/admin');

    $berkas = collect(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($akar)))
        ->filter(fn ($b) => $b->isFile() && str_ends_with($b->getFilename(), '.blade.php'))
        ->map(fn ($b) => $b->getPathname())
        ->values();

    expect($berkas)->not->toBeEmpty('pemindainya tidak membaca satu pun blade');

    $diperiksa = 0;
    $pelanggar = [];

    foreach ($berkas as $jalur) {
        $isi = file_get_contents($jalur);

        // Tiap <span class="dsb-tabel-meta ...">…</span>, sadar sarang.
        // Tag pembukanya dicari sampai '>' yang BUKAN di dalam tanda kutip:
        // atribut title di layar pendaftaran memuat '=>' milik @foreach.
        $awal = 0;
        while (($mulai = strpos($isi, '<span class="dsb-tabel-meta', $awal)) !== false) {
            $i = $mulai;
            $dalamKutip = false;
            while ($i < strlen($isi)) {
                if ($isi[$i] === '"') {
                    $dalamKutip = ! $dalamKutip;
                } elseif ($isi[$i] === '>' && ! $dalamKutip) {
                    break;
                }
                $i++;
            }
            $isiMulai = $i + 1;

            // Cari </span> penutupnya dengan menghitung sarang.
            $dalam = 1;
            $j = $isiMulai;
            while ($dalam > 0 && preg_match('/<\/?span\b[^>]*>/', $isi, $c, PREG_OFFSET_CAPTURE, $j)) {
                $dalam += str_starts_with($c[0][0], '</') ? -1 : 1;
                $j = $c[0][1] + strlen($c[0][0]);
            }
            $badan = substr($isi, $isiMulai, max(0, $j - strlen('</span>') - $isiMulai));
            $awal = $j;
            $diperiksa++;

            // Buang isi <span> bersarang: yang tersisa tingkat ATAS.
            $atas = preg_replace('/<span\b.*?<\/span>/s', '', $badan);
            $adaIkon = (bool) preg_match('/<i class="[^"]*"><\/i>/', (string) $atas);
            $adaTeks = trim(preg_replace('/<[^>]+>/', '', (string) $atas)) !== '';

            if ($adaIkon && $adaTeks) {
                $baris = substr_count(substr($isi, 0, $mulai), "\n") + 1;
                $pelanggar[] = str_replace($akar.'/', '', $jalur).':'.$baris;
            }
        }
    }

    expect($diperiksa)->toBeGreaterThanOrEqual(10,
        "cuma {$diperiksa} keterangan terbaca; pemindainya kehilangan jejak");

    expect($pelanggar)->toBe([], implode("\n", [
        'Ikon dan tulisannya ditulis sebagai dua keping terpisah di dalam',
        '.dsb-tabel-meta. Di kolom sempit ikonnya akan berdiri sendirian di',
        'baris pertama. Bungkus keduanya dalam satu <span>, tanpa spasi:',
        '',
        '    <span class="dsb-tabel-meta"><span><i class="bi bi-x"></i>teks</span></span>',
        '',
        ...$pelanggar,
    ]));
});
