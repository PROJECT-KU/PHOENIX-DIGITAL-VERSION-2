<?php

/**
 * Layar Titipan Saldo: melihatnya per ORANG, bukan per baris.
 *
 * Daftar per baris menjawab "titipan mana ini". Yang ditanyakan saat layarnya
 * DIBUKA justru pertanyaan lain: "siapa saja yang punya titipan di kami, dan
 * berapa". Per baris, pertanyaan itu dijawab dengan menjumlahkan sendiri —
 * Pak Hadi muncul empat kali di tiga halaman berbeda, dan angka yang
 * disebutkan ke pelanggan adalah angka yang dihitung admin di kepalanya.
 *
 * Yang dijaga di sini: satuannya ikut berubah (orang, bukan baris), kendali
 * yang tidak berlaku HILANG alih-alih dimatikan, tombol per-baris tidak ikut
 * tergambar di atas data yang tidak punya id, dan ada jalan turun ke
 * rinciannya — tanpa itu tampilan ini jadi jalan buntu.
 */

use App\Livewire\Pages\Admin\Orcha\Saldo\OrchaSaldoList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function otpAdmin(): User
{
    $peran = Role::create(['name' => 'uji-otp-'.uniqid(), 'description' => 'Peran uji titipan per orang']);

    $izin = Permission::firstOrCreate(['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']);
    $peran->permissions()->attach($izin->id);

    $pengguna = User::factory()->create(['role_id' => $peran->id]);

    EmployeeDetail::create([
        'user_id' => $pengguna->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $pengguna->fresh();
}

/** Satu orang di daftar per-orang. Bentuknya berbeda dari baris titipan: tidak ada id. */
function otpOrang(array $ubah = []): array
{
    return array_merge([
        'whatsapp' => '081234567890', 'nama' => 'Pak Hadi',
        'nominal' => 3200000, 'nominal_teks' => 'Rp 3.200.000',
        'baris' => 4,
        'tertua' => '2026-08-06T09:00:00+07:00',
        'terbaru' => '2026-12-16T09:00:00+07:00',
        'umur_hari' => 144, 'mengendap' => true,

        // Riwayat uangnya. Angkanya MENUTUP dengan sengaja:
        // pernah = sisa + terpakai + dikembalikan. Fikstur yang tidak
        // menutup akan membuat uji tampilan di bawah membuktikan bentuk
        // yang tidak pernah dikirim Orcha.
        'pernah' => 5000000, 'pernah_teks' => 'Rp 5.000.000',
        'terpakai' => 1800000, 'terpakai_teks' => 'Rp 1.800.000',
        'dikembalikan' => 0, 'dikembalikan_teks' => 'Rp 0',
    ], $ubah);
}

/** Satu baris titipan, untuk tampilan per baris. */
function otpBaris(array $ubah = []): array
{
    return array_merge([
        'id' => 7, 'whatsapp' => '081234567890', 'nama' => 'Pak Hadi',
        'nominal' => 800000, 'nominal_teks' => 'Rp 800.000',
        'asal_kode' => 'OT-2412-ABCDEF', 'alasan' => 'Rombongan berkurang',
        'terpakai' => false, 'terpakai_kode' => null, 'terpakai_pada' => null,
        'dikembalikan' => false, 'dikembalikan_pada' => null,
        'dikembalikan_nominal' => null, 'dikembalikan_nominal_teks' => null,
        'dikembalikan_cara' => null, 'dikembalikan_ke' => null, 'dikembalikan_oleh' => null,
        'keadaan' => 'tersedia', 'umur_hari' => 12, 'mengendap' => false,
        'dicatat_oleh' => 'admin uji', 'dibuat_pada' => '2026-12-16T09:00:00+07:00',
    ], $ubah);
}

/**
 * Memalsukan Orcha. Balasannya ditentukan oleh parameter `kelompok` yang
 * BENAR-BENAR dikirim lemon — bukan oleh pilihan di uji. Itu disengaja:
 * kalau lemon lupa mengirimnya, ujinya harus merah, bukan diam-diam
 * mendapat bentuk yang dimintanya.
 */
function otpPasang(array $orang = [], array $baris = []): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    $orang = $orang ?: [otpOrang()];
    $baris = $baris ?: [otpBaris()];

    Http::fake(function ($permintaan) use ($orang, $baris) {
        if (str_contains($permintaan->url(), '/rujukan')) {
            return Http::response(['data' => []]);
        }

        $perOrang = str_contains($permintaan->url(), 'kelompok=orang');
        $data = $perOrang ? $orang : $baris;

        return Http::response([
            'data' => $data,
            'meta' => [
                'halaman' => 1, 'per_halaman' => 10, 'total' => count($data),
                'halaman_terakhir' => 1,
                'kelompok' => $perOrang ? 'orang' : 'baris',
                'ringkasan' => [
                    // Ringkasannya SELALU menyeluruh, tidak ikut berubah bentuk:
                    // tujuh titipan atas tiga orang, di kedua tampilan.
                    'tersedia_nominal' => 5450000, 'tersedia_teks' => 'Rp 5.450.000',
                    'tersedia_jumlah' => 7, 'orang' => 3,
                    'mengendap_jumlah' => 0, 'mengendap_nominal' => 0,
                    'mengendap_teks' => 'Rp 0', 'mengendap_hari' => 90,
                ],
            ],
        ]);
    });
}

test('bawaannya per baris — tampilan yang tidak punya satu pun tombol bukan tampilan pembuka', function () {
    /*
     | Semua tombol layar ini (betulkan, kembalikan, hapus) bekerja pada
     | BARIS. Membuka layar langsung di tampilan per orang berarti membuka
     | layar yang tidak bisa dipakai mengerjakan apa pun.
     */
    otpPasang();

    $komponen = Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class)
        ->assertSet('kelompok', 'baris');

    expect($komponen->html())->toContain('wire:click="bukaKembalikan(7)"');

    Http::assertSent(fn ($p) => str_contains($p->url(), '/saldo')
        && ! str_contains($p->url(), 'kelompok='));
});

