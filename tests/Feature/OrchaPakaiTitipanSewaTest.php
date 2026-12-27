<?php

/**
 * "Pakai titipan" di layar detail sewa kendaraan.
 *
 * Sampai 28 Desember 2026 titipan hanya bisa dipakai untuk trip — bukan
 * karena ada alasannya, melainkan karena PakaiSaldo di Orcha cuma menerima
 * PendaftaranOpenTrip. Penyewa yang titipannya Rp 2 juta tetap harus
 * membayar penuh sementara uangnya sendiri menganggur di kas kami, dan
 * satu-satunya jalan keluar yang tersedia bagi admin adalah mentransfernya
 * balik dulu lalu menerima transfer yang sama kembali.
 *
 * Yang dijaga di sini: tombolnya hanya muncul kalau memang ada yang bisa
 * dipakai HARI INI, dan ia menembak jalur sewa — bukan jalur pendaftaran.
 */

use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function ptwAdmin(): User
{
    $peran = Role::create(['name' => 'uji-ptw-'.uniqid(), 'description' => 'Peran uji titipan sewa']);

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

function ptwData(array $saldo): array
{
    // Kunci lengkapnya ditulis apa adanya, menyalin bentuk dari sewaUji() di
    // OrchaSewaTest — layar detail sewa membaca puluhan kunci lewat partial
    // (kerusakan_baru, rincian_denda, kondisi_*), dan fikstur yang cuma memuat
    // kunci yang "terasa relevan" merah pada partial, bukan pada yang diuji.
    return [
        'id' => 9, 'kode' => 'SK-2812-AB12CD',
        'nama' => 'Bu Eva', 'whatsapp' => '081234567890', 'email' => null,
        'kendaraan' => ['id' => 1, 'nama' => 'Hiace Premio', 'transmisi' => 'Manual',
            'sebutan' => 'Mobil', 'kapasitas' => 14, 'kursi_total' => 15],
        'sopir_label' => 'Lepas kunci', 'operasional_label' => '-',
        'satuan' => 'hari', 'satuan_label' => 'Hari', 'durasi' => 2, 'durasi_label' => '2 hari',
        'tanggal_mulai' => '2027-01-10', 'jam_mulai' => '08:00',
        'tanggal_selesai' => '2027-01-12', 'jam_selesai' => '08:00', 'jadwal_selesai' => null,
        'dengan_sopir' => false, 'luar_kota' => false, 'tujuan' => null,
        'lokasi_antar' => 'Bandara YIA', 'lokasi_kembali' => 'Bandara YIA',
        'terlambat' => false, 'terlambat_menit' => 0,
        'denda_keterlambatan_usulan' => 0, 'denda_kerusakan_usulan' => 0,
        'rincian_denda_kerusakan' => [], 'rincian_denda' => [],
        'diserahkan_pada' => null, 'dikembalikan_pada' => null,
        'kilometer_awal' => null, 'kilometer_akhir' => null,
        'bahan_bakar_awal' => null, 'bahan_bakar_akhir' => null,
        'jaminan' => null, 'berkas_jaminan' => null,
        'kondisi_awal' => [], 'kondisi_akhir' => [], 'kerusakan_baru' => [],
        'kondisi_unit_terkini' => [], 'estimasi_biaya' => 2000000,
        'denda_keterlambatan' => 0, 'denda_kerusakan' => 0, 'denda_lain' => 0,
        'catatan_denda' => null, 'total_denda' => 0,
        'total_tagihan' => 2000000, 'total_tagihan_teks' => 'Rp 2.000.000',
        // Daftar, bukan angka: resource mengisinya dari diterimaPerJenis().
        'pembayaran_diterima' => [
            ['jenis' => 'dp', 'label' => 'DP', 'nominal' => 1500000, 'berkas' => 1],
        ],
        'pembatalan' => null,
        'tagihan' => [
            'total' => 2000000, 'total_teks' => 'Rp 2.000.000',
            'sudah' => 1500000, 'sudah_teks' => 'Rp 1.500.000',
            'sisa' => 500000, 'sisa_teks' => 'Rp 500.000', 'lunas' => false,
        ],
        'saldo_pemesan' => $saldo,
        'penawaran' => [], 'pembayaran' => [],
        'catatan' => null, 'status' => 'dikonfirmasi', 'status_label' => 'Dikonfirmasi',
        'dibuat_pada' => '2026-12-22T11:30:00+07:00',
    ];
}

function ptwPasang(array $saldo): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.ptw', ptwData($saldo));
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        if ($permintaan->method() === 'POST' && str_contains($permintaan->url(), 'pakai-saldo')) {
            return Http::response(['pesan' => 'Titipan Rp 500.000 dipakai.'], 201);
        }

        return Http::response(['data' => config('uji.ptw')]);
    });
}

