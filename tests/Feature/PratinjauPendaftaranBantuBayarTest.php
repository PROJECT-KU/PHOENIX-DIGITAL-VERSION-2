<?php

/*
 | ALAT UKUR, bukan penjaga: ia menulis tangkapan HTML halaman "Bantu bayar"
 | pendaftaran ke public/pratinjau supaya bisa dipotret dan DIUKUR di peramban.
 | Tanpa PRATINJAU=1 ia dilewati, jadi suite biasa tidak menyentuhnya.
 |
 |   PRATINJAU=1 php artisan test tests/Feature/PratinjauPendaftaranBantuBayarTest.php
 |   tests/browser/ukur-pratinjau.sh pendaftaran-bb-transfer pendaftaran-bb-doku
 |
 | Dua hal yang sudah memakan waktu di berkas pratinjau yang lain dan akan
 | memakannya lagi di sini:
 |
 | 1. Alamat aset ditulis ulang DI SINI, ke porta server. @vite dan Livewire
 |    menulis URL absolut dari APP_URL (http://localhost, tanpa porta); tanpa
 |    penulisan ulang, skripnya tidak termuat, Alpine mati, dan halamannya
 |    tetap melaporkan tujuh angka nol — lolos sebagai "bersih" tanpa pernah
 |    terukur.
 |
 | 2. Panel yang hanya terbit sesudah sebuah PERBUATAN tidak punya URL yang
 |    merendernya, jadi isinya DITUKAR ke dalam halaman penuh. Tag akarnya
 |    sengaja tidak ikut: html() dari Livewire::test() tidak membawa
 |    wire:snapshot, dan tanpa snapshot Livewire MELEMPAR di peramban — alat
 |    ukur menandainya TIDAK SAH.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranBantuBayar;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminPratinjauBb(): User
{
    $role = Role::create(['name' => 'uji-pbb-'.uniqid(), 'description' => 'Peran uji pratinjau bantu bayar']);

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

/** Pendaftaran yang sisanya masih banyak — halaman ini memang untuk yang begitu. */
function pendaftaranPratinjauBb(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'kode' => 'OT-0309-BANTU1', 'nama' => 'Bu Sri Wahyuni',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 4, 'pendamping_gratis' => 0, 'peserta_dibayar' => 4,
        'peserta' => [], 'jemput_per_titik' => [],
        'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo Sunrise 2H1M', 'titik_jemput' => []],
        'nama_paket' => 'Open Trip Bromo Sunrise 2H1M',
        'tanggal_berangkat' => '2027-01-11', 'hari_ke_berangkat' => 20,
        'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Terminal Giwangan', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-0309-BANTU1',
        'dibuat_pada' => '2026-12-20T09:00:00+07:00',
        /*
         | `sudah` bisa disetel per-pratinjau. Bawaannya nol — keadaan yang
         | dipakai kelima pratinjau lama — tetapi keterangan pil "Yang
         | ditagih" punya bentuk TERPANJANGNYA justru saat uang mukanya
         | terbantu sebagian ("sisa uang mukanya, dari Rp 2.000.000"), dan
         | bentuk itu tidak muncul sama sekali pada tangkapan bawaan.
         */
        'tagihan' => (function () {
            $sudah = (int) config('uji.pratinjau.sudah', 0);
            $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');

            return [
                'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
                'sudah' => $sudah, 'sudah_teks' => $rp($sudah),
                'sisa' => 8000000 - $sudah, 'sisa_teks' => $rp(8000000 - $sudah),
                'dp' => 2000000, 'dp_teks' => 'Rp 2.000.000', 'dp_persen' => 25,
                'lunas' => false, 'jenis_disarankan' => $sudah < 2000000 ? 'dp' : 'pelunasan',
            ];
        })(),
        'pembayaran' => [], 'pembatalan' => null, 'tagihan_doku' => null,

        // Titipan pemesan, bentuk yang sama dengan PakaiSaldo::ringkas().
        // Bawaannya nol di keduanya; pratinjau titipan menyalakannya.
        'saldo_pemesan' => [
            'nominal' => (int) config('uji.pratinjau.titipan', 0),
            'nominal_teks' => 'Rp '.number_format((int) config('uji.pratinjau.titipan', 0), 0, ',', '.'),
            'jumlah' => (int) config('uji.pratinjau.titipan', 0) > 0 ? 1 : 0,
            'bisa_dipakai' => (int) config('uji.pratinjau.titipan', 0),
            'bisa_dipakai_teks' => 'Rp '.number_format((int) config('uji.pratinjau.titipan', 0), 0, ',', '.'),
        ],
    ], $ubah);
}

