{{-- Tombol menyalin tautan bayar.

     Tautannya ditampilkan sebagai teks supaya bisa disalin — tapi
     "bisa disalin" dengan menyorot 97 huruf monospace yang membungkus
     tiga baris berarti setengahnya tertinggal, dan tautan DOKU yang
     terpotong membuka halaman galat di ponsel penyewa. Dilaporkan
     pemilik proyek 22 Des 2026: "tombol salin url nya juga belum ada".

     dsb-tombol is-lembut, bukan tombol kecil seperti di slip rekening:
     ia berdiri SEBARIS dengan tombol WhatsApp, dan dua tombol sebaris
     yang beda tinggi terbaca sebagai layar yang belum selesai.

     @param string $url --}}
<button type="button" class="dsb-tombol is-lembut sw-salin-tautan"
    style="--ikon: #0284c7" x-on:click="salin(@js($url))">
    <i class="bi" x-bind:class="tersalin ? 'bi-check-lg' : 'bi-clipboard'"></i>
    {{-- Kata terpanjang ikut dirender, TAK TERLIHAT, menumpuk di petak
         yang sama — lihat catatan .sw-salin-kata di bayar-gaya. Di sini
         yang terpanjang "Salin tautan", jadi tombolnya tidak menyusut
         saat labelnya berganti "Tersalin" dan tombol WhatsApp di
         sebelahnya tidak ikut bergeser. --}}
    <span class="sw-salin-kata">
        <span class="sw-salin-ukur" aria-hidden="true">Salin tautan</span>
        <span x-text="tersalin ? 'Tersalin' : 'Salin tautan'">Salin tautan</span>
    </span>
</button>
