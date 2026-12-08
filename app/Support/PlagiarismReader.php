<?php

namespace App\Support;

use Smalot\PdfParser\Parser;

/**
 * Pembaca persen kemiripan dari PDF hasil Turnitin. Bersifat "best effort":
 * kalau gagal/format tak dikenal, kembalikan null — admin isi manual.
 * Angka final SELALU dikonfirmasi admin, jadi heuristik ini cukup untuk pra-isi.
 */
class PlagiarismReader
{
    /** Batas ukuran PDF yang di-parse. Di atas ini → dilewati (admin isi manual). */
    private const MAKS_BYTE = 40 * 1024 * 1024; // 40 MB

    /**
     * Membaca teks mentah satu PDF, dengan batas yang dilonggarkan SEMENTARA.
     *
     * Batasnya dilonggarkan karena PDF Turnitin 27MB memakai ~1GB memori;
     * 1536M kadang mepet saat digabung memori request lain, dan kehabisan
     * memori = FATAL yang tidak tertangkap try/catch → unggahannya mati.
     * Server mengizinkan memori dinaikkan (diuji: 1536M → 3072M).
     *
     * NILAI LAMANYA DIKEMBALIKAN, dan itu bukan kerapian. set_time_limit()
     * berlaku untuk SISA PROSES, bukan untuk potongan kode ini. Di baris
     * perintah — uji, antrean, artisan — proses yang tadinya tak berbatas
     * mendadak punya tenggat 120 detik begitu satu PDF dibaca, lalu mati 120
     * detik kemudian di tempat yang sama sekali lain. Rangkaian uji lemon mati
     * persis begitu: galatnya BERPINDAH-PINDAH tiap kali dijalankan, dan tidak
     * satu pun menyebut PDF.
     *
     * Dipakai berdua oleh persenDariPdf() dan teksPdf(): keduanya dulu
     * menyalin blok parse yang sama, dan pemulihan batas yang cuma dipasang di
     * salah satunya sama saja dengan tidak dipasang.
     */
    private static function uraikanPdf(string $absolutePath): ?string
    {
        $memoriLama = ini_get('memory_limit');
        $waktuLama = (int) ini_get('max_execution_time');

        @ini_set('memory_limit', '3072M');
        @set_time_limit(120);

        try {
            return (new Parser)->parseFile($absolutePath)->getText() ?: null;
        } catch (\Throwable) {
            return null;
        } finally {
            if ($memoriLama !== false) {
                @ini_set('memory_limit', $memoriLama);
            }

            @set_time_limit($waktuLama);
        }
    }

    public static function persenDariPdf(string $absolutePath): ?int
    {
        if (! is_file($absolutePath)) {
            return null;
        }

        // PDF terlalu besar dilewati (admin isi manual). Batas dinaikkan ke 40MB
        // karena laporan Turnitin kini sering 20-30MB — dulu 8MB membuat persen
        // sering "tak terbaca". Parsing dibatasi memori + waktu di uraikanPdf().
        if (filesize($absolutePath) > self::MAKS_BYTE) {
            return null;
        }

        $text = self::uraikanPdf($absolutePath);

        if (! $text) {
            return null;
        }

        // Normalkan spasi agar regex stabil.
        $norm = preg_replace('/\s+/', ' ', $text);

        /*
         * Laporan Turnitin memuat BANYAK angka %: satu angka utama
         * ("14% Overall Similarity") plus rincian per sumber ("12% Internet
         * database", "3% Publications database", dst). Karena itu angka hanya
         * diambil bila menempel langsung pada frasa penanda angka UTAMA —
         * jarak antar keduanya dibatasi ketat (maks 15 karakter non-angka).
         * Urutan pola: dari paling spesifik ke paling longgar.
         */
        $pola = [
            '/(\d{1,3})\s*%\s*overall\s+similarity/i',              // "14% Overall Similarity"
            '/overall\s+similarity[^0-9%]{0,15}(\d{1,3})\s*%/i',    // "Overall Similarity: 14%"
            '/(\d{1,3})\s*%\s*similarity\s+index/i',                // "14% Similarity Index"
            '/similarity\s+index[^0-9%]{0,15}(\d{1,3})\s*%/i',      // "Similarity Index 14%"
            '/(\d{1,3})\s*%\s*kemiripan/i',
            '/kemiripan[^0-9%]{0,15}(\d{1,3})\s*%/i',
        ];

        foreach ($pola as $p) {
            if (preg_match($p, $norm, $m)) {
                return self::batasi((int) $m[1]);
            }
        }

        /*
         * Sengaja TIDAK ada fallback "ambil persen pertama". Menebak berisiko
         * menyambar angka rincian sumber dan menampilkan persen plagiasi yang
         * SALAH ke customer — jauh lebih berbahaya daripada kolom kosong.
         * Bila ragu, kembalikan null dan biarkan admin mengisinya manual.
         */
        return null;
    }

