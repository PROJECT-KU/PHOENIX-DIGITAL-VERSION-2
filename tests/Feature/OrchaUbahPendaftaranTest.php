<?php

/**
 * Membetulkan, memindahkan, dan menghapus pendaftaran dari layar detail.
 *
 * Sebelum ini tidak ada satu pun jalannya. Nomor WhatsApp yang salah satu
 * angka, jumlah peserta yang berubah, atau pelanggan yang minta pindah tanggal
 * semuanya hanya bisa diselesaikan dengan membatalkan lalu mendaftar ulang —
 * yang membuang kode pemesanan, riwayat pembayaran, angsuran, dan riwayat
 * kesehatan yang sudah diisi peserta.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminUbahDaftar(): User
{
    $role = Role::create(['name' => 'uji-ubah-'.uniqid(), 'description' => 'Peran uji ubah pendaftaran']);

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

function barisUbahPalsu(array $ubah = []): array
{
    return array_merge([
        'id' => 9, 'kode' => 'OT-1711-UBAH01', 'nama' => 'Bu Sri',
        'whatsapp' => '081234567890', 'email' => 'sri@contoh.test',
        'jumlah_peserta' => 4, 'pendamping_gratis' => 0, 'peserta_dibayar' => 4,
        'peserta' => [
            ['nama' => 'Budi', 'titik_jemput' => 'Terminal', 'bus' => null, 'kamar' => null,
                'kursi' => null, 'jenis_kelamin' => 'Laki-laki'],
            ['nama' => 'Siti', 'titik_jemput' => 'Terminal', 'bus' => null, 'kamar' => null,
                'kursi' => null, 'jenis_kelamin' => null],
        ],
        'jemput_per_titik' => [], 'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        // Dua riwayat kesehatan tersimpan, tetapi hanya SATU yang namanya cocok
        // dengan peserta di daftar — yang satu lagi milik peserta yang diganti.
        'kesehatan_terisi' => 2, 'kesehatan_lengkap' => false,
        'peserta_belum_isi' => ['Siti'],
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo', 'titik_jemput' => []],
        'keberangkatan_id' => 11,
        'keberangkatan' => ['id' => 11, 'rentang_tanggal' => '4 – 6 Des 2026', 'aktif' => true],
        'tanggal_berangkat' => now()->addDays(20)->toDateString(),
        'hari_ke_berangkat' => 20, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Terminal', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-1711-UBAH01',
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 8000000, 'sisa_teks' => 'Rp 8.000.000',
            'dp' => 2000000, 'dp_teks' => 'Rp 2.000.000', 'dp_persen' => 25,
            'lunas' => false, 'jenis_disarankan' => 'dp',
        ],
        'pembayaran' => [], 'pembatalan' => null,
    ], $ubah);
}

/** Permintaan yang tertangkap, supaya uji bisa memeriksa APA yang dikirim. */
function jejakUbah(): object
{
    return new class
    {
        public static array $patch = [];

        public static array $hapus = [];
    };
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    config()->set('uji.ubah.tolak', null);
    config()->set('uji.ubah.baris', []);
    config()->set('uji.ubah.satu_tanggal', false);

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => [
                'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk', 'batal' => 'Batal'],
                'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan'],
                'pembayaran' => ['pelunasan_hari_sebelum' => 5],
                'paket_wisata' => [[
                    'id' => 5, 'nama' => 'Open Trip Bromo', 'kategori' => 'open_trip',
                    'keberangkatan' => config('uji.ubah.satu_tanggal')
                        ? [['id' => 11, 'rentang_tanggal' => '4 – 6 Des 2026', 'aktif' => true,
                            'penuh' => false, 'sisa_kursi' => 12]]
                        : [
                            ['id' => 11, 'rentang_tanggal' => '4 – 6 Des 2026', 'aktif' => true,
                                'penuh' => false, 'sisa_kursi' => 12],
                            ['id' => 12, 'rentang_tanggal' => '11 – 13 Des 2026', 'aktif' => true,
                                'penuh' => false, 'sisa_kursi' => 3],
                            ['id' => 13, 'rentang_tanggal' => '18 – 20 Des 2026', 'aktif' => false,
                                'penuh' => true, 'sisa_kursi' => 0],
                        ],
                ]],
            ]]);
        }

        if ($permintaan->method() === 'PATCH') {
            $tolak = config('uji.ubah.tolak');

            if ($tolak) {
                return Http::response($tolak, 422);
            }

            return Http::response(['pesan' => 'Data pendaftaran tersimpan.', 'data' => barisUbahPalsu()]);
        }

        if ($permintaan->method() === 'DELETE') {
            return Http::response(['pesan' => 'Pendaftaran OT-1711-UBAH01 dihapus.']);
        }

        return Http::response(['data' => barisUbahPalsu(config('uji.ubah.baris') ?: [])]);
    });
});

