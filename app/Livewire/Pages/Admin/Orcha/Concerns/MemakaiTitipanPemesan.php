<?php

namespace App\Livewire\Pages\Admin\Orcha\Concerns;

use App\Exceptions\OrchaTidakTerjangkau;

/**
 * Titipan saldo pemesan, DI TEMPAT TAGIHANNYA DIBUAT.
 *
 * Tombol "Pakai titipan" sudah ada sejak 28–29 Des 2026, tetapi HANYA di
 * halaman rincian — trip maupun sewa. Akibatnya halaman Bantu Bayar-lah
 * satu-satunya tempat admin membuat tagihan, dan satu-satunya tempat yang
 * tidak pernah menyebut bahwa pemesannya punya uang menganggur di sana.
 * Kalau ia lupa membuka rinciannya lebih dulu, tagihan terbit sebesar uang
 * muka penuh walaupun titipannya cukup — dan pemesan membayar uang yang
 * sebenarnya sudah ia serahkan.
 *
 * SATU berkas untuk dua layar, dan itu bukan kerapian. Aturan yang sudah
 * tertulis di layar ini sendiri: "dua layar yang menagih hal yang sama dengan
 * pilihan yang berbeda adalah dua layar yang akan menyimpang diam-diam — dan
 * admin yang berpindah di antaranya mengira salah satunya rusak." Pita titipan
 * dipasang di pendaftaran trip 30 Des 2026 dan disalin ke sewa pada hari yang
 * sama; dua salinan yang lahir sehari berjarak sudah cukup untuk berbeda.
 *
 * Yang DITAWARKAN hanya "pakai sebanyak yang muat". Nominal sebagian tetap
 * tinggal di halaman rincian: di sana ada kotak isiannya, penjelasnya, dan
 * riwayat titipannya — tiga hal yang tidak muat di sebuah pita, dan yang
 * dibutuhkan justru saat admin sedang TIDAK terburu-buru. Di sini ia sedang
 * di telepon.
 *
 * Yang MENENTUKAN tetap Orcha: ia yang mengunci baris titipannya, memakai yang
 * tertua lebih dulu, dan tidak pernah melebihi sisa tagihan.
 *
 * Pemakainya WAJIB juga memakai MemanggilOrcha — nominalUangMuka() dan
 * uangMukaTertutup() dipanggil dari sini.
 *
 * @property array<string, mixed> $data
 */
trait MemakaiTitipanPemesan
{
    /**
     * Saran jenis dibaca ULANG pada render berikutnya.
     *
     * Dinyalakan sesudah titipan dipakai: angka tagihannya berubah, jadi saran
     * Orcha bisa berpindah dari uang muka ke pelunasan. siapkanJalur() sendiri
     * hanya jalan sekali seumur halaman, dan itu memang benar untuk jalur
     * bayarnya — yang perlu diperbarui cuma jenisnya.
     */
    public bool $sarankanJenisLagi = false;

    /**
     * Jalur "pakai titipan" di Orcha untuk pesanan yang sedang dibuka.
     *
     * Dua jalur, satu untuk tiap jenis pesanan — dan keduanya sudah ada di
     * Orcha sejak 28 Des 2026. Yang membedakan dua layar ini CUMA ini.
     */
    abstract protected function jalurPakaiTitipan(): string;

    /** Jenis yang sedang dipilih admin, apa pun nama propertinya di layar. */
    abstract protected function jenisDitagihSekarang(): string;

    /**
     * Sebutan pemilik titipannya di layar ini.
     *
     * "Pemesan" untuk trip, "Penyewa" untuk sewa kendaraan — kata yang sama
     * dengan yang dipakai sisa halamannya. Satu kata yang berbeda bukan alasan
     * untuk menyalin seluruh pitanya.
     */
    public function sebutanPemilikTitipan(): string
    {
        return 'Pemesan';
    }

    /**
     * Titipan pemiliknya, apa adanya dari Orcha.
     *
     * Bisa ditimpa: dua layar membacanya dari $this->data (pesanan yang
     * dibuka), dua lagi dari jawaban POST yang baru saja menyimpannya.
     *
     * @return array<string, mixed>
     */
    public function titipanPemesan(): array
    {
        return $this->data['saldo_pemesan'] ?? [];
    }