/**
 * Tukar ISI komponen di dalam halaman penuh — tag akarnya DIPERTAHANKAN.
 *
 * Salinan kedua dengan sengaja, bukan pemakaian ulang sdTukarKomponen():
 * yang itu tinggal di dalam berkas uji lain, dan me-require berkas uji dari
 * berkas uji mendaftarkan ulang seluruh ujinya di sini.
 */
function pbbTukarIsi(string $penuh, string $tutup, string $buka): string
{
    $isi = fn (string $html) => substr(trim($html), strpos(trim($html), '>') + 1, -strlen('</div>'));

    $sebelum = $isi($tutup);

    expect(substr_count($penuh, $sebelum))->toBe(1);

    return str_replace($sebelum, $isi($buka), $penuh);
}

function pbbTulis(string $nama, string $html): void
{
    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/'.$nama.'.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $html,
    ));
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    config()->set('uji.pratinjau.tagihan_doku', null);
    config()->set('uji.pratinjau.rencana', null);
    config()->set('uji.pratinjau.sudah', 0);
    config()->set('uji.pratinjau.titipan', 0);
    cache()->forget('orcha.rujukan');

    Http::fake([
        '*/bayar-doku' => Http::response(['pesan' => 'Halaman pembayaran dibuatkan.', 'data' => [
            'invoice' => 'OT-0309-BANTU1-DP-01',
            'url' => 'https://bayar.orchajourney.com/inv/OT-0309-BANTU1-DP-01',
            'jenis' => 'dp', 'jenis_label' => 'Uang Muka (DP)',
            // Tidak bulat, dan pokok + kode uniknya ikut: petak "Asalnya"
            // hanya terbit kalau kode uniknya ada, dan petak yang hilang
            // meninggalkan lubang di baris yang sama.
            'nominal' => 2000257, 'nominal_teks' => 'Rp 2.000.257',
            'nominal_pokok' => 2000000, 'kode_unik' => 257,
            'metode' => 'QRIS', 'metode_label' => 'QRIS (semua e-wallet & m-banking)',
            'kedaluwarsa_pada' => '2027-01-02T10:30:00+07:00',
        ]]),
        // Rencana cicilan, DI ATAS cabang pendaftaran/7: tanpa cabang sendiri
        // ia jatuh ke sana dan layar membaca baris pendaftaran sebagai
        // "tidak boleh dicicil" — panelnya hilang dari tangkapan, dan yang
        // terukur bukan halaman yang dipakai orang.
        // Closure, dengan alasan yang sama seperti stub pendaftarannya di
        // bawah: uji bisa menyetel 'rencana' lewat config tanpa mengambil
        // alih seluruh daftar stub.
        '*/pendaftaran/7/angsuran*' => fn () => Http::response(['data' => [
            'maks_termin' => 4, 'min_termin' => 3,
            'maks_cicilan' => 3, 'min_cicilan' => 2,
            'boleh_diangsur' => true, 'lunas' => false,
            'total' => 8000000, 'total_teks' => 'Rp 8.000.000',
            'sisa_teks' => 'Rp 8.000.000', 'ingatkan_hari_sebelum' => 3, 'alasan' => null,
            'pilihan' => [
                ['jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'termin' => [
                    ['urutan' => 1, 'label' => 'Uang muka', 'nominal' => 2000000,
                        'nominal_teks' => 'Rp 2.000.000', 'jatuh_tempo' => '2026-12-28'],
                    ['urutan' => 2, 'label' => 'Cicilan 1', 'nominal' => 3000000,
                        'nominal_teks' => 'Rp 3.000.000', 'jatuh_tempo' => '2027-01-02'],
                    ['urutan' => 3, 'label' => 'Cicilan 2', 'nominal' => 3000000,
                        'nominal_teks' => 'Rp 3.000.000', 'jatuh_tempo' => '2027-01-06'],
                ]],
                ['jumlah_termin' => 4, 'jumlah_cicilan' => 3, 'termin' => [
                    ['urutan' => 1, 'label' => 'Uang muka', 'nominal' => 2000000,
                        'nominal_teks' => 'Rp 2.000.000', 'jatuh_tempo' => '2026-12-28'],
                    ['urutan' => 2, 'label' => 'Cicilan 1', 'nominal' => 2000000,
                        'nominal_teks' => 'Rp 2.000.000', 'jatuh_tempo' => '2027-01-01'],
                    ['urutan' => 3, 'label' => 'Cicilan 2', 'nominal' => 2000000,
                        'nominal_teks' => 'Rp 2.000.000', 'jatuh_tempo' => '2027-01-04'],
                    ['urutan' => 4, 'label' => 'Cicilan 3', 'nominal' => 2000000,
                        'nominal_teks' => 'Rp 2.000.000', 'jatuh_tempo' => '2027-01-07'],
                ]],
            ],
            'rencana' => config('uji.pratinjau.rencana'),
        ]]),
        /*
         | Nilainya CLOSURE, bukan jawaban yang sudah jadi.
         |
         | Http::fake() menambahkan stub, dan yang PERTAMA cocok yang menang —
         | jadi fake kedua di dalam sebuah uji tidak pernah terpakai untuk
         | alamat yang sudah tercakup di sini. Closure dinilai saat
         | permintaannya datang, jadi uji bisa menyetel keadaannya lewat
         | config tanpa harus mengambil alih seluruh daftar stub.
         */
        '*/pendaftaran/7*' => fn () => Http::response(['data' => pendaftaranPratinjauBb(
            array_filter(['tagihan_doku' => config('uji.pratinjau.tagihan_doku')]),
        )]),
        '*/rujukan*' => Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru'],
            'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)', 'pelunasan' => 'Pelunasan'],
            // Nomor rekeningnya DISETEL: tanpa ini jalur transfer tidak pernah
            // tergambar, dan separuh halaman yang diukur tidak ada.
            'pembayaran' => [
                'pelunasan_hari_sebelum' => 5,
                'rekening_admin' => [
                    'bank' => 'BCA', 'nomor' => '8610 2233 4455',
                    'atas_nama' => 'PT Asthana Cipta Mandiri',
                ],
            ],
            'paket_wisata' => [],
            'doku' => ['aktif' => true, 'metode' => [
                ['kode' => 'VIRTUAL_ACCOUNT_BCA', 'label' => 'Virtual Account BCA'],
                ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
            ]],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);
});

