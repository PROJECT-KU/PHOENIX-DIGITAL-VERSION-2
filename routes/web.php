<?php

use App\Http\Controllers\Admin\OrchaEksporController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\PemesananrscController;
use App\Http\Controllers\PratinjauUnggahanController;
// Data Banners
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\UnggahPotonganController;
use App\Livewire\Pages\Admin\ActivityLog\ActivityLogList;
use App\Livewire\Pages\Admin\Banners\BannersCreate;
use App\Livewire\Pages\Admin\Banners\BannersEdit;
use App\Livewire\Pages\Admin\Banners\BannersList;
use App\Livewire\Pages\Admin\CashFlow\CashFlowDetail;
use App\Livewire\Pages\Admin\CashFlow\CashFlowList;
use App\Livewire\Pages\Admin\Customer\CustomerCreate;
use App\Livewire\Pages\Admin\Customer\CustomerEdit;
// Data Customer
use App\Livewire\Pages\Admin\Customer\CustomerList;
use App\Livewire\Pages\Admin\Dashboard;
use App\Livewire\Pages\Admin\DataAkun\DataAkunCreate;
// Data Data Akun
use App\Livewire\Pages\Admin\DataAkun\DataAkunEdit;
use App\Livewire\Pages\Admin\DataAkun\DataAkunList;
use App\Livewire\Pages\Admin\GajiKaryawans\GajiKaryawansCreate;
// Data Gajikaryawan
use App\Livewire\Pages\Admin\GajiKaryawans\GajiKaryawansEdit;
use App\Livewire\Pages\Admin\GajiKaryawans\GajiKaryawansList;
use App\Livewire\Pages\Admin\Karyawan\KaryawanCreate;
// Data Loan
use App\Livewire\Pages\Admin\Karyawan\KaryawanEdit;
use App\Livewire\Pages\Admin\Karyawan\KaryawanList;
use App\Livewire\Pages\Admin\Loan\LoanCreate;
// Data Gaji Karyawan
use App\Livewire\Pages\Admin\Loan\LoanEdit;
use App\Livewire\Pages\Admin\Loan\LoanList;
use App\Livewire\Pages\Admin\LowonganPekerjaan\LowonganPekerjaanCreate;
// Data Lowongan Pekerjaan
use App\Livewire\Pages\Admin\LowonganPekerjaan\LowonganPekerjaanEdit;
use App\Livewire\Pages\Admin\LowonganPekerjaan\LowonganPekerjaanList;
use App\Livewire\Pages\Admin\Message\CustomerMessageDetail;
use App\Livewire\Pages\Admin\Message\CustomerMessageList;
use App\Livewire\Pages\Admin\Message\MessageDetail;
use App\Livewire\Pages\Admin\Message\MessageList;
use App\Livewire\Pages\Admin\Orcha\Armada\OrchaArmadaForm;
use App\Livewire\Pages\Admin\Orcha\Armada\OrchaArmadaList;
use App\Livewire\Pages\Admin\Orcha\BagianPemeriksaan\OrchaBagianList;
use App\Livewire\Pages\Admin\Orcha\Dashboard\OrchaDashboard;
use App\Livewire\Pages\Admin\Orcha\Etalase\OrchaDestinasiForm;
use App\Livewire\Pages\Admin\Orcha\Etalase\OrchaEtalaseList;
// Data Order
use App\Livewire\Pages\Admin\Orcha\FindYourJourney\OrchaFyjDetail;
use App\Livewire\Pages\Admin\Orcha\FindYourJourney\OrchaFyjList;
use App\Livewire\Pages\Admin\Orcha\JejakAudit\OrchaJejakAuditList;
use App\Livewire\Pages\Admin\Orcha\Keuntungan\OrchaKeuntunganList;
use App\Livewire\Pages\Admin\Orcha\PaketWisata\OrchaPaketForm;
use App\Livewire\Pages\Admin\Orcha\PaketWisata\OrchaPaketList;
use App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanDetail;
use App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanList;
use App\Livewire\Pages\Admin\Orcha\Pembayaran\OrchaPembayaranCek;
use App\Livewire\Pages\Admin\Orcha\Pembayaran\OrchaPembayaranList;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranList;
// Orcha Journey — data dari aplikasi tetangga lewat API
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPesertaForm;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaRiwayatKesehatan;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanList;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSerahTerimaForm;
use App\Livewire\Pages\Admin\Orcha\Pesan\OrchaPesanDetail;
use App\Livewire\Pages\Admin\Orcha\Pesan\OrchaPesanList;
use App\Livewire\Pages\Admin\Order\OrderCreate;
use App\Livewire\Pages\Admin\Order\OrderDetail;
use App\Livewire\Pages\Admin\Order\OrderList;
use App\Livewire\Pages\Admin\Order\ProcessOrder;
use App\Livewire\Pages\Admin\PelamarKerja\PelamarKerjaDetail;
use App\Livewire\Pages\Admin\PelamarKerja\PelamarKerjaList;
// Data Paket Bundling
use App\Livewire\Pages\Admin\PemesananRSC\PemesananrscCreate;
use App\Livewire\Pages\Admin\PemesananRSC\PemesananrscDetail;
// Data Promo
use App\Livewire\Pages\Admin\PemesananRSC\PemesananrscEdit;
use App\Livewire\Pages\Admin\PemesananRSC\PemesananrscList;
use App\Livewire\Pages\Admin\Pengembalian\PengembalianCreate;
// Data Spending
use App\Livewire\Pages\Admin\Pengembalian\PengembalianEdit;
use App\Livewire\Pages\Admin\Pengembalian\PengembalianList;
use App\Livewire\Pages\Admin\Permission\PermissionCreate;
use App\Livewire\Pages\Admin\Permission\PermissionEdit;
// Data Spending
use App\Livewire\Pages\Admin\Permission\PermissionList;
use App\Livewire\Pages\Admin\Product\ProductCreate;
use App\Livewire\Pages\Admin\Product\ProductEdit;
use App\Livewire\Pages\Admin\Product\ProductList;
// Data Product Admin
use App\Livewire\Pages\Admin\ProductBundlings\ProductBundlingsCreate;
use App\Livewire\Pages\Admin\ProductBundlings\ProductBundlingsEdit;
use App\Livewire\Pages\Admin\ProductBundlings\ProductBundlingsList;
// Data Loan
use App\Livewire\Pages\Admin\Profile\ProfileSetting;
use App\Livewire\Pages\Admin\Promo\PromoCreate;
use App\Livewire\Pages\Admin\Promo\PromoEdit;
// Data Product Bundling
use App\Livewire\Pages\Admin\Promo\PromoList;
use App\Livewire\Pages\Admin\RoleUser\AksesAkun;
use App\Livewire\Pages\Admin\RoleUser\RoleList;
use App\Livewire\Pages\Admin\RoleUser\RolePermissionEdit;
use App\Livewire\Pages\Admin\Spending\SpendingCreate;
// Data Pengembalian
use App\Livewire\Pages\Admin\Spending\SpendingEdit;
use App\Livewire\Pages\Admin\Spending\SpendingList;
use App\Livewire\Pages\Admin\Testimoni\TestimoniCreate;
// Data Spending
use App\Livewire\Pages\Admin\Testimoni\TestimoniEdit;
use App\Livewire\Pages\Admin\Testimoni\TestimoniList;
// Data Pemesanan RSC
use App\Livewire\Pages\Public\About\AboutPage;
use App\Livewire\Pages\Public\Bundling\Detail as BundlingDetail;
use App\Livewire\Pages\Public\Bundling\Index as BundlingPageIndex;
use App\Livewire\Pages\Public\Bundling\ProductBundlings;
use App\Livewire\Pages\Public\Contact\Contact;
use App\Livewire\Pages\Public\Homepage\Index;
use App\Livewire\Pages\Public\Legal\PrivacyPage;
use App\Livewire\Pages\Public\Legal\TermsPage;
use App\Livewire\Pages\Public\ShopPage\CartPage;
use App\Livewire\Pages\Public\ShopPage\CheckoutPage;
use App\Livewire\Pages\Public\ShopPage\Index as ShopPageIndex;
use App\Livewire\Pages\Public\ShopPage\OrderHistory;
use App\Livewire\Pages\Public\ShopPage\OrderSuccessPage;
use App\Livewire\Pages\Public\ShopPage\PaymentExpired;
use App\Livewire\Pages\Public\ShopPage\PaymentPage;
use App\Livewire\Pages\Public\ShopPage\ProductDetail;
use Illuminate\Support\Facades\Route;

// Service worker PWA — versi cache OTOMATIS mengikuti build (hash manifest Vite),
// jadi setiap deploy cache lama dibuang sendiri tanpa perlu bump manual.
// Pakai controller (bukan closure) agar `php artisan route:cache` tetap jalan.
Route::get('/sw.js', \App\Http\Controllers\ServiceWorkerController::class)->name('sw.js');

Route::get('/', Index::class)->name('homepage');

// Cron CADANGAN via HTTP (dipicu layanan eksternal tiap menit) — jaga-jaga bila
// cron hPanel mati. Token dari config/cron.php; kosong => 404.
Route::get('/cron/run/{token}', \App\Http\Controllers\CronController::class)->name('cron.run');

// Webhook bot Telegram (agen operasional admin). Dijaga secret di header +
// daftar chat ID; token/secret kosong => 404. Dikecualikan dari CSRF di
// App\Http\Middleware\VerifyCsrfToken, sama pola dengan callback Midtrans.
Route::post('/telegram/webhook', \App\Http\Controllers\TelegramWebhookController::class)
    ->name('telegram.webhook');

