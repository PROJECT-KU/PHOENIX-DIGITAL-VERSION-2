<?php

namespace App\Livewire\Pages\Admin\Order;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductBundlings;
use App\Models\Promo;
use App\Services\PromoService;
use App\Support\HargaPaket;
use App\Support\ItemPaket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

class OrderForm extends Component
{
    use WithFileUploads;

    // ===== Bukti pembayaran manual (transfer / QRIS statis) =====
    public bool $showBuktiModal = false;

    public $bukti; // file bukti yang diunggah

    // ===== Customer =====
    public $customer_id = null;

    public $nama = '';

    public $email = '';

    public $no_hp = '';

    public $customerFound = false;

    public $foundCustomer = null;

    public $isLoadingCustomer = false;

    public $customer_notes = '';

    // ===== Items (boleh lebih dari satu akun / paket) =====
    public $items = [];

    public $selectedBundleId = '';

    // ===== Pembayaran =====
    public $payment_method = '';

    // ===== Promo =====
    public $kodePromo = '';

    public $promoValid = false;

    public $promoMessage = '';

    // ===== Referral =====
    public $referralCode = '';

    public $referralValid = false;

    public $referralMessage = '';

    public $referrerId = null;

    public $showReferralInput = false;

    // ===== Points =====
    public $usePoints = false;

    public $pointsValue = 0;

    // ===== Totals (computed) =====
    public $subtotal = 0;

    public $promoDiscount = 0;

    public $referralDiscount = 0;

    public $pointsDiscount = 0;

    public $totalDiscount = 0;

    public $uniqueCode = 0;

    public $finalTotal = 0;

    public $appliedPromos = [];

    protected PromoService $promoService;

    public function boot(PromoService $promoService)
    {
        $this->promoService = $promoService;
    }

    /** Keterangan pesanan asal bila form dibuka sebagai perpanjangan (?perpanjang=). */
    public ?array $perpanjangInfo = null;

    /** Item lama yang diperpanjang — ditautkan ke item baru saat pesanan disimpan. */
    #[\Livewire\Attributes\Locked]
    public ?string $perpanjangDariId = null;

    public function mount(?string $perpanjang = null)
    {
        $this->items[] = $this->blankItem();

        if ($perpanjang) {
            $this->isiPerpanjangan($perpanjang);
        }
    }

    /**
     * Perpanjangan satu klik: pelanggan, produk, satuan, durasi, dan jumlah
     * disalin dari item pesanan lama. Admin tetap memeriksa lalu menekan
     * Buat Pesanan — tidak ada yang tersimpan otomatis. Harga dihitung ulang
     * dari katalog SEKARANG, bukan harga lama.
     */
    private function isiPerpanjangan(string $itemId): void
    {
        $item = OrderItem::with('order.customer', 'product')->find($itemId);
        if (! $item || ! $item->product || ! $item->order) {
            return;
        }

        if ($c = $item->order->customer) {
            $this->foundCustomer = $c;
            $this->customer_id = $c->id;
            $this->no_hp = $c->no_hp;
            $this->nama = $c->nama;
            $this->email = $c->email;
            $this->customerFound = true;
            $this->pointsValue = $this->nilaiPoin($c);
            $this->checkReferralEligibility();
        }

        $this->items = [array_merge($this->blankItem(), [
            'product_id' => $item->product_id,
            'duration_type' => $item->duration_type ?: 'bulan',
            'duration_value' => max(1, (int) $item->duration_value),
            'quantity' => max(1, (int) $item->quantity),
        ])];

        $this->perpanjangDariId = (string) $item->id;
        $this->perpanjangInfo = [
            'nomor' => $item->order->order_number,
            'produk' => $item->product_name ?: $item->product->nama_akun,
            'berakhir' => $item->end_date?->locale('id')->translatedFormat('d M Y'),
        ];

        $this->calculateTotals();
    }

    private function blankItem(): array
    {
        return [
            'type' => 'product',
            'product_id' => '',
            'duration_type' => 'bulan',
            'duration_value' => 1,
            'quantity' => 1,
            'price' => 0,
            'subtotal' => 0,
        ];
    }

