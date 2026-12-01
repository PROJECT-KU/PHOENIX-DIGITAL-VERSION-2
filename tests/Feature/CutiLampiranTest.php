<?php

use App\Models\EmployeeDetail;
use App\Models\PengajuanCuti;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * Lampiran pengajuan cuti — surat dokter.
 *
 * Ini DATA KESEHATAN. Versi pertama fitur cuti menyimpannya di cakram 'public'
 * dan menampilkannya lewat Storage::url(), yang berarti siapa pun yang tahu
 * URL-nya bisa mengunduhnya tanpa login, selamanya — kesalahan yang persis
 * sama dengan yang dulu memaksa CV pelamar dan bukti bayar dipindahkan ke
 * BerkasPrivatController.
 *
 * Yang dijaga di sini tiga hal, dan ketiganya diam saat jebol:
 * berkasnya tidak boleh ada di folder yang disajikan peladen web, hanya
 * pemilik dan pemegang 'approve_cuti' yang boleh mengambilnya, dan tamu
 * sama sekali tidak.
 */
function pegawaiLampiran(string $nama, array $izin = []): User
{
    $peran = Role::firstOrCreate(['name' => 'uji-lampiran-'.md5(implode(',', $izin))], ['description' => 'uji']);

    foreach ($izin as $n) {
        $i = Permission::firstOrCreate(['name' => $n], ['display_name' => $n, 'group' => 'asthana', 'description' => 'uji']);
        $peran->permissions()->syncWithoutDetaching([$i->id]);
    }

    $u = User::factory()->create(['name' => $nama, 'status' => 'active', 'role_id' => $peran->id]);

    EmployeeDetail::create([
        'user_id' => $u->id, 'jabatan' => 'Staf', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
        'tanggal_bergabung' => '2022-01-01',
    ]);

    return $u->fresh();
}

test('surat dokter disimpan di cakram privat, bukan folder yang disajikan web', function () {
    Storage::fake('local');
    Storage::fake('public');

    $user = pegawaiLampiran('Pemohon Lampiran');

    Livewire::actingAs($user)->test(\App\Livewire\Pages\Admin\Cuti\CutiSaya::class)
        ->set('jenis', 'sakit')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-08')
        ->set('alasan', 'Dirawat di rumah sakit')
        ->set('lampiran', UploadedFile::fake()->create('surat-dokter.pdf', 50, 'application/pdf'))
        ->call('ajukan')
        ->assertHasNoErrors();

    $p = PengajuanCuti::firstOrFail();

    expect($p->lampiran_path)->not->toBeNull();
    Storage::disk('local')->assertExists($p->lampiran_path);

    // Yang paling penting: TIDAK boleh ada di cakram public.
    Storage::disk('public')->assertMissing($p->lampiran_path);
});

test('pemiliknya sendiri boleh membuka lampirannya', function () {
    Storage::fake('local');

    $user = pegawaiLampiran('Pemilik Berkas');
    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'sakit',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Sakit',
        'lampiran_path' => 'cuti/surat.pdf',
    ]);

    Storage::disk('local')->put('cuti/surat.pdf', 'isi berkas');

    $this->actingAs($user)->get(route('admin.cuti.lampiran', $p))->assertOk();
});

test('karyawan lain TIDAK boleh membuka surat dokter orang', function () {
    Storage::fake('local');

    $pemilik = pegawaiLampiran('Pemilik Berkas');
    $orangLain = pegawaiLampiran('Rekan Kerja');

    $p = PengajuanCuti::create([
        'user_id' => $pemilik->id, 'jenis' => 'sakit',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Sakit',
        'lampiran_path' => 'cuti/surat.pdf',
    ]);

    Storage::disk('local')->put('cuti/surat.pdf', 'isi berkas');

    $this->actingAs($orangLain)->get(route('admin.cuti.lampiran', $p))->assertForbidden();
});

test('pemegang approve_cuti boleh membukanya', function () {
    Storage::fake('local');

    $pemilik = pegawaiLampiran('Pemilik Berkas');
    $admin = pegawaiLampiran('Admin HR', ['akses_asthana', 'approve_cuti']);

    $p = PengajuanCuti::create([
        'user_id' => $pemilik->id, 'jenis' => 'sakit',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Sakit',
        'lampiran_path' => 'cuti/surat.pdf',
    ]);

    Storage::disk('local')->put('cuti/surat.pdf', 'isi berkas');

    $this->actingAs($admin)->get(route('admin.cuti.lampiran', $p))->assertOk();
});

test('tamu tidak bisa menyentuh lampiran sama sekali', function () {
    $pemilik = pegawaiLampiran('Pemilik Berkas');

    $p = PengajuanCuti::create([
        'user_id' => $pemilik->id, 'jenis' => 'sakit',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Sakit',
        'lampiran_path' => 'cuti/surat.pdf',
    ]);

    $this->get(route('admin.cuti.lampiran', $p))->assertRedirect(route('login'));
});

test('tidak ada layar cuti yang membocorkan alamat cakram public', function () {
    foreach ([
        'livewire/pages/admin/cuti/cuti-saya.blade.php',
        'livewire/pages/admin/asthana/cuti-approval.blade.php',
    ] as $berkas) {
        $isi = file_get_contents(resource_path('views/'.$berkas));

        // Storage::url() di layar cuti berarti berkasnya kembali disajikan
        // tanpa pemeriksaan hak — cacat yang tidak memunculkan galat apa pun.
        expect(str_contains($isi, 'Storage::url('))->toBeFalse(
            $berkas.' memakai Storage::url(); lampiran harus lewat route admin.cuti.lampiran.');
    }
});
