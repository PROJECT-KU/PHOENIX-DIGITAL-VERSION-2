<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaSewaBaru;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Menambah data Orcha dari lemon: mencatat sewa, dan memilihkan rombongan
 * dari tanggal yang diklik di kalender.
 *
 * Yang dijaga di sini dua hal yang paling mudah salah dan paling mahal
 * akibatnya: borang tidak boleh menawarkan pilihan yang pasti ditolak Orcha,
 * dan rombongan tidak boleh ditebak saat tanggalnya punya lebih dari satu
 * keberangkatan.
 */

/* Nama penolong diawali 'sewaBaru': penolong Pest hidup di ruang nama global. */
function sewaBaruOrang(): User
{
    $peran = Role::firstOrCreate(['name' => 'uji-sewa-baru'], ['description' => 'Peran uji']);

    foreach (['akses_orcha'] as $nama) {
        $p = Permission::firstOrCreate(
            ['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']
        );

        if (! $peran->permissions()->where('permissions.id', $p->id)->exists()) {
            $peran->permissions()->attach($p->id);
        }
    }

    $user = User::factory()->create(['role_id' => $peran->id, 'status' => 'active']);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

function sewaBaruSetel(): void
{
    // Alamat LENGKAP sampai /api/v1 — sama dengan ORCHA_API_URL sungguhan.
    // Tanpa itu pola Http::fake di bawah tidak akan pernah cocok.
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    Cache::flush();
}

function sewaBaruUnit(array $ubah = []): array
{
    return array_merge([
        'id' => 7,
        'nama' => 'Avanza Uji',
        'sebutan' => 'Toyota Avanza 2022',
        'jenis_label' => 'Mobil',
        'kapasitas' => 7,
        'lepas_kunci' => true,
        'lepas_kunci_label' => 'Boleh lepas kunci',
        'sopir_label' => 'Sopir opsional',
        'transmisi_tersedia' => ['Manual', 'Matic'],

        /*
         | Bentuk tarif yang BENAR-BENAR dikirim Orcha
         | (KendaraanResource::toArray), termasuk dua kunci yang bukan satuan
         | sewa: 'luar_kota' dan 'sopir_per_hari' adalah biaya yang menumpang
         | pada satuan yang dipilih.
         |
         | Dulu fake ini cuma memuat tiga kunci pertama, dan karena itu
         | seluruh uji di berkas ini LULUS sementara borangnya menawarkan
         | "sopir_per_hari" sebagai cara menyewa di layar sungguhan.
         | Fake yang lebih rapi daripada kenyataannya tidak menguji apa pun.
         */
        'tarif' => [
            'jam' => 55000,
            '12jam' => 280000,
            'hari' => 350000,
            'luar_kota' => 150000,
            'sopir_per_hari' => 175000,
        ],
    ], $ubah);
}

/**
 * Daftar satuan sewa, bentuk aslinya dari config('orcha.satuan_sewa') di
 * Orcha: tiap nilainya LARIK ber-label, bukan teks.
 *
 * @return array<string, mixed>
 */
function sewaBaruSatuan(): array
{
    return ['data' => [
        'satuan_sewa' => [
            'jam' => ['label' => 'Per jam', 'satuan' => 'jam', 'maks' => 23],
            '12jam' => ['label' => 'Paket 12 jam', 'satuan' => '× 12 jam', 'maks' => 2],
            'hari' => ['label' => 'Per hari (24 jam)', 'satuan' => 'hari', 'maks' => 30],
        ],
        'status_penyewaan' => ['baru' => 'Baru', 'dp_masuk' => 'DP masuk'],
    ]];
}

/**
 * Mengiris isi satu tag. Penolongnya lokal: yang sebentuk di OrchaSewaTest
 * tidak ikut termuat kalau berkas ini dijalankan sendiri dengan --filter.
 */
function sewaBaruIris(string $html, string $pembuka, string $penutup): string
{
    $awal = strpos($html, $pembuka);

    if ($awal === false) {
        return '';
    }

    $awal += strlen($pembuka);
    $akhir = strpos($html, $penutup, $awal);

    return $akhir === false ? '' : substr($html, $awal, $akhir - $awal);
}

/* ------------------------------------------------- Borang catat sewa */

test('borang hanya menawarkan satuan yang benar-benar bertarif untuk unitnya', function () {
    sewaBaruSetel();

    // Bus tanpa tarif per jam. Menawarkan "jam" berarti admin memilih sesuatu
    // yang pasti ditolak Orcha setelah Simpan ditekan.
    Http::fake(['*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [
            sewaBaruUnit(['id' => 9, 'nama' => 'Bus Uji', 'transmisi_tersedia' => ['Manual'],
                'tarif' => ['jam' => null, '12jam' => null, 'hari' => 2500000]]),
        ]], 200)]);

    Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '9')
        ->assertSet('satuan', 'hari')
        ->assertSet('transmisi', 'Manual');
});

