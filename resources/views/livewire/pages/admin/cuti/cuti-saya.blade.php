@section('title')
Cuti &amp; Izin Saya || lemon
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
                <h1 class="dsb-salam">Cuti &amp; Izin Saya</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block"><i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    <span class="d-block">Ajukan cuti atau izin, dan pantau sendiri keputusannya — tanpa perlu bertanya lewat WhatsApp.</span>
                </p>
            </div>
            <div class="dsb-hero-aksi">
                <button type="button" class="dsb-tombol is-utama" wire:click="bukaFormulir">
                    <i class="bi bi-plus-lg"></i><span>Ajukan Cuti / Izin</span>
                </button>
            </div>
        </header>

        {{-- ================== SALDO ==================
             Empat angka, bukan satu. "Sisa" saja menyembunyikan sebabnya: orang
             yang sisanya 3 tidak tahu apakah 9 hari sudah terpakai atau 9 hari
             masih menunggu keputusan — dua keadaan yang menuntut tindakan
             berbeda sama sekali. --}}
        <div class="dsb-rak ct-saldo-rak">
            <div class="dsb-stat k-3">
                <span class="dsb-stat-label">Hak {{ $saldo['tahun'] }}</span>
                <span class="dsb-stat-nilai">{{ $saldo['hak'] }}<span class="dsb-stat-satuan">hari</span></span>
                <span class="dsb-stat-ket">Cuti tahunan</span>
            </div>
            <div class="dsb-stat k-3">
                <span class="dsb-stat-label">Sudah dipakai</span>
                <span class="dsb-stat-nilai">{{ $saldo['terpakai'] }}<span class="dsb-stat-satuan">hari</span></span>
                <span class="dsb-stat-ket">Sudah disetujui</span>
            </div>
            <div class="dsb-stat k-3">
                <span class="dsb-stat-label">Menunggu</span>
                <span class="dsb-stat-nilai">{{ $saldo['tertunda'] }}<span class="dsb-stat-satuan">hari</span></span>
                <span class="dsb-stat-ket">Belum diputuskan, tapi sudah ditahan</span>
            </div>
            <div class="dsb-stat k-3">
                <span class="dsb-stat-label">Sisa</span>
                <span class="dsb-stat-nilai">{{ $saldo['sisa'] }}<span class="dsb-stat-satuan">hari</span></span>
                <span class="dsb-stat-ket">Bisa diajukan sekarang</span>
            </div>
        </div>

        {{-- Tab tim hanya muncul bagi yang MEMANG atasan seseorang.
             Menampilkannya untuk semua orang berarti tiap karyawan melihat
             tab kosong yang tidak pernah ada isinya. --}}
        @if ($jumlahTim > 0 || $tab === 'tim')
            {{-- Kartu tab berangka, sama dengan Pesanan Toko: angkanya membuat
                 tumpukan yang menunggu keputusan menonjol tanpa harus diklik. --}}
            <div class="dsb-rak dsb-bagian">
                <div class="k-12">
                    <div class="pt-grup-deret" style="--grup-kolom: minmax(0, 1fr)">
                        <nav class="pt-grup" aria-label="Pilih tampilan">
                            <div class="pt-grup-kepala">
                                <span class="pt-grup-judul">Tampilan</span>
                                <span class="pt-grup-ket">Pengajuan sendiri atau keputusan untuk tim</span>
                            </div>
                            <div class="pt-kartu-deret" style="--n: 2">
                                <button type="button" style="--c: #7c3aed"
                                    class="pt-kartu-tab {{ $tab === 'saya' ? 'is-aktif' : '' }}"
                                    wire:click="$set('tab', 'saya')" aria-pressed="{{ $tab === 'saya' ? 'true' : 'false' }}">
                                    <span class="pt-kartu-ikon"><i class="bi bi-person-fill"></i></span>
                                    <span class="pt-kartu-teks">
                                        <span class="pt-kartu-angka">{{ $daftar->total() }}</span>
                                        <span class="pt-kartu-label">Pengajuan Saya</span>
                                    </span>
                                </button>
                                <button type="button" style="--c: #d97706"
                                    class="pt-kartu-tab {{ $tab === 'tim' ? 'is-aktif' : '' }} {{ $jumlahTim === 0 ? 'is-nol' : '' }}"
                                    wire:click="$set('tab', 'tim')" aria-pressed="{{ $tab === 'tim' ? 'true' : 'false' }}">
                                    <span class="pt-kartu-ikon"><i class="bi bi-people-fill"></i></span>
                                    <span class="pt-kartu-teks">
                                        <span class="pt-kartu-angka">{{ $jumlahTim }}</span>
                                        <span class="pt-kartu-label">Persetujuan Tim</span>
                                    </span>
                                </button>
                            </div>
                        </nav>
                    </div>
                </div>
            </div>
        @endif

        @if ($tab === 'tim')
            {{-- ================== PERSETUJUAN TIM ==================
                 Atasan langsung memutuskan dari sini. Tidak butuh izin khusus:
                 yang menjadikannya atasan adalah data karyawan, bukan peran. --}}
            <div class="dsb-kartu">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <h2 class="dsb-kartu-judul">Menunggu Persetujuan Anda</h2>
                        <p class="dsb-kartu-sub">
                            Sebagai atasan langsung. Setelah Anda setujui, pengajuannya lanjut ke HR.
                        </p>
                    </div>
                </div>

                @if ($daftarTim->isEmpty())
                    <div class="dsb-kosong">
                        <span class="dsb-kosong-ikon"><i class="bi bi-check2-all"></i></span>
                        <p class="dsb-kosong-judul">Tidak ada yang menunggu</p>
                        <p class="dsb-kosong-ket">Pengajuan cuti anggota tim Anda akan muncul di sini.</p>
                    </div>
                @else
                    <div class="dsb-tabel-bungkus">
                        <table class="dsb-tabel">
                            <thead>
                                <tr>
                                    <th>Anggota tim</th>
                                    <th>Jenis</th>
                                    <th>Tanggal</th>
                                    <th>Hari</th>
                                    <th>Pengganti</th>
                                    <th>Alasan</th>
                                    <th class="text-end">Keputusan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daftarTim as $t)
                                    <tr wire:key="tim-{{ $t->id }}">
                                        <td data-judul="Anggota tim">
                                            <b>{{ $t->user?->name }}</b>
                                            <span class="dsb-label-ket d-block">{{ $t->user?->detail?->jabatan ?? '—' }}</span>
                                        </td>
                                        <td data-judul="Jenis">{{ $t->jenis_label }}</td>
                                        <td data-judul="Tanggal">{{ $t->rentang }}</td>
                                        <td data-judul="Hari">{{ $t->jumlah_hari }}</td>
                                        <td data-judul="Pengganti">
                                            {{-- Siapa yang mengambil alih pekerjaannya.
                                                 Ini yang paling menentukan keputusan atasan. --}}
                                            {{ $t->pengganti?->name ?? '—' }}
                                        </td>
                                        <td data-judul="Alasan"><span class="ct-alasan">{{ $t->alasan }}</span></td>
                                        <td class="text-end" data-judul="Keputusan">
                                            @if ($pilihTim === $t->id)
                                                <span class="dsb-tabel-samar">Lihat kotak di bawah</span>
                                            @else
                                                <button type="button" class="dsb-tombol is-utama" wire:click="bukaTim({{ $t->id }})">
                                                    <i class="bi bi-check2-square"></i><span>Putuskan</span>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>

                                    @if ($pilihTim === $t->id)
                                        <tr wire:key="putustim-{{ $t->id }}">
                                            <td colspan="7">
                                                <div class="ct-putus">
                                                    <p class="ct-putus-judul">
                                                        {{ $t->user?->name }} — {{ $t->jenis_label }}, {{ $t->rentang }}
                                                    </p>
                                                    <label class="dsb-label" for="ctTim{{ $t->id }}">
                                                        Catatan <span class="dsb-label-ket">(wajib bila menolak)</span>
                                                    </label>
                                                    <textarea id="ctTim{{ $t->id }}" rows="2" class="dsb-isian"
                                                        wire:model.defer="catatanTim"
                                                        placeholder="Mis. silakan, pekerjaan sudah dititipkan."></textarea>
                                                    @error('catatanTim') <span class="dsb-galat">{{ $message }}</span> @enderror

                                                    <div class="ct-putus-aksi">
                                                        <button type="button" class="dsb-tombol is-aman" wire:click="setujuiTim({{ $t->id }})"
                                                            wire:loading.attr="disabled" wire:target="setujuiTim,tolakTim">
                                                            <i class="bi bi-check2"></i><span>Setujui &amp; teruskan ke HR</span>
                                                        </button>
                                                        <button type="button" class="dsb-tombol is-bahaya" wire:click="tolakTim({{ $t->id }})"
                                                            wire:loading.attr="disabled" wire:target="setujuiTim,tolakTim">
                                                            <i class="bi bi-x-lg"></i><span>Tolak</span>
                                                        </button>
                                                        <button type="button" class="dsb-tombol is-lembut" wire:click="tutupTim">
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
                @endif
            </div>
        @else

        {{-- Pengingat hangus — hanya muncul kalau memang ada yang akan hilang.
             Menampilkannya sepanjang tahun membuatnya diabaikan justru pada
             bulan ia paling penting. --}}
        @if ($ingatHangus)
            <div class="ct-aturan ct-aturan-ingat" role="status">
                <i class="bi bi-hourglass-bottom"></i>
                <span class="ct-aturan-teks">
                    Sisa cuti Anda <b>{{ $saldo['sisa'] }} hari</b> dan akan
                    <b>hangus pada 31 Desember {{ $saldo['tahun'] }}</b>.
                    Sisa yang tidak terpakai tidak dibawa ke tahun berikutnya.
                </span>
            </div>
        @endif

        {{-- Belum genap setahun: disebutkan TANGGALNYA, bukan cuma "belum bisa".
             Tanpa tanggal, satu-satunya cara tahu adalah bertanya ke admin. --}}
        @unless ($saldo['berhak'])
            <div class="ct-aturan" role="status">
                <i class="bi bi-hourglass-split"></i>
                <span class="ct-aturan-teks">
                    <b>Cuti tahunan belum bisa dipakai.</b> Hak 12 hari baru terbit setelah masa kerja genap 1 tahun
                    @if ($saldo['tanggal_berhak'])
                        — yaitu mulai <b>{{ $saldo['tanggal_berhak']->locale('id')->translatedFormat('j F Y') }}</b>.
                    @else
                        . Tanggal bergabung Anda belum diisi di data karyawan; hubungi admin.
                    @endif
                    Izin seperti sakit, menikah, atau duka <b>tetap bisa</b> diajukan sekarang.
                </span>
            </div>
        @endunless

        {{-- ================== BORANG ================== --}}
        @if ($bukaForm)
            <div class="dsb-kartu mt-3">
                <div class="dsb-kartu-kepala">
                    <div class="dsb-kartu-kepala-kiri">
                        <h2 class="dsb-kartu-judul">{{ $ubahId ? 'Ubah Pengajuan' : 'Ajukan Cuti / Izin' }}</h2>
                        <p class="dsb-kartu-sub">
                            {{ $ubahId
                                ? 'Perubahan hanya bisa dilakukan selama pengajuan belum diputuskan.'
                                : 'Semua pengajuan menunggu persetujuan admin.' }}
                        </p>
                    </div>
                    <button type="button" class="dsb-tombol is-lembut" wire:click="tutupFormulir">
                        <i class="bi bi-x-lg"></i><span>Tutup</span>
                    </button>
                </div>

                <div class="dsb-kartu-isi">
                    <form wire:submit.prevent="ajukan">
                        <div class="row g-3">
                            <div class="col-12 col-lg-6">
                                <label class="dsb-label" for="ctJenis">Jenis <span class="text-danger">*</span></label>
                                <select id="ctJenis" class="dsb-isian" wire:model.live="jenis">
                                    <optgroup label="Cuti">
                                        @foreach ($kelompok['cuti'] as $kunci => $a)
                                            <option value="{{ $kunci }}" @selected($jenis === $kunci)>{{ $a['label'] }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Izin">
                                        @foreach ($kelompok['izin'] as $kunci => $a)
                                            <option value="{{ $kunci }}" @selected($jenis === $kunci)>{{ $a['label'] }}</option>
                                        @endforeach
                                    </optgroup>
                                </select>
                                @error('jenis') <span class="dsb-galat">{{ $message }}</span> @enderror

                                {{-- Aturan jenis terpilih ditampilkan SEBELUM dikirim.
                                     Menampilkannya hanya sebagai pesan galat sesudah
                                     ditolak memaksa orang menebak dulu. --}}
                                @if ($aturanTerpilih)
                                    <div class="ct-aturan">
                                        <i class="bi bi-info-circle"></i>
                                        <span class="ct-aturan-teks">
                                            {{ $aturanTerpilih['catatan'] }}
                                            @if (! \App\Support\Cuti\JenisCuti::upahBertingkat($jenis))
                                                {{ $teksUpah }}
                                            @endif
                                            @if ($aturanTerpilih['lampiran'])
                                                <b>Wajib melampirkan surat.</b>
                                            @endif
                                        </span>
                                    </div>
                                @endif
                            </div>

                            <div class="col-6 col-lg-3">
                                <label class="dsb-label" for="ctMulai">Mulai <span class="text-danger">*</span></label>
                                <input id="ctMulai" type="date" class="dsb-isian" wire:model.live="tanggal_mulai">
                                @error('tanggal_mulai') <span class="dsb-galat">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-6 col-lg-3">
                                <label class="dsb-label" for="ctSelesai">Selesai <span class="text-danger">*</span></label>
                                <input id="ctSelesai" type="date" class="dsb-isian" wire:model.live="tanggal_selesai">
                                @error('tanggal_selesai') <span class="dsb-galat">{{ $message }}</span> @enderror
                                {{-- Jumlah hari versi SISTEM, dihitung hidup.
                                     Untuk jenis bersatuan hari kerja, akhir pekan tidak
                                     dihitung — dan selisih itu baru terasa kalau baru
                                     kelihatan setelah saldo terpotong. --}}
                                @if ($perkiraanHari > 0)
                                    <span class="dsb-label-ket">
                                        Dihitung <b>{{ $perkiraanHari }} hari</b>
                                        {{ ($aturanTerpilih['satuan'] ?? 'kerja') === 'kerja' ? 'kerja (Sabtu & Minggu tidak dihitung)' : 'kalender' }}
                                    </span>
                                @endif
                                {{-- JUMLAHNYA saja, bukan namanya: karyawan tidak perlu
                                     tahu siapa dan cuti apa, tapi perlu tahu tanggal itu
                                     padat sebelum terlanjur memesan tiket. --}}
                                @if ($bentrokOrang > 0)
                                    <span class="dsb-label-ket ct-padat">
                                        <i class="bi bi-people-fill"></i>
                                        <b>{{ $bentrokOrang }} orang lain</b> juga libur di tanggal ini
                                    </span>
                                @endif
                            </div>

                            <div class="col-12">
                                <label class="dsb-label" for="ctAlasan">Alasan <span class="text-danger">*</span></label>
                                <textarea id="ctAlasan" rows="3" class="dsb-isian" wire:model.defer="alasan"
                                    placeholder="Tuliskan keperluannya secukupnya — ini yang dibaca admin saat memutuskan."></textarea>
                                @error('alasan') <span class="dsb-galat">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-12 col-lg-6">
                                <label class="dsb-label" for="ctPengganti">
                                    Pengganti selama cuti <span class="dsb-label-ket">(opsional)</span>
                                </label>
                                <select id="ctPengganti" class="dsb-isian" wire:model="pengganti_id">
                                    <option value="">— tidak ada —</option>
                                    @foreach ($rekan as $r)
                                        <option value="{{ $r->id }}" @selected((string) $pengganti_id === (string) $r->id)>{{ $r->name }}</option>
                                    @endforeach
                                </select>
                                {{-- Ini yang paling menentukan keputusan atasan:
                                     bukan apakah jatahnya cukup, melainkan apakah
                                     pekerjaannya ada yang pegang. --}}
                                <span class="dsb-label-ket">Siapa yang mengambil alih pekerjaan Anda. Atasan melihat ini saat memutuskan.</span>
                                @error('pengganti_id') <span class="dsb-galat">{{ $message }}</span> @enderror
                            </div>

                            @if ($jenis === 'sakit' && $sakitSebelumnya->isNotEmpty())
                                <div class="col-12 col-lg-6">
                                    <label class="dsb-label" for="ctLanjutan">
                                        Sambungan dari <span class="dsb-label-ket">(opsional)</span>
                                    </label>
                                    <select id="ctLanjutan" class="dsb-isian" wire:model="lanjutan_dari_id">
                                        <option value="">— sakit baru, bukan sambungan —</option>
                                        @foreach ($sakitSebelumnya as $sb)
                                            <option value="{{ $sb->id }}" @selected((string) $lanjutan_dari_id === (string) $sb->id)>
                                                {{ $sb->rentang }} ({{ $sb->jumlah_hari }} hari)
                                            </option>
                                        @endforeach
                                    </select>
                                    {{-- Sakit panjang yang diajukan per bulan akan selalu
                                         terbaca "bulan ke-1" dan dibayar 100% selamanya.
                                         Disambungkan supaya tahap upahnya benar. --}}
                                    <span class="dsb-label-ket">Pilih bila ini kelanjutan sakit yang sama, supaya tahap upahnya dihitung benar.</span>
                                    @error('lanjutan_dari_id') <span class="dsb-galat">{{ $message }}</span> @enderror
                                </div>
                            @endif

                            <div class="col-12">
                                <label class="dsb-label" for="ctLampiran">
                                    Lampiran
                                    @if ($aturanTerpilih && $aturanTerpilih['lampiran'])
                                        <span class="text-danger">*</span>
                                    @else
                                        <span class="dsb-label-ket">(opsional)</span>
                                    @endif
                                </label>
                                <input id="ctLampiran" type="file" class="dsb-isian" wire:model="lampiran"
                                    accept=".pdf,.jpg,.jpeg,.png">
                                <span class="dsb-label-ket">
                                    PDF / JPG / PNG, maksimal 2 MB.
                                    @if ($ubahId)
                                        Kosongkan untuk mempertahankan lampiran yang sudah dikirim.
                                    @endif
                                </span>
                                @error('lampiran') <span class="dsb-galat">{{ $message }}</span> @enderror

                                {{-- Unggahan Livewire berjalan di latar: tanpa penanda ini,
                                     orang yang menekan Kirim beberapa detik setelah memilih
                                     berkas mengirim borang TANPA lampirannya. --}}
                                <span class="dsb-memuat" wire:loading.flex wire:target="lampiran">
                                    <span class="dsb-putar is-kecil"></span> Mengunggah berkas…
                                </span>
                            </div>
                        </div>

                        <div class="dsb-jendela-aksi mt-3">
                            <button type="button" class="dsb-tombol is-lembut" wire:click="tutupFormulir">Batal</button>
                            {{-- 'lampiran' ikut disebut: menyebut 'ajukan' saja baru
                                 mematikan tombol SESUDAH dikirim, yang sudah terlambat. --}}
                            <button type="submit" class="dsb-tombol is-utama"
                                wire:loading.attr="disabled" wire:target="ajukan,lampiran">
                                <span wire:loading.remove.inline-flex wire:target="ajukan">
                                    <i class="bi bi-send"></i> {{ $ubahId ? 'Simpan Perubahan' : 'Kirim Pengajuan' }}
                                </span>
                                <span wire:loading.inline-flex wire:target="ajukan"><span class="dsb-putar is-kecil"></span> Mengirim…</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- ================== RIWAYAT ================== --}}
        <div class="dsb-kartu mt-3">
            <div class="dsb-kartu-kepala">
                <div class="dsb-kartu-kepala-kiri">
                    <h2 class="dsb-kartu-judul">Pengajuan Saya</h2>
                    <p class="dsb-kartu-sub">Terbaru di atas.</p>
                </div>
            </div>

            @if ($daftar->isEmpty())
                <div class="dsb-kosong">
                    <span class="dsb-kosong-ikon"><i class="bi bi-calendar-check"></i></span>
                    <p class="dsb-kosong-judul">Belum ada pengajuan</p>
                    <p class="dsb-kosong-ket">Pengajuan cuti atau izin Anda akan muncul di sini beserta keputusannya.</p>
                </div>
            @else
                <div class="dsb-tabel-bungkus">
                    <table class="dsb-tabel">
                        <thead>
                            <tr>
                                <th>Jenis</th>
                                <th>Tanggal</th>
                                <th>Hari</th>
                                <th>Alasan</th>
                                <th>Status</th>
                                <th>Menunggu</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftar as $p)
                                <tr wire:key="cuti-{{ $p->id }}">
                                    <td data-judul="Jenis">
                                        <b>{{ $p->jenis_label }}</b>
                                        @if ($p->lampiran_path)
                                            <a href="{{ route('admin.cuti.lampiran', $p) }}" target="_blank" rel="noopener"
                                                class="dsb-tautan d-block">
                                                <i class="bi bi-paperclip"></i> Lampiran
                                            </a>
                                        @endif
                                    </td>
                                    <td data-judul="Tanggal">{{ $p->rentang }}</td>
                                    <td data-judul="Hari">{{ $p->jumlah_hari }}</td>
                                    <td data-judul="Alasan">
                                        <span class="ct-alasan">{{ $p->alasan }}</span>
                                        @if ($p->catatan_admin)
                                            <span class="ct-alasan mt-1">
                                                <b>Catatan admin:</b> {{ $p->catatan_admin }}
                                            </span>
                                        @endif
                                    </td>
                                    <td data-judul="Status">
                                        <span class="dsb-lencana {{ $p->status_warna }}">{{ $p->status_label }}</span>
                                        @if ($p->pengganti)
                                            <span class="dsb-label-ket d-block">Pengganti: {{ $p->pengganti->name }}</span>
                                        @endif
                                    </td>
                                    <td data-judul="Menunggu">
                                        {{-- "Menunggu persetujuan" saja tidak menjawab
                                             pertanyaan sebenarnya: menunggu SIAPA. --}}
                                        <span class="dsb-label-ket">{{ $p->menunggu_siapa }}</span>
                                        @if ($p->jejak->isNotEmpty())
                                            <details class="ct-jejak">
                                                <summary>Riwayat ({{ $p->jejak->count() }})</summary>
                                                <ul>
                                                    @foreach ($p->jejak as $j)
                                                        <li>
                                                            <b>{{ $j->jenis_label }}</b>
                                                            — {{ $j->nama_penulis ?? 'Sistem' }},
                                                            {{ $j->created_at?->locale('id')->translatedFormat('j M Y H:i') }}
                                                            @if ($j->isi)<span class="d-block">{{ $j->isi }}</span>@endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                    </td>
                                    <td class="text-end" data-judul="Aksi">
                                        @if ($p->bisaDibatalkan())
                                            <button type="button" class="dsb-tombol is-lembut" wire:click="bukaUbah({{ $p->id }})">
                                                <i class="bi bi-pencil"></i><span>Ubah</span>
                                            </button>
                                            <button type="button" class="dsb-tombol is-bahaya pcek-konfirmasi"
                                                data-action="batalkan" data-arg="{{ $p->id }}"
                                                data-title="Batalkan pengajuan?"
                                                data-text="Pengajuan {{ $p->jenis_label }} {{ $p->rentang }} akan dibatalkan dan jatah harinya kembali."
                                                data-confirm="Ya, batalkan">
                                                <i class="bi bi-x-circle"></i><span>Batalkan</span>
                                            </button>
                                        @else
                                            <span class="dsb-tabel-samar">—</span>
                                        @endif
                                    </td>
                                </tr>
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
