<?php

/*
 | ALAT UKUR, bukan penjaga: ia menulis tangkapan HTML lembar serah terima
 | "Rombongan terdaftar" ke public/pratinjau supaya bisa dipotret dan DIUKUR.
 | Tanpa PRATINJAU=1 ia dilewati.
 |
 |   npm run build                                        # DULU, baru tangkapannya
 |   PRATINJAU=1 php artisan test --filter=PratinjauDaftarkanHasil
 |   tests/browser/ukur-pratinjau.sh daftarkan-hasil-siap daftarkan-hasil-lokal
 |
 | Lembar serahnya hanya muncul SESUDAH sebuah perbuatan (simpan), jadi tidak
 | ada URL yang merendernya — isinya ditukar ke dalam halaman penuh dengan
 | pola yang sama seperti PratinjauSewaBayarTest. Batasnya juga sama: karena
 | tag akar beserta wire:snapshot-nya milik keadaan SEBELUM simpan, berkas
 | ini sah untuk mengukur TATA LETAK dan tidak sah untuk menjawab "apakah
 | medan ini tergambar terisi".
 |
 | TIRUAN HTTP-nya DISALIN ke sini, tidak diambil lewat require_once dari
 | OrchaDaftarkanRombonganTest. Itu sudah dicoba dan gagal diam-diam: fungsi
 | biasa (adminRombongan, isiRombongan) memang ikut terbawa, tetapi beforeEach
 | Pest TERIKAT pada berkas yang memanggilnya — jadi Http::fake dan
 | config('orcha.url') tidak pernah terpasang di berkas ini. Akibatnya simpan
 | gagal TANPA galat validasi (assertHasNoErrors tetap hijau), $hasil tetap
 | kosong, dan tangkapannya berisi FORMULIR — sementara penegasan
 | toContain('Rombongan terdaftar') tetap lolos karena kalimat itu juga ada
 | di komentar CSS yang ikut terender. Salah-lulus, persis jenis yang paling
 | mahal. Karena itu jarumnya kini '>Salin tautan<': markup, bukan komentar.
 */

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function adminPratinjauRombongan(): User
{
    $role = Role::create(['name' => 'uji-pratinjau-romb-'.uniqid(), 'description' => 'Peran uji pratinjau']);

    $role->permissions()->attach(Permission::firstOrCreate(
        ['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']
    )->id);

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.siap-pendaftaran');

    Http::fake(function ($permintaan) {
        if (str_contains($permintaan->url(), '/rab/siap-pendaftaran')) {
            // Bawaannya KOSONG — itu keadaan yang terpotret 23 Des 2026, dan
            // pratinjau yang selalu punya RAB tidak pernah memperlihatkannya.
            return Http::response(['data' => config('uji.rab_siap', [])]);
        }

        if (str_contains($permintaan->url(), '/pelanggan')) {
            return Http::response(['data' => [], 'meta' => []]);
        }

        /*
         | Kedua cabang di atas cabang POST /pendaftaran — alamatnya memuat
         | "/pendaftaran" juga, dan Http::fake memulangkan yang cocok lebih
         | dulu. Ditaruh di bawah, keduanya tidak pernah terpakai dan panel
         | bantu bayar terpotret tanpa angka.
         */
        /*
         | Cabang /angsuran DI ATAS cabang /pendaftaran mana pun: alamatnya
         | memuat "/pendaftaran/12/angsuran", dan Http::fake memulangkan yang
         | cocok lebih dulu. Ditaruh di bawah, panel cicilan terpotret tanpa
         | satu pun pilihan — tangkapan yang melaporkan tujuh angka nol untuk
         | sesuatu yang tidak pernah tergambar.
         |
         | Isinya dari config('uji.angsuran'): pratinjau lain TIDAK boleh
         | ikut menumbuhkan panelnya, karena keadaan bawaan rombongan ini
         | (berangkat 30 hari lagi, tenggat H-5, jarak termin 14 hari) memang
         | cuma memuat dua termin — dan itu pun keadaan yang berbeda.
         */
        if (str_contains($permintaan->url(), '/angsuran')) {
            if ($permintaan->method() === 'POST') {
                return Http::response(['pesan' => 'Rencana cicilan dibuat.', 'data' => []]);
            }

            return Http::response(['data' => config('uji.angsuran', [
                'boleh_diangsur' => false,
                'alasan' => 'rombongan ini berangkat 30 hari lagi; cicilan butuh jarak 14 hari antar termin.',
                'pilihan' => [],
                'rencana' => null,
            ])]);
        }

        if (str_contains($permintaan->url(), '/bayar-doku')) {
            return Http::response(['data' => [
                'url' => 'https://sandbox.doku.com/bayar/OT2312WRZXE8',
                'kedaluwarsa_teks' => '30 menit',
                'nominal_teks' => 'Rp 7.875.000',
            ]]);
        }

        /*
         | Posisi tagihan rombongan yang baru tercatat. Angkanya sengaja
         | SEPANJANG yang sungguhan — 42 anak, puluhan juta — karena lebar
         | pil "Yang ditagih sekarang" ditentukan angka terpanjangnya, dan
         | contoh ratusan ribu tidak pernah memperlihatkan cacatnya.
         |
         | 25%, bukan 30%: study tour memakai dp_persen_study_tour.
         */
        /*
         | Perkiraan yang MENERIMA kode rujukannya, dinyalakan per pratinjau.
         |
         | Keterangan berikon di bawah isian — centang hijau rujukan, panah
         | "N berangkat, M ditagih" — tidak bisa ditumbuhkan dari isian saja:
         | yang pertama butuh Orcha menyatakan kodenya sah. Tanpa cabang ini
         | kelima keterangan berikon di layar ini tidak punya tangkapan sama
         | sekali, dan justru di situlah ikonnya dulu mengalir sebagai kata
         | pertama kalimat.
         */
        if (str_contains($permintaan->url(), '/pendaftaran/perkiraan') && config('uji.rujukan_sah')) {
            return Http::response(['data' => [
                'total' => 31_500_000,
                'rujukan_sah' => true,
                'rujukan_kode' => 'BUDI-K7QM',
                'rujukan_nama' => 'Budi Santoso (Mitra Yogyakarta)',
                'rujukan_potongan' => 250_000,
                'rujukan_imbalan' => 150_000,
            ]]);
        }

        if (preg_match('#/pendaftaran/\d+$#', $permintaan->url()) && $permintaan->method() === 'GET') {
            return Http::response(['data' => [
                'tagihan' => [
                    'total' => 31_500_000, 'total_teks' => 'Rp 31.500.000',
                    'sudah' => 0, 'sudah_teks' => 'Rp 0',
                    'sisa' => 31_500_000, 'sisa_teks' => 'Rp 31.500.000',
                    'dp' => 7_875_000, 'dp_teks' => 'Rp 7.875.000', 'dp_persen' => 25,
                    'lunas' => false, 'jenis_disarankan' => 'dp',
                ],
                /*
                 | Titipan pemesannya, dinyalakan per pratinjau.
                 |
                 | Bawaannya KOSONG: pita titipan yang ikut terbit di keenam
                 | tangkapan lain mengubah tinggi kartu "Yang ditagih" di
                 | semuanya, dan angka yang berubah tanpa ada yang memintanya
                 | membuat tangkapan lama tidak bisa dibandingkan lagi.
                 */
                'saldo_pemesan' => config('uji.saldo_pemesan', []),
            ]]);
        }

        if (str_contains($permintaan->url(), '/pendaftaran') && $permintaan->method() === 'POST') {
            /*
             | Penolakan KEMBARAN, dinyalakan per pratinjau.
             |
             | Kotaknya hanya tergambar sesudah Orcha menolak dengan 422 yang
             | membawa kunci "kembaran" — tidak ada satu pun keadaan layar
             | yang bisa menumbuhkannya dari isian saja. Tanpa cabang ini,
             | kotak yang terpotret 24 Des 2026 dengan lubang di baris
             | tombolnya tidak punya tangkapan sama sekali, dan tujuh
             | angkanya tidak pernah menyentuhnya.
             */
            if (config('uji.kembaran')) {
                return Http::response([
                    'pesan' => 'Nomor ini sudah punya pendaftaran OT-2412-8KDTBM (joko, 1 orang) '
                        .'di paket dan tanggal yang sama, dibuat 2 jam yang lalu. Kalau ini memang '
                        .'rombongan kedua, kirim ulang dengan menyatakannya.',
                    'kembaran' => ['id' => 44, 'kode' => 'OT-2412-8KDTBM'],
                ], 422);
            }

            return Http::response(['data' => [
                'id' => 12, 'kode' => 'OT-2312-WRZXE8', 'nama' => 'Panitia SMA 3 Yogyakarta',
                'whatsapp' => '081234567890', 'jumlah_peserta' => 42,
                'paket' => ['id' => 5, 'nama' => 'Study Tour SMA 3 — Bali 4H3M', 'titik_jemput' => []],
                'keuntungan' => ['omzet' => 31500000],
                'tautan_kesehatan' => config('uji.tautan_kesehatan',
                    'https://orchajourney.com/riwayat-kesehatan?kode=OT-2312-WRZXE8'),
            ]], 201);
        }

        return Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru'],
            /*
             | Kedua jalur bayar HIDUP di pratinjau: panel yang hendak diukur
             | justru hilang kalau Orcha tidak menawarkan satu pun, dan
             | tangkapan tanpa panel melaporkan tujuh angka nol untuk sesuatu
             | yang tidak pernah tergambar. Salah-lulus, jenis yang sama
             | dengan popup foto bukti.
             */
            'pembayaran' => [
                'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1400012345678', 'atas_nama' => null],
                'atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
            ],
            'doku' => [
                'aktif' => true,
                'metode' => [
                    ['kode' => 'QRIS', 'label' => 'QRIS (semua e-wallet & m-banking)'],
                    ['kode' => 'VA_BCA', 'label' => 'Virtual Account BCA'],
                ],
            ],
            'paket_wisata' => [
                /*
                 | Hari berangkatnya bisa digeser pratinjau cicilan.
                 |
                 | Bukan kenyamanan: berapa termin yang MUAT ditentukan jarak
                 | sampai tenggat pelunasan (H-5), jadi rombongan yang
                 | berangkat 30 hari lagi cuma memuat dua termin. Tangkapan
                 | yang memperlihatkan tiga pilihan sambil menyebut tanggal
                 | berangkat 30 hari lagi adalah tangkapan yang berbohong
                 | tentang aturannya sendiri.
                 */
                ['id' => 5, 'nama' => 'Study Tour SMA 3 — Bali 4H3M', 'kategori' => 'study_tour',
                    'tanggal_berangkat' => now()->addDays((int) config('uji.berangkat_hari', 30))->toDateString()],
                ['id' => 6, 'nama' => 'Open Trip Banyuwangi', 'kategori' => 'open_trip',
                    'tanggal_berangkat' => now()->addDays(10)->toDateString(),
                    // Open trip MENJUAL titik jemputnya; tanpa daftar ini
                    // pratinjaunya tidak memuat pemilih yang hendak diukur.
                    'titik_jemput' => ['Terminal Jombor Jogja', 'Masjid Agung Klaten'],
                    /*
                     | Open trip yang PUNYA RAB — keadaan sebenarnya di lapangan,
                     | dan kalimat kartu 1 yang paling panjang (ia menyebut kode
                     | RAB-nya). Tanpa blok ini pratinjaunya mengukur cabang
                     | "paketnya belum punya RAB", yang justru paling pendek.
                     */
                    'rab' => ['kode' => 'RAB-2612-4FXU', 'disetujui' => true,
                        'status_label' => 'Disetujui', 'per_keberangkatan' => true]],
                ['id' => 7, 'nama' => 'Private Trip Premium', 'kategori' => 'private_trip',
                    'tanggal_berangkat' => null],
                ['id' => 12, 'nama' => 'Gathering Kaliurang 2H1M', 'kategori' => 'event_kantor',
                    'tanggal_berangkat' => null],
                /*
                 | Keadaan yang terpotret 23 Des 2026, dan yang sebelum ini
                 | tidak ditirukan satu pun pratinjau: paket BERTANGGAL BANYAK
                 | (jadi kolom tanggal ikut tergelar) yang BELUM lahir dari RAB
                 | (jadi kotak kuningnya ikut tergelar). Hanya di susunan itu
                 | lubang di sebelah kotak kuning bisa terjadi — pratinjau lain
                 | berkolom tunggal, dan di sana kotaknya memang selebar baris.
                 |
                 | Namanya sengaja sepanjang nama sungguhan: "Open Trip Dieng
                 | Sunrise (UJI COBA)" itulah yang terpotong jadi "· 21 D" di
                 | pemilihnya.
                 */
                ['id' => 10, 'nama' => 'Open Trip Dieng Sunrise (UJI COBA)', 'kategori' => 'open_trip',
                    'tanggal_berangkat' => now()->addDays(21)->toDateString(),
                    'titik_jemput' => ['Terminal Jombor Jogja'],
                    'rab' => null,
                    'keberangkatan' => [
                        ['id' => 101, 'tanggal_berangkat' => now()->addDays(21)->toDateString(),
                            'rentang_tanggal' => now()->addDays(21)->translatedFormat('j M').' – '.
                                now()->addDays(23)->translatedFormat('j M Y'),
                            'aktif' => true, 'penuh' => false, 'sisa_kursi' => 12],
                        ['id' => 102, 'tanggal_berangkat' => now()->addDays(28)->toDateString(),
                            'rentang_tanggal' => now()->addDays(28)->translatedFormat('j M').' – '.
                                now()->addDays(30)->translatedFormat('j M Y'),
                            'aktif' => true, 'penuh' => false, 'sisa_kursi' => 20],
                        ['id' => 103, 'tanggal_berangkat' => now()->addDays(35)->toDateString(),
                            'rentang_tanggal' => now()->addDays(35)->translatedFormat('j M').' – '.
                                now()->addDays(37)->translatedFormat('j M Y'),
                            'aktif' => true, 'penuh' => false, 'sisa_kursi' => 8],
                    ]],
            ],
        ]]);
    });
});

