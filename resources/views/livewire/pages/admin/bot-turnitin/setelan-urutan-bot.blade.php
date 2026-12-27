@section('title')
Urutan Pengecekan || lemon
@stop

<div>
    @include('livewire.pages.admin.partials.dasbor-gaya')

    @php
        $daftarLangkah = \App\Support\SetelanUrutanBot::LANGKAH;
        $rantai = $this->rantai();
        $jumlah = count($urutan);
    @endphp

    <style>
        /* Gaya khusus layar Urutan Pengecekan. Dasarnya bahasa rupa dasbor;
           di sini hanya yang tidak ada di sana. Inline, bukan lewat Vite:
           public/build masuk .gitignore dan tidak ikut ter-deploy. */
        .su-baris {
            display: grid; gap: 12px 16px; align-items: center;
            grid-template-columns: auto minmax(0, 1fr) auto auto;
            padding: 16px clamp(14px, 2vw, 20px);
            border-bottom: 1px solid #f1f5f9;
        }
        .su-baris:last-of-type { border-bottom: 0; }
        .su-baris.is-mati { background: #fcfcfd; }

        /* Nomor urut: yang menjawab "yang mana dicoba duluan" dalam sekali
           lihat. Langkah yang dimatikan tidak diberi nomor — ia tidak punya
           giliran, dan memberinya nomor membuat rantainya terbaca salah. */
        .su-no {
            width: 34px; height: 34px; flex: 0 0 34px;
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 11px; font-size: .86rem; font-weight: 800;
            background: #ede9fe; color: #6d28d9;
        }
        .su-no.is-mati { background: #f1f5f9; color: #94a3b8; }

        .su-nama { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .su-teks { min-width: 0; }
        .su-teks b { display: block; font-size: .94rem; font-weight: 800; color: #1c1f26; }
        .su-teks .su-ket { display: block; font-size: .8rem; color: #64748b; line-height: 1.5; margin-top: 2px; }
        .su-baris.is-mati .su-teks b { color: #64748b; }

        /* Naik / turun: tombol, bukan seret. Dasbor ini dipakai dari HP juga,
           dan seret-taruh di layar sentuh menuntut menahan jari pada baris yang
           ikut menggulir — tombol tidak pernah salah mengerti. */
        .su-geser { display: inline-flex; gap: 6px; }
        .su-geser button {
            width: 36px; height: 36px; border-radius: 10px; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center;
            border: 1px solid #e9edf3; background: #fff; color: #475569;
            font-size: .95rem; transition: background .15s ease, color .15s ease;
        }
        .su-geser button:hover:not(:disabled) { background: #f1f5f9; color: #1c1f26; }
        .su-geser button:disabled { opacity: .4; cursor: not-allowed; }

        /* Dua pilihan dalam satu bingkai: satu kendali, bukan dua tombol lepas. */
        .su-pilih {
            display: inline-flex; padding: 3px; border-radius: 12px;
            background: #f1f5f9; border: 1px solid #e9edf3;
        }
        .su-pilih button {
            border: 0; background: transparent; cursor: pointer;
            padding: 7px 14px; border-radius: 9px; white-space: nowrap;
            font-size: .8rem; font-weight: 700; color: #64748b;
            transition: background .15s ease, color .15s ease, box-shadow .15s ease;
        }
        .su-pilih button:hover { color: #1c1f26; }
        .su-pilih button.is-on {
            background: #fff; color: var(--c, #1c1f26);
            box-shadow: 0 1px 3px rgba(16, 24, 40, .12);
        }
        .su-pilih button:focus-visible { outline: 2px solid var(--c, #7c3aed); outline-offset: 1px; }

        /* Rantai sebagai kalimat — akibat setelannya terbaca tanpa harus
           membayangkan urutan barisnya sendiri. */
        .su-rantai { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; margin-top: 10px; }
        .su-panah { color: #94a3b8; font-size: .8rem; }

        .su-kaki {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 12px; padding: 16px clamp(14px, 2vw, 20px); border-top: 1px solid #f1f5f9;
        }
        .su-kaki-ket { font-size: .8rem; color: #64748b; max-width: 60ch; line-height: 1.55; }

        @media (max-width: 767.98px) {
            .su-baris { grid-template-columns: auto minmax(0, 1fr); }
            /* Kendalinya turun ke baris sendiri, sejajar teksnya — bukan
               berdesakan 4 kolom dalam 390px, yang membuat labelnya pecah. */
            .su-geser, .su-pilih { grid-column: 2 / -1; }
            .su-pilih { width: 100%; }
            .su-pilih button { flex: 1 1 0; padding: 9px 6px; }
        }
    </style>

    <div class="dsb">
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Urutan Pengecekan</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        Bot mencoba langkah-langkah ini dari atas ke bawah. Yang di bawah hanya
                        dipakai kalau yang di atasnya tidak bisa — mis. layanannya mati, paketnya
                        habis, atau saringan yang dipesan pelanggan tidak tersedia di sana.
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.bot-turnitin.saringan') }}" wire:navigate class="dsb-tombol is-lembut">
                    <i class="bi bi-sliders"></i><span>Saringan</span>
                </a>
                <a href="{{ route('admin.pesanantoko.index') }}" wire:navigate class="dsb-tombol is-lembut">
                    <i class="bi bi-arrow-left"></i><span>Pesanan Toko</span>
                </a>
            </div>
        </header>

        <section class="dsb-bagian">
            <div class="dsb-rak">
                {{-- Dua hal yang paling mudah disalahpahami, jadi ditaruh paling
                     atas. Yang kedua adalah jalur uang: tanpa kalimat itu, admin
                     bisa mengira menaruh cekplagiat di urutan dua berarti setiap
                     pesanan "dicoba dua kali" — padahal yang kedua hanya jalan
                     bila yang pertama gagal SEBELUM berkasnya terkirim. --}}
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="dsb-tugas" style="--c: #0284c7">
                            <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-info-circle-fill"></i></span>
                            <div>
                                <b>Berlaku untuk pengecekan yang diambil bot setelah ini.</b>
                                <span>
                                    Pesanan yang sedang dikerjakan — termasuk yang sudah terkirim dan
                                    tinggal menunggu laporannya — meneruskan jalur yang sudah dipilihkan
                                    untuknya. Mengubah urutan di sini tidak memindahkan pekerjaan yang
                                    sedang berjalan dan tidak membuat dokumen mana pun dicek ulang.
                                </span>
                            </div>
                        </div>

                        <div class="dsb-tugas" style="--c: #16a34a">
                            <span class="dsb-ikon is-kecil" style="--c: #16a34a"><i class="bi bi-shield-check"></i></span>
                            <div>
                                <b>Satu dokumen tidak pernah dibayar dua kali.</b>
                                <span>
                                    Langkah berikutnya hanya dicoba kalau langkah sebelumnya gagal
                                    <b>sebelum</b> berkasnya terkirim. Begitu satu penyedia menerima
                                    dokumennya — kuota atau koinnya terpotong — rantai berhenti di situ,
                                    apa pun isi setelan ini.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="dsb-kartu k-12">
                    <div class="pt-daftar-kepala" style="--c: #7c3aed">
                        <div class="pt-daftar-judul">
                            <b>{{ $jumlah }} langkah</b>
                            <span>Geser dengan panah untuk menukar urutan, lalu tekan Simpan.</span>
                        </div>
                    </div>

                    @foreach ($urutan as $posisi => $kode)
                        @php
                            [$label, $ikon, $penyedia, $keterangan] = $daftarLangkah[$kode];
                            $nyala = (bool) ($aktif[$kode] ?? false);
                            // Nomornya mengikuti giliran di RANTAI, bukan nomor
                            // baris: langkah yang dimatikan tidak menghabiskan
                            // satu nomor, jadi "2" memang langkah kedua.
                            $giliran = $nyala ? array_search($kode, $rantai, true) + 1 : null;
                        @endphp

                        <div class="su-baris {{ $nyala ? '' : 'is-mati' }}" wire:key="langkah-{{ $kode }}">
                            <span class="su-no {{ $nyala ? '' : 'is-mati' }}" aria-hidden="true">
                                {{ $giliran ?? '—' }}
                            </span>

                            <div class="su-nama">
                                <span class="dsb-ikon is-kecil" style="--c: {{ $nyala ? '#7c3aed' : '#94a3b8' }}">
                                    <i class="bi {{ $ikon }}"></i>
                                </span>
                                <span class="su-teks">
                                    <b>
                                        {{ $label }}
                                        <span class="dsb-lencana is-abu">{{ $penyedia }}</span>
                                    </b>
                                    <span class="su-ket">{{ $keterangan }}</span>
                                </span>
                            </div>

                            <div class="su-geser" role="group" aria-label="Urutan {{ $label }}">
                                <button type="button" wire:click="naik('{{ $kode }}')"
                                    @disabled($posisi === 0)
                                    title="Naikkan satu tingkat" aria-label="Naikkan {{ $label }}">
                                    <i class="bi bi-arrow-up"></i>
                                </button>
                                <button type="button" wire:click="turun('{{ $kode }}')"
                                    @disabled($posisi === $jumlah - 1)
                                    title="Turunkan satu tingkat" aria-label="Turunkan {{ $label }}">
                                    <i class="bi bi-arrow-down"></i>
                                </button>
                            </div>

                            <div class="su-pilih" role="group" aria-label="Keadaan {{ $label }}">
                                <button type="button" wire:click="pilih('{{ $kode }}', true)"
                                    style="--c: #16a34a" class="{{ $nyala ? 'is-on' : '' }}"
                                    aria-pressed="{{ $nyala ? 'true' : 'false' }}">Dipakai</button>
                                <button type="button" wire:click="pilih('{{ $kode }}', false)"
                                    style="--c: #94a3b8" class="{{ $nyala ? '' : 'is-on' }}"
                                    aria-pressed="{{ $nyala ? 'false' : 'true' }}">Tidak dipakai</button>
                            </div>
                        </div>
                    @endforeach

                    <div class="su-kaki">
                        <div class="su-kaki-ket">
                            <b>Rantai yang akan dipakai bot:</b>
                            <div class="su-rantai">
                                @forelse ($rantai as $i => $kode)
                                    @if ($i > 0)
                                        <i class="bi bi-arrow-right su-panah" aria-hidden="true"></i>
                                    @endif
                                    <span class="dsb-lencana is-hijau">
                                        <i class="bi {{ $daftarLangkah[$kode][1] }}"></i>
                                        {{ $daftarLangkah[$kode][0] }}
                                    </span>
                                @empty
                                    {{-- Keadaan yang paling pantas diperingatkan: bot
                                         tidak punya satu pun cara mengerjakan pesanan,
                                         dan panel dasbor tetap berlampu "Aktif". --}}
                                    <span class="dsb-lencana is-merah">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                        Tidak ada — bot tidak akan mengambil antrean sama sekali
                                    </span>
                                @endforelse
                            </div>
                        </div>

                        <button type="button" wire:click="simpan" wire:loading.attr="disabled" wire:target="simpan"
                            class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpan">
                                <i class="bi bi-check-lg"></i><span>Simpan urutan</span>
                            </span>
                            <span wire:loading.inline-flex wire:target="simpan">
                                <span class="dsb-putar is-kecil"></span><span>Menyimpan…</span>
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </div>

    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.layout.sweetalert')
</div>
