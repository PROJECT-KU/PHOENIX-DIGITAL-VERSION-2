<?php

use App\Livewire\Pages\Admin\Asthana\CutiApproval;
use App\Livewire\Pages\Admin\Cuti\CutiSaya;
use App\Models\EmployeeDetail;
use App\Models\PengajuanCuti;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Cuti\SaldoCuti;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

/**
 * Layar pengajuan karyawan & layar persetujuan admin.
 *
 * Yang dijaga di sini bukan tampilannya, melainkan hal-hal yang membuat sistem
 * cuti berhenti bisa dipercaya: saldo yang bisa dilampaui, pengajuan ganda
 * untuk hari yang sama, keputusan yang bisa ditimpa diam-diam oleh admin
 * kedua, dan data orang lain yang terlihat oleh yang tidak berhak.
 *
 * Nama penolong di berkas ini sengaja berbeda dari CutiSaldoTest: penolong
 * Pest hidup di ruang nama GLOBAL, jadi dua berkas yang memakai nama sama
 * membuat seluruh suite gagal memuat — bukan satu uji yang merah.
 */
function pegawaiLayar(?string $bergabung, string $nama = 'Pemohon Uji'): User
{
    $peran = Role::firstOrCreate(['name' => 'uji-cuti-karyawan'], ['description' => 'uji']);

    $user = User::factory()->create([
        'name' => $nama,
        'status' => 'active',
        'role_id' => $peran->id,
    ]);

    EmployeeDetail::create([
        'user_id' => $user->id,
        'jabatan' => 'Staf',
        'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01',
        'phone' => '081234567890',
        'alamat' => 'Yogyakarta',
        'tanggal_bergabung' => $bergabung,
    ]);

    return $user->fresh();
}

function penyetujuCuti(): User
{
    $peran = Role::firstOrCreate(['name' => 'uji-cuti-admin'], ['description' => 'uji']);

    foreach (['akses_asthana', 'approve_cuti'] as $nama) {
        $izin = Permission::firstOrCreate(
            ['name' => $nama],
            ['display_name' => $nama, 'group' => 'asthana', 'description' => 'uji']
        );

        if (! $peran->permissions()->where('permissions.id', $izin->id)->exists()) {
            $peran->permissions()->attach($izin->id);
        }
    }

    $admin = User::factory()->create([
        'name' => 'Admin Uji',
        'status' => 'active',
        'role_id' => $peran->id,
    ]);

    /*
     | Data karyawan WAJIB diisi, meski admin tidak pernah mengajukan cuti.
     | Lemon punya middleware lama yang mengalihkan pengguna berdata tak
     | lengkap ke /admin/profile — hasilnya 302, bukan 403, dan terbaca
     | seperti masalah izin padahal bukan.
     */
    EmployeeDetail::create([
        'user_id' => $admin->id,
        'jabatan' => 'Admin',
        'nomor_rekening' => '9876543210',
        'tanggal_lahir' => '1990-01-01',
        'phone' => '081200000000',
        'alamat' => 'Yogyakarta',
        'tanggal_bergabung' => '2020-01-01',
    ]);

    return $admin->fresh();
}

/* ------------------------------ PENGAJUAN ---------------------------------- */

test('karyawan bisa mengajukan cuti tahunan dan saldonya langsung tertahan', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');

    Livewire::actingAs($user)->test(CutiSaya::class)
        ->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-11')
        ->set('alasan', 'Pulang kampung')
        ->call('ajukan')
        ->assertHasNoErrors();

    $p = PengajuanCuti::where('user_id', $user->id)->firstOrFail();

    expect($p->status)->toBe('diajukan');
    expect($p->jumlah_hari)->toBe(5);

    // Belum disetujui, tapi sudah menahan saldo — kalau tidak, 12 hari bisa
    // diajukan berkali-kali sebelum satu pun diputuskan.
    expect(SaldoCuti::sisa($user, 2026))->toBe(7);

    Carbon::setTestNow();
});

test('belum genap setahun ditolak meski jenisnya dipaksa dari peramban', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2026-06-01'); // baru 6 bulan

    Livewire::actingAs($user)->test(CutiSaya::class)
        ->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-08')
        ->set('alasan', 'Keperluan keluarga')
        ->call('ajukan')
        ->assertHasErrors('jenis');

    expect(PengajuanCuti::count())->toBe(0);

    Carbon::setTestNow();
});

