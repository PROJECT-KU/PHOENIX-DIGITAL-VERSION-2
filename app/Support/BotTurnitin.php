<?php

namespace App\Support;

use App\Actions\Jasa\SelesaikanPesananJasa;
use App\Mail\JasaHasilMail;
use App\Models\OrderUpload;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Bot Turnitin — pengecekan plagiasi dikerjakan skrip Tampermonkey di Chrome
 * admin (public/bot/phoenix-turnitin.user.js) lewat submitin.id, dibayar dengan
 * paket submitin (atau saldo bila paketnya habis).
 *
 * Kenapa di Chrome admin, bukan di server: hosting mematikan proc_open jadi
 * peramban tidak bisa dijalankan di sana, dan VPS / komputer yang menyala terus
 * belum tersedia. Skripnya yang AKTIF bertanya ke Phoenix, jadi Phoenix cukup
 * menyediakan antrean lewat API bertoken.
 *
 * Alurnya (bot_status):
 *   NULL ─ambilTugas()→ diambil ─tandaiTerkirim(kode)→ menunggu_hasil
 *        ─simpanHasil(kode, pdf)→ selesai | perlu_dilengkapi
 *   diambil / menunggu_hasil ─gagal()→ gagal  (masuk kartu dashboard)
 *
 * Tiga pengaman supaya laporan TIDAK tertukar ke pesanan lain:
 *   1. Hanya SATU tugas aktif pada satu waktu (ambilTugas mengembalikan tugas
 *      yang sedang berjalan, bukan tugas baru).
 *   2. Berkas yang diunggah ke submitin diberi penanda unik per unggahan
 *      (namaBerkas); skrip memastikan penanda itu terlihat di halaman status.
 *   3. Hasil hanya diterima bila kode order submitin yang dikirim SAMA dengan
 *      kode yang tercatat untuk unggahan ini saat terkirim.
 */
class BotTurnitin
{
    public const DIAMBIL = 'diambil';

    public const MENUNGGU_HASIL = 'menunggu_hasil';

    public const SELESAI = 'selesai';

    public const GAGAL = 'gagal';

    /**
     * Percobaan ulang otomatis — hanya untuk kegagalan SEBELUM berkas terkirim
     * ke penyedia, jadi satu pesanan tidak pernah dibayar dua kali. Kegagalan
     * sesudah terkirim, dan yang ditandai butuh admin, tetap menunggu tombol.
     */
    public const MAKS_PERCOBAAN = 2;

    public const JEDA_COBA_LAGI_MENIT = 10;

    public const PERLU_DILENGKAPI = 'perlu_dilengkapi';

    public const MANUAL = 'manual';

    /** Tanpa kabar dari bot selama ini, tugas aktif dianggap macet. */
    public const MACET_MENIT = 15;

    /** Detak lebih tua dari ini = bot dianggap tidak aktif (tab tertutup). */
    public const AKTIF_MENIT = 3;

    /**
     * Sudah selama ini menunggu tangan admin = TERBENGKALAI.
     *
     * Bot berhenti dan melempar pekerjaannya ke admin dalam hitungan menit,
     * tetapi tidak ada apa pun yang memaksa admin menengok panel. Pengecekan
     * yang gagal pada Jumat sore bisa mengendap sampai Senin tanpa satu pun
     * tanda — pelanggannya menunggu selama itu tanpa kabar. Ambang ini yang
     * mengubahnya dari "ada di daftar" menjadi "diteriakkan".
     */
    public const TERBENGKALAI_JAM = 24;

    private const KUNCI_TOKEN = 'bot_turnitin_token_hash';

    private const KUNCI_JEDA = 'bot_turnitin_dijeda';

    private const KUNCI_DETAK = 'bot_turnitin_detak_at';

    private const KUNCI_KUOTA = 'bot_turnitin_kuota_habis';

    private const KUNCI_MASALAH = 'bot_turnitin_masalah';

    private const KUNCI_LANGKAH_MATI = 'bot_turnitin_langkah_mati';

    private static ?bool $skemaSiap = null;

    /**
     * Kolom bot sudah ada di database?
     *
     * Deploy Phoenix menjalankan SQL secara manual SESUDAH kode terambil. Kode
     * yang langsung memakai kolom baru membuat halaman galat pada jeda itu
     * (pernah terjadi: kolom product_reviews.jenis, 11 Sep 2026). Semua titik
     * yang menyentuh kolom bot memeriksa ini lebih dulu — terutama halaman
     * unggah customer, yang tidak boleh ikut rusak karena fitur admin.
     */
    public static function skemaSiap(): bool
    {
        return self::$skemaSiap ??= Schema::hasColumn('order_uploads', 'bot_status');
    }

    /** Dipakai uji: kosongkan hafalan, atau paksa keadaan "kolom belum ada". */
    public static function lupakanSkema(?bool $paksa = null): void
    {
        self::$skemaSiap = $paksa;
    }

