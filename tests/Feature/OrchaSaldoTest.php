<?php

/**
 * Titipan saldo pelanggan: layarnya, dan cara memakainya.
 *
 * Cacat yang melahirkan layar ini DIAM selama berbulan-bulan: tabel titipan di
 * Orcha berdiri sejak November 2026, ditulis oleh perpindahan paket yang
 * kelebihan bayar, dan tidak pernah dibaca oleh satu baris kode pun di kedua
 * aplikasi. Uang pelanggan tercatat rapi tanpa seorang pun yang bisa
 * melihatnya — dan yang terjadi di meja kerja adalah pelanggan menyetor ULANG
 * penuh untuk trip berikutnya sementara titipannya menggantung.
 *
 * Yang dijaga di sini: angkanya tidak dikarang lemon (Orcha tetap pemutusnya),
 * tombolnya tidak menawarkan yang pasti ditolak, dan baris titipan tidak
 * menyaru sebagai transfer yang mutasinya bisa dicari.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminSaldo(): User
{
    $role = Role::create(['name' => 'uji-saldo-'.uniqid(), 'description' => 'uji titipan saldo']);

    foreach (['akses_orcha', 'view_orcha_kesehatan'] as $nama) {
        $izin = Permission::firstOrCreate(['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']);
        $role->permissions()->attach($izin->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function barisTitipan(array $ubah = []): array
{
    return array_merge([
        'id' => 11,
        'whatsapp' => '081234567890',
        'nama' => 'Bu Eva',
        'nominal' => 2000000,
        'nominal_teks' => 'Rp 2.000.000',
        'asal_kode' => 'OT-1125-LAMA1',
        'alasan' => 'Kelebihan bayar setelah pindah paket',
        'terpakai' => false,
        'terpakai_kode' => null,
        'terpakai_pada' => null,
        'dicatat_oleh' => 'admin lama',
        'dibuat_pada' => now()->subMonth()->toIso8601String(),
    ], $ubah);
}

function pendaftaranBersaldo(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'kode' => 'OT-0309-SAL001', 'nama' => 'Bu Eva',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 8, 'pendamping_gratis' => 0, 'peserta_dibayar' => 8,
        'peserta' => [], 'jemput_per_titik' => [],
        'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo', 'titik_jemput' => []],
        'nama_paket' => 'Open Trip Bromo',
        'tanggal_berangkat' => now()->addDays(40)->toDateString(),
        'hari_ke_berangkat' => 40, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Terminal', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-0309-SAL001',
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 8000000, 'sisa_teks' => 'Rp 8.000.000',
            'dp' => 2400000, 'dp_teks' => 'Rp 2.400.000', 'dp_persen' => 30,
            'lunas' => false, 'jenis_disarankan' => 'dp',
        ],
        'saldo_pemesan' => [
            'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000', 'jumlah' => 1,
            'bisa_dipakai' => 2000000, 'bisa_dipakai_teks' => 'Rp 2.000.000',
        ],
        'pembayaran' => [], 'pembatalan' => null,
    ], $ubah);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

/** Fake untuk layar daftar titipan. */
function fakeDaftarTitipan(array $daftar, array $ringkasan = []): void
{
    Http::fake(function ($permintaan) use ($daftar, $ringkasan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        return Http::response([
            'data' => $daftar,
            'meta' => [
                'halaman' => 1, 'per_halaman' => 10, 'total' => count($daftar),
                'halaman_terakhir' => 1,
                'ringkasan' => $ringkasan + [
                    'tersedia_nominal' => 2000000, 'tersedia_teks' => 'Rp 2.000.000',
                    'tersedia_jumlah' => count($daftar), 'orang' => 1,
                ],
            ],
        ]);
    });
}

// ======================= DAFTARNYA =======================

test('daftar titipan tampil beserta jumlah yang masih kami pegang', function () {
    fakeDaftarTitipan([barisTitipan()]);

    Livewire::actingAs(adminSaldo())
        ->test(OrchaSaldoList::class)
        ->assertOk()
        ->assertSee('Bu Eva')
        ->assertSee('Rp 2.000.000')
        ->assertSee('OT-1125-LAMA1')
        // Angkanya kewajiban, bukan pendapatan — dan itu yang dibaca pertama
        // oleh orang keuangan yang membuka layar ini.
        ->assertSee('Masih kami pegang');
});

test('bawaannya hanya yang masih bisa dipakai', function () {
    fakeDaftarTitipan([barisTitipan()]);

    $layar = Livewire::actingAs(adminSaldo())->test(OrchaSaldoList::class);

    // Daftar yang bawaannya memuat yang sudah terpakai membuat angka di kepala
    // admin selalu lebih besar daripada kenyataannya.
    expect($layar->get('keadaan'))->toBe('tersedia');

    $dikirim = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0]->url())
        ->first(fn ($url) => str_contains($url, '/saldo'));

    expect($dikirim)->toContain('keadaan=tersedia');
});

