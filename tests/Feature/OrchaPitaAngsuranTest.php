<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Ragam PITA kartu "Bayar bertahap (angsuran)".
 *
 * Selama belum ada jadwal dan formulirnya belum dibuka, seluruh isi kartu ini
 * satu kalimat. Kartu penuh selebar layar untuk satu kalimat meninggalkan
 * petak putih sebesar dirinya sendiri, dan petak itu terbaca seperti ada yang
 * gagal dimuat — bukan seperti "memang belum ada apa-apa di sini".
 *
 * Pitanya sudah ada sejak lama; yang diperbaiki di sini dua hal yang
 * terlewat, dan yang pertama bukan soal tampilan.
 */
function adminPita(): User
{
    $role = Role::create(['name' => 'uji-pita-'.uniqid(), 'description' => 'Peran uji pita angsuran']);

    foreach (['akses_orcha', 'view_orcha_kesehatan'] as $nama) {
        $izin = Permission::firstOrCreate(['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']);
        $role->permissions()->attach($izin->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

function barisPita(): array
{
    return [
        'id' => 13, 'kode' => 'OT-0112-PITA1', 'nama' => 'Bu Sri',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 2, 'pendamping_gratis' => 0, 'peserta_dibayar' => 2,
        'peserta' => [], 'jemput_per_titik' => [], 'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => true, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo', 'titik_jemput' => []],
        'nama_paket' => 'Open Trip Bromo',
        'tanggal_berangkat' => now()->addDays(20)->toDateString(),
        'hari_ke_berangkat' => 20, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Jogja', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => null, 'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 8000000, 'sisa_teks' => 'Rp 8.000.000',
            'dp' => 2000000, 'dp_teks' => 'Rp 2.000.000', 'dp_persen' => 25,
            'lunas' => false, 'jenis_disarankan' => 'dp',
        ],
        'pembayaran' => [], 'pembatalan' => null, 'tagihan_doku' => null,
    ];
}

/**
 * Http::fake() yang dipanggil dua kali TIDAK mengganti stub sebelumnya untuk
 * pola yang sama, jadi seluruh payload disusun sekali di sini. Jebakan yang
 * sudah tercatat di OrchaAngsuranSelesaiTest.
 */
function palsukanPita(array $angsuran): void
{
    Http::fake([
        '*/rujukan*' => Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru'],
            'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)'],
            'pembayaran' => ['pelunasan_hari_sebelum' => 5],
            'paket_wisata' => [],
            'doku' => ['aktif' => false, 'metode' => []],
        ]]),
        '*/angsuran*' => Http::response(['data' => array_merge([
            'boleh_diangsur' => false, 'lunas' => false, 'maks_termin' => 1,
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000', 'sisa_teks' => 'Rp 8.000.000',
            'ingatkan_hari_sebelum' => 3, 'alasan' => null, 'pilihan' => [], 'rencana' => null,
        ], $angsuran)]),
        '*' => Http::response(['data' => barisPita(), 'meta' => []]),
    ]);
}

function layarPita(array $angsuran = []): string
{
    palsukanPita($angsuran);

    return Livewire::actingAs(adminPita())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 13])
        ->html();
}

