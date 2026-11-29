<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Promo;
use Illuminate\Support\Collection;

class PromoService
{
    /**
     * Calculate total discount dari semua promo yang berlaku
     *
     * @param  float|null  $kodePromoSubtotal  Basis nilai untuk KODE PROMO manual bila
     *                                         berbeda dari subtotal $cart. Dipakai form
     *                                         pesanan admin: item paket bundling tidak
     *                                         masuk $cart (dikecualikan dari flash sale /
     *                                         auto promo) tapi tetap dihitung oleh kode
     *                                         promo yang diketik admin. Null = pakai
     *                                         subtotal $cart seperti semula (checkout publik).
     */
    public function calculateDiscount(
        array $cart,
        ?Customer $customer = null,
        ?string $kodePromo = null,
        bool $useReferral = false,
        bool $usePoints = false,
        ?float $kodePromoSubtotal = null
    ): array {
        // Baris paket disetel ulang mengikuti promo yang berlaku sekarang,
        // supaya yang ditagih sama dengan yang tampil di kartu dan halaman
        // detail (lihat App\Support\HargaPaket::selaraskanKeranjang).
        $cart = \App\Support\HargaPaket::selaraskanKeranjang($cart);

        $subtotal = array_sum(array_column($cart, 'subtotal'));
        $isMember = $customer && $customer->status_member === 'active';
        $isPembeliPertama = ! $customer || ! $customer->hasTransactions();

        $appliedPromos = [];
        $totalPromoDiscount = 0;
        $referralDiscount = 0;

        // 1. Automatic Promos (Flash Sale + Auto Promo) - Apply otomatis tanpa kode
        $automaticDiscount = $this->applyAutomaticPromos($cart, $customer, $isMember);
        if ($automaticDiscount['total'] > 0) {
            $appliedPromos = array_merge($appliedPromos, $automaticDiscount['promos']);
            $totalPromoDiscount += $automaticDiscount['total'];
        }

        // 2. Kode Promo (jika ada)
        if ($kodePromo) {
            $kodePromoDiscount = $this->applyKodePromo(
                $kodePromo,
                $kodePromoSubtotal ?? $subtotal,
                $cart,
                $customer,
                $isMember,
                $appliedPromos
            );

            if ($kodePromoDiscount['success']) {
                $appliedPromos[] = $kodePromoDiscount['promo_data'];
                $totalPromoDiscount += $kodePromoDiscount['discount'];
            }
        }

        // 3. Referral Discount (flat 2000 untuk pembeli pertama)
        if ($useReferral && $isPembeliPertama) {
            $referralDiscount = $this->calculateReferralDiscount($subtotal, $appliedPromos);
        }

        $totalDiscount = $totalPromoDiscount + $referralDiscount;
        $finalTotal = max(0, $subtotal - $totalDiscount);

        return [
            'subtotal' => $subtotal,
            'promo_discount' => $totalPromoDiscount,
            'referral_discount' => $referralDiscount,
            'total_discount' => $totalDiscount,
            'final_total' => $finalTotal,
            'applied_promos' => $appliedPromos,
        ];
    }

