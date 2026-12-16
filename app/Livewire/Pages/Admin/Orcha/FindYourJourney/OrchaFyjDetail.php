<?php

namespace App\Livewire\Pages\Admin\Orcha\FindYourJourney;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;

/**
 * Satu peserta kuis "Find Your Journey".
 *
 * Kenapa ada layar ini, padahal daftarnya sudah memuat semua kolomnya?
 *
 * Karena yang paling berguna justru TIDAK muat di baris tabel. Jawaban kuis
 * tersimpan sebagai lima huruf — "EFKTE" — dan huruf itu tidak pernah
 * ditampilkan di mana pun; sedangkan kalimat yang dipilih peserta ("Pantai dan
 * pulau eksotis", "Keluarga") adalah satu-satunya hal yang benar-benar
 * diketahui tentang apa yang ia cari. Staf yang menelepon membuka daftar,
 * melihat nama dan nomor, lalu menelepon tanpa bahan apa pun untuk memulai
 * pembicaraan.
 *
 * Layar ini MEMBACA saja. Tidak ada tombol ubah maupun hapus — sama seperti
 * daftarnya, dan dengan alasan yang sama: tidak ada keadaan yang perlu diurus
 * admin di sini. Data peserta datang dari pengunjung, bukan dari kami, dan
 * mengubahnya di sini berarti menghapus apa yang sungguh ia jawab.
 */
class OrchaFyjDetail extends Component
{
    use MemanggilOrcha;

    /**
     * Kode voucher peserta.
     *
     * Dikunci voucher, bukan id baris: voucher itulah yang ada di tangan
     * peserta dan di layar hasil yang difotonya, jadi ia satu-satunya penanda
     * yang bisa dibacakan lewat telepon. Alamat halaman ini pun lalu bisa
     * ditebak dari kode yang disebut peserta.
     */
    public string $voucher = '';

    public function mount(string $voucher): void
    {
        $this->voucher = $voucher;
    }

    /**
     * Nomor WhatsApp jadi tautan wa.me.
     *
     * 0 di depan diganti 62 karena wa.me menolak nomor berformat lokal —
     * diam-diam: tautannya terbuka, lalu WhatsApp berkata nomornya tidak
     * terdaftar, dan staf menyimpulkan pesertanya memberi nomor palsu.
     */
    public function tautanWa(?string $nomor): string
    {
        $angka = preg_replace('/\D/', '', (string) $nomor);

        if ($angka === '' || $angka === null) {
            return '';
        }

        return 'https://wa.me/'.preg_replace('/^0/', '62', $angka);
    }

    /**
     * Kecenderungan tiap tipe pelancong, dihitung dari huruf jawabannya.
     *
     * Berguna justru ketika hasilnya TIDAK bulat. Peserta yang menjawab
     * 3 Penjelajah dan 2 Penjaga Kenangan tetap diberi label "The Explorer"
     * di layar hasil, padahal separuh jawabannya mengarah ke trip keluarga —
     * dan itu persis yang perlu diketahui orang yang menawarinya paket.
     *
     * Yang teratas ditandai `dominan` HANYA kalau jumlahnya benar-benar
     * melebihi yang berikutnya. Pada hasil seri 2–2–1, menandai salah satu
     * sebagai "yang dipakai" adalah kebohongan kecil yang mahal: staf
     * menawarkan paket menurut tipe yang sebetulnya tidak menang.
     *
     * @param  array<int, array<string, mixed>>  $rinci
     * @return array<int, array{tipe: string, nama: string, jumlah: int, persen: int, dominan: bool}>
     */
    public function kecenderungan(array $rinci): array
    {
        if ($rinci === []) {
            return [];
        }

        $jumlah = [];
        $nama = [];

        foreach ($rinci as $baris) {
            $t = (string) ($baris['tipe'] ?? '');

            if ($t === '') {
                continue;
            }

            $jumlah[$t] = ($jumlah[$t] ?? 0) + 1;
            $nama[$t] = $baris['tipe_nama'] ?? $t;
        }

        if ($jumlah === []) {
            return [];
        }

        $total = array_sum($jumlah);
        arsort($jumlah);

        $nilai = array_values($jumlah);
        $menang = ($nilai[0] ?? 0) > ($nilai[1] ?? 0);

        $keluar = [];

        foreach ($jumlah as $tipe => $n) {
            $keluar[] = [
                'tipe' => $tipe,
                'nama' => $nama[$tipe],
                'jumlah' => $n,
                'persen' => (int) round($n / $total * 100),
                'dominan' => $keluar === [] && $menang,
            ];
        }

        return $keluar;
    }

    public function render()
    {
        $hasil = $this->muat('/find-your-journey/peserta/'.$this->voucher);
        $data = $hasil['data'] ?? [];

        /*
         | Bentuknya DIPERIKSA, bukan dipercaya.
         |
         | Cacat nyata, ketemu saat menulis tangkapan layar: kalau balasan
         | yang datang berbentuk DAFTAR peserta — alamat yang salah,
         | pengalihan, atau API yang berubah bentuk — $data terisi tapi
         | berindeks angka, dan blade membaca $data['nama'] lalu seluruh
         | halaman mati dengan "Undefined array key". Admin yang salah
         | mengetik satu huruf kode voucher melihat layar galat, bukan
         | kalimat yang memberitahunya cara kembali.
         |
         | Pemeriksaannya voucher, bukan sekadar is_array: itu satu-satunya
         | kunci yang pasti ada pada peserta mana pun, dan tanpa ia memang
         | tidak ada peserta yang bisa ditampilkan.
         */
        $peserta = (is_array($data) && isset($data['voucher'])) ? $data : [];

        return view('livewire.pages.admin.orcha.find-your-journey.detail', [
            'peserta' => $peserta,
        ])->layout('livewire.layout.templateindex');
    }
}
