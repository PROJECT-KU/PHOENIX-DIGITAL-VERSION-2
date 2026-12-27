<?php

/**
 * Kelebihan bayar di layar "Cek Bukti Pembayaran".
 *
 * Cacatnya dibuktikan di sisi Orcha lebih dulu, dengan transaksi yang
 * dibatalkan: transfer Rp 1.000.000 untuk sisa Rp 675.000 diterima begitu
 * saja, sisa dilaporkan Rp 0, pesanan LUNAS, baris titipan bertambah NOL.
 * Rp 325.000 milik pelanggan tidak tercatat di mana pun.
 *
 * Yang dijaga DI SINI bukan aritmetikanya — itu milik Orcha dan sudah dijaga
 * KelebihanBayarDiterimaTest — melainkan bahwa layarnya MEMBEDAKAN "perlu
 * diputuskan" dari "galat". Keduanya datang sebagai 422 dari Orcha, dan
 * pembungkus bersama kirimPerubahan() menerjemahkan setiap 422 jadi toast
 * merah yang hilang sendiri. Admin yang cuma melihat toast akan menekan
 * Simpan lagi, mendapat pesan yang sama, lalu menyimpulkan Orcha rusak —
 * sementara uang pelanggan tetap tidak tercatat.
 */

use App\Livewire\Pages\Admin\Orcha\Pembayaran\OrchaPembayaranCek;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function klbAdmin(): User
{
    $peran = Role::create(['name' => 'uji-klb-'.uniqid(), 'description' => 'Peran uji kelebihan']);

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

/** Satu baris bukti, secukupnya untuk layarnya berdiri. */
function klbBaris(): array
{
    return [
        'id' => 7, 'kode' => 'OT-0309-K7QMXV', 'jenis' => 'pelunasan',
        'jenis_label' => 'Pelunasan', 'nominal' => 1000000,
        'nominal_formatted' => 'Rp 1.000.000', 'tanggal_transfer' => '2026-12-22',
        'bank_pengirim' => 'BCA', 'atas_nama_pengirim' => 'Bu Sri',
        'bukti' => null, 'bukti_riwayat' => [], 'catatan' => null,
        'status' => 'menunggu', 'status_label' => 'Menunggu Dicek', 'catatan_admin' => null,
        'kanal' => 'transfer', 'kanal_label' => 'Transfer bank',
        'pesanan' => ['kode' => 'OT-0309-K7QMXV', 'nama' => 'Bu Sri',
            'whatsapp' => '081234567890', 'tagihan' => []],
        'dibuat_pada' => '2026-12-22T11:30:00+07:00',
    ];
}

/**
 * Jawaban Orcha disetel lewat config, BUKAN lewat Http::fake() kedua.
 *
 * Http::fake() yang dipanggil dua kali MENAMBAH pola dan '*' yang duluan
 * menang — penjaganya lalu memeriksa jawaban yang sama persis dengan yang
 * pertama dan lolos tanpa membuktikan apa pun. Sudah terjadi di repo ini.
 */
function klbPasang(?array $balasanPatch = null): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.klb_patch', $balasanPatch);
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => ['status_pembayaran' => [
                'menunggu' => 'Menunggu Dicek', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak',
            ]]]);
        }

        if ($permintaan->method() === 'PATCH' && str_contains($permintaan->url(), '/status')) {
            $atur = config('uji.klb_patch');

            return $atur
                ? Http::response($atur['isi'], $atur['kode'])
                : Http::response(['pesan' => 'Status pembayaran diperbarui.']);
        }

        return Http::response(['data' => klbBaris()]);
    });
}

/** Balasan Orcha saat kelebihannya belum diputuskan. */
function klbPerluKeputusan(int $lebih = 325000): array
{
    return ['kode' => 422, 'isi' => [
        'pesan' => 'Transfer ini Rp 1.000.000, sedangkan sisa tagihannya cuma Rp 675.000. '
            .'Kelebihan Rp 325.000 mau dikembalikan atau disimpan sebagai titipan untuk pesanan berikutnya?',
        'butuh_keputusan_kelebihan' => true,
        'kelebihan' => $lebih,
    ]];
}

