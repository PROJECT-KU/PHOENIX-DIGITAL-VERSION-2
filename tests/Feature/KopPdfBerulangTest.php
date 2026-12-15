<?php

/**
 * Setiap ekspor PDF harus mencetak kopnya di SETIAP halaman, bukan hanya
 * halaman 1.
 *
 * Cacat yang dilaporkan pemilik proyek: lembar yang panjangnya lebih dari
 * satu halaman terbit tanpa kepala mulai halaman 2. Lembar yang tercerai —
 * dan lembar daftar memang dibagikan tercerai — tidak bisa dikenali lagi:
 * siapa yang mencetaknya, kapan, lembar apa ini.
 *
 * ===== Kenapa ujinya MENCETAK sungguhan =====
 *
 * HTML kop yang mengalir dan kop tetap TIDAK berbeda isinya; yang berbeda
 * hanya satu aturan CSS dan hasil cetaknya. Uji yang memeriksa HTML akan
 * hijau untuk kedua-duanya. Jadi tiap berkas di sini benar-benar dirender
 * dompdf, lalu teks per halaman dibaca kembali dari PDF-nya.
 *
 * ===== Yang DIGANTI dan yang ASLI =====
 *
 * Yang diambil dari berkas aslinya: SELURUH blok <style>-nya (termasuk
 *
 * @page dan @include gaya kop) dan markup kop di antara penanda
 * KOP:MULAI / KOP:SELESAI. Keduanya itulah yang menentukan kop terbit di
 * mana dan setinggi apa.
 *
 * Yang DIGANTI: isi badannya, dengan paragraf pengganjal secukupnya untuk
 * memaksa tiga halaman. Membangun data sungguhan untuk 20 ekspor berarti
 * memalsukan belasan model, dan isi badan tidak ikut menentukan letak kop.
 * Konsekuensinya jujur: uji ini TIDAK menangkap isi badan yang menimpa kop
 * karena posisinya sendiri (mis. position:absolute di dalam isi).
 */

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Blade;
use Tests\Support\TeksPdf;

/**
 * Potong <style> + kop dari berkas Blade aslinya, rakit jadi lembar uji,
 * cetak, kembalikan PDF-nya.
 */
function cetakUjiKop(string $berkas, array $data = [], string $kertas = 'a4', string $arah = 'portrait', int $ganjal = 150): string
{
    $sumber = file_get_contents(resource_path('views/'.$berkas));

    // Seluruh <style> diambil apa adanya — @page-nya ada di sana.
    preg_match_all('/<style>.*?<\/style>/s', $sumber, $gaya);

    // @include gaya ikut dibawa; tanpa itu @page dan tinggi kopnya hilang
    // dan lembar ujinya mengukur hal yang berbeda dari yang dicetak nyata.
    preg_match_all("/@include\('exports\.partials\.[a-z-]*gaya'\)/", $sumber, $gayaInc);

    // Salah satu harus ada. Tiga lembar cetak rombongan TIDAK punya <style>
    // sendiri sama sekali — seluruh gayanya ada di partial yang di-include.
    expect($gaya[0] !== [] || $gayaInc[0] !== [])->toBeTrue(
        "$berkas: tidak ada <style> maupun @include gaya");

    if (! preg_match('/\{\{--\s*KOP:MULAI\s*--\}\}(.*?)\{\{--\s*KOP:SELESAI\s*--\}\}/s', $sumber, $kop)) {
        // Kopnya ada di partial yang di-include; ikuti SETIAP include sampai
        // ketemu yang berpenanda. Mengambil include PERTAMA saja tidak cukup:
        // berkas ini juga meng-include partial GAYA, yang tidak punya markup
        // kop — dan ujinya lalu gagal seolah penandanya tidak pernah dipasang.
        preg_match_all("/@include\('(exports\.partials\.[a-z-]+)'/", $sumber, $inc);

        foreach ($inc[1] as $partial) {
            $isiPartial = file_get_contents(resource_path(
                'views/'.str_replace('.', '/', $partial).'.blade.php'));

            if (preg_match('/\{\{--\s*KOP:MULAI\s*--\}\}(.*?)\{\{--\s*KOP:SELESAI\s*--\}\}/s', $isiPartial, $kop)) {
                break;
            }
        }
    }

    expect($kop)->not->toBeEmpty("$berkas: penanda KOP:MULAI/KOP:SELESAI tidak ditemukan");

    $isi = '';
    for ($i = 1; $i <= $ganjal; $i++) {
        $isi .= '<p style="margin:0 0 8px;">Baris pengganjal nomor '.$i.'.</p>';
    }

    $lembar = '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
        .implode("\n", $gaya[0])
        .implode("\n", $gayaInc[0])
        .'</head><body>'.$kop[1].$isi.'</body></html>';

    return Pdf::loadHTML(Blade::render($lembar, $data))
        ->setPaper($kertas, $arah)
        ->output();
}

