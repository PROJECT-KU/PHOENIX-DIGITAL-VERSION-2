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

    @php
        /* Ikonnya menyalin daftar pembatalan, yang sudah memakai lambang yang
           sama untuk keempat jenis pesanan. Ikon + warna: dua penanda, supaya
           jenis keperluan tetap terbaca oleh yang sulit membedakan warna. */
        /* IKONNYA saja yang ditulis di sini. WARNANYA tetap di partials/gaya,
           dipasang lewat data-keperluan — halaman detail pesan memakai nada
           yang sama dari aturan yang sama, dan dua salinan sejajar untuk hal
           yang sama lambat laun berbeda sendiri. Sudah ada uji yang menuntut
           keenamnya berbeda warna; salinan kedua di sini akan membuatnya
           lulus sementara layarnya sendiri sudah tidak cocok. */
        $ikonKeperluan = [
            'open_trip' => 'bi-signpost-split',
            'private_trip' => 'bi-people',
            'study_tour' => 'bi-mortarboard',
            'sewa_kendaraan' => 'bi-truck',
            'kerja_sama' => 'bi-briefcase',
            'lainnya' => 'bi-chat-dots',
        ];

        $belumDibaca = (int) ($meta['belum_dibaca'] ?? 0);

        /* adaSaringan() milik trait tidak tahu penyaring baca/belum — ia hanya
           memeriksa cari & filterStatus. Dipakai apa adanya, keadaan kosong
           pada "Belum dibaca" berbunyi "Belum ada pesan masuk" padahal yang
           terjadi semuanya SUDAH dibaca: kalimat yang salah, dan admin
           menyimpulkan formulir kontaknya rusak. */
        $adaSaringan = $this->adaSaringan() || $hanyaBelumDibaca;

        $targetMuat = 'cari,filterStatus,hanyaBelumDibaca,bersihkanSaringan,keHalaman,tandaiDibaca';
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
                            <select id="ps-keperluan" wire:model.live="filterStatus" class="dsb-isian">
                                <option value="" @selected((string) $this->filterStatus === '')>Semua keperluan</option>
                                @foreach ($pilihanKeperluan as $kunci => $label)
                                    <option value="{{ $kunci }}" @selected((string) $this->filterStatus === (string) $kunci)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Dua pilihan berdampingan, bukan kotak centang.

                             Kotak centang menyembunyikan dua hal yang justru ingin
                             diketahui admin sebelum menekannya: bahwa yang sedang
                             tampil adalah SEMUA pesan, dan bahwa masih ada sekian
                             yang belum dibaca. Angkanya dibawa dari Orcha dan tidak
                             ikut berubah oleh saringan — yang dihitung keadaan kotak
                             masuk, bukan isi halaman ini. --}}
                        <div class="dsb-medan">
                            <label class="dsb-label">Yang ditampilkan</label>
                            <div class="ps-saring-baca" role="group" aria-label="Saring pesan">
                                <button type="button" class="{{ $hanyaBelumDibaca ? '' : 'aktif' }}"
                                    aria-pressed="{{ $hanyaBelumDibaca ? 'false' : 'true' }}"
                                    wire:click="$set('hanyaBelumDibaca', false)">
                                    <i class="bi bi-inbox"></i><span>Semua</span>
                                </button>
                                <button type="button" class="{{ $hanyaBelumDibaca ? 'aktif' : '' }}"
                                    aria-pressed="{{ $hanyaBelumDibaca ? 'true' : 'false' }}"
                                    wire:click="$set('hanyaBelumDibaca', true)">
                                    <i class="bi bi-envelope-exclamation"></i><span>Belum dibaca</span>
                                    @if ($belumDibaca > 0)
                                        <span class="jumlah">{{ $belumDibaca }}</span>
                                    @endif
                                </button>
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
                <div class="pt-daftar-kepala" style="--c: {{ $hanyaBelumDibaca ? '#2563eb' : '#7c3aed' }}">
                    <div class="pt-daftar-judul">
                        <b>{{ $hanyaBelumDibaca ? 'Belum dibaca' : 'Semua pesan' }}</b>
                        <span>
                            @if (($meta['total'] ?? 0) > 0)
                                {{ number_format($meta['total'], 0, ',', '.') }} pesan
                                @if (! $hanyaBelumDibaca && $belumDibaca > 0)
                                    — {{ $belumDibaca }} di antaranya belum dibaca
                                @endif
                            @else
                                Belum ada isinya
                            @endif
                        </span>
                    </div>
                </div>

                @if (count($daftar) === 0)
                    <div class="dsb-kartu-isi">
                        <div class="dsb-kosong">
                            <span class="dsb-kosong-ikon">
                                <i class="bi {{ $adaSaringan ? 'bi-funnel' : 'bi-inbox' }}"></i>
                            </span>
                            <p class="dsb-kosong-judul">
                                {{ $adaSaringan ? 'Tidak ada yang cocok' : 'Belum ada pesan masuk' }}
                            </p>
                            <p class="dsb-kosong-ket">
                                {{ $adaSaringan
                                    ? 'Coba ganti kata pencarian, pilih keperluan lain, atau kembali ke "Semua".'
                                    : 'Pertanyaan yang dikirim lewat formulir kontak website akan muncul di sini sendiri.' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="dsb-tabel-bungkus">
                        <table class="dsb-tabel ps-tabel">
                            <thead>
                                <tr>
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
                                        $ikonKep = $ikonKeperluan[$keperluan] ?? 'bi-chat-dots';
                                        $sudah = (bool) $baris['sudah_dibaca'];
                                    @endphp

                                    {{-- Yang belum dibaca dibedakan dengan tiga penanda sekaligus:
                                         pita tebal di tepi kiri baris (.is-tanda milik bahasa rupa
                                         dasbor), latar kebiruan tipis, dan nama pengirim yang
                                         ditebalkan. Satu penanda saja tidak cukup — warna latar
                                         setipis ini hilang di layar yang terlalu terang, dan yang
                                         sulit membedakan warna hanya melihat deretan baris yang
                                         sama semua. --}}
                                    <tr wire:key="pesan-{{ $baris['id'] }}"
                                        class="ps-baris {{ $sudah ? 'sudah' : 'belum is-tanda' }}"
                                        style="--c: #2563eb">
                                        <td data-judul="Keadaan">
                                            @if ($sudah)
                                                <span class="dsb-lencana is-abu">
                                                    <i class="bi bi-check2-all"></i>Dibaca
                                                </span>
                                            @else
                                                <span class="dsb-lencana is-biru">
                                                    <i class="bi bi-envelope-fill"></i>Belum dibaca
                                                </span>
                                            @endif
                                        </td>

                                        <td data-judul="Pengirim">
                                            <a wire:navigate href="{{ route('admin.orcha.pesan.detail', $baris['id']) }}"
                                                class="dsb-tabel-utama ps-tautan">
                                                <span class="dsb-tabel-teks">
                                                    <span class="dsb-tabel-judul">{{ $baris['nama'] }}</span>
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
                                            <p class="ps-cuplik">{{ $baris['pesan'] }}</p>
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

                                                @unless ($sudah)
                                                    <button type="button" class="dsb-tabel-btn" style="--c: #d97706"
                                                        title="Tandai pesan {{ $baris['nama'] }} sudah dibaca"
                                                        wire:click="tandaiDibaca({{ $baris['id'] }})"
                                                        wire:loading.attr="disabled">
                                                        <i class="bi bi-check2"></i>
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
            .ps-saring > .dsb-medan:last-child { flex: 1 1 16rem; }
        }

        /* ===== Penyaring baca / belum =====
           Dua tombol berdempet dalam satu bingkai, supaya terbaca sebagai satu
           pilihan — bukan dua tombol terpisah yang bisa ditekan bersamaan.

           Tinggi 40px dan sudut 11px, SAMA dengan .dsb-isian di sebelahnya.
           Angka ini bukan selera: sebelumnya 38px/4px menyalin .form-control
           Bootstrap, dan di deret dsb-* ia jadi benda yang kelihatan lebih
           pendek dengan sudut lebih tajam daripada tetangganya.
           40 = 2px garis + 2x3px jarak dalam + 30px tombol. */
        .ps-saring-baca {
            display: inline-flex;
            width: 100%;
            height: 40px;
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
            .ps-tabel thead th:nth-child(1) { width: 16%; }
            .ps-tabel thead th:nth-child(2) { width: 22%; }
            .ps-tabel thead th:nth-child(3) { width: 15%; }
            .ps-tabel thead th:nth-child(4) { width: 17%; }
            .ps-tabel thead th:nth-child(5) { width: 13%; }
            .ps-tabel thead th:nth-child(6) { width: 17%; }
        }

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
        .ps-keperluan { max-width: 100%; }
        .ps-keperluan > i.bi { flex: 0 0 auto; line-height: 1; }
        .ps-keperluan > i.bi::before { display: block; }

        .ps-kaki { padding-top: 14px; }

        /* Di layar sempit barisnya jadi kartu (aturan bawaan .dsb-tabel).
           Yang perlu diatur di sini cuma dua hal yang bawaannya salah untuk
           tabel ini: isi pesan harus selebar kartu, dan deret tombol turun ke
           bawah supaya tidak berdesakan dengan tanggalnya. */
        @media (max-width: 767.98px) {
            .ps-daftar .ps-tabel tbody td[data-judul="Isi pesan"] { flex: 1 1 100%; }
            .ps-daftar .ps-tabel tbody td[data-judul="Aksi"] {
                flex: 1 1 100%;
                display: flex;
                justify-content: flex-end;
            }
        }
    </style>
</div>
