<?php

namespace App\Services;

use App\Exceptions\OrchaTidakTerjangkau;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Pemanggil API Orcha Journey.
 *
 * Admin lemon tidak punya akun Orcha. Yang dipercaya Orcha adalah kunci rahasia
 * antar server; siapa admin yang sedang bertindak ikut dikirim sebagai jejak
 * audit saja. Penentu boleh-tidaknya tetap permission di lemon.
 *
 * Semua kegagalan dibungkus jadi OrchaTidakTerjangkau supaya halaman bisa
 * menampilkan pesan yang jelas, bukan layar kosong yang menyesatkan.
 */
class OrchaClient
{
    public function siap(): bool
    {
        return filled(config('orcha.url'))
            && filled(config('orcha.kunci'))
            && ! $this->menunjukDiriSendiri();
    }

    /**
     * Apakah ORCHA_API_URL justru menunjuk aplikasi INI?
     *
     * Di komputer pengembang, Orcha dan lemon berjalan sebagai dua
     * `php artisan serve` yang portnya bisa bertukar tanpa disadari — cukup
     * salah satunya dinyalakan lebih dulu. Bila .env lalu menunjuk port lemon
     * sendiri, lemon memanggil dirinya sendiri; server bawaan PHP hanya
     * melayani satu permintaan pada satu waktu, jadi permintaan dalam tak
     * pernah dilayani dan tiap halaman admin menggantung sampai batas waktu.
     *
     * Sudah terjadi tiga kali (15 Agu, 7 Sep, 8 Sep 2026), dan gejalanya tak
     * pernah menyebut port — hanya "Maximum execution time exceeded" di dalam
     * Guzzle. Lebih baik sambungannya dianggap belum disetel: pesannya jelas,
     * dan panelnya tetap terbuka seketika.
     */
    private function menunjukDiriSendiri(): bool
    {
        /*
         | HANYA saat melayani permintaan HTTP sungguhan.
         |
         | Di luar itu — artisan, antrean, uji — Laravel tetap menyediakan objek
         | permintaan, tetapi isinya dibuat dari APP_URL. Kedua proyek sama-sama
         | menulis APP_URL=localhost:8000 padahal salah satunya jelas tidak di
         | situ, jadi menebak di sana pernah menuduh 83 uji Orcha yang sebenarnya
         | sah. Tidak tahu lebih baik daripada salah menuduh.
         */
        if (app()->runningInConsole()) {
            return false;
        }

        $permintaan = request();

        if (! $permintaan instanceof \Illuminate\Http\Request) {
            return false;
        }

        return self::alamatSama(
            (string) config('orcha.url'),
            $permintaan->getHost(),
            $permintaan->getPort()
        );
    }

    /**
     * Apakah $urlOrcha menunjuk host & port yang sama dengan yang sedang
     * melayani permintaan ini?
     *
     * Dipisah sebagai fungsi murni agar bisa diuji tanpa permintaan HTTP palsu
     * yang justru mewarisi APP_URL yang menyesatkan.
     */
    public static function alamatSama(string $urlOrcha, ?string $inang, ?int $port): bool
    {
        $tujuan = parse_url($urlOrcha);

        // Tanpa port, tidak bisa disimpulkan menunjuk diri sendiri: di produksi
        // lemon dan Orcha bisa satu domain dengan jalur berbeda, dan menolaknya
        // di sana akan mematikan sambungan yang sah.
        if (! isset($tujuan['host'], $tujuan['port']) || $inang === null || $port === null) {
            return false;
        }

        $lokal = ['127.0.0.1', 'localhost', '::1'];

        $hostSama = $tujuan['host'] === $inang
            || (in_array($tujuan['host'], $lokal, true) && in_array($inang, $lokal, true));

        return $hostSama && (int) $tujuan['port'] === $port;
    }

