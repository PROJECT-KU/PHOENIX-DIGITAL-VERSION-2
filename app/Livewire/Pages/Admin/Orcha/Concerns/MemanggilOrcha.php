<?php

namespace App\Livewire\Pages\Admin\Orcha\Concerns;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Services\OrchaClient;

/**
 * Bagian yang dipakai bersama semua halaman Orcha di lemon.
 *
 * Datanya datang dari API, bukan dari basis data lemon, jadi paginasinya juga
 * ikut apa kata Orcha (meta.halaman, meta.halaman_terakhir) — bukan
 * WithPagination bawaan Livewire.
 */
trait MemanggilOrcha
{
    /** Pesan gagal yang layak dibaca admin; kosong berarti aman. */
    public string $galat = '';

    /**
     * Kursi terkini yang sudah diambil dalam permintaan INI, per paket.
     *
     * Privat supaya Livewire tidak membawanya ke permintaan berikutnya —
     * lihat kursiTerkini().
     *
     * @var array<int, array<int, array{sisa_kursi: ?int, penuh: bool, aktif: bool}>>
     */
    private array $kursiTerkiniIngatan = [];

    /*
     | Pencariannya ikut ke alamat, dengan alasan yang sama persis seperti
     | saringan status di bawah: layar lain bisa MENAUTKAN langsung ke
     | barisnya, bukan menyuruh admin mengetik ulang kode yang baru saja
     | dilihatnya di layar sebelumnya.
     |
     | Yang menuntutnya pertama: kartu Pengembalian Dana yang dananya
     | disimpan jadi titipan. Ia perlu menunjuk "di mana uangnya sekarang",
     | dan tautan ke daftar titipan tanpa saringan memulangkan seluruh
     | daftar — admin mencari kodenya sendiri, yang berarti tautannya hanya
     | menghemat satu klik dari dua belas.
     |
     | except: '' supaya "?cari=" tidak menempel di alamat yang belum dicari.
     */
    #[\Livewire\Attributes\Url(as: 'cari', except: '')]
    public string $cari = '';

    /*
     | Saringan status ikut ke alamat, sama seperti nomor halaman.
     |
     | Dengan begitu lonceng bisa menautkan langsung ke pekerjaan yang
     | dikabarkannya — "3 pembatalan baru diajukan" membuka daftar yang sudah
     | tersaring, bukan seluruh daftar yang harus disaring ulang admin.
     | Alamatnya juga bisa disalin dan dibagikan ke admin lain.
     */
    #[\Livewire\Attributes\Url(as: 'filterStatus', except: '')]
    public string $filterStatus = '';

    /*
     | Nomor halaman ikut ke alamat, supaya penomorannya bisa berupa TAUTAN.
     |
     | Sebagai tombol Livewire, berpindah halaman menuntut JavaScript hidup
     | lebih dulu — dan admin yang tombolnya diam tidak punya cara lain sama
     | sekali untuk melihat data di halaman kedua. Sebagai tautan, alamatnya
     | sudah ada di HTML: peramban tahu cara membukanya, dan halamannya bisa
     | disalin atau dibuka di tab baru.
     |
     | except: 1 supaya "?halaman=1" tidak menempel di alamat halaman pertama.
     */
    #[\Livewire\Attributes\Url(as: 'halaman', except: 1)]
    public int $halaman = 1;

    /**
     * Alamat halaman ini, ditangkap sekali saat dimuat.
     *
     * Dipakai paginasi untuk merakit href yang tetap benar. Sebelumnya href-nya
     * dirakit dari request()->fullUrlWithQuery() langsung di lembar tampilan —
     * benar pada pemuatan pertama, dan hanya itu. Begitu admin mengetik di
     * kotak cari, halaman digambar ulang DI DALAM permintaan Livewire, dan
     * request() di sana adalah POST ke /livewire/update. Seluruh tombol nomor
     * lalu menunjuk "/livewire/update?halaman=2".
     *
     * Ditangkap saat mount karena di situlah — dan hanya di situlah —
     * permintaannya benar-benar permintaan halaman.
     */
    public string $alamatHalaman = '';

    public function updatedCari(): void
    {
        $this->halaman = 1;
    }

    public function updatedFilterStatus(): void
    {
        $this->halaman = 1;
    }

    /**
     * Mengosongkan kotak cari.
     *
     * Ada karena mengosongkannya sendiri butuh menyeleksi seluruh teks lalu
     * menghapusnya — pekerjaan sepele yang dikerjakan berkali-kali sehari, dan
     * pada kata pencarian yang panjang cukup sering menyisakan satu huruf yang
     * membuat daftarnya tetap kosong tanpa admin sadar kenapa.
     */
    public function bersihkanCari(): void
    {
        $this->cari = '';
        $this->halaman = 1;
    }

    /**
     * Mengembalikan seluruh saringan ke keadaan semula.
     *
     * Halaman yang punya saringan tambahan menimpanya untuk ikut mengosongkan
     * miliknya sendiri — lihat OrchaPendaftaranList::bersihkanSaringan().
     */
    public function bersihkanSaringan(): void
    {
        $this->cari = '';
        $this->filterStatus = '';
        $this->halaman = 1;
    }