    /**
     * Apply automatic promos (Flash Sale + Auto Promo)
     * Kedua tipe ini otomatis apply tanpa perlu input kode
     */
    private function applyAutomaticPromos(array $cart, ?Customer $customer, bool $isMember): array
    {
        $promos = [];
        $totalDiscount = 0;

        // Minimum pembelian diukur dari TOTAL keranjang — arti yang sama dgn
        // jalur kode promo (applyKodePromo membandingkan ke $subtotal keranjang).
        $subtotal = array_sum(array_column($cart, 'subtotal'));

        // Get all active automatic promos (flash_sale + auto_promo)
        $automaticPromos = Promo::active()
            ->automaticPromos()
            // Pivot paket IKUT dimuat: nilai diskon per paket ada di sana.
            ->with(['products', 'bundlings'])
            ->orderBy('prioritas', 'desc')
            ->orderBy('tipe_promo', 'desc') // flash_sale prioritas lebih tinggi
            ->get();

        foreach ($cart as $item) {
            $iniPaket = ($item['type'] ?? null) === 'bundling';

            // Find applicable promos for this product
            $productPromos = $automaticPromos->filter(function ($promo) use ($item, $customer, $subtotal, $iniPaket) {
                // Minimum pembelian: sebelumnya TIDAK pernah dicek untuk flash sale /
                // auto promo — promo bersyarat "min belanja 100rb" tetap memberi
                // diskon di keranjang 10rb. Hanya jalur kode promo yang menegakkannya.
                if ($subtotal < (int) $promo->min_pembelian) {
                    return false;
                }

                // Daftar produk kosong = berlaku untuk SEMUA produk — tapi hanya
                // bila promo ini memang tidak menyasar apa pun secara khusus.
                //
                // Sejak paket bundling bisa dilampirkan ke promo, "kosong" tidak
                // lagi otomatis berarti "semua": admin yang melampirkan HANYA
                // paket meninggalkan daftar produk kosong, dan tanpa penjagaan
                // ini promo tersebut mendiskon seluruh produk di toko — padahal
                // yang dimaksud cuma satu paket.
                $menyasarKhusus = $promo->products->isNotEmpty()
                    || $promo->bundlings->isNotEmpty();

                if ($iniPaket) {
                    // Paket HANYA ikut promo yang benar-benar melampirkannya.
                    //
                    // Sengaja tidak ikut aturan "kosong = semua" seperti produk:
                    // paket sudah berharga khusus, jadi ia harus dipilih admin
                    // secara sadar, bukan kena promo umum tanpa disengaja.
                    $berlaku = $promo->bundlings->contains('id', $item['product_id']);
                } else {
                    $berlaku = ! $menyasarKhusus
                        || $promo->products->contains('id', $item['product_id']);
                }

                return $berlaku && $promo->canBeUsedBy($customer);
            });

            foreach ($productPromos as $promo) {
                // Sudah dipasang pada item SEBELUMNYA di keranjang ini?
                $sudahIndex = null;
                foreach ($promos as $i => $terpasang) {
                    if (($terpasang['promo_id'] ?? null) === $promo->id) {
                        $sudahIndex = $i;
                        break;
                    }
                }

                // Larangan "tidak bisa digabung" berlaku terhadap promo LAIN.
                //
                // Dulu pemeriksaan ini juga dijalankan untuk promo yang SAMA, jadi
                // promo non-gabung memblokir DIRINYA SENDIRI: item pertama dapat
                // diskon, item kedua & seterusnya tidak. Flash sale "17% all item"
                // pada keranjang 3 produk cuma memotong produk pertama.
                // Satu promo yang menutup beberapa item bukan penggabungan promo.
                if ($sudahIndex === null && ! $this->bolehGabungPromo($promo, $promos)) {
                    continue;
                }

                $sudahDipakai = $sudahIndex !== null ? (float) $promos[$sudahIndex]['jumlah_diskon'] : 0.0;

                // Basis hitung diskon.
                //
                // Untuk PAKET, dasarnya `harga_awal` (harga coret), BUKAN harga
                // paket yang dibayar. Aturan pemilik: flash sale 10% pada paket
                // dengan harga awal 160.000 dan harga paket 125.000 memberi
                // potongan 16.000 — bukan 12.500 — dan potongan itu dikurangkan
                // dari 125.000 sehingga pelanggan membayar 109.000.
                $basis = $iniPaket
                    ? $this->hargaAwalPaket($item)
                    : $item['subtotal'];

                $d = $iniPaket
                    ? $promo->diskonUntukPaket((string) $item['product_id'], $isMember)
                    : ['tipe' => $promo->tipe_diskon, 'nilai' => $promo->getDiskonValue($isMember), 'khusus' => false];

                $discount = $d['tipe'] === 'persen'
                    ? floor($basis * ($d['nilai'] / 100))
                    : min($d['nilai'], $basis);

                // Potongan tidak boleh melebihi harga paketnya sendiri — kalau
                // harga awal jauh di atas harga paket, persentase besar bisa
                // menghasilkan potongan yang lebih besar dari yang dibayar.
                if ($iniPaket) {
                    $discount = min($discount, (float) $item['subtotal']);
                }

                /*
                 | Diskon NOMINAL milik PROMO ("potong Rp 50.000") adalah jatah
                 | untuk SATU keranjang, bukan per item — tanpa batas ini,
                 | potongan nominal berlipat sebanyak itemnya. Diskon PERSEN
                 | memang wajar dihitung per item.
                 |
                 | Nilai yang ditetapkan PER PAKET tidak ikut aturan itu.
                 | Angka itu melekat pada paketnya, bukan pada keranjang:
                 | admin yang menulis "paket ini potong Rp 30.000" memang
                 | memaksudkan paket itu. Membuat ketiganya berbagi satu jatah
                 | akan membuat pembeli yang mengambil tiga paket hanya
                 | mendapat potongan terbesar dari salah satunya — dan angka
                 | yang ditagih tidak lagi sama dengan yang tertulis di kartu.
                 */
                if ($d['tipe'] !== 'persen' && ! $d['khusus']) {
                    $kuota = (float) $promo->getDiskonValue($isMember, 'nominal');
                    $discount = max(0.0, min($discount, $kuota - $sudahDipakai));
                }

                if ($discount > 0) {
                    $totalDiscount += $discount;

                    if ($sudahIndex !== null) {
                        // Satu promo tetap SATU baris di rincian, nilainya bertambah —
                        // supaya pembeli tidak melihat promo yang sama terdaftar 3x.
                        $promos[$sudahIndex]['jumlah_diskon'] += $discount;
                    } else {
                        $promos[] = [
                            'promo_id' => $promo->id,
                            'kode_promo' => $promo->kode_promo,
                            'nama_promo' => $promo->nama_promo,
                            'tipe_promo' => $promo->tipe_promo,
                            'tipe_diskon' => $d['tipe'],
                            'nilai_diskon' => $d['nilai'],
                            'jumlah_diskon' => $discount,
                            'is_automatic' => true,
                        ];
                    }

                    // If not stackable, stop after first promo
                    if (! $promo->can_stack_with_other) {
                        break;
                    }
                }
            }
        }

        return [
            'total' => $totalDiscount,
            'promos' => $promos,
        ];
    }

