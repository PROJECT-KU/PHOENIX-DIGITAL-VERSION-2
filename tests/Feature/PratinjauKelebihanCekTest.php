<?php

/**
 * Tangkapan layar Cek Bukti dengan blok KELEBIHAN BAYAR terbuka.
 *
 * Bloknya hanya tergambar kalau komponennya sedang memegang angka kelebihan,
 * dan keadaan itu lahir dari penolakan Orcha — jadi GET biasa ke rutenya tidak
 * akan pernah memuatnya. Karena itu markahnya diambil dari render komponen
 * yang SUNGGUHAN (bukan ditulis ulang di uji ini: tangkapan yang mengukur
 * markah karangan uji tidak mengukur layarnya sama sekali), lalu disisipkan
 * ke halaman utuh hasil GET.
 *
 * Satu hal yang memang disalin: pembungkus `dsb-kartu-isi` satu baris di
 * sekelilingnya. Ia menentukan empuk kiri-kanannya, dan tanpa itu bloknya
 * akan terukur menempel tepi kartu — keadaan yang tidak pernah terjadi di
 * layar sungguhan.
 */

use App\Livewire\Pages\Admin\Orcha\Pembayaran\OrchaPembayaranCek;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function pklAdmin(): User
{
    $peran = Role::create(['name' => 'uji-pkl-'.uniqid(), 'description' => 'Peran pratinjau kelebihan']);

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

function pklBukti(): array
{
    return [
        'id' => 5, 'kode' => 'OT-0309-K7QMXV', 'jenis' => 'pelunasan',
        'jenis_label' => 'Pelunasan', 'nominal' => 1000000,
        'nominal_formatted' => 'Rp 1.000.000', 'tanggal_transfer' => '2026-12-22',
        'bank_pengirim' => 'BCA', 'atas_nama_pengirim' => 'Bu Sri Wahyuni',
        'bukti' => null, 'bukti_riwayat' => [], 'catatan' => 'Sudah saya lebihkan sekalian untuk anak saya.',
        'status' => 'menunggu', 'status_label' => 'Menunggu Dicek', 'catatan_admin' => null,
        'kanal' => 'transfer', 'kanal_label' => 'Transfer bank',
        'pesanan' => ['kode' => 'OT-0309-K7QMXV', 'nama' => 'Bu Sri Wahyuni',
            'whatsapp' => '081234567890', 'tagihan' => [
                'total' => 5000000, 'total_teks' => 'Rp 5.000.000',
                'sudah' => 4325000, 'sudah_teks' => 'Rp 4.325.000',
                'sisa' => 675000, 'sisa_teks' => 'Rp 675.000', 'lunas' => false,
            ]],
        'dibuat_pada' => '2026-12-22T11:30:00+07:00',
    ];
}

/**
 * Memotong satu elemen `<div>` berimbang, mulai dari penandanya.
 *
 * `substr($html, strpos(...))` memuat SELURUH sisa dokumen — sudah menggigit
 * di repo ini. Yang dihitung di sini pembukaan dan penutupan div-nya.
 */
function pklPotongDiv(string $html, string $penanda): string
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

test('tulis pratinjau blok kelebihan bayar di layar cek bukti', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => ['status_pembayaran' => [
                'menunggu' => 'Menunggu Dicek', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak',
            ]]]);
        }

        return Http::response(['data' => pklBukti()]);
    });

    $admin = pklAdmin();

    // 1. Halaman utuh — ini yang memuat aset, layout, dan livewire.js.
    $halaman = $this->actingAs($admin)
        ->get('/admin/orcha/pembayaran/5/cek')->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($halaman)->toContain('livewire.js');
    // Bloknya memang BELUM ada di halaman apa adanya; kalau sudah ada, berarti
    // syaratnya bocor dan tangkapan ini mengukur dua blok.
    expect(substr_count($halaman, '<div class="ck-lebih">'))->toBe(0);

    // 2. Markah bloknya, dari render komponen yang sungguhan.
    $komponen = Livewire::actingAs($admin)
        ->test(OrchaPembayaranCek::class, ['pembayaran' => 5])
        ->set('statusBaru', 'diterima')
        ->set('kelebihanBayar', 325000)
        ->set('perlakuanKelebihan', 'saldo')
        ->set('peringatanKelebihan', 'Transfer ini Rp 1.000.000, sedangkan sisa tagihannya '
            .'cuma Rp 675.000. Kelebihan Rp 325.000 mau dikembalikan atau disimpan sebagai '
            .'titipan untuk pesanan berikutnya?')
        ->html();

    /*
     | Dipotong dari PEMBUNGKUSNYA, bukan dari .ck-lebih.
     |
     | Percobaan pertama memotong .ck-lebih saja lalu menuliskan sendiri
     | pembungkus `dsb-kartu-isi` di uji ini — dan pembungkus itu tersisip DI
     | DALAM pembungkus yang sudah ada, sehingga empuknya dobel. Hasilnya
     | terukur: bloknya 70/249 sementara semua blok sebelahnya 54/281, dan
     | dua tombolnya "meluber" keluar wadah yang 32px lebih sempit daripada
     | kenyataannya. Tujuh angka tetap melaporkan BERSIH — yang menangkapnya
     | probe lebar yang membandingkan blok ini dengan tetangganya.
     */
    $awalPembungkus = preg_match(
        '/<div class="dsb-kartu-isi" style="padding-top:0">\s*<div class="ck-lebih">/',
        $komponen,
        $cocok,
        PREG_OFFSET_CAPTURE,
    ) ? $cocok[0][1] : false;

    expect($awalPembungkus)->not->toBeFalse('pembungkus blok kelebihan tidak ditemukan');

    $blok = pklPotongDiv(substr($komponen, $awalPembungkus), '<div class="dsb-kartu-isi"');

    expect($blok)->toContain('Rp 325.000')
        ->toContain('Simpan jadi titipan')
        ->toContain('Kembalikan ke pelanggan')
        // Tombol lanjut hanya muncul sesudah dipilih — dipastikan ikut
        // terpotret, karena justru baris itu yang paling mudah jadi lubang.
        ->toContain('Lanjutkan, terima buktinya');

    /*
     | 3. Disisipkan sebagai SAUDARA pembungkus kaki, bukan di dalamnya.
     |
     | Jangkarnya pembungkus kakinya sendiri, yang di halaman apa adanya cuma
     | ada satu — ditegaskan, karena jangkar yang muncul dua kali akan
     | menyisipkan bloknya di tempat yang bukan tempatnya.
     */
    $jangkar = '<div class="dsb-kartu-isi" style="padding-top:0">';
    expect(substr_count($halaman, $jangkar))->toBe(1);

    $halaman = str_replace($jangkar, $blok.$jangkar, $halaman);

    expect(substr_count($halaman, '<div class="ck-lebih">'))->toBe(1);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    $hasil = str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    );

    file_put_contents($dir.'/cek-kelebihan.html', $hasil);

    expect(strlen($hasil))->toBeGreaterThan(20000);
});
