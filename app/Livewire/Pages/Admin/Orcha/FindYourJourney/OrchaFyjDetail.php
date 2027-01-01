<?php

namespace App\Livewire\Pages\Admin\Orcha\FindYourJourney;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;

/**
 * Satu peserta kuis "Find Your Journey".
 *
 * Kenapa ada layar ini, padahal daftarnya sudah memuat semua kolomnya?
 *
 * Karena yang paling berguna justru TIDAK muat di baris tabel. Jawaban kuis
 * tersimpan sebagai lima huruf — "EFKTE" — dan huruf itu tidak pernah
 * ditampilkan di mana pun; sedangkan kalimat yang dipilih peserta ("Pantai dan
 * pulau eksotis", "Keluarga") adalah satu-satunya hal yang benar-benar
 * diketahui tentang apa yang ia cari. Staf yang menelepon membuka daftar,
 * melihat nama dan nomor, lalu menelepon tanpa bahan apa pun untuk memulai
 * pembicaraan.
 *
 * Jawaban pesertanya TIDAK BISA diubah di sini, dan itu tetap disengaja: data
 * itu datang dari pengunjung, bukan dari kami, dan mengubahnya berarti
 * menghapus apa yang sungguh ia jawab.
 *
 * Yang BOLEH ditulis di sini hanya pekerjaan kami sendiri atas prospek ini —
 * tanda sudah dihubungi dan catatan telepon. Dulu halaman ini murni membaca,
 * dan akibatnya terukur: tidak ada satu pun tempat untuk mencatat bahwa orang
 * ini sudah ditelepon, jadi orang yang sama ditelepon berkali-kali oleh staf
 * yang berbeda sementara yang lain tidak pernah ditelepon sama sekali.
 */
class OrchaFyjDetail extends Component
{
    use MemanggilOrcha;

    /**
     * Kode voucher peserta.
     *
     * Dikunci voucher, bukan id baris: voucher itulah yang ada di tangan
     * peserta dan di layar hasil yang difotonya, jadi ia satu-satunya penanda
     * yang bisa dibacakan lewat telepon. Alamat halaman ini pun lalu bisa
     * ditebak dari kode yang disebut peserta.
     */
    public string $voucher = '';

    public function mount(string $voucher): void
    {
        $this->voucher = $voucher;
    }

    /**
     * Nomor WhatsApp jadi tautan wa.me.
     *
     * 0 di depan diganti 62 karena wa.me menolak nomor berformat lokal —
     * diam-diam: tautannya terbuka, lalu WhatsApp berkata nomornya tidak
     * terdaftar, dan staf menyimpulkan pesertanya memberi nomor palsu.
     */
    public function tautanWa(?string $nomor): string
    {
        $angka = preg_replace('/\D/', '', (string) $nomor);

        if ($angka === '' || $angka === null) {
            return '';
        }

        return 'https://wa.me/'.preg_replace('/^0/', '62', $angka);
    }

    /**
     * Kecenderungan tiap tipe pelancong, dihitung dari huruf jawabannya.
     *
     * Berguna justru ketika hasilnya TIDAK bulat. Peserta yang menjawab
     * 3 Penjelajah dan 2 Penjaga Kenangan tetap diberi label "The Explorer"
     * di layar hasil, padahal separuh jawabannya mengarah ke trip keluarga —
     * dan itu persis yang perlu diketahui orang yang menawarinya paket.
     *
     * Yang teratas ditandai `dominan` HANYA kalau jumlahnya benar-benar
     * melebihi yang berikutnya. Pada hasil seri 2–2–1, menandai salah satu
     * sebagai "yang dipakai" adalah kebohongan kecil yang mahal: staf
     * menawarkan paket menurut tipe yang sebetulnya tidak menang.
     *
     * @param  array<int, array<string, mixed>>  $rinci
     * @return array<int, array{tipe: string, nama: string, jumlah: int, persen: int, dominan: bool}>
     */
    public function kecenderungan(array $rinci): array
    {
        if ($rinci === []) {
            return [];
        }

        $jumlah = [];
        $nama = [];

        foreach ($rinci as $baris) {
            $t = (string) ($baris['tipe'] ?? '');

            if ($t === '') {
                continue;
            }

            $jumlah[$t] = ($jumlah[$t] ?? 0) + 1;
            $nama[$t] = $baris['tipe_nama'] ?? $t;
        }

        if ($jumlah === []) {
            return [];
        }

        $total = array_sum($jumlah);
        arsort($jumlah);

        $nilai = array_values($jumlah);
        $menang = ($nilai[0] ?? 0) > ($nilai[1] ?? 0);

        $keluar = [];

        foreach ($jumlah as $tipe => $n) {
            $keluar[] = [
                'tipe' => $tipe,
                'nama' => $nama[$tipe],
                'jumlah' => $n,
                'persen' => (int) round($n / $total * 100),
                'dominan' => $keluar === [] && $menang,
            ];
        }

        return $keluar;
    }

