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
function sewaBaruSatuan(array $ubah = []): array
{
    return ['data' => array_replace([
        'satuan_sewa' => [
            'jam' => ['label' => 'Per jam', 'satuan' => 'jam', 'maks' => 23],
            '12jam' => ['label' => 'Paket 12 jam', 'satuan' => '× 12 jam', 'maks' => 2],
            'hari' => ['label' => 'Per hari (24 jam)', 'satuan' => 'hari', 'maks' => 30],
        ],
        'status_penyewaan' => ['baru' => 'Baru', 'dp_masuk' => 'DP masuk'],

        /*
         | Dua kunci yang menggerakkan "Bantu bayar", bentuknya persis seperti
         | yang dikirim MetaController::rujukan di Orcha.
         |
         | 'pembayaran' di sana adalah config('orcha.pembayaran') UTUH — jadi
         | rekening_admin duduk di dalamnya, dan atas_nama-nya null karena
         | nama penerima hanya ditulis di SATU tempat.
         */
        'doku' => [
            'aktif' => true,
            'metode' => [
                ['kode' => 'VIRTUAL_ACCOUNT_BANK_MANDIRI', 'label' => 'Virtual Account Mandiri'],
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ],
        ],
        'pembayaran' => [
            'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
            'rekening' => [],
            'rekening_admin' => [
                'bank' => 'Bank Mandiri',
                'nomor' => '1370027110804',
                'atas_nama' => null,
            ],
        ],
    ], $ubah)];
}

/**
 * Satu penyewaan tersimpan, kartu hasilnya terbuka.
 *
 * Seluruh uji "Bantu bayar" berangkat dari keadaan yang sama, dan menyalin
 * sepuluh baris pengisian borang ke tiap uji berarti sepuluh tempat yang
 * harus ikut diubah tiap kali satu medan jadi wajib — sudah terjadi sekali
 * di berkas ini saat 'tujuan' diwajibkan.
 */
function sewaBaruTersimpan(array $rujukan = [], array $tambahan = []): \Livewire\Features\SupportTesting\Testable
{
    sewaBaruSetel();

    /*
     | $tambahan dipasang TERAKHIR, supaya pemanggil bisa menimpa pola apa
     | pun — termasuk jawaban pembuatan pesanannya sendiri.
     |
     | Dulu ia dipasang di tengah dan jawaban pembuatan ditaruh sesudahnya;
     | array_merge membuat yang belakangan menang, jadi penimpaan dari
     | pemanggil DIAM-DIAM tidak berlaku dan ujinya mengukur pesanan contoh
     | yang itu-itu juga. Yang terjadi bukan uji merah melainkan uji yang
     | menguji hal lain.
     |
     | Urutan kuncinya tetap aman: array_merge mengganti nilai di TEMPATNYA,
     | tidak memindahkannya ke belakang, dan 'penyewaan' tanpa bintang di
     | ujung hanya cocok dengan alamat pembuatan — bukan dengan cek-bentrok
     | maupun angsuran.
     */
    Http::fake(array_merge([
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi',
            'nama_kendaraan' => 'Avanza Uji', 'whatsapp' => '0812-3456-7890',
            'estimasi_biaya' => 350000,
            /*
             | tagihan IKUT, karena PenyewaanResource memang mengirimnya —
             | TagihanPesanan::untuk() lengkap dengan uang mukanya. Fake tanpa
             | kunci ini membuat seluruh penjaga "DP 30%" hijau tanpa pernah
             | menyentuh satu angka pun; yang tergambar cuma tanda pisah.
             */
            'tagihan' => [
                'total' => 350000, 'total_teks' => 'Rp 350.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 350000, 'sisa_teks' => 'Rp 350.000',
                'dp' => 105000, 'dp_teks' => 'Rp 105.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => 'dp',
            ],
        ]], 201),
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan($rujukan)),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        // Cek-bentrok didaftarkan SEBELUM '*/penyewaan*': Http::fake mencocokkan
        // berurutan, dan pola yang lebih longgar di atas akan menelannya.
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(['data' => ['bentrok' => false]]),
        /*
         | Cicilan: bawaannya TIDAK boleh.
         |
         | 350.000 memang di bawah ambang sejuta, jadi inilah jawaban yang
         | benar-benar dikirim Orcha untuk pesanan contoh ini. Fake yang
         | menjawab "boleh" di sini akan membuat seluruh penjaga pilihan
         | cicilan hijau untuk pesanan yang di dunia nyata ditolak.
         */
        '*/api/v1/penyewaan/31/angsuran' => Http::response(['data' => [
            'maks_termin' => 1, 'boleh_diangsur' => false, 'lunas' => false,
            'total' => 350000, 'total_teks' => 'Rp 350.000',
            'alasan' => 'Total tagihan Rp 350.000 di bawah ambang angsuran (Rp 1.000.000).',
            'pilihan' => [], 'rencana' => null,
        ]]),
    ], $tambahan));

    return Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('nama', 'Pak Budi')
        ->set('whatsapp', '0812-3456-7890')
        ->set('lokasiAntar', 'Bandara YIA')
        ->set('tujuan', 'Borobudur')
        ->set('tanggalMulai', '2026-12-10')
        ->call('simpan');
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

/*
 | Sumber gaya blok "Bantu bayar".
 |
 | Sejak 22 Des 2026 ia tidak lagi hidup di sewa-baru.blade.php: halaman
 | rincian memakai bentuk yang sama, dan gaya yang menyebut nama layarnya
 | (.sw-baru) tidak bisa dipakai layar lain — itu yang membuat gaya disalin
 | alih-alih dipakai bersama. Penjaga-penjaga di bawah membacanya dari sini,
 | jadi pemindahan berikutnya cukup menyentuh satu fungsi.
 */
function sumberGayaBayar(): string
{
    return file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/partials/bayar-gaya.blade.php')
    );
}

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
        // Bawaan borangnya bersopir, dan sewa bersopir sekarang wajib
        // bertujuan — sopir tidak bisa berangkat ke alamat yang tidak ada.
        ->set('tujuan', 'Borobudur')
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
        // Bawaan borangnya bersopir, dan sewa bersopir sekarang wajib
        // bertujuan — sopir tidak bisa berangkat ke alamat yang tidak ada.
        ->set('tujuan', 'Borobudur')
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

/* ------------------------------------------------- Batas lama sewa */

test('lama sewa dibatasi menurut satuannya, bukan 30 untuk semuanya', function () {
    /*
     | Terukur pada armada sungguhan, rentang yang SAMA PERSIS
     | (23 Des 08:00 → 24 Des 08:00):
     |     Per hari × 1  = Rp   350.000
     |     Per jam  × 24 = Rp 1.320.000   ← 3,8 kali lipat
     |
     | Penyewa menelepon menyebut "24 jam" dan admin mengetikkannya apa
     | adanya. Itu urutan yang wajar, bukan kelalaian.
     |
     | Batasnya DIBACA dari /rujukan, tidak disalin ke lemon: ia aturan
     | harga, dan aturan harga yang ditulis di dua tempat sudah pernah baru
     | ketahuan berbeda berbulan-bulan kemudian di proyek ini.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
    ]);

    $uji = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('satuan', 'jam');

    expect($uji->instance()->maksDurasi())->toBe(23);

    $uji->set('durasi', 24)
        ->set('nama', 'Pak Budi')
        ->set('whatsapp', '0812-3456-7890')
        ->set('lokasiAntar', 'Bandara YIA')
        ->set('tujuan', 'Borobudur')
        ->call('simpan')
        ->assertHasErrors(['durasi']);

    // Dan tidak satu pun dikirim ke Orcha.
    Http::assertNotSent(fn ($p) => $p->method() === 'POST');
});

test('mengganti satuan ikut menjepit lama sewa yang sudah diketik', function () {
    /*
     | Tanpa penjepit, "23" yang diketik pada satuan jam bertahan saat
     | satuannya diganti ke paket 12 jam — dan sepanjang itu panel perkiraan
     | menggambar harga yang tidak bisa disimpan.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
    ]);

    Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('satuan', 'jam')
        ->set('durasi', 23)
        // maks paket 12 jam = 2; yang ketiga sudah 36 jam.
        ->set('satuan', '12jam')
        ->assertSet('durasi', '2');
});

test('isian lama sewa menyebut satuannya, dan batasnya ikut satuan itu', function () {
    /*
     | Angka tanpa satuan mudah salah baca: "2" pada paket 12 jam berarti 24
     | jam, bukan dua hari. Bentuk ini disalin dari borang publik, berikut
     | alasannya — dan di layar ini pembacanya sedang menyebut harga lewat
     | telepon.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
    ]);

    $uji = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')->set('satuan', '12jam');

    $lama = sewaBaruIris($uji->html(), '<div class="sw-lama">', '</div>');

    expect($lama)->toContain('× 12 jam')
        ->toContain('max="2"');

    $perJam = sewaBaruIris(
        $uji->set('satuan', 'jam')->html(), '<div class="sw-lama">', '</div>'
    );

    expect($perJam)->toContain('max="23"')->toContain('jam');
});

/* ------------------------------------------------- Nomor & tujuan */

test('nomor WhatsApp dirapikan sebelum Simpan, dan yang keliru ditolak lebih awal', function () {
    /*
     | Dua hal sekaligus.
     |
     | Dirapikan: borang publik menyimpan "0812-3456-7890" dan lemon dulu
     | menyimpan "08123457890" — satu tabel, dua format untuk hal yang sama.
     |
     | Ditolak lebih awal: nomor yang terlalu pendek dulu baru ketahuan
     | SESUDAH Simpan ditekan, lewat 422 dari Orcha. Penyewanya masih di
     | telepon dan tinggal ditanya ulang — kalau galatnya datang tepat waktu.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
        '*/api/v1/penyewaan' => Http::response(['data' => ['id' => 1, 'kode' => 'SK-1']], 201),
    ]);

    $uji = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('whatsapp', '+62 812 3456 7890')
        ->assertSet('whatsapp', '0812-3456-7890');

    $uji->set('whatsapp', '0812')
        ->set('unitId', '7')
        ->set('nama', 'Pak Budi')
        ->set('lokasiAntar', 'Bandara YIA')
        ->set('tujuan', 'Borobudur')
        ->call('simpan')
        ->assertHasErrors(['whatsapp']);

    Http::assertNotSent(fn ($p) => $p->method() === 'POST');
});

test('sewa bersopir tidak bisa disimpan tanpa tujuan, lepas kunci bisa', function () {
    /*
     | Sewa bersopir tanpa tujuan adalah perintah jalan tanpa alamat: lembar
     | serah terima dan sopirnya sama-sama tidak tahu ke mana. Borang publik
     | sudah mewajibkannya sejak awal.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
        '*/api/v1/penyewaan' => Http::response(['data' => ['id' => 1, 'kode' => 'SK-1']], 201),
    ]);

    Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('nama', 'Pak Budi')
        ->set('whatsapp', '0812-3456-7890')
        ->set('lokasiAntar', 'Bandara YIA')
        ->set('denganSopir', 'ya')
        ->set('tujuan', '')
        ->call('simpan')
        ->assertHasErrors(['tujuan'])
        // Lepas kunci: tidak ada yang dibawa ke mana pun atas nama kami.
        ->set('denganSopir', 'tidak')
        ->call('simpan')
        ->assertHasNoErrors(['tujuan']);
});