test('balasan "perlu diputuskan" membuka blok keputusan, bukan toast merah', function () {
    klbPasang(klbPerluKeputusan());

    $layar = Livewire::actingAs(klbAdmin())
        ->test(OrchaPembayaranCek::class, ['pembayaran' => 7])
        ->set('statusBaru', 'diterima')
        ->call('simpan');

    // Angkanya dipegang komponen — itu yang membuat bloknya tergambar.
    $layar->assertSet('kelebihanBayar', 325000);
    expect($layar->get('peringatanKelebihan'))->toContain('Rp 325.000');

    // Dan BUKAN toast merah. Inilah inti cacatnya: pembungkus bersama
    // menerjemahkan setiap 422 jadi toast, dan toast yang hilang sendiri
    // membuat permintaan memilih terbaca sebagai kerusakan.
    $layar->assertNotDispatched('toast-error');

    // Angkanya benar-benar sampai ke layar, bukan cuma ke propertinya.
    expect($layar->html())->toContain('Rp 325.000');
});

test('pilihan admin ikut terkirim ke Orcha, bukan hanya tersimpan di layar', function () {
    klbPasang(klbPerluKeputusan());

    $layar = Livewire::actingAs(klbAdmin())
        ->test(OrchaPembayaranCek::class, ['pembayaran' => 7])
        ->set('statusBaru', 'diterima')
        ->call('simpan')
        ->set('perlakuanKelebihan', 'saldo');

    // Kali kedua Orcha menerimanya.
    klbPasang(null);
    $layar->call('simpan');

    /*
     | Yang diperiksa MUATANNYA. Penjaga yang cuma memeriksa "bloknya tertutup"
     | tetap hijau walau pilihannya tidak pernah ikut terkirim — dan di situ
     | admin melihat "tersimpan" sementara titipannya tidak pernah dibuat.
     */
    Http::assertSent(function ($permintaan) {
        return $permintaan->method() === 'PATCH'
            && str_contains($permintaan->url(), '/status')
            && ($permintaan->data()['kelebihan'] ?? null) === 'saldo';
    });

    $layar->assertSet('kelebihanBayar', 0);
    $layar->assertSet('perlakuanKelebihan', '');
});

test('kosakatanya "refund", sama dengan pindah paket — bukan kata sendiri', function () {
    /*
     | Lahir dari kesalahan saya sendiri di putaran ini: pintu barunya sempat
     | memakai 'kembalikan' sementara pintu lama mengirim 'refund'. Keduanya
     | hijau sendiri-sendiri; yang patah cuma layar yang memakai pintu lain.
     */
    $blade = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pembayaran/cek.blade.php'
    ));

    expect($blade)->toContain("\$set('perlakuanKelebihan', 'refund')");
    expect($blade)->not->toContain("\$set('perlakuanKelebihan', 'kembalikan')");
});

test('galat biasa tetap jadi toast dan TIDAK membuka blok keputusan', function () {
    // Tanpa penandanya, 422 adalah penolakan biasa. Blok keputusan yang
    // terbuka untuk galat sungguhan menyuruh admin memilih nasib uang yang
    // tidak ada.
    klbPasang(['kode' => 422, 'isi' => ['pesan' => 'Nominalnya tidak sah.']]);

    $layar = Livewire::actingAs(klbAdmin())
        ->test(OrchaPembayaranCek::class, ['pembayaran' => 7])
        ->set('statusBaru', 'diterima')
        ->call('simpan');

    $layar->assertSet('kelebihanBayar', 0);
    $layar->assertDispatched('toast-error');
});

