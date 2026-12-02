<?php

namespace App\Models;

use App\Support\Cuti\JenisCuti;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu pengajuan cuti atau izin.
 *
 * Alurnya: diajukan → disetujui / ditolak. Karyawan boleh membatalkan selama
 * masih 'diajukan'; sesudah diputuskan ia tidak bisa lagi menyentuhnya, karena
 * keputusan yang bisa dicabut diam-diam oleh pemohonnya bukan keputusan.
 */
class PengajuanCuti extends Model
{
    protected $table = 'pengajuan_cuti';

    /*
     * Daftar putih, bukan $guarded = [].
     *
     * 'status', 'catatan_admin', 'diputuskan_oleh', dan 'diputuskan_at' SENGAJA
     * tidak ikut: itu milik admin yang memutuskan. Dengan $guarded kosong, satu
     * pemanggil yang meneruskan input mentah sudah cukup membuat karyawan
     * menyetujui cutinya sendiri. Keempatnya diisi lewat setujui()/tolak().
     */
    protected $fillable = [
        'user_id',
        'jenis',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_hari',
        'alasan',
        'lampiran_path',
        'atasan_id',
        'pengganti_id',
        'lanjutan_dari_id',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'diputuskan_at' => 'datetime',
        'atasan_setuju_at' => 'datetime',
        'diambil_alih' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atasan_id');
    }

