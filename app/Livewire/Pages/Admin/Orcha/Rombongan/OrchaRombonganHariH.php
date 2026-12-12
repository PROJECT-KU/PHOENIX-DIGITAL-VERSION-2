<?php

namespace App\Livewire\Pages\Admin\Orcha\Rombongan;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Satu rombongan di HARI H: siapa saja, dan siapa yang sudah naik.
 *
 * Seluruh layar Orcha lain menyusun data menurut PESANAN — satu baris satu
 * pemesanan. Yang tidak terjawab di mana pun adalah pertanyaan tour leader di
 * parkiran: "rombongan 4–6 Desember itu siapa saja, dari belasan pemesanan,
 * dan siapa yang sudah naik".
 *
 * Pembagian kursi dan kamar sudah punya layarnya sendiri, tetapi keduanya
 * menjawab PENEMPATAN, bukan kehadiran. Absensinya sampai hari ini di kertas,
 * dan akibatnya bukan soal kerapian: peserta yang tertinggal baru diketahui
 * setelah bus jalan.
 *
 * DIRANCANG UNTUK PONSEL SATU TANGAN, bukan untuk meja. Yang memakainya
 * berdiri, bergerak, memegang berkas di tangan lain, dan jaringannya buruk.
 * Karena itu satu centang satu panggilan: satu kali gagal kirim tidak boleh
 * membatalkan sepuluh centang yang sudah dikerjakan — dan ia tidak akan tahu
 * yang mana.
 */
class OrchaRombonganHariH extends Component
{
    use MemanggilOrcha;

    public int $keberangkatanId = 0;

    /** @var array<string, mixed> */
    public array $data = [];

    /*
     | Saringan bus ikut ke alamat, supaya tautannya bisa dikirim ke tour
     | leader masing-masing bus lewat WhatsApp. Satu orang mengurus satu bus;
     | daftar 88 nama di layar ponsel membuatnya menggulir mencari orang yang
     | sudah ia lihat di depannya.
     */
    #[Url(as: 'bus', except: '')]
    public string $filterBus = '';

    /** Hanya yang belum naik — pertanyaan terakhir sebelum bus jalan. */
    #[Url(as: 'belum', except: false)]
    public bool $hanyaBelum = false;

    public function mount(int $keberangkatan): void
    {
        $this->keberangkatanId = $keberangkatan;
    }

    /**
     * Mencentang atau mencabut kehadiran satu orang.
     *
     * Yang MEMUTUSKAN tetap Orcha: ia yang memeriksa kuncinya menunjuk peserta
     * yang benar-benar ada di rombongan ini, dan ia yang menjaga satu orang
     * tidak tercatat hadir dua kali.
     */
    public function tandai(string $kunci, bool $hadir): void
    {
        try {
            $hasil = $this->orcha()->kirim("/keberangkatan/{$this->keberangkatanId}/absensi", [
                'kunci' => $kunci,
                'hadir' => $hadir,
            ]);

            /*
             | Toast, bukan SweetAlert, dan tanpa konfirmasi.
             |
             | Mencentang kehadiran bukan tindakan merusak: salah centang
             | dibetulkan dengan satu ketuk lagi di baris yang sama. Dialog di
             | sini berarti dua ketuk per orang untuk 44 orang, sambil bus
             | menunggu — dan yang terjadi berikutnya bukan admin lebih
             | hati-hati, melainkan absensinya tidak dipakai sama sekali.
             */
            $this->dispatch('toast-sukses', message: $hasil['pesan'] ?? 'Kehadiran disimpan.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function bersihkanSaringan(): void
    {
        $this->cari = '';
        $this->filterBus = '';
        $this->hanyaBelum = false;
    }

    public function adaSaringan(): bool
    {
        return $this->cari !== '' || $this->filterBus !== '' || $this->hanyaBelum;
    }

    public function render()
    {
        $hasil = $this->muat("/keberangkatan/{$this->keberangkatanId}/rombongan");
        $this->data = $hasil['data'] ?? [];

        $peserta = collect($this->data['peserta'] ?? []);

        /*
         | Pilihan busnya dirakit dari peserta SEBELUM disaring.
         |
         | Sesudah disaring, memilih "Bus 2" menghapus Bus 1 dan Bus 3 dari
         | pemilihnya — dan yang sudah masuk ke satu bus tidak punya jalan
         | kembali selain memuat ulang halaman.
         */
        $pilihanBus = $peserta
            ->pluck('bus')
            ->filter(fn ($bus) => filled($bus))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $tersaring = $peserta
            ->when($this->filterBus !== '', fn ($daftar) => $daftar->where('bus', $this->filterBus))
            ->when($this->hanyaBelum, fn ($daftar) => $daftar->where('hadir', false))
            ->when($this->cari !== '', function ($daftar) {
                $kata = mb_strtolower($this->cari);

                return $daftar->filter(fn ($satu) => str_contains(mb_strtolower((string) $satu['nama']), $kata)
                    || str_contains(mb_strtolower((string) $satu['kode']), $kata)
                    || str_contains(mb_strtolower((string) $satu['pemesan']), $kata));
            })
            ->values()
            ->all();

        return view('livewire.pages.admin.orcha.rombongan.hari-h', [
            'keberangkatan' => $this->data['keberangkatan'] ?? [],
            'ringkasan' => $this->data['ringkasan'] ?? [],
            'pesanan' => $this->data['pesanan'] ?? [],
            'peserta' => $tersaring,
            'pilihanBus' => $pilihanBus,
            // Jumlah SETELAH disaring ikut dikirim: "12 dari 44" pada daftar
            // yang sedang disaring per bus terbaca sebagai seluruh rombongan.
            'jumlahTersaring' => count($tersaring),
        ])->layout('livewire.layout.templateindex');
    }
}
