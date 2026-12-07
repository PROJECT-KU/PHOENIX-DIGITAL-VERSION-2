<?php

namespace App\Livewire\Pages\Admin\Orcha\Keuangan;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Keuangan trip: rencana lawan kenyataan, seluruh trip dan per trip.
 *
 * ============ KENAPA LAYAR SENDIRI, BUKAN DI RAB & ITINERARY ============
 *
 * Dua sebab, dan keduanya menentukan:
 *
 * 1. Isinya untung perusahaan. Daftar RAB dipakai siapa pun yang menyusun
 *    penawaran; layar ini hanya untuk yang memang berhak melihat angka
 *    untung. Penjagaannya izin tersendiri di routes/web.php — tombol yang
 *    disembunyikan di sidebar bukan pengaman.
 *
 * 2. Pertanyaannya memang lain. RAB bertanya "berapa harga penawarannya";
 *    layar ini bertanya "berapa yang benar-benar masuk". Pada open trip
 *    keduanya jarang sama: Banyuwangi 3H2N dengan target 5 peserta yang
 *    akhirnya jalan dengan 3 orang tetap membayar carter bus yang sama,
 *    sementara uang masuknya tinggal tiga per lima.
 *
 * Angkanya dirakit Orcha (App\Support\Rab\KeuanganTrip), bukan di sini. Dua
 * tempat yang menghitung "untung nyata" suatu hari akan berselisih, dan
 * selisihnya tidak akan terbaca sebagai bug — cuma sebagai angka yang
 * membingungkan.
 */
class KeuanganTripList extends Component
{
    use MemanggilOrcha;

    #[Url(as: 'jenis', except: '')]
    public string $jenis = '';

    /** rugi | di_bawah_minimum | rekap_belum | kurang_bayar */
    #[Url(as: 'keadaan', except: '')]
    public string $keadaan = '';

    #[Url(as: 'dari', except: '')]
    public string $dari = '';

    #[Url(as: 'sampai', except: '')]
    public string $sampai = '';

    #[Url(as: 'urut', except: '')]
    public string $urut = '';

    /**
     * Ubin ringkasan sekaligus saringan: menekan yang menyala melepaskannya.
     *
     * Angka yang menunjuk pekerjaan tetapi tidak membawa ke sana cuma
     * menambah beban.
     */
    public function pasangUbin(string $kunci): void
    {
        $this->keadaan = $this->keadaan === $kunci ? '' : $kunci;
    }

    public function ubinNyala(string $kunci): bool
    {
        return $this->keadaan === $kunci;
    }

    public function adaSaringan(): bool
    {
        return $this->cari !== '' || $this->jenis !== '' || $this->keadaan !== ''
            || $this->dari !== '' || $this->sampai !== '';
    }

    public function bersihkanSaringan(): void
    {
        $this->cari = '';
        $this->jenis = '';
        $this->keadaan = '';
        $this->dari = '';
        $this->sampai = '';
        $this->urut = '';
    }

    /**
     * Warna untung menurut tipisnya margin — kosakata yang sama dengan
     * daftar RAB. Selalu hijau membuat trip yang merugi pun tergambar
     * meyakinkan.
     */
    public function rupaUntung(?float $persen): string
    {
        if ($persen === null) {
            return 'netral';
        }

        return match (true) {
            $persen < 0 => 'rugi',
            $persen < 10 => 'tipis',
            default => 'sehat',
        };
    }

    /**
     * Keadaan peserta satu trip: label, ikon, warna, keterangan.
     *
     * Null bila tripnya memang tidak dijual lewat pendaftaran — private
     * trip tidak punya "peserta kurang", dan menandainya di sana sama
     * dengan menandai semuanya.
     *
     * @return array{0: string, 1: string, 2: string, 3: string}|null
     */
    public function rupaPeserta(array $trip): ?array
    {
        $p = $trip['peserta'] ?? [];

        if (! ($p['ada_pendaftaran'] ?? false)) {
            return null;
        }

        $terdaftar = (int) ($p['terdaftar'] ?? 0);
        $minimum = (int) ($p['minimum'] ?? 0);
        $bep = $p['bep'] ?? null;

        if ($p['di_bawah_minimum'] ?? false) {
            return ['Jalan di bawah minimum', 'bi-exclamation-triangle', 'is-merah',
                'Tripnya jalan dengan '.$terdaftar.' peserta, padahal minimumnya '.$minimum.'.'];
        }

        if ($p['di_bawah_bep'] ?? false) {
            return ['Di bawah titik impas', 'bi-graph-down-arrow', 'is-kuning',
                $terdaftar.' peserta, sementara biayanya baru tertutup pada '.$bep.' peserta.'];
        }

        return ['Peserta cukup', 'bi-people', 'is-hijau',
            $terdaftar.' peserta mendaftar untuk trip ini.'];
    }

    public function render()
    {
        $hasil = $this->muat('/rab/keuangan-trip', array_filter([
            'cari' => $this->cari,
            'jenis' => $this->jenis,
            'keadaan' => $this->keadaan,
            'dari' => $this->dari,
            'sampai' => $this->sampai,
            'urut' => $this->urut,
        ], fn ($n) => $n !== ''));

        return view('livewire.pages.admin.orcha.keuangan.trip-daftar', [
            'daftar' => $hasil['data'] ?? [],
            // Dihitung Orcha dari SELURUH trip, bukan dari yang tersaring.
            'ringkas' => $hasil['meta']['ringkas'] ?? [],
        ])->layout('livewire.layout.templateindex');
    }
}
