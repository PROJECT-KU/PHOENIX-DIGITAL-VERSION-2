{{-- Denah tempat duduk, untuk dibawa sopir dan tour leader.

     Berbentuk PETAK, bukan daftar nomor. Yang dipakai di lapangan adalah
     bentuk busnya: tour leader berdiri di depan lorong dan membaca ke
     belakang, dan daftar "1. Budi, 2. Siti" menuntutnya menerjemahkan sendiri
     jadi posisi sambil berdiri di parkiran.

     Daftar nama berurut tetap ikut di halaman berikutnya — itu yang dipakai
     memanggil nama sebelum naik, dan petak tidak bisa dipakai untuk itu.

     TAMPILANNYA MENGIKUTI orcha-manifest-pdf, bukan gayanya sendiri. Keduanya
     terbit dari rombongan yang sama dan sering dicetak berbarengan lalu
     diserahkan ke orang yang sama; dua lembar bergaya berbeda terbaca sebagai
     dua dokumen dari dua tempat, dan yang satu lebih dipercaya daripada yang
     lain tanpa alasan. Yang disamakan presentasinya saja — isi dan urutannya
     tidak berubah sedikit pun.

     Dompdf tidak mengenal flexbox, jadi tata letaknya memakai tabel. --}}
@php
    // Berkasnya disalin ke lemon supaya dompdf tidak perlu mengunduh gambar
    // dari server Orcha saat merender — kalau servernya lambat, berkasnya
    // terbit tanpa logo. Sama persis dengan manifes.
    $logo = file_exists(public_path('orcha-logo.png')) ? public_path('orcha-logo.png') : null;

    $navy = '#0f2d4a';
    $ocean = '#1d6fa5';
    $emas = '#ffc74e';

    $penghuni = [];

    foreach ($peserta as $satu) {
        if (blank($satu['kursi'] ?? null)) {
            continue;
        }

        $penghuni[trim((string) ($satu['bus'] ?? '')).'|'.trim((string) $satu['kursi'])] = $satu;
    }

    $belum = collect($peserta)->filter(fn ($s) => blank($s['kursi'] ?? null))->values();

    $rombongan = trim((string) ($keberangkatan['rentang_tanggal'] ?? '')) ?: '—';
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Denah Kursi {{ $rombongan }}</title>
    <style>
        /* Seluruh blok ini disalin dari orcha-manifest-pdf dengan sengaja.
           Kalau salah satunya berubah, yang satu lagi harus ikut — dua lembar
           yang terbit bersama tidak boleh bergaya berbeda. */
        @page { margin: 0 0 56px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #475569; margin: 0; }
        .isi { padding: 0 30px 10px; }
        .pita { background-color: {{ $navy }}; padding: 16px 30px 14px; }
        .merek { font-size: 15px; font-weight: bold; color: #fff; letter-spacing: .5px; }
        .merek span { color: {{ $emas }}; }
        .slogan { font-size: 7px; color: #7fb4d6; letter-spacing: 1.8px; text-transform: uppercase; padding-top: 2px; }
        .garis-emas { height: 3px; background-color: {{ $emas }}; font-size: 0; line-height: 0; }
        .judul { font-size: 19px; font-weight: bold; color: {{ $navy }}; }
        .label { font-size: 8px; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }
        .nilai { font-size: 11.5px; color: {{ $navy }}; font-weight: bold; }
        .bagian { font-size: 8.5px; letter-spacing: 2px; text-transform: uppercase; color: {{ $ocean }}; font-weight: bold; }
        .rule { height: 2px; width: 30px; background-color: {{ $emas }}; font-size: 0; line-height: 0; margin-top: 4px; }
        .kotak-kuning { background-color: #fffaf0; border-left: 4px solid {{ $emas }}; }
        .kotak-kuning td { padding: 10px 18px 10px 20px; }
        .kaki-luar { position: fixed; bottom: -56px; left: 0; right: 0; }
        .kaki-emas { height: 2px; background-color: {{ $emas }}; font-size: 0; line-height: 0; }
        .kaki { background-color: {{ $navy }}; padding: 8px 30px; font-size: 8px; color: #7fb4d6; }

        /* ===== Yang khas denah ===== */
        .bus { margin-top: 16px; page-break-inside: avoid; }
        .bus-nama { background-color: {{ $navy }}; color: #fff; padding: 6px 12px;
            font-size: 11px; font-weight: bold; margin: 0 0 6px; }
        .depan { font-size: 8px; color: #94a3b8; margin: 0 0 5px;
            letter-spacing: 1.6px; text-transform: uppercase; }
        table.petak { border-collapse: separate; border-spacing: 3px; }
        table.petak td { width: 86px; vertical-align: middle; }
        /* Tingginya ANGKA TETAP, bukan 100%.
           Cacat lama yang baru ketahuan saat lembar ini diukur: height:100%
           pada kotak di dalam sel bertinggi tetap membuat dompdf menghitung
           satu sel setinggi satu halaman penuh, dan petak 16 kursi terbit
           TERBELAH satu baris per halaman — empat halaman untuk satu bus.
           Terbukti dengan menghapus baris itu saja: 5 halaman jadi 1. */
        .kursi { border: 1px solid #cbd9e5; border-radius: 5px; padding: 4px 5px;
            height: 32px; box-sizing: border-box; }
        .kursi .no { font-size: 7.5px; color: #94a3b8; letter-spacing: .5px; }
        .kursi .nm { font-size: 9px; font-weight: bold; line-height: 1.15; color: {{ $navy }}; }
        /* Kursi kosong dibuat putus-putus DAN pucat, bukan salah satunya:
           di cetakan hitam-putih warna tintnya hilang, dan garis putus-putus
           itulah yang tersisa untuk membedakan terisi dari belum. */
        .kursi.kosong { border-style: dashed; border-color: #cbd9e5; color: #94a3b8; }
        .kursi.L { background-color: #eaf2f9; border-color: #9cc3de; }
        .kursi.P { background-color: #fdf0f6; border-color: #e3a8c6; }
        .lorong { width: 22px; }
        table.daftar { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.daftar th { padding: 5px 10px; font-size: 7.5px; letter-spacing: 1px;
            text-transform: uppercase; color: #94a3b8; text-align: left;
            border-bottom: 1px solid #e9eff5; }
        table.daftar td { padding: 6px 10px; font-size: 10.5px;
            border-bottom: 1px solid #e9eff5; }
    </style>
</head>

<body>
    {{-- Kaki tetap, sama dengan manifes. Dompdf mengukur bottom dari tepi DALAM
         margin halaman, jadi offsetnya negatif sebesar margin itu supaya
         pitanya menempel ke tepi kertas. --}}
    <div class="kaki-luar">
        <div class="kaki-emas"></div>
        <table width="100%" cellpadding="0" cellspacing="0" class="kaki">
            <tr>
                <td valign="middle">
                    <span style="color:#fff;font-weight:bold;font-size:9px;letter-spacing:.6px;">
                        ORCHA <span style="color:{{ $emas }};">JOURNEY</span>
                    </span>
                    <div style="font-size:7.5px;padding-top:1px;">
                        Denah kursi &middot; dibawa sopir dan tour leader &middot; tidak memuat data kesehatan
                    </div>
                </td>
                <td align="right" valign="middle">
                    <div style="font-size:6.5px;color:#6f9cbd;letter-spacing:1.4px;text-transform:uppercase;">
                        Rombongan
                    </div>
                    <div style="color:{{ $emas }};font-weight:bold;font-size:9px;">{{ $rombongan }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table width="100%" cellpadding="0" cellspacing="0" class="pita">
        <tr>
            @if ($logo)
                <td width="46" valign="middle">
                    {{-- Keping putih di belakang lambang: lambangnya berlatar tembus
                         dan hijau tuanya cuma ~2,2:1 di atas navy. Sama dengan manifes. --}}
                    <div style="width:38px;height:38px;background-color:#fff;border-radius:8px;">
                        <img src="{{ $logo }}" width="30" height="30" alt="" style="margin:4px;">
                    </div>
                </td>
            @endif
            <td valign="middle" style="{{ $logo ? 'padding-left:10px;' : '' }}">
                <div class="merek">ORCHA <span>JOURNEY</span></div>
                <div class="slogan">{{ config('orcha.slogan', 'Teman Setia Perjalanan Anda!') }}</div>
            </td>
            <td align="right" style="color:#7fb4d6;font-size:9px;">
                Denah Tempat Duduk<br>
                Dicetak {{ now()->locale('id')->translatedFormat('d M Y, H:i') }} WIB
            </td>
        </tr>
    </table>
    <div class="garis-emas"></div>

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
                    <div class="nilai">{{ count($penghuni) }} dari {{ count($peserta) }} orang</div>
                </td>
            </tr>
        </table>

        <div style="margin-top:16px;">
            <div class="bagian">Petak Tempat Duduk</div>
            <div class="rule"></div>
        </div>

    @foreach ($petak as $bus)
        <div class="bus">
            <div class="bus-nama">{{ $bus['nama'] }} &middot; {{ $bus['jumlah_kursi'] }} kursi</div>
            <div class="depan">&mdash; Depan / sopir &mdash;</div>

            <table class="petak">
                @foreach ($bus['baris'] as $baris)
                    <tr>
                        @foreach ($baris as $sel)
                            @if ($sel === null)
                                <td class="lorong"></td>
                            @else
                                @php
                                    $orang = $penghuni[$bus['nama'].'|'.$sel] ?? null;
                                    $tanda = ($orang['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'L'
                                        : ((($orang['jenis_kelamin'] ?? '') === 'Perempuan') ? 'P' : '');
                                @endphp
                                <td>
                                    <div class="kursi {{ $orang ? $tanda : 'kosong' }}">
                                        <div class="no">{{ $sel }}</div>
                                        <div class="nm">{{ $orang['nama'] ?? '' }}</div>
                                    </div>
                                </td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach

    {{-- Daftar berurut, di halaman sendiri.

         Dipakai memanggil nama sebelum naik — pekerjaan yang tidak bisa
         dilakukan dari petak, karena mata harus melompat baris demi baris. --}}
    <div style="page-break-before: always; padding-top:18px;">
        <div class="judul" style="font-size:16px;">Daftar Peserta per Kursi</div>
        <div style="font-size:10px;color:#64748b;padding:3px 0 2px;">
            Urut nomor kursi — untuk memanggil nama sebelum berangkat.
        </div>
        <div class="rule"></div>

        @foreach ($petak as $bus)
            <div class="bus-nama" style="margin-top:12px;">{{ $bus['nama'] }}</div>
            <table class="daftar">
                <tr>
                    <th style="width:40px">Kursi</th>
                    <th>Nama</th>
                    <th style="width:28px">L/P</th>
                    <th style="width:150px">Titik jemput</th>
                    <th style="width:90px">Pemesan</th>
                </tr>
                @foreach ($bus['kursi'] as $nomor)
                    @php $orang = $penghuni[$bus['nama'].'|'.$nomor] ?? null; @endphp
                    <tr>
                        <td>{{ $nomor }}</td>
                        <td>{{ $orang['nama'] ?? '—' }}</td>
                        <td>{{ mb_substr((string) ($orang['jenis_kelamin'] ?? ''), 0, 1) }}</td>
                        <td>{{ $orang['titik_jemput'] ?? '' }}</td>
                        <td>{{ $orang['kode'] ?? '' }}</td>
                    </tr>
                @endforeach
            </table>
        @endforeach

        {{-- Siapa naik di mana, per bus.

             Pertanyaan yang ditanyakan sopir di titik jemput ketiga: "di Janti
             nanti siapa saja yang naik?". Daftar per kursi di atas tidak bisa
             menjawabnya — mata harus melompat dua puluh baris sambil berdiri
             di pinggir jalan. --}}
        @foreach ($petak as $bus)
            @php
                $naikDiSini = collect($penghuni)
                    ->filter(fn ($o) => ($o['bus'] ?? '') === $bus['nama'])
                    ->groupBy(fn ($o) => trim((string) ($o['titik_jemput'] ?? '')) ?: 'Belum ditentukan')
                    ->sortKeys();
            @endphp

            @if ($naikDiSini->isNotEmpty())
                <div class="bus-nama" style="margin-top:14px;">Titik jemput — {{ $bus['nama'] }}</div>
                <table class="daftar">
                    <tr>
                        <th style="width:160px">Naik di</th>
                        <th style="width:40px">Orang</th>
                        <th>Nama (nomor kursi)</th>
                    </tr>
                    @foreach ($naikDiSini as $titik => $orang)
                        <tr>
                            <td><strong>{{ $titik }}</strong></td>
                            <td>{{ $orang->count() }}</td>
                            <td>
                                {{ $orang->sortBy(fn ($o) => (int) $o['kursi'])
                                    ->map(fn ($o) => $o['nama'].' ('.$o['kursi'].')')
                                    ->implode(', ') }}
                            </td>
                        </tr>
                    @endforeach
                </table>
            @endif
        @endforeach

        {{-- Yang belum dapat kursi DISEBUT, bukan dihilangkan dari lembarnya.

             Lembar yang hanya memuat yang sudah ditempatkan terbaca sebagai
             daftar lengkap, dan yang kurang baru ketahuan saat orangnya berdiri
             di parkiran tanpa nama di kertas. --}}
        @if ($belum->isNotEmpty())
            <table width="100%" cellpadding="0" cellspacing="0" class="kotak-kuning" style="margin-top:14px;">
                <tr>
                    <td style="font-size:10px;color:#8a6410;">
                        <strong>{{ $belum->count() }} peserta belum dapat kursi:</strong>
                        {{ $belum->pluck('nama')->implode(', ') }}.
                    </td>
                </tr>
            </table>
        @endif
    </div>
</div>
</body>
</html>
