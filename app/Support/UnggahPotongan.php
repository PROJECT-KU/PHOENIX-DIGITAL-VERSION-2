<?php

namespace App\Support;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;

/**
 * Berkas yang sedang diunggah POTONG DEMI POTONG, beserta catatan siapa
 * pemiliknya.
 *
 * Kenapa ada sama sekali: pengunggah bawaan Livewire mengirim satu berkas
 * dalam SATU permintaan POST. Kalau sambungannya putus di detik terakhir,
 * semua yang sudah terkirim hilang dan admin mengulang dari nol. Pada bukti
 * transfer berukuran belasan MB lewat tethering, itu bukan kejadian langka —
 * dan yang paling merugikan bukan waktunya, melainkan admin yang akhirnya
 * memilih TIDAK melampirkan buktinya.
 *
 * Potongan yang sudah sampai disimpan di cakram, jadi "coba lagi" menyambung
 * dari byte terakhir yang diterima, bukan dari awal.
 *
 * Dua hal yang menentukan bentuknya:
 *
 * 1. Id unggahan disimpan di SESI, tidak pernah diterima apa adanya dari
 *    peramban. Kalau idnya cuma ditebak dari permintaan, siapa pun yang
 *    menebak id orang lain bisa menempelkan byte ke berkas orang itu —
 *    atau menyelesaikannya lebih awal. Sesi membuat id hanya berarti bagi
 *    peramban yang memulainya.
 *
 * 2. Hasil akhirnya ditaruh di folder unggahan sementara Livewire dengan
 *    penamaan Livewire, supaya komponen pemanggilnya tetap menerima berkas
 *    sementara biasa. Tidak ada satu pun komponen yang perlu tahu bahwa
 *    berkasnya datang berpotongan — validasi, ->store(), dan aturan `image`
 *    bekerja persis seperti sebelumnya.
 */
class UnggahPotongan
{
    /** Kunci di sesi tempat seluruh unggahan milik peramban ini dicatat. */
    public const KUNCI = 'unggah_potongan';

    /** Kunci di sesi tempat hasil pemeriksaan berkas yang SUDAH selesai. */
    public const KUNCI_PERIKSA = 'unggah_periksa';

    /**
     * Besar satu potongan.
     *
     * 2 MB, bukan sebesar-besarnya. Batas `post_max_size` di mesin
     * pengembangan ini 30 MB dan di hosting 100 MB; potongan 2 MB lewat di
     * bawah keduanya dengan jarak lebar, dan itu berarti berkas 60 MB bisa
     * diunggah di mesin yang `post_max_size`-nya cuma 30 MB — hal yang
     * mustahil dengan pengunggah satu-tembakan.
     */
    public const POTONGAN = 2097152;

    /**
     * Berapa banyak unggahan yang boleh menggantung sekaligus per peramban.
     *
     * Tanpa batas ini, satu pengunjung bisa memulai ribuan unggahan dan
     * meninggalkan potongannya di cakram. Dua belas cukup untuk layar yang
     * paling banyak medan unggahnya, dan jauh dari jumlah yang merepotkan.
     */
    public const MAKS_MENGGANTUNG = 12;

    public static function folder(): string
    {
        return storage_path('app/unggah-potongan');
    }

    /** Batas ukuran satu berkas, dalam byte — diturunkan dari aturan Livewire. */
    public static function batasByte(): int
    {
        foreach (FileUploadConfiguration::rules() as $aturan) {
            if (is_string($aturan) && str_starts_with($aturan, 'max:')) {
                return ((int) substr($aturan, 4)) * 1024;
            }
        }

        return 12288 * 1024;
    }

    /**
     * Catatan seluruh unggahan milik peramban ini.
     *
     * @return array<string, array{nama: string, ukuran: int, jenis: string, dibuat: int}>
     */
    public static function semua(): array
    {
        $semua = Session::get(self::KUNCI, []);

        return is_array($semua) ? $semua : [];
    }

    public static function meta(string $id): ?array
    {
        $meta = self::semua()[$id] ?? null;

        return is_array($meta) ? $meta : null;
    }

    public static function mulai(string $nama, int $ukuran, string $jenis): string
    {
        self::bersihkanLama();

        $id = (string) Str::uuid();

        $semua = self::semua();
        $semua[$id] = [
            'nama' => $nama,
            'ukuran' => $ukuran,
            'jenis' => $jenis,
            'dibuat' => time(),
        ];

        Session::put(self::KUNCI, $semua);

        @mkdir(self::folder(), 0775, true);
        file_put_contents(self::jalur($id), '');

        return $id;
    }

