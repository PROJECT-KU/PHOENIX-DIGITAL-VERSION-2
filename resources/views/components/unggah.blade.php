@props([
    // Nama properti Livewire-nya, mis. 'buktiKembali'.
    'medan',
    // Isi properti itu sekarang: null, TemporaryUploadedFile, atau larik.
    'berkas' => null,
    // Nama metode Livewire yang mengosongkannya. Boleh null untuk medan
    // berbanyak — di situ tiap kepingnya dibuang lewat _removeUpload.
    'buang' => null,
    'terima' => 'image/*',
    'sebutan' => 'gambar',
    'ajakan' => 'Pilih gambar',
    'banyak' => false,
    // Keterangan pendek di bawah kotaknya; kosong berarti tidak digambar.
    'keterangan' => null,
])
{{-- ===================== KOTAK UNGGAH GLOBAL =====================

     Satu komponen untuk SELURUH unggah berkas di panel ini. Yang dibawanya
     dan tidak pernah ditulis ulang per layar:

       · persen, bilah kemajuan, dan perkiraan waktu selesai
       · "Coba lagi" yang MENYAMBUNG dari byte terakhir, bukan dari nol
       · sesudah selesai: petak gambar, nama, jenis, ukuran, dan apakah
         berkasnya terverifikasi
       · banyak berkas sekaligus, masing-masing dengan angka dan tombol
         coba-laginya sendiri

     Mesinnya di partials/alat-unggah. Yang di berkas ini cuma rupanya dan
     keadaan yang digambar SERVER — keadaan itu harus server yang menggambar,
     karena ia wajib bertahan melewati render ulang Livewire. Kartu kemajuan
     hidup di wadah ber-wire:ignore di bawah, dan memang seharusnya hilang
     begitu servernya menggambar keping hasilnya. --}}
@include('livewire.pages.admin.orcha.partials.borang-gaya')
@include('partials.alat-unggah')

@php
    $daftar = $berkas instanceof \Illuminate\Support\Collection ? $berkas->all() : $berkas;
    $daftar = is_array($daftar) ? array_values(array_filter($daftar)) : ($daftar ? [$daftar] : []);

    // Satu id yang tetap untuk wadah kartunya. Diturunkan dari nama medan,
    // bukan diacak: nilai acak berubah tiap render ulang, dan skrip yang
    // sudah memegang wadah lama akan menulis ke elemen yang sudah dibuang.
    $idWadah = 'ug-wadah-'.\Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $medan));
@endphp