test('memilih per orang mengirim kelompok=orang dan TIDAK mengirim keadaan', function () {
    /*
     | Keadaan sengaja dilepas. Mengelompokkan titipan yang SUDAH TERPAKAI
     | per orang menghasilkan satu angka besar per nama yang terbaca sebagai
     | "uang yang kami pegang" — padahal uang itu sudah tidak ada. Angka
     | seperti itu dipakai untuk menjawab pelanggan.
     */
    otpPasang();

    Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class)
        ->set('keadaan', 'semua')
        ->set('kelompok', 'orang');

    Http::assertSent(fn ($p) => str_contains($p->url(), 'kelompok=orang')
        && ! str_contains($p->url(), 'keadaan='));
});

test('tabel per orang menyebut totalnya, jumlah setorannya, dan umur yang TERTUA', function () {
    otpPasang([
        otpOrang(),
        otpOrang(['whatsapp' => '081298765432', 'nama' => 'Bu Sri',
            'nominal' => 500000, 'nominal_teks' => 'Rp 500.000',
            'baris' => 1, 'umur_hari' => 12, 'mengendap' => false]),
    ]);

    $html = Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class)
        ->set('kelompok', 'orang')->html();

    expect($html)->toContain('Pak Hadi')
        ->toContain('Rp 3.200.000')
        // Jumlah setorannya ikut disebut: Rp 3.200.000 dari satu transfer dan
        // dari enam transfer kecil adalah dua pekerjaan yang berbeda beratnya.
        ->toContain('4 titipan')
        ->toContain('1 titipan')
        ->toContain('Diam 144 hari')
        ->not->toContain('Diam 12 hari');
});

test('satuannya ikut berubah jadi ORANG, bukan tetap baris', function () {
    /*
     | "12 baris" pada daftar per orang terbaca sebagai 12 titipan, padahal
     | 12 orang bisa berarti 30 titipan — dan angka itu dipakai untuk
     | menaksir berapa lama membereskannya.
     */
    otpPasang();

    $perOrang = Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class)
        ->set('kelompok', 'orang')->html();

    expect($perOrang)->toContain('1 orang')
        ->not->toContain('1 baris');
});

