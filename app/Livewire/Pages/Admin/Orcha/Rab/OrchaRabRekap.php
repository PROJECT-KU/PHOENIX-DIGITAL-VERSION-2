<?php

namespace App\Livewire\Pages\Admin\Orcha\Rab;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\IsianRupiah;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Rekap pengeluaran sesudah trip jalan.
 *
 * Menjawab dua hal yang tidak bisa dijawab RAB sendirian: trip ini
 * sebenarnya untung berapa, dan uang mana yang masih menggantung.
 *
 * TIGA angka per baris — RAB, tagihan vendor, yang dibayar — dan angka
 * ketiga itu yang membuat seluruhnya berguna. Tanpa tagihan dicatat
 * terpisah, hotel yang lupa dilunasi terlihat persis seperti hotel yang
 * memberi cashback: keduanya "RAB dikurangi dibayar = 1 juta".
 */
class OrchaRabRekap extends Component
{
    /**
     * Batas lembar bukti untuk SATU pembayaran, sama dengan di Orcha.
     *
     * Ditulis dua kali dengan sengaja: ditolak di sini, admin melihat
     * pesannya sebelum lima gambar 4 MB dikirim lewat jaringan dan diputus
     * hosting tanpa pesan yang bisa dibaca.
     */
    public const BATAS_BUKTI = 5;

    /**
     * Aturan satu lembar bukti — sama persis dengan di Orcha.
     *
     * BUKAN 'image'. Vendor besar mengirim invoice sebagai PDF, dan
     * 'image' menolaknya dengan kalimat "harus berupa gambar". Yang
     * terjadi kemudian: admin memotret layar laptopnya sendiri, dan yang
     * tersimpan sebagai bukti adalah foto miring sebuah monitor.
     */
    public const ATURAN_BUKTI = 'file|mimes:jpg,jpeg,png,webp,pdf|max:4096';

    use IsianRupiah;
    use MemanggilOrcha;
    use WithFileUploads;

    public int $rabId;

    /**
     * Saringan baris: semua | belum-direkap | belum-lunas | tanpa-bukti | luar-rab.
     *
     * Dua puluh baris yang harus digulir satu per satu membuat pertanyaan
     * "mana yang belum beres" dijawab dengan membaca semuanya — dan yang
     * terlewat selalu yang di tengah.
     */
    public string $saring = 'semua';

    /** Pencarian nama biaya atau vendor. */
    public string $cari = '';

    /** Tagihan per baris biaya, sebagai teks rupiah. @var array<int, string> */
    public array $tagihan = [];

    /** PIC per baris biaya. @var array<int, string> */
    public array $pic = [];

    /**
     * Jatuh tempo tagihan per baris biaya.
     *
     * Boleh kosong: sebagian vendor memang dibayar di tempat.
     *
     * @var array<int, string>
     */
    public array $tempo = [];

    /** Baris yang jendela dokumen tagihannya sedang terbuka. */
    public ?int $dokumenUntuk = null;

    /** Lembar dokumen tagihan yang hendak dilampirkan. @var mixed */
    public $dokumenBaru;

    /**
     * Catatan per baris biaya.
     *
     * Orcha menerimanya sejak jalur rekap ada, tetapi layar ini tidak pernah
     * punya kotaknya — jadi "tagihan naik karena extrabed" tidak punya
     * tempat tinggal, dan selisihnya tak terjelaskan sebulan kemudian.
     *
     * @var array<int, string>
     */
    public array $catatan = [];

    /**
     * Nilai yang TERAKHIR datang dari Orcha, per baris.
     *
     * Dua gunanya, dan keduanya tidak bisa dikerjakan satu penanda "sudah
     * terisi" sederhana:
     *
     * 1. Membedakan kotak yang masih perawan dari kotak yang sudah diketik.
     *    Tanpa itu, tiap tindakan yang berhasil — menyimpan baris LAIN,
     *    mencatat pembayaran, menambah lembar bukti — mengisi ulang seluruh
     *    kotak dari jawaban Orcha dan menyapu angka yang belum sempat
     *    disimpan. Tidak ada galat, tidak ada peringatan: kotaknya cuma
     *    kosong lagi, persis seperti sebelum diketik.
     * 2. Menggambar penanda "belum disimpan". Kotak yang memformat dirinya
     *    sendiri jadi "7.500.000" terbaca seperti kotak yang sudah
     *    tersimpan.
     *
     * @var array<int, array<string, string>>
     */
    public array $asli = [];

    /** Baris biaya yang panel "tambah pembayaran"-nya sedang terbuka. */
    public ?int $bayarUntuk = null;

    public array $bayar = ['jenis' => 'pelunasan', 'nominal' => '', 'tanggal' => '', 'catatan' => ''];

    /**
     * Lembar bukti pembayaran — BOLEH lebih dari satu.
     *
     * Satu kali uang keluar sering punya beberapa kertas: kwitansi vendor,
     * nota, bukti transfer. Lembar pertama jadi lembar utama, sisanya
     * menempel padanya. Dulu slotnya satu, jadi lembar kedua hanya bisa
     * masuk lewat "Ganti bukti" — yang mengarsipkan lembar pertama dan
     * membuatnya hilang dari layar.
     *
     * @var mixed satu berkas atau larik berkas
     */
    public $bukti;

    /** Pembayaran yang berkas buktinya sedang diurus. */
    public ?int $gantiUntuk = null;

    /**
     * Pembayaran yang ANGKANYA sedang diperbaiki.
     *
     * Dipisahkan dari $gantiUntuk: memperbaiki nominal dan mengganti lembar
     * bukti adalah dua hal yang berbeda, dan menumpuknya pada satu panel
     * membuat "salah ketik satu digit" diam-diam juga berarti "arsipkan
     * buktinya".
     */
    public ?int $ubahBayarUntuk = null;

    /** Pengganti lembar UTAMA; yang lama diarsipkan Orcha. */
    public $buktiBaru;

    /** Lembar yang DITAMBAHKAN ke pembayaran yang sudah ada. @var mixed */
    public $lampiranBaru;

    /** Jendela "pengeluaran di luar RAB" sedang terbuka. */
    public bool $bukaLuar = false;