    /* ------------------------------------------------------------------
     | Token, jeda, detak, kuota
     * ------------------------------------------------------------------ */

    /** Buat token baru (menggantikan yang lama). Nilai polos hanya dikembalikan sekali. */
    public static function buatToken(): string
    {
        $token = 'pdbot_'.Str::random(40);
        Setting::set(self::KUNCI_TOKEN, hash('sha256', $token));

        return $token;
    }

    public static function sudahDipasang(): bool
    {
        return (bool) Setting::get(self::KUNCI_TOKEN);
    }

    public static function tokenCocok(?string $token): bool
    {
        $simpan = Setting::get(self::KUNCI_TOKEN);

        return $simpan && $token && hash_equals($simpan, hash('sha256', $token));
    }

    public static function dijeda(): bool
    {
        return Setting::get(self::KUNCI_JEDA) === '1';
    }

    public static function setJeda(bool $jeda): void
    {
        Setting::set(self::KUNCI_JEDA, $jeda ? '1' : '0');
    }

    /** @param  string|null  $masalah  mis. "Belum login di submitin.id" — NULL bila tidak ada */
    public static function catatDetak(?string $masalah = null): void
    {
        Setting::set(self::KUNCI_DETAK, now()->toIso8601String());
        Setting::set(self::KUNCI_MASALAH, $masalah ? Str::limit($masalah, 300) : '');
    }

    public static function detakTerakhir(): ?Carbon
    {
        $nilai = Setting::get(self::KUNCI_DETAK);

        return $nilai ? Carbon::parse($nilai) : null;
    }

    public static function botAktif(): bool
    {
        $detak = self::detakTerakhir();

        return $detak && $detak->gt(now()->subMinutes(self::AKTIF_MENIT));
    }

    public static function masalahBot(): ?string
    {
        return Setting::get(self::KUNCI_MASALAH) ?: null;
    }

    /** Kode dari penyedia cadangan (huruf besar-kecilnya berarti). */
    public static function kodeCekplagiat(string $kode): bool
    {
        return str_starts_with(strtoupper($kode), 'CP-');
    }

    /** Kode yang dikenali: submitin (SC-…) atau cekplagiat (CP-…). */
    public static function kodeDikenali(string $kode): bool
    {
        return (bool) preg_match('/^SC-[A-Z0-9]{6,32}$/', $kode)
            || (bool) preg_match('/^CP-[A-Za-z0-9_-]{6,40}$/', $kode);
    }

    /** @return array{pesan: string, at: string}|null */
    public static function kuotaHabis(): ?array
    {
        $nilai = Setting::get(self::KUNCI_KUOTA);
        $data = $nilai ? json_decode($nilai, true) : null;

        return is_array($data) && ! empty($data['at']) ? $data : null;
    }

    public static function tandaiKuotaHabis(string $pesan): void
    {
        Setting::set(self::KUNCI_KUOTA, json_encode([
            'pesan' => Str::limit($pesan, 300),
            'at' => now()->toIso8601String(),
        ]));
    }

    /** Admin sudah mengisi ulang paket — bot boleh mengambil tugas lagi. */
    public static function kuotaSudahDiisi(): void
    {
        Setting::set(self::KUNCI_KUOTA, '');
    }

    /* ------------------------------------------------------------------
     | Semua langkah pengecekan mati
     * ------------------------------------------------------------------ */

    /**
     * Laporan "semua langkah mati" basi setelah ini.
     *
     * Lebih panjang daripada selang bot memeriksa penyedianya saat menganggur
     * (10 menit), jadi kartunya tidak berkedip-kedip di antara dua laporan.
     * Kalau botnya sendiri yang mati, kartunya menghilang sesudah ini dan
     * digantikan lampu "Tidak aktif" — alarm yang memang lebih tepat.
     */
    public const LANGKAH_MATI_MENIT = 30;

    /**
     * Bot melapor TIDAK ADA satu pun langkah pengecekan yang bisa dipakai.
     *
     * Tidak memakai tanda kuota habis: tanda itu LENGKET sampai admin
     * menekan tombolnya, jadi bot akan tetap diam walau penyedianya sudah pulih
     * sepuluh menit kemudian. Keadaan ini sebaliknya — ia harus hilang sendiri
     * begitu salah satu langkah hidup lagi, karena tidak ada yang perlu
     * dikerjakan admin selain menunggu (atau mengganti urutan).
     *
     * @param  string  $rincian  sebab per langkah, mis. "Turnitin V1: 503; cekplagiat.id: koin 4"
     */
    public static function catatSemuaMati(string $rincian): void
    {
        Setting::set(self::KUNCI_LANGKAH_MATI, json_encode([
            'rincian' => Str::limit($rincian, 500),
            'at' => now()->toIso8601String(),
        ]));
    }

    public static function bersihkanSemuaMati(): void
    {
        Setting::set(self::KUNCI_LANGKAH_MATI, '');
    }

