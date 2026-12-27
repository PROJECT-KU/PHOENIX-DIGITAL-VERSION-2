<?php

namespace App\Livewire\Pages\Admin\Orcha\Pembatalan;

use App\Exceptions\OrchaTidakTerjangkau;
use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Satu pengajuan pembatalan, lengkap dengan dasar perhitungannya.
 *
 * Menindaklanjuti pembatalan berarti menjawab tiga hal sekaligus: siapa yang
 * mengajukan, berapa yang sudah ia bayar, dan berapa yang harus dikirim balik.
 * Sebelum halaman ini ketiganya tersebar di tiga tempat — daftar pembatalan,
 * halaman pesanan, dan daftar bukti bayar — dan yang paling sering terlewat
 * adalah bukti yang masih menunggu, padahal justru itu yang mengubah angkanya.
 */
class OrchaPembatalanDetail extends Component
{
    use MemanggilOrcha, WithFileUploads;

    public int $pembatalanId;

    public string $statusBaru = '';

    public string $catatanAdmin = '';

    /**
     * Potongan yang ditetapkan admin, bertitik seperti "500.000".
     *
     * Terisi dari usulan kebijakan saat halaman dibuka, lalu boleh diubah.
     * Sistem tidak tahu segalanya: ada tiket masuk yang sudah dibayarkan ke
     * pihak ketiga dan tidak bisa ditarik, ada pula kelonggaran yang memang
     * layak diberikan. Yang memutuskan tetap manusia — sistem hanya menghemat
     * langkah pertamanya.
     */
    public string $potongan = '';

    /**
     * Transfer pengembaliannya: berapa, kapan, buktinya.
     *
     * Dipisahkan dari $potongan dengan sengaja. Potongan adalah NIAT dan boleh
     * berubah berkali-kali; ketiga medan ini adalah PERISTIWA — uang yang sudah
     * berangkat. Satu tombol yang menyimpan keduanya sekaligus membuat angka
     * transfer ikut tertulis setiap kali admin membetulkan potongannya.
     */
    public string $nominalKembali = '';

    public string $tanggalKembali = '';

    public $buktiKembali = null;

    /** Data pengajuan yang sedang dibuka; diisi ulang tiap kali digambar. */
    public array $data = [];

    public function mount(int $id): void
    {
        $this->pembatalanId = $id;
    }

    public function simpan(): void
    {
        $this->kirimPerubahan(
            "/pembatalan/{$this->pembatalanId}/status",
            [
                'status' => $this->statusBaru,
                'catatan_admin' => $this->catatanAdmin,
                'potongan_ditetapkan' => $this->angka($this->potongan),
            ],
            'Tindak lanjut pembatalan tersimpan di Orcha.'
        );
    }

    /** Rupiah dibaca dan ditulis bertitik, seperti isian denda di sewa. */
    public function updatedPotongan(): void
    {
        $this->potongan = number_format($this->angka($this->potongan), 0, ',', '.');
    }

    public function updatedNominalKembali(): void
    {
        $this->nominalKembali = number_format($this->angka($this->nominalKembali), 0, ',', '.');
    }

    /**
     * Membuang berkas bukti yang sudah terpilih, sebelum tersimpan.
     *
     * BUKAN tindakan merusak dan tidak dikonfirmasi: berkasnya belum sampai
     * ke Orcha, dan satu dialog untuk membatalkan pilihan berkas yang baru
     * saja dipilih membuat admin berhenti membaca dialog berikutnya — yang
     * itu memang menghapus sesuatu.
     *
     * resetValidation ikut: galat "bukti transfer wajib diisi" yang tertinggal
     * di bawah kotak yang sudah dikosongkan menuduh keadaan yang tidak ada.
     */
    public function buangBuktiKembali(): void
    {
        $this->buktiKembali = null;
        $this->resetValidation('buktiKembali');
    }

