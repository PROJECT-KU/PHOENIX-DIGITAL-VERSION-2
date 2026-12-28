<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
| Kelebihan bayar diselesaikan dengan SATU tombol, di detail trip maupun
| detail sewa.
|
| Cacatnya terlihat di layar sungguhan sebelum berkas ini ada: pendaftaran
| bertagihan Rp 675.000 menerima dua transfer Rp 500.000 yang keduanya
| dicatat admin sendiri. Layarnya melaporkan "Sudah dibayar Rp 1.000.000",
| "Belum dibayar Rp 0", "Sudah lunas" — pita kuningnya menyebut Rp 325.000
| dengan benar, lalu berhenti di kalimat. Tidak ada tombol. Satu-satunya
| jalan mencatatnya adalah pindah ke layar Titipan Saldo dan mengetik ulang
| nomor WhatsApp, nama, nominal, dan kode pesanan dari ingatan.
|
| Yang dijaga di sini: tombolnya ADA saat masih ada yang belum dicatat,
| TIDAK ADA sesudahnya, dan pitanya tidak ikut hilang. Penjaga yang cuma
| memeriksa "pita muncul" tetap hijau untuk layar yang tidak bisa
| mengerjakan apa pun — itu keadaan sebelum putaran ini.
*/

function tkAdmin(): User
{
    $role = Role::create(['name' => 'uji-titip-lebih-'.uniqid(), 'description' => 'Peran uji']);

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

/** Pendaftaran Rp 675.000 yang menerima Rp 1.000.000 — angka dari layar aslinya. */
function tkPendaftaran(int $belumDicatat = 325_000, int $sudahDicatat = 0): array
{
    return [
        'id' => 33, 'kode' => 'OT-2812-JK91ZZ', 'nama' => 'Pak Joko',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 1, 'pendamping_gratis' => 0, 'peserta_dibayar' => 1,
        'peserta' => [], 'jemput_per_titik' => [],
        'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo', 'titik_jemput' => []],
        'tanggal_berangkat' => now()->addDays(20)->toDateString(),
        'hari_ke_berangkat' => 20, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Titik kumpul', 'catatan' => null,
        'status' => 'lunas', 'status_label' => 'Lunas',
        'riwayat_penggantian' => [], 'surat_penggantian' => null,
        'surat_penggantian_pada' => null, 'tautan_kesehatan' => null,
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 675_000, 'total_teks' => 'Rp 675.000',
            'sudah' => 1_000_000, 'sudah_teks' => 'Rp 1.000.000',
            // Dijepit di nol — persis seperti Orcha, dan persis itu yang
            // membuat kelebihannya tidak tersebut di mana pun.
            'sisa' => 0, 'sisa_teks' => 'Rp 0',
            'dp' => 168_750, 'dp_teks' => 'Rp 168.750', 'dp_persen' => 25,
            'lunas' => true, 'jenis_disarankan' => 'pelunasan',
        ],
        'kelebihan_bayar' => [
            'sudah_teks' => 'Rp 1.000.000', 'total_teks' => 'Rp 675.000',
            'nominal' => 325_000, 'nominal_teks' => 'Rp 325.000',
            'sudah_dicatat' => $sudahDicatat,
            'sudah_dicatat_teks' => 'Rp '.number_format($sudahDicatat, 0, ',', '.'),
            'belum_dicatat' => $belumDicatat,
            'belum_dicatat_teks' => 'Rp '.number_format($belumDicatat, 0, ',', '.'),
        ],
        'pembayaran' => [], 'pembatalan' => null,
    ];
}

function tkPasang(array $pendaftaran, ?callable $perekam = null): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    Http::fake(function ($permintaan) use ($pendaftaran, $perekam) {
        if ($perekam && $permintaan->method() === 'POST') {
            $perekam($permintaan);
        }

        if (str_contains($permintaan->url(), 'titipkan-kelebihan')) {
            return Http::response(['pesan' => 'Kelebihan disimpan.', 'data' => []], 201);
        }

        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru', 'lunas' => 'Lunas'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [],
            ]]);
        }

        return Http::response(['data' => $pendaftaran]);
    });
}

