<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Tiap blok PHP yang DIPANEN Blade harus berisi PHP yang sah.
 *
 * Blade memanen blok PHP dengan satu pola tak rakus yang berjalan dari atas
 * berkas: pembuka pertama dipasangkan dengan penutup pertama yang ditemukannya.
 * Dua hal membuat pasangannya gampang salah:
 *
 *  1. Bentuk SEBARIS berkurung — "(…)" menempel di pembukanya — memang tidak
 *     punya penutup sendiri. Selama tidak ada penutup lain di bawahnya ia aman;
 *     begitu ada satu blok berpenutup ditambahkan jauh di bawahnya, pembuka
 *     sebaris itu mendapat pasangan, dan seluruh markah di antara keduanya —
 *     bisa ribuan baris — ditelan jadi satu blok PHP mentah.
 *
 *  2. Panen itu terjadi SEBELUM Blade membuang komentar. Pembuka atau penutup
 *     yang ditulis mentah di dalam komentar ikut dihitung — termasuk komentar
 *     yang sedang menjelaskan jebakan ini.
 *
 * Gejalanya menipu: galatnya "Undefined variable" dan menunjuk variabel di blok
 * yang BARU ditulis, bukan pembuka sebaris ribuan baris sebelumnya. Di layar
 * lain yang tidak punya pembuka sebaris, bentuk yang sama jalan normal.
 *
 * Yang diperiksa karena itu bukan bentuk penulisannya, melainkan AKIBATNYA:
 * isi tiap blok hasil panen harus bisa diurai sebagai PHP. Markah yang tertelan
 * tidak akan pernah bisa.
 *
 * Sudah menggigit di susun.blade.php RAB (6 Des 2026).
 */
class BladePhpSebarisTest extends TestCase
{
    public function test_tiap_blok_php_blade_berisi_php_yang_sah(): void
    {
        $pembuka = '@'.'php';
        $penutup = '@'.'endphp';
        $pola = '/(?<!@)'.preg_quote($pembuka, '/').'(.*?)'.preg_quote($penutup, '/').'/s';

        $tersangka = [];

        foreach ($this->berkasBlade() as $berkas) {
            $isi = file_get_contents($berkas);

            if (! str_contains($isi, $pembuka)) {
                continue;
            }

            preg_match_all($pola, $isi, $cocok, PREG_OFFSET_CAPTURE);

            foreach ($cocok[1] as $blok) {
                if ($this->phpSah($blok[0])) {
                    continue;
                }

                $baris = substr_count(substr($isi, 0, $blok[1]), "\n") + 1;
                $nama = str_replace(base_path().'/', '', $berkas);
                $tersangka[] = "$nama baris $baris (".strlen($blok[0]).' huruf tertelan)';
            }
        }

        $this->assertSame([], $tersangka, implode("\n", array_merge(
            ['Blok PHP Blade yang isinya bukan PHP — markah di dalamnya tidak akan pernah digambar:'],
            $tersangka,
            [
                '',
                'Sebabnya hampir selalu salah satu dari dua ini:',
                '  - pembuka SEBARIS berkurung di atasnya mencuri penutup milik blok baru;',
                '  - pembuka/penutup ditulis mentah di dalam komentar Blade.',
                'Pindahkan perhitungannya ke blok paling atas berkas, atau jangan tulis',
                'nama direktifnya mentah-mentah di komentar.',
            ]
        )));
    }

    /**
     * Bisakah isi ini diurai sebagai PHP?
     *
     * token_get_all dengan TOKEN_PARSE melempar ParseError, jadi tidak perlu
     * menulis berkas sementara lalu memanggil php -l — dan tidak ada yang
     * dijalankan, cuma diurai.
     */
    private function phpSah(string $isi): bool
    {
        if (trim($isi) === '') {
            return true;
        }

        try {
            token_get_all('<?php '.$isi, TOKEN_PARSE);
        } catch (\ParseError) {
            return false;
        }

        return true;
    }

    /** @return array<int, string> */
    private function berkasBlade(): array
    {
        $daftar = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $berkas) {
            if ($berkas->isFile() && str_ends_with($berkas->getFilename(), '.blade.php')) {
                $daftar[] = $berkas->getPathname();
            }
        }

        sort($daftar);

        return $daftar;
    }
}