test('bintang pada Tujuan muncul hanya saat sewanya bersopir', function () {
    /*
     | Bintang pada medan yang sebenarnya boleh kosong membuat orang berhenti
     | memercayai bintangnya — lalu melewatkan yang sungguh wajib.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
    ]);

    $uji = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')->set('denganSopir', 'ya');

    expect($uji->html())->toContain('Tujuan <span class="dsb-wajib">*</span>');

    // Lepas kunci: medannya berganti jadi lokasi pengembalian, dan itu
    // memang boleh kosong — Orcha mengisinya dari lokasi antar.
    expect($uji->set('denganSopir', 'tidak')->html())
        ->not->toContain('Tujuan <span class="dsb-wajib">*</span>');
});

/* ------------------------------------------------- Sesudah tercatat */

test('kartu "Penyewaan tercatat" menyebut total dan tenggat kembalinya', function () {
    /*
     | Teleponnya belum ditutup saat kartu ini muncul. Tanpa dua angka ini
     | admin harus membuka halaman detail untuk menjawab "jadi berapa, dan
     | kapan saya kembalikan?" — dua angka yang baru saja dihitung di layar
     | yang sama.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(sewaBaruPerkiraan()),
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi',
            'nama_kendaraan' => 'Avanza Uji',
            'estimasi_biaya' => 1000000,
            'jadwal_selesai' => '2027-03-12T08:00:00+07:00',
        ]], 201),
    ]);

    $html = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('nama', 'Pak Budi')
        ->set('whatsapp', '0812-3456-7890')
        ->set('lokasiAntar', 'Bandara YIA')
        ->set('tujuan', 'Borobudur')
        ->call('simpan')
        ->html();

    expect($html)->toContain('SK-2612-ABC123')
        ->toContain('Rp 1.000.000')
        ->toContain('12 Maret 2027, 08:00');
});

test('perkiraan biaya mengisi dasar borang selebar penuh', function () {
    /*
     | Tempatnya di DASAR borang, sesudah kedua kartu isian.
     |
     | Sempat dipindah ke kolom kanan supaya berdampingan dengan isian yang
     | mengubahnya — jarak label "Lama sewa" ke angka totalnya terukur turun
     | dari 558px menjadi −74px di 1280 — lalu dikembalikan ke sini atas
     | permintaan pemilik proyek, yang sudah melihat kedua bentuknya.
     |
     | Yang dijaga urutannya, bukan jaraknya.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php')
    );

    $penyewa = strpos($sumber, 'Penyewa</h2>');
    $perkiraan = strpos($sumber, '===== Perkiraan biaya =====');

    expect($perkiraan)->not->toBeFalse('Kartu perkiraan hilang.')
        ->and($perkiraan)->toBeGreaterThan($penyewa);

    // Selebar penuh, bukan menumpang kolom.
    $kartu = substr($sumber, $perkiraan, 1600);

    expect($kartu)->toContain('<div class="dsb-kartu k-12">');
    expect($sumber)->not->toContain('sw-kanan');

    /*
     | Dan raknya TIDAK berhenti merentangkan kartunya: tinggi yang sama itu
     | yang membuat Catatan punya sisa untuk diisi — lihat uji berikutnya.
     | (Kata "align-items: start" masih ada di komentarnya, menerangkan bentuk
     | yang dibatalkan; yang dilarang aturannya, bukan penyebutannya.)
     */
    expect($sumber)->not->toMatch('/\.sw-baru \.dsb-rak\s*\{[^}]*align-items/s');
});

test('ikon jam tidak ditinggal sendirian saat tenggatnya membungkus', function () {
    /*
     | Di 390px tanggal utuh tidak muat di sebelah ikon jam. Tanpa min-width: 0
     | lebar terkecil kalimatnya adalah tanggal itu, jadi SELURUH kalimat pindah
     | ke baris berikutnya dan ikon jam tinggal sendirian di baris atas —
     | terbaca sebagai butir yang isinya hilang.
     |
     | Terlihat di tangkapan 390px; tujuh angka tidak melihatnya.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php')
    );

    expect($sumber)->toMatch('/\.sw-baru \.sw-tenggat span\s*\{[^}]*min-width:\s*0/s')
        ->and($sumber)->toMatch('/\.sw-baru \.sw-tenggat span\s*\{[^}]*flex:\s*1 1 auto/s');
});

test('pita peringatan berjarak dari kartu di bawahnya', function () {
    /*
     | .orcha-alasan tidak membawa jarak bawah sama sekali, jadi pitanya
     | menempel pada kartu berikutnya — terukur 0px, dan terbaca seolah pita
     | dan kartu itu satu benda. Dilaporkan pemilik proyek.
     |
     | Angkanya TIDAK diketik sendiri: .dsb-bagian adalah irama antar-seksi
     | yang sudah dipakai seluruh layar ini. Jarak bikinan sendiri akan
     | berbeda tipis dari tetangganya, dan perbedaan tipis itulah yang
     | terbaca "kurang rapi" tanpa bisa ditunjuk apa.
     |
     | Terukur 20px di 390 dan 32px di 1280, dari 0px.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php')
    );

    expect($sumber)->toContain('orcha-alasan orcha-alasan-sedang dsb-bagian')
        ->and($sumber)->toContain('orcha-alasan orcha-alasan-tinggi dsb-bagian');

    // Dan ikonnya sejajar dengan baris pertama kalimatnya — pita juga
    // rata-atas, dan ikonnya juga lebih besar. Terukur 3,3px terlalu tinggi,
    // ditemukan periksa-ikon-sejajar.js, bukan mata.
    expect($sumber)->toMatch('/\.sw-baru \.orcha-alasan\.d-flex > i\s*\{[^}]*height:\s*calc\(\.84rem \* 1\.5\)/s');
});

test('tanggal di pita bentrok dibaca orang, bukan dibaca mesin', function () {
    /*
     | Layar yang sama menulis "12 Maret 2027, 08:00" di kartu tuntas dan
     | panel perkiraan. Dua bentuk tanggal dalam satu layar membuat yang
     | membacanya berhenti sejenak tiap kali — dan di pita peringatan jeda itu
     | jatuh tepat saat ia sedang buru-buru.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(['data' => [
            'bentrok' => true, 'jumlah' => 1,
            'pesanan' => [[
                'kode' => 'SK-2212-HFMC6X', 'nama' => 'Pak Hadi',
                'status' => 'baru', 'status_label' => 'Baru',
                'mulai' => '2026-12-22 08:00', 'selesai' => '2026-12-24 08:00',
            ]],
        ]]),
    ]);

    Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('tanggalMulai', '2026-12-22')
        ->assertSee('22 Des 2026, 08:00')
        ->assertSee('24 Des 2026, 08:00')
        ->assertDontSee('2026-12-22 08:00');
});

test('tanggal yang tidak bisa diurai TIDAK mematikan layarnya', function () {
    /*
     | Pita peringatan yang melempar kekecualian membuat SELURUH layar mati,
     | dan yang hilang bukan cuma peringatannya melainkan borang yang sedang
     | diisi admin. Satu tanggal berbentuk aneh jauh lebih murah daripada itu.
     */
    sewaBaruSetel();

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(['data' => [
            'bentrok' => true, 'jumlah' => 1,
            'pesanan' => [[
                'kode' => 'SK-0001', 'nama' => 'Pak Hadi',
                'status' => 'baru', 'status_label' => 'Baru',
                'mulai' => 'entah kapan', 'selesai' => null,
            ]],
        ]]),
    ]);

    Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('tanggalMulai', '2026-12-22')
        ->assertOk()
        // Dipulangkan apa adanya, dan yang kosong jadi penanda — bukan petak
        // hampa yang terbaca sebagai data yang hilang.
        ->assertSee('entah kapan')
        ->assertSee('SK-0001');
});

test('ikon jalur bayar sejajar dengan baris pertama judulnya', function () {
    /*
     | Ikonnya lebih besar daripada judulnya, jadi kotak barisnya lebih tinggi
     | — dan karena kedua kotak mulai dari atas yang sama (align-items:
     | flex-start), pusat GAMBAR ikonnya jatuh lebih tinggi daripada pusat
     | judulnya. Terukur 1,8px, dan terlihat: ikonnya seperti melayang di
     | antara judul dan keterangannya. Dilaporkan pemilik proyek.
     |
     | Yang menutupnya: kotak ikon setinggi SATU baris judul, isinya
     | ditengahkan di dalamnya. Dua pusat yang dihitung dari tinggi yang sama
     | tidak bisa berselisih — karena itu line-height judulnya ditulis
     | EKSPLISIT; diwariskan, angka di sini menebak.
     |
     | Terukur 0 dengan tests/browser/periksa-ikon-sejajar.js; tujuh angka
     | periksa-rapi.js buta terhadapnya — tidak ada yang tertimpa, kosong,
     | maupun menggulir.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php')
    );

    $gaya = sumberGayaBayar();

    expect($gaya)->toMatch('/\.sw-bayar-blok \.sw-bantu-cara i\s*\{[^}]*align-items:\s*center/s')
        ->and($gaya)->toMatch('/\.sw-bayar-blok \.sw-bantu-cara i\s*\{[^}]*height:\s*calc\(\.88rem \* 1\.5\)/s')
        // Tanpa yang satu ini tingginya di atas cuma angka yang kebetulan.
        ->and($gaya)->toMatch('/\.sw-bayar-blok \.sw-bantu-cara b\s*\{[^}]*line-height:\s*1\.5/s');
});

test('catatan memanjang mengisi sisa tinggi kartu penyewa', function () {
    /*
     | Kartu Penyewa lebih pendek daripada Unit & Jadwal di sebelahnya, dan
     | .dsb-rak merentangkannya setinggi tetangga itu — sisanya jatuh sebagai
     | petak putih di dalam tepinya sendiri, terukur 84px di 1280 dan 103px di
     | 1440, tepat di bawah kotak Catatan.
     |
     | Sempat ditutup dengan align-items: start (kartunya berhenti
     | direntangkan). Pemilik proyek minta bentuk lain: kedua kartu tetap sama
     | tinggi dan sisanya diberikan kepada Catatan. Jadi yang dijaga di sini
     | kotak Catatan yang tumbuh — bukan kartu yang menyusut.
     |
     | Tidak satu pun dari tujuh angka melihat lubang ini, dan
     | periksa-lubang.js juga tidak — ia mengukur lebar. Terukur 0 dengan
     | tests/browser/periksa-lubang-tegak.js di 390/768/1280/1440.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php')
    );

    // Tumbuhnya dari flex, dan hanya bisa tumbuh kalau wadahnya pun flex.
    expect($sumber)->toMatch('/\.sw-baru \.sw-catatan\s*\{[^}]*flex:\s*1 1 auto/s')
        ->and($sumber)->toMatch('/\.sw-baru \.sw-catatan\s*\{[^}]*flex-direction:\s*column/s')
        ->and($sumber)->toMatch('/\.sw-baru \.sw-catatan textarea\.dsb-isian\s*\{[^}]*flex:\s*1 1 auto/s');

    /*
     | Dan ia DI LUAR .row g-3 — di dalam kisi berbungkus, memberi flex pada
     | satu kolom ikut merenggangkan kolom lain pada baris yang sama.
     */
    $isi = substr($sumber, strpos($sumber, 'Penyewa</h2>'));
    // Patokannya tag UTUH: kalau cuma atributnya, <div milik catatan sendiri
    // ikut terhitung dan menutupi selisih yang sedang diukur.
    $catatan = strpos($isi, '<div class="sw-catatan">');
    $row = strpos($isi, 'class="row g-3"');

    expect($catatan)->not->toBeFalse('Medan catatan tidak lagi memakai .sw-catatan.')
        ->and($catatan)->toBeGreaterThan($row);

    /*
     | "Sesudah pembuka row" saja tidak cukup — medan di DALAM row juga ada
     | sesudahnya. Yang membedakan: row-nya sudah DITUTUP atau belum.
     |
     | Potongannya mulai di tengah tag <div class="row g-3">, jadi <div milik
     | row sendiri tidak ikut terhitung sementara </div>-nya ikut. Row tertutup
     | berarti tepat satu penutup berlebih; kalau catatannya masih di dalam,
     | jumlahnya seimbang. Dihitung, bukan dilihat dari indentasi — indentasi
     | berubah oleh perapian berkas tanpa mengubah susunannya.
     */
    $potong = substr($isi, $row, $catatan - $row);

    expect(substr_count($potong, '</div>'))->toBe(
        substr_count($potong, '<div') + 1,
        'Medan catatan masih di dalam .row g-3 — di sana flex-nya ikut merenggangkan kolom lain.'
    );

    // Dan jaraknya ke medan di atasnya tetap sama dengan jarak g-3 (1rem).
    expect($sumber)->toMatch('/\.sw-baru \.sw-catatan\s*\{[^}]*margin-top:\s*1rem/s');

    /*
     | Tingginya tidak boleh runtuh saat kartunya TIDAK direntangkan (ponsel,
     | kartu bertumpuk): di situ tidak ada sisa tinggi untuk dibagi, dan
     | textarea ber-flex tanpa dasar bisa menyusut sampai satu baris.
     */
    expect($sumber)->toMatch('/\.sw-baru \.sw-catatan textarea\.dsb-isian\s*\{[^}]*min-height:\s*5\.75rem/s');
});

/* ------------------------------------------------- Bantu bayar */

/*
 | Teleponnya belum ditutup saat kartu "Penyewaan tercatat" muncul, dan
 | pertanyaan berikutnya selalu sama: "bayarnya ke mana?".
 |
 | Sebelum seksi ini ada, jawabannya menuntut admin membuka halaman detail di
 | tab lain, atau mengetik nomor rekening dari ingatan. Yang kedua itu yang
 | paling mahal: satu digit salah memindahkan uang penyewa ke rekening orang
 | lain, dan tidak ada yang bisa menariknya kembali.
 */

test('sesudah simpan, kedua jalur bayar ditawarkan', function () {
    /*
     | Yang dicari kalimat SUB-nya, bukan judul "Bantu bayar".
     |
     | Judulnya juga tertulis sebagai komentar di blok <style> halaman ini —
     | dan blok itu selalu ikut terkirim. Penjaga versi pertama memakai judul
     | itu dan karena itu LULUS walau seluruh seksinya tidak tergambar; yang
     | dicocokkannya komentar CSS.
     */
    sewaBaruTersimpan()
        ->assertSee('dari sini, tanpa pindah halaman')
        ->assertSee('Transfer bank')
        ->assertSee('Lewat DOKU');
});

test('nomor rekening datang dari Orcha, tidak diketik di lemon', function () {
    /*
     | Dua salinan nomor rekening adalah dua nomor yang bisa berbeda, dan yang
     | membacakannya lewat telepon tidak punya cara tahu mana yang benar.
     |
     | Dibuktikan dengan MENGUBAH nomornya di Orcha: kalau lemon menyimpan
     | salinannya sendiri, yang tergambar tetap nomor lama.
     */
    sewaBaruTersimpan(['pembayaran' => [
        'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
        'rekening_admin' => ['bank' => 'BCA', 'nomor' => '8880001111', 'atas_nama' => null],
    ]])
        ->call('pilihCara', 'transfer')
        ->assertSee('8880001111')
        ->assertSee('BCA')
        ->assertDontSee('1370027110804');
});

test('nama penerima diturunkan, bukan ditulis ulang di rekening', function () {
    // rekening_admin.atas_nama sengaja null di Orcha. Yang berlaku nama yang
    // sudah dipakai kwitansi dan surel tagihan — satu nama untuk satu
    // rekening.
    sewaBaruTersimpan(['pembayaran' => [
        'atas_nama' => 'PT NAMA LAIN',
        'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1370027110804', 'atas_nama' => null],
    ]])
        ->call('pilihCara', 'transfer')
        ->assertSee('PT NAMA LAIN');
});

test('DOKU yang mati menghilangkan jalurnya, transfer tetap ada', function () {
    /*
     | Tombol yang pasti gagal lebih buruk daripada tombol yang tidak ada:
     | admin yang menekannya sambil berbicara di telepon mendapat galat yang
     | tidak bisa ia jelaskan kepada penyewa.
     */
    sewaBaruTersimpan(['doku' => ['aktif' => false, 'metode' => []]])
        ->assertSee('Transfer bank')
        ->assertDontSee('Lewat DOKU');
});

test('tanpa rekening di Orcha, jalur transfer hilang dan DOKU tetap ada', function () {
    sewaBaruTersimpan(['pembayaran' => ['atas_nama' => 'PT ASTHANA CIPTA MANDIRI']])
        ->assertSee('Lewat DOKU')
        ->assertDontSee('Transfer bank');
});

test('tanpa keduanya seksinya hilang, pesanannya TETAP tercatat', function () {
    /*
     | Orcha tak terjangkau berarti rekening dan daftar channel sama-sama
     | kosong. Panel berbingkai tanpa isi terbaca sebagai fitur rusak — dan
     | yang penting di layar itu justru hal lain: pesanannya SUDAH tersimpan,
     | dan kodenya harus tetap terbaca.
     */
    sewaBaruTersimpan([
        'doku' => ['aktif' => false, 'metode' => []],
        'pembayaran' => ['atas_nama' => 'PT ASTHANA CIPTA MANDIRI'],
    ])
        // Kalimat sub-nya lagi, bukan judulnya — lihat uji pertama seksi ini.
        ->assertDontSee('dari sini, tanpa pindah halaman')
        ->assertSee('SK-2612-ABC123');
});

test('pesan WhatsApp transfer menyebut rekening, kode, dan menyebut angkanya PERKIRAAN', function () {
    /*
     | Yang dihitung Orcha memang perkiraan — belum termasuk BBM, tol, parkir,
     | dan tiket masuk. Menyebutnya "total yang harus ditransfer" lewat
     | WhatsApp membuat selisih di akhir sewa jadi tuduhan menaikkan harga,
     | dan yang menanggungnya admin yang sama.
     */
    $pesan = sewaBaruTersimpan()->instance()->pesanTransfer();

    expect($pesan)->toContain('1370027110804')
        ->and($pesan)->toContain('PT ASTHANA CIPTA MANDIRI')
        ->and($pesan)->toContain('SK-2612-ABC123')
        ->and($pesan)->toContain('Perkiraan total')
        ->and($pesan)->toContain('Rp 350.000');
});

