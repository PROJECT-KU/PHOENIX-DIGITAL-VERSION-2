<?php

/**
 * Saringan "trip saja / sewa saja" di daftar bukti pembayaran.
 *
 * Satu daftar memuat bukti dari dua jenis pesanan yang pekerjaannya berbeda:
 * bukti trip dicocokkan dengan peserta dan kursi, bukti sewa dengan unit dan
 * jadwal serah-terima. Mencarinya satu per satu di daftar campuran berarti
 * membaca kolomnya baris demi baris.
 *
 * BUKAN tab. Tab di layar ini menjawab "sudah dicek atau belum"; saringan ini
 * menjawab "pesanan yang mana" — dua pertanyaan yang boleh ditanyakan
 * bersamaan.
 */

use App\Livewire\Pages\Admin\Orcha\Pembayaran\OrchaPembayaranList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function sjAdmin(): User
{
    $peran = Role::create(['name' => 'uji-sj-'.uniqid(), 'description' => 'Peran uji saring']);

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

/** Parameter query yang BENAR-BENAR dikirim ke Orcha pada panggilan terakhir. */
function sjParameter(): array
{
    $terakhir = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->filter(fn ($p) => str_contains($p->url(), '/pembayaran'))
        ->last();

    parse_str(parse_url($terakhir->url(), PHP_URL_QUERY) ?? '', $query);

    return $query;
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(['*' => Http::response(['data' => [], 'meta' => ['jumlah_tab' => []]])]);
});

test('bawaannya tidak menyaring apa pun, dan parameternya tidak ikut terkirim', function () {
    /*
     | '' yang terkirim membuat Orcha membaca parameternya ada. Di sana nilai
     | tak dikenal memang tidak menyaring apa pun, tapi bergantung pada itu
     | berarti menitipkan perilaku layar ini pada cabang default di seberang.
     */
    Livewire::actingAs(sjAdmin())->test(OrchaPembayaranList::class)
        ->assertSet('jenisPesanan', '');

    expect(sjParameter())->not->toHaveKey('pesanan');
});

test('memilih sewa mengirimkan saringannya ke Orcha', function () {
    Livewire::actingAs(sjAdmin())->test(OrchaPembayaranList::class)
        ->set('jenisPesanan', 'sewa');

    expect(sjParameter()['pesanan'] ?? null)->toBe('sewa');
});

test('memilih jenis selalu kembali ke halaman 1', function () {
    /*
     | Tanpa ini admin yang sedang di halaman 4 lalu menyaring ke sewa
     | mendarat di halaman 4 dari daftar yang cuma punya satu halaman — dan
     | yang terbaca "tidak ada bukti sewa sama sekali".
     */
    Livewire::actingAs(sjAdmin())->test(OrchaPembayaranList::class)
        ->set('halaman', 4)
        ->set('jenisPesanan', 'trip')
        ->assertSet('halaman', 1);
});

test('nilai yang tidak dikenal dikembalikan ke dua-duanya', function () {
    // Muatan Livewire bisa dikirim tanpa pernah melewati pemilih mana pun.
    // Nilai asing yang diteruskan apa adanya menyerahkan arti saringan ini
    // kepada cabang default di Orcha.
    Livewire::actingAs(sjAdmin())->test(OrchaPembayaranList::class)
        ->set('jenisPesanan', 'entah-apa')
        ->assertSet('jenisPesanan', '');

    expect(sjParameter())->not->toHaveKey('pesanan');
});

test('tombol bersihkan ikut mengembalikan jenis pesanannya', function () {
    /*
     | Tombol yang menyisakan satu saringan hidup justru membingungkan:
     | daftarnya tetap terpotong padahal admin merasa sudah membersihkan
     | semuanya.
     */
    $layar = Livewire::actingAs(sjAdmin())->test(OrchaPembayaranList::class)
        ->set('jenisPesanan', 'sewa');

    expect($layar->instance()->adaSaringan())->toBeTrue();

    $layar->call('bersihkanSaringan')->assertSet('jenisPesanan', '');

    expect($layar->instance()->adaSaringan())->toBeFalse();
});

test('pemilihnya benar-benar tergambar, dengan ketiga pilihannya', function () {
    // Properti yang hidup tanpa kontrol di layar adalah saringan yang hanya
    // bisa dipakai lewat muatan Livewire.
    $html = Livewire::actingAs(sjAdmin())->test(OrchaPembayaranList::class)->html();

    expect($html)->toContain('wire:model.live="jenisPesanan"')
        ->toContain('Trip &amp; sewa')
        ->toContain('Pendaftaran trip')
        ->toContain('Sewa kendaraan');
});