test('izin tetap bisa diajukan walau masa kerja belum setahun', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2026-06-01');

    Livewire::actingAs($user)->test(CutiSaya::class)
        ->set('jenis', 'duka_serumah')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-07')
        ->set('alasan', 'Anggota keluarga serumah meninggal')
        ->call('ajukan')
        ->assertHasNoErrors();

    expect(PengajuanCuti::count())->toBe(1);

    Carbon::setTestNow();
});

test('melebihi jatah per jenis ditolak', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');

    // Izin menikah jatahnya 3 hari; ini 5 hari kerja.
    Livewire::actingAs($user)->test(CutiSaya::class)
        ->set('jenis', 'menikah')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-11')
        ->set('alasan', 'Menikah')
        ->call('ajukan')
        ->assertHasErrors('tanggal_selesai');

    expect(PengajuanCuti::count())->toBe(0);

    Carbon::setTestNow();
});

test('melebihi sisa saldo tahunan ditolak', function () {
    Carbon::setTestNow('2026-12-01');

    // Hari jadi kerja ke-1 jatuh November 2026 → hak tinggal 2 hari.
    $user = pegawaiLayar('2025-11-10');

    expect(SaldoCuti::hak($user, 2026))->toBe(2);

    Livewire::actingAs($user)->test(CutiSaya::class)
        ->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-11')
        ->set('alasan', 'Liburan')
        ->call('ajukan')
        ->assertHasErrors('tanggal_selesai');

    expect(PengajuanCuti::count())->toBe(0);

    Carbon::setTestNow();
});

test('tanggal yang bertabrakan dengan pengajuan lain ditolak', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');

    PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-09',
        'jumlah_hari' => 3, 'alasan' => 'Sudah ada',
    ]);

    Livewire::actingAs($user)->test(CutiSaya::class)
        ->set('jenis', 'menikah')
        ->set('tanggal_mulai', '2026-12-09')
        ->set('tanggal_selesai', '2026-12-10')
        ->set('alasan', 'Menikah')
        ->call('ajukan')
        ->assertHasErrors('tanggal_mulai');

    expect(PengajuanCuti::count())->toBe(1);

    Carbon::setTestNow();
});

test('jenis yang wajib lampiran ditolak bila lampirannya kosong', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');

    Livewire::actingAs($user)->test(CutiSaya::class)
        ->set('jenis', 'sakit')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-08')
        ->set('alasan', 'Dirawat di rumah sakit')
        ->call('ajukan')
        ->assertHasErrors('lampiran');

    Carbon::setTestNow();
});

test('karyawan hanya melihat pengajuannya sendiri', function () {
    Carbon::setTestNow('2026-12-01');

    $aku = pegawaiLayar('2024-01-01', 'Pemohon Satu');
    $oranglain = pegawaiLayar('2024-01-01', 'Pemohon Dua');

    PengajuanCuti::create([
        'user_id' => $oranglain->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'RAHASIA ORANG LAIN',
    ]);

    Livewire::actingAs($aku)->test(CutiSaya::class)
        ->assertDontSee('RAHASIA ORANG LAIN');

    Carbon::setTestNow();
});

test('pengajuan yang sudah diputuskan tidak bisa dibatalkan pemohonnya', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);
    $p->setujui($admin);

    Livewire::actingAs($user)->test(CutiSaya::class)->call('batalkan', $p->id);

    expect($p->fresh()->status)->toBe('disetujui');

    Carbon::setTestNow();
});

/* ------------------------------ PERSETUJUAN -------------------------------- */

test('layar persetujuan tertutup tanpa izin approve_cuti', function () {
    $user = pegawaiLayar('2024-01-01');

    $this->actingAs($user)->get('/admin/asthana/cuti')->assertForbidden();
});

test('admin ber-izin bisa membuka layar persetujuan', function () {
    $this->actingAs(penyetujuCuti())->get('/admin/asthana/cuti')->assertOk();
});

test('admin menyetujui pengajuan dan jejaknya tercatat', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-11',
        'jumlah_hari' => 5, 'alasan' => 'Pulang kampung',
    ]);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('buka', $p->id)
        ->call('setujui', $p->id)
        ->assertHasNoErrors();

    $p->refresh();

    expect($p->status)->toBe('disetujui');
    expect($p->diputuskan_oleh)->toBe($admin->id);
    expect($p->diputuskan_at)->not->toBeNull();
    expect(SaldoCuti::terpakai($user, 2026))->toBe(5);

    Carbon::setTestNow();
});