    /**
     * @param  int|null  $detik  Batas waktu khusus; null memakai config('orcha.timeout').
     */
    private function permintaan(?int $detik = null): PendingRequest
    {
        return Http::withHeaders([
            'X-Orcha-Key' => config('orcha.kunci'),
            /*
             | Nama admin, bukan surelnya.
             |
             | Nilai ini berakhir di tempat yang dibaca manusia — jejak "dicatat
             | oleh" pada riwayat penggantian peserta, dan catatan kegiatan
             | Orcha. Surel panjang seperti pt.asthanaciptamandiri@gmail.com
             | memenuhi baris tanpa memberi tahu siapa orangnya, sementara nama
             | justru itu yang dicari saat menelusuri siapa yang mengubah apa.
             | Surel dipakai kalau namanya kosong, supaya jejaknya tidak pernah
             | menunjuk "tidak diketahui" selama masih ada yang bisa disebut.
             */
            'X-Orcha-Admin' => auth()->user()?->name
                ?: (auth()->user()?->email ?? '-'),
            'Accept' => 'application/json',
        ])
            ->when(
                config('orcha.paksa_ipv4'),
                fn (PendingRequest $p) => $p->withOptions(['force_ip_resolve' => 'v4'])
            )
            ->timeout($detik ?: (int) config('orcha.timeout'))
            ->baseUrl(config('orcha.url'));
    }

    /**
     * @throws OrchaTidakTerjangkau
     */
    public function ambil(string $jalur, array $parameter = []): array
    {
        if (! $this->siap()) {
            throw new OrchaTidakTerjangkau('Sambungan ke Orcha belum disetel. Isi ORCHA_API_URL dan ORCHA_API_KEY di .env.');
        }

        try {
            $balasan = $this->permintaan()->get($jalur, $parameter);
        } catch (\Throwable $e) {
            throw new OrchaTidakTerjangkau('Server Orcha tidak bisa dihubungi. Coba lagi beberapa saat lagi.');
        }

        if ($balasan->failed()) {
            throw new OrchaTidakTerjangkau($this->pesanGagal($balasan));
        }

        return $balasan->json() ?? [];
    }

    /**
     * Mengambil berkas mentah (PDF) dari Orcha, bukan JSON.
     *
     * Dipakai untuk kwitansi: berkasnya dibuat di Orcha supaya sama persis
     * dengan yang diterima pelanggan, lalu diteruskan apa adanya oleh lemon.
     *
     * @return array{isi: string, nama: string}
     *
     * @throws OrchaTidakTerjangkau
     */
    public function berkas(string $jalur, array $parameter = []): array
    {
        if (! $this->siap()) {
            throw new OrchaTidakTerjangkau('Sambungan ke Orcha belum disetel. Isi ORCHA_API_URL dan ORCHA_API_KEY di .env.');
        }

        try {
            $balasan = $this->permintaan()->get($jalur, $parameter);
        } catch (\Throwable $e) {
            throw new OrchaTidakTerjangkau('Server Orcha tidak bisa dihubungi. Coba lagi beberapa saat lagi.');
        }

        if ($balasan->failed()) {
            throw new OrchaTidakTerjangkau($this->pesanGagal($balasan));
        }

        // Nama berkasnya ikut apa kata Orcha; kalau tidak disebut, dibuatkan
        // nama sederhana supaya unduhannya tetap punya nama yang masuk akal.
        $nama = 'berkas-orcha.pdf';

        if (preg_match('/filename="?([^"]+)"?/', (string) $balasan->header('Content-Disposition'), $cocok)) {
            $nama = $cocok[1];
        }

        return ['isi' => $balasan->body(), 'nama' => $nama];
    }

    /**
     * @throws OrchaTidakTerjangkau
     */
    public function ubah(string $jalur, array $data = []): array
    {
        if (! $this->siap()) {
            throw new OrchaTidakTerjangkau('Sambungan ke Orcha belum disetel.');
        }

        try {
            $balasan = $this->permintaan()->patch($jalur, $data);
        } catch (\Throwable $e) {
            throw new OrchaTidakTerjangkau('Server Orcha tidak bisa dihubungi. Perubahan belum tersimpan.');
        }

        return $this->bacaBalasan($balasan);
    }