    /**
     * Catatan yang sedang diketik; null = panelnya tertutup.
     *
     * Satu properti, bukan satu per peserta: layar ini cuma punya satu orang.
     */
    public bool $catatBuka = false;

    public string $catatTeks = '';

    public function bukaCatatan(?string $teks = null): void
    {
        $this->catatBuka = true;
        $this->catatTeks = (string) $teks;
        $this->resetValidation();
    }

    public function tutupCatatan(): void
    {
        $this->catatBuka = false;
        $this->catatTeks = '';
    }

    public function simpanCatatan(): void
    {
        $this->validate(['catatTeks' => 'nullable|string|max:2000']);

        /*
         | Teksnya DISALIN sebelum panelnya ditutup — cacat yang sudah pernah
         | lolos di Daftar Tunggu: tutupCatatan() mengosongkan $catatTeks,
         | jadi membacanya sesudah itu mengirimkan catatan KOSONG. Tiap
         | penyimpanan menghapus apa yang baru saja diketik, tanpa galat.
         */
        $teks = $this->catatTeks;

        $this->tutupCatatan();

        $this->kirimPerubahan(
            "/find-your-journey/peserta/{$this->voucher}/catatan",
            ['catatan' => $teks],
            'Catatan tersimpan.',
        );
    }

    /**
     * Panel "catat panggilan": hasilnya, janji menelepon lagi, catatannya.
     *
     * Terpisah dari panel catatan yang sudah ada, dan keduanya tetap ada
     * karena keduanya menjawab hal yang berbeda: catatan peserta adalah apa
     * yang perlu diketahui siapa pun yang membuka layar ini nanti, sedangkan
     * ini adalah apa yang terjadi pada SATU panggilan. Menggabungkannya
     * berarti menimpa yang pertama tiap kali yang kedua ditulis — persis
     * cacat yang putaran ini hentikan.
     */
    public bool $tlBuka = false;

    public string $tlHasil = '';

    public string $tlCatatan = '';

    public string $tlTanggal = '';

    public function bukaTindakLanjut(): void
    {
        $this->tlBuka = true;
        $this->tlHasil = '';
        $this->tlCatatan = '';

        /*
         | Tanggalnya diisi saran, bukan dibiarkan kosong: yang minta
         | ditelepon lagi hampir selalu berarti "beberapa hari lagi", dan
         | kotak tanggal kosong di layar yang dipakai sambil menelepon adalah
         | kotak yang dilewati. Sarannya tetap bisa diganti, dan ia TIDAK
         | terpakai sampai hasilnya memang menuntut tanggal.
         */
        $this->tlTanggal = now()->addWeek()->toDateString();
        $this->resetValidation();
    }

    public function tutupTindakLanjut(): void
    {
        $this->tlBuka = false;
        $this->tlHasil = '';
        $this->tlCatatan = '';
        $this->tlTanggal = '';
    }