    /** Jendela "bayar beberapa tagihan" sedang terbuka. */
    /*
     | Dinamai $borongBuka, BUKAN $bukaBorong, dan itu bukan selera.
     | Pemindai penanda morph Livewire melewatkan penanda pembuka sebuah
     | syarat yang awalan teksnya sama dengan syarat lain di berkas yang
     | sama — dan "@if (\$buka..." sudah dipakai dua jendela lain di sini.
     */
    public bool $borongBuka = false;

    /**
     * Nominal yang dibayarkan per baris, hanya yang diisi yang ikut.
     *
     * Dipilih lewat ANGKANYA, bukan lewat centang terpisah: centang dan
     * nominal yang berdiri sendiri-sendiri membuat baris tercentang
     * bernominal kosong — dan itu keadaan yang harus dijelaskan dengan
     * pesan galat yang tidak perlu ada.
     *
     * @var array<int, string>
     */
    public array $borong = [];

    public array $borongBayar = ['jenis' => 'pelunasan', 'tanggal' => '', 'catatan' => ''];

    /** Bukti transfernya — SATU untuk semua baris. @var mixed */
    public $borongBukti;

    /** Jendela "pemasukan lain" sedang terbuka. */
    public bool $bukaMasuk = false;

    /** Pemasukan yang sedang DIUBAH, bukan dibuat baru. */
    public ?int $masukUbahId = null;

    /**
     * Fee, komisi, cashback — uang yang MASUK karena trip ini berjalan.
     *
     * Bukan potongan tagihan vendor. Menurunkan tagihan sebesar fee memang
     * menghasilkan untung yang sama, tetapi membuat angka di layar berbeda
     * dari angka di invoice vendor — dan selisih itulah yang paling
     * menyulitkan saat catatannya dipersoalkan berbulan kemudian.
     *
     * @var array<string, string>
     */
    public array $masuk = ['nama' => '', 'nominal' => '', 'tanggal' => '', 'catatan' => ''];

    /** Bukti terima — boleh beberapa lembar. @var mixed */
    public $masukBukti;

    /**
     * Baris di luar RAB yang sedang DIUBAH, bukan dibuat baru.
     *
     * Satu jendela untuk dua pekerjaan, karena isiannya sama persis —
     * yang berbeda cuma bagian pembayaran, yang tidak muncul saat mengubah:
     * pembayaran punya barisnya sendiri yang bisa diubah di tempatnya.
     */
    public ?int $luarUbahId = null;

    /**
     * Pengeluaran tak terduga yang tidak pernah ada di RAB.
     *
     * Kategorinya diawali "lainnya" karena itu yang benar hampir selalu:
     * ban bocor, parkir dadakan, denda, tip porter. Mengawalinya dengan
     * "transportasi" membuat separuh pengeluaran dadakan tercatat di
     * kategori yang kebetulan berdiri paling atas.
     *
     * @var array<string, string>
     */
    public array $luar = [
        'nama' => '', 'kategori' => 'lainnya', 'nominal' => '', 'pic' => '', 'catatan' => '',
        'bayar_jenis' => 'pelunasan', 'bayar_nominal' => '', 'bayar_tanggal' => '',
    ];

    /**
     * Apakah uangnya SUDAH keluar.
     *
     * Dimulai dari "sudah", bukan "belum": pengeluaran tak terduga hampir
     * selalu sudah dibayar saat dicatat — sering tunai, sering dari kantong
     * orang. Dimulai dari "belum", barisnya menggantung sebagai kurang bayar
     * pada uang yang sebenarnya lunas di tempat, dan yang mengetiknya adalah
     * satu-satunya orang yang masih tahu jawabannya pada detik itu.
     */
    public bool $luarSudahBayar = true;

    /** Kwitansi pengeluaran tak terduga — boleh beberapa lembar. @var mixed */
    public $luarBukti;

    public function mount(int $rab): void
    {
        $this->rabId = $rab;
    }

    /** Tagihan ditampilkan bertitik begitu kotaknya ditinggalkan. */
    public function updatedTagihan($nilai, $kunci): void
    {
        if ($kunci === null) {
            return;
        }

        $this->tagihan[$kunci] = $this->adaAngka($nilai)
            ? number_format($this->angkaDari((string) $nilai), 0, ',', '.')
            : '';
    }

    public function updatedBayarNominal(): void
    {
        $this->bayar['nominal'] = $this->keRupiah($this->angkaDari($this->bayar['nominal']));
    }

    public function updatedMasukNominal(): void
    {
        $this->masuk['nominal'] = $this->keRupiah($this->angkaDari($this->masuk['nominal']));
    }

    public function updatedLuarNominal(): void
    {
        $this->luar['nominal'] = $this->keRupiah($this->angkaDari($this->luar['nominal']));
    }

    public function updatedLuarBayarNominal(): void
    {
        $this->luar['bayar_nominal'] = $this->keRupiah($this->angkaDari($this->luar['bayar_nominal']));
    }

    /**
     * Apakah ketikan ini BERISI angka — bukan sekadar bukan-kosong.
     *
     * Pembeda antara "kosongkan rekapnya" dan "tagihannya nol". Nol adalah
     * tagihan yang sah: destinasi yang ternyata gratis. Memakai
     * `(int) $teks` untuk membedakannya mustahil — "Rp " dan "0" sama-sama
     * jadi 0.
     */
    private function adaAngka($teks): bool
    {
        return preg_match('/\d/', (string) $teks) === 1;
    }

    public function simpanTagihan(int $biayaId): void
    {
        $angka = $this->tagihan[$biayaId] ?? '';

        $this->kirim("/rab/{$this->rabId}/rekap/biaya/{$biayaId}", $this->muatanBaris($biayaId));
    }

    /**
     * Isi satu baris sebagai muatan kirim.
     *
     * @return array<string, mixed>
     */
    private function muatanBaris(int $biayaId): array
    {
        $angka = $this->tagihan[$biayaId] ?? '';

        return [
            // null mengembalikannya ke "belum direkap"; nol tetap nol.
            'tagihan' => $this->adaAngka($angka) ? $this->angkaDari((string) $angka) : null,
            'pic' => trim((string) ($this->pic[$biayaId] ?? '')) ?: null,
            'catatan' => trim((string) ($this->catatan[$biayaId] ?? '')) ?: null,
            'jatuh_tempo' => trim((string) ($this->tempo[$biayaId] ?? '')) ?: null,
        ];
    }

