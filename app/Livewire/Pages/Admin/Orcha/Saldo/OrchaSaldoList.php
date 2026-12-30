<?php

namespace App\Livewire\Pages\Admin\Orcha\Saldo;

use App\Livewire\Pages\Admin\Orcha\Concerns\IsianRupiah;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Titipan saldo pelanggan: uang yang sudah di kas kami tetapi belum terpakai.
 *
 * Layar ini lahir dari cacat yang DIAM selama berbulan-bulan. Tabel titipannya
 * berdiri di Orcha sejak 25 November 2026, ditulis oleh perpindahan paket yang
 * kelebihan bayar — dan tidak pernah dibaca oleh satu baris kode pun, di kedua
 * sisi. Uang pelanggan tercatat rapi di basis data tanpa seorang pun yang bisa
 * melihatnya.
 *
 * Akibatnya bukan teoretis: pelanggan yang kelebihan bayar menyetor ULANG
 * penuh untuk trip berikutnya sementara titipannya menggantung, dan satu-satunya
 * yang tahu adalah admin yang kebetulan mengerjakannya waktu itu. Begitu ia
 * libur, uang itu hilang dari ingatan organisasi.
 *
 * Mencatat titipan BARU dengan tangan ikut ada di sini, dan itu bukan tambahan
 * yang dipaksakan: kelebihan bayar lahir dari banyak hal yang tidak lewat
 * jalur pindah-paket — peserta berkurang setelah DP masuk, pembatalan yang
 * dananya dipilih disimpan, transfer yang nominalnya dilebihkan sendiri oleh
 * pelanggan. Tanpa jalur manual, semua keadaan itu kembali jadi catatan di
 * buku.
 *
 * MEMAKAINYA tidak di sini, melainkan di layar pesanan yang mau dibayar —
 * tombol "Pakai titipan" di detail pendaftaran. Sebabnya: yang memakainya
 * selalu sedang membuka sebuah pesanan, bukan sedang membuka daftar titipan.
 */
class OrchaSaldoList extends Component
{
    use IsianRupiah;
    use MemanggilOrcha;
    use WithFileUploads;

    /*
     | Keadaan yang sedang dilihat ikut ke alamat, sama seperti saringan lain.
     |
     | Bawaannya 'tersedia' — yang ditanyakan saat layar ini dibuka adalah
     | "titipan siapa yang masih kami pegang", bukan riwayat seluruh titipan
     | yang pernah ada. Daftar yang bawaannya memuat yang sudah terpakai
     | membuat angka di kepala admin selalu lebih besar daripada kenyataannya.
     */
    #[Url(as: 'keadaan', except: 'tersedia')]
    public string $keadaan = 'tersedia';

    /*
     | Dua cara melihat daftar yang sama, dan keduanya menjawab pertanyaan
     | yang berbeda.
     |
     | Per BARIS menjawab "titipan mana ini" — yang ditanyakan saat satu
     | baris sedang dipersoalkan. Per ORANG menjawab "siapa saja yang punya
     | titipan di kami, dan berapa" — yang ditanyakan saat layarnya DIBUKA.
     |
     | Bawaannya per baris, bukan per orang: tombol-tombolnya (betulkan,
     | kembalikan, hapus) semuanya bekerja pada baris, dan tampilan yang
     | bawaannya tidak punya satu pun tombol terbaca sebagai layar yang
     | belum jadi.
     */
    #[Url(as: 'lihat', except: 'baris')]
    public string $kelompok = 'baris';

    public function updatedKelompok(): void
    {
        $this->halaman = 1;

        // Jendela yang masih terbuka mengacu ke baris yang tidak ada di
        // tampilan per orang — ditutup, bukan dibiarkan menggantung.
        $this->tutupUbah();
        $this->tutupKembalikan();
    }

