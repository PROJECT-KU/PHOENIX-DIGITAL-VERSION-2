<?php

/*
| Kotak unggah global, sebagaimana ia benar-benar tergambar di layar
| Pembatalan — layar pertama yang memakainya.
|
| Empat hal yang diminta pemilik proyek, dan masing-masing punya cara sendiri
| untuk hilang diam-diam:
|
|   1. persen + bilah + perkiraan waktu — supaya admin tahu ditunggu atau
|      ditinggal;
|   2. "Coba lagi" yang MENYAMBUNG, bukan mengulang dari nol;
|   3. keping hasil: petak, nama, jenis, ukuran, dan terverifikasi atau tidak;
|   4. banyak berkas sekaligus, masing-masing dengan angka dan tombolnya
|      sendiri.
|
| Yang paling mudah rusak tanpa ketahuan adalah nomor 2: hilangkan satu baris
| di skripnya dan unggahan tetap "berhasil" — hanya saja tiap putus berarti
| mulai dari nol lagi, dan tidak ada uji yang merah. Karena itu penjaganya
| menuntut potongan skrip yang BERTANGGUNG JAWAB atas penyambungan, bukan
| sekadar tulisan "Coba lagi" di layar.
*/

use App\Livewire\Pages\Admin\Orcha\Pembatalan\OrchaPembatalanDetail;
use App\Support\UnggahPotongan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->flush();

    Http::fake([
        '*/rujukan*' => fn () => Http::response(['data' => ['status_pembatalan' => ['disetujui' => 'Disetujui']]]),
        '*' => Http::response(prBatal()),
    ]);
});

/**
 * Keping hasilnya saja — BUKAN seluruh halaman.
 *
 * Mesin unggahnya ikut tergambar di halaman yang sama, dan di dalamnya ada
 * tulisan "Terverifikasi" dan "Belum terverifikasi" sebagai teks JavaScript.
 * Penjaga yang memeriksa seluruh halaman karenanya LULUS tanpa satu pun
 * keping hasil pernah tergambar. Sudah terjadi di berkas ini.
 *
 * Kepingnya tidak memuat <div> di dalamnya, jadi memotong sampai </div>
 * pertama sudah tepat.
 */
function ugKeping(string $html): string
{
    $awal = strpos($html, '<div class="ug-kartu" data-keadaan="selesai"');
    expect($awal)->not->toBeFalse('keping hasil tidak tergambar sama sekali');

    $akhir = strpos($html, '</div>', $awal);

    return substr($html, $awal, $akhir - $awal);
}

function ugHalaman(): string
{
    return Livewire::actingAs(prAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])->html();
}

it('menggambar persen, bilah kemajuan, dan perkiraan waktu — bukan hanya "sedang mengunggah"', function () {
    $html = ugHalaman();

    foreach (['ug-bar', 'ug-maju', 'ug-persen', 'ug-sisa'] as $bagian) {
        expect(str_contains($html, $bagian))->toBeTrue("bagian {$bagian} hilang dari layar");
    }

    /*
     | Perkiraan waktunya dalam KATA. "347 detik" menuntut pembacanya
     | membagi sendiri, padahal yang ingin diputuskan cuma satu: ditunggu
     | atau ditinggal.
     */
    foreach (['detik lagi', 'menit lagi', 'sebentar lagi'] as $kata) {
        expect(str_contains($html, $kata))->toBeTrue("kata '{$kata}' hilang dari perkiraan waktunya");
    }
});

