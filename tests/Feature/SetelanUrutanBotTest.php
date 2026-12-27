<?php

use App\Livewire\Pages\Admin\BotTurnitin\SetelanUrutanBotPage;
use App\Models\Customer;
use App\Models\EmployeeDetail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderUpload;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\BotTurnitin;
use App\Support\SetelanUrutanBot as Setelan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Urutan pengecekan bot: langkah mana yang dipakai, dan yang mana lebih dulu.
 *
 * Yang dijaga di sini bukan tampilannya, melainkan janji-janji yang kalau
 * dilanggar TIDAK menimbulkan galat apa pun — hanya pesanan yang dikerjakan
 * lewat penyedia yang salah, atau antrean yang diam tanpa sebab:
 *
 *   1. Bawaannya sama dengan perilaku sebelum fitur ini ada (V1 → V2 →
 *      cekplagiat). Setelan baru yang diam-diam memindahkan ke mana uang pergi
 *      adalah perubahan yang tidak pernah diminta siapa pun.
 *   2. Setelan yang disimpan benar-benar sampai ke bot, lewat /tugas — satu
 *      halaman setelan yang tidak pernah dibaca bot adalah setelan palsu.
 *   3. Semua langkah mati TIDAK PERNAH membuat unggahan pelanggan diambil lalu
 *      digagalkan. Antreannya harus tetap utuh.
 *   4. Urutan dari peramban disaring di server: kode asing tidak pernah
 *      tersimpan, dan tidak ada langkah yang hilang diam-diam.
 */
beforeEach(function () {
    BotTurnitin::lupakanSkema();
    Storage::fake('local');
    Setting::query()->where('key', Setelan::KUNCI)->delete();
});

