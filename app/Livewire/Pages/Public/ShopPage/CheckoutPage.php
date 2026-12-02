<?php

namespace App\Livewire\Pages\Public\ShopPage;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Promo;
use App\Services\PromoService;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

class CheckoutPage extends Component
{
    #[Validate('required')]
    public $no_hp = '';

    #[Validate('required|string|max:255')]
    public $nama = '';

    #[Validate('required|email|max:255')]
    public $email = '';

    public $customer_notes = '';

    public $isLoadingCustomer = false;

    public $customerFound = false;

    public $foundCustomer = null;

    public $cart = [];

    public $subtotal = 0;

    // Points
    public $showPointsOption = false;

    public $usePoints = false;

    public $availablePoints = 0;

    public $pointsValue = 0;

    public $pointsExpireLabel = '';

    public $pointsDiscount = 0;

    // Nama promo terpasang yang melarang penggabungan — null bila tidak ada.
    // Dipakai view utk menonaktifkan input & menjelaskan alasannya ke pembeli.
    public $promoBlokirGabung = null;

    public $promoBlokirReferral = null;

    public $promoBlokirPoin = null;

    // Promo
    public $kodePromo = '';

    public $promoValid = false;

    public $promoMessage = '';

    public $isCheckingPromo = false;

    public $promoDiscount = 0;

    public $appliedPromos = [];

    // Referral
    public $referralCode = '';

    public $referralValid = false;

    public $referralMessage = '';

    public $referrerId = null;

    public $showReferralInput = false;

    public $isCheckingReferral = false;

    public $referralDiscount = 0;

    // unik kode
    public $uniqueCode = 0;

    // Total
    public $totalDiscount = 0;

    public $finalTotal = 0;

    protected PromoService $promoService;

    public function boot(PromoService $promoService)
    {
        $this->promoService = $promoService;
    }

    public function mount()
    {
        $this->cart = $this->keranjangDariSesi();

        if (empty($this->cart)) {
            session()->flash('error', 'Keranjang Anda kosong');

            return redirect()->route('shop.index');
        }

        $this->calculateTotal();
    }

    /**
     * Keranjang dari SESI, sudah dinormalkan.
     *
     * Dipakai mount() DAN checkout(). $this->cart adalah properti publik
     * Livewire: isinya ikut bolak-balik ke peramban dan apa pun yang kembali
     * dari sana dipercaya begitu saja. Harga yang ditagih tidak boleh
     * bersumber dari situ — sesi dipegang server dan tidak bisa disentuh
     * pembeli.
     */
    private function keranjangDariSesi(): array
    {
        $cart = session()->get('cart', []);

        // Baris paket disetel ulang mengikuti promo yang berlaku sekarang.
        $cart = \App\Support\HargaPaket::selaraskanKeranjang($cart);

        // Akun digital: setiap baris selalu 1 item — samakan dengan keranjang
        // agar sesi lama yang sempat menumpuk jumlah tidak menggelembungkan subtotal.
        foreach ($cart as $key => $item) {
            $cart[$key]['quantity'] = 1;
            $cart[$key]['subtotal'] = (int) ($item['price'] ?? $item['subtotal'] ?? 0);
        }

        session()->put('cart', $cart);

        return $cart;
    }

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

    public function updatedNoHp($value)
    {
        $this->no_hp = $this->formatIndonesianPhone($value);
        if (strlen($value) >= 10) {
            $this->searchCustomer();
        } else {
            $this->resetCustomerData();
        }
    }

    public function updatedEmail()
    {
        $this->checkReferralEligibility();
        $this->calculateTotal();
    }

    public function updatedUsePoints()
    {
        $this->calculateTotal();
    }

    public function updatedKodePromo()
    {
        $this->promoValid = false;
        $this->promoMessage = '';
        $this->calculateTotal();
    }

    public function updatedReferralCode()
    {
        $this->referralValid = false;
        $this->referralMessage = '';
        $this->referrerId = null;
    }

    public function searchCustomer()
    {
        $this->isLoadingCustomer = true;

        // Semua varian nomornya, bukan cocok persis: pelanggan lama bernomor
        // "08…" jika tidak ketemu di sini akan tampak seperti pembeli baru —
        // nama tidak terisi otomatis dan POINNYA tidak muncul sama sekali.
        $customer = Customer::cariDariNoHp($this->no_hp);

        if ($customer) {
            // Pastikan poin tahun lalu sudah kadaluarsa sebelum ditampilkan.
            $customer->applyYearlyExpiry();

            $this->foundCustomer = $customer;
            $this->nama = $customer->nama;
            $this->email = $customer->email;
            $this->customerFound = true;

            $this->checkReferralEligibility();

            if ($customer->status_member === 'active' && $customer->point > 0) {
                $this->showPointsOption = true;
                $this->availablePoints = $customer->point;
                $this->pointsValue = $customer->getPointValue();
                $this->pointsExpireLabel = $customer->pointsExpireLabel();
            } else {
                $this->showPointsOption = false;
                $this->usePoints = false;
                $this->pointsExpireLabel = '';
            }

            session()->flash('info', 'Data pelanggan ditemukan dan diisi otomatis');
        } else {
            $this->resetCustomerData();
            $this->showReferralInput = true;
        }

        $this->isLoadingCustomer = false;
        $this->calculateTotal();
    }

