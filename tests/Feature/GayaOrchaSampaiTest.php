<?php

use Illuminate\Support\Facades\File;

/**
 * Dua cara gaya halaman Orcha hilang TANPA satu pun galat.
 *
 * Keduanya sudah pernah terjadi, dan keduanya meninggalkan halaman yang
 * tetap 200: yang rusak cuma rupanya, dan kerusakannya tidak menyebut
 * sebabnya sendiri.
 */
function berkasOrchaBergaya(): array
{
    return collect(File::allFiles(resource_path('views/livewire/pages/admin/orcha')))
        // Salinan kembar buatan OneDrive ("form.blade 2.php") tidak pernah
        // dirender Blade — melaporkannya hanya kebisingan.
        ->reject(fn ($f) => preg_match('/ \d+\.php$/', $f->getFilename()))
        ->values()->all();
}

test('gaya halaman Orcha tidak didorong ke stack yang tidak ada', function () {
    /*
     | templateindex tidak punya satu pun @stack. Gaya yang di-push ke sana
     | hilang tanpa jejak — halamannya tetap 200, cuma tampil polos. Pernah
     | terjadi di layar Hari Libur, terbawa dari konvensi proyek sebelah.
     */
    expect(file_get_contents(resource_path('views/livewire/layout/templateindex.blade.php')))
        ->not->toContain('@stack(');

    /*
     | Cacat LAMA yang sudah ada sebelum penjaga ini, dan sengaja belum
     | dibetulkan di sini: orcha-blog-form mendorong scripts-head, scripts,
     | dan styles ke stack yang tidak ada, jadi ketiganya tidak pernah
     | tergambar. Memindahkannya ke dalam badan komponen bukan sekadar
     | memindah teks — skrip sebaris di dalam akar komponen Livewire ikut
     | jalan lagi tiap kali DOM-nya di-morph, jadi perbaikannya butuh
     | pemeriksaan tersendiri. Disebut namanya di sini supaya tidak hilang
     | dari ingatan, bukan supaya dimaafkan.
     */
    $lamaBelumDibetulkan = ['orcha-blog-form.blade.php'];

    $nakal = [];

    foreach (berkasOrchaBergaya() as $berkas) {
        // Komentar Blade dibuang lebih dulu: beberapa berkas MENYEBUT
        // direktif ini justru untuk menjelaskan kenapa tidak memakainya,
        // dan penjaga yang menuduh komentar akan dimatikan orang.
        $isi = preg_replace('/\{\{--.*?--\}\}/s', '', (string) file_get_contents($berkas->getPathname()));

        if (str_contains($isi, '@push(') && ! in_array($berkas->getFilename(), $lamaBelumDibetulkan, true)) {
            $nakal[] = $berkas->getFilename();
        }
    }

    expect($nakal)->toBe([]);
});

test('satu nama kelas tidak dipakai untuk dua hal yang display-nya bentrok', function () {
    /*
     | ".mh-muat" sempat berarti DUA hal di berkas yang sama: "muat"
     | (kapasitas satu kendaraan, display:flex) dan "memuat" (pita sedang
     | mengambil data, display:none). Aturan yang ditulis belakangan menang,
     | jadi kotak kapasitas ikut tersembunyi — ada di DOM, tidak terlihat,
     | dan validasinya tetap menuntut diisi. Harga bersatuan per unit tidak
     | bisa disimpan sama sekali.
     |
     | Yang dijaga hanya BENTROK display: kelas yang ditulis dua kali untuk
     | menambah properti lain (atau di dalam @media/@container) memang wajar.
     */
    $nakal = [];

    foreach (berkasOrchaBergaya() as $berkas) {
        $isi = (string) file_get_contents($berkas->getPathname());

        // Hanya blok <style> di luar @media DAN @container: aturan di dalam
        // keduanya memang menimpa dengan sengaja.
        //
        // @container menyusul belakangan, dan ketinggalannya bukan hal
        // sepele: kartu yang bentuknya berubah menurut lebar KARTU — bukan
        // lebar layar — adalah pola yang dipakai makin banyak layar Orcha
        // sejak sidebar 300px membuat @media salah patokan. Tanpa ini,
        // penjaga ini menuduh setiap layar seperti itu.
        if (! preg_match_all('/<style>(.*?)<\/style>/s', $isi, $blok)) {
            continue;
        }

        $gaya = preg_replace('/@(?:media|container)[^{]*\{(?:[^{}]|\{[^{}]*\})*\}/s', '', implode("\n", $blok[1]));

        preg_match_all('/(^|\})\s*(\.[\w-]+)\s*\{([^{}]*)\}/m', $gaya, $m, PREG_SET_ORDER);

        $display = [];

        foreach ($m as $aturan) {
            if (preg_match('/(?:^|;)\s*display\s*:\s*([\w-]+)/', $aturan[3], $d)) {
                $display[$aturan[2]][] = $d[1];
            }
        }

        foreach ($display as $kelas => $nilai) {
            if (count(array_unique($nilai)) > 1) {
                $nakal[] = $berkas->getFilename().': '.$kelas.' → '.implode(' vs ', array_unique($nilai));
            }
        }
    }

    expect($nakal)->toBe([]);
});

