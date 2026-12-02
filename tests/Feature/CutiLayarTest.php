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

/* ------------------ PENCATATAN OLEH ADMIN & CABUT KEPUTUSAN ---------------- */

test('admin bisa mencatatkan cuti atas nama karyawan dan langsung disetujui', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');
    $admin = penyetujuCuti();

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('bukaCatatan')
        ->set('catatUser', $user->id)
        ->set('catatJenis', 'sakit')
        ->set('catatMulai', '2026-12-07')
        ->set('catatSelesai', '2026-12-08')
        ->set('catatAlasan', 'Menelepon pagi ini, demam, surat menyusul.')
        ->call('catatkan')
        ->assertHasNoErrors();

    $p = PengajuanCuti::where('user_id', $user->id)->firstOrFail();

    expect($p->status)->toBe('disetujui');
    expect($p->diputuskan_oleh)->toBe($admin->id);
    expect($p->catatan_admin)->toContain('Dicatatkan oleh');

    Carbon::setTestNow();
});

test('pencatatan oleh admin tetap tunduk pada aturan yang sama', function () {
    Carbon::setTestNow('2026-12-01');

    // Baru 6 bulan: cuti tahunan belum boleh, lewat jalur mana pun.
    $user = pegawaiLayar('2026-06-01');
    $admin = penyetujuCuti();

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('bukaCatatan')
        ->set('catatUser', $user->id)
        ->set('catatJenis', 'tahunan')
        ->set('catatMulai', '2026-12-07')
        ->set('catatSelesai', '2026-12-08')
        ->set('catatAlasan', 'Dicatatkan admin')
        ->call('catatkan')
        ->assertHasErrors('catatJenis');

    expect(PengajuanCuti::count())->toBe(0);

    Carbon::setTestNow();
});

test('pencatatan yang menumpuk tanggal dengan cuti lain ditolak', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');
    $admin = penyetujuCuti();

    PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-09',
        'jumlah_hari' => 3, 'alasan' => 'Sudah ada',
    ]);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('bukaCatatan')
        ->set('catatUser', $user->id)
        ->set('catatJenis', 'sakit')
        ->set('catatMulai', '2026-12-08')
        ->set('catatSelesai', '2026-12-10')
        ->set('catatAlasan', 'Dicatatkan admin')
        ->call('catatkan')
        ->assertHasErrors('catatMulai');

    expect(PengajuanCuti::count())->toBe(1);

    Carbon::setTestNow();
});

test('keputusan bisa dicabut dan pengajuannya kembali menunggu', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-11',
        'jumlah_hari' => 5, 'alasan' => 'Pulang kampung',
    ]);
    $p->setujui($admin, 'Silakan');

    expect(SaldoCuti::terpakai($user, 2026))->toBe(5);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('buka', $p->id)
        ->set('catatan', 'Proyek mendadak masuk, mohon digeser')
        ->call('cabutKeputusan', $p->id)
        ->assertHasNoErrors();

    $p->refresh();

    expect($p->status)->toBe('diajukan');
    expect($p->diputuskan_oleh)->toBeNull();
    // Jejak keputusan lama tetap terbaca.
    expect($p->catatan_admin)->toContain('dicabut');

    // Harinya pindah dari "terpakai" ke "menunggu" — sisanya tetap sama.
    expect(SaldoCuti::terpakai($user, 2026))->toBe(0);
    expect(SaldoCuti::tertunda($user, 2026))->toBe(5);
    expect(SaldoCuti::sisa($user, 2026))->toBe(7);

    Carbon::setTestNow();
});

test('cabut keputusan wajib menyertakan alasan', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);
    $p->setujui($admin);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('buka', $p->id)
        ->set('catatan', '')
        ->call('cabutKeputusan', $p->id)
        ->assertHasErrors('catatan');

    expect($p->fresh()->status)->toBe('disetujui');

    Carbon::setTestNow();
});

test('admin melihat siapa lagi yang libur di tanggal bersinggungan', function () {
    Carbon::setTestNow('2026-12-01');

    $budi = pegawaiLayar('2024-01-01', 'Budi');
    $siti = pegawaiLayar('2024-01-01', 'Siti');
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $budi->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-11',
        'jumlah_hari' => 5, 'alasan' => 'Pulang kampung',
    ]);

    PengajuanCuti::create([
        'user_id' => $siti->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-09', 'tanggal_selesai' => '2026-12-10',
        'jumlah_hari' => 2, 'alasan' => 'Urusan keluarga',
    ]);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('buka', $p->id)
        // Namanya muncul; tanpa ini admin menyetujui tanpa tahu.
        ->assertSee('Siti')
        ->assertSee('orang lain');

    Carbon::setTestNow();
});

/* ----------------------------- REKAP & EKSPOR ------------------------------ */