test('titipan yang sudah terpakai tidak punya tombol hapus', function () {
    // Barisnya diacu oleh pembayaran di pesanan yang memakainya; menghapusnya
    // meninggalkan pembayaran yang asalnya tidak bisa ditelusuri.
    fakeDaftarTitipan([barisTitipan([
        'terpakai' => true, 'terpakai_kode' => 'OT-0309-SAL001',
        'terpakai_pada' => now()->toIso8601String(),
    ])]);

    $html = Livewire::actingAs(adminSaldo())
        ->test(OrchaSaldoList::class)
        ->assertSee('Terpakai')
        ->html();

    expect($html)->not->toMatch('/data-action="hapus"/');
});

test('titipan yang masih tersedia bisa dihapus, dengan dialog yang menyebut nominalnya', function () {
    fakeDaftarTitipan([barisTitipan()]);

    $html = Livewire::actingAs(adminSaldo())->test(OrchaSaldoList::class)->html();

    // "Apakah Anda yakin?" membuat orang menekan Ya untuk baris yang salah.
    expect($html)->toMatch('/data-action="hapus"/');
    expect($html)->toContain('Hapus titipan Rp 2.000.000?');
});

test('menolak catatan titipan tanpa nominal, tanpa menembak Orcha', function () {
    fakeDaftarTitipan([]);

    Livewire::actingAs(adminSaldo())
        ->test(OrchaSaldoList::class)
        ->call('bukaTambah')
        ->set('isian.whatsapp', '081234567890')
        ->set('isian.asal_kode', 'OT-ABC')
        ->set('nominal', '')
        ->call('simpan')
        ->assertHasErrors('nominal');

    // Titipan nol tidak menitipkan apa pun tetapi tetap terbaca sebagai janji
    // kepada pelanggan di daftar.
    $kirim = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->filter(fn ($p) => $p->method() === 'POST');

    expect($kirim)->toBeEmpty();
});

test('nominal titipan dikirim sebagai angka, bukan teks bertitik', function () {
    fakeDaftarTitipan([]);

    Livewire::actingAs(adminSaldo())
        ->test(OrchaSaldoList::class)
        ->call('bukaTambah')
        ->set('isian.whatsapp', '0812-3456-7890')
        ->set('isian.asal_kode', 'OT-ABC')
        ->set('nominal', '750000')
        ->call('simpan');

    $kirim = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => $p->method() === 'POST');

    expect($kirim)->not->toBeNull();
    expect($kirim->data()['nominal'])->toBe(750000);
    // Nomornya dikirim apa adanya; yang menormalkannya Orcha, satu tempat
    // untuk kedua aplikasi.
    expect($kirim->data()['whatsapp'])->toBe('0812-3456-7890');
});

test('sesudah mencatat, daftarnya kembali ke yang tersedia', function () {
    fakeDaftarTitipan([]);

    $layar = Livewire::actingAs(adminSaldo())
        ->test(OrchaSaldoList::class)
        ->set('keadaan', 'terpakai')
        ->call('bukaTambah')
        ->set('isian.whatsapp', '081234567890')
        ->set('isian.asal_kode', 'OT-ABC')
        ->set('nominal', '750000')
        ->call('simpan');

    // Titipan baru selalu tersedia. Kalau daftarnya tetap menampilkan yang
    // terpakai, admin melihat layar yang tidak berubah dan menyimpulkan
    // simpanannya gagal.
    expect($layar->get('keadaan'))->toBe('tersedia');
    expect($layar->get('tambah'))->toBeFalse();
});

// ======================= MEMAKAINYA DI LAYAR PESANAN =======================

/** Fake untuk layar detail pendaftaran. */
function fakeDetailBersaldo(array $pendaftaran): void
{
    Http::fake(function ($permintaan) use ($pendaftaran) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'saldo' => 'Titipan Saldo'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
                'doku' => ['aktif' => false, 'metode' => []],
            ]]);
        }

        if (str_contains($permintaan->url(), '/pakai-saldo')) {
            return Http::response([
                'pesan' => 'Titipan Rp 2.000.000 dipakai. Status pesanan ikut menjadi DP Masuk.',
                'data' => ['terpakai' => 2000000, 'sisa_saldo' => 0],
            ], 201);
        }

        return Http::response(['data' => $pendaftaran]);
    });
}

