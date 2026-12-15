{{-- Manifes tour leader.

     Dibaca sambil berdiri di titik jemput, sering di layar ponsel. Urutannya
     mengikuti urutan pekerjaan hari itu: menjemput dulu, baru menangani orang.

     Yang sengaja TIDAK masuk: rincian medis panjang, nomor rekening, dan
     riwayat pembayaran. Berkas ini berpindah tangan di lapangan; makin sedikit
     yang tidak dipakai, makin aman kalau tertinggal di kursi bus.

     Dompdf tidak mengenal flexbox, jadi tata letaknya memakai tabel. --}}
@php
    // Berkasnya disalin ke lemon supaya dompdf tidak perlu mengunduh gambar
    // dari server Orcha saat merender — kalau servernya lambat, berkasnya
    // terbit tanpa logo.
    $logo = file_exists(public_path('orcha-logo.png')) ? public_path('orcha-logo.png') : null;

    $navy = '#0f2d4a';
    $ocean = '#1d6fa5';
    $emas = '#ffc74e';

    $peserta = $pendaftaran['peserta'] ?? [];
    $perTitik = $pendaftaran['jemput_per_titik'] ?? [];

    // Riwayat dicari berdasarkan nama, karena itulah satu-satunya penghubung
    // antara daftar peserta dan formulir kesehatan yang diisi masing-masing.
    $kesehatan = collect($riwayat)->keyBy(fn ($satu) => mb_strtolower(trim($satu['nama_peserta'] ?? '')));
    $cari = fn ($nama) => $kesehatan[mb_strtolower(trim($nama ?? ''))] ?? null;

    /* Baris peserta dicari menurut NAMA, karena daftar per titik jemput di
       bawah berisi nama — bukan barisnya. Di situlah bus, kursi, kamar, dan
       jenis kelaminnya tersimpan. */
    $barisPeserta = collect($pendaftaran['peserta'] ?? [])
        ->keyBy(fn ($satu) => mb_strtolower(trim((string) ($satu['nama'] ?? ''))));

    $cariBaris = fn ($nama) => $barisPeserta[mb_strtolower(trim((string) $nama))] ?? [];

    $perluPerhatian = collect($riwayat)->filter(fn ($s) => ($s['tingkat_perhatian'] ?? '') === 'tinggi');
    $belumIsi = $pendaftaran['peserta_belum_isi'] ?? [];
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Manifes {{ $pendaftaran['kode'] }}</title>
    {{-- Nomor halaman dibubuhkan pembungkus PDF (App\Support\PdfBernomorHalaman),
         bukan oleh CSS: jumlah halaman baru diketahui sesudah render, dan
         counter(pages) di dompdf 3.1.4 selalu 0.

         Lembar ini MENGGANTI letak bawaannya. Bawaannya abu-abu tua rata kanan
         di dalam margin bawah — dan margin bawah lembar ini bukan kertas kosong,
         melainkan pita kaki navy yang menempel ke tepi bawah (terukur: pita dari
         1085px sampai tepi kertas 1122px). Abu-abu tua di atas navy tidak
         terbaca sama sekali.

         Jadi: warna biru muda yang sama dengan slogan di pita atas, dan rata
         TENGAH — sisi kiri pita sudah dipakai merek, sisi kanan oleh nama
         rombongan. --}}
    <meta name="nomor-halaman" content="warna:#7fb4d6;rata:tengah;dari-bawah:14">
    <style>
        @page { margin: 80px 0 56px; }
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
        .titik { background-color: {{ $navy }}; color: #fff; padding: 6px 12px; font-size: 11px; font-weight: bold; }
        .orang td { padding: 7px 12px; border-bottom: 1px solid #e9eff5; font-size: 11px; }
        /* ===== Lebar kolom DIKUNCI, bukan disarankan =====================

           `width="24%"` di dalam <td> cuma SARAN selama tata letak tabelnya
           otomatis: dompdf (seperti peramban) menghitung ulang lebar kolom
           dari isi yang sebenarnya, lalu membagi sisanya. Akibatnya tiap
           kelompok titik jemput — masing-masing tabelnya sendiri — berakhir
           dengan lebar kolom yang berbeda-beda, dan di atas kertas kolomnya
           tidak segaris antar-kelompok.

           Terukur pada manifes dua kelompok (satu kelompok kolom bus & kontak
           daruratnya kosong, satu lagi terisi): kolom "Bus & kamar" mulai di
           x=603,4 pada kelompok pertama dan x=569,4 pada kelompok kedua —
           bergeser 34px; "Kode & WhatsApp" bergeser 50,2px. Mata membacanya
           sebagai lembar yang dicetak asal-asalan, dan yang memegangnya
           menghitung kolom lagi dari awal di tiap kelompok.

           `table-layout: fixed` membuat lebar yang tertulis BENAR-BENAR
           dipakai, diambil dari baris pertama (baris tajuk). Syaratnya satu:
           persennya harus berjumlah tepat 100 — kalau lebih, sisanya dibagi
           ulang dan kuncinya kehilangan arti.

           word-wrap: break-word menyertainya, bukan hiasan: dengan lebar
           terkunci, satu kata panjang yang tidak muat (nama peserta tanpa
           spasi, kode pendaftaran) akan MELUBER keluar selnya alih-alih
           melipat. */
        .orang { table-layout: fixed; }
        .orang td { word-wrap: break-word; }
        /* Dua kolom tersempit memakai jarak dalam yang lebih rapat.

           Dengan lebar terkunci, jarak 12px kiri-kanan memakan 24px dari
           kolom "Naik" yang cuma ~66px — dan judulnya pecah jadi "NAI"
           lalu "K" di baris berikutnya. Terukur sesudah table-layout: fixed
           dipasang; sebelum itu tata letak otomatis diam-diam melebarkan
           kolomnya supaya muat. */
        .orang td.sempit { padding-left: 6px; padding-right: 6px; }
        .kotak-absen { width: 13px; height: 13px; border: 1.4px solid {{ $navy }}; font-size: 0; line-height: 0; }
        .tajuk-orang td { padding: 4px 12px; font-size: 7.5px; letter-spacing: 1px;
            text-transform: uppercase; color: #94a3b8; border-bottom: 1px solid #e9eff5; }
        .hitung-naik { padding: 6px 12px 12px; font-size: 9.5px; color: #64748b; }
        .garis-isi { display: inline-block; width: 46px; border-bottom: 1px solid #94a3b8; }
        .awas { background-color: #fff5f5; }
        .cap-awas { color: #b91c1c; font-weight: bold; font-size: 9px; }
        .kotak-awas { background-color: #fff5f5; border-left: 4px solid #dc2626; }
        .kotak-awas td { padding: 11px 18px 12px 20px; }
        .kotak-kuning { background-color: #fffaf0; border-left: 4px solid {{ $emas }}; }
        .kotak-kuning td { padding: 10px 18px 10px 20px; }
        /* Dompdf mengukur bottom dari tepi DALAM margin halaman, jadi offsetnya
           dibuat negatif sebesar margin itu supaya pitanya menempel ke tepi
           kertas — bukan mengambang dengan pias putih di bawahnya. */
        /* ===== Kop tetap: tercetak di SETIAP halaman =====

           Pita kepala yang MENGALIR cuma tergambar sekali, di halaman 1.
           Manifes selalu lebih dari satu halaman, dan halaman 2 dan
           seterusnya terbit tanpa kepala — tanpa nama rombongan, tanpa
           tanggal cetak. Lembar manifes dibagikan TERCERAI ke panitia.

           `top` dihitung dari tepi DALAM margin halaman, sama seperti
           `bottom` pada kaki yang sudah memakai cara ini sejak awal. Margin
           atas 80px dengan `top: -80px` menempelkan pita ke tepi kertas,
           persis seperti saat ia masih mengalir. Dijaga KopPdfBerulangTest.

           CATATAN: aturan yang sama ada di exports/partials/orcha-cetak-gaya
           untuk tiga lembar cetak rombongan. Kedua tempat itu belum
           disatukan — lihat docs/RENCANA.md. */
        .kop-luar { position: fixed; top: -80px; left: 0; right: 0; }
        .kaki-luar { position: fixed; bottom: -56px; left: 0; right: 0; }
        .kaki-emas { height: 2px; background-color: {{ $emas }}; font-size: 0; line-height: 0; }
        .kaki { background-color: {{ $navy }};
                padding: 8px 30px; font-size: 8px; color: #7fb4d6; }
    </style>
</head>

<body>
    {{-- KOP:MULAI --}}
    <div class="kop-luar">
        <table width="100%" cellpadding="0" cellspacing="0" class="pita">
            <tr>
                {{-- Logo dibaca dari berkas di lemon, bukan tautan ke server Orcha:
                     dompdf mengunduh gambar jarak jauh saat merender, dan kalau
                     servernya sedang lambat berkasnya terbit tanpa logo. --}}
                @if ($logo)
                    <td width="46" valign="middle">
                        {{-- Keping putih di belakang lambang: lambangnya berlatar tembus
                             dan hijau tuanya cuma ~2,2:1 di atas navy — tanpa keping ini
                             ia nyaris lenyap. Kepingnya disengaja dan dibentuk, bukan
                             sisa latar PNG seperti pada lambang lama. --}}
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
                    Manifes Tour Leader<br>
                    Dicetak {{ now()->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                </td>
            </tr>
        </table>
        <div class="garis-emas"></div>
    </div>
    {{-- KOP:SELESAI --}}

    <div class="isi">
        <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;">
            <tr>
                <td>
                    <div class="judul">{{ data_get($pendaftaran, 'paket.nama') ?: 'Open Trip' }}</div>
                    <div style="font-size:10px;color:#64748b;padding-top:3px;">
                        {{ $pendaftaran['tanggal_berangkat']
                            ? \Carbon\Carbon::parse($pendaftaran['tanggal_berangkat'])->locale('id')->translatedFormat('l, d F Y')
                            : 'Tanggal menyusul' }}
                    </div>
                </td>
                <td align="right">
                    <div class="label">Kode</div>
                    <div class="nilai" style="font-family:Courier,monospace;font-size:13px;">{{ $pendaftaran['kode'] }}</div>
                </td>
            </tr>
        </table>

        <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:14px;">
            <tr>
                @foreach ([
                    ['Pemesan', $pendaftaran['nama']],
                    ['WhatsApp pemesan', $pendaftaran['whatsapp']],
                    ['Jumlah peserta', $pendaftaran['jumlah_peserta'] . ' orang'],
                ] as [$label, $nilai])
                    <td width="33%" valign="top">
                        <div class="label">{{ $label }}</div>
                        <div class="nilai">{{ $nilai }}</div>
                    </td>
                @endforeach
            </tr>
        </table>

        {{-- ============ PERLU PERHATIAN ============
             Ditaruh paling atas, sebelum daftar jemputan: kalau ada yang perlu
             diperhatikan, itu harus terbaca sebelum bus berangkat. --}}
        @if ($perluPerhatian->isNotEmpty())
            <table width="100%" cellpadding="0" cellspacing="0" class="kotak-awas" style="margin-top:16px;">
                <tr>
                    <td>
                        <div class="bagian" style="color:#b91c1c;">Perlu Perhatian Khusus</div>
                        @foreach ($perluPerhatian as $satu)
                            <div style="font-size:11px;color:#7f1d1d;padding-top:5px;">
                                <strong>{{ $satu['nama_peserta'] }}</strong>
                                @if ($satu['golongan_darah'] ?? null)
                                    <span style="font-size:9px;">(gol. darah {{ $satu['golongan_darah'] }})</span>
                                @endif
                                — {{ implode('; ', $satu['alasan_perhatian'] ?? []) }}
                            </div>
                        @endforeach
                    </td>
                </tr>
            </table>
        @endif

        @if (! empty($belumIsi))
            <table width="100%" cellpadding="0" cellspacing="0" class="kotak-kuning" style="margin-top:10px;">
                <tr>
                    <td style="font-size:10px;color:#8a6410;">
                        <strong>Belum mengisi riwayat kesehatan:</strong> {{ implode(', ', $belumIsi) }}.
                        Tanyakan langsung saat berkumpul — terutama alergi dan obat rutin.
                    </td>
                </tr>
            </table>
        @endif

        {{-- ============ JEMPUTAN ============
             Dikelompokkan per titik, bukan menurut abjad: yang dikerjakan tour
             leader adalah berhenti di satu titik lalu memanggil nama. --}}
        <div style="margin-top:20px;">
            <div class="bagian">Urutan Jemputan &amp; Absen Naik</div>
            <div class="rule"></div>
            <div style="font-size:9.5px;color:#64748b;padding-top:6px;">
                Centang kotak di kolom kiri begitu peserta naik kendaraan.
            </div>
        </div>

        @php
            $namaPeserta = collect($peserta)->pluck('nama')->filter()->all();

            $kelompok = ! empty($perTitik)
                ? $perTitik
                : ($namaPeserta !== [] ? ['Titik jemput menyusul' => $namaPeserta] : []);
        @endphp

        {{-- Nama pesertanya belum didata satu per satu.

             Dulu keadaan ini menghasilkan satu kotak titik jemput bertuliskan
             "0 orang" dan tidak ada baris apa pun di bawahnya — lembaran yang
             tampak seperti rombongan kosong, padahal jumlahnya tertulis jelas
             di kepala halaman yang sama. Sekarang disebutkan apa adanya, dengan
             ruang untuk mencatat namanya di lapangan. --}}
        @if ($kelompok === [])
            <table width="100%" cellpadding="0" cellspacing="0" class="kotak-kuning" style="margin-top:12px;">
                <tr>
                    <td style="font-size:10px;color:#8a6410;">
                        <strong>Nama peserta belum didata satu per satu.</strong>
                        Pendaftaran ini mencatat {{ $pendaftaran['jumlah_peserta'] ?? '—' }} orang
                        dengan titik jemput
                        &ldquo;{{ $pendaftaran['titik_jemput'] ?: 'belum dipilih' }}&rdquo;.
                        Catat namanya saat rombongan berkumpul, lalu minta pemesan melengkapinya
                        lewat website agar manifes berikutnya utuh.
                    </td>
                </tr>
            </table>

            <div class="hitung-naik" style="padding-top:10px;">
                Sudah naik: <span class="garis-isi">&nbsp;</span>
                dari {{ $pendaftaran['jumlah_peserta'] ?? '—' }} orang
                &nbsp;&middot;&nbsp; Diperiksa oleh: <span class="garis-isi">&nbsp;</span>
            </div>
        @endif

        @foreach ($kelompok as $titik => $orang)
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:12px;">
                <tr>
                    <td class="titik">
                        {{ $titik ?: 'Belum dipilih' }}
                        <span style="font-weight:normal;font-size:9px;color:#a9c9de;">
                            &middot; {{ count($orang) }} orang
                        </span>
                    </td>
                </tr>
            </table>

            <table width="100%" cellpadding="0" cellspacing="0" class="orang">
                <tr class="tajuk-orang">
                    {{-- Tempat duduk & kamar ikut di lembar ini.

                         Dulu lembar untuk tour leader tidak memuatnya sama
                         sekali: pembagiannya ada di layar admin, dan yang
                         berdiri di parkiran tetap mengatur tempat duduk dengan
                         tangan. Dua kolom sempit sudah cukup — yang dibaca di
                         lapangan nomornya, bukan kalimatnya. --}}
                    <td width="9%" align="center" class="sempit">Naik</td>
                    <td width="5%" class="sempit">No</td>
                    <td width="21%">Nama peserta</td>
                    <td width="12%">Bus &amp; kursi</td>
                    <td width="8%">Kamar</td>
                    <td width="21%">Kesehatan</td>
                    <td width="24%">Kontak darurat</td>
                </tr>
                @foreach ($orang as $nama)
                    @php
                        $k = $cari($nama);
                        $p = $cariBaris($nama);
                        $awas = ($k['tingkat_perhatian'] ?? '') === 'tinggi';
                    @endphp
                    <tr class="{{ $awas ? 'awas' : '' }}">
                        <td width="9%" align="center" class="sempit">
                            <table cellpadding="0" cellspacing="0" align="center">
                                <tr><td class="kotak-absen">&nbsp;</td></tr>
                            </table>
                        </td>
                        <td width="5%" class="sempit">{{ $loop->iteration }}.</td>
                        {{-- Cap "perhatian" duduk DI BAWAH NAMANYA, bukan di kolom
                             sendiri di ujung kanan.

                             Dulu ia punya kolom 4% sendiri. Selama lebar kolomnya
                             cuma saran, dompdf diam-diam melebarkan kolom itu supaya
                             kata "PERHATIAN" muat — dan pelebaran itu salah satu
                             sebab kolom antar-kelompok tidak pernah segaris:
                             kelompok tanpa peserta berperhatian khusus tidak perlu
                             melebar. Sesudah lebarnya dikunci, 4% itu tinggal ~5px
                             bersih dan capnya tercetak MENURUN, satu huruf per baris.

                             Jadi kolomnya dihapus dan 4%-nya dikembalikan ke kolom
                             yang memang berisi. Tempatnya sekarang tepat di bawah
                             nama orangnya — lebih dekat ke yang dibaca: "orang INI
                             perlu perhatian", bukan tanda di tepi kertas yang harus
                             ditarik kembali ke barisnya dengan mata. Latar merah muda
                             barisnya tetap ada sebagai penanda kedua. --}}
                        <td width="21%">
                            <strong style="color:{{ $navy }};">{{ $nama }}</strong>
                            @php $lp = $p['jenis_kelamin'] ?? ($k['jenis_kelamin'] ?? null); @endphp
                            @if (filled($lp))
                                <span style="font-size:9px;color:#64748b;"> ({{ mb_substr($lp, 0, 1) }})</span>
                            @endif
                            @if ($awas)
                                <br><span class="cap-awas">PERHATIAN</span>
                            @elseif (($k['tingkat_perhatian'] ?? '') === 'sedang')
                                <br><span style="font-size:9px;color:#8a6410;">catatan</span>
                            @endif
                        </td>
                        <td width="12%" style="font-size:10px;">
                            @if (filled($p['kursi'] ?? null))
                                <strong style="color:{{ $navy }};">{{ $p['bus'] }} &middot; {{ $p['kursi'] }}</strong>
                            @elseif (filled($p['bus'] ?? null))
                                {{ $p['bus'] }}
                            @else
                                <span style="color:#94a3b8;">belum dibagi</span>
                            @endif
                        </td>
                        <td width="8%" style="font-size:10px;">
                            {{ $p['kamar'] ?? '' }}
                            @if (blank($p['kamar'] ?? null))<span style="color:#94a3b8;">—</span>@endif
                        </td>
                        <td width="21%" style="font-size:10px;">
                            @if ($k)
                                {{ collect([
                                    ($k['usia'] ?? null) ? $k['usia'] . ' th' : null,
                                    $k['jenis_kelamin'] ?? null,
                                    ($k['golongan_darah'] ?? null) ? 'gol. ' . $k['golongan_darah'] : null,
                                ])->filter()->implode(' · ') }}
                            @else
                                <span style="color:#94a3b8;">data kesehatan belum diisi</span>
                            @endif
                        </td>
                        <td width="24%" style="font-size:10px;">
                            @if (data_get($k, 'kontak_darurat.hp'))
                                {{ data_get($k, 'kontak_darurat.nama') }}
                                {{ data_get($k, 'kontak_darurat.hp') }}
                            @else
                                <span style="color:#94a3b8;">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>

            <div class="hitung-naik">
                Sudah naik: <span class="garis-isi">&nbsp;</span> dari {{ count($orang) }} orang
                &nbsp;&middot;&nbsp; Diperiksa oleh: <span class="garis-isi">&nbsp;</span>
            </div>
        @endforeach

        {{-- Catatan ringan dikumpulkan di bawah supaya daftar jemputannya tetap
             pendek dan cepat dipindai. --}}
        @php
            $catatan = collect($riwayat)->filter(fn ($s) => ! empty($s['alasan_catatan']));
        @endphp

        @if ($catatan->isNotEmpty())
            <div style="margin-top:20px;">
                <div class="bagian">Catatan Lapangan</div>
                <div class="rule"></div>
            </div>
            <table width="100%" cellpadding="0" cellspacing="0" class="orang" style="margin-top:8px;">
                @foreach ($catatan as $satu)
                    <tr>
                        <td width="28%"><strong style="color:{{ $navy }};">{{ $satu['nama_peserta'] }}</strong></td>
                        <td style="font-size:10px;">{{ implode(' · ', $satu['alasan_catatan']) }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        @if ($pendaftaran['catatan'] ?? null)
            <table width="100%" cellpadding="0" cellspacing="0" class="kotak-kuning" style="margin-top:14px;">
                <tr>
                    <td style="font-size:10px;color:#8a6410;">
                        <strong>Catatan dari pemesan:</strong> {{ $pendaftaran['catatan'] }}
                    </td>
                </tr>
            </table>
        @endif
    </div>

    {{-- Pita kaki menempel ke tepi kertas, berpasangan dengan pita kepala:
         berkasnya jadi berbingkai, bukan menggantung. --}}
    <div class="kaki-luar">
        <div class="kaki-emas"></div>

        <table width="100%" cellpadding="0" cellspacing="0" class="kaki">
            <tr>
                @if ($logo)
                    <td width="30" valign="middle">
                        {{-- Keping yang sama seperti di kop, diperkecil. --}}
                        <div style="width:24px;height:24px;background-color:#fff;border-radius:5px;">
                            <img src="{{ $logo }}" width="18" height="18" alt="" style="margin:3px;">
                        </div>
                    </td>
                @endif
                <td valign="middle" style="{{ $logo ? 'padding-left:8px;' : '' }}">
                    <span style="color:#fff;font-weight:bold;font-size:9px;letter-spacing:.6px;">
                        ORCHA <span style="color:{{ $emas }};">JOURNEY</span>
                    </span>
                    <div style="font-size:7.5px;padding-top:1px;">
                        Manifes internal &middot; memuat data pribadi peserta &middot; jangan dibagikan ke luar tim
                    </div>
                </td>
                <td align="right" valign="middle">
                    <div style="font-size:6.5px;color:#6f9cbd;letter-spacing:1.4px;text-transform:uppercase;">
                        Kode Pendaftaran
                    </div>
                    <div style="color:{{ $emas }};font-family:Courier,monospace;font-weight:bold;font-size:9px;">
                        {{ $pendaftaran['kode'] }}
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>

</html>
