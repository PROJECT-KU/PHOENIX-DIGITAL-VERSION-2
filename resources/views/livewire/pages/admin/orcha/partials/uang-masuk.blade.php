{{--
 | Kartu "Uang Masuk": tiap bukti pembayaran satu per satu.
 |
 | SATU partial untuk detail pendaftaran trip dan detail penyewaan kendaraan.
 | Diminta pemilik proyek 26 Des 2026: "saat pembayaran di bantu admin maka
 | pembayaran transfer maupun doku tetap masuk ke tabs bukti pembayaran supaya
 | ter rekap semua nya seperti pendaftaran trip".
 |
 | Disalin, kartu ini akan menyimpang: bentuknya sudah melewati belasan
 | putaran koreksi — kolom gambar yang dibuang karena tiga nominal berjajar
 | pada tiga tepi kiri berbeda, enam baris lepas yang disatukan jadi satu
 | petak, deret penanda yang menggantikan tiga baris berlubang. Salinan kedua
 | tidak akan ikut melewati satu pun dari itu.
 |
 | Yang DIKIRIM pemanggil:
 |   $pembayaran    larik baris pembayaran dari Orcha (BarisPembayaran)
 |   $kode          kode pesanan, untuk menyaring halaman /pembayaran
 |   $tagihan       posisi tagihan, untuk kaki kartunya
 |   $sebutanCatat  nama tombol pencatat di layar itu — dua layar menamainya
 |                  berbeda, dan kalimat yang menyuruh menekan tombol yang
 |                  tidak ada di layar ini membuat orang mencarinya
 |   $dikembalikan  (pilihan, bawaan 0) uang yang SUDAH dikirim balik ke
 |                  pelanggan. Tanpa ini kaki kartu tetap berbunyi "Sudah
 |                  diterima Rp X" sesudah uangnya keluar lagi
 |   $dibatalkan    (pilihan, bawaan false) pesanannya batal. Dipakai saat
 |                  angka kembaliannya belum ada di mana pun — lebih baik
 |                  menyebut keadaannya daripada diam
 --}}

@php
    /*
     | Alamat bukti dihitung DI SINI, satu kali untuk kedua layar.
     |
     | Berkasnya duduk di disk privat Orcha, jadi jalur mentah yang dipasang
     | apa adanya ke <img> menunjuk lemon dan berakhir 404 — yang terlihat
     | admin cuma ikon gambar rusak, tanpa satu pun pesan galat.
     |
     | Dulu dihitung di layar pemanggilnya dan dikirim sebagai penutup. Begitu
     | layar kedua ikut memakai kartu ini, dua layar menghitung satu hal yang
     | sama dengan dua cara yang berbeda — dan di repo ini yang kedua selalu
     | tertinggal saat yang pertama dibetulkan.
     */
    $asalOrcha = rtrim(str_replace('/api/v1', '', (string) config('orcha.url')), '/');
    $tautanBukti = fn ($jalur) => $jalur
        ? (str_starts_with($jalur, 'http') ? $jalur : $asalOrcha.$jalur)
        : null;
@endphp