    /**
     * Apakah baris ini punya ketikan yang belum tersimpan.
     *
     * Dibandingkan dengan nilai TERAKHIR dari Orcha, bukan dengan kosong:
     * baris yang tagihannya memang sudah 7 juta sejak kemarin bukan baris
     * yang sedang diketik.
     */
    public function kotor(int $biayaId): bool
    {
        $asli = $this->asli[$biayaId] ?? null;

        if ($asli === null) {
            return false;
        }

        return (string) ($this->tagihan[$biayaId] ?? '') !== $asli['tagihan']
            || (string) ($this->pic[$biayaId] ?? '') !== $asli['pic']
            || (string) ($this->catatan[$biayaId] ?? '') !== $asli['catatan']
            || (string) ($this->tempo[$biayaId] ?? '') !== $asli['tempo'];
    }

    /** Berapa baris yang ketikannya belum tersimpan. */
    public function getJumlahKotorProperty(): int
    {
        return count(array_filter(array_keys($this->asli), fn ($id) => $this->kotor((int) $id)));
    }

    /**
     * Menyimpan SEMUA baris yang berubah sekali jalan.
     *
     * Mengisi dua puluh baris lalu menekan Simpan dua puluh kali bukan cuma
     * melelahkan: yang gagal di tengah meninggalkan separuh terisi tanpa ada
     * yang tahu separuh mana.
     */
    public function simpanSemua(): void
    {
        $muatan = [];

        foreach (array_keys($this->asli) as $id) {
            if (! $this->kotor((int) $id)) {
                continue;
            }

            $muatan[] = ['biaya_id' => (int) $id] + $this->muatanBaris((int) $id);
        }

        if ($muatan === []) {
            $this->dispatch('order-updated', message: 'Tidak ada yang berubah.');

            return;
        }

        $this->kirim("/rab/{$this->rabId}/rekap/biaya-massal", ['baris' => $muatan]);
    }

    /*
     |--------------------------------------------------------------------------
     | Dokumen tagihan vendor
     |--------------------------------------------------------------------------
     |
     | Invoice atau penawaran yang jadi DASAR angka tagihannya. Beda arti
     | dari bukti pembayaran: yang satu membuktikan uangnya keluar, yang satu
     | membuktikan kenapa segitu. Selama hanya ada yang pertama, angka
     | tagihan tidak punya apa pun di belakangnya selain ingatan orang yang
     | mengetiknya.
     |
     */

    public function bukaDokumen(int $biayaId): void
    {
        $this->bayarUntuk = null;
        $this->gantiUntuk = null;
        $this->ubahBayarUntuk = null;
        $this->dokumenBaru = null;
        $this->dokumenUntuk = $biayaId;
        $this->resetValidation();
    }

    public function tutupDokumen(): void
    {
        $this->dokumenUntuk = null;
        $this->dokumenBaru = null;
        $this->resetValidation();
    }

