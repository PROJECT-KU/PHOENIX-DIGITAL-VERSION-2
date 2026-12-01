<?php

use App\Models\EmployeeDetail;
use App\Models\PengajuanCuti;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\KeputusanCuti;
use App\Notifications\PengajuanCutiBaru;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/**
 * Kabar dua arah.
 *
 * Sebelum ada ini, satu-satunya penanda pengajuan baru adalah lencana kecil di
 * bilah samping — hanya terlihat kalau admin kebetulan masuk DAN kebetulan
 * melihat ke sana. Dan karyawan tidak punya cara tahu keputusannya selain
 * membuka halamannya berulang kali, atau bertanya lewat WhatsApp; justru
 * percakapan itu yang ingin dihapus fitur ini.
 */
function orangNotif(string $nama, array $izin = []): User
{
    $peran = Role::firstOrCreate(['name' => 'uji-notif-'.md5(implode(',', $izin))], ['description' => 'uji']);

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

test('pengajuan baru mengabari penyetuju, bukan pemohonnya sendiri', function () {
    Carbon::setTestNow('2026-12-01');
    Notification::fake();

    $pemohon = orangNotif('Pemohon');
    $admin = orangNotif('Penyetuju', ['akses_asthana', 'approve_cuti']);

    Livewire::actingAs($pemohon)->test(\App\Livewire\Pages\Admin\Cuti\CutiSaya::class)
        ->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-08')
        ->set('alasan', 'Keperluan keluarga')
        ->call('ajukan')
        ->assertHasNoErrors();

    Notification::assertSentTo($admin, PengajuanCutiBaru::class);

    // Pemohon tidak perlu dikabari soal pengajuannya sendiri.
    Notification::assertNotSentTo($pemohon, PengajuanCutiBaru::class);

    Carbon::setTestNow();
});

test('karyawan tanpa izin menyetujui tidak ikut dikabari', function () {
    Carbon::setTestNow('2026-12-01');
    Notification::fake();

    $pemohon = orangNotif('Pemohon');
    $rekan = orangNotif('Rekan Biasa');

    Livewire::actingAs($pemohon)->test(\App\Livewire\Pages\Admin\Cuti\CutiSaya::class)
        ->set('jenis', 'tahunan')
        ->set('tanggal_mulai', '2026-12-07')
        ->set('tanggal_selesai', '2026-12-08')
        ->set('alasan', 'Keperluan keluarga')
        ->call('ajukan');

    Notification::assertNotSentTo($rekan, PengajuanCutiBaru::class);

    Carbon::setTestNow();
});

test('persetujuan mengabari pemohon', function () {
    Carbon::setTestNow('2026-12-01');
    Notification::fake();

    $pemohon = orangNotif('Pemohon');
    $admin = orangNotif('Penyetuju', ['akses_asthana', 'approve_cuti']);

    $p = PengajuanCuti::create([
        'user_id' => $pemohon->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);

    $p->setujui($admin, 'Selamat berlibur');

    Notification::assertSentTo($pemohon, KeputusanCuti::class);

    Carbon::setTestNow();
});

test('penolakan membawa alasannya, bukan sekadar kata ditolak', function () {
    Carbon::setTestNow('2026-12-01');
    Notification::fake();

    $pemohon = orangNotif('Pemohon');
    $admin = orangNotif('Penyetuju', ['akses_asthana', 'approve_cuti']);

    $p = PengajuanCuti::create([
        'user_id' => $pemohon->id, 'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-07', 'tanggal_selesai' => '2026-12-08',
        'jumlah_hari' => 2, 'alasan' => 'Keperluan',
    ]);

    $p->tolak($admin, 'Bentrok dengan jadwal audit');

    Notification::assertSentTo($pemohon, KeputusanCuti::class, function (KeputusanCuti $n) use ($pemohon) {
        $isi = $n->toArray($pemohon);

        // Kabar "ditolak" tanpa sebabnya hanya memindahkan pertanyaannya.
        return str_contains($isi['body'], 'Bentrok dengan jadwal audit');
    });

    Carbon::setTestNow();
});