    /**
     * Mencatat satu panggilan.
     *
     * Validasinya dikerjakan DI SINI juga, bukan diserahkan ke Orcha
     * seluruhnya: penolakan dari Orcha sampai sebagai toast merah yang hilang
     * sendiri, sedangkan yang perlu dilihat admin adalah medan MANA yang
     * kurang — dan ia sedang memegang telepon.
     */
    public function simpanTindakLanjut(): void
    {
        $pilihan = array_keys($this->hasilPilihan());

        $this->validate([
            'tlHasil' => ['required', 'string', 'in:'.implode(',', $pilihan)],
            'tlCatatan' => ['nullable', 'string', 'max:2000'],
            'tlTanggal' => [$this->tlHasil === 'minta_dihubungi_lagi' ? 'required' : 'nullable', 'date'],
        ], [], [
            'tlHasil' => 'hasil telepon',
            'tlTanggal' => 'tanggal hubungi lagi',
        ]);

        /*
         | Disalin SEBELUM panelnya ditutup — cacat yang sudah pernah lolos
         | dua kali di repo ini (Daftar Tunggu, lalu catatan FYJ):
         | tutupTindakLanjut() mengosongkan propertinya, jadi membacanya
         | sesudah itu mengirimkan panggilan tanpa hasil dan tanpa catatan.
         */
        $muatan = [
            'hasil' => $this->tlHasil,
            'catatan' => $this->tlCatatan,
            'hubungi_lagi_pada' => $this->tlHasil === 'minta_dihubungi_lagi' ? $this->tlTanggal : null,
        ];

        $this->tutupTindakLanjut();

        $this->kirimPerubahan(
            "/find-your-journey/peserta/{$this->voucher}/tindak-lanjut",
            $muatan,
            'Panggilannya tercatat.',
            'post',
        );
    }

    /**
     * Pilihan hasil telepon — dari Orcha, dengan cadangan di sini.
     *
     * Cadangannya bukan kemewahan: daftar yang KOSONG membuat pemilihnya
     * tergambar tanpa satu pun pilihan, dan admin membaca itu sebagai "fitur
     * ini rusak". Keadaannya nyata — Orcha bisa saja sedang tidak terjangkau
     * saat halaman digambar, dan muatan yang gagal dimuat memulangkan larik
     * kosong, bukan galat.
     *
     * @param  array<string, mixed>  $peserta
     * @return array<string, array{label: string, butuh_tanggal: bool}>
     */
    public function hasilPilihan(array $peserta = []): array
    {
        $dariOrcha = collect($peserta['hasil_pilihan'] ?? [])
            ->filter(fn ($p) => filled($p['kunci'] ?? null))
            ->mapWithKeys(fn ($p) => [$p['kunci'] => [
                'label' => $p['label'] ?? $p['kunci'],
                'butuh_tanggal' => (bool) ($p['butuh_tanggal'] ?? false),
            ]])
            ->all();

        if ($dariOrcha !== []) {
            return $dariOrcha;
        }

        return [
            'diangkat' => ['label' => 'Diangkat, masih dipikirkan', 'butuh_tanggal' => false],
            'minta_dihubungi_lagi' => ['label' => 'Minta dihubungi lagi', 'butuh_tanggal' => true],
            'tidak_diangkat' => ['label' => 'Tidak diangkat', 'butuh_tanggal' => false],
            'nomor_salah' => ['label' => 'Nomornya salah atau tidak aktif', 'butuh_tanggal' => false],
            'tidak_berminat' => ['label' => 'Tidak berminat', 'butuh_tanggal' => false],
            'jadi_pesanan' => ['label' => 'Jadi pesanan', 'butuh_tanggal' => false],
        ];
    }

