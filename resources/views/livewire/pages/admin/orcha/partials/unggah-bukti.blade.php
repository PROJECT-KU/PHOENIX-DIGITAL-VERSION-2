{{-- ============ KOTAK UNGGAH BUKTI TRANSFER — satu sumber, dua borang ============

     Dipakai borang "catat pembayaran" pendaftaran DAN sewa. Keduanya
     menanyakan hal yang sama (tangkapan layar mutasi rekening) dengan aturan
     yang sama (opsional, gambar, maks 4 MB), jadi dua salinan yang menyimpang
     satu kalimat saja membuat admin mengira aturannya berbeda.

     Yang mengirimkan WAJIB menyertakan:
       $medan  — nama properti Livewire-nya (mis. 'buktiBayar')
       $berkas — isi properti itu sekarang (null, atau TemporaryUploadedFile)
       $buang  — nama metode Livewire yang mengosongkannya

     Boleh menimpa, dan bawaannya bentuk yang sudah dipakai dua borang itu:
       $terima  — isi atribut accept     (bawaan 'image/*')
       $sebutan — kata bendanya di tombol & kabar ("gambar"/"berkas")
       $ajakan  — tulisan di kotak kosongnya (bawaan 'Pilih gambar')

     Parameternya ditambahkan saat borang Pengembalian Dana ikut memakainya:
     di sana PDF diterima juga, dan kotak yang berkata "Pilih gambar" sambil
     menolak PDF — atau menerima PDF sambil menyebutnya gambar — memberi tahu
     aturan yang bukan aturannya. Bawaannya sengaja ada supaya dua pemanggil
     lama tidak perlu disentuh.

     Gayanya di partials/borang-gaya. --}}
@include('livewire.pages.admin.orcha.partials.borang-gaya')

@php
    $terima = $terima ?? 'image/*';
    $sebutan = $sebutan ?? 'gambar';
    $ajakan = $ajakan ?? 'Pilih gambar';
@endphp

@php
    /*
     | PratinjauUnggahan::url(), BUKAN alamat sementara bawaan Livewire.
     |
     | Nama metode bawaannya sengaja TIDAK ditulis di sini: PratinjauUnggahanTest
     | menjaring seluruh tampilan admin dengan pencocokan teks biasa, jadi
     | menyebutnya di komentar pun membuat penjaganya merah — menunjuk komentar,
     | bukan kode. Kejadian ketiga hari ini dengan bentuk yang sama.
     |
     | Alamat bawaan Livewire berakhiran nama berkas asli (…/xxxx.jpg?
     | expires=…&signature=…), dan lapisan pengoptimal gambar di hosting
     | menyergap setiap alamat berakhiran ekstensi gambar lalu membuang query
     | string-nya — padahal izin aksesnya ada di situ. Hasilnya SELURUH
     | pratinjau unggahan di panel admin jadi gambar rusak di produksi,
     | sementara di lokal semuanya tampak benar. Ada penjaga yang menjaring
     | seluruh tampilan admin untuk ini: PratinjauUnggahanTest.
     |
     | Hanya untuk berkas yang MEMANG bisa dipratinjau: borang ini menerima
     | apa pun yang dipilih admin sebelum validasi berjalan, dan satu PDF yang
     | salah pilih tidak boleh merobohkan halamannya.
     */
    $petak = $berkas && method_exists($berkas, 'isPreviewable') && $berkas->isPreviewable()
        ? \App\Support\PratinjauUnggahan::url($berkas)
        : null;
@endphp

{{-- Sedang mengunggah: kotaknya TIDAK diganti tulisan "Mengunggah…" di
     bawahnya, melainkan kotak itu sendiri yang berbicara. Keterangan yang
     muncul di luar kotak menambah tinggi baris di tengah interaksi, dan
     barisnya melompat tepat saat admin sedang melihatnya. --}}
<div wire:loading wire:target="{{ $medan }}" class="ub-terisi">
    {{-- dsb-putar, BUKAN .spinner-border milik Bootstrap.

         Ketiga layar yang memakai partial ini sudah berbahasa rupa dsb-*, dan
         masing-masing punya penjaga yang menolak pemintal Bootstrap di
         halamannya. Yang ketiga (Pengembalian Dana) menangkapnya: pemintal
         yang ikut terbawa lewat partial bersama tidak terlihat oleh siapa pun
         sampai layarnya diuji. --}}
    <span class="ub-gambar-kosong">
        <span class="dsb-putar is-kecil" role="status" aria-hidden="true"></span>
    </span>
    <span class="ub-nama">Mengunggah {{ $sebutan }}nya…</span>
</div>

<div wire:loading.remove wire:target="{{ $medan }}">
    @if ($berkas)
        <div class="ub-terisi">
            {{-- Petak yang GAGAL dimuat berganti jadi ikon, bukan jadi
                 gambar rusak.

                 temporaryUrl() memulangkan alamat bertanda tangan, dan tanda
                 tangan itu bisa tidak sah di luar dugaan — tautan simbolis
                 storage yang belum dibuat, APP_URL yang berbeda dari alamat
                 yang sedang dibuka. Yang terjadi kalau dibiarkan: glif gambar
                 rusak bawaan peramban di dalam borang uang, yang terbaca
                 seolah BUKTINYA yang rusak, bukan pratinjaunya. Ketahuan dari
                 tangkapan pratinjau, bukan dari uji. --}}
            @if ($petak)
                {{-- Ikonnya SELALU ada, gambarnya ditumpuk di atasnya.
                     onerror="this.remove()" cukup membuka kembali yang di
                     bawah — tidak ada keadaan yang perlu disimpan.

                     onerror, BUKAN x-on:error: gambar kecil sering gagal
                     SEBELUM Alpine sempat menyala, dan penangkap Alpine yang
                     dipasang belakangan tidak pernah mendengar galat yang
                     sudah lewat. Terbukti di sini — bentuk Alpine-nya dicoba
                     lebih dulu dan tetap menggambar glif rusak. --}}
                <span class="ub-petak">
                    <i class="bi bi-paperclip"></i>
                    <img src="{{ $petak }}" class="ub-gambar" alt="Pratinjau bukti transfer"
                        onerror="this.remove()">
                </span>
            @else
                <span class="ub-gambar-kosong"><i class="bi bi-paperclip"></i></span>
            @endif

            <span class="ub-nama">{{ $berkas->getClientOriginalName() }}</span>

            <button type="button" class="ub-buang" wire:click="{{ $buang }}"
                title="Buang {{ $sebutan }} ini" aria-label="Buang {{ $sebutan }} ini">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    @else
        <label class="ub-kotak @error($medan) is-galat @enderror">
            <input type="file" accept="{{ $terima }}" wire:model="{{ $medan }}" class="ub-berkas">
            {{-- SATU baris, bukan dua.

                 Bentuk bertumpuk (judul + "JPG atau PNG, maksimal 4 MB" di
                 bawahnya) membuat kotak ini ±12px lebih tinggi daripada
                 .dsb-isian di kolom sebelahnya — terukur di 1280px: 52 lawan
                 40 — jadi barisnya miring tepat di baris terakhir borang.
                 Batas ukurannya pindah ke pil keterangan di bawah kotak,
                 tempat keterangan medan lain juga berada. --}}
            <span class="ub-ikon"><i class="bi bi-image"></i></span>
            <span class="ub-teks"><strong>{{ $ajakan }}</strong></span>
        </label>
    @endif
</div>