    /** Ada saringan yang sedang aktif? Penentu munculnya tombol bersihkan. */
    public function adaSaringan(): bool
    {
        return $this->cari !== '' || $this->filterStatus !== '';
    }

    /**
     * Kait mount milik trait; berjalan sebelum mount() komponennya sendiri.
     */
    public function mountMemanggilOrcha(): void
    {
        // fullUrl(), bukan current(): saringan yang sedang aktif ikut di
        // kuerinya, dan href tanpa-JS harus membawanya — kalau tidak,
        // berpindah halaman diam-diam menghapus pencarian admin.
        $this->alamatHalaman = request()->fullUrl();

        /*
         | ?cari= dari alamat ikut mengisi kotak pencarian.
         |
         | $cari TIDAK ber-#[Url] (lihat alasannya di atas), jadi tanpa baris
         | ini seluruh tautan "lihat ini di daftar sebelah" mendarat di daftar
         | PENUH — tanpa galat, tanpa tanda, cuma hasil yang salah. Tautan
         | semacam itu sudah ada di beberapa layar; sebelumnya hanya daftar
         | pembayaran yang membacanya, dan tidak ada yang bisa menebak mengapa
         | hanya yang satu itu berfungsi.
         */
        if ($this->cari === '') {
            $this->cari = trim((string) request()->query('cari', ''));
        }
    }

    public function keHalaman(int $nomor): void
    {
        $this->halaman = max(1, $nomor);
    }

    protected function orcha(): OrchaClient
    {
        return app(OrchaClient::class);
    }

    /**
     * Ambil data; kalau gagal, kembalikan bentuk kosong supaya halaman tetap
     * tergambar rapi dengan pesan galat, bukan layar error.
     */
    protected function muat(string $jalur, array $parameter = []): array
    {
        $this->galat = '';

        try {
            return $this->orcha()->ambil($jalur, $parameter);
        } catch (OrchaTidakTerjangkau $e) {
            $this->galat = $e->getMessage();

            return ['data' => [], 'meta' => ['halaman' => 1, 'halaman_terakhir' => 1, 'total' => 0]];
        }
    }

    /**
     * Parameter daftar yang seragam: cari, status, halaman.
     */
    /**
     * Baris per halaman untuk daftar.
     *
     * Metode, bukan properti: properti trait yang ditimpa kelas pemakainya
     * dengan nilai berbeda adalah galat fatal di PHP. Metode boleh ditimpa
     * begitu saja.
     *
     * Ditimpa oleh daftar berbentuk kartu bergrid, yang perlu angka habis dibagi
     * jumlah kolomnya supaya baris terakhirnya tidak menyisakan satu kartu
     * menggantung sendirian.
     */
    protected function perHalaman(): int
    {
        return 10;
    }

    protected function parameterDaftar(array $tambahan = []): array
    {
        return array_filter(array_merge([
            'cari' => $this->cari,
            'status' => $this->filterStatus,
            'page' => $this->halaman,
            'per_halaman' => $this->perHalaman(),
        ], $tambahan), fn ($nilai) => $nilai !== '' && $nilai !== null);
    }

    /**
     * Daftar pilihan status dari Orcha, supaya lemon tidak menyalin-tempel.
     * Disimpan sebentar karena isinya jarang berubah.
     */
    protected function rujukan(string $kunci): array
    {
        $semua = cache()->get('orcha.rujukan');

        // Kegagalan TIDAK ikut disimpan.
        //
        // Dulu memakai cache()->remember, sehingga jawaban kosong dari Orcha
        // yang sedang bermasalah tersimpan sepuluh menit penuh — dan selama itu
        // SELURUH pemilih di admin tampak rusak: wilayah, provinsi, daerah, dan
        // katalog destinasi sama-sama kosong, tanpa satu pun pesan yang
        // menjelaskan sebabnya. Admin melihatnya sebagai fitur yang tidak jalan,
        // padahal cukup menunggu — dan menunggu itulah yang tidak diberitahukan.
        //
        // Sekarang yang gagal dicoba lagi pada permintaan berikutnya.
        if (! is_array($semua) || $semua === []) {
            try {
                $semua = $this->orcha()->ambil('/rujukan')['data'] ?? [];
            } catch (OrchaTidakTerjangkau) {
                return [];
            }

            if ($semua !== []) {
                cache()->put('orcha.rujukan', $semua, now()->addMinutes(10));
            }
        }

        return $semua[$kunci] ?? [];
    }

