@section('title')
Peserta Find Your Journey || lemon
@stop

<div>
    @include('livewire.pages.admin.orcha.partials.gaya')

    <div class="container-fluid">
        @include('livewire.pages.admin.orcha.partials.kepala', [
            'judul' => 'Find Your Journey',
            'keterangan' => 'Peserta kuis di website Orcha — biasanya diisi bergantian di booth pameran.',
        ])

        {{-- Tiga angka ringkasan, dan ketiganya menghitung KESELURUHAN, bukan
             halaman yang sedang tampil. Yang dipakai menilai hasil pameran
             adalah totalnya; angka yang ikut berubah tiap kali saringan
             ditekan tidak bisa dipakai menjawab apa pun. --}}
        <div class="row g-3 mb-4">
            @foreach ([
                ['Peserta', $meta['total_peserta'] ?? 0, 'bi-people-fill', 'bg-gradient-purple'],
                ['Prospek gathering kantor', $meta['prospek_gathering'] ?? 0, 'bi-building', 'bg-gradient-green'],
                ['Mau trip < 3 bulan', $meta['trip_dekat'] ?? 0, 'bi-calendar-event', 'bg-gradient-blue'],
            ] as [$label, $angka, $ikon, $warna])
                <div class="col-12 col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body d-flex align-items-center gap-3 p-3 p-lg-4">
                            <div class="stat-icon-wrapper {{ $warna }}">
                                <i class="bi {{ $ikon }}"></i>
                            </div>
                            <div>
                                <div class="fw-bold" style="font-size:1.6rem;line-height:1.1">{{ number_format($angka, 0, ',', '.') }}</div>
                                <div class="text-muted" style="font-size:.82rem">{{ $label }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-3 p-lg-4">
                <div class="row g-3 align-items-center">
                    <div class="col-12 col-lg-5">
                        @include('livewire.pages.admin.orcha.partials.cari', ['petunjuk' => 'Cari nama, WhatsApp, email, instansi, atau kode voucher...'])
                    </div>

                    <div class="col-12 col-sm-6 col-lg-3">
                        <select wire:model.live="filterStatus" class="form-select" aria-label="Saring agenda gathering">
                            <option value="" @selected((string) $this->filterStatus === '')>Semua gathering</option>
                            @foreach (['Ya, sedang direncanakan', 'Mungkin', 'Tidak'] as $pilihan)
                                <option value="{{ $pilihan }}" @selected((string) $this->filterStatus === $pilihan)>{{ $pilihan }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-lg-2">
                        <select wire:model.live="filterRencana" class="form-select" aria-label="Saring rencana trip">
                            <option value="" @selected((string) $this->filterRencana === '')>Semua rencana</option>
                            @foreach (['< 3 bulan', '3–6 bulan', '> 6 bulan', 'Belum tahu'] as $pilihan)
                                <option value="{{ $pilihan }}" @selected((string) $this->filterRencana === $pilihan)>{{ $pilihan }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Unduhan mengambil SELURUH peserta yang cocok saringan,
                         bukan halaman yang tampil — itulah gunanya data ini
                         dikumpulkan. Teksnya menyebutkannya supaya admin tidak
                         mengira cuma sepuluh baris yang terbawa. --}}
                    <div class="col-12 col-lg-2">
                        <button type="button" class="btn btn-primary w-100"
                            wire:click="unduhCsv" wire:loading.attr="disabled" wire:target="unduhCsv"
                            title="Unduh seluruh peserta yang cocok saringan">
                            <span wire:loading.remove wire:target="unduhCsv"><i class="bi bi-download"></i> Unduh CSV</span>
                            <span wire:loading wire:target="unduhCsv">Menyiapkan…</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-3 p-lg-4">
                <div class="orcha-gulung">
                    <table class="table table-hover align-middle orcha-tabel mb-0">
                        <thead>
                            <tr>
                                <th>Peserta</th>
                                <th>Instansi</th>
                                <th>Tipe &amp; minat</th>
                                <th>Destinasi</th>
                                <th>Rencana</th>
                                <th>Gathering</th>
                                <th>Voucher</th>
                                <th>Mengisi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $baris)
                                <tr wire:key="fyj-{{ $baris['id'] }}">
                                    <td>
                                        <div class="fw-semibold" style="color:var(--orc-tinta)">{{ $baris['nama'] }}</div>
                                        <div class="text-muted" style="font-size:.78rem">
                                            {{ $baris['wa'] }}{{ $baris['email'] ? ' · '.$baris['email'] : '' }}
                                        </div>
                                    </td>
                                    <td>
                                        @if ($baris['instansi'])
                                            <div style="font-size:.86rem">{{ $baris['instansi'] }}</div>
                                            <div class="text-muted" style="font-size:.76rem">{{ $baris['jabatan'] }}</div>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold" style="font-size:.84rem">{{ $baris['tipe'] ?: '—' }}</div>
                                        <div class="text-muted" style="font-size:.76rem">{{ $baris['minat_teks'] ?: '—' }}</div>
                                    </td>
                                    <td>
                                        {{-- Wilayah = hasil rute dari jawaban kuis; tempat = satu
                                             lokasi yang dipilih peserta di wilayah itu. Keduanya
                                             bisa kosong: peserta lama mengisi sebelum pertanyaan
                                             ini ada. Kosong ditandai '—' supaya tidak terbaca
                                             sebagai sel yang gagal dimuat. --}}
                                        <div class="fw-semibold" style="font-size:.84rem">{{ ($baris['wilayah'] ?? '') ?: '—' }}</div>
                                        <div class="text-muted" style="font-size:.76rem">{{ ($baris['tempat'] ?? '') ?: '—' }}</div>
                                    </td>
                                    <td style="font-size:.84rem">{{ $baris['rencana'] ?: '—' }}</td>
                                    <td>
                                        {{-- Prospek gathering ditandai, bukan sekadar
                                             ditulis: inilah satu-satunya baris yang
                                             biasanya ditindaklanjuti lebih dulu. --}}
                                        @if (($baris['gathering'] ?? '') === 'Ya, sedang direncanakan')
                                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">
                                                <i class="bi bi-building"></i> Direncanakan
                                            </span>
                                        @else
                                            <span class="text-muted" style="font-size:.82rem">{{ $baris['gathering'] ?: '—' }}</span>
                                        @endif
                                    </td>
                                    <td><code style="font-size:.78rem">{{ $baris['voucher'] }}</code></td>
                                    <td>
                                        @php
                                            $waktu = $baris['diisi_pada'] ?? $baris['dibuat_pada'] ?? null;
                                        @endphp
                                        @if ($waktu)
                                            <div style="font-size:.82rem">{{ \Carbon\Carbon::parse($waktu)->locale('id')->translatedFormat('d M Y') }}</div>
                                            <div class="text-muted" style="font-size:.74rem">{{ \Carbon\Carbon::parse($waktu)->format('H:i') }} WIB</div>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <div class="empty-state-icon-wrapper mx-auto mb-2">
                                            <i class="bi bi-compass"></i>
                                        </div>
                                        <p class="text-muted mb-0">
                                            {{ $this->adaSaringan() ? 'Tidak ada peserta yang cocok dengan saringan.' : 'Belum ada yang mengisi kuis Find Your Journey.' }}
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @include('livewire.pages.admin.orcha.partials.paginasi')
            </div>
        </div>
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
