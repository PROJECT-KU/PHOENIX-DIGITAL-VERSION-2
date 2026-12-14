{{-- Daftar kamar, untuk diserahkan ke resepsionis hotel.

     Jenis kelamin ikut tercetak — itulah yang dicocokkan resepsionis saat
     menyerahkan kunci, dan daftar tanpa keterangan itu membuatnya menebak dari
     nama.

     TAMPILANNYA MENGIKUTI orcha-manifest-pdf, sama seperti denah kursi.
     Ketiganya terbit dari rombongan yang sama dan sering dicetak berbarengan;
     lembar yang bergaya sendiri terbaca sebagai dokumen dari tempat lain. Yang
     disamakan presentasinya saja — isi dan urutannya tidak berubah.

     Dompdf tidak mengenal flexbox, jadi tata letaknya memakai tabel. --}}
@php
    // Berkasnya disalin ke lemon supaya dompdf tidak perlu mengunduh gambar
    // dari server Orcha saat merender — kalau servernya lambat, berkasnya
    // terbit tanpa logo. Sama persis dengan manifes.
    $logo = file_exists(public_path('orcha-logo.png')) ? public_path('orcha-logo.png') : null;

    $navy = '#0f2d4a';
    $ocean = '#1d6fa5';
    $emas = '#ffc74e';

    $perKamar = collect($peserta)
        ->filter(fn ($s) => filled($s['kamar'] ?? null))
        ->groupBy(fn ($s) => trim((string) $s['kamar']));

    $belum = collect($peserta)->filter(fn ($s) => blank($s['kamar'] ?? null))->values();

    $pemesan = collect($peserta)->pluck('pemesan')->filter()->unique()->values();

    $rombongan = trim((string) ($keberangkatan['rentang_tanggal'] ?? '')) ?: '—';
    $sudahKamar = collect($peserta)->filter(fn ($s) => filled($s['kamar'] ?? null))->count();
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Daftar Kamar {{ $rombongan }}</title>
    <style>
        /* Blok ini disalin dari orcha-manifest-pdf dengan sengaja. Kalau salah
           satunya berubah, denah kursi dan lembar ini harus ikut — tiga lembar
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

        /* ===== Yang khas daftar kamar =====

           Dua kelas DIGANTI namanya, bukan dibiarkan: lembar ini dulu memakai
           .isi untuk sel penghuni dan .kaki untuk baris "hubungi", dan kedua
           nama itu sudah dipakai kop bersama untuk hal yang sama sekali
           berbeda — pembungkus halaman dan pita kaki. Dibiarkan, sel penghuni
           akan mendapat padding 30px halaman dan baris hubungi berlatar navy. */
        table.kamar { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.kamar th { background-color: {{ $navy }}; color: #fff; padding: 6px 10px;
            font-size: 7.5px; letter-spacing: 1px; text-transform: uppercase; text-align: left; }
        table.kamar td { padding: 7px 10px; border-bottom: 1px solid #e9eff5;
            vertical-align: top; font-size: 10.5px; }
        .nomor { font-weight: bold; font-size: 12px; color: {{ $navy }}; }
        .penghuni { line-height: 1.5; }
        /* Kamar tercampur: tint DAN garis tepi kiri. Di cetakan hitam-putih
           tintnya hilang, dan garisnya itulah yang tersisa — justru baris ini
           yang paling perlu terlihat saat kunci diserahkan. */
        .campur td { background-color: #fffaf0; }
        .campur td:first-child { border-left: 3px solid {{ $emas }}; }
        .kosong { color: #94a3b8; font-style: italic; }
        .catat { font-size: 9.5px; color: #8a6410; }
        .hubungi { margin-top: 14px; font-size: 9.5px; color: #64748b; }
    </style>
</head>

<body>
    {{-- Kaki tetap, sama dengan manifes dan denah kursi. Dompdf mengukur
         bottom dari tepi DALAM margin halaman, jadi offsetnya negatif sebesar
         margin itu supaya pitanya menempel ke tepi kertas. --}}
    <div class="kaki-luar">
        <div class="kaki-emas"></div>
        <table width="100%" cellpadding="0" cellspacing="0" class="kaki">
            <tr>
                <td valign="middle">
                    <span style="color:#fff;font-weight:bold;font-size:9px;letter-spacing:.6px;">
                        ORCHA <span style="color:{{ $emas }};">JOURNEY</span>
                    </span>
                    <div style="font-size:7.5px;padding-top:1px;">
                        Daftar kamar &middot; untuk resepsionis hotel &middot; tidak memuat data kesehatan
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
                Daftar Kamar<br>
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
                    <div class="label">Sudah dapat kamar</div>
                    <div class="nilai">{{ $sudahKamar }} dari {{ collect($peserta)->count() }} orang</div>
                </td>
            </tr>
        </table>

        <div style="margin-top:16px;">
            <div class="bagian">Pembagian Kamar</div>
            <div class="rule"></div>
        </div>

        <table class="kamar">
            <tr>
                <th style="width:72px">Kamar</th>
                <th style="width:44px">Isi</th>
                <th>Penghuni</th>
            </tr>

            @foreach ($kamar as $satu)
                @php
                    $nama = (string) ($satu['nama'] ?? '');
                    $isi = $perKamar[$nama] ?? collect();
                    $kelamin = $isi->pluck('jenis_kelamin')->filter()->unique();
                @endphp
                <tr class="{{ $kelamin->count() > 1 ? 'campur' : '' }}">
                    <td class="nomor">{{ $nama }}</td>
                    <td>{{ $isi->count() }}/{{ (int) ($satu['kapasitas'] ?? 0) }}</td>
                    <td class="penghuni">
                        @if ($isi->isEmpty())
                            <span class="kosong">kosong</span>
                        @else
                            @foreach ($isi as $orang)
                                {{ $loop->iteration }}. {{ $orang['nama'] }}
                                ({{ mb_substr((string) ($orang['jenis_kelamin'] ?? '?'), 0, 1) ?: '?' }})<br>
                            @endforeach

                            {{-- Kamar tercampur ditandai di lembarnya juga.

                                 Resepsionis yang menyerahkan kunci tidak tahu mana
                                 yang disengaja (pasangan suami-istri) dan mana yang
                                 salah ketik — yang ia butuhkan cuma tanda untuk
                                 bertanya. --}}
                            @if ($kelamin->count() > 1)
                                <span class="catat">— satu kamar laki-laki &amp; perempuan, mohon dikonfirmasi</span>
                            @endif
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>

        @if ($belum->isNotEmpty())
            <table width="100%" cellpadding="0" cellspacing="0" class="kotak-kuning" style="margin-top:14px;">
                <tr>
                    <td style="font-size:10px;color:#8a6410;">
                        <strong>{{ $belum->count() }} peserta belum dapat kamar:</strong>
                        {{ $belum->pluck('nama')->implode(', ') }}.
                    </td>
                </tr>
            </table>
        @endif

        <p class="hubungi">
            Hubungi {{ $pemesan->take(3)->implode(', ') }}{{ $pemesan->count() > 3 ? ', dan lainnya' : '' }}
            untuk perubahan daftar ini.
        </p>
    </div>
</body>

</html>
