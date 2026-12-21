/* Pengukur LUBANG MENDATAR di dalam kolom borang.
 *
 * Kenapa ada: tujuh angka periksa-rapi.js BUTA di titik ini. `wadahKosong`
 * hanya menandai wadah yang BENAR-BENAR tidak berisi apa pun; kolom yang
 * berisi satu kotak centang selebar 190px di dalam kolom 500px tetap
 * "berisi", jadi ia lolos sebagai bersih — padahal yang dilihat orang
 * adalah 310px hampa di sebelah kanannya. Permintaan "tidak ada space
 * kosong" persis menyoal yang itu.
 *
 * Cara mengukurnya: untuk tiap kolom grid (.col-*), bandingkan lebar
 * kolomnya dengan lebar yang BENAR-BENAR dipakai anak-anaknya
 * (kanan terjauh − kiri terdekat). Selisihnya = lubang.
 *
 * Kolom yang isinya memang mengalir penuh (input, select, textarea
 * width:100%) menghasilkan selisih ~0, jadi yang muncul di laporan hanya
 * kolom yang isinya tidak pernah mengisi lebarnya.
 */
(() => {
    const AMBANG = 100; // px — di bawah ini masih terbaca sebagai jarak, bukan lubang
    const lubang = [];

    document.querySelectorAll('[class*="col-"]').forEach((kol) => {
        const kr = kol.getBoundingClientRect();
        if (kr.width < 1 || kr.height < 1) return;

        const anak = [...kol.children].filter((e) => {
            const r = e.getBoundingClientRect();
            return r.width > 0 && r.height > 0;
        });
        if (anak.length === 0) return;

        // Dipakai = kotak terluar dari SELURUH keturunan yang tampak.
        // Kotak yang memang selebar kolomnya (isian width:100%) menutup
        // lubangnya sendiri dan tidak dilaporkan — itu yang dimaui: yang
        // dicari adalah kolom yang isinya TIDAK pernah mengisi lebarnya.
        let kiri = Infinity, kanan = -Infinity;
        for (const e of anak) {
            for (const n of [e, ...e.querySelectorAll('*')]) {
                const r = n.getBoundingClientRect();
                if (r.width < 1 || r.height < 1) continue;
                if (r.left < kiri) kiri = r.left;
                if (r.right > kanan) kanan = r.right;
            }
        }
        if (!isFinite(kiri)) return;

        const pakai = kanan - kiri;
        const sisa = Math.round(kr.width - pakai);
        if (sisa >= AMBANG) {
            lubang.push({
                kelas: kol.className.trim().slice(0, 60),
                teks: (kol.innerText || '').trim().replace(/\s+/g, ' ').slice(0, 42),
                kolom: Math.round(kr.width),
                dipakai: Math.round(pakai),
                hampa: sisa,
            });
        }
    });

    return { jumlahLubang: lubang.length, lubang };
})();
