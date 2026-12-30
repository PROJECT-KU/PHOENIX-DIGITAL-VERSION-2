<?php

namespace App\Livewire\Pages\Admin\Orcha\Pendaftaran;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\IsianRupiah;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Livewire\Pages\Admin\Orcha\Concerns\MembacaRekeningTransfer;
use App\Livewire\Pages\Admin\Orcha\Concerns\MencatatPembayaranPendaftaran;
use Illuminate\Support\Carbon;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * "Bantu bayar" untuk pendaftaran trip: satu halaman menjawab "bayarnya ke mana".
 *
 * Halaman SENDIRI, bukan panel di dalam rincian — diminta pemilik proyek
 * 24 Des 2026 atas tangkapan panelnya di tab Uang. Alasannya sama dengan yang
 * sudah berlaku untuk sewa sejak 22 Des: rincian pendaftaran adalah halaman
 * panjang (tagihan, peserta, kesehatan, setoran, pesan siap kirim, jejak), dan
 * borang yang terbuka di tengahnya mendorong separuh isinya ke bawah layar
 * tepat saat admin sedang berbicara di telepon.
 *
 * DUA JALUR, bukan satu. Sampai halaman ini ada, satu-satunya jawaban yang
 * bisa diberikan layar pendaftaran adalah DOKU; transfer bank harus diketik
 * dari ingatan atau dicari di layar lain. Pertanyaan pelanggan tidak berubah
 * hanya karena ia memesan trip alih-alih menyewa kendaraan, jadi jawabannya
 * pun tidak boleh berbeda — bentuknya sengaja sama persis dengan halaman
 * Bantu Bayar sewa, sampai ke berkas gayanya.
 */
class OrchaPendaftaranBantuBayar extends Component
{
    use IsianRupiah;
    use MemanggilOrcha;
    use MembacaRekeningTransfer;

    /*
     | Borang "catat pembayaran diterima" — kode yang SAMA dengan halaman
     | rincian, bukan salinannya.
     |
     | Diminta pemilik proyek 24 Des 2026: "untuk bantu bayar yang di bantu
     | admin baik transfer maupun doku masuk ke bukti pembayaran". Jalur DOKU
     | sudah tercatat sendiri — Orcha menuliskannya begitu pemesan
     | menyelesaikan pembayarannya, kanal 'doku'. Jalur TRANSFER tidak: sampai
     | ada borang ini, satu-satunya jawaban halaman ini adalah "catat sendiri
     | di halaman rinciannya" — halaman terpanjang di lemon, dibuka ulang
     | hanya untuk enam medan yang kodenya sudah ada.
     |
     | Permintaan yang sama persis sudah datang untuk sewa (22 Des: "jika
     | memilih transfer lalu upload bukti pembayarannya bagaimana?"), dan
     | jawabannya di sana bentuk yang sama.
     */
    use MencatatPembayaranPendaftaran;
    use WithFileUploads;

    public int $pendaftaranId;

    /** @var array<string, mixed> */
    public array $data = [];

    /**
     * Jenis yang ditagih. Nilai awalnya 'dp' hanya sampai Orcha menjawab;
     * saran sebenarnya dibaca di siapkanJalur(), sesudah datanya ada.
     */
    public string $bantuJenis = 'dp';

    /**
     * Channel DOKU yang dikunci. Kosong = pelanggan memilih sendiri.
     *
     * Dibiarkan boleh kosong dengan sengaja: yang menjawab "terserah" atau
     * belum memutuskan tetap harus bisa dibuatkan tagihan.
     */
    public string $bantuMetode = '';

    /**
     * Nominal untuk jenis 'sebagian' — bertitik, seperti isian uang lain.
     *
     * dp, pelunasan, dan angsuran TIDAK memakainya: ketiga angka itu dihitung
     * Orcha, dan mengizinkan admin mengetik ulang di sini berarti dua jawaban
     * untuk satu pertanyaan — yang disebutkan lewat WhatsApp belum tentu yang
     * muncul di halaman bayarnya.
     */
    public string $bantuNominal = '';

    /** Jalur yang dipilih admin: '' (belum), 'transfer', atau 'doku'. */
    public string $caraBayar = '';

    /**
     * Saran jenis dibaca ULANG pada render berikutnya.
     *
     * Dinyalakan sesudah titipan dipakai: angka tagihannya berubah, jadi
     * saran Orcha bisa berpindah dari uang muka ke pelunasan. siapkanJalur()
     * sendiri hanya jalan sekali seumur halaman, dan itu memang benar untuk
     * jalur bayarnya — yang perlu diperbarui cuma jenisnya.
     */
    public bool $sarankanJenisLagi = false;

    /**
     * Berapa TERMIN rencana cicilan yang sedang dipilih admin — 0 = belum.
     *
     * Termin, bukan cicilan: uang muka ikut bertermin tetapi bukan cicilan,
     * jadi 3 termin = 2 cicilan. Yang dibacakan ke pemesan angka cicilannya,
     * dan Orcha yang mengirimkan kedua angka itu supaya tidak ada pengurangan
     * satu yang diulang di tiap layar lalu suatu hari terlewat di salah
     * satunya.
     */
    public int $cicilanTermin = 0;

    /** Tagihan yang sedang dipegang layar: tautan, nominal, dan kapan matinya. */
    public array $tagihanDoku = [];