it('menyambung dari byte terakhir, bukan mengulang dari nol', function () {
    $html = ugHalaman();

    // Pintu "sudah sampai mana?" harus benar-benar dipanggil sebelum lanjut.
    expect(str_contains($html, 'Tugas.prototype.sinkron'))->toBeTrue();
    expect(str_contains($html, "'X-Mulai': String(this.dikirim)"))->toBeTrue();

    /*
     | Inti penyambungannya: saat gagal, id unggahan dan jumlah byte yang
     | sudah terkirim TIDAK dibuang. Mencabut dua baris itu membuat tiap
     | "Coba lagi" mendaftarkan unggahan baru dan mengirim ulang semuanya —
     | tanpa satu pun galat, dan tanpa satu pun uji yang merah kalau yang
     | diperiksa hanya adanya tombol.
     */
    $catch = substr($html, strpos($html, '} catch (e) {'), 1200);
    expect(str_contains($catch, 'this.id = null'))->toBeFalse(
        'id unggahan dibuang saat gagal — "Coba lagi" akan mengulang dari nol'
    );
    expect(str_contains($catch, 'this.dikirim = 0'))->toBeFalse(
        'hitungan byte direset saat gagal — "Coba lagi" akan mengulang dari nol'
    );

    expect(str_contains($html, 'Coba lagi'))->toBeTrue();
});

it('memberi tiap berkas kartu, angka, dan tombol coba-laginya sendiri', function () {
    $html = ugHalaman();

    /*
     | Kartunya dibuat PER BERKAS di dalam perulangan, dan tombol coba-lagi
     | dipasang pada kartu itu — bukan satu tombol untuk seluruh kumpulan.
     | Kalau satu dari lima gagal, yang diulang cuma yang satu itu.
     */
    expect(str_contains($html, 'berkasnya.forEach(function (berkas) {'))->toBeTrue();
    expect(str_contains($html, 'mulaiSatu(input, st, lw, banyak, berkas)'))->toBeTrue();
    expect(str_contains($html, "kartu.querySelector('.ug-ulang').addEventListener"))->toBeTrue();
});

it('menyiapkan wadah kartu yang bertahan melewati render ulang Livewire', function () {
    $html = ugHalaman();

    expect(str_contains($html, 'data-ug-wadah="ug-wadah-buktikembali"'))->toBeTrue();

    /*
     | wire:ignore WAJIB ada di wadahnya. Tanpa itu, render ulang Livewire —
     | yang terjadi tiap kali medan lain diisi, persis di tengah unggahan —
     | menyapu kartunya bersih tepat saat admin sedang melihat angkanya
     | berjalan.
     */
    $wadah = substr($html, strpos($html, 'id="ug-wadah-buktikembali"'), 120);
    expect(str_contains($wadah, 'wire:ignore'))->toBeTrue('wadah kartu tidak ber-wire:ignore');
});

it('tidak lagi memakai pengunggah bawaan Livewire untuk medan ini', function () {
    $html = ugHalaman();

    /*
     | Dua pengunggah pada satu medan berarti berkasnya terkirim DUA KALI —
     | sekali berpotongan dan sekali utuh. Yang menahan Livewire cuma satu
     | baris, dan baris itu di fase capture pada document; dipindah ke
     | input-nya, urutannya jadi balapan yang menangnya berbeda-beda.
     */
    expect(str_contains($html, "document.addEventListener('change', function (e) {"))->toBeTrue();

    /*
     | Dicari sebagai PERNYATAAN, bukan sebagai teks.
     |
     | Komentar ikut terkirim ke peramban apa adanya, jadi penjaga yang cuma
     | mencari tulisannya LULUS atas baris yang sudah dimatikan jadi
     | "// e.stopPropagation();". Itu terjadi di berkas ini pada putaran uji
     | mutasi pertama — mutasinya hijau, padahal berkasnya akan terkirim dua
     | kali di setiap unggahan.
     */
    expect(preg_match('/^\s*e\.stopPropagation\(\);/m', $html))->toBe(1,
        'Livewire tidak ditahan — berkasnya akan terkirim dua kali');
});

