@section('title')
Titipan Saldo || lemon
@stop

<div>
    @include('livewire.pages.admin.orcha.partials.gaya')

    <div class="container-fluid">
        @include('livewire.pages.admin.orcha.partials.tab-uang-kembali')

        @include('livewire.pages.admin.orcha.partials.kepala', [
            'judul' => 'Titipan Saldo',
            'keterangan' => 'Uang pelanggan yang sudah di kas kami tetapi belum terpakai.',
        ])

        {{-- Pita gagal-ambil, bukan daftar kosong.

             Tanpa ini, layar yang datanya gagal diambil tampil sama persis
             dengan layar yang titipannya memang tidak ada — dan "Belum ada
             titipan" di atas tabel yang sebenarnya penuh adalah kesimpulan
             yang jauh lebih mahal daripada API yang sedang tidak menyahut. --}}
        @if ($galat)
            <div class="alert alert-warning border-0 rounded-4">
                <i class="bi bi-exclamation-triangle me-1"></i> {{ $galat }}
            </div>
        @endif

        {{-- Keterangan pembuka, bukan hiasan.

             Dua pertanyaan pasti muncul di layar ini, dan keduanya soal uang:
             dari mana titipannya datang, dan di mana memakainya. Yang kedua
             paling penting — tombol memakainya TIDAK ada di sini, dan admin
             yang mencarinya di layar ini akan menyimpulkan fiturnya belum
             jadi. --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-3 p-lg-4">
                <div class="orcha-bagian-kepala mb-0">
                    <div class="orcha-bagian-nomor"><i class="bi bi-info-circle"></i></div>
                    <div>
                        <div class="orcha-bagian-judul">Memakainya di layar pesanan, bukan di sini</div>
                        <div class="orcha-bagian-sub">
                            Titipan dipakai dari <strong>detail pendaftaran</strong> yang mau dibayar —
                            tombol <em>“Pakai titipan”</em> di kartu uangnya. Di sana titipan pemesan
                            sudah dicocokkan sendiri lewat nomor WhatsApp-nya.
                            <br>
                            Sebagian titipan masuk sendiri (kelebihan bayar saat rombongan pindah
                            paket). Sisanya dicatat tangan di sini: peserta berkurang setelah DP
                            masuk, pembatalan yang dananya disimpan, atau transfer yang nominalnya
                            dilebihkan pelanggan.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Satu angka untuk seluruh tabel, dihitung di luar paginasi.

             Yang ditanyakan saat layar ini dibuka adalah "berapa uang pelanggan
             yang masih kami pegang" — dan angka itu adalah kewajiban, bukan
             pendapatan. Ringkasan yang ikut halaman terbaca sebagai total, lalu
             halaman kedua membantahnya. --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 p-lg-4">
                        <div class="text-muted small text-uppercase fw-semibold">Masih kami pegang</div>
                        <div class="fw-bold fs-4 text-danger-emphasis">
                            {{ $ringkasan['tersedia_teks'] ?? 'Rp 0' }}
                        </div>
                        <div class="text-muted small">Kewajiban, bukan pendapatan.</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 p-lg-4">
                        <div class="text-muted small text-uppercase fw-semibold">Baris titipan</div>
                        <div class="fw-bold fs-4">{{ $ringkasan['tersedia_jumlah'] ?? 0 }}</div>
                        <div class="text-muted small">Yang belum terpakai.</div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-3 p-lg-4">
                        <div class="text-muted small text-uppercase fw-semibold">Orangnya</div>
                        <div class="fw-bold fs-4">{{ $ringkasan['orang'] ?? 0 }}</div>
                        <div class="text-muted small">Pelanggan yang punya titipan.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-3 p-lg-4">
                <div class="row g-3 align-items-center">
                    <div class="col-12 col-lg-6">
                        @include('livewire.pages.admin.orcha.partials.cari', ['petunjuk' => 'Cari nama, nomor WhatsApp, atau kode pesanan...'])
                    </div>

                    <div class="col-12 col-sm-8 col-lg-4">
                        <select wire:model.live="keadaan" class="form-select" aria-label="Keadaan titipan">
                            {{-- @selected pada tiap option, bukan hanya wire:model.

                                 Livewire menyelaraskan nilai terpilih lewat skripnya
                                 SETELAH halaman hidup; tanpa penanda di markahnya,
                                 kotak ini tergambar menunjuk pilihan pertama padahal
                                 keadaannya lain — dan yang membacanya percaya pada
                                 gambarnya. Dijaga SelectCariOrchaTest. --}}
                            <option value="tersedia" @selected($keadaan === 'tersedia')>Masih bisa dipakai</option>
                            <option value="terpakai" @selected($keadaan === 'terpakai')>Sudah terpakai</option>
                            <option value="semua" @selected($keadaan === 'semua')>Semuanya</option>
                        </select>
                    </div>

                    <div class="col-12 col-sm-4 col-lg-2">
                        <button type="button" class="orcha-btn orcha-btn-utama w-100" style="height:38px"
                            wire:click="bukaTambah">
                            <i class="bi bi-plus-lg"></i> Catat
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
                                <th>PELANGGAN</th>
                                <th>NOMINAL</th>
                                <th>ASALNYA</th>
                                <th>KEADAAN</th>
                                <th class="text-end">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $baris)
                                <tr wire:key="saldo-{{ $baris['id'] }}">
                                    <td>
                                        <div class="fw-bold">{{ $baris['nama'] ?: 'Tanpa nama' }}</div>
                                        <div class="text-muted small">{{ $baris['whatsapp'] }}</div>
                                    </td>

                                    <td>
                                        <div class="fw-bold">{{ $baris['nominal_teks'] }}</div>
                                        @if ($baris['dicatat_oleh'])
                                            <div class="text-muted small">oleh {{ $baris['dicatat_oleh'] }}</div>
                                        @endif
                                    </td>

                                    <td>
                                        {{-- Kode asalnya ditautkan ke daftar pendaftaran yang
                                             sudah tersaring. Titipan yang dipersoalkan selalu
                                             berujung pada "pesanan mana itu?", dan menyalin
                                             kodenya ke kotak cari di layar lain adalah langkah
                                             yang tidak perlu ada. --}}
                                        <a href="{{ route('admin.orcha.pendaftaran', ['cari' => $baris['asal_kode']]) }}"
                                            class="fw-semibold text-decoration-none">
                                            {{ $baris['asal_kode'] }}
                                        </a>
                                        <div class="text-muted small">{{ $baris['alasan'] ?: '—' }}</div>
                                    </td>

                                    <td>
                                        @if ($baris['terpakai'])
                                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">
                                                Terpakai
                                            </span>
                                            <div class="text-muted small mt-1">
                                                di {{ $baris['terpakai_kode'] ?: '—' }}
                                                @if ($baris['terpakai_pada'])
                                                    ·
                                                    {{ \Carbon\Carbon::parse($baris['terpakai_pada'])->locale('id')->translatedFormat('j M Y') }}
                                                @endif
                                            </div>
                                        @else
                                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis">
                                                Bisa dipakai
                                            </span>
                                            <div class="text-muted small mt-1">
                                                sejak
                                                {{ $baris['dibuat_pada']
                                                    ? \Carbon\Carbon::parse($baris['dibuat_pada'])->locale('id')->translatedFormat('j M Y')
                                                    : '—' }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="text-end">
                                        @if ($baris['terpakai'])
                                            {{-- Tidak ada tombol hapus, dan itu disengaja: titipan
                                                 yang sudah jadi pembayaran punya baris pembayaran
                                                 yang mengacu kepadanya. Yang perlu dibetulkan ada
                                                 di pesanan yang memakainya. --}}
                                            <span class="text-muted small">—</span>
                                        @else
                                            {{-- Konfirmasi memakai bentuk yang sama dengan halaman
                                                 Orcha lain (.pcek-konfirmasi): dua bentuk dialog
                                                 untuk tindakan yang sama berbahayanya membuat
                                                 keduanya berhenti dibaca. Judulnya menyebut APA
                                                 yang dihapus dan berapa nominalnya — "Apakah Anda
                                                 yakin?" membuat orang menekan Ya untuk baris yang
                                                 salah. --}}
                                            <button type="button" class="btn btn-sm orcha-aksi orcha-aksi-hapus pcek-konfirmasi"
                                                data-action="hapus" data-arg="{{ $baris['id'] }}"
                                                data-title="Hapus titipan {{ $baris['nominal_teks'] }}?"
                                                data-text="Titipan {{ addslashes($baris['nama'] ?: $baris['whatsapp']) }} dari {{ $baris['asal_kode'] }} akan dihapus. Pakai ini hanya untuk titipan yang salah catat — uang yang benar-benar dititipkan tetap jadi kewajiban kami walau barisnya hilang."
                                                data-confirm="Ya, hapus" data-icon="warning"
                                                title="Hapus titipan">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="bi bi-wallet2 fs-3 d-block mb-2"></i>
                                            @if ($this->adaSaringan() || $keadaan !== 'tersedia')
                                                Tidak ada titipan yang cocok dengan saringan ini.
                                            @else
                                                Belum ada titipan. Bagus — berarti tidak ada uang
                                                pelanggan yang menggantung.
                                            @endif
                                        </div>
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

    @if ($tambah)
        <div class="orcha-tirai" wire:click.self="tutup">
            <div class="orcha-jendela">
                <div class="p-3 p-lg-4 border-bottom d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <div class="fw-bold fs-5">Catat titipan</div>
                        <div class="text-muted small">
                            Uang pelanggan yang sudah masuk tetapi belum terpakai.
                        </div>
                    </div>

                    <button type="button" class="btn btn-sm orcha-aksi orcha-aksi-mati"
                        wire:click="tutup" title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="p-3 p-lg-4">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold" for="saldo-wa">
                                Nomor WhatsApp <span class="text-danger">*</span>
                            </label>
                            <input id="saldo-wa" type="text" class="form-control @error('isian.whatsapp') is-invalid @enderror"
                                wire:model="isian.whatsapp" placeholder="0812-3456-7890">
                            {{-- Nomornya kunci pemiliknya, bukan namanya: orang yang sama
                                 menulis namanya berbeda-beda ("Eva", "Bu Eva"), sedangkan
                                 nomornya satu. --}}
                            <div class="form-text">Ini yang dipakai mencocokkan titipan ke pesanan berikutnya.</div>
                            @error('isian.whatsapp')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold" for="saldo-nama">Nama</label>
                            <input id="saldo-nama" type="text" class="form-control"
                                wire:model="isian.nama" placeholder="Bu Eva">
                            <div class="form-text">Untuk dibaca manusia saja.</div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold" for="saldo-nominal">
                                Nominal <span class="text-danger">*</span>
                            </label>
                            {{-- .orcha-rupiah menaruh "Rp" DI DALAM kotaknya — pola
                                 yang sudah dipakai seluruh isian uang di lemon, dan
                                 dijaga OrchaIsianRupiahTest. Kotak "Rp" terpisah
                                 membuat layar ini satu-satunya yang berbeda bentuknya.

                                 Isiannya .form-control, BUKAN .dsb-isian: layar ini
                                 belum memuat bahasa rupa dasbor, dan kelas dsb- tanpa
                                 pembungkus .dsb merujuk peubah warna yang tidak ada —
                                 aturannya dibuang seluruhnya, jadi kotaknya kehilangan
                                 tepinya tanpa satu pun galat. Dijaga OrchaDashboardTest. --}}
                            <div class="orcha-rupiah">
                                <input id="saldo-nominal" type="text" inputmode="numeric"
                                    class="form-control @error('nominal') is-invalid @enderror"
                                    wire:model.blur="nominal" placeholder="750.000">
                            </div>
                            @error('nominal')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold" for="saldo-asal">
                                Kode pesanan asal <span class="text-danger">*</span>
                            </label>
                            <input id="saldo-asal" type="text" class="form-control @error('isian.asal_kode') is-invalid @enderror"
                                wire:model="isian.asal_kode" placeholder="OT-20261201-ABCD">
                            <div class="form-text">Dari pesanan mana uangnya datang.</div>
                            @error('isian.asal_kode')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="saldo-alasan">Kenapa dititipkan</label>
                            <input id="saldo-alasan" type="text" class="form-control"
                                wire:model="isian.alasan"
                                placeholder="Peserta berkurang 1 setelah DP masuk">
                            {{-- Yang menagihnya kembali adalah pelanggan, setengah tahun
                                 kemudian. Tanpa alasan tertulis, yang menjawabnya adalah
                                 admin yang tidak ada di sana saat itu. --}}
                            <div class="form-text">Dibaca saat pelanggan menanyakannya kembali.</div>
                        </div>
                    </div>
                </div>

                <div class="p-3 p-lg-4 border-top d-flex gap-2 justify-content-end">
                    <button type="button" wire:click="tutup" class="orcha-btn orcha-btn-lembut">
                        Batal
                    </button>

                    <button type="button" wire:click="simpan" wire:loading.attr="disabled" wire:target="simpan"
                        class="orcha-btn orcha-btn-utama">
                        <span wire:loading.remove wire:target="simpan">
                            <i class="bi bi-check-lg"></i> Catat titipan
                        </span>
                        <span wire:loading wire:target="simpan">
                            <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Menyimpan…
                        </span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