// Struk pakai token pendek (tanpa expose UUID)
Route::get('/s/{token}', [\App\Http\Controllers\OrderReceiptController::class, 'show'])->name('order.receipt');

// Ebook viewer view-only (link pendek) + streaming terproteksi
Route::get('/e/{token}', [\App\Http\Controllers\EbookViewerController::class, 'show'])->name('ebook.view');
Route::get('/e/{token}/raw', [\App\Http\Controllers\EbookViewerController::class, 'raw'])->name('ebook.raw');

// Umpan produk yang DITARIK Meta secara terjadwal untuk Katalog (WhatsApp,
// Instagram, iklan dinamis). Sengaja tanpa autentikasi: perayap Meta tidak
// membawa sesi, dan isinya memang sama dengan yang sudah tampil di /shop.
Route::get('/katalog/meta.xml', \App\Http\Controllers\KatalogMetaController::class)->name('katalog.meta');

Route::get('/shop', ShopPageIndex::class)->name('shop.index');
Route::get('/shop/product/{id}', ProductDetail::class)->name('shop.detail-product');
Route::get('/cart', CartPage::class)->name('cart');
Route::get('/checkout', CheckoutPage::class)->name('checkout');
Route::get('/payment/{order}', PaymentPage::class)->name('payment');
Route::get('/order/expired/{order}', PaymentExpired::class)->name('order.expired');
Route::post('/payment/callback/midtrans', [PaymentCallbackController::class, 'midtrans'])->name('payment.callback.midtrans');
Route::get('/order/{order}/success', OrderSuccessPage::class)->name('order.success');

// JASA cek plagiasi — link permanen ber-token (unggah + progress + unduh hasil)
Route::get('/cek/{token}', \App\Livewire\Pages\Public\ShopPage\JasaCekPage::class)->name('jasa.cek');
Route::get('/cek/{token}/hasil/{upload}', [\App\Http\Controllers\JasaCekController::class, 'unduhHasilPublik'])->name('jasa.cek.hasil');
Route::get('/cek/{token}/hasil-ai/{upload}', [\App\Http\Controllers\JasaCekController::class, 'unduhHasilAiPublik'])->name('jasa.cek.hasil-ai');
Route::get('/cek/{token}/hasil-docx/{upload}', [\App\Http\Controllers\JasaCekController::class, 'unduhHasilDocxPublik'])->name('jasa.cek.hasil-docx');
Route::get('/qris/{token}', \App\Livewire\Pages\Public\ShopPage\QrisShare::class)->name('qris.show');
Route::view('/cekout', 'pages.cekout')->name('cekout');
Route::view('/about', 'pages.about')->name('about');
Route::get('/bundling', BundlingPageIndex::class)->name('bundling.index');
Route::get('/bundling/product', ProductBundlings::class)->name('bundling.product-bundlings');
// Detail satu paket, sejajar dengan detail produk satuan di shop.
Route::get('/bundling/paket/{id}', BundlingDetail::class)->name('bundling.detail');
Route::get('/order/history', OrderHistory::class)->name('order.history');
Route::get('/contact', Contact::class)->name('contact');
// Lacak status tiket helpdesk: dibuka lewat tautan bertanda tangan di surel
// tanda terima, atau dengan mengisi nomor tiket + surel.
Route::get('/tiket/{ticket?}', \App\Livewire\Pages\Public\Contact\LacakTiket::class)->name('tiket.lacak');
Route::get('/about', AboutPage::class)->name('about');
Route::get('/terms', TermsPage::class)->name('terms');
Route::get('/privacy', PrivacyPage::class)->name('privacy');
Route::get('/faq', \App\Livewire\Pages\Public\Legal\FaqPage::class)->name('faq');
Route::get('/member', \App\Livewire\Pages\Public\Legal\MemberPage::class)->name('member.info');
// Semua testimoni yang disetujui — beranda cuma memuat beberapa kartu.
Route::get('/testimoni', \App\Livewire\Pages\Public\Testimoni\SemuaTestimoni::class)->name('testimoni.semua');
Route::get('/layanan', \App\Livewire\Pages\Public\Services\ServicesPage::class)->name('services');
Route::get('/lacak-pesanan', \App\Livewire\Pages\Public\ShopPage\TrackOrder::class)->name('track-order');
Route::get('/wishlist', \App\Livewire\Pages\Public\ShopPage\WishlistPage::class)->name('wishlist');
Route::get('/blog', \App\Livewire\Pages\Public\Blog\BlogIndex::class)->name('blog.index');
// Didaftarkan SEBELUM /blog/{post}: kalau tidak, "feed.xml" ditangkap sebagai
// slug artikel dan umpannya tidak pernah terjangkau.
Route::get('/blog/feed.xml', \App\Http\Controllers\BlogFeedController::class)->name('blog.feed');
Route::get('/blog/{post}', \App\Livewire\Pages\Public\Blog\BlogShow::class)
    ->name('blog.show')
    // Alamat artikel sering salah ketik atau terpotong saat disalin ke pesan.
    // 404 polos membuat orang menutup tab; halaman ini menawarkan judul yang
    // mirip supaya mereka tetap sampai ke tulisan yang dicari.
    ->missing(fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\BlogTidakDitemukanController::class)($request));
Route::get('/sitemap.xml', \App\Http\Controllers\SitemapController::class)->name('sitemap');
// Preview invoice DIPINDAH ke grup 'permission:view_pesananrsc' di bawah.
// Sebelumnya terdaftar di blok publik tanpa auth sama sekali, sehingga siapa
// pun bisa menarik PDF invoice berisi data camp & peserta tanpa login.

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

// ======================= AKSES BERBASIS PERMISSION =======================

// Dashboard
Route::middleware('permission:view_dashboard')->group(function () {
    Route::get('/admin/dashboard', Dashboard::class)->name('admin.dashboard');
});