/** Titipan yang muat di sisa tagihan. */
function ptwAda(): array
{
    return [
        'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000', 'jumlah' => 2,
        'bisa_dipakai' => 500000, 'bisa_dipakai_teks' => 'Rp 500.000',
    ];
}

test('tombol pakai titipan muncul dengan angka yang BISA dipakai, bukan yang dimiliki', function () {
    /*
     | Angka yang ditawarkan harus yang muat hari ini. Titipan Rp 2 juta pada
     | sewa yang sisanya Rp 500 ribu cuma bisa dipakai Rp 500 ribu — tombol
     | yang menawarkan angka pertama akan ditolak Orcha, dan admin yang
     | ditolak tanpa sebab yang terlihat berhenti memercayai tombolnya.
     */
    ptwPasang(ptwAda());

    $html = Livewire::actingAs(ptwAdmin())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 9])
        ->html();

    expect($html)->toContain('data-action="pakaiTitipan"');
    expect($html)->toContain('Pakai titipan');
    expect($html)->toContain('Rp 500.000');
});

test('tombolnya TIDAK muncul kalau tidak ada yang bisa dipakai', function () {
    // Penyewa punya titipan, tetapi sewanya sudah lunas — bisa_dipakai nol.
    // Tombol yang pasti gagal lebih buruk daripada tombol yang tidak ada.
    ptwPasang([
        'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000', 'jumlah' => 2,
        'bisa_dipakai' => 0, 'bisa_dipakai_teks' => 'Rp 0',
    ]);

    $html = Livewire::actingAs(ptwAdmin())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 9])
        ->html();

    expect($html)->not->toContain('data-action="pakaiTitipan"');
});

test('tombolnya TIDAK muncul kalau penyewanya memang tidak punya titipan', function () {
    ptwPasang([
        'nominal' => 0, 'nominal_teks' => 'Rp 0', 'jumlah' => 0,
        'bisa_dipakai' => 0, 'bisa_dipakai_teks' => 'Rp 0',
    ]);

    $html = Livewire::actingAs(ptwAdmin())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 9])
        ->html();

    expect($html)->not->toContain('data-action="pakaiTitipan"');
});

test('menembak jalur SEWA, bukan jalur pendaftaran', function () {
    /*
     | Yang diperiksa alamatnya. Penjaga yang cuma memeriksa "ada permintaan
     | terkirim" tetap hijau kalau tombolnya menembak /pendaftaran/9/pakai-saldo
     | — yang akan memakai titipan untuk pesanan orang lain yang kebetulan
     | ber-id sama.
     */
    ptwPasang(ptwAda());

    Livewire::actingAs(ptwAdmin())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 9])
        ->call('pakaiTitipan');

    Http::assertSent(fn ($permintaan) => $permintaan->method() === 'POST'
        && str_contains($permintaan->url(), '/penyewaan/9/pakai-saldo'));

    Http::assertNotSent(fn ($permintaan) => str_contains($permintaan->url(), '/pendaftaran/'));
});

test('menolak di layar sebelum menembak Orcha kalau tidak ada yang bisa dipakai', function () {
    /*
     | Pagar di layar ini SUPAYA CEPAT, bukan sebagai pengaman — muatan
     | Livewire bisa dikirim tanpa pernah melewati tombol mana pun, dan
     | Orcha tetap memeriksanya sendiri.
     */
    ptwPasang([
        'nominal' => 0, 'nominal_teks' => 'Rp 0', 'jumlah' => 0,
        'bisa_dipakai' => 0, 'bisa_dipakai_teks' => 'Rp 0',
    ]);

    Livewire::actingAs(ptwAdmin())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 9])
        ->call('pakaiTitipan')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($permintaan) => str_contains($permintaan->url(), 'pakai-saldo'));
});

/**
 * Tangkapan layar untuk diukur.
 *
 * Fikstur yang sama dengan penjaga di atas, SENGAJA — tangkapan yang
 * mengukur fikstur lain mengukur layar lain. Barisnya sudah memuat dua
 * tombol sebelum putaran ini; yang ketiga paling mungkin merusak justru
 * di 390px, tempat ketiganya melebar penuh dan `.sw-kaki-ket` di atasnya
 * harus tetap terbaca.
 */
test('tulis pratinjau baris tombol bayar dengan tombol titipan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    ptwPasang(ptwAda());

    $halaman = $this->actingAs(ptwAdmin())
        ->get('/admin/orcha/penyewaan/9')->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($halaman)->toContain('livewire.js')
        ->toContain('data-action="pakaiTitipan"');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/sewa-titipan.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(file_exists($dir.'/sewa-titipan.html'))->toBeTrue();
})->group('pratinjau');