    /** @return array{rincian: string, at: string}|null NULL bila tidak ada, atau laporannya sudah basi */
    public static function semuaMati(): ?array
    {
        $nilai = Setting::get(self::KUNCI_LANGKAH_MATI);
        $data = $nilai ? json_decode($nilai, true) : null;

        if (! is_array($data) || empty($data['at'])) {
            return null;
        }

        return Carbon::parse($data['at'])->gt(now()->subMinutes(self::LANGKAH_MATI_MENIT))
            ? $data
            : null;
    }

    /* ------------------------------------------------------------------
     | Antrean
     * ------------------------------------------------------------------ */

    /**
     * Tugas untuk bot: yang sedang berjalan (dilanjutkan), atau yang tertua
     * dalam antrean. NULL bila dijeda, kuota habis, atau antrean kosong.
     */
    public static function ambilTugas(): ?OrderUpload
    {
        if (self::dijeda() || self::kuotaHabis()) {
            return null;
        }

        return DB::transaction(function () {
            $berjalan = OrderUpload::whereIn('bot_status', [self::DIAMBIL, self::MENUNGGU_HASIL])
                ->where('status', 'diproses')
                ->orderBy('bot_diambil_at')
                ->lockForUpdate()
                ->first();

            if ($berjalan) {
                return $berjalan;
            }

            $calon = OrderUpload::query()
                ->where('jenis', 'plagiasi')
                ->where('status', 'menunggu')
                ->whereNotNull('path')
                ->where(function ($q) {
                    // Belum pernah disentuh bot …
                    $q->whereNull('bot_status')
                        // … atau gagal sebelum berkasnya terkirim, masih di bawah
                        // batas percobaan, sudah melewati jeda, dan bukan jenis
                        // kegagalan yang butuh admin.
                        ->orWhere(fn ($r) => $r
                            ->where('bot_status', self::GAGAL)
                            ->whereNull('bot_kode')
                            ->where('bot_tunggu_admin', false)
                            ->where('bot_percobaan', '<', self::MAKS_PERCOBAAN)
                            ->where('bot_diperbarui_at', '<=', now()->subMinutes(self::JEDA_COBA_LAGI_MENIT)));
                })
                ->whereHas('order', fn ($q) => $q->whereIn('status', ['paid', 'processing', 'completed']))
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();

            if (! $calon) {
                return null;
            }

            $calon->update([
                'status' => 'diproses',
                'diproses_at' => now(),
                'dikerjakan_oleh' => 'bot',
                'bot_status' => self::DIAMBIL,
                'bot_kode' => null,
                'bot_pesan' => null,
                'bot_percobaan' => (int) $calon->bot_percobaan + 1,
                'bot_diambil_at' => now(),
                'bot_diperbarui_at' => now(),
            ]);

            return $calon;
        });
    }

    /**
     * Nama berkas yang diunggah ke submitin.
     *
     * Nama asli customer TIDAK dipakai: sering memuat nama orangnya ("Skripsi
     * Budi Santoso.docx") dan akan tampil di riwayat akun submitin. Sebagai
     * gantinya penanda unik unggahan + nomor pesanan, yang juga dipakai skrip
     * untuk memastikan halaman status yang dibacanya milik unggahan ini.
     */
    public static function penanda(OrderUpload $up): string
    {
        return 'PD-'.strtoupper(substr(str_replace('-', '', $up->id), 0, 8));
    }

    public static function namaBerkas(OrderUpload $up): string
    {
        $ext = strtolower(pathinfo((string) $up->path, PATHINFO_EXTENSION)) ?: 'pdf';

        return self::penanda($up).'-'.$up->order->order_number.'.'.$ext;
    }

    /** Data yang dikirim ke skrip. Tidak memuat nama, HP, maupun email customer. */
    public static function dataTugas(OrderUpload $up): array
    {
        return [
            'id' => $up->id,
            'order_number' => $up->order->order_number,
            'penanda' => self::penanda($up),
            'nama_berkas' => self::namaBerkas($up),
            'judul' => self::penanda($up).' '.$up->order->order_number,
            'bot_status' => $up->bot_status,
            'bot_kode' => $up->bot_kode,
            'filter' => self::filter($up),
            // Rantai pengecekan yang berlaku SAAT tugas ini diambil. Dikirim
            // bersama tugasnya, bukan dibaca dari .env VPS, supaya admin bisa
            // mengubah urutannya dari dasbor tanpa menyentuh server bot.
            'urutan' => SetelanUrutanBot::urutan(),
        ];
    }

