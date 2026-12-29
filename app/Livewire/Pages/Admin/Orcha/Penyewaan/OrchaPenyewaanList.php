<?php

namespace App\Livewire\Pages\Admin\Orcha\Penyewaan;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;

/**
 * Daftar pemesanan sewa kendaraan.
 *
 * Kerangkanya mengikuti Pesanan Toko, sama seperti Pendaftaran Trip: tab
 * berbentuk kartu berangka, lalu satu bilah saringan, lalu tabelnya. Tiga
 * daftar yang dikerjakan orang yang sama tidak perlu dipelajari tiga kali.
 */
class OrchaPenyewaanList extends Component
{
    use MemanggilOrcha;

    /**
     * Saringan "belum kembali": unit yang sudah lewat tenggat dan belum
     * dicatat pulang.
     *
     * Inilah yang dicek admin tiap pagi, dan satu-satunya daftar di layar ini
     * yang uangnya bisa hilang kalau didiamkan — dendanya terus berjalan tanpa
     * pernah ditetapkan, dan unitnya tidak bisa disewakan lagi karena di
     * sistem masih dianggap ada di luar.
     */
    public bool $belumKembali = false;

    public function updatedBelumKembali(): void
    {
        $this->halaman = 1;
    }

    /**
     * Tab yang sedang dibuka.
     *
     * Status dan "belum kembali" tetap jadi keadaan sebenarnya di balik
     * layar — tab hanya cara memilihnya. Disimpan terpisah supaya tab yang
     * menyala tetap terlihat menyala walau keadaannya sama ("Semua" dan status
     * kosong adalah hal yang sama bagi peladen, tetapi bukan bagi mata).
     */
    /**
     * Hanya pesanan yang unitnya belum dicarikan ke vendor mana pun.
     *
     * Bukan status, melainkan pertanyaan tersendiri: pesanan bisa sudah DP
     * masuk sementara unitnya belum dicarikan.
     */
    public bool $tanpaVendor = false;

    public string $tabAktif = 'semua';

    /**
     | Tab yang tersedia: label, ikon, warna.
     |
     | Dikelompokkan dua, sama seperti Pendaftaran Trip: yang pertama CARA
     | MELIHAT daftar, yang kedua DAFTAR PEKERJAAN. Keduanya tidak boleh
     | berjajar begitu saja — "Belum kembali" yang duduk di antara status
     | tenggelam jadi salah satu pilihan menonton, padahal ia satu-satunya yang
     | menuntut tindakan hari ini.
     */
    public const TAB = [
        'semua' => ['Semua', 'bi-grid-fill', '#7c3aed'],
        'baru' => ['Baru masuk', 'bi-bell-fill', '#16a34a'],
        'dikonfirmasi' => ['Sudah dijawab', 'bi-chat-dots-fill', '#0284c7'],
        'dp_masuk' => ['Baru bayar DP', 'bi-cash-coin', '#d97706'],
        'berjalan' => ['Sedang dipakai', 'bi-truck', '#4f46e5'],
        'selesai' => ['Sudah selesai', 'bi-check-circle-fill', '#15803d'],
        'batal' => ['Batal', 'bi-x-circle-fill', '#e11d48'],
        'telat' => ['Belum kembali', 'bi-exclamation-triangle-fill', '#dc2626'],
        'tanpa_vendor' => ['Belum ada vendor', 'bi-building-exclamation', '#b45309'],
    ];

    public const GRUP_TAB = [
        ['Keadaan pemesanan', 'Sudah sampai mana urusannya',
            ['semua', 'baru', 'dikonfirmasi', 'dp_masuk', 'berjalan', 'selesai', 'batal']],
        /*
         | Keduanya pekerjaan, dan keduanya bisa menghilangkan uang kalau
         | didiamkan — tetapi beda jenisnya. "Belum kembali" berarti unitnya
         | masih di luar; "Belum ada vendor" berarti unitnya belum dicarikan
         | ke siapa pun, dan itu satu-satunya langkah yang jawabannya ada di
         | tangan orang lain. Pesanan yang unitnya tidak pernah dicarikan
         | berakhir dibatalkan di hari H.
         */
        ['Perlu dikerjakan hari ini', 'Jangan didiamkan', ['telat', 'tanpa_vendor']],
    ];

    /**
     * Pilihan urutan: kunci Orcha => label.
     *
     * Kuncinya SAMA PERSIS dengan PenyewaanController::URUT di Orcha. Kunci
     * yang tidak dikenal diabaikan di sana tanpa galat, jadi salah ketik di
     * sini menghasilkan daftar yang urutannya tidak berubah sama sekali —
     * tanpa satu pun tanda bahwa pilihannya tidak sampai.
     *
     * Denda tidak bisa diurut: totalnya dihitung PHP di Orcha dari tiga kolom
     * denda beserta aturan keterlambatannya, dan menulis ulang hitungan itu
     * sebagai SQL berarti dua hitungan untuk satu angka uang.
     */
    public const URUT = [
        'terbaru' => 'Terbaru memesan',
        'terlama' => 'Paling lama memesan',
        'pakai_dekat' => 'Paling dekat dipakai',
        'pakai_jauh' => 'Paling jauh dipakai',
        'nama' => 'Nama A → Z',
        'nama_z' => 'Nama Z → A',
        'tagihan_besar' => 'Tagihan terbesar',
        'tagihan_kecil' => 'Tagihan terkecil',
    ];

