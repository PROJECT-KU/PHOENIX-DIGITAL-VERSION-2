{{-- Ekspor daftar pengajuan cuti & izin. --}}
<table>
    <thead>
        <tr>
            <th>Karyawan</th>
            <th>Jabatan</th>
            <th>Jenis</th>
            <th>Mulai</th>
            <th>Selesai</th>
            <th>Jumlah Hari</th>
            <th>Alasan</th>
            <th>Status</th>
            <th>Diputuskan Oleh</th>
            <th>Tanggal Keputusan</th>
            <th>Catatan Admin</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($daftar as $p)
            <tr>
                <td>{{ $p->user?->name ?? '-' }}</td>
                <td>{{ $p->user?->detail?->jabatan ?? '-' }}</td>
                <td>{{ $p->jenis_label }}</td>
                {{-- Tanggal ditulis sebagai TEKS d/m/Y, bukan objek tanggal:
                     Excel di mesin berlokalisasi Inggris membaca 03/12/2026
                     sebagai 12 Maret, dan laporannya salah tanpa ada yang
                     menyadarinya. --}}
                <td>{{ $p->tanggal_mulai?->format('d/m/Y') }}</td>
                <td>{{ $p->tanggal_selesai?->format('d/m/Y') }}</td>
                <td>{{ $p->jumlah_hari }}</td>
                <td>{{ $p->alasan }}</td>
                <td>{{ $p->status_label }}</td>
                <td>{{ $p->pemutus?->name ?? '-' }}</td>
                <td>{{ $p->diputuskan_at?->format('d/m/Y H:i') ?? '-' }}</td>
                <td>{{ $p->catatan_admin ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
