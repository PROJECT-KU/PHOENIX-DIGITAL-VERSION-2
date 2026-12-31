@section('title')
Pesan Kontak Orcha || lemon
@stop

<div>
    {{-- Kerangka mengikuti Pendaftaran Trip (bahasa rupa dsb-*) — permintaan
         pemilik proyek 30 Des 2026: "perbaiki tampilan ini supaya seragam
         dengan pendaftaran trip".

         Sebelumnya layar ini satu-satunya di jalur Calon Pelanggan yang masih
         memakai kartu Bootstrap (card rounded-4, row g-3, form-select) di
         bawah pita tab yang SUDAH memakai bahasa rupa baru. Dua bahasa dalam
         satu layar, dan sambungannya terlihat tepat di tengah halaman. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')
    {{-- Pil keterangan .ob-ket, dipakai pita perbuatan massal. Bentuk yang
         sama dengan keterangan di bawah isian di seluruh Orcha — permintaan
         pemilik proyek, dan yang dimintanya bentuk berwarna seperti lencana,
         bukan sekadar elemen pembungkus. --}}
    @include('livewire.pages.admin.orcha.partials.borang-gaya')

    @php
        /* Ikon per keperluan datang dari App\Support\KeperluanKontak —
           SATU daftar untuk kotak masuk dan halaman detailnya.

           Dulu diketik dua kali. Saat Orcha menambah keperluan ketujuh
           ("Tanya Event Kantor") pada Des 2026, kedua salinan ketinggalan
           tanpa satu pun galat: saringannya tetap punya tujuh pilihan karena
           diambil dari API, tetapi lencananya jatuh ke ikon cadangan dan
           warna abu dasar — "Event Kantor" tampak persis seperti "Lainnya".
           WARNANYA tetap di partials/gaya lewat data-keperluan. */

        /* Keempat angka datang dari Orcha dalam satu jawaban yang sama dengan
           daftarnya, jadi penyaringnya dan daftarnya tidak pernah bercerita
           beda. Angkanya TIDAK ikut berubah oleh saringan: yang dihitung
           keadaan kotak masuk, bukan isi halaman ini. */
        $belumDibaca = (int) ($meta['belum_dibaca'] ?? 0);
        $belumDibalas = (int) ($meta['belum_dibalas'] ?? 0);
        $jumlahArsip = (int) ($meta['arsip'] ?? 0);
        $perKeperluan = $meta['per_keperluan'] ?? [];

        /* adaSaringan() sudah ditimpa komponennya supaya ikut menghitung
           penyaring tampilan. Dipakai bentuk trait apa adanya, keadaan kosong
           pada "Belum dibaca" berbunyi "Belum ada pesan masuk" padahal yang
           terjadi semuanya SUDAH dibaca: kalimat yang salah, dan admin
           menyimpulkan formulir kontaknya rusak. */
        $adaSaringan = $this->adaSaringan();

        /* Id yang SEDANG tampil, untuk centang-semua. Sengaja cuma yang
           tampil: satu tekanan yang memilih 300 pesan yang tidak terlihat di
           layar adalah pilihan yang tidak bisa diperiksa sebelum bertindak. */
        $idTampil = collect($daftar)->pluck('id')->map(fn ($id) => (string) $id)->all();

        /* Empat wajah satu penyaring. Urutannya mengikuti urutan pekerjaan:
           semuanya → yang belum dibuka → yang sudah dibuka tapi belum dijawab
           → yang sudah disingkirkan. */
        $pilihanTampil = [
            '' => ['bi-inbox', 'Semua', 'Semua', null],
            'belum_dibaca' => ['bi-envelope-exclamation', 'Belum dibaca', 'Belum baca', $belumDibaca],
            'belum_dibalas' => ['bi-reply', 'Belum dibalas', 'Belum balas', $belumDibalas],
            'arsip' => ['bi-archive', 'Arsip', 'Arsip', $jumlahArsip],
        ];

        $judulTampil = [
            '' => ['Semua pesan', '#7c3aed'],
            'belum_dibaca' => ['Belum dibaca', '#2563eb'],
            'belum_dibalas' => ['Belum dibalas', '#b45309'],
            'arsip' => ['Arsip', '#64748b'],
        ][$tampil];

        /* Menyorot kata yang dicari.

           Dicari "bromo" lalu mendapat sepuluh baris, admin memindai sendiri
           kalimat mana yang membuat baris itu ikut — dan pada cuplikan dua
           baris, kata yang cocok sering ada di bagian yang TIDAK tergambar.
           Sorotan menjawab "kenapa baris ini muncul" tanpa membuka pesannya.

           e() DULU, sorot belakangan: isinya ditulis orang luar lewat formulir
           kontak. Jarumnya ikut di-e() supaya cocok dengan teks yang sudah
           dilarikan — tanpa itu, mencari "PT & Co" tidak pernah menyorot apa
           pun karena yang tersimpan di teks sudah jadi "PT &amp; Co". */
        $sorot = function (?string $teks) {
            $aman = e((string) $teks);
            $kata = trim((string) $this->cari);

            if ($kata === '') {
                return $aman;
            }

            return preg_replace(
                '/'.preg_quote(e($kata), '/').'/iu',
                '<mark class="ps-sorot">$0</mark>',
                $aman
            );
        };

        $targetMuat = 'cari,filterStatus,tampilkan,bersihkanSaringan,keHalaman,'
            .'tandaiDibaca,tandaiDibalas,tindakanMassal,dipilih,pilihSemuaTampil';
    @endphp

    <div class="dsb ps-daftar">
        @include('livewire.pages.admin.orcha.partials.tab-calon')

        {{-- ================== KEPALA ==================
             .dsb-hero, sama dengan Pendaftaran Trip — bukan partials/kepala
             yang lama. Tanggal hari ini ikut dibawa: kotak masuk dibaca untuk
             memutuskan "sudah berapa lama ini didiamkan", dan tanggal acuannya
             harus ada di layar yang sama dengan tanggal masuk pesannya. --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Pesan Kontak</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        Pertanyaan yang masuk lewat formulir kontak website Orcha.
                    </span>
                </p>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== SARINGAN ================== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-isi">
                    <div class="ps-saring">
                        <div class="dsb-medan">
                            <label class="dsb-label">Cari pesannya</label>
                            @include('livewire.pages.admin.orcha.partials.cari', [
                                'petunjuk' => 'Nama, WhatsApp, email, atau isi pesan',
                                'rupa' => 'dsb',
                            ])
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="ps-keperluan">Keperluan</label>
                            {{-- Angkanya menempel pada labelnya.

                                 Daftar pilihan tidak pernah memberi tahu MANA
                                 yang sedang menumpuk: admin membukanya satu
                                 per satu untuk menemukan enam dari tujuh
                                 kosong. Yang dihitung hanya yang belum dibalas
                                 dan belum diarsip — angka yang memuat pesan
                                 selesai akan menyuruh admin membuka keperluan
                                 yang sebenarnya sudah beres.

                                 Keperluan tanpa antrean tidak memakai "(0)"
                                 melainkan tidak berangka sama sekali: nol di
                                 dalam kurung terbaca sebagai angka yang perlu
                                 dibaca, padahal justru yang tidak perlu. --}}
                            <select id="ps-keperluan" wire:model.live="filterStatus" class="dsb-isian">
                                {{-- Labelnya dirangkai di PHP, bukan dengan direktif
                                     bersyarat yang MENEMPEL pada kata sebelumnya.
                                     Tanpa spasi di depannya, Blade tidak
                                     mengenalinya sebagai direktif — yang tergambar
                                     tulisannya apa adanya di dalam daftar pilihan,
                                     sementara penutupnya yang berdiri sendiri
                                     membuat SELURUH berkas gagal dikompilasi.

                                     (Nama direktifnya sengaja TIDAK ditulis di
                                     komentar ini — lihat alasannya di komentar
                                     bilah perbuatan massal di bawah.) --}}
                                <option value="" @selected((string) $this->filterStatus === '')>
                                    {{ $belumDibalas > 0 ? 'Semua keperluan ('.$belumDibalas.' menunggu)' : 'Semua keperluan' }}
                                </option>
                                @foreach ($pilihanKeperluan as $kunci => $label)
                                    @php
                                        $antre = (int) ($perKeperluan[$kunci] ?? 0);
                                        $labelAntre = $antre > 0 ? $label.' ('.$antre.')' : $label;
                                    @endphp
                                    <option value="{{ $kunci }}" @selected((string) $this->filterStatus === (string) $kunci)>
                                        {{ $labelAntre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Empat pilihan berdampingan, bukan kotak centang.

                             Kotak centang menyembunyikan dua hal yang justru ingin
                             diketahui admin sebelum menekannya: bahwa yang sedang
                             tampil adalah SEMUA pesan, dan bahwa masih ada sekian
                             yang menunggu. Angkanya dibawa dari Orcha dan tidak
                             ikut berubah oleh saringan — yang dihitung keadaan kotak
                             masuk, bukan isi halaman ini.

                             Dua jadi empat pada 31 Des 2026, saat "sudah dibalas"
                             dan arsip punya penandanya sendiri di Orcha. Sejak itu
                             ia memakai satu BARIS PENUH untuk dirinya sendiri:
                             terukur, berbagi baris bertiga menyisakan 219px dan
                             keempat tombolnya tergambar "S.", "B..", "B.." —
                             angkanya terbaca, kata yang menerangkannya tidak. --}}
                        <div class="dsb-medan">
                            <label class="dsb-label">Yang ditampilkan</label>
                            <div class="ps-saring-baca" role="group" aria-label="Saring pesan">
                                @foreach ($pilihanTampil as $kunci => [$ikon, $teks, $pendek, $angka])
                                    <button type="button" class="{{ $tampil === $kunci ? 'aktif' : '' }}"
                                        aria-pressed="{{ $tampil === $kunci ? 'true' : 'false' }}"
                                        title="{{ $teks }}"
                                        wire:click="$set('tampilkan', @js($kunci))">
                                        <i class="bi {{ $ikon }}"></i>
                                        <span class="ps-tampil-panjang">{{ $teks }}</span>
                                        <span class="ps-tampil-pendek">{{ $pendek }}</span>
                                        @if ($angka)
                                            <span class="jumlah">{{ $angka }}</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================== DAFTAR ================== --}}
        <div class="dsb-rak">
            <div class="dsb-kartu k-12" wire:loading.class="dsb-sedang-muat" wire:target="{{ $targetMuat }}">
                {{-- Kepala daftar yang sama dengan Pendaftaran Trip & daftar sewa:
                     menyebut yang sedang ditampilkan beserta jumlahnya, supaya
                     admin tahu angka di tab itu menjadi berapa baris di sini. --}}
                <div class="pt-daftar-kepala" style="--c: {{ $judulTampil[1] }}">
                    <div class="pt-daftar-judul">
                        <b>{{ $judulTampil[0] }}</b>
                        <span>
                            @if (($meta['total'] ?? 0) > 0)
                                {{ number_format($meta['total'], 0, ',', '.') }} pesan
                                @if ($tampil === '' && $belumDibalas > 0)
                                    — {{ $belumDibalas }} di antaranya belum dibalas
                                @endif
                            @else
                                Belum ada isinya
                            @endif
                        </span>
                    </div>
                </div>

                {{-- ===== PERBUATAN UNTUK YANG DICENTANG =====
                     Kiriman sampah datang berkelompok — lima, sepuluh, dari IP
                     yang sama dalam hitungan menit — dan mengarsipkannya satu
                     per satu berarti sepuluh kali buka-tutup halaman.

                     Yang ditawarkan hanya yang BISA DIBATALKAN. Tidak ada
                     hapus, dan itu disengaja: dua puluh baris yang hilang dari
                     satu salah klik tidak bisa dikembalikan siapa pun. --}}
                @if ($dipilih !== [])
                    <div class="dsb-kartu-isi ps-massal-bungkus">
                        <div class="ps-massal">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed">
                                <i class="bi bi-check2-square"></i>
                            </span>

                            <div class="ps-massal-teks">
                                <strong>{{ count($dipilih) }} pesan dicentang</strong>
                                {{-- Selisihnya DISEBUT. Admin yang mencentang lima
                                     lalu melihat tiga baris perlu tahu dua sisanya
                                     ada di halaman lain — dan bahwa perbuatannya
                                     tetap mengenai kelimanya. --}}
                                {{-- Blok php bertutup, BUKAN bentuk sebaris
                                     berkurung.

                                     Bentuk sebarisnya tidak selalu ditutup Blade:
                                     di sini ia terkompilasi tanpa penutupnya, dan
                                     SELURUH sisa berkas ikut tertelan ke dalamnya
                                     — gejalanya galat sintaks di baris yang sama
                                     sekali tidak bersalah, ratusan baris di bawah.

                                     Dan sintaks Blade maupun tanda buka/tutup PHP
                                     sengaja TIDAK dikutip di dalam komentar ini.
                                     Versi pertama komentar ini mengutip keduanya
                                     untuk menerangkan cacat di atas, dan komentar
                                     itu sendiri menelan separuh bilah perbuatan
                                     massal beserta seluruh tabel di bawahnya —
                                     halamannya tetap terkirim, tanpa satu pun
                                     galat, cuma kehilangan isinya. Terbukti:
                                     empat belas uji di OrchaPesanKotakTest merah,
                                     lalu hijau semua begitu kutipannya dibuang,
                                     tanpa satu baris markup pun diubah. --}}
                                @php
                                    $diHalamanIni = count(array_intersect($dipilih, $idTampil));
                                @endphp

                                <div class="ob-ket">
                                    <i class="bi bi-info-circle"></i>
                                    <span>
                                        @if ($diHalamanIni < count($dipilih))
                                            {{ $diHalamanIni }} di halaman ini,
                                            {{ count($dipilih) - $diHalamanIni }} lagi di halaman lain —
                                            semuanya ikut terkena.
                                        @else
                                            Semuanya ada di halaman ini.
                                        @endif
                                    </span>
                                </div>
                            </div>

                            <div class="ps-massal-aksi">
                                <button type="button" class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                    wire:click="kosongkanPilihan">
                                    <i class="bi bi-x-circle"></i><span>Kosongkan</span>
                                </button>

                                @if ($tampil === 'arsip')
                                    <button type="button" class="dsb-tombol is-telaah pcek-konfirmasi"
                                        data-action="tindakanMassal" data-arg="pulihkan"
                                        data-title="Pulihkan {{ count($dipilih) }} pesan?"
                                        data-text="Semuanya kembali muncul di kotak masuk seperti semula."
                                        data-confirm="Ya, pulihkan" data-icon="question">
                                        <i class="bi bi-arrow-counterclockwise"></i><span>Pulihkan</span>
                                    </button>
                                @else
                                    <button type="button" class="dsb-tombol is-lembut" style="--ikon: #2563eb"
                                        wire:click="tindakanMassal('dibaca')">
                                        <i class="bi bi-check2-all"></i><span>Tandai dibaca</span>
                                    </button>

                                    <button type="button" class="dsb-tombol is-lembut" style="--ikon: #64748b"
                                        wire:click="tindakanMassal('belum_dibaca')">
                                        <i class="bi bi-envelope"></i><span>Jadikan belum dibaca</span>
                                    </button>

                                    <button type="button" class="dsb-tombol is-awas pcek-konfirmasi"
                                        data-action="tindakanMassal" data-arg="arsip"
                                        data-title="Arsipkan {{ count($dipilih) }} pesan?"
                                        data-text="Semuanya keluar dari kotak masuk tetapi TIDAK dihapus — isinya tetap tersimpan, dan tab Arsip mengembalikannya kapan saja."
                                        data-confirm="Ya, arsipkan" data-icon="question">
                                        <i class="bi bi-archive"></i><span>Arsipkan</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                @if (count($daftar) === 0)
                    <div class="dsb-kartu-isi">
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon">
                                <i class="bi {{ $tampil === 'arsip' ? 'bi-archive' : ($adaSaringan ? 'bi-funnel' : 'bi-inbox') }}"></i>
                            </span>
                            {{-- Kalimatnya mengikuti SEBAB kosongnya.

                                 "Tidak ada yang cocok" pada tab Belum dibalas
                                 yang kosong adalah kabar baik yang dibacakan
                                 sebagai kegagalan pencarian — dan admin
                                 mengetik ulang kata kunci untuk mencari
                                 sesuatu yang memang tidak ada karena sudah
                                 dikerjakan semua. --}}
                            @php
                                $kosongTab = [
                                    'belum_dibaca' => ['Semua pesan sudah dibaca', 'Tidak ada yang menunggu dibuka. Kotak masuknya bersih.'],
                                    'belum_dibalas' => ['Semua pesan sudah dibalas', 'Tidak ada yang menunggu dijawab. Kotak masuknya bersih.'],
                                    'arsip' => ['Arsipnya masih kosong', 'Pesan yang diarsipkan dari kotak masuk akan berkumpul di sini.'],
                                ];

                                $kosongIni = ($this->cari === '' && $this->filterStatus === '')
                                    ? ($kosongTab[$tampil] ?? null)
                                    : null;
                            @endphp

                            <p class="dsb-kosong-judul">
                                @if ($kosongIni)
                                    {{ $kosongIni[0] }}
                                @else
                                    {{ $adaSaringan ? 'Tidak ada yang cocok' : 'Belum ada pesan masuk' }}
                                @endif
                            </p>
                            <p class="dsb-kosong-ket">
                                @if ($kosongIni)
                                    {{ $kosongIni[1] }}
                                @else
                                    {{ $adaSaringan
                                        ? 'Coba ganti kata pencarian, pilih keperluan lain, atau kembali ke "Semua".'
                                        : 'Pertanyaan yang dikirim lewat formulir kontak website akan muncul di sini sendiri.' }}
                                @endif
                            </p>
                        </div>
                    </div>
                @else
                    <div class="dsb-tabel-bungkus">
                        <table class="dsb-tabel ps-tabel">
                            <thead>
                                <tr>
                                    {{-- Kolom centang. Lebarnya dipatok supaya tidak
                                         ikut melebar bersama nama: kolom centang yang
                                         melebar meninggalkan kotaknya jauh dari
                                         barisnya, dan yang diklik lalu bukan
                                         kotaknya. --}}
                                    <th class="ps-th-centang">
                                        <input type="checkbox" class="form-check-input"
                                            aria-label="Centang semua yang tampil"
                                            title="Centang semua yang tampil di halaman ini"
                                            @checked($idTampil !== [] && count(array_diff($idTampil, $dipilih)) === 0)
                                            wire:click="pilihSemuaTampil(@js($idTampil))">
                                    </th>
                                    <th>Keadaan</th>
                                    <th>Pengirim</th>
                                    <th class="k-sedang">Keperluan</th>
                                    <th class="k-lebar">Isi pesan</th>
                                    <th class="k-sedang">Masuk</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daftar as $baris)
                                    @php
                                        $masuk = \Carbon\Carbon::parse($baris['dibuat_pada']);
                                        $keperluan = $baris['keperluan'] ?? 'lainnya';
                                        $ikonKep = \App\Support\KeperluanKontak::ikon($keperluan);
                                        $sudah = (bool) $baris['sudah_dibaca'];

                                        /* Seluruh kunci baru dibaca dengan ?? :
                                           lemon dan Orcha terbit TERPISAH, dan
                                           selama jedanya muatan yang datang masih
                                           bentuk lama. Diakses apa adanya, satu
                                           kunci yang belum ada membuat SELURUH
                                           daftar jadi layar galat. */
                                        $dibalas = (bool) ($baris['sudah_dibalas'] ?? false);
                                        $diarsip = (bool) ($baris['diarsip'] ?? false);
                                        $catatanBaris = trim((string) ($baris['catatan'] ?? ''));
                                        $pegang = trim((string) ($baris['ditangani_oleh'] ?? ''));

                                        /* Umur dalam hari kalender, bukan selisih
                                           jam: "terlantar 0 hari" tidak berarti
                                           apa-apa, dan pecahan di belakang koma
                                           lebih buruk lagi. */
                                        $umur = (int) $masuk->copy()->startOfDay()->diffInDays(now()->startOfDay());
                                        $terlantar = ! $dibalas && ! $diarsip && $umur >= 1;
                                    @endphp

                                    {{-- Yang belum dibaca dibedakan dengan tiga penanda sekaligus:
                                         pita tebal di tepi kiri baris (.is-tanda milik bahasa rupa
                                         dasbor), latar kebiruan tipis, dan nama pengirim yang
                                         ditebalkan. Satu penanda saja tidak cukup — warna latar
                                         setipis ini hilang di layar yang terlalu terang, dan yang
                                         sulit membedakan warna hanya melihat deretan baris yang
                                         sama semua. --}}
                                    <tr wire:key="pesan-{{ $baris['id'] }}"
                                        @class([
                                            'ps-baris',
                                            $sudah ? 'sudah' : 'belum is-tanda',
                                            'ps-dipilih' => in_array((string) $baris['id'], $dipilih, true),
                                        ])
                                        style="--c: #2563eb">
                                        <td class="ps-td-centang" data-judul="Pilih">
                                            <input type="checkbox" class="form-check-input"
                                                value="{{ $baris['id'] }}" wire:model.live="dipilih"
                                                aria-label="Centang pesan dari {{ $baris['nama'] }}">
                                        </td>

                                        {{-- Keadaan: tiga keterangan bertumpuk, dan
                                             ketiganya menjawab pertanyaan yang berbeda.
                                             Dibaca/belum = sudah ada yang melihatnya?
                                             Dibalas/belum = sudah ada yang menjawabnya?
                                             Umur = sudah didiamkan berapa lama? --}}
                                        <td data-judul="Keadaan">
                                            <span class="ps-keadaan">
                                                @if ($diarsip)
                                                    <span class="dsb-lencana is-abu">
                                                        <i class="bi bi-archive-fill"></i>Diarsipkan
                                                    </span>
                                                @elseif ($dibalas)
                                                    <span class="dsb-lencana is-hijau">
                                                        <i class="bi bi-check2-circle"></i>Dibalas
                                                    </span>
                                                @elseif ($sudah)
                                                    <span class="dsb-lencana is-kuning">
                                                        <i class="bi bi-hourglass-split"></i>Belum dibalas
                                                    </span>
                                                @else
                                                    <span class="dsb-lencana is-biru">
                                                        <i class="bi bi-envelope-fill"></i>Belum dibaca
                                                    </span>
                                                @endif

                                                {{-- Angkanya, bukan kata "lama": "1 hari"
                                                     dan "9 hari" menuntut dua nada balasan
                                                     yang sama sekali berbeda. --}}
                                                @if ($terlantar)
                                                    <span class="ps-umur" title="Masuk {{ $umur }} hari lalu dan belum dibalas">
                                                        <i class="bi bi-clock-history"></i>{{ $umur }} hari
                                                    </span>
                                                @endif

                                                @if ($pegang !== '')
                                                    <span class="ps-pegang" title="Dipegang {{ $pegang }}">
                                                        <i class="bi bi-person-check"></i>{{ $pegang }}
                                                    </span>
                                                @endif
                                            </span>
                                        </td>

                                        <td data-judul="Pengirim">
                                            <a wire:navigate href="{{ route('admin.orcha.pesan.detail', $baris['id']) }}"
                                                class="dsb-tabel-utama ps-tautan">
                                                <span class="dsb-tabel-teks">
                                                    {{-- Disorot: lihat alasannya di $sorot. Isinya
                                                         sudah di-e() di dalam penutup itu, jadi
                                                         {!! !!} di sini TIDAK melepas apa pun yang
                                                         ditulis orang luar. --}}
                                                    <span class="dsb-tabel-judul">{!! $sorot($baris['nama']) !!}</span>
                                                    <span class="dsb-tabel-meta">
                                                        <span><i class="bi bi-whatsapp"></i>{{ $baris['whatsapp'] }}</span>
                                                        @if ($baris['email'])
                                                            <span><i class="bi bi-envelope"></i>{{ $baris['email'] }}</span>
                                                        @endif
                                                    </span>

                                                    {{-- Salinan kolom yang menghilang di layar sempit.
                                                         Tanpa ini, keperluan dan tanggalnya LENYAP di
                                                         bawah 1200px — bukan pindah tempat. --}}
                                                    <span class="dsb-tabel-samar">
                                                        <i class="bi bi-clock"></i>{{ $masuk->locale('id')->translatedFormat('d M Y') }},
                                                        {{ $masuk->format('H:i') }} WIB
                                                    </span>
                                                </span>
                                            </a>
                                        </td>

                                        <td class="k-sedang" data-judul="Keperluan">
                                            <span class="dsb-lencana ps-keperluan" data-keperluan="{{ $keperluan }}">
                                                <i class="bi {{ $ikonKep }}"></i>{{ $baris['keperluan_label'] }}
                                            </span>
                                        </td>

                                        {{-- Dipenggal dua baris. Isi pesan panjangnya berbeda-beda
                                             jauh; kalau dibiarkan utuh, satu pesan bisa setinggi
                                             lima baris lain dan tabelnya berhenti terbaca sebagai
                                             daftar. Yang panjang dibuka utuh di halaman detail. --}}
                                        <td class="k-lebar" data-judul="Isi pesan">
                                            <p class="ps-cuplik">{!! $sorot($baris['pesan']) !!}</p>

                                            {{-- Catatan admin ikut tampil, dipenggal.

                                                 Ia yang menjawab "ini sudah sampai mana",
                                                 dan tanpa petunjuk apa pun di daftar, pesan
                                                 yang sudah ditelepon dua kali terlihat sama
                                                 persis dengan yang belum disentuh siapa
                                                 pun. --}}
                                            @if ($catatanBaris !== '')
                                                <p class="ps-catatan-baris" title="{{ $catatanBaris }}">
                                                    <i class="bi bi-sticky"></i>{!! $sorot(\Illuminate\Support\Str::limit($catatanBaris, 90)) !!}
                                                </p>
                                            @endif
                                        </td>

                                        <td class="k-sedang" data-judul="Masuk">
                                            <span class="dsb-tabel-teks">
                                                <span class="dsb-tabel-angka">{{ $masuk->locale('id')->translatedFormat('d M Y') }}</span>
                                                <span class="dsb-tabel-meta">{{ $masuk->format('H:i') }} WIB</span>
                                            </span>
                                        </td>

                                        <td class="text-end" data-judul="Aksi">
                                            <span class="dsb-tabel-aksi">
                                                <a wire:navigate href="{{ route('admin.orcha.pesan.detail', $baris['id']) }}"
                                                    class="dsb-tabel-btn" style="--c: #2563eb"
                                                    title="Buka pesan {{ $baris['nama'] }} selengkapnya">
                                                    <i class="bi bi-eye"></i>
                                                </a>

                                                {{-- Balasannya sudah menyebut keperluannya dan menanyakan
                                                     hal-hal yang toh selalu ditanyakan admin di putaran
                                                     berikutnya — sama persis dengan tombol WA di halaman
                                                     detail, karena keduanya memakai penyusun yang sama. --}}
                                                <a href="{{ \App\Support\BalasanPesanKontak::tautan($baris) }}"
                                                    target="_blank" rel="noopener"
                                                    class="dsb-tabel-btn" style="--c: #16a34a"
                                                    title="Balas {{ $baris['nama'] }} lewat WhatsApp">
                                                    <i class="bi bi-whatsapp"></i>
                                                </a>

                                                {{-- Tombol ketiga: menandai sudah DIBALAS, bukan
                                                     sudah dibaca.

                                                     Bersebelahan dengan tombol WhatsApp dengan
                                                     sengaja — penanda yang menuntut admin membuka
                                                     halaman detail dulu adalah penanda yang
                                                     terlewat, dan yang terlewat membuat daftar
                                                     "belum dibalas" tidak pernah kosong walau
                                                     seluruhnya sudah dijawab.

                                                     "Tandai dibaca" per baris sengaja DILEPAS:
                                                     membuka pesannya sekarang menandainya sendiri,
                                                     dan yang mau menandai tanpa membuka punya
                                                     perbuatan massal di atas. Empat tombol di satu
                                                     baris tabel menyisakan 148px untuk kolom yang
                                                     butuh 170px — terukur. --}}
                                                @unless ($dibalas || $diarsip)
                                                    <button type="button" class="dsb-tabel-btn" style="--c: #d97706"
                                                        title="Tandai pesan {{ $baris['nama'] }} sudah dibalas"
                                                        wire:click="tandaiDibalas({{ $baris['id'] }})"
                                                        wire:loading.attr="disabled">
                                                        <i class="bi bi-check2-circle"></i>
                                                    </button>
                                                @endunless
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="dsb-kartu-isi ps-kaki">
                        @include('livewire.pages.admin.orcha.partials.paginasi')
                    </div>
                @endif
            </div>
        </div>
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')

    <style>
        /* Saringan: bentuk yang SAMA dengan .pd-saring di Pendaftaran Trip,
           termasuk @container-nya — bukan @media. Lebar yang menentukan di
           sini lebar KARTUNYA, dan kartu ini menyempit saat bilah samping
           terbuka walau layarnya tidak berubah. */
        .ps-saring {
            display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;
            container-type: inline-size; container-name: saring-pesan;
        }
        .ps-saring > .dsb-medan { flex: 1 1 100%; min-width: 0; }

        @container saring-pesan (min-width: 34rem) {
            .ps-saring > .dsb-medan { flex-basis: calc(50% - 6px); }

            /* Penyaring tampilan TIDAK ikut berbagi baris: ia sendiri yang
               memuat empat tombol, dan tiga di antaranya membawa angka.
               Terukur pada 31 Des 2026, sesudah dua pilihan jadi empat: di
               kartu 834px (layar 1280, bilah samping terbuka) medan ketiga
               kebagian 219px, dan keempat tombolnya tergambar "S.", "B..",
               "B.." — angkanya masih terbaca tetapi KATA yang menerangkan
               angka itu hilang semua. Satu baris penuh untuk dirinya sendiri
               memberi 834px, dan keempat namanya muat utuh. */
            .ps-saring > .dsb-medan:last-child { flex-basis: 100%; }
        }

        /* Ketiganya sebaris, dan kotak cari dua kali lebih lebar: yang diketik
           di sana nama orang atau sepenggal kalimat, bukan pilihan dari daftar.

           Ambangnya 50rem, bukan 58rem yang disalin dari Pendaftaran Trip —
           terukur, kartu ini 834px (52,1rem) di layar 1280 dengan bilah samping
           terbuka, jadi di 58rem penyaring baca/belum terlempar sendirian ke
           baris kedua dan melar selebar 834px. Pendaftaran Trip punya empat
           medan dan memang butuh ambang lebih tinggi; di sini medannya tiga,
           dengan basis 20+12+12 = 44rem. */
        @container saring-pesan (min-width: 50rem) {
            /* Tiga basis yang berbeda, dan ketiganya diukur — bukan 12rem
               seragam yang disalin dari Pendaftaran Trip.

               Di sana keempat medannya kotak pilih, jadi sama lebar memang
               benar. Di sini yang ketiga memuat DUA tombol berdampingan yang
               salah satunya membawa angka: pada 219px terukur, "Belum dibaca"
               tergambar "Bel…" — dan justru kata itu yang menerangkan
               angkanya. */
            .ps-saring > .dsb-medan { flex: 1 1 11rem; }
            .ps-saring > .dsb-medan:first-child { flex: 2 1 17rem; }
            .ps-saring > .dsb-medan:last-child { flex: 1 1 100%; }
        }

        /* ===== Penyaring baca / belum =====
           Dua tombol berdempet dalam satu bingkai, supaya terbaca sebagai satu
           pilihan — bukan dua tombol terpisah yang bisa ditekan bersamaan.

           Tinggi 40px dan sudut 11px, SAMA dengan .dsb-isian di sebelahnya.
           Angka ini bukan selera: sebelumnya 38px/4px menyalin .form-control
           Bootstrap, dan di deret dsb-* ia jadi benda yang kelihatan lebih
           pendek dengan sudut lebih tajam daripada tetangganya.
           40 = 2px garis + 2x3px jarak dalam + 30px tombol. */
        /* Membungkus ke baris berikutnya, TIDAK memeras.

           Empat tombol yang dipaksa sebaris di lebar ponsel menyisakan ±80px
           masing-masing, dan yang hilang duluan bukan hiasannya melainkan
           namanya. Tingginya karena itu tidak lagi dipatok 40px: satu baris
           tetap 40px (2px garis + 2x3px jarak + 32px tombol), dua baris
           tumbuh sendiri. */
        .ps-saring-baca {
            display: flex;
            flex-wrap: wrap;
            width: 100%;
            min-height: 40px;
            padding: 3px;
            gap: 3px;
            border: 1px solid var(--dsb-tepi);
            background: #f8fafc;
            border-radius: 11px;
        }

        /* flex-basis: auto, BUKAN 0.

           Dengan basis 0 keduanya dibagi rata — terukur 136px masing-masing —
           dan "Belum dibaca" tergambar "Bel…" sementara "Semua" menyisakan
           ruang kosong. Keduanya tidak sepanjang itu: yang satu satu kata,
           yang satu dua kata plus angka. Tepi kanan yang rata di sini tidak
           menolong siapa pun, sedangkan kata yang terpotong justru kata yang
           menerangkan angka di sebelahnya. */
        .ps-saring-baca > button {
            flex: 1 1 auto;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            min-width: 0;
            padding: 0 .5rem;
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: #64748b;
            font-size: .82rem;
            font-weight: 700;
            white-space: nowrap;
            transition: background .15s ease, color .15s ease, box-shadow .15s ease;
        }

        /* Tulisannya yang dipotong, bukan angkanya — angka itu justru isi
           utamanya. Terukur di kartu 300px: tanpa ini "Belum dibaca 1"
           mendorong lencananya keluar bingkai. */
        .ps-saring-baca > button > span:not(.jumlah) {
            overflow: hidden; text-overflow: ellipsis;
        }

        .ps-saring-baca > button > i { line-height: 1; flex: 0 0 auto; }

        @media (hover: hover) and (pointer: fine) {
            .ps-saring-baca > button:hover { color: var(--dsb-tinta); }
        }

        /* Yang aktif diangkat dengan latar putih dan bayangan tipis; warnanya
           saja tidak cukup untuk yang sulit membedakan warna. */
        .ps-saring-baca > button.aktif {
            background: #fff;
            color: var(--dsb-tinta);
            box-shadow: 0 1px 3px rgba(31, 45, 61, .12);
        }

        .ps-saring-baca .jumlah {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            min-width: 1.3rem;
            height: 1.3rem;
            padding: 0 .35rem;
            border-radius: 1rem;
            background: #1d4ed8;
            color: #fff;
            font-size: .7rem;
            font-weight: 800;
            line-height: 1;
        }

        /* ===== Tabel =====
           Lebar kolom dipatok PERSEN SEMUA, jumlahnya 100% — tidak dicampur
           rem, dan tidak ada satu pun yang dibiarkan `auto`.

           Campuran itu sudah menggigit di sini dan ketujuh angka alat ukur
           tidak menyentuhnya: 11+12+8,5+9,5rem = 656px dipatok, ditambah
           pengirim 22% = 194px, menyisakan 30px untuk "Isi pesan" di kartu
           selebar 880px. Terukur 30px, scrollWidth > clientWidth, dan judul
           kolomnya tergambar menimpa "MASUK" — sementara gulirMendatar,
           tumpangTindih, dan selKosong semuanya tetap nol.

           Jarak dalamnya 10px, bukan 14px bawaan .dsb-tabel. Enam kolom di
           kartu 880px menyisakan 12px untuk lencana "Sewa Kendaraan" yang
           butuh 110px; yang dikurangi jaraknya, bukan kolomnya, karena
           menyempitkan kolom mana pun memotong isinya.

           DIBATASI ke >=768px, dan itu bukan kehati-hatian berlebih.
           .dsb-tabel melepas min-width-nya sendiri di bawah 768px karena di
           sana barisnya berhenti jadi baris tabel dan menjadi kartu
           bertumpuk. Aturan .ps-tabel punya kekhususan yang SAMA dengan
           .dsb-tabel dan ditulis BELAKANGAN, jadi ia menang — tabelnya tetap
           870px di layar 390px, isi tiap sel terdorong keluar kartu, dan yang
           tergambar cuma deretan judul KEADAAN/PENGIRIM/KEPERLUAN tanpa satu
           pun nilainya. Sudah terjadi, dan ketujuh angka alat ukur melaporkan
           BERSIH untuk layar itu. */
        @media (min-width: 768px) {
            .ps-tabel { table-layout: fixed; }
            .ps-tabel thead th,
            .ps-tabel tbody td { padding-left: 10px; padding-right: 10px; }
            /* TUJUH kolom sejak kolom centang ditambahkan 31 Des 2026, dan
               seluruh persennya dihitung ulang — bukan disisipi satu kolom
               baru sambil membiarkan enam yang lama. Jumlahnya tetap 100. */
            .ps-tabel thead th:nth-child(1) { width: 5%; }
            .ps-tabel thead th:nth-child(2) { width: 16%; }
            .ps-tabel thead th:nth-child(3) { width: 20%; }
            .ps-tabel thead th:nth-child(4) { width: 16%; }
            .ps-tabel thead th:nth-child(5) { width: 16%; }
            .ps-tabel thead th:nth-child(6) { width: 11%; }
            .ps-tabel thead th:nth-child(7) { width: 16%; }
        }

        .ps-th-centang,
        .ps-td-centang { text-align: center; }
        .ps-td-centang .form-check-input { margin: 0; cursor: pointer; }
        .ps-baris.ps-dipilih > td { background: #faf5ff; }

        /* Lebar minimumnya BERTINGKAT, mengikuti berapa kolom yang benar-benar
           tergambar.

           .dsb-tabel menyembunyikan .k-lebar di bawah 1200px dan .k-sedang di
           bawah 992px — di sini itu berarti enam kolom, lalu lima, lalu tiga.
           Satu angka minimum untuk ketiganya sudah menggigit: pada 870px di
           layar 768 (isi kartu terukur ~660px) tabel tiga kolom tetap dipaksa
           870px, pembungkusnya menggulir mendatar, dan kolom AKSI — tiga
           tombol yang jadi satu-satunya jalan membuka pesannya — terdorong
           keluar layar. gulirMendatar halaman tetap nol, karena yang
           menggulung pembungkusnya, bukan halamannya. */
        @media (min-width: 1200px) {
            .ps-tabel { min-width: 870px; }
        }
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .ps-tabel { min-width: 680px; }
        }
        @media (min-width: 768px) and (max-width: 991.98px) {
            .ps-tabel { min-width: 420px; }
        }

        .ps-baris.belum > td { background: #f5faff; }
        .ps-baris.belum .dsb-tabel-judul { font-weight: 800; }

        /* Nama pengirim yang sudah dibaca diredupkan sedikit — tetap terbaca,
           tapi tidak ikut menarik mata saat yang dicari yang baru. */
        .ps-baris.sudah .dsb-tabel-judul { color: #46617c; }

        .ps-tautan { text-decoration: none; }
        @media (hover: hover) and (pointer: fine) {
            .ps-tautan:hover .dsb-tabel-judul { color: #1d4ed8; }
        }

        /* Dua baris, sisanya di halaman detail. */
        .ps-cuplik {
            margin: 0;
            white-space: pre-line;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            overflow-wrap: anywhere;
            font-size: .82rem;
            line-height: 1.45;
            color: #64748b;
        }

        .ps-baris.belum .ps-cuplik { color: var(--dsb-tinta); }

        /* Lencana keperluan: bentuknya .dsb-lencana (sama dengan lencana lain
           di layar ini dan di Pendaftaran Trip), warnanya dari aturan bersama
           di partials/gaya lewat data-keperluan — satu definisi, dipakai
           kotak masuk DAN halaman detail pesan. */
        /* Namanya MEMBUNGKUS, tidak meluber.

           .dsb-lencana memakai white-space: nowrap — benar untuk lencana
           sependek "Dibalas", salah untuk nama keperluan. Terukur 31 Des 2026
           di layar 1280: "Sewa Kendaraan" (118px) di kolom 116px tergambar
           menindih kolom Isi Pesan di sebelahnya, dan alat ukur melaporkan
           BERSIH — perpotongan kotak tidak menangkapnya karena keduanya sel
           yang BERSEBELAHAN, bukan elemen yang bertumpuk. Kolomnya dilebarkan
           ke 16%, dan ini jaringnya untuk nama yang lebih panjang lagi
           ("Tanya Event Kantor"). */
        .ps-keperluan {
            max-width: 100%;
            white-space: normal;
            text-align: center;
            line-height: 1.25;
        }
        .ps-keperluan > i.bi { flex: 0 0 auto; line-height: 1; }
        .ps-keperluan > i.bi::before { display: block; }

        /* ===== Empat pilihan dalam satu bingkai =====
           Dua jadi empat, dan yang berubah cuma isinya: bingkainya,
           tingginya (40px), dan sudutnya (11px) tetap sama dengan .dsb-isian
           di sebelahnya — angka yang sudah diukur saat penyaringnya masih
           dua. */
        .ps-tampil-pendek { display: none; }

        /* Di bawah 33rem baris penyaringnya, keempat nama panjangnya
           (±500px bersama angkanya) tidak lagi muat satu baris. Yang
           dipendekkan KATANYA, bukan angkanya — angka itu justru isi
           utamanya; dan kalau yang pendek pun tidak muat, barisnya
           MEMBUNGKUS, tidak memeras. */
        @container saring-pesan (max-width: 33rem) {
            .ps-saring-baca .ps-tampil-panjang { display: none; }
            .ps-saring-baca .ps-tampil-pendek { display: inline; }
        }

        /* ===== Perbuatan massal ===== */
        .ps-massal-bungkus { padding-bottom: 0; }

        .ps-massal {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border: 1px solid #e9d5ff;
            border-radius: 14px;
            background: #faf5ff;
        }

        .ps-massal-teks { flex: 1 1 14rem; min-width: 0; line-height: 1.45; }
        .ps-massal-teks > strong { display: block; font-size: .9rem; color: var(--dsb-tinta); }

        /* Pita teksnya memakai pil bersama .ob-ket, bukan gaya sendiri —
           bentuk yang sama dengan keterangan di bawah isian di seluruh
           Orcha. Latarnya #f1f5f9 di atas #faf5ff: terbaca sebagai benda
           yang menempel pada pitanya, bukan tulisan yang mengambang di
           dalamnya.

           margin-top: 4px, bukan 6px bawaan — barisnya tepat di bawah
           "N pesan dicentang" yang bukan medan isian, jadi jaraknya
           mengikuti irama teks, bukan irama borang. */
        .ps-massal-teks > .ob-ket { margin-top: 4px; }

        .ps-massal-aksi { display: flex; flex-wrap: wrap; gap: 8px; }

        /* ===== Keadaan: lencana bertumpuk ===== */
        .ps-keadaan { display: flex; flex-direction: column; align-items: flex-start; gap: 5px; }

        .ps-umur,
        .ps-pegang {
            display: inline-flex; align-items: center; gap: 5px;
            max-width: 100%;
            font-size: .72rem; line-height: 1.2;
        }
        .ps-umur > i,
        .ps-pegang > i { flex: 0 0 auto; }

        /* Merah TUA, bukan merah terang: di atas latar putih baris yang
           terpilih maupun biru muda baris yang belum dibaca, keduanya harus
           tetap terbaca. */
        .ps-umur { color: #b91c1c; font-weight: 700; }
        /* Dipotong oleh LEBAR KOLOM, bukan oleh hitungan huruf.

           Sebelumnya namanya dipotong di PHP pada 14 huruf, jadi "Rina
           Puspitasari" tergambar "Rina Puspitasa…" DI MANA PUN — termasuk di
           lebar ponsel, tempat barisnya jadi kartu dan namanya sebenarnya
           muat utuh. Potongan yang tidak melihat ruang yang tersedia memotong
           justru di tempat yang lapang. */
        .ps-pegang {
            color: #475569;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        @media (max-width: 767.98px) {
            .ps-pegang { white-space: normal; overflow: visible; }
        }

        /* ===== Sorotan kata yang dicari =====
           Kuning yang sama dengan penanda bawaan peramban, tetapi dengan
           tinta yang DIPILIH: <mark> bawaan memakai warna teks sistem, dan di
           dalam cuplikan yang sudah abu-abu hasilnya dua warna teks berbeda
           dalam satu kalimat. */
        .ps-sorot {
            padding: 0 1px;
            border-radius: 3px;
            background: #fef08a;
            color: #1f2d3d;
        }

        /* ===== Catatan admin di baris ===== */
        .ps-catatan-baris {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            overflow-wrap: anywhere;
            margin: 6px 0 0;
            padding-top: 6px;
            border-top: 1px dashed var(--dsb-tepi);
            font-size: .76rem;
            line-height: 1.4;
            color: #7c3aed;
        }
        .ps-catatan-baris > i { margin-right: 5px; }

        .ps-kaki { padding-top: 14px; }

        /* Di layar sempit barisnya jadi kartu (aturan bawaan .dsb-tabel).
           Yang perlu diatur di sini cuma dua hal yang bawaannya salah untuk
           tabel ini: isi pesan harus selebar kartu, dan deret tombol turun ke
           bawah supaya tidak berdesakan dengan tanggalnya. */
        @media (max-width: 767.98px) {
            /* Kotak centangnya naik ke sudut kartu, bukan berdiri sebagai
               "baris data" bernama Pilih: di bentuk kartu tiap sel tergambar
               dengan judulnya, dan "Pilih: ☐" sebagai baris pertama membaca
               seperti pertanyaan yang tidak ada jawabannya. */
            .ps-daftar .ps-tabel tbody td[data-judul="Pilih"] {
                flex: 0 0 auto;
                order: -1;
            }
            .ps-daftar .ps-tabel tbody td[data-judul="Pilih"]::before { content: none; }

            .ps-daftar .ps-tabel tbody td[data-judul="Isi pesan"] { flex: 1 1 100%; }
            .ps-daftar .ps-tabel tbody td[data-judul="Aksi"] {
                flex: 1 1 100%;
                display: flex;
                justify-content: flex-end;
            }
        }
    </style>
</div>
