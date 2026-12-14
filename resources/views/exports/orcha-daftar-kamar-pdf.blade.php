{{-- Daftar kamar, untuk diserahkan ke resepsionis hotel.

     Kop, kaki, dan isinya dipakai bersama lembar gabungan lewat partial. --}}
@php
    $logo = file_exists(public_path('orcha-logo.png')) ? public_path('orcha-logo.png') : null;
    $rombongan = trim((string) ($keberangkatan['rentang_tanggal'] ?? '')) ?: '—';
    $sudahKamar = collect($peserta)->filter(fn ($s) => filled($s['kamar'] ?? null))->count();
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Daftar Kamar {{ $rombongan }}</title>
    @include('exports.partials.orcha-cetak-gaya')
</head>

<body>
    @include('exports.partials.orcha-cetak-kaki', [
        'ketKaki' => 'Daftar kamar · untuk resepsionis hotel · tidak memuat data kesehatan',
    ])

    @include('exports.partials.orcha-cetak-kop', ['judulLembar' => 'Daftar Kamar'])

    <div class="isi">
        <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;">
            <tr>
                <td>
                    <div class="judul">{{ $keberangkatan['paket']['nama'] ?? 'Paket' }}</div>
                    <div style="font-size:10px;color:#64748b;padding-top:3px;">
                        Rombongan {{ $rombongan }}
                    </div>
                </td>
                <td align="right">
                    <div class="label">Sudah dapat kamar</div>
                    <div class="nilai">{{ $sudahKamar }} dari {{ collect($peserta)->count() }} orang</div>
                </td>
            </tr>
        </table>

        @include('exports.partials.orcha-isi-kamar')
    </div>
</body>

</html>