/**
 * Empat tuntutan, karena keempatnya bisa gagal sendiri-sendiri: kopnya
 * terbit di tiap halaman, cuma SEKALI per halaman, lembarnya memang lebih
 * dari satu halaman, dan tidak ada baris isi yang naik ke belakang kopnya.
 */
function periksaKop(string $berkas, string $penanda, array $data = [], string $kertas = 'a4', string $arah = 'portrait'): void
{
    $pdf = cetakUjiKop($berkas, $data, $kertas, $arah);
    $halaman = TeksPdf::perHalaman($pdf);

    expect(count($halaman))->toBeGreaterThanOrEqual(3, "$berkas: pengganjal gagal memaksa 3 halaman");

    foreach ($halaman as $i => $teks) {
        $nomor = $i + 1;
        // str_contains, BUKAN ->toContain($teks, $pesan): toContain di Pest
        // bersifat variadic — argumen keduanya diperlakukan sebagai JARUM
        // KEDUA, bukan pesan. Ujinya lalu merah dengan "kop hilang" untuk kop
        // yang ada, karena yang dicari ikut kalimat pesannya sendiri.
        expect(str_contains($teks, $penanda))->toBeTrue(
            "$berkas: kop hilang di halaman $nomor");
        expect(substr_count($teks, $penanda))->toBe(1,
            "$berkas: kop tergambar lebih dari sekali di halaman $nomor");
    }

    periksaKopTidakTertimpa($berkas, $pdf, $data, $kertas, $arah);
}

/**
 * Kop dan isi tidak boleh bertumpuk.
 *
 * Kop position:fixed TIDAK mendorong isi — ia digambar di atasnya. Jadi
 * margin atas halaman yang kurang dari tinggi kop menghasilkan kop yang
 * menimpa baris pertama, dan tidak ada satu pun uji HTML yang bisa
 * melihatnya.
 *
 * Cara memisahkan baris kop dari baris isi: lembar yang sama dicetak
 * SEKALI LAGI tanpa pengganjal. Di situ semua teks pasti milik kop, jadi
 * ketinggiannya diketahui pasti. Ketinggian itu lalu dibuang dari halaman 2
 * lembar penuh, dan sisanya pasti baris isi. Menebak "dua baris teratas
 * itu kop" akan salah pada kop satu baris maupun tiga baris.
 */
