<?php

use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\OrchaCalonPerhatian;
use App\Support\OrchaUangKembaliPerhatian;
use Illuminate\Support\Facades\Http;

/**
 * Enam menu Orcha jadi tiga (27 Des 2026).
 *
 * "Pembatalan & Titipan" memuat Pengajuan Pembatalan + Titipan Saldo;
 * "Calon Pelanggan" memuat Pesan Kontak + Daftar Tunggu + Find Your Journey.
 * Halamannya TETAP lima, lengkap dengan saringan khas masing-masing; yang
 * disatukan pintunya, dan perpindahannya lewat bilah tab di kepala tiap layar.
 *
 * Yang dijaga di sini bukan rupanya, melainkan empat hal yang kalau putus
 * tidak menimbulkan galat apa pun:
 *
 *   1. jalan antar-tab dari mana pun admin berada;
 *   2. menu yang tetap MENYALA di semua tabnya — pintunya tetap ada dan
 *      halamannya tetap terbuka, hanya bilah samping yang berhenti memberi
 *      tahu admin ia sedang berada di mana;
 *   3. angka penanda yang sama di menu maupun di tab;
 *   4. tab tanpa hitungan menggambar "—", BUKAN "0" — dan yang satu itu soal
 *      uang pelanggan yang masih kami pegang.
 */
function adminMenuGabung(): User
{
    $role = Role::create(['name' => 'uji-gabung-'.uniqid(), 'description' => 'Peran uji menu gabungan']);

    $izin = Permission::firstOrCreate(
        ['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']
    );
    $role->permissions()->attach($izin->id);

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

    // Penanda disimpan sebentar lintas permintaan; sisa dari uji sebelumnya
    // membuat angka di sini terbaca seperti bug yang tidak ada.
    cache()->flush();

    /*
     | Satu panggilan Http::fake saja.
     |
     | Memanggilnya dua kali TIDAK mengganti daftar stub, melainkan
     | menambahkannya — dan yang pertama menang. Stub kedua tidak pernah jalan,
     | tanpa galat apa pun.
     */
    Http::fake([
        '*/pembatalan/perhatian*' => Http::response(['data' => [
            'diajukan' => 2, 'diproses' => 1, 'disetujui' => 0,
        ]]),
        '*/pesan/perhatian*' => Http::response(['data' => [
            'belum_dibaca' => 5, 'belum_dibalas' => 7, 'arsip' => 2,
            'baru' => 4, 'lama' => 1,
        ]]),
        '*/daftar-tunggu/perhatian*' => Http::response(['data' => [
            'perlu_dihubungi' => 3, 'menunggu' => 12, 'dikabari' => 40,
        ]]),
        '*/pendaftaran/perhatian*' => Http::response(['data' => [
            'baru' => 0, 'dihubungi' => 0, 'telat_lunas' => 0,
        ]]),
        '*/penyewaan/perhatian*' => Http::response(['data' => [
            'baru' => 0, 'telat' => 0, 'denda' => 0,
        ]]),
        '*/pembayaran/menunggu*' => Http::response(['data' => [
            'jumlah' => 0, 'nominal' => 0,
        ]]),
        '*/rujukan*' => Http::response(['data' => [
            'status_pendaftaran' => [], 'status_pembayaran' => [], 'status_penyewaan' => [],
            'paket_wisata' => [], 'status_pembatalan' => [], 'keperluan_pesan' => [],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => [
            'halaman' => 1, 'per_halaman' => 10, 'total' => 0, 'halaman_terakhir' => 1,
        ]]),
    ]);
});

/** @return array<int, array{0: string, 1: array<int, string>, 2: string}> */
function menuBertab(): array
{
    return [
        ['admin.orcha.pembatalan', ['admin.orcha.pembatalan', 'admin.orcha.saldo'], 'Pembatalan & Titipan'],
        ['admin.orcha.pesan', [
            'admin.orcha.pesan', 'admin.orcha.daftar-tunggu', 'admin.orcha.find-your-journey',
        ], 'Calon Pelanggan'],
    ];
}