it('menyebut jenis, ukuran, dan status terverifikasi setelah berkasnya masuk', function () {
    $komponen = Livewire::actingAs(prAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->set('buktiKembali', UploadedFile::fake()->image('Bukti Transfer BCA.png', 40, 40));

    $berkas = $komponen->get('buktiKembali');

    UnggahPotongan::catatPeriksa($berkas->getFilename(), [
        'terverifikasi' => true, 'utuh' => true, 'jenis_cocok' => true,
        'jenis' => 'image/png', 'ukuran' => 2516582, 'nama' => 'Bukti Transfer BCA.png',
    ]);

    $keping = ugKeping($komponen->call('$refresh')->html());

    expect(str_contains($keping, 'Bukti Transfer BCA.png'))->toBeTrue('nama berkasnya tidak disebut');
    expect(str_contains($keping, '>png<'))->toBeTrue('jenis berkasnya tidak disebut');
    expect(str_contains($keping, '2,4 MB'))->toBeTrue('ukuran berkasnya tidak disebut');
    expect(str_contains($keping, 'Terverifikasi'))->toBeTrue('status pemeriksaannya tidak disebut');

    // Dan petaknya memakai rute pratinjau milik repo ini, bukan alamat
    // bertanda tangan yang query-nya dibuang pengoptimal gambar di hosting.
    expect(str_contains($keping, '/admin/pratinjau-unggahan/'))->toBeTrue('petak gambarnya tidak tergambar');
});

it('membedakan "belum diperiksa" dari "isinya berubah di jalan"', function () {
    $komponen = Livewire::actingAs(prAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->set('buktiKembali', UploadedFile::fake()->image('bukti.png', 40, 40));

    // Tanpa catatan pemeriksaan sama sekali: berkasnya baik-baik saja, cuma
    // tidak lewat jalur berpotongan. Menyebutnya gagal akan berbohong.
    $keping = ugKeping($komponen->call('$refresh')->html());
    expect(str_contains($keping, 'Terunggah'))->toBeTrue();
    expect(str_contains($keping, 'Belum terverifikasi'))->toBeFalse();

    UnggahPotongan::catatPeriksa($komponen->get('buktiKembali')->getFilename(), [
        'terverifikasi' => false, 'utuh' => false, 'jenis_cocok' => true,
        'jenis' => 'image/png', 'ukuran' => 1000, 'nama' => 'bukti.png',
    ]);

    $keping = ugKeping($komponen->call('$refresh')->html());
    expect(str_contains($keping, 'Belum terverifikasi'))->toBeTrue();
    expect(str_contains($keping, 'isinya berubah di jalan'))->toBeTrue();
});

it('melewatkan tombol yang sudah punya pemintalnya sendiri', function () {
    $html = ugHalaman();

    /*
     | Layar ini sudah menukar isi tombolnya jadi pemintal + "Menyimpan…".
     | Bentuk itu lebih baik daripada cincin berputar polos — ia menyebut apa
     | yang sedang terjadi. Pemintal global yang menumpukinya justru
     | MENYEMBUNYIKAN yang sudah benar, karena is-sibuk menyembunyikan semua
     | anak tombol.
     */
    expect(str_contains($html, "if (tombol.querySelector('[wire\\\\:loading]"))->toBeTrue();

    // Dan tombol pemicu dialog konfirmasi tidak ikut berputar selama
    // pertanyaannya belum dijawab.
    expect(str_contains($html, '.pcek-konfirmasi'))->toBeTrue();
});

it('mengunci ukuran tombol sebelum isinya disembunyikan', function () {
    $html = ugHalaman();

    /*
     | Tanpa ini tombol menyusut jadi seukuran pemintalnya, dan baris tombol
     | di sebelahnya bergeser tepat saat admin baru menekan sesuatu —
     | pergeseran yang terbaca sebagai "saya salah pencet".
     */
    expect(str_contains($html, 'tombol.style.minWidth = Math.ceil(kotak.width)'))->toBeTrue();
    expect(str_contains($html, 'tombol.style.minHeight = Math.ceil(kotak.height)'))->toBeTrue();
});

it('menggambar rupa berkasnya di petak, bukan tiga huruf jenisnya', function () {
    $html = ugHalaman();

    /*
     | Permintaannya tegas: "jangan hanya tulisan png, jpg dll, tetapi
     | tampilan gambar atau file-nya."
     |
     | Gambar digambar dari berkas yang sudah ada DI TANGAN PERAMBAN —
     | tanpa permintaan tambahan ke server, jalan untuk pelanggan yang tidak
     | login, dan sudah tampak sebelum satu byte pun terkirim.
     */
    expect(str_contains($html, 'URL.createObjectURL(berkas)'))->toBeTrue(
        'petak gambar tidak dibuat dari berkas yang sudah dipegang peramban'
    );

    // PDF digambar HALAMAN PERTAMANYA oleh pembaca bawaan peramban.
    expect(str_contains($html, "bingkai.type = 'application/pdf';"))->toBeTrue(
        'PDF tidak digambar halaman pertamanya'
    );

    /*
     | 320x415, bukan sekadar "sebesar petaknya". Pembaca PDF bawaan menolak
     | melukis apa pun di bawah ukuran tertentu — pada 224x291 yang tergambar
     | cuma latar gelapnya, dan kotak hitam di dalam borang bukti bayar
     | terbaca seolah berkasnya yang rusak.
     */
    expect(str_contains($html, 'width: 320px; height: 415px;'))->toBeTrue(
        'bingkai PDF terlalu kecil — pembaca PDF-nya tidak akan melukis apa pun'
    );

    /*
     | Dan yang TIDAK bisa digambar peramban — docx, xlsx, zip — memakai ikon
     | jenisnya, bukan potongan huruf ekstensinya. Mata mengenali bentuk
     | lebih cepat daripada membaca.
     */
    expect(str_contains($html, "'<span class=\"ug-petak\"><i class=\"bi ' + ikon + '\"></i></span>'"))->toBeTrue();
    expect(str_contains($html, 'ug-singkat'))->toBeFalse('masih ada petak berisi potongan huruf');
});

it('menggambar rupa berkasnya juga di keping hasil, bukan hanya saat mengunggah', function () {
    $komponen = Livewire::actingAs(prAdmin())
        ->test(OrchaPembatalanDetail::class, ['id' => 6])
        ->set('buktiKembali', UploadedFile::fake()->image('bukti.png', 40, 40));

    UnggahPotongan::catatPeriksa($komponen->get('buktiKembali')->getFilename(), [
        'terverifikasi' => true, 'utuh' => true, 'jenis_cocok' => true,
        'jenis' => 'image/png', 'ukuran' => 1000, 'nama' => 'bukti.png',
    ]);

    $keping = ugKeping($komponen->call('$refresh')->html());

    /*
     | Keping hasil digambar SERVER supaya bertahan melewati render ulang.
     | Kartu yang digambar skrip hilang begitu Livewire menggambar ulang
     | medannya — dan itu terjadi tiap kali admin mengisi medan lain.
     */
    expect(str_contains($keping, '<img src="'))->toBeTrue('petak hasil tidak memuat gambarnya');

    // Ikon jenis SELALU ada di dasarnya, jadi gambar yang gagal dimuat
    // menyingkap ikon — bukan glif "gambar rusak" bawaan peramban.
    expect(str_contains($keping, 'bi-file-earmark'))->toBeTrue('tidak ada ikon jenis di dasar petak');
    expect(str_contains($keping, 'onerror="this.remove()"'))->toBeTrue();
});

it('tidak menulis tanda kurang-dari telanjang di skripnya', function () {
    $html = ugHalaman();

    /*
     | Satu tanda kurang-dari telanjang di dalam skrip yang ikut tergambar
     | membuat strip_tags() mengira ada tag yang dibuka, lalu menelan
     | SEGALANYA sampai tanda lebih-besar berikutnya.
     |
     | Kerusakannya tidak muncul di sini. Yang terjadi: satu uji lama di
     | layar yang sama melaporkan sebuah nominal "tidak ada di halaman"
     | padahal nominalnya tergambar jelas — assertSeeText memakai
     | strip_tags, dan seluruh sisa halaman sudah tertelan sejak
     | perulangan pertama di tabel CRC. Satu berkas skrip membutakan
     | penjaga di layar lain, dan arah tudingnya menyesatkan sepenuhnya.
     |
     | Repo ini sudah pernah kena bentuk lain dari cacat yang sama pada
     | penyisip penanda morph Livewire.
     */
    preg_match_all('/<script\b[^>]*>(.*?)<\/script>/s', $html, $cocok);

    expect(count($cocok[1]))->toBeGreaterThan(0, 'tidak ada satu pun blok skrip untuk diperiksa');

    $telanjang = [];
    foreach ($cocok[1] as $skrip) {
        if (preg_match_all('/<(?![a-zA-Z!\/])/', $skrip, $x, PREG_OFFSET_CAPTURE)) {
            foreach ($x[0] as [$_, $pada]) {
                $telanjang[] = trim(substr($skrip, max(0, $pada - 45), 60));
            }
        }
    }

    expect($telanjang)->toBe([], 'tulis pembandingnya memakai tanda lebih-besar');
});

it('bertahan melewati strip_tags, supaya assertSeeText layar ini tetap melihat', function () {
    /*
     | Penjaga di atas memeriksa sebabnya; yang ini memeriksa akibatnya.
     | Keduanya perlu: sebabnya bisa datang dari skrip lain di halaman yang
     | sama, dan akibatnya yang benar-benar merugikan.
     */
    $teks = strip_tags(ugHalaman());

    foreach (['Seharusnya kembali', 'Pengembalian Dana', 'Riwayat Keputusan'] as $terlihat) {
        expect(str_contains($teks, $terlihat))->toBeTrue(
            "'{$terlihat}' hilang sesudah strip_tags — ada yang menelan halamannya"
        );
    }
});

it('memanggil metode Livewire lewat proxy-nya dengan cara yang benar', function () {
    $html = ugHalaman();

    /*
     | `Livewire.find()` TIDAK memulangkan komponennya — ia memulangkan proxy
     | $wire milik komponen itu. Proxy itu mengubah setiap properti yang tidak
     | dikenalnya menjadi PEMANGGIL METODE DI SERVER. Jadi `hasil.$wire.call()`
     | tidak melempar galat JavaScript apa pun; ia dengan patuh meminta server
     | menjalankan metode bernama "$wire", dan yang dilihat admin:
     |
     |     Unable to call component method. Public method [$wire] not found
     |
     | Unggahannya sendiri tetap SELESAI 100% dan kartunya tetap berkata
     | "Terverifikasi" — yang gagal cuma serah-terimanya ke Livewire. Karena
     | itu tangkapan layar dan ketujuh angka tidak pernah melihatnya, dan
     | tiga belas penjaga di berkas ini pun hijau: semuanya mencocokkan TEKS,
     | dan teks yang salah tetap cocok.
     |
     | Yang menangkapnya tests/browser/periksa-unggah.js, yang menjalankan
     | pengunggahnya sungguhan lalu melaporkan metode yang BENAR-BENAR diminta.
     | Penjaga di bawah ini cuma garis kedua — murah, dan menyebut namanya.
     */
    expect(str_contains($html, 'wire.$call.apply(wire, arguments)'))->toBeTrue(
        'metode Livewire tidak dipanggil lewat $call milik proxy-nya'
    );

    expect(str_contains($html, '.$wire.call('))->toBeFalse(
        'proxy $wire diperlakukan seolah komponen — server akan diminta menjalankan metode "$wire"'
    );

    /*
     | Dan id komponennya diambil dari ATRIBUT DOM, bukan dari proxy. Dengan
     | alasan yang sama, `proxy.id` bukan id melainkan pemanggil metode "id" —
     | akibatnya setiap `wire:loading wire:target` di layar berhenti menyala,
     | diam-diam.
     */
    expect(str_contains($html, "id: akar.getAttribute('wire:id')"))->toBeTrue(
        'id komponen diambil dari proxy, bukan dari atribut DOM'
    );
});
