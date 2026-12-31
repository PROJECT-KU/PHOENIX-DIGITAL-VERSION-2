<?php

namespace App\Livewire\Pages\Admin\Orcha\FindYourJourney;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Peserta kuis "Find Your Journey" di website Orcha.
 *
 * Datanya dikumpulkan dari halaman kuis — biasanya dipakai bergantian di
 * booth pameran — dan disimpan di basis data Orcha. Layar ini hanya
 * MEMBACA: tidak ada tombol ubah maupun hapus, karena tidak ada keadaan yang
 * perlu diurus admin di sini. Yang dibutuhkan setelah pameran cuma dua hal:
 * melihat siapa saja yang mengisi, dan membawa daftarnya keluar.
 */
class OrchaFyjList extends Component
{
    use MemanggilOrcha;

    /**
     * Saringan rencana trip, terpisah dari $filterStatus yang sudah dipakai
     * saringan gathering.
     */
    #[\Livewire\Attributes\Url(as: 'rencana', except: '')]
    public string $filterRencana = '';

    public function updatedFilterRencana(): void
    {
        $this->halaman = 1;
    }

    /**
     * Saringan rencana ikut dibersihkan.
     *
     * Versi trait hanya mengosongkan $cari dan $filterStatus — ia memang tidak
     * tahu halaman ini punya saringan ketiga. Tanpa penimpaan ini, "bersihkan
     * saringan" menyisakan rencana trip tetap aktif: daftarnya tetap terpotong
     * padahal tombolnya sudah ditekan, dan tidak ada apa pun di layar yang
     * memberi tahu mengapa.
     */
    public function bersihkanSaringan(): void
    {
        $this->cari = '';
        $this->filterStatus = '';
        $this->filterRencana = '';
        $this->halaman = 1;
    }

    /** Tombol bersihkan harus muncul juga saat HANYA rencana yang tersaring. */
    public function adaSaringan(): bool
    {
        return $this->cari !== '' || $this->filterStatus !== '' || $this->filterRencana !== '';
    }

    /**
     * Tab berbentuk kartu angka — sama seperti Pendaftaran Trip dan seluruh
     * daftar Orcha lainnya.
     *
     * Dulu ketiga angka ini kartu ringkasan yang TIDAK bisa ditekan. Angkanya
     * benar, dan justru itu masalahnya: layar memberitahu ada 27 prospek
     * gathering, lalu membiarkan orangnya mencari sendiri cara melihat ke-27
     * itu — turun ke bilah saringan, membuka pemilih "Gathering kantor", dan
     * menebak bahwa jawaban yang dimaksud "Ya, sedang direncanakan". Setiap
     * daftar Orcha yang lain menjawabnya dengan satu tekanan.
     *
     * Dihitung DARI saringan yang sedang aktif, bukan disimpan sendiri:
     * disimpan terpisah, memilih "Mungkin" di pemilih akan meninggalkan tab
     * "Prospek gathering" tetap menyala atas daftar yang bukan isinya.
     */
    public function tabAktif(): string
    {
        if ($this->filterStatus === '' && $this->filterRencana === '') {
            return 'semua';
        }

        if ($this->filterStatus === 'Ya, sedang direncanakan' && $this->filterRencana === '') {
            return 'gathering';
        }

        if ($this->filterRencana === '< 3 bulan' && $this->filterStatus === '') {
            return 'dekat';
        }

        // Saringan lain sedang dipakai: TIDAK ada tab yang menyala. Menyalakan
        // "Semua" di sini akan menyebut daftar yang terpotong sebagai daftar
        // yang utuh.
        return '';
    }

    public function setTab(string $kunci): void
    {
        [$this->filterStatus, $this->filterRencana] = match ($kunci) {
            'gathering' => ['Ya, sedang direncanakan', ''],
            'dekat' => ['', '< 3 bulan'],
            default => ['', ''],
        };

        $this->halaman = 1;
    }