    // Tambah paket bundling → dipecah jadi beberapa produk (durasi per produk)
    public function addBundle()
    {
        if (! $this->selectedBundleId) {
            return;
        }

        $b = ProductBundlings::find($this->selectedBundleId);
        if (! $b) {
            return;
        }

        // Sumber harga yang SAMA dengan sisi publik: harga awal bila paket
        // sedang kena promo, harga paket bila tidak. Sebelumnya di sini dipakai
        // harga_bundling mentah, sehingga angka di admin berbeda dengan yang
        // dilihat pembeli.
        $hargaBundling = HargaPaket::dasarKeranjang($b);

        // Durasi tiap produk sudah diset di paket → admin tinggal pilih nama paket
        $products = [];
        foreach ($b->bundleProducts() as $bp) {
            $p = Product::find($bp['product_id']);
            if (! $p) {
                continue;
            }
            $products[] = [
                'product_id' => $p->id,
                'product_name' => $p->nama_akun,
                'duration_type' => $bp['duration_type'],
                'duration_value' => $bp['duration_value'],
                'normal' => 0,
                'distributed' => 0,
            ];
        }

        if (empty($products)) {
            return;
        }

        // Hilangkan baris produk kosong (mis. baris default) supaya order paket saja rapi
        $this->items = array_values(array_filter($this->items, function ($item) {
            return ($item['type'] ?? 'product') === 'bundle' || ! empty($item['product_id']);
        }));

        $this->items[] = [
            'type' => 'bundle',
            'bundling_id' => $b->id,
            'bundling_name' => $b->nama_paket,
            'harga_bundling' => $hargaBundling,
            'harga_awal' => (int) preg_replace('/[^0-9]/', '', (string) $b->harga_awal),
            'products' => $products,
            'subtotal' => $hargaBundling,
        ];

        $this->selectedBundleId = '';
        $this->calculateTotals();
    }

    // ===================== CUSTOMER =====================
    protected function formatIndonesianPhone(string $value): string
    {
        $value = preg_replace('/[^0-9+]/', '', $value);
        if (str_starts_with($value, '+62')) {
            return $value;
        }
        if (str_starts_with($value, '62')) {
            return '+'.$value;
        }
        if (str_starts_with($value, '0')) {
            return '+62'.substr($value, 1);
        }

        return $value;
    }

    /**
     * Nilai poin yang BOLEH dipakai pelanggan ini, dalam rupiah.
     *
     * Memanggil applyYearlyExpiry() lebih dulu — dan itu bukan kehati-hatian
     * berlebih. Poin hangus tiap pergantian tahun, penolannya dikerjakan
     * perintah terjadwal, dan penjadwal Phoenix MATI (hosting mematikan
     * proc_open). Jadi satu-satunya yang benar-benar menolkan adalah penjaga
     * malas ini, yang dipanggil di tiap titik baca/pakai poin — persis seperti
     * yang sudah lama dilakukan checkout publik.
     *
     * Ditulis sekali di sini karena aturannya dipakai di DUA layar (pencarian
     * nomor dan pengisian perpanjangan) dan diperiksa lagi saat menyimpan.
     * Tiga salinan satu aturan pasti berbeda suatu hari.
     */
    private function nilaiPoin(Customer $pelanggan): int
    {
        $pelanggan->applyYearlyExpiry();

        return ($pelanggan->status_member === 'active' && $pelanggan->point > 0)
            ? $pelanggan->getPointValue()
            : 0;
    }

    public function updatedNoHp($value)
    {
        $this->no_hp = $this->formatIndonesianPhone($value);

        if (strlen($this->no_hp) >= 10) {
            $this->searchCustomer();
        } else {
            $this->resetCustomerData();
        }
    }

