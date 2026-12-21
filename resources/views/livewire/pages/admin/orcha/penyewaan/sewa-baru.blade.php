@section('title')
Catat Sewa Kendaraan || lemon
@stop

<div class="page-heading">
    {{-- Bahasa rupa dsb-* milik dasbor lemon — patokan yang sama dengan
         Detail Sewa dan lembar Serah Terima.

         Layar ini sebelumnya kartu Bootstrap polos, dan bedanya terbaca
         berdampingan: kartu tanpa kepala berikon, isian 38px di sebelah
         isian 40px, dan tombol yang bentuknya bukan bentuk tombol di layar
         yang dibuka sesudahnya. Admin yang berpindah dari daftar ke sini
         lalu ke detail melewati tiga rupa untuk satu pekerjaan.

         Kelas orcha-* disisakan untuk yang memang khas Orcha: pita alasan
         berwarna, kode pesanan. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    <style>
        /* Inline, bukan lewat Vite: public/build di-gitignore, jadi berkas
           hasil bangunan tidak pernah sampai ke server. */

        .sw-baru .dsb-label { margin-bottom: .35rem; }

        /* Keterangan di bawah isian, sebentuk dengan .sw-bantu di Detail
           Sewa dan lembar Serah Terima. */
        .sw-baru .sw-bantu {
            margin-top: 5px; font-size: .76rem; line-height: 1.5; color: var(--dsb-redup);
        }
        .sw-baru .sw-bantu.is-ingat { color: #92400e; }

        /* Pemisah antar-kelompok di dalam satu kartu: garis rambut, bukan
           <hr> Bootstrap yang membawa marginnya sendiri. */
        .sw-baru .sw-pisah {
            margin: 22px 0 18px; border: 0; border-top: 1px solid var(--dsb-tepi);
        }
        .sw-baru .sw-kelompok {
            margin: 0 0 14px; font-size: .78rem; font-weight: 800;
            letter-spacing: .06em; text-transform: uppercase; color: var(--dsb-redup);
        }

        /* Bilah Sopir + pilihan perjalanan.

           Yang menentukan di sini flex-nya: medan Sopir memakan SISA lebar
           (flex: 1 1 16rem) dan pilihannya menyusut ke isinya
           (flex: 0 0 auto), jadi tidak ada lebar kartu yang menyisakan
           lubang di kanan. min-width:0 wajib — tanpa itu kotak pilih di
           dalam anak flex menolak menyusut dan bilahnya melebar keluar
           kartu.

           align-items: flex-end supaya kotak pilihnya mendarat sebaris
           dengan kotak Sopir, bukan dengan labelnya. */
        .sw-baru .sw-bilah-sopir {
            display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px;
        }
        .sw-baru .sw-medan-sopir { flex: 1 1 16rem; min-width: 0; }

        /* Kotak centang: bawaan Bootstrap 16px, terlalu kecil untuk disentuh
           dan tidak sejajar dengan isian 40px di sebelahnya. Bentuknya
           sengaja sama persis dengan .sw-pilih di borang ubah pesanan. */
        .sw-baru .sw-pilih {
            flex: 0 0 auto;
            display: inline-flex; align-items: center; gap: 9px; margin: 0;
            min-height: 40px; padding: 9px 12px;
            border: 1px solid var(--dsb-tepi, #e6eaf1); border-radius: 10px; background: #fff;
            font-size: .86rem; font-weight: 600; color: var(--dsb-tinta); cursor: pointer;
        }
        .sw-baru .sw-pilih input {
            width: 17px; height: 17px; flex-shrink: 0; accent-color: #7c3aed; cursor: pointer;
        }

        /* Tanda terpilih yang tidak menunggu putaran ke server. Peramban
           tanpa :has() cuma kehilangan tint-nya — centangnya sendiri tetap
           tergambar, jadi tidak ada keadaan yang hilang. */
        .sw-baru .sw-pilih:has(input:checked) {
            border-color: #ddd6fe; background: #faf8ff; color: #5b21b6;
        }

        /* Catatan MEMANJANG mengisi sisa tinggi kartu Penyewa.

           Kartu Penyewa lebih pendek daripada Unit & Jadwal di sebelahnya,
           dan .dsb-rak merentangkannya setinggi tetangga itu — jadi sisanya
           jatuh sebagai petak putih di dalam tepinya sendiri, terukur 84px di
           1280 dan 103px di 1440, tepat di bawah kotak Catatan. Petak putih di
           DALAM garis kartu terbaca sebagai isi yang hilang; ruang kosong di
           luar kartu tidak.

           Sempat ditutup dengan align-items: start — kartunya berhenti
           direntangkan, lubangnya pindah ke LUAR kartu. Pemilik proyek minta
           bentuk yang lain: kedua kartu tetap sama tinggi dan ruang sisanya
           diberikan kepada Catatan, satu-satunya medan yang memang lebih enak
           kalau lebih besar. Jadi kotaknya yang tumbuh, bukan kartunya yang
           menyusut.

           Catatannya karena itu DI LUAR .row g-3: di dalam kisi berbungkus,
           memberi flex pada satu kolom akan ikut merenggangkan kolom lain
           pada baris yang sama. margin-top 1rem menyamai jarak g-3.

           Catatan untuk yang mengukurnya nanti: lubang semacam ini TIDAK
           terlihat oleh tujuh angka maupun periksa-lubang.js — ia mengukur
           lebar. Pakai tests/browser/periksa-lubang-tegak.js. */
        .sw-baru .sw-catatan {
            margin-top: 1rem; flex: 1 1 auto;
            display: flex; flex-direction: column; min-height: 0;
        }
        .sw-baru .sw-catatan textarea.dsb-isian {
            flex: 1 1 auto; min-height: 5.75rem; resize: vertical;
        }

        /* Lama sewa: satuannya menempel di dalam isian, tombol naik-turun
           bawaan disembunyikan supaya tidak bertumpuk dengan tulisannya. */
        .sw-baru .sw-lama { position: relative; }
        .sw-baru .sw-lama .dsb-isian {
            padding-right: 4.6rem;
            -moz-appearance: textfield; appearance: textfield;
        }
        .sw-baru .sw-lama .dsb-isian::-webkit-outer-spin-button,
        .sw-baru .sw-lama .dsb-isian::-webkit-inner-spin-button {
            -webkit-appearance: none; margin: 0;
        }
        .sw-baru .sw-lama-satuan {
            position: absolute; top: 0; right: 12px; bottom: 0;
            display: flex; align-items: center; pointer-events: none;
            font-size: .82rem; font-weight: 700; color: var(--dsb-redup);
        }

        /* Dua angka di kartu "Penyewaan tercatat". */
        .sw-baru .sw-tuntas-angka {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 10px;
            margin-top: 16px;
        }
        .sw-baru .sw-tuntas-pos {
            flex: 1 1 11rem; min-width: 0;
            padding: 10px 14px; border: 1px solid var(--dsb-tepi); border-radius: 12px;
            background: #fcfdff; text-align: left;
        }
        .sw-baru .sw-tuntas-pos-label {
            display: block; font-size: .7rem; font-weight: 800;
            letter-spacing: .06em; text-transform: uppercase; color: var(--dsb-redup);
        }
        .sw-baru .sw-tuntas-pos-nilai {
            display: block; margin-top: 2px; font-size: .98rem; font-weight: 800;
            font-variant-numeric: tabular-nums;
        }

        /* ===== Panel perkiraan biaya =====

           Bentuknya mengikuti panel yang sama di borang publik: rincian baris
           demi baris di kiri, total yang menonjol di kanan. Angka tunggal
           tanpa perincian membuat admin ditanya "kok segitu" dan tidak punya
           jawabannya — di borang publik pertanyaan itu datang lewat WhatsApp,
           di sini lewat telepon yang sedang berlangsung.

           Dua anak yang SAMA-SAMA tumbuh: tanpa itu kartu selebar 1440
           menyisakan lubang di kanan rinciannya. */
        .sw-baru .sw-hitung {
            display: flex; flex-wrap: wrap; align-items: stretch; gap: 16px;
        }
        .sw-baru .sw-rincian { flex: 1 1 22rem; min-width: 0; margin: 0; }
        .sw-baru .sw-rincian-baris {
            display: flex; align-items: baseline; justify-content: space-between; gap: 12px;
            padding: 9px 0; border-bottom: 1px dashed var(--dsb-tepi, #e6eaf1);
        }
        .sw-baru .sw-rincian-baris:last-child { border-bottom: 0; }
        .sw-baru .sw-rincian-label { min-width: 0; font-size: .86rem; font-weight: 600; }
        .sw-baru .sw-rincian-ket {
            display: block; margin-top: 2px;
            font-size: .74rem; font-weight: 500; color: var(--dsb-redup);
            font-variant-numeric: tabular-nums;
        }
        .sw-baru .sw-rincian-angka {
            flex: 0 0 auto; font-size: .9rem; font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .sw-baru .sw-total {
            flex: 1 1 15rem; min-width: 0;
            display: flex; flex-direction: column; justify-content: center;
            padding: 16px 18px; border-radius: 14px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed); color: #fff;
        }
        .sw-baru .sw-total-label {
            font-size: .72rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase;
            color: #ddd6fe;
        }
        .sw-baru .sw-total-angka {
            margin-top: 4px; font-size: 1.6rem; font-weight: 800; line-height: 1.15;
            font-variant-numeric: tabular-nums;
        }
        .sw-baru .sw-total-ket { margin: 6px 0 0; font-size: .78rem; color: #e9e5ff; }

        /* Tenggat kembali: keterlambatan didenda, jadi jamnya disebut sejak
           sebelum pesanannya tercatat — bukan dicari lagi di detail. */
        .sw-baru .sw-tenggat {
            display: flex; align-items: flex-start; gap: 8px;
            margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--dsb-tepi);
            font-size: .82rem; color: var(--dsb-redup);
        }
        /* Kalimatnya yang membungkus ke baris berikutnya, BUKAN dirinya sendiri.
           Tanpa min-width: 0 lebar terkecilnya adalah tanggal utuh, dan di 390px
           ia tidak muat di sebelah ikon — jadi ia pindah baris dan meninggalkan
           ikon jam sendirian di baris atas, terbaca sebagai butir yang hilang
           isinya. Terlihat di tangkapan 390px; tujuh angka tidak melihatnya. */
        .sw-baru .sw-tenggat span { flex: 1 1 auto; min-width: 0; }
        .sw-baru .sw-tenggat i { line-height: 1.5; }
        .sw-baru .sw-tenggat b { color: var(--dsb-tinta); font-variant-numeric: tabular-nums; }

        .sw-baru .sw-ingat-perkiraan {
            margin: 12px 0 0; font-size: .76rem; line-height: 1.6; color: var(--dsb-redup);
        }

        /* Panel berhasil: satu kolom di tengah, lebarnya dibatasi supaya
           kalimatnya tidak terbentang selebar layar 1920. */
        .sw-baru .sw-tuntas { max-width: 34rem; margin: 0 auto; text-align: center; }
        .sw-baru .sw-tuntas-ikon { font-size: 2.5rem; color: #15803d; line-height: 1; }
        .sw-baru .sw-tuntas-judul { margin: 12px 0 4px; font-size: 1.05rem; font-weight: 800; }
        .sw-baru .sw-tuntas-ket { margin: 0; font-size: .88rem; color: var(--dsb-redup); }
        .sw-baru .sw-tuntas-aksi {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-top: 18px;
        }

        /* Kaki borang. Simpan mengisi sisa lebar — ia tindakan utamanya —
           dan di ponsel keduanya dua-duaan, bukan satu melebar penuh di atas
           yang lain. */
        .sw-baru .sw-kaki {
            display: flex; flex-wrap: wrap; gap: 8px;
            margin-top: 22px; padding-top: 16px; border-top: 1px solid var(--dsb-tepi);
        }
        .sw-baru .sw-kaki > .dsb-tombol:first-child { flex: 1 1 auto; justify-content: center; }
        @media (max-width: 575.98px) {
            /* min-width: max-content, BUKAN 0. Dengan 0 tombolnya boleh
               menyusut di bawah labelnya sendiri dan teksnya terpotong —
               cacat yang sama sudah terukur di kaki borang ubah pesanan.
               flex-wrap di atas yang menolongnya: kalau dua tombol tidak
               muat sebaris, yang kedua turun utuh. */
            .sw-baru .sw-kaki > .dsb-tombol {
                flex: 1 1 calc(50% - 4px); min-width: max-content; justify-content: center;
            }

            /* Pilihan perjalanan selebar bilahnya saat bilahnya menumpuk:
               sendirian di satu baris, kotak selebar isinya meninggalkan
               lubang yang baru saja ditutup di lebar lain. */
            .sw-baru .sw-pilih { flex: 1 1 100%; }

            /* Kotak total ikut melebar penuh: 15rem di layar 360px
               menyisakan rincian selebar satu kata di sebelahnya. */
            .sw-baru .sw-total { flex: 1 1 100%; }
        }
    </style>

    <div class="dsb sw-baru">
            <header class="dsb-hero">
                <div class="dsb-hero-teks">
                    <h1 class="dsb-salam">Catat Sewa Kendaraan</h1>
                    <p class="dsb-hero-ket">
                        Untuk pesanan yang masuk lewat telepon atau WhatsApp. Harga, modal, dan
                        tenggat pengembaliannya dihitung Orcha dari tarif unitnya — sama persis
                        dengan pesanan yang datang dari situs.
                    </p>
                </div>
                <div class="dsb-hero-aksi">
                    <a href="{{ route('admin.orcha.penyewaan') }}" wire:navigate
                        class="dsb-tombol is-lembut" style="--ikon: #64748b">
                        <i class="bi bi-arrow-left"></i><span>Semua penyewaan</span>
                    </a>
                </div>
            </header>

            @if ($galat)
                <div class="orcha-alasan orcha-alasan-tinggi">
                    <i class="bi bi-exclamation-triangle-fill"></i> {{ $galat }}
                </div>
            @endif

            {{-- ===== Unit sudah terpesan =====
                 MEMPERINGATKAN, tidak menghalangi. Armada di katalog bukan unit
                 milik sendiri melainkan contoh: pesanan kedua pada unit yang sama
                 memang sah, ia cuma perlu dicarikan dari vendor lain. Yang
                 dibutuhkan admin bukan penghalang, melainkan tahu SEKARANG —
                 bukan di pagi keberangkatan, saat unitnya sudah dibawa orang
                 pertama.

                 Kuning, bukan merah: merah dipakai untuk yang tidak bisa
                 dilanjutkan, dan peringatan ini bisa. --}}
            @if ($bentrok)
                <div class="orcha-alasan orcha-alasan-sedang d-flex gap-2 align-items-start">
                    <i class="bi bi-calendar-x-fill"></i>
                    <div>
                        <strong>Unit ini sudah dipesan pada jam yang bertabrakan.</strong>
                        <div style="font-size:.88rem" class="mt-1">
                            @foreach ($bentrok['pesanan'] ?? [] as $lain)
                                <div>
                                    <b>{{ $lain['kode'] }}</b> — {{ $lain['nama'] }}
                                    ({{ $lain['status_label'] ?? $lain['status'] }}),
                                    {{ $lain['mulai'] }} sampai {{ $lain['selesai'] }}
                                </div>
                            @endforeach
                            <div class="mt-1">
                                Pesanan ini tetap bisa dicatat — unitnya tinggal dicarikan ke vendor lain.
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ===== Berhasil ===== --}}
            @if ($hasil)
                <div class="dsb-rak dsb-bagian">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-isi">
                            <div class="sw-tuntas">
                                <div class="sw-tuntas-ikon"><i class="bi bi-check-circle-fill"></i></div>
                                <h2 class="sw-tuntas-judul">Penyewaan tercatat</h2>
                                <p class="sw-tuntas-ket">
                                    Kode <span class="orcha-kode">{{ $hasil['kode'] ?? '—' }}</span>
                                    — {{ $hasil['nama_kendaraan'] ?? '' }} untuk {{ $hasil['nama'] ?? '' }}.
                                </p>

                                @if ($peringatan)
                                    {{-- Diulang di sini, bukan dianggap sudah terbaca di
                                         borang: admin bisa saja menekan Simpan tanpa pernah
                                         melihat pita di atas — misalnya karena mengisi
                                         tanggalnya terakhir lalu langsung menekan Simpan
                                         tanpa memindahkan fokus. --}}
                                    <div class="orcha-alasan orcha-alasan-sedang text-start d-flex gap-2 align-items-start mt-3">
                                        <i class="bi bi-calendar-x-fill"></i>
                                        <div>
                                            <strong>Unitnya perlu dicarikan ke vendor lain.</strong>
                                            <div style="font-size:.88rem" class="mt-1">{{ $peringatan['pesan'] ?? '' }}</div>
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($hasil['estimasi_biaya']) || !empty($hasil['jadwal_selesai']))
                                    {{-- Dua angka yang baru saja dihitung, disebutkan lagi di
                                         sini — teleponnya belum ditutup saat kartu ini muncul.
                                         Tanpa keduanya admin harus membuka halaman detail untuk
                                         menjawab "jadi berapa, dan kapan saya kembalikan?". --}}
                                    <div class="sw-tuntas-angka">
                                        @if (!empty($hasil['estimasi_biaya']))
                                            <div class="sw-tuntas-pos">
                                                <span class="sw-tuntas-pos-label">Perkiraan total</span>
                                                <span class="sw-tuntas-pos-nilai">Rp {{ number_format((float) $hasil['estimasi_biaya'], 0, ',', '.') }}</span>
                                            </div>
                                        @endif
                                        @if (!empty($hasil['jadwal_selesai']))
                                            <div class="sw-tuntas-pos">
                                                <span class="sw-tuntas-pos-label">Ditunggu kembali</span>
                                                <span class="sw-tuntas-pos-nilai">{{ \Carbon\Carbon::parse($hasil['jadwal_selesai'])->locale('id')->translatedFormat('j F Y, H:i') }}</span>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                <div class="sw-tuntas-aksi">
                                    @if (!empty($hasil['id']))
                                        <a href="{{ route('admin.orcha.penyewaan.detail', $hasil['id']) }}"
                                            wire:navigate class="dsb-tombol is-utama">
                                            <i class="bi bi-box-arrow-up-right"></i><span>Buka rinciannya</span>
                                        </a>
                                    @endif
                                    <button type="button" class="dsb-tombol is-lembut"
                                        style="--ikon: #64748b" wire:click="lagi">
                                        <i class="bi bi-plus-lg"></i><span>Catat satu lagi</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else

                {{-- ===== Borang ===== --}}
                <form wire:submit="simpan">
                    <div class="dsb-rak dsb-bagian">
                        <div class="dsb-kartu k-7">
                            <div class="dsb-kartu-kepala">
                                <div class="dsb-kartu-kepala-kiri">
                                    <span class="dsb-ikon is-kecil" style="--c: #4f46e5"><i class="bi bi-truck-front"></i></span>
                                    <div>
                                        <h2 class="dsb-kartu-judul">Unit &amp; Jadwal</h2>
                                        <span class="dsb-kartu-sub">Kendaraan apa, berapa lama, dan mulai kapan.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="dsb-kartu-isi">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="dsb-label">Unit <span class="dsb-wajib">*</span></label>
                                        {{-- @selected pada SETIAP kotak pilih di layar ini.

                                             wire:model saja tidak menulis atribut selected ke
                                             HTML: nilainya baru dipasang JavaScript setelah
                                             Livewire hidup. Pada gambar pertama halaman — dan
                                             pada potret layar — kotaknya memperlihatkan
                                             pilihan PERTAMA, bukan yang sebenarnya terpilih. --}}
                                        <select class="dsb-isian" wire:model.live="unitId">
                                            <option value="" @selected($unitId === '')>— pilih unit —</option>
                                            @foreach ($daftarUnit as $u)
                                                <option value="{{ $u['id'] }}" @selected($unitId === (string) $u['id'])>{{ $u['sebutan'] ?? $u['nama'] }}</option>
                                            @endforeach
                                        </select>
                                        @error('unitId')<div class="dsb-galat">{{ $message }}</div>@enderror

                                        @if (empty($daftarUnit))
                                            {{-- Daftar kosong berarti Orcha tidak terjangkau, BUKAN
                                                 bahwa armadanya habis. Dibedakan karena keduanya
                                                 menuntut tindakan yang sama sekali berbeda. --}}
                                            <div class="sw-bantu is-ingat">
                                                <i class="bi bi-exclamation-triangle"></i>
                                                Daftar armada belum bisa diambil dari Orcha. Coba muat ulang sebentar lagi.
                                            </div>
                                        @endif
                                    </div>

                                    @if ($unit)
                                        {{-- Aturan unitnya ditulis terang-terangan. Admin yang
                                             menerima telepon harus bisa menjawab "boleh lepas
                                             kunci?" tanpa membuka halaman armada di tab lain. --}}
                                        <div class="col-12">
                                            <div class="orcha-alasan orcha-alasan-tenang">
                                                <div><b>{{ $unit['kapasitas'] ?? '?' }} penumpang</b> · {{ $unit['jenis_label'] ?? '' }}</div>
                                                <div>{{ $unit['lepas_kunci_label'] ?? '' }} · {{ $unit['sopir_label'] ?? '' }}</div>
                                            </div>
                                        </div>
                                    @endif

                                    <div class="col-sm-6">
                                        <label class="dsb-label">Transmisi <span class="dsb-wajib">*</span></label>
                                        <select class="dsb-isian" wire:model="transmisi">
                                            @foreach ($unit['transmisi_tersedia'] ?? ['Manual', 'Matic'] as $t)
                                                <option value="{{ $t }}" @selected($transmisi === $t)>{{ $t }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-sm-6">
                                        <label class="dsb-label">Satuan <span class="dsb-wajib">*</span></label>
                                        {{-- Labelnya, bukan kuncinya. "sopir_per_hari"
                                             pernah tergambar apa adanya di sini — kata
                                             mesin lengkap dengan garis bawahnya, di
                                             layar yang dipakai sambil menerima
                                             telepon. --}}
                                        <select class="dsb-isian" wire:model.live="satuan">
                                            @foreach ($satuanPilihan as $kunci => $label)
                                                <option value="{{ $kunci }}" @selected($satuan === $kunci)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-sm-4">
                                        <label class="dsb-label">Lama sewa <span class="dsb-wajib">*</span></label>

                                        {{-- Satuannya ditulis DI DALAM isian, bukan sebagai
                                             keterangan di bawahnya — bentuk yang sama dengan
                                             borang publik, dan alasannya sama:

                                             angka tanpa satuan mudah salah baca. "2" pada
                                             paket 12 jam berarti 24 jam, bukan dua hari. Di
                                             layar ini pembacanya sedang menyebut harga lewat
                                             telepon.

                                             Batasnya pun ikut satuannya: di atas 23 jam
                                             satuannya memang hari, dan "Per jam × 24" berharga
                                             3,8 kali lipat "Per hari × 1" untuk rentang yang
                                             sama persis. --}}
                                        <div class="sw-lama">
                                            <input type="number" min="1" max="{{ $maksDurasi }}" class="dsb-isian"
                                                wire:model.blur="durasi" value="{{ $durasi }}">
                                            <span class="sw-lama-satuan">{{ $kataSatuan }}</span>
                                        </div>
                                        @error('durasi')<div class="dsb-galat">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-sm-4">
                                        <label class="dsb-label">Tanggal mulai <span class="dsb-wajib">*</span></label>
                                        <input type="date" class="dsb-isian"
                                            wire:model.blur="tanggalMulai" value="{{ $tanggalMulai }}">
                                        @error('tanggalMulai')<div class="dsb-galat">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-sm-4">
                                        <label class="dsb-label">Jam mulai <span class="dsb-wajib">*</span></label>
                                        <input type="time" class="dsb-isian"
                                            wire:model.blur="jamMulai" value="{{ $jamMulai }}">
                                        @error('jamMulai')<div class="dsb-galat">{{ $message }}</div>@enderror
                                    </div>

                                    {{-- Sopir dan "luar kota" SATU bilah, bukan dua kolom
                                         setengah-setengah.

                                         Terukur sebelum diubah: kotak centangnya cuma
                                         selebar isinya (159px) di dalam kolom yang tetap
                                         setengah kartu, jadi ada 126px hampa di 1440,
                                         172px di 768, dan 138px di 390 — di sebelah kanan
                                         satu-satunya pilihan di baris itu. Tujuh angka
                                         periksa-rapi.js tidak melihatnya: kolomnya BERISI,
                                         cuma tidak pernah terisi penuh.

                                         Sekarang medan Sopir memakan sisanya
                                         (flex: 1 1 16rem) dan pilihannya menyusut ke
                                         isinya — bentuk yang sama dengan bilah pilihan di
                                         borang ubah pesanan, supaya dua layar yang dipakai
                                         berurutan tidak berbeda rupa. --}}
                                    <div class="col-12">
                                        <div class="sw-bilah-sopir">
                                            <div class="sw-medan-sopir">
                                                <label class="dsb-label" for="dengan-sopir">Sopir</label>
                                                <select id="dengan-sopir" class="dsb-isian" wire:model.live="denganSopir"
                                                    @if ($unit && ! ($unit['lepas_kunci'] ?? true)) disabled @endif>
                                                    <option value="ya" @selected($denganSopir === 'ya')>Dengan sopir kami</option>
                                                    <option value="tidak" @selected($denganSopir === 'tidak')>Lepas kunci</option>
                                                </select>
                                            </div>

                                            <label class="sw-pilih" for="luar-kota">
                                                <input type="checkbox" id="luar-kota" wire:model.live="luarKota"
                                                    @checked($luarKota)>
                                                <span>Perjalanan luar kota</span>
                                            </label>
                                        </div>

                                        @if ($unit && ! ($unit['lepas_kunci'] ?? true))
                                            {{-- Di luar bilahnya: di dalam, keterangan ini
                                                 menumbuhkan medan Sopir sehingga pilihan di
                                                 sebelahnya tidak lagi sejajar dengan kotak
                                                 pilihnya. --}}
                                            <div class="sw-bantu">Unit ini hanya disewakan bersama sopir.</div>
                                        @endif
                                    </div>
                                </div>

                                <hr class="sw-pisah">
                                <p class="sw-kelompok">Antar &amp; jemput</p>

                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="dsb-label">
                                            {{ $denganSopir === 'ya' ? 'Titik penjemputan' : 'Lokasi pengantaran' }}
                                            <span class="dsb-wajib">*</span>
                                        </label>
                                        <input type="text" class="dsb-isian" wire:model="lokasiAntar"
                                            value="{{ $lokasiAntar }}"
                                            placeholder="Mis. Bandara YIA / Jl. Kaliurang km 5">
                                        @error('lokasiAntar')<div class="dsb-galat">{{ $message }}</div>@enderror
                                    </div>

                                    @if ($denganSopir === 'ya')
                                        <div class="col-12">
                                            {{-- Bintangnya muncul HANYA saat syaratnya aktif —
                                                 tujuan wajib pada sewa bersopir, tidak pada
                                                 lepas kunci. Bintang pada medan yang sebenarnya
                                                 boleh kosong membuat orang berhenti memercayai
                                                 bintangnya. --}}
                                            <label class="dsb-label">Tujuan <span class="dsb-wajib">*</span></label>
                                            <input type="text" class="dsb-isian" wire:model.blur="tujuan"
                                                value="{{ $tujuan }}" placeholder="Mis. Bromo">
                                            @error('tujuan')<div class="dsb-galat">{{ $message }}</div>@enderror
                                            <div class="sw-bantu">
                                                Sopir dan lembar serah terima membacanya dari sini.
                                            </div>
                                        </div>
                                    @else
                                        <div class="col-12">
                                            <label class="dsb-label">Lokasi pengembalian</label>
                                            <input type="text" class="dsb-isian" wire:model="lokasiKembali"
                                                value="{{ $lokasiKembali }}"
                                                placeholder="Kosongkan bila sama dengan lokasi pengantaran">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu k-5">
                            <div class="dsb-kartu-kepala">
                                <div class="dsb-kartu-kepala-kiri">
                                    <span class="dsb-ikon is-kecil" style="--c: #0f766e"><i class="bi bi-person-vcard"></i></span>
                                        <div>
                                            <h2 class="dsb-kartu-judul">Penyewa</h2>
                                            <span class="dsb-kartu-sub">Siapa yang memesan, dan ke mana dihubungi.</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="dsb-kartu-isi is-tegak">
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="dsb-label">Nama <span class="dsb-wajib">*</span></label>
                                            <input type="text" class="dsb-isian" wire:model="nama" value="{{ $nama }}">
                                            @error('nama')<div class="dsb-galat">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="col-12">
                                            <label class="dsb-label">WhatsApp <span class="dsb-wajib">*</span></label>
                                            <input type="text" class="dsb-isian" wire:model="whatsapp"
                                                value="{{ $whatsapp }}" placeholder="0812-3456-7890">
                                            @error('whatsapp')<div class="dsb-galat">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="col-12">
                                            <label class="dsb-label">
                                                Email <span class="text-muted fw-normal">(opsional)</span>
                                            </label>
                                            {{-- Opsional di sini, wajib di borang publik: penyewa
                                                 yang menelepon kerap tidak punya surel, dan menolak
                                                 pesanannya karena itu berarti kehilangan pesanan
                                                 yang sudah disepakati. --}}
                                            <input type="email" class="dsb-isian" wire:model="email" value="{{ $email }}">
                                            @error('email')<div class="dsb-galat">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="col-12">
                                            <label class="dsb-label">Status</label>
                                            {{-- Boleh langsung 'dp_masuk': pesanan telepon kerap
                                                 sudah disertai transfer sebelum barisnya dibuat. --}}
                                            <select class="dsb-isian" wire:model="status">
                                                @foreach ($daftarStatus as $kunci => $label)
                                                    <option value="{{ $kunci }}" @selected($status === $kunci)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                    </div>

                                    <div class="sw-catatan">
                                        <label class="dsb-label">Catatan</label>
                                        <textarea rows="3" class="dsb-isian" wire:model="catatan">{{ $catatan }}</textarea>
                                        @error('catatan')<div class="dsb-galat">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="sw-kaki">
                                        <button type="submit" class="dsb-tombol is-utama" wire:loading.attr="disabled">
                                            <span wire:loading.remove wire:target="simpan"><i class="bi bi-check-lg"></i> Simpan</span>
                                            {{-- Tanpa kelas, dan itu bukan kelupaan: Livewire
                                                 menyembunyikan medan wire:loading lewat aturan
                                                 (0,2,0) di <head>, dan kelas apa pun di <body>
                                                 dengan kekhususan sama menang karena urutan —
                                                 spinnernya lalu berputar sebelum ditekan. --}}
                                            <span wire:loading wire:target="simpan">Menyimpan…</span>
                                        </button>
                                        <a href="{{ route('admin.orcha.penyewaan') }}" wire:navigate
                                            class="dsb-tombol is-lembut" style="--ikon: #64748b">
                                            <i class="bi bi-x-lg"></i><span>Batal</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- ===== Perkiraan biaya =====

                             Isinya SAMA dengan panel di borang publik, dan itu
                             disengaja: admin yang menerima telepon sedang
                             menyebutkan angka ini sementara penyewa membacanya
                             sendiri di situs. Dua angka yang berbeda untuk satu
                             pesanan adalah percakapan yang tidak bisa
                             diselesaikan lewat telepon.

                             Seluruhnya dihitung Orcha — lihat catatan di
                             $biaya.

                             Tempatnya di DASAR borang, selebar penuh. Sempat
                             dipindah ke kolom kanan supaya berdampingan dengan
                             isian yang mengubahnya — jaraknya terukur turun
                             dari 558px ke −74px — dan dikembalikan ke sini
                             atas permintaan pemilik proyek, yang sudah melihat
                             kedua bentuknya berdampingan. --}}
                        <div class="dsb-kartu k-12">
                            <div class="dsb-kartu-kepala">
                                <div class="dsb-kartu-kepala-kiri">
                                    <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-calculator"></i></span>
                                    <div>
                                        <h2 class="dsb-kartu-judul">Perkiraan biaya</h2>
                                        <span class="dsb-kartu-sub">Ikut berubah tiap pilihan di atas diubah.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="dsb-kartu-isi">
                                @if (($biaya['rincian'] ?? []) !== [])
                                    <div class="sw-hitung">
                                        <dl class="sw-rincian">
                                            @foreach ($biaya['rincian'] as $pos)
                                                <div class="sw-rincian-baris">
                                                    <dt class="sw-rincian-label">
                                                        {{ $pos['label'] }}
                                                        <span class="sw-rincian-ket">{{ $pos['keterangan'] }}</span>
                                                    </dt>
                                                    <dd class="sw-rincian-angka">Rp {{ number_format((float) $pos['jumlah'], 0, ',', '.') }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>

                                        <div class="sw-total">
                                            <span class="sw-total-label">Perkiraan total</span>
                                            <span class="sw-total-angka">Rp {{ number_format((float) ($biaya['estimasi'] ?? 0), 0, ',', '.') }}</span>
                                            <p class="sw-total-ket">
                                                {{ $unit['sebutan'] ?? $unit['nama'] ?? '' }}
                                                · {{ $denganSopir === 'ya' ? 'dengan sopir' : 'lepas kunci' }}@if ($luarKota) · luar kota @endif
                                            </p>
                                        </div>
                                    </div>

                                    @if (! empty($biaya['sampai']))
                                        <div class="sw-tenggat">
                                            <i class="bi bi-clock-history"></i>
                                            <span>Unit ditunggu kembali
                                                <b>{{ \Carbon\Carbon::parse($biaya['sampai'])->locale('id')->translatedFormat('j F Y, H:i') }}</b></span>
                                        </div>
                                    @endif

                                    <p class="sw-ingat-perkiraan">
                                        Angka ini perkiraan. Biaya final dipastikan setelah ketersediaan
                                        unitnya dicek, dan belum termasuk BBM, tol, parkir, serta tiket
                                        masuk lokasi.
                                    </p>
                                @elseif ($unitId === '')
                                    {{-- Bukan keadaan kosong yang perlu digambar besar-besar:
                                         ini urutan kerja yang wajar, unitnya memang dipilih
                                         lebih dulu. --}}
                                    <p class="sw-ingat-perkiraan">
                                        Pilih unitnya dulu — perkiraan biayanya langsung terhitung di sini.
                                    </p>
                                @else
                                    {{-- Dua sebab yang berbeda, dan keduanya disebutkan: satuan
                                         yang tidak bertarif di unit itu, atau Orcha yang sedang
                                         tidak terjangkau. "Rp 0" TIDAK pernah digambar — nol
                                         rupiah adalah harga, dan admin akan menyebutkannya. --}}
                                    <p class="sw-ingat-perkiraan">
                                        Perkiraannya belum bisa dihitung untuk pilihan ini. Biasanya karena
                                        unitnya tidak bertarif pada satuan yang dipilih — atau Orcha sedang
                                        tidak terjangkau.
                                    </p>
                                @endif
                            </div>
                        </div>

                </form>
            @endif
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
