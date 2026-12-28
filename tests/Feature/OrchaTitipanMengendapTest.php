<?php

/**
 * Layar Titipan Saldo: pita "sudah lama diam".
 *
 * Justru karena titipan TIDAK PERNAH HANGUS, ia juga tidak pernah mengganggu
 * siapa pun — ia cuma duduk di sana. Satu-satunya yang akhirnya menanyakannya
 * adalah pelanggan, setengah tahun kemudian, kepada admin yang tidak tahu
 * apa-apa. Pita ini membalik urutannya: kami yang menanyakan lebih dulu.
 *
 * Yang dijaga: pitanya cuma terbit kalau ADA, tombolnya benar-benar sampai ke
 * daftar yang dimaksud, dan halamannya ikut kembali ke 1.
 */

use App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function otmAdmin(): User
{
    $peran = Role::create(['name' => 'uji-otm-'.uniqid(), 'description' => 'Peran uji titipan mengendap']);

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

function otmBaris(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'whatsapp' => '081234567890', 'nama' => 'Bu Eva',
        'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000',
        'asal_kode' => 'OT-2412-ABCDEF', 'alasan' => 'Rombongan berkurang 2 orang',
        'terpakai' => false, 'terpakai_kode' => null, 'terpakai_pada' => null,
        'dikembalikan' => false, 'dikembalikan_pada' => null,
        'dikembalikan_nominal' => null, 'dikembalikan_nominal_teks' => null,
        'dikembalikan_cara' => null, 'dikembalikan_ke' => null, 'dikembalikan_oleh' => null,
        'keadaan' => 'tersedia', 'umur_hari' => 12, 'mengendap' => false,
        'dicatat_oleh' => 'admin uji', 'dibuat_pada' => '2026-12-16T09:00:00+07:00',
    ], $ubah);
}

function otmPasang(array $ringkasanTambahan, array $daftar = []): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    $daftar = $daftar ?: [otmBaris()];

    Http::fake(function ($permintaan) use ($daftar, $ringkasanTambahan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        return Http::response([
            'data' => $daftar,
            'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => count($daftar),
                'halaman_terakhir' => 1, 'ringkasan' => array_merge([
                    'tersedia_nominal' => 2000000, 'tersedia_teks' => 'Rp 2.000.000',
                    'tersedia_jumlah' => 1, 'orang' => 1,
                ], $ringkasanTambahan)],
        ]);
    });
}