    /**
     * Dari satu orang di daftar per-orang, turun ke titipan-titipannya.
     *
     * Tanpa ini tampilan per orang jadi jalan buntu: ia memberi tahu bahwa
     * Pak Hadi punya Rp 3.200.000 dalam empat titipan, lalu tidak
     * menyediakan satu pun cara melihat keempatnya — admin harus menyalin
     * nomornya, berpindah tampilan, dan menempelkannya ke kotak cari.
     *
     * Keadaannya ikut dikembalikan ke 'tersedia': angka yang baru saja
     * dibaca admin adalah jumlah yang masih bisa dipakai, dan mendarat di
     * daftar yang memuat yang sudah terpakai membuat barisnya tidak
     * berjumlah segitu.
     */
    public function lihatTitipanOrang(string $whatsapp): void
    {
        $this->kelompok = 'baris';
        $this->keadaan = 'tersedia';
        $this->cari = $whatsapp;
        $this->halaman = 1;
    }

    public bool $tambah = false;

    /** Baris yang sedang tampil, diisi ulang tiap render. */
    public array $barisTerakhir = [];

    /** @var array<string, string> */
    public array $isian = ['whatsapp' => '', 'nama' => '', 'asal_kode' => '', 'alasan' => ''];

    /** Teks bertitik — "1.500.000", bukan 1500000. Dirapikan di server. */
    public string $nominal = '';

    public function updatedKeadaan(): void
    {
        $this->halaman = 1;
    }

    /**
     * Menyaring ke titipan yang sudah lama diam.
     *
     * Metode tersendiri, bukan `$set('keadaan', 'mengendap')` di markah:
     * halamannya WAJIB ikut kembali ke 1. Tanpa itu, admin yang sedang di
     * halaman 3 lalu menekan peringatannya mendarat di halaman 3 dari
     * daftar yang cuma punya satu halaman — dan membaca layar kosong
     * sebagai "ternyata tidak ada yang mengendap".
     */
    public function lihatMengendap(): void
    {
        // Sama seperti lihatMintaKembali(): tampilan per orang tidak punya
        // keadaan, jadi pitanya harus ikut mengembalikan kelompoknya.
        $this->kelompok = 'baris';
        $this->keadaan = 'mengendap';
        $this->halaman = 1;
    }

    /**
     * Menyaring ke titipan yang pelanggannya sudah dijanjikan uangnya balik.
     *
     * Metode tersendiri dengan alasan yang sama seperti lihatMengendap():
     * halamannya WAJIB ikut kembali ke 1, kalau tidak admin yang sedang di
     * halaman 3 mendarat di halaman kosong dan membacanya sebagai "ternyata
     * tidak ada".
     *
     * Dan satu alasan tambahan: tampilan per-orang tidak punya keadaan.
     * Menekan pitanya dari sana harus ikut mengembalikan kelompoknya ke
     * baris, kalau tidak saringannya terkirim ke jalur yang mengabaikannya
     * dan layarnya tampak tidak menanggapi apa pun.
     */
    public function lihatMintaKembali(): void
    {
        $this->kelompok = 'baris';
        $this->keadaan = 'minta_kembali';
        $this->halaman = 1;
    }

    public function updatedNominal(): void
    {
        $this->nominal = trim($this->nominal) === ''
            ? ''
            : number_format($this->angkaDari($this->nominal), 0, ',', '.');
    }

    public function bukaTambah(): void
    {
        $this->tambah = true;
        $this->isian = ['whatsapp' => '', 'nama' => '', 'asal_kode' => '', 'alasan' => ''];
        $this->nominal = '';
        $this->resetValidation();
    }

    public function tutup(): void
    {
        $this->tambah = false;
        $this->resetValidation();
    }