test('tiap layar membawa bilah tab yang memuat jalan ke semua saudaranya', function () {
    $pengguna = adminMenuGabung();

    foreach (menuBertab() as [, $tabs, $judul]) {
        foreach ($tabs as $rute) {
            $isi = $this->actingAs($pengguna)->get(route($rute))->assertOk()->getContent();

            expect($isi)->toContain('class="ft-tab"');

            // Jalan ke SEMUA tab lain harus ada dari mana pun admin berada;
            // satu layar yang kehilangan bilahnya jadi jalan buntu tanpa galat.
            foreach ($tabs as $tujuan) {
                expect($isi)->toContain('href="'.route($tujuan).'"');
            }
        }
    }
});

test('tepat satu tab menyala di tiap layar, dan yang menyala memang halamannya', function () {
    $pengguna = adminMenuGabung();

    foreach (menuBertab() as [, $tabs]) {
        foreach ($tabs as $rute) {
            $isi = $this->actingAs($pengguna)->get(route($rute))->assertOk()->getContent();

            // Dua kartu menyala berarti admin tidak bisa lagi membaca ia
            // sedang di mana.
            expect(substr_count($isi, 'ft-tab-butir is-aktif'))->toBe(1, "Tab aktif di {$rute}");

            $pil = strpos($isi, 'ft-tab-butir is-aktif');
            $potong = substr($isi, max(0, $pil - 400), 400);

            // toContain() menerima BANYAK jarum, bukan jarum + pesan: kalimat
            // yang dikira pesan akan ikut dicari di dalam halaman.
            expect($potong)->toContain(route($rute));
        }
    }
});

test('menunya tetap menyala di bilah samping pada semua tabnya', function () {
    $pengguna = adminMenuGabung();

    foreach (menuBertab() as [, $tabs, $judul]) {
        /*
         | e($judul), bukan $judul mentah.
         |
         | "Pembatalan & Titipan" keluar dari Blade sebagai
         | "Pembatalan &amp; Titipan", jadi penjaga yang mencari ampersand
         | telanjang tidak akan pernah menemukannya — dan kegagalannya
         | terbaca persis seperti menu yang hilang.
         */
        $nama = '>'.e($judul).'<';

        foreach ($tabs as $rute) {
            $isi = $this->actingAs($pengguna)->get(route($rute))->assertOk()->getContent();

            $bilah = substr($isi, strpos($isi, 'Orcha Journey'));
            $bilah = substr($bilah, 0, strpos($bilah, 'Kembali ke lemon'));

            // Satu baris menu, bukan dua atau tiga.
            expect(substr_count($bilah, $nama))->toBe(1, "Menu {$judul} di {$rute}");

            /*
             | Dan menunya MENYALA, termasuk saat yang dibuka tab kedua atau
             | ketiga. Ini yang paling gampang putus tanpa jejak: pintunya
             | tetap ada, halamannya tetap terbuka, hanya bilah sampingnya
             | berhenti memberi tahu admin ia sedang berada di mana.
             */
            $sebelum = substr($bilah, 0, strpos($bilah, $nama));
            $li = strrpos($sebelum, '<li class="sidebar-item');

            // str_contains + toBeTrue, bukan toContain berpesan: argumen kedua
            // toContain() adalah jarum KEDUA, bukan pesan kegagalan — kalimat
            // yang dikira pesan ikut dicari di dalam markahnya, dan ujinya
            // merah atas sesuatu yang sebenarnya benar.
            expect(str_contains(substr($sebelum, $li, 60), 'active'))
                ->toBeTrue("Menu {$judul} padam di {$rute}");
        }
    }
});