test('kartu status Master Harga dan Pesanan Toko memakai satu definisi', function () {
    /*
     | Master Harga dibuat berupa SAMA PERSIS dengan Pesanan Toko. Disalin
     | ke dua berkas, yang satu pasti tertinggal begitu yang lain disentuh,
     | dan dua layar yang seharusnya kembar mulai berbeda tanpa ada yang
     | memutuskannya — perbedaan yang tidak pernah terbaca sebagai bug,
     | cuma sebagai "yang sana memang begitu".
     */
    $bersama = resource_path('views/livewire/pages/admin/partials/kartu-tab-gaya.blade.php');

    expect(file_exists($bersama))->toBeTrue()
        ->and(file_get_contents($bersama))->toContain('.pt-kartu-tab');

    // Tidak ada berkas LAIN yang mendefinisikan ulang rupanya.
    $pendefinisi = [];

    foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views')) as $berkas) {
        if ($berkas->getPathname() === $bersama || preg_match('/ \d+\.php$/', $berkas->getFilename())) {
            continue;
        }

        /*
         | Yang dicari DEFINISI tandingannya, bukan dua hal lain yang sah:
         |
         | - pemakaian kelasnya di markup — markup memang harus menyebutnya;
         | - penyesuaian ber-scope (".mh-kartu-status .pt-kartu-label") —
         |   itu menimpa satu hal di satu layar, bukan menulis ulang rupanya.
         |
         | Jadi yang ditangkap hanya aturan yang BERDIRI SENDIRI di awal
         | barisnya.
         */
        if (preg_match('/(^|\n)\s*\.pt-kartu-(tab|ikon|angka|label)\s*[,{]/', (string) file_get_contents($berkas->getPathname()))) {
            $pendefinisi[] = $berkas->getFilename();
        }
    }

    expect($pendefinisi)->toBe([]);

    // Dan keduanya memang memakainya.
    foreach ([
        'livewire/pages/admin/orcha/rab/master-harga.blade.php',
        'livewire/pages/admin/order/partials/toko-gaya.blade.php',
    ] as $pemakai) {
        expect(file_get_contents(resource_path('views/'.$pemakai)))
            ->toContain('partials.kartu-tab-gaya');
    }
});

test('label pil berangka boleh melipat, tidak boleh menimpa tetangganya', function () {
    /*
     | white-space: nowrap pada petak grid minmax(0, 1fr) tidak membuat
     | petaknya melebar — ia membuat tulisannya KELUAR dari kartunya dan
     | menimpa label di sebelahnya.
     |
     | Terukur di layar Sewa Kendaraan, tujuh pil dalam kartu selebar ~660px:
     |
     |     layar 1200px → 6 label meluber, 4 pasang bertindihan
     |     layar 1280px → 4 label meluber, 3 pasang bertindihan
     |     layar 1366px → 2 label meluber
     |
     | Yang terbaca di 1200px: "Baru masukSudah dijawabaru bayar DPedang
     | dipakai". Label itu satu-satunya yang menyebut angka di atasnya
     | menghitung apa, jadi yang hilang bukan kerapiannya.
     |
     | Dijaga di sistem desainnya, bukan di satu layar: tiap layar yang
     | memakai deret ini punya cacat yang sama, dan Pesanan Toko, Master
     | Harga, Pembayaran serta Pendaftaran Trip semuanya memakainya.
     */
    $gaya = file_get_contents(
        resource_path('views/livewire/pages/admin/partials/kartu-tab-gaya.blade.php')
    );

    preg_match('/\.pt-kartu-label\s*\{(.*?)\}/s', $gaya, $m);

    expect($m)->not->toBeEmpty()
        ->and($m[1])->not->toContain('nowrap')
        // Satu kata yang memang lebih lebar daripada kartunya tetap harus
        // menyerah, kalau tidak nowrap cuma berpindah nama.
        ->and($m[1])->toContain('overflow-wrap');
});

