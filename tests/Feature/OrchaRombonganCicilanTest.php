<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Rencana cicilan di layar Daftarkan Rombongan.
 *
 * Permintaan pemilik proyek 23 Des 2026: "sekarang buatkan cicilan, buatkan
 * aturan nya seperti sewa kendaraan". Sebelum ini jalur bayarnya cuma dua —
 * transfer dan DOKU — dan pertanyaan "bisa dicicil tidak" hanya bisa dijawab
 * dengan meninggalkan layar ini.
 *
 * YANG DIJAGA BERKAS INI, dan tiap butirnya menyentuh uang:
 *
 *  1. Satu pun AMBANGNYA tidak dihitung lemon. Boleh atau tidak, berapa
 *     kali, dan berapa nominal tiap terminnya semuanya dari
 *     GET /pendaftaran/{id}/angsuran. Ambang yang disalin ke lemon akan
 *     ketinggalan diubah, dan yang membacanya menjanjikan cicilan untuk
 *     rombongan yang ditolak servernya sendiri semenit kemudian.
 *
 *  2. GAGAL BERTANYA bukan "tidak boleh". Keduanya menghilangkan pilihan
 *     "Cicilan", tetapi yang satu berarti "muat ulang saja" dan yang satu
 *     berarti "memang tidak bisa". Sudah pernah dilaporkan di layar sewa
 *     ("ketika memilih transfer termin nya juga tidak muncul") pada pesanan
 *     yang ternyata boleh diangsur.
 *
 *  3. 'cicilan' di layar, 'angsuran' di Orcha — dan tanpa rencana, tidak ada
 *     termin yang bisa ditagih. Tanpa penjagaan ini admin menekan "buatkan
 *     tagihan" dan menerima kalimat Orcha yang tidak menyebut langkahnya.
 *
 *  4. Keadaan cicilan rombongan SEBELUMNYA tidak boleh bocor ke rombongan
 *     berikutnya. Panel "boleh dicicil 3×" yang tertinggal akan terbit di
 *     rombongan yang totalnya mungkin di bawah ambang sama sekali.
 */