test('slip rekening tidak melebar sampai separuh layar kosong', function () {
    /*
     | Bentuk pertama menumpuk BANK / NOMOR REKENING / ATAS NAMA sebagai baris
     | selebar panel. Terukur dengan tests/browser/sisa-kanan.js (mengukur
     | TINTA lewat Range, bukan kotak elemen — kotaknya memang selebar baris
     | walau tulisannya pendek): sisa putih di kanan baris rekening 401px di
     | 1280 dan 722px di 1440. Nomor 13 digit menggantung sendirian di kiri
     | lajur selebar itu justru lebih sulit dibacakan, bukan lebih mudah.
     |
     | Bentuknya sekarang dua lajur: slip rekening dibatasi di kiri, keterangan
     | dan tombol WhatsApp mengambil sisanya. Sesudahnya sisa putih .sw-rek 0px
     | di 390/768/1280/1440.
     |
     | Lebarnya 19rem sampai 22 Des 2026, lalu 20rem — dan sebabnya diukur:
     | pada 19rem baris nomornya 270px sementara nomor + tombol Salin butuh
     | 277px, jadi tombolnya membungkus ke baris sendiri dan menempel kanan.
     | Angkanya TIDAK dikunci di penjaga ini: yang dijaga dua lajurnya dan
     | lebar yang cukup, bukan satu angka yang akan berubah lagi begitu nomor
     | rekening atau fontnya berganti. Penjaga yang mengunci angka memaksa
     | orang berikutnya menyuntingnya tanpa tahu kenapa angkanya begitu.
     */
    $sumber = sumberGayaBayar();

    expect($sumber)->toMatch('/\.sw-bayar-blok \.sw-transfer\s*\{[^}]*display:\s*grid/s');

    preg_match(
        '/@media \(min-width: 768px\)\s*\{\s*\.sw-bayar-blok \.sw-transfer\s*\{[^}]*'
        .'grid-template-columns:\s*minmax\(0, ([\d.]+)rem\) minmax\(0, 1fr\)/s',
        $sumber,
        $c
    );

    expect($c[1] ?? null)->not->toBeNull(
        'Panel transfer tidak lagi dua lajur — slipnya kembali melebar sepanjang panel.'
    );

    // 20rem = 320px; dikurangi padding slip 32px tersisa 288px, sementara
    // nomor + gap + tombol terukur 277px. Di bawah itu tombolnya membungkus.
    expect((float) $c[1])->toBeGreaterThanOrEqual(20.0);

    // Slipnya tetap berbingkai sendiri; itu yang membuatnya terbaca sebagai
    // sesuatu yang disalin, bukan sebagai paragraf.
    expect($sumber)->toMatch('/\.sw-bayar-blok \.sw-rek\s*\{[^}]*border:\s*1px solid/s');
});

test('jalur transfer tidak memakai bingkai bersarang', function () {
    /*
     | .sw-bantu-panel memberi bingkai + latar. Slip rekening juga. Dua bingkai
     | bersarang dengan jarak 14px di antaranya membuat lajurnya tampak
     | ditempel di dalam kotak lain, dan di 1280 bingkai luarnya meninggalkan
     | pita putih sepanjang 400px di kanan isinya.
     |
     | Dibuktikan dari KELUARAN, bukan dari sumber: jalur DOKU masih memakai
     | .sw-bantu-panel, dan kelasnya tetap ada di blok <style> yang selalu
     | ikut terkirim — jadi mencari di sumber akan lulus hampa.
     */
    sewaBaruTersimpan()
        ->call('pilihCara', 'transfer')
        ->assertSee('sw-transfer', false)
        ->assertDontSee('class="sw-bantu-panel"', false);
});

test('nomor dan tombol Salin tetap sebaris di lebar ponsel', function () {
    /*
     | Tombol Salin yang terlempar ke baris sendiri meninggalkan ±160px putih
     | di kanannya di 390 — lubang yang persis diminta hilang. Dua hal yang
     | menahannya, dan keduanya harus ada: nomornya dikecilkan di bawah 576px
     | supaya keduanya muat sebaris, dan tombolnya didorong ke tepi kanan slip
     | supaya tidak ada sisa menganggur di antara keduanya.
     |
     | Terukur: sisa putih .sw-rek 40px → 0px di 390.
     */
    $sumber = file_get_contents(
        resource_path('views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php')
    );

    $sumber = sumberGayaBayar();

    expect($sumber)->toMatch(
        '/@media \(max-width: 575\.98px\)\s*\{\s*\.sw-bayar-blok \.sw-rek-nomor\s*\{[^}]*font-size:/s',
        'Nomornya tidak lagi dikecilkan di ponsel — tombol Salin terlempar ke baris sendiri.'
    )->and($sumber)->toMatch(
        '/\.sw-bayar-blok \.sw-salin\s*\{[^}]*margin-left:\s*auto/s',
        'Tombol Salin tidak lagi menempel tepi kanan slip.'
    );

    // Dan nomornya tetap jauh lebih besar daripada teks biasa — itu alasan
    // ia dibuat besar sejak awal: dibacakan digit per digit lewat telepon.
    preg_match('/@media \(max-width: 575\.98px\)\s*\{\s*\.sw-bayar-blok \.sw-rek-nomor\s*\{([^}]*)\}/s', $sumber, $m);
    preg_match('/font-size:\s*([\d.]+)rem/', $m[1] ?? '', $ukuran);

    expect((float) ($ukuran[1] ?? 0))->toBeGreaterThanOrEqual(1.0);
});

/* ------------------------------------------------- DP 30% & cicilan */

/*
 | Permintaan pemilik proyek 22 Des 2026: "untuk pembayaran yang dibantu admin
 | — transfer atau DOKU — DP-nya sama seperti pendaftaran trip yaitu 30%, dan
 | bisa dibuat cicilan juga, minimal total 1 juta baru bisa cicilan".
 |
 | Kedua angkanya hidup di Orcha dan TIDAK disalin ke lemon:
 | orcha.pembayaran.dp_persen dan orcha.pembayaran.angsuran.tangga. Salinan
 | kedua akan ketinggalan diubah, dan yang membacakannya lewat telepon tidak
 | punya cara tahu mana yang benar.
 */

/** Pesanan yang cukup besar untuk dicicil, lengkap dengan jawaban /angsuran. */
function sewaBaruBesar(array $angsuran = []): \Livewire\Features\SupportTesting\Testable
{
    /*
     | Bentuknya PERSIS jawaban Orcha sejak 22 Des 2026, dan tiap angkanya
     | menular ke layar:
     |
     |   - termin menghitung uang muka sebagai yang PERTAMA, cicilan tidak.
     |     Jadi 3 termin = 2 cicilan, dan itu yang ditulis di tombol.
     |   - pilihan dimulai dari 3 termin, bukan 2: lantai sewa sekarang dua
     |     cicilan. Fake yang masih menawarkan 2 termin membuat penjaga hijau
     |     untuk tombol yang di dunia nyata tidak pernah terbit.
     |   - uang muka 1.500.000 dari total 5.000.000, sisanya 3.500.000 dibagi
     |     rata dan dibulatkan ke ribuan — sisa pembulatan jatuh ke termin
     |     TERAKHIR, sama dengan RencanaAngsuran::susun().
     */
    $dp = ['urutan' => 1, 'label' => 'Uang muka 30%', 'nominal' => 1_500_000,
        'nominal_teks' => 'Rp 1.500.000', 'jatuh_tempo' => '2026-12-23'];

    $dua = [$dp,
        ['urutan' => 2, 'label' => 'Angsuran ke-1', 'nominal' => 1_750_000,
            'nominal_teks' => 'Rp 1.750.000', 'jatuh_tempo' => '2027-01-06'],
        ['urutan' => 3, 'label' => 'Angsuran ke-2', 'nominal' => 1_750_000,
            'nominal_teks' => 'Rp 1.750.000', 'jatuh_tempo' => '2027-01-20'],
    ];

    $tiga = [$dp,
        ['urutan' => 2, 'label' => 'Angsuran ke-1', 'nominal' => 1_167_000,
            'nominal_teks' => 'Rp 1.167.000', 'jatuh_tempo' => '2027-01-06'],
        ['urutan' => 3, 'label' => 'Angsuran ke-2', 'nominal' => 1_167_000,
            'nominal_teks' => 'Rp 1.167.000', 'jatuh_tempo' => '2027-01-20'],
        ['urutan' => 4, 'label' => 'Angsuran ke-3', 'nominal' => 1_166_000,
            'nominal_teks' => 'Rp 1.166.000', 'jatuh_tempo' => '2027-02-03'],
    ];

    $jadwal = $dua;

    return sewaBaruTersimpan([], [
        '*/api/v1/penyewaan/31/angsuran' => Http::response(['data' => array_merge([
            'maks_termin' => 4, 'maks_cicilan' => 3,
            'min_termin' => 3, 'min_cicilan' => 2,
            'boleh_diangsur' => true, 'lunas' => false,
            'total' => 5_000_000, 'total_teks' => 'Rp 5.000.000', 'alasan' => null,
            'pilihan' => [
                ['jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'termin' => $dua],
                ['jumlah_termin' => 4, 'jumlah_cicilan' => 3, 'termin' => $tiga],
            ],
            'rencana' => null,
        ], $angsuran)]),
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi',
            'nama_kendaraan' => 'Hiace Uji', 'whatsapp' => '0812-3456-7890',
            'estimasi_biaya' => 5_000_000,
            'tagihan' => [
                'total' => 5_000_000, 'total_teks' => 'Rp 5.000.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 5_000_000, 'sisa_teks' => 'Rp 5.000.000',
                'dp' => 1_500_000, 'dp_teks' => 'Rp 1.500.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => 'dp',
            ],
        ]], 201),
    ]);
}

test('uang muka menyebut ANGKANYA, bukan cuma istilahnya', function () {
    /*
     | "Uang muka" tanpa nominal bukan uang muka, cuma istilah — dan yang
     | membacakannya lewat telepon harus menyebut angkanya. Sebelum ini admin
     | memilih "Uang muka (DP)" tanpa tahu berapa yang akan ditagihkan, lalu
     | menunggu halaman DOKU terbit untuk mengetahuinya.
     */
    $html = sewaBaruBesar()->html();

    expect($html)->toContain('Yang ditagih sekarang')
        ->toContain('Rp 1.500.000')
        // Persennya ikut, karena itu yang ditanyakan penyewa berikutnya.
        ->toContain('30%')
        // Dan konteksnya: 1,5 juta dari berapa.
        ->toContain('Rp 5.000.000');
});

test('lemon TIDAK menghitung 30% sendiri', function () {
    /*
     | Dibuktikan dengan mengubah angkanya di Orcha: kalau lemon menghitung
     | sendiri dari total, yang tergambar tetap 1.500.000.
     |
     | Dua tempat yang menghitung uang muka adalah dua tempat yang bisa
     | berbeda, dan selisihnya baru ketahuan saat penyewa sudah mentransfer.
     */
    $html = sewaBaruTersimpan([], [
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi',
            'nama_kendaraan' => 'Avanza Uji', 'whatsapp' => '0812-3456-7890',
            'estimasi_biaya' => 5_000_000,
            'tagihan' => [
                'total' => 5_000_000, 'total_teks' => 'Rp 5.000.000',
                'sisa' => 5_000_000, 'sisa_teks' => 'Rp 5.000.000', 'sudah' => 0,
                // Study tour memakai 25%. Angkanya datang dari sana, bukan dari sini.
                'dp' => 1_250_000, 'dp_teks' => 'Rp 1.250.000', 'dp_persen' => 25,
                'lunas' => false,
            ],
        ]], 201),
    ])->html();

    expect($html)->toContain('Rp 1.250.000')
        ->toContain('25%')
        ->not->toContain('Rp 1.500.000');
});

test('pelunasan menyebut SISANYA, bukan totalnya', function () {
    // Beda keduanya baru terasa setelah ada uang yang masuk — dan di situlah
    // menagih "total" berarti menagih dua kali untuk bagian yang sama.
    $html = sewaBaruTersimpan([], [
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi',
            'nama_kendaraan' => 'Avanza Uji', 'whatsapp' => '0812-3456-7890',
            'estimasi_biaya' => 5_000_000,
            'tagihan' => [
                'total' => 5_000_000, 'total_teks' => 'Rp 5.000.000',
                'sudah' => 1_500_000, 'sisa' => 3_500_000, 'sisa_teks' => 'Rp 3.500.000',
                'dp' => 1_500_000, 'dp_teks' => 'Rp 1.500.000', 'dp_persen' => 30,
                'lunas' => false,
            ],
        ]], 201),
    ])->set('bantuJenis', 'pelunasan')->html();

    expect($html)->toContain('Rp 3.500.000');
});

test('cicilan ditawarkan HANYA kalau Orcha mengizinkan', function () {
    /*
     | Ambang sejuta hidup di orcha.pembayaran.angsuran.tangga. Lemon tidak
     | memeriksanya sendiri — pilihan yang ditawarkan lalu ditolak servernya
     | sendiri membuat admin menjanjikan sesuatu di telepon yang tidak bisa
     | ia tepati semenit kemudian.
     */
    expect(sewaBaruBesar()->html())->toContain('Cicilan — dibayar bertahap');
});

test('di bawah ambang, cicilan TIDAK ditawarkan', function () {
    /*
     | Pembanding uji di atas, dan ujinya SENDIRI — bukan dua Http::fake
     | dalam satu uji. Pemalsuan HTTP menumpuk: panggilan kedua menambah
     | stub, tidak menggantinya, dan yang cocok duluan tetap yang didaftarkan
     | lebih dulu. Dicoba, dan hasilnya pesanan 350 ribu menjawab dengan
     | jawaban milik pesanan lima juta.
     |
     | Pesanan contoh bawaan: 350.000, di bawah ambang sejuta.
     */
    expect(sewaBaruTersimpan()->html())->not->toContain('Cicilan — dibayar bertahap');
});

test('alasan cicilan ditolak DISEBUTKAN, bukan disembunyikan', function () {
    /*
     | Penyewa di telepon baru saja menanyakannya, dan admin butuh
     | kalimatnya sekarang. Pilihan yang hilang tanpa penjelasan membuatnya
     | menjawab "sepertinya tidak bisa" — jawaban yang tidak bisa dipercaya
     | penyewa maupun admin berikutnya.
     */
    $html = sewaBaruTersimpan()->html();

    expect($html)->toContain('Belum bisa dicicil')
        // Kalimatnya DARI ORCHA, bukan dirakit di lemon: ambangnya disebut di
        // sana, dan lemon yang merakitnya sendiri akan menyebut angka lain
        // begitu tangganya diubah.
        ->toContain('di bawah ambang angsuran');
});

test('jadwal cicilan terlihat SEBELUM rencananya dibuat', function () {
    /*
     | Menjanjikan "boleh 3×" tanpa menyebut nominalnya adalah janji yang
     | tidak bisa dinilai orang yang sedang menghitung kemampuannya.
     */
    $html = sewaBaruBesar()
        ->set('bantuJenis', 'cicilan')
        ->set('cicilanTermin', 3)
        ->html();

    expect($html)->toContain('Rp 1.750.000')
        // Termin pertama disebut UANG MUKA, bukan "Cicilan ke-1": rencana 3×
        // berarti uang muka plus dua cicilan, dan menyebut yang pertama
        // sebagai cicilan membuat penyewa mengira ada empat pembayaran.
        ->toContain('Uang muka')
        ->toContain('Cicilan ke-2');
});