    /**
     * Harga AWAL (harga coret) sebuah paket bundling — dasar hitung diskonnya.
     *
     * Dibaca dari keranjang bila ada, dan kalau tidak ada baru diambil dari
     * database. Keranjang lama yang tersimpan di sesi pengunjung dibuat sebelum
     * kolom ini ikut disertakan, jadi tanpa cadangan itu paket lama akan
     * kehilangan diskonnya tanpa sebab yang terlihat.
     *
     * Jatuh ke harga yang dibayar bila harga awal tidak diisi admin — dengan
     * begitu perilakunya sama seperti produk biasa, bukan nol.
     */
    private function hargaAwalPaket(array $item): float
    {
        $dariKeranjang = (int) preg_replace('/[^0-9]/', '', (string) ($item['harga_awal'] ?? ''));

        if ($dariKeranjang > 0) {
            return (float) $dariKeranjang;
        }

        $paket = \App\Models\ProductBundlings::find($item['product_id'] ?? null);
        $awal = $paket
            ? (int) preg_replace('/[^0-9]/', '', (string) $paket->harga_awal)
            : 0;

        return $awal > 0 ? (float) $awal : (float) $item['subtotal'];
    }

    /**
     * Apply kode promo
     */
    private function applyKodePromo(
        string $kodePromo,
        float $subtotal,
        array $cart,
        ?Customer $customer,
        bool $isMember,
        array $existingPromos
    ): array {
        $promo = Promo::active()
            ->kodePromo()
            ->where('kode_promo', strtoupper(trim($kodePromo)))
            ->first();

        if (! $promo) {
            return [
                'success' => false,
                'message' => 'Kode promo tidak ditemukan atau sudah tidak aktif',
            ];
        }

        if (! $promo->canBeUsedBy($customer)) {
            return [
                'success' => false,
                'message' => 'Anda tidak memenuhi syarat untuk menggunakan promo ini',
            ];
        }

        if ($subtotal < $promo->min_pembelian) {
            return [
                'success' => false,
                'message' => 'Minimum pembelian Rp '.number_format($promo->min_pembelian, 0, ',', '.'),
            ];
        }

        // Check stacking rules — dua arah. Sebelumnya hanya saklar kode promo ini
        // yang dilihat, sehingga promo otomatis yang MELARANG penggabungan tetap
        // bisa ditumpuki kode promo yang kebetulan mengizinkan.
        if (! $this->bolehGabungPromo($promo, $existingPromos)) {
            return [
                'success' => false,
                'message' => 'Promo ini tidak dapat digabungkan dengan promo yang sedang aktif',
            ];
        }

        $discount = $this->calculatePromoDiscount($subtotal, $promo, $isMember);

        return [
            'success' => true,
            'discount' => $discount,
            'promo_data' => [
                'promo_id' => $promo->id,
                'kode_promo' => $promo->kode_promo,
                'nama_promo' => $promo->nama_promo,
                'tipe_promo' => $promo->tipe_promo,
                'tipe_diskon' => $promo->tipe_diskon,
                'nilai_diskon' => $promo->getDiskonValue($isMember),
                'jumlah_diskon' => $discount,
                'is_automatic' => false,
            ],
            'message' => '✓ Kode promo berhasil diterapkan!',
        ];
    }

