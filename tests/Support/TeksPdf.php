<?php

namespace Tests\Support;

/**
 * Membaca teks per halaman dari PDF keluaran dompdf.
 *
 * Dipakai uji penjaga "kop terbit di setiap halaman". Tanpa alat ini
 * pertanyaan itu tidak bisa dijawab oleh uji apa pun: HTML-nya identik
 * untuk kop yang mengalir maupun kop tetap — yang berbeda hanya hasil
 * cetaknya, dan di mesin ini tidak ada pdftotext/qpdf/mutool.
 *
 * Cacat yang sudah menggigit saat menulisnya: operator teks dompdf adalah
 * `TJ` (bentuk larik), BUKAN `Tj`. Menyaring stream dengan 'Tj' membuang
 * SEMUA halaman dan alat ukurnya melaporkan "0 halaman" — salah-gagal yang
 * untung saja berisik; kalau penyaringnya kebetulan menyisakan satu halaman,
 * ia akan melapor "kop cuma di halaman 1" untuk kop yang sebenarnya benar.
 */
class TeksPdf
{
    /**
     * Isi SETIAP stream PDF, sudah diurai, urut seperti di berkasnya.
     *
     * ===== Kenapa panjangnya dibaca dari /Length, bukan dicari penutupnya
     *
     * Bentuk lama menyapu `stream\r?\n(.*?)\r?\nendstream`. `\r?` pada
     * PENUTUPNYA itulah cacatnya: dompdf menulis datanya lalu SATU `\n`
     * sebelum `endstream`, jadi kalau byte TERAKHIR data terkompresinya
     * kebetulan 0x0D — satu dari 256 kemungkinan, karena byte itu bagian
     * dari checksum Adler-32 — `\r?` ikut memakannya. Datanya terpotong
     * satu byte, gzuncompress gagal, halamannya DIBUANG tanpa suara.
     *
     * Akibatnya di uji penjaga kop: halaman 1 hilang dari hasil ukur,
     * sehingga halaman 2 dibaca sebagai halaman 1 dan ujinya merah dengan
     * "halaman 1 tidak menyebut Halaman 1 dari N" untuk PDF yang sebenarnya
     * benar. Terbukti nyata pada `exports/ulasan-produk-pdf.blade.php`
     * bertanggal 1 Jan 2027 11:56 — jam cetak ikut masuk ke kopnya, jadi
     * byte terakhirnya berganti tiap menit dan merahnya terlihat seperti
     * uji yang "kadang-kadang gagal". Ia tidak acak sama sekali.
     *
     * Bonus yang ikut tertutup: data terkompresi yang kebetulan memuat
     * bytes "\nendstream" tidak lagi memotong streamnya di tengah.
     *
     * @return array<int, string>
     */
    private static function aliran(string $pdf): array
    {
        $hasil = [];
        $dari = 0;

        while (($pos = strpos($pdf, 'stream', $dari)) !== false) {
            // "endstream" juga memuat "stream"; lewati.
            if ($pos >= 3 && substr($pdf, $pos - 3, 3) === 'end') {
                $dari = $pos + 6;

                continue;
            }

            $kepala = substr($pdf, max(0, $pos - 1000), min(1000, $pos));
            $mulai = $pos + 6;

            if (substr($pdf, $mulai, 2) === "\r\n") {
                $mulai += 2;
            } elseif (substr($pdf, $mulai, 1) === "\n") {
                $mulai += 1;
            }

            // /Length1 pada objek font TIDAK ikut tercocok: sesudah "Length"
            // harus ada spasi, dan "Length1" tidak punya.
            if (preg_match_all('/\/Length\s+(\d+)/', $kepala, $m) !== 0) {
                $panjang = (int) end($m[1]);
                $mentah = substr($pdf, $mulai, $panjang);
                $dari = $mulai + $panjang;
            } else {
                // Panjangnya rujukan tak langsung (/Length 7 0 R). Jatuh
                // kembali ke mencari penutupnya — tanpa `\r?` kali ini.
                $tutup = strpos($pdf, "\nendstream", $mulai);

                if ($tutup === false) {
                    break;
                }

                $mentah = substr($pdf, $mulai, $tutup - $mulai);
                $dari = $tutup + 10;
            }

            // Diurai HANYA kalau kamusnya memang menyebut FlateDecode.
            // Menebaknya dengan "coba saja gzuncompress" membuat setiap
            // stream polos memancing peringatan "data error" — dan PHPUnit
            // mengubah peringatan jadi WARN, jadi ujinya kuning tanpa ada
            // yang salah.
            $padat = stripos($kepala, 'FlateDecode') !== false;
            $isi = $mentah;

            if ($padat) {
                $urai = @gzuncompress($mentah);

                if ($urai === false) {
                    $urai = @gzinflate($mentah);
                }

                if (is_string($urai)) {
                    $isi = $urai;
                }
            }

            $hasil[] = $isi;
        }

        return $hasil;
    }