    public function searchCustomer()
    {
        $this->isLoadingCustomer = true;

        /*
         | Pencari yang SAMA dengan yang dipakai saat menyimpan.
         |
         | Dulu di sini ada aturan sendiri: cocok persis, atau "+62" ditukar
         | "0". Dua pencari untuk satu pertanyaan, dan yang satu lebih pemaaf
         | daripada yang lain — selama begitu, selalu ada nomor yang ketemu di
         | satu sisi dan hilang di sisi lain.
         |
         | Yang dulu lolos dari sini: nomor asing yang diketik tanpa tanda
         | plus. Layar bilang "pembeli baru", admin mengetik nama & email,
         | lalu penyimpanan MENEMUKAN pelanggan lamanya dan menimpa namanya.
         | Tidak ada galat sama sekali — dan poin pelanggannya juga tidak
         | pernah ditawarkan karena layar mengira ia pembeli pertama kali.
         |
         | Checkout publik sudah lama memakai cariDariNoHp() di sini.
         */
        $customer = Customer::cariDariNoHp($this->no_hp);

        if ($customer) {
            $this->foundCustomer = $customer;
            $this->customer_id = $customer->id;
            $this->nama = $customer->nama;
            $this->email = $customer->email;
            $this->customerFound = true;
            $this->pointsValue = $this->nilaiPoin($customer);
        } else {
            $this->resetCustomerData();
        }

        $this->checkReferralEligibility();
        $this->calculateTotals();
        $this->isLoadingCustomer = false;
    }

    private function resetCustomerData()
    {
        $this->customer_id = null;
        $this->nama = '';
        $this->email = '';
        $this->customerFound = false;
        $this->foundCustomer = null;
        $this->pointsValue = 0;
        $this->usePoints = false;
    }

    private function checkReferralEligibility()
    {
        $this->showReferralInput = ! ($this->foundCustomer && $this->foundCustomer->hasTransactions());

        if (! $this->showReferralInput) {
            $this->referralValid = false;
            $this->referralCode = '';
            $this->referralMessage = '';
            $this->referrerId = null;
        }
    }

    // ===================== ITEMS =====================
    public function addItem()
    {
        $this->items[] = $this->blankItem();
    }

    public function removeItem($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->calculateTotals();
    }

    public function updatedItems()
    {
        $this->calculateTotals();
    }

    // Dipanggil dari SweetAlert picker produk (data banyak → mudah dicari)
    public function setItemProduct($index, $productId)
    {
        if (isset($this->items[$index])) {
            $this->items[$index]['product_id'] = $productId;
            $this->calculateTotals();
        }
    }

    // Dipanggil dari SweetAlert picker paket bundling
    public function addBundleById($id)
    {
        $this->selectedBundleId = $id;
        $this->addBundle();
    }

    private function getPrice(Product $product, string $durationType, int $durationValue): int
    {
        // Satu rumus dipakai bersama checkout publik — lihat ItemPaket.
        return ItemPaket::hargaNormal($product, $durationType, $durationValue);
    }

