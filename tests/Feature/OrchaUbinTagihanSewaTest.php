<?php

/**
 * Ubin "Total tagihan" di detail Sewa Kendaraan harus menyebut keadaan
 * uangnya, bukan cuma totalnya.
 *
 * Dilaporkan pemilik proyek 30 Desember 2026 dengan satu kalimat: *"sudah
 * bayar pakai titipan kenapa masih ada tagihan?"* — pada pesanan yang kartu
 * Tagihan & Pembayaran di bawahnya SUDAH menulis "Lunas".
 *
 * Sebabnya bukan uangnya. Uangnya benar: titipan Rp 400.000 masuk sebagai
 * pembayaran, sisanya nol. Yang salah ubin di kepala halaman — ia menampilkan
 * `total_tagihan` apa adanya dan tidak pernah menyebut berapa yang sudah
 * masuk, jadi sesudah dibayar penuh pun ia tetap berbunyi "Rp 400.000". Di
 * deretan ubin yang isinya angka-angka terutang, itu terbaca sebagai SISA.
 *
 * Dua tempat di SATU layar yang saling membantah, dan yang dipercaya yang di
 * atas — karena itu yang terbaca lebih dulu, dan karena itu yang dipakai
 * admin untuk memutuskan apakah perlu menagih.
 *
 * Layar Pendaftaran Trip tidak pernah punya masalah ini: di sana ubinnya
 * bertiga — total, sudah dibayar, belum dibayar. Yang dikerjakan di sini
 * membawa keterangan yang sama ke ubin tunggalnya.
 */

use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

require_once __DIR__.'/OrchaLengkapiPesertaTest.php';

/**
 * Satu pesanan sewa dengan keadaan uang yang disebut utuh.
 *
 * `tagihan` dikirim lengkap seperti TagihanPesanan::untuk() memulangkannya —
 * fake yang separuh membuat ubinnya diam karena datanya tidak ada, bukan
 * karena kodenya benar, dan penjaga ini akan lolos hampa.
 */
function utsSewa(int $total, int $sudah): array
{
    $sisa = max(0, $total - $sudah);
    $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');

    return [
        'id' => 5, 'kode' => 'SK-2312-6WXXE9', 'nama' => 'joko', 'whatsapp' => '081234567890',
        'email' => null,
        'kendaraan' => ['id' => 1, 'nama' => 'Sigra', 'transmisi' => 'Manual',
            'sebutan' => 'Sigra R Deluxe', 'kapasitas' => 6, 'kursi_total' => 7],
        'sopir_label' => 'dengan sopir', 'operasional_label' => '-', 'satuan' => 'hari',
        'satuan_label' => 'Hari', 'durasi' => 1, 'durasi_label' => '1 hari',
        'tanggal_mulai' => '2026-12-24', 'jam_mulai' => '08:00', 'dengan_sopir' => true,
        'lokasi_antar' => 'Jogja', 'lokasi_kembali' => 'Jogja', 'tujuan' => null,
        'luar_kota' => false, 'tanggal_selesai' => '2026-12-25', 'jam_selesai' => '08:00',
        'jadwal_selesai' => null, 'terlambat' => false, 'terlambat_menit' => 0,
        'denda_keterlambatan_usulan' => 0, 'denda_kerusakan_usulan' => 0,
        'rincian_denda_kerusakan' => [], 'rincian_denda' => [],
        'diserahkan_pada' => null, 'dikembalikan_pada' => null,
        'kilometer_awal' => null, 'kilometer_akhir' => null,
        'bahan_bakar_awal' => null, 'bahan_bakar_akhir' => null,
        'jaminan' => null, 'berkas_jaminan' => null,
        'kondisi_awal' => [], 'kondisi_akhir' => [], 'kerusakan_baru' => [],
        'kondisi_unit_terkini' => [], 'estimasi_biaya' => $total,
        'denda_keterlambatan' => 0, 'denda_kerusakan' => 0, 'denda_lain' => 0,
        'catatan_denda' => null, 'total_denda' => 0, 'total_tagihan' => $total,
        'catatan' => null, 'status' => 'dp_masuk', 'status_label' => 'DP Masuk',
        'dibuat_pada' => '2026-12-23T09:00:00+07:00',
        'tagihan' => [
            'total' => $total, 'total_teks' => $rp($total),
            'sudah' => $sudah, 'sudah_teks' => $rp($sudah),
            'sisa' => $sisa, 'sisa_teks' => $rp($sisa),
            'dp' => (int) round($total * 0.3), 'dp_teks' => $rp((int) round($total * 0.3)),
            'dp_persen' => 30, 'lunas' => $sisa <= 0, 'jenis_disarankan' => 'pelunasan',
        ],
    ];
}

