<?php

namespace App\Livewire\Pages\Admin\Orcha\Penyewaan;

use App\Livewire\Pages\Admin\Orcha\Concerns\BagianUnit;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Lembar serah terima satu unit sewa.
 *
 * Halaman tersendiri, bukan jendela di atas daftar. Isinya panjang — tenggat,
 * kilometer, bahan bakar, jaminan, pemeriksaan bodi per bagian, dan rincian
 * denda — dan jendela setinggi layar penuh menyulitkan admin membandingkan
 * kondisi awal dengan akhir sambil menggulung.
 *
 * Dibuka lewat alamat biasa, jadi tombol di daftar cukup berupa tautan. Tidak
 * ada yang perlu berhasil lebih dulu sebelum halamannya terbuka.
 */
class OrchaSerahTerimaForm extends Component
{
    use BagianUnit;
    use MemanggilOrcha;
    use WithFileUploads;

    /** Foto berkas jaminan penyewa (KTP/SIM) yang baru dipilih admin. */
    public $berkasJaminan;

    /** Penyewaan yang lembarnya sedang dibuka. */
    public ?int $serahTerimaUntuk = null;

    public array $sewa = [];

    public string $diserahkanPada = '';

    public string $dikembalikanPada = '';

    /** Jadwal sewa dalam bentuk isian, untuk mengisikan dan untuk dibaca. */
    public string $jadwalMulai = '';

    public string $jadwalSelesai = '';

    /**
     * Benar kalau waktu diserahkan datang dari JADWAL, bukan dari catatan.
     *
     * Bedanya harus terbaca di layar. Angka yang sudah tercatat adalah
     * kenyataan; angka dari jadwal baru dugaan yang kebetulan hampir selalu
     * benar. Admin yang mengira keduanya sama akan melewatkan penyerahan yang
     * molor dua jam — dan dua jam itu tidak pernah tercatat di mana pun.
     */
    public bool $diserahkanDariJadwal = false;

    public $kilometerAwal = '';

    public $kilometerAkhir = '';

    public string $bahanBakarAwal = '';

    public string $bahanBakarAkhir = '';

    public string $jaminan = '';

    /** @var array<string, string> bagian => kondisi */
    public array $kondisiAwal = [];

    public array $kondisiAkhir = [];

    /**
     * Biaya tiap bagian yang rusak, bisa disunting satu per satu.
     *
     * Daftar tarif hanya perkiraan; harga bengkel yang sebenarnya berbeda tiap
     * kejadian. Kalau admin hanya bisa mengubah totalnya, rincian yang
     * ditunjukkan ke penyewa jadi tidak cocok dengan angka yang ditagih — dan
     * rincian yang tidak cocok lebih buruk daripada tidak ada rincian.
     *
     * @var array<string, string> bagian => biaya
     */
    public array $biayaKerusakan = [];

    /**
     * Baris kerusakan yang tampil berasal dari ketetapan lama, bukan usulan.
     *
     * Membedakan keduanya penting di layar: "usulan" boleh diabaikan, sedangkan
     * yang sudah ditetapkan berarti sudah ditagihkan ke penyewa.
     */
    public bool $dariKetetapan = false;

    public $dendaKeterlambatan = 0;

    public $dendaKerusakan = 0;

    public $dendaLain = 0;

    public string $catatanDenda = '';

