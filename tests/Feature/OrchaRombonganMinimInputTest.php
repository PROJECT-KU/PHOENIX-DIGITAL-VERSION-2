<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPesertaForm;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Yang dijaga di sini: setiap angka dan kata yang admin TIDAK perlu ketik.
 *
 * Semuanya satu kelas kegagalan yang sama dan sunyi. Tidak ada galat kalau
 * jenis kelamin dibiarkan kosong — pembagian kamar cuma berhenti jalan. Tidak
 * ada galat kalau barisnya kurang dari kursinya — absen tour leader cuma
 * kekurangan nama. Tidak ada galat kalau nominal DP diketik ulang keliru satu
 * digit — laporan keuangannya cuma salah. Yang menyatukannya: pekerjaan tangan
 * yang sebetulnya sudah dihitung di tempat lain, dan karena itu bisa dihapus.
 */
function adminMinim(): User
{
    $role = Role::create(['name' => 'uji-minim-'.uniqid(), 'description' => 'Peran uji minim input']);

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

/** Paket beserta keberangkatannya, sebagaimana dikirim /rujukan. */
function paketMinim(array $keberangkatan = []): array
{
    return [
        'id' => 5, 'nama' => 'Study Tour Jogja', 'kategori' => 'study_tour',
        'tanggal_berangkat' => '2026-12-20',
        'keberangkatan' => $keberangkatan,
        'rab' => null,
    ];
}

function keberangkatanMinim(array $ubah = []): array
{
    /*
     | Tanggalnya DITURUNKAN dari hari ini, tidak pernah diketik.
     |
     | Dulu tertulis '2026-12-20', dan pada 2026-12-21 tiga uji sisa kursi
     | berubah warna tanpa satu baris kode pun disentuh: keberangkatannya
     | lewat, `belumBerangkat()` membuangnya, dan daftarnya kosong. Dua
     | memerah — itu kelihatan. Yang ketiga ('kuota yang tidak dibatasi')
     | justru tetap HIJAU, karena daftar kosong juga menghasilkan null; ia
     | lolos hampa dan tidak lagi menguji apa pun.
     */
    $berangkat = now()->addMonthNoOverflow()->startOfDay();

    return array_merge([
        'id' => 77, 'tanggal_berangkat' => $berangkat->toDateString(),
        'rentang_tanggal' => $berangkat->translatedFormat('j').'–'
            .$berangkat->copy()->addDays(2)->translatedFormat('j M Y'),
        'aktif' => true, 'penuh' => false, 'sisa_kursi' => 20,
    ], $ubah);
}

/**
 * Muatan kiriman TERAKHIR ke /pendaftaran.
 *
 * Terakhir, bukan pertama: uji kembaran mengirim dua kali — yang pertama
 * ditolak, dan yang diperiksa justru penanda di kiriman kedua.
 */
function kirimanMinim(): ?array
{
    return collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->filter(fn ($p) => $p->method() === 'POST' && str_ends_with($p->url(), '/pendaftaran'))
        ->last()
        ?->data();
}

/** Satu pendaftaran utuh, sebagaimana dikirim /pendaftaran/{id}. */
function pendaftaranMinim(array $ubah = []): array
{
    return array_merge([
        'id' => 414, 'kode' => 'OT-2612-ROMB01', 'nama' => 'Bu Siti',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 4, 'pendamping_gratis' => 0, 'peserta_dibayar' => 4,
        'peserta' => [], 'jemput_per_titik' => [],
        'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'kelamin_kesehatan' => [],
        'paket' => ['id' => 5, 'nama' => 'Study Tour Jogja', 'titik_jemput' => []],
        'tanggal_berangkat' => now()->addDays(14)->toDateString(),
        'hari_ke_berangkat' => 14, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Halaman sekolah', 'catatan' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null,
        'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-2612-ROMB01',
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 10_000_000, 'total_teks' => 'Rp 10.000.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 10_000_000, 'sisa_teks' => 'Rp 10.000.000',
            'dp' => 3_000_000, 'dp_teks' => 'Rp 3.000.000', 'dp_persen' => 30,
            'lunas' => false, 'jenis_disarankan' => 'dp',
        ],
        'pembayaran' => [], 'pembatalan' => null,
    ], $ubah);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.minim.keberangkatan', []);
    config()->set('uji.minim.rab', []);
    config()->set('uji.minim.kembar', null);
    config()->set('uji.minim.detail', null);
    config()->set('uji.minim.jejak', []);
    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.siap-pendaftaran');

    /*
     | SATU Http::fake untuk seluruh berkas, dan ragamnya lewat config.
     |
     | Http::fake yang dipanggil kedua kali MENAMBAH stub, bukan
     | menggantikannya — closure pertama tetap menang. Fake kedua di dalam satu
     | uji karena itu tidak pernah jalan, dan ujinya gagal sambil menunjuk
     | tempat yang salah: data yang terbaca milik stub pertama.
     */
    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'paket_wisata' => [paketMinim(config('uji.minim.keberangkatan'))],
                'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
            ]]);
        }

        if (str_contains($permintaan->url(), '/rab/siap-pendaftaran')) {
            return Http::response(['data' => config('uji.minim.rab')]);
        }

        if (str_contains($permintaan->url(), '/jejak-audit')) {
            return Http::response(['data' => config('uji.minim.jejak')]);
        }

        if ($kembar = config('uji.minim.kembar')) {
            return Http::response($kembar, 422);
        }

        // GET /pendaftaran/{id} — layar detail dan daftar peserta.
        if ($permintaan->method() === 'GET') {
            return Http::response(['data' => config('uji.minim.detail') ?: pendaftaranMinim()]);
        }

        return Http::response(['data' => pendaftaranMinim([
            'jumlah_peserta' => 4,
            'paket' => ['nama' => 'Study Tour Jogja'],
        ])], 201);
    });
});