/**
 * Jawaban /angsuran untuk rombongan 31,5 juta yang berangkat 120 hari lagi.
 *
 * Angkanya DIHITUNG seperti RencanaAngsuran menghitungnya, tidak dikarang:
 * uang muka 25% = 7.875.000 (study tour), sisanya 23.625.000 dibagi rata ke
 * bawah per seribu, dan pembulatannya diserap termin terakhir supaya
 * jumlahnya pas. Jadwal pratinjau yang tidak pernah berjumlah total adalah
 * jadwal yang tidak bisa dipakai memeriksa lebar kolom angkanya.
 */
function jadwalPratinjauCicilan(int $termin): array
{
    $dp = 7_875_000;
    $sisa = 31_500_000 - $dp;
    $banyak = $termin - 1;
    $per = (int) (floor($sisa / $banyak / 1000) * 1000);

    // Tenggat pelunasan H-5, termin pertama besok, yang terakhir mendarat
    // tepat di tenggat — sama dengan RencanaAngsuran::susun().
    $mulai = now()->addDay()->startOfDay();
    $rentang = $mulai->diffInDays(now()->addDays(120 - 5)->startOfDay(), false);

    $baris = [[
        'urutan' => 1, 'label' => 'Uang muka 25%', 'nominal' => $dp,
        'nominal_teks' => 'Rp '.number_format($dp, 0, ',', '.'),
        'jatuh_tempo' => $mulai->toDateString(),
    ]];

    for ($i = 1; $i <= $banyak; $i++) {
        $nominal = $i === $banyak ? $sisa - ($per * ($banyak - 1)) : $per;

        $baris[] = [
            'urutan' => $i + 1, 'label' => 'Angsuran ke-'.$i, 'nominal' => $nominal,
            'nominal_teks' => 'Rp '.number_format($nominal, 0, ',', '.'),
            'jatuh_tempo' => $mulai->copy()->addDays((int) round($rentang * $i / $banyak))->toDateString(),
        ];
    }

    return $baris;
}

