@section('title')
{{ $peserta['nama'] ?? 'Peserta' }} || Find Your Journey || lemon
@stop

<div>
    {{-- Bahasa rupa yang sama dengan Pendaftaran Trip. Dua layar yang
         dikerjakan orang yang sama dalam satu sesi tidak boleh menuntut
         dipelajari dua kali. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    @php
        $rinci = $peserta['jawaban_rinci'] ?? [];
        $kecenderungan = $this->kecenderungan($rinci);
        $wa = $this->tautanWa($peserta['wa'] ?? null);
        $waktu = $peserta['diisi_pada'] ?? $peserta['dibuat_pada'] ?? null;
        $warnaTipe = ['E' => '#0284c7', 'F' => '#d97706', 'K' => '#16a34a', 'T' => '#7c3aed'];
    @endphp

    <div class="dsb fyj-rinci">
        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        @if (empty($peserta))
            {{-- Dua sebab, satu tampilan — tapi pitanya di atas sudah
                 membedakannya: kalau Orcha yang tidak menyahut, pita kuning
                 menyebutkannya. Tanpa pita, yang berlaku sebab kedua. --}}
            <div class="dsb-rak dsb-bagian">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-compass"></i></span>
                            <p class="dsb-kosong-judul">Peserta ini tidak ditemukan</p>
                            <p class="dsb-kosong-ket">
                                Kode <b>{{ $voucher }}</b> tidak ada di data Find Your Journey.
                                Periksa lagi kodenya, atau cari namanya di daftar.
                            </p>
                            <a href="{{ route('admin.orcha.find-your-journey') }}" wire:navigate
                                class="dsb-tombol is-lembut mt-3" style="--ikon: #0284c7">
                                <i class="bi bi-arrow-left"></i><span>Kembali ke daftar</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @else

        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">{{ $peserta['nama'] }}</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>Mengisi
                        {{ $waktu
                            ? \Carbon\Carbon::parse($waktu)->locale('id')->translatedFormat('l, d F Y · H:i').' WIB'
                            : 'pada waktu yang tidak tercatat' }}
                    </span>
                    <span class="d-block fyj-lencana-kepala">
                        <span class="orcha-kode">{{ $peserta['voucher'] }}</span>

                        @if ($peserta['tipe'] ?? '')
                            <span class="dsb-lencana is-biru"><i class="bi bi-person-badge"></i>{{ $peserta['tipe'] }}</span>
                        @endif

                        {{-- Prospek gathering ditandai di kepala, bukan
                             disembunyikan di salah satu baris data: ia
                             satu-satunya hal di halaman ini yang mengubah
                             siapa yang seharusnya menelepon. --}}
                        @if (($peserta['gathering'] ?? '') === 'Ya, sedang direncanakan')
                            <span class="dsb-lencana is-hijau">
                                <i class="bi bi-building"></i>Gathering kantor sedang direncanakan
                            </span>
                        @endif

                        @if (($peserta['rencana'] ?? '') === '< 3 bulan')
                            <span class="dsb-lencana is-merah"><i class="bi bi-hourglass-split"></i>Mau berangkat &lt; 3 bulan</span>
                        @endif
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.find-your-journey') }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                    <i class="bi bi-arrow-left"></i><span>Daftar peserta</span>
                </a>

                {{-- Tautan WhatsApp, bukan nomor yang harus disalin sendiri.
                     Inilah satu-satunya perbuatan yang benar-benar dilakukan
                     orang sesudah membuka halaman ini. Hilang kalau nomornya
                     kosong — tombol yang membuka percakapan ke nomor hampa
                     membuat staf mengira pesannya terkirim. --}}
                @if ($wa !== '')
                    <a href="{{ $wa }}" target="_blank" rel="noopener"
                        class="dsb-tombol is-lembut" style="--ikon: #16a34a"
                        title="Buka percakapan WhatsApp dengan {{ $peserta['nama'] }}">
                        <i class="bi bi-whatsapp"></i><span>Chat WhatsApp</span>
                    </a>
                @endif
            </div>
        </header>

        {{-- ================== HASIL KUIS ==================
             Didahulukan sebelum data kontak, dan itu disengaja: nama dan
             nomor sudah ada di kepala, sedangkan inilah bagian yang tidak
             pernah bisa dilihat dari daftar. --}}
        <div class="dsb-rak dsb-bagian">
            <article class="dsb-kartu k-7">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-ui-checks"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Jawaban kuisnya</h2>
                            <span class="dsb-kartu-sub">Bahan pembuka saat meneleponnya</span>
                        </span>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    @if ($rinci === [])
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-question-circle"></i></span>
                            <p class="dsb-kosong-judul">Jawabannya tidak tercatat</p>
                            <p class="dsb-kosong-ket">
                                Peserta ini mengisi borangnya tanpa menyelesaikan kuis,
                                atau datanya masuk sebelum jawaban kuis ikut disimpan.
                            </p>
                        </div>
                    @else
                        <ol class="fyj-tanya">
                            @foreach ($rinci as $baris)
                                <li class="fyj-tanya-baris" style="--c: {{ $warnaTipe[$baris['tipe']] ?? '#64748b' }}">
                                    <span class="fyj-tanya-nomor">{{ $baris['nomor'] }}</span>
                                    <span class="fyj-tanya-teks">
                                        {{-- Pertanyaan yang sudah tidak ada lagi di kuis
                                             tetap ditampilkan barisnya. Dibuang, peserta
                                             itu kehilangan jejak bahwa ia pernah
                                             menjawabnya, dan jumlah jawaban di layar
                                             diam-diam berbeda dari yang tersimpan. --}}
                                        <span class="fyj-tanya-judul">
                                            {{ $baris['pertanyaan'] ?? 'Pertanyaan ini sudah tidak ada di kuis' }}
                                        </span>
                                        <span class="fyj-tanya-jawab">
                                            {{ $baris['jawaban'] ?? '—' }}
                                        </span>
                                    </span>
                                    @if ($baris['tipe_nama'])
                                        <span class="dsb-lencana fyj-tipe" style="--c: {{ $warnaTipe[$baris['tipe']] ?? '#64748b' }}">
                                            {{ $baris['tipe_nama'] }}
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </article>

            {{-- ===== KECENDERUNGAN =====
                 Berguna justru ketika hasilnya TIDAK bulat: peserta yang
                 3 jawabannya Penjelajah dan 2 Penjaga Kenangan tetap diberi
                 label "The Explorer" di layar hasil, padahal separuh
                 jawabannya mengarah ke trip keluarga — dan itu persis yang
                 perlu diketahui orang yang menawarinya paket. --}}
            @if ($kecenderungan !== [])
                <article class="dsb-kartu k-5 fyj-kartu-pendek">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-bar-chart-steps"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">Condongnya ke mana</h2>
                                <span class="dsb-kartu-sub">Label di layar hasil cuma yang terbanyak</span>
                            </span>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        @foreach ($kecenderungan as $c)
                            <div class="fyj-condong" style="--c: {{ $warnaTipe[$c['tipe']] ?? '#64748b' }}">
                                <div class="fyj-condong-kepala">
                                    <span class="fyj-condong-nama">{{ $c['nama'] }}</span>
                                    <span class="fyj-condong-angka">{{ $c['jumlah'] }} jawaban</span>
                                </div>
                                <div class="fyj-bar"><span style="width: {{ $c['persen'] }}%"></span></div>
                            </div>
                        @endforeach
                    </div>
                </article>
            @endif
        </div>

        {{-- ================== DESTINASI & KONTAK ================== --}}
        <div class="dsb-rak dsb-bagian">
            <article class="dsb-kartu k-5 fyj-kartu-pendek">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #0f766e"><i class="bi bi-geo-alt"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Destinasi dari kuisnya</h2>
                            <span class="dsb-kartu-sub">Disusun halaman kuis dari jawabannya</span>
                        </span>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    @if (($peserta['wilayah'] ?? '') === '')
                        {{-- Kosong SAH, bukan galat: peserta lama mengisi
                             sebelum pertanyaan ini ada. Disebutkan sebabnya,
                             kalau tidak staf mengira datanya gagal dimuat. --}}
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon"><i class="bi bi-signpost"></i></span>
                            <p class="dsb-kosong-judul">Belum ada destinasi</p>
                            <p class="dsb-kosong-ket">
                                Peserta ini mengisi sebelum halaman kuis mulai menyusun destinasi.
                            </p>
                        </div>
                    @else
                        <p class="fyj-wilayah">{{ $peserta['wilayah'] }}</p>
                        @if (($peserta['tempat'] ?? '') !== '')
                            <p class="fyj-tempat"><i class="bi bi-pin-map"></i>Mau mulai dari <b>{{ $peserta['tempat'] }}</b></p>
                        @else
                            <p class="fyj-tempat is-samar">Tempat pertamanya belum sempat dipilih</p>
                        @endif
                    @endif
                </div>
            </article>

            <article class="dsb-kartu k-7">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <span class="dsb-ikon is-kecil" style="--c: #d97706"><i class="bi bi-person-lines-fill"></i></span>
                        <span>
                            <h2 class="dsb-kartu-judul">Data yang diisinya</h2>
                            <span class="dsb-kartu-sub">Apa adanya — layar ini tidak mengubah apa pun</span>
                        </span>
                    </div>
                </div>

                <div class="dsb-kartu-isi">
                    <div class="dsb-data">
                        {{-- '—' untuk yang kosong, bukan baris yang dihilangkan:
                             baris yang hilang terbaca sebagai data yang gagal
                             dimuat, dan staf mencarinya lagi di tempat lain. --}}
                        @foreach ([
                            ['WhatsApp', $peserta['wa'] ?? '', 'bi-whatsapp'],
                            ['Email', $peserta['email'] ?? '', 'bi-envelope'],
                            ['Instansi', $peserta['instansi'] ?? '', 'bi-building'],
                            ['Jabatan', $peserta['jabatan'] ?? '', 'bi-briefcase'],
                            ['Rencana trip', $peserta['rencana'] ?? '', 'bi-calendar-event'],
                            ['Gathering kantor', $peserta['gathering'] ?? '', 'bi-people'],
                        ] as [$label, $nilai, $ikon])
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label"><i class="bi {{ $ikon }} me-1"></i>{{ $label }}</span>
                                <span class="dsb-data-nilai">{{ $nilai !== '' ? $nilai : '—' }}</span>
                            </div>
                        @endforeach

                        <div class="dsb-data-baris">
                            <span class="dsb-data-label"><i class="bi bi-bookmark-star me-1"></i>Minat</span>
                            <span class="dsb-data-nilai">
                                @forelse ($peserta['minat'] ?? [] as $minat)
                                    <span class="dsb-chip">{{ $minat }}</span>
                                @empty
                                    —
                                @endforelse
                            </span>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        @endif
    </div>

    <style>
        /* Gaya khusus layar ini. Tidak disebar ke berkas gaya bersama: yang
           di bawah hanya berarti di halaman yang isinya jawaban kuis. */
        .fyj-rinci .fyj-lencana-kepala { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 6px; }

        /* Kartu pendek TIDAK ikut diregangkan setinggi tetangganya.

           Diregangkan, "Destinasi dari kuisnya" — yang isinya dua baris —
           jadi kotak setinggi 380px dengan 300px kosong di bawahnya, karena
           tetangganya memuat tujuh baris data. Itu lubang di tata letak, dan
           `wadahKosong` tidak menangkapnya: kartunya tidak kosong, cuma jauh
           lebih pendek daripada kotaknya. Ketahuan dengan MELIHAT tangkapan. */
        .fyj-rinci .fyj-kartu-pendek { align-self: flex-start; }

        .fyj-rinci .fyj-tanya { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
        .fyj-rinci .fyj-tanya-baris {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 10px 12px; border-radius: 12px;
            border: 1px solid #e2e8f0; border-left: 4px solid var(--c);
            background: #fff;
        }
        .fyj-rinci .fyj-tanya-nomor {
            flex: 0 0 24px; height: 24px; border-radius: 50%;
            display: grid; place-items: center;
            background: color-mix(in srgb, var(--c) 14%, #fff);
            color: var(--c); font-size: .74rem; font-weight: 700;
        }
        .fyj-rinci .fyj-tanya-teks { display: flex; flex-direction: column; gap: 2px; min-width: 0; flex: 1 1 auto; }
        .fyj-rinci .fyj-tanya-judul { font-size: .76rem; color: #64748b; }
        /* Jawabannya yang besar, bukan pertanyaannya: pertanyaannya sama untuk
           semua orang, jawabannya satu-satunya yang membedakan peserta ini. */
        .fyj-rinci .fyj-tanya-jawab { font-size: .92rem; font-weight: 600; color: #0f172a; }
        .fyj-rinci .fyj-tipe { flex: 0 0 auto; align-self: center; }

        .fyj-rinci .fyj-condong + .fyj-condong { margin-top: 12px; }
        .fyj-rinci .fyj-condong-kepala { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 4px; }
        .fyj-rinci .fyj-condong-nama { font-size: .86rem; font-weight: 600; color: #0f172a; }
        .fyj-rinci .fyj-condong-angka { font-size: .76rem; color: #64748b; white-space: nowrap; }
        .fyj-rinci .fyj-bar { height: 8px; border-radius: 99px; background: #f1f5f9; overflow: hidden; }
        .fyj-rinci .fyj-bar span { display: block; height: 100%; border-radius: 99px; background: var(--c); }

        .fyj-rinci .fyj-wilayah { font-size: 1.22rem; font-weight: 700; color: #0f172a; margin: 0 0 4px; line-height: 1.25; }
        .fyj-rinci .fyj-tempat { font-size: .86rem; color: #475569; margin: 0; display: flex; align-items: center; gap: 6px; }
        .fyj-rinci .fyj-tempat.is-samar { color: #94a3b8; font-style: italic; }

        @media (max-width: 575.98px) {
            /* Lencana tipe turun ke bawah jawabannya. Sebaris, ia menyisakan
               ±90px untuk jawaban di layar 390px, dan jawaban sepanjang
               "Tempat yang nyaman untuk semua umur" pecah jadi empat baris.

               GRID, bukan flex-wrap. Dengan flex-wrap hasilnya bergantung
               panjang jawaban: jawaban yang panjang mendorong seluruh blok
               teks ke baris flex berikutnya dan meninggalkan nomornya
               sendirian di atas — kartu ketiga jadi 145px sementara dua
               tetangganya 100px. Terlihat di tangkapan 390px, dan tidak
               tersentuh satu pun angka tata letak. Grid menetapkan letaknya,
               jadi tinggi kartunya hanya bergantung jumlah baris teks. */
            .fyj-rinci .fyj-tanya-baris {
                display: grid; grid-template-columns: 24px minmax(0, 1fr);
                gap: 4px 12px; align-items: start;
            }
            .fyj-rinci .fyj-tanya-nomor { grid-row: 1; }
            .fyj-rinci .fyj-tanya-teks { grid-column: 2; }
            .fyj-rinci .fyj-tipe { grid-column: 2; justify-self: start; align-self: start; }
        }
    </style>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
