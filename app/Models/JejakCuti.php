<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris riwayat sebuah pengajuan cuti.
 *
 * Sebelum ada tabel ini, satu-satunya jejak adalah kolom catatan_admin — yang
 * DITIMPA tiap kali keputusannya berubah. Mencabut persetujuan menghapus
 * catatan persetujuannya, sehingga tidak ada lagi yang bisa menjelaskan apa
 * yang pernah terjadi pada cuti yang sudah terlanjur dipakai orang untuk
 * memesan tiket.
 *
 * Nama penulis DISALIN ke kolomnya sendiri, bukan hanya user_id: akun bisa
 * dihapus atau namanya berubah, sementara riwayat justru harus terbaca apa
 * adanya bertahun kemudian — "diputuskan oleh (akun terhapus)" tidak menjawab
 * siapa pun.
 */
class JejakCuti extends Model
{
    protected $table = 'pengajuan_cuti_jejak';

    protected $fillable = [
        'pengajuan_cuti_id', 'user_id', 'nama_penulis',
        'jenis', 'dari_status', 'ke_status', 'isi',
    ];

    public const JENIS = [
        'diajukan' => 'Diajukan',
        'diubah' => 'Diubah pemohon',
        'atasan' => 'Keputusan atasan',
        'ambil_alih' => 'Diambil alih administrator',
        'keputusan' => 'Keputusan HR',
        'cabut' => 'Keputusan dicabut',
        'batal' => 'Dibatalkan pemohon',
        'catatan' => 'Catatan',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanCuti::class, 'pengajuan_cuti_id');
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    /**
     * Catat sesuatu yang terjadi pada sebuah pengajuan.
     *
     * Penulisnya diambil dari pengguna yang sedang masuk, bukan dititipkan
     * pemanggil: jejak yang penulisnya bisa ditentukan dari luar bukan jejak.
     */
    public static function catat(PengajuanCuti $p, string $jenis, array $data = []): self
    {
        $pengguna = auth()->user();

        return self::create(array_merge([
            'pengajuan_cuti_id' => $p->id,
            'user_id' => $pengguna?->id,
            'nama_penulis' => $pengguna?->name,
            'jenis' => array_key_exists($jenis, self::JENIS) ? $jenis : 'catatan',
        ], $data));
    }
}
