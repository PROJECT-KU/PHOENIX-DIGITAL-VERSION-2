<?php

namespace App\Livewire\Pages\Admin\Orcha\DaftarTunggu;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;

/**
 * Peminat yang menunggu kursi terbuka di trip yang penuh.
 *
 * Sistem sudah mengabari mereka sendiri saat kursi dilepas otomatis. Layar ini
 * untuk dua hal yang tidak bisa dikerjakan sistem:
 *
 *   1. Melihat seberapa besar permintaan yang tertahan pada satu trip — dua
 *      puluh orang mengantre di satu tanggal adalah alasan membuka
 *      keberangkatan tambahan, dan itu keputusan manusia.
 *
 *   2. Menghubungi yang tidak mencantumkan surel. Di formulir kami nomor
 *      WhatsApp yang wajib, surelnya opsional — jadi sebagian antrean memang
 *      tidak bisa dikabari lewat surat, dan hanya bisa dihubungi orang.
 */
class OrchaDaftarTungguList extends Component
{
    use MemanggilOrcha;

    public string $filterPaket = '';

    public function updatedFilterPaket(): void
    {
        $this->halaman = 1;
    }

    /*
     |--------------------------------------------------------------------------
     | Saringan "perlu dihubungi" — angka yang akhirnya BISA DITEKAN
     |--------------------------------------------------------------------------
     |
     | Angkanya sudah lama tampil di dua tempat (penanda di menu dan lencana
     | merah di kepala kartu) tanpa pernah mengantar ke pekerjaannya: angka
     | yang menyebut ada tujuh orang perlu ditelepon, lalu membiarkan admin
     | mencari sendiri yang mana di antara dua puluh baris.
     |
     | Disaring di SERVER, bukan di sini. Daftarnya berhalaman — menyaring
     | baris yang kebetulan sedang tampil akan menampilkan "3 dari 7" sebagai
     | kalau itu seluruhnya, dan halaman kedua tidak pernah dibuka siapa pun.
     */
    #[\Livewire\Attributes\Url(as: 'perlu', except: false)]
    public bool $perluSaja = false;

    public function saringPerlu(bool $nyala): void
    {
        $this->perluSaja = $nyala;
        $this->halaman = 1;
    }

    /*
     |--------------------------------------------------------------------------
     | Saringan layar ini: cari + PAKET, bukan cari + status
     |--------------------------------------------------------------------------
     |
     | Keduanya ditimpa karena bentuk bawaan trait menghitung $filterStatus,
     | dan layar ini tidak punya penyaring status — ia menyaring per trip.
     |
     | Dipakai bentuk bawaannya, trip yang sedang dipilih TIDAK terhitung
     | sebagai saringan: tombol pengosong tidak pernah muncul, dan keadaan
     | kosong berbunyi "Belum ada yang menunggu" padahal yang benar "tidak ada
     | yang cocok pada trip ini" — dua kalimat yang menuntut perbuatan berbeda.
     | Yang pertama menyuruh admin pergi, yang kedua menyuruhnya melebarkan
     | saringan.
     */
    public function bersihkanSaringan(): void
    {
        $this->cari = '';
        $this->filterPaket = '';
        $this->perluSaja = false;
        $this->halaman = 1;
    }

    public function adaSaringan(): bool
    {
        return $this->cari !== '' || $this->filterPaket !== '' || $this->perluSaja;
    }

    /**
     * Mengeluarkan satu orang dari antrean.
     *
     * Dipakai saat orangnya sudah jadi mendaftar, atau menyatakan batal lewat
     * WhatsApp. Tanpa ini antreannya cuma menumpuk, dan kabar kursi terbuka
     * dikirim ke orang yang sudah tidak menunggu.
     */
    /**
     * Menandai bahwa orangnya sudah dihubungi lewat WhatsApp.
     *
     * Dipanggil dari tombol WhatsApp itu sendiri, bukan tombol tersendiri:
     * langkah tambahan yang harus diingat adalah langkah yang akhirnya
     * terlewat — dan penanda yang tidak pernah dipasang membuat antrean tampak
     * belum diurus padahal seluruhnya sudah ditelepon.
     *
     * Orangnya TIDAK dikeluarkan dari antrean: ia bisa saja menjawab "nanti
     * saya kabari lagi", dan mengeluarkannya berarti kehilangan jejaknya.
     *
     * Gagalnya DIAM. WhatsApp-nya sudah telanjur terbuka di tab sebelah oleh
     * peramban, dan pesan merah yang muncul sesudahnya tidak bisa
     * membatalkannya — yang didapat admin cuma kebingungan tentang sesuatu
     * yang sudah terjadi. Yang hilang hanya penandanya, dan itu bisa dipasang
     * lagi dengan menekan tombol yang sama.
     */
    /*
     |--------------------------------------------------------------------------
     | Menawarkan kursi yang baru kosong
     |--------------------------------------------------------------------------
     |
     | Datang dari layar Pendaftaran lewat ?tawarkan=<rentang tanggal>. Saat
     | yang orang teringat daftar tunggu adalah saat ia baru membatalkan satu
     | pendaftaran dan satu kursi menganggur — dan pada saat itu yang ia
     | butuhkan bukan daftar antrean, melainkan kalimat yang siap dikirim
     | lengkap dengan TANGGALNYA.
     |
     | Pesan tanpa tanggal ("ada kabar soal trip yang Anda tunggu") menghasilkan
     | percakapan bolak-balik yang seluruhnya tentang satu keterangan yang
     | sudah ada di tangan admin sejak awal.
     */
    #[\Livewire\Attributes\Url(as: 'tawarkan', except: '')]
    public string $tawarkan = '';

