{{-- Denah tempat duduk, untuk dibawa sopir dan tour leader.

     Berbentuk PETAK, bukan daftar nomor. Yang dipakai di lapangan adalah
     bentuk busnya: tour leader berdiri di depan lorong dan membaca ke
     belakang, dan daftar "1. Budi, 2. Siti" menuntutnya menerjemahkan sendiri
     jadi posisi sambil berdiri di parkiran.

     Kop, kaki, dan isinya dipakai bersama lembar gabungan lewat partial —
     satu sumber, supaya kedua lembar tidak bisa berselisih. --}}
@php
    // Berkasnya disalin ke lemon supaya dompdf tidak perlu mengunduh gambar
    // dari server Orcha saat merender — kalau servernya lambat, berkasnya
    // terbit tanpa logo.
    $logo = file_exists(public_path('orcha-logo.png')) ? public_path('orcha-logo.png') : null;
    $rombongan = trim((string) ($keberangkatan['rentang_tanggal'] ?? '')) ?: '—';
    $sudahKursi = collect($peserta)->filter(fn ($s) => filled($s['kursi'] ?? null))->count();
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Denah Kursi {{ $rombongan }}</title>
    @include('exports.partials.orcha-cetak-gaya')
</head>

<body>
    @include('exports.partials.orcha-cetak-kaki', [
        'ketKaki' => 'Denah kursi · dibawa sopir dan tour leader · tidak memuat data kesehatan',
    ])

    @include('exports.partials.orcha-cetak-kop', ['judulLembar' => 'Denah Tempat Duduk'])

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
                    <div class="label">Sudah dapat kursi</div>
                    <div class="nilai">{{ $sudahKursi }} dari {{ collect($peserta)->count() }} orang</div>
                </td>
            </tr>
        </table>

        @include('exports.partials.orcha-isi-denah')
    </div>
</body>

</html>