test('titipan pemesan disebut di kartu uang, berikut yang muat di sisa tagihan', function () {
    fakeDetailBersaldo(pendaftaranBersaldo());

    $html = Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->assertOk()
        ->html();

    expect($html)->toContain('id="pd-saldo-titipan"');
    expect($html)->toContain('punya titipan Rp 2.000.000');
});

test('tidak ada blok titipan sama sekali kalau pemesannya tidak punya', function () {
    fakeDetailBersaldo(pendaftaranBersaldo(['saldo_pemesan' => [
        'nominal' => 0, 'nominal_teks' => 'Rp 0', 'jumlah' => 0,
        'bisa_dipakai' => 0, 'bisa_dipakai_teks' => 'Rp 0',
    ]]));

    $html = Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->html();

    // Blok yang selalu ada tetapi hampir selalu nol cuma menambah benda yang
    // harus diabaikan mata di kartu yang paling sering dibaca.
    expect($html)->not->toContain('id="pd-saldo-titipan"');
});

test('titipan yang ada tetapi tidak muat disebut sebabnya, bukan tombolnya dihilangkan diam-diam', function () {
    fakeDetailBersaldo(pendaftaranBersaldo([
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => 8000000, 'sudah_teks' => 'Rp 8.000.000',
            'sisa' => 0, 'sisa_teks' => 'Rp 0',
            'dp' => 2400000, 'dp_teks' => 'Rp 2.400.000', 'dp_persen' => 30,
            'lunas' => true, 'jenis_disarankan' => 'pelunasan',
        ],
        'saldo_pemesan' => [
            'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000', 'jumlah' => 1,
            'bisa_dipakai' => 0, 'bisa_dipakai_teks' => 'Rp 0',
        ],
    ]));

    $html = Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->html();

    // Titipan yang terlihat ada tetapi tidak bisa dipakai, tanpa keterangan,
    // terbaca sebagai kerusakan.
    expect($html)->toContain('id="pd-saldo-titipan"');
    expect($html)->toContain('sudah tidak punya sisa tagihan');
    expect($html)->not->toMatch('/data-action="pakaiSaldo"/');
});

test('kosong berarti sebanyak yang muat — nominal tidak ikut terkirim', function () {
    fakeDetailBersaldo(pendaftaranBersaldo());

    Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaPakaiSaldo')
        ->call('pakaiSaldo');

    $kirim = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/pakai-saldo'));

    expect($kirim)->not->toBeNull();
    // Tanpa nominal, Orcha yang menghitung sebanyak apa yang muat. Mengirim
    // angka yang lemon hitung sendiri berarti dua rumus untuk satu angka uang.
    expect($kirim->data())->not->toHaveKey('nominal');
});

test('nominal yang disebut admin dikirim sebagai angka', function () {
    fakeDetailBersaldo(pendaftaranBersaldo());

    Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaPakaiSaldo')
        ->set('saldoNominal', '500.000')
        ->call('pakaiSaldo');

    $kirim = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/pakai-saldo'));

    expect($kirim->data()['nominal'])->toBe(500000);
});

test('menolak nominal yang melebihi yang muat, tanpa menembak Orcha', function () {
    fakeDetailBersaldo(pendaftaranBersaldo());

    Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaPakaiSaldo')
        ->set('saldoNominal', '9.000.000')
        ->call('pakaiSaldo')
        ->assertHasErrors('saldoNominal');

    /*
     | Penjagaan di lemon BUKAN pengganti penjagaan di Orcha — ia tetap yang
     | memutuskan, dan ia yang mengunci baris titipannya. Yang dihindari di
     | sini cuma perjalanan ke server untuk penolakan yang sudah bisa diketahui
     | dari angka yang tertera di layar yang sama.
     */
    $kirim = collect(Http::recorded())
        ->map(fn ($pasang) => $pasang[0])
        ->first(fn ($p) => str_contains($p->url(), '/pakai-saldo'));

    expect($kirim)->toBeNull();
});

test('tombolnya dikonfirmasi lebih dulu, dan dialognya menyebut angkanya', function () {
    fakeDetailBersaldo(pendaftaranBersaldo());

    $html = Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaPakaiSaldo')
        ->html();

    // Dialognya BUKAN pengamannya — wewenang dan angkanya tetap diperiksa
    // Orcha. Ia menahan salah-tekan, dan karena itu harus menyebut angkanya.
    expect($html)->toMatch('/data-action="pakaiSaldo"/');
    expect($html)->toContain('Rp 2.000.000 dari titipan Bu Eva');
});