    /**
     * Rupa lencana satu hasil: warna dan ikonnya.
     *
     * Warnanya bagian dari ARTINYA, jadi ia tidak dipilih ulang tiap tempat
     * pemakaian: "tidak berminat" yang hijau di riwayat dan merah di kepala
     * membuat warnanya berhenti dibaca sebagai keterangan.
     *
     * @return array{warna: string, ikon: string}
     */
    public function rupaHasil(?string $kunci): array
    {
        return match ($kunci) {
            'diangkat' => ['warna' => 'is-biru', 'ikon' => 'bi-telephone-inbound'],
            'minta_dihubungi_lagi' => ['warna' => 'is-kuning', 'ikon' => 'bi-calendar-check'],
            'nomor_salah', 'tidak_berminat' => ['warna' => 'is-merah', 'ikon' => 'bi-telephone-minus'],
            'jadi_pesanan' => ['warna' => 'is-hijau', 'ikon' => 'bi-bag-check'],
            default => ['warna' => 'is-abu', 'ikon' => 'bi-telephone'],
        };
    }

    /**
     * Menandai pesertanya sudah/belum dihubungi.
     *
     * Namanya diambil Orcha dari kepala X-Orcha-Admin, bukan dikirim dari
     * sini: yang dikirim dari layar bisa dikarang, dan kolom "dihubungi oleh"
     * yang bisa dikarang tidak dipercaya siapa pun lalu berhenti diisi.
     */
    public function tandaiDihubungi(bool $nyala = true): void
    {
        $this->kirimPerubahan(
            "/find-your-journey/peserta/{$this->voucher}/dihubungi",
            ['nyala' => $nyala],
            $nyala ? 'Ditandai sudah dihubungi.' : 'Tanda dihubungi dilepas.',
            'post',
        );
    }

    /**
     * Menyerahkan prospek ini ke borang pendaftaran, isian sudah terisi.
     *
     * Letaknya di SINI, bukan di baris daftar, dan itu bukan sekadar soal
     * lebar kolom: mendaftarkan orang dilakukan sesudah melihat paket mana
     * yang cocok dengan jawabannya — dan paket itu cuma ada di halaman ini.
     *
     * Vouchernya ikut dititipkan. Inilah satu-satunya saat kodenya diketahui
     * tanpa perlu ditanyakan kepada orangnya lewat telepon.
     */
    public function daftarkanOrang(?int $paketId = null, ?int $keberangkatanId = null)
    {
        $hasil = $this->muat('/find-your-journey/peserta/'.$this->voucher);
        $baris = $hasil['data'] ?? [];

        if (! isset($baris['voucher'])) {
            $this->dispatch('toast-error', message: 'Pesertanya sudah tidak ada.');

            return null;
        }

        /*
         | Paketnya IKUT dititipkan kalau tombol yang ditekan ada di kartu
         | paket — dan itu perbaikan atas cacat terbesar layar ini.
         |
         | Kartu "Paket yang cocok" dulu teks murni: tidak ada tautan, tidak
         | ada tombol. Staf membaca "Open Trip Komodo 3H2M, Rp 2.500.000,
         | berangkat 22 Januari", menekan "Daftarkan jadi pesanan", lalu
         | mendapati borang dengan kotak paket KOSONG — jadi ia mencari
         | paketnya lagi dengan mengetik namanya, sambil teleponnya berdering.
         | Tiap pengetikan ulang itu peluang memilih paket yang harganya lain.
         |
         | Borangnya sudah menerima keduanya sejak jalur Daftar Tunggu
         | dibangun; yang kurang cuma titipannya. Dicocokkan ULANG dengan
         | muatan yang baru dibaca, bukan dipercaya dari tekanan tombol:
         | muatan Livewire bisa dikirim tanpa pernah melewati layar mana pun,
         | dan paket yang tidak pernah muncul sebagai "cocok" tidak boleh
         | terisi di borang hanya karena idnya ditebak.
         */
        $paket = $this->paketCocokBerid($baris, $paketId, $keberangkatanId);

        cache()->put(OrchaFyjList::kunciSerahTerima($this->voucher), [
            'nama' => $baris['nama'] ?? '',
            'whatsapp' => $baris['wa'] ?? '',
            'email' => $baris['email'] ?? '',
            // Hanya dititipkan kalau MASIH BISA dipakai: borang yang terisi
            // kode hangus menampilkan potongan yang lalu hilang saat disimpan.
            'voucher_fyj' => ($baris['voucher_berlaku'] ?? false) ? $baris['voucher'] : '',
        ] + $paket, now()->addMinutes(15));

        return $this->redirect(
            route('admin.orcha.pendaftaran.daftarkan', ['fyj' => $this->voucher]),
            navigate: true,
        );
    }