test('tombol per-baris TIDAK tergambar di tampilan per orang', function () {
    /*
     | Data per orang tidak punya id. Tombol "Betulkan"/"Kembalikan"/"Hapus"
     | yang tetap tergambar di sana akan memanggil bukaUbah() dengan id yang
     | tidak ada — dan yang menekannya melihat jendela kosong, bukan galat.
     */
    otpPasang();

    $html = Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class)
        ->set('kelompok', 'orang')->html();

    expect($html)->not->toContain('wire:click="bukaKembalikan(')
        ->not->toContain('wire:click="bukaUbah(')
        ->not->toContain('data-action="hapus"');
});

test('kotak Keadaan HILANG di tampilan per orang, bukan dimatikan', function () {
    /*
     | Kendali yang kelabu tetap dibaca sebagai kendali, dan yang menekannya
     | tanpa hasil menyimpulkan layarnya rusak. Kotaknya hilang, dan
     | pencariannya memakai ruang yang ditinggalkan supaya barisnya habis —
     | tidak ada sisa yang terbaca sebagai lubang.
     */
    otpPasang();

    $komponen = Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class);

    expect($komponen->html())->toContain('id="sl-keadaan"');

    $perOrang = $komponen->set('kelompok', 'orang')->html();

    expect($perOrang)->not->toContain('id="sl-keadaan"')
        ->toContain('sl-saring is-orang');
});

test('kotak Dihitung per menandai pilihannya di MARKAH, bukan menunggu Livewire', function () {
    /*
     | Livewire menyelaraskan nilai terpilih lewat skripnya SETELAH halaman
     | hidup. Tanpa @selected, kotaknya tergambar menunjuk "Titipan" padahal
     | yang tampil daftar per orang — dan yang membacanya percaya pada
     | gambarnya, bukan pada tabelnya.
     */
    otpPasang();

    $html = Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class)
        ->set('kelompok', 'orang')->html();

    expect($html)->toContain('value="orang" selected');
});

test('ada jalan turun dari satu orang ke titipan-titipannya', function () {
    /*
     | Tanpa ini tampilan per orang jadi jalan buntu: ia menyebut angkanya
     | lalu tidak menyediakan satu pun cara melihat titipan yang
     | menyusunnya. Yang dikerjakan admin lalu: menyalin nomornya,
     | berpindah tampilan, menempelkannya ke kotak cari.
     */
    otpPasang();

    Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class)
        ->set('kelompok', 'orang')
        ->set('halaman', 3)
        ->call('lihatTitipanOrang', '081234567890')
        ->assertSet('kelompok', 'baris')
        ->assertSet('cari', '081234567890')
        // Keadaannya ikut kembali ke tersedia: angka yang baru saja dibaca
        // adalah jumlah yang masih bisa dipakai, dan mendarat di daftar yang
        // memuat yang sudah terpakai membuat barisnya tidak berjumlah segitu.
        ->assertSet('keadaan', 'tersedia')
        ->assertSet('halaman', 1);
});

test('kolom Titipannya menyebut yang PERNAH masuk dan yang sudah dipakai', function () {
    /*
     | Lahir dari selisih yang benar-benar dipersoalkan pemilik proyek
     | 29 Des 2026: layar menyebut satu angka — sisa yang masih dipegang —
     | dan menjumlah tangan baris-baris titipan orang yang sama memberi
     | angka yang jauh lebih besar. Keduanya benar, tapi layar hanya
     | menyebut satu, jadi yang menghitung tangan menyimpulkan layarnya
     | salah lalu berhenti memercayai angkanya.
     |
     | Yang dijaga: ketiga angkanya ada di SATU kolom dan terbaca
     | menjumlah, bukan tersebar jadi kolom-kolom baru yang menuntut lebar
     | yang tidak dipunyai tabel ini.
     */
    otpPasang();

    $html = Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class)
        ->set('kelompok', 'orang')
        ->html();

    /*
     | Penandanya frasa BESERTA angkanya dalam satu tag. Mencocokkan
     | "pernah masuk" saja lolos hampa: frasa itu juga ada di komentar CSS
     | blok gayanya, dan komentar CSS ikut terkirim ke peramban — ujinya
     | akan hijau walau selnya kosong. Sudah menggigit di putaran ini.
     */
    expect($html)->toContain('Rp 3.200.000')       // yang MASIH dipegang
        ->toContain('class="sl-orang-riwayat"')
        ->toContain('pernah masuk <b>Rp 5.000.000</b>')
        ->toContain('sudah dipakai <b>Rp 1.800.000</b>');

    // Satu kolom, bukan kolom baru: kepala tabelnya tetap berempat. Kolom
    // kelima akan memaksa min-width naik di atas 660px, dan di 768px
    // pembungkusnya cuma 681px. Dihitung dari kelas kolomnya, bukan dari
    // '<th' — pola itu ikut mencocok '<thead' dan hasilnya selalu lebih satu.
    expect(substr_count($html, '<th class="sl-kol-orang'))->toBe(4);
});