test('mengubah data, pindah tanggal, dan catatan internal ada di laci Ubah', function () {
    /*
     | Bilah perkakas sempat memuat sepuluh tombol sejajar — dan sepuluh
     | pilihan setara berarti sepuluh hal yang harus dibaca sebelum menekan
     | satu. Sekarang yang dipakai tiap hari tinggal di luar, sisanya di dua
     | laci berlabel.
     */
    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->assertSee('Betulkan data pemesan')
        ->assertSee('Pindah ke tanggal lain')
        ->assertSee('Catatan internal')
        // Tombol harian tetap di luar laci.
        ->assertSee('Catat Uang Masuk');
});

test('pindah tanggal tidak ditawarkan kalau paketnya hanya punya satu tanggal', function () {
    /*
     | Dikendalikan lewat config, bukan dengan memasang Http::fake kedua.
     |
     | Http::fake() yang dipanggil dua kali MENAMBAH stub, tidak
     | menggantikannya — dan yang didaftarkan lebih dulu yang dipakai. Stub
     | kedua lalu tidak pernah jalan, sementara ujinya tetap terlihat seperti
     | sudah mengganti jawaban servernya.
     */
    config()->set('uji.ubah.satu_tanggal', true);
    cache()->forget('orcha.rujukan');

    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->assertDontSee('Pindah ke tanggal lain');
});

test('formulir ubah terisi dari data yang ada', function () {
    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('bukaFormulirUbah')
        ->assertSet('ubah.nama', 'Bu Sri')
        ->assertSet('ubah.whatsapp', '081234567890')
        ->assertSet('ubah.jumlah_peserta', '4');
});

test('pendamping gratis tidak boleh menghabiskan seluruh peserta', function () {
    /*
     | Kalau lewat, peserta yang ditagih jadi nol atau negatif — dan tagihan
     | negatif tidak ditolak di mana pun, ia cuma muncul sebagai total minus di
     | kwitansi yang sudah dikirim ke sekolah.
     */
    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('bukaFormulirUbah')
        ->set('ubah.jumlah_peserta', '4')
        ->set('ubah.pendamping_gratis', '4')
        ->call('simpanUbah')
        ->assertHasErrors('ubah.pendamping_gratis');
});

test('penolakan kuota muncul sebagai pilihan, bukan toast yang hilang', function () {
    config()->set('uji.ubah.tolak', [
        'pesan' => 'Tanggal 11 – 13 Des 2026 tinggal 3 kursi, sedangkan rombongan ini 4 orang.',
        'butuh_paksa' => true,
    ]);

    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('bukaFormulirPindah')
        ->set('rombonganTujuan', '12')
        ->call('pindahRombongan', false)
        // Tidak dilempar sebagai toast: panelnya tetap terbuka dengan tombol
        // lanjutannya.
        ->assertSet('bukaPindah', true)
        ->assertSet('peringatanKuota', 'Tanggal 11 – 13 Des 2026 tinggal 3 kursi, sedangkan rombongan ini 4 orang.')
        ->assertSee('Lanjutkan, lebihi kuota');
});

test('penolakan selain kuota tetap jadi pesan gagal', function () {
    config()->set('uji.ubah.tolak', ['pesan' => 'Tanggal itu bukan milik paket Open Trip Bromo.']);

    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('bukaFormulirPindah')
        ->set('rombonganTujuan', '12')
        ->call('pindahRombongan', false)
        ->assertSet('peringatanKuota', '')
        ->assertDispatched('toast-error');
});

test('memindahkan ke rombongan yang sedang dipakai ditolak di layar', function () {
    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('bukaFormulirPindah')
        // 11 adalah rombongan yang sekarang.
        ->call('pindahRombongan', false)
        ->assertDispatched('toast-error')
        ->assertSet('bukaPindah', true);
});