test('pilihan yang tertinggal dari unit sebelumnya dibuang', function () {
    sewaBaruSetel();

    Http::fake(['*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [
            sewaBaruUnit(),
            sewaBaruUnit(['id' => 9, 'nama' => 'Bus Uji', 'transmisi_tersedia' => ['Manual'],
                'tarif' => ['jam' => null, '12jam' => null, 'hari' => 2500000]]),
        ]], 200)]);

    Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('transmisi', 'Matic')
        ->set('satuan', 'jam')
        // Pindah ke bus: Matic dan jam keduanya tidak berlaku lagi.
        ->set('unitId', '9')
        ->assertSet('transmisi', 'Manual')
        ->assertSet('satuan', 'hari');
});

test('unit yang wajib bersopir memaksa pilihan sopir di layar juga', function () {
    sewaBaruSetel();

    Http::fake(['*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [
            sewaBaruUnit(['id' => 9, 'lepas_kunci' => false, 'transmisi_tersedia' => ['Manual']]),
        ]], 200)]);

    Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('denganSopir', 'tidak')
        ->set('unitId', '9')
        ->assertSet('denganSopir', 'ya');
});

test('penyewaan dikirim ke Orcha dan kodenya dikabarkan kembali', function () {
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi', 'nama_kendaraan' => 'Avanza Uji',
        ]], 201),
    ]);

    Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('nama', 'Pak Budi')
        ->set('whatsapp', '0812-3456-7890')
        ->set('lokasiAntar', 'Bandara YIA')
        ->set('tanggalMulai', '2026-12-10')
        ->call('simpan')
        ->assertSet('galat', '')
        ->assertSee('SK-2612-ABC123');
});

test('penolakan dari Orcha ditampilkan apa adanya, bukan diganti kalimat sendiri', function () {
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        // Orcha sudah menjelaskan sendiri apa yang salah. Menggantinya dengan
        // "gagal menyimpan" membuang satu-satunya kalimat yang berguna.
        '*/api/v1/penyewaan' => Http::response(['message' => 'Unit ini tidak disewakan dengan satuan jam.'], 422),
    ]);

    Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('nama', 'Pak Budi')
        ->set('whatsapp', '0812-3456-7890')
        ->set('lokasiAntar', 'Bandara YIA')
        ->call('simpan')
        ->assertSee('tidak disewakan dengan satuan jam');
});

