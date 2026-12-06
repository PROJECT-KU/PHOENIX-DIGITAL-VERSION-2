{{-- Lembar kerja rekap pengeluaran satu trip.

     Angkanya ANGKA, bukan teks berformat rupiah: kolom berisi "Rp 7.000.000"
     masuk ke Excel sebagai teks dan tidak bisa dijumlahkan — justru
     satu-satunya alasan lembar ini ada. Pemformatannya diserahkan ke Excel. --}}
@php
    $rab = $r['rab'] ?? [];
    $baris = $r['baris'] ?? [];
    $masuk = $r['pemasukan'] ?? [];
@endphp
<table>
    <tr><td colspan="2"><strong>REKAP PENGELUARAN — INTERNAL</strong></td></tr>
    <tr><td>Kode</td><td>{{ $rab['kode'] ?? '' }}</td></tr>
    <tr><td>Trip</td><td>{{ $rab['judul'] ?? '' }}</td></tr>
    <tr><td>Berangkat</td><td>{{ $rab['tanggal_mulai'] ?? '' }}</td></tr>
    <tr><td>Peserta</td><td>{{ $rab['jumlah_peserta'] ?? '' }}</td></tr>
    <tr><td>Dicetak</td><td>{{ now()->format('Y-m-d H:i') }}</td></tr>
    @if (! empty($r['terkunci']))
        <tr><td>Buku</td><td>DITUTUP {{ $r['dikunci_pada_teks'] ?? '' }} oleh {{ $r['dikunci_oleh'] ?? '' }}</td></tr>
    @endif
    <tr><td></td><td></td></tr>
</table>

<table>
    <thead>
        <tr>
            <th>Kategori</th>
            <th>Biaya</th>
            <th>Vendor</th>
            <th>PIC</th>
            <th>RAB</th>
            <th>Tagihan vendor</th>
            <th>Dibayar</th>
            <th>Kurang bayar</th>
            <th>Hemat</th>
            <th>Jatuh tempo</th>
            <th>Lembar bukti bayar</th>
            <th>Lembar dokumen tagihan</th>
            <th>Di luar RAB</th>
            <th>Catatan</th>
            <th>Diisi oleh</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($baris as $b)
            <tr>
                <td>{{ $b['kategori_label'] }}</td>
                <td>{{ $b['nama'] }}</td>
                <td>{{ $b['vendor'] }}</td>
                <td>{{ $b['pic'] }}</td>
                {{-- Baris di luar RAB dikosongkan, bukan ditulis nol: nol
                     berarti "direncanakan gratis", dan dijumlahkan ia tetap
                     nol — tetapi dibaca manusia ia berbohong. --}}
                <td>{{ empty($b['di_luar_rab']) ? $b['rab'] : '' }}</td>
                <td>{{ $b['tagihan'] }}</td>
                <td>{{ $b['dibayar'] }}</td>
                <td>{{ $b['kurang_bayar'] }}</td>
                <td>{{ $b['hemat'] }}</td>
                <td>{{ $b['jatuh_tempo'] ?? '' }}</td>
                <td>{{ collect($b['bayar'] ?? [])->sum(fn ($p) => $p['bukti_jumlah'] ?? 0) }}</td>
                <td>{{ $b['dokumen_jumlah'] ?? 0 }}</td>
                <td>{{ empty($b['di_luar_rab']) ? '' : 'ya' }}</td>
                <td>{{ $b['catatan'] }}</td>
                <td>{{ $b['oleh'] ?? '' }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="4"><strong>TOTAL</strong></td>
            <td><strong>{{ $r['rab_total'] ?? 0 }}</strong></td>
            <td><strong>{{ $r['tagihan_total'] ?? 0 }}</strong></td>
            <td><strong>{{ $r['dibayar_total'] ?? 0 }}</strong></td>
            <td><strong>{{ $r['kurang_bayar'] ?? 0 }}</strong></td>
            <td><strong>{{ $r['hemat'] ?? 0 }}</strong></td>
            <td colspan="6"></td>
        </tr>
    </tbody>
</table>

<table>
    <tr><td></td></tr>
    <tr><td colspan="6"><strong>PEMBAYARAN</strong></td></tr>
    <tr>
        <th>Biaya</th>
        <th>Jenis</th>
        <th>Nominal</th>
        <th>Arah</th>
        <th>Tanggal</th>
        <th>Lembar bukti</th>
        <th>Dicatat oleh</th>
        <th>Catatan</th>
    </tr>
    @foreach ($baris as $b)
        @foreach ($b['bayar'] ?? [] as $p)
            <tr>
                <td>{{ $b['nama'] }}</td>
                <td>{{ $p['jenis_label'] }}</td>
                {{-- Nominalnya tetap POSITIF; arahnya kolom tersendiri. Angka
                     negatif di kolom nominal membuat setiap penjumlahan di
                     lembar ini harus ingat memeriksa tandanya. --}}
                <td>{{ $p['nominal'] }}</td>
                <td>{{ $p['arah'] < 0 ? 'kembali' : 'keluar' }}</td>
                <td>{{ $p['tanggal'] ?? '' }}</td>
                <td>{{ $p['bukti_jumlah'] ?? 0 }}</td>
                <td>{{ $p['oleh'] ?? '' }}</td>
                <td>{{ $p['catatan'] ?? '' }}</td>
            </tr>
        @endforeach
    @endforeach
</table>

@if (! empty($masuk))
    <table>
        <tr><td></td></tr>
        <tr><td colspan="5"><strong>PEMASUKAN LAIN</strong></td></tr>
        <tr>
            <th>Pemasukan</th>
            <th>Vendor</th>
            <th>Nominal</th>
            <th>Tanggal</th>
            <th>Lembar bukti</th>
            <th>Dicatat oleh</th>
            <th>Catatan</th>
        </tr>
        @foreach ($masuk as $m)
            <tr>
                <td>{{ $m['nama'] }}</td>
                <td>{{ $m['vendor'] }}</td>
                <td>{{ $m['nominal'] }}</td>
                <td>{{ $m['tanggal'] ?? '' }}</td>
                <td>{{ $m['bukti_jumlah'] ?? 0 }}</td>
                <td>{{ $m['oleh'] ?? '' }}</td>
                <td>{{ $m['catatan'] ?? '' }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="2"><strong>TOTAL</strong></td>
            <td><strong>{{ $r['pemasukan_total'] ?? 0 }}</strong></td>
            <td colspan="4"></td>
        </tr>
    </table>
@endif

<table>
    <tr><td></td></tr>
    <tr><td colspan="2"><strong>RINGKASAN</strong></td></tr>
    <tr><td>Harga jual ke pelanggan</td><td>{{ $r['harga_jual'] ?? 0 }}</td></tr>
    <tr><td>Modal rencana (RAB)</td><td>{{ $r['rab_total'] ?? 0 }}</td></tr>
    <tr><td>Untung rencana</td><td>{{ $r['untung_rencana'] ?? 0 }}</td></tr>
    <tr><td>Tagihan vendor sebenarnya</td><td>{{ $r['tagihan_total'] ?? 0 }}</td></tr>
    <tr><td>Pemasukan lain</td><td>{{ $r['pemasukan_total'] ?? 0 }}</td></tr>
    <tr><td>Untung nyata</td><td>{{ $r['untung_nyata'] ?? 0 }}</td></tr>
    <tr><td>Masih kurang bayar</td><td>{{ $r['kurang_bayar'] ?? 0 }}</td></tr>
</table>
