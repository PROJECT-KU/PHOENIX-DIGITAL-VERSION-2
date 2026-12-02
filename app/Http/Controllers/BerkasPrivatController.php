<?php

namespace App\Http\Controllers;

use App\Models\CustomerMessageAttachment;
use App\Models\JobApplication;
use App\Models\LampiranCuti;
use App\Models\Order;
use App\Models\PengajuanCuti;
use App\Models\Spending;
use App\Models\Surat\Surat;
use Illuminate\Support\Facades\Storage;

/**
 * Penyaji berkas SENSITIF dari disk privat.
 *
 * Sebelumnya CV pelamar, bukti pembayaran, dan lampiran pengeluaran disimpan
 * di disk 'public' — bisa diunduh siapa pun yang tahu URL-nya, selamanya,
 * tanpa login. Nama filenya memang acak, tapi sekali URL bocor (riwayat
 * browser, tautan disalin, header referrer) tak ada lagi yang menahannya.
 *
 * Sekarang berkasnya di disk privat dan hanya bisa diambil lewat route
 * ber-izin di bawah ini.
 */
class BerkasPrivatController extends Controller
{
    /**
     * Pindaian surat di Arsip Surat.
     *
     * Lampirannya dicari lewat suratnya, bukan langsung dari id lampiran:
     * tanpa itu, menyisipkan id lampiran milik surat lain ke alamat ini akan
     * menyajikan pindaian surat yang berbeda — termasuk surat bersifat
     * rahasia — meski alamat suratnya sendiri terlihat wajar.
     */
    public function lampiranSurat(Surat $surat, int $lampiran)
    {
        /*
         | Pindaian surat rahasia ditutup juga di sini.
         |
         | Alamat berkas tidak melewati komponen Livewire mana pun, jadi
         | penjagaan di layar tidak menyentuhnya sama sekali — dan justru
         | pindaian inilah isi suratnya, bukan barisnya di daftar.
         */
        abort_unless($surat->bolehDilihat(auth()->user()), 403,
            'Surat ini bersifat rahasia. Mintalah izin "Lihat Surat Rahasia" kepada admin.');

        $berkas = $surat->lampiran()->whereKey($lampiran)->firstOrFail();

        /*
         | Nama unduhnya dirakit dari nomor agenda, bukan nama berkas asli.
         |
         | Nama asli dari pemindai sering "Scan_20261120_0001.pdf" — tidak
         | memberi tahu apa pun begitu berkasnya tersimpan di komputer orang.
         | Ekstensinya tetap diambil dari berkas asli supaya peramban membuka
         | PDF sebagai PDF dan gambar sebagai gambar.
         */
        $ekstensi = pathinfo((string) $berkas->nama, PATHINFO_EXTENSION)
            ?: pathinfo((string) $berkas->jalur, PATHINFO_EXTENSION);

        $nama = 'surat-'.$surat->nomor_agenda.'-'.$berkas->id.($ekstensi ? '.'.$ekstensi : '');

        /*
         | ?unduh=1 memaksa berkasnya TERSIMPAN, bukan tergambar.
         |
         | Tanpa penanda itu berkasnya disajikan apa adanya: PDF dan gambar
         | digambar peramban (itulah yang dipakai jendela pratinjau), sedangkan
         | Word tetap turun jadi unduhan karena peramban memang tidak bisa
         | menggambarnya. Tombol "Unduh" perlu jalur yang pasti menyimpan,
         | supaya PDF yang sedang dilihat bisa ikut disimpan tanpa akal-akalan.
         */
        return $this->sajikan($berkas->jalur, $nama, request()->boolean('unduh'));
    }

    /** CV pelamar kerja. */
    public function cvPelamar(JobApplication $pelamar)
    {
        $this->tandaiDibuka($pelamar);

        return $this->sajikan($pelamar->cv_path, 'cv-'.$pelamar->name.'.pdf');
    }

    /** Surat lamaran pelamar kerja. */
    public function suratPelamar(JobApplication $pelamar)
    {
        $this->tandaiDibuka($pelamar);

        return $this->sajikan($pelamar->cover_letter_path, 'surat-lamaran-'.$pelamar->name.'.pdf');
    }

    /** Berkas pendukung pelamar kerja (opsional). */
    public function lampiranPelamar(JobApplication $pelamar)
    {
        $this->tandaiDibuka($pelamar);

        return $this->sajikan($pelamar->lampiran_path, 'berkas-pendukung-'.$pelamar->name.'.pdf');
    }

