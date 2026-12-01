{{-- Rekap saldo cuti tahunan semua karyawan untuk satu tahun. --}}
<table>
    <thead>
        <tr>
            <th colspan="8">Rekap Saldo Cuti Tahunan {{ $tahun }}</th>
        </tr>
        <tr>
            <th>Nama</th>
            <th>Jabatan</th>
            <th>Bergabung</th>
            <th>Masa Kerja</th>
            <th>Hak (hari)</th>
            <th>Terpakai</th>
            <th>Menunggu</th>
            <th>Sisa</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($baris as $b)
            <tr>
                <td>{{ $b['nama'] }}</td>
                <td>{{ $b['jabatan'] }}</td>
                <td>{{ $b['bergabung'] }}</td>
                <td>{{ $b['masa_kerja'] }}</td>
                {{-- Hak 0 berarti masa kerjanya belum genap setahun, bukan
                     jatahnya habis. Dibedakan supaya tidak terbaca keliru. --}}
                <td>{{ $b['berhak'] ? $b['hak'] : 'belum berhak' }}</td>
                <td>{{ $b['terpakai'] }}</td>
                <td>{{ $b['tertunda'] }}</td>
                <td>{{ $b['sisa'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
