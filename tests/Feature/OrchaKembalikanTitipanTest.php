<?php

/**
 * Layar Titipan Saldo: mengembalikan titipan jadi uang.
 *
 * Akhir KETIGA sebuah titipan, dan satu-satunya yang sampai 28 Desember 2026
 * tidak punya tombol. Yang dikerjakan admin tanpa tombol ini adalah transfer
 * lewat m-banking lalu menekan tombol HAPUS — dan hilanglah satu-satunya
 * baris yang menjelaskan uang keluar itu saat mutasi bank dicocokkan.
 *
 * Yang dijaga di sini: tombolnya menembak jalur PENGEMBALIAN (bukan jalur
 * hapus yang kebetulan namanya mirip), rekening wajib hanya untuk transfer,
 * dan baris yang sudah berakhir tidak menawarkan tombol apa pun.
 */

use App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function oktAdmin(): User
{
    $peran = Role::create(['name' => 'uji-okt-'.uniqid(), 'description' => 'Peran uji kembalikan titipan']);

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

/** Satu baris titipan, dalam bentuk yang dikirim Orcha. */
function oktBaris(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'whatsapp' => '081234567890', 'nama' => 'Bu Eva',
        'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000',
        'asal_kode' => 'OT-2412-ABCDEF', 'alasan' => 'Rombongan berkurang 2 orang',
        'terpakai' => false, 'terpakai_kode' => null, 'terpakai_pada' => null,
        'dikembalikan' => false, 'dikembalikan_pada' => null,
        'dikembalikan_nominal' => null, 'dikembalikan_nominal_teks' => null,
        'dikembalikan_cara' => null, 'dikembalikan_ke' => null, 'dikembalikan_oleh' => null,
        'keadaan' => 'tersedia',
        'dicatat_oleh' => 'admin uji', 'dibuat_pada' => '2026-12-20T09:00:00+07:00',
    ], $ubah);
}

function oktPasang(array $daftar): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) use ($daftar) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        if ($permintaan->method() === 'POST' && str_contains($permintaan->url(), 'kembalikan')) {
            return Http::response(['pesan' => 'Pengembalian Rp 2.000.000 dicatat.'], 200);
        }

        return Http::response([
            'data' => $daftar,
            'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => count($daftar),
                'halaman_terakhir' => 1, 'ringkasan' => [
                    'tersedia_nominal' => 2000000, 'tersedia_teks' => 'Rp 2.000.000',
                    'tersedia_jumlah' => 1, 'orang' => 1,
                ]],
        ]);
    });
}