    /**
     * Kursi dan buka/tutup tiap tanggal paket ini, DIAMBIL SEKARANG.
     *
     * Kenapa ada: rujukan() menyimpan seluruh jawaban /rujukan sepuluh menit,
     * dan di dalamnya ikut sisa_kursi, penuh, serta aktif — tiga angka yang
     * berubah tiap kali ada yang mendaftar, membatalkan, atau mengubah kuota.
     * Jadi layar yang memilih tanggal bisa menyebut "penuh" untuk tanggal yang
     * kursinya masih 98, dan sebaliknya.
     *
     * Dilaporkan pemilik proyek 24 Des 2026: kuota 11-12 Januari 2027 baru
     * dinaikkan ke 100 di layar Paket Wisata, dan Daftarkan Rombongan masih
     * menulis "— penuh" berikut "Sisa kursi tanggal ini 0". Orcha sendiri
     * sudah menjawab sisa 98; yang basi cuma salinan di lemon.
     *
     * Arahnya yang berbahaya BUKAN yang terlihat itu. "Penuh padahal kosong"
     * menghalangi pekerjaan dan langsung dikeluhkan; "kosong padahal penuh"
     * meloloskan rombongan ke bus yang kursinya sudah habis, dan baru ketahuan
     * di hari keberangkatan.
     *
     * Yang diambil CUMA tiga medan itu, lalu ditimpakan ke salinan yang sudah
     * ada. Mengganti seluruh entrinya akan menukar bentuk datanya juga:
     * /rujukan menyebut harganya 'harga', /paket-wisata/{id} menyebutnya
     * 'harga_dipakai', dan harga yang hilang diam-diam jauh lebih mahal
     * daripada kursi yang basi.
     *
     * Gagal menghubungi Orcha menjawab array kosong, bukan melempar: yang
     * tersisa salinan lama — basi, tetapi layarnya tetap bisa dipakai, dan
     * itulah pilihan yang sama dengan yang sudah diambil rujukan() sendiri.
     *
     * @return array<int, array{sisa_kursi: ?int, penuh: bool, aktif: bool}>
     */
    protected function kursiTerkini(int|string $paketId): array
    {
        $paketId = (int) $paketId;

        if ($paketId <= 0) {
            return [];
        }

        /*
         | Diingat SELAMA SATU PERMINTAAN saja, dan itu disengaja.
         |
         | Properti privat tidak ikut dibawa Livewire antar permintaan, jadi
         | tiap interaksi admin memulainya kosong lagi — persis yang
         | dibutuhkan angka yang harus segar. Yang dihemat cuma pemanggilan
         | berulang di dalam satu gambar ulang: keberangkatanSemua() dipanggil
         | belasan kali per render lewat pemilih, kartu ringkasan, dan
         | validasinya.
         */
        if (isset($this->kursiTerkiniIngatan[$paketId])) {
            return $this->kursiTerkiniIngatan[$paketId];
        }

        try {
            $daftar = $this->orcha()->ambil('/paket-wisata/'.$paketId)['data']['keberangkatan'] ?? [];
        } catch (OrchaTidakTerjangkau) {
            return [];
        }

        $peta = [];

        foreach ($daftar as $k) {
            if (! isset($k['id'])) {
                continue;
            }

            $peta[(int) $k['id']] = [
                'sisa_kursi' => $k['sisa_kursi'] ?? null,
                'penuh' => (bool) ($k['penuh'] ?? false),
                'aktif' => (bool) ($k['aktif'] ?? true),
            ];
        }

        return $this->kursiTerkiniIngatan[$paketId] = $peta;
    }

    /**
     * Menimpakan kursi terkini ke daftar tanggal yang datang dari rujukan().
     *
     * Entri yang tidak ada di jawaban segar DIBIARKAN apa adanya, bukan
     * dibuang: Orcha versi lama yang belum mengirim medannya akan mengosongkan
     * seluruh pemilih tanggal kalau ketiadaan dianggap jawaban.
     *
     * @param  array<int, array<string, mixed>>  $daftar
     * @return array<int, array<string, mixed>>
     */
    protected function denganKursiTerkini(array $daftar, int|string $paketId): array
    {
        $terkini = $this->kursiTerkini($paketId);

        if ($terkini === []) {
            return $daftar;
        }

        return array_map(function (array $k) use ($terkini) {
            $segar = $terkini[(int) ($k['id'] ?? 0)] ?? null;

            return $segar === null ? $k : array_replace($k, $segar);
        }, $daftar);
    }

