<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris riwayat poin pelanggan.
 *
 * Poin sebelumnya cuma SALDO — satu angka yang ditimpa tiap kali berubah.
 * Akibatnya pertanyaan "poin saya kok berkurang" tidak pernah bisa dijawab,
 * dan potongan yang tidak bisa dijelaskan di pesanan tidak bisa dipastikan
 * berasal dari poin atau bukan.
 *
 * Dicatat dari MODEL Customer, bukan dari layar: poin berubah lewat beberapa
 * jalur (checkout publik, pesanan buatan admin, kedaluwarsa tahunan), dan
 * mencatatnya di tiap layar berarti satu jalur baru yang lupa mencatat
 * membuat riwayatnya bolong tanpa galat apa pun.
 */
class RiwayatPoin extends Model
{
    protected $table = 'tbl_riwayat_poin';

    protected $fillable = [
        'customer_id', 'order_id', 'jenis',
        'jumlah', 'saldo_sesudah', 'nilai_rupiah', 'keterangan', 'dipulihkan',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'saldo_sesudah' => 'integer',
        'nilai_rupiah' => 'integer',
        'dipulihkan' => 'boolean',
    ];

    public const JENIS = [
        'masuk' => 'Poin masuk',
        'keluar' => 'Poin dipakai',
        'hangus' => 'Poin hangus',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    /** Tanda + / − untuk ditampilkan di depan angkanya. */
    public function getTandaAttribute(): string
    {
        return $this->jenis === 'masuk' ? '+' : '−';
    }

    public function getWarnaAttribute(): string
    {
        return match ($this->jenis) {
            'masuk' => 'is-hijau',
            'keluar' => 'is-biru',
            default => 'is-abu',
        };
    }

    /**
     * Catat perubahan poin.
     *
     * Dibungkus try/catch: riwayat yang gagal ditulis TIDAK boleh menggagalkan
     * transaksinya. Kehilangan satu baris catatan jauh lebih ringan daripada
     * pesanan yang batal atau poin yang tidak jadi terpotong.
     */
    public static function catat(
        Customer $customer,
        string $jenis,
        int $jumlah,
        ?string $orderId = null,
        ?string $keterangan = null,
    ): ?self {
        if ($jumlah <= 0) {
            return null;
        }

        try {
            return self::create([
                'customer_id' => $customer->id,
                'order_id' => $orderId,
                'jenis' => array_key_exists($jenis, self::JENIS) ? $jenis : 'keluar',
                'jumlah' => $jumlah,
                'saldo_sesudah' => (int) $customer->point,
                // Tarifnya disimpan saat itu juga — lihat catatan di migrasinya.
                'nilai_rupiah' => $jumlah * Customer::NILAI_PER_POIN,
                'keterangan' => $keterangan,
            ]);
        } catch (\Throwable) {
            return null;
        }
    }
}