    public function simpanDokumen(): void
    {
        $this->dokumenBaru = $this->lembarDari($this->dokumenBaru);

        $this->validate([
            'dokumenBaru' => 'required|array|min:1|max:'.self::BATAS_BUKTI,
            'dokumenBaru.*' => self::ATURAN_BUKTI,
        ], [
            'dokumenBaru.required' => 'Pilih berkas dokumennya dulu.',
            'dokumenBaru.*.mimes' => 'Dokumennya harus gambar atau PDF.',
        ], ['dokumenBaru' => 'dokumen tagihan']);

        try {
            $balasan = $this->orcha()->kirim(
                "/rab/{$this->rabId}/rekap/biaya/{$this->dokumenUntuk}/dokumen",
                [],
                null,
                ['bukti_lain' => $this->dokumenBaru],
            );
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Dokumen ditambahkan.');
            $this->tutupDokumen();
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function lepasDokumen(int $biayaId, string $jalur): void
    {
        try {
            $balasan = $this->orcha()->hapus(
                "/rab/{$this->rabId}/rekap/biaya/{$biayaId}/dokumen",
                ['jalur' => $jalur],
            );
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Lembar dilepas.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function bukaBayar(int $biayaId): void
    {
        $this->bayarUntuk = $biayaId;
        $this->gantiUntuk = null;
        $this->ubahBayarUntuk = null;
        $this->bayar = ['jenis' => 'pelunasan', 'nominal' => '', 'tanggal' => '', 'catatan' => ''];
        $this->bukti = null;
        $this->resetValidation();
    }

    public function tutupBayar(): void
    {
        $this->bayarUntuk = null;
        $this->gantiUntuk = null;
        $this->ubahBayarUntuk = null;
        $this->bukti = null;
        $this->buktiBaru = null;
        $this->lampiranBaru = null;
        $this->resetValidation();
    }

    public function simpanBayar(): void
    {
        $this->bukti = $this->lembarDari($this->bukti);

        $this->validate([
            'bayar.jenis' => 'required|string',
            'bayar.nominal' => 'required|string',
            'bayar.tanggal' => 'nullable|date',
            'bayar.catatan' => 'nullable|string|max:300',
            // Opsional: pembayaran yang sudah terjadi tetap harus bisa
            // dicatat walau fotonya masih di ponsel orang lain.
            'bukti' => 'nullable|array|max:'.self::BATAS_BUKTI,
            'bukti.*' => self::ATURAN_BUKTI,
        ], [
            'bayar.nominal.required' => 'Isi nominalnya dulu.',
            'bukti.*.mimes' => 'Buktinya harus gambar atau PDF.',
            'bukti.max' => 'Satu pembayaran paling banyak '.self::BATAS_BUKTI.' lembar bukti.',
        ], [
            'bayar.nominal' => 'nominal', 'bukti' => 'bukti transfer',
        ]);

        $nominal = $this->angkaDari($this->bayar['nominal']);

        if ($nominal < 1) {
            $this->addError('bayar.nominal', 'Nominalnya belum terbaca sebagai angka.');

            return;
        }

        $terkirim = $this->kirimBerkas(
            "/rab/{$this->rabId}/rekap/biaya/{$this->bayarUntuk}/bayar",
            [
                'jenis' => $this->bayar['jenis'],
                'nominal' => $nominal,
                'tanggal' => $this->bayar['tanggal'] ?: null,
                'catatan' => trim((string) $this->bayar['catatan']) ?: null,
            ],
            $this->bukti,
        );

        if ($terkirim) {
            $this->tutupBayar();
        }
    }

    /**
     * Membuka panel perbaikan satu pembayaran, terisi nilainya yang sekarang.
     *
     * Terisi, bukan kosong: yang membuka panel ini hendak memperbaiki SATU
     * hal — biasanya satu digit — dan borang kosong memaksa mengetik ulang
     * tanggal serta catatan yang sebenarnya sudah benar.
     */
    public function bukaUbahBayar(int $bayarId): void
    {
        $this->bayarUntuk = null;
        $this->gantiUntuk = null;
        $this->ubahBayarUntuk = $bayarId;
        $this->resetValidation();

        $p = $this->cariBayar($bayarId);

        $this->bayar = [
            'jenis' => (string) ($p['jenis'] ?? 'pelunasan'),
            'nominal' => $this->keRupiah((int) ($p['nominal'] ?? 0)),
            'tanggal' => (string) ($p['tanggal'] ?? ''),
            'catatan' => (string) ($p['catatan'] ?? ''),
        ];
    }

    /**
     * Pembayaran yang sedang digambar, dicari dari muatan rekap.
     *
     * @return array<string, mixed>
     */
    private function cariBayar(int $bayarId): array
    {
        foreach ($this->muat("/rab/{$this->rabId}/rekap")['data']['baris'] ?? [] as $b) {
            foreach ($b['bayar'] ?? [] as $p) {
                if ((int) $p['id'] === $bayarId) {
                    return $p;
                }
            }
        }

        return [];
    }

    public function simpanUbahBayar(): void
    {
        $this->validate([
            'bayar.jenis' => 'required|string',
            'bayar.nominal' => 'required|string',
            'bayar.tanggal' => 'nullable|date',
            'bayar.catatan' => 'nullable|string|max:300',
        ], ['bayar.nominal.required' => 'Isi nominalnya dulu.'], ['bayar.nominal' => 'nominal']);

        $nominal = $this->angkaDari($this->bayar['nominal']);

        if ($nominal < 1) {
            $this->addError('bayar.nominal', 'Nominalnya belum terbaca sebagai angka.');

            return;
        }

        $terkirim = $this->kirimUbah("/rab/{$this->rabId}/rekap/bayar/{$this->ubahBayarUntuk}", [
            'jenis' => $this->bayar['jenis'],
            'nominal' => $nominal,
            'tanggal' => $this->bayar['tanggal'] ?: null,
            'catatan' => trim((string) $this->bayar['catatan']) ?: null,
        ]);

        if ($terkirim) {
            $this->tutupBayar();
        }
    }

    public function bukaGanti(int $bayarId): void
    {
        $this->gantiUntuk = $bayarId;
        $this->bayarUntuk = null;
        $this->ubahBayarUntuk = null;
        $this->buktiBaru = null;
        $this->lampiranBaru = null;
        $this->resetValidation();
    }

    public function simpanGantiBukti(): void
    {
        $this->validate(['buktiBaru' => 'required|'.self::ATURAN_BUKTI], [
            'buktiBaru.required' => 'Pilih berkas buktinya dulu.',
        ], ['buktiBaru' => 'bukti transfer']);

        if ($this->kirimBerkas("/rab/{$this->rabId}/rekap/bayar/{$this->gantiUntuk}/bukti", [], $this->buktiBaru)) {
            $this->tutupBayar();
        }
    }

    /**
     * Menambah lembar pada pembayaran yang sudah ada.
     *
     * Dipisahkan dari simpanGantiBukti() di layar maupun di Orcha, karena
     * dua tombol ini berarti hal yang berlawanan: mengganti = "yang tadi
     * salah" (yang lama diarsipkan, hilang dari layar), menambah = "ada
     * lembar lain untuk uang keluar yang sama" (semuanya tetap tampil).
     * Selama cuma ada tombol ganti, orang memakainya untuk menambah — dan
     * lembar pertamanya hilang.
     */
    public function tambahLampiran(): void
    {
        $this->lampiranBaru = $this->lembarDari($this->lampiranBaru);

        $this->validate([
            'lampiranBaru' => 'required|array|min:1|max:'.(self::BATAS_BUKTI - 1),
            'lampiranBaru.*' => self::ATURAN_BUKTI,
        ], [
            'lampiranBaru.required' => 'Pilih berkas lembarnya dulu.',
            'lampiranBaru.*.mimes' => 'Lembarnya harus gambar atau PDF.',
        ], ['lampiranBaru' => 'lembar bukti']);

        $lembar = $this->lampiranBaru;

        try {
            $balasan = $this->orcha()->kirim(
                "/rab/{$this->rabId}/rekap/bayar/{$this->gantiUntuk}/lampiran",
                [],
                null,
                ['bukti_lain' => $lembar],
            );
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Lembar ditambahkan.');
            $this->tutupBayar();
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Melepas satu lembar — berkasnya TIDAK dihapus dari cakram.
     *
     * Ditunjuk lewat JALUR, bukan nomor urut: nomor urut pada daftar yang
     * baru digambar bisa sudah bergeser kalau ada lembar lain yang dilepas
     * di sela-selanya, dan yang terlepas bukan yang ditunjuk.
     */
    public function lepasLampiran(int $bayarId, string $jalur): void
    {
        try {
            $balasan = $this->orcha()->hapus(
                "/rab/{$this->rabId}/rekap/bayar/{$bayarId}/lampiran",
                ['jalur' => $jalur],
            );
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Lembar dilepas.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function hapusBayar(int $bayarId): void
    {
        try {
            $balasan = $this->orcha()->hapus("/rab/{$this->rabId}/rekap/bayar/{$bayarId}");
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Pembayaran dihapus.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /*
     |--------------------------------------------------------------------------
     | Pengeluaran tak terduga di luar RAB
     |--------------------------------------------------------------------------
     |
     | Ban bocor, parkir dadakan, denda, tip porter. Sebelum jalur ini ada,
     | satu-satunya cara mencatatnya adalah menambahkannya ke RAB — yang
     | menaikkan modal RENCANA dan membuat penawaran yang sudah disetujui
     | pelanggan terbaca berbeda dari yang ditandatangani. Orang lalu memilih
     | tidak mencatatnya sama sekali, dan uangnya hilang dari laporan.
     |
     */

    public function bukaJendelaLuar(): void
    {
        $this->bayarUntuk = null;
        $this->gantiUntuk = null;
        $this->resetValidation();

        /*
         | Beralih dari "ubah" ke "tambah" WAJIB mengosongkan borangnya.
         | Kalau tidak, menekan tombol tambah sesudah membatalkan perbaikan
         | akan menyimpan salinan kedua dari baris yang tadi diperbaiki —
         | dan dua baris kembar itu terlihat seperti pengeluaran yang
         | benar-benar terjadi dua kali.
         */
        if ($this->luarUbahId !== null) {
            $this->luarUbahId = null;
            $this->kosongkanLuar();
        }

        $this->bukaLuar = true;
    }

    /**
     * Membuka jendela yang sama untuk MEMPERBAIKI satu baris di luar RAB.
     *
     * Ketikan yang sedang berjalan dipertahankan kalau barisnya itu-itu
     * juga: jendela yang tertutup karena latarnya tersenggol tidak boleh
     * membuang perbaikan yang baru setengah diketik.
     */
    public function bukaUbahLuar(int $biayaId): void
    {
        $this->bayarUntuk = null;
        $this->gantiUntuk = null;
        $this->resetValidation();

        if ($this->luarUbahId !== $biayaId) {
            $baris = $this->cariBaris($biayaId);

            $this->luar = [
                'nama' => (string) ($baris['nama'] ?? ''),
                'kategori' => (string) ($baris['kategori'] ?? 'lainnya'),
                'nominal' => $this->keRupiah((int) ($baris['tagihan'] ?? 0)),
                'pic' => (string) ($baris['pic'] ?? ''),
                'catatan' => (string) ($baris['catatan'] ?? ''),
                'bayar_jenis' => 'pelunasan', 'bayar_nominal' => '', 'bayar_tanggal' => '',
            ];
            $this->luarUbahId = $biayaId;
        }

        $this->bukaLuar = true;
    }

    /**
     * Baris biaya yang sedang digambar, dicari dari muatan rekap.
     *
     * @return array<string, mixed>
     */
    private function cariBaris(int $biayaId): array
    {
        foreach ($this->muat("/rab/{$this->rabId}/rekap")['data']['baris'] ?? [] as $b) {
            if ((int) $b['biaya_id'] === $biayaId) {
                return $b;
            }
        }

        return [];
    }

    /**
     * Menutup jendelanya TANPA mengosongkan ketikannya.
     *
     * Tertutup karena latar belakangnya tersenggol, kalimat "parkir dadakan
     * di Sapuangin, titip ke Pak Dul" tidak boleh hilang. Yang membersihkan
     * borangnya cuma penyimpanan yang berhasil.
     */
    public function tutupJendelaLuar(): void
    {
        $this->bukaLuar = false;
        $this->resetValidation();
    }

    public function simpanLuar(): void
    {
        $this->luarBukti = $this->lembarDari($this->luarBukti);

        $this->validate([
            'luar.nama' => 'required|string|max:150',
            'luar.kategori' => 'required|string',
            'luar.nominal' => 'required|string',
            'luar.pic' => 'nullable|string|max:120',
            'luar.catatan' => 'nullable|string|max:500',
            'luar.bayar_tanggal' => 'nullable|date',
            // Kwitansi boleh menyusul — yang belum berbukti DISEBUT di layar,
            // jadi ia tidak hilang diam-diam.
            'luarBukti' => 'nullable|array|max:'.self::BATAS_BUKTI,
            'luarBukti.*' => self::ATURAN_BUKTI,
        ], [
            'luar.nama.required' => 'Sebut dulu pengeluarannya apa.',
            'luar.nominal.required' => 'Isi nominalnya dulu.',
            'luarBukti.*.mimes' => 'Kwitansinya harus gambar atau PDF.',
            'luarBukti.max' => 'Paling banyak '.self::BATAS_BUKTI.' lembar kwitansi.',
        ], [
            'luar.nama' => 'nama pengeluaran', 'luar.nominal' => 'nominal',
            'luar.bayar_nominal' => 'nominal yang dibayar', 'luarBukti' => 'kwitansi',
        ]);

        $nominal = $this->angkaDari($this->luar['nominal']);

        /*
         | Nol ditolak di sini, bukan dibiarkan Orcha yang menolaknya.
         |
         | Berbeda dari tagihan baris RAB — yang boleh kosong, artinya "belum
         | diperiksa". Pengeluaran tak terduga tidak punya keadaan itu: ia
         | dicatat justru KARENA uangnya sudah keluar.
         */
        if ($nominal < 1) {
            $this->addError('luar.nominal', 'Nominalnya belum terbaca sebagai angka.');

            return;
        }

        $muatan = [
            'nama' => trim($this->luar['nama']),
            'kategori' => $this->luar['kategori'],
            'nominal' => $nominal,
            'pic' => trim((string) $this->luar['pic']) ?: null,
            'catatan' => trim((string) $this->luar['catatan']) ?: null,
        ];

        /*
         | Memperbaiki baris yang sudah ada TIDAK menyentuh pembayarannya.
         |
         | Pembayaran punya barisnya sendiri yang bisa diperbaiki di
         | tempatnya; menumpangkannya di sini membuat "nama pengeluarannya
         | salah ketik" diam-diam juga mencatat pembayaran kedua untuk uang
         | yang cuma keluar sekali.
         */
        if ($this->luarUbahId !== null) {
            if ($this->kirimUbah("/rab/{$this->rabId}/rekap/luar/{$this->luarUbahId}", $muatan)) {
                $this->luarUbahId = null;
                $this->tutupJendelaLuar();
                $this->kosongkanLuar();
            }

            return;
        }

        if ($this->luarSudahBayar) {
            /*
             | Pelunasan tidak punya kotak nominal sendiri: artinya SELURUH
             | pengeluarannya. Kotak kedua berisi angka yang sama dengan
             | kotak di atasnya cuma menambah satu tempat untuk salah ketik,
             | dan salah ketiknya tidak kelihatan — barisnya tetap terlihat
             | wajar, cuma kurang bayar seratus ribu entah dari mana.
             */
            $dibayar = $this->luar['bayar_jenis'] === 'pelunasan'
                ? $nominal
                : $this->angkaDari($this->luar['bayar_nominal']);

            if ($dibayar < 1) {
                $this->addError('luar.bayar_nominal', 'Isi berapa yang sudah dibayar.');

                return;
            }

            $muatan += [
                'bayar_jenis' => $this->luar['bayar_jenis'],
                'bayar_nominal' => $dibayar,
                'bayar_tanggal' => $this->luar['bayar_tanggal'] ?: null,
            ];
        }

        $terkirim = $this->kirimBerkas(
            "/rab/{$this->rabId}/rekap/luar",
            $muatan,
            $this->luarSudahBayar ? $this->luarBukti : null,
        );

        if ($terkirim) {
            $this->tutupJendelaLuar();
            $this->kosongkanLuar();
        }
    }

    /** Borang kosong lagi — hanya sesudah penyimpanan yang berhasil. */
    private function kosongkanLuar(): void
    {
        $this->luar = [
            'nama' => '', 'kategori' => 'lainnya', 'nominal' => '', 'pic' => '', 'catatan' => '',
            'bayar_jenis' => 'pelunasan', 'bayar_nominal' => '', 'bayar_tanggal' => '',
        ];
        $this->luarSudahBayar = true;
        $this->luarBukti = null;
    }

    public function hapusLuar(int $biayaId): void
    {
        try {
            $balasan = $this->orcha()->hapus("/rab/{$this->rabId}/rekap/luar/{$biayaId}");
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Pengeluaran dihapus.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /*
     |--------------------------------------------------------------------------
     | Pemasukan lain: fee, komisi, cashback
     |--------------------------------------------------------------------------
     |
     | Uang yang MASUK karena trip ini berjalan. Sebelum jalur ini ada,
     | satu-satunya cara mencatatnya adalah menurunkan tagihan vendor sebesar
     | fee-nya — dan untuk fee dari pihak yang tidak punya baris di RAB sama
     | sekali, cara itu pun tidak ada: uangnya hilang dari laporan.
     |
     */

    public function bukaJendelaMasuk(): void
    {
        $this->tutupPanel();

        if ($this->masukUbahId !== null) {
            $this->masukUbahId = null;
            $this->kosongkanMasuk();
        }

        $this->bukaMasuk = true;
    }

    public function bukaUbahMasuk(int $masukId): void
    {
        $this->tutupPanel();

        if ($this->masukUbahId !== $masukId) {
            $p = $this->cariPemasukan($masukId);

            $this->masuk = [
                'nama' => (string) ($p['nama'] ?? ''),
                'nominal' => $this->keRupiah((int) ($p['nominal'] ?? 0)),
                'tanggal' => (string) ($p['tanggal'] ?? ''),
                'catatan' => (string) ($p['catatan'] ?? ''),
            ];
            $this->masukBukti = null;
            $this->masukUbahId = $masukId;
        }

        $this->bukaMasuk = true;
    }

    /**
     * Menutup jendelanya TANPA mengosongkan ketikannya — sama seperti
     * jendela pengeluaran di luar RAB.
     */
    public function tutupJendelaMasuk(): void
    {
        $this->bukaMasuk = false;
        $this->resetValidation();
    }

    public function simpanMasuk(): void
    {
        $this->masukBukti = $this->lembarDari($this->masukBukti);

        $this->validate([
            'masuk.nama' => 'required|string|max:150',
            'masuk.nominal' => 'required|string',
            'masuk.tanggal' => 'nullable|date',
            'masuk.catatan' => 'nullable|string|max:500',
            'masukBukti' => 'nullable|array|max:'.self::BATAS_BUKTI,
            'masukBukti.*' => self::ATURAN_BUKTI,
        ], [
            'masuk.nama.required' => 'Sebut dulu pemasukannya apa.',
            'masuk.nominal.required' => 'Isi nominalnya dulu.',
            'masukBukti.*.mimes' => 'Bukti terimanya harus gambar atau PDF.',
            'masukBukti.max' => 'Paling banyak '.self::BATAS_BUKTI.' lembar bukti.',
        ], [
            'masuk.nama' => 'nama pemasukan', 'masuk.nominal' => 'nominal',
            'masukBukti' => 'bukti terima',
        ]);

        $nominal = $this->angkaDari($this->masuk['nominal']);

        if ($nominal < 1) {
            $this->addError('masuk.nominal', 'Nominalnya belum terbaca sebagai angka.');

            return;
        }

        $muatan = [
            'nama' => trim($this->masuk['nama']),
            'nominal' => $nominal,
            'tanggal' => $this->masuk['tanggal'] ?: null,
            'catatan' => trim((string) $this->masuk['catatan']) ?: null,
        ];

        $jalur = $this->masukUbahId === null
            ? "/rab/{$this->rabId}/rekap/pemasukan"
            : "/rab/{$this->rabId}/rekap/pemasukan/{$this->masukUbahId}";

        /*
         | Mengubah pun lewat kirimBerkas(), bukan kirimUbah(): berkas yang
         | ikut terkirim DITAMBAHKAN sebagai lembar baru. Orcha menerimanya
         | lewat PATCH ber-multipart, dan _method dipakai karena badan
         | multipart tidak bisa dibawa permintaan PATCH biasa.
         */
        $terkirim = $this->kirimBerkas(
            $jalur,
            $this->masukUbahId === null ? $muatan : $muatan + ['_method' => 'PATCH'],
            $this->masukBukti,
        );

        if ($terkirim) {
            $this->masukUbahId = null;
            $this->tutupJendelaMasuk();
            $this->kosongkanMasuk();
        }
    }

    private function kosongkanMasuk(): void
    {
        $this->masuk = ['nama' => '', 'nominal' => '', 'tanggal' => '', 'catatan' => ''];
        $this->masukBukti = null;
    }

    public function hapusMasuk(int $masukId): void
    {
        try {
            $balasan = $this->orcha()->hapus("/rab/{$this->rabId}/rekap/pemasukan/{$masukId}");
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Pemasukan dihapus.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function lepasLembarMasuk(int $masukId, string $jalur): void
    {
        try {
            $balasan = $this->orcha()->hapus(
                "/rab/{$this->rabId}/rekap/pemasukan/{$masukId}/lembar",
                ['jalur' => $jalur],
            );
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Lembar dilepas.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Pemasukan yang sedang digambar, dicari dari muatan rekap.
     *
     * @return array<string, mixed>
     */
    private function cariPemasukan(int $masukId): array
    {
        foreach ($this->muat("/rab/{$this->rabId}/rekap")['data']['pemasukan'] ?? [] as $p) {
            if ((int) $p['id'] === $masukId) {
                return $p;
            }
        }

        return [];
    }

    /** Menutup panel di dalam tabel sebelum jendela mana pun dibuka. */
    private function tutupPanel(): void
    {
        $this->bayarUntuk = null;
        $this->gantiUntuk = null;
        $this->ubahBayarUntuk = null;
        $this->resetValidation();
    }

    /*
     |--------------------------------------------------------------------------
     | Satu transfer untuk beberapa tagihan
     |--------------------------------------------------------------------------
     |
     | Membayar hotel dan bus dalam satu transfer adalah kejadian biasa.
     | Tanpa jalur ini ia dicatat sebagai dua pembayaran dengan bukti yang
     | sama diunggah dua kali — dan yang terjadi: buktinya cuma ditempel di
     | salah satu.
     |
     */

    public function bukaBorong(): void
    {
        $this->tutupPanel();
        $this->borong = [];
        $this->borongBukti = null;
        $this->borongBayar = ['jenis' => 'pelunasan', 'tanggal' => '', 'catatan' => ''];
        $this->borongBuka = true;
    }

    public function tutupBorong(): void
    {
        $this->borongBuka = false;
        $this->resetValidation();
    }

    /** Mengisikan sisa kurang bayar ke seluruh baris yang masih menggantung. */
    public function isiSisaBorong(): void
    {
        foreach ($this->muat("/rab/{$this->rabId}/rekap")['data']['baris'] ?? [] as $b) {
            if (($b['kurang_bayar'] ?? 0) > 0) {
                $this->borong[$b['biaya_id']] = $this->keRupiah((int) $b['kurang_bayar']);
            }
        }
    }

    public function simpanBorong(): void
    {
        $this->borongBukti = $this->lembarDari($this->borongBukti);

        $this->validate([
            'borongBayar.jenis' => 'required|string',
            'borongBayar.tanggal' => 'nullable|date',
            'borongBayar.catatan' => 'nullable|string|max:300',
            'borongBukti' => 'nullable|array|max:'.self::BATAS_BUKTI,
            'borongBukti.*' => self::ATURAN_BUKTI,
        ], ['borongBukti.*.mimes' => 'Buktinya harus gambar atau PDF.'], [
            'borongBukti' => 'bukti transfer',
        ]);

        $baris = [];

        foreach ($this->borong as $id => $nilai) {
            $nominal = $this->adaAngka($nilai) ? $this->angkaDari((string) $nilai) : 0;

            if ($nominal > 0) {
                $baris[] = ['biaya_id' => (int) $id, 'nominal' => $nominal];
            }
        }

        if ($baris === []) {
            $this->addError('borong', 'Isi dulu nominal pada baris yang mau dibayar.');

            return;
        }

        $terkirim = $this->kirimBerkas("/rab/{$this->rabId}/rekap/bayar-massal", [
            'jenis' => $this->borongBayar['jenis'],
            'tanggal' => $this->borongBayar['tanggal'] ?: null,
            'catatan' => trim((string) $this->borongBayar['catatan']) ?: null,
            'baris' => $baris,
        ], $this->borongBukti);

        if ($terkirim) {
            $this->tutupBorong();
            $this->borong = [];
            $this->borongBukti = null;
        }
    }

    /*
     |--------------------------------------------------------------------------
     | Tutup buku rekap
     |--------------------------------------------------------------------------
     |
     | Sesudah trip selesai, angka rekapnya tetap bisa diubah siapa saja
     | kapan saja — berbulan sesudah laporannya dibacakan. Jejak auditnya
     | ada, penguncinya tidak.
     |
     */

    public function kunciRekap(): void
    {
        $this->tutupPanel();
        $this->kirim("/rab/{$this->rabId}/rekap/kunci", []);
    }

    /**
     * Membuka kunci DIIZINKAN, dan itu disengaja.
     *
     * Larangan yang tidak bisa ditembus pada akhirnya ditembus lewat basis
     * data, dan di sana tidak ada jejak sama sekali. Yang dijaga bukan
     * kemustahilannya melainkan jejaknya — dan kotak konfirmasinya
     * mengatakan itu terus terang.
     */
    public function bukaKunciRekap(): void
    {
        try {
            $balasan = $this->orcha()->hapus("/rab/{$this->rabId}/rekap/kunci");
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Kunci dibuka.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Menandai trip selesai supaya rekapnya bisa dimulai.
     *
     * Dari layar ini, bukan hanya dari layar RAB: yang membuka rekap dan
     * yang menemukan bahwa statusnya belum selesai adalah orang yang sama,
     * pada detik yang sama.
     */
    public function tandaiSelesai(): void
    {
        $this->kirimPerubahan("/rab/{$this->rabId}", ['status' => 'selesai'],
            'Trip ditandai selesai. Rekap pengeluarannya sudah bisa diisi.');
    }

    /** Satu jalur kirim untuk perubahan tanpa berkas. */
    private function kirim(string $jalur, array $data): bool
    {
        try {
            $balasan = $this->orcha()->kirim($jalur, $data);
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Tersimpan.');

            return true;
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return false;
        }
    }

    /** Satu jalur ubah (PUT) untuk perbaikan tanpa berkas. */
    private function kirimUbah(string $jalur, array $data): bool
    {
        try {
            $balasan = $this->orcha()->ubah($jalur, $data);
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Tersimpan.');

            return true;
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return false;
        }
    }

    /**
     * Menyeragamkan isi kotak berkas jadi larik.
     *
     * Kotak ber-`multiple` memberi larik, kotak biasa memberi satu berkas,
     * dan kotak yang belum disentuh memberi null. Tiga bentuk itu masuk ke
     * satu aturan validasi `array`, jadi bentuknya diratakan di depan —
     * bukan dicabangkan di tiap tempat yang membacanya.
     *
     * @return list<mixed>
     */
    private function lembarDari($nilai): array
    {
        return array_values(array_filter(
            is_array($nilai) ? $nilai : [$nilai],
            fn ($b) => $b !== null,
        ));
    }

    /**
     * Kirim dengan berkas, dengan nama medan 'bukti'.
     *
     * Bukan 'gambar' seperti layar lain: Orcha memvalidasi medan bernama
     * `bukti`, dan berkas yang sampai dengan nama lain membuat validasinya
     * berkata "bukti harus berupa gambar" untuk berkas yang sebenarnya ada.
     *
     * Lembar PERTAMA dikirim sebagai `bukti`, sisanya sebagai `bukti_lain[]`
     * — persis seperti yang divalidasi Orcha. Urutannya dijaga: lembar yang
     * dipilih admin pertama tetap jadi lembar utama di sana.
     */
    private function kirimBerkas(string $jalur, array $data, $berkas): bool
    {
        $lembar = $this->lembarDari($berkas);
        $utama = array_shift($lembar);

        try {
            $balasan = $this->orcha()->kirim(
                $jalur,
                $data,
                $utama,
                $lembar === [] ? [] : ['bukti_lain' => $lembar],
                'bukti',
            );
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Tersimpan.');

            return true;
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return false;
        }
    }

    /**
     * Baris yang lolos saringan dan pencarian.
     *
     * @param  array<int, array<string, mixed>>  $baris
     * @return array<int, array<string, mixed>>
     */
    private function saringBaris(array $baris): array
    {
        $cari = trim(mb_strtolower($this->cari));

        return array_values(array_filter($baris, function ($b) use ($cari) {
            $cocokSaring = match ($this->saring) {
                'belum-direkap' => ! $b['sudah_direkap'],
                // Yang belum direkap belum bisa disebut kurang bayar:
                // tagihannya belum diketahui, jadi "kurang" apa pun yang
                // ditampilkan cuma selisih terhadap angka yang belum ada.
                'belum-lunas' => $b['sudah_direkap'] && ! $b['lunas'],
                'tanpa-bukti' => ($b['tanpa_bukti'] ?? 0) > 0,
                'luar-rab' => ! empty($b['di_luar_rab']),
                default => true,
            };

            if (! $cocokSaring) {
                return false;
            }

            if ($cari === '') {
                return true;
            }

            return str_contains(mb_strtolower($b['nama']), $cari)
                || str_contains(mb_strtolower((string) ($b['vendor'] ?? '')), $cari)
                || str_contains(mb_strtolower((string) ($b['pic'] ?? '')), $cari);
        }));
    }

    /** Menyalakan satu saringan dari kartu peringatan di atas tabel. */
    public function pakaiSaringan(string $saring): void
    {
        $this->saring = $saring;
        $this->cari = '';
    }

    public function render()
    {
        $data = $this->muat("/rab/{$this->rabId}/rekap")['data'] ?? [];
        $baris = $data['baris'] ?? [];

        /*
         | Kotak diisi dari Orcha HANYA kalau isinya belum disentuh.
         |
         | Versi sebelumnya mengisi sekali lalu memasang penanda, dan tiap
         | tindakan yang berhasil melepas penanda itu — jadi menyimpan baris
         | pertama menyapu ketikan sembilan baris lain tanpa satu pun pesan.
         | Yang membedakan "belum disentuh" dari "sudah diketik" cuma bisa
         | nilai terakhir dari Orcha, dan itu yang disimpan di $asli.
         */
        foreach ($baris as $b) {
            $id = $b['biaya_id'];

            $dariOrcha = [
                'tagihan' => $b['tagihan'] === null
                    ? '' : number_format((int) $b['tagihan'], 0, ',', '.'),
                'pic' => (string) ($b['pic'] ?? ''),
                'catatan' => (string) ($b['catatan'] ?? ''),
                'tempo' => (string) ($b['jatuh_tempo'] ?? ''),
            ];

            foreach ($dariOrcha as $medan => $nilai) {
                $sebelumnya = $this->asli[$id][$medan] ?? null;

                if ($sebelumnya === null || (string) ($this->{$medan}[$id] ?? '') === $sebelumnya) {
                    $this->{$medan}[$id] = $nilai;
                }
            }

            $this->asli[$id] = $dariOrcha;
        }

        return view('livewire.pages.admin.orcha.rab.rekap', [
            // Muatan Orcha lama belum punya kuncinya; layar tidak boleh
            // menganggap rekap terkunci hanya karena kuncinya tidak ada.
            'terkunci' => (bool) ($data['terkunci'] ?? false),
            'rekap' => $data,
            /*
             | Yang digambar adalah baris TERSARING; yang diisi ulang di
             | atas tetap SELURUHNYA. Menyaring lebih dulu akan membuat
             | ketikan pada baris yang sedang tersembunyi lenyap dari
             | $asli — dan "Simpan semua" diam-diam melewatkannya.
             */
            'baris' => $this->saringBaris($baris),
            'barisSemua' => $baris,
            'rab' => $data['rab'] ?? null,
            'jenisBayar' => $data['jenis_bayar'] ?? [],
            'kategori' => $data['kategori'] ?? [],
        ])->layout('livewire.layout.templateindex');
    }
}