function periksaKopTidakTertimpa(string $berkas, string $pdf, array $data, string $kertas, string $arah): void
{
    $kopSaja = cetakUjiKop($berkas, $data, $kertas, $arah, ganjal: 0);
    $geoKop = TeksPdf::geometriPerHalaman($kopSaja);

    expect($geoKop)->not->toBeEmpty("$berkas: lembar kop-saja tidak menghasilkan halaman");

    $barisKop = array_map(fn ($t) => $t['atas'], $geoKop[0]['teks']);
    expect($barisKop)->not->toBeEmpty("$berkas: kop tidak menggambar teks apa pun");

    // Tinta kop yang paling bawah, TEKS MAUPUN PERSEGI.
    //
    // Mula-mula hanya teks yang dihitung, dan cacat sungguhan lolos:
    // bukti pemesanan punya pita ungu setinggi 118px sementara teks
    // terbawahnya cuma di 87px. Baris pertama halaman 2 tersembunyi UTUH
    // di balik pita, dan uji ini hijau. Ketahuan dengan MELIHAT PNG-nya.
    // Latar berwarna, garis pemisah, dan pita penuh semuanya persegi —
    // justru itulah bagian kop yang paling sering paling bawah.
    $kopTerbawah = max($barisKop);

    foreach ($geoKop[0]['persegi'] as $persegi) {
        $kopTerbawah = max($kopTerbawah, $persegi['atas'] + $persegi['tinggi']);
    }

    // Kop juga tidak boleh KELUAR dari kertas di sisi atas. Mengecilkan
    // margin atas halaman tidak membuat kop menimpa isi — `top` dihitung
    // dari tepi dalam margin, jadi kopnya ikut NAIK dan terpotong tepi
    // kertas, sementara pemeriksaan tumpang tindih tetap hijau. Terukur
    // pada mutasi margin 88px → 40px: garis dasar judulnya jatuh di -0,3px,
    // judulnya terpotong, dan ujinya lolos. Lantai 12px: garis dasar
    // serendah itu sudah menempelkan ujung huruf ke tepi kertas.
    expect(min($barisKop))->toBeGreaterThan(12.0,
        "$berkas: kop keluar dari kertas di sisi atas (garis dasar teratas "
        .min($barisKop).'px)');

    $geo = TeksPdf::geometriPerHalaman($pdf);
    expect(count($geo))->toBeGreaterThanOrEqual(2, "$berkas: butuh halaman 2 untuk memeriksa tumpang tindih");

    // Halaman 2, bukan 1: halaman 1 boleh punya judul yang memang duduk
    // tinggi, dan yang ditanyakan di sini justru halaman lanjutan.
    $isi = [];

    foreach ($geo[1]['teks'] as $satu) {
        if (in_array($satu['atas'], $barisKop, true)) {
            continue;
        }

        $isi[] = $satu['atas'];
    }

    expect($isi)->not->toBeEmpty("$berkas: halaman 2 tidak punya baris isi di luar kop");

    // Lantai 10px, bukan 0. Yang dibandingkan adalah GARIS DASAR baris isi
    // terhadap tepi bawah kop, dan huruf berdiri DI ATAS garis dasarnya —
    // garis dasar 3px di bawah pita berarti seluruh hurufnya masih di balik
    // pita. Kesembilan lembar yang diukur punya jarak >= 17,8px, jadi 10px
    // menangkap kemunduran jauh sebelum ada yang tertimpa.
    $jarak = round(min($isi) - $kopTerbawah, 1);

    expect($jarak)->toBeGreaterThanOrEqual(10.0,
        "$berkas: baris isi halaman 2 terlalu dekat/di belakang kop "
        .'(garis dasar isi '.min($isi).'px, tepi bawah kop '.$kopTerbawah.'px, jarak '.$jarak.'px)');
}

test('lima lembar daftar berkop ungu mencetak kopnya di setiap halaman', function () {
    $lembar = [
        'exports/testimoni-pdf.blade.php' => ['judulLembar' => 'Daftar Testimoni'],
        'exports/ulasan-produk-pdf.blade.php' => ['judulLembar' => 'Moderasi Ulasan Produk'],
        'exports/pesan-pelanggan-pdf.blade.php' => ['judulLembar' => 'Pesan Pelanggan (Helpdesk)'],
        'exports/pesan-pelanggan-tiket-pdf.blade.php' => ['judulLembar' => 'Tiket HD-001'],
        'exports/artikel-pdf.blade.php' => ['judulLembar' => 'Daftar Artikel Blog'],
    ];

    foreach ($lembar as $berkas => $data) {
        periksaKop($berkas, 'Phoenix Digital', $data);
    }
})->group('kop-pdf');