    /**
     * Catat bahwa berkas lamaran ini sudah pernah dibuka seseorang.
     *
     * Dicatat DI SINI, bukan saat halaman detail dibuka: yang menandakan
     * berkasnya benar-benar dibaca adalah berkasnya diambil, dan di layar
     * daftar pun berkas bisa dibaca tanpa pernah membuka halaman detail.
     *
     * Hanya yang PERTAMA yang disimpan. Yang ingin dijawab kolom ini adalah
     * "sudah ada yang menyentuh lamaran ini atau belum" — menimpanya tiap
     * kali berkas dibuka mengubahnya jadi "terakhir dilihat", dan tumpukan
     * yang belum dikerjakan tidak lagi bisa dibedakan.
     */
    private function tandaiDibuka(JobApplication $pelamar): void
    {
        if ($pelamar->berkas_dibuka_at) {
            return;
        }

        // updated_at sengaja TIDAK disentuh: membuatnya bergerak berarti
        // lamaran ini terlihat "baru diurus", dan pemangkas berkas
        // kedaluwarsa — yang menghitung dari sana — ikut terkecoh.
        $pelamar->timestamps = false;
        $pelamar->forceFill([
            'berkas_dibuka_at' => now(),
            'berkas_dibuka_oleh' => auth()->user()?->name,
        ])->saveQuietly();
        $pelamar->timestamps = true;
    }

    /**
     * Lampiran pengajuan cuti/izin — biasanya SURAT DOKTER.
     *
     * Yang boleh membukanya hanya dua pihak: pemiliknya sendiri, dan orang
     * yang memang memutuskan cuti ('approve_cuti'). Atasan tanpa izin itu pun
     * tidak bisa, dan itu disengaja — ini data kesehatan, bukan lampiran biasa.
     *
     * Pemeriksaannya di SINI, bukan di layar: alamat berkas tidak melewati
     * komponen Livewire mana pun, jadi penjagaan di tampilan tidak
     * menyentuhnya sama sekali.
     */
    public function lampiranCuti(PengajuanCuti $pengajuan)
    {
        $u = auth()->user();

        abort_unless(
            $u && ($u->id === $pengajuan->user_id || $u->hasPermission('approve_cuti')),
            403
        );

        $nama = 'lampiran-'.str($pengajuan->jenis)->slug().'-'.$pengajuan->tanggal_mulai?->format('Y-m-d');

        return $this->sajikan(
            $pengajuan->lampiran_path,
            $nama.'.'.pathinfo((string) $pengajuan->lampiran_path, PATHINFO_EXTENSION),
            request()->boolean('unduh'),
        );
    }

    /**
     * Satu berkas lampiran cuti dari tabel lampirannya.
     *
     * Haknya diperiksa lewat PENGAJUANNYA, bukan lewat id lampirannya:
     * menyisipkan id lampiran milik orang lain ke alamat ini akan menyajikan
     * surat dokter yang berbeda meski alamatnya terlihat wajar.
     */
    public function berkasCuti(LampiranCuti $lampiran)
    {
        $u = auth()->user();
        $p = $lampiran->pengajuan;

        abort_unless(
            $p && $u && ($u->id === $p->user_id || $u->hasPermission('approve_cuti')),
            403
        );

        return $this->sajikan($lampiran->jalur, $lampiran->nama_asli, request()->boolean('unduh'));
    }

    /** Lampiran tiket helpdesk (kiriman pelanggan maupun tambahan admin). */
    public function lampiranTiket(CustomerMessageAttachment $lampiran)
    {
        return $this->sajikan($lampiran->path, $lampiran->nama_asli);
    }

    /** Bukti pembayaran pesanan. */
    public function buktiPembayaran(Order $order)
    {
        return $this->sajikan($order->bukti_pembayaran, 'bukti-'.$order->order_number.'.jpg');
    }

    /** Lampiran pengeluaran (nota/faktur) — bisa lebih dari satu. */
    public function lampiranSpending(Spending $spending, int $index = 0)
    {
        $daftar = $spending->gambar_list;

        if (is_string($daftar)) {
            $daftar = json_decode($daftar, true) ?: [];
        }

        $daftar = is_array($daftar) ? array_values($daftar) : [];

        // Kolom lama 'gambar' dipakai bila daftar barunya kosong.
        $path = $daftar[$index] ?? ($index === 0 ? $spending->gambar : null);

        return $this->sajikan($path, 'lampiran-'.$spending->id_transaksi.'.jpg');
    }

    /**
     * Tampilkan berkas apa adanya (inline) agar bisa dipratinjau di admin.
     *
     * Berkas lama masih ada di disk 'public'; keduanya dicoba supaya data
     * yang belum sempat dipindah tetap terbuka bagi admin.
     */
    private function sajikan(?string $path, string $namaUnduh, bool $paksaUnduh = false)
    {
        abort_if(! $path, 404);

        /*
         * Path dari database, tapi tetap diperiksa: kalau suatu saat ada jalur
         * yang bisa menyisipkan '../', Flysystem melempar PathTraversalDetected
         * yang tanpa penanganan muncul sebagai galat 500 beserta jejak kode.
         * Dijadikan 404 biasa supaya tidak membocorkan apa pun.
         */
        try {
            foreach (['local', 'public'] as $disk) {
                if (Storage::disk($disk)->exists($path)) {
                    return $paksaUnduh
                        ? Storage::disk($disk)->download($path, $namaUnduh)
                        : Storage::disk($disk)->response($path, $namaUnduh);
                }
            }
        } catch (\Throwable $e) {
            abort(404);
        }

        abort(404);
    }
}