@once
    <style>
        /* Gaya kartu ini IKUT partialnya, bukan tertinggal di layar asalnya.

           Sampai 26 Des 2026 ketiga blok di bawah hidup di
           pendaftaran/detail.blade.php. Memakai kartunya di layar sewa tanpa
           memindahkannya berarti kartu yang sama tergambar berbeda di dua
           layar — lencana persegi, kaki tanpa latar — dan tidak ada satu pun
           uji markah yang mengeluh, karena kelasnya memang tertulis. */

        /* Lencana keadaan pembayaran: bentuk Bootstrap dilepas, warnanya tetap
           dari .orcha-lencana-bayar-* supaya satu arti satu warna di seluruh
           panel Orcha. */
        .pd-lencana-bayar { border-radius: 999px; padding: 5px 10px; font-size: .72rem; font-weight: 700; }

        /* ===== Kaki kartu pembayaran =====
           Tiga angka penutup, ditambat ke dasar kartu oleh is-tegak. */
        /* Jarak sebelum kaki kartu dipasang dari ATAS — pada baris terakhir,
           bukan pada kakinya sendiri.

           Kakinya sudah meminta `margin-top: 16px` di bawah ini, dan permintaan
           itu TIDAK PERNAH SAMPAI: `.dsb-kartu-isi.is-tegak > :last-child`
           menyetel `margin-top: auto` dengan kekhususan yang sama persis dan
           dimuat lebih dulu — auto yang menang. Di kartu yang punya kelebihan
           tinggi, auto mendorong kaki ke dasar dan jaraknya kebetulan ada. Di
           kartu yang pas setinggi isinya — satu pembayaran saja — tidak ada
           kelebihan tinggi, auto jadi NOL, dan kakinya menempel rapat ke petak
           pembayaran terakhir. Itu yang terlihat di tangkapan layar pemilik
           proyek.

           Dipasang di baris terakhir supaya `margin-top: auto` tetap hidup:
           dorongan ke dasar itu sengaja, ia yang mencegah petak putih di kaki
           kartu yang direntangkan setinggi tetangganya. Margin tidak saling
           meluruh di dalam flex, jadi keduanya berlaku — 16px sebagai LANTAI,
           auto sebagai dorongan. */
        .orcha-bayar-baris:has(+ .pd-kaki-bayar) { margin-bottom: 16px; }

        .pd-kaki-bayar {
            margin-top: 16px; padding: 13px 15px; border-radius: 13px;
            background: #f8fafc; border: 1px solid var(--dsb-tepi);
            display: flex; flex-direction: column; gap: 7px; font-size: .82rem;
        }
        .pd-kaki-bayar .baris { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; }
        .pd-kaki-bayar .baris > span:first-child { color: var(--dsb-redup); }
        .pd-kaki-bayar strong { font-variant-numeric: tabular-nums; }
        /* Nominal di kanan tidak boleh pecah dua baris. Terukur 26 Des 2026 di
           390px: kode unik tergambar "Rp" di baris satu dan "889" di baris dua,
           karena keterangannya panjang dan kedua sisi sama-sama boleh menyusut.
           Angka uang yang pecah dibaca sebagai dua angka. */
        .pd-kaki-bayar .baris > :last-child { white-space: nowrap; flex-shrink: 0; }
        .pd-kaki-bayar .is-redup { font-size: .76rem; color: #94a3b8; }
        .pd-kaki-bayar .is-redup em { font-style: normal; }
        .pd-kaki-bayar .is-lunas strong { color: #15803d; }
        .pd-kaki-bayar .is-kembali strong { color: #b45309; }
        .pd-kaki-bayar .is-bersih { border-top: 1px dashed #e2e8f0; padding-top: 8px; }
        .pd-kaki-bayar .is-kurang strong { color: #b45309; }
        .pd-kaki-bayar .baris + .baris:last-child { border-top: 1px dashed #e2e8f0; padding-top: 8px; }
    </style>
@endonce

            <div class="dsb-rak dsb-bagian" x-show="tab === 'uang'" x-cloak>
                <div class="dsb-kartu k-12" id="bg-pembayaran">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-cash-stack"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Uang Masuk</h2>
                                <span class="dsb-kartu-sub">Tiap transfer yang sudah tercatat</span>
                            </span>
                        </div>
                        <a href="{{ route('admin.orcha.pembayaran', ['cari' => $kode]) }}"
                            class="dsb-tombol is-lembut" style="--ikon: #0284c7"
                            title="Halaman pembayaran, sudah tersaring ke pemesanan ini">
                            <i class="bi bi-list-check"></i><span>Buka daftarnya</span>
                        </a>
                    </div>
                    <div class="dsb-kartu-isi is-tegak">

                    @php
                        /*
                         | Total kode unik seluruh pemesanan ini.
                         |
                         | Kode unik TIDAK mengurangi tagihan — ia penanda, bukan
                         | cicilan. Tetapi uangnya nyata masuk ke rekening, dan
                         | selisih antara "uang diterima" dan "masuk ke tagihan"
                         | itulah yang bikin admin ragu saat mencocokkan dengan
                         | dashboard DOKU. Dijumlahkan sekali di sini supaya
                         | selisihnya punya angka, bukan jadi teka-teki.
                         */
                        $totalKodeUnik = collect($pembayaran)
                            ->sum(fn ($b) => (int) ($b['rincian']['kode_unik'] ?? 0));
                        $totalDiterima = collect($pembayaran)
                            ->where('status', 'diterima')
                            ->sum(fn ($b) => (int) ($b['rincian']['total'] ?? $b['nominal']));

                        // Dua keterangan pilihan: pemanggil yang punya angkanya
                        // mengirim angkanya, yang cuma tahu keadaannya mengirim
                        // benderanya. Bawaan keduanya berarti "tidak ada yang
                        // keluar" — bukan "belum diperiksa".
                        $uangKembali = (int) ($dikembalikan ?? 0);
                        $pesananBatal = (bool) ($dibatalkan ?? false);
                    @endphp

                    @forelse ($pembayaran as $bayar)
                        @php
                            $lewatGerbang = ($bayar['kanal'] ?? 'transfer') === 'doku';
                            // Dibayar dari titipan pelanggan: tidak ada uang yang
                            // berpindah rekening hari itu, jadi tidak ada mutasi yang
                            // bisa dicocokkan dan tidak ada bukti yang bisa dilampirkan.
                            $dariTitipan = ($bayar['kanal'] ?? '') === 'saldo';
                            // Dibaca di dua tempat sekarang — baris keterangan
                            // (nomor tagihan) dan rak pecahan — jadi diambil sekali
                            // di sini, bukan di dalam @if seperti dulu.
                            $rincian = $bayar['rincian'] ?? null;
                        @endphp

                        {{-- Satu pembayaran = satu PETAK, bukan tumpukan baris lepas.

                             Bentuk lamanya enam baris beruntun yang masing-masing
                             bergaya sendiri — angka besar, keping jingga, tulisan ungu
                             berikon, rumus berkeping dua warna, kode mono, lalu kutipan
                             abu — dipisah dari pembayaran berikutnya cuma oleh satu
                             garis. Yang terbaca bukan "satu pembayaran" melainkan enam
                             hal yang kebetulan bertumpuk, dan semuanya merapat ke kiri
                             sementara lebih dari separuh lebar kartunya kosong. --}}
                        {{-- Tidak ada kolom gambar di kiri, jadi tiap baris MULAI DI
                             TEMPAT YANG SAMA.

                             Dulu kolom itu ada, tetapi hanya untuk transfer manual —
                             pembayaran gerbang dan titipan saldo tidak menempatinya,
                             dan sengaja: kotak apa pun di sana terbaca sebagai tempat
                             gambar, lalu admin mencari berkas yang memang tidak akan
                             pernah ada. Akibatnya terukur di tangkapan layar: tiga
                             nominal berjajar ke bawah pada tiga tepi kiri yang
                             berbeda, selisih 80px, pada kartu yang justru sedang
                             dirapikan.

                             Buktinya tidak hilang, ia pindah ke deret penanda sebagai
                             keping — lihat di bawah. Yang hilang cuma pratinjau 80px
                             yang memang tidak pernah terbaca tanpa diperbesar. --}}
                        <div class="orcha-bayar-baris">
                                {{-- Nominal yang MASUK TAGIHAN, dan itu yang paling besar
                                     di baris ini. Untuk pembayaran gerbang ia berbeda
                                     dari uang yang diterima — pecahannya menyusul di
                                     bawah, tetapi yang pertama ditangkap mata harus
                                     angka yang menggerakkan sisa tagihan. --}}
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <span class="orcha-nominal-utama">{{ $bayar['nominal_formatted'] }}</span>
                                    <span class="badge orcha-lencana-bayar-{{ $bayar['status'] }} pd-lencana-bayar">
                                        {{ $bayar['status_label'] }}
                                    </span>
                                </div>

                                {{-- SATU deret keterangan, bukan tiga baris sendiri-sendiri.

                                     Jenisnya tetap keping berwarna dan tanggalnya tetap
                                     redup: jenis yang menentukan arti baris ini — uang
                                     muka, angsuran, dan pelunasan menggerakkan status
                                     pesanan dengan cara berbeda — sedangkan tanggalnya
                                     cuma keterangan.

                                     Jenis, tanggal, metode, dan nomor tagihan semuanya
                                     penanda — bukan angka — jadi tempatnya sama dan
                                     bacanya sekali lirik. Dulu ketiganya baris terpisah
                                     yang masing-masing berhenti di sepertiga lebar
                                     kartu, jadi tiga lubang bertumpuk di kanannya. --}}
                                <div class="orcha-bayar-meta">
                                    <span class="jenis jenis-{{ $bayar['jenis'] }}">{{ $bayar['jenis_label'] }}</span>
                                    <span class="tgl">
                                        {{ $bayar['tanggal_transfer'] ? \Carbon\Carbon::parse($bayar['tanggal_transfer'])->locale('id')->translatedFormat('d M Y') : '—' }}
                                    </span>
                                {{-- Untuk pembayaran gerbang, yang berguna bukan
                                     "a.n. siapa" — nama itu nama pemesannya sendiri —
                                     melainkan pecahan angkanya. --}}
                                @if ($lewatGerbang)
                                    {{-- Metodenya naik ke sini, menggantikan kolom
                                         gambar yang sudah tidak ada. --}}
                                    {{-- Metodenya berwarna merek, bukan abu.

                                         Ia satu-satunya keterangan yang menggantikan
                                         kolom gambar yang sudah dihapus — kalau ikut
                                         redup seperti sisanya, kolom itu terbaca
                                         kosong begitu saja. --}}
                                    <span class="orcha-metode-bayar">
                                        <i class="bi bi-lightning-charge-fill"></i>
                                        {{ $bayar['bank_pengirim'] }}
                                    </span>

                                    @if ($rincian)
                                        <span class="orcha-nomor-tagihan">
                                            <i class="bi bi-receipt-cutoff"></i> {{ $rincian['invoice'] }}
                                        </span>
                                    @endif

                                @elseif ($dariTitipan)
                                    {{-- Ikonnya dompet, bukan bank, dan tidak ada
                                         "a.n." di belakangnya.

                                         Baris ini bukan transfer: uangnya sudah lama di
                                         kas kami, dari pesanan yang disebut di catatan
                                         admin di bawah. Ikon bank membuat admin membuka
                                         mutasi rekening mencari uang masuk yang memang
                                         tidak akan pernah ada di sana. --}}
                                    <span class="orcha-metode-bayar">
                                        <i class="bi bi-wallet2"></i>
                                        Titipan saldo
                                    </span>
                                @else
                                    {{-- Jalur manual: banknya adalah METODE-nya, jadi
                                         diberi bobot yang sama dengan metode gerbang.
                                         Nama pengirim tetap redup — ia yang dicocokkan
                                         saat ragu, bukan yang dipindai sekilas. --}}
                                    <span class="orcha-metode-bayar bank">
                                        <i class="bi bi-bank"></i>
                                        {{ $bayar['bank_pengirim'] }}
                                        <span class="atas-nama">a.n. {{ $bayar['atas_nama_pengirim'] }}</span>
                                    </span>

                                    {{-- Bukti transfer: keping, bukan kolom.

                                         Hanya cabang ini yang punya bukti. Gerbang dan
                                         titipan tidak kehilangan apa pun — di gerbang
                                         angkanya dicocokkan lewat nomor tagihan, di
                                         titipan tidak ada uang yang berpindah rekening
                                         hari itu — jadi keduanya tidak menyebut bukti
                                         sama sekali, bukan menyebutnya "tidak ada". --}}
                                    {{-- Bukti yang PERNAH diganti.

                                         Disebut di barisnya, bukan cuma di layar
                                         cek: yang membuka layar cek adalah orang
                                         yang sudah curiga, sedangkan yang perlu
                                         tahu justru orang yang belum. Riwayatnya
                                         sendiri dibaca di sana. --}}
                                    {{-- Dibalik jadi "0 <" — BUKAN gaya penulisan.
                                         Penyisip penanda morph Livewire melewati
                                         sebuah percabangan bila teks sesudahnya,
                                         sampai "<" berikutnya, memuat ">". Ditulis
                                         begini, pemindaiannya berhenti tepat di "<"
                                         ini. Artinya sama persis. --}}
                                    @if (0 < count($bayar['bukti_riwayat'] ?? []))
                                        <span class="orcha-bukti-keping is-ganti"
                                            title="Buktinya pernah diganti — riwayatnya ada di layar cek">
                                            <i class="bi bi-arrow-repeat"></i>
                                            <span>Bukti pernah diganti ({{ count($bayar['bukti_riwayat']) }})</span>
                                        </span>
                                    @endif

                                    @if ($bayar['bukti'])
                                        {{-- Dibuka menumpang di halaman ini, bukan di tab
                                             baru: admin yang sedang mencocokkan
                                             pembayaran tidak perlu kehilangan posisi
                                             gulungnya. --}}
                                        <span class="orcha-bukti-keping">
                                            <img src="{{ $tautanBukti($bayar['bukti']) }}" alt="Bukti transfer"
                                                data-bukti="{{ $tautanBukti($bayar['bukti']) }}"
                                                data-bukti-keterangan="{{ $bayar['nominal_formatted'] }} · {{ $bayar['jenis_label'] }} · {{ $bayar['bank_pengirim'] }} a.n. {{ $bayar['atas_nama_pengirim'] }}">
                                            Lihat bukti
                                        </span>
                                    @else
                                        {{-- Disebutkan apa adanya: di sini memang ADA yang
                                             hilang, dan admin yang mencocokkan mutasi
                                             perlu tahu ia tidak akan menemukannya. --}}
                                        <span class="orcha-bukti-keping is-kosong">
                                            <i class="bi bi-image"></i>
                                            <span>Tanpa bukti</span>
                                        </span>
                                    @endif
                                @endif

                                {{-- Jalan ke layar ceknya, dari BARISNYA.

                                     Tanpa ini baris berlencana "Menunggu dicek"
                                     tidak bisa ditekan: admin menekan "Buka
                                     daftarnya" di kepala kartu, lalu mencari ulang
                                     baris yang barusan ia lihat. Tiga langkah untuk
                                     pekerjaan satu klik — dan idnya sudah ada di
                                     tangannya sejak tadi.

                                     Ada di SEMUA kanal, bukan cuma transfer. Baris
                                     gerbang pun kadang perlu diubah statusnya
                                     (sengketa, dana dikembalikan), dan di situlah
                                     satu-satunya tempat melakukannya. --}}
                                @if ($bayar['id'] ?? null)
                                    <a class="orcha-bayar-cek"
                                        href="{{ route('admin.orcha.pembayaran.cek', $bayar['id']) }}"
                                        wire:navigate
                                        title="Buka layar ceknya — ubah status, lampirkan bukti, kabari pelanggan">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                        <span>Buka ceknya</span>
                                    </a>
                                @endif
                                </div>

                                {{-- Pecahan nominal jadi TIGA PETAK yang mengisi lebar.

                                     Dulu satu rumus sebaris, "Dibayar Rp 203.304 =
                                     Rp 202.500 + kode unik 804" — terbaca sebagai
                                     kalimat, persis yang tidak diinginkan, dan
                                     berhenti di separuh lebar kartu. Sebagai petak
                                     berlabel, ketiganya punya pertanyaannya sendiri:
                                     berapa yang masuk rekening, berapa yang mengurangi
                                     tagihan, berapa yang cuma penanda.

                                     Warnanya tetap per peran — itu yang mencegah kode
                                     unik terbaca sebagai uang yang mengurangi tagihan.

                                     Labelnya "Dibayar", bukan "Diterima": lencana
                                     status di kanan atas sudah berbunyi DITERIMA dan
                                     artinya lain sama sekali — yang satu keadaan
                                     catatannya, yang satu uang yang masuk. --}}
                                @if ($lewatGerbang && $rincian)
                                    <div class="orcha-pecah-rak">
                                        <div class="petak">
                                            <span class="lbl">Dibayar</span>
                                            <strong class="nilai">Rp {{ number_format($rincian['total'], 0, ',', '.') }}</strong>
                                            <span class="ket">masuk rekening</span>
                                        </div>
                                        <div class="petak is-pokok">
                                            <span class="lbl">Masuk tagihan</span>
                                            <strong class="nilai">Rp {{ number_format($rincian['pokok'], 0, ',', '.') }}</strong>
                                            <span class="ket">mengurangi sisa</span>
                                        </div>
                                        <div class="petak is-unik">
                                            <span class="lbl">Kode unik</span>
                                            <strong class="nilai">Rp {{ number_format($rincian['kode_unik'], 0, ',', '.') }}</strong>
                                            <span class="ket">penanda, bukan cicilan</span>
                                        </div>
                                    </div>
                                @endif

                                {{-- Catatan admin diredam menjadi baris terakhir yang
                                     paling ringan. Ia keterangan, bukan angka — dan
                                     baris yang seberat angkanya membuat mata berhenti
                                     di tempat yang salah. --}}
                                {{-- Catatan dari PELANGGAN.

                                     Dikirim Orcha sejak awal dan tidak pernah
                                     digambar di sini — padahal kalimat inilah yang
                                     menjelaskan nominal yang kelihatan ganjil
                                     ("sisanya menyusul besok pagi"). Tanpa itu
                                     admin membuka layar lain untuk membaca sesuatu
                                     yang sudah ada di tangannya.

                                     Labelnya menyebut SIAPA yang menulis. Dua
                                     kutipan beruntun tanpa nama penulis membuat
                                     catatan pelanggan terbaca sebagai keputusan
                                     admin, dan itu salah ke arah yang berbahaya. --}}
                                @if ($bayar['catatan'] ?? null)
                                    <div class="orcha-catatan-baris is-pelanggan">
                                        <span class="lbl">Catatan pelanggan</span>
                                        {{ $bayar['catatan'] }}
                                    </div>
                                @endif

                                @if ($bayar['catatan_admin'])
                                    <div class="orcha-catatan-baris">
                                        <span class="lbl">Catatan admin</span>
                                        {{ $bayar['catatan_admin'] }}
                                    </div>
                                @endif
                        </div>
                    @empty
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-cash-coin"></i></span>
                            <p class="dsb-kosong-judul">Belum ada uang yang masuk</p>
                            <p class="dsb-kosong-ket">
                                Begitu transfer tercatat — dari pelanggan sendiri maupun yang
                                Anda catat lewat <em>{{ $sebutanCatat }}</em> — barisnya muncul di sini.
                            </p>
                        </div>
                    @endforelse

                    {{-- Kaki kartu: penutup hitungan, ditambat ke DASAR kartu.

                         Dua gunanya sekaligus. Yang pertama menutup pertanyaan
                         "jadi totalnya berapa" tanpa menyuruh admin menjumlah
                         sendiri baris-baris di atasnya. Yang kedua mengisi kaki
                         kartu yang — karena kartu di sebelahnya lebih panjang —
                         kalau dibiarkan jadi petak putih sepertiga kartu.

                         Kode unik disebut hanya bila memang ada. Inilah selisih
                         antara uang yang masuk rekening dan angka yang mengurangi
                         tagihan; tanpa baris ini, admin yang mencocokkan dengan
                         dasbor DOKU menemukan selisih beberapa ribu dan tidak
                         punya cara tahu itu wajar. --}}
                    @if ($pembayaran !== [])
                        <div class="pd-kaki-bayar">
                            <div class="baris">
                                <span>Sudah diterima</span>
                                <strong>Rp {{ number_format($totalDiterima, 0, ',', '.') }}</strong>
                            </div>
                            @if (0 < $totalKodeUnik)
                                <div class="baris is-redup">
                                    <span>Di antaranya kode unik <em>(penanda, bukan cicilan)</em></span>
                                    <span>Rp {{ number_format($totalKodeUnik, 0, ',', '.') }}</span>
                                </div>
                            @endif

                            {{-- Uang yang KELUAR LAGI.

                                 Tanpa baris ini kaki kartu tetap berbunyi "Sudah
                                 diterima Rp 500.889" sesudah sebagian uangnya
                                 dikirim balik ke pelanggan — angka yang benar
                                 untuk pertanyaan yang tidak sedang ditanyakan.
                                 Yang ditanyakan admin saat pesanan dibatalkan
                                 adalah berapa yang MASIH ada di kami.

                                 Hitungannya tidak menyentuh tagihan: itu milik
                                 Orcha, dan dua tempat yang menghitung sisa dengan
                                 cara berbeda sudah pernah menerbitkan tombol untuk
                                 sesuatu yang pasti ditolak 422. --}}
                            @if (0 < $uangKembali)
                                <div class="baris is-kembali">
                                    <span>Dikembalikan ke pelanggan</span>
                                    <strong>− Rp {{ number_format($uangKembali, 0, ',', '.') }}</strong>
                                </div>
                                <div class="baris is-bersih">
                                    <span>Masih ada di kami</span>
                                    <strong>Rp {{ number_format(max(0, $totalDiterima - $uangKembali), 0, ',', '.') }}</strong>
                                </div>
                            @elseif ($pesananBatal)
                                {{-- Angkanya belum ada di mana pun untuk jenis
                                     pesanan ini. Menyebut keadaannya tetap lebih
                                     baik daripada diam: pembaca yang melihat "Sudah
                                     diterima" tanpa keterangan apa pun akan
                                     menyimpulkan uangnya masih utuh di kami. --}}
                                <div class="baris is-redup">
                                    <span>Pesanan ini dibatalkan — berapa yang kembali
                                        dihitung di rekap pembatalannya</span>
                                    <span>—</span>
                                </div>
                            @endif
                            <div class="baris {{ ($tagihan['lunas'] ?? false) ? 'is-lunas' : 'is-kurang' }}">
                                <span>{{ ($tagihan['lunas'] ?? false) ? 'Tidak ada sisa' : 'Masih ditunggu' }}</span>
                                <strong>{{ ($tagihan['lunas'] ?? false) ? 'Lunas' : ($tagihan['sisa_teks'] ?? '—') }}</strong>
                            </div>
                        </div>
                    @endif
                    </div>
                </div>
            </div>
