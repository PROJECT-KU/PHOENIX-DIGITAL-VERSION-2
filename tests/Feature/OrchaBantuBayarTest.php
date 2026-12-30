<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranBantuBayar;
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
        /*
         | Statusnya bisa diatur per-uji: satu-satunya keadaan yang mengubah
         | apa yang digambar halaman ini adalah 'batal'.
         */
        'status' => config('uji.bantu.status', 'baru'), 'status_label' => 'Baru',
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

        /*
         | Titipan pemesan, sebagaimana PakaiSaldo::ringkas() di Orcha
         | mengirimkannya. Dua angka yang BERBEDA dan sering dikira satu:
         | `nominal` yang ia punya, `bisa_dipakai` yang muat di pesanan ini.
         | Bawaannya nol di keduanya — keadaan yang dipakai hampir seluruh
         | uji di berkas ini.
         */
        'saldo_pemesan' => [
            'nominal' => (int) config('uji.bantu.titipan', 0),
            'nominal_teks' => 'Rp '.number_format((int) config('uji.bantu.titipan', 0), 0, ',', '.'),
            'jumlah' => (int) config('uji.bantu.titipan', 0) > 0 ? 1 : 0,
            /*
             | ?? , BUKAN argumen kedua config(). beforeEach menyetel kunci
             | ini ke null, dan null adalah nilai yang ADA — jadi bawaan
             | config() tidak pernah dipakai dan seluruh titipan terbaca
             | "tidak ada yang muat". Sudah terjadi: tiga uji hijau karena
             | sebab yang salah sebelum ini ketahuan.
             */
            'bisa_dipakai' => (int) (config('uji.bantu.titipan_muat') ?? config('uji.bantu.titipan', 0)),
            'bisa_dipakai_teks' => 'Rp '.number_format(
                (int) (config('uji.bantu.titipan_muat') ?? config('uji.bantu.titipan', 0)), 0, ',', '.'),
        ],

        /*
         | Tagihan DOKU yang masih hidup, kalau Orcha punya.
         |
         | null adalah keadaan BIASA, bukan keadaan kosong darurat: tagihan
         | hanya hidup setengah jam, jadi hampir setiap pembukaan halaman
         | memang tidak menemukan apa pun.
         */
        'tagihan_doku' => config('uji.bantu.tagihan_doku'),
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
    config()->set('uji.bantu.tolak_saldo', null);
    config()->set('uji.bantu.jenis', 'dp');
    config()->set('uji.bantu.sudah', 0);
    config()->set('uji.bantu.persen', 25);
    config()->set('uji.bantu.tagihan_doku', null);
    config()->set('uji.bantu.angsuran', null);
    config()->set('uji.bantu.angsuran_mati', false);
    config()->set('uji.bantu.status', 'baru');
    config()->set('uji.bantu.rekening', null);
    config()->set('uji.bantu.titipan', 0);
    config()->set('uji.bantu.titipan_muat', null);
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan'],
                'pembayaran' => [
                    'pelunasan_hari_sebelum' => 5,
                    // Bawaannya KOSONG: sebagian uji bersandar pada keadaan
                    // "rekening belum disetel", yang membuat halaman
                    // memilihkan DOKU sendiri.
                    'rekening_admin' => config('uji.bantu.rekening'),
                ],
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

        /*
         | Endpoint "pakai titipan". Dijawab SENDIRI, bukan jatuh ke cabang
         | terakhir: cabang itu memulangkan baris pendaftaran, dan layar
         | membacanya sebagai jawaban sukses tanpa pesan — jadi uji yang
         | memeriksa kalimatnya hijau tanpa pernah menyentuh apa pun.
         */
        if (str_contains($permintaan->url(), '/pakai-saldo')) {
            if ($tolak = config('uji.bantu.tolak_saldo')) {
                return Http::response(['pesan' => $tolak], 422);
            }

            return Http::response(['pesan' => 'Titipan Rp 500.000 dipakai.', 'data' => []]);
        }

        if (str_contains($permintaan->url(), '/bayar-doku')) {
            if ($tolak = config('uji.bantu.tolak')) {
                return Http::response(['pesan' => $tolak], 422);
            }

            /*
             | Jawabannya DIRAKIT dari permintaannya, bukan dipatok 'dp'.
             |
             | Orcha memulangkan jenis dan nominal yang benar-benar ia
             | tagihkan, dan pesan WhatsApp di lemon menyebut keduanya. Fake
             | yang selalu menjawab "dp Rp 2.000.000" membuat uji jenis lain
             | hijau tanpa pernah memeriksa apa pun.
             */
            $isi = $permintaan->data();
            $jenis = (string) ($isi['jenis'] ?? 'dp');
            $pokok = (int) ($isi['nominal'] ?? 2000000);
            $label = [
                'dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan',
                'angsuran' => 'Angsuran', 'sebagian' => 'Pembayaran Sebagian',
            ][$jenis] ?? 'Pembayaran';

            return Http::response(['pesan' => 'Halaman pembayaran dibuatkan.', 'data' => [
                'invoice' => 'OT-0309-BANTU1-DP-01',
                'url' => 'https://sandbox.doku.com/checkout/link/abc123',
                'jenis' => $jenis, 'jenis_label' => $label,
                'nominal' => $pokok + 257,
                'nominal_teks' => 'Rp '.number_format($pokok + 257, 0, ',', '.'),
                'nominal_pokok' => $pokok,
                'kode_unik' => 257, 'metode' => $isi['metode'] ?? null,
                'metode_label' => ($isi['metode'] ?? null) === 'VIRTUAL_ACCOUNT_BCA'
                    ? 'Virtual Account BCA' : null,
                'kedaluwarsa_pada' => now()->addMinutes(30)->toIso8601String(),
            ]], 201);
        }

        /*
         | Rencana cicilan. Dijawab SENDIRI, bukan jatuh ke cabang terakhir:
         | cabang itu memulangkan baris pendaftaran, yang tidak punya satu
         | pun kunci angsuran — jadi layar membacanya sebagai "tidak boleh
         | dicicil" tanpa pernah ada yang mengatakannya.
         */
        if (str_contains($permintaan->url(), '/angsuran')) {
            if (config('uji.bantu.angsuran_mati')) {
                return Http::response(['pesan' => 'Orcha sedang tidak dapat dihubungi.'], 503);
            }

            if ($permintaan->method() !== 'GET') {
                return Http::response(['pesan' => 'Rencana cicilan dibuat.', 'data' => []]);
            }

            return Http::response(['data' => config('uji.bantu.angsuran', [
                'maks_termin' => 1, 'min_termin' => 2,
                'maks_cicilan' => 0, 'min_cicilan' => 1,
                'boleh_diangsur' => false, 'lunas' => false,
                'alasan' => null, 'pilihan' => [], 'rencana' => null,
            ])]);
        }

        return Http::response(['data' => barisBantu()]);
    });
});

/** Jawaban /angsuran yang MENGIZINKAN cicilan, sebagaimana bentuk Orcha. */
function angsuranBoleh(array $ubah = []): array
{
    return array_merge([
        'maks_termin' => 3, 'min_termin' => 2,
        'maks_cicilan' => 2, 'min_cicilan' => 1,
        'boleh_diangsur' => true, 'lunas' => false,
        'total' => 8000000, 'total_teks' => 'Rp 8.000.000', 'sisa_teks' => 'Rp 8.000.000',
        'ingatkan_hari_sebelum' => 3, 'alasan' => null,
        'pilihan' => [
            ['jumlah_termin' => 2, 'jumlah_cicilan' => 1, 'termin' => [
                ['urutan' => 1, 'label' => 'Uang muka', 'nominal' => 2000000,
                    'nominal_teks' => 'Rp 2.000.000', 'jatuh_tempo' => '2027-01-01'],
                ['urutan' => 2, 'label' => 'Cicilan 1', 'nominal' => 6000000,
                    'nominal_teks' => 'Rp 6.000.000', 'jatuh_tempo' => '2027-01-05'],
            ]],
            ['jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'termin' => [
                ['urutan' => 1, 'label' => 'Uang muka', 'nominal' => 2000000,
                    'nominal_teks' => 'Rp 2.000.000', 'jatuh_tempo' => '2027-01-01'],
                ['urutan' => 2, 'label' => 'Cicilan 1', 'nominal' => 3000000,
                    'nominal_teks' => 'Rp 3.000.000', 'jatuh_tempo' => '2027-01-05'],
                ['urutan' => 3, 'label' => 'Cicilan 2', 'nominal' => 3000000,
                    'nominal_teks' => 'Rp 3.000.000', 'jatuh_tempo' => '2027-01-08'],
            ]],
        ],
        'rencana' => null,
    ], $ubah);
}

test('rincian menautkan ke halaman Bantu Bayar selama belum lunas', function () {
    /*
     | Borangnya pindah ke halaman sendiri 24 Des 2026; yang tinggal di
     | rincian cuma ajakannya. Jarumnya ALAMAT, bukan kalimat: judul "Bantu
     | Bayar" juga tertulis di komentar dan di kepala kartunya, jadi uji yang
     | mencari kalimat tetap hijau walau tautannya hilang.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSee('Bantu Bayar')
        ->assertSee('/admin/orcha/pendaftaran/7/bantu-bayar', escape: false);
});

test('tautannya hilang begitu lunas', function () {
    config()->set('uji.bantu.lunas', true);

    /*
     | Membuatkan tagihan untuk pesanan yang sudah lunas hampir selalu salah
     | orang — dan yang terkirim ke pelanggan adalah permintaan membayar
     | sesuatu yang sudah ia bayar.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertDontSee('/admin/orcha/pendaftaran/7/bantu-bayar', escape: false);
});

test('DOKU yang mati TIDAK lagi menyembunyikan tautannya — transfer tetap bisa dijawab', function () {
    config()->set('uji.bantu.aktif', false);
    cache()->forget('orcha.rujukan');

    /*
     | DIBALIK dari perilaku lama, dan pembalikannya disengaja.
     |
     | Selama Bantu Bayar cuma menawarkan DOKU, kartunya memang harus hilang
     | saat gerbangnya mati: tombol yang pasti gagal lebih buruk daripada
     | tombol yang tidak ada. Sejak halaman barunya juga menjawab TRANSFER,
     | menyembunyikannya berarti menutup satu-satunya jalur yang masih hidup
     | — tepat pada keadaan admin paling butuh jawabannya.
     |
     | Halamannya sendiri yang menyebutkan apa yang sedang mati; lihat uji
     | "kedua jalur mati disebutkan".
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertSee('/admin/orcha/pendaftaran/7/bantu-bayar', escape: false);
});

test('channel yang dipilih admin benar-benar sampai ke Orcha', function () {
    /*
     | Seluruh guna fitur ini ada di satu medan. Tanpa "metode" ikut terkirim,
     | pelanggan menerima halaman DOKU berisi semua channel — persis keadaan
     | sebelum fitur ini ada — sementara layar admin menyatakan "VA BCA"
     | dengan yakin. Tidak ada galat di mana pun.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuMetode', 'VIRTUAL_ACCOUNT_BCA')
        ->call('buatkanTagihan');

    expect(kirimanBantu())->toBe(['jenis' => 'dp', 'metode' => 'VIRTUAL_ACCOUNT_BCA']);
});

test('tanpa memilih channel, metode dikirim kosong — bukan tidak dikirim sama sekali', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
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
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('bantuJenis', 'pelunasan');
});

test('hasilnya menyebut tautan, nominal, dan batas waktunya', function () {
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuMetode', 'VIRTUAL_ACCOUNT_BCA')
        ->call('buatkanTagihan');

    $layar->assertSee('https://sandbox.doku.com/checkout/link/abc123')
        ->assertSee('Rp 2.000.257')
        ->assertSee('Virtual Account BCA');

    /*
     | Kode uniknya DITERANGKAN, bukan cuma ikut di total: admin yang
     | membacakan angkanya lewat telepon akan membulatkannya kalau tidak tahu
     | 257-nya dari mana — dan transfer yang dibulatkan tidak dikenali sendiri
     | oleh sistem, jadi uang yang sudah masuk tetap harus dicocokkan tangan.
     |
     | Diperiksa pada TIGA hal, bukan satu frasa: pokoknya, kode uniknya, dan
     | larangan membulatkannya. Satu frasa gampang hilang saat kalimatnya
     | ditata ulang — dan itu sudah terjadi sekali, saat rincian ini dipindah
     | dari kalimat lepas menjadi petak berlabel.
     */
    $html = $layar->html();

    expect($html)->toContain('Rp 2.000.000');            // pokoknya
    expect($html)->toMatch('/\+\s*257/');                 // kode uniknya
    expect($html)->toContain('tagihan + kode unik');     // dari mana angkanya
    expect($html)->toContain('jangan dibulatkan');       // akibatnya kalau tidak
});

test('pesan WhatsApp-nya memuat tautan, jumlah, dan batas waktunya', function () {
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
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
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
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
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSee('Uang muka (DP)')
        ->assertSee('Rp 2.000.000')
        // Persentasenya DAN dasarnya: "25%" sendirian tidak bisa diperiksa
        // siapa pun tanpa menggulung ke kartu tagihan di atas.
        ->assertSee('25% dari Rp 8.000.000')
        ->assertSee('seluruh sisanya Rp 8.000.000');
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
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSee('Rp 2.400.000')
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
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSee('Rp 5.000.000')
        ->assertSee('sisa tagihannya')
        ->assertDontSee('25% dari Rp 8.000.000');
});