    /**
     * Setelan customer diterjemahkan ke kolom form submitin.id
     * (excl_biblio, excl_quotes, excl_source + tipe/nilai, excl_match + kata).
     */
    public static function filter(OrderUpload $up): array
    {
        $sumber = null;
        if ($up->exclude_sumber_kecil && preg_match('/(\d+)\s*(%|kata)?/i', (string) $up->ambang_sumber_kecil, $m)) {
            $sumber = [
                'tipe' => (isset($m[2]) && strtolower($m[2]) === 'kata') ? 'words' : 'percent',
                'nilai' => max(1, (int) $m[1]),
            ];
        }

        return [
            'excl_biblio' => (bool) $up->exclude_bibliografi,
            'excl_quotes' => (bool) $up->exclude_kutipan,
            'excl_source' => $sumber,
            'excl_match' => $up->exclude_kecocokan_kecil && $up->ambang_kecocokan_kecil
                ? ['kata' => max(1, (int) $up->ambang_kecocokan_kecil)]
                : null,
        ];
    }

    /**
     * Bot melaporkan berkas sudah terkirim dan penyedia memberi kode order.
     *
     * Dua bentuk kode, karena penyedianya dua:
     *   - `SC-XXXXXX…`  submitin.id — huruf besar semua, jadi boleh diseragamkan.
     *   - `CP-<id>`     cekplagiat.id — id dokumennya BESAR-kecil berpengaruh
     *                   (alamatnya /d/<id>), jadi huruf aslinya dipertahankan.
     *                   Menyeragamkannya membuat halaman hasilnya tidak bisa
     *                   dibuka lagi.
     */
    public static function tandaiTerkirim(OrderUpload $up, string $kode): void
    {
        $kode = trim($kode);
        $kode = self::kodeCekplagiat($kode) ? $kode : strtoupper($kode);

        if (! self::kodeDikenali($kode)) {
            throw new BotTurnitinDitolak('Kode order penyedia tidak dikenali: '.$kode);
        }

        DB::transaction(function () use ($up, $kode) {
            $up = OrderUpload::whereKey($up->id)->lockForUpdate()->firstOrFail();

            // Dikirim ulang dengan kode yang sama (mis. koneksi putus) — aman.
            if ($up->bot_status === self::MENUNGGU_HASIL && $up->bot_kode === $kode) {
                return;
            }

            if ($up->bot_status !== self::DIAMBIL || $up->status !== 'diproses') {
                throw new BotTurnitinDitolak('Unggahan ini tidak sedang menunggu dikirim oleh bot.');
            }

            // Satu kode penyedia hanya boleh milik SATU unggahan.
            if (OrderUpload::where('bot_kode', $kode)->whereKeyNot($up->id)->exists()) {
                throw new BotTurnitinDitolak('Kode '.$kode.' sudah tercatat untuk unggahan lain.');
            }

            $up->update([
                'bot_status' => self::MENUNGGU_HASIL,
                'bot_kode' => $kode,
                // Kodenya sendiri sudah menyebut penyedianya (SC- / CP-).
                'bot_penyedia' => self::kodeCekplagiat($kode) ? 'cekplagiat.id' : 'submitin.id',
                'bot_diperbarui_at' => now(),
            ]);
        });
    }

    /** Bot masih menunggu hasil — supaya tidak dianggap macet. */
    public static function masihMenunggu(OrderUpload $up, ?string $penyedia = null): void
    {
        if (! in_array($up->bot_status, [self::DIAMBIL, self::MENUNGGU_HASIL], true)) {
            return;
        }

        $up->update(array_merge(
            ['bot_diperbarui_at' => now()],
            // Penyedia hanya ditimpa bila bot menyebutnya; detak tanpa
            // keterangan tidak boleh menghapus yang sudah tercatat.
            $penyedia ? ['bot_penyedia' => Str::limit($penyedia, 30, '')] : [],
        ));
    }

    /**
     * Alamat halaman pesanan di penyedia yang bersangkutan.
     *
     * Kode cekplagiat dipakai apa adanya sesudah awalan "CP-" dibuang; id-nya
     * bisa diawali tanda hubung (`-IJ5abw…`) dan peka huruf besar-kecil.
     */
    public static function tautanKode(OrderUpload $up): ?string
    {
        if (! $up->bot_kode) {
            return null;
        }

        return self::kodeCekplagiat($up->bot_kode)
            ? 'https://www.cekplagiat.id/d/'.substr($up->bot_kode, 3)
            : 'https://submitin.id/status?order='.urlencode($up->bot_kode);
    }

    /** "Kode submitin" / "Kode cekplagiat" — ikut penyedia yang mengerjakan. */
    public static function labelKode(OrderUpload $up): string
    {
        return 'Kode '.str_replace('.id', '', self::penyedia($up));
    }

    /** Penyedia yang mengerjakan unggahan ini — untuk kalimat di kartu dasbor. */
    public static function penyedia(OrderUpload $up): string
    {
        if ($up->bot_penyedia) {
            return $up->bot_penyedia;
        }

        // Sebelum kolomnya terisi, kodenya sudah cukup memberi tahu.
        return self::kodeCekplagiat((string) $up->bot_kode) ? 'cekplagiat.id' : 'submitin.id';
    }

