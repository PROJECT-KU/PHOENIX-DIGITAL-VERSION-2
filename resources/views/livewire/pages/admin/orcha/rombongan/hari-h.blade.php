@section('title')
Absensi Hari H || lemon
@stop

<div>
    @include('livewire.pages.admin.orcha.partials.gaya')

    {{-- Gayanya ditulis di sini, bukan di berkas Vite.

         Dua sebab, dan yang kedua yang menentukan: aset build tidak ikut
         deploy di server ini, jadi CSS dari Vite tidak sampai ke peramban —
         dan layar yang dipakai di parkiran tidak boleh kehilangan rupanya di
         tempat yang justru paling sulit diperbaiki. --}}
    <style>
        /* Baris absen dibuat BESAR, bukan padat.

           Yang mengetuknya berdiri, bergerak, satu tangan, kadang sambil
           memegang berkas. Baris tabel setinggi 32px di ponsel berarti ketukan
           yang meleset ke baris sebelahnya — dan centang pada orang yang salah
           di hari H adalah kesalahan yang tidak ketahuan sampai busnya kurang
           satu orang. Target ketuknya >= 44px. */
        .hh-baris {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .7rem .85rem;
            border: 1px solid #e2e8f0;
            border-radius: .9rem;
            margin-bottom: .5rem;
            background: #fff;
        }

        .hh-baris.is-hadir {
            background: #f0fdf4;
            border-color: #bbf7d0;
        }

        /* Tombolnya persegi besar dan BERWARNA SEJAK AWAL, tidak menunggu
           hover: layar ini dipakai di ponsel, dan di sana hover tidak ada. */
        .hh-ketuk {
            flex: 0 0 auto;
            width: 52px;
            height: 52px;
            border-radius: .8rem;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #64748b;
            font-size: 1.4rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background .15s, border-color .15s, color .15s;
        }

        .hh-ketuk.is-hadir {
            background: #16a34a;
            border-color: #15803d;
            color: #fff;
        }

        .hh-nama {
            font-weight: 700;
            font-size: .95rem;
            line-height: 1.25;
        }

        .hh-ket {
            font-size: .76rem;
            color: #64748b;
        }

        /* Palang jumlah hadir, lengket di atas: angka itu yang ditanya terus
           ("sudah berapa?"), dan menggulir ke atas untuk melihatnya berarti
           kehilangan posisi di daftar 44 nama. */
        .hh-palang {
            position: sticky;
            top: 0;
            z-index: 5;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: .9rem;
            padding: .75rem .9rem;
            margin-bottom: .75rem;
            box-shadow: 0 6px 18px rgba(15, 23, 42, .06);
        }

        .hh-angka-besar {
            font-size: 1.6rem;
            font-weight: 800;
            line-height: 1;
        }

        .hh-pil {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .45rem .8rem;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            background: #fff;
            font-size: .82rem;
            font-weight: 600;
            color: #334155;
            min-height: 40px;
        }

        .hh-lencana-kuning {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            font-size: .7rem;
            font-weight: 700;
            padding: .28rem .6rem;
            border-radius: 99px;
            white-space: nowrap;
            color: #8a6410;
            background: #fef3c7;
        }

        .hh-pil.is-aktif {
            background: #0f172a;
            border-color: #0f172a;
            color: #fff;
        }
    </style>

    <div class="container-fluid">
        @include('livewire.pages.admin.orcha.partials.kepala', [
            'judul' => 'Absensi Hari H',
            'keterangan' => 'Siapa saja di rombongan ini, dan siapa yang sudah naik.',
        ])

        {{-- Palang jumlah: satu angka yang ditanya terus-menerus. --}}
        <div class="hh-palang">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <div class="hh-angka-besar">
                        {{ $ringkasan['hadir'] ?? 0 }}
                        <span class="text-muted" style="font-size:1rem;font-weight:600">
                            dari {{ $ringkasan['peserta'] ?? 0 }} naik
                        </span>
                    </div>
                    <div class="hh-ket">
                        {{ $keberangkatan['paket']['nama'] ?? 'Rombongan' }} ·
                        {{ $keberangkatan['rentang_tanggal'] ?? '—' }} ·
                        {{ $ringkasan['pesanan'] ?? 0 }} pemesanan
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    {{-- Dua peringatan yang keduanya menentukan boleh atau tidaknya
                         bus jalan, dan keduanya dijawab DI SINI supaya yang
                         memegang daftar tidak membuka layar lain satu per satu
                         sambil bus menunggu. --}}
                    @if (($ringkasan['kursi_tanpa_nama'] ?? 0) > 0)
                        <span class="hh-lencana-kuning">
                            <i class="bi bi-person-dash"></i>
                            {{ $ringkasan['kursi_tanpa_nama'] }} kursi belum bernama
                        </span>
                    @endif

                    @if (($ringkasan['pesanan_belum_lunas'] ?? 0) > 0)
                        <span class="orcha-lencana-awas">
                            <i class="bi bi-cash-coin"></i>
                            {{ $ringkasan['pesanan_belum_lunas'] }} pesanan belum lunas ·
                            {{ $ringkasan['sisa_tagihan_teks'] ?? 'Rp 0' }}
                        </span>
                    @endif

                    <a href="{{ route('admin.orcha.pembagian', $keberangkatanId) }}" wire:navigate
                        class="orcha-btn orcha-btn-lembut orcha-btn-kecil">
                        <i class="bi bi-grid-3x3"></i> Kursi &amp; kamar
                    </a>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body p-3">
                <div class="row g-2">
                    <div class="col-12">
                        @include('livewire.pages.admin.orcha.partials.cari', ['petunjuk' => 'Cari nama, pemesan, atau kode...'])
                    </div>

                    {{-- Pil, bukan dropdown, dan membungkus ke baris berikutnya.

                         Satu ketuk langsung ke bus yang diurus, tanpa membuka
                         pemilih dulu. Tautannya juga bisa dikirim ke tour leader
                         masing-masing bus lewat WhatsApp: satu orang satu bus, dan
                         daftar 88 nama di ponsel membuatnya menggulir mencari orang
                         yang sudah berdiri di depannya. --}}
                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button type="button" wire:click="$set('filterBus', '')"
                            class="hh-pil {{ $filterBus === '' ? 'is-aktif' : '' }}">
                            Semua bus
                        </button>

                        @foreach ($pilihanBus as $bus)
                            <button type="button" wire:click="$set('filterBus', @js($bus))"
                                class="hh-pil {{ $filterBus === $bus ? 'is-aktif' : '' }}">
                                {{ $bus }}
                            </button>
                        @endforeach

                        <button type="button" wire:click="$toggle('hanyaBelum')"
                            class="hh-pil {{ $hanyaBelum ? 'is-aktif' : '' }}">
                            <i class="bi bi-hourglass-split"></i>
                            Belum naik ({{ $ringkasan['belum_hadir'] ?? 0 }})
                        </button>

                        @if ($this->adaSaringan())
                            <button type="button" wire:click="bersihkanSaringan" class="hh-pil">
                                <i class="bi bi-x-lg"></i> Bersihkan
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Jumlah SETELAH disaring, disebut terpisah: "12 dari 44" pada
                     daftar yang sedang disaring per bus terbaca sebagai seluruh
                     rombongan. --}}
                @if ($this->adaSaringan())
                    <div class="hh-ket mt-2">
                        Menampilkan {{ $jumlahTersaring }} dari {{ $ringkasan['peserta'] ?? 0 }} peserta.
                    </div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-3">
                @forelse ($peserta as $satu)
                    <div class="hh-baris {{ $satu['hadir'] ? 'is-hadir' : '' }}"
                        wire:key="absen-{{ $satu['kunci'] }}">
                        {{-- Tanpa dialog konfirmasi, dan itu disengaja: mencentang
                             kehadiran bukan tindakan merusak — salah centang
                             dibetulkan dengan satu ketuk lagi di baris yang sama.
                             Dialog berarti dua ketuk per orang untuk 44 orang sambil
                             bus menunggu, dan yang terjadi berikutnya bukan admin
                             lebih hati-hati melainkan absensinya tidak dipakai. --}}
                        {{-- TANPA wire:loading.attr="disabled".

                             Mematikannya butuh wire:target yang menyebut
                             parameternya, dan parameternya lewat @js — tanda
                             kutipnya tertulis sebagai &quot; di dalam atribut.
                             Target yang tidak terbaca Livewire bisa berarti
                             SELURUH 44 tombol mati setiap kali satu nama
                             dicentang, dan di hari H itu lebih merugikan
                             daripada ketukan kedua yang tidak sengaja —
                             ketukan kedua aman: Orcha menyimpannya dengan
                             updateOrCreate, jadi mengirim nilai yang sama dua
                             kali tidak mengubah apa pun. --}}
                        <button type="button"
                            class="hh-ketuk {{ $satu['hadir'] ? 'is-hadir' : '' }}"
                            wire:click="tandai(@js($satu['kunci']), {{ $satu['hadir'] ? 'false' : 'true' }})"
                            aria-pressed="{{ $satu['hadir'] ? 'true' : 'false' }}"
                            title="{{ $satu['hadir'] ? 'Cabut kehadiran '.$satu['nama'] : $satu['nama'].' sudah naik' }}">
                            <i class="bi {{ $satu['hadir'] ? 'bi-check-lg' : 'bi-circle' }}"></i>
                        </button>

                        <div class="flex-grow-1" style="min-width:0">
                            <div class="hh-nama">{{ $satu['nama'] ?: '—' }}</div>
                            <div class="hh-ket">
                                {{ $satu['bus'] ?: 'Bus belum dibagi' }}
                                @if ($satu['kursi'])
                                    · kursi {{ $satu['kursi'] }}
                                @endif
                                @if ($satu['kamar'])
                                    · kamar {{ $satu['kamar'] }}
                                @endif
                            </div>
                            <div class="hh-ket">
                                <i class="bi bi-geo-alt"></i>
                                {{ $satu['titik_jemput'] ?: 'Titik jemput belum dipilih' }}
                                · {{ $satu['kode'] }}
                            </div>

                            @if ($satu['hadir'] && $satu['hadir_pada'])
                                <div class="hh-ket text-success-emphasis fw-semibold">
                                    <i class="bi bi-check-circle-fill"></i>
                                    Naik {{ \Carbon\Carbon::parse($satu['hadir_pada'])->locale('id')->translatedFormat('H:i') }}
                                    @if ($satu['catatan_absen'])
                                        · {{ $satu['catatan_absen'] }}
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="orcha-kosong-peserta">
                        <i class="bi bi-people"></i>
                        <div>
                            @if ($this->adaSaringan())
                                <strong>Tidak ada peserta yang cocok dengan saringan ini.</strong>
                            @elseif (($ringkasan['kursi_tanpa_nama'] ?? 0) > 0)
                                <strong>Nama peserta belum didata.</strong>
                                Rombongan ini tercatat {{ $ringkasan['kursi_tanpa_nama'] }} kursi,
                                tetapi belum ada satu nama pun — sehingga tidak ada yang bisa
                                dicentang di sini.
                            @else
                                <strong>Belum ada pendaftaran di rombongan ini.</strong>
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Pesanan beserta sisa tagihannya, di bawah daftar orangnya.

             Yang memegang daftar ini di parkiran juga ditanya "boleh naik?" oleh
             peserta yang belum melunasi. Tanpa angkanya di sini ia membuka layar
             pesanan satu per satu — belasan pemesanan, sambil bus menunggu. --}}
        @if ($pesanan !== [])
            <div class="card border-0 shadow-sm rounded-4 mt-3">
                <div class="card-body p-3">
                    <div class="orcha-bagian-kepala mb-2">
                        <div class="orcha-bagian-nomor"><i class="bi bi-receipt"></i></div>
                        <div>
                            <div class="orcha-bagian-judul">Pemesanan di rombongan ini</div>
                            <div class="orcha-bagian-sub">
                                Berikut sisa tagihan masing-masing, untuk pertanyaan
                                “boleh naik?” yang datang di parkiran.
                            </div>
                        </div>
                    </div>

                    @foreach ($pesanan as $satu)
                        <div class="d-flex flex-wrap align-items-center gap-2 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}"
                            wire:key="pesanan-{{ $satu['id'] }}">
                            <div class="flex-grow-1" style="min-width:0">
                                <div class="fw-semibold" style="font-size:.9rem">{{ $satu['pemesan'] }}</div>
                                <div class="hh-ket">
                                    {{ $satu['kode'] }} · {{ $satu['hadir'] }} dari
                                    {{ $satu['nama_terdata'] }} nama sudah naik
                                    @if ($satu['nama_terdata'] < $satu['jumlah_peserta'])
                                        · {{ $satu['jumlah_peserta'] - $satu['nama_terdata'] }} kursi belum bernama
                                    @endif
                                </div>
                            </div>

                            @if ($satu['lunas'])
                                <span class="orcha-lencana-aman">
                                    <i class="bi bi-check-circle-fill"></i> Lunas
                                </span>
                            @else
                                <span class="orcha-lencana-awas">
                                    <i class="bi bi-cash-coin"></i> Sisa {{ $satu['sisa_teks'] }}
                                </span>
                            @endif

                            <a href="{{ route('admin.orcha.pendaftaran.detail', $satu['id']) }}" wire:navigate
                                class="orcha-aksi orcha-aksi-lihat" title="Buka pesanan {{ $satu['kode'] }}">
                                <i class="bi bi-box-arrow-up-right"></i>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