    /**
     * Calculate promo discount
     */
    private function calculatePromoDiscount(float $amount, Promo $promo, bool $isMember, ?string $paketId = null): float
    {
        /*
         | Untuk PAKET, nilainya boleh berbeda-beda di dalam satu promo yang
         | sama — lihat Promo::diskonUntukPaket. Tanpa $paketId, yang dipakai
         | nilai promo seperti biasa.
         |
         | Jalur ini yang menentukan apa yang BENAR-BENAR ditagih. Kalau ia
         | memakai nilai berbeda dari yang dipajang HargaPaket di etalase,
         | pembeli melihat satu angka dan membayar angka lain — dan yang
         | menemukannya adalah pembeli, bukan kita.
         */
        $d = $paketId !== null
            ? $promo->diskonUntukPaket($paketId, $isMember)
            : ['tipe' => $promo->tipe_diskon, 'nilai' => $promo->getDiskonValue($isMember)];

        if ($d['tipe'] === 'persen') {
            return floor($amount * ($d['nilai'] / 100));
        }

        return min($d['nilai'], $amount);
    }

    /**
     * Calculate referral discount
     */
    /**
     * Bolehkah promo BARU ditumpuk di atas promo yang sudah terpasang?
     *
     * Harus DUA ARAH:
     *   1. promo baru mengizinkan penggabungan, DAN
     *   2. semua promo yang sudah terpasang juga mengizinkan.
     *
     * Sebelumnya hanya arah (1) yang dicek, sehingga promo yang melarang
     * penggabungan tetap bisa ditumpuki promo lain yang kebetulan mengizinkan —
     * larangannya jadi tidak berarti. Pola yang benar ini sudah dipakai aturan
     * referral (calculateReferralDiscount), tinggal disamakan.
     */
    public function bolehGabungPromo(Promo $baru, array $terpasang): bool
    {
        if (empty($terpasang)) {
            return true;
        }

        if (! $baru->can_stack_with_other) {
            return false;
        }

        foreach ($terpasang as $promoData) {
            if (empty($promoData['promo_id'])) {
                continue;
            }

            $lama = Promo::find($promoData['promo_id']);
            if ($lama && ! $lama->can_stack_with_other) {
                return false;
            }
        }

        return true;
    }

    /**
     * Nama promo terpasang yang MELARANG aturan tertentu — atau null bila tidak ada.
     *
     * Dipakai UI checkout untuk menonaktifkan input sekaligus menyebut alasannya,
     * supaya pembeli tidak menyangka fitur itu bisa dipakai lalu bingung sendiri.
     *
     * @param  string  $aturan  can_stack_with_other | can_stack_with_referral | can_stack_with_points
     */
    public function promoPelarang(array $appliedPromos, string $aturan): ?string
    {
        $diizinkan = ['can_stack_with_other', 'can_stack_with_referral', 'can_stack_with_points'];
        if (! in_array($aturan, $diizinkan, true)) {
            return null;
        }

        foreach ($appliedPromos as $promoData) {
            if (empty($promoData['promo_id'])) {
                continue;
            }

            $promo = Promo::find($promoData['promo_id']);
            if ($promo && ! $promo->{$aturan}) {
                return $promo->nama_promo;
            }
        }

        return null;
    }