test('petak nominal tidak pernah cuma tanda pisah', function () {
    /*
     | Kotak berjudul "Nominalnya" yang isinya satu garis adalah petak kosong
     | — dan petak kosong di layar ini terbaca sebagai layar rusak, lalu admin
     | menekan tombolnya lagi untuk "memperbaiki". Yang keluar kalimat yang
     | menyebut langkah yang kurang.
     |
     | Terukur di 1280: kotaknya ada dan isinya "—" sebelum ini.
     */
    $cicilan = sewaBaruBesar()->set('bantuJenis', 'cicilan');

    expect($cicilan->instance()->nominalDitagihTeks())->toBe('setelah rencananya dibuat');
    expect($cicilan->html())->toContain('setelah rencananya dibuat');

    /*
     | DIBALIK 22 Des 2026: jenis "sebagian" tidak lagi memakai kalimat sama
     | sekali — kartu "Nominalnya" pada jenis itu BERISI kotak isiannya.
     |
     | Kalimat lamanya, "sebutkan di bawah", menunjuk medan terpisah yang
     | sudah tidak ada; dan medan itu dibuang karena terukur meninggalkan
     | 482px menganga di kanannya pada 1280. Yang dijaga di sini: kartunya
     | memuat isiannya, dan TIDAK memuat kalimat yang menyuruh melihat ke
     | tempat yang sudah kosong.
     */
    $sebagian = sewaBaruBesar()->set('bantuJenis', 'sebagian');
    $isiSebagian = $sebagian->html();

    expect($isiSebagian)->toContain('sw-bantu-nominal')
        ->and($isiSebagian)->not->toContain('sebutkan di bawah')
        // Dan BUKAN petak kosong: '—' tidak pernah sampai ke layar untuk
        // jenis ini, karena cabang teksnya tidak dirender sama sekali.
        ->and($isiSebagian)->not->toContain('<b>—</b>');
});

test('pilihan 2x dan 3x dibedakan oleh cicilan SESUDAH uang muka', function () {
    /*
     | Termin pertama selalu uang muka, nominalnya sama di semua pilihan —
     | menyebutnya membuat 2× dan 3× terbaca persis sama ("mulai Rp
     | 1.500.000" dua kali), dan admin memilih tanpa ada yang membedakan.
     | Terlihat di tangkapan 390 dan 1280, bukan di tujuh angka.
     */
    $html = sewaBaruBesar()->set('bantuJenis', 'cicilan')->html();

    expect($html)->toContain('Rp 1.750.000 tiap kali')
        ->toContain('Rp 1.167.000 tiap kali')
        /*
         | Dan BUKAN "lalu 2× …". Sejak angka di tombolnya berarti jumlah
         | cicilan (22 Des 2026), menyebut jumlahnya lagi di bawahnya cuma
         | mengulang angka yang sama dua kali dengan kata berbeda — dan
         | pembacanya berhenti untuk memastikan keduanya memang sama.
         */
        ->not->toContain('lalu 2×');
});

test('rencana cicilan dibuat lewat Orcha, jumlah terminnya dikirim', function () {
    $komponen = sewaBaruBesar()
        ->set('bantuJenis', 'cicilan')
        ->set('cicilanTermin', 3)
        ->call('buatRencanaCicilan');

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/penyewaan/31/angsuran')
        && $r['jumlah_termin'] === 3);

    $komponen->assertDispatched('order-updated');
});

test('belum memilih berapa kali: tidak ada yang dikirim ke Orcha', function () {
    // Kalimatnya menyebut langkah yang kurang, bukan "gagal".
    sewaBaruBesar()
        ->set('bantuJenis', 'cicilan')
        ->call('buatRencanaCicilan')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/angsuran'));
});

test('cicilan dikirim ke Orcha sebagai jenis angsuran', function () {
    /*
     | Kata layarnya "cicilan" karena itu kata yang dipakai penyewa; nama
     | jenis di API tetap "angsuran" karena itu nama yang sama dengan jalur
     | trip. Menggantinya berarti migrasi tanpa menambah satu pun kejelasan.
     */
    sewaBaruBesar(['rencana' => [
        'id' => 9, 'jumlah_termin' => 3, 'catatan' => null,
        'termin' => [
            ['urutan' => 1, 'nominal' => 1_500_000, 'nominal_teks' => 'Rp 1.500.000',
                'jatuh_tempo' => '2026-12-23', 'kurang' => 1_500_000, 'status' => 'menunggu'],
        ],
    ]])
        ->set('bantuJenis', 'cicilan')
        ->call('buatkanTagihan');

    Http::assertSent(fn ($r) => str_contains($r->url(), '/bayar-doku')
        && $r['jenis'] === 'angsuran');
});

test('cicilan tanpa rencana ditolak SEBELUM Orcha dihubungi', function () {
    /*
     | Orcha menjawab "Tidak ada tagihan yang bisa dibayar untuk pilihan itu"
     | — benar, tapi tidak memberi tahu admin apa yang harus ia lakukan. Yang
     | di sini menyebut langkahnya, dan muncul sebelum ada yang menunggu.
     */
    sewaBaruBesar()
        ->set('bantuJenis', 'cicilan')
        ->call('buatkanTagihan')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), '/bayar-doku'));
});

test('pesan WhatsApp transfer menyebut uang mukanya, bukan cuma totalnya', function () {
    /*
     | Sebelum ini pesannya cuma menyebut total, dan admin yang sudah
     | menyepakati "DP dulu ya" lewat telepon mengirim angka penuh — penyewa
     | lalu mentransfer seluruhnya atau, lebih sering, tidak mentransfer sama
     | sekali karena uangnya belum ada.
     */
    $pesan = sewaBaruBesar()->instance()->pesanTransfer();

    expect($pesan)->toContain('Uang mukanya 30% = Rp 1.500.000')
        // Perkiraan totalnya TETAP disebut: yang dihitung Orcha belum
        // termasuk BBM, tol, parkir, dan tiket masuk.
        ->and($pesan)->toContain('Perkiraan total')
        ->and($pesan)->toContain('Rp 5.000.000');
});

test('pesan WhatsApp mengikuti pilihan, bukan selalu uang muka', function () {
    $komponen = sewaBaruBesar()->set('bantuJenis', 'pelunasan');

    expect($komponen->instance()->pesanTransfer())
        ->toContain('Yang ditransfer Rp 5.000.000 — seluruh sisanya.');
});

test('catat satu lagi membuang rencana cicilan pesanan sebelumnya', function () {
    /*
     | Rencana itu milik pesanan yang TADI. Dibawa ke pesanan berikutnya,
     | admin melihat jadwal milik orang lain di layar yang judulnya nama
     | penyewa baru — dan membacakannya.
     */
    sewaBaruBesar()
        ->set('bantuJenis', 'cicilan')
        ->set('cicilanTermin', 3)
        ->call('lagi')
        ->assertSet('cicilanTermin', 0)
        ->assertSet('bantuJenis', 'dp');
});

test('pilihan VA atau QRIS ikut dikirim ke Orcha', function () {
    // Inti permintaannya: "jika dengan doku maka ada pilihan lagi mau dengan
    // VA atau QRIS". Daftarnya datang dari Orcha, mengikuti yang dinyalakan
    // di dasbor DOKU — tidak disalin ke lemon.
    sewaBaruTersimpan([], [
        '*/api/v1/penyewaan/31/bayar-doku' => Http::response(['data' => [
            'url' => 'https://pay.doku.test/x', 'nominal_teks' => 'Rp 350.000',
            'metode_label' => 'QRIS', 'jenis_label' => 'Uang muka',
        ]]),
    ])
        ->call('pilihCara', 'doku')
        ->assertSee('Virtual Account Mandiri')
        ->assertSee('QRIS')
        ->set('bantuMetode', 'QRIS')
        ->call('buatkanTagihan');

    $isi = collect(Http::recorded())
        ->first(fn ($p) => str_contains($p[0]->url(), 'bayar-doku'))[0]->data();

    expect($isi['metode'])->toBe('QRIS')
        ->and($isi['jenis'])->toBe('dp');
});

test('metode kosong TIDAK dikirim — penyewa memilih sendiri di halaman DOKU', function () {
    /*
     | Kosong bukan kelalaian: yang menjawab "terserah" tetap harus bisa
     | dibuatkan, dan ia menerima halaman DOKU biasa berisi seluruh channel
     | yang aktif. Mengirim metode kosong ke Orcha berarti 422 — daftar
     | channel-nya divalidasi 'in:'.
     */
    sewaBaruTersimpan([], [
        '*/api/v1/penyewaan/31/bayar-doku' => Http::response(['data' => ['url' => 'https://pay.doku.test/x']]),
    ])
        ->call('pilihCara', 'doku')
        ->call('buatkanTagihan');

    $isi = collect(Http::recorded())
        ->first(fn ($p) => str_contains($p[0]->url(), 'bayar-doku'))[0]->data();

    expect($isi)->not->toHaveKey('metode');
});

test('sebagian tanpa nominal ditolak SEBELUM Orcha dihubungi', function () {
    /*
     | Dijaga di lemon juga, walau Orcha menolaknya sendiri: penolakan Orcha
     | datang sebagai toast sesudah satu perjalanan jaringan, dan admin yang
     | sedang berbicara di telepon membacanya sebagai "sistemnya bermasalah".
     | Yang di sini menempel pada isiannya dan muncul tanpa ada yang menunggu.
     */
    sewaBaruTersimpan()
        ->call('pilihCara', 'doku')
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '500')
        ->call('buatkanTagihan')
        ->assertHasErrors('bantuNominal');

    Http::assertNotSent(fn ($p) => str_contains($p->url(), 'bayar-doku'));
});

test('tautan yang jadi tergambar sebagai teks yang bisa disalin', function () {
    /*
     | Yang dikirim admin ke penyewa adalah TAUTANNYA, lewat percakapan yang
     | sedang berjalan. Tombol yang membuka halaman di tab admin tidak
     | menolong sama sekali.
     */
    sewaBaruTersimpan([], [
        '*/api/v1/penyewaan/31/bayar-doku' => Http::response(['data' => [
            'url' => 'https://pay.doku.test/abc123', 'nominal_teks' => 'Rp 350.000',
            'metode_label' => 'Virtual Account Mandiri', 'jenis_label' => 'Uang muka',
        ]]),
    ])
        ->call('pilihCara', 'doku')
        ->call('buatkanTagihan')
        ->assertSee('https://pay.doku.test/abc123')
        ->assertSee('Rp 350.000')
        ->assertSee('Virtual Account Mandiri');
});

test('Orcha menolak: panelnya TETAP terbuka dan alasannya dikabarkan', function () {
    // Ditutup, admin kehilangan pilihan yang baru saja ia sepakati lewat
    // telepon — dan harus menanyakannya ulang.
    sewaBaruTersimpan([], [
        '*/api/v1/penyewaan/31/bayar-doku' => Http::response(
            ['pesan' => 'Pesanan ini sudah lunas.'], 422
        ),
    ])
        ->call('pilihCara', 'doku')
        ->call('buatkanTagihan')
        ->assertSet('bantuCara', 'doku')
        ->assertSet('tagihanBantu', [])
        ->assertDispatched('toast-error');
});

test('menekan jalur yang sama lagi menutup panelnya', function () {
    // Panel yang hanya bisa dibuka memaksa admin menggulir melewatinya setiap
    // kali ia salah tekan.
    sewaBaruTersimpan()
        ->call('pilihCara', 'transfer')
        ->assertSet('bantuCara', 'transfer')
        ->call('pilihCara', 'transfer')
        ->assertSet('bantuCara', '');
});

test('catat satu lagi membuang tagihan dan pilihan bayar yang lama', function () {
    /*
     | Tanpa ini, tautan bayar milik pesanan SEBELUMNYA masih tergambar saat
     | pesanan berikutnya dicatat — dan admin mengirimkannya ke penyewa yang
     | salah. Uangnya masuk ke tagihan orang lain.
     */
    sewaBaruTersimpan([], [
        '*/api/v1/penyewaan/31/bayar-doku' => Http::response(['data' => ['url' => 'https://pay.doku.test/x']]),
    ])
        ->call('pilihCara', 'doku')
        ->set('bantuMetode', 'QRIS')
        ->call('buatkanTagihan')
        ->call('lagi')
        ->assertSet('tagihanBantu', [])
        ->assertSet('bantuCara', '')
        ->assertSet('bantuMetode', '')
        ->assertDontSee('https://pay.doku.test/x');
});

test('panel DOKU dua lajur: kotak channel di kiri, kalimatnya dan tombolnya di kanan', function () {
    /*
     | Cacat nyata 22 Des 2026, dibuktikan dengan probe DOM di 1280 sebelum
     | disentuh: panelnya memakai grid dua kolom tetapi hanya punya SATU anak,
     | jadi kolom keduanya tidak pernah terisi. Terukur 409px putih di kanan
     | kotak pilihan, 410px di kanan keterangannya, dan 561px di kanan
     | tombolnya — di panel setinggi 173px yang separuh kanannya kosong dari
     | atas sampai bawah. Sesudah dibentuk ulang: 1px di ketiganya.
     |
     | Diperiksa dari KELUARAN, bukan dari sumber: kelas .sw-doku-samping juga
     | ada di blok <style> yang selalu ikut terkirim, jadi mencarinya di
     | sumber akan lulus walau markupnya tidak pernah memakainya.
     */
    sewaBaruTersimpan()
        ->call('pilihCara', 'doku')
        ->assertSee('class="sw-doku-medan"', false)
        ->assertSee('class="sw-doku-samping"', false)
        ->assertSee('Mau bayar lewat apa');
});

test('panel DOKU menyebut bahwa pembayarannya TIDAK perlu dicatat lagi', function () {
    /*
     | Satu-satunya beda yang penting antara kedua jalur bukan channel-nya,
     | melainkan siapa yang mencatat uangnya: transfer harus dicatat sendiri
     | di halaman rincian, DOKU tidak. Admin yang mengira keduanya sama akan
     | mencatat pembayaran DOKU sekali lagi dengan tangan — dan tagihannya
     | terbaca lunas dua kali lipat.
     |
     | Kalimatnya sama persis dengan borang tautan di halaman rincian; dua
     | layar yang mengerjakan hal yang sama tidak boleh menjelaskannya dengan
     | dua kalimat yang berbeda.
     */
    sewaBaruTersimpan()
        ->call('pilihCara', 'doku')
        ->assertSee('Tidak ada uang yang berpindah di sini')
        // Potongan yang TIDAK terpotong pergantian baris Blade: kalimatnya
        // dibungkus di sumber, dan menuntut satu kalimat utuh membuat penjaga
        // ini merah setiap kali barisnya dirapikan — bukan setiap kali artinya
        // berubah.
        ->assertSee('Pembayarannya tercatat sendiri begitu');

    // Jalur transfer menyatakan KEBALIKANNYA, dan itu harus tetap begitu.
    sewaBaruTersimpan()
        ->call('pilihCara', 'transfer')
        ->assertSee('masih harus dicatat sendiri di halaman')
        ->assertDontSee('Tidak ada uang yang berpindah di sini');
});