    /**
     * Berapa pesanan di HALAMAN INI yang pemesannya orang yang sama.
     *
     * Lahir dari keluhan yang sangat tepat (29 Des 2026): tiga baris pesanan
     * atas nama orang yang sama, ketiganya berlencana "punya titipan
     * Rp 3.575.000", dan yang membacanya menjumlahkannya jadi Rp 10.725.000.
     * Lencananya tidak salah — titipan memang milik ORANG, bukan milik
     * pesanan — tetapi tidak ada satu pun tanda yang mengatakan begitu, dan
     * tiga angka yang sama berderet terbaca sebagai tiga hal yang berbeda.
     *
     * Dihitung dari baris yang BENAR-BENAR BERLENCANA, bukan dari semua
     * baris sehalaman. Dua syarat, dan keduanya pernah salah:
     *
     * 1. titipannya nol — baris tanpa lencana tidak menambah kebingungan
     *    yang hendak diperbaiki;
     * 2. barisnya sendiri tidak menggambar lencana walau titipannya ada.
     *    Daftar sewa menyembunyikan lencana pada pesanan BATAL, jadi dua
     *    pesanan satu orang yang salah satunya batal akan berkata "satu
     *    titipan untuk 2 pesanannya" di halaman yang cuma menampilkan SATU
     *    lencana — orang lalu mencari pesanan kedua yang tidak ada.
     *    Karena itu $tampil: penyaringnya milik layar, dan hanya layar itu
     *    yang tahu kapan lencananya tidak jadi tergambar.
     *
     * Dikelompokkan lewat `titipan.kunci`, BUKAN lewat `whatsapp` barisnya.
     * Pesanan menyimpan nomor seperti yang diketik orangnya — `0812-3456-789`
     * benar-benar ada di basis data — sedangkan titipan menormalkannya. Tanpa
     * kunci itu, dua pesanan orang yang sama yang diketik beda ejaan terhitung
     * dua orang, padahal titipannya satu. Menormalkan sendiri di sini berarti
     * dua tempat yang mengeja satu aturan dan bisa menyimpang; Orcha yang
     * memiliki aturannya, jadi Orcha yang mengirim kuncinya.
     *
     * @param  array<int, array<string, mixed>>  $daftar
     * @param  (callable(array<string, mixed>): bool)|null  $tampil
     * @return array<string, int>
     */
    protected function pesananPerPemesan(array $daftar, ?callable $tampil = null): array
    {
        $jumlah = [];

        foreach ($daftar as $baris) {
            $nomor = (string) ($baris['titipan']['kunci'] ?? $baris['whatsapp'] ?? '');

            /*
             | Syaratnya SAMA PERSIS dengan yang menggambar lencananya.
             |
             | Sebelum ini di sini cuma "punya titipan > 0", sementara
             | lencananya sudah berhenti tergambar pada baris yang lunas.
             | Akibatnya terlihat di layar pemilik proyek: tiga pesanan satu
             | orang, satu di antaranya lunas, dan dua lencana yang tersisa
             | berkata "satu titipan untuk 3 pesanannya" — menyuruh orang
             | mencari baris ketiga yang tidak pernah ada di halaman itu.
             |
             | Dibaca lewat tawariTitipan(), bukan disalin ulang: dua tempat
             | yang mengetik syarat yang sama adalah dua tempat yang akan
             | menyimpang lagi pada perubahan berikutnya.
             */
            if ($nomor === '' || ! $this->tawariTitipan($baris)) {
                continue;
            }

            if ($tampil !== null && ! $tampil($baris)) {
                continue;
            }

            $jumlah[$nomor] = ($jumlah[$nomor] ?? 0) + 1;
        }

        return $jumlah;
    }

    /**
     * Apakah baris ini punya kelebihan bayar yang BELUM tercatat jadi titipan.
     *
     * Dibaca dari `belum_dicatat`, bukan dari `nominal`: kelebihan yang sudah
     * dicatat tidak boleh menyuruh admin mencatatnya untuk kedua kalinya.
     *
     * Ditulis sebagai metode, bukan dibiarkan sebagai `@if ((int) … > 0)` di
     * Blade, karena tanda `>` di dalam kondisi membuat penyisip penanda morph
     * Livewire MELEWATI percabangannya — `SupportMorphAwareIfStatement` menolak
     * direktif yang teks sesudahnya memuat `>` sebelum `<` berikutnya. Yang
     * terjadi: `@if` dapat penanda tapi `@endif` tidak (atau sebaliknya), dan
     * `PenandaMorphAdminTest` merah. Sudah terjadi saat lencana ini dipasang.
     *
     * @param  array<string, mixed>  $baris
     */
    public function kelebihanBelumDicatat(array $baris): bool
    {
        return (int) ($baris['kelebihan']['belum_dicatat'] ?? 0) > 0;
    }

    /**
     * Apakah lencana titipan layak ditawarkan pada baris ini.
     *
     * Titipan hanya berguna selama pesanannya MASIH punya tagihan — pada baris
     * yang sudah lunas tawaran "uangnya bisa dipakai untuk pesanan ini" kosong.
     * Baris lama dari Orcha yang belum mengirim kunci `kelebihan` dianggap
     * masih bertagihan: lencana yang kelebihan masih bisa diabaikan, lencana
     * yang hilang di seluruh layar tidak akan ada yang menyadarinya.
     *
     * @param  array<string, mixed>  $baris
     */
    public function tawariTitipan(array $baris): bool
    {
        return (int) ($baris['titipan']['nominal'] ?? 0) > 0
            && ! ($baris['kelebihan']['lunas'] ?? false);
    }