    /**
     * Simpan laporan dari submitin untuk unggahan ini.
     *
     * @return string 'selesai' | 'perlu_dilengkapi'
     */
    public static function simpanHasil(OrderUpload $up, string $kode, UploadedFile $pdf, ?int $persenHalaman = null, ?string $catatan = null): string
    {
        $kode = trim($kode);
        $kode = self::kodeCekplagiat($kode) ? $kode : strtoupper($kode);

        $kepala = (string) @file_get_contents($pdf->getRealPath(), false, null, 0, 5);
        if ($kepala !== '%PDF-') {
            throw new BotTurnitinDitolak('Berkas yang dikirim bukan PDF.');
        }

        $hasil = DB::transaction(function () use ($up, $kode, $pdf, $persenHalaman, $catatan) {
            $up = OrderUpload::whereKey($up->id)->lockForUpdate()->firstOrFail();

            if ($up->bot_status !== self::MENUNGGU_HASIL || $up->status !== 'diproses') {
                throw new BotTurnitinDitolak('Unggahan ini tidak sedang menunggu hasil dari bot (mungkin sudah dikerjakan admin).');
            }

            if (! $up->bot_kode || ! hash_equals($up->bot_kode, $kode)) {
                throw new BotTurnitinDitolak('Kode order submitin tidak cocok dengan unggahan ini. Hasil TIDAK disimpan.');
            }

            $order = $up->order()->with(['customer', 'items.product', 'uploads'])->firstOrFail();
            $folder = 'order-uploads/'.$order->id.'/hasil';

            if ($up->hasil_path && Storage::disk('local')->exists($up->hasil_path)) {
                Storage::disk('local')->delete($up->hasil_path);
            }

            $path = $pdf->store($folder, 'local');
            $persen = PlagiarismReader::persenDariPdf(Storage::disk('local')->path($path)) ?? $persenHalaman;

            $up->fill([
                'hasil_path' => $path,
                'hasil_nama' => 'Hasil Turnitin '.$order->order_number.'.pdf',
                'hasil_ukuran' => $pdf->getSize(),
                'hasil_mime' => 'application/pdf',
                'persentase' => is_null($persen) ? null : max(0, min(100, (int) $persen)),
                'dikerjakan_oleh' => 'bot',
                'bot_diperbarui_at' => now(),
            ]);

            // Pesanan yang juga menuntut hasil lain pada unggahan ini (mis.
            // add-on Cek AI) TIDAK ditandai selesai: pelanggan jangan menerima
            // separuh hasil. Admin melengkapinya dari kartu dashboard.
            $kurang = HasilPengecekan::yangKurang($order, $up);

            if ($kurang) {
                $up->bot_status = self::PERLU_DILENGKAPI;
                $up->bot_pesan = trim(($catatan ? $catatan.' ' : '')
                    .'Hasil plagiasi sudah diunggah bot. Masih kurang: '.implode(', ', $kurang).'.');
                $up->save();

                return [self::PERLU_DILENGKAPI, $order, $up];
            }

            $up->status = 'selesai';
            $up->selesai_at = now();
            $up->bot_status = self::SELESAI;
            // Selesai, tapi catatan penyesuaian (kalau ada) tetap disimpan.
            $up->bot_pesan = $catatan ? Str::limit($catatan, 300) : null;
            $up->save();

            return [self::SELESAI, $order, $up];
        });

        [$status, $order, $up] = $hasil;

        if ($status === self::SELESAI) {
            self::kirimEmailHasil($order, $up);

            $order->load('uploads');
            if ($order->jasaTuntas()) {
                app(SelesaikanPesananJasa::class)->execute($order);
            }
        }

        return $status;
    }

    /**
     * Bot gagal mengerjakan. Unggahan yang BELUM terkirim ke submitin
     * dikembalikan ke antrean admin; yang sudah terkirim tetap 'diproses'
     * (laporannya mungkin masih keluar di submitin — kodenya disimpan).
     */
    /**
     * Kembalikan unggahan ke antrean tanpa dihitung gagal.
     *
     * Dipakai saat halangannya BUKAN pada dokumennya — mis. koin penyedia
     * cadangan habis. Begitu admin mengisi koin, bot mengambilnya lagi sendiri
     * tanpa perlu menekan "Coba Lagi pakai Bot", dan jatah percobaan otomatis
     * dikembalikan karena percobaan tadi memang belum sempat berjalan.
     */
    public static function kembalikanKeAntrean(OrderUpload $up, string $alasan): void
    {
        DB::transaction(function () use ($up) {
            $up = OrderUpload::whereKey($up->id)->lockForUpdate()->firstOrFail();

            // Sesudah berkasnya terkirim, mengembalikannya ke antrean berarti
            // membayar dua kali — itu tidak pernah boleh.
            if ($up->bot_status !== self::DIAMBIL || $up->bot_kode) {
                return;
            }

            $up->update([
                'status' => 'menunggu',
                'diproses_at' => null,
                'dikerjakan_oleh' => null,
                'bot_status' => null,
                'bot_pesan' => null,
                'bot_percobaan' => 0,
                'bot_tunggu_admin' => false,
                'bot_diambil_at' => null,
                'bot_diperbarui_at' => now(),
            ]);
        });

        // Alasannya tetap terlihat di panel bot & peringatan Telegram.
        self::catatDetak($alasan);
    }