test('baris pembayaran dari titipan tidak menyaru sebagai transfer yang mutasinya bisa dicari', function () {
    fakeDetailBersaldo(pendaftaranBersaldo([
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => 2000000, 'sudah_teks' => 'Rp 2.000.000',
            'sisa' => 6000000, 'sisa_teks' => 'Rp 6.000.000',
            'dp' => 2400000, 'dp_teks' => 'Rp 2.400.000', 'dp_persen' => 30,
            'lunas' => false, 'jenis_disarankan' => 'pelunasan',
        ],
        'pembayaran' => [[
            'id' => 31, 'jenis' => 'saldo', 'jenis_label' => 'Titipan Saldo',
            'kanal' => 'saldo', 'kanal_label' => 'Titipan Saldo', 'rincian' => null,
            'nominal' => 2000000, 'nominal_formatted' => 'Rp 2.000.000',
            'tanggal_transfer' => now()->toDateString(),
            'bank_pengirim' => 'Titipan saldo', 'atas_nama_pengirim' => 'Bu Eva',
            'bukti' => null, 'catatan' => 'Dipakai dari titipan pesanan OT-1125-LAMA1.',
            'status' => 'diterima', 'status_label' => 'Diterima',
            'catatan_admin' => 'Titipan saldo dipakai oleh admin — tidak ada uang yang berpindah rekening hari ini.',
            'dibuat_pada' => now()->toIso8601String(),
        ]],
    ]));

    $html = Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->html();

    /*
     | Dua cacat yang dihindari sekaligus, keduanya membuat admin mencari hal
     | yang tidak ada:
     |
     |   "Tanpa bukti" — kotak itu jujur untuk transfer manual yang buktinya
     |   belum dilampirkan. Untuk titipan tidak ada yang hilang: tidak ada
     |   transfer, jadi tidak ada tangkapan layar yang bisa dilampirkan.
     |
     |   Ikon bank — membuat admin membuka mutasi rekening mencari uang masuk
     |   yang memang tidak akan pernah ada di sana.
     */
    // Diperiksa pada MARKAHNYA, bukan pada nama kelasnya: .orcha-bukti-kosong
    // juga tertulis di blok CSS halaman yang sama, jadi assertDontSee atasnya
    // lolos hampa — selalu "terlihat", apa pun yang digambar barisnya.
    expect($html)->not->toMatch('/<span>Tanpa bukti<\/span>/');
    expect($html)->toContain('bi-wallet2');
    expect($html)->toContain('Titipan saldo');
});

/*
 |--------------------------------------------------------------------------
 | Rupa layar: bahasa rupa dasbor, sama dengan Pendaftaran Trip
 |--------------------------------------------------------------------------
 |
 | Diminta pemilik proyek: "perbaiki tampilan nya seperti pendaftaran trip".
 | Yang dijaga di bawah ini BUKAN seleranya, melainkan tiga hal yang kalau
 | hilang tidak menimbulkan galat apa pun.
 */

test('jendela catat titipan memakai kerangka jendela yang gayanya memang ikut terkirim', function () {
    /*
     | Lahir dari cacat yang DIAM.
     |
     | Jendelanya dulu memakai .orcha-tirai/.orcha-jendela — dan aturan kedua
     | kelas itu hidup HANYA di dalam lembar gaya layar Pelanggan, yang layar
     | ini tidak pernah memuat. Jadi "Catat titipan" selama ini tergambar
     | tanpa tirai, tanpa panel, dan tanpa posisi: sekadar blok yang menumpuk
     | di dasar halaman, di bawah tabelnya.
     |
     | Tidak ada galat, tidak ada uji yang merah, dan ketujuh angka kerapian
     | pun tidak menyentuhnya — yang rusak bukan tata letaknya melainkan
     | gaya yang tidak pernah sampai.
     */
    fakeDaftarTitipan([]);

    $html = Livewire::actingAs(adminSaldo())->test(OrchaSaldoList::class)
        ->call('bukaTambah')
        ->html();

    // Kerangka .ts-modal milik sistem desain, yang hidup di dasbor-gaya…
    expect(str_contains($html, '<div class="ts-modal-back"'))->toBeTrue(
        'jendela tanpa tirai — kerangka .ts-modal tidak dipakai'
    );
    expect(str_contains($html, 'ts-modal-card'))->toBeTrue();

    // …dan BUKAN kelas yang gayanya tinggal di layar lain.
    expect(str_contains($html, 'orcha-tirai'))->toBeFalse(
        'kembali ke .orcha-tirai, yang aturannya cuma ada di lembar gaya layar Pelanggan'
    );

    // Lembar gayanya memang ikut terkirim bersama halamannya.
    $halaman = $this->actingAs(adminSaldo())
        ->get(route('admin.orcha.saldo'))->assertOk()->getContent();

    expect(str_contains($halaman, '.ts-modal-back {'))->toBeTrue(
        'aturan tirainya tidak ikut — dasbor-gaya belum dimuat layar ini'
    );
});

