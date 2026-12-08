<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Admin membantu pelanggan membayar lewat gerbang, dari lemon.
 *
 * Kebalikan arah dari "Catat Uang Masuk": yang itu mencatat uang yang SUDAH
 * masuk lewat transfer manual dan menuntut admin membuka mutasi rekening;
 * yang ini membukakan jalan supaya uangnya masuk sendiri.
 *
 * Yang terjadi sebelum layar ini ada: pelanggan bertanya lewat WhatsApp,
 * admin menjawab "mau bayar lewat apa?", lalu menyuruhnya membuka situs dan
 * menekan tombol bayar sendiri. Dua langkah terakhir itu yang paling sering
 * berhenti di tengah.
 */
function adminBantu(): User
{
    $role = Role::create(['name' => 'uji-bantu-'.uniqid(), 'description' => 'Peran uji bantu bayar']);

    foreach (['akses_orcha', 'view_orcha_kesehatan'] as $nama) {
        $izin = Permission::firstOrCreate(['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']);
        $role->permissions()->attach($izin->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

function barisBantu(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'kode' => 'OT-0309-BANTU1', 'nama' => 'Bu Sri',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 4, 'pendamping_gratis' => 0, 'peserta_dibayar' => 4,
        'peserta' => [], 'jemput_per_titik' => [],
        'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo', 'titik_jemput' => []],
        'nama_paket' => 'Open Trip Bromo',
        'tanggal_berangkat' => now()->addDays(20)->toDateString(),
        'hari_ke_berangkat' => 20, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Terminal', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-0309-BANTU1',
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => (int) config('uji.bantu.sudah', 0),
            'sudah_teks' => 'Rp '.number_format((int) config('uji.bantu.sudah', 0), 0, ',', '.'),
            'sisa' => 8000000 - (int) config('uji.bantu.sudah', 0),
            'sisa_teks' => 'Rp '.number_format(8000000 - (int) config('uji.bantu.sudah', 0), 0, ',', '.'),
            'dp' => (int) (8000000 * (int) config('uji.bantu.persen', 25) / 100),
            'dp_teks' => 'Rp '.number_format(8000000 * (int) config('uji.bantu.persen', 25) / 100, 0, ',', '.'),
            'dp_persen' => (int) config('uji.bantu.persen', 25),
            'lunas' => config('uji.bantu.lunas', false),
            'jenis_disarankan' => config('uji.bantu.jenis', 'dp'),
        ],
        'pembayaran' => [], 'pembatalan' => null,
    ], $ubah);
}

/** Permintaan bayar-doku yang benar-benar terkirim ke Orcha. */
function kirimanBantu(): ?array
{
    $permintaan = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/bayar-doku'));

    return $permintaan?->data();
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.bantu.lunas', false);
    config()->set('uji.bantu.aktif', true);
    config()->set('uji.bantu.tolak', null);
    config()->set('uji.bantu.jenis', 'dp');
    config()->set('uji.bantu.sudah', 0);
    config()->set('uji.bantu.persen', 25);
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
                'doku' => [
                    'aktif' => (bool) config('uji.bantu.aktif'),
                    'metode' => [
                        ['kode' => 'VIRTUAL_ACCOUNT_BCA', 'label' => 'Virtual Account BCA'],
                        ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
                    ],
                ],
            ]]);
        }

        if (str_contains($permintaan->url(), '/bayar-doku')) {
            if ($tolak = config('uji.bantu.tolak')) {
                return Http::response(['pesan' => $tolak], 422);
            }

            return Http::response(['pesan' => 'Halaman pembayaran dibuatkan.', 'data' => [
                'invoice' => 'OT-0309-BANTU1-DP-01',
                'url' => 'https://sandbox.doku.com/checkout/link/abc123',
                'jenis' => 'dp', 'nominal' => 2000257,
                'nominal_teks' => 'Rp 2.000.257', 'nominal_pokok' => 2000000,
                'kode_unik' => 257, 'metode' => 'VIRTUAL_ACCOUNT_BCA',
                'metode_label' => 'Virtual Account BCA',
                'kedaluwarsa_pada' => now()->addMinutes(30)->toIso8601String(),
            ]], 201);
        }

        return Http::response(['data' => barisBantu()]);
    });
});