    /**
     * Bolehkah POIN dipakai bersama promo yang sedang terpasang?
     *
     * Meniru aturan can_stack_with_referral: cukup SATU promo yang melarang,
     * poin tidak boleh dipakai sama sekali.
     *
     * Sebelumnya aturan `can_stack_with_points` TIDAK PERNAH ditegakkan di mana
     * pun — admin mematikannya, tapi checkout tetap memotong poin. Ini uang.
     */
    public function poinBolehDipakai(array $appliedPromos): bool
    {
        foreach ($appliedPromos as $promoData) {
            if (empty($promoData['promo_id'])) {
                continue;
            }

            $promo = Promo::find($promoData['promo_id']);
            if ($promo && ! $promo->can_stack_with_points) {
                return false;
            }
        }

        return true;
    }

    private function calculateReferralDiscount(float $subtotal, array $appliedPromos): float
    {
        // Check if any promo doesn't allow stacking with referral
        foreach ($appliedPromos as $promoData) {
            $promo = Promo::find($promoData['promo_id']);
            if ($promo && ! $promo->can_stack_with_referral) {
                return 0;
            }
        }

        // Flat 2000 discount for referral
        return min(2000, $subtotal);
    }

    /**
     * Validate kode promo
     */
    public function validateKodePromo(string $kodePromo, ?Customer $customer = null, float $subtotal = 0): array
    {
        $promo = Promo::active()
            ->kodePromo()
            ->where('kode_promo', strtoupper(trim($kodePromo)))
            ->first();

        if (! $promo) {
            return [
                'valid' => false,
                'message' => 'Kode promo tidak ditemukan atau sudah tidak aktif',
            ];
        }

        // Dicek terpisah SEBELUM canBeUsedBy() — kalau tidak, pembeli cuma dapat
        // pesan "tidak memenuhi syarat" padahal masalahnya kuota sudah habis.
        if ($promo->kuotaHabis()) {
            return [
                'valid' => false,
                'message' => 'Kuota promo ini sudah habis',
            ];
        }

        if (! $promo->canBeUsedBy($customer)) {
            return [
                'valid' => false,
                'message' => 'Anda tidak memenuhi syarat untuk menggunakan promo ini',
            ];
        }

        if ($subtotal > 0 && $subtotal < $promo->min_pembelian) {
            return [
                'valid' => false,
                'message' => 'Minimum pembelian Rp '.number_format($promo->min_pembelian, 0, ',', '.'),
            ];
        }

        $isMember = $customer && $customer->status_member === 'active';
        $discount = $promo->getDiskonValue($isMember);

        return [
            'valid' => true,
            'promo' => $promo,
            'message' => '✓ Kode promo valid! Diskon: '.
                ($promo->tipe_diskon === 'persen'
                    ? $discount.'%'
                    : 'Rp '.number_format($discount, 0, ',', '.')),
        ];
    }

    /**
     * Get active flash sales for homepage
     *
     * @deprecated Use getHomepagePromos() instead
     */
    public function getActiveFlashSales(): Collection
    {
        // Flash sale SELALU tampil di homepage — tidak lagi menunggu saklar
        // "show_on_homepage". Saklar itu tetap berlaku untuk tipe promo lain
        // (lihat getHomepagePromos).
        return Promo::active()
            ->flashSale()
            ->orderBy('prioritas', 'desc')
            // Penyeimbang saat prioritasnya SAMA. Tanpa ini urutannya diserahkan
            // ke database dan bisa berganti sendiri antar-permintaan, sehingga
            // beranda menampilkan promo berbeda-beda tanpa ada yang diubah.
            // Yang terbaru menang — paling masuk akal bagi admin yang baru saja
            // membuat promo.
            ->orderBy('created_at', 'desc')
            // Pengunci terakhir untuk dua promo yang dibuat pada detik yang
            // sama: created_at-nya identik, jadi tanpa ini urutannya kembali
            // bergantung pada database.
            ->orderBy('id', 'desc')
            ->get();
    }

    /**
     * Get all homepage promos (flash sale + auto promo)
     */
    public function getHomepagePromos(): array
    {
        $promos = Promo::active()
            ->automaticPromos() // flash_sale + auto_promo
            ->where('show_on_homepage', true)
            ->orderBy('prioritas', 'desc')
            ->orderBy('tipe_promo', 'desc')
            ->get();

        return [
            'flash_sales' => $promos->where('tipe_promo', 'flash_sale'),
            'auto_promos' => $promos->where('tipe_promo', 'auto_promo'),
            'all_promos' => $promos,
        ];
    }

