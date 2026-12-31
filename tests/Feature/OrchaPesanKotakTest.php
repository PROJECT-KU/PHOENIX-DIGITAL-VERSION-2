<?php

/**
 * Kotak masuk pesan kontak: penyaring, perbuatan massal, dan sorotan.
 *
 * Yang ditanyakan admin tiap pagi bukan "ada pesan apa saja" melainkan "mana
 * yang masih harus dikerjakan". Sampai 31 Desember 2026 layar ini hanya bisa
 * menjawab satu versi dari pertanyaan itu — sudah dibaca atau belum — dan
 * pesan yang dibuka pagi-pagi untuk dilihat isinya langsung hilang dari
 * hitungan padahal belum dijawab siapa pun.
 *
 * Tiap uji di sini menjaga satu hal yang bisa rusak diam-diam, dan menyebut
 * cacatnya.
 */

use App\Livewire\Pages\Admin\Orcha\Pesan\OrchaPesanList;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
 | Penyiapan dan pembantunya ditulis ulang di sini, bukan dipinjam dari berkas
 | uji lain lewat require_once: beforeEach() milik Pest terikat pada BERKAS,
 | dan yang di-require tidak membawa penyiapannya ikut.
 */
beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->flush();
});

/** Satu baris daftar, sebentuk dengan PesanResource. */
function pktBaris(array $ganti = []): array
{
    return array_replace([
        'id' => 91,
        'nama' => 'Andi Prasetyo',
        'whatsapp' => '081234567890',
        'email' => 'andi@contoh.test',
        'keperluan' => 'open_trip',
        'keperluan_label' => 'Open Trip',
        'pesan' => 'Bromo 12 September masih ada kursi?',
        'sudah_dibaca' => false,
        'dibaca_pada' => null,
        'sudah_dibalas' => false,
        'diarsip' => false,
        'catatan' => null,
        'ditangani_oleh' => null,
        'menganggur' => false,
        'dibuat_pada' => '2026-12-30T08:14:00+07:00',
    ], $ganti);
}

/** Jawaban daftar lengkap dengan ringkasannya. */
function pktDaftar(array $baris = [], array $meta = []): array
{
    return [
        'data' => $baris === [] ? [pktBaris()] : $baris,
        'meta' => array_replace([
            'halaman' => 1,
            'halaman_terakhir' => 1,
            'total' => count($baris === [] ? [1] : $baris),
            'belum_dibaca' => 3,
            'belum_dibalas' => 8,
            'arsip' => 5,
            'per_keperluan' => ['open_trip' => 6, 'sewa_kendaraan' => 2],
        ], $meta),
    ];
}

/** Komponen daftar yang sudah termuat, dengan Orcha dipalsukan. */
function pktUji(array $jawaban = []): \Livewire\Features\SupportTesting\Testable
{
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);
    cache()->forget('orcha.rujukan');

    Http::fake([
        '*/rujukan' => Http::response(['data' => ['keperluan_kontak' => [
            'open_trip' => 'Tanya Open Trip',
            'sewa_kendaraan' => 'Sewa Kendaraan',
            'study_tour' => 'Study Tour',
        ]]]),
        '*' => Http::response($jawaban === [] ? pktDaftar() : $jawaban),
    ]);

    return Livewire::actingAs(pktAdmin())->test(OrchaPesanList::class);
}

function pktAdmin(): \App\Models\User
{
    $peran = \App\Models\Role::create(['name' => 'uji-kotak-pesan-'.uniqid(), 'description' => 'uji']);

    $izin = \App\Models\Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $peran->permissions()->attach($izin->id);

    return \App\Models\User::factory()->create(['role_id' => $peran->id]);
}

test('tiap pilihan tampilan mengirim saringannya sendiri ke Orcha', function () {
    /*
     | Penjagaan berbentuk "kalau layarnya tidak galat berarti saringannya
     | jalan" lolos dengan sendirinya: daftar yang TIDAK tersaring juga tidak
     | galat, cuma salah isinya. Yang diperiksa di sini permintaan yang
     | benar-benar berangkat.
     */
    $saringan = [
        'belum_dibaca' => 'belum_dibaca=1',
        'belum_dibalas' => 'belum_dibalas=1',
        'arsip' => 'arsip=1',
    ];

    foreach ($saringan as $tampilkan => $jarum) {
        pktUji()->set('tampilkan', $tampilkan);

        Http::assertSent(fn ($p) => ! str_contains($p->url(), '/pesan?')
            || str_contains($p->url(), $jarum));
    }
});

