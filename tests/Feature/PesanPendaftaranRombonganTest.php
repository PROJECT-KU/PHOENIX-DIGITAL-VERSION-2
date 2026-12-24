<?php

use App\Support\KabarWa;
use App\Support\PesanPendaftaranRombongan;

/*
 | Kabar WhatsApp untuk rombongan yang baru tercatat.
 |
 | Yang berdiri di sini sebelumnya diketik di dalam @php kartu hasilnya, dan
 | karena diketik di Blade ia tidak pernah ikut diuji sekali pun. Bunyinya:
 |
 |     Halo Kak joko, pendaftaran rombongan untuk Open Trip Dieng Sunrise
 |     (UJI COBA) sudah kami catat.
 |
 |     Kode pemesanan: OT-2412-8KDTBM
 |     …
 |
 | Tiga hal salah sekaligus, dan ketiganya dibaca PELANGGAN: nama apa adanya
 | dari isian admin, tidak ada satu pun sebutan Orcha Journey, dan tidak ada
 | satu pun isi pendaftarannya — pelanggan tidak bisa memeriksa apa yang
 | sebenarnya tercatat atas namanya.
 */

function hasilRombonganUji(array $ganti = []): array
{
    return array_replace([
        'id' => 12,
        'kode' => 'OT-2412-8KDTBM',
        'nama' => 'joko susilo',
        'whatsapp' => '081234567890',
        'jumlah_peserta' => 42,
        'paket' => ['nama' => 'Open Trip Dieng Sunrise (UJI COBA)'],
        'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-2412-8KDTBM',
    ], $ganti);
}

test('nama pemesan dinaikkan huruf awalnya, tapi singkatan tidak dirusak', function () {
    /*
     | Admin mengetik "joko" dan yang membaca pelanggan — "Halo Kak joko"
     | terbaca seperti tempelan basis data, bukan pesan dari orang.
     |
     | Tapi Str::title() salah ke arah lain, dan itu sebabnya aturannya
     | "hanya kata yang SELURUHNYA huruf kecil": pemesan rombongan sering
     | lembaga, dan "SMA" akan berubah jadi "Sma".
     */
    expect(KabarWa::panggilan('joko susilo'))->toBe('Joko')
        ->and(KabarWa::panggilan('SMA 3 Yogyakarta'))->toBe('SMA')
        ->and(KabarWa::panggilan('Budi'))->toBe('Budi')
        ->and(KabarWa::panggilan('  ahmad  '))->toBe('Ahmad')
        ->and(KabarWa::panggilan(null))->toBe('');
});

test('pesannya menyebut Orcha Journey, dan menandatanganinya', function () {
    /*
     | Pesan dari nomor yang tidak dikenal tanpa satu pun sebutan travelnya
     | dibaca sebagai spam — tepat pada pesan yang membawa tautan yang kami
     | minta dibuka orang.
     */
    $pesan = PesanPendaftaranRombongan::susun(hasilRombonganUji());

    expect(str_contains($pesan, 'bersama Orcha Journey'))->toBeTrue(
        'pembuka harus menyebut travelnya',
    );
    expect(str_ends_with($pesan, '_Orcha Journey_'))->toBeTrue(
        'pesan ke pelanggan selalu ditandatangani',
    );
});

test('kode pendaftaran ditebalkan', function () {
    /*
     | Kode itu satu-satunya hal yang akan dikutip ulang pelanggan saat
     | bertanya. Tebal bawaan WhatsApp membuatnya ketemu tanpa dibaca.
     */
    expect(PesanPendaftaranRombongan::susun(hasilRombonganUji()))
        ->toContain('Kode pendaftaran Anda: *OT-2412-8KDTBM*');
});

test('isi pendaftarannya disebut, dan diminta diperiksa', function () {
    /*
     | Konfirmasi yang tidak menyebut isinya tidak bisa diperiksa
     | penerimanya. Jumlah peserta adalah angka yang paling sering salah
     | ketik di layar ini — ia menentukan tagihan DAN kursi bus — dan pesan
     | ini satu-satunya kesempatan pelanggan menangkapnya sebelum uang
     | berpindah.
     */
    $pesan = PesanPendaftaranRombongan::susun(hasilRombonganUji(), '2027-01-11');

    expect($pesan)->toContain('Jumlah peserta: *42 orang*')
        ->toContain('Keberangkatan: *Senin, 11 Januari 2027*');

    expect(str_contains($pesan, 'Mohon dicek dulu'))->toBeTrue(
        'diminta diperiksa, bukan sekadar diberitahukan',
    );
});

test('tanggal berangkat berbahasa Indonesia', function () {
    /*
     | translatedFormat mewarisi locale aplikasi, dan locale lemon "en".
     | Sudah terjadi sekali di PesanTautanBayar: "25 December 2026" di tengah
     | pesan yang seluruh kalimat lainnya bahasa Indonesia.
     */
    expect(PesanPendaftaranRombongan::susun(hasilRombonganUji(), '2027-01-11'))
        ->not->toContain('January')
        ->not->toContain('Monday');
});

