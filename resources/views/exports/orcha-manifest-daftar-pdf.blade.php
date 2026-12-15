{{-- Manifes rombongan — gabungan banyak pendaftaran.

     Open trip dibentuk dari banyak pendaftaran terpisah yang berangkat di hari
     yang sama. Tour leader tidak membawa dua belas lembar; ia membawa satu.

     Karena itu pengelompokannya BUKAN per pendaftaran, melainkan per titik
     jemput: yang dikerjakan di lapangan adalah berhenti di satu titik lalu
     memanggil nama, tidak peduli siapa yang mendaftarkan siapa. --}}
@php
    $logo = file_exists(public_path('orcha-logo.png')) ? public_path('orcha-logo.png') : null;

    $navy = '#0f2d4a';
    $ocean = '#1d6fa5';
    $emas = '#ffc74e';

    // Semua riwayat kesehatan digabung, dicari berdasarkan nama peserta.
    $kesehatanSemua = collect($kesehatan)
        ->flatten(1)
        ->keyBy(fn ($satu) => mb_strtolower(trim($satu['nama_peserta'] ?? '')));

    $cari = fn ($nama) => $kesehatanSemua[mb_strtolower(trim($nama ?? ''))] ?? null;

    // Peserta dikumpulkan per titik jemput, lintas pendaftaran.
    $perTitik = [];
    $totalPeserta = 0;

    /*
     | Pendaftaran yang nama pesertanya belum didata satu per satu tidak muncul
     | di lembaran ini sama sekali.
     |
     | Ini lembar panggil-nama per titik jemput: rombongan tanpa nama tidak bisa
     | ditempatkan di titik mana pun, dan menyebutnya di catatan kaki pun hanya
     | membingungkan tim lapangan — mereka membaca nama yang tidak ada di daftar
     | mana pun, lalu mencarinya.
     |
     | Yang perlu tahu adalah admin, sebelum berangkat, di layar: daftar
     | pendaftaran menandainya dengan cip "nama belum didata" yang langsung
     | menuju halaman pengisian, dan halaman detailnya menyatakannya terang.
     */
    foreach ($daftar as $satu) {
        foreach ($satu['peserta'] ?? [] as $orang) {
            $titik = trim($orang['titik_jemput'] ?? '') ?: 'Titik jemput belum dipilih';
            $perTitik[$titik][] = [
                'nama' => $orang['nama'] ?? '—',
                'kode' => $satu['kode'],
                'pemesan' => $satu['nama'],
                'wa' => $satu['whatsapp'],
                /* Bus dan kamar ikut di baris yang sama, bukan di lembar
                   terpisah. Yang memegang manifes ini berdiri di parkiran
                   sambil memanggil nama — menyuruhnya membuka lembar kedua
                   untuk tahu orang ini naik bus mana adalah pekerjaan yang
                   akhirnya dilewati, dan pembagiannya kembali ke ingatan. */
                'bus' => trim($orang['bus'] ?? '') ?: null,
                /* Nomor kursi ikut, bukan cuma nama busnya.

                   Dulu hanya bus dan kamar yang tercetak, sehingga nomor
                   kursi — satu-satunya hal yang menentukan siapa duduk di
                   mana — tidak pernah sampai ke kertas yang dibawa tour
                   leader. Pembagiannya ada di layar, dan tour leader tetap
                   mengatur tempat duduk dengan tangan di parkiran. */
                'kursi' => trim((string) ($orang['kursi'] ?? '')) ?: null,
                'kamar' => trim($orang['kamar'] ?? '') ?: null,
                /* Jenis kelamin dipakai ringkasan kamar di akhir lembar untuk
                   menandai kamar yang berisi L dan P sekaligus. Resepsionis
                   hotel yang menyerahkan kunci tidak tahu mana yang disengaja
                   (pasangan suami-istri) dan mana yang salah ketik — yang ia
                   butuhkan cuma tanda untuk bertanya. */
                'lp' => trim((string) ($orang['jenis_kelamin'] ?? '')) ?: null,
            ];
            $totalPeserta++;
        }
    }

    ksort($perTitik);

    $perluPerhatian = $kesehatanSemua->filter(fn ($s) => ($s['tingkat_perhatian'] ?? '') === 'tinggi');

    $paket = collect($daftar)->pluck('paket.nama')->filter()->unique();
    $tanggal = collect($daftar)->pluck('tanggal_berangkat')->filter()->unique();
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Manifes Rombongan</title>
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
        /* Kotak absen naik kendaraan. Digambar sebagai kotak kosong berukuran
           cukup untuk dicentang pena di lapangan — bukan karakter ☑ yang
           bergantung pada huruf yang belum tentu ada di berkas PDF. */
        .kotak-absen { width: 13px; height: 13px; border: 1.4px solid {{ $navy }}; font-size: 0; line-height: 0; }
        .tajuk-orang td { padding: 4px 12px; font-size: 7.5px; letter-spacing: 1px;
            text-transform: uppercase; color: #94a3b8; border-bottom: 1px solid #e9eff5; }
        .hitung-naik { padding: 6px 12px 12px; font-size: 9.5px; color: #64748b; }
        .garis-isi { display: inline-block; width: 46px; border-bottom: 1px solid #94a3b8; }
        .awas { background-color: #fff5f5; }
        .cap-awas { color: #b91c1c; font-weight: bold; font-size: 9px; }
        .kotak-awas { background-color: #fff5f5; border-left: 4px solid #dc2626; }
        .kotak-awas td { padding: 11px 18px 12px 20px; }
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
        .kaki { background-color: {{ $navy }}; padding: 8px 30px; font-size: 8px; color: #7fb4d6; }
    </style>
</head>

<body>
    {{-- KOP:MULAI --}}
    <div class="kop-luar">
        <table width="100%" cellpadding="0" cellspacing="0" class="pita">
            <tr>
                @if ($logo)
                    {{-- Keping putih di belakang lambang — lihat orcha-manifest-pdf. --}}
                    <td width="46" valign="middle">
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
                    Manifes Rombongan<br>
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
                    <div class="judul">{{ $paket->count() === 1 ? $paket->first() : 'Gabungan '.$paket->count().' paket' }}</div>
                    <div style="font-size:10px;color:#64748b;padding-top:3px;">
                        {{ $tanggal->count() === 1
                            ? \Carbon\Carbon::parse($tanggal->first())->locale('id')->translatedFormat('l, d F Y')
                            : $tanggal->count().' tanggal keberangkatan' }}
                    </div>
                </td>
                <td align="right">
                    <div class="label">Jumlah</div>
                    <div class="nilai">{{ count($daftar) }} pendaftaran · {{ $totalPeserta }} peserta</div>
                </td>
            </tr>
        </table>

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

        <div style="margin-top:20px;">
            <div class="bagian">Urutan Jemputan &amp; Absen Naik</div>
            <div class="rule"></div>
            {{-- Manifes ini dibawa ke lapangan dan dicoret pena, bukan dibuka di
                 layar. Karena itu absennya berupa kotak kosong di kolom pertama:
                 tim tinggal mencentang siapa yang sudah naik, dan yang belum
                 tercentang saat kendaraan hendak berangkat adalah daftar yang
                 harus ditelepon. --}}
            <div style="font-size:9.5px;color:#64748b;padding-top:6px;">
                Centang kotak di kolom kiri begitu peserta naik kendaraan.
                Yang masih kosong saat hendak berangkat, hubungi nomornya di kolom kanan.
            </div>
        </div>

        @foreach ($perTitik as $titik => $orang)
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:12px;">
                <tr>
                    <td class="titik">
                        {{ $titik }}
                        <span style="font-weight:normal;font-size:9px;color:#a9c9de;">
                            &middot; {{ count($orang) }} orang
                        </span>
                    </td>
                </tr>
            </table>

            <table width="100%" cellpadding="0" cellspacing="0" class="orang">
                <tr class="tajuk-orang">
                    <td width="9%" align="center" class="sempit">Naik</td>
                    <td width="5%" class="sempit">No</td>
                    <td width="21%">Nama peserta</td>
                    <td width="19%">Kesehatan</td>
                    <td width="18%">Kontak darurat</td>
                    <td width="11%">Bus &amp; kamar</td>
                    <td width="17%">Kode &amp; WhatsApp</td>
                </tr>
                @foreach ($orang as $satu)
                    @php
                        $k = $cari($satu['nama']);
                        $awas = ($k['tingkat_perhatian'] ?? '') === 'tinggi';
                    @endphp
                    <tr class="{{ $awas ? 'awas' : '' }}">
                        <td width="9%" align="center" class="sempit">
                            <table cellpadding="0" cellspacing="0" align="center">
                                <tr><td class="kotak-absen">&nbsp;</td></tr>
                            </table>
                        </td>
                        <td width="5%" class="sempit">{{ $loop->iteration }}.</td>
                        {{-- Cap "perhatian" duduk DI BAWAH NAMANYA, bukan di
                             kolom sendiri di ujung kanan.

                             Dulu ia punya kolom 4% sendiri. Selama lebar
                             kolomnya cuma saran, dompdf diam-diam melebarkan
                             kolom itu supaya kata "PERHATIAN" muat — dan
                             pelebaran itu salah satu sebab kolom antar-kelompok
                             tidak pernah segaris: kelompok yang tidak punya
                             peserta berperhatian khusus tidak perlu melebar.
                             Sesudah lebarnya dikunci, 4% itu tinggal ~5px
                             bersih dan capnya tercetak MENURUN, satu huruf per
                             baris.

                             Jadi kolomnya dihapus dan 4%-nya dikembalikan ke
                             kolom yang memang berisi. Tempatnya sekarang tepat
                             di bawah nama orangnya — yang justru lebih dekat
                             ke yang dibaca: "orang INI perlu perhatian", bukan
                             sebuah tanda di tepi kertas yang harus ditarik
                             kembali ke barisnya dengan mata. Latar merah muda
                             barisnya tetap ada sebagai penanda kedua. --}}
                        <td width="21%">
                            <strong style="color:{{ $navy }};">{{ $satu['nama'] }}</strong>
                            @if ($awas)
                                <br><span class="cap-awas">PERHATIAN</span>
                            @endif
                        </td>
                        <td width="19%" style="font-size:10px;">
                            @if ($k)
                                {{ collect([
                                    ($k['usia'] ?? null) ? $k['usia'].' th' : null,
                                    $k['jenis_kelamin'] ?? null,
                                    ($k['golongan_darah'] ?? null) ? 'gol. '.$k['golongan_darah'] : null,
                                ])->filter()->implode(' · ') }}
                            @else
                                <span style="color:#94a3b8;">kesehatan belum diisi</span>
                            @endif
                        </td>
                        <td width="18%" style="font-size:10px;">
                            @if (data_get($k, 'kontak_darurat.hp'))
                                {{ data_get($k, 'kontak_darurat.nama') }} {{ data_get($k, 'kontak_darurat.hp') }}
                            @else
                                <span style="color:#94a3b8;">—</span>
                            @endif
                        </td>
                        {{-- Bus dan kamar di baris yang sama dengan namanya.

                             Yang memegang lembar ini berdiri di parkiran sambil
                             memanggil nama; menyuruhnya membuka lembar kedua untuk
                             tahu orang ini naik bus mana adalah pekerjaan yang
                             akhirnya dilewati, dan pembagiannya kembali ke ingatan. --}}
                        <td width="11%" style="font-size:10px;">
                            @if ($satu['bus'] || $satu['kamar'] || $satu['kursi'])
                                {{ collect([
                                    trim(($satu['bus'] ?? '').($satu['kursi'] ? ' k'.$satu['kursi'] : '')),
                                    $satu['kamar'] ? 'kmr '.$satu['kamar'] : null,
                                ])->filter()->implode(' · ') }}
                            @else
                                <span style="color:#94a3b8;">—</span>
                            @endif
                        </td>

                        {{-- Kode pendaftarannya tetap disebut: kalau ada yang tidak
                             muncul, tour leader tahu harus menelepon siapa. --}}
                        <td width="17%" style="font-size:9px;color:#64748b;">
                            {{ $satu['kode'] }}<br>{{ $satu['wa'] }}
                        </td>
                    </tr>
                @endforeach
            </table>

            {{-- Diisi tangan saat kendaraan hendak berangkat: dua angka yang
                 harus cocok sebelum roda berputar. --}}
            <div class="hitung-naik">
                Sudah naik: <span class="garis-isi">&nbsp;</span> dari {{ count($orang) }} orang
                &nbsp;&middot;&nbsp; Diperiksa oleh: <span class="garis-isi">&nbsp;</span>
            </div>
        @endforeach

        {{-- ===== RINGKASAN BUS & KAMAR, DI AKHIR =====

             Supaya satu lembar ini cukup dibawa.

             Daftar di atas menjawab "siapa naik di mana" — urutan kerja di
             titik jemput. Dua pertanyaan berikutnya datang belakangan dan di
             tempat lain: berapa orang per bus (saat menghitung kepala sebelum
             berangkat) dan siapa sekamar dengan siapa (saat menyerahkan kunci
             di hotel). Tanpa ringkasan ini, keduanya hanya bisa dijawab dengan
             memindai ulang seluruh lembar.

             Berupa ringkasan, bukan tabel baru: yang panjang sudah ada di
             atas, dan mengulanginya utuh membuat lembarnya dua kali lipat
             untuk keterangan yang sama. --}}
        @php
            $semuaOrang = collect($perTitik)->flatten(1);

            $perBus = $semuaOrang->filter(fn ($o) => filled($o['bus'] ?? null))
                ->groupBy(fn ($o) => $o['bus'])->sortKeys();

            $perKamar = $semuaOrang->filter(fn ($o) => filled($o['kamar'] ?? null))
                ->groupBy(fn ($o) => $o['kamar'])->sortKeys();
        @endphp

        @if ($perBus->isNotEmpty() || $perKamar->isNotEmpty())
            <div style="margin-top:22px;">
                <div class="bagian">Ringkasan Bus &amp; Kamar</div>
                <div class="rule"></div>
            </div>

            @if ($perBus->isNotEmpty())
                <table width="100%" cellpadding="0" cellspacing="0" class="orang" style="margin-top:10px;">
                    <tr class="tajuk-orang">
                        <td width="18%">Kendaraan</td>
                        <td width="8%">Orang</td>
                        <td width="74%">Nomor kursi yang terisi</td>
                    </tr>
                    @foreach ($perBus as $bus => $isi)
                        <tr>
                            <td width="18%"><strong>{{ $bus }}</strong></td>
                            <td width="8%">{{ $isi->count() }}</td>
                            <td width="74%" style="font-size:10px;">
                                {{ $isi->filter(fn ($o) => filled($o['kursi'] ?? null))
                                    ->sortBy(fn ($o) => (int) $o['kursi'])
                                    ->map(fn ($o) => $o['kursi'])
                                    ->implode(', ') ?: 'nomor kursinya belum dibagi' }}
                            </td>
                        </tr>
                    @endforeach
                </table>
            @endif

            @if ($perKamar->isNotEmpty())
                <table width="100%" cellpadding="0" cellspacing="0" class="orang" style="margin-top:10px;">
                    <tr class="tajuk-orang">
                        <td width="18%">Kamar</td>
                        <td width="8%">Isi</td>
                        <td width="74%">Penghuni</td>
                    </tr>
                    @foreach ($perKamar as $kamar => $isi)
                        @php
                            // Kamar yang berisi dua jenis kelamin ditandai —
                            // resepsionis hotel yang menyerahkan kunci tidak
                            // tahu mana yang disengaja (pasangan) dan mana yang
                            // salah ketik.
                            $campur = $isi->pluck('lp')->filter()->unique()->count() > 1;
                        @endphp
                        <tr>
                            <td width="18%"><strong>{{ $kamar }}</strong></td>
                            <td width="8%">{{ $isi->count() }}</td>
                            <td width="74%" style="font-size:10px;">
                                {{ $isi->pluck('nama')->implode(', ') }}
                                @if ($campur)
                                    <span style="color:#b45309;font-size:9px;"> — L &amp; P satu kamar, mohon dicek</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
            @endif
        @endif

    </div>

    <div class="kaki-luar">
        <div class="kaki-emas"></div>
        <table width="100%" cellpadding="0" cellspacing="0" class="kaki">
            <tr>
                @if ($logo)
                    <td width="30" valign="middle">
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
                <td align="right" valign="middle" style="font-size:8px;">
                    {{ count($daftar) }} pendaftaran &middot; {{ $totalPeserta }} peserta
                </td>
            </tr>
        </table>
    </div>
</body>

</html>