test('tulis pratinjau Bantu Bayar pendaftaran', function (string $nama, string $jenis, string $cara, bool $buatkan, int $termin = 0) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    $komponen = fn () => Livewire::actingAs(adminPratinjauBb())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7]);

    $tutup = $komponen();

    $buka = $komponen()->set('bantuJenis', $jenis)->call('pilihCara', $cara);

    if ($termin > 0) {
        $buka->call('pilihTermin', $termin);
    }

    if ($buatkan) {
        $buka->call('buatkanTagihan');
    }

    $penuh = $this->actingAs(adminPratinjauBb())
        ->get('/admin/orcha/pendaftaran/7/bantu-bayar')->assertOk()->getContent();

    // Tanpa livewire.js halamannya mati dan ketujuh angkanya nol karena tidak
    // ada apa pun untuk diukur — bukan karena rapi.
    expect($penuh)->toContain('livewire.js');

    pbbTulis($nama, pbbTukarIsi($penuh, $tutup->html(), $buka->html()));

    // Isinya harus BENAR-BENAR ada: tangkapan yang kehilangan panelnya tetap
    // terukur "bersih".
    $tertulis = file_get_contents(public_path('pratinjau/'.$nama.'.html'));
    expect($tertulis)->toContain('Bu Sri Wahyuni')->toContain('Yang ditagih');
})->with([
    // Jalur transfer: slip rekening + keterangannya, berdampingan.
    ['pendaftaran-bb-transfer', 'pelunasan', 'transfer', false],
    // Jalur DOKU, borangnya saja — kotak pilih channel dan tombolnya.
    ['pendaftaran-bb-doku', 'dp', 'doku', false],
    // Jalur DOKU sesudah tautannya terbit: petak berlabel + bilah tautan.
    ['pendaftaran-bb-jadi', 'dp', 'doku', true],
    // Jenis "Sebagian": satu-satunya keadaan yang memunculkan isian nominal.
    ['pendaftaran-bb-sebagian', 'sebagian', 'doku', false],
    // Panel rencana cicilan, dengan jadwal pilihan yang sedang ditekan.
    ['pendaftaran-bb-cicilan', 'dp', 'doku', false, 4],
]);

