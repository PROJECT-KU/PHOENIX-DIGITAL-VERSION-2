{{-- Panel "halaman bayarnya siap": SATU bentuk untuk dua layar.

     Diminta pemilik proyek 22 Des 2026: "perbaiki tampilannya supaya rapi,
     menarik, dan clean. pastikan tidak ada space kosong". Bentuk sebelumnya
     empat baris bertumpuk dengan tepi kanan compang-camping — petak kode
     uniknya berhenti di 390px dari tepi panel, kalimatnya di 120px, dan
     sisanya putih. Yang mengisi ruang itu bukan melebarkan kotaknya
     melainkan MEMBAGINYA jadi fakta berlabel yang masing-masing menjawab
     satu pertanyaan.

     Bentuknya sengaja kembar dengan panel tagihan pendaftaran trip
     (.pd-tagihan-rak): yang ditampilkan memang benda yang sama — satu
     tagihan DOKU berikut tautannya — dan panel itu sudah melewati banyak
     putaran koreksi pemilik proyek. Mengarang bentuk kedua untuk benda yang
     sama berarti mengulang putaran itu dari nol.

     Sebelum ini kedua layar punya markup hasil SENDIRI-SENDIRI (sw-bantu-jadi
     di Catat Sewa, sw-tautan-jadi di Bantu bayar) — satu hijau, satu biru,
     dengan susunan berbeda untuk data yang sama. Itu sudah menyimpang sekali:
     gaya petaknya berlaku di satu layar dan tidak di layar lain.

     @param array  $tagihan      bentuk TagihanDokuHidup::ringkas() dari Orcha
     @param string $sebutan      opsional: "penyewa" (bawaan) atau "pemesan"
     @param string $namaPenerima opsional: nama yang disapa di pesan WhatsApp
     @param string $objekBayar   opsional: apa yang dibayar, dalam frasa —
                                 "pendaftaran rombongan Dieng Sunrise"
     @param string $kodePesanan  opsional: kode pemesanan, disebut di pesannya --}}
@php
    $hasilUrl = (string) ($tagihan['url'] ?? '');
    $hasilKode = (int) ($tagihan['kode_unik'] ?? 0);
    $hasilPokok = (int) ($tagihan['nominal_pokok'] ?? 0);

    /*
     | Pesannya disusun di App\Support\PesanTautanBayar, bukan diketik di sini.
     |
     | Panel ini dipakai TIGA layar — Catat Sewa, Bantu Bayar, dan Daftarkan
     | Rombongan — dan selama pesannya diketik di partial, ketiganya terpaksa
     | memakai kalimat yang sama walaupun yang dibayar berbeda benda. Itu yang
     | membuat pelanggan trip menerima "Halo, ini tautan untuk membayar
     | sewanya"; dilaporkan pemilik proyek 24 Des 2026: "pesan nya kurang
     | profesional dan belum sesuai".
     |
     | Yang berbeda per layar cuma dua kata, dan keduanya dikirim pemanggilnya.
     */
    $hasilPesanWa = \App\Support\PesanTautanBayar::susun(
        $tagihan,
        $namaPenerima ?? null,
        $objekBayar ?? null,
        $kodePesanan ?? null,
    );
@endphp

<div class="sw-hasil-tautan"
    @include('livewire.pages.admin.orcha.penyewaan.partials.salin-alpine')>

    <div class="sw-hasil-kepala">
        <span class="dsb-lencana is-hijau">
            <i class="bi bi-check-circle-fill"></i>Halaman bayarnya siap
        </span>
        @if ($tagihan['jenis_label'] ?? null)
            {{-- Jenisnya DI KEPALA, bukan jadi petak keempat: ia sudah dipilih
                 sendiri oleh admin di borang tepat di atasnya, jadi mengulangnya
                 sebagai fakta sederajat dengan nominal membuat tiga petak yang
                 benar-benar baru ikut turun bobotnya. --}}
            <span class="sw-hasil-untuk">untuk {{ $tagihan['jenis_label'] }}</span>
        @endif
    </div>

    {{-- Petaknya mengisi lebar lewat auto-fit: dua petak atau tiga, barisnya
         tetap penuh tanpa satu pun kolom menganggur. Itu yang menjawab
         "pastikan tidak ada space kosong" — bukan menambah isi. --}}
    <div class="sw-hasil-rak">
        <div class="petak is-utama">
            <span class="lbl">Yang dibayar</span>
            <strong class="nilai">{{ $tagihan['nominal_teks'] ?? '—' }}</strong>
            <span class="ket">angka ini persis</span>
        </div>

        {{-- Kode unik DISEBUT asalnya.

             DOKU menagih pokok ditambah kode unik, jadi angkanya tidak pernah
             bulat. Admin yang membacakannya lewat telepon tanpa tahu asalnya
             akan MEMBULATKANNYA, dan transfer yang dibulatkan tidak dikenali
             sendiri oleh gerbangnya: uangnya masuk, pembayarannya tidak pernah
             tercatat, lalu dicari tangan. Dilaporkan pemilik proyek
             22 Des 2026: "kenapa kode unik nya tidak tampil?". --}}
        @if ($hasilKode > 0)
            <div class="petak">
                <span class="lbl">Asalnya</span>
                <strong class="nilai">
                    Rp {{ number_format($hasilPokok, 0, ',', '.') }} + {{ number_format($hasilKode, 0, ',', '.') }}
                </strong>
                <span class="ket">tagihan + kode unik, jangan dibulatkan</span>
            </div>
        @endif

        {{-- Selalu ada, dua kemungkinannya sama-sama sah — dan petak yang
             hilang pada salah satunya meninggalkan lubang di baris yang sama.
             "Terserah" bukan kelalaian: penyewa yang belum memutuskan tetap
             harus bisa dibuatkan halamannya. --}}
        <div class="petak">
            <span class="lbl">Lewat</span>
            @if ($tagihan['metode_label'] ?? null)
                <strong class="nilai">{{ $tagihan['metode_label'] }}</strong>
                <span class="ket">halamannya langsung ke sini</span>
            @else
                <strong class="nilai">Semua channel</strong>
                <span class="ket">{{ $sebutan ?? 'penyewa' }} memilih di halamannya</span>
            @endif
        </div>
    </div>

    {{-- Tautannya dan kedua perbuatan atasnya DI DALAM satu bilah putih.

         Tautannya cuma mengisi separuh bilah; tombol yang mengantar alamat
         yang sama persis itulah isi yang paling pantas menempati sisanya.
         Dipisah ke barisnya sendiri, keduanya meninggalkan lubang — kotak
         tautan yang melar sendirian, lalu deret tombol yang berhenti di
         tengah. --}}
    @if ($hasilUrl !== '')
        <div class="sw-hasil-bilah">
            <code>{{ $hasilUrl }}</code>

            @include('livewire.pages.admin.orcha.penyewaan.partials.salin-tautan', ['url' => $hasilUrl])

            {{-- Tombol salin di atas berdiri SENDIRI, di luar @if ini: pesanan
                 yang nomornya tidak terbaca justru pesanan yang tautannya harus
                 dikirim lewat jalan lain, dan di situlah menyalin jadi
                 satu-satunya jalan. --}}
            @if ($this->tautanWa($hasilPesanWa))
                <a href="{{ $this->tautanWa($hasilPesanWa) }}"
                    target="_blank" rel="noopener" class="dsb-tombol is-aman">
                    <i class="bi bi-whatsapp"></i><span>Kirim lewat WhatsApp</span>
                </a>
            @endif
        </div>
    @endif
</div>