test('rombongan yang ditutup tetap bisa dipilih tetapi ditandai', function () {
    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('bukaFormulirPindah')
        ->assertSee('18 – 20 Des 2026')
        ->assertSee('DITUTUP');
});

test('catatan internal tersimpan lalu tampil di kartu pemesan', function () {
    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('bukaFormulirCatatan')
        ->set('catatanInternal', 'Sudah ditelepon 2x, minta ditelepon sore.')
        ->call('simpanCatatanInternal')
        ->assertSet('bukaCatatan', false)
        ->assertDispatched('order-updated');

    config()->set('uji.ubah.baris', ['catatan_internal' => 'Sudah ditelepon 2x, minta ditelepon sore.']);

    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->assertSee('tidak terbaca pelanggan')
        ->assertSee('Sudah ditelepon 2x, minta ditelepon sore.');
});

test('menghapus pendaftaran memindahkan admin kembali ke daftar', function () {
    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->call('hapusPendaftaran')
        ->assertDispatched('orcha-sukses-pindah');
});

test('tombol hapus ada di dasar halaman dengan sebabnya disebut', function () {
    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->assertSeeInOrder([
            'Catat Uang Masuk',
            'Hapus pendaftaran ini',
            'Hapus Pendaftaran',
        ])
        ->assertSee('pernah menerima uang');
});

test('angka kesehatan di kepala kartu menghitung peserta terdata, bukan baris riwayat', function () {
    /*
     | kesehatan_terisi = 2 (dua baris riwayat tersimpan), tetapi hanya satu
     | nama yang cocok dengan peserta di daftar — yang satu lagi milik peserta
     | yang sudah diganti orang lain. Kepala kartu harus membaca yang pertama
     | sebagai keterangan tambahan, bukan sebagai jawaban.
     */
    Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->assertSee('1 dari 4 sudah mengisi kesehatan')
        ->assertSee('tanpa nama yang cocok');
});

test('halaman dipecah jadi tiga tab, bukan satu gulungan panjang', function () {
    /*
     | Bilah "loncat ke" sebelumnya hanya memindahkan mata; isinya tetap
     | seluruhnya terpampang, dan admin yang mencari satu angka harus melewati
     | enam kartu yang tidak ia perlukan. Untuk orang yang tidak setiap hari
     | memakai aplikasi, halaman sepanjang itu terbaca sebagai "banyak sekali
     | yang harus saya mengerti".
     |
     | Dipakai x-show (display:none), BUKAN opacity: panel yang disembunyikan
     | dengan opacity tetap memakan tinggi, dan halamannya tidak pernah
     | memendek.
     */
    $layar = Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9]);

    $layar->assertSee('pd-tab-deret')
        ->assertSee('Pemesan &amp; Catatan', false)
        ->assertSee("x-show=\"tab === 'uang'\"", false)
        ->assertSee("x-show=\"tab === 'peserta'\"", false)
        ->assertSee("x-show=\"tab === 'pemesan'\"", false);

    // Tidak ada lagi bilah loncat berbasis jangkar.
    $layar->assertDontSee('Loncat ke');
});