test('tulis pratinjau borang catat pembayaran di halaman Bantu Bayar', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan keenam, dan satu-satunya yang membuka ENAM medan sekaligus di
     | halaman yang sudah penuh: borang "catat pembayaran diterima". Diukur
     | sendiri karena yang paling mungkin rusak di sini bukan panel bayarnya,
     | melainkan baris medannya di 390px — dan borang yang tertutup tidak
     | menyumbang satu pun angka tentang itu.
     */
    $komponen = fn () => Livewire::actingAs(adminPratinjauBb())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7]);

    $tutup = $komponen();
    $buka = $komponen()->call('bukaFormulirBayar');

    $penuh = $this->actingAs(adminPratinjauBb())
        ->get('/admin/orcha/pendaftaran/7/bantu-bayar')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    pbbTulis('pendaftaran-bb-catat', pbbTukarIsi($penuh, $tutup->html(), $buka->html()));

    $tertulis = file_get_contents(public_path('pratinjau/pendaftaran-bb-catat.html'));

    // Borangnya benar-benar TERBUKA di tangkapannya: yang tertutup tetap
    // terukur "bersih" karena tidak ada medan untuk ditimpa satu pun.
    expect($tertulis)->toContain('Bank pengirim')->toContain('Bukti transfer');
});

test('tulis pratinjau peringatan tautan DOKU saat jalur transfer dipilih', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan yang ditanyakan pemilik proyek: pemesan minta QRIS, lalu
     | berubah pikiran jadi transfer. Pitanya duduk di antara deret kartu
     | jalur dan slip rekening — tempat paling mudah membuat tata letak
     | melompat, dan satu-satunya keadaan halaman ini yang menampilkan DUA
     | pita bertumpuk (yang ditagih + peringatan).
     */
    config()->set('uji.pratinjau.tagihan_doku', [
        'invoice' => 'OT-0309-BANTU1-DP-01',
        'url' => 'https://bayar.orchajourney.com/inv/OT-0309-BANTU1-DP-01',
        'jenis' => 'dp', 'jenis_label' => 'Uang Muka (DP)',
        'nominal' => 2000257, 'nominal_teks' => 'Rp 2.000.257',
        'nominal_pokok' => 2000000, 'kode_unik' => 257,
        'metode' => 'QRIS', 'metode_label' => 'QRIS (semua e-wallet & m-banking)',
        'kedaluwarsa_pada' => now()->addMinutes(22)->toIso8601String(),
    ]);

    $komponen = fn () => Livewire::actingAs(adminPratinjauBb())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7]);

    $tutup = $komponen();
    $buka = $komponen()->call('pilihCara', 'transfer');

    $penuh = $this->actingAs(adminPratinjauBb())
        ->get('/admin/orcha/pendaftaran/7/bantu-bayar')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    pbbTulis('pendaftaran-bb-ingat', pbbTukarIsi($penuh, $tutup->html(), $buka->html()));

    $tertulis = file_get_contents(public_path('pratinjau/pendaftaran-bb-ingat.html'));

    // Pitanya BENAR-BENAR ada di tangkapannya: yang tidak tergambar tetap
    // terukur "bersih" karena tidak ada apa pun untuk ditimpa.
    expect($tertulis)->toContain('masih bisa dibayar')->toContain('8610 2233 4455');
});

