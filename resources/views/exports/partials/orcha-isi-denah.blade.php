{{-- Isi lembar denah kursi: petak, daftar per kursi, dan daftar titik jemput.

     Dipakai lembar denah tunggal DAN lembar gabungan. Satu sumber, karena dua
     salinan yang menggambarkan hal yang sama akan berselisih suatu hari — dan
     yang dibawa ke parkiran cuma salah satunya. --}}
@php
    use App\Support\PosisiKursi;

    $penghuni = [];

    foreach ($peserta as $satu) {
        if (blank($satu['kursi'] ?? null)) {
            continue;
        }

        $penghuni[trim((string) ($satu['bus'] ?? '')).'|'.trim((string) $satu['kursi'])] = $satu;
    }

    $belumKursi = collect($peserta)->filter(fn ($s) => blank($s['kursi'] ?? null))->values();
@endphp

<div style="margin-top:16px;">
    <div class="bagian">Petak Tempat Duduk</div>
    <div class="rule"></div>
</div>

@foreach ($petak as $bus)
    @php $posisiBus = PosisiKursi::peta($bus); @endphp

    <div class="bus">
        <div class="bus-nama">{{ $bus['nama'] }} &middot; {{ $bus['jumlah_kursi'] }} kursi</div>
        <div class="depan">&mdash; Depan / sopir &mdash;</div>

        <table class="petak">
            @foreach ($bus['baris'] as $baris)
                @php
                    // Baris tanpa lorong = bangku belakang. Ditandai karena
                    // petak dari Orcha mengganjalnya di UJUNG, jadi kursinya
                    // tergambar bergeser melintasi kolom lorong — kursi
                    // ketiganya tampak duduk di lorong, padahal di bangku
                    // belakang tidak ada lorong sama sekali. Tanpa tanda ini
                    // kolomnya terbaca sebagai posisi sungguhan.
                    $sendiri = collect($baris)->filter()->values();
                    $bangkuBelakang = $sendiri->isNotEmpty()
                        && collect(PosisiKursi::baris(array_values($baris)))
                            ->every(fn ($p) => $p === PosisiKursi::BELAKANG);
                @endphp

                @if ($bangkuBelakang)
                    <tr>
                        <td colspan="{{ count($baris) }}" style="padding-top:4px;">
                            <div class="depan" style="margin:0 0 2px;">&mdash; Bangku belakang, tanpa lorong &mdash;</div>
                        </td>
                    </tr>
                @endif

                <tr>
                    @foreach ($baris as $sel)
                        @if ($sel === null)
                            <td class="lorong"></td>
                        @else
                            @php
                                $orang = $penghuni[$bus['nama'].'|'.$sel] ?? null;
                                $tanda = ($orang['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'L'
                                    : ((($orang['jenis_kelamin'] ?? '') === 'Perempuan') ? 'P' : '');
                            @endphp
                            <td>
                                <div class="kursi {{ $orang ? $tanda : 'kosong' }}">
                                    <div class="no">
                                        {{ $sel }}@if (($posisiBus[$sel] ?? null) === PosisiKursi::JENDELA) &middot; jendela @endif
                                    </div>
                                    <div class="nm">{{ $orang['nama'] ?? '' }}</div>
                                </div>
                            </td>
                        @endif
                    @endforeach
                </tr>
            @endforeach
        </table>

        @php
            $jendelaKosong = collect($posisiBus)
                ->filter(fn ($p) => $p === PosisiKursi::JENDELA)
                ->keys()
                ->reject(fn ($n) => isset($penghuni[$bus['nama'].'|'.$n]))
                ->values();
        @endphp

        {{-- Pertanyaan yang benar-benar datang: "masih ada kursi jendela?".
             Dijawab di sini supaya tidak dihitung ulang dari gambar — dan
             disebut apa adanya ketika habis, bukan dihilangkan barisnya. --}}
        <div style="font-size:9px;color:#64748b;padding-top:6px;">
            Kursi jendela yang masih kosong:
            <strong>{{ $jendelaKosong->isEmpty() ? 'tidak ada' : $jendelaKosong->implode(', ') }}</strong>
        </div>
    </div>
@endforeach

<div style="page-break-before: always; padding-top:18px;">
    {{-- Daftar berurut, di halaman sendiri.

         Dipakai memanggil nama sebelum naik — pekerjaan yang tidak bisa
         dilakukan dari petak, karena mata harus melompat baris demi baris. --}}
    <div class="judul" style="font-size:16px;">Daftar Peserta per Kursi</div>
    <div style="font-size:10px;color:#64748b;padding:3px 0 2px;">
        Urut nomor kursi — untuk memanggil nama sebelum berangkat.
    </div>
    <div class="rule"></div>

    @foreach ($petak as $bus)
        @php $posisiBus = PosisiKursi::peta($bus); @endphp

        <div class="bus-nama" style="margin-top:12px;">{{ $bus['nama'] }}</div>
        <table class="daftar">
            <tr>
                <th style="width:40px">Kursi</th>
                <th style="width:74px">Posisi</th>
                <th>Nama</th>
                <th style="width:28px">L/P</th>
                <th style="width:140px">Titik jemput</th>
                <th style="width:88px">Pemesan</th>
            </tr>
            @foreach ($bus['kursi'] as $nomor)
                @php
                    $orang = $penghuni[$bus['nama'].'|'.$nomor] ?? null;
                    $posisi = $posisiBus[$nomor] ?? null;
                @endphp
                <tr>
                    <td>{{ $nomor }}</td>
                    <td><span class="posisi {{ $posisi ?? '' }}">{{ PosisiKursi::label($posisi) }}</span></td>
                    <td>{{ ($orang['nama'] ?? '') ?: '—' }}</td>
                    <td>{{ mb_substr((string) ($orang['jenis_kelamin'] ?? ''), 0, 1) ?: '—' }}</td>
                    <td>{{ ($orang['titik_jemput'] ?? '') ?: '—' }}</td>
                    <td>{{ ($orang['kode'] ?? '') ?: '—' }}</td>
                </tr>
            @endforeach
        </table>
    @endforeach

    {{-- Siapa naik di mana, per bus.

         Pertanyaan yang ditanyakan sopir di titik jemput ketiga: "di Janti
         nanti siapa saja yang naik?". Daftar per kursi di atas tidak bisa
         menjawabnya — mata harus melompat dua puluh baris sambil berdiri di
         pinggir jalan. --}}
    @foreach ($petak as $bus)
        @php
            $naikDiSini = collect($penghuni)
                ->filter(fn ($o) => ($o['bus'] ?? '') === $bus['nama'])
                ->groupBy(fn ($o) => trim((string) ($o['titik_jemput'] ?? '')) ?: 'Belum ditentukan')
                ->sortKeys();
        @endphp

        @if ($naikDiSini->isNotEmpty())
            <div class="bus-nama" style="margin-top:14px;">Titik jemput — {{ $bus['nama'] }}</div>
            <table class="daftar">
                <tr>
                    <th style="width:160px">Naik di</th>
                    <th style="width:40px">Orang</th>
                    <th>Nama (nomor kursi)</th>
                </tr>
                @foreach ($naikDiSini as $titik => $orang)
                    <tr>
                        <td><strong>{{ $titik }}</strong></td>
                        <td>{{ $orang->count() }}</td>
                        <td>
                            {{ $orang->sortBy(fn ($o) => (int) $o['kursi'])
                                ->map(fn ($o) => $o['nama'].' ('.$o['kursi'].')')
                                ->implode(', ') }}
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    @endforeach

    {{-- Yang belum dapat kursi DISEBUT, bukan dihilangkan dari lembarnya.

         Lembar yang hanya memuat yang sudah ditempatkan terbaca sebagai daftar
         lengkap, dan yang kurang baru ketahuan saat orangnya berdiri di
         parkiran tanpa nama di kertas. --}}
    @if ($belumKursi->isNotEmpty())
        <table width="100%" cellpadding="0" cellspacing="0" class="kotak-kuning" style="margin-top:14px;">
            <tr>
                <td style="font-size:10px;color:#8a6410;">
                    <strong>{{ $belumKursi->count() }} peserta belum dapat kursi:</strong>
                    {{ $belumKursi->pluck('nama')->implode(', ') }}.
                </td>
            </tr>
        </table>
    @endif
</div>