test('tautan yang sudah jadi sebaris dengan tombol kirimnya', function () {
    /*
     | Dipisah ke dua baris, keduanya meninggalkan lubang: kotak tautan yang
     | melar sendirian menyisakan ±310px putih di kanannya pada 1280, dan
     | tombol WhatsApp di baris berikutnya ±560px.
     |
     | Sejak 22 Des 2026 ketiganya duduk DI DALAM satu bilah putih
     | (.sw-hasil-bilah), bentuk yang sama dengan panel tagihan pendaftaran
     | trip. <code> yang boleh mengalah duluan (flex-basis 12rem + min-width:0)
     | adalah yang menahan tombolnya tidak ikut menyusut di bawah target
     | sentuh.
     */
    expect(sumberGayaBayar())
        ->toMatch('/\.sw-hasil-bilah\s*\{[^}]*display:\s*flex/s')
        ->toMatch('/\.sw-hasil-bilah code\s*\{[^}]*min-width:\s*0/s')
        // Tombolnya TIDAK boleh menyusut: itu yang membedakannya dari <code>.
        ->toMatch('/\.sw-hasil-bilah \.dsb-tombol\s*\{[^}]*flex:\s*0 0 auto/s')
        // Dan di bawah 768 bilahnya MENUMPUK, bukan memampatkan isinya.
        ->toMatch('/\.sw-hasil-bilah\s*\{\s*flex-direction:\s*column/s');

    sewaBaruTersimpan([], [
        '*/api/v1/penyewaan/31/bayar-doku' => Http::response(['data' => [
            'url' => 'https://pay.doku.test/abc', 'nominal_teks' => 'Rp 350.000',
        ]]),
    ])
        ->call('pilihCara', 'doku')
        ->set('bantuMetode', 'QRIS')
        ->call('buatkanTagihan')
        ->assertSee('class="sw-hasil-bilah"', false)
        ->assertSee('https://pay.doku.test/abc');
});

test('tombol Salin tidak berubah lebar saat labelnya berganti jadi Tersalin', function () {
    /*
     | Dilaporkan pemilik proyek 22 Des 2026: "ketika di klik salin button
     | tulisan salin nya kenapa jadi turun ke bawah?". Sebabnya terukur, bukan
     | diduga: "Salin" jadi "Tersalin" menambah tiga huruf, baris nomornya
     | flex-wrap, dan tombol yang melewati batas turun ke baris sendiri —
     | lalu menempel kanan karena margin-left:auto. Yang baru menekannya
     | membaca itu sebagai layar rusak, tepat saat ia membacakan nomor
     | rekening lewat telepon.
     |
     | Yang menahannya kata terpanjang yang IKUT DIRENDER tapi tak terlihat,
     | menumpuk di petak grid yang sama. Lebarnya ditentukan peramban.
     | min-width yang ditebak akan basi begitu font atau kata gantinya
     | berubah, dan basinya baru ketahuan saat ada yang menekan tombolnya.
     |
     | Terukur sesudahnya: lebar tombol 84px pada KEDUA keadaan, dan
     | posisi atasnya tidak bergeser satu piksel pun di 390/768/1280.
     */
    foreach (['sewa-baru', 'bantu-bayar'] as $layar) {
        $isi = file_get_contents(
            resource_path("views/livewire/pages/admin/orcha/penyewaan/{$layar}.blade.php")
        );

        $tanpaKomentar = preg_replace('/\{\{--.*?--\}\}/s', '', $isi);

        expect($tanpaKomentar)
            ->toContain('<span class="sw-salin-kata">')
            // aria-hidden: pembaca layar tidak boleh mendengar kata itu dua kali.
            ->toContain('<span class="sw-salin-ukur" aria-hidden="true">Tersalin</span>');
    }

    $gaya = sumberGayaBayar();

    // Bertumpuk di SATU petak, bukan bersebelahan — bersebelahan justru
    // menggandakan lebarnya, persis kebalikan dari yang dicari.
    expect($gaya)->toMatch('/\.sw-bayar-blok \.sw-salin-kata\s*\{[^}]*display:\s*grid/s')
        ->toMatch('/\.sw-bayar-blok \.sw-salin-kata > \*\s*\{[^}]*grid-area:\s*1 \/ 1/s')
        /*
         | visibility:hidden, BUKAN display:none. display:none membuatnya
         | berhenti menempati ruang — dan ruang itulah satu-satunya alasan ia
         | ada. Kekeliruan yang mudah sekali dilakukan orang berikutnya saat
         | "merapikan" elemen yang tidak terlihat.
         */
        ->toMatch('/\.sw-bayar-blok \.sw-salin-ukur\s*\{[^}]*visibility:\s*hidden/s')
        ->not->toMatch('/\.sw-bayar-blok \.sw-salin-ukur\s*\{[^}]*display:\s*none/s')
        // Labelnya sendiri juga tidak boleh pecah dua baris.
        ->toMatch('/\.sw-bayar-blok \.sw-salin\s*\{[^}]*white-space:\s*nowrap/s');
});

test('kode unik disebut, bukan dilebur diam-diam ke dalam angka yang ditagih', function () {
    /*
     | Dilaporkan pemilik proyek 22 Des 2026: "kenapa kode unik nya tidak
     | tampil?". Potretnya menunjukkan panel yang menagih Rp 135.824 untuk
     | uang muka Rp 135.000 — dan tidak satu pun kata di layar menjelaskan
     | 824-nya dari mana.
     |
     | Ruginya UANG, bukan kerapian. Admin yang membacakan angka itu lewat
     | telepon tanpa tahu asalnya akan MEMBULATKANNYA, dan transfer yang
     | dibulatkan tidak dikenali sendiri oleh gerbangnya: uangnya masuk,
     | pembayarannya tidak pernah tercatat, lalu dicari dengan tangan.
     |
     | Datanya sudah ada sejak lama — TagihanDokuHidup::ringkas() memulangkan
     | nominal_pokok dan kode_unik, dan panel tagihan pendaftaran trip sudah
     | menyebutnya. Yang tertinggal cuma jalur sewa.
     */
    $html = sewaBaruTersimpan([], [
        '*/api/v1/penyewaan/31/bayar-doku' => Http::response(['data' => [
            'url' => 'https://pay.doku.test/abc',
            'nominal_teks' => 'Rp 105.824',
            'nominal_pokok' => 105000,
            'kode_unik' => 824,
        ]]),
    ])
        ->call('pilihCara', 'doku')
        ->set('bantuMetode', 'QRIS')
        ->call('buatkanTagihan')
        ->html();

    expect($html)
        // Petak berlabel, bukan kalimat: label dan keterangannya yang
        // menjadikannya fakta, dan tag pembuka yang LENGKAP jadi jarumnya —
        // lihat catatan di penjaga berikutnya.
        ->toContain('<span class="lbl">Asalnya</span>')
        // Totalnya tetap disebut — itu angka yang benar-benar ditransfer.
        ->toContain('Rp 105.824')
        // Dan asalnya, dua bagian, terbaca terpisah.
        ->toContain('Rp 105.000')
        ->toContain('+ 824')
        // Keterangan yang mencegah pembulatan. Potongan pendek, supaya penjaga
        // ini merah saat ARTINYA hilang — bukan saat barisnya dirapikan.
        ->toContain('jangan dibulatkan')
        ->toContain('angka ini persis');
});

test('kode unik tidak dikarang saat Orcha tidak mengirimnya', function () {
    /*
     | Penjaga ini kebalikan yang di atas, dan ia yang menahan jawaban salah.
     | "Rp 0 + kode unik 0" adalah kalimat yang lebih buruk daripada diam:
     | ia menyebut angka yang tidak pernah dikirim siapa pun, dan admin yang
     | membacanya akan mencarinya di dasbor DOKU.
     */
    $html = sewaBaruTersimpan([], [
        '*/api/v1/penyewaan/31/bayar-doku' => Http::response(['data' => [
            'url' => 'https://pay.doku.test/abc', 'nominal_teks' => 'Rp 105.000',
        ]]),
    ])
        ->call('pilihCara', 'doku')
        ->set('bantuMetode', 'QRIS')
        ->call('buatkanTagihan')
        ->html();

    /*
     | Jarumnya KELAS petaknya, bukan kata "kode unik".
     |
     | Kata itu muncul dua kali lagi di halaman yang sama dan keduanya sah:
     | keterangan di bawah isian nominal ("Kode unik tetap ditambahkan Orcha
     | di atas angka ini") dan komentar CSS di dalam <style> — yang IKUT
     | terkirim ke peramban, tidak seperti komentar Blade. Penjaga yang
     | mencari katanya akan merah untuk alasan yang bukan cacat.
     |
     | Dan jarumnya TAG PEMBUKA yang lengkap, bukan nama kelasnya saja: gaya
     | layar ini ditulis inline di <body>, jadi setiap nama kelas selalu
     | muncul lebih dulu di dalam <style>. Penjaga yang mencari namanya saja
     | hijau atau merah karena gayanya, bukan karena yang tergambar.
     */
    expect($html)->toContain('https://pay.doku.test/abc')
        ->not->toContain('<span class="lbl">Asalnya</span>');
});

test('tautan bayar punya tombol salin, dan tombol itu tidak bergantung nomor WhatsApp', function () {
    /*
     | Dilaporkan pemilik proyek 22 Des 2026: "tombol salin url nya juga
     | belum ada". Sebelum ini tautannya cuma TEKS: menyalinnya berarti
     | menyorot 97 huruf monospace yang membungkus tiga baris, dan tautan
     | DOKU yang tersorot setengah membuka halaman galat di ponsel penyewa.
     |
     | Bagian kedua penjaga ini yang penting: tombolnya DI LUAR percabangan
     | nomor WhatsApp. Pesanan yang nomornya tidak terbaca justru pesanan
     | yang tautannya harus dikirim lewat jalan lain — dan sebelum ini di
     | situlah kotak tautannya berdiri tanpa satu tombol pun.
     */
    $html = sewaBaruTersimpan([], [
        // Tanpa whatsapp: tombol WhatsApp-nya memang tidak boleh tergambar.
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi',
            'nama_kendaraan' => 'Avanza Uji', 'whatsapp' => '',
            'estimasi_biaya' => 350000,
            'tagihan' => [
                'total' => 350000, 'total_teks' => 'Rp 350.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 350000, 'sisa_teks' => 'Rp 350.000',
                'dp' => 105000, 'dp_teks' => 'Rp 105.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => 'dp',
            ],
        ]], 201),
        '*/api/v1/penyewaan/31/bayar-doku' => Http::response(['data' => [
            'url' => 'https://pay.doku.test/abc', 'nominal_teks' => 'Rp 105.000',
        ]]),
    ])
        ->call('pilihCara', 'doku')
        ->set('bantuMetode', 'QRIS')
        ->call('buatkanTagihan')
        ->html();

    expect($html)->toContain('sw-salin-tautan')
        // Yang disalin TAUTANNYA, bukan nomor rekening atau pesan lain.
        ->toContain("salin('https:\\/\\/pay.doku.test\\/abc')")
        ->toContain('Salin tautan')
        // Dan benar: tanpa nomor, tombol WhatsApp-nya tidak ada.
        ->not->toContain('Kirim lewat WhatsApp');
});

test('gaya blok hasil disaring kelasnya sendiri, bukan pembungkus satu layar', function () {
    /*
     | Cacat yang ditemukan sendiri sesudah perubahan 22 Des 2026, lewat
     | pengukuran — bukan dugaan.
     |
     | Gaya petak kode unik dan penahan lebar tombol Salin mula-mula disaring
     | .sw-bayar-blok. Di Catat Sewa itu benar; di halaman Bantu bayar blok
     | hasilnya BERDIRI DI LUAR pembungkus itu (ia kartu sendiri), jadi
     | rule-nya diam-diam tidak berlaku. Akibatnya bukan "kurang rapi":
     | petaknya runtuh jadi teks biasa yang bertindihan dengan kalimat di
     | sebelahnya, dan kata penahan lebar berhenti tak terlihat lalu tercetak
     | dua kali — "Salin tautanSalin tautan". Terukur: tumpangTindih=1 di 768
     | dan 1280, nol sesudah disaring .sw-hasil-tautan.
     |
     | Penjaga ini yang menahan orang berikutnya "merapikannya" kembali ke
     | pembungkus layar, karena di layar yang ia buka hasilnya tampak benar.
     */
    $gaya = sumberGayaBayar();

    expect($gaya)->toMatch('/\.sw-hasil-tautan\s*\{[^}]*background:\s*#f0fdf4/s')
        ->toMatch('/\.sw-hasil-rak\s*\{[^}]*grid-template-columns:\s*repeat\(auto-fit/s')
        ->toMatch('/\.sw-hasil-tautan \.sw-salin-kata\s*\{[^}]*display:\s*grid/s')
        // visibility:hidden, BUKAN display:none — ruang yang ditempatinya
        // adalah satu-satunya alasan kata itu dirender.
        ->toMatch('/\.sw-hasil-tautan \.sw-salin-ukur\s*\{[^}]*visibility:\s*hidden/s')
        ->not->toMatch('/\.sw-hasil-tautan \.sw-salin-ukur\s*\{[^}]*display:\s*none/s');

    // Dan panel itu benar-benar dipakai KEDUA layar, dari SATU berkas.
    // Tanpa bagian ini gayanya bisa benar sementara salah satu layar
    // menggambar bentuknya sendiri lagi — persis keadaan sebelum 22 Des 2026.
    $partial = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/hasil-tautan.blade.php'
    ));

    expect(preg_replace('/\{\{--.*?--\}\}/s', '', $partial))
        ->toContain('class="sw-hasil-tautan"')
        ->toContain('class="sw-hasil-rak"')
        ->toContain('class="sw-hasil-bilah"');

    foreach (['sewa-baru', 'bantu-bayar'] as $layar) {
        $isi = file_get_contents(
            resource_path("views/livewire/pages/admin/orcha/penyewaan/{$layar}.blade.php")
        );

        $tanpaKomentar = preg_replace('/\{\{--.*?--\}\}/s', '', $isi);

        expect($tanpaKomentar)->toContain('partials.hasil-tautan')
            // Dan TIDAK menggambar bentuknya sendiri di samping partial itu.
            ->not->toContain('Halaman bayarnya siap');
    }
});

