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
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'diputuskan_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    /* ------------------------------- SARINGAN ------------------------------- */

    public function scopeMenunggu(Builder $q): Builder
    {
        return $q->where('status', 'diajukan');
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
        $this->forceFill([
            'status' => 'disetujui',
            'catatan_admin' => $catatan,
            'diputuskan_oleh' => $oleh->id,
            'diputuskan_at' => now(),
        ])->save();

        if ($kabari) {
            \App\Notifications\KeputusanCuti::kirim($this->fresh());
        }
    }

    public function tolak(User $oleh, string $catatan): void
    {
        $this->forceFill([
            'status' => 'ditolak',
            'catatan_admin' => $catatan,
            'diputuskan_oleh' => $oleh->id,
            'diputuskan_at' => now(),
        ])->save();

        \App\Notifications\KeputusanCuti::kirim($this->fresh());
    }

    /**
     * Kembalikan ke keadaan menunggu setelah sempat diputuskan.
     *
     * Jejak keputusan lama DISIMPAN di catatan, bukan dihapus: tanpa itu,
     * cuti yang pernah disetujui lalu dicabut terlihat seperti tidak pernah
     * diputuskan sama sekali, dan tidak ada yang bisa menjelaskan apa yang
     * terjadi pada karyawan yang terlanjur mengatur jadwalnya.
     */
    public function cabutKeputusan(User $oleh, string $alasan): void
    {
        $sebelumnya = $this->status_label;

        $this->forceFill([
            'status' => 'diajukan',
            'catatan_admin' => 'Keputusan sebelumnya ('.$sebelumnya.') dicabut oleh '
                .$oleh->name.': '.$alasan,
            'diputuskan_oleh' => null,
            'diputuskan_at' => null,
        ])->save();

        \App\Notifications\KeputusanCuti::kirim($this->fresh());
    }

    public function batalkan(): void
    {
        $this->forceFill(['status' => 'dibatalkan'])->save();
    }
}