    /**
     * Posisi tagihan pesanan yang sedang ditagih — SUMBER satu-satunya.
     *
     * Bisa ditimpa, dengan alasan yang sama: Catat Sewa menyimpannya di
     * $this->hasil['tagihan'], Daftarkan di $this->tagihanHasil.
     *
     * @return array<string, mixed>
     */
    protected function tagihanSekarang(): array
    {
        return $this->data['tagihan'] ?? [];
    }

    /**
     * Dipanggil sesudah Orcha menerima titipannya — SEBELUM toast terbit.
     *
     * Halaman Bantu Bayar tidak memerlukannya: render()-nya memuat ulang
     * pesanannya sendiri pada tiap perbuatan. Catat Sewa dan Daftarkan tidak
     * pernah memuat ulang apa pun — pesanannya baru saja mereka simpan, dan
     * angka di layar berasal dari jawaban penyimpanan itu. Tanpa kait ini,
     * tombolnya bekerja di server sementara layarnya tetap menampilkan
     * tagihan dari sebelum titipan masuk, dan admin membacakan angka lama.
     */
    protected function sesudahTitipanDipakai(): void {}

    /**
     * Pita titipan ditawarkan?
     *
     * Ambangnya Rp 1.000, sama dengan yang ditolak Orcha. Menawarkan angka
     * yang pasti ditolak adalah tombol yang hanya bisa gagal.
     */
    public function tawariPakaiTitipan(): bool
    {
        return (int) ($this->titipanPemesan()['bisa_dipakai'] ?? 0) >= 1000;
    }

    /**
     * Titipan yang ADA tetapi tidak bisa dipakai di pesanan ini.
     *
     * Dibedakan dari yang di atas dengan sengaja: "punya titipan Rp 5 juta,
     * tidak ada yang bisa dipakai di sini" adalah kalimat yang harus terbaca,
     * bukan pita yang menghilang. Yang hilang tanpa sebab membuat admin
     * mengira titipannya sudah terpakai.
     */
    public function titipanTakTerpakai(): bool
    {
        $titipan = $this->titipanPemesan();

        return (int) ($titipan['nominal'] ?? 0) > 0
            && (int) ($titipan['bisa_dipakai'] ?? 0) < 1000;
    }

    /**
     * Kalimat pita titipan — DUA bentuk, karena dua keadaan yang berbeda.
     *
     * Seluruhnya muat: angkanya disebut SEKALI. Bentuk pertama menyebutnya
     * dua kali ("punya titipan Rp 1.750.000 … — Rp 1.750.000 muat di pesanan
     * ini") dan itu terpotret pada pratinjau 1280px; angka uang yang sama
     * diulang dalam satu kalimat membuat pembacanya berhenti mencari bedanya.
     *
     * Hanya sebagian yang muat: keduanya WAJIB disebut, dan di situlah
     * pengulangan tadi sebenarnya berguna. Titipan Rp 5 juta pada pesanan
     * yang sisanya Rp 800 ribu cuma bisa dipakai Rp 800 ribu, dan kalimat
     * yang menyebut angka pertama saja membuat admin menjanjikan potongan
     * yang akan ditolak server.
     *
     * Kalimatnya dirakit DI SINI, bukan di Blade: @if berantai di sana sudah
     * pernah mematahkan penanda morph Livewire karena tanda ">" di dalam
     * kondisinya.
     *
     * @return array{0: string, 1: string, 2: string} potongan sebelum angka
     *                                                pertama, di antara, dan
     *                                                sesudah angka kedua
     */
    public function kalimatTitipan(): array
    {
        $titipan = $this->titipanPemesan();
        $seluruhnya = (int) ($titipan['bisa_dipakai'] ?? 0) >= (int) ($titipan['nominal'] ?? 0);
        $siapa = $this->sebutanPemilikTitipan().' ini punya titipan';

        return $seluruhnya
            ? [$siapa, '', 'yang belum dipakai, dan seluruhnya muat di pesanan ini.']
            : [$siapa, 'yang belum dipakai —', 'muat di pesanan ini.'];
    }

