<?php

/*
| Unggah berpotongan: menyambung yang putus, dan membuktikan berkasnya utuh.
|
| Yang diuji di sini bukan kenyamanan. Berkas yang dipakai layar-layar ini
| adalah BUKTI TRANSFER — selembar gambar yang menjadi satu-satunya alasan
| sebuah angka uang boleh dicatat. Unggahan yang "berhasil" padahal isinya
| bergeser satu potongan menghasilkan bukti yang tidak bisa dibaca saat
| dipersoalkan berbulan-bulan kemudian, dan saat itu tidak ada lagi yang ingat
| berkas aslinya seperti apa.
|
| Karena itu tiap uji di bawah menanyakan satu hal yang bisa salah diam-diam.
*/

use App\Support\UnggahPotongan;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** Membuang sisa potongan supaya uji berikutnya tidak mewarisi berkas. */
afterEach(function () {
    foreach (glob(UnggahPotongan::folder().'/*.part') ?: [] as $berkas) {
        @unlink($berkas);
    }
});

function upMulai(string $nama, int $ukuran, string $jenis = ''): array
{
    return test()->postJson('/unggah/mulai', [
        'nama' => $nama,
        'ukuran' => $ukuran,
        'jenis' => $jenis,
    ])->json();
}

function upTambah(string $id, string $isi, int $mulaiDari)
{
    return test()->call('PATCH', '/unggah/'.$id, [], [], [], [
        'HTTP_X_MULAI' => (string) $mulaiDari,
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/octet-stream',
    ], $isi);
}

function upSelesai(string $id, string $crc, string $terima = '')
{
    return test()->postJson('/unggah/'.$id.'/selesai', ['crc' => $crc, 'terima' => $terima]);
}

function upCrc(string $isi): string
{
    return hash('crc32b', $isi);
}

it('menyerahkan berkas utuh ke Livewire, lengkap dengan nama aslinya', function () {
    $isi = random_bytes(5000);
    $mulai = upMulai('Bukti Transfer BCA.pdf', strlen($isi));

    expect($mulai['id'])->not->toBeEmpty();
    expect($mulai['diterima'])->toBe(0);

    upTambah($mulai['id'], $isi, 0)->assertOk();

    $jawab = upSelesai($mulai['id'], upCrc($isi))->assertOk()->json();

    expect($jawab['terverifikasi'])->toBeTrue();

    /*
     | Dibaca kembali lewat kelas Livewire sendiri, bukan lewat Storage.
     |
     | Yang harus dibuktikan bukan "berkasnya ada", melainkan "komponen
     | Livewire mana pun bisa memakainya seperti unggahan biasa" — termasuk
     | membaca nama aslinya, yang disandikan DI DALAM nama berkas sementara.
     | Salah bentuk nama berarti getClientOriginalName() memulangkan sampah,
     | dan itu yang tersimpan sebagai nama bukti di Orcha.
     */
    $berkas = TemporaryUploadedFile::createFromLivewire($jawab['berkas']);

    expect($berkas->getClientOriginalName())->toBe('Bukti Transfer BCA.pdf');
    expect($berkas->get())->toBe($isi);
});

it('menyambung dari byte terakhir yang diterima, bukan dari nol', function () {
    $isi = random_bytes(9000);
    $mulai = upMulai('bukti.png', strlen($isi));
    $id = $mulai['id'];

    // Potongan pertama sampai. Potongan kedua anggap saja putus di jalan.
    upTambah($id, substr($isi, 0, 4000), 0)->assertOk();

    // Inilah yang ditanyakan tombol "Coba lagi" sebelum mengirim apa pun.
    $keadaan = test()->getJson('/unggah/'.$id)->assertOk()->json();
    expect($keadaan['diterima'])->toBe(4000);

    // Dan melanjutkan dari situ — bukan mengirim ulang 4000 byte pertama.
    upTambah($id, substr($isi, 4000), 4000)->assertOk();

    $jawab = upSelesai($id, upCrc($isi))->assertOk()->json();

    expect($jawab['terverifikasi'])->toBeTrue();
    expect(TemporaryUploadedFile::createFromLivewire($jawab['berkas'])->get())->toBe($isi);
});