    /**
     * Persen teks terdeteksi AI dari PDF laporan "AI Writing" Turnitin.
     * Sama seperti persen plagiasi: hanya diambil bila menempel pada frasa
     * penandanya — bila ragu kembalikan null agar admin mengisi manual.
     */
    public static function persenAiDariPdf(string $absolutePath): ?int
    {
        return self::bacaAi($absolutePath)['persen'] ?? null;
    }

    /**
     * Baca laporan AI beserta SUMBERNYA. Sumber penting karena artinya berbeda:
     *  - Turnitin  : persentase teks yang terdeteksi AI.
     *  - GPTZero   : PROBABILITAS dokumen dibuat AI — laporannya sendiri menegaskan
     *                ini "not a percentage of AI text in the document".
     * Keduanya angka 0-100, tapi label ke admin/customer harus dibedakan supaya
     * tidak menyesatkan.
     *
     * @return array{persen:int, sumber:string, label:string}|null
     */
    public static function bacaAi(string $absolutePath): ?array
    {
        $norm = self::teksPdf($absolutePath);
        if ($norm === null) {
            return null;
        }

        return self::bacaAiDariTeks($norm);
    }

    /**
     * Apakah PDF ini memuat SATU PUN angka persen yang bisa dibaca?
     *
     * Membedakan dua kegagalan yang bagi admin terasa sama tapi tindak
     * lanjutnya berbeda jauh:
     *
     *  - false: halaman ringkasannya tidak bisa diekstrak sama sekali. Laporan
     *    AI Turnitin digambar dengan pdf-lib memakai font tanpa peta Unicode;
     *    halaman ringkasannya keluar sebagai 2.246 karakter spasi, tanpa satu
     *    huruf pun, sementara halaman naskahnya terbaca normal. Mengunggah
     *    ulang berkas yang sama TIDAK akan pernah berhasil — satu-satunya
     *    jalan mengetik angkanya dari PDF.
     *  - true: ada angka persen, hanya penandanya yang tidak dikenali. Di sini
     *    pola baru memang bisa menolong.
     *
     * Memakai teks yang sama dengan bacaAi() lewat memo di teksPdf(), jadi
     * tidak ada penguraian PDF kedua kali.
     */
    public static function adaPersenDiPdf(string $absolutePath): bool
    {
        $norm = self::teksPdf($absolutePath);

        return $norm !== null && preg_match('/\d{1,3}\s*%/', $norm) === 1;
    }

    /**
     * Inti pembacaan AI, bekerja atas TEKS yang sudah dinormalkan.
     *
     * Dipisah dari pembacaan berkas supaya bisa diuji tanpa menyimpan PDF
     * contoh di repositori.
     *
     * @return array{persen:?int, sumber:string, label:string}|null
     */
    public static function bacaAiDariTeks(string $norm): ?array
    {

        /*
         | Turnitin menyembunyikan skor AI di bawah ambangnya dan menulis
         | "*% detected as AI", dengan alasannya sendiri: skor sekecil itu
         | terlalu sering keliru. Bintang itu BUKAN angka yang tersembunyi,
         | melainkan penolakan menyebut angka — jadi dikenali lebih dulu,
         | sebelum pola berangka mana pun sempat mencocokkan sesuatu.
         */
        $polaBawahAmbang = [
            '/\*\s*%\s*detected\s+as\s+ai/i',
            '/scores?\s+below\s+the\s+\d{1,3}\s*%\s+threshold\s+are\s+not\s+surfaced/i',
        ];

        foreach ($polaBawahAmbang as $pola) {
            if (preg_match($pola, $norm)) {
                return [
                    'persen' => null,
                    'bawah_ambang' => true,
                    'sumber' => 'turnitin',
                    'label' => 'Persen teks AI',
                    'ambigu' => false,
                ];
            }
        }

        // Turnitin — persentase teks AI.
        $polaTurnitin = [
            '/(\d{1,3})\s*%\s*detected\s+as\s+ai/i',              // "14% detected as AI"
            '/detected\s+as\s+ai[^0-9%]{0,15}(\d{1,3})\s*%/i',
            '/(\d{1,3})\s*%\s*ai[\s-]*generated/i',               // "14% AI-generated"
            '/ai[\s-]*generated[^0-9%]{0,15}(\d{1,3})\s*%/i',
            '/ai\s+writing[^0-9%]{0,20}(\d{1,3})\s*%/i',          // "AI Writing ... 14%"
            '/(\d{1,3})\s*%\s*ai\s+writing/i',
        ];

        // GPTZero — probabilitas dokumen AI.
        $polaGptZero = [
            '/ai\s*probability[^0-9%]{0,15}(\d{1,3})\s*%/i',      // "AI Probability 16%"
            '/(\d{1,3})\s*%\s*ai\s*probability/i',
            '/probability[^0-9%]{0,15}(\d{1,3})\s*%[^0-9%]{0,40}ai\s+generated/i',
        ];

        foreach ([
            ['turnitin', 'Persen teks AI', $polaTurnitin],
            ['gptzero', 'Probabilitas AI', $polaGptZero],
        ] as [$sumber, $label, $polaSumber]) {
            $nilai = self::semuaNilai($norm, $polaSumber);

            if (count($nilai) === 1) {
                return ['persen' => $nilai[0], 'sumber' => $sumber, 'label' => $label, 'ambigu' => false];
            }

            /*
             * Satu berkas bisa memuat LEBIH DARI SATU laporan — mis. dua submission
             * Turnitin yang saling TERTIMPA di koordinat sama. Yang digambar paling
             * akhir berada di lapisan atas, dan itulah yang dilihat admin saat PDF
             * dibuka; nilai sebelumnya tertutup di bawahnya.
             *
             * Jadi yang dipra-isi adalah nilai TERAKHIR (yang tampak), bukan yang
             * pertama ketemu. Tetap ditandai ambigu supaya admin sadar ada nilai
             * lain di berkas itu dan bisa menggantinya bila perlu.
             */
            if (count($nilai) > 1) {
                return [
                    'persen' => end($nilai),
                    'sumber' => $sumber,
                    'label' => $label,
                    'ambigu' => true,
                    'nilai' => $nilai,
                ];
            }
        }

        return null;
    }