    /**
     * Pesan tawaran yang sudah terisi tanggalnya.
     *
     * Kosong bila tidak sedang menawarkan apa pun — layar daftar tunggu juga
     * dipakai untuk pekerjaan lain, dan kalimat tawaran yang selalu terpasang
     * akan terkirim pada hari tidak ada kursi yang kosong.
     */
    public function pesanTawaran(array $baris): string
    {
        $paket = trim((string) ($baris['paket'] ?? ''));

        if ($this->tawarkan === '') {
            return 'Halo '.$baris['nama'].', ada kabar soal '
                .($paket !== '' ? $paket : 'trip yang Anda tunggu').'.';
        }

        return 'Halo '.$baris['nama'].', ada kursi yang baru kosong untuk '
            .($paket !== '' ? $paket.' ' : '')
            .'keberangkatan '.$this->tawarkan.'. '
            .'Untuk '.(int) ($baris['jumlah_peserta'] ?? 1).' orang seperti yang Bapak/Ibu tunggu. '
            .'Masih berminat? Kursinya kami tahan dulu sampai nanti sore.';
    }

    /**
     * Menahan kursi satu rombongan untuk orang ini.
     *
     * Dicatat sesaat SEBELUM admin membuka WhatsApp, bukan sesudah balasannya
     * datang: yang menahan admin kedua menawarkan kursi yang sama adalah
     * catatan niatnya, dan menunggu balasan justru membuat jendela bentroknya
     * selebar waktu menunggu.
     */
    public function tahanKursi(int $id, int $keberangkatan): void
    {
        $this->kirimLewatPos("/daftar-tunggu/{$id}/tawarkan", [
            'keberangkatan_id' => $keberangkatan,
            'tahan_jam' => 6,
        ]);
    }

    public function lepasTahanan(int $id): void
    {
        if ($this->hapusData("/daftar-tunggu/{$id}/tawarkan",
            'Tawaran dilepas. Kursinya boleh ditawarkan ke yang lain.')) {
            // Tidak ada yang perlu dikerjakan: daftar digambar ulang sendiri.
        }
    }