    // ===================== TOTAL / DISKON =====================
    public function calculateTotals()
    {
        foreach ($this->items as $i => $item) {
            if (($item['type'] ?? 'product') === 'bundle') {
                // Disegarkan tiap kali dihitung: promo bisa mulai atau berakhir
                // selagi form terbuka, dan angkanya harus tetap sama dengan publik.
                $paket = ProductBundlings::find($item['bundling_id'] ?? null);
                $harga = $paket
                    ? HargaPaket::dasarKeranjang($paket)
                    : (int) $item['harga_bundling'];
                $this->items[$i]['harga_bundling'] = $harga;

                // Distribusi harga paket proporsional terhadap harga normal tiap produk
                foreach ($item['products'] as $j => $sub) {
                    $p = Product::find($sub['product_id']);
                    $this->items[$i]['products'][$j]['normal'] = $p
                        ? $this->getPrice($p, $sub['duration_type'], (int) $sub['duration_value'])
                        : 0;
                }
                $dibagi = ItemPaket::bagiHarga(array_values($this->items[$i]['products']), $harga);
                foreach (array_keys($this->items[$i]['products']) as $urutan => $j) {
                    $this->items[$i]['products'][$j]['distributed'] = $dibagi[$urutan]['distributed'];
                }
                $this->items[$i]['subtotal'] = $harga;

                continue;
            }

            // Produk satuan
            if (empty($item['product_id'])) {
                $this->items[$i]['price'] = 0;
                $this->items[$i]['subtotal'] = 0;

                continue;
            }
            $product = Product::find($item['product_id']);
            if (! $product) {
                continue;
            }

            $price = $this->getPrice($product, $item['duration_type'], (int) $item['duration_value']);
            $this->items[$i]['price'] = $price;
            $this->items[$i]['subtotal'] = $price * (int) $item['quantity'];
        }

        // Subtotal penuh untuk total akhir. Produk satuan MAUPUN paket ikut
        // masuk promo cart, sama seperti keranjang publik, supaya angka yang
        // dilihat admin sama dengan yang dibayar pembeli.
        $fullSubtotal = 0;
        $promoCart = [];
        foreach ($this->items as $item) {
            if (($item['type'] ?? 'product') === 'bundle') {
                $fullSubtotal += (int) ($item['subtotal'] ?? 0);

                // Paket IKUT dihitung promo, sama seperti di publik. Dulu
                // dikecualikan karena harga paket dianggap sudah diskon; aturan
                // itu berubah — potongan promo dihitung dari harga awal.
                $promoCart[] = [
                    'product_id' => $item['bundling_id'],
                    'type' => 'bundling',
                    'harga_awal' => (int) ($item['harga_awal'] ?? 0),
                    'price' => (int) ($item['subtotal'] ?? 0),
                    'quantity' => 1,
                    'subtotal' => (int) ($item['subtotal'] ?? 0),
                ];

                continue;
            }
            if (empty($item['product_id'])) {
                continue;
            }
            $fullSubtotal += (int) $item['subtotal'];
            $promoCart[] = [
                'product_id' => $item['product_id'],
                'price' => $item['price'],
                'quantity' => (int) $item['quantity'],
                'subtotal' => $item['subtotal'],
            ];
        }

        $this->subtotal = $fullSubtotal;

        if ($fullSubtotal <= 0) {
            $this->resetTotals();

            return;
        }

        // Flash sale / auto promo berlaku untuk produk satuan dan paket.
        // Kode promo manual yang diketik admin: berlaku atas subtotal PENUH,
        // termasuk item paket — kalau tidak, kode tervalidasi "valid" tapi tidak
        // memotong apa pun saat pesanan isinya cuma paket.
        $this->promoDiscount = 0;
        $this->appliedPromos = [];
        $kodePromoDipakai = $this->promoValid ? $this->kodePromo : null;
        if (! empty($promoCart) || $kodePromoDipakai) {
            $result = $this->promoService->calculateDiscount(
                $promoCart,
                $this->foundCustomer,
                $kodePromoDipakai,
                false, // referral dihitung terpisah di bawah (atas subtotal penuh)
                false,
                $fullSubtotal // basis kode promo manual = subtotal penuh (incl. paket)
            );
            $this->promoDiscount = $result['promo_discount'];
            $this->appliedPromos = $result['applied_promos'];
        }

        // Referral (flat 2000) berlaku atas seluruh order, kecuali ada promo yang melarang stacking
        $this->referralDiscount = 0;
        if ($this->referralValid) {
            $blocked = false;
            foreach ($this->appliedPromos as $pd) {
                $promo = Promo::find($pd['promo_id'] ?? null);
                if ($promo && ! $promo->can_stack_with_referral) {
                    $blocked = true;
                    break;
                }
            }
            $this->referralDiscount = $blocked ? 0 : (int) min(2000, $this->subtotal);
        }

        $tempTotal = $this->subtotal - $this->promoDiscount - $this->referralDiscount;

        // Sama dgn checkout publik: promo yang melarang penggabungan dgn poin
        // membatalkan pemakaian poin.
        if ($this->usePoints && $this->pointsValue > 0
            && $this->promoService->poinBolehDipakai($this->appliedPromos)) {
            $this->pointsDiscount = min($this->pointsValue, max(0, $tempTotal));
        } else {
            $this->pointsDiscount = 0;
        }

        $this->totalDiscount = $this->promoDiscount + $this->referralDiscount + $this->pointsDiscount;
        $netTotal = max(0, $this->subtotal - $this->totalDiscount);

        if ($netTotal > 0) {
            if ($this->uniqueCode === 0) {
                $this->uniqueCode = rand(500, 999);
            }
            $this->finalTotal = $netTotal + $this->uniqueCode;
        } else {
            $this->uniqueCode = 0;
            $this->finalTotal = 0;
        }
    }

    private function resetTotals()
    {
        $this->promoDiscount = 0;
        $this->referralDiscount = 0;
        $this->pointsDiscount = 0;
        $this->totalDiscount = 0;
        $this->uniqueCode = 0;
        $this->finalTotal = 0;
        $this->appliedPromos = [];
    }

