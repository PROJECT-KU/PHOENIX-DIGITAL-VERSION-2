<?php

namespace App\Livewire\Pages\Admin\Orcha\Pendaftaran;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\IsianRupiah;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Livewire\Pages\Admin\Orcha\Concerns\MembacaDaftarPeserta;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Mendaftarkan rombongan private trip dan study tour.
 *
 * Keduanya tidak pernah mendaftar lewat website, dan itu bukan kekurangan
 * melainkan bentuk jualannya: harganya dirundingkan, jumlah pesertanya berubah
 * sampai menit terakhir, dan seluruh percakapannya terjadi di WhatsApp.
 *
 * Tetapi begitu disepakati, rombongannya HARUS masuk sistem. Tanpa itu ia
 * tidak punya kode pemesanan, tidak bisa mengisi riwayat kesehatan, tidak
 * masuk manifes tour leader, dan tidak terhitung di laporan keuntungan —
 * empat hal yang baru terasa hilang justru saat rombongannya sudah berkumpul.
 *
 * Layar ini berakhir pada satu hal yang bisa langsung dikirim: kode pemesanan
 * beserta tautan riwayat kesehatannya, sudah tersusun jadi pesan WhatsApp.
 * Menyalinnya sendiri berarti admin mengetik ulang kode enam huruf acak, dan
 * kode yang salah satu huruf membawa panitia ke halaman yang menolaknya.
 */
class OrchaDaftarkanRombongan extends Component
{
    use IsianRupiah, MemanggilOrcha, MembacaDaftarPeserta, WithFileUploads;

    public string $paketId = '';

    /**
     * Rombongan mana yang diikuti — bukan sekadar paketnya.
     *
     * Tanpa ini, Orcha menaruh rombongan di keberangkatan TERDEKAT milik
     * paketnya. Pada paket yang dijual untuk tiga tanggal, rombongan yang
     * sudah sepakat 11–13 Desember lewat WhatsApp tercatat di 27–29 November
     * — dan tanggal yang salah itu mengalir ke kuota, batas pelunasan, dan
     * surat konfirmasinya. Tidak ada satu pun galat; yang salah cuma
     * tanggalnya, dan itu baru ketahuan di hari keberangkatan.
     */
    public string $keberangkatanId = '';

    /**
     * RAB yang jadi SUMBER ANGKA rombongan ini.
     *
     * Sampai sekarang harga, modal, dan biaya tetapnya diketik tangan di
     * layar ini — padahal ketiganya sudah dihitung baris per baris di RAB.
     * Dua sumber untuk angka yang sama, dan yang terbaca laporan keuntungan
     * adalah yang diketik, bukan yang disepakati pelanggan.
     *
     * Akibat kedua lebih sunyi: tanpa RAB-nya tertaut, rombongan ini tidak
     * pernah muncul di Rekap Pengeluaran, Tunggakan, maupun Keuangan Trip.
     * Tripnya jalan, uang vendornya keluar, dan tidak satu pun layar
     * keuangan tahu ia ada.
     */
    public string $rabId = '';

    /**
     * Pernyataan sadar bahwa rombongan ini memang tidak punya RAB.
     *
     * Bukan jalan pintas: study tour yang disepakati di telepon kadang
     * memang belum punya rencana anggaran, dan menolaknya sama sekali
     * berarti rombongannya kembali dicatat di kertas. Tetapi ia harus
     * DISEBUT — pola yang sama dengan abaikan_impas di Orcha — supaya
     * "kenapa trip ini tidak ada di Keuangan Trip?" punya jawaban.
     */
    public bool $tanpaRab = false;

    /** Isi RAB yang sedang dipilih; dipakai layar menampilkan angkanya. */
    public array $rabTerpilih = [];

    public string $nama = '';

    public string $whatsapp = '';

    public string $email = '';

    public $jumlahPeserta = 1;