    /**
     * Tagihannya sudah ada SEBELUM halaman ini dibuka, bukan baru dibuat.
     *
     * Bedanya harus terbaca, dan bukan demi kerapian. Panel yang sama persis
     * berarti dua hal yang berbeda: "ini yang baru saja saya buat, kirim
     * sekarang" dan "ini yang tadi sudah dibuat dan mungkin sudah terkirim".
     * Admin yang tidak bisa membedakannya akan mengirimkan tautan yang sama
     * dua kali ke orang yang sama — dan orang itu bertanya mana yang benar.
     */
    public bool $tagihanDokuTersimpan = false;

    /** Sekali per daur hidup komponen, bukan tiap render. */
    public bool $jalurDisiapkan = false;

    public function mount(int $pendaftaran): void
    {
        $this->pendaftaranId = $pendaftaran;
        $this->kosongkanBayar();
    }

    public function render()
    {
        $hasil = $this->muat("/pendaftaran/{$this->pendaftaranId}");
        $this->data = $hasil['data'] ?? [];

        $this->siapkanJalur();

        if ($this->sarankanJenisLagi) {
            $this->sarankanJenisLagi = false;
            $this->bantuJenis = (string) ($this->data['tagihan']['jenis_disarankan'] ?? $this->bantuJenis);
        }

        return view('livewire.pages.admin.orcha.pendaftaran.bantu-bayar', [
            'pendaftaran' => $this->data,
            'rekening' => $this->rekeningTransfer(),
            'dokuHidup' => $this->dokuHidup(),
            'metodeDoku' => $this->metodeDoku(),
            'cicilan' => $this->angsuran(),
            'pilihanJenisBayar' => $this->pilihanJenisBayar(),
        ])->layout('livewire.layout.templateindex');
    }

    /**
     * Jenis dan jalur yang dipilihkan saat halaman dibuka.
     *
     * Dipanggil dari render(), bukan dari mount(): saran jenisnya dibaca dari
     * tagihan.jenis_disarankan, dan mount() jalan sebelum satu pun permintaan
     * ke Orcha dibuat. Dipanggil di mount, ia selalu jatuh ke 'dp' — termasuk
     * untuk rombongan yang DP-nya sudah masuk, yang seharusnya ditagih
     * pelunasan.
     */
    private function siapkanJalur(): void
    {
        if ($this->jalurDisiapkan) {
            return;
        }

        $this->jalurDisiapkan = true;

        $this->bantuJenis = (string) ($this->data['tagihan']['jenis_disarankan'] ?? 'dp');

        /*
         | Satu-satunya jalur yang hidup tidak perlu dipilih sendiri — dua
         | kartu yang salah satunya tidak bisa ditekan hanya menambah satu
         | ketukan tanpa menambah satu pilihan.
         */
        $this->caraBayar = match (true) {
            ! $this->dokuHidup() => $this->rekeningTransfer() === [] ? '' : 'transfer',
            $this->rekeningTransfer() === [] => 'doku',
            default => '',
        };

        $this->pulihkanTagihanDoku();
    }

    /**
     * Mengisi panel tagihan dari tagihan hidup yang dikirim Orcha.
     *
     * Yang diperbaiki: tautan Bantu Bayar dulu hanya ada di layar yang
     * MEMBUATNYA. Ia tersimpan di properti Livewire, jadi menyegarkan halaman
     * membuangnya — dan admin yang membukanya lagi tidak menemukan apa pun.
     * Yang ia lakukan lalu menekan "Buatkan Tagihan" sekali lagi, menyangka
     * yang tadi gagal, padahal tautannya hidup dan sudah terkirim.
     *
     * Siapa pemilik tagihannya ditentukan ORCHA, dari kode pesanannya. Tidak
     * ada penyaringan di sini yang bisa salah, dan itu disengaja: tagihan yang
     * tampil di pendaftaran orang lain pernah benar-benar terjadi di layar ini.
     */
    private function pulihkanTagihanDoku(): void
    {
        $hidup = $this->data['tagihan_doku'] ?? null;

        if (! is_array($hidup) || $hidup === [] || blank($hidup['url'] ?? null)) {
            return;
        }

        $this->tagihanDoku = $hidup;
        $this->tagihanDokuTersimpan = true;

        /*
         | Borangnya ikut disetel ke tagihan yang sedang tampil, dan jalurnya
         | ikut dipilihkan ke DOKU.
         |
         | Bukan kerapian: syarat pakai-ulang di Orcha adalah jenis, nominal,
         | DAN channel yang sama. Borang yang menunjuk jenis lain daripada
         | panel di bawahnya berarti "Buatkan Tagihan" melahirkan tagihan
         | KEDUA yang juga bisa dibayar — tepat tombol yang paling mungkin
         | ditekan admin yang ragu.
         */
        $this->caraBayar = 'doku';

        $jenis = (string) ($hidup['jenis'] ?? '');

        if (in_array($jenis, ['dp', 'pelunasan', 'angsuran', 'sebagian'], true)) {
            $this->bantuJenis = $jenis;
        }

        $this->bantuMetode = (string) ($hidup['metode'] ?? '');

        // Hanya 'sebagian' yang nominalnya datang dari admin; tiga jenis lain
        // dihitung Orcha, dan mengisi kotaknya berarti menawarkan angka yang
        // tidak dipakai siapa pun.
        $this->bantuNominal = $this->bantuJenis === 'sebagian'
            ? $this->keRupiah((int) ($hidup['nominal_pokok'] ?? 0))
            : '';
    }

