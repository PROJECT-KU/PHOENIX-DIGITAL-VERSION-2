@section('title')
Persetujuan Cuti &amp; Izin || lemon
@stop
<div>
    {{-- Kerangka SAMA dengan Pesanan Toko: dasbor (dsb-*) + kartu tab
         bersama (pt-kartu-tab). Lihat partials/kartu-tab-gaya. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.pages.admin.cuti.partials.cuti-gaya')

    <div class="dsb">
        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero pt-hero-daftar">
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
                        {{-- Angka inilah yang menjawab "kenapa pengajuan si A belum
                             sampai ke saya". Tanpa itu HR tidak punya cara tahu bahwa
                             yang menghambat adalah atasan yang lupa. --}}
                        @if ($jumlahTertahan > 0)
                            <span class="d-block">
                                {{ $jumlahTertahan }} lagi masih tertahan di atasan masing-masing.
                            </span>
                        @endif
                    </span>
                </p>
            </div>
            <div class="dsb-hero-aksi">
                <button type="button" class="dsb-tombol is-lembut" wire:click="unduh"
                    wire:loading.attr="disabled" wire:target="unduh" style="--ikon:#059669">
                    <i class="bi bi-file-earmark-excel"></i><span>Unduh Excel</span>
                </button>
                <button type="button" class="dsb-tombol is-lembut" wire:click="bukaCutiBersama"
                    style="--ikon:#d97706">
                    <i class="bi bi-calendar2-week"></i><span>Cuti Bersama</span>
                </button>
                <button type="button" class="dsb-tombol is-utama" wire:click="bukaCatatan">
                    <i class="bi bi-journal-plus"></i><span>Catatkan Cuti</span>
                </button>
            </div>
        </header>

        {{-- ========== CUTI BERSAMA ==========
             Ditetapkan sekali untuk semua, bukan diminta tiap karyawan.
             Sebelumnya terbalik: yang lupa mengajukan tetap terhitung masuk
             dan jatahnya tidak terpotong seperti yang lain. --}}
        @if ($bukaBersama)
            <div class="dsb-kartu mt-3">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <h2 class="dsb-kartu-judul">Tetapkan Cuti Bersama</h2>
                        <p class="dsb-kartu-sub">
                            Berlaku untuk <b>semua karyawan</b> sekaligus, dan
                            <b>mengurangi jatah cuti tahunan</b> mereka.
                        </p>
                    </div>
                    <button type="button" class="dsb-tombol is-lembut" wire:click="tutupCutiBersama">
                        <i class="bi bi-x-lg"></i><span>Tutup</span>
                    </button>
                </div>

                <div class="dsb-kartu-isi">
                    <form wire:submit.prevent="tetapkanCutiBersama">
                        <div class="row g-3">
                            <div class="col-6 col-lg-3">
                                <label class="dsb-label" for="cbMulai">Mulai <span class="text-danger">*</span></label>
                                <input id="cbMulai" type="date" class="dsb-isian" wire:model="bersamaMulai">
                                @error('bersamaMulai') <span class="dsb-galat">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-6 col-lg-3">
                                <label class="dsb-label" for="cbSelesai">Selesai <span class="text-danger">*</span></label>
                                <input id="cbSelesai" type="date" class="dsb-isian" wire:model="bersamaSelesai">
                                @error('bersamaSelesai') <span class="dsb-galat">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-12 col-lg-6">
                                <label class="dsb-label" for="cbAlasan">Keterangan <span class="text-danger">*</span></label>
                                <input id="cbAlasan" type="text" class="dsb-isian" wire:model="bersamaAlasan"
                                    placeholder="Mis. Cuti bersama Idul Fitri 1448 H">
                                @error('bersamaAlasan') <span class="dsb-galat">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="ct-aturan">
                            <i class="bi bi-info-circle"></i>
                            <span class="ct-aturan-teks">
                                Yang saldonya tidak cukup, yang belum genap setahun, dan yang tanggalnya
                                sudah terisi cuti lain akan <b>dilewati</b> — bukan dipaksa sampai saldonya
                                minus. Namanya dilaporkan setelah dijalankan.
                            </span>
                        </div>

                        <div class="dsb-jendela-aksi mt-3">
                            <button type="button" class="dsb-tombol is-lembut" wire:click="tutupCutiBersama">Batal</button>
                            <button type="submit" class="dsb-tombol is-utama"
                                wire:loading.attr="disabled" wire:target="tetapkanCutiBersama">
                                <i class="bi bi-check2-all"></i><span>Tetapkan untuk semua</span>
                            </button>
                        </div>
                    </form>

                    @if (!empty($hasilBersama))
                        <div class="ct-massal mt-3" style="background:#f8fafc;border-color:#e2e8f0;color:#334155">
                            <span>
                                <b>{{ $hasilBersama['dibuat'] }} karyawan</b> dicatat cuti bersama.
                                @if (!empty($hasilBersama['dilewati']))
                                    <span class="d-block mt-1"><b>Dilewati:</b></span>
                                    <ul class="mb-0 ps-3">
                                        @foreach ($hasilBersama['dilewati'] as $d)
                                            <li>{{ $d }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- ========== PENCATATAN OLEH ADMIN ==========
             Untuk keadaan yang paling sering terjadi: orang sakit mendadak,
             mengabari lewat telepon, dan tidak pernah sempat membuka lemon. --}}
        @if ($bukaCatat)
            <div class="dsb-kartu mt-3">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <h2 class="dsb-kartu-judul">Catatkan Cuti / Izin</h2>
                        <p class="dsb-kartu-sub">Langsung berstatus disetujui, dan memotong saldo karyawannya.</p>
                    </div>
                    <button type="button" class="dsb-tombol is-lembut" wire:click="tutupCatatan">
                        <i class="bi bi-x-lg"></i><span>Tutup</span>
                    </button>
                </div>

                <div class="dsb-kartu-isi">
                    <form wire:submit.prevent="catatkan">
                        <div class="row g-3">
                            <div class="col-12 col-lg-4">
                                <label class="dsb-label" for="ctKaryawan">Karyawan <span class="text-danger">*</span></label>
                                <select id="ctKaryawan" class="dsb-isian" wire:model="catatUser">
                                    <option value="">Pilih karyawan…</option>
                                    @foreach ($karyawan as $k)
                                        <option value="{{ $k->id }}" @selected($catatUser == $k->id)>{{ $k->name }}</option>
                                    @endforeach
                                </select>
                                @error('catatUser') <span class="dsb-galat">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-12 col-lg-4">
                                <label class="dsb-label" for="ctCatatJenis">Jenis <span class="text-danger">*</span></label>
                                <select id="ctCatatJenis" class="dsb-isian" wire:model="catatJenis">
                                    @foreach ($jenisSemua as $kunci => $a)
                                        <option value="{{ $kunci }}" @selected($catatJenis === $kunci)>{{ $a['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('catatJenis') <span class="dsb-galat">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-6 col-lg-2">
                                <label class="dsb-label" for="ctCatatMulai">Mulai <span class="text-danger">*</span></label>
                                <input id="ctCatatMulai" type="date" class="dsb-isian" wire:model="catatMulai">
                                @error('catatMulai') <span class="dsb-galat">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-6 col-lg-2">
                                <label class="dsb-label" for="ctCatatSelesai">Selesai <span class="text-danger">*</span></label>
                                <input id="ctCatatSelesai" type="date" class="dsb-isian" wire:model="catatSelesai">
                                @error('catatSelesai') <span class="dsb-galat">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-12">
                                <label class="dsb-label" for="ctCatatAlasan">Keterangan <span class="text-danger">*</span></label>
                                <textarea id="ctCatatAlasan" rows="2" class="dsb-isian" wire:model="catatAlasan"
                                    placeholder="Mis. menelepon pagi ini, demam, surat dokter menyusul."></textarea>
                                @error('catatAlasan') <span class="dsb-galat">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="dsb-jendela-aksi mt-3">
                            <button type="button" class="dsb-tombol is-lembut" wire:click="tutupCatatan">Batal</button>
                            <button type="submit" class="dsb-tombol is-utama"
                                wire:loading.attr="disabled" wire:target="catatkan">
                                <i class="bi bi-check2"></i><span>Catatkan &amp; Setujui</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- ================== TAB ==================
             Dua kelompok, mengikuti Pesanan Toko: "cara melihat" di kiri dan
             "status" di kanan. Kartunya berangka supaya tumpukan yang perlu
             dikerjakan menonjol tanpa harus diklik satu per satu. --}}
        @php
            $tabTampil = [
                ['pengajuan', 'Pengajuan', 'bi-list-check', '#7c3aed', $hitungSemua],
                ['saldo', 'Rekap Saldo', 'bi-wallet2', '#0d9488', null],
            ];
            $tabStatus = [
                ['', 'Semua', 'bi-grid-fill', '#7c3aed', $hitungSemua],
                ['diajukan', 'Menunggu', 'bi-hourglass-split', '#d97706', $hitungStatus['diajukan'] ?? 0],
                ['disetujui', 'Disetujui', 'bi-check2-circle', '#16a34a', $hitungStatus['disetujui'] ?? 0],
                ['ditolak', 'Ditolak', 'bi-x-circle', '#e11d48', $hitungStatus['ditolak'] ?? 0],
                ['dibatalkan', 'Dibatalkan', 'bi-slash-circle', '#64748b', $hitungStatus['dibatalkan'] ?? 0],
            ];
        @endphp

        <div class="dsb-rak dsb-bagian">
            <div class="k-12">
                <div class="pt-grup-deret">
                    <nav class="pt-grup" aria-label="Status pengajuan">
                        <div class="pt-grup-kepala">
                            <span class="pt-grup-judul">Status pengajuan</span>
                            <span class="pt-grup-ket">Menurut tahap keputusannya</span>
                        </div>
                        <div class="pt-kartu-deret" style="--n: 5">
                            @foreach ($tabStatus as [$nilai, $label, $ikon, $warna, $angka])
                                <button type="button" style="--c: {{ $warna }}"
                                    class="pt-kartu-tab {{ $tampil === 'pengajuan' && $status === $nilai ? 'is-aktif' : '' }} {{ $angka === 0 ? 'is-nol' : '' }}"
                                    wire:click="$set('tampil', 'pengajuan'); $set('status', '{{ $nilai }}')"
                                    aria-pressed="{{ $tampil === 'pengajuan' && $status === $nilai ? 'true' : 'false' }}">
                                    <span class="pt-kartu-ikon"><i class="bi {{ $ikon }}"></i></span>
                                    <span class="pt-kartu-teks">
                                        <span class="pt-kartu-angka">{{ number_format($angka, 0, ',', '.') }}</span>
                                        <span class="pt-kartu-label">{{ $label }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </nav>

                    <nav class="pt-grup" aria-label="Perlu ditindaklanjuti">
                        <div class="pt-grup-kepala">
                            <span class="pt-grup-judul">Perlu ditindaklanjuti</span>
                            <span class="pt-grup-ket">Siapa yang sedang ditunggu</span>
                        </div>
                        <div class="pt-kartu-deret" style="--n: 3">
                            <button type="button" style="--c: #0284c7"
                                class="pt-kartu-tab {{ $tampil === 'pengajuan' && $tahapSaring === 'hr' ? 'is-aktif' : '' }} {{ $jumlahMenunggu === 0 ? 'is-nol' : '' }}"
                                wire:click="$set('tampil', 'pengajuan'); $set('tahapSaring', 'hr')">
                                <span class="pt-kartu-ikon"><i class="bi bi-person-check-fill"></i></span>
                                <span class="pt-kartu-teks">
                                    <span class="pt-kartu-angka">{{ $jumlahMenunggu }}</span>
                                    <span class="pt-kartu-label">Siap diputuskan</span>
                                </span>
                            </button>
                            {{-- Angka inilah yang menjawab "kenapa pengajuan si A
                                 belum sampai ke saya". --}}
                            <button type="button" style="--c: #ea580c"
                                class="pt-kartu-tab {{ $tampil === 'pengajuan' && $tahapSaring === 'atasan' ? 'is-aktif' : '' }} {{ $jumlahTertahan === 0 ? 'is-nol' : '' }}"
                                wire:click="$set('tampil', 'pengajuan'); $set('tahapSaring', 'atasan')">
                                <span class="pt-kartu-ikon"><i class="bi bi-hourglass-split"></i></span>
                                <span class="pt-kartu-teks">
                                    <span class="pt-kartu-angka">{{ $jumlahTertahan }}</span>
                                    <span class="pt-kartu-label">Tertahan di atasan</span>
                                </span>
                            </button>
                            <button type="button" style="--c: #0d9488"
                                class="pt-kartu-tab {{ $tampil === 'saldo' ? 'is-aktif' : '' }}"
                                wire:click="$set('tampil', 'saldo')">
                                <span class="pt-kartu-ikon"><i class="bi bi-wallet2"></i></span>
                                <span class="pt-kartu-teks">
                                    <span class="pt-kartu-angka">{{ $jumlahKaryawan }}</span>
                                    <span class="pt-kartu-label">Rekap saldo</span>
                                </span>
                            </button>
                        </div>
                    </nav>
                </div>
            </div>
        </div>

        @if ($tampil === 'saldo')
            {{-- ================== REKAP SALDO ==================
                 Pertanyaan HR yang tidak terjawab oleh daftar pengajuan:
                 "siapa sisa berapa". Sebelumnya harus dihitung satu per satu
                 dari layar tiap karyawan. --}}
            <div class="dsb-kartu">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <h2 class="dsb-kartu-judul">Rekap Saldo Cuti Tahunan</h2>
                        <p class="dsb-kartu-sub">
                            Sisa yang tidak terpakai hangus di 31 Desember.
                            Diurutkan dari sisa terbanyak — yang paling berisiko hangus di atas.
                        </p>
                    </div>
                    <select class="dsb-isian" style="max-width:140px" wire:model.live="tahun" aria-label="Tahun">
                        @foreach ($tahunPilihan as $th)
                            <option value="{{ $th }}" @selected((int) $tahun === $th)>{{ $th }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="dsb-tabel-bungkus">
                    <table class="dsb-tabel">
                        <thead>
                            <tr>
                                <th>Karyawan</th>
                                <th>Masa kerja</th>
                                <th>Hak</th>
                                <th>Terpakai</th>
                                <th>Menunggu</th>
                                <th>Sisa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rekap as $r)
                                <tr wire:key="rekap-{{ $r['user']->id }}">
                                    <td data-judul="Karyawan">
                                        <b>{{ $r['user']->name }}</b>
                                        <span class="dsb-label-ket d-block">{{ $r['user']->detail?->jabatan ?? '—' }}</span>
                                    </td>
                                    <td data-judul="Masa kerja">{{ $r['user']->detail?->masaKerja() ?? '—' }}</td>
                                    <td data-judul="Hak">
                                        {{-- "0" dan "belum berhak" dua hal berbeda:
                                             yang satu jatahnya habis, yang satu
                                             belum pernah terbit. --}}
                                        @if ($r['berhak'])
                                            {{ $r['hak'] }} hari
                                        @else
                                            <span class="dsb-tabel-samar">belum berhak</span>
                                        @endif
                                    </td>
                                    <td data-judul="Terpakai">{{ $r['terpakai'] }}</td>
                                    <td data-judul="Menunggu">{{ $r['tertunda'] }}</td>
                                    <td data-judul="Sisa">
                                        <span class="ct-saldo {{ $r['berhak'] && $r['sisa'] === 0 ? 'is-habis' : '' }}">
                                            <b>{{ $r['sisa'] }}</b>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        {{-- Baris total. Dengan 50 karyawan, angka per baris tidak
                             menjawab "berapa banyak jatah yang akan hangus tahun ini" —
                             dan justru itu yang dipakai HR untuk mengambil tindakan. --}}
                        <tfoot>
                            <tr class="ct-total">
                                <td data-judul="Total" colspan="2"><b>Total {{ $rekap->count() }} karyawan</b></td>
                                <td data-judul="Hak"><b>{{ $rekap->sum('hak') }}</b></td>
                                <td data-judul="Terpakai"><b>{{ $rekap->sum('terpakai') }}</b></td>
                                <td data-judul="Menunggu"><b>{{ $rekap->sum('tertunda') }}</b></td>
                                <td data-judul="Sisa"><b>{{ $rekap->sum('sisa') }}</b> hari akan hangus</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @else

        <div class="dsb-kartu">
            {{-- ================== SARINGAN ==================
                 Petak, bukan kolom Bootstrap: dengan grid, isian memenuhi
                 seluruh lebar kartu berapa pun jumlahnya. Versi sebelumnya
                 memakai row/col dan menyisakan separuh kartu kosong di layar
                 lebar. Mengikuti .pt-saring milik Pesanan Toko. --}}
            <div class="dsb-kartu-isi">
                <div class="ct-saring-petak">
                    <div class="dsb-medan">
                        <label class="dsb-label" for="ct-cari">Cari</label>
                        <div class="dsb-cari">
                            <i class="bi bi-search"></i>
                            <input id="ct-cari" type="search" class="dsb-isian"
                                wire:model.live.debounce.400ms="cari" placeholder="Nama karyawan…">
                            @if ($cari !== '')
                                <button type="button" class="dsb-cari-hapus" wire:click="$set('cari', '')" title="Hapus pencarian">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="dsb-medan">
                        <label class="dsb-label" for="ct-jenis">Jenis</label>
                        <select id="ct-jenis" class="dsb-isian" wire:model.live="jenis">
                            <option value="">Semua jenis</option>
                            @foreach ($jenisSemua as $kunci => $a)
                                <option value="{{ $kunci }}" @selected($jenis === $kunci)>{{ $a['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="dsb-medan">
                        <label class="dsb-label" for="ct-dari">Bersinggungan sejak</label>
                        <input id="ct-dari" type="date" class="dsb-isian" wire:model.live="dari">
                    </div>

                    <div class="dsb-medan">
                        <label class="dsb-label" for="ct-sampai">sampai</label>
                        <input id="ct-sampai" type="date" class="dsb-isian" wire:model.live="sampai">
                    </div>
                </div>

                @if ($cari !== '' || $jenis !== '' || $dari !== '' || $sampai !== '' || $tahapSaring !== '')
                    <div class="ct-saring-kaki">
                        <span>Saringan sedang aktif.</span>
                        <button type="button" class="dsb-tombol is-lembut"
                            wire:click="$set('cari', ''); $set('jenis', ''); $set('dari', ''); $set('sampai', ''); $set('tahapSaring', '')">
                            <i class="bi bi-arrow-counterclockwise"></i><span>Hapus saringan</span>
                        </button>
                    </div>
                @endif
            </div>

            @if (count($terpilih) > 0)
                <div class="ct-massal">
                    <span><b>{{ count($terpilih) }} pengajuan</b> dipilih.</span>
                    <span class="ct-massal-aksi">
                        <input type="text" class="dsb-isian" style="min-width:240px"
                            wire:model.defer="catatanMassal" placeholder="Alasan — wajib bila menolak">
                        <button type="button" class="dsb-tombol is-aman" wire:click="setujuiTerpilih"
                            wire:loading.attr="disabled" wire:target="setujuiTerpilih,tolakTerpilih">
                            <i class="bi bi-check2-all"></i><span>Setujui semuanya</span>
                        </button>
                        <button type="button" class="dsb-tombol is-bahaya" wire:click="tolakTerpilih"
                            wire:loading.attr="disabled" wire:target="setujuiTerpilih,tolakTerpilih">
                            <i class="bi bi-x-lg"></i><span>Tolak semuanya</span>
                        </button>
                        <button type="button" class="dsb-tombol is-lembut" wire:click="$set('terpilih', [])">
                            <span>Batal pilih</span>
                        </button>
                    </span>
                    @error('catatanMassal') <span class="dsb-galat w-100">{{ $message }}</span> @enderror
                </div>
            @endif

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
                                {{-- Centang hanya untuk yang masih menunggu; baris
                                     yang sudah diputuskan tidak punya kotaknya. --}}
                                <th style="width:34px">
                                    @php $idMenunggu = $daftar->where('status', 'diajukan')->pluck('id')->all(); @endphp
                                    @if ($idMenunggu)
                                        <input type="checkbox" class="form-check-input"
                                            wire:click="pilihSemua({{ json_encode($idMenunggu) }})"
                                            @checked(count(array_diff($idMenunggu, $terpilih)) === 0)
                                            aria-label="Pilih semua yang menunggu di halaman ini">
                                    @endif
                                </th>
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
                                        @if ($p->status === 'diajukan')
                                            <input type="checkbox" class="form-check-input" value="{{ $p->id }}"
                                                wire:model.live="terpilih"
                                                aria-label="Pilih pengajuan {{ $p->user?->name }}">
                                        @endif
                                    </td>
                                    <td data-judul="Karyawan">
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
                                    <td data-judul="Jenis">
                                        {{ $p->jenis_label }}
                                        {{-- SEMUA lampiran, bukan satu. Satu pengajuan sakit
                                             wajar membawa surat dokter, resep, dan hasil lab —
                                             menampilkan satu tautan membuat admin memutuskan
                                             tanpa pernah tahu ada berkas lain. --}}
                                        @foreach ($p->daftarLampiran() as $l)
                                            <a class="dsb-tautan d-block"
                                                href="{{ $l['id'] ? route('admin.cuti.berkas', $l['id']) : route('admin.cuti.lampiran', $p) }}"
                                                target="_blank" rel="noopener">
                                                <i class="bi {{ $l['ikon'] }}"></i> {{ $l['nama'] }}
                                            </a>
                                        @endforeach
                                    </td>
                                    <td data-judul="Tanggal">
                                        {{ $p->rentang }}
                                        @if ($p->status === 'diajukan' && $p->tanggal_mulai)
                                            @php $sisaHari = (int) now()->startOfDay()->diffInDays($p->tanggal_mulai, false); @endphp
                                            {{-- Yang mulai besok dan yang mulai Maret sebelumnya
                                                 terlihat sama persis. --}}
                                            @if ($sisaHari < 0)
                                                <span class="ct-mendesak is-lewat"><i class="bi bi-clock-history"></i> sudah lewat</span>
                                            @elseif ($sisaHari <= 7)
                                                <span class="ct-mendesak">
                                                    <i class="bi bi-exclamation-circle"></i>
                                                    {{ $sisaHari === 0 ? 'mulai hari ini' : 'mulai '.$sisaHari.' hari lagi' }}
                                                </span>
                                            @endif
                                        @endif
                                    </td>
                                    <td data-judul="Hari">{{ $p->jumlah_hari }}</td>
                                    <td data-judul="Sisa cuti">
                                        @if ($saldo)
                                            <span class="ct-saldo {{ $saldo['sisa'] === 0 ? 'is-habis' : '' }}">
                                                <b>{{ $saldo['sisa'] }}</b>/{{ $saldo['hak'] }} hari
                                            </span>
                                        @else
                                            <span class="dsb-tabel-samar">—</span>
                                        @endif
                                    </td>
                                    <td data-judul="Alasan"><span class="ct-alasan">{{ $p->alasan }}</span></td>
                                    <td data-judul="Status">
                                        <span class="dsb-lencana {{ $p->status_warna }}">{{ $p->status_label }}</span>
                                        @if ($p->status === 'diajukan')
                                            <span class="dsb-label-ket d-block">{{ $p->menunggu_siapa }}</span>
                                        @endif
                                        @if ($p->diambil_alih)
                                            <span class="dsb-label-ket d-block">Tahap atasan diambil alih.</span>
                                        @endif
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
                                    <td class="text-end" data-judul="Keputusan">
                                        @if ($p->status === 'diajukan')
                                            @if ($pilih === $p->id)
                                                <span class="dsb-tabel-samar">Lihat kotak di bawah</span>
                                            @else
                                                <button type="button" class="dsb-tombol is-utama" wire:click="buka({{ $p->id }})">
                                                    <i class="bi bi-check2-square"></i><span>Putuskan</span>
                                                </button>
                                            @endif
                                        @elseif ($pilih === $p->id)
                                            <span class="dsb-tabel-samar">Lihat kotak di bawah</span>
                                        @else
                                            {{-- Rencana berubah. Sebelum ada ini, satu-satunya
                                                 jalan memperbaikinya menyentuh database. --}}
                                            <button type="button" class="dsb-tombol is-lembut" wire:click="buka({{ $p->id }})">
                                                <i class="bi bi-arrow-counterclockwise"></i><span>Cabut</span>
                                            </button>
                                        @endif
                                    </td>
                                </tr>

                                {{-- Petak keputusan dibuka DI BAWAH barisnya, bukan sebagai
                                     jendela mengambang: admin perlu membaca alasan dan sisa
                                     saldo di baris itu sambil menulis catatannya. --}}
                                @if ($pilih === $p->id)
                                    <tr wire:key="putus-{{ $p->id }}">
                                        <td colspan="9">
                                            <div class="ct-putus">
                                                <p class="ct-putus-judul">
                                                    @if ($p->status === 'diajukan')
                                                        Keputusan untuk
                                                    @else
                                                        Cabut keputusan —
                                                    @endif
                                                    {{ $p->user?->name }} — {{ $p->jenis_label }}, {{ $p->rentang }}
                                                    ({{ $p->jumlah_hari }} hari)
                                                </p>

                                                {{-- Siapa lagi yang libur di tanggal ini.
                                                     Tanpa ini admin menyetujui satu per satu tanpa
                                                     pernah tahu tiga orang satu bagian sudah libur
                                                     di hari yang sama — dan baru ketahuan hari H. --}}
                                                @if ($bentrok->isNotEmpty())
                                                    <div class="ct-bentrok">
                                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                                        <span>
                                                            <b>{{ $bentrok->count() }} orang lain</b> juga libur di tanggal yang bersinggungan:
                                                            @foreach ($bentrok as $b)
                                                                <span class="ct-bentrok-orang">
                                                                    {{ $b->user?->name }}
                                                                    <small>{{ $b->jenis_label }}, {{ $b->rentang }}{{ $b->status === 'diajukan' ? ' — masih menunggu' : '' }}</small>
                                                                </span>
                                                            @endforeach
                                                        </span>
                                                    </div>
                                                @endif

                                                @if ($p->status === 'diajukan')
                                                    {{-- Setujui SAMBIL menggeser tanggal.
                                                         Tanpa ini admin hanya punya dua pilihan kasar:
                                                         tolak seluruhnya, atau setujui tanggal yang
                                                         sebenarnya tidak ia setujui. --}}
                                                    <div class="row g-2 mb-2">
                                                        <div class="col-6 col-md-3">
                                                            <label class="dsb-label" for="ctGeserMulai{{ $p->id }}">Mulai</label>
                                                            <input id="ctGeserMulai{{ $p->id }}" type="date" class="dsb-isian"
                                                                wire:model="geserMulai">
                                                        </div>
                                                        <div class="col-6 col-md-3">
                                                            <label class="dsb-label" for="ctGeserSelesai{{ $p->id }}">Selesai</label>
                                                            <input id="ctGeserSelesai{{ $p->id }}" type="date" class="dsb-isian"
                                                                wire:model="geserSelesai">
                                                        </div>
                                                        <div class="col-12 col-md-6 d-flex align-items-end">
                                                            <span class="dsb-label-ket">
                                                                Ubah tanggal di sini untuk menyetujui dengan pergeseran.
                                                                Karyawan ikut diberi tahu tanggal barunya.
                                                            </span>
                                                        </div>
                                                    </div>
                                                    @error('geserMulai') <span class="dsb-galat">{{ $message }}</span> @enderror
                                                @endif

                                                <label class="dsb-label" for="ctCatatan{{ $p->id }}">
                                                    Catatan <span class="dsb-label-ket">(wajib bila menolak)</span>
                                                </label>
                                                <textarea id="ctCatatan{{ $p->id }}" rows="2" class="dsb-isian"
                                                    wire:model.defer="catatan"
                                                    placeholder="Mis. digeser karena bentrok jadwal proyek, atau surat dokternya belum terbaca."></textarea>
                                                @error('catatan') <span class="dsb-galat">{{ $message }}</span> @enderror

                                                @if ($p->butuhAtasanDulu())
                                                    {{-- Jenjangnya tidak boleh dilompati diam-diam:
                                                         atasan tidak akan pernah tahu anak buahnya
                                                         cuti, dan tidak ada jejak bahwa pendapatnya
                                                         dilewati. Mengambil alih menuntut alasan. --}}
                                                    <div class="ct-bentrok">
                                                        <i class="bi bi-hourglass-split"></i>
                                                        <span>
                                                            Masih menunggu <b>{{ $p->atasan?->name ?? 'atasan' }}</b>.
                                                            Bila tidak kunjung diputuskan, Anda bisa mengambil alih —
                                                            alasannya wajib dan tercatat di riwayat.
                                                        </span>
                                                    </div>
                                                @endif

                                                <div class="ct-putus-aksi">
                                                    @if ($p->butuhAtasanDulu())
                                                        <button type="button" class="dsb-tombol is-awas" wire:click="ambilAlih({{ $p->id }})"
                                                            wire:loading.attr="disabled" wire:target="ambilAlih">
                                                            <i class="bi bi-box-arrow-in-right"></i><span>Ambil alih tahap atasan</span>
                                                        </button>
                                                    @elseif ($p->status === 'diajukan')
                                                        <button type="button" class="dsb-tombol is-aman" wire:click="setujui({{ $p->id }})"
                                                            wire:loading.attr="disabled" wire:target="setujui,tolak">
                                                            <i class="bi bi-check2"></i><span>Setujui</span>
                                                        </button>
                                                        <button type="button" class="dsb-tombol is-bahaya" wire:click="tolak({{ $p->id }})"
                                                            wire:loading.attr="disabled" wire:target="setujui,tolak">
                                                            <i class="bi bi-x-lg"></i><span>Tolak</span>
                                                        </button>
                                                    @else
                                                        <button type="button" class="dsb-tombol is-awas" wire:click="cabutKeputusan({{ $p->id }})"
                                                            wire:loading.attr="disabled" wire:target="cabutKeputusan">
                                                            <i class="bi bi-arrow-counterclockwise"></i><span>Cabut keputusan</span>
                                                        </button>
                                                    @endif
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
        @endif
    </div>
</div>