// ======================= KEMBARAN =======================

test('penolakan kembaran jadi pertanyaan di layar, bukan toast yang lenyap', function () {
    /*
     | Yang harus diputuskan admin — "ini rombongan kedua, atau tombolnya
     | tertekan dua kali?" — tidak bisa dijawab oleh pesan yang hilang tiga
     | detik kemudian. Yang terjadi sesudahnya: ia menekan Daftarkan lagi.
     */
    config()->set('uji.minim.kembar', [
        'pesan' => 'Nomor ini sudah punya pendaftaran OT-2612-LAMA (Bu Siti, 4 orang).',
        'kembaran' => ['id' => 300, 'kode' => 'OT-2612-LAMA', 'nama' => 'Bu Siti', 'jumlah_peserta' => 4],
        'butuh_paksa' => true,
    ]);

    Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->set('hargaJual', '750.000')
        ->call('simpan')
        ->assertSet('kembaran.kode', 'OT-2612-LAMA')
        ->assertSee('OT-2612-LAMA')
        ->assertSee('Ini rombongan kedua, tetap daftarkan')
        // Tidak berpindah ke lembar serah terima: tidak ada yang tersimpan.
        ->assertSet('hasil', []);
});

test('penanda paksa TIDAK terkirim pada kiriman pertama', function () {
    Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->set('hargaJual', '750.000')
        ->call('simpan')
        ->assertHasNoErrors();

    expect(kirimanMinim())->not->toHaveKey('paksa');
});

test('menjawab "ini rombongan kedua" mengirim penanda paksa', function () {
    config()->set('uji.minim.kembar', [
        'pesan' => 'Nomor ini sudah punya pendaftaran OT-2612-LAMA.',
        'kembaran' => ['id' => 300, 'kode' => 'OT-2612-LAMA', 'nama' => 'Bu Siti', 'jumlah_peserta' => 4],
        'butuh_paksa' => true,
    ]);

    $halaman = Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->set('hargaJual', '750.000')
        ->call('simpan');

    // Orcha berhenti menolak begitu penandanya ikut; kiriman kedua lolos.
    config()->set('uji.minim.kembar', null);

    $halaman->call('simpan')->assertSet('kembaran', []);

    expect(kirimanMinim()['paksa'] ?? null)->toBeTrue();
});

