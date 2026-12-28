<?php

/**
 * Layar Titipan Saldo: membetulkan catatan titipan.
 *
 * Yang paling sering salah dan paling mahal NOMOR WHATSAPP-nya. Nomor itu
 * kunci pemiliknya — satu digit meleset berarti titipannya menempel pada
 * orang yang tidak pernah menitipkan apa-apa, dan pemilik yang benar
 * dianggap tidak punya titipan selamanya, karena pencariannya juga lewat
 * nomor.
 *
 * Yang dijaga: nominalnya TIDAK ada di borang (dan layarnya mengatakan itu),
 * borangnya terisi nilai yang sekarang, pagarnya sama dengan jalur catat,
 * dan baris yang sudah berakhir tidak menawarkan tombolnya.
 */

use App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function outAdmin(): User
{
    $peran = Role::create(['name' => 'uji-out-'.uniqid(), 'description' => 'Peran uji ubah titipan']);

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

function outBaris(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'whatsapp' => '081234567899', 'nama' => 'Bu Eva',
        'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000',
        'asal_kode' => 'OT-2412-ABCDEF', 'alasan' => 'Rombongan berkurang 2 orang',
        'terpakai' => false, 'terpakai_kode' => null, 'terpakai_pada' => null,
        'dikembalikan' => false, 'dikembalikan_pada' => null,
        'dikembalikan_nominal' => null, 'dikembalikan_nominal_teks' => null,
        'dikembalikan_cara' => null, 'dikembalikan_ke' => null, 'dikembalikan_oleh' => null,
        'keadaan' => 'tersedia', 'umur_hari' => 12, 'mengendap' => false,
        'dicatat_oleh' => 'admin uji', 'dibuat_pada' => '2026-12-16T09:00:00+07:00',
    ], $ubah);
}

function outPasang(array $daftar): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) use ($daftar) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        if (in_array($permintaan->method(), ['PATCH', 'PUT'], true)) {
            return Http::response(['pesan' => 'Titipan dibetulkan.']);
        }

        return Http::response([
            'data' => $daftar,
            'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => count($daftar),
                'halaman_terakhir' => 1, 'ringkasan' => [
                    'tersedia_nominal' => 2000000, 'tersedia_teks' => 'Rp 2.000.000',
                    'tersedia_jumlah' => 1, 'orang' => 1,
                    'mengendap_jumlah' => 0, 'mengendap_nominal' => 0,
                    'mengendap_teks' => 'Rp 0', 'mengendap_hari' => 90,
                ]],
        ]);
    });
}