test('deret pil di ponsel membungkus, tidak digulir mendatar', function () {
    /*
     | Terukur pada daftar Sewa Kendaraan di 390px, sebelum diperbaiki: dari
     | tujuh pil yang terlihat cuma "Semua", "Baru masuk", dan separuh
     | "Sudah dijawab". Empat sisanya — termasuk "Belum ada vendor" dan
     | "Belum kembali", dua yang paling sering dituju — baru ada kalau ada
     | yang menggesernya.
     |
     | Alat ukur TIDAK menangkapnya: gulirnya di dalam kartu, jadi
     | `gulirMendatar` halaman tetap 0 dan layarnya lolos sebagai bersih.
     | Itu sebabnya penjaganya di sini, membaca aturannya langsung.
     |
     | Sesudah diperbaiki, terukur di 360/390/480/640/767px: tujuh pil
     | terlihat tujuh, geser 0 di ketiga deret.
     */
    $gaya = file_get_contents(
        resource_path('views/livewire/pages/admin/partials/kartu-tab-gaya.blade.php')
    );

    preg_match('/@media \(max-width: 767\.98px\)\s*\{(.*?)\n    \}/s', $gaya, $m);
    expect($m)->not->toBeEmpty('Aturan ponsel untuk deret pil tidak ada.');

    /*
     | Komentarnya dibuang lebih dulu, dan itu bukan kerapian.
     |
     | Versi pertama penjaga ini memeriksa 'auto-fill' pada SELURUH isi
     | blok, dan uji mutasi membuktikan ia tidak menggigit: aturannya
     | dikembalikan ke repeat(var(--n), …) dan ujinya tetap hijau, karena
     | kata "auto-fill" masih tertulis di komentar yang menjelaskan aturan
     | itu. Penjaga yang mencocok prosanya sendiri selalu lulus.
     */
    $aturan = preg_replace('#/\*.*?\*/#s', '', $m[1]);

    expect($aturan)->not->toContain('overflow-x')
        ->and($aturan)->not->toContain('scroll-snap')
        // Kolomnya dihitung sendiri; --n (tujuh) tidak muat di ponsel mana pun.
        ->and($aturan)->toMatch('/\.pt-kartu-deret \{[^}]*grid-template-columns:\s*repeat\(auto-fill/');

    // Kabut penanda "masih ada lagi ke kanan" ikut pergi: ia mengakui
    // masalahnya tanpa menyelesaikannya, dan kini tidak ada yang tersembunyi.
    expect($gaya)->not->toContain('.pt-grup::after');
});

test('kolom tabel tidak disembunyikan lewat nomor urutnya', function () {
    /*
     | Nomor kolom adalah patokan yang diam-diam berubah arti.
     |
     | Master Harga sempat menyembunyikan kolom ke-4 dan ke-7 lewat
     | :nth-child. Begitu kolom Kategori dilebur ke sel nama, nomornya
     | bergeser satu — ke-7 jadi kolom AKSI, justru yang aturan itu dibuat
     | untuk melindungi dari terpotong tepi layar. Tidak ada galat, tidak ada
     | uji yang merah: tombol ubah & hapus sekadar lenyap di laptop kecil.
     |
     | Mengatur LEBAR lewat :nth-child tetap boleh — salah lebar terlihat
     | seketika, sementara kolom yang hilang tidak terlihat sama sekali.
     */
    $nakal = [];

    foreach (berkasOrchaBergaya() as $berkas) {
        $isi = (string) file_get_contents($berkas->getPathname());

        if (! preg_match_all('/<style>(.*?)<\/style>/s', $isi, $blok)) {
            continue;
        }

        // Aturan yang pemilihnya memuat :nth-child DAN badannya display:none.
        preg_match_all('/([^{}]*:nth-child[^{}]*)\{([^{}]*)\}/s', implode("\n", $blok[1]), $m, PREG_SET_ORDER);

        foreach ($m as $aturan) {
            if (preg_match('/(?:^|;)\s*display\s*:\s*none/', $aturan[2])) {
                $nakal[] = $berkas->getFilename().': '.trim(preg_replace('/\s+/', ' ', $aturan[1]));
            }
        }
    }

    expect($nakal)->toBe([]);
});