test('membetulkan nomornya MENCABUT jawaban kembaran', function () {
    /*
     | Jawaban "ya, rombongan kedua" berlaku untuk kiriman yang ditanyakan.
     | Dibiarkan menempel, admin yang ternyata cuma salah ketik nomor tetap
     | mengirim penanda paksa — dan kembaran yang sebenarnya lolos tanpa
     | pernah ditanyakan lagi.
     */
    config()->set('uji.minim.kembar', [
        'pesan' => 'Nomor ini sudah punya pendaftaran OT-2612-LAMA.',
        'kembaran' => ['id' => 300, 'kode' => 'OT-2612-LAMA'],
        'butuh_paksa' => true,
    ]);

    Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->set('hargaJual', '750.000')
        ->call('simpan')
        ->assertSet('kembaran.kode', 'OT-2612-LAMA')
        ->set('whatsapp', '081299998888')
        ->assertSet('kembaran', [])
        ->assertSet('kembaranPesan', '');
});

// ======================= JENIS KELAMIN =======================

test('jenis kelamin terbaca dari tempelan, di kolom mana pun ia berada', function () {
    /*
     | Daftar yang dikirim panitia tidak punya susunan kolom yang tetap: ada
     | yang menaruh kelamin di kolom kedua, ada yang sesudah titik jemput.
     | Dibaca menurut POSISI, separuh rombongan masuk dengan titik jemput
     | berisi "L" — tanpa galat.
     */
    $halaman = Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('tempel', "Budi Santoso, L, Terminal Bungurasih\nSari Dewi, Stasiun Gubeng, Perempuan");

    $peserta = $halaman->get('peserta');

    expect($peserta[0])->toBe([
        'nama' => 'Budi Santoso',
        'titik_jemput' => 'Terminal Bungurasih',
        'jenis_kelamin' => 'Laki-laki',
    ])->and($peserta[1])->toBe([
        'nama' => 'Sari Dewi',
        'titik_jemput' => 'Stasiun Gubeng',
        'jenis_kelamin' => 'Perempuan',
    ]);
});

test('jenis kelamin ikut terkirim ke Orcha', function () {
    Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->set('hargaJual', '750.000')
        ->set('jumlahPeserta', 1)
        ->set('peserta.0.nama', 'Budi Santoso')
        ->set('peserta.0.jenis_kelamin', 'Laki-laki')
        ->call('simpan')
        ->assertHasNoErrors();

    expect(kirimanMinim()['peserta'][0]['jenis_kelamin'] ?? null)->toBe('Laki-laki');
});

test('ejaannya persis seperti borang kesehatan, bukan singkatan', function () {
    /*
     | Pembagian kamar dan kursi menyaring tepat pada "Laki-laki" dan
     | "Perempuan". "L" atau "Pria" membuat pesertanya jatuh ke kelompok
     | "belum diketahui" — dan pembagiannya berhenti tanpa satu pun galat.
     */
    $halaman = Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('tempel', "Budi, pria\nSari, wanita\nRian, M\nDewi, F");

    expect(collect($halaman->get('peserta'))->pluck('jenis_kelamin')->all())
        ->toBe(['Laki-laki', 'Perempuan', 'Laki-laki', 'Perempuan']);
});

// ======================= BARIS KOSONG =======================

test('menaikkan jumlah peserta melahirkan barisnya sendiri', function () {
    /*
     | Sebelum ini, jumlah 40 dengan 1 baris menuntut 39 kali tekan "Tambah
     | baris". Yang sebenarnya terjadi: admin menekannya beberapa kali,
     | menyimpan, dan sisanya tinggal sebagai kursi tanpa nama.
     */
    $halaman = Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('jumlahPeserta', 6);

    expect($halaman->get('peserta'))->toHaveCount(6);

    $halaman->assertSee('0 dari 6 nama terisi');
});

