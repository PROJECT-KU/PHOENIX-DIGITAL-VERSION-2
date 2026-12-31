<?php

namespace App\Livewire\Pages\Admin\Orcha\Pesan;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;

/**
 * Kotak masuk pesan kontak.
 *
 * Yang ditanyakan admin tiap pagi bukan "ada pesan apa saja" melainkan "mana
 * yang masih harus dikerjakan" — dan sampai 31 Desember 2026 layar ini hanya
 * bisa menjawab satu versi dari pertanyaan itu: sudah dibaca atau belum.
 * Pesan yang dibuka pagi-pagi untuk dilihat isinya langsung hilang dari
 * hitungan padahal belum dijawab siapa pun.
 */
class OrchaPesanList extends Component
{
    use MemanggilOrcha;

    /**
     * Yang sedang ditampilkan: semua, belum dibaca, belum dibalas, atau arsip.
     *
     * Ikut di alamat supaya tautan dari lonceng dan bilah samping mendarat di
     * kotak masuk yang SUDAH tersaring — bukan di seluruh daftar, yang memaksa
     * admin menekan penyaringnya sendiri setelah sampai.
     */
    #[\Livewire\Attributes\Url(as: 'tampil', except: '')]
    public string $tampilkan = '';

    /** @var array<int, string> */
    public array $dipilih = [];

    /** Pilihan yang sah; apa pun di luar ini diperlakukan sebagai "semua". */
    private const TAMPILAN = ['belum_dibaca', 'belum_dibalas', 'arsip'];

    /**
     * Alamat lama ?belumDibaca=1 tetap mendarat di tempat yang benar.
     *
     * Lonceng sudah diperbarui, tetapi alamat yang terlanjur dibagikan lewat
     * WhatsApp atau tersimpan sebagai penanda buku tidak bisa diperbarui
     * siapa pun. Tanpa jembatan ini alamat itu membuka SELURUH daftar tanpa
     * satu pun tanda bahwa saringannya tidak terpasang — dan admin
     * menyimpulkan angka di loncengnya yang salah.
     */
    public function mount(): void
    {
        if ($this->tampilkan === '' && request()->boolean('belumDibaca')) {
            $this->tampilkan = 'belum_dibaca';
        }
    }

    /**
     * Penyaring tampilan ikut dihitung sebagai saringan.
     *
     * Milik trait hanya memeriksa cari & filterStatus. Dipakai apa adanya,
     * keadaan kosong pada "Belum dibaca" berbunyi "Belum ada pesan masuk"
     * padahal yang terjadi semuanya SUDAH dibaca — kalimat yang salah, dan
     * admin menyimpulkan formulir kontaknya rusak.
     */
    public function adaSaringan(): bool
    {
        return $this->cari !== '' || $this->filterStatus !== '' || $this->tampilkan !== '';
    }

    public function bersihkanSaringan(): void
    {
        $this->cari = '';
        $this->filterStatus = '';
        $this->tampilkan = '';
        $this->halaman = 1;
        $this->dipilih = [];
    }

    public function updatedTampilkan(): void
    {
        $this->halaman = 1;
        $this->dipilih = [];
    }

    public function updatedFilterStatus(): void
    {
        $this->halaman = 1;
        $this->dipilih = [];
    }

    public function tandaiDibaca(int $id): void
    {
        $this->kirimPerubahan("/pesan/{$id}/dibaca", [], 'Pesan ditandai sudah dibaca.');
    }

    /**
     * Menandai sudah dibalas langsung dari daftar.
     *
     * Dipasang bersebelahan dengan tombol WhatsApp dengan sengaja: penanda
     * yang menuntut admin membuka halaman detail dulu adalah penanda yang
     * terlewat, dan yang terlewat membuat daftar "belum dibalas" tidak pernah
     * kosong walau seluruhnya sudah dijawab.
     */
    public function tandaiDibalas(int $id): void
    {
        $this->kirimPerubahan("/pesan/{$id}/dibalas", [], 'Ditandai sudah dibalas.');
    }

    /**
     * Mencentang atau mengosongkan seluruh baris yang SEDANG TAMPIL.
     *
     * Sengaja hanya yang tampil, bukan seluruh hasil saringan. Satu tekanan
     * yang memilih 300 pesan yang tidak terlihat di layar adalah pilihan yang
     * tidak bisa diperiksa admin sebelum bertindak.
     */
    public function pilihSemuaTampil(array $id): void
    {
        $semua = collect($id)->map(fn ($satu) => (string) $satu)->values()->all();

        $this->dipilih = count(array_diff($semua, $this->dipilih)) === 0
            ? array_values(array_diff($this->dipilih, $semua))
            : array_values(array_unique(array_merge($this->dipilih, $semua)));
    }

    public function kosongkanPilihan(): void
    {
        $this->dipilih = [];
    }

    /**
     * Satu perbuatan untuk semua yang dicentang.
     *
     * Kiriman sampah datang berkelompok — lima, sepuluh, dari IP yang sama
     * dalam hitungan menit — dan mengarsipkannya satu per satu berarti sepuluh
     * kali buka-tutup halaman. Yang ditawarkan di sini hanya yang BISA
     * DIBATALKAN: dibaca, belum dibaca, arsip, pulihkan. Tidak ada hapus, dan
     * itu disengaja.
     */
    public function tindakanMassal(string $tindakan): void
    {
        if ($this->dipilih === []) {
            $this->dispatch('toast-error', message: 'Belum ada pesan yang dicentang.');

            return;
        }

        if (! in_array($tindakan, ['dibaca', 'belum_dibaca', 'arsip', 'pulihkan'], true)) {
            $this->dispatch('toast-error', message: 'Perbuatan itu tidak dikenal.');

            return;
        }

        $jumlah = count($this->dipilih);

        $this->kirimPerubahan('/pesan/massal', [
            'id' => collect($this->dipilih)->map(fn ($id) => (int) $id)->all(),
            'tindakan' => $tindakan,
        ], match ($tindakan) {
            'dibaca' => $jumlah.' pesan ditandai sudah dibaca.',
            'belum_dibaca' => $jumlah.' pesan dikembalikan jadi belum dibaca.',
            'arsip' => $jumlah.' pesan diarsipkan. Masih bisa dipulihkan.',
            default => $jumlah.' pesan dipulihkan ke kotak masuk.',
        }, 'post');

        $this->dipilih = [];
    }

    public function render()
    {
        $tampil = in_array($this->tampilkan, self::TAMPILAN, true) ? $this->tampilkan : '';

        $parameter = $this->parameterDaftar([
            'keperluan' => $this->filterStatus,
            'belum_dibaca' => $tampil === 'belum_dibaca' ? 1 : null,
            'belum_dibalas' => $tampil === 'belum_dibalas' ? 1 : null,
            'arsip' => $tampil === 'arsip' ? 1 : null,
        ]);

        // Halaman ini menyaring per keperluan, bukan status.
        unset($parameter['status']);

        $hasil = $this->muat('/pesan', $parameter);

        return view('livewire.pages.admin.orcha.pesan.index', [
            'daftar' => $hasil['data'] ?? [],
            'meta' => $hasil['meta'] ?? [],
            'tampil' => $tampil,
            'pilihanKeperluan' => $this->rujukan('keperluan_kontak'),
        ])->layout('livewire.layout.templateindex');
    }
}