test('baris menu lamanya benar-benar hilang dari bilah samping', function () {
    /*
     | Bukan sekadar "menu barunya ada": kalau yang lama ikut tertinggal,
     | bilahnya justru bertambah panjang dan satu halaman punya dua pintu yang
     | menyala bergantian.
     |
     | Dicari di BILAHNYA, bukan di seluruh halaman — bilah tab di kepala
     | layarnya memang menyebut nama-nama itu, dan memang seharusnya.
     */
    $isi = $this->actingAs(adminMenuGabung())
        ->get(route('admin.orcha.pembatalan'))->assertOk()->getContent();

    $bilah = substr($isi, strpos($isi, 'Orcha Journey'));
    $bilah = substr($bilah, 0, strpos($bilah, 'Kembali ke lemon'));

    foreach (['>Titipan Saldo<', '>Pesan Kontak<', '>Daftar Tunggu<', '>Find Your Journey<'] as $lama) {
        expect($bilah)->not->toContain($lama);
    }
});

test('angka di menu sama dengan jumlah angka di tabnya', function () {
    // 2 diajukan + 1 diproses + 0 disetujui, dan titipan tanpa hitungan.
    expect(OrchaUangKembaliPerhatian::jumlah())->toBe(3);
    expect(OrchaUangKembaliPerhatian::judul())
        ->toContain('2 diajukan')
        ->toContain('1 sedang diproses');

    /*
     | 7 belum DIBALAS + 3 perlu dihubungi, dan peserta kuis tanpa hitungan.
     |
     | Dulu 5 belum DIBACA. Berubah 31 Des 2026 bersama penanda "sudah
     | dibalas" di Orcha: pesan yang dibuka pagi-pagi untuk dilihat isinya
     | lalu didiamkan hilang dari hitungan yang lama, padahal justru itu
     | pekerjaan yang tersisa. Angkanya memang jadi lebih besar daripada yang
     | belum dibuka, dan itu benar — yang sudah dibuka tanpa dijawab ikut
     | terhitung.
     */
    expect(OrchaCalonPerhatian::jumlah())->toBe(10);
    expect(OrchaCalonPerhatian::judul())
        ->toContain('4 pesan baru masuk')
        ->toContain('1 belum dibuka lewat sehari')
        ->toContain('3 kursinya terbuka');

    // Totalnya tidak dihitung ulang di bilah samping: ia memanggil kelas yang
    // sama dengan bilah tabnya.
    $bilah = file_get_contents(resource_path('views/livewire/layout/sidebar.blade.php'));

    expect($bilah)->toContain('OrchaUangKembaliPerhatian::class')
        ->toContain('OrchaCalonPerhatian::class');
});

test('tab tanpa hitungan menggambar tanda hubung, bukan nol', function () {
    /*
     | Lahir dari keputusan, bukan dari cacat — dan dicatat di sini supaya
     | tidak "dirapikan" jadi 0 oleh orang berikutnya.
     |
     | Titipan tidak pernah menunggu DIKERJAKAN: uangnya menunggu dipakai
     | pelanggan, dan yang memakainya bukan admin. Angka 0 yang menetap di
     | kartunya terbaca sebagai "tidak ada titipan" — kesimpulan yang salah
     | tentang uang pelanggan yang masih kami pegang. Peserta kuis sama:
     | tidak ada penanda sudah-dihubungi di mana pun untuk dihitung.
     */
    expect(OrchaUangKembaliPerhatian::perTab()['admin.orcha.saldo']['jumlah'])->toBeNull();
    expect(OrchaCalonPerhatian::perTab()['admin.orcha.find-your-journey']['jumlah'])->toBeNull();

    $isi = $this->actingAs(adminMenuGabung())
        ->get(route('admin.orcha.saldo'))->assertOk()->getContent();

    // Kartu Titipan Saldo-nya, bukan kartu sebelahnya.
    $kartu = substr($isi, strpos($isi, 'href="'.route('admin.orcha.saldo').'"'), 1500);

    expect($kartu)->toContain('—')
        ->toContain('Titipan Saldo')
        ->toContain('tidak punya angka yang menunggu dikerjakan')
        // Dan tanda hubungnya ditandai, supaya gayanya bisa membedakannya
        // dari angka nol yang memang sengaja dipucatkan. Terpotret: tanpa
        // itu "—" nyaris tak terlihat dan terbaca seperti kartu yang gagal
        // memuat angkanya.
        ->toContain('is-tanpa-angka');
});

