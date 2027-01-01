<?php

namespace App\Livewire\Pages\Admin\Orcha\Pendaftaran;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\IsianRupiah;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemakaiTitipanPemesan;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use App\Livewire\Pages\Admin\Orcha\Concerns\MembacaDaftarPeserta;
use App\Livewire\Pages\Admin\Orcha\Concerns\MembacaRekeningTransfer;
use App\Support\KabarWa;
use App\Support\PesanPendaftaranRombongan;
use App\Support\TautanWa;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Mendaftarkan rombongan dari sisi admin — SELURUH layanan.
 *
 * Open trip, private trip, study tour, trip kantor, gathering: apa pun yang
 * tidak mendaftar sendiri lewat website masuk dari sini. Yang paling sering
 * memang private trip dan study tour, karena keduanya memang tidak pernah
 * dijual lewat formulir publik — harganya dirundingkan, jumlah pesertanya
 * berubah sampai menit terakhir, dan seluruh percakapannya di WhatsApp.
 * Tetapi open trip pun sering dipesan rombongan kecil lewat chat: empat orang
 * sekeluarga yang minta didaftarkan sekalian, bukan satu-satu di website.
 *
 * SATU-SATUNYA tempat layanannya berbeda adalah RAB-nya, dan bedanya penting:
 *
 *  - Private trip & study tour: satu RAB untuk satu rombongan. Tautannya
 *    wajib, karena tanpa RAB rombongan itu tidak punya angka modal di mana
 *    pun.
 *  - Open trip: RAB-nya milik SELURUH keberangkatan, bukan milik rombongan
 *    yang kebetulan mendaftar lebih dulu. Tidak ada yang perlu ditautkan —
 *    Keuangan Trip menjumlahkan pendaftarnya lewat paket dan tanggal.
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
    use IsianRupiah, MemakaiTitipanPemesan, MemanggilOrcha, MembacaDaftarPeserta, MembacaRekeningTransfer, WithFileUploads;

    public string $paketId = '';

    /**
     * Jenis rombongan yang sedang dilihat di pemilih paket.
     *
     * Kosong berarti BELUM dipilih tangan, dan tab aktifnya diturunkan —
     * lihat kategoriAktif(). Dibedakan dari "private_trip" yang dipilih
     * sendiri, supaya tab tidak terkunci di kategori kosong hanya karena
     * itulah yang pertama dalam daftar.
     *
     * Namanya TIDAK sama dengan metode mana pun di kelas ini; lihat
     * PenjagaBentrokNamaLivewireTest.
     */
    public string $kategoriTab = '';

    /**
     * Admin meminta sendiri kotak "pendamping gratis" dibuka.
     *
     * Medannya hanya tergelar untuk study tour — di sanalah guru pendamping
     * memang selalu ada. Private trip dan open trip tidak dicabut haknya:
     * panitia kantor yang ikut tanpa dibayar itu nyata, dan tanpa pintu ini
     * satu-satunya cara menyatakannya adalah MENURUNKAN jumlah peserta —
     * persis kerusakan yang membuat medan ini lahir, karena orangnya lalu
     * hilang dari kursi bus, manifes, dan riwayat kesehatan sekaligus.
     */
    public bool $pendampingTampil = false;

    /**
     * Admin meminta sendiri daftar titik jemput paket, bukan kotak ketik.
     *
     * Pasangan dari $jemputKetik, dan keduanya memang dibutuhkan: tanpa
     * penanda kedua ini "belum memilih apa-apa" tidak bisa dibedakan dari
     * "sudah memilih daftarnya", sehingga bawaan per jenis akan menimpa
     * pilihan admin pada penggambaran berikutnya.
     */
    public bool $jemputDaftar = false;

    /**
     * Admin sudah menentukan sendiri cara mengisi peserta.
     *
     * Sebelum ia menentukan, tabnya mengikuti jenis rombongan — lihat
     * caraAktif(). Sesudah, pilihannya menang; tab yang melompat kembali ke
     * bawaan saat jenisnya berubah membuang teks yang sedang ditempel.
     */
    public bool $caraDipilih = false;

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
     * Benar bila admin mengambil alih ketiga angka uang di kartu 3.
     *
     * Satu saklar untuk ketiganya, bukan tiga saklar.
     *
     * Harga jual, modal per orang, dan biaya tetap adalah SATU himpunan yang
     * saling mengunci: untung = harga − modal − (tetap ÷ kepala). Membuka
     * salah satunya saja berarti dua angka datang dari RAB dan satu dari
     * ingatan, dan selisih yang lahir dari situ persis yang diminta pemilik
     * proyek untuk tidak pernah terjadi ("jangan sampai berbeda dengan yang
     * ada di RAB & itinerary"). Diambil alih, ketiganya diambil alih.
     */
    public bool $angkaManual = false;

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

    /**
     * Titiknya diketik sendiri, bukan dipilih dari daftar paket.
     *
     * Open trip menjual titik jemputnya di halaman paket, dan nama titik itu
     * dipakai mengelompokkan peserta menjadi daftar jemput sopir. Diketik
     * ulang dari ingatan, "Terminal Jombor" dan "Terminal Jombor Jogja"
     * menjadi dua kelompok — pesertanya berdiri sendirian di kelompok yang
     * tidak ada isinya, dan yang menemukannya sopir pagi itu di jalan.
     *
     * Tetapi ketikan bebas tidak boleh dicabut: private trip & study tour
     * titiknya memang dirundingkan per rombongan ("halaman sekolah"), dan
     * open trip pun kadang menambah titik dadakan di tengah jalan. Jadi
     * daftarnya yang jadi bawaan, dan ini pintu keluarnya.
     */
    public bool $jemputKetik = false;

    public string $titikJemput = '';

    public string $catatan = '';

    /**
     * Catatan yang TIDAK dibaca pelanggan.
     *
     * Alasan nego harga, siapa yang menyetujui diskonnya, "tagihannya atas
     * nama yayasan" — hal yang diketahui admin saat menelepon dan hilang
     * dalam seminggu. Kolomnya sudah lama ada di Orcha dan bisa disunting di
     * halaman detail, tetapi tidak ada jalan mengisinya SAAT rombongannya
     * dicatat, yaitu satu-satunya saat semuanya masih diingat.
     */
    public string $catatanInternal = '';

    /**
     * Kode rujukan — yang sebelumnya hanya bisa lewat formulir publik.
     *
     * Rombongan yang dibawa mitra lewat WhatsApp lalu dicatat di layar ini
     * kehilangan dua hal sekaligus: potongan untuk pelanggannya, dan komisi
     * untuk yang membawanya. Keduanya hilang tanpa satu pun galat, dan yang
     * menagih belakangan adalah pemilik kode — dengan perhitungannya
     * sendiri, karena kita tidak punya catatan untuk membandingkannya.
     */
    public string $kodeRujukan = '';

    /**
     * Voucher Find Your Journey — kode dari kuis di pameran.
     *
     * Kodenya difoto peserta di booth, lalu dibacakan lewat telepon. Tanpa
     * medan ini satu-satunya cara memakainya adalah mendaftar lewat formulir
     * publik — yang justru tidak dipakai untuk rombongan, private trip, dan
     * study tour. Jadi voucher yang dibagikan di pameran tidak pernah bisa
     * ditukar pada jenis pesanan yang paling mungkin lahir dari pameran.
     */
    public string $voucherFyj = '';

    /**
     * Peserta Find Your Journey yang diserahkan ke borang ini, lewat ?fyj=<kode>.
     *
     | Yang lewat alamat cuma KODE vouchernya. Nama dan nomornya dititipkan
     | lewat simpanan oleh layar Find Your Journey — keduanya di query string
     | ikut tercatat di log peladen, dan data pelanggan tidak boleh masuk log.
     */
    #[\Livewire\Attributes\Url(as: 'fyj', except: '')]
    public string $dariFyj = '';

    /**
     * Nama orang yang isiannya datang dari Find Your Journey.
     *
     * Disebut di layar dengan alasan yang sama dengan jalur antrean: borang
     * yang tiba-tiba sudah terisi tanpa menyebut dari mana membuat admin
     * mengira ia salah membuka draf orang lain, lalu mengosonginya satu per
     * satu.
     */
    public string $dariFyjNama = '';

    /**
     * Cara mengisi peserta yang sedang dipakai: ketik | tempel | berkas.
     *
     * Ketiganya dulu tergelar sekaligus, dan kartunya jadi sangat panjang —
     * admin baru harus memilih sebelum ia tahu bedanya. Dipisah jadi tab
     * yang dirender SERVER (bukan disembunyikan dengan CSS): panel yang cuma
     * disembunyikan tetap mengirimkan isinya, dan daftar tempelan yang
     * ditinggalkan di tab lain ikut terkirim tanpa pernah terlihat.
     */
    public string $caraPeserta = 'ketik';

    /** Kotak pencarian pemesan yang sudah pernah memesan. */
    /*
     | NAMANYA sengaja tidak sama dengan metode cariPemesan().
     |
     | Dilaporkan 23 Des 2026: "saat di klik cari tidak jalan". Tombolnya mati
     | TANPA galat apa pun — tidak di konsol, tidak di log Laravel — dan uji PHP
     | tetap hijau, karena ->call('cariPemesan') memanggil metodenya langsung
     | dan melewati sisi JS seluruhnya.
     |
     | Sebabnya ada di Livewire 3 (dibaca di vendor, bukan diduga):
     |   wire-wildcard.js  → Alpine.evaluate(el, "$wire." + ekspresi)
     |   $wire.js          → get(): ... else if (property in state)
     |                                  return state[property];
     |                              else return getFallback(component)(property)
     |
     | Jadi wire:click="cariPemesan" dievaluasi sebagai EKSPRESI $wire.cariPemesan,
     | dan proxy $wire memeriksa state — data properti publik — SEBELUM jatuh ke
     | fallback yang memanggil metode di server. Begitu ada properti publik
     | bernama sama, ekspresinya menghasilkan STRING, bukan fungsi; Alpine hanya
     | memanggil hasil yang berupa fungsi, jadi tidak terjadi apa-apa.
     |
     | Dengan argumen akibatnya lebih keras lagi: $wire.nilai(3) memanggil nilai
     | properti sebagai fungsi dan melempar TypeError. Itu yang terjadi di
     | LacakTiket, ditemukan oleh pemindai yang lahir dari cacat ini.
     |
     | PenjagaBentrokNamaLivewireTest yang menjaganya untuk seluruh repo.
     */
    public string $pemesanCari = '';

    /** @var array<int, array<string, mixed>> */
    public array $hasilPemesan = [];

    public bool $pemesanDicari = false;

    /** Pencariannya gagal menyambung — BEDA dari "tidak ada yang cocok". */
    public bool $pemesanGagal = false;

    /**
     * Angka yang AKAN ditagih, dihitung Orcha — bukan oleh layar ini.
     *
     * Layar ini dulu mengalikan sendiri: harga per orang x yang ditagih.
     * Rumus itu benar sampai paketnya ikut promo rombongan atau pemesannya
     * membawa kode rujukan, dua hal yang dikurangkan Orcha saat menyimpan.
     * Yang terjadi: admin membacakan satu angka ke pelanggan di WhatsApp,
     * lalu tagihan yang datang berbeda — dan yang harus menjelaskannya admin
     * yang sama.
     *
     * Kosong berarti belum/tidak bisa dihitung (paket belum dipilih, atau
     * Orcha sedang tidak menyahut). Layarnya jatuh ke hitungan lokal, yang
     * tetap benar selama tidak ada promo maupun rujukan.
     *
     * @var array<string, mixed>
     */
    public array $perkiraan = [];

    /** Sidik parameter yang melahirkan $perkiraan — penjaga panggilan berulang. */
    public string $perkiraanUntuk = '';

    /** Kapan draf yang tersimpan terakhir disentuh; kosong berarti tidak ada. */
    public string $drafPada = '';

    /** @var array<int, array{nama: string, titik_jemput: string, jenis_kelamin: string}> */
    public array $peserta = [];

    /** Hasil pendaftaran; terisi berarti layarnya sudah berpindah ke serah terima. */
    public array $hasil = [];

    /**
     * Pendaftaran yang Orcha anggap kembaran kiriman ini.
     *
     * Ditampilkan sebagai pilihan, bukan toast yang hilang sendiri: yang
     * harus diputuskan admin — "ini rombongan kedua atau tombolnya tertekan
     * dua kali?" — tidak bisa dijawab oleh pesan yang lenyap tiga detik
     * kemudian, dan yang terjadi berikutnya adalah ia menekan Daftarkan
     * sekali lagi.
     *
     * @var array<string, mixed>
     */
    public array $kembaran = [];

    public string $kembaranPesan = '';

    /**
     * Tanggal yang diklik di Kalender Kegiatan, lewat ?tanggal=YYYY-MM-DD.
     *
     * Bukan isian borang — tidak pernah ditampilkan, dan tidak ikut disimpan.
     * Tugasnya cuma satu: memilihkan rombongan yang berangkat di tanggal itu.
     */
    #[\Livewire\Attributes\Url(as: 'tanggal', except: '')]
    public string $tanggalDiklik = '';

    /**
     * Peminat daftar tunggu yang diserahkan ke borang ini, lewat ?antrean=<id>.
     *
     | Yang lewat alamat cuma NOMOR barisnya. Isiannya sendiri dititipkan lewat
     | simpanan oleh layar daftar tunggu — nama dan nomor WhatsApp di query
     | string ikut tercatat di log peladen, dan data pelanggan tidak boleh
     | masuk log.
     */
    #[\Livewire\Attributes\Url(as: 'antrean', except: '')]
    public string $dariAntrean = '';

    /**
     * Nama orang yang isiannya datang dari antrean.
     *
     * Disebut di layar, bukan disimpan diam-diam: borang yang tiba-tiba sudah
     * terisi tanpa menyebut dari mana membuat admin mengira ia salah membuka
     * draf orang lain, lalu mengosonginya satu per satu.
     */
    public string $dariAntreanNama = '';

    public function mount(): void
    {
        $this->peserta = [$this->barisKosong()];

        $this->pilihkanDariTanggal();
        $this->isikanDariAntrean();
        $this->isikanDariFyj();

        /*
         | Draf TIDAK dipulihkan sendiri — keberadaannya cuma diberitahukan.
         |
         | Borang ini yang terpanjang di seluruh lemon, dan isinya benar-benar
         | diketik: empat puluh nama yang hilang karena tab tertutup atau sesi
         | habis adalah pekerjaan setengah jam. Tetapi memulihkannya tanpa
         | diminta sama buruknya: admin yang membuka layar untuk rombongan
         | BARU akan mendapati nama-nama rombongan kemarin sudah terisi, dan
         | yang paling mungkin terjadi ia menimpanya satu per satu tanpa
         | menyadari ada yang tertinggal di bawah.
         */
        $draf = cache()->get($this->kunciDraf());

        $this->drafPada = $draf['pada'] ?? '';
    }

    /**
     * Mengisi borang dari peminat daftar tunggu yang diserahkan.
     *
     * Satu tombol di layar daftar tunggu menggantikan mengetik ulang nama,
     * nomor, dan jumlah peserta yang BARU SAJA ada di layar sebelahnya — dan
     * nomor WhatsApp yang diketik ulang adalah nomor yang bisa salah satu
     * digit, pada satu-satunya keterangan yang dipakai menghubungi orangnya.
     *
     * Titipannya DIHAPUS sesudah dipakai. Dibiarkan, admin yang membuka layar
     * ini lagi dari menu — untuk rombongan yang sama sekali lain — mendapati
     * nama orang tadi sudah terisi, dan yang paling mungkin terjadi ia
     * menimpanya tanpa menyadari satu baris tertinggal di bawah.
     */
    private function isikanDariAntrean(): void
    {
        if ($this->dariAntrean === '') {
            return;
        }

        $kunci = \App\Livewire\Pages\Admin\Orcha\DaftarTunggu\OrchaDaftarTungguList::kunciSerahTerima(
            (int) $this->dariAntrean
        );

        $titipan = cache()->pull($kunci);

        if (! is_array($titipan)) {
            return;
        }

        $this->dariAntreanNama = (string) ($titipan['nama'] ?? '');

        $this->nama = (string) ($titipan['nama'] ?? '');
        $this->whatsapp = (string) ($titipan['whatsapp'] ?? '');
        $this->email = (string) ($titipan['email'] ?? '');
        $this->jumlahPeserta = max(1, (int) ($titipan['jumlah_peserta'] ?? 1));

        if (! empty($titipan['paket_id'])) {
            $this->paketId = (string) $titipan['paket_id'];

            /*
             | Rombongannya hanya dipakai kalau benar-benar MILIK paket itu dan
             | masih bisa dipesan.
             |
             | Titipannya bisa membawa tanggal yang sudah berangkat atau sudah
             | ditutup sejak admin menekan tombolnya — dan borang yang terbuka
             | dengan rombongan yang tidak ada di kotak pilihannya memajang
             | kotak kosong yang terbaca "admin lupa memilih", bukan "pilihannya
             | sudah tidak berlaku".
             */
            $sah = collect($this->keberangkatanPaket())
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->contains((string) ($titipan['keberangkatan_id'] ?? ''));

            if ($sah) {
                $this->keberangkatanId = (string) $titipan['keberangkatan_id'];
            }

            // Ketiga kotak uangnya ikut terisi sekarang: jalur ini menyetel
            // paketId langsung, tanpa melewati updatedPaketId().
            $this->isiAngkaOtomatis();
        }

        // Baris peserta pertama memakai nama pemesannya, seperti saat admin
        // mengetiknya sendiri.
        if (($this->peserta[0]['nama'] ?? '') === '') {
            $this->peserta[0]['nama'] = $this->nama;
        }
    }

    /**
     * Mengisi borang dari peserta Find Your Journey yang diserahkan.
     *
     * Bedanya dengan jalur antrean: yang dititipkan bukan paket dan tanggal,
     * melainkan VOUCHER. Peserta kuis belum memilih trip — itulah yang
     * sedang dirundingkan lewat telepon; yang sudah pasti cuma siapa dia dan
     * potongan apa yang berhak dipakainya.
     *
     * Titipannya DIHAPUS sesudah dipakai, sama seperti jalur antrean: admin
     * yang membuka layar ini lagi dari menu untuk rombongan yang sama sekali
     * lain tidak boleh mendapati nama orang tadi sudah terisi.
     */
    private function isikanDariFyj(): void
    {
        if ($this->dariFyj === '') {
            return;
        }

        $titipan = cache()->pull(
            \App\Livewire\Pages\Admin\Orcha\FindYourJourney\OrchaFyjList::kunciSerahTerima($this->dariFyj)
        );

        if (! is_array($titipan)) {
            /*
             | Titipannya hangus (15 menit) atau admin membuka alamatnya
             | langsung. Kode vouchernya TETAP dipakai: ia ada di alamat, bukan
             | di simpanan, dan itulah satu-satunya bagian yang tidak bisa
             | diketik ulang dengan benar dari ingatan. Nama dan nomornya
             | diketik admin seperti biasa.
             */
            $this->voucherFyj = $this->dariFyj;
            $this->segarkanPerkiraan();

            return;
        }

        $this->dariFyjNama = (string) ($titipan['nama'] ?? '');

        $this->nama = (string) ($titipan['nama'] ?? '');
        $this->whatsapp = (string) ($titipan['whatsapp'] ?? '');
        $this->email = (string) ($titipan['email'] ?? '');

        // Kosong kalau vouchernya sudah hangus atau sudah dipakai — layar
        // Find Your Journey yang memutuskannya, dan ia yang tahu sebabnya.
        $this->voucherFyj = (string) ($titipan['voucher_fyj'] ?? '');

        if (($this->peserta[0]['nama'] ?? '') === '') {
            $this->peserta[0]['nama'] = $this->nama;
        }

        // Perkiraan tagihannya diminta SEKARANG: potongan vouchernya harus
        // sudah terlihat sebelum admin menyebutkan angka lewat telepon.
        $this->segarkanPerkiraan();
    }

    /** Kunci draf per pengguna: dua admin di satu kantor tidak saling menimpa. */
    private function kunciDraf(): string
    {
        return 'orcha.daftarkan-rombongan.draf.'.(auth()->id() ?? 'tamu');
    }

    /**
     * Satu perubahan apa pun: perkiraannya disegarkan, drafnya disimpan.
     *
     * Dipasang di hook umum, bukan di belasan updatedX: yang menentukan
     * totalnya ada tujuh isian yang tersebar di tiga kartu, dan satu yang
     * terlewat berarti angka yang tertinggal basi di layar tanpa tanda.
     */
    /**
     * Nilai nama & titik jemput SEBELUM perubahan permintaan ini.
     *
     * private, jadi tidak ikut diserialkan — dan memang tidak perlu: ia cuma
     * dipakai di dalam satu permintaan, antara updating() dan updated().
     * Itulah yang membuat baris pertama bisa ikut berubah tanpa pernah
     * menimpa nama yang sudah diketik admin sendiri: yang ditimpa hanya
     * baris yang masih SAMA PERSIS dengan nilai lamanya.
     */
    private ?string $namaSebelum = null;

    private ?string $titikSebelum = null;

    public function updating(string $medan, $nilai): void
    {
        if ($medan === 'nama') {
            $this->namaSebelum = $this->nama;
        }

        if ($medan === 'titikJemput') {
            $this->titikSebelum = $this->titikJemput;
        }
    }

    public function updated(string $nama): void
    {
        if ($nama === 'nama' || $nama === 'titikJemput') {
            $this->ikutkanPemesanKeBarisPertama();
        }

        $penentuTagihan = [
            'paketId', 'keberangkatanId', 'jumlahPeserta', 'pendampingGratis',
            'hargaJual', 'kodeRujukan', 'voucherFyj', 'whatsapp', 'rabId', 'tanpaRab',
        ];

        if (in_array($nama, $penentuTagihan, true)) {
            $this->segarkanPerkiraan();
        }

        $this->simpanDraf();
    }

    /**
     * Angka tagihannya diminta ke Orcha, tidak dihitung di sini.
     *
     * Memindahkan rumusnya ke lemon berarti dua hitungan untuk angka yang
     * sama, dan dua hitungan akan menyimpang suatu hari — tingkat promonya
     * berubah, atau potongan rujukannya disetel ulang. Yang menyimpang
     * diam-diam adalah angka yang sudah dibacakan ke pelanggan.
     *
     * Gagal berarti perkiraannya DIBUANG, bukan dibiarkan basi: angka lama
     * yang bertahan di layar sesudah jumlah pesertanya diubah lebih
     * berbahaya daripada tidak ada angka sama sekali.
     */
    public function segarkanPerkiraan(): void
    {
        if ($this->paketId === '' || (int) $this->jumlahPeserta < 1) {
            $this->perkiraan = [];
            $this->perkiraanUntuk = '';

            return;
        }

        $parameter = array_filter([
            'travel_package_id' => (int) $this->paketId,
            'keberangkatan_id' => $this->keberangkatanId !== '' ? (int) $this->keberangkatanId : null,
            'jumlah_peserta' => (int) $this->jumlahPeserta,
            'pendamping_gratis' => (int) ($this->pendampingGratis ?: 0),
            'harga_jual' => $this->angkaDari($this->hargaJual) ?: null,
            'kode_rujukan' => $this->kodeRujukan ?: null,
            'voucher_fyj' => $this->voucherFyj ?: null,
            'whatsapp' => $this->whatsapp ?: null,
        ], fn ($nilai) => $nilai !== null);

        /*
         | Pertanyaan yang jawabannya sudah dipegang TIDAK ditanyakan lagi.
         |
         | Hook ini berjalan pada tiap perubahan isian, dan sebagian besar
         | perubahan tidak menggeser satu pun angka yang menentukan tagihan —
         | mengetik nama peserta, misalnya. Tanpa penjaga ini tiap ketukan
         | membayar satu perjalanan bolak-balik ke Orcha, dan borang
         | terpanjang di lemon jadi borang paling lambat.
         */
        $tanda = md5(serialize($parameter));

        if ($tanda === $this->perkiraanUntuk && $this->perkiraan !== []) {
            return;
        }

        try {
            $jawab = $this->orcha()->ambil('/pendaftaran/perkiraan', $parameter);

            $this->perkiraan = $jawab['data'] ?? [];
            $this->perkiraanUntuk = $tanda;
        } catch (OrchaTidakTerjangkau) {
            $this->perkiraan = [];
            $this->perkiraanUntuk = '';
        }
    }

    /**
     * Pemesan yang sudah pernah memesan, dicari dari nama atau nomornya.
     *
     * Sekolah yang sama mengirim rombongan tiap tahun, dan namanya diketik
     * ulang tiap kali — lengkap dengan nomor yang bisa berbeda satu angka
     * dari yang tersimpan. Nomor yang berbeda satu angka berarti dua
     * pelanggan berbeda di seluruh laporan, dan riwayatnya terpotong dua.
     */
    public function cariPemesan(): void
    {
        $cari = trim($this->pemesanCari);

        $this->pemesanDicari = true;
        $this->pemesanGagal = false;

        if (mb_strlen($cari) < 3) {
            $this->hasilPemesan = [];

            return;
        }

        try {
            $jawab = $this->orcha()->ambil('/pelanggan', ['cari' => $cari, 'per_halaman' => 8]);
        } catch (OrchaTidakTerjangkau) {
            /*
             | Gagal menyambung TIDAK disamarkan jadi "tidak ada yang cocok".
             |
             | Dilaporkan 23 Des 2026: "belum jalan untuk pencarian nya".
             | Sebelum ini kedua keadaan menghasilkan kalimat yang sama —
             | "Tidak ada yang cocok dengan ... berarti pemesan baru" — jadi
             | admin yang Orcha-nya sedang mati menyimpulkan sekolah langganan
             | itu belum pernah memesan, lalu mengetik ulang nomornya dari
             | ingatan. Nomor yang meleset satu angka memecah riwayatnya jadi
             | dua pelanggan, dan itulah yang semula hendak dicegah kotak ini.
             */
            $this->hasilPemesan = [];
            $this->pemesanGagal = true;

            return;
        }

        /*
         | Barisnya DISARING, bukan dipakai apa adanya.
         |
         | Yang digambar memanggil $orang['nama'] langsung, jadi satu baris
         | berbentuk lain — jawaban yang terbungkus beda, atau galat yang
         | terlanjur ber-HTTP 200 — mematikan seluruh layar dengan "Undefined
         | array key". Terbukti saat uji pencarian ini ditulis: tiruan yang
         | salah sasaran membuat render MELEDAK, bukan sekadar kosong.
         */
        $this->hasilPemesan = collect($jawab['data'] ?? [])
            ->filter(fn ($baris) => is_array($baris)
                && (($baris['nama'] ?? null) !== null || ($baris['whatsapp'] ?? null) !== null))
            ->take(8)
            ->values()
            ->all();
    }

    public function pakaiPemesan(int $nomor): void
    {
        $orang = $this->hasilPemesan[$nomor] ?? null;

        if (! $orang) {
            return;
        }

        $this->nama = (string) ($orang['nama'] ?? '');
        $this->whatsapp = (string) ($orang['whatsapp'] ?? '');

        // Surel TIDAK ditimpa dengan kosong: yang tersimpan di layar bisa
        // saja baru saja diketik admin, dan pelanggan lama kerap belum
        // pernah memberikan alamatnya.
        if (filled($orang['email'] ?? null)) {
            $this->email = (string) $orang['email'];
        }

        $this->hasilPemesan = [];
        $this->pemesanCari = '';
        $this->pemesanDicari = false;
        $this->pemesanGagal = false;

        // Lewat jalur yang SAMA dengan ketikan tangan. Pemesan yang dipilih
        // dari pencarian bukan pemesan yang berbeda jenisnya — kalau baris 1
        // tidak ikut di sini, "ikut pemesan" jadi aturan yang berlaku
        // setengah waktu, dan aturan setengah waktu tidak bisa dipelajari.
        $this->ikutkanPemesanKeBarisPertama();

        $this->segarkanPerkiraan();
    }

    public function tutupCariPemesan(): void
    {
        $this->hasilPemesan = [];
        $this->pemesanCari = '';
        $this->pemesanDicari = false;
        $this->pemesanGagal = false;
    }

    /**
     * Draf disimpan di sisi peladen, bukan di peramban.
     *
     * localStorage hilang bersama tab penyamaran, tidak ikut pindah komputer,
     * dan tidak bisa diuji. Cache peladen bisa ketiganya.
     *
     * Hanya disimpan kalau ada yang benar-benar hilang bila lenyap: borang
     * kosong yang tersimpan berarti pita "ada draf" muncul tiap kali layar
     * dibuka, dan pita yang selalu muncul berhenti dibaca.
     */
    public function simpanDraf(): void
    {
        $adaNama = collect($this->peserta)
            ->contains(fn ($b) => trim((string) ($b['nama'] ?? '')) !== '');

        if (trim($this->nama) === '' && $this->paketId === '' && ! $adaNama) {
            return;
        }

        cache()->put($this->kunciDraf(), [
            'pada' => now()->toDateTimeString(),
            'isi' => $this->isiDraf(),
        ], now()->addDays(2));
    }

    /** @return array<string, mixed> */
    private function isiDraf(): array
    {
        return [
            'paketId' => $this->paketId,
            'keberangkatanId' => $this->keberangkatanId,
            'rabId' => $this->rabId,
            'tanpaRab' => $this->tanpaRab,
            'nama' => $this->nama,
            'whatsapp' => $this->whatsapp,
            'email' => $this->email,
            'titikJemput' => $this->titikJemput,
            'jemputKetik' => $this->jemputKetik,
            'jumlahPeserta' => $this->jumlahPeserta,
            'pendampingGratis' => $this->pendampingGratis,
            'hargaJual' => $this->hargaJual,
            'hargaModal' => $this->hargaModal,
            'biayaTetap' => $this->biayaTetap,
            'kodeRujukan' => $this->kodeRujukan,
            'voucherFyj' => $this->voucherFyj,
            'catatan' => $this->catatan,
            'catatanInternal' => $this->catatanInternal,
            'peserta' => $this->peserta,
        ];
    }

    public function pulihkanDraf(): void
    {
        $draf = cache()->get($this->kunciDraf());

        foreach ($draf['isi'] ?? [] as $nama => $nilai) {
            if (property_exists($this, $nama)) {
                $this->{$nama} = $nilai;
            }
        }

        // RAB-nya ikut dibaca ulang: yang tersimpan cuma nomornya, sedangkan
        // seluruh angka dan kalimat di layar datang dari rabTerpilih.
        if ($this->rabId !== '') {
            $this->updatedRabId();
        }

        $this->drafPada = '';
        $this->segarkanPerkiraan();

        $this->dispatch('order-updated', message: 'Isian yang belum sempat disimpan sudah dipulihkan.');
    }

    public function buangDraf(): void
    {
        cache()->forget($this->kunciDraf());
        $this->drafPada = '';
    }

    /**
     * Langkah mana yang sudah beres — penanda kemajuan di kepala layar.
     *
     * Bukan hiasan: borang ini empat kartu dan bisa empat puluh baris, jadi
     * "masih kurang apa" tidak bisa dijawab dengan melihat. Yang ditandai
     * belum beres persis syarat yang akan menolak penyimpanan, supaya
     * penandanya tidak pernah hijau pada borang yang akan ditolak.
     *
     * @return array<int, array{nama: string, selesai: bool}>
     */
    public function langkah(): array
    {
        $nama = collect($this->peserta)
            ->filter(fn ($b) => trim((string) ($b['nama'] ?? '')) !== '')
            ->count();

        $sisa = $this->sisaKursi();

        /*
         | TIDAK ADA LAGI yang menggambar daftar ini di layar.
         |
         | Pilnya dulu berjajar di kepala halaman. Pemilik proyek membacanya
         | sebagai deretan tab ("itu button atau apa?") lalu memutuskan
         | penandanya tidak penting, dan pil yang terbaca sebagai navigasi
         | padahal bukan lebih merugikan daripada tidak ada penanda.
         |
         | Hitungannya ditahan karena ia menyalin PERSIS syarat yang akan
         | menolak penyimpanan, dan ujinya di OrchaRombonganLengkapTest itulah
         | yang menangkap kalau syarat di simpan() berubah sendiri.
         */
        return [
            ['nama' => 'RAB', 'selesai' => $this->rabId !== '' || $this->tanpaRab || $this->paketPerKeberangkatan()],
            ['nama' => 'Paket & pemesan', 'selesai' => ($this->paketId !== '' || $this->paketDibuatkan())
                && trim($this->nama) !== '' && trim($this->whatsapp) !== ''],
            ['nama' => 'Harga', 'selesai' => $this->hargaDipakai() > 0],
            ['nama' => 'Peserta', 'selesai' => (int) $this->jumlahPeserta >= 1
                && $nama <= (int) $this->jumlahPeserta
                && ($sisa === null || $sisa >= (int) $this->jumlahPeserta)],
        ];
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

        /*
         | Ketiga kotak uangnya ikut terisi SEKARANG, di mount.
         |
         | Jalur ini menyetel paketId langsung, tanpa melewati
         | updatedPaketId(). Tanpa baris ini layar yang dibuka dari klik
         | tanggal di kalender tampil dengan paket terpilih tetapi kotak uang
         | kosong — satu-satunya jalur masuk yang berbeda dari yang lain, dan
         | justru jalur yang paling sering dipakai.
         */
        $this->isiAngkaOtomatis();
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
        $this->angkaJadiMilikAdmin();
    }

    public function updatedHargaModal(): void
    {
        $this->hargaModal = $this->keRupiah($this->angkaDari($this->hargaModal));
        $this->angkaJadiMilikAdmin();
    }

    public function updatedBiayaTetap(): void
    {
        $this->biayaTetap = $this->keRupiah($this->angkaDari($this->biayaTetap));
        $this->angkaJadiMilikAdmin();
    }

    /**
     * Angka yang DIKETIK tangan berpindah kepemilikan ke admin.
     *
     * Tanpa ini ada lubang yang menimpa uang tanpa tanda: paket yang belum
     * berharga membuat ketiga kotaknya terbuka, admin mengetik harga
     * rundingan di sana, lalu mengganti paketnya — dan isiAngkaOtomatis()
     * menimpa ketikannya dengan angka paket baru karena angkaManual masih
     * false. Tidak ada galat, tidak ada peringatan; yang berubah cuma
     * tagihan yang sudah disebutkan ke pelanggan.
     *
     * Hanya berlaku saat kotaknya memang TERBUKA. Yang terkunci tidak bisa
     * diketik di peramban, dan menandainya manual dari sini berarti satu
     * pemformatan ulang biasa diam-diam memutus layar ini dari RAB-nya.
     */
    private function angkaJadiMilikAdmin(): void
    {
        if (! $this->angkaTerkunci()) {
            $this->angkaManual = true;
        }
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
            ($this->modalDipakai() * $orang + $this->angkaDari($this->biayaTetap)) / $orang
        );
    }

    /** Untung yang diperkirakan dari angka yang sedang diketik. */
    public function perkiraanUntung(): int
    {
        return $this->totalTagihan()
            - $this->modalDipakai() * max(1, (int) $this->jumlahPeserta)
            - $this->angkaDari($this->biayaTetap);
    }

    /**
     * Total yang benar-benar ditagihkan, dipakai layar sebagai ringkasan.
     *
     * Angka Orcha menang bila ada — ia yang tahu promo rombongan dan potongan
     * rujukan. Hitungan lokal di bawahnya adalah jaring pengaman untuk saat
     * Orcha tidak menyahut, dan tetap benar selama tidak ada keduanya.
     */
    public function totalTagihan(): int
    {
        if (array_key_exists('total', $this->perkiraan)) {
            return (int) $this->perkiraan['total'];
        }

        $ditagih = max(0, (int) $this->jumlahPeserta - (int) ($this->pendampingGratis ?: 0));

        return $this->hargaDipakai() * $ditagih;
    }

    /** Potongan yang dikurangkan Orcha; nol bila tidak ada atau belum terhitung. */
    public function potonganPromo(): int
    {
        return (int) ($this->perkiraan['promo_potongan'] ?? 0);
    }

    public function potonganRujukan(): int
    {
        return (int) ($this->perkiraan['rujukan_potongan'] ?? 0);
    }

    /** Benar bila ada potongan apa pun yang membuat total berbeda dari harga x orang. */
    public function adaPotongan(): bool
    {
        return $this->potonganPromo() + $this->potonganRujukan() > 0;
    }

    /**
     * Harga publik per orang untuk paket — dan tanggal — yang sedang dipilih.
     *
     * Open trip TIDAK dirundingkan: harganya sudah dipajang di website, dan
     * itu pula yang dibekukan Orcha ke pendaftaran begitu kotak harga di
     * layar ini dibiarkan kosong. Tetapi sampai 8 Des 2026 lemon tidak pernah
     * tahu angkanya, jadi yang terlihat admin cuma tiga kotak uang kosong
     * dengan "Total tagihan: menunggu harga & jumlah" di bawahnya — kalimat
     * yang terbaca sebagai "isi dulu". Yang diisi lalu angka dari ingatan,
     * dan open trip yang dijual Rp 785.000 di website masuk dengan harga
     * tahun lalu. Tidak ada galat; selisihnya ditanggung perusahaan, tiap
     * orang.
     *
     * Tanggal menang atas paket: akhir pekan dan musim ramai dijual lebih
     * mahal lewat harga di keberangkatan, dan ITU yang ditagih.
     *
     * null berarti paketnya memang belum berharga — private trip & study tour
     * dihitung per rombongan lewat RAB, dan nolnya tersimpan sebagai 0 karena
     * kolomnya tidak boleh kosong.
     */
    public function hargaPublik(): ?int
    {
        $kb = $this->keberangkatanTerpilih();

        $harga = (int) ($kb !== []
            ? ($kb['harga'] ?? 0)
            : ($this->paketRujukan()['harga'] ?? 0));

        return $harga > 0 ? $harga : null;
    }

    /** Modal per orang yang tersimpan di paket/tanggalnya. */
    public function modalPublik(): ?int
    {
        $kb = $this->keberangkatanTerpilih();

        $modal = (int) ($kb !== []
            ? ($kb['harga_modal'] ?? 0)
            : ($this->paketRujukan()['harga_modal'] ?? 0));

        return $modal > 0 ? $modal : null;
    }

    /**
     * Harga yang BENAR-BENAR akan dibekukan Orcha.
     *
     * Mengikuti aturan Orcha persis: yang diketik menang, kosong jatuh ke
     * harga publik. Ditaruh di satu tempat supaya total tagihan, perkiraan
     * untung, dan kalimat di layar tidak pernah bercerita berbeda-beda.
     */
    public function hargaDipakai(): int
    {
        $diketik = $this->angkaDari($this->hargaJual);

        return $diketik > 0 ? $diketik : (int) $this->hargaPublik();
    }

    /** Modal per orang yang benar-benar dipakai, dengan aturan yang sama. */
    public function modalDipakai(): int
    {
        $diketik = $this->angkaDari($this->hargaModal);

        return $diketik > 0 ? $diketik : (int) $this->modalPublik();
    }

    /**
     * Baris paket yang sedang dipilih, apa adanya dari rujukan Orcha.
     *
     * @return array<string, mixed>
     */
    private function paketRujukan(): array
    {
        if ($this->paketId === '') {
            return [];
        }

        return collect($this->rujukan('paket_wisata'))
            ->firstWhere('id', (int) $this->paketId) ?? [];
    }

    /**
     * Membawa layar ke isian yang ditolak.
     *
     * Dipisah jadi metode supaya ketiga jalan penolakan — validasi biasa,
     * penjaga RAB, dan penjaga jumlah peserta — memakai perilaku yang sama.
     * Yang mendengarkan di sisi peramban menggulir ke isiannya lalu
     * menyorotnya sebentar; tanpa sorotan itu, borang sepanjang ini tetap
     * menyisakan pertanyaan "yang mana".
     */
    private function tuntunKeGalat(string $isian): void
    {
        $this->dispatch('gulir-ke-galat', isian: $isian);
    }

    /** Satu baris peserta yang masih kosong. */
    /**
     * Pemesan boleh ikut berangkat sebagai peserta nomor satu?
     *
     * Private trip & open trip: ya. Yang menelepon adalah orang yang ikut,
     * dan mengetik namanya dua kali — di "Nama pemesan" lalu di baris 1 —
     * adalah pekerjaan yang tidak menambah satu pun keterangan baru.
     *
     * Study tour: TIDAK, dan ini bukan kehati-hatian berlebih. Sejak
     * 23 Des 2026 "Nama pemesan" di study tour memang diminta berisi nama
     * SEKOLAH ("SMA Negeri 1 Klaten") — itu yang ditagih dan yang tercetak
     * di surat konfirmasi. Menyalinnya ke baris peserta berarti nama sekolah
     * berdiri di manifes panggil-nama sebagai penumpang, lalu tour leader
     * memanggilnya di pagi keberangkatan dan tidak ada yang menyahut.
     *
     * Titik jemputnya TETAP ikut untuk ketiga jenis — "halaman sekolah"
     * memang titik yang benar untuk peserta pertama, siapa pun dia.
     */
    public function pemesanJadiPesertaPertama(): bool
    {
        return $this->jenisRombongan() !== 'study_tour';
    }

    /**
     * Baris peserta PERTAMA mengikuti pemesan; baris 2 dan seterusnya tidak.
     *
     * Permintaan pemilik proyek 23 Des 2026: "pada inputan 1 nama titik
     * jemput mengikuti pemesan, baru yang ke-2 dst itu jika ada tambahan
     * peserta input manual."
     *
     * Yang ditimpa HANYA baris yang masih kosong atau yang isinya masih sama
     * persis dengan nilai pemesan sebelumnya. Tanpa syarat itu, membetulkan
     * satu huruf di "Nama pemesan" akan menghapus nama yang sudah diketik
     * admin di baris 1 — dan yang menemukannya tour leader, di manifes.
     */
    private function ikutkanPemesanKeBarisPertama(): void
    {
        if (! isset($this->peserta[0])) {
            return;
        }

        if ($this->pemesanJadiPesertaPertama()) {
            $kini = trim((string) ($this->peserta[0]['nama'] ?? ''));

            if ($kini === '' || $kini === trim((string) $this->namaSebelum)) {
                $this->peserta[0]['nama'] = trim($this->nama);
            }
        }

        $titik = trim((string) ($this->peserta[0]['titik_jemput'] ?? ''));

        if ($titik === '' || $titik === trim((string) $this->titikSebelum)) {
            $this->peserta[0]['titik_jemput'] = trim($this->titikJemput);
        }
    }

    private function barisKosong(): array
    {
        return ['nama' => '', 'titik_jemput' => '', 'jenis_kelamin' => ''];
    }

    public function tambahBaris(): void
    {
        $this->peserta[] = $this->barisKosong();
    }

    /**
     * Menyamakan banyak baris dengan jumlah peserta yang diisi.
     *
     * Rombongan 42 orang dengan 12 nama MENYISAKAN 30 baris kosong, bukan 12
     * baris saja. Sebelumnya kartunya menyebut "12 dari 42" sementara yang
     * tergambar cuma dua belas kotak — dan yang hendak melengkapinya tidak
     * punya tempat untuk mengetik tanpa menekan "Tambah baris" tiga puluh
     * kali.
     *
     * Baris berisi TIDAK pernah dibuang walau jumlahnya diturunkan: nama yang
     * hilang karena admin salah ketik angka adalah pekerjaan setengah jam
     * yang lenyap tanpa peringatan. Yang menyusut hanya kelebihan baris
     * kosong di ekornya.
     */
    private function samakanBaris(): void
    {
        $target = max(1, min(200, (int) $this->jumlahPeserta));

        while (count($this->peserta) < $target) {
            $this->peserta[] = $this->barisKosong();
        }

        while (count($this->peserta) > $target
            && trim((string) ($this->peserta[count($this->peserta) - 1]['nama'] ?? '')) === '') {
            array_pop($this->peserta);
        }

        $this->peserta = array_values($this->peserta);
    }

    public function updatedJumlahPeserta(): void
    {
        $this->samakanBaris();
    }

    public function hapusBaris(int $nomor): void
    {
        unset($this->peserta[$nomor]);
        $this->peserta = array_values($this->peserta);

        if ($this->peserta === []) {
            $this->peserta = [$this->barisKosong()];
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
        /*
         | Layarnya kembali ke tab baris begitu tempelannya masuk.
         |
         | Tetap di tab tempelan, yang terlihat cuma kotak yang baru saja
         | dikosongkan — dan yang membacanya menyimpulkan tempelannya gagal,
         | lalu menempelkannya lagi. Nama-namanya ada; cuma di panel yang
         | sedang tidak tergelar.
         |
         | Lewat pilihCara(), BUKAN dengan menyetel caraPeserta langsung.
         | Study tour bawaannya tab Tempel, dan bawaan itu menang selama
         | belum ada yang dipilih sendiri — jadi caraPeserta yang disetel di
         | sini akan diabaikan caraAktif(), dan empat puluh nama yang baru
         | ditempel tetap tidak terlihat satu pun. Persis kerusakan yang
         | hendak dicegah komentar di atas, dalam bentuk yang baru.
         */
        $this->pilihCara('ketik');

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
        // Alasan yang sama dengan tempel(): hasil bacaannya ada di tab
        // baris, bukan di pengunggahnya — dan lewat pilihCara() dengan alasan
        // yang sama pula, supaya bawaan jenis tidak menimpanya.
        $this->pilihCara('ketik');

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
                // Kosong bila daftarnya tidak menyebutkannya — pembagian kamar
                // tidak pernah menebak jenis kelamin dari nama.
                'jenis_kelamin' => $satu['jenis_kelamin'] ?? '',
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
     * Tiga angka uang yang SUDAH diputuskan di tempat lain, beserta asalnya.
     *
     * Urutan kerja yang disepakati pemilik proyek: RAB dan itinerary disusun
     * lebih dulu, paketnya menyusul sebagai wadah. Jadi pada saat layar ini
     * dibuka, harga per orang, modal per orang, dan biaya tetap rombongan
     * hampir selalu SUDAH ada — pertanyaannya cuma dari mana.
     *
     * Urutan sumbernya menurun dari yang paling khusus ke yang paling umum:
     *
     *   1. RAB rombongan ini (dipilih di kartu 1). Private trip & study tour:
     *      satu RAB satu rombongan, dan angkanya memang milik rombongan ini.
     *   2. RAB di belakang paketnya. Open trip: RAB-nya menghitung seluruh
     *      keberangkatan, tetapi harga dan modal PER ORANG-nya tetap angka
     *      yang sah untuk tiap kursi di dalamnya.
     *   3. Harga & modal yang tersimpan di paket atau tanggalnya. Jalan
     *      terakhir, untuk paket lama yang memang tidak lahir dari RAB.
     *
     * @return array{harga: int, modal: int, tetap: int, sumber: ?string, kode: ?string}
     */
    public function angkaOtomatis(): array
    {
        $kosong = ['harga' => 0, 'modal' => 0, 'tetap' => 0, 'sumber' => null, 'kode' => null];

        if ($this->rabTerpilih !== []) {
            $r = $this->rabTerpilih;

            return [
                'harga' => (int) ($r['harga_jual'] ?? 0),
                'modal' => (int) ($r['harga_modal'] ?? 0),
                'tetap' => (int) ($r['biaya_tetap'] ?? 0),
                'sumber' => 'rab',
                'kode' => $r['kode'] ?? null,
            ];
        }

        $rabPaket = $this->rabPaket();
        $angka = $rabPaket['angka'] ?? null;

        if (is_array($angka)) {
            return [
                'harga' => (int) ($angka['harga_jual'] ?? 0),
                'modal' => (int) ($angka['harga_modal'] ?? 0),
                'tetap' => (int) ($angka['biaya_tetap'] ?? 0),
                'sumber' => 'rab-paket',
                'kode' => $rabPaket['kode'] ?? null,
            ];
        }

        $harga = (int) $this->hargaPublik();
        $modal = (int) $this->modalPublik();

        if ($harga <= 0 && $modal <= 0) {
            return $kosong;
        }

        /*
         | Biaya tetap NOL, bukan dibiarkan apa adanya.
         |
         | Paket tidak punya kolom biaya tetap — ia hanya ada di RAB. Nol di
         | sini berarti "paket ini tidak memberi tahu", dan itulah yang benar:
         | menebaknya dari angka rombongan sebelumnya persis cacat yang
         | kolom ini dibuat untuk mencegah.
         */
        return ['harga' => $harga, 'modal' => $modal, 'tetap' => 0, 'sumber' => 'paket', 'kode' => null];
    }

    /** Benar bila ketiga kotak uang sedang dikunci karena diisi sendiri. */
    public function angkaTerkunci(): bool
    {
        return ! $this->angkaManual && $this->angkaOtomatis()['sumber'] !== null;
    }

    /**
     * Menuliskan angka otomatis ke ketiga kotaknya.
     *
     * DITULIS, bukan cuma dipakai sebagai cadangan di belakang layar.
     *
     * Sebelumnya ketiganya cuma jadi placeholder abu-abu, dan placeholder
     * bukan nilai: yang terbaca admin adalah kotak KOSONG dengan contoh di
     * dalamnya — contoh yang dua di antaranya bahkan dikarang ("500.000",
     * "3.000.000"). Yang terjadi berikutnya bisa ditebak: kotak kosong
     * diisi angka dari ingatan, dan laporan keuntungan memakai angka yang
     * tidak pernah disetujui siapa pun.
     */
    private function isiAngkaOtomatis(): void
    {
        if ($this->angkaManual) {
            return;
        }

        $a = $this->angkaOtomatis();

        if ($a['sumber'] === null) {
            return;
        }

        /*
         | Nol ditulis "0", bukan kosong.
         |
         | keRupiah() menampilkan nol sebagai kosong, dan itu benar untuk isian
         | opsional yang memang dibiarkan: kosong berarti "tidak diisi". Di sini
         | kotaknya TERKUNCI dan nilainya berasal dari RAB, jadi kosong punya
         | arti yang berbeda dan lebih buruk — kotak kosong yang tidak bisa
         | diketik terbaca sebagai layar rusak, dan yang membacanya menekannya
         | berulang kali sebelum menyerah. "0" mengatakan apa yang sebenarnya
         | disebut RAB-nya.
         */
        $nol = fn (int $n): string => $n > 0 ? $this->keRupiah($n) : '0';

        $this->hargaJual = $nol($a['harga']);
        $this->hargaModal = $nol($a['modal']);
        $this->biayaTetap = $nol($a['tetap']);

        $this->resetValidation(['hargaJual', 'hargaModal', 'biayaTetap']);
    }

    /**
     * Nama sumber angkanya, siap dibaca orang.
     *
     * Disebut, bukan disembunyikan. Tiga kotak uang yang terisi sendiri tanpa
     * menyebut dari mana membuat admin punya dua dugaan yang sama masuk akal:
     * angka itu datang dari RAB, atau tertinggal dari rombongan sebelumnya.
     * Yang kedua pernah benar-benar terjadi pada biaya tetap.
     */
    public function sumberAngkaLabel(): string
    {
        $a = $this->angkaOtomatis();

        /*
         | Yang disebut KODENYA saja, dan awalan "RAB" tidak ditempel di depan
         | kode yang sudah berawalan begitu.
         |
         | Terpotret pada tangkapan pertama: "Terisi dari RAB RAB-2610-TUSA,
         | RAB paket ini" — tiga kali kata RAB dalam satu kalimat, dan yang
         | membacanya berhenti membaca kalimat itu. Kalimatnya juga membedakan
         | hal yang tidak perlu dibedakan: RAB yang dipilih tangan dan RAB
         | milik paketnya sama-sama sudah dinamai oleh kodenya sendiri.
         */
        if (in_array($a['sumber'], ['rab', 'rab-paket'], true)) {
            $kode = (string) ($a['kode'] ?? '');

            if ($kode === '') {
                return 'RAB rombongan ini';
            }

            return str_starts_with($kode, 'RAB') ? $kode : 'RAB '.$kode;
        }

        if ($a['sumber'] !== 'paket') {
            return '';
        }

        $tanggal = $this->keberangkatanTerpilih()['rentang_tanggal'] ?? '';

        /*
         | Rentang tanggalnya tidak boleh PATAH di tengah.
         |
         | Terpotret pemilik proyek 24 Des 2026 di kartu Peserta: keterangan
         | di bawah total tagihan membungkus jadi "… dari harga paket tanggal
         | 11 – 12" lalu "Januari 2027" sendirian di baris berikutnya. Hari
         | yang terpisah dari bulannya berhenti terbaca sebagai satu tanggal,
         | dan yang membacanya mengira ada dua keterangan.
         |
         | Spasi tak-putusnya ditaruh DI SINI, bukan di Blade: kalau label ini
         | dibungkus nowrap di layar, seluruh kalimatnya ikut nowrap dan lajur
         | 277px di 390 melebarkan halaman — gulir mendatar, angka pertama
         | dari tujuh.
         */
        $tanggal = str_replace(' ', "\u{00A0}", $tanggal);

        return $tanggal === '' ? 'harga paket' : 'harga paket tanggal '.$tanggal;
    }

    /** Admin mengambil alih ketiga angkanya; isian terbuka, pengisian berhenti. */
    public function ubahAngkaManual(): void
    {
        $this->angkaManual = true;
    }

    /** Kembali mengikuti RAB/paket — dan angkanya ditulis ulang saat itu juga. */
    public function pakaiAngkaOtomatis(): void
    {
        $this->angkaManual = false;
        $this->isiAngkaOtomatis();
    }

    /**
     * Benar bila harga paketnya BERBEDA dari harga jual di RAB-nya.
     *
     * Tidak dipilih diam-diam salah satunya: yang satu dibaca pelanggan di
     * website, yang satu disetujui di RAB, dan keduanya seharusnya angka yang
     * sama. Kalau berbeda, ada yang lupa diperbarui — dan layar yang memilih
     * sendiri membuat kelupaan itu hidup berbulan-bulan tanpa ada yang tahu.
     */
    public function hargaPaketBedaDariRab(): bool
    {
        $angka = $this->rabPaket()['angka'] ?? null;

        if (! is_array($angka) || $this->rabTerpilih !== []) {
            return false;
        }

        $publik = (int) $this->hargaPublik();

        return $publik > 0 && $publik !== (int) ($angka['harga_jual'] ?? 0);
    }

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

        /*
         | Ketiga angkanya lewat SATU pintu, isiAngkaOtomatis().
         |
         | Dulu ditulis langsung di sini, dan pintu kedua itulah yang membuat
         | jalur paket tertinggal: RAB mengisi kotaknya, paket tidak, dan
         | tidak ada satu tempat pun yang bisa dibaca untuk tahu kenapa.
         | Memilih RAB juga MEMBATALKAN pengambilalihan manual — yang baru
         | saja dipilih admin lebih baru daripada angka yang diketiknya tadi.
         */
        $this->angkaManual = false;
        $this->isiAngkaOtomatis();

        $this->nama = $this->nama ?: (string) ($r['nama_pelanggan'] ?? '');
        $this->whatsapp = $this->whatsapp ?: (string) ($r['whatsapp'] ?? '');
        $this->email = $this->email ?: (string) ($r['email'] ?? '');

        $this->ikutkanPemesanKeBarisPertama();

        /*
         | Catatan RAB ikut disalin, dengan kodenya di depan.
         |
         | "Minta bus seat 2-2" diketik panitia sekali saat RAB disusun, lalu
         | hilang begitu rombongannya pindah ke pendaftaran — dan yang
         | membacanya di hari H adalah tour leader, yang tidak pernah membuka
         | RAB. Kodenya ikut supaya asalnya bisa ditelusuri dari catatan itu
         | sendiri.
         */
        if ($this->catatan === '' && filled($r['catatan'] ?? null)) {
            $this->catatan = '[RAB '.$r['kode'].'] '.$r['catatan'];
        }

        $this->cocokkanTanggalRab();
        $this->samakanBaris();

        $this->resetValidation(['rabId', 'jumlahPeserta', 'paketId', 'keberangkatanId']);
    }

    /**
     * Memilihkan tanggal keberangkatan yang cocok dengan tanggal mulai RAB.
     *
     * Satu paket bisa dijual untuk tiga tanggal, dan inilah isian yang paling
     * sering keliru: rombongan yang sudah sepakat 11–13 Desember tercatat di
     * 27–29 November, lalu tanggal yang salah itu mengalir ke kuota, batas
     * pelunasan, dan surat konfirmasinya — tanpa satu pun galat.
     *
     * Hanya dipilihkan bila TEPAT SATU yang cocok. Dua rombongan berangkat di
     * tanggal yang sama bukan hal aneh, dan menebak salah satunya persis
     * mengulang kesalahan yang hendak dicegah.
     */
    private function cocokkanTanggalRab(): void
    {
        $tanggal = $this->rabTerpilih['tanggal_mulai'] ?? null;

        if (! $tanggal) {
            return;
        }

        $cocok = collect($this->keberangkatanPaket())
            ->filter(fn ($k) => ($k['tanggal_berangkat'] ?? null) === $tanggal)
            ->values();

        if ($cocok->count() === 1) {
            $this->keberangkatanId = (string) $cocok[0]['id'];
        }
    }

    /** Melepas RAB-nya; angka yang tersalin DIBIARKAN supaya tidak hilang. */
    public function lepasRab(): void
    {
        $this->rabId = '';
        $this->rabTerpilih = [];

        /*
         | Angka yang tersalin DIBIARKAN, dan karena itu kepemilikannya
         | berpindah ke admin.
         |
         | Tanpa baris ini isiAngkaOtomatis() akan menimpanya dengan angka
         | paket pada sentuhan berikutnya — dan yang baru saja melepas RAB
         | justru sedang mengatakan bahwa rombongan ini berbeda.
         */
        $this->angkaManual = true;
        $this->resetValidation('rabId');
    }

    /**
     * Melepas RAB yang tertaut padahal jenisnya tidak menautkan RAB.
     *
     * Berbeda dari lepasRab(), dan bedanya ada pada kepemilikan angka.
     * lepasRab() menyerahkan ketiga angka uang kepada admin — orang yang
     * menekannya memang sedang menyatakan rombongan ini berbeda dari
     * RAB-nya. Di sini sebaliknya: yang dilepas adalah RAB yang memang
     * tidak pernah berhak ada, dan angka yang sah untuk pendaftaran open
     * trip adalah angka PAKETNYA. Dibiarkan manual, harga RAB rombongan
     * lain tertinggal di kotaknya dan tersimpan tanpa pernah dipertanyakan.
     */
    public function lepasRabNyasar(): void
    {
        $this->rabId = '';
        $this->rabTerpilih = [];
        $this->angkaManual = false;
        $this->isiAngkaOtomatis();
        $this->resetValidation('rabId');
    }

    /**
     * Pertanyaan kembarannya DICABUT begitu isiannya berubah.
     *
     * Jawaban "ya, ini rombongan kedua" berlaku untuk kiriman yang sedang
     * ditanyakan. Dibiarkan menempel, admin yang membetulkan nomornya —
     * ternyata salah ketik, bukan rombongan kedua — tetap mengirim penanda
     * paksa, dan kembaran yang sebenarnya lolos tanpa ditanyakan lagi.
     */
    public function lupakanKembaran(): void
    {
        $this->kembaran = [];
        $this->kembaranPesan = '';
    }

    public function updatedWhatsapp(): void
    {
        $this->lupakanKembaran();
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
    /**
     * Benar bila paket yang dipilih dijual per kursi (open trip).
     *
     * Dibaca dari RAB di belakang paketnya, bukan dari kategori paketnya:
     * kategori ditulis admin dan dipakai untuk mengelompokkan di katalog,
     * sedangkan yang menentukan apakah modalnya dihitung per keberangkatan
     * atau per rombongan adalah jenis RAB-nya. Keduanya bisa berbeda, dan
     * yang mengatur uang adalah yang kedua.
     */
    public function paketPerKeberangkatan(): bool
    {
        return (bool) ($this->rabPaket()['per_keberangkatan'] ?? false);
    }

    /**
     * Paketnya akan DIBUATKAN Orcha dari RAB ini, jadi tidak perlu dipilih.
     *
     * Private trip & study tour disusun di RAB dulu; paketnya cuma wadah
     * supaya pendaftarannya punya tempat berdiri. Wadah itu tidak pernah ada
     * sampai seseorang membuatnya dengan tangan di borang paket — dan sampai
     * 8 Des 2026 itulah yang harus dilakukan admin: RAB-nya sudah disetujui,
     * tetapi pemilih di bawah tidak memuat tripnya sama sekali, dan isian
     * paket bergaris merah menolak penyimpanan tanpa menyebut jalan keluar.
     *
     * Dua jalan yang tersedia saat itu keduanya buruk: pergi ke layar paket
     * lalu mengetik ulang nama, tanggal, dan harga yang sudah ada di RAB,
     * atau memilih paket lain yang namanya mirip — yang berarti rombongannya
     * tercatat di trip yang salah, dan yang menemukannya tour leader di hari
     * keberangkatan.
     *
     * Pemilihnya TIDAK dimatikan: rombongan yang memang menumpang trip yang
     * sudah dijadwalkan tetap boleh ditaruh di paket itu.
     */
    /**
     * Urutan dan nama jenis rombongan, sekali tulis.
     *
     * Private trip, study tour, dan event kantor didahulukan: merekalah yang
     * mengisi layar ini. Open trip tetap ada — sebagian pemesanannya pun
     * datang lewat telepon, dan itulah justru alasan layar ini dibuat.
     */
    public function labelKategori(): array
    {
        return [
            'private_trip' => 'Private Trip',
            'study_tour' => 'Study Tour',
            'event_kantor' => 'Event Kantor',
            'open_trip' => 'Open Trip',
        ];
    }

    /**
     * Tab beserta JUMLAH paket di masing-masing.
     *
     * Angkanya bukan hiasan: ia yang membuat tab kosong terbaca SEBELUM
     * diklik. Tanpa angka, admin menekan Study Tour, menemukannya kosong,
     * lalu menyimpulkan study tour tidak didukung — kekeliruan yang sudah
     * pernah terjadi di layar ini waktu grup kosong masih dilewati begitu
     * saja. Ketiadaan yang diam terbaca sebagai ketidakmampuan.
     */
    public function tabKategori(): array
    {
        $terkelompok = collect($this->rujukan('paket_wisata'))
            ->filter(fn ($p) => is_array($p))
            ->groupBy('kategori');

        $tab = [];

        foreach ($this->labelKategori() as $kunci => $label) {
            $tab[] = [
                'kunci' => $kunci,
                'label' => $label,
                'jumlah' => count($terkelompok[$kunci] ?? []),
            ];
        }

        return $tab;
    }

    /**
     * Tab mana yang terbuka sekarang.
     *
     * Tiga tingkat, dan urutannya menentukan:
     *  1. yang DIPILIH tangan selalu menang — kalau tidak, menekan tab kosong
     *     akan terlihat seperti tombol yang rusak;
     *  2. kalau belum ada yang dipilih tapi sudah ada PAKET terpilih (draf
     *     dipulihkan, atau paket disetel dari jalur lain), ikuti kategori
     *     paket itu — membuka layar pada tab yang tidak memuat pilihannya
     *     membuat pilihan itu seolah hilang;
     *  3. kalau belum ada keduanya, buka tab PERTAMA YANG BERISI. Membuka di
     *     private_trip yang kebetulan kosong membuat layar terlihat tidak
     *     punya paket sama sekali, padahal ada di tab sebelah.
     */
    public function kategoriAktif(): string
    {
        $sah = array_keys($this->labelKategori());

        if (in_array($this->kategoriTab, $sah, true)) {
            return $this->kategoriTab;
        }

        if ($this->paketId !== '') {
            $paket = collect($this->rujukan('paket_wisata'))
                ->firstWhere('id', (int) $this->paketId);

            if (is_array($paket) && in_array($paket['kategori'] ?? null, $sah, true)) {
                return $paket['kategori'];
            }
        }

        foreach ($this->tabKategori() as $tab) {
            if ($tab['jumlah'] > 0) {
                return $tab['kunci'];
            }
        }

        return $sah[0];
    }

    /**
     * Pindah tab. Paket yang sudah dipilih TIDAK ikut dibuang.
     *
     * Admin yang mengintip tab sebelah untuk membandingkan harga lalu
     * kehilangan pilihannya akan mengetik ulang seluruh rombongannya. Paket
     * terpilih tetap ditawarkan di pemilihnya, di kelompoknya sendiri —
     * lihat paketTerpilihDiLuarTab().
     */
    public function pilihKategori(string $kunci): void
    {
        if (array_key_exists($kunci, $this->labelKategori())) {
            $this->kategoriTab = $kunci;
        }
    }

    /** Paket pada tab yang sedang terbuka. */
    public function paketTab(): array
    {
        $aktif = $this->kategoriAktif();

        return collect($this->rujukan('paket_wisata'))
            ->filter(fn ($p) => is_array($p) && ($p['kategori'] ?? null) === $aktif)
            ->values()
            ->all();
    }

    /**
     * Paket yang sedang dipilih, kalau ia BUKAN milik tab yang terbuka.
     *
     * Ia tetap dimasukkan ke dalam <select> di kelompoknya sendiri. Tanpa itu
     * pemilihnya akan menggambar "Pilih paket..." padahal paketId terisi —
     * layar berbohong tentang keadaannya sendiri, dan admin memilih ulang
     * paket yang sebenarnya tidak pernah lepas.
     */
    public function paketTerpilihDiLuarTab(): array
    {
        if ($this->paketId === '') {
            return [];
        }

        foreach ($this->paketTab() as $paket) {
            if ((string) $paket['id'] === $this->paketId) {
                return [];
            }
        }

        $paket = collect($this->rujukan('paket_wisata'))
            ->firstWhere('id', (int) $this->paketId);

        return is_array($paket) ? $paket : [];
    }

    /**
     * Jenis yang menentukan BENTUK formulir ini.
     *
     * Dibedakan dari kategoriAktif(), yang menjawab "tab mana yang terbuka
     * di pemilih paket". Keduanya hampir selalu sama, dan sengaja berbeda
     * pada satu keadaan: admin yang sudah memilih paket lalu mengintip tab
     * sebelah untuk membandingkan harga. Di situ yang akan TERSIMPAN tetap
     * paket yang dipilihnya, jadi formulirnya pun harus tetap berbentuk
     * jenis paket itu — formulir study tour yang menyimpan private trip
     * menanyakan hal yang salah dan menyembunyikan hal yang benar.
     *
     * Sebelum ada paket yang dipilih — keadaan yang paling sering, karena
     * admin memang memilih tab lebih dulu — tabnyalah yang menentukan.
     * Permintaan pemilik proyek 23 Des 2026: "pastikan isiannya saat
     * dipilih tabnya juga berbeda".
     */
    public function jenisRombongan(): string
    {
        if ($this->paketId !== '') {
            $paket = collect($this->rujukan('paket_wisata'))
                ->firstWhere('id', (int) $this->paketId);

            $kategori = is_array($paket) ? ($paket['kategori'] ?? null) : null;

            // array_key_exists pada kunci yang bukan string melempar di PHP 8;
            // paket dari Orcha TIDAK dijamin memuat kategori sama sekali.
            if (is_string($kategori) && array_key_exists($kategori, $this->labelKategori())) {
                return $kategori;
            }
        }

        return $this->kategoriAktif();
    }

    /** Nama jenisnya untuk dibaca, mis. "Study Tour". */
    public function labelJenis(): string
    {
        return $this->labelKategori()[$this->jenisRombongan()] ?? 'rombongan';
    }

    /**
     * Kartu 1 memang menanyakan RAB untuk jenis ini?
     *
     * Open trip tidak. RAB-nya menghitung SELURUH keberangkatan, dan
     * menautkannya ke rombongan yang kebetulan mendaftar paling dulu membuat
     * modal satu bus penuh tercatat atas nama empat orang. Orcha menolak RAB
     * berjenis open yang ditautkan, tetapi yang ditawarkan pemilih di layar
     * ini justru RAB PRIVATE — /rab/siap-pendaftaran memang mengecualikan
     * yang open — jadi penolakan itu tidak pernah menyala untuk salah pilih
     * yang paling mungkin terjadi di sini.
     *
     * Begitu PAKET dipilih DAN paket itu punya RAB, yang memutuskan kembali
     * jenis RAB di belakangnya, bukan kategorinya. Itu keputusan lama yang
     * sengaja dipertahankan: kategori ditulis admin untuk mengelompokkan
     * katalog, sedangkan yang mengatur uang adalah per_keberangkatan di
     * RAB-nya. Lihat paketPerKeberangkatan().
     *
     * Syarat "punya RAB" itu bukan kehati-hatian berlebih — tanpanya
     * lubangnya tetap terbuka, dan itu TERPOTRET 23 Des 2026 di pratinjau
     * open trip: paket open trip yang belum lahir dari RAB membuat
     * per_keberangkatan terbaca false, dan pemilih RAB tergelar lengkap
     * dengan daftar RAB private di dalamnya. Tujuh angka kerapian tidak
     * menyentuhnya sama sekali — yang menemukannya mata, di PNG-nya.
     *
     * Saat paketnya memang tidak punya RAB, kategorinya adalah satu-satunya
     * keterangan yang kita punya, dan memakainya jelas lebih baik daripada
     * menawarkan RAB rombongan lain.
     */
    public function rabDitanya(): bool
    {
        if ($this->paketId !== '' && $this->rabPaket() !== []) {
            return ! $this->paketPerKeberangkatan();
        }

        return $this->jenisRombongan() !== 'open_trip';
    }

    /**
     * RAB masih tertaut padahal jenisnya tidak menautkan RAB.
     *
     * Keadaan yang benar-benar bisa terjadi, dan dulu TANPA tanda apa pun:
     * admin memilih RAB private, lalu memilih paket open trip. Kartu RAB-nya
     * lenyap seluruhnya — ia memang disembunyikan untuk open trip — tetapi
     * rabId tetap ikut terkirim ke Orcha. Akibatnya RAB rombongan lain
     * terpakai: kode_pendaftaran-nya terisi, ia hilang dari daftar RAB siap
     * pakai, dan modal satu rombongan private menempel di pendaftaran open
     * trip. Tidak ada satu pun galat yang muncul.
     */
    public function rabNyasar(): bool
    {
        return $this->rabId !== '' && ! $this->rabDitanya();
    }

    /**
     * Kotak "pendamping gratis" tergelar sekarang?
     *
     * Study tour: selalu. Jenis lain: hanya kalau diminta — ATAU kalau
     * angkanya sudah terisi. Syarat terakhir itu bukan kemewahan: medan
     * tersembunyi yang berisi tetap ikut terkirim, dan "2 orang tidak
     * ditagih" yang tak pernah terlihat adalah tagihan yang salah tanpa
     * sebab yang bisa ditunjuk admin.
     */
    public function pendampingDitanya(): bool
    {
        return $this->pendampingTampil
            || (int) ($this->pendampingGratis ?: 0) > 0
            || $this->jenisRombongan() === 'study_tour';
    }

    public function bukaPendamping(): void
    {
        $this->pendampingTampil = true;
    }

    /**
     * Kotaknya boleh DITUTUP lagi?
     *
     * Pintunya sebelumnya satu arah: bukaPendamping() hanya bisa menyetel
     * penandanya jadi true, dan satu-satunya yang mengembalikannya adalah
     * "Daftarkan rombongan lain" — yang membuang seluruh isian lain juga.
     * Admin yang menekan tautannya untuk melihat isinya terjebak dengan
     * kotak yang tidak ia butuhkan sampai akhir pengisian. Ditanyakan
     * pemilik proyek 24 Des 2026: "cara menyembunyikan peserta gratis nya
     * lagi gimana ?" — dan jawabannya waktu itu: tidak ada.
     *
     * Dua keadaan yang TIDAK boleh ditutup, dan keduanya bukan selera:
     *
     * - study tour, karena di sana kotaknya memang selalu ditanyakan;
     * - angkanya sudah di atas nol, karena medan tersembunyi yang berisi
     *   TETAP ikut terkirim. "2 orang tidak ditagih" yang tak pernah
     *   terlihat adalah tagihan salah tanpa sebab yang bisa ditunjuk —
     *   alasan yang sama persis dengan yang membuat pendampingDitanya()
     *   menggelarnya saat angkanya terisi.
     *
     * Jadi mengosongkan angkanya lebih dulu adalah SYARAT, bukan langkah
     * tambahan: begitu ia nol, tidak ada apa pun yang hilang saat ditutup.
     */
    public function pendampingBolehDitutup(): bool
    {
        return $this->pendampingTampil
            && (int) ($this->pendampingGratis ?: 0) === 0
            && $this->jenisRombongan() !== 'study_tour';
    }

    public function tutupPendamping(): void
    {
        // Diperiksa ULANG di sini, bukan hanya di Blade: muatan Livewire bisa
        // dikirim tanpa pernah melewati tombol yang tergelar.
        if (! $this->pendampingBolehDitutup()) {
            return;
        }

        $this->pendampingTampil = false;
        $this->pendampingGratis = 0;
    }

    /**
     * Titik jemput ditanyakan sebagai daftar atau sebagai ketikan.
     *
     * Open trip MENJUAL titik jemputnya di halaman paket, dan nama titik itu
     * yang mengelompokkan peserta jadi daftar jemput sopir — jadi di sana
     * daftarnya yang jadi bawaan. Private trip dan study tour titiknya
     * dirundingkan per rombongan ("halaman sekolah"), dan bawaan daftar di
     * sana berarti admin menekan "Titiknya tidak ada di daftar?" tiap kali.
     *
     * Pilihan admin tetap menang atas keduanya.
     */
    public function modeJemput(): string
    {
        if ($this->titikJemputPaket() === []) {
            return 'ketik';
        }

        if ($this->jemputKetik) {
            return 'ketik';
        }

        if ($this->jemputDaftar) {
            return 'daftar';
        }

        return $this->jenisRombongan() === 'open_trip' ? 'daftar' : 'ketik';
    }

    /**
     * Contoh titik jemput yang masuk akal untuk jenis ini.
     *
     * Contoh untuk open trip SENGAJA tidak menyerupai nama titik sungguhan.
     * Kotak ketiknya di sana cuma terbuka lewat "Titiknya tidak ada di
     * daftar?", jadi contoh seperti "Terminal Jombor" — sementara paketnya
     * menjual "Terminal Jombor Jogja" — justru menuntun admin mengetik
     * varian yang berbeda satu kata dari yang ada di daftar. Dua kelompok
     * jemput untuk satu titik, persis cacat yang daftarnya cegah.
     */
    public function contohJemput(): string
    {
        return match ($this->jenisRombongan()) {
            'study_tour' => 'Halaman sekolah',
            'event_kantor' => 'Halaman kantor',
            'open_trip' => 'Titik di luar daftar paket',
            default => 'Titik jemput yang disepakati',
        };
    }

    /** Contoh nama pemesan yang masuk akal untuk jenis ini. */
    public function contohPemesan(): string
    {
        return match ($this->jenisRombongan()) {
            'study_tour' => 'SMA Negeri 1 Klaten',
            // Yang memesan event kantor hampir selalu bagian umum atau HRD,
            // bukan pesertanya. Contoh berupa nama orang menuntun admin
            // mengetik nama PIC, lalu kwitansinya terbit atas nama orang.
            'event_kantor' => 'PT Sumber Rejeki (Bagian Umum)',
            default => 'Nama lengkap pemesan',
        };
    }

    /**
     * Cara isi peserta yang tergelar sekarang.
     *
     * Study tour bawaannya TEMPEL: daftar empat puluh siswa datang sebagai
     * satu blok teks dari WhatsApp atau satu kolom dari Excel, tidak pernah
     * diketik satu-satu. Membuka tab Ketik untuknya berarti empat puluh
     * kotak kosong tergelar lebih dulu, dan yang membacanya menyimpulkan
     * memang begitu caranya.
     */
    public function caraAktif(): string
    {
        if ($this->caraDipilih) {
            return $this->caraPeserta;
        }

        /*
         | Event kantor ikut bawaan TEMPEL, alasannya sama persis dengan study
         | tour: daftar tiga puluh nama karyawan datang sebagai satu blok dari
         | WhatsApp atau satu kolom Excel dari bagian umum, tidak pernah
         | diketik satu-satu. Tab Ketik yang tergelar lebih dulu untuk
         | rombongan sebesar itu membuat admin menyimpulkan memang begitu
         | caranya, lalu mengetik tiga puluh baris dengan tangan.
         */
        return in_array($this->jenisRombongan(), ['study_tour', 'event_kantor'], true)
            ? 'tempel'
            : 'ketik';
    }

    public function pilihCara(string $kunci): void
    {
        if (in_array($kunci, ['ketik', 'tempel', 'berkas'], true)) {
            $this->caraPeserta = $kunci;
            $this->caraDipilih = true;
        }
    }

    /**
     * Judul kartu harga, karena yang terjadi di sana memang berbeda.
     *
     * Private trip & study tour: harganya DIRUNDINGKAN — itu pekerjaan yang
     * sedang dilakukan admin sambil menelepon. Open trip: harganya sudah
     * tayang di website dan dibaca pelanggan; yang diketik di sini hanya
     * menyimpang darinya.
     */
    public function judulHarga(): string
    {
        return $this->jenisRombongan() === 'open_trip' ? 'Harga kursi' : 'Harga rundingan';
    }

    /**
     * Persen DP menurut Orcha — study tour 25%, selebihnya 30%.
     *
     * Angkanya TIDAK dihitung di sini dan tidak pula disalin: ia datang dari
     * /pendaftaran/perkiraan, yang membacanya dari config Orcha yang sama
     * dengan yang nanti benar-benar menagih. Mengetiknya ulang di lemon
     * berarti dua sumber untuk satu angka, dan yang satu pasti tertinggal
     * saat persennya diubah.
     */
    public function dpPersen(): ?int
    {
        $persen = (int) ($this->perkiraan['dp_persen'] ?? 0);

        return $persen > 0 ? $persen : null;
    }

    public function dpNominal(): int
    {
        return (int) ($this->perkiraan['dp'] ?? 0);
    }

    public function paketDibuatkan(): bool
    {
        return $this->rabTerpilih !== [] && empty($this->rabTerpilih['travel_package_id']);
    }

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
     * Yang sudah BERANGKAT tidak. Paket open trip dipakai berulang tahun ke
     * tahun, jadi daftarnya memanjang ke belakang — dan tanggal lama justru
     * berada di atas karena diurutkan menaik. Rombongan baru yang masuk ke
     * perjalanan yang sudah pulang tidak pernah terlihat salah: kuotanya
     * terpakai, tagihannya terbit dengan batas pelunasan yang sudah lewat,
     * dan pesertanya tidak ada di manifes mana pun.
     *
     * Yang sedang terpilih DIPERTAHANKAN meski tanggalnya lewat. Hanya terjadi
     * pada satu keadaan — layarnya terbuka melewati tengah malam tanggal
     * keberangkatan — tetapi membuangnya berarti pilihan admin hilang dari
     * pemilih tanpa sebab yang kelihatan. Orcha yang menolaknya saat disimpan,
     * dengan kalimat yang menyebutkan tanggalnya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function keberangkatanPaket(): array
    {
        return collect($this->keberangkatanSemua())
            ->filter(fn ($k) => $this->belumBerangkat($k) || (string) $k['id'] === $this->keberangkatanId)
            ->values()
            ->all();
    }

    /**
     * Seluruh keberangkatan paket ini, yang sudah lewat sekalipun.
     *
     * @return array<int, array<string, mixed>>
     */
    private function keberangkatanSemua(): array
    {
        if ($this->paketId === '') {
            return [];
        }

        $paket = collect($this->rujukan('paket_wisata'))
            ->firstWhere('id', (int) $this->paketId);

        /*
         | Kursinya DITANYAKAN ulang, tidak dibaca dari salinan sepuluh menit.
         |
         | rujukan() menyimpan seluruh jawaban /rujukan selama sepuluh menit,
         | dan sisa_kursi/penuh/aktif ikut tersimpan di dalamnya — padahal
         | ketiganya berubah tiap ada pendaftar, pembatalan, atau kuota yang
         | diubah. Layar ini yang paling dirugikan: ia satu-satunya tempat
         | kursi dipakai untuk MEMUTUSKAN, bukan cuma ditampilkan.
         |
         | Lihat MemanggilOrcha::kursiTerkini() untuk sebab dan batasannya.
         */
        return $this->denganKursiTerkini($paket['keberangkatan'] ?? [], $this->paketId);
    }

    /**
     * Tanggal tanpa keterangan dianggap BELUM berangkat.
     *
     * Keberangkatan selalu punya tanggal; yang bisa kosong hanyalah jawaban
     * Orcha versi lama yang belum mengirimkannya. Menganggapnya sudah lewat
     * berarti seluruh pemilih tanggalnya mengosong sendiri sesudah Orcha
     * dinaikkan tanpa lemon — kegagalan yang jauh lebih besar daripada satu
     * tanggal lewat yang tetap ditawarkan.
     *
     * @param  array<string, mixed>  $kb
     */
    private function belumBerangkat(array $kb): bool
    {
        $tanggal = $kb['tanggal_berangkat'] ?? null;

        // Perbandingan teks aman: keduanya Y-m-d, yang urutan abjadnya sama
        // dengan urutan waktunya.
        return $tanggal === null || (string) $tanggal >= now()->toDateString();
    }

    /**
     * Paketnya ada, tanggalnya ada, tetapi semuanya sudah berangkat.
     *
     * Dibutuhkan karena pemilih tanggalnya hanya muncul saat ada lebih dari
     * satu pilihan: tanpa kalimat khusus, paket yang seluruh tanggalnya lewat
     * tampak seperti paket bertanggal tunggal — admin menyimpan, dan Orcha
     * menolaknya dengan kalimat yang datang terlambat.
     */
    public function semuaTanggalLewat(): bool
    {
        $semua = $this->keberangkatanSemua();

        return $semua !== []
            && collect($semua)->every(fn ($k) => ! $this->belumBerangkat($k));
    }

    /**
     * Titik jemput yang dijual paket ini.
     *
     * @return array<int, string>
     */
    public function titikJemputPaket(): array
    {
        if ($this->paketId === '') {
            return [];
        }

        $paket = collect($this->rujukan('paket_wisata'))
            ->firstWhere('id', (int) $this->paketId);

        return collect($paket['titik_jemput'] ?? [])
            ->map(fn ($titik) => trim((string) $titik))
            ->filter()
            ->values()
            ->all();
    }

    public function ketikJemputSendiri(): void
    {
        $this->jemputKetik = true;
        $this->jemputDaftar = false;
    }

    /**
     * Kembali ke daftar paket — dan ketikan yang tidak ada di daftar DIBUANG.
     *
     * Dibiarkan tinggal, isiannya menjadi pemilih yang tidak menampilkan apa
     * pun padahal titikJemput berisi: admin membaca "belum ditentukan" lalu
     * menyimpan, dan titik yang tadi diketiknya ikut tersimpan diam-diam.
     */
    public function pakaiDaftarJemput(): void
    {
        $this->jemputKetik = false;
        $this->jemputDaftar = true;

        if (! in_array($this->titikJemput, $this->titikJemputPaket(), true)) {
            $this->titikJemput = '';
        }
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
        $this->lupakanKembaran();

        $daftar = $this->keberangkatanPaket();

        $masih = collect($daftar)->contains(fn ($k) => (string) $k['id'] === $this->keberangkatanId);

        // Terisi sendiri bila memang cuma satu: memilih dari daftar berisi
        // satu pilihan adalah pekerjaan yang tidak menambah apa pun.
        $this->keberangkatanId = match (true) {
            $masih => $this->keberangkatanId,
            count($daftar) === 1 => (string) $daftar[0]['id'],
            default => '',
        };

        /*
         | Titik jemput yang sudah diketik TIDAK boleh hilang dari layar saat
         | paketnya diganti.
         |
         | Pemilih titik jemput cuma bisa menampilkan isi daftar paketnya.
         | "Halaman sekolah" yang tadi diketik tidak ada di daftar paket baru,
         | jadi pemilihnya berdiri di "Belum ditentukan" sementara titikJemput
         | masih berisi — admin membacanya sebagai kosong, lalu menyimpan, dan
         | titik lama itu tersimpan tanpa pernah ditampilkan.
         */
        $this->jemputKetik = $this->titikJemput !== ''
            && ! in_array($this->titikJemput, $this->titikJemputPaket(), true);

        // Paket baru berarti jenis baru, dan bawaannya boleh memutuskan lagi.
        // Permintaan daftar yang menempel dari paket sebelumnya membuat study
        // tour kembali tergelar sebagai pemilih titik milik paket open trip.
        $this->jemputDaftar = false;

        // Paket berganti berarti RAB di belakangnya berganti; angkanya ikut.
        $this->isiAngkaOtomatis();
    }

    public function updatedKeberangkatanId(): void
    {
        $this->lupakanKembaran();

        /*
         | Tanggal ikut menentukan harga: akhir pekan dan musim ramai dijual
         | lebih mahal lewat harga di keberangkatannya, dan ITU yang ditagih.
         | Tanpa baris ini kotak harga memajang angka tanggal sebelumnya.
         */
        $this->isiAngkaOtomatis();
    }

    /**
     * Keberangkatan yang rombongan ini akan masuk ke dalamnya.
     *
     * Satu keberangkatan tidak pernah ditanyakan — ia terisi sendiri — tetapi
     * kuotanya tetap ada. Jadi "yang terpilih" di sini sengaja mencakup yang
     * tidak dipilih siapa pun, supaya sisa kursinya tetap bisa disebut.
     *
     * @return array<string, mixed>
     */
    public function keberangkatanTerpilih(): array
    {
        $daftar = $this->keberangkatanPaket();

        if ($this->keberangkatanId !== '') {
            return collect($daftar)
                ->first(fn ($k) => (string) ($k['id'] ?? '') === $this->keberangkatanId) ?? [];
        }

        return count($daftar) === 1 ? $daftar[0] : [];
    }

    /** Sisa kursinya; null berarti kuota keberangkatan itu tidak dibatasi. */
    public function sisaKursi(): ?int
    {
        $sisa = $this->keberangkatanTerpilih()['sisa_kursi'] ?? null;

        return $sisa === null ? null : (int) $sisa;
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
         |
         | TIDAK berlaku untuk open trip, dan itu bukan pengecualian yang
         | dilonggarkan melainkan perbedaan yang nyata. RAB open trip
         | menghitung SELURUH keberangkatan; menautkannya ke rombongan yang
         | kebetulan mendaftar lebih dulu membuat modal satu bus penuh
         | tercatat sebagai milik empat orang. Pendaftarnya sudah terhitung
         | lewat paket dan tanggal berangkatnya.
         |
         | Tanpa pengecualian ini, mendaftarkan empat orang ke open trip
         | hanya bisa lewat mencentang "rombongan ini tanpa RAB" — pernyataan
         | yang keliru, dan peringatan yang menyertainya pun keliru.
         */
        if ($this->rabId === '' && ! $this->tanpaRab && $this->rabDitanya()) {
            $this->addError('rabId',
                'Pilih RAB yang sudah disetujui untuk rombongan ini. Kalau rombongannya memang '
                .'belum punya RAB, centang dulu pernyataannya di bawah pemilih.');

            $this->tuntunKeGalat('rabId');

            return;
        }

        /*
         | RAB yang TERTAUT padahal jenisnya tidak menautkan RAB: ditahan.
         |
         | Terjadi tanpa satu pun galat sebelum ini: admin memilih RAB
         | private, lalu memilih paket open trip. Kartu RAB-nya lenyap — ia
         | memang disembunyikan untuk open trip — sementara rabId tetap ikut
         | terkirim. RAB rombongan lain lalu terpakai: kode_pendaftaran-nya
         | terisi, ia hilang dari daftar RAB siap pakai, dan modal satu
         | rombongan private menempel di pendaftaran open trip.
         |
         | Orcha punya penjaganya sendiri, tetapi hanya untuk RAB berjenis
         | open — dan yang ditawarkan pemilih di layar ini justru yang
         | private, karena /rab/siap-pendaftaran mengecualikan yang open.
         | Jadi penjaga Orcha tidak pernah menyala untuk salah pilih yang
         | paling mungkin terjadi di sini.
         */
        if ($this->rabNyasar()) {
            $this->addError('rabId',
                'Rombongan open trip tidak menautkan RAB — RAB-nya menghitung seluruh '
                .'keberangkatan, bukan rombongan ini. Lepas dulu RAB yang masih tertaut '
                .'di kartu 1, lalu simpan lagi.');

            $this->tuntunKeGalat('rabId');

            return;
        }

        /*
         | Galatnya MENUNTUN, bukan sekadar muncul.
         |
         | Pesan merahnya tergambar di tempatnya — misal "tanggal
         | keberangkatan wajib" di kartu 2 — sementara admin sedang di dasar
         | kartu 4, di balik empat puluh baris peserta. Yang terlihat dari
         | sana: tombol ditekan, layar tidak melakukan apa-apa. Lalu ditekan
         | lagi.
         */
        try {
            $this->validate([
                // Tidak wajib bila wadahnya akan dibuatkan dari RAB-nya. Lihat
                // paketDibuatkan(): menuntutnya di sini berarti menuntut admin
                // mengetik ulang paket yang sudah ada seluruh angkanya di RAB.
                'paketId' => $this->paketDibuatkan() ? 'nullable' : 'required',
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
                'kodeRujukan' => 'nullable|string|max:32',
                'voucherFyj' => 'nullable|string|max:24',
                'catatanInternal' => 'nullable|string|max:2000',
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
                'kodeRujukan' => 'kode rujukan',
                'voucherFyj' => 'voucher Find Your Journey',
                'catatanInternal' => 'catatan internal',
            ]);
        } catch (ValidationException $e) {
            $this->tuntunKeGalat((string) array_key_first($e->errors()));

            throw $e;
        }

        /*
         | Jaring terakhir, dan ia hanya mengisi yang MASIH KOSONG.
         |
         | Nama pemesan diikat wire:model.blur, jadi ia sampai ke server saat
         | medannya ditinggalkan. Admin yang mengetik nama lalu langsung
         | menekan Simpan — tanpa menyentuh apa pun di antaranya — mengirim
         | keduanya dalam satu permintaan yang sama, dan baris 1 belum sempat
         | terisi. Tanpa baris ini rombongan sepasang suami istri tersimpan
         | dengan manifes kosong, padahal namanya sudah ada di layar.
         */
        $this->ikutkanPemesanKeBarisPertama();

        $isi = collect($this->peserta)
            ->filter(fn ($baris) => trim($baris['nama'] ?? '') !== '')
            ->map(fn ($baris) => [
                'nama' => trim($baris['nama']),
                'titik_jemput' => trim($baris['titik_jemput'] ?? '') ?: null,
                // Dikirim sejak pendaftarannya lahir, bukan diisi ulang di
                // layar lain: pembagian kamar tidak pernah menebaknya dari
                // nama, jadi yang tidak ikut sekarang harus diketik empat
                // puluh kali seminggu sebelum berangkat.
                'jenis_kelamin' => trim($baris['jenis_kelamin'] ?? '') ?: null,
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

            $this->tuntunKeGalat('jumlahPeserta');

            return;
        }

        try {
            $hasil = $this->orcha()->kirim('/pendaftaran', array_filter([
                // Dibuang oleh array_filter bila kosong — dan Orcha yang
                // membuatkan wadahnya dari RAB. Mengirim 0 akan ditolak
                // "paket tidak ada", galat yang tidak menyebut sebabnya.
                'travel_package_id' => $this->paketId !== '' ? (int) $this->paketId : null,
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
                'catatan_internal' => $this->catatanInternal ?: null,
                // Keabsahannya diperiksa Orcha saat menyimpan — di sanalah
                // nomor pemesannya diketahui, jadi di sanalah "kode milik
                // sendiri" bisa benar-benar berlaku.
                'kode_rujukan' => $this->kodeRujukan ?: null,
                // Idem: diperiksa Orcha saat menyimpan, dan yang hangus
                // dibuang di sana beserta potongannya. Dikirim apa adanya —
                // memeriksanya di sini berarti dua hitungan untuk satu
                // keputusan, dan yang kedua akan menyimpang suatu hari.
                'voucher_fyj' => $this->voucherFyj ?: null,
                'harga_jual' => $this->hargaJual !== '' ? $this->angkaDari($this->hargaJual) : null,
                'harga_modal' => $this->hargaModal !== '' ? $this->angkaDari($this->hargaModal) : null,
                'biaya_tetap' => $this->angkaDari($this->biayaTetap),
                // Hanya saat admin memang sudah menjawab pertanyaan kembaran.
                'paksa' => $this->kembaran !== [] ? true : null,
            ], fn ($nilai) => $nilai !== null));

            $this->hasil = $hasil['data'] ?? [];

            // Posisi tagihannya diminta SEKARANG, selagi kartu hasilnya
            // digambar: panel "Bantu bayar" di bawahnya menyebut angka uang
            // muka, dan angka itu milik Orcha.
            $this->muatTagihanHasil();

            $this->kembaran = [];
            $this->kembaranPesan = '';

            // Drafnya DIBUANG begitu tersimpan. Dibiarkan tinggal, pita
            // "ada isian yang belum sempat disimpan" muncul saat admin
            // membuka layar untuk rombongan berikutnya — menawarkan
            // memulihkan rombongan yang sudah terdaftar.
            $this->buangDraf();

            $this->dispatch('order-updated', message: 'Rombongan terdaftar dengan kode '
                .($this->hasil['kode'] ?? '').'.');
        } catch (OrchaTidakTerjangkau $e) {
            if ($kembar = $e->kembaran()) {
                $this->kembaran = $kembar;
                $this->kembaranPesan = $e->getMessage();

                return;
            }

            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /* ===================== BANTU BAYAR =====================
     |
     | Bentuk dan alasannya SAMA PERSIS dengan Catat Sewa, dan itu permintaan
     | pemilik proyek 23 Des 2026: "buatkan juga untuk bantu bayar ada
     | transfer bank dan lewat doku sama seperti bantu bayar di sewa
     | kendaraan".
     |
     | Sebabnya sama pula. Telepon belum ditutup saat kartu "Rombongan
     | terdaftar" muncul, dan pertanyaan berikutnya selalu "bayarnya ke
     | mana?". Sebelum ini jawabannya cuma dua TAUTAN ke halaman rincian —
     | yang berarti meninggalkan layar ini, menunggu halaman lain termuat,
     | dan kehilangan kode serta tautan riwayat kesehatan yang belum sempat
     | dikirim. Yang lebih sering: admin mengetik nomor rekening dari
     | ingatan, dan satu digit salah di situ memindahkan uang rombongan ke
     | rekening orang lain.
     |
     | Dua jalur, keduanya memang dipakai, dan memilih satu TIDAK mengunci
     | yang lain: tagihan DOKU yang dibuatkan tidak membatalkan transfer yang
     | terlanjur dikirim.
     |
     | TIGA jalur sejak 23 Des 2026: cicilan ikut masuk atas permintaan
     | pemilik proyek ("sekarang buatkan cicilan, buatkan aturan nya seperti
     | sewa kendaraan"), dan bentuknya memang disamakan dengan Catat Sewa.
     |
     | Alasan lamanya ditulis di sini supaya tidak dihidupkan kembali tanpa
     | sengaja: dulu cicilan dikeluarkan karena ia "keputusan yang mengikat
     | jadwal, bukan jawaban atas bayarnya ke mana". Yang membatalkannya
     | bukan pendapat melainkan urutan percakapannya — pemesan yang baru
     | mendengar totalnya bertanya "bisa dicicil tidak" di telepon yang
     | SAMA, dan admin yang harus membuka halaman lain untuk menjawabnya
     | kehilangan kode serta tautan riwayat kesehatan yang belum sempat ia
     | kirim. Persis sebab yang membawa transfer dan DOKU ke sini.
     |
     | Yang TETAP tidak dibangun di sini: MEMBATALKAN rencana cicilan.
     | Membatalkan jadwal yang sudah disepakati bukan bagian dari mencatat
     | rombongan baru, dan halaman rincian sudah memilikinya
     | (OrchaPendaftaranDetail::batalkanAngsuran()).
     |
     | Dan satu lagi yang sengaja TIDAK disamakan: ANGKA aturannya. Trip
     | berhenti di 3 termin (5 di atas sepuluh juta) dengan jarak 14 hari,
     | sewa boleh 6 termin tanpa jarak minimal — bedanya tertulis alasannya
     | di config Orcha, dan yang diminta "seperti sewa kendaraan" adalah
     | BENTUK layarnya, bukan ambangnya. Lemon tidak menyalin satu pun angka
     | itu: semuanya datang dari /pendaftaran/{id}/angsuran.
     */

    /** '' belum memilih, 'transfer', atau 'doku'. */
    public string $bantuCara = '';

    public string $bantuJenis = 'dp';

    public string $bantuNominal = '';

    /** Kode channel DOKU. Kosong = pemesan memilih sendiri di halaman DOKU. */
    public string $bantuMetode = '';

    /** @var array<string, mixed> Tagihan DOKU yang baru dibuatkan. */
    public array $tagihanBantu = [];

    /**
     * Berapa termin cicilan yang sedang dipilih admin. 0 = belum memilih.
     *
     * Admin MEMILIH dari yang diizinkan Orcha, tidak pernah mengetik
     * angkanya. Batasnya ditentukan dua hal sekaligus — total tagihan dan
     * jarak sampai tenggat pelunasan (H-5 sebelum berangkat) — dan keduanya
     * hidup di Orcha.
     */
    public int $cicilanTermin = 0;

    /** @var array<string, mixed>|null Jawaban /angsuran, dibaca sekali per daur. */
    private ?array $cicilanTersimpan = null;

    /**
     * Posisi tagihan rombongan yang baru tercatat, APA ADANYA dari Orcha.
     *
     * Tidak ikut jawaban POST /pendaftaran — PendaftaranResource tidak
     * memuatnya — jadi diminta sekali sesudah tersimpan, lewat
     * GET /pendaftaran/{id}. Satu perjalanan tambahan, dan itu yang termurah:
     * uang muka dihitung Orcha dari orcha.pembayaran.dp_persen (dan
     * dp_persen_study_tour), angka yang TIDAK boleh punya salinan kedua di
     * lemon. Dua tempat yang menghitung uang muka adalah dua tempat yang bisa
     * berbeda, dan yang membacakannya lewat telepon tidak punya cara tahu
     * mana yang benar.
     *
     * @var array<string, mixed>
     */
    public array $tagihanHasil = [];

    /**
     * Mengambil posisi tagihan sesudah pendaftarannya tersimpan.
     *
     * Kegagalannya DIAM — tidak menyentuh $this->galat, tidak melempar toast
     * merah. Yang gagal cuma pertanyaan tambahan tentang tagihan;
     * rombongannya sendiri sudah tersimpan, kodenya sudah terbit, dan pita
     * merah di kepala layar ini akan membuat admin mendaftarkan ulang
     * rombongan yang sudah ada. Pelajaran yang sama sudah ditulis di
     * OrchaSewaBaru::cicilan().
     */
    private function muatTagihanHasil(bool $pilihkanJenis = true): void
    {
        $this->tagihanHasil = [];
        $this->titipanHasil = [];

        if (empty($this->hasil['id'])) {
            return;
        }

        try {
            $data = (array) ($this->orcha()->ambil("/pendaftaran/{$this->hasil['id']}")['data'] ?? []);
        } catch (OrchaTidakTerjangkau) {
            return;
        }

        $this->tagihanHasil = (array) ($data['tagihan'] ?? []);

        /*
         | Titipan pemesannya menumpang permintaan yang SAMA.
         |
         | GET /pendaftaran/{id} sudah memuatnya; meminta lagi lewat jalur
         | sendiri berarti dua perjalanan jaringan untuk satu layar yang baru
         | saja menyimpan sesuatu — di saat admin masih memegang telepon.
         */
        $this->titipanHasil = (array) ($data['saldo_pemesan'] ?? []);

        if (! $pilihkanJenis) {
            return;
        }

        // Jenis yang disarankan Orcha, bukan selalu 'dp'. Rombongan yang
        // DP-nya sudah masuk lewat layar lain semenit lalu ditagih
        // pelunasan — dan memutuskannya ulang di sini berarti dua aplikasi
        // bisa menagih jenis yang berbeda untuk pesanan yang sama.
        $jenis = (string) ($this->tagihanHasil['jenis_disarankan'] ?? 'dp');

        if (in_array($jenis, ['dp', 'pelunasan', 'sebagian'], true)) {
            $this->bantuJenis = $jenis;
        }
    }

    /**
     * Titipan saldo pemesannya, dari permintaan yang sama dengan tagihannya.
     *
     * @var array<string, mixed>
     */
    public array $titipanHasil = [];

    /*
     |--------------------------------------------------------------------------
     | Titipan saldo pemesan, di layar yang mencatat rombongannya
     |--------------------------------------------------------------------------
     |
     | Diminta pemilik proyek 30 Des 2026 ("pasang juga di catat sewa dan
     | daftarkan"), sesudah pitanya terpasang di kedua halaman Bantu Bayar.
     |
     | Di sini rombongannya BARU SAJA tersimpan, dan justru itu saatnya: kartu
     | "Yang ditagih" dan pesan WhatsApp-nya terbit di layar yang sama, admin
     | masih memegang telepon, dan angka yang ia sebut di detik itu yang
     | dipegang pemesan. Pita yang baru muncul di halaman Bantu Bayar berarti
     | admin harus pindah layar dulu untuk tahu — dan kalau ia tidak pindah,
     | yang tersebut uang muka penuh atas orang yang uangnya sudah ada di kas.
     |
     | Pita, kalimat, dan tombolnya di MemakaiTitipanPemesan, satu berkas
     | bersama tiga layar lain.
     */

    protected function jalurPakaiTitipan(): string
    {
        return "/pendaftaran/{$this->hasil['id']}/pakai-saldo";
    }

    protected function jenisDitagihSekarang(): string
    {
        return $this->bantuJenis;
    }

    /** @return array<string, mixed> */
    public function titipanPemesan(): array
    {
        return $this->titipanHasil;
    }

    /** @return array<string, mixed> */
    protected function tagihanSekarang(): array
    {
        return $this->tagihanHasil;
    }

    /**
     * Angka di layar ikut maju sesudah titipannya dipakai.
     *
     * Dibaca ulang lewat jalan yang sudah ada, dan dengan satu bedanya:
     * jenisnya TIDAK dipilihkan lagi. Saat menyimpan, memilihkan jenis dari
     * saran Orcha benar — admin belum menyentuh apa pun. Sesudah itu ia
     * mungkin sudah memilih "sebagian" dan mengetik nominalnya, dan saran
     * yang menimpanya menagihkan angka itu sebagai hal lain. Yang berwenang
     * memperbarui jenis cuma saranJenisSesudahTitipan(), yang memang
     * menghormati pilihan admin.
     */
    protected function sesudahTitipanDipakai(): void
    {
        $this->muatTagihanHasil(pilihkanJenis: false);
    }

    /** @return array<string, mixed> */
    public function tagihan(): array
    {
        return $this->tagihanHasil;
    }

    /**
     * Keadaan cicilan rombongan ini menurut Orcha: boleh atau tidak, berapa
     * kali, berapa nominal tiap terminnya, dan alasannya bila tidak boleh.
     *
     * Syaratnya TIDAK diketik di lemon. Ambang sejuta hidup di
     * orcha.pembayaran.angsuran.tangga dan tenggatnya di pelunasan_hari_
     * sebelum; ambang kedua yang disalin ke sini akan ketinggalan diubah —
     * yang membacanya lalu menjanjikan cicilan untuk rombongan yang ditolak
     * servernya sendiri semenit kemudian.
     *
     * @return array<string, mixed>
     */
    public function cicilan(): array
    {
        if (empty($this->hasil['id'])) {
            return [];
        }

        if ($this->cicilanTersimpan !== null) {
            return $this->cicilanTersimpan;
        }

        /*
         | ambil() langsung, BUKAN muat().
         |
         | muat() menuliskan kegagalannya ke $this->galat — pita merah besar
         | di kepala layar ini, yang artinya "rombongannya gagal disimpan".
         | Rombongannya justru sudah tersimpan; yang gagal cuma pertanyaan
         | tambahan tentang cicilan. Pita yang berbohong tentang hal sebesar
         | itu membuat admin mendaftarkan ulang rombongan yang sudah ada.
         | Alasan yang sama sudah ditulis di muatTagihanHasil().
         */
        try {
            return $this->cicilanTersimpan = (array) ($this->orcha()->ambil(
                "/pendaftaran/{$this->hasil['id']}/angsuran"
            )['data'] ?? []);
        } catch (OrchaTidakTerjangkau) {
            /*
             | GAGAL BERTANYA bukan "tidak boleh", dan bedanya harus terbaca.
             |
             | Array kosong sama persis dengan jawaban yang belum pernah
             | diminta: pilihan "Cicilan" hilang DAN kalimat alasannya ikut
             | hilang, jadi yang terlihat admin cuma pilihan yang lenyap tanpa
             | sebab — lalu ia menyimpulkan cicilan tidak mungkin untuk
             | rombongan itu. Sudah pernah dilaporkan di layar sewa
             | ("ketika memilih transfer termin nya juga tidak muncul"), pada
             | pesanan yang ternyata BOLEH diangsur.
             */
            return $this->cicilanTersimpan = ['gagal' => true];
        }
    }

    /** Rencana cicilan yang sedang berlaku untuk rombongan ini, kalau ada. */
    public function rencanaCicilan(): ?array
    {
        return $this->cicilan()['rencana'] ?? null;
    }

    public function bolehDicicil(): bool
    {
        return (bool) ($this->cicilan()['boleh_diangsur'] ?? false);
    }

    /**
     * Paling banyak berapa CICILAN yang boleh dipilih — bukan termin.
     *
     * Uang muka termin pertama dan BUKAN cicilan: rencana "3 termin" dibaca
     * admin sebagai "dicicil 2×", dan itu pula yang dibacakannya lewat
     * telepon. Orcha sudah mengirim maks_cicilan jadi tidak dihitung ulang
     * di sini; pengurangan satu hanya cadangan untuk jawaban lama.
     *
     * Di komponen, BUKAN di Blade. Menghitungnya di Blade butuh variabel
     * sementara, dan satu-satunya cara menulisnya di sana adalah blok php
     * sebaris — yang di berkas ini adalah jebakan, lihat catatan di
     * daftarkan.blade.php dan docs/RENCANA.md.
     */
    public function maksCicilan(): int
    {
        $cicilan = $this->cicilan();

        return (int) ($cicilan['maks_cicilan'] ?? max(0, (int) ($cicilan['maks_termin'] ?? 0) - 1));
    }

    /**
     * Admin memilih berapa termin — dan itu SEKALIGUS memilih cicilan.
     *
     * Panel terminnya terbit begitu Orcha mengizinkan, tanpa menunggu
     * "Cicilan" dipilih di kotak "Yang ditagih sekarang". Karena kotak itu
     * tidak lagi tersentuh lebih dulu, menekan terminnya harus ikut
     * memindahkannya — tanpa baris itu layarnya menawarkan jadwal 3x sambil
     * tetap menulis "Nominalnya: uang muka", dua jawaban berbeda untuk satu
     * pertanyaan di layar yang sama. Sebabnya ditulis panjang di
     * OrchaSewaBaru::pilihTermin() dan berlaku sama di sini.
     */
    public function pilihTermin(int $termin): void
    {
        $this->cicilanTermin = $termin;
        $this->bantuJenis = 'cicilan';
    }

    /**
     * Terbitkan rencana cicilannya di Orcha.
     *
     * Jumlah terminnya tetap diperiksa Orcha, bukan hanya di sini: batasnya
     * bergantung pada tanggal berangkat, dan tanggal itu bisa berubah antara
     * layar dibuka dan tombol ditekan.
     */
    public function buatRencanaCicilan(): void
    {
        if (empty($this->hasil['id'])) {
            return;
        }

        if ($this->cicilanTermin < 2) {
            $this->dispatch('toast-error', message: 'Pilih dulu berapa kali cicilannya.');

            return;
        }

        try {
            $jawaban = $this->orcha()->kirim(
                "/pendaftaran/{$this->hasil['id']}/angsuran",
                ['jumlah_termin' => $this->cicilanTermin],
            );
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());

            return;
        }

        // Dibaca ulang dari Orcha, bukan ditambal dari jawaban POST: yang
        // dipakai layar ini bukan cuma rencananya melainkan posisi tiap
        // termin terhadap uang yang sudah masuk, dan itu dihitung di sana.
        $this->cicilanTersimpan = null;

        // Rencananya jadi; yang ditagih sekarang termin pertamanya. Tombol
        // ini bisa ditekan tanpa kotak pilihnya pernah disentuh, jadi
        // pemindahannya di sini juga — bukan cuma di pilihTermin().
        $this->bantuJenis = 'cicilan';

        $this->dispatch('order-updated', message: $jawaban['pesan'] ?? 'Rencana cicilan dibuat.');
    }

    /*
     | pilihBantuCara, BUKAN pilihCara.
     |
     | Layar ini sudah punya pilihCara() sendiri — ia memilih CARA MENGISI
     | peserta (ketik satu-satu / tempel / unggah). Nama yang sama untuk dua
     | pekerjaan yang tidak berhubungan membuat tombol jalur bayar menutup
     | daftar peserta. Ketahuan oleh php -l ("Cannot redeclare"), bukan oleh
     | mata — di layar sewa namanya bebas karena di sana tidak ada yang kedua.
     */
    public function pilihBantuCara(string $cara): void
    {
        // Ditekan lagi = ditutup. Panel yang hanya bisa dibuka memaksa admin
        // menggulir melewatinya setiap kali ia salah tekan.
        $this->bantuCara = $this->bantuCara === $cara ? '' : $cara;
        $this->resetValidation();
    }

    /**
     * Ketiga pilihan "Yang ditagih sekarang", berikut angkanya.
     *
     * Berderet, bukan di dalam kotak pilih — alasannya ditulis panjang di
     * OrchaSewaBaru::pilihanJenis() dan berlaku sama di sini: admin sedang
     * menelepon, dan pilihan yang tersembunyi di balik kotak harus dibuka
     * dulu untuk dibacakan satu per satu.
     *
     * @return array<int, array<string, string>>
     */
    public function pilihanJenis(): array
    {
        $tagihan = $this->tagihan();
        $cicilan = $this->cicilan();

        $rupiah = fn (int $n): string => 'Rp '.number_format($n, 0, ',', '.');

        // Persennya DAN nominalnya: pemesan menanyakan keduanya, dan yang
        // satu tidak bisa diperiksa tanpa yang lain. Study tour memakai
        // persen yang berbeda (dp_persen_study_tour) — itu sebabnya angkanya
        // dibaca dari jawaban Orcha, bukan dipatok 30 di sini.
        //
        // Dirakit MemakaiTitipanPemesan::ketUangMuka(): sejak titipan bisa
        // dipakai dari layar ini, "25% — Rp 2.500.000" bisa membantah kartu
        // nominal di sebelahnya yang menyebut kekurangannya.
        $dpKet = $this->ketUangMuka();

        $pilihan = [
            [
                'nilai' => 'dp',
                'judul' => 'Uang muka (DP)',
                'ket' => $dpKet !== '' ? $dpKet : 'dibayar di muka',
            ],
            [
                'nilai' => 'pelunasan',
                'judul' => 'Pelunasan',
                'ket' => isset($tagihan['sisa']) ? $rupiah((int) $tagihan['sisa']) : 'seluruhnya',
            ],
        ];

        // Cicilan hanya kalau Orcha mengizinkan. Pilihan yang ditawarkan lalu
        // ditolak servernya sendiri membuat admin menjanjikan sesuatu di
        // telepon yang tidak bisa ia tepati semenit kemudian.
        if ($cicilan['boleh_diangsur'] ?? false) {
            $pilihan[] = ['nilai' => 'cicilan', 'judul' => 'Cicilan', 'ket' => 'dibayar bertahap'];
        }

        $pilihan[] = ['nilai' => 'sebagian', 'judul' => 'Sebagian', 'ket' => 'saya sebutkan'];

        // aria-label memuat kalimat UTUHNYA: judul dan keterangannya terpisah
        // dua baris supaya terbaca sekilas, dan pembaca layar yang mengeja
        // keduanya tanpa jeda menghasilkan kalimat yang terdengar seperti
        // pernyataan, bukan pilihan.
        return array_map(
            fn (array $p): array => $p + ['aria' => $p['judul'].' — '.$p['ket']],
            $pilihan
        );
    }

    /**
     * Berapa yang akan ditagih dengan pilihan sekarang, dalam rupiah.
     *
     * null berarti angkanya belum bisa disebut. Angka yang DIKARANG untuk
     * mengisi tempat kosong jauh lebih mahal daripada tanda pisah: ia
     * dibacakan lewat telepon dan jadi janji.
     */
    public function nominalDitagih(): ?int
    {
        $tagihan = $this->tagihan();

        return match ($this->bantuJenis) {
            /*
             | Lewat SATU PINTU bersama ketiga layar lain
             | (MemanggilOrcha::nominalUangMuka). Bentuk lamanya menagih uang
             | muka PENUH, dan itu benar selama belum ada uang masuk — yang
             | berhenti selalu benar sejak titipan bisa dipakai dari layar ini:
             | uang muka Rp 2.500.000 yang terbantu titipan Rp 1.000.000 tinggal
             | kurang Rp 1.500.000, dan menagih angka penuh melahirkan kelebihan
             | bayar baru, yaitu titipan baru.
             */
            'dp' => $this->nominalUangMuka($tagihan),
            'pelunasan' => isset($tagihan['sisa']) ? (int) $tagihan['sisa'] : null,
            // Termin PERTAMA rencana yang berlaku — uang mukanya. Selama
            // rencananya belum dibuat angkanya belum ada, dan tanda pisah
            // jauh lebih murah daripada angka yang dikarang: yang ini
            // dibacakan lewat telepon dan jadi janji.
            'cicilan' => isset($this->rencanaCicilan()['termin'][0]['nominal'])
                ? (int) $this->rencanaCicilan()['termin'][0]['nominal']
                : null,
            // Di bawah seribu dianggap belum selesai mengetik, bukan angka.
            'sebagian' => ($n = $this->angkaDari($this->bantuNominal)) >= 1000 ? $n : null,
            default => null,
        };
    }

    /**
     * Nominal yang ditagih, sudah berbentuk rupiah.
     *
     * Kalau belum bisa disebut yang keluar tanda pisah — dan itu hanya
     * terjadi saat Orcha tidak menjawab, karena jenis 'sebagian' menampilkan
     * KOTAK ISIANNYA di tempat ini, bukan kalimat.
     */
    public function nominalDitagihTeks(): string
    {
        $nominal = $this->nominalDitagih();

        return $nominal !== null ? 'Rp '.number_format($nominal, 0, ',', '.') : '—';
    }

    /** Pilihan channel yang ditawarkan, apa kata Orcha. */
    public function metodeDoku(): array
    {
        return $this->rujukan('doku')['metode'] ?? [];
    }

    /** Apakah gerbangnya memang hidup di server Orcha. */
    public function dokuHidup(): bool
    {
        return (bool) ($this->rujukan('doku')['aktif'] ?? false);
    }

    /*
     | Nominalnya diformat ulang saat isiannya ditinggalkan, sama seperti
     | isian uang lain di layar ini: "2000000" memaksa admin menghitung
     | nolnya dengan jari sambil menyebut angkanya lewat telepon.
     */
    public function updatedBantuNominal(): void
    {
        $this->bantuNominal = $this->keRupiah($this->angkaDari($this->bantuNominal));
    }

    /**
     * Pesan transfer siap kirim, berisi rekeningnya.
     *
     * Disusun di sini, bukan diketik admin: nomor rekening yang diketik ulang
     * adalah nomor rekening yang bisa salah satu digit.
     */
    public function pesanTransfer(): string
    {
        $rekening = $this->rekeningTransfer();

        if ($rekening === []) {
            return '';
        }

        $paket = trim((string) ($this->hasil['paket']['nama'] ?? ''));
        $kode = trim((string) ($this->hasil['kode'] ?? ''));

        $baris = [
            KabarWa::salam(
                $this->hasil['nama'] ?? null,
                'Terima kasih sudah mendaftar '.($paket !== '' ? '*'.$paket.'*' : 'perjalanan')
                    .' bersama Orcha Journey.',
                $kode !== '' ? 'Kode pendaftaran Anda: *'.$kode.'*' : null,
            ),
            '',
            KabarWa::e('1F3E6').'*Pembayaran*',
            'Silakan ditransfer ke:',
            $rekening['bank'],
            // Nomor rekening DITEBALKAN: itu satu-satunya baris yang disalin
            // orang digit per digit, dan satu digit yang terlewat mengirim
            // uang ke rekening yang bukan milik siapa-siapa di sini.
            '*'.$rekening['nomor'].'*',
            'a.n. '.$rekening['atas_nama'],
        ];

        /*
         | Yang ditagih SEKARANG disebut angkanya, bukan cuma istilahnya.
         |
         | Uang muka yang tidak pernah disebut angkanya bukan uang muka, cuma
         | istilah — dan yang menerimanya lewat WhatsApp mentransfer seluruh
         | total, atau tidak mentransfer sama sekali karena uang sebanyak itu
         | belum ada.
         */
        $ditagih = $this->nominalDitagih();

        if ($ditagih !== null) {
            $baris[] = '';
            /*
             | Uang muka dan pelunasan lewat kalimat BERSAMA empat layar
             | (MemakaiTitipanPemesan), cicilan tetap di sini karena di layar
             | ini rencananya baru dibuat — yang disebut termin PERTAMA.
             |
             | Yang dibetulkan kalimat uang mukanya: "Uang mukanya 30% =
             | Rp 1.000.000" salah begitu titipan ikut membantu, karena angka
             | itu KEKURANGAN uang mukanya, bukan 30% dari apa pun. Yang
             | membacanya pemesan, dan ia tidak punya cara memeriksanya.
             */
            $baris[] = KabarWa::e('1F4B0').match ($this->bantuJenis) {
                'cicilan' => 'Cicilan pertamanya '.$this->nominalDitagihTeks().'.',
                default => $this->kalimatNominalDitransfer($this->nominalDitagihTeks()),
            };
        }

        $baris[] = '';
        $baris[] = 'Setelah transfer, mohon kirimkan buktinya ke nomor ini ya.';

        return implode("\n", $baris).KabarWa::penutup();
    }

    public function tautanWa(string $pesan): string
    {
        return TautanWa::kirim($this->hasil['whatsapp'] ?? null, $pesan);
    }

    /**
     * Kabar untuk rombongan yang baru tercatat, berikut tautan kesehatannya.
     *
     * Tanggal berangkatnya TIDAK ada di jawaban POST /pendaftaran — ia ada di
     * keberangkatan yang barusan dipilih, dan pilihannya masih utuh di sini
     * sampai admin menekan "Daftarkan rombongan lain". Diambil dari situ,
     * bukan diminta ulang ke Orcha: satu panggilan jaringan untuk satu
     * tanggal yang sudah ada di tangan adalah panggilan yang bisa gagal.
     */
    public function pesanPendaftaran(): string
    {
        return PesanPendaftaranRombongan::susun(
            $this->hasil,
            $this->keberangkatanTerpilih()['tanggal_berangkat'] ?? null,
        );
    }

    /** Versi tanpa penanda emoji — untuk href cadangan dan pratayang awal. */
    public function pesanPendaftaranPolos(): string
    {
        return KabarWa::polos($this->pesanPendaftaran());
    }

    /**
     * Pratayang pesan transfer, tanpa penanda emoji.
     *
     * Pesan transfer ikut memakai salam dan tanda tangan yang sama: dua pesan
     * dari nomor yang sama, ke orang yang sama, dalam menit yang sama — yang
     * satu menyebut Orcha Journey dan yang lain tidak sama sekali membuat
     * salah satunya terbaca seperti bukan dari travel yang sama.
     */
    public function pesanTransferPolos(): string
    {
        return KabarWa::polos($this->pesanTransfer());
    }

    /**
     * Membuatkan halaman bayar DOKU untuk rombongan yang baru tercatat.
     *
     * Jalurnya sama persis dengan halaman rincian — POST
     * /pendaftaran/{id}/bayar-doku — supaya dua layar yang menagih hal yang
     * sama tidak pernah menagih dengan cara yang berbeda.
     */
    public function buatkanTagihan(): void
    {
        if (empty($this->hasil['id'])) {
            return;
        }

        $this->validate([
            'bantuJenis' => 'required|string|in:dp,pelunasan,cicilan,sebagian',
            'bantuMetode' => 'nullable|string',
        ], [], [
            'bantuJenis' => 'yang ditagih',
            'bantuMetode' => 'cara bayar',
        ]);

        /*
         | 'cicilan' di layar, 'angsuran' di Orcha.
         |
         | Kata layarnya sengaja berbeda: yang dibaca admin dan dibacakannya
         | lewat telepon adalah kata yang dipakai pemesan, dan tidak ada
         | pemesan yang bertanya "boleh diangsur?". Nama jenis di API tidak
         | ikut diganti — itu nama yang sama dengan jalur sewa, dan
         | menggantinya berarti migrasi tanpa menambah satu pun kejelasan.
         */
        $jenis = $this->bantuJenis === 'cicilan' ? 'angsuran' : $this->bantuJenis;

        /*
         | Tanpa rencana, tidak ada termin yang bisa ditagih — Orcha menjawab
         | "Tidak ada tagihan yang bisa dibayar untuk pilihan itu", kalimat
         | yang tidak memberi tahu admin apa yang harus ia lakukan. Yang di
         | sini menyebut langkahnya.
         */
        if ($jenis === 'angsuran' && ! $this->rencanaCicilan()) {
            $this->dispatch('toast-error',
                message: 'Buat dulu rencana cicilannya — tagihan per termin baru ada setelah itu.');

            return;
        }

        $nominal = null;

        if ($this->bantuJenis === 'sebagian') {
            $nominal = $this->angkaDari($this->bantuNominal);
            $sisa = (int) ($this->tagihan()['sisa'] ?? 0);

            /*
             | Dijaga DI SINI juga, walau Orcha menolaknya sendiri.
             |
             | Penolakan Orcha datang sebagai toast setelah satu perjalanan
             | jaringan, dan admin yang sedang berbicara di telepon membacanya
             | sebagai "sistemnya bermasalah". Yang di sini menempel pada
             | isiannya, menyebut angka yang berlaku, dan muncul sebelum ada
             | yang menunggu. Yang berwenang tetap Orcha.
             */
            if ($nominal < 1000) {
                $this->addError('bantuNominal', 'Sebutkan berapa yang mau ditagih, minimal Rp 1.000.');

                return;
            }

            if ($sisa > 0 && $nominal > $sisa) {
                $this->addError('bantuNominal',
                    'Lebih besar daripada sisa tagihan ('.$this->keRupiah($sisa).'). '
                    .'Kalau memang mau menagih seluruhnya, pilih pelunasan.');

                return;
            }
        }

        try {
            // 'metode' tetap dikirim walau null — penjagaan tersendiri di
            // halaman rincian, dan bentuk kiriman yang sama dipakai di sini.
            // Yang bersyarat cuma 'nominal': mengirimkannya pada jenis yang
            // nominalnya dihitung Orcha berarti admin menentukan sendiri
            // besar uang mukanya.
            $isi = [
                'jenis' => $jenis,
                'metode' => $this->bantuMetode ?: null,
            ];

            if ($nominal !== null) {
                $isi['nominal'] = $nominal;
            }

            $hasil = $this->orcha()->kirim("/pendaftaran/{$this->hasil['id']}/bayar-doku", $isi);

            $this->tagihanBantu = $hasil['data'] ?? [];

            $this->dispatch('order-updated',
                message: $hasil['pesan'] ?? 'Halaman pembayaran dibuatkan.');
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
            'pendampingGratis', 'hargaJual', 'hargaModal', 'biayaTetap', 'titikJemput', 'jemputKetik', 'catatan',
            'catatanInternal', 'kodeRujukan', 'voucherFyj', 'perkiraan', 'perkiraanUntuk', 'caraPeserta',
            'pemesanCari', 'hasilPemesan', 'pemesanDicari', 'pemesanGagal', 'kategoriTab',
            'pendampingTampil', 'jemputDaftar', 'caraDipilih',
            'berkasPeserta', 'hasil', 'rabId', 'rabTerpilih', 'tanpaRab',
            'kembaran', 'kembaranPesan',
            // Asal Find Your Journey ikut dilupakan. Dibiarkan, pita "isian
            // ini datang dari peserta X" tetap terpampang di atas rombongan
            // BERIKUTNYA yang tidak ada hubungannya dengan orang itu — dan
            // vouchernya sudah dikosongkan di baris atas, jadi pitanya
            // menjanjikan potongan yang tidak lagi terkirim.
            'dariFyj', 'dariFyjNama',
            // Panel bantu bayar ikut dikosongkan: tagihan DOKU rombongan
            // sebelumnya yang tertinggal di layar adalah tautan hidup milik
            // orang lain, dan yang mengirimkannya tidak punya cara tahu.
            'bantuCara', 'bantuJenis', 'bantuNominal', 'bantuMetode',
            'tagihanBantu', 'tagihanHasil', 'titipanHasil', 'cicilanTermin']);

        /*
         | Jawaban /angsuran TIDAK perlu dikosongkan di sini, dan baris yang
         | mengosongkannya sempat ditulis sebelum uji mutasi membuktikannya
         | kode mati.
         |
         | $cicilanTersimpan privat, jadi Livewire tidak membawanya antar
         | permintaan — tiap permintaan memulainya null. Dan di dalam satu
         | permintaan pun tidak ada bocor: lagi() berjalan SEBELUM render,
         | dan cicilan() baru dipanggil dari render. Mencabut barisnya tidak
         | memerahkan satu pun uji, sementara komentar yang menjanjikan ia
         | mencegah sesuatu membuat orang berikutnya menyalinnya ke tempat
         | yang benar-benar butuh — lalu mengira sudah aman.
         |
         | Yang menjaganya tetap ada: uji "keadaan cicilan rombongan
         | sebelumnya tidak bocor" mendaftarkan rombongan KEDUA dan menuntut
         | jawabannya ditanyakan ulang. Ia akan merah kalau properti ini
         | suatu hari dijadikan publik.
         */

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
        $this->peserta = [$this->barisKosong()];
        $this->resetValidation();
    }

    public function render()
    {
        // Saran jenis dibaca ULANG kalau titipan baru saja dipakai; penandanya
        // dipasang MemakaiTitipanPemesan::pakaiTitipan(), dan ia tidak pernah
        // menyala kalau admin sudah memilih jenisnya sendiri.
        if ($saran = $this->saranJenisSesudahTitipan()) {
            $this->bantuJenis = $saran;
        }

        return view('livewire.pages.admin.orcha.pendaftaran.daftarkan', [
            'pilihanPaket' => $this->rujukan('paket_wisata'),
            'pilihanRab' => $this->pilihanRab(),
            'rabPaket' => $this->rabPaket(),
            /*
             | Tiga bahan panel "Bantu bayar", dikirim lewat view dan bukan
             | dipanggil di Blade: ketiganya membaca rujukan() yang sama, dan
             | memanggilnya dari Blade berarti ia dibaca ulang tiap kali
             | disebut. Bentuknya mengikuti OrchaSewaBaru::render().
             */
            'rekening' => $this->rekeningTransfer(),
            'dokuHidup' => $this->dokuHidup(),
            'metodeDoku' => $this->metodeDoku(),
            'tagihan' => $this->tagihan(),
            // Dipanggil SEKALI di sini, bukan di Blade: panel cicilan
            // menyebutnya empat kali, dan pemanggilan dari Blade berarti
            // satu perjalanan ke Orcha untuk tiap sebutan.
            'cicilan' => $this->cicilan(),
        ])->layout('livewire.layout.templateindex');
    }
}