function utsLayar(array $sewa): string
{
    /*
     | Lupakan stub sebelumnya SEBELUM memasang yang baru.
     |
     | Http::fake() MENUMPUK, dan yang COCOK DULUAN yang menang — jadi uji
     | yang memanggil utsLayar() dua kali (lunas lalu sisa) mendapat jawaban
     | PERTAMA dua-duanya, dan membandingkan satu keadaan dengan dirinya
     | sendiri. Itu sudah terjadi di berkas ini: penjaga warnanya HIJAU
     | sementara kelasnya dipaku jadi satu, karena render "sisa" tidak
     | pernah benar-benar terjadi.
     */
    Http::clearResolvedInstances();
    app()->forgetInstance(Illuminate\Http\Client\Factory::class);

    // Rujukan disimpan sebentar; tanpa ini render kedua memakai salinan lama.
    cache()->forget('orcha.rujukan');

    Http::fake([
        /*
         | Rujukan ikut di-fake, dan itu bukan kelengkapan belaka: tanpa
         | status_penyewaan kotak pilih keadaan di kepala halaman tergambar
         | TANPA SATU PUN butir, dan uji yang mencari kata di situ lulus dari
         | tempat lain di halaman tanpa pernah menyentuh kotaknya. Sudah
         | terjadi sekali di sini.
         */
        '*/rujukan*' => Http::response(['data' => ['status_penyewaan' => [
            'baru' => 'Baru', 'dikonfirmasi' => 'Dikonfirmasi', 'dp_masuk' => 'DP Masuk',
            'berjalan' => 'Sedang Berjalan', 'selesai' => 'Selesai', 'batal' => 'Batal',
        ]]]),
        '*/penyewaan*' => Http::response(['data' => $sewa]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);

    return Livewire::actingAs(adminPeserta())
        ->test(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class, ['penyewaan' => 5])
        ->html();
}

/**
 * Isi ubin "Total tagihan" saja — bukan seluruh halaman.
 *
 * Mencari kalimatnya di seluruh HTML tidak membuktikan apa pun: "Lunas"
 * sudah ada di kartu Tagihan & Pembayaran jauh di bawah, dan justru
 * KEBERADAANNYA di sana yang membuat ubin di atas membantahnya. Yang
 * dipersoalkan letaknya, jadi yang diperiksa harus letaknya.
 */
function utsUbin(string $html): string
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);

    $xp = new DOMXPath($dom);
    $ubin = $xp->query("//span[contains(@class,'dsb-stat-label')][normalize-space()='Total tagihan']/..");

    expect($ubin->length)->toBe(1, 'ubin "Total tagihan" tidak ketemu, atau ada lebih dari satu');

    return $ubin->item(0)->textContent;
}

test('ubin Total tagihan menyebut LUNAS saat tagihannya sudah tertutup', function () {
    /*
     | Angka pemilik proyek apa adanya: Rp 400.000, seluruhnya dibayar dari
     | titipan. Sebelum perbaikan ini ubinnya cuma berbunyi "Rp 400.000" —
     | sama persis dengan bunyinya sebelum sepeser pun masuk.
     */
    $ubin = utsUbin(utsLayar(utsSewa(400_000, 400_000)));

    expect($ubin)->toContain('Rp 400.000')
        ->toContain('Lunas')
        ->toContain('sudah masuk');

    // Dan TIDAK menyebut sisa, karena tidak ada sisanya.
    expect($ubin)->not->toContain('Sisa');
});

