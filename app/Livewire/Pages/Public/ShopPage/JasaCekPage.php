<?php

namespace App\Livewire\Pages\Public\ShopPage;

use App\Models\Order;
use App\Models\OrderUpload;
use App\Support\LanguageDetector;
use App\Support\SetelanFilterTurnitin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Halaman hub JASA (link permanen ber-token) — satu link untuk: unggah dokumen,
 * lihat progress pengecekan, dan unduh hasil. Tanpa login (audiens orang tua),
 * akses cukup lewat share_token pesanan yang acak & tak bisa ditebak.
 */
class JasaCekPage extends Component
{
    use WithFileUploads;

    public Order $order;

    /** Dokumen yang akan diunggah customer. */
    public $dokumen;

    /**
     * Nama berkas yang SEBENARNYA dipilih customer.
     *
     * Firewall hosting menolak unggahan yang nama berkasnya memuat apostrof
     * atau tanda kutip — dikira percobaan SQL injection — dengan HTTP 403,
     * sebelum permintaannya sempat menyentuh Laravel. Terbukti 22 Agu 2026:
     * "ILMU al-jarh wa Ta'dil.docx" ditolak 403, sedangkan nama yang sama
     * tanpa apostrof diterima.
     *
     * Karena itu peramban mengganti nama berkasnya dengan versi bersih
     * sebelum mengunggah, dan nama aslinya dititipkan di sini supaya yang
     * dilihat customer maupun admin tetap nama yang mereka kenal.
     */
    public string $namaAsliDokumen = '';

    /*
     | Setelan exclude Turnitin.
     |
     | Nilai awalnya DITENTUKAN ADMIN lewat Saringan Turnitin
     | (App\Support\SetelanFilterTurnitin), bukan ditulis keras di sini.
     | Angka-angka di deklarasi ini hanya ada supaya tipenya jelas; yang
     | benar-benar dipakai diisi di mount(). Saringan yang dimatikan admin
     | tidak pernah tampil di halaman ini dan tidak pernah tersimpan —
     | penjaganya ada DUA, di sini dan di saat menyimpan, karena properti
     | Livewire bisa diubah dari peramban.
     */
    public bool $exclude_bibliografi = true;

    public bool $exclude_kutipan = true;

    public bool $exclude_sumber_kecil = false;

    // Ambang "exclude source": angka + satuan (persen / kata), dipilih customer.
    public $ambang_nilai = '';

    public string $ambang_satuan = 'persen';

    // "Exclude Matches": abaikan kecocokan yang kurang dari N kata.
    public bool $exclude_kecocokan_kecil = false;

    public $ambang_kecocokan = '';

    /**
     * Keadaan tiap saringan menurut admin: kode => mati|pilihan|nyala.
     *
     * Dibawa sebagai properti, bukan dibaca ulang dari basis data tiap render:
     * halaman ini ber-polling tiap beberapa detik, dan satu kueri per render
     * dikalikan setiap pelanggan yang membuka halamannya.
     *
     * @var array<string, string>
     */
    public array $saringan = [];

    public string $catatan = '';

    /**
     * Jenis pemeriksaan untuk dokumen yang sedang diunggah ('ai' | 'plagiasi' |
     * 'parafrase'). Satu pesanan bisa memuat beberapa jenis (mis. cek AI +
     * add-on plagiasi), masing-masing dokumen & kuota sendiri. Bila pesanan
     * hanya punya satu jenis, ini terisi otomatis dan pemilihnya disembunyikan.
     */
    public ?string $jenisPilihan = null;

    public function mount(string $token)
    {
        $order = Order::where('share_token', $token)
            ->with(['items.product', 'uploads'])
            ->firstOrFail();

        // Hanya pesanan JASA yang benar-benar sudah dibayar. Pesanan
        // pending/dibatalkan tak boleh membuka halaman ini walau token benar.
        abort_unless($order->butuhUpload(), 404);
        abort_unless(in_array($order->status, ['paid', 'processing', 'completed']), 404);

        $this->order = $order;
        $this->segarkanJenisPilihan();
        $this->terapkanSetelanSaringan();
    }