    /**
     * Terjemahkan balasan jadi larik, atau lemparkan pesan yang layak dibaca.
     *
     * @throws OrchaTidakTerjangkau
     */
    private function bacaBalasan(\Illuminate\Http\Client\Response $balasan): array
    {
        if ($balasan->status() === 422) {
            /*
             | Tiga bentuk, karena Orcha memang menolak lewat tiga jalur.
             |
             |   errors  — dari $request->validate(), satu pesan per kolom
             |   pesan   — dari penolakan yang ditulis controller sendiri
             |   message — dari abort(422, '...'), bentuk bawaan Laravel
             |
             | Yang ketiga sebelumnya tidak dibaca, dan itu menelan justru
             | penolakan yang paling menjelaskan: "Nomor ini sudah punya kode
             | rujukan: BUDI-K7QM" sampai ke admin sebagai "Isian ditolak oleh
             | Orcha." Admin lalu menyunting kotak yang salah, menekan Simpan
             | lagi, dan menduga sambungannya bermasalah.
             |
             | Pesannya sudah berbahasa Indonesia di sisi Orcha, jadi cukup
             | diteruskan apa adanya.
             */
            $pesan = collect($balasan->json('errors', []))->flatten()->first()
                ?: $balasan->json('pesan')
                ?: $balasan->json('message');

            // Isinya ikut dibawa: sebagian penolakan menyebut baris mana yang
            // bentrok, dan layar bisa menawarkan jalan keluarnya.
            throw (new OrchaTidakTerjangkau($pesan ?: 'Isian ditolak oleh Orcha.'))
                ->dengan($balasan->json() ?? []);
        }

        if ($balasan->failed()) {
            throw new OrchaTidakTerjangkau($this->pesanGagal($balasan));
        }

        return $balasan->json() ?? [];
    }

    /**
     * Kirim data baru atau perubahan, lengkap dengan gambar bila ada.
     *
     * Gambar diteruskan sebagai multipart ke Orcha — berkasnya disimpan di
     * server Orcha, bukan di lemon, supaya website Orcha tetap bisa
     * menampilkannya tanpa bergantung aplikasi ini.
     *
     * $namaBerkas menentukan NAMA MEDAN berkas tunggalnya di sisi Orcha.
     * Bawaannya 'gambar' karena itu yang dipakai hampir seluruh layar; bukti
     * transfer memakai 'bukti', dan mengirimnya lewat $berkasLain tidak bisa
     * — jalur itu menambahkan '[]' sehingga sampai sebagai larik, lalu
     * validasi `image` di Orcha menolaknya dengan alasan yang tidak
     * menyebutkan sebabnya.
     *
     * @param  \Illuminate\Http\UploadedFile|null  $gambar
     *
     * @throws OrchaTidakTerjangkau
     */
    public function kirim(
        string $jalur,
        array $data = [],
        $gambar = null,
        array $berkasLain = [],
        string $namaBerkas = 'gambar',
    ): array {
        if (! $this->siap()) {
            throw new OrchaTidakTerjangkau('Sambungan ke Orcha belum disetel.');
        }

        try {
            /*
             | Batas waktunya ditentukan SEBELUM berkasnya ditempel, karena
             | yang menentukan bukan besar berkasnya melainkan ada-tidaknya
             | berkas: permintaan berisi teks tetap gagal cepat seperti dulu,
             | yang membawa foto diberi waktu mengirimnya sampai selesai.
             */
            $permintaan = ($gambar || $berkasLain !== [])
                ? $this->permintaan((int) config('orcha.timeout_unggah'))
                : $this->permintaan();

            if ($gambar) {
                $permintaan = $permintaan->attach(
                    $namaBerkas,
                    $this->isiBerkas($gambar),
                    $gambar->getClientOriginalName()
                );
            }

            // Berkas jamak, misalnya gambar tambahan destinasi. Namanya dikirim
            // bergaya `sub_foto[]` supaya sampai di sisi Orcha sebagai larik —
            // satu nama tanpa kurung hanya menyisakan berkas terakhir.
            foreach ($berkasLain as $nama => $daftar) {
                foreach ($daftar as $berkas) {
                    $permintaan = $permintaan->attach(
                        $nama.'[]',
                        $this->isiBerkas($berkas),
                        $berkas->getClientOriginalName()
                    );
                }
            }

            $adaBerkas = (bool) $gambar || $berkasLain !== [];

            // Nilai larik dan boolean harus diratakan dulu: multipart hanya
            // mengenal pasangan nama-nilai berupa teks.
            $balasan = $permintaan->post($jalur, $adaBerkas ? $this->ratakan($data) : $data);
        } catch (OrchaTidakTerjangkau $e) {
            /*
             | Dilempar ulang APA ADANYA. Tanpa cabang ini, penolakan berkas
             | kosong dari isiBerkas() ikut tertangkap di bawah dan diganti
             | kalimat "server tidak bisa dihubungi" — persis kebohongan yang
             | hendak dibereskannya.
             */
            throw $e;
        } catch (\Throwable $e) {
            throw new OrchaTidakTerjangkau('Server Orcha tidak bisa dihubungi. Data belum tersimpan.');
        }

        return $this->bacaBalasan($balasan);
    }