/*
|--------------------------------------------------------------------------
| Setoran sebagian: angkanya disebut panitia sendiri
|--------------------------------------------------------------------------
|
| dp, pelunasan, dan angsuran nominalnya dihitung Orcha. Yang tidak punya
| tempat di ketiganya: "dua juta dulu, sisanya minggu depan" di luar jadwal
| angsuran apa pun. Sebelum ini jalan satu-satunya transfer manual yang harus
| dicocokkan sendiri dengan mutasi rekening — pekerjaan yang justru hendak
| dihapus kartu ini.
*/

test('isian nominal baru muncul setelah jenis "sebagian" dipilih', function () {
    // Isian yang selalu ada menuntut dibaca pada tiga jenis yang tidak
    // memakainya, dan angka yang terketik di situ tidak akan pernah terpakai.
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        // Dicari lewat id isiannya: kalimat "Berapa yang ditagih" juga dipakai
        // kepala kartu Ringkasan Uang, jadi memeriksanya akan hijau walau
        // isiannya tidak pernah terbentuk.
        ->assertDontSee('pb-nominal');

    $layar->set('bantuJenis', 'sebagian')
        ->assertSee('pb-nominal')
        // Batas atasnya disebut sebelum diketik, bukan sesudah ditolak.
        ->assertSee('Paling banyak sisa tagihannya');
});

test('nominalnya terkirim sebagai angka bulat, tanpa titik pemisah', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '2.000.000')
        ->call('buatkanTagihan')
        ->assertHasNoErrors();

    expect(kirimanBantu())->toBe(['jenis' => 'sebagian', 'metode' => null, 'nominal' => 2000000]);
});

test('nominal yang melebihi sisa tagihan ditahan di lemon, sebelum ada yang menunggu', function () {
    /*
     | Orcha menolaknya juga, dan itu yang berwenang. Tetapi penolakan dari
     | sana datang sebagai toast sesudah satu perjalanan jaringan, dan admin
     | yang sedang berbicara di telepon membacanya sebagai "sistemnya
     | bermasalah". Yang di sini menempel pada isiannya dan menyebut angka
     | yang berlaku.
     */
    config()->set('uji.bantu.sudah', 6000000);   // sisa Rp 2.000.000

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '2.000.001')
        ->call('buatkanTagihan')
        ->assertHasErrors('bantuNominal')
        ->assertSee('Rp 2.000.000');

    expect(kirimanBantu())->toBeNull();
});

test('nominal kosong ditolak, dan tidak ada tagihan yang terbuat', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'sebagian')
        ->call('buatkanTagihan')
        ->assertHasErrors('bantuNominal');

    expect(kirimanBantu())->toBeNull();
});

test('nominal TIDAK ikut terkirim pada jenis yang nominalnya dihitung Orcha', function () {
    /*
     | Penjagaan yang paling mudah hilang: begitu isiannya ada, angka yang
     | tertinggal di situ bisa ikut terkirim pada jenis 'dp' — dan admin
     | menentukan sendiri besar uang muka, yang justru keputusan yang
     | sengaja dipegang Orcha.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '1.500.000')
        ->set('bantuJenis', 'dp')
        ->call('buatkanTagihan')
        ->assertHasNoErrors();

    expect(kirimanBantu())->toBe(['jenis' => 'dp', 'metode' => null]);
});

test('pesan WhatsApp-nya menyebut jenis yang sebenarnya, bukan "uang muka"', function () {
    /*
     | Bentuk lama menerjemahkan jenisnya sendiri dengan rantai ternary yang
     | jatuh ke DP: setoran sebagian terkirim ke pelanggan sebagai "tautan
     | pembayaran uang muka (DP)" untuk uang yang sama sekali bukan uang muka.
     | Salah tanpa galat, dan yang membacanya pelanggan.
     */
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '2.000.000')
        ->call('buatkanTagihan');

    $pesan = $layar->instance()->pesanWaTagihan();

    expect($pesan)->toContain('Pembayaran Sebagian')
        ->and($pesan)->not->toContain('uang muka');
});

test('nominalnya ditampilkan bertitik begitu isiannya ditinggalkan', function () {
    // "2000000" memaksa admin menghitung nolnya dengan jari sambil menyebut
    // angkanya lewat telepon.
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '2000000')
        ->assertSet('bantuNominal', '2.000.000');
});

test('angka yang akan ditagihkan tercetak DI LUAR dropdown, bukan hanya di dalamnya', function () {
    /*
     | Dilaporkan pemilik proyek lewat tangkapan layar: dropdown "Yang
     | ditagih" terbaca "Pelunasan — seluruh sisanya Rp" — angka uangnya
     | terpotong habis, di layar yang justru dipakai untuk menagih.
     |
     | Sebabnya kartunya memakai kisi `1fr 1fr auto`, dan kolom `auto` itu
     | tiga tombol berdampingan yang menghabiskan separuh lebar kartu. Dua
     | dropdown-nya tinggal ±255px. `<select>` yang kesempitan TIDAK
     | membungkus dan TIDAK memberi elipsis — ia memotong begitu saja, tanpa
     | meninggalkan tanda bahwa ada yang hilang.
     |
     | Terukur di peramban: pilihan terpanjang butuh 367px. Sesudah tombolnya
     | diturunkan ke barisnya sendiri, dropdown-nya 505px di 1470 dan 410px
     | di 1280 — muat. Tetapi di 390px ia cuma 281px dan MASIH terpotong,
     | dan memang tidak bisa tidak: layar selebar itu tidak muat kalimat
     | sepanjang itu.
     |
     | Karena itu lebar saja TIDAK CUKUP sebagai perbaikan, dan baris inilah
     | yang menjadi jaminannya: angkanya dicetak di luar dropdown, tempat
     | tidak ada yang bisa memotongnya.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'pelunasan')
        ->html();

    expect($html)->toContain('Yang akan ditagihkan');
    expect($html)->toContain('<strong>Rp 8.000.000</strong>');

    /*
     | Kode unik ikut disebut di tempat yang sama. Yang masuk rekening nanti
     | BUKAN angka ini persis, dan admin yang menyebutkan nominalnya lewat
     | WhatsApp perlu tahu itu SEBELUM menyebutkannya — sesudah tagihannya
     | terbit, angkanya tidak bisa ditarik lagi.
     */
    expect($html)->toContain('ditambah kode unik dari Orcha');
});

test('angkanya ikut berubah saat jenis tagihannya diganti', function () {
    // Penjaga yang tidak ikut berubah adalah penjaga yang membohongi: angka
    // yang tertinggal di jenis sebelumnya persis cacat yang paling mahal di
    // sini — admin membacakan nominal yang bukan yang akan ditagihkan.
    $uji = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7]);

    // DP 25% dari Rp 8.000.000.
    $uji->set('bantuJenis', 'dp')->assertSee('<strong>Rp 2.000.000</strong>', false);

    // Pelunasan: seluruh sisanya.
    $uji->set('bantuJenis', 'pelunasan')->assertSee('<strong>Rp 8.000.000</strong>', false);
});

test('"Rp 0" tidak pernah tampil saat angkanya memang belum diisi', function () {
    /*
     | Jenis "Sebagian" nominalnya diketik admin. Sebelum diketik, angkanya
     | nol — dan "Yang akan ditagihkan Rp 0" adalah kalimat yang salah dua
     | kali: ia menyatakan nominal yang tidak mungkin ditagihkan, dan ia
     | terbaca seperti kegagalan hitung. Yang benar menyuruh mengisinya.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '')
        ->html();

    expect($html)->not->toContain('<strong>Rp 0</strong>');
    expect($html)->toContain('Isi dulu berapa yang ditagih');
});

test('kotak pilih DOKU tidak sebaris dengan tombolnya — ia yang digencet lebih dulu', function () {
    /*
     | Bentuk lama panel ini — yang dijaga uji ini sebelum Bantu Bayar punya
     | halaman sendiri — menaruh dua medan DAN deret tombol dalam satu kisi
     | `minmax(0, 1fr) minmax(0, 1fr) auto`. Kolom `auto` itu tiga tombol
     | berdampingan yang menghabiskan separuh lebar kartu, dan dropdown "Yang
     | ditagih" tinggal ±255px: `<select>` yang kesempitan TIDAK membungkus
     | dan TIDAK memberi elipsis — ia memotong begitu saja.
     |
     | Kelas lamanya (.pd-bantu-medan, .pd-bantu-kaki) memang sudah tidak ada;
     | yang dijaga di sini bukan namanya melainkan susunannya, dan susunan itu
     | masih bisa rusak dengan cara yang sama persis. Di bentuk sekarang
     | kotak pilihnya berkartu sendiri (.sw-doku-medan) dan tombolnya di kartu
     | sebelahnya, DAN keduanya cuma bersebelahan mulai 992px — di bawah itu
     | bertumpuk, karena di 768 kolom kanannya tinggal 231px sementara
     | tombolnya butuh 244px (terukur).
     */
    /*
     | Tanpa pilihCara: nomor rekening belum disetel di Orcha pada data uji
     | ini, jadi DOKU satu-satunya jalur yang hidup dan halaman memilihkannya
     | sendiri. Menekannya lagi justru MENUTUPNYA — jalur yang sama ditekan
     | dua kali memang menutup panelnya, dan itu disengaja.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('caraBayar', 'doku')
        ->html();

    expect($html)->toContain('class="sw-doku-medan"');
    expect($html)->toContain('id="pb-metode"');

    /*
     | Bertumpuk sebagai BAWAAN: tidak ada grid-template-columns di aturan
     | DASARNYA. Dipatok dua kolom di sana, tombolnya meluber di tablet.
     |
     | Yang diperiksa isi aturan pertamanya, bukan "ada di halaman": salinan
     | kedua di dalam kueri 992px memuat kata yang sama, jadi larangan yang
     | menyapu seluruh markah akan merah selamanya.
     */
    preg_match('/\.sw-bayar-blok \.sw-bantu-panel \{([^}]*)\}/', $html, $dasar);
    expect($dasar[1] ?? '')->toContain('display: grid');
    expect($dasar[1] ?? '')->not->toContain('grid-template-columns');

    // Dua kolomnya hanya di atas 992px, dan angka itu dihitung — bukan dipilih.
    expect($html)->toMatch(
        '/@media \(min-width: 992px\) \{\s*\.sw-bayar-blok \.sw-bantu-panel \{\s*grid-template-columns: minmax\(0, 23rem\) minmax\(0, 1fr\)/'
    );
});

test('hasil tagihan jadi panel tersendiri dengan petak berlabel, bukan tumpukan baris', function () {
    /*
     | Dilaporkan pemilik proyek: "pastikan jangan sampai ada space kosong".
     |
     | Blok hasilnya dulu lima hal bertumpuk yang semuanya rata kiri —
     | empat lencana, satu kalimat, kotak tautan, tiga tombol, satu catatan —
     | dan masing-masing berhenti di tengah lebar kartu. Yang paling menganga
     | kotak tautannya: selebar kartu, isinya separuh.
     |
     | Terukur sesudah dirapikan: sisa kosong di ujung kanan TIAP baris = 0px
     | di 768/1280/1470/1920.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuMetode', 'VIRTUAL_ACCOUNT_BCA')
        ->call('buatkanTagihan')
        ->html();

    // Keadaannya beda dari borang di atasnya — yang ini sudah terbit di DOKU
    // dan tidak bisa ditarik — jadi panelnya pun beda.
    expect($html)->toMatch('/\.sw-hasil-tautan \{[^}]*background: #f0fdf4/');

    // Label petaknya bentuk BERSAMA dengan halaman sewa (partials/hasil-tautan):
    // satu tagihan DOKU adalah benda yang sama di kedua layar, dan dua bentuk
    // untuk satu benda menyimpang diam-diam.
    foreach (['Yang dibayar', 'Asalnya', 'Lewat'] as $label) {
        expect($html)->toContain('<span class="lbl">'.$label.'</span>');
    }

    // Raknya mengisi lebar sendiri dan menumpuk saat sempit, tanpa media
    // query. min() di dalamnya bukan hiasan: minmax(190px, …) lantai MUTLAK
    // dan melebihi panelnya di lebar ponsel.
    expect($html)->toMatch('/\.sw-hasil-rak \{[^}]*repeat\(auto-fit, minmax\(min\(190px, 100%\), 1fr\)\)/');
});

test('tautannya dan perbuatan atasnya satu bilah, bukan kotak melar lalu deret tombol', function () {
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('buatkanTagihan')
        ->html();

    /*
     | Tautannya cuma mengisi separuh bilah. Perbuatan atas alamat yang SAMA
     | PERSIS itulah isi yang paling pantas menempati sisanya; dipisah ke
     | barisnya sendiri, keduanya meninggalkan lubang — kotak tautan yang
     | melar sendirian, lalu deret tombol yang berhenti di tengah.
     |
     | Diperiksa pada URUTANNYA di dalam bilah, bukan sekadar "ada di
     | halaman": sebelum ini keduanya juga ada, cuma di tempat yang salah.
     |
     | Tombol "Lihat Halamannya" sendiri sudah TIDAK ADA di bentuk bersama
     | ini, dan itu disengaja: alamatnya tercetak utuh di <code> dan tombol
     | Salin tepat di sebelahnya, jadi tombol ketiga menuju alamat yang sama
     | cuma menambah pertanyaan "apa bedanya".
     */
    expect($html)->toMatch('/sw-hasil-bilah.*?<code>.*?<\/code>.*?Kirim lewat WhatsApp/s');

    // Dan bilahnya memang baris, bukan tumpukan.
    expect($html)->toMatch('/\.sw-hasil-bilah \{[^}]*display: flex/');
});