    public function simpan(): void
    {
        $this->validate([
            'isian.whatsapp' => ['required', 'string', 'max:32'],
            'isian.nama' => ['nullable', 'string', 'max:120'],
            // Titipan tanpa asal tidak bisa dibuktikan kepada siapa pun,
            // termasuk kepada pelanggan yang menanyakannya setengah tahun
            // kemudian — dan ia yang menagih, bukan kami.
            'isian.asal_kode' => ['required', 'string', 'max:32'],
            'isian.alasan' => ['nullable', 'string', 'max:191'],
        ], [], [
            'isian.whatsapp' => 'nomor WhatsApp',
            'isian.asal_kode' => 'kode pesanan asal',
        ]);

        $angka = $this->angkaDari($this->nominal);

        if ($angka < 1000) {
            // Titipan nol tidak menitipkan apa pun, tetapi tetap muncul di
            // daftar sebagai janji kepada pelanggan — dan janji itulah yang
            // dibaca saat ia menagih.
            $this->addError('nominal', 'Sebutkan nominal titipannya, minimal Rp 1.000.');

            return;
        }

        $tersimpan = $this->kirimData('/saldo', [
            'whatsapp' => $this->isian['whatsapp'],
            'nama' => $this->isian['nama'] ?: null,
            'nominal' => $angka,
            'asal_kode' => $this->isian['asal_kode'],
            'alasan' => $this->isian['alasan'] ?: null,
        ], 'Titipan Rp '.number_format($angka, 0, ',', '.').' dicatat.');

        if ($tersimpan) {
            $this->tutup();
            // Titipan baru selalu tersedia, jadi daftar yang sedang menampilkan
            // yang terpakai akan terlihat tidak berubah — dan admin menyimpulkan
            // simpanannya gagal.
            $this->keadaan = 'tersedia';
            $this->halaman = 1;
        }
    }

    public function hapus(int $id): void
    {
        $this->hapusData('/saldo/'.$id, 'Titipan dihapus.');
    }

    /*
     |--------------------------------------------------------------------
     | Membetulkan titipan yang salah catat
     |--------------------------------------------------------------------
     |
     | Yang paling sering salah dan paling mahal NOMOR WHATSAPP-nya: satu
     | digit meleset berarti titipannya menempel pada orang yang tidak
     | pernah menitipkan apa-apa, dan pemilik yang benar dianggap tidak
     | punya titipan SELAMANYA — pencariannya juga lewat nomor.
     |
     | NOMINALNYA tidak ada di borang ini, dan itu keputusan: yang salah
     | ketik dihapus lalu dicatat ulang, supaya nominal lamanya tercatat di
     | jejak audit dan tidak bisa menyaru sebagai pengurangan diam-diam.
     */

    public ?int $ubahId = null;

    /** @var array<string, string> */
    /** @var array<string, mixed> */
    public array $ubah = [
        'whatsapp' => '', 'nama' => '', 'asal_kode' => '', 'alasan' => '',
        'minta_kembali' => false,
    ];

    public array $ubahBaris = [];

    public function bukaUbah(int $id): void
    {
        $baris = collect($this->barisTerakhir)->firstWhere('id', $id);

        if ($baris === null) {
            $this->dispatch('toast-error', message: 'Barisnya tidak ketemu. Muat ulang halamannya.');

            return;
        }

        $this->ubahId = $id;
        $this->ubahBaris = $baris;

        // Terisi nilai yang SEKARANG, bukan kosong: yang dibetulkan biasanya
        // satu medan, dan borang kosong memaksa admin mengetik ulang tiga
        // medan lain yang sudah benar — tiga peluang salah ketik baru.
        $this->ubah = [
            'whatsapp' => (string) ($baris['whatsapp'] ?? ''),
            'nama' => (string) ($baris['nama'] ?? ''),
            'asal_kode' => (string) ($baris['asal_kode'] ?? ''),
            'alasan' => (string) ($baris['alasan'] ?? ''),
            'minta_kembali' => (bool) ($baris['minta_kembali'] ?? false),
        ];

        $this->resetValidation();
    }

    public function tutupUbah(): void
    {
        $this->ubahId = null;
        $this->ubahBaris = [];
        $this->resetValidation();
    }

