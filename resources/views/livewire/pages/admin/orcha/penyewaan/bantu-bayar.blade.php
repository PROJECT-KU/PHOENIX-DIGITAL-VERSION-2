@section('title')
Bantu Bayar Sewa || lemon
@stop

<div class="page-heading">
    <style>
        .sw-bantu-halaman .sw-tautan-borang { margin-top: 14px; padding-top: 14px; border-top: 1px solid #eef2f7; }
        /* Panel hasilnya sendiri digayakan bayar-gaya, satu salinan untuk dua
           layar. Yang tinggal di sini cuma jaraknya dari borang di atasnya —
           satu-satunya hal yang memang berbeda antara kedua layar. */
        .sw-bantu-halaman .sw-hasil-tautan { margin-top: 14px; }
        .sw-bantu-halaman .sw-kaki-borang {
            display: flex; flex-wrap: wrap; align-items: center; gap: 12px;
            margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--dsb-tepi);
        }
        .sw-bantu-halaman .sw-kaki-ket {
            flex: 1 1 16rem; min-width: 0; margin: 0;
            font-size: .82rem; line-height: 1.55; color: var(--dsb-redup);
        }
        .sw-bantu-halaman .sw-kaki-aksi { display: flex; gap: 8px; margin-left: auto; }
        .sw-bantu-halaman .sw-lipat { display: contents; }

        /* Ringkasan pesanan: siapa, unit apa, dan berapa sisanya — tiga hal
           yang ditanyakan admin sebelum menyebut angka lewat telepon. Tanpa
           ini halaman Bantu bayar berdiri tanpa menyebut pesanan siapa, dan
           admin yang membuka dua tab tidak punya cara membedakannya. */
        .sw-bantu-halaman .sw-ringkas {
            display: grid; gap: 10px 18px; margin-bottom: 4px;
        }
        @media (min-width: 768px) {
            .sw-bantu-halaman .sw-ringkas { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        .sw-bantu-halaman .sw-ringkas-sel {
            display: grid; gap: 2px; min-width: 0;
            padding: 12px 14px; border-radius: 12px;
            border: 1px solid var(--dsb-tepi); background: #fff;
        }
        .sw-bantu-halaman .sw-ringkas-sel span {
            font-size: .72rem; font-weight: 800; letter-spacing: .05em;
            text-transform: uppercase; color: var(--dsb-redup);
        }
        /* ===== Kartu "uangnya sudah masuk" =====
           Kepala + ajakan sebaris selama muat, membungkus di ponsel. Tombolnya
           seukuran isinya, tidak melar: satu tindakan utama per layar sudah
           dipakai "Buatkan tautannya" di kartu atas, dan dua tombol selebar
           kartu membuat keduanya berhenti berarti. */
        .sw-bantu-halaman .sw-masuk-kepala {
            display: flex; flex-wrap: wrap; gap: 10px 14px; align-items: center;
        }
        .sw-bantu-halaman .sw-masuk-teks { flex: 1 1 16rem; min-width: 0; }
        .sw-bantu-halaman .sw-masuk-judul {
            margin: 0; font-size: .95rem; font-weight: 800; color: var(--dsb-tinta);
        }
        .sw-bantu-halaman .sw-masuk-ket {
            margin: 4px 0 0; font-size: .8rem; line-height: 1.55; color: var(--dsb-redup);
        }
        .sw-bantu-halaman .sw-masuk-ket strong { color: var(--dsb-tinta); }

        @media (max-width: 575.98px) {
            .sw-bantu-halaman .sw-masuk-kepala > .dsb-tombol {
                width: 100%; justify-content: center;
            }
        }

        .sw-bantu-halaman .sw-ringkas-sel b {
            font-size: .95rem; font-weight: 800; font-variant-numeric: tabular-nums;
            overflow-wrap: anywhere;
        }
        /* Kalimat dan tombolnya sebaris, tombol di kanan. Tanpa ini kaki
           kartu punya kalimat selebar penuh lalu tombol menggantung
           sendirian di bawahnya — sisa putih di kanan kalimat persis
           selebar tombol yang baru saja dipindahkan ke bawahnya. */
        .sw-bantu-halaman .sw-kaki-borang {
            display: flex; align-items: center; justify-content: space-between;
            gap: 14px; flex-wrap: wrap;
        }
        .sw-bantu-halaman .sw-kaki-borang > .sw-kaki-ket { flex: 1 1 18rem; min-width: 0; }

        @media (max-width: 575.98px) {
            .sw-bantu-halaman .sw-kaki-aksi { width: 100%; margin-left: 0; }
            .sw-bantu-halaman .sw-kaki-aksi > .dsb-tombol { flex: 1 1 auto; justify-content: center; }
        }
    </style>

    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.orcha.partials.gaya')
    @include('livewire.pages.admin.orcha.penyewaan.partials.bayar-gaya')

    <div class="dsb sw-bantu-halaman">
        @if ($galat)
            @include('livewire.pages.admin.orcha.partials.galat-dsb', ['galat' => $galat])
        @endif

        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-hero-judul">Bantu bayar</h1>
                <p class="dsb-hero-ket">
                    Jawab "bayarnya ke mana" untuk pesanan
                    <strong>{{ $sewa['kode'] ?? '—' }}</strong>, lalu kirim jawabannya
                    lewat percakapan yang sedang berjalan.
                </p>
            </div>
            <div class="dsb-hero-aksi">
                <a href="{{ $this->tautanRincian() }}" wire:navigate class="dsb-tombol is-lembut"
                    style="--ikon: #64748b">
                    <i class="bi bi-arrow-left"></i><span>Buka rinciannya</span>
                </a>
            </div>
        </header>

        <div class="dsb-kartu">
            <div class="dsb-kartu-isi">
                <div class="sw-ringkas">
                    <div class="sw-ringkas-sel">
                        <span>Penyewa</span>
                        <b>{{ $sewa['nama'] ?? '—' }}</b>
                    </div>
                    <div class="sw-ringkas-sel">
                        <span>Unit</span>
                        <b>{{ data_get($sewa, 'kendaraan.sebutan') ?: data_get($sewa, 'kendaraan.nama', '—') }}</b>
                    </div>
                    <div class="sw-ringkas-sel">
                        <span>Sisa tagihan</span>
                        <b>{{ $sewa['tagihan']['sisa_teks'] ?? '—' }}</b>
                    </div>
                </div>

        @if (! $dokuHidup && ! $rekening)
            {{-- Keadaan yang dulu ditangani dengan MENOLAK membuka borangnya.
                 Di halaman sendiri menolak berarti halaman kosong tanpa
                 penjelasan, jadi halaman ini menyebutkan apa yang hilang dan
                 apa yang masih bisa dikerjakan — uangnya tetap bisa diterima,
                 yang hilang cuma cara memberitahukannya dari sini. --}}
            <div class="dsb-kosong">
                <span class="dsb-kosong-ikon"><i class="bi bi-wallet2"></i></span>
                <p class="dsb-kosong-judul">Belum ada cara bayar yang aktif</p>
                <p class="dsb-kosong-ket">
                    Nomor rekening belum disetel di Orcha dan pembayaran lewat DOKU sedang
                    dimatikan. Uang yang sudah diterima tetap bisa dicatat di bawah — menerima
                    uang tidak menunggu satu pun jalur bayar hidup.
                </p>
            </div>
        @else
        {{-- sw-bayar-blok: pembungkus yang dituju gaya bersamanya di
             partials/bayar-gaya.blade.php — berkas yang sama dengan yang
             dipakai "Catat Sewa". Dua layar yang menagih hal yang sama
             dengan bentuk yang berbeda akan menyimpang diam-diam. --}}
        <div class="sw-bayar-blok">
            <div class="row g-3">
                {{-- Pemilih dan ANGKANYA bersebelahan, sama persis dengan
                     "Catat Sewa": admin membacakannya lewat telepon sambil
                     mengganti pilihan, dan angka yang pindah tempat tiap
                     kali membuatnya berhenti di tengah kalimat untuk
                     mencarinya lagi. Sebelum ini kolom kanan di sini
                     KOSONG — pemilihnya 5 dari 12 kolom, sisanya putih. --}}
                <div class="col-12">
                  <div class="sw-ditagih">
                    <div class="sw-ditagih-medan">
                    {{-- Pilihannya BERDERET, bukan di dalam kotak pilih — bentuk
                         yang sama dengan Catat Sewa, dan kenapanya ada di sana.
                         Teksnya disusun pilihanJenis(); yang di sini menyebut
                         "seluruh sisanya" dan "termin berikutnya" karena di
                         halaman ini pembayarannya mungkin sudah berjalan. --}}
                    <span class="dsb-label" id="sw-tautan-jenis-label">Yang ditagih <span class="dsb-wajib">*</span></span>
                    <div class="sw-jenis" role="group" aria-labelledby="sw-tautan-jenis-label">
                        @foreach ($this->pilihanJenis() as $pilih)
                            <button type="button"
                                data-jenis="{{ $pilih['nilai'] }}"
                                class="sw-jenis-pil{{ $tautanJenis === $pilih['nilai'] ? ' is-pilih' : '' }}"
                                aria-pressed="{{ $tautanJenis === $pilih['nilai'] ? 'true' : 'false' }}"
                                aria-label="{{ $pilih['aria'] }}"
                                wire:click="$set('tautanJenis', '{{ $pilih['nilai'] }}')">
                                <b>{{ $pilih['judul'] }}</b>
                                <small>{{ $pilih['ket'] }}</small>
                            </button>
                        @endforeach
                    </div>
                    </div>

                    {{-- Kartu nominal: ia yang MENANYAKAN sekaligus MENJAWAB
                         pada jenis "sebagian". Dua petak untuk satu angka —
                         kartu yang cuma menulis "sebutkan di bawah" dan isian
                         terpisah di bawahnya — sudah dicoba dan meninggalkan
                         482px kosong di sebelahnya. --}}
                    <div class="sw-ditagih-angka">
                        <span class="sw-ditagih-label">
                            Nominalnya
                            @if ($tautanJenis === 'sebagian')<span class="dsb-wajib">*</span>@endif
                        </span>
                        @if ($tautanJenis === 'sebagian')
                            <div class="orcha-rupiah">
                                <label class="visually-hidden" for="sw-tautan-nominal">Berapa yang ditagih</label>
                                <input id="sw-tautan-nominal" type="text" inputmode="numeric"
                                    class="dsb-isian @error('tautanNominal') is-galat @enderror"
                                    wire:model.blur="tautanNominal" value="{{ $tautanNominal }}"
                                    placeholder="mis. 250.000">
                            </div>
                            @error('tautanNominal')<span class="dsb-galat">{{ $message }}</span>@enderror
                        @else
                            <b>{{ $this->nominalDitagihTautan() ?? '—' }}</b>
                            {{-- Dari mana angka itu — TIGA keadaan, bukan satu.

                                 Bentuk lamanya "dari {total}" untuk semua uang
                                 muka, dan itu benar selama angkanya memang
                                 persentase dari total. Salah begitu yang
                                 ditagih KEKURANGAN uang muka: Rp 1.000.000
                                 bukan bagian dari Rp 5.000.000 melainkan sisa
                                 dari Rp 1.500.000. Kalimatnya di
                                 MemakaiTitipanPemesan, bersama layar trip. --}}
                            @if ($asal = $this->asalNominal())
                                <small>{{ $asal }}</small>
                            @endif
                        @endif
                    </div>

                    {{-- ===== Titipan saldo penyewa =====

                         DI SINI, bukan cuma di halaman rincian: halaman inilah
                         tempat tagihannya dibuat. Admin yang lupa membuka
                         rinciannya lebih dulu menerbitkan tagihan sebesar uang
                         muka penuh walaupun titipannya cukup — dan penyewa
                         membayar uang yang sebenarnya sudah ia serahkan.

                         Selebar kedua kolom (.sw-ditagih-ket mengisi grid-nya),
                         tepat di bawah angka yang ia ubah: tawaran yang
                         tergambar jauh dari angkanya dibaca sebagai catatan
                         kaki, bukan sebagai sesuatu yang bisa ditekan.

                         Markupnya sama persis dengan Bantu Bayar trip, dan
                         gayanya satu berkas — bukan dua salinan. --}}
                    @php
                        $titipan = $this->titipanPemesan();
                        [$awal, $tengah, $akhir] = $this->kalimatTitipan();
                    @endphp

                    @if ($this->tawariPakaiTitipan())
                        <div class="sw-ditagih-ket pb-pita pb-titipan">
                            <i class="bi bi-wallet2"></i>
                            {{-- Dua bentuk kalimat, dirakit di komponennya:
                                 kalau seluruh titipannya muat, angkanya
                                 disebut SEKALI. Bentuk yang mengulangnya
                                 terpotret di 1280px — satu angka uang yang
                                 sama dua kali dalam satu kalimat membuat
                                 pembacanya berhenti mencari bedanya. --}}
                            <span class="pb-pita-utama">
                                {{ $awal }}
                                <strong>{{ $titipan['nominal_teks'] ?? '' }}</strong>
                                @if ($tengah !== '')
                                    {{ $tengah }}
                                    <strong>{{ $titipan['bisa_dipakai_teks'] ?? '' }}</strong>
                                @endif
                                {{ $akhir }}
                            </span>
                            {{-- Satu tombol, satu arti: pakai sebanyak yang
                                 muat. Nominal sebagian tetap di halaman
                                 rincian, tempat kotak isian dan riwayat
                                 titipannya ada — tiga hal yang tidak muat di
                                 sebuah pita, dan yang dibutuhkan justru saat
                                 admin sedang TIDAK di telepon. --}}
                            <button type="button"
                                class="dsb-tombol is-lembut pb-titipan-aksi pcek-konfirmasi"
                                data-action="pakaiTitipan"
                                data-title="Pakai titipan untuk pesanan ini?"
                                data-text="{{ $titipan['bisa_dipakai_teks'] ?? '' }} dari titipan {{ addslashes($sewa['nama'] ?? '') }} akan dicatat sebagai pembayaran sewa ini, dan tagihan yang Anda buat sesudah ini tinggal kekurangannya. Tidak ada uang yang berpindah rekening."
                                data-confirm="Ya, pakai titipan" data-icon="question">
                                <i class="bi bi-check2-circle"></i>
                                Pakai titipan
                            </button>
                        </div>
                    @elseif ($this->titipanTakTerpakai())
                        {{-- Punya titipan, tidak ada yang muat. Disebut, bukan
                             dihilangkan: pita yang lenyap tanpa sebab membuat
                             admin mengira titipannya sudah terpakai, lalu ia
                             menjanjikan potongan yang tidak ada. --}}
                        <p class="sw-ditagih-ket pb-pita pb-titipan is-mati">
                            <i class="bi bi-wallet2"></i>
                            <span class="pb-pita-utama">
                                {{ $this->sebutanPemilikTitipan() }} punya titipan
                                <strong>{{ $titipan['nominal_teks'] ?? '' }}</strong>,
                                tetapi tidak ada yang bisa dipakai di pesanan ini.
                            </span>
                            <span class="pb-pita-sisi">pesanan lunas atau dibatalkan</span>
                        </p>
                    @endif

                    @if ($cicilan['gagal'] ?? false)
                        {{-- Keadaan KETIGA, dan ia yang paling membingungkan kalau
                             dibiarkan diam: Orcha tidak menjawab. Tanpa kalimat ini
                             pilihan "Cicilan" lenyap tanpa sebab, dan admin
                             menyimpulkan pesanannya memang tidak bisa dicicil. --}}
                        <p class="sw-ditagih-ket">
                            Pilihan cicilan belum bisa ditampilkan — Orcha tidak menjawab
                            saat halaman ini dibuka. Muat ulang halamannya untuk mencoba lagi.
                        </p>
                    @elseif (! ($cicilan['boleh_diangsur'] ?? false) && ! ($cicilan['rencana'] ?? null) && ($cicilan['alasan'] ?? null))
                        {{-- Alasannya disebut, bukan disembunyikan: penyewa di
                             telepon baru saja menanyakannya. Selebar kedua kolom,
                             supaya kartu nominal tetap sejajar dengan pemilihnya. --}}
                        <p class="sw-ditagih-ket">Belum bisa dicicil — {{ $cicilan['alasan'] }}</p>
                    @endif
                  </div>
                </div>

                {{-- ===== Rencana cicilan =====

                     TERBIT SENDIRI begitu Orcha mengizinkan, sama persis dengan
                     "Catat Sewa" — kotak "Yang ditagih" tidak perlu dipindah
                     dulu. Permintaan pemilik proyek 22 Des 2026. Syaratnya tetap
                     milik Orcha: boleh_diangsur sudah memuat ambang harganya
                     SEKALIGUS ruang kalendernya, jadi tidak ada angka ambang
                     yang disalin ke lemon. --}}
                @if ($tautanJenis === 'cicilan' || ($cicilan['boleh_diangsur'] ?? false) || ($cicilan['rencana'] ?? null))
                    <div class="col-12">
                        <div class="sw-cicilan">
                            @if ($cicilan['rencana'] ?? null)
                                {{-- CICILANNYA yang disebut, bukan terminnya: uang muka
                                     bukan cicilan, dan angka ini dibacakan ke penyewa. --}}
                                @php($cicilanBerlaku = $cicilan['rencana']['jumlah_cicilan'] ?? max(0, (int) $cicilan['rencana']['jumlah_termin'] - 1))
                                <div class="sw-cicilan-kepala">
                                    <strong>Dicicil {{ $cicilanBerlaku }}× — rencananya berlaku.</strong>
                                    <span>Yang ditagih termin terdekat yang belum tertutup.</span>
                                </div>
                                <ol class="sw-cicilan-jadwal">
                                    @foreach ($cicilan['rencana']['termin'] as $termin)
                                        <li class="is-{{ $termin['status'] }}">
                                            <span>{{ $termin['urutan'] === 1 ? 'Uang muka' : 'Cicilan ke-'.($termin['urutan'] - 1) }}</span>
                                            <b>{{ $termin['nominal_teks'] }}</b>
                                            <small>{{ $this->tanggalSaja($termin['jatuh_tempo']) }}</small>
                                            <em>{{ ['lunas' => 'Lunas', 'telat' => 'Telat', 'menunggu' => 'Menunggu'][$termin['status']] ?? $termin['status'] }}</em>
                                        </li>
                                    @endforeach
                                </ol>
                                <div class="sw-cicilan-aksi">
                                    {{-- Latar tint merah, bukan tombol merah pekat:
                                         ini pemicu tindakan merusak, bukan tindakan
                                         merusaknya sendiri. --}}
                                    <button type="button" class="dsb-tombol is-lembut sw-cicilan-batal pcek-konfirmasi"
                                        data-action="batalkanRencanaCicilan"
                                        data-title="Batalkan rencana cicilan {{ $cicilanBerlaku }}×?"
                                        data-text="Uang yang sudah masuk TETAP tercatat dan sisanya tetap sisa — yang hilang cuma jadwalnya, dan seluruh sisa jatuh tempo saat unit diserahkan."
                                        data-confirm="Ya, batalkan" data-icon="warning">
                                        <i class="bi bi-x-circle"></i><span>Batalkan rencananya</span>
                                    </button>
                                </div>
                            @else
                                {{-- Menawarkan, bukan menyuruh: panel ini terbit tanpa
                                     diminta, dan "Pilih berapa kali" di situ terbaca
                                     seperti langkah wajib. Angkanya dari Orcha. --}}
                                {{-- Kalimatnya dirakit lebih dulu, bukan dicabangkan di
                                     tengah kata: Blade menuntut batas bukan-kata sebelum
                                     tanda at, jadi pembukanya tidak pernah dikompilasi
                                     sementara penutupnya ikut — dan satu penutup liar
                                     merusak seluruh berkas.

                                     Nama direktifnya sengaja TIDAK diketik di komentar ini:
                                     komentar Blade dibuang SESUDAH direktif di dalamnya
                                     ikut terbaca. Baris ini sempat menyebutnya, lalu
                                     tersalin ke layar pendaftaran dan membuat penanda
                                     morph di sana timpang. --}}
                                @php($maksCicilan = (int) ($cicilan['maks_cicilan'] ?? max(0, (int) ($cicilan['maks_termin'] ?? 0) - 1)))
                                <div class="sw-cicilan-kepala">
                                    <strong>{{ $maksCicilan > 0 ? 'Boleh dicicil sampai '.$maksCicilan.'×.' : 'Boleh dicicil.' }}</strong>
                                    <span>
                                        {{ ($cicilan['total_teks'] ?? null) ? 'Totalnya '.$cicilan['total_teks'].'.' : '' }}
                                        Uang muka dulu, sisanya dibagi sebanyak yang dipilih
                                        penyewa — belum ada yang ditagih sampai rencananya dibuat.
                                    </span>
                                </div>

                                <div class="sw-cicilan-pilih">
                                    @foreach ($cicilan['pilihan'] ?? [] as $pilih)
                                        <button type="button"
                                            wire:click="pilihTermin({{ $pilih['jumlah_termin'] }})"
                                            class="sw-cicilan-opsi @if ($cicilanTermin === $pilih['jumlah_termin']) is-pilih @endif">
                                            <b>{{ $pilih['jumlah_cicilan'] ?? max(0, (int) $pilih['jumlah_termin'] - 1) }}×</b>
                                            {{-- Nominal termin KEDUA, bukan pertama: yang
                                                 pertama selalu uang muka dan nominalnya sama
                                                 di semua pilihan. "tiap kali", karena angka
                                                 di tombolnya sudah menyebut jumlahnya. --}}
                                            <small>
                                                @if (isset($pilih['termin'][1]['nominal_teks']))
                                                    {{ $pilih['termin'][1]['nominal_teks'] }} tiap kali
                                                @else
                                                    mulai {{ $pilih['termin'][0]['nominal_teks'] }}
                                                @endif
                                            </small>
                                        </button>
                                    @endforeach
                                </div>

                                @foreach ($cicilan['pilihan'] ?? [] as $pilih)
                                    @if ($cicilanTermin === $pilih['jumlah_termin'])
                                        <ol class="sw-cicilan-jadwal">
                                            @foreach ($pilih['termin'] as $termin)
                                                <li>
                                                    <span>{{ $termin['urutan'] === 1 ? 'Uang muka' : 'Cicilan ke-'.($termin['urutan'] - 1) }}</span>
                                                    <b>{{ $termin['nominal_teks'] }}</b>
                                                    <small>{{ $this->tanggalSaja($termin['jatuh_tempo']) }}</small>
                                                </li>
                                            @endforeach
                                        </ol>
                                    @endif
                                @endforeach

                                <div class="sw-cicilan-aksi">
                                    <button type="button" class="dsb-tombol is-lembut sw-cicilan-buat"
                                        style="--ikon: #0284c7"
                                        wire:click="buatRencanaCicilan" wire:target="buatRencanaCicilan"
                                        wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="buatRencanaCicilan" class="sw-lipat">
                                            <i class="bi bi-calendar2-check"></i><span>Buat rencananya</span>
                                        </span>
                                        <span wire:loading wire:target="buatRencanaCicilan">Menyimpan…</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- ===== Jalurnya: transfer atau DOKU =====

                     Bentuk yang sama persis dengan "Catat Sewa", dan
                     gayanya berkas yang sama (partials/bayar-gaya):
                     admin yang baru saja memakai layar itu tidak boleh
                     menemukan pertanyaan yang sama dalam bentuk lain di
                     sini. Sampai 22 Des 2026 layar ini hanya menawarkan
                     DOKU — dilaporkan pemilik proyek, karena begitu
                     halaman Catat Sewa ditinggalkan nomor rekening cuma
                     bisa diketik dari ingatan. --}}
                <div class="col-12">
                    <div class="sw-bantu-pil">
                        @if ($rekening)
                            <button type="button" wire:click="pilihCaraTautan('transfer')"
                                class="sw-bantu-cara @if ($tautanCara === 'transfer') is-pilih @endif">
                                <i class="bi bi-bank2"></i>
                                <span>
                                    <b>Transfer bank</b>
                                    <small>{{ $rekening['bank'] }} — nomornya dibacakan ke penyewa</small>
                                </span>
                            </button>
                        @endif

                        @if ($dokuHidup)
                            <button type="button" wire:click="pilihCaraTautan('doku')"
                                class="sw-bantu-cara @if ($tautanCara === 'doku') is-pilih @endif">
                                <i class="bi bi-qr-code"></i>
                                <span>
                                    <b>Lewat DOKU</b>
                                    <small>Virtual account atau QRIS, bayar saat itu juga</small>
                                </span>
                            </button>
                        @endif
                    </div>
                </div>

                {{-- ===== Jalur 1: transfer ===== --}}
                @if ($tautanCara === 'transfer' && $rekening)
                    <div class="col-12">
                        <div class="sw-transfer"
                            x-data="{
                                tersalin: false,
                                salin(teks) {
                                    const jadi = () => {
                                        this.tersalin = true;
                                        setTimeout(() => this.tersalin = false, 1600);
                                    };
                                    if (navigator.clipboard && window.isSecureContext) {
                                        navigator.clipboard.writeText(teks).then(jadi);
                                        return;
                                    }
                                    {{-- execCommand bukan peninggalan: clipboard API hanya ada
                                         di konteks aman, dan tablet yang membuka lemon lewat
                                         alamat LAN (http) tidak punya itu. --}}
                                    const kotak = document.createElement('textarea');
                                    kotak.value = teks;
                                    kotak.setAttribute('readonly', '');
                                    kotak.style.position = 'fixed';
                                    kotak.style.opacity = '0';
                                    document.body.appendChild(kotak);
                                    kotak.select();
                                    document.execCommand('copy');
                                    kotak.remove();
                                    jadi();
                                },
                            }">
                            <div class="sw-rek">
                                <div class="sw-rek-bank">
                                    <i class="bi bi-bank2"></i>
                                    <span>{{ $rekening['bank'] }}</span>
                                </div>

                                <div class="sw-rek-nomor-baris">
                                    <span class="sw-rek-nomor">{{ $rekening['nomor'] }}</span>
                                    <button type="button" class="sw-salin"
                                        x-on:click="salin('{{ $rekening['nomor'] }}')">
                                        <i class="bi" x-bind:class="tersalin ? 'bi-check-lg' : 'bi-clipboard'"></i>
                                        {{-- Kata terpanjang ikut dirender, TAK TERLIHAT, menumpuk di
                                             petak yang sama. Ia yang menentukan lebar tombolnya, jadi
                                             lebar itu tidak berubah saat "Salin" jadi "Tersalin".
                                             Tanpa ini tombolnya melebar tiga huruf dan terlempar ke
                                             baris berikutnya — dilaporkan pemilik proyek 22 Des 2026.
                                             Lebarnya DIUKUR peramban, bukan diketik: min-width yang
                                             ditebak akan basi begitu font atau kata gantinya berubah. --}}
                                        <span class="sw-salin-kata">
                                            <span class="sw-salin-ukur" aria-hidden="true">Tersalin</span>
                                            <span x-text="tersalin ? 'Tersalin' : 'Salin'">Salin</span>
                                        </span>
                                    </button>
                                </div>

                                <div class="sw-rek-nama">
                                    Atas nama
                                    <b>{{ $rekening['atas_nama'] }}</b>
                                </div>
                            </div>

                            <div class="sw-transfer-samping">
                                {{-- Disebut, bukan dianggap sudah diketahui: nama
                                     penerima adalah satu-satunya hal yang bisa dicek
                                     sendiri penyewa di aplikasi banknya sebelum
                                     uangnya berpindah. --}}
                                <p class="sw-bantu-ket">
                                    Minta penyewa mencocokkan <strong>nama penerimanya</strong>
                                    sebelum mengirim — nama selain itu bukan kami.
                                    Pembayarannya masih harus dicatat sendiri di sini
                                    setelah uangnya diterima.
                                </p>

                                @if ($this->tautanWa($this->pesanTransferTautan()))
                                    <div class="sw-bantu-aksi">
                                        <a href="{{ $this->tautanWa($this->pesanTransferTautan()) }}"
                                            target="_blank" rel="noopener"
                                            class="dsb-tombol is-aman">
                                            <i class="bi bi-whatsapp"></i><span>Kirim lewat WhatsApp</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- ===== Jalur 2: DOKU ===== --}}
                @if ($tautanCara === 'doku' && $dokuHidup)
                    <div class="col-12">
                        <div class="sw-bantu-panel">
                            {{-- Daftarnya datang dari Orcha dan mengikuti yang
                                 dinyalakan di dasbor DOKU — tidak disalin ke lemon.
                                 Kosong BUKAN kelalaian: yang menjawab "terserah"
                                 tetap harus bisa dibuatkan, dan ia menerima halaman
                                 DOKU biasa berisi seluruh channel yang aktif. --}}
                            <div class="sw-doku-medan">
                                <label class="dsb-label" for="sw-tautan-metode">Mau bayar lewat apa</label>
                                <select id="sw-tautan-metode" class="dsb-isian" wire:model="tautanMetode">
                                    <option value="" @selected($tautanMetode === '')>Biar penyewa yang memilih</option>
                                    @foreach ($metodeDoku as $satu)
                                        <option value="{{ $satu['kode'] }}" @selected($tautanMetode === $satu['kode'])>
                                            {{ $satu['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="sw-bantu-sub">Tanyakan dulu, lalu pilih — halamannya menampilkan yang itu saja.</span>
                            </div>

                            <div class="sw-doku-samping">
                                <p class="sw-bantu-ket">
                                    Tidak ada uang yang berpindah di sini — yang dibuat
                                    halaman bayarnya. Pembayarannya tercatat sendiri begitu
                                    penyewa menyelesaikannya, dan tautannya tinggal dikirim
                                    lewat percakapan yang sedang berjalan.
                                </p>

                                <div class="sw-bantu-aksi">
                                    <button type="button" class="dsb-tombol is-utama"
                                        wire:click="buatkanTautan" wire:target="buatkanTautan"
                                        wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="buatkanTautan" class="sw-lipat">
                                            <i class="bi bi-link-45deg"></i><span>Buatkan tautannya</span>
                                        </span>
                                        {{-- Tanpa kelas — lihat catatan .sw-lipat di gayanya. --}}
                                        <span wire:loading wire:target="buatkanTautan">Membuatkan…</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Kaki kartu ini KALIMAT saja, tanpa tombol.

                     Jalan pulangnya ada di kepala halaman, dan dulu ada di
                     sini juga — dua tombol "Buka rinciannya" dalam satu layar,
                     dilaporkan pemilik proyek 22 Des 2026. Keduanya menuju
                     tempat yang sama, jadi yang kedua tidak menambah satu
                     pilihan pun; yang ditambahkannya cuma pertanyaan "apa
                     bedanya" tepat saat admin sedang membaca nomor rekening
                     lewat telepon.

                     Yang dibuang yang BAWAH, bukan yang atas: sejak kartu
                     "uangnya sudah masuk" berada di bawah kartu ini, tombol di
                     sini bukan lagi akhir halaman — ia mengajak pergi tepat
                     sebelum pekerjaan terakhirnya. Yang di kepala tetap
                     terlihat tanpa menggulir. --}}
                <div class="col-12 sw-kaki-borang">
                    <p class="sw-kaki-ket">
                        @if ($tautanCara === '')
                            Pilih dulu jalurnya — keduanya menagih angka yang sama.
                        @else
                            Sudah dikirim? Uang yang masuk dicatat di bawah, di
                            halaman ini juga.
                        @endif
                    </p>

                    {{-- Satu tombol, dan ia TIDAK membalik keputusan di atas.

                         Yang dibuang dari kaki ini dulu adalah jalan pulang
                         yang kedua — tombol yang menuju tempat yang sama
                         dengan tombol di kepala, jadi ia tidak menambah satu
                         pilihan pun. Yang ini menambah berkas yang sebelumnya
                         tidak ada di mana pun: penyewa yang menagih lewat
                         kantornya butuh lembar yang bisa dilampirkan ke
                         pengajuan, dan sampai 25 Des 2026 yang terkirim untuk
                         keperluan itu adalah KWITANSI — berkas yang judulnya
                         mengaku bukti pembayaran untuk uang yang belum masuk.

                         Jenis dan nominal yang sedang dipilih IKUT, supaya
                         tautan WhatsApp dan surat ini tidak pernah menagih dua
                         angka yang berbeda.

                         Tautan biasa, bukan wire:click: berkasnya diunduh, dan
                         Livewire tidak mengunduh. --}}
                    @if ($this->bisaBuatSuratTagihan())
                        <div class="sw-kaki-aksi">
                            <a href="{{ route('admin.orcha.penyewaan.tagihan',
                                    [$penyewaanId, ...$this->parameterSuratTagihan()]) }}"
                                target="_blank" rel="noopener" class="dsb-tombol is-lembut"
                                style="--ikon: #b45309">
                                <i class="bi bi-file-earmark-text"></i><span>Surat tagihan (PDF)</span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

    {{-- ===== Tautan yang sudah jadi =====

         Bentuknya SATU partial dengan layar Catat Sewa. Sebelum 22 Des 2026
         kedua layar punya markup sendiri-sendiri untuk data yang sama — satu
         hijau, satu biru, susunannya berbeda — dan itu sudah menyimpang
         sekali diam-diam. --}}
    @if ($tagihanTautan)
        {{-- Nama, objek, dan kodenya DIKIRIM ke partialnya; lihat catatan di
             PesanTautanBayar. Sebutan unitnya diambil dengan urutan yang sama
             dengan pesan transfer di komponen ini — sebutan dulu, nama
             kendaraan kalau sebutannya kosong. --}}
        @include('livewire.pages.admin.orcha.penyewaan.partials.hasil-tautan', [
            'tagihan' => $tagihanTautan,
            'namaPenerima' => $data['nama'] ?? null,
            'objekBayar' => 'sewa '.(data_get($data, 'kendaraan.sebutan')
                ?: data_get($data, 'kendaraan.nama', 'kendaraan')),
            'kodePesanan' => $data['kode'] ?? null,
        ])
    @endif
        @endif
            </div>
        </div>

        {{-- ============ UANG YANG SUDAH MASUK ============

             Kartu SENDIRI, di luar percabangan jalur bayar di atasnya — dan itu
             yang menentukan. Menerima uang tidak menunggu DOKU hidup atau nomor
             rekening disetel: penyewa yang membayar tunai di loket, atau yang
             sudah mentransfer semalam, tetap harus bisa dicatat. Menaruhnya di
             dalam cabang "ada jalur bayar" berarti justru pada keadaan paling repot — kedua jalur
             mati — satu-satunya hal yang masih bisa dikerjakan ikut hilang.

             Diminta pemilik proyek 22 Des 2026: "jika memilih transfer lalu
             upload bukti pembayarannya bagaimana?". Sebelum ini jawabannya
             "kembali ke halaman rinciannya" — halaman terpanjang di lemon,
             dibuka ulang hanya untuk enam medan yang sudah ada kodenya. --}}
        <div class="dsb-kartu">
            <div class="dsb-kartu-isi">
                @if (! $borangBayar)
                    <div class="sw-masuk-kepala">
                        <div class="sw-masuk-teks">
                            <p class="sw-masuk-judul">Uangnya sudah masuk?</p>
                            <p class="sw-masuk-ket">
                                @if ((int) ($sewa['tagihan']['sisa'] ?? 0) > 0)
                                    Sisa <strong>{{ $sewa['tagihan']['sisa_teks'] ?? '—' }}</strong>.
                                    Catat di sini begitu uangnya diterima — bukti transfernya
                                    ikut diunggah di borang yang sama, dan boleh dilewati.
                                @else
                                    Tagihannya sudah tertutup. Pembayaran tambahan tetap bisa dicatat.
                                @endif
                            </p>
                        </div>
                        {{-- Berwarna penuh HANYA kalau tidak ada tindakan utama
                             lain di layar ini.

                             Terukur dari potret, bukan dikira: pada jalur DOKU
                             "Buatkan tautannya" sudah .is-utama, dan dua tombol
                             ungu penuh di satu layar membuat keduanya berhenti
                             berarti — mata tidak lagi tahu mana yang sedang
                             dikerjakan. Saat kedua jalur mati tombol ini satu-
                             satunya yang bisa ditekan, dan di situ meredamnya
                             justru menyembunyikan satu-satunya jalan keluar. --}}
                        <button type="button" wire:click="bukaFormulirBayar"
                            class="dsb-tombol {{ $dokuHidup || $rekening ? 'is-lembut' : 'is-utama' }}"
                            style="--ikon: #7c3aed">
                            <i class="bi bi-cash-coin"></i><span>Catat pembayaran</span>
                        </button>
                    </div>
                @else
                    <div class="sw-masuk-kepala">
                        <div class="sw-masuk-teks">
                            <p class="sw-masuk-judul">Catat uang yang diterima</p>
                            <p class="sw-masuk-ket">
                                Angkanya boleh berbeda dari yang ditagih di atas — transfer
                                sering datang tidak persis sebesar tagihannya.
                            </p>
                        </div>
                    </div>
                    @include('livewire.pages.admin.orcha.penyewaan.partials.catat-bayar')
                @endif
            </div>
        </div>
    </div>

    @include('livewire.pages.admin.orcha.partials.skrip')
</div>