    // ===================== PROMO =====================
    public function applyPromo()
    {
        $this->promoValid = false;
        $this->promoMessage = '';

        if (empty($this->kodePromo)) {
            $this->promoMessage = 'Masukkan kode promo';

            return;
        }

        $result = $this->promoService->validateKodePromo(
            trim($this->kodePromo),
            $this->foundCustomer,
            $this->subtotal
        );

        if ($result['valid'] ?? false) {
            $this->promoValid = true;
            $this->promoMessage = '✓ '.($result['message'] ?? 'Kode promo dipakai');
        } else {
            $this->promoMessage = $result['message'] ?? 'Kode promo tidak valid';
        }

        $this->calculateTotals();
    }

    public function removePromo()
    {
        $this->kodePromo = '';
        $this->promoValid = false;
        $this->promoMessage = '';
        $this->calculateTotals();
    }

    // ===================== REFERRAL =====================
    public function checkReferralCode()
    {
        $this->referralValid = false;
        $this->referralMessage = '';
        $this->referrerId = null;

        if (empty($this->referralCode)) {
            $this->referralMessage = 'Masukkan kode referral';

            return;
        }

        $this->referralCode = strtoupper(trim($this->referralCode));

        if (! preg_match('/^PDW_\d{4}$/', $this->referralCode)) {
            $this->referralMessage = 'Format tidak valid (contoh: PDW_1234).';

            return;
        }

        $referrer = Customer::where('kode_ref', $this->referralCode)
            ->where('status_member', 'active')
            ->first();

        if (! $referrer) {
            $this->referralMessage = 'Kode referral tidak ditemukan / tidak aktif';

            return;
        }

        if (! $this->showReferralInput) {
            $this->referralMessage = 'Referral hanya untuk pembelian pertama';

            return;
        }

        $this->referralValid = true;
        $this->referrerId = $referrer->id;
        $this->referralMessage = '✓ Valid! Direferensikan oleh '.$referrer->nama;
        $this->calculateTotals();
    }

    public function removeReferral()
    {
        $this->referralCode = '';
        $this->referralValid = false;
        $this->referralMessage = '';
        $this->referrerId = null;
        $this->calculateTotals();
    }

    // ===================== POINTS =====================
    public function updatedUsePoints()
    {
        $this->calculateTotals();
    }

