<?php

namespace App\Http\Controllers;

use App\Support\UnggahPotongan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;

/**
 * Menerima berkas potong demi potong, dan bisa disambung kalau putus.
 *
 * Empat pintu, dipakai berurutan oleh pengunggah di peramban:
 *
 *   POST   /unggah/mulai        — daftarkan berkasnya, dapat id
 *   GET    /unggah/{id}         — "sudah sampai byte ke berapa?"
 *   PATCH  /unggah/{id}         — tempelkan satu potongan
 *   POST   /unggah/{id}/selesai — periksa keutuhannya, serahkan ke Livewire
 *   DELETE /unggah/{id}         — batal, buang potongannya
 *
 * Pintu kedua itulah yang membuat "coba lagi" tidak mengulang dari nol:
 * peramban bertanya dulu berapa yang sudah diterima, lalu melanjutkan dari
 * situ. Tanpa pintu itu, peramban hanya bisa menebak — dan tebakan yang
 * meleset satu byte merusak berkasnya tanpa ada yang tahu sampai berkasnya
 * dibuka berbulan-bulan kemudian.
 *
 * Id unggahan SELALU dicocokkan ke sesi lebih dulu. Id yang tidak ada di sesi
 * peramban ini dijawab 404 — bukan 403 — supaya menebak id orang lain tidak
 * memberi tahu apakah id itu ada.
 */