    public function simpanUbah(): void
    {
        if ($this->ubahId === null) {
            return;
        }

        $this->validate([
            // Pagar yang SAMA dengan jalur catat. Jalur ubah yang lebih
            // longgar adalah pintu belakang ke keadaan yang jalur depannya
            // tolak: titipan tanpa nomor tidak bisa ditemukan siapa pun.
            'ubah.whatsapp' => ['required', 'string', 'max:32'],
            'ubah.nama' => ['nullable', 'string', 'max:120'],
            'ubah.asal_kode' => ['required', 'string', 'max:32'],
            'ubah.alasan' => ['nullable', 'string', 'max:191'],
            'ubah.minta_kembali' => ['boolean'],
        ], [], [
            'ubah.whatsapp' => 'nomor WhatsApp',
            'ubah.asal_kode' => 'kode pesanan asal',
        ]);

        $this->kirimPerubahan('/saldo/'.$this->ubahId, [
            'whatsapp' => $this->ubah['whatsapp'],
            'nama' => $this->ubah['nama'] ?: null,
            'asal_kode' => $this->ubah['asal_kode'],
            'alasan' => $this->ubah['alasan'] ?: null,
            /*
             | Dikirim SELALU, bukan hanya saat dicentang.
             |
             | Validator Orcha memakai `sometimes`, jadi kunci yang tidak
             | dikirim berarti "jangan sentuh". Itu benar untuk jendela yang
             | tidak punya kotaknya — dan JENDELA INI PUNYA. Mengirimnya cuma
             | saat bernilai true membuat janji yang dicabut tidak pernah
             | sampai: admin menghilangkan centangnya, menekan simpan, dan
             | lencananya masih di sana.
             */
            'minta_kembali' => (bool) $this->ubah['minta_kembali'],
        ], 'Titipan dibetulkan.');

        $this->tutupUbah();
    }

    /*
     |--------------------------------------------------------------------
     | Mengembalikan titipan jadi uang
     |--------------------------------------------------------------------
     |
     | Akhir KETIGA sebuah titipan, dan satu-satunya yang sampai 28 Desember
     | 2026 tidak punya tombol: pelanggan yang tidak jadi jalan dan minta
     | uangnya balik. Yang dikerjakan admin tanpa tombol ini adalah transfer
     | lewat m-banking lalu menekan tombol HAPUS — dan hilanglah satu-satunya
     | baris yang menjelaskan uang keluar itu saat mutasi bank dicocokkan.
     |
     | Yang dicatat di sini uang yang SUDAH berpindah, bukan perintah untuk
     | memindahkannya. Karena itu borangnya menanyakan ke mana, bukan
     | menawarkan tombol "transfer sekarang".
     */

    public ?int $kembaliId = null;

    /** @var array<string, string> */
    public array $kembali = [
        'cara' => 'transfer', 'bank' => '', 'nomor_rekening' => '',
        'atas_nama' => '', 'catatan' => '',
    ];

    public string $kembaliNominal = '';

    /** Baris yang sedang dikembalikan, untuk dibacakan di borangnya. */
    public array $kembaliBaris = [];

    public function updatedKembaliNominal(): void
    {
        $this->kembaliNominal = trim($this->kembaliNominal) === ''
            ? ''
            : number_format($this->angkaDari($this->kembaliNominal), 0, ',', '.');
    }

    public function bukaKembalikan(int $id): void
    {
        $baris = collect($this->barisTerakhir)->firstWhere('id', $id);

        if ($baris === null) {
            $this->dispatch('toast-error', message: 'Barisnya tidak ketemu. Muat ulang halamannya.');

            return;
        }

        $this->kembaliId = $id;
        $this->kembaliBaris = $baris;

        /*
         | Nominalnya DIISI PENUH lebih dulu, bukan dibiarkan kosong.
         |
         | Sembilan dari sepuluh pengembalian mengembalikan seluruhnya, dan
         | kolom kosong pada angka uang memaksa admin mengetik ulang angka
         | yang sudah terbaca di barisnya — setiap pengetikan ulang angka uang
         | adalah peluang salah ketik yang tidak perlu ada.
         */
        $this->kembaliNominal = number_format((int) ($baris['nominal'] ?? 0), 0, ',', '.');

        $this->kembali = [
            'cara' => 'transfer', 'bank' => '', 'nomor_rekening' => '',
            // Nama pemiliknya sudah diketahui; atas nama rekening SERING sama,
            // dan yang berbeda tinggal diperbaiki — lebih sedikit ketikan
            // daripada mengisi dari kosong.
            'atas_nama' => (string) ($baris['nama'] ?? ''),
            'catatan' => '',
        ];

        $this->resetValidation();
    }