    // ===================== SAVE =====================
    private function generateOrderNumber(): string
    {
        // Urutan PER-HARI, konsisten dengan checkout customer (CheckoutPage).
        // Dulu memakai Order::count()+1 (hitungan GLOBAL sepanjang masa) → nomor
        // melompat (mis. customer 0001 tapi admin 0037 di hari sama) DAN tanpa
        // penjaga keunikan sehingga berisiko tabrakan nomor.
        $date = now()->format('Ymd');
        $prefix = 'INV-'.$date.'-';

        $last = Order::where('order_number', 'like', $prefix.'%')
            ->orderByDesc('order_number')
            ->value('order_number');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        do {
            $number = $prefix.str_pad($next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    public function save()
    {
        // Buang baris produk kosong (mis. baris default) agar tidak menghalangi
        // pemesanan paket bundling saja.
        $this->items = array_values(array_filter($this->items, function ($item) {
            return ($item['type'] ?? 'product') === 'bundle' || ! empty($item['product_id']);
        }));

        $this->validate([
            'no_hp' => 'required|string|max:20',
            'nama' => 'required|string|max:100',
            'email' => 'nullable|email|max:140',
            'payment_method' => 'required|in:transfer,qris_statis,qris_dinamis',
            'items' => 'required|array|min:1',
        ], [
            'items.required' => 'Tambahkan minimal 1 produk atau paket bundling.',
            'items.min' => 'Tambahkan minimal 1 produk atau paket bundling.',
        ], [
            'no_hp' => 'nomor HP',
            'payment_method' => 'metode pembayaran',
        ]);

        $this->calculateTotals();

        // Transfer & QRIS statis = pembayaran manual -> WAJIB unggah bukti dulu
        // (lewat popup) sebelum pesanan dibuat & masuk ke detail.
        if (in_array($this->payment_method, ['transfer', 'qris_statis'], true) && ! $this->bukti) {
            $this->showBuktiModal = true;

            return;
        }

        return $this->persistAndRedirect();
    }

    /** Konfirmasi dari popup bukti: validasi bukti lalu simpan pesanan. */
    public function konfirmasiBukti()
    {
        $this->validate(
            ['bukti' => 'required|image|max:4096'],
            ['bukti.required' => 'Bukti pembayaran wajib diunggah.', 'bukti.image' => 'Berkas harus gambar.', 'bukti.max' => 'Ukuran maksimal 4 MB.'],
            ['bukti' => 'bukti pembayaran']
        );

        return $this->persistAndRedirect();
    }

    /**
     * Simpan pesanan transfer / QRIS statis sebagai DRAFT, tanpa bukti bayar.
     *
     * Alasannya dari kerja sehari-hari admin: pesanan sudah selesai disusun dan
     * totalnya sudah dihitung, tapi pelanggan belum mentransfer. Sebelum ini
     * admin terpaksa menunggu di layar itu — karena bukti WAJIB diunggah sebelum
     * pesanan boleh dibuat — atau membatalkan lalu mengetik ulang semuanya nanti.
     *
     * Sekarang pesanannya diparkir di tab Draft, admin bebas mengerjakan hal
     * lain, dan begitu pelanggan membayar tinggal dibuka lagi untuk mengunggah
     * bukti. Alur QRIS dinamis sudah lama punya "Simpan ke Draft"; ini
     * menyamakan perlakuan untuk dua metode manual.
     */
    public function simpanDraft()
    {
        return $this->persistAndRedirect(draft: true);
    }

    /**
     * @param  bool  $draft  true = parkir sebagai draft (tanpa bukti, belum masuk
     *                       daftar pesanan aktif); false = alur lama apa adanya.
     */
    protected function persistAndRedirect(bool $draft = false)
    {
        /*
         | Email yang sudah dipakai pelanggan LAIN dihadang di sini, bukan di
         | kunci unik basis data.
         |
         | Email unik antar pelanggan, sementara pelanggan dikenali lewat
         | nomornya. Email milik orang lain karena itu MEMANG harus ditolak —
         | yang tidak boleh adalah cara menolaknya: tanpa ini admin disuguhi
         | seluruh kalimat SQLSTATE berikut isi barisnya, dan tidak satu pun
         | katanya memberi tahu apa yang harus ia lakukan.
         |
         | Nomornya dibandingkan lewat INTI-nya, bukan apa adanya: "081…" dan
         | "+6281…" orang yang sama, dan perbandingan harfiah akan menuduh
         | pelanggan memakai email orang lain padahal itu emailnya sendiri.
         |
         | Diletakkan di persistAndRedirect(), bukan di save(): dua jalan lain
         | menuju penyimpanan — konfirmasiBukti() dan simpanDraft() — tidak
         | lewat save() sama sekali.
         |
         | Kembarannya di checkout publik: CheckoutPage::checkout().
         */
        if ($this->email) {
            $pemilikEmail = Customer::where('email', $this->email)->first();

            if ($pemilikEmail && ! Customer::nomorSama($pemilikEmail->no_hp, $this->no_hp)) {
                $this->showBuktiModal = false;
                $this->addError('email', 'Email ini sudah terdaftar atas nomor HP lain. Pakai email lain, atau isi nomor HP yang terdaftar dengan email ini.');

                return;
            }
        }

        // Simpan file bukti (untuk transfer / qris_statis).
        $buktiPath = null;
        if ($this->bukti) {
            // Disk PRIVAT: bukti bayar memuat data rekening customer.
            $buktiPath = $this->bukti->store('bukti_pembayaran', 'local');
        }

        DB::beginTransaction();
        try {
            // Dicari lewat SEMUA varian nomornya, bukan cocok persis: pelanggan
            // lama bernomor "08…" ketemu saat dicari tapi dulu digandakan saat
            // disimpan, lalu gagal di kunci unik email.
            $customer = Customer::simpanDariNoHp(
                $this->no_hp,
                ['nama' => $this->nama, 'email' => $this->email ?: null]
            );

            /*
             | Poin diperiksa ULANG di sini, sesudah pelanggannya dipastikan.
             |
             | Tanpa ini ada lubang yang tidak berbunyi: pesanan DIBUAT dengan
             | total yang sudah dipotong poin, lalu pemotongan poinnya dilewati
             | karena syaratnya tidak lagi terpenuhi. Diskonnya nyata, poinnya
             | tidak pernah keluar, dan toko menanggung selisihnya tanpa satu
             | pun baris yang menyebutkannya.
             |
             | Keadaan yang memicunya bukan karangan: borang yang ditinggalkan
             | terbuka melewati pergantian tahun. Poin di layar masih tahun
             | lalu, poin sebenarnya sudah hangus.
             |
             | Dibatalkan, bukan diam-diam digratiskan: totalnya dihitung ulang
             | tanpa poin lalu admin diberi tahu, supaya yang ditagih ke
             | pelanggan tetap angka yang benar.
             */
            if ($this->usePoints && $this->nilaiPoin($customer) <= 0) {
                DB::rollBack();

                $this->usePoints = false;
                $this->showBuktiModal = false;
                $this->calculateTotals();

                $this->dispatch('swal-error', message: 'Poin pelanggan ini sudah hangus di pergantian tahun, jadi potongannya dibatalkan. Totalnya sudah dihitung ulang — silakan periksa lalu simpan lagi.');

                return;
            }

            $canUseReferral = $this->referralValid && $this->referrerId
                && ! $customer->hasTransactions();

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'customer_id' => $customer->id,
                'subtotal' => $this->subtotal,
                'total' => $this->finalTotal,
                'unique_code' => $this->uniqueCode,
                'status' => $draft ? 'draft' : 'pending',
                'payment_method' => $this->payment_method,
                'bukti_pembayaran' => $buktiPath,
                'customer_notes' => $this->customer_notes,
                'used_points' => $this->usePoints,
                'points_discount' => $this->pointsDiscount,
                'points_calculated' => false,
                'promo_discount' => $this->promoDiscount,
                'referral_discount' => $this->referralDiscount,
                'total_discount' => $this->totalDiscount,
                'applied_promos' => $this->appliedPromos,
                'referral_code' => $canUseReferral ? $this->referralCode : null,
                'referrer_id' => $canUseReferral ? $this->referrerId : null,
            ]);

            /*
             | Poin dipotong SESUDAH pesanannya ada, supaya baris riwayat poin
             | bisa menyebut nomor pesanannya. Masih dalam transaksi yang sama.
             |
             | Dipotong SENILAI DISKON YANG DIPAKAI saja, sama seperti checkout
             | publik. Sebelumnya usePoints() dipanggil tanpa nilai, yang
             | berarti SELURUH poin pelanggan dinolkan berapa pun diskonnya:
             | pesanan mencatat potongan Rp 5.000 (10 poin) sementara riwayat
             | mencatat 40 poin keluar. Dua layar yang semestinya menerangkan
             | hal yang sama justru saling membantah, dan pelanggan kehilangan
             | poin yang tidak pernah mereka belanjakan.
             */
            if ($this->usePoints && $customer->status_member === 'active' && $customer->point > 0) {
                $customer->usePoints((int) $this->pointsDiscount, $order->id);
            }

            foreach ($this->items as $item) {
                // Paket bundling → pecah jadi 1 order item per produk
                if (($item['type'] ?? 'product') === 'bundle') {
                    foreach ($item['products'] as $sub) {
                        $product = Product::findOrFail($sub['product_id']);
                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_id' => $product->id,
                            'product_name' => ItemPaket::namaItem($item['bundling_name'], $product->nama_akun),
                            'product_description' => $product->deskripsi ?? null,
                            'product_image' => $product->image ?? null,
                            'duration_type' => $sub['duration_type'],
                            'duration_value' => $sub['duration_value'],
                            'price' => $sub['distributed'] ?? 0,
                            'quantity' => 1,
                            'subtotal' => $sub['distributed'] ?? 0,
                        ]);
                    }

                    continue;
                }

                if (empty($item['product_id'])) {
                    continue;
                }
                $product = Product::findOrFail($item['product_id']);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->nama_akun,
                    'product_description' => $product->deskripsi ?? null,
                    'product_image' => $product->image ?? null,
                    'duration_type' => $item['duration_type'],
                    'duration_value' => $item['duration_value'],
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            // Perpanjangan: tautkan akun lama ke item baru dengan produk yang sama
            // (atau item pertama bila produknya diganti admin).
            if ($this->perpanjangDariId && ($lama = OrderItem::find($this->perpanjangDariId))) {
                $baru = $order->items()->where('product_id', $lama->product_id)->first() ?? $order->items()->first();
                if ($baru) {
                    $lama->update(['diperpanjang_oleh_item_id' => $baru->id]);
                }
            }

            foreach ($this->appliedPromos as $promoData) {
                if (empty($promoData['promo_id'])) {
                    continue;
                }
                // Penjaga kuota — sama dgn checkout publik: kunci baris promo agar
                // slot terakhir tidak bisa direbut dua pesanan sekaligus. Promo
                // tanpa kuota (NULL) tidak dikunci, jadi alur lama tidak berubah.
                $promo = Promo::find($promoData['promo_id']);
                if ($promo && $promo->kuota !== null) {
                    $promo = Promo::whereKey($promo->id)->lockForUpdate()->first();

                    if ($promo->kuotaHabis()) {
                        throw new \RuntimeException(
                            'Kuota promo "'.$promo->nama_promo.'" sudah habis.'
                        );
                    }
                }

                $order->promos()->attach($promoData['promo_id'], [
                    'id' => (string) Str::uuid(),
                    'kode_promo' => $promoData['kode_promo'] ?? null,
                    'tipe_diskon' => $promoData['tipe_diskon'] ?? null,
                    'nilai_diskon' => $promoData['nilai_diskon'] ?? 0,
                    'jumlah_diskon' => $promoData['jumlah_diskon'] ?? 0,
                ]);
                if ($promo) {
                    $promo->incrementUsage($promoData['jumlah_diskon'] ?? 0);
                }
            }

            DB::commit();

            // Draft transfer/QRIS statis: belum ada bukti, jadi JANGAN dibawa ke
            // detail pesanan — di sana admin akan mengira pesanan ini sudah siap
            // diproses. Kembalikan ke daftar, langsung pada tab Draft.
            if ($draft) {
                session()->flash('successCreated', 'Pesanan disimpan sebagai draft. Buka lagi dari tab Draft untuk mengunggah bukti setelah pelanggan membayar.');

                // Nama parameternya HARUS 'activeTab' — itu yang didaftarkan
                // OrderList di $queryString. 'tab' akan diabaikan diam-diam dan
                // admin mendarat di tab "Semua", bukan di draft yang baru dibuat.
                return redirect()->route('admin.pesanantoko.index', ['activeTab' => 'draft']);
            }

            // QRIS Dinamis → layar QR (generate, countdown, share WA, draft)
            if ($this->payment_method === 'qris_dinamis') {
                return redirect()->route('admin.pesanantoko.qris', $order);
            }

            session()->flash('successCreated', 'Pesanan berhasil dibuat! Silakan proses tiap akun (data akun, bonus, ebook) dari halaman detail.');

            return redirect()->route('admin.pesanantoko.detail', $order);
        } catch (\Exception $e) {
            DB::rollBack();
            $this->showBuktiModal = false;

            // Lolos pemeriksaan di atas tetapi tetap bentrok — mis. dua admin
            // menyimpan berbarengan. Tetap kalimat, bukan SQL mentah.
            if (str_contains($e->getMessage(), 'customers_email_unique')) {
                $this->addError('email', 'Email ini sudah terdaftar atas nomor HP lain. Pakai email lain, atau isi nomor HP yang terdaftar dengan email ini.');

                return;
            }

            $this->dispatch('swal-error', message: 'Gagal membuat pesanan: '.$e->getMessage());
        }
    }

    #[Layout('layouts.app')]
    public function render()
    {
        return view('livewire.pages.admin.order.order-form', [
            'products' => Product::orderBy('nama_akun')->get(),
            // Ikut jadwal juga: paket yang sudah lewat tanggalnya tidak lagi muncul di
            // pilihan admin, supaya tidak ada pesanan baru memakai paket kedaluwarsa.
            'bundlings' => ProductBundlings::tayang()->orderBy('nama_paket')->get(),
        ]);
    }
}
