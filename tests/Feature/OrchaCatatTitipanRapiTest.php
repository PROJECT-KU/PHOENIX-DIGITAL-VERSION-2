<?php

/**
 * Jendela "Catat titipan": tidak boleh ada sel yang berhenti di tengah.
 *
 * Cacat nyata yang melahirkan berkas ini: medan Nominal satu-satunya yang
 * tidak punya keterangan di bawah isiannya, sementara tetangganya di baris
 * yang sama punya. Kisi dua kolom membuat kedua selnya sama tinggi, jadi
 * yang tanpa keterangan menyisakan lubang setinggi satu baris tepat di
 * bawah kotak uang. Lubang di dalam borang tidak terbaca sebagai jarak —
 * ia terbaca sebagai "ada yang belum saya isi", di medan yang justru paling
 * perlu ditatap sebelum ditekan.
 *
 * Ditambah: kakinya. Kalimatnya dulu 57 karakter dan tidak muat sebaris
 * dengan dua tombolnya di jendela 560px, jadi ia melipat ke barisnya
 * sendiri dan meninggalkan separuh baris kosong di sebelah kanannya.
 */

use App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function octAdmin(): User
{
    $peran = Role::create(['name' => 'uji-oct-'.uniqid(), 'description' => 'Peran uji catat titipan']);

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

function octPasang(): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        return Http::response([
            'data' => [[
                'id' => 7, 'whatsapp' => '081234567899', 'nama' => 'Bu Eva',
                'nominal' => 750000, 'nominal_teks' => 'Rp 750.000',
                'asal_kode' => 'OT-2412-ABCDEF', 'alasan' => 'Peserta berkurang 1 setelah DP masuk',
                'terpakai' => false, 'terpakai_kode' => null, 'terpakai_pada' => null,
                'dikembalikan' => false, 'dikembalikan_pada' => null,
                'dikembalikan_nominal' => null, 'dikembalikan_nominal_teks' => null,
                'dikembalikan_cara' => null, 'dikembalikan_ke' => null, 'dikembalikan_oleh' => null,
                'minta_kembali' => false,
                'keadaan' => 'tersedia', 'umur_hari' => 12, 'mengendap' => false,
                'dicatat_oleh' => 'admin uji', 'dibuat_pada' => '2026-12-16T09:00:00+07:00',
            ]],
            'meta' => ['halaman' => 1, 'per_halaman' => 10, 'total' => 1,
                'halaman_terakhir' => 1, 'ringkasan' => [
                    'tersedia_nominal' => 750000, 'tersedia_teks' => 'Rp 750.000',
                    'tersedia_jumlah' => 1, 'orang' => 1,
                    'mengendap_jumlah' => 0, 'mengendap_nominal' => 0,
                    'mengendap_teks' => 'Rp 0', 'mengendap_hari' => 90,
                    'minta_kembali_jumlah' => 0, 'minta_kembali_nominal' => 0,
                    'minta_kembali_teks' => 'Rp 0',
                ]],
        ]);
    });
}

/** Memotong satu `<div>` berimbang mulai dari penandanya. */
function octPotongDiv(string $html, string $penanda): string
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

function octJendela(): string
{
    octPasang();

    $html = Livewire::actingAs(octAdmin())
        ->test(OrchaSaldoList::class)
        ->call('bukaTambah')
        ->html();

    return octPotongDiv($html, '<div class="ts-modal">');
}

test('setiap medan di jendela catat titipan punya keterangan di bawah isiannya', function () {
    $jendela = octJendela();

    // Penjaganya harus menemukan sesuatu dulu; tanpa ini ia lolos hampa
    // begitu jendelanya berganti nama kelas.
    $medan = substr_count($jendela, 'class="dsb-medan');
    expect($medan)->toBeGreaterThanOrEqual(5);

    // Satu keterangan per medan, tidak kurang. Yang kurang satu itulah
    // lubangnya: sel tetangganya lebih tinggi, dan selisihnya menganga.
    expect(substr_count($jendela, '<div class="ob-ket">'))->toBe($medan);

    // Dan tidak ada yang tertinggal dalam rupa lama. Dua rupa keterangan di
    // satu jendela membuat yang satu terbaca sebagai sesuatu yang lain.
    expect($jendela)->not->toContain('class="dsb-label-ket"');
});

test('gaya pilnya ikut terbit, bukan cuma nama kelasnya', function () {
    // Cacat yang sudah pernah terjadi di detail sewa: kelasnya tertulis di
    // markah, @include gayanya lupa, dan layarnya menggambar teks telanjang
    // tanpa latar. Tidak ada uji markah yang mengeluh — kelasnya memang ada.
    octPasang();

    $html = $this->actingAs(octAdmin())
        ->get('/admin/orcha/titipan-saldo')->assertOk()->getContent();

    // Penandanya `.ob-ket > i.bi {`, BUKAN `.ob-ket {`: layar ini menulis
    // aturan lokalnya sendiri atas kelas yang sama, dan bentuk pendek itu
    // ikut tercocok olehnya — penjaga yang lolos hampa, persis jenis cacat
    // yang mau dicegahnya. Terbukti: @include dicabut, penjaganya tetap
    // hijau. Yang di bawah ini hanya ada di partials/borang-gaya.
    expect($html)->toContain('.ob-ket > i.bi {')
        ->toContain('.ob-galat {');
});

test('medan nominal mengatakan angka MANA yang diminta', function () {
    // Bukan sekadar menambal lubang: yang paling sering salah diketik di
    // kotak ini adalah total yang dibayar, padahal yang dititipkan cuma
    // kelebihannya. Salah di sini berarti kewajiban yang dicatat lebih
    // besar daripada uang yang benar-benar ada.
    $jendela = octJendela();

    $nominal = octPotongDiv($jendela, '<div class="orcha-rupiah">');
    expect($nominal)->toContain('id="saldo-nominal"');

    // Bentuk MARKAH, bukan kalimatnya saja: kata yang paling menentukan
    // ditebalkan, dan pencocokan atas kalimat polos akan merah setiap kali
    // penebalannya bergeser satu kata.
    expect($jendela)->toContain('Kelebihannya, bukan <strong>totalnya</strong>.');
});

test('pita kaki memakai pil yang sama dengan keterangan medannya', function () {
    // Teks telanjang di sebelah <i> tidak bisa disejajarkan: ikonnya ikut
    // dipusatkan terhadap tinggi SELURUH kalimat, jadi pada kalimat dua
    // baris ia melayang di antara keduanya. Pilnya sekaligus menyamakan
    // rupa keterangan dari badan jendela sampai kakinya.
    $jendela = octJendela();

    expect($jendela)->toContain('<div class="ob-ket sl-kaki-ket">')
        ->toContain('<span>Jadi kewajiban sampai dipakai.</span>');
});
