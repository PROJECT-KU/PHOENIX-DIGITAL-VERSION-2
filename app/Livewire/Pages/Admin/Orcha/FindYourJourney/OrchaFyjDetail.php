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
 * Jawaban pesertanya TIDAK BISA diubah di sini, dan itu tetap disengaja: data
 * itu datang dari pengunjung, bukan dari kami, dan mengubahnya berarti
 * menghapus apa yang sungguh ia jawab.
 *
 * Yang BOLEH ditulis di sini hanya pekerjaan kami sendiri atas prospek ini —
 * tanda sudah dihubungi dan catatan telepon. Dulu halaman ini murni membaca,
 * dan akibatnya terukur: tidak ada satu pun tempat untuk mencatat bahwa orang
 * ini sudah ditelepon, jadi orang yang sama ditelepon berkali-kali oleh staf
 * yang berbeda sementara yang lain tidak pernah ditelepon sama sekali.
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

    /**
     * Catatan yang sedang diketik; null = panelnya tertutup.
     *
     * Satu properti, bukan satu per peserta: layar ini cuma punya satu orang.
     */
    public bool $catatBuka = false;

    public string $catatTeks = '';

    public function bukaCatatan(?string $teks = null): void
    {
        $this->catatBuka = true;
        $this->catatTeks = (string) $teks;
        $this->resetValidation();
    }

    public function tutupCatatan(): void
    {
        $this->catatBuka = false;
        $this->catatTeks = '';
    }

    public function simpanCatatan(): void
    {
        $this->validate(['catatTeks' => 'nullable|string|max:2000']);

        /*
         | Teksnya DISALIN sebelum panelnya ditutup — cacat yang sudah pernah
         | lolos di Daftar Tunggu: tutupCatatan() mengosongkan $catatTeks,
         | jadi membacanya sesudah itu mengirimkan catatan KOSONG. Tiap
         | penyimpanan menghapus apa yang baru saja diketik, tanpa galat.
         */
        $teks = $this->catatTeks;

        $this->tutupCatatan();

        $this->kirimPerubahan(
            "/find-your-journey/peserta/{$this->voucher}/catatan",
            ['catatan' => $teks],
            'Catatan tersimpan.',
        );
    }

    /**
     * Menandai pesertanya sudah/belum dihubungi.
     *
     * Namanya diambil Orcha dari kepala X-Orcha-Admin, bukan dikirim dari
     * sini: yang dikirim dari layar bisa dikarang, dan kolom "dihubungi oleh"
     * yang bisa dikarang tidak dipercaya siapa pun lalu berhenti diisi.
     */
    public function tandaiDihubungi(bool $nyala = true): void
    {
        $this->kirimPerubahan(
            "/find-your-journey/peserta/{$this->voucher}/dihubungi",
            ['nyala' => $nyala],
            $nyala ? 'Ditandai sudah dihubungi.' : 'Tanda dihubungi dilepas.',
            'post',
        );
    }

    /**
     * Menyerahkan prospek ini ke borang pendaftaran, isian sudah terisi.
     *
     * Letaknya di SINI, bukan di baris daftar, dan itu bukan sekadar soal
     * lebar kolom: mendaftarkan orang dilakukan sesudah melihat paket mana
     * yang cocok dengan jawabannya — dan paket itu cuma ada di halaman ini.
     *
     * Vouchernya ikut dititipkan. Inilah satu-satunya saat kodenya diketahui
     * tanpa perlu ditanyakan kepada orangnya lewat telepon.
     */
    public function daftarkanOrang(array $peserta = [])
    {
        $baris = $peserta;

        if (! isset($baris['voucher'])) {
            $hasil = $this->muat('/find-your-journey/peserta/'.$this->voucher);
            $baris = $hasil['data'] ?? [];
        }

        if (! isset($baris['voucher'])) {
            $this->dispatch('toast-error', message: 'Pesertanya sudah tidak ada.');

            return null;
        }

        cache()->put(OrchaFyjList::kunciSerahTerima($this->voucher), [
            'nama' => $baris['nama'] ?? '',
            'whatsapp' => $baris['wa'] ?? '',
            'email' => $baris['email'] ?? '',
            // Hanya dititipkan kalau MASIH BISA dipakai: borang yang terisi
            // kode hangus menampilkan potongan yang lalu hilang saat disimpan.
            'voucher_fyj' => ($baris['voucher_berlaku'] ?? false) ? $baris['voucher'] : '',
        ], now()->addMinutes(15));

        return $this->redirect(
            route('admin.orcha.pendaftaran.daftarkan', ['fyj' => $this->voucher]),
            navigate: true,
        );
    }

    /**
     * Rupiah tanpa desimal, untuk harga paket yang cocok.
     */
    public function rupiah(int|float|string|null $angka): string
    {
        return 'Rp '.number_format((float) $angka, 0, ',', '.');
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