test('pilihan yang tidak dikenal diperlakukan sebagai "semua", bukan menyaring apa pun', function () {
    /*
     | ?tampil= ikut di alamat, jadi isinya bisa apa saja — disalin salah,
     | dipotong, atau diketik tangan. Tanpa penyaringan nilai, "tampil=arsipp"
     | diteruskan ke Orcha sebagai saringan yang tidak dikenal, dan daftar yang
     | pulang bisa apa saja tanpa satu pun tanda di layar.
     */
    $uji = pktUji()->set('tampilkan', 'entah-apa');

    Http::assertSent(fn ($p) => ! str_contains($p->url(), '/pesan?')
        || (! str_contains($p->url(), 'arsip=')
            && ! str_contains($p->url(), 'belum_dibaca=')
            && ! str_contains($p->url(), 'belum_dibalas=')));

    // Dan judul daftarnya menyebut "Semua pesan", bukan judul yang kosong.
    expect($uji->html())->toContain('Semua pesan');
});

test('angka di penyaring datang dari ringkasan Orcha, bukan dihitung dari halaman ini', function () {
    /*
     | Satu baris di layar, tetapi 3 belum dibaca / 8 belum dibalas / 5 arsip
     | di seluruh kotak masuk. Angka yang dihitung dari baris yang tampil akan
     | berubah tiap kali admin berpindah halaman atau menyaring — dan penanda
     | yang angkanya ikut berubah oleh saringan tidak bisa dipakai memutuskan
     | apa pun.
     */
    $html = pktUji()->html();

    expect($html)
        ->toContain('>3</span>')      // belum dibaca
        ->toContain('>8</span>')      // belum dibalas
        ->toContain('>5</span>');     // arsip
});

test('keperluan yang sedang menumpuk menyebut angkanya, yang kosong tidak', function () {
    /*
     | Daftar pilihan tidak pernah memberi tahu MANA yang sedang menumpuk:
     | admin membukanya satu per satu untuk menemukan enam dari tujuh kosong.
     |
     | Yang kosong tidak memakai "(0)" melainkan tidak berangka sama sekali:
     | nol di dalam kurung terbaca sebagai angka yang perlu dibaca, padahal
     | justru yang tidak perlu.
     */
    $html = pktUji()->html();

    expect($html)
        ->toContain('Tanya Open Trip (6)')
        ->toContain('Sewa Kendaraan (2)')
        ->toContain('Study Tour')
        ->not->toContain('Study Tour (0)');
});

test('perbuatan massal mengirim seluruh id yang dicentang, bukan yang tampil saja', function () {
    /*
     | Centangan bertahan antarhalaman — admin bisa mencentang tiga di halaman
     | satu lalu dua lagi di halaman dua. Perbuatan yang hanya mengenai yang
     | sedang tampil akan diam-diam melewatkan tiga yang pertama, dan tidak ada
     | apa pun di layar yang memberi tahu.
     */
    pktUji()
        ->set('dipilih', ['91', '89', '77'])
        ->call('tindakanMassal', 'arsip');

    Http::assertSent(function ($p) {
        if (! str_contains($p->url(), '/pesan/massal')) {
            return true;
        }

        return $p->data()['tindakan'] === 'arsip'
            && $p->data()['id'] === [91, 89, 77];
    });
});

test('perbuatan massal tanpa centangan tidak menembak Orcha, dan mengatakan kenapa', function () {
    /*
     | Tombolnya tidak tergambar saat belum ada yang dicentang, tetapi muatan
     | Livewire bisa dikirim tanpa pernah melewati tombol mana pun. Yang
     | berangkat ke Orcha dengan daftar id KOSONG akan ditolak sebagai galat
     | 422 — dan yang terbaca admin "Isian ditolak oleh Orcha", kalimat yang
     | tidak menjelaskan apa pun.
     */
    pktUji()->call('tindakanMassal', 'arsip')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($p) => str_contains($p->url(), '/pesan/massal'));
});

