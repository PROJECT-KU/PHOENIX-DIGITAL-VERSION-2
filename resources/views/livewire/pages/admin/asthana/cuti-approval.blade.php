@section('title')
Persetujuan Cuti &amp; Izin || lemon
@stop
<div>
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.cuti.partials.cuti-gaya')

    @php
        $saringan = [
            'diajukan' => ['Menunggu', 'bi-hourglass-split'],
            'disetujui' => ['Disetujui', 'bi-check2-circle'],
            'ditolak' => ['Ditolak', 'bi-x-circle'],
            'dibatalkan' => ['Dibatalkan', 'bi-slash-circle'],
            '' => ['Semua', 'bi-list-ul'],
        ];
    @endphp

    <div class="dsb">
        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Persetujuan Cuti &amp; Izin</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block"><i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    <span class="d-block">
                        @if ($jumlahMenunggu > 0)
                            <b>{{ $jumlahMenunggu }} pengajuan</b> menunggu keputusan Anda.
                        @else
                            Tidak ada pengajuan yang menunggu keputusan.
                        @endif
                    </span>
                </p>
            </div>
        </header>

        {{-- ================== SARINGAN ================== --}}
        <nav class="ct-saring" aria-label="Saring menurut status">
            @foreach ($saringan as $nilai => [$label, $ikon])
                <button type="button" class="ct-saring-btn {{ $status === $nilai ? 'is-aktif' : '' }}"
                    wire:click="$set('status', '{{ $nilai }}')" aria-pressed="{{ $status === $nilai ? 'true' : 'false' }}">
                    <i class="bi {{ $ikon }}"></i>{{ $label }}
                    @if ($nilai === 'diajukan' && $jumlahMenunggu > 0)
                        <b>{{ $jumlahMenunggu }}</b>
                    @endif
                </button>
            @endforeach
        </nav>

        <div class="dsb-kartu">
            <div class="dsb-kartu-kepala">
                <div class="dsb-kartu-kepala-kiri" style="flex:1">
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <input type="search" class="dsb-isian" wire:model.live.debounce.400ms="cari"
                                placeholder="Cari nama karyawan…" aria-label="Cari nama karyawan">
                        </div>
                        <div class="col-12 col-md-6">
                            <select class="dsb-isian" wire:model.live="jenis" aria-label="Saring jenis">
                                <option value="">Semua jenis</option>
                                @foreach ($jenisSemua as $kunci => $a)
                                    <option value="{{ $kunci }}" @selected($jenis === $kunci)>{{ $a['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            @if ($daftar->isEmpty())
                <div class="dsb-kosong">
                    <span class="dsb-kosong-ikon"><i class="bi bi-inbox"></i></span>
                    <p class="dsb-kosong-judul">Tidak ada pengajuan</p>
                    <p class="dsb-kosong-ket">
                        @if ($cari !== '' || $jenis !== '')
                            Tidak ada yang cocok dengan saringan ini.
                        @else
                            Pengajuan cuti dan izin karyawan akan muncul di sini.
                        @endif
                    </p>
                </div>
            @else
                <div class="dsb-tabel-bungkus">
                    <table class="dsb-tabel">
                        <thead>
                            <tr>
                                <th>Karyawan</th>
                                <th>Jenis</th>
                                <th>Tanggal</th>
                                <th>Hari</th>
                                <th>Sisa cuti</th>
                                <th>Alasan</th>
                                <th>Status</th>
                                <th class="text-end">Keputusan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftar as $p)
                                @php $saldo = $saldoPerUser[$p->user_id] ?? null; @endphp
                                <tr wire:key="acc-{{ $p->id }}">
                                    <td>
                                        <b>{{ $p->user?->name ?? 'Pengguna terhapus' }}</b>
                                        {{-- Masa kerja ikut ditampilkan: itu dasar hak cuti
                                             tahunan, dan admin tidak harus membuka layar
                                             Karyawan hanya untuk mengetahuinya. --}}
                                        <span class="dsb-label-ket d-block">
                                            {{ $p->user?->detail?->jabatan ?? '—' }}
                                            @if ($p->user?->detail?->masaKerja())
                                                · {{ $p->user->detail->masaKerja() }}
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        {{ $p->jenis_label }}
                                        @if ($p->lampiran_path)
                                            <a href="{{ route('admin.cuti.lampiran', $p) }}" target="_blank" rel="noopener"
                                                class="dsb-tautan d-block"><i class="bi bi-paperclip"></i> Lampiran</a>
                                        @endif
                                    </td>
                                    <td>{{ $p->rentang }}</td>
                                    <td>{{ $p->jumlah_hari }}</td>
                                    <td>
                                        @if ($saldo)
                                            <span class="ct-saldo {{ $saldo['sisa'] === 0 ? 'is-habis' : '' }}">
                                                <b>{{ $saldo['sisa'] }}</b>/{{ $saldo['hak'] }} hari
                                            </span>
                                        @else
                                            <span class="dsb-tabel-samar">—</span>
                                        @endif
                                    </td>
                                    <td><span class="ct-alasan">{{ $p->alasan }}</span></td>
                                    <td>
                                        <span class="dsb-lencana {{ $p->status_warna }}">{{ $p->status_label }}</span>
                                        @if ($p->diputuskan_at)
                                            <span class="dsb-label-ket d-block">
                                                oleh {{ $p->pemutus?->name ?? '—' }},
                                                {{ $p->diputuskan_at->locale('id')->translatedFormat('j M Y') }}
                                            </span>
                                        @endif
                                        @if ($p->catatan_admin)
                                            <span class="ct-alasan mt-1">{{ $p->catatan_admin }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if ($p->status === 'diajukan')
                                            @if ($pilih === $p->id)
                                                <span class="dsb-tabel-samar">Lihat kotak di bawah</span>
                                            @else
                                                <button type="button" class="dsb-tombol is-utama" wire:click="buka({{ $p->id }})">
                                                    <i class="bi bi-check2-square"></i><span>Putuskan</span>
                                                </button>
                                            @endif
                                        @else
                                            <span class="dsb-tabel-samar">—</span>
                                        @endif
                                    </td>
                                </tr>

                                {{-- Petak keputusan dibuka DI BAWAH barisnya, bukan sebagai
                                     jendela mengambang: admin perlu membaca alasan dan sisa
                                     saldo di baris itu sambil menulis catatannya. --}}
                                @if ($pilih === $p->id)
                                    <tr wire:key="putus-{{ $p->id }}">
                                        <td colspan="8">
                                            <div class="ct-putus">
                                                <p class="ct-putus-judul">
                                                    Keputusan untuk {{ $p->user?->name }} — {{ $p->jenis_label }}, {{ $p->rentang }}
                                                    ({{ $p->jumlah_hari }} hari)
                                                </p>

                                                <label class="dsb-label" for="ctCatatan{{ $p->id }}">
                                                    Catatan <span class="dsb-label-ket">(wajib bila menolak)</span>
                                                </label>
                                                <textarea id="ctCatatan{{ $p->id }}" rows="2" class="dsb-isian"
                                                    wire:model.defer="catatan"
                                                    placeholder="Mis. digeser karena bentrok jadwal proyek, atau surat dokternya belum terbaca."></textarea>
                                                @error('catatan') <span class="dsb-galat">{{ $message }}</span> @enderror

                                                <div class="ct-putus-aksi">
                                                    <button type="button" class="dsb-tombol is-aman" wire:click="setujui({{ $p->id }})"
                                                        wire:loading.attr="disabled" wire:target="setujui,tolak">
                                                        <i class="bi bi-check2"></i><span>Setujui</span>
                                                    </button>
                                                    <button type="button" class="dsb-tombol is-bahaya" wire:click="tolak({{ $p->id }})"
                                                        wire:loading.attr="disabled" wire:target="setujui,tolak">
                                                        <i class="bi bi-x-lg"></i><span>Tolak</span>
                                                    </button>
                                                    <button type="button" class="dsb-tombol is-lembut" wire:click="tutup">
                                                        <span>Batal</span>
                                                    </button>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">{{ $daftar->links() }}</div>
            @endif
        </div>
    </div>
</div>