    /**
     * Masihkah ada tautan DOKU yang benar-benar bisa dibayar sekarang?
     *
     * Dipakai untuk memperingatkan admin yang pindah ke jalur transfer
     * sesudah tagihan DOKU terlanjur dibuat — kejadian yang ditanyakan
     * pemilik proyek 24 Des 2026: "cust minta awalnya qris dari doku, lalu
     * minta ganti transfer".
     *
     * Tautan itu TIDAK bisa dibatalkan dari sini, dan bukan karena belum
     * dikerjakan: DOKU tidak menyediakan pembatalan tautan. Menandai barisnya
     * "kedaluwarsa" di sisi kita saja justru lebih berbahaya daripada diam —
     * halamannya tetap menerima uang, dan admin yang membaca "sudah dibatalkan"
     * berhenti waspada. Yang bisa dilakukan jujur menyebutkan bahwa ia masih
     * hidup, dan sampai kapan.
     */
    public function adaTagihanDokuHidup(): bool
    {
        if (blank($this->tagihanDoku['url'] ?? null)) {
            return false;
        }

        $waktu = $this->tagihanDoku['kedaluwarsa_pada'] ?? null;

        // Tanpa keterangan waktu ia tetap dianggap HIDUP. Orcha sudah
        // menyaring yang kedaluwarsa sebelum mengirimkannya; menganggap
        // yang tak berjam sebagai mati berarti menyembunyikan tautan yang
        // masih menerima uang.
        if (blank($waktu)) {
            return true;
        }

        try {
            return Carbon::parse($waktu)->isFuture();
        } catch (\Throwable) {
            return true;
        }
    }