test('perbuatan massal yang tidak dikenal ditolak di lemon, tidak diteruskan', function () {
    /*
     | 'hapus' bukan salah satu dari empat yang disediakan, dan itu disengaja:
     | dua puluh baris yang hilang dari satu salah klik tidak bisa dikembalikan
     | siapa pun. Penjagaannya di lemon JUGA, bukan hanya di Orcha — supaya
     | muatan yang disusun tangan tidak pernah sampai ke sana.
     */
    pktUji()
        ->set('dipilih', ['91'])
        ->call('tindakanMassal', 'hapus')
        ->assertDispatched('toast-error');

    Http::assertNotSent(fn ($p) => str_contains($p->url(), '/pesan/massal'));
});

test('di tab arsip yang ditawarkan pulihkan, bukan arsipkan lagi', function () {
    /*
     | Tindakan yang tidak mengubah apa pun tetap terbaca sebagai tindakan yang
     | tersedia — dan "Arsipkan" pada daftar yang isinya SUDAH diarsip semua
     | adalah tombol yang tidak melakukan apa-apa pada setiap barisnya.
     */
    $html = pktUji()
        ->set('tampilkan', 'arsip')
        ->set('dipilih', ['91'])
        ->html();

    expect($html)
        ->toContain('data-arg="pulihkan"')
        ->not->toContain('data-arg="arsip"');
});

test('kata yang dicari disorot, dan sorotannya tidak pernah melepas tulisan orang luar', function () {
    /*
     | DUA hal, dan yang kedua yang berbahaya.
     |
     | Isi pesan ditulis orang luar lewat formulir kontak publik. Menyorotnya
     | berarti menyuntikkan <mark> ke dalam teks itu, dan itu cuma bisa
     | dikerjakan dengan {!! !!} — yang berarti seluruh isinya ikut tergambar
     | mentah kalau urutannya terbalik. e() DULU, sorot belakangan.
     */
    $html = pktUji(pktDaftar([pktBaris([
        'nama' => 'Andi',
        'pesan' => 'Bromo <script>alert(1)</script> masih ada kursi?',
    ])]))->set('cari', 'bromo')->html();

    // Disorot walau beda besar-kecil hurufnya: yang diketik admin "bromo",
    // yang tertulis pengirim "Bromo".
    expect($html)->toContain('<mark class="ps-sorot">Bromo</mark>');

    // Dan tulisan orang luar tetap terlarikan.
    expect($html)
        ->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;script&gt;');
});

test('catatan admin ikut terbaca di daftar, tidak cuma di halaman detail', function () {
    /*
     | Catatan yang menjawab "ini sudah sampai mana" tidak berguna kalau harus
     | membuka sepuluh halaman untuk membacanya. Tanpa petunjuk apa pun di
     | daftar, pesan yang sudah ditelepon dua kali terlihat sama persis dengan
     | yang belum disentuh siapa pun.
     */
    $html = pktUji(pktDaftar([pktBaris([
        'catatan' => 'Sudah ditelepon dua kali, tidak diangkat.',
        'ditangani_oleh' => 'Rina Puspitasari',
    ])]))->html();

    expect($html)
        ->toContain('Sudah ditelepon dua kali')
        // Nama pemegangnya dipenggal supaya tidak melebarkan kolom keadaan.
        ->toContain('Rina Puspitas');
});

test('pesan yang didiamkan menyebut umurnya dalam hari', function () {
    /*
     | "Sudah 1 hari" dan "sudah 9 hari" menuntut dua nada balasan yang sama
     | sekali berbeda. Dan yang SUDAH dibalas tidak pernah disebut terlantar,
     | berapa pun umurnya: lencana merah pada pesan yang beres adalah lencana
     | merah yang berhenti berarti.
     */
    $lama = pktUji(pktDaftar([pktBaris([
        'dibuat_pada' => now()->subDays(4)->toIso8601String(),
    ])]))->html();

    expect($lama)->toContain('4 hari');

    $beres = pktUji(pktDaftar([pktBaris([
        'sudah_dibalas' => true,
        'dibuat_pada' => now()->subDays(4)->toIso8601String(),
    ])]))->html();

    expect($beres)->not->toContain('4 hari');
});