test('pita kelebihan membawa TOMBOL, bukan cuma kalimat', function () {
    tkPasang(tkPendaftaran());

    $layar = Livewire::actingAs(tkAdmin())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 33]);

    // Angkanya tetap disebut — itu sudah ada sebelum putaran ini.
    $layar->assertSee('Rp 325.000');

    /*
     | Dan inilah yang BARU. Diperiksa lewat data-action, bukan lewat tulisan
     | tombolnya: kalimat pitanya juga menyebut kata "titipan", jadi penjaga
     | yang mencari teks akan tetap hijau untuk layar yang tidak punya tombol
     | sama sekali — keadaan sebelum putaran ini.
     */
    $layar->assertSee('data-action="titipkanKelebihan"', false)
        // Konfirmasinya menyebut ANGKANYA, bukan "Apakah Anda yakin?".
        ->assertSee('Simpan Rp 325.000 jadi titipan?', false);

    /*
     | Dan tombolnya benar-benar TERSAMBUNG. Tombol ini tidak punya
     | wire:click: satu-satunya yang menjalankannya adalah penangan global
     | `pcek-konfirmasi`, yang membaca data-action lalu memanggil metode
     | Livewire-nya. Tanpa kelas itu tombolnya tergambar lengkap, berwarna,
     | bisa ditekan — dan tidak mengerjakan apa pun.
     |
     | Diperiksa dalam SATU tag, bukan dua assertSee terpisah: kelas dan
     | data-action yang kebetulan sama-sama ada di halaman tidak membuktikan
     | keduanya menempel pada tombol yang sama. Mutasi yang mencabut kelasnya
     | lolos dari penjaga yang terpisah — sudah dibuktikan di putaran ini.
     */
    expect($layar->html())
        ->toMatch('/<button[^>]*pcek-konfirmasi[^>]*data-action="titipkanKelebihan"[^>]*>/')
        ->toMatch('/<button[^>]*data-action="titipkanKelebihan"[^>]*data-confirm="[^"]+"/');
});

test('pitanya tidak meninggalkan jalur kosong, dan ikon tombolnya putih', function () {
    tkPasang(tkPendaftaran());

    $html = Livewire::actingAs(tkAdmin())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 33])
        ->html();

    /*
     | Dua cacat yang terlihat di tangkapan layar pemilik proyek, dan
     | keduanya hanya bisa kembali lewat lembar gayanya — markahnya sendiri
     | tidak akan berubah.
     |
     | 1. Tombol yang DITUMPUK di bawah kalimat meninggalkan jalur kosong
     |    selebar pita di kanannya; di 1280px lebih dari seribu piksel yang
     |    tidak dipakai apa pun. Yang menutupnya .pd-lebih-badan — teks dan
     |    tombol berbagi satu baris di dalamnya, dan teksnya yang melar.
     | 2. Ikon dompetnya tergambar UNGU di atas latar coklat, karena lembar
     |    dasbor mewarnai setiap i.bi di dalam .dsb-tombol dengan warna
     |    ikonnya sendiri — aturan yang menang atas `color` milik tombolnya.
     |
     | Penandanya DIAMBIL dari bentuk aturannya, bukan dari nama kelasnya
     | saja: `strpos($html, 'pd-lebih-badan')` juga menemukan atribut class
     | di markahnya, jadi ia tetap hijau walau seluruh gayanya dicabut —
     | penjaga yang lolos hampa. Pelajaran yang sama sudah dibayar sekali di
     | layar Titipan Saldo.
     */
    expect($html)->toContain('.pd-lebih-badan {')
        ->toContain('.pd-lebih-tombol > i.bi {');

    /*
     | Dan tombolnya BUKAN anak kolom teksnya — di situlah ia dulu ditumpuk.
     |
     | Penanda blok Livewire (<!--[if BLOCK]-->) diizinkan di antaranya:
     | ia disisipkan Livewire di setiap @if dan bukan bagian dari susunan
     | yang sedang dijaga. Penjaga yang tidak mengizinkannya merah karena
     | kerangka, bukan karena tata letaknya berubah — sudah menggigit sekali
     | di sini.
     */
    expect($html)->toMatch(
        '/<div class="pd-lebih-isi">.*?<\/div>\s*(?:<!--\[if BLOCK\]><!\[endif\]-->)?\s*<button/s'
    );
});

test('tombolnya hilang sesudah titipannya dibuat, tapi pitanya TIDAK', function () {
    // Kelebihannya tetap Rp 325.000; yang berubah cuma: sudah tercatat.
    tkPasang(tkPendaftaran(belumDicatat: 0, sudahDicatat: 325_000));

    $layar = Livewire::actingAs(tkAdmin())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 33]);

    /*
     | Pita yang ikut lenyap akan membuat admin mengira angka yang tadi
     | dibacanya salah baca — uangnya memang masih lebih daripada tagihannya,
     | dan itu tetap benar sesudah titipannya berdiri.
     */
    $layar->assertSee('Rp 325.000')
        ->assertDontSee('data-action="titipkanKelebihan"', false)
        ->assertSee('Tercatat Rp 325.000');
});