test('bilah perbuatan berdiri sebagai kartunya sendiri, dan lacinya ikut pindah ke sana', function () {
    /*
     | Permintaan pemilik proyek, 13 Des 2026, sesudah memotret kepalanya:
     | "untuk filter yang ada di kepala di buat card sendiri saja supaya
     | rapi".
     |
     | Yang dijaga di sini BUKAN selera tata letaknya — melainkan satu aturan
     | yang sudah dua kali tertinggal saat bilah ini pindah tempat, dan tiap
     | kali gagal tanpa satu pun galat.
     |
     | Kartu memangkas isinya (overflow) supaya sudut membulatnya rapi, dan
     | laci "Ubah"/"Unduh" yang terbuka ikut terpangkas di sana. Yang terlihat
     | bukan laci terpotong melainkan laci yang SEOLAH TIDAK PERNAH TERBUKA:
     | orang menekannya dua tiga kali lalu menyerah, dan sembilan butir di
     | dalam kedua laci itu jadi tak terjangkau sama sekali.
     |
     | Aturannya karena itu harus menyebut WADAH YANG SEKARANG. Dulu
     | .pd-hero; begitu bilahnya pindah ke .pd-bilah dan aturannya tertinggal
     | di .pd-hero, ia tetap sah sebagai CSS dan tetap tidak mengenai apa pun.
     */
    $html = Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    expect($html)->toContain('dsb-kartu pd-bilah');

    expect($html)->toMatch('/\.pd-bilah:has\(\.pd-laci\[open\]\)\s*\{[^}]*overflow:\s*visible/',
        'laci di dalam bilah akan terpangkas kartunya dan terbaca sebagai '
        .'laci yang tidak pernah terbuka');

    // z-index 30 melawan .pd-tab-bilah yang sticky di z-index 25. Tanpa itu
    // bilah tab menimpa laci yang terbuka begitu halaman digulir.
    expect($html)->toMatch('/\.pd-bilah:has\(\.pd-laci\[open\]\)\s*\{[^}]*z-index:\s*30/',
        'bilah tab yang menempel akan menimpa laci yang terbuka');

    // Kedua laci memang masih di dalam bilah itu — kalau salah satunya
    // pindah lagi, aturan di atas ikut harus pindah.
    $bilah = substr($html, strpos($html, 'dsb-kartu pd-bilah'));
    $bilah = substr($bilah, 0, strpos($bilah, 'pd-tab-bilah'));

    expect(substr_count($bilah, 'class="pd-laci"'))->toBe(2,
        'kedua laci tidak lagi berada di dalam bilah perbuatan');
});

test('keadaan duduk di kepala bersama lencana, bukan di bilah perbuatan', function () {
    /*
     | Ia keadaan yang sedang berlaku, bukan perbuatan sekali tekan —
     | tetangganya yang benar lencana "Sudah berangkat" dan "Lewat tanggal
     | pelunasan", bukan tombol Unduh.
     |
     | Dan di bilah ia TERUKUR tidak muat: enam tombolnya ±895px, keadaannya
     | ±250px, sedangkan lebar isi kartu di 1470 cuma ±1040. Ia membungkus ke
     | baris kedua, ditambat kanan oleh margin-left: auto, lalu meninggalkan
     | satu baris kosong selebar layar — persis lubang yang sedang
     | dibetulkan. Terpotret sekali dalam putaran ini sebelum dipindahkan.
     */
    $html = Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    $kepala = substr($html, strpos($html, '<header'));
    $kepala = substr($kepala, 0, strpos($kepala, '</header>'));

    // Pesannya ditulis sebagai komentar, bukan argumen kedua: toContain()
    // di Pest VARIADIK — argumen kedua ikut dicari sebagai jarum.
    expect($kepala)->toContain('class="pd-keadaan"');

    $bilah = substr($html, strpos($html, 'dsb-kartu pd-bilah'));
    $bilah = substr($bilah, 0, strpos($bilah, 'pd-tab-bilah'));

    // Kembali ke bilah berarti ia membungkus lagi dan meninggalkan satu
    // baris kosong selebar layar di bawah tombol.
    expect($bilah)->not->toContain('class="pd-keadaan"');
});

test('tab mengisi lebar penuh, bukan tiga pil berkerumun di kiri', function () {
    /*
     | Keluhan kedua pemilik proyek pada tangkapan yang sama: "untuk tabs
     | juga masih ada space kosong dan kurang rapi".
     |
     | Bentuk lamanya flex + gap dengan pil seukuran isinya: di 1470px
     | ketiganya memakai sepertiga lebar dan dua pertiga sisanya kosong.
     |
     | minmax(0, 1fr), BUKAN flex: 1. Keduanya membagi rata, tetapi anak flex
     | punya min-width: auto — "Pemesan & Catatan" menolak menyempit dan
     | ketiga kolomnya berhenti sama lebar.
     */
    $html = Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    expect($html)->toMatch('/\.pd-tab-deret\s*\{[^}]*grid-auto-columns:\s*minmax\(0, 1fr\)/',
        'bilah tab tidak lagi membagi lebarnya rata — pilnya akan berkerumun '
        .'di kiri dan menyisakan lubang di kanan');

    /*
     | Bentuk pendek untuk layar sempit. Di 390px tiap kolom tinggal ±120px
     | dan "Pemesan & Catatan" tidak muat; yang tersisa "Pemesan & Cat…".
     | Menumpuk ketiganya jadi tiga baris juga bukan jawaban — bilah ini
     | MENEMPEL di atas, jadi tingginya dibayar sepanjang halaman digulir.
     */
    expect($html)->toContain('pd-tab-pendek');
    expect($html)->toContain('Pemesan &amp; Catatan');
});