test('rekap saldo menampilkan semua karyawan beserta sisanya', function () {
    Carbon::setTestNow('2026-12-01');

    $budi = pegawaiLayar('2024-01-01', 'Budi Rekap');
    pegawaiLayar('2026-08-01', 'Rina Baru'); // belum genap setahun
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $budi->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-11',
        'jumlah_hari' => 5, 'alasan' => 'Pulang kampung',
    ]);
    $p->setujui($admin);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->set('tampil', 'saldo')
        ->assertSee('Budi Rekap')
        ->assertSee('Rina Baru')
        // "belum berhak" dan "0" dua hal berbeda; yang baru masuk harus
        // terbaca sebagai belum terbit haknya, bukan jatahnya habis.
        ->assertSee('belum berhak');

    Carbon::setTestNow();
});

test('ekspor memulangkan berkas dan mengikuti saringan yang dipakai', function () {
    Carbon::setTestNow('2026-12-01');

    \Maatwebsite\Excel\Facades\Excel::fake();

    $user = pegawaiLayar('2024-01-01', 'Budi Ekspor');
    $admin = penyetujuCuti();

    PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-11',
        'jumlah_hari' => 5, 'alasan' => 'Pulang kampung',
    ]);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->set('status', 'ditolak')
        ->call('unduh');

    \Maatwebsite\Excel\Facades\Excel::assertDownloaded(
        'pengajuan-cuti-'.now()->format('Ymd-Hi').'.xlsx',
        function (\App\Exports\CutiExport $ekspor) {
            // Saringan 'ditolak' sedang aktif, jadi isinya harus KOSONG —
            // ekspor yang mengabaikan saringan akan memulangkan 1 baris.
            return $ekspor->view()->getData()['daftar']->isEmpty();
        }
    );

    Carbon::setTestNow();
});

test('ekspor rekap saldo memakai nama berkas dan bentuk yang benar', function () {
    Carbon::setTestNow('2026-12-01');

    \Maatwebsite\Excel\Facades\Excel::fake();

    pegawaiLayar('2024-01-01', 'Budi Saldo');
    $admin = penyetujuCuti();

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->set('tampil', 'saldo')
        ->set('tahun', 2026)
        ->call('unduh');

    \Maatwebsite\Excel\Facades\Excel::assertDownloaded('rekap-saldo-cuti-2026.xlsx',
        fn (\App\Exports\CutiExport $ekspor) => $ekspor->view()->getData()['baris']->isNotEmpty());

    Carbon::setTestNow();
});

/* ------------------------- KENYAMANAN KARYAWAN ---------------------------- */

test('karyawan bisa mengubah pengajuan yang masih menunggu', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-11',
        'jumlah_hari' => 5, 'alasan' => 'Pulang kampung',
    ]);

    Livewire::actingAs($user)->test(CutiSaya::class)
        ->call('bukaUbah', $p->id)
        ->set('tanggal_mulai', '2026-12-14')
        ->set('tanggal_selesai', '2026-12-16')
        ->set('alasan', 'Digeser karena tiket penuh')
        ->call('ajukan')
        ->assertHasNoErrors();

    $p->refresh();

    expect($p->tanggal_mulai->toDateString())->toBe('2026-12-14');
    expect($p->jumlah_hari)->toBe(3);

    // Tidak boleh jadi dua baris: mengubah bukan mengajukan ulang.
    expect(PengajuanCuti::count())->toBe(1);

    // Dan harinya yang lama harus dilepas, bukan ditahan dua kali.
    expect(SaldoCuti::sisa($user, 2026))->toBe(9);

    Carbon::setTestNow();
});

test('pengajuan yang sudah diputuskan tidak bisa diubah', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);
    $p->setujui($admin);

    Livewire::actingAs($user)->test(CutiSaya::class)
        ->call('bukaUbah', $p->id)
        ->assertSet('ubahId', null);

    Carbon::setTestNow();
});

test('pengingat hangus hanya muncul saat memang ada sisa menjelang akhir tahun', function () {
    $user = pegawaiLayar('2024-01-01');

    Carbon::setTestNow('2026-12-01');
    Livewire::actingAs($user)->test(CutiSaya::class)->assertSee('hangus pada 31 Desember');

    // Pertengahan tahun: tidak ditampilkan, supaya tidak jadi hiasan yang
    // diabaikan justru pada bulan ia paling penting.
    Carbon::setTestNow('2026-05-01');
    Livewire::actingAs($user)->test(CutiSaya::class)->assertDontSee('hangus pada 31 Desember');

    Carbon::setTestNow();
});

/* --------------------------- KENYAMANAN ADMIN ------------------------------ */

