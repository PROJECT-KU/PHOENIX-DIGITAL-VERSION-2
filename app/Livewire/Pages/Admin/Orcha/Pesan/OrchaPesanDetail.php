<?php

namespace App\Livewire\Pages\Admin\Orcha\Pesan;

use App\Livewire\Pages\Admin\Orcha\Concerns\MemanggilOrcha;
use Livewire\Component;

/**
 * Satu pesan kontak, lengkap dengan riwayat pengirimnya.
 *
 * Pertanyaan pertama admin saat membuka pesan bukan "apa isinya" — itu sudah
 * terbaca di daftar — melainkan "orang ini siapa": calon pelanggan yang baru
 * bertanya, atau pemesan yang sedang menanyakan pesanannya sendiri. Jawabannya
 * menentukan seluruh nada balasan, dan selama ini dicari sendiri dengan
 * menyalin nomornya ke kolom pencarian di halaman lain.
 */
class OrchaPesanDetail extends Component
{
    use MemanggilOrcha;

    public int $pesanId;

    public array $data = [];

    /**
     * Catatan admin yang sedang diketik.
     *
     * Diisi dari data yang dimuat, KECUALI kalau admin sudah mengetik sesuatu
     * di putaran ini — lihat $catatanDisentuh.
     */
    public string $catatan = '';

    /**
     * Penanda bahwa isi kotak catatan datang dari tangan admin, bukan dari
     * data yang dimuat.
     *
     * Tanpa penanda ini, render() berikutnya (yang terjadi pada SETIAP
     * tekanan tombol lain di halaman ini — tandai dibalas, tangani, apa pun)
     * menimpa kembali apa yang sedang diketik dengan nilai tersimpan. Admin
     * yang menulis tiga kalimat lalu menandai pesannya sudah dibalas
     * kehilangan ketiganya, tanpa satu pun pesan yang menjelaskan.
     */
    public bool $catatanDisentuh = false;

    /** Alasan arsip yang sedang diketik; boleh kosong. */
    public string $alasanArsip = '';

    public function mount(int $id): void
    {
        $this->pesanId = $id;
    }

    public function updatedCatatan(): void
    {
        $this->catatanDisentuh = true;
    }

    /**
     * Membuka pesan berarti membacanya.
     *
     * Ditandai SENDIRI di render(), bukan lewat tombol: kotak masuk yang
     * menuntut dua tindakan untuk satu perbuatan akan meninggalkan pesan
     * "belum dibaca" yang sebenarnya sudah dibaca — dan angka di lonceng ikut
     * berbohong. Selama ini keterangan metode ini MENJANJIKAN hal itu
     * sementara kodenya tidak pernah memanggilnya dari mana pun kecuali
     * tombol; janji dan kenyataannya baru disamakan sekarang.
     *
     * Tanpa popup, dan itu bukan kelalaian: pemberitahuan yang muncul pada
     * setiap pembukaan pesan adalah pemberitahuan yang berhenti dibaca, dan
     * yang ditandai di sini toh sudah terbaca di layar — lencana di kepala
     * halaman langsung berbunyi "Dibaca".
     *
     * Yang mengembalikannya: tandaiBelumDibaca(). Membuka pesan tak sengaja
     * harus bisa dibatalkan, kalau tidak penandaan otomatis ini justru
     * MENGHILANGKAN pekerjaan dari kotak masuk.
     */
    private function bacaOtomatis(): void
    {
        if ($this->data === [] || ($this->data['sudah_dibaca'] ?? false)) {
            return;
        }

        try {
            $this->orcha()->ubah("/pesan/{$this->pesanId}/dibaca", []);

            // Data di tangan ikut diperbarui, supaya lencananya tidak menunggu
            // satu putaran lagi untuk berubah.
            $this->data['sudah_dibaca'] = true;
            $this->data['dibaca_pada'] = now()->toIso8601String();
            $this->data['menganggur'] = false;

            \App\Support\HitunganOrcha::lupakanSemua();
            cache()->forget('orcha.perlu-ditindak');
        } catch (\App\Exceptions\OrchaTidakTerjangkau $e) {
            /*
             | DIAM, dan ini sudah dipertimbangkan.
             |
             | Pesannya tetap terbaca di layar; yang gagal cuma penandanya.
             | Pita merah di atas halaman yang isinya lengkap akan dibaca
             | sebagai "pesan ini tidak bisa ditampilkan", padahal
             | ditampilkan. Dan penandanya dicoba lagi sendiri pada
             | permintaan berikutnya, karena render() memanggilnya tiap kali
             | selama pesannya masih belum dibaca.
             */
            report($e);
        }
    }

    public function tandaiDibaca(): void
    {
        if ($this->data['sudah_dibaca'] ?? false) {
            return;
        }

        $this->kirimPerubahan("/pesan/{$this->pesanId}/dibaca", [], 'Pesan ditandai sudah dibaca.');
    }

    /**
     * Mengembalikan pesan ke kotak masuk.
     *
     * Satu-satunya jalan pulang dari penandaan otomatis di atas. Dipakai saat
     * pesan terbuka tak sengaja — dari tautan lonceng, atau tombol kembali
     * peramban — dan admin belum sempat mengerjakannya.
     */
    public function tandaiBelumDibaca(): void
    {
        $this->kirimPerubahan(
            "/pesan/{$this->pesanId}/dibaca",
            ['batal' => true],
            'Pesan dikembalikan ke kotak masuk sebagai belum dibaca.'
        );
    }