test('batal menutup bloknya tanpa memutuskan apa pun', function () {
    klbPasang(klbPerluKeputusan());

    $layar = Livewire::actingAs(klbAdmin())
        ->test(OrchaPembayaranCek::class, ['pembayaran' => 7])
        ->set('statusBaru', 'diterima')
        ->call('simpan')
        ->set('perlakuanKelebihan', 'saldo')
        ->call('batalkanKeputusanKelebihan');

    // Pilihannya ikut dilepas. Pilihan yang tertinggal akan ikut terkirim pada
    // penyimpanan BERIKUTNYA, yang nominalnya sudah dibetulkan — titipan lahir
    // dari keputusan yang sudah dibatalkan admin.
    $layar->assertSet('kelebihanBayar', 0);
    $layar->assertSet('perlakuanKelebihan', '');
    $layar->assertSet('peringatanKelebihan', '');
});

test('angka kelebihannya tidak boleh pecah dua baris', function () {
    /*
     | Aturan repo untuk angka uang, dan di sini taruhannya paling tinggi:
     | angka inilah yang dibaca admin sebelum memutuskan. "Rp 1.325.000" yang
     | patah jadi "Rp 1.325." + "000" terbaca sebagai seribu tiga ratus.
     */
    $blade = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pembayaran/cek.blade.php'
    ));

    preg_match('/\.ck-lebih-nil \{([^}]*)\}/', $blade, $cocok);

    expect($cocok[1] ?? '')->not->toBeEmpty('aturan .ck-lebih-nil tidak ditemukan')
        ->toContain('white-space: nowrap');
});

test('pilihan yang sudah ditekan benar-benar terlihat terpilih', function () {
    /*
     | Cacat nyata, dan ia lolos dari enam penjaga perilaku di atas maupun dari
     | tujuh angka: tombolnya ada, seragam, tidak tertimpa — yang salah cuma
     | warnanya. Sebabnya dua atribut `class` pada satu tag, karena @class()
     | mengeluarkan atribut class utuh di samping class="..." yang sudah ada.
     | Peramban memakai yang pertama dan membuang yang kedua tanpa bersuara.
     |
     | Diperiksa pada MARKAH YANG DIRENDER, bukan pada sumber Blade-nya:
     | sumbernya terbaca benar pada kedua bentuk, dan justru itu yang membuat
     | cacatnya bertahan.
     */
    klbPasang(klbPerluKeputusan());

    $html = Livewire::actingAs(klbAdmin())
        ->test(OrchaPembayaranCek::class, ['pembayaran' => 7])
        ->set('kelebihanBayar', 325000)
        ->set('perlakuanKelebihan', 'saldo')
        ->html();

    // Potongan tombol "Simpan jadi titipan", dari <button sampai labelnya.
    /*
     | Dipotong sampai UJUNG TAG-nya, bukan sekian ratus karakter.
     |
     | Jendela berukuran tetap ikut menelan tombol berikutnya, dan penjaganya
     | lalu menghitung dua atribut class dari dua tombol yang berbeda — merah
     | yang menuduh cacat yang tidak ada. Terjadi saat penjaga ini ditulis.
     */
    $tombol = function (string $label) use ($html): string {
        $akhir = strpos($html, $label);
        expect($akhir)->not->toBeFalse("tombol \"{$label}\" tidak ada di markah");

        $mulai = strrpos(substr($html, 0, $akhir), '<button');
        $tutup = strpos($html, '>', $mulai);

        return substr($html, $mulai, $tutup - $mulai + 1);
    };

    $tombolA = $tombol('Simpan jadi titipan');

    expect(substr_count($tombolA, 'class="'))->toBe(
        1,
        'tombolnya memasang atribut class lebih dari sekali — peramban membuang yang kedua'
    );
    expect($tombolA)->toContain('is-pilih');

    // Dan yang TIDAK dipilih jangan ikut menyala, kalau tidak keduanya
    // terbaca aktif dan pilihannya kembali tidak bisa dibedakan.
    expect($tombol('Kembalikan ke pelanggan'))->not->toContain('is-pilih');
});
