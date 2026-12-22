{{-- Asal angka yang ditagih: pokok + kode unik.

     DOKU menagih pokok DITAMBAH kode unik, jadi angka yang muncul tidak
     pernah bulat — Rp 135.824 untuk uang muka Rp 135.000. Sebelum ini
     lemon cuma menyebut totalnya, dan admin yang membacakannya lewat
     telepon tidak punya cara tahu 824-nya dari mana. Yang ia lakukan
     kemudian adalah MEMBULATKANNYA, dan transfer yang dibulatkan tidak
     dikenali sendiri oleh gerbangnya: uangnya masuk, pembayarannya tidak
     pernah tercatat, lalu dicari tangan. Panel tagihan pendaftaran trip
     sudah menyebutnya sejak lama; jalur sewa tertinggal — dilaporkan
     pemilik proyek 22 Des 2026.

     Dipakai dua layar (Catat Sewa dan Bantu bayar) dari SATU berkas:
     dua salinan kalimat uang pasti menyimpang suatu hari.

     @param array $tagihan  bentuk TagihanDokuHidup::ringkas() dari Orcha --}}
@if (! empty($tagihan['kode_unik']))
    <p class="sw-asal-angka">
        <span class="sw-asal-hitung">
            Rp {{ number_format((int) ($tagihan['nominal_pokok'] ?? 0), 0, ',', '.') }}
            + kode unik {{ number_format((int) $tagihan['kode_unik'], 0, ',', '.') }}
        </span>
        <span>
            Angkanya memang tidak bulat — yang dibayar harus persis segitu.
            Kode uniknya yang membuat pembayaran ini dikenali sendiri.
        </span>
    </p>
@endif