    public static function gagal(OrderUpload $up, string $pesan, bool $kuotaHabis = false, bool $tungguAdmin = false): void
    {
        DB::transaction(function () use ($up, $pesan, $kuotaHabis, $tungguAdmin) {
            $up = OrderUpload::whereKey($up->id)->lockForUpdate()->firstOrFail();

            if (! in_array($up->bot_status, [self::DIAMBIL, self::MENUNGGU_HASIL], true)) {
                return;
            }

            $belumTerkirim = $up->bot_status === self::DIAMBIL;

            if ($kuotaHabis && $belumTerkirim) {
                // Bukan salah unggahannya: kembalikan ke antrean apa adanya,
                // bot mengambilnya lagi begitu admin mengisi ulang paket.
                $up->update([
                    'status' => 'menunggu',
                    'diproses_at' => null,
                    'dikerjakan_oleh' => null,
                    'bot_status' => null,
                    'bot_pesan' => null,
                    'bot_diambil_at' => null,
                    'bot_diperbarui_at' => null,
                ]);

                return;
            }

            $up->update(array_merge([
                'bot_status' => self::GAGAL,
                'bot_pesan' => Str::limit($pesan, 480),
                'bot_tunggu_admin' => $tungguAdmin,
                'bot_diperbarui_at' => now(),
            ], $belumTerkirim ? [
                'status' => 'menunggu',
                'diproses_at' => null,
                'dikerjakan_oleh' => null,
            ] : []));
        });

        if ($kuotaHabis) {
            self::tandaiKuotaHabis($pesan);
        }
    }

    /* ------------------------------------------------------------------
     | Dashboard admin
     * ------------------------------------------------------------------ */

    /** Unggahan yang perlu tangan admin: gagal, perlu dilengkapi, atau macet. */
    public static function perluAdmin(): Collection
    {
        $batasMacet = now()->subMinutes(self::MACET_MENIT);

        return OrderUpload::with('order')
            ->whereIn('status', ['menunggu', 'diproses'])
            ->where(function ($q) use ($batasMacet) {
                $q->whereIn('bot_status', [self::GAGAL, self::PERLU_DILENGKAPI])
                    ->orWhere(fn ($q) => $q->whereIn('bot_status', [self::DIAMBIL, self::MENUNGGU_HASIL])
                        ->where('bot_diperbarui_at', '<', $batasMacet));
            })
            ->orderBy('bot_diperbarui_at')
            ->get();
    }

    /**
     * Sejak kapan pengecekan ini menunggu tangan admin.
     *
     * bot_diperbarui_at adalah saat bot terakhir melapor — untuk pekerjaan
     * yang gagal, itulah saat ia berhenti. Dua cadangan di belakangnya untuk
     * baris lama yang kolom botnya masih kosong.
     */
    public static function menungguSejak(OrderUpload $up): ?Carbon
    {
        return $up->bot_diperbarui_at ?? $up->bot_diambil_at ?? $up->created_at;
    }

    /** Sudah berapa jam menunggu admin (null bila tak diketahui). */
    public static function lamaMenungguJam(OrderUpload $up): ?float
    {
        $sejak = self::menungguSejak($up);

        return $sejak ? $sejak->diffInMinutes(now()) / 60 : null;
    }

    /** Pengecekan yang menunggu admin LEBIH dari ambang terbengkalai. */
    public static function terbengkalai(?Collection $perluAdmin = null): Collection
    {
        $batas = now()->subHours(self::TERBENGKALAI_JAM);

        return ($perluAdmin ?? self::perluAdmin())
            ->filter(fn (OrderUpload $up) => optional(self::menungguSejak($up))->lt($batas))
            ->values();
    }

    /** Pengecekan yang SEDANG dikerjakan bot (belum dianggap macet). */
    public static function sedangDikerjakan(): Collection
    {
        return OrderUpload::with('order')
            ->whereIn('bot_status', [self::DIAMBIL, self::MENUNGGU_HASIL])
            ->where('status', 'diproses')
            ->orderBy('bot_diambil_at')
            ->get()
            ->reject(fn ($up) => self::macet($up))
            ->values();
    }

    /** Berapa pengecekan yang dituntaskan bot hari ini. */
    public static function selesaiHariIni(): int
    {
        return OrderUpload::whereIn('bot_status', [self::SELESAI, self::PERLU_DILENGKAPI])
            ->whereDate('bot_diperbarui_at', today())
            ->count();
    }

