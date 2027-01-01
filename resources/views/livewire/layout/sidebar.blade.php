<?php

use App\Livewire\Actions\Logout;
use App\Models\CustomerMessage;
use App\Models\Order;
use App\Models\OrderUpload;
use App\Models\PemesananRsc;
use App\Models\ProductReview;
use App\Models\Task;
use App\Models\Testimoni;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * 'lemon' | 'orcha' | 'asthana' | 'surat' — ditetapkan SEKALI saat bilah dipasang.
     *
     * Dulu mode dihitung dari request()->routeIs() di with(), yang ikut
     * dijalankan ulang saat event 'sidebar-badge-updated' merender bilah ini
     * lewat /livewire/update. Di permintaan itu tidak ada rute halaman, jadi
     * bilah Orcha tiba-tiba berganti menu lemon di tengah pekerjaan.
     */
    public string $mode = 'lemon';

    public function mount(): void
    {
        $this->mode = match (true) {
            request()->routeIs('admin.orcha.*') => 'orcha',
            \App\Support\Asthana\ModeAsthana::aktif() => 'asthana',
            \App\Support\Surat\ModeSurat::aktif() => 'surat',
            default => 'lemon',
        };
    }

    public function logout(Logout $logout): void
    {
        $logout();

        // Setelah logout arahkan ke halaman login, bukan beranda publik.
        $this->redirect(route('login'));
    }

    /**
     * Segarkan badge saat komponen lain mengubah hal yang dihitung badge
     * (mis. menyetujui testimoni, memproses pesanan) — tanpa refresh halaman.
     *
     * Body sengaja kosong: menerima event sudah memicu Livewire me-render ulang
     * komponen ini, sehingga with() menghitung ulang angkanya.
     */
    #[On('sidebar-badge-updated')]
    public function refreshBadge(): void
    {
        //
    }

    /**
     * Jumlah Pesanan Toko berstatus "paid" — sudah dibayar tapi belum diproses,
     * jadi perlu ditindaklanjuti. Ditampilkan sebagai badge di sidebar supaya
     * tidak terlewat. Hanya dihitung bila user memang boleh melihat menunya.
     */
    public function with(): array
    {
        $login = auth()->check();
        $u = $login ? auth()->user() : null;

        $pesananTokoPaid = $login && $u->hasPermission('view_pemesanantoko')
            ? Order::paid()->masihAdaItemAktif()->count() : 0; // yang semua itemnya batal tidak perlu diproses

        // Testimoni menunggu moderasi (status 'pending'). Otomatis habis saat
        // admin menyetujui (active) atau menolak (non-active) — seragam
        // dengan Ulasan Produk.
        $testimoniBaru = $login && $u->hasPermission('view_testimoni')
            ? Testimoni::menunggu()->count() : 0;

        // Ulasan produk menunggu moderasi. Status 'pending' sudah jelas artinya
        // (ditolak jadi 'hidden') — badge otomatis habis saat disetujui/disembunyikan.
        $ulasanBaru = $login && $u->hasPermission('view_productreview')
            ? ProductReview::where('status', 'pending')->count() : 0;

        // Pesan helpdesk yang belum dibaca admin. Otomatis berkurang saat admin
        // membuka pesan (markAsRead di halaman detail).
        $helpdeskBaru = $login && $u->hasPermission('view_customer_message')
            ? CustomerMessage::query()->bukanSpam()->unread()->count() : 0;

        // Task SAYA yang sudah mendesak: lewat tenggat atau jatuh tempo hari
        // ini. Sengaja BUKAN semua yang belum selesai — badge yang selalu
        // menampilkan angka berhenti dibaca, dan yang tidak pernah kosong
        // tidak pernah berarti.
        $taskMendesak = $login && $u->hasPermission('view_task')
            ? Task::where('user_id', $u->id)
                ->where('progress', '!=', 'selesai')
                ->whereNotNull('deadline_selesai')
                ->whereDate('deadline_selesai', '<=', today())
                ->count()
            : 0;

        // Batch RSC yang akunnya berakhir dalam 7 hari: waktunya perpanjang
        // atau mengganti akun. Hitungan per BATCH, bukan per peserta.
        $rscSegera = $login && $u->hasPermission('view_pesananrsc')
            ? PemesananRsc::segeraBerakhir(\App\Livewire\Pages\Admin\PemesananRSC\PemesananrscList::BATAS_SEGERA)
                ->select('nama_camp', 'batch_camp')->distinct()->get()->count()
            : 0;

        // Akun Pesanan Toko yang habis dalam 7 hari dan BELUM diingatkan
        // (yang sudah diperpanjang tidak dihitung — PengingatPerpanjangan).
        $tokoSegera = $login && $u->hasPermission('view_pemesanantoko')
            ? \App\Models\OrderItem::query()
                ->tap(fn ($q) => \App\Support\PengingatPerpanjangan::scopeSegeraHabis($q))
                ->whereNull('ingat_perpanjang_at')->count()
            : 0;

        // Pengecekan plagiasi yang menunggu diproses. Penting karena paket 5x
        // diunggah bertahap: file ke-2 dst bisa masuk berhari-hari kemudian.
        $pengecekanBaru = $login && $u->hasPermission('view_pemesanantoko')
            ? OrderUpload::where('status', 'menunggu')->count() : 0;

        // Orcha Journey: pekerjaan yang menunggu di aplikasi tetangga. Angkanya
        // diambil lewat API, disimpan sebentar, dan dibungkus rescue di dalam
        // OrchaClient — Orcha yang sedang mati tidak boleh ikut mematikan
        // sidebar lemon yang tampil di setiap halaman.
        $orchaPerlu = $login && $u->hasPermission('akses_orcha')
            ? app(\App\Services\OrchaClient::class)->perluDitindak() : 0;

        return [
            'pesananTokoPaid' => $pesananTokoPaid,
            'testimoniBaru' => $testimoniBaru,
            'ulasanBaru' => $ulasanBaru,
            'helpdeskBaru' => $helpdeskBaru,
            'pengecekanBaru' => $pengecekanBaru,
            'taskMendesak' => $taskMendesak,
            'rscSegera' => $rscSegera,
            'tokoSegera' => $tokoSegera,
            'orchaPerlu' => $orchaPerlu,
            'modeOrcha' => $this->mode === 'orcha',
            'modeAsthana' => $this->mode === 'asthana',
            'modeSurat' => $this->mode === 'surat',
            'suratPerlu' => $login && $u->hasPermission('akses_arsip_surat')
                ? \App\Support\Surat\ModeSurat::perlu($u)
                : ['surat_baru' => 0, 'disposisi_telat' => 0, 'retensi_habis' => 0],
            'asthanaPerlu' => $login && $u->hasPermission('akses_asthana')
                ? \App\Support\Asthana\ModeAsthana::perlu($u) : ['pelamar_baru' => 0, 'pesan_belum_dibaca' => 0, 'lowongan_lewat_batas' => 0, 'cuti_menunggu' => 0],

            // Badge di judul tab (mis. "(3) lemon") = jumlah hal BARU yang perlu
            // ditindaklanjuti: pesanan toko paid + testimoni + ulasan + helpdesk.
            // Aturan hitungnya sama dengan badge sidebar; ikut segar saat
            // sidebar-badge-updated di-dispatch.
            'titleBadge' => $pesananTokoPaid + $testimoniBaru + $ulasanBaru + $helpdeskBaru,
        ];
    }
}; ?>