test('enam lembar berkop PT Asthana mencetak kopnya di setiap halaman', function () {
    // $accent dipakai di dalam <style>-nya, jadi harus ikut disuplai —
    // tanpa itu Blade melempar dan lembar ujinya tidak pernah tercetak.
    $data = [
        'accent' => '#4f46e5', 'accentSoft' => '#eef2ff',
        'periode' => 'Nov 2026', 'konteks' => 'Semua karyawan', 'isIncome' => true,
        'judul' => 'Laporan Uji', 'subjudul' => 'Periode uji',
    ];

    $tegak = [
        'livewire/pages/admin/cash-flow/report-pdf.blade.php',
        'livewire/pages/admin/cash-flow/invoice-pdf.blade.php',
        'livewire/pages/admin/gaji-karyawans/slip-gaji-pdf.blade.php',
    ];

    foreach ($tegak as $berkas) {
        periksaKop($berkas, 'PT. Asthana Cipta Mandiri', $data);
    }

    $mendatar = [
        'livewire/pages/admin/gaji-karyawans/gaji-report-pdf.blade.php',
        'livewire/pages/admin/spending/spending-report-pdf.blade.php',
        'livewire/pages/admin/_shared/pinjaman-report-pdf.blade.php',
    ];

    foreach ($mendatar as $berkas) {
        periksaKop($berkas, 'PT. Asthana Cipta Mandiri', $data, 'a4', 'landscape');
    }
})->group('kop-pdf');

test('lima lembar cetak Orcha mencetak pita kepalanya di setiap halaman', function () {
    // Palet disuplai sebagai data, BUKAN dengan ikut menjalankan blok @php
    // berkasnya: blok itu juga menyentuh $peserta dan data manifes lain yang
    // memang sengaja tidak dipalsukan di sini. Dua lembar manifes memakai
    // {{ $navy }} di dalam <style>-nya; tiga lembar cetak rombongan punya
    // paletnya sendiri di partial gaya dan mengabaikan nilai ini.
    $data = [
        'judulLembar' => 'Denah Kursi', 'logo' => null,
        'ketKaki' => 'Keterangan kaki', 'rombongan' => 'Open Trip Bromo',
        'navy' => '#0f2d4a', 'ocean' => '#1d6fa5', 'emas' => '#ffc74e',
    ];

    $lembar = [
        'exports/orcha-denah-kursi-pdf.blade.php',
        'exports/orcha-daftar-kamar-pdf.blade.php',
        'exports/orcha-rombongan-pdf.blade.php',
        'exports/orcha-manifest-pdf.blade.php',
        'exports/orcha-manifest-daftar-pdf.blade.php',
    ];

    foreach ($lembar as $berkas) {
        periksaKop($berkas, 'ORCHA', $data);
    }

    // Sekali lagi DENGAN lambang. Keping lambangnya 38px, lebih tinggi
    // daripada dua baris teks di sebelahnya (28px), jadi lambanglah yang
    // menentukan tinggi pita: 62px tanpa lambang, 71px dengan. Menguji yang
    // tanpa lambang saja akan meluluskan margin atas yang kurang 9px —
    // dan di produksi lambangnya SELALU ada.
    $berlambang = array_merge($data, ['logo' => public_path('orcha-logo.png')]);

    foreach ($lembar as $berkas) {
        periksaKop($berkas, 'ORCHA', $berlambang);
    }
})->group('kop-pdf');

test('tiga lembar cetak surat mencetak judulnya di setiap halaman', function () {
    periksaKop('livewire/pages/admin/surat/cetak/buku-agenda-pdf.blade.php',
        'BUKU AGENDA SURAT', ['ringkasan' => 'Semua surat 2026', 'surat' => collect()]);

    periksaKop('livewire/pages/admin/surat/cetak/lembar-disposisi-pdf.blade.php',
        'LEMBAR DISPOSISI', []);

    periksaKop('livewire/pages/admin/surat/cetak/berita-acara-pdf.blade.php',
        'BERITA ACARA PEMUSNAHAN ARSIP',
        ['ba' => (object) ['nomor' => 'BA/001/XII/2026']]);
})->group('kop-pdf');