    /** Pengecekan yang baru saja dituntaskan bot (untuk kartu pantau). */
    public static function selesaiTerbaru(int $batas = 5): Collection
    {
        return OrderUpload::with('order')
            ->where('dikerjakan_oleh', 'bot')
            ->whereIn('bot_status', [self::SELESAI])
            ->whereDate('bot_diperbarui_at', today())
            ->orderByDesc('bot_diperbarui_at')
            ->limit($batas)
            ->get();
    }

    public static function macet(OrderUpload $up): bool
    {
        return in_array($up->bot_status, [self::DIAMBIL, self::MENUNGGU_HASIL], true)
            && $up->bot_diperbarui_at
            && $up->bot_diperbarui_at->lt(now()->subMinutes(self::MACET_MENIT));
    }

    /**
     * Keterangan "siapa yang mengerjakan" untuk kartu dokumen di detail pesanan.
     *
     * Satu tempat untuk semua keadaan, supaya admin yang membuka pesanan
     * langsung tahu: dokumen ini urusan bot (jangan disentuh), urusan admin,
     * atau bot butuh bantuan. Sebelumnya dokumen yang dikerjakan admin tidak
     * diberi tanda sama sekali, dan tombol "Unggah Hasil" tetap mencolok saat
     * bot sedang bekerja — mengundang admin mengerjakan dua kali.
     *
     * nada: biru | hijau | kuning | merah | abu
     * aksi: daftar tombol bot yang pantas untuk keadaan ini (ambil_alih, coba_lagi)
     *
     * @return array{pelaku: string, nada: string, ikon: string, judul: string, ket: ?string, aksi: string[], bot_bekerja: bool, antre_bot: bool}|null
     */
    public static function pengerja(OrderUpload $up): ?array
    {
        if ($up->status === 'dibatalkan') {
            return null;
        }

        $jadi = fn (string $pelaku, string $nada, string $ikon, string $judul, ?string $ket = null, array $aksi = [], bool $botBekerja = false, bool $antreBot = false) => [
            'pelaku' => $pelaku, 'nada' => $nada, 'ikon' => $ikon, 'judul' => $judul, 'ket' => $ket,
            'aksi' => $aksi, 'bot_bekerja' => $botBekerja, 'antre_bot' => $antreBot,
        ];
        $jam = fn (?Carbon $t) => $t ? $t->locale('id')->translatedFormat('d M Y, H:i') : null;

        if ($up->status === 'selesai') {
            if ($up->dikerjakan_oleh !== 'bot') {
                return $jadi('admin', 'abu', 'bi-person-check', 'Selesai dikerjakan admin', $jam($up->selesai_at));
            }

            // Catatan penyesuaian (mis. saringan berangka yang diganti sakelar
            // cekplagiat) ikut tampil: hasilnya benar, tapi setelannya tidak
            // persis yang dipesan dan admin berhak tahu.
            return $jadi('bot', 'hijau', 'bi-robot', 'Selesai dikerjakan bot',
                trim($jam($up->selesai_at).($up->bot_pesan ? ' · '.$up->bot_pesan : '')));
        }

        $belumTerkirim = ! $up->bot_kode;

        if (self::macet($up)) {
            return $jadi('bot', 'kuning', 'bi-hourglass-split', 'Bot tidak memberi kabar',
                'Sudah lebih dari '.self::MACET_MENIT.' menit. Periksa tab Chrome bot, atau ambil alih dan kerjakan manual.',
                $belumTerkirim ? ['coba_lagi', 'ambil_alih'] : ['ambil_alih']);
        }

        $penyedia = self::penyedia($up);

        return match ($up->bot_status) {
            self::DIAMBIL => $jadi('bot', 'biru', 'bi-robot', 'Bot sedang mengunggah ke '.$penyedia,
                'Tidak perlu dikerjakan manual — laporannya masuk sendiri.', ['ambil_alih'], true),
            self::MENUNGGU_HASIL => $jadi('bot', 'biru', 'bi-robot', 'Bot menunggu laporan dari '.$penyedia,
                'Tidak perlu dikerjakan manual — laporannya masuk sendiri.', ['ambil_alih'], true),
            self::GAGAL => $jadi('bot', 'merah', 'bi-exclamation-triangle', 'Bot gagal — kerjakan manual',
                $up->bot_pesan ?: 'Unggah hasilnya sendiri lewat tombol Unggah Hasil.',
                $belumTerkirim ? ['coba_lagi'] : []),
            self::PERLU_DILENGKAPI => $jadi('bot', 'kuning', 'bi-puzzle', 'Bot selesai sebagian — lengkapi manual',
                $up->bot_pesan ?: 'Laporan plagiasi sudah masuk. Unggah hasil yang masih kurang.'),
            self::MANUAL => $jadi('admin', 'abu', 'bi-person-gear', 'Diambil alih admin',
                'Bot tidak akan menyentuh dokumen ini lagi.'),
            default => self::pengerjaTanpaBot($up, $jadi, $jam),
        };
    }

