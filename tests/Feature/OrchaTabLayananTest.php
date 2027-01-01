<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Lima bilah tab baru di kelompok Layanan & Armada.
 *
 * Kelompok itu menyusut dari enam belas pintu jadi delapan (2 Jan 2027), dan
 * delapan halaman yang tadinya punya menunya sendiri sekarang HANYA bisa
 * dicapai lewat bilah tab di kepala layar saudaranya. Itu menjadikan bilah tab
 * satu-satunya jalan ke sana — dan kalau satu @include terlewat pada satu
 * layar, halamannya tetap hidup, rutenya tetap ada, tidak ada galat apa pun,
 * tetapi tidak ada lagi tombol yang menuju ke sana dari mana pun.
 *
 * Yang dijaga di sini tiga hal, semuanya sudah pernah menggigit:
 *
 *  1. Tiap layar memang MEMANGGIL bilah tabnya.
 *  2. Rute di bilah tab SAMA PERSIS dengan rute di butir bilah sampingnya
 *     (rute utama + unsur keempat). Kalau berbeda, menunya padam begitu tab
 *     kedua dibuka: bilah samping menyala dari daftar rutenya sendiri, bukan
 *     dari isi bilah tab.
 *  3. Keuangan Trip disaring dengan izin yang SAMA di kedua tempat.
 */
class OrchaTabLayananTest extends TestCase
{
    /** Layar => berkas bilah tab yang wajib dipanggilnya. */
    private const LAYAR = [
        'rab/master-harga' => 'tab-harga',
        'rab/hari-libur' => 'tab-harga',
        'rab/musim-harga' => 'tab-harga',
        'rab/daftar' => 'tab-rab',
        'rab/tunggakan' => 'tab-rab',
        'keuntungan/index' => 'tab-untung',
        'keuntungan-sewa/index' => 'tab-untung',
        'keuangan/trip-daftar' => 'tab-untung',
        'promo/index' => 'tab-potongan',
        'rujukan/index' => 'tab-potongan',
        'armada/index' => 'tab-armada',
        'vendor-sewa/index' => 'tab-armada',
        'bagian-pemeriksaan/index' => 'tab-armada',
    ];

    /**
     * Judul butir di bilah samping => berkas bilah tabnya.
     *
     * Dicocokkan lewat JUDUL karena itu yang dibaca orang di bilah samping;
     * nama rutenya yang dibandingkan di bawah.
     */
    private const KELOMPOK = [
        'Harga & Kalender' => 'tab-harga',
        'RAB & Itinerary' => 'tab-rab',
        'Laporan Untung' => 'tab-untung',
        'Potongan Harga' => 'tab-potongan',
        'Armada' => 'tab-armada',
    ];

    private function isiLayar(string $jalur): string
    {
        $p = resource_path('views/livewire/pages/admin/orcha/'.$jalur.'.blade.php');
        $this->assertFileExists($p, "Layar $jalur tidak ada lagi di tempatnya.");

        return file_get_contents($p);
    }

    private function isiTab(string $nama): string
    {
        $p = resource_path('views/livewire/pages/admin/orcha/partials/'.$nama.'.blade.php');
        $this->assertFileExists($p, "Bilah tab $nama tidak ada.");

        return file_get_contents($p);
    }

    /** @return array<int, string> */
    private function ruteTab(string $nama): array
    {
        $isi = $this->isiTab($nama);

        // Hanya baris butirnya: baris yang menyebut rute DAN ikonnya, supaya
        // penyebutan rute di dalam komentar penjelas tidak ikut terhitung.
        preg_match_all("/'(admin\.orcha\.[a-z0-9_.-]+)',\s*'bi-/", $isi, $cocok);

        $rute = $cocok[1];
        $this->assertNotEmpty($rute, "Bilah tab $nama tidak menyebut satu rute pun — polanya berubah?");

        return $rute;
    }

    /** @return array<string, array<int, string>> judul => [rute utama, ...saudara] */
    private function butirBilahSamping(): array
    {
        $isi = file_get_contents(resource_path('views/livewire/layout/sidebar.blade.php'));

        $awal = strpos($isi, "'Layanan & Armada' => [");
        $this->assertNotFalse($awal, 'Kelompok Layanan & Armada tidak ditemukan di bilah samping.');

        $akhir = strpos($isi, '@endphp', $awal);
        $blok = substr($isi, $awal, $akhir - $awal);

        // Tiap butir: 'rute', 'bi-ikon', 'Judul' [, [saudara…]]
        preg_match_all(
            "/'(admin\.orcha\.[a-z0-9_.-]+)',\s*'(bi-[a-z0-9-]+)',\s*'([^']+)'(\s*,\s*\[(?<saudara>[^\]]*)\])?/",
            $blok,
            $cocok,
            PREG_SET_ORDER
        );

        $hasil = [];

        foreach ($cocok as $satu) {
            $rute = [$satu[1]];

            if (($satu['saudara'] ?? '') !== '') {
                preg_match_all("/'(admin\.orcha\.[a-z0-9_.-]+)'/", $satu['saudara'], $s);
                $rute = [...$rute, ...$s[1]];
            }

            $hasil[$satu[3]] = $rute;
        }

        $this->assertNotEmpty($hasil, 'Pola butir bilah samping berubah — tidak satu pun terbaca.');

        return $hasil;
    }

    public function test_tiap_layar_memanggil_bilah_tabnya(): void
    {
        foreach (self::LAYAR as $jalur => $tab) {
            $this->assertStringContainsString(
                "livewire.pages.admin.orcha.partials.$tab",
                $this->isiLayar($jalur),
                "Layar $jalur tidak lagi memanggil bilah tab $tab — halamannya hidup tetapi tak ada pintu ke sana."
            );
        }

        $this->assertCount(13, self::LAYAR);
    }

