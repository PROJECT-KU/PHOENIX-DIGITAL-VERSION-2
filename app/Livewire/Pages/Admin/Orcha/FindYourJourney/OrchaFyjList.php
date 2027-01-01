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
     * EMPAT tipe pelancong yang bisa dihasilkan kuisnya.
     *
     * Disalin apa adanya dari halaman kuisnya —
     * orcha-journey-web/public/find-your-journey/index.html, objek persona:
     * E = The Explorer, F = The Taste Hunter, K = The Memory Keeper,
     * T = The Team Captain. Empat huruf itu pula yang tersimpan di kolom
     * `jawaban`.
     *
     * DITULIS DI SINI, bukan dirakit dari daftar yang sedang tampil: saringan
     * yang pilihannya diambil dari halaman yang sedang dilihat akan
     * kehilangan tipe yang kebetulan tidak ada di sepuluh baris itu — dan
     * yang hilang justru tipe yang paling jarang, yang paling berguna dicari.
     *
     * Nama yang DIKARANG di sini berbahaya dan sudah hampir lolos sekali:
     * "The Dreamer" dan "The Culture Seeker" sempat masuk daftar ini karena
     * terdengar masuk akal. Keduanya tidak pernah ada, dan pemilihnya akan
     * menyaring daftarnya jadi kosong — yang terbaca sebagai "tidak ada
     * pesertanya", bukan sebagai "pilihannya salah".
     */
    public const TIPE_PELANCONG = [
        'The Explorer',
        'The Taste Hunter',
        'The Memory Keeper',
        'The Team Captain',
    ];

    /**
     * Saringan rencana trip, terpisah dari $filterStatus yang sudah dipakai
     * saringan gathering.
     */
    #[\Livewire\Attributes\Url(as: 'rencana', except: '')]
    public string $filterRencana = '';

    /** Tipe pelancong — saringannya sudah lama ada di API, tidak pernah dipakai layar. */
    #[\Livewire\Attributes\Url(as: 'tipe', except: '')]
    public string $filterTipe = '';

    /*
     | Rentang tanggal = SATU PAMERAN.
     |
     | Itulah satuan kerjanya: satu booth, satu daftar untuk ditelepon. Tanpa
     | ini ketiga angka ringkasan menghitung sepanjang masa, dan sesudah
     | pameran kedua ia berhenti berarti apa pun tentang salah satunya.
     */
    #[\Livewire\Attributes\Url(as: 'dari', except: '')]
    public string $dari = '';

    #[\Livewire\Attributes\Url(as: 'sampai', except: '')]
    public string $sampai = '';

    /** Hanya yang belum ditelepon siapa pun. */
    #[\Livewire\Attributes\Url(as: 'belum', except: false)]
    public bool $belumSaja = false;

    /** Hanya yang akhirnya memesan. */
    #[\Livewire\Attributes\Url(as: 'pesanan', except: false)]
    public bool $pesananSaja = false;

    public function updatedFilterRencana(): void
    {
        $this->halaman = 1;
    }

    public function updatedFilterTipe(): void
    {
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
        $this->filterTipe = '';
        $this->dari = '';
        $this->sampai = '';
        $this->belumSaja = false;
        $this->pesananSaja = false;
        $this->janjiSaja = false;
        $this->halaman = 1;
    }

    /**
     * Tombol bersihkan muncul kalau SATU saja dari sembilan saringannya hidup.
     *
     * Versi trait hanya tahu dua. Yang rugi kalau salah satu terlewat:
     * "bersihkan saringan" ditekan, daftarnya tetap terpotong, dan tidak ada
     * apa pun di layar yang memberi tahu mengapa.
     */
    public function adaSaringan(): bool
    {
        return $this->cari !== ''
            || $this->filterStatus !== ''
            || $this->filterRencana !== ''
            || $this->filterTipe !== ''
            || $this->dari !== ''
            || $this->sampai !== ''
            || $this->belumSaja
            || $this->pesananSaja
            || $this->janjiSaja;
    }

    /**
     * Hanya yang dijanjikan ditelepon lagi, dan harinya sudah tiba.
     *
     * Satu-satunya saringan di layar ini yang menjawab "apa pekerjaan HARI
     * INI". Lima tab lainnya menjawab "irisan mana" — berguna sesudah pameran,
     * dan tidak berubah dari hari ke hari. Tanpa tab ini, janji "telepon saya
     * lagi tanggal 10" tersimpan rapi di riwayat dan tidak pernah muncul lagi
     * di depan siapa pun pada tanggal 10.
     */
    #[\Livewire\Attributes\Url(as: 'janji', except: false)]
    public bool $janjiSaja = false;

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
        $keadaan = [$this->filterStatus, $this->filterRencana, $this->belumSaja, $this->pesananSaja, $this->janjiSaja];

        /*
         | Rentang tanggal SENGAJA tidak ikut dihitung di sini.
         |
         | Ia sumbu yang berbeda: tab menjawab "irisan mana", tanggal menjawab
         | "pameran mana". "Peserta pameran 12–14 Des yang belum ditelepon"
         | adalah pekerjaan sehari-hari, dan mematikan tabnya begitu
         | tanggalnya diisi berarti bentuk pemakaian yang paling sering justru
         | tidak pernah punya tab yang menyala.
         */
        return match (true) {
            $keadaan === ['', '', false, false, false] => 'semua',
            $keadaan === ['', '', false, false, true] => 'janji',
            $keadaan === ['', '', true, false, false] => 'belum',
            $keadaan === ['Ya, sedang direncanakan', '', false, false, false] => 'gathering',
            $keadaan === ['', '< 3 bulan', false, false, false] => 'dekat',
            $keadaan === ['', '', false, true, false] => 'pesanan',

            // Gabungan lain sedang dipakai: TIDAK ada tab yang menyala.
            // Menyalakan "Semua" di sini akan menyebut daftar yang terpotong
            // sebagai daftar yang utuh.
            default => '',
        };
    }

    public function setTab(string $kunci): void
    {
        [$this->filterStatus, $this->filterRencana, $this->belumSaja, $this->pesananSaja, $this->janjiSaja] = match ($kunci) {
            'janji' => ['', '', false, false, true],
            'belum' => ['', '', true, false, false],
            'gathering' => ['Ya, sedang direncanakan', '', false, false, false],
            'dekat' => ['', '< 3 bulan', false, false, false],
            'pesanan' => ['', '', false, true, false],
            default => ['', '', false, false, false],
        };

        // Tipe dan rentang tanggal TIDAK direset: keduanya sumbu lain, dan
        // menghapusnya saat tab ditekan berarti orang kehilangan pamerannya
        // tiap kali berpindah irisan.
        $this->halaman = 1;
    }

    /**
     * Menandai peserta sudah ditelepon — atau membatalkannya.
     *
     * Nama penelepon TIDAK dikirim dari sini: Orcha mengambilnya dari kepala
     * X-Orcha-Admin yang sudah disertakan di setiap permintaan berkunci. Nama
     * yang dikirim badan permintaan adalah nama yang bisa dikarang.
     */
    public function tandaiDihubungi(string $voucher, bool $nyala = true): void
    {
        $this->kirimPerubahan(
            "/find-your-journey/peserta/{$voucher}/dihubungi",
            ['nyala' => $nyala],
            $nyala ? 'Ditandai sudah dihubungi.' : 'Tanda dihubungi dilepas.',
            'post',
        );
    }

    /** Voucher baris yang catatannya sedang dibuka; null = tidak ada. */
    public ?string $catatVoucher = null;

    public string $catatTeks = '';

    /**
     * Nama orangnya, untuk JUDUL jendela catatan.
     *
     * Dibawa sebagai properti, bukan dibaca dari baris yang sedang digambar:
     * jendelanya hidup di AKAR komponen, di luar perulangan tabel, karena
     * jendela yang lahir di dalam .dsb-kartu ikut terpotong oleh
     * overflow-nya. Di luar perulangan, $baris tidak ada lagi — dan judul
     * "Catatan untuk" tanpa nama membuat orang menulis catatan untuk baris
     * yang salah tanpa pernah tahu.
     */
    public string $catatNama = '';

    public function bukaCatatan(string $voucher, ?string $teks = null, string $nama = ''): void
    {
        $this->catatVoucher = $voucher;
        $this->catatTeks = (string) $teks;
        $this->catatNama = $nama;
        $this->resetValidation();
    }

    public function tutupCatatan(): void
    {
        $this->catatVoucher = null;
        $this->catatTeks = '';
        $this->catatNama = '';
    }

    public function simpanCatatan(): void
    {
        if ($this->catatVoucher === null) {
            return;
        }

        $this->validate(['catatTeks' => 'nullable|string|max:2000']);

        /*
         | Teksnya DISALIN sebelum panelnya ditutup.
         |
         | Cacat yang sama pernah lolos di Daftar Tunggu dan baru tertangkap
         | uji: tutupCatatan() mengosongkan $catatTeks, jadi membaca properti
         | itu sesudahnya mengirimkan catatan KOSONG — tiap penyimpanan
         | menghapus catatan yang baru saja diketik, tanpa satu pun galat.
         */
        $voucher = $this->catatVoucher;
        $teks = $this->catatTeks;

        $this->tutupCatatan();

        $this->kirimPerubahan(
            "/find-your-journey/peserta/{$voucher}/catatan",
            ['catatan' => $teks],
            'Catatan tersimpan.',
        );
    }

    /**
     * Menyerahkan prospek ini ke borang pendaftaran, isian sudah terisi.
     *
     * Pola yang sama dengan Daftar Tunggu, dan dengan alasan yang sama: yang
     * mengetik ulang nama dan nomor di depan pelanggan yang menunggu akan
     * salah ketik, dan nomor yang salah ketik berarti pesanan yang tidak bisa
     * dihubungi lagi.
     *
     * Vouchernya ikut dititipkan — inilah satu-satunya saat kodenya diketahui
     * tanpa perlu ditanyakan kepada orangnya.
     */
    public function daftarkanOrang(string $voucher)
    {
        $hasil = $this->muat('/find-your-journey/peserta/'.$voucher);
        $baris = $hasil['data'] ?? [];

        if (! isset($baris['voucher'])) {
            $this->dispatch('toast-error', message: 'Pesertanya sudah tidak ada.');

            return null;
        }

        cache()->put(self::kunciSerahTerima($voucher), [
            'nama' => $baris['nama'] ?? '',
            'whatsapp' => $baris['wa'] ?? '',
            'email' => $baris['email'] ?? '',
            // Vouchernya hanya dititipkan kalau MASIH BISA dipakai: mengisi
            // borang dengan kode yang sudah hangus berarti potongan yang
            // sudah terlihat di layar lalu hilang saat disimpan.
            'voucher_fyj' => ($baris['voucher_berlaku'] ?? false) ? $baris['voucher'] : '',
        ], now()->addMinutes(15));

        return $this->redirect(
            route('admin.orcha.pendaftaran.daftarkan', ['fyj' => $voucher]),
            navigate: true,
        );
    }

    /** Kunci titipan per admin: dua admin di satu kantor tidak saling menimpa. */
    public static function kunciSerahTerima(string $voucher): string
    {
        return 'orcha.fyj-serah-terima.'.(auth()->id() ?? 'tamu').'.'.$voucher;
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

            /*
             | Tindak lanjut ikut terbawa. Berkas ini dipakai membagi daftar
             | telepon ke beberapa orang; tanpa kolom "sudah dihubungi"
             | pembagiannya dimulai dari nol tiap kali, dan orang yang sama
             | ditelepon tiga kali oleh tiga staf.
             */
            'Sudah dihubungi' => fn ($r) => $this->waktu($r['dihubungi_pada'] ?? null),
            'Dihubungi oleh' => fn ($r) => $r['dihubungi_oleh'] ?? '',
            'Catatan' => fn ($r) => $r['catatan'] ?? '',
            'Voucher dipakai' => fn ($r) => $this->waktu($r['voucher_dipakai_pada'] ?? null),
            'Jadi pesanan' => fn ($r) => $r['pesanan_kode'] ?? '',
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
            /*
             | Saringan yang SAMA dengan yang sedang tampil di layar.
             |
             | Dulu dirakit sendiri di sini, dan daftarnya sudah bercabang:
             | saringan tipe dan rentang tanggal yang baru ditambahkan tidak
             | ikut, jadi berkas yang terunduh memuat peserta dari pameran
             | lain daripada yang sedang dilihat orang yang menekan tombolnya.
             */
            /*
             | array_merge, BUKAN operator `+`.
             |
             | saringan() SUDAH memuat 'page' dan 'per_halaman' milik layar.
             | Operator `+` mempertahankan sisi KIRI, jadi keduanya tidak
             | akan pernah tertimpa: unduhannya berhenti di halaman yang
             | sedang dilihat dengan sepuluh baris per halaman — persis cacat
             | "mengunduh halaman ini saja" yang justru dihindari metode ini.
             | Tidak ada galat; berkasnya cuma pendek.
             */
            $hasil = $this->muat('/find-your-journey/peserta', array_merge(
                $this->saringan(),
                ['page' => $halaman, 'per_halaman' => 200],
            ));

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

    /**
     * Saringan yang dikirim ke Orcha — SATU tempat.
     *
     * Dipakai render() maupun unduhCsv(). Dua salinan akan bercabang, dan
     * bercabangnya tidak menimbulkan galat apa pun: berkas CSV-nya terunduh
     * dengan isi yang berbeda dari daftar yang sedang dilihat orang yang
     * menekan tombolnya, dan daftar itulah yang dikiranya ia bawa.
     *
     * @return array<string, mixed>
     */
    private function saringan(): array
    {
        $parameter = $this->parameterDaftar([
            'gathering' => $this->filterStatus,
            'rencana' => $this->filterRencana,
            'tipe' => $this->filterTipe,
            'dari' => $this->dari,
            'sampai' => $this->sampai,
        ]);

        // Halaman ini menyaring per gathering, bukan status. Dikirim apa
        // adanya, parameter 'status' hanya jadi bawaan yang tak pernah dipakai
        // dan menyesatkan siapa pun yang membaca lalu lintasnya.
        unset($parameter['status']);

        if ($this->belumSaja) {
            $parameter['belum_dihubungi'] = 1;
        }

        if ($this->pesananSaja) {
            $parameter['jadi_pesanan'] = 1;
        }

        if ($this->janjiSaja) {
            $parameter['perlu_dihubungi_lagi'] = 1;
        }

        return $parameter;
    }

    public function render()
    {
        $parameter = $this->saringan();

        $hasil = $this->muat('/find-your-journey/peserta', $parameter);

        return view('livewire.pages.admin.orcha.find-your-journey.index', [
            'daftar' => $hasil['data'] ?? [],
            'meta' => $hasil['meta'] ?? [],
            'tipePilihan' => self::TIPE_PELANCONG,
        ])->layout('livewire.layout.templateindex');
    }
}
