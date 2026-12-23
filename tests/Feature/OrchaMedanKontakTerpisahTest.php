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
        foreach (['nama', 'whatsapp', 'surel'] as $medan) {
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

test('medan surel tidak memakai type="email" — jangkar AutoFill Safari', function () {
    /*
     | Putaran KEDUA, 23 Des 2026: "masih sama saja di safari, ganti type
     | email nya". Putaran pertama memasang id, name, for, dan
     | autocomplete="off" di ketiga medan — dan pelapor masih melihat
     | ketiganya saling terisi.
     |
     | AutoFill kartu kontak Safari terbentuk dari JANGKAR yang dikenalinya,
     | dan type="email" adalah jangkar terkuatnya: begitu satu medan dikenali
     | sebagai alamat surel, medan teks di sekitarnya ikut diisi sebagai nama
     | dan nomor. Kata "email" di name dan id adalah jangkar kedua, karena
     | heuristiknya membaca keduanya — itu sebabnya medannya kini bernama
     | "surel", bukan sekadar berganti type.
     |
     | Yang hilang cuma gelembung validasi peramban. Aturan nullable|email
     | tetap berjalan di server di KETIGA layar — dijaga uji di bawah, supaya
     | penggantian ini tidak diam-diam melepas satu-satunya pemeriksaan yang
     | tersisa.
     */
    foreach (medanKontakUji() as [$berkas, $awalanId, $awalanName]) {
        $isi = file_get_contents(resource_path('views/'.$berkas));

        /*
         | Dicari di dalam TAG, bukan di seluruh berkas: komentar Blade
         | menjelaskan kenapa type="email" dicabut, dan komentar itu tidak
         | pernah sampai ke peramban. Jarum polos membuat uji ini merah oleh
         | kalimat yang menerangkan perbaikannya sendiri — terjadi saat uji
         | ini ditulis.
         */
        test()->assertDoesNotMatchRegularExpression(
            '/<input[^>]*type="email"/', $isi,
            $berkas.' — type="email" adalah jangkar AutoFill'
        );
        test()->assertStringNotContainsString(
            'name="'.$awalanName.'email"', $isi, $berkas.' — kata "email" di name'
        );
        test()->assertStringContainsString(
            'inputmode="email"', $isi, $berkas.' — papan ketik surel di tablet'
        );
    }
});

test('alamat surel yang salah tetap ditolak server sesudah type-nya diganti', function () {
    /*
     | Pasangan uji di atas, dan alasan ia ada: mengganti type="email" jadi
     | type="text" melepas validasi PERAMBAN. Kalau server pun tidak memeriksa,
     | yang terjadi bukan autofill yang berhenti melainkan alamat rusak yang
     | lolos — dan faktur pembayarannya tidak pernah sampai ke mana pun.
     */
    $sumber = [
        'app/Livewire/Pages/Admin/Orcha/Pendaftaran/OrchaDaftarkanRombongan.php' => "'email' => 'nullable|email|max:150'",
        'app/Livewire/Pages/Admin/Orcha/Penyewaan/OrchaSewaBaru.php' => "'email' => 'nullable|email|max:150'",
        'app/Livewire/Pages/Admin/Orcha/Pendaftaran/OrchaPendaftaranDetail.php' => "'ubah.email' => 'nullable|email|max:191'",
    ];

    foreach ($sumber as $berkas => $aturan) {
        test()->assertStringContainsString(
            $aturan, file_get_contents(base_path($berkas)), $berkas.' — aturan email'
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

        foreach (['nama', 'whatsapp', 'surel'] as $medan) {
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