    /**
     * Paket yang boleh dititipkan ke borang — dicocokkan ulang, bukan
     * dipercaya.
     *
     * Memulangkan larik KOSONG kalau idnya tidak ada di antara paket yang
     * cocok, dan kosong itu tidak menggagalkan apa pun: borangnya terbuka
     * seperti sebelumnya, terisi nama dan nomor saja. Menggagalkannya akan
     * menghukum admin atas muatan yang ia sendiri tidak karang — paketnya
     * bisa saja baru ditarik dari tayangan sedetik sebelum tombolnya ditekan.
     *
     * @param  array<string, mixed>  $baris
     * @return array<string, mixed>
     */
    private function paketCocokBerid(array $baris, ?int $paketId, ?int $keberangkatanId): array
    {
        if (! $paketId) {
            return [];
        }

        $paket = collect($baris['paket_cocok'] ?? [])
            ->first(fn ($p) => (int) ($p['id'] ?? 0) === $paketId);

        if (! $paket) {
            return [];
        }

        $titipan = ['paket_id' => (string) $paketId];

        /*
         | Tanggalnya hanya ikut kalau ia memang tanggal DARI paket itu.
         |
         | Borangnya sudah memeriksa hal yang sama sendiri (jalur antrean
         | memeriksanya sejak awal), tapi pemeriksaan kedua di sini lebih
         | murah: yang tidak pernah dititipkan tidak perlu ditolak, dan
         | borang yang membuang titipan diam-diam memajang kotak tanggal
         | kosong yang terbaca "admin lupa memilih".
         */
        $tanggalPaket = (int) ($paket['berangkat']['id'] ?? 0);

        if ($keberangkatanId && $tanggalPaket === $keberangkatanId) {
            $titipan['keberangkatan_id'] = (string) $keberangkatanId;
        }

        return $titipan;
    }

    /**
     * Memasukkan prospek ini ke daftar tunggu sebuah paket.
     *
     * Jalan keluar dari satu-satunya jalan buntu di layar ini: paket yang
     * COCOK tetapi tanggalnya belum dibuka, atau tanggal terdekatnya sudah
     * penuh. Kartunya menyebutkannya dengan jujur lalu berhenti — dan
     * prospek yang destinasinya belum punya keberangkatan hilang begitu saja,
     * padahal ia justru yang paling pantas dikabari saat tanggalnya dibuka.
     *
     * Jumlah pesertanya 1, dan itu bukan tebakan yang disamarkan: peserta
     * kuis mengisi untuk dirinya sendiri, dan berapa orang yang ikut adalah
     * hal yang baru diketahui sesudah ditelepon. Staf mengubahnya di layar
     * Daftar Tunggu kalau ternyata rombongan.
     */
    public function masukkanDaftarTunggu(int $paketId, ?int $keberangkatanId = null): void
    {
        $hasil = $this->muat('/find-your-journey/peserta/'.$this->voucher);
        $baris = $hasil['data'] ?? [];

        if (! isset($baris['voucher'])) {
            $this->dispatch('toast-error', message: 'Pesertanya sudah tidak ada.');

            return;
        }

        if (blank($baris['wa'] ?? null)) {
            /*
             | Daftar tunggu TIDAK BISA tanpa nomor — ia dibangun untuk
             | mengabari orang saat tanggalnya dibuka, dan baris tanpa nomor
             | adalah janji yang tidak akan pernah ditepati. Ditolak di sini
             | dengan kalimat yang menyebut sebabnya; ditolak di Orcha, yang
             | sampai ke admin cuma "whatsapp wajib diisi" tanpa konteks.
             */
            $this->dispatch('toast-error', message: 'Nomor WhatsApp-nya kosong, jadi tidak ada yang bisa dikabari nanti.');

            return;
        }

        $paket = collect($baris['paket_cocok'] ?? [])
            ->first(fn ($p) => (int) ($p['id'] ?? 0) === $paketId);

        if (! $paket) {
            $this->dispatch('toast-error', message: 'Paketnya sudah tidak ada di daftar yang cocok.');

            return;
        }

        $data = [
            'travel_package_id' => $paketId,
            'nama' => $baris['nama'] ?? '',
            'whatsapp' => $baris['wa'],
            'email' => blank($baris['email'] ?? null) ? null : $baris['email'],
            'jumlah_peserta' => 1,
            'catatan' => 'Dari Find Your Journey '.$this->voucher
                .(blank($baris['tempat'] ?? null) ? '' : ' — maunya ke '.$baris['tempat']),
        ];

        // Tanggal yang penuh tetap dititipkan sebagai "yang diminati": itulah
        // tanggal yang orangnya sebut, dan antrean tanpa tanggal tidak tahu
        // pembukaan kursi mana yang harus memicunya.
        $tanggalId = (int) ($paket['berangkat']['id'] ?? 0);

        if ($keberangkatanId && $tanggalId === $keberangkatanId) {
            $data['keberangkatan_diminati_id'] = $keberangkatanId;
        }

        $this->kirimPerubahan(
            '/daftar-tunggu',
            $data,
            'Dimasukkan ke daftar tunggu '.($paket['nama'] ?? 'paket ini').'.',
            'post',
        );
    }

