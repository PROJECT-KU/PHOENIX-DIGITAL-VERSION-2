<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Order;
use App\Models\RiwayatPoin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Isikan rincian poin pada pesanan lama yang kehilangannya.
 *
 * 24 pesanan (1 Sep – 2 Des 2026, Rp 92.500) menyimpan potongan poin tanpa
 * rinciannya: 'used_points', 'points_discount', dan 'points_calculated' tidak
 * terdaftar di Order::$fillable, sehingga Order::create() membuangnya tanpa
 * galat. Yang tersisa cuma selisih di total_discount — dan SELURUHNYA
 * kelipatan tepat Rp 500, tarif satu poin.
 *
 * Perintah ini hanya MENGISIKAN apa yang hilang. Tidak ada rupiah yang
 * disentuh: subtotal, total, total_discount, dan kode unik dibiarkan apa
 * adanya, sebab pembelinya memang sudah ditagih benar. Yang dipulihkan
 * penjelasannya, bukan uangnya.
 */
class PulihkanRincianPoin extends Command
{
    protected $signature = 'poin:pulihkan-rincian
                            {--kering : tampilkan rencananya saja, tidak menulis apa pun}';

    protected $description = 'Isikan rincian poin pada pesanan lama yang rinciannya terbuang';

    public function handle(): int
    {
        $kering = (bool) $this->option('kering');

        $this->info($kering
            ? 'MODE KERING — tidak ada yang ditulis.'
            : 'MENULIS ke basis data.');
        $this->newLine();

        $kandidat = Order::query()
            ->whereRaw('COALESCE(total_discount,0) > COALESCE(promo_discount,0)+COALESCE(points_discount,0)+COALESCE(referral_discount,0)')
            ->orderBy('created_at')
            ->get();

        $diisi = 0;
        $dilewati = 0;
        $totalPoin = 0;
        $totalRupiah = 0;

        foreach ($kandidat as $order) {
            $sisa = (int) $order->total_discount
                - (int) $order->promo_discount
                - (int) $order->points_discount
                - (int) $order->referral_discount;

            if ($alasan = $this->alasanDilewati($order, $sisa)) {
                $this->line(sprintf('  <fg=yellow>lewat</> %s — %s', $order->order_number, $alasan));
                $dilewati++;

                continue;
            }

            $poin = intdiv($sisa, Customer::NILAI_PER_POIN);

            $this->line(sprintf(
                '  <fg=green>isi</>   %s  %s  Rp %s = %d poin%s',
                $order->order_number,
                $order->created_at->format('d/m/Y'),
                number_format($sisa, 0, ',', '.'),
                $poin,
                $order->status === 'completed' ? '' : '  ['.$order->status.']'
            ));

            if (! $kering) {
                $this->tulis($order, $sisa, $poin);
            }

            $diisi++;
            $totalPoin += $poin;
            $totalRupiah += $sisa;
        }

        $this->newLine();
        $this->info(sprintf(
            '%s: %d pesanan, %d poin, Rp %s. Dilewati: %d.',
            $kering ? 'Akan diisi' : 'Terisi',
            $diisi,
            $totalPoin,
            number_format($totalRupiah, 0, ',', '.'),
            $dilewati
        ));

        return self::SUCCESS;
    }

    /** Alasan pesanan ini TIDAK boleh diisi, atau null bila aman. */
    private function alasanDilewati(Order $order, int $sisa): ?string
    {
        if ($sisa <= 0) {
            return 'selisihnya tidak positif';
        }

        /*
         | Kelipatan tarif poin adalah SATU-SATUNYA bukti yang kita punya bahwa
         | potongan ini memang poin. Selisih yang tidak bulat hampir pasti
         | berasal dari hal lain, dan menebaknya sebagai poin akan menulis
         | catatan yang salah — lebih buruk daripada kolom kosong.
         */
        if ($sisa % Customer::NILAI_PER_POIN !== 0) {
            return 'Rp '.number_format($sisa, 0, ',', '.').' bukan kelipatan tarif poin';
        }

        if (! $order->customer) {
            return 'pelanggannya sudah tidak ada';
        }

        // Idempoten: dijalankan dua kali tidak menggandakan baris riwayat.
        if (RiwayatPoin::where('order_id', $order->id)->where('jenis', 'keluar')->exists()) {
            return 'riwayat poinnya sudah ada';
        }

        return null;
    }

    private function tulis(Order $order, int $sisa, int $poin): void
    {
        DB::transaction(function () use ($order, $sisa, $poin) {
            /*
             | Ditulis lewat query builder, BUKAN $order->update().
             |
             | OrderObserver::updated() menjalankan SyncOrderPrivateCostAction
             | pada tiap pembaruan, dan bisa memanggil Customer::updatePoints()
             | untuk pesanan berstatus paid/processing/completed. Pemulihan
             | catatan tidak boleh ikut menggerakkan biaya privat maupun saldo
             | poin siapa pun — yang diisi hanya keterangan yang dulu terbuang.
             |
             | updated_at juga sengaja TIDAK disentuh: pesanan ini tidak benar-
             | benar berubah hari ini, dan menggesernya membuat pesanan lama
             | melompat ke atas pada daftar yang diurutkan menurut kolom itu.
             */
            DB::table('orders')
                ->where('id', $order->id)
                ->update([
                    'points_discount' => $sisa,
                    'used_points' => true,
                ]);

            RiwayatPoin::create([
                'customer_id' => $order->customer_id,
                'order_id' => $order->id,
                'jenis' => 'keluar',
                'jumlah' => $poin,

                /*
                 | SALDO SESUDAH DIKOSONGKAN, bukan ditebak. Saldo poin
                 | pelanggan pada saat transaksi itu tidak tercatat di mana pun
                 | dan tidak bisa dihitung mundur — poin juga bertambah dari
                 | pesanan lain di sela-selanya. Angka karangan di kolom ini
                 | justru merusak gunanya: mencocokkan rangkaian.
                 */
                'saldo_sesudah' => null,

                'nilai_rupiah' => $sisa,
                'dipulihkan' => true,
                'keterangan' => 'Dipulihkan dari pesanan lama — jumlah poin diturunkan dari nilai potongannya',
            ]);
        });
    }
}