    /**
     * Rombongan yang masih bisa ditawarkan untuk paket orang ini.
     *
     * Hanya yang BELUM berangkat dan masih dibuka — menawarkan kursi
     * rombongan yang sudah jalan bukan kekeliruan kecil, dan daftar pilihan
     * yang memuatnya membuat kekeliruan itu tinggal satu ketukan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rombonganPaket(int $paketId): array
    {
        $paket = collect($this->rujukan('paket_wisata'))->firstWhere('id', $paketId);

        // Kursi DAN buka/tutup ditanyakan ulang. Daftar tunggu ada justru
        // karena kursinya habis; menawarkan tanggal dari salinan sepuluh
        // menit berarti memindahkan orang ke bus yang baru saja penuh.
        return collect($this->denganKursiTerkini($paket['keberangkatan'] ?? [], $paketId))
            ->filter(fn ($kb) => ($kb['aktif'] ?? false)
                && ! empty($kb['tanggal_berangkat'])
                && $kb['tanggal_berangkat'] >= now()->toDateString())
            ->values()
            ->all();
    }

    /** Pengirim POST sederhana; MemanggilOrcha hanya punya PATCH & POST berkas. */
    private function kirimLewatPos(string $jalur, array $data): void
    {
        try {
            $balasan = $this->orcha()->kirim($jalur, $data);

            cache()->forget('orcha.perlu-ditindak');
            \App\Support\HitunganOrcha::lupakanSemua();

            $this->dispatch('order-updated', message: $balasan['pesan'] ?? 'Tersimpan.');
        } catch (\App\Exceptions\OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function tandaiDihubungi(int $id): void
    {
        try {
            $this->orcha()->kirim("/daftar-tunggu/{$id}/dihubungi", []);
            \App\Support\HitunganOrcha::lupakanSemua();
        } catch (OrchaTidakTerjangkau) {
            // Sengaja diam — lihat alasannya di atas.
        }
    }

    /*
     |--------------------------------------------------------------------------
     | Catatan per baris
     |--------------------------------------------------------------------------
     |
     | Yang diucapkan orangnya di telepon tidak punya tempat sama sekali
     | sebelum ini — "minta dikabari Februari saja", "rombongan kantor, kalau
     | bisa bus sendiri", "nomornya ganti ke 0812…". Admin menuliskannya di
     | buku sendiri atau mengingatnya, dan admin BERIKUTNYA yang menelepon
     | orang yang sama memulai percakapan dari nol.
     |
     | Penyuntingnya BARIS TAMBAHAN di bawah barisnya, bukan lembar melayang.
     | Lembar popover tertutup sendiri setiap kali Livewire menggambar ulang,
     | dan yang mengetik kalimat panjang kehilangannya di tengah jalan.
     */
    public ?int $catatId = null;

    public string $catatTeks = '';

    public function bukaCatatan(int $id, string $teks = ''): void
    {
        $this->catatId = $id;
        $this->catatTeks = $teks;
    }

    public function tutupCatatan(): void
    {
        $this->catatId = null;
        $this->catatTeks = '';
    }

    public function simpanCatatan(): void
    {
        if ($this->catatId === null) {
            return;
        }

        $this->validate(
            ['catatTeks' => 'nullable|string|max:2000'],
            [],
            ['catatTeks' => 'catatan'],
        );

        /*
         | Teksnya DISALIN dulu, baru penyuntingnya ditutup.
         |
         | tutupCatatan() mengosongkan $catatTeks — dibaca sesudahnya, yang
         | terkirim catatan KOSONG, dan setiap penyimpanan justru menghapus
         | catatan yang baru saja diketik. Tanpa satu pun galat: Orcha menerima
         | '' sebagai "hapus catatannya", persis seperti tombol kosongkan.
         | Ditangkap ujinya sendiri sebelum terbit.
         */
        $id = $this->catatId;
        $teks = $this->catatTeks;

        $this->tutupCatatan();

        $this->kirimPerubahan("/daftar-tunggu/{$id}/catatan",
            ['catatan' => $teks], 'Catatan tersimpan.');
    }

    /*
     |--------------------------------------------------------------------------
     | Menambahkan orang ke antrean dengan tangan
     |--------------------------------------------------------------------------
     |
     | Borang publiknya hanya terbuka pada paket yang kuotanya habis, dan hanya
     | bisa dipakai orang yang membuka halamannya sendiri. Yang MENELEPON
     | kantor — sebagian besar peminat — tidak punya jalan masuk sama sekali,
     | jadi antrean yang dipakai memutuskan "layakkah dibuka keberangkatan
     | tambahan" selama ini hanya memuat sebagian dari permintaan yang
     | sebenarnya tertahan.
     */
    public bool $borangTambah = false;

    public string $tNama = '';

    public string $tWa = '';

    public string $tEmail = '';

    public $tJumlah = 2;

    public string $tCatatan = '';

    public string $tPaket = '';

    public string $tTanggal = '';

    public function bukaBorangTambah(): void
    {
        $this->borangTambah = true;

        // Trip yang sedang disaring ikut terisi: admin yang membuka borang
        // dari daftar yang sudah disaring satu trip hampir pasti menambah
        // orang untuk trip ITU.
        $this->tPaket = $this->filterPaket;
    }

    public function tutupBorangTambah(): void
    {
        $this->reset(['borangTambah', 'tNama', 'tWa', 'tEmail', 'tJumlah', 'tCatatan', 'tPaket', 'tTanggal']);
        $this->resetValidation();
    }

    public function updatedTPaket(): void
    {
        // Tanggalnya milik trip yang lama — dibiarkan, ia akan ditolak Orcha
        // dengan "Tanggal itu bukan milik trip yang dipilih", dan penolakan
        // untuk sesuatu yang tidak pernah dipilih admin terbaca sebagai galat
        // sistem.
        $this->tTanggal = '';
    }

    public function simpanAntreBaru(): void
    {
        $data = $this->validate([
            'tNama' => 'required|string|min:3|max:120',
            'tWa' => 'required|string|max:25',
            'tEmail' => 'nullable|email|max:150',
            'tJumlah' => 'required|integer|min:1|max:60',
            'tCatatan' => 'nullable|string|max:2000',
            'tPaket' => 'required',
            'tTanggal' => 'nullable',
        ], [], [
            'tNama' => 'nama',
            'tWa' => 'nomor WhatsApp',
            'tEmail' => 'email',
            'tJumlah' => 'jumlah peserta',
            'tCatatan' => 'catatan',
            'tPaket' => 'trip',
            'tTanggal' => 'tanggal',
        ]);

        $terkirim = $this->kirimData('/daftar-tunggu', [
            'travel_package_id' => (int) $data['tPaket'],
            'nama' => $data['tNama'],
            'whatsapp' => $data['tWa'],
            'email' => $data['tEmail'] !== '' ? $data['tEmail'] : null,
            'jumlah_peserta' => (int) $data['tJumlah'],
            'catatan' => $data['tCatatan'] !== '' ? $data['tCatatan'] : null,
            'keberangkatan_diminati_id' => $data['tTanggal'] !== '' ? (int) $data['tTanggal'] : null,
        ], 'Masuk daftar tunggu.');

        if ($terkirim) {
            \App\Support\HitunganOrcha::lupakanSemua();
            $this->tutupBorangTambah();
            $this->halaman = 1;
        }
    }

    /**
     * Menyerahkan satu peminat ke borang pendaftaran, sudah terisi.
     *
     * Inilah yang paling sering dikerjakan sesudah menelepon: orangnya jadi
     * ikut. Tanpa tombol ini admin membuka layar pendaftaran, lalu mengetik
     * ulang nama, nomor, dan jumlah peserta yang BARU SAJA ada di layarnya —
     * dan nomor WhatsApp yang diketik ulang adalah nomor yang bisa salah satu
     * digit, pada satu-satunya keterangan yang dipakai menghubungi orangnya.
     *
     * Isiannya dititipkan lewat simpanan, BUKAN lewat alamat. Nama dan nomor
     * di query string ikut tercatat di log peladen — dan data pelanggan tidak
     * boleh masuk log.
     */
    public function daftarkanOrang(int $id)
    {
        $parameter = $this->parameterDaftar();
        unset($parameter['status']);

        if ($this->filterPaket !== '') {
            $parameter['paket_id'] = $this->filterPaket;
        }

        if ($this->perluSaja) {
            $parameter['perlu_dihubungi'] = 1;
        }

        $hasil = $this->muat('/daftar-tunggu', $parameter);
        $baris = collect($hasil['data'] ?? [])->firstWhere('id', $id);

        if (! $baris) {
            $this->dispatch('toast-error', message: 'Barisnya sudah tidak ada di daftar.');

            return null;
        }

        cache()->put($this->kunciSerahTerima($id), [
            'nama' => $baris['nama'] ?? '',
            'whatsapp' => $baris['whatsapp'] ?? '',
            'email' => $baris['email'] ?? '',
            'jumlah_peserta' => (int) ($baris['jumlah_peserta'] ?? 1),
            'paket_id' => $baris['paket_id'] ?? null,
            // Rombongan yang kursinya SEDANG ditahan untuk orang ini lebih
            // dulu; kalau belum ditahan, tanggal yang ia minta sendiri.
            'keberangkatan_id' => $baris['keberangkatan_id'] ?? $baris['keberangkatan_diminati_id'] ?? null,
        ], now()->addMinutes(15));

        return $this->redirect(
            route('admin.orcha.pendaftaran.daftarkan', ['antrean' => $id]),
            navigate: true,
        );
    }

    /** Kunci titipan per admin: dua admin di satu kantor tidak saling menimpa. */
    public static function kunciSerahTerima(int $id): string
    {
        return 'orcha.antrean-serah-terima.'.(auth()->id() ?? 'tamu').'.'.$id;
    }

    public function keluarkan(int $id): void
    {
        try {
            $this->orcha()->hapus("/daftar-tunggu/{$id}");

            /*
             | Penanda di bilah samping ikut dilupakan.
             |
             | Angkanya disimpan semenit supaya tiap perpindahan halaman tidak
             | menembak Orcha lagi — tetapi begitu admin sendiri yang
             | mengubahnya, simpanan itu berubah dari penghemat jadi pembohong:
             | orang yang baru saja dikeluarkan tetap terhitung, dan admin
             | mengira tekanannya tidak tersimpan lalu mengulanginya.
             */
            \App\Support\HitunganOrcha::lupakanSemua();

            $this->dispatch('order-updated', message: 'Dikeluarkan dari daftar tunggu.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $parameter = $this->parameterDaftar();

        // Layar ini menyaring per paket, bukan per status.
        unset($parameter['status']);

        if ($this->filterPaket !== '') {
            $parameter['paket_id'] = $this->filterPaket;
        }

        if ($this->perluSaja) {
            $parameter['perlu_dihubungi'] = 1;
        }

        $hasil = $this->muat('/daftar-tunggu', $parameter);

        return view('livewire.pages.admin.orcha.daftar-tunggu.index', [
            'daftar' => $hasil['data'] ?? [],
            'meta' => $hasil['meta'] ?? [],
            'paketPilihan' => $hasil['meta']['paket'] ?? [],
        ])->layout('livewire.layout.templateindex');
    }
}