test('tulis pratinjau lembar serah Rombongan terdaftar', function (string $nama, bool $lokal, string $jalur = '', string $cicilan = '') {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Dua keadaan panel cicilan, dan tata letaknya berbeda sama sekali:
     |  - 'pilih' : rencananya BELUM dibuat — deretan tombol pilihan plus
     |              jadwal yang diperlihatkan sebelum disepakati;
     |  - 'jadi'  : rencananya SUDAH ada — cuma jadwalnya, tanpa tombol.
     */
    if ($cicilan !== '') {
        config()->set('uji.berangkat_hari', 120);

        $pilihan = collect([2, 3, 4])->map(fn (int $t) => [
            'jumlah_termin' => $t,
            'jumlah_cicilan' => $t - 1,
            'termin' => jadwalPratinjauCicilan($t),
        ])->all();

        config()->set('uji.angsuran', [
            'maks_termin' => 4, 'min_termin' => 2,
            'maks_cicilan' => 3, 'min_cicilan' => 1,
            'boleh_diangsur' => true, 'lunas' => false,
            'total' => 31_500_000, 'total_teks' => 'Rp 31.500.000',
            'sisa_teks' => 'Rp 31.500.000', 'alasan' => null,
            'pilihan' => $pilihan,
            'rencana' => $cicilan === 'jadi'
                ? ['jumlah_termin' => 3, 'jumlah_cicilan' => 2, 'total' => 31_500_000,
                    'termin' => jadwalPratinjauCicilan(3)]
                : null,
        ]);
    }

    /*
     | Dua keadaan, dan keduanya perlu diukur:
     |  - 'siap'  : tautannya alamat publik, pita merah tidak terbit;
     |  - 'lokal' : tautannya menunjuk 127.0.0.1, pita merah TERBIT — pita
     |              itulah yang 23 Des 2026 terpotret pecah jadi empat kolom.
     */
    config()->set('uji.tautan_kesehatan', $lokal
        ? 'http://127.0.0.1:8001/riwayat-kesehatan?kode=OT-2312-WRZXE8'
        : 'https://orchajourney.com/riwayat-kesehatan?kode=OT-2312-WRZXE8');

    $penuh = $this->actingAs(adminPratinjauRombongan())
        ->get('/admin/orcha/pendaftaran/daftarkan')->assertOk()->getContent();

    // Tanpa ini Alpine tidak jalan di peramban dan seluruh x-cloak tetap
    // tersembunyi — halamannya melaporkan tujuh angka yang kelihatan sah.
    expect($penuh)->toContain('livewire.js');

    $tertutup = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)->html();

    $terbuka = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Panitia SMA 3 Yogyakarta')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 3)
        ->set('peserta', [
            ['nama' => 'Budi', 'titik_jemput' => 'Sekolah'],
            ['nama' => 'Sari', 'titik_jemput' => 'Sekolah'],
            ['nama' => 'Rian', 'titik_jemput' => 'Sekolah'],
        ])
        ->call('simpan');

    /*
     | Jalur bayarnya DIBUKA di pratinjau, satu tangkapan per jalur.
     |
     | Panel yang tertutup tidak punya tata letak untuk diukur — dan itulah
     | tepatnya cacat yang pernah lolos di popup foto bukti: tujuh angka nol
     | dilaporkan untuk sesuatu yang tidak pernah terbentuk. Jalur DOKU
     | sekalian dibuatkan tagihannya, karena panel hasil tautannya baris
     | ketiga dari grid yang sama dan hanya muncul sesudah tombolnya ditekan.
     */
    if ($jalur !== '') {
        $terbuka->call('pilihBantuCara', $jalur);
    }

    if ($jalur === 'doku') {
        $terbuka->call('buatkanTagihan');
    }

    // Satu pilihan DITEKAN: jadwalnya baru tergelar sesudah itu, dan jadwal
    // itulah bagian terpanjang dari panel ini. Tanpa tekanan ini yang
    // terpotret cuma deretan tombolnya.
    if ($cicilan === 'pilih') {
        $terbuka->call('pilihTermin', 3);
    }

    $terbuka = $terbuka->html();

    // Panelnya BENAR-BENAR terbentuk — jarumnya markup, bukan judul yang
    // tergambar walau Orcha tidak mengizinkan satu pun cicilan.
    if ($cicilan !== '') {
        expect($terbuka)->toContain('class="sw-cicilan"')
            ->toContain('class="sw-cicilan-jadwal"');
    }

    if ($cicilan === 'pilih') {
        expect($terbuka)->toContain('class="sw-cicilan-pilih"')
            ->toContain('Boleh dicicil sampai 3×.');
    }

    if ($cicilan === 'jadi') {
        expect($terbuka)->toContain('Dicicil 2× — rencananya sudah dibuat.')
            ->not->toContain('class="sw-cicilan-pilih"');
    }

    // Jarum MARKUP, bukan kalimat yang juga ada di komentar CSS.
    expect($terbuka)->toContain('>Salin tautan<');

    // Panelnya BENAR-BENAR terbentuk — jarumnya markup jalurnya sendiri,
    // bukan judul seksinya yang tergambar walau jalurnya tertutup.
    if ($jalur === 'transfer') {
        expect($terbuka)->toContain('class="sw-rek-nomor"');
    }

    if ($jalur === 'doku') {
        expect($terbuka)->toContain('id="dk-bantu-metode"')
            ->toContain('sandbox.doku.com');
    }

    $isi = fn (string $html) => substr(trim($html), strpos(trim($html), '>') + 1, -strlen('</div>'));

    $sebelum = $isi($tertutup);
    expect(substr_count($penuh, $sebelum))->toBe(1);

    $halaman = str_replace($sebelum, $isi($terbuka), $penuh);
    expect($halaman)->toContain('>Salin tautan<');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    $berkas = $dir.'/daftarkan-hasil-'.$nama.'.html';

    file_put_contents($berkas, str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(filesize($berkas))->toBeGreaterThan(20000);
})->with([
    'tautan publik' => ['siap', false, ''],
    'tautan mesin lokal' => ['lokal', true, ''],
    'jalur transfer terbuka' => ['transfer', false, 'transfer'],
    'jalur doku terbuka' => ['doku', false, 'doku'],
    'cicilan belum dibuat' => ['cicilan', false, '', 'pilih'],
    'cicilan sudah dibuat' => ['cicilan-jadi', false, '', 'jadi'],
]);