    /** @return array<int, string> teks per halaman, indeks 0 = halaman 1 */
    public static function perHalaman(string $pdf): array
    {
        $halaman = [];

        // Tiap halaman dompdf punya satu stream /Contents, ditulis berurutan.
        // Stream lain (font, gambar) tidak memuat operator teks dan tersaring
        // sendiri oleh pemeriksaan TJ/Tj di bawah.
        foreach (self::aliran($pdf) as $isi) {
            if (! self::aliranHalaman($isi)) {
                continue;
            }

            $halaman[] = self::teks($isi);
        }

        return $halaman;
    }

    /** Jumlah halaman yang teksnya terbaca. */
    public static function jumlahHalaman(string $pdf): int
    {
        return count(self::perHalaman($pdf));
    }

    /**
     * Geometri per halaman, dalam PIKSEL CSS diukur dari TEPI ATAS kertas.
     *
     * dompdf menulis PDF dalam pt dengan sumbu y dari BAWAH; keduanya
     * dibalik di sini supaya angkanya bisa dibandingkan langsung dengan
     * nilai CSS di berkas Blade-nya (1px = 0,75pt). Tanpa pembalikan itu,
     * "kop di 28px dari atas" harus dihitung ulang di kepala tiap kali
     * sebuah uji dibaca — dan salah hitung di situ berarti uji yang
     * menuntut hal yang keliru.
     *
     * @return array<int, array{persegi: array<int, array{x: float, atas: float, lebar: float, tinggi: float}>, teks: array<int, array{x: float, atas: float}>}>
     */
    public static function geometriPerHalaman(string $pdf): array
    {
        $tinggiKertas = 841.89;

        if (preg_match('/MediaBox\s*\[\s*[\d.]+\s+[\d.]+\s+([\d.]+)\s+([\d.]+)\s*\]/', $pdf, $kotak)) {
            $tinggiKertas = (float) $kotak[2];
        }

        $pt = fn (float $nilai): float => round($nilai / 0.75, 1);

        $hasil = [];

        foreach (self::aliran($pdf) as $isi) {
            if (! self::aliranHalaman($isi)) {
                continue;
            }

            $persegi = [];

            if (preg_match_all('/([\d.]+) ([\d.]+) ([\d.]+) ([\d.]+) re/', $isi, $r, PREG_SET_ORDER)) {
                foreach ($r as $satu) {
                    $y = (float) $satu[2];
                    $t = (float) $satu[4];
                    $persegi[] = [
                        'x' => $pt((float) $satu[1]),
                        'atas' => $pt($tinggiKertas - ($y + $t)),
                        'lebar' => $pt((float) $satu[3]),
                        'tinggi' => $pt($t),
                    ];
                }
            }

            $teks = [];

            if (preg_match_all('/BT ([\d.]+) ([\d.]+) Td/', $isi, $t, PREG_SET_ORDER)) {
                foreach ($t as $satu) {
                    $teks[] = [
                        'x' => $pt((float) $satu[1]),
                        'atas' => $pt($tinggiKertas - (float) $satu[2]),
                    ];
                }
            }

            $hasil[] = ['persegi' => $persegi, 'teks' => $teks];
        }

        return $hasil;
    }

    /** Tinggi kertas dalam PIKSEL CSS (A4 tegak = 1122,5px). */
    public static function tinggiKertas(string $pdf): float
    {
        if (preg_match('/MediaBox\s*\[\s*[\d.]+\s+[\d.]+\s+([\d.]+)\s+([\d.]+)\s*\]/', $pdf, $kotak)) {
            return round(((float) $kotak[2]) / 0.75, 1);
        }

        return round(841.89 / 0.75, 1);
    }

