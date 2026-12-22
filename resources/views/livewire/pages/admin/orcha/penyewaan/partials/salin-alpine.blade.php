{{-- Satu x-data untuk tombol Salin, dipakai sebagai ATRIBUT.

     Ditulis sekali di sini, bukan disalin ke tiap layar: isinya memuat
     jalur cadangan execCommand, dan jalur itulah yang paling mudah
     tertinggal saat disalin tangan. Lihat salin-tautan.blade.php. --}}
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
        {{-- execCommand bukan peninggalan: clipboard API hanya ada di
             konteks aman, dan tablet yang membuka lemon lewat alamat LAN
             (http) tidak punya itu. Tombol salin yang diam di situ lebih
             buruk daripada tidak ada — admin mengira tautannya tersalin
             lalu menempel yang lama ke percakapan penyewa. --}}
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
}"
