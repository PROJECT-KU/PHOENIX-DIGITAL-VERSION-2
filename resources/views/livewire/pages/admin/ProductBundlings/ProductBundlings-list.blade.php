@section('title')
Data Paket Bundling || lemon
@stop
<div>
    {{-- Kerangka mengikuti dasbor (bahasa rupa dsb-*), sama dengan Pesanan Toko
         dan Banner. Lihat partials/dasbor-gaya. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.ProductBundlings.partials.paket-gaya')

    @php
        $bolehBuat = (bool) auth()->user()?->hasPermission('create_bundlings');
        $bolehUbah = (bool) auth()->user()?->hasPermission('edit_bundlings');
        $bolehHapus = (bool) auth()->user()?->hasPermission('delete_bundlings');
        $adaSaringan = $searchProductBundlings || $keadaan;

        // Peta warna keadaan: sama persis dengan daftar Banner, karena
        // pertanyaannya sama — "apakah ini tampil untuk pembeli sekarang?".
        $gayaKeadaan = [
            'success' => ['is-hijau', '#16a34a', 'bi-broadcast'],
            'info' => ['is-biru', '#0284c7', 'bi-clock-history'],
            'danger' => ['is-merah', '#dc2626', 'bi-calendar-x'],
            'secondary' => ['is-abu', '#64748b', 'bi-eye-slash'],
        ];
        $kartuKeadaan = [
            '' => ['Semua', 'bi-boxes', '#7c3aed', $hitung['semua']],
            'tayang' => ['Tayang', 'bi-broadcast', '#16a34a', $hitung['tayang']],
            'terjadwal' => ['Terjadwal', 'bi-clock-history', '#0284c7', $hitung['terjadwal']],
            'berakhir' => ['Berakhir', 'bi-calendar-x', '#dc2626', $hitung['berakhir']],
            'nonaktif' => ['Non-aktif', 'bi-eye-slash', '#64748b', $hitung['nonaktif']],
        ];
        $angka = fn ($teks) => (int) preg_replace('/[^0-9]/', '', (string) $teks);
    @endphp

    <div class="dsb">
        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Data Paket Bundling</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block"><i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    <span class="d-block">Paket gabungan di etalase toko — tayang otomatis sesuai status &amp; jadwalnya.</span>
                </p>
            </div>
            @if ($bolehBuat)
                <div class="dsb-hero-aksi">
                    <a wire:navigate href="{{ route('admin.Bundlings.create') }}" class="dsb-tombol is-utama">
                        <i class="bi bi-plus-lg"></i><span>Tambah Paket</span>
                    </a>
                </div>
            @endif
        </header>

        {{-- ================== KEADAAN (sekaligus saringan) ================== --}}
        <nav class="pb-keadaan" aria-label="Saring menurut keadaan tayang">
            @foreach ($kartuKeadaan as $nilai => [$label, $ikon, $warna, $jumlah])
                <button type="button" class="pb-keadaan-btn {{ $keadaan === $nilai ? 'is-aktif' : '' }}" style="--c: {{ $warna }}"
                    wire:click="$set('keadaan', '{{ $nilai }}')" aria-pressed="{{ $keadaan === $nilai ? 'true' : 'false' }}">
                    <span class="pb-keadaan-ikon"><i class="bi {{ $ikon }}"></i></span>
                    <span class="pb-keadaan-teks"><b>{{ $jumlah }}</b><span>{{ $label }}</span></span>
                </button>
            @endforeach
        </nav>

        {{-- ================== CARI ================== --}}
        <section class="dsb-kartu">
            <div class="dsb-kartu-isi d-flex align-items-center gap-3 flex-wrap">
                <div class="dsb-cari flex-grow-1">
                    <i class="bi bi-search"></i>
                    <input type="search" class="dsb-isian" wire:model.live.debounce.300ms="searchProductBundlings"
                        placeholder="Cari nama paket, produk isinya, harga, atau status…" aria-label="Cari paket bundling">
                    @if ($searchProductBundlings)
                        <button type="button" class="dsb-cari-hapus" wire:click="$set('searchProductBundlings', '')" title="Hapus pencarian"><i class="bi bi-x-lg"></i></button>
                    @endif
                </div>
                <span class="dsb-chip is-memuat" wire:loading.inline-flex wire:target="searchProductBundlings,keadaan,gotoPage,nextPage,previousPage">
                    <span class="dsb-putar is-kecil"></span>Memuat…
                </span>
            </div>
        </section>

        {{-- ================== TABEL ================== --}}
        <section wire:loading.class="dsb-sedang-muat" wire:target="searchProductBundlings,keadaan,gotoPage,nextPage,previousPage">
            @if ($ProductBundlings->isEmpty())
                <div class="dsb-kartu">
                    <div class="dsb-kosong">
                        <span class="dsb-kosong-ikon"><i class="bi {{ $adaSaringan ? 'bi-funnel' : 'bi-boxes' }}"></i></span>
                        <p class="dsb-kosong-judul">{{ $adaSaringan ? 'Tidak ada paket yang cocok' : 'Belum ada paket bundling' }}</p>
                        <p class="dsb-kosong-ket">{{ $adaSaringan ? 'Coba kata kunci atau keadaan lain.' : 'Tambahkan paket untuk tampil di etalase toko.' }}</p>
                        @if ($bolehBuat && ! $adaSaringan)
                            <a wire:navigate href="{{ route('admin.Bundlings.create') }}" class="dsb-tombol is-utama" style="margin-top: 14px;">
                                <i class="bi bi-plus-lg"></i><span>Tambah Paket</span>
                            </a>
                        @endif
                    </div>
                </div>
            @else
                <div class="dsb-kartu">
                    <div class="dsb-kartu-isi">
                        <div class="dsb-tabel-bungkus">
                            <table class="dsb-tabel">
                                <thead>
                                    <tr>
                                        <th>Paket</th>
                                        <th class="k-lebar">Isi Paket</th>
                                        <th class="pb-k-harga">Harga</th>
                                        <th class="pb-k-keadaan">Keadaan</th>
                                        <th class="k-lebar">Jadwal</th>
                                        <th style="text-align: right;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($ProductBundlings as $item)
                                        @php
                                            [$labelKeadaan, $warnaKeadaan] = $item->keadaanTayang();
                                            [$lencana, $cKeadaan, $ikonKeadaan] = $gayaKeadaan[$warnaKeadaan] ?? $gayaKeadaan['secondary'];
                                            $awal = $angka($item->harga_awal);
                                            $bayar = $angka($item->harga_bundling);
                                            $hemat = $awal > $bayar ? $awal - $bayar : 0;
                                            $hidup = $item->status === 'active';
                                            $adaGambar = $item->gambarAda();
                                            // Dibaca dari relasi yang SUDAH dimuat (with product1..5), bukan
                                            // Product::find() per baris: sepuluh paket berisi lima produk
                                            // berarti lima puluh kueri tambahan untuk satu halaman daftar.
                                            $durasi = collect($item->bundleProducts())->keyBy('product_id');
                                            $isi = collect([1, 2, 3, 4, 5])
                                                ->map(fn ($i) => $item->{'product'.$i})
                                                ->filter()
                                                ->map(fn ($p) => [
                                                    'nama' => $p->nama_akun,
                                                    'produk' => $p,
                                                    'nilai' => $durasi->get($p->id)['duration_value'] ?? 1,
                                                    'tipe' => $durasi->get($p->id)['duration_type'] ?? 'bulan',
                                                ])
                                                ->values();
                                        @endphp
                                        <tr wire:key="paket-{{ $item->id }}">
                                            <td data-judul="Paket">
                                                <span class="dsb-tabel-utama">
                                                    @if ($adaGambar)
                                                        <button type="button" class="pb-ubin" title="Lihat gambar {{ $item->nama_paket }}"
                                                            onclick="pbLihatGambar('{{ $item->gambarUrl() }}')">
                                                            <img src="{{ $item->gambarUrl() }}" alt="{{ $item->nama_paket }}" loading="lazy">
                                                        </button>
                                                    @else
                                                        <span class="pb-ubin is-kosong" title="Gambar tidak ditemukan di server"><i class="bi bi-image"></i></span>
                                                    @endif
                                                    <span class="dsb-tabel-teks">
                                                        <span class="dsb-tabel-judul">{{ $item->nama_paket }}</span>
                                                        <span class="dsb-tabel-meta">
                                                            <span class="dsb-tabel-samar"><i class="bi bi-box-seam"></i>{{ $isi->count() }} produk</span>
                                                            @if (! $adaGambar)
                                                                <span class="dsb-lencana is-merah" title="Berkas gambarnya tidak ada di server"><i class="bi bi-exclamation-triangle"></i>Gambar hilang</span>
                                                            @endif
                                                        </span>
                                                    </span>
                                                </span>
                                            </td>
                                            <td class="k-lebar" data-judul="Isi Paket">
                                                @if ($isi->isEmpty())
                                                    <span class="dsb-tabel-samar">—</span>
                                                @else
                                                    <span class="pb-isi">
                                                        @foreach ($isi as $b)
                                                            <span class="pb-isi-pil" title="{{ $b['nama'] }}">
                                                                {{ $b['nama'] }}
                                                                <small>{{ $b['nilai'] }} {{ \App\Support\SatuanDurasi::label($b['produk'], $b['tipe']) }}</small>
                                                            </span>
                                                        @endforeach
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="pb-k-harga" data-judul="Harga">
                                                <span class="pb-harga">
                                                    <b>{{ $item->harga_bundling }}</b>
                                                    @if ($hemat)
                                                        <s>{{ $item->harga_awal }}</s>
                                                        <span class="pb-hemat">Hemat Rp{{ number_format($hemat, 0, ',', '.') }}</span>
                                                    @endif
                                                </span>
                                            </td>
                                            <td class="pb-k-keadaan" data-judul="Keadaan">
                                                <span class="dsb-lencana {{ $lencana }}" style="--c: {{ $cKeadaan }}"><i class="bi {{ $ikonKeadaan }}"></i>{{ $labelKeadaan }}</span>
                                                @if ($bolehUbah)
                                                    <button type="button" class="pb-saklar {{ $hidup ? 'is-hidup' : '' }}" role="switch"
                                                        aria-checked="{{ $hidup ? 'true' : 'false' }}" style="margin-top: 6px;"
                                                        wire:click="alihStatus('{{ $item->id }}')" wire:loading.attr="disabled" wire:target="alihStatus('{{ $item->id }}')">
                                                        <span class="pb-saklar-jalur"><span class="pb-saklar-bulat"></span></span>
                                                        <span>{{ $hidup ? 'Aktif' : 'Non-aktif' }}</span>
                                                    </button>
                                                @endif
                                            </td>
                                            <td class="k-lebar" data-judul="Jadwal">
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-angka">{{ $item->jadwalLabel() ?? 'Tanpa batas' }}</span>
                                                    <span class="dsb-tabel-meta">Dibuat {{ $item->created_at?->locale('id')->translatedFormat('d M Y') }}</span>
                                                </span>
                                            </td>
                                            <td data-judul="Aksi" style="text-align: right;">
                                                <span class="dsb-tabel-aksi">
                                                    @if ($bolehUbah)
                                                        <a wire:navigate href="{{ route('admin.Bundlings.edit', $item) }}" class="dsb-tabel-btn" title="Ubah paket" aria-label="Ubah {{ $item->nama_paket }}">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                    @endif
                                                    @if ($bolehHapus)
                                                        <button type="button" class="dsb-tabel-btn is-bahaya pb-hapus" style="--c: var(--dsb-bahaya)"
                                                            data-id="{{ $item->id }}" data-judul="{{ $item->nama_paket }}" title="Hapus paket" aria-label="Hapus {{ $item->nama_paket }}">
                                                            <i class="bi bi-trash3"></i>
                                                        </button>
                                                    @endif
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($ProductBundlings->hasPages())
                            <div style="margin-top: 14px;">{{ $ProductBundlings->links('vendor.pagination') }}</div>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    </div>

    @include('livewire.layout.sweetalert')

    @push('scripts')
        <script>
            // Dipasang SEKALI di dokumen: halaman ini dibuka ulang lewat
            // wire:navigate, dan pendengar yang dipasang per muat akan menumpuk
            // sehingga satu klik hapus memunculkan beberapa dialog.
            if (!window.__pbDaftarTerpasang) {
                window.__pbDaftarTerpasang = true;

                const gaya = {
                    background: 'rgba(255, 255, 255, 0.95)',
                    backdrop: 'rgba(139, 92, 246, 0.15)',
                    customClass: { popup: 'swal-glossy-popup', confirmButton: 'btn-glossy-confirm', cancelButton: 'btn-glossy-cancel', title: 'swal-glossy-title' },
                    buttonsStyling: false,
                };

                window.pbLihatGambar = function (url) {
                    if (typeof Swal === 'undefined') return;
                    Swal.fire({
                        imageUrl: url, imageAlt: 'Gambar paket', showCloseButton: true, showConfirmButton: false,
                        width: 'auto', padding: '1.25rem', background: 'rgba(255, 255, 255, 0.95)',
                        backdrop: 'rgba(0, 0, 0, 0.5)',
                        customClass: { popup: 'rounded-4 shadow-lg border-0', image: 'rounded-3 shadow-sm m-0' },
                        didOpen: () => {
                            const img = Swal.getImage();
                            if (img) { img.style.maxHeight = '85vh'; img.style.maxWidth = '100%'; img.style.objectFit = 'contain'; }
                        },
                    });
                };

                document.addEventListener('click', (e) => {
                    const hapus = e.target.closest('.pb-hapus');
                    if (!hapus || typeof Swal === 'undefined') return;
                    e.preventDefault();
                    Swal.fire({
                        title: 'Hapus paket ini?',
                        html: '<b>' + (hapus.dataset.judul || '').replace(/[<>&]/g, '') + '</b><br>Gambarnya ikut dihapus permanen dan paket hilang dari etalase.',
                        icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', ...gaya,
                    }).then((r) => {
                        if (!r.isConfirmed) return;
                        const komponen = hapus.closest('[wire\\:id]');
                        if (komponen) Livewire.find(komponen.getAttribute('wire:id')).call('deleteProductBundlings', hapus.dataset.id);
                    });
                });

                window.addEventListener('ProductBundlings-deleted', () => {
                    if (typeof Swal !== 'undefined') Swal.fire({ title: 'Terhapus', text: 'Paket bundling berhasil dihapus.', icon: 'success', timer: 2000, showConfirmButton: false, ...gaya });
                });

                window.addEventListener('delete-error', (e) => {
                    const d = Array.isArray(e.detail) ? (e.detail[0] || {}) : (e.detail || {});
                    if (typeof Swal !== 'undefined') Swal.fire({ title: 'Gagal', text: d.message || 'Paket gagal dihapus.', icon: 'error', timer: 2500, showConfirmButton: false, ...gaya });
                });
            }
        </script>
    @endpush
</div>