    /**
     * Unduh SELURUH peserta sebagai CSV — bukan hanya halaman yang tampil.
     *
     * Inilah alasan utama data ini dikumpulkan: sesudah pameran, daftarnya
     * dibawa ke WhatsApp blast atau ke tim penjualan. Mengunduh "halaman yang
     * sedang dilihat" akan menghasilkan sepuluh baris dan diam-diam
     * meninggalkan sisanya.
     */
    public function unduhCsv(): ?StreamedResponse
    {
        $baris = $this->semuaPeserta();

        if ($baris === null) {
            return null;
        }

        $kolom = [
            'Waktu isi' => fn ($r) => $this->waktu($r['diisi_pada'] ?? $r['dibuat_pada'] ?? null),
            'Nama' => fn ($r) => $r['nama'] ?? '',
            'WhatsApp' => fn ($r) => $r['wa'] ?? '',
            'Email' => fn ($r) => $r['email'] ?? '',
            'Instansi' => fn ($r) => $r['instansi'] ?? '',
            'Jabatan' => fn ($r) => $r['jabatan'] ?? '',
            'Tipe pelancong' => fn ($r) => $r['tipe'] ?? '',
            /*
             | Dua kolom ini lahir belakangan: halaman Find Your Journey
             | kini menyusun rute dari jawaban kuis, lalu menanyakan satu
             | tempat di wilayah terakhir. Keduanya SENGAJA bisa kosong -
             | peserta lama mengisi sebelum pertanyaan itu ada, dan peserta
             | baru boleh melewatkannya. Kosong ditulis apa adanya, bukan
             | diisi tanda hubung: berkas ini dibaca mesin (WhatsApp blast,
             | tim penjualan), dan '-' akan ikut terkirim sebagai teks.
             */
            'Wilayah tujuan' => fn ($r) => $r['wilayah'] ?? '',
            'Tempat pilihan' => fn ($r) => $r['tempat'] ?? '',
            /*
             | Dua alternatif ikut, karena itulah yang dicari staf saat
             | tawaran pertama ditolak - dan keduanya sudah disaring ke
             | katalog Orcha oleh halaman kuisnya, jadi langsung bisa
             | ditawarkan. Rutenya ikut juga, tapi dipisah kolomnya dan
             | dinamai apa adanya: isinya singgahan di peta, BOLEH memuat
             | wilayah yang tidak dilayani Orcha, jadi ia bahan pembuka
             | obrolan - bukan daftar yang boleh dikirim sebagai penawaran.
             */
            'Alternatif tujuan' => fn ($r) => implode('; ', $r['alternatif'] ?? []),
            'Rute di peta' => fn ($r) => implode(' > ', $r['rute'] ?? []),
            'Minat' => fn ($r) => $r['minat_teks'] ?? '',
            'Rencana trip' => fn ($r) => $r['rencana'] ?? '',
            'Gathering kantor' => fn ($r) => $r['gathering'] ?? '',
            'Voucher' => fn ($r) => $r['voucher'] ?? '',
        ];

        $nama = 'peserta-find-your-journey-'.now()->format('Ymd-Hi').'.csv';

        return response()->streamDownload(function () use ($baris, $kolom) {
            $keluar = fopen('php://output', 'w');

            /*
             | BOM UTF-8 di depan. Tanpa ini Excel di Windows membaca berkas
             | sebagai Latin-1: nama ber-aksen dan tanda baca Indonesia
             | berubah jadi karakter aneh, dan staf mengira datanya rusak.
             */
            fwrite($keluar, "\xEF\xBB\xBF");

            fputcsv($keluar, array_keys($kolom));

            foreach ($baris as $r) {
                fputcsv($keluar, array_map(fn ($ambil) => $ambil($r), $kolom));
            }

            fclose($keluar);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Seluruh peserta, menembus paginasi API.
     *
     * Dibatasi 50 halaman supaya kesalahan di sisi Orcha — meta yang tidak
     * pernah menyatakan halaman terakhir, misalnya — tidak berubah jadi
     * perulangan tanpa akhir yang menggantungkan layar admin.
     */
    private function semuaPeserta(): ?array
    {
        $semua = [];

        for ($halaman = 1; $halaman <= 50; $halaman++) {
            $hasil = $this->muat('/find-your-journey/peserta', array_filter([
                'cari' => $this->cari,
                'gathering' => $this->filterStatus,
                'rencana' => $this->filterRencana,
                'page' => $halaman,
                'per_halaman' => 200,
            ], fn ($n) => $n !== '' && $n !== null));

            // Orcha tidak terjangkau: $this->galat sudah terisi oleh muat().
            if ($this->galat !== '') {
                return null;
            }

            $semua = array_merge($semua, $hasil['data'] ?? []);

            if ($halaman >= (int) ($hasil['meta']['halaman_terakhir'] ?? 1)) {
                break;
            }
        }

        return $semua;
    }

    private function waktu(?string $iso): string
    {
        if (! $iso) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($iso)->timezone(config('app.timezone'))->format('d/m/Y H:i');
        } catch (\Throwable) {
            return (string) $iso;
        }
    }

    public function render()
    {
        $parameter = $this->parameterDaftar([
            'gathering' => $this->filterStatus,
            'rencana' => $this->filterRencana,
        ]);

        // Halaman ini menyaring per gathering, bukan status. Dikirim apa
        // adanya, parameter 'status' hanya jadi bawaan yang tak pernah dipakai
        // dan menyesatkan siapa pun yang membaca lalu lintasnya.
        unset($parameter['status']);

        $hasil = $this->muat('/find-your-journey/peserta', $parameter);

        return view('livewire.pages.admin.orcha.find-your-journey.index', [
            'daftar' => $hasil['data'] ?? [],
            'meta' => $hasil['meta'] ?? [],
        ])->layout('livewire.layout.templateindex');
    }
}