test('tombol tidak pernah menyusut sampai labelnya meluber di layar sempit', function () {
    /*
     | Cacat yang ditemukan saat mengukur, bukan diduga: di 390px ketiga
     | tombol berbagi ±320px dan labelnya meluber keluar kotaknya sampai
     | saling menimpa — "Buatkan Tag", "Surat tagihan (P", "Tutup".
     |
     | KETUJUH angka kerapian baku melaporkan BERSIH untuk layar itu: yang
     | bertabrakan teksnya, bukan kotaknya, dan tumpangTindih mengukur
     | perpotongan kotak. Ketahuan dari probe scrollWidth > clientWidth —
     | 138px dibutuhkan, 119px tersedia.
     |
     | Sebabnya .pd-bantu-tombol tidak punya flex-wrap, jadi tombolnya tidak
     | punya pilihan selain menyusut.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->html();

    /*
     | Sebabnya DICABUT, bukan ditambal: ketiga tombol itu berdesakan karena
     | mereka sebaris. Di halaman ini kakinya cuma memuat SATU tombol —
     | "Tutup" tidak ada lagi (halaman ditinggalkan, bukan ditutup) dan
     | "Buatkan tautannya" pindah ke kartu jalur DOKU, tempat ia selebar
     | kolomnya sendiri. Maka tidak ada lagi yang dibagi 320px.
     |
     | Yang dijaga di sini: kakinya tetap SATU tombol, dan di bawah 576px
     | tombol itu mengambil seluruh lebarnya alih-alih berhenti di tengah.
     */
    $kaki = (string) (preg_split('/class="sw-kaki-aksi"/', $html)[1] ?? '');
    $kaki = substr($kaki, 0, (int) strpos($kaki, '</div>') + 6);
    expect(substr_count($kaki, 'dsb-tombol'))->toBe(1, 'kaki Bantu Bayar kembali berisi lebih dari satu tombol: '.$kaki);

    expect($html)->toMatch(
        '/@media \(max-width: 575\.98px\) \{[^@]*\.pb-bantu-halaman \.sw-kaki-aksi \{[^}]*width: 100%/'
    );
    expect($html)->toMatch(
        '/\.pb-bantu-halaman \.sw-kaki-aksi > \.dsb-tombol \{[^}]*flex: 1 1 auto/'
    );

    /*
     | Dan tombol di kartu jalurnya selebar kolom, bukan berhenti di tengah:
     | satu tombol di baris flex menyisakan ratusan piksel menganggur di
     | kanannya — terukur di 1280, dan itu lubang yang sama.
     */
    expect($html)->toMatch(
        '/\.sw-bayar-blok \.sw-doku-samping \.sw-bantu-aksi \.dsb-tombol \{\s*width: 100%/'
    );
});

test('kartu Bantu Bayar mulai KOSONG — tidak ada tagihan bawaan yang menempel di semua pendaftaran', function () {
    /*
     | Penjaga ini lahir dari kejadian nyata, bukan dari kehati-hatian.
     |
     | Saat merapikan tampilan kartu ini, panel hasil tagihan perlu tergambar
     | di tangkapan layar — dan panel itu hanya muncul kalau $tagihanDoku
     | terisi, sementara rig tangkapan merender lewat HTTP dan tidak bisa
     | menekan tombol. Jalan pintasnya: nilai bawaan propertinya diisi
     | sementara.
     |
     | Nilai bawaan properti adalah nilai awal SETIAP INSTANCE. Akibatnya
     | halaman detail siapa pun terbuka dengan tagihan itu sudah terpampang —
     | lengkap dengan nominal, kode unik, dan tautan DOKU yang bukan miliknya.
     | Pemilik proyek menemukannya: tagihan Rp 473.756 milik OT-0112-AVJJYA
     | muncul di halaman OT-0112-GG3JAY yang sisanya Rp 549.500.
     |
     | Tidak ada uang yang salah berpindah — tautannya palsu dan tidak pernah
     | sampai ke pelanggan. Tetapi seandainya tautannya NYATA, admin yang
     | menekan "Kirim ke Pelanggan" di halaman yang salah akan menagih orang
     | yang salah dengan nominal orang lain, dan uang yang masuk tercatat di
     | pesanan yang bukan pembayarnya.
     |
     | Nilai bawaannya karena itu dijaga di sini: TANPA tagihan hidup dari
     | Orcha, kartu ini mulai kosong dan tertutup. Satu-satunya yang boleh
     | mengisinya adalah tombolnya sendiri, atau tagihan yang dikirim Orcha
     | untuk pendaftaran INI — lihat uji pemulihan di bawah, yang memastikan
     | penjaga ini tidak lulus dengan cara mematikan pemulihannya.
     */
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7]);

    $layar->assertSet('tagihanDoku', [])->assertSet('tagihanDokuTersimpan', false);

    /*
     | Diperiksa juga pada HALAMANNYA, bukan cuma pada propertinya: panel
     | hasil yang tergambar dari sumber lain tetap menyesatkan dengan cara
     | yang sama persis.
     |
     | Needle-nya MARKAH, bukan nama kelas telanjang: `.sw-hasil-rak` juga
     | tertulis di blok <style> halaman yang sama, jadi memeriksa namanya
     | saja membuat uji ini merah selamanya — dan kalau arah periksanya
     | dibalik, ia justru lolos hampa. Jebakan yang sama sudah tercatat di
     | OrchaSaldoTest.
     */
    expect($layar->html())->not->toContain('class="sw-hasil-rak"');
    expect($layar->html())->not->toContain('Halaman bayarnya siap');
});

/*
|--------------------------------------------------------------------------
| Tautan yang tidak hilang saat halaman dimuat ulang
|--------------------------------------------------------------------------
|
| Cacat yang diperbaiki: $tagihanDoku hanya hidup di layar yang MEMBUATNYA.
| Menyegarkan halaman — atau membukanya dari daftar, atau dari komputer lain —
| membuangnya, dan admin yang tidak menemukannya lagi menekan "Buatkan
| Tagihan" sekali lagi karena menyangka yang tadi gagal.
|
| Orcha memakai ulang tagihan yang setara, jadi klik kedua itu biasanya
| memulangkan tautan yang sama. "Biasanya" yang jadi soal: begitu jenis atau
| channel-nya berbeda dari yang tadi, yang lahir tagihan KEDUA yang juga
| hidup — dan dua tautan hidup untuk satu pesanan berarti keduanya bisa
| dibayar.
*/

/** Tagihan hidup seperti yang dikirim Orcha di GET /pendaftaran/{id}. */
function tagihanHidup(array $ubah = []): array
{
    return array_merge([
        'invoice' => 'OT-0309-BANTU1-DP-01',
        'url' => 'https://sandbox.doku.com/checkout/link/tersimpan',
        'jenis' => 'dp', 'jenis_label' => 'Uang Muka (DP)',
        'nominal' => 2000257, 'nominal_teks' => 'Rp 2.000.257',
        'nominal_pokok' => 2000000, 'kode_unik' => 257,
        'metode' => 'QRIS', 'metode_label' => 'QRIS (semua e-wallet & m-banking)',
        'kedaluwarsa_pada' => now()->addMinutes(22)->toIso8601String(),
    ], $ubah);
}

test('tagihan yang masih hidup dipulihkan saat halaman dibuka — tanpa menekan apa pun', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup());

    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7]);

    $layar->assertSet('tagihanDokuTersimpan', true)
        ->assertSet('tagihanDoku.url', 'https://sandbox.doku.com/checkout/link/tersimpan');

    // Terlihat di HALAMANNYA, bukan cuma di propertinya: panel yang terisi
    // tetapi tidak tergambar sama saja hilang bagi yang membukanya.
    expect($layar->html())->toContain('https://sandbox.doku.com/checkout/link/tersimpan');
    expect($layar->html())->toContain('Rp 2.000.257');
});

test('tagihan yang dipulihkan DIBEDAKAN dari yang baru dibuat', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup());

    /*
     | Panel yang sama persis berarti dua hal yang berbeda: "baru saya buat,
     | kirim sekarang" dan "sudah dibuat tadi, mungkin sudah terkirim". Admin
     | yang tidak bisa membedakannya mengirimkan tautan yang sama dua kali ke
     | orang yang sama — lalu orang itu bertanya mana yang benar.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->html();

    expect($html)->toContain('Tagihan yang sudah dibuat');
    expect($html)->toContain('bukan tagihan baru');
});

test('yang baru dibuat TIDAK mengaku sebagai tagihan lama', function () {
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('buatkanTagihan');

    $layar->assertSet('tagihanDokuTersimpan', false);

    // Pembalikan dari uji di atas: tanpa ini, menandai SEMUA tagihan sebagai
    // "sudah dibuat" juga lulus di sana, dan pitanya berhenti berarti.
    expect($layar->html())->toContain('Halaman bayarnya siap');
    expect($layar->html())->not->toContain('Tagihan yang sudah dibuat');
});

test('borangnya disetel ke tagihan yang dipulihkan, supaya tombolnya tidak melahirkan tagihan kedua', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup([
        'jenis' => 'pelunasan', 'metode' => 'VIRTUAL_ACCOUNT_BCA',
    ]));

    /*
     | Syarat pakai-ulang di Orcha: jenis, nominal, DAN channel yang sama.
     | Borang yang menunjuk jenis lain daripada panel di bawahnya berarti
     | "Buatkan Tagihan" melahirkan tagihan KEDUA yang juga bisa dibayar —
     | tepat tombol yang paling mungkin ditekan admin yang ragu.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('bantuJenis', 'pelunasan')
        ->assertSet('bantuMetode', 'VIRTUAL_ACCOUNT_BCA');
});

test('nominal setoran sebagian ikut dipulihkan; jenis lain tidak menawarkan angka', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup([
        'jenis' => 'sebagian', 'nominal_pokok' => 2500000,
    ]));

    // Bertitik, sama seperti saat diketik admin: nominal yang dipulihkan
    // sebagai "2500000" memaksa admin menghitung nolnya dengan jari sambil
    // menyebut angkanya lewat telepon.
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('bantuJenis', 'sebagian')
        ->assertSet('bantuNominal', '2.500.000');

    config()->set('uji.bantu.tagihan_doku', tagihanHidup(['jenis' => 'dp']));

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('bantuNominal', '');
});

test('pemulihannya SEKALI saat halaman dimuat — bukan pada setiap tekanan admin', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup());

    /*
     | Bentuk panel dulu punya tombol "Tutup", dan uji ini menjaga bahwa
     | tekanannya dipatuhi: dipulihkan pada SETIAP permintaan Livewire,
     | panelnya terbuka sendiri lagi tiap kali ditutup.
     |
     | Halaman tidak punya "Tutup" — ia ditinggalkan, bukan ditutup — tetapi
     | cacat yang dijaga TETAP ADA, cuma pintunya berpindah: pemulihan yang
     | berjalan di setiap permintaan akan menimpa pilihan admin. Tagihan yang
     | dipulihkan berjenis 'dp'; admin yang menggantinya ke 'pelunasan' harus
     | tetap di 'pelunasan' sesudah render berikutnya. Kalau tidak, pil yang
     | ditekan memantul kembali ke jenis lama di depan matanya, dan nominal
     | yang terbaca di sebelahnya bukan yang barusan ia pilih.
     */
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('bantuJenis', 'dp');

    $layar->set('bantuJenis', 'pelunasan')->assertSet('bantuJenis', 'pelunasan');

    // Satu permintaan lagi, supaya render() benar-benar berjalan sekali lagi.
    $layar->call('pilihCara', 'doku')->assertSet('bantuJenis', 'pelunasan');

    // Dan tagihan yang dipulihkan tidak ikut hilang karenanya.
    $layar->assertSet('tagihanDoku.url', 'https://sandbox.doku.com/checkout/link/tersimpan');
});

test('dibuka ulang dari tempat lain, tagihan hidupnya kembali — bukan kartu kosong', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup());

    /*
     | Kartu kosong untuk tagihan yang masih hidup itulah yang membuat admin
     | menekan "Buatkan tautannya" lagi. Pelanggan menanyakan nominalnya
     | sekali lagi, admin membuka halaman ini dari daftar — atau dari komputer
     | lain — dan yang ia lihat harus tagihan yang sedang ditunggu.
     |
     | Dua instance, bukan satu: itu yang membedakan "dipulihkan dari Orcha"
     | dari "masih tersimpan di memori layar yang membuatnya".
     */
    foreach ([1, 2] as $kaliKe) {
        Livewire::actingAs(adminBantu())
            ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
            ->assertSet('tagihanDokuTersimpan', true)
            ->assertSet('tagihanDoku.url', 'https://sandbox.doku.com/checkout/link/tersimpan');
    }
});

test('tagihan tanpa tautan tidak dipulihkan — sisa panggilan DOKU yang gagal di tengah', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup(['url' => null]));

    /*
     | Orcha sudah menyaringnya, dan lemon tetap menjaganya sendiri: panel
     | yang terbuka untuk tagihan tanpa tautan menyodorkan tombol "Kirim ke
     | Pelanggan" yang mengirim pesan berisi tautan kosong. Yang menerimanya
     | tidak punya cara tahu bahwa yang salah bukan dia.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('tagihanDokuTersimpan', false)
        ->assertSet('tagihanDoku', []);
});

test('Orcha yang belum mengirim kunci tagihan_doku tidak membuat layar ini pecah', function () {
    /*
     | Orcha dan lemon tidak dirilis bersamaan. Selama server Orcha-nya belum
     | diperbarui, kuncinya memang tidak ada — dan layar yang mati karena
     | "Undefined array key" di situ membuat seluruh detail pendaftaran tidak
     | bisa dibuka, bukan cuma satu kartunya.
     */
    $baris = barisBantu();
    unset($baris['tagihan_doku']);
    config()->set('uji.bantu.tagihan_doku', null);

    Http::fake(function ($permintaan) use ($baris) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
                'doku' => ['aktif' => true, 'metode' => [['kode' => 'QRIS', 'label' => 'QRIS']]],
            ]]);
        }

        return Http::response(['data' => $baris]);
    });

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('tagihanDoku', [])
        ->assertSee('Buatkan tautannya');
});