<div id="sidebar">
    {{-- Badge judul tab & popup notifikasi OS DIPINDAH ke komponen terpisah
         <livewire:layout.notif-poller /> (di layout). Sidebar TIDAK boleh
         di-poll: setiap poll me-render ulang menu sehingga request()->routeIs()
         dievaluasi ulang & kelas .active/.open hilang (dropdown menutup sendiri). --}}
    <style>
        /* ============ Sidebar — tema lemon (seragam dengan halaman login) ============ */
        #sidebar .sidebar-wrapper {
            background: #ffffff;
            border-right: 1px solid #eef0f4;
        }

        /* ----- Brand: logo & teks persis seperti login ----- */
        #sidebar .sidebar-header {
            padding: 1.15rem 1.1rem .5rem;
        }

        #sidebar .logo {
            padding: 0;
        }

        #sidebar .lemon-brand-side {
            display: inline-flex;
            align-items: center;
            gap: .65rem;
        }

        #sidebar .lemon-logo {
            width: 44px;
            height: 44px;
            margin: 0;
            flex-shrink: 0;
            filter: drop-shadow(0 8px 14px rgba(202, 138, 4, .35));
        }

        #sidebar .lemon-spin {
            transform-box: fill-box;
            transform-origin: center;
            animation: lemonBob 4s ease-in-out infinite;
        }

        #sidebar .lemon-pulse {
            transform-box: fill-box;
            transform-origin: center;
            animation: lemonJuice 4s ease-in-out infinite;
        }

        @keyframes lemonBob {
            0%, 100% { transform: rotate(-8deg) translateY(0); }
            50% { transform: rotate(8deg) translateY(-5px); }
        }

        @keyframes lemonJuice {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        #sidebar .lsb-text {
            display: flex;
            flex-direction: column;
            line-height: 1;
        }

        #sidebar .lemon-brand {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -.5px;
            line-height: 1;
            margin: 0;
            background: linear-gradient(135deg, #ca8a04, #4d7c0f);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            white-space: nowrap;
        }

        #sidebar .lemon-by {
            font-size: .6rem;
            letter-spacing: 3px;
            text-transform: uppercase;
            font-weight: 700;
            color: #a3a3a3;
            margin: 3px 0 0;
            white-space: nowrap;
        }

        /* ----- Judul section ----- */
        #sidebar .sidebar-title {
            color: #a0a6b4;
            font-size: .68rem;
            letter-spacing: .14em;
            text-transform: uppercase;
            font-weight: 700;
            padding: 0 1.1rem;
            margin: 1.35rem 0 .35rem;
        }

        /* ----- Item menu ----- */
        #sidebar .sidebar-menu {
            padding: 0 .35rem;
        }

        #sidebar .sidebar-item {
            margin: 3px .3rem;
        }

        #sidebar .sidebar-link {
            display: flex;
            align-items: center;
            gap: .7rem;
            border-radius: 12px;
            padding: .68rem .85rem;
            color: #556070;
            font-weight: 600;
            font-size: .93rem;
            transition: background .18s ease, color .18s ease;
        }

        #sidebar .sidebar-link i {
            font-size: 1.08rem;
            color: #9aa0ae;
            min-width: 20px;
            text-align: center;
            transition: color .18s ease;
        }

        #sidebar .sidebar-link:hover {
            background: rgba(132, 204, 22, .10);
            color: #4d7c0f;
        }

        #sidebar .sidebar-link:hover i {
            color: #65a30d;
        }

        /* Aktif — item sederhana (Dashboard, Task) jadi pil gradien lime */
        #sidebar .sidebar-item.active:not(.has-sub)>.sidebar-link {
            background: linear-gradient(135deg, #84cc16, #4d7c0f);
            color: #fff;
            box-shadow: 0 8px 16px rgba(101, 163, 13, .28);
        }

        #sidebar .sidebar-item.active:not(.has-sub)>.sidebar-link i {
            color: #fff;
        }

        /* Aktif — parent (punya submenu): sorotan lembut */
        #sidebar .sidebar-item.has-sub.active>.sidebar-link {
            background: rgba(132, 204, 22, .10);
        }

        /* Recolor semua text-primary di sidebar jadi lime (state aktif parent) */
        #sidebar .text-primary {
            color: #4d7c0f !important;
        }

        #sidebar i.text-primary {
            color: #65a30d !important;
        }

        /* ----- Submenu ----- */
        #sidebar .submenu-link {
            border-radius: 10px;
            padding: .5rem .8rem .5rem 2.7rem;
            color: #6b7280;
            font-weight: 500;
            font-size: .88rem;
            transition: background .16s ease, color .16s ease;
        }

        #sidebar .submenu-link:hover {
            background: rgba(132, 204, 22, .08);
            color: #4d7c0f;
        }

        /* ===== Badge jumlah (mis. Pesanan Toko yang sudah dibayar) ===== */
        #sidebar .sidebar-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 19px;
            height: 19px;
            padding: 0 6px;
            border-radius: 999px;
            background: #ef4444;
            color: #fff;
            font-size: .67rem;
            font-weight: 700;
            line-height: 1;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(239, 68, 68, .45);
        }

        /* Pengingat perpanjangan (akun segera habis): oranye, beda dari "baru". */
        #sidebar .sidebar-badge.sidebar-badge-segera {
            gap: 3px; background: #f97316; box-shadow: 0 2px 6px rgba(249, 115, 22, .4);
        }
        #sidebar .sidebar-badge.sidebar-badge-segera i.bi { font-size: .62rem; line-height: 1; }

        /* Menu dropdown punya chevron absolut di kanan (right:15px, lebar 20px) —
           beri jarak agar badge tidak tertimpa chevron. */
        #sidebar .sidebar-item.has-sub>.sidebar-link .sidebar-badge {
            margin-right: 24px;
        }

        /* .submenu-link aslinya block; dijadikan flex HANYA saat memuat badge
           supaya badge bisa didorong ke kanan tanpa mengubah submenu lain. */
        #sidebar .submenu-link.has-badge {
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        /* Kelompok lencana (mis. Pesanan Toko: merah "baru" + oranye "segera
           habis"): selalu di kanan dan tidak pernah terbelah. */
        #sidebar .sidebar-badge-grup {
            display: inline-flex; align-items: center; gap: 4px;
            margin-left: auto; flex-shrink: 0;
        }

        /* Bila teks + lencana tidak muat satu baris, lencananya turun ke
           baris berikutnya (tetap rata kanan). Tanpa ini lencana yang tak
           boleh menyusut didorong keluar tepi kanan submenu dan terpotong.
           Berlaku di SEMUA lebar: menu samping desktop sama lebarnya (300px)
           dengan laci di ponsel, dan lencana oranye Pesanan Toko terpotong
           di sana juga. */
        #sidebar .submenu-link.has-badge { flex-wrap: wrap; row-gap: 4px; }

        #sidebar .submenu-item.active>.submenu-link {
            background: linear-gradient(135deg, #84cc16, #4d7c0f);
            color: #fff;
            font-weight: 700;
            box-shadow: 0 8px 16px rgba(101, 163, 13, .28);
        }

        #sidebar .submenu-item.active>.submenu-link:hover {
            color: #fff;
        }

        /* ----- Logout ----- */
        #sidebar .sidebar-item button.sidebar-link {
            color: #e11d48;
        }

        #sidebar .sidebar-item button.sidebar-link i {
            color: #f43f5e;
        }

        #sidebar .sidebar-item button.sidebar-link:hover {
            background: rgba(244, 63, 94, .10);
            color: #be123c;
        }

        #sidebar .sidebar-item button.sidebar-link:hover i {
            color: #e11d48;
        }

        #sidebar .sidebar-toggler .sidebar-hide {
            color: #9aa0ae;
        }

        /* ----- Orcha Journey: tombol pindah aplikasi -----
           Warnanya sengaja beda dari lemon (biru laut) supaya admin langsung
           sadar sedang berpindah ke data aplikasi lain. */
        #sidebar .orcha-ganti>.sidebar-link {
            background: linear-gradient(135deg, #0f2d4a, #1d6fa5);
            color: #fff !important;
            border-radius: .7rem;
            margin: 0 .35rem;
        }

        #sidebar .orcha-ganti>.sidebar-link i {
            color: #ffd772 !important;
        }

        #sidebar .orcha-ganti>.sidebar-link:hover {
            filter: brightness(1.08);
        }

        /* Hitungan bukti yang menunggu dicek.

           Kuning-jingga, bukan merah: ini pekerjaan yang menunggu, bukan
           kesalahan. Merah di bilah samping yang tidak pernah bisa dinolkan
           lama-lama berhenti dibaca. */
        #sidebar .orcha-hitung-menu {
            margin-left: auto;
            min-width: 1.45rem;
            padding: .08rem .4rem;
            border-radius: 99px;
            background: #ffd772;
            color: #5b3d00;
            font-size: .7rem;
            font-weight: 800;
            line-height: 1.5;
            text-align: center;
        }

        /* Tautannya perlu jadi baris lentur supaya lencananya bisa didorong ke
           tepi kanan tanpa menabrak tulisannya. */
        #sidebar .sidebar-link:has(> .orcha-hitung-menu) {
            display: flex;
            align-items: center;
        }

        #sidebar .orcha-lencana-menu {
            display: block;
            margin: .25rem .35rem .5rem;
            padding: .55rem .75rem;
            border-radius: .7rem;
            background: linear-gradient(135deg, #0f2d4a, #1d6fa5);
            color: #ffd772;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        /* Mode Asthana: warna grup Asthana (biru → toska → hijau), padanan Orcha. */
        #sidebar .asthana-ganti>.sidebar-link {
            background: linear-gradient(120deg, #2455e6, #0ea5c6 60%, #17a974);
            margin-bottom: .45rem;
        }

        #sidebar .asthana-ganti>.sidebar-link i {
            color: #fff !important;
        }

        #sidebar .asthana-lencana-menu {
            display: flex;
            align-items: center;
            gap: .5rem;
            margin: .25rem .35rem .5rem;
            padding: .5rem .75rem;
            border-radius: .7rem;
            background: linear-gradient(120deg, #2455e6, #0ea5c6 60%, #17a974);
            color: #fff;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        #sidebar .asthana-lencana-menu img {
            width: 22px;
            height: 22px;
            border-radius: 6px;
            background: #fff;
        }

        /* Mode Arsip Surat: cokelat-kertas, padanan Orcha & Asthana.
           Warnanya sengaja beda dari keduanya supaya admin langsung sadar
           sedang melihat data aplikasi yang lain. */
        #sidebar .surat-ganti>.sidebar-link {
            background: linear-gradient(135deg, #5b3b1a, #a9702c 65%, #c9972f);
            margin-bottom: .45rem;
        }

        #sidebar .surat-ganti>.sidebar-link i {
            color: #ffe9b8 !important;
        }

        #sidebar .surat-lencana-menu {
            display: flex;
            align-items: center;
            gap: .5rem;
            margin: .25rem .35rem .5rem;
            padding: .55rem .75rem;
            border-radius: .7rem;
            background: linear-gradient(135deg, #5b3b1a, #a9702c 65%, #c9972f);
            color: #ffe9b8;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
    </style>
    <div class="sidebar-wrapper active">
        <div class="sidebar-header position-relative">
            <div class="d-flex justify-content-between align-items-center">
                <div class="logo">
                    <a href="{{ route('admin.dashboard') }}" class="lemon-brand-side text-decoration-none" wire:navigate>
                        @include('livewire.pages.auth.partials.lemon-logo')
                        <span class="lsb-text">
                            <span class="lemon-brand">lemon</span>
                            <span class="lemon-by">by acm</span>
                        </span>
                    </a>
                </div>
                <div class="sidebar-toggler x">
                    <a href="#" class="sidebar-hide d-xl-none d-block"><i class="bi bi-x bi-middle"></i></a>
                </div>
            </div>
        </div>
        <div class="sidebar-menu">
            <ul class="menu">
                {{-- Saat admin berada di halaman Orcha, seluruh menu berganti jadi
                     milik Orcha. Penandanya alamat rute (bukan sesi) supaya admin
                     bisa membuka dua tab — lemon dan Orcha — tanpa saling ganggu. --}}
                @if ($modeOrcha)
                    <li class="orcha-lencana-menu">
                        <i class="bi bi-water"></i> Orcha Journey
                    </li>

                    @php
                        /*
                         | Menu Orcha dikelompokkan seperti bilah lemon: satu
                         | judul kecil di atas tiap kelompok.
                         |
                         | Sebelumnya lima belas menu berderet rata tanpa jeda,
                         | sehingga mencari satu halaman berarti membaca seluruh
                         | daftar dari atas — dan "Bagian Pemeriksaan" yang duduk
                         | di antara Armada dan Destinasi terbaca seperti salah
                         | tempat padahal tidak.
                         |
                         | URUTANNYA SENGAJA TIDAK DIUBAH, hanya disisipi judul.
                         | Dua ketetanggaan di bawah ini dipilih dengan alasan
                         | yang sudah dicatat, dan mengurutkan ulang demi
                         | kerapian akan menghapus alasannya tanpa jejak.
                         */
                        $menuOrcha = [
                            'Menu' => [
                                ['admin.orcha.dashboard', 'bi-grid-fill', 'Dashboard'],
                                // Bertetangga dengan Dashboard karena keduanya
                                // menjawab "apa yang terjadi", bukan mengelola
                                // satu jenis data — bedanya jangkauan waktu.
                                ['admin.orcha.jejak-audit', 'bi-clock-history', 'Jejak Audit'],
                            ],

                            // Semua yang datang dari pelanggan, dan karena itu
                            // semuanya berpenanda angka: semakin ke bawah,
                            // semakin jauh dari uang yang sudah masuk.
                            'Pemesanan' => [
                                /*
                                 | SATU menu untuk tiga daftar: Pendaftaran Trip,
                                 | Sewa Kendaraan, dan Bukti Pembayaran.
                                 |
                                 | Namanya "Pesanan Masuk", bukan "Pemesanan":
                                 | kelompok yang memuatnya sudah bernama
                                 | Pemesanan, dan butir yang senama dengan judul
                                 | kelompoknya terbaca seperti judul yang
                                 | tercetak dua kali.
                                 |
                                 | Ketiganya menjawab satu pertanyaan yang sama —
                                 | pesanan masuk, uangnya sudah atau belum — dan
                                 | yang menyambungkannya cuma kode pesanan. Admin
                                 | yang sedang memeriksa satu kode pasti berpindah
                                 | di antara ketiganya, dan tiga menu berjauhan
                                 | berarti tiap perpindahan kembali dulu ke sini.
                                 |
                                 | Halamannya TETAP tiga, lengkap dengan saringan
                                 | khas masing-masing; yang disatukan pintunya.
                                 | Perpindahan antartab ada di bilah tab di kepala
                                 | tiap layar (partials/tab-pemesanan).
                                 |
                                 | Unsur keempat = rute lain yang ikut menyalakan
                                 | menu ini. Tanpa itu menu padam begitu admin
                                 | membuka tab kedua atau ketiga, dan bilah samping
                                 | berhenti memberi tahu ia sedang berada di mana.
                                 */
                                [
                                    'admin.orcha.pendaftaran', 'bi-clipboard-check', 'Pesanan Masuk',
                                    ['admin.orcha.penyewaan', 'admin.orcha.pembayaran'],
                                ],
                                /*
                                 | SATU menu untuk dua daftar: Pengajuan Pembatalan
                                 | dan Titipan Saldo.
                                 |
                                 | Keduanya tentang uang yang ada di kas kami tetapi
                                 | BUKAN pendapatan kami, dan di situlah sebagian
                                 | besar titipan lahir: dana pembatalan yang dipilih
                                 | disimpan, dan kelebihan bayar saat rombongan
                                 | pindah paket. Admin yang baru menyetujui sebuah
                                 | pembatalan lalu harus memeriksa titipannya, dan
                                 | sebelum keduanya satu pintu tiap perpindahan itu
                                 | kembali dulu ke bilah ini.
                                 |
                                 | Angkanya hanya menghitung pembatalan — titipan
                                 | tidak pernah "menunggu dikerjakan" (lihat
                                 | OrchaUangKembaliPerhatian).
                                 */
                                [
                                    'admin.orcha.pembatalan', 'bi-arrow-counterclockwise', 'Pembatalan & Titipan',
                                    ['admin.orcha.saldo'],
                                ],
                                /*
                                 | SATU menu untuk tiga daftar: Pesan Kontak, Daftar
                                 | Tunggu, dan peserta Find Your Journey.
                                 |
                                 | Tak satu pun dari ketiganya pesanan — tidak ada
                                 | kode, tidak ada uang, tidak ada jadwal — dan
                                 | semuanya berakhir sama: seseorang mengangkat
                                 | telepon. Dulu ketiganya tiga baris berderet di
                                 | sini, dan yang mengerjakannya membuka ketiganya
                                 | berurutan tiap pagi.
                                 |
                                 | Namanya "Calon Pelanggan", bukan nama salah satu
                                 | daftarnya: menu bernama "Pesan Kontak" yang juga
                                 | memuat dua daftar lain membuat dua daftar itu
                                 | tidak bisa dicari oleh siapa pun yang belum tahu
                                 | ia ada di situ.
                                 */
                                [
                                    'admin.orcha.pesan', 'bi-person-lines-fill', 'Calon Pelanggan',
                                    ['admin.orcha.daftar-tunggu', 'admin.orcha.find-your-journey'],
                                ],
                            ],

                            /*
                             | DELAPAN pintu untuk enam belas layar.
                             |
                             | Sebelumnya enam belas baris berderet di sini, dan
                             | mencari satu halaman berarti membaca seluruhnya
                             | dari atas. Yang dilebur dipilih dengan uji yang
                             | sama dengan kelompok Pemesanan: bukan "mirip
                             | topiknya", melainkan orang yang mengerjakan SATU
                             | tugas BERPINDAH di antara layar-layar itu — dan
                             | selama pintunya terpisah, tiap perpindahan kembali
                             | dulu ke bilah ini.
                             |
                             | Tiap peleburan di bawah memakai alasan yang SUDAH
                             | tercatat sebagai komentar ketetanggaan di sini
                             | sebelum dikelompokkan. Itu memang petunjuknya:
                             | dua layar yang perlu dijelaskan mengapa harus
                             | bertetangga sebenarnya sedang meminta satu pintu.
                             |
                             | Unsur keempat = rute lain yang ikut menyalakan
                             | menu ini. Tanpa itu menu padam begitu admin
                             | membuka tab kedua, dan bilah samping berhenti
                             | memberi tahu ia sedang berada di mana.
                             */
                            'Layanan & Armada' => [
                                ['admin.orcha.paket', 'bi-map', 'Paket Wisata'],

                                /*
                                 | SATU menu untuk dua layar: RAB & Itinerary dan
                                 | Tunggakan Rekap.
                                 |
                                 | Keduanya membaca rekap yang sama. Alurnya sudah
                                 | tertulis sebelum dikelompokkan: yang menagih
                                 | vendor membuka Tunggakan untuk mencari TRIP
                                 | MANA, lalu membuka RAB trip itu.
                                 |
                                 | Jalur /admin/orcha/rab adalah AWALAN dari
                                 | /admin/orcha/rab/tunggakan, dan itu sempat
                                 | menyalakan dua kartu tab sekaligus — lihat
                                 | pencocokan terpanjang di partials/tab-fitur.
                                 */
                                [
                                    'admin.orcha.rab', 'bi-calculator', 'RAB & Itinerary',
                                    ['admin.orcha.rab.tunggakan'],
                                ],

                                /*
                                 | SATU menu untuk tiga laporan: Keuntungan Paket,
                                 | Keuntungan Sewa, Keuangan Trip.
                                 |
                                 | Ketiganya hanya DIBACA — tidak ada yang diisi
                                 | di sana — dan menjawab satu pertanyaan yang
                                 | sama pada akhir bulan.
                                 |
                                 | Keuangan Trip disisipkan di bawah, hanya untuk
                                 | pemegang izinnya; di bilah tabnya disaring
                                 | dengan izin yang sama.
                                 */
                                [
                                    'admin.orcha.keuntungan', 'bi-graph-up-arrow', 'Laporan Untung',
                                    ['admin.orcha.keuntungan-sewa'],
                                ],

                                /*
                                 | SATU menu untuk tiga layar: Master Harga, Hari
                                 | Libur, Musim Harga.
                                 |
                                 | Hari Libur tidak berguna tanpa Master Harga: ia
                                 | hanya memilih antara dua tarif yang diisi di
                                 | sana. Dan Hari Libur vs Musim Harga adalah dua
                                 | layar yang PALING MUDAH TERTUKAR di seluruh
                                 | Orcha — Nataru yang diisi sebagai tanggal merah
                                 | dibayar tarif hari Sabtu, dan tidak ada apa pun
                                 | yang berbunyi. Sebagai tiga menu, bedanya cuma
                                 | terbaca kalau orangnya kebetulan menggulir
                                 | bilah ini; sebagai bilah tab, ketiganya
                                 | berdampingan tepat pada saat memilih.
                                 */
                                [
                                    'admin.orcha.master-harga', 'bi-tags', 'Harga & Kalender',
                                    ['admin.orcha.hari-libur', 'admin.orcha.musim-harga'],
                                ],

                                // Vendor tetap pintunya sendiri, dan tidak ikut
                                // Harga & Kalender: nomor yang disimpan di sini
                                // muncul di tiap baris harga DAN di rincian biaya
                                // RAB, jadi ia dibuka dari dua arah yang berbeda.
                                ['admin.orcha.vendor', 'bi-shop', 'Vendor'],

                                /*
                                 | SATU menu untuk dua layar: Promo Rombongan dan
                                 | Kode Rujukan.
                                 |
                                 | Sudah tercatat sebelum dikelompokkan: keduanya
                                 | menurunkan harga, dan yang membuka salah
                                 | satunya hampir selalu sedang menimbang
                                 | keduanya. Bedanya promo berlaku dalam satu
                                 | pendaftaran, rujukan lintas pendaftaran.
                                 */
                                [
                                    'admin.orcha.promo', 'bi-gift', 'Potongan Harga',
                                    ['admin.orcha.rujukan'],
                                ],

                                // Pelanggan berdiri sendiri: ia data ORANG, dan
                                // dibuka dari pembatalan, pendaftaran, dan rujukan
                                // sama seringnya. Menumpangkannya pada salah satu
                                // dari ketiganya menyembunyikannya dari dua lainnya.
                                ['admin.orcha.pelanggan', 'bi-people', 'Pelanggan'],

                                /*
                                 | SATU menu untuk tiga layar: Daftar Unit, Vendor
                                 | Sewa, Bagian Pemeriksaan.
                                 |
                                 | Ketiganya mengurus unit yang sama dari tiga
                                 | sisi: harga yang kita JUAL, harga yang kita
                                 | BAYAR untuk unit itu, dan apa yang diperiksa
                                 | saat ia diserahkan dan kembali.
                                 |
                                 | Vendor (katering, tiket, asuransi) SENGAJA
                                 | tidak ikut: orangnya berbeda dan tabelnya
                                 | berbeda di Orcha — peringatan yang sudah
                                 | tertulis sejak Vendor Sewa lahir.
                                 */
                                [
                                    'admin.orcha.armada', 'bi-bus-front', 'Armada',
                                    ['admin.orcha.vendor-sewa', 'admin.orcha.bagian'],
                                ],
                            ],

                            // Yang mengisi halaman publik orchajourney.com.
                            'Isi Situs' => [
                                ['admin.orcha.destinasi', 'bi-geo-alt', 'Destinasi Populer'],
                                // Bertetangga dengan Destinasi karena keduanya mengisi
                                // beranda — tetapi maksudnya berbeda: destinasi menjual
                                // TEMPAT, galeri menunjukkan ORANG yang sudah berangkat.
                                ['admin.orcha.galeri', 'bi-images', 'Galeri Perjalanan'],
                                ['admin.orcha.testimoni', 'bi-chat-quote', 'Testimoni'],
                                ['admin.orcha.partner', 'bi-people', 'Partner'],
                                // Blog Orcha, bukan blog Phoenix di /admin/blog.
                                // Keduanya tidak pernah tampil bersamaan: menu ini
                                // hanya ada di dalam mode Orcha.
                                ['admin.orcha.blog', 'bi-journal-text', 'Blog'],
                            ],
                        ];

                        /*
                         | Keuangan Trip hanya untuk yang izinnya memang ada.
                         |
                         | Disisipkan, bukan ditulis di dalam daftar di atas:
                         | isinya untung perusahaan per trip, dan menu yang
                         | terlihat oleh semua pemegang akses Orcha akan
                         | ditekan oleh semua pemegang akses Orcha. Penjagaan
                         | sebenarnya tetap di routes/web.php — yang ini
                         | supaya tidak ada yang menekan pintu terkunci.
                         |
                         | Dulu ia menu TERSENDIRI yang disisipkan di bawah
                         | Tunggakan Rekap. Sesudah Layanan & Armada dilebur
                         | jadi delapan pintu, Tunggakan bukan lagi menu puncak
                         | dan patokan lama itu hilang. Sekarang ia menjadi rute
                         | SAUDARA dari Laporan Untung — tempat tabnya memang
                         | berada — supaya membuka Keuangan Trip tetap
                         | menyalakan menunya, bukan memadamkan bilah ini.
                         |
                         | Tab Keuangan Trip di partials/tab-untung disaring
                         | dengan izin yang SAMA. Kalau yang satu diubah dan
                         | yang lain tidak, gejalanya: tab terlihat lalu
                         | halamannya menolak, atau menunya padam saat tabnya
                         | dibuka.
                         */
                        if (auth()->user()?->hasPermission('view_orcha_keuangan_trip')) {
                            $armada = $menuOrcha['Layanan & Armada'];
                            // Dicari lewat JUDULNYA, bukan nama rutenya:
                            // OrchaMenuKelompokTest menghitung menu dengan
                            // memindai nama rute di blok ini, jadi menyebut
                            // nama rute Laporan Untung sekali lagi di sini
                            // terbaca olehnya sebagai menu kembar.
                            $induk = array_search('Laporan Untung', array_column($armada, 2), true);

                            if ($induk !== false) {
                                $armada[$induk][3] = [
                                    ...($armada[$induk][3] ?? []),
                                    'admin.orcha.keuangan-trip',
                                ];
                                $menuOrcha['Layanan & Armada'] = $armada;
                            }
                        }
                    @endphp

                    {{-- Bukti yang menunggu dicek ditandai di menunya.

                         Sebelumnya tidak ada tanda apa pun: bukti yang masuk hanya
                         ketahuan kalau admin kebetulan membuka halamannya, dan
                         pelanggan yang sudah mentransfer menunggu tanpa tahu bahwa
                         buktinya belum dibuka siapa pun.

                         Angkanya disimpan sebentar dan gagalnya diam — bilah ini
                         tergambar di TIAP halaman admin, jadi ia tidak boleh
                         menembak Orcha berkali-kali maupun merobohkan halaman
                         ketika Orcha sedang tidak bisa dihubungi. --}}
                    @php
                        /*
                         | Tiga menu bertab, tiga penghitung — dan tak satu pun
                         | aritmatikanya ditulis di sini.
                         |
                         | Angkanya dipakai di DUA tempat: penanda di bilah ini
                         | dan penanda di tiap kartu tab di kepala layarnya. Dua
                         | salinan pasti berbeda suatu hari — yang satu disunting
                         | saat statusnya bertambah, yang satu tertinggal — lalu
                         | menu berkata "5" sementara tabnya berkata "3" dan tidak
                         | ada yang tahu mana yang benar. Jadi keduanya membaca
                         | kelas yang sama (lihat PerhatianBertab).
                         |
                         | Judul tempelnya menyebut tiap tab terpisah: angka
                         | gabungan tanpa rinciannya tidak memberi tahu tab mana
                         | yang harus dibuka.
                         |
                         | Kuncinya rute PERTAMA tiap butir menu, karena itulah
                         | yang dipakai sebagai alamat menunya di bawah.
                         */
                        $penandaBertab = [
                            'admin.orcha.pendaftaran' => \App\Support\OrchaPemesananPerhatian::class,
                            'admin.orcha.pembatalan' => \App\Support\OrchaUangKembaliPerhatian::class,
                            'admin.orcha.pesan' => \App\Support\OrchaCalonPerhatian::class,
                        ];

                        $penanda = [];

                        foreach ($penandaBertab as $ruteMenu => $penghitung) {
                            $penanda[$ruteMenu] = [$penghitung::jumlah(), $penghitung::judul()];
                        }
                    @endphp

                    @foreach ($menuOrcha as $judulGrup => $isiGrup)
                        {{-- Judul pertama tanpa mt-4: di atasnya sudah ada
                             lencana "Orcha Journey", jadi jeda tambahan justru
                             memisahkannya dari bagian yang ia tandai. Sama
                             seperti judul "Menu" di bilah lemon. --}}
                        <li class="{{ $loop->first ? '' : 'mt-4 ' }}sidebar-title">{{ $judulGrup }}</li>

                        @foreach ($isiGrup as $butir)
                            @php
                                [$rute, $ikon, $label] = $butir;

                                // Unsur keempat boleh tidak ada; yang punya
                                // dipakai menu bertab (lihat 'Pemesanan').
                                $rutenya = [$rute, ...($butir[3] ?? [])];
                                $aktif = false;

                                foreach ($rutenya as $satu) {
                                    if (request()->routeIs($satu) || request()->routeIs($satu.'.*')) {
                                        $aktif = true;
                                        break;
                                    }
                                }
                            @endphp

                            <li class="sidebar-item {{ $aktif ? 'active' : '' }}">
                                <a href="{{ route($rute) }}" class="sidebar-link" wire:navigate>
                                    <i class="bi {{ $ikon }}"></i>
                                    <span>{{ $label }}</span>

                                    @if (($penanda[$rute][0] ?? 0) > 0)
                                        <span class="orcha-hitung-menu" title="{{ $penanda[$rute][1] }}">
                                            {{ $penanda[$rute][0] > 99 ? '99+' : $penanda[$rute][0] }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    @endforeach

                    <li class="mt-4 sidebar-title">Aplikasi</li>
                    <li class="sidebar-item">
                        <a href="{{ route('admin.dashboard') }}" class="sidebar-link" wire:navigate>
                            <i class="bi bi-arrow-left-circle"></i>
                            <span>Kembali ke lemon</span>
                        </a>
                    </li>
                @elseif ($modeAsthana)
                    <li class="asthana-lencana-menu">
                        <img src="{{ asset('images/asthana/logo-surel.png') }}" alt="" width="20" height="20"> Asthana
                    </li>

                    @php
                        /*
                         | Menu mode Asthana — dikelompokkan seperti mode Orcha.
                         | Tiap butir hanya tampil bagi pemegang izin layarnya.
                         | [rute, parameter, ikon, label, izin, kunci penanda, jenis aktif]
                         */
                        $grupAsthana = [
                            'Menu' => [
                                ['admin.asthana.dashboard', [], 'bi-grid-fill', 'Dashboard', 'akses_asthana', null, null],
                            ],
                            'Karir' => [
                                ['admin.lowongan.index', [], 'bi-briefcase', 'Lowongan Kerja', 'view_lowongan', 'lowongan_lewat_batas', null],
                                ['admin.pelamar.index', [], 'bi-person-badge', 'Pelamar', 'view_pelamar', 'pelamar_baru', null],
                            ],
                            'Kepegawaian' => [
                                ['admin.karyawan.index', [], 'bi-person-vcard', 'Karyawan', 'view_karyawan', null, null],
                                ['admin.asthana.cuti', [], 'bi-calendar-check', 'Cuti & Izin', 'approve_cuti', 'cuti_menunggu', null],
                            ],
                            'Kotak Masuk' => [
                                ['admin.message.index', [], 'bi-envelope', 'Pesan Masuk', 'view_message', 'pesan_belum_dibaca', null],
                            ],
                            'Situs Asthana' => [
                                ['admin.asthana.portofolio', [], 'bi-grid-1x2', 'Portofolio', 'kelola_situs_asthana', null, 'portofolio'],
                                ['admin.asthana.berita', [], 'bi-newspaper', 'Berita', 'kelola_situs_asthana', null, 'berita'],
                                ['admin.asthana.daftar', ['klien'], 'bi-buildings', 'Klien & Mitra', 'kelola_situs_asthana', null, 'klien'],
                                ['admin.asthana.daftar', ['testimoni'], 'bi-chat-quote', 'Testimoni', 'kelola_situs_asthana', null, 'testimoni'],
                                ['admin.asthana.daftar', ['tim'], 'bi-people', 'Tim Manajemen', 'kelola_situs_asthana', null, 'tim'],
                                ['admin.asthana.daftar', ['karyawan'], 'bi-person-heart', 'Suara Karyawan', 'kelola_situs_asthana', null, 'karyawan'],
                            ],
                        ];
                        $judulPenandaAsthana = [
                            'pelamar_baru' => 'lamaran belum ditinjau',
                            'cuti_menunggu' => 'pengajuan cuti/izin menunggu keputusan',
                            'pesan_belum_dibaca' => 'pesan belum dibaca',
                            'lowongan_lewat_batas' => 'lowongan aktif yang batas lamarannya sudah lewat',
                        ];
                        $jenisAktifAsthana = (string) request()->route('jenis');
                        $menuAsthana = collect($grupAsthana)
                            ->map(fn ($isi) => collect($isi)->filter(fn ($b) => auth()->user()->hasPermission($b[4]))->values())
                            ->filter(fn ($isi) => $isi->isNotEmpty());
                    @endphp

                    @foreach ($menuAsthana as $judulGrup => $isiGrup)
                        <li class="{{ $loop->first ? '' : 'mt-4 ' }}sidebar-title">{{ $judulGrup }}</li>

                        @foreach ($isiGrup as [$rute, $param, $ikon, $label, $izinButir, $kunciPenanda, $jenisButir])
                            @php
                                $butirAktif = $jenisButir
                                    ? request()->routeIs($rute) && ($param === [] || $jenisAktifAsthana === $jenisButir)
                                    : request()->routeIs($rute) || request()->routeIs(\Illuminate\Support\Str::beforeLast($rute, '.').'.*');
                                if ($rute === 'admin.asthana.dashboard') {
                                    $butirAktif = request()->routeIs('admin.asthana.dashboard');
                                }
                                $nilaiPenanda = $kunciPenanda ? (int) ($asthanaPerlu[$kunciPenanda] ?? 0) : 0;
                                $adaPenanda = $nilaiPenanda !== 0;
                            @endphp
                            <li class="sidebar-item {{ $butirAktif ? 'active' : '' }}">
                                <a href="{{ route($rute, $param) }}" class="sidebar-link" wire:navigate>
                                    <i class="bi {{ $ikon }}"></i>
                                    <span>{{ $label }}</span>
                                    @if ($adaPenanda)
                                        <span class="orcha-hitung-menu" title="{{ $nilaiPenanda }} {{ $judulPenandaAsthana[$kunciPenanda] }}">{{ min($nilaiPenanda, 99) }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    @endforeach

                    <li class="mt-4 sidebar-title">Aplikasi</li>
                    <li class="sidebar-item">
                        <a href="{{ route('admin.dashboard') }}" class="sidebar-link" wire:navigate>
                            <i class="bi bi-arrow-left-circle"></i>
                            <span>Kembali ke lemon</span>
                        </a>
                    </li>
                @elseif ($modeSurat)
                    <li class="surat-lencana-menu">
                        <i class="bi bi-folder2-open"></i> Arsip Surat
                    </li>

                    @php
                        /*
                         | Menu mode Arsip Surat — dikelompokkan seperti dua mode
                         | sebelumnya. Tiap butir hanya tampil bagi pemegang izin
                         | layarnya.
                         |
                         | [rute, parameter, ikon, label, izin, kunci penanda]
                         */
                        $grupSurat = [
                            'Menu' => [
                                ['admin.surat.dashboard', [], 'bi-grid-fill', 'Dashboard', 'akses_arsip_surat', null],
                            ],
                            'Buku Agenda' => [
                                ['admin.surat.index', [], 'bi-archive-fill', 'Semua Surat', 'view_surat', 'surat_baru'],
                                ['admin.surat.index', ['tab' => 'masuk'], 'bi-envelope-arrow-down', 'Surat Masuk', 'view_surat', null],
                                ['admin.surat.index', ['tab' => 'keluar'], 'bi-envelope-arrow-up', 'Surat Keluar', 'view_surat', null],
                            ],
                            'Pengaturan' => [
                                ['admin.surat.pemusnahan', [], 'bi-fire', 'Penyusutan Arsip', 'view_surat', null],
                                ['admin.surat.klasifikasi', [], 'bi-tags-fill', 'Klasifikasi Surat', 'kelola_klasifikasi_surat', null],
                            ],
                        ];

                        $judulPenandaSurat = ['surat_baru' => 'surat belum ditindak'];

                        /*
                         | Tab mana yang sedang terbuka, dibaca dari alamat.
                         |
                         | Tiga butir "Buku Agenda" menunjuk rute yang SAMA dan
                         | hanya berbeda tabnya; tanpa membandingkan tabnya,
                         | ketiganya menyala bersamaan dan admin kehilangan
                         | petunjuk sedang berada di mana.
                         */
                        $tabSuratAktif = (string) request()->query('tab', 'semua');

                        $menuSurat = collect($grupSurat)
                            ->map(fn ($isi) => collect($isi)->filter(fn ($b) => auth()->user()->hasPermission($b[4]))->values())
                            ->filter(fn ($isi) => $isi->isNotEmpty());
                    @endphp

                    @foreach ($menuSurat as $judulGrup => $isiGrup)
                        <li class="{{ $loop->first ? '' : 'mt-4 ' }}sidebar-title">{{ $judulGrup }}</li>

                        @foreach ($isiGrup as [$rute, $param, $ikon, $label, $izinButir, $kunciPenanda])
                            @php
                                $tabButir = (string) ($param['tab'] ?? 'semua');
                                $daftarSurat = $rute === 'admin.surat.index';
                                $butirAktif = $daftarSurat
                                    ? request()->routeIs($rute) && $tabSuratAktif === $tabButir
                                    : request()->routeIs($rute);
                                $nilaiPenanda = $kunciPenanda ? (int) ($suratPerlu[$kunciPenanda] ?? 0) : 0;
                                $adaPenanda = $nilaiPenanda !== 0;
                            @endphp
                            <li class="sidebar-item {{ $butirAktif ? 'active' : '' }}">
                                <a href="{{ route($rute, $param) }}" class="sidebar-link" wire:navigate>
                                    <i class="bi {{ $ikon }}"></i>
                                    <span>{{ $label }}</span>
                                    @if ($adaPenanda)
                                        <span class="orcha-hitung-menu" title="{{ $nilaiPenanda }} {{ $judulPenandaSurat[$kunciPenanda] ?? 'hal menunggu' }}">{{ min($nilaiPenanda, 99) }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    @endforeach

                    <li class="mt-4 sidebar-title">Aplikasi</li>
                    <li class="sidebar-item">
                        <a href="{{ route('admin.dashboard') }}" class="sidebar-link" wire:navigate>
                            <i class="bi bi-arrow-left-circle"></i>
                            <span>Kembali ke lemon</span>
                        </a>
                    </li>
                @else
                <li class="sidebar-title">Menu</li>

                @if (auth()->user()->hasPermission('view_dashboard'))
                <li class="sidebar-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <a href="{{ route('admin.dashboard') }}" class='sidebar-link' wire:navigate>
                        <i class="bi bi-grid-fill"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                @endif

                @if (auth()->user()->hasPermission('view_task'))
                <li class="sidebar-item {{ request()->routeIs('admin.task-saya.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.task-saya.index') }}" class="sidebar-link" wire:navigate>
                        <i class="bi bi-clipboard-check"></i>
                        <span>Task Saya</span>
                        @if ($taskMendesak > 0)
                            <span class="sidebar-badge ms-auto"
                                title="{{ $taskMendesak }} task Anda sudah jatuh tempo atau lewat tenggat">
                                {{ $taskMendesak > 99 ? '99+' : $taskMendesak }}
                            </span>
                        @endif
                    </a>
                </li>

                @endif

                @if (auth()->user()->hasAnyPermission(['view_pesananrsc', 'view_pemesanantoko', 'view_ebook']))
                @php
                    // Badge Pesanan Toko = pesanan baru dibayar + pengecekan jasa
                    // yang menunggu. Digabung karena keduanya sama-sama pekerjaan
                    // di menu yang sama; rinciannya dijelaskan lewat title.
                    $pesananTokoBadge = $pesananTokoPaid + $pengecekanBaru;
                    $pesananTokoTitle = trim(
                        ($pesananTokoPaid > 0 ? "{$pesananTokoPaid} pesanan menunggu diproses. " : '').
                        ($pengecekanBaru > 0 ? "{$pengecekanBaru} pengecekan plagiasi menunggu." : '')
                    );
                @endphp
                <li
                    class="sidebar-item has-sub {{ request()->routeIs('admin.pesananrsc.*') || request()->routeIs('admin.pesanantoko.*') || request()->routeIs('admin.ebook.*') ? 'active open' : '' }}">
                    <a href="javascript:void(0)"
                        class="sidebar-link {{ request()->routeIs('admin.pesananrsc.*') || request()->routeIs('admin.pesanantoko.*') || request()->routeIs('admin.ebook.*') ? 'text-primary fw-bold' : '' }}">
                        <i
                            class="bi bi-cart {{ request()->routeIs('admin.pesananrsc.*') || request()->routeIs('admin.pesanantoko.*') || request()->routeIs('admin.ebook.*') ? 'text-primary' : '' }}"></i>
                        <span
                            class="{{ request()->routeIs('admin.pesananrsc.*') || request()->routeIs('admin.pesanantoko.*') || request()->routeIs('admin.ebook.*') ? 'text-primary' : '' }}">
                            Pesanan
                        </span>
                        @php
                            $pesananBadge = $pesananTokoBadge + $rscSegera + $tokoSegera;
                            $pesananTitle = trim($pesananTokoTitle.($rscSegera > 0 ? " {$rscSegera} batch RSC akunnya segera berakhir." : '').(0 < $tokoSegera ? " {$tokoSegera} akun toko segera habis & belum diingatkan." : ''));
                        @endphp
                        @if ($pesananBadge > 0)
                        <span class="sidebar-badge ms-auto" title="{{ $pesananTitle }}">
                            {{ $pesananBadge > 99 ? '99+' : $pesananBadge }}
                        </span>
                        @endif
                    </a>
                    <ul class="submenu">
                        @if (auth()->user()->hasPermission('view_pesananrsc'))
                        <li class="submenu-item {{ request()->routeIs('admin.pesananrsc.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ $rscSegera > 0 ? route('admin.pesananrsc.index', ['masa' => 'segera']) : route('admin.pesananrsc.index') }}"
                                class="submenu-link @if ($rscSegera > 0) has-badge @endif">
                                <span>Pesanan RSC</span>
                                @if ($rscSegera > 0)
                                <span class="sidebar-badge ms-auto" title="{{ $rscSegera }} batch RSC akunnya berakhir dalam 7 hari">
                                    {{ $rscSegera > 99 ? '99+' : $rscSegera }}
                                </span>
                                @endif
                            </a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_pemesanantoko'))
                        <li class="submenu-item {{ request()->routeIs('admin.pesanantoko.*') ? 'active' : '' }}">
                            {{-- Hanya pengingat perpanjangan: tautan langsung ke tab Segera Habis. --}}
                            <a wire:navigate class="submenu-link @if ($pesananTokoBadge || $tokoSegera) has-badge @endif"
                                href="{{ ! $pesananTokoBadge && $tokoSegera ? route('admin.pesanantoko.index', ['activeTab' => 'segera']) : route('admin.pesanantoko.index') }}">
                                <span>Pesanan Toko</span>
                                {{-- Dua lencana DIKELOMPOKKAN: di layar sempit keduanya turun
                                     baris bersama, bukan lencana kedua didorong keluar tepi
                                     kanan lalu terpotong. --}}
                                <span class="sidebar-badge-grup">
                                @if ($pesananTokoBadge > 0)
                                <span class="sidebar-badge" title="{{ $pesananTokoTitle }}">
                                    {{ $pesananTokoBadge > 99 ? '99+' : $pesananTokoBadge }}
                                </span>
                                @endif
                                @if ($tokoSegera)
                                <span class="sidebar-badge sidebar-badge-segera" title="{{ $tokoSegera }} akun segera habis dan belum diingatkan">
                                    <i class="bi bi-alarm"></i>{{ 99 < $tokoSegera ? '99+' : $tokoSegera }}
                                </span>
                                @endif
                                </span>
                            </a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_ebook'))
                        <li class="submenu-item {{ request()->routeIs('admin.ebook.*') ? 'active' : '' }}">
                            <a wire:navigate class="submenu-link" href="{{ route('admin.ebook.index') }}">Ebook
                                Bonus</a>
                        </li>
                        @endif
                    </ul>
                </li>
                @endif

                @if (auth()->user()->hasAnyPermission(['view_banners', 'view_testimoni', 'view_productreview', 'view_customer_message']))
                <li class="sidebar-item has-sub {{ request()->routeIs('admin.Banners.*') || request()->routeIs('admin.testimoni.*') || request()->routeIs('admin.reviews.*') || request()->routeIs('admin.customer-message.*')  ? 'active open' : '' }}">
                    <a href="javascript:void(0)"
                        class="sidebar-link {{ request()->routeIs('admin.Banners.*') || request()->routeIs('admin.testimoni.*') || request()->routeIs('admin.reviews.*') || request()->routeIs('admin.customer-message.*')  ? 'text-primary fw-bold' : '' }}">
                        <i class="bi bi-shop {{ request()->routeIs('admin.Banners.*') || request()->routeIs('admin.testimoni.*') || request()->routeIs('admin.reviews.*') || request()->routeIs('admin.customer-message.*')  ? 'text-primary' : '' }}"></i>
                        <span class="{{ request()->routeIs('admin.Banners.*') || request()->routeIs('admin.testimoni.*') || request()->routeIs('admin.reviews.*') || request()->routeIs('admin.customer-message.*') ? 'text-primary' : '' }}">
                            E-Commerce
                        </span>
                        @php
                            // Badge induk = gabungan semua yang butuh ditinjau di dalamnya.
                            $ecommerceBaru = $testimoniBaru + $ulasanBaru + $helpdeskBaru;
                            $ecommerceTitle = collect([
                                $testimoniBaru > 0 ? $testimoniBaru.' testimoni belum ditinjau' : null,
                                $ulasanBaru > 0 ? $ulasanBaru.' ulasan menunggu moderasi' : null,
                                $helpdeskBaru > 0 ? $helpdeskBaru.' pesan helpdesk belum dibaca' : null,
                            ])->filter()->implode(' • ');
                        @endphp
                        @if ($ecommerceBaru > 0)
                        <span class="sidebar-badge ms-auto" title="{{ $ecommerceTitle }}">
                            {{ $ecommerceBaru > 99 ? '99+' : $ecommerceBaru }}
                        </span>
                        @endif
                    </a>
                    <ul class="submenu">
                        @if (auth()->user()->hasPermission('view_banners'))
                        <li class="submenu-item {{ request()->routeIs('admin.Banners.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.Banners.index') }}" class="submenu-link">Data
                                Banner</a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_testimoni'))
                        <li class="submenu-item {{ request()->routeIs('admin.testimoni.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.testimoni.index') }}"
                                class="submenu-link @if ($testimoniBaru > 0) has-badge @endif">
                                <span>Data Testimoni</span>
                                @if ($testimoniBaru > 0)
                                <span class="sidebar-badge ms-auto"
                                    title="{{ $testimoniBaru }} testimoni pelanggan belum ditinjau">
                                    {{ $testimoniBaru > 99 ? '99+' : $testimoniBaru }}
                                </span>
                                @endif
                            </a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_productreview'))
                        <li class="submenu-item {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.reviews.index') }}"
                                class="submenu-link @if ($ulasanBaru > 0) has-badge @endif">
                                <span>Moderasi Ulasan Produk</span>
                                @if ($ulasanBaru > 0)
                                <span class="sidebar-badge ms-auto"
                                    title="{{ $ulasanBaru }} ulasan menunggu moderasi">
                                    {{ $ulasanBaru > 99 ? '99+' : $ulasanBaru }}
                                </span>
                                @endif
                            </a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_customer_message'))
                        <li class="submenu-item {{ request()->routeIs('admin.customer-message.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.customer-message.index') }}"
                                class="submenu-link @if ($helpdeskBaru > 0) has-badge @endif">
                                <span>Pesan Pelanggan (Helpdesk)</span>
                                @if ($helpdeskBaru > 0)
                                <span class="sidebar-badge ms-auto"
                                    title="{{ $helpdeskBaru }} pesan belum dibaca">
                                    {{ $helpdeskBaru > 99 ? '99+' : $helpdeskBaru }}
                                </span>
                                @endif
                            </a>
                        </li>
                        @endif
                    </ul>
                </li>
                @endif

                @if (auth()->user()->hasPermission('view_blog'))
                <li class="sidebar-item has-sub {{ request()->routeIs('admin.blog.*') ? 'active open' : '' }}">
                    <a href="javascript:void(0)"
                        class="sidebar-link {{ request()->routeIs('admin.blog.*') ? 'text-primary fw-bold' : '' }}">
                        <i class="bi bi-journal-richtext {{ request()->routeIs('admin.blog.*') ? 'text-primary' : '' }}"></i>
                        <span class="{{ request()->routeIs('admin.blog.*') ? 'text-primary' : '' }}">
                            Blog
                        </span>
                    </a>
                    <ul class="submenu">
                        <li class="submenu-item {{ request()->routeIs('admin.blog.index') || request()->routeIs('admin.blog.create') || request()->routeIs('admin.blog.edit') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.blog.index') }}" class="submenu-link">Semua Artikel</a>
                        </li>
                        <li class="submenu-item {{ request()->routeIs('admin.blog.categories') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.blog.categories') }}" class="submenu-link">Kategori</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if (auth()->user()->hasPermission('view_promo'))
                <li class="sidebar-item has-sub {{ request()->routeIs('admin.promo.*') ? 'active open' : '' }}">
                    <a href="javascript:void(0)"
                        class="sidebar-link {{ request()->routeIs('admin.promo.*') ? 'text-primary fw-bold' : '' }}">
                        <i class="bi bi-tag {{ request()->routeIs('admin.promo.*') ? 'text-primary' : '' }}"></i>
                        <span class="{{ request()->routeIs('admin.promo.*') ? 'text-primary' : '' }}">
                            Promo
                        </span>
                    </a>
                    <ul class="submenu">
                        <li class="submenu-item {{ request()->routeIs('admin.promo.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.promo.index') }}" class="submenu-link">Data
                                Daftar Promo</a>
                        </li>
                    </ul>
                </li>
                @endif

                @if (auth()->user()->hasAnyPermission(['view_dataakun', 'view_product', 'view_bundlings', 'view_jeda_layanan']))
                <li
                    class="sidebar-item has-sub {{ request()->routeIs('admin.DataAkun.*') || request()->routeIs('admin.product.*') || request()->routeIs('admin.Bundlings.*') || request()->routeIs('admin.jeda-layanan.*') ? 'active open' : '' }}">
                    <a href="javascript:void(0)"
                        class="sidebar-link {{ request()->routeIs('admin.DataAkun.*') || request()->routeIs('admin.product.*') || request()->routeIs('admin.Bundlings.*') || request()->routeIs('admin.jeda-layanan.*') ? 'text-primary fw-bold' : '' }}">
                        <i
                            class="bi bi-box {{ request()->routeIs('admin.DataAkun.*') || request()->routeIs('admin.product.*') || request()->routeIs('admin.Bundlings.*') || request()->routeIs('admin.jeda-layanan.*') ? 'text-primary' : '' }}"></i>
                        <span
                            class="{{ request()->routeIs('admin.DataAkun.*') || request()->routeIs('admin.product.*') || request()->routeIs('admin.Bundlings.*') || request()->routeIs('admin.jeda-layanan.*') ? 'text-primary' : '' }}">
                            Produk
                        </span>
                    </a>
                    <ul class="submenu">
                        @if (auth()->user()->hasPermission('view_dataakun'))
                        <li class="submenu-item {{ request()->routeIs('admin.DataAkun.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.DataAkun.index') }}" class="submenu-link">Data Akun</a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_product'))
                        <li class="submenu-item {{ request()->routeIs('admin.product.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.product.index') }}" class="submenu-link">Product</a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_bundlings'))
                        <li class="submenu-item {{ request()->routeIs('admin.Bundlings.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.Bundlings.index') }}" class="submenu-link">Product Bundling</a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_jeda_layanan'))
                        <li class="submenu-item {{ request()->routeIs('admin.jeda-layanan.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.jeda-layanan.index') }}" class="submenu-link">Jeda Layanan</a>
                        </li>
                        @endif
                    </ul>
                </li>
                @endif

                @if (auth()->user()->hasPermission('view_customer'))
                <li class="sidebar-item has-sub {{ request()->routeIs('admin.customer.*') ? 'active' : '' }}">
                    <a href="#"
                        class="sidebar-link {{ request()->routeIs('admin.customer.*') ? 'text-primary fw-bold' : '' }}">
                        <i class="bi bi-people {{ request()->routeIs('admin.customer.*') ? 'text-primary' : '' }}"></i>
                        <span class="{{ request()->routeIs('admin.customer.*') ? 'text-primary' : '' }}">
                            Pelanggan
                        </span>
                    </a>
                    <ul class="submenu">
                        <li class="submenu-item {{ request()->routeIs('admin.customer.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.customer.index') }}" class="submenu-link">Data
                                Pelanggan</a>
                        </li>
                    </ul>
                </li>
                @endif

                <!-- section menu data dan laporan -->
                @if (auth()->user()->hasAnyPermission(['view_cashflow', 'view_spending', 'view_modal', 'view_pemasukan', 'view_harga_modal', 'view_loan', 'view_gajikaryawan']))
                <li class="mt-4 sidebar-title">Data &amp; Laporan</li>
                <li
                    class="sidebar-item has-sub
                    {{ request()->routeIs('admin.spending.*') || request()->routeIs('admin.cashflow.*') || request()->routeIs('admin.loan.*') || request()->routeIs('admin.gajikaryawan.*') || request()->routeIs('admin.penyelesaian-task.*') || request()->routeIs('admin.pengembalian.*') || request()->routeIs('admin.modal.*') || request()->routeIs('admin.pemasukan.*') || request()->routeIs('admin.hargamodal.*') ? 'active open' : '' }}">

                    <a href="#"
                        class="sidebar-link {{ request()->routeIs('admin.spending.*') || request()->routeIs('admin.loan.*') || request()->routeIs('admin.gajikaryawan.*') || request()->routeIs('admin.penyelesaian-task.*') || request()->routeIs('admin.cashflow.*') || request()->routeIs('admin.pengembalian.*') || request()->routeIs('admin.modal.*') || request()->routeIs('admin.pemasukan.*') || request()->routeIs('admin.hargamodal.*') ? 'text-primary fw-bold' : '' }}">
                        <i
                            class="bi bi-cash-coin {{ request()->routeIs('admin.spending.*') || request()->routeIs('admin.loan.*') || request()->routeIs('admin.cashflow.*') || request()->routeIs('admin.gajikaryawan.*') || request()->routeIs('admin.penyelesaian-task.*') || request()->routeIs('admin.pengembalian.*') || request()->routeIs('admin.modal.*') || request()->routeIs('admin.pemasukan.*') || request()->routeIs('admin.hargamodal.*') ? 'text-primary' : '' }}"></i>
                        <span
                            class="{{ request()->routeIs('admin.spending.*') || request()->routeIs('admin.cashflow.*') || request()->routeIs('admin.loan.*') || request()->routeIs('admin.gajikaryawan.*') || request()->routeIs('admin.penyelesaian-task.*') || request()->routeIs('admin.pengembalian.*') || request()->routeIs('admin.modal.*') || request()->routeIs('admin.pemasukan.*') || request()->routeIs('admin.hargamodal.*') ? 'text-primary' : '' }}">
                            Keuangan
                        </span>
                    </a>

                    <ul class="submenu">
                        @if (auth()->user()->hasPermission('view_cashflow'))
                        <li class="submenu-item {{ request()->routeIs('admin.cashflow.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.cashflow.index') }}" class="submenu-link">
                                Cashflow
                            </a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_spending'))
                        <li class="submenu-item {{ request()->routeIs('admin.spending.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.spending.index') }}" class="submenu-link">
                                Pengeluaran
                            </a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_modal'))
                        <li class="submenu-item {{ request()->routeIs('admin.modal.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.modal.index') }}" class="submenu-link">
                                Modal
                            </a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_pemasukan'))
                        <li class="submenu-item {{ request()->routeIs('admin.pemasukan.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.pemasukan.index') }}" class="submenu-link">
                                Pemasukan Lainnya
                            </a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_harga_modal'))
                        <li class="submenu-item {{ request()->routeIs('admin.hargamodal.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.hargamodal.index') }}" class="submenu-link">
                                Harga Modal Akun
                            </a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_loan'))
                        <li
                            class="submenu-item {{ request()->routeIs('admin.loan.*') || request()->routeIs('admin.pengembalian.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.loan.index') }}" class="submenu-link">
                                Peminjaman
                            </a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_gajikaryawan'))
                        <li class="submenu-item {{ request()->routeIs('admin.gajikaryawan.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.gajikaryawan.index') }}" class="submenu-link">
                                Gaji Karyawan
                            </a>
                        </li>
                        @if (auth()->user()->hasPermission('manage_task'))
                        <li class="submenu-item {{ request()->routeIs('admin.penyelesaian-task.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.penyelesaian-task.index') }}" class="submenu-link">
                                Penyelesaian Task
                            </a>
                        </li>
                        @endif
                        @endif
                    </ul>
                </li>
                @endif

                <li class="sidebar-item  has-sub {{ request()->routeIs('admin.account.*') ? 'active' : '' }}">
                    <a href="#"
                        class='sidebar-link {{ request()->routeIs('admin.account.*') ? 'text-primary fw-bold' : '' }}'>
                        <i class="bi bi-person {{ request()->routeIs('admin.account.*') ? 'text-primary' : '' }}"></i>
                        <span class="{{ request()->routeIs('admin.account.*') ? 'text-primary' : '' }}">Akun</span>
                    </a>

                    <ul class="submenu {{ request()->routeIs('admin.account.*') ? 'active' : '' }}">
                        {{-- Profil bisa diakses semua pengguna yang login --}}
                        <li class="submenu-item {{ request()->routeIs('admin.account.profile') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.account.profile') }}"
                                class="submenu-link">Pengaturan Profil</a>
                        </li>
                        @if (auth()->user()->hasPermission('view_roles'))
                        <li class="submenu-item  {{ request()->routeIs('admin.account.role') || request()->routeIs('admin.account.role.*') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.account.role') }}"
                                class="submenu-link">Pengaturan Role</a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_permission'))
                        <li class="submenu-item {{ request()->routeIs('admin.account.permission') || request()->routeIs('admin.account.permission.*')? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.account.permission') }}"
                                class="submenu-link">Permission Akun</a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('view_activity_log'))
                        <li class="submenu-item {{ request()->routeIs('admin.account.activity-log') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.account.activity-log') }}"
                                class="submenu-link">Log Aktivitas</a>
                        </li>
                        @endif
                    </ul>
                </li>

                <!-- section karir & karyawan-->
                {{-- Judul bagian dipisah dari Presensi: kalender boleh dilihat semua
                     peran, jadi judulnya tidak boleh ikut hilang saat seseorang
                     tidak punya izin presensi. --}}
                @if (auth()->user()->hasAnyPermission(['view_presensi', 'view_kegiatan']))
                <li class="mt-4 sidebar-title">Kepegawaian</li>
                @endif

                @if (auth()->user()->hasPermission('view_kegiatan'))
                {{-- Menu tanpa submenu menandai keadaan aktifnya lewat `active` di
                     <li> saja — temanya yang mengecat pil hijau berteks putih,
                     sama seperti Dashboard & Task Saya. `text-primary` hanya untuk
                     induk submenu, yang tidak pernah mendapat pil itu; memakai
                     keduanya membuat teks ungu tertimpa di atas pil hijau. --}}
                <li class="sidebar-item {{ request()->routeIs('admin.kegiatan.*') ? 'active' : '' }}">
                    <a wire:navigate href="{{ route('admin.kegiatan.index') }}" class="sidebar-link">
                        <i class="bi bi-calendar3"></i>
                        <span>Kalender Kegiatan</span>
                    </a>
                </li>
                @endif

                @if (auth()->user()->hasPermission('view_presensi'))
                <li class="sidebar-item has-sub {{ request()->routeIs('admin.presensi.*') ? 'active open' : '' }}">
                    <a href="#"
                        class="sidebar-link {{ request()->routeIs('admin.presensi.*') ? 'text-primary fw-bold' : '' }}">
                        <i class="bi bi-fingerprint {{ request()->routeIs('admin.presensi.*') ? 'text-primary' : '' }}"></i>
                        <span class="{{ request()->routeIs('admin.presensi.*') ? 'text-primary' : '' }}">Presensi</span>
                    </a>
                    <ul class="submenu">
                        <li class="submenu-item {{ request()->routeIs('admin.presensi.index') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.presensi.index') }}" class="submenu-link">Presensi Saya</a>
                        </li>
                        @if (auth()->user()->hasPermission('view_all_presensi'))
                        <li class="submenu-item {{ request()->routeIs('admin.presensi.rekap') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.presensi.rekap') }}" class="submenu-link">Rekap Presensi</a>
                        </li>
                        @endif
                        @if (auth()->user()->hasPermission('manage_presensi_setting'))
                        <li class="submenu-item {{ request()->routeIs('admin.presensi.pengaturan') ? 'active' : '' }}">
                            <a wire:navigate href="{{ route('admin.presensi.pengaturan') }}" class="submenu-link">Pengaturan</a>
                        </li>
                        @endif
                    </ul>
                </li>
                @endif

                {{-- Cuti & Izin Saya.
                     TANPA @if izin: setiap orang yang bekerja di sini berhak
                     mengajukan cuti untuk dirinya sendiri, dan menggerbanginya
                     dengan izin berarti tiap karyawan baru harus diberi izin
                     dulu sebelum bisa minta cuti. Datanya tetap aman karena
                     komponennya menyaring ke Auth::id(). --}}
                {{-- Keadaan aktif cukup lewat `active` di <li>, sama seperti
                     Kalender Kegiatan, Dashboard, & Task Saya — temanya yang
                     mengecat pil hijau berteks putih. `text-primary` yang
                     sempat dipakai di sini disalin dari induk submenu (Presensi),
                     yang memang tidak pernah mendapat pil itu; hasilnya teks
                     ungu gelap di atas latar hijau, nyaris tidak terbaca. --}}
                <li class="sidebar-item {{ request()->routeIs('admin.cuti.*') ? 'active' : '' }}">
                    <a wire:navigate href="{{ route('admin.cuti.saya') }}" class="sidebar-link">
                        <i class="bi bi-calendar-check"></i>
                        <span>Cuti &amp; Izin Saya</span>
                    </a>
                </li>

                {{-- Pindah ke Orcha Journey. Hanya tampil bagi yang punya
                     permission — tapi penjaga sebenarnya ada di middleware
                     'permission:akses_orcha' pada rutenya. --}}
                @php
                    // Dirakit di sini: dua @if (auth()->user()->…) berurutan
                    // membuat penanda morph Livewire timpang.
                    $bolehOrcha = auth()->user()->hasPermission('akses_orcha');
                    $bolehAsthana = auth()->user()->hasPermission('akses_asthana');
                    $bolehSurat = auth()->user()->hasPermission('akses_arsip_surat');
                    $adaAplikasiLain = $bolehOrcha || $bolehAsthana || $bolehSurat;
                    $jumlahAsthana = array_sum($asthanaPerlu);
                    $adaPerluAsthana = $jumlahAsthana !== 0;
                    $jumlahSurat = array_sum($suratPerlu);
                    $adaPerluSurat = $jumlahSurat !== 0;
                @endphp
                @if ($adaAplikasiLain)
                <li class="mt-4 sidebar-title">Aplikasi Lain</li>
                @endif
                @if ($bolehAsthana)
                <li class="sidebar-item orcha-ganti asthana-ganti">
                    <a href="{{ route('admin.asthana.dashboard') }}" class="sidebar-link" wire:navigate>
                        <i class="bi bi-buildings"></i>
                        <span>Ganti ke Asthana</span>
                        @if ($adaPerluAsthana)
                            <span class="sidebar-badge" title="{{ $jumlahAsthana }} hal menunggu ditindak di Asthana">{{ $jumlahAsthana }}</span>
                        @endif
                    </a>
                </li>
                @endif
                @if ($bolehOrcha)
                <li class="sidebar-item orcha-ganti">
                    <a href="{{ route('admin.orcha.dashboard') }}" class="sidebar-link" wire:navigate>
                        <i class="bi bi-water"></i>
                        <span>Ganti ke Orcha</span>
                        @if ($orchaPerlu > 0)
                            <span class="sidebar-badge" title="{{ $orchaPerlu }} hal menunggu ditindak di Orcha">
                                {{ $orchaPerlu }}
                            </span>
                        @endif
                    </a>
                </li>
                @endif
                @if ($bolehSurat)
                <li class="sidebar-item orcha-ganti surat-ganti">
                    <a href="{{ route('admin.surat.dashboard') }}" class="sidebar-link" wire:navigate>
                        <i class="bi bi-folder2-open"></i>
                        <span>Ganti ke Arsip Surat</span>
                        @if ($adaPerluSurat)
                            <span class="sidebar-badge" title="{{ $jumlahSurat }} hal menunggu ditindak di Arsip Surat">{{ $jumlahSurat }}</span>
                        @endif
                    </a>
                </li>
                @endif

                @endif

                <li class="sidebar-item">
                    <button wire:click="logout" class="sidebar-link btn btn-link w-100 text-start">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Logout</span>
                    </button>
                </li>
            </ul>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const sidebar = document.getElementById("sidebar");
        const toggler = document.querySelector(".sidebar-hide");

        toggler.addEventListener("click", (e) => {
            e.preventDefault();
            sidebar.classList.toggle("active");
        });
    });
</script>