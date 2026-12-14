<?php

namespace App\Livewire\Pages\Admin\Orcha\Pembagian;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Support\PembagianPeriksa;
use Livewire\Component;

/**
 * Membagi kursi kendaraan dan kamar untuk SATU ROMBONGAN.
 *
 * Satuannya rombongan, bukan pendaftaran — dan itu yang membuat layar ini
 * perlu ada sendiri. Satu bus mengangkut peserta dari banyak pemesanan
 * sekaligus, dan satu kamar twin diisi dua orang yang bisa saja mendaftar
 * terpisah. Dikerjakan dari halaman pendaftaran, dua admin yang membuka dua
 * pemesanan berbeda akan sama-sama menaruh orangnya di "Bus 1 kursi 5" tanpa
 * bisa melihat bentrokannya; yang pertama tahu adalah orang yang berdiri di
 * lorong bus.
 *
 * Cara memakainya dua ketukan, bukan seret-lepas: pilih orangnya, lalu ketuk
 * kursi atau kamarnya. Seret-lepas tidak bisa dipakai di ponsel, dan
 * pembagian ini justru sering dikerjakan sambil berdiri — menelepon hotel di
 * tangan satu dan daftar peserta di tangan lain.
 *
 * Perubahan ditahan di layar sampai Simpan ditekan, dan selama itu DITANDAI
 * belum tersimpan. Menyimpan setiap ketukan berarti satu panggilan ke Orcha
 * per orang untuk pekerjaan yang menyentuh seratus orang; sedangkan menahan
 * tanpa menandai berarti admin menutup tab dan kehilangan satu jam kerja
 * tanpa pernah tahu ia belum menyimpan.
 */
class OrchaPembagianRombongan extends Component
{
    use MemanggilOrcha;

    public int $keberangkatanId;

    /** Keadaan dari Orcha: keberangkatan, kendaraan, kamar, petak, peserta. */
    public array $data = [];

    /**
     * Penempatan yang sedang disusun, kunci peserta => medannya.
     *
     * Dipisahkan dari $data supaya yang BELUM disimpan bisa dibedakan dari yang
     * sudah. Ditulis langsung ke $data, layar jadi tidak punya cara
     * memberitahu admin bahwa pekerjaannya masih di layar saja.
     *
     * @var array<string, array<string, ?string>>
     */
    public array $ubahan = [];

    /** Peserta yang sedang dipilih; ketukan berikutnya menempatkannya. */
    public string $terpilih = '';

    /** Panel pendaftaran kendaraan & kamar, tertutup secara bawaan. */
    public bool $bukaFasilitas = false;

    /** @var array<int, array<string, mixed>> */
    public array $kendaraan = [];

    /** @var array<int, array<string, mixed>> */
    public array $kamar = [];

    /** Pembagian otomatis boleh menimpa yang sudah dibuat tangan? */
    public bool $timpa = false;

    /** Laporan pembagian otomatis terakhir: sisa dan catatan. */
    public array $laporan = [];

    public function mount(int $keberangkatan): void
    {
        $this->keberangkatanId = $keberangkatan;
        $this->muatKeadaan();
    }

    private function muatKeadaan(): void
    {
        $this->data = $this->muat("/keberangkatan/{$this->keberangkatanId}/pembagian")['data'] ?? [];
        $this->kendaraan = $this->data['kendaraan'] ?? [];
        $this->kamar = $this->data['kamar'] ?? [];
        $this->ubahan = [];
        $this->terpilih = '';

        // Isian deretnya mengikuti kamar yang tersimpan, jadi memuat ulang
        // halaman tidak menghapus keterangan bloknya.
        $this->selaraskanDeret();
    }

    /**
     * Peserta rombongan ini, sudah menggabungkan perubahan yang belum
     * tersimpan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function peserta(): array
    {
        return collect($this->data['peserta'] ?? [])
            ->map(function ($satu) {
                $kunci = (string) $satu['kunci'];

                if (! array_key_exists($kunci, $this->ubahan)) {
                    $satu['berubah'] = false;

                    return $satu;
                }

                $satu = array_merge($satu, $this->ubahan[$kunci]);
                $satu['berubah'] = true;

                return $satu;
            })
            ->all();
    }

    public function adaUbahan(): bool
    {
        return $this->ubahan !== [];
    }

    /**
     * Memilih atau membatalkan pilihan satu peserta.
     *
     * Menekan yang sudah terpilih membatalkannya. Tanpa itu, pilihan yang
     * menempel membuat ketukan berikutnya di mana pun memindahkan orang yang
     * admin sudah lupa sedang dipegangnya.
     */
    public function pilih(string $kunci): void
    {
        $this->terpilih = $this->terpilih === $kunci ? '' : $kunci;
    }