test('tanggal dari kalender jadi tanggal mulai sewa', function () {
    sewaBaruSetel();
    Http::fake(['*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200)]);

    // Sewa tidak terikat jadwal keberangkatan mana pun, jadi tanggalnya
    // dipakai apa adanya.
    /*
     | withUrlParams, BUKAN parameter kedua test().
     |
     | Parameter kedua test() diteruskan ke mount() menurut NAMA ARGUMENNYA —
     | dan mount() di sini tidak punya argumen apa pun, jadi nilainya terbuang
     | diam-diam. Yang mengisi properti #[Url] adalah withUrlParams.
     */
    Livewire::actingAs(sewaBaruOrang())->withUrlParams(['tanggal' => '2026-12-10'])
        ->test(OrchaSewaBaru::class)
        ->assertSet('tanggalMulai', '2026-12-10');
});

/* -------------------------------- Pra-pilih rombongan dari tanggal */

/**
 * Satu keberangkatan dengan SELURUH medan yang dikirim Orcha.
 *
 * Bukan sekadar yang dibaca pilihkanDariTanggal(). Borangnya juga digambar
 * saat diuji, dan pemilih tanggalnya membaca rentang_tanggal, penuh, serta
 * sisa_kursi — data uji yang cuma berisi tiga medan membuat ujinya merah
 * dengan "Undefined array key", galat yang sama sekali tidak menunjuk ke
 * hal yang sedang diuji.
 *
 * @return array<string, mixed>
 */
function sewaBaruKeberangkatan(int $id, string $tanggal, bool $aktif = true): array
{
    return [
        'id' => $id,
        'tanggal_berangkat' => $tanggal,
        'rentang_tanggal' => $tanggal,
        'aktif' => $aktif,
        'penuh' => false,
        'sisa_kursi' => 10,
    ];
}

function sewaBaruRujukan(array $paket): void
{
    Http::fake([
        '*/api/v1/rujukan*' => Http::response(['data' => ['paket_wisata' => $paket]], 200),

        /*
         | Penangkap sisa — WAJIB ada.
         |
         | Http::fake bergaya pola hanya memalsukan yang COCOK: permintaan yang
         | tidak tertangkap pola mana pun lolos ke jaringan sungguhan. Layar
         | Daftarkan Rombongan memanggil lebih dari satu alamat (daftar RAB,
         | perkiraan tagihan), jadi tanpa baris ini ujinya menggantung menunggu
         | alamat yang tidak pernah ada — tanpa satu pun pesan galat.
         */
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);
}

test('rombongan dipilihkan bila tanggal itu punya tepat satu keberangkatan aktif', function () {
    sewaBaruSetel();
    sewaBaruRujukan([
        ['id' => 3, 'nama' => 'Bromo', 'keberangkatan' => [
            sewaBaruKeberangkatan(11, '2026-12-10'),
            sewaBaruKeberangkatan(12, '2026-12-20'),
        ]],
    ]);

    Livewire::actingAs(sewaBaruOrang())
        ->withUrlParams(['tanggal' => '2026-12-10'])
        ->test(OrchaDaftarkanRombongan::class)
        ->assertSet('paketId', '3')
        ->assertSet('keberangkatanId', '11');
});

test('rombongan TIDAK ditebak bila tanggalnya punya dua keberangkatan', function () {
    sewaBaruSetel();
    sewaBaruRujukan([
        ['id' => 3, 'nama' => 'Bromo', 'keberangkatan' => [sewaBaruKeberangkatan(11, '2026-12-10')]],
        ['id' => 4, 'nama' => 'Dieng', 'keberangkatan' => [sewaBaruKeberangkatan(21, '2026-12-10')]],
    ]);

    // Satu bus ke Bromo dan satu ke Dieng berangkat Sabtu yang sama. Menebak
    // salah satunya berarti rombongan tercatat di perjalanan yang salah, dan
    // tanggal itu mengalir ke kuota, batas pelunasan, serta suratnya.
    Livewire::actingAs(sewaBaruOrang())
        ->withUrlParams(['tanggal' => '2026-12-10'])
        ->test(OrchaDaftarkanRombongan::class)
        ->assertSet('paketId', '')
        ->assertSet('keberangkatanId', '');
});

test('keberangkatan yang sudah ditutup tidak ikut dipilihkan', function () {
    sewaBaruSetel();
    sewaBaruRujukan([
        ['id' => 3, 'nama' => 'Bromo', 'keberangkatan' => [sewaBaruKeberangkatan(11, '2026-12-10', aktif: false)]],
    ]);

    // Membuka kembali tanggal yang sudah ditutup harus keputusan yang
    // disengaja, bukan efek samping dari mengklik kotak di kalender.
    Livewire::actingAs(sewaBaruOrang())
        ->withUrlParams(['tanggal' => '2026-12-10'])
        ->test(OrchaDaftarkanRombongan::class)
        ->assertSet('keberangkatanId', '');
});

test('kotak Satuan tidak pernah menawarkan biaya tambahan sebagai cara menyewa', function () {
    /*
     | Dipotret pemilik proyek: kotak Satuan berisi "jam", "12jam", "hari",
     | dan "sopir_per_hari" — yang terakhir bahkan sedang terpilih.
     |
     | "sopir_per_hari" bukan cara menyewa melainkan upah sopir per hari,
     | satu baris di tabel tarif unitnya bersama "luar_kota". Borangnya dulu
     | mengambil SELURUH kunci tarif, jadi dua biaya tambahan itu ikut
     | ditawarkan sebagai satuan.
     |
     | Akibatnya bukan cuma kurang rapi: Orcha memvalidasi satuan dengan
     | in:jam,12jam,hari, jadi pesanan yang satuannya "sopir_per_hari"
     | DITOLAK 422 dan tidak bisa dicatat sama sekali — begitu pula
     | pratinjau tenggatnya. Pesanan telepon yang sudah disepakati berhenti
     | di layar ini.
     |
     | Yang dijaga: daftarnya disaring lewat satuan sewa milik Orcha, bukan
     | lewat kunci tarif unitnya.
     */
    sewaBaruSetel();

    Http::fake(['*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200)]);

    $uji = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)->set('unitId', '7');

    expect(array_keys($uji->instance()->satuanTersedia()))
        ->toBe(['jam', '12jam', 'hari']);

    // Dibaca dari kotak pilihnya, bukan cuma dari metodenya: yang dilihat
    // admin HTML-nya.
    $pilih = sewaBaruIris($uji->html(), '<select class="dsb-isian" wire:model.live="satuan">', '</select>');

    expect($pilih)->not->toContain('sopir_per_hari')
        ->not->toContain('luar_kota')
        // Tidak ada kata mesin yang tersisa: garis bawah di kotak pilih
        // selalu berarti kuncinya yang tergambar, bukan labelnya.
        ->not->toContain('_');
});

test('kotak Satuan menulis labelnya, bukan kunci mesinnya', function () {
    /*
     | "12jam" dan "hari" juga kunci, cuma kebetulan terbaca. Labelnya
     | datang dari Orcha supaya tidak ada dua daftar kata yang harus dijaga
     | sejajar.
     */
    sewaBaruSetel();

    Http::fake(['*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200)]);

    $html = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')->html();

    $pilih = sewaBaruIris($html, '<select class="dsb-isian" wire:model.live="satuan">', '</select>');

    expect($pilih)->toContain('Per jam')
        ->toContain('Paket 12 jam')
        ->toContain('Per hari (24 jam)')
        // Nilainya tetap kuncinya — yang berubah cuma yang terbaca.
        ->toContain('value="12jam"');
});

test('satuan yang tidak bertarif di unitnya tetap tidak ditawarkan', function () {
    /*
     | Penyaringan yang baru tidak boleh memakan penyaringan yang lama: bus
     | tanpa tarif per jam tetap tidak menawarkan "Per jam".
     */
    sewaBaruSetel();

    Http::fake(['*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [
            sewaBaruUnit(['id' => 9, 'transmisi_tersedia' => ['Manual'], 'tarif' => [
                'jam' => null, '12jam' => null, 'hari' => 2500000,
                'luar_kota' => 500000, 'sopir_per_hari' => 200000,
            ]]),
        ]], 200)]);

    $uji = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)->set('unitId', '9');

    expect(array_keys($uji->instance()->satuanTersedia()))->toBe(['hari']);
    $uji->assertSet('satuan', 'hari');
});

/* ------------------------------------------------- Perkiraan biaya */

/**
 * Jawaban cek-bentrok yang bentuknya SAMA dengan yang dikirim Orcha
 * sungguhan (PenyewaanController::cekBentrok).
 *
 * @return array<string, mixed>
 */
function sewaBaruPerkiraan(array $ubah = []): array
{
    return ['data' => array_merge([
        'bentrok' => false,
        'jumlah' => 0,
        'sampai' => '2027-03-12 08:00',
        'pesanan' => [],
        'estimasi' => 1000000,
        'rincian' => [
            ['label' => 'Tarif sewa', 'keterangan' => 'Rp 350.000 × 2 hari', 'jumlah' => 700000],
            ['label' => 'Sopir', 'keterangan' => 'Rp 150.000 × 2 hari', 'jumlah' => 300000],
        ],
    ], $ubah)];
}

test('perkiraan biayanya tergambar sebelum pesanannya disimpan', function () {
    /*
     | Yang diminta pemilik proyek: layar ini selengkap borang publik,
     | termasuk pratinjau subtotalnya.
     |
     | Sebabnya bukan kerapian. Admin yang menerima telepon SEDANG
     | menyebutkan angka ini sementara penyewa membacanya sendiri di situs.
     | Sebelum panel ini ada, satu-satunya cara mengetahuinya adalah membuka
     | borang publik di tab lain — atau menebak, lalu dibantah nota yang
     | terbit kemudian.
     |
     | Perinciannya baris demi baris, bukan angka tunggal: "kok segitu?"
     | adalah pertanyaan yang pasti datang, dan admin harus punya jawabannya
     | tanpa menutup telepon.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
    ]);

    $html = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('tanggalMulai', '2027-03-10')
        ->set('jamMulai', '08:00')
        ->set('durasi', 2)
        ->html();

    expect($html)->toContain('Perkiraan biaya')
        // Tiap baris perinciannya, lengkap dengan pengalinya.
        ->toContain('Tarif sewa')
        ->toContain('Rp 350.000 × 2 hari')
        ->toContain('Rp 700.000')
        ->toContain('Sopir')
        // Totalnya.
        ->toContain('Rp 1.000.000')
        // Tenggat kembali: keterlambatan didenda, jadi jamnya disebut sejak
        // sebelum pesanannya tercatat.
        ->toContain('12 Maret 2027, 08:00')
        // Dan kalimat yang menahannya dibaca sebagai harga pasti.
        ->toContain('Angka ini perkiraan');
});

test('angkanya dihitung Orcha, bukan dirakit ulang di lemon', function () {
    /*
     | Dua rumus sejajar untuk satu angka uang sudah pernah baru ketahuan
     | berbeda berbulan-bulan kemudian di repo ini, lewat keuntungan yang
     | tidak pernah cocok.
     |
     | Yang dijaga: angka yang digambar persis angka yang DIKIRIM Orcha,
     | bahkan ketika jumlah rinciannya tidak sama dengan totalnya. Lemon
     | tidak berhak "membetulkan" selisih itu — kalau ada, itu cacat di satu
     | tempat yang harus kelihatan, bukan ditutup di tempat lain.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan([
            'estimasi' => 1234567,
            'rincian' => [['label' => 'Tarif sewa', 'keterangan' => 'apa adanya', 'jumlah' => 999]],
        ])),
    ]);

    $html = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')->set('durasi', 2)->html();

    expect($html)->toContain('Rp 1.234.567')->toContain('Rp 999');
});

test('pilihan sopir dan luar kota ikut dikirim — tanpa itu angkanya pesanan lain', function () {
    /*
     | Sopir 150.000 per hari tidak ikut terhitung kalau pilihannya tidak
     | dikirim, dan selisihnya justru paling besar pada pesanan yang paling
     | mahal.
     |
     | Pemicunya pun harus ikut: dulu hanya yang mengubah JADWAL yang
     | memanggil Orcha, jadi menyalakan "dengan sopir" meninggalkan angka
     | milik pilihan sebelumnya di layar — angka lama yang terlihat masih
     | segar lebih buruk daripada tidak ada angka.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
    ]);

    Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('tanggalMulai', '2027-03-10')
        ->set('jamMulai', '08:00')
        ->set('denganSopir', 'tidak');

    $terakhir = null;
    Http::recorded(function ($permintaan) use (&$terakhir) {
        if (str_contains($permintaan->url(), 'cek-bentrok')) {
            $terakhir = $permintaan->url();
        }
    });

    expect($terakhir)->toContain('dengan_sopir=0')
        ->toContain('luar_kota=0');
});

test('luar kota memindahkan satuannya ke hari, bukan dibiarkan lalu ditolak', function () {
    /*
     | Aturan yang sudah berlaku di borang publik: perjalanan ke luar kota
     | tidak selesai dalam dua belas jam, jadi tarifnya harian.
     |
     | Kalau satuannya dibiarkan "jam", perkiraan yang tergambar berbunyi
     | "tarif luar kota × 3 jam" untuk tarif yang sebenarnya harian — angka
     | yang tidak akan pernah cocok dengan notanya.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
    ]);

    $uji = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('satuan', 'jam')
        ->set('luarKota', true)
        ->assertSet('satuan', 'hari');

    // Dan pilihan lain tidak lagi ditawarkan sama sekali: aturan yang tidak
    // terlihat tidak bisa ditebak.
    expect(array_keys($uji->instance()->satuanTersedia()))->toBe(['hari']);
});

test('Rp 0 TIDAK pernah digambar saat perkiraannya belum bisa dihitung', function () {
    /*
     | Nol rupiah adalah harga; "belum bisa diperkirakan" bukan. Panel yang
     | menggambar "Rp 0" membuat admin menyebutkan angka itu lewat telepon —
     | dan menggratiskan sewa yang tarifnya cuma belum tercatat.
     |
     | Dua sebabnya berbeda dan keduanya disebutkan: satuan yang tidak
     | bertarif pada unit itu, atau Orcha yang sedang tidak terjangkau.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan([
            'estimasi' => null, 'rincian' => [],
        ])),
    ]);

    $html = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')->set('durasi', 2)->html();

    expect($html)->not->toContain('Rp 0')
        ->toContain('belum bisa dihitung');
});

test('Orcha tidak terjangkau: panelnya diam, borangnya tetap bisa dipakai', function () {
    /*
     | Angka palsu lebih berbahaya daripada tidak ada angka, dan layar yang
     | ikut mati karena panel tambahan berarti pesanan telepon tidak bisa
     | dicatat sama sekali — padahal menyimpannya baru dicoba nanti.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response([], 500),
    ]);

    $uji = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')->set('durasi', 2)
        ->assertSet('biaya', [])
        ->assertOk();

    expect($uji->html())->toContain('Perkiraan biaya')->not->toContain('Rp 0');
});

test('?unit=7 membuka borang dengan unit itu sudah terpilih', function () {
    /*
     | Sama seperti borang publik, yang dibuka dari tombol "Pesan unit ini".
     | Admin yang sedang melihat satu unit lalu ditelepon untuk unit itu tidak
     | perlu mencarinya lagi di kotak pilih berisi seluruh armada sambil
     | menahan telepon.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
    ]);

    Livewire::actingAs(sewaBaruOrang())
        ->withQueryParams(['unit' => '7'])
        ->test(OrchaSewaBaru::class)
        ->assertSet('unitId', '7')
        // Perkiraannya pun sudah terhitung: unit terpilih tanpa angka di
        // sebelahnya mengulang persis keadaan yang baru saja diperbaiki.
        ->assertSet('biaya.estimasi', 1000000);
});

test('unit yang tidak ada di armada TIDAK dipilihkan dari alamat', function () {
    /*
     | id yang diketik sembarang di alamat tidak boleh membuat borangnya
     | memilih unit yang tidak ada, lalu mengirimkannya ke Orcha.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
    ]);

    Livewire::actingAs(sewaBaruOrang())
        ->withQueryParams(['unit' => '999'])
        ->test(OrchaSewaBaru::class)
        ->assertSet('unitId', '');
});