    #[\Livewire\Attributes\Url(as: 'urut', except: 'terbaru')]
    public string $urut = 'terbaru';

    /**
     * Rentang pemakaian yang sedang dilihat.
     *
     * Menyaring yang BERSINGGUNGAN dengan rentangnya, bukan yang mulai di
     * dalamnya — sewa lima hari yang berangkat akhir bulan masih berjalan
     * sepanjang awal bulan berikutnya, dan unitnya memang sedang di luar.
     * Aturannya hidup di Orcha; di sini cuma dikirim.
     */
    #[\Livewire\Attributes\Url(as: 'dari', except: '')]
    public string $dari = '';

    #[\Livewire\Attributes\Url(as: 'sampai', except: '')]
    public string $sampai = '';

    public function updatedUrut(): void
    {
        // Kunci yang tidak dikenal dipulangkan ke bawaannya di SINI, bukan
        // dibiarkan sampai ke Orcha: di sana ia diabaikan tanpa galat, dan
        // pemilih yang menampilkan pilihan yang tidak berlaku adalah
        // keterangan yang salah.
        if (! array_key_exists($this->urut, self::URUT)) {
            $this->urut = 'terbaru';
        }

        $this->halaman = 1;
    }

    public function updatedDari(): void
    {
        $this->halaman = 1;
    }

    public function updatedSampai(): void
    {
        $this->halaman = 1;
    }

    /**
     * Pindah tab.
     *
     * Menerjemahkan satu pilihan jadi dua keadaan di balik layar. Admin tidak
     * perlu tahu bahwa "Belum kembali" sebenarnya saringan lain jenisnya
     * daripada "Sudah selesai".
     */
    public function setTab(string $tab): void
    {
        $this->tabAktif = array_key_exists($tab, self::TAB) ? $tab : 'semua';

        $this->belumKembali = $this->tabAktif === 'telat';
        $this->tanpaVendor = $this->tabAktif === 'tanpa_vendor';
        $this->filterStatus = in_array($this->tabAktif, ['semua', 'telat', 'tanpa_vendor'], true)
            ? ''
            : $this->tabAktif;

        $this->halaman = 1;
    }

    /**
     * Saringan ikut dikosongkan, termasuk tabnya.
     *
     * Menimpa milik trait: layar ini punya saringan di luar cari & status, dan
     * tombol yang menyisakan satu saringan hidup justru membingungkan —
     * daftarnya tetap terpotong padahal admin merasa sudah membersihkan
     * semuanya.
     */
    public function bersihkanSaringan(): void
    {
        // Urutan IKUT dipulangkan. Tombolnya berbunyi "Tampilkan semua lagi",
        // dan daftar yang muncul sesudahnya dengan urutan yang tidak pernah
        // dipilih lagi oleh admin terbaca seperti daftar yang lain.
        $this->reset(['cari', 'filterStatus', 'belumKembali', 'tanpaVendor', 'urut', 'dari', 'sampai']);
        $this->tabAktif = 'semua';
        $this->halaman = 1;
    }

    public function adaSaringan(): bool
    {
        return $this->cari !== ''
            || $this->filterStatus !== ''
            || $this->belumKembali
            || $this->tanpaVendor
            || $this->dari !== ''
            || $this->sampai !== ''
            // Urutan ikut dihitung sebagai saringan hidup: ia mengubah apa
            // yang terlihat di halaman pertama, dan admin yang tidak ingat
            // pernah menggantinya mencari barisnya di daftar yang salah.
            || $this->urut !== 'terbaru';
    }

    /* ---- Mencentang beberapa baris sekaligus ---- */

    /**
     * Id baris yang sedang dicentang.
     *
     * String, bukan int: nilai checkbox di HTML selalu string, dan
     * in_array() yang ketat pada larik campuran akan diam-diam gagal
     * mengenali baris yang justru sedang dicentang.
     *
     * @var array<int, string>
     */
    public array $dipilih = [];

    public string $keadaanMassal = '';

    public function updatedDipilih(): void
    {
        if ($this->dipilih === []) {
            $this->keadaanMassal = '';
        }
    }

    /**
     * Centang/lepas SELURUH baris yang sedang tampil.
     *
     * Yang tampil, bukan yang ada: mencentang seluruh hasil saringan
     * lintas halaman berarti admin menekan "ubah" pada baris yang tidak
     * pernah ia lihat.
     *
     * @param  array<int, mixed>  $id
     */
    public function pilihSemuaTampil(array $id): void
    {
        $semua = collect($id)->map(fn ($satu) => (string) $satu)->values()->all();

        $this->dipilih = count(array_diff($semua, $this->dipilih)) === 0
            ? array_values(array_diff($this->dipilih, $semua))
            : array_values(array_unique(array_merge($this->dipilih, $semua)));

        if ($this->dipilih === []) {
            $this->keadaanMassal = '';
        }
    }