test('menurunkan jumlahnya tidak pernah membuang nama yang sudah diketik', function () {
    $halaman = Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('jumlahPeserta', 4)
        ->set('peserta.3.nama', 'Dewi Lestari')
        ->set('jumlahPeserta', 2);

    // Dua baris tersisa yang kosong dibuang; baris bernama di ujung TIDAK.
    expect(collect($halaman->get('peserta'))->pluck('nama')->filter()->values()->all())
        ->toBe(['Dewi Lestari']);
});

// ======================= SISA KURSI =======================

test('sisa kursi terlihat walau paketnya cuma punya satu keberangkatan', function () {
    /*
     | Pemilih tanggal — satu-satunya tempat sisa kursi dulu tertulis — tidak
     | muncul pada paket satu-rombongan. Padahal kuotanya tetap ada, dan paket
     | satu-rombongan itulah bentuk yang paling sering dipakai study tour.
     */
    config()->set('uji.minim.keberangkatan', [keberangkatanMinim(['sisa_kursi' => 12])]);

    Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->assertSee('Sisa kursi keberangkatan ini')
        ->assertSee('12');
});

test('jumlah yang melebihi sisa kursi diperingatkan sebelum dikirim', function () {
    /*
     | Orcha memang menolaknya — tetapi penolakan itu tiba setelah empat puluh
     | nama diketik.
     */
    config()->set('uji.minim.keberangkatan', [keberangkatanMinim(['sisa_kursi' => 10])]);

    Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        ->set('jumlahPeserta', 25)
        ->assertSee('Sisa kursinya cuma 10');
});

test('kuota yang tidak dibatasi tidak memunculkan angka apa pun', function () {
    config()->set('uji.minim.keberangkatan', [keberangkatanMinim(['sisa_kursi' => null])]);

    Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('paketId', '5')
        // Keberangkatannya memang TERBACA — kalau tidak, uji ini lolos hampa:
        // daftar kosong juga menghasilkan null, dan angkanya pun tak muncul.
        ->assertSet('keberangkatanId', '77')
        ->assertDontSee('Sisa kursi keberangkatan ini');
});

// ======================= CATAT DP =======================

test('lembar serah terima menawarkan pencatatan DP langsung', function () {
    /*
     | DP study tour hampir selalu ditransfer di hari rombongannya didaftarkan
     | — sering sebelum admin menutup layar ini.
     */
    Livewire::actingAs(adminMinim())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Bu Siti')
        ->set('whatsapp', '081234567890')
        ->set('hargaJual', '750.000')
        ->call('simpan')
        /*
         | Teks tombolnya dipecah <span> sejak 23 Des 2026: di ponsel ia
         | berbunyi "Catat DP masuk", karena bentuk panjangnya menembus tepi
         | kotak kuningnya di 390px (terukur: kanan=348, kotak=334). Yang
         | dijaga di sini tetap sama — tombolnya ADA dan menuju ?bayar=1.
         */
        ->assertSee('Catat DP<span class="d-none d-sm-inline"> yang sudah</span> masuk', false)
        ->assertSee('/admin/orcha/pendaftaran/414?bayar=1', false);
});

test('formulir pembayaran terisi jenis dan nominal dari tagihan', function () {
    /*
     | Angka yang admin ketik di sana bukan angka bebas: ia sedang mencocokkan
     | mutasi rekening dengan tagihan yang Orcha sudah hitung. Mengetiknya
     | ulang berarti mengetik ulang angka yang sudah tertulis di layar yang
     | sama — dan pada angka jutaan, satu digit paling mudah hilang di situ.
     */
    Livewire::actingAs(adminMinim())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 414])
        ->call('bukaFormulirBayar')
        ->assertSet('bayar.jenis', 'dp')
        ->assertSet('bayar.nominal', '3.000.000')
        ->assertSet('bayar.atas_nama_pengirim', 'Bu Siti');
});