test('gaya khas halaman ini DILINGKUPI — ia ikut terkirim ke layar lain lewat partial bersamanya', function () {
    config()->set('uji.bantu.tagihan_doku', tagihanHidup());

    /*
     | Tabrakan nama kelas sudah sekali terjadi di keluarga layar ini dan
     | lolos dari tujuh angka kerapian: `.pd-bantu` dipakai sepuluh kali di
     | rincian pendaftaran untuk KETERANGAN KECIL, lalu dipakai ulang sebagai
     | wadah panel Bantu Bayar. Wadahnya mewarisi font-size .76rem dan warna
     | redup milik keterangan, sementara sepuluh keterangan itu jadi
     | display:flex bergap 16px. Tidak ada yang tertimpa, tidak ada yang
     | menggulir — periksa-rapi.js melaporkan BERSIH, cuma ukuran hurufnya
     | yang salah di tempat yang salah.
     |
     | Panel itu sudah tidak ada; halaman ini memakai awalan `pb-` sendiri.
     | Yang menggantikan penjagaannya adalah pintu yang SAMA, satu lapis lebih
     | awal: setiap aturan khas halaman ini wajib dilingkupi
     | `.pb-bantu-halaman`. Blok <style> halaman ini berdampingan dengan tiga
     | partial gaya bersama di markah yang sama, dan aturan `pb-` telanjang
     | akan mengikutinya ke layar mana pun yang memuat partial itu.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->html();

    expect($html)->toContain('class="dsb pb-bantu-halaman"');

    /*
     | Dibatasi pada blok <style> HALAMAN INI, yang berdiri paling depan di
     | markahnya: `.pb-status` milik partial gaya Orcha juga berawalan sama,
     | dan memeriksanya di seluruh markah menuntut partial orang lain
     | mengikuti pelingkup halaman ini.
     */
    $tutup = strpos($html, '</style>');
    expect($tutup)->not->toBeFalse('blok <style> halaman ini tidak ditemukan');
    $gayaHalaman = substr($html, 0, (int) $tutup);

    preg_match_all('/^\s*(\.pb-[\w-]+)/m', $gayaHalaman, $cocok);

    // Penjaga yang tidak menemukan apa pun lolos hampa: kalau blok gayanya
    // berpindah berkas, uji ini harus GAGAL, bukan diam-diam hijau.
    expect($cocok[1])->not->toBeEmpty('tidak satu pun aturan .pb-* ditemukan — blok gaya halaman ini pindah?');

    $telanjang = array_values(array_unique(array_diff($cocok[1], ['.pb-bantu-halaman'])));
    expect($telanjang)->toBe([], 'aturan .pb-* tanpa pelingkup: '.implode(', ', $telanjang));
});

/*
|--------------------------------------------------------------------------
| Cicilan
|--------------------------------------------------------------------------
|
| Dilaporkan pemilik proyek 24 Des 2026 atas tangkapan halaman ini: "untuk
| cicilan nya kenapa tidak ada ?", pada pendaftaran yang ketika diperiksa
| MEMANG boleh dicicil.
|
| Sebabnya: pil "Cicilan" hanya terbit kalau rencananya SUDAH ada, dan
| rencananya cuma bisa dibuat dari layar lain. Praktis ia tidak pernah
| terlihat di sini. Orcha memakai controller yang sama untuk trip dan sewa —
| GET /pendaftaran/{id}/angsuran memulangkan izin, alasan penolakan, pilihan
| termin, dan rencana yang berlaku, persis seperti untuk sewa — jadi yang
| kurang memang layarnya, bukan servernya.
*/

test('pil Cicilan terbit dari IZIN Orcha, bukan menunggu rencananya ada', function () {
    config()->set('uji.bantu.angsuran', angsuranBoleh());

    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->html();

    // Pilnya ada, dan katanya "Cicilan" — bukan "Angsuran". Yang membacanya
    // admin yang sedang menirukan kata pemesan di telepon.
    expect($html)->toContain('data-jenis="angsuran"');
    expect($html)->toContain('>Cicilan</b>');

    // Angkanya BELUM disebut: tanpa rencana tidak ada termin yang bisa
    // ditunjuk, dan angka yang ditebak lemon berbeda dari yang ditagih Orcha.
    expect($html)->toContain('termin berikutnya');

    // Dan panel rencananya ikut terbit, dengan angka dari Orcha.
    expect($html)->toContain('Boleh dicicil sampai 2×.');
    expect($html)->toContain('Rp 3.000.000');
});

test('pilnya TIDAK terbit saat Orcha tidak mengizinkan, dan alasannya disebut', function () {
    config()->set('uji.bantu.angsuran', [
        'boleh_diangsur' => false, 'lunas' => false, 'pilihan' => [], 'rencana' => null,
        'alasan' => 'keberangkatannya kurang dari 14 hari lagi',
    ]);

    /*
     | Pilihan yang lenyap TANPA SEBAB itulah cacat aslinya: admin
     | menyimpulkan pendaftarannya memang tidak bisa dicicil, lalu
     | mengatakannya ke pemesan. Alasannya kalimat dari Orcha, bukan
     | karangan lemon — ambangnya milik server.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->html();

    expect($html)->not->toContain('data-jenis="angsuran"');
    expect($html)->toContain('Belum bisa dicicil — keberangkatannya kurang dari 14 hari lagi');
});

test('Orcha yang tidak menjawab dibedakan dari "tidak boleh"', function () {
    config()->set('uji.bantu.angsuran_mati', true);

    /*
     | Dua keadaan yang di layar lama terlihat sama persis: pilihan hilang,
     | tanpa kalimat apa pun. Yang satu "aturannya melarang", yang satu
     | "pertanyaannya tidak sampai" — dan yang kedua cukup diperbaiki dengan
     | memuat ulang halaman. Cacat yang sama sudah dilaporkan di layar sewa.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->html();

    expect($html)->not->toContain('data-jenis="angsuran"');
    expect($html)->toContain('Pilihan cicilan belum bisa ditampilkan');

    // Dan BUKAN kalimat penolakan: menyebut "belum bisa dicicil" untuk
    // pesanan yang sebenarnya boleh adalah kalimat yang dibacakan ke pemesan.
    expect($html)->not->toContain('Belum bisa dicicil');
});

test('memilih jumlah terminnya sekaligus memindahkan yang ditagih ke cicilan', function () {
    config()->set('uji.bantu.angsuran', angsuranBoleh());

    /*
     | Kalau tidak, layar menjanjikan jadwal cicilan sambil tetap menagih uang
     | muka: panel di bawah menunjukkan tiga termin, pil di atas masih "Uang
     | muka (DP)", dan tagihan yang terbit mengikuti pil — bukan panelnya.
     */
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('bantuJenis', 'dp')
        ->call('pilihTermin', 3)
        ->assertSet('cicilanTermin', 3)
        ->assertSet('bantuJenis', 'angsuran');

    // Jadwal pilihan yang ditekan ikut tergambar, supaya yang dibacakan ke
    // pemesan angka yang sama dengan yang akan terbit.
    expect($layar->html())->toContain('Cicilan ke-2');
});

test('rencananya terbit lewat Orcha, dengan jumlah termin yang dipilih', function () {
    config()->set('uji.bantu.angsuran', angsuranBoleh());

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('pilihTermin', 3)
        ->call('buatRencanaCicilan')
        ->assertHasNoErrors();

    $kiriman = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/angsuran') && $p->method() === 'POST');

    expect($kiriman)->not->toBeNull('permintaan rencana cicilan tidak pernah terkirim ke Orcha');
    expect($kiriman->data())->toBe(['jumlah_termin' => 3]);
});

test('menekan "Buat rencananya" tanpa memilih dulu tidak mengirim apa pun', function () {
    config()->set('uji.bantu.angsuran', angsuranBoleh());

    /*
     | Orcha menolaknya juga (min 2), tetapi penolakan dari sana datang
     | sesudah satu perjalanan jaringan dan terbaca sebagai "sistemnya
     | bermasalah" oleh admin yang sedang berbicara di telepon.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('buatRencanaCicilan')
        ->assertDispatched('toast-error');

    $kiriman = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/angsuran') && $p->method() === 'POST');

    expect($kiriman)->toBeNull('rencana tanpa jumlah termin tetap terkirim ke Orcha');
});

test('rencana yang sudah berlaku tetap membuka pilnya, dan jadwalnya terbaca', function () {
    config()->set('uji.bantu.angsuran', angsuranBoleh([
        'boleh_diangsur' => false,
        'alasan' => 'sudah punya rencana',
        'rencana' => [
            'jumlah_termin' => 3, 'jumlah_cicilan' => 2,
            'termin' => [
                ['urutan' => 1, 'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000',
                    'jatuh_tempo' => '2027-01-01', 'kurang' => 0, 'status' => 'lunas'],
                ['urutan' => 2, 'nominal' => 3000000, 'nominal_teks' => 'Rp 3.000.000',
                    'jatuh_tempo' => '2027-01-05', 'kurang' => 3000000, 'status' => 'menunggu'],
                ['urutan' => 3, 'nominal' => 3000000, 'nominal_teks' => 'Rp 3.000.000',
                    'jatuh_tempo' => '2027-01-08', 'kurang' => 3000000, 'status' => 'menunggu'],
            ],
        ],
    ]));

    /*
     | boleh_diangsur SUDAH false di sini — Orcha berhenti mengizinkan rencana
     | BARU begitu satu rencana berjalan. Terminnya tetap harus ditagih satu
     | per satu, jadi pilnya tidak boleh ikut hilang.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->html();

    expect($html)->toContain('data-jenis="angsuran"');
    expect($html)->toContain('Dicicil 2× — rencananya berlaku.');

    // CICILANNYA yang disebut, bukan terminnya: uang muka bukan cicilan.
    expect($html)->not->toContain('Dicicil 3×');

    // Angka termin berikutnya ikut ke pilnya — yang lunas dilewati.
    expect($html)->toContain('termin berikutnya Rp 3.000.000');
});

test('membatalkan rencananya mengembalikan yang ditagih ke saran Orcha', function () {
    config()->set('uji.bantu.angsuran', angsuranBoleh([
        'rencana' => ['jumlah_termin' => 2, 'jumlah_cicilan' => 1, 'termin' => [
            ['urutan' => 1, 'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000',
                'jatuh_tempo' => '2027-01-01', 'kurang' => 2000000, 'status' => 'menunggu'],
        ]],
    ]));

    /*
     | Pil "Cicilan" yang tertinggal sesudah rencananya dibatalkan menagih
     | termin yang tidak ada lagi, dan Orcha menolaknya dengan 422 — kalimat
     | yang sampai ke admin tanpa menunjuk apa pun.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'angsuran')
        ->call('batalkanRencanaCicilan')
        ->assertSet('cicilanTermin', 0)
        ->assertSet('bantuJenis', 'dp');
});

/*
|--------------------------------------------------------------------------
| Kalimat di bawah kotak "Yang ditagih" — pita, bukan catatan kaki
|--------------------------------------------------------------------------
|
| "tampilkan alert nya yang menarik" (pemilik proyek, 24 Des 2026), atas
| tangkapan baris "Yang akan ditagihkan Rp 1.822.500, ditambah kode unik dari
| Orcha."
|
| Yang dibaca di baris itu jawaban atas pertanyaan terpenting halaman ini, dan
| sebelum ini ia abu-abu setipis keterangan isian, tanpa batas kiri — persis
| rupa catatan kaki yang boleh dilewati.
*/

test('kalimat "Yang akan ditagihkan" berbentuk pita berikon, bukan teks telanjang', function () {
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'pelunasan')
        ->html();

    expect($html)->toContain('class="sw-ditagih-ket pb-pita is-angka"');
    expect($html)->toContain('bi-cash-stack');

    /*
     | Disaring .sw-ditagih-ket.pb-pita, bukan .pb-pita saja.
     |
     | Aturan bersamanya di partials/bayar-gaya berspesifisitas 0,2,0 DAN
     | ditulis SESUDAH blok gaya halaman ini di markah — yang sederajat kalah,
     | jadi pitanya akan kembali abu-abu tanpa ada satu pun yang berubah di
     | berkas ini. Jebakan yang sama sudah tercatat: kueri media tidak
     | menambah spesifisitas, letak bloknya yang menentukan.
     */
    expect($html)->toMatch('/\.pb-bantu-halaman \.sw-ditagih-ket\.pb-pita \{[^}]*display: flex/');

    /*
     | Selebar BARISNYA, dan ini pembalikan dari uji yang sama sehari lebih
     | awal di sesi yang sama.
     |
     | Bentuk pertamanya `width: fit-content` — pita yang memeluk kalimatnya.
     | Alasannya: pita selebar kartu untuk kalimat sependek ini menyisakan
     | tint kosong di kanannya. Pemilik proyek melihat hasilnya dan menjawab
     | "masih ada space kosong": yang ia baca sebagai lubang bukan tint yang
     | melar, melainkan PUTIH di kanan pitanya.
     |
     | Yang menutup ruang itu bukan melebarkan kotaknya melainkan MEMBAGINYA —
     | kalimatnya memang dua fakta — jadi penjaganya menuntut keduanya:
     | pitanya tidak lagi dipatok selebar isi, DAN fakta keduanya benar-benar
     | ada di ujung kanan. Tanpa tuntutan kedua, melebarkan kotaknya saja
     | juga lulus, dan yang lahir tint kosong — persis bentuk yang ditolak
     | sebelumnya.
     */
    expect($html)->not->toMatch('/\.pb-bantu-halaman \.sw-ditagih-ket\.pb-pita \{[^}]*width: fit-content/');
    expect($html)->toContain('<span class="pb-pita-sisi">ditambah kode unik dari Orcha — jangan dibulatkan</span>');
    expect($html)->toMatch(
        '/\.pb-bantu-halaman \.sw-ditagih-ket\.pb-pita \.pb-pita-sisi \{[^}]*margin-left: auto/'
    );

    // Angka uang tidak boleh patah dua baris: yang membacanya menduga digit
    // yang berpindah baris, lalu menyebutkannya lewat telepon.
    expect($html)->toMatch('/\.pb-bantu-halaman \.sw-ditagih-ket\.pb-pita strong \{[^}]*white-space: nowrap/');
});

test('tiga keadaannya berbeda rupa — yang menahan tidak setenang yang sudah pasti', function () {
    /*
     | Menyamakan ketiganya membuat "belum bisa dicicil" terbaca sama
     | tenangnya dengan angka yang sudah pasti, dan admin melewatinya.
     */
    $angka = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'pelunasan')
        ->html();

    $isi = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '')
        ->html();

    config()->set('uji.bantu.angsuran', [
        'boleh_diangsur' => false, 'lunas' => false, 'pilihan' => [], 'rencana' => null,
        'alasan' => 'keberangkatannya kurang dari 14 hari lagi',
    ]);

    $tahan = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->html();

    expect($angka)->toContain('pb-pita is-angka')->not->toContain('pb-pita is-isi');
    expect($isi)->toContain('pb-pita is-isi')->not->toContain('pb-pita is-angka');
    expect($tahan)->toContain('pb-pita is-tahan');

    // Dan ketiganya memang bertint berbeda, bukan cuma bernama berbeda.
    foreach ([
        ['is-angka', '#f0f9ff'],
        ['is-isi', '#f8fafc'],
        ['is-tahan', '#fffbeb'],
    ] as [$rupa, $latar]) {
        expect($angka)->toMatch(
            '/\.pb-bantu-halaman \.sw-ditagih-ket\.pb-pita\.'.$rupa.' \{[^}]*background: '.$latar.'/'
        );
    }
});

