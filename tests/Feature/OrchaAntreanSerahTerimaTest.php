<?php

/**
 * Serah-terima dari Daftar Tunggu ke borang Daftarkan Rombongan (31 Des 2026).
 *
 * Yang paling sering dikerjakan admin sesudah menelepon peminat antrean adalah
 * mendaftarkannya. Sebelum ini ia membuka layar pendaftaran lalu MENGETIK
 * ULANG nama, nomor, dan jumlah peserta yang baru saja ada di layar sebelahnya
 * — dan nomor WhatsApp yang diketik ulang adalah nomor yang bisa salah satu
 * digit, pada satu-satunya keterangan yang dipakai menghubungi orangnya.
 *
 * Isiannya dititipkan lewat SIMPANAN, bukan lewat alamat: nama dan nomor di
 * query string ikut tercatat di log peladen, dan data pelanggan tidak boleh
 * masuk log.
 */

use App\Livewire\Pages\Admin\Orcha\DaftarTunggu\OrchaDaftarTungguList;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    cache()->flush();

    Http::fake([
        '*/rujukan' => Http::response(['data' => [
            'paket_wisata' => [[
                'id' => 7, 'nama' => 'Open Trip Bromo', 'name' => 'Open Trip Bromo',
                'kategori' => 'open_trip', 'tanggal_berangkat' => now()->addDays(30)->toDateString(),
                'keberangkatan' => [
                    ['id' => 301, 'rentang_tanggal' => '20–22 Jan 2027', 'aktif' => true,
                        'tanggal_berangkat' => now()->addDays(30)->toDateString(),
                        'penuh' => false, 'sisa_kursi' => 6],
                    ['id' => 302, 'rentang_tanggal' => '14–16 Feb 2027', 'aktif' => true,
                        'tanggal_berangkat' => now()->addDays(55)->toDateString(),
                        'penuh' => false, 'sisa_kursi' => 9],
                    // Rombongan yang SUDAH berangkat: dipakai menguji bahwa
                    // titipan yang basi tidak diteruskan ke borang.
                    ['id' => 303, 'rentang_tanggal' => '1–3 Des 2026', 'aktif' => true,
                        'tanggal_berangkat' => now()->subDays(20)->toDateString(),
                        'penuh' => false, 'sisa_kursi' => 4],
                ],
            ]],
            'status_pendaftaran' => ['baru' => 'Baru'],
            'kategori_paket' => ['open_trip' => 'Open Trip'],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);
});

function ostAdmin(): \App\Models\User
{
    $peran = \App\Models\Role::create(['name' => 'uji-serah-terima-'.uniqid(), 'description' => 'uji']);

    $izin = \App\Models\Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $peran->permissions()->attach($izin->id);

    return \App\Models\User::factory()->create(['role_id' => $peran->id]);
}

/**
 * Menitipkan satu peminat seperti yang dilakukan layar daftar tunggu.
 *
 * WAJIB dipanggil SESUDAH admin-nya masuk. Kunci titipannya memuat
 * auth()->id() supaya dua admin di satu kantor tidak saling menimpa — dipanggil
 * sebelum masuk, ia menulis ke kunci 'tamu' sementara komponennya membaca kunci
 * ber-id, dan ujinya tetap hijau untuk uji "titipannya dihapus" karena yang
 * dibacanya memang tidak pernah ada. Itu benar-benar terjadi di putaran
 * pertama berkas ini: satu uji lolos hampa, dua lainnya merah.
 */
function ostTitip(int $id, array $isi = []): void
{
    if (! auth()->check()) {
        throw new \LogicException('ostTitip() dipanggil sebelum admin masuk — kuncinya akan salah.');
    }

    cache()->put(OrchaDaftarTungguList::kunciSerahTerima($id), array_replace([
        'nama' => 'Bu Yanti Kusumawardani',
        'whatsapp' => '081233344455',
        'email' => 'yanti@contoh.test',
        'jumlah_peserta' => 4,
        'paket_id' => 7,
        'keberangkatan_id' => 301,
    ], $isi), now()->addMinutes(15));
}

test('borang pendaftaran terbuka sudah terisi dari antrean', function () {
    $this->actingAs(ostAdmin());
    ostTitip(51);

    $uji = Livewire::withQueryParams(['antrean' => '51'])
        ->test(OrchaDaftarkanRombongan::class);

    $uji->assertSet('nama', 'Bu Yanti Kusumawardani')
        ->assertSet('whatsapp', '081233344455')
        ->assertSet('email', 'yanti@contoh.test')
        ->assertSet('jumlahPeserta', 4)
        ->assertSet('paketId', '7')
        ->assertSet('keberangkatanId', '301');

    // Baris peserta pertama memakai nama pemesannya, seperti saat admin
    // mengetiknya sendiri — tanpa itu rombongan empat orang tersimpan dengan
    // baris pertama kosong.
    expect($uji->get('peserta')[0]['nama'])->toBe('Bu Yanti Kusumawardani');
});

test('asal isiannya DISEBUTKAN di layar, bukan diisi diam-diam', function () {
    /*
     | Borang yang tiba-tiba sudah terisi tanpa menyebut dari mana membuat
     | admin mengira ia salah membuka draf orang lain, lalu mengosonginya satu
     | per satu — persis pekerjaan yang hendak dihemat tombolnya.
     */
    $this->actingAs(ostAdmin());
    ostTitip(51);

    $html = Livewire::withQueryParams(['antrean' => '51'])
        ->test(OrchaDaftarkanRombongan::class)
        ->html();

    $this->assertStringContainsString('daftar tunggu', $html);
    $this->assertStringContainsString('Bu Yanti Kusumawardani', $html);

    // Pil .ob-ket-nya benar-benar bergaya: tanpa @include borang-gaya ia cuma
    // kelas tanpa satu pun aturan, dan pitanya tergambar sebagai teks telanjang.
    $this->assertStringContainsString('.ob-ket {', $html);
});

test('titipannya dipakai SEKALI lalu dihapus', function () {
    /*
     | Dibiarkan, admin yang membuka layar ini lagi dari menu — untuk rombongan
     | yang sama sekali lain — mendapati nama orang tadi sudah terisi, dan yang
     | paling mungkin terjadi ia menimpanya tanpa menyadari satu baris
     | tertinggal di bawah.
     */
    $this->actingAs(ostAdmin());
    ostTitip(51);

    // Ada DULU — tanpa pernyataan ini, ujinya hijau juga pada titipan yang
    // tidak pernah tertulis.
    expect(cache()->get(OrchaDaftarTungguList::kunciSerahTerima(51)))->not->toBeNull();

    Livewire::withQueryParams(['antrean' => '51'])
        ->test(OrchaDaftarkanRombongan::class);

    expect(cache()->get(OrchaDaftarTungguList::kunciSerahTerima(51)))->toBeNull();
});

test('rombongan yang sudah berangkat TIDAK diteruskan ke borang', function () {
    /*
     | Titipannya bisa membawa tanggal yang sudah berangkat sejak admin menekan
     | tombolnya — dan borang yang terbuka dengan rombongan yang tidak ada di
     | kotak pilihannya memajang kotak kosong yang terbaca "admin lupa
     | memilih", bukan "pilihannya sudah tidak berlaku".
     */
    $this->actingAs(ostAdmin());
    ostTitip(51, ['keberangkatan_id' => 303]);

    Livewire::withQueryParams(['antrean' => '51'])
        ->test(OrchaDaftarkanRombongan::class)
        ->assertSet('paketId', '7')
        ->assertSet('keberangkatanId', '');
});

test('tanpa titipan, borangnya tetap kosong seperti biasa', function () {
    // Alamat ?antrean= yang disalin ke admin lain, atau dibuka lewat dari 15
    // menit kemudian, tidak boleh membuat layarnya jatuh — yang hilang cuma
    // isian otomatisnya.
    $this->actingAs(ostAdmin());

    Livewire::withQueryParams(['antrean' => '99'])
        ->test(OrchaDaftarkanRombongan::class)
        ->assertSet('nama', '')
        ->assertSet('dariAntreanNama', '')
        ->assertStatus(200);
});