test('yang sudah DP ditawari SISANYA, bukan DP lagi', function () {
    config()->set('uji.minim.detail', pendaftaranMinim([
        'status' => 'dp_masuk', 'status_label' => 'DP Masuk',
        'tagihan' => [
            'total' => 10_000_000, 'total_teks' => 'Rp 10.000.000',
            'sudah' => 3_000_000, 'sudah_teks' => 'Rp 3.000.000',
            'sisa' => 7_000_000, 'sisa_teks' => 'Rp 7.000.000',
            'dp' => 3_000_000, 'dp_teks' => 'Rp 3.000.000', 'dp_persen' => 30,
            'lunas' => false, 'jenis_disarankan' => 'pelunasan',
        ],
    ]));

    Livewire::actingAs(adminMinim())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 414])
        ->call('bukaFormulirBayar')
        ->assertSet('bayar.jenis', 'pelunasan')
        ->assertSet('bayar.nominal', '7.000.000');
});

test('?bayar=1 membuka formulirnya sekalian, sudah terisi', function () {
    /*
     | Dipakai tombol di lembar serah terima. Tanpa ini, mencatat DP yang baru
     | masuk berarti mencari pendaftaran yang BARU SAJA dibuat di daftar,
     | membukanya, lalu menekan satu tombol lagi.
     */
    $this->actingAs(adminMinim());

    Livewire::withQueryParams(['bayar' => '1'])
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 414])
        ->assertSet('bukaBayar', true)
        ->assertSet('bayar.nominal', '3.000.000');
});

test('formulirnya TIDAK terbuka sendiri lagi setelah ditutup', function () {
    /*
     | Permintaan ?bayar=1 berlaku untuk satu permintaan HTTP. Dijadikan
     | properti Livewire ia bertahan, dan formulirnya terbuka kembali setiap
     | kali admin menutupnya — layar yang menolak ditutup.
     */
    $this->actingAs(adminMinim());

    Livewire::withQueryParams(['bayar' => '1'])
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 414])
        ->assertSet('bukaBayar', true)
        ->call('tutupFormulirBayar')
        ->assertSet('bukaBayar', false);
});

// ======================= KURSI TANPA NAMA =======================

test('kursi yang belum bernama digambar sebagai barisnya sendiri', function () {
    /*
     | Sebelum ini daftar peserta hanya memuat nama yang tercatat, jadi
     | rombongan 4 orang dengan 1 nama terbaca sebagai rombongan 1 orang yang
     | lengkap. Yang menanggung akibatnya tour leader di hari keberangkatan:
     | absennya kurang tiga baris, dan tidak ada yang bisa dihubungi.
     */
    config()->set('uji.minim.detail', pendaftaranMinim([
        'peserta' => [['nama' => 'Budi Santoso', 'titik_jemput' => 'Terminal Bungurasih']],
    ]));

    Livewire::actingAs(adminMinim())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 414])
        ->assertSee('Kursi kosong')
        ->assertSee('1 dari 4');
});

test('rombongan yang namanya sudah lengkap tidak diberi baris kosong', function () {
    config()->set('uji.minim.detail', pendaftaranMinim([
        'jumlah_peserta' => 2,
        'peserta' => [
            ['nama' => 'Budi Santoso', 'titik_jemput' => 'Terminal Bungurasih'],
            ['nama' => 'Sari Dewi', 'titik_jemput' => 'Stasiun Gubeng'],
        ],
    ]));

    Livewire::actingAs(adminMinim())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 414])
        ->assertDontSee('Kursi kosong');
});

