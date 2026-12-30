<?php

/*
| Layar pembatalan: yang dibatalkan SEBAGIAN, riwayat keputusannya, titipan
| saldo, dan langkah status yang tidak mungkin.
|
| Semuanya lahir dari satu pemeriksaan. Yang paling mahal: borang publik sudah
| lama menanyakan berapa ORANG yang dibatalkan, tetapi angka itu tidak pernah
| muncul di layar yang memutuskan berapa uang kembali — yang terpampang justru
| "Jumlah peserta" milik pesanannya, dan itu terbaca sebagai jumlah yang batal.
*/

use App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function psAdmin(): User
{
    $role = Role::create(['name' => 'uji-batal-sebagian-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

/** Pengajuan 2 dari 5 peserta, pesanan Rp 5.000.000 yang lunas. */
function psSebagian(array $ubah = []): array
{
    return ['data' => array_merge([
        'id' => 6, 'kode_pendaftaran' => 'OT-1608-FXYK',
        'jenis' => 'open_trip', 'jenis_label' => 'Open Trip',
        'nama_pemohon' => 'Suparjiman', 'whatsapp' => '081234567890',
        'email' => null, 'alasan' => 'kondisi_kesehatan', 'alasan_label' => 'Kondisi kesehatan',
        'penjelasan' => 'Dua orang berhalangan.', 'jumlah_dibatalkan' => 2,
        'rekening' => ['bank' => 'BCA', 'nomor' => '1234567890', 'atas_nama' => 'Suparjiman'],
        'status' => 'diajukan', 'status_label' => 'Diajukan', 'catatan_admin' => null,
        'perkiraan' => [
            'jenis' => 'open_trip', 'batas' => 'lebih dari 30 hari sebelum keberangkatan',
            'persen' => 0, 'lewat' => false, 'total' => 5000000, 'dibayar' => 5000000,
            'potongan' => 0, 'kembali' => 2000000,
            'total_teks' => 'Rp 5.000.000', 'dibayar_teks' => 'Rp 5.000.000',
            'potongan_teks' => 'Rp 0', 'kembali_teks' => 'Rp 2.000.000',
            'ditetapkan' => false, 'usulan' => 0, 'usulan_teks' => 'Rp 0',
            'peserta' => 5, 'dibatalkan' => 2, 'sebagian' => true,
            'bagian' => 2000000, 'bagian_teks' => 'Rp 2.000.000',
            'sisa_tagihan' => 3000000, 'sisa_tagihan_teks' => 'Rp 3.000.000',
            'dapat_dikembalikan' => 2000000,
        ],
        'potongan_ditetapkan' => null,
        'pengembalian' => [
            'nominal' => null, 'nominal_teks' => null, 'pada' => null,
            'bukti' => null, 'dicatat_oleh' => null, 'tercatat' => false,
        ],
        'pesanan' => [
            'jenis' => 'open_trip', 'nama' => 'Suparjiman', 'whatsapp' => '081234567890',
            'email' => null, 'status' => 'lunas', 'status_label' => 'Lunas',
            'keterangan' => 'Open Trip Banyuwangi', 'mulai' => '2027-02-10T00:00:00+07:00',
            'jumlah_peserta' => 5, 'durasi_label' => null,
        ],
        'pembayaran' => [], 'dibuat_pada' => '2026-12-01T10:00:00+07:00',
    ], $ubah)];
}

function psFake(array $data): void
{
    Http::fake([
        '*/rujukan*' => Http::response(['data' => ['status_pembatalan' => [
            'diajukan' => 'Diajukan', 'diproses' => 'Sedang Diproses', 'disetujui' => 'Disetujui',
            'dana_dikirim' => 'Dana Dikirim', 'ditolak' => 'Ditolak',
        ]]]),
        '*jejak-audit*' => Http::response(['data' => [[
            'id' => 1, 'admin' => 'Asthana', 'aksi' => 'ubah status pembatalan',
            'ringkasan' => 'ubah status pembatalan (diajukan → disetujui)',
            'kode' => 'OT-1608-FXYK', 'sebelum' => 'diajukan', 'sesudah' => 'disetujui',
            'ip' => '127.0.0.1', 'waktu' => '2026-12-20T09:30:00+07:00',
            'waktu_teks' => '20 Desember 2026, 09:30',
        ]]]),
        '*' => Http::response($data),
    ]);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->flush();
});

test('layar menyebut berapa ORANG yang dibatalkan, bukan cuma jumlah peserta', function () {
    psFake(psSebagian());

    Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->assertSee('Yang dibatalkan 2 dari 5 peserta')
        ->assertSee('2 dari 5 orang dibatalkan');
});

test('pembatalan sebagian menerangkan sisa tagihan dan menyuruh menyesuaikan pesertanya', function () {
    /*
     | Pesanannya sengaja TIDAK ditandai batal — tiga orang tetap berangkat.
     | Tanpa kalimat ini admin menyangka layarnya lupa menyelaraskan sesuatu,
     | lalu membatalkan pesanan orang yang tetap jalan.
     */
    psFake(psSebagian());

    Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        /*
         | Jarumnya PENDEK dan tidak melintasi lipatan baris Blade: kalimat
         | panjang di markah terpotong oleh baris baru beserta indentasinya,
         | jadi jarum sepanjang kalimat tidak pernah ketemu walau teksnya ada.
         */
        ->assertSee('sisanya tetap jadi tagihan')
        ->assertSee('tidak ditandai batal')
        ->assertSee('sesuaikan jumlah')
        ->assertSee('pesertanya jadi 3 di layar pesanan');
});

test('peringatan "belum tercatat batal" TIDAK menyala pada pembatalan sebagian', function () {
    /*
     | Pagar yang paling penting di berkas ini. Peringatan itu menyuruh admin
     | "menyimpan ulang statusnya untuk menyelaraskan" — pada pembatalan
     | sebagian, menurutinya berarti membatalkan pesanan orang yang berangkat.
     */
    psFake(psSebagian([
        'status' => 'disetujui', 'status_label' => 'Disetujui',
    ]));

    Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->assertDontSee('pesanannya belum tercatat batal');
});

test('pembatalan penuh tetap mendapat peringatan itu', function () {
    // Pagar sebaliknya: yang membatalkan seluruh rombongan tetap harus
    // diselaraskan, dan peringatannya tidak boleh ikut padam.
    $data = psSebagian(['status' => 'disetujui', 'status_label' => 'Disetujui']);
    $data['data']['perkiraan']['sebagian'] = false;

    psFake($data);

    Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->assertSee('pesanannya belum tercatat batal');
});

test('dasar perhitungan menyebut bagiannya, bukan seluruh pesanan', function () {
    psFake(psSebagian());

    Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->assertSee('potongan 0% dari')
        ->assertSee('yaitu bagian 2 dari')
        ->assertSee('5 peserta atas total biaya Rp 5.000.000');
});

test('riwayat keputusan memakai partial yang sama dengan layar pendaftaran', function () {
    /*
     | Satu partial, bukan dua salinan: kartu ini sudah DUA KALI menggambar hal
     | yang salah karena aturannya cuma ada di layar sebelah.
     */
    psFake(psSebagian());

    $komponen = Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->assertSee('Riwayat Keputusan')
        ->assertDontSee('ubah status pembatalan');     // masih tertutup

    $komponen->call('togelRiwayat')
        ->assertSee('ubah status pembatalan')
        ->assertSee('Asthana')
        ->assertSee('20 Desember 2026');
});

test('tombol titipan saldo muncul hanya bila ada yang bisa dititipkan', function () {
    psFake(psSebagian());

    Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->assertSee('Titipkan saldonya')
        ->assertSee('titipkanSaldo');
});

test('tombol titipan saldo HILANG begitu transfernya tercatat', function () {
    // Menawarkan menitipkan uang yang sudah berangkat adalah tawaran untuk
    // mencatatnya dua kali.
    psFake(psSebagian([
        'pengembalian' => [
            'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000', 'pada' => '2026-12-20',
            'bukti' => '/storage/pengembalian/x.webp', 'dicatat_oleh' => 'Asthana', 'tercatat' => true,
        ],
    ]));

    Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->assertDontSee('Titipkan saldonya');
});

test('titipan saldo lewat jalur pengembalian, supaya pembatalannya ikut ditandai', function () {
    /*
     | DIBALIK 28 Desember 2026. Uji ini semula menuntut tombolnya menembak
     | `/saldo` — endpoint pencatatan titipan MANUAL — dan itu memang yang
     | dikerjakannya. Titipannya lahir, tetapi baris pembatalannya tidak
     | ditandai sama sekali: nominal_dikembalikan tetap null, tanggalnya
     | null, dan tidak ada tautan di antara keduanya.
     |
     | Dua akibatnya, keduanya diam. Pembatalan yang sudah beres terbaca
     | SELAMANYA sebagai "belum dikembalikan" dan terus muncul di daftar yang
     | perlu ditindak; dan admin yang membukanya lagi melihat tombolnya masih
     | ada lalu menekannya lagi — DUA titipan bernilai penuh untuk satu
     | pembatalan, uang yang tidak pernah ada tercatat sebagai janji.
     |
     | Sekarang lewat jalur pengembalian yang sama dengan transfer, dengan
     | cara='saldo'. Orcha yang menautkan keduanya dan menolak yang kedua.
     */
    psFake(psSebagian());

    Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->call('titipkanSaldo')
        ->assertDispatched('order-updated');

    Http::assertSent(function ($permintaan) {
        if (! str_contains($permintaan->url(), '/pembatalan/6/pengembalian')) {
            return false;
        }

        $data = $permintaan->data();

        expect((int) $data['nominal_dikembalikan'])->toBe(2000000)
            ->and($data['cara'])->toBe('saldo')
            // Tanggalnya hari ini: hari inilah uangnya berpindah jadi titipan.
            // Tidak ada tanggal transfer untuk disalin — tidak ada transfer.
            ->and($data['dikembalikan_pada'])->toBe(now()->toDateString());

        return true;
    });

    // Dan TIDAK lewat pencatatan manual, yang tidak menautkan apa pun.
    Http::assertNotSent(fn ($permintaan) => str_ends_with($permintaan->url(), '/saldo'));
});

test('titipan saldo DITOLAK selama potongannya belum tersimpan', function () {
    /*
     | Menitipkan angka yang belum tersimpan berarti titipannya dan
     | pengajuannya menyebut dua jumlah berbeda — dan yang dibaca pelanggan
     | saat menagih adalah yang lebih besar.
     */
    psFake(psSebagian());

    Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->set('potongan', '750.000')
        ->call('titipkanSaldo')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($permintaan) => str_contains($permintaan->url(), '/saldo'));
});

test('pil "Dana Dikirim" terkunci selama transfernya belum dicatat', function () {
    /*
     | Pagarnya ada di Orcha dan memang harus di sana. Yang kurang cuma
     | kabarnya: admin menekan pilnya, menyimpan, lalu membaca penolakan — dan
     | sampai saat itu layar tidak pernah menyebut aturannya ada.
     */
    psFake(psSebagian());

    $html = Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])->html();

    // Sepotong yang cukup panjang untuk memuat <input>-nya: label pil membawa
    // title penjelasan, dan 400 huruf berhenti sebelum kendalinya.
    $pil = substr($html, strpos($html, 'pb-pil pb-pil-dana_dikirim'), 900);

    expect($pil)->toContain('is-terkunci')
        ->and($pil)->toContain('disabled');
});

