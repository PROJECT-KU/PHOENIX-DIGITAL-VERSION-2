<?php

/*
| Layar pembatalan menyebut DASAR kebijakannya, dan menuntut alasan saat
| angkanya dilampaui.
|
| Cacat yang melahirkan berkas ini: tangga potongan di /kebijakan-pengembalian
| dihitung Orcha, ditampilkan di kartu Tindak Lanjut, lalu tidak disebut lagi
| di tempat angkanya benar-benar diketik. Keterangan di bawah isian transfer
| cuma berbunyi "tidak boleh melebihi yang pernah dibayar" — batas yang hampir
| tidak pernah mengikat. Admin mengetik di kartu Pengembalian Dana, dan di
| situlah dasarnya harus terbaca.
|
| Pagarnya sendiri ada di Orcha (ApiPengembalianSesuaiKebijakanTest). Yang
| diuji di sini: layarnya menyebutkan dasarnya sebelum diketik, memunculkan
| medan alasan saat dilampaui, dan tidak mengirim apa pun sebelum alasannya
| ada — supaya penolakan tidak datang sesudah berkas buktinya terunggah.
*/

use App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function pkbAdmin(): User
{
    $role = Role::create(['name' => 'uji-kebijakan-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

/**
 * Pembatalan penuh Rp 2.000.000 yang dibayar Rp 1.500.000, H-10.
 *
 * Tangga open trip 7–14 hari: potongan 50% dari total = Rp 1.000.000, jadi
 * menurut kebijakan yang kembali Rp 500.000 dari Rp 1.500.000 yang mungkin.
 * Angka-angka itu ditulis apa adanya seperti yang dikirim Orcha — layar ini
 * tidak menghitung ulang satu pun, dan ujinya tidak boleh berpura-pura ia
 * menghitungnya.
 */
function pkbData(array $ubah = [], array $perkiraan = []): array
{
    return ['data' => array_merge([
        'id' => 9, 'kode_pendaftaran' => 'OT-2912-KBJ1',
        'jenis' => 'open_trip', 'jenis_label' => 'Open Trip',
        'nama_pemohon' => 'Budi Santoso', 'whatsapp' => '081234567890',
        'email' => null, 'alasan' => 'kondisi_kesehatan', 'alasan_label' => 'Kondisi kesehatan',
        'penjelasan' => 'Sakit.', 'jumlah_dibatalkan' => 2,
        'rekening' => ['bank' => 'BCA', 'nomor' => '1234567890', 'atas_nama' => 'Budi Santoso'],
        'status' => 'disetujui', 'status_label' => 'Disetujui', 'catatan_admin' => null,
        'alasan_di_luar_kebijakan' => null,
        'perkiraan' => array_merge([
            'jenis' => 'open_trip', 'batas' => '7 – 14 hari sebelum keberangkatan',
            'persen' => 50, 'lewat' => false, 'total' => 2000000, 'dibayar' => 1500000,
            'potongan' => 1000000, 'kembali' => 500000,
            'total_teks' => 'Rp 2.000.000', 'dibayar_teks' => 'Rp 1.500.000',
            'potongan_teks' => 'Rp 1.000.000', 'kembali_teks' => 'Rp 500.000',
            'ditetapkan' => false, 'usulan' => 1000000, 'usulan_teks' => 'Rp 1.000.000',
            'peserta' => 2, 'dibatalkan' => 2, 'sebagian' => false,
            'bagian' => 2000000, 'bagian_teks' => 'Rp 2.000.000',
            'sisa_tagihan' => 0, 'sisa_tagihan_teks' => 'Rp 0',
            'dapat_dikembalikan' => 1500000,
            'kembali_kebijakan' => 500000, 'kembali_kebijakan_teks' => 'Rp 500.000',
            'di_luar_kebijakan' => false,
        ], $perkiraan),
        'potongan_ditetapkan' => null,
        'pengembalian' => [
            'nominal' => null, 'nominal_teks' => null, 'pada' => null,
            'bukti' => null, 'dicatat_oleh' => null, 'tercatat' => false,
        ],
        'pesanan' => [
            'jenis' => 'open_trip', 'nama' => 'Budi Santoso', 'whatsapp' => '081234567890',
            'email' => null, 'status' => 'lunas', 'status_label' => 'Lunas',
            'keterangan' => 'Open Trip Bromo', 'mulai' => '2027-01-08T00:00:00+07:00',
            'jumlah_peserta' => 2, 'durasi_label' => null,
        ],
        'pembayaran' => [], 'dibuat_pada' => '2026-12-20T10:00:00+07:00',
    ], $ubah)];
}

function pkbFake(array $data): void
{
    Http::fake([
        '*/rujukan*' => Http::response(['data' => ['status_pembatalan' => [
            'diajukan' => 'Diajukan', 'diproses' => 'Sedang Diproses', 'disetujui' => 'Disetujui',
            'dana_dikirim' => 'Dana Dikirim', 'ditolak' => 'Ditolak',
        ]]]),
        '*jejak-audit*' => Http::response(['data' => []]),
        '*' => Http::response($data),
    ]);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->flush();
});

test('keterangan isian transfer menyebut tangga, persen, dan angka kebijakannya', function () {
    /*
     | Pesan "tidak boleh melebihi yang pernah dibayar" menyebut batas yang
     | hampir tidak pernah mengikat — pada pembatalan ini Rp 1.500.000,
     | tiga kali lipat yang sebenarnya boleh. Admin yang membacanya mengetik
     | angka yang menurutnya sah, lalu ditolak server tanpa pernah tahu
     | tangganya ada.
     */
    pkbFake(pkbData());

    Livewire::actingAs(pkbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 9])
        ->assertSee('Menurut kebijakan')
        ->assertSee('7 – 14 hari sebelum keberangkatan')
        ->assertSee('potongan 50%')
        /*
         | Jarumnya MARKAH, bukan "Rp 500.000" telanjang: angka yang sama
         | muncul juga di kartu Tindak Lanjut di atasnya, jadi jarum
         | telanjang tetap ketemu walau keterangannya berhenti menyebut
         | angkanya sama sekali. Mutasi membuktikannya — versi pertama uji
         | ini LOLOS atas layar yang angkanya sudah dibuang.
         */
        ->assertSee('class="pb-batas-kebijakan">Rp 500.000<', escape: false);
});

test('medan alasan TIDAK digambar selama angkanya masih di dalam kebijakan', function () {
    // Medan yang selalu berdiri di sana akan diisi "sesuai kesepakatan"
    // setiap kali, lalu berhenti berarti pada yang sungguh perlu dibaca.
    pkbFake(pkbData());

    Livewire::actingAs(pkbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 9])
        ->set('nominalKembali', '500.000')
        ->assertDontSee('id="pb-alasan-lebih"', escape: false);
});

