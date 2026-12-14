{{-- Lembar rombongan: denah kursi DAN pembagian kamar dalam satu berkas.

     Diminta pemilik proyek. Keduanya selama ini terbit terpisah dan dicetak
     dua kali, lalu dibawa dalam satu map — dan yang paling sering terjadi
     adalah salah satunya tercetak dari keadaan yang lebih lama daripada yang
     lain, karena keduanya diunduh pada waktu yang berbeda. Satu berkas berarti
     keduanya pasti menggambarkan keadaan yang sama persis pada jam yang sama.

     Isinya TIDAK ditulis ulang di sini: dua partial yang sama dipakai lembar
     tunggalnya. Menyalinnya berarti lembar gabungan ini diam-diam tertinggal
     setiap kali salah satu lembar tunggal diperbaiki. --}}
@php
    $logo = file_exists(public_path('orcha-logo.png')) ? public_path('orcha-logo.png') : null;
    $rombongan = trim((string) ($keberangkatan['rentang_tanggal'] ?? '')) ?: '—';

    $jumlahOrang = collect($peserta)->count();
    $sudahKursi = collect($peserta)->filter(fn ($s) => filled($s['kursi'] ?? null))->count();
    $sudahKamar = collect($peserta)->filter(fn ($s) => filled($s['kamar'] ?? null))->count();
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Lembar Rombongan {{ $rombongan }}</title>
    @include('exports.partials.orcha-cetak-gaya')
</head>

<body>
    @include('exports.partials.orcha-cetak-kaki', [
        'ketKaki' => 'Denah kursi & pembagian kamar · satu rombongan · tidak memuat data kesehatan',
    ])

    @include('exports.partials.orcha-cetak-kop', ['judulLembar' => 'Denah Kursi & Kamar'])

    <div class="isi">
        <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;">
            <tr>
                <td>
                    <div class="judul">{{ $keberangkatan['paket']['nama'] ?? 'Paket' }}</div>
                    <div style="font-size:10px;color:#64748b;padding-top:3px;">
                        Rombongan {{ $rombongan }} &middot; {{ $jumlahOrang }} peserta
                    </div>
                </td>
                <td align="right">
                    {{-- KEDUA angkanya disebut, bukan salah satu.

                         Lembar ini menjawab dua hal sekaligus, dan orang yang
                         memegangnya perlu tahu kedua-duanya belum tentu
                         selesai. Menyebut satu saja membuat yang lain dikira
                         ikut beres. --}}
                    <div class="label">Sudah dapat kursi</div>
                    <div class="nilai">{{ $sudahKursi }} dari {{ $jumlahOrang }} orang</div>
                    <div class="label" style="padding-top:6px;">Sudah dapat kamar</div>
                    <div class="nilai">{{ $sudahKamar }} dari {{ $jumlahOrang }} orang</div>
                </td>
            </tr>
        </table>

        @include('exports.partials.orcha-isi-denah')

        {{-- Kamar mulai di halaman sendiri. Bagian ini diserahkan ke
             resepsionis hotel, sedangkan bagian kursi dipegang sopir —
             dua orang yang berbeda, dan lembar yang bisa dipisah di garis
             halaman tidak menuntut siapa pun memfotokopi ulang. --}}
        <div style="page-break-before: always; padding-top:18px;">
            @include('exports.partials.orcha-isi-kamar')
        </div>
    </div>
</body>

</html>