test('yang titipannya BELUM PERNAH keluar tidak mendapat baris riwayat', function () {
    /*
     | Kalau tidak ada yang keluar, "pernah masuk" sama persis dengan angka
     | di atasnya. Angka yang sama ditulis dua kali membuat orang mencari
     | bedanya, tidak menemukan apa pun, lalu curiga salah satunya keliru —
     | kebalikan dari yang hendak diperbaiki baris ini.
     */
    otpPasang([otpOrang([
        'nominal' => 500000, 'nominal_teks' => 'Rp 500.000', 'baris' => 1,
        'pernah' => 500000, 'pernah_teks' => 'Rp 500.000',
        'terpakai' => 0, 'terpakai_teks' => 'Rp 0',
        'dikembalikan' => 0, 'dikembalikan_teks' => 'Rp 0',
    ])]);

    $html = Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class)
        ->set('kelompok', 'orang')
        ->html();

    expect($html)->toContain('Rp 500.000')
        ->not->toContain('class="sl-orang-riwayat"');
});

test('uang yang DIKEMBALIKAN disebut terpisah dari yang dipakai', function () {
    /*
     | Dua jalan keluar yang artinya sangat berbeda: dipakai berarti uangnya
     | jadi pembayaran pesanan lain, dikembalikan berarti uangnya ditransfer
     | balik. Satu angka gabungan membuat admin tidak bisa menjawab "sudah
     | kami kirim balik belum?" — pertanyaan yang paling sering ditanyakan
     | justru oleh orang yang titipannya sudah dikembalikan.
     */
    otpPasang([otpOrang([
        'nominal' => 200000, 'nominal_teks' => 'Rp 200.000', 'baris' => 1,
        'pernah' => 1000000, 'pernah_teks' => 'Rp 1.000.000',
        'terpakai' => 0, 'terpakai_teks' => 'Rp 0',
        'dikembalikan' => 800000, 'dikembalikan_teks' => 'Rp 800.000',
    ])]);

    $html = Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class)
        ->set('kelompok', 'orang')
        ->html();

    expect($html)->toContain('sudah dikembalikan <b>Rp 800.000</b>')
        ->toContain('pernah masuk <b>Rp 1.000.000</b>')
        // Nol tidak ditulis: "sudah dipakai Rp 0" adalah baris yang tidak
        // memberi tahu apa pun sambil memakan tinggi baris tabelnya.
        ->not->toContain('sudah dipakai <b>');
});

test('Orcha yang belum mengirim angkanya tidak membuat layarnya merah', function () {
    /*
     | lemon dan Orcha dipasang terpisah. Selama jeda di antaranya, layar ini
     | akan menerima bentuk LAMA — tanpa kunci pernah/terpakai sama sekali.
     | Yang boleh terjadi: barisnya tidak tergambar. Yang tidak boleh:
     | "Undefined array key" yang memerahkan seluruh layar, termasuk daftar
     | yang sebenarnya baik-baik saja.
     */
    $lama = otpOrang();
    unset($lama['pernah'], $lama['pernah_teks'], $lama['terpakai'],
        $lama['terpakai_teks'], $lama['dikembalikan'], $lama['dikembalikan_teks']);

    otpPasang([$lama]);

    $html = Livewire::actingAs(otpAdmin())->test(OrchaSaldoList::class)
        ->set('kelompok', 'orang')
        ->html();

    expect($html)->toContain('Rp 3.200.000')
        ->toContain('4 titipan')
        ->not->toContain('class="sl-orang-riwayat"');
});