    /**
     * Berapa yang ditagih kalau yang dipilih UANG MUKA.
     *
     * Satu pintu untuk ketiga layar Bantu Bayar — pendaftaran, sewa, dan
     * formulir sewa baru. Angkanya dipakai untuk DIBACAKAN, bukan dihitung:
     * yang menagih sebenarnya tetap Orcha, dan rumus di sini mencerminkan
     * TagihanPesanan::nominalUntukJenis() di sana. Dua rumus yang berbeda
     * berarti admin menyebut satu angka di telepon sementara tagihan yang
     * terbit berangka lain.
     *
     * Rumusnya diperbaiki 30 Des 2026, di Orcha lebih dulu: uang muka yang
     * sudah sebagian tertutup ditagih KEKURANGANNYA, bukan seluruh sisa
     * tagihan. Bentuk lama "sudah > 0 ? sisa : dp" benar selama satu-satunya
     * cara uang masuk adalah pelanggan membayar uang muka penuh — dan
     * titipan saldo mematahkannya: titipan dibayarkan lewat kanal 'saldo',
     * jadi ia menaikkan "sudah" tanpa pelanggan menekan apa pun. Pesanan
     * dengan uang muka Rp 500.000 yang terbantu titipan Rp 300.000 jadi
     * dibacakan Rp 700.000, padahal yang kurang Rp 200.000.
     *
     * null berarti "tidak bisa disebut angkanya", dan pemanggilnya wajib
     * diam soal angka alih-alih menebak.
     *
     * @param  array<string, mixed>  $tagihan  isi kunci `tagihan` dari Orcha
     */
    public function nominalUangMuka(array $tagihan): ?int
    {
        if (($tagihan['lunas'] ?? false) || ! isset($tagihan['dp'])) {
            return null;
        }

        $dp = (int) $tagihan['dp'];
        $sudah = (int) ($tagihan['sudah'] ?? 0);
        $sisa = (int) ($tagihan['sisa'] ?? $dp);

        // Uang mukanya sudah tertutup → yang tersisa memang pelunasannya.
        // Dibatasi sisa tagihan supaya angka yang dibacakan tidak pernah
        // lebih besar daripada yang Orcha sendiri mau terima.
        return min(max(0, $dp - $sudah), $sisa) ?: $sisa;
    }

    /** Uang mukanya sudah tertutup penuh? Menentukan KALIMAT, bukan angka. */
    public function uangMukaTertutup(array $tagihan): bool
    {
        return (int) ($tagihan['sudah'] ?? 0) >= (int) ($tagihan['dp'] ?? 0);
    }

    /**
     * Penanda jenis paket — open trip / private trip / study tour.
     *
     * Dipindah ke sini dari Blade daftar pendaftaran, 30 Des 2026, saat
     * pemilik proyek menanyakan apakah kode private trip juga "OT-".
     *
     * Jawabannya ya, dan itu benar: awalan `OT-` berarti "pendaftaran trip",
     * bukan "open trip". Jenisnya ditentukan KATEGORI PAKETNYA, dan kodenya
     * tidak pernah menyebutnya — juga tidak berubah saat pendaftaran dipindah
     * dari open trip ke private trip, karena kode itu sudah ada di email,
     * kwitansi, dan percakapan pelanggan.
     *
     * Akibatnya satu-satunya cara mengetahui jenisnya adalah MEMBACANYA di
     * layar, dan sebelum ini penandanya cuma ada di daftar. Yang membuka
     * halaman detail dari tautan atau dari jejak audit tidak pernah
     * melihatnya. Sekarang keduanya memakai tabel yang sama — tabel
     * terjemahan yang digandakan akan menyimpang begitu kategori keempat
     * lahir, dan yang menyimpang tidak bersuara.
     *
     * @param  array<string, mixed>  $paket  isi kunci `paket` dari Orcha
     * @return array{ikon: string, warna: string, label: string}|null
     */
    public function jenisPaket(array $paket): ?array
    {
        [$ikon, $warna] = match ($paket['kategori'] ?? null) {
            'private_trip' => ['bi-lock-fill', '#5b21b6'],
            'study_tour' => ['bi-mortarboard-fill', '#92400e'],
            'event_kantor' => ['bi-building-fill', '#1d4ed8'],
            'open_trip' => ['bi-people-fill', '#115e59'],
            default => [null, null],
        };

        if ($ikon === null) {
            return null;
        }

        /*
         | Labelnya dari Orcha, tidak diterjemahkan di sini. Tapi ia bisa
         | kosong pada bentuk lama, dan lencana tanpa tulisan cuma ikon yang
         | menggantung — jadi ada penggantinya, diturunkan dari kuncinya
         | sendiri supaya tetap benar untuk kategori yang belum ada di sini.
         */
        $label = trim((string) ($paket['kategori_label'] ?? ''));

        return [
            'ikon' => $ikon,
            'warna' => $warna,
            'label' => $label !== ''
                ? $label
                : ucwords(str_replace('_', ' ', (string) $paket['kategori'])),
        ];
    }