// Profil — semua pengguna yang login boleh mengakses profilnya sendiri
Route::middleware('auth')->group(function () {
    Route::get('/admin/profile', ProfileSetting::class)->name('admin.account.profile');

    // Manifest PWA — hanya user yang sudah login yang bisa install aplikasi.
    // Tamu yang akses langsung akan di-redirect ke login (manifest tak valid → tak bisa install).
    Route::get('/manifest.webmanifest', function () {
        return response()->json([
            'name' => 'lemon by acm',
            'short_name' => 'lemon',
            'description' => 'Aplikasi admin lemon by acm',
            'start_url' => '/admin/dashboard?source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => '#fffdf2',
            'theme_color' => '#84cc16',
            'lang' => 'id',
            'dir' => 'ltr',
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    })->name('pwa.manifest');

    // Langganan Web Push (aktifkan/matikan notifikasi perangkat)
    Route::post('/push/subscribe', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');

    // Jumlah notifikasi belum dibaca (bulan berjalan) — untuk sinkron badge saat app fokus.
    Route::get('/notifications/unread-count', function () {
        $u = auth()->user();
        $count = $u
            ? $u->unreadNotifications()
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count()
            : 0;

        return response()->json(['count' => $count]);
    })->name('notifications.unread-count');
});

// Pesanan RSC
Route::middleware('permission:view_pesananrsc')->group(function () {
    Route::get('/admin/pesananrsc', PemesananrscList::class)->name('admin.pesananrsc.index');
    Route::get('/admin/pesananrsc/create', PemesananrscCreate::class)->middleware('permission:create_pesananrsc')->name('admin.pesananrsc.create');
    Route::get('/admin/pesananrsc/{nama_camp}/{batch_camp}/edit', PemesananrscEdit::class)
        ->middleware('permission:edit_pesananrsc')->name('admin.pesananrsc.edit');
    Route::get('/admin/pesananrsc/detail/{nama_camp}/{batch_camp}', PemesananrscDetail::class)->name('admin.pesananrsc.detail');
    Route::get('/admin/preview-invoice', [PemesananrscController::class, 'previewInvoice'])->name('admin.preview.invoice');
});

// Pesanan Toko
Route::middleware('permission:view_pemesanantoko')->group(function () {
    Route::get('/admin/pesanantoko', OrderList::class)->name('admin.pesanantoko.index');
    // Bukti pembayaran: berkas sensitif, hanya lewat route ber-izin.
    Route::get('/admin/pesanantoko/{order}/bukti', [\App\Http\Controllers\BerkasPrivatController::class, 'buktiPembayaran'])
        ->name('admin.pesanantoko.bukti');
    Route::get('/admin/pesanantoko/create', OrderCreate::class)->middleware('permission:create_pemesanantoko')->name('admin.pesanantoko.create');
    Route::get('/admin/pesanantoko/{id}/process', ProcessOrder::class)->middleware('permission:edit_pemesanantoko')->name('admin.pesanantoko.process');
    Route::get('/admin/pesanantoko/{order}/ubah', \App\Livewire\Pages\Admin\Order\OrderEdit::class)->middleware('permission:edit_pemesanantoko')->name('admin.pesanantoko.edit');
    Route::get('/admin/pesanantoko/{order}/qris', \App\Livewire\Pages\Admin\Order\QrisPayment::class)->name('admin.pesanantoko.qris');
    // Unggah bukti untuk pesanan DRAFT bermetode transfer / QRIS statis.
    // Namanya sengaja 'unggah-bukti', bukan 'bukti' — nama itu sudah dipakai
    // route UNDUH berkas bukti di atas.
    Route::get('/admin/pesanantoko/{order}/unggah-bukti', \App\Livewire\Pages\Admin\Order\BuktiPembayaran::class)
        ->middleware('permission:edit_pemesanantoko')
        ->name('admin.pesanantoko.unggah-bukti');
    // Unduh berkas pengecekan jasa (file masuk customer & file hasil) — disk privat
    Route::get('/admin/pesanantoko/upload/{upload}/berkas', [\App\Http\Controllers\JasaCekController::class, 'unduhBerkasAdmin'])->name('admin.jasa.berkas');
    Route::get('/admin/pesanantoko/upload/{upload}/hasil-ai', [\App\Http\Controllers\JasaCekController::class, 'unduhHasilAiAdmin'])->name('admin.jasa.hasil-ai');
    Route::get('/admin/pesanantoko/upload/{upload}/hasil-docx', [\App\Http\Controllers\JasaCekController::class, 'unduhHasilDocxAdmin'])->name('admin.jasa.hasil-docx');
    Route::get('/admin/pesanantoko/upload/{upload}/pdf', [\App\Http\Controllers\JasaCekController::class, 'unduhPdfAdmin'])->name('admin.jasa.pdf');
    Route::get('/admin/pesanantoko/upload/{upload}/hasil', [\App\Http\Controllers\JasaCekController::class, 'unduhHasilAdmin'])->name('admin.jasa.hasil');
    Route::get('/admin/pesanantoko/{order}', OrderDetail::class)->name('admin.pesanantoko.detail');
});

/*
 * Setelan saringan Turnitin — berlaku global untuk semua pengecekan baru.
 *
 * DI LUAR grup /admin/pesanantoko, dan itu disengaja: baris terakhir grup itu
 * adalah /admin/pesanantoko/{order}, yang menangkap apa pun yang datang
 * sesudahnya. Alamat bersaudara di bawahnya akan terbaca sebagai nomor pesanan
 * dan berakhir 404 — tanpa satu pun tanda bahwa sebabnya urutan rute.
 */
Route::get('/admin/bot-turnitin/saringan', \App\Livewire\Pages\Admin\BotTurnitin\SetelanFilterTurnitinPage::class)
    ->middleware('permission:edit_pemesanantoko')
    ->name('admin.bot-turnitin.saringan');

Route::get('/admin/bot-turnitin/urutan', \App\Livewire\Pages\Admin\BotTurnitin\SetelanUrutanBotPage::class)
    ->middleware('permission:edit_pemesanantoko')
    ->name('admin.bot-turnitin.urutan');

// Data Customer
Route::middleware('permission:view_customer')->group(function () {
    Route::get('/admin/customer', CustomerList::class)->name('admin.customer.index');
    Route::get('/admin/customer/create', CustomerCreate::class)->middleware('permission:create_customer')->name('admin.customer.create');
    Route::get('/admin/customer/{customer}', CustomerEdit::class)->name('admin.customer.show');
    Route::get('/admin/customer/{customer}/edit', CustomerEdit::class)->middleware('permission:edit_customer')->name('admin.customer.edit');
});

// Customer Message
Route::middleware('permission:view_customer_message')->group(function () {
    Route::get('/admin/customer-message', CustomerMessageList::class)->name('admin.customer-message.index');
    Route::get('/admin/customer-message/{message}', CustomerMessageDetail::class)->name('admin.customer-message.detail');
    // Lampiran tiket: berkas privat, hanya lewat route ber-izin.
    Route::get('/admin/customer-message/lampiran/{lampiran}', [\App\Http\Controllers\BerkasPrivatController::class, 'lampiranTiket'])
        ->name('admin.customer-message.lampiran');
});

// Role
Route::middleware('permission:view_roles')->group(function () {
    Route::get('/admin/role', RoleList::class)->name('admin.account.role');
    Route::get('/admin/role/{role}/edit', RolePermissionEdit::class)->middleware('permission:edit_roles')->name('admin.account.role.permission');
    // Akses SATU orang — perannya plus izin khusus dirinya. Dulu jendela
    // sembul di layar Pengaturan Role; isinya sepanjang halaman, jadi diberi
    // halamannya sendiri.
    Route::get('/admin/role/akun/{user}/akses', AksesAkun::class)->middleware('permission:view_roles')->name('admin.account.role.akses');
});

// Permission
Route::middleware('permission:view_permission')->group(function () {
    Route::get('/admin/permission', PermissionList::class)->name('admin.account.permission');
    Route::get('/admin/permission/create', PermissionCreate::class)->middleware('permission:create_permission')->name('admin.account.permission.create');
    Route::get('/admin/permission/{permission}/edit', PermissionEdit::class)->middleware('permission:edit_permission')->name('admin.account.permission.edit');
});

// Log Aktivitas (error & auth) — untuk maintenance.
Route::middleware('permission:view_activity_log')->group(function () {
    Route::get('/admin/activity-log', ActivityLogList::class)->name('admin.account.activity-log');
});

// Karyawan
Route::middleware(['permission:akses_asthana', 'permission:view_karyawan'])->group(function () {
    Route::get('/admin/karyawan', KaryawanList::class)->name('admin.karyawan.index');
    Route::get('/admin/karyawan/create', KaryawanCreate::class)->middleware('permission:create_karyawan')->name('admin.karyawan.create');
    Route::get('/admin/karyawan/{user}/edit', KaryawanEdit::class)->middleware('permission:edit_karyawan')->name('admin.karyawan.edit');
});

/*
 | Cuti & Izin Saya — layar milik karyawan sendiri.
 |
 | Sengaja HANYA 'auth', tanpa izin per layar: setiap orang yang bekerja di
 | sini berhak mengajukan cuti, dan menggerbanginya dengan izin berarti tiap
 | karyawan baru harus diberi izin dulu sebelum bisa minta cuti. Datanya aman
 | karena komponennya selalu menyaring ke Auth::id(), bukan karena rutenya.
 */
Route::middleware('auth')->group(function () {
    Route::get('/admin/cuti-saya', \App\Livewire\Pages\Admin\Cuti\CutiSaya::class)
        ->name('admin.cuti.saya');

    // Lampiran (surat dokter) — cakram privat, haknya diperiksa di pengendali.
    Route::get('/admin/cuti/{pengajuan}/lampiran',
        [\App\Http\Controllers\BerkasPrivatController::class, 'lampiranCuti'])
        ->name('admin.cuti.lampiran');

    // Satu berkas dari tabel lampiran (pengajuan bisa punya beberapa).
    Route::get('/admin/cuti/berkas/{lampiran}',
        [\App\Http\Controllers\BerkasPrivatController::class, 'berkasCuti'])
        ->name('admin.cuti.berkas');
});

// Kalender Kegiatan
Route::middleware('permission:view_kegiatan')->group(function () {
    Route::get('/admin/kegiatan', \App\Livewire\Pages\Admin\Kegiatan\KegiatanKalender::class)->name('admin.kegiatan.index');
});

// Presensi
Route::middleware('permission:view_presensi')->group(function () {
    Route::get('/admin/presensi', \App\Livewire\Pages\Admin\Presensi\PresensiIndex::class)->name('admin.presensi.index');
});
Route::middleware('permission:view_all_presensi')->group(function () {
    Route::get('/admin/presensi/rekap', \App\Livewire\Pages\Admin\Presensi\PresensiRekap::class)->name('admin.presensi.rekap');
});
Route::middleware('permission:manage_presensi_setting')->group(function () {
    Route::get('/admin/presensi/pengaturan', \App\Livewire\Pages\Admin\Presensi\PresensiSetting::class)->name('admin.presensi.pengaturan');
});

// Data Akun
Route::middleware('permission:view_dataakun')->group(function () {
    Route::get('/admin/DataAkun', DataAkunList::class)->name('admin.DataAkun.index');
    Route::get('/admin/DataAkun/create', DataAkunCreate::class)->middleware('permission:create_dataakun')->name('admin.DataAkun.create');
    Route::get('/admin/DataAkun/{DataAkun}', DataAkunEdit::class)->name('admin.DataAkun.show');
    Route::get('/admin/DataAkun/{dataAkun}/edit', DataAkunEdit::class)->middleware('permission:edit_dataakun')->name('admin.DataAkun.edit');
});

// Data Product
Route::middleware('permission:view_product')->group(function () {
    Route::get('/admin/product', ProductList::class)->name('admin.product.index');
    Route::get('/admin/product/create', ProductCreate::class)->middleware('permission:create_product')->name('admin.product.create');
    Route::get('/admin/product/{product}/edit', ProductEdit::class)->middleware('permission:edit_product')->name('admin.product.edit');
});

// Jeda Layanan — menutup pemesanan baru layanan jasa tanpa menyembunyikan produknya.
// Izinnya terpisah dari izin produk supaya bisa diberikan tanpa membuka hak
// mengubah harga atau data produk.
Route::middleware('permission:view_jeda_layanan')->group(function () {
    Route::get('/admin/jeda-layanan', \App\Livewire\Pages\Admin\JedaLayanan\JedaLayananIndex::class)
        ->name('admin.jeda-layanan.index');
});

// Ebook Bonus
Route::middleware('permission:view_ebook')->group(function () {
    Route::get('/admin/ebook', \App\Livewire\Pages\Admin\Ebook\EbookList::class)->name('admin.ebook.index');
    Route::get('/admin/ebook/{ebook}/download', [\App\Http\Controllers\EbookController::class, 'download'])->name('admin.ebook.download');
    Route::get('/admin/ebook/create', \App\Livewire\Pages\Admin\Ebook\EbookCreate::class)->middleware('permission:create_ebook')->name('admin.ebook.create');
    Route::get('/admin/ebook/{ebook}/edit', \App\Livewire\Pages\Admin\Ebook\EbookEdit::class)->middleware('permission:edit_ebook')->name('admin.ebook.edit');
});

// Data Banners
Route::middleware('permission:view_banners')->group(function () {
    Route::get('/admin/DataBanners', BannersList::class)->name('admin.Banners.index');
    Route::get('/admin/DataBanners/create', BannersCreate::class)->middleware('permission:create_banners')->name('admin.Banners.create');
    // Detail = jendela di halaman daftar (dulu memuat halaman UBAH hanya dengan izin lihat).
    Route::get('/admin/DataBanners/{Banners}', BannersList::class)->name('admin.Banners.show');
    Route::get('/admin/DataBanners/{Banners}/edit', BannersEdit::class)->middleware('permission:edit_banners')->name('admin.Banners.edit');
});

// Data Testimoni
Route::middleware('permission:view_testimoni')->group(function () {
    Route::get('/admin/DataTestimoni', TestimoniList::class)->name('admin.testimoni.index');
    Route::get('/admin/DataTestimoni/create', TestimoniCreate::class)->middleware('permission:create_testimoni')->name('admin.testimoni.create');
    // Detail = jendela di halaman daftar (dulu memuat halaman UBAH hanya dengan izin lihat).
    Route::get('/admin/DataTestimoni/{testimoni}', TestimoniList::class)->name('admin.testimoni.show');
    Route::get('/admin/DataTestimoni/{testimoni}/edit', TestimoniEdit::class)->middleware('permission:edit_testimoni')->name('admin.testimoni.edit');
});

// Moderasi ulasan produk (izin tersendiri, tidak bergantung pada testimoni).
Route::middleware('permission:view_productreview')->group(function () {
    Route::get('/admin/ulasan-produk', \App\Livewire\Pages\Admin\ProductReview\ReviewModeration::class)->name('admin.reviews.index');
});

// Blog / Artikel
Route::middleware('permission:view_blog')->group(function () {
    Route::get('/admin/blog', \App\Livewire\Pages\Admin\Blog\BlogList::class)->name('admin.blog.index');
    Route::get('/admin/blog/kategori', \App\Livewire\Pages\Admin\Blog\CategoryList::class)->name('admin.blog.categories');
    Route::get('/admin/blog/create', \App\Livewire\Pages\Admin\Blog\BlogCreate::class)->middleware('permission:create_blog')->name('admin.blog.create');
    Route::get('/admin/blog/{post}/edit', \App\Livewire\Pages\Admin\Blog\BlogEdit::class)->middleware('permission:edit_blog')->name('admin.blog.edit');
});

// Data Product Bundling
Route::middleware('permission:view_bundlings')->group(function () {
    Route::get('/admin/DataBundlings', ProductBundlingsList::class)->name('admin.Bundlings.index');
    Route::get('/admin/DataBundlings/create', ProductBundlingsCreate::class)->middleware('permission:create_bundlings')->name('admin.Bundlings.create');
    Route::get('/admin/DataBundlings/{ProductBundlings}', ProductBundlingsEdit::class)->name('admin.Bundlings.show');
    Route::get('/admin/DataBundlings/{ProductBundlings}/edit', ProductBundlingsEdit::class)->middleware('permission:edit_bundlings')->name('admin.Bundlings.edit');
});

// Cashflow
Route::middleware('permission:view_cashflow')->group(function () {
    Route::get('/admin/cashflow', CashFlowList::class)->name('admin.cashflow.index');
    Route::get('/admin/cashflow/{cashflow}', CashFlowDetail::class)->name('admin.cashflow.detail');
});

// Data Spending
Route::middleware('permission:view_spending')->group(function () {
    Route::get('/admin/spending', SpendingList::class)->name('admin.spending.index');
    // Lampiran nota/faktur: berkas sensitif, hanya lewat route ber-izin.
    Route::get('/admin/spending/{spending}/lampiran/{index?}', [\App\Http\Controllers\BerkasPrivatController::class, 'lampiranSpending'])
        ->name('admin.spending.lampiran');
    Route::get('/admin/spending/create', SpendingCreate::class)->middleware('permission:create_spending')->name('admin.spending.create');
    Route::get('/admin/spending/{id}/edit', SpendingEdit::class)->middleware('permission:edit_spending')->name('admin.spending.edit');
});

// Data Modal
Route::middleware('permission:view_modal')->group(function () {
    Route::get('/admin/modal', \App\Livewire\Pages\Admin\Modal\ModalList::class)->name('admin.modal.index');
});

// Data Pemasukan Lainnya
Route::middleware('permission:view_pemasukan')->group(function () {
    Route::get('/admin/pemasukan', \App\Livewire\Pages\Admin\Pemasukan\PemasukanList::class)->name('admin.pemasukan.index');
});

// Harga Modal Akun (private)
Route::middleware('permission:view_harga_modal')->group(function () {
    Route::get('/admin/harga-modal', \App\Livewire\Pages\Admin\HargaModal\HargaModalList::class)->name('admin.hargamodal.index');
});

// Data Loan & Pengembalian (satu modul Peminjaman)
Route::middleware('permission:view_loan')->group(function () {
    Route::get('/admin/loan', LoanList::class)->name('admin.loan.index');
    Route::get('/admin/loan/create', LoanCreate::class)->middleware('permission:create_loan')->name('admin.loan.create');
    Route::get('/admin/loan/{id}/edit', LoanEdit::class)->middleware('permission:edit_loan')->name('admin.loan.edit');

    Route::get('/admin/pengembalian', PengembalianList::class)->name('admin.pengembalian.index');
    Route::get('/admin/pengembalian/create', PengembalianCreate::class)->middleware('permission:create_loan')->name('admin.pengembalian.create');
    Route::get('/admin/pengembalian/{id}/edit', PengembalianEdit::class)->middleware('permission:edit_loan')->name('admin.pengembalian.edit');
});

// Data Gaji Karyawan
Route::middleware('permission:view_gajikaryawan')->group(function () {
    Route::get('/admin/GajiKaryawan', GajiKaryawansList::class)->name('admin.gajikaryawan.index');
    Route::get('/admin/GajiKaryawan/create', GajiKaryawansCreate::class)->middleware('permission:create_gajikaryawan')->name('admin.gajikaryawan.create');
    Route::get('/admin/GajiKaryawan/{gajikaryawan}/edit', GajiKaryawansEdit::class)->middleware('permission:edit_gajikaryawan')->name('admin.gajikaryawan.edit');
});

// Penyelesaian Task (admin): kelola task + pool bonus per periode
Route::middleware('permission:manage_task')->group(function () {
    Route::get('/admin/penyelesaian-task', \App\Livewire\Pages\Admin\PenyelesaianTask\PenyelesaianTaskList::class)->name('admin.penyelesaian-task.index');
});

// Task Saya (semua karyawan): lihat & kerjakan task miliknya
Route::middleware('permission:view_task')->group(function () {
    Route::get('/admin/task-saya', \App\Livewire\Pages\Admin\Task\TaskSayaList::class)->name('admin.task-saya.index');
});

// Lowongan Pekerjaan
Route::middleware(['permission:akses_asthana', 'permission:view_lowongan'])->group(function () {
    Route::get('/admin/lowongan', LowonganPekerjaanList::class)->name('admin.lowongan.index');
    Route::get('/admin/lowongan/create', LowonganPekerjaanCreate::class)->middleware('permission:create_lowongan')->name('admin.lowongan.create');
    Route::get('/admin/lowongan/{lowongan}/edit', LowonganPekerjaanEdit::class)->middleware('permission:edit_lowongan')->name('admin.lowongan.edit');
});

// Pelamar Kerja
Route::middleware(['permission:akses_asthana', 'permission:view_pelamar'])->group(function () {
    Route::get('/admin/pelamar', PelamarKerjaList::class)->name('admin.pelamar.index');
    Route::get('/admin/pelamar/{id}', PelamarKerjaDetail::class)->name('admin.pelamar.detail');
    // CV & surat lamaran memuat data pribadi — wajib lewat route ber-izin.
    Route::get('/admin/pelamar/{pelamar}/cv', [\App\Http\Controllers\BerkasPrivatController::class, 'cvPelamar'])
        ->name('admin.pelamar.cv');
    Route::get('/admin/pelamar/{pelamar}/surat', [\App\Http\Controllers\BerkasPrivatController::class, 'suratPelamar'])
        ->name('admin.pelamar.surat');
    Route::get('/admin/pelamar/{pelamar}/lampiran', [\App\Http\Controllers\BerkasPrivatController::class, 'lampiranPelamar'])
        ->name('admin.pelamar.lampiran');
});

// Promo
Route::middleware('permission:view_promo')->group(function () {
    Route::get('/admin/promo', PromoList::class)->name('admin.promo.index');
    Route::get('/admin/promo/create', PromoCreate::class)->middleware('permission:create_promo')->name('admin.promo.create');
    Route::get('/admin/promo/{promo}/edit', PromoEdit::class)->middleware('permission:edit_promo')->name('admin.promo.edit');
});

// Pesan Masuk
Route::middleware(['permission:akses_asthana', 'permission:view_message'])->group(function () {
    Route::get('/admin/message', MessageList::class)->name('admin.message.index');
    Route::get('/admin/message/{message}', MessageDetail::class)->name('admin.message.detail');
});

/*
 | Isi situs profil PT. Asthana Cipta Mandiri (portofolio, berita, klien,
 | testimoni, tim). Situsnya statis dan membaca isi ini lewat
 | /api/situs/*. Rute tulis didaftarkan SEBELUM {id} supaya "tulis" tidak
 | terbaca sebagai nomor.
 */
/*
 | Mode Asthana (padanan mode Orcha): situs, karyawan, lowongan, pelamar, pesan
 | masuk — semuanya di balik izin gerbang 'akses_asthana' + izin layarnya.
 */
Route::middleware('permission:akses_asthana')
    ->get('/admin/asthana', \App\Livewire\Pages\Admin\Asthana\AsthanaDashboard::class)
    ->name('admin.asthana.dashboard');

// Persetujuan cuti & izin karyawan — di mode Asthana, bersama data karyawan.
Route::middleware(['permission:akses_asthana', 'permission:approve_cuti'])
    ->get('/admin/asthana/cuti', \App\Livewire\Pages\Admin\Asthana\CutiApproval::class)
    ->name('admin.asthana.cuti');

Route::middleware(['permission:akses_asthana', 'permission:kelola_situs_asthana'])->prefix('admin/asthana')->name('admin.asthana.')->group(function () {
    $tulisan = \App\Livewire\Pages\Admin\Asthana\AsthanaTulisanList::class;
    $form = \App\Livewire\Pages\Admin\Asthana\AsthanaTulisanForm::class;

    foreach (['portofolio', 'berita'] as $jenis) {
        Route::get("/{$jenis}", $tulisan)->defaults('jenis', $jenis)->name($jenis);
        Route::get("/{$jenis}/tulis", $form)->defaults('jenis', $jenis)->name("{$jenis}.tulis");
        Route::get("/{$jenis}/{id}/ubah", $form)->defaults('jenis', $jenis)->whereNumber('id')->name("{$jenis}.ubah");
    }

    Route::get('/{jenis}', \App\Livewire\Pages\Admin\Asthana\AsthanaDaftarList::class)
        ->whereIn('jenis', ['klien', 'testimoni', 'tim', 'karyawan'])
        ->name('daftar');
});

/*
|--------------------------------------------------------------------------
| Arsip Surat
|--------------------------------------------------------------------------
|
| Mode Arsip Surat (padanan mode Orcha & mode Asthana): buku agenda surat
| masuk & keluar, klasifikasinya, disposisinya, dan pindaiannya. Datanya di
| basis data lemon sendiri, bukan lewat API.
|
| Penjaganya izin gerbang 'akses_arsip_surat' DITAMBAH izin per layar. Menu
| yang disembunyikan di bilah samping bukan pengaman; penjagaan sebenarnya
| ada di sini.
|
| URUTAN PENTING: 'daftar', 'catat', dan 'klasifikasi' didaftarkan SEBELUM
| '/{surat}', kalau tidak kata-kata itu terbaca sebagai nomor surat dan
| seluruh layar selain dasbor berakhir 404 — tanpa petunjuk apa pun bahwa
| penyebabnya urutan rute. whereNumber() di '{surat}' menjadi jaring
| keduanya.
*/
Route::middleware('permission:akses_arsip_surat')
    ->get('/admin/arsip-surat', \App\Livewire\Pages\Admin\Surat\SuratDashboard::class)
    ->name('admin.surat.dashboard');

Route::middleware(['permission:akses_arsip_surat', 'permission:view_surat'])
    ->prefix('admin/arsip-surat')->name('admin.surat.')->group(function () {
        Route::get('/daftar', \App\Livewire\Pages\Admin\Surat\SuratList::class)->name('index');

        /*
         | Ekspor DIDAFTARKAN DI ATAS /{surat}.
         |
         | Rute /{surat} memang sudah dibatasi whereNumber, tetapi menaruh
         | rute berkata di bawahnya adalah kebiasaan yang cepat atau lambat
         | menggigit begitu ada satu rute yang lupa dibatasi.
         */
        Route::get('/ekspor/excel', [\App\Http\Controllers\Admin\SuratEksporController::class, 'excel'])
            ->name('ekspor.excel');
        Route::get('/ekspor/pdf', [\App\Http\Controllers\Admin\SuratEksporController::class, 'pdf'])
            ->name('ekspor.pdf');
        Route::get('/{surat}/lembar-disposisi', [\App\Http\Controllers\Admin\SuratEksporController::class, 'lembarDisposisi'])
            ->whereNumber('surat')->name('lembar-disposisi');

        Route::middleware('permission:kelola_klasifikasi_surat')
            ->get('/klasifikasi', \App\Livewire\Pages\Admin\Surat\KlasifikasiList::class)
            ->name('klasifikasi');

        // Penyusutan arsip. Layarnya boleh DILIHAT pemegang view_surat —
        // daftar jatuh tempo itu informasi arsip biasa; yang dijaga izin
        // tersendiri adalah membuat berita acaranya (di dalam komponen).
        Route::get('/pemusnahan', \App\Livewire\Pages\Admin\Surat\PemusnahanList::class)
            ->name('pemusnahan');
        Route::get('/pemusnahan/{pemusnahan}/cetak', [\App\Http\Controllers\Admin\SuratEksporController::class, 'beritaAcara'])
            ->whereNumber('pemusnahan')->name('berita-acara');

        Route::middleware('permission:create_surat')
            ->get('/catat/{arah?}', \App\Livewire\Pages\Admin\Surat\SuratForm::class)
            ->whereIn('arah', ['masuk', 'keluar'])
            ->name('create');

        Route::middleware('permission:edit_surat')
            ->get('/{surat}/ubah', \App\Livewire\Pages\Admin\Surat\SuratForm::class)
            ->whereNumber('surat')
            ->name('edit');

        // Pindaian surat: disajikan dari disk PRIVAT lewat route ber-izin,
        // bukan dari URL publik yang berlaku selamanya tanpa login.
        Route::get('/{surat}/lampiran/{lampiran}', [\App\Http\Controllers\BerkasPrivatController::class, 'lampiranSurat'])
            ->whereNumber(['surat', 'lampiran'])
            ->name('lampiran');

        Route::get('/{surat}', \App\Livewire\Pages\Admin\Surat\SuratDetail::class)
            ->whereNumber('surat')
            ->name('detail');
    });

/*
|--------------------------------------------------------------------------
| Orcha Journey
|--------------------------------------------------------------------------
|
| Halaman ini menggambar data milik aplikasi Orcha Journey — basis datanya
| tetap di sana, lemon hanya memanggil API-nya. Tujuannya supaya admin cukup
| satu akun dan tidak berpindah aplikasi.
|
| Penjaganya permission 'akses_orcha'. Tombol yang disembunyikan di sidebar
| bukan pengaman; penjagaan sebenarnya ada di sini.
|
*/
/*
| Pratinjau berkas yang BARU diunggah dan belum disimpan.
|
| Menggantikan pratinjau bawaan Livewire, yang alamatnya berakhiran nama
| berkas asli (.../xxxx.jpg?expires=...&signature=...). Lapisan pengoptimal
| gambar di hosting membuang query string dari setiap alamat berakhiran
| ekstensi gambar, padahal izin akses Livewire dititipkan di sana — akibatnya
| SELURUH pratinjau unggahan di panel admin tampil sebagai gambar rusak.
|
| Nama berkasnya disandikan base64url, jadi jalur ini tidak pernah berakhiran
| ekstensi gambar dan tidak ada yang perlu dititipkan di query.
|
| Wajib login: folder unggahan sementara menampung berkas milik SEMUA admin
| yang sedang mengisi formulir, termasuk bukti pembayaran.
*/
/*
| UNGGAH BERPOTONGAN — satu berkas dikirim sepotong demi sepotong.
|
| Tidak di belakang `auth`: layar unggah milik pelanggan (/cek/{token}) tidak
| memakai login sama sekali, dan pelanggan yang sambungannya putus justru yang
| paling butuh bisa menyambung. Yang menjaganya bukan login melainkan SESI —
| id unggahan hanya dikenali oleh peramban yang memulainya, dan id yang tidak
| ada di sesi dijawab 404.
|
| Throttle-nya longgar dengan sengaja: satu berkas 100 MB berarti 50 permintaan
| potongan, dan admin bisa mengunggah beberapa berkas sekaligus.
*/
Route::middleware('throttle:300,1')->prefix('unggah')->name('unggah.')->group(function () {
    Route::post('/mulai', [UnggahPotonganController::class, 'mulai'])->name('mulai');
    Route::get('/{id}', [UnggahPotonganController::class, 'keadaan'])->name('keadaan');
    Route::patch('/{id}', [UnggahPotonganController::class, 'tambah'])->name('tambah');
    Route::post('/{id}/selesai', [UnggahPotonganController::class, 'selesai'])->name('selesai');
    Route::delete('/{id}', [UnggahPotonganController::class, 'batal'])->name('batal');
});

Route::middleware('auth')
    ->get('/admin/pratinjau-unggahan/{sandi}', PratinjauUnggahanController::class)
    ->name('pratinjau.unggahan');

Route::middleware('permission:akses_orcha')->group(function () {
    Route::get('/admin/orcha/dashboard', OrchaDashboard::class)->name('admin.orcha.dashboard');
    Route::get('/admin/orcha/pendaftaran', OrchaPendaftaranList::class)->name('admin.orcha.pendaftaran');
    Route::get('/admin/orcha/pendaftaran-manifes', [OrchaEksporController::class, 'manifesDaftar'])->name('admin.orcha.pendaftaran.manifes');

    /*
     | Manifes yang SAMA dalam bentuk Excel.
     |
     | PDF dibawa berdiri di parkiran; Excel disaring dan dihitung di laptop.
     | Bahannya satu penolong yang sama, supaya isinya tidak pernah berbeda.
     */
    Route::get('/admin/orcha/pendaftaran-manifes-excel', [OrchaEksporController::class, 'manifesExcel'])
        ->name('admin.orcha.pendaftaran.manifes.excel');

    /*
     | Rekap daftar pendaftaran untuk kantor — bukan manifes tour leader.
     |
     | Dua berkas untuk dua pembaca. Manifes di atas berisi nama peserta dan
     | titik jemput; yang ini berisi angka uang per pemesanan. Sebelumnya hanya
     | ada yang pertama, jadi rekap bulanan disalin tangan dari layar.
     */
    Route::get('/admin/orcha/pendaftaran-rekap', [OrchaEksporController::class, 'pendaftaranRekap'])
        ->name('admin.orcha.pendaftaran.rekap');
    /*
     | HARUS SEBELUM /{pendaftaran} — tanpa ini "daftarkan" terbaca sebagai
     | nomor pendaftaran, dan halaman ini tidak pernah bisa dibuka.
     |
     | Jebakan yang sama sudah pernah kena di jalur API, pada "perhatian".
     |
     | Isinya: mendaftarkan rombongan private trip dan study tour. Keduanya
     | tidak pernah lewat formulir publik — harganya dirundingkan dan seluruh
     | percakapannya di WhatsApp. Tetapi begitu disepakati, rombongannya harus
     | masuk sistem: tanpa itu ia tidak punya kode pemesanan, tidak bisa
     | mengisi riwayat kesehatan, tidak masuk manifes, dan tidak terhitung di
     | laporan keuntungan.
     */
    Route::get('/admin/orcha/pendaftaran/daftarkan', \App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan::class)
        ->name('admin.orcha.pendaftaran.daftarkan');

    Route::get('/admin/orcha/pendaftaran/{pendaftaran}', OrchaPendaftaranDetail::class)->name('admin.orcha.pendaftaran.detail');
    // Melengkapi nama peserta: halaman tersendiri, karena rombongan bisa berisi
    // puluhan orang dan daftar sepanjang itu sesak di dalam jendela kecil.
    /*
     | Bantu bayar: HALAMAN sendiri, bukan panel di dalam rincian.
     |
     | Diminta pemilik proyek 24 Des 2026, dan alasannya sama dengan yang
     | sudah berlaku untuk sewa sejak 22 Des: rincian pendaftaran adalah
     | halaman panjang, dan borang yang terbuka di tengahnya mendorong
     | separuh isinya ke bawah layar tepat saat admin berbicara di telepon.
     */
    Route::get('/admin/orcha/pendaftaran/{pendaftaran}/bantu-bayar', \App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranBantuBayar::class)
        ->name('admin.orcha.pendaftaran.bantu-bayar');
    Route::get('/admin/orcha/pendaftaran/{pendaftaran}/peserta', OrchaPesertaForm::class)->name('admin.orcha.pendaftaran.peserta');
    Route::get('/admin/orcha/pendaftaran/{pendaftaran}/peserta/templat', [OrchaEksporController::class, 'templatPeserta'])->name('admin.orcha.pendaftaran.peserta.templat');
    // Riwayat kesehatan: halaman tersendiri karena isinya panjang, dan
    // pembukaannya dicatat di sisi Orcha.
    Route::get('/admin/orcha/pendaftaran/{pendaftaran}/riwayat-kesehatan', OrchaRiwayatKesehatan::class)->name('admin.orcha.pendaftaran.kesehatan');
    Route::get('/admin/orcha/galeri', \App\Livewire\Pages\Admin\Orcha\Galeri\OrchaGaleriList::class)->name('admin.orcha.galeri');
    Route::get('/admin/orcha/pendaftaran/{pendaftaran}/surat-penggantian', [OrchaEksporController::class, 'suratPenggantian'])->name('admin.orcha.pendaftaran.surat-penggantian');
    Route::get('/admin/orcha/pendaftaran/{pendaftaran}/ekspor/excel', [OrchaEksporController::class, 'excel'])->name('admin.orcha.pendaftaran.excel');
    Route::get('/admin/orcha/pendaftaran/{pendaftaran}/ekspor/pdf', [OrchaEksporController::class, 'pdf'])->name('admin.orcha.pendaftaran.pdf');
    Route::get('/admin/orcha/pendaftaran/{pendaftaran}/kwitansi', [OrchaEksporController::class, 'kwitansi'])->name('admin.orcha.pendaftaran.kwitansi');
    // Surat tagihan: berkas yang dibawa bendahara untuk mencairkan uang.
    // ?jenis=dp|pelunasan|angsuran|sebagian (&nominal= untuk 'sebagian').
    Route::get('/admin/orcha/pendaftaran/{pendaftaran}/tagihan', [OrchaEksporController::class, 'tagihan'])->name('admin.orcha.pendaftaran.tagihan');
    Route::get('/admin/orcha/penyewaan', OrchaPenyewaanList::class)->name('admin.orcha.penyewaan');
    /*
     | Mencatat sewa yang masuk lewat telepon atau WhatsApp.
     |
     | Didaftarkan SEBELUM rute /penyewaan/{penyewaan} di bawahnya — kalau
     | tidak, "baru" akan tertangkap sebagai nomor penyewaan dan halamannya
     | tidak pernah terbuka.
     */
    Route::get('/admin/orcha/penyewaan/baru', \App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBaru::class)
        ->name('admin.orcha.penyewaan.baru');
    Route::get('/admin/orcha/penyewaan/rekap-batal', \App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaRekapBatalSewa::class)
        ->name('admin.orcha.penyewaan.rekap-batal');
    Route::get('/admin/orcha/penyewaan/{penyewaan}', OrchaPenyewaanDetail::class)->name('admin.orcha.penyewaan.detail');
    Route::get('/admin/orcha/penyewaan/{penyewaan}/bantu-bayar', \App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBantuBayar::class)
        ->name('admin.orcha.penyewaan.bantu-bayar');
    Route::get('/admin/orcha/penyewaan/{penyewaan}/serah-terima', OrchaSerahTerimaForm::class)->name('admin.orcha.penyewaan.serah-terima');
    Route::get('/admin/orcha/penyewaan/{penyewaan}/kwitansi', [OrchaEksporController::class, 'kwitansiSewa'])->name('admin.orcha.penyewaan.kwitansi');
    // Surat tagihan sewa: pasangan kwitansi di atas, bukan penggantinya.
    // ?jenis=dp|pelunasan|angsuran|sebagian (&nominal= untuk 'sebagian').
    Route::get('/admin/orcha/penyewaan/{penyewaan}/tagihan', [OrchaEksporController::class, 'tagihanSewa'])->name('admin.orcha.penyewaan.tagihan');
    Route::get('/admin/orcha/pembayaran', OrchaPembayaranList::class)->name('admin.orcha.pembayaran');
    Route::get('/admin/orcha/pembayaran/{pembayaran}/cek', OrchaPembayaranCek::class)->name('admin.orcha.pembayaran.cek');
    Route::get('/admin/orcha/pembatalan', OrchaPembatalanList::class)->name('admin.orcha.pembatalan');
    Route::get('/admin/orcha/pembatalan/{id}', OrchaPembatalanDetail::class)->name('admin.orcha.pembatalan.detail');
    Route::get('/admin/orcha/pesan', OrchaPesanList::class)->name('admin.orcha.pesan');

    /*
     | Peserta kuis "Find Your Journey" di website Orcha.
     |
     | Hanya MEMBACA — tidak ada rute ubah maupun hapus. Tidak ada keadaan
     | yang perlu diurus admin di sini: yang dibutuhkan sesudah pameran cuma
     | melihat siapa saja yang mengisi dan membawa daftarnya keluar.
     */
    Route::get('/admin/orcha/find-your-journey', OrchaFyjList::class)->name('admin.orcha.find-your-journey');

    /*
     | Satu peserta, dikunci VOUCHER — bukan id baris.
     |
     | Voucher itulah yang ada di tangan peserta dan di layar hasil yang
     | difotonya, jadi ia satu-satunya penanda yang bisa dibacakan lewat
     | telepon. Alamat halaman ini pun lalu bisa dirakit dari kode yang
     | disebut peserta, tanpa mencari barisnya lebih dulu.
     |
     | Polanya dibatasi sama dengan yang divalidasi Orcha saat menyimpan,
     | supaya alamat yang salah berhenti di penghalaan — bukan jadi panggilan
     | API yang pasti gagal.
     */
    Route::get('/admin/orcha/find-your-journey/{voucher}', OrchaFyjDetail::class)
        ->where('voucher', 'ORCHA-[A-Z0-9]{3,16}')
        ->name('admin.orcha.find-your-journey.detail');

    /*
     | Jejak audit: siapa mengubah apa, kapan.
     |
     | Hanya membaca. Tidak ada rute hapus, dan itu disengaja — catatan audit
     | yang bisa dihapus dari layar bukan catatan audit.
     */
    Route::get('/admin/orcha/jejak-audit', OrchaJejakAuditList::class)->name('admin.orcha.jejak-audit');
    Route::get('/admin/orcha/pesan/{id}', OrchaPesanDetail::class)->name('admin.orcha.pesan.detail');
    /*
     | Pembagian kursi kendaraan & kamar, per ROMBONGAN.
     |
     | Satuannya rombongan, bukan pendaftaran — dan itu yang membuat layar ini
     | perlu ada sendiri. Satu bus mengangkut peserta dari banyak pemesanan
     | sekaligus; dikerjakan dari halaman pendaftaran, dua admin yang membuka
     | dua pemesanan berbeda sama-sama menaruh orangnya di "Bus 1 kursi 5"
     | tanpa bisa melihat bentrokannya.
     |
     | {keberangkatan} adalah id ANGKA keberangkatan di Orcha, bukan UUID.
     */
    Route::get('/admin/orcha/rombongan/{keberangkatan}/pembagian',
        \App\Livewire\Pages\Admin\Orcha\Pembagian\OrchaPembagianRombongan::class)
        ->whereNumber('keberangkatan')
        ->name('admin.orcha.pembagian');

    /*
     | Rombongan dari sudut HARI H, bukan dari sudut penempatannya.
     |
     | Pembagian menjawab "siapa duduk di mana"; layar ini menjawab "siapa yang
     | sudah naik", dan itu pertanyaan yang berbeda — ditanyakan di parkiran,
     | lewat ponsel, oleh orang yang sedang berdiri. Alamatnya sengaja berbagi
     | awalan /rombongan/{keberangkatan} dengan pembagian, karena keduanya
     | memandang satu rombongan yang sama.
     |
     | Jalurnya ber-?bus= supaya bisa dikirim ke tour leader masing-masing bus.
     */
    Route::get('/admin/orcha/rombongan/{keberangkatan}',
        \App\Livewire\Pages\Admin\Orcha\Rombongan\OrchaRombonganHariH::class)
        ->whereNumber('keberangkatan')
        ->name('admin.orcha.rombongan');

    /*
     | Dua berkas untuk dua tangan yang berbeda.
     |
     | Denah kursi dibawa sopir dan tour leader; daftar kamar diserahkan ke
     | resepsionis hotel. Keduanya TIDAK memuat data kesehatan, jadi tidak
     | menuntut izin itu — isinya nama, nomor kursi, kamar, dan titik jemput.
     */
    Route::get('/admin/orcha/rombongan/{keberangkatan}/denah-kursi',
        [OrchaEksporController::class, 'denahKursi'])
        ->whereNumber('keberangkatan')
        ->name('admin.orcha.pembagian.kursi');

    Route::get('/admin/orcha/rombongan/{keberangkatan}/daftar-kamar',
        [OrchaEksporController::class, 'daftarKamar'])
        ->whereNumber('keberangkatan')
        ->name('admin.orcha.pembagian.kamar');

    // Keduanya sekaligus, untuk rombongan yang kursinya DAN kamarnya sudah
    // dibagi. Satu berkas berarti kedua bagiannya pasti menggambarkan keadaan
    // yang sama pada jam yang sama — dua unduhan terpisah tidak menjamin itu.
    Route::get('/admin/orcha/rombongan/{keberangkatan}/kursi-kamar',
        [OrchaEksporController::class, 'lembarRombongan'])
        ->whereNumber('keberangkatan')
        ->name('admin.orcha.pembagian.kursi-kamar');

    Route::get('/admin/orcha/paket-wisata', OrchaPaketList::class)->name('admin.orcha.paket');
    Route::get('/admin/orcha/paket-wisata/tambah', OrchaPaketForm::class)->name('admin.orcha.paket.tambah');
    Route::get('/admin/orcha/paket-wisata/{paket}/ubah', OrchaPaketForm::class)->name('admin.orcha.paket.ubah');

    Route::get('/admin/orcha/keuntungan', OrchaKeuntunganList::class)->name('admin.orcha.keuntungan');
    Route::get('/admin/orcha/keuntungan-sewa', \App\Livewire\Pages\Admin\Orcha\KeuntunganSewa\OrchaKeuntunganSewaList::class)->name('admin.orcha.keuntungan-sewa');

    // RAB & itinerary private trip, beserta master harga yang dipakainya.
    Route::get('/admin/orcha/rab', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaRabList::class)->name('admin.orcha.rab');
    // Didaftarkan SEBELUM /rab/{rab}: "tambah" bukan angka, jadi whereNumber
    // sudah melindunginya — tetapi urutan yang terbaca sama dengan urutan yang
    // berlaku menghemat satu pertanyaan tiap kali rutenya dibaca lagi.
    Route::get('/admin/orcha/rab/tambah', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaRabForm::class)
        ->name('admin.orcha.rab.tambah');
    // Trip selesai yang uangnya masih menggantung. Sama seperti "tambah":
    // bukan angka, jadi ia tidak tertelan /rab/{rab}.
    Route::get('/admin/orcha/rab/tunggakan', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaRabTunggakan::class)
        ->name('admin.orcha.rab.tunggakan');
    Route::get('/admin/orcha/rab/{rab}/ubah', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaRabForm::class)
        ->whereNumber('rab')->name('admin.orcha.rab.ubah');
    Route::get('/admin/orcha/rab/{rab}', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaRabSusun::class)
        ->whereNumber('rab')->name('admin.orcha.rab.susun');
    Route::get('/admin/orcha/rab/{rab}/pdf', [OrchaEksporController::class, 'rab'])
        ->whereNumber('rab')->name('admin.orcha.rab.pdf');
    // Lembar kerja rekap: untuk DIHITUNG ULANG, bukan dibaca. PDF-nya sudah
    // ada untuk yang kedua.
    Route::get('/admin/orcha/rab/{rab}/rekap-excel', [OrchaEksporController::class, 'rabRekap'])
        ->whereNumber('rab')->name('admin.orcha.rab.rekap.excel');
    // Rekap pengeluaran sesudah trip jalan: RAB vs tagihan vendor vs yang
    // dibayar. Dua segmen, jadi tidak tertelan /rab/{rab}.
    Route::get('/admin/orcha/rab/{rab}/rekap', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaRabRekap::class)
        ->whereNumber('rab')->name('admin.orcha.rab.rekap');
    Route::get('/admin/orcha/master-harga', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaMasterHargaList::class)->name('admin.orcha.master-harga');

    /*
     | Keuangan trip: rencana (RAB) lawan kenyataan (pendaftaran + tagihan).
     |
     | IZIN SENDIRI, dan itu seluruh alasannya dipisah dari RAB & Itinerary.
     | Daftar RAB dipakai siapa pun yang menyusun penawaran; layar ini
     | menyebut untung perusahaan, dan hanya bagian keuangan yang boleh
     | membukanya. Penjaganya di sini — bukan tombol yang disembunyikan di
     | sidebar.
     |
     | Dua izin sekaligus: 'akses_orcha' dari grup ini, plus izin keuangannya
     | sendiri. Memberi izin keuangan kepada yang belum punya akses Orcha
     | tidak membuka apa pun, dan itu memang yang diinginkan.
     */
    Route::middleware('permission:view_orcha_keuangan_trip')->group(function () {
        Route::get('/admin/orcha/keuangan-trip',
            \App\Livewire\Pages\Admin\Orcha\Keuangan\KeuanganTripList::class)
            ->name('admin.orcha.keuangan-trip');

        Route::get('/admin/orcha/keuangan-trip/{rab}',
            \App\Livewire\Pages\Admin\Orcha\Keuangan\KeuanganTripDetail::class)
            ->whereNumber('rab')->name('admin.orcha.keuangan-trip.rincian');
    });

    // Tanggal merah yang dihargai seperti akhir pekan — pasangan
    // kolom "harga akhir pekan" di master harga.
    Route::get('/admin/orcha/hari-libur', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaHariLiburList::class)->name('admin.orcha.hari-libur');

    /*
     | Musim harga — Nataru, Lebaran, long weekend.
     |
     | Sengaja bertetangga dengan hari-libur di berkas ini karena keduanya
     | mudah tertukar, dan BUKAN hal yang sama: hari libur memakai tarif
     | akhir pekan, musim punya angkanya sendiri per harga. Yang tertukar
     | membuat Nataru dibayar tarif hari Sabtu.
     |
     | /musim-harga/{musim}/isi didaftarkan setelah /musim-harga, dan
     | tidak akan tertelan: ia punya dua segmen.
     */
    Route::get('/admin/orcha/musim-harga', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaMusimHargaList::class)->name('admin.orcha.musim-harga');
    Route::get('/admin/orcha/musim-harga/{musim}/isi', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaMusimHargaIsi::class)->name('admin.orcha.musim-harga.isi');
    /*
     | Rute bertambah DI ATAS /master-harga-pdf dan di bawah /master-harga,
     | keduanya tanpa parameter — jadi urutannya tidak menentukan apa pun di
     | sini. Yang penting /master-harga/tambah mendahului /master-harga/{id}.
     */
    Route::get('/admin/orcha/master-harga/tambah', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaMasterHargaForm::class)->name('admin.orcha.master-harga.tambah');
    Route::get('/admin/orcha/master-harga/{harga}/ubah', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaMasterHargaForm::class)->name('admin.orcha.master-harga.ubah');
    Route::get('/admin/orcha/master-harga/{harga}/riwayat', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaMasterHargaRiwayat::class)->name('admin.orcha.master-harga.riwayat');
    Route::get('/admin/orcha/master-harga-riwayat', \App\Livewire\Pages\Admin\Orcha\Rab\OrchaMasterHargaRiwayat::class)->name('admin.orcha.master-harga.riwayat-semua');

    Route::get('/admin/orcha/master-harga-pdf', [OrchaEksporController::class, 'masterHarga'])->name('admin.orcha.master-harga.pdf');
    // Vendor bertetangga dengan Master Harga: nomor yang disimpan di sini
    // yang muncul di tiap baris harga, di rincian biaya RAB, dan di PDF
    // internal.
    Route::get('/admin/orcha/vendor', \App\Livewire\Pages\Admin\Orcha\Vendor\OrchaVendorList::class)->name('admin.orcha.vendor');
    // Sebelum /vendor/{vendor}: rute berparameter yang terdaftar lebih dulu
    // menelan rute bernama.
    Route::get('/admin/orcha/vendor-pdf', [OrchaEksporController::class, 'vendor'])->name('admin.orcha.vendor.pdf');
    /*
     | Rute bertambah DI ATAS rute berparameter.
     |
     | /vendor/tambah harus terdaftar sebelum /vendor/{vendor}; dibalik,
     | "tambah" terbaca sebagai id vendor dan halamannya galat 404 — lihat
     | catatan yang sama di routes/api.php Orcha untuk /rab/katalog.
     */
    Route::get('/admin/orcha/vendor/tambah', \App\Livewire\Pages\Admin\Orcha\Vendor\OrchaVendorForm::class)->name('admin.orcha.vendor.tambah');
    Route::get('/admin/orcha/vendor/{vendor}/ubah', \App\Livewire\Pages\Admin\Orcha\Vendor\OrchaVendorForm::class)->name('admin.orcha.vendor.ubah');
    Route::get('/admin/orcha/vendor/{vendor}', \App\Livewire\Pages\Admin\Orcha\Vendor\OrchaVendorDetail::class)->name('admin.orcha.vendor.detail');

    /*
     | Vendor SEWA — fitur tersendiri, bukan cabang dari /vendor di atas.
     |
     | Pemilik proyek memintanya tegas: "untuk vendor dll antara trip dengan
     | sewa kendaraan sendirikan saja jangan digabungkan". Daftar vendor di
     | atas memuat katering, tiket masuk, dan asuransi untuk paket wisata;
     | yang di sini pemilik armada, dan datanya pun tabel yang berbeda di
     | Orcha (tbl_vendor_sewa).
     |
     | Alamatnya 'vendor-sewa', BUKAN 'vendor/sewa': yang kedua akan ditelan
     | /vendor/{vendor} di baris atas — "sewa" terbaca sebagai id vendor, dan
     | halamannya galat 404 tanpa petunjuk apa pun tentang sebabnya.
     */
    Route::get('/admin/orcha/vendor-sewa', \App\Livewire\Pages\Admin\Orcha\VendorSewa\OrchaVendorSewaList::class)
        ->name('admin.orcha.vendor-sewa');
    Route::get('/admin/orcha/vendor-sewa/{vendor}', \App\Livewire\Pages\Admin\Orcha\VendorSewa\OrchaVendorSewaDetail::class)
        ->name('admin.orcha.vendor-sewa.detail');

    Route::get('/admin/orcha/armada', OrchaArmadaList::class)->name('admin.orcha.armada');
    Route::get('/admin/orcha/armada/tambah', OrchaArmadaForm::class)->name('admin.orcha.armada.tambah');
    Route::get('/admin/orcha/armada/{kendaraan}/ubah', OrchaArmadaForm::class)->name('admin.orcha.armada.ubah');

    // Bagian kendaraan yang diperiksa saat serah terima. Bertetangga dengan
    // Armada karena keduanya mengurus unitnya, bukan penyewaannya.
    Route::get('/admin/orcha/bagian-pemeriksaan', OrchaBagianList::class)->name('admin.orcha.bagian');

    /*
     | Tingkat potongan menurut jumlah peserta.
     |
     | Angkanya dulu tetap di berkas config Orcha, sehingga mengubah "ajak 5
     | dapat 5%" jadi 7% berarti menunggu ada yang menyunting kode dan
     | menaikkannya ke server — padahal justru angka inilah yang paling sering
     | diutak-atik mengikuti musim liburan dan tawaran pesaing.
     */
    /*
     | Peminat yang menunggu kursi terbuka.
     |
     | Sistem mengabari mereka sendiri saat kursi dilepas; layar ini untuk dua
     | hal yang tidak bisa dikerjakan sistem — menghubungi yang tidak
     | mencantumkan surel, dan memutuskan apakah antrean yang panjang layak
     | dibukakan keberangkatan tambahan.
     */
    Route::get('/admin/orcha/daftar-tunggu', \App\Livewire\Pages\Admin\Orcha\DaftarTunggu\OrchaDaftarTungguList::class)
        ->name('admin.orcha.daftar-tunggu');

    Route::get('/admin/orcha/promo-rombongan', \App\Livewire\Pages\Admin\Orcha\Promo\OrchaPromoList::class)
        ->name('admin.orcha.promo');

    Route::get('/admin/orcha/kode-rujukan', \App\Livewire\Pages\Admin\Orcha\Rujukan\OrchaRujukanList::class)
        ->name('admin.orcha.rujukan');

    Route::get('/admin/orcha/pelanggan', \App\Livewire\Pages\Admin\Orcha\Pelanggan\OrchaPelangganList::class)
        ->name('admin.orcha.pelanggan');

    /*
     | Titipan saldo: uang pelanggan yang sudah di kas tetapi belum terpakai.
     |
     | Tabelnya sudah berdiri di Orcha sejak November 2026 dan selama ini HANYA
     | DITULIS — oleh perpindahan paket yang kelebihan bayar — tanpa satu pun
     | layar yang membacanya. Uang pelanggan tercatat rapi tanpa seorang pun
     | yang bisa melihatnya; yang terjadi di meja kerja adalah pelanggan
     | menyetor ulang penuh untuk trip berikutnya sementara titipannya
     | menggantung.
     */
    Route::get('/admin/orcha/titipan-saldo', \App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList::class)
        ->name('admin.orcha.saldo');

    Route::get('/admin/orcha/destinasi', OrchaEtalaseList::class)->name('admin.orcha.destinasi');
    // Tambah dan ubah destinasi punya halamannya sendiri: isiannya terlalu
    // banyak untuk jendela yang isinya harus digulung sendiri.
    Route::get('/admin/orcha/destinasi/tambah', OrchaDestinasiForm::class)->name('admin.orcha.destinasi.tambah');
    Route::get('/admin/orcha/destinasi/{destinasi}/ubah', OrchaDestinasiForm::class)->name('admin.orcha.destinasi.ubah');
    Route::get('/admin/orcha/testimoni', OrchaEtalaseList::class)->defaults('jenis', 'testimoni')->name('admin.orcha.testimoni');
    Route::get('/admin/orcha/partner', OrchaEtalaseList::class)->defaults('jenis', 'partner')->name('admin.orcha.partner');

    /*
     | Blog Orcha — TERPISAH dari blog Phoenix di /admin/blog.
     |
     | Dua blog berbeda di dua basis data berbeda, dan sengaja tidak pernah
     | dicampur. Menu ini hanya muncul di mode Orcha pada sidebar, jadi admin
     | tidak pernah melihat dua daftar blog sekaligus.
     |
     | Rute create didaftarkan SEBELUM {artikel} supaya "create" tidak terbaca
     | sebagai nomor artikel.
     */
    Route::get('/admin/orcha/blog', \App\Livewire\Pages\Admin\Orcha\Blog\OrchaBlogList::class)->name('admin.orcha.blog');
    Route::get('/admin/orcha/blog/create', \App\Livewire\Pages\Admin\Orcha\Blog\OrchaBlogForm::class)->name('admin.orcha.blog.create');
    Route::get('/admin/orcha/blog/{artikel}/edit', \App\Livewire\Pages\Admin\Orcha\Blog\OrchaBlogForm::class)->name('admin.orcha.blog.edit');
});

// Tautan lowongan yang dibagikan dari situs Asthana: meta OG per posisi untuk
// WhatsApp/LinkedIn/Google, lalu manusia dialihkan ke halaman detail situs.
Route::get('/lowongan/{slug}', [\App\Http\Controllers\SitusLowonganController::class, 'bagikan'])
    ->where('slug', '[A-Za-z0-9\-]+')
    ->middleware('throttle:60,1,bagikan-lowongan')
    ->name('situs.lowongan');
Route::get('/situs/portofolio/{slug}', [\App\Http\Controllers\SitusLowonganController::class, 'portofolio'])
    ->where('slug', '[A-Za-z0-9\-]+')
    ->middleware('throttle:60,1,bagikan-situs')
    ->name('situs.portofolio');
Route::get('/situs/berita/{slug}', [\App\Http\Controllers\SitusLowonganController::class, 'berita'])
    ->where('slug', '[A-Za-z0-9\-]+')
    ->middleware('throttle:60,1,bagikan-situs')
    ->name('situs.berita');

require __DIR__.'/auth.php';