test('tabelnya berhenti selebar 860px di ponsel, supaya kartunya tidak digulung mendatar', function () {
    /*
     | Terukur, bukan dikira: sebelum pembatalnya ada, innerWidth 390 tetapi
     | lebar barisnya 830 — barisnya memang sudah berubah jadi kartu, tetapi
     | tabelnya masih 860px, jadi kartu itu digulung MENDATAR di dalam
     | .dsb-tabel-bungkus. Yang terlihat cuma sisi kiri tiap sel; nomor
     | WhatsApp pemilik uangnya duduk di luar layar.
     |
     | Sebabnya kekhususan: pagar @media TIDAK menambah kekhususan, jadi
     | `.sl-tabel { min-width: 860px }` yang berdiri sesudah dasbor-gaya
     | mengalahkan `.dsb-tabel { min-width: 0 }` yang ada di dalam
     | @media (max-width: 767.98px).
     |
     | Ketujuh angka melaporkan BERSIH sebelum maupun sesudah: gulirannya ada
     | di dalam pembungkus tabel, satu-satunya tempat gulir mendatar memang
     | dibolehkan.
     */
    fakeDaftarTitipan([barisTitipan()]);

    $html = Livewire::actingAs(adminSaldo())->test(OrchaSaldoList::class)->html();

    expect(preg_match('/@media \(max-width: 767\.98px\) \{[^}]*\.sl-tabel \{ min-width: 0; \}/s', $html))->toBe(
        1,
        'pembatal min-width di ponsel hilang — kartu ponselnya akan digulung mendatar'
    );
});

test('sel aksi baris yang sudah terpakai memakai penanda yang benar-benar terlihat', function () {
    /*
     | .dsb-tabel-samar itu `display: none` di ≥1200px DAN di ≤767px — ia
     | salinan kolom untuk lebar menengah, bukan penanda sel kosong. Dipakai
     | sebagai penanda, sel Aksi baris yang sudah terpakai benar-benar kosong
     | di desktop maupun di ponsel.
     |
     | Dan penghitung selKosong TIDAK menangkapnya: elemennya ada, yang tidak
     | ada cuma tampilannya. Ketahuan dengan melihat PNG-nya.
     */
    fakeDaftarTitipan([barisTitipan([
        'terpakai' => true, 'terpakai_kode' => 'OT-20261212-XYZ77',
        'terpakai_pada' => '2026-12-12T10:15:00+07:00',
    ])]);

    $html = Livewire::actingAs(adminSaldo())->test(OrchaSaldoList::class)->html();

    expect(str_contains($html, '<span class="dsb-tabel-meta sl-tanpa-aksi">—</span>'))->toBeTrue(
        'penanda sel aksi hilang atau diganti kelas yang tidak selalu tampil'
    );
    // Bentuk MARKAHNYA yang dilarang, bukan namanya: nama kelas telanjang
    // juga ada di ATURAN GAYA-nya di dasbor-gaya, yang ikut terkirim
    // bersama komponen ini — penjaga yang mencari namanya akan selalu
    // menemukan aturannya dan merah tanpa ada yang salah.
    expect(str_contains($html, 'class="dsb-tabel-samar"'))->toBeFalse(
        '.dsb-tabel-samar dipakai lagi — ia tersembunyi di ≥1200px dan di ≤767px'
    );
});

/*
|--------------------------------------------------------------------------
| Kedudukan tombol "Pakai titipan"
|--------------------------------------------------------------------------
|
| Permintaan pemilik proyek 30 Des 2026 atas tangkapan blok titipan: tidak
| boleh ada ruang kosong. Tombolnya dulu berdiri di baris SENDIRI di bawah
| kepala — selebar isinya (±170px) di baris selebar kartu (±1900px di 1280),
| jadi sisanya kosong. Satu-satunya pita kosong di kartu uang, dan di blok
| yang jarang muncul lubang seperti itu terbaca sebagai "ada yang gagal
| dimuat".
|
| Dijaga lewat KEDUDUKANNYA di markah, bukan lewat ada-tidaknya tombol:
| tombol yang pindah kembali ke bawah kepala tetap lulus uji "tombolnya
| ada", dan justru perpindahan itulah cacatnya.
*/