    /**
     * Kunci pengelompokan satu baris: nomor yang sudah dinormalkan Orcha.
     *
     * Dipakai Blade supaya pagarnya ditulis SEKALI. Blade yang menyalin
     * `$baris['titipan']['kunci'] ?? $baris['whatsapp']` di empat tempat
     * adalah empat tempat yang bisa menyimpang, dan yang menyimpang akan
     * mengelompokkan sebagian baris dengan aturan yang berbeda.
     *
     * @param  array<string, mixed>  $baris
     */
    public function kunciPemesan(array $baris): string
    {
        return (string) ($baris['titipan']['kunci'] ?? $baris['whatsapp'] ?? '');
    }

    /**
     * Kalimat "pemesan yang sama punya N pesanan di halaman ini".
     *
     * Kosong kalau cuma satu — kalimat yang menjelaskan hal yang tidak
     * sedang terjadi mengajari orang untuk melewati keterangan berikutnya.
     *
     * Hidup DI PHP, bukan di Blade. Berkas daftar pendaftaran sudah sebesar
     * itu, dan blok `@php` bentuk panjang di dalamnya MEMATAHKAN kompilasi
     * Blade — dicoba 29 Des 2026, galatnya "unexpected endif" di baris jauh
     * sesudahnya, dan seluruh wilayah komentar di sekitarnya ikut tergambar
     * mentah sebagai teks. Memanggil metode dari view tidak punya masalah
     * itu, dan sekalian bisa diuji tanpa merender apa pun.
     *
     * @param  array<string, int>  $perPemesan
     */
    public function titipanBersamaTeks(string $nomor, array $perPemesan): string
    {
        $berapa = (int) ($perPemesan[$nomor] ?? 1);

        if ($berapa <= 1) {
            return '';
        }

        return ' Pemesan yang sama punya '.$berapa.' pesanan di halaman ini,'
            .' dan semuanya menunjuk titipan YANG SAMA — jangan dijumlahkan.';
    }

    /**
     * Kalimat "pernah masuk Rp X, Rp Y sudah dipakai".
     *
     * Inilah yang hilang saat pemilik proyek menghitung tangan dan mendapat
     * angka lain daripada lencananya (29 Des 2026): lencana menyebut yang
     * MASIH bisa dipakai, sementara menjumlah baris titipan memberi seluruh
     * yang pernah masuk. Keduanya benar, dan tidak ada satu pun tempat yang
     * menyebutkan bedanya.
     *
     * Kosong kalau tidak ada yang pernah keluar: "pernah masuk" yang sama
     * persis dengan angka di lencananya membuat orang mencari bedanya, tidak
     * menemukan apa pun, lalu curiga salah satunya keliru — kebalikan dari
     * yang hendak diperbaiki kalimat ini.
     *
     * @param  array<string, mixed>  $titipan
     */
    public function riwayatTitipanTeks(array $titipan): string
    {
        $sisa = (int) ($titipan['nominal'] ?? 0);
        $pernah = (int) ($titipan['pernah'] ?? 0);
        $dipakai = (int) ($titipan['terpakai'] ?? 0);

        if ($pernah <= $sisa) {
            return '';
        }

        return ' Pernah masuk '.($titipan['pernah_teks'] ?? '')
            .($dipakai > 0 ? ', '.($titipan['terpakai_teks'] ?? '').' sudah dipakai' : '')
            .'.';
    }

    /**
     * DOKU hidup di server Orcha?
     *
     * Tombol yang pasti gagal lebih buruk daripada tombol yang tidak ada —
     * admin yang menekannya sambil berbicara di telepon mendapat galat yang
     * tidak bisa ia jelaskan kepada penyewa.
     *
     * Hidup DI TRAIT, bukan di satu layar: "Catat Sewa" dan halaman detail
     * sama-sama menawarkan bayar lewat DOKU, dan dua salinan pemeriksaan ini
     * adalah dua tempat yang bisa menyimpang. Sudah terjadi sekali — layar
     * Catat Sewa memeriksanya sejak awal, halaman detail tidak, dan tombol di
     * halaman detail terbit walau DOKU mati.
     *
     * Orcha tak terjangkau juga menjawab false, dan itu disengaja: tautan
     * bayarnya pun dibuat lewat Orcha, jadi tombolnya tetap pasti gagal.
     */
    public function dokuHidup(): bool
    {
        return (bool) ($this->rujukan('doku')['aktif'] ?? false);
    }

    /**
     * Tanggal yang dibaca ORANG.
     *
     * Dipulangkan apa adanya kalau tidak bisa diurai: pita peringatan yang
     * melempar kekecualian membuat SELURUH layar mati, dan yang hilang bukan
     * cuma peringatannya melainkan borang yang sedang diisi admin. Satu
     * tanggal berbentuk aneh jauh lebih murah daripada itu.
     *
     * Di trait karena dipakai lebih dari satu layar — "Catat Sewa" untuk
     * pita bentrok, halaman detail untuk jadwal cicilan. Dua salinan adalah
     * dua tanggal yang suatu hari berbeda bentuknya di layar yang sama
     * alurnya.
     */
    public function tanggalTerbaca(?string $waktu): string
    {
        if (! $waktu) {
            return '—';
        }

        try {
            return \Carbon\Carbon::parse($waktu)->locale('id')->translatedFormat('j M Y, H:i');
        } catch (\Throwable) {
            return $waktu;
        }
    }

