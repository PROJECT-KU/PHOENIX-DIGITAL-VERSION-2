{{--
    Ringkasan SELURUH trip yang sudah jalan.

    Tiga kolom yang dibaca seperti kalimat: apa yang MASUK, apa yang KELUAR,
    lalu SISANYA. Sembilan angka yang ditaruh sejajar tanpa pengelompokan
    menuntut tiap pembaca merakit sendiri mana yang dikurangkan dari mana.

    Di bawahnya SEBAB pergeserannya. "Untung rencana 11jt, untung nyata 7jt"
    adalah kalimat yang membuat orang bertanya, bukan kalimat yang menjawab.

    Variabel: $r (meta.ringkas dari Orcha), $rp (pemformat rupiah).
--}}
@php
    $masukTotal = (int) ($r['masuk_total'] ?? 0);
    $untungNyata = (int) ($r['untung_nyata'] ?? 0);
    $geser = (int) ($r['geser'] ?? 0);
    $tripJumlah = (int) ($r['jumlah_trip'] ?? 0);
    $tripLengkap = (int) ($r['trip_rekap_lengkap'] ?? 0);
    $sebab = $r['sebab'] ?? [];
    $rataTrip = $tripJumlah !== 0 ? intdiv($masukTotal, $tripJumlah) : 0;

    // Sebab pergeseran, diurutkan dari yang paling besar pengaruhnya —
    // yang dicari pembaca adalah "apa yang paling menentukan", dan urutan
    // tetap memaksanya membandingkan sendiri tiap kali.
    $barisSebab = collect([
        ['peserta', 'Peserta yang mendaftar', 'bi-people',
            'Selisih jumlah peserta terhadap target di RAB, dikali harga jual per orang. Kursi yang tidak terjual menghilangkan seluruh harganya dari kas; biaya rombongan tidak ikut menyusut.'],
        ['tagihan', 'Tagihan vendor', 'bi-receipt',
            'Vendor menagih lebih murah (positif) atau lebih mahal (negatif) daripada RAB.'],
        ['lain', 'Pemasukan lain', 'bi-arrow-down-left-circle',
            'Fee booking, komisi, cashback — uang masuk yang tidak pernah ada di penawaran.'],
        ['sisa', 'Promo, nego, pembulatan', 'bi-three-dots',
            'Sisanya, dihitung sebagai selisih supaya keempat barisnya selalu berjumlah persis sama dengan pergeserannya.'],
    ])->map(fn ($b) => [
        'kunci' => $b[0],
        'label' => $b[1],
        'ikon' => $b[2],
        'ket' => $b[3],
        'nilai' => (int) ($sebab[$b[0]] ?? 0),
        'teks' => $sebab[$b[0].'_teks'] ?? 'Rp 0',
    ])->sortByDesc(fn ($b) => abs($b['nilai']))->values();
@endphp

