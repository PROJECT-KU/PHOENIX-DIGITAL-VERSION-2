@section('title')
Rekap Pengeluaran || lemon
@stop

<div>
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    {{-- Kerangkanya mengikuti layar Pesanan Toko (pt-detail): judul dsb-salam,
         baris tanggal berikon, deret lencana keadaan, lalu tiap bagian dibuka
         .dsb-kepala berwarna. Satu bahasa rupa untuk dua layar yang sama-sama
         "satu catatan uang dibuka penuh". --}}
    <div class="dsb rk-detail">
        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">{{ $rab['kode'] ?? 'Rekap Pengeluaran' }}</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ $rab['judul'] ?? '' }}
                        @if ($rab && $rab['tanggal_mulai'])
                            &middot; berangkat
                            {{ \Carbon\Carbon::parse($rab['tanggal_mulai'])->locale('id')->translatedFormat('l, d F Y') }}
                        @endif
                        @if ($rab && $rab['jumlah_peserta']) &middot; {{ $rab['jumlah_peserta'] }} peserta @endif
                    </span>

                    {{-- Deret lencana keadaan, seperti kepala detail pesanan:
                         yang dicari mata saat layar dibuka adalah "sudah beres
                         atau belum", bukan judulnya. --}}
                    <span class="d-block rk-lencana-kepala">
                        <span class="dsb-lencana {{ ($rab['status'] ?? '') === 'selesai' ? 'is-hijau' : 'is-kuning' }}">
                            <i class="bi {{ ($rab['status'] ?? '') === 'selesai' ? 'bi-flag-fill' : 'bi-hourglass-split' }}"></i>
                            {{ $rab['status_label'] ?? '—' }}
                        </span>

                        @if ($rekap['lengkap'] ?? false)
                            <span class="dsb-lencana is-hijau"><i class="bi bi-check2-circle"></i>Rekap lengkap</span>
                        @else
                            <span class="dsb-lencana is-kuning">
                                <i class="bi bi-list-check"></i>{{ count($rekap['belum_direkap'] ?? []) }} belum direkap
                            </span>
                        @endif

                        @php($kurangKepala = (int) ($rekap['kurang_bayar'] ?? 0))
                        @if ($kurangKepala > 0)
                            <span class="dsb-lencana is-merah">
                                <i class="bi bi-exclamation-octagon"></i>Kurang bayar
                                Rp {{ number_format($kurangKepala, 0, ',', '.') }}
                            </span>
                        @elseif (($rekap['jumlah_baris'] ?? 0) > 0)
                            <span class="dsb-lencana is-hijau"><i class="bi bi-check2"></i>Vendor lunas</span>
                        @endif

                        @if (($rekap['bayar_tanpa_bukti'] ?? 0) > 0)
                            <span class="dsb-lencana is-kuning">
                                <i class="bi bi-paperclip"></i>{{ $rekap['bayar_tanpa_bukti'] }} tanpa bukti
                            </span>
                        @endif
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.rab.susun', $rabId) }}" wire:navigate
                    class="dsb-tombol is-lembut" style="--ikon: #64748b">
                    <i class="bi bi-arrow-left"></i><span>Kembali ke RAB</span>
                </a>
                <a href="{{ route('admin.orcha.rab.pdf', ['rab' => $rabId, 'jenis' => 'internal']) }}"
                    class="dsb-tombol is-lembut" style="--ikon: #4f46e5"
                    title="Berisi modal & margin — jangan dikirim ke pelanggan">
                    <i class="bi bi-lock"></i><span>PDF Internal</span>
                </a>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- Dihitung sekali di sini, dipakai di tiga tempat: catatan di kartu
             untung, cip di kepala rincian, dan rupa barisnya sendiri.

             Dihitung lewat penanda sebaris berkurung, bukan blok bertanda
             penutup: kepala layar ini sudah memakai penanda sebaris, dan
             penutup mana pun yang ditambahkan di bawahnya akan dipasangkan
             dengan pembuka yang salah — seluruh markah di antaranya tertelan
             jadi kode. --}}
        @php($luarBaris = collect($baris)->where('di_luar_rab', true))
        @php($luarTotal = (int) $luarBaris->sum('tagihan'))

        {{-- ========= BELUM SELESAI =========

             Rekap pada trip yang belum jalan adalah angka yang belum ada.
             Tombolnya di sini, bukan cuma di layar RAB: yang membuka rekap
             dan yang menemukan statusnya belum selesai adalah orang yang
             sama, pada detik yang sama. --}}
        @if ($rab && $rab['status'] !== 'selesai')
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12 rk-kartu-awas">
                        <div class="dsb-kartu-isi">
                            <div class="rk-guna">
                                <span class="dsb-ikon is-kecil" style="--c: var(--dsb-awas)">
                                    <i class="bi bi-hourglass-split"></i>
                                </span>
                                <div class="rk-guna-teks">
                                    <strong>Trip ini belum ditandai selesai.</strong>
                                    Statusnya masih <em>{{ $rab['status_label'] }}</em>. Rekapnya boleh diisi
                                    sekarang, tetapi trip ini belum masuk daftar
                                    <em>yang perlu direkap</em> sampai ditandai selesai — dan yang tidak
                                    masuk daftar itulah yang paling lama uangnya menggantung.
                                </div>
                                <button type="button" wire:click="tandaiSelesai" class="dsb-tombol is-utama">
                                    <i class="bi bi-check2-circle"></i><span>Tandai Selesai</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== ANGKA BESARNYA ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-6">
                    <div class="dsb-kartu-isi">
                        <span class="orcha-label-kecil">Untung</span>
                        <div class="rk-untung">
                            <div class="rk-untung-kotak">
                                <span class="dsb-kartu-sub">Rencana (dari RAB)</span>
                                <strong class="rk-angka">{{ 'Rp '.number_format($rekap['untung_rencana'] ?? 0, 0, ',', '.') }}</strong>
                            </div>
                            <div class="rk-untung-kotak is-nyata">
                                <span class="dsb-kartu-sub">Nyata (dari tagihan)</span>
                                <strong class="rk-angka">{{ 'Rp '.number_format($rekap['untung_nyata'] ?? 0, 0, ',', '.') }}</strong>
                            </div>
                        </div>

                        {{-- Angka yang dicari orang saat membuka layar ini. --}}
                        @php($hemat = (int) ($rekap['hemat'] ?? 0))
                        <div class="rk-selisih {{ $hemat > 0 ? 'is-hemat' : ($hemat < 0 ? 'is-rugi' : '') }}">
                            @if ($hemat > 0)
                                <i class="bi bi-arrow-down-circle"></i>
                                <span>Hemat <strong>{{ 'Rp '.number_format($hemat, 0, ',', '.') }}</strong>
                                    — vendor menagih lebih murah daripada RAB.</span>
                            @elseif ($hemat < 0)
                                <i class="bi bi-arrow-up-circle"></i>
                                <span>Tagihan <strong>{{ 'Rp '.number_format(abs($hemat), 0, ',', '.') }}</strong>
                                    lebih mahal daripada RAB.</span>
                            @else
                                <i class="bi bi-dash-circle"></i>
                                <span>Tagihannya pas dengan RAB.</span>
                            @endif
                        </div>

                        {{-- Kalau ada pengeluaran tak terduga, "hemat" di atas
                             sudah ikut dikurangi olehnya — dan tanpa disebut,
                             angka itu terbaca sebagai vendor yang menagih lebih
                             mahal. Dua sebab yang sama sekali berbeda: yang satu
                             salah menawar, yang satu ban bocor di jalan. --}}
                        @if ($luarBaris->count() > 0)
                            <div class="rk-selisih is-luar">
                                <i class="bi bi-exclamation-diamond"></i>
                                <span>Termasuk
                                    <strong>{{ 'Rp '.number_format($luarTotal, 0, ',', '.') }}</strong>
                                    pengeluaran di luar RAB
                                    ({{ $luarBaris->count() }} baris) — tak terduga, jadi tidak pernah
                                    masuk penawaran. Ia menurunkan untung nyata, bukan untung rencana.</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="dsb-kartu k-6">
                    <div class="dsb-kartu-isi">
                        <span class="orcha-label-kecil">Uang keluar</span>
                        <div class="rk-uang">
                            <div><span class="dsb-kartu-sub">RAB</span>
                                <strong>{{ 'Rp '.number_format($rekap['rab_total'] ?? 0, 0, ',', '.') }}</strong></div>
                            <div><span class="dsb-kartu-sub">Tagihan</span>
                                <strong>{{ 'Rp '.number_format($rekap['tagihan_total'] ?? 0, 0, ',', '.') }}</strong></div>
                            <div><span class="dsb-kartu-sub">Dibayar</span>
                                <strong>{{ 'Rp '.number_format($rekap['dibayar_total'] ?? 0, 0, ',', '.') }}</strong></div>
                        </div>

                        @php($kurang = (int) ($rekap['kurang_bayar'] ?? 0))
                        @if ($kurang > 0)
                            {{-- Ini BUKAN hemat, dan itu seluruh gunanya layar ini.
                                 Uang yang masih harus keluar terbaca sebagai untung
                                 kalau tagihannya tidak dicatat terpisah. --}}
                            <div class="rk-selisih is-rugi">
                                <i class="bi bi-exclamation-triangle"></i>
                                <span>Masih kurang bayar
                                    <strong>{{ 'Rp '.number_format($kurang, 0, ',', '.') }}</strong>
                                    ke vendor. Ini utang, bukan untung.</span>
                            </div>
                        @elseif ($kurang < 0)
                            <div class="rk-selisih is-hemat">
                                <i class="bi bi-info-circle"></i>
                                <span>Kelebihan bayar
                                    <strong>{{ 'Rp '.number_format(abs($kurang), 0, ',', '.') }}</strong>
                                    — catat refundnya kalau sudah kembali.</span>
                            </div>
                        @else
                            <div class="rk-selisih">
                                <i class="bi bi-check2-circle"></i><span>Semua tagihan sudah lunas.</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ========= YANG BELUM DIREKAP =========

             Satu hotel yang terlewat membuat seluruh laporannya salah, dan
             angkanya tetap terlihat masuk akal. Jadi namanya disebut. --}}
        @if (! empty($rekap['belum_direkap']))
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12 rk-kartu-awas">
                        <div class="dsb-kartu-isi">
                            <div class="rk-guna">
                                <span class="dsb-ikon is-kecil" style="--c: var(--dsb-awas)">
                                    <i class="bi bi-list-check"></i>
                                </span>
                                <div class="rk-guna-teks">
                                    <strong>{{ count($rekap['belum_direkap']) }} biaya belum diisi tagihannya:</strong>
                                    {{ implode(', ', $rekap['belum_direkap']) }}.
                                    <span class="dsb-kartu-sub d-block">
                                        Sementara ini dihitung sebesar RAB-nya, jadi untung nyata di atas
                                        masih angka sementara.
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        @if (($rekap['bayar_tanpa_bukti'] ?? 0) > 0)
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-isi">
                            <div class="rk-guna">
                                <span class="dsb-ikon is-kecil" style="--c: var(--dsb-netral)">
                                    <i class="bi bi-paperclip"></i>
                                </span>
                                <div class="rk-guna-teks">
                                    <strong>{{ $rekap['bayar_tanpa_bukti'] }} pembayaran belum ada buktinya.</strong>
                                    Angkanya tetap terhitung — yang belum ada cuma lampirannya.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== BARIS BIAYA ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kepala rk-kepala" style="--c: #16a34a">
                    <span class="dsb-kepala-ikon"><i class="bi bi-receipt"></i></span>
                    <div class="dsb-kepala-teks">
                        <span class="dsb-kicker">Rincian</span>
                        <h2 class="dsb-judul">Rincian per biaya</h2>
                        <div class="dsb-chip-deret">
                            <span class="dsb-chip"><i class="bi bi-list-ul"></i>{{ ($rekap['jumlah_baris'] ?? 0) - $luarBaris->count() }} baris dari RAB</span>
                            @if ($luarBaris->count() > 0)
                                <span class="dsb-chip" style="--c: var(--dsb-awas)">
                                    <i class="bi bi-exclamation-diamond"></i>{{ $luarBaris->count() }} di luar RAB
                                </span>
                            @endif
                            <span class="dsb-chip is-samar">Isi tagihan vendor, lalu catat tiap pembayarannya</span>
                        </div>
                    </div>

                    {{-- Tombolnya di kepala bagian, bukan di bawah dua puluh
                         baris: yang baru membayar parkir dadakan membuka layar
                         ini untuk mencatatnya, dan yang harus digulir dulu
                         sampai dasar tidak pernah ditemukan. --}}
                    <span class="rk-kepala-aksi">
                        <button type="button" wire:click="bukaJendelaLuar"
                            class="dsb-tombol is-lembut" style="--ikon: #b45309">
                            <i class="bi bi-plus-circle"></i><span>Pengeluaran di luar RAB</span>
                        </button>
                    </span>
                </div>

                <div class="dsb-kartu k-12">

                    @if (count($baris) === 0)
                        <div class="dsb-kartu-isi">
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-inbox"></i></span>
                                <p class="dsb-kosong-judul">RAB ini belum punya baris biaya</p>
                                <p class="dsb-kosong-ket">
                                    Tidak ada yang bisa direkap sampai biayanya disusun di layar RAB.
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="dsb-kartu-isi rk-daftar">
                            @foreach ($baris as $b)
                                <div class="rk-baris {{ $b['sudah_direkap'] ? 'is-direkap' : '' }} {{ ! empty($b['di_luar_rab']) ? 'is-luar' : '' }}"
                                    wire:key="rk-{{ $b['biaya_id'] }}">

                                    <div class="rk-baris-kepala">
                                        <div class="rk-baris-nama">
                                            <span class="dsb-tabel-judul">{{ $b['nama'] }}</span>
                                            <span class="dsb-tabel-meta">
                                                {{ $b['kategori_label'] }}
                                                @if ($b['vendor']) &middot; {{ $b['vendor'] }} @endif
                                                &middot; {{ $b['penjelasan'] }}
                                            </span>
                                        </div>
                                        <div class="rk-baris-lencana">
                                            {{-- Disebut PALING DULU, sebelum lunas/kurang: baris ini
                                                 satu-satunya yang RAB-nya tidak berarti apa-apa, dan
                                                 tanpa penanda ia terbaca sebagai biaya yang
                                                 direncanakan gratis lalu ditagih sejuta. --}}
                                            @if (! empty($b['di_luar_rab']))
                                                <span class="dsb-lencana" style="--c: var(--dsb-awas)">
                                                    <i class="bi bi-exclamation-diamond"></i>di luar RAB
                                                </span>
                                            @endif

                                            @if (! $b['sudah_direkap'])
                                                <span class="dsb-lencana" style="--c: var(--dsb-awas)">
                                                    <i class="bi bi-dash-circle"></i>belum direkap
                                                </span>
                                            @elseif ($b['lunas'])
                                                <span class="dsb-lencana" style="--c: var(--dsb-aman)">
                                                    <i class="bi bi-check2"></i>lunas
                                                </span>
                                            @elseif ($b['kurang_bayar'] > 0)
                                                <span class="dsb-lencana" style="--c: var(--dsb-bahaya)">
                                                    <i class="bi bi-exclamation-triangle"></i>kurang
                                                    {{ 'Rp '.number_format($b['kurang_bayar'], 0, ',', '.') }}
                                                </span>
                                            @else
                                                <span class="dsb-lencana" style="--c: var(--dsb-netral)">
                                                    <i class="bi bi-arrow-counterclockwise"></i>lebih bayar
                                                </span>
                                            @endif

                                            @if ($b['hemat'] !== null && $b['hemat'] > 0)
                                                <span class="dsb-lencana" style="--c: var(--dsb-aman)">
                                                    <i class="bi bi-piggy-bank"></i>hemat
                                                    {{ 'Rp '.number_format($b['hemat'], 0, ',', '.') }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="rk-baris-isian">
                                        <label class="rk-medan">
                                            <span>RAB</span>
                                            {{-- "Rp 0" dan "tidak berlaku" adalah dua arti yang
                                                 berbeda: yang satu lupa diisi harganya, yang satu
                                                 memang di luar rencana. --}}
                                            <div class="rk-tetap {{ ! empty($b['di_luar_rab']) ? 'is-kosong' : '' }}"
                                                @if (! empty($b['di_luar_rab'])) title="Tak terduga — tidak pernah ada di RAB" @endif>
                                                {{ ! empty($b['di_luar_rab']) ? '—' : $b['rab_teks'] }}
                                            </div>
                                        </label>

                                        <label class="rk-medan">
                                            <span>Tagihan vendor</span>
                                            <div class="orcha-rupiah">
                                                <input type="text" inputmode="numeric"
                                                    wire:model.blur="tagihan.{{ $b['biaya_id'] }}"
                                                    value="{{ $tagihan[$b['biaya_id']] ?? '' }}"
                                                    class="orcha-uang dsb-isian" placeholder="belum diisi">
                                            </div>
                                        </label>

                                        <label class="rk-medan">
                                            <span>PIC</span>
                                            <input type="text" maxlength="120"
                                                wire:model.blur="pic.{{ $b['biaya_id'] }}"
                                                value="{{ $pic[$b['biaya_id']] ?? '' }}"
                                                class="dsb-isian" placeholder="siapa yang urus">
                                        </label>

                                        <label class="rk-medan">
                                            <span>Dibayar</span>
                                            <div class="rk-tetap">{{ $b['dibayar_teks'] }}</div>
                                        </label>

                                        <div class="rk-medan-aksi">
                                            <button type="button" wire:click="simpanTagihan({{ $b['biaya_id'] }})"
                                                wire:loading.attr="disabled" wire:target="simpanTagihan({{ $b['biaya_id'] }})"
                                                class="dsb-tombol is-lembut is-kecil">
                                                <i class="bi bi-check2"></i><span>Simpan</span>
                                            </button>
                                            <button type="button" wire:click="bukaBayar({{ $b['biaya_id'] }})"
                                                class="dsb-tombol is-utama is-kecil">
                                                <i class="bi bi-plus-lg"></i><span>Bayar</span>
                                            </button>

                                            {{-- Hanya baris di luar RAB yang boleh dihapus dari sini.
                                                 Baris RAB yang sebenarnya dibuang di layar penyusun —
                                                 menghapusnya dari rekap berarti mengubah penawaran
                                                 dari tempat yang tidak memperlihatkan akibatnya. --}}
                                            @if (! empty($b['di_luar_rab']))
                                                <button type="button"
                                                    class="dsb-tombol is-bahaya is-kecil pcek-konfirmasi"
                                                    data-action="hapusLuar" data-arg="{{ $b['biaya_id'] }}"
                                                    data-title="Hapus pengeluaran ini?"
                                                    data-text="{{ $b['nama'] }} — {{ $b['tagihan_teks'] ?? 'Rp 0' }}. Pembayaran yang sudah dicatat ikut terhapus; berkas buktinya tetap tersimpan di arsip."
                                                    data-confirm="Hapus" data-icon="warning" title="Hapus pengeluaran">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Pembayaran yang sudah tercatat --}}
                                    @if (count($b['bayar']) > 0)
                                        <div class="rk-bayar-daftar">
                                            @foreach ($b['bayar'] as $p)
                                                <div class="rk-bayar {{ $p['arah'] < 0 ? 'is-kembali' : '' }}"
                                                    wire:key="rkb-{{ $p['id'] }}">
                                                    <span class="rk-bayar-jenis">{{ $p['jenis_label'] }}</span>
                                                    <span class="rk-bayar-nominal">
                                                        {{ $p['arah'] < 0 ? '− ' : '' }}{{ $p['nominal_teks'] }}
                                                    </span>
                                                    <span class="dsb-tabel-meta">{{ $p['tanggal_teks'] ?? '—' }}</span>
                                                    <span class="dsb-tabel-meta">{{ $p['oleh'] ?? '' }}</span>

                                                    @if ($p['bukti'])
                                                        <a href="{{ $p['bukti'] }}" target="_blank" rel="noopener"
                                                            class="rk-bukti is-ada">
                                                            <i class="bi bi-paperclip"></i>bukti
                                                            @if ($p['bukti_diganti'] > 0)
                                                                <span class="rk-diganti"
                                                                    title="Bukti pernah diganti {{ $p['bukti_diganti'] }} kali; yang lama tersimpan">
                                                                    ({{ $p['bukti_diganti'] }}×)
                                                                </span>
                                                            @endif
                                                        </a>
                                                    @else
                                                        <span class="rk-bukti is-kosong">
                                                            <i class="bi bi-paperclip"></i>belum ada bukti
                                                        </span>
                                                    @endif

                                                    <div class="rk-bayar-aksi">
                                                        <button type="button" wire:click="bukaGanti({{ $p['id'] }})"
                                                            class="dsb-tombol is-lembut is-kecil"
                                                            title="{{ $p['bukti'] ? 'Ganti bukti' : 'Unggah bukti' }}">
                                                            <i class="bi bi-upload"></i>
                                                        </button>
                                                        <button type="button" class="dsb-tombol is-bahaya is-kecil pcek-konfirmasi"
                                                            data-action="hapusBayar" data-arg="{{ $p['id'] }}"
                                                            data-title="Hapus pembayaran ini?"
                                                            data-text="{{ $p['jenis_label'] }} {{ $p['nominal_teks'] }}. Berkas buktinya tetap tersimpan di arsip."
                                                            data-confirm="Hapus" data-icon="warning" title="Hapus">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </div>

                                                    {{-- Catatan pembayaran: DIKETIK, dikirim, disimpan Orcha —
                                                         lalu tidak pernah digambar lagi. Kotaknya ada di panel
                                                         "Bayar" di bawah, jadi yang mengisinya yakin catatannya
                                                         tersimpan; yang membuka rekap sebulan kemudian tidak
                                                         pernah tahu ia ada. Justru di situ gunanya: "transfer
                                                         dari rekening pribadi, diganti kantor" adalah kalimat
                                                         yang dicari saat uangnya dipersoalkan. --}}
                                                    @if (! empty($p['catatan']))
                                                        <span class="rk-bayar-catatan">
                                                            <i class="bi bi-chat-left-text"></i>{{ $p['catatan'] }}
                                                        </span>
                                                    @endif

                                                    @if ($gantiUntuk === $p['id'])
                                                        <div class="rk-unggah">
                                                            <input type="file" accept="image/*" wire:model="buktiBaru"
                                                                class="dsb-isian">
                                                            @error('buktiBaru')<span class="dsb-galat">{{ $message }}</span>@enderror
                                                            <div class="rk-unggah-aksi">
                                                                <button type="button" wire:click="tutupBayar"
                                                                    class="dsb-tombol is-lembut is-kecil">Batal</button>
                                                                <button type="button" wire:click="simpanGantiBukti"
                                                                    wire:loading.attr="disabled" wire:target="simpanGantiBukti,buktiBaru"
                                                                    class="dsb-tombol is-utama is-kecil">
                                                                    <span class="dsb-putar" wire:loading wire:target="simpanGantiBukti,buktiBaru"></span>
                                                                    <span>Simpan Bukti</span>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Panel tambah pembayaran --}}
                                    @if ($bayarUntuk === $b['biaya_id'])
                                        <div class="rk-tambah">
                                            <div class="rk-tambah-rak">
                                                <label class="rk-medan">
                                                    <span>Jenis</span>
                                                    <select wire:model="bayar.jenis" class="dsb-isian">
                                                        @foreach ($jenisBayar as $kunci => $label)
                                                            <option value="{{ $kunci }}" @selected($this->bayar['jenis'] === (string) $kunci)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </label>
                                                <label class="rk-medan">
                                                    <span>Nominal</span>
                                                    <div class="orcha-rupiah">
                                                        <input type="text" inputmode="numeric" wire:model.blur="bayar.nominal"
                                                            class="orcha-uang dsb-isian @error('bayar.nominal') is-galat @enderror"
                                                            placeholder="500.000">
                                                    </div>
                                                    @error('bayar.nominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                                                </label>
                                                <label class="rk-medan">
                                                    <span>Tanggal</span>
                                                    <input type="date" wire:model="bayar.tanggal" class="dsb-isian">
                                                </label>
                                                <label class="rk-medan is-lebar">
                                                    <span>Bukti transfer <span class="dsb-label-ket">boleh menyusul</span></span>
                                                    <input type="file" accept="image/*" wire:model="bukti" class="dsb-isian">
                                                    @error('bukti')<span class="dsb-galat">{{ $message }}</span>@enderror
                                                </label>
                                                <label class="rk-medan is-lebar">
                                                    <span>Catatan</span>
                                                    <input type="text" maxlength="300" wire:model="bayar.catatan"
                                                        class="dsb-isian" placeholder="mis. transfer BCA a.n. Fave">
                                                </label>
                                            </div>
                                            <div class="rk-unggah-aksi">
                                                <button type="button" wire:click="tutupBayar" class="dsb-tombol is-lembut">
                                                    <i class="bi bi-x-lg"></i><span>Batal</span>
                                                </button>
                                                <button type="button" wire:click="simpanBayar"
                                                    wire:loading.attr="disabled" wire:target="simpanBayar,bukti"
                                                    class="dsb-tombol is-utama">
                                                    <i class="bi bi-check2-circle" wire:loading.remove wire:target="simpanBayar,bukti"></i>
                                                    <span class="dsb-putar" wire:loading wire:target="simpanBayar,bukti"></span>
                                                    <span>Catat Pembayaran</span>
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- ================== PER KATEGORI ================== --}}
        @if (! empty($rekap['per_kategori']))
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kepala rk-kepala" style="--c: #2563eb">
                        <span class="dsb-kepala-ikon"><i class="bi bi-diagram-3"></i></span>
                        <div class="dsb-kepala-teks">
                            <span class="dsb-kicker">Rekap</span>
                            <h2 class="dsb-judul">Per kategori</h2>
                            <div class="dsb-chip-deret">
                                <span class="dsb-chip is-samar">Dari mana hemat atau selisihnya datang</span>
                            </div>
                        </div>
                    </div>

                    <div class="dsb-kartu k-12">
                        <div class="dsb-tabel-bungkus">
                            <table class="dsb-tabel">
                                <thead>
                                    <tr>
                                        <th>Kategori</th>
                                        <th>RAB</th>
                                        <th>Tagihan</th>
                                        <th>Dibayar</th>
                                        <th>Selisih</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rekap['per_kategori'] as $k)
                                        <tr wire:key="rkk-{{ $k['kategori'] }}">
                                            <td data-judul="Kategori">
                                                <span class="dsb-tabel-judul">{{ $k['label'] }}</span>
                                                @if ($k['belum_direkap'] > 0)
                                                    <span class="dsb-tabel-meta">{{ $k['belum_direkap'] }} belum direkap</span>
                                                @endif
                                                {{-- Tanpa baris ini, "RAB Rp 0 → tagihan Rp 350.000 →
                                                     selisih MERAH" terbaca sebagai vendor menagih di
                                                     atas kesepakatan. RAB-nya nol karena memang tidak
                                                     pernah direncanakan. --}}
                                                @if (! empty($k['di_luar_rab']))
                                                    <span class="dsb-tabel-meta rk-meta-luar">
                                                        {{ $k['di_luar_rab'] }} baris di luar RAB
                                                    </span>
                                                @endif
                                            </td>
                                            <td data-judul="RAB"><span class="dsb-tabel-meta">{{ $k['rab_teks'] }}</span></td>
                                            <td data-judul="Tagihan"><span class="dsb-tabel-meta">{{ $k['tagihan_teks'] }}</span></td>
                                            <td data-judul="Dibayar"><span class="dsb-tabel-meta">{{ $k['dibayar_teks'] }}</span></td>
                                            <td data-judul="Selisih">
                                                @if ($k['hemat'] > 0)
                                                    <span class="dsb-lencana" style="--c: var(--dsb-aman)">
                                                        <i class="bi bi-arrow-down"></i>{{ 'Rp '.number_format($k['hemat'], 0, ',', '.') }}
                                                    </span>
                                                @elseif ($k['hemat'] < 0)
                                                    <span class="dsb-lencana" style="--c: var(--dsb-bahaya)">
                                                        <i class="bi bi-arrow-up"></i>{{ 'Rp '.number_format(abs($k['hemat']), 0, ',', '.') }}
                                                    </span>
                                                @else
                                                    <span class="dsb-tabel-meta">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </div>


    {{-- ================== JENDELA: PENGELUARAN DI LUAR RAB ==================

         Ditaruh di akar komponen, bukan di dalam .dsb-kartu: kartunya
         ber-overflow hidden, dan jendela yang lahir di dalamnya ikut
         terpotong begitu ada leluhur yang membuat blok penampung. --}}
    @if ($bukaLuar)
        <div class="ts-modal-back" wire:click="tutupJendelaLuar"></div>
        <div class="ts-modal">
            <form class="ts-modal-card dsb is-datar" role="dialog" aria-modal="true"
                aria-label="Catat pengeluaran di luar RAB"
                wire:submit="simpanLuar"
                x-on:keydown.escape.window="$wire.tutupJendelaLuar()">
                <div class="dsb-jendela-kepala">
                    <span class="dsb-ikon is-kecil" style="--c: #b45309">
                        <i class="bi bi-exclamation-diamond"></i>
                    </span>
                    <span class="dsb-jendela-teks">
                        <h5 class="dsb-jendela-judul">Pengeluaran di luar RAB</h5>
                        <span class="dsb-kartu-sub">
                            Yang tak terduga di jalan — ban bocor, parkir dadakan, denda,
                            tip porter. Tidak menyentuh penawaran pelanggan.
                        </span>
                    </span>
                    <button type="button" class="dsb-jendela-tutup" wire:click="tutupJendelaLuar" title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="dsb-jendela-isi rk-jluar">
                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-jl-nama">
                            Pengeluarannya apa <span class="dsb-wajib">*</span>
                        </label>
                        <input id="rk-jl-nama" type="text" maxlength="150" wire:model="luar.nama"
                            class="dsb-isian @error('luar.nama') is-galat @enderror"
                            placeholder="Ban bocor di Sapuangin">
                        @error('luar.nama')<span class="dsb-galat">{{ $message }}</span>@enderror
                    </div>

                    <div class="rk-jluar-rak">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-jl-nominal">
                                Nominal <span class="dsb-wajib">*</span>
                            </label>
                            <div class="orcha-rupiah">
                                <input id="rk-jl-nominal" type="text" inputmode="numeric"
                                    wire:model.blur="luar.nominal" data-uang
                                    class="orcha-uang dsb-isian @error('luar.nominal') is-galat @enderror"
                                    placeholder="350.000">
                            </div>
                            @error('luar.nominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                        </div>
                        <div class="dsb-medan">
                            <label class="dsb-label" for="rk-jl-kategori">Masuk kelompok</label>
                            <select id="rk-jl-kategori" wire:model="luar.kategori" class="dsb-isian">
                                @foreach ($kategori as $kunci => $label)
                                    <option value="{{ $kunci }}" @selected((string) ($this->luar['kategori'] ?? '') === (string) $kunci)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-jl-pic">PIC</label>
                        <input id="rk-jl-pic" type="text" maxlength="120" wire:model="luar.pic"
                            class="dsb-isian" placeholder="siapa yang mengeluarkan uangnya">
                    </div>

                    <div class="dsb-medan">
                        <label class="dsb-label" for="rk-jl-catatan">Catatan</label>
                        <input id="rk-jl-catatan" type="text" maxlength="500" wire:model="luar.catatan"
                            class="dsb-isian @error('luar.catatan') is-galat @enderror"
                            placeholder="mis. dibayar tunai Pak Dul, nota ada">
                        @error('luar.catatan')<span class="dsb-galat">{{ $message }}</span>@enderror
                    </div>

                    {{-- Disebut di dalam jendelanya, bukan cuma di layar
                         sesudahnya: yang ragu "apakah ini menggeser penawaran
                         yang sudah disetujui" ragu TEPAT saat hendak menekan
                         tombolnya. --}}
                    <div class="rk-jluar-guna">
                        <i class="bi bi-shield-check"></i>
                        <span>Tersimpan sebagai pengeluaran nyata: ia menurunkan
                            <strong>untung nyata</strong>. RAB, harga jual, dan untung rencana
                            tidak bergeser sedikit pun — penawaran yang sudah disetujui
                            pelanggan tetap seperti yang ditandatangani.</span>
                    </div>
                </div>

                <div class="dsb-jendela-kaki rk-jluar-kaki">
                    <span class="dsb-jendela-kaki-ket">
                        <i class="bi bi-info-circle"></i>
                        <span>Nominalnya langsung jadi tagihan.</span>
                    </span>
                    <span class="dsb-jendela-aksi">
                        <button type="button" wire:click="tutupJendelaLuar" class="dsb-tombol is-lembut">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="simpanLuar"
                            class="dsb-tombol is-utama">
                            <span wire:loading.remove wire:target="simpanLuar"><i class="bi bi-check2-circle"></i></span>
                            <span class="dsb-putar is-kecil" wire:loading wire:target="simpanLuar"></span>
                            <span>Catat</span>
                        </button>
                    </span>
                </div>
            </form>
        </div>
    @endif

    {{-- <style> telanjang: layout templateindex tidak punya stack, jadi gaya
         yang didorong ke sana tidak pernah tergambar. --}}
    <style>
        /* Kepala bagian & deret lencana kepala: mengikuti layar Pesanan Toko,
           supaya dua layar yang sama-sama membuka satu catatan uang tidak
           perlu dipelajari dua kali. */
        .rk-kepala { grid-column: 1 / -1; margin: 0 0 14px; }
        .rk-lencana-kepala { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 7px; }

        .rk-guna { display: flex; align-items: flex-start; gap: 11px; flex-wrap: wrap; }
        .rk-guna-teks { flex: 1 1 280px; min-width: 0; font-size: .85rem; line-height: 1.55; }
        .rk-kartu-awas { border-color: #fcd9a4; background: #fffdf7; }

        .rk-untung { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 6px; }
        .rk-untung-kotak {
            flex: 1 1 150px; min-width: 0; padding: 10px 12px; border-radius: 12px;
            background: #f8fafc; border: 1px solid var(--dsb-tepi, #e9edf3);
            display: flex; flex-direction: column; gap: 2px;
        }
        /* Yang NYATA dibedakan: dua angka bertumpuk tanpa penanda terbaca
           sebagai "sebelum & sesudah pajak", dan yang dipakai orang selalu
           yang atas. */
        .rk-untung-kotak.is-nyata { background: #f0fdf4; border-color: #bbf7d0; }
        .rk-angka { font-size: 1.05rem; font-variant-numeric: tabular-nums; }

        .rk-uang { display: flex; gap: 14px; flex-wrap: wrap; margin-top: 6px; }
        .rk-uang > div { display: flex; flex-direction: column; gap: 2px; }
        .rk-uang strong { font-variant-numeric: tabular-nums; }

        .rk-selisih {
            display: flex; align-items: flex-start; gap: 7px; margin-top: 11px;
            padding: 9px 11px; border-radius: 10px; font-size: .82rem; line-height: 1.5;
            background: #f8fafc; border: 1px solid var(--dsb-tepi, #e9edf3);
        }
        .rk-selisih.is-hemat { background: #f0fdf4; border-color: #bbf7d0; color: #166534; }
        .rk-selisih.is-rugi { background: #fef2f2; border-color: #fecaca; color: #991b1b; }

        .rk-daftar { display: flex; flex-direction: column; gap: 12px; }
        .rk-baris {
            border: 1px solid var(--dsb-tepi, #e9edf3); border-radius: 14px;
            padding: 13px 14px; background: #fff;
        }
        /* Baris yang sudah diperiksa orang dibedakan tipis: dari dua puluh
           baris, yang belum harus bisa ditemukan tanpa membaca tiap kotak. */
        .rk-baris.is-direkap { background: #fbfdfb; }
        .rk-baris-kepala { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
        .rk-baris-nama { display: flex; flex-direction: column; gap: 2px; min-width: 0; flex: 1 1 240px; }
        .rk-baris-lencana { display: flex; gap: 5px; flex-wrap: wrap; align-items: flex-start; }

        .rk-baris-isian { display: flex; flex-wrap: wrap; gap: .5rem; align-items: flex-end; margin-top: 11px; }
        .rk-medan { display: flex; flex-direction: column; gap: 3px; flex: 0 1 170px; min-width: 0; }
        .rk-medan.is-lebar { flex: 1 1 280px; }
        .rk-medan > span:first-child {
            font-size: .66rem; font-weight: 700; letter-spacing: .04em;
            text-transform: uppercase; color: var(--dsb-redup, #94a3b8);
        }
        /* Yang bisa DIKETIK dibedakan dari yang cuma ditampilkan.

           RAB dan Dibayar berdiri tepat di sebelah kotak Tagihan yang
           memang isian. Diberi rupa yang sama — kotak putih bergaris —
           keduanya terbaca sebagai isian yang macet, dan yang mencobanya
           akan menyimpulkan layarnya rusak. Jadi keduanya dibuat rata,
           tanpa garis, dengan latar yang jelas bukan putih. */
        .rk-tetap {
            padding: 7px 2px; background: transparent; border: 0;
            border-bottom: 1px dashed var(--dsb-tepi, #e9edf3);
            color: var(--dsb-tinta, #1c1f26);
            font-weight: 700; font-variant-numeric: tabular-nums; font-size: .92rem;
        }
        .rk-medan-aksi { display: flex; gap: 6px; align-items: flex-end; flex-wrap: wrap; }

        .rk-bayar-daftar { display: flex; flex-direction: column; gap: 6px; margin-top: 11px; }
        .rk-bayar {
            display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
            padding: 7px 10px; border-radius: 10px; background: #f8fafc;
            border: 1px solid var(--dsb-tepi, #e9edf3); font-size: .82rem;
        }
        /* Uang yang KEMBALI dibedakan warnanya: deretan angka yang semuanya
           terlihat sama membuat refund ikut terbaca sebagai uang keluar. */
        .rk-bayar.is-kembali { background: #f0fdf4; border-color: #bbf7d0; }
        .rk-bayar-jenis { font-weight: 700; }
        .rk-bayar-nominal { font-variant-numeric: tabular-nums; font-weight: 600; }
        .rk-bayar-aksi { display: inline-flex; gap: 5px; margin-left: auto; }

        .rk-bukti { display: inline-flex; align-items: center; gap: 4px; font-size: .78rem; }
        .rk-bukti.is-ada { color: #4f46e5; text-decoration: underline; }
        /* Yang BELUM ada bukti disebut, bukan dibiarkan kosong: baris tanpa
           penanda terbaca sebagai baris yang lengkap. */
        .rk-bukti.is-kosong { color: var(--dsb-awas, #b45309); }
        .rk-diganti { font-weight: 700; }

        /* Baris sendiri di bawah angkanya, bukan disisipkan di deretnya:
           catatan panjangnya tidak tentu, dan yang disambung di tengah deret
           mendorong bukti serta tombolnya ke baris berikutnya — deret uang
           yang tadinya sejajar jadi patah-patah. */
        .rk-bayar-catatan {
            flex: 1 1 100%; display: flex; align-items: flex-start; gap: 6px;
            margin-top: 2px; padding-top: 6px; border-top: 1px dashed var(--dsb-tepi, #e9edf3);
            color: var(--dsb-redup, #6b7280); font-size: .78rem; line-height: 1.45;
            overflow-wrap: anywhere;
        }
        .rk-bayar-catatan i { color: #94a3b8; margin-top: 2px; flex-shrink: 0; }

        .rk-unggah { flex: 1 1 100%; display: flex; flex-direction: column; gap: 6px; margin-top: 6px; }
        .rk-unggah-aksi { display: flex; justify-content: flex-end; gap: 8px; flex-wrap: wrap; margin-top: 10px; }

        .rk-tambah {
            margin-top: 11px; padding-top: 11px;
            border-top: 1px dashed var(--dsb-tepi, #e9edf3);
        }
        .rk-tambah-rak { display: flex; flex-wrap: wrap; gap: .5rem; align-items: flex-end; }

        /* Pengeluaran di luar RAB. Dibedakan warnanya karena RAB-nya kosong:
           dari dua puluh baris yang semuanya berupa, baris yang kolom
           pertamanya bertanda pisah terbaca sebagai baris rusak kalau tidak
           ada apa pun yang menjelaskannya. */
        .rk-kepala-aksi { margin-left: auto; display: inline-flex; align-items: center; gap: 8px; }
        @media (max-width: 575.98px) {
            .rk-kepala-aksi { width: 100%; margin-left: 0; }
            .rk-kepala-aksi .dsb-tombol { width: 100%; justify-content: center; }
        }

        .rk-baris.is-luar { background: #fffdf7; border-color: #fcd9a4; }
        .rk-selisih.is-luar { background: #fffdf7; border-color: #fcd9a4; color: #92400e; }
        /* Kolom RAB yang TIDAK BERLAKU: tanda pisahnya diredupkan supaya ia
           terbaca sebagai "tidak ada angkanya", bukan sebagai angka nol yang
           kebetulan ditulis aneh. */
        .rk-tetap.is-kosong { color: var(--dsb-redup, #94a3b8); font-weight: 600; }
        .rk-meta-luar { color: var(--dsb-awas, #b45309); }

        .rk-jluar { display: flex; flex-direction: column; gap: 14px; }
        .rk-jluar-rak { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        @media (max-width: 575.98px) {
            .rk-jluar-rak { grid-template-columns: minmax(0, 1fr); }
        }
        .rk-jluar-guna {
            display: flex; align-items: flex-start; gap: 8px;
            padding: 10px 12px; border-radius: 11px;
            background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534;
            font-size: .8rem; line-height: 1.5;
        }
        .rk-jluar-guna i { margin-top: 2px; flex-shrink: 0; }

        /* Kaki jendela: tombolnya tetap di kanan walau keterangannya melipat.
           .dsb-jendela-kaki ber-flex-wrap, dan anak tunggal yang sudah
           melipat jatuh ke flex-start — tombol keputusan berakhir di kiri
           bawah, tempat yang tidak pernah dicari mata. */
        .rk-jluar-kaki { flex-wrap: nowrap; align-items: center; }
        .rk-jluar-kaki .dsb-jendela-kaki-ket { flex: 1 1 auto; align-items: flex-start; }
        .rk-jluar-kaki .dsb-jendela-kaki-ket i { margin-top: 2px; flex-shrink: 0; }
        .rk-jluar-kaki .dsb-jendela-aksi { flex: 0 0 auto; flex-wrap: nowrap; }
        .rk-jluar-kaki .dsb-tombol { min-width: 104px; }
        @media (max-width: 575.98px) {
            .rk-jluar-kaki { flex-wrap: wrap; }
            .rk-jluar-kaki .dsb-jendela-aksi { width: 100%; }
            .rk-jluar-kaki .dsb-tombol { flex: 1 1 0; min-width: 0; }
        }
    </style>
    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