test('medan alasan muncul begitu angkanya melampaui kebijakan', function () {
    pkbFake(pkbData());

    Livewire::actingAs(pkbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 9])
        ->set('nominalKembali', '1.500.000')
        ->assertSee('id="pb-alasan-lebih"', escape: false)
        ->assertSee('Kenapa dilebihkan dari kebijakan?');
});

test('menyimpan tanpa alasan DITOLAK di layar, sebelum apa pun terkirim', function () {
    /*
     | Dipagari di layar DAN di Orcha, dan itu bukan pengulangan sia-sia:
     | penolakan yang baru datang sesudah bukti transfernya terunggah
     | membuat admin mengulang seluruh pengisian — termasuk memilih
     | berkasnya lagi dari galeri HP.
     */
    pkbFake(pkbData());

    Livewire::actingAs(pkbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 9])
        ->set('nominalKembali', '1.500.000')
        ->set('tanggalKembali', '2026-12-29')
        ->call('catatPengembalian')
        ->assertHasErrors('alasanLebih');
});

test('alasan sependek "ok" ditolak dengan kalimat yang menyebut panjangnya', function () {
    // Pesan "tidak valid" membuat admin menebak apa yang kurang, lalu
    // menambah satu kata dan mencoba lagi.
    pkbFake(pkbData());

    Livewire::actingAs(pkbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 9])
        ->set('nominalKembali', '1.500.000')
        ->set('tanggalKembali', '2026-12-29')
        ->set('alasanLebih', 'ok')
        ->call('catatPengembalian')
        ->assertHasErrors(['alasanLebih' => 'min']);
});

test('dengan alasan tertulis, alasannya IKUT TERKIRIM ke Orcha', function () {
    /*
     | Yang paling mudah lolos dari uji layar: medannya muncul, galatnya
     | hilang, dan isinya tidak pernah sampai ke mana-mana. Diperiksa dari
     | muatan permintaan yang benar-benar berangkat.
     */
    pkbFake(pkbData());

    Livewire::actingAs(pkbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 9])
        ->set('nominalKembali', '1.500.000')
        ->set('tanggalKembali', '2026-12-29')
        ->set('alasanLebih', 'Tripnya kami batalkan sendiri, cuaca ekstrem di Bromo.')
        ->call('catatPengembalian')
        ->assertHasNoErrors();

    Http::assertSent(function ($permintaan) {
        return str_contains($permintaan->url(), '/pengembalian')
            && str_contains((string) $permintaan->body(), 'cuaca ekstrem');
    });
});