test('empat lebar kolomnya menjumlah PERSIS sebesar min-width tabelnya', function () {
    /*
     | `table-layout: fixed` membagi sisa lebar ke kolom yang tidak
     | menyebutkan lebarnya. Kalau keempat lebar itu menjumlah KURANG dari
     | min-width, sisanya diserap satu kolom dan terbaca sebagai lubang;
     | kalau LEBIH, min-width-nya berbohong dan tabelnya menggulir di dalam
     | pembungkus — gulir yang TIDAK terhitung oleh ketujuh angka kerapian.
     |
     | 660 bukan angka karangan: di 768px, satu piksel di atas batas kartu,
     | pembungkusnya cuma 681px. Terukur bungkus client=681 scroll=681.
     |
     | Lahir saat kolom "Titipannya" dilebarkan 29 Des 2026 supaya
     | "pernah masuk Rp 6.800.000" muat: lebarnya DIGESER antar-kolom,
     | bukan ditambah.
     */
    $gaya = file_get_contents(resource_path(
        'views/livewire/pages/admin/orcha/saldo/index.blade.php'
    ));

    preg_match('/\.sl-tabel\.is-orang \{ min-width: (\d+)px; \}/', $gaya, $atap);
    expect($atap)->not->toBeEmpty('min-width tabel per-orang tidak ditemukan');

    preg_match_all('/\.sl-kol-orang-\w+ \{ width: (\d+)px; \}/', $gaya, $kolom);

    // Penjaga yang tidak menemukan apa pun akan lolos hampa dengan 0 === 0.
    expect($kolom[1])->toHaveCount(4);
    expect(array_sum(array_map('intval', $kolom[1])))->toBe((int) $atap[1]);
});

test('tulis pratinjau daftar per orang', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    otpPasang([
        otpOrang(),
        otpOrang(['whatsapp' => '081298765432', 'nama' => 'Bu Sri Wahyuni',
            'nominal' => 1750000, 'nominal_teks' => 'Rp 1.750.000',
            'baris' => 2, 'tertua' => '2026-10-02T09:00:00+07:00',
            'umur_hari' => 87, 'mengendap' => false,
            'pernah' => 4250000, 'pernah_teks' => 'Rp 4.250.000',
            'terpakai' => 1500000, 'terpakai_teks' => 'Rp 1.500.000',
            'dikembalikan' => 1000000, 'dikembalikan_teks' => 'Rp 1.000.000']),
        // Orang yang titipannya BELUM PERNAH keluar: selnya sengaja tanpa
        // baris riwayat, supaya tangkapannya memuat kedua bentuk sel dan
        // bedanya bisa dilihat, bukan dibayangkan.
        otpOrang(['whatsapp' => '081211112222', 'nama' => '',
            'nominal' => 500000, 'nominal_teks' => 'Rp 500.000',
            'baris' => 1, 'tertua' => '2026-12-16T09:00:00+07:00',
            'umur_hari' => 12, 'mengendap' => false,
            'pernah' => 500000, 'pernah_teks' => 'Rp 500.000',
            'terpakai' => 0, 'terpakai_teks' => 'Rp 0']),
    ]);

    $halaman = $this->actingAs(otpAdmin())
        ->get('/admin/orcha/titipan-saldo?lihat=orang')->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($halaman)->toContain('livewire.js')
        ->toContain('Rp 3.200.000')
        ->toContain('4 titipan')
        ->toContain('pernah masuk <b>Rp 5.000.000</b>')
        ->toContain('Tanpa nama');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/saldo-per-orang.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $halaman
    ));

    expect(file_exists($dir.'/saldo-per-orang.html'))->toBeTrue();
})->group('pratinjau');