<div class="ug-medan">
    @foreach ($daftar as $satu)
        @php
            /*
             | Hanya berkas yang MEMANG bisa dipratinjau yang diminta
             | petaknya. Medan ini menerima apa pun yang dipilih admin
             | sebelum validasi berjalan, dan satu PDF yang salah pilih
             | tidak boleh merobohkan halamannya.
             */
            $namaAsli = method_exists($satu, 'getClientOriginalName') ? $satu->getClientOriginalName() : (string) $satu;
            $ext = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

            $sandiBerkas = method_exists($satu, 'getFilename') ? $satu->getFilename() : null;
            $hasil = $sandiBerkas ? \App\Support\UnggahPotongan::periksa($sandiBerkas) : null;

            $petak = method_exists($satu, 'isPreviewable') && $satu->isPreviewable()
                ? \App\Support\PratinjauUnggahan::url($satu)
                : null;

            /*
             | PDF digambar halaman pertamanya, bukan diwakili tiga huruf.
             |
             | Rute pratinjaunya hanya melayani PDF milik peramban ini
             | sendiri, dan tanda kepemilikannya persis catatan pemeriksaan
             | di sesi — jadi syarat di sini WAJIB sama dengan syarat di
             | controllernya. Kalau tidak, yang tergambar bingkai kosong:
             | tampilan meminta berkas yang servernya menolak.
             */
            $petakPdf = ($ext === 'pdf' && $hasil !== null && $sandiBerkas)
                ? \App\Support\PratinjauUnggahan::url($satu)
                : null;

            $ikon = [
                'pdf' => 'bi-file-earmark-pdf', 'doc' => 'bi-file-earmark-word', 'docx' => 'bi-file-earmark-word',
                'xls' => 'bi-file-earmark-excel', 'xlsx' => 'bi-file-earmark-excel', 'csv' => 'bi-file-earmark-spreadsheet',
                'ppt' => 'bi-file-earmark-slides', 'pptx' => 'bi-file-earmark-slides',
                'zip' => 'bi-file-earmark-zip', 'rar' => 'bi-file-earmark-zip',
                'mp4' => 'bi-file-earmark-play', 'mov' => 'bi-file-earmark-play',
                'mp3' => 'bi-file-earmark-music', 'wav' => 'bi-file-earmark-music',
                'txt' => 'bi-file-earmark-text',
            ][$ext] ?? 'bi-file-earmark';

            $ukuran = $hasil['ukuran'] ?? (method_exists($satu, 'getSize') ? $satu->getSize() : null);
        @endphp

        <div class="ug-kartu" data-keadaan="selesai" data-ug-hasil="{{ $medan }}">
            <span class="ug-petak">
                {{-- Ikon jenisnya SELALU ada di dasar, rupa berkasnya ditumpuk
                     di atasnya. Yang gagal dimuat membuang dirinya sendiri dan
                     yang di bawah muncul kembali — tidak ada keadaan yang
                     perlu disimpan.

                     onerror, BUKAN x-on:error: petak kecil sering gagal
                     SEBELUM Alpine menyala, dan penangkap yang dipasang
                     belakangan tidak pernah mendengar galat yang sudah
                     lewat. Sudah terbukti di layar ini sebelumnya. --}}
                <i class="bi {{ $ikon }}"></i>
                @if ($petak)
                    <img src="{{ $petak }}" alt="" onerror="this.remove()">
                @elseif ($petakPdf)
                    <embed type="application/pdf"
                        src="{{ $petakPdf }}#toolbar=0&navpanes=0&scrollbar=0&view=Fit">
                @endif
            </span>

            <span class="ug-isi">
                <span class="ug-judul">
                    <span class="ug-nama" title="{{ $namaAsli }}">{{ $namaAsli }}</span>
                    <span class="ug-tanda">{{ $ext !== '' ? $ext : 'berkas' }}</span>
                    @if ($ukuran)
                        <span class="ug-ukuran">{{ \App\Support\UkuranBerkas::terbaca((int) $ukuran) }}</span>
                    @endif
                </span>

                <span class="ug-kaki">
                    @if ($hasil === null)
                        {{-- Belum diperiksa BUKAN gagal. Berkas yang masuk lewat
                             jalur lama — mis. saat JavaScript tidak jalan — memang
                             tidak pernah melewati pemeriksaan, dan menyebutnya
                             gagal berbohong tentang berkas yang baik-baik saja. --}}
                        <span class="ug-status">Terunggah</span>
                    @elseif ($hasil['terverifikasi'])
                        <span class="ug-status ug-sah">
                            <i class="bi bi-patch-check-fill"></i> Terverifikasi
                        </span>
                    @else
                        <span class="ug-status ug-ragu">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            Belum terverifikasi —
                            {{ $hasil['utuh'] === false
                                ? 'isinya berubah di jalan'
                                : ($hasil['jenis_cocok'] === false ? 'jenis isinya tidak cocok dengan namanya' : 'belum diperiksa') }}
                        </span>
                    @endif
                </span>
            </span>

            <span class="ug-aksi">
                @if ($buang)
                    <button type="button" class="ug-buang" wire:click="{{ $buang }}"
                        data-tanpa-sibuk
                        title="Buang {{ $sebutan }} ini" aria-label="Buang {{ $sebutan }} ini">
                        <i class="bi bi-x-lg"></i>
                    </button>
                @elseif ($sandiBerkas)
                    <button type="button" class="ug-buang"
                        data-tanpa-sibuk
                        wire:click="_removeUpload('{{ $medan }}', '{{ $sandiBerkas }}')"
                        title="Buang {{ $sebutan }} ini" aria-label="Buang {{ $sebutan }} ini">
                        <i class="bi bi-x-lg"></i>
                    </button>
                @endif
            </span>
        </div>
    @endforeach

    {{-- Kotak pemilihnya tetap berdiri untuk medan berbanyak: di situ
         menambah berkas kedua adalah hal yang wajar. Untuk medan satu
         berkas ia menyingkir begitu ada isinya. --}}
    @if ($banyak || ! count($daftar))
        <label class="ub-kotak @error($medan) is-galat @enderror">
            <input type="file" class="ub-berkas"
                accept="{{ $terima }}"
                data-ug-wadah="{{ $idWadah }}"
                @if ($banyak) multiple @endif
                wire:model="{{ $medan }}">
            <span class="ub-ikon"><i class="bi bi-cloud-arrow-up"></i></span>
            <span class="ub-teks"><strong>{{ $ajakan }}</strong></span>
        </label>
    @endif

    {{-- wire:ignore WAJIB.

         Kartu kemajuan ditulis oleh skrip, bukan oleh server, jadi render
         ulang Livewire — yang terjadi persis di tengah unggahan, tiap kali
         ada medan lain diisi — akan menyapunya bersih tepat saat admin
         sedang melihat angkanya berjalan. Wadahnya sendiri SELALU ada di
         HTML server, jadi morph tidak pernah membuangnya. --}}
    <div id="{{ $idWadah }}" class="ug-wadah" wire:ignore></div>

    @if ($keterangan)
        <span class="ug-keterangan">{{ $keterangan }}</span>
    @endif
</div>

@once
<style>
    .ug-medan { display: flex; flex-direction: column; gap: 8px; min-width: 0; }
    .ug-keterangan { font-size: .72rem; color: #6b7280; }

    /* Keping hasil yang digambar server lebih ringkas daripada kartu
       kemajuan: tidak ada bilah, jadi tidak perlu setinggi itu. */
    .ug-kartu[data-ug-hasil] { padding: 8px 10px; }
    .ug-kartu[data-ug-hasil] .ug-isi { gap: 3px; }
</style>
@endonce