/** Admin yang berhak mengatur urutan. */
function adminUrutan(array $izin = ['view_pemesanantoko', 'edit_pemesanantoko']): User
{
    $role = Role::create(['name' => 'uji-urutan-'.uniqid(), 'description' => 'Peran uji urutan']);

    foreach ($izin as $nama) {
        $role->permissions()->attach(Permission::firstOrCreate(
            ['name' => $nama],
            ['display_name' => $nama, 'group' => 'pemesanan', 'description' => 'uji']
        )->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    // EnsureProfileComplete melempar karyawan berprofil kosong ke halaman
    // profil — 302, bukan 403. Tanpa ini uji hak akses merah karena alasan
    // yang salah.
    EmployeeDetail::create([
        'user_id' => $user->id,
        'jabatan' => 'Admin Uji',
        'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01',
        'phone' => '081234567890',
        'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

/** Satu unggahan plagiasi yang menunggu di antrean bot. */
function unggahanUrutan(): OrderUpload
{
    $order = Order::create([
        'id' => Str::uuid(),
        'order_number' => 'INV-URUT-'.Str::upper(Str::random(6)),
        'customer_id' => Customer::create([
            'nama' => 'Budi Santoso',
            'no_hp' => '0812'.random_int(10000000, 99999999),
            'email' => 'urut'.uniqid().'@contoh.test',
        ])->id,
        'subtotal' => 15000,
        'total' => 15000,
        'unique_code' => 0,
        'status' => 'paid',
        'payment_method' => 'qris_dinamis',
        'expired_at' => now()->addDay(),
    ]);

    OrderItem::create([
        'id' => Str::uuid(),
        'order_id' => $order->id,
        'product_id' => Product::create(['nama_akun' => 'Cek Plagiasi Turnitin', 'butuh_file' => true])->id,
        'product_name' => 'Cek Plagiasi Turnitin',
        'duration_type' => 'bulan',
        'duration_value' => 1,
        'price' => 15000,
        'quantity' => 1,
        'subtotal' => 15000,
    ]);

    $path = 'order-uploads/'.$order->id.'/masuk/skripsi.docx';
    Storage::disk('local')->put($path, 'isi dokumen customer');

    return OrderUpload::create([
        'order_id' => $order->id,
        'jenis' => 'plagiasi',
        'path' => $path,
        'nama_asli' => 'Skripsi Budi Santoso.docx',
        'status' => 'menunggu',
    ]);
}

function tokenUrutan(): array
{
    return ['Authorization' => 'Bearer '.BotTurnitin::buatToken(), 'Accept' => 'application/json'];
}

/* ---------------------------------------------------------------- */

it('bawaannya sama dengan perilaku sebelum urutannya bisa diatur', function () {
    // V1 dulu, lalu V2, lalu cekplagiat.id — persis yang dulu ditulis keras di
    // bot.mjs. Tanpa satu pun baris di tabel settings.
    expect(Setelan::urutan())->toBe(['submitin_v1', 'submitin_v2', 'cekplagiat']);
    expect(Setelan::ringkas())->toBe('Turnitin V1 → Turnitin V2 → cekplagiat.id');
});

it('langkah yang dimatikan hilang dari rantai tapi urutannya tetap tersimpan', function () {
    Setelan::simpan(
        ['cekplagiat', 'submitin_v2', 'submitin_v1'],
        ['submitin_v1' => true, 'submitin_v2' => false, 'cekplagiat' => true],
    );

    expect(Setelan::urutan())->toBe(['cekplagiat', 'submitin_v1']);

    // Urutannya utuh: menyalakan V2 lagi mengembalikannya ke posisi tengah,
    // bukan ke belakang. Kalau yang mati ikut dibuang dari urutan, admin harus
    // menata ulang tiap kali ia mematikan sesuatu sementara.
    expect(Setelan::semua()['urutan'])->toBe(['cekplagiat', 'submitin_v2', 'submitin_v1']);
});

it('kode asing dibuang dan langkah yang hilang ditambahkan kembali', function () {
    // Muatan Livewire bisa dikirim tanpa pernah melewati halamannya. Kode yang
    // tidak dikenal tidak boleh tersimpan, dan langkah yang DIHILANGKAN dari
    // muatan tidak boleh lenyap — langkah yang hilang diam-diam berarti pesanan
    // berhenti di penyedia yang lebih mahal tanpa satu pun tanda.
    Setelan::simpan(
        ['submitin_v2', 'langkah_karangan', 'submitin_v2'],
        ['submitin_v2' => true],
    );

    $setelan = Setelan::semua();

    expect($setelan['urutan'])->toBe(['submitin_v2', 'submitin_v1', 'cekplagiat']);
    expect(array_keys($setelan['aktif']))->toBe(['submitin_v1', 'submitin_v2', 'cekplagiat']);

    // Yang tidak disebut dianggap AKTIF, bukan mati.
    expect($setelan['aktif']['submitin_v1'])->toBeTrue();
});

it('setelan yang rusak di database jatuh ke bawaan, bukan ke rantai kosong', function () {
    Setting::set(Setelan::KUNCI, 'bukan json');

    expect(Setelan::urutan())->toBe(['submitin_v1', 'submitin_v2', 'cekplagiat']);
});

it('bot menerima urutan yang disetel admin lewat /tugas', function () {
    // Inti fiturnya: yang disetel di dasbor benar-benar sampai ke bot VPS,
    // tanpa menyentuh berkas .env di server itu.
    Setelan::simpan(
        ['cekplagiat', 'submitin_v1', 'submitin_v2'],
        ['submitin_v1' => true, 'submitin_v2' => false, 'cekplagiat' => true],
    );

    $upload = unggahanUrutan();

    $r = $this->withHeaders(tokenUrutan())->getJson('/api/bot-turnitin/tugas');

    $r->assertOk()
        ->assertJsonPath('urutan', ['cekplagiat', 'submitin_v1'])
        ->assertJsonPath('tugas.id', $upload->id)
        ->assertJsonPath('tugas.urutan', ['cekplagiat', 'submitin_v1']);
});

it('semua langkah mati membuat bot dijeda TANPA menyentuh antrean', function () {
    // Cacat yang dicegah: ambilTugas() menandai unggahan "dipegang bot", lalu
    // bot melepasnya sebagai gagal karena tidak punya langkah — pesanan
    // pelanggan sungguhan jadi korban setelan yang kosong.
    Setelan::simpan(
        ['submitin_v1', 'submitin_v2', 'cekplagiat'],
        ['submitin_v1' => false, 'submitin_v2' => false, 'cekplagiat' => false],
    );

    $upload = unggahanUrutan();

    $r = $this->withHeaders(tokenUrutan())->getJson('/api/bot-turnitin/tugas');

    $r->assertOk()
        ->assertJsonPath('dijeda', true)
        ->assertJsonPath('urutan', [])
        ->assertJsonPath('tugas', null);

    expect($upload->fresh()->bot_status)->toBeNull();
    expect($upload->fresh()->status)->toBe('menunggu');
});

it('halaman setelan menukar urutan dan menyimpannya', function () {
    $this->actingAs(adminUrutan());

    Livewire::test(SetelanUrutanBotPage::class)
        ->call('turun', 'submitin_v1')
        ->assertSet('urutan', ['submitin_v2', 'submitin_v1', 'cekplagiat'])
        ->call('naik', 'cekplagiat')
        ->assertSet('urutan', ['submitin_v2', 'cekplagiat', 'submitin_v1'])
        ->call('simpan');

    expect(Setelan::urutan())->toBe(['submitin_v2', 'cekplagiat', 'submitin_v1']);
});

it('tombol geser tidak bisa mendorong langkah keluar dari daftar', function () {
    $this->actingAs(adminUrutan());

    Livewire::test(SetelanUrutanBotPage::class)
        ->call('naik', 'submitin_v1')          // sudah paling atas
        ->assertSet('urutan', ['submitin_v1', 'submitin_v2', 'cekplagiat'])
        ->call('turun', 'cekplagiat')          // sudah paling bawah
        ->assertSet('urutan', ['submitin_v1', 'submitin_v2', 'cekplagiat'])
        ->call('naik', 'langkah_karangan')     // tidak pernah ada
        ->assertSet('urutan', ['submitin_v1', 'submitin_v2', 'cekplagiat']);
});

it('menolak menyimpan rantai kosong dan menyebut tombol Jeda', function () {
    $this->actingAs(adminUrutan());

    Livewire::test(SetelanUrutanBotPage::class)
        ->call('pilih', 'submitin_v1', false)
        ->call('pilih', 'submitin_v2', false)
        ->call('pilih', 'cekplagiat', false)
        ->call('simpan')
        ->assertDispatched('swal-error');

    // Tidak tersimpan: panel dasbor akan tetap berlampu "Aktif" sementara bot
    // tidak punya satu pun cara mengerjakan pesanan.
    expect(Setting::get(Setelan::KUNCI))->toBeNull();
    expect(Setelan::urutan())->toBe(['submitin_v1', 'submitin_v2', 'cekplagiat']);
});

it('karyawan tanpa izin ubah tidak bisa membuka halaman urutan', function () {
    $this->actingAs(adminUrutan(['view_pemesanantoko']));

    $this->get(route('admin.bot-turnitin.urutan'))->assertForbidden();
});

/* ---------------------------------------------------------------- */
/* Alarm "semua langkah mati" */
/* ---------------------------------------------------------------- */

it('detak bot memasang dan MELEPAS alarm semua langkah mati', function () {
    // Melepasnya yang paling mudah terlupakan. Kartu yang hanya bisa dipasang
    // akan dibaca admin sebagai "masih rusak" berhari-hari sesudah selesai —
    // lalu kartu berikutnya tidak lagi dipercaya.
    $token = tokenUrutan();

    $this->withHeaders($token)->postJson('/api/bot-turnitin/detak', [
        'semua_mati' => 1,
        'langkah_mati' => 'Turnitin V1: submitin 503; cekplagiat.id: koin tinggal 4',
    ])->assertOk();

    expect(BotTurnitin::semuaMati())->not->toBeNull();
    expect(BotTurnitin::semuaMati()['rincian'])->toContain('koin tinggal 4');

    $this->withHeaders($token)->postJson('/api/bot-turnitin/detak', ['semua_mati' => 0])->assertOk();

    expect(BotTurnitin::semuaMati())->toBeNull();
});

it('alarm yang sudah basi tidak ditampilkan lagi', function () {
    // Bot yang mati di tengah keadaan "semua mati" tidak boleh meninggalkan
    // kartu merah selamanya: sesudah ambangnya lewat, yang berbicara adalah
    // lampu "Tidak aktif" — alarm yang memang lebih tepat untuk bot yang diam.
    BotTurnitin::catatSemuaMati('submitin 503; cekplagiat sesi habis');
    expect(BotTurnitin::semuaMati())->not->toBeNull();

    $this->travel(BotTurnitin::LANGKAH_MATI_MENIT + 1)->minutes();

    expect(BotTurnitin::semuaMati())->toBeNull();
});

it('detak tanpa menyebut semua_mati tidak mengubah alarm yang sedang menyala', function () {
    // Bot versi lama (atau detak di tengah tugas, yang hanya mengirim
    // tugas+penyedia) tidak boleh diam-diam mematikan alarm yang benar.
    BotTurnitin::catatSemuaMati('submitin 503; cekplagiat sesi habis');

    $this->withHeaders(tokenUrutan())->postJson('/api/bot-turnitin/detak', [])->assertOk();

    expect(BotTurnitin::semuaMati())->not->toBeNull();
});

it('panel dasbor membunyikan alarm saat semua langkah mati', function () {
    $admin = adminUrutan();
    BotTurnitin::buatToken();
    BotTurnitin::catatSemuaMati('Turnitin V1: submitin.id 503; Turnitin V2: ikut terhalang; cekplagiat.id: koin tinggal 4');

    Livewire::actingAs($admin->fresh())->test(\App\Livewire\Pages\Admin\BotTurnitin\PanelBotTurnitin::class)
        ->assertSee('Semua langkah pengecekan sedang tidak bisa dipakai')
        // Sebab PER LANGKAH ikut tampil: "semua mati" tanpa rinciannya membuat
        // admin menebak mana yang harus dibuka lebih dulu.
        ->assertSee('koin tinggal 4')
        ->assertSee('Urutan: Turnitin V1 → Turnitin V2 → cekplagiat.id');
});

it('panel menyebut DIMATIKAN, bukan maintenance, saat rantainya kosong', function () {
    // Dua sebab berbeda dengan obat yang berbeda: yang satu menunggu penyedia
    // pulih, yang satu lagi menunggu admin menyalakan langkahnya kembali.
    $admin = adminUrutan();
    BotTurnitin::buatToken();
    Setelan::simpan(
        ['submitin_v1', 'submitin_v2', 'cekplagiat'],
        ['submitin_v1' => false, 'submitin_v2' => false, 'cekplagiat' => false],
    );

    Livewire::actingAs($admin->fresh())->test(\App\Livewire\Pages\Admin\BotTurnitin\PanelBotTurnitin::class)
        ->assertSee('Semua langkah pengecekan dimatikan')
        ->assertDontSee('Semua langkah pengecekan sedang tidak bisa dipakai')
        ->assertSee('Buka Urutan Pengecekan');
});