test('pil yang sedang berlaku TIDAK pernah terkunci', function () {
    // Menguncinya membuat keadaan sekarang tidak bisa disimpan ulang, dan
    // membetulkan catatan admin pada pengajuan yang sudah selesai sering.
    psFake(psSebagian([
        'status' => 'dana_dikirim', 'status_label' => 'Dana Dikirim',
        'pengembalian' => [
            'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000', 'pada' => '2026-12-20',
            'bukti' => '/storage/pengembalian/x.webp', 'dicatat_oleh' => 'Asthana', 'tercatat' => true,
        ],
    ]));

    $html = Livewire::actingAs(psAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])->html();

    $pilBerlaku = substr($html, strpos($html, 'pb-pil pb-pil-dana_dikirim'), 900);
    $pilMundur = substr($html, strpos($html, 'pb-pil pb-pil-ditolak'), 900);

    expect($pilBerlaku)->not->toContain('is-terkunci');

    // Dan langkah MUNDUR-nya dikunci: uangnya sudah di rekening pelanggan.
    expect($pilMundur)->toContain('is-terkunci');
});

/*
|--------------------------------------------------------------------------
| Layar DAFTAR: saringan jenis & tanggal, dan angka uang di baliknya
|--------------------------------------------------------------------------
*/

function psDaftarFake(): void
{
    Http::fake([
        '*/rujukan*' => Http::response(['data' => ['status_pembatalan' => [
            'diajukan' => 'Diajukan', 'disetujui' => 'Disetujui',
        ]]]),
        '*pembatalan/ringkasan*' => Http::response(['data' => [
            'menunggu_diputuskan' => 4,
            'menunggu_dikirim_jumlah' => 2,
            'menunggu_dikirim_nominal' => 8_250_000,
            'dikirim_bulan_ini_jumlah' => 3,
            'dikirim_bulan_ini_nominal' => 1_750_000,
        ]]),
        '*' => Http::response(['data' => [], 'meta' => ['total' => 0, 'per_halaman' => 10]]),
    ]);
}