    /**
     * Teks BESERTA letaknya, halaman pertama, dalam piksel CSS.
     *
     * geometriPerHalaman() memberi x/y tanpa isi, perHalaman() memberi isi
     * tanpa x/y — dan untuk membuktikan dua tabel BERKOLOM SAMA, keduanya
     * harus dipasangkan: yang dibandingkan letak kolom "Kesehatan" pada
     * kelompok pertama lawan kelompok kedua, bukan sekadar "ada sembilan
     * teks di baris itu".
     *
     * Satu potong = satu blok BT…ET, yaitu satu kali dompdf menaruh teks.
     * Kata yang dipotong jadi dua baris karena selnya sempit muncul sebagai
     * DUA potong pada y berbeda — itulah yang membuat pecahnya judul
     * ("NAIK" jadi "NAI" lalu "K") bisa ditangkap uji.
     *
     * @return array<int, array{x: float, y: float, teks: string}>
     */
    public static function teksBerposisi(string $pdf): array
    {
        foreach (self::aliran($pdf) as $isi) {
            if (! self::aliranHalaman($isi)) {
                continue;
            }

            $keluar = [];

            preg_match_all('/BT ([\d.]+) ([\d.]+) Td(.*?)ET/s', $isi, $blok, PREG_SET_ORDER);

            foreach ($blok as $satu) {
                $teks = trim(self::teks($satu[3]));

                if ($teks === '') {
                    continue;
                }

                $keluar[] = [
                    'x' => round(((float) $satu[1]) / 0.75, 1),
                    'y' => round(((float) $satu[2]) / 0.75, 1),
                    'teks' => $teks,
                ];
            }

            return $keluar;
        }

        return [];
    }

    /**
     * Aliran ini isi halaman, bukan font?
     *
     * Menyaring dengan 'TJ' saja TIDAK cukup: stream font TrueType yang
     * ditanam memuat urutan byte itu secara kebetulan, dan dua "halaman"
     * berisi sampah ikut terhitung sebagai halaman. Operator penempatan
     * teks `BT x y Td` hanya muncul di aliran isi.
     */
    private static function aliranHalaman(string $aliran): bool
    {
        return (bool) preg_match('/BT [\d.]+ [\d.]+ Td/', $aliran);
    }

    private static function teks(string $aliran): string
    {
        $keluar = '';

        // Ambil setiap literal (…) di dalam blok teks, baik [(…)] TJ maupun
        // (…) Tj. Tanda kurung yang di-escape tidak boleh menutup literalnya.
        if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)/s', $aliran, $cocok)) {
            foreach ($cocok[1] as $potong) {
                $keluar .= self::bacaLiteral($potong);
            }
        }

        return $keluar;
    }

    /**
     * Satu literal PDF jadi teks biasa.
     *
     * DUA pengkodean dipakai berdampingan di repo ini, dan keduanya harus
     * terbaca oleh satu alat yang sama:
     *
     * - Font inti (Helvetica) → satu byte per huruf, Windows-1252.
     * - Font yang DITANAM (DejaVu Sans, dipakai lembar daftar) → dua byte
     *   per huruf, UTF-16BE: "Baris" tertulis \x00B\x00a\x00r\x00i\x00s.
     *
     * Cacat yang sudah menggigit: menyangka yang kedua itu "tiap byte
     * di-escape" lalu mengupas garis miringnya. Hasilnya teks berisi byte
     * NUL, penanda 'Phoenix Digital' tidak pernah cocok, dan uji kop merah
     * untuk kop yang sebenarnya TERCETAK BENAR. Salah-gagal, dan kalau
     * arahnya kebetulan terbalik ia akan meluluskan kop yang hilang.
     */
    private static function bacaLiteral(string $potong): string
    {
        $mentah = preg_replace_callback(
            '/\\\\(\d{1,3}|.)/s',
            function (array $c): string {
                $isi = $c[1];

                if (preg_match('/^\d{1,3}$/', $isi)) {
                    return chr((int) octdec($isi) & 0xFF);
                }

                return match ($isi) {
                    'n' => "\n", 'r' => "\r", 't' => "\t",
                    'b' => "\x08", 'f' => "\x0C",
                    default => $isi,
                };
            },
            $potong
        ) ?? $potong;

        if (! str_contains($mentah, "\0")) {
            return $mentah;
        }

        return mb_convert_encoding($mentah, 'UTF-8', 'UTF-16BE');
    }
}