    public function mount(int $penyewaan): void
    {
        /*
         | Halaman tersendiri, bukan jendela di atas daftar.
         |
         | Lembarnya panjang — tenggat, kilometer, bahan bakar, jaminan,
         | pemeriksaan bodi, dan rincian denda — dan jendela yang isinya
         | segulung layar penuh menyulitkan admin membandingkan kondisi awal
         | dengan akhir. Ia juga dibuka lewat alamat biasa, jadi tombolnya cukup
         | tautan: tidak ada yang bisa gagal sebelum halamannya terbuka.
         */
        $this->serahTerimaUntuk = $penyewaan;

        $baris = $this->muat("/penyewaan/{$penyewaan}")['data'] ?? [];

        if ($baris === []) {
            $this->galat = $this->galat ?: 'Data sewa itu tidak ditemukan di Orcha.';

            return;
        }

        // Usulan sistem lahir dari selisih kondisi awal dan akhir, jadi ia
        // hilang sendiri begitu unit selesai diperiksa: keadaan barunya sudah
        // jadi patokan, dan selisihnya nol. Padahal dendanya sudah ditetapkan
        // dan masih ditagihkan. Kalau baris-barisnya ikut lenyap dari layar,
        // admin melihat total tanpa alasan — dan itu yang ditanya penyewa.
        //
        // Maka rincian yang sudah disimpan dipakai sebagai ganti usulan.
        $this->dariKetetapan = ($baris['rincian_denda_kerusakan'] ?? []) === []
            && ! empty($baris['rincian_denda']);

        if ($this->dariKetetapan) {
            $baris['rincian_denda_kerusakan'] = $baris['rincian_denda'];
        }

        $this->sewa = $baris;

        $this->diserahkanPada = $this->waktuIsian($baris['diserahkan_pada'] ?? null);
        $this->dikembalikanPada = $this->waktuIsian($baris['dikembalikan_pada'] ?? null);

        $this->jadwalMulai = $this->waktuIsian(
            $this->gabungJadwal($baris['tanggal_mulai'] ?? null, $baris['jam_mulai'] ?? null)
        );
        $this->jadwalSelesai = $this->waktuIsian(
            ($baris['jadwal_selesai'] ?? null)
                ?: $this->gabungJadwal($baris['tanggal_selesai'] ?? null, $baris['jam_selesai'] ?? null)
        );

        /*
         | Waktu DISERAHKAN diisikan dari jadwal; waktu KEMBALI tidak. Bukan
         | karena yang satu lebih tepat, melainkan karena akibat salahnya jauh
         | berbeda.
         |
         | Jam penyerahan tidak menentukan apa pun: tagihannya dari durasi,
         | dendanya dari jadwal selesai lawan waktu kembali. Salah sedikit di
         | sini salah catatan, bukan salah uang.
         |
         | Waktu kembali menentukan DUA hal sekaligus — status sewa menjadi
         | Selesai, dan denda keterlambatan. Mengisikannya lebih dulu berarti
         | admin yang membuka lembar ini cuma untuk memotret KTP, lalu menekan
         | Simpan, menutup sewa yang unitnya masih di jalan DAN menghapus
         | keterlambatan yang sebenarnya terjadi. Jadi ia tetap kosong sampai
         | ada yang menekannya sendiri — "Sekarang" atau "Sesuai jadwal".
         |
         | Yang sudah pernah disimpan tidak pernah ditimpa: kalau jadwalnya
         | berubah (reschedule) setelah unit diserahkan, catatan penyerahan
         | yang sungguhan yang menang.
         */
        if ($this->diserahkanPada === '' && $this->jadwalMulai !== '') {
            $this->diserahkanPada = $this->jadwalMulai;
            $this->diserahkanDariJadwal = true;
        }
        $this->kilometerAwal = $baris['kilometer_awal'] ?? '';
        $this->kilometerAkhir = $baris['kilometer_akhir'] ?? '';
        $this->bahanBakarAwal = $baris['bahan_bakar_awal'] ?? '';
        $this->bahanBakarAkhir = $baris['bahan_bakar_akhir'] ?? '';
        $this->jaminan = $baris['jaminan'] ?? '';
        // Kolom "saat diserahkan" diisikan dari kondisi terakhir unit yang
        // tercatat. Tanpa ini admin mengetik ulang daftar lecet lama setiap
        // kali unit disewakan — dan yang lupa diketik akan tertagih ke penyewa
        // berikutnya sebagai kerusakan baru.
        $this->kondisiAwal = $baris['kondisi_awal'] ?: ($baris['kondisi_unit_terkini'] ?? []);
        $this->kondisiAkhir = $baris['kondisi_akhir'] ?: [];

        // Keduanya terisi dengan usulan sistem supaya admin melanjutkan, bukan
        // menaksir dari nol. Angka yang sudah pernah disimpan tidak ditimpa.
        $this->dendaKeterlambatan = $baris['denda_keterlambatan'] ?: ($baris['denda_keterlambatan_usulan'] ?? 0);
        // Tiap bagian yang rusak punya barisnya sendiri, terisi tarif usulan
        // dan bisa disunting. Totalnya mengikuti jumlah baris-baris itu.
        // Dikunci dengan kunci bagian (bodi_kiri), bukan namanya ("Bodi
        // samping kiri"). Nama bagian mengandung spasi dan "&", dan Livewire
        // tidak bisa mengikat isian ke kunci seperti itu — ketikan admin hilang
        // begitu isiannya ditinggalkan, persis seperti yang terjadi kemarin.
        $this->biayaKerusakan = collect($baris['rincian_denda_kerusakan'] ?? [])
            ->mapWithKeys(fn ($satu) => [
                $satu['kunci'] ?? \Illuminate\Support\Str::slug($satu['bagian'], '_') => number_format((int) $satu['biaya'], 0, ',', '.'),
            ])
            ->all();

        $this->dendaKerusakan = $baris['denda_kerusakan'] ?: ($baris['denda_kerusakan_usulan'] ?? 0);
        $this->dendaLain = $baris['denda_lain'] ?? 0;
        $this->catatanDenda = $baris['catatan_denda'] ?: $this->rangkumKerusakan($baris);

        $this->rapikanRupiah();
    }