test('bilah tautan menumpuk di ponsel, supaya tombolnya tidak terpotong tepi panel', function () {
    /*
     | Cacat yang LOLOS dari ketujuh angka dan ketahuan dari PNG-nya.
     |
     | Sejak deret itu berisi dua tombol (Salin tautan + Kirim lewat
     | WhatsApp), lebar alaminya melewati panel di 390px. Karena ia dilarang
     | menyusut (flex: 0 0 auto), yang terjadi bukan membungkus melainkan
     | tombol WhatsApp-nya TERPOTONG tepi panel hijau — separuh kata hilang.
     | Lebar dokumennya tidak ikut melebar dan tidak ada teks yang
     | bertindihan, jadi gulirMendatar dan tumpangTindih tetap nol: ketujuh
     | angka melaporkan BERSIH untuk tombol yang separuhnya tidak terlihat.
     |
     | Catatan untuk yang membaca ini sambil mengukur: angka nol memang tidak
     | cukup, dan ini contohnya.
     */
    $gaya = sumberGayaBayar();

    // @media max-width 767.98 yang memuat .sw-hasil-bilah column. Dicocokkan
    // sebagai satu blok supaya aturan yang dipindah keluar dari @media —
    // yang akan menumpuk bilahnya di SEMUA lebar — ikut tertangkap.
    expect($gaya)->toMatch(
        '/@media \(max-width: 767\.98px\)\s*\{[^@]*\.sw-hasil-bilah\s*\{[^}]*flex-direction:\s*column/s'
    )
        // Dan di lebar meja ia TETAP sebaris.
        ->toMatch('/\.sw-hasil-bilah\s*\{[^}]*align-items:\s*center/s')
        /*
         | Pasangan wajib pembalikan arah, dan cacat nyata yang sudah
         | terpotret 22 Des 2026.
         |
         | flex-basis bekerja pada SUMBU UTAMA, dan sumbu utama kolom adalah
         | TINGGI. 12rem yang di meja berarti "lebar awal tautan" berubah jadi
         | "tinggi awal tautan" begitu bilahnya menumpuk — lubang putih ±190px
         | di antara tautan dan tombol Salin, persis ruang kosong yang diminta
         | pemilik proyek dihilangkan. Tujuh angka melaporkan BERSIH: kotaknya
         | berisi teks, jadi ia tidak terhitung wadah kosong.
         */
        ->toMatch(
            '/@media \(max-width: 767\.98px\)\s*\{[^@]*\.sw-hasil-bilah code\s*\{[^}]*flex:\s*0 0 auto/s'
        );
});

test('Orcha yang tidak menjawab dibedakan dari "tidak boleh dicicil"', function () {
    /*
     | Dilaporkan pemilik proyek 22 Des 2026: "ketika memilih transfer termin
     | nya juga tidak muncul" — pada pesanan yang ketika diperiksa langsung ke
     | Orcha ternyata BOLEH diangsur 2x (SK-2212-2L72KN, total Rp 4.500.000,
     | mulai 31 Des, maksTermin 2).
     |
     | Satu-satunya keadaan yang cocok dengan layarnya: pilihan "Cicilan"
     | hilang DAN kalimat alasannya juga hilang. Itu bukan penolakan — kalau
     | ditolak, alasannya tertulis. Itu jawaban yang TIDAK PERNAH DATANG, dan
     | sebelum ini lemon memulangkan array kosong untuknya: sama persis
     | dengan "belum ditanya".
     |
     | Yang dirugikan bukan tampilan. Admin menyimpulkan pesanannya tidak bisa
     | dicicil, lalu menawarkan pelunasan penuh kepada penyewa yang sebenarnya
     | berhak mencicil — dan penyewa yang tidak sanggup membayar penuh batal.
     */
    sewaBaruSetel();

    Http::fake([
        // Angsuran GAGAL, sisanya normal. Didaftarkan paling atas: Http::fake
        // mencocokkan berurutan, dan pola penyewaan di bawah ikut menangkap
        // alamat angsuran kalau ia lebih dulu.
        '*/api/v1/penyewaan/31/angsuran' => Http::response(['pesan' => 'meledak'], 500),
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi',
            'nama_kendaraan' => 'Avanza Uji', 'whatsapp' => '0812-3456-7890',
            'estimasi_biaya' => 4500000,
            'tagihan' => [
                'total' => 4500000, 'total_teks' => 'Rp 4.500.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 4500000, 'sisa_teks' => 'Rp 4.500.000',
                'dp' => 1350000, 'dp_teks' => 'Rp 1.350.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => 'dp',
            ],
        ]], 201),
        '*/api/v1/rujukan*' => Http::response(sewaBaruSatuan()),
        '*/api/v1/kendaraan*' => Http::response(['data' => [sewaBaruUnit()]], 200),
        '*/api/v1/penyewaan/cek-bentrok*' => Http::response(['data' => ['bentrok' => false]]),
        // Penangkap sisa: tanpa ini permintaan yang tidak tercocok lolos ke
        // jaringan sungguhan, dan yang gagal bukan angsurannya saja.
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(sewaBaruOrang())->test(OrchaSewaBaru::class)
        ->set('unitId', '7')
        ->set('nama', 'Pak Budi')
        ->set('whatsapp', '0812-3456-7890')
        ->set('lokasiAntar', 'Bandara YIA')
        ->set('tujuan', 'Borobudur')
        ->set('tanggalMulai', '2026-12-10')
        ->call('simpan')
        ->call('pilihCara', 'transfer')
        ->html();

    /*
     | Jarumnya POTONGAN yang tidak melintasi pergantian baris Blade.
     |
     | Kalimatnya dibungkus di sumber, jadi "Orcha tidak menjawab" di layar
     | sebenarnya "Orcha tidak\n menjawab" di HTML. Penjaga yang mencarinya
     | utuh merah karena perapian baris, bukan karena artinya hilang — dan
     | penjaga yang merah tanpa sebab mengajari orang mengabaikannya.
     */
    expect($html)
        // Kalimatnya menyebut SEBABNYA dan JALAN KELUARNYA.
        ->toContain('Pilihan cicilan belum bisa ditampilkan')
        ->toContain('Muat ulang halamannya')
        // Dan menegaskan pesanannya sendiri selamat — itu ketakutan pertama
        // admin yang membaca kata "tidak menjawab" di layar yang baru saja
        // menyimpan sesuatu.
        ->toContain('pesanannya sendiri sudah tersimpan')
        // Cicilan TIDAK ditawarkan: izinnya belum pernah didapat, dan
        // menawarkannya berarti menjanjikan yang bisa ditolak semenit lagi.
        ->not->toContain('Cicilan — dibayar bertahap')
        // Dan BUKAN kalimat penolakan — tidak ada penolakan yang terjadi.
        ->not->toContain('Belum bisa dicicil');
});

test('kalimat "tidak menjawab" TIDAK muncul saat Orcha menolak dengan alasan', function () {
    /*
     | Pasangan penjaga di atas. Dua kalimat yang muncul bersamaan lebih buruk
     | daripada satu yang salah: admin membaca "ditolak karena tanggal" dan
     | "Orcha tidak menjawab" di baris yang sama, lalu tidak memercayai
     | keduanya.
     */
    $html = sewaBaruTersimpan([], [
        '*/api/v1/penyewaan/31/angsuran' => Http::response(['data' => [
            'boleh_diangsur' => false, 'maks_termin' => 1, 'lunas' => false,
            'total' => 4500000, 'total_teks' => 'Rp 4.500.000', 'pilihan' => [], 'rencana' => null,
            // Kalimat penolakan yang BENAR-BENAR dikirim Orcha sejak jarak
            // minimalnya dicabut (22 Des 2026): tanpa klausa "jarak minimal",
            // dan dalam satuan cicilan. Fake yang memakai kalimat lama
            // membuat penjaga ini mengukur bentuk yang tidak pernah muncul.
            'alasan' => 'Sewanya mulai 24 Desember 2026, tinggal 1 hari. '
                .'Waktunya cuma cukup untuk 1 cicilan, sedangkan paling sedikit 2.',
        ]]),
    ])->call('pilihCara', 'transfer')->html();

    expect($html)->toContain('Belum bisa dicicil')
        ->toContain('Sewanya mulai 24 Desember 2026, tinggal 1 hari')
        // Potongan satu baris — lihat catatan di penjaga sebelumnya.
        ->not->toContain('Pilihan cicilan belum bisa ditampilkan');
});

test('pilihan termin terbit tanpa kotak "Yang ditagih" dipindah dan tanpa jalur bayar dipilih', function () {
    /*
     | Permintaan pemilik proyek 22 Des 2026: "kalau totalnya di atas 1jt maka
     | termin langsung tampil walaupun admin belum pilih metode pembayaran
     | transfer atau doku nya".
     |
     | Sebelum ini panel terminnya bersembunyi di balik DUA langkah yang
     | keduanya tidak kelihatan dari layar: kotak "Yang ditagih sekarang"
     | harus dipindah ke "Cicilan" lebih dulu. Teleponnya masih tersambung
     | saat kartu ini muncul, penyewa baru mendengar totalnya dan langsung
     | bertanya "bisa dicicil tidak" — dan admin menjawab "sebentar ya" pada
     | pertanyaan yang layarnya sudah tahu jawabannya.
     |
     | Dua keadaan bawaan ikut ditegaskan, karena keduanya yang disebut
     | permintaannya: kotak ditagih masih 'dp', dan jalur bayar belum dipilih.
     */
    $komponen = sewaBaruBesar()
        ->assertSet('bantuJenis', 'dp')
        ->assertSet('bantuCara', '');

    expect($komponen->html())
        /*
         | TIGA CICILAN, bukan tiga termin: fake-nya maks_termin 4 dan
         | maks_cicilan 3, karena uang muka tidak dihitung sebagai cicilan.
         | Penegasan ini yang akan merah kalau layarnya kembali menyebut
         | terminnya — angka yang dibacakan admin lewat telepon.
         */
        ->toContain('Boleh dicicil sampai 3×.')
        ->toContain('Totalnya Rp 5.000.000.')
        // Dan pilihannya benar-benar ada, bukan cuma kalimatnya. Nilai yang
        // dikirim tetap jumlah TERMIN — itu satuan yang dipahami Orcha.
        ->toContain('pilihTermin(3)')
        ->toContain('pilihTermin(4)')
        // Lantainya ikut terbukti: "uang muka + 1 cicilan" tidak ditawarkan.
        ->not->toContain('pilihTermin(2)')
        // Jadwal 3× yang dijanjikan ikut tergambar begitu dipilih — tapi
        // belum sekarang: yang di layar baru tawarannya.
        ->toContain('Buat rencananya');
});

test('yang jadi patokan TOTAL, bukan uang muka yang harus dibayar', function () {
    /*
     | Ditegaskan pemilik proyek: "yang jadi patokan termin total bukan dp nya
     | yang harus di bayar".
     |
     | Pesanan di uji ini totalnya Rp 1.500.000 — di atas ambang — sementara
     | uang mukanya cuma Rp 450.000, JAUH di bawahnya. Kalau lemon ikut-ikutan
     | menimbang angka yang salah, panel terminnya hilang persis pada pesanan
     | yang paling sering dicicil: yang totalnya lewat sejuta tapi DP-nya
     | tidak.
     |
     | Ambangnya sendiri TIDAK ditulis di lemon dan tidak boleh ditulis di
     | sini: Orcha yang menimbangnya (RencanaAngsuran::maksMenurutHarga atas
     | TagihanPesanan::untuk()['total']), lemon cuma membaca boleh_diangsur.
     | Dua tempat yang menyimpan ambang yang sama adalah dua tempat yang bisa
     | berbeda.
     */
    $komponen = sewaBaruTersimpan([], [
        '*/api/v1/penyewaan/31/angsuran' => Http::response(['data' => [
            'maks_termin' => 3, 'maks_cicilan' => 2,
            'min_termin' => 3, 'min_cicilan' => 2,
            'boleh_diangsur' => true, 'lunas' => false,
            'total' => 1_500_000, 'total_teks' => 'Rp 1.500.000', 'alasan' => null,
            'pilihan' => [
                // Tiga termin = uang muka + 2 cicilan, lantai sewa. Sisa
                // 1.050.000 sesudah uang muka, dibagi dua.
                ['jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'termin' => [
                    ['urutan' => 1, 'nominal' => 450_000, 'nominal_teks' => 'Rp 450.000', 'jatuh_tempo' => '2026-12-23'],
                    ['urutan' => 2, 'nominal' => 525_000, 'nominal_teks' => 'Rp 525.000', 'jatuh_tempo' => '2027-01-06'],
                    ['urutan' => 3, 'nominal' => 525_000, 'nominal_teks' => 'Rp 525.000', 'jatuh_tempo' => '2027-01-20'],
                ]],
            ],
            'rencana' => null,
        ]]),
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi',
            'nama_kendaraan' => 'Avanza Uji', 'whatsapp' => '0812-3456-7890',
            'estimasi_biaya' => 1_500_000,
            'tagihan' => [
                'total' => 1_500_000, 'total_teks' => 'Rp 1.500.000',
                'sudah' => 0, 'sudah_teks' => 'Rp 0',
                'sisa' => 1_500_000, 'sisa_teks' => 'Rp 1.500.000',
                // DP-nya di BAWAH sejuta — justru itu yang diuji.
                'dp' => 450_000, 'dp_teks' => 'Rp 450.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => 'dp',
            ],
        ]], 201),
    ]);

    expect($komponen->html())
        ->toContain('Boleh dicicil')
        ->toContain('pilihTermin(3)');
});

test('menekan terminnya ikut memindahkan yang ditagih ke cicilan', function () {
    /*
     | Akibat langsung dari panel yang terbit sendiri: kotak "Yang ditagih
     | sekarang" TIDAK lagi tersentuh lebih dulu. Tanpa pemindahan ini layar
     | menawarkan jadwal 3× sambil tetap menulis "Nominalnya Rp 1.500.000,
     | dari Rp 5.000.000" — dua jawaban berbeda untuk satu pertanyaan, di
     | layar yang sama, sementara admin membacakannya lewat telepon.
     */
    sewaBaruBesar()
        ->call('pilihTermin', 3)
        ->assertSet('cicilanTermin', 3)
        ->assertSet('bantuJenis', 'cicilan');
});

test('pesanan yang BELUM boleh dicicil tetap tidak menampilkan panel terminnya', function () {
    /*
     | Sisi lain penjaga di atas, dan yang paling mahal kalau terbalik:
     | menawarkan cicilan yang servernya sendiri tolak membuat admin
     | menjanjikan sesuatu di telepon yang batal semenit kemudian.
     |
     | Pesanan contohnya Rp 350.000 — di bawah ambang — dan jawaban Orcha di
     | fake bawaannya memang boleh_diangsur: false.
     */
    $html = sewaBaruTersimpan()->html();

    expect($html)->not->toContain('Boleh dicicil')
        ->not->toContain('pilihTermin(')
        // Yang muncul sebagai gantinya kalimat alasannya, bukan diam.
        ->toContain('Belum bisa dicicil');
});