    public function test_rute_di_bilah_tab_sama_dengan_rute_di_bilah_samping(): void
    {
        $butir = $this->butirBilahSamping();

        foreach (self::KELOMPOK as $judul => $tab) {
            $this->assertArrayHasKey($judul, $butir, "Butir '$judul' hilang dari bilah samping.");

            $dariSamping = $butir[$judul];
            $dariTab = $this->ruteTab($tab);

            // Keuangan Trip disaring izin di KEDUA tempat, jadi tidak ikut
            // dibandingkan sebagai rute biasa — diperiksa tersendiri di bawah.
            $buang = fn (array $r) => array_values(array_diff($r, ['admin.orcha.keuangan-trip']));

            sort($dariSamping);
            sort($dariTab);

            $this->assertSame(
                $buang($dariSamping),
                $buang($dariTab),
                "Rute '$judul' di bilah samping dan di $tab tidak sama: menunya akan padam saat tab lain dibuka."
            );
        }
    }

    /** Menunjuk rute yang tidak ada = bilahnya meledak saat digambar. */
    public function test_setiap_rute_di_bilah_tab_benar_benar_ada(): void
    {
        $jumlah = 0;

        foreach (array_unique(array_values(self::KELOMPOK)) as $tab) {
            foreach ($this->ruteTab($tab) as $rute) {
                $this->assertNotNull(Route::getRoutes()->getByName($rute), "Rute $rute ($tab) tidak ada.");
                $jumlah++;
            }
        }

        $this->assertGreaterThanOrEqual(13, $jumlah, 'Pemindainya menemukan terlalu sedikit rute.');
    }

    /**
     * Izin Keuangan Trip disebut di dua tempat, dan keduanya harus sama.
     *
     * Kalau yang satu diubah dan yang lain tidak, gejalanya dua-duanya buruk:
     * tab terlihat lalu halamannya menolak, atau — kebalikannya — menunya
     * padam justru saat tabnya dibuka.
     */
    public function test_keuangan_trip_disaring_izin_yang_sama_di_kedua_tempat(): void
    {
        $izin = "hasPermission('view_orcha_keuangan_trip')";

        $this->assertStringContainsString($izin, $this->isiTab('tab-untung'));
        $this->assertStringContainsString(
            $izin,
            file_get_contents(resource_path('views/livewire/layout/sidebar.blade.php'))
        );
    }

    /**
     * Keuangan Trip ikut Laporan Untung, bukan butirnya sendiri.
     *
     * Dulu ia disisipkan tepat di bawah Tunggakan Rekap. Sesudah Tunggakan
     * bukan lagi menu puncak, patokan lama itu hilang — dan penyisipan yang
     * patokannya tidak ketemu diam-diam menaruh butirnya di UJUNG daftar,
     * berdiri sendiri, tanpa satu pun galat.
     */
    public function test_keuangan_trip_menumpang_pada_butir_laporan_untung(): void
    {
        $isi = file_get_contents(resource_path('views/livewire/layout/sidebar.blade.php'));

        $this->assertStringContainsString("array_search('Laporan Untung'", $isi);
        $this->assertStringContainsString("'admin.orcha.keuangan-trip',", $isi);

        // Dan tidak lagi sebagai butir utuh ['rute', 'bi-…', 'Judul'].
        $this->assertDoesNotMatchRegularExpression(
            "/'admin\.orcha\.keuangan-trip',\s*'bi-/",
            $isi
        );
    }

    /**
     * Keterangan bilah tab harus MUAT di lebar ponsel.
     *
     * `.pt-grup-ket` dipakai bersama sembilan belas layar dan aturannya
     * `white-space: nowrap; text-overflow: ellipsis` — jadi kalimat yang
     * kepanjangan tidak melipat, ia TERPOTONG. Dan yang hilang bagian
     * belakangnya: justru bagian yang membedakan kedua tab.
     *
     * Terukur di 390px (probe scrollWidth > clientWidth), sebelum diperbaiki:
     *
     *   tab-potongan  346px lawan 280px tersedia  — terpotong
     *   tab-armada    317px lawan 280px tersedia  — terpotong
     *   tab-rab       300px lawan 281px tersedia  — terpotong
     *   tab-harga     272px lawan 272px tersedia  — pas
     *   tab-untung    251px lawan 251px tersedia  — pas
     *
     * Ketiganya dipendekkan sampai scrollWidth == clientWidth. Yang terpanjang
     * dan masih muat 46 huruf, jadi 46 batasnya di sini — bukan selera,
     * melainkan angka yang keluar dari pengukuran itu. Mata melewatkan ini:
     * ketujuh angka periksa-rapi melaporkan BERSIH untuk ketiganya.
     */
    public function test_keterangan_bilah_tab_muat_di_lebar_ponsel(): void
    {
        $batas = 46;
        $jumlah = 0;

        foreach (array_unique(array_values(self::KELOMPOK)) as $tab) {
            preg_match("/'tfKet' => '([^']+)'/", $this->isiTab($tab), $cocok);

            $this->assertNotEmpty($cocok, "Bilah tab $tab tidak menyebut tfKet — polanya berubah?");

            $this->assertLessThanOrEqual(
                $batas,
                mb_strlen($cocok[1]),
                "Keterangan $tab kepanjangan dan akan terpotong di 390px: ".$cocok[1]
            );

            $jumlah++;
        }

        $this->assertSame(5, $jumlah);
    }
}