    /**
     * Semua persen unik yang cocok dengan sekumpulan pola, URUT SESUAI POSISI
     * KEMUNCULAN di dalam PDF — bukan urut angka. Urutan ini penting: pada PDF
     * yang laporannya saling tertimpa, yang muncul belakangan digambar di
     * lapisan atas dan itulah yang terlihat.
     */
    private static function semuaNilai(string $norm, array $pola): array
    {
        $temuan = []; // offset => persen

        foreach ($pola as $p) {
            if (preg_match_all($p, $norm, $mm, PREG_OFFSET_CAPTURE)) {
                foreach ($mm[1] as $cocok) {
                    if (! is_null($n = self::batasi((int) $cocok[0]))) {
                        $temuan[(int) $cocok[1]] = $n;
                    }
                }
            }
        }

        ksort($temuan); // urut posisi di dokumen

        // Buang duplikat tapi PERTAHANKAN kemunculan TERAKHIR tiap angka,
        // agar nilai lapisan teratas tetap berada di akhir daftar.
        $nilai = [];
        foreach ($temuan as $n) {
            if (($k = array_search($n, $nilai, true)) !== false) {
                unset($nilai[$k]);
            }
            $nilai[] = $n;
        }

        return array_values($nilai);
    }

    /**
     * Teks PDF yang sudah dinormalkan spasinya; null bila gagal.
     *
     * Hasilnya DIINGAT per berkas. Satu unggahan dibaca lebih dari sekali
     * (angka AI, lalu pemeriksaan ada-tidaknya persen untuk memilih pesan),
     * dan menguraikan PDF 30 MB dua kali memakan waktu berkali-kali lipat
     * tanpa menghasilkan apa pun yang baru. Kuncinya memuat waktu ubah dan
     * ukuran, jadi berkas yang berganti isi tidak terbaca dari memo lama.
     */
    private static array $memoTeks = [];

    private static function teksPdf(string $absolutePath): ?string
    {
        if (! is_file($absolutePath)) {
            return null;
        }

        $kunci = $absolutePath.'|'.@filemtime($absolutePath).'|'.@filesize($absolutePath);

        if (array_key_exists($kunci, self::$memoTeks)) {
            return self::$memoTeks[$kunci];
        }

        // Lihat catatan di persenDariPdf(): batas 40MB + memori dinaikkan.
        if (filesize($absolutePath) > self::MAKS_BYTE) {
            return null;
        }

        $text = self::uraikanPdf($absolutePath);

        return self::$memoTeks[$kunci] = $text ? preg_replace('/\s+/', ' ', $text) : null;
    }

    private static function batasi(int $n): ?int
    {
        if ($n < 0 || $n > 100) {
            return null;
        }

        return $n;
    }
}