    /**
     * Guru pendamping yang ikut berangkat tanpa dibayar.
     *
     * Dua angka yang memang berbeda: jumlah peserta menjawab berapa orang
     * BERANGKAT — kursi bus, manifes, riwayat kesehatan — dan angka ini
     * menjawab berapa di antaranya TIDAK DITAGIH.
     *
     * Sebelum ada kolomnya, satu-satunya cara menyatakannya adalah menurunkan
     * jumlah peserta, dan gurunya lalu hilang dari ketiga hal di atas.
     */
    public $pendampingGratis = 0;

    /**
     * Bentuk bertitik yang tampil di layar; angkanya diambil saat menyimpan.
     *
     * Memakai pola yang sudah dipakai formulir Paket Wisata — trait
     * IsianRupiah plus kelas .orcha-rupiah yang menaruh "Rp" DI DALAM
     * isiannya. Sebelumnya layar ini memasang kotak "Rp" terpisah bergaya
     * Bootstrap dan angkanya tanpa pemisah ribuan: 140000000 di layar, dan
     * yang membacanya harus menghitung nolnya dengan jari.
     */
    public string $hargaJual = '';

    public string $hargaModal = '';

    /**
     * Biaya yang TIDAK ikut bertambah saat pesertanya bertambah.
     *
     * Carter bus, guide, sopir, tol. Punya kolomnya sendiri karena memaksanya
     * masuk ke "modal per orang" menuntut admin membagi sendiri tiap kali —
     * dan yang benar-benar terjadi adalah ia memakai ulang angka rombongan
     * sebelumnya, lalu rombongan bertiga dilaporkan untung besar padahal satu
     * busnya saja lebih mahal daripada seluruh omzetnya.
     */
    public string $biayaTetap = '';

    public string $titikJemput = '';

    public string $catatan = '';

    /** @var array<int, array{nama: string, titik_jemput: string}> */
    public array $peserta = [];

    /** Hasil pendaftaran; terisi berarti layarnya sudah berpindah ke serah terima. */
    public array $hasil = [];

    /**
     * Tanggal yang diklik di Kalender Kegiatan, lewat ?tanggal=YYYY-MM-DD.
     *
     * Bukan isian borang — tidak pernah ditampilkan, dan tidak ikut disimpan.
     * Tugasnya cuma satu: memilihkan rombongan yang berangkat di tanggal itu.
     */
    #[\Livewire\Attributes\Url(as: 'tanggal', except: '')]
    public string $tanggalDiklik = '';

    public function mount(): void
    {
        $this->peserta = [['nama' => '', 'titik_jemput' => '']];

        $this->pilihkanDariTanggal();
    }

    /**
     * Memilihkan paket dan rombongan dari tanggal yang diklik di kalender.
     *
     * Hanya bila TEPAT SATU rombongan aktif berangkat di tanggal itu.
     *
     * Dua rombongan di tanggal yang sama bukan hal aneh — satu bus ke Bromo
     * dan satu ke Dieng berangkat Sabtu yang sama. Menebak salah satunya
     * berarti rombongan baru tercatat di perjalanan yang salah, dan tanggal
     * yang salah itu mengalir ke kuota, batas pelunasan, serta surat
     * konfirmasinya tanpa satu pun galat. Lebih baik admin memilih sendiri.
     *
     * Yang sudah TIDAK AKTIF tidak ikut dipilihkan: kalau tanggalnya sudah
     * ditutup, keputusan membukanya kembali harus disengaja, bukan efek
     * samping dari mengklik kotak di kalender.
     */
    private function pilihkanDariTanggal(): void
    {
        if ($this->tanggalDiklik === '') {
            return;
        }

        $cocok = [];

        foreach ($this->rujukan('paket_wisata') as $paket) {
            foreach ($paket['keberangkatan'] ?? [] as $k) {
                if (($k['tanggal_berangkat'] ?? null) === $this->tanggalDiklik && ($k['aktif'] ?? false)) {
                    $cocok[] = ['paket' => (string) $paket['id'], 'keberangkatan' => (string) $k['id']];
                }
            }
        }

        if (count($cocok) !== 1) {
            return;
        }

        $this->paketId = $cocok[0]['paket'];
        $this->keberangkatanId = $cocok[0]['keberangkatan'];
    }