    /** Dokumen yang belum pernah disentuh bot. */
    private static function pengerjaTanpaBot(OrderUpload $up, \Closure $jadi, \Closure $jam): ?array
    {
        if ($up->status === 'diproses') {
            return $jadi('admin', 'abu', 'bi-person-workspace', 'Sedang dikerjakan admin',
                $up->diproses_at ? 'Mulai '.$jam($up->diproses_at) : null);
        }

        // Menunggu: akankah bot mengambilnya sendiri?
        $bisaBot = $up->jenis === 'plagiasi' && $up->path && self::skemaSiap() && self::sudahDipasang();
        if (! $bisaBot) {
            return null;
        }

        $halangan = match (true) {
            self::dijeda() => 'Bot sedang dijeda',
            (bool) self::kuotaHabis() => 'Kuota submitin habis',
            ! self::botAktif() => 'Bot sedang tidak aktif',
            default => null,
        };

        return $halangan
            ? $jadi('admin', 'abu', 'bi-person', $halangan.' — kerjakan manual',
                'Tekan Mulai Proses supaya bot tidak mengambilnya saat aktif lagi.')
            : $jadi('bot', 'biru', 'bi-robot', 'Antre untuk bot',
                'Bot akan mengambilnya otomatis. Tekan Kerjakan Sendiri bila ingin manual.', [], false, true);
    }

    /** Admin mengambil alih: bot tidak akan menyentuh unggahan ini lagi. */
    public static function ambilAlih(OrderUpload $up): bool
    {
        /*
         | PERLU_DILENGKAPI tidak boleh diambil alih.
         |
         | Pada keadaan itu bot SUDAH mengunggah laporan plagiasinya; yang
         | kurang tinggal hasil lain (mis. cek AI) yang memang selalu dikerjakan
         | admin. Menandainya "manual" tidak mengubah satu pun pekerjaan yang
         | tersisa — ia hanya melenyapkan barisnya dari daftar "perlu admin",
         | sehingga sisa pekerjaan itu kehilangan satu-satunya pengingatnya.
         | Tombolnya memang tidak ditampilkan untuk baris ini; penjagaan di sini
         | supaya permintaan yang dikarang dari peramban pun tidak bisa.
         */
        if ($up->bot_status === self::PERLU_DILENGKAPI) {
            return false;
        }

        $belumTerkirim = $up->bot_status === self::DIAMBIL || ($up->bot_status === self::GAGAL && ! $up->bot_kode);

        $up->update(array_merge(
            ['bot_status' => self::MANUAL, 'bot_diperbarui_at' => now()],
            $belumTerkirim && $up->status === 'diproses'
                ? ['status' => 'menunggu', 'diproses_at' => null, 'dikerjakan_oleh' => null]
                : []
        ));

        return true;
    }

    /**
     * Serahkan lagi ke bot. Hanya untuk unggahan yang BELUM pernah terkirim ke
     * submitin — yang sudah punya kode bisa jadi sudah memakai kuota, dan
     * mengirim ulang berarti membayar dua kali.
     */
    public static function cobaLagi(OrderUpload $up): bool
    {
        if ($up->bot_kode || ! in_array($up->status, ['menunggu', 'diproses'], true)) {
            return false;
        }

        /*
         * Jangan direbut dari bot yang SEDANG mengerjakannya.
         *
         * 13 Okt 2026: tombol ini ditekan tepat saat bot mengunggah ke
         * cekplagiat; unggahan lepas dari bot, lalu laporan "terkirim" ditolak
         * ("Unggahan ini tidak sedang menunggu dikirim oleh bot") padahal
         * koinnya sudah terpotong. Yang macet (tak ada kabar lebih dari
         * MACET_MENIT) tetap boleh diambil alih.
         */
        if ($up->bot_status === self::DIAMBIL && ! self::macet($up)) {
            return false;
        }

        // Tombol admin mengembalikan jatah percobaan otomatis: ia memang
        // dipakai sesudah sebabnya dibereskan (koin diisi, sesi diperbarui).
        $up->update([
            'status' => 'menunggu',
            'diproses_at' => null,
            'dikerjakan_oleh' => null,
            'bot_status' => null,
            'bot_pesan' => null,
            'bot_percobaan' => 0,
            'bot_tunggu_admin' => false,
            'bot_diambil_at' => null,
            'bot_diperbarui_at' => null,
        ]);

        return true;
    }

    /**
     * Sama dengan OrderDetail::kirimEmailHasil — gagal kirim email tidak boleh
     * membatalkan hasil yang sudah tersimpan. Mailer 'phoenix' disetel di
     * JasaHasilMail sendiri.
     */
    private static function kirimEmailHasil($order, OrderUpload $up): void
    {
        try {
            $email = optional($order->customer)->email;
            if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return;
            }

            Mail::mailer('phoenix')->to($email)->send(new JasaHasilMail($order, $up));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