test('tinta tiap pita lolos ambang kontras di atas tintnya sendiri', function () {
    /*
     | Dihitung, bukan dikira. Tint membuat latarnya lebih gelap daripada
     | putih, jadi warna tinta yang cukup di atas kartu putih belum tentu
     | cukup di atas pitanya — dan ini teks TERKECIL di kartu itu.
     |
     | Pasangannya DIBACA dari gayanya, tidak diketik di sini.
     |
     | Bentuk pertama uji ini menuliskan keenam warnanya sebagai tetapan lalu
     | menghitung rasio tetapan itu — ia menguji aritmetikanya sendiri, bukan
     | halamannya. Terbukti: mutasi yang menurunkan tinta fakta kedua ke
     | #0284c7 (3,84:1) LOLOS HIJAU. Penjaga yang lolos hampa, untuk ketiga
     | kalinya di repo ini, dan lagi-lagi hanya mutasi yang menemukannya.
     */
    config()->set('uji.bantu.angsuran', [
        'boleh_diangsur' => false, 'lunas' => false, 'pilihan' => [], 'rencana' => null,
        'alasan' => 'keberangkatannya kurang dari 14 hari lagi',
    ]);

    $gaya = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->html();

    $luminansi = function (string $hex): float {
        $kanal = array_map(function (string $dua): float {
            $v = hexdec($dua) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $kanal[0] + 0.7152 * $kanal[1] + 0.0722 * $kanal[2];
    };

    $rasio = function (string $a, string $b) use ($luminansi): float {
        $x = $luminansi($a);
        $y = $luminansi($b);

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    };

    // Rumusnya dibuktikan DULU dengan pasangan yang sudah diketahui gagal;
    // tanpa ini, rumus yang salah arah akan meluluskan semua pasangan.
    // #6b7280 di atas #f1f5f9 = 4,41:1 — terukur, dan sudah tercatat.
    expect($rasio('#6b7280', '#f1f5f9'))->toBeLessThan(4.5);

    /*
     | (?<!-) WAJIB: tanpa itu "border-color: #bae6fd" ikut tercocok sebagai
     | warna tintanya, dan yang diperiksa jadi garis tepi — yang memang boleh
     | muda, karena ia bentuk dan bukan huruf.
     */
    $ambil = function (string $pemilih, string $sifat) use ($gaya): ?string {
        $pola = '/'.preg_quote($pemilih, '/').' \{[^}]*(?<!-)'.$sifat.': (#[0-9a-fA-F]{6})/';

        return preg_match($pola, $gaya, $m) ? strtolower($m[1]) : null;
    };

    $pasangan = [];

    foreach (['is-angka', 'is-isi', 'is-tahan'] as $rupa) {
        $induk = '.pb-bantu-halaman .sw-ditagih-ket.pb-pita.'.$rupa;
        $latar = $ambil($induk, 'background');

        expect($latar)->not->toBeNull('tint '.$rupa.' tidak ditemukan di gayanya');

        foreach ([$induk, $induk.' .pb-pita-sisi'] as $pemilih) {
            if ($tinta = $ambil($pemilih, 'color')) {
                $pasangan[] = [$pemilih, $tinta, $latar];
            }
        }
    }

    // Penjaga yang tidak menemukan apa pun lolos hampa: tiga rupa, dua di
    // antaranya berfakta kedua, jadi minimal lima pasang.
    expect(count($pasangan))->toBeGreaterThanOrEqual(5,
        'cuma '.count($pasangan).' pasang warna terbaca dari gayanya');

    foreach ($pasangan as [$pemilih, $tinta, $latar]) {
        expect($rasio($tinta, $latar))->toBeGreaterThanOrEqual(4.5,
            $pemilih.': '.$tinta.' di atas '.$latar.' cuma '.round($rasio($tinta, $latar), 2).':1');
    }
});

/*
|--------------------------------------------------------------------------
| Uang yang sudah diterima — dicatat di halaman ini juga
|--------------------------------------------------------------------------
|
| "untuk bantu bayar yang di bantu admin baik transfer maupun doku masuk ke
| bukti pembayaran" (pemilik proyek, 24 Des 2026).
|
| Jalur DOKU sudah tercatat sendiri: Orcha menuliskan pembayarannya begitu
| pemesan menyelesaikannya, dengan kanal 'doku', dan barisnya muncul di kartu
| Pembayaran halaman rincian. Jalur TRANSFER tidak — sampai sekarang halaman
| ini berakhir pada kalimat "catat sendiri di halaman rinciannya": halaman
| terpanjang di lemon, dibuka ulang hanya untuk enam medan yang kodenya sudah
| ada. Yang terjadi berikutnya bukan admin berpindah halaman, melainkan
| pembayarannya tidak dicatat sama sekali.
*/

test('halaman ini menawarkan pencatatan uang masuk, dan borangnya baru terbit saat diminta', function () {
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7]);

    $layar->assertSee('Uangnya sudah masuk?')
        ->assertSee('Catat pembayaran')
        ->assertSee('bukaFormulirBayar', escape: false)
        // Enam medan yang selalu terbuka mendorong jalur bayarnya ke bawah
        // layar, padahal itu yang dicari sembilan dari sepuluh kali.
        ->assertDontSee('Bank pengirim')
        ->assertSet('bukaBayar', false);

    $layar->call('bukaFormulirBayar')
        ->assertSet('bukaBayar', true)
        ->assertSee('Bank pengirim')
        ->assertSee('Bukti transfer');
});

test('borangnya terbuka sudah berisi saran dari tagihan, bukan kosong', function () {
    /*
     | Angka yang diketik di sini bukan angka bebas: admin sedang mencocokkan
     | mutasi rekening dengan tagihan yang Orcha sudah hitung. Mengetiknya
     | ulang berarti mengetik ulang angka yang sudah tertulis di layar yang
     | sama — dan pada angka jutaan itulah satu digit paling mudah hilang.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->assertSet('bayar.jenis', 'dp')
        // DP 25% dari Rp 8.000.000, bertitik seperti isian uang lain.
        ->assertSet('bayar.nominal', '2.000.000')
        // Atas nama pengirim hampir selalu si pemesan.
        ->assertSet('bayar.atas_nama_pengirim', 'Bu Sri');
});

test('pembayaran transfer yang dicatat di sini benar-benar sampai ke Orcha', function () {
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '2.000.000')
        ->set('bayar.bank_pengirim', 'BCA')
        ->set('bayar.atas_nama_pengirim', 'Bu Sri')
        ->call('catatBayar')
        ->assertHasNoErrors()
        // Borangnya tertutup lagi sesudahnya: borang yang tetap terisi
        // mengundang tekanan kedua, dan yang lahir pembayaran kembar.
        ->assertSet('bukaBayar', false);

    $kiriman = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/pendaftaran/7/pembayaran') && $p->method() === 'POST');

    expect($kiriman)->not->toBeNull('pembayaran tidak pernah terkirim ke Orcha');

    // Angkanya BULAT, tanpa titik: titik yang ikut terkirim membuat Orcha
    // menolaknya, atau lebih buruk, membacanya jadi angka lain.
    expect($kiriman->data()['nominal'])->toBe(2000000);
    expect($kiriman->data()['bank_pengirim'])->toBe('BCA');
});

test('bukti transfernya ikut terkirim sebagai berkas, bukan hilang di jalan', function () {
    /*
     | Inilah yang membuat pembayaran berjalur transfer punya BUKTI di kartu
     | Pembayaran — yang lewat DOKU dibuktikan nomor tagihannya sendiri,
     | yang lewat transfer hanya oleh tangkapan mutasi ini.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('bayar.nominal', '2.000.000')
        ->set('bayar.bank_pengirim', 'BCA')
        ->set('bayar.atas_nama_pengirim', 'Bu Sri')
        ->set('buktiBayar', \Illuminate\Http\UploadedFile::fake()->image('mutasi.jpg'))
        ->call('catatBayar')
        ->assertHasNoErrors();

    Http::assertSent(fn ($p) => str_contains($p->url(), '/pendaftaran/7/pembayaran')
        && $p->hasFile('bukti'));
});

test('borangnya tetap ada justru saat KEDUA jalur bayar mati', function () {
    config()->set('uji.bantu.aktif', false);
    cache()->forget('orcha.rujukan');

    /*
     | Keadaan paling repot: rekening belum disetel di Orcha DAN DOKU
     | dimatikan. Di situ mencatat uang yang sudah diterima justru
     | satu-satunya hal yang masih bisa dikerjakan dari halaman ini —
     | menaruh kartunya di dalam cabang "ada jalur bayar" membuatnya ikut
     | hilang tepat ketika ia paling dibutuhkan.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSee('Belum ada cara bayar yang aktif')
        ->assertSee('Uangnya sudah masuk?');
});

test('pendaftaran yang dibatalkan tidak menawarkan pencatatan uang masuk', function () {
    config()->set('uji.bantu.status', 'batal');

    /*
     | Mencatat uang masuk pada pesanan yang dibatalkan hampir selalu salah
     | orang, dan angkanya menggerakkan laporan keuangan ke arah yang tidak
     | bisa ditarik kembali dengan satu tombol.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertDontSee('Uangnya sudah masuk?')
        // Dan tombolnya benar-benar PERGI, bukan cuma judulnya: muatan
        // Livewire bisa dikirim tanpa pernah melewati layarnya, jadi yang
        // diperiksa di sini keberadaan pemicunya.
        ->assertDontSee('bukaFormulirBayar', escape: false);
});

test('borangnya SATU SUMBER dengan halaman rincian — kode maupun markahnya', function () {
    /*
     | Enam medan tentang UANG. Dua salinan yang menyimpang satu medan saja
     | berarti pembayaran tercatat berbeda tergantung dari layar mana admin
     | membukanya — dan yang menemukannya bukan uji, melainkan selisih di
     | laporan keuangan berbulan-bulan kemudian.
     |
     | Diperiksa pada SUMBERNYA, bukan pada hasil render: dua layar yang
     | kebetulan menampilkan kalimat yang sama tetap lulus kalau markahnya
     | disalin, dan menyalin markah persis itulah yang mau dicegah.
     */
    foreach ([
        'app/Livewire/Pages/Admin/Orcha/Pendaftaran/OrchaPendaftaranDetail.php',
        'app/Livewire/Pages/Admin/Orcha/Pendaftaran/OrchaPendaftaranBantuBayar.php',
    ] as $kelas) {
        /*
         | Dicari pada baris `use` DI DALAM kelasnya (menjorok empat spasi),
         | bukan sekadar namanya: baris impor di kepala berkas memuat nama
         | yang sama, jadi penjaga yang mencari namanya saja tetap hijau untuk
         | impor yang tidak dipakai satu pun.
         */
        expect(file_get_contents(base_path($kelas)))
            ->toMatch('/^    use [^;]*MencatatPembayaranPendaftaran/m');
    }

    foreach (['detail', 'bantu-bayar'] as $layar) {
        expect(file_get_contents(resource_path(
            "views/livewire/pages/admin/orcha/pendaftaran/{$layar}.blade.php"
        )))->toContain('pendaftaran.partials.catat-bayar');
    }

    // Dan salinan lamanya benar-benar PERGI dari komponen rincian, bukan
    // cuma tertimpa traitnya — dua definisi catatBayar() adalah dua aturan
    // validasi yang bisa menyimpang.
    expect(file_get_contents(base_path(
        'app/Livewire/Pages/Admin/Orcha/Pendaftaran/OrchaPendaftaranDetail.php'
    )))->not->toContain('public function catatBayar(): void');
});

