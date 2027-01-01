@section('title')
Tunggakan Rekap || lemon
@stop

<div class="dsb">
    @include('livewire.pages.admin.orcha.partials.tab-rab')

    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    <div class="dsb-halaman">
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <span class="dsb-kicker">Orcha Journey</span>
                <h1 class="dsb-judul-besar">Tunggakan Rekap</h1>
                <p class="dsb-hero-ket">
                    Trip yang sudah selesai tetapi uangnya masih menggantung — tagihan yang
                    belum dicatat, vendor yang belum dilunasi, atau pembayaran yang belum ada
                    buktinya. Diurutkan dari yang paling lama.
                </p>
            </div>
            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.rab') }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                    <i class="bi bi-arrow-left"></i><span>Semua RAB</span>
                </a>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- Angka besarnya lebih dulu. Daftar sepuluh baris tanpa jumlah di
             atasnya tidak menjawab pertanyaan pertama yang dibawa orang ke
             layar ini: "seberapa parah". --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-isi tg-ringkas">
                        <span class="tg-angka">
                            <span class="tg-angka-label">Trip menggantung</span>
                            <span class="tg-angka-nilai">{{ count($semua) }}</span>
                        </span>
                        <span class="tg-angka {{ $kurangTotal > 0 ? 'is-bahaya' : '' }}">
                            <span class="tg-angka-label">Masih harus dibayar</span>
                            <span class="tg-angka-nilai">{{ 'Rp '.number_format(max($kurangTotal, 0), 0, ',', '.') }}</span>
                        </span>
                        <span class="tg-angka">
                            <span class="tg-angka-label">Belum direkap</span>
                            <span class="tg-angka-nilai">{{ collect($semua)->sum('belum_direkap') }} baris</span>
                        </span>
                        <span class="tg-angka">
                            <span class="tg-angka-label">Tanpa bukti</span>
                            <span class="tg-angka-nilai">{{ collect($semua)->sum('tanpa_bukti') }} pembayaran</span>
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    @if (count($semua) > 0)
                        <div class="dsb-kartu-isi rk-saring">
                            <span class="rk-saring-tombol">
                                {{-- Tiga keadaan yang menuntut orang BERBEDA:
                                     "belum direkap" pekerjaan admin keuangan,
                                     "belum lunas" pekerjaan yang memegang uang,
                                     "tanpa bukti" pekerjaan yang memegang
                                     kertasnya. --}}
                                @foreach ([
                                    'semua' => 'Semua',
                                    'belum-direkap' => 'Belum direkap',
                                    'belum-lunas' => 'Belum lunas',
                                    'tanpa-bukti' => 'Tanpa bukti',
                                ] as $kunci => $label)
                                    <button type="button" wire:click="pakaiSaringan('{{ $kunci }}')"
                                        class="rk-saring-cip {{ $saring === $kunci ? 'is-nyala' : '' }}">
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </span>
                            <span class="rk-saring-cari">
                                <i class="bi bi-search"></i>
                                <input type="search" wire:model.live.debounce.300ms="cari"
                                    class="dsb-isian" placeholder="cari kode, judul, atau pelanggan"
                                    aria-label="Cari trip">
                            </span>
                        </div>
                    @endif

                    {{-- "=== []", bukan "count(...) === 0". Pemindai penanda
                         morph Livewire melewatkan penanda PEMBUKA sebuah syarat
                         yang awalan teksnya sama dengan syarat sebelumnya — dan
                         "count($semua)" sudah dipakai bilah saring di atas. --}}
                    @if ($semua === [])
                        <div class="dsb-kartu-isi">
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-check2-circle"></i></span>
                                <p class="dsb-kosong-judul">Tidak ada yang menggantung</p>
                                <p class="dsb-kosong-ket">
                                    Semua trip yang sudah selesai tagihannya terisi, vendornya lunas,
                                    dan pembayarannya berbukti.
                                </p>
                            </div>
                        </div>
                    @elseif ($daftar === [])
                        <div class="dsb-kartu-isi">
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-funnel"></i></span>
                                <p class="dsb-kosong-judul">Tidak ada yang cocok</p>
                                <p class="dsb-kosong-ket">
                                    {{ count($semua) }} trip disaring keluar.
                                    <button type="button" wire:click="pakaiSaringan('semua')"
                                        class="rk-saring-lepas">Tampilkan semua</button>
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="dsb-kartu-isi rk-tabel-isi">
                            <div class="dsb-tabel-bungkus">
                                <table class="dsb-tabel tg-tabel">
                                    <thead>
                                        <tr>
                                            <th>Trip</th>
                                            <th>Menggantung</th>
                                            <th>Masih harus dibayar</th>
                                            <th>Yang belum beres</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($daftar as $t)
                                            <tr wire:key="tg-{{ $t['id'] }}">
                                                <td data-judul="Trip">
                                                    <div class="dsb-tabel-teks">
                                                        <span class="rk-nama-baris">
                                                            <span class="dsb-tabel-judul">{{ $t['judul'] }}</span>
                                                            <span class="rk-kat">{{ $t['kode'] }}</span>
                                                        </span>
                                                        <span class="dsb-tabel-meta">
                                                            <span>{{ $t['tanggal_teks'] ?? '—' }}</span>
                                                            @if ($t['nama_pelanggan'])
                                                                <span class="is-ikon"><i class="bi bi-person"></i>{{ $t['nama_pelanggan'] }}</span>
                                                            @endif
                                                        </span>
                                                    </div>
                                                </td>
                                                <td data-judul="Menggantung">
                                                    {{-- Umurnya, bukan tanggalnya. "73 hari" menuntut
                                                         tindakan; "1 Nov 2026" harus dihitung dulu di
                                                         kepala sebelum artinya terasa. --}}
                                                    <span class="tg-umur {{ ($t['umur_hari'] ?? 0) >= 30 ? 'is-lama' : '' }}">
                                                        {{ $t['umur_hari'] === null ? '—' : $t['umur_hari'].' hari' }}
                                                    </span>
                                                </td>
                                                <td data-judul="Masih harus dibayar">
                                                    @if (($t['kurang_bayar'] ?? 0) > 0)
                                                        <span class="dsb-tabel-angka tg-kurang">{{ $t['kurang_bayar_teks'] }}</span>
                                                    @elseif (($t['kurang_bayar'] ?? 0) < 0)
                                                        <span class="dsb-tabel-angka tg-lebih">lebih {{ $t['kurang_bayar_teks'] }}</span>
                                                    @else
                                                        <span class="dsb-tabel-meta">—</span>
                                                    @endif
                                                </td>
                                                <td data-judul="Yang belum beres">
                                                    @php($belumBeres = (int) ($t['belum_direkap'] ?? 0) + (int) ($t['tanpa_bukti'] ?? 0))
                                                    <span class="rk-keadaan">
                                                        @if (($t['belum_direkap'] ?? 0) > 0)
                                                            <span class="dsb-lencana" style="--c: var(--dsb-awas)">
                                                                <i class="bi bi-dash-circle"></i>{{ $t['belum_direkap'] }} belum direkap
                                                            </span>
                                                        @endif
                                                        @if (($t['tanpa_bukti'] ?? 0) > 0)
                                                            <span class="dsb-lencana" style="--c: var(--dsb-netral)">
                                                                <i class="bi bi-paperclip"></i>{{ $t['tanpa_bukti'] }} tanpa bukti
                                                            </span>
                                                        @endif
                                                        {{-- Dihitung di atas jadi satu angka: syarat yang
                                                             diawali potongan teks yang sama dengan syarat
                                                             sebelumnya membuat penanda morph pembukanya
                                                             dilewatkan, dan pembaruan Livewire sesudahnya
                                                             yang rusak — halamannya sendiri tetap utuh. --}}
                                                        @if ($belumBeres === 0)
                                                            <span class="dsb-lencana" style="--c: var(--dsb-bahaya)">
                                                                <i class="bi bi-exclamation-triangle"></i>tinggal pelunasannya
                                                            </span>
                                                        @endif
                                                    </span>
                                                </td>
                                                <td data-judul="Aksi">
                                                    <span class="dsb-tabel-aksi">
                                                        <a href="{{ route('admin.orcha.rab.rekap', $t['id']) }}" wire:navigate
                                                            class="dsb-tombol is-utama is-kecil">
                                                            <i class="bi bi-receipt"></i><span>Buka rekap</span>
                                                        </a>
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')

    <style>
        .tg-ringkas { display: flex; flex-wrap: wrap; gap: 28px; }
        .tg-angka { display: flex; flex-direction: column; gap: 3px; }
        .tg-angka-label {
            font-size: .68rem; font-weight: 800; letter-spacing: .05em;
            text-transform: uppercase; color: var(--dsb-redup, #94a3b8);
        }
        .tg-angka-nilai {
            font-size: 1.3rem; font-weight: 800; color: var(--dsb-tinta, #1c1f26);
            font-variant-numeric: tabular-nums;
        }
        .tg-angka.is-bahaya .tg-angka-nilai { color: var(--dsb-bahaya, #dc2626); }

        .tg-tabel { min-width: 900px; table-layout: fixed; }
        .tg-tabel thead th:nth-child(1) { width: 34%; }
        .tg-tabel thead th:nth-child(2) { width: 13%; }
        .tg-tabel thead th:nth-child(3) { width: 18%; text-align: right; }
        .tg-tabel thead th:nth-child(4) { width: 21%; }
        .tg-tabel thead th:nth-child(5) { width: 14%; text-align: right; }
        .tg-tabel tbody td:nth-child(3) { text-align: right; }
        .tg-tabel tbody td { overflow-wrap: break-word; }
        .tg-tabel .dsb-tabel-aksi { display: flex; width: 100%; justify-content: flex-end; }

        /* Umur tunggakan. Lewat sebulan ia berhenti jadi keterangan dan jadi
           peringatan — itu batas di mana vendor mulai menagih sendiri. */
        .tg-umur { font-weight: 700; font-variant-numeric: tabular-nums; }
        .tg-umur.is-lama { color: var(--dsb-bahaya, #dc2626); }
        .tg-kurang { font-weight: 800; color: var(--dsb-bahaya, #dc2626); }
        .tg-lebih { font-weight: 700; color: var(--dsb-netral, #6b7280); }

        @media (max-width: 767.98px) {
            .tg-tabel { min-width: 0; table-layout: auto; }
            .tg-ringkas { gap: 16px 24px; }
        }
    </style>
</div>