test('ubin Total tagihan menyebut SISANYA saat belum tertutup', function () {
    /*
     | Sisi lain dari penjaga di atas, dan ia yang membuat penjaga itu
     | berarti: ubin yang SELALU berbunyi "Lunas" juga lolos dari uji
     | pertama. Yang diuji di sini bahwa ubinnya benar-benar membaca
     | keadaannya, bukan menulis satu kalimat untuk segala keadaan.
     */
    $ubin = utsUbin(utsLayar(utsSewa(400_000, 150_000)));

    expect($ubin)->toContain('Rp 400.000')
        ->toContain('Sisa')
        ->toContain('Rp 250.000')
        ->toContain('Rp 150.000');

    expect($ubin)->not->toContain('Lunas');
});

test('ubin Total tagihan DIAM saat tagihannya belum bisa dihitung', function () {
    /*
     | Pesanan yang harganya belum ada tidak punya blok `tagihan`. "Rp 0
     | sudah masuk" di situ adalah pernyataan yang tidak benar, dan ia tampil
     | seperti hasil hitungan — bentuk cacat yang sama dengan "untung kotor
     | Rp 0" pada sewa yang modalnya belum dicatat, dan yang sudah dihindari
     | di ubin sebelahnya.
     */
    $sewa = utsSewa(400_000, 400_000);
    unset($sewa['tagihan']);

    $ubin = utsUbin(utsLayar($sewa));

    expect($ubin)->not->toContain('Lunas');
    expect($ubin)->not->toContain('sudah masuk');
});

/** Kelas pada keterangan DI DALAM ubin "Total tagihan". */
function utsKelasKet(string $html): string
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);

    $xp = new DOMXPath($dom);
    $ket = $xp->query(
        "//span[contains(@class,'dsb-stat-label')][normalize-space()='Total tagihan']"
        ."/../span[contains(@class,'dsb-stat-ket')]"
    );

    expect($ket->length)->toBe(1, 'keterangan di ubin "Total tagihan" tidak ketemu');

    return (string) $ket->item(0)->getAttribute('class');
}

test('warna keterangannya ikut keadaan uangnya, bukan tetap satu warna', function () {
    /*
     | Di deretan enam ubin, satu-satunya yang dicari admin adalah "beres
     | atau belum" — dan itu harus terbaca sebelum angkanya dibaca. Kelasnya
     | yang dijaga, bukan kodenya: nilai warnanya hidup di lembar gaya, dan
     | uji yang mencocokkan hex akan merah tiap kali nadanya disetel.
     |
     | DIBACA DARI MARKAHNYA, bukan dicari di seluruh halaman — dan ini
     | lahir dari uji ini sendiri yang sempat HIJAU saat kelasnya dipaku
     | jadi satu. Sebabnya: lembar gayanya inline di blade yang sama, jadi
     | teks "sw-tagihan-sisa" SELALU ada di HTML sebagai aturan CSS, apa pun
     | yang digambar markahnya. Jebakan yang sudah tercatat di repo ini untuk
     | penghitung .ts-modal, dan tetap menggigit lagi di sini.
     */
    expect(utsKelasKet(utsLayar(utsSewa(400_000, 400_000))))
        ->toContain('sw-tagihan-lunas')
        ->not->toContain('sw-tagihan-sisa');

    expect(utsKelasKet(utsLayar(utsSewa(400_000, 150_000))))
        ->toContain('sw-tagihan-sisa')
        ->not->toContain('sw-tagihan-lunas');
});

