<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Tiap kotak saringan di daftar RAB harus punya label.
 *
 * Sebelumnya enam kotak berjajar tanpa satu pun keterangan, dan yang terbaca
 * hanya pilihan yang sedang aktif: "Private & open", "Jualan: semua",
 * "Rekap: semua". Siapa pun yang belum hafal layar ini tidak bisa tahu kotak
 * mana mengatur apa tanpa membuka ketiganya satu per satu.
 *
 * Diperiksa dari SUMBERNYA, bukan dari halaman yang digambar: label yang
 * hilang tidak pernah memunculkan galat — halamannya tetap 200, kotaknya
 * tetap bekerja, dan yang hilang cuma keterangan yang tidak pernah diminta
 * siapa pun untuk muncul.
 */
class OrchaRabSaringanBerlabelTest extends TestCase
{
    private function sumber(): string
    {
        return file_get_contents(
            resource_path('views/livewire/pages/admin/orcha/rab/daftar.blade.php')
        );
    }

    public function test_tiap_kotak_saringan_punya_label_yang_menunjuk_kotaknya(): void
    {
        $isi = $this->sumber();

        /*
         | Pasangan id ↔ label. Keduanya diperiksa, bukan cuma keberadaan
         | kata "label": <label for="rb-status"> yang menunjuk id yang tidak
         | ada sama saja dengan tidak ada label — penekan layar sentuh tidak
         | ikut terbawa, dan pembaca layar menyebutnya kotak tanpa nama.
         */
        $medan = [
            'rb-status' => 'Status penawaran',
            'rb-provinsi' => 'Provinsi',
            'rb-jenis' => 'Jenis trip',
            'rb-jualan' => 'Sudah dijual di publik?',
            'rb-rekap' => 'Rekap keuangan',
            'rb-urut' => 'Urutkan',
        ];

        foreach ($medan as $id => $label) {
            $this->assertStringContainsString(
                '<label class="dsb-label" for="'.$id.'">'.$label.'</label>',
                $isi,
                "Kotak saringan '$id' kehilangan labelnya."
            );

            $this->assertStringContainsString(
                'id="'.$id.'"',
                $isi,
                "Label menunjuk id '$id' yang tidak dipasang di kotak mana pun."
            );
        }
    }

    /**
     * Hanya SATU tombol pengosong saringan.
     *
     * Dua tombol yang mengerjakan hal sama di satu kartu membuat orang
     * berhenti menebak bedanya — lalu tidak menekan satu pun.
     */
    public function test_tombol_pengosong_saringan_hanya_satu(): void
    {
        $this->assertSame(
            1,
            substr_count($this->sumber(), 'wire:click="bersihkanSaringan"'),
            'Ada lebih dari satu tombol pengosong saringan di layar yang sama.'
        );
    }

    /**
     * Kaki saringan menjelaskan bahwa angka kartu TIDAK ikut tersaring.
     *
     * Orcha menghitungnya dari seluruh tabel (ringkasRab()). Tanpa kalimat
     * ini, admin yang menyaring lalu melihat "17 Semua penawaran" di atas
     * tetapi dua baris di bawah akan mengira datanya hilang — dan angka
     * besarlah yang biasanya dipercaya.
     */
    public function test_kaki_saringan_menjelaskan_angka_kartu_tidak_ikut_tersaring(): void
    {
        $this->assertStringContainsString(
            // Dicari potongan yang pasti SEBARIS: kalimatnya dilipat di sumber,
            // jadi mencocokkan kalimat penuh akan merah karena spasi, bukan
            // karena kalimatnya hilang.
            'menghitung SELURUH RAB, bukan yang tampil',
            $this->sumber(),
            'Kalimat yang menjelaskan angka kartu hilang dari kaki saringan.'
        );
    }

    /**
     * Warna lencana status dinamai menurut PERAN, bukan ditulis kode warnanya.
     *
     * Kode warna yang ditempel langsung membuat hijau di layar ini bisa
     * berbeda dari hijau di Pesanan Toko tanpa ada yang menyadarinya — dan
     * arti warnanya ikut bergeser.
     */
    public function test_lencana_status_memakai_kosakata_warna_peran(): void
    {
        $isi = $this->sumber();

        foreach (['is-abu', 'is-biru', 'is-hijau', 'is-ungu', 'is-merah'] as $peran) {
            $this->assertStringContainsString("'$peran'", $isi, "Peta rupa status kehilangan '$peran'.");
        }

        /*
         | 'selesai' sempat TIDAK ada di peta, dan akibatnya tidak berbunyi:
         | tripnya jatuh ke warna cadangan abu dengan ikon lingkaran kosong,
         | persis sama dengan draf. Padahal justru status inilah yang
         | menuntut rekap keuangan.
         */
        foreach (['draf', 'dikirim', 'disetujui', 'selesai', 'batal'] as $status) {
            $this->assertStringContainsString("'$status' => ['is-", $isi, "Status '$status' tidak punya rupa sendiri.");
        }
    }
}