    /**
     * Tanggal TANPA jamnya, untuk yang memang tidak punya jam.
     *
     * Jatuh tempo cicilan adalah tanggal, bukan saat. Dicetak lewat
     * tanggalTerbaca() ia jadi "23 Des 2026, 00:00" — dan jam nol yang
     * tidak pernah dimaksudkan siapa pun terbaca sebagai tenggat tengah
     * malam, lalu dibacakan begitu kepada penyewa.
     */
    public function tanggalSaja(?string $waktu): string
    {
        if (! $waktu) {
            return '—';
        }

        try {
            return \Carbon\Carbon::parse($waktu)->locale('id')->translatedFormat('j M Y');
        } catch (\Throwable) {
            return $waktu;
        }
    }

    /**
     * Channel DOKU yang dinyalakan di dasbor DOKU (VA bank mana saja, QRIS).
     *
     * Tidak disalin ke lemon: daftar yang basi di sini berarti admin
     * menjanjikan cara bayar yang halamannya sendiri tidak menawarkan.
     *
     * @return array<int, array<string, string>>
     */
    public function metodeDoku(): array
    {
        return $this->rujukan('doku')['metode'] ?? [];
    }

    /**
     * Ubah data di Orcha lalu tampilkan hasilnya lewat SweetAlert yang sama
     * dengan halaman lemon lain.
     */
    /**
     * @param  string  $metode  patch (bawaan), post, atau delete.
     *                          Ditambahkan supaya endpoint yang MEMBUAT atau
     *                          MENGHAPUS tidak perlu menyalin ulang penanganan
     *                          galat dan pelupaan simpanan di bawah ini — tiga
     *                          salinan berarti tiga tempat yang bisa lupa
     *                          melupakan simpanannya.
     */
    protected function kirimPerubahan(string $jalur, array $data, string $pesanSukses, string $metode = 'patch'): void
    {
        try {
            match ($metode) {
                'post' => $this->orcha()->kirim($jalur, $data),
                'delete' => $this->orcha()->hapus($jalur, $data),
                default => $this->orcha()->ubah($jalur, $data),
            };
            cache()->forget('orcha.perlu-ditindak');

            /*
             | Penanda di bilah samping dan lonceng ikut dilupakan.
             |
             | Angkanya disimpan semenit supaya tiap perpindahan halaman tidak
             | menembak Orcha lagi — tetapi begitu admin sendiri yang mengubah
             | sesuatu, simpanan itu berubah dari penghemat jadi pembohong:
             | dana yang baru saja ditandai terkirim tetap terhitung "belum
             | dikirim", dan admin mengira tekanannya tidak tersimpan.
             |
             | Dilupakan SEMUANYA, bukan yang kelihatan berhubungan saja: satu
             | perubahan status bisa menggeser lebih dari satu hitungan —
             | menyetujui pembatalan ikut membatalkan pesanannya.
             */
            \App\Support\HitunganOrcha::lupakanSemua();
            $this->dispatch('order-updated', message: $pesanSukses);
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Simpan data baru atau perubahan (boleh dengan gambar).
     *
     * Mengembalikan true bila tersimpan, supaya pemanggilnya tahu kapan boleh
     * menutup formulir atau berpindah halaman.
     *
     * @param  \Illuminate\Http\UploadedFile|null  $gambar
     */
    /**
     * Simpan data baru atau perubahan (boleh dengan gambar).
     *
     * Bila $tujuan diisi, pemberitahuan sukses ditampilkan DULU di halaman
     * ini, baru berpindah setelah popupnya menutup. Sebelumnya urutannya
     * terbalik — berpindah dulu lalu menitipkan pesan lewat sesi — dan
     * popupnya ikut terbuang saat isi halaman ditukar, jadi hanya sempat
     * terlihat sekejap tanpa teks.
     *
     * @param  \Illuminate\Http\UploadedFile|null  $gambar
     */
    /**
     * @param  string  $namaBerkas  nama medan berkasnya di sisi Orcha.
     *                              Bawaannya 'gambar' — yang menerima
     *                              berkas dengan nama lain ('bukti', mis.)
     *                              menyebutnya, dan tanpa itu Orcha menolak
     *                              dengan "bukti izin wajib diisi" untuk
     *                              berkas yang jelas-jelas terkirim.
     */
    protected function kirimData(string $jalur, array $data, string $pesanSukses, $gambar = null, ?string $tujuan = null, array $berkasLain = [], string $namaBerkas = 'gambar'): bool
    {
        try {
            $this->orcha()->kirim($jalur, $data, $gambar, $berkasLain, $namaBerkas);

            $tujuan
                ? $this->dispatch('orcha-sukses-pindah', message: $pesanSukses, url: $tujuan)
                : $this->dispatch('order-updated', message: $pesanSukses);

            return true;
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return false;
        }
    }

    protected function hapusData(string $jalur, string $pesanSukses): bool
    {
        try {
            $this->orcha()->hapus($jalur);
            $this->dispatch('order-updated', message: $pesanSukses);

            return true;
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return false;
        }
    }

    /**
     * Vendor rekanan yang bisa dipilih sebagai pemasok unit.
     *
     * Hasilnya DISARING jadi bentuk yang pasti: hanya baris berupa larik yang
     * punya id dan nama. Tanpa itu, balasan yang bentuknya berbeda — tiruan
     * Http::fake di uji, atau API yang berubah — membuat blade memanggil
     * $v['id'] pada sebuah angka dan seluruh halaman mati dengan "Trying to
     * access array offset on int". Borang armada tidak boleh jatuh hanya
     * karena daftar vendornya tidak bisa dibaca.
     *
     * Membawa rekam jejak sewa tiap vendor (`rekam_sewa=1`): berapa kali
     * dipakai, marginnya, terakhir kapan. Itu yang membedakan dua vendor yang
     * sama-sama bisa memasok Avanza dengan harga yang sama — tanpanya pemilih
     * ini cuma daftar nama, dan pilihannya jatuh pada yang paling atas.
     *
     * @return array<int, array{id: int, nama: string, jenis: ?string}>
     */
    protected function daftarVendorOrcha(): array
    {
        /*
         | `hanya_aktif` TIDAK dikirim, dan itu disengaja.
         |
         | Sebelumnya di sini ada `'aktif' => 1` dengan maksud menyembunyikan
         | vendor yang sudah tidak bekerja sama. Parameter itu tidak pernah
         | dibaca peladen — yang dibacanya `hanya_aktif` — jadi selama ini
         | tidak menyaring apa pun, dan kalau diperbaiki menjadi `hanya_aktif`
         | ia akan MERUSAK: pesanan lama yang vendornya kini nonaktif kehilangan
         | opsinya dari <select>, peramban jatuh ke "belum ditentukan", dan
         | menyimpan borangnya MENGHAPUS vendor yang sebenarnya memasok unit
         | itu. Daftarnya dimuat utuh; yang nonaktif dilumpuhkan di borang,
         | kecuali yang memang sedang terpasang.
         */
        /*
         | /vendor-sewa, BUKAN /vendor. Vendor sewa disendirikan dari vendor
         | RAB 22 Des 2026 atas permintaan pemilik proyek; daftar lama memuat
         | katering, tiket masuk, dan asuransi yang tidak akan pernah memasok
         | satu unit pun.
         |
         | `rekam_sewa` tidak lagi dikirim: di endpoint baru rekam jejaknya
         | SELALU ikut, karena di sanalah ia jadi isi layar dan bukan
         | tambahan.
         */
        $balasan = $this->muat('/vendor-sewa', ['per_halaman' => 200]);

        return collect($balasan['data'] ?? [])
            ->filter(fn ($baris) => is_array($baris) && isset($baris['id'], $baris['nama']))
            ->map(fn ($baris) => [
                'id' => (int) $baris['id'],
                'nama' => (string) $baris['nama'],
                /*
                 | `jenis` tidak ikut pindah ke tbl_vendor_sewa, dan tidak
                 | perlu: ia dulu menyebut macam usaha (katering, tiket,
                 | armada) karena satu daftar memuat belasan macam. Di daftar
                 | vendor sewa semuanya pemilik armada, jadi kolom itu tidak
                 | membedakan apa pun. Yang berguna di sini wilayah
                 | layanannya.
                 */
                'provinsi' => $baris['provinsi'] ?? null,
                // Berapa unit yang terdaftar padanya. Nol berarti ia tidak
                // akan pernah muncul di pilihan vendor pesanan mana pun —
                // keterangan yang menjelaskan kenapa, bukan sekadar angka.
                'unit' => isset($baris['jumlah_unit']) ? (int) $baris['jumlah_unit'] : null,
                /*
                 | Nonaktif hanya kalau peladen benar-benar bilang begitu.
                 | Kunci yang hilang berarti "tidak tahu", dan menebaknya
                 | sebagai nonaktif akan melumpuhkan seluruh daftar pada
                 | peladen versi lama yang belum mengirim kunci ini.
                 */
                'aktif' => ! array_key_exists('aktif', $baris) || (bool) $baris['aktif'],
                'pesanan' => isset($baris['sewa_pesanan']) ? (int) $baris['sewa_pesanan'] : null,
                'margin' => isset($baris['sewa_margin_persen']) ? (float) $baris['sewa_margin_persen'] : null,
                'terakhir' => $baris['sewa_terakhir'] ?? null,
            ])
            /*
             | Urut nama saja. Dulu vendor berjenis "Armada" didahulukan
             | karena daftarnya bercampur dengan katering dan tiket; sesudah
             | dipisah, seluruh isinya pemilik armada dan pengurutan itu tidak
             | membedakan apa pun — ia cuma membuat urutannya tampak acak bagi
             | yang membaca.
             */
            ->sortBy(fn ($v) => mb_strtolower($v['nama']))
            ->values()
            ->all();
    }
}