    public static function jalur(string $id): string
    {
        /*
         | basename() bukan basa-basi: id yang dipakai di sini SELALU berasal
         | dari sesi, tetapi jalur berkas yang dirakit dari nilai apa pun
         | tetap dirangkai lewat satu pintu yang tidak bisa keluar folder.
         | Kalau suatu saat ada pemanggil baru yang lupa memeriksa sesinya
         | lebih dulu, yang terjadi adalah berkas tidak ketemu — bukan
         | ".env" terbaca.
         */
        return self::folder().'/'.basename($id).'.part';
    }

    /** Berapa byte yang sudah benar-benar ada di cakram untuk unggahan ini. */
    public static function diterima(string $id): int
    {
        $jalur = self::jalur($id);

        return is_file($jalur) ? (int) filesize($jalur) : 0;
    }

    public static function hapus(string $id): void
    {
        @unlink(self::jalur($id));

        $semua = self::semua();
        unset($semua[$id]);
        Session::put(self::KUNCI, $semua);
    }

    /**
     * Membuang potongan yang ditinggalkan.
     *
     * Dipanggil tiap kali ada unggahan baru dimulai, jadi folder ini tidak
     * pernah tumbuh tanpa ada yang membereskannya — penjadwal di hosting ini
     * sudah punya riwayat mati diam-diam, dan kebersihan folder yang
     * bergantung padanya berarti cakram penuh tanpa ada yang tahu.
     */
    public static function bersihkanLama(int $umurDetik = 86400): void
    {
        $folder = self::folder();

        if (! is_dir($folder)) {
            return;
        }

        $batas = time() - $umurDetik;

        foreach (glob($folder.'/*.part') ?: [] as $berkas) {
            if (@filemtime($berkas) < $batas) {
                @unlink($berkas);
            }
        }

        $semua = self::semua();
        foreach ($semua as $id => $meta) {
            if ((int) ($meta['dibuat'] ?? 0) < $batas) {
                unset($semua[$id]);
            }
        }
        Session::put(self::KUNCI, $semua);
    }

    /**
     * Nama berkas di folder sementara Livewire.
     *
     * Bentuknya WAJIB sama persis dengan yang dipakai Livewire sendiri —
     * acak + nama asli tersandi base64 + ekstensi — karena nama asli berkas
     * dibaca kembali DARI nama itu. Salah bentuk berarti komponen yang
     * memanggil getClientOriginalName() memulangkan sampah.
     */
    public static function namaSementara(string $namaAsli): string
    {
        $acak = Str::random(30);
        $meta = str_replace('/', '_', '-meta'.base64_encode($namaAsli).'-');
        $ekstensi = pathinfo($namaAsli, PATHINFO_EXTENSION);

        return $acak.$meta.($ekstensi !== '' ? '.'.strtolower($ekstensi) : '');
    }

    /** Mencatat hasil pemeriksaan berkas yang sudah utuh, dibaca tampilan. */
    public static function catatPeriksa(string $berkas, array $hasil): void
    {
        $catatan = Session::get(self::KUNCI_PERIKSA, []);
        $catatan = is_array($catatan) ? $catatan : [];

        /*
         | Dibatasi 50 catatan terakhir. Ini menumpang di sesi, dan sesi
         | disimpan utuh tiap permintaan; dibiarkan tumbuh, satu admin yang
         | mengunggah ratusan berkas dalam satu sesi membuat setiap
         | permintaan berikutnya membawa muatan yang makin berat.
         */
        $catatan[$berkas] = $hasil;
        if (count($catatan) > 50) {
            $catatan = array_slice($catatan, -50, null, true);
        }

        Session::put(self::KUNCI_PERIKSA, $catatan);
    }

    /**
     * Hasil pemeriksaan sebuah berkas sementara, atau null bila tidak ada.
     *
     * Null berarti "belum diperiksa", BUKAN "gagal". Berkas yang diunggah
     * lewat jalur lama Livewire — mis. saat JavaScript tidak jalan — memang
     * tidak pernah melewati pemeriksaan ini, dan menyebutnya gagal akan
     * berbohong tentang berkas yang sebenarnya baik-baik saja.
     */
    public static function periksa(string $berkas): ?array
    {
        $catatan = Session::get(self::KUNCI_PERIKSA, []);

        return is_array($catatan) && isset($catatan[$berkas]) && is_array($catatan[$berkas])
            ? $catatan[$berkas]
            : null;
    }
}