    /**
     * Setelan saringan dari admin, dipasang sebagai keadaan awal halaman.
     *
     * Dibaca SEKALI per pemuatan halaman, bukan tiap render: halaman ini
     * ber-polling, dan membaca ulang setiap kali berarti centang yang baru
     * saja dilepas pelanggan dipasang kembali oleh setelan admin beberapa
     * detik kemudian — tanpa satu pun tanda bahwa itu yang terjadi.
     */
    private function terapkanSetelanSaringan(): void
    {
        $this->saringan = SetelanFilterTurnitin::filter();

        $this->exclude_bibliografi = $this->saringanNyala('bibliografi');
        $this->exclude_kutipan = $this->saringanNyala('kutipan');
        $this->exclude_sumber_kecil = $this->saringanNyala('sumber_kecil');
        $this->exclude_kecocokan_kecil = $this->saringanNyala('kecocokan_kecil');

        // Angka ambang ikut setelan admin, supaya saringan yang menyala sejak
        // awal tidak menjatuhkan validasi dengan isian kosong.
        $ambang = SetelanFilterTurnitin::semua()['ambang'];

        if ($this->exclude_sumber_kecil) {
            $this->ambang_nilai = (int) $ambang['sumber_nilai'];
            $this->ambang_satuan = (string) $ambang['sumber_satuan'];
        }

        if ($this->exclude_kecocokan_kecil) {
            $this->ambang_kecocokan = (int) $ambang['kecocokan_nilai'];
        }
    }

    /** Saringan ini boleh dipakai pelanggan? */
    public function saringanBoleh(string $kode): bool
    {
        return ($this->saringan[$kode] ?? SetelanFilterTurnitin::MATI) !== SetelanFilterTurnitin::MATI;
    }

    /**
     * Saringan ini benar-benar dipakai untuk dokumen yang sedang disimpan?
     *
     * TIGA syarat sekaligus, dan ketiganya pernah jadi sebab data salah:
     *   - jenisnya memang pengecekan kemiripan (cek AI menilai teks utuh);
     *   - admin mengizinkan saringannya;
     *   - pelanggan mencentangnya.
     *
     * Dirangkum di satu metode karena ketiganya harus dipakai di SETIAP
     * tempat yang menyentuh saringan — validasi dan penyimpanan. Dua tempat
     * yang menghitung syarat yang sama sendiri-sendiri adalah dua jawaban
     * yang suatu saat berbeda, dan yang terlihat cuma hasil Turnitin yang
     * ambangnya bukan seperti yang dipesan.
     */
    private function pakaiSaringan(string $kode, bool $dicentang): bool
    {
        return $this->perluExclude() && $this->saringanBoleh($kode) && $dicentang;
    }

    private function saringanNyala(string $kode): bool
    {
        return ($this->saringan[$kode] ?? SetelanFilterTurnitin::MATI) === SetelanFilterTurnitin::NYALA;
    }