test('tombol Pakai titipan berdiri SEJAJAR judul, bukan di baris sendiri', function () {
    fakeDetailBersaldo(pendaftaranBersaldo());

    $html = Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->html();

    /*
     | Diperiksa lewat DOM, bukan regex.
     |
     | Versi pertama uji ini memakai regex "teks … lalu aksi" dan LOLOS saat
     | tombolnya dikembalikan ke bawah kepala — urutannya memang tetap sama,
     | yang berubah cuma kedalamannya, dan itu justru seluruh isi cacatnya.
     | Hanya penelusuran induk-anak yang bisa membedakan keduanya.
     */
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();

    $cari = new DOMXPath($dom);

    $diDalamKepala = $cari->query(
        '//*[@id="pd-saldo-titipan"]'
        .'//*[contains(concat(" ", @class, " "), " pd-saldo-kepala ")]'
        .'//*[contains(concat(" ", @class, " "), " pd-saldo-aksi ")]'
    );

    $diManaPun = $cari->query(
        '//*[@id="pd-saldo-titipan"]'
        .'//*[contains(concat(" ", @class, " "), " pd-saldo-aksi ")]'
    );

    expect($diManaPun->length)->toBe(1, 'tombol Pakai titipan tidak tergambar')
        ->and($diDalamKepala->length)->toBe(1);

    // Dan kepalanya tidak lagi memberi jarak ke bawah saat tidak ada apa pun
    // di bawahnya — jarak itu pita kosong kedua.
    expect($html)->toContain('pd-saldo-kepala pd-saldo-rapat');
});

test('saat formulirnya terbuka, tombol pembuka hilang dan jaraknya kembali', function () {
    /*
     | Batas dari uji di atas. Kalau .pd-saldo-rapat ikut terpasang saat
     | formulirnya terbuka, kotak nominal menempel pada judulnya — dan
     | tombol pembuka yang tetap tinggal di sebelah judul menawarkan membuka
     | hal yang sudah terbuka.
     */
    fakeDetailBersaldo(pendaftaranBersaldo());

    $uji = Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaPakaiSaldo');

    $html = $uji->html();

    expect($html)->toContain('id="pd-saldo-nominal"')
        // Jarum MARKAH. Nama kelasnya juga ada di <style> yang memang ikut
        // dirender, jadi jarum berupa nama kelas telanjang lolos hampa.
        ->and($html)->not->toContain('orcha-btn-lembut pd-saldo-aksi')
        ->and($html)->not->toContain('pd-saldo-kepala pd-saldo-rapat');
});

test('titipan yang tidak muat tidak menyisakan tempat tombol yang kosong', function () {
    /*
     | Keadaan ketiga, dan yang paling mudah terlewat: tidak ada tombol sama
     | sekali. Kalau kepalanya tetap memberi jarak ke bawah, blok ini
     | berakhir dengan pita kosong tanpa satu pun alasan — persis cacat yang
     | dilaporkan, cuma tanpa tombolnya.
     */
    fakeDetailBersaldo(pendaftaranBersaldo([
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => 8000000, 'sudah_teks' => 'Rp 8.000.000',
            'sisa' => 0, 'sisa_teks' => 'Rp 0',
            'dp' => 2400000, 'dp_teks' => 'Rp 2.400.000', 'dp_persen' => 30,
            'lunas' => true, 'jenis_disarankan' => 'pelunasan',
        ],
        'saldo_pemesan' => [
            'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000', 'jumlah' => 1,
            'bisa_dipakai' => 0, 'bisa_dipakai_teks' => 'Rp 0',
        ],
    ]));

    $html = Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->html();

    expect($html)->toContain('id="pd-saldo-titipan"')
        ->and($html)->toContain('pd-saldo-kepala pd-saldo-rapat')
        ->and($html)->not->toContain('orcha-btn-lembut pd-saldo-aksi');
});

/*
|--------------------------------------------------------------------------
| Bentuk borang "pakai titipan" saat TERBUKA
|--------------------------------------------------------------------------
|
| Permintaan pemilik proyek 30 Des 2026, putaran kedua atas blok yang sama:
| sesudah tombolnya ditekan, borangnya dua kolom 4/8 — kotak isian di
| sepertiga kiri, tombol rata kanan di dua-pertiga yang isinya cuma tombol.
| Di antara keduanya menganga ±377px kosong di 1280.
|
| Dibereskan dengan memindahkan keterangan "kosongkan untuk memakai …" dari
| bawah kotak ke TENGAH baris: lubangnya terisi kalimat yang memang perlu
| dibaca sebelum tombolnya ditekan, bukan jarak.
|
| Dijaga lewat DOM, bukan regex: yang berubah kedudukan keterangannya, dan
| urutannya di markah tetap sama sebelum maupun sesudah.
*/
function saldoDom(string $html): DOMXPath
{
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();

    return new DOMXPath($dom);
}

function saldoBorangTerbuka(): string
{
    fakeDetailBersaldo(pendaftaranBersaldo());

    return Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaPakaiSaldo')
        ->html();
}