    /**
     * Isi sebuah berkas unggahan, dan menolak yang KOSONG lebih dulu.
     *
     * Berkas nol byte membuat Guzzle melempar "A 'contents' key is
     * required" — galat yang tertangkap sebagai "Server Orcha tidak bisa
     * dihubungi", padahal tidak ada apa pun yang salah dengan sambungannya.
     * Admin lalu mencoba lagi berkali-kali dengan berkas yang sama.
     *
     * Ukuran yang dilaporkan berkas unggahan Livewire TIDAK bisa dipakai
     * memeriksanya: ia dibaca dari nama berkas sementara, bukan dari
     * cakram, jadi berkas yang gagal tersalin tetap mengaku 90 KB.
     *
     * @param  \Illuminate\Http\UploadedFile|\Livewire\Features\SupportFileUploads\TemporaryUploadedFile  $berkas
     *
     * @throws OrchaTidakTerjangkau
     */
    private function isiBerkas($berkas): string
    {
        $isi = (string) @file_get_contents((string) $berkas->getRealPath());

        if ($isi === '') {
            throw new OrchaTidakTerjangkau(
                'Berkas "'.$berkas->getClientOriginalName().'" kosong atau gagal dibaca. '
                .'Coba pilih ulang berkasnya.'
            );
        }

        return $isi;
    }

    /**
     * @throws OrchaTidakTerjangkau
     */
    /**
     * Mengunggah SATU berkas bernama, bukan gambar etalase dan bukan berkas jamak.
     *
     * kirim() menempelkan berkas jamaknya bergaya `nama[]` supaya sampai di
     * Orcha sebagai larik. Untuk berkas tunggal yang divalidasi `file` di sana,
     * kurung siku itu justru membuatnya tidak pernah cocok. Dipisahkan di sini
     * daripada menambah cabang pada kirim() yang sudah dipakai banyak formulir.
     *
     * @param  \Illuminate\Http\UploadedFile|\Livewire\Features\SupportFileUploads\TemporaryUploadedFile  $berkas
     *
     * @throws OrchaTidakTerjangkau
     */
    public function unggah(string $jalur, string $nama, $berkas, array $data = []): array
    {
        if (! $this->siap()) {
            throw new OrchaTidakTerjangkau('Sambungan ke Orcha belum disetel.');
        }

        /*
         | Isinya dibaca lewat get(), bukan file_get_contents(getRealPath()).
         |
         | Berkas unggahan Livewire tinggal di cakram `livewire-tmp`, dan
         | getRealPath()-nya tidak selalu menunjuk berkas yang benar-benar bisa
         | dibaca — di uji ia gagal diam-diam. Dibaca DI LUAR try supaya
         | kegagalan membaca berkas tidak ikut tersamar jadi "server tidak bisa
         | dihubungi", pesan yang membuat admin menyalahkan jaringan padahal
         | jaringannya baik-baik saja.
         */
        $isi = method_exists($berkas, 'get') ? $berkas->get() : null;

        // Dua jalan karena keduanya bisa kosong sendiri-sendiri: get() milik
        // berkas sementara Livewire membaca cakram `livewire-tmp`, dan jalur
        // nyatanya tidak selalu ada. Yang mana pun berhasil, itu yang dipakai.
        if (blank($isi)) {
            $jalurNyata = $berkas->getRealPath();
            $isi = $jalurNyata && is_readable($jalurNyata) ? file_get_contents($jalurNyata) : '';
        }

        // Berkas kosong ditolak di sini, bukan dibiarkan jadi galat multipart
        // yang muncul sebagai "server tidak bisa dihubungi" — pesan yang
        // membuat admin menyalahkan jaringan padahal berkasnyalah yang rusak.
        if ($isi === '') {
            throw new OrchaTidakTerjangkau('Berkasnya kosong atau tidak terbaca. Coba unggah ulang.');
        }

        try {
            $balasan = $this->permintaan((int) config('orcha.timeout_unggah'))
                ->attach($nama, $isi, $berkas->getClientOriginalName())
                ->post($jalur, $this->ratakan($data));
        } catch (\Throwable $e) {
            throw new OrchaTidakTerjangkau('Server Orcha tidak bisa dihubungi. Berkas belum terkirim.');
        }

        return $this->bacaBalasan($balasan);
    }