    public function kosongkanPilihan(): void
    {
        $this->dipilih = [];
        $this->keadaanMassal = '';
    }

    /**
     * Keadaan yang boleh diberikan ke banyak pesanan sekaligus.
     *
     * 'batal' DIBUANG, dan itu bukan kehati-hatian berlebihan: tiap
     * pembatalan sewa wajib menyebut sebabnya, dan sebab yang disalin dua
     * puluh kali membuat rekap "Kenapa Sewa Batal" menghitung satu
     * kejadian sebagai dua puluh — lalu dipakai menilai vendor.
     *
     * @return array<string, string>
     */
    public function pilihanKeadaanMassal(): array
    {
        return collect($this->rujukan('status_penyewaan'))
            ->reject(fn ($label, $kunci) => $kunci === 'batal')
            ->all();
    }

    public function ubahKeadaanMassal(): void
    {
        if ($this->dipilih === []) {
            $this->dispatch('toast-error', message: 'Belum ada pesanan yang dicentang.');

            return;
        }

        if ($this->keadaanMassal === '') {
            $this->dispatch('toast-error', message: 'Pilih dulu keadaan yang mau diberikan.');

            return;
        }

        $this->kirimPerubahan('/penyewaan/status-massal', [
            'id' => collect($this->dipilih)->map(fn ($id) => (int) $id)->all(),
            'status' => $this->keadaanMassal,
        ], 'Keadaan pesanan yang dicentang diperbarui.');

        $this->dipilih = [];
        $this->keadaanMassal = '';
    }

    public function ubahStatus(int $id, string $status): void
    {
        $this->kirimPerubahan("/penyewaan/{$id}/status", ['status' => $status], 'Status pemesanan sewa diperbarui di Orcha.');
    }

    public function render()
    {
        $hasil = $this->muat('/penyewaan', $this->parameterDaftar(array_filter([
            // Dikirim hanya saat menyala. Mengirim 0 membuat Orcha membaca
            // parameternya ada, dan daftar biasa ikut tersaring.
            'telat' => $this->belumKembali ? 1 : null,
            'tanpa_vendor' => $this->tanpaVendor ? 1 : null,
            // Bawaannya tidak dikirim: "terbaru" sudah urutan bawaan Orcha,
            // dan parameter yang isinya sama dengan bawaan cuma menambah
            // panjang alamat.
            'urut' => $this->urut === 'terbaru' ? null : $this->urut,
            'dari' => $this->dari !== '' ? $this->dari : null,
            'sampai' => $this->sampai !== '' ? $this->sampai : null,
        ], fn ($nilai) => $nilai !== null)));

        $meta = $hasil['meta'] ?? [];

        return view('livewire.pages.admin.orcha.penyewaan.index', [
            'pilihanKeadaanMassal' => $this->pilihanKeadaanMassal(),
            'daftar' => $hasil['data'] ?? [],
            /*
             | Berapa baris di halaman ini milik pemesan yang sama. Dipakai
             | lencana titipan untuk mengatakan bahwa angkanya SATU titipan
             | milik orang itu, bukan satu titipan per pesanan.
             */
            'pesananPerPemesan' => $this->pesananPerPemesan(
                $hasil['data'] ?? [],
                // Syarat yang SAMA PERSIS dengan lencananya di Blade. Dua
                // syarat yang berbeda untuk satu hal adalah dua tempat yang
                // bisa menyimpang, dan yang menyimpang di sini adalah angka
                // yang menyuruh admin mencari pesanan yang tidak terlihat.
                fn (array $baris) => ($baris['status'] ?? '') !== 'batal',
            ),
            'meta' => $meta,
            'pilihanStatus' => $this->rujukan('status_penyewaan'),
            'pilihanUrut' => self::URUT,
            /*
             | Ringkasan satu rentang pemakaian. null saat tidak ada rentang
             | yang diminta — Orcha sengaja tidak mengirimnya, karena angka
             | yang menjumlahkan seluruh sewa yang pernah ada tidak menjawab
             | apa pun. Dibaca dengan ?? supaya Orcha yang belum dideploy
             | tidak menjatuhkan halaman ini.
             */
            'ringkasanRentang' => $meta['rentang'] ?? null,
            'tabs' => self::TAB,
            'grupTab' => self::GRUP_TAB,
            /*
             | Angka di tab. Dibaca dengan ?? : Orcha yang belum dideploy tidak
             | mengirim kunci ini sama sekali, dan tab tanpa angka masih
             | berguna — sedangkan halaman yang mati karenanya tidak.
             */
            'jumlahTab' => $meta['jumlah_tab'] ?? [],
        ])->layout('livewire.layout.templateindex');
    }
}
