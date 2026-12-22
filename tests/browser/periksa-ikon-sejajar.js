/* Pengukur IKON YANG TIDAK SEJAJAR dengan baris pertama teksnya.
 *
 * Bentuk yang diukur: baris berikon — satu <i> ikon, lalu teks di sebelahnya
 * yang bisa lebih dari satu baris (judul + keterangan). Ikonnya harus sejajar
 * dengan baris PERTAMA teks itu, bukan melayang di tengah seluruh bloknya.
 *
 * Kenapa butuh alat sendiri: ketujuh angka periksa-rapi.js buta terhadap ini.
 * Tidak ada yang tertimpa, tidak ada yang kosong, tidak ada yang menggulir —
 * ikonnya cuma turun dua-tiga piksel, dan yang melihatnya bilang "kurang
 * rapi" tanpa bisa menunjuk apa. Dilaporkan pemilik proyek, bukan tertangkap
 * alat; sejak ini ia terukur.
 *
 * Sebabnya hampir selalu sama: ikon berukuran lebih besar daripada teksnya
 * punya kotak baris yang lebih tinggi, dan dengan align-items: flex-start
 * kedua kotak mulai dari atas yang sama — jadi pusat GAMBAR ikonnya jatuh
 * lebih rendah daripada pusat huruf di sebelahnya.
 *
 * Diukur: selisih pusat tegak kotak ikon dengan pusat tegak baris pertama
 * teks di sebelahnya, lewat Range — bukan kotak elemennya, yang pada teks dua
 * baris memberi pusat blok, bukan pusat baris pertama.
 */
(() => {
    const AMBANG = 1.5; // px — di bawah ini tidak terlihat mata

    const miring = [];

    const barisPertama = (el) => {
        /* Range atas seluruh isi elemen: getClientRects() memberi SATU kotak
         * per baris terpakai, jadi [0] adalah baris pertamanya. Kotak
         * elemennya sendiri tidak bisa dipakai — pada teks dua baris ia
         * memberi pusat blok. */
        const r = document.createRange();
        r.selectNodeContents(el);
        const kotak = [...r.getClientRects()].filter((k) => k.height > 0);
        r.detach?.();

        return kotak.length > 0 ? kotak[0] : null;
    };

    document.querySelectorAll('i.bi').forEach((ikon) => {
        const induk = ikon.parentElement;
        if (! induk) return;

        const gi = getComputedStyle(induk);
        if (! gi.display.includes('flex')) return;

        /* HANYA baris yang rata-atas.
         *
         * Pada align-items: center, ikon yang berdampingan dengan label DUA
         * baris memang ditengahkan terhadap seluruh labelnya, dan itu benar —
         * bukan cacat. Versi pertama alat ini tidak membedakannya dan
         * menuduh menu sidebar "Bagian Pemeriksaan" turun 11,8px, padahal
         * labelnya memang membungkus dan ikonnya memang di tengah.
         *
         | Aturannya jadi sempit dan bisa dipertanggungjawabkan: kalau sebuah
         | baris menyatakan dirinya rata-atas, ikonnya harus sejajar dengan
         | baris PERTAMA teksnya — kalau tidak, rata-atas itu tidak tercapai. */
        /* 'flow-start' IKUT, dan itu bukan kehati-hatian berlebih: Chrome
         * menghitung `align-items: flex-start` menjadi "flow-start", bukan
         * "flex-start". Versi pertama alat ini cuma menerima dua nama yang
         * pertama, jadi ia DIAM untuk keadaan yang salah — mutasi yang
         * mengembalikan cacatnya tetap dilaporkan 0, dan kalau tidak dikejar
         * alat ini akan dipakai bertahun-tahun sebagai bukti rapi tanpa
         * pernah memeriksa apa pun. */
        const atas = ['flex-start', 'start', 'flow-start'];
        if (! atas.includes(gi.alignItems)) return;

        // Hanya baris yang ikonnya memang berdampingan dengan teks.
        const teman = ikon.nextElementSibling;
        if (! teman || teman.textContent.trim() === '') return;

        const ki = ikon.getBoundingClientRect();
        const kt = barisPertama(teman);
        if (! kt || ki.height < 1) return;

        const beda = (ki.top + ki.height / 2) - (kt.top + kt.height / 2);

        if (Math.abs(beda) > AMBANG) {
            miring.push({
                sebut: (ikon.className || 'i') + ' di ' + (induk.className || induk.tagName),
                turun: Math.round(beda * 10) / 10,
            });
        }
    });

    return { jumlahIkonMiring: miring.length, ikon: miring.slice(0, 8) };
})();