    /**
     * Pesan WhatsApp yang sudah tertulis, bukan percakapan kosong.
     *
     * Tombol "Chat WhatsApp" dulu membuka wa.me tanpa `?text=` — dan layar
     * ini tahu nama orangnya, kode vouchernya, destinasi impiannya, dan
     * paket mana yang cocok. Staf mengetik ulang semuanya, tiap kali, pada
     * perbuatan yang PALING SERING dilakukan sesudah membuka halaman ini.
     *
     * Nominal potongannya disebut HANYA kalau pemilik sudah menetapkannya.
     * Nol di config berarti "belum disetel", bukan nol rupiah — dan pesan
     * yang menjanjikan "potongan Rp 0" lebih buruk daripada pesan yang tidak
     * menyebut potongan sama sekali.
     *
     * @param  array<string, mixed>  $peserta
     */
    public function pesanWa(array $peserta): string
    {
        $nama = trim((string) ($peserta['nama'] ?? ''));
        $panggilan = $nama !== '' ? ' '.strtok($nama, ' ') : '';

        $baris = [
            'Halo Kak'.$panggilan.', saya dari Orcha Journey.',
            '',
            'Terima kasih sudah ikut kuis Find Your Journey di booth kami.',
        ];

        if (filled($peserta['tempat'] ?? null)) {
            $baris[] = 'Dari jawabannya, Kakak cocok jalan-jalan ke '.$peserta['tempat'].'.';
        }

        if (($peserta['voucher_berlaku'] ?? false) && ($peserta['voucher_bernilai'] ?? false)) {
            $potongan = $this->rupiah($peserta['voucher_potongan'] ?? 0);
            $sampai = $peserta['voucher_berlaku_sampai'] ?? null;

            $baris[] = '';
            $baris[] = 'Kode voucher pameran Kakak: '.($peserta['voucher'] ?? '')
                .' (potongan '.$potongan.')'
                .($sampai ? ', berlaku sampai '.$this->tanggalSaja($sampai) : '').'.';
        } elseif ($peserta['voucher_berlaku'] ?? false) {
            // Vouchernya sah tapi nominalnya belum ditetapkan pemilik: kodenya
            // tetap disebut (ia yang dibutuhkan nanti), potongannya tidak.
            $baris[] = '';
            $baris[] = 'Kode voucher pameran Kakak: '.($peserta['voucher'] ?? '').'.';
        }

        $baris[] = '';
        $baris[] = 'Boleh saya bantu carikan tripnya?';

        return implode("\n", $baris);
    }