test('kartu pencatatan itu BERADA DI DALAM pembungkus .dsb halaman', function () {
    /*
     | Cacat yang sudah terjadi, dan tidak satu pun dari tujuh angka
     | menyebutnya: kartunya dipasang SESUDAH </div> yang menutup
     | ".dsb pb-bantu-halaman", jadi ia jadi saudara pembungkusnya, bukan
     | anaknya.
     |
     | Yang hilang di luar sana bukan sekadar jarak: seluruh tetapan warna
     | halaman ini (--dsb-tepi dan kawan-kawannya) menempel pada .dsb.
     | Tanpa tetapan itu `border: 1px solid var(--dsb-tepi)` menjadi
     | deklarasi yang tidak sah seluruhnya, dan hasilnya BUKAN garis abu-abu
     | muda melainkan `0px none` — keenam isian borang uang kehilangan
     | kotaknya, dan yang tersisa cuma teks mengambang.
     |
     | Terukur lewat getComputedStyle, bukan dikira: borderTopWidth "0px",
     | borderTopStyle "none". Ketujuh angka melaporkan BERSIH untuk bentuk
     | yang rusak itu — tidak ada yang menggulir, tidak ada yang tertimpa.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->html();

    /*
     | Jangkarnya TAG PEMBUKANYA, bukan nama kelasnya.
     |
     | Nama itu muncul lebih dulu puluhan kali di dalam blok gaya halaman —
     | setiap aturan CSS-nya dilingkupi .pb-bantu-halaman. Mulai dari sana,
     | hitungannya dimulai di tengah tumpukan dan hasilnya selalu memuat
     | seluruh halaman: penjaga yang lulus apa pun bentuknya. Ketahuan hanya
     | karena mutasinya dijalankan, dan mutasinya LOLOS.
     */
    $mulai = strpos($html, '<div class="dsb pb-bantu-halaman"');
    expect($mulai)->not->toBeFalse();

    // Potong tepat sepanjang isi pembungkusnya: hitung <div> yang dibuka dan
    // ditutup sampai seimbang kembali. Memotong "sampai </div> berikutnya"
    // akan selalu lulus, karena kartunya memang ada di suatu tempat sesudahnya.
    $dalam = 0;
    $isi = '';
    $sisa = substr($html, $mulai);

    while (preg_match('/<div\b|<\/div>/', $sisa, $cocok, PREG_OFFSET_CAPTURE)) {
        $potong = $cocok[0][1] + strlen($cocok[0][0]);
        $isi .= substr($sisa, 0, $potong);
        $sisa = substr($sisa, $potong);

        $dalam += $cocok[0][0] === '</div>' ? -1 : 1;

        if ($dalam === 0) {
            break;
        }
    }

    expect($dalam)->toBe(0);
    expect($isi)->toContain('pb-masuk');
});

test('kaki kartu bayar tidak lagi menyuruh pergi ke halaman lain', function () {
    /*
     | Kalimatnya dulu: "Uang yang masuk dicatat di halaman rinciannya" —
     | benar sampai 24 Des 2026, dan sejak itu menyesatkan: pencatatannya ada
     | di kartu tepat di bawah kalimat itu. Petunjuk yang menyuruh pergi dari
     | tempat yang sudah menyediakannya bukan sekadar basi; orang
     | mengikutinya, lalu membuka halaman terpanjang di lemon untuk enam
     | medan yang ada satu layar di bawah matanya.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('caraBayar', 'doku')
        ->assertDontSee('dicatat di halaman rinciannya')
        ->assertSee('catat di kartu di bawah ini');
});

/*
|--------------------------------------------------------------------------
| Pemesan berganti pikiran: tadi QRIS, sekarang transfer
|--------------------------------------------------------------------------
|
| Ditanyakan pemilik proyek 24 Des 2026. Tautan DOKU tidak ikut mati karena
| jalurnya dipindah — ia hidup setengah jam di DOKU (config doku.batas_bayar_menit),
| dan selama itu uang masih bisa masuk lewatnya. Orcha tidak menyediakan
| pembatalan tautan, dan menandainya "batal" di sisi kita saja justru
| berbahaya: halamannya tetap menerima uang sementara admin berhenti waspada.
|
| Yang bisa dikerjakan dengan jujur: menyebut bahwa ia masih hidup, dan sampai
| kapan — di tempat admin sedang membacakan nomor rekening.
*/

/** Rekening yang sudah disetel, supaya jalur transfer bisa dipilih di uji. */
function rekeningBantu(): array
{
    return ['bank' => 'BCA', 'nomor' => '8610 2233 4455', 'atas_nama' => 'PT Asthana Cipta Mandiri'];
}

/** Tagihan DOKU yang masih hidup sekian menit lagi. */
function tagihanDokuHidup(int $menit = 22): array
{
    return [
        'invoice' => 'OT-0309-BANTU1-DP-01',
        'url' => 'https://sandbox.doku.com/checkout/link/abc123',
        'jenis' => 'dp', 'jenis_label' => 'Uang Muka (DP)',
        'nominal' => 2000257, 'nominal_teks' => 'Rp 2.000.257',
        'nominal_pokok' => 2000000, 'kode_unik' => 257,
        'metode' => 'QRIS', 'metode_label' => 'QRIS (semua e-wallet & m-banking)',
        'kedaluwarsa_pada' => now()->addMinutes($menit)->toIso8601String(),
    ];
}

test('pindah ke transfer sementara tautan DOKU masih hidup diperingatkan, berikut jamnya', function () {
    config()->set('uji.bantu.rekening', rekeningBantu());
    config()->set('uji.bantu.tagihan_doku', tagihanDokuHidup(22));

    $jam = now()->addMinutes(22)->timezone(config('app.timezone'))->format('H.i');

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        // Halaman memilihkan DOKU karena tagihannya ada; admin memindahkannya.
        ->call('pilihCara', 'transfer')
        ->assertSet('caraBayar', 'transfer')
        /*
         | Jamnya disebut, bukan "beberapa menit lagi": yang dibacakan lewat
         | telepon jam, dan "setengah jam lagi" dari kapan tidak ada yang tahu.
         |
         | DIURUT bersama kalimatnya, bukan dicari sendirian. Jam yang sama
         | sudah tertulis di pesan WhatsApp milik panel tautan ("Halaman ini
         | berlaku sampai 24 Desember 2026, 23.11"), jadi assertSee($jam)
         | saja tetap hijau walau pitanya berhenti menyebut jam sama sekali —
         | terbukti: mutasi "jamnya tidak pernah disebut" LOLOS.
         */
        ->assertSeeInOrder(['masih bisa dibayar', 'sampai pukul', $jam]);
});

test('peringatan itu TIDAK muncul di jalur DOKU sendiri', function () {
    config()->set('uji.bantu.rekening', rekeningBantu());
    config()->set('uji.bantu.tagihan_doku', tagihanDokuHidup());

    /*
     | Di panel DOKU tautan itu memang yang sedang dipakai. Memperingatkannya
     | di situ sama dengan memperingatkan admin tentang hal yang sedang ia
     | kerjakan — dan peringatan yang muncul di tempat yang salah membuat
     | peringatan yang sama berhenti dibaca di tempat yang benar.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('caraBayar', 'doku')
        ->assertDontSee('masih bisa dibayar');
});

test('tautan yang sudah lewat waktunya tidak diperingatkan lagi', function () {
    config()->set('uji.bantu.rekening', rekeningBantu());
    config()->set('uji.bantu.tagihan_doku', tagihanDokuHidup(-5));

    /*
     | Lewat tenggatnya, DOKU sendiri menolak pembayarannya — payment_due_date
     | yang kita kirim itu juga yang berlaku di sana. Peringatan yang tetap
     | berdiri untuk bahaya yang sudah lewat adalah cara tercepat membuat
     | peringatan berikutnya diabaikan.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('pilihCara', 'transfer')
        ->assertSet('caraBayar', 'transfer')
        ->assertDontSee('masih bisa dibayar');
});

test('tanpa tagihan DOKU yang hidup, jalur transfer tidak memperingatkan apa pun', function () {
    config()->set('uji.bantu.rekening', rekeningBantu());

    // Keadaan BIASA: hampir setiap pembukaan halaman memang tidak menemukan
    // tagihan hidup. Pita yang berdiri di keadaan biasa berhenti jadi pita.
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('pilihCara', 'transfer')
        ->assertSet('caraBayar', 'transfer')
        ->assertDontSee('masih bisa dibayar');
});

test('tautan tanpa keterangan jam tetap dianggap hidup', function () {
    config()->set('uji.bantu.rekening', rekeningBantu());

    $tagihan = tagihanDokuHidup();
    unset($tagihan['kedaluwarsa_pada']);
    config()->set('uji.bantu.tagihan_doku', $tagihan);

    /*
     | Orcha sudah menyaring yang kedaluwarsa sebelum mengirimkannya
     | (TagihanDokuHidup::untuk). Menganggap yang tak berjam sebagai MATI
     | berarti menyembunyikan tautan yang masih menerima uang — kesalahan yang
     | arahnya paling merugikan.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('pilihCara', 'transfer')
        ->assertSee('masih bisa dibayar');
});

test('slip rekening menunjuk kartu pencatatan di halaman ini, bukan halaman lain', function () {
    config()->set('uji.bantu.rekening', rekeningBantu());

    /*
     | Kalimatnya dulu: "Pembayarannya masih harus dicatat sendiri di halaman
     | rinciannya" — benar sampai 24 Des 2026. Sejak borang pencatatan pindah
     | ke halaman ini, ia menyuruh admin pergi ke halaman terpanjang di lemon
     | untuk enam medan yang ada satu layar di bawah matanya. Dan petunjuk
     | yang salah arah tidak diabaikan orang; ia diikuti.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('pilihCara', 'transfer')
        ->assertDontSee('dicatat sendiri di halaman')
        ->assertSee('bukti transfernya ikut diunggah di situ');
});

test('"Batalkan rencananya" selebar barisnya, dan merahnya terlihat tanpa disentuh', function () {
    /*
     | Dilaporkan pemilik proyek 24 Des 2026 pada tangkapan layar halaman ini:
     | "perbaiki button batalkan rencana nya supaya panjang saja". Tombolnya
     | berdiri di kiri baris terakhir dengan empat perlima baris menganga di
     | kanannya — lubang yang sama dengan yang sudah ditutup pada tombol
     | "Buat rencananya" tepat di tempat yang sama, satu keadaan sebelumnya.
     |
     | Ketujuh angka TIDAK menyentuhnya: wadah yang isinya satu tombol bukan
     | wadah kosong, tidak ada yang menumpuk, tidak ada yang melebar. Jadi
     | penjaganya memeriksa SUMBER gayanya.
     |
     | Warnanya ikut dijaga di baris yang sama, dan bukan karena kebetulan
     | bertetangga: komentar di kedua layar Bantu Bayar sudah menyebut "latar
     | tint merah" sejak tombolnya lahir, sementara aturan yang memberikan
     | tint itu cuma ada di layar rincian sewa. Di sini tombolnya tergambar
     | PUTIH POLOS — komentar yang berbohong selama berhari-hari, dan yang
     | menemukannya tangkapan layar pemilik proyek, bukan satu pun uji.
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/bayar-gaya.blade.php'
    ));

    $aturan = null;

    if (preg_match('/\.dsb-tombol\.sw-cicilan-batal\s*\{([^}]*)\}/', $gaya, $cocok)) {
        $aturan = $cocok[1];
    }

    expect($aturan)->not->toBeNull('aturan .sw-cicilan-batal tidak ada di gaya bersamanya');
    expect($aturan)->toContain('width: 100%');
    // Tintnya, BUKAN merah pekat: ini pemicu tindakan merusak, bukan
    // tindakan merusaknya sendiri. Yang pekat dipakai tombol pembenar di
    // dalam dialognya.
    expect($aturan)->toContain('rgba(220, 38, 38, .1)')->toContain('#991b1b');

    // Lebarnya milik TOMBOLNYA; wadahnya memuat tombol lain di keadaan lain.
    expect($gaya)->not->toContain('.sw-cicilan-aksi { width: 100%');

    /*
     | Komentar CSS-nya tertutup — dan ini BUKAN kerapian.
     |
     | Satu penutup komentar yang hilang membuat peramban menelan aturan
     | berikutnya utuh:
     | tombolnya kembali sempit DAN putih, sementara berkasnya tetap memuat
     | aturan yang benar dan setiap uji sumber tetap hijau. Sudah terjadi
     | pada putaran ini, dan yang menemukannya probe getComputedStyle —
     | lebar 203px dari induk 804px, latar rgb(255,255,255).
     */
    expect(substr_count($gaya, '/*'))->toBe(substr_count($gaya, '*/'));

    // Layar rincian sewa tidak meng-include gaya bersamanya, jadi nilainya
    // memang ditulis dua kali — dan dua salinan yang berbeda berarti tombol
    // yang sama berubah bentuk tergantung dari mana admin membukanya.
    expect(file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/detail.blade.php'
    )))->toMatch('/\.sw-detail \.dsb-tombol\.sw-cicilan-batal\s*\{[^}]*width: 100%/');

    // Dan tombolnya benar-benar memakai kelas itu di halaman ini.
    config()->set('uji.bantu.angsuran', angsuranBoleh(['rencana' => [
        'jumlah_termin' => 2, 'ingatkan_hari_sebelum' => 3,
        'termin' => [
            ['urutan' => 1, 'label' => 'Uang muka', 'nominal' => 2000000,
                'nominal_teks' => 'Rp 2.000.000', 'kurang' => 2000000,
                'kurang_teks' => 'Rp 2.000.000', 'jatuh_tempo' => '2027-01-01',
                'jatuh_tempo_teks' => '1 Jan 2027', 'status' => 'menunggu'],
            ['urutan' => 2, 'label' => 'Cicilan 1', 'nominal' => 6000000,
                'nominal_teks' => 'Rp 6.000.000', 'kurang' => 6000000,
                'kurang_teks' => 'Rp 6.000.000', 'jatuh_tempo' => '2027-01-05',
                'jatuh_tempo_teks' => '5 Jan 2027', 'status' => 'menunggu'],
        ],
    ]]));

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSee('sw-cicilan-batal', escape: false)
        ->assertSee('Batalkan rencananya');
});

