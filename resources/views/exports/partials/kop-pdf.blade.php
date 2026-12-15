{{-- Kop tetap bersama. $judulLembar menyebut lembar apa ini.

     Penanda KOP:MULAI/KOP:SELESAI dibaca oleh KopPdfBerulangTest, yang
     memotong bagian ini dari berkasnya lalu mencetaknya sungguhan untuk
     memeriksa kop itu terbit di halaman 2 dan 3. Jangan dihapus. --}}
{{-- KOP:MULAI --}}
<div class="kepala">
    <h1>{{ $judulLembar }} &mdash; Phoenix Digital</h1>
    <p>Dicetak {{ now()->locale('id')->translatedFormat('l, d F Y H:i') }} oleh {{ auth()->user()?->name }}</p>
</div>
{{-- KOP:SELESAI --}}
