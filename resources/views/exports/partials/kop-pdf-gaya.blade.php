{{-- Gaya kop tetap bersama lima lembar daftar: testimoni, ulasan produk,
     pesan pelanggan, tiket pesan, dan artikel.

     SATU berkas, bukan lima salinan. Kelima lembar itu sudah memakai aturan
     .kepala yang persis sama — disalin lima kali — dan menambahkan perilaku
     "kop di tiap halaman" ke tiap salinan berarti lima tempat yang harus ikut
     berubah tiap kali tingginya disetel.

     ===== Kenapa position: fixed =====

     Kop yang MENGALIR hanya tergambar sekali, di tempatnya berada: halaman 1.
     Halaman 2 dan seterusnya terbit tanpa kepala sama sekali — lembar yang
     tercetak lalu tercerai tidak bisa dikenali lagi siapa pemiliknya dan
     kapan dicetaknya. dompdf menggambar ULANG elemen position:fixed di
     SETIAP halaman; itulah satu-satunya cara punya kop berulang di sini.

     ===== Tiga hal tentang satuan dan titik nol, semuanya DIUKUR =====

     1. dompdf memakai 1px = 0,75pt. Kop setinggi 46px terbit 34,5pt.
     2. `top` dihitung dari tepi DALAM margin halaman, bukan dari tepi
        kertas. Dengan margin atas 88px, `top: -60px` menaruh kop 28px dari
        tepi kertas (88 - 60).
     3. `left: 0` / `right: 0` mengikuti KOLOM ISI, bukan tepi kertas: margin
        samping halaman tetap dihormati. Terukur pada A4 dengan margin
        samping 32px — persegi kopnya tergambar di x=24pt (=32px) selebar
        547,3pt (=595,28 - 2x24). Jadi garis bawah kop sejajar dengan tabel
        di bawahnya tanpa perlu padding tambahan.

     Margin atas halaman HARUS >= 28 + tinggi kop, kalau tidak isinya naik ke
     belakang kop. Angkanya dijaga uji, bukan diingat. --}}
<style>
    @page { margin: 88px 32px 46px; }

    .kepala {
        position: fixed;
        top: -60px;
        left: 0;
        right: 0;
        height: 46px;
        border-bottom: 2px solid #7c3aed;
        padding-bottom: 6px;
    }
    .kepala h1 { margin: 0 0 3px; font-size: 16px; }
    .kepala p { margin: 0; font-size: 9px; color: #64748b; }
</style>