    /*
     | Diformat ulang saat isiannya ditinggalkan, bukan saat diketik.
     |
     | Memformat tiap ketukan membuat kursor melompat ke ujung setiap kali
     | pemisah ribuan bertambah — dan yang membetulkan satu digit di tengah
     | angka harus mengetik ulang seluruhnya.
     */
    public function updatedHargaJual(): void
    {
        $this->hargaJual = $this->keRupiah($this->angkaDari($this->hargaJual));
    }

    public function updatedHargaModal(): void
    {
        $this->hargaModal = $this->keRupiah($this->angkaDari($this->hargaModal));
    }

    public function updatedBiayaTetap(): void
    {
        $this->biayaTetap = $this->keRupiah($this->angkaDari($this->biayaTetap));
    }

    /**
     * Modal sesungguhnya per kepala — biaya tetap sudah dibagi rata.
     *
     * Ditampilkan hidup selagi admin mengetik, karena inilah angka yang
     * menentukan apakah harganya masuk akal. Rombongan bertiga dengan carter
     * Rp 3.000.000 menanggung sejuta per kepala di luar biaya per orangnya,
     * dan tanpa baris ini angka itu tidak muncul di mana pun sampai laporan
     * keuntungan dibuka berbulan-bulan kemudian.
     */
    public function modalPerKepala(): int
    {
        $orang = max(1, (int) $this->jumlahPeserta);

        return (int) round(
            ($this->angkaDari($this->hargaModal) * $orang + $this->angkaDari($this->biayaTetap)) / $orang
        );
    }

    /** Untung yang diperkirakan dari angka yang sedang diketik. */
    public function perkiraanUntung(): int
    {
        return $this->totalTagihan()
            - $this->angkaDari($this->hargaModal) * max(1, (int) $this->jumlahPeserta)
            - $this->angkaDari($this->biayaTetap);
    }

    /** Total yang benar-benar ditagihkan, dipakai layar sebagai ringkasan. */
    public function totalTagihan(): int
    {
        $ditagih = max(0, (int) $this->jumlahPeserta - (int) ($this->pendampingGratis ?: 0));

        return $this->angkaDari($this->hargaJual) * $ditagih;
    }

    public function tambahBaris(): void
    {
        $this->peserta[] = ['nama' => '', 'titik_jemput' => ''];
    }

    public function hapusBaris(int $nomor): void
    {
        unset($this->peserta[$nomor]);
        $this->peserta = array_values($this->peserta);

        if ($this->peserta === []) {
            $this->peserta = [['nama' => '', 'titik_jemput' => '']];
        }
    }

    /**
     * Menempelkan daftar nama dari WhatsApp atau berkas panitia.
     *
     * Daftar peserta study tour datang sebagai satu blok teks — satu nama per
     * baris, kadang bernomor. Mengetiknya ulang satu per satu untuk empat
     * puluh siswa adalah pekerjaan yang membuat layar ini tidak dipakai sama
     * sekali, dan rombongannya kembali dicatat di kertas.
     */
    public function tempel(string $teks): void
    {
        $this->pakaiDaftar($this->uraikanTempelan($teks));
    }

    /**
     * Berkas Excel/CSV panitia.
     *
     * Daftar study tour biasanya sudah berbentuk berkas sejak awal — dikirim
     * panitia sebagai lampiran, bukan diketik di badan pesan. Menyuruh admin
     * membukanya lalu menyalin isinya ke kotak tempelan hanya memindahkan
     * pekerjaan, dan pada empat puluh baris pekerjaan itu cukup melelahkan
     * untuk akhirnya dilewati.
     */
    public $berkasPeserta;