test('baris yang masih bisa dipakai menawarkan tombol betulkan', function () {
    outPasang([outBaris()]);

    $html = Livewire::actingAs(outAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->toContain('wire:click="bukaUbah(7)"');
});

test('baris yang sudah berakhir TIDAK menawarkan tombol betulkan', function () {
    // Mengubah pemilik titipan yang uangnya sudah berpindah berarti menulis
    // ulang riwayat — pembayaran di pesanan itu jadi mengacu ke orang lain.
    outPasang([
        outBaris(['id' => 7, 'terpakai' => true, 'keadaan' => 'terpakai',
            'terpakai_kode' => 'OT-2512-ZZZZZZ', 'umur_hari' => null]),
        outBaris(['id' => 8, 'dikembalikan' => true, 'keadaan' => 'dikembalikan',
            'dikembalikan_nominal_teks' => 'Rp 2.000.000',
            'dikembalikan_ke' => 'BCA 123 a.n. Eva', 'umur_hari' => null]),
    ]);

    $html = Livewire::actingAs(outAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->not->toContain('wire:click="bukaUbah(7)"')
        ->not->toContain('wire:click="bukaUbah(8)"');
});

test('borangnya terisi nilai yang SEKARANG, bukan kosong', function () {
    /*
     | Yang dibetulkan biasanya satu medan. Borang kosong memaksa admin
     | mengetik ulang tiga medan lain yang sudah benar — tiga peluang salah
     | ketik baru, pada layar yang justru dibuat untuk memperbaiki salah
     | ketik.
     */
    outPasang([outBaris()]);

    Livewire::actingAs(outAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaUbah', 7)
        ->assertSet('ubah.whatsapp', '081234567899')
        ->assertSet('ubah.nama', 'Bu Eva')
        ->assertSet('ubah.asal_kode', 'OT-2412-ABCDEF')
        ->assertSet('ubah.alasan', 'Rombongan berkurang 2 orang');
});

test('nilai yang disiapkan itu benar-benar TERBIT di kolomnya', function () {
    /*
     | Penjaga terpisah, dan ia lahir dari cacat nyata hari ini: Livewire
     | TIDAK membubuhkan atribut `value` sendiri di render pertama, jadi
     | propertinya benar sementara kolomnya terbit KOSONG — bentuk cacat
     | yang lolos dari assertSet() dan cuma kelihatan di PNG-nya.
     */
    outPasang([outBaris()]);

    $html = Livewire::actingAs(outAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaUbah', 7)
        ->html();

    $kolom = fn (string $id) => substr($html, strpos($html, 'id="'.$id.'"'),
        strpos($html, '>', strpos($html, 'id="'.$id.'"')) - strpos($html, 'id="'.$id.'"'));

    expect($kolom('sl-ub-wa'))->toContain('value="081234567899"');
    expect($kolom('sl-ub-asal'))->toContain('value="OT-2412-ABCDEF"');
});

test('NOMINALNYA tidak ada di borang, dan layarnya mengatakan itu', function () {
    /*
     | Dua-duanya dituntut. Kolom yang hilang tanpa penjelasan membuat admin
     | mencarinya, menyimpulkan borangnya belum jadi, lalu memakai hapus
     | untuk pekerjaan yang bukan pekerjaannya.
     */
    outPasang([outBaris()]);

    $html = Livewire::actingAs(outAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaUbah', 7)
        ->html();

    expect($html)->not->toContain('wire:model="ubah.nominal"')
        ->toContain('Nominalnya tidak bisa diubah');
});

test('menembak PATCH ke barisnya, dan TIDAK mengirim nominal', function () {
    /*
     | Nominal yang ikut terkirim akan diterima server kalau suatu saat
     | validatornya dilonggarkan — penjaga ini menutup pintu itu dari sisi
     | layar juga, bukan cuma dari sisi Orcha.
     */
    outPasang([outBaris()]);

    Livewire::actingAs(outAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaUbah', 7)
        ->set('ubah.whatsapp', '081234567890')
        ->call('simpanUbah')
        ->assertSet('ubahId', null);

    Http::assertSent(fn ($p) => in_array($p->method(), ['PATCH', 'PUT'], true)
        && str_contains($p->url(), '/saldo/7')
        && $p['whatsapp'] === '081234567890'
        && ! array_key_exists('nominal', $p->data()));
});

test('nomor kosong ditolak di layar, tidak sampai ke Orcha', function () {
    // Pagar yang sama dengan jalur catat. Jalur ubah yang lebih longgar
    // adalah pintu belakang ke keadaan yang jalur depannya tolak.
    outPasang([outBaris()]);

    Livewire::actingAs(outAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaUbah', 7)
        ->set('ubah.whatsapp', '')
        ->set('ubah.asal_kode', '')
        ->call('simpanUbah')
        ->assertHasErrors(['ubah.whatsapp', 'ubah.asal_kode']);

    Http::assertNotSent(fn ($p) => in_array($p->method(), ['PATCH', 'PUT'], true));
});

/** Memotong satu `<div>` berimbang mulai dari penandanya. */
function outPotongDiv(string $html, string $penanda): string
{
    $mulai = strpos($html, $penanda);
    expect($mulai)->not->toBeFalse("penanda {$penanda} tidak ditemukan");

    $i = $mulai;
    $dalam = 0;
    $panjang = strlen($html);

    while ($i < $panjang) {
        if (substr($html, $i, 4) === '<div') {
            $dalam++;
            $i += 4;

            continue;
        }

        if (substr($html, $i, 6) === '</div>') {
            $dalam--;
            $i += 6;

            if ($dalam === 0) {
                return substr($html, $mulai, $i - $mulai);
            }

            continue;
        }

        $i++;
    }

    throw new RuntimeException("penutup div untuk {$penanda} tidak ketemu");
}

test('tulis pratinjau jendela betulkan catatan + kolom aksi bertiga tombol', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    outPasang([
        outBaris(),
        outBaris(['id' => 8, 'nama' => 'Pak Hari', 'whatsapp' => '081298765432',
            'nominal' => 750000, 'nominal_teks' => 'Rp 750.000']),
        outBaris(['id' => 9, 'nama' => 'Bu Sri', 'whatsapp' => '081211112222',
            'nominal' => 1500000, 'nominal_teks' => 'Rp 1.500.000',
            'terpakai' => true, 'keadaan' => 'terpakai', 'umur_hari' => null,
            'terpakai_kode' => 'OT-2512-ZZZZZZ', 'terpakai_pada' => '2026-12-26T08:00:00+07:00']),
    ]);

    $admin = outAdmin();

    $halaman = $this->actingAs($admin)
        ->get('/admin/orcha/titipan-saldo')->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($halaman)->toContain('livewire.js')
        ->toContain('wire:click="bukaUbah(7)"');

    // Jendelanya memang belum ada. Dihitung dalam bentuk MARKAH, bukan nama
    // kelasnya saja: `ts-modal-back` apa adanya ikut mencocoki ATURAN
    // GAYANYA di blok <style>, yang berdiri lebih dulu di halaman.
    expect(substr_count($halaman, '<div class="ts-modal-back"'))->toBe(0);

    $komponen = Livewire::actingAs($admin)
        ->test(OrchaSaldoList::class)
        ->call('bukaUbah', 7)
        ->html();

    $tirai = outPotongDiv($komponen, '<div class="ts-modal-back"');
    $jendela = outPotongDiv($komponen, '<div class="ts-modal">');

    expect($jendela)->toContain('Betulkan catatan Rp 2.000.000')
        ->toContain('Nominalnya tidak bisa diubah');

    $halaman = str_replace('</body>', $tirai.$jendela.'</body>', $halaman);

    expect(substr_count($halaman, '<div class="ts-modal-back"'))->toBe(1);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/saldo-ubah.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(file_exists($dir.'/saldo-ubah.html'))->toBeTrue();
})->group('pratinjau');

test('tiap medan di jendela betulkan punya keterangan, dan kotak centangnya SATU BARIS PENUH', function () {
    // Cacat nyata: kotak centang janji dulu setengah lebar di sebelah kode
    // pesanan asal. Kotaknya 145px dan medan di sebelahnya 102px — terukur —
    // jadi 43px di bawah tetangganya menganga kosong, dan medan "Kenapa
    // dititipkan" di bawahnya tidak punya keterangan sama sekali.
    //
    // Yang menyelesaikannya bukan menambah baris: "Kenapa dititipkan" naik
    // mengisi kolom di sebelah kode pesanan, kotak centangnya turun jadi
    // baris penuh. Barisnya tetap tiga, jadi jendelanya tidak menggulir.
    outPasang([outBaris()]);

    $html = Livewire::actingAs(outAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaUbah', 7)
        ->html();

    $jendela = outPotongDiv($html, '<div class="ts-modal">');

    // Kotak centangnya selebar penuh…
    expect($jendela)->toContain('<div class="dsb-medan is-penuh">'."\n".'                            <label class="sl-centang"');

    // …dan medan alasannya TIDAK, karena ia yang menemani kode pesanan.
    expect($jendela)->toContain('<label class="dsb-label" for="sl-ub-alasan">')
        ->not->toContain('is-penuh">'."\n".'                            <label class="dsb-label" for="sl-ub-alasan">');

    // Empat medan berisian, empat pil. Yang kurang satu itulah lubangnya.
    $isian = substr_count($jendela, 'class="dsb-isian');
    expect($isian)->toBe(4);
    expect(substr_count($jendela, '<div class="ob-ket">'))->toBe($isian);
});