    public function checkPromo()
    {
        $this->isCheckingPromo = true;
        $this->promoValid = false;
        $this->promoMessage = '';

        if (empty($this->kodePromo)) {
            $this->promoMessage = 'Silakan masukkan kode promo';
            $this->isCheckingPromo = false;

            return;
        }

        // Batasi percobaan agar kode tidak bisa ditebak (brute-force). Tidak mengubah
        // logika validasi/perhitungan — hanya menahan bila terlalu sering mencoba.
        $rlKey = 'promo-check:'.request()->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($rlKey, 8)) {
            $this->isCheckingPromo = false;
            $this->promoMessage = 'Terlalu banyak percobaan. Coba lagi dalam '.\Illuminate\Support\Facades\RateLimiter::availableIn($rlKey).' detik.';

            return;
        }
        \Illuminate\Support\Facades\RateLimiter::hit($rlKey, 60);

        $customer = $this->foundCustomer;
        $result = $this->promoService->validateKodePromo(
            $this->kodePromo,
            $customer,
            $this->subtotal
        );

        if ($result['valid']) {
            $this->promoValid = true;
            $this->promoMessage = $result['message'];
            $this->calculateTotal();
        } else {
            $this->promoMessage = $result['message'];
        }

        $this->isCheckingPromo = false;
    }

    public function removePromo()
    {
        $this->kodePromo = '';
        $this->promoValid = false;
        $this->promoMessage = '';
        $this->calculateTotal();
    }

    private function checkReferralEligibility()
    {
        $this->showReferralInput = false;
        $this->referralCode = '';
        $this->referralValid = false;
        $this->referralMessage = '';
        $this->referrerId = null;

        if (! $this->no_hp || ! $this->email) {
            return;
        }

        $existingCustomer = Customer::where(function ($query) {
            $query->where('no_hp', $this->no_hp)
                ->orWhere('email', $this->email);
        })->first();

        if ($existingCustomer) {
            if ($existingCustomer->status_member === 'active') {
                $this->showReferralInput = false;

                return;
            }

            if ($existingCustomer->hasTransactions()) {
                $this->showReferralInput = false;

                return;
            }

            $this->showReferralInput = true;
        } else {
            $this->showReferralInput = true;
        }
    }

    public function checkReferralCode()
    {
        $this->isCheckingReferral = true;
        $this->referralValid = false;
        $this->referralMessage = '';
        $this->referrerId = null;

        if (empty($this->referralCode)) {
            $this->referralMessage = 'Silakan masukkan kode referral';
            $this->isCheckingReferral = false;

            return;
        }

        $this->referralCode = strtoupper(trim($this->referralCode));

        if (! preg_match('/^PDW_\d{4}$/', $this->referralCode)) {
            $this->referralMessage = 'Format kode referral tidak valid.';
            $this->isCheckingReferral = false;

            return;
        }

        // Batasi percobaan agar kode referral tidak bisa ditebak (brute-force).
        $rlKey = 'referral-check:'.request()->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($rlKey, 8)) {
            $this->isCheckingReferral = false;
            $this->referralMessage = 'Terlalu banyak percobaan. Coba lagi dalam '.\Illuminate\Support\Facades\RateLimiter::availableIn($rlKey).' detik.';

            return;
        }
        \Illuminate\Support\Facades\RateLimiter::hit($rlKey, 60);

        $referrer = Customer::where('kode_ref', $this->referralCode)
            ->where('status_member', 'active')
            ->first();

        if (! $referrer) {
            $this->referralMessage = 'Kode referral tidak ditemukan atau sudah tidak aktif';
            $this->isCheckingReferral = false;

            return;
        }

        if (! $this->showReferralInput) {
            $this->referralMessage = 'Anda tidak bisa menggunakan kode referral';
            $this->isCheckingReferral = false;

            return;
        }

        $existingCustomer = Customer::where(function ($query) {
            $query->where('no_hp', $this->no_hp)
                ->orWhere('email', $this->email);
        })->first();

        if ($existingCustomer && $existingCustomer->hasTransactions()) {
            $this->referralMessage = 'Kode referral hanya berlaku untuk pembelian pertama';
            $this->showReferralInput = false;
            $this->isCheckingReferral = false;

            return;
        }

        $this->referralValid = true;
        $this->referrerId = $referrer->id;
        $this->referralMessage = '✓ Kode referral valid! Direferensikan oleh '.$referrer->nama;

        $this->isCheckingReferral = false;
        $this->calculateTotal();
    }

    private function resetCustomerData()
    {
        $this->nama = '';
        $this->email = '';
        $this->customerFound = false;
        $this->foundCustomer = null;
        $this->showPointsOption = false;
        $this->usePoints = false;
        $this->availablePoints = 0;
        $this->pointsValue = 0;

        $this->showReferralInput = false;
        $this->referralCode = '';
        $this->referralValid = false;
        $this->referralMessage = '';
        $this->referrerId = null;
    }

    private function calculateTotal()
    {
        $this->subtotal = array_sum(array_column($this->cart, 'subtotal'));

        $promoResult = $this->promoService->calculateDiscount(
            $this->cart,
            $this->foundCustomer,
            $this->promoValid ? $this->kodePromo : null,
            $this->referralValid,
            false
        );

        $this->promoDiscount = $promoResult['promo_discount'];
        $this->referralDiscount = $promoResult['referral_discount'];
        $this->appliedPromos = $promoResult['applied_promos'];

        $tempTotal = $this->subtotal - $this->promoDiscount - $this->referralDiscount;

        // Promo terpasang bisa melarang penggabungan. Nama promo pelarangnya
        // disimpan supaya UI bisa menonaktifkan input SEKALIGUS menyebut alasannya
        // — kalau cuma diam-diam tidak berlaku, pembeli awam akan mengira bisa.
        $this->promoBlokirGabung = $this->promoService->promoPelarang($this->appliedPromos, 'can_stack_with_other');
        $this->promoBlokirReferral = $this->promoService->promoPelarang($this->appliedPromos, 'can_stack_with_referral');
        $this->promoBlokirPoin = $this->promoService->promoPelarang($this->appliedPromos, 'can_stack_with_points');

        if ($this->usePoints && $this->pointsValue > 0 && ! $this->promoBlokirPoin) {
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

    /**
     * Simpan keranjang tertinggal (email + isi keranjang) untuk reminder.
     * Terisolasi & try/catch — TIDAK memengaruhi perhitungan/alur checkout.
     */
    public function saveAbandonedCart($email = null): void
    {
        try {
            $email = trim((string) $email);
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return;
            }
            $cart = session()->get('cart', []);
            if (empty($cart)) {
                return;
            }
            // Batasi agar tidak bisa dipakai spam email ke alamat sembarangan.
            $rlKey = 'abandoned-cart:'.request()->ip();
            if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($rlKey, 12)) {
                return;
            }
            \Illuminate\Support\Facades\RateLimiter::hit($rlKey, 300);
            \App\Models\AbandonedCart::updateOrCreate(
                ['email' => $email],
                [
                    'items' => array_values(array_map(fn ($i) => [
                        'name' => $i['product_name'] ?? '',
                        'qty' => (int) ($i['quantity'] ?? 1),
                    ], $cart)),
                    'total' => (int) array_sum(array_column($cart, 'subtotal')),
                    'recovered_at' => null,
                    'reminded_at' => null,
                ]
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Keranjang memuat produk KREDIT (mis. kredit Gamma AI)?
     *
     * Kredit tidak dikirim sebagai akun baru — admin mengisikannya ke akun yang
     * SUDAH dipakai pembeli. Tanpa alamat akun itu pesanan tidak bisa
     * dikerjakan, jadi kolom Catatan berubah wajib khusus untuk pesanan ini.
     */
    public function adaKredit(): bool
    {
        return collect($this->cart)->contains(fn ($i) => ($i['duration_type'] ?? '') === 'kredit');
    }

    /**
     * Hitung ulang SELURUH uang dari sumber yang dipegang server.
     *
     * CATATAN: ini BUKAN sebab potongan tak berinci di INV-20260901-0001 —
     * sebab itu kolom poin yang tidak terdaftar di Order::$fillable, lihat
     * keterangannya di app/Models/Order.php. Yang ditutup di sini cacat
     * terpisah yang ditemukan saat menelusurinya.
     *
     * subtotal, totalDiscount, promoDiscount, pointsDiscount, finalTotal,
     * uniqueCode, cart, promoValid, referralValid — semuanya properti PUBLIK
     * Livewire. Artinya dikirim ke peramban setiap permintaan dan dipercaya
     * begitu saja saat kembali. calculateTotal() dipanggil dari sembilan
     * tempat, tapi TIDAK PERNAH dari checkout(): yang tersimpan adalah angka
     * yang terakhir dipegang peramban, bukan hasil hitungan server.
     *
     * Itu persis bentuk kejadian di Orcha — kursi Rp 5,5 juta terbeli
     * Rp 2.039 karena harga dari peramban dipakai apa adanya.
     *
     * Jadi di sini tiap masukan diambil ulang: keranjang dari sesi, pelanggan
     * dan poinnya dari basis data, kode promo & referral divalidasi lagi.
     * Sesudah ini total_discount PASTI sama dengan jumlah komponennya, sebab
     * ketiganya lahir dari satu perhitungan yang sama.
     */
    private function hitungUlangDiServer(): void
    {
        $this->cart = $this->keranjangDariSesi();

        // Pelanggan dibaca ulang: saldo poinnya bisa berubah di sela — dipakai
        // di tab lain, atau hangus karena ganti tahun.
        // Nomornya dicocokkan lewat semua variannya; email tetap jadi cadangan
        // bila nomornya berganti. Tanpa pencocokan varian, pelanggan lama
        // bernomor "08…" terbaca sebagai bukan-member di sini dan POINNYA
        // diabaikan tepat pada saat pesanan disimpan.
        $pelanggan = Customer::cariDariNoHp($this->no_hp)
            ?? Customer::where('email', $this->email)->first();

        $this->foundCustomer = $pelanggan;

        if ($pelanggan) {
            $pelanggan->applyYearlyExpiry();
        }

        if ($pelanggan && $pelanggan->status_member === 'active' && $pelanggan->point > 0) {
            $this->availablePoints = $pelanggan->point;
            $this->pointsValue = $pelanggan->getPointValue();
        } else {
            // Tidak berhak memakai poin -> permintaannya diabaikan, bukan
            // dipercaya dari peramban.
            $this->availablePoints = 0;
            $this->pointsValue = 0;
            $this->usePoints = false;
        }

        $subtotal = array_sum(array_column($this->cart, 'subtotal'));

        // Kode promo divalidasi LAGI: bisa kedaluwarsa atau kuotanya habis
        // selagi pembeli mengisi borang.
        $this->promoValid = filled($this->kodePromo)
            && (bool) ($this->promoService->validateKodePromo(
                $this->kodePromo,
                $pelanggan,
                $subtotal
            )['valid'] ?? false);

        // Referral: hanya berlaku untuk pembelian PERTAMA, dan perujuknya
        // harus masih aktif.
        $perujuk = null;

        if (filled($this->referralCode)) {
            $perujuk = Customer::where('kode_ref', strtoupper(trim($this->referralCode)))
                ->where('status_member', 'active')
                ->first();
        }

        $this->referralValid = (bool) $perujuk
            && (! $pelanggan || ! $pelanggan->hasTransactions());
        $this->referrerId = $this->referralValid ? $perujuk->id : null;

        /*
         | Kode unik dijaga di rentangnya sendiri (500–999). Angkanya ikut
         | ditagihkan, jadi nilai dari peramban yang di luar rentang —
         | termasuk 0, yang membuat tagihan tidak bisa dicocokkan dengan
         | mutasi bank — diganti dengan yang baru oleh calculateTotal().
         */
        if ($this->uniqueCode < 500 || $this->uniqueCode > 999) {
            $this->uniqueCode = 0;
        }

        $this->calculateTotal();
    }

    public function checkout()
    {
        $this->validate();

        if (empty($this->cart)) {
            session()->flash('error', 'Keranjang Anda kosong');

            return redirect()->route('shop.index');
        }

        if ($this->adaKredit() && blank(trim((string) $this->customer_notes))) {
            $this->addError('customer_notes', 'Tulis email akun yang akan diisi kreditnya — tanpa itu admin tidak tahu ke akun mana kredit dikirim.');

            return;
        }

        // Layanan bisa dijeda admin SETELAH barangnya masuk keranjang — mis.
        // penyedia pengecekan tiba-tiba perbaikan. Diperiksa lagi di sini,
        // bukan hanya saat menambah ke keranjang, supaya keranjang lama tidak
        // menerobos. Ini juga pengaman terakhir bila tombolnya dilewati.
        if ($jeda = $this->layananDijedaDiKeranjang()) {
            // Lewat event, BUKAN session()->flash: halaman checkout tidak
            // menampilkan flash 'error' sama sekali, sehingga pembeli hanya
            // akan melihat tombol Bayar yang seolah tidak bereaksi.
            $this->dispatch('cart-error', message: $jeda);

            return;
        }

        // Email UNIQUE antar pelanggan. Pelanggan dikenali via no_hp (updateOrCreate),
        // jadi bila email yang diketik sudah dipakai pelanggan LAIN (no_hp berbeda),
        // penyimpanan akan gagal diam-diam karena constraint unik — tanpa keterangan.
        // Cegah lebih awal dengan pesan jelas di kolom email.
        // Nomornya dibandingkan lewat INTI-nya, bukan apa adanya: "081400000099"
        // dan "+6281400000099" orang yang sama, tapi perbandingan biasa
        // menyatakannya berbeda — dan pelanggan lama bernomor "08…" lalu
        // dituduh memakai email orang lain padahal email dan nomornya memang
        // miliknya sendiri. Per 2 Des 2026 ada 10 pelanggan seperti itu.
        $pemilikEmail = Customer::where('email', $this->email)->first();
        if ($pemilikEmail && ! Customer::nomorSama($pemilikEmail->no_hp, $this->no_hp)) {
            $this->addError('email', 'Email ini sudah terdaftar dengan nomor HP lain. Gunakan email lain, atau isi nomor HP yang terdaftar dengan email ini.');

            return;
        }

        /*
         | SEMUA uang dihitung ulang di sini, sebelum apa pun disimpan.
         |
         | Yang disimpan di bawah tidak lagi berasal dari properti yang
         | dikirim peramban, melainkan dari perhitungan ini. Lihat
         | hitungUlangDiServer().
         */
        /*
         | Yang dibandingkan adalah harga BERSIH (subtotal − potongan), bukan
         | finalTotal. finalTotal memuat kode unik acak 500–999, dan kode itu
         | bisa terbit baru di perhitungan ulang — selisih kode unik akan
         | terbaca sebagai "harga naik" padahal harganya tidak bergerak
         | sedikit pun.
         */
        $bersihSebelum = max(0, (int) $this->subtotal - (int) $this->totalDiscount);

        $this->hitungUlangDiServer();

        $bersihSesudah = max(0, (int) $this->subtotal - (int) $this->totalDiscount);

        /*
         | Harganya NAIK sejak halaman dibuka — promo berakhir, kuotanya
         | habis, atau poinnya sudah terpakai di tempat lain.
         |
         | Menagih diam-diam lebih besar daripada yang tertera jauh lebih
         | buruk daripada cacat yang sedang ditutup ini, jadi pesanannya tidak
         | dibuat. Angka di halaman sudah diperbarui oleh perhitungan di atas,
         | sehingga pembeli melihat total yang baru dan bisa memutuskan
         | sendiri.
         |
         | Lewat event, BUKAN session()->flash: halaman checkout tidak
         | menampilkan flash 'error' sama sekali — pembeli hanya akan melihat
         | tombol Bayar yang seolah tidak bereaksi.
         */
        if ($bersihSesudah > $bersihSebelum) {
            $this->dispatch(
                'cart-error',
                message: 'Harga pesanan berubah sejak halaman ini dibuka — promo atau potongannya sudah tidak berlaku. '
                    .'Rinciannya sudah diperbarui di atas. Silakan periksa totalnya, lalu tekan Bayar lagi.'
            );

            return;
        }

        if ($this->finalTotal <= 0 && ! $this->usePoints) {
            session()->flash('error', 'Total pembayaran tidak valid');

            return;
        }

        try {
            DB::beginTransaction();

            $existingCustomer = Customer::where('no_hp', $this->no_hp)
                ->orWhere('email', $this->email)
                ->first();

            $canUseReferral = false;
            if ($this->referralCode && $this->referralValid && $this->referrerId) {
                if (! $existingCustomer || ! $existingCustomer->hasTransactions()) {
                    $canUseReferral = true;
                }
            }

            // Dicari lewat SEMUA varian nomornya, bukan cocok persis — lihat
            // Customer::simpanDariNoHp().
            $customer = Customer::simpanDariNoHp(
                $this->no_hp,
                [
                    'nama' => $this->nama,
                    'email' => $this->email,
                ]
            );

            $orderNumber = $this->generateOrderNumber();

            // Distribute all discounts to cart
            $finalCart = $this->promoService->distributeDiscountToCart(
                $this->cart,
                $this->totalDiscount
            );

            $order = Order::create([
                'id' => Str::uuid(),
                'order_number' => $orderNumber,
                'customer_id' => $customer->id,
                'subtotal' => $this->subtotal,
                'guest_token' => Cookie::get('guest_token'),
                // Direkam SEKARANG karena pembelian dilaporkan ke Meta dari
                // server saat pembayaran dikonfirmasi — dan konfirmasi itu
                // datang dari Midtrans/cron QRIS, yang tidak membawa cookie
                // pengunjung. Checkout adalah kesempatan terakhir mengambilnya.
                'fbp' => \App\Support\CookieMeta::fbp(),
                'fbc' => \App\Support\CookieMeta::fbc(),
                'total' => $this->finalTotal,
                'unique_code' => $this->uniqueCode,
                'status' => 'pending',
                // Pemesanan dari PUBLIC (jasa maupun non-jasa) selalu QRIS dinamis.
                // Bila akhirnya lunas penuh dengan poin, ditimpa jadi 'points' di bawah.
                'payment_method' => 'qris_dinamis',
                'customer_notes' => $this->customer_notes,
                // 30 menit, mengikuti masa berlaku QR dari penyedia — BUKAN 24 jam.
                //
                // Sebelumnya di sini 24 jam, dan itu membuat pesanan menggantung
                // `pending` seharian padahal QR-nya sudah mati sejak setengah jam
                // pertama: pelanggan memegang QR yang tak bisa dipakai sementara
                // pesanannya tampak masih menunggu pembayaran (kejadian
                // INV-20260812-0013). Angka 24 jam hanya berlaku untuk pesanan
                // yang admin SIMPAN KE DRAFT — di sana admin memang bisa membuka
                // ulang layar QR dan menerbitkan QR baru, jadi masuk akal diberi
                // waktu panjang. Aturan draft itu diurus terpisah oleh
                // CancelExpiredOrders (DRAFT_JAM), dihitung dari created_at.
                //
                // Dibaca dari config yang SAMA dengan QrisService supaya tidak
                // ada dua sumber kebenaran yang bisa berbeda diam-diam.
                'expired_at' => now()->addMinutes((int) config('services.qris.expiry_minutes', 30)),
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
             | Poin dipotong SESUDAH pesanannya ada, bukan sebelum.
             |
             | Dipindah ke sini supaya baris riwayat poin bisa menyebut nomor
             | pesanannya — tanpa itu pelanggan melihat "poin berkurang 32"
             | tanpa keterangan dipakai untuk apa, yaitu persis pertanyaan
             | yang ingin dijawab riwayat ini.
             |
             | Masih di dalam transaksi yang sama, jadi tetap satu kesatuan:
             | kalau pesanannya gagal disimpan, poinnya juga tidak terpotong.
             */
            if ($this->usePoints && $customer->status_member === 'active' && $customer->point > 0) {
                // Potong sebesar diskon yang benar-benar dipakai saja — sisa
                // poin customer tidak ikut hangus.
                $customer->usePoints((int) $this->pointsDiscount, $order->id);
            }

            foreach ($finalCart as $item) {
                // Paket bundling → satu baris pesanan PER produk penyusunnya.
                // Tiap akun butuh slot kredensial sendiri; kalau paket disimpan
                // sebagai satu baris, akunnya tidak bisa dikirim sama sekali.
                if (($item['type'] ?? null) === 'bundling') {
                    $this->pecahPaketJadiItem($order, $item);

                    continue;
                }

                $orderItem = OrderItem::create([
                    'id' => Str::uuid(),
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'product_image' => $item['product_image'],
                    'duration_type' => $item['duration_type'],
                    'duration_value' => $item['duration_value'],
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                    // Khusus JASA (kosong/null untuk produk biasa).
                    'addons' => $item['addons'] ?? null,
                    'addons_total' => (int) ($item['addons_total'] ?? 0),
                    'jumlah_halaman' => $item['jumlah_halaman'] ?? null,
                    'halaman_dikecualikan' => $item['halaman_dikecualikan'] ?? null,
                    'halaman_dihitung' => $item['halaman_dihitung'] ?? null,
                ]);

                // Jasa per halaman: file yang diunggah SEBELUM bayar dipindahkan
                // menjadi pengecekan pesanan ini, siap diproses admin.
                if (! empty($item['draft_upload_id'])) {
                    $this->pindahkanDraftUpload($item['draft_upload_id'], $order->id, $item);
                }
            }

            // Save promo usage to pivot table
            foreach ($this->appliedPromos as $promoData) {
                $promo = Promo::find($promoData['promo_id']);

                // Penjaga kuota. Promo dipasang di keranjang jauh sebelum bayar,
                // jadi slot terakhir bisa saja diambil orang lain di sela itu.
                // lockForUpdate() menahan checkout lain yg memakai promo SAMA
                // sampai transaksi ini selesai, sehingga dua pembeli tidak bisa
                // sama-sama lolos merebut slot terakhir.
                // Promo tanpa kuota (kuota NULL) tidak dikunci -> alur lama utuh.
                if ($promo && $promo->kuota !== null) {
                    $promo = Promo::whereKey($promo->id)->lockForUpdate()->first();

                    if ($promo->kuotaHabis()) {
                        throw new \RuntimeException(
                            'Kuota promo "'.$promo->nama_promo.'" baru saja habis. Silakan muat ulang halaman dan pesan kembali.'
                        );
                    }
                }

                $order->promos()->attach($promoData['promo_id'], [
                    'id' => Str::uuid(),
                    'kode_promo' => $promoData['kode_promo'] ?? null,
                    'tipe_diskon' => $promoData['tipe_diskon'],
                    'nilai_diskon' => $promoData['nilai_diskon'],
                    'jumlah_diskon' => $promoData['jumlah_diskon'],
                ]);

                // Increment promo usage
                if ($promo) {
                    $promo->incrementUsage($promoData['jumlah_diskon']);
                }
            }

            DB::commit();

            session()->forget('cart');
            $this->dispatch('cart-updated');

            if ($this->finalTotal > 0) {
                $message = 'Pesanan berhasil dibuat. Silakan lakukan pembayaran.';
                if ($canUseReferral) {
                    $message .= ' Terima kasih telah menggunakan kode referral!';
                }
                session()->flash('success', $message);

                return redirect()->route('payment', ['order' => $order->id]);
            } else {
                $order->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'payment_method' => 'points',
                ]);

                if ($canUseReferral && $this->referrerId) {
                    $referrer = Customer::find($this->referrerId);
                    if ($referrer && $referrer->status_member === 'active') {
                        $referrer->addReferralPoints(2);
                    }
                }

                session()->flash('success', 'Pesanan berhasil dibuat dan dibayar dengan poin!');

                return redirect()->route('shop.index');
            }
        } catch (\Exception $e) {
            DB::rollBack();

            // Bila lolos pre-check tapi email tetap bentrok (mis. balapan antar
            // pembeli), tampilkan pesan ramah di kolom email, bukan SQL mentah.
            if (str_contains($e->getMessage(), 'customers_email_unique')) {
                $this->addError('email', 'Email ini sudah terdaftar dengan nomor HP lain. Gunakan email lain, atau isi nomor HP yang terdaftar dengan email ini.');

                return;
            }

            session()->flash('error', 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    /**
     * Pindahkan file draft (diunggah sebelum bayar, jasa per halaman) menjadi
     * OrderUpload milik pesanan — langsung berstatus 'menunggu' agar terpantau
     * admin lewat badge. Terisolasi: kegagalan di sini tak membatalkan checkout.
     */
    /**
     * Simpan paket bundling sebagai beberapa item pesanan — satu per produk.
     *
     * Sama persis dengan yang dilakukan form admin (OrderForm), lewat
     * pembagian harga yang sama, supaya pesanan dari publik dan dari admin
     * berbentuk identik dan bisa diproses dengan alur yang sama.
     */
    /**
     * Keterangan bila keranjang memuat layanan yang sedang dijeda, atau null
     * bila semuanya boleh dibeli.
     *
     * Paket bundling ikut diperiksa karena isinya bisa memuat produk jasa.
     */
    private function layananDijedaDiKeranjang(): ?string
    {
        foreach ($this->cart as $baris) {
            if (($baris['type'] ?? null) === 'bundling') {
                $paket = \App\Models\ProductBundlings::find($baris['product_id'] ?? null);

                foreach ($paket?->bundleProducts() ?? [] as $bp) {
                    $produk = \App\Models\Product::find($bp['product_id']);

                    if (\App\Support\JedaLayanan::produkDijeda($produk)) {
                        return \App\Support\JedaLayanan::pesanProduk($produk);
                    }
                }

                continue;
            }

            $produk = \App\Models\Product::find($baris['product_id'] ?? null);

            if (\App\Support\JedaLayanan::produkDijeda($produk)) {
                return \App\Support\JedaLayanan::pesanProduk($produk);
            }
        }

        return null;
    }

    private function pecahPaketJadiItem(Order $order, array $item): void
    {
        $paket = \App\Models\ProductBundlings::find($item['product_id'] ?? null);

        // Paket sudah dihapus di sela checkout: simpan apa adanya agar
        // pesanan pelanggan tidak hilang, biar admin yang menindaklanjuti.
        if (! $paket) {
            OrderItem::create([
                'id' => Str::uuid(),
                'order_id' => $order->id,
                // product_id wajib terisi, jadi id paket tetap dipakai —
                // bentuk lama yang bisa dirapikan menyusul lewat
                // `php artisan paket:pecah-item`.
                'product_id' => $item['product_id'],
                'product_name' => $item['product_name'],
                'product_image' => $item['product_image'],
                'duration_type' => null,
                'duration_value' => null,
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'subtotal' => $item['subtotal'],
            ]);

            return;
        }

        $baris = \App\Support\ItemPaket::pecah($paket, (int) $item['subtotal']);

        // Paket tanpa produk penyusun yang masih hidup — jangan sampai
        // pesanannya lenyap tanpa jejak.
        if (empty($baris)) {
            OrderItem::create([
                'id' => Str::uuid(),
                'order_id' => $order->id,
                'product_id' => $paket->id,
                'product_name' => $paket->nama_paket,
                'product_image' => $item['product_image'],
                'duration_type' => null,
                'duration_value' => null,
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'subtotal' => $item['subtotal'],
            ]);

            return;
        }

        foreach ($baris as $sub) {
            $produk = \App\Models\Product::find($sub['product_id']);

            OrderItem::create([
                'id' => Str::uuid(),
                'order_id' => $order->id,
                'product_id' => $sub['product_id'],
                'product_name' => \App\Support\ItemPaket::namaItem($paket->nama_paket, $sub['product_name']),
                'product_description' => $produk->deskripsi ?? null,
                'product_image' => $produk->image ?? null,
                'duration_type' => $sub['duration_type'],
                'duration_value' => $sub['duration_value'],
                'price' => $sub['distributed'],
                'quantity' => 1,
                'subtotal' => $sub['distributed'],
            ]);
        }
    }

    private function pindahkanDraftUpload(string $draftId, string $orderId, array $item = []): void
    {
        try {
            $draft = \App\Models\JasaDraftUpload::find($draftId);
            if (! $draft) {
                return;
            }

            $disk = \Illuminate\Support\Facades\Storage::disk('local');

            // PDF acuan halaman.
            $tujuanPdf = 'order-uploads/'.$orderId.'/masuk/'.basename($draft->path);
            if ($disk->exists($draft->path)) {
                $disk->move($draft->path, $tujuanPdf);
            }

            // File KERJA (DOCX) — inilah yang dikerjakan tim, jadi jadi file utama.
            $tujuanKerja = null;
            if ($draft->kerja_path && $disk->exists($draft->kerja_path)) {
                $tujuanKerja = 'order-uploads/'.$orderId.'/masuk/'.basename($draft->kerja_path);
                $disk->move($draft->kerja_path, $tujuanKerja);
            }

            \App\Models\OrderUpload::create([
                'order_id' => $orderId,
                // Draft pra-bayar hanya dipakai jasa PER HALAMAN (parafrase),
                // jadi unggahan hasilnya berjenis 'parafrase' (3 slot di admin).
                'jenis' => 'parafrase',
                // Bila ada file kerja (parafrase), itu yang jadi berkas utama;
                // bila tidak (jasa lain), tetap file yang diunggah customer.
                'path' => $tujuanKerja ?: $tujuanPdf,
                'nama_asli' => $tujuanKerja ? $draft->kerja_nama : $draft->nama_asli,
                'ukuran' => $tujuanKerja ? $draft->kerja_ukuran : $draft->ukuran,
                'mime' => $tujuanKerja ? $draft->kerja_mime : $draft->mime,
                // PDF acuan halaman disimpan mendampingi (bila file utama = DOCX).
                'pdf_path' => $tujuanKerja ? $tujuanPdf : null,
                'pdf_nama' => $tujuanKerja ? $draft->nama_asli : null,
                'status' => 'menunggu',
                // Instruksi PARAFRASE: bagian dokumen & nomor halaman yang dilewati.
                // Setelan khas pengecekan plagiasi (kutipan/sumber kecil) dimatikan
                // agar ringkasannya tidak menampilkan hal yang tak relevan.
                'exclude_cover' => (bool) ($item['exclude_cover'] ?? false),
                'exclude_daftar_isi' => (bool) ($item['exclude_daftar_isi'] ?? false),
                'exclude_bibliografi' => (bool) ($item['exclude_daftar_pustaka'] ?? false),
                'exclude_kutipan' => false,
                'exclude_sumber_kecil' => false,
                'halaman_dikecualikan' => $item['halaman_dikecualikan'] ?? null,
            ]);

            $draft->delete();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function generateOrderNumber()
    {
        $date = now()->format('Ymd');

        // Tambahkan lockForUpdate() menghindari race condition di database
        $lastOrder = Order::whereDate('created_at', now())
            ->latest()
            ->lockForUpdate()
            ->first();

        if (! $lastOrder) {
            $number = 'INV-'.$date.'-0001';
            if (Order::where('order_number', $number)->exists()) {
                return 'INV-'.$date.'-0002';
            }

            return $number;
        }

        $parts = explode('-', $lastOrder->order_number);
        $lastSequence = intval(end($parts));

        $increment = $lastSequence + 1;

        $newOrderNumber = 'INV-'.$date.'-'.str_pad($increment, 4, '0', STR_PAD_LEFT);

        while (Order::where('order_number', $newOrderNumber)->exists()) {
            $increment++;
            $newOrderNumber = 'INV-'.$date.'-'.str_pad($increment, 4, '0', STR_PAD_LEFT);
        }

        return $newOrderNumber;
    }

    #[Layout('layouts.guest')]
    public function render()
    {
        return view('livewire.pages.public.shop-page.checkout-page');
    }
}