    public function updatedBerkasPeserta(): void
    {
        $this->validate([
            'berkasPeserta' => 'file|mimes:xlsx,xls,csv,txt|max:2048',
        ], [
            'keberangkatanId.required' => 'Paket ini punya beberapa tanggal — pilih dulu rombongan yang disepakati.',
        ], ['berkasPeserta' => 'berkas peserta']);

        $baris = $this->bacaBerkasPeserta($this->berkasPeserta);
        $this->berkasPeserta = null;

        if ($baris === null) {
            $this->dispatch('toast-error',
                message: 'Berkas itu tidak bisa dibaca. Coba simpan ulang sebagai CSV.');

            return;
        }

        if ($baris === []) {
            $this->dispatch('toast-error', message: 'Tidak ada nama yang terbaca di berkas itu.');

            return;
        }

        $this->pakaiDaftar($baris);
    }

    /**
     * Memakai hasil uraian sebagai daftar peserta.
     *
     * @param  array<int, array<string, mixed>>  $baris
     */
    private function pakaiDaftar(array $baris): void
    {
        if ($baris === []) {
            return;
        }

        $this->peserta = collect($baris)
            ->map(fn ($satu) => [
                'nama' => $satu['nama'],
                // Titik jemput utama dipakai hanya bila barisnya sendiri tidak
                // menyebutkannya. Rombongan sekolah berangkat dari satu titik,
                // tetapi sebagian daftar memang menyebut titik per orang.
                'titik_jemput' => $satu['titik_jemput'] !== '' ? $satu['titik_jemput'] : $this->titikJemput,
            ])
            ->all();

        /*
         | Jumlah pesertanya ikut menyesuaikan.
         |
         | Angka itulah yang mengalikan harga jadi tagihan. Membiarkannya
         | tertinggal di angka lama setelah empat puluh nama ditempel berarti
         | rombongan empat puluh orang ditagih untuk satu orang — dan yang
         | menemukannya nanti bukan kita.
         */
        $this->jumlahPeserta = count($this->peserta);
    }

    /**
     * Daftar RAB yang siap dipakai — disetujui dan belum dipakai siapa pun.
     *
     * Disimpan sebentar di cache, BUKAN di properti publik: 200 baris berisi
     * lima belas medan akan ikut bolak-balik di tiap permintaan Livewire,
     * dan isian nama peserta jadi terasa berat justru di rombongan besar
     * yang paling butuh layar ini.
     *
     * Kegagalannya TIDAK disimpan — pola yang sama dengan rujukan(): jawaban
     * kosong dari Orcha yang sedang bermasalah akan membuat pemilihnya
     * tampak kosong satu menit penuh, dan admin membacanya sebagai "tidak
     * ada RAB yang disetujui" lalu memilih "tanpa RAB".
     *
     * @return array<int, array<string, mixed>>
     */
    public function pilihanRab(): array
    {
        if ($this->rabMuat !== null) {
            return $this->rabMuat;
        }

        $tersimpan = cache()->get('orcha.rab.siap-pendaftaran');

        if (is_array($tersimpan) && $tersimpan !== []) {
            return $this->rabMuat = $tersimpan;
        }

        try {
            $daftar = $this->orcha()->ambil('/rab/siap-pendaftaran')['data'] ?? [];
        } catch (OrchaTidakTerjangkau) {
            return $this->rabMuat = [];
        }

        if ($daftar !== []) {
            cache()->put('orcha.rab.siap-pendaftaran', $daftar, now()->addSeconds(60));
        }

        return $this->rabMuat = $daftar;
    }

    /** Dimuat sekali per permintaan; private supaya tidak ikut diserialkan. */
    private ?array $rabMuat = null;

