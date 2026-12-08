<?php

namespace App\Livewire\Pages\Admin\Order;

use App\Actions\Finance\SyncCashFlowAction;
use App\Mail\JasaHasilMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderUpload;
use App\Support\PlagiarismReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class OrderDetail extends Component
{
    use WithFileUploads;

    public ?Order $order = null;

    public ?OrderItem $orderItem = null;

    // ==== Pengecekan jasa (upload hasil oleh admin) ====
    public ?string $uploadAktifId = null; // pengecekan yang sedang diisi hasilnya

    public $hasilFile;

    public $persentaseInput = null;

    public bool $persenTerbacaOtomatis = false;

    /** Format laporan plagiasi tak dikenali — admin isi persen manual. */
    public bool $persenGagalBaca = false;

    /** Hasil cek AI (PDF) + persentasenya. */
    public $hasilAiFile;

    /**
     * Nama ASLI berkas hasil, dititipkan peramban sebelum berkasnya dibersihkan.
     *
     * Firewall Hostinger (ModSecurity) menolak unggahan yang NAMA berkasnya
     * memuat apostrof dengan HTTP 403 — sebelum Laravel jalan, jadi gejalanya
     * hanya "The hasilAiFile failed to upload." tanpa jejak di log (terjadi
     * 17 Okt 2026 pada INV-20261017-0008, namanya memuat "Experts'").
     * Peramban mengganti nama berkasnya dengan versi bersih; nama asli dikirim
     * ke sini supaya yang dilihat & diunduh pelanggan tidak berubah.
     *
     * @var array<string, string>
     */
    public array $namaAsliHasil = [];

    public $persentaseAiInput = null;

    public bool $persenAiTerbacaOtomatis = false;

    /** Format laporan AI tak dikenali — admin perlu mengisi persen manual. */
    public bool $persenAiGagalBaca = false;

    /**
     * Gagalnya karena PDF itu tidak memuat SATU PUN angka persen yang bisa
     * diekstrak — bukan karena polanya asing.
     *
     * Laporan AI Turnitin digambar dengan pdf-lib memakai font tanpa peta
     * Unicode: halaman ringkasannya keluar sebagai ribuan karakter spasi
     * tanpa satu huruf pun, sementara halaman naskahnya terbaca normal.
     * Bedanya penting bagi admin — pada keadaan ini mengunggah ulang berkas
     * yang sama tidak akan pernah berhasil.
     */
    public bool $aiPdfTanpaAngka = false;

    /**
     * Turnitin menolak menyebut skor AI karena di bawah ambangnya.
     *
     * Bukan angka yang tersembunyi, melainkan keadaan tersendiri — jadi
     * disimpan sebagai keadaan, bukan dipaksa menjadi bilangan.
     */
    public bool $aiBawahAmbang = false;

    /** Asal laporan AI yang terbaca: 'turnitin' | 'gptzero' | null. */
    public ?string $sumberAi = null;

    /**
     * Arti angkanya berbeda per sumber — Turnitin = persen teks AI, GPTZero =
     * probabilitas dokumen AI. Ditampilkan apa adanya agar tak menyesatkan.
     */
    public ?string $labelAi = null;

    /** Persen yang ditemukan saat berkas memuat >1 laporan — admin memilih. */
    public array $pilihanAi = [];

    /** Dokumen DOCX hasil parafrase yang dikerjakan tim. */
    public $hasilDocxFile;

    // ==== Bonus kuota pengecekan (kompensasi bila customer terkendala) ====
    /** Form pemberian bonus sedang dibuka? */
    public bool $bonusBuka = false;

    /** Jenis pemeriksaan yang diberi bonus ('ai' | 'plagiasi' | ...). */
    public string $bonusJenis = '';

    public $bonusJumlah = 1;

    public string $bonusAlasan = '';

    public function mount(Order $order)
    {
        // Auto-update: tandai item yang end_date-nya sudah lewat menjadi 'habis'
        // dan segarkan sisa hari (sisi otomatis dari penentuan "habis").
        $order->load('items');
        foreach ($order->items as $item) {
            if ($item->end_date) {
                $item->updateRemainingDays();
            }
        }

        $this->order = $order->fresh()->load([
            'customer',
            'items.product', 'items.ebooks', 'items.processedBy', 'uploads',
        ]);
    }

    /**
     * Bukti hanya boleh diganti untuk pembayaran yang buktinya memang diunggah
     * manual. QRIS dinamis dikonfirmasi penyedia, jadi tidak ada yang diganti.
     */
    public function bolehGantiBukti(): bool
    {
        return in_array($this->order->payment_method, ['transfer', 'qris_statis'], true);
    }

    /**
     * Apakah berkas bukti pembayaran benar-benar ada di penyimpanan?
     *
     * Kolomnya bisa terisi tetapi berkasnya hilang (mis. database disalin
     * tanpa folder unggahan). Tanpa pemeriksaan ini halaman menampilkan
     * gambar rusak. Disk yang dicoba sama dengan BerkasPrivatController.
     */
    public function buktiTersedia(): bool
    {
        $path = $this->order->bukti_pembayaran;
        if (! $path) {
            return false;
        }

        try {
            foreach (['local', 'public'] as $disk) {
                if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($path)) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            return false;
        }

        return false;
    }

    public function updateSubscriptionStatus(string $itemId, string $status): void
    {
        $allowed = ['baru', 'perpanjang', 'pengganti', 'habis'];

        if (! in_array($status, $allowed, true)) {
            return;
        }

        $item = OrderItem::where('order_id', $this->order->id)
            ->where('id', $itemId)
            ->firstOrFail();

        $item->update(['subscription_status' => $status]);

        $this->order = $this->order->fresh()->load(['customer', 'items.product', 'items.ebooks', 'items.processedBy', 'uploads']);

        $this->dispatch('subscription-status-updated');
    }

    #[On('sent-on-whatsapp')]
    public function updateStatus($id, SyncCashFlowAction $syncCashFlow)
    {
        DB::transaction(function () use ($id, $syncCashFlow) {
            $this->orderItem = OrderItem::where('order_id', $this->order->id)
                ->where('id', $id)
                ->firstOrFail();

            $this->orderItem->update([
                'delivery_status' => 'delivered',
            ]);

            $masihAdaBelumDelivered = $this->order
                ->items()
                ->whereNotIn('delivery_status', ['delivered', 'cancelled'])
                ->exists();

            if (! $masihAdaBelumDelivered) {
                // Saat pesanan selesai (semua item terkirim), catat WAKTU penyelesaian
                // sebagai tanggal bayar bila belum ada — agar tanggal bayar punya jam/waktu.
                $this->order->update([
                    'status' => 'completed',
                    'paid_at' => $this->order->paid_at ?: now(),
                ]);
            }

            $syncCashFlow->execute($this->order, [
                'amount' => $this->order->total,
                'type' => 'income',
                // Tanggal uang masuk = tanggal bayar (saat completed). Fallback ke tanggal dibuat.
                'date' => $this->order->paid_at ?: $this->order->created_at,
                'category' => 'e-commerce',
                'description' => $this->order->deskripsi ?? 'Pembelian akun dari e-commerce',
            ]);
        });

        $this->order->refresh();
        $this->dispatch('close-wa-modal');
    }

    // Tandai bahwa notifikasi "akun habis" sudah dikirim ke pelanggan via WhatsApp.
    // Tidak mengubah status order/delivery, hanya mencatat waktu pemberitahuan.
    #[On('habis-notified')]
    public function markHabisNotified($id)
    {
        $item = OrderItem::where('order_id', $this->order->id)
            ->where('id', $id)
            ->firstOrFail();

        $item->update(['habis_notified_at' => now()]);

        $this->order = $this->order->fresh()->load(['customer', 'items.product', 'items.ebooks', 'items.processedBy', 'uploads']);
        $this->dispatch('close-wa-modal');
    }

    /**
     * Selesaikan bagian JASA dari pesanan.
     *
     * PENTING — tidak mengubah alur produk non-jasa sama sekali:
     *  - Hanya item ber-produk `butuh_file` yang ditandai terkirim di sini.
     *  - Item akun biasa TETAP lewat tombol "Kirim WhatsApp" (updateStatus()).
     *  - Order baru jadi 'completed' bila SELURUH item sudah terkirim, memakai
     *    syarat yang sama dengan alur lama, dan cashflow disinkronkan dengan
     *    SyncCashFlowAction + payload yang sama persis.
     */
    public function selesaikanJasa(SyncCashFlowAction $syncCashFlow): void
    {
        // Logikanya tinggal di Action agar pesanan yang menjadi tuntas
        // BELAKANGAN — mis. sesudah hitungan kuota diperbaiki — bisa dinilai
        // ulang lewat perintah, bukan hanya lewat layar ini.
        app(\App\Actions\Jasa\SelesaikanPesananJasa::class)->execute($this->order);

        $this->reloadOrder();
        $this->dispatch('sidebar-badge-updated');
        $this->dispatch('order-updated', message: $this->order->status === 'completed'
            ? 'Pesanan jasa selesai. Omset tercatat di cash flow.'
            : 'Bagian jasa selesai. Item akun masih menunggu pengiriman.');
    }

    /*
     |--------------------------------------------------------------------------
     | Bonus kuota pengecekan
     |--------------------------------------------------------------------------
     | Murni tambahan: hanya menyentuh pesanan JASA dan tidak mengubah status,
     | total, maupun cash flow pesanan. Nilainya disimpan lewat Order::
     | tambahBonusKuota() (baris JSON di tabel `settings`, tanpa kolom baru),
     | dan sisi customer di /cek otomatis ikut bertambah karena halaman itu
     | membaca kuota dari Order::kuotaPengecekan()/sisaKuotaJenis().
     */

    /**
     * Tautan WhatsApp untuk mengingatkan customer bahwa kuota pengecekannya
     * masih tersisa.
     *
     * Kebutuhannya nyata: banyak customer membeli paket beberapa kali
     * pengecekan, memakai sekali, lalu lupa bahwa sisanya masih ada. Link
     * /cek pun mati 24 jam setelah HASIL TERAKHIR diserahkan, jadi sisa yang tak pernah
     * dipakai berujung jadi keluhan — padahal admin sudah bisa melihatnya di
     * layar ini sejak awal.
     *
     * Pesannya merinci sisa PER JENIS, bukan hanya totalnya, karena "sisa 2"
     * tidak memberi tahu customer 2 itu untuk Cek AI atau Cek Plagiasi.
     *
     * Kosong (string kosong) bila tidak relevan — bukan jasa, kuota habis,
     * atau nomor HP customer tidak ada. Blade memakai itu untuk memutuskan
     * menampilkan tombol atau tidak.
     */
    public function getWaKuotaLinkProperty(): string
    {
        $order = $this->order;

        if (! $order->butuhUpload() || $order->sisaKuota() < 1) {
            return '';
        }

        /*
         * Nama jenis + penjelasan singkatnya.
         *
         * Penjelasannya ikut dikirim karena "Cek AI" dan "Cek Plagiasi"
         * terdengar mirip bagi orang awam, padahal hasilnya berbeda jauh.
         * Tanpa keterangan ini customer kerap menanyakan ulang bedanya, atau
         * lebih buruk: mengira kuota yang tersisa adalah jenis yang lain.
         */
        $label = [
            'ai' => ['Cek AI', 'mendeteksi bagian tulisan yang terbaca seperti dibuat AI'],
            'plagiasi' => ['Cek Plagiasi', 'memeriksa kemiripan tulisan dengan sumber lain (Turnitin)'],
            'parafrase' => ['Parafrase', 'menulis ulang kalimat agar tingkat kemiripannya turun'],
            'pengecekan' => ['Pengecekan', 'pemeriksaan dokumen'],
        ];

        $rincian = [];
        foreach (array_keys($order->kuotaPerJenis()) as $jenis) {
            $sisa = $order->sisaKuotaJenis($jenis);
            if ($sisa < 1) {
                continue;
            }

            [$nama, $arti] = $label[$jenis] ?? [ucfirst($jenis), null];
            $satuan = $jenis === 'parafrase' ? 'halaman' : 'kali';

            $baris = '• '.$nama.': *'.$sisa.' '.$satuan.'*';
            if ($arti !== null) {
                $baris .= "\n   _".$arti.'_';
            }

            $rincian[] = $baris;
        }

        $nama = $order->customer->nama ?? 'Kak';

        $teks = "Halo {$nama}, pesanan *{$order->order_number}* masih punya sisa kuota pengecekan:\n\n"
            .implode("\n", $rincian)."\n\n"
            ."Silakan unggah berkasnya di sini:\n".url('/cek/'.$order->share_token)."\n\n"
            .'Terima kasih 🙏';

        // Lewat TautanWa, bukan wa.me: pesan ini memuat emoji dan huruf miring,
        // dan wa.me kerap merusak keduanya di WhatsApp Web/Desktop. Kembalian
        // kosong bila nomor pelanggan tidak ada — dipakai blade untuk
        // menyembunyikan tombolnya.
        return \App\Support\TautanWa::kirim($order->customer->no_hp ?? null, $teks);
    }

    /** Jenis pemeriksaan yang boleh diberi bonus = yang memang dibeli customer. */
    public function jenisBonusTersedia(): array
    {
        return array_keys($this->order?->kuotaDasarPerJenis() ?? []);
    }

    public function bukaBonusKuota(): void
    {
        $this->pastikanBolehBonus();

        $tersedia = $this->jenisBonusTersedia();

        $this->bonusBuka = true;
        // Pesanan satu jenis: langsung terpilih, pemilihnya tak perlu tampil.
        $this->bonusJenis = count($tersedia) === 1 ? $tersedia[0] : '';
        $this->bonusJumlah = 1;
        $this->bonusAlasan = '';
        $this->resetErrorBag(['bonusJenis', 'bonusJumlah', 'bonusAlasan']);
    }

    public function tutupBonusKuota(): void
    {
        $this->bonusBuka = false;
        $this->bonusJenis = '';
        $this->bonusJumlah = 1;
        $this->bonusAlasan = '';
        $this->resetErrorBag(['bonusJenis', 'bonusJumlah', 'bonusAlasan']);
    }

    public function simpanBonusKuota(): void
    {
        $this->pastikanBolehBonus();

        $tersedia = $this->jenisBonusTersedia();

        $this->validate([
            'bonusJenis' => ['required', 'in:'.implode(',', $tersedia)],
            'bonusJumlah' => ['required', 'integer', 'min:1', 'max:20'],
            'bonusAlasan' => ['nullable', 'string', 'max:200'],
        ], [
            'bonusJenis.required' => 'Pilih dulu jenis pemeriksaan yang diberi bonus.',
            'bonusJenis.in' => 'Jenis pemeriksaan itu tidak ada pada pesanan ini.',
            'bonusJumlah.required' => 'Isi jumlah bonus kuotanya.',
            'bonusJumlah.integer' => 'Jumlah bonus harus berupa angka.',
            'bonusJumlah.min' => 'Jumlah bonus minimal 1.',
            'bonusJumlah.max' => 'Jumlah bonus maksimal 20 sekali beri.',
            'bonusAlasan.max' => 'Alasan maksimal 200 karakter.',
        ]);

        $jumlah = (int) $this->bonusJumlah;

        $this->order->tambahBonusKuota(
            $this->bonusJenis,
            $jumlah,
            $this->bonusAlasan !== '' ? $this->bonusAlasan : null,
            auth()->user()?->name,
        );

        $this->tutupBonusKuota();
        $this->reloadOrder();
        $this->dispatch('order-updated', message: 'Bonus '.$jumlah.' kuota ditambahkan. Kuota di link customer langsung bertambah.');
    }

    /** Batalkan seluruh bonus satu jenis (mis. salah ketik jumlah). */
    public function hapusBonusKuota(string $jenis): void
    {
        $this->pastikanBolehBonus();

        $this->order->hapusBonusKuota($jenis, auth()->user()?->name);

        $this->reloadOrder();
        $this->dispatch('order-updated', message: 'Bonus kuota dibatalkan.');
    }

    /** Hanya untuk pesanan jasa & pengguna ber-izin ubah pesanan toko. */
    private function pastikanBolehBonus(): void
    {
        abort_unless(
            $this->order
                && $this->order->butuhUpload()
                && auth()->user()?->hasPermission('edit_pemesanantoko'),
            403
        );
    }

    /** Muat ulang order beserta relasi (dipakai aksi pengecekan). */
    private function reloadOrder(): void
    {
        $this->order = $this->order->fresh()->load(['customer', 'items.product', 'items.ebooks', 'items.processedBy', 'uploads']);
    }

    private function pengecekan(string $uploadId): OrderUpload
    {
        return OrderUpload::where('order_id', $this->order->id)->where('id', $uploadId)->firstOrFail();
    }

    /** Admin mulai memproses satu pengecekan. */
    public function mulaiProses(string $uploadId): void
    {
        $up = $this->pengecekan($uploadId);
        if ($up->status === 'menunggu') {
            $up->update(['status' => 'diproses', 'diproses_at' => now()]);
        }
        $this->reloadOrder();
        $this->dispatch('sidebar-badge-updated'); // badge "menunggu" berkurang
        $this->dispatch('order-updated', message: 'Pengecekan ditandai sedang diproses.');
    }

    /** Admin mengambil alih dokumen dari bot Turnitin (sama dengan tombol di panel bot). */
    public function ambilAlihBot(string $uploadId): void
    {
        abort_unless(\App\Support\BotTurnitin::skemaSiap(), 403);

        $ok = \App\Support\BotTurnitin::ambilAlih($this->pengecekan($uploadId));
        $this->reloadOrder();

        $ok
            ? $this->dispatch('order-updated', message: 'Diambil alih. Bot tidak akan menyentuh dokumen ini lagi.')
            : $this->dispatch('swal-error', message: 'Laporan plagiasinya sudah ada — tinggal lengkapi lewat Unggah Hasil.');
    }

    /** Serahkan lagi ke bot — hanya bila belum pernah terkirim ke submitin. */
    public function cobaLagiBot(string $uploadId): void
    {
        abort_unless(\App\Support\BotTurnitin::skemaSiap(), 403);

        $ok = \App\Support\BotTurnitin::cobaLagi($this->pengecekan($uploadId));
        $this->reloadOrder();

        $ok
            ? $this->dispatch('order-updated', message: 'Dikembalikan ke antrean bot.')
            : $this->dispatch('swal-error', message: 'Dokumen ini sudah pernah terkirim ke submitin — kerjakan manual supaya kuota tidak terpakai dua kali.');
    }

    /** Buka form unggah hasil untuk satu pengecekan. */
    public function bukaUploadHasil(string $uploadId): void
    {
        $this->uploadAktifId = $uploadId;
        $this->resetFormHasil();

        // Pra-isi dengan persen yang SUDAH tersimpan. Tanpa ini, saat admin
        // menekan "Ganti" hanya untuk salah satu berkas, kolom persen slot
        // lain tampil kosong lalu ikut tersimpan sebagai null — persen yang
        // sudah benar jadi hilang padahal berkasnya tidak diganti.
        $up = $this->pengecekan($uploadId);
        $this->persentaseInput = $up->persentase;
        $this->persentaseAiInput = $up->persentase_ai;
        $this->aiBawahAmbang = (bool) $up->ai_bawah_ambang;
    }

    public function tutupUploadHasil(): void
    {
        $this->uploadAktifId = null;
        $this->resetFormHasil();
    }

    /**
     * Slot unggah hasil mana yang perlu ditampilkan admin.
     *
     * Disesuaikan dengan yang BENAR-BENAR dibeli customer, supaya admin tak
     * disodori kolom yang tak relevan (mis. pesanan cek AI polos dulu tetap
     * menampilkan 3 slot):
     *   - parafrase (per halaman) → ketiganya (DOCX + plagiasi + AI)
     *   - selain itu → plagiasi bila ada layanan/add-on pengecekan kemiripan,
     *     AI bila ada layanan/add-on deteksi AI.
     *
     * Slot yang SUDAH berisi berkas selalu ditampilkan, apa pun aturannya —
     * kalau disembunyikan, hasil yang terlanjur tersimpan jadi tak bisa
     * diunduh maupun diganti.
     *
     * @param  string  $jenis  'plagiasi' | 'ai' | 'docx'
     */
    public function slotTampil(string $jenis): bool
    {
        $up = $this->uploadAktifId ? OrderUpload::find($this->uploadAktifId) : null;

        $sudahBerisi = match ($jenis) {
            'plagiasi' => (bool) optional($up)->hasil_path,
            'ai' => (bool) optional($up)->hasil_ai_path,
            'docx' => (bool) optional($up)->hasil_docx_path,
            default => false,
        };

        if ($sudahBerisi) {
            return true;
        }

        /*
         * Slot mengikuti JENIS unggahan ini — bukan seluruh pesanan. Satu
         * pesanan bisa memuat unggahan AI dan unggahan plagiasi terpisah;
         * masing-masing hanya perlu slot hasilnya sendiri.
         *   parafrase → ketiganya (dokumen hasil + bukti plagiasi + bukti AI)
         *   ai        → slot AI
         *   plagiasi  → slot plagiasi
         */
        $jenisUpload = optional($up)->jenis;

        if ($jenisUpload) {
            return match ($jenisUpload) {
                'parafrase' => true,
                'ai' => $jenis === 'ai',
                'plagiasi', 'pengecekan' => $jenis === 'plagiasi',
                default => $jenis === 'plagiasi',
            };
        }

        // Unggahan lama tanpa jenis: pertahankan perilaku berbasis pesanan.
        if ($this->order->adaParafrase()) {
            return true;
        }

        return match ($jenis) {
            'plagiasi' => $this->order->punyaLayananJasa('pakai_exclude'),
            'ai' => $this->order->punyaLayananJasa('cek_ai'),
            default => false,
        };
    }

    /** Nomor urut slot yang tampil (1,2,3) — mengikuti slot yang benar-benar ada. */
    public function nomorSlot(string $jenis): int
    {
        $urutan = ['plagiasi', 'ai', 'docx'];
        $no = 0;

        foreach ($urutan as $j) {
            if ($this->slotTampil($j)) {
                $no++;
            }
            if ($j === $jenis) {
                return $no;
            }
        }

        return $no;
    }

    private function resetFormHasil(): void
    {
        $this->reset('hasilFile', 'persentaseInput', 'hasilAiFile', 'persentaseAiInput', 'hasilDocxFile', 'aiBawahAmbang', 'namaAsliHasil');
        $this->persenTerbacaOtomatis = false;
        $this->persenGagalBaca = false;
        $this->persenAiTerbacaOtomatis = false;
        $this->persenAiGagalBaca = false;
        $this->aiPdfTanpaAngka = false;
        $this->sumberAi = null;
        $this->labelAi = null;
        $this->pilihanAi = [];
    }

    /** Saat admin memilih file hasil PDF, coba baca persen kemiripan untuk pra-isi. */
    public function updatedHasilFile(): void
    {
        $this->persenTerbacaOtomatis = false;
        $this->persenGagalBaca = false;

        if (! $this->hasilFile) {
            return;
        }

        $ext = strtolower((string) $this->hasilFile->getClientOriginalExtension());
        if ($ext === 'pdf') {
            $persen = PlagiarismReader::persenDariPdf($this->hasilFile->getRealPath());
            if (! is_null($persen)) {
                $this->persentaseInput = $persen;
                $this->persenTerbacaOtomatis = true;

                return;
            }
        }

        // Berkas BARU tapi persennya tak terbaca (DOCX / format tak dikenal):
        // kosongkan agar angka milik berkas LAMA tidak ikut terbawa.
        $this->persentaseInput = null;
        $this->persenGagalBaca = true;
    }

    /** Saat admin memilih PDF hasil cek AI, coba baca persen AI untuk pra-isi. */
    public function updatedHasilAiFile(): void
    {
        $this->persenAiTerbacaOtomatis = false;
        $this->persenAiGagalBaca = false;
        $this->aiPdfTanpaAngka = false;
        $this->aiBawahAmbang = false;
        $this->sumberAi = null;
        $this->labelAi = null;
        $this->pilihanAi = [];

        if (! $this->hasilAiFile) {
            return;
        }

        if (strtolower((string) $this->hasilAiFile->getClientOriginalExtension()) === 'pdf') {
            $baca = PlagiarismReader::bacaAi($this->hasilAiFile->getRealPath());

            // Berkas memuat beberapa laporan bertumpuk. Pra-isi dengan nilai
            // lapisan teratas (yang terlihat saat PDF dibuka), tapi tampilkan
            // semua temuan agar admin bisa mengoreksi bila perlu.
            if ($baca && ! empty($baca['ambigu'])) {
                $this->persentaseAiInput = $baca['persen'];
                $this->sumberAi = $baca['sumber'];
                $this->labelAi = $baca['label'];
                $this->pilihanAi = $baca['nilai'];

                return;
            }

            // Skor di bawah ambang: isian persen DIKOSONGKAN dan dikunci.
            // Mengetik angka di sini berarti mengarang ketelitian yang
            // Turnitin sendiri menolak memberikannya.
            if ($baca && ! empty($baca['bawah_ambang'])) {
                $this->persentaseAiInput = null;
                $this->aiBawahAmbang = true;
                $this->sumberAi = $baca['sumber'];
                $this->labelAi = $baca['label'];

                return;
            }

            if ($baca) {
                $this->persentaseAiInput = $baca['persen'];
                $this->persenAiTerbacaOtomatis = true;
                $this->sumberAi = $baca['sumber'];
                $this->labelAi = $baca['label'];

                return;
            }
        }

        /*
         | Gagal dibaca: KOSONGKAN isian. Kalau angka lama dibiarkan, admin
         | mengira itu hasil berkas yang baru diunggah padahal bukan — persen
         | yang salah bisa ikut tampil ke customer.
         |
         | Sebabnya dibedakan supaya pesannya tidak menyesatkan: PDF yang
         | ringkasannya tidak bisa diekstrak sama sekali tidak akan pernah
         | terbaca berapa kali pun diunggah ulang.
         */
        $this->persentaseAiInput = null;
        $this->persenAiGagalBaca = true;

        $this->aiPdfTanpaAngka = $this->hasilAiFile
            && strtolower((string) $this->hasilAiFile->getClientOriginalExtension()) === 'pdf'
            && ! PlagiarismReader::adaPersenDiPdf($this->hasilAiFile->getRealPath());
    }

    /** Simpan file hasil + persen (dikonfirmasi admin) → status selesai. */
    /**
     * Nama yang disimpan: titipan nama asli bila ada, selain itu nama berkas
     * yang benar-benar terunggah.
     *
     * Titipan datang dari peramban, jadi diperlakukan sebagai masukan yang
     * TIDAK dipercaya: ekstensinya selalu dari berkas terunggah (agar jenis
     * berkas tak bisa dipalsukan) dan jalur foldernya dibuang — backslash
     * disamakan dulu dengan garis miring karena pathinfo() di Linux tidak
     * menganggapnya pemisah folder.
     */
    private function namaBerkasHasil(string $kunci, $file): string
    {
        $terunggah = $file->getClientOriginalName();
        $asli = trim((string) ($this->namaAsliHasil[$kunci] ?? ''));

        if ($asli === '') {
            return $terunggah;
        }

        $ext = pathinfo($terunggah, PATHINFO_EXTENSION);
        $dasar = pathinfo(str_replace(['\\', "\0"], ['/', ''], $asli), PATHINFO_FILENAME);
        $dasar = trim(mb_substr($dasar, 0, 150));

        return $dasar === '' ? $terunggah : $dasar.($ext ? '.'.$ext : '');
    }

    public function simpanHasil(SyncCashFlowAction $syncCashFlow): void
    {
        if (! $this->uploadAktifId) {
            return;
        }

        $this->validate([
            // File HASIL bisa besar (laporan Turnitin puluhan MB) → batas 100MB.
            'hasilFile' => ['nullable', 'file', 'mimes:pdf,docx', 'max:102400'],
            'hasilAiFile' => ['nullable', 'file', 'mimes:pdf', 'max:102400'],
            'hasilDocxFile' => ['nullable', 'file', 'mimes:docx', 'max:102400'],
            'persentaseInput' => ['nullable', 'integer', 'min:0', 'max:100'],
            'persentaseAiInput' => ['nullable', 'integer', 'min:0', 'max:100'],
        ], [
            'hasilFile.mimes' => 'Hasil cek plagiasi harus PDF atau DOCX.',
            'hasilAiFile.mimes' => 'Hasil cek AI harus PDF.',
            'hasilDocxFile.mimes' => 'Dokumen hasil harus DOCX.',
            'hasilFile.max' => 'Ukuran file maksimal 100 MB.',
            'hasilAiFile.max' => 'Ukuran file maksimal 100 MB.',
            'hasilDocxFile.max' => 'Ukuran file maksimal 100 MB.',
            'persentaseInput.integer' => 'Persen harus angka 0–100.',
            'persentaseAiInput.integer' => 'Persen AI harus angka 0–100.',
        ]);

        $up = $this->pengecekan($this->uploadAktifId);

        // Minimal satu berkas hasil harus ada (baru atau sudah tersimpan).
        $adaBaru = $this->hasilFile || $this->hasilAiFile || $this->hasilDocxFile;
        $adaLama = $up->hasil_path || $up->hasil_ai_path || $up->hasil_docx_path;
        if (! $adaBaru && ! $adaLama) {
            $this->addError('hasilFile', 'Unggah minimal satu berkas hasil.');

            return;
        }

        // Hapus berkas lama yang digantikan (hemat ruang disk).
        if ($this->hasilFile) {
            $this->hapusBerkasLama($up->hasil_path);
        }

        $folder = 'order-uploads/'.$this->order->id.'/hasil';
        $data = [
            'persentase' => $this->persentaseInput === '' || is_null($this->persentaseInput) ? null : (int) $this->persentaseInput,
            'persentase_ai' => $this->aiBawahAmbang || $this->persentaseAiInput === '' || is_null($this->persentaseAiInput)
                ? null
                : (int) $this->persentaseAiInput,
            'ai_bawah_ambang' => $this->aiBawahAmbang,
            'status' => 'selesai',
            'selesai_at' => now(),
        ];

        // Penanda "dikerjakan oleh" (bot Turnitin). Admin yang MENGGANTI laporan
        // plagiasi menjadi pengerjanya; admin yang hanya melengkapi hasil lain
        // pada unggahan yang sudah dikerjakan bot tidak menghapus jejak bot.
        if (\App\Support\BotTurnitin::skemaSiap() && ($up->dikerjakan_oleh !== 'bot' || $this->hasilFile)) {
            $data['dikerjakan_oleh'] = 'admin';
        }

        // 1) Hasil cek plagiasi
        if ($this->hasilFile) {
            $data['hasil_path'] = $this->hasilFile->store($folder, 'local');
            $data['hasil_nama'] = $this->namaBerkasHasil('hasilFile', $this->hasilFile);
            $data['hasil_ukuran'] = $this->hasilFile->getSize();
            $data['hasil_mime'] = $this->hasilFile->getMimeType();
        }

        // 2) Hasil cek AI
        if ($this->hasilAiFile) {
            $this->hapusBerkasLama($up->hasil_ai_path);
            $data['hasil_ai_path'] = $this->hasilAiFile->store($folder, 'local');
            $data['hasil_ai_nama'] = $this->namaBerkasHasil('hasilAiFile', $this->hasilAiFile);
            $data['hasil_ai_ukuran'] = $this->hasilAiFile->getSize();
            $data['hasil_ai_mime'] = $this->hasilAiFile->getMimeType();
        }

        // 3) Dokumen hasil parafrase (DOCX)
        if ($this->hasilDocxFile) {
            $this->hapusBerkasLama($up->hasil_docx_path);
            $data['hasil_docx_path'] = $this->hasilDocxFile->store($folder, 'local');
            $data['hasil_docx_nama'] = $this->namaBerkasHasil('hasilDocxFile', $this->hasilDocxFile);
            $data['hasil_docx_ukuran'] = $this->hasilDocxFile->getSize();
            $data['hasil_docx_mime'] = $this->hasilDocxFile->getMimeType();
        }

        $up->update($data);

        /*
         | Berkas hasil yang seharusnya ada tapi belum terunggah.
         |
         | Aturan penyimpanan hanya menuntut "minimal satu berkas", jadi
         | menyimpan 2 dari 3 berhasil tanpa tanda apa pun. Admin mengira sudah
         | mengirim semuanya, pelanggan hanya menerima sebagian, dan tak ada
         | yang memberi tahu — persis yang terjadi pada pesanan parafrase
         | 5 Sep 2026 dan baru ketahuan tiga hari kemudian.
         |
         | Penyimpanan TIDAK dibatalkan: hasil yang sudah ada tetap berguna
         | bagi pelanggan. Yang ditambahkan hanyalah tanda yang jelas.
         */
        $kurang = \App\Support\HasilPengecekan::yangKurang($this->order, $up->fresh());

        // Beri tahu customer via email bahwa hasil siap + link unduh.
        $this->kirimEmailHasil($up);

        $this->tutupUploadHasil();
        $this->reloadOrder();

        // Bila seluruh kuota sudah terpakai DAN semua pengecekan selesai,
        // pesanan jasa langsung dituntaskan (item terkirim + omset ke cashflow).
        // Selama kuota masih tersisa, pesanan sengaja dibiarkan aktif agar
        // unggahan berikutnya tetap terpantau admin.
        if ($this->order->jasaTuntas()) {
            $this->selesaikanJasa($syncCashFlow);

            return;
        }

        $this->dispatch('sidebar-badge-updated');

        if (! empty($kurang)) {
            $this->dispatch('order-updated', message: 'Hasil tersimpan, TAPI belum lengkap — '
                .implode(' dan ', $kurang).' belum terunggah. Pelanggan tidak akan melihatnya.');

            return;
        }

        $this->dispatch('order-updated', message: 'Hasil pengecekan berhasil diunggah.');
    }

    /**
     * Kirim email "hasil siap" + link ke customer. Terisolasi & try/catch:
     * kegagalan email TIDAK boleh membatalkan penyimpanan hasil. Dilewati bila
     * email customer kosong/tidak valid (mis. pelanggan dibuat admin tanpa email).
     */
    private function kirimEmailHasil(OrderUpload $up): void
    {
        try {
            $email = optional($this->order->customer)->email;
            if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return;
            }

            // Pakai mailer 'phoenix' secara eksplisit (halo@phoenixdigitalwarehouse.com).
            // Tanpa ini, email keluar lewat mailer default (akun ACM) sehingga
            // alamat pengirim halo@phoenixdigitalwarehouse.com ditolak server ("553 Sender
            // address rejected: not owned by user").
            Mail::mailer('phoenix')->to($email)->send(new JasaHasilMail($this->order, $up));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Hapus berkas lama di disk privat bila ada. */
    private function hapusBerkasLama(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    /** Batalkan pengecekan (file customer bermasalah) → kuota dikembalikan. */
    public function batalkanPengecekan(string $uploadId): void
    {
        $up = $this->pengecekan($uploadId);
        $up->update(['status' => 'dibatalkan']);
        $this->reloadOrder();
        $this->dispatch('sidebar-badge-updated'); // badge "menunggu" berkurang
        $this->dispatch('order-updated', message: 'Pengecekan dibatalkan. Kuota customer dikembalikan.');
    }

    /**
     * Batalkan SELURUH pesanan. Dipakai untuk kasus akun/produk terlanjur
     * dikirim padahal pembayaran (QRIS) tak pernah masuk.
     *
     * Efeknya konsisten dgn alur cancel-expired: pembayaran pending → 'expire',
     * status → 'cancelled', paid_at dikosongkan (faktanya tak pernah dibayar).
     * Karena update lewat Eloquent, OrderObserver ikut jalan → biaya modal
     * (SyncOrderPrivateCostAction) otomatis dihapus & income lepas (dihitung
     * dari status). Akun yang sudah terkirim TIDAK ikut tertarik — itu di luar
     * kendali sistem, cukup catatan bagi admin.
     */
    /** Hapus catatan internal satu item setelah pekerjaannya beres. */
    public function hapusCatatanInternal(string $itemId): void
    {
        abort_unless(auth()->user()?->hasPermission('edit_pemesanantoko'), 403);

        $item = OrderItem::where('order_id', $this->order->id)->where('id', $itemId)->firstOrFail();
        \App\Support\CatatanPesanan::hapusInternal($item);

        $this->reloadOrder();
        $this->dispatch('order-updated', message: 'Catatan internal dihapus.');
    }

    /** Tandai catatan pelanggan sudah ditangani (catatannya tetap tersimpan). */
    public function tandaiCatatanDitangani(): void
    {
        abort_unless(auth()->user()?->hasPermission('edit_pemesanantoko'), 403);

        \App\Support\CatatanPesanan::tandaiPelangganDitangani($this->order);

        $this->reloadOrder();
        $this->dispatch('order-updated', message: 'Catatan pelanggan ditandai sudah ditangani.');
    }

    public function batalkanPesanan(): void
    {
        // Pagarnya sempat tidak ada, sendirian di antara semua metode pengubah
        // di kelas ini. Tombolnya memang hanya digambar untuk yang berwenang,
        // tetapi metode Livewire bisa dipanggil langsung dari peramban —
        // tombol yang disembunyikan bukan pagar.
        abort_unless(auth()->user()?->hasPermission('edit_pemesanantoko'), 403);

        if (! $this->order || $this->order->status === 'cancelled') {
            return;
        }

        DB::transaction(function () {
            $this->order->payments()->where('status', 'pending')->update(['status' => 'expire']);
            $this->order->update(['status' => 'cancelled', 'paid_at' => null]);
        });

        $this->reloadOrder();
        $this->dispatch('sidebar-badge-updated');
        $this->dispatch('order-updated', message: 'Pesanan dibatalkan. Income & modal otomatis dilepas.');
    }

    // ==== Batal per item (App\Support\BatalItemPesanan) ====
    public ?string $batalItemId = null;

    public string $batalAlasan = '';

    public $batalRefund = null;

    public function bukaBatalItem(string $itemId): void
    {
        $item = OrderItem::where('order_id', $this->order->id)->findOrFail($itemId);
        $this->resetErrorBag();
        $this->batalItemId = $item->id;
        $this->batalAlasan = '';
        // Bukan subtotal item: diskon & kode unik ada di tingkat pesanan, jadi
        // subtotal adalah harga SEBELUM potongan. Lihat BatalItemPesanan::maksimalRefund().
        $this->batalRefund = \App\Support\BatalItemPesanan::maksimalRefund($item);
    }

    public function tutupBatalItem(): void
    {
        $this->batalItemId = null;
    }

    public function simpanBatalItem(): void
    {
        abort_unless(auth()->user()?->hasPermission('edit_pemesanantoko'), 403);

        $item = OrderItem::with('order', 'product')->where('order_id', $this->order->id)->findOrFail($this->batalItemId);
        $refund = \App\Support\BatalItemPesanan::mode($this->order) === 'refund';

        $maksimal = \App\Support\BatalItemPesanan::maksimalRefund($item);

        $this->validate([
            'batalAlasan' => 'required|string|min:3|max:300',
            'batalRefund' => $refund ? 'required|integer|min:0|max:'.$maksimal : 'nullable',
        ], [
            'batalAlasan.required' => 'Tulis alasannya — tercatat di riwayat pesanan.',
            'batalRefund.max' => 'Refund tidak boleh melebihi uang yang pelanggan bayar untuk item ini ('
                .'Rp '.number_format($maksimal, 0, ',', '.').').',
        ]);

        try {
            $pesan = \App\Support\BatalItemPesanan::batalkan($item, $this->batalAlasan, $refund ? (int) $this->batalRefund : null);
        } catch (\RuntimeException $e) {
            $this->dispatch('swal-error', message: $e->getMessage());

            return;
        }

        $this->batalItemId = null;
        $this->order = $this->order->fresh()->load(['customer', 'items.product', 'items.ebooks', 'items.processedBy', 'uploads']);
        $this->dispatch('order-updated', message: $pesan);
    }

    /** Jendela Riwayat Pesanan terbuka? Jejaknya baru dimuat saat dibuka. */
    public bool $lihatRiwayat = false;

    #[Layout('livewire.layout.templateindex')]
    public function render()
    {
        return view('livewire.pages.admin.order.order-detail', [
            'riwayat' => $this->lihatRiwayat ? \App\Support\RiwayatPesanan::untuk($this->order) : collect(),
        ]);
    }
}