/** Potongan HTML tepat SEBELUM pitanya — di situlah x-show raknya berada. */
function sebelumPita(string $html): string
{
    $pos = strpos($html, 'dsb-kartu-isi pd-pita');

    expect($pos)->not->toBeFalse();

    return substr($html, max(0, $pos - 300), min(300, $pos));
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

test('pita angsuran hanya ikut tab Uang — bukan tergambar di ketiga tab', function () {
    /*
     | Bukan soal tampilan: tanpa x-show, pita ini tergambar di bawah kartu
     | Peserta DAN di bawah kartu Pemesan, menyela dua layar yang tidak ada
     | hubungannya dengan cicilan. Di situ ia terbaca seperti kartu yang gagal
     | dimuat, karena tidak ada apa pun di sekitarnya yang menjelaskan kenapa
     | soal cicilan muncul di daftar nama.
     |
     | Ragam kartu PENUH-nya sudah benar sejak awal; hanya ragam pitanya yang
     | terlewat — jadi memeriksa "ada x-show di halaman ini" saja lolos hampa.
     | Yang diperiksa raknya sendiri, tepat sebelum pitanya.
     */
    expect(sebelumPita(layarPita()))->toContain('x-show="tab === \'uang\'"');
});

test('ikon dan teksnya satu benda, jadi hanya tombolnya yang boleh turun baris', function () {
    /*
     | Dulu ketiganya anak langsung pita ber-flex-wrap. Di 390px ikonnya turun
     | sendiri ke barisnya: bulatan berwarna menggantung di atas kalimat tanpa
     | apa pun di sebelahnya.
     */
    $html = layarPita();

    expect($html)->toContain('class="pd-pita-utama"');
    expect($html)->toContain('.pd-pita-utama { display: flex; align-items: center; gap: 13px; flex: 1 1 260px; min-width: 0; }');

    // Tombolnya yang ditambat ke kanan, bukan teksnya yang direntangkan.
    expect($html)->toContain('.pd-pita > .dsb-tombol { margin-left: auto; flex-shrink: 0; }');
});

test('pita dipadatkan: catatan setinggi isinya, bukan kartu yang kebetulan hampir kosong', function () {
    /*
     | Padding kartu bawaan clamp(16px, 2.2vw, 22px); untuk isi setinggi dua
     | baris itu menghasilkan kotak ±90px yang tiga perempatnya putih.
     | Terukur sesudah diperbaiki: tinggi kartu 70px, tinggi isi 44px.
     |
     | Yang diperkecil RUANGNYA, bukan hurufnya — kalimatnya tetap harus
     | terbaca admin yang menjelaskannya ke pelanggan lewat telepon.
     */
    expect(layarPita())->toContain('.dsb-kartu-isi.pd-pita { padding: 13px 16px; }');
});

test('alasan penolakan dari Orcha ditampilkan apa adanya', function () {
    // Admin yang harus menjelaskannya ke pelanggan butuh kalimatnya, bukan
    // "tidak boleh" yang tidak bisa diteruskan ke siapa pun.
    $html = layarPita([
        'alasan' => 'Total tagihan Rp 8.000.000 di bawah ambang angsuran (Rp 10.000.000).',
    ]);

    expect($html)->toContain('di bawah ambang angsuran');
    expect($html)->not->toContain('Pesanan ini belum bisa dicicil.');
});

test('tanpa alasan dari Orcha, kalimat cadangannya yang dipakai', function () {
    // Orcha versi lawas, atau cabang yang belum punya kalimatnya: pita kosong
    // tanpa kalimat apa pun lebih buruk daripada kalimat umum.
    expect(layarPita(['alasan' => null]))->toContain('Pesanan ini belum bisa dicicil.');
});

test('yang boleh dicicil mendapat tombolnya, dan batas terminnya disebut', function () {
    $html = layarPita(['boleh_diangsur' => true, 'maks_termin' => 3]);

    expect($html)->toContain('Buat jadwal cicilan');
    expect($html)->toContain('3 kali');
    // "Berikan hanya bila pelanggan memang memintanya" — cicilan menunda uang
    // masuk, jadi ia bukan tawaran yang dibagikan sendiri oleh admin.
    expect($html)->toContain('Berikan hanya bila');
});

test('pesanan lunas tidak menampilkan penolakan apa pun', function () {
    /*
     | Lunas dan belum-memenuhi-syarat sama-sama menghasilkan "tidak boleh",
     | tetapi artinya berlawanan: yang satu belum memenuhi syarat, yang satu
     | sudah selesai. Orcha sengaja mengirim keduanya terpisah supaya layar
     | tidak menampilkan penolakan untuk pesanan yang justru tidak punya
     | masalah apa pun.
     */
    $html = layarPita(['lunas' => true, 'alasan' => 'Pesanan ini sudah lunas — tidak ada sisa tagihan yang bisa diangsur.']);

    expect($html)->not->toContain('dsb-kartu-isi pd-pita');
    expect($html)->not->toContain('Bayar bertahap (angsuran)');
});