    /**
     * Melepas pilihan dari bilah tempel di dasar layar.
     *
     * Dipisahkan dari pilih(): yang menekan "Lepas" di bilah itu tidak sedang
     * menekan sebuah nama, dan memanggil pilih() dengan kunci yang sedang
     * dipegang berarti layar mengirim kunci orang hanya untuk menihilkannya —
     * ikut salah begitu bilahnya sempat tertinggal satu penggambaran di
     * belakang keadaan sebenarnya.
     */
    public function lepaskan(): void
    {
        $this->terpilih = '';
    }

    /**
     * Menempatkan yang terpilih ke satu kursi.
     *
     * Kursi yang SUDAH berpenghuni ditukar isinya, bukan ditumpuk. Menumpuk
     * menghasilkan dua orang di satu kursi — keadaan yang tidak pernah sah, dan
     * yang akibatnya baru terasa setelah bus berjalan. Menolak juga salah:
     * admin yang menukar dua orang pasti melewati keadaan itu di tengah jalan.
     */
    public function tempatkanKursi(string $bus, string $kursi): void
    {
        if ($this->terpilih === '') {
            $this->dispatch('toast-error',
                message: 'Pilih dulu nama pesertanya di daftar Peserta Rombongan Ini, baru ketuk kursinya.');

            return;
        }

        $semua = collect($this->peserta());
        $penghuni = $semua->first(
            fn ($satu) => (string) ($satu['bus'] ?? '') === $bus
                && (string) ($satu['kursi'] ?? '') === $kursi
        );
        $pindah = $semua->firstWhere('kunci', $this->terpilih);

        // Orang yang menempati kursi tujuan mengambil kursi asal orang yang
        // dipindahkan — pertukaran, bukan penggusuran.
        if ($penghuni && (string) $penghuni['kunci'] !== $this->terpilih) {
            $this->catatUbahan((string) $penghuni['kunci'], [
                'bus' => (string) ($pindah['bus'] ?? '') ?: null,
                'kursi' => (string) ($pindah['kursi'] ?? '') ?: null,
            ]);
        }

        $this->catatUbahan($this->terpilih, ['bus' => $bus, 'kursi' => $kursi]);
        $this->terpilih = '';
    }

    /**
     * Seret & lepas: menempatkan satu peserta ke kursi dalam SATU tindakan.
     *
     * Dibuat terpisah, bukan dengan memanggil pilih() lalu tempatkanKursi()
     * dari peramban, karena pilih() MENIHILKAN pilihan kalau kunci yang sama
     * dikirim dua kali — menyeret nama yang kebetulan sedang dipegang akan
     * melepaskannya lebih dulu, lalu tempatkanKursi() menolak dengan "pilih
     * dulu namanya". Dua ketukan yang benar jadi satu seretan yang gagal.
     *
     * Kuncinya diperiksa harus milik rombongan ini. Wewenangnya sendiri tidak
     * bertambah — peramban memang sudah bisa mengirim pilih() dengan kunci apa
     * pun — tetapi jalur baru tidak boleh lebih longgar daripada yang lama,
     * dan di sini pemeriksaannya gratis.
     *
     * Semua aturan penempatan tetap di tempatkanKursi(): kursi berpenghuni
     * DITUKAR, bukan ditumpuk. Menyalinnya ke sini berarti dua salinan aturan
     * yang pasti berbeda suatu hari.
     */
    public function seretKeKursi(string $kunci, string $bus, string $kursi): void
    {
        if (! $this->miliknya($kunci)) {
            return;
        }

        $this->terpilih = $kunci;
        $this->tempatkanKursi($bus, $kursi);
    }

    /** Seret & lepas ke kamar — lihat catatan di seretKeKursi(). */
    public function seretKeKamar(string $kunci, string $nama): void
    {
        if (! $this->miliknya($kunci)) {
            return;
        }

        $this->terpilih = $kunci;
        $this->tempatkanKamar($nama);
    }