test('pesanan yang dibayar pas tidak menggambar pitanya sama sekali', function () {
    $pas = tkPendaftaran();
    $pas['tagihan']['sudah'] = 675_000;
    $pas['tagihan']['sudah_teks'] = 'Rp 675.000';
    $pas['kelebihan_bayar'] = [
        'sudah_teks' => 'Rp 675.000', 'total_teks' => 'Rp 675.000',
        'nominal' => 0, 'nominal_teks' => 'Rp 0',
        'sudah_dicatat' => 0, 'sudah_dicatat_teks' => 'Rp 0',
        'belum_dicatat' => 0, 'belum_dicatat_teks' => 'Rp 0',
    ];

    tkPasang($pas);

    Livewire::actingAs(tkAdmin())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 33])
        // Frasa pendek yang TIDAK melintasi pembungkusan baris di Blade.
        // "lebih banyak daripada tagihannya" terpotong newline + indentasi di
        // markah keluarannya, jadi penjaga yang memakainya merah karena
        // spasi — bukan karena pitanya ada atau tidak.
        ->assertDontSee('Kelebihan bayar')
        ->assertDontSee('data-action="titipkanKelebihan"', false);
});

test('tombolnya mengirim POST tanpa nominal — angkanya milik Orcha', function () {
    $terkirim = [];
    tkPasang(tkPendaftaran(), function ($permintaan) use (&$terkirim) {
        $terkirim[] = ['url' => $permintaan->url(), 'isi' => $permintaan->data()];
    });

    Livewire::actingAs(tkAdmin())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 33])
        ->call('titipkanKelebihan');

    $titip = collect($terkirim)->firstWhere(fn ($p) => str_contains($p['url'], 'titipkan-kelebihan'));

    expect($titip)->not->toBeNull();

    /*
     | Badannya KOSONG, dan itu yang menentukan. Nominal yang dikirim layar
     | berarti dua layar yang terbuka bersamaan bisa menuliskan dua utang
     | untuk satu kelebihan, masing-masing dari angka yang sudah basi —
     | dan tidak ada yang bisa menyanggahnya, karena Orcha cuma menuliskan
     | apa yang diterimanya.
     */
    expect($titip['isi'])->toBe([]);
});

test('kelebihan tetap terbaca walau Orcha belum mengirim angkanya, tapi tombolnya tidak muncul', function () {
    /*
     | lemon yang sudah diperbarui berbicara dengan Orcha yang belum. Yang
     | SALAH di sini bukan kehilangan tombol — melainkan kalau pitanya ikut
     | lenyap: kelebihan bayar yang tidak terlihat persis cacat yang sedang
     | ditambal. Jadi pita memakai hitungan cadangan, tombolnya tidak.
     */
    $lama = tkPendaftaran();
    unset($lama['kelebihan_bayar']);

    tkPasang($lama);

    Livewire::actingAs(tkAdmin())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 33])
        ->assertSee('Rp 325.000')
        ->assertSee('Kelebihan bayar')
        ->assertDontSee('data-action="titipkanKelebihan"', false);
});

test('detail SEWA kini punya pita yang sama, dan tombolnya', function () {
    /*
     | Sampai 28 Des 2026 detail sewa tidak punya pita ini sama sekali.
     | "Sisa yang harus dibayar" dijepit di nol (max(0, total - diterima)),
     | jadi sewa yang kelebihan setengah juta terbaca persis sama dengan yang
     | dibayar pas — tidak ada satu pun tempat di layar itu yang menyebut
     | uangnya.
     |
     | Fiksturnya jvSewa() yang sudah ada, bukan larik karangan sendiri:
     | resource penyewaan punya puluhan kunci yang dibaca layarnya, dan
     | fikstur yang kurang satu memerahkan uji ini dengan "Undefined array
     | key" — merah karena fiksturnya, bukan karena pitanya.
     */
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    $sewa = jvSewa([
        'tagihan' => [
            'total' => 500_000, 'total_teks' => 'Rp 500.000',
            'sudah' => 800_000, 'sudah_teks' => 'Rp 800.000',
            'sisa' => 0, 'sisa_teks' => 'Rp 0',
            'dp' => 150_000, 'dp_teks' => 'Rp 150.000', 'dp_persen' => 30,
            'lunas' => true, 'jenis_disarankan' => 'pelunasan',
        ],
        'menunggu_dicek' => ['nominal' => 0, 'berkas' => 0],
        'pembayaran_diterima' => [], 'pembayaran' => [],
        'kelebihan_bayar' => [
            'sudah_teks' => 'Rp 800.000', 'total_teks' => 'Rp 500.000',
            'nominal' => 300_000, 'nominal_teks' => 'Rp 300.000',
            'sudah_dicatat' => 0, 'sudah_dicatat_teks' => 'Rp 0',
            'belum_dicatat' => 300_000, 'belum_dicatat_teks' => 'Rp 300.000',
        ],
    ]);

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    $html = Livewire::actingAs(jvAdmin())
        ->test(OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->html();

    expect($html)->toContain('Rp 300.000')
        ->toContain('Kelebihan bayar')
        ->toContain('data-action="titipkanKelebihan"');
});