test('borangnya tiga bagian sebaris: kotak, keterangan, lalu tombolnya', function () {
    $cari = saldoDom(saldoBorangTerbuka());

    foreach (['pd-saldo-medan', 'pd-saldo-petunjuk', 'pd-saldo-tombol'] as $bagian) {
        $ada = $cari->query(
            '//*[contains(concat(" ", @class, " "), " pd-saldo-borang ")]'
            .'/*[contains(concat(" ", @class, " "), " '.$bagian.' ")]'
        );

        // ANAK LANGSUNG, bukan keturunan: bagian yang terbungkus satu div
        // lagi keluar dari barisnya dan turun sendiri — persis bentuk lama.
        expect($ada->length)->toBe(1, $bagian.' bukan anak langsung .pd-saldo-borang');
    }
});

test('keterangan pindah ke tengah baris, tidak lagi menggantung di bawah kotak', function () {
    $cari = saldoDom(saldoBorangTerbuka());

    // Di dalam bagian tengah: ada.
    $diTengah = $cari->query(
        '//*[contains(concat(" ", @class, " "), " pd-saldo-petunjuk ")]'
        .'//*[contains(concat(" ", @class, " "), " is-petunjuk ")]'
    );

    // Di dalam bagian kotak isian: TIDAK ada. Inilah tempat lamanya, dan
    // di situlah ia meninggalkan lubang di sebelah kanan kotaknya.
    $diKotak = $cari->query(
        '//*[contains(concat(" ", @class, " "), " pd-saldo-medan ")]'
        .'//*[contains(concat(" ", @class, " "), " pd-saldo-pita ")]'
    );

    expect($diTengah->length)->toBe(1)
        ->and($diKotak->length)->toBe(0);
});

test('pesan galat menempati tempat yang SAMA dengan keterangannya', function () {
    /*
     | Kalau galatnya terbit di tempat lain, barisnya berubah bentuk tepat
     | saat admin sedang membetulkan angka uang — tombolnya berpindah di
     | bawah kursor. Yang diuji: galatnya di bagian tengah, dan keterangan
     | biasanya pergi (dua kalimat bertumpuk di satu tempat berarti dua
     | tinggi baris yang berbeda antara keadaan benar dan salah).
     */
    fakeDetailBersaldo(pendaftaranBersaldo());

    $html = Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaPakaiSaldo')
        ->set('saldoNominal', '9.000.000')
        ->call('pakaiSaldo')
        ->assertHasErrors('saldoNominal')
        ->html();

    $cari = saldoDom($html);

    $galat = $cari->query(
        '//*[contains(concat(" ", @class, " "), " pd-saldo-petunjuk ")]'
        .'//*[contains(concat(" ", @class, " "), " is-galat ")]'
    );

    $bantu = $cari->query(
        '//*[contains(concat(" ", @class, " "), " pd-saldo-petunjuk ")]'
        .'//*[contains(concat(" ", @class, " "), " is-petunjuk ")]'
    );

    expect($galat->length)->toBe(1)
        ->and($bantu->length)->toBe(0);
});

test('bentuk dua kolom yang lama sudah tidak dipakai lagi di blok ini', function () {
    /*
     | Jarum MARKAH yang menyebut KELASNYA. Kolom 4/8 itulah yang membelah
     | barisnya jadi "kotak" dan "sisa yang isinya cuma tombol", dan selama
     | kelas itu masih ada di sini lubangnya bisa kembali tanpa satu pun uji
     | lain berubah warna.
     */
    $cari = saldoDom(saldoBorangTerbuka());

    $kolomLama = $cari->query(
        '//*[@id="pd-saldo-titipan"]'
        .'//*[contains(concat(" ", @class, " "), " col-lg-4 ")'
        .' or contains(concat(" ", @class, " "), " col-lg-8 ")]'
    );

    expect($kolomLama->length)->toBe(0);
});

test('tulis pratinjau blok titipan di kartu uang', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    fakeDetailBersaldo(pendaftaranBersaldo([
        'saldo_pemesan' => [
            'nominal' => 1730000, 'nominal_teks' => 'Rp 1.730.000', 'jumlah' => 2,
            'bisa_dipakai' => 675000, 'bisa_dipakai_teks' => 'Rp 675.000',
        ],
    ]));

    $html = $this->actingAs(adminSaldo())->get('/admin/orcha/pendaftaran/7')
        ->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($html)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/detail-titipan-pemesan.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $html,
    ));

    expect(file_exists($dir.'/detail-titipan-pemesan.html'))->toBeTrue();
})->group('pratinjau');