test('tombol bilah berpasangan dua-dua di layar sempit, dan Kembali tidak ikut melebar', function () {
    /*
     | Permintaan pemilik proyek, 13 Des 2026: "rapikan juga tombol bilah di
     | 390px".
     |
     | Bentuk lamanya flex: 1 1 auto, dan di 390px itu berarti tiap tombol
     | melebar sendiri sampai hampir selalu memakan satu baris penuh — enam
     | tombol jadi lima baris, ±330px tinggi yang dilewati SEBELUM satu pun
     | angka terlihat. Di layar 844px itu dua perlima halaman pertama dipakai
     | oleh perkakas. Sesudah dibetulkan: tiga baris, dan halamannya 104px
     | lebih pendek (2277 → 2173 terukur).
     |
     | Dua hal yang dijaga, keduanya BISA rusak tanpa terlihat rusak:
     */
    $html = Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    /*
     | 1. Basisnya dikurangi jaraknya. calc(50% - 6px), bukan 50%: jarak 8px
     |    di antara dua tombol ikut dihitung dari lebar baris, jadi dengan 50%
     |    keduanya berjumlah 100% + 8px dan membungkus satu per baris lagi —
     |    gagal dengan cara yang terlihat PERSIS seperti sebelum dibetulkan.
     */
    expect($html)->toMatch('/\.pd-bilah-isi > \.dsb-tombol,\s*\n\s*\.pd-bilah-isi > \.pd-laci \{[^}]*flex: 1 1 calc\(50% - 6px\)/',
        'tombol bilah tidak lagi berpasangan dua-dua di layar sempit');

    /*
     | 1b. Tindakan utama memakai basis separuh baris juga, bukan auto.
     |     Dengan auto, basisnya sekecil tulisannya dan tombol KETIGA ikut
     |     muat di baris pertama — pasangannya berantakan dan "Kirim
     |     WhatsApp" tinggal sendirian selebar baris penuh. Terukur di 575px:
     |     41 154 256 229 229 467.
     */
    expect($html)->toMatch('/\.pd-bilah-isi > \.pd-bilah-utama \{ flex: 1 1 calc\(50% - 6px\)/',
        'tindakan utama memakai basis auto — pasangan tombol akan berantakan '
        .'dan tombol terakhir berdiri sendirian selebar baris');

    /*
     | 2. Kembali dikecualikan DENGAN pemilih anak-langsung. Aturan basis di
     |    atas memakai dua kelas; .pd-bilah-kembali sendirian kalah khusus dan
     |    kalah diam-diam. Terpotret sekali dalam putaran ini: tombol panah
     |    kosong selebar setengah baris — lubang yang sedang dibetulkan,
     |    dibuat oleh perbaikannya sendiri.
     */
    expect($html)->toMatch('/\.pd-bilah-isi > \.pd-bilah-kembali \{[^}]*flex: 0 0 auto/',
        'pengecualian Kembali kalah khusus dari aturan basis 50% dan tidak '
        .'akan pernah berlaku');

    // Namanya tetap terbaca walau tulisannya disembunyikan di layar sempit.
    expect($html)->toContain('aria-label="Kembali ke daftar pendaftaran"');

    /*
     | Nama panjang punya bentuk pendek, BUKAN dipotong: "Bagi Kursi & Kam…"
     | terbaca sebagai layar yang rusak, sedangkan "Kursi & Kamar" tetap
     | kalimat utuh. Bentuk panjangnya tetap ada di markup — yang berganti
     | cuma mana yang tergambar.
     */
    $pasangan = [
        'Catat Uang Masuk' => 'Catat Uang',
        'Bagi Kursi &amp; Kamar' => 'Kursi &amp; Kamar',
        'Kirim WhatsApp' => 'WhatsApp',
    ];

    /*
     | Jarumnya markup BERKELAS, bukan teksnya saja.
     |
     | Terbukti perlu lewat uji mutasi: membuang bentuk pendek "Kursi &
     | Kamar" tetap lolos, sebab bentuk panjangnya — "Bagi Kursi & Kamar" —
     | memuat teks itu sebagai bagian dirinya. Penjaga yang tidak bisa
     | dibuat merah tidak menjaga apa pun.
     */
    foreach ($pasangan as $panjang => $pendek) {
        expect($html)->toContain('<span class="pd-teks-panjang">'.$panjang.'</span>');
        expect($html)->toContain('<span class="pd-teks-pendek">'.$pendek.'</span>');
    }
});