function adminCicilan(): User
{
    $role = Role::create(['name' => 'uji-cicilan-'.uniqid(), 'description' => 'Peran uji cicilan']);

    $role->permissions()->attach(Permission::firstOrCreate(
        ['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']
    )->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

/**
 * Jawaban /angsuran yang dipakai berkas ini. Angkanya berjumlah PAS dengan
 * totalnya — jadwal uji yang tidak pernah berjumlah total adalah jadwal yang
 * tidak bisa membuktikan apa pun tentang nominal yang ditagih.
 */
function jawabanCicilan(bool $boleh = true, bool $adaRencana = false): array
{
    $termin = [
        ['urutan' => 1, 'label' => 'Uang muka 25%', 'nominal' => 7_875_000,
            'nominal_teks' => 'Rp 7.875.000', 'jatuh_tempo' => '2026-12-24'],
        ['urutan' => 2, 'label' => 'Angsuran ke-1', 'nominal' => 11_812_000,
            'nominal_teks' => 'Rp 11.812.000', 'jatuh_tempo' => '2027-02-19'],
        ['urutan' => 3, 'label' => 'Angsuran ke-2', 'nominal' => 11_813_000,
            'nominal_teks' => 'Rp 11.813.000', 'jatuh_tempo' => '2027-04-17'],
    ];

    return [
        'maks_termin' => $boleh ? 3 : 1,
        'min_termin' => 2,
        'maks_cicilan' => $boleh ? 2 : 0,
        'min_cicilan' => 1,
        'boleh_diangsur' => $boleh,
        'lunas' => false,
        'total' => 31_500_000,
        'total_teks' => 'Rp 31.500.000',
        'alasan' => $boleh ? null : 'totalnya di bawah Rp 1.000.000.',
        'pilihan' => $boleh ? [['jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'termin' => $termin]] : [],
        'rencana' => $adaRencana
            ? ['jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'total' => 31_500_000, 'termin' => $termin]
            : null,
    ];
}

/**
 * Tiruannya BERDIRI SENDIRI di berkas ini — beforeEach Pest terikat pada
 * berkas yang memanggilnya, dan require_once membawa fungsi biasa tetapi
 * tidak membawa beforeEach. Sudah pernah membuat satu berkas uji di repo ini
 * lulus tanpa satu pun tiruan terpasang.
 */
beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.angsuran', jawabanCicilan());
    config()->set('uji.angsuran_gagal', false);
    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.siap-pendaftaran');

    Http::fake(function ($permintaan) {
        // Cabang /angsuran DI ATAS cabang /pendaftaran mana pun: alamatnya
        // memuat "/pendaftaran/12/angsuran" juga, dan Http::fake memulangkan
        // yang cocok lebih dulu.
        if (str_contains($permintaan->url(), '/angsuran')) {
            if (config('uji.angsuran_gagal')) {
                return Http::response(['pesan' => 'Orcha mati'], 500);
            }

            if ($permintaan->method() === 'POST') {
                return Http::response(['pesan' => 'Rencana cicilan dibuat.', 'data' => []]);
            }

            return Http::response(['data' => config('uji.angsuran')]);
        }

        if (str_contains($permintaan->url(), '/rab/siap-pendaftaran')) {
            return Http::response(['data' => []]);
        }

        if (str_contains($permintaan->url(), '/pelanggan')) {
            return Http::response(['data' => [], 'meta' => []]);
        }

        if (str_contains($permintaan->url(), '/bayar-doku')) {
            return Http::response(['data' => ['url' => 'https://sandbox.doku.com/x', 'nominal_teks' => 'Rp 7.875.000']]);
        }

        if (preg_match('#/pendaftaran/\d+$#', $permintaan->url()) && $permintaan->method() === 'GET') {
            return Http::response(['data' => ['tagihan' => [
                'total' => 31_500_000, 'total_teks' => 'Rp 31.500.000',
                'sudah' => 0, 'sisa' => 31_500_000, 'sisa_teks' => 'Rp 31.500.000',
                'dp' => 7_875_000, 'dp_teks' => 'Rp 7.875.000', 'dp_persen' => 25,
                'lunas' => false, 'jenis_disarankan' => 'dp',
            ]]]);
        }

        if (str_contains($permintaan->url(), '/pendaftaran') && $permintaan->method() === 'POST') {
            return Http::response(['data' => [
                'id' => 12, 'kode' => 'OT-2312-WRZXE8', 'nama' => 'Panitia SMA 3',
                'whatsapp' => '081234567890', 'jumlah_peserta' => 42,
                'paket' => ['id' => 5, 'nama' => 'Study Tour SMA 3 — Bali 4H3M', 'titik_jemput' => []],
                'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-2312-WRZXE8',
            ]], 201);
        }

        return Http::response(['data' => [
            'pembayaran' => ['rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1400012345678', 'atas_nama' => null]],
            'doku' => ['aktif' => true, 'metode' => [['kode' => 'QRIS', 'label' => 'QRIS']]],
            'paket_wisata' => [[
                'id' => 5, 'nama' => 'Study Tour SMA 3 — Bali 4H3M', 'kategori' => 'study_tour',
                'tanggal_berangkat' => now()->addDays(120)->toDateString(), 'keberangkatan' => [],
                'titik_jemput' => [], 'rab' => null,
            ]],
        ]]);
    });
});

/** Rombongan tercatat, siap diperiksa panel bayarnya. */
function rombonganTercatat(): \Livewire\Features\SupportTesting\Testable
{
    return Livewire::actingAs(adminCicilan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Panitia SMA 3')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 1)
        ->set('peserta', [['nama' => 'Budi', 'titik_jemput' => 'Sekolah']])
        ->call('simpan');
}

test('panel cicilan terbit sendiri begitu Orcha mengizinkan, tanpa "Cicilan" dipilih dulu', function () {
    /*
     | Sebabnya ada di telepon yang masih tersambung saat lembar serah
     | muncul: pemesan yang baru mendengar totalnya langsung bertanya "bisa
     | dicicil tidak", dan admin yang harus membuka kotak pilih dulu untuk
     | tahu jawabannya menjawab "sebentar ya" pada pertanyaan yang layarnya
     | sudah tahu. Aturan yang sama sudah berlaku di Catat Sewa.
     */
    $uji = rombonganTercatat();

    // Jenis yang ditagih masih bawaannya — panelnya terbit tanpa disentuh.
    expect($uji->get('bantuJenis'))->toBe('dp');

    $uji->assertSee('class="sw-cicilan"', escape: false)
        ->assertSee('Boleh dicicil sampai 2×.')
        // Jadwalnya diperlihatkan SEBELUM disepakati — "boleh 2×" tanpa
        // nominalnya adalah janji yang tidak bisa dinilai pemesan.
        ->assertSee('Rp 11.812.000')
        ->assertSee('Buat rencananya');
});

test('"Cicilan" ikut jadi pilihan yang ditagih, dan nominalnya termin pertama rencana', function () {
    config()->set('uji.angsuran', jawabanCicilan(adaRencana: true));

    $uji = rombonganTercatat();

    $jenis = collect($uji->instance()->pilihanJenis())->pluck('nilai')->all();
    expect($jenis)->toBe(['dp', 'pelunasan', 'cicilan', 'sebagian']);

    // Uang muka, BUKAN dibagi rata: termin pertama rencana memang uang
    // mukanya, dan angka inilah yang dibacakan admin lewat telepon.
    $uji->set('bantuJenis', 'cicilan');
    expect($uji->instance()->nominalDitagih())->toBe(7_875_000);
    expect($uji->instance()->nominalDitagihTeks())->toBe('Rp 7.875.000');
});

test('memilih jumlah termin sekaligus memindahkan yang ditagih ke cicilan', function () {
    /*
     | Tanpa pemindahan ini layarnya menawarkan jadwal 3 termin sambil tetap
     | menulis "Nominalnya: uang muka" — dua jawaban berbeda untuk satu
     | pertanyaan, di layar yang sama.
     */
    $uji = rombonganTercatat();

    expect($uji->get('bantuJenis'))->toBe('dp');

    $uji->call('pilihTermin', 3);

    expect($uji->get('cicilanTermin'))->toBe(3);
    expect($uji->get('bantuJenis'))->toBe('cicilan');
});

test('rencananya diterbitkan lewat endpoint pendaftaran, dan jumlah termin ikut dikirim', function () {
    $uji = rombonganTercatat()->call('pilihTermin', 3)->call('buatRencanaCicilan');

    $uji->assertDispatched('order-updated');

    Http::assertSent(fn ($p) => str_contains($p->url(), '/pendaftaran/12/angsuran')
        && $p->method() === 'POST'
        && $p['jumlah_termin'] === 3);
});

test('tanpa memilih jumlahnya, rencana TIDAK diterbitkan', function () {
    /*
     | Dijaga di lemon juga, walau Orcha menolaknya sendiri: penolakan yang
     | datang sesudah satu perjalanan jaringan terbaca admin sebagai
     | "sistemnya bermasalah", bukan sebagai langkah yang terlewat.
     */
    $uji = rombonganTercatat()->call('buatRencanaCicilan');

    $uji->assertDispatched('toast-error');

    Http::assertNotSent(fn ($p) => str_contains($p->url(), '/angsuran') && $p->method() === 'POST');
});

test('"cicilan" di layar dikirim ke Orcha sebagai "angsuran"', function () {
    config()->set('uji.angsuran', jawabanCicilan(adaRencana: true));

    rombonganTercatat()->set('bantuJenis', 'cicilan')->call('buatkanTagihan');

    Http::assertSent(fn ($p) => str_contains($p->url(), '/bayar-doku')
        && $p->method() === 'POST'
        && $p['jenis'] === 'angsuran');
});

test('tagihan cicilan DITOLAK selama rencananya belum dibuat', function () {
    /*
     | Tanpa rencana tidak ada termin yang bisa ditagih. Orcha menjawab
     | "Tidak ada tagihan yang bisa dibayar untuk pilihan itu" — kalimat yang
     | benar tetapi tidak memberi tahu admin apa yang harus ia lakukan.
     */
    $uji = rombonganTercatat()->set('bantuJenis', 'cicilan')->call('buatkanTagihan');

    $uji->assertDispatched('toast-error');

    Http::assertNotSent(fn ($p) => str_contains($p->url(), '/bayar-doku'));
});

test('GAGAL BERTANYA tidak dibaca sebagai "tidak boleh dicicil"', function () {
    config()->set('uji.angsuran_gagal', true);

    $uji = rombonganTercatat();

    expect($uji->instance()->bolehDicicil())->toBeFalse();

    // Kalimatnya menyebut sebabnya DAN langkahnya, dan tidak menuduh
    // rombongan ini tidak memenuhi syarat.
    $uji->assertSee('Orcha tidak')
        ->assertSee('Muat ulang halamannya')
        ->assertDontSee('Belum bisa dicicil —');
});

test('alasan penolakan Orcha disebut apa adanya, bukan "tidak memenuhi syarat"', function () {
    config()->set('uji.angsuran', jawabanCicilan(boleh: false));

    $uji = rombonganTercatat();

    $jenis = collect($uji->instance()->pilihanJenis())->pluck('nilai')->all();
    expect($jenis)->not->toContain('cicilan');

    $uji->assertSee('Belum bisa dicicil — totalnya di bawah Rp 1.000.000.');
});

test('keadaan cicilan rombongan sebelumnya tidak bocor ke rombongan berikutnya', function () {
    /*
     | Hari ini ia hijau tanpa kode khusus apa pun: $cicilanTersimpan privat,
     | jadi Livewire tidak membawanya antar permintaan. Itu KETAHUAN lewat uji
     | mutasi — baris pengosong yang sempat ditulis di lagi() dicabut dan tidak
     | satu pun uji memerah, jadi barisnya memang kode mati dan ikut dibuang.
     |
     | Ujinya TETAP, dan bukan basa-basi: ia mendaftarkan rombongan KEDUA dan
     | menuntut jawabannya ditanyakan ulang ke Orcha. Begitu properti itu
     | dijadikan publik — hal yang wajar dilakukan orang yang ingin panelnya
     | bertahan antar permintaan — panel "boleh dicicil 2×" rombongan
     | sebelumnya akan terbit untuk rombongan yang Orcha sendiri menolaknya,
     | dan uji ini yang menangkapnya.
     */
    $uji = rombonganTercatat()->call('pilihTermin', 3);

    expect($uji->get('cicilanTermin'))->toBe(3);

    $uji->call('lagi');

    expect($uji->get('cicilanTermin'))->toBe(0);
    expect($uji->get('bantuJenis'))->toBe('dp');

    // Panelnya ikut hilang: tanpa $hasil tidak ada pesanan yang bisa dicicil.
    $uji->assertDontSee('class="sw-cicilan"', escape: false);

    /*
     | Dan yang menentukan: rombongan BERIKUTNYA bertanya ulang.
     |
     | Pemeriksaan di atas saja tidak cukup — sesudah lagi() panelnya memang
     | hilang karena $hasil kosong, jadi jawaban basi yang masih tersimpan
     | tidak terlihat di situ. Ia baru terlihat pada rombongan berikutnya,
     | dan di situlah ruginya: panel "boleh dicicil 2×" terbit untuk
     | rombongan yang Orcha sendiri menolaknya.
     */
    config()->set('uji.angsuran', jawabanCicilan(boleh: false));

    $uji->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Panitia SMA 4')
        ->set('whatsapp', '081234567891')
        ->set('jumlahPeserta', 1)
        ->set('peserta', [['nama' => 'Sari', 'titik_jemput' => 'Sekolah']])
        ->call('simpan');

    expect($uji->instance()->bolehDicicil())->toBeFalse();
    $uji->assertSee('Belum bisa dicicil — totalnya di bawah Rp 1.000.000.');
});

test('lemon tidak menyalin satu pun ambang cicilan milik Orcha', function () {
    /*
     | Ambang sejuta hidup di orcha.pembayaran.angsuran.tangga, jarak termin
     | di jarak_hari, tenggat di pelunasan_hari_sebelum. Ambang kedua yang
     | disalin ke lemon akan ketinggalan diubah — dan yang membacanya
     | menjanjikan cicilan untuk rombongan yang ditolak servernya sendiri.
     |
     | Yang diperiksa SUMBERNYA, bukan perilakunya: perilaku yang benar hari
     | ini tetap benar sesudah seseorang menuliskan angkanya, sampai
     | angkanya berubah di Orcha.
     */
    $komponen = (new ReflectionClass(OrchaDaftarkanRombongan::class))->getFileName();
    $isi = file_get_contents($komponen);

    expect($isi)->not->toMatch('/1_000_000|1000000/')
        ->not->toMatch('/\bjarak_hari\b/')
        ->not->toMatch('/pelunasan_hari_sebelum/');

    // Dan memang membacanya dari Orcha.
    expect($isi)->toContain('/angsuran');
});