test('glif ikon bilah tab ditengahkan oleh lembar gaya bilahnya sendiri, bukan oleh layarnya', function () {
    /*
     | Lahir dari cacat yang dilaporkan pemilik proyek: di layar Titipan
     | Saldo, glif di dalam kotak ikon duduk ~5px di bawah pusat kotaknya —
     | terukur dari tangkapan layarnya (ruang 16,5px di atas lawan 4,5px di
     | bawah pada kotak 38px), sementara di layar Pembatalan bilah yang SAMA
     | tergambar lurus.
     |
     | Sebabnya bukan ikonnya. Kerangka template menyetel
     | `.bi::before { vertical-align: sub }`, dan pembatalnya memang sudah
     | ada — tetapi berpagar `.dsb` / `.bt-panel` di dasbor-gaya. Layar yang
     | tidak memuat lembar itu mewarisi bentuk template apa adanya, jadi satu
     | bilah tab tergambar dua rupa tergantung layar mana yang membukanya.
     |
     | Yang dijaga di sini persis itu: aturannya harus SAMPAI ke layar yang
     | TIDAK memuat dasbor-gaya. Kalau suatu saat dipindah ke lembar gaya
     | milik layar, uji ini merah di layar berikutnya yang tidak memuatnya.
     |
     | Dibaca dari LEMBAR GAYANYA, bukan dari satu layar yang kebetulan
     | belum diporting — dan itu perubahan 31 Des 2026, bukan pelonggaran.
     |
     | Penjaga ini dulu membuka satu layar yang TIDAK memuat dasbor-gaya,
     | mula-mula Titipan Saldo lalu Daftar Tunggu, dan berpagar: kalau layar
     | buktinya ikut diporting, ia merah dan menyuruh dirinya dipindah.
     | Pagarnya menyala dua kali, dan pada kali kedua tidak ada lagi tempat
     | pindah — SETIAP layar Orcha yang memasang bilah tab kini memuat
     | dasbor-gaya. Syarat yang dijaga tidak berubah sedikit pun; yang habis
     | cuma layar yang bisa membuktikannya dari halaman jadi.
     |
     | Jadi yang dibaca sekarang berkas aturannya sendiri. Ini LEBIH ketat
     | daripada yang digantikannya: memindahkan aturannya ke dasbor-gaya
     | membuat uji ini merah seketika, tanpa menunggu ada layar tak terporting
     | yang kebetulan membukanya.
     */
    $bilah = file_get_contents(resource_path(
        'views/livewire/pages/admin/partials/kartu-tab-gaya.blade.php'
    ));

    // Kotak <i>-nya dibuat menyusut sepas glifnya…
    expect(preg_match('/\.pt-kartu-ikon i\.bi\s*\{[^}]*display:\s*flex/', $bilah))->toBe(
        1,
        'tanpa ini yang ditengahkan adalah kotak baris si <i>, bukan glifnya'
    );

    // …dan vertical-align: sub milik template dibatalkan di tempatnya.
    expect(preg_match('/\.pt-kartu-ikon i\.bi::before\s*\{[^}]*vertical-align:\s*baseline/', $bilah))->toBe(
        1,
        'vertical-align: sub milik kerangka template masih berlaku — glifnya melorot'
    );

    /*
     | Dan keduanya BERDIRI SENDIRI: tidak berpagar .dsb maupun .bt-panel.
     |
     | Inilah inti cacatnya. Aturan yang benar tetapi berpagar kelas milik
     | dasbor tidak pernah sampai ke layar yang memuat bilah tab tanpa
     | dasbor-gaya, dan satu bilah yang sama tergambar dua rupa tergantung
     | layar mana yang membukanya. Diperiksa di berkas bilahnya: kalau
     | aturannya suatu hari dipagari, dua pemeriksaan di atas tetap hijau.
     */
    expect($bilah)->not->toContain('.dsb .pt-kartu-ikon i.bi')
        ->not->toContain('.bt-panel .pt-kartu-ikon i.bi');
});
