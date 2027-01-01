{{--
    RAB & Itinerary dan Tunggakan Rekap: satu benda, dua pertanyaan.

    Keduanya membaca rekap yang sama. Catatan lama di bilah samping sudah
    menuliskan alurnya: yang menagih vendor membuka Tunggakan untuk mencari
    TRIP MANA, lalu membuka RAB trip itu — dan selama pintunya dua, tiap
    perpindahan itu kembali dulu ke bilah samping.

    TANPA ANGKA, walaupun Tunggakan sebenarnya punya hitungan yang layak
    ditandai. Angka di situ butuh satu panggilan ke Orcha pada SETIAP layar
    yang menggambar bilah ini, termasuk RAB yang sudah berat, dan penanda
    yang dibayar dengan satu permintaan jaringan per halaman bukan
    penghematan. Dicatat di RENCANA sebagai yang berikutnya.
--}}
@include('livewire.pages.admin.orcha.partials.tab-fitur', [
    'tfJudul' => 'RAB & Itinerary',
    'tfKet' => 'Menyusun biayanya, menagih yang belum dibayar',
    'tfTanpaAngka' => true,
    'tfButir' => [
        ['admin.orcha.rab', 'bi-calculator', 'RAB & Itinerary', '#7c3aed'],
        ['admin.orcha.rab.tunggakan', 'bi-hourglass-split', 'Tunggakan Rekap', '#dc2626'],
    ],
])