test('tulis pratinjau formulir Daftarkan Rombongan apa adanya', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Halaman penuh TANPA penukaran isi apa pun — snapshot Livewire-nya asli,
     | jadi $wire hidup sepenuhnya di peramban.
     |
     | Dipakai untuk membuktikan hal yang tidak bisa dijawab uji PHP mana pun:
     | apakah wire:click="namaAksi" benar-benar MEMANGGIL sesuatu. Uji PHP
     | memanggil metodenya langsung lewat ->call(), jadi ia melewati sisi JS
     | seluruhnya dan tetap hijau walau tombolnya mati di layar.
     */
    $penuh = $this->actingAs(adminPratinjauRombongan())
        ->get('/admin/orcha/pendaftaran/daftarkan')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js')->toContain('wire:snapshot');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/daftarkan-formulir.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $penuh
    ));

    expect(filesize($dir.'/daftarkan-formulir.html'))->toBeGreaterThan(20000);
});

test('tulis pratinjau kartu RAB saat daftarnya BERISI', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Pasangan dari daftarkan-formulir, yang daftarnya kosong.
     |
     | Kedua keadaan kartu 1 harus diukur, dan keduanya bentuknya berbeda:
     | yang kosong tidak punya pemilih sama sekali, yang berisi punya pemilih
     | PLUS panel angka RAB terpilih. Mengukur satu saja berarti separuh kartu
     | itu tidak pernah dilihat alat ukur mana pun.
     |
     | RAB-nya sekalian DIPILIH: panel angkanya — lima sel berderet — hanya
     | terbit sesudah ada yang terpilih, dan di situlah sel yang menyempit
     | paling mungkin memotong angkanya.
     */
    config()->set('uji.rab_siap', [[
        'id' => 77, 'kode' => 'RAB-2612-4FXU', 'judul' => 'Study Tour SMA 3 Yogyakarta — Bali 4H3M',
        'jenis' => 'private', 'jenis_label' => 'Private Trip',
        'nama_pelanggan' => 'Panitia SMA 3 Yogyakarta',
        'jumlah_peserta' => 42, 'tanggal_teks' => '12 Jan 2027',
        'harga_jual' => 750000, 'harga_modal' => 500000, 'biaya_tetap' => 0,
        'modal_total' => 21000000, 'untung' => 10500000,
        'punya_paket' => false, 'terpakai' => null, 'peserta_cocok' => true,
    ]]);

    $penuh = $this->actingAs(adminPratinjauRombongan())
        ->get('/admin/orcha/pendaftaran/daftarkan')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $tertutup = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)->html();

    $terisi = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('rabId', '77')
        ->html();

    // Jarum MARKUP — kalimat biasa ikut terbaca di komentar CSS yang dirender.
    expect($terisi)->toContain('wire:model.live="rabId"')
        ->toContain('wire:click="lepasRab"');

    $isi = fn (string $html) => substr(trim($html), strpos(trim($html), '>') + 1, -strlen('</div>'));

    $sebelum = $isi($tertutup);
    expect(substr_count($penuh, $sebelum))->toBe(1);

    $halaman = str_replace($sebelum, $isi($terisi), $penuh);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/daftarkan-rab-ada.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(filesize($dir.'/daftarkan-rab-ada.html'))->toBeGreaterThan(20000);
});

