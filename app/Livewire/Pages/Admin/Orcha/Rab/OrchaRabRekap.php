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
    use IsianRupiah;
    use MemanggilOrcha;
    use WithFileUploads;

    public int $rabId;

    /** Tagihan per baris biaya, sebagai teks rupiah. @var array<int, string> */
    public array $tagihan = [];

    /** PIC per baris biaya. @var array<int, string> */
    public array $pic = [];

    public bool $terisi = false;

    /** Baris biaya yang panel "tambah pembayaran"-nya sedang terbuka. */
    public ?int $bayarUntuk = null;

    public array $bayar = ['jenis' => 'pelunasan', 'nominal' => '', 'tanggal' => '', 'catatan' => ''];

    public $bukti;

    /** Pembayaran yang buktinya sedang diganti. */
    public ?int $gantiUntuk = null;

    public $buktiBaru;

    /** Jendela "pengeluaran di luar RAB" sedang terbuka. */
    public bool $bukaLuar = false;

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

    /** Kwitansi pengeluaran tak terduga. */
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

        $this->kirim("/rab/{$this->rabId}/rekap/biaya/{$biayaId}", [
            // null mengembalikannya ke "belum direkap"; nol tetap nol.
            'tagihan' => $this->adaAngka($angka) ? $this->angkaDari((string) $angka) : null,
            'pic' => trim((string) ($this->pic[$biayaId] ?? '')) ?: null,
        ]);
    }

    public function bukaBayar(int $biayaId): void
    {
        $this->bayarUntuk = $biayaId;
        $this->gantiUntuk = null;
        $this->bayar = ['jenis' => 'pelunasan', 'nominal' => '', 'tanggal' => '', 'catatan' => ''];
        $this->bukti = null;
        $this->resetValidation();
    }

    public function tutupBayar(): void
    {
        $this->bayarUntuk = null;
        $this->gantiUntuk = null;
        $this->bukti = null;
        $this->buktiBaru = null;
        $this->resetValidation();
    }

    public function simpanBayar(): void
    {
        $this->validate([
            'bayar.jenis' => 'required|string',
            'bayar.nominal' => 'required|string',
            'bayar.tanggal' => 'nullable|date',
            'bayar.catatan' => 'nullable|string|max:300',
            // Opsional: pembayaran yang sudah terjadi tetap harus bisa
            // dicatat walau fotonya masih di ponsel orang lain.
            'bukti' => 'nullable|image|max:4096',
        ], [
            'bayar.nominal.required' => 'Isi nominalnya dulu.',
            'bukti.image' => 'Buktinya harus berupa gambar.',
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

    public function bukaGanti(int $bayarId): void
    {
        $this->gantiUntuk = $bayarId;
        $this->bayarUntuk = null;
        $this->buktiBaru = null;
        $this->resetValidation();
    }

    public function simpanGantiBukti(): void
    {
        $this->validate(['buktiBaru' => 'required|image|max:4096'], [
            'buktiBaru.required' => 'Pilih berkas buktinya dulu.',
        ], ['buktiBaru' => 'bukti transfer']);

        if ($this->kirimBerkas("/rab/{$this->rabId}/rekap/bayar/{$this->gantiUntuk}/bukti", [], $this->buktiBaru)) {
            $this->tutupBayar();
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
        $this->bukaLuar = true;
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
        $this->validate([
            'luar.nama' => 'required|string|max:150',
            'luar.kategori' => 'required|string',
            'luar.nominal' => 'required|string',
            'luar.pic' => 'nullable|string|max:120',
            'luar.catatan' => 'nullable|string|max:500',
            'luar.bayar_tanggal' => 'nullable|date',
            // Kwitansi boleh menyusul — yang belum berbukti DISEBUT di layar,
            // jadi ia tidak hilang diam-diam.
            'luarBukti' => 'nullable|image|max:4096',
        ], [
            'luar.nama.required' => 'Sebut dulu pengeluarannya apa.',
            'luar.nominal.required' => 'Isi nominalnya dulu.',
            'luarBukti.image' => 'Kwitansinya harus berupa gambar.',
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
            $this->terisi = false;
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Pengeluaran dihapus.');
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
            $this->terisi = false;
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Tersimpan.');

            return true;
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return false;
        }
    }

    /**
     * Kirim dengan berkas, dengan nama medan 'bukti'.
     *
     * Bukan 'gambar' seperti layar lain: Orcha memvalidasi medan bernama
     * `bukti`, dan berkas yang sampai dengan nama lain membuat validasinya
     * berkata "bukti harus berupa gambar" untuk berkas yang sebenarnya ada.
     */
    private function kirimBerkas(string $jalur, array $data, $berkas): bool
    {
        try {
            $balasan = $this->orcha()->kirim($jalur, $data, $berkas, [], 'bukti');
            $this->terisi = false;
            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Tersimpan.');

            return true;
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return false;
        }
    }

    public function render()
    {
        $data = $this->muat("/rab/{$this->rabId}/rekap")['data'] ?? [];
        $baris = $data['baris'] ?? [];

        /*
         | Kotak diisi SEKALI, bukan tiap render.
         |
         | Tiap render menimpanya berarti angka yang baru diketik hilang pada
         | render berikutnya — dan render berikutnya datang dari mengetik di
         | kotak lain. Borang yang menghapus isinya sendiri sambil diisi.
         */
        if (! $this->terisi) {
            foreach ($baris as $b) {
                $this->tagihan[$b['biaya_id']] = $b['tagihan'] === null
                    ? '' : number_format((int) $b['tagihan'], 0, ',', '.');
                $this->pic[$b['biaya_id']] = (string) ($b['pic'] ?? '');
            }
            $this->terisi = true;
        }

        return view('livewire.pages.admin.orcha.rab.rekap', [
            'rekap' => $data,
            'baris' => $baris,
            'rab' => $data['rab'] ?? null,
            'jenisBayar' => $data['jenis_bayar'] ?? [],
            'kategori' => $data['kategori'] ?? [],
        ])->layout('livewire.layout.templateindex');
    }
}