test('daftar menampilkan uang yang sudah dijanjikan tetapi belum berangkat', function () {
    /*
     | Bilah tab menghitung berapa PENGAJUAN yang menunggu; kartu ini
     | menghitung UANGNYA. Sepuluh pengajuan nol rupiah cuma pekerjaan
     | administrasi; satu pengajuan Rp 8.000.000 yang tertahan dua pekan adalah
     | pelanggan yang sedang menunggu uangnya.
     */
    psDaftarFake();

    Livewire::actingAs(psAdmin())
        ->test(\App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanList::class)
        ->assertSee('Sudah dijanjikan, belum dikirim')
        ->assertSee('Rp 8.250.000')
        ->assertSee('Rp 1.750.000')
        ->assertSee('4 pengajuan');
});

test('saringan jenis ikut terkirim ke Orcha', function () {
    psDaftarFake();

    Livewire::actingAs(psAdmin())
        ->test(\App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanList::class)
        ->set('filterJenis', 'sewa_kendaraan');

    Http::assertSent(function ($permintaan) {
        return str_contains($permintaan->url(), 'jenis=sewa_kendaraan');
    });
});

test('rentang tanggal ikut terkirim, dan mengubahnya kembali ke halaman satu', function () {
    psDaftarFake();

    Livewire::actingAs(psAdmin())
        ->test(\App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanList::class)
        ->set('halaman', 3)
        ->set('dari', '2026-12-01')
        // Tanpa reset halaman, menyaring dari halaman 3 memperlihatkan daftar
        // kosong dan admin menyimpulkan saringannya tidak menemukan apa pun.
        ->assertSet('halaman', 1);

    Http::assertSent(fn ($permintaan) => str_contains($permintaan->url(), 'dari=2026-12-01'));
});

