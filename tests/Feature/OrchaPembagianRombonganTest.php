<?php

/**
 * Layar pembagian kursi kendaraan & kamar satu rombongan.
 *
 * Satuannya rombongan, bukan pendaftaran. Satu bus mengangkut peserta dari
 * banyak pemesanan sekaligus, dan satu kamar twin diisi dua orang yang bisa
 * saja mendaftar terpisah — dikerjakan per pendaftaran, dua admin sama-sama
 * menaruh orangnya di "Bus 1 kursi 5" tanpa bisa melihat bentrokannya.
 */

use App\Livewire\Pages\Admin\Orcha\Pembagian\OrchaPembagianRombongan;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminPembagian(): User
{
    $role = Role::create(['name' => 'uji-pbg-'.uniqid(), 'description' => 'Peran uji pembagian']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

function orangPembagian(string $kunci, string $nama, array $ubah = []): array
{
    return array_merge([
        'kunci' => $kunci,
        'pendaftaran_id' => (int) explode(':', $kunci)[0],
        'urutan' => (int) explode(':', $kunci)[1],
        'kode' => 'OT-1711-R'.explode(':', $kunci)[0],
        'pemesan' => 'Pemesan '.explode(':', $kunci)[0],
        'status' => 'lunas',
        'nama' => $nama,
        'titik_jemput' => 'Terminal',
        'bus' => null, 'kursi' => null, 'kamar' => null,
        'jenis_kelamin' => null, 'kelamin_dari_kesehatan' => false,
    ], $ubah);
}

function keadaanPembagian(array $ubah = []): array
{
    $peserta = $ubah['peserta'] ?? [
        orangPembagian('7:0', 'Budi', ['jenis_kelamin' => 'Laki-laki']),
        orangPembagian('7:1', 'Siti', ['jenis_kelamin' => 'Perempuan']),
        orangPembagian('8:0', 'Sri'),
    ];

    $kendaraan = $ubah['kendaraan'] ?? [['nama' => 'Bus 1', 'tata' => '2-2', 'jumlah_kursi' => 8]];
    $kamar = $ubah['kamar'] ?? [
        ['nama' => '201', 'kapasitas' => 2],
        ['nama' => '202', 'kapasitas' => 2],
    ];

    $petak = $ubah['petak'] ?? [[
        'nama' => 'Bus 1', 'tata' => '2-2', 'lebar' => 5, 'jumlah_kursi' => 8,
        'baris' => [['1', '2', null, '3', '4'], ['5', '6', null, '7', '8']],
        'kursi' => ['1', '2', '3', '4', '5', '6', '7', '8'],
    ]];

    return [
        'keberangkatan' => [
            'id' => 11, 'rentang_tanggal' => '4 – 6 Des 2026',
            'tanggal_berangkat' => '2026-12-04', 'kuota' => 40,
            'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo'],
        ],
        'kendaraan' => $kendaraan,
        'kamar' => $kamar,
        'petak' => $petak,
        'pilihan_tata' => ['2-2' => 'Bus sedang / big bus 2-2', '2-1' => 'Hiace / elf 2-1'],
        'peserta' => $peserta,
        'ringkasan' => [],
        'peringatan' => [],
        'riwayat' => $ubah['riwayat'] ?? [],
    ];
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
    config()->set('uji.pbg.keadaan', []);

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        if (str_contains($permintaan->url(), '/pembagian/otomatis')) {
            return Http::response([
                'pesan' => '3 peserta ditempatkan.',
                'data' => [
                    'peserta' => keadaanPembagian()['peserta'],
                    'sisa' => [['kunci' => '8:0', 'nama' => 'Sri', 'sebab' => 'Jenis kelaminnya belum diisi — tidak ditebak.']],
                    'catatan' => ['1 peserta belum diisi jenis kelaminnya, jadi belum bisa dimasukkan ke kamar.'],
                ],
            ]);
        }

        if (str_contains($permintaan->url(), '/fasilitas')) {
            return Http::response([
                'pesan' => 'Kendaraan dan kamar rombongan tersimpan.',
                'data' => [
                    'kendaraan' => [['nama' => 'Bus 1', 'tata' => '2-2', 'jumlah_kursi' => 8]],
                    'kamar' => [['nama' => '201', 'kapasitas' => 2]],
                    'petak' => keadaanPembagian()['petak'],
                ],
            ]);
        }

        if (str_contains($permintaan->url(), '/pembagian') && $permintaan->method() === 'PATCH') {
            return Http::response([
                'pesan' => 'Pembagian tersimpan.',
                'data' => ['peserta' => keadaanPembagian()['peserta'], 'peringatan' => []],
            ]);
        }

        return Http::response(['data' => keadaanPembagian(config('uji.pbg.keadaan') ?: [])]);
    });
});

test('layar memuat peserta dari semua pemesanan rombongan, dan petak kursinya tergambar', function () {
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('Open Trip Bromo')
        ->assertSee('4 – 6 Des 2026')
        ->assertSee('Budi')
        ->assertSee('Siti')
        ->assertSee('Sri')
        // Petaknya: delapan kursi, dengan lorong di tengah.
        ->assertSee('Tempat Duduk')
        ->assertSee('8 kursi');
});

test('ketuk kursi tanpa memilih orang menolak dengan jalan keluarnya disebut', function () {
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('tempatkanKursi', 'Bus 1', '3')
        ->assertDispatched('toast-error')
        ->assertSet('ubahan', []);
});

test('pilih lalu ketuk kursi menempatkan orangnya, dan ditandai belum tersimpan', function () {
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->call('tempatkanKursi', 'Bus 1', '3')
        ->assertSet('ubahan.7:0.bus', 'Bus 1')
        ->assertSet('ubahan.7:0.kursi', '3')
        // Pilihannya dilepas, supaya ketukan berikutnya tidak memindahkan orang
        // yang admin sudah lupa sedang dipegangnya.
        ->assertSet('terpilih', '')
        ->assertSee('BELUM tersimpan');
});

test('menekan nama yang sudah terpilih membatalkan pilihannya', function () {
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->assertSet('terpilih', '7:0')
        ->call('pilih', '7:0')
        ->assertSet('terpilih', '');
});