test('alasan TIDAK ikut terkirim saat angkanya di dalam kebijakan', function () {
    /*
     | Alasan yang tertinggal pada angka yang kemudian dibetulkan ke dalam
     | kebijakan terbaca sebagai pengecualian yang tidak pernah ada. Orcha
     | juga membuangnya, dan dua pagar untuk satu hal di sini disengaja:
     | yang ini menahan isian yang tertinggal di layar yang sama.
     */
    pkbFake(pkbData());

    Livewire::actingAs(pkbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 9])
        ->set('nominalKembali', '1.500.000')
        ->set('alasanLebih', 'Tripnya kami batalkan sendiri, cuaca ekstrem.')
        ->set('nominalKembali', '500.000')
        ->set('tanggalKembali', '2026-12-29')
        ->call('catatPengembalian')
        ->assertHasNoErrors();

    /*
     | assertNotSent, BUKAN assertSent dengan syarat yang dibalik.
     | assertSent lulus begitu ADA SATU permintaan yang cocok, dan permintaan
     | /rujukan di awal halaman sudah memenuhi syarat terbaliknya — versi
     | pertama uji ini lolos hampa, dan mutasi yang mengirim alasannya selalu
     | tetap hijau.
     */
    Http::assertNotSent(fn ($permintaan) => str_contains($permintaan->url(), '/pengembalian')
        && str_contains((string) $permintaan->body(), 'cuaca ekstrem'));
});

test('alasan yang SUDAH tersimpan tetap terbaca sesudah halaman dimuat ulang', function () {
    /*
     | Tanpa ini pengecualian yang pernah diputuskan hilang dari layar dan
     | hanya ada di dalam tabel — dan yang membuka pembatalan itu enam bulan
     | kemudian melihat angka yang menyimpang tanpa satu kata pun penjelasnya.
     */
    pkbFake(pkbData([
        'alasan_di_luar_kebijakan' => 'Pembatalan datang dari pihak kami, armada rusak.',
        'pengembalian' => [
            'nominal' => 1500000, 'nominal_teks' => 'Rp 1.500.000', 'pada' => '2026-12-28',
            'bukti' => null, 'dicatat_oleh' => 'Asthana', 'tercatat' => true,
        ],
    ]));

    Livewire::actingAs(pkbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 9])
        ->assertSee('class="pb-kotak is-awas pb-alasan-tersimpan"', escape: false)
        ->assertSee('armada rusak')
        // Dan terisi ulang di medannya, supaya membetulkan tanggal yang salah
        // ketik tidak menuntut alasan dikarang ulang.
        ->assertSet('alasanLebih', 'Pembatalan datang dari pihak kami, armada rusak.');
});

test('menitipkan dana yang melampaui kebijakan juga dituntut alasannya', function () {
    /*
     | Jalur kedua yang mudah terlewat: tombol "Titipkan saja" tidak memakai
     | isian transfer sama sekali — ia memakai hasil hitungan potongan di
     | layar. Tanpa pagarnya sendiri, uang yang melampaui kebijakan berangkat
     | jadi titipan lewat pintu yang tidak pernah menanyakan apa-apa.
     */
    pkbFake(pkbData(['potongan_ditetapkan' => 0], ['ditetapkan' => true, 'potongan' => 0,
        'kembali' => 1500000, 'kembali_teks' => 'Rp 1.500.000', 'di_luar_kebijakan' => true]));

    Livewire::actingAs(pkbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 9])
        ->call('titipkanSaldo')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($permintaan) => str_contains($permintaan->url(), '/pengembalian'));
});

test('Orcha yang belum mengirim angka kebijakan tidak membuat layarnya menuntut apa pun', function () {
    /*
     | lemon dan Orcha dipasang terpisah. Selama jeda di antaranya, layar ini
     | menerima bentuk lama tanpa kunci `kembali_kebijakan`. Menuntut alasan
     | di keadaan itu mengunci seluruh pencatatan pengembalian — dan pagar
     | yang menghalangi pekerjaan sah akan dicari jalan memutarnya.
     */
    $lama = pkbData();
    unset($lama['data']['perkiraan']['kembali_kebijakan'],
        $lama['data']['perkiraan']['kembali_kebijakan_teks'],
        $lama['data']['perkiraan']['di_luar_kebijakan']);

    pkbFake($lama);

    Livewire::actingAs(pkbAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 9])
        ->set('nominalKembali', '1.500.000')
        ->set('tanggalKembali', '2026-12-29')
        ->assertDontSee('id="pb-alasan-lebih"', escape: false)
        ->call('catatPengembalian')
        ->assertHasNoErrors();
});

test('tulis pratinjau kartu pengembalian yang melampaui kebijakan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Potongannya ditetapkan NOL padahal kebijakan menuntut 50%, jadi angka
     | yang terisi saat halaman dibuka sudah melampaui kebijakan dan medan
     | alasannya tergambar tanpa perlu diketik dulu. Tangkapan yang medannya
     | tidak muncul tidak membuktikan apa pun tentang yang baru dipasang.
     */
    pkbFake(pkbData(
        ['potongan_ditetapkan' => 0],
        ['ditetapkan' => true, 'potongan' => 0,
            'kembali' => 1500000, 'kembali_teks' => 'Rp 1.500.000',
            'di_luar_kebijakan' => true],
    ));

    $halaman = test()->actingAs(pkbAdmin())->get('/admin/orcha/pembatalan/9')
        ->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($halaman)->toContain('livewire.js');
    expect($halaman)->toContain('pb-alasan-lebih');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/pembatalan-kebijakan.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(file_exists($dir.'/pembatalan-kebijakan.html'))->toBeTrue();
})->group('pratinjau');