    /**
     * @param  array<string, mixed>  $data  Badan permintaan, untuk penghapusan
     *                                      yang perlu menunjuk BAGIAN dari
     *                                      sumbernya — mis. satu lembar bukti
     *                                      dari sebuah pembayaran.
     */
    public function hapus(string $jalur, array $data = []): array
    {
        if (! $this->siap()) {
            throw new OrchaTidakTerjangkau('Sambungan ke Orcha belum disetel.');
        }

        try {
            $balasan = $this->permintaan()->delete($jalur, $data);
        } catch (\Throwable $e) {
            throw new OrchaTidakTerjangkau('Server Orcha tidak bisa dihubungi. Data belum dihapus.');
        }

        return $this->bacaBalasan($balasan);
    }

    /**
     * Ubah larik bersarang jadi pasangan bergaya `fasilitas[0]`, dan boolean
     * jadi 1/0 — bentuk yang dipahami multipart.
     */
    private function ratakan(array $data, string $awalan = ''): array
    {
        $hasil = [];

        foreach ($data as $kunci => $nilai) {
            $nama = $awalan === '' ? (string) $kunci : "{$awalan}[{$kunci}]";

            if (is_array($nilai)) {
                $hasil += $this->ratakan($nilai, $nama);
            } elseif (is_bool($nilai)) {
                $hasil[$nama] = $nilai ? '1' : '0';
            } elseif ($nilai !== null) {
                $hasil[$nama] = (string) $nilai;
            }
        }

        return $hasil;
    }

    /**
     * Ringkasan untuk badge sidebar.
     *
     * Disimpan sebentar dan dibungkus rescue: sidebar tampil di setiap halaman
     * lemon, jadi Orcha yang sedang mati tidak boleh ikut mematikan lemon.
     */
    public function perluDitindak(): int
    {
        if (! $this->siap()) {
            return 0;
        }

        return Cache::remember('orcha.perlu-ditindak', now()->addMinute(), function () {
            return rescue(function () {
                $angka = $this->ambil('/dashboard')['data']['perlu_ditindak'] ?? [];

                return (int) array_sum($angka);
            }, 0, false);
        });
    }