    /**
     * Menandai unit kembali sekarang juga.
     *
     * Serah terima dicatat saat unitnya benar-benar ada di depan admin, jadi
     * "sekarang" adalah jawaban yang benar hampir setiap kali. Mengetik tanggal
     * dan jam sendiri hanya menambah peluang salah ketik — dan salah ketik di
     * sini berarti denda keterlambatan yang salah.
     */
    /**
     * Menandai unit diserahkan sekarang juga.
     *
     * Sepadan dengan tombol di kolom kembali, dan ada alasannya sendiri:
     * waktu penyerahan TERISI dari jadwal, dan unit yang keluar telat satu
     * jam akan tercatat tepat waktu kalau tidak ada jalan cepat membetulkannya.
     * Mengetik tanggal dan jam sendiri terlalu mahal untuk pembetulan yang
     * kecil — dan yang terlalu mahal tidak dilakukan.
     */
    public function diserahkanSekarang(): void
    {
        $this->diserahkanPada = now()->format('Y-m-d\TH:i');
        $this->diserahkanDariJadwal = false;
    }

    public function kembaliSekarang(): void
    {
        $this->dikembalikanPada = now()->format('Y-m-d\TH:i');
    }

    /**
     * Menandai unit kembali TEPAT pada jadwalnya.
     *
     * Terdengar seperti kemudahan kecil, padahal ia menutup satu cara membuat
     * denda palsu: unit kembali jam 08:00 sesuai jadwal, admin baru sempat
     * mencatatnya jam 09:30. Menekan "Sekarang" di situ menuliskan 09:30 dan
     * penyewa tertagih satu setengah jam keterlambatan yang tidak pernah ada.
     * Satu-satunya jalan lain adalah mengetik tanggal dan jamnya sendiri —
     * yang justru paling mudah salah.
     */
    public function kembaliSesuaiJadwal(): void
    {
        if ($this->jadwalSelesai !== '') {
            $this->dikembalikanPada = $this->jadwalSelesai;
        }
    }

    /**
     * Begitu admin menyentuh waktu penyerahan, ia bukan lagi angka jadwal.
     *
     * Penanda ini yang membuat keterangan "terisi dari jadwal" hilang. Kalau
     * ia tetap tertinggal sesudah diubah, keterangannya berbohong — dan
     * keterangan yang pernah berbohong tidak dibaca lagi lain kali.
     */
    public function updatedDiserahkanPada(): void
    {
        $this->diserahkanDariJadwal = false;
    }