test('bukti pemesanan dan invoice mencetak pita bermereknya di setiap halaman', function () {
    periksaKop('exports/order-receipt-pdf.blade.php', 'PHOENIX DIGITAL WAREHOUSE',
        ['order' => (object) [
            'order_number' => 'INV-2026-0001',
            'created_at' => now(),
        ]]);

    // Lembar ini SUDAH berkop tetap sejak sebelumnya — satu-satunya dari 21
    // yang sudah benar. Diikutkan supaya tidak diam-diam mundur, dan karena
    // uji yang hanya menjaga yang baru diperbaiki membiarkan yang lama jatuh.
    periksaKop('exports/invoice-pdf.blade.php', 'INVOICE', ['logo' => null]);
})->group('kop-pdf');

test('SETIAP view yang dicetak jadi PDF punya kop tetap, tidak ada yang terlewat', function () {
    /*
     | Pemindai, bukan daftar yang ditulis tangan.
     |
     | Uji di atas menyebut 21 berkas satu per satu. Ekspor PDF ke-22 yang
     | ditambahkan bulan depan tidak akan disebut siapa pun, dan cacat yang
     | baru saja diperbaiki kembali lagi di satu layar — tanpa satu pun uji
     | memerah. Jadi daftarnya diturunkan dari KODE: setiap Pdf::loadView()
     | di app/ dicari, dan view yang ditunjuknya wajib berpenanda kop.
     |
     | Pemindai WAJIB menegaskan ia menemukan sesuatu. Pemindai yang polanya
     | tidak cocok lagi (mis. seseorang memakai Pdf::loadHTML) akan menemukan
     | nol berkas dan LULUS HAMPA — hijau sambil tidak memeriksa apa pun.
     | Karena itu ada lantai jumlahnya.
     */
    $berkas = [];

    foreach (['app', 'routes'] as $folder) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(base_path($folder))
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            if (preg_match_all("/Pdf::loadView\(\s*'([^']+)'/", file_get_contents($file->getPathname()), $c)) {
                foreach ($c[1] as $view) {
                    $berkas[$view] = true;
                }
            }
        }
    }

    $view = array_keys($berkas);
    sort($view);

    expect(count($view))->toBeGreaterThanOrEqual(21,
        'pemindai cuma menemukan '.count($view).' view PDF — polanya tidak cocok lagi, '
        .'bukan berarti ekspornya berkurang');

    $tanpaKop = [];

    foreach ($view as $satu) {
        $jalur = resource_path('views/'.str_replace('.', '/', $satu).'.blade.php');

        if (! file_exists($jalur)) {
            $tanpaKop[] = $satu.' (berkasnya tidak ada)';

            continue;
        }

        $sumber = file_get_contents($jalur);

        if (str_contains($sumber, 'KOP:MULAI')) {
            continue;
        }

        // Kopnya boleh datang dari partial yang di-include.
        $lewatPartial = false;

        if (preg_match_all("/@include\('(exports\.partials\.[a-z-]+)'/", $sumber, $inc)) {
            foreach ($inc[1] as $partial) {
                $isi = resource_path('views/'.str_replace('.', '/', $partial).'.blade.php');

                if (file_exists($isi) && str_contains(file_get_contents($isi), 'KOP:MULAI')) {
                    $lewatPartial = true;
                    break;
                }
            }
        }

        if (! $lewatPartial) {
            $tanpaKop[] = $satu;
        }
    }

    expect($tanpaKop)->toBe([],
        'view PDF tanpa kop tetap: '.implode(', ', $tanpaKop));
})->group('kop-pdf');