test('kursi berpenghuni DITUKAR, bukan ditumpuk', function () {
    /*
     | Menumpuk menghasilkan dua orang di satu kursi — keadaan yang tidak
     | pernah sah, dan yang akibatnya baru terasa setelah bus berjalan.
     | Menolak juga salah: admin yang menukar dua orang pasti melewati keadaan
     | itu di tengah jalan.
     */
    config()->set('uji.pbg.keadaan', ['peserta' => [
        orangPembagian('7:0', 'Budi', ['jenis_kelamin' => 'Laki-laki', 'bus' => 'Bus 1', 'kursi' => '1']),
        orangPembagian('7:1', 'Siti', ['jenis_kelamin' => 'Perempuan', 'bus' => 'Bus 1', 'kursi' => '2']),
    ]]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->call('tempatkanKursi', 'Bus 1', '2')
        // Budi pindah ke 2, dan Siti mengambil kursi 1 milik Budi.
        ->assertSet('ubahan.7:0.kursi', '2')
        ->assertSet('ubahan.7:1.kursi', '1');
});

test('kamar yang sudah penuh menolak, dan menyebut angkanya', function () {
    /*
     | Berbeda dari kursi. Kapasitas kamar adalah janji ke hotel, bukan tata
     | letak yang bisa dipadatkan: kamar twin berisi tiga orang berarti satu
     | orang tidur di lantai, dan yang mengetahuinya resepsionis hotel pada jam
     | sebelas malam.
     */
    config()->set('uji.pbg.keadaan', ['peserta' => [
        orangPembagian('7:0', 'Budi', ['jenis_kelamin' => 'Laki-laki', 'kamar' => '201']),
        orangPembagian('7:1', 'Agus', ['jenis_kelamin' => 'Laki-laki', 'kamar' => '201']),
        orangPembagian('8:0', 'Doni', ['jenis_kelamin' => 'Laki-laki']),
    ]]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '8:0')
        ->call('tempatkanKamar', '201')
        ->assertDispatched('toast-error')
        ->assertSet('ubahan', []);
});

test('kamar yang masih ada tempatnya menerima orangnya', function () {
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:1')
        ->call('tempatkanKamar', '202')
        ->assertSet('ubahan.7:1.kamar', '202');
});

test('kamar tercampur ditandai, bukan ditolak', function () {
    /*
     | Pembagian OTOMATIS tidak pernah mencampur. Yang dibuat tangan boleh,
     | karena pasangan suami-istri memang satu kamar — yang dibutuhkan admin
     | bukan larangan, melainkan supaya campuran yang TIDAK disengaja tidak
     | lolos tanpa terlihat.
     */
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->call('tempatkanKamar', '201')
        ->call('pilih', '7:1')
        ->call('tempatkanKamar', '201')
        ->assertSee('Perlu Diperiksa')
        ->assertSee('Kalau ini pasangan, biarkan');
});

test('kursi kembar yang sudah tersimpan dilaporkan sebagai bentrok', function () {
    /*
     | Bentrokan TIDAK bisa dibuat dari layar ini — menempatkan orang ke kursi
     | berpenghuni menukar keduanya. Yang bisa bentrok adalah data yang sudah
     | tersimpan begitu: nomor kursi diisi sebagai teks bebas di layar Peserta,
     | satu per pendaftaran, tanpa ada yang melihat seluruh rombongan.
     |
     | Itulah sebab peringatan ini ada, dan sebab ia dihitung dari keadaan yang
     | DIMUAT, bukan hanya dari perubahan yang sedang disusun.
     */
    config()->set('uji.pbg.keadaan', ['peserta' => [
        orangPembagian('7:0', 'Budi', ['jenis_kelamin' => 'Laki-laki', 'bus' => 'Bus 1', 'kursi' => '1']),
        orangPembagian('8:0', 'Agus', ['jenis_kelamin' => 'Laki-laki', 'bus' => 'Bus 1', 'kursi' => '1']),
    ]]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('Perlu Diperiksa')
        ->assertSee('Bus 1 kursi 1 dipakai 2 orang')
        ->assertSee('Budi, Agus');
});

test('peringatan ikut berubah oleh susunan yang BELUM disimpan', function () {
    /*
     | Dihitung di lemon, bukan dibaca dari Orcha. Peringatan yang terlambat
     | satu langkah menyala setelah kesalahannya tersimpan — dan pada layar yang
     | menahan perubahan sampai Simpan ditekan, "satu langkah" bisa berarti satu
     | jam kerja.
     */
    $layar = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        /*
         | Sri belum diisi jenis kelaminnya; menaruhnya di kamar memunculkan
         | peringatan SEBELUM apa pun dikirim ke Orcha.
         |
         | Prasyaratnya diperiksa lewat KARTU peringatannya, bukan lewat
         | kalimatnya: kalimat "jenis kelaminnya belum diisi" juga dipakai di
         | judul kartu angka, jadi memeriksanya akan merah sejak awal karena
         | alasan yang tidak ada hubungannya.
         */
        ->assertDontSee('Perlu Diperiksa')
        ->call('pilih', '8:0')
        ->call('tempatkanKamar', '201');

    $layar->assertSee('Perlu Diperiksa')
        ->assertSee('Kamar 201 berisi 1 peserta yang jenis kelaminnya belum diisi.');
});

test('jenis kelamin bisa dilengkapi dari layar ini', function () {
    /*
     | Pembagian kamar yang berhenti karena tiga orang belum diisi memaksa
     | admin berpindah ke tiga pendaftaran berbeda lalu kembali — dan yang
     | terjadi berikutnya bukan ia melengkapi data, melainkan ia membagi
     | kamarnya dengan tangan.
     */
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('belum diisi jenis kelaminnya')
        ->call('setKelamin', '8:0', 'Perempuan')
        ->assertSet('ubahan.8:0.jenis_kelamin', 'Perempuan');
});

test('simpan mengirim seluruh medan baris yang berubah', function () {
    /*
     | Tiap baris dikirim LENGKAP keempat medannya. Jalur Orcha memperbarui
     | medan yang disebut saja — mengirim separuh berarti mengosongkan kamar
     | seseorang tidak pernah sampai: terbaca sebagai "kamar tidak disebut",
     | bukan "kamar dikosongkan".
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->call('tempatkanKursi', 'Bus 1', '3')
        ->call('simpan')
        ->assertDispatched('order-updated')
        ->assertSet('ubahan', []);

    $terkirim = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => $p->method() === 'PATCH' && str_contains($p->url(), '/pembagian'));

    $baris = $terkirim->data()['peserta'][0];

    expect(array_keys($baris))->toBe(['kunci', 'bus', 'kursi', 'kamar', 'jenis_kelamin']);
    expect($baris['kunci'])->toBe('7:0');
    expect($baris['kursi'])->toBe('3');
});

test('simpan tanpa perubahan menolak, bukan mengirim daftar kosong', function () {
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('simpan')
        ->assertDispatched('toast-error');
});

test('buang perubahan mengembalikan keadaan semula', function () {
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->call('tempatkanKursi', 'Bus 1', '3')
        ->call('batalkanUbahan')
        ->assertSet('ubahan', [])
        ->assertSet('terpilih', '');
});

test('bagi otomatis ditahan selama masih ada perubahan yang belum disimpan', function () {
    /*
     | Kalau tidak, hasil otomatis bercampur dengan susunan tangan yang belum
     | tersimpan — dan admin tidak punya cara memisahkan keduanya lagi.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->call('tempatkanKursi', 'Bus 1', '3')
        ->call('bagiOtomatis', 'kamar')
        ->assertDispatched('toast-error');
});

test('bagi otomatis melaporkan siapa yang belum kebagian dan sebabnya', function () {
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('bagiOtomatis', 'kamar')
        ->assertDispatched('order-updated')
        ->assertSee('Belum kebagian')
        ->assertSee('Sri');
});

test('bawaan bagi otomatis TIDAK menimpa yang sudah diatur tangan', function () {
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSet('timpa', false);
});

test('deret kamar bernomor dibuat sekaligus, nol di depan dipertahankan', function () {
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->set('deretAwal', '010')
        ->set('deretJumlah', 3)
        ->set('deretKapasitas', 2)
        ->call('tambahDeretKamar')
        // Dua kamar bawaan (201, 202) ditambah tiga yang baru.
        ->assertSet('kamar.2.nama', '010')
        ->assertSet('kamar.3.nama', '011')
        ->assertSet('kamar.4.nama', '012');
});

test('nomor awal yang tidak berakhiran angka ditolak', function () {
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->set('deretAwal', 'Lantai Dua')
        ->call('tambahDeretKamar')
        ->assertDispatched('toast-error');
});

test('deret tidak membuat kamar yang namanya sudah ada', function () {
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->set('deretAwal', '201')
        ->set('deretJumlah', 3)
        ->call('tambahDeretKamar')
        // 201 dan 202 sudah ada; hanya 203 yang ditambahkan.
        ->assertSet('kamar.2.nama', '203')
        ->assertCount('kamar', 3);
});

test('tanpa kendaraan, layar menyebutkan jalan keluarnya', function () {
    config()->set('uji.pbg.keadaan', ['kendaraan' => [], 'petak' => []]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('Belum ada kendaraan yang didaftarkan')
        ->assertSee('Kendaraan &amp; Kamar yang Disiapkan', false);
});

test('tanpa peserta, layar menyebut sebab yang mungkin', function () {
    config()->set('uji.pbg.keadaan', ['peserta' => []]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('Belum ada peserta di rombongan ini')
        ->assertSee('nama pesertanya belum didata');
});

/*
|--------------------------------------------------------------------------
| Riwayat, cetak, dan rupa petak
|--------------------------------------------------------------------------
*/

test('panel riwayat menawarkan pengembalian beserta sebab tiap potret', function () {
    config()->set('uji.pbg.keadaan', ['riwayat' => [
        ['urutan' => 0, 'pada' => now()->subMinutes(5)->toIso8601String(), 'oleh' => 'Admin Uji',
            'sebab' => 'bagi otomatis (menimpa)', 'jumlah_peserta' => 6, 'sudah_kursi' => 4, 'sudah_kamar' => 4],
    ]]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('Kembalikan ke Pembagian Sebelumnya')
        ->assertSee('bagi otomatis (menimpa)')
        ->assertSee('4 dapat kursi');
});

test('pengembalian ditahan selama masih ada perubahan yang belum disimpan', function () {
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->call('tempatkanKursi', 'Bus 1', '3')
        ->call('kembalikan', 0)
        ->assertDispatched('toast-error');
});

test('tombol cetak denah kursi dan daftar kamar ada di kepala layar', function () {
    /*
     | Tanpa keduanya, seluruh pembagian ini berakhir di satu tab peramban —
     | dan tour leader tetap berdiri di parkiran dengan catatan tangan.
     */
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('Cetak Denah Kursi')
        ->assertSee('Cetak Daftar Kamar')
        ->assertSee('/rombongan/11/denah-kursi', false)
        ->assertSee('/rombongan/11/daftar-kamar', false);
});

test('petak dibungkus wadah bergulir dan menandai kursi jendela', function () {
    /*
     | Tata 2-3 selebar enam kolom tidak muat di ponsel; tanpa wadah bergulir
     | yang bergeser SELURUH halaman, dan tombol di tepi kanan hilang dari
     | layar. Penanda jendela menjawab permintaan yang paling sering datang.
     */
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('pbg-petak-gulir')
        ->assertSee('is-jendela')
        ->assertSee('kursi jendela');
});

test('titik jemput ikut terbaca di kepingan peserta', function () {
    // Yang dibutuhkan sopir justru keduanya bersamaan: siapa naik di mana,
    // duduk di mana.
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('Terminal');
});

test('peringatan kamar yang banyak diringkas jadi satu baris yang bisa dibuka', function () {
    /*
     | Rombongan enam puluh orang dengan tiga puluh kamar tercampur
     | menghasilkan tiga puluh baris kuning, dan daftar sepanjang itu berhenti
     | dibaca pada baris kelima — termasuk baris merah yang terselip.
     */
    $peserta = [];

    foreach (range(0, 7) as $i) {
        $peserta[] = orangPembagian('7:'.$i, 'Orang '.$i, [
            'jenis_kelamin' => $i % 2 ? 'Perempuan' : 'Laki-laki',
            'kamar' => (string) (201 + intdiv($i, 2)),
        ]);
    }

    config()->set('uji.pbg.keadaan', ['peserta' => $peserta, 'kamar' => [
        ['nama' => '201', 'kapasitas' => 2], ['nama' => '202', 'kapasitas' => 2],
        ['nama' => '203', 'kapasitas' => 2], ['nama' => '204', 'kapasitas' => 2],
    ]]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        // Empat kamar tercampur → diringkas, bukan dibentangkan.
        ->assertSee('4 kamar perlu diperiksa');
});

test('bilah simpan menempel di dasar layar', function () {
    /*
     | Papan kamar ada di bagian paling bawah halaman. Dengan tombol Simpan
     | yang tinggal di kepala, admin yang baru memindahkan orang harus
     | menggulir balik ke atas — dan di situlah ia paling mudah lupa.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->call('tempatkanKursi', 'Bus 1', '3')
        ->assertSee('pbg-simpan-tempel');
});

test('layar menunjukkan tiga langkah, dan menandai yang sudah beres', function () {
    /*
     | Layar ini punya tujuh kartu dan tujuh belas tombol. Yang tahu urutannya
     | hanya orang yang pernah mengerjakannya; yang baru pertama kali membuka
     | melihat semuanya setara dan tidak tahu harus mulai dari mana.
     */
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('Siapkan bus &amp; kamar', false)
        ->assertSee('Bagi pesertanya')
        ->assertSee('Cetak untuk tour leader')
        // Kendaraan & kamar sudah ada di fixture → langkah 1 beres.
        ->assertSee('is-beres');
});

test('jenis kelamin yang menumpang di formulir kesehatan bisa diambil sekali tekan', function () {
    /*
     | Layar sudah MENAMPILKAN nilainya, tetapi yang tersimpan di baris
     | pesertanya masih kosong — dan selama begitu, pembagiannya bergantung
     | pada kaitan lewat NAMA. Begitu ejaan nama diperbaiki, kamarnya terbaca
     | "belum diisi" lagi.
     */
    config()->set('uji.pbg.keadaan', ['peserta' => [
        orangPembagian('7:0', 'Siti Aminah', [
            'jenis_kelamin' => 'Perempuan', 'kelamin_dari_kesehatan' => true,
        ]),
        orangPembagian('7:1', 'Budi', ['jenis_kelamin' => 'Laki-laki']),
    ]]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('masih menumpang')
        ->call('ambilKelaminDariKesehatan')
        ->assertSet('ubahan.7:0.jenis_kelamin', 'Perempuan')
        // Yang sudah tersimpan sendiri tidak ikut disentuh.
        ->assertSet('ubahan', fn ($u) => ! array_key_exists('7:1', $u));
});

test('tombol ambil menolak kalau tidak ada yang bisa diambil', function () {
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('ambilKelaminDariKesehatan')
        ->assertDispatched('toast-error');
});

test('nama yang juga terdaftar di rombongan lain ditandai di kepingannya', function () {
    config()->set('uji.pbg.keadaan', ['peserta' => [
        orangPembagian('7:0', 'Budi Santoso', [
            'jenis_kelamin' => 'Laki-laki', 'juga_di' => '11 – 13 Des 2026',
        ]),
    ]]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSee('pbg-ganda')
        ->assertSee('juga ada di rombongan 11 – 13 Des 2026', false);
});

/*
|--------------------------------------------------------------------------
| Bilah "sedang dipegang" di dasar layar
|--------------------------------------------------------------------------
|
| Lencana nama yang dipegang dulu HANYA ada di kepala kartu daftar peserta.
| Itu cukup di layar ≥1200px, tempat daftar nama dan petak kursinya
| bersebelahan. Di bawah lebar itu kartu k-5/k-7 melebar penuh (dasbor-gaya:
| .k-5, .k-7 → span 12), jadi daftarnya bertumpuk DI ATAS petaknya dan
| lencananya tergulir keluar layar tepat saat admin mengetuk kursi — di
| tablet, alat yang justru dipakai sambil berdiri. Papan kamar bahkan di layar
| lebar pun ada jauh di bawah petak bus.
*/

test('nama yang sedang dipegang muncul di bilah tempel, bukan cuma di kepala kartu', function () {
    /*
     | Diperiksa lewat MARKUP bilahnya, bukan lewat kalimat "sedang dipegang":
     | kalimat itu juga tercetak di atribut title tiap kursi dan kamar ("Ketuk
     | untuk menaruh yang sedang dipegang di kamar 201"), jadi memeriksanya
     | akan hijau walau bilahnya tidak pernah terbentuk.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->html();

    expect($html)->toMatch('/<div class="pbg-pegang-bilah">/');
    expect($html)->toContain('Budi</strong> sedang dipegang');
});

test('bilahnya menyebut tempat orang itu SEKARANG, supaya yang akan dikosongkan terlihat', function () {
    /*
     | Ketukan berikutnya memindahkannya dari situ. Admin yang tidak melihat
     | asalnya tidak tahu kursi mana yang akan ia tinggalkan kosong — dan
     | kursi kosong yang tak disengaja baru ketahuan saat bus berjalan.
     */
    config()->set('uji.pbg.keadaan', ['peserta' => [
        orangPembagian('7:0', 'Budi', [
            'jenis_kelamin' => 'Laki-laki', 'bus' => 'Bus 1', 'kursi' => '1', 'kamar' => '201',
        ]),
    ]]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->assertSee('Sekarang di Bus 1 kursi 1 · kamar 201');
});

test('tombol Lepas di bilah itu melepas pilihannya', function () {
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->assertSet('terpilih', '7:0')
        ->call('lepaskan')
        ->assertSet('terpilih', '')
        ->html();

    expect($html)->not->toMatch('/<div class="pbg-pegang-bilah">/');
});

test('tanpa orang yang dipegang dan tanpa ubahan, tidak ada bilah tempel sama sekali', function () {
    // Bilah yang selalu ada berhenti berarti "ada sesuatu yang berlangsung".
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertDontSee('BELUM tersimpan')
        ->html();

    expect($html)->not->toMatch('/<div class="pbg-pegang-bilah">/');
    expect($html)->not->toMatch('/class="dsb pbg-layar[^"]*is-dua-bilah/');
});

test('memegang orang sambil ada ubahan menyisakan ruang untuk DUA bilah', function () {
    /*
     | Dengan padding 86px — ruang untuk satu bilah — baris terakhir papan
     | kamar tertutup justru saat admin sedang menempatkan orang ke sana.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->call('tempatkanKursi', 'Bus 1', '3')
        ->call('pilih', '7:1')
        ->assertSee('BELUM tersimpan')
        ->html();

    expect($html)->toMatch('/class="dsb pbg-layar[^"]*is-dua-bilah/');
    expect($html)->toMatch('/<div class="pbg-pegang-bilah">/');
});

test('tombol perbuatan berdiri sebagai kartunya sendiri, bukan di dalam kepala', function () {
    /*
     | Permintaan pemilik proyek, sambil menunjuk layar Detail Pendaftaran
     | sebagai contohnya: tombolnya dibuatkan kartu sendiri.
     |
     | Sederet tombol yang berdiri DI DALAM kepala membuat dua hal berbeda
     | jenis berbagi satu kotak — kepala menjawab "ini layar apa", tombol
     | menjawab "apa yang bisa saya lakukan". Dan karena kepala layar ini
     | bergradien berhias bulatan, tombolnya berakhir menumpang di atas
     | hiasan dengan lebar menganga di kanannya.
     |
     | Aturannya SATU dengan layar Detail Pendaftaran (.orcha-bilah di
     | partials/gaya), bukan salinan kedua yang akan berbeda diam-diam.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)->toContain('dsb-kartu orcha-bilah')
        ->toContain('class="orcha-bilah-isi"');

    /*
     | Dan kepalanya tidak lagi memuat deret tombol itu.
     |
     | Dipotong dari MARKAHNYA (<header class="dsb-hero">), bukan dari
     | penyebutan pertama "dsb-hero": penyebutan pertama ada di dalam <style>,
     | dan aturan di sana memang menyebut .dsb-hero-aksi — penjaga yang
     | menuduh gaya, bukan markah.
     */
    $awalKepala = strpos($html, '<header class="dsb-hero">');
    $kepala = substr($html, $awalKepala, strpos($html, 'dsb-kartu orcha-bilah') - $awalKepala);

    expect($kepala)->not->toContain('dsb-hero-aksi')
        ->and($kepala)->not->toContain('Cetak Denah Kursi');
});

test('lima tombolnya sama lebar: jumlah kolom yang habis membagi lima, bukan tiga', function () {
    /*
     | Pita bawaan bilah disusun untuk ENAM tombol (layar Detail
     | Pendaftaran): dua atau tiga sebaris, keduanya habis membagi enam.
     | Layar ini punya LIMA, dan di kisi bertiga ia jatuh 3 + 2 — dua tombol
     | baris kedua melar jadi 620px sementara baris pertama 411px. Itu
     | keluhan "ukuran button nya tidak sama", cuma di layar lain.
     |
     | Lima hanya habis dibagi lima dan satu. Ambang 54rem-nya DIUKUR:
     | "Daftar Pendaftaran" mulai meluber keluar tombolnya pada lebar 153px
     | dan masih utuh pada 161px — dan karena .dsb-tombol memakai
     | white-space: nowrap, luberan itu tidak terlihat dari tingginya.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        ->toContain('@container bilah-aksi (min-width: 54rem)')
        ->toMatch('/:has\(> :nth-child\(5\):last-child\) > \.dsb-tombol,[^{]*\{\s*flex: 1 1 calc\(20% - 7px\)/')
        ->toContain('@container bilah-aksi (max-width: 53.98rem)');
});

test('angka ringkas memakai bentuk Pesanan Toko: kelompok berkepala, bukan deret telanjang', function () {
    /*
     | Permintaan pemilik proyek: "buatkan seperti yang ada di pemesanan toko".
     |
     | Dan bungkus .pt-grup itu BUKAN hiasan. Di bawah 768px komponen
     | bersamanya (.pt-kartu-deret) sengaja jadi pita geser, dan penanda
     | "masih ada lagi" — kabut tipis di tepi kanan — digambar oleh
     | .pt-grup::after. Layar ini dulu memakai deretnya tanpa bungkusnya,
     | jadi penandanya tidak pernah ada: dari enam ubin hanya tiga setengah
     | yang terlihat di 390px, terpotong rata di tepi kartu dan terbaca
     | sebagai "memang cuma segitu".
     |
     | Cacat itu sudah dicatat di kartu-tab-gaya ("tiap layar yang memakai
     | deret ini punya cacat yang sama"), dan layar inilah yang mengulanginya.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        ->toContain('<div class="pt-grup-deret">')
        ->toContain('<nav class="pt-grup" aria-label="Angka ringkas rombongan">')
        ->toContain('class="pt-grup-judul"')
        ->toMatch('/pt-grup-kepala.*?Angka Ringkas/s')
        // Deret angkanya memang di dalam bungkus itu.
        ->toMatch('/pt-grup-kepala.*?pt-kartu-deret pbg-angka-deret/s');
});

test('tiga kartu langkah: tiga kolom atau satu, tidak pernah 2 + 1', function () {
    /*
     | auto-fit menghitung kolom dari lebar, dan pada kartu selebar ~690–800px
     | ia memberi DUA: langkah ketiga duduk sendirian dengan satu petak kosong
     | di sebelahnya. Tiga hanya habis dibagi tiga dan satu.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        ->toMatch('/\.pbg-langkah\s*\{[^}]*grid-template-columns:\s*repeat\(3, minmax\(0, 1fr\)\)/')
        ->toContain('@container langkah-pembagian (max-width: 48rem)')
        ->not->toMatch('/\.pbg-langkah\s*\{[^}]*auto-fit/');
});

test('tombol Bagi Otomatis mengisi barisnya, dan ketiganya sama lebar', function () {
    /*
     | Terukur sebelum diperbaiki: ketiga tombol selebar tulisannya dan
     | centang "Timpa" ditambat ke kanan (ms-auto), jadi di antara keduanya
     | menganga 733px pada 1600px — petak kosong terlebar di layar ini, tepat
     | di kartu yang paling sering dipakai.
     |
     | Basis flex-nya SAMA, bukan sekadar flex-grow: flex-grow membagi SISA
     | ruang rata, bukan lebarnya, jadi tombol bertulisan panjang tetap lebih
     | lebar daripada tetangganya — keluhan "ukuran button nya tidak sama"
     | yang sudah muncul dua kali di layar lain.
     |
     | Sesudahnya: jurangnya 8px (yaitu gap-nya sendiri) dan beda lebar
     | antartombol 0, di sembilan lebar.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        ->toContain('<div class="pbg-bagi-bilah">')
        ->toMatch('/\.pbg-bagi-bilah > \.dsb-tombol\s*\{[^}]*flex:\s*1 1 11rem/')
        ->toMatch('/\.pbg-bagi-timpa\s*\{[^}]*margin-left:\s*auto/')
        // Penambat lama di markah tidak boleh kembali.
        ->not->toContain('d-inline-flex align-items-center gap-2 ms-auto');
});

test('kartu armada dan kartu riwayat BERTUMPUK, bukan berdampingan', function () {
    /*
     | Dua kali salah di tempat yang sama, dan ini rekamannya.
     |
     | Keduanya pernah jadi dua kartu k-6 dalam satu rak. Isinya terlalu
     | timpang: kartu armada setinggi kepala ditambah sebaris keping (terukur
     | 156px), kartu riwayat 426px pada empat baris. Dua kartu bersebelahan
     | cuma punya dua akhir dan keduanya buruk — diregangkan sama tinggi, yang
     | pendek dapat 302px petak PUTIH di dalam badannya; dibiarkan setinggi
     | isinya, yang pendek dapat 270px petak LATAR di bawahnya. Perbaikan
     | pertama memindahkan petaknya dari dalam kartu ke luar kartu, lalu
     | pemilik proyek menunjuknya lagi.
     |
     | Bertumpuk tidak punya petak itu sama sekali: terukur 0 di 1100, 1280,
     | 1366, dan 1600.
     */
    config()->set('uji.pbg.keadaan', keadaanPembagian([
        'riwayat' => [[
            'urutan' => 1, 'sebab' => 'diatur tangan', 'pada' => '2026-12-13 22:10:00',
            'sudah_kursi' => 6, 'sudah_kamar' => 0, 'oleh' => 'Asthana',
        ]],
    ]));

    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        // Keduanya selebar penuh; tidak ada lagi sepasang k-6 di rak ini.
        ->toContain('Kendaraan &amp; Kamar yang Disiapkan')
        ->toContain('Kembalikan ke Pembagian Sebelumnya')
        ->not->toContain('pbg-rak-setara')
        // Baris riwayat berbasis lentur: baris terakhir pun melar menutup
        // sisanya, jadi tidak ada ekor yang menganga di dalam kartunya.
        ->toMatch('/\.pbg-riwayat\s*\{[^}]*flex-wrap:\s*wrap/')
        ->toMatch('/\.pbg-riwayat-baris\s*\{[^}]*flex:\s*1 1 19rem/')
        ->not->toMatch('/\.pbg-riwayat\s*\{[^}]*flex-direction:\s*column/');
});

test('badan kartu armada menyebut kamar walau belum ada satu pun', function () {
    /*
     | Bentuk lamanya cuma merangkai keping yang ADA. Rombongan yang busnya
     | sudah didaftarkan tetapi kamarnya belum melihat satu keping bus lalu
     | ekor kosong selebar kartu — dan tidak ada apa pun di badan kartu yang
     | membedakan "kamarnya memang belum didaftarkan" dari "kamarnya gagal
     | tampil".
     |
     | Dua kelompok yang SELALU disebut — walau yang satu kosong — menjawab
     | pertanyaan itu. Bentuk tata letaknya sudah berubah dua kali sejak uji
     | ini ditulis (berdampingan → bertumpuk); yang dijaga di SINI cuma
     | "kamarnya tetap disebut", lebarnya dijaga ujinya sendiri.
     */
    config()->set('uji.pbg.keadaan', keadaanPembagian(['kamar' => []]));

    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        ->toContain('class="pbg-fasil-grup"')
        ->toContain('>Kendaraan</span>')
        ->toContain('>Kamar</span>')
        ->toContain('papan kamarnya belum bisa diisi');
});

test('centang Timpa berbentuk sama dengan tombol di sebelahnya, dan menyalanya terlihat', function () {
    /*
     | Sebagai tulisan telanjang ia jadi satu-satunya benda di barisnya yang
     | tanpa bingkai dan tanpa tinggi yang sama: tiga pil besar lalu sepotong
     | teks, dan teks itu terbaca sebagai sisa yang lupa dirapikan — bukan
     | sebagai pilihan yang bisa ditekan.
     |
     | Tingginya 44px, disalin dari .dsb-tombol dan bukan ditebak, supaya
     | tetap sejajar kalau tombolnya berubah tinggi suatu hari. Terukur di
     | sembilan lebar: beda tinggi antaranggota baris 0, sisa kanan 0.
     |
     | Keadaan TERCENTANG diberi tint: tanpa itu satu-satunya penanda bahwa
     | ia menyala adalah kotak 16px — dan pilihan yang akibatnya MENIMPA
     | pekerjaan tangan orang tidak boleh bergantung pada tanda sekecil itu.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        ->toMatch('/\.pbg-bagi-timpa\s*\{[^}]*height:\s*44px/')
        ->toMatch('/\.pbg-bagi-timpa\s*\{[^}]*border:\s*1px solid var\(--dsb-tepi\)/')
        ->toMatch('/\.pbg-bagi-timpa:has\(input:checked\)\s*\{[^}]*background:\s*#faf5ff/');
});

test('tiap peringatan menyebut JENISnya, dan jumlahnya disebut di kepala kartu', function () {
    /*
     | Terukur sebelum diperbaiki: satu kalimat pendek selebar kartu
     | menyisakan 772px kosong di kanannya pada 1600px — kartu "Perlu
     | Diperiksa" jadi kartu paling lapang di layar yang justru paling
     | mendesak dibaca.
     |
     | Yang mengisinya BUKAN hiasan, melainkan keterangan yang datanya memang
     | sudah ada dan selama ini tersembunyi di dalam kalimat. Ketiga jenis
     | peringatan ini menuntut tindakan yang BERBEDA — yang satu dipindah,
     | yang satu diisi datanya, yang satu salah ketik kursi — dan admin yang
     | membaca sepuluh baris kuning perlu bisa memilah tanpa membaca
     | kalimatnya satu per satu.
     |
     | Jumlahnya naik ke kepala kartu: pada rombongan besar daftarnya
     | diringkas jadi satu baris lipat, dan tanpa angka di kepala tidak ada
     | tempat lain yang menyebutkan skalanya.
     */
    config()->set('uji.pbg.keadaan', ['peserta' => [
        orangPembagian('7:0', 'Budi', ['jenis_kelamin' => 'Laki-laki', 'kamar' => '201']),
        orangPembagian('7:1', 'Siti', ['jenis_kelamin' => 'Perempuan', 'kamar' => '201']),
    ]]);

    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        ->toContain('1 perlu diperiksa')
        ->toContain('class="pbg-awas-jenis"')
        ->toContain('Kamar campur')
        ->toContain('class="pbg-awas-pesan"');
});

test('peringatan berbagi baris di kartu lebar, bukan satu per baris selebar kartu', function () {
    /*
     | Dengan basis lentur, dua peringatan berbagi baris dan yang ganjil melar
     | menutup sisanya — jadi tidak pernah ada petak yang menganga. Terukur
     | pada tiga peringatan di 1600px: ekor kosong tiap kalimat 56/18/28px,
     | dari sebelumnya satu kalimat dengan ekor 772px.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        ->toMatch('/\.pbg-awas\s*\{[^}]*flex-direction:\s*row/')
        ->toMatch('/\.pbg-awas > \*\s*\{[^}]*flex:\s*1 1 28rem/')
        // Bentuk lamanya satu kolom — tiap peringatan selebar kartu.
        ->not->toMatch('/\.pbg-awas\s*\{[^}]*flex-direction:\s*column/');
});

test('tombol tambah baris selebar barisnya, dan kaki kartu armada menjelaskan apa yang dibuang', function () {
    /*
     | Kartu armada yang TERBUKA punya satu petak yang jauh lebih besar dari
     | yang lain: tombol "Tambah kendaraan" sebagai pil kecil di ujung kiri
     | menyisakan 1302px kosong di kanannya pada 1600px — terukur sebagai
     | sisa lebar di kanan kotak tombolnya, sementara tiap baris lain di
     | badan kartu menyisakan 22px (padding badannya sendiri).
     |
     | Selebar baris dan bergaris putus-putus, tombolnya sekaligus
     | menggambarkan apa yang akan terjadi: satu baris baru muncul di situ,
     | tepat di bawah yang sudah ada.
     |
     | Tombol simpan yang tadinya berbagi baris dengan "Tambah satu kamar"
     | jadi sendirian, maka ia pindah ke kaki yang MENJELASKAN. Kalimatnya
     | bukan pengisi: simpanFasilitas() memang MEMBUANG baris yang namanya
     | kosong atau jumlahnya nol (filter di aksinya), dan sebelum ini tidak
     | ada satu pun tempat di layar yang mengatakannya.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->set('bukaFasilitas', true)
        ->html();

    expect($html)
        ->toContain('class="pbg-tambah-baris"')
        ->toMatch('/\.pbg-tambah-baris\s*\{[^}]*width:\s*100%/')
        ->toMatch('/\.pbg-tambah-baris\s*\{[^}]*border:\s*1px dashed/')
        // Bentuk pil lamanya tidak boleh kembali untuk kedua tombol tambah ini.
        ->not->toMatch('/dsb-tombol[^"]*"[^>]*wire:click="tambahKendaraan"/')
        ->not->toMatch('/dsb-tombol[^"]*"[^>]*wire:click="tambahKamar"/')
        ->toContain('class="pbg-fasil-kaki"')
        ->toContain('tidak ikut tersimpan')
        ->toMatch('/\.pbg-fasil-kaki-teks\s*\{[^}]*flex:\s*1 1 260px/');
});

test('daftar nama mengisi kartunya, dan tiap nama selebar baris penuh', function () {
    /*
     | Rak dasbor meregangkan kartu yang bersebelahan. Petak 44 kursi setinggi
     | ~860px sementara daftar namanya dipatok max-height: 340px — terukur
     | 530px petak putih di dasar kartu nama pada 1280px, 574px pada 1600px.
     |
     | Angka 340px itu yang keliru di sini: ia menahan daftar yang seharusnya
     | sepanjang kartunya. Rombongan 40 orang tetap menggulir, tetapi di dalam
     | ruang setinggi kartu — bukan di jendela sepertiga kartu dengan dua
     | pertiga sisanya kosong.
     |
     | Hanya di >=1200px, lebar tempat kedua kartu benar-benar bersebelahan.
     | Di bawah itu keduanya bertumpuk, dan daftar tanpa batas akan mendorong
     | petak kursinya satu layar penuh ke bawah — persis jarak dua ketukan
     | yang susunan ini dibuat untuk menghapus.
     |
     | Namanya juga dibuat selebar baris: sebagai keping yang menyusut
     | mengikuti panjang namanya, tepi kanan daftarnya compang-camping dan
     | sasaran ketuknya berubah-ubah per baris — padahal ketukan itu yang
     | dipakai berulang-ulang di layar ini.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        ->toContain('dsb-kartu k-5 pbg-kartu-peserta')
        ->toMatch('/@media \(min-width: 1200px\)\s*\{[^@]*\.pbg-kartu-peserta \.pbg-orang-deret\s*\{[^}]*max-height:\s*none/')
        ->toMatch('/\.pbg-kartu-peserta \.pbg-orang\s*\{[^}]*width:\s*100%/')
        // Batas 340px tetap berlaku di lebar sempit, tempat kartunya bertumpuk.
        ->toMatch('/\.pbg-orang-deret\s*\{[^}]*max-height:\s*340px/');
});

test('kursi melar mengisi kartunya dengan lantai 84px, dan petaknya terpusat', function () {
    /*
     | Pada lebar tetap 84px, petak bus 2-2 cuma memakai ~400px dari kartu
     | selebar 878px — terukur 460px kosong di kanan petak pada 1600px.
     |
     | Lantainya tetap 84px dan itu bukan angka bebas: di bawahnya nama
     | peserta terpotong di huruf kedelapan, dan dua orang yang nama depannya
     | sama tidak bisa dibedakan dari petak. Jadi di kartu sempit petaknya
     | tetap bergulir, tidak diperas.
     |
     | Atapnya 132px. Tanpa atap, kursi jadi ~196px sementara tingginya tetap
     | 54px — ubin 3,6:1 yang lebih mirip baris tabel daripada kursi bus.
     |
     | Sisa sesudah atap dibagi rata kiri-kanan. Memberikannya ke LORONG sudah
     | dicoba dan terpotret: lorongnya menyerap ~340px dan petaknya terbaca
     | sebagai dua bus berdampingan, bukan satu bus berlorong.
     |
     | Lebar ubinnya juga dilepas. Dikunci 84px, ubinnya mengambang di tengah
     | lajur 132px dan jaraknya jadi tidak rata — juga terpotret.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        ->toContain('minmax(var(--pbg-kursi-w), var(--pbg-kursi-maks))')
        ->toMatch('/--pbg-kursi-w:\s*84px/')
        ->toMatch('/\.pbg-petak\s*\{\s*--pbg-kursi-maks:\s*132px/')
        ->toMatch('/@media \(min-width: 1200px\)\s*\{\s*\.pbg-petak\s*\{[^}]*justify-content:\s*center/')
        ->toMatch('/\.pbg-kursi\s*\{[^}]*width:\s*auto/')
        // Lorongnya TIDAK ikut melar — bentuk yang sudah dicoba dan ditolak.
        ->not->toContain('minmax(var(--pbg-lorong-w)');
});

test('seret nama ke kursi menempatkannya tanpa dipilih lebih dulu', function () {
    /*
     | Seret & lepas adalah PENAMBAH di atas ketuk-lalu-ketuk, bukan
     | penggantinya — lihat uji "ketuk tetap jalan" di bawah.
     */
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('seretKeKursi', '7:0', 'Bus 1', '3')
        ->assertSet('ubahan.7:0.bus', 'Bus 1')
        ->assertSet('ubahan.7:0.kursi', '3')
        ->assertSet('terpilih', '');
});

test('menyeret nama yang SEDANG dipegang tetap berhasil', function () {
    /*
     | Inilah sebabnya seretKeKursi() ada dan peramban tidak cukup memanggil
     | pilih() lalu tempatkanKursi(): pilih() MENIHILKAN pilihan kalau kunci
     | yang sama dikirim dua kali. Menyeret nama yang kebetulan sedang
     | dipegang akan melepaskannya lebih dulu, lalu tempatkanKursi() menolak
     | dengan "pilih dulu namanya" — dua ketukan yang benar jadi satu seretan
     | yang gagal, dan gagalnya cuma terjadi pada nama yang sedang dipegang,
     | jadi ia akan terbaca sebagai "kadang-kadang tidak jalan".
     */
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('pilih', '7:0')
        ->assertSet('terpilih', '7:0')
        ->call('seretKeKursi', '7:0', 'Bus 1', '4')
        ->assertSet('ubahan.7:0.kursi', '4');
});

test('seret ke kursi berpenghuni MENUKAR, sama seperti ketuk', function () {
    /*
     | Aturannya tidak disalin ke seretKeKursi(); ia mendelegasikan ke
     | tempatkanKursi(). Uji ini yang membuktikan delegasinya benar-benar
     | terjadi — kalau suatu hari aturannya disalin lalu salah satu salinannya
     | berubah, di sinilah ketahuannya.
     */
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('seretKeKursi', '7:0', 'Bus 1', '3')
        ->call('seretKeKursi', '7:1', 'Bus 1', '3')
        // Yang digeser mengambil kursi ASAL penyeretnya, bukan tergusur
        // keluar: 7:1 belum punya kursi, jadi 7:0 jadi tanpa kursi.
        ->assertSet('ubahan.7:1.kursi', '3')
        ->assertSet('ubahan.7:0.kursi', null);
});

test('seret dengan kunci dari luar rombongan ini DITOLAK', function () {
    /*
     | Wewenangnya memang tidak bertambah — peramban sudah bisa mengirim
     | pilih() dengan kunci apa pun. Tetapi jalur baru tidak boleh lebih
     | longgar daripada yang lama, dan muatan Livewire bisa dikirim tanpa
     | pernah menyentuh satu pun elemen yang bisa diseret.
     */
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->call('seretKeKursi', '999:0', 'Bus 1', '3')
        ->assertSet('ubahan', [])
        ->assertSet('terpilih', '');
});

test('seret TIDAK menggantikan ketuk, dan petunjuknya hanya untuk yang bertetikus', function () {
    /*
     | Seret & lepas HTML5 tidak jalan di layar sentuh sama sekali, sementara
     | layar ini justru dipakai di tablet. Kalau seret menggantikan ketuk,
     | fiturnya hilang persis di perangkat yang paling sering memakainya.
     |
     | Petunjuknya pun disembunyikan di perangkat tanpa tetikus: menjanjikan
     | "seret namanya ke sana" kepada pengguna tablet berarti menjanjikan
     | sesuatu yang tidak akan terjadi apa pun yang ia coba.
     */
    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->html();

    expect($html)
        // Jalur ketuk yang lama, utuh.
        ->toContain('wire:click="pilih(')
        ->toContain('wire:click="tempatkanKursi(')
        ->toContain('wire:click="tempatkanKamar(')
        // Jalur seret, sebagai tambahan.
        ->toContain('draggable="true"')
        ->toContain('seretKeKursi(window.pbgSeret')
        ->toContain('seretKeKamar(window.pbgSeret')
        // Petunjuknya bersyarat tetikus.
        ->toContain('class="pbg-petunjuk-seret"')
        ->toMatch('/\.pbg-petunjuk-seret\s*\{\s*display:\s*none/')
        ->toMatch('/@media \(hover: hover\) and \(pointer: fine\)\s*\{\s*\.pbg-petunjuk-seret\s*\{\s*display:\s*inline/');
});

test('deret kamar yang dibuat tetapi BELUM disimpan tidak boleh terbaca sebagai tersimpan', function () {
    config()->set('uji.pbg.keadaan', keadaanPembagian(['kamar' => []]));

    /*
     | Cacat yang dilaporkan pemilik proyek: "sudah di setting dan sudah di
     | simpan lalu di refresh kenapa jadi 0".
     |
     | Orcha-nya sendiri benar — dibuktikan di ApiPembagianRombonganTest:
     | sepuluh kamar tersimpan dan terbaca ulang. Yang berbohong layarnya.
     |
     | "Buat deretnya" hanya mengisi $this->kamar di layar. Kalau panelnya
     | ditutup lewat tombol Tutup — bukan lewat Simpan — kepala kartu tetap
     | berbunyi "10 kamar (20 tempat tidur)" dan sepuluh kepingnya tetap
     | terlihat, karena keduanya menggambar keadaan LAYAR, bukan keadaan yang
     | tersimpan. Tidak ada satu pun tanda yang membedakan keduanya, jadi
     | satu-satunya cara admin mengetahuinya adalah dengan memuat ulang —
     | dan saat itu pekerjaannya sudah hilang.
     */
    $layar = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->set('bukaFasilitas', true)
        ->set('deretAwal', '201')
        ->set('deretJumlah', 10)
        ->set('deretKapasitas', 2)
        ->call('tambahDeretKamar');

    // Sepuluh kamar ada DI LAYAR...
    expect($layar->get('kamar'))->toHaveCount(10);

    // ...tetapi tidak satu pun terkirim ke Orcha.
    expect($layar->get('data')['kamar'] ?? [])->not->toHaveCount(10);

    $html = $layar->set('bukaFasilitas', false)->html();

    /*
     | Penandanya diperiksa lewat kelas MILIK kartu ini, bukan lewat frasa
     | "belum tersimpan" telanjang: frasa itu sudah dipakai bilah peserta di
     | halaman yang sama, jadi penjaganya akan lulus hampa — ia lulus bahkan
     | ketika kartu armadanya diam sama sekali. Sudah terjadi sekali pada
     | percobaan pertama uji ini.
     |
     | Namanya pun dipilih yang TIDAK menjadi awalan kelas lain: percobaan
     | kedua memakai "pbg-fasil-belum", dan itu cocok dengan .pbg-fasil-belum
     | yang sudah ada di lembar gayanya — lulus lagi tanpa penandanya ada.
     |
     | Percobaan KETIGA memakai nama kelasnya sendiri, dan itu pun lulus hampa:
     | gaya layar ini ditulis INLINE di bladenya (public/build tidak ikut
     | deploy), jadi ".pbg-fasil-awas-simpan {" selalu ada di HTML-nya walau
     | bilahnya tidak pernah digambar. Yang diperiksa sekarang kalimatnya —
     | kalimat itu hanya ada di markup bilahnya.
     */
    expect($html)
        ->toContain('Angka dan daftar di kartu ini baru ada di layar')
        ->toContain('10 kamar yang baru dibuat belum tersimpan');
});

test('jumlah di peringatan dihitung PER BARIS, bukan dari selisih jumlahnya', function () {
    /*
     | Kenapa diuji: perhitungan pertama memakai count(layar) - count(tersimpan).
     | Keadaan di bawah membuktikan itu menyebut angka yang salah — dua kamar
     | lama dibuang dan tiga kamar baru dibuat, selisihnya 1, dan kalimatnya
     | akan berbunyi "1 kamar yang baru dibuat". Peringatan yang menyebut angka
     | salah lebih berbahaya daripada yang tidak menyebut angka: ia terdengar
     | pasti, jadi admin memakainya untuk memutuskan perlu menyimpan atau tidak.
     */
    config()->set('uji.pbg.keadaan', keadaanPembagian([
        'kamar' => [
            ['nama' => '201', 'kapasitas' => 2],
            ['nama' => '202', 'kapasitas' => 2],
        ],
    ]));

    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->set('kamar', [
            ['nama' => '301', 'kapasitas' => 3],
            ['nama' => '302', 'kapasitas' => 3],
            ['nama' => '303', 'kapasitas' => 3],
        ])
        ->set('kendaraan', [
            ['nama' => 'Bus 1', 'tata' => '2-2', 'jumlah_kursi' => 8],
            ['nama' => 'Elf', 'tata' => '2-1', 'jumlah_kursi' => 15],
        ])
        ->html();

    expect($html)
        ->toContain('3 kamar yang baru dibuat belum tersimpan')
        ->toContain('2 kamar yang dibuang belum tersimpan')
        ->not->toContain('1 kamar yang baru dibuat');

    /*
     | Dua beda sekaligus harus terbaca sebagai DUA butir, bukan satu kalimat
     | yang disambung. Bentuk pertama menyambungnya dengan "&middot;" di dalam
     | {{ }} — dan Blade meng-escape-nya, jadi yang tercetak di tengah kalimat
     | adalah "&middot;" mentah. Ketujuh angka alat ukur tidak menyentuh itu
     | sama sekali; ketahuannya dari melihat tangkapannya.
     */
    expect($html)
        ->toContain('1 kendaraan yang baru dibuat belum tersimpan')
        ->not->toContain('&amp;middot;');
});

test('peringatan HILANG setelah disimpan, dan baris bernama kosong tidak menahannya', function () {
    /*
     | Kenapa diuji: peringatan yang tidak bisa hilang mengajari orang untuk
     | mengabaikannya. Dua jalan membuatnya tersangkut, keduanya nyata di layar
     | ini: (1) pembandingnya memakai aturan sendiri, sehingga baris bernama
     | kosong — yang SELALU dibuang sebelum dikirim — terbaca sebagai beda
     | selamanya; (2) $this->data tidak ikut diperbarui sesudah simpan.
     */
    config()->set('uji.pbg.keadaan', keadaanPembagian());

    $layar = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->set('bukaFasilitas', true)
        ->call('tambahKamar')                       // baris kosong, tidak akan terkirim
        ->call('simpanFasilitas')
        ->set('bukaFasilitas', false);

    // Kalimatnya, bukan nama kelasnya: kelasnya selalu ada di <style> inline.
    expect($layar->html())->not->toContain('Angka dan daftar di kartu ini baru ada di layar');
});

/*
 |--------------------------------------------------------------------------
 | Blok kamar: keterangannya tidak boleh hilang saat halaman dimuat ulang
 |--------------------------------------------------------------------------
 |
 | Keluhan pemilik proyek: "pembagian kamar masih hilang saat di refresh jadi
 | di sembunyikan sehingga admin repot harus menulis mulai kamar berapa dan
 | yang sudah ke bagi mana dll. padahal jika ada admin baru otomatis akan
 | membingungkan."
 |
 | Yang hilang bukan kamarnya — kamarnya tersimpan di Orcha. Yang hilang
 | KETERANGANNYA: isian "mulai kamar berapa" dikosongkan sesudah dipakai, jadi
 | lima belas baris bernomor berdiri tanpa satu kalimat pun yang menyebut itu
 | blok apa, dan admin berikutnya harus menyusunnya kembali di kepalanya.
 */

test('isian deret TIDAK dikosongkan sesudah dipakai, melainkan mengikuti kamarnya', function () {
    /*
     | Sebelum ini `tambahDeretKamar()` menutup dengan `$this->deretAwal = ''`.
     | Akibatnya persis keluhan di atas: begitu tombolnya ditekan, satu-satunya
     | tempat yang menyebut "blok 201" jadi kosong.
     |
     | Yang diuji bukan "isiannya masih terisi" — itu akan lulus hampa, karena
     | nilainya memang baru saja DIKETIK oleh uji ini sendiri. Yang diuji
     | isiannya DITURUNKAN ULANG dari kamar yang ada sekarang: diketik "mulai
     | 203, 2 kamar", hasilnya 201..204, dan isiannya harus berbunyi 201 dan 4
     | — angka yang tidak pernah diketik siapa pun.
     */
    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        // Bawaan fixture: 201 dan 202, isi 2.
        ->set('deretAwal', '203')
        ->set('deretJumlah', 2)
        ->set('deretKapasitas', 2)
        ->call('tambahDeretKamar')
        ->assertSet('deretAwal', '201')
        ->assertSet('deretJumlah', 4)
        ->assertSet('deretKapasitas', 2);
});

test('blok kamar terbaca ulang saat layar dimuat, bukan hanya sesudah tombolnya ditekan', function () {
    /*
     | Inilah bagian yang menjawab "admin baru akan kebingungan": ia tidak
     | pernah menekan tombolnya sama sekali — ia hanya membuka halamannya.
     */
    config()->set('uji.pbg.keadaan', ['kamar' => [
        ['nama' => '401', 'kapasitas' => 4],
        ['nama' => '402', 'kapasitas' => 4],
        ['nama' => '403', 'kapasitas' => 4],
    ]]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->assertSet('deretAwal', '401')
        ->assertSet('deretJumlah', 3)
        ->assertSet('deretKapasitas', 4)
        ->assertSee('401')
        ->assertSee('403');
});

test('keterangan bloknya DIAM kalau kamarnya memang bukan deret', function () {
    /*
     | "Melati", "Kenanga", "Anggrek" memang bukan blok bernomor. Mengarang
     | keterangan blok untuknya lebih buruk daripada tidak berkata apa-apa —
     | kalimat yang salah dipercaya, ketiadaan kalimat tidak.
     |
     | Lompatan nomor diuji di sini juga: 201, 202, 205 BUKAN "201 sampai 205".
     | Menyebutnya begitu membuat admin mengira dua kamar yang tidak ada sedang
     | menunggu diisi.
     */
    $layar = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11]);

    $komponen = $layar->instance();

    $komponen->kamar = [
        ['nama' => 'Melati', 'kapasitas' => 2],
        ['nama' => 'Kenanga', 'kapasitas' => 2],
    ];
    expect($komponen->blokKamar())->toBeNull();

    $komponen->kamar = [
        ['nama' => '201', 'kapasitas' => 2],
        ['nama' => '202', 'kapasitas' => 2],
        ['nama' => '205', 'kapasitas' => 2],
    ];
    expect($komponen->blokKamar())->toBeNull();

    // Kapasitas campur tidak bisa disebut "isi per kamar" dengan satu angka.
    $komponen->kamar = [
        ['nama' => '201', 'kapasitas' => 2],
        ['nama' => '202', 'kapasitas' => 4],
    ];
    expect($komponen->blokKamar())->toBeNull();

    // "7" bersama "07" bukan deret yang sama walau angkanya berurutan.
    $komponen->kamar = [
        ['nama' => '07', 'kapasitas' => 2],
        ['nama' => '8', 'kapasitas' => 2],
    ];
    expect($komponen->blokKamar())->toBeNull();

    // Dan yang MEMANG blok tetap terbaca, supaya penjaga di atas tidak lulus
    // hampa hanya karena blokKamar() selalu null.
    $komponen->kamar = [
        ['nama' => 'A-07', 'kapasitas' => 2],
        ['nama' => 'A-08', 'kapasitas' => 2],
        ['nama' => 'A-09', 'kapasitas' => 2],
    ];
    expect($komponen->blokKamar())->toMatchArray([
        'awal' => 'A-07', 'akhir' => 'A-09', 'jumlah' => 3, 'kapasitas' => 2,
    ]);
});

test('"yang sudah kebagi mana" terjawab di panel Atur, termasuk yang BELUM disimpan', function () {
    /*
     | Dihitung dari peserta() dan bukan dari data['peserta'], supaya kamar
     | yang baru saja diisi tidak terbaca masih kosong. Kamar yang terbaca
     | kosong padahal sudah diisi adalah kamar yang diisi orang kedua.
     */
    config()->set('uji.pbg.keadaan', [
        'kamar' => [['nama' => '201', 'kapasitas' => 2], ['nama' => '202', 'kapasitas' => 2]],
        'peserta' => [
            orangPembagian('7:0', 'Budi', ['jenis_kelamin' => 'Laki-laki', 'kamar' => '201']),
            orangPembagian('7:1', 'Siti', ['jenis_kelamin' => 'Perempuan']),
        ],
    ]);

    $layar = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11]);

    expect($layar->instance()->isiKamar())->toBe(['201' => 1]);

    // Siti dimasukkan ke 201 tapi BELUM disimpan ke Orcha.
    $layar->set('ubahan.7:1.kamar', '201');

    expect($layar->instance()->isiKamar())->toBe(['201' => 2]);
});

test('keterangan blok muncul di layar dengan angka yang benar', function () {
    config()->set('uji.pbg.keadaan', ['kamar' => [
        ['nama' => '201', 'kapasitas' => 2],
        ['nama' => '202', 'kapasitas' => 2],
        ['nama' => '203', 'kapasitas' => 2],
    ]]);

    Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        // Keterangannya ada di dalam panel Atur — di situlah kamarnya diubah.
        ->set('bukaFasilitas', true)
        ->assertSee('Blok yang dipakai sekarang')
        ->assertSeeHtml('<strong>201 sampai 203</strong>')
        ->assertSee('3 kamar, isi 2 orang');
});

test('isian deret terbit SUDAH TERISI, bukan hanya terisi di belakang layar', function () {
    /*
     | Cacat yang tidak tersentuh tujuh angka kerapian dan ketahuan dari
     | potretnya: ketiga isian deret ditulis tanpa atribut `value`, jadi
     | nilainya hidup hanya di sisi server. Hasilnya kalimat "Isian di bawah
     | sudah mengikutinya" berdiri tepat di atas tiga kotak KOSONG — yang
     | persis membatalkan gunanya bagi admin yang baru pertama membuka
     | rombongan ini.
     */
    config()->set('uji.pbg.keadaan', ['kamar' => [
        ['nama' => '201', 'kapasitas' => 2],
        ['nama' => '202', 'kapasitas' => 2],
        ['nama' => '203', 'kapasitas' => 2],
    ]]);

    $html = Livewire::actingAs(adminPembagian())
        ->test(OrchaPembagianRombongan::class, ['keberangkatan' => 11])
        ->set('bukaFasilitas', true)
        ->html();

    /*
     | Diperiksa PER TAG, bukan sebagai potongan teks di mana pun. `value="201"`
     | juga ada di baris kamar 201, jadi penjaga yang cuma mencari potongan itu
     | tetap hijau walaupun isian deretnya kosong — sudah terjadi pada percobaan
     | pertama penjaga ini.
     */
    $nilai = function (string $model) use ($html): ?string {
        if (! preg_match('/<input[^>]*wire:model="'.$model.'"[^>]*>/', $html, $tag)) {
            return null;
        }

        return preg_match('/\svalue="([^"]*)"/', $tag[0], $v) ? $v[1] : null;
    };

    expect($nilai('deretAwal'))->toBe('201');
    expect($nilai('deretJumlah'))->toBe('3');
    expect($nilai('deretKapasitas'))->toBe('2');
});

test('baris "Buat deretnya" tidak meninggalkan lubang di kanan tombolnya', function () {
    /*
     | Dilaporkan pemilik proyek dengan potret: "masih ada space kosong".
     |
     | Sebabnya `grid-template-columns: repeat(auto-fit, minmax(130px, 1fr))` —
     | barisnya dibagi empat kolom sama lebar sementara tombol "Buat deretnya"
     | cuma seukuran isinya, jadi sisa kolomnya menganga. Tujuh angka kerapian
     | tidak menangkapnya: `wadahKosong` mencari kotak yang KOSONG, dan kolom
     | itu tidak kosong — ia berisi tombol yang tidak mengisinya.
     |
     | Terukur sesudah diperbaiki (ukur.mjs, sisa lebar di kanan tombol):
     | 390/440/500/575/640/680/768/992/1280/1600 → 0px semuanya. Sebelumnya
     | 341px di 575px, dan 269–405px di seluruh pita ±490–675px tempat
     | tombolnya turun sendirian.
     |
     | Diperiksa di SUMBERNYA karena yang menentukan satu aturan CSS; penjaga
     | yang merender HTML tidak bisa melihat lebar apa pun tanpa peramban.
     */
    $blade = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pembagian/index.blade.php'));

    // Bentuk lama tidak boleh kembali.
    expect($blade)->not->toContain('.pbg-deret { display: grid');

    // Bobot tumbuhnya 100 lawan 1 — itu yang membuat tombolnya tetap seukuran
    // isinya saat sebaris, dan mengisi penuh saat turun sendirian.
    expect($blade)->toContain('.pbg-deret > div { flex: 100 1 130px; min-width: 0; }');
    expect($blade)->toContain('.pbg-deret > div:last-child { flex: 1 1 auto; }');
    expect($blade)->toContain('.pbg-deret > div:last-child .dsb-tombol { width: 100%; }');
});

test('ringkasan armada bertumpuk \u2014 kendaraan di atas kamar, bukan berdampingan', function () {
    /*
     | Dilaporkan pemilik proyek dua kali dengan potret. Yang pertama:
     | "masih terlihat kurang rapi dan menarik. banyak space kosong nya".
     | Sebabnya `.pbg-fasil-grup { flex: 1 1 18rem }` pada KEDUA kelompok \u2014
     | satu keping bus memegang separuh kartu (terukur 736px untuk 146px isi
     | di 1600px). Kiri diberi lebar seukuran isinya, dan itu menutup lubang
     | kasus 1 bus.
     |
     | Yang kedua: pada 2 bus + 20 kamar kolom kanan jadi tiga baris dan
     | ruang di bawah dua keping bus menganga lagi. 2 lawan 20 tidak pernah
     | seimbang berdampingan. Keputusan pemilik proyek: BERTUMPUK.
     |
     | Terukur sesudahnya \u2014 sisaKanan kolom Kendaraan tidak lagi berarti
     | karena tidak ada kolom tetangga; yang hilang adalah barisnya:
     | 2 bus + 20 kamar di 1600px, tinggi kelompok kamar 95px \u2192 83px dan
     | tidak ada lagi sisi kiri yang pendek sendiri.
     |
     | Yang DIBAYAR dan diterima: tinggi kartunya naik, 55px \u2192 86px di
     | 1600px pada 1 bus + 10 kamar.
     |
     | Diperiksa di SUMBERNYA karena yang menentukan aturan CSS-nya; tujuh
     | angka kerapian tidak menangkapnya \u2014 `wadahKosong` mencari kotak yang
     | KOSONG, dan kolom ini berisi satu keping yang tidak mengisinya.
     */
    $blade = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pembagian/index.blade.php'));

    // Kedua bentuk berdampingan \u2014 dibagi rata maupun kiri-seukuran-isi \u2014
    // tidak boleh kembali.
    expect($blade)->not->toContain('.pbg-fasil-grup { flex: 1 1 18rem; min-width: 0; }');
    expect($blade)->not->toContain('.pbg-fasil-grup { flex: 0 1 auto; min-width: 0; }');
    expect($blade)->not->toContain('.pbg-fasil-grup + .pbg-fasil-grup { flex: 1 1 18rem; }');

    // Bertumpuk: tiap kelompok memakai seluruh lebar kartu.
    expect($blade)->toContain('.pbg-fasil-ringkas { display: flex; flex-direction: column; }');

    // Label sebaris dengan kepingnya, dengan pemisah antar-kelompok \u2014 tanpa
    // pemisah, dua baris berlabel kecil terbaca sebagai satu daftar panjang.
    expect($blade)->toContain('.pbg-fasil-label {
            flex: 0 0 5.25rem; margin: 0;');
    expect($blade)->toContain(
        '.pbg-fasil-grup + .pbg-fasil-grup { border-top: 1px dashed var(--dsb-tepi); }');
});

test('aturan ponsel ringkasan armada ditulis SESUDAH aturan dasarnya', function () {
    /*
     | Cacat nyata, ketahuan dari pengukuran dan bukan dari membaca.
     |
     | Aturan `@media (max-width: 575.98px)` untuk ringkasan armada mula-mula
     | saya taruh di blok @media yang sudah ada di ATAS aturan dasarnya.
     | Media query TIDAK menambah kekhususan, jadi `.pbg-fasil-grup { gap: 12px }`
     | yang ditulis belakangan menimpanya dan seluruh blok itu mati \u2014 diam-diam,
     | tanpa galat. Di 390px label masih terukur sebaris (kelompok Kendaraan
     | memakai 242px: label 84 + jarak 12 + keping 146) padahal seharusnya
     | kepingnya mendapat 313px penuh.
     |
     | Dijaga di sini karena satu-satunya gejalanya adalah angka pengukuran,
     | dan pengukuran itu tidak dijalankan di CI.
     */
    $blade = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pembagian/index.blade.php'));

    // Jangkarnya aturan DASAR itu sendiri, bukan '.pbg-fasil-grup {' \u2014 nama
    // itu muncul juga di dalam blok @media, jadi versi yang dipindah ke atas
    // pun mencocokinya dan ujinya lolos hampa. Terbukti: mutasi pertama
    // (blok ponsel dipindah ke @media di atas) LOLOS sampai jangkarnya
    // diperbaiki ke sini.
    $dasar = strpos($blade, ".pbg-fasil-grup {\n            display: flex; align-items: baseline;");
    $ponsel = strpos($blade, '.pbg-fasil-label { flex: 1 0 100%; }');

    expect($dasar)->not->toBeFalse();
    expect($ponsel)->not->toBeFalse();
    expect($ponsel)->toBeGreaterThan($dasar);
});