it('menolak potongan yang tidak nyambung, dan memberi tahu posisi yang benar', function () {
    $isi = random_bytes(6000);
    $mulai = upMulai('bukti.jpg', strlen($isi));
    $id = $mulai['id'];

    upTambah($id, substr($isi, 0, 3000), 0)->assertOk();

    /*
     | Dua permintaan yang berangkat bersamaan sama-sama mengira ujungnya ada
     | di 0. Yang kedua, kalau diterima apa adanya, MENGGANDAKAN potongan
     | pertama: ukurannya tetap masuk akal, berkasnya rusak, dan tidak ada
     | satu pun galat. Itu persis kerusakan yang tidak akan ketahuan sampai
     | buktinya dibuka.
     */
    $tolak = upTambah($id, substr($isi, 0, 3000), 0);

    $tolak->assertStatus(409);
    expect($tolak->json('diterima'))->toBe(3000);

    // Setelah tahu posisi yang benar, lanjutannya diterima.
    upTambah($id, substr($isi, 3000), 3000)->assertOk();
    expect(upSelesai($id, upCrc($isi))->assertOk()->json('terverifikasi'))->toBeTrue();
});

it('menandai berkas yang isinya berubah di jalan sebagai belum terverifikasi', function () {
    $isi = random_bytes(4000);
    $mulai = upMulai('bukti.png', strlen($isi));

    upTambah($mulai['id'], $isi, 0)->assertOk();

    // Ukurannya pas, isinya bukan yang dikirim peramban.
    $jawab = upSelesai($mulai['id'], upCrc(random_bytes(4000)))->assertOk()->json();

    expect($jawab['terverifikasi'])->toBeFalse();
    expect($jawab['utuh'])->toBeFalse();

    /*
     | Berkasnya TETAP diserahkan.
     |
     | Membuangnya diam-diam berarti admin melihat unggahan yang hilang tanpa
     | sebab dan mengulanginya terus. Yang benar: berkasnya ada, tandanya
     | jujur, dan yang memutuskan tetap orang.
     */
    expect($jawab['berkas'])->not->toBeEmpty();
    expect(TemporaryUploadedFile::createFromLivewire($jawab['berkas'])->exists())->toBeTrue();
});

it('menandai berkas yang jenis isinya tidak cocok dengan namanya', function () {
    // Teks biasa, dinamai .jpg, di medan yang hanya menerima gambar.
    $isi = str_repeat('ini bukan gambar sama sekali. ', 50);
    $mulai = upMulai('bukti.jpg', strlen($isi));

    upTambah($mulai['id'], $isi, 0)->assertOk();

    $jawab = upSelesai($mulai['id'], upCrc($isi), 'image/*')->assertOk()->json();

    expect($jawab['utuh'])->toBeTrue();          // byte-nya sampai utuh
    expect($jawab['jenis_cocok'])->toBeFalse();  // tetapi isinya bukan gambar
    expect($jawab['terverifikasi'])->toBeFalse();
});

it('menerima PDF di medan yang menyebut .pdf, walau accept-nya daftar ekstensi', function () {
    $isi = "%PDF-1.4\n".str_repeat('x', 500)."\n%%EOF";
    $mulai = upMulai('bukti.pdf', strlen($isi));

    upTambah($mulai['id'], $isi, 0)->assertOk();

    $jawab = upSelesai($mulai['id'], upCrc($isi), '.jpg,.jpeg,.png,.webp,.pdf')->assertOk()->json();

    expect($jawab['jenis_cocok'])->toBeTrue();
    expect($jawab['terverifikasi'])->toBeTrue();
});

