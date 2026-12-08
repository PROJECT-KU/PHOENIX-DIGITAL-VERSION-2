<?php

use App\Livewire\Pages\Admin\Kegiatan\KegiatanKalender;
use App\Models\EmployeeDetail;
use App\Models\Kegiatan;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

/**
 * Rapat orang lain: terlihat ADA, tidak terbaca ISINYA.
 *
 * Dua hal yang mudah dikira satu. Bahwa jam 09.00 hari Rabu sudah terpakai
 * adalah informasi tim — tanpanya divisi lain menjadwalkan acara yang
 * bertabrakan, dan itu justru alasan kalender ini dibuat. Tetapi apa yang
 * dibicarakan, oleh siapa, dan DI TAUTAN MANA adalah urusan pesertanya.
 *
 * Yang paling berbahaya dari ketiganya 'lokasi': rapat daring menaruh tautan
 * Google Meet di situ. Selama kalender menampilkannya apa adanya, siapa pun
 * pemegang view_kegiatan — termasuk seluruh peran 'karyawan' — bisa
 * menyalinnya dan masuk ke rapat yang tidak pernah mengundangnya, tanpa
 * meninggalkan jejak apa pun di sistem ini.
 */
function orangTutup(array $izin, string $nama = 'Karyawan Uji', ?string $namaPeran = null): User
{
    // $namaPeran dipasang persis bila diminta: aturan "lihat rincian siapa pun"
    // dipatok pada NAMA peran ('administrator'), jadi uji yang memakai nama
    // peran acak tidak bisa membedakan 'administrator' dari 'Admin'.
    $peran = Role::create([
        'name' => $namaPeran ?? 'uji-tutup-'.uniqid(),
        'description' => 'Peran uji kegiatan tertutup',
    ]);

    foreach ($izin as $satu) {
        $p = Permission::firstOrCreate(
            ['name' => $satu],
            ['display_name' => $satu, 'group' => 'kegiatan', 'description' => 'uji']
        );
        $peran->permissions()->attach($p->id);
    }

    $user = User::factory()->create(['role_id' => $peran->id, 'name' => $nama]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

/** Satu rapat daring lengkap dengan tautan Meet, catatan, dan pesertanya. */
function rapatTutupUji(User $pembuat, array $peserta = []): Kegiatan
{
    $k = Kegiatan::create([
        'judul' => 'Briefing Tim Content',
        'jenis' => 'rapat',
        'mulai' => Carbon::parse('2026-12-09 09:00'),
        'selesai' => Carbon::parse('2026-12-09 11:00'),
        'seharian' => false,
        'lokasi' => 'gmeet : https://meet.google.com/oup-qjey-nfn',
        'deskripsi' => 'brefing tim content dengan lead masing-masing',
        'dibuat_oleh' => $pembuat->id,
    ]);

    $k->peserta()->sync(collect($peserta)->pluck('id')->all());

    return $k->fresh();
}

/** Kegiatan pada tanggal rapat itu, sebagaimana diserahkan ke layar. */
function kegiatanTutupTergambar($halaman): \Illuminate\Support\Collection
{
    return collect($halaman->viewData('daftarKegiatanTerpilih'));
}

beforeEach(function () {
    Carbon::setTestNow('2026-12-08 08:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

it('karyawan yang tidak diundang tidak pernah menerima tautan Meet-nya', function () {
    /*
     | Inti seluruh berkas ini. Diperiksa pada HTML yang benar-benar terkirim,
     | bukan pada objeknya: tautan yang sudah dibuang dari model tetapi masih
     | tercetak di atribut title atau di data-* sama saja dengan tidak dibuang.
     */
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan', 'edit_kegiatan'], 'Aulia');
    $undangan = orangTutup(['view_kegiatan'], 'Annisa Fauzia');

    rapatTutupUji($pembuat, [$undangan]);

    Livewire::actingAs(orangTutup(['view_kegiatan'], 'Orang Lain'))
        ->test(KegiatanKalender::class)
        ->call('pilihTanggal', '2026-12-09')
        ->assertDontSee('meet.google.com')
        ->assertDontSee('oup-qjey-nfn')
        ->assertDontSee('Briefing Tim Content')
        ->assertDontSee('brefing tim content dengan lead')
        ->assertDontSee('Annisa Fauzia');
});

it('yang tersisa cukup untuk mencari slot kosong: jenis, jam, dan jumlah orang', function () {
    /*
     | Yang dihapus bukan baloknya. Menghapus baloknya berarti divisi lain
     | menjadwalkan acara di jam yang sudah terpakai — persis masalah yang
     | membuat kalender ini ada.
     */
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan', 'edit_kegiatan'], 'Aulia');
    $undangan = orangTutup(['view_kegiatan'], 'Annisa Fauzia');

    // Dua peserta, seperti rapat yang sebenarnya: yang menjadwalkan ikut
    // mencentang namanya sendiri.
    rapatTutupUji($pembuat, [$pembuat, $undangan]);

    $halaman = Livewire::actingAs(orangTutup(['view_kegiatan'], 'Orang Lain'))
        ->test(KegiatanKalender::class)
        ->call('pilihTanggal', '2026-12-09');

    // Jamnya ikut di tulisan baloknya, bukan cuma di tooltip: di kisi
    // kalender judul inilah satu-satunya yang terbaca, dan yang dicari orang
    // yang sedang menawar slot persis jamnya.
    $halaman->assertSee('Rapat · 09:00 · 2 orang')
        ->assertSee('Rinciannya tertutup');

    // Baloknya tetap ada di kisinya, bukan cuma di panel hari terpilih.
    expect(kegiatanTutupTergambar($halaman))->toHaveCount(1);
});

it('pesertanya membaca rapat itu utuh', function () {
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan', 'edit_kegiatan'], 'Aulia');
    $undangan = orangTutup(['view_kegiatan'], 'Annisa Fauzia');

    rapatTutupUji($pembuat, [$undangan]);

    Livewire::actingAs($undangan)
        ->test(KegiatanKalender::class)
        ->call('pilihTanggal', '2026-12-09')
        ->assertSee('Briefing Tim Content')
        ->assertSee('meet.google.com/oup-qjey-nfn')
        ->assertSee('brefing tim content dengan lead masing-masing')
        ->assertDontSee('Rinciannya tertutup');
});

it('pembuatnya membacanya utuh walau lupa mencentang namanya sendiri', function () {
    /*
     | Orang yang menjadwalkan rapat jelas perlu melihat rapatnya. Tanpa jalan
     | ini ia menutup rinciannya sendiri dengan satu centang yang terlewat.
     */
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan'], 'Aulia');
    $undangan = orangTutup(['view_kegiatan'], 'Annisa Fauzia');

    rapatTutupUji($pembuat, [$undangan]);

    Livewire::actingAs($pembuat)
        ->test(KegiatanKalender::class)
        ->call('pilihTanggal', '2026-12-09')
        ->assertSee('Briefing Tim Content')
        ->assertSee('meet.google.com/oup-qjey-nfn');
});

it('administrator membacanya utuh, karena ia memegang seluruh sistem', function () {
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan'], 'Aulia');

    rapatTutupUji($pembuat, []);

    Livewire::actingAs(orangTutup(['view_kegiatan'], 'Pemilik', 'administrator'))
        ->test(KegiatanKalender::class)
        ->call('pilihTanggal', '2026-12-09')
        ->assertSee('Briefing Tim Content')
        ->assertSee('meet.google.com/oup-qjey-nfn')
        ->assertDontSee('Rinciannya tertutup');
});

it('peran Admin diperlakukan sama seperti karyawan, meski memegang edit_kegiatan', function () {
    /*
     | Dulu izin edit_kegiatan jadi jalan masuk, dengan alasan pemegangnya
     | bisa membuka borang ubah kegiatan apa pun. Tetapi izin itu dipegang
     | juga oleh peran 'Admin', dan kalender yang terbuka ke semua admin
     | bukan yang diminta: rapat satu divisi tidak otomatis urusan divisi
     | lain. Yang boleh membaca rincian kegiatan siapa pun hanya
     | 'administrator'.
     */
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan'], 'Aulia');

    rapatTutupUji($pembuat, []);

    Livewire::actingAs(orangTutup(['view_kegiatan', 'edit_kegiatan'], 'Admin Divisi', 'Admin'))
        ->test(KegiatanKalender::class)
        ->call('pilihTanggal', '2026-12-09')
        // Baloknya TETAP terlihat — itu memang gunanya, supaya divisi lain
        // tahu jam itu sudah terpakai.
        ->assertSee('Rapat')
        ->assertSee('Rinciannya tertutup')
        // Tapi isinya tidak.
        ->assertDontSee('Briefing Tim Content')
        ->assertDontSee('meet.google.com/oup-qjey-nfn');
});

it('Agenda Terdekat ikut tertutup, bukan jadi jalan memutarnya', function () {
    /*
     | Daftar ringkas di sisi kanan memakai kueri sendiri. Dilewatkan, ia
     | menampilkan persis judul yang baru saja ditutup di kisinya — dan
     | kebocoran lewat jalan kedua jauh lebih sulit disadari, karena layar
     | utamanya terlihat sudah benar.
     */
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan', 'edit_kegiatan'], 'Aulia');

    rapatTutupUji($pembuat, []);

    $halaman = Livewire::actingAs(orangTutup(['view_kegiatan'], 'Orang Lain'))
        ->test(KegiatanKalender::class);

    expect(collect($halaman->viewData('berikutnya'))->pluck('judul')->all())
        ->not->toContain('Briefing Tim Content');

    $halaman->assertDontSee('Briefing Tim Content');
});

it('penyamaran TIDAK pernah tersimpan ke basis data', function () {
    /*
     | Barisnya objek Eloquent sungguhan, dan judul serta lokasinya ditimpa di
     | memori. Satu save() yang tidak disengaja di jalur ini akan menghapus
     | tautan Meet rapat orang lain secara permanen — kerusakan yang tidak
     | terlihat sampai pesertanya mencari tautannya di hari H.
     */
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan', 'edit_kegiatan'], 'Aulia');

    $rapat = rapatTutupUji($pembuat, []);

    Livewire::actingAs(orangTutup(['view_kegiatan'], 'Orang Lain'))
        ->test(KegiatanKalender::class)
        ->call('pilihTanggal', '2026-12-09');

    $segar = $rapat->fresh();

    expect($segar->judul)->toBe('Briefing Tim Content')
        ->and($segar->lokasi)->toBe('gmeet : https://meet.google.com/oup-qjey-nfn')
        ->and($segar->deskripsi)->toBe('brefing tim content dengan lead masing-masing');
});

it('rapat tanpa peserta sama sekali tetap disebut jenisnya saja', function () {
    /*
     | "Rapat · 0 orang" membacanya aneh dan salah: yang menjadwalkannya tetap
     | satu orang, hanya belum mengundang siapa pun.
     */
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan', 'edit_kegiatan'], 'Aulia');

    rapatTutupUji($pembuat, []);

    Livewire::actingAs(orangTutup(['view_kegiatan'], 'Orang Lain'))
        ->test(KegiatanKalender::class)
        ->call('pilihTanggal', '2026-12-09')
        ->assertDontSee('0 orang');
});

it('cuti karyawan TIDAK ikut tertutup — ia memang untuk dibaca semua orang', function () {
    /*
     | Cuti ditumpangkan sebagai Kegiatan yang tidak pernah disimpan, tanpa
     | pembuat dan tanpa peserta — jadi aturan "bukan urusanmu" akan menelannya
     | bulat-bulat kalau penyamarannya dipasang di tempat yang salah. Padahal
     | "siapa tidak masuk minggu ini" justru pertanyaan yang dipakai orang
     | untuk menjadwalkan rapat, dan jenis cutinya sudah punya pagarnya
     | sendiri di agendaCuti().
     */
    $karyawan = orangTutup(['view_kegiatan'], 'Budi Santoso');

    // 'status' SENGAJA dipasang terpisah: ia tidak ada di $fillable
    // PengajuanCuti, jadi menitipkannya di create() membuatnya dibuang
    // diam-diam — barisnya tetap terbentuk, statusnya saja yang bukan
    // 'disetujui', dan cutinya tidak pernah muncul di kalender.
    $cuti = \App\Models\PengajuanCuti::create([
        'user_id' => $karyawan->id,
        'jenis' => 'tahunan',
        'tanggal_mulai' => '2026-12-10',
        'tanggal_selesai' => '2026-12-11',
        'jumlah_hari' => 2,
        'alasan' => 'Acara keluarga',
    ]);

    $cuti->forceFill(['status' => 'disetujui'])->save();

    Livewire::actingAs(orangTutup(['view_kegiatan'], 'Orang Lain'))
        ->test(KegiatanKalender::class)
        ->call('pilihTanggal', '2026-12-10')
        ->assertSee('Budi Santoso');
});

/* ------------------------------------------------------------------ *
 | Borang ubah & penghapusan: jalan memutar yang membatalkan penyamaran
 * ------------------------------------------------------------------ */

it('borang ubah tidak mau membuka kegiatan yang bukan urusannya', function () {
    /*
     | sunting() memuat judul, lokasi, deskripsi, dan daftar peserta ke
     | medan borangnya. Kalau izin edit_kegiatan saja sudah cukup, borang itu
     | menjadi jalan memutar: kalendernya disamarkan, tapi isinya tetap bisa
     | dibaca dengan satu klik "Ubah".
     */
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan'], 'Aulia');
    $rapat = rapatTutupUji($pembuat, []);

    Livewire::actingAs(orangTutup(['view_kegiatan', 'edit_kegiatan'], 'Admin Divisi', 'Admin'))
        ->test(KegiatanKalender::class)
        ->call('sunting', $rapat->id)
        ->assertSet('formTampil', false)
        ->assertSet('judul', '')
        ->assertSet('lokasi', '')
        ->assertSet('deskripsi', '')
        ->assertSet('peserta', [])
        ->assertDispatched('swal-error');
});

it('administrator tetap bisa membuka borang ubah kegiatan siapa pun', function () {
    // Pagarnya tidak boleh ikut mengunci yang memang berwenang penuh.
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan'], 'Aulia');
    $rapat = rapatTutupUji($pembuat, []);

    Livewire::actingAs(orangTutup(['view_kegiatan', 'edit_kegiatan'], 'Pemilik', 'administrator'))
        ->test(KegiatanKalender::class)
        ->call('sunting', $rapat->id)
        ->assertSet('formTampil', true)
        ->assertSet('judul', 'Briefing Tim Content');
});

it('pesertanya sendiri tetap bisa membuka borang ubahnya', function () {
    /*
     | bolehDirinci() menganggap relasi peserta sudah dimuat. Pemeriksaan
     | satu baris seperti sunting() tidak memuatnya sendiri, dan relasi yang
     | belum dimuat akan menjawab "bukan urusannya" pada peserta yang
     | sebetulnya diundang — hijau di kalender, merah di borangnya.
     */
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan'], 'Aulia');
    $diundang = orangTutup(['view_kegiatan', 'edit_kegiatan'], 'Bagas');
    $rapat = rapatTutupUji($pembuat, [$diundang]);

    Livewire::actingAs($diundang)
        ->test(KegiatanKalender::class)
        ->call('sunting', $rapat->id)
        ->assertSet('formTampil', true)
        ->assertSet('judul', 'Briefing Tim Content');
});

it('menyimpan dengan formId titipan tetap ditolak, tanpa pernah lewat sunting', function () {
    /*
     | formId itu keadaan komponen di sisi peramban. Memeriksanya hanya di
     | sunting() berarti memercayai jalan masuk, bukan datanya.
     */
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan'], 'Aulia');
    $rapat = rapatTutupUji($pembuat, []);

    Livewire::actingAs(orangTutup(['view_kegiatan', 'edit_kegiatan'], 'Admin Divisi', 'Admin'))
        ->test(KegiatanKalender::class)
        ->set('formId', $rapat->id)
        ->set('judul', 'Judul sisipan')
        ->set('tanggalMulai', '2026-12-09')
        ->set('jamMulai', '09:00')
        ->call('simpan')
        ->assertDispatched('swal-error');

    expect($rapat->fresh()->judul)->toBe('Briefing Tim Content');
});

it('menghapus kegiatan yang bukan urusannya ditolak', function () {
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan'], 'Aulia');
    $rapat = rapatTutupUji($pembuat, []);

    Livewire::actingAs(orangTutup(['view_kegiatan', 'delete_kegiatan'], 'Admin Divisi', 'Admin'))
        ->test(KegiatanKalender::class)
        ->call('hapus', $rapat->id)
        ->assertDispatched('swal-error');

    expect($rapat->fresh())->not->toBeNull();
});

it('tombol Ubah & Hapus tidak digambar pada kegiatan yang tertutup', function () {
    /*
     | Tombol yang pasti ditolak cuma mengundang klik lalu menyalahkan yang
     | mengkliknya.
     |
     | Dipatok pada markah tombolnya (wire:click + data-id berisi id kegiatan
     | itu), BUKAN pada kelas 'hapus-kegiatan-btn': kelas itu disebut juga di
     | pemilih skrip SweetAlert di halaman yang sama, jadi assertDontSee
     | atasnya selalu merah walau tombolnya memang sudah hilang.
     */
    // Pembuatnya diberi edit & delete juga: pembandingnya harus benar-benar
    // bisa melihat tombolnya, kalau tidak uji ini hijau tanpa membuktikan apa pun.
    $pembuat = orangTutup(['view_kegiatan', 'create_kegiatan', 'edit_kegiatan', 'delete_kegiatan'], 'Aulia');
    $rapat = rapatTutupUji($pembuat, []);

    $halaman = Livewire::actingAs(
        orangTutup(['view_kegiatan', 'edit_kegiatan', 'delete_kegiatan'], 'Admin Divisi', 'Admin')
    )
        ->test(KegiatanKalender::class)
        ->call('pilihTanggal', '2026-12-09')
        ->assertSee('Rinciannya tertutup')
        ->assertDontSee('sunting(\''.$rapat->id.'\')')
        ->assertDontSee('data-id="'.$rapat->id.'"');

    // Dan pembandingnya: pembuatnya sendiri MEMANG melihat kedua tombol itu,
    // supaya uji di atas tidak hijau cuma karena tombolnya tidak pernah ada.
    Livewire::actingAs($pembuat)
        ->test(KegiatanKalender::class)
        ->call('pilihTanggal', '2026-12-09')
        ->assertSee('sunting(\''.$rapat->id.'\')', false);

    expect($halaman)->not->toBeNull();
});