    /** Pukul berapa tautan itu mati sendiri; null kalau tidak diketahui. */
    public function dokuHidupSampai(): ?string
    {
        $waktu = $this->tagihanDoku['kedaluwarsa_pada'] ?? null;

        if (blank($waktu)) {
            return null;
        }

        try {
            $saat = Carbon::parse($waktu)->timezone(config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }

        // Jamnya dibacakan lewat telepon ("sampai jam setengah tiga"), jadi
        // waktu setempat — bukan offset apa pun yang kebetulan dikirim Orcha.
        return $saat->isFuture() ? $saat->format('H.i') : null;
    }

    /** Pilihan channel yang ditawarkan, apa kata Orcha. */
    public function metodeDoku(): array
    {
        return $this->rujukan('doku')['metode'] ?? [];
    }

    /** Apakah gerbangnya memang hidup di server Orcha. */
    public function dokuHidup(): bool
    {
        return (bool) ($this->rujukan('doku')['aktif'] ?? false);
    }

    /**
     * Rencana angsuran pendaftaran ini menurut Orcha.
     *
     * ambil() langsung, BUKAN muat(): muat() menuliskan kegagalannya ke
     * $this->galat, pita merah yang di halaman ini berarti "pesanannya gagal
     * dimuat". Yang gagal cuma pertanyaan tambahan tentang angsuran, dan
     * halamannya sendiri sudah tergambar lengkap.
     *
     * @return array<string, mixed>
     */
    public function angsuran(): array
    {
        try {
            return $this->angsuranTersimpan ??= (array) ($this->orcha()->ambil(
                "/pendaftaran/{$this->pendaftaranId}/angsuran"
            )['data'] ?? []);
        } catch (OrchaTidakTerjangkau) {
            /*
             | GAGAL BERTANYA bukan "tidak boleh", dan bedanya harus terbaca.
             |
             | Larik kosong di sini sama persis dengan jawaban yang belum
             | pernah diminta: pilihan "Cicilan" hilang DAN kalimat alasannya
             | ikut hilang, jadi yang terlihat admin cuma pilihan yang lenyap
             | tanpa sebab — lalu ia menyimpulkan pendaftaran itu memang tidak
             | bisa dicicil. Cacat yang sama sudah dilaporkan pemilik proyek
             | di layar sewa (22 Des 2026), pada pesanan yang ketika diperiksa
             | ternyata BOLEH diangsur.
             |
             | Penandanya kunci sendiri, bukan nilai palsu pada boleh_diangsur:
             | menawarkan cicilan yang servernya belum tentu izinkan membuat
             | admin menjanjikan sesuatu di telepon yang bisa ditolak semenit
             | kemudian.
             */
            return $this->angsuranTersimpan = ['gagal' => true];
        }
    }

    /** @var array<string, mixed>|null */
    private ?array $angsuranTersimpan = null;

    /**
     * Keempat pilihan "Yang ditagih", berikut angkanya.
     *
     * Disusun DI SINI, bukan di Blade. Bentuk lamanya menghitung ketiga label
     * di dalam blok @php lembar rincian — dan karena yang menghitung bukan
     * komponennya, tidak ada satu pun uji yang bisa memanggilnya tanpa
     * merender seluruh halaman terpanjang di lemon.
     *
     * Yang MENGHITUNG tetap Orcha (TagihanPesanan::nominalUntukJenis); ini
     * cuma membacakan angka yang sudah dikirimnya. Dua rumus sejajar untuk
     * satu angka uang pasti berselisih suatu saat, dan yang terbaca admin di
     * sini harus persis yang akan ditagihkan di sana.
     *
     * @return list<array{nilai: string, judul: string, ket: string, aria: string}>
     */
    public function pilihanJenis(): array
    {
        $tagihan = $this->data['tagihan'] ?? [];
        $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');

        $sudah = (int) ($tagihan['sudah'] ?? 0);
        $sisa = (int) ($tagihan['sisa'] ?? 0);

        /*
         | Tiga keadaan uang muka, dan yang di TENGAH dulu tidak ada.
         |
         | Bentuk lamanya dua: belum ada uang masuk → persentasenya; ada →
         | sisa tagihannya. Benar selama satu-satunya cara uang masuk adalah
         | pelanggan membayar uang muka penuh — dan titipan saldo
         | mematahkannya. Pendaftaran beruang muka Rp 2.000.000 yang terbantu
         | titipan Rp 500.000 terbaca "Rp 7.500.000 · sisa tagihannya",
         | padahal yang kurang Rp 1.500.000, dan admin membacakan angka itu
         | lewat telepon.
         |
         | Rumus angkanya satu pintu di MemanggilOrcha::nominalUangMuka(),
         | dipakai bersama kedua layar sewa; diperbaiki di Orcha lebih dulu
         | (TagihanPesanan::nominalUntukJenis, 30 Des 2026).
         */
        $dp = $this->nominalUangMuka($tagihan) ?? 0;

        $pilihan = [
            [
                'nilai' => 'dp',
                'judul' => 'Uang muka (DP)',
                'ket' => $rp($dp).match (true) {
                    $this->uangMukaTertutup($tagihan) => ' · sisa tagihannya',
                    $sudah > 0 => ' · sisa uang mukanya, dari '.$rp($tagihan['dp'] ?? 0),
                    default => ' · '.(int) ($tagihan['dp_persen'] ?? 0).'% dari '.$rp($tagihan['total'] ?? 0),
                },
            ],
            [
                'nilai' => 'pelunasan',
                'judul' => 'Pelunasan',
                'ket' => 'seluruh sisanya '.$rp($sisa),
            ],
        ];

        /*
         | Izin Orcha SUDAH cukup — tidak menunggu rencananya terbit.
         |
         | Bentuk sebelumnya hanya menawarkan pilihan ini kalau rencananya
         | sudah ada, dan karena rencananya hanya bisa dibuat dari layar lain,
         | pil "Cicilan" praktis tidak pernah terlihat di sini. Dilaporkan
         | pemilik proyek 24 Des 2026: "untuk cicilan nya kenapa tidak ada ?"
         | pada pendaftaran yang ketika diperiksa memang boleh dicicil.
         |
         | Rencana yang sudah berlaku tetap ikut membukanya, bukan cuma
         | izinnya: terminnya masih harus ditagih satu per satu walau Orcha
         | sudah berhenti mengizinkan rencana BARU.
         */
        $angsuran = $this->angsuran();

        if (($angsuran['boleh_diangsur'] ?? false) || ($angsuran['rencana'] ?? null)) {
            $termin = $this->terminBerikutnya();

            $pilihan[] = [
                'nilai' => 'angsuran',
                'judul' => 'Cicilan',
                // Angkanya hanya disebut kalau rencananya memang sudah ada;
                // sebelum itu tidak ada termin yang bisa ditunjuk, dan angka
                // yang ditebak lemon adalah angka yang berbeda dari yang
                // ditagih Orcha.
                'ket' => $termin
                    ? 'termin berikutnya '.$rp($termin['kurang'] ?? 0)
                    : 'termin berikutnya',
            ];
        }

        $pilihan[] = ['nilai' => 'sebagian', 'judul' => 'Sebagian', 'ket' => 'saya sebutkan'];

        return array_map(
            fn (array $p): array => $p + ['aria' => $p['judul'].' — '.$p['ket']],
            $pilihan,
        );
    }

    /** @return array<string, mixed>|null */
    public function terminBerikutnya(): ?array
    {
        return collect($this->angsuran()['rencana']['termin'] ?? [])
            ->first(fn ($t) => ($t['status'] ?? '') !== 'lunas');
    }

    /**
     * Admin memilih berapa termin — dan itu SEKALIGUS memilih cicilan.
     *
     * Bentuknya sama persis dengan halaman Bantu Bayar sewa: pilihan
     * terminnya terbit begitu Orcha mengizinkan, tanpa menunggu pil "Yang
     * ditagih" dipindahkan lebih dulu. Karena itu menekan terminnya harus
     * ikut memindahkan pilnya — kalau tidak, layar menjanjikan jadwal cicilan
     * sambil tetap menagih uang muka.
     */
    public function pilihTermin(int $termin): void
    {
        $this->cicilanTermin = $termin;
        $this->bantuJenis = 'angsuran';
    }

    /**
     * Terbitkan rencana cicilannya.
     *
     * Jumlah terminnya tetap diperiksa Orcha: batasnya bergantung pada
     * tanggal berangkat, dan tanggal itu bisa berubah antara halaman dibuka
     * dan tombol ditekan.
     */
    public function buatRencanaCicilan(): void
    {
        if ($this->cicilanTermin < 2) {
            $this->dispatch('toast-error', message: 'Pilih dulu berapa kali cicilannya.');

            return;
        }

        try {
            $jawaban = $this->orcha()->kirim(
                "/pendaftaran/{$this->pendaftaranId}/angsuran",
                ['jumlah_termin' => $this->cicilanTermin],
            );
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        $this->angsuranTersimpan = null;

        // Tombolnya bisa ditekan tanpa pil terminnya pernah disentuh.
        $this->bantuJenis = 'angsuran';

        $this->dispatch('order-updated',
            message: $jawaban['pesan'] ?? 'Rencana cicilan dibuat.');
    }

    /**
     * Batalkan rencananya.
     *
     * Tagihannya TIDAK ikut berubah, dan Orcha yang menyebutkannya di pesan
     * balasan — uang yang sudah masuk tetap masuk, sisanya tetap sisa.
     */
    public function batalkanRencanaCicilan(): void
    {
        try {
            $jawaban = $this->orcha()->hapus("/pendaftaran/{$this->pendaftaranId}/angsuran");
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        $this->angsuranTersimpan = null;
        $this->cicilanTermin = 0;

        /*
         | Pil "Cicilan" bisa saja sedang terpilih, dan sesudah rencananya
         | dibatalkan ia menagih termin yang tidak ada lagi. Dikembalikan ke
         | saran Orcha, bukan dibiarkan: tagihan yang terbit dari pil itu
         | ditolak 422, dan penolakannya sampai ke admin sebagai kalimat yang
         | tidak menunjuk apa pun.
         */
        if ($this->bantuJenis === 'angsuran') {
            $this->bantuJenis = (string) ($this->data['tagihan']['jenis_disarankan'] ?? 'dp');
        }

        $this->dispatch('order-updated',
            message: $jawaban['pesan'] ?? 'Rencana cicilan dibatalkan.');
    }

    /**
     * Teks nominal yang sedang ditagih, untuk DIBACAKAN — bukan untuk dihitung.
     *
     * null berarti "tidak bisa disebut angkanya di sini", dan pemanggilnya
     * wajib diam soal angka alih-alih menebak.
     */
    public function nominalDitagih(): ?string
    {
        $tagihan = $this->data['tagihan'] ?? [];
        $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');

        $sisa = (int) ($tagihan['sisa'] ?? 0);

        return match ($this->bantuJenis) {
            // Rumusnya di MemanggilOrcha, satu pintu bersama layar sewa —
            // lihat alasannya di nominalUangMuka().
            'dp' => ($dp = $this->nominalUangMuka($tagihan)) !== null ? $rp($dp) : null,
            'pelunasan' => $rp($sisa),
            'angsuran' => ($t = $this->terminBerikutnya()) ? $rp($t['kurang'] ?? 0) : null,
            'sebagian' => 0 < ($angka = $this->angkaDari($this->bantuNominal)) ? $rp($angka) : null,
            default => null,
        };
    }

    /*
     |--------------------------------------------------------------------------
     | Titipan saldo pemesan, di tempat tagihannya dibuat
     |--------------------------------------------------------------------------
     |
     | Tombol "Pakai titipan" sudah ada sejak 29 Des 2026, tetapi HANYA di
     | halaman rincian. Akibatnya halaman inilah satu-satunya tempat admin
     | membuat tagihan, dan satu-satunya tempat yang tidak pernah menyebut
     | bahwa pemesannya punya uang menganggur di sana. Kalau ia lupa membuka
     | rinciannya lebih dulu, tagihan terbit sebesar uang muka penuh walaupun
     | titipannya cukup — dan pemesan membayar uang yang sebenarnya sudah ia
     | serahkan.
     |
     | Yang DITAWARKAN hanya "pakai sebanyak yang muat". Nominal sebagian tetap
     | tinggal di halaman rincian: di sana ada kotak isiannya, penjelasnya, dan
     | riwayat titipannya — tiga hal yang tidak muat di sebuah pita, dan yang
     | dibutuhkan justru saat admin sedang TIDAK terburu-buru. Di sini ia
     | sedang di telepon.
     |
     | Yang MENENTUKAN tetap Orcha: ia yang mengunci baris titipannya, memakai
     | yang tertua lebih dulu, dan tidak pernah melebihi sisa tagihan.
     */

    /** @return array<string, mixed> */
    public function titipanPemesan(): array
    {
        return $this->data['saldo_pemesan'] ?? [];
    }

    /**
     * Pita titipan ditawarkan?
     *
     * Ambangnya Rp 1.000, sama dengan yang ditolak Orcha. Menawarkan angka
     * yang pasti ditolak adalah tombol yang hanya bisa gagal.
     */
    public function tawariPakaiTitipan(): bool
    {
        return (int) ($this->titipanPemesan()['bisa_dipakai'] ?? 0) >= 1000;
    }

    /**
     * Titipan yang ADA tetapi tidak bisa dipakai di pesanan ini.
     *
     * Dibedakan dari yang di atas dengan sengaja: "punya titipan Rp 5 juta,
     * tidak ada yang bisa dipakai di sini" adalah kalimat yang harus terbaca,
     * bukan pita yang menghilang. Yang hilang tanpa sebab membuat admin
     * mengira titipannya sudah terpakai.
     */
    public function titipanTakTerpakai(): bool
    {
        $titipan = $this->titipanPemesan();

        return (int) ($titipan['nominal'] ?? 0) > 0
            && (int) ($titipan['bisa_dipakai'] ?? 0) < 1000;
    }

    /**
     * Kalimat pita titipan — DUA bentuk, karena dua keadaan yang berbeda.
     *
     * Seluruhnya muat: angkanya disebut SEKALI. Bentuk pertama menyebutnya
     * dua kali ("punya titipan Rp 1.750.000 … — Rp 1.750.000 muat di pesanan
     * ini") dan itu terpotret pada pratinjau 1280px; angka uang yang sama
     * diulang dalam satu kalimat membuat pembacanya berhenti mencari bedanya.
     *
     * Hanya sebagian yang muat: keduanya WAJIB disebut, dan di situlah
     * pengulangan tadi sebenarnya berguna. Titipan Rp 5 juta pada pesanan
     * yang sisanya Rp 800 ribu cuma bisa dipakai Rp 800 ribu, dan kalimat
     * yang menyebut angka pertama saja membuat admin menjanjikan potongan
     * yang akan ditolak server.
     *
     * Kalimatnya dirakit DI SINI, bukan di Blade: @if berantai di sana sudah
     * pernah mematahkan penanda morph Livewire karena tanda ">" di dalam
     * kondisinya.
     *
     * @return array{0: string, 1: string, 2: string} potongan sebelum angka
     *                                                pertama, di antara, dan
     *                                                sesudah angka kedua
     */
    public function kalimatTitipan(): array
    {
        $titipan = $this->titipanPemesan();
        $seluruhnya = (int) ($titipan['bisa_dipakai'] ?? 0) >= (int) ($titipan['nominal'] ?? 0);

        return $seluruhnya
            ? ['Pemesan ini punya titipan', '', 'yang belum dipakai, dan seluruhnya muat di pesanan ini.']
            : ['Pemesan ini punya titipan', 'yang belum dipakai —', 'muat di pesanan ini.'];
    }

    /**
     * Pakai titipan pemesan untuk pesanan ini, sebanyak yang muat.
     *
     * Tanpa badan 'nominal': Orcha membacanya sebagai "sebanyak yang muat",
     * dan itu memang satu-satunya bentuk yang ditawarkan di sini.
     *
     * Penjagaan di lemon cuma supaya penolakan yang sudah bisa diketahui dari
     * angka yang tertera di layar ini tidak perlu menempuh perjalanan ke
     * server dulu — bukan pengganti penjagaan di sana. Muatan Livewire bisa
     * dikirim tanpa pernah melewati pita apa pun.
     */
    public function pakaiTitipan(): void
    {
        if (! $this->tawariPakaiTitipan()) {
            $this->dispatch('toast-error',
                message: 'Tidak ada titipan yang bisa dipakai untuk pesanan ini.');

            return;
        }

        try {
            $hasil = $this->orcha()->kirim("/pendaftaran/{$this->pendaftaranId}/pakai-saldo", []);

            cache()->forget('orcha.perlu-ditindak');
            \App\Support\HitunganOrcha::lupakanSemua();

            /*
             | Jenis yang ditagih DIHITUNG ULANG sesudah titipannya masuk.
             |
             | siapkanJalur() hanya jalan sekali per halaman, jadi tanpa baris
             | ini pilihan admin tertinggal di saran yang dibuat SEBELUM
             | titipannya dipakai. Yang paling merugikan: titipan menutup
             | seluruh uang muka, sarannya berubah jadi pelunasan, dan pil
             | yang masih menunjuk "uang muka" menagih angka untuk keadaan
             | yang sudah lewat.
             |
             | Hanya kalau admin belum memilih sendiri jenis yang khusus:
             | 'sebagian' dan 'angsuran' adalah keputusannya, bukan saran.
             |
             | DITANDAI, bukan dikerjakan di sini: render() sudah memuat ulang
             | pendaftarannya sesudah tiap perbuatan, dan memanggil Orcha
             | sekali lagi dari sini berarti dua permintaan untuk satu tekan
             | tombol — di layar yang dipakai sambil menelepon.
             */
            $this->sarankanJenisLagi = in_array($this->bantuJenis, ['dp', 'pelunasan'], true);

            $this->dispatch('order-updated', message: $hasil['pesan'] ?? 'Titipan dipakai.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Baris kecil di bawah angka yang ditagih: DARI MANA angka itu.
     *
     * Dulu satu kalimat untuk semua keadaan uang muka — "dari Rp 8.000.000",
     * yaitu total tagihannya. Benar selama angkanya memang persentase dari
     * total; salah begitu yang ditagih KEKURANGAN uang muka, karena
     * Rp 1.500.000 bukan bagian dari Rp 8.000.000 melainkan sisa dari
     * Rp 2.000.000. Angka pembanding yang salah membuat admin menjelaskan
     * asal-usul yang keliru ke orang yang sedang menunggu di telepon.
     *
     * null berarti tidak ada yang perlu disebut; pemanggilnya tidak menggambar
     * barisnya sama sekali, bukan menggambar baris kosong.
     */
    public function asalNominal(): ?string
    {
        $tagihan = $this->data['tagihan'] ?? [];
        $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');

        if ($this->bantuJenis === 'angsuran') {
            return 'mengikuti rencana cicilannya';
        }

        if ($this->bantuJenis !== 'dp' || ! isset($tagihan['total'])) {
            return null;
        }

        return match (true) {
            $this->uangMukaTertutup($tagihan) => 'sisa dari '.$rp($tagihan['total'] ?? 0),
            (int) ($tagihan['sudah'] ?? 0) > 0 => 'uang mukanya '.$rp($tagihan['dp'] ?? 0)
                .', sudah masuk '.$rp($tagihan['sudah'] ?? 0),
            default => 'dari '.$rp($tagihan['total'] ?? 0),
        };
    }

    /**
     * Pilih jalur bayarnya; menekan yang sama lagi menutupnya.
     *
     * Menutup kembali itu disengaja, sama seperti di halaman sewa: panel yang
     * tidak bisa ditutup memaksa admin menggulir melewatinya setiap kali ia
     * salah tekan.
     */
    public function pilihCara(string $cara): void
    {
        if (! in_array($cara, ['transfer', 'doku'], true)) {
            return;
        }

        // Diperiksa DI SINI juga, bukan hanya saat menggambar kartunya:
        // muatan Livewire bisa dikirim tanpa pernah melewati kartu apa pun.
        if ($cara === 'doku' && ! $this->dokuHidup()) {
            $this->dispatch('toast-error', message: 'Pembayaran lewat DOKU sedang dimatikan.');

            return;
        }

        if ($cara === 'transfer' && $this->rekeningTransfer() === []) {
            $this->dispatch('toast-error', message: 'Nomor rekening belum disetel di Orcha.');

            return;
        }

        $this->caraBayar = $this->caraBayar === $cara ? '' : $cara;
        $this->resetValidation();
    }

    /*
     | Nominalnya diformat ulang saat isiannya ditinggalkan, sama seperti
     | isian uang lain: "2000000" memaksa admin menghitung nolnya dengan jari
     | sambil menyebut angkanya lewat telepon.
     */
    public function updatedBantuNominal(): void
    {
        $this->bantuNominal = $this->keRupiah($this->angkaDari($this->bantuNominal));
    }

    public function buatkanTagihan(): void
    {
        /*
         | Diperiksa DI SINI juga, bukan hanya saat menggambar tombolnya.
         |
         | Tombolnya memang tidak tergambar saat DOKU mati, tapi tombol yang
         | hilang bukan pengaman: muatan Livewire bisa dikirim tanpa pernah
         | melewatinya, dan borangnya juga bisa sudah terbuka saat DOKU
         | dimatikan di dasbornya semenit lalu. Tanpa ini yang muncul galat
         | 422 dari Orcha, yang terbaca sebagai sistem rusak.
         */
        if (! $this->dokuHidup()) {
            $this->dispatch('toast-error', message: 'Pembayaran lewat DOKU sedang dimatikan. Minta pelanggan transfer '
                .'ke rekening, lalu catat uangnya di halaman rinciannya.');

            return;
        }

        $this->validate([
            'bantuJenis' => 'required|string|in:dp,pelunasan,angsuran,sebagian',
            'bantuMetode' => 'nullable|string',
        ], [], [
            'bantuJenis' => 'jenis pembayaran',
            'bantuMetode' => 'cara bayar',
        ]);

        $nominal = null;

        if ($this->bantuJenis === 'sebagian') {
            $nominal = $this->angkaDari($this->bantuNominal);
            $sisa = (int) ($this->data['tagihan']['sisa'] ?? 0);

            /*
             | Dijaga DI SINI juga, walau Orcha menolaknya sendiri.
             |
             | Bukan pengulangan yang sia-sia: penolakan Orcha datang sebagai
             | toast setelah satu perjalanan jaringan, dan admin yang sedang
             | berbicara di telepon membacanya sebagai "sistemnya bermasalah".
             | Yang di sini menempel pada isiannya, menyebut angka yang
             | berlaku, dan muncul sebelum ada yang menunggu.
             */
            if ($nominal < 1000) {
                $this->addError('bantuNominal', 'Sebutkan berapa yang mau ditagih, minimal Rp 1.000.');

                return;
            }

            if ($sisa > 0 && $nominal > $sisa) {
                $this->addError('bantuNominal',
                    'Lebih besar daripada sisa tagihan ('.$this->keRupiah($sisa).'). '
                    .'Kalau memang mau menagih seluruhnya, pilih pelunasan.');

                return;
            }
        }

        try {
            /*
             | 'metode' tetap dikirim walau null — itu penjagaan tersendiri,
             | lihat uji "metode dikirim kosong, bukan tidak dikirim sama
             | sekali". Yang bersyarat cuma 'nominal': mengirimkannya pada
             | jenis yang nominalnya dihitung Orcha berarti admin menentukan
             | sendiri besar uang mukanya.
             */
            $isi = [
                'jenis' => $this->bantuJenis,
                'metode' => $this->bantuMetode ?: null,
            ];

            if ($nominal !== null) {
                $isi['nominal'] = $nominal;
            }

            $hasil = $this->orcha()->kirim("/pendaftaran/{$this->pendaftaranId}/bayar-doku", $isi);

            $this->tagihanDoku = $hasil['data'] ?? [];

            // Baru dibuat, jadi BUKAN tagihan tersimpan — walau Orcha mungkin
            // memulangkan yang tadi karena memakainya ulang. Yang dibedakan
            // di layar bukan umur tagihannya, melainkan apakah admin baru
            // saja menekan tombolnya: yang baru menekan tahu itu miliknya.
            $this->tagihanDokuTersimpan = false;

            $this->dispatch('order-updated',
                message: $hasil['pesan'] ?? 'Halaman pembayaran dibuatkan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Pesan WhatsApp siap kirim berisi tautan, nominal, dan batas waktunya.
     *
     * Batas waktunya DISEBUTKAN, bukan dibiarkan jadi kejutan. Tautan DOKU
     * hanya hidup setengah jam, dan pelanggan yang membukanya tiga jam
     * kemudian menemukan halaman mati — lalu bertanya lagi lewat WhatsApp,
     * yang justru pekerjaan yang hendak dihemat halaman ini.
     */
    public function pesanWaTagihan(): string
    {
        if ($this->tagihanDoku === []) {
            return '';
        }

        $t = $this->tagihanDoku;

        /*
         | Jenisnya dibaca dari jawaban Orcha, bukan diterjemahkan ulang di
         | sini: jenis yang belum dikenal lemon dulu dikirim ke pelanggan
         | sebagai "uang muka (DP)" untuk setoran yang sama sekali bukan uang
         | muka. Salah tanpa galat, dan yang membacanya pelanggan.
         */
        $baris = [
            'Halo '.($this->data['nama'] ?? '').', berikut tautan pembayaran '
                .(string) ($t['jenis_label'] ?? 'pembayaran').' untuk '
                .($this->data['nama_paket'] ?? $this->data['paket']['nama'] ?? 'trip Anda').'.',
            '',
            'Jumlah: '.($t['nominal_teks'] ?? ''),
        ];

        if (! empty($t['metode_label'])) {
            $baris[] = 'Cara bayar: '.$t['metode_label'];
        }

        $baris[] = '';
        $baris[] = (string) ($t['url'] ?? '');

        if (! empty($t['kedaluwarsa_pada'])) {
            $baris[] = '';
            $baris[] = 'Tautan ini berlaku sampai pukul '
                .\Carbon\Carbon::parse($t['kedaluwarsa_pada'])->locale('id')->translatedFormat('H:i')
                .'. Kalau sudah lewat, kabari saya ya — nanti saya buatkan lagi.';
        }

        return implode("\n", $baris);
    }

    /**
     * Lewat TautanWa, bukan wa.me rakitan sendiri.
     *
     * Penyalin bersama di partial salin-wa merakit ulang emoji pesannya di
     * peramban, dan ia hanya mengenali tautan api.whatsapp.com. Tautan wa.me
     * tetap terbuka, tetapi pesannya terkirim tanpa emoji — tanpa galat.
     */
    public function tautanWaTagihan(): ?string
    {
        if ($this->tagihanDoku === [] || empty($this->data['whatsapp'])) {
            return null;
        }

        return \App\Support\TautanWa::kirim($this->data['whatsapp'], $this->pesanWaTagihan());
    }

    /**
     * Pesan siap kirim berisi rekeningnya.
     *
     * Disusun di sini, bukan diketik admin — alasan yang sama dengan di
     * halaman sewa: nomor rekening yang diketik ulang tiap percakapan adalah
     * nomor yang cepat atau lambat salah satu digitnya.
     */
    public function pesanTransfer(): string
    {
        $rekening = $this->rekeningTransfer();

        if ($rekening === []) {
            return '';
        }

        $paket = $this->data['nama_paket'] ?? $this->data['paket']['nama'] ?? 'trip Anda';

        $baris = [
            'Halo '.($this->data['nama'] ?? '').', untuk '.$paket
                .(($this->data['kode'] ?? null) ? ' dengan kode '.$this->data['kode'] : '').':',
            '',
            'Pembayarannya bisa ditransfer ke:',
            $rekening['bank'],
            $rekening['nomor'],
            'a.n. '.$rekening['atas_nama'],
        ];

        if (($ditagih = $this->nominalDitagih()) !== null) {
            $tagihan = $this->data['tagihan'] ?? [];

            $baris[] = '';
            $baris[] = match ($this->bantuJenis) {
                /*
                 | Tiga keadaan, tiga kalimat — dan yang di tengah dulu tidak
                 | ada. Pemesan yang uang mukanya terbantu titipan dibacakan
                 | "sisa tagihannya", padahal yang ditransfer cuma kekurangan
                 | uang mukanya. Kalimat yang salah di sini terbaca pelanggan
                 | apa adanya: ia mengira sesudah transfer itu lunas.
                 */
                'dp' => match (true) {
                    $this->uangMukaTertutup($tagihan) => 'Yang ditransfer '.$ditagih.' — sisa tagihannya.',
                    (int) ($tagihan['sudah'] ?? 0) > 0 => 'Uang mukanya '.($tagihan['dp_teks'] ?? '')
                        .', sudah masuk '.($tagihan['sudah_teks'] ?? '')
                        .', jadi yang ditransfer '.$ditagih.'.',
                    default => 'Uang mukanya '.($tagihan['dp_persen'] ?? 30).'% = '.$ditagih.'.',
                },
                'pelunasan' => 'Yang ditransfer '.$ditagih.' — seluruh sisanya.',
                default => 'Yang ditransfer '.$ditagih.'.',
            };
        }

        $baris[] = '';
        $baris[] = 'Setelah transfer, mohon kirimkan buktinya ke nomor ini ya. Terima kasih.';

        return implode("\n", $baris);
    }

    /** Tautan WhatsApp lewat api.whatsapp.com, bukan wa.me. */
    public function tautanWa(string $pesan): string
    {
        return \App\Support\TautanWa::kirim($this->data['whatsapp'] ?? null, $pesan);
    }

    /** Kembali ke rinciannya; dipakai tombol di kepala halaman. */
    public function tautanRincian(): string
    {
        return route('admin.orcha.pendaftaran.detail', $this->pendaftaranId);
    }
}