test('tautan kesehatan berdiri di barisnya sendiri, tanpa tanda baca menempel', function () {
    /*
     | Tanda baca di ujung URL ikut termakan WhatsApp dan menghasilkan
     | halaman yang tidak ditemukan. Yang membukanya menyimpulkan tokonya
     | yang rusak, bukan tautannya yang salah salin.
     */
    $url = 'https://orchajourney.com/riwayat-kesehatan?kode=OT-2412-8KDTBM';
    $baris = explode("\n", PesanPendaftaranRombongan::susun(hasilRombonganUji()));

    expect($baris)->toContain($url);
});

test('tanpa tautan kesehatan, pesannya tetap terbit tanpa blok langkah berikutnya', function () {
    /*
     | Orcha tidak selalu mengirimkan tautannya. Konfirmasi pendaftarannya
     | sendiri tetap berguna — yang tidak boleh terbit cuma ajakan membuka
     | tautan yang tidak ada.
     */
    $pesan = PesanPendaftaranRombongan::susun(hasilRombonganUji(['tautan_kesehatan' => null]));

    expect(str_contains($pesan, 'Langkah berikutnya'))->toBeFalse();
    expect(str_contains($pesan, 'Kode pendaftaran Anda'))->toBeTrue(
        'konfirmasinya tetap terbit',
    );
});

test('nominal dan cara bayar SENGAJA tidak ikut', function () {
    /*
     | Keduanya sudah punya pesannya sendiri di layar yang sama. Pesan
     | WhatsApp yang panjang dibaca sepintas, dan yang hilang saat dibaca
     | sepintas justru angka yang harus dibayar persis.
     |
     | Ditulis sebagai uji, bukan sebagai komentar: yang tidak diuji akan
     | diperdebatkan ulang tiap putaran, dan "sekalian sebut DP-nya" adalah
     | penambahan yang kelihatan membantu.
     */
    $pesan = PesanPendaftaranRombongan::susun(hasilRombonganUji());

    expect($pesan)->not->toContain('Rp ')
        ->not->toContain('transfer')
        ->not->toContain('rekening');
});

test('versi polos tidak menyisakan satu pun penanda emoji', function () {
    /*
     | Versi polos dipakai dua tempat yang keduanya terlihat pelanggan:
     | href cadangan tombol WhatsApp (dipakai bila skrip perakitnya tidak
     | sempat jalan) dan pratayang yang tergambar sebelum skripnya jalan.
     | Satu penanda yang lolos berarti "[[E:1F44B]]" terkirim apa adanya.
     */
    $polos = PesanPendaftaranRombongan::polos(hasilRombonganUji(), '2027-01-11');

    expect($polos)->not->toMatch('/\[\[E:[0-9A-F]+\]\]/');

    // Dan tidak meninggalkan baris yang mulai dengan spasi: penandanya
    // membawa satu spasi di belakangnya.
    expect($polos)->not->toMatch('/^ /m');
});

test('emoji dimatikan lewat config, kalimatnya tetap utuh', function () {
    /*
     | ORCHA_WA_EMOJI=false ada supaya emoji yang berantakan di sebagian
     | versi WhatsApp bisa dimatikan tanpa menyentuh kode. Yang harus tetap
     | berdiri setelah dimatikan adalah strukturnya — tebal dan baris baru.
     */
    config()->set('orcha.emoji_wa', false);

    $pesan = PesanPendaftaranRombongan::susun(hasilRombonganUji(), '2027-01-11');

    expect($pesan)->not->toContain('[[E:')
        ->toContain('Keberangkatan: *Senin, 11 Januari 2027*')
        ->toContain('_Orcha Journey_');
});

test('pesannya tidak diketik ulang di Blade', function () {
    /*
     | Penjaga yang menahan cacat aslinya kembali: pesan yang diketik di
     | dalam @php kartu hasil tidak pernah ikut diuji dan tidak pernah ikut
     | dibaca ulang. Yang dicari kalimat lamanya, bukan sekadar pemanggilan
     | penyusunnya — kalimat lama yang hidup berdampingan dengan penyusun
     | baru adalah persis keadaan yang paling sulit terlihat.
     */
    $blade = (string) file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php',
    ));

    expect(str_contains($blade, 'sudah kami catat'))->toBeFalse(
        'kalimat pesan lama masih hidup di Blade',
    );
    expect(str_contains($blade, '$this->pesanPendaftaran()'))->toBeTrue(
        'kartu hasil harus memakai penyusun bersama',
    );

    /*
     | Dan partial perakit emojinya WAJIB ikut: tanpa itu penanda [[E:…]]
     | terkirim apa adanya ke pelanggan. Ini bukan kerapian — ini cacat yang
     | hanya terlihat di layar penerima, tidak pernah di layar admin.
     */
    expect(str_contains($blade, 'partials.salin-wa'))->toBeTrue(
        'perakit emoji harus disertakan',
    );
});

