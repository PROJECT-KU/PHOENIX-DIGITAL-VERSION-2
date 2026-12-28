<?php

use Illuminate\Support\Facades\Http;

/**
 * Tangkapan detail SEWA saat uang yang masuk melebihi tagihannya.
 *
 * Keadaan ini tidak pernah bisa dipotret sebelum 28 Des 2026, karena layar
 * sewa memang tidak menggambar apa pun untuknya: "Sisa yang harus dibayar"
 * dijepit di nol, jadi sewa yang kelebihan setengah juta terlihat persis
 * sama dengan yang dibayar pas.
 *
 * Yang perlu dilihat mata di sini BUKAN pitanya sendiri — bentuknya satu
 * berkas dengan detail pendaftaran — melainkan tempatnya: ia duduk tepat di
 * bawah tabel rincian tagihan dan tepat di atas blok "Catat Uang Masuk",
 * dua blok yang jaraknya sudah mapan.
 */
beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');

    $sewa = jvSewa([
        'nama' => 'Pak Joko Santoso',
        'status' => 'dikonfirmasi', 'status_label' => 'Dikonfirmasi',
        'estimasi_biaya' => 2000000, 'total_tagihan' => 2000000,
        'rincian_estimasi' => [
            ['label' => 'Sewa Hiace Premio', 'keterangan' => '2 hari × Rp 1.000.000', 'jumlah' => 2000000],
        ],
        'tagihan' => [
            'total' => 2000000, 'total_teks' => 'Rp 2.000.000',
            'sudah' => 2500000, 'sudah_teks' => 'Rp 2.500.000',
            'sisa' => 0, 'sisa_teks' => 'Rp 0',
            'dp' => 500000, 'dp_teks' => 'Rp 500.000', 'dp_persen' => 25,
            'lunas' => true, 'jenis_disarankan' => 'pelunasan',
        ],
        'menunggu_dicek' => ['nominal' => 0, 'berkas' => 0],
        'pembayaran_diterima' => [
            ['jenis' => 'dp', 'label' => 'DP', 'nominal' => 500000, 'berkas' => 1],
            ['jenis' => 'pelunasan', 'label' => 'Pelunasan', 'nominal' => 2000000, 'berkas' => 1],
        ],
        'pembayaran' => [],
        'kelebihan_bayar' => [
            'sudah_teks' => 'Rp 2.500.000', 'total_teks' => 'Rp 2.000.000',
            'nominal' => 500000, 'nominal_teks' => 'Rp 500.000',
            'sudah_dicatat' => 0, 'sudah_dicatat_teks' => 'Rp 0',
            'belum_dicatat' => 500000, 'belum_dicatat_teks' => 'Rp 500.000',
        ],
    ]);

    Http::fake([
        '*/penyewaan/5*' => Http::response(['data' => $sewa]),
        '*/rujukan*' => Http::response(['data' => [
            'jenis_pembayaran' => ['dp' => 'DP', 'pelunasan' => 'Pelunasan'],
            'status_penyewaan' => ['baru' => 'Baru', 'dikonfirmasi' => 'Dikonfirmasi'],
            'doku' => ['aktif' => false, 'metode' => []],
            'pembayaran' => ['atas_nama' => 'PT ASTHANA CIPTA MANDIRI',
                'rekening_admin' => ['bank' => 'Bank Mandiri', 'nomor' => '1370027110804', 'atas_nama' => null]],
        ]]),
        '*' => Http::response(['data' => [], 'meta' => []]),
    ]);
});

test('tulis pratinjau kelebihan bayar di detail sewa', function () {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    $html = $this->actingAs(jvAdmin())
        ->get('/admin/orcha/penyewaan/5')->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak pernah jalan dan ketujuh angkanya nol
    // karena tidak ada apa pun untuk diukur — bukan karena rapi.
    expect($html)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/sewa-lebih-bayar.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $html,
    ));

    expect(file_get_contents($dir.'/sewa-lebih-bayar.html'))
        ->toContain('Kelebihan bayar')
        ->toContain('Rp 500.000')
        ->toContain('data-action="titipkanKelebihan"');
});