    /**
     * Get applicable promos for a product
     * Untuk display di product card
     */
    public function getProductPromos(string $productId, ?Customer $customer = null): Collection
    {
        return Promo::active()
            ->automaticPromos() // Hanya ambil flash_sale + auto_promo
            ->where(function ($query) use ($productId) {
                /*
                 | Promo berlaku untuk sebuah produk bila:
                 |
                 | 1. ia tidak menyasar apa pun secara khusus — daftar produk
                 |    DAN daftar paketnya sama-sama kosong; atau
                 | 2. produk itu memang ada di daftar produknya.
                 |
                 | Syarat whereDoesntHave('bundlings') itu yang dulu hilang, dan
                 | tanpanya kartu produk BERBOHONG: promo yang admin lampirkan
                 | ke SATU paket saja meninggalkan daftar produk kosong, lalu
                 | aturan "kosong = semua" membuat seluruh produk di /shop
                 | memakai lencana "s.d. 25%".
                 |
                 | Yang membuatnya lebih buruk daripada sekadar salah: keranjang
                 | sudah memakai aturan yang benar (lihat $menyasarKhusus di
                 | calculateDiscount), jadi potongannya NOL. Pembeli melihat
                 | diskon di etalase, menaruhnya di keranjang, dan harganya
                 | tidak berubah — dan tidak ada galat apa pun yang memberi tahu
                 | bahwa itu terjadi.
                 */
                $query->where(function ($q) {
                    $q->whereDoesntHave('products')->whereDoesntHave('bundlings');
                })->orWhereHas('products', function ($q) use ($productId) {
                    $q->where('product_id', $productId);
                });
            })
            ->orderBy('prioritas', 'desc')
            ->get()
            ->filter(function ($promo) use ($customer) {
                return $promo->canBeUsedBy($customer);
            });
    }

    /**
     * Get best discount untuk display di product card
     * Support untuk guest user
     */
    public function getBestProductDiscount(string $productId, ?Customer $customer = null): ?array
    {
        $promos = $this->getProductPromos($productId, $customer);

        if ($promos->isEmpty()) {
            return null;
        }

        // Cari promo dengan nilai diskon tertinggi
        $bestPromo = $promos->sortByDesc(function ($promo) {
            $memberValue = $promo->getDiskonValue(true);
            $nonMemberValue = $promo->getDiskonValue(false);

            return max($memberValue, $nonMemberValue);
        })->first();

        $memberValue = $bestPromo->getDiskonValue(true);
        $nonMemberValue = $bestPromo->getDiskonValue(false);
        $maxValue = max($memberValue, $nonMemberValue);

        return [
            'promo' => $bestPromo,
            'value' => $maxValue,
            'type' => $bestPromo->tipe_diskon,
            'member_value' => $memberValue,
            'non_member_value' => $nonMemberValue,
            'is_automatic' => $bestPromo->isAutomatic(),
            'requires_code' => $bestPromo->requiresCode(),
        ];
    }

    /**
     * Distribute discount ke cart items (proportional)
     */
    public function distributeDiscountToCart(array $cart, float $totalDiscount): array
    {
        if ($totalDiscount <= 0) {
            return $cart;
        }

        $subtotal = array_sum(array_column($cart, 'subtotal'));
        $distributedCart = [];
        $remainingDiscount = $totalDiscount;
        $totalItems = count($cart);

        foreach ($cart as $index => $item) {
            $cartItem = $item;

            // Last item gets remaining discount to avoid rounding issues
            if ($index === $totalItems - 1) {
                $itemDiscount = $remainingDiscount;
            } else {
                $discountRatio = $item['subtotal'] / $subtotal;
                $itemDiscount = floor($totalDiscount * $discountRatio);
            }

            $discountedSubtotal = max(0, $item['subtotal'] - $itemDiscount);
            $discountedPrice = $item['quantity'] > 0
                ? floor($discountedSubtotal / $item['quantity'])
                : 0;

            $cartItem['original_price'] = $item['price'];
            $cartItem['original_subtotal'] = $item['subtotal'];
            $cartItem['price'] = $discountedPrice;
            $cartItem['subtotal'] = $discountedSubtotal;
            $cartItem['discount_amount'] = $itemDiscount;

            $distributedCart[] = $cartItem;
            $remainingDiscount -= $itemDiscount;
        }

        return $distributedCart;
    }
}