test('tulis pratinjau borang pakai titipan yang TERBUKA', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan terbuka tidak bisa dipotret lewat GET biasa — bukaSaldo baru
     | menyala sesudah tombolnya ditekan. Jadi halamannya diambil utuh (biar
     | asetnya ikut), lalu isi komponennya DITUKAR dengan hasil render
     | sesudah tombolnya ditekan. Tanpa itu, borang ini satu-satunya bagian
     | kartu uang yang tidak pernah terukur — dan di situlah lubang ±377px
     | antara kotak isian dan tombolnya hidup berminggu-minggu.
     */
    fakeDetailBersaldo(pendaftaranBersaldo([
        'saldo_pemesan' => [
            'nominal' => 1730000, 'nominal_teks' => 'Rp 1.730.000', 'jumlah' => 2,
            'bisa_dipakai' => 675000, 'bisa_dipakai_teks' => 'Rp 675.000',
        ],
    ]));

    $penuh = $this->actingAs(adminSaldo())->get('/admin/orcha/pendaftaran/7')
        ->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $tertutup = Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])->html();

    $terbuka = Livewire::actingAs(adminSaldo())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
        ->call('bukaPakaiSaldo')->html();

    // Jarum MARKAH: nama kelas telanjang juga ada di <style> yang dirender.
    expect($terbuka)->toContain('id="pd-saldo-nominal"');

    $isi = fn (string $html) => substr(trim($html), strpos(trim($html), '>') + 1, -strlen('</div>'));

    $sebelum = $isi($tertutup);
    expect(substr_count($penuh, $sebelum))->toBe(1);

    $halaman = str_replace($sebelum, $isi($terbuka), $penuh);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/detail-titipan-terbuka.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman,
    ));

    expect(filesize($dir.'/detail-titipan-terbuka.html'))->toBeGreaterThan(20000);
})->group('pratinjau');

test('keterangan dan galatnya berbentuk PITA, bukan baris telanjang', function () {
    /*
     | Permintaan pemilik proyek 30 Des 2026, berlaku untuk seluruh layar:
     | teks di bawah isian diberi span — bertepi, bertint, berikon.
     |
     | Bukan soal hiasan. Kalimat abu-abu yang berdiri sejajar kotak isian
     | terbaca sebagai sisa tata letak, dan yang membacanya melewatinya —
     | padahal kalimat inilah yang menjawab "angka apa yang terkirim kalau
     | saya tekan tombol ini". Pada layar uang, keterangan yang terlewat
     | berakhir sebagai angka yang salah.
     |
     | Yang dijaga: BENTUKNYA — ikon, pembungkus span, dan angka uang yang
     | tidak boleh patah dua baris — untuk keadaan benar MAUPUN salah.
     | Pita yang cuma dipasang di satu keadaan membuat barisnya berubah
     | bentuk tepat saat admin membetulkan angka.
     */
    foreach (['is-petunjuk' => false, 'is-galat' => true] as $jenis => $pakaiGalat) {
        fakeDetailBersaldo(pendaftaranBersaldo());

        $uji = Livewire::actingAs(adminSaldo())
            ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 7])
            ->call('bukaPakaiSaldo');

        if ($pakaiGalat) {
            $uji->set('saldoNominal', '9.000.000')->call('pakaiSaldo');
        }

        $cari = saldoDom($uji->html());

        $pita = $cari->query(
            '//*[contains(concat(" ", @class, " "), " pd-saldo-pita ")'
            .' and contains(concat(" ", @class, " "), " '.$jenis.' ")]'
        );

        expect($pita->length)->toBe(1, $jenis.' tidak berbentuk pita');

        $ikon = $cari->query(
            '//*[contains(concat(" ", @class, " "), " pd-saldo-pita ")]/i[contains(@class, "bi-")]'
        );

        $teks = $cari->query(
            '//*[contains(concat(" ", @class, " "), " pd-saldo-pita ")]'
            .'/*[contains(concat(" ", @class, " "), " pd-saldo-pita-teks ")]'
        );

        expect($ikon->length)->toBe(1)
            ->and($teks->length)->toBe(1)
            // SPAN, bukan div: pembungkusnya harus sebaris supaya ikon dan
            // kalimatnya satu blok yang bisa dibungkus bersama.
            ->and($teks->item(0)->nodeName)->toBe('span');
    }
});

test('angka uang di dalam pita tidak boleh patah dua baris', function () {
    // Yang membacanya menduga digit yang berpindah baris, lalu
    // menyebutkannya lewat telepon. Ditebalkan di markah supaya aturan
    // white-space: nowrap punya sasaran.
    $cari = saldoDom(saldoBorangTerbuka());

    $angka = $cari->query(
        '//*[contains(concat(" ", @class, " "), " pd-saldo-pita ")]//strong'
    );

    expect($angka->length)->toBe(1)
        ->and(trim($angka->item(0)->textContent))->toBe('Rp 2.000.000');
});
