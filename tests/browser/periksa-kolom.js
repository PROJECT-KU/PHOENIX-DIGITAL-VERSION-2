/*
 | Mengukur lebar tiap kolom tabel, dan apakah tabelnya menggulir DI DALAM
 | pembungkusnya.
 |
 | Ada karena tujuh angka periksa-rapi.js buta di titik ini: `gulirMendatar`
 | mengukur DOKUMEN, sedangkan .dsb-tabel-bungkus memang BOLEH menggulir.
 | Jadi tabel yang lebih lebar daripada kartunya — tombol Aksi tidak terlihat
 | sampai ada yang kebetulan menggeser — lolos sebagai BERSIH. Sudah terjadi:
 | daftar penyewaan menggulir 98px di 1440px sementara ketujuh angkanya nol,
 | dan yang menemukannya pemilik proyek, bukan alat ukurnya.
 |
 | Pakai lewat ukur.mjs milik POS-UMKM:
 |
 |   node tests/browser/ukur.mjs <url> 1440 /tmp/a.png \
 |     tests/browser/periksa-kolom.js 900
 |
 | Bacanya: `gulirTabel` harus 0 di SETIAP lebar yang dipakai orang — bukan
 | cuma 390/768/1440. Kartu di layar ini MENYUSUT saat layar melebar (sidebar
 | terbit di 1200px), jadi lebar yang bermasalah jarang yang bulat.
 */
(() => {
    const bungkus = document.querySelector('.sw-bungkus');
    const tabel = document.querySelector('.sw-tabel');
    if (!bungkus || !tabel) return 'TIDAK ADA TABEL';

    const ths = [...tabel.querySelectorAll('thead th')].map((th) => ({
        nama: (th.textContent.trim() || th.className || '?').slice(0, 12),
        kelas: th.className || '-',
        lebar: Math.round(th.getBoundingClientRect().width),
    }));

    return JSON.stringify({
        kartu: Math.round(bungkus.clientWidth),
        tabel: Math.round(tabel.getBoundingClientRect().width),
        gulirTabel: bungkus.scrollWidth - bungkus.clientWidth,
        kolom: ths,
    });
})()