    /**
     * "Sudah dibalas" BUKAN "sudah dibaca".
     *
     * Dua keadaan yang sepanjang ini tertumpuk jadi satu, dan tumpukannya
     * merugikan ke arah yang paling mahal: pesan yang dibuka pagi-pagi untuk
     * dilihat isinya langsung hilang dari daftar "belum dibaca" padahal belum
     * dijawab siapa pun. Yang terlantar jadi tidak terlihat justru karena
     * sudah dibuka.
     */
    public function tandaiDibalas(): void
    {
        $this->kirimPerubahan(
            "/pesan/{$this->pesanId}/dibalas",
            [],
            'Ditandai sudah dibalas. Namanya ikut tercatat.'
        );
    }

    public function tandaiBelumDibalas(): void
    {
        $this->kirimPerubahan(
            "/pesan/{$this->pesanId}/dibalas",
            ['batal' => true],
            'Penanda "sudah dibalas" dilepas.'
        );
    }

    /**
     * Catatan admin: apa yang sudah dikerjakan, apa yang masih ditunggu.
     *
     * Yang ditulis di sini jawaban atas pertanyaan yang selalu muncul pada
     * pesan yang digarap lebih dari sehari — "ini sudah sampai mana" — dan
     * selama belum ada tempatnya, jawabannya hidup di kepala satu orang.
     *
     * Kosong berarti HAPUS, bukan tersimpan kosong: catatan yang dikosongkan
     * dengan sengaja harus benar-benar hilang, bukan menyisakan kartu catatan
     * kosong yang terbaca sebagai "sudah dicatat".
     */
    public function simpanCatatan(): void
    {
        $this->kirimPerubahan(
            "/pesan/{$this->pesanId}/catatan",
            ['catatan' => trim($this->catatan)],
            trim($this->catatan) === '' ? 'Catatan dikosongkan.' : 'Catatan tersimpan.'
        );
    }

    /**
     * Penanggung jawab, supaya dua orang tidak membalas pesan yang sama.
     *
     * Namanya tidak dikirim dari sini: Orcha mengambilnya dari kepala
     * X-Orcha-Admin. Kalau dikirim dari layar, siapa pun yang bisa menyusun
     * muatan Livewire bisa mencatatkan nama orang lain.
     */
    public function tanganiSaya(): void
    {
        $this->kirimPerubahan(
            "/pesan/{$this->pesanId}/tangani",
            [],
            'Pesan ini sekarang atas nama Anda.'
        );
    }

    public function lepasTangani(): void
    {
        $this->kirimPerubahan(
            "/pesan/{$this->pesanId}/tangani",
            ['lepas' => true],
            'Dilepas. Pesan ini kembali tanpa penanggung jawab.'
        );
    }

    /**
     * Arsip, BUKAN hapus.
     *
     * Pesan sampah dan pertanyaan yang sudah tuntas sama-sama tidak perlu
     * lagi muncul di kotak masuk, tetapi keduanya tetap data: yang satu bukti
     * pola kiriman sampah, yang satu riwayat pengirim yang mungkin memesan
     * tahun depan. Tidak ada jalur hapus di sisi Orcha, dan itu disengaja.
     */
    public function arsipkan(): void
    {
        $this->kirimPerubahan(
            "/pesan/{$this->pesanId}/arsip",
            ['alasan' => trim($this->alasanArsip)],
            'Pesan diarsipkan. Masih bisa dipulihkan kapan saja.'
        );

        $this->alasanArsip = '';
    }

    public function pulihkan(): void
    {
        $this->kirimPerubahan(
            "/pesan/{$this->pesanId}/pulihkan",
            [],
            'Pesan dipulihkan ke kotak masuk.'
        );
    }

    /**
     * Balasan WhatsApp yang sudah menyebut pertanyaannya.
     *
     * Pelanggan menulis berhari-hari lalu; balasan yang dibuka dengan "Halo,
     * ada yang bisa dibantu?" memaksanya mengingat sendiri apa yang ia
     * tanyakan. Kutipan singkat pertanyaannya menghemat satu putaran
     * percakapan — dan daftar isian yang mengikuti keperluannya menghemat satu
     * putaran lagi.
     *
     * Kalimatnya disusun di App\Support\BalasanPesanKontak supaya tombol WA
     * di daftar dan di halaman ini benar-benar mengirim pesan yang sama.
     */
    public function pesanWa(): string
    {
        return \App\Support\BalasanPesanKontak::untuk($this->data);
    }

    public function tautanWa(): ?string
    {
        return \App\Support\BalasanPesanKontak::tautan($this->data) ?: null;
    }

    public function render()
    {
        $this->data = $this->muat("/pesan/{$this->pesanId}")['data'] ?? [];

        $this->bacaOtomatis();

        if (! $this->catatanDisentuh) {
            $this->catatan = (string) ($this->data['catatan'] ?? '');
        }

        return view('livewire.pages.admin.orcha.pesan.detail', [
            'pesan' => $this->data,
        ])->layout('livewire.layout.templateindex');
    }
}