test('tombol "Buat rencananya" selebar barisnya, dan tombol batal TIDAK', function () {
    /*
     | Dilaporkan pemilik proyek 23 Des 2026: "samping button buat rencana
     | masih ada space kosong". Tombolnya berdiri sendiri di baris terakhir,
     | selebar isinya, dengan empat perlima baris menganga di kanannya.
     |
     | Ketujuh angka tidak menyentuhnya — wadah yang isinya satu tombol bukan
     | wadah kosong, dan tidak ada yang menumpuk maupun melebar. Jadi
     | penjaganya memeriksa SUMBER gayanya.
     |
     | Sisi lain yang ikut dijaga: lebarnya menempel pada TOMBOLNYA, bukan
     | pada wadahnya. Wadah yang sama memuat "Batalkan rencananya" ketika
     | rencananya sudah ada, dan sejak 24 Des 2026 tombol itu juga selebar
     | barisnya — tetapi lewat aturannya SENDIRI. Lebar yang menempel di
     | wadah membuat tombol berikutnya yang ditaruh di situ ikut melebar
     | tanpa seorang pun memutuskannya.
     |
     | (Alasan lama "tombol merusak selebar panel adalah tombol yang
     | berteriak" sudah ditolak pemilik proyek pada tangkapan layarnya:
     | "perbaiki button batalkan rencana nya supaya panjang saja". Yang
     | menahannya tetap tidak memancing ditekan bobotnya — latar tint, bukan
     | merah pekat — dan fokus awal dialognya yang jatuh ke tombol batal.)
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/bayar-gaya.blade.php'
    ));

    expect($gaya)->toContain('.sw-cicilan-buat { width: 100%;')
        // Lebarnya milik TOMBOLNYA, bukan wadahnya.
        ->not->toContain('.sw-cicilan-aksi { width: 100%')
        ->not->toContain('.sw-bantu-aksi { width: 100%');

    // Dan kedua layar benar-benar memasang kelasnya.
    foreach (['sewa-baru', 'bantu-bayar'] as $layar) {
        expect(file_get_contents(resource_path(
            "views/livewire/pages/admin/orcha/penyewaan/{$layar}.blade.php"
        )))->toContain('sw-cicilan-buat');
    }

    // Tergambar juga, bukan cuma tertulis di berkas gayanya.
    expect(sewaBaruBesar()->html())->toContain('sw-cicilan-buat');
});

test('baris aksi cicilan berjarak dari deret kartu di atasnya', function () {
    /*
     | Dilaporkan pemilik proyek 24 Des 2026 atas layar Bantu Bayar
     | pendaftaran: "berikan jarak antara card dengan button nya".
     |
     | Wadah .sw-cicilan-aksi tidak punya satu pun aturan jarak, jadi
     | tombolnya menempel pada deret kartu pilihan termin — dan karena
     | tombolnya selebar panel sementara kartunya berderet, keduanya terbaca
     | seperti SATU blok bersambung: baris berikutnya dari deret kartu, bukan
     | tindakan yang menutup blok.
     |
     | Ketujuh angka kerapian tidak menyentuhnya, sama seperti cacat lebar di
     | uji di atas: tidak ada yang menumpuk, tidak ada yang melebar, dan dua
     | kotak yang bersentuhan tepi bukan dua kotak yang bertindihan. Jadi
     | penjaganya memeriksa SUMBER gayanya.
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/bayar-gaya.blade.php'
    ));

    expect($gaya)->toContain('.sw-cicilan-aksi { margin-top: 12px; }');

    /*
     | Angkanya SAMA dengan jarak kedua tetangganya dari apa pun di atasnya.
     |
     | Irama satu blok tidak boleh ditentukan oleh anak mana yang kebetulan
     | sedang tergambar: tanpa jadwal yang terbuka tombolnya mengikuti deret
     | kartu, dengan jadwal ia mengikuti baris jadwal terakhir — dan jarak
     | yang berbeda di dua keadaan itu membuat bloknya seperti bergeser
     | sendiri tiap kali admin menekan pilihan termin.
     */
    expect($gaya)->toMatch('/\.sw-cicilan-pilih \{[^}]*margin-top: 12px/');
    expect($gaya)->toMatch('/\.sw-cicilan-jadwal \{[^}]*margin: 12px 0 0/');
});

test('kolom kanan jalur transfer punya permukaan dan setinggi slipnya', function () {
    /*
     | Dilaporkan pemilik proyek 23 Des 2026 atas panel transfer: "perbaiki
     | tampilan nya supaya lebih rapi, menarik, dan clean. pastikan tidak ada
     | space kosong".
     |
     | Dua lubang sekaligus, dan keduanya lahir dari satu sebab — kolom
     | kanannya kalimat telanjang di atas latar halaman, sementara gridnya
     | align-items:start:
     |
     |   - di BAWAH tombol WhatsApp sampai sejajar dasar slip rekening, yang
     |     lebih tinggi;
     |   - di KANAN tombol itu sampai tepi panel, karena satu tombol di baris
     |     flex meninggalkan sisa barisnya menganggur.
     |
     | Ketujuh angka tidak menyentuh keduanya: tidak ada yang menumpuk, tidak
     | ada yang melebar, dan kolom yang isinya dua elemen bukan wadah kosong.
     | Penjaganya karena itu memeriksa SUMBER gayanya.
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/bayar-gaya.blade.php'
    ));

    // Kolomnya setinggi BARIS, bukan setinggi isinya.
    expect($gaya)->toContain('.sw-bayar-blok .sw-transfer {
            margin-top: 14px; display: grid; gap: 14px; align-items: stretch;
        }')
        // Punya permukaan sendiri: ruang sisanya jadi bagian dalam bentuk.
        ->toContain('.sw-bayar-blok .sw-transfer-samping {
            display: grid; gap: 12px; align-content: space-between;')
        // Tombolnya selebar kolomnya.
        ->toContain('.sw-bayar-blok .sw-transfer-samping .sw-bantu-aksi .dsb-tombol {
            width: 100%; justify-content: center;
        }');

    /*
     | Dan aturan lebarnya DILINGKUPI .sw-transfer-samping. Wadah
     | .sw-bantu-aksi yang sama memuat DUA tombol di tempat lain ("Buka
     | rinciannya" + "Catat satu lagi"); melebarkan keduanya di situ membuat
     | dua tindakan berbeda terlihat sama penting, dan yang kedua bukan yang
     | dimaksud siapa pun.
     */
    expect($gaya)->not->toContain('.sw-bayar-blok .sw-bantu-aksi .dsb-tombol {
            width: 100%;');

    // Dan slipnya TIDAK ikut dibungkus bingkai kedua — ia sudah berbingkai.
    expect($gaya)->not->toContain('.sw-bayar-blok .sw-transfer {
            margin-top: 14px; padding:');
});

test('kalimat kode TIDAK menggantung ketika nama kendaraannya kosong', function () {
    /*
     | Kalimatnya dulu ditempel apa adanya: "— {kendaraan} untuk {nama}.".
     | Pesanan yang unitnya belum ditentukan — masih dicarikan ke vendor —
     | menghasilkan dua lubang sekaligus di sumbernya: spasi ganda di tempat
     | nama kendaraan, dan, kalau namanya pun kosong, kalimat yang berakhir
     | dengan tanda pisah yang tidak menunjuk apa pun.
     |
     | Yang TIDAK dianggap cacat, dan sempat saya kira begitu: "Kode X —
     | untuk gass." tanpa nama kendaraan. Itu bentuk yang benar untuk pesanan
     | yang unitnya memang belum ada, dan menambahkan kalimat penjelas di
     | situ berarti mengarang sebab yang tidak diketahui layar ini.
     */
    $html = sewaBaruTersimpan([], [
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2212-2L72KN', 'nama' => 'gass',
            'nama_kendaraan' => '', 'estimasi_biaya' => 4_500_000,
        ]], 201),
    ])->html();

    expect($html)->toContain('</span> — untuk gass.')
        // Spasi ganda di tempat nama kendaraan yang kosong.
        ->not->toContain('—  untuk');
});

test('kalimat kode berhenti di kodenya kalau nama DAN unitnya kosong', function () {
    /*
     | Pasangan uji di atas, dan SENGAJA uji sendiri, bukan penegasan kedua
     | di dalamnya: Http::fake dicocokkan berurutan dan MENUMPUK, jadi
     | panggilan fake kedua dalam satu uji tidak pernah menang atas yang
     | pertama. Ditulis sebagai satu uji, bagian ini diam-diam memeriksa
     | pesanan yang sama dengan bagian pertama dan lolos hampa.
     |
     | Yang dijaga: kalimatnya berhenti di kodenya, bukan berakhir dengan
     | tanda pisah yang tidak menunjuk apa pun.
     */
    $html = sewaBaruTersimpan([], [
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 32, 'kode' => 'SK-2212-KOSONG', 'nama' => '',
            'nama_kendaraan' => '', 'estimasi_biaya' => 4_500_000,
        ]], 201),
    ])->html();

    expect($html)->toContain('SK-2212-KOSONG</span>.')
        ->not->toContain('SK-2212-KOSONG</span> —');
});

test('dua kartu angka di kepala "Penyewaan tercatat" tidak separuh kosong', function () {
    /*
     | Keluhan pemilik proyek 23 Des 2026: "perbaiki tampilan nya supaya lebih
     | rapi, menarik, dan clean. pastikan tidak ada space kosong".
     |
     | Kartunya 262px sementara label terpanjangnya 120px, jadi separuh kanan
     | tiap kartu putih. Mengecilkan kartunya bukan jawabannya: keduanya
     | berbagi satu baris yang lebarnya sudah dipatok 34rem, jadi yang
     | mengecil cuma memindahkan ruang kosongnya ke antara keduanya.
     |
     | Ikonnya SEBARIS, tidak ditumpuk di atas teks, dan BERTINT — kotak yang
     | cuma memuat ikon font terhitung wadahKosong oleh periksa-rapi.js,
     | karena ::before tidak terlihat olehnya. Itu sudah pernah menggigit di
     | .sw-tuntas-ikon pada layar yang sama.
     */
    $html = sewaBaruTersimpan([], [
        '*/api/v1/penyewaan' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi',
            'nama_kendaraan' => 'Avanza Uji', 'estimasi_biaya' => 4_500_000,
            'jadwal_selesai' => '2027-01-10 08:00:00',
        ]], 201),
    ])->html();

    expect($html)->toContain('<span class="sw-tuntas-pos-ikon"><i class="bi bi-cash-stack"></i></span>')
        ->toContain('<span class="sw-tuntas-pos-ikon"><i class="bi bi-calendar-check"></i></span>');

    $berkas = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php'
    ));

    expect($berkas)->toContain('.sw-baru .sw-tuntas-pos {
            flex: 1 1 12.5rem; min-width: 0;
            display: flex; align-items: center; gap: 10px;')
        ->toContain('.sw-baru .sw-tuntas-pos-ikon {
            display: inline-flex; align-items: center; justify-content: center;
            flex: 0 0 auto; width: 36px; height: 36px; border-radius: 10px;
            background: #eff6ff;')
        /*
         | min-width: 0 pada kolom teksnya — tanpa itu anak flex memakai
         | min-content dan tanggal terpanjang mendorong kartunya melewati
         | tepi barisnya.
         */
        ->toContain('.sw-baru .sw-tuntas-pos-teks { display: grid; min-width: 0; }');
});

test('keempat pilihan "Yang ditagih" terbaca tanpa dibuka, dan mengisi lebarnya', function () {
    /*
     | Keluhan pemilik proyek 23 Des 2026 atas baris "Yang ditagih sekarang":
     | "perbaiki tampilan nya supaya lebih rapi, menarik, dan clean. pastikan
     | tidak ada space kosong".
     |
     | Kotak pilihnya selebar 750px di meja sementara isinya dua puluh huruf
     | ("Uang muka (DP) — 30%"). Mengecilkan kotaknya TIDAK menutup lubang
     | itu, cuma memindahkannya ke kanan: kartu "Nominalnya" di sebelahnya
     | lebarnya dipatok dan sengaja tidak boleh ikut melar.
     |
     | Yang menutupnya mengisi lebar itu dengan keempat pilihannya sekaligus
     | — dan itu menyelesaikan hal yang lebih mahal daripada rapi. Admin
     | sedang menelepon; pilihan yang tersembunyi di balik kotak harus dibuka
     | dulu untuk dibacakan, satu per satu, sambil penyewa menunggu.
     */
    $html = sewaBaruBesar()->html();

    // Tidak ada lagi kotak pilih untuk jenisnya.
    expect($html)->not->toContain('wire:model.live="bantuJenis"');

    // Keempatnya tergambar sekaligus, masing-masing sebagai tombolnya sendiri.
    foreach (['dp', 'pelunasan', 'cicilan', 'sebagian'] as $jenis) {
        expect($html)->toContain('data-jenis="'.$jenis.'"');
    }

    /*
     | Angkanya ikut terbaca di pilnya, bukan cuma istilahnya — itu sebab
     | pilnya ada. Admin membacakan "uang muka satu juta lima ratus" tanpa
     | menekan apa pun, dan "pelunasan lima juta" tanpa berpindah pilihan.
     */
    expect($html)->toContain('aria-label="Uang muka (DP) — 30% — Rp 1.500.000"')
        ->toContain('aria-label="Pelunasan — Rp 5.000.000"');

    /*
     | aria-label memuat kalimat UTUHNYA. Judul dan keterangannya terpisah
     | dua baris supaya terbaca sekilas, dan pembaca layar yang mengeja
     | keduanya tanpa jeda menghasilkan "Cicilan dibayar bertahap" — yang
     | terdengar seperti pernyataan, bukan pilihan.
     */
    expect($html)->toContain('aria-label="Cicilan — dibayar bertahap"')
        ->toContain('aria-label="Sebagian — saya sebutkan"');

    // Yang sedang dipilih ditandai, dan ditandai juga untuk pembaca layar.
    expect($html)->toContain('sw-jenis-pil is-pilih')
        ->toContain('aria-pressed="true"');
});

test('deretan pil "Yang ditagih" melar setinggi kartu nominal di sebelahnya', function () {
    /*
     | Lubang yang paling mudah kembali sesudah pilnya dipasang: deretan pil
     | lebih pendek daripada kartu "Nominalnya", menyisakan 6–30px kosong di
     | bawahnya yang berubah-ubah mengikuti isi kartu kanan — paling lebar
     | justru pada jenis "sebagian", saat kartu kanan berisi kotak isian.
     |
     | Tujuh angka TIDAK menangkapnya: kolomnya berisi tombol, jadi ia tidak
     | terhitung wadah kosong, dan tidak ada yang tertimpa.
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/bayar-gaya.blade.php'
    ));

    expect($gaya)->toContain('.sw-bayar-blok .sw-ditagih-medan .sw-jenis {
            flex: 1 1 auto; display: grid; gap: 8px;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }')
        // Pil itu sendiri memusatkan isinya, jadi melarnya tidak meninggalkan
        // teks menggantung di puncak pil.
        ->toContain('.sw-bayar-blok .sw-jenis-pil {
            display: flex; flex-direction: column; justify-content: center; gap: 2px;')
        /*
         | Jumlah pilnya TIDAK tetap — "Cicilan" cuma ada kalau Orcha
         | mengizinkan — jadi yang ganjil mengisi barisnya. Tanpa ini tiga
         | pil meninggalkan satu sel kosong di kanan bawah; terpotret di 768
         | pada halaman Bantu bayar, dan tujuh angka tidak menangkapnya:
         | sel yang tidak pernah ada elemennya bukan wadah kosong.
         */
        ->toContain('.sw-bayar-blok .sw-jenis-pil:last-child:nth-child(odd) {
            grid-column: 1 / -1;
        }');

    /*
     | Dua-dua sampai 1099px, sebaris penuh baru di >=1100: di 768 kolom
     | kirinya tinggal +-410px, dan empat pil di situ masing-masing 95px —
     | "angkanya saya sebutkan" pecah empat baris di lebar itu.
     */
    expect($gaya)->toContain('@media (min-width: 1100px) {
            .sw-bayar-blok .sw-ditagih-medan .sw-jenis {
                display: flex; flex-wrap: nowrap;
            }
            .sw-bayar-blok .sw-jenis-pil { flex: 1 1 auto; }
        }');

    /*
     | nowrap, bukan wrap: dengan wrap pil keempat turun sendirian dan
     | flex-grow melebarkannya jadi 530px — satu pil selebar barisnya,
     | terpotret 23 Des 2026.
     */
    expect($gaya)->not->toContain('display: flex; flex-wrap: wrap;
            }
            .sw-bayar-blok .sw-jenis-pil');

    /*
     | flex: 1 1 auto, BUKAN kolom grid yang sama lebar. Sama lebar sudah
     | dicoba dan terpotret: keempat pil dapat 127px, dan pil uang muka —
     | satu-satunya yang memuat angka — pecah empat baris sementara
     | tetangganya memakai dua.
     */
    expect($gaya)->not->toContain('grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr);');
});