test('tombol bersihkan ikut mengosongkan saringan milik layar ini', function () {
    /*
     | bersihkanSaringan() datang dari TRAIT, bukan kelas induk — memanggil
     | parent:: di sini tidak akan pernah menemukannya, dan saringan jenis
     | tertinggal menyala sesudah "Tampilkan semua lagi" ditekan.
     */
    psDaftarFake();

    Livewire::actingAs(psAdmin())
        ->test(\App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanList::class)
        ->set('filterJenis', 'study_tour')
        ->set('dari', '2026-12-01')
        ->set('cari', 'Suparjiman')
        ->assertSee('Tampilkan semua lagi')
        ->call('bersihkanSaringan')
        ->assertSet('filterJenis', '')
        ->assertSet('dari', '')
        ->assertSet('cari', '')
        ->assertSet('halaman', 1);
});

test('pilihan jenisnya memuat setiap jenis yang dikenal Orcha', function () {
    psDaftarFake();

    $pilihan = Livewire::actingAs(psAdmin())
        ->test(\App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanList::class)
        ->instance()->pilihanJenis();

    // Kuncinya harus SAMA PERSIS dengan yang dikenali Orcha; kunci yang
    // meleset menyaring nol baris tanpa satu pun galat.
    expect(array_keys($pilihan))
        ->toBe(['sewa_kendaraan', 'open_trip', 'private_trip', 'study_tour', 'event_kantor']);
});

test('Orcha yang tidak terjangkau menghilangkan kartunya, bukan menggagalkan daftarnya', function () {
    // Yang hilang cuma tiga kartu angka; pesan merah di kepala halaman membuat
    // admin menyangka daftarnya sendiri bermasalah.
    Http::fake([
        '*/rujukan*' => Http::response(['data' => ['status_pembatalan' => ['diajukan' => 'Diajukan']]]),
        '*pembatalan/ringkasan*' => Http::response(['pesan' => 'mati'], 500),
        '*' => Http::response(['data' => [], 'meta' => ['total' => 0, 'per_halaman' => 10]]),
    ]);

    Livewire::actingAs(psAdmin())
        ->test(\App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanList::class)
        ->assertOk()
        ->assertDontSee('Sudah dijanjikan, belum dikirim');
});