test('kartu "Uangnya sudah masuk?" berjarak dari kartu bayar di atasnya', function () {
    /*
     | Dilaporkan pemilik proyek 24 Des 2026: "berikan jarak antar card nya".
     |
     | Kartunya saudara kartu bayar, langsung di bawah pembungkus halaman —
     | dan pembungkus itu BUKAN .dsb-rak, jadi tidak ada gap yang memisahkan
     | keduanya. Terukur NOL piksel: bawah kartu pertama 1176, atas kartu
     | kedua 1176. Yang terlihat dua garis tepi yang berhimpit.
     |
     | Ketujuh angka tidak menyentuhnya — dua kartu yang berhimpit tidak
     | menumpuk, tidak melebar, tidak meninggalkan wadah kosong. Jadi
     | penjaganya memeriksa SUMBER gayanya, dan angkanya dibuktikan dengan
     | probe getBoundingClientRect: 26px sesudahnya, sama dengan jarak hero
     | ke kartu pertama.
     |
     | Kedua halaman Bantu Bayar dijaga sekaligus: cacatnya sama persis di
     | sewa, dan nilai yang disalin ke dua tempat akan berbeda suatu saat.
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/bayar-gaya.blade.php'
    ));

    expect($gaya)->toMatch(
        '/\.pb-bantu-halaman > \.dsb-kartu \+ \.dsb-kartu,\s*\n\s*\.sw-bantu-halaman > \.dsb-kartu \+ \.dsb-kartu\s*\{[^}]*margin-top: clamp\(18px, 2\.6vw, 26px\)/'
    );

    // Dan kartunya benar-benar SAUDARA kartu bayarnya — bukan anaknya.
    // Kalau suatu saat ia dipindah ke dalam, aturan di atas berhenti
    // mengenainya tanpa satu pun uji berubah warna.
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->html();

    $blok = strpos($html, 'sw-bayar-blok');
    $masuk = strpos($html, 'dsb-kartu pb-masuk');

    expect($blok)->not->toBeFalse();
    expect($masuk)->not->toBeFalse();
    expect($masuk)->toBeGreaterThan($blok);
});

/*
 | ---------------------------------------------------------------------------
 | Borang catat pembayaran: keterangan berbentuk pil, dan kotak unggah
 |
 | Dilaporkan pemilik proyek dari layar sungguhan: "tampilan nya masih kurang
 | rapi… pastikan clean dan tidak ada space kosong. untuk teks di bawah inputan
 | atau pita teks berikan span. untuk upload gambar nya juga tampilkan yang
 | menarik."
 |
 | Tiga hal, dan ketiganya cacat yang bisa disebut:
 |
 |  1. Hanya DUA dari tujuh medan punya keterangan. Karena keterangan menambah
 |     tinggi kolomnya, kolom tanpa keterangan meninggalkan ruang kosong tepat
 |     di sebelah yang punya — terbaca sebagai lubang, bukan sebagai medan yang
 |     kebetulan tidak perlu dijelaskan.
 |  2. Keterangannya teks abu menggantung tanpa batas, berdiri sejajar dengan
 |     label medan berikutnya dengan ukuran huruf yang hampir sama.
 |  3. <input type="file"> apa adanya: "Choose File / no file selected" —
 |     satu-satunya kendali di borang ini yang rupanya ditentukan peramban dan
 |     satu-satunya yang berbahasa Inggris.
 | ---------------------------------------------------------------------------
 */

test('tiap medan borang punya keterangan berbentuk pil, bukan teks menggantung', function () {
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->html();

    // Tujuh medan, tujuh pil — tidak ada kolom yang tingginya tertinggal dari
    // tetangganya hanya karena keterangannya tidak ditulis.
    expect(substr_count($html, 'class="ob-ket"'))->toBe(7);

    // Dan pilnya BENAR-BENAR berbentuk pil: punya latar, tinta, dan jarak
    // sendiri. Gaya yang hilang membuat markahnya tetap ada sementara yang
    // terlihat kembali jadi teks menggantung.
    expect($html)->toMatch('/\.ob-ket\s*\{[^}]*background:\s*#f1f5f9/')
        ->toMatch('/\.ob-ket\s*\{[^}]*color:\s*#475569/')
        ->toMatch('/\.ob-ket\s*\{[^}]*width:\s*fit-content/');

    // Bentuk lamanya benar-benar pergi dari borang ini.
    expect($html)->not->toContain('class="pd-bantu">Sesuai yang tertera');
});

test('kotak unggah bukti punya rupa sendiri, bukan tombol bawaan peramban', function () {
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->html();

    expect($html)
        ->toContain('class="ub-kotak')
        ->toContain('Pilih gambar')
        // Batasnya disebut SEBELUM berkasnya dipilih: 4 MB yang baru
        // ketahuan sesudah unggahan gagal berarti menunggu dua kali.
        ->toContain('maksimal 4 MB')
        // Isiannya tersembunyi, tetapi TIDAK display:none — itu mencabutnya
        // dari urutan tab, dan medan ini jadi tak terjangkau keyboard.
        ->toContain('class="ub-berkas"')
        ->toMatch('/\.ub-berkas\s*\{[^}]*clip:\s*rect\(0, 0, 0, 0\)/')
        ->toMatch('/\.ub-kotak\s*\{[^}]*border:\s*1px dashed/')
        ->toMatch('/\.ub-kotak:focus-within\s*\{[^}]*box-shadow/');

    // Dan isian telanjangnya tidak dipakai lagi di borang ini.
    expect($html)->not->toContain('type="file" accept="image/*" wire:model="buktiBayar"'."\n");
});

test('berkas yang sudah dipilih diperlihatkan, dan bisa dibuang tanpa menutup borang', function () {
    /*
     | Nama berkas saja tidak cukup: "IMG_20261225_0931.jpg" tidak memberi tahu
     | apa pun tentang isinya, dan bukti yang salah unggah baru ketahuan
     | sesudah tersimpan di Orcha.
     |
     | Tombol buangnya ADA karena kotak unggahnya menggantikan bentuk bawaan:
     | pada <input type="file">, "tidak jadi melampirkan apa pun" tidak bisa
     | dilakukan sama sekali — satu-satunya jalan keluar membatalkan seluruh
     | borang dan mengetik ulang enam medan.
     */
    $layar = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('buktiBayar', \Illuminate\Http\UploadedFile::fake()->image('mutasi-bca.jpg'));

    $layar->assertSee('mutasi-bca.jpg')
        ->assertSee('buangBuktiBayar', escape: false)
        // Kotak "Pilih gambar" digantikan, bukan ditumpuk.
        ->assertDontSee('Pilih gambar');

    $layar->call('buangBuktiBayar')
        ->assertSet('buktiBayar', null)
        // Borangnya TETAP terbuka, dan medan lain tidak ikut terhapus.
        ->assertSet('bukaBayar', true)
        ->assertSee('Pilih gambar');
});

test('kaki borang tidak menyisakan separuh baris kosong di sebelah tombolnya', function () {
    /*
     | Tanpa keterangan di kiri, baris kaki cuma dua tombol yang berdempet di
     | sudut kanan dan seluruh separuh kirinya kosong — lubang terakhir di
     | borang yang baru saja dirapikan. Kalimatnya pun memang perlu: ia
     | menjawab pertanyaan yang muncul tepat sebelum tombolnya ditekan.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->html();

    expect($html)
        ->toContain('class="pb-kaki-ket"')
        ->toContain('boleh dilewati')
        ->toMatch('/\.pb-kaki-borang\s*\{[^}]*justify-content:\s*space-between/')
        // Di ponsel tombolnya selebar barisnya: dua tombol sempit
        // berdampingan di 390px menyisakan target sentuh di bawah 44px.
        ->toMatch('/\.pb-kaki-aksi\s*\{\s*width:\s*100%/');
});

test('borang sewa memakai kotak unggah dan pil keterangan yang SAMA', function () {
    /*
     | Admin yang sama memakai kedua borang, berurutan. Dua borang yang
     | menanyakan hal yang sama dengan rupa berbeda membuat yang satu terasa
     | salah setiap kali ia pindah dari yang lain — dan itu sudah tertulis
     | sebagai niat di kepala kedua berkasnya sejak awal.
     |
     | Yang diuji di sini bukan tampilannya melainkan bahwa keduanya menyebut
     | partial yang SATU: salinan yang menyimpang tidak pernah melempar galat,
     | ia cuma menua ke arah yang berbeda.
     */
    $pendaftaran = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/partials/catat-bayar.blade.php'
    ));
    $sewa = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/catat-bayar.blade.php'
    ));

    /*
     | Argumen KEDUA toContain() pada string adalah jarum kedua, BUKAN pesan
     | galat — jebakan yang sudah dua kali memerahkan uji di repo ini. Jadi
     | nama borangnya disebut lewat kunci larik dalam pesan assert biasa.
     */
    foreach (['pendaftaran' => $pendaftaran, 'sewa' => $sewa] as $isi) {
        expect($isi)->toContain('livewire.pages.admin.orcha.partials.unggah-bukti')
            ->toContain('livewire.pages.admin.orcha.partials.borang-gaya')
            ->toContain('class="ob-ket"')
            // Isian telanjangnya tidak boleh hidup lagi di salah satunya.
            ->not->toContain('<input type="file"');
    }
});

test('petak bukti yang gagal dimuat berganti jadi ikon, bukan gambar rusak', function () {
    /*
     | temporaryUrl() memulangkan alamat bertanda tangan yang dilayani rute
     | Livewire bersesi. Ia bisa gagal di luar dugaan — dan yang tergambar
     | kalau dibiarkan adalah glif "gambar rusak" bawaan peramban DI DALAM
     | borang uang, yang terbaca seolah BUKTINYA yang rusak, bukan
     | pratinjaunya. Ketahuan dari tangkapan pratinjau, bukan dari uji:
     | ketujuh angka melaporkan BERSIH untuk glif itu juga.
     |
     | onerror, BUKAN x-on:error. Gambar kecil sering gagal SEBELUM Alpine
     | menyala, dan penangkap yang dipasang belakangan tidak pernah mendengar
     | galat yang sudah lewat — bentuk Alpine-nya dicoba lebih dulu di sini
     | dan tetap menggambar glif rusak.
     */
    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('bukaFormulirBayar')
        ->set('buktiBayar', \Illuminate\Http\UploadedFile::fake()->image('mutasi.jpg'))
        ->html();

    expect($html)
        ->toContain('onerror="this.remove()"')
        // Ikonnya SELALU ada di markah, bukan disisipkan belakangan: yang
        // disisipkan JS tidak pernah terbit kalau JS-nya tidak jalan.
        ->toMatch('/<span class="ub-petak">\s*<i class="bi bi-paperclip">/')
        // Dan ia benar-benar tertumpuk, bukan berdampingan.
        ->toMatch('/\.ub-gambar\s*\{[^}]*position:\s*absolute/');
});

/*
|--------------------------------------------------------------------------
| Uang muka yang TERBANTU TITIPAN
|--------------------------------------------------------------------------
|
| Pertanyaan pemilik proyek 30 Des 2026: "bagaimana jika pembayaran dp atau
| pelunasan atau cicilan di bantu dengan biaya titipan? misal dp 500 ada
| titipan 300 maka cust tinggal melakukan pembayaran transfer atau doku 200".
|
| Titipan dibayarkan lewat kanal 'saldo', jadi ia menaikkan `sudah` tanpa
| pelanggan menekan apa pun. Aturan lama di kedua sisi — "ada uang masuk
| berarti uang mukanya sudah lewat" — karena itu melompat ke SELURUH SISA
| untuk orang yang sebenarnya tinggal menggenapi uang mukanya.
|
| Orcha sudah dibetulkan lebih dulu (TagihanPesanan::nominalUntukJenis +
| jenis_disarankan, commit a2453dc). Berkas ini menjaga sisi lemon: yang
| DIBACAKAN admin harus angka yang sama dengan yang akan ditagihkan di sana.
| Kalau keduanya berselisih, admin menyebut satu angka lewat telepon dan
| pelanggan membuka halaman bayar berangka lain.
|
| Angkanya: total Rp 8.000.000, uang muka 25% = Rp 2.000.000, titipan
| Rp 500.000 sudah dipakaikan admin → yang kurang Rp 1.500.000.
*/