    public function tutupKembalikan(): void
    {
        $this->kembaliId = null;
        $this->kembaliBaris = [];
        $this->resetValidation();
    }

    public function kembalikan(): void
    {
        if ($this->kembaliId === null) {
            return;
        }

        $this->validate([
            'kembali.cara' => ['required', 'in:transfer,tunai'],
            // Wajib BERSYARAT, dan bintang wajibnya di layar ikut syaratnya.
            // Memaksa nomor rekening untuk uang tunai di loket membuat
            // kolomnya berhenti bisa dipercaya pada baris yang benar-benar
            // transfer.
            'kembali.bank' => ['required_if:kembali.cara,transfer', 'nullable', 'string', 'max:60'],
            'kembali.nomor_rekening' => ['required_if:kembali.cara,transfer', 'nullable', 'string', 'max:40'],
            'kembali.atas_nama' => ['required_if:kembali.cara,transfer', 'nullable', 'string', 'max:120'],
            'kembali.catatan' => ['nullable', 'string', 'max:191'],
        ], [], [
            'kembali.cara' => 'cara pengembalian',
            'kembali.bank' => 'nama bank',
            'kembali.nomor_rekening' => 'nomor rekening',
            'kembali.atas_nama' => 'atas nama',
        ]);

        $angka = $this->angkaDari($this->kembaliNominal);
        $isiBaris = (int) ($this->kembaliBaris['nominal'] ?? 0);

        if ($angka < 1000) {
            $this->addError('kembaliNominal', 'Sebutkan berapa yang dikembalikan, minimal Rp 1.000.');

            return;
        }

        /*
         | Dipagari di layar JUGA, bukan hanya di Orcha — dan itu bukan
         | penggandaan yang sia-sia: tanpa pagar ini admin menunggu satu
         | perjalanan ke server untuk mengetahui angka yang sudah terbaca di
         | barisnya sendiri. Yang MENENTUKAN tetap pagar di Orcha; muatan
         | Livewire bisa dikirim tanpa pernah melewati borang ini.
         */
        if ($isiBaris > 0 && $angka > $isiBaris) {
            $this->addError('kembaliNominal',
                'Titipan ini cuma Rp '.number_format($isiBaris, 0, ',', '.')
                .' — yang dikembalikan jangan lebih dari itu.');

            return;
        }

        $terkirim = $this->kirimData('/saldo/'.$this->kembaliId.'/kembalikan', [
            'nominal' => $angka,
            'cara' => $this->kembali['cara'],
            'bank' => $this->kembali['cara'] === 'transfer' ? $this->kembali['bank'] : null,
            'nomor_rekening' => $this->kembali['cara'] === 'transfer' ? $this->kembali['nomor_rekening'] : null,
            'atas_nama' => $this->kembali['cara'] === 'transfer' ? $this->kembali['atas_nama'] : null,
            'catatan' => $this->kembali['catatan'] ?: null,
        ], 'Pengembalian Rp '.number_format($angka, 0, ',', '.').' dicatat.');

        if ($terkirim) {
            $this->tutupKembalikan();
            $this->halaman = 1;
        }
    }

    // ———————————————————— PELIMPAHAN ————————————————————
    //
    // Joko punya titipan, saudaranya Biwi punya pesanan SENDIRI, dan Joko
    // memperbolehkan titipannya dipakai Biwi. Titipan terikat ke nomor
    // WhatsApp, jadi tanpa jalur ini pesanan Biwi dijawab "tidak ada titipan
    // atas nomor pemesan ini" — dan admin memilih salah satu dari dua jalan
    // pintas yang merusak: menulis nomor Joko sebagai kontak Biwi, atau
    // mencatat titipan kedua tanpa menutup yang pertama.

    public ?int $limpahId = null;

    /** @var array<string, string> */
    public array $limpah = ['ke_whatsapp' => '', 'ke_nama' => '', 'catatan' => ''];

    public string $limpahNominal = '';