test('tulis pratinjau formulir per jenis rombongan', function (string $nama, string $jenis, string $paketId) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Satu berkas per jenis — karena yang berubah justru JUMLAH isian
     | yang tergelar, dan itulah yang paling mungkin meninggalkan lubang.
     |
     | Kartu 4 yang paling rawan: tiga kolom col-lg-4 di study tour (jumlah,
     | pendamping, total) tinggal DUA di jenis lain, dan dua isian yang tetap
     | selebar sepertiga menyisakan ruang kosong selebar sepertiga kartu —
     | persis cacat yang dulu melahirkan kotak Total tagihan di sana.
     */
    $penuh = $this->actingAs(adminPratinjauRombongan())
        ->get('/admin/orcha/pendaftaran/daftarkan')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $tertutup = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)->html();

    $terisi = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->call('pilihKategori', $jenis)
        ->set('tanpaRab', true)
        ->set('paketId', $paketId)
        ->set('nama', 'Panitia SMA 3 Yogyakarta')
        ->set('whatsapp', '081234567890')
        ->set('hargaJual', '1.250.000')
        ->set('jumlahPeserta', 3)
        ->set('peserta', [
            ['nama' => 'Budi Santoso', 'titik_jemput' => 'Halaman sekolah', 'jenis_kelamin' => 'L'],
            ['nama' => 'Sari Dewi', 'titik_jemput' => 'Halaman sekolah', 'jenis_kelamin' => 'P'],
            ['nama' => 'Rian Pratama', 'titik_jemput' => 'Halaman sekolah', 'jenis_kelamin' => 'L'],
        ])
        ->html();

    // Jarum MARKUP: kalimat biasa ikut terbaca di komentar CSS yang memang
    // dirender, dan jarum berbasis kalimat pernah lolos hampa lewat situ.
    expect($terisi)->toContain('wire:click="simpan"');

    $isi = fn (string $html) => substr(trim($html), strpos(trim($html), '>') + 1, -strlen('</div>'));

    $sebelum = $isi($tertutup);
    expect(substr_count($penuh, $sebelum))->toBe(1);

    $halaman = str_replace($sebelum, $isi($terisi), $penuh);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    $berkas = $dir.'/daftarkan-'.$nama.'.html';

    file_put_contents($berkas, str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(filesize($berkas))->toBeGreaterThan(20000);
})->with([
    'study tour' => ['study-tour', 'study_tour', '5'],
    'private trip' => ['private-trip', 'private_trip', '7'],
    'open trip' => ['open-trip', 'open_trip', '6'],
    // Jenis keempat: pita tabnya yang paling rawan di sini. Tiga ruas
    // membagi lebar kartu masing-masing ~280px; empat ruas memangkasnya
    // jadi ~210px, dan "Event Kantor" beserta angkanya butuh ±110px.
    'event kantor' => ['event-kantor', 'event_kantor', '12'],
    // Dua kolom + paket tanpa RAB: susunan yang melahirkan lubangnya.
    'open trip bertanggal' => ['open-trip-tanggal', 'open_trip', '10'],
]);