test('layar daftar peserta membuka kotak sebanyak kursinya', function () {
    /*
     | 40 kursi dengan 1 nama dulu berarti 39 kali tekan "Tambah baris".
     | Baris kosong yang tidak terisi tidak ikut tersimpan, jadi melebihkannya
     | tidak menambah data apa pun — cuma menghapus 39 klik.
     */
    config()->set('uji.minim.detail', pendaftaranMinim([
        'jumlah_peserta' => 7,
        'peserta' => [['nama' => 'Budi Santoso', 'titik_jemput' => 'Terminal Bungurasih']],
    ]));

    $halaman = Livewire::actingAs(adminMinim())
        ->test(OrchaPesertaForm::class, ['pendaftaran' => 414]);

    expect($halaman->get('barisPeserta'))->toHaveCount(7);

    // Nama yang sudah ada tetap di barisnya sendiri, tidak tergeser.
    expect($halaman->get('barisPeserta')[0]['nama'])->toBe('Budi Santoso');
});

// ======================= RIWAYAT =======================

test('riwayat pendaftaran tertutup sampai diminta', function () {
    /*
     | Satu panggilan Orcha lagi pada setiap penggambaran berarti seluruh layar
     | menunggu sesuatu yang biasanya tidak dibaca siapa pun.
     */
    config()->set('uji.minim.jejak', [[
        'id' => 1, 'admin' => 'Bu Rina', 'aksi' => 'ubah data pendaftaran',
        'ringkasan' => 'jumlah peserta 4 jadi 5', 'kode' => 'OT-2612-ROMB01',
        'waktu_teks' => '8 Desember 2026, 09:12',
    ]]);

    $halaman = Livewire::actingAs(adminMinim())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 414])
        ->assertSee('Riwayat Pendaftaran Ini')
        ->assertDontSee('jumlah peserta 4 jadi 5');

    expect(collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->filter(fn ($p) => str_contains($p->url(), '/jejak-audit'))
        ->count())->toBe(0);

    $halaman->call('togelRiwayat')
        ->assertSee('jumlah peserta 4 jadi 5')
        ->assertSee('Bu Rina');
});

test('riwayat disaring pada KODE, bukan lewat pencarian bebas', function () {
    /*
     | Pencarian bebas ikut menjaring baris milik pendaftaran lain yang
     | menyebut kode ini di kalimatnya — pemindahan rombongan, misalnya,
     | menyebut kode asal DAN kode tujuan. Daftar audit yang mencampur dua
     | benda lebih buruk daripada tidak ada daftarnya.
     */
    Livewire::actingAs(adminMinim())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 414])
        ->call('togelRiwayat');

    $jejak = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/jejak-audit'));

    expect($jejak?->url())->toContain('kode=OT-2612-ROMB01')
        ->and($jejak?->url())->not->toContain('cari=');
});

test('Orcha yang tidak menjawab tidak menaruh pesan merah di kepala halaman', function () {
    /*
     | Yang gagal cuma satu kartu tambahan. Mengisi $galat membuat admin
     | menyangka data pendaftarannya sendiri bermasalah — dan yang dilakukannya
     | berikutnya memuat ulang halaman, bukan mengabaikan kartunya.
     */
    config()->set('uji.minim.jejak', []);

    Livewire::actingAs(adminMinim())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 414])
        ->call('togelRiwayat')
        ->assertSet('galat', '')
        ->assertSee('Belum ada jejak yang tercatat');
});

test('tab Pemesan dibuka oleh identitasnya, bukan oleh jejak audit', function () {
    /*
     | Urutan kartu di dalam satu tab = urutan DOM-nya, karena tiap tab
     | ditandai x-show. Dulu kartu "Riwayat Pendaftaran Ini" berdiri di DEPAN:
     | tab yang dibuka untuk menjawab "siapa yang harus saya telepon" dimulai
     | dengan daftar siapa-mengubah-apa, dan kartu identitasnya yang ketiga.
     |
     | Riwayat ditaruh paling akhir: ia dibaca saat ada yang dipersoalkan,
     | bukan saat layarnya dibuka.
     */
    Livewire::actingAs(adminMinim())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 414])
        ->assertSeeInOrder([
            'Pemesan &amp; Perjalanan',
            'Riwayat Pendaftaran Ini',
        ], false);
});