    /** Baris yang sedang dilimpahkan, untuk dibacakan di borangnya. */
    public array $limpahBaris = [];

    /**
     * Bukti izin pemiliknya — WAJIB.
     *
     * Inilah pengamannya, bukan dialog konfirmasinya. Pertanyaan yang
     * benar-benar datang setengah tahun kemudian bukan "nominalnya benar
     * atau tidak", melainkan "SIAPA yang mengizinkan" — dan yang menjawabnya
     * cuma berkas ini.
     */
    public $limpahBukti = null;

    public function updatedLimpahNominal(): void
    {
        $this->limpahNominal = trim($this->limpahNominal) === ''
            ? ''
            : number_format($this->angkaDari($this->limpahNominal), 0, ',', '.');
    }

    public function buangLimpahBukti(): void
    {
        $this->limpahBukti = null;
        $this->resetValidation('limpahBukti');
    }

    public function bukaLimpahkan(int $id): void
    {
        $baris = collect($this->barisTerakhir)->firstWhere('id', $id);

        if ($baris === null) {
            $this->dispatch('toast-error', message: 'Barisnya tidak ketemu. Muat ulang halamannya.');

            return;
        }

        $this->limpahId = $id;
        $this->limpahBaris = $baris;

        /*
         | Nominalnya DIISI PENUH lebih dulu, sama seperti borang
         | pengembalian: hampir semua pelimpahan melimpahkan seluruhnya, dan
         | kolom kosong pada angka uang memaksa admin mengetik ulang angka
         | yang sudah terbaca di barisnya — setiap pengetikan ulang angka
         | uang adalah peluang salah ketik yang tidak perlu ada.
         */
        $this->limpahNominal = number_format((int) ($baris['nominal'] ?? 0), 0, ',', '.');

        // Penerimanya SENGAJA dibiarkan kosong, termasuk namanya. Ini
        // satu-satunya medan yang tidak boleh ditebak: menebaknya berarti
        // menebak kepada siapa uang orang berpindah.
        $this->limpah = ['ke_whatsapp' => '', 'ke_nama' => '', 'catatan' => ''];
        $this->limpahBukti = null;

        $this->resetValidation();
    }

    public function tutupLimpahkan(): void
    {
        $this->limpahId = null;
        $this->limpahBaris = [];
        $this->limpahBukti = null;
        $this->resetValidation();
    }

