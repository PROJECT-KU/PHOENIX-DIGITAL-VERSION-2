/**
 * Menjalankan pengunggah SUNGGUHAN di dalam peramban, lalu melaporkan apa yang
 * benar-benar terjadi.
 *
 * Kenapa ada: seluruh penjaga PHP untuk kotak unggah mencocokkan TEKS di dalam
 * skripnya, dan teks yang salah tetap cocok. Semuanya hijau sementara setiap
 * unggahan di layar nyata berakhir dengan
 *
 *     Unable to call component method. Public method [$wire] not found
 *
 * karena `Livewire.find()` memulangkan proxy $wire — bukan komponennya — dan
 * properti yang tidak dikenal pada proxy itu berubah menjadi pemanggil metode
 * di server. Tidak ada galat JavaScript, tidak ada uji yang merah, dan
 * fiturnya tidak bisa dipakai sama sekali.
 *
 * Dipakai bersama ukur.mjs:
 *   node ukur.mjs <url-pratinjau> 1280 /tmp/u.png tests/browser/periksa-unggah.js 3600
 *
 * Yang dilaporkan: metode Livewire yang BENAR-BENAR diminta, pintu unggah yang
 * benar-benar dihubungi, keadaan kartunya, dan galat yang muncul.
 */
(async () => {
    const catatan = { metodeLivewire: [], pintu: [], galat: [], kartu: [] };

    window.addEventListener('error', (e) => catatan.galat.push(String(e.message)));
    window.addEventListener('unhandledrejection', (e) => catatan.galat.push('promise: ' + String(e.reason)));

    // Menyadap fetch supaya terlihat apa yang DIMINTA, bukan apa yang ditulis.
    const asli = window.fetch;
    window.fetch = function (masukan, opsi) {
        const alamat = typeof masukan === 'string' ? masukan : (masukan && masukan.url) || '';

        if (alamat.indexOf('/unggah') !== -1) {
            catatan.pintu.push(((opsi && opsi.method) || 'GET') + ' ' + alamat.replace(location.origin, ''));
        }

        if (alamat.indexOf('/livewire/update') !== -1) {
            try {
                const muatan = JSON.parse((opsi && opsi.body) || '{}');
                (muatan.components || []).forEach((k) => {
                    (((k.calls) || [])).forEach((p) => catatan.metodeLivewire.push(p.method));
                });
            } catch (err) {
                catatan.galat.push('muatan livewire tidak terbaca: ' + err);
            }
        }

        return asli.apply(this, arguments);
    };

    /*
     | Tangkapan pratinjau adalah HTML MATI: token CSRF di dalamnya lahir di
     | sesi uji, bukan sesi peramban ini, jadi pintu unggahnya menolak dengan
     | 419 sebelum satu byte pun terkirim. Itu cacat harness, bukan cacat
     | produk — dan kalau dibiarkan, pemeriksa ini selamanya berhenti di
     | langkah pertama dan tidak pernah menyentuh bagian yang ingin diuji.
     |
     | Halaman masuk memulangkan token yang sah untuk sesi peramban ini.
     */
    try {
        const r = await asli('/login', { headers: { 'Accept': 'text/html' } });
        const teks = await r.text();
        const cocok = teks.match(/name="csrf-token" content="([^"]+)"/);
        if (cocok) {
            document.querySelector('meta[name="csrf-token"]').setAttribute('content', cocok[1]);
            catatan.csrf = 'disegarkan';
        } else {
            catatan.galat.push('token csrf tidak ditemukan di halaman masuk');
        }
    } catch (err) {
        catatan.galat.push('gagal menyegarkan csrf: ' + err);
    }

    const input = document.querySelector('input[type="file"][data-ug-wadah]');
    if (!input) return 'TIDAK ADA input unggah ber-data-ug-wadah di halaman ini';

    // Gambar kecil yang sah, supaya jalur petak gambar ikut dijalankan.
    const kanvas = document.createElement('canvas');
    kanvas.width = 24;
    kanvas.height = 24;
    const g = kanvas.getContext('2d');
    g.fillStyle = '#fb923c';
    g.fillRect(0, 0, 24, 24);

    const blob = await new Promise((r) => kanvas.toBlob(r, 'image/png'));
    const berkas = new File([blob], 'bukti-uji-pengunggah.png', { type: 'image/png' });

    const dt = new DataTransfer();
    dt.items.add(berkas);
    input.files = dt.files;
    input.dispatchEvent(new Event('change', { bubbles: true }));

    // Menunggu sampai kartunya berhenti bergerak, atau menyerah.
    const batas = Date.now() + 9000;
    while (batas > Date.now()) {
        const k = document.querySelector('.ug-wadah .ug-kartu');
        if (k && k.getAttribute('data-keadaan') !== 'jalan') break;
        if (catatan.metodeLivewire.length) break;
        await new Promise((r) => setTimeout(r, 200));
    }

    document.querySelectorAll('.ug-wadah .ug-kartu').forEach((k) => {
        catatan.kartu.push({
            keadaan: k.getAttribute('data-keadaan'),
            nama: (k.querySelector('.ug-nama') || {}).textContent,
            persen: (k.querySelector('.ug-persen') || {}).textContent,
            status: ((k.querySelector('.ug-status') || {}).textContent || '').trim().slice(0, 70),
            adaPetak: !!k.querySelector('.ug-petak img, .ug-petak embed')
        });
    });

    return JSON.stringify(catatan, null, 1);
})()