test('tulis pratinjau rencana cicilan yang sudah berlaku', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Satu-satunya keadaan yang menampilkan "Batalkan rencananya" — tombol
     | yang dilaporkan pemilik proyek 24 Des 2026 karena berdiri sempit di
     | kiri baris terakhir. Tanpa pratinjau ini, perubahannya tidak bisa
     | diukur maupun dilihat: kelima pratinjau lain berhenti di keadaan
     | "rencananya belum dibuat".
     */
    config()->set('uji.pratinjau.rencana', [
        'jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'ingatkan_hari_sebelum' => 3,
        'termin' => [
            ['urutan' => 1, 'label' => 'Uang muka', 'nominal' => 2000000,
                'nominal_teks' => 'Rp 2.000.000', 'kurang' => 0, 'kurang_teks' => 'Rp 0',
                'jatuh_tempo' => '2026-12-28', 'jatuh_tempo_teks' => '28 Des 2026',
                'status' => 'lunas'],
            ['urutan' => 2, 'label' => 'Cicilan 1', 'nominal' => 3000000,
                'nominal_teks' => 'Rp 3.000.000', 'kurang' => 3000000,
                'kurang_teks' => 'Rp 3.000.000', 'jatuh_tempo' => '2027-01-02',
                'jatuh_tempo_teks' => '2 Jan 2027', 'status' => 'menunggu'],
            ['urutan' => 3, 'label' => 'Cicilan 2', 'nominal' => 3000000,
                'nominal_teks' => 'Rp 3.000.000', 'kurang' => 3000000,
                'kurang_teks' => 'Rp 3.000.000', 'jatuh_tempo' => '2027-01-06',
                'jatuh_tempo_teks' => '6 Jan 2027', 'status' => 'menunggu'],
        ],
    ]);

    $komponen = fn () => Livewire::actingAs(adminPratinjauBb())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7]);

    $tutup = $komponen();
    $buka = $komponen()->set('bantuJenis', 'angsuran');

    $penuh = $this->actingAs(adminPratinjauBb())
        ->get('/admin/orcha/pendaftaran/7/bantu-bayar')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    pbbTulis('pendaftaran-bb-batal', pbbTukarIsi($penuh, $tutup->html(), $buka->html()));

    $tertulis = file_get_contents(public_path('pratinjau/pendaftaran-bb-batal.html'));

    // Tombolnya BENAR-BENAR tergambar; yang tidak ada tetap terukur "bersih".
    expect($tertulis)->toContain('Batalkan rencananya')->toContain('sw-cicilan-batal');
});

test('tulis pratinjau borang dengan bukti yang sudah terpilih', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan ketujuh: kotak unggah yang SUDAH berisi.
     |
     | Diukur sendiri karena bentuknya berbeda sama sekali dari kotak kosong —
     | petak gambar, nama berkas yang boleh panjang, dan tombol buang di
     | ujung. Nama berkas panjang di kolom sepertiga lebar adalah cara paling
     | mudah membuat barisnya melebar mendatar, dan itu tidak terlihat sama
     | sekali pada tangkapan kotak kosong.
     */
    /*
     | Petaknya TIDAK akan tergambar di tangkapan ini, dan itu disengaja.
     |
     | Alamat dari temporaryUrl() dilayani rute Livewire yang menuntut sesi
     | login; tangkapan statis dibuka tanpa kuki apa pun, jadi ia membalas
     | 401 — terukur dengan curl, bukan dikira. Tanpa penangkap galat di
     | markahnya yang tergambar glif "gambar rusak" bawaan peramban di dalam
     | borang uang, yang terbaca seolah BUKTINYA yang rusak.
     |
     | Jadi yang diukur di sini justru bentuk mundurnya — dan ketujuh angka
     | tidak menyentuhnya sama sekali: mereka melaporkan BERSIH untuk glif
     | rusak itu juga. Yang menemukannya mata, pada PNG-nya.
     */
    $komponen = fn () => Livewire::actingAs(adminPratinjauBb())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7]);

    $tutup = $komponen();
    $buka = $komponen()
        ->call('bukaFormulirBayar')
        ->set('buktiBayar', \Illuminate\Http\UploadedFile::fake()
            ->image('mutasi-bca-25-desember-2026.jpg', 900, 600));

    $penuh = $this->actingAs(adminPratinjauBb())
        ->get('/admin/orcha/pendaftaran/7/bantu-bayar')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    pbbTulis('pendaftaran-bb-bukti', pbbTukarIsi($penuh, $tutup->html(), $buka->html()));

    $tertulis = file_get_contents(public_path('pratinjau/pendaftaran-bb-bukti.html'));

    // Benar-benar dalam keadaan TERISI: kotak kosong yang tertangkap akan
    // terukur bersih dan tidak menyebut apa pun tentang bentuk ini.
    expect($tertulis)->toContain('mutasi-bca-25-desember-2026.jpg')
        ->toContain('buangBuktiBayar')
        ->not->toContain('Pilih gambar');
});