    public function limpahkan(): void
    {
        if ($this->limpahId === null) {
            return;
        }

        $this->validate([
            'limpah.ke_whatsapp' => ['required', 'string', 'max:32'],
            'limpah.ke_nama' => ['required', 'string', 'max:120'],
            'limpah.catatan' => ['nullable', 'string', 'max:120'],
            // PDF ikut diterima: yang dikirim admin hampir selalu tangkapan
            // percakapan, tetapi izin tertulis di atas kertas juga datang.
            'limpahBukti' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [], [
            'limpah.ke_whatsapp' => 'nomor WhatsApp penerima',
            'limpah.ke_nama' => 'nama penerima',
            'limpahBukti' => 'bukti izin',
        ]);

        $angka = $this->angkaDari($this->limpahNominal);
        $isiBaris = (int) ($this->limpahBaris['nominal'] ?? 0);

        if ($angka < 1000) {
            $this->addError('limpahNominal', 'Sebutkan berapa yang dilimpahkan, minimal Rp 1.000.');

            return;
        }

        /*
         | Dipagari di layar JUGA, dan itu bukan penggandaan yang sia-sia:
         | tanpanya admin menunggu satu perjalanan ke server untuk
         | mengetahui angka yang sudah terbaca di barisnya sendiri. Yang
         | MENENTUKAN tetap pagar di Orcha; muatan Livewire bisa dikirim
         | tanpa pernah melewati borang ini.
         */
        if ($isiBaris > 0 && $angka > $isiBaris) {
            $this->addError('limpahNominal',
                'Titipan ini cuma Rp '.number_format($isiBaris, 0, ',', '.')
                .' — yang dilimpahkan jangan lebih dari itu.');

            return;
        }

        /*
         | Nomor penerima yang sama dengan pemiliknya ditahan DI SINI juga.
         |
         | Bukan kecerewetan: pelimpahan ke diri sendiri menutup satu baris
         | dan membuka satu baris yang isinya sama persis, jadi admin yang
         | salah ketik satu digit tidak akan pernah tahu bahwa ia salah.
         | Dibandingkan sebagai ANGKA saja, karena "0812-3456-7890" dan
         | "081234567890" orang yang sama.
         */
        $angkaSaja = fn (string $n) => preg_replace('/\D+/', '', $n);

        if ($angkaSaja($this->limpah['ke_whatsapp']) === $angkaSaja((string) ($this->limpahBaris['whatsapp'] ?? ''))) {
            $this->addError('limpah.ke_whatsapp',
                'Nomor penerimanya sama dengan nomor pemilik titipan ini — '
                .'periksa lagi, kemungkinan ada satu digit yang keliru.');

            return;
        }

        $terkirim = $this->kirimData(
            '/saldo/'.$this->limpahId.'/limpahkan',
            [
                'ke_whatsapp' => $this->limpah['ke_whatsapp'],
                'ke_nama' => $this->limpah['ke_nama'],
                'nominal' => $angka,
                'catatan' => $this->limpah['catatan'] ?: null,
            ],
            'Rp '.number_format($angka, 0, ',', '.').' dilimpahkan ke '.$this->limpah['ke_nama'].'.',
            $this->limpahBukti,
            null,
            [],
            'bukti',
        );

        if ($terkirim) {
            $this->tutupLimpahkan();
            $this->halaman = 1;
        }
    }

    /**
     * Memulangkan titipan limpahan ke pemberinya.
     *
     * Yang dikirim baris PENERIMA — baris yang sedang ditatap admin saat ia
     * memutuskan bahwa titipan ini tidak seharusnya ada di sana. Buktinya
     * tidak diminta: yang perlu dibuktikan adalah uang orang BERPINDAH, dan
     * ini justru mengembalikannya ke tempat semula.
     */
    public function batalLimpahan(int $id): void
    {
        if ($this->kirimData('/saldo/'.$id.'/batal-limpahan', [], 'Pelimpahan dibatalkan.')) {
            $this->halaman = 1;
        }
    }

    public function render()
    {
        $parameter = $this->parameterDaftar(['keadaan' => $this->keadaan]);

        // Layar ini menyaring per keadaan titipan, bukan per status pesanan.
        unset($parameter['status']);

        if ($this->kelompok === 'orang') {
            $parameter['kelompok'] = 'orang';

            // Keadaan tidak dikirim: per orang HANYA menjumlahkan yang masih
            // tersedia. Mengelompokkan yang sudah terpakai per orang
            // menghasilkan angka yang terbaca sebagai "uang yang kami
            // pegang" padahal uangnya sudah tidak ada.
            unset($parameter['keadaan']);
        }

        $hasil = $this->muat('/saldo', $parameter);

        /*
         | Barisnya disimpan supaya tombol "Kembalikan" tahu isi barisnya
         | tanpa menembak Orcha lagi. Dibaca dari sini, bukan dikirim lewat
         | atribut data di tombolnya: angka yang datang dari markah bisa
         | disunting di peramban, dan ini angka uang.
         */
        $this->barisTerakhir = array_values(array_filter(
            $hasil['data'] ?? [],
            fn ($b) => is_array($b) && isset($b['id']),
        ));

        return view('livewire.pages.admin.orcha.saldo.index', [
            'daftar' => $hasil['data'] ?? [],
            'meta' => $hasil['meta'] ?? [],
            'ringkasan' => $hasil['meta']['ringkasan'] ?? [],
            // Dibaca dari BALASANNYA, bukan dari $this->kelompok: kalau suatu
            // saat Orcha menolak pengelompokan itu, markahnya ikut turun ke
            // bentuk yang benar-benar diterima, bukan menggambar tabel
            // per-orang di atas data per-baris.
            'perOrang' => ($hasil['meta']['kelompok'] ?? '') === 'orang',
        ])->layout('livewire.layout.templateindex');
    }
}
