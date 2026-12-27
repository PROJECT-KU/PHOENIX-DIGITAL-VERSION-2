@section('title')
Peserta Find Your Journey || lemon
@stop

<div>
    {{-- Dipindahkan ke bahasa rupa dasbor (dsb-*), sebangun dengan
         Pendaftaran Trip.

         Sebelumnya layar ini memakai kartu Bootstrap mentah
         (card border-0 shadow-sm rounded-4) dengan ikon ber-gradien —
         bahasa rupa yang TIDAK dipakai layar Orcha mana pun lagi. Dua daftar
         peserta yang dibuka bergantian oleh orang yang sama dalam satu sesi
         jadi menuntut dipelajari dua kali: kotak carinya berbeda, tombolnya
         berbeda, dan keadaan kosongnya berbeda. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    @php
        $adaSaringan = $this->adaSaringan();
        $targetMuat = 'cari,filterStatus,filterRencana,bersihkanSaringan,keHalaman';
    @endphp

    <div class="dsb fyj-daftar">
        @include('livewire.pages.admin.orcha.partials.tab-calon')

        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Find Your Journey</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        Peserta kuis di website Orcha — biasanya diisi bergantian di booth pameran.
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                {{-- Unduhan mengambil SELURUH peserta yang cocok saringan,
                     bukan halaman yang tampil — itulah gunanya data ini
                     dikumpulkan. Judulnya menyebutkannya supaya admin tidak
                     mengira cuma sepuluh baris yang terbawa. --}}
                <button type="button" class="dsb-tombol is-lembut" style="--ikon: #0284c7"
                    wire:click="unduhCsv" wire:loading.attr="disabled" wire:target="unduhCsv"
                    title="Unduh seluruh peserta yang cocok saringan, bukan hanya halaman ini">
                    <i class="bi bi-download"></i>
                    <span wire:loading.remove wire:target="unduhCsv">Unduh CSV</span>
                    <span wire:loading wire:target="unduhCsv">Menyiapkan…</span>
                </button>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== ANGKA RINGKASAN ==================
             Ketiganya menghitung KESELURUHAN, bukan halaman yang tampil.
             Yang dipakai menilai hasil pameran adalah totalnya; angka yang
             ikut berubah tiap kali saringan ditekan tidak bisa dipakai
             menjawab apa pun. --}}
        <div class="dsb-rak dsb-bagian">
            @foreach ([
                ['Peserta', $meta['total_peserta'] ?? null, 'bi-people-fill', '#7c3aed', 'Semua yang pernah mengisi kuis'],
                ['Prospek gathering kantor', $meta['prospek_gathering'] ?? null, 'bi-building', '#16a34a', 'Menjawab "Ya, sedang direncanakan"'],
                ['Mau trip < 3 bulan', $meta['trip_dekat'] ?? null, 'bi-calendar-event', '#0284c7', 'Yang paling pantas ditelepon lebih dulu'],
            ] as [$label, $angka, $ikon, $warna, $ket])
                <article class="dsb-stat k-4" style="--c: {{ $warna }}">
                    <span class="dsb-ikon"><i class="bi {{ $ikon }}"></i></span>
                    <p class="dsb-stat-label">{{ $label }}</p>
                    {{-- Angkanya hilang jadi "–", bukan "0", bila Orcha belum
                         mengirimnya: nol yang keliru lebih buruk daripada
                         tidak ada angka sama sekali — ia terbaca sebagai
                         "pameran kemarin tidak menghasilkan siapa pun". --}}
                    <p class="dsb-stat-nilai">{{ $angka === null ? '–' : number_format($angka, 0, ',', '.') }}</p>
                    <p class="dsb-stat-ket"><i class="bi bi-info-circle"></i><span>{{ $ket }}</span></p>
                </article>
            @endforeach
        </div>

        {{-- ================== SARINGAN ================== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-isi">
                    <div class="fyj-saring">
                        <div class="dsb-medan">
                            <label class="dsb-label">Cari orangnya</label>
                            @include('livewire.pages.admin.orcha.partials.cari', [
                                'petunjuk' => 'Nama, WhatsApp, email, instansi, atau kode voucher',
                                'rupa' => 'dsb',
                            ])
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="fyj-gathering">Gathering kantor</label>
                            <select id="fyj-gathering" wire:model.live="filterStatus" class="dsb-isian">
                                <option value="" @selected((string) $this->filterStatus === '')>Semua jawaban</option>
                                @foreach (['Ya, sedang direncanakan', 'Mungkin', 'Tidak'] as $pilihan)
                                    <option value="{{ $pilihan }}" @selected((string) $this->filterStatus === $pilihan)>{{ $pilihan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="fyj-rencana">Rencana trip</label>
                            <select id="fyj-rencana" wire:model.live="filterRencana" class="dsb-isian">
                                <option value="" @selected((string) $this->filterRencana === '')>Semua rencana</option>
                                @foreach (['< 3 bulan', '3–6 bulan', '> 6 bulan', 'Belum tahu'] as $pilihan)
                                    <option value="{{ $pilihan }}" @selected((string) $this->filterRencana === $pilihan)>{{ $pilihan }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($adaSaringan)
                            <div class="dsb-medan fyj-medan-bersih">
                                <label class="dsb-label">&nbsp;</label>
                                <button type="button" class="dsb-tombol is-lembut w-100" style="--ikon: #dc2626"
                                    wire:click="bersihkanSaringan">
                                    <i class="bi bi-x-circle"></i><span>Bersihkan saringan</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ================== DAFTAR ================== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12" wire:loading.class="dsb-sedang-muat" wire:target="{{ $targetMuat }}">
                @if (count($daftar) === 0)
                    <div class="dsb-kartu-isi">
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon">
                                <i class="bi {{ $adaSaringan ? 'bi-funnel' : 'bi-compass' }}"></i>
                            </span>
                            <p class="dsb-kosong-judul">
                                {{ $adaSaringan ? 'Tidak ada yang cocok' : 'Belum ada yang mengisi kuis' }}
                            </p>
                            <p class="dsb-kosong-ket">
                                {{ $adaSaringan
                                    ? 'Coba ganti kata pencarian atau pilih jawaban lain.'
                                    : 'Peserta yang mengisi di booth akan muncul di sini sendiri.' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="dsb-tabel-bungkus">
                        <table class="dsb-tabel fyj-tabel">
                            <thead>
                                <tr>
                                    <th>Peserta</th>
                                    <th>Instansi</th>
                                    <th>Tipe &amp; minat</th>
                                    <th>Destinasi</th>
                                    <th>Rencana</th>
                                    <th>Mengisi</th>
                                    <th class="text-end">Buka</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daftar as $baris)
                                    @php
                                        $waktu = $baris['diisi_pada'] ?? $baris['dibuat_pada'] ?? null;
                                        $urlRinci = route('admin.orcha.find-your-journey.detail', $baris['voucher']);
                                    @endphp
                                    <tr wire:key="fyj-{{ $baris['id'] }}">
                                        {{-- ===== Peserta ===== --}}
                                        <td data-judul="Peserta">
                                            <a wire:navigate href="{{ $urlRinci }}" class="dsb-tabel-utama fyj-tautan">
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ $baris['nama'] }}</span>
                                                    <span class="dsb-tabel-meta">
                                                        <span class="orcha-kode">{{ $baris['voucher'] }}</span>
                                                        <span><i class="bi bi-whatsapp"></i>{{ $baris['wa'] }}</span>
                                                    </span>
                                                    @if ($baris['email'])
                                                        <span class="dsb-tabel-samar"><i class="bi bi-envelope"></i>{{ $baris['email'] }}</span>
                                                    @endif
                                                </span>
                                            </a>

                                            {{-- Prospek gathering ditandai, bukan sekadar
                                                 ditulis di kolomnya sendiri: inilah
                                                 satu-satunya baris yang biasanya
                                                 ditindaklanjuti lebih dulu, dan kolom
                                                 tersendiri untuknya memakan lebar yang
                                                 sama untuk semua baris yang bukan itu. --}}
                                            @if (($baris['gathering'] ?? '') === 'Ya, sedang direncanakan')
                                                <span class="fyj-cip-deret">
                                                    <span class="dsb-lencana is-hijau">
                                                        <i class="bi bi-building"></i>Gathering direncanakan
                                                    </span>
                                                </span>
                                            @endif
                                        </td>

                                        {{-- ===== Instansi ===== --}}
                                        <td data-judul="Instansi">
                                            @if ($baris['instansi'])
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ $baris['instansi'] }}</span>
                                                    @if ($baris['jabatan'])
                                                        <span class="dsb-tabel-samar">{{ $baris['jabatan'] }}</span>
                                                    @endif
                                                </span>
                                            @else
                                                <span class="fyj-sel-kosong">bukan dari instansi</span>
                                            @endif
                                        </td>

                                        {{-- ===== Tipe & minat ===== --}}
                                        <td data-judul="Tipe &amp; minat">
                                            <span class="dsb-tabel-teks">
                                                <span class="dsb-tabel-judul">{{ $baris['tipe'] ?: '—' }}</span>
                                                @if ($baris['minat'] ?? [])
                                                    <span class="dsb-chip-deret">
                                                        @foreach ($baris['minat'] as $minat)
                                                            <span class="dsb-chip">{{ $minat }}</span>
                                                        @endforeach
                                                    </span>
                                                @else
                                                    <span class="fyj-sel-kosong">minatnya tidak diisi</span>
                                                @endif
                                            </span>
                                        </td>

                                        {{-- ===== Destinasi =====
                                             Wilayah = hasil rute dari jawaban kuis;
                                             tempat = satu lokasi yang dipilih peserta di
                                             wilayah itu. Keduanya bisa kosong: peserta
                                             lama mengisi sebelum pertanyaan ini ada.
                                             Kosong disebutkan SEBABNYA, bukan ditandai
                                             '—' saja — tanda hubung di kolom ini pernah
                                             terbaca sebagai sel yang gagal dimuat. --}}
                                        <td data-judul="Destinasi">
                                            @if (($baris['wilayah'] ?? '') !== '')
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ $baris['wilayah'] }}</span>
                                                    @if (($baris['tempat'] ?? '') !== '')
                                                        <span class="dsb-tabel-meta">
                                                            <span><i class="bi bi-pin-map"></i>{{ $baris['tempat'] }}</span>
                                                        </span>
                                                    @endif
                                                </span>
                                            @else
                                                <span class="fyj-sel-kosong">mengisi sebelum kuis punya destinasi</span>
                                            @endif
                                        </td>

                                        {{-- ===== Rencana ===== --}}
                                        <td data-judul="Rencana">
                                            @if (($baris['rencana'] ?? '') === '< 3 bulan')
                                                <span class="dsb-lencana is-merah"><i class="bi bi-hourglass-split"></i>&lt; 3 bulan</span>
                                            @elseif ($baris['rencana'])
                                                <span class="dsb-lencana is-abu">{{ $baris['rencana'] }}</span>
                                            @else
                                                <span class="fyj-sel-kosong">belum diisi</span>
                                            @endif
                                        </td>

                                        {{-- ===== Mengisi ===== --}}
                                        <td data-judul="Mengisi">
                                            @if ($waktu)
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ \Carbon\Carbon::parse($waktu)->locale('id')->translatedFormat('d M Y') }}</span>
                                                    <span class="dsb-tabel-samar">{{ \Carbon\Carbon::parse($waktu)->format('H:i') }} WIB</span>
                                                </span>
                                            @else
                                                <span class="fyj-sel-kosong">waktunya tidak tercatat</span>
                                            @endif
                                        </td>

                                        {{-- ===== Buka ===== --}}
                                        <td data-judul="Buka" class="text-end">
                                            {{-- Bentuknya SAMA dengan Pendaftaran Trip: tombol
                                                 ikon 34px di dalam .dsb-tabel-aksi, bukan pil
                                                 berlabel. Dua daftar yang dibuka orang yang sama
                                                 dalam satu sesi tidak boleh menuntut dipelajari
                                                 dua kali — dan pil berlabel "Buka" memakan kolom
                                                 selebar 9% yang di sini lebih berguna untuk nama
                                                 destinasi. Ikonnya pun ikon yang sama: yang
                                                 dibuka memang orangnya. --}}
                                            <span class="dsb-tabel-aksi">
                                                <a wire:navigate href="{{ $urlRinci }}" class="dsb-tabel-btn"
                                                    title="Lihat jawaban kuis {{ $baris['nama'] }}">
                                                    <i class="bi bi-person-lines-fill"></i>
                                                </a>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- Kaki penomoran HANYA saat ada barisnya.

                     Diukur: dengan daftar kosong, partial paginasi tidak
                     menggambar apa pun, dan yang tersisa kotak berisi padding
                     18px di bawah keadaan kosong — satu lubang di tata letak
                     tepat di layar yang sudah menyatakan "tidak ada apa-apa".
                     Ketahuan oleh `wadahKosong: 1`, bukan oleh mata. --}}
                @if (count($daftar) > 0)
                    <div class="dsb-kartu-isi fyj-kaki">
                        @include('livewire.pages.admin.orcha.partials.paginasi')
                    </div>
                @endif
            </div>
        </div>
    </div>

    <style>
        /* Saringan: pencarian mengambil sisa lebar, dua pemilih berdampingan.
           Di ponsel semuanya selebar penuh — tiga kontrol sebaris di 390px
           menyisakan ±110px masing-masing, dan "Ya, sedang direncanakan"
           tidak terbaca sama sekali di lebar itu. */
        .fyj-daftar .fyj-saring {
            display: grid; gap: 12px;
            grid-template-columns: 1fr;
        }
        @media (min-width: 768px) {
            .fyj-daftar .fyj-saring { grid-template-columns: 2fr 1fr 1fr; }
            .fyj-daftar .fyj-medan-bersih { grid-column: 1 / -1; justify-self: start; min-width: 220px; }
        }
        @media (min-width: 1200px) {
            .fyj-daftar .fyj-saring { grid-template-columns: 2fr 1fr 1fr auto; }
            .fyj-daftar .fyj-medan-bersih { grid-column: auto; min-width: 200px; }
        }

        /* Sama persis dengan .pd-tautan di Pendaftaran Trip, termasuk warna
           sorotnya: dua daftar yang dibuka orang yang sama dalam satu sesi
           tidak boleh memberi isyarat "bisa diklik" yang berbeda. */
        .fyj-daftar .fyj-tautan { text-decoration: none; color: inherit; display: block; }
        .fyj-daftar .fyj-tautan:hover .dsb-tabel-judul { color: #4f46e5; }
        .fyj-daftar .fyj-cip-deret { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 6px; }
        .fyj-daftar .fyj-kaki { padding-top: 10px; }

        /* Teks pengganti sel kosong TIDAK boleh memakai .dsb-tabel-samar.
           Kelas itu sengaja `display:none` di ≥1200px — ia untuk keterangan
           TAMBAHAN (email, jabatan, jam) yang boleh hilang saat kolomnya
           sempit. Dipakai untuk kalimat pengganti, sel yang datanya kosong
           tergambar BENAR-BENAR kosong di layar desktop: lubang di tabel,
           dan `wadahKosong` pun tidak menangkapnya karena teksnya ada di DOM.
           Ketahuan dengan membaca gaya bersamanya, bukan dari angka. */
        .fyj-daftar .fyj-sel-kosong {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: .76rem; color: #94a3b8; font-style: italic;
        }

        /* Lebar kolom DILEPAS, mengikuti Pendaftaran Trip yang tidak memakai
           `table-layout: fixed` sama sekali.

           Persennya dulu dipasang untuk satu sebab yang sudah hilang: tombol
           "Buka" yang berlabel membungkus jadi "Bu / ka" kalau kolomnya
           sempit, jadi kolomnya dipatok 9% dan enam kolom lain ikut dipatok
           supaya jumlahnya 100%. Tombolnya kini ikon 34px yang tidak bisa
           membungkus, jadi patokan itu tinggal menyisakan ruginya: kolom
           Destinasi dipaksa 17% dan "Taman Nasional Bunaken" pecah dua baris
           di layar yang sebenarnya lapang.

           Yang TETAP dipatok cuma dua, dan keduanya punya sebab yang masih
           berlaku. */
        @media (min-width: 992px) {
            /* Tanggalnya tidak boleh pecah dua baris: "16 Des / 2026"
               menaikkan tinggi SELURUH baris demi satu kata. */
            .fyj-daftar .fyj-tabel td[data-judul="Mengisi"] { white-space: nowrap; }
            /* Kolom tombol selebar isinya saja — tanpa ini ia ikut membesar
               saat tabelnya melebar, dan tombol 34px melayang di tengah sel
               selebar 150px. */
            .fyj-daftar .fyj-tabel th:last-child,
            .fyj-daftar .fyj-tabel td[data-judul="Buka"] { width: 1%; white-space: nowrap; }
            /* Nama panjang tanpa spasi (surel, nama tempat bersambung) tetap
               boleh dipecah supaya tidak melebarkan tabelnya. */
            .fyj-daftar .fyj-tabel td { overflow-wrap: anywhere; }
            .fyj-daftar .fyj-tabel td[data-judul="Buka"],
            .fyj-daftar .fyj-tabel td[data-judul="Mengisi"] { overflow-wrap: normal; }
        }

        /* Di bawah lg tabelnya jadi kartu. Tabel tujuh kolom yang dipaksa ke
           ponsel menuntut gulir mendatar, dan kolom yang harus digeser untuk
           dilihat sama saja tidak ada. */
        @media (max-width: 991.98px) {
            .fyj-daftar .fyj-tabel thead { display: none; }
            .fyj-daftar .fyj-tabel,
            .fyj-daftar .fyj-tabel tbody { display: block; }
            .fyj-daftar .fyj-tabel tbody tr {
                display: grid; gap: 8px 12px;
                grid-template-columns: 1fr auto;
                padding: 12px 14px; border-bottom: 1px solid #e2e8f0;
            }
            .fyj-daftar .fyj-tabel tbody td { display: block; padding: 0; min-width: 0; }
            .fyj-daftar .fyj-tabel tbody td[data-judul]::before {
                content: attr(data-judul);
                display: block; font-size: .68rem; letter-spacing: .04em;
                text-transform: uppercase; color: #94a3b8; margin-bottom: 2px;
            }
            /* Nama tidak perlu diberi tahu bahwa ia nama. Judul kolomnya
               dilepas HANYA di sel yang isinya menyebut dirinya sendiri. */
            .fyj-daftar .fyj-tabel tbody td[data-judul="Peserta"] {
                grid-column: 1 / -1;
            }
            .fyj-daftar .fyj-tabel tbody td[data-judul="Peserta"]::before { content: none; }
            .fyj-daftar .fyj-tabel tbody td[data-judul="Buka"] {
                grid-column: 2; align-self: center;
            }
            .fyj-daftar .fyj-tabel tbody td[data-judul="Buka"]::before { content: none; }
        }
    </style>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