test('bilah perbuatan MENGISI lebarnya di tiap pita, tanpa sisa menganga di kanan', function () {
    /*
     | Keluhan pemilik proyek: "samping whatsapp masih ada space kosong".
     |
     | Enam tombolnya memakai 943px (116+185+190+116+125+171 ditambah lima
     | jarak 8px) sementara lebar isi bilahnya TERUKUR begini:
     |
     |     768 → 655    1024 → 899    1200 → 768    1280 → 846
     |     1470 → 1036  1920 → 1486   2560 → 2126
     |
     | Jadi dua hal sekaligus. Satu, di bawah ±1400px ia membungkus — dan
     | yang membungkus sendirian di baris terakhir jadi satu tombol selebar
     | layar. Dua, di atasnya ia muat tetapi menyisakan 92px di 1470, 542px
     | di 1920, dan 1182px di 2560, menganga di kanan "Kirim WhatsApp".
     |
     | Pitanya karena itu DIUKUR, bukan dipilih dari daftar breakpoint
     | bawaan, dan jumlah per barisnya habis dibagi enam supaya tidak pernah
     | ada baris berisi satu: dua-dua di bawah 768, tiga-tiga sampai 1399,
     | enam sebaris dengan flex-grow di atasnya.
     |
     | Dibuktikan di peramban pada 14 lebar — 320, 390, 575, 576, 767, 768,
     | 1024, 1200, 1280, 1399, 1400, 1470, 1920, 2560 — dan sisa kanannya
     | NOL di keempat belasnya.
     */
    $html = Livewire::actingAs(adminUbahDaftar())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 9])
        ->html();

    /*
     | Dicocokkan pada ATURANNYA, bukan pada urutan pemilihnya.
     |
     | Aturan ini kini tinggal di partials/gaya — layar Pembagian memakai
     | bentuk yang sama, dan dua salinan terpisah pasti berbeda jawabannya
     | suatu hari. Daftar pemilihnya karena itu memuat .orcha-bilah-isi
     | SEKALIGUS .pd-bilah-isi, dan pola yang menuntut keduanya berdampingan
     | persis akan merah setiap kali satu nama ditambahkan — merah yang
     | menunjuk urutan teks, bukan perilaku.
     */

    // Pita lebar: enam sebaris, tumbuh mengisi sisa.
    expect($html)->toMatch('/@media \(min-width: 1400px\) \{(?:[^{}]|\{[^{}]*\})*?\.pd-bilah-isi > \.pd-laci \{[^}]*flex: 1 1 auto/',
        'tombol di layar lebar kembali memakai lebar sewajarnya — sisa 92px '
        .'di 1470 dan 1182px di 2560 akan menganga lagi di kanan');

    // Pita tengah: tiga sebaris, dua baris penuh.
    expect($html)->toMatch('/@media \(min-width: 768px\) and \(max-width: 1399\.98px\) \{(?:[^{}]|\{[^{}]*\})*?\.pd-bilah-isi > \.pd-laci \{[^}]*flex: 1 1 calc\(33\.333% - 6px\)/',
        'pita tengah hilang — enam tombol akan membungkus 5+1 dan yang '
        .'sendirian melebar sepenuh baris');

    /*
     | Laci <details> ikut tumbuh, jadi <summary>-nya WAJIB selebar
     | induknya. Tanpa itu tombol Ubah dan Unduh tergambar sekecil
     | tulisannya di dalam slot yang sudah melebar — lubang di dalam
     | lubang, dan justru di dua tombol yang paling mudah luput karena
     | keduanya <details>, bukan <button>.
     */
    expect(substr_count($html, '.pd-bilah-isi > .pd-laci > summary { width: 100%'))->toBe(3,
        'ada pita lebar yang lacinya tidak ikut melebar');

    /*
     | Dan aturannya memang yang BERSAMA, bukan salinan kedua di layar ini.
     | Begitu layar ini menulis aturannya sendiri lagi, layar Pembagian yang
     | memakai bentuk sama akan berbeda diam-diam.
     */
    expect($html)->toContain('.orcha-bilah-isi, .pd-bilah-isi {');
});