test('keadaan kosong menyebut sebabnya, bukan "tidak ada yang cocok" untuk kabar baik', function () {
    /*
     | Tab "Belum dibalas" yang kosong adalah kabar BAIK. Dibacakan sebagai
     | kegagalan pencarian, admin mengetik ulang kata kunci untuk mencari
     | sesuatu yang memang tidak ada karena sudah dikerjakan semua.
     */
    $kosong = pktDaftar([], ['total' => 0]);
    $kosong['data'] = [];

    expect(pktUji($kosong)->set('tampilkan', 'belum_dibalas')->html())
        ->toContain('Semua pesan sudah dibalas');

    expect(pktUji($kosong)->set('tampilkan', 'arsip')->html())
        ->toContain('Arsipnya masih kosong');

    // Yang benar-benar hasil pencarian tetap disebut sebagai pencarian.
    expect(pktUji($kosong)->set('cari', 'xyz')->html())
        ->toContain('Tidak ada yang cocok');
});

test('centang-semua hanya mengenai baris yang sedang tampil', function () {
    /*
     | Satu tekanan yang memilih 300 pesan yang tidak terlihat di layar adalah
     | pilihan yang tidak bisa diperiksa admin sebelum bertindak — dan yang
     | berikutnya ditekan biasanya "Arsipkan".
     */
    $uji = pktUji(pktDaftar([pktBaris(['id' => 91]), pktBaris(['id' => 89])]));

    $uji->call('pilihSemuaTampil', ['91', '89']);
    expect($uji->get('dipilih'))->toBe(['91', '89']);

    // Ditekan lagi: mengosongkan, bukan menumpuk.
    $uji->call('pilihSemuaTampil', ['91', '89']);
    expect($uji->get('dipilih'))->toBe([]);
});

test('berganti penyaring mengosongkan centangan dan kembali ke halaman satu', function () {
    /*
     | Centangan yang bertahan melintasi pergantian saringan adalah centangan
     | pada baris yang tidak terlihat lagi — lalu "Arsipkan 5 pesan" mengenai
     | lima baris yang sudah tidak ada di layar, dan admin mengira ia
     | mengarsipkan yang sedang dilihatnya.
     */
    $uji = pktUji()->set('halaman', 3)->set('dipilih', ['91', '89']);

    $uji->set('tampilkan', 'arsip');

    expect($uji->get('dipilih'))->toBe([])
        ->and($uji->get('halaman'))->toBe(1);
});

test('pita perbuatan massal memakai pil bersama, bukan teks abu yang menggantung', function () {
    /*
     | Permintaan pemilik proyek yang berlaku untuk seluruh aplikasi:
     | keterangan di bawah isian DAN pita teks memakai satu bentuk — pil
     | berwarna .ob-ket dari partials/borang-gaya, bukan gaya yang dikarang
     | ulang tiap layar.
     |
     | Yang dijaga di sini bukan "kelasnya tertulis". Tanpa @include
     | borang-gaya, kelasnya ikut tertulis apa adanya dan tidak satu pun
     | aturan menggayainya — hasilnya teks telanjang, persis seperti sebelum
     | diperbaiki, tanpa satu pun galat.
     */
    $html = pktUji()->set('dipilih', ['91', '89'])->html();

    $this->assertStringContainsString('.ob-ket {', $html,
        'Lembar gaya pil bersama tidak ikut dimuat.');

    $doc = new DOMDocument;
    @$doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
    $x = new DOMXPath($doc);

    // Dicari DI DALAM pitanya, bukan di seluruh halaman: pil .ob-ket yang
    // kebetulan ada di tempat lain akan membuat penjaganya lolos hampa.
    $pil = $x->query(
        '//*[contains(concat(" ", normalize-space(@class), " "), " ps-massal-teks ")]'
        .'//*[contains(concat(" ", normalize-space(@class), " "), " ob-ket ")]'
    );

    expect($pil->length)->toBe(1);
    expect($x->query('.//i[contains(@class, "bi")]', $pil->item(0))->length)->toBe(1);
    expect(trim($pil->item(0)->textContent))->toContain('halaman ini');
});
