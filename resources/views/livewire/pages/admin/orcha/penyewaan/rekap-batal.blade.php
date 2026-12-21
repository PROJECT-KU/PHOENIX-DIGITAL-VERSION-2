@section('title')
Kenapa Sewa Batal || lemon
@stop

<div>
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    <style>
        /* Inline, bukan lewat Vite: public/build masuk .gitignore dan tidak
           ikut ter-deploy. */
        /* .dsb-tabel memaksa min-width: 720px — ukuran untuk tabel daftar
           yang berkolom banyak beserta avatarnya. Dua tabel di layar ini
           berkolom DUA dan TIGA, dan keduanya duduk di kartu yang lebarnya
           ±560px dan ±390px; dengan 720px kolom jumlahnya terdorong ke luar
           pandangan. Tergulir di dalam .table-responsive, jadi
           `gulirMendatar` tetap melapor "tidak" dan ketujuh angka tetap
           nol — kolom yang hilang itu ketahuan dari PNG-nya, bukan dari
           angkanya. */
        .rb-rekap .dsb-tabel { min-width: 0; }
        /* SATU bilah: pil rentang di kiri, dua tanggal di kanan.

           Dulu dua baris terpisah, dan keduanya meninggalkan lubang pada
           layar lebar: barisan pil berhenti di ±740px lalu sisanya kosong,
           dan kedua medan tanggal — yang isinya "21/12/2026" — dibagi rata
           SELEBAR KARTU sehingga masing-masing ±800px, hampir semuanya ruang
           hampa di dalam kotaknya sendiri.

           Sekarang keduanya berebut satu baris: pil menyusut ke isinya,
           kelompok tanggal didorong ke kanan oleh margin-left:auto dan
           dipatok selebar yang memang dibutuhkan tanggal. Di layar sempit
           margin-left:auto tidak berpengaruh dan keduanya menumpuk sendiri. */
        .rb-bilah {
            display: flex; flex-wrap: wrap; align-items: flex-end;
            gap: 10px 18px;
        }
        .rb-rentang { display: flex; flex-wrap: wrap; gap: 8px; }
        .rb-saring { display: flex; flex-wrap: wrap; gap: 12px; margin-left: auto; }
        .rb-saring > div { flex: 0 1 190px; min-width: 0; }

        @media (max-width: 767.98px) {
            /* Dua tanggal membagi barisnya sendiri; dipaksa 190px keduanya
               tidak muat di 390px dan yang kedua turun sendirian. */
            .rb-saring { margin-left: 0; width: 100%; }
            .rb-saring > div { flex: 1 1 calc(50% - 6px); }
        }

        /* Batang di belakang angkanya: perbandingan antar-alasan terbaca
           sekilas, tanpa harus membagi tiap angka dengan jumlahnya. */
        .rb-batang {
            position: relative; height: 8px; border-radius: 99px;
            background: #f1f5f9; overflow: hidden; min-width: 60px;
        }
        .rb-batang i {
            position: absolute; inset: 0 auto 0 0; border-radius: 99px;
            background: linear-gradient(90deg, #f87171, #dc2626);
        }
        .rb-bagian { display: flex; align-items: center; gap: 10px; }
        .rb-bagian .rb-batang { flex: 1 1 auto; min-width: 0; }
        .rb-persen { flex: 0 0 auto; font-size: .82rem; color: #475569; }

        /* Di ponsel tiap baris jadi kartu bertumpuk (aturan .dsb-tabel), dan
           di situ batangnya tinggal ±40px — terlalu pendek untuk
           dibandingkan, dan ia MENDORONG angkanya sampai keluar. Angkanya
           yang bertahan; batang yang tidak bisa dibandingkan hanya memakan
           tempat. */
        @media (max-width: 767.98px) {
            .rb-rekap .rb-batang { display: none; }
            .rb-rekap .rb-bagian { gap: 0; }
        }

        .rb-ket { font-size: .78rem; color: #64748b; line-height: 1.5; }
        .rb-angka { font-variant-numeric: tabular-nums; font-weight: 700; }
    </style>

    @php
        $batal = (int) ($rekap['jumlah_batal'] ?? 0);
        $semua = (int) ($rekap['jumlah_pesanan'] ?? 0);
        // Pembagi nol: rentang tanpa satu pesanan pun bukan galat, tapi
        // "0 dari 0" tidak boleh berubah jadi layar putih.
        $persen = $semua > 0 ? round($batal / $semua * 100, 1) : null;
        $terbanyak = (int) (collect($perAlasan)->max('jumlah') ?: 1);
        /*
         | locale('id') DISEBUT, tidak diandaikan.
         |
         | APP_LOCALE memang 'id', tapi Carbon memegang locale-nya SENDIRI
         | dan tidak ikut dari sana. Tanpa baris ini bulannya berbahasa
         | Inggris: terpotret "Dihitung dari ... sampai 21 Dec 2026" di
         | tengah layar yang seluruhnya berbahasa Indonesia. Layar lain di
         | folder ini sudah menyebutnya satu per satu.
         */
        $tgl = fn ($t) => $t
            ? \Illuminate\Support\Carbon::parse($t)->locale('id')->translatedFormat('j M Y')
            : '—';
    @endphp

    <div class="dsb rb-rekap">

        @if ($galat)
            <div class="dsb-galat">{{ $galat }}</div>
        @endif

        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Kenapa Sewa Batal</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        Satu pesanan yang batal terlihat sebagai kesialan. Dua belas
                        yang batal karena hal yang sama adalah keputusan yang menunggu
                        diambil.
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.penyewaan') }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #0284c7">
                    <i class="bi bi-list-ul"></i><span>Semua penyewaan</span>
                </a>
            </div>
        </header>

        {{-- ===== Saringan ===== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-isi">
                    <div class="rb-bilah">
                    <div class="rb-rentang">
                        @foreach ([
                            ['bawaan', '90 hari terakhir'],
                            ['bulan-ini', 'Bulan ini'],
                            ['bulan-lalu', 'Bulan lalu'],
                            ['tahun-ini', 'Tahun ini'],
                        ] as [$kunci, $label])
                            <button type="button"
                                class="dsb-tombol {{ $this->rentangAktif() === $kunci ? 'is-utama' : 'is-lembut' }}"
                                wire:click="pilihRentang('{{ $kunci }}')">
                                <span>{{ $label }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="rb-saring">
                        <div>
                            <label class="dsb-label">Dari tanggal</label>
                            <input type="date" class="dsb-isian" wire:model.live="dari"
                                value="{{ $dari }}">
                        </div>
                        <div>
                            <label class="dsb-label">Sampai tanggal</label>
                            <input type="date" class="dsb-isian" wire:model.live="sampai"
                                value="{{ $sampai }}">
                        </div>
                    </div>
                    </div>

                    {{-- Jatuh ke rentang yang DIPILIH kalau Orcha belum
                         menjawab atau rentangnya kosong.

                         Tanpa itu kalimatnya berbunyi "Dihitung dari tanggal
                         pesanan DIBUAT, — sampai —." — persis yang terpotret
                         pemilik proyek. Tanda pisah di tempat tanggal terbaca
                         sebagai layar yang rusak, padahal rentangnya ada dan
                         tertulis lengkap di dua medan tepat di atasnya. --}}
                    <p class="rb-ket mt-3 mb-0">
                        Dihitung dari tanggal pesanan DIBUAT,
                        {{ $tgl($rekap['dari'] ?? null) !== '—' ? $tgl($rekap['dari']) : $tgl($dari) }}
                        sampai
                        {{ $tgl($rekap['sampai'] ?? null) !== '—' ? $tgl($rekap['sampai']) : $tgl($sampai) }}.
                        {{-- Kedua medan tanggal memang KOSONG saat "90 hari
                             terakhir" dipilih — bawaannya ditentukan server,
                             satu tempat saja. Tanpa kalimat ini medan yang
                             kosong terbaca sebagai saringan yang belum
                             disetel, padahal rentangnya sedang berlaku dan
                             tertulis persis di kalimat yang sama. --}}
                        Kosongkan keduanya untuk kembali ke 90 hari terakhir.
                    </p>
                </div>
            </div>
        </div>

        {{-- ===== Angka utama =====

             Jumlah batal sendirian tidak berarti apa-apa: 30 pembatalan dari
             1.000 pesanan sehat, dari 60 pesanan gawat. Karena itu pembaginya
             ikut, di baris yang sama. --}}
        <div class="dsb-rak dsb-bagian">
            @foreach ([
                ['Pesanan batal', number_format($batal, 0, ',', '.'), 'bi-x-octagon', '#dc2626',
                    'di rentang ini'],
                ['Dari semua pesanan', number_format($semua, 0, ',', '.'), 'bi-receipt', '#0f766e',
                    'dibuat di rentang yang sama'],
                ['Bagian yang batal', $persen === null ? '—' : $persen.'%', 'bi-percent', '#b45309',
                    $persen === null ? 'belum ada pesanan untuk dibandingkan' : 'dari seluruh pesanan'],
            ] as [$judul, $nilai, $ikon, $warna, $ket])
                {{-- Bentuk ubin angka milik bahasa dasbor, dipakai apa adanya.

                     Dulu .dsb-stat dibungkus lagi oleh .dsb-kartu, dan karena
                     keduanya menggambar tepinya sendiri hasilnya GARIS DI
                     DALAM GARIS — terlihat jelas pada potret 1440px, kartu
                     tengah tampak berbingkai dua. Dipakai langsung sebagai
                     anak rak, ia juga mendapat angka besar, sapuan warna
                     pojok, dan sorotnya — yang semuanya hilang saat kelas
                     teksnya ditulis sendiri (.dsb-label/.dsb-data). --}}
                <article class="dsb-stat k-4" style="--c: {{ $warna }}">
                    <span class="dsb-ikon" style="--c: {{ $warna }}"><i class="bi {{ $ikon }}"></i></span>
                    <p class="dsb-stat-label">{{ $judul }}</p>
                    <p class="dsb-stat-nilai">{{ $nilai }}</p>
                    <p class="dsb-stat-ket"><i class="bi bi-info-circle"></i><span>{{ $ket }}</span></p>
                </article>
            @endforeach
        </div>

        {{-- ===== Rinciannya =====

             Saat rentangnya benar-benar kosong, SATU keadaan kosong selebar
             rak — bukan dua tabel yang sama-sama cuma berisi judul kolom.

             Dua tabel kosong berdampingan mengatakan hal yang sama dua kali
             dengan kalimat yang berbeda, dan keduanya menyisakan badan tabel
             yang menganga di bawah judul kolomnya. Judul kolom tanpa satu
             baris pun juga bukan keterangan: ia menjanjikan isi yang tidak
             ada. Keduanya kembali utuh begitu ada satu pembatalan.

             Dibaca dari count(), bukan dari $batal: pembatalan lama yang
             alasannya belum pernah dicatat membuat $batal > 0 sementara
             kedua rincian ini tetap kosong, dan di situ tabel kosong justru
             MENYESATKAN — terbaca "tidak ada yang batal". --}}
        @if (count($perAlasan) === 0 && count($perVendor) === 0)
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-clipboard-check"></i></span>
                            <p class="dsb-kosong-judul">Tidak ada pembatalan di rentang ini</p>
                            <p class="dsb-kosong-ket">
                                @if ($semua > 0)
                                    {{ number_format($semua, 0, ',', '.') }} pesanan dibuat di rentang
                                    ini dan tidak satu pun dibatalkan.
                                @else
                                    Belum ada pesanan sama sekali di rentang ini — coba lebarkan
                                    tanggalnya dulu sebelum menyimpulkan.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        @else
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-7">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #dc2626"><i class="bi bi-question-octagon"></i></span>
                        <div>
                            <div class="dsb-kartu-judul">Alasannya</div>
                            <div class="dsb-kartu-sub">Yang paling sering lebih dulu.</div>
                        </div>
                    </div>
                </div>
                <div class="dsb-kartu-isi">
                    <div class="dsb-tabel-bungkus">
                        <table class="dsb-tabel">
                            <thead>
                                <tr>
                                    <th style="width: 46%">Alasan</th>
                                    <th style="width: 34%">Seberapa sering</th>
                                    <th style="width: 20%" class="text-end">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($perAlasan as $baris)
                                    <tr>
                                        <td data-judul="Alasan">{{ $baris['label'] ?? ($baris['alasan'] ?? '—') }}</td>
                                        {{-- Batangnya ditemani ANGKANYA.

                                             Sel yang isinya cuma batang terbaca
                                             kosong oleh pembaca layar dan oleh
                                             alat ukur (selKosong=3), dan panjang
                                             batang tanpa angka cuma bisa
                                             dibandingkan, tidak bisa disebutkan:
                                             "yang unitnya tidak ada itu lebih
                                             panjang" bukan kalimat yang bisa
                                             dibawa ke rapat. --}}
                                        <td data-judul="Seberapa sering">
                                            <div class="rb-bagian">
                                                <span class="rb-batang">
                                                    <i style="width: {{ max(4, round(((int) ($baris['jumlah'] ?? 0)) / $terbanyak * 100)) }}%"></i>
                                                </span>
                                                <span class="rb-angka rb-persen">
                                                    {{ $batal > 0 ? round(((int) ($baris['jumlah'] ?? 0)) / $batal * 100) : 0 }}%
                                                </span>
                                            </div>
                                        </td>
                                        <td data-judul="Jumlah" class="text-end rb-angka">{{ number_format((int) ($baris['jumlah'] ?? 0), 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center rb-ket py-4">
                                            Tidak ada pembatalan di rentang ini. Kalau itu terasa
                                            ganjil, periksa rentang tanggalnya dulu.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ===== Per vendor =====

                 HANYA sebab yang asalnya dari vendor — unit tidak ada, vendor
                 membatalkan, unit rusak. Penyewa yang membatalkan sendiri bukan
                 salah vendornya, dan angka yang mencampur keduanya akan dipakai
                 memutuskan hubungan kerja dengan vendor yang tidak bersalah. --}}
            <div class="dsb-kartu k-5">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #b45309"><i class="bi bi-building-x"></i></span>
                        <div>
                            <div class="dsb-kartu-judul">Yang asalnya dari vendor</div>
                            <div class="dsb-kartu-sub">Penyewa yang batal sendiri tidak ikut dihitung di sini.</div>
                        </div>
                    </div>
                </div>
                <div class="dsb-kartu-isi">
                    <div class="dsb-tabel-bungkus">
                        <table class="dsb-tabel">
                            <thead>
                                <tr>
                                    <th style="width: 70%">Vendor</th>
                                    <th style="width: 30%" class="text-end">Batal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($perVendor as $baris)
                                    <tr>
                                        <td data-judul="Vendor">{{ $baris['nama'] ?? '— belum ditentukan —' }}</td>
                                        <td data-judul="Batal" class="text-end rb-angka">{{ number_format((int) ($baris['jumlah'] ?? 0), 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center rb-ket py-4">
                                            Belum ada pembatalan yang asalnya dari vendor.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Penangan skrip bersama layar Orcha. Dimuat lewat livewire:initialized
         saja, ia hanya jalan sekali per muat penuh — halaman yang dibuka lewat
         wire:navigate kehilangan penangannya, dan F5 menyembunyikan
         gejalanya. --}}
    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