    /** Kunci peserta ini benar-benar ada di rombongan yang sedang dibuka. */
    private function miliknya(string $kunci): bool
    {
        return collect($this->peserta())->contains('kunci', $kunci);
    }

    /** Mengosongkan satu kursi tanpa memindahkan siapa pun ke sana. */
    public function kosongkanKursi(string $kunci): void
    {
        $this->catatUbahan($kunci, ['bus' => null, 'kursi' => null]);
    }

    /**
     * Menempatkan yang terpilih ke satu kamar.
     *
     * Kamar yang sudah penuh DITOLAK, berbeda dari kursi. Kapasitas kamar
     * adalah janji ke hotel, bukan tata letak yang bisa dipadatkan: kamar twin
     * berisi tiga orang berarti satu orang tidur di lantai, dan yang mengetahui
     * itu resepsionis hotel pada jam sebelas malam.
     */
    public function tempatkanKamar(string $nama): void
    {
        if ($this->terpilih === '') {
            $this->dispatch('toast-error',
                message: 'Pilih dulu nama pesertanya di daftar Peserta Rombongan Ini, baru ketuk kamarnya.');

            return;
        }

        $kapasitas = (int) (collect($this->kamar)
            ->firstWhere('nama', $nama)['kapasitas'] ?? 0);

        $penghuni = collect($this->peserta())
            ->filter(fn ($satu) => (string) ($satu['kamar'] ?? '') === $nama
                && (string) $satu['kunci'] !== $this->terpilih);

        if ($kapasitas > 0 && $penghuni->count() >= $kapasitas) {
            $this->dispatch('toast-error',
                message: 'Kamar '.$nama.' sudah terisi '.$penghuni->count().' dari '
                    .$kapasitas.' orang. Keluarkan salah satunya dulu, atau pakai kamar lain.');

            return;
        }

        $this->catatUbahan($this->terpilih, ['kamar' => $nama]);
        $this->terpilih = '';
    }

    public function kosongkanKamar(string $kunci): void
    {
        $this->catatUbahan($kunci, ['kamar' => null]);
    }

    /**
     * Mengisi jenis kelamin dari layar ini.
     *
     * Ada di sini, bukan cuma di layar peserta, karena di sinilah
     * kekurangannya terasa: pembagian kamar yang berhenti karena tiga orang
     * belum diisi jenis kelaminnya memaksa admin berpindah ke tiga pendaftaran
     * berbeda lalu kembali — dan yang terjadi berikutnya bukan ia melengkapi
     * data, melainkan ia membagi kamarnya dengan tangan.
     */
    public function setKelamin(string $kunci, string $kelamin): void
    {
        if (! in_array($kelamin, ['Laki-laki', 'Perempuan', ''], true)) {
            return;
        }

        $this->catatUbahan($kunci, ['jenis_kelamin' => $kelamin ?: null]);
    }

    /**
     * Menyimpan jenis kelamin yang datang dari borang riwayat kesehatan.
     *
     * Layar sudah MENAMPILKAN nilai itu — Orcha menggabungkannya saat memuat —
     * tetapi yang tersimpan di baris pesertanya masih kosong. Selama begitu,
     * pembagiannya bergantung pada kaitan lewat NAMA: begitu ejaan nama
     * diperbaiki, jenis kelaminnya hilang lagi dan kamar yang sudah dibagi
     * terbaca sebagai "belum diisi".
     *
     * Sekali tekan untuk seluruh rombongan. Tanpa ini, satu-satunya jalan
     * adalah menekan L atau P enam puluh kali untuk data yang sudah ada.
     */
    public function ambilKelaminDariKesehatan(): void
    {
        $dari = collect($this->peserta())
            ->filter(fn ($satu) => ($satu['kelamin_dari_kesehatan'] ?? false)
                && filled($satu['jenis_kelamin'] ?? null));

        if ($dari->isEmpty()) {
            $this->dispatch('toast-error',
                message: 'Tidak ada yang bisa diambil — tidak ada peserta yang jenis kelaminnya '
                    .'hanya diketahui dari formulir kesehatan.');

            return;
        }

        foreach ($dari as $satu) {
            $this->catatUbahan((string) $satu['kunci'], ['jenis_kelamin' => $satu['jenis_kelamin']]);
        }

        $this->dispatch('order-updated',
            message: $dari->count().' jenis kelamin diambil dari formulir kesehatan. '
                .'Tekan Simpan supaya tidak hilang lagi saat nama diperbaiki.');
    }