test('tulis pratinjau kotak kembaran', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Kotak "Nomor ini sudah pernah didaftarkan di trip yang sama" tidak bisa
     | ditumbuhkan dari isian: ia hanya terbit sesudah Orcha menolak dengan
     | 422 berkunci "kembaran". Jadi sebelum tangkapan ini ia satu-satunya
     | blok di layar Daftarkan yang tidak pernah terukur — dan di situlah
     | tiga tombolnya membungkus dengan flex-wrap, menyisakan lubang selebar
     | separuh kotak di baris kedua. Terpotret 24 Des 2026.
     */
    config()->set('uji.kembaran', true);

    $penuh = $this->actingAs(adminPratinjauRombongan())
        ->get('/admin/orcha/pendaftaran/daftarkan')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $tertutup = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)->html();

    $terbuka = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Panitia SMA 3 Yogyakarta')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 3)
        ->call('simpan')
        ->html();

    // Kotaknya BENAR-BENAR terbentuk — jarumnya markup, bukan kalimat yang
    // juga hidup di komentar CSS blok itu.
    expect($terbuka)->toContain('class="dk-kembar mt-4"')
        ->toContain('class="dk-kembar-aksi"');

    $isi = fn (string $html) => substr(trim($html), strpos(trim($html), '>') + 1, -strlen('</div>'));

    $sebelum = $isi($tertutup);
    expect(substr_count($penuh, $sebelum))->toBe(1);

    $halaman = str_replace($sebelum, $isi($terbuka), $penuh);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/daftarkan-kembaran.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(filesize($dir.'/daftarkan-kembaran.html'))->toBeGreaterThan(20000);
});

