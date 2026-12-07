@section('title')
Saringan Turnitin || lemon
@stop

<div>
    @include('livewire.pages.admin.partials.dasbor-gaya')

    @php
        $daftarFilter = \App\Support\SetelanFilterTurnitin::FILTER;
        $pilihanKeadaan = \App\Support\SetelanFilterTurnitin::KEADAAN;
        $MATI = \App\Support\SetelanFilterTurnitin::MATI;
        $NYALA = \App\Support\SetelanFilterTurnitin::NYALA;

        // Warna per keadaan — dinamai menurut PERANnya, bukan warnanya.
        $warnaKeadaan = [
            $NYALA => '#16a34a',
            \App\Support\SetelanFilterTurnitin::PILIHAN => '#0284c7',
            $MATI => '#94a3b8',
        ];
    @endphp

    <style>
        /* Gaya khusus layar Saringan Turnitin. Dasarnya bahasa rupa dasbor;
           di sini hanya yang tidak ada di sana. Inline, bukan lewat Vite:
           public/build masuk .gitignore dan tidak ikut ter-deploy. */
        .sf-baris {
            display: grid; gap: 12px 18px; align-items: center;
            grid-template-columns: minmax(0, 1fr) auto;
            padding: 16px clamp(14px, 2vw, 20px);
            border-bottom: 1px solid #f1f5f9;
        }
        .sf-baris:last-of-type { border-bottom: 0; }
        .sf-nama { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .sf-teks { min-width: 0; }
        .sf-teks b { display: block; font-size: .94rem; font-weight: 800; color: #1c1f26; }
        .sf-teks span { display: block; font-size: .8rem; color: #64748b; line-height: 1.5; }

        /* Tiga pilihan berjajar dalam satu bingkai: satu kendali, bukan tiga
           tombol lepas. Tiga tombol lepas membuat admin mengira ia boleh
           menekan lebih dari satu. */
        .sf-pilih {
            display: inline-flex; padding: 3px; border-radius: 12px;
            background: #f1f5f9; border: 1px solid #e9edf3;
        }
        .sf-pilih button {
            border: 0; background: transparent; cursor: pointer;
            padding: 7px 14px; border-radius: 9px; white-space: nowrap;
            font-size: .8rem; font-weight: 700; color: #64748b;
            transition: background .15s ease, color .15s ease, box-shadow .15s ease;
        }
        .sf-pilih button:hover { color: #1c1f26; }
        .sf-pilih button.is-on {
            background: #fff; color: var(--c, #1c1f26);
            box-shadow: 0 1px 3px rgba(16, 24, 40, .12);
        }
        .sf-pilih button:focus-visible { outline: 2px solid var(--c, #7c3aed); outline-offset: 1px; }

        /* Ambang: muncul di bawah barisnya, menjorok sejajar teksnya. */
        .sf-ambang {
            grid-column: 1 / -1; margin-left: 50px;
            padding: 12px 14px; border-radius: 12px;
            background: #fffdf8; border: 1px solid #fde9c8;
        }
        .sf-ambang-judul { display: block; font-size: .78rem; font-weight: 700; color: #92400e; margin-bottom: 9px; }
        .sf-ambang-isi { display: flex; flex-wrap: wrap; align-items: center; gap: 9px; }
        .sf-ambang-isi .dsb-isian { width: auto; min-width: 110px; }
        .sf-satuan { display: inline-flex; border: 1px solid #e9edf3; border-radius: 10px; overflow: hidden; background: #fff; }
        .sf-satuan button {
            border: 0; background: transparent; padding: 9px 14px; cursor: pointer;
            font-size: .82rem; font-weight: 700; color: #94a3b8;
        }
        .sf-satuan button + button { border-left: 1px solid #e9edf3; }
        .sf-satuan button.is-on { background: #f59e0b; color: #fff; }
        .sf-ambang-echo { display: block; margin-top: 9px; font-size: .79rem; color: #15803d; }
        .sf-galat { display: block; margin-top: 7px; font-size: .78rem; color: #b91c1c; }

        /* Ringkasan "yang dilihat pelanggan" — supaya akibat setelannya
           terbaca tanpa perlu membuka halaman /cek milik satu pesanan. */
        .sf-intip { display: flex; flex-wrap: wrap; gap: 7px; margin-top: 10px; }

        .sf-kaki {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 12px; padding: 16px clamp(14px, 2vw, 20px); border-top: 1px solid #f1f5f9;
        }
        .sf-kaki-ket { font-size: .8rem; color: #64748b; max-width: 56ch; line-height: 1.55; }

        @media (max-width: 767.98px) {
            .sf-baris { grid-template-columns: minmax(0, 1fr); }
            .sf-pilih { width: 100%; }
            .sf-pilih button { flex: 1 1 0; padding: 9px 6px; }
            .sf-ambang { margin-left: 0; }
        }
    </style>

    <div class="dsb">
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Saringan Turnitin</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        Bagian dokumen yang tidak dihitung sebagai kemiripan. Yang Anda setel di sini
                        dipakai bot saat mengirim dokumen ke submitin, dan menentukan pilihan apa saja
                        yang dilihat pelanggan di halaman unggah.
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.pesanantoko.index') }}" wire:navigate class="dsb-tombol is-lembut">
                    <i class="bi bi-arrow-left"></i><span>Pesanan Toko</span>
                </a>
            </div>
        </header>

        <section class="dsb-bagian">
            <div class="dsb-rak">
                {{-- Peringatan yang paling mudah disalahpahami, jadi ditaruh
                     paling atas: setelan ini TIDAK menyentuh pekerjaan yang
                     sudah berjalan. Tanpa kalimat ini admin akan mengubahnya
                     lalu menunggu hasil lama ikut berubah. --}}
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi">
                        <div class="dsb-tugas" style="--c: #0284c7">
                            <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-info-circle-fill"></i></span>
                            <div>
                                <b>Berlaku untuk pengecekan baru saja.</b>
                                <span>
                                    Dokumen yang sudah diunggah membawa saringannya sendiri — termasuk yang
                                    masih diantre bot. Mengubah setelan di sini tidak mengubah hasil yang
                                    sudah ada, dan tidak membuat dokumen mana pun dicek ulang.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="dsb-kartu k-12">
                    <div class="pt-daftar-kepala" style="--c: #7c3aed">
                        <div class="pt-daftar-judul">
                            <b>Empat saringan</b>
                            <span>Keempatnya tersedia di submitin.id. Yang dimatikan hilang dari halaman pelanggan.</span>
                        </div>
                    </div>

                    @foreach ($daftarFilter as $kode => [$label, $ikon, $keterangan])
                        @php $keadaan = $filter[$kode] ?? $MATI; @endphp

                        <div class="sf-baris" wire:key="filter-{{ $kode }}">
                            <div class="sf-nama">
                                <span class="dsb-ikon is-kecil" style="--c: {{ $warnaKeadaan[$keadaan] }}">
                                    <i class="bi {{ $ikon }}"></i>
                                </span>
                                <span class="sf-teks">
                                    <b>{{ $label }}</b>
                                    <span>{{ $keterangan }}</span>
                                </span>
                            </div>

                            <div class="sf-pilih" role="group" aria-label="Keadaan {{ $label }}">
                                @foreach ($pilihanKeadaan as $nilai => $teks)
                                    <button type="button"
                                        wire:click="pilih('{{ $kode }}', '{{ $nilai }}')"
                                        style="--c: {{ $warnaKeadaan[$nilai] }}"
                                        class="{{ $keadaan === $nilai ? 'is-on' : '' }}"
                                        aria-pressed="{{ $keadaan === $nilai ? 'true' : 'false' }}">
                                        {{ $teks }}
                                    </button>
                                @endforeach
                            </div>

                            {{-- Ambang hanya untuk dua saringan yang memang
                                 memakai angka, dan hanya saat saringannya
                                 tidak mati: angka untuk saringan yang tidak
                                 dipakai cuma menambah isian yang harus
                                 diabaikan mata. --}}
                            @if ($kode === 'sumber_kecil' && $keadaan !== $MATI)
                                <div class="sf-ambang">
                                    <span class="sf-ambang-judul">Abaikan sumber yang kemiripannya di bawah</span>
                                    <div class="sf-ambang-isi">
                                        <input type="number" min="1" inputmode="numeric" class="dsb-isian"
                                            wire:model.live.debounce.400ms="sumberNilai"
                                            aria-label="Angka ambang Exclude Source">
                                        <div class="sf-satuan">
                                            <button type="button" wire:click="$set('sumberSatuan','persen')"
                                                class="{{ $sumberSatuan === 'persen' ? 'is-on' : '' }}">Persen (%)</button>
                                            <button type="button" wire:click="$set('sumberSatuan','kata')"
                                                class="{{ $sumberSatuan === 'kata' ? 'is-on' : '' }}">Jumlah kata</button>
                                        </div>
                                    </div>
                                    @error('sumberNilai')
                                        <span class="sf-galat">{{ $message }}</span>
                                    @else
                                        <span class="sf-ambang-echo">
                                            <i class="bi bi-check-circle-fill"></i>
                                            Sumber di bawah {{ (int) $sumberNilai }}{{ $sumberSatuan === 'persen' ? '%' : ' kata' }} tidak dihitung.
                                        </span>
                                    @enderror
                                </div>
                            @endif

                            @if ($kode === 'kecocokan_kecil' && $keadaan !== $MATI)
                                <div class="sf-ambang">
                                    <span class="sf-ambang-judul">Abaikan kecocokan yang lebih pendek dari</span>
                                    <div class="sf-ambang-isi">
                                        <input type="number" min="1" inputmode="numeric" class="dsb-isian"
                                            wire:model.live.debounce.400ms="kecocokanNilai"
                                            aria-label="Jumlah kata Exclude Matches">
                                        <span class="dsb-lencana is-abu">kata</span>
                                    </div>
                                    @error('kecocokanNilai')
                                        <span class="sf-galat">{{ $message }}</span>
                                    @else
                                        <span class="sf-ambang-echo">
                                            <i class="bi bi-check-circle-fill"></i>
                                            Kecocokan di bawah {{ (int) $kecocokanNilai }} kata tidak dihitung.
                                        </span>
                                    @enderror
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <div class="sf-kaki">
                        <div class="sf-kaki-ket">
                            <b>Yang dilihat pelanggan nanti:</b>
                            <div class="sf-intip">
                                @php
                                    $adaYangBoleh = false;
                                @endphp
                                @foreach ($daftarFilter as $kode => [$label, $ikon, $keterangan])
                                    @if (($filter[$kode] ?? $MATI) !== $MATI)
                                        @php $adaYangBoleh = true; @endphp
                                        <span class="dsb-lencana {{ ($filter[$kode] ?? $MATI) === $NYALA ? 'is-hijau' : 'is-biru' }}">
                                            <i class="bi {{ ($filter[$kode] ?? $MATI) === $NYALA ? 'bi-check-square-fill' : 'bi-square' }}"></i>
                                            {{ $label }}
                                        </span>
                                    @endif
                                @endforeach

                                @unless ($adaYangBoleh)
                                    {{-- Keadaan yang paling pantas diperingatkan: panel
                                         saringan hilang sama sekali dari halaman unggah,
                                         dan tidak ada satu pun pesan di sana yang
                                         menjelaskan kenapa. --}}
                                    <span class="dsb-lencana is-merah">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                        Tidak ada — panel saringan tidak akan muncul sama sekali
                                    </span>
                                @endunless
                            </div>
                        </div>

                        <button type="button" wire:click="simpan" wire:loading.attr="disabled" wire:target="simpan"
                            class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpan">
                                <i class="bi bi-check-lg"></i><span>Simpan setelan</span>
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