    /**
     * Tautan WhatsApp lengkap dengan pesannya.
     *
     * Terpisah dari tautanWa() dan keduanya tetap ada: yang satu dipakai uji
     * lama dan jalur tanpa muatan peserta, yang ini dipakai tombolnya.
     *
     * @param  array<string, mixed>  $peserta
     */
    public function tautanWaBerpesan(array $peserta): string
    {
        $tautan = $this->tautanWa($peserta['wa'] ?? null);

        if ($tautan === '') {
            return '';
        }

        return $tautan.'?text='.rawurlencode($this->pesanWa($peserta));
    }

    /**
     * Singgahan rute tanpa pengulangan berurutan.
     *
     * Cacat kecil yang sudah lama tercatat: kalau singgahan TERAKHIR sama
     * dengan wilayah tujuan, pil yang sama digambar dua kali bersebelahan —
     * dan dua pil kembar terbaca sebagai "datanya rusak", bukan sebagai
     * "memang berhenti di situ".
     *
     * Yang dibuang hanya pengulangan BERURUTAN, bukan semua kembar: rute
     * yang sungguh kembali ke kota yang sama di tengah perjalanan adalah
     * rute yang sah, dan menghapus singgahan keduanya akan memendekkan
     * perjalanan yang sebenarnya.
     *
     * @param  array<int, mixed>  $rute
     * @return array<int, string>
     */
    public function ruteRapi(array $rute, ?string $wilayah = null): array
    {
        $keluar = [];

        foreach ($rute as $singgah) {
            $nama = trim((string) (is_array($singgah) ? ($singgah['nama'] ?? '') : $singgah));

            if ($nama === '') {
                continue;
            }

            if (end($keluar) !== false && mb_strtolower((string) end($keluar)) === mb_strtolower($nama)) {
                continue;
            }

            $keluar[] = $nama;
        }

        /*
         | Wilayah tujuan ikut diperiksa terhadap singgahan TERAKHIR saja.
         | Layar rinci menggambar keduanya berdampingan — deret rute lalu
         | pil "tujuan" — jadi yang terbaca kembar cuma pasangan itu.
         */
        if ($wilayah !== null && $keluar !== []
            && mb_strtolower((string) end($keluar)) === mb_strtolower(trim($wilayah))) {
            array_pop($keluar);
        }

        return $keluar;
    }

    /**
     * Rupiah tanpa desimal, untuk harga paket yang cocok.
     */
    public function rupiah(int|float|string|null $angka): string
    {
        return 'Rp '.number_format((float) $angka, 0, ',', '.');
    }

    public function render()
    {
        $hasil = $this->muat('/find-your-journey/peserta/'.$this->voucher);
        $data = $hasil['data'] ?? [];

        /*
         | Bentuknya DIPERIKSA, bukan dipercaya.
         |
         | Cacat nyata, ketemu saat menulis tangkapan layar: kalau balasan
         | yang datang berbentuk DAFTAR peserta — alamat yang salah,
         | pengalihan, atau API yang berubah bentuk — $data terisi tapi
         | berindeks angka, dan blade membaca $data['nama'] lalu seluruh
         | halaman mati dengan "Undefined array key". Admin yang salah
         | mengetik satu huruf kode voucher melihat layar galat, bukan
         | kalimat yang memberitahunya cara kembali.
         |
         | Pemeriksaannya voucher, bukan sekadar is_array: itu satu-satunya
         | kunci yang pasti ada pada peserta mana pun, dan tanpa ia memang
         | tidak ada peserta yang bisa ditampilkan.
         */
        $peserta = (is_array($data) && isset($data['voucher'])) ? $data : [];

        return view('livewire.pages.admin.orcha.find-your-journey.detail', [
            'peserta' => $peserta,
        ])->layout('livewire.layout.templateindex');
    }
}
