<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu berkas lampiran pengajuan cuti.
 *
 * Satu pengajuan boleh punya beberapa: surat dokter, resep, hasil lab,
 * rujukan. Sebelumnya hanya ada satu kolom jalur di pengajuan_cuti, dan
 * memilih berkas kedua MENGGANTIKAN yang pertama tanpa galat apa pun.
 *
 * Berkasnya di cakram PRIVAT dan hanya bisa diambil lewat rute ber-izin —
 * lihat BerkasPrivatController. Isinya surat dokter: data kesehatan.
 */
class LampiranCuti extends Model
{
    protected $table = 'pengajuan_cuti_lampiran';

    protected $fillable = ['pengajuan_cuti_id', 'jalur', 'nama_asli', 'ukuran', 'mime'];

    protected $casts = ['ukuran' => 'integer'];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanCuti::class, 'pengajuan_cuti_id');
    }

    /** Ukuran terbaca manusia, mis. "1,2 MB". */
    public function getUkuranTerbacaAttribute(): string
    {
        $b = (int) $this->ukuran;

        if ($b <= 0) {
            return '—';
        }

        return $b >= 1048576
            ? number_format($b / 1048576, 1, ',', '.').' MB'
            : number_format($b / 1024, 0, ',', '.').' KB';
    }

    public function getIkonAttribute(): string
    {
        return str_contains((string) $this->mime, 'pdf') ? 'bi-file-earmark-pdf' : 'bi-file-earmark-image';
    }
}
