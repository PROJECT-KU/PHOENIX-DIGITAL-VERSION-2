@section('title')
Peserta Find Your Journey || lemon
@stop

<div>
    {{-- Dipindahkan ke bahasa rupa dasbor (dsb-*), sebangun dengan
         Pendaftaran Trip.

         Sebelumnya layar ini memakai kartu Bootstrap mentah
         (card border-0 shadow-sm rounded-4) dengan ikon ber-gradien —
         bahasa rupa yang TIDAK dipakai layar Orcha mana pun lagi. Dua daftar
         peserta yang dibuka bergantian oleh orang yang sama dalam satu sesi
         jadi menuntut dipelajari dua kali: kotak carinya berbeda, tombolnya
         berbeda, dan keadaan kosongnya berbeda. --}}
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.partials.kartu-tab-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')

    @php
        $adaSaringan = $this->adaSaringan();
        $tabAktif = $this->tabAktif();
        $targetMuat = 'cari,filterStatus,filterRencana,setTab,bersihkanSaringan,keHalaman';
    @endphp

    <div class="dsb fyj-daftar">
        @include('livewire.pages.admin.orcha.partials.tab-calon')

        {{-- ================== KEPALA ================== --}}
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Find Your Journey</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    </span>
                    <span class="d-block">
                        Peserta kuis di website Orcha — biasanya diisi bergantian di booth pameran.
                    </span>
                </p>
            </div>

            <div class="dsb-hero-aksi">
                {{-- Unduhan mengambil SELURUH peserta yang cocok saringan,
                     bukan halaman yang tampil — itulah gunanya data ini
                     dikumpulkan. Judulnya menyebutkannya supaya admin tidak
                     mengira cuma sepuluh baris yang terbawa. --}}
                <button type="button" class="dsb-tombol is-lembut" style="--ikon: #0284c7"
                    wire:click="unduhCsv" wire:loading.attr="disabled" wire:target="unduhCsv"
                    title="Unduh seluruh peserta yang cocok saringan, bukan hanya halaman ini">
                    <i class="bi bi-download"></i>
                    <span wire:loading.remove wire:target="unduhCsv">Unduh CSV</span>
                    <span wire:loading wire:target="unduhCsv">Menyiapkan…</span>
                </button>
            </div>
        </header>

        @include('livewire.pages.admin.orcha.partials.galat-dsb')

        {{-- ================== TAB ==================
             Ketiganya menghitung KESELURUHAN, bukan halaman yang tampil.
             Yang dipakai menilai hasil pameran adalah totalnya; angka yang
             ikut berubah tiap kali saringan ditekan tidak bisa dipakai
             menjawab apa pun.

             Bentuknya kartu tab yang BISA DITEKAN — sama dengan Pendaftaran
             Trip, Pesan Kontak, Daftar Tunggu, Sewa Kendaraan, dan setiap
             daftar Orcha yang lain. Sebelumnya kartu ringkasan mati: layar
             menyebut ada 27 prospek gathering lalu membiarkan orangnya
             menebak sendiri bahwa untuk melihat ke-27 itu ia harus membuka
             pemilih "Gathering kantor" dan memilih jawaban yang bunyinya
             persis "Ya, sedang direncanakan". --}}
        <div class="dsb-rak dsb-bagian">
            <div class="k-12">
                <div class="pt-grup-deret">
                    <nav class="pt-grup" aria-label="Cara melihat daftar">
                        <div class="pt-grup-kepala">
                            <span class="pt-grup-judul">Cara melihat daftar</span>
                            <span class="pt-grup-ket">Menghitung seluruh peserta, bukan halaman ini</span>
                        </div>
                        <div class="pt-kartu-deret" style="--n: 3">
                            @foreach ([
                                ['semua', 'Semua peserta', $meta['total_peserta'] ?? null, 'bi-people-fill', '#7c3aed'],
                                ['gathering', 'Prospek gathering kantor', $meta['prospek_gathering'] ?? null, 'bi-building', '#16a34a'],
                                ['dekat', 'Mau trip < 3 bulan', $meta['trip_dekat'] ?? null, 'bi-calendar-event', '#0284c7'],
                            ] as [$kunci, $label, $angka, $ikon, $warna])
                                @php $iniAktif = $tabAktif === $kunci; @endphp
                                <button type="button" wire:click="setTab('{{ $kunci }}')" style="--c: {{ $warna }}"
                                    class="pt-kartu-tab {{ $iniAktif ? 'is-aktif' : '' }} {{ $angka === 0 ? 'is-nol' : '' }}"
                                    aria-pressed="{{ $iniAktif ? 'true' : 'false' }}">
                                    <span class="pt-kartu-ikon"><i class="bi {{ $ikon }}"></i></span>
                                    <span class="pt-kartu-teks">
                                        {{-- Angkanya hilang jadi "–", bukan "0", bila Orcha belum
                                             mengirimnya: nol yang keliru lebih buruk daripada
                                             tidak ada angka sama sekali — ia terbaca sebagai
                                             "pameran kemarin tidak menghasilkan siapa pun". --}}
                                        <span class="pt-kartu-angka">
                                            {{ $angka === null ? '–' : (999 < $angka ? '999+' : number_format($angka, 0, ',', '.')) }}
                                        </span>
                                        <span class="pt-kartu-label">{{ $label }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </nav>
                </div>
            </div>
        </div>

        {{-- ================== SARINGAN ================== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12">
                <div class="dsb-kartu-isi">
                    <div class="fyj-saring">
                        <div class="dsb-medan">
                            <label class="dsb-label">Cari orangnya</label>
                            @include('livewire.pages.admin.orcha.partials.cari', [
                                'petunjuk' => 'Nama, WhatsApp, email, instansi, atau kode voucher',
                                'rupa' => 'dsb',
                            ])
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="fyj-gathering">Gathering kantor</label>
                            <select id="fyj-gathering" wire:model.live="filterStatus" class="dsb-isian">
                                <option value="" @selected((string) $this->filterStatus === '')>Semua jawaban</option>
                                @foreach (['Ya, sedang direncanakan', 'Mungkin', 'Tidak'] as $pilihan)
                                    <option value="{{ $pilihan }}" @selected((string) $this->filterStatus === $pilihan)>{{ $pilihan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="dsb-medan">
                            <label class="dsb-label" for="fyj-rencana">Rencana trip</label>
                            <select id="fyj-rencana" wire:model.live="filterRencana" class="dsb-isian">
                                <option value="" @selected((string) $this->filterRencana === '')>Semua rencana</option>
                                @foreach (['< 3 bulan', '3–6 bulan', '> 6 bulan', 'Belum tahu'] as $pilihan)
                                    <option value="{{ $pilihan }}" @selected((string) $this->filterRencana === $pilihan)>{{ $pilihan }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($adaSaringan)
                            <div class="dsb-medan fyj-medan-bersih">
                                <label class="dsb-label">&nbsp;</label>
                                <button type="button" class="dsb-tombol is-lembut w-100" style="--ikon: #dc2626"
                                    wire:click="bersihkanSaringan">
                                    <i class="bi bi-x-circle"></i><span>Bersihkan saringan</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ================== DAFTAR ================== --}}
        <div class="dsb-rak dsb-bagian">
            <div class="dsb-kartu k-12" wire:loading.class="dsb-sedang-muat" wire:target="{{ $targetMuat }}">
                @if (count($daftar) === 0)
                    <div class="dsb-kartu-isi">
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon">
                                <i class="bi {{ $adaSaringan ? 'bi-funnel' : 'bi-compass' }}"></i>
                            </span>
                            <p class="dsb-kosong-judul">
                                {{ $adaSaringan ? 'Tidak ada yang cocok' : 'Belum ada yang mengisi kuis' }}
                            </p>
                            <p class="dsb-kosong-ket">
                                {{ $adaSaringan
                                    ? 'Coba ganti kata pencarian atau pilih jawaban lain.'
                                    : 'Peserta yang mengisi di booth akan muncul di sini sendiri.' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="dsb-tabel-bungkus">
                        <table class="dsb-tabel fyj-tabel">
                            <thead>
                                <tr>
                                    <th>Peserta</th>
                                    {{-- Dua kolom ini MENYINGKIR saat layarnya menyempit,
                                         persis seperti Pendaftaran Trip: .k-sedang hilang di
                                         bawah 992px, .k-lebar di bawah 1200px, dan keduanya
                                         kembali sebagai baris kartu di bawah 768px. Tujuh
                                         kolom yang dipertahankan sampai 768px berarti tiap
                                         kolom tinggal ±95px, dan di lebar itu tidak ada satu
                                         pun yang terbaca. Keduanya dipilih karena isinya
                                         ADA di layar rinci dan di CSV; destinasi dan rencana
                                         tidak. --}}
                                    <th class="k-sedang">Instansi</th>
                                    <th class="k-lebar">Tipe &amp; minat</th>
                                    <th>Destinasi</th>
                                    <th>Rencana</th>
                                    <th>Mengisi</th>
                                    <th class="text-end">Buka</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daftar as $baris)
                                    @php
                                        $waktu = $baris['diisi_pada'] ?? $baris['dibuat_pada'] ?? null;
                                        $urlRinci = route('admin.orcha.find-your-journey.detail', $baris['voucher']);
                                    @endphp
                                    <tr wire:key="fyj-{{ $baris['id'] }}">
                                        {{-- ===== Peserta ===== --}}
                                        <td data-judul="Peserta">
                                            <a wire:navigate href="{{ $urlRinci }}" class="dsb-tabel-utama fyj-tautan">
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ $baris['nama'] }}</span>
                                                    <span class="dsb-tabel-meta">
                                                        <span class="orcha-kode">{{ $baris['voucher'] }}</span>
                                                        <span><i class="bi bi-whatsapp"></i>{{ $baris['wa'] }}</span>
                                                    </span>
                                                    @if ($baris['email'])
                                                        <span class="dsb-tabel-samar"><i class="bi bi-envelope"></i>{{ $baris['email'] }}</span>
                                                    @endif
                                                </span>
                                            </a>

                                            {{-- Prospek gathering ditandai, bukan sekadar
                                                 ditulis di kolomnya sendiri: inilah
                                                 satu-satunya baris yang biasanya
                                                 ditindaklanjuti lebih dulu, dan kolom
                                                 tersendiri untuknya memakan lebar yang
                                                 sama untuk semua baris yang bukan itu. --}}
                                            @if (($baris['gathering'] ?? '') === 'Ya, sedang direncanakan')
                                                <span class="fyj-cip-deret">
                                                    <span class="dsb-lencana is-hijau">
                                                        <i class="bi bi-building"></i>Gathering direncanakan
                                                    </span>
                                                </span>
                                            @endif
                                        </td>

                                        {{-- ===== Instansi ===== --}}
                                        <td data-judul="Instansi" class="k-sedang">
                                            @if ($baris['instansi'])
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ $baris['instansi'] }}</span>
                                                    @if ($baris['jabatan'])
                                                        <span class="dsb-tabel-samar">{{ $baris['jabatan'] }}</span>
                                                    @endif
                                                </span>
                                            @else
                                                <span class="fyj-sel-kosong">bukan dari instansi</span>
                                            @endif
                                        </td>

                                        {{-- ===== Tipe & minat ===== --}}
                                        <td data-judul="Tipe &amp; minat" class="k-lebar">
                                            <span class="dsb-tabel-teks">
                                                {{-- Tanda hubung DIGANTI kalimat, seperti sel kosong
                                                     lain di layar ini. "—" di kolom ini pernah
                                                     terbaca sebagai sel yang gagal dimuat, dan di
                                                     sini ia justru menempati baris paling tebal
                                                     dalam selnya. --}}
                                                @if ($baris['tipe'] ?? '')
                                                    <span class="dsb-tabel-judul">{{ $baris['tipe'] }}</span>
                                                @else
                                                    <span class="fyj-sel-kosong">tipenya tidak tercatat</span>
                                                @endif
                                                @if ($baris['minat'] ?? [])
                                                    {{-- DUA chip, sisanya dihitung.

                                                         Lima chip dalam kolom selebar 130px
                                                         tergambar lima baris, dan barisnya
                                                         menaikkan tinggi SELURUH baris tabel
                                                         jadi dua kali lipat — terukur 230px
                                                         pada tangkapan `fyj` di 1280. Minat
                                                         lengkapnya tetap ada di layar rinci
                                                         dan di berkas CSV; yang dibaca di
                                                         daftar cuma "kira-kira ke mana". --}}
                                                    @php
                                                        $minatTampil = array_slice($baris['minat'], 0, 2);
                                                        $minatSisa = count($baris['minat']) - count($minatTampil);
                                                    @endphp
                                                    <span class="dsb-chip-deret">
                                                        @foreach ($minatTampil as $minat)
                                                            <span class="dsb-chip">{{ $minat }}</span>
                                                        @endforeach
                                                        @if ($minatSisa > 0)
                                                            <span class="dsb-chip fyj-chip-sisa"
                                                                title="{{ implode(', ', $baris['minat']) }}">+{{ $minatSisa }} lagi</span>
                                                        @endif
                                                    </span>
                                                @else
                                                    <span class="fyj-sel-kosong">minatnya tidak diisi</span>
                                                @endif
                                            </span>
                                        </td>

                                        {{-- ===== Destinasi =====
                                             Wilayah = hasil rute dari jawaban kuis;
                                             tempat = satu lokasi yang dipilih peserta di
                                             wilayah itu. Keduanya bisa kosong: peserta
                                             lama mengisi sebelum pertanyaan ini ada.
                                             Kosong disebutkan SEBABNYA, bukan ditandai
                                             '—' saja — tanda hubung di kolom ini pernah
                                             terbaca sebagai sel yang gagal dimuat. --}}
                                        <td data-judul="Destinasi">
                                            @if (($baris['wilayah'] ?? '') !== '')
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ $baris['wilayah'] }}</span>
                                                    @if (($baris['tempat'] ?? '') !== '')
                                                        <span class="dsb-tabel-meta">
                                                            <span><i class="bi bi-pin-map"></i>{{ $baris['tempat'] }}</span>
                                                        </span>
                                                    @endif
                                                </span>
                                            @else
                                                <span class="fyj-sel-kosong">mengisi sebelum kuis punya destinasi</span>
                                            @endif
                                        </td>

                                        {{-- ===== Rencana ===== --}}
                                        <td data-judul="Rencana">
                                            @if (($baris['rencana'] ?? '') === '< 3 bulan')
                                                <span class="dsb-lencana is-merah"><i class="bi bi-hourglass-split"></i>&lt; 3 bulan</span>
                                            @elseif ($baris['rencana'])
                                                <span class="dsb-lencana is-abu">{{ $baris['rencana'] }}</span>
                                            @else
                                                <span class="fyj-sel-kosong">rencananya belum diisi</span>
                                            @endif
                                        </td>

                                        {{-- ===== Mengisi ===== --}}
                                        <td data-judul="Mengisi">
                                            @if ($waktu)
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ \Carbon\Carbon::parse($waktu)->locale('id')->translatedFormat('d M Y') }}</span>
                                                    <span class="dsb-tabel-samar">{{ \Carbon\Carbon::parse($waktu)->format('H:i') }} WIB</span>
                                                </span>
                                            @else
                                                <span class="fyj-sel-kosong">waktunya tidak tercatat</span>
                                            @endif
                                        </td>

                                        {{-- ===== Buka ===== --}}
                                        <td data-judul="Buka" class="text-end">
                                            {{-- Bentuknya SAMA dengan Pendaftaran Trip: tombol
                                                 ikon 34px di dalam .dsb-tabel-aksi, bukan pil
                                                 berlabel. Dua daftar yang dibuka orang yang sama
                                                 dalam satu sesi tidak boleh menuntut dipelajari
                                                 dua kali — dan pil berlabel "Buka" memakan kolom
                                                 selebar 9% yang di sini lebih berguna untuk nama
                                                 destinasi. Ikonnya pun ikon yang sama: yang
                                                 dibuka memang orangnya. --}}
                                            <span class="dsb-tabel-aksi">
                                                <a wire:navigate href="{{ $urlRinci }}" class="dsb-tabel-btn"
                                                    title="Lihat jawaban kuis {{ $baris['nama'] }}">
                                                    <i class="bi bi-person-lines-fill"></i>
                                                </a>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- Kaki penomoran HANYA saat ada barisnya.

                     Diukur: dengan daftar kosong, partial paginasi tidak
                     menggambar apa pun, dan yang tersisa kotak berisi padding
                     18px di bawah keadaan kosong — satu lubang di tata letak
                     tepat di layar yang sudah menyatakan "tidak ada apa-apa".
                     Ketahuan oleh `wadahKosong: 1`, bukan oleh mata. --}}
                @if (count($daftar) > 0)
                    <div class="dsb-kartu-isi fyj-kaki">
                        @include('livewire.pages.admin.orcha.partials.paginasi')
                    </div>
                @endif
            </div>
        </div>
    </div>

    <style>
        /* Saringan: pencarian mengambil sisa lebar, dua pemilih berdampingan.
           Di ponsel semuanya selebar penuh — tiga kontrol sebaris di 390px
           menyisakan ±110px masing-masing, dan "Ya, sedang direncanakan"
           tidak terbaca sama sekali di lebar itu. */
        .fyj-daftar .fyj-saring {
            display: grid; gap: 12px;
            grid-template-columns: 1fr;
        }
        @media (min-width: 768px) {
            .fyj-daftar .fyj-saring { grid-template-columns: 2fr 1fr 1fr; }
            .fyj-daftar .fyj-medan-bersih { grid-column: 1 / -1; justify-self: start; min-width: 220px; }
        }
        @media (min-width: 1200px) {
            .fyj-daftar .fyj-saring { grid-template-columns: 2fr 1fr 1fr auto; }
            .fyj-daftar .fyj-medan-bersih { grid-column: auto; min-width: 200px; }
        }

        /* Sama persis dengan .pd-tautan di Pendaftaran Trip, termasuk warna
           sorotnya: dua daftar yang dibuka orang yang sama dalam satu sesi
           tidak boleh memberi isyarat "bisa diklik" yang berbeda. */
        .fyj-daftar .fyj-tautan { text-decoration: none; color: inherit; display: block; }
        .fyj-daftar .fyj-tautan:hover .dsb-tabel-judul { color: #4f46e5; }
        .fyj-daftar .fyj-cip-deret { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 6px; }
        .fyj-daftar .fyj-kaki { padding-top: 10px; }

        /* Kartu tab ganjil yang terakhir mengisi sisa barisnya.

           Tiga kartu di 390px dibagi dua kolom oleh gaya bersama, jadi kartu
           ketiga duduk sendirian dengan petak kosong selebar kartu di
           sebelahnya — lubang yang `wadahKosong` tidak menangkap karena
           petak itu memang tidak ada, bukan kotak yang kosong. Dilebarkan,
           bukan dipaksa tiga sebaris: "Prospek gathering kantor" di kolom
           98px melipat tiga baris dan menaikkan tinggi ketiganya. */
        @media (max-width: 767.98px) {
            .fyj-daftar .pt-kartu-deret > :last-child:nth-child(odd) { grid-column: 1 / -1; }
        }
        /* Chip penghitung dibedakan supaya tidak terbaca sebagai nama minat
           bernama "+3 lagi" — judulnya memuat daftar lengkapnya. */
        .fyj-daftar .fyj-chip-sisa { background: #fff; border: 1px dashed #cbd5e1; color: #64748b; }

        /* Teks pengganti sel kosong TIDAK boleh memakai .dsb-tabel-samar.
           Kelas itu sengaja `display:none` di ≥1200px — ia untuk keterangan
           TAMBAHAN (email, jabatan, jam) yang boleh hilang saat kolomnya
           sempit. Dipakai untuk kalimat pengganti, sel yang datanya kosong
           tergambar BENAR-BENAR kosong di layar desktop: lubang di tabel,
           dan `wadahKosong` pun tidak menangkapnya karena teksnya ada di DOM.
           Ketahuan dengan membaca gaya bersamanya, bukan dari angka. */
        .fyj-daftar .fyj-sel-kosong {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: .76rem; color: #94a3b8; font-style: italic;
        }

        /* Lebar kolom DIPATOK lagi, dan kali ini dari UKURAN.

           Sempat dilepas dengan alasan yang masuk akal: tombol "Buka" tidak
           lagi berlabel, jadi patokan lama yang memerasnya jadi 9% tinggal
           menyisakan ruginya. Yang keliru kesimpulannya — tanpa patokan,
           tata letak otomatis membagi tujuh kolom menurut kata TERPANJANG
           tiap kolom, bukan menurut yang perlu terbaca.

           Terukur pada tangkapan `fyj` di 1280 (tabelnya 878px): kolom
           Instansi dapat ±70px dan "Dinas Pariwisata Kabupaten Banyuwangi"
           tergambar enam baris dengan kata dipenggal di tengah —
           "Pariwisat / a", "Kabupat / en". Kolom Destinasi dapat ±85px dan
           "Nusa Tenggara Timur & sekitarnya" ikut pecah jadi "sekitarny /
           a". Barisnya setinggi 230px demi dua kolom yang sebenarnya cuma
           butuh 150px. Ketujuh angka melaporkan BERSIH — penggalan kata di
           tengah bukan gulir, bukan tumpang tindih, dan bukan sel kosong.

           Persennya dihitung dari lebar yang benar-benar dibutuhkan isinya,
           bukan dibagi rata: tombol 34px + padding sel 20px = 54px (7%),
           tanggal "28 Des 2026" yang tidak boleh pecah ±85px (12%), lencana
           rencana terpanjang "3–6 bulan" ±78px (11%). Sisanya 70% untuk
           empat kolom bertulisan. */
        @media (min-width: 768px) {
            .fyj-daftar .fyj-tabel { table-layout: fixed; }

            /* Tanggalnya tidak boleh pecah dua baris: "16 Des / 2026"
               menaikkan tinggi SELURUH baris demi satu kata.

               nowrap-nya di ISI selnya, BUKAN di selnya. Dipasang di sel, ia
               ikut mengunci kalimat pengganti saat waktunya tidak tercatat —
               dan kalimat itu lebih lebar daripada kolomnya. Terukur pada
               tangkapan `fyj` di 1280: "waktunya tidak tercatat" terpotong
               jadi "waktunya tidak ter" tepat di tepi kolom, menerus ke bawah
               tombol. Ketujuh angka melaporkan BERSIH — teks terpotong bukan
               gulir dan bukan tumpang tindih. */
            .fyj-daftar .fyj-tabel td[data-judul="Buka"] { white-space: nowrap; }
            .fyj-daftar .fyj-tabel td[data-judul="Mengisi"] .dsb-tabel-judul,
            .fyj-daftar .fyj-tabel td[data-judul="Mengisi"] .dsb-tabel-samar { white-space: nowrap; }

            /* break-word, BUKAN anywhere.

               `anywhere` memenggal kata begitu baris pertama penuh, tanpa
               menunggu kata itu memang lebih lebar daripada kolomnya — itu
               yang membuat "Banyuwangi" jadi "Banyuwang / i" di kolom yang
               sebenarnya cukup. `break-word` memenggal hanya sebagai jalan
               terakhir. Surel dan kode voucher tetap boleh dipenggal di mana
               saja: keduanya satu kata panjang tanpa spasi, dan tanpa itu
               merekalah yang melebarkan tabelnya. */
            .fyj-daftar .fyj-tabel td { overflow-wrap: break-word; }
            .fyj-daftar .fyj-tabel td .dsb-tabel-samar,
            .fyj-daftar .fyj-tabel td .orcha-kode { overflow-wrap: anywhere; }
        }

        /* Lebar kolom DIPATOK lagi, dan kali ini dari UKURAN.

           Sempat dilepas dengan alasan yang masuk akal: tombol "Buka" tidak
           lagi berlabel, jadi patokan lama yang memerasnya jadi 9% tinggal
           menyisakan ruginya. Yang keliru kesimpulannya — tanpa patokan, tata
           letak otomatis membagi kolom menurut kata TERPANJANG tiap kolom,
           bukan menurut yang perlu terbaca.

           Terukur pada tangkapan `fyj` di 1280 (tabelnya 878px): kolom
           Instansi dapat ±70px dan "Dinas Pariwisata Kabupaten Banyuwangi"
           tergambar enam baris dengan kata dipenggal di tengah —
           "Pariwisat / a", "Kabupat / en". Kolom Destinasi dapat ±85px dan
           "Nusa Tenggara Timur & sekitarnya" ikut pecah jadi "sekitarny / a".
           Barisnya setinggi 230px demi dua kolom yang sebenarnya cuma butuh
           150px. Ketujuh angka melaporkan BERSIH — penggalan kata di tengah
           bukan gulir, bukan tumpang tindih, dan bukan sel kosong.

           SATU PITA SATU DAFTAR PERSEN, dan tiap daftar berjumlah 100 sendiri.
           Kolom yang disembunyikan .k-lebar / .k-sedang tidak boleh ikut
           dihitung: persen yang berjumlah 130 dibagi ulang oleh peramban
           menurut perbandingannya, jadi angka yang ditulis berhenti berarti
           apa pun. `PenjagaLebarKolomFyj` di OrchaFindYourJourneyTest
           memeriksa penjumlahannya.

           Angkanya dihitung dari lebar yang benar-benar dibutuhkan isinya,
           bukan dibagi rata: tombol 34px + padding sel 20px = 54px, tanggal
           "28 Des 2026" yang tidak boleh pecah ±85px, lencana rencana
           terpanjang "3–6 bulan" ±78px. */
        @media (min-width: 1200px) {
            .fyj-daftar .fyj-tabel thead th:nth-child(1) { width: 22%; }  /* Peserta */
            .fyj-daftar .fyj-tabel thead th:nth-child(2) { width: 17%; }  /* Instansi */
            .fyj-daftar .fyj-tabel thead th:nth-child(3) { width: 15%; }  /* Tipe & minat */
            .fyj-daftar .fyj-tabel thead th:nth-child(4) { width: 17%; }  /* Destinasi */
            .fyj-daftar .fyj-tabel thead th:nth-child(5) { width: 10%; }  /* Rencana */
            .fyj-daftar .fyj-tabel thead th:nth-child(6) { width: 12%; }  /* Mengisi */
            .fyj-daftar .fyj-tabel thead th:nth-child(7) { width: 7%; }   /* Buka */
        }
        /* Tipe & minat (.k-lebar) menyingkir: enam kolom membagi 100 sendiri. */
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .fyj-daftar .fyj-tabel thead th:nth-child(1) { width: 26%; }
            .fyj-daftar .fyj-tabel thead th:nth-child(2) { width: 20%; }
            .fyj-daftar .fyj-tabel thead th:nth-child(4) { width: 20%; }
            .fyj-daftar .fyj-tabel thead th:nth-child(5) { width: 12%; }
            .fyj-daftar .fyj-tabel thead th:nth-child(6) { width: 14%; }
            .fyj-daftar .fyj-tabel thead th:nth-child(7) { width: 8%; }
        }
        /* Instansi (.k-sedang) ikut menyingkir: tinggal lima kolom. */
        @media (min-width: 768px) and (max-width: 991.98px) {
            /* min-width 720px bawaan DILEPAS di pita ini.

               Angka itu dipasang di gaya bersama untuk tabel delapan kolom;
               di sini kolomnya tinggal lima dan 720px lebih lebar daripada
               kartunya sendiri (±684px di layar 768). Akibatnya terukur pada
               tangkapan `fyj` di 768: kolom "Buka" beserta tombolnya
               terpotong di tepi kanan kartu, dan baru bisa dijangkau dengan
               menggulir tabelnya ke samping — satu-satunya jalan keluar dari
               baris itu disembunyikan di balik gulir yang tidak ada
               tandanya. Ketujuh angka melaporkan BERSIH: gulirnya terjadi DI
               DALAM .dsb-tabel-bungkus, yang memang dibolehkan. */
            .fyj-daftar .fyj-tabel { min-width: 0; }
            .fyj-daftar .fyj-tabel thead th:nth-child(1) { width: 34%; }
            .fyj-daftar .fyj-tabel thead th:nth-child(4) { width: 26%; }
            .fyj-daftar .fyj-tabel thead th:nth-child(5) { width: 14%; }
            .fyj-daftar .fyj-tabel thead th:nth-child(6) { width: 17%; }
            .fyj-daftar .fyj-tabel thead th:nth-child(7) { width: 9%; }
        }

        /* Di bawah 768px tabelnya jadi kartu — titik potong yang SAMA dengan
           Pendaftaran Trip, dan bentuk yang sama pula.

           Dua hal diperbaiki sekaligus di sini, dan keduanya cacat terukur:

           1. Titik potongnya dulu 992px, jadi antara 768 dan 991 layar ini
              sudah berbentuk kartu sementara setiap daftar Orcha lain masih
              berbentuk tabel. Di tablet yang sama, dua daftar yang dibuka
              bergantian tergambar dua rupa.

           2. Bentuk kartunya dulu petak dua kolom `1fr auto`, dan kolom
              `auto` itu yang merusaknya: lebarnya ditentukan isi TERLEBAR —
              deret chip minat yang boleh melipat punya lebar maksimum
              sebesar JUMLAH seluruh chip-nya. Terukur pada tangkapan `fyj`
              di 390px: kolom kanan mengambil ±250px, kolom kiri tinggal
              ±20px, dan "Sekolah Tinggi Ilmu Pariwisata Nusantara
              Yogyakarta" tergambar SATU HURUF PER BARIS setinggi ±900px,
              dengan judul kolom saling menimpa jadi "INSTANSITIPE & MINAT".
              Ketujuh angka melaporkan BERSIH: tidak ada gulir mendatar
              (petaknya memang muat), dan kotak judul yang bertindihan itu
              anak dari sel yang berbeda, bukan saudara sebaris.

           Bentuk penggantinya flex yang membungkus, sama seperti Pendaftaran
           Trip: tiap sel `flex: 0 1 auto` dengan `min-width: 0`, jadi tidak
           ada satu pun sel yang bisa memeras tetangganya. */
        @media (max-width: 767.98px) {
            .fyj-daftar .fyj-tabel tbody tr {
                display: flex; flex-wrap: wrap; align-items: center; gap: 7px 10px;
            }
            .fyj-daftar .fyj-tabel tbody td {
                display: block; padding: 0; flex: 0 1 auto; min-width: 0;
            }
            /* Judul kolom dilepas, seperti di Pendaftaran Trip: isinya sudah
               menyebut dirinya sendiri, dan tujuh label huruf besar memakan
               tujuh baris penuh untuk mengulang yang sudah jelas. Kalimat
               pengganti sel kosong pun ditulis supaya berdiri sendiri —
               "rencananya belum diisi", bukan "belum diisi". */
            .fyj-daftar .fyj-tabel tbody td[data-judul]::before { content: none; }

            /* Tiga sel bertulisan panjang selebar kartu; sisanya berderet di
               baris terakhir bersama tombolnya. */
            .fyj-daftar .fyj-tabel tbody td[data-judul="Peserta"],
            .fyj-daftar .fyj-tabel tbody td[data-judul="Instansi"],
            /* "&" APA ADANYA di dalam <style>, bukan &amp;.

               Isi <style> adalah teks mentah: peramban tidak mengurai entitas
               HTML di dalamnya, jadi `[data-judul="Tipe &amp; minat"]`
               mencari atribut yang isinya benar-benar lima huruf "&amp;" —
               dan tidak pernah cocok dengan apa pun. Aturannya diam saja,
               tanpa galat, dan selnya kembali ke `flex: 0 1 auto`. */
            .fyj-daftar .fyj-tabel tbody td[data-judul="Tipe & minat"] { flex: 1 1 100%; }
            .fyj-daftar .fyj-tabel tbody td[data-judul="Destinasi"] { flex: 1 1 11rem; }
            .fyj-daftar .fyj-tabel tbody td[data-judul="Buka"] { flex: 0 0 auto; margin-left: auto; }
        }

    </style>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