    /**
     * Menyimpan foto berkas jaminan penyewa.
     *
     * Dikirim terpisah dari lembar serah terima, jadi admin bisa memotret KTP
     * saat unit diserahkan tanpa harus menunggu seluruh lembarnya lengkap.
     * Isian bertipe berkas juga tidak bisa ikut di badan JSON yang sama.
     */
    public function simpanJaminan(): void
    {
        if (! $this->serahTerimaUntuk || ! $this->berkasJaminan) {
            return;
        }

        $this->validate([
            'berkasJaminan' => 'image|max:8192',
        ], [], ['berkasJaminan' => 'foto berkas jaminan']);

        $berhasil = $this->kirimData(
            "/penyewaan/{$this->serahTerimaUntuk}/berkas-jaminan",
            [],
            'Foto berkas jaminan tersimpan di Orcha.',
            $this->berkasJaminan,
        );

        if ($berhasil) {
            $this->reset('berkasJaminan');
        }
    }

    /** Kembali ke daftar. Dulu menutup jendela; sekarang berpindah halaman. */
    public function tutup(): void
    {
        $this->redirectRoute('admin.orcha.penyewaan', navigate: true);
    }

    public function simpanSerahTerima(): void
    {
        if (! $this->serahTerimaUntuk) {
            return;
        }

        $this->kirimPerubahan("/penyewaan/{$this->serahTerimaUntuk}/serah-terima", [
            'diserahkan_pada' => $this->diserahkanPada ?: null,
            'dikembalikan_pada' => $this->dikembalikanPada ?: null,
            'kilometer_awal' => $this->kilometerAwal !== '' ? (int) $this->kilometerAwal : null,
            'kilometer_akhir' => $this->kilometerAkhir !== '' ? (int) $this->kilometerAkhir : null,
            'bahan_bakar_awal' => $this->bahanBakarAwal ?: null,
            'bahan_bakar_akhir' => $this->bahanBakarAkhir ?: null,
            'jaminan' => $this->jaminan ?: null,
            'kondisi_awal' => $this->kondisiAwal ?: null,
            'kondisi_akhir' => $this->kondisiAkhir ?: null,
            'denda_keterlambatan' => $this->angka($this->dendaKeterlambatan),
            'denda_kerusakan' => $this->angka($this->dendaKerusakan),
            'denda_lain' => $this->angka($this->dendaLain),
            'catatan_denda' => $this->catatanDenda ?: null,
            'rincian_denda' => $this->rincianDitetapkan() ?: null,
        ], 'Catatan serah terima kendaraan tersimpan di Orcha.');

        $this->tutup();
    }

    /**
     * Rincian denda kerusakan sebagaimana yang admin tetapkan, untuk disimpan.
     *
     * Angka yang dikirim adalah yang tertulis di layar, bukan tarif usulannya —
     * yang ditagihkan ke penyewa harus sama persis dengan yang tercatat.
     *
     * @return array<int, array{bagian: string, dari: ?string, jadi: ?string, biaya: int}>
     */
    private function rincianDitetapkan(): array
    {
        return collect($this->sewa['rincian_denda_kerusakan'] ?? [])
            ->map(function ($satu) {
                $kunci = $satu['kunci'] ?? \Illuminate\Support\Str::slug($satu['bagian'], '_');

                return [
                    'bagian' => $satu['bagian'],
                    'dari' => $satu['dari'] ?? null,
                    'jadi' => $satu['jadi'] ?? null,
                    'biaya' => $this->angka($this->biayaKerusakan[$kunci] ?? $satu['biaya']),
                ];
            })
            ->all();
    }

    /**
     * Tanggal + jam dari Orcha jadi satu waktu.
     *
     * Jamnya bisa tidak ada; yang tersisa tanggalnya saja, dan tengah malam
     * adalah tebakan yang lebih buruk daripada tidak menebak sama sekali —
     * "diserahkan 00:00" terbaca seperti fakta, padahal cuma kekosongan.
     */
    private function gabungJadwal(?string $tanggal, ?string $jam): ?string
    {
        if (! $tanggal || ! $jam) {
            return null;
        }

        return $tanggal.' '.$jam;
    }

    /** Bentuk yang diterima isian datetime-local di peramban. */
    private function waktuIsian(?string $waktu): string
    {
        return $waktu ? \Carbon\Carbon::parse($waktu)->format('Y-m-d\TH:i') : '';
    }