test('uang muka yang terbantu titipan dibacakan KEKURANGANNYA, bukan seluruh sisa', function () {
    config()->set('uji.bantu.sudah', 500_000);

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        // Inilah angka yang dulu Rp 7.500.000.
        ->assertSee('Rp 1.500.000')
        // Dan sebabnya ikut disebut, supaya tidak terbaca sebagai uang muka
        // yang tiba-tiba mengecil sendiri.
        ->assertSee('sisa uang mukanya, dari Rp 2.000.000')
        // Bukan kalimat untuk keadaan "uang mukanya sudah lewat".
        ->assertDontSee('Rp 7.500.000 · sisa tagihannya')
        /*
         | Dan baris kecil di bawah angkanya menyebut PEMBANDING YANG BENAR.
         | "dari Rp 8.000.000" di sini keliru: Rp 1.500.000 bukan bagian dari
         | total tagihan, melainkan sisa dari uang mukanya. Admin yang
         | membacakannya menjelaskan asal-usul yang salah.
         */
        ->assertSee('uang mukanya Rp 2.000.000, sudah masuk Rp 500.000')
        ->assertDontSee('dari Rp 8.000.000');
});

test('pelunasan tidak ikut berubah — sisanya memang seluruh sisanya', function () {
    // Yang diperbaiki cuma uang mukanya. Penjaga ini ada supaya perbaikannya
    // tidak merembet ke angka yang sudah benar sejak awal.
    config()->set('uji.bantu.sudah', 500_000);

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSee('seluruh sisanya Rp 7.500.000');
});

test('pesan WhatsApp-nya menyebut uang muka DAN yang sudah masuk, bukan "sisa tagihannya"', function () {
    /*
     | Kalimat yang salah di sini terbaca pelanggan apa adanya: "yang
     | ditransfer Rp 1.500.000 — sisa tagihannya" membuatnya mengira sesudah
     | transfer itu pesanannya lunas, padahal masih kurang Rp 6.000.000.
     */
    config()->set('uji.bantu.sudah', 500_000);
    config()->set('uji.bantu.rekening', rekeningBantu());

    $komponen = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'dp');

    $pesan = $komponen->instance()->pesanTransfer();

    expect($pesan)->toContain('Uang mukanya Rp 2.000.000')
        ->and($pesan)->toContain('sudah masuk Rp 500.000')
        ->and($pesan)->toContain('yang ditransfer Rp 1.500.000')
        ->and($pesan)->not->toContain('sisa tagihannya');
});

test('uang muka yang sudah tertutup penuh tetap berarti sisanya', function () {
    /*
     | Alasan bentuk lamanya masih berlaku dan tidak boleh ikut tercabut:
     | menyebut "25%" kepada orang yang sudah membayar uang mukanya membuat
     | admin menjanjikan angka yang tidak akan muncul di halaman bayarnya.
     | Yang berubah hanya SYARATNYA — tertutup, bukan sekadar ada uang masuk.
     */
    config()->set('uji.bantu.sudah', 2_000_000);

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSee('Rp 6.000.000 · sisa tagihannya')
        ->assertDontSee('sisa uang mukanya')
        // Pembandingnya tetap totalnya — di keadaan ini angka itu memang
        // benar, dan mencabutnya berarti baris kecilnya kosong.
        ->assertSee('sisa dari Rp 8.000.000');
});

test('rumus uang muka hidup di SATU tempat, dipakai bersama layar sewa', function () {
    /*
     | Penjaga atas percabangan rumus. Sebelum ini angkanya dihitung ulang di
     | empat tempat — pil "Yang ditagih", nominal yang dibacakan, pesan
     | WhatsApp pendaftaran, dan dua layar sewa — dan tiga di antaranya masih
     | memakai bentuk lama saat yang satu diperbaiki. Rumus yang bercabang
     | tidak bersuara ketika menyimpang.
     |
     | Yang diperiksa PERILAKUNYA lewat satu pintu, bukan nama metodenya di
     | berkas lain: nama bisa benar sambil isinya salah.
     */
    $bantu = new OrchaPendaftaranBantuBayar;

    $tagihan = fn (int $sudah) => [
        'total' => 8_000_000, 'dp' => 2_000_000, 'sudah' => $sudah,
        'sisa' => 8_000_000 - $sudah, 'lunas' => $sudah >= 8_000_000,
    ];

    expect($bantu->nominalUangMuka($tagihan(0)))->toBe(2_000_000)
        ->and($bantu->nominalUangMuka($tagihan(500_000)))->toBe(1_500_000)
        // Tertutup pas → yang tersisa pelunasannya, bukan nol.
        ->and($bantu->nominalUangMuka($tagihan(2_000_000)))->toBe(6_000_000)
        ->and($bantu->nominalUangMuka($tagihan(5_000_000)))->toBe(3_000_000)
        // Lunas → diam soal angka, bukan menyebut Rp 0.
        ->and($bantu->nominalUangMuka($tagihan(8_000_000)))->toBeNull()
        // Tagihan yang belum terkirim dari Orcha juga diam.
        ->and($bantu->nominalUangMuka([]))->toBeNull()
        ->and($bantu->uangMukaTertutup($tagihan(500_000)))->toBeFalse()
        ->and($bantu->uangMukaTertutup($tagihan(2_000_000)))->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Pita "Pakai titipan" DI HALAMAN INI
|--------------------------------------------------------------------------
|
| Diminta pemilik proyek 30 Des 2026, menutup butir yang baru saja dicatat
| sendiri di docs/RENCANA.md: "ya pasang pita pakai titipan di bantu bayar".
|
| Tombolnya sudah ada sejak 29 Des — tetapi HANYA di halaman rincian. Jadi
| halaman inilah satu-satunya tempat tagihan dibuat, dan satu-satunya yang
| tidak pernah menyebut bahwa pemesannya punya uang menganggur di sana.
| Admin yang lupa membuka rinciannya lebih dulu menerbitkan tagihan sebesar
| uang muka PENUH — dan pemesan membayar uang yang sudah ia serahkan.
|
| Angkanya: total Rp 8.000.000, uang muka 25% = Rp 2.000.000, titipan
| Rp 500.000 yang seluruhnya muat.
*/

test('pita titipan terbit dengan kedua angkanya dan tombolnya', function () {
    /*
     | DUA angka, dan bedanya bukan tata kata: `nominal` yang ia punya,
     | `bisa_dipakai` yang muat di pesanan ini. Titipan Rp 5 juta pada
     | pesanan yang sisanya Rp 800 ribu cuma bisa dipakai Rp 800 ribu, dan
     | pita yang menyebut angka pertama saja membuat admin menjanjikan
     | potongan yang akan ditolak server.
     */
    config()->set('uji.bantu.titipan', 5_000_000);
    config()->set('uji.bantu.titipan_muat', 800_000);

    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSee('Pemesan ini punya titipan')
        ->assertSee('Rp 5.000.000')
        ->assertSee('Rp 800.000')
        ->assertSee('muat di pesanan ini')
        ->html();

    // Tombolnya memanggil aksinya lewat dialog bersama, bukan wire:click
    // telanjang: ini keputusan uang, dan dialognya menyebut angkanya.
    expect($html)->toContain('data-action="pakaiTitipan"')
        ->and($html)->toContain('data-confirm="Ya, pakai titipan"')
        // Angka yang DIPAKAI, bukan yang dimiliki, yang disebut dialognya.
        ->and($html)->toContain('Rp 800.000 dari titipan');
});

test('tanpa titipan, pitanya tidak ada sama sekali', function () {
    // Bukan pita kosong, bukan "Rp 0": halaman ini sudah penuh, dan baris
    // yang tidak menjawab apa pun cuma mendorong isinya ke bawah layar.
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertDontSee('Pemesan ini punya titipan')
        ->assertDontSee('punya titipan');
});

test('titipan yang ADA tetapi tidak muat tetap DISEBUT, bukan dihilangkan', function () {
    /*
     | Pita yang lenyap tanpa sebab membuat admin mengira titipannya sudah
     | terpakai — lalu ia menjanjikan potongan yang tidak ada. Keadaan ini
     | nyata: pesanan yang sudah lunas atau dibatalkan memulangkan
     | bisa_dipakai = 0 walaupun titipannya utuh.
     */
    config()->set('uji.bantu.titipan', 1_200_000);
    config()->set('uji.bantu.titipan_muat', 0);

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSee('Pemesan punya titipan')
        ->assertSee('Rp 1.200.000')
        ->assertSee('tidak ada yang bisa dipakai di pesanan ini')
        // Dan TIDAK ada tombolnya: tawaran yang pasti ditolak server adalah
        // tombol yang hanya bisa gagal.
        ->assertDontSeeHtml('data-action="pakaiTitipan"');
});

test('titipan receh di bawah Rp 1.000 tidak ditawarkan', function () {
    // Ambang yang sama dengan yang ditolak Orcha. Dua ambang berbeda berarti
    // tombol yang terbit di sini lalu ditolak di sana.
    config()->set('uji.bantu.titipan', 900);

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertDontSeeHtml('data-action="pakaiTitipan"')
        // Tetap disebut, lewat kalimat keadaan "tidak ada yang muat".
        ->assertSee('Pemesan punya titipan');
});

test('menekan tombolnya benar-benar menyuruh Orcha memakai titipannya', function () {
    config()->set('uji.bantu.titipan', 500_000);

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('pakaiTitipan')
        ->assertDispatched('order-updated');

    $permintaan = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/pakai-saldo'));

    expect($permintaan)->not->toBeNull()
        ->and($permintaan->url())->toContain('/pendaftaran/7/pakai-saldo')
        /*
         | Badannya KOSONG, dan itu bentuk yang disengaja: Orcha membacanya
         | sebagai "sebanyak yang muat". Mengirim nominal dari lemon berarti
         | dua tempat menghitung angka yang sama, dan yang di sini memakai
         | data yang sudah berumur sepanjang halaman terbuka.
         */
        ->and($permintaan->data())->toBe([]);
});

test('aksinya diperiksa ulang di server — dialog BUKAN pengamannya', function () {
    /*
     | Muatan Livewire bisa dikirim tanpa pernah melewati pita apa pun.
     | Pendaftaran tanpa titipan yang tetap menerima panggilan ini harus
     | ditolak di komponennya, bukan cuma tidak digambar tombolnya.
     */
    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('pakaiTitipan')
        ->assertDispatched('toast-error')
        ->assertNotDispatched('order-updated');

    expect(collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->filter(fn ($p) => str_contains($p->url(), '/pakai-saldo'))
        ->count())->toBe(0);
});

test('penolakan Orcha atas titipan sampai ke admin sebagai kalimat', function () {
    config()->set('uji.bantu.titipan', 500_000);
    config()->set('uji.bantu.tolak_saldo', 'Titipan ini sudah dipakai pesanan lain.');

    Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->call('pakaiTitipan')
        ->assertDispatched('toast-error')
        ->assertNotDispatched('order-updated');
});

test('sesudah titipan dipakai, jenis yang ditagih dihitung ULANG', function () {
    /*
     | siapkanJalur() hanya jalan sekali seumur halaman — benar untuk jalur
     | bayarnya, salah untuk jenisnya. Tanpa penanda sarankanJenisLagi,
     | pilihan admin tertinggal di saran yang dibuat SEBELUM titipannya
     | masuk. Yang paling merugikan: titipan menutup seluruh uang muka,
     | saran Orcha berpindah ke pelunasan, dan pil yang masih menunjuk
     | "uang muka" menagih angka untuk keadaan yang sudah lewat.
     */
    config()->set('uji.bantu.titipan', 500_000);
    config()->set('uji.bantu.jenis', 'dp');

    $komponen = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSet('bantuJenis', 'dp');

    // Orcha menjawab berbeda sesudah titipannya masuk: uang mukanya tertutup.
    config()->set('uji.bantu.jenis', 'pelunasan');

    $komponen->call('pakaiTitipan')->assertSet('bantuJenis', 'pelunasan');
});

test('jenis yang DIPILIH admin sendiri tidak ditimpa saran', function () {
    // 'sebagian' dan 'angsuran' keputusannya, bukan saran. Menimpanya
    // membuat angka yang baru saja ia ketik hilang tanpa ia menekan apa pun.
    config()->set('uji.bantu.titipan', 500_000);

    $komponen = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '250.000');

    config()->set('uji.bantu.jenis', 'pelunasan');

    $komponen->call('pakaiTitipan')
        ->assertSet('bantuJenis', 'sebagian')
        ->assertSet('bantuNominal', '250.000');
});

test('kalau seluruh titipannya muat, angkanya disebut SEKALI', function () {
    /*
     | Terpotret di pratinjau 1280px: "punya titipan Rp 1.750.000 yang belum
     | dipakai — Rp 1.750.000 muat di pesanan ini". Satu angka uang yang sama
     | dua kali dalam satu kalimat membuat pembacanya berhenti mencari
     | bedanya — dan di kalimat ini memang tidak ada bedanya.
     |
     | Dihitung lewat jumlah kemunculannya, bukan assertSee: assertSee hijau
     | untuk satu kali MAUPUN dua kali.
     |
     | Dan dihitung DI DALAM kalimatnya, bukan di seluruh halaman: angka yang
     | sama juga ada di teks dialog konfirmasi dan di wire:snapshot — lima
     | kali, terukur — jadi substr_count atas seluruh HTML tidak pernah bisa
     | menjawab pertanyaan ini.
     */
    config()->set('uji.bantu.titipan', 1_750_000);

    $html = Livewire::actingAs(adminBantu())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7])
        ->assertSee('seluruhnya muat di pesanan ini')
        ->html();

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();

    $kalimat = (new DOMXPath($dom))->query(
        '//*[contains(@class, "pb-titipan")]//*[contains(@class, "pb-pita-utama")]'
    );

    expect($kalimat->length)->toBe(1)
        ->and(substr_count($kalimat->item(0)->textContent, 'Rp 1.750.000'))->toBe(1);
});
