<?php

namespace App\Support;

use Barryvdh\DomPDF\PDF;

/**
 * Pembungkus dompdf yang MEMBUBUHKAN "Halaman N dari T" di setiap halaman.
 *
 * ===== Kenapa di sini, bukan di Blade =====
 *
 * CSS `counter(page)` berfungsi di dompdf, tetapi `counter(pages)` TIDAK:
 * di dompdf 3.1.4 nama "pages" diperlakukan sebagai counter biasa yang tidak
 * pernah diisi, jadi hasilnya selalu "dari 0" (terukur, dan terbaca di
 * FrameReflower/AbstractFrameReflower.php — bukan dugaan). Jumlah halaman
 * baru diketahui SESUDAH seluruh dokumen dirender, dan satu-satunya pintu ke
 * sana adalah Canvas::page_text() dengan penanda {PAGE_NUM}/{PAGE_COUNT}.
 *
 * ===== Kenapa membungkus, bukan menambah satu baris di 21 pemanggil =====
 *
 * Ada 21 Pdf::loadView() di aplikasi ini. Menambahkan pemanggilan di tiap
 * tempat berarti ekspor ke-22 terbit tanpa nomor halaman, dan tidak ada yang
 * akan menyadarinya sampai ada tumpukan yang tercecer. Dengan membungkus
 * 'dompdf.wrapper', nomor halaman jadi sifat SETIAP PDF aplikasi ini —
 * yang baru maupun yang lama — tanpa satu pun pemanggil disentuh.
 *
 * Ini TAMBAHAN, bukan perubahan alur: render()-nya tetap render() bawaan,
 * dan yang dikerjakan di sini hanya menggambar di atas hasilnya.
 *
 * ===== Penempatan: bawaan, dan penggantinya dari lembarnya sendiri =====
 *
 * Bawaannya abu-abu tua rata kanan di dalam margin bawah halaman — kosong di
 * hampir semua lembar. Dua lembar punya pita kaki gelap yang memenuhi tepi
 * bawah, dan tulisan abu-abu di atasnya tidak akan terbaca. Lembar seperti
 * itu menyebut sendiri maunya lewat:
 *
 *     <meta name="nomor-halaman" content="warna:#7fb4d6;rata:tengah">
 *
 * Pengetahuan tentang rupa sebuah lembar tinggal DI lembar itu; pembungkus
 * ini tidak memegang daftar nama berkas yang harus ikut diubah tiap kali ada
 * lembar baru.
 */
class PdfBernomorHalaman extends PDF
{
    /** Sumber HTML terakhir, untuk membaca <meta name="nomor-halaman">. */
    protected string $sumberHtml = '';

    public function loadHTML(string $string, ?string $encoding = null): self
    {
        $this->sumberHtml = $string;

        return parent::loadHTML($string, $encoding);
    }

    public function render(): void
    {
        parent::render();

        $this->bubuhkanNomorHalaman();
    }

    protected function bubuhkanNomorHalaman(): void
    {
        $atur = $this->aturanNomorHalaman();

        if ($atur['tampil'] === false) {
            return;
        }

        $canvas = $this->dompdf->getCanvas();
        $metrik = $this->dompdf->getFontMetrics();
        $font = $metrik->getFont('helvetica', 'normal');

        if ($font === null) {
            return;
        }

        $ukuran = $atur['ukuran'];
        $jumlah = $canvas->get_page_count();

        // Lebarnya dihitung dari bentuk TERLEBAR yang mungkin — nomor halaman
        // sepanjang jumlah halamannya — supaya tepi kanannya tidak bergoyang
        // antar-halaman saat "9" berganti jadi "10".
        $terlebar = 'Halaman '.$jumlah.' dari '.$jumlah;
        $lebar = $metrik->getTextWidth($terlebar, $font, $ukuran);

        $x = match ($atur['rata']) {
            'tengah' => ($canvas->get_width() - $lebar) / 2,
            default => $canvas->get_width() - $atur['inset'] - $lebar,
        };

        // page_text memakai sumbu y dari TEPI ATAS kertas, sama seperti
        // seluruh kanvas dompdf — bukan dari bawah seperti PDF mentah.
        $y = $canvas->get_height() - $atur['dariBawah'];

        $canvas->page_text(
            $x, $y, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font, $ukuran, $atur['warna']
        );
    }

    /**
     * @return array{tampil: bool, warna: array{0: float, 1: float, 2: float}, rata: string, inset: float, dariBawah: float, ukuran: float}
     */
    protected function aturanNomorHalaman(): array
    {
        $atur = [
            'tampil' => true,
            'warna' => $this->keRgb('#64748b'),
            'rata' => 'kanan',
            'inset' => 34.0,
            'dariBawah' => 22.0,
            'ukuran' => 7.5,
        ];

        if (! preg_match(
            '/<meta\s+name=["\']nomor-halaman["\']\s+content=["\']([^"\']*)["\']/i',
            $this->sumberHtml, $cocok
        )) {
            return $atur;
        }

        foreach (explode(';', $cocok[1]) as $potong) {
            if (! str_contains($potong, ':')) {
                continue;
            }

            [$kunci, $nilai] = array_map('trim', explode(':', $potong, 2));

            match ($kunci) {
                'tampil' => $atur['tampil'] = $nilai !== 'tidak',
                'warna' => $atur['warna'] = $this->keRgb($nilai),
                'rata' => $atur['rata'] = $nilai,
                'inset' => $atur['inset'] = (float) $nilai,
                'dari-bawah' => $atur['dariBawah'] = (float) $nilai,
                'ukuran' => $atur['ukuran'] = (float) $nilai,
                default => null,
            };
        }

        return $atur;
    }

    /** @return array{0: float, 1: float, 2: float} */
    protected function keRgb(string $heks): array
    {
        $heks = ltrim($heks, '#');

        if (strlen($heks) === 3) {
            $heks = $heks[0].$heks[0].$heks[1].$heks[1].$heks[2].$heks[2];
        }

        if (strlen($heks) !== 6 || ! ctype_xdigit($heks)) {
            return [0.39, 0.45, 0.55];
        }

        return [
            hexdec(substr($heks, 0, 2)) / 255,
            hexdec(substr($heks, 2, 2)) / 255,
            hexdec(substr($heks, 4, 2)) / 255,
        ];
    }
}