    /**
     * Mencatat transfer pengembaliannya di Orcha.
     *
     * Berkasnya dikirim bernama 'bukti', bukan 'gambar' bawaan kirim(): yang
     * diunggah di sini sering kwitansi PDF, dan medan bernama "gambar" yang
     * menerima PDF adalah nama yang berbohong kepada orang berikutnya yang
     * membaca endpoint-nya.
     */
    public function catatPengembalian(): void
    {
        /*
         | Divalidasi di sini DAN di Orcha, dan itu bukan pengulangan sia-sia:
         | yang di sini menahan salah ketik sebelum berkasnya terkirim, yang di
         | Orcha menahan muatan yang tidak pernah melewati layar ini sama
         | sekali. Batas "tidak melebihi yang pernah dibayar" sengaja TIDAK
         | ditiru di sini — hanya server yang tahu angkanya dengan pasti, dan
         | menyalinnya ke layar berarti dua sumber kebenaran yang bisa berbeda.
         */
        $this->validate([
            'tanggalKembali' => 'required|date',
            'buktiKembali' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [], [
            'tanggalKembali' => 'tanggal transfer',
            'buktiKembali' => 'bukti transfer',
        ]);

        try {
            $this->orcha()->kirim(
                "/pembatalan/{$this->pembatalanId}/pengembalian",
                [
                    'nominal_dikembalikan' => $this->angka($this->nominalKembali),
                    'dikembalikan_pada' => $this->tanggalKembali,
                ],
                $this->buktiKembali,
                [],
                'bukti',
            );

            \App\Support\HitunganOrcha::lupakanSemua();
            cache()->forget('orcha.perlu-ditindak');

            // Berkasnya dilepas supaya menekan tombolnya dua kali tidak
            // mengunggah lembar yang sama untuk kedua kalinya.
            $this->buktiKembali = null;

            $this->dispatch('order-updated', message: 'Pengembalian dana tercatat.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    /** "1.500.000" -> 1500000. Kosong berarti nol, bukan null. */
    private function angka($nilai): int
    {
        return (int) preg_replace('/\D/', '', (string) $nilai);
    }

    /**
     * Berapa yang kembali menurut angka yang sedang tertulis di layar.
     *
     * Dihitung di sini, bukan menunggu jawaban server, supaya admin melihat
     * akibat ketikannya seketika — angka pengembalian yang baru diketahui
     * setelah disimpan membuat orang menyimpan dua kali untuk memastikan.
     */
    public function kembaliSekarang(): int
    {
        $dibayar = (int) ($this->data['perkiraan']['dibayar'] ?? 0);

        return max(0, $dibayar - min($this->angka($this->potongan), $dibayar));
    }

    /** Angka di layar belum sama dengan yang tersimpan di Orcha. */
    public function belumTersimpan(): bool
    {
        $tersimpan = $this->data['potongan_ditetapkan'] ?? null;
        $usulan = $this->data['perkiraan']['usulan'] ?? null;

        return $this->angka($this->potongan) !== (int) ($tersimpan ?? $usulan ?? 0);
    }

    /**
     * Pesan WhatsApp berisi hasil perhitungan pengembalian.
     *
     * Inilah kalimat yang selama ini diketik ulang tiap kali. Angkanya diambil
     * dari perkiraan yang sama dengan yang tampil di layar, jadi yang dibaca
     * admin dan yang dibaca pelanggan tidak mungkin berbeda.
     *
     * Emojinya ditulis sebagai penanda; peramban yang merakitnya — lihat
     * catatan di partial salin-wa.
     */
    public function pesanWa(): string
    {
        $p = $this->data['perkiraan'] ?? null;
        $nama = $this->data['nama_pemohon'] ?? 'Kak';
        $kode = $this->data['kode_pendaftaran'] ?? '-';
        $rek = $this->data['rekening'] ?? [];
        $status = $this->data['status'] ?? 'diajukan';
        $catatan = trim((string) ($this->data['catatan_admin'] ?? ''));

        /*
         | Angkanya diambil dari perkiraan yang TERSIMPAN, bukan dari isian yang
         | sedang diketik admin. Pelanggan tidak boleh menerima angka yang belum
         | tercatat di mana pun; lencana "belum tersimpan" di layar sudah
         | mengingatkan admin untuk menyimpannya lebih dulu.
         */
        $kembali = (int) ($p['kembali'] ?? 0);

        $pesan = "Halo {$nama} [[E:1F44B]]\n\n";

        // Pengajuan yang ditolak tidak pernah menyebut angka pengembalian.
        // Menyebutnya berarti menjanjikan yang tidak akan datang.
        if ($status === 'ditolak') {
            $pesan .= "Mohon maaf, pengajuan pembatalan Anda untuk pesanan *{$kode}* "
                ."belum dapat kami setujui.\n\n";

            if ($catatan !== '') {
                $pesan .= "[[E:1F4DD]] Keterangan: {$catatan}\n\n";
            }

            return $pesan.'Bila ada yang ingin ditanyakan, silakan balas pesan ini. '
                .'Terima kasih [[E:1F64F]]';
        }

        $pesan .= "Pengajuan pembatalan Anda untuk pesanan *{$kode}* sudah kami periksa.\n\n";

        if ($p) {
            $pesan .= "[[E:1F4C4]] Sudah dibayar: *{$p['dibayar_teks']}*\n"
                ."[[E:2702]] Potongan ({$p['persen']}%): *{$p['potongan_teks']}*\n"
                ."[[E:1F4B0]] Dikembalikan: *{$p['kembali_teks']}*\n\n"
                ."Dasarnya: {$p['batas']}, sesuai Kebijakan Pembatalan & Pengembalian Dana.\n\n";
        }

        /*
         | Rekening hanya disebut bila memang ada yang dikirim.
         |
         | Sebelumnya kalimat "Dana dikirim ke BCA ... mohon dikonfirmasi bila
         | rekeningnya sudah benar" ikut terkirim walau pengembaliannya Rp 0 —
         | pelanggan yang potongannya sebesar seluruh pembayarannya membaca
         | dirinya akan menerima transfer, lalu menunggu uang yang tidak pernah
         | berangkat. Yang datang berikutnya bukan uang, melainkan telepon.
         */
        if ($kembali > 0) {
            if (($rek['bank'] ?? null) && ($rek['nomor'] ?? null)) {
                $pesan .= "Dana dikirim ke {$rek['bank']} {$rek['nomor']} a.n. {$rek['atas_nama']}.\n"
                    ."Mohon dikonfirmasi bila rekeningnya sudah benar.\n\n";
            }
        } elseif ($p) {
            $pesan .= '[[E:2139]] Dengan perhitungan di atas, *tidak ada dana yang dikembalikan* '
                ."untuk pembatalan ini.\n\n";
        }

        // Catatan admin ikut: di situlah alasan yang tidak tertampung angka.
        if ($catatan !== '') {
            $pesan .= "[[E:1F4DD]] Keterangan: {$catatan}\n\n";
        }

        return $pesan.'Terima kasih [[E:1F64F]]';
    }

    public function tautanWa(): ?string
    {
        $tautan = \App\Support\TautanWa::kirim(
            $this->data['whatsapp'] ?? null,
            preg_replace('/\[\[E:[0-9A-F]+\]\] ?/', '', $this->pesanWa()),
        );

        return $tautan ?: null;
    }

    public function render()
    {
        $this->data = $this->muat("/pembatalan/{$this->pembatalanId}")['data'] ?? [];

        // Isian hanya diisikan sekali, saat halaman pertama dibuka. Menimpanya
        // tiap gambar ulang akan membuang ketikan admin yang belum disimpan.
        if ($this->statusBaru === '' && $this->data !== []) {
            $this->statusBaru = $this->data['status'] ?? 'diajukan';
            $this->catatanAdmin = (string) ($this->data['catatan_admin'] ?? '');

            // Terisi dari yang pernah ditetapkan; bila belum pernah, dari usulan
            // kebijakan. Admin melanjutkan, bukan menaksir dari nol.
            $awal = $this->data['potongan_ditetapkan']
                ?? ($this->data['perkiraan']['usulan'] ?? 0);

            $this->potongan = number_format((int) $awal, 0, ',', '.');

            /*
             | Isian transfernya berangkat dari yang SUDAH tercatat kalau ada,
             | dan dari hitungan pengembalian kalau belum. Tanggalnya hari ini,
             | karena transfer dicatat pada hari ia dikirim — bukan dikosongkan
             | dan membuat admin mengetik tanggal hari ini satu per satu.
             */
            $kembali = $this->data['pengembalian'] ?? [];

            $this->nominalKembali = number_format(
                (int) ($kembali['nominal'] ?? ($this->data['perkiraan']['kembali'] ?? 0)),
                0, ',', '.',
            );

            $this->tanggalKembali = (string) ($kembali['pada'] ?? now()->toDateString());
        }

        return view('livewire.pages.admin.orcha.pembatalan.detail', [
            'pembatalan' => $this->data,
            'pilihanStatus' => $this->rujukan('status_pembatalan'),
        ])->layout('livewire.layout.templateindex');
    }
}