test('kurawal CSS tiap layar Orcha berpasangan, dan tidak ada tutup yatim', function () {
    /*
     | Cacat nyata, 24 Des 2026 di daftarkan.blade.php: blok @media untuk
     | kepala seksi DIPINDAH ke tempat lain, isinya ikut tapi "}" penutupnya
     | TERTINGGAL — jadi ada satu "}" yatim di tengah berkas, dan di tempat
     | barunya @media-nya tidak pernah ditutup. Akibatnya .dk-tuntas-kaki,
     | satu-satunya aturan sesudahnya, ikut terkurung di dalam @media dan
     | HILANG di atas 576px: tiga tombol terakhir kartu hasil kehilangan
     | garis pemisah, jarak, dan rata tengahnya.
     |
     | Kenapa penjaga ini perlu padahal sudah ada tujuh angka dan mata:
     | peramban MEMAAFKAN keduanya. "}" yatim di tingkat atas dibuang diam-
     | diam, dan @media yang tidak ditutup dianggap tertutup di akhir
     | stylesheet. Tidak ada galat, tidak ada yang 404, halamannya tetap 200.
     | Yang hilang cuma beberapa aturan, dan hilangnya tidak menyebut
     | sebabnya.
     |
     | Dan kenapa MENGHITUNG tidak cukup: saat cacat ini hidup, berkasnya
     | punya 182 "{" dan 182 "}" — SEIMBANG. Dua cacat itu saling menutupi.
     | Yang menangkapnya hanya melacak kedalaman: sebuah "}" yang datang saat
     | kedalaman sudah 0 adalah yatim, apa pun jumlah totalnya.
     */
    $nakal = [];

    // Mengosongkan komentar TANPA menggeser nomor baris: tiap huruf jadi
    // spasi, baris barunya tetap.
    $kosongkan = fn (string $teks, string $pola) => preg_replace_callback(
        $pola,
        fn ($m) => preg_replace('/[^\n]/', ' ', $m[0]),
        $teks,
    );

    foreach (berkasOrchaBergaya() as $berkas) {
        $jalur = str_replace(resource_path('views/'), '', $berkas->getPathname());

        // Komentar BLADE dibuang sebelum <style> dicari, bukan sesudah.
        // Penjaga ini sendiri yang mengajarkannya: enam layar Orcha punya
        // komentar yang MENYEBUT "<style>" justru untuk menjelaskan kenapa
        // gayanya ditulis telanjang, jadi pencocokan non-serakah mulai dari
        // komentar itu dan "--}}" di ujungnya terbaca sebagai dua tutup
        // yatim. Enam tuduhan palsu di putaran pertama.
        $isi = $kosongkan((string) file_get_contents($berkas->getPathname()), '/\{\{--.*?--\}\}/s');

        if (! preg_match_all('/<style>(.*?)<\/style>/s', $isi, $blok, PREG_OFFSET_CAPTURE)) {
            continue;
        }

        foreach ($blok[1] as $n => $tangkap) {
            [$gaya, $mulai] = $tangkap;

            // Komentar CSS juga: beberapa komentar di layar ini mengutip
            // potongan CSS lengkap berikut kurawalnya, dan penjaga yang
            // menuduh komentar akan dimatikan orang.
            $bersih = $kosongkan($gaya, '#/\*.*?\*/#s');

            $dalam = 0;
            // Nomor baris dihitung dari AWAL BERKAS, bukan dari awal blok:
            // yang dilaporkan harus bisa langsung dibuka di editor.
            $baris = substr_count(substr($isi, 0, $mulai), "\n") + 1;

            foreach (str_split($bersih) as $c) {
                if ($c === "\n") {
                    $baris++;
                } elseif ($c === '{') {
                    $dalam++;
                } elseif ($c === '}') {
                    if ($dalam === 0) {
                        $nakal[] = $jalur.':'.$baris.' — tutup yatim';
                    } else {
                        $dalam--;
                    }
                }
            }

            if ($dalam !== 0) {
                $nakal[] = $jalur.' — '.$dalam.' blok belum ditutup di akhir <style> ke-'.($n + 1);
            }
        }
    }

    expect($nakal)->toBe([]);
});