test('baris yang masih bisa dipakai menawarkan tombol kembalikan', function () {
    oktPasang([oktBaris()]);

    $html = Livewire::actingAs(oktAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->toContain('wire:click="bukaKembalikan(7)"')
        ->toContain('Kembalikan titipan Rp 2.000.000 jadi uang');
});

test('baris yang SUDAH dikembalikan tidak menawarkan tombol apa pun', function () {
    /*
     | Termasuk tombol HAPUS, dan itu yang menentukan: uangnya benar-benar
     | keluar dari rekening kantor, dan barisnya satu-satunya yang
     | menjelaskan transfer keluar itu. Tombol hapus yang tetap ada di situ
     | adalah undangan untuk mengulang persis cacat yang ditutup putaran ini.
     */
    oktPasang([oktBaris([
        'dikembalikan' => true, 'keadaan' => 'dikembalikan',
        'dikembalikan_pada' => '2026-12-27T10:00:00+07:00',
        'dikembalikan_nominal' => 2000000, 'dikembalikan_nominal_teks' => 'Rp 2.000.000',
        'dikembalikan_cara' => 'transfer',
        'dikembalikan_ke' => 'BCA 1234567890 a.n. Eva Rahmawati',
    ])]);

    $html = Livewire::actingAs(oktAdmin())->test(OrchaSaldoList::class)->html();

    expect($html)->not->toContain('wire:click="bukaKembalikan(7)"')
        ->not->toContain('data-action="hapus"')
        // Tapi keadaannya TERBACA, lengkap dengan ke mana uangnya pergi.
        ->toContain('Dikembalikan')
        ->toContain('BCA 1234567890 a.n. Eva Rahmawati');
});

test('borangnya terisi penuh lebih dulu, bukan kosong', function () {
    /*
     | Sembilan dari sepuluh pengembalian mengembalikan seluruhnya. Kolom
     | kosong memaksa admin mengetik ulang angka yang sudah terbaca di
     | barisnya — dan setiap pengetikan ulang angka uang adalah peluang
     | salah ketik yang tidak perlu ada.
     */
    oktPasang([oktBaris()]);

    Livewire::actingAs(oktAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaKembalikan', 7)
        ->assertSet('kembaliNominal', '2.000.000')
        ->assertSet('kembali.cara', 'transfer')
        ->assertSet('kembali.atas_nama', 'Bu Eva');
});

test('angka yang disiapkan itu benar-benar TERBIT di kolomnya', function () {
    /*
     | Penjaga terpisah, dan ia lahir dari cacat nyata yang ditemukan di PNG
     | tangkapan — bukan dari kerapian.
     |
     | Uji di atas hijau atas kode yang kolomnya TERBIT KOSONG: assertSet
     | memeriksa properti di server, dan Livewire TIDAK membubuhkan atribut
     | `value` sendiri di render pertama. Jadi propertinya benar Rp 2.000.000
     | sementara admin melihat kolom kosong — lalu mengetik ulang angkanya,
     | yaitu persis peluang salah ketik yang pengisian awal ini hendak
     | hilangkan. Pola repo ini memang menulis `value` eksplisit.
     */
    oktPasang([oktBaris()]);

    $html = Livewire::actingAs(oktAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaKembalikan', 7)
        ->html();

    $kolom = fn (string $id) => substr($html, strpos($html, 'id="'.$id.'"'),
        strpos($html, '>', strpos($html, 'id="'.$id.'"')) - strpos($html, 'id="'.$id.'"'));

    expect($kolom('sl-kb-nominal'))->toContain('value="2.000.000"');
    expect($kolom('sl-kb-an'))->toContain('value="Bu Eva"');
});

test('menembak jalur PENGEMBALIAN, bukan jalur hapus', function () {
    /*
     | Yang diperiksa alamatnya dan METODENYA. Penjaga yang cuma memeriksa
     | "ada permintaan terkirim" tetap hijau kalau tombolnya ternyata
     | menembak DELETE /saldo/7 — yaitu persis cacat yang dibangun untuk
     | ditutup, cuma kali ini dengan tombol yang kelihatan benar.
     */
    oktPasang([oktBaris()]);

    Livewire::actingAs(oktAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaKembalikan', 7)
        ->set('kembali.bank', 'BCA')
        ->set('kembali.nomor_rekening', '1234567890')
        ->set('kembali.atas_nama', 'Eva Rahmawati')
        ->call('kembalikan')
        ->assertSet('kembaliId', null);

    Http::assertSent(fn ($p) => $p->method() === 'POST'
        && str_contains($p->url(), '/saldo/7/kembalikan')
        && $p['nominal'] === 2000000
        && $p['cara'] === 'transfer'
        && $p['nomor_rekening'] === '1234567890');

    Http::assertNotSent(fn ($p) => $p->method() === 'DELETE');
});

test('transfer tanpa rekening ditolak di layar, tunai tidak', function () {
    /*
     | Wajib BERSYARAT. Memaksa nomor rekening untuk uang tunai di loket
     | membuat kolom itu berhenti bisa dipercaya pada baris yang benar-benar
     | transfer — dan kolom yang tidak dipercaya tidak dibaca saat mutasi
     | bank dicocokkan.
     */
    oktPasang([oktBaris()]);

    Livewire::actingAs(oktAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaKembalikan', 7)
        ->set('kembali.bank', '')
        ->set('kembali.nomor_rekening', '')
        ->set('kembali.atas_nama', '')
        ->call('kembalikan')
        ->assertHasErrors(['kembali.bank', 'kembali.nomor_rekening', 'kembali.atas_nama']);

    Http::assertNotSent(fn ($p) => str_contains($p->url(), 'kembalikan'));

    Livewire::actingAs(oktAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaKembalikan', 7)
        ->set('kembali.cara', 'tunai')
        ->call('kembalikan')
        ->assertHasNoErrors()
        ->assertSet('kembaliId', null);

    Http::assertSent(fn ($p) => str_contains($p->url(), '/saldo/7/kembalikan')
        && $p['cara'] === 'tunai'
        // Rekening TIDAK ikut dikirim untuk tunai: kolom yang terisi
        // "sisa ketikan sebelumnya" membuat baris tunai terlihat seperti
        // transfer saat dibaca kembali.
        && $p['nomor_rekening'] === null);
});

test('tidak mengirim apa pun kalau nominalnya melebihi isi barisnya', function () {
    // Dipagari di layar JUGA supaya admin tidak menunggu satu perjalanan ke
    // server untuk angka yang sudah terbaca di barisnya sendiri. Yang
    // MENENTUKAN tetap pagar di Orcha.
    oktPasang([oktBaris()]);

    Livewire::actingAs(oktAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaKembalikan', 7)
        ->set('kembaliNominal', '5.000.000')
        ->set('kembali.bank', 'BCA')
        ->set('kembali.nomor_rekening', '1234567890')
        ->set('kembali.atas_nama', 'Eva')
        ->call('kembalikan')
        ->assertHasErrors('kembaliNominal');

    Http::assertNotSent(fn ($p) => str_contains($p->url(), 'kembalikan'));
});

test('nominal di bawah seribu ditolak, bukan dicatat sebagai pengembalian hampa', function () {
    // Baris pengembalian senilai nol tetap menutup titipannya, dan
    // pelanggan kehilangan uangnya tanpa menerima apa pun.
    oktPasang([oktBaris()]);

    Livewire::actingAs(oktAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaKembalikan', 7)
        ->set('kembaliNominal', '0')
        ->set('kembali.bank', 'BCA')
        ->set('kembali.nomor_rekening', '1234567890')
        ->set('kembali.atas_nama', 'Eva')
        ->call('kembalikan')
        ->assertHasErrors('kembaliNominal');

    Http::assertNotSent(fn ($p) => str_contains($p->url(), 'kembalikan'));
});

test('saringan keadaan punya pilihan dikembalikan, dan nilainya ikut ke Orcha', function () {
    oktPasang([oktBaris()]);

    $komponen = Livewire::actingAs(oktAdmin())->test(OrchaSaldoList::class);

    expect($komponen->html())->toContain('value="dikembalikan"');

    $komponen->set('keadaan', 'dikembalikan');

    Http::assertSent(fn ($p) => str_contains($p->url(), 'keadaan=dikembalikan'));
});

/**
 * Memotong satu `<div>` berimbang mulai dari penandanya.
 *
 * `substr($html, strpos(...))` memuat SELURUH sisa dokumen — sudah menggigit
 * di repo ini lebih dari sekali.
 */
function oktPotongDiv(string $html, string $penanda): string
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

test('tulis pratinjau jendela kembalikan titipan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    oktPasang([
        oktBaris(),
        oktBaris(['id' => 8, 'nama' => 'Pak Hari', 'whatsapp' => '081298765432',
            'nominal' => 750000, 'nominal_teks' => 'Rp 750.000',
            'terpakai' => true, 'keadaan' => 'terpakai',
            'terpakai_kode' => 'OT-2512-ZZZZZZ', 'terpakai_pada' => '2026-12-26T08:00:00+07:00']),
        oktBaris(['id' => 9, 'nama' => 'Bu Sri', 'whatsapp' => '081211112222',
            'nominal' => 1500000, 'nominal_teks' => 'Rp 1.500.000',
            'dikembalikan' => true, 'keadaan' => 'dikembalikan',
            'dikembalikan_pada' => '2026-12-27T10:00:00+07:00',
            'dikembalikan_nominal' => 1500000, 'dikembalikan_nominal_teks' => 'Rp 1.500.000',
            'dikembalikan_cara' => 'transfer',
            'dikembalikan_ke' => 'BCA 1234567890 a.n. Sri Wahyuni']),
    ]);

    $admin = oktAdmin();

    // 1. Halaman utuh — ini yang memuat aset, layout, dan livewire.js.
    $halaman = $this->actingAs($admin)->get('/admin/orcha/titipan-saldo')->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($halaman)->toContain('livewire.js')
        // Ketiga keadaan ikut terpotret: yang gampang jadi lubang justru
        // kolom Aksi baris yang sudah berakhir.
        ->toContain('Dikembalikan')
        ->toContain('Terpakai');

    /*
     | Jendelanya memang BELUM ada. Kalau sudah ada, syaratnya bocor dan
     | tangkapannya mengukur dua jendela yang bertumpuk.
     |
     | Dihitung dalam bentuk MARKAH, bukan nama kelasnya saja: `ts-modal-back`
     | apa adanya ikut mencocoki ATURAN GAYANYA di blok <style>, yang berdiri
     | lebih dulu di halaman — penjaganya lalu merah atas sesuatu yang benar.
     | Jebakan ini sudah menggigit tiga kali di repo ini.
     */
    expect(substr_count($halaman, '<div class="ts-modal-back"'))->toBe(0);

    // 2. Markah jendelanya, dari render komponen yang SUNGGUHAN — bukan
    //    ditulis ulang di uji ini: tangkapan yang mengukur markah karangan
    //    uji tidak mengukur layarnya sama sekali.
    $komponen = Livewire::actingAs($admin)
        ->test(OrchaSaldoList::class)
        ->call('bukaKembalikan', 7)
        ->html();

    $tirai = oktPotongDiv($komponen, '<div class="ts-modal-back"');
    $jendela = oktPotongDiv($komponen, '<div class="ts-modal">');

    expect($jendela)->toContain('Kembalikan Rp 2.000.000')
        ->toContain('Nomor rekening')
        ->toContain('Catat pengembalian');

    $halaman = str_replace('</body>', $tirai.$jendela.'</body>', $halaman);

    expect(substr_count($halaman, '<div class="ts-modal-back"'))->toBe(1);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/saldo-kembalikan.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(file_exists($dir.'/saldo-kembalikan.html'))->toBeTrue();

    /*
     | Dan cabang TUNAI, sebagai tangkapan KEDUA. Bukan kelengkapan: lebar
     | medan "Catatan" ikut caranya, karena jumlah medannya ganjil pada
     | transfer dan genap pada tunai. Lubangnya satu dan letaknya berpindah,
     | jadi satu tangkapan saja hanya membuktikan setengahnya.
     */
    $tunai = Livewire::actingAs($admin)
        ->test(OrchaSaldoList::class)
        ->call('bukaKembalikan', 7)
        ->set('kembali.cara', 'tunai')
        ->html();

    expect($tunai)->not->toContain('Nomor rekening');

    $halamanTunai = str_replace(
        '</body>',
        oktPotongDiv($tunai, '<div class="ts-modal-back"').oktPotongDiv($tunai, '<div class="ts-modal">').'</body>',
        $this->actingAs($admin)->get('/admin/orcha/titipan-saldo')->assertOk()->getContent()
    );

    file_put_contents($dir.'/saldo-kembalikan-tunai.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halamanTunai
    ));

    expect(file_exists($dir.'/saldo-kembalikan-tunai.html'))->toBeTrue();
})->group('pratinjau');

test('lebar medan catatan ikut caranya, supaya tidak ada sel yang menganga', function () {
    // Cacat nyata, terukur: pada "Transfer bank" medannya ganjil — nominal,
    // cara, bank, nomor rekening, atas nama. Catatan selebar penuh
    // meninggalkan separuh baris kosong di sebelah "Atas nama". Pada "Tunai"
    // medannya genap, dan di situ catatan setengah lebar yang menyisakan
    // separuh baris kosong. Lubangnya satu; letaknya yang berpindah.
    oktPasang([oktBaris()]);

    $k = Livewire::actingAs(oktAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaKembalikan', 7);

    $kelasCatatan = function (string $html): string {
        // Penandanya data-medan, bukan jarak antar-tag: markah Blade
        // menyisipkan baris baru dan indentasi yang tidak boleh ikut
        // menentukan hijau-merahnya penjaga.
        expect(preg_match('/<div class="([^"]*)" data-medan="catatan"/', $html, $c))->toBe(1);

        return $c[1];
    };

    // Transfer: medannya ganjil, jadi catatan SETENGAH lebar mengisi
    // lubang di sebelah "Atas nama".
    $transfer = oktPotongDiv($k->html(), '<div class="ts-modal">');
    expect($transfer)->toContain('Nomor rekening');
    expect($kelasCatatan($transfer))->toBe('dsb-medan');

    // Tunai: medannya genap, jadi catatan SELEBAR PENUH — kalau tidak,
    // lubangnya pindah ke sebelah catatan itu sendiri.
    $tunai = oktPotongDiv($k->set('kembali.cara', 'tunai')->html(), '<div class="ts-modal">');
    expect($tunai)->not->toContain('Nomor rekening');
    expect($kelasCatatan($tunai))->toBe('dsb-medan is-penuh');
});