test('menolak wajib menyertakan alasan', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('buka', $p->id)
        ->set('catatan', '')
        ->call('tolak', $p->id)
        ->assertHasErrors('catatan');

    expect($p->fresh()->status)->toBe('diajukan');

    Carbon::setTestNow();
});

test('admin kedua tidak bisa menimpa keputusan admin pertama', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);

    // Admin pertama menyetujui lebih dulu — di luar layar yang sedang terbuka.
    $p->setujui($admin, 'Disetujui duluan');

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('buka', $p->id)
        ->set('catatan', 'Bentrok jadwal proyek')
        ->call('tolak', $p->id);

    // Tetap disetujui, catatan pertama utuh.
    $p->refresh();
    expect($p->status)->toBe('disetujui');
    expect($p->catatan_admin)->toBe('Disetujui duluan');

    Carbon::setTestNow();
});

/* --------------------------- SAMBUNGAN KE GAJI ----------------------------- */

/*
 | Borang gaji menarik potongan cuti sendiri.
 |
 | Ini sambungan yang paling mudah putus tanpa bunyi: kalau borangnya berhenti
 | memanggil perhitungannya, gaji tetap tersimpan, totalnya tetap masuk akal,
 | dan tidak ada galat apa pun — hanya karyawan yang sakit panjang dibayar
 | lebih dari yang seharusnya, berbulan-bulan, sampai ada yang mengaudit.
 */
test('borang gaji mengisi sendiri potongan cuti dari cuti yang disetujui', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2020-01-01');
    $admin = penyetujuCuti();

    // Sakit sejak 1 Juli: sepanjang periode gaji Desember (21 Nov–20 Des)
    // cuti sudah berjalan di bulan ke-5/ke-6, yaitu 75% upah.
    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'sakit',
        'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-12-31',
        'jumlah_hari' => 100, 'alasan' => 'Dirawat',
    ]);
    $p->setujui($admin);

    $komponen = Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\Admin\GajiKaryawans\GajiKaryawansForm::class)
        ->set('nama_karyawan', $user->id)
        ->set('periode_bulan', 12)
        ->set('periode_tahun', 2026)
        ->set('gaji_pokok', '5.000.000');

    // Seluruh hari kerja periode ini berupah 75% → potongannya 25%.
    expect((int) preg_replace('/[^0-9]/', '', (string) $komponen->get('potongan_cuti')))
        ->toBe(1_250_000);

    expect($komponen->get('rincianCuti'))->not->toBe([]);

    Carbon::setTestNow();
});

test('tanpa cuti berupah sebagian, potongan cuti tetap nol', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2020-01-01');
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-11',
        'jumlah_hari' => 5, 'alasan' => 'Pulang kampung',
    ]);
    $p->setujui($admin);

    $komponen = Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\Admin\GajiKaryawans\GajiKaryawansForm::class)
        ->set('nama_karyawan', $user->id)
        ->set('periode_bulan', 12)
        ->set('periode_tahun', 2026)
        ->set('gaji_pokok', '5.000.000');

    expect((int) preg_replace('/[^0-9]/', '', (string) $komponen->get('potongan_cuti')))->toBe(0);

    Carbon::setTestNow();
});

test('halaman cuti saya terbuka untuk karyawan biasa, tanpa izin khusus', function () {
    Carbon::setTestNow('2026-12-01');

    // Sengaja TANPA izin apa pun: tiap orang yang bekerja di sini berhak
    // mengajukan cuti untuk dirinya sendiri.
    $this->actingAs(pegawaiLayar('2024-01-01'))
        ->get('/admin/cuti-saya')
        ->assertOk()
        ->assertSee('Cuti &amp; Izin Saya', false)
        ->assertSee('Ajukan Cuti / Izin', false);

    Carbon::setTestNow();
});

test('karyawan belum setahun melihat tanggal kapan cutinya terbit', function () {
    Carbon::setTestNow('2026-12-01');

    // Bergabung 10 Mei 2026 → berhak 10 Mei 2027.
    $this->actingAs(pegawaiLayar('2026-05-10'))
        ->get('/admin/cuti-saya')
        ->assertOk()
        // Bukan sekadar "belum bisa": tanpa tanggalnya, satu-satunya cara
        // mengetahuinya adalah bertanya ke admin.
        ->assertSee('10 Mei 2027');

    Carbon::setTestNow();
});