it('menolak berkas yang lebih besar daripada batas, sebelum satu byte pun terkirim', function () {
    $jawab = test()->postJson('/unggah/mulai', [
        'nama' => 'raksasa.zip',
        'ukuran' => UnggahPotongan::batasByte() + 1,
    ]);

    $jawab->assertStatus(422);

    /*
     | Ditolak di PINTU PERTAMA, bukan setelah 100 MB terkirim. Batas yang
     | baru diberitahukan di akhir membuang kuota dan waktu orang yang paling
     | tidak punya keduanya.
     */
    expect($jawab->json('errors.ukuran.0'))->toContain('lebih besar daripada batas');
});

it('tidak mengenali id milik peramban lain', function () {
    $isi = random_bytes(1000);
    $mulai = upMulai('bukti.png', strlen($isi));

    // Sesi baru = peramban lain. Idnya sah, tetapi bukan miliknya.
    test()->flushSession();

    test()->getJson('/unggah/'.$mulai['id'])->assertNotFound();
    upTambah($mulai['id'], $isi, 0)->assertNotFound();
    upSelesai($mulai['id'], upCrc($isi))->assertNotFound();
    test()->deleteJson('/unggah/'.$mulai['id'])->assertNotFound();
});

it('menolak menyelesaikan berkas yang belum utuh, dan menyebut posisinya', function () {
    $isi = random_bytes(8000);
    $mulai = upMulai('bukti.png', strlen($isi));

    upTambah($mulai['id'], substr($isi, 0, 5000), 0)->assertOk();

    $jawab = upSelesai($mulai['id'], upCrc($isi));

    $jawab->assertStatus(409);
    expect($jawab->json('diterima'))->toBe(5000);
});

it('menolak potongan yang melebihi ukuran yang didaftarkan', function () {
    $mulai = upMulai('bukti.png', 1000);

    upTambah($mulai['id'], random_bytes(1500), 0)->assertStatus(422);

    // Dan tidak satu byte pun tertulis — berkasnya tetap kosong.
    expect(UnggahPotongan::diterima($mulai['id']))->toBe(0);
});

it('membuang potongannya saat dibatalkan', function () {
    $mulai = upMulai('bukti.png', 4000);
    upTambah($mulai['id'], random_bytes(2000), 0)->assertOk();

    expect(is_file(UnggahPotongan::jalur($mulai['id'])))->toBeTrue();

    test()->deleteJson('/unggah/'.$mulai['id'])->assertOk();

    expect(is_file(UnggahPotongan::jalur($mulai['id'])))->toBeFalse();
    expect(UnggahPotongan::meta($mulai['id']))->toBeNull();
});

it('mencatat hasil pemeriksaan supaya tampilan bisa menyebut terverifikasi', function () {
    $isi = random_bytes(3000);
    $mulai = upMulai('bukti.png', strlen($isi));

    upTambah($mulai['id'], $isi, 0)->assertOk();
    $jawab = upSelesai($mulai['id'], upCrc($isi))->assertOk()->json();

    /*
     | Tampilan menggambar keping hasil dari SERVER, bukan dari skrip —
     | supaya ia bertahan melewati render ulang Livewire. Jadi hasil
     | pemeriksaannya harus bisa dibaca lagi lewat nama berkas sementaranya.
     */
    $catatan = UnggahPotongan::periksa($jawab['berkas']);

    expect($catatan)->not->toBeNull();
    expect($catatan['terverifikasi'])->toBeTrue();
    expect($catatan['nama'])->toBe('bukti.png');
    expect($catatan['ukuran'])->toBe(3000);
});

it('menyebut belum diperiksa — bukan gagal — untuk berkas yang tidak lewat sini', function () {
    /*
     | Berkas yang diunggah lewat jalur lama Livewire tidak pernah punya
     | catatan pemeriksaan. Menyebutnya GAGAL akan berbohong tentang berkas
     | yang sebenarnya baik-baik saja, dan sesudah dua kali begitu tandanya
     | berhenti dipercaya — termasuk saat ia menandai yang benar-benar rusak.
     */
    expect(UnggahPotongan::periksa('tidak-pernah-ada.jpg'))->toBeNull();
});
