<?php

use Symfony\Component\Finder\Finder;

/*
 |--------------------------------------------------------------------------
 | Direktif Blade yang menempel pada huruf
 |--------------------------------------------------------------------------
 |
 | Blade tidak mengenali `@if` yang didahului huruf: `dicatat@if ($n > 0)`
 | tinggal sebagai teks harfiah. Yang membuatnya berbahaya adalah
 | PASANGANNYA tidak diperlakukan sama — `membalas@endif` JUSTRU
 | dikompilasi. Maka `endif` itu menutup blok `@if` di LUARNYA, dan cabang
 | `@else` bocor ke cabang yang satunya.
 |
 | Itu bukan dugaan. Di `penyewaan/detail.blade.php` baris 621 bentuk ini
 | berdiri cukup lama, dan halamannya mencetak ". @endif" di bawah kalimat
 | "Belum ada satu pun yang dicatat" — sementara hitungan "N belum membalas"
 | tidak pernah terbit sama sekali.
 |
 | Yang tidak menangkapnya: `php -l` pada berkas blade (ia bukan PHP),
 | status halaman (tetap 200), dan tujuh angka kerapian (tulisannya memang
 | tergambar rapi). Yang menangkap cuma mata yang membaca kalimatnya.
 | Karena itu penjaga ini ada.
 |
 | Dua berkas lain di repo ini sudah memuat KOMENTAR yang memperingatkan
 | hal yang sama — artinya pola ini pernah menggigit lebih dari sekali, dan
 | peringatan dalam bentuk komentar tidak cukup.
 */

test('tidak ada direktif Blade yang menempel pada huruf di depannya', function () {
    $berkas = iterator_to_array(
        Finder::create()->files()->in(resource_path('views'))->name('*.blade.php')
    );

    // Pemindai yang tidak menemukan apa-apa lolos hampa sambil tetap hijau.
    expect($berkas)->not->toBeEmpty();
    expect(count($berkas))->toBeGreaterThan(100);

    $direktif = 'if|else|elseif|endif|unless|endunless|isset|endisset|empty|endempty'
        .'|foreach|endforeach|for|endfor|while|endwhile|switch|endswitch|php|endphp';

    $temuan = [];

    foreach ($berkas as $f) {
        $isi = file_get_contents($f->getRealPath());

        // Komentar Blade dibuang lebih dulu: beberapa berkas SENGAJA menulis
        // contoh salahnya ("bukan cc@endif") untuk memperingatkan, dan
        // peringatan itu tidak boleh menjadi kegagalan.
        $isi = preg_replace('/\{\{--.*?--\}\}/s', '', $isi);

        // Begitu pula komentar PHP di dalam @php … @endphp.
        $isi = preg_replace('#/\*.*?\*/#s', '', $isi);

        if (preg_match_all('/[A-Za-z0-9_]@('.$direktif.')\b/', $isi, $c, PREG_OFFSET_CAPTURE)) {
            foreach ($c[0] as [$cocok, $posisi]) {
                $baris = substr_count(substr($isi, 0, $posisi), "\n") + 1;
                $temuan[] = str_replace(resource_path('views').'/', '', $f->getRealPath())
                    .":{$baris} — {$cocok}";
            }
        }
    }

    expect($temuan)->toBe([],
        "Direktif menempel huruf — @if-nya tidak dikompilasi, @endif-nya ya:\n".implode("\n", $temuan));
});
