<?php

/*
 | ALAT UKUR, bukan penjaga: menulis tangkapan HTML layar Titipan Saldo
 | sesudah diporting ke bahasa rupa dsb-*, supaya bisa DIUKUR di 390/768/1280.
 | Tanpa PRATINJAU=1 ia dilewati, jadi suite biasa tidak menyentuhnya.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauTitipanSaldoTest.php
 |   tests/browser/ukur-pratinjau.sh titipan-daftar titipan-jendela titipan-kosong
 |
 | Tiga tangkapan, dan ketiganya diperlukan:
 |
 | - titipan-daftar  — tabelnya berisi, termasuk satu baris yang SUDAH terpakai
 |                     (lencana abu + dua baris keterangan + sel aksi yang cuma
 |                     "—") dan satu nama panjang. Baris terpakai dan baris
 |                     tersedia tingginya berbeda, dan itu tidak terlihat pada
 |                     tangkapan yang isinya seragam.
 | - titipan-jendela — jendela "Catat titipan" terbuka. Inilah yang selama ini
 |                     tidak pernah terukur: kelas tirainya (.orcha-tirai) cuma
 |                     didefinisikan di lembar gaya layar Pelanggan, jadi di
 |                     sini ia tergambar tanpa tirai maupun panel.
 | - titipan-kosong  — keadaan kosong, yang punya tinggi dan bentuk sendiri.
 |
 | Alamat aset ditulis ulang ke porta server: @vite dan Livewire menulis URL
 | absolut dari APP_URL (http://localhost, tanpa porta), dan tanpa penulisan
 | ulang skripnya tidak termuat, Alpine mati, dan halamannya tetap melaporkan
 | angka nol — lolos sebagai "bersih" tanpa pernah terukur.
 */

