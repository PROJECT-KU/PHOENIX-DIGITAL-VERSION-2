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
        ->set('lampiran', [UploadedFile::fake()->create('surat-dokter.pdf', 50, 'application/pdf')])
        ->call('ajukan')
        ->assertHasNoErrors();

    $p = PengajuanCuti::firstOrFail();
    $l = $p->lampiran()->firstOrFail();

    expect($l->nama_asli)->toBe('surat-dokter.pdf');
    Storage::disk('local')->assertExists($l->jalur);

    // Yang paling penting: TIDAK boleh ada di cakram public.
    Storage::disk('public')->assertMissing($l->jalur);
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

/* ------------------------- LAMPIRAN LEBIH DARI SATU ------------------------ */

test('beberapa berkas sekaligus tersimpan semua, bukan saling menimpa', function () {
    Storage::fake('local');

    $user = pegawaiLampiran('Pemohon Banyak Berkas');

    Livewire::actingAs($user)->test(\App\Livewire\Pages\Admin\Cuti\CutiSaya::class)
        ->set('jenis', 'sakit')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-08')
        ->set('alasan', 'Dirawat di rumah sakit')
        ->set('lampiran', [
            UploadedFile::fake()->create('surat-dokter.pdf', 50, 'application/pdf'),
            UploadedFile::fake()->create('hasil-lab.pdf', 60, 'application/pdf'),
            UploadedFile::fake()->image('resep.jpg'),
        ])
        ->call('ajukan')
        ->assertHasNoErrors();

    $p = PengajuanCuti::firstOrFail();

    // Sebelumnya berkas kedua MENGGANTIKAN yang pertama tanpa galat apa pun.
    expect($p->lampiran)->toHaveCount(3);
    expect($p->lampiran->pluck('nama_asli')->all())
        ->toBe(['surat-dokter.pdf', 'hasil-lab.pdf', 'resep.jpg']);

    foreach ($p->lampiran as $l) {
        Storage::disk('local')->assertExists($l->jalur);
    }
});

test('lebih dari batas berkas ditolak', function () {
    Storage::fake('local');

    $user = pegawaiLampiran('Pemohon Kebanyakan');

    $berkas = [];
    for ($i = 0; $i < 6; $i++) {
        $berkas[] = UploadedFile::fake()->create('berkas-'.$i.'.pdf', 20, 'application/pdf');
    }

    Livewire::actingAs($user)->test(\App\Livewire\Pages\Admin\Cuti\CutiSaya::class)
        ->set('jenis', 'sakit')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-08')
        ->set('alasan', 'Dirawat di rumah sakit')
        ->set('lampiran', $berkas)
        ->call('ajukan')
        ->assertHasErrors('lampiran');

    expect(PengajuanCuti::count())->toBe(0);
});

test('satu berkas kebesaran menolak borangnya, bukan lolos diam-diam', function () {
    Storage::fake('local');

    $user = pegawaiLampiran('Pemohon Berkas Besar');

    Livewire::actingAs($user)->test(\App\Livewire\Pages\Admin\Cuti\CutiSaya::class)
        ->set('jenis', 'sakit')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-08')
        ->set('alasan', 'Dirawat di rumah sakit')
        ->set('lampiran', [
            UploadedFile::fake()->create('kecil.pdf', 50, 'application/pdf'),
            // 3 MB — di atas batas 2 MB.
            UploadedFile::fake()->create('besar.pdf', 3072, 'application/pdf'),
        ])
        ->call('ajukan')
        // Tanpa aturan 'lampiran.*', Laravel memeriksa seluruh senarai sebagai
        // satu berkas dan berkas kedua yang kebesaran tidak pernah ditolak.
        ->assertHasErrors('lampiran.1');

    expect(PengajuanCuti::count())->toBe(0);
});

test('tiap berkas punya alamatnya sendiri dan tetap dijaga haknya', function () {
    Storage::fake('local');

    $pemilik = pegawaiLampiran('Pemilik Berkas');
    $orangLain = pegawaiLampiran('Rekan Kerja');

    $p = PengajuanCuti::create([
        'user_id' => $pemilik->id, 'jenis' => 'sakit',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Sakit',
    ]);

    $l = $p->lampiran()->create([
        'jalur' => 'cuti/lab.pdf', 'nama_asli' => 'hasil-lab.pdf',
        'ukuran' => 1024, 'mime' => 'application/pdf',
    ]);

    Storage::disk('local')->put('cuti/lab.pdf', 'isi');

    $this->actingAs($pemilik)->get(route('admin.cuti.berkas', $l))->assertOk();

    // Haknya diperiksa lewat PENGAJUANNYA, bukan lewat id lampirannya.
    $this->actingAs($orangLain)->get(route('admin.cuti.berkas', $l))->assertForbidden();

    $admin = pegawaiLampiran('Admin HR', ['akses_asthana', 'approve_cuti']);
    $this->actingAs($admin)->get(route('admin.cuti.berkas', $l))->assertOk();
});

test('pemohon bisa menghapus lampirannya selama belum diputuskan', function () {
    Storage::fake('local');

    $user = pegawaiLampiran('Pemilik Berkas');

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'sakit',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Sakit',
    ]);

    $l = $p->lampiran()->create([
        'jalur' => 'cuti/lab.pdf', 'nama_asli' => 'hasil-lab.pdf',
        'ukuran' => 1024, 'mime' => 'application/pdf',
    ]);
    Storage::disk('local')->put('cuti/lab.pdf', 'isi');

    Livewire::actingAs($user)->test(\App\Livewire\Pages\Admin\Cuti\CutiSaya::class)
        ->call('hapusLampiran', $l->id);

    expect($p->fresh()->lampiran)->toHaveCount(0);
    Storage::disk('local')->assertMissing('cuti/lab.pdf');
});

test('lampiran pengajuan yang sudah diputuskan tidak bisa dihapus pemohonnya', function () {
    Storage::fake('local');

    $user = pegawaiLampiran('Pemilik Berkas');
    $admin = pegawaiLampiran('Admin HR', ['akses_asthana', 'approve_cuti']);

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'sakit',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Sakit',
    ]);
    $l = $p->lampiran()->create([
        'jalur' => 'cuti/lab.pdf', 'nama_asli' => 'hasil-lab.pdf',
        'ukuran' => 1024, 'mime' => 'application/pdf',
    ]);
    $p->setujui($admin);

    Livewire::actingAs($user)->test(\App\Livewire\Pages\Admin\Cuti\CutiSaya::class)
        ->call('hapusLampiran', $l->id);

    // Berkas yang sudah jadi dasar keputusan tidak boleh dicabut pemohonnya.
    expect($p->fresh()->lampiran)->toHaveCount(1);
});

test('lampiran lama di kolom tunggal tetap terbaca', function () {
    $user = pegawaiLampiran('Pemohon Lama');

    $p = PengajuanCuti::create([
        'user_id' => $user->id, 'jenis' => 'sakit',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Sakit',
        'lampiran_path' => 'cuti/lama.pdf',
    ]);

    // Pengajuan sebelum lampiran bisa lebih dari satu harus tetap terbaca;
    // tanpa penggabungan ini berkas lama hilang dari layar meski masih ada.
    expect($p->punyaLampiran())->toBeTrue();
    expect($p->daftarLampiran())->toHaveCount(1);
    expect($p->daftarLampiran()->first()['id'])->toBeNull();
});