test('tulis pratinjau keterangan berikon di bawah isian', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Lima keterangan di layar ini punya ikon di depan kalimatnya, dan
     | sebelum tangkapan ini tidak satu pun pratinjau memperlihatkannya:
     | centang rujukan butuh Orcha menyatakan kodenya sah, panah "N
     | berangkat, M ditagih" butuh peserta gratis yang sudah diisi. Jadi
     | justru blok yang cacatnya terpotret pemilik proyek 24 Des 2026 —
     | ikon yang mengalir sebagai kata pertama, baris kedua menyelinap ke
     | bawahnya — adalah blok yang tujuh angkanya tidak pernah menyentuh.
     */
    config()->set('uji.rujukan_sah', true);

    $penuh = $this->actingAs(adminPratinjauRombongan())
        ->get('/admin/orcha/pendaftaran/daftarkan')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $tertutup = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)->html();

    $terisi = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Panitia SMA 3 Yogyakarta')
        ->set('whatsapp', '081234567890')
        ->set('hargaJual', '1.250.000')
        ->set('jumlahPeserta', 42)
        ->call('bukaPendamping')
        ->set('pendampingGratis', 2)
        ->set('kodeRujukan', 'BUDI-K7QM')
        ->html();

    /*
     | Keduanya BENAR-BENAR terbentuk, dan jarumnya markup. Kalimatnya hidup
     | juga di komentar CSS blok ini — jarum berbasis kalimat sudah dua kali
     | lolos hampa lewat situ di repo ini.
     */
    expect($terisi)
        ->toContain('class="dsb-label-ket dk-ket is-bagus"')
        ->toContain('bi-check-circle-fill')
        ->toContain('bi-arrow-return-right');

    $isi = fn (string $html) => substr(trim($html), strpos(trim($html), '>') + 1, -strlen('</div>'));

    $sebelum = $isi($tertutup);
    expect(substr_count($penuh, $sebelum))->toBe(1);

    $halaman = str_replace($sebelum, $isi($terisi), $penuh);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    $berkas = $dir.'/daftarkan-ket-berikon.html';

    file_put_contents($berkas, str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(filesize($berkas))->toBeGreaterThan(20000);
});

