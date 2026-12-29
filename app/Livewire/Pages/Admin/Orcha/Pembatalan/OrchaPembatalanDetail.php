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

    /**
     * Alasan bila yang ditransfer MELAMPAUI tangga di /kebijakan-pengembalian.
     *
     * Kosong pada hampir semua pembatalan, dan medannya memang hanya muncul
     * saat angkanya benar-benar melampaui. Medan yang selalu berdiri di sana
     * akan diisi "sesuai kesepakatan" setiap kali, lalu berhenti berarti pada
     * yang sungguh perlu dibaca.
     */
    public string $alasanLebih = '';

    public $buktiKembali = null;

    /** Data pengajuan yang sedang dibuka; diisi ulang tiap kali digambar. */
    public array $data = [];

    /**
     * Riwayat keputusannya dibuka atas permintaan, bukan ikut tiap gambar.
     *
     * Jejaknya satu permintaan HTTP tersendiri ke Orcha, dan halaman ini sudah
     * memanggil dua. Kartu yang jarang dibuka tidak pantas memperlambat yang
     * selalu dibuka.
     */
    public bool $bukaRiwayat = false;

    private ?array $riwayatMuat = null;

    private ?array $petaNilaiJejak = null;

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
        $aturan = [
            'tanggalKembali' => 'required|date',
            'buktiKembali' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ];

        /*
         | Alasan wajib HANYA saat kebijakannya dilampaui, dan ini salinan
         | pagar yang sudah ada di Orcha — bukan penggantinya. Yang di sini
         | menahan sebelum berkas buktinya terunggah; yang di Orcha menahan
         | muatan yang tidak pernah melewati layar ini. Batasnya sendiri tetap
         | datang dari server, tidak dihitung ulang di sini.
         */
        if ($this->diLuarKebijakan()) {
            $aturan['alasanLebih'] = 'required|string|min:10|max:1000';
        }

        $this->validate($aturan, [
            'alasanLebih.required' => 'Tuliskan kenapa pengembaliannya dilebihkan dari kebijakan.',
            'alasanLebih.min' => 'Tuliskan alasannya sedikit lebih lengkap — minimal 10 huruf.',
        ], [
            'tanggalKembali' => 'tanggal transfer',
            'buktiKembali' => 'bukti transfer',
            'alasanLebih' => 'alasan',
        ]);

        try {
            $this->orcha()->kirim(
                "/pembatalan/{$this->pembatalanId}/pengembalian",
                [
                    'nominal_dikembalikan' => $this->angka($this->nominalKembali),
                    'dikembalikan_pada' => $this->tanggalKembali,

                    // Dikirim hanya saat memang melampaui; Orcha juga
                    // membuangnya kalau ternyata tidak, supaya alasan yang
                    // tertinggal tidak terbaca sebagai pengecualian yang
                    // tidak pernah ada.
                    'alasan_di_luar_kebijakan' => $this->diLuarKebijakan()
                        ? trim($this->alasanLebih)
                        : '',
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
        /*
         | Dasarnya YANG BOLEH KEMBALI, bukan seluruh yang pernah dibayar.
         |
         | Pada pembatalan sebagian keduanya berbeda jauh: bagian peserta yang
         | tetap berangkat tinggal di kami. Memakai 'dibayar' di sini membuat
         | layar menuliskan Rp 5.000.000 sementara kartu di atasnya — yang
         | angkanya dari server — menuliskan Rp 2.000.000, di halaman yang
         | sama, berjarak satu kartu. Angka yang dipakai admin untuk
         | mentransfer adalah yang di bawah.
         |
         | Jatuh kembali ke 'dibayar' bila jalur lamanya yang menjawab:
         | pembatalan penuh memberi angka yang sama persis.
         */
        $pool = (int) ($this->data['perkiraan']['dapat_dikembalikan']
            ?? ($this->data['perkiraan']['dibayar'] ?? 0));

        return max(0, $pool - min($this->angka($this->potongan), $pool));
    }

    /**
     * Yang boleh kembali menurut KEBIJAKAN, dari jawaban Orcha.
     *
     * null berarti tangganya tidak berlaku — pesanan tanpa tanggal mulai,
     * atau Orcha yang belum memasang kunci ini. Di keadaan itu layar tidak
     * menuntut apa pun; Orcha-lah yang memutuskan, dan menebak di sini
     * berarti dua sumber kebenaran yang bisa berbeda.
     */
    public function batasKebijakan(): ?int
    {
        $nilai = $this->data['perkiraan']['kembali_kebijakan'] ?? null;

        return $nilai === null ? null : (int) $nilai;
    }

    /**
     * Angka yang sedang diketik sudah melampaui kebijakan?
     *
     * Dibaca dari isian, bukan dari yang tersimpan: medan alasannya harus
     * muncul SEBELUM admin menekan simpan, bukan sesudah ditolak server.
     * Penolakan yang baru menjelaskan sesudah berkasnya terunggah membuat
     * orang mengulang seluruh pengisian.
     */
    public function diLuarKebijakan(): bool
    {
        $batas = $this->batasKebijakan();

        return $batas !== null && $this->angka($this->nominalKembali) > $batas;
    }

    /**
     * Angka yang akan DITITIPKAN sudah melampaui kebijakan?
     *
     * Jalur titipan tidak memakai isian "yang sudah ditransfer" — ia memakai
     * hasil hitungan potongan di layar. Tanpa pemeriksaan sendiri, menitipkan
     * uang yang melampaui kebijakan ditolak Orcha sementara medan alasannya
     * tidak pernah muncul, dan admin melihat penolakan yang tidak bisa ia
     * penuhi dari layar itu.
     */
    public function titipanDiLuarKebijakan(): bool
    {
        $batas = $this->batasKebijakan();

        return $batas !== null && $this->kembaliSekarang() > $batas;
    }

    /** Medan alasannya digambar bila salah satu jalur melampaui kebijakan. */
    public function perluAlasan(): bool
    {
        return $this->diLuarKebijakan() || $this->titipanDiLuarKebijakan();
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

    /**
     * Menyimpan pengembaliannya sebagai TITIPAN SALDO, bukan transfer.
     *
     * Pilihan yang selama ini ada di dunia nyata tetapi tidak ada di layar:
     * pelanggan yang membatalkan satu trip sering langsung menanyakan trip
     * berikutnya, dan uangnya lebih baik tinggal daripada bolak-balik lewat
     * bank. Tanpa jalur ini admin membuka layar Titipan Saldo, mengetik ulang
     * nama, nomor, kode pesanan, dan nominalnya — empat medan yang semuanya
     * sudah terpampang di layar ini, dan satu saja yang salah ketik membuat
     * titipannya tidak pernah ketemu saat pelanggan menagihnya.
     *
     * TIDAK ikut menaikkan status jadi "Dana Dikirim": tidak ada dana yang
     * dikirim. Yang berpindah cuma tempat uangnya tinggal, dan itu peristiwa
     * yang berbeda — menyatukannya berarti laporan "sudah ditransfer" memuat
     * uang yang sebenarnya masih di kas kami.
     *
     * DIPERBAIKI 27 Des 2026. Sebelumnya tombol ini menembak /saldo, yaitu
     * endpoint pencatatan titipan MANUAL — titipannya lahir, tetapi baris
     * pembatalannya tidak ditandai sama sekali: nominal_dikembalikan tetap
     * null, tanggalnya null, dan tidak ada tautan di antara keduanya. Dua
     * akibatnya nyata. Pembatalan yang sudah beres terbaca SELAMANYA sebagai
     * "belum dikembalikan" dan terus muncul di daftar yang perlu ditindak;
     * dan menekan tombolnya dua kali melahirkan DUA titipan bernilai penuh
     * untuk satu pembatalan — uang yang tidak pernah ada, tercatat sebagai
     * janji kepada pelanggan.
     *
     * Sekarang lewat jalur pengembalian yang sama dengan transfer, dengan
     * cara='saldo'. Orcha yang menautkan keduanya dan menolak yang kedua.
     */
    public function titipkanSaldo(): void
    {
        $nominal = $this->kembaliSekarang();

        if ($nominal < 1000) {
            $this->dispatch('toast-error', message: 'Tidak ada yang bisa dititipkan — '
                .'pengembaliannya Rp '.number_format($nominal, 0, ',', '.').'.');

            return;
        }

        if ($this->titipanDiLuarKebijakan() && mb_strlen(trim($this->alasanLebih)) < 10) {
            // Sama kerasnya dengan jalur transfer: uang yang dititipkan tetap
            // uang yang kami lepas dari kewajiban semula, dan tangganya
            // berlaku sama.
            $this->dispatch('toast-error', message: 'Tuliskan dulu kenapa pengembaliannya '
                .'dilebihkan dari kebijakan — isiannya ada di kartu Pengembalian Dana.');

            return;
        }

        if ($this->belumTersimpan()) {
            // Menitipkan angka yang belum tersimpan berarti titipannya dan
            // pengajuannya menyebut dua jumlah berbeda, dan yang dibaca
            // pelanggan saat menagih adalah yang lebih besar.
            $this->dispatch('toast-error', message: 'Simpan dulu potongannya. '
                .'Angka yang belum tersimpan tidak boleh jadi titipan.');

            return;
        }

        /*
         | Tanggalnya HARI INI, dan itu bukan pilihan sembarangan: hari inilah
         | uangnya berpindah jadi titipan. Tanggal transfer tidak ada untuk
         | diisi — tidak ada transfer yang terjadi.
         */
        try {
            $this->orcha()->kirim("/pembatalan/{$this->pembatalanId}/pengembalian", [
                'nominal_dikembalikan' => $nominal,
                'dikembalikan_pada' => now()->toDateString(),
                'cara' => 'saldo',

                // Jalur ini memakai angka potongan di layar, jadi ia bisa
                // melampaui kebijakan persis seperti jalur transfer — dan
                // kalau alasannya tidak ikut, Orcha menolaknya tanpa ada
                // tempat untuk menuliskannya.
                'alasan_di_luar_kebijakan' => trim($this->alasanLebih),
            ]);

            \App\Support\HitunganOrcha::lupakanSemua();
            cache()->forget('orcha.perlu-ditindak');

            // Datanya dibaca ulang oleh render() berikutnya, jadi kartu
            // pengembalian langsung menampilkan keadaan yang baru.
            $this->dispatch('order-updated',
                message: 'Rp '.number_format($nominal, 0, ',', '.').' dititipkan untuk pelanggan ini.');
        } catch (OrchaTidakTerjangkau $e) {
            $this->dispatch('toast-error', message: $e->getMessage());
        }
    }

    public function togelRiwayat(): void
    {
        $this->bukaRiwayat = ! $this->bukaRiwayat;
    }

    /**
     * Siapa mengubah apa pada pengajuan ini, kapan.
     *
     * Jalurnya sudah lama ada dan dipakai layar pendaftaran, tetapi keputusan
     * pembatalan tidak pernah muncul di sana: jejaknya dicatat dengan kunci
     * yang salah sehingga kolom kodenya NULL, dan pencarian lewat kode pesanan
     * memulangkan nol baris. Betulannya di Orcha; kartu ini yang membuatnya
     * terbaca.
     *
     * @return array<int, array<string, mixed>>
     */
    public function riwayatPembatalan(): array
    {
        if ($this->riwayatMuat !== null) {
            return $this->riwayatMuat;
        }

        $kode = (string) ($this->data['kode_pendaftaran'] ?? '');

        if ($kode === '') {
            return $this->riwayatMuat = [];
        }

        try {
            $hasil = $this->orcha()->ambil('/jejak-audit', ['kode' => $kode, 'per_halaman' => 30]);

            return $this->riwayatMuat = array_values($hasil['data'] ?? []);
        } catch (OrchaTidakTerjangkau) {
            // Dibiarkan kosong TANPA menimpa galat halaman: yang gagal cuma
            // satu kartu tambahan, dan pesan merah di kepala halaman membuat
            // admin menyangka data pembatalannya sendiri bermasalah.
            return $this->riwayatMuat = [];
        }
    }

    /**
     * Rincian satu baris jejak, berlabel — bukan ekor kalimat mentah.
     *
     * Perakitnya satu dengan daftar Jejak Audit dan kartu riwayat di layar
     * pendaftaran (OrchaRincianJejak). Layar yang menyusun sendiri hal yang
     * sama sudah dua kali menghasilkan cacat yang persis sama di repo ini.
     *
     * @return array<int, array{label: string, nilai: string, warna: string}>
     */
    public function rincianJejak(?string $keterangan): array
    {
        $this->petaNilaiJejak ??= \App\Support\OrchaRincianJejak::peta(
            fn (string $nama) => $this->rujukan($nama),
        );

        return \App\Support\OrchaRincianJejak::pecah($keterangan, $this->petaNilaiJejak);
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

            /*
             | Alasan yang pernah tersimpan ikut terbaca di medannya.
             |
             | Tanpa ini admin yang membetulkan satu hal kecil — tanggalnya
             | salah ketik — harus mengarang ulang alasan yang sudah pernah
             | ia tulis, dan yang diketik buru-buru untuk kedua kalinya
             | hampir selalu lebih pendek daripada yang pertama.
             */
            $this->alasanLebih = (string) ($this->data['alasan_di_luar_kebijakan'] ?? '');
        }

        return view('livewire.pages.admin.orcha.pembatalan.detail', [
            'pembatalan' => $this->data,
            'pilihanStatus' => $this->rujukan('status_pembatalan'),
        ])->layout('livewire.layout.templateindex');
    }
}
