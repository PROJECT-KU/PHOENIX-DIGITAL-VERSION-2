<?php

/**
 * Layar Titipan Saldo: janji "uangnya akan dikembalikan".
 *
 * Kelebihan bayar yang dipilih DIKEMBALIKAN sampai 28 Desember 2026 tidak
 * melahirkan satu baris pun — kewajibannya cuma ada di jejak audit, yang
 * tidak pernah dibuka sampai ada yang mencarinya. Sekarang barisnya ada,
 * bertanda `minta_kembali`, dan layar ini yang harus membuatnya terlihat.
 *
 * Yang dijaga di sini: pitanya hanya terbit kalau ada, tombolnya benar-benar
 * sampai ke daftar yang dimaksud, lencananya tergambar, dan janjinya bisa
 * dicabut lewat jendela betulkan — termasuk saat dicabut, yang paling mudah
 * patah karena nilainya false.
 */

use App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function ojkAdmin(): User
{
    $peran = Role::create(['name' => 'uji-ojk-'.uniqid(), 'description' => 'Peran uji janji kembali']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $peran->permissions()->attach($izin->id);

    $pengguna = User::factory()->create(['role_id' => $peran->id]);

    EmployeeDetail::create([
        'user_id' => $pengguna->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $pengguna->fresh();
}

function ojkBaris(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'whatsapp' => '081234567890', 'nama' => 'Bu Eva',
        'nominal' => 300000, 'nominal_teks' => 'Rp 300.000',
        'asal_kode' => 'OT-2412-ABCDEF',
        'alasan' => 'Minta dikembalikan — kelebihan bayar dari transfer Rp 800.000',
        'minta_kembali' => true,
        'terpakai' => false, 'terpakai_kode' => null, 'terpakai_pada' => null,
        'dikembalikan' => false, 'dikembalikan_pada' => null,
        'dikembalikan_nominal' => null, 'dikembalikan_nominal_teks' => null,
        'dikembalikan_cara' => null, 'dikembalikan_ke' => null, 'dikembalikan_oleh' => null,
        'keadaan' => 'tersedia', 'umur_hari' => 12, 'mengendap' => false,
        'dicatat_oleh' => 'admin uji', 'dibuat_pada' => '2026-12-16T09:00:00+07:00',
    ], $ubah);
}

function ojkPasang(array $ringkasanTambahan = [], array $daftar = []): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    $daftar = $daftar ?: [ojkBaris()];

    Http::fake(function ($permintaan) use ($daftar, $ringkasanTambahan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        if ($permintaan->method() === 'PATCH') {
            return Http::response(['pesan' => 'Titipan dibetulkan.', 'berubah' => ['minta_kembali']]);
        }

        return Http::response([
            'data' => $daftar,
            'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => count($daftar),
                'halaman_terakhir' => 1, 'ringkasan' => array_merge([
                    'tersedia_nominal' => 300000, 'tersedia_teks' => 'Rp 300.000',
                    'tersedia_jumlah' => 1, 'orang' => 1,
                    'mengendap_nominal' => 0, 'mengendap_teks' => 'Rp 0',
                    'mengendap_jumlah' => 0, 'mengendap_hari' => 90,
                    'minta_kembali_nominal' => 0, 'minta_kembali_teks' => 'Rp 0',
                    'minta_kembali_jumlah' => 0,
                ], $ringkasanTambahan)],
        ]);
    });
}