test('tulis pratinjau uang muka yang terbantu titipan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan kedelapan: pemesan yang sudah dibantu titipan Rp 500.000 atas
     | uang muka Rp 2.000.000.
     |
     | Diukur sendiri karena di sinilah keterangan pil "Yang ditagih" mencapai
     | bentuk TERPANJANGNYA — "Rp 1.500.000 · sisa uang mukanya, dari
     | Rp 2.000.000" — dan pil itu duduk tiga sebaris di kartu yang sama.
     | Kelima pratinjau lama berhenti di keadaan "belum ada uang masuk", jadi
     | tidak satu pun dari mereka menyebut apa pun tentang bentuk ini.
     */
    config()->set('uji.pratinjau.sudah', 500000);

    $komponen = fn () => Livewire::actingAs(adminPratinjauBb())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7]);

    $tutup = $komponen();
    $buka = $komponen()->set('bantuJenis', 'dp')->call('pilihCara', 'doku');

    $penuh = $this->actingAs(adminPratinjauBb())
        ->get('/admin/orcha/pendaftaran/7/bantu-bayar')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    pbbTulis('pendaftaran-bb-titipan', pbbTukarIsi($penuh, $tutup->html(), $buka->html()));

    $tertulis = file_get_contents(public_path('pratinjau/pendaftaran-bb-titipan.html'));

    // Keterangan panjangnya BENAR-BENAR tergambar; tanpa itu yang terukur
    // cuma keadaan bawaan sekali lagi.
    expect($tertulis)->toContain('sisa uang mukanya, dari Rp 2.000.000')
        ->toContain('Rp 1.500.000');
});

test('tulis pratinjau pita titipan yang belum dipakai', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Keadaan kesembilan: pemesan punya titipan Rp 1.750.000 yang BELUM
     | dipakai, di halaman tempat tagihannya dibuat.
     |
     | Diukur sendiri karena pita ini satu-satunya di halaman ini yang
     | memuat TOMBOL di dalam pitanya — kedelapan tangkapan lain hanya punya
     | pita berisi kalimat. Tombol di ujung kanan baris adalah bentuk yang
     | sudah dua kali dilaporkan pemilik proyek meninggalkan lubang di layar
     | ini, jadi tempatnya harus diukur, bukan dikira.
     */
    config()->set('uji.pratinjau.titipan', 1750000);

    $komponen = fn () => Livewire::actingAs(adminPratinjauBb())
        ->test(OrchaPendaftaranBantuBayar::class, ['pendaftaran' => 7]);

    $tutup = $komponen();
    $buka = $komponen()->set('bantuJenis', 'dp')->call('pilihCara', 'doku');

    $penuh = $this->actingAs(adminPratinjauBb())
        ->get('/admin/orcha/pendaftaran/7/bantu-bayar')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    pbbTulis('pendaftaran-bb-pita-titipan', pbbTukarIsi($penuh, $tutup->html(), $buka->html()));

    $tertulis = file_get_contents(public_path('pratinjau/pendaftaran-bb-pita-titipan.html'));

    // Pitanya BENAR-BENAR tergambar beserta tombolnya; yang tidak ada tetap
    // terukur "bersih" karena tidak ada apa pun untuk ditimpa.
    expect($tertulis)->toContain('Pemesan ini punya titipan')
        ->toContain('data-action="pakaiTitipan"')
        ->toContain('Rp 1.750.000');
});