test('admin bisa menyetujui beberapa pengajuan sekaligus', function () {
    Carbon::setTestNow('2026-12-01');

    $budi = pegawaiLayar('2024-01-01', 'Budi Massal');
    $siti = pegawaiLayar('2024-01-01', 'Siti Massal');
    $admin = penyetujuCuti();

    $a = PengajuanCuti::create(['user_id' => $budi->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan']);
    $b = PengajuanCuti::create(['user_id' => $siti->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-15',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan']);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->set('terpilih', [$a->id, $b->id])
        ->call('setujuiTerpilih');

    expect($a->fresh()->status)->toBe('disetujui');
    expect($b->fresh()->status)->toBe('disetujui');

    Carbon::setTestNow();
});

test('setujui sekaligus melewati yang sudah diputuskan, tidak menimpanya', function () {
    Carbon::setTestNow('2026-12-01');

    $budi = pegawaiLayar('2024-01-01', 'Budi Lewat');
    $siti = pegawaiLayar('2024-01-01', 'Siti Lewat');
    $admin = penyetujuCuti();

    $a = PengajuanCuti::create(['user_id' => $budi->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan']);
    $b = PengajuanCuti::create(['user_id' => $siti->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-15',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan']);

    // Admin lain sudah menolaknya lebih dulu.
    $b->tolak($admin, 'Bentrok jadwal audit');

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->set('terpilih', [$a->id, $b->id])
        ->call('setujuiTerpilih');

    expect($a->fresh()->status)->toBe('disetujui');
    // Keputusan orang lain TIDAK ditimpa diam-diam.
    expect($b->fresh()->status)->toBe('ditolak');

    Carbon::setTestNow();
});

test('admin bisa menyetujui sambil menggeser tanggalnya', function () {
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
        ->set('geserMulai', '2026-12-14')
        ->set('geserSelesai', '2026-12-16')
        ->call('setujui', $p->id)
        ->assertHasNoErrors();

    $p->refresh();

    expect($p->status)->toBe('disetujui');
    expect($p->tanggal_mulai->toDateString())->toBe('2026-12-14');
    expect($p->jumlah_hari)->toBe(3);

    // Pergeserannya DISEBUT; karyawan harus tahu tanggalnya berubah.
    expect($p->catatan_admin)->toContain('digeser');

    Carbon::setTestNow();
});

test('pergeseran yang melanggar aturan ditolak, pengajuannya tetap menunggu', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');
    $admin = penyetujuCuti();

    // Sudah ada cuti lain di 21–24 Des.
    PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-21', 'tanggal_selesai' => '2026-12-24',
        'jumlah_hari' => 4, 'alasan' => 'Sudah ada',
    ]);

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('buka', $p->id)
        ->set('geserMulai', '2026-12-22')
        ->set('geserSelesai', '2026-12-23')
        ->call('setujui', $p->id)
        ->assertHasErrors('geserMulai');

    $p->refresh();
    expect($p->status)->toBe('diajukan');
    expect($p->tanggal_mulai->toDateString())->toBe('2026-12-07');

    Carbon::setTestNow();
});

/* -------------------- PERSETUJUAN BERJENJANG & AMBIL ALIH ------------------ */

function pegawaiBeratasan(User $atasan, string $nama = 'Anak Buah'): User
{
    $u = pegawaiLayar('2024-01-01', $nama);
    $u->detail->forceFill(['atasan_id' => $atasan->id])->save();

    return $u->fresh();
}

test('pengajuan karyawan beratasan berhenti dulu di atasannya', function () {
    Carbon::setTestNow('2026-12-01');

    $atasan = pegawaiLayar('2020-01-01', 'Pak Atasan');
    $anak = pegawaiBeratasan($atasan);

    Livewire::actingAs($anak)->test(CutiSaya::class)
        ->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-08')
        ->set('alasan', 'Keperluan keluarga')
        ->call('ajukan')
        ->assertHasNoErrors();

    $p = PengajuanCuti::firstOrFail();

    expect($p->tahap)->toBe('atasan');
    expect($p->atasan_id)->toBe($atasan->id);
    expect($p->status)->toBe('diajukan');

    Carbon::setTestNow();
});

test('karyawan tanpa atasan langsung ke HR', function () {
    Carbon::setTestNow('2026-12-01');

    $sendiri = pegawaiLayar('2024-01-01', 'Tanpa Atasan');

    Livewire::actingAs($sendiri)->test(CutiSaya::class)
        ->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-08')
        ->set('alasan', 'Keperluan keluarga')
        ->call('ajukan');

    // Menahannya di tahap yang tidak ada orangnya berarti pengajuannya
    // tidak akan pernah bisa diputuskan siapa pun.
    expect(PengajuanCuti::firstOrFail()->tahap)->toBe('hr');

    Carbon::setTestNow();
});

test('atasan menyetujui lalu pengajuannya pindah ke tahap HR', function () {
    Carbon::setTestNow('2026-12-01');

    $atasan = pegawaiLayar('2020-01-01', 'Pak Atasan');
    $anak = pegawaiBeratasan($atasan);

    $p = PengajuanCuti::create([
        'user_id' => $anak->id, 'atasan_id' => $atasan->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);
    $p->forceFill(['tahap' => 'atasan'])->save();

    Livewire::actingAs($atasan)->test(CutiSaya::class)
        ->set('tab', 'tim')
        ->call('bukaTim', $p->id)
        ->call('setujuiTim', $p->id)
        ->assertHasNoErrors();

    $p->refresh();

    expect($p->tahap)->toBe('hr');
    expect($p->status)->toBe('diajukan');  // belum selesai, baru separuh jalan
    expect($p->atasan_oleh)->toBe($atasan->id);
    expect($p->diambil_alih)->toBeFalse();

    Carbon::setTestNow();
});

test('orang lain tidak bisa memutuskan cuti yang bukan anak buahnya', function () {
    Carbon::setTestNow('2026-12-01');

    $atasan = pegawaiLayar('2020-01-01', 'Pak Atasan');
    $anak = pegawaiBeratasan($atasan);
    $orangLain = pegawaiLayar('2024-01-01', 'Rekan Lain');

    $p = PengajuanCuti::create([
        'user_id' => $anak->id, 'atasan_id' => $atasan->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);
    $p->forceFill(['tahap' => 'atasan'])->save();

    // Id-nya datang dari peramban dan bisa diganti siapa pun.
    Livewire::actingAs($orangLain)->test(CutiSaya::class)->call('setujuiTim', $p->id);

    expect($p->fresh()->tahap)->toBe('atasan');

    Carbon::setTestNow();
});

test('HR tidak bisa menyetujui yang masih menunggu atasan tanpa mengambil alih', function () {
    Carbon::setTestNow('2026-12-01');

    $atasan = pegawaiLayar('2020-01-01', 'Pak Atasan');
    $anak = pegawaiBeratasan($atasan);
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $anak->id, 'atasan_id' => $atasan->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);
    $p->forceFill(['tahap' => 'atasan'])->save();

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('buka', $p->id)
        ->call('setujui', $p->id)
        ->assertHasErrors('catatan');

    expect($p->fresh()->status)->toBe('diajukan');

    Carbon::setTestNow();
});

test('administrator bisa mengambil alih tahap atasan dengan alasan tercatat', function () {
    Carbon::setTestNow('2026-12-01');

    $atasan = pegawaiLayar('2020-01-01', 'Pak Atasan');
    $anak = pegawaiBeratasan($atasan);
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $anak->id, 'atasan_id' => $atasan->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);
    $p->forceFill(['tahap' => 'atasan'])->save();

    $komponen = Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('buka', $p->id)
        ->set('catatan', 'Atasan sedang cuti, berangkat lusa')
        ->call('ambilAlih', $p->id)
        ->assertHasNoErrors();

    $p->refresh();
    expect($p->tahap)->toBe('hr');
    expect($p->diambil_alih)->toBeTrue();

    // Jejaknya wajib ada: "disetujui" yang melompati atasan dan yang tidak
    // adalah dua hal berbeda, dan bedanya harus bisa dijelaskan.
    expect(\App\Models\JejakCuti::where('pengajuan_cuti_id', $p->id)
        ->where('jenis', 'ambil_alih')->exists())->toBeTrue();

    // Sesudah diambil alih, barulah bisa disetujui.
    $komponen->call('setujui', $p->id)->assertHasNoErrors();
    expect($p->fresh()->status)->toBe('disetujui');

    Carbon::setTestNow();
});

test('ambil alih wajib menyertakan alasan', function () {
    Carbon::setTestNow('2026-12-01');

    $atasan = pegawaiLayar('2020-01-01', 'Pak Atasan');
    $anak = pegawaiBeratasan($atasan);
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create([
        'user_id' => $anak->id, 'atasan_id' => $atasan->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);
    $p->forceFill(['tahap' => 'atasan'])->save();

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('buka', $p->id)
        ->set('catatan', '')
        ->call('ambilAlih', $p->id)
        ->assertHasErrors('catatan');

    expect($p->fresh()->diambil_alih)->toBeFalse();

    Carbon::setTestNow();
});

test('setujui massal melewati yang masih tertahan di atasan', function () {
    Carbon::setTestNow('2026-12-01');

    $atasan = pegawaiLayar('2020-01-01', 'Pak Atasan');
    $anak = pegawaiBeratasan($atasan);
    $bebas = pegawaiLayar('2024-01-01', 'Tanpa Atasan');
    $admin = penyetujuCuti();

    $tertahan = PengajuanCuti::create([
        'user_id' => $anak->id, 'atasan_id' => $atasan->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan']);
    $tertahan->forceFill(['tahap' => 'atasan'])->save();

    $siap = PengajuanCuti::create([
        'user_id' => $bebas->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-15',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan']);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->set('terpilih', [$tertahan->id, $siap->id])
        ->call('setujuiTerpilih');

    expect($siap->fresh()->status)->toBe('disetujui');
    // Dilewati, bukan dilompati diam-diam.
    expect($tertahan->fresh()->status)->toBe('diajukan');

    Carbon::setTestNow();
});

test('tolak massal wajib beralasan dan mencatatnya', function () {
    Carbon::setTestNow('2026-12-01');

    $a = pegawaiLayar('2024-01-01', 'Satu');
    $admin = penyetujuCuti();

    $p = PengajuanCuti::create(['user_id' => $a->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan']);

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->set('terpilih', [$p->id])
        ->set('catatanMassal', '')
        ->call('tolakTerpilih')
        ->assertHasErrors('catatanMassal');

    expect($p->fresh()->status)->toBe('diajukan');

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->set('terpilih', [$p->id])
        ->set('catatanMassal', 'Seluruh tim dibutuhkan minggu itu')
        ->call('tolakTerpilih')
        ->assertHasNoErrors();

    expect($p->fresh()->status)->toBe('ditolak');

    Carbon::setTestNow();
});

/* ----------------------------- CUTI BERSAMA -------------------------------- */

test('cuti bersama ditetapkan sekali untuk semua karyawan', function () {
    Carbon::setTestNow('2026-12-01');

    $a = pegawaiLayar('2024-01-01', 'Pegawai Satu');
    $b = pegawaiLayar('2024-01-01', 'Pegawai Dua');
    $admin = penyetujuCuti();

    Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('bukaCutiBersama')
        ->set('bersamaMulai', '2026-12-28')
        ->set('bersamaSelesai', '2026-12-29')
        ->set('bersamaAlasan', 'Cuti bersama akhir tahun')
        ->call('tetapkanCutiBersama')
        ->assertHasNoErrors();

    foreach ([$a, $b] as $orang) {
        $p = PengajuanCuti::where('user_id', $orang->id)->where('jenis', 'bersama')->first();

        expect($p)->not->toBeNull();
        expect($p->status)->toBe('disetujui');
    }

    // Cuti bersama MENGURANGI jatah tahunan — itu bunyi aturannya.
    expect(SaldoCuti::sisa($a, 2026))->toBe(10);

    Carbon::setTestNow();
});

test('cuti bersama melewati yang belum berhak, bukan memaksanya minus', function () {
    Carbon::setTestNow('2026-12-01');

    $lama = pegawaiLayar('2024-01-01', 'Sudah Lama');
    $baru = pegawaiLayar('2026-08-01', 'Baru Masuk'); // belum genap setahun
    $admin = penyetujuCuti();

    $komponen = Livewire::actingAs($admin)->test(CutiApproval::class)
        ->call('bukaCutiBersama')
        ->set('bersamaMulai', '2026-12-28')
        ->set('bersamaSelesai', '2026-12-29')
        ->set('bersamaAlasan', 'Cuti bersama akhir tahun')
        ->call('tetapkanCutiBersama');

    expect(PengajuanCuti::where('user_id', $lama->id)->exists())->toBeTrue();
    expect(PengajuanCuti::where('user_id', $baru->id)->exists())->toBeFalse();

    // Namanya dilaporkan, tidak didiamkan.
    $hasil = $komponen->get('hasilBersama');
    expect(collect($hasil['dilewati'])->filter(fn ($d) => str_contains($d, 'Baru Masuk')))->not->toBeEmpty();

    Carbon::setTestNow();
});

/* ------------------------- PENGINGAT & SAMBUNGAN LAIN ---------------------- */

test('perintah pengingat hangus hanya menyasar yang punya sisa', function () {
    Carbon::setTestNow('2026-11-01');
    \Illuminate\Support\Facades\Notification::fake();

    $punyaSisa = pegawaiLayar('2024-01-01', 'Punya Sisa');
    $belumBerhak = pegawaiLayar('2026-08-01', 'Belum Berhak');

    $this->artisan('cuti:ingatkan-hangus')->assertSuccessful();

    \Illuminate\Support\Facades\Notification::assertSentTo($punyaSisa, \App\Notifications\CutiAkanHangus::class);
    \Illuminate\Support\Facades\Notification::assertNotSentTo($belumBerhak, \App\Notifications\CutiAkanHangus::class);

    Carbon::setTestNow();
});

test('rekap presensi menyebutkan hari cuti yang disetujui', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');
    $admin = penyetujuCuti();

    // Periode gaji Desember 2026 = 21 Nov s/d 20 Des.
    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-11',
        'jumlah_hari' => 5, 'alasan' => 'Pulang kampung',
    ]);
    $p->setujui($admin);

    $rekap = \App\Models\Presensi::rekapPeriodeGaji($user->id, 12, 2026);

    // Tanpa angka ini, hari cuti cuma terlihat sebagai hari yang hilang.
    expect($rekap['hari_cuti'])->toBe(5);

    Carbon::setTestNow();
});

test('sisa cuti tampil di dasbor karyawan', function () {
    Carbon::setTestNow('2026-12-01');

    $user = pegawaiLayar('2024-01-01');

    // Dasbor digerbangi 'view_dashboard' — izin yang memang dipegang tiap
    // karyawan di produksi, tapi tidak otomatis ada di peran uji.
    $izin = Permission::firstOrCreate(['name' => 'view_dashboard'],
        ['display_name' => 'view_dashboard', 'group' => 'uji', 'description' => 'uji']);
    $user->role->permissions()->syncWithoutDetaching([$izin->id]);

    $this->actingAs($user->fresh())
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Sisa Cuti 2026', false);

    Carbon::setTestNow();
});

test('layar cuti memberi label kolom untuk tampilan ponsel', function () {
    // Di bawah 768px tabel berubah jadi kartu dan kepala tabelnya disembunyikan;
    // sel tanpa data-judul tampil sebagai angka telanjang tanpa keterangan.
    foreach ([
        'livewire/pages/admin/cuti/cuti-saya.blade.php',
        'livewire/pages/admin/asthana/cuti-approval.blade.php',
    ] as $berkas) {
        $isi = file_get_contents(resource_path('views/'.$berkas));

        expect(substr_count($isi, 'data-judul='))->toBeGreaterThan(5,
            $berkas.' kekurangan data-judul; di ponsel selnya jadi angka tanpa label.');
    }
});

/* --------------------------- RUPA: IKUT PESANAN TOKO ----------------------- */

test('layar cuti memakai kerangka rupa yang sama dengan Pesanan Toko', function () {
    foreach ([
        'livewire/pages/admin/cuti/cuti-saya.blade.php',
        'livewire/pages/admin/asthana/cuti-approval.blade.php',
    ] as $berkas) {
        $isi = file_get_contents(resource_path('views/'.$berkas));

        // Kartu tab bersama — partial yang sama dipakai Pesanan Toko, Pelamar,
        // dan Lowongan. Tanpa include-nya, kartunya digambar tanpa gaya.
        expect(str_contains($isi, 'partials.kartu-tab-gaya'))->toBeTrue(
            $berkas.' tidak menyertakan kartu-tab-gaya.');

        expect(str_contains($isi, 'pt-kartu-tab'))->toBeTrue(
            $berkas.' tidak memakai kartu tab berangka.');

        expect(str_contains($isi, 'pt-hero-daftar'))->toBeTrue(
            $berkas.' tidak memakai kepala halaman versi daftar.');
    }
});

test('tidak ada dua baris saringan status yang berdampingan', function () {
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/asthana/cuti-approval.blade.php'));

    /*
     | Deret pil lama sempat berdampingan dengan kartu tab baru: dua baris
     | saringan status di layar yang sama, dan tidak ada yang bisa memastikan
     | mana yang sedang berlaku.
     */
    expect(str_contains($isi, 'ct-saring-btn'))->toBeFalse(
        'Deret pil lama masih ada; sudah digantikan kartu tab berangka.');
});

test('saringan memakai petak, bukan kolom yang menyisakan ruang kosong', function () {
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/asthana/cuti-approval.blade.php'));
    $gaya = file_get_contents(resource_path('views/livewire/pages/admin/cuti/partials/cuti-gaya.blade.php'));

    // Versi row/col Bootstrap menyisakan separuh kartu kosong di layar lebar.
    expect(str_contains($isi, 'ct-saring-petak'))->toBeTrue();
    expect(str_contains($gaya, 'grid-template-columns'))->toBeTrue();
});

test('borang pengajuan dua kolom, bukan satu tumpukan berlubang', function () {
    Carbon::setTestNow('2026-12-02');

    $user = pegawaiLayar('2024-01-01');

    $html = Livewire::actingAs($user)->test(CutiSaya::class)
        ->call('bukaFormulir')
        ->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-21')
        ->set('tanggal_selesai', '2026-12-24')
        ->html();

    /*
     | Versi sebelumnya menaruh kotak aturan di kolom kiri di bawah "Jenis",
     | dan seluruh separuh kanan di sebelahnya kosong di tiap layar lebar.
     | Sekarang kiri berisi yang DIISI, kanan berisi yang DIBACA.
     */
    expect($html)->toContain('ct-borang');
    expect($html)->toContain('ct-rel');

    // Aturan jenis terpilih dirangkum jadi chip, bukan paragraf menganggur.
    expect($html)->toContain('Maks 12 hari');
    expect($html)->toContain('Hari kerja');
    expect($html)->toContain('Memotong jatah tahunan');

    // Perhitungan hidup: 21–24 Des 2026 = Sen–Kam, 4 hari kerja.
    expect($html)->toContain('ct-rel-angka');
    expect($html)->toContain('>4<');

    Carbon::setTestNow();
});

test('borang tidak lagi memakai kolom bootstrap yang menyisakan lubang', function () {
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/cuti/cuti-saya.blade.php'));

    // col-lg-6 pada medan tunggal adalah pola yang menyisakan separuh kartu
    // kosong — itu yang baru saja dibongkar; jangan kembali.
    expect(str_contains($isi, 'col-12 col-lg-6'))->toBeFalse(
        'Borang kembali memakai kolom Bootstrap; pakai petak .ct-borang / .ct-tanggal.');
});

/* ------------------- PEMBACAAN JUMLAH HARI SAAT MENGETIK ------------------- */

test('jumlah hari terbaca begitu kedua tanggal diisi', function () {
    Carbon::setTestNow('2026-12-02');

    $user = pegawaiLayar('2024-01-01');

    $komponen = Livewire::actingAs($user)->test(CutiSaya::class)->call('bukaFormulir');

    // Sebelum diisi: penanda tetap ada, supaya pemohon tahu angkanya akan
    // muncul di situ — bukan layar kosong yang terbaca seperti tidak jalan.
    $komponen->assertSee('jumlah harinya langsung terbaca');

    // Sen 21 s/d Kam 24 Desember 2026 = 4 hari kerja.
    $komponen->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-21')
        ->set('tanggal_selesai', '2026-12-24')
        ->assertSee('ct-baca-angka', false)
        ->assertSee('21 Des – 24 Des 2026');

    expect($komponen->get('rentangBaca')['hari'] ?? null)->toBeNull();
    expect($komponen->instance()->bacaRentang()['hari'])->toBe(4);
    expect($komponen->instance()->bacaRentang()['keadaan'])->toBe('terbaca');

    Carbon::setTestNow();
});

test('tanggal terbalik dikatakan, bukan didiamkan', function () {
    Carbon::setTestNow('2026-12-02');

    $user = pegawaiLayar('2024-01-01');

    Livewire::actingAs($user)->test(CutiSaya::class)
        ->call('bukaFormulir')
        ->set('tanggal_mulai', '2026-12-24')
        ->set('tanggal_selesai', '2026-12-21')
        ->assertSee('Tanggal selesai mendahului tanggal mulai');

    Carbon::setTestNow();
});

test('rentang yang seluruhnya akhir pekan menjawab nol, bukan diam', function () {
    Carbon::setTestNow('2026-12-02');

    $user = pegawaiLayar('2024-01-01');

    // Sab 5 & Min 6 Desember 2026 — tidak ada hari kerja di dalamnya.
    $komponen = Livewire::actingAs($user)->test(CutiSaya::class)
        ->call('bukaFormulir')
        ->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-05')
        ->set('tanggal_selesai', '2026-12-06');

    // 0 hari pada rentang yang sah adalah JAWABAN, bukan ketiadaan jawaban.
    expect($komponen->instance()->bacaRentang()['keadaan'])->toBe('nol');
    $komponen->assertSee('jatuh di akhir pekan atau tanggal merah');

    Carbon::setTestNow();
});

test('pembacaan memperingatkan bila melebihi jatah atau sisa', function () {
    Carbon::setTestNow('2026-12-02');

    // Hari jadi kerja ke-1 jatuh November 2026 → hak tinggal 2 hari.
    $user = pegawaiLayar('2025-11-10');

    Livewire::actingAs($user)->test(CutiSaya::class)
        ->call('bukaFormulir')
        ->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-21')
        ->set('tanggal_selesai', '2026-12-24')
        // Diberitahu SEBELUM dikirim, bukan sesudah ditolak.
        ->assertSee('Sisa cuti Anda tinggal 2 hari');

    Carbon::setTestNow();
});

test('isian tanggal punya pemicu change untuk peramban yang tidak menembakkan input', function () {
    $isi = file_get_contents(resource_path('views/livewire/pages/admin/cuti/cuti-saya.blade.php'));

    /*
     | Livewire menyimak 'input'. <input type="date"> di Safari tidak selalu
     | menembakkannya saat tanggal dipilih lewat pemilih bawaan — akibatnya
     | jumlah hari tidak pernah terbaca sampai pemohon mengklik ke tempat lain.
     */
    expect(substr_count($isi, 'x-on:change="$wire.$refresh()"'))->toBe(2);
});

test('menu bilah samping cuti memakai penanda aktif yang sama dengan menu lain', function () {
    $isi = file_get_contents(resource_path('views/livewire/layout/sidebar.blade.php'));

    /*
     | Menu tanpa submenu menandai keadaan aktifnya lewat `active` di <li> saja;
     | temanya yang mengecat pil hijau berteks putih. `text-primary` hanya untuk
     | INDUK SUBMENU, yang tidak pernah mendapat pil itu — memakainya di menu
     | biasa menghasilkan teks ungu gelap di atas latar hijau, nyaris tidak
     | terbaca. Pernah terjadi pada menu Cuti & Izin Saya.
     */
    // Hanya blok <li> menu cuti. Jendela yang lebih lebar ikut menangkap
    // text-primary milik menu Presensi di sebelahnya — dan ujinya merah
    // karena tetangganya, bukan karena menu ini.
    $mulai = strrpos(substr($isi, 0, strpos($isi, 'admin.cuti.saya')), '<li class="sidebar-item');
    $blok = substr($isi, $mulai, strpos($isi, '</li>', $mulai) - $mulai);

    expect(str_contains($blok, 'admin.cuti.'))->toBeTrue('Blok menu cuti tidak ketemu.');
    expect(str_contains($blok, 'text-primary'))->toBeFalse(
        'Menu Cuti & Izin memakai text-primary; itu hanya untuk induk submenu.');
});

/* ------------- JENIS YANG BELUM JADI HAK TIDAK BISA DIAJUKAN --------------- */

/**
 * Tombol kirim MATI?
 *
 * Diperiksa pada TAG tombolnya saja, bukan di seluruh halaman: tombol itu juga
 * membawa wire:loading.attr="disabled", dan pencarian kata "disabled" apa adanya
 * selalu cocok — ujinya lalu hijau/merah tanpa ada hubungannya dengan keadaan
 * yang diuji.
 */
function tombolKirimMati(string $html): bool
{
    $posisi = strpos($html, 'type="submit"');

    if ($posisi === false) {
        return false;
    }

    $mulai = strrpos(substr($html, 0, $posisi), '<button');
    $tag = substr($html, $mulai, strpos($html, '>', $posisi) - $mulai);

    /*
     | Isi nilai atribut DIBUANG lebih dulu. @disabled() mencetak kata
     | `disabled` telanjang, sementara tombol ini selalu membawa
     | wire:loading.attr="disabled" — mencari katanya apa adanya berarti
     | selalu cocok, dan ujinya hijau/merah tanpa ada hubungannya dengan
     | keadaan yang diuji.
     */
    $tanpaNilai = preg_replace('/="[^"]*"/', '=""', $tag);

    return (bool) preg_match('/\sdisabled(\s|$)/i', $tanpaNilai);
}

test('karyawan baru membuka borang dengan jenis yang memang boleh, bukan cuti tahunan', function () {
    Carbon::setTestNow('2026-12-02');

    // Baru 6 bulan: cuti tahunan belum jadi haknya.
    $baru = pegawaiLayar('2026-06-01', 'Baru Masuk');

    $komponen = Livewire::actingAs($baru)->test(CutiSaya::class)->call('bukaFormulir');

    /*
     | Bawaan lama selalu 'tahunan' — satu-satunya jenis yang PASTI ditolak
     | untuk karyawan baru. Ia mengisi seluruh borang lalu ditolak.
     */
    expect($komponen->get('jenis'))->not->toBe('tahunan');
    expect($komponen->instance()->izinJenis()[$komponen->get('jenis')]['boleh'])->toBeTrue();

    Carbon::setTestNow();
});

test('jenis yang belum jadi hak dimatikan di daftar pilihan', function () {
    Carbon::setTestNow('2026-12-02');

    $baru = pegawaiLayar('2026-06-01', 'Baru Masuk');

    $html = Livewire::actingAs($baru)->test(CutiSaya::class)->call('bukaFormulir')->html();

    // Dimatikan DAN diberi keterangan di labelnya — pudar saja tidak cukup.
    expect($html)->toContain('belum bisa');
    expect(preg_match('/<option[^>]*value="tahunan"[^>]*disabled/i', $html))->toBe(1);

    // Izin tidak bersyarat masa kerja: tetap bisa dipilih.
    expect(preg_match('/<option[^>]*value="sakit"[^>]*disabled/i', $html))->toBe(0);

    Carbon::setTestNow();
});

test('tombol kirim mati saat jenisnya belum jadi hak', function () {
    Carbon::setTestNow('2026-12-02');

    $baru = pegawaiLayar('2026-06-01', 'Baru Masuk');

    $html = Livewire::actingAs($baru)->test(CutiSaya::class)
        ->call('bukaFormulir')
        // Dipaksa dari peramban — nilai <select> bisa diubah siapa pun.
        ->set('jenis', 'tahunan')
        ->html();

    expect(tombolKirimMati($html))->toBeTrue();
    expect($html)->toContain('Belum bisa diajukan');
    expect($html)->toContain('belum genap 1 tahun');

    Carbon::setTestNow();
});

test('karyawan yang sudah berhak tetap bisa mengirim seperti biasa', function () {
    Carbon::setTestNow('2026-12-02');

    $lama = pegawaiLayar('2024-01-01', 'Sudah Lama');

    $html = Livewire::actingAs($lama)->test(CutiSaya::class)
        ->call('bukaFormulir')
        ->set('jenis', 'tahunan')
        ->html();

    // Tidak boleh ada tombol submit yang mati bagi yang memang berhak.
    expect(tombolKirimMati($html))->toBeFalse();
    expect($html)->not->toContain('Belum bisa diajukan');

    Carbon::setTestNow();
});

test('penjagaan di server tetap ada walau tombolnya dipaksa dari peramban', function () {
    Carbon::setTestNow('2026-12-02');

    $baru = pegawaiLayar('2026-06-01', 'Baru Masuk');

    // Tombol dimatikan hanya di layar; permintaannya tetap bisa dikirim
    // langsung. Penjagaan sebenarnya ada di PeriksaPengajuan.
    Livewire::actingAs($baru)->test(CutiSaya::class)
        ->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-08')
        ->set('alasan', 'Memaksa dari peramban')
        ->call('ajukan')
        ->assertHasErrors('jenis');

    expect(PengajuanCuti::count())->toBe(0);

    Carbon::setTestNow();
});

test('cuti besar ikut dimatikan sebelum masa kerja lima tahun', function () {
    Carbon::setTestNow('2026-12-02');

    $empatTahun = pegawaiLayar('2022-06-01', 'Empat Tahun');

    $izin = Livewire::actingAs($empatTahun)->test(CutiSaya::class)->instance()->izinJenis();

    expect($izin['tahunan']['boleh'])->toBeTrue();
    expect($izin['besar']['boleh'])->toBeFalse();
    expect($izin['besar']['alasan'])->toContain('5 tahun');

    Carbon::setTestNow();
});
