<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Menu Orcha di bilah samping, setelah dikelompokkan.
 *
 * Mengelompokkan daftar berarti memindahkan lima belas baris ke dalam empat
 * larik bersarang — suntingan yang paling gampang menelan satu baris tanpa
 * jejak. Halamannya tetap terbuka, rutenya tetap hidup, hanya pintunya yang
 * hilang dari bilah; tidak ada galat apa pun yang menandainya, dan yang
 * menyadarinya adalah admin yang mencari menunya dan tidak menemukannya.
 */
class OrchaMenuKelompokTest extends TestCase
{
    private function sumber(): string
    {
        return file_get_contents(resource_path('views/livewire/layout/sidebar.blade.php'));
    }

    /** @return array<int, string> */
    private function ruteMenu(): array
    {
        $isi = $this->sumber();

        $awal = strpos($isi, '$menuOrcha = [');
        $akhir = strpos($isi, '@endphp', $awal);
        $blok = substr($isi, $awal, $akhir - $awal);

        preg_match_all("/'(admin\.orcha\.[a-z0-9_.-]+)'/", $blok, $cocok);

        return $cocok[1];
    }

    public function test_semua_menu_orcha_masih_ada_dan_tidak_terduplikasi(): void
    {
        $rute = $this->ruteMenu();

        // Angkanya ditulis apa adanya: kalau sebuah menu memang sengaja
        // ditambah atau dibuang, angkanya ikut disunting — dan suntingan itu
        // yang membuat perubahannya terlihat di ulasan, bukan lewat begitu saja.
        // 24 sejak Hari Libur ditambahkan (1 Nov 2026).
        // 25 sejak Musim Harga ditambahkan (7 Nov 2026).
        // 26 sejak Keuntungan Sewa ditambahkan (18 Nov 2026).
        // 27 sejak Find Your Journey ditambahkan (2 Des 2026).
        // 28 sejak Tunggakan Rekap ditambahkan (6 Des 2026).
        // 29 sejak Keuangan Trip ditambahkan (7 Des 2026) — menu itu
        // disisipkan hanya untuk pemegang izin, tetapi barisnya tetap
        // tertulis di blok ini, jadi ikut terhitung di sini.
        //
        // Tetap 29 sesudah Pendaftaran Trip, Sewa Kendaraan, dan Bukti
        // Pembayaran dilebur jadi satu menu bertab 'Pemesanan' (7 Des 2026):
        // yang dihitung di sini TUJUAN, bukan baris menu. Ketiganya masih
        // bisa dicapai — dua di antaranya lewat unsur keempat butir itu —
        // dan itulah yang harus dijaga jangan sampai hilang diam-diam.
        //
        // 30 sejak Titipan Saldo ditambahkan (12 Des 2026): uang pelanggan yang
        // sudah di kas kami tetapi belum terpakai. Tabelnya sudah ada di Orcha
        // sejak November dan selama ini tidak punya satu pun layar yang
        // membacanya.
        // 31 sejak Vendor Sewa ditambahkan (22 Des 2026): daftar pemilik armada
        // beserta harga per unitnya — terpisah dari Vendor, yang memasok
        // katering, tiket, dan asuransi untuk paket wisata.
        //
        // Tetap 31 sesudah kelompok Pemesanan menyusut dari enam baris jadi
        // tiga (27 Des 2026): Pembatalan + Titipan Saldo dilebur jadi
        // "Pembatalan & Titipan", dan Pesan Kontak + Daftar Tunggu + Find
        // Your Journey jadi "Calon Pelanggan". Yang dihitung di sini TUJUAN,
        // bukan baris menu — kelima halaman itu masih bisa dicapai, empat di
        // antaranya lewat unsur keempat butirnya, dan itulah yang harus
        // dijaga jangan sampai hilang diam-diam.
        //
        // Tetap 31 sesudah kelompok Layanan & Armada menyusut dari enam belas
        // baris jadi delapan (2 Jan 2027): RAB + Tunggakan Rekap jadi "RAB &
        // Itinerary"; Keuntungan Paket + Keuntungan Sewa + Keuangan Trip jadi
        // "Laporan Untung"; Master Harga + Hari Libur + Musim Harga jadi
        // "Harga & Kalender"; Promo + Rujukan jadi "Potongan Harga"; Armada +
        // Vendor Sewa + Bagian Pemeriksaan jadi "Armada". Keenam belas
        // halamannya masih bisa dicapai, delapan di antaranya lewat unsur
        // keempat butirnya.
        //
        // Yang berubah bentuknya di sini, bukan jumlahnya: Keuangan Trip dulu
        // DISISIPKAN sebagai butir tersendiri di bawah Tunggakan Rekap, dan
        // sekarang ditambahkan ke unsur keempat Laporan Untung. Nama rutenya
        // tetap tertulis sekali di blok ini, jadi angka ini tidak bergeser —
        // kalau suatu saat ia bergeser, itu tandanya penyisipannya ikut
        // menyebut nama rute yang sudah ada di atas.
        $this->assertCount(31, $rute, 'Jumlah menu Orcha berubah: '.implode(', ', $rute));
        $this->assertSame(array_unique($rute), $rute, 'Ada menu Orcha yang tercantum dua kali.');
    }

    /** Menu yang menunjuk rute tak dikenal akan meledak saat bilahnya digambar. */
    public function test_setiap_menu_menunjuk_rute_yang_benar_benar_ada(): void
    {
        foreach ($this->ruteMenu() as $satu) {
            $this->assertTrue(Route::has($satu), "Menu bilah samping menunjuk rute '$satu' yang tidak ada.");
        }
    }

    /**
     * Judul kelompoknya harus benar-benar tergambar.
     *
     * Tanpa ini larik boleh saja berkunci 'Pemesanan' sementara perulangannya
     * lupa mencetak kuncinya — dan hasilnya kembali jadi lima belas baris rata
     * seperti sebelum dikelompokkan.
     */
    public function test_judul_kelompok_ikut_tergambar(): void
    {
        $isi = $this->sumber();

        $this->assertStringContainsString(
            'sidebar-title">{{ $judulGrup }}',
            $isi,
            'Judul kelompok tidak pernah dicetak, jadi menunya tetap terlihat rata.'
        );

        foreach (['Menu', 'Pemesanan', 'Layanan & Armada', 'Isi Situs'] as $judul) {
            $this->assertStringContainsString("'$judul' => [", $isi, "Kelompok '$judul' hilang.");
        }
    }
}