class UnggahPotonganController extends Controller
{
    public function mulai(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'ukuran' => ['required', 'integer', 'min:1', 'max:'.UnggahPotongan::batasByte()],
            'jenis' => ['nullable', 'string', 'max:150'],
        ], [
            'ukuran.max' => 'Berkasnya lebih besar daripada batas '.$this->batasTerbaca().'.',
        ]);

        if (count(UnggahPotongan::semua()) >= UnggahPotongan::MAKS_MENGGANTUNG) {
            UnggahPotongan::bersihkanLama(0);
        }

        if (count(UnggahPotongan::semua()) >= UnggahPotongan::MAKS_MENGGANTUNG) {
            return response()->json([
                'pesan' => 'Terlalu banyak unggahan berjalan sekaligus. Selesaikan dulu yang sedang berjalan.',
            ], 429);
        }

        /*
         | Nama berkas dibersihkan di SINI, bukan di peramban.
         |
         | Nama ini ikut masuk ke nama berkas sementara, dan dari situ dibaca
         | kembali sebagai "nama asli" oleh komponen yang memakainya. Nama
         | yang memuat jalur ("../../x.php") atau garis miring akan
         | membingungkan pembacanya, jadi yang tersisa hanya nama berkas
         | polos.
         */
        $nama = basename(str_replace('\\', '/', $data['nama']));
        $nama = $nama === '' ? 'berkas' : $nama;

        $id = UnggahPotongan::mulai($nama, (int) $data['ukuran'], (string) ($data['jenis'] ?? ''));

        return response()->json([
            'id' => $id,
            'diterima' => 0,
            'potongan' => UnggahPotongan::POTONGAN,
        ]);
    }

    public function keadaan(Request $request, string $id): JsonResponse
    {
        abort_unless(UnggahPotongan::meta($id), 404);

        return response()->json(['diterima' => UnggahPotongan::diterima($id)]);
    }

    public function tambah(Request $request, string $id): JsonResponse
    {
        $meta = UnggahPotongan::meta($id);
        abort_unless($meta, 404);

        $mulaiDari = (int) $request->header('X-Mulai', '-1');
        $adaSekarang = UnggahPotongan::diterima($id);

        /*
         | Potongan yang tidak nyambung DITOLAK, tidak ditempel.
         |
         | Dua permintaan yang berangkat bersamaan — yang mudah terjadi saat
         | jaringan tersendat dan peramban mencoba ulang sendiri — akan
         | sama-sama ingin menempel di ujung. Yang kedua, kalau diterima apa
         | adanya, menggandakan satu potongan dan berkasnya rusak tanpa ada
         | yang tahu. 409 di sini menyuruh peramban bertanya ulang dan
         | melanjutkan dari angka yang benar.
         */
        if ($mulaiDari !== $adaSekarang) {
            return response()->json([
                'pesan' => 'Potongannya tidak nyambung.',
                'diterima' => $adaSekarang,
            ], 409);
        }

        $isi = $request->getContent();
        $panjang = strlen($isi);

        if ($panjang === 0) {
            return response()->json(['pesan' => 'Potongannya kosong.'], 422);
        }

        if ($adaSekarang + $panjang > (int) $meta['ukuran']) {
            return response()->json([
                'pesan' => 'Potongannya melebihi ukuran yang didaftarkan.',
                'diterima' => $adaSekarang,
            ], 422);
        }

        file_put_contents(UnggahPotongan::jalur($id), $isi, FILE_APPEND);

        return response()->json(['diterima' => UnggahPotongan::diterima($id)]);
    }

    public function selesai(Request $request, string $id): JsonResponse
    {
        $meta = UnggahPotongan::meta($id);
        abort_unless($meta, 404);

        $data = $request->validate([
            'crc' => ['nullable', 'string', 'max:16'],
            'terima' => ['nullable', 'string', 'max:500'],
        ]);

        $jalur = UnggahPotongan::jalur($id);
        $ada = UnggahPotongan::diterima($id);
        $harusnya = (int) $meta['ukuran'];

        if ($ada !== $harusnya) {
            return response()->json([
                'pesan' => 'Berkasnya belum utuh — baru '.$ada.' dari '.$harusnya.' byte.',
                'diterima' => $ada,
            ], 409);
        }

        /*
         | Tiga pemeriksaan, dan ketiganya menjawab pertanyaan yang berbeda.
         |
         | ukuran  — apakah semua byte sampai?
         | crc     — apakah byte yang sampai SAMA dengan yang dikirim?
         |           Ini yang menangkap potongan ganda atau tertukar urutannya;
         |           ukuran yang pas tidak membuktikan isinya benar.
         | jenis   — apakah isinya memang jenis berkas yang diakui namanya?
         |           Nama berakhiran .jpg tidak membuat isinya gambar.
         |
         | Yang GAGAL tidak dibuang diam-diam. Berkasnya tetap diserahkan,
         | tetapi ditandai belum terverifikasi, supaya yang memutuskan tetap
         | orang — bukan pemeriksa yang bisa saja keliru pada berkas yang
         | sebenarnya baik.
         */
        $crcServer = hash_file('crc32b', $jalur) ?: '';
        $crcPeramban = strtolower((string) ($data['crc'] ?? ''));
        $crcCocok = $crcPeramban === '' ? null : hash_equals($crcServer, $crcPeramban);

        $jenisNyata = $this->jenisNyata($jalur);
        $jenisCocok = $this->jenisDiterima($jenisNyata, $meta['nama'], (string) ($data['terima'] ?? ''));

        $namaSementara = UnggahPotongan::namaSementara($meta['nama']);
        $tujuan = FileUploadConfiguration::path($namaSementara);

        FileUploadConfiguration::storage()->put($tujuan, file_get_contents($jalur));

        UnggahPotongan::hapus($id);

        $terverifikasi = $crcCocok === true && $jenisCocok === true;

        $hasil = [
            'terverifikasi' => $terverifikasi,
            'utuh' => $crcCocok,
            'jenis_cocok' => $jenisCocok,
            'jenis' => $jenisNyata,
            'ukuran' => $harusnya,
            'nama' => $meta['nama'],
        ];

        UnggahPotongan::catatPeriksa($namaSementara, $hasil);

        return response()->json(['berkas' => $namaSementara] + $hasil);
    }

    public function batal(Request $request, string $id): JsonResponse
    {
        abort_unless(UnggahPotongan::meta($id), 404);

        UnggahPotongan::hapus($id);

        return response()->json(['dibatalkan' => true]);
    }

    /** Jenis berkas menurut ISINYA, bukan menurut namanya. */
    private function jenisNyata(string $jalur): string
    {
        $info = @finfo_open(FILEINFO_MIME_TYPE);

        if ($info === false) {
            return 'application/octet-stream';
        }

        $jenis = @finfo_file($info, $jalur);
        finfo_close($info);

        return is_string($jenis) && $jenis !== '' ? $jenis : 'application/octet-stream';
    }

    /**
     * Apakah jenis nyatanya termasuk yang diminta medan ini?
     *
     * `$terima` isinya persis atribut accept milik medannya (".pdf,image/*").
     * Kosong berarti medannya tidak membatasi apa pun — dan dalam hal itu
     * jawabannya true, bukan null: tidak ada aturan yang dilanggar.
     */
    private function jenisDiterima(string $jenisNyata, string $nama, string $terima): bool
    {
        $terima = trim($terima);

        if ($terima === '') {
            return true;
        }

        $ekstensi = '.'.strtolower(pathinfo($nama, PATHINFO_EXTENSION));

        foreach (explode(',', $terima) as $pola) {
            $pola = strtolower(trim($pola));

            if ($pola === '') {
                continue;
            }

            if (str_starts_with($pola, '.')) {
                if ($pola === $ekstensi) {
                    return true;
                }

                continue;
            }

            if (str_ends_with($pola, '/*')) {
                if (str_starts_with($jenisNyata, substr($pola, 0, -1))) {
                    return true;
                }

                continue;
            }

            if ($pola === $jenisNyata) {
                return true;
            }
        }

        return false;
    }

    private function batasTerbaca(): string
    {
        return round(UnggahPotongan::batasByte() / 1048576).' MB';
    }
}