    /**
     * Pakai titipan pemesan untuk pesanan ini, sebanyak yang muat.
     *
     * Tanpa badan 'nominal': Orcha membacanya sebagai "sebanyak yang muat",
     * dan itu memang satu-satunya bentuk yang ditawarkan di sini.
     *
     * Penjagaan di lemon cuma supaya penolakan yang sudah bisa diketahui dari
     * angka yang tertera di layar ini tidak perlu menempuh perjalanan ke
     * server dulu — bukan pengganti penjagaan di sana. Muatan Livewire bisa
     * dikirim tanpa pernah melewati pita apa pun.
     */
    public function pakaiTitipan(): void
    {
        if (! $this->tawariPakaiTitipan()) {
            $this->dispatch('toast-error',
                message: 'Tidak ada titipan yang bisa dipakai untuk pesanan ini.');

            return;
        }

        try {
            $hasil = $this->orcha()->kirim($this->jalurPakaiTitipan(), []);

            cache()->forget('orcha.perlu-ditindak');
            \App\Support\HitunganOrcha::lupakanSemua();

            // Angka di layar ikut maju. Layar yang tombolnya berhasil tetapi
            // angkanya tidak bergerak terbaca sebagai tombol yang gagal, dan
            // yang ditekan berikutnya tombol yang sama.
            $this->sesudahTitipanDipakai();

            /*
             | Jenis yang ditagih DIHITUNG ULANG sesudah titipannya masuk.
             |
             | Tanpa ini pilihan admin tertinggal di saran yang dibuat SEBELUM
             | titipannya dipakai. Yang paling merugikan: titipan menutup
             | seluruh uang muka, sarannya berubah jadi pelunasan, dan pil yang
             | masih menunjuk "uang muka" menagih angka untuk keadaan yang
             | sudah lewat.
             |
             | Hanya kalau admin belum memilih sendiri jenis yang khusus:
             | 'sebagian', 'angsuran', dan 'cicilan' adalah keputusannya, bukan
             | saran. (Dua nama terakhir satu hal yang sama — trip menyebutnya
             | angsuran, sewa menyebutnya cicilan.)
             |
             | DITANDAI, bukan dikerjakan di sini: render() sudah memuat ulang
             | pesanannya sesudah tiap perbuatan, dan memanggil Orcha sekali
             | lagi dari sini berarti dua permintaan untuk satu tekan tombol —
             | di layar yang dipakai sambil menelepon.
             */
            $this->sarankanJenisLagi = in_array(
                $this->jenisDitagihSekarang(), ['dp', 'pelunasan'], true
            );

            $this->dispatch('order-updated', message: $hasil['pesan'] ?? 'Titipan dipakai.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /**
     * Satu kalimat untuk pesan WhatsApp: berapa yang ditransfer, dan kenapa segitu.
     *
     * Tiga keadaan, tiga kalimat — dan yang di tengah dulu tidak ada. Pemesan
     * yang uang mukanya terbantu titipan dibacakan "sisa tagihannya", padahal
     * yang ditransfer cuma kekurangan uang mukanya. Kalimat yang salah di sini
     * terbaca pelanggan apa adanya: ia mengira sesudah transfer itu lunas.
     *
     * Bersama untuk kedua layar karena pesannya memang satu pesan: yang
     * membacanya pelanggan, dan ia tidak tahu apakah yang ia pesan trip atau
     * mobil ketika kalimatnya berbeda susunannya.
     */
    public function kalimatNominalDitransfer(string $ditagih): string
    {
        $tagihan = $this->tagihanSekarang();

        return match ($this->jenisDitagihSekarang()) {
            'dp' => match (true) {
                $this->uangMukaTertutup($tagihan) => 'Yang ditransfer '.$ditagih.' — sisa tagihannya.',
                (int) ($tagihan['sudah'] ?? 0) > 0 => 'Uang mukanya '.($tagihan['dp_teks'] ?? '')
                    .', sudah masuk '.($tagihan['sudah_teks'] ?? '')
                    .', jadi yang ditransfer '.$ditagih.'.',
                default => 'Uang mukanya '.($tagihan['dp_persen'] ?? 30).'% = '.$ditagih.'.',
            },
            'pelunasan' => 'Yang ditransfer '.$ditagih.' — seluruh sisanya.',
            default => 'Yang ditransfer '.$ditagih.'.',
        };
    }

    /**
     * Saran jenis yang baru, kalau memang perlu dibaca ulang — '' kalau tidak.
     *
     * Penandanya DIKONSUMSI di sini, jadi ia hanya berlaku untuk satu render
     * berikutnya. Dibiarkan menyala, ia akan menimpa pilihan admin setiap kali
     * halamannya digambar ulang karena sebab lain.
     *
     * Yang memasangnya ke properti layar tetap render() masing-masing: nama
     * propertinya berbeda (bantuJenis / tautanJenis), dan menyeragamkannya
     * berarti menyentuh dua Blade, uji JS, dan dua layar yang tidak dikeluhkan.
     */
    protected function saranJenisSesudahTitipan(): string
    {
        if (! $this->sarankanJenisLagi) {
            return '';
        }

        $this->sarankanJenisLagi = false;

        return (string) ($this->tagihanSekarang()['jenis_disarankan'] ?? '');
    }

    /**
     * Keterangan pil "Uang muka" di layar yang MENCATAT pesanan baru.
     *
     * Bentuknya "25% — Rp 2.500.000" selama belum ada uang masuk, dan itu
     * benar di layar yang pesanannya baru lahir. Sejak titipan bisa dipakai
     * dari layar yang sama, "belum ada uang masuk" berhenti selalu benar:
     * sesudah tombolnya ditekan, uang muka Rp 2.500.000 bisa tinggal kurang
     * Rp 1.500.000 — dan pil yang tetap berbunyi "25% — Rp 2.500.000" di
     * sebelah kartu yang menyebut Rp 1.500.000 adalah dua angka yang saling
     * membantah di satu baris. Admin lalu membacakan yang salah satunya,
     * dan yang mana tergantung mana yang lebih dulu ia lihat.
     *
     * Persennya dibaca dari Orcha, tidak dipatok: study tour memakai
     * dp_persen_study_tour yang berbeda dari trip biasa.
     */
    public function ketUangMuka(): string
    {
        $tagihan = $this->tagihanSekarang();
        $dp = $this->nominalUangMuka($tagihan);
        $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');

        if ($dp === null) {
            return 'dibayar di muka';
        }

        return match (true) {
            $this->uangMukaTertutup($tagihan) => $rp($dp).' — sisa tagihannya',
            (int) ($tagihan['sudah'] ?? 0) > 0 => $rp($dp).' — sisa uang mukanya',
            default => collect([
                isset($tagihan['dp_persen']) ? $tagihan['dp_persen'].'%' : null,
                $rp($dp),
            ])->filter()->implode(' — '),
        };
    }

    /**
     * Baris kecil di bawah angka yang ditagih: DARI MANA angka itu.
     *
     * Dulu satu kalimat untuk semua keadaan uang muka — "dari Rp 8.000.000",
     * yaitu total tagihannya. Benar selama angkanya memang persentase dari
     * total; salah begitu yang ditagih KEKURANGAN uang muka, karena
     * Rp 1.500.000 bukan bagian dari Rp 8.000.000 melainkan sisa dari
     * Rp 2.000.000. Angka pembanding yang salah membuat admin menjelaskan
     * asal-usul yang keliru ke orang yang sedang menunggu di telepon.
     *
     * null berarti tidak ada yang perlu disebut; pemanggilnya tidak menggambar
     * barisnya sama sekali, bukan menggambar baris kosong.
     */
    public function asalNominal(): ?string
    {
        $tagihan = $this->tagihanSekarang();
        $jenis = $this->jenisDitagihSekarang();
        $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');

        if (in_array($jenis, ['angsuran', 'cicilan'], true)) {
            return 'mengikuti rencana cicilannya';
        }

        if ($jenis !== 'dp' || ! isset($tagihan['total'])) {
            return null;
        }

        return match (true) {
            $this->uangMukaTertutup($tagihan) => 'sisa dari '.$rp($tagihan['total'] ?? 0),
            (int) ($tagihan['sudah'] ?? 0) > 0 => 'uang mukanya '.$rp($tagihan['dp'] ?? 0)
                .', sudah masuk '.$rp($tagihan['sudah'] ?? 0),
            default => 'dari '.$rp($tagihan['total'] ?? 0),
        };
    }
}
