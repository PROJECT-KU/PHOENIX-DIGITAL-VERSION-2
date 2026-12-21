/* Pengukur LUBANG TEGAK: petak putih di DASAR sebuah kartu.
 *
 * Saudara periksa-lubang.js, dan lahir dari cacat yang sama persis — cuma
 * sumbunya berbeda. Kartu yang berdampingan direntangkan setinggi
 * tetangganya (.dsb-rak memakai align-items: stretch), jadi kartu yang
 * isinya lebih pendek berakhir dengan petak putih di dalam tepinya sendiri.
 *
 * Tujuh angka periksa-rapi.js buta: `wadahKosong` menandai wadah yang tidak
 * berisi apa pun, dan kartu ini BERISI. periksa-lubang.js juga buta — ia
 * mengukur lebar, bukan tinggi.
 *
 * Diukur: jarak dari dasar isi terbawah ke tepi dalam kartunya.
 */
(() => {
    const AMBANG = 60; // px — di bawah ini masih terbaca sebagai jarak dasar

    const lubang = [];

    document.querySelectorAll('.dsb-kartu').forEach((kartu) => {
        const kr = kartu.getBoundingClientRect();
        if (kr.height < 1) return;

        /* DAUN saja, bukan semua keturunan.
         *
         * .dsb-kartu-isi memakai flex: 1 1 auto, jadi wadah itu sendiri
         * SELALU memanjang sampai dasar kartunya — mengukurnya berarti
         * melaporkan 0 untuk kartu yang isinya berhenti 400px di atas
         * tepinya. Itu benar-benar terjadi pada putaran pertama probe ini.
         */
        let bawah = -Infinity;
        for (const n of kartu.querySelectorAll('*')) {
            if (n.children.length > 0) continue;
            const r = n.getBoundingClientRect();
            if (r.width < 1 || r.height < 1) continue;
            if (r.bottom > bawah) bawah = r.bottom;
        }
        if (!isFinite(bawah)) return;

        const gaya = getComputedStyle(kartu);
        const dalam = kr.bottom - parseFloat(gaya.paddingBottom || '0') - parseFloat(gaya.borderBottomWidth || '0');
        const sisa = Math.round(dalam - bawah);

        if (sisa >= AMBANG) {
            lubang.push({
                judul: (kartu.querySelector('.dsb-kartu-judul')?.innerText || '').trim().slice(0, 30),
                tinggiKartu: Math.round(kr.height),
                hampaDiDasar: sisa,
            });
        }
    });

    return { jumlahLubangTegak: lubang.length, lubang };
})();