test('pita terbit saat ada yang menunggu dikembalikan, lengkap dengan angkanya', function () {
    ojkPasang([
        'minta_kembali_jumlah' => 2,
        'minta_kembali_nominal' => 1000000,
        'minta_kembali_teks' => 'Rp 1.000.000',
    ]);

    $html = Livewire::actingAs(ojkAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->toContain('Rp 1.000.000')
        ->toContain('sudah dijanjikan kembali')
        ->toContain('wire:click="lihatMintaKembali"')
        // Kalimat yang menyebutkan AKIBAT kalau tidak dicatat. Tanpa itu,
        // admin yang sudah transfer tidak punya alasan membuka layar ini
        // lagi — dan orang yang sama ditransfer dua kali bulan depan.
        ->toContain('ditransfer dua kali');
});

test('pitanya TIDAK terbit kalau tidak ada yang menunggu', function () {
    /*
     | Peringatan yang selalu berdiri di sana, termasuk saat angkanya nol,
     | berhenti dibaca dalam seminggu.
     */
    ojkPasang();

    expect(Livewire::actingAs(ojkAdmin())->test(OrchaSaldoList::class)->html())
        ->not->toContain('wire:click="lihatMintaKembali"');
});

test('tombolnya menyaring ke minta_kembali, kembali ke halaman 1, dan ke tampilan per baris', function () {
    /*
     | Kelompoknya ikut dikembalikan. Tampilan per orang tidak punya keadaan
     | sama sekali — menekan pitanya dari sana akan mengirim saringan ke
     | jalur yang mengabaikannya, dan layarnya tampak tidak menanggapi.
     */
    ojkPasang([
        'minta_kembali_jumlah' => 2, 'minta_kembali_nominal' => 1000000,
        'minta_kembali_teks' => 'Rp 1.000.000',
    ]);

    Livewire::actingAs(ojkAdmin())->test(OrchaSaldoList::class)
        ->set('kelompok', 'orang')
        ->set('halaman', 3)
        ->call('lihatMintaKembali')
        ->assertSet('keadaan', 'minta_kembali')
        ->assertSet('kelompok', 'baris')
        ->assertSet('halaman', 1);

    Http::assertSent(fn ($p) => str_contains($p->url(), 'keadaan=minta_kembali')
        && str_contains($p->url(), 'halaman=1'));
});

test('baris yang dijanjikan kembali diberi lencananya, yang biasa tidak', function () {
    ojkPasang([], [
        ojkBaris(['id' => 7, 'minta_kembali' => true]),
        ojkBaris(['id' => 8, 'nama' => 'Pak Hari', 'minta_kembali' => false]),
    ]);

    $html = Livewire::actingAs(ojkAdmin())->test(OrchaSaldoList::class)->html();

    expect(substr_count($html, 'Menunggu dikembalikan'))->toBe(1);
});

test('saringan keadaan punya pilihannya, dan tidak berbunyi seperti sudah selesai', function () {
    /*
     | Bahasanya ikut dijaga. "Sudah dikembalikan" dan "menunggu
     | dikembalikan" adalah dua keadaan yang berbeda nasib uangnya, dan
     | pilihan yang bunyinya hampir sama membuat admin menyaring yang salah
     | lalu menyimpulkan tidak ada yang perlu ditransfer.
     */
    ojkPasang();

    $html = Livewire::actingAs(ojkAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->toContain('value="minta_kembali"')
        ->toContain('menunggu dikembalikan')
        // Masih bisa dipakai, bukan keadaan terpisah: uangnya belum berpindah
        // ke mana pun selama belum ditransfer.
        ->toContain('Masih bisa dipakai — menunggu dikembalikan');
});

test('jendela betulkan membawa keadaan janjinya, dan MENANDAINYA di markah', function () {
    /*
     | Livewire tidak membubuhkan @checked sendiri di render pertama. Tanpa
     | penanda di markahnya, kotaknya tergambar kosong pada baris yang
     | janjinya ADA — admin menyimpan, janjinya tercabut, dan ia tidak
     | pernah bermaksud mencabutnya.
     */
    ojkPasang();

    $html = Livewire::actingAs(ojkAdmin())->test(OrchaSaldoList::class)
        ->call('bukaUbah', 7)
        ->assertSet('ubah.minta_kembali', true)
        ->html();

    // Bentuk markah yang PERSIS, bukan sekadar kata 'checked' di suatu
    // tempat: halaman ini memuat belasan input lain, dan pencocokan yang
    // longgar tetap hijau walau kotaknya justru tergambar kosong.
    expect($html)->toContain('wire:model="ubah.minta_kembali" checked');
});

test('kotak janjinya tergambar KOSONG pada titipan biasa', function () {
    /*
     | Sisi lain dari penjaga di atas, dan ia perlu ada sendiri: @checked
     | yang ditulis tanpa syarat akan membuat uji sebelumnya hijau sambil
     | mencentang setiap baris — lalu setiap pembetulan nomor WhatsApp
     | diam-diam menjanjikan pengembalian yang tidak pernah diminta siapa pun.
     */
    ojkPasang([], [ojkBaris(['id' => 7, 'minta_kembali' => false])]);

    $html = Livewire::actingAs(ojkAdmin())->test(OrchaSaldoList::class)
        ->call('bukaUbah', 7)
        ->assertSet('ubah.minta_kembali', false)
        ->html();

    expect($html)->toContain('id="sl-ub-janji"')
        ->not->toContain('wire:model="ubah.minta_kembali" checked');
});

test('janji yang DICABUT benar-benar terkirim, bukan dihilangkan dari muatannya', function () {
    /*
     | Yang paling mudah patah di seluruh putaran ini.
     |
     | Validator Orcha memakai `sometimes`, jadi kunci yang tidak dikirim
     | berarti "jangan sentuh". Muatan yang cuma memuat minta_kembali saat
     | bernilai true membuat pencabutan tidak pernah sampai: admin
     | menghilangkan centangnya, menekan simpan, mendapat "Titipan
     | dibetulkan." — dan lencananya masih di sana.
     */
    ojkPasang();

    Livewire::actingAs(ojkAdmin())->test(OrchaSaldoList::class)
        ->call('bukaUbah', 7)
        ->set('ubah.minta_kembali', false)
        ->call('simpanUbah');

    Http::assertSent(function ($p) {
        if ($p->method() !== 'PATCH') {
            return false;
        }

        return array_key_exists('minta_kembali', $p->data())
            && $p->data()['minta_kembali'] === false;
    });
});

test('janji yang DIBUAT lewat jendela betulkan ikut terkirim', function () {
    ojkPasang([], [ojkBaris(['id' => 7, 'minta_kembali' => false])]);

    Livewire::actingAs(ojkAdmin())->test(OrchaSaldoList::class)
        ->call('bukaUbah', 7)
        ->assertSet('ubah.minta_kembali', false)
        ->set('ubah.minta_kembali', true)
        ->call('simpanUbah');

    Http::assertSent(fn ($p) => $p->method() === 'PATCH'
        && ($p->data()['minta_kembali'] ?? null) === true);
});

test('tulis pratinjau pita menunggu dikembalikan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    ojkPasang([
        'minta_kembali_jumlah' => 2, 'minta_kembali_nominal' => 1000000,
        'minta_kembali_teks' => 'Rp 1.000.000',
        'mengendap_jumlah' => 1, 'mengendap_nominal' => 500000,
        'mengendap_teks' => 'Rp 500.000', 'mengendap_hari' => 90,
        'tersedia_nominal' => 1800000, 'tersedia_teks' => 'Rp 1.800.000',
        'tersedia_jumlah' => 4, 'orang' => 3,
    ], [
        ojkBaris(['id' => 7, 'minta_kembali' => true]),
        ojkBaris(['id' => 8, 'nama' => 'Pak Hari Santoso', 'whatsapp' => '081298765432',
            'nominal' => 700000, 'nominal_teks' => 'Rp 700.000',
            'minta_kembali' => true, 'umur_hari' => 118, 'mengendap' => true,
            'alasan' => 'Minta dikembalikan — rombongan batal berangkat',
            'dibuat_pada' => '2026-08-31T09:00:00+07:00']),
        ojkBaris(['id' => 9, 'nama' => 'Bu Sri', 'whatsapp' => '081211112222',
            'nominal' => 800000, 'nominal_teks' => 'Rp 800.000',
            'minta_kembali' => false, 'alasan' => 'Peserta berkurang 1 setelah DP masuk']),
    ]);

    $halaman = $this->actingAs(ojkAdmin())
        ->get('/admin/orcha/titipan-saldo')->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($halaman)->toContain('livewire.js')
        ->toContain('sudah dijanjikan kembali')
        ->toContain('Menunggu dikembalikan');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/saldo-janji.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(file_exists($dir.'/saldo-janji.html'))->toBeTrue();
})->group('pratinjau');