test('jalur DOKU memakai dua kartu bersebelahan, seperti jalur transfer', function () {
    /*
     | Cacat yang sama dengan jalur transfer, dilaporkan sehari sesudahnya
     | (23 Des 2026): "perbaiki tampilan nya supaya lebih rapi, menarik, dan
     | clean. pastikan tidak ada space kosong".
     |
     | Tombol ungu "Buatkan halaman bayarnya" berakhir di tengah panel dengan
     | sisa barisnya menganggur di kanan — terukur ±600px pada 1280 —
     | sementara kolom kirinya berhenti di tempat lain lagi, jadi dasar
     | keduanya tidak pernah bertemu.
     |
     | PUTARAN SEBELUMNYA uji ini menuntut KEBALIKANNYA: kolom kanan tidak
     | boleh berkartu, dengan alasan panel luar DOKU sudah berbingkai dan
     | kartu di dalam kartu membuat keduanya berhenti berarti. Pemilik proyek
     | mengusulkan jalan ketiga yang tidak terpikir waktu itu — "bagaimana
     | kalau di buat card terpisah seperti transfer bank?" — yaitu membuang
     | BINGKAI LUARNYA, bukan kartunya. Keberatannya hilang bersama bingkai
     | itu, jadi penegasannya dibalik, sengaja, bukan karena lupa.
     |
     | Yang dijaga sekarang: bentuknya SAMA dengan jalur transfer. Dua kartu
     | putih bergaris rambut bersebelahan, pembungkusnya telanjang. Kalau
     | bingkai luarnya kembali, uji ini merah — karena saat itu dua bingkai
     | bersarang itulah yang akan terbaca sebagai "kurang rapi".
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/penyewaan/partials/bayar-gaya.blade.php'
    ));

    // Pembungkusnya cuma grid: tanpa padding, tanpa garis, tanpa latar.
    expect($gaya)->toContain('.sw-bayar-blok .sw-bantu-panel {
            margin-top: 14px;
            display: grid; gap: 14px; align-items: stretch;
        }');

    // Kedua kolom berkartu, dan kartunya sama persis dengan kolom kanan transfer.
    $kartu = 'padding: 14px 16px; border: 1px solid var(--dsb-tepi);
            border-radius: 14px; background: #fff;';

    expect($gaya)
        ->toContain('.sw-bayar-blok .sw-doku-medan {
            display: grid; gap: 6px; align-content: start; min-width: 0;
            '.$kartu)
        ->toContain('.sw-bayar-blok .sw-doku-samping {
            display: grid; gap: 12px; align-content: space-between; min-width: 0;
            '.$kartu)
        // Tombolnya selebar kartunya, dan menempel dasar lewat space-between.
        ->toContain('.sw-bayar-blok .sw-doku-samping .sw-bantu-aksi .dsb-tombol {
            width: 100%; justify-content: center;
        }');

    /*
     | Isi kolom KIRI tetap start di dalam kartunya: keterangan "Tanyakan
     | dulu, lalu pilih" milik kotak pilih tepat di atasnya, dan mendorongnya
     | ke dasar kartu memutus hubungan itu demi meratakan sesuatu yang tidak
     | perlu rata. Yang diratakan TINGGI KARTUNYA (align-items: stretch di
     | pembungkus), bukan isinya.
     */
    expect($gaya)->toContain('gap: 6px; align-content: start;');
});

/*
 |--------------------------------------------------------------------------
 | Pita "Pakai titipan" di layar Catat Sewa
 |--------------------------------------------------------------------------
 |
 | Diminta pemilik proyek 30 Des 2026: "pasang juga di catat sewa dan
 | daftarkan", sesudah pitanya terpasang di kedua halaman Bantu Bayar.
 |
 | Kenapa di SINI dan bukan cukup di Bantu Bayar: pesanannya baru saja
 | tersimpan, kartu "Yang ditagih" dan pesan WhatsApp-nya terbit di layar yang
 | sama, dan teleponnya masih tersambung. Angka yang admin sebut di detik itu
 | yang dipegang penyewa — dan kalau ia tidak pindah layar dulu, yang tersebut
 | uang muka PENUH atas orang yang uangnya sudah ada di kas kami.
 |
 | Titipannya datang dari jawaban POST /penyewaan: Orcha membalasnya di situ
 | sejak 30 Des 2026 justru supaya layar ini tidak perlu satu perjalanan
 | jaringan lagi (lihat ApiCatatSewaTest).
 |
 | Angkanya pesanan contoh berkas ini: total Rp 350.000, uang muka 30% =
 | Rp 105.000.
 */

/** Jawaban POST /penyewaan berikut titipan penyewanya. */
function sewaBaruTitipan(int $punya, ?int $muat = null, int $sudah = 0): array
{
    $muat ??= $punya;
    $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');

    return ['*/api/v1/penyewaan' => Http::response(['data' => [
        'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi',
        'nama_kendaraan' => 'Avanza Uji', 'whatsapp' => '0812-3456-7890',
        'estimasi_biaya' => 350000,
        'tagihan' => [
            'total' => 350_000, 'total_teks' => 'Rp 350.000',
            'sudah' => $sudah, 'sudah_teks' => $rp($sudah),
            'sisa' => 350_000 - $sudah, 'sisa_teks' => $rp(350_000 - $sudah),
            'dp' => 105_000, 'dp_teks' => 'Rp 105.000', 'dp_persen' => 30,
            'lunas' => false, 'jenis_disarankan' => $sudah < 105_000 ? 'dp' : 'pelunasan',
        ],
        'saldo_pemesan' => [
            'nominal' => $punya, 'nominal_teks' => $rp($punya),
            'jumlah' => $punya > 0 ? 1 : 0,
            'bisa_dipakai' => $muat, 'bisa_dipakai_teks' => $rp($muat),
        ],
    ]], 201)];
}

/**
 * Jawaban GET /penyewaan/31 — dibaca ULANG sesudah titipannya dipakai.
 *
 * Polanya TANPA bintang di ujung: dengan bintang ia ikut menelan
 * /penyewaan/31/angsuran dan /penyewaan/31/pakai-saldo, dan Http::fake
 * memulangkan yang cocok lebih dulu.
 */
function sewaBaruSesudahTitipan(int $sudah): array
{
    $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');

    return [
        '*/api/v1/penyewaan/31/pakai-saldo' => Http::response(
            ['pesan' => 'Titipan dipakai.', 'data' => []], 201),
        '*/api/v1/penyewaan/31' => Http::response(['data' => [
            'id' => 31, 'kode' => 'SK-2612-ABC123', 'nama' => 'Pak Budi',
            'nama_kendaraan' => 'Avanza Uji', 'whatsapp' => '0812-3456-7890',
            'estimasi_biaya' => 350000,
            'tagihan' => [
                'total' => 350_000, 'total_teks' => 'Rp 350.000',
                'sudah' => $sudah, 'sudah_teks' => $rp($sudah),
                'sisa' => 350_000 - $sudah, 'sisa_teks' => $rp(350_000 - $sudah),
                'dp' => 105_000, 'dp_teks' => 'Rp 105.000', 'dp_persen' => 30,
                'lunas' => false, 'jenis_disarankan' => $sudah < 105_000 ? 'dp' : 'pelunasan',
            ],
            'saldo_pemesan' => [
                'nominal' => 0, 'nominal_teks' => 'Rp 0', 'jumlah' => 0,
                'bisa_dipakai' => 0, 'bisa_dipakai_teks' => 'Rp 0',
            ],
        ]]),
    ];
}

test('pita titipan terbit di Catat Sewa, lengkap dengan kedua angkanya', function () {
    /*
     | DUA angka, dan bedanya menentukan: yang ia PUNYA dan yang MUAT di
     | pesanan ini. Titipan Rp 900.000 pada sewa Rp 350.000 cuma bisa dipakai
     | Rp 350.000, dan kalimat yang menyebut angka pertama saja membuat admin
     | menjanjikan potongan yang akan ditolak server.
     |
     | "Penyewa", bukan "Pemesan": kata yang sama dengan sisa halamannya.
     */
    $html = sewaBaruTersimpan([], sewaBaruTitipan(900_000, 350_000))->html();

    expect($html)->toContain('Penyewa ini punya titipan')
        ->not->toContain('Pemesan ini punya titipan');

    expect($html)->toContain('Rp 900.000')
        ->toContain('Rp 350.000')
        ->toContain('data-action="pakaiTitipan"')
        ->toContain('data-confirm="Ya, pakai titipan"')
        ->toContain('Tidak ada uang yang berpindah rekening');
});

test('tanpa titipan, Catat Sewa tidak menyebut titipan sama sekali', function () {
    $html = sewaBaruTersimpan([], sewaBaruTitipan(0))->html();

    expect($html)->not->toContain('punya titipan')
        ->not->toContain('data-action="pakaiTitipan"');
});

test('titipan penyewa yang tidak muat tetap DISEBUT di Catat Sewa, tanpa tombolnya', function () {
    // Pita yang lenyap tanpa sebab membuat admin mengira titipannya sudah
    // terpakai, lalu ia menjanjikan potongan yang tidak ada.
    $html = sewaBaruTersimpan([], sewaBaruTitipan(600_000, 0))->html();

    expect($html)->toContain('Penyewa punya titipan')
        ->toContain('tidak ada yang bisa dipakai di pesanan ini')
        ->not->toContain('data-action="pakaiTitipan"');
});

test('menekan tombolnya di Catat Sewa menembak jalur sewa, dengan badan kosong', function () {
    /*
     | Badannya KOSONG: Orcha membaca nominal yang tidak dikirim sebagai
     | "sebanyak yang muat". Mengirim angkanya sendiri berarti lemon ikut
     | menghitung uang.
     */
    sewaBaruTersimpan([], sewaBaruTitipan(105_000) + sewaBaruSesudahTitipan(105_000))
        ->call('pakaiTitipan')
        ->assertDispatched('order-updated');

    Http::assertSent(fn ($r) => $r->method() === 'POST'
        && str_contains($r->url(), '/penyewaan/31/pakai-saldo')
        && $r->data() === []);
});

test('angka di Catat Sewa IKUT MAJU sesudah titipannya dipakai', function () {
    /*
     | Inilah yang membedakan layar ini dari Bantu Bayar, dan kenapa kait
     | sesudahTitipanDipakai() ada: render() di sini TIDAK memuat ulang apa
     | pun — seluruh angkanya berasal dari jawaban penyimpanan tadi.
     |
     | Tanpa pembacaan ulang, tombolnya bekerja di server sementara kartu
     | "Yang ditagih" tetap menyebut uang muka penuh. Layar yang tombolnya
     | berhasil tetapi angkanya tidak bergerak terbaca sebagai tombol yang
     | gagal — dan yang ditekan berikutnya tombol yang sama.
     */
    $halaman = sewaBaruTersimpan([], sewaBaruTitipan(105_000) + sewaBaruSesudahTitipan(105_000));

    expect($halaman->html())->toContain('Rp 105.000');

    $html = $halaman->call('pakaiTitipan')
        // Uang mukanya tertutup penuh, jadi sarannya berpindah ke pelunasan.
        ->assertSet('bantuJenis', 'pelunasan')
        ->html();

    // Yang ditagih kini sisanya, dan pitanya sudah tidak menawarkan apa pun.
    expect($html)->toContain('Rp 245.000')
        ->not->toContain('data-action="pakaiTitipan"');
});

test('jenis yang DIPILIH admin tidak ditimpa sesudah titipan sewa baru dipakai', function () {
    // 'sebagian' keputusan admin, bukan saran.
    sewaBaruTersimpan([], sewaBaruTitipan(105_000) + sewaBaruSesudahTitipan(105_000))
        ->set('bantuJenis', 'sebagian')
        ->set('bantuNominal', '50.000')
        ->call('pakaiTitipan')
        ->assertDispatched('order-updated')
        ->assertSet('bantuJenis', 'sebagian');
});

test('pakai titipan di Catat Sewa diperiksa ULANG di server', function () {
    // Dialog bukan pengaman dan tombol yang hilang juga bukan: muatan Livewire
    // bisa dikirim tanpa pernah melewati pita apa pun.
    sewaBaruTersimpan([], sewaBaruTitipan(0))
        ->call('pakaiTitipan')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'pakai-saldo'));
});

test('uang muka Catat Sewa yang terbantu titipan menyebut kekurangannya, bukan persen', function () {
    /*
     | Dua hal yang saling membantah kalau cuma salah satunya dibetulkan: pil
     | "Uang muka" dan kartu "Nominalnya" di sebelahnya. Sebelum ini pilnya
     | berbunyi "30% — Rp 105.000" sementara yang ditagih kekurangannya
     | Rp 45.000 — dan admin membacakan yang mana saja yang lebih dulu ia
     | lihat.
     */
    $html = sewaBaruTersimpan([], sewaBaruTitipan(0, 0, sudah: 60_000))->html();

    expect($html)->toContain('Rp 45.000')
        ->toContain('sisa uang mukanya')
        ->toContain('uang mukanya Rp 105.000, sudah masuk Rp 60.000')
        // Angka uang muka PENUH tidak boleh lagi tergambar sebagai yang ditagih.
        ->not->toContain('30% — Rp 105.000');
});

test('pesan transfer Catat Sewa menyebut kekurangan uang muka, bukan persen', function () {
    /*
     | Yang membaca pesan ini PENYEWA, dan ia tidak punya cara memeriksanya.
     | Bentuk lamanya "Uang mukanya 30% = Rp 45.000" — angka yang bukan 30%
     | dari apa pun.
     */
    $pesan = sewaBaruTersimpan([], sewaBaruTitipan(0, 0, sudah: 60_000))
        ->instance()
        ->pesanTransfer();

    expect($pesan)->toContain('Uang mukanya Rp 105.000, sudah masuk Rp 60.000, jadi yang ditransfer Rp 45.000.')
        ->and($pesan)->not->toContain('30% = Rp 45.000');
});
