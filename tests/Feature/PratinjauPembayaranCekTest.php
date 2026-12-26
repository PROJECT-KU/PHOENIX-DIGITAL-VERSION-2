<?php

/*
 | ALAT UKUR, bukan penjaga: menulis tangkapan layar "Cek Bukti Pembayaran"
 | ke public/pratinjau supaya bisa dipotret dan DIUKUR di peramban. Tanpa
 | PRATINJAU=1 ia dilewati.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauPembayaranCekTest.php
 |
 | Dua jalur layar ini berbeda bentuk dan keduanya ditangkap:
 |
 |   pembayaran-cek-doku      uang yang masuk sendiri lewat gerbang. Blok
 |                            keputusan BERSEMBUNYI di balik <details>.
 |   pembayaran-cek-transfer  bukti yang dikirim penyewa dan harus diperiksa.
 |                            Blok keputusan berdiri terbuka sebagai kartu.
 |
 | <details> dibuka paksa di sini; peramban tidak membuka sendiri, dan blok
 | yang tertutup cuma satu baris ringkasan yang tidak membuktikan apa pun
 | tentang isinya. BERAPA yang dibuka ditentukan per tangkapan:
 |
 |   luar   cuma blok keputusan — persis keadaan yang dikeluhkan 26 Des 2026,
 |          dengan pemicu "Lihat pesan yang akan dikirim" masih tertutup.
 |   semua  pratayang pesannya ikut terbuka, supaya bentuk mengembangnya —
 |          yang mengambil baris sendiri — ikut terukur.
 */

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/*
 | Fikstur ditulis SENDIRI di sini, tidak di-require dari berkas uji lain.
 | require_once sebuah berkas uji ikut MENDAFTARKAN ujinya, jadi berkas alat
 | ukur ini akan menjalankan ulang seluruh uji berkas itu — tanpa beforeEach
 | miliknya, sehingga tujuh di antaranya merah tanpa ada yang rusak.
 */
function pcAdmin(): User
{
    $peran = Role::create(['name' => 'uji-pc-'.uniqid(), 'description' => 'Peran pratinjau cek']);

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

function pcBukti(array $ubah = []): array
{
    return array_merge([
        'id' => 5, 'kode' => 'OT-0309-K7QMXV', 'jenis' => 'dp',
        'jenis_label' => 'Uang Muka (DP)', 'nominal' => 1250000,
        'nominal_formatted' => 'Rp 1.250.000',
        'tanggal_transfer' => '2026-12-22',
        'bank_pengirim' => 'BCA', 'atas_nama_pengirim' => 'SMA Negeri 3',
        'bukti' => null, 'bukti_riwayat' => [],
        'catatan' => null, 'status' => 'diterima', 'status_label' => 'Diterima',
        'catatan_admin' => null, 'kanal' => 'transfer', 'kanal_label' => 'Transfer bank',
        'pesanan' => [
            'kode' => 'OT-0309-K7QMXV', 'nama' => 'Bu Sri Wahyuni',
            'whatsapp' => '081234567890', 'jenis' => 'open_trip',
            'nama_paket' => 'Open Trip Bromo Sunrise 2H1M',
            'tagihan' => [
                'total' => 2500000, 'total_teks' => 'Rp 2.500.000',
                'sudah' => 1250000, 'sudah_teks' => 'Rp 1.250.000',
                'sisa' => 1250000, 'sisa_teks' => 'Rp 1.250.000',
                'lunas' => false,
            ],
        ],
        'dibuat_pada' => '2026-12-22T11:30:00+07:00',
    ], $ubah);
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

function pcTulis(string $nama, string $isi): string
{
    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    $hasil = str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $isi
    );

    file_put_contents($dir.'/'.$nama.'.html', $hasil);

    return $hasil;
}

test('tulis pratinjau layar cek bukti pembayaran', function (string $nama, array $ubah, string $buka) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    config()->set('uji.bukti', pcBukti($ubah));

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => ['status_pembayaran' => [
                'menunggu' => 'Menunggu Dicek', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak',
            ]]]);
        }

        return Http::response(['data' => config('uji.bukti')]);
    });

    $isi = $this->actingAs(pcAdmin())
        ->get('/admin/orcha/pembayaran/5/cek')->assertOk()->getContent();

    // Tanpa livewire.js, Alpine dan Livewire tidak pernah jalan dan seluruh
    // angka keluar NOL — bukan karena rapi, melainkan karena tidak terukur.
    expect($isi)->toContain('livewire.js');

    if ($buka !== 'tidak') {
        $tutup = '<details class="ck-lipat">';
        $bukaTag = '<details class="ck-lipat" open>';

        // Dua lipatan di layar ini dan keduanya berkelas sama, jadi JUMLAHNYA
        // ditegaskan: penggantian yang diam-diam mengenai dua-duanya membuat
        // tangkapan "luar" mengukur keadaan yang bukan dikeluhkan.
        expect(substr_count($isi, $tutup))->toBe(2);

        $isi = $buka === 'semua'
            ? str_replace($tutup, $bukaTag, $isi)
            : preg_replace('/'.preg_quote($tutup, '/').'/', $bukaTag, $isi, 1);

        expect(substr_count($isi, $bukaTag))->toBe($buka === 'semua' ? 2 : 1);
    }

    $hasil = pcTulis($nama, $isi);

    expect(strlen($hasil))->toBeGreaterThan(20000)
        ->and($hasil)->toContain('Catatan admin')
        ->toContain('Simpan Status')
        ->toContain('Kabari via WA');
})->with([
    'lewat gerbang DOKU' => ['pembayaran-cek-doku', [
        'kanal' => 'doku', 'kanal_label' => 'DOKU',
        'catatan_admin' => 'Masuk sendiri lewat gerbang pembayaran — tidak dicatat manual oleh admin.',
        'rincian' => [
            'pokok' => 1250000, 'kode_unik' => 417, 'total' => 1250417,
            'invoice' => 'INV-OT-0309-01', 'channel' => 'VIRTUAL_ACCOUNT_BCA',
            'dibayar_pada' => '2026-12-22T11:30:00+07:00',
        ],
    ], 'luar'],
    'lewat gerbang, pratayang pesan dibuka' => ['pembayaran-cek-pesan', [
        'kanal' => 'doku', 'kanal_label' => 'DOKU',
        'catatan_admin' => 'Masuk sendiri lewat gerbang pembayaran — tidak dicatat manual oleh admin.',
    ], 'semua'],
    'bukti transfer yang harus diperiksa' => ['pembayaran-cek-transfer', [
        'status' => 'menunggu', 'status_label' => 'Menunggu Dicek',
        'bukti' => '/storage/bukti-bayar/contoh.webp',
    ], 'tidak'],
]);