use App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function ptsAdmin(): User
{
    $role = Role::create(['name' => 'uji-pratinjau-titipan-'.uniqid(), 'description' => 'uji']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $role->permissions()->attach($izin->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create(['user_id' => $user->id, 'jabatan' => 'Admin', 'nomor_rekening' => '1',
        'tanggal_lahir' => '1995-01-01', 'phone' => '0812', 'alamat' => 'Yogyakarta']);

    return $user->fresh();
}

function ptsTulis(string $nama, string $isi): void
{
    // Livewire menyuntikkan livewire.js sekali per daur hidup; tangkapan tanpa
    // skripnya tetap terukur dengan tenang dan melaporkan nol.
    expect($isi)->toContain('livewire.js');

    // Dan yang terpotret memang layar ini, bukan halaman lain yang kebetulan
    // juga 200.
    expect($isi)->toContain('sl-daftar');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents(
        $dir.'/'.$nama.'.html',
        str_replace('http://localhost/', rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/', $isi)
    );

    expect(filesize($dir.'/'.$nama.'.html'))->toBeGreaterThan(20000);
}

/** Isi daftar titipan yang sengaja tidak seragam. */
function ptsFake(bool $kosong = false): void
{
    cache()->flush();

    $baris = $kosong ? [] : [
        [
            'id' => 11, 'whatsapp' => '0812-3456-7890', 'nama' => 'Bu Eva Kurniawati',
            'nominal' => 2000000, 'nominal_teks' => 'Rp 2.000.000',
            'asal_kode' => 'OT-20261125-LAMA1',
            'alasan' => 'Kelebihan bayar setelah rombongan pindah paket',
            'terpakai' => false, 'terpakai_kode' => null, 'terpakai_pada' => null,
            'dicatat_oleh' => 'Rina (admin)', 'dibuat_pada' => '2026-11-20T09:00:00+07:00',
        ],
        [
            // Baris yang SUDAH terpakai: lencana abu, dua baris keterangan,
            // dan sel aksi yang cuma "—". Tingginya berbeda dari baris di
            // atasnya, dan itu yang perlu terlihat pada tangkapannya.
            'id' => 12, 'whatsapp' => '0857-1111-2222', 'nama' => 'Pak Dedi Supriyadi',
            'nominal' => 750000, 'nominal_teks' => 'Rp 750.000',
            'asal_kode' => 'PT-20261030-ABCD9',
            'alasan' => 'Peserta berkurang 1 setelah DP masuk',
            'terpakai' => true, 'terpakai_kode' => 'OT-20261212-XYZ77',
            'terpakai_pada' => '2026-12-12T10:15:00+07:00',
            'dicatat_oleh' => 'Bagas', 'dibuat_pada' => '2026-10-30T14:00:00+07:00',
        ],
        [
            // Tanpa nama dan tanpa alasan: kedua sel itu harus tetap punya
            // penanda, bukan jadi sel kosong.
            'id' => 13, 'whatsapp' => '0899-0000-1234', 'nama' => '',
            'nominal' => 125000, 'nominal_teks' => 'Rp 125.000',
            'asal_kode' => 'ST-20261201-SEKOL',
            'alasan' => '',
            'terpakai' => false, 'terpakai_kode' => null, 'terpakai_pada' => null,
            'dicatat_oleh' => null, 'dibuat_pada' => '2026-12-01T08:00:00+07:00',
        ],
    ];

    Http::fake([
        '*/pembatalan/perhatian*' => Http::response(['data' => ['diajukan' => 2]]),
        '*/saldo*' => Http::response(['data' => $baris, 'meta' => [
            'halaman' => 1, 'per_halaman' => 10, 'total' => count($baris), 'halaman_terakhir' => 1,
            'ringkasan' => $kosong
                ? ['tersedia_nominal' => 0, 'tersedia_teks' => 'Rp 0', 'tersedia_jumlah' => 0, 'orang' => 0]
                : ['tersedia_nominal' => 2125000, 'tersedia_teks' => 'Rp 2.125.000',
                    'tersedia_jumlah' => 2, 'orang' => 2],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => [
            'halaman' => 1, 'per_halaman' => 10, 'total' => 0, 'halaman_terakhir' => 1,
        ]]),
    ]);
}

test('tulis pratinjau daftar titipan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    ptsFake();

    $isi = $this->actingAs(ptsAdmin())->get('/admin/orcha/titipan-saldo')->assertOk()->getContent();

    expect($isi)->toContain('Bu Eva Kurniawati')
        ->toContain('Pak Dedi Supriyadi')
        ->toContain('Rp 2.125.000');

    ptsTulis('titipan-daftar', $isi);
});

test('tulis pratinjau jendela catat titipan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    ptsFake();

    $isi = Livewire::actingAs(ptsAdmin())->test(OrchaSaldoList::class)
        ->call('bukaTambah')
        ->html();

    /*
     | Yang disisipkan HANYA blok jendelanya, bukan seluruh komponen.
     |
     | Percobaan pertama menukar seluruh elemen akar komponen di halaman
     | dengan muatan Livewire yang jendelanya terbuka. Akibatnya lembar gaya
     | dan skrip yang ikut di dalam komponen tergambar DUA KALI: peramban
     | melempar "Identifier 'pasangPenangan' has already been declared",
     | Livewire gagal memasang komponennya, Alpine mati — dan ketujuh angka
     | tetap melaporkan NOL. Salah-lulus, bukan salah-gagal; yang menangkapnya
     | penanda TIDAK SAH milik ukur.mjs, bukan angkanya.
     |
     | Blok .ts-modal-back + .ts-modal adalah markah murni tanpa skrip, jadi
     | memindahkannya apa adanya aman. Keduanya position: fixed, jadi tempat
     | duduknya di dalam dokumen tidak mengubah apa pun yang diukur.
     */
    $halaman = $this->actingAs(ptsAdmin())->get('/admin/orcha/titipan-saldo')->assertOk()->getContent();

    $mulai = strpos($isi, '<div class="ts-modal-back"');
    expect($mulai)->not->toBeFalse('blok jendela tidak ditemukan di muatan komponen');

    // Pemotong <div> BERIMBANG atas blok jendelanya saja.
    $dalam = 0;
    $habis = null;

    for ($i = $mulai; $i < strlen($isi); $i++) {
        if (substr($isi, $i, 4) === '<div') {
            $dalam++;
        } elseif (substr($isi, $i, 6) === '</div>') {
            $dalam--;

            // Dua elemen bersaudara: tirainya lebih dulu tutup (dalam === 0
            // yang pertama), jendelanya menyusul. Yang diambil sampai yang
            // KEDUA — berhenti di yang pertama meninggalkan jendelanya.
            if ($dalam === 0 && str_starts_with(ltrim(substr($isi, $i + 6)), '<div class="ts-modal"')) {
                continue;
            }

            if ($dalam === 0) {
                $habis = $i + 6;
                break;
            }
        }
    }

    expect($habis)->not->toBeNull('penutup blok jendela tidak ketemu');

    $jendela = substr($isi, $mulai, $habis - $mulai);
    $baru = str_replace('</body>', $jendela."\n</body>", $halaman);

    expect($baru)->toContain('ts-modal-card')
        ->toContain('Catat titipan');

    /*
     | Dan TIDAK tergandakan. Yang dihitung bentuk MARKAHNYA, bukan nama
     | kelasnya: nama kelas telanjang juga ada di ATURAN GAYA-nya di
     | dasbor-gaya, jadi hitungannya selalu satu lebih banyak dan penjaga
     | ini akan menuding penggandaan yang tidak pernah terjadi.
     */
    expect(substr_count($baru, '<div class="ts-modal-back"'))->toBe(1);
    expect(substr_count($baru, '<div class="ts-modal">'))->toBe(1);
    expect(substr_count($baru, 'function pasangPenangan'))->toBe(
        substr_count($halaman, 'function pasangPenangan')
    );

    ptsTulis('titipan-jendela', $baru);
});

test('tulis pratinjau titipan kosong', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    ptsFake(kosong: true);

    $isi = $this->actingAs(ptsAdmin())->get('/admin/orcha/titipan-saldo')->assertOk()->getContent();

    expect($isi)->toContain('Belum ada titipan');

    ptsTulis('titipan-kosong', $isi);
});