/*
 | Sampai di sini seluruh uji di atas memanggil penyusunnya LANGSUNG, dan
 | tidak satu pun membuktikan bahwa tanggal berangkatnya benar-benar sampai
 | ke sana. Itu persis bentuk penjaga yang lolos hampa: tanggalnya TIDAK ada
 | di jawaban POST /pendaftaran, ia diambil dari keberangkatan yang dipilih,
 | dan kalau rantai itu putus baris "Keberangkatan" menghilang tanpa satu pun
 | uji berubah warna.
 |
 | Tiruannya berdiri sendiri di berkas ini. beforeEach milik Pest terikat pada
 | berkas yang memanggilnya; require_once membawa fungsi biasa tetapi TIDAK
 | membawa beforeEach, dan itu sudah pernah membuat satu berkas uji di repo
 | ini lulus tanpa satu pun tiruan terpasang.
 */
test('tanggal berangkat benar-benar sampai ke pesan, lewat komponennya', function () {
    $role = \App\Models\Role::create([
        'name' => 'uji-pesan-romb-'.uniqid(), 'description' => 'Peran uji pesan rombongan',
    ]);

    $role->permissions()->attach(\App\Models\Permission::firstOrCreate(
        ['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji'],
    )->id);

    $user = \App\Models\User::factory()->create(['role_id' => $role->id]);

    \App\Models\EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
    cache()->forget('orcha.rab.siap-pendaftaran');

    $berangkat = now()->addDays(21)->toDateString();

    \Illuminate\Support\Facades\Http::fake(function ($permintaan) use ($berangkat) {
        if (str_contains($permintaan->url(), '/rab/siap-pendaftaran')
            || str_contains($permintaan->url(), '/pelanggan')) {
            return \Illuminate\Support\Facades\Http::response(['data' => [], 'meta' => []]);
        }

        if (str_contains($permintaan->url(), '/pendaftaran') && $permintaan->method() === 'POST') {
            return \Illuminate\Support\Facades\Http::response(['data' => [
                'id' => 77, 'kode' => 'OT-2412-RANTAI', 'nama' => 'joko susilo',
                'whatsapp' => '081234567890', 'jumlah_peserta' => 4,
                'paket' => ['id' => 10, 'nama' => 'Open Trip Dieng Sunrise'],
                'tautan_kesehatan' => 'https://orchajourney.com/riwayat-kesehatan?kode=OT-2412-RANTAI',
            ]], 201);
        }

        // Kunci yang menentukan: "keberangkatan", BUKAN "tanggal_berangkat"
        // milik paketnya. keberangkatanSemua() membaca yang pertama, dan
        // tiruan yang hanya menyediakan yang kedua membuat uji ini hijau
        // atas rantai yang sebenarnya putus.
        return \Illuminate\Support\Facades\Http::response(['data' => [
            'paket_wisata' => [[
                'id' => 10, 'nama' => 'Open Trip Dieng Sunrise', 'kategori' => 'open_trip',
                'tanggal_berangkat' => $berangkat, 'titik_jemput' => [], 'rab' => null,
                'keberangkatan' => [
                    ['id' => 101, 'tanggal_berangkat' => $berangkat,
                        'aktif' => true, 'penuh' => false, 'sisa_kursi' => 12],
                    ['id' => 102, 'tanggal_berangkat' => now()->addDays(28)->toDateString(),
                        'aktif' => true, 'penuh' => false, 'sisa_kursi' => 20],
                ],
            ]],
        ]]);
    });

    $komponen = \Livewire\Livewire::actingAs($user)
        ->test(\App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaDaftarkanRombongan::class)
        ->set('paketId', '10')
        ->set('keberangkatanId', '101')
        ->set('nama', 'joko susilo')
        ->set('whatsapp', '081234567890')
        ->set('jumlahPeserta', 4)
        ->call('simpan')
        ->assertHasNoErrors();

    $pesan = $komponen->instance()->pesanPendaftaran();

    expect($pesan)->toContain('Keberangkatan: *'
        .\Carbon\Carbon::parse($berangkat)->locale('id')->translatedFormat('l, j F Y').'*');

    // Dan rantai yang lain sekalian: nama dari isian admin sampai ke salam
    // dengan huruf awal yang sudah dinaikkan, dan kodenya dari jawaban Orcha.
    expect($pesan)->toContain('Halo Kak Joko')
        ->toContain('Kode pendaftaran Anda: *OT-2412-RANTAI*')
        ->toContain('Jumlah peserta: *4 orang*');
});