test('kartu Bantu Bayar ada selama belum lunas', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSee('Bantu Bayar')
        ->assertSee('Buatkan Pembayaran');
});

test('kartu Bantu Bayar hilang begitu lunas', function () {
    config()->set('uji.bantu.lunas', true);

    /*
     | Membuatkan tagihan untuk pesanan yang sudah lunas hampir selalu salah
     | orang — dan yang terkirim ke pelanggan adalah permintaan membayar
     | sesuatu yang sudah ia bayar.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertDontSee('Buatkan Pembayaran');
});

test('DOKU yang mati di Orcha menyembunyikan kartunya, bukan menawarkan tombol yang pasti gagal', function () {
    config()->set('uji.bantu.aktif', false);
    cache()->forget('orcha.rujukan');

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertDontSee('Buatkan Pembayaran');
});

test('channel yang dipilih admin benar-benar sampai ke Orcha', function () {
    /*
     | Seluruh guna fitur ini ada di satu medan. Tanpa "metode" ikut terkirim,
     | pelanggan menerima halaman DOKU berisi semua channel — persis keadaan
     | sebelum fitur ini ada — sementara layar admin menyatakan "VA BCA"
     | dengan yakin. Tidak ada galat di mana pun.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuMetode', 'VIRTUAL_ACCOUNT_BCA')
        ->call('buatkanTagihan');

    expect(kirimanBantu())->toBe(['jenis' => 'dp', 'metode' => 'VIRTUAL_ACCOUNT_BCA']);
});

test('tanpa memilih channel, metode dikirim kosong — bukan tidak dikirim sama sekali', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->call('buatkanTagihan');

    expect(kirimanBantu())->toBe(['jenis' => 'dp', 'metode' => null]);
});

test('jenis yang ditagih mengikuti saran Orcha, bukan selalu DP', function () {
    /*
     | Disetel lewat config, BUKAN dengan Http::fake kedua.
     |
     | Http::fake yang kedua MENAMBAH stub, tidak mengganti yang pertama —
     | closure dari beforeEach tetap menang, dan uji ini akan selalu membaca
     | 'dp' sambil terlihat seperti bug di kode yang diujinya.
     */
    config()->set('uji.bantu.jenis', 'pelunasan');

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->assertSet('bantuJenis', 'pelunasan');
});

test('hasilnya menyebut tautan, nominal, dan batas waktunya', function () {
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuMetode', 'VIRTUAL_ACCOUNT_BCA')
        ->call('buatkanTagihan');

    $layar->assertSee('https://sandbox.doku.com/checkout/link/abc123')
        ->assertSee('Rp 2.000.257')
        ->assertSee('Virtual Account BCA')
        // Kode uniknya diterangkan, bukan cuma ikut di total: admin yang
        // membacakan angkanya lewat telepon akan membulatkannya kalau tidak
        // tahu 257-nya dari mana.
        ->assertSee('257 kode unik');
});

test('pesan WhatsApp-nya memuat tautan, jumlah, dan batas waktunya', function () {
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->set('bantuMetode', 'VIRTUAL_ACCOUNT_BCA')
        ->call('buatkanTagihan');

    $pesan = $layar->instance()->pesanWaTagihan();

    /*
     | Batas waktunya DISEBUTKAN. Tautan DOKU cuma hidup setengah jam, dan
     | pelanggan yang membukanya tiga jam kemudian menemukan halaman mati —
     | lalu bertanya lagi lewat WhatsApp, yaitu persis pekerjaan yang hendak
     | dihemat layar ini.
     */
    expect($pesan)
        ->toContain('https://sandbox.doku.com/checkout/link/abc123')
        ->toContain('Rp 2.000.257')
        ->toContain('Virtual Account BCA')
        ->toContain('Bu Sri')
        ->toContain('Open Trip Bromo')
        ->toContain('berlaku sampai pukul');

    // Lewat api.whatsapp.com, bukan wa.me: penyalin bersama hanya merakit
    // ulang emoji pada tautan berhost itu.
    expect($layar->instance()->tautanWaTagihan())->toContain('api.whatsapp.com');
});