    public function atasanPemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atasan_oleh');
    }

    public function pengganti(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengganti_id');
    }

    public function lanjutanDari(): BelongsTo
    {
        return $this->belongsTo(self::class, 'lanjutan_dari_id');
    }

    public function jejak()
    {
        return $this->hasMany(JejakCuti::class)->latest('id');
    }

    public function lampiran()
    {
        return $this->hasMany(LampiranCuti::class)->orderBy('id');
    }

    /**
     * Semua lampiran sebagai satu daftar seragam.
     *
     * Menggabungkan tabel baru DAN kolom lampiran_path yang lama. Pengajuan
     * yang dibuat sebelum lampiran bisa lebih dari satu tetap terbaca; tanpa
     * penggabungan ini, berkas lama hilang dari layar meski file-nya masih
     * ada di cakram.
     *
     * @return \Illuminate\Support\Collection<int, array{id:?int, nama:string, ukuran:?string, ikon:string}>
     */
    public function daftarLampiran(): \Illuminate\Support\Collection
    {
        $baru = $this->lampiran->map(fn (LampiranCuti $l) => [
            'id' => $l->id,
            'nama' => $l->nama_asli,
            'ukuran' => $l->ukuran_terbaca,
            'ikon' => $l->ikon,
        ]);

        if ($this->lampiran_path) {
            $baru->prepend([
                'id' => null, // null = berkas lama, diambil lewat rute pengajuan
                'nama' => 'Lampiran',
                'ukuran' => null,
                'ikon' => 'bi-paperclip',
            ]);
        }

        return $baru;
    }

    public function punyaLampiran(): bool
    {
        return (bool) $this->lampiran_path || $this->lampiran()->exists();
    }

    /**
     * Tanggal mulai episode PERTAMA dalam rantai sakit.
     *
     * Dipakai PotonganCuti untuk menentukan "bulan ke berapa" cuti ini
     * berjalan. Batas 20 langkah adalah pengaman: rantai yang entah bagaimana
     * melingkar akan menggantung seluruh perhitungan gaji tanpa galat apa pun.
     */
    public function awalRantai(): string
    {
        $simpul = $this;
        $langkah = 0;

        while ($simpul->lanjutan_dari_id && $langkah < 20) {
            $induk = self::find($simpul->lanjutan_dari_id);

            if (! $induk) {
                break;
            }

            $simpul = $induk;
            $langkah++;
        }

        return $simpul->tanggal_mulai?->toDateString() ?? $this->tanggal_mulai?->toDateString() ?? '';
    }

    /* ------------------------------- SARINGAN ------------------------------- */

    public function scopeMenunggu(Builder $q): Builder
    {
        return $q->where('status', 'diajukan');
    }

    /** Menunggu TAHAP tertentu: 'atasan' atau 'hr'. */
    public function scopeTahap(Builder $q, string $tahap): Builder
    {
        return $q->where('status', 'diajukan')->where('tahap', $tahap);
    }

    /** Yang sedang menunggu keputusan ATASAN orang ini. */
    public function scopeMenungguAtasan(Builder $q, int $atasanId): Builder
    {
        return $q->tahap('atasan')->where('atasan_id', $atasanId);
    }

    public function scopeBerlakuPada(Builder $q, Carbon $mulai, Carbon $selesai): Builder
    {
        return $q->where('tanggal_selesai', '>=', $mulai->toDateString())
            ->where('tanggal_mulai', '<=', $selesai->toDateString());
    }

    /* ------------------------------- TAMPILAN ------------------------------- */

    public function getJenisLabelAttribute(): string
    {
        return JenisCuti::label($this->jenis);
    }

    public function getStatusLabelAttribute(): string
    {
        return [
            'diajukan' => 'Menunggu Persetujuan',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
        ][$this->status] ?? $this->status;
    }

    /** Kelas warna lencana, mengikuti kosakata warna dsb-*. */
    public function getStatusWarnaAttribute(): string
    {
        return [
            'diajukan' => 'is-kuning',
            'disetujui' => 'is-hijau',
            'ditolak' => 'is-merah',
            'dibatalkan' => 'is-abu',
        ][$this->status] ?? 'is-abu';
    }

    /**
     * Rentang tanggal terbaca manusia.
     *
     * Bulan ditulis Indonesia lewat ->locale('id'): APP_LOCALE aplikasi ini 'en',
     * jadi translatedFormat() tanpa locale memulangkan "December".
     */
    public function getRentangAttribute(): string
    {
        $mulai = $this->tanggal_mulai?->locale('id');
        $selesai = $this->tanggal_selesai?->locale('id');

        if (! $mulai || ! $selesai) {
            return '—';
        }

        if ($mulai->isSameDay($selesai)) {
            return $mulai->translatedFormat('j F Y');
        }

        if ($mulai->isSameMonth($selesai) && $mulai->isSameYear($selesai)) {
            return $mulai->translatedFormat('j').'–'.$selesai->translatedFormat('j F Y');
        }

        return $mulai->translatedFormat('j M Y').' – '.$selesai->translatedFormat('j M Y');
    }

    /* ------------------------------ KEPUTUSAN ------------------------------- */

    public function bisaDibatalkan(): bool
    {
        return $this->status === 'diajukan';
    }

    /** Masih menunggu atasan langsung, belum sampai ke HR. */
    public function butuhAtasanDulu(): bool
    {
        return $this->status === 'diajukan' && $this->tahap === 'atasan';
    }

    /** Kalimat singkat "sedang menunggu siapa", untuk ditampilkan. */
    public function getMenungguSiapaAttribute(): string
    {
        if ($this->status !== 'diajukan') {
            return '—';
        }

        return $this->tahap === 'atasan'
            ? 'Atasan: '.($this->atasan?->name ?? 'belum ditentukan')
            : 'HR / Administrator';
    }

    /**
     * Atasan langsung menyetujui. Belum selesai — berpindah ke tahap HR.
     *
     * Persetujuan atasan SENGAJA tidak langsung menyelesaikan pengajuan.
     * Atasan menilai beban kerja timnya; HR yang menjaga saldo, syarat masa
     * kerja, dan aturan upah. Menggabungkan keduanya berarti salah satunya
     * pasti tidak pernah diperiksa.
     */
    public function setujuiAtasan(User $oleh, ?string $catatan = null): void
    {
        $this->forceFill([
            'tahap' => 'hr',
            'atasan_setuju_at' => now(),
            'atasan_oleh' => $oleh->id,
        ])->save();

        JejakCuti::catat($this, 'atasan', [
            'dari_status' => 'diajukan',
            'ke_status' => 'diajukan',
            'isi' => $catatan ?: 'Disetujui atasan, diteruskan ke HR.',
        ]);

        \App\Notifications\PengajuanCutiBaru::kirim($this->fresh());
    }

    /**
     * Tahap atasan DILEWATI, dan itu dicatat.
     *
     * Dipakai saat administrator mengambil alih karena atasannya tidak kunjung
     * memutuskan. Hasil akhirnya sama dengan atasan yang menyetujui, tapi
     * jejaknya berbeda — dan perbedaan itu yang harus bisa dijelaskan kalau
     * ditanya kenapa atasan tidak pernah dimintai pendapat.
     */
    public function ambilAlihAtasan(User $oleh, string $alasan): void
    {
        $this->forceFill([
            'tahap' => 'hr',
            'atasan_setuju_at' => now(),
            'atasan_oleh' => $oleh->id,
            'diambil_alih' => true,
        ])->save();

        JejakCuti::catat($this, 'ambil_alih', [
            'dari_status' => 'diajukan',
            'ke_status' => 'diajukan',
            'isi' => $alasan,
        ]);
    }

    /**
     * Kabar ke pemohon dikirim DARI SINI, bukan dari layar.
     *
     * Keputusan bisa datang dari beberapa jalur — layar persetujuan,
     * pencatatan oleh admin, dan apa pun yang ditambahkan nanti. Menaruh
     * pengirimannya di tiap jalur berarti satu jalur baru yang lupa
     * memanggilnya membuat karyawan tidak pernah dikabari, dan tidak ada
     * galat apa pun yang menandainya.
     */
    public function setujui(User $oleh, ?string $catatan = null, bool $kabari = true): void
    {
        $dari = $this->status;

        $this->forceFill([
            'status' => 'disetujui',
            'tahap' => 'hr',
            'catatan_admin' => $catatan,
            'diputuskan_oleh' => $oleh->id,
            'diputuskan_at' => now(),
        ])->save();

        JejakCuti::catat($this, 'keputusan', [
            'dari_status' => $dari,
            'ke_status' => 'disetujui',
            'isi' => $catatan,
        ]);

        if ($kabari) {
            \App\Notifications\KeputusanCuti::kirim($this->fresh());
        }
    }

    public function tolak(User $oleh, string $catatan): void
    {
        $dari = $this->status;
        // Ditolak di tahap atasan atau di tahap HR berakhir sama, tapi
        // jejaknya harus membedakan siapa yang menolak.
        $diTahapAtasan = $this->tahap === 'atasan';

        $this->forceFill([
            'status' => 'ditolak',
            'catatan_admin' => $catatan,
            'diputuskan_oleh' => $oleh->id,
            'diputuskan_at' => now(),
        ])->save();

        JejakCuti::catat($this, $diTahapAtasan ? 'atasan' : 'keputusan', [
            'dari_status' => $dari,
            'ke_status' => 'ditolak',
            'isi' => $catatan,
        ]);

        \App\Notifications\KeputusanCuti::kirim($this->fresh());
    }

    /**
     * Kembalikan ke keadaan menunggu setelah sempat diputuskan.
     *
     * Catatan lama memang tertimpa di kolomnya, tapi TIDAK hilang: seluruh
     * riwayatnya tersimpan di tabel jejak. Kolom catatan_admin hanya memuat
     * yang terakhir supaya daftar tetap ringkas.
     */
    public function cabutKeputusan(User $oleh, string $alasan): void
    {
        $dari = $this->status;
        $sebelumnya = $this->status_label;

        $this->forceFill([
            'status' => 'diajukan',
            'catatan_admin' => 'Keputusan sebelumnya ('.$sebelumnya.') dicabut oleh '
                .$oleh->name.': '.$alasan,
            'diputuskan_oleh' => null,
            'diputuskan_at' => null,
        ])->save();

        JejakCuti::catat($this, 'cabut', [
            'dari_status' => $dari,
            'ke_status' => 'diajukan',
            'isi' => $alasan,
        ]);

        \App\Notifications\KeputusanCuti::kirim($this->fresh());
    }

    public function batalkan(): void
    {
        $dari = $this->status;

        $this->forceFill(['status' => 'dibatalkan'])->save();

        JejakCuti::catat($this, 'batal', [
            'dari_status' => $dari,
            'ke_status' => 'dibatalkan',
        ]);
    }
}