test('tulis pratinjau pita titipan di lembar serah Rombongan', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    /*
     | Pita "Pakai titipan", dipasang 30 Des 2026 atas permintaan pemilik
     | proyek ("pasang juga di catat sewa dan daftarkan").
     |
     | Berkasnya SENDIRI, bukan menumpang keenam tangkapan lembar serah yang
     | sudah ada: pitanya cuma terbit kalau pemesannya memang punya titipan,
     | dan menambahkannya ke fake bersama berarti keenamnya ikut berubah
     | tinggi tanpa ada yang memintanya.
     |
     | Angkanya SAMA dengan pratinjau trip & sewa (Rp 1.750.000, seluruhnya
     | muat), supaya ketiga tangkapan bisa ditumpuk dan bedanya terlihat.
     */
    config()->set('uji.saldo_pemesan', [
        'nominal' => 1_750_000, 'nominal_teks' => 'Rp 1.750.000', 'jumlah' => 1,
        'bisa_dipakai' => 1_750_000, 'bisa_dipakai_teks' => 'Rp 1.750.000',
    ]);

    $penuh = $this->actingAs(adminPratinjauRombongan())
        ->get('/admin/orcha/pendaftaran/daftarkan')->assertOk()->getContent();

    expect($penuh)->toContain('livewire.js');

    $tertutup = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)->html();

    $terbuka = Livewire::actingAs(adminPratinjauRombongan())
        ->test(OrchaDaftarkanRombongan::class)
        ->set('tanpaRab', true)
        ->set('paketId', '5')
        ->set('nama', 'Panitia SMA 3 Yogyakarta')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 3)
        ->set('peserta', [
            ['nama' => 'Budi', 'titik_jemput' => 'Sekolah'],
            ['nama' => 'Sari', 'titik_jemput' => 'Sekolah'],
            ['nama' => 'Rian', 'titik_jemput' => 'Sekolah'],
        ])
        ->call('simpan')
        ->html();

    /*
     | Pitanya BENAR-BENAR tergambar. Tangkapan yang kehilangannya tetap
     | terukur "bersih" — bukan karena rapi, melainkan karena tidak ada apa
     | pun untuk diukur.
     */
    expect($terbuka)->toContain('Pemesan ini punya titipan')
        ->toContain('class="sw-ditagih-ket pb-pita pb-titipan"')
        ->toContain('Rp 1.750.000')
        // Dan angka yang DITAGIH tetap uang mukanya, bukan titipannya.
        ->toContain('Rp 7.875.000');

    $isi = fn (string $html) => substr(trim($html), strpos(trim($html), '>') + 1, -strlen('</div>'));

    $sebelum = $isi($tertutup);
    expect(substr_count($penuh, $sebelum))->toBe(1);

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    $berkas = $dir.'/daftarkan-pita-titipan.html';

    file_put_contents($berkas, str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        str_replace($sebelum, $isi($terbuka), $penuh)
    ));

    expect(filesize($berkas))->toBeGreaterThan(20000);
});