test('pita peringatan terbit saat ada yang mengendap, lengkap dengan angkanya', function () {
    otmPasang([
        'mengendap_jumlah' => 3, 'mengendap_nominal' => 4250000,
        'mengendap_teks' => 'Rp 4.250.000', 'mengendap_hari' => 90,
    ]);

    $html = Livewire::actingAs(otmAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->toContain('Rp 4.250.000')
        ->toContain('lebih dari 90 hari')
        ->toContain('wire:click="lihatMengendap"')
        // Kalimat yang menenangkan HARUS ikut: peringatan tentang uang orang
        // yang tidak menyebutkan bahwa uangnya aman akan dibaca sebagai
        // "uangnya akan hangus", dan itu yang lalu disampaikan ke pelanggan.
        ->toContain('tidak hangus');
});

test('pitanya TIDAK terbit kalau tidak ada yang mengendap', function () {
    /*
     | Peringatan yang selalu berdiri di sana, termasuk saat angkanya nol,
     | berhenti dibaca dalam seminggu — dan yang berhenti dibaca sama saja
     | dengan tidak ada.
     */
    otmPasang([
        'mengendap_jumlah' => 0, 'mengendap_nominal' => 0,
        'mengendap_teks' => 'Rp 0', 'mengendap_hari' => 90,
    ]);

    $html = Livewire::actingAs(otmAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->not->toContain('wire:click="lihatMengendap"');
});

test('tombolnya menyaring ke mengendap DAN mengembalikan halaman ke 1', function () {
    /*
     | Halamannya yang menentukan. Tanpa reset, admin yang sedang di halaman
     | 3 lalu menekan peringatannya mendarat di halaman 3 dari daftar yang
     | cuma punya satu halaman — dan membaca layar kosong sebagai "ternyata
     | tidak ada yang mengendap".
     */
    otmPasang([
        'mengendap_jumlah' => 3, 'mengendap_nominal' => 4250000,
        'mengendap_teks' => 'Rp 4.250.000', 'mengendap_hari' => 90,
    ]);

    Livewire::actingAs(otmAdmin())
        ->test(OrchaSaldoList::class)
        ->set('halaman', 3)
        ->call('lihatMengendap')
        ->assertSet('keadaan', 'mengendap')
        ->assertSet('halaman', 1);

    Http::assertSent(fn ($p) => str_contains($p->url(), 'keadaan=mengendap')
        && str_contains($p->url(), 'halaman=1'));
});

test('baris yang mengendap diberi lencana umurnya, yang masih baru tidak', function () {
    otmPasang([
        'mengendap_jumlah' => 1, 'mengendap_nominal' => 2000000,
        'mengendap_teks' => 'Rp 2.000.000', 'mengendap_hari' => 90,
    ], [
        otmBaris(['id' => 7, 'umur_hari' => 143, 'mengendap' => true]),
        otmBaris(['id' => 8, 'nama' => 'Pak Hari', 'umur_hari' => 12, 'mengendap' => false]),
    ]);

    $html = Livewire::actingAs(otmAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->toContain('Diam 143 hari')
        ->not->toContain('Diam 12 hari');
});

test('saringan keadaan punya pilihan mengendap, dan kalimatnya tidak berbunyi seperti hangus', function () {
    /*
     | Bahasanya ikut dijaga, bukan cuma nilainya. "Kedaluwarsa" atau
     | "Hangus" di kotak saringan akan terbaca admin sebagai aturan yang
     | berlaku — lalu disampaikan ke pelanggan sebagai aturan yang berlaku.
     | Padahal titipan tidak pernah hangus.
     */
    otmPasang([
        'mengendap_jumlah' => 0, 'mengendap_nominal' => 0,
        'mengendap_teks' => 'Rp 0', 'mengendap_hari' => 90,
    ]);

    $html = Livewire::actingAs(otmAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->toContain('value="mengendap"')
        ->toContain('sudah lama diam')
        ->not->toContain('Hangus')
        ->not->toContain('Kedaluwarsa');
});

test('tulis pratinjau pita sudah lama diam', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    otmPasang([
        'mengendap_jumlah' => 3, 'mengendap_nominal' => 4250000,
        'mengendap_teks' => 'Rp 4.250.000', 'mengendap_hari' => 90,
    ], [
        otmBaris(['id' => 7, 'umur_hari' => 143, 'mengendap' => true,
            'dibuat_pada' => '2026-08-06T09:00:00+07:00']),
        otmBaris(['id' => 8, 'nama' => 'Pak Hari', 'whatsapp' => '081298765432',
            'nominal' => 1500000, 'nominal_teks' => 'Rp 1.500.000',
            'umur_hari' => 118, 'mengendap' => true,
            'dibuat_pada' => '2026-08-31T09:00:00+07:00']),
        otmBaris(['id' => 9, 'nama' => 'Bu Sri', 'whatsapp' => '081211112222',
            'nominal' => 750000, 'nominal_teks' => 'Rp 750.000',
            'umur_hari' => 12, 'mengendap' => false]),
    ]);

    $halaman = $this->actingAs(otmAdmin())
        ->get('/admin/orcha/titipan-saldo')->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($halaman)->toContain('livewire.js')
        ->toContain('Rp 4.250.000')
        ->toContain('Diam 143 hari');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/saldo-mengendap.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(file_exists($dir.'/saldo-mengendap.html'))->toBeTrue();
})->group('pratinjau');