test('penolakan Orcha sampai ke admin sebagai kalimat, bukan layar diam', function () {
    config()->set('uji.bantu.tolak', 'Pesanan ini sudah lunas — tidak ada yang perlu dibayar.');

    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->call('buatkanTagihan');

    $layar->assertDispatched('toast-error');

    // Dan tidak ada tautan palsu yang tertinggal di layar.
    expect($layar->get('tagihanDoku'))->toBe([]);
});

/*
|--------------------------------------------------------------------------
| Berapa yang akan ditagih, terbaca SEBELUM tombolnya ditekan
|--------------------------------------------------------------------------
|
| Ditanyakan 8 Des 2026: "kalau admin yang membantu bayar dan DP, minimal 30%
| juga". Memang sudah — Orcha memakai persentase yang sama dengan yang dibayar
| pelanggan sendiri lewat situs. Yang tidak ada adalah apa pun di layar yang
| mengatakannya: pilihannya cuma bertuliskan "Uang muka (DP)", dan angkanya
| baru muncul sesudah tagihannya terbit di DOKU, saat sudah tidak bisa
| ditarik.
*/

test('pilihan Yang ditagih menyebut nominal dan persentasenya', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->assertSee('Uang muka (DP) — Rp 2.000.000')
        // Persentasenya DAN dasarnya: "25%" sendirian tidak bisa diperiksa
        // siapa pun tanpa menggulung ke kartu tagihan di atas.
        ->assertSee('25% dari Rp 8.000.000')
        ->assertSee('Pelunasan — seluruh sisanya Rp 8.000.000')
        ->assertSee('dipatok 25% dari total oleh Orcha');
});

test('angkanya mengikuti Orcha, bukan ditulis mati di layar', function () {
    /*
     | Penjaga atas persentase yang diketik langsung di Blade: aturannya hidup
     | di config Orcha (30% umum, 25% study tour, dan bisa diubah), jadi layar
     | yang menuliskannya sendiri akan terus menjanjikan angka lama ke
     | pelanggan tanpa satu pun galat.
     */
    config()->set('uji.bantu.persen', 30);

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->assertSee('Uang muka (DP) — Rp 2.400.000')
        // Tanpa assertDontSee('25%'): angka itu juga muncul sebagai persen
        // pembayaran di kartu lain, jadi penjaganya akan merah oleh sebab
        // yang tidak ada hubungannya.
        ->assertSee('30% dari Rp 8.000.000');
});

test('begitu ada uang masuk, uang muka berarti sisanya — bukan persentase lagi', function () {
    /*
     | Aturan Orcha (TagihanPesanan::nominalUntukJenis): DP yang sudah pernah
     | dilaporkan tidak ditawarkan dua kali. Layar yang tetap menulis
     | "25% dari Rp 8.000.000" membuat admin menjanjikan Rp 2.000.000 lewat
     | WhatsApp, lalu pelanggan membuka halaman bayar bernominal Rp 5.000.000.
     */
    config()->set('uji.bantu.sudah', 3_000_000);

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaBantuBayar')
        ->assertSee('Uang muka (DP) — Rp 5.000.000')
        ->assertSee('sisa tagihannya')
        ->assertSee('Sudah ada Rp 3.000.000 yang masuk')
        ->assertDontSee('25% dari Rp 8.000.000');
});
