<?php

/**
 * Tiga medan kontak yang TIDAK boleh saling mengisi.
 *
 * Dilaporkan pemilik proyek 23 Des 2026 di layar Daftarkan Rombongan:
 * "saat mengetik nama pemesan di nomor whatsapp juga ikut ke ketik, ketik di
 * email di nomor whatsapp juga ikut ke ketik, saat ketik nomor whatsapp nama
 * dan email juga ikut ke ketik".
 *
 * Komponennya BERSIH — dibuktikan uji "mengetik satu medan pemesan tidak
 * menyentuh dua medan lainnya" di OrchaDaftarkanRombonganTest, yang hijau
 * sejak pertama dijalankan. Yang menyalin peramban: tanpa name, id, maupun
 * autocomplete, Safari menebak ketiganya satu grup kartu kontak dan
 * mengisinya sekaligus dengan nilai yang sama. Tangkapan layar pelapor
 * memperlihatkan tandanya: daftar AutoFill terbuka di medan Email, dan
 * nilai di medan WhatsApp tersorot biru — penanda isian AutoFill, bukan
 * ketikan.
 *
 * Yang dijaga di sini MARKUPNYA, karena di situlah perbaikannya hidup dan
 * tidak ada satu pun uji PHP yang akan merah kalau atribut itu hilang lagi.
 * Tujuh angka pun tidak: medan yang terisi sendiri tetap medan yang berisi.
 */

use Illuminate\Support\Facades\Blade;

/**
 * @return list<array{0: string, 1: string}> pasangan [id, name]
 */
function medanKontakUji(): array
{
    return [
        // Daftarkan Rombongan — yang dilaporkan.
        ['livewire/pages/admin/orcha/pendaftaran/daftarkan.blade.php', 'dk-', 'pemesan_'],
        // Catat Sewa Kendaraan — bentuk markupnya sama persis.
        ['livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php', 'sw-', 'penyewa_'],
        // Rincian pendaftaran — di sini yang tertimpa data yang SUDAH tersimpan.
        ['livewire/pages/admin/orcha/pendaftaran/detail.blade.php', 'pd-ubah-', 'pemesan_ubah_'],
    ];
}

test('ketiga medan kontak punya id dan name sendiri, dan autocomplete dimatikan', function () {
    foreach (medanKontakUji() as [$berkas, $awalanId, $awalanName]) {
        $isi = file_get_contents(resource_path('views/'.$berkas));

        /*
         | assertStringContainsString, bukan expect()->toContain(): yang
         | kedua menerima BANYAK JARUM, bukan pesan — argumen kedua diperlakukan
         | sebagai jarum berikutnya dan ujinya merah oleh sebab yang tidak ada.
         | Ketahuan saat uji ini ditulis. Pesannya dibutuhkan karena jarumnya
         | diputar untuk tiga berkas; tanpa itu yang merah tidak menyebut
         | berkas mana.
         */
        foreach (['nama', 'whatsapp', 'email'] as $medan) {
            test()->assertStringContainsString(
                'id="'.$awalanId.$medan.'"', $isi, $berkas.' — id '.$medan
            );
            test()->assertStringContainsString(
                'name="'.$awalanName.$medan.'"', $isi, $berkas.' — name '.$medan
            );
        }

        /*
         | autocomplete="off", bukan "name"/"tel"/"email": yang diketik di
         | layar-layar ini data PELANGGAN, diisi oleh ADMIN. Kartu kontak
         | admin yang tersalin ke sini bukan kemudahan melainkan nomor orang
         | lain di pesanan orang lain — dan ke nomor itulah kode pemesanan
         | dan tautan bayarnya dikirim.
         */
        test()->assertGreaterThanOrEqual(
            3, substr_count($isi, 'autocomplete="off"'),
            $berkas.' — tiga autocomplete="off"'
        );
    }
});

test('labelnya menunjuk medannya, bukan berdiri sendiri', function () {
    /*
     | Sepasang dengan uji di atas, dan bukan sekadar aksesibilitas: label
     | tanpa for membuat peramban mencocokkan label ke medan lewat KEDEKATAN,
     | dan kedekatan itulah yang salah dibaca ketika ketiganya berderet.
     |
     | Yang didapat pembaca layar sekalian: menekan labelnya memindahkan
     | fokus, dan medannya terbacakan bersama namanya.
     */
    foreach (medanKontakUji() as [$berkas, $awalanId, $awalanName]) {
        $isi = file_get_contents(resource_path('views/'.$berkas));

        foreach (['nama', 'whatsapp', 'email'] as $medan) {
            test()->assertStringContainsString(
                'for="'.$awalanId.$medan.'"', $isi, $berkas.' — for '.$medan
            );
        }
    }
});

test('ketiga berkasnya tetap Blade yang sah sesudah atributnya dipasang', function () {
    /*
     | Penjaga di atas memeriksa STRING, jadi ia tetap hijau walau berkasnya
     | rusak — tanda kutip yang tertinggal atau direktif yang terpotong tidak
     | menyentuh satu pun jarumnya. Diagnostics editor di repo ini sering
     | keliru untuk Blade, jadi yang dipercaya kompilasinya sendiri.
     */
    foreach (medanKontakUji() as [$berkas]) {
        $php = Blade::compileString(file_get_contents(resource_path('views/'.$berkas)));

        $tmp = tempnam(sys_get_temp_dir(), 'blade-uji').'.php';
        file_put_contents($tmp, $php);
        exec('php -l '.escapeshellarg($tmp).' 2>&1', $keluaran, $kode);
        unlink($tmp);

        test()->assertSame(0, $kode, $berkas.' — '.implode(' ', $keluaran));
        $keluaran = [];
    }
});
