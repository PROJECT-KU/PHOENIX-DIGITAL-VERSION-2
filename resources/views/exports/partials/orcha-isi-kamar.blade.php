{{-- Isi lembar daftar kamar. Dipakai lembar kamar tunggal DAN lembar gabungan.

     Jenis kelamin ikut tercetak — itulah yang dicocokkan resepsionis saat
     menyerahkan kunci, dan daftar tanpa keterangan itu membuatnya menebak dari
     nama. --}}
@php
    $perKamar = collect($peserta)
        ->filter(fn ($s) => filled($s['kamar'] ?? null))
        ->groupBy(fn ($s) => trim((string) $s['kamar']));

    $belumKamar = collect($peserta)->filter(fn ($s) => blank($s['kamar'] ?? null))->values();
    $pemesan = collect($peserta)->pluck('pemesan')->filter()->unique()->values();
@endphp

<div style="margin-top:16px;">
    <div class="bagian">Pembagian Kamar</div>
    <div class="rule"></div>
</div>

<table class="kamar">
    <tr>
        <th style="width:72px">Kamar</th>
        <th style="width:44px">Isi</th>
        <th>Penghuni</th>
    </tr>

    @foreach ($kamar as $satu)
        @php
            $nama = (string) ($satu['nama'] ?? '');
            $isiKamar = $perKamar[$nama] ?? collect();
            $kelamin = $isiKamar->pluck('jenis_kelamin')->filter()->unique();
        @endphp
        <tr class="{{ $kelamin->count() > 1 ? 'campur' : '' }}">
            <td class="nomor">{{ $nama }}</td>
            <td>{{ $isiKamar->count() }}/{{ (int) ($satu['kapasitas'] ?? 0) }}</td>
            <td class="penghuni">
                @if ($isiKamar->isEmpty())
                    <span class="kosong">kosong</span>
                @else
                    @foreach ($isiKamar as $orang)
                        {{ $loop->iteration }}. {{ $orang['nama'] }}
                        ({{ mb_substr((string) ($orang['jenis_kelamin'] ?? '?'), 0, 1) ?: '?' }})<br>
                    @endforeach

                    {{-- Kamar tercampur ditandai di lembarnya juga.

                         Resepsionis yang menyerahkan kunci tidak tahu mana yang
                         disengaja (pasangan suami-istri) dan mana yang salah
                         ketik — yang ia butuhkan cuma tanda untuk bertanya. --}}
                    @if ($kelamin->count() > 1)
                        <span class="catat">— satu kamar laki-laki &amp; perempuan, mohon dikonfirmasi</span>
                    @endif
                @endif
            </td>
        </tr>
    @endforeach
</table>

@if ($belumKamar->isNotEmpty())
    <table width="100%" cellpadding="0" cellspacing="0" class="kotak-kuning" style="margin-top:14px;">
        <tr>
            <td style="font-size:10px;color:#8a6410;">
                <strong>{{ $belumKamar->count() }} peserta belum dapat kamar:</strong>
                {{ $belumKamar->pluck('nama')->implode(', ') }}.
            </td>
        </tr>
    </table>
@endif

<p class="hubungi">
    Hubungi {{ $pemesan->take(3)->implode(', ') }}{{ $pemesan->count() > 3 ? ', dan lainnya' : '' }}
    untuk perubahan daftar ini.
</p>