    /**
     * Agenda Orcha untuk Kalender Kegiatan — keberangkatan rombongan dan
     * penyewaan kendaraan dalam satu rentang tanggal.
     *
     * Dibungkus rescue dan memulangkan larik KOSONG saat gagal, bukan
     * melempar. Kalender itu halaman milik lemon sendiri yang isinya tetap
     * berguna tanpa Orcha; menjatuhkannya hanya karena sambungan ke aplikasi
     * lain sedang putus berarti menghukum admin yang cuma ingin melihat
     * jadwal rapatnya.
     *
     * Pemanggil membedakan "kosong" dari "gagal" lewat $galat yang diisi di
     * sini — tanpa itu, Orcha mati akan terbaca sebagai bulan tanpa
     * keberangkatan, dan itu kabar yang jauh lebih berbahaya daripada
     * pemberitahuan galat.
     *
     * Disimpan semenit: kalender digambar ulang tiap kali admin menekan panah
     * bulan atau mengetuk tombol saring, dan tiap gambar ulang akan jadi satu
     * permintaan HTTP ke server lain.
     *
     * @param  string|null  $galat  diisi pesan kegagalan bila ada
     * @return array<int, array<string, mixed>>
     */
    public function kalender(string $dari, string $sampai, ?string &$galat = null): array
    {
        $galat = null;

        if (! $this->siap()) {
            return [];
        }

        $kunci = 'orcha.kalender.'.$dari.'.'.$sampai;
        $pesan = null;

        $hasil = Cache::remember($kunci, now()->addMinute(), function () use ($dari, $sampai, &$pesan) {
            return rescue(function () use ($dari, $sampai) {
                return $this->ambil('/kalender', ['dari' => $dari, 'sampai' => $sampai])['data'] ?? [];
            }, function (\Throwable $e) use (&$pesan) {
                $pesan = $e->getMessage();

                /*
                 | null, BUKAN [].
                 |
                 | Keduanya sama-sama "tidak ada isi" bagi pemanggil, tetapi
                 | tidak bagi cache: Cache::remember menganggap nilai null yang
                 | tersimpan sebagai TIDAK ADA, jadi panggilan berikutnya
                 | mencoba lagi. Larik kosong justru tersimpan utuh — dan itu
                 | berarti kegagalan sesaat ikut dibekukan semenit penuh. Admin
                 | yang menyegarkan halaman setelah Orcha hidup kembali akan
                 | tetap melihat kalender tanpa keberangkatan, tanpa tahu
                 | kenapa.
                 */
                return null;
            }, false);
        });

        $galat = $pesan;

        return $hasil ?? [];
    }

    private function pesanGagal(\Illuminate\Http\Client\Response $balasan): string
    {
        $kode = $balasan->status();

        /*
         | Orcha sering sudah menjelaskan sendiri apa yang salah — "Nomor
         | WhatsApp pelanggan belum diisi", "Peserta baru 2 orang sementara
         | trip ini baru balik modal mulai 5 orang". Menggantinya dengan
         | "Orcha membalas dengan kode 422" membuang satu-satunya kalimat
         | yang bisa ditindaklanjuti admin, dan menyisakan angka yang harus
         | dicari artinya ke orang lain.
         |
         | HANYA 422 — penolakan yang berasal dari aturan bisnis, yang
         | memang cuma Orcha yang tahu rinciannya. Sisanya urusan sambungan:
         | untuk 401 kalimat kami ("pastikan ORCHA_API_KEY sama persis di
         | kedua aplikasi") menyebutkan langkah yang harus diambil, sementara
         | "Kunci API tidak sah" dari Orcha hanya mengulang bahwa ada yang
         | salah. Galat 5xx juga tetap kalimat kami, karena isinya biasanya
         | jejak teknis yang bukan urusan admin.
         */
        $pesanOrcha = trim((string) ($balasan->json('pesan') ?? ''));

        /*
         | 422 DAN 409.
         |
         | 409 dipakai Orcha untuk satu hal: data ini baru saja diubah orang
         | lain. Kalimatnya menyebut siapa dan kapan, lalu menyuruh mengulang
         | suntingan di atas data yang baru — satu-satunya penjelasan yang
         | membuat admin paham mengapa angkanya tidak tersimpan. Diganti jadi
         | "Orcha membalas dengan kode 409" ia akan menekan Simpan lagi, dan
         | ditolak lagi, tanpa pernah tahu sebabnya.
         */
        if (in_array($kode, [409, 422], true) && $pesanOrcha !== '') {
            return $pesanOrcha;
        }

        return match ($kode) {
            401 => 'Kunci API Orcha ditolak. Pastikan ORCHA_API_KEY sama persis di kedua aplikasi.',
            403 => 'IP server ini belum diizinkan oleh Orcha.',
            404 => 'Data yang diminta tidak ada di Orcha.',
            409 => 'Data ini baru saja diubah orang lain. Muat ulang layarnya dulu.',
            429 => 'Terlalu banyak permintaan ke Orcha. Tunggu sebentar.',
            503 => 'Orcha belum menyalakan API-nya (ORCHA_API_KEY di sisi Orcha masih kosong).',
            default => "Orcha membalas dengan kode {$kode}.",
        };
    }
}
