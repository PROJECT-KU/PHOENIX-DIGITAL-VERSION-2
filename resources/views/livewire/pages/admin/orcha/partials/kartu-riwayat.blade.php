{{--
    Kartu riwayat jejak audit, dipakai BERSAMA oleh layar pendaftaran dan
    layar pembatalan.

    Dijadikan satu berkas bukan demi kerapian: kartu ini sudah DUA KALI
    menggambar hal yang salah karena aturannya cuma ada di layar sebelah —
    pertama angka uang yang mentah, lalu nama kolom basis data beserta garis
    bawahnya. Keduanya tidak pernah terbaca sebagai kerusakan; ia hanya
    menampilkan hal yang salah, diam-diam, berbulan-bulan. Menyalinnya ke
    layar ketiga berarti mengulanginya untuk ketiga kalinya.

    Parameternya:
      $rwJudul  judul kartu
      $rwKode   kode pesanan yang disaring
      $rwJejak  baris jejak yang sudah diambil pemanggilnya
      $rwBuka   kartunya sedang terbuka?
      $rwTogel  nama metode Livewire yang membuka/menutupnya
      $rwId     opsional, id elemen untuk tautan dalam halaman

    Pemanggilnya WAJIB punya metode rincianJejak() — perakit rinciannya satu,
    di OrchaRincianJejak.
--}}
<style>
    .pd-jejak { container-type: inline-size; container-name: jejak-pendaftaran; }

    .pd-jejak-kisi {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        align-items: baseline;
        /* Jarak antarkolom dari PADDING sel, bukan column-gap: garis pemisah
           digambar di tiap sel, dan gap membuatnya putus-putus tepat di
           antara kolom. */
        column-gap: 0;
    }

    /* Barisnya cuma pengelompok markah: selnya yang masuk kisi, supaya jam
       dan nama berjajar lurus antarbaris. Tanpa display:contents tiap baris
       jadi kisinya sendiri dan kolomnya tidak pernah sejajar. */
    .pd-jejak-baris { display: contents; }
    .pd-jejak-baris > * { padding: .4rem 0; border-top: 1px dashed #f1f5f9; }
    .pd-jejak-baris > .pd-jejak-jam { padding-right: .75rem; }

    .pd-jejak-hari {
        grid-column: 1 / -1;
        display: flex; align-items: center; gap: .5rem;
        margin-top: .9rem; padding-bottom: .15rem;
        font-size: .72rem; font-weight: 800; letter-spacing: .04em;
        text-transform: uppercase; color: #7c3aed;
    }
    .pd-jejak-hari:first-child { margin-top: 0; }
    .pd-jejak-hari .jumlah {
        font-size: .66rem; font-weight: 700; letter-spacing: 0;
        text-transform: none; color: #94a3b8;
        background: #f5f3ff; border-radius: 999px; padding: .05rem .45rem;
    }
    /* Garis tipis mengisi sisa lebar judul hari — tanpa itu, judul pendek
       seperti "13 Desember 2026" menyisakan pita kosong selebar kartu. */
    .pd-jejak-hari .garis { flex: 1 1 auto; height: 1px; background: #ede9fe; }

    .pd-jejak-jam {
        font-size: .76rem; font-weight: 700; color: #94a3b8;
        font-variant-numeric: tabular-nums; white-space: nowrap;
    }

    .pd-jejak-teks {
        display: flex; flex-wrap: wrap; align-items: center; gap: .4rem;
        min-width: 0;
    }

    /* Nama pengubahnya MENGALIR di baris yang sama, tidak ditambat ke tepi
       kanan — dan ini pembalikan keputusan sebelumnya, dengan sebab yang
       terukur.

       Dulu ia sel kisi ketiga yang isinya didorong ke kanan, supaya lebar
       kartu terpakai sampai ujung alih-alih berhenti di sepertiga kiri. Yang
       terjadi: lebarnya memang terpakai, tetapi yang mengisi ujung ke ujung
       cuma dua benda kecil di dua tepi, dan di antaranya LUBANG. Terukur pada
       kisi 834px: 518px kosong pada baris yang tidak punya rincian, 466px
       pada baris bertermin, 191px dan 122px pada dua baris berikutnya. Itu
       bukan lebar yang terpakai; itu lubang yang dipindah dari satu sisi ke
       tengah, dan di tengah ia justru lebih terlihat.

       Sekarang semuanya satu untaian — jam, lencana, medan, lalu siapa — jadi
       sisa lebarnya jatuh di TEPI, tempat ruang kosong terbaca sebagai margin
       alih-alih sebagai sesuatu yang hilang. Yang membuat daftarnya tetap
       terbaca sebagai daftar bukan lagi kolom nama, melainkan kolom jam yang
       masih sejajar dan garis putus pemisah tiap baris.

       Yang kehilangan kolom nama adalah pemindaian "siapa mengubah apa" —
       dan itu memang bukan pekerjaan kartu ini: tabel berkolom penuhnya ada
       di layar Jejak Audit, yang tombolnya duduk tepat di bawah daftar ini. */
    .pd-jejak-oleh {
        display: inline-flex; align-items: center; gap: .3rem;
        font-size: .74rem; color: #94a3b8; white-space: nowrap;
    }
    .pd-jejak-oleh > i { color: #c4b5fd; }
    .pd-jejak-oleh .tanpa { color: #b6c0cc; font-style: italic; }

    /* Di kartu sempit kisinya dibubarkan: tiga kolom pada 320px menyisakan
       80px untuk kalimat. Patokannya lebar KARTU, bukan lebar layar —
       sidebar 300px baru muncul pada ≥1200px, jadi layar lebar belum tentu
       kartu lebar. */
    @container jejak-pendaftaran (max-width: 34rem) {
        .pd-jejak-kisi { display: block; }
        .pd-jejak-baris {
            display: flex; flex-wrap: wrap; align-items: center; gap: .4rem;
            padding: .45rem 0; border-top: 1px dashed #f1f5f9;
        }
        .pd-jejak-baris > * { padding: 0; border-top: 0; }
    }
    /* Baris tanpa nama dibedakan dengan latar bergaris putus, bukan cuma
       tulisan abu: pada daftar empat puluh baris, warna tulisan saja tidak
       cukup memisahkan "ada tetapi belum terisi" dari "sudah terisi".

       Kalimat ini sengaja tidak memakai tulisan yang tergambar di lencananya.
       Komentar di <style> sebaris IKUT terkirim sebagai isi halaman, jadi
       menyebutnya di sini membuat uji "lencana itu tidak muncul" selalu
       merah — menunjuk markah, padahal yang cocok komentarnya. */
    .pd-kursi-kosong {
        /* !important bukan kemalasan: gaya .orcha-peserta datang dari partial
           gaya.blade.php yang disisipkan SESUDAH blok ini, dan kebobotannya
           sama (0,1,0) — jadi tanpa ini urutan berkas yang menentukan, dan
           urutan itu berubah begitu partialnya dipindah. */
        border-style: dashed !important;
        background: #fafafa !important;
    }
    .pd-kursi-kosong .orcha-inisial {
        background: #f1f5f9 !important;
        color: #94a3b8 !important;
    }

    /* Rincian jejak: satu kotak tipis per medan, bukan satu untaian.

       Yang digambar di sini ekor kalimat rakitan Orcha. Sebagai untaian
       mengalir, "paket", namanya, "kategori", isinya dan seterusnya jadi satu
       pita abu panjang: mata harus mengeja titik dua untuk tahu mana nama
       medan dan mana jawabannya, dan pada baris sepanjang pendaftaran
       rombongan ia terpaksa turun ke baris kedua selebar kartu — meninggalkan
       lubang di sisi kanan baris pertama, tepat di sebelah lencananya.

       Sebagai kotak-kotak kecil ia mengalir mengisi sisa baris lencananya
       lebih dulu, dan lubang itu tidak pernah terbentuk.

       Latarnya setipis mungkin dari warna labelnya sendiri: cukup untuk
       memagari satu medan dari tetangganya, tidak cukup untuk menjadikan
       barisnya deretan tombol. Bentuk dan warnanya SAMA dengan rincian di
       daftar Jejak Audit — dua layar yang menggambar jejak yang sama dengan
       dua bentuk berbeda membuat yang membandingkannya mengira isinya juga
       berbeda. */
    .pd-jejak-rinci {
        display: inline-flex; flex-wrap: wrap; align-items: baseline; gap: 0 5px;
        min-width: 0; max-width: 100%;
        padding: 1px 7px 2px; border-radius: 7px;
        font-size: .78rem;
        background: color-mix(in srgb, var(--c, #0e7490) 7%, transparent);
        overflow-wrap: anywhere;
    }

    /* Yang diwarnai LABELnya, bukan isinya: isinya tetap tinta tegas supaya ia
       yang terbaca lebih dulu — warnanya penanda jenis, bukan isi. */
    .pd-jejak-label { color: var(--c, #0e7490); font-weight: 600; }
    .pd-jejak-nilai {
        color: var(--dsb-tinta, #1c1f26); font-weight: 700;
        /* Angka selebar sama, supaya dua baris bersebelahan bisa dibandingkan
           tanpa dieja. */
        font-variant-numeric: tabular-nums;
    }
</style>

                <div class="dsb-kartu k-12" id="{{ $rwId ?? 'bg-riwayat' }}">
                    <div class="dsb-kartu-kepala">
                        <div class="dsb-kartu-kepala-kiri">
                            <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-clock-history"></i></span>
                            <span>
                                <h2 class="dsb-kartu-judul">{{ $rwJudul }}</h2>
                                <span class="dsb-kartu-sub">Siapa mengubah apa, kapan — disaring tepat pada kode {{ $rwKode }}</span>
                            </span>
                        </div>

                        <button type="button" class="dsb-tombol is-lembut" wire:click="{{ $rwTogel }}"
                            wire:loading.attr="disabled" wire:target="{{ $rwTogel }}">
                            @if ($rwBuka)
                                <i class="bi bi-chevron-up"></i><span>Sembunyikan</span>
                            @else
                                <i class="bi bi-chevron-down"></i><span>Tampilkan riwayat</span>
                            @endif
                        </button>
                    </div>

                    @if ($rwBuka)
                        <div class="dsb-kartu-isi is-tegak">
                            {{-- Bentuk BLOK, bukan pembuka php sebaris berkurung.

                                 Pembuka sebaris berkurung di berkas ini mencuri
                                 penutup milik blok di bawahnya: 21 ribu huruf
                                 markah — termasuk seluruh kartu Ringkasan Uang
                                 dan Pembatalan — ikut tertelan sebagai PHP dan
                                 tidak pernah tergambar, tanpa satu pun galat.

                                 Nama direktifnya sengaja ditulis TANPA tanda di
                                 depannya: ditulis utuh di komentar pun ia tetap
                                 dikompilasi, dan komentar ini sendiri yang jadi
                                 pembuka tak berpenutup. Dijaga
                                 BladePhpSebarisTest. --}}
                            @php
                                $riwayatJejak = $rwJejak;
                            @endphp

                            <div wire:loading wire:target="{{ $rwTogel }}" class="text-muted small">
                                <span class="dsb-putar is-kecil me-1" aria-hidden="true"></span>Mengambil riwayat…
                            </div>

                            @php
                                /*
                                 | Dikelompokkan per hari, dan keterangannya dibersihkan
                                 | dari pengulangan.
                                 |
                                 | Orcha merakit `ringkasan` sebagai
                                 | "<aksi> (dari → ke) — kunci: nilai" (ApiController::jejak),
                                 | jadi awalannya SELALU sama dengan lencana di baris yang
                                 | sama, dan pada jejak tanpa rincian ia tidak menambah apa
                                 | pun. Yang dibuang cuma awalan yang benar-benar cocok —
                                 | kalau suatu hari Orcha mengubah bentuknya, kalimatnya
                                 | tergambar utuh, bukan hilang separuh.
                                 */
                                $riwayatPerHari = [];

                                foreach ($riwayatJejak as $satuJejak) {
                                    $waktuJejak = ! empty($satuJejak['waktu'])
                                        ? \Illuminate\Support\Carbon::parse($satuJejak['waktu'])
                                        : null;

                                    $aksiJejak = trim((string) ($satuJejak['aksi'] ?? ''));
                                    $rincianJejak = trim((string) ($satuJejak['ringkasan'] ?? ''));

                                    if ($aksiJejak !== '' && str_starts_with($rincianJejak, $aksiJejak)) {
                                        $rincianJejak = preg_replace(
                                            '/^[\s\x{2014}\x{2013}\x{00B7}\-]+/u', '',
                                            substr($rincianJejak, strlen($aksiJejak)),
                                        );
                                    }

                                    $hariJejak = $waktuJejak
                                        ? $waktuJejak->locale('id')->translatedFormat('j F Y')
                                        : ($satuJejak['waktu_teks'] ?? 'Waktu tidak tercatat');

                                    $riwayatPerHari[$hariJejak][] = [
                                        'jam' => $waktuJejak?->format('H:i')
                                            ?? \Illuminate\Support\Str::after((string) ($satuJejak['waktu_teks'] ?? ''), ', '),
                                        'aksi' => $aksiJejak,

                                        /*
                                         | Ekornya dipecah jadi medan berlabel, bukan
                                         | ditulis apa adanya.
                                         |
                                         | Perakitnya satu dengan daftar Jejak Audit
                                         | (OrchaRincianJejak). Kartu ini sudah DUA KALI
                                         | tertinggal karena aturannya cuma ada di layar
                                         | sebelah: pertama angka uang yang mentah, lalu
                                         | nama kolom beserta garis bawahnya. Keduanya
                                         | tidak pernah terbaca sebagai kerusakan — ia
                                         | hanya menampilkan hal yang salah, diam-diam.
                                         */
                                        'rincian' => $this->rincianJejak($rincianJejak),
                                        'admin' => $satuJejak['admin'] ?? null,
                                    ];
                                }
                            @endphp

                            @if ($riwayatPerHari)
                                {{-- SATU kisi untuk semua hari, bukan satu kisi per hari:
                                     kolom hanya sejajar di dalam kisinya sendiri, jadi kisi
                                     per hari membuat jam dan nama bergeser tiap ganti
                                     tanggal. --}}
                                <div class="pd-jejak">
                                <div class="pd-jejak-kisi">
                                @foreach ($riwayatPerHari as $hariJejak => $jejakSehari)
                                    <div class="pd-jejak-hari">
                                        <span>{{ $hariJejak }}</span>
                                        <span class="jumlah">{{ count($jejakSehari) }} catatan</span>
                                        <span class="garis"></span>
                                    </div>

                                    @foreach ($jejakSehari as $jejak)
                                        <div class="pd-jejak-baris">
                                            <span class="pd-jejak-jam">{{ $jejak['jam'] ?: '—' }}</span>

                                            <span class="pd-jejak-teks">
                                                <span class="dsb-lencana is-nila">{{ $jejak['aksi'] ?: '—' }}</span>

                                                @foreach ($jejak['rincian'] as $butir)
                                                    <span class="pd-jejak-rinci" style="--c: {{ $butir['warna'] }}">
                                                        @if ($butir['label'] !== '')
                                                            <span class="pd-jejak-label">{{ $butir['label'] }}</span>
                                                        @endif
                                                        <span class="pd-jejak-nilai">{{ $butir['nilai'] }}</span>
                                                    </span>
                                                @endforeach

                                                {{-- Nama pengubahnya ikut MENGALIR di baris yang sama,
                                                     bukan ditambat ke tepi kanan. Lihat alasannya di
                                                     blok gaya .pd-jejak-oleh. --}}
                                                <span class="pd-jejak-oleh">
                                                    @if (! empty($jejak['admin']))
                                                        <i class="bi bi-person-circle"></i>{{ $jejak['admin'] }}
                                                    @else
                                                        <span class="tanpa">tanpa nama</span>
                                                    @endif
                                                </span>
                                            </span>
                                        </div>
                                    @endforeach
                                @endforeach
                                </div>
                                </div>
                            @else
                                <p class="text-muted small mb-0">
                                    Belum ada jejak yang tercatat untuk kode ini — atau Orcha sedang
                                    tidak bisa dihubungi. Daftar lengkapnya ada di
                                    <a href="{{ route('admin.orcha.jejak-audit', ['kode' => $rwKode]) }}"
                                        wire:navigate>layar Jejak Audit</a>.
                                </p>
                            @endif

                            @if ($riwayatJejak)
                                <div class="pt-3 mt-1" style="border-top:1px dashed #eef2f7">
                                    <a href="{{ route('admin.orcha.jejak-audit', ['kode' => $rwKode]) }}"
                                        wire:navigate class="dsb-tombol is-lembut">
                                        <i class="bi bi-box-arrow-up-right"></i><span>Buka di Jejak Audit</span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