    /** @param  array<string, ?string>  $medan */
    private function catatUbahan(string $kunci, array $medan): void
    {
        $this->ubahan[$kunci] = array_merge($this->ubahan[$kunci] ?? [], $medan);
    }

    public function batalkanUbahan(): void
    {
        $this->ubahan = [];
        $this->terpilih = '';
        $this->dispatch('order-updated', message: 'Perubahan yang belum tersimpan dibuang.');
    }

    public function simpan(): void
    {
        if ($this->ubahan === []) {
            $this->dispatch('toast-error', message: 'Belum ada yang diubah.');

            return;
        }

        /*
         | Yang dikirim HANYA baris yang berubah, tetapi tiap baris dikirim
         | LENGKAP keempat medannya.
         |
         | Jalur Orcha memperbarui medan yang disebut saja. Mengirim separuh
         | medan berarti mengosongkan kamar seseorang tidak pernah sampai —
         | ia terbaca sebagai "kamar tidak disebut", bukan "kamar dikosongkan".
         */
        $kirim = collect($this->peserta())
            ->filter(fn ($satu) => $satu['berubah'])
            ->map(fn ($satu) => [
                'kunci' => (string) $satu['kunci'],
                'bus' => (string) ($satu['bus'] ?? ''),
                'kursi' => (string) ($satu['kursi'] ?? ''),
                'kamar' => (string) ($satu['kamar'] ?? ''),
                'jenis_kelamin' => (string) ($satu['jenis_kelamin'] ?? ''),
            ])
            ->values()
            ->all();

        try {
            $balasan = $this->orcha()->ubah(
                "/keberangkatan/{$this->keberangkatanId}/pembagian",
                ['peserta' => $kirim],
            );

            $this->data = array_merge($this->data, $balasan['data'] ?? []);
            $this->ubahan = [];
            $this->terpilih = '';
            $this->laporan = [];

            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Pembagian tersimpan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Membagi otomatis lalu memuat hasilnya.
     *
     * Disimpan langsung di Orcha, tidak ditahan di layar seperti ketukan
     * tangan. Alasannya: yang dihasilkannya puluhan baris sekaligus, dan
     * "belum disimpan" atas puluhan baris tidak bisa diperiksa admin satu per
     * satu sebelum memutuskan. Yang bisa diperiksa justru HASILNYA — dan untuk
     * itu ia harus sudah tergambar di petak dan papan kamar.
     */
    /**
     * Mengembalikan pembagian ke potret sebelumnya.
     *
     * Yang dikembalikan penempatannya, bukan daftar siapa yang ikut: peserta
     * yang pendaftarannya dibatalkan sesudah potret dibuat tidak dihidupkan
     * lagi oleh ini.
     */
    public function kembalikan(int $urutan): void
    {
        if ($this->ubahan !== []) {
            $this->dispatch('toast-error',
                message: 'Simpan atau buang dulu perubahan yang belum tersimpan.');

            return;
        }

        try {
            $balasan = $this->orcha()->kirim(
                "/keberangkatan/{$this->keberangkatanId}/pembagian/kembalikan",
                ['urutan' => $urutan],
            );

            $this->data = array_merge($this->data, $balasan['data'] ?? []);
            $this->laporan = [];
            $this->terpilih = '';

            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Pembagian dikembalikan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function bagiOtomatis(string $apa): void
    {
        if ($this->ubahan !== []) {
            $this->dispatch('toast-error',
                message: 'Simpan atau buang dulu perubahan yang belum tersimpan, '
                    .'supaya tidak bercampur dengan hasil pembagian otomatis.');

            return;
        }

        try {
            $balasan = $this->orcha()->kirim(
                "/keberangkatan/{$this->keberangkatanId}/pembagian/otomatis",
                ['apa' => $apa, 'timpa' => $this->timpa ? 1 : 0],
            );

            $this->data = array_merge($this->data, $balasan['data'] ?? []);
            $this->laporan = [
                'sisa' => $balasan['data']['sisa'] ?? [],
                'catatan' => $balasan['data']['catatan'] ?? [],
            ];

            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Pembagian dikerjakan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /*
     |--------------------------------------------------------------------------
     | Kendaraan & kamar yang disiapkan
     |--------------------------------------------------------------------------
     |
     | Dipisahkan dari penempatan orangnya. Armada dan blok kamar ditentukan
     | sekali saat dipesan ke vendor; penempatan orangnya berubah sampai hari
     | terakhir. Satu borang untuk keduanya berarti setiap pergeseran satu orang
     | mengirim ulang seluruh daftar armada, dan satu kesalahan di sana
     | menghapus kendaraan yang pesertanya sudah ditempatkan.
     */

    public function tambahKendaraan(): void
    {
        $this->kendaraan[] = [
            'nama' => 'Bus '.(count($this->kendaraan) + 1),
            'tata' => '2-2',
            'jumlah_kursi' => 44,
        ];
    }

    public function hapusKendaraan(int $urutan): void
    {
        unset($this->kendaraan[$urutan]);
        $this->kendaraan = array_values($this->kendaraan);
    }

    public function tambahKamar(): void
    {
        $this->kamar[] = ['nama' => '', 'kapasitas' => 2];
    }

    public function hapusKamar(int $urutan): void
    {
        unset($this->kamar[$urutan]);
        $this->kamar = array_values($this->kamar);
    }

    /**
     * Membuat sederet kamar bernomor sekaligus.
     *
     * Hotel memberi blok kamar berurutan ("201 sampai 215"), dan mengetiknya
     * satu per satu lima belas kali adalah pekerjaan yang paling sering
     * membuat fitur ini tidak dipakai sama sekali.
     */
    public string $deretAwal = '';

    public int $deretJumlah = 10;

    public int $deretKapasitas = 2;

    public function tambahDeretKamar(): void
    {
        $awal = trim($this->deretAwal);

        if (! preg_match('/^(\D*)(\d+)$/u', $awal, $cocok)) {
            $this->dispatch('toast-error',
                message: 'Nomor awalnya harus berakhiran angka, misalnya 201 atau A-201.');

            return;
        }

        [, $awalan, $angka] = $cocok;
        $jumlah = max(1, min(60, $this->deretJumlah));
        $lebar = strlen($angka);

        $sudahAda = collect($this->kamar)
            ->map(fn ($satu) => mb_strtolower(trim((string) ($satu['nama'] ?? ''))))
            ->all();

        $ditambah = 0;

        for ($i = 0; $i < $jumlah; $i++) {
            // Nol di depan dipertahankan: hotel yang memberi "012" memberi
            // nomor pintu, bukan bilangan — dan "12" adalah pintu lain.
            $nama = $awalan.str_pad((string) ((int) $angka + $i), $lebar, '0', STR_PAD_LEFT);

            if (in_array(mb_strtolower($nama), $sudahAda, true)) {
                continue;
            }

            $this->kamar[] = ['nama' => $nama, 'kapasitas' => max(1, min(12, $this->deretKapasitas))];
            $sudahAda[] = mb_strtolower($nama);
            $ditambah++;
        }

        // Isiannya TIDAK dikosongkan, melainkan diturunkan ulang dari kamar yang
        // ada sekarang. Dikosongkan, admin kehilangan keterangan blok yang baru
        // saja ia buat — dan admin berikutnya tidak pernah melihatnya sama sekali.
        $this->selaraskanDeret();

        $this->dispatch('order-updated', message: $ditambah === $jumlah
            ? $ditambah.' kamar ditambahkan. Jangan lupa Simpan Kendaraan & Kamar.'
            : $ditambah.' kamar ditambahkan; sisanya sudah ada di daftar.');
    }

    public function simpanFasilitas(): void
    {
        $kendaraan = $this->rapikanKendaraan($this->kendaraan);
        $kamar = $this->rapikanKamar($this->kamar);

        try {
            $balasan = $this->orcha()->ubah(
                "/keberangkatan/{$this->keberangkatanId}/fasilitas",
                ['kendaraan' => $kendaraan, 'kamar' => $kamar],
            );

            $this->data['kendaraan'] = $balasan['data']['kendaraan'] ?? $kendaraan;
            $this->data['kamar'] = $balasan['data']['kamar'] ?? $kamar;
            $this->data['petak'] = $balasan['data']['petak'] ?? ($this->data['petak'] ?? []);
            $this->kendaraan = $this->data['kendaraan'];
            $this->kamar = $this->data['kamar'];

            // Keterangan bloknya mengikuti apa yang BARU SAJA tersimpan, bukan
            // apa yang tadi diketik — kalau Orcha membuang satu baris, isiannya
            // harus ikut menyusut supaya tidak menjanjikan kamar yang tidak ada.
            $this->selaraskanDeret();

            $this->dispatch('order-updated',
                message: $balasan['pesan'] ?? 'Kendaraan dan kamar tersimpan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Membuang baris yang tidak akan ikut tersimpan dan menyeragamkan tipenya.
     *
     * Dipakai DUA kali dengan sengaja: sekali untuk apa yang dikirim ke Orcha,
     * sekali untuk membandingkan layar dengan yang sudah tersimpan. Kalau
     * pembandingnya memakai aturan sendiri, baris bernama kosong akan terbaca
     * sebagai "belum tersimpan" selamanya — padahal ia memang tidak pernah
     * dikirim, dan peringatannya tidak akan pernah bisa hilang.
     *
     * @param  array<int, array<string, mixed>>  $baris
     * @return list<array<string, mixed>>
     */
    private function rapikanKendaraan(array $baris): array
    {
        return collect($baris)
            ->map(fn ($satu) => [
                'nama' => trim((string) ($satu['nama'] ?? '')),
                'tata' => (string) ($satu['tata'] ?? '2-2'),
                'jumlah_kursi' => (int) ($satu['jumlah_kursi'] ?? 0),
            ])
            ->filter(fn ($satu) => $satu['nama'] !== '' && $satu['jumlah_kursi'] > 0)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $baris
     * @return list<array<string, mixed>>
     */
    private function rapikanKamar(array $baris): array
    {
        return collect($baris)
            ->map(fn ($satu) => [
                'nama' => trim((string) ($satu['nama'] ?? '')),
                'kapasitas' => (int) ($satu['kapasitas'] ?? 0),
            ])
            ->filter(fn ($satu) => $satu['nama'] !== '' && $satu['kapasitas'] > 0)
            ->values()
            ->all();
    }

    /**
     * Apa yang ada DI LAYAR tetapi belum pernah sampai ke Orcha.
     *
     * Lahir dari cacat nyata yang dilaporkan pemilik proyek: "sudah di setting
     * dan sudah di simpan lalu di refresh kenapa jadi 0". Penyebabnya bukan
     * Orcha — endpoint fasilitasnya terbukti menyimpan 10 kamar dan
     * membacanya kembali utuh. Penyebabnya layar ini: tambahDeretKamar() dan
     * kawan-kawannya hanya mengisi $this->kamar, sedangkan kepala kartu dan
     * kepingnya menampilkan angka dari situ juga. Jadi menekan "Tutup" alih-alih
     * "Simpan Kendaraan & Kamar" meninggalkan layar yang menampilkan 10 kamar
     * yang tidak ada di mana pun — dan tidak ada satu pun tanda bahwa itu baru
     * ada di layar. Dimuat ulang, angkanya kembali nol, dan terbaca sebagai
     * data hilang padahal tidak pernah tersimpan.
     *
     * @return list<string>
     */
    public function fasilitasBelumTersimpan(): array
    {
        $pasangan = [
            ['kendaraan',
                $this->rapikanKendaraan($this->kendaraan),
                $this->rapikanKendaraan($this->data['kendaraan'] ?? [])],
            ['kamar',
                $this->rapikanKamar($this->kamar),
                $this->rapikanKamar($this->data['kamar'] ?? [])],
        ];

        $pesan = [];

        foreach ($pasangan as [$sebutan, $layar, $tersimpan]) {
            if ($layar === $tersimpan) {
                continue;
            }

            /*
             | Dihitung PER BARIS, bukan dari selisih jumlahnya.
             |
             | Selisih jumlah menyebut angka yang salah begitu baris lama ikut
             | terhapus: membuat 10 kamar baru sementara 2 kamar lama dibuang
             | menghasilkan selisih 8, dan kalimatnya akan berbunyi "8 kamar
             | yang baru dibuat" — padahal yang baru ada 10 dan yang hilang
             | ada 2. Angka yang salah di peringatan lebih buruk daripada
             | tidak ada angkanya sama sekali: ia terdengar pasti.
             */
            $baru = collect($layar)->reject(fn ($satu) => in_array($satu, $tersimpan, true))->count();
            $hilang = collect($tersimpan)->reject(fn ($satu) => in_array($satu, $layar, true))->count();

            $bagian = [];

            if ($baru > 0) {
                $bagian[] = $baru.' '.$sebutan.' yang baru dibuat belum tersimpan';
            }

            if ($hilang > 0) {
                $bagian[] = $hilang.' '.$sebutan.' yang dibuang belum tersimpan';
            }

            // Isinya berubah tanpa ada yang bertambah atau hilang hanya mungkin
            // kalau urutannya yang bergeser — tetap harus disebut, karena
            // urutan kendaraan menentukan urutan petak kursinya.
            $pesan[] = $bagian === []
                ? 'Urutan '.$sebutan.' sudah diubah tetapi belum tersimpan'
                : implode(' dan ', $bagian);
        }

        return $pesan;
    }

    /**
     * Ringkasan yang dibaca ulang dari keadaan di layar, bukan dari Orcha.
     *
     * Angka dari Orcha benar untuk data yang TERSIMPAN; yang sedang dilihat
     * admin termasuk yang belum. Dua angka yang berbeda di satu layar membuat
     * yang membacanya berhenti percaya keduanya.
     */
    public function ringkasan(): array
    {
        $peserta = collect($this->peserta());

        return [
            'total_peserta' => $peserta->count(),
            'laki' => $peserta->where('jenis_kelamin', 'Laki-laki')->count(),
            'perempuan' => $peserta->where('jenis_kelamin', 'Perempuan')->count(),
            'belum_jenis_kelamin' => $peserta->filter(
                fn ($satu) => ! in_array($satu['jenis_kelamin'] ?? null, ['Laki-laki', 'Perempuan'], true)
            )->count(),
            'sudah_kursi' => $peserta->filter(fn ($satu) => filled($satu['kursi'] ?? null))->count(),
            'sudah_kamar' => $peserta->filter(fn ($satu) => filled($satu['kamar'] ?? null))->count(),
            'jumlah_kursi_tersedia' => collect($this->data['kendaraan'] ?? [])->sum('jumlah_kursi'),
            'daya_tampung_kamar' => collect($this->data['kamar'] ?? [])->sum('kapasitas'),
        ];
    }

    /**
     * Peringatan dihitung ULANG di lemon, bukan dibaca dari Orcha.
     *
     * Sebabnya sama dengan ringkasan: yang sedang disusun admin belum terkirim
     * ke sana. Peringatan yang terlambat satu langkah adalah peringatan yang
     * menyala setelah kesalahannya tersimpan.
     *
     * @return array<int, array{jenis: string, pesan: string}>
     */
    public function peringatan(): array
    {
        return PembagianPeriksa::periksa($this->peserta());
    }

    /**
     * Blok kamar yang terbaca dari kamar yang BENAR-BENAR ada.
     *
     * Kenapa diturunkan, bukan disimpan sebagai kolom sendiri: kolom "mulai
     * kamar berapa" adalah sumber kebenaran KEDUA, dan dua sumber yang
     * menjawab pertanyaan sama pasti berselisih suatu hari — admin menghapus
     * kamar 201 dari daftarnya, kolomnya tetap berbunyi "mulai 201", dan yang
     * dipercaya orang berikutnya adalah kalimat yang salah. Diturunkan dari
     * daftarnya, keterangan ini tidak mungkin berbeda dari kenyataannya.
     *
     * Bentuknya persis kendaraan dibalik: di sana yang disimpan tatanannya dan
     * petak kursinya diturunkan; di sini yang disimpan kamarnya dan keterangan
     * bloknya yang diturunkan. Kedua arah sama-sama menjaga satu sumber saja.
     *
     * Mengembalikan null kalau namanya bukan deret bernomor berurutan dengan
     * awalan yang sama — "Melati", "Kenanga", "Anggrek" memang bukan blok, dan
     * mengarang keterangan blok untuknya lebih buruk daripada diam.
     *
     * @return array{awalan: string, awal: string, akhir: string, jumlah: int, kapasitas: int}|null
     */
    public function blokKamar(): ?array
    {
        $baris = collect($this->kamar)
            ->map(fn ($satu) => [
                'nama' => trim((string) ($satu['nama'] ?? '')),
                'kapasitas' => (int) ($satu['kapasitas'] ?? 0),
            ])
            ->filter(fn ($satu) => $satu['nama'] !== '' && $satu['kapasitas'] > 0)
            ->values();

        if ($baris->count() < 2) {
            return null;
        }

        // Kapasitasnya harus seragam: blok yang isinya campur 2 dan 4 orang
        // tidak bisa disebut "isi per kamar" dengan satu angka.
        if ($baris->pluck('kapasitas')->unique()->count() !== 1) {
            return null;
        }

        $awalan = null;
        $angka = [];
        $lebar = null;

        foreach ($baris as $satu) {
            if (! preg_match('/^(\D*)(\d+)$/u', $satu['nama'], $cocok)) {
                return null;
            }

            $awalan ??= $cocok[1];
            $lebar ??= strlen($cocok[2]);

            // Awalan dan lebar angkanya harus sama — "201" dan "A-07" dalam
            // satu daftar bukan satu blok, dan "7" bersama "07" bukan deret
            // yang sama walau angkanya berurutan.
            if ($cocok[1] !== $awalan || strlen($cocok[2]) !== $lebar) {
                return null;
            }

            $angka[] = (int) $cocok[2];
        }

        sort($angka);

        // Harus BERURUTAN tanpa lompatan. 201, 202, 205 bukan "201 sampai 205":
        // menyebutnya begitu membuat admin mengira dua kamar yang tidak ada
        // sedang menunggu diisi.
        foreach ($angka as $i => $n) {
            if ($n !== $angka[0] + $i) {
                return null;
            }
        }

        return [
            'awalan' => $awalan,
            'awal' => $awalan.str_pad((string) $angka[0], $lebar, '0', STR_PAD_LEFT),
            'akhir' => $awalan.str_pad((string) end($angka), $lebar, '0', STR_PAD_LEFT),
            'jumlah' => count($angka),
            'kapasitas' => $baris->first()['kapasitas'],
        ];
    }

    /**
     * Mengisi ketiga isian deret dari blok yang terbaca sekarang.
     *
     * Tanpa ini, memuat ulang halaman mengembalikan isiannya ke kosong/10/2 —
     * dan admin harus mengingat sendiri blok mana yang sedang dipakai. Admin
     * yang baru pertama membuka rombongan ini tidak punya apa pun untuk
     * diingat.
     */
    private function selaraskanDeret(): void
    {
        $blok = $this->blokKamar();

        if (! $blok) {
            return;
        }

        $this->deretAwal = $blok['awal'];
        $this->deretJumlah = $blok['jumlah'];
        $this->deretKapasitas = $blok['kapasitas'];
    }

    /**
     * Berapa orang yang sudah menempati tiap kamar, menurut keadaan di layar.
     *
     * Dipakai di panel Atur supaya pertanyaan "yang sudah kebagi mana" terjawab
     * di tempat kamarnya diubah — bukan dengan menutup panel dulu, melihat
     * papan kamar di bawah, lalu membukanya lagi dan mengingat-ingat.
     *
     * Dihitung dari peserta(), jadi perubahan yang belum disimpan ikut
     * terhitung: kamar yang baru saja diisi tidak boleh terbaca masih kosong.
     *
     * @return array<string, int>
     */
    public function isiKamar(): array
    {
        return collect($this->peserta())
            ->map(fn ($satu) => trim((string) ($satu['kamar'] ?? '')))
            ->filter(fn ($nama) => $nama !== '')
            ->countBy()
            ->all();
    }

    public function render()
    {
        return view('livewire.pages.admin.orcha.pembagian.index', [
            'keberangkatan' => $this->data['keberangkatan'] ?? [],
            'petak' => $this->data['petak'] ?? [],
            'pilihanTata' => $this->data['pilihan_tata'] ?? [],
            'peserta' => $this->peserta(),
            'ringkasan' => $this->ringkasan(),
            'peringatan' => $this->peringatan(),
            'riwayat' => $this->data['riwayat'] ?? [],
        ])->layout('livewire.layout.templateindex');
    }
}
