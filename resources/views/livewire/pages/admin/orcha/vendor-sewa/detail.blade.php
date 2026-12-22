@section('title')
{{ ($this->vendor()['nama'] ?? 'Vendor Sewa') }} || lemon
@stop

<div>
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    @php
        $rp = fn ($n) => $n === null ? null : 'Rp '.number_format((int) $n, 0, ',', '.');

        $vendor = $this->vendor();
        $daftarHarga = $this->harga();
        $nomor = $this->nomorDari($vendor['kontak'] ?? null);
        $wa = $this->nomorWa($vendor['kontak'] ?? null);
        $janggal = $this->nomorJanggal($vendor['kontak'] ?? null);
        $hidup = ! array_key_exists('aktif', $vendor) || (bool) ($vendor['aktif'] ?? true);
        $formTerbuka = $tambah || $sunting;

        $sewaJumlah = (int) ($data['sewa_jumlah'] ?? 0);
        $tanpaModal = (int) ($data['sewa_tanpa_modal'] ?? 0);

        // Satuan tarif, diurut seperti yang dibaca admin saat menawar: harian
        // lebih dulu karena itu yang paling sering dipesan.
        $satuan = [
            ['harga_per_hari', 'Per hari'],
            ['harga_12_jam', '12 jam'],
            ['harga_per_jam', 'Per jam'],
            ['harga_luar_kota', 'Luar kota'],
            ['harga_sopir', 'Sopir'],
        ];
    @endphp

    <div class="dsb">
        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <span class="dsb-kicker"><i class="bi bi-compass"></i> Mode Orcha Journey</span>
                <h1 class="dsb-judul">{{ $vendor['nama'] ?? 'Vendor Sewa' }}</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        Unit yang ia punya beserta harganya — <strong>yang kita bayar ke vendor</strong>.
                    </span>
                    <span class="d-block">Harga jual kami ditampilkan di sebelahnya sebagai pembanding.</span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                <a href="{{ route('admin.orcha.vendor-sewa') }}" wire:navigate class="dsb-tombol is-lembut">
                    <i class="bi bi-arrow-left"></i><span>Daftar vendor</span>
                </a>
                @if ($hidup)
                    <button type="button" class="dsb-tombol is-lembut pcek-konfirmasi"
                        data-action="matikanIni"
                        data-title="Matikan {{ addslashes($vendor['nama'] ?? 'vendor ini') }}?"
                        data-text="Unitnya berhenti ditawarkan di pesanan baru. Daftar harganya tidak dihapus, dan pesanan lama tetap menyebut namanya."
                        data-confirm="Ya, matikan" data-icon="question">
                        <i class="bi bi-slash-circle"></i><span>Matikan</span>
                    </button>
                @else
                    <button type="button" class="dsb-tombol is-aman" wire:click="hidupkanIni">
                        <i class="bi bi-arrow-counterclockwise"></i><span>Hidupkan</span>
                    </button>
                @endif
                <button type="button" class="dsb-tombol is-utama" wire:click="bukaHargaBaru">
                    <i class="bi bi-plus-lg"></i><span>Daftarkan unit</span>
                </button>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== IDENTITAS ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: var(--dsb-utama)"><i class="bi bi-shop"></i></span>
                            <div>
                                <h3 class="dsb-kartu-judul">Keterangan vendor</h3>
                                <span class="dsb-kartu-sub">Nomor yang berganti cukup diubah di sini.</span>
                            </div>
                        </div>
                        @unless ($formTerbuka)
                            <button type="button" class="dsb-tombol is-lembut"
                                wire:click='bukaSunting({{ $vendorId }}, @json($vendor))'>
                                <i class="bi bi-pencil"></i><span>Ubah</span>
                            </button>
                        @endunless
                    </div>

                    <div class="dsb-kartu-isi">
                        @if ($formTerbuka)
                            @include('livewire.pages.admin.orcha.vendor-sewa.partials.medan')

                            <div class="vsw-borang-aksi">
                                <button type="button" class="dsb-tombol is-lembut" wire:click="tutup">
                                    <i class="bi bi-x-lg"></i><span>Batal</span>
                                </button>
                                <button type="button" class="dsb-tombol is-utama" wire:click="simpanVendor"
                                    wire:target="simpanVendor" wire:loading.attr="disabled">
                                    <i class="bi bi-check2-circle" wire:loading.remove wire:target="simpanVendor"></i>
                                    <span class="dsb-putar" wire:loading wire:target="simpanVendor"></span>
                                    <span>Simpan perubahan</span>
                                </button>
                            </div>
                        @else
                            <div class="vsw-baris-utama">
                                <div class="vsw-nama">
                                    @unless ($hidup)
                                        <span class="vsw-tanda is-mati"><i class="bi bi-slash-circle"></i> Nonaktif</span>
                                    @endunless
                                    @if ($vendor['provinsi'] ?? null)
                                        <span class="vsw-tanda"><i class="bi bi-geo-alt"></i> {{ $vendor['provinsi'] }}</span>
                                    @else
                                        <span class="vsw-tanda"><i class="bi bi-globe-americas"></i> Melayani di mana saja</span>
                                    @endif
                                </div>

                                <div class="vsw-kontak">
                                    @if ($nomor)
                                        <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener"
                                            class="vsw-wa {{ $janggal ? 'is-janggal' : '' }}"
                                            title="{{ $janggal ? 'Panjang nomornya di luar wajar — periksa lagi sebelum menelepon' : 'Buka WhatsApp' }}">
                                            <i class="bi bi-whatsapp"></i>{{ $vendor['kontak'] }}
                                        </a>
                                    @elseif (($vendor['kontak'] ?? '') !== '')
                                        <span class="vsw-kontak-teks">{{ $vendor['kontak'] }}</span>
                                    @else
                                        <span class="vsw-kontak-kosong"><i class="bi bi-telephone-x"></i> Belum ada nomor</span>
                                    @endif
                                </div>
                            </div>

                            <div class="vsw-angka mt-3">
                                <span class="vsw-angka-butir">
                                    <span class="vsw-angka-nilai">{{ count($daftarHarga) }}</span>
                                    <span class="vsw-angka-label">unit terdaftar</span>
                                </span>
                                <span class="vsw-angka-butir">
                                    <span class="vsw-angka-nilai">{{ $sewaJumlah }}</span>
                                    <span class="vsw-angka-label">pesanan sewa</span>
                                </span>
                                <span class="vsw-angka-butir">
                                    <span class="vsw-angka-nilai">{{ $data['belanja_teks'] ?? 'Rp 0' }}</span>
                                    <span class="vsw-angka-label">sudah dibelanjakan</span>
                                </span>
                            </div>

                            @if ($tanpaModal > 0)
                                {{-- "Rp 0 dari 12 pesanan" dan "Rp 0 dari 0 pesanan" adalah
                                     dua keadaan yang sangat berbeda, dan angka belanja inilah
                                     yang dipakai menawar harga tahun depan. --}}
                                <p class="vsw-banding mt-2">
                                    <strong>{{ $tanpaModal }}</strong> dari {{ $sewaJumlah }} pesanan belum dicatat
                                    modalnya, jadi belum ikut dijumlahkan di angka belanja itu.
                                </p>
                            @endif

                            @if (($vendor['catatan'] ?? '') !== '')
                                <p class="vsw-catatan mt-2">{{ $vendor['catatan'] }}</p>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== BORANG HARGA UNIT ================== --}}
        @if ($bukaHarga)
            @php
                $unitTerpilih = collect($unitPilihan)->firstWhere('id', (int) ($hargaIsian['car_id'] ?: 0));
                $jualHarian = $unitTerpilih['harga_per_hari'] ?? null;
                $modalHarian = trim((string) ($hargaIsian['harga_per_hari'] ?? ''));
                $marginKetik = ($jualHarian && $modalHarian !== '')
                    ? round((((int) $jualHarian) - (int) $modalHarian) / (int) $jualHarian * 100, 1)
                    : null;
            @endphp

            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: var(--dsb-telaah)">
                                    <i class="bi bi-{{ $hargaId ? 'pencil' : 'plus-lg' }}"></i>
                                </span>
                                <div>
                                    <h3 class="dsb-kartu-judul">{{ $hargaId ? 'Ubah Harga Unit' : 'Daftarkan Unit' }}</h3>
                                    <span class="dsb-kartu-sub">
                                        Yang diisi harga DARI vendor. Satuan yang dikosongkan berarti vendornya tidak melayani satuan itu.
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            <div class="vsw-medan-rak">
                                <div class="dsb-medan is-lebar">
                                    <label class="dsb-label" for="vsw-unit">Unit <span class="dsb-wajib">*</span></label>
                                    {{-- Unit TIDAK bisa diganti saat mengubah: barisnya dikunci
                                         pada pasangan vendor+unit, jadi mengganti unitnya akan
                                         menimpa baris lain yang kebetulan sudah ada untuk unit
                                         itu — diam-diam, dengan angka dari borang ini. --}}
                                    <select id="vsw-unit" class="dsb-isian @error('hargaIsian.car_id') is-galat @enderror"
                                        wire:model.live="hargaIsian.car_id" @disabled((bool) $hargaId)>
                                        <option value="" @selected((string) $this->hargaIsian['car_id'] === '')>— pilih unit —</option>
                                        @foreach ($unitPilihan as $u)
                                            <option value="{{ $u['id'] }}" @selected((string) $this->hargaIsian['car_id'] === (string) $u['id'])>
                                                {{ $u['sebutan'] }}{{ $u['harga_per_hari'] ? ' · jual '.$rp($u['harga_per_hari']).'/hari' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('hargaIsian.car_id')<span class="dsb-galat">{{ $message }}</span>@enderror
                                    @if ($hargaId)
                                        <span class="dsb-kartu-sub">
                                            Unitnya tidak bisa diganti di sini. Untuk unit lain, daftarkan barisnya sendiri.
                                        </span>
                                    @endif
                                </div>

                                @foreach ([
                                    ['harga_per_hari', 'Per hari', 'Tarif yang paling sering dipakai'],
                                    ['harga_12_jam', '12 jam', 'kosong = tidak melayani'],
                                    ['harga_per_jam', 'Per jam', 'kosong = tidak melayani'],
                                    ['harga_luar_kota', 'Luar kota per hari', 'kosong = pakai tarif harian'],
                                    ['harga_sopir', 'Sopir per hari', 'kosong = sudah termasuk'],
                                ] as [$medan, $label, $ket])
                                    <div class="dsb-medan">
                                        <label class="dsb-label" for="vsw-{{ $medan }}">
                                            {{ $label }}
                                            <span class="dsb-label-ket">{{ $ket }}</span>
                                        </label>
                                        <div class="orcha-rupiah">
                                            <input id="vsw-{{ $medan }}" type="text" inputmode="numeric"
                                                class="orcha-uang form-control @error('hargaIsian.'.$medan) is-invalid @enderror"
                                                wire:model.blur="hargaIsian.{{ $medan }}" placeholder="0">
                                        </div>
                                        @error('hargaIsian.'.$medan)<span class="dsb-galat">{{ $message }}</span>@enderror
                                    </div>
                                @endforeach

                                <div class="dsb-medan">
                                    <label class="dsb-label" for="vsw-berlaku">
                                        Berlaku sejak
                                        <span class="dsb-label-ket">boleh dikosongkan</span>
                                    </label>
                                    <input id="vsw-berlaku" type="date" class="dsb-isian"
                                        wire:model="hargaIsian.berlaku_sejak">
                                </div>

                                <div class="dsb-medan is-lebar">
                                    <label class="dsb-label" for="vsw-harga-catatan">
                                        Catatan
                                        <span class="dsb-label-ket">syarat, batas kilometer, jam jemput…</span>
                                    </label>
                                    <input id="vsw-harga-catatan" type="text" maxlength="300" class="dsb-isian"
                                        wire:model="hargaIsian.catatan" placeholder="Mis. belum termasuk tol & parkir">
                                </div>
                            </div>

                            {{-- Margin dihitung SEBELUM disimpan, bukan sesudah.

                                 Margin yang baru terbaca di daftar setelah Simpan ditekan
                                 datang terlambat untuk mengubah keputusannya: yang ingin
                                 diketahui admin saat mengetik 400.000 adalah apakah angka
                                 itu masih menyisakan untung.

                                 Dipicu saat kotaknya DITINGGALKAN (wire:model.blur), bukan
                                 tiap ketukan: isian rupiah memformat isinya sendiri, dan
                                 memformat di tengah pengetikan melempar kursor ke ujung —
                                 dijaga OrchaIsianRupiahTest. --}}
                            @if ($unitTerpilih)
                                <p class="vsw-banding mt-3">
                                    Harga jual kami untuk <strong>{{ $unitTerpilih['sebutan'] }}</strong>:
                                    <strong>{{ $rp($unitTerpilih['harga_per_hari']) ?? 'belum diisi' }}</strong> per hari.
                                    @if ($marginKetik !== null)
                                        Dengan modal yang sedang diketik, untungnya
                                        <span class="vsw-margin {{ $marginKetik < 0 ? 'is-rugi' : ($marginKetik < 10 ? 'is-tipis' : 'is-untung') }}">
                                            {{ number_format($marginKetik, 1, ',', '.') }}%
                                        </span>
                                        per hari.
                                    @endif
                                </p>
                            @endif

                            <div class="vsw-sakelar">
                                <label class="orcha-sakelar-kartu {{ $hargaAktif ? 'nyala' : '' }}">
                                    <span class="rupa"><i class="bi {{ $hargaAktif ? 'bi-check2-circle' : 'bi-pause-circle' }}"></i></span>
                                    <span class="isi">
                                        <span class="judul">{{ $hargaAktif ? 'Dipakai' : 'Disimpan tanpa dipakai' }}</span>
                                        <span class="ket">
                                            {{ $hargaAktif
                                                ? 'Ikut ditawarkan di kartu pilihan vendor pada pesanan yang memesan unit ini.'
                                                : 'Angkanya tersimpan sebagai catatan, tetapi tidak ditawarkan — dipakai saat harganya sedang ditinjau ulang.' }}
                                        </span>
                                    </span>
                                    <span class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" wire:model.live="hargaAktif">
                                    </span>
                                </label>
                            </div>

                            <div class="vsw-borang-aksi">
                                <button type="button" class="dsb-tombol is-lembut" wire:click="tutupHarga">
                                    <i class="bi bi-x-lg"></i><span>Batal</span>
                                </button>
                                <button type="button" class="dsb-tombol is-utama" wire:click="simpanHarga"
                                    wire:target="simpanHarga" wire:loading.attr="disabled">
                                    <i class="bi bi-check2-circle" wire:loading.remove wire:target="simpanHarga"></i>
                                    <span class="dsb-putar" wire:loading wire:target="simpanHarga"></span>
                                    <span>{{ $hargaId ? 'Simpan perubahan' : 'Simpan harga unit' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ================== DAFTAR HARGA UNIT ================== --}}
        <section class="dsb-bagian">
            <div class="dsb-rak">
                <div class="dsb-kartu k-12">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: var(--dsb-aman)"><i class="bi bi-car-front"></i></span>
                            <div>
                                <h3 class="dsb-kartu-judul">Unit & Harga</h3>
                                <span class="dsb-kartu-sub">
                                    {{ count($daftarHarga) === 0
                                        ? 'Belum ada satu pun unit'
                                        : count($daftarHarga).' unit terdaftar pada vendor ini' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="dsb-kartu-isi">
                        @forelse ($daftarHarga as $baris)
                            @php
                                $margin = $baris['margin_harian'] ?? null;
                                $unitHidup = ! array_key_exists('aktif', $baris) || (bool) $baris['aktif'];
                            @endphp

                            <article class="vsw-unit {{ $unitHidup ? '' : 'is-mati' }}" wire:key="vsw-harga-{{ $baris['id'] }}">
                                <div class="vsw-unit-kepala">
                                    <div class="vsw-unit-nama">
                                        <span class="vsw-unit-teks">{{ $baris['unit_sebutan'] ?? $baris['unit'] ?? 'Unit #'.$baris['car_id'] }}</span>
                                        @unless ($unitHidup)
                                            <span class="vsw-tanda is-mati"><i class="bi bi-pause-circle"></i> Tidak dipakai</span>
                                        @endunless
                                        @if ($baris['berlaku_sejak'] ?? null)
                                            <span class="vsw-tanda">
                                                <i class="bi bi-calendar3"></i>
                                                sejak {{ \Illuminate\Support\Carbon::parse($baris['berlaku_sejak'])->translatedFormat('j M Y') }}
                                            </span>
                                        @endif
                                    </div>

                                    @if ($margin !== null)
                                        <span class="vsw-margin {{ $margin < 0 ? 'is-rugi' : ($margin < 10 ? 'is-tipis' : 'is-untung') }}">
                                            <i class="bi bi-graph-up-arrow"></i>
                                            margin {{ number_format((float) $margin, 1, ',', '.') }}% per hari
                                        </span>
                                    @else
                                        {{-- Bukan 0%: harga harian yang belum dicatat tidak bisa
                                             dibandingkan dengan apa pun, dan 0% terbaca sebagai
                                             "dijual seharga modalnya". --}}
                                        <span class="vsw-tanda"><i class="bi bi-dash-circle"></i> margin belum bisa dihitung</span>
                                    @endif
                                </div>

                                <div class="vsw-tarif">
                                    @foreach ($satuan as [$kunci, $label])
                                        @php $nilai = $baris[$kunci] ?? null; @endphp
                                        <span class="vsw-tarif-butir {{ $nilai === null ? 'is-kosong' : '' }}">
                                            <span class="vsw-tarif-label">{{ $label }}</span>
                                            <span class="vsw-tarif-nilai">
                                                {{ $nilai === null
                                                    ? ($kunci === 'harga_sopir' ? 'Sudah termasuk' : 'Tidak dilayani')
                                                    : $rp($nilai) }}
                                            </span>
                                        </span>
                                    @endforeach
                                </div>

                                @if (($baris['catatan'] ?? '') !== '')
                                    <p class="vsw-catatan">{{ $baris['catatan'] }}</p>
                                @endif

                                <div class="vsw-aksi">
                                    <button type="button" class="dsb-tombol is-lembut" wire:click="bukaHargaUbah({{ $baris['id'] }})">
                                        <i class="bi bi-pencil"></i><span>Ubah harga</span>
                                    </button>
                                    <button type="button" class="dsb-tombol is-bahaya pcek-konfirmasi"
                                        data-action="hapusHarga" data-arg="{{ $baris['id'] }}"
                                        data-title="Hapus harga {{ addslashes($baris['unit'] ?? 'unit ini') }}?"
                                        data-text="Vendor ini berhenti ditawarkan untuk unit tersebut. Pesanan yang sudah memakainya tidak berubah — modal yang tercatat di sana tetap."
                                        data-confirm="Ya, hapus" data-icon="warning">
                                        <i class="bi bi-trash"></i><span>Hapus</span>
                                    </button>
                                </div>
                            </article>
                        @empty
                            <div class="dsb-kosong">
                                <span class="dsb-kosong-ikon"><i class="bi bi-car-front"></i></span>
                                <p class="dsb-kosong-judul">Belum ada unit yang didaftarkan</p>
                                <p class="dsb-kosong-ket">
                                    Selama kosong, vendor ini tidak akan muncul di kartu pilihan vendor pesanan mana pun —
                                    harga dari vendornya belum diketahui aplikasi.
                                </p>
                                <button type="button" class="dsb-tombol is-utama" wire:click="bukaHargaBaru">
                                    <i class="bi bi-plus-lg"></i><span>Daftarkan unit</span>
                                </button>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        {{-- ================== PESANAN TERAKHIR ================== --}}
        @if (($data['sewa'] ?? []) !== [])
            <section class="dsb-bagian">
                <div class="dsb-rak">
                    <div class="dsb-kartu k-12">
                        <div class="dsb-kartu-kepala">
                            <div class="dsb-kartu-kepala-kiri">
                                <span class="dsb-ikon is-kecil" style="--c: var(--dsb-telaah)"><i class="bi bi-clock-history"></i></span>
                                <div>
                                    <h3 class="dsb-kartu-judul">Pesanan terakhir lewat vendor ini</h3>
                                    <span class="dsb-kartu-sub">Sepuluh terbaru; yang batal tidak dihitung.</span>
                                </div>
                            </div>
                        </div>

                        <div class="dsb-kartu-isi">
                            @foreach ($data['sewa'] as $s)
                                <article class="vsw-unit" wire:key="vsw-sewa-{{ $s['id'] }}">
                                    <div class="vsw-unit-kepala">
                                        <div class="vsw-unit-nama">
                                            <a href="{{ route('admin.orcha.penyewaan.detail', $s['id']) }}" wire:navigate
                                                class="vsw-nama-teks">{{ $s['kode'] }}</a>
                                            <span class="vsw-tanda">{{ $s['kendaraan'] ?? '—' }}</span>
                                            <span class="vsw-tanda">{{ $s['status_label'] ?? $s['status'] }}</span>
                                        </div>
                                        <span class="vsw-tanda">
                                            <i class="bi bi-person"></i> {{ $s['nama'] }}
                                        </span>
                                    </div>

                                    {{-- is-tiga: barisnya cuma tiga butir, dan grid lima kolom milik daftar
                                         harga akan menyisakan dua kolom menganga di kanannya. --}}
                                    <div class="vsw-tarif is-tiga">
                                        <span class="vsw-tarif-butir">
                                            <span class="vsw-tarif-label">Mulai</span>
                                            <span class="vsw-tarif-nilai">
                                                {{ $s['tanggal_mulai']
                                                    ? \Illuminate\Support\Carbon::parse($s['tanggal_mulai'])->translatedFormat('j M Y')
                                                    : '—' }}
                                            </span>
                                        </span>
                                        <span class="vsw-tarif-butir">
                                            <span class="vsw-tarif-label">Lama</span>
                                            <span class="vsw-tarif-nilai">{{ $s['durasi_label'] ?? '—' }}</span>
                                        </span>
                                        <span class="vsw-tarif-butir {{ ($s['modal'] ?? null) === null ? 'is-kosong' : '' }}">
                                            <span class="vsw-tarif-label">Dibayar ke vendor</span>
                                            <span class="vsw-tarif-nilai">{{ $s['modal_teks'] ?? 'Belum dicatat' }}</span>
                                        </span>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
    @include('livewire.pages.admin.orcha.vendor-sewa.partials.gaya')
</div>