test('angkanya tetap tergambar walau tagihannya datang tanpa kunci teks', function () {
    /*
     | TagihanPesanan::untuk() memulangkan sudah_teks & sisa_teks, tapi tidak
     | setiap pemanggil merakit tagihan lewat jalan itu — pratinjau dan
     | beberapa fake mengirim angkanya saja. Kalau ubinnya membaca kunci
     | teksnya, barisnya tergambar "Sisa  · sudah masuk" : lubang persis di
     | tempat angka uang, pada baris yang dibaca untuk memutuskan menagih
     | atau tidak. Karena itu angkanya dirakit dari nilai ANGKANYA.
     */
    $sewa = utsSewa(400_000, 150_000);
    unset($sewa['tagihan']['sudah_teks'], $sewa['tagihan']['sisa_teks'], $sewa['tagihan']['total_teks']);

    expect(utsUbin(utsLayar($sewa)))
        ->toContain('Rp 250.000')
        ->toContain('Rp 150.000');
});

test('ubin DIAM saat tagihannya nol — lunas di situ pernyataan kosong', function () {
    /*
     | `tagihan.lunas` bernilai BENAR juga saat totalnya nol, yaitu saat
     | harganya belum ditentukan karena vendornya belum dipilih. "Lunas — Rp 0
     | sudah masuk" di situ adalah pernyataan tentang peristiwa yang tidak
     | pernah terjadi, dan ia tampil seperti hasil hitungan — admin lalu
     | berhenti menagih pesanan yang belum pernah dibayar sepeser pun.
     |
     | Pagar yang sama dipakai LabelKeadaanSewa untuk lencana keadaannya,
     | supaya ubin dan lencana tidak pernah berkata lain tentang pesanan yang
     | sama.
     */
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.utsLayar(utsSewa(0, 0)));

    $xp = new DOMXPath($dom);
    $ket = $xp->query(
        "//span[contains(@class,'dsb-stat-label')][normalize-space()='Total tagihan']"
        ."/../span[contains(@class,'sw-tagihan-lunas') or contains(@class,'sw-tagihan-sisa')]"
    );

    expect($ket->length)->toBe(0, 'ubinnya berbicara padahal harganya belum ada');
});

test('kedua warnanya lewat 4,5:1 di atas latar ubin', function () {
    /*
     | Dihitung, bukan dikira — dan angka yang pertama kali saya tulis di
     | komentar lembar gayanya ternyata meleset (4,83 dan 4,52; yang benar
     | 5,48 dan 5,02). Karena itu rumusnya dijalankan di sini, bukan
     | dipercayakan pada ingatan.
     |
     | Latarnya #fff, dari .dsb-stat di dasbor-gaya — bukan diduga: ubin ini
     | memang kartu putih di atas halaman abu.
     */
    $luminansi = function (string $hex): float {
        $hex = ltrim($hex, '#');
        $kanal = [];

        for ($i = 0; $i < 3; $i++) {
            $v = hexdec(substr($hex, $i * 2, 2)) / 255;
            $kanal[] = $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $kanal[0] + 0.7152 * $kanal[1] + 0.0722 * $kanal[2];
    };

    $rasio = function (string $a, string $b) use ($luminansi): float {
        $x = $luminansi($a);
        $y = $luminansi($b);

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    };

    $gaya = file_get_contents(
        (new ReflectionClass(App\Livewire\Pages\Admin\Orcha\Penyewaan\OrchaPenyewaanDetail::class))
            ->getFileName()
    );

    // Warnanya diambil DARI berkas yang dipakai, bukan diketik ulang di
    // sini: uji yang memegang salinannya sendiri tetap hijau sesudah
    // warnanya disetel jadi yang tidak terbaca.
    $blade = resource_path('views/livewire/pages/admin/orcha/penyewaan/detail.blade.php');
    $isi = file_get_contents($blade);

    foreach (['sw-tagihan-lunas', 'sw-tagihan-sisa'] as $kelas) {
        expect($isi)->toContain('.sw-tagihan-'.explode('-', $kelas)[2]);

        preg_match('/\.dsb-stat-ket\.'.preg_quote($kelas, '/').'\s*\{[^}]*color:\s*(#[0-9a-fA-F]{6})/', $isi, $cocok);

        expect($cocok)->not->toBeEmpty("warna untuk .$kelas tidak ketemu di lembar gayanya");
        expect(round($rasio($cocok[1], '#ffffff'), 2))->toBeGreaterThanOrEqual(4.5);
    }

    expect($gaya)->not->toBeEmpty();
});