    /**
     * Catatan denda yang sudah setengah jadi.
     *
     * Isinya bagian mana yang memburuk berikut biayanya — kalimat itu yang
     * dibacakan ke penyewa saat menagih, dan mengetiknya ulang dari ceklis
     * yang baru saja diisi hanya membuang waktu.
     */
    private function rangkumKerusakan(array $baris): string
    {
        $rincian = $baris['rincian_denda_kerusakan'] ?? [];

        if ($rincian === []) {
            return '';
        }

        return collect($rincian)
            ->map(fn ($satu) => $satu['bagian'].' ('.strtolower($satu['dari']).' → '
                .strtolower($satu['jadi']).') Rp '.number_format($satu['biaya'], 0, ',', '.'))
            ->implode("\n");
    }

    /**
     * Rupiah dibaca dan ditulis bertitik.
     *
     * Angka denda di sini bisa berjuta-juta; "1500000" tanpa pemisah gampang
     * dibaca keliru satu digit, dan salah satu digit di kolom denda berarti
     * salah tagih sepuluh kali lipat.
     */
    public function updatedDendaKeterlambatan(): void
    {
        $this->rapikanRupiah();
    }

    public function updatedDendaKerusakan(): void
    {
        $this->rapikanRupiah();
    }

    /**
     * Mengubah biaya satu bagian berarti totalnya ikut berubah.
     *
     * Yang disunting admin adalah barisnya; totalnya sekadar hasil penjumlahan
     * — tidak ada tempat untuk mengetik total yang berbeda dari rinciannya.
     */
    public function updatedBiayaKerusakan(): void
    {
        $jumlah = 0;

        foreach ($this->biayaKerusakan as $bagian => $biaya) {
            $angka = $this->angka($biaya);
            $this->biayaKerusakan[$bagian] = number_format($angka, 0, ',', '.');
            $jumlah += $angka;
        }

        $this->dendaKerusakan = number_format($jumlah, 0, ',', '.');
        $this->catatanDenda = $this->rangkumDariIsian();
    }

    /** Catatan denda ditulis ulang dari baris yang sedang tampil. */
    private function rangkumDariIsian(): string
    {
        $rincian = $this->sewa['rincian_denda_kerusakan'] ?? [];

        if ($rincian === []) {
            return $this->catatanDenda;
        }

        return collect($rincian)
            ->map(function ($satu) {
                $kunci = $satu['kunci'] ?? \Illuminate\Support\Str::slug($satu['bagian'], '_');

                return $satu['bagian'].' ('.strtolower($satu['dari']).' → '.strtolower($satu['jadi']).') Rp '
                    .($this->biayaKerusakan[$kunci] ?? number_format((int) $satu['biaya'], 0, ',', '.'));
            })
            ->implode("\n");
    }

    public function updatedDendaLain(): void
    {
        $this->rapikanRupiah();
    }

    private function rapikanRupiah(): void
    {
        foreach (['dendaKeterlambatan', 'dendaKerusakan', 'dendaLain'] as $isian) {
            $angka = (int) preg_replace('/\D/', '', (string) $this->{$isian});
            $this->{$isian} = number_format($angka, 0, ',', '.');
        }
    }

    /** Angka polos untuk dikirim ke Orcha, apa pun cara admin menuliskannya. */
    private function angka($nilai): int
    {
        return (int) preg_replace('/\D/', '', (string) $nilai);
    }

    /** Bagian yang diperiksa untuk unit ini — aturannya di trait BagianUnit. */
    public function bagianPeriksa(): array
    {
        return $this->bagianUntukUnit(
            data_get($this->sewa, 'kendaraan.jenis'),
            $this->kondisiAwal,
            $this->kondisiAkhir,
        );
    }

    public function render()
    {
        return view('livewire.pages.admin.orcha.penyewaan.serah-terima', [
            'bagianPeriksa' => $this->bagianPeriksa(),
            'pilihanKondisi' => $this->rujukan('kondisi_pemeriksaan'),
        ])->layout('livewire.layout.templateindex');
    }
}