<section class="dsb-bagian">
    <div class="dsb-rak">
        <div class="dsb-kartu k-12">
            <div class="dsb-kartu-kepala">
                <div class="dsb-kartu-kepala-kiri">
                    <span class="dsb-ikon is-kecil" style="--c: #047857"><i class="bi bi-cash-stack"></i></span>
                    <div>
                        <h3 class="dsb-kartu-judul">Seluruh trip yang sudah jalan</h3>
                        <span class="dsb-kartu-sub">
                            Trip berstatus disetujui &amp; selesai &middot; tidak mengikuti saringan di bawah
                        </span>
                    </div>
                </div>
                <span class="dsb-chip"><i class="bi bi-collection"></i>{{ number_format($tripJumlah, 0, ',', '.') }} trip</span>
            </div>

            <div class="dsb-kartu-isi">
                <div class="kt-uang">
                    {{-- ===== MASUK ===== --}}
                    <div class="kt-uang-kolom">
                        <span class="orcha-label-kecil">Uang masuk</span>

                        <div class="dsb-data kt-uang-data">
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Dari peserta &amp; pelanggan</span>
                                <span class="dsb-data-nilai">{{ $r['masuk_nyata_teks'] ?? '-' }}</span>
                            </div>
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Pemasukan lain (fee, komisi)</span>
                                <span class="dsb-data-nilai">{{ $r['masuk_lain_teks'] ?? '-' }}</span>
                            </div>
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Rata-rata per trip</span>
                                <span class="dsb-data-nilai">{{ $rp($rataTrip) }}</span>
                            </div>
                        </div>

                        <div class="kt-uang-bilah is-masuk">
                            <span class="kt-uang-bilah-label">Total masuk</span>
                            <span class="kt-uang-bilah-nilai">{{ $r['masuk_total_teks'] ?? '-' }}</span>
                        </div>
                    </div>

                    {{-- ===== KELUAR ===== --}}
                    <div class="kt-uang-kolom">
                        <span class="orcha-label-kecil">Uang keluar</span>

                        <div class="dsb-data kt-uang-data">
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Modal rencana (RAB)</span>
                                <span class="dsb-data-nilai">{{ $r['keluar_rab_teks'] ?? '-' }}</span>
                            </div>
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Sudah dibayar ke vendor</span>
                                <span class="dsb-data-nilai">{{ $r['keluar_dibayar_teks'] ?? '-' }}</span>
                            </div>
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">
                                    @if ((int) ($r['kurang_bayar'] ?? 0) < 0)
                                        Kelebihan bayar
                                    @else
                                        Masih kurang dibayar
                                    @endif
                                </span>
                                <span class="dsb-data-nilai {{ (int) ($r['kurang_bayar'] ?? 0) > 0 ? 'kt-uang-awas' : '' }}">
                                    {{ $r['kurang_bayar_teks'] ?? '-' }}
                                </span>
                            </div>
                        </div>

                        {{-- Yang dipakai menghitung untung: TAGIHAN, bukan yang sudah
                             dibayar. Trip yang belum melunasi hotelnya belum untung
                             lebih banyak — ia cuma belum mengeluarkan uangnya. --}}
                        <div class="kt-uang-bilah is-keluar">
                            <span class="kt-uang-bilah-label">Pengeluaran nyata</span>
                            <span class="kt-uang-bilah-nilai">{{ $r['keluar_tagihan_teks'] ?? '-' }}</span>
                        </div>
                    </div>

                    {{-- ===== HASIL ===== --}}
                    <div class="kt-uang-kolom">
                        <span class="orcha-label-kecil">Hasilnya</span>

                        <div class="kt-uang-hasil {{ $untungNyata < 0 ? 'is-rugi' : '' }}">
                            <span class="kt-uang-hasil-label">Untung nyata</span>
                            <span class="kt-uang-hasil-nilai">{{ $r['untung_nyata_teks'] ?? '-' }}</span>
                            @isset($r['persen'])
                                <span class="kt-uang-hasil-ket">
                                    {{ str_replace('.', ',', (string) $r['persen']) }}% dari pengeluaran
                                </span>
                            @endisset
                        </div>

                        <div class="dsb-data kt-uang-data">
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Untung rencana (saat menawar)</span>
                                <span class="dsb-data-nilai">{{ $r['untung_rencana_teks'] ?? '-' }}</span>
                            </div>
                            <div class="dsb-data-baris">
                                <span class="dsb-data-label">Trip yang merugi</span>
                                <span class="dsb-data-nilai {{ (int) ($r['trip_rugi'] ?? 0) > 0 ? 'kt-uang-awas' : '' }}">
                                    {{ number_format((int) ($r['trip_rugi'] ?? 0), 0, ',', '.') }} dari {{ $tripJumlah }}
                                </span>
                            </div>
                        </div>

                        @if ($geser < 0)
                            <div class="kt-uang-nota is-turun">
                                <i class="bi bi-arrow-down-right-circle"></i>
                                <span>Untungnya <strong>{{ $r['geser_teks'] ?? '-' }}</strong> lebih kecil daripada rencana.</span>
                            </div>
                        @elseif ($geser > 0)
                            <div class="kt-uang-nota is-naik">
                                <i class="bi bi-arrow-up-right-circle"></i>
                                <span>Untungnya <strong>{{ $r['geser_teks'] ?? '-' }}</strong> lebih besar daripada rencana.</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- ================== SEBAB PERGESERAN ================== --}}
                @if ($geser !== 0)
                    <div class="kt-sebab">
                        <div class="kt-sebab-kepala">
                            <span class="orcha-label-kecil">Kenapa bergeser</span>
                            <span class="dsb-tabel-meta">
                                Keempatnya berjumlah persis sama dengan pergeserannya &middot; urut dari yang paling menentukan
                            </span>
                        </div>

                        <div class="kt-sebab-deret">
                            @foreach ($barisSebab as $b)
                                <div class="kt-sebab-butir {{ $b['nilai'] < 0 ? 'is-turun' : ($b['nilai'] > 0 ? 'is-naik' : 'is-diam') }}"
                                    title="{{ $b['ket'] }}">
                                    <span class="kt-sebab-ikon"><i class="bi {{ $b['ikon'] }}"></i></span>
                                    <span class="kt-sebab-teks">
                                        <span class="kt-sebab-label">{{ $b['label'] }}</span>
                                        <span class="kt-sebab-nilai">
                                            @if ($b['nilai'] < 0)
                                                &minus;{{ $b['teks'] }}
                                            @elseif ($b['nilai'] > 0)
                                                +{{ $b['teks'] }}
                                            @else
                                                {{ $b['teks'] }}
                                            @endif
                                        </span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- ================== DARI MANA ANGKANYA ================== --}}
                <div class="kt-kaki">
                    @if ($tripLengkap < $tripJumlah)
                        <span class="kt-kaki-baris is-awas">
                            <i class="bi bi-clipboard2-pulse"></i>
                            <span>
                                Rekap vendornya utuh di {{ $tripLengkap }} dari {{ $tripJumlah }} trip.
                                Sisanya masih memakai angka RAB sebagai tagihan, jadi pengeluaran di atas belum final.
                            </span>
                        </span>
                    @else
                        <span class="kt-kaki-baris">
                            <i class="bi bi-clipboard2-check"></i>
                            <span>Rekap vendor seluruh {{ $tripJumlah }} trip sudah utuh — angka di atas bukan lagi tebakan.</span>
                        </span>
                    @endif

                    @if ((int) ($r['masuk_belum_lunas'] ?? 0) > 0)
                        <span class="kt-kaki-baris is-awas">
                            <i class="bi bi-hourglass-split"></i>
                            <span>
                                {{ $r['masuk_belum_lunas_teks'] }} sudah ditagihkan ke peserta tetapi belum lunas.
                                Uangnya ikut dihitung sebagai pemasukan; yang belum ada baru kasnya.
                            </span>
                        </span>
                    @endif

                    <span class="kt-kaki-baris">
                        <i class="bi bi-people"></i>
                        <span>
                            Uang masuk open trip dihitung dari pendaftar yang benar-benar ada, bukan dari
                            target peserta di penawaran. Trip tanpa pendaftaran memakai harga penawarannya.
                        </span>
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>