    /** Masih ada saringan yang boleh dipakai? Penentu tampilnya panel. */
    private function adaSaringan(): bool
    {
        foreach (array_keys(SetelanFilterTurnitin::FILTER) as $kode) {
            if ($this->saringanBoleh($kode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Setel jenis terpilih ke satu-satunya jenis yang tersisa (auto), atau
     * kosongkan bila masih banyak pilihan / pilihan lama sudah habis kuotanya.
     */
    private function segarkanJenisPilihan(): void
    {
        $tersisa = $this->order->jenisTersisa();

        if (count($tersisa) === 1) {
            $this->jenisPilihan = $tersisa[0];
        } elseif (! in_array($this->jenisPilihan, $tersisa, true)) {
            $this->jenisPilihan = null;
        }
    }

    /** Muat ulang status (dipanggil polling agar progress "hidup"). */
    public function refreshStatus(): void
    {
        $this->order->load('uploads');
    }

    /**
     * Saat "Exclude Source" dicentang, langsung isi pilihan yang disarankan.
     * Orang awam jadi tak perlu memutuskan apa pun — tinggal biarkan.
     */
    public function updatedExcludeSumberKecil($value): void
    {
        // Saringan yang dimatikan admin tidak bisa dinyalakan dari sini, walau
        // kotaknya dipaksa muncul lewat peramban.
        if ($value && ! $this->saringanBoleh('sumber_kecil')) {
            $this->exclude_sumber_kecil = false;

            return;
        }

        if ($value && $this->ambang_nilai === '') {
            $ambang = SetelanFilterTurnitin::semua()['ambang'];
            $this->ambang_nilai = (int) $ambang['sumber_nilai'];
            $this->ambang_satuan = (string) $ambang['sumber_satuan'];
        }
    }

    /** Sama seperti Exclude Source: langsung isi angka yang disarankan. */
    public function updatedExcludeKecocokanKecil($value): void
    {
        if ($value && ! $this->saringanBoleh('kecocokan_kecil')) {
            $this->exclude_kecocokan_kecil = false;

            return;
        }

        if ($value && $this->ambang_kecocokan === '') {
            $this->ambang_kecocokan = (int) SetelanFilterTurnitin::semua()['ambang']['kecocokan_nilai'];
        }
    }

    /**
     * Validasi SEKETIKA saat file dipilih. Tanpa ini, file bertipe apa pun
     * terlanjur terunggah ke temp dan tampak "diterima" (nama file muncul),
     * padahal baru ditolak saat tombol Kirim ditekan.
     */
    public function updatedDokumen()
    {
        try {
            $this->validateOnly('dokumen', [
                'dokumen' => ['required', 'file', 'mimes:pdf,docx', 'max:20480'],
            ], [
                'dokumen.mimes' => 'Format file harus PDF atau DOCX.',
                'dokumen.max' => 'Ukuran file maksimal 20 MB.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Buang file yang tak sah + bersihkan nama file di tampilan.
            $this->reset('dokumen');
            $this->dispatch('cek-file-ditolak');

            throw $e; // biarkan Livewire menampilkan pesan errornya
        }

        /*
         * Cek bahasa juga SEKETIKA di sini, bukan hanya saat tombol Kirim.
         * Kalau ditunda, file terlanjur tampak diterima (nama file muncul,
         * tanpa peringatan) sehingga customer mengira dokumennya sah.
         */
        if ($this->perluInggris() && $this->dokumen) {
            $bahasa = LanguageDetector::adalahInggris(
                $this->dokumen->getRealPath(),
                $this->dokumen->getClientOriginalExtension()
            );

            if ($bahasa === false) {
                $this->reset('dokumen');
                $this->dispatch('cek-file-ditolak');
                $this->addError('dokumen', self::PESAN_WAJIB_INGGRIS);
            }
        }
    }

    /**
     * Saat customer mengganti jenis pemeriksaan sementara file sudah dipilih,
     * periksa ulang bahasanya — mis. dari 'plagiasi' (bebas) ke 'ai' (wajib
     * Inggris) harus langsung menolak dokumen non-Inggris.
     */
    public function updatedJenisPilihan(): void
    {
        $this->resetErrorBag('dokumen');

        if ($this->dokumen && $this->perluInggris()) {
            $bahasa = LanguageDetector::adalahInggris(
                $this->dokumen->getRealPath(),
                $this->dokumen->getClientOriginalExtension()
            );

            if ($bahasa === false) {
                $this->reset('dokumen');
                $this->dispatch('cek-file-ditolak');
                $this->addError('dokumen', self::PESAN_WAJIB_INGGRIS);
            }
        }
    }

    /** Satu sumber kalimat penolakan, dipakai saat pilih file & saat kirim. */
    private const PESAN_WAJIB_INGGRIS = 'Layanan cek AI hanya untuk dokumen berbahasa Inggris. Dokumen ini terbaca bukan bahasa Inggris — mohon unggah versi bahasa Inggrisnya.';

    public function uploadDokumen()
    {
        // Hitung ulang sisa TEPAT sebelum simpan (cegah dobel-upload lintas tab).
        $this->order->load('uploads');
        $this->segarkanJenisPilihan();

        // Pesanan dengan beberapa jenis: customer WAJIB memilih jenis dulu.
        if (! $this->jenisPilihan) {
            $this->addError('jenisPilihan', 'Pilih dulu dokumen ini untuk pemeriksaan yang mana.');

            return;
        }

        if (! $this->order->bisaUploadJenis($this->jenisPilihan)) {
            $this->dispatch('cek-error', message: 'Kuota untuk jenis pemeriksaan ini sudah habis atau pesanan tidak aktif.');

            return;
        }

        $rules = [
            'dokumen' => ['required', 'file', 'mimes:pdf,docx', 'max:20480'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];

        // Ambang hanya wajib bila "exclude source" dipilih DAN saringannya
        // memang diizinkan admin. Tanpa syarat kedua, saringan yang baru saja
        // dimatikan admin masih bisa menahan unggahan pelanggan dengan pesan
        // "isi dulu angka ambangnya" untuk kotak yang sudah tidak ada di layar.
        if ($this->pakaiSaringan('sumber_kecil', $this->exclude_sumber_kecil)) {
            $rules['ambang_satuan'] = ['required', 'in:persen,kata'];
            $rules['ambang_nilai'] = ['required', 'integer', 'min:1', $this->ambang_satuan === 'persen' ? 'max:100' : 'max:9999'];
        }

        if ($this->pakaiSaringan('kecocokan_kecil', $this->exclude_kecocokan_kecil)) {
            $rules['ambang_kecocokan'] = ['required', 'integer', 'min:1', 'max:9999'];
        }

        $this->validate($rules, [
            'dokumen.required' => 'Pilih file dokumen dulu.',
            'dokumen.mimes' => 'Format file harus PDF atau DOCX.',
            'dokumen.max' => 'Ukuran file maksimal 20 MB.',
            'ambang_nilai.required' => 'Isi dulu angka ambangnya.',
            'ambang_nilai.integer' => 'Ambang harus berupa angka.',
            'ambang_nilai.min' => 'Ambang minimal 1.',
            'ambang_nilai.max' => $this->ambang_satuan === 'persen' ? 'Ambang persen maksimal 100.' : 'Ambang kata maksimal 9999.',
            'ambang_kecocokan.required' => 'Isi dulu jumlah katanya.',
            'ambang_kecocokan.integer' => 'Jumlah kata harus berupa angka.',
            'ambang_kecocokan.min' => 'Jumlah kata minimal 1.',
            'ambang_kecocokan.max' => 'Jumlah kata maksimal 9999.',
        ]);

        $file = $this->dokumen;

        /*
         * Layanan deteksi AI hanya andal untuk teks berbahasa Inggris, jadi
         * dokumen bukan-Inggris ditolak di sini — sebelum tersimpan dan
         * memakan kuota — daripada diproses lalu hasilnya keliru.
         * Detektor sengaja hati-hati: bila RAGU (null) dokumen dibiarkan lolos
         * agar dokumen sah tak ikut tertolak.
         */
        if ($this->perluInggris()) {
            $bahasa = LanguageDetector::adalahInggris(
                $file->getRealPath(),
                $file->getClientOriginalExtension()
            );

            if ($bahasa === false) {
                $this->reset('dokumen');
                $this->dispatch('cek-file-ditolak');
                $this->addError('dokumen', self::PESAN_WAJIB_INGGRIS);

                return;
            }
        }

        // Disk PRIVAT — file tak boleh diakses lewat URL publik (privasi + audit).
        $path = $file->store('order-uploads/'.$this->order->id.'/masuk', 'local');

        /*
         * Kuota dikunci di tingkat BARIS saat menyimpan.
         *
         * Pemeriksaan di atas bisa dilewati bila customer menekan kirim dari
         * dua tab sekaligus: keduanya lolos cek lalu sama-sama menyimpan.
         * Dengan mengunci baris pesanan lalu memeriksa ulang di dalam
         * transaksi, permintaan kedua pasti melihat unggahan yang pertama.
         */
        $jenis = $this->jenisPilihan;

        $tersimpan = DB::transaction(function () use ($path, $file, $jenis) {
            Order::whereKey($this->order->id)->lockForUpdate()->first();

            // Periksa ulang kuota JENIS INI di dalam kunci.
            if (! $this->order->fresh()->bisaUploadJenis($jenis)) {
                return false;
            }

            OrderUpload::create(array_merge([
                'order_id' => $this->order->id,
                'jenis' => $jenis,
                'path' => $path,
                'nama_asli' => $this->namaBerkas($file),
                'ukuran' => $file->getSize(),
                'mime' => $file->getMimeType(),
                'status' => 'menunggu',
                // Pengecekan yang tak memakai exclude (mis. cek AI tanpa add-on
                // plagiasi) disimpan tanpa pengecualian apa pun — panelnya memang
                // tidak ditampilkan, jadi nilainya tidak boleh ikut terbawa.
                'exclude_bibliografi' => $this->pakaiSaringan('bibliografi', $this->exclude_bibliografi),
                'exclude_kutipan' => $this->pakaiSaringan('kutipan', $this->exclude_kutipan),
                'exclude_sumber_kecil' => $this->pakaiSaringan('sumber_kecil', $this->exclude_sumber_kecil),
                // Simpan sebagai teks siap tampil, mis. "5%" atau "10 kata".
                'ambang_sumber_kecil' => $this->pakaiSaringan('sumber_kecil', $this->exclude_sumber_kecil)
                    ? (int) $this->ambang_nilai.($this->ambang_satuan === 'persen' ? '%' : ' kata')
                    : null,
                'catatan' => $this->catatan ?: null,
            ],
                // Kolomnya datang bersama bot Turnitin. Selama SQL deploy belum
                // dijalankan, kolom ini dilewati — unggahan customer tetap jalan.
                \App\Support\BotTurnitin::skemaSiap() ? [
                    'exclude_kecocokan_kecil' => $this->pakaiSaringan('kecocokan_kecil', $this->exclude_kecocokan_kecil),
                    'ambang_kecocokan_kecil' => $this->pakaiSaringan('kecocokan_kecil', $this->exclude_kecocokan_kecil)
                        ? (int) $this->ambang_kecocokan
                        : null,
                ] : []
            ));

            return true;
        });

        // Kuota ternyata sudah habis diambil permintaan lain — buang berkasnya
        // supaya tidak menyisakan sampah di disk.
        if (! $tersimpan) {
            Storage::disk('local')->delete($path);
            $this->order->load('uploads');
            $this->dispatch('cek-error', message: 'Kuota untuk jenis pemeriksaan ini sudah habis atau pesanan tidak aktif.');

            return;
        }

        $this->reset('dokumen', 'catatan');

        // Dokumen berikutnya berangkat dari setelan admin lagi, bukan dari
        // nilai yang ditulis keras di sini. Sebelumnya blok ini memasang
        // ulang true/true/false — dan itu akan menghidupkan kembali saringan
        // yang baru saja dimatikan admin, hanya karena pelanggan mengunggah
        // dokumen kedua di halaman yang sama.
        $this->ambang_nilai = '';
        $this->ambang_satuan = 'persen';
        $this->ambang_kecocokan = '';
        $this->terapkanSetelanSaringan();

        $this->order->load('uploads');
        $this->segarkanJenisPilihan();

        // Kabari admin ada pengecekan baru (lonceng + Web Push background). Notif
        // foreground + suara "lemon" saat tab admin terbuka ditangani NotifPoller
        // yang memantau jumlah pengecekan 'menunggu'. kirim() gagal-aman.
        \App\Notifications\PengecekanBaru::kirim($this->order);

        $this->dispatch('cek-success', message: 'Dokumen berhasil diunggah. Silakan tunggu, hasil akan muncul di halaman ini.');
    }

    /**
     * Apakah pesanan ini memakai pilihan "Kecualikan dari pemeriksaan"?
     *
     * Exclude hanya bermakna untuk pengecekan KEMIRIPAN. Cek AI menilai teks
     * secara utuh, jadi panelnya tidak ditampilkan — kecuali customer membeli
     * add-on cek plagiasi, yang membuat exclude jadi relevan lagi.
     * Penandanya diatur admin per produk & per add-on (kolom pakai_exclude).
     */
    /**
     * Nama berkas untuk disimpan: nama asli pilihan customer bila peramban
     * sempat menitipkannya, selain itu nama yang benar-benar terunggah.
     *
     * Ekstensinya diambil dari berkas yang terunggah, bukan dari titipan,
     * supaya nama titipan tidak bisa dipakai memalsukan jenis berkas.
     */
    private function namaBerkas($file): string
    {
        $terunggah = $file->getClientOriginalName();
        $asli = trim($this->namaAsliDokumen);

        if ($asli === '') {
            return $terunggah;
        }

        $ext = pathinfo($terunggah, PATHINFO_EXTENSION);

        // Nama titipan datang dari peramban, jadi diperlakukan sebagai masukan
        // yang tidak dipercaya. Backslash disamakan dulu dengan garis miring:
        // di Linux pathinfo() tidak menganggapnya pemisah folder, sehingga
        // jalur ala Windows akan lolos utuh bila tidak diubah lebih dulu.
        $dasar = pathinfo(str_replace(['\\', "\0"], ['/', ''], $asli), PATHINFO_FILENAME);
        $dasar = trim(mb_substr($dasar, 0, 150));

        return $dasar === '' ? $terunggah : $dasar.($ext ? '.'.$ext : '');
    }

    public function perluExclude(): bool
    {
        // Exclude hanya relevan untuk dokumen pengecekan KEMIRIPAN.
        return $this->jenisPilihan === 'plagiasi';
    }

    /**
     * Dokumen yang sedang diunggah harus berbahasa Inggris?
     * Hanya untuk dokumen DETEKSI AI — aturan bahasa kini per dokumen, bukan
     * per pesanan, sehingga dokumen plagiasi pada pesanan yang sama tetap boleh
     * bahasa apa pun.
     */
    public function perluInggris(): bool
    {
        return $this->jenisPilihan === 'ai';
    }

    #[Layout('layouts.guest')]
    public function render()
    {
        // Selalu ambil data terbaru saat render (termasuk saat polling).
        $this->order->load('uploads');

        // Link kedaluwarsa 24 jam setelah hasil terakhir diserahkan → tampilkan
        // halaman pesan (bukan UI unggah). Dicek saat render agar ikut berubah
        // sendiri lewat polling begitu melewati batas waktu.
        if ($this->order->cekLinkKadaluarsa()) {
            return view('livewire.pages.public.shop-page.jasa-cek-kadaluarsa', [
                'order' => $this->order,
                'kadaluarsaAt' => $this->order->cekLinkKadaluarsaAt(),
                'ragam' => \App\Support\RagamJasa::untuk($this->order),
            ]);
        }

        // Estimasi pengerjaan berbeda per jenis jasa: pengecekan plagiasi cepat
        // (otomatis via Turnitin), sedangkan parafrase dikerjakan manual per
        // halaman sehingga butuh hitungan hari.
        $adaPerHalaman = $this->order->items
            ->contains(fn ($i) => optional($i->product)->jasaPerHalaman());

        // Jenis yang masih bisa diunggah, beserta sisa kuotanya — untuk pemilih.
        $jenisTersisa = [];
        foreach ($this->order->jenisTersisa() as $j) {
            $jenisTersisa[$j] = [
                'label' => self::LABEL_JENIS[$j] ?? ucfirst($j),
                'sisa' => $this->order->sisaKuotaJenis($j),
            ];
        }

        return view('livewire.pages.public.shop-page.jasa-cek-page', [
            'order' => $this->order,
            'estimasiWaktu' => $adaPerHalaman ? '5–7 hari kerja' : '5–15 menit',
            // Jatah KIRIM DOKUMEN. Menampilkan jumlah pekerjaan di sini akan
            // membuat pelanggan mengira boleh mengunggah lebih banyak berkas.
            'kuota' => array_sum($this->order->kuotaUnggahanPerJenis()),
            'terpakai' => $this->order->terpakaiPengecekan(),
            'sisa' => $this->order->sisaUnggahan(),
            'pengecekan' => $this->order->uploads->sortByDesc('created_at')->values(),
            /*
             | Panel saringan tampil hanya bila jenisnya memang pengecekan
             | kemiripan DAN masih ada saringan yang diizinkan admin. Kalau
             | admin mematikan keempatnya, panelnya hilang seluruhnya — judul
             | "Kecualikan dari perhitungan kemiripan" di atas kotak kosong
             | lebih membingungkan daripada tidak ada apa-apa.
             */
            'perluExclude' => $this->perluExclude() && $this->adaSaringan(),
            'saringan' => $this->saringan,
            'jenisTersisa' => $jenisTersisa,
            // Batas akhir link bisa diakses bila kuota sudah habis (utk peringatan).
            'kadaluarsaAt' => $this->order->cekLinkKadaluarsaAt(),
            // Kosakata & warna halaman mengikuti jenis jasanya — pelanggan
            // parafrase tidak boleh dibacakan kalimat milik layanan pengecekan.
            'ragam' => \App\Support\RagamJasa::untuk($this->order),
        ]);
    }

    /** Label ramah untuk tiap jenis pemeriksaan. */
    public const LABEL_JENIS = [
        'ai' => 'Cek AI',
        'plagiasi' => 'Cek Plagiasi (kemiripan)',
        'parafrase' => 'Parafrase',
        'pengecekan' => 'Pengecekan',
    ];
}