    /**
     * Angka dan identitas pemesan MENYUSUL dari RAB yang dipilih.
     *
     * Yang disalin bukan kenyamanan: harga per orang di RAB hanya sah untuk
     * jumlah kepala yang dipakai menghitungnya, jadi Orcha menolak kiriman
     * yang jumlahnya berbeda. Mengisinya sendiri berarti admin diminta
     * menyalin empat angka tanpa salah satu pun keliru, lalu ditolak dengan
     * pesan yang tidak menyebut angka mana yang salah.
     *
     * Nama pemesan dan nomornya TIDAK ditimpa bila sudah diketik: yang
     * tercatat di RAB kadang nama sekolahnya, sedangkan yang memegang
     * telepon panitianya.
     */
    public function updatedRabId(): void
    {
        $this->rabTerpilih = collect($this->pilihanRab())
            ->firstWhere('id', (int) $this->rabId) ?? [];

        if ($this->rabTerpilih === []) {
            return;
        }

        $r = $this->rabTerpilih;

        $this->tanpaRab = false;

        // Paketnya menyusul HANYA bila RAB-nya memang sudah punya. RAB
        // private trip biasanya belum — paketnya dibuat belakangan sebagai
        // wadah supaya pendaftarannya punya tempat.
        if (! empty($r['travel_package_id'])) {
            $this->paketId = (string) $r['travel_package_id'];
            $this->updatedPaketId();
        }

        $this->jumlahPeserta = (int) ($r['jumlah_peserta'] ?? 1);
        $this->hargaJual = $this->keRupiah((int) ($r['harga_jual'] ?? 0));
        $this->hargaModal = $this->keRupiah((int) ($r['harga_modal'] ?? 0));
        $this->biayaTetap = $this->keRupiah((int) ($r['biaya_tetap'] ?? 0));

        $this->nama = $this->nama ?: (string) ($r['nama_pelanggan'] ?? '');
        $this->whatsapp = $this->whatsapp ?: (string) ($r['whatsapp'] ?? '');
        $this->email = $this->email ?: (string) ($r['email'] ?? '');

        $this->resetValidation(['rabId', 'jumlahPeserta', 'paketId']);
    }

    /** Melepas RAB-nya; angka yang tersalin DIBIARKAN supaya tidak hilang. */
    public function lepasRab(): void
    {
        $this->rabId = '';
        $this->rabTerpilih = [];
        $this->resetValidation('rabId');
    }

    public function updatedTanpaRab(): void
    {
        if ($this->tanpaRab) {
            $this->lepasRab();
        }
    }

    /**
     * RAB di belakang paket yang sedang dipilih, menurut rujukan.
     *
     * Menjawab pertanyaan yang berbeda dari pilihanRab(): bukan "RAB mana
     * yang mau dipakai rombongan ini", melainkan "paket ini sendiri lahir
     * dari rencana anggaran atau diketik langsung di borang paket". Paket
     * yang diketik langsung tidak punya angka modal yang bisa ditelusuri ke
     * mana pun, dan itu keadaan yang harus bisa dikatakan layar dengan
     * terang — bukan dibiarkan terbaca sebagai normal.
     *
     * @return array<string, mixed>
     */
    public function rabPaket(): array
    {
        if ($this->paketId === '') {
            return [];
        }

        $paket = collect($this->rujukan('paket_wisata'))
            ->firstWhere('id', (int) $this->paketId);

        return $paket['rab'] ?? [];
    }

    /**
     * Rombongan yang bisa dipilih untuk paket yang sedang dipilih.
     *
     * Yang sudah DITUTUP ikut ditawarkan: admin kerap memasukkan rombongan
     * yang kesepakatannya terjadi sebelum tanggalnya ditutup, dan menolaknya
     * di sini berarti ia terpaksa membuka tanggalnya kembali untuk umum.
     *
     * @return array<int, array<string, mixed>>
     */
    public function keberangkatanPaket(): array
    {
        if ($this->paketId === '') {
            return [];
        }

        $paket = collect($this->rujukan('paket_wisata'))
            ->firstWhere('id', (int) $this->paketId);

        return $paket['keberangkatan'] ?? [];
    }

    /**
     * Pilihan yang tertinggal dari paket sebelumnya DIBUANG.
     *
     * Tanpa ini, mengganti paket meninggalkan id rombongan milik paket lama —
     * dan Orcha menolaknya dengan "bukan milik paket ini", galat yang tidak
     * ada hubungannya dengan apa yang baru saja dilakukan admin.
     */
    public function updatedPaketId(): void
    {
        $daftar = $this->keberangkatanPaket();

        $masih = collect($daftar)->contains(fn ($k) => (string) $k['id'] === $this->keberangkatanId);

        // Terisi sendiri bila memang cuma satu: memilih dari daftar berisi
        // satu pilihan adalah pekerjaan yang tidak menambah apa pun.
        $this->keberangkatanId = match (true) {
            $masih => $this->keberangkatanId,
            count($daftar) === 1 => (string) $daftar[0]['id'],
            default => '',
        };
    }

    public function simpan(): void
    {
        /*
         | Tanggalnya WAJIB dipilih bila paketnya punya lebih dari satu.
         |
         | Dibiarkan kosong, Orcha menaruh rombongan ini di keberangkatan
         | terdekat — pilihan yang kelihatan masuk akal dan karena itu tidak
         | pernah dipertanyakan siapa pun.
         */
        $banyakTanggal = count($this->keberangkatanPaket()) > 1;

        /*
         | RAB-nya wajib dipilih, ATAU ketiadaannya dinyatakan.
         |
         | Ditahan di sini — sebelum satu pun baris dibuat — karena yang
         | hilang kalau dilewatkan tidak kelihatan sampai berbulan kemudian:
         | rombongannya tetap dapat kode pemesanan, tetap bisa mengisi
         | riwayat kesehatan, tetap masuk manifes. Yang tidak ada cuma
         | dirinya di seluruh layar keuangan, dan tidak ada satu pun pesan
         | yang pernah mengatakannya.
         */
        if ($this->rabId === '' && ! $this->tanpaRab) {
            $this->addError('rabId',
                'Pilih RAB yang sudah disetujui untuk rombongan ini. Kalau rombongannya memang '
                .'belum punya RAB, centang dulu pernyataannya di bawah pemilih.');

            return;
        }

        $this->validate([
            'paketId' => 'required',
            'keberangkatanId' => $banyakTanggal ? 'required' : 'nullable',
            'nama' => 'required|string|min:3|max:120',
            'whatsapp' => 'required|string|min:8|max:32',
            'email' => 'nullable|email|max:150',
            'jumlahPeserta' => 'required|integer|min:1|max:200',
            // Rombongan yang seluruhnya gratis berarti tidak ada yang membayar
            // apa pun — itu bukan pendaftaran melainkan salah ketik.
            'pendampingGratis' => 'nullable|integer|min:0|lt:jumlahPeserta',
            // Bentuknya bertitik, jadi yang divalidasi angkanya — bukan
            // teksnya, yang tidak akan pernah lolos aturan numeric.
            'hargaJual' => 'nullable|string|max:20',
            'hargaModal' => 'nullable|string|max:20',
            'biayaTetap' => 'nullable|string|max:20',
            'peserta.*.nama' => 'nullable|string|max:120',
        ], [], [
            'paketId' => 'paket',
            'keberangkatanId' => 'tanggal keberangkatan',
            'nama' => 'nama pemesan',
            'whatsapp' => 'nomor WhatsApp',
            'jumlahPeserta' => 'jumlah peserta',
            'pendampingGratis' => 'pendamping gratis',
            'hargaJual' => 'harga per orang',
            'hargaModal' => 'modal per orang',
            'biayaTetap' => 'biaya tetap rombongan',
        ]);

        $isi = collect($this->peserta)
            ->filter(fn ($baris) => trim($baris['nama'] ?? '') !== '')
            ->map(fn ($baris) => [
                'nama' => trim($baris['nama']),
                'titik_jemput' => trim($baris['titik_jemput'] ?? '') ?: null,
            ])
            ->values()
            ->all();

        /*
         | Nama yang lebih banyak daripada jumlah peserta DITAHAN di sini.
         |
         | Orcha menerima keduanya apa adanya — ia tidak berhak menebak mana
         | yang benar. Tetapi selisihnya hampir selalu berarti admin menempel
         | daftar lalu lupa menyesuaikan angkanya, dan akibatnya tagihan yang
         | tidak sesuai dengan orang yang berangkat. Ditahan di sini, sebelum
         | siapa pun menerima kode pemesanan yang salah.
         */
        if (count($isi) > (int) $this->jumlahPeserta) {
            $this->addError('jumlahPeserta',
                'Ada '.count($isi).' nama peserta tetapi jumlahnya diisi '.$this->jumlahPeserta
                .'. Samakan dulu — angka inilah yang mengalikan harga jadi tagihan.');

            return;
        }

        try {
            $hasil = $this->orcha()->kirim('/pendaftaran', array_filter([
                'travel_package_id' => (int) $this->paketId,
                'keberangkatan_id' => $this->keberangkatanId !== '' ? (int) $this->keberangkatanId : null,
                'rab_id' => $this->rabId !== '' ? (int) $this->rabId : null,
                'nama' => $this->nama,
                'whatsapp' => $this->whatsapp,
                'email' => $this->email ?: null,
                'jumlah_peserta' => (int) $this->jumlahPeserta,
                'pendamping_gratis' => (int) ($this->pendampingGratis ?: 0),
                'peserta' => $isi,
                'titik_jemput' => $this->titikJemput ?: null,
                'catatan' => $this->catatan ?: null,
                'harga_jual' => $this->hargaJual !== '' ? $this->angkaDari($this->hargaJual) : null,
                'harga_modal' => $this->hargaModal !== '' ? $this->angkaDari($this->hargaModal) : null,
                'biaya_tetap' => $this->angkaDari($this->biayaTetap),
            ], fn ($nilai) => $nilai !== null));

            $this->hasil = $hasil['data'] ?? [];

            $this->dispatch('order-updated', message: 'Rombongan terdaftar dengan kode '
                .($this->hasil['kode'] ?? '').'.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /** Mengosongkan layar untuk rombongan berikutnya. */
    public function lagi(): void
    {
        // berkasPeserta ikut dikosongkan: berkas yang tertinggal akan terbaca
        // lagi saat Livewire menggambar ulang, dan daftar rombongan sebelumnya
        // muncul di rombongan berikutnya.
        $this->reset(['paketId', 'keberangkatanId', 'nama', 'whatsapp', 'email', 'jumlahPeserta',
            'pendampingGratis', 'hargaJual', 'hargaModal', 'biayaTetap', 'titikJemput', 'catatan',
            'berkasPeserta', 'hasil', 'rabId', 'rabTerpilih', 'tanpaRab']);

        /*
         | Daftar RAB-nya dibuang dari cache, bukan dipakai ulang.
         |
         | RAB yang baru saja terpakai rombongan sebelumnya masih ada di
         | salinan satu menitan itu — dan rombongan berikutnya akan
         | menawarkannya lagi, lalu ditolak Orcha dengan "sudah dipakai
         | pendaftaran". Penolakan yang benar, tetapi muncul setelah seluruh
         | daftar peserta diketik ulang.
         */
        cache()->forget('orcha.rab.siap-pendaftaran');
        $this->rabMuat = null;

        $this->jumlahPeserta = 1;
        $this->pendampingGratis = 0;
        $this->peserta = [['nama' => '', 'titik_jemput' => '']];
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.pages.admin.orcha.pendaftaran.daftarkan', [
            'pilihanPaket' => $this->rujukan('paket_wisata'),
            'pilihanRab' => $this->pilihanRab(),
            'rabPaket' => $this->rabPaket(),
        ])->layout('livewire.layout.templateindex');
    }
}
