/**
 * Uji aturan urutan pengecekan — TANPA menyentuh penyedia mana pun.
 *
 * Jalankan: node uji-rantai.mjs   (dari mana saja; tidak butuh .env submitin)
 *
 * Yang diuji adalah rantai.mjs MILIK bot, bukan salinannya: aturan yang diuji
 * dari salinan akan diam-diam berbeda sesudah perbaikan pertama di sana.
 * rantai.mjs sengaja tidak menyentuh jaringan, jadi ujinya jalan di laptop.
 *
 * Kasus-kasusnya ditulis persis seperti yang diminta pemilik proyek 27 Des 2026:
 *   - ada V1, V2, cekplagiat        → utamakan V1
 *   - ada V1 dan cekplagiat         → utamakan V1
 *   - ada V2 dan cekplagiat         → utamakan V2
 *   - V1 & V2 dimatikan             → cekplagiat yang utama
 *   - semua dimatikan               → Phoenix yang menahan antrean (rantai kosong
 *                                     tidak pernah dikirim; lihat BotTurnitinController)
 */

import { LANGKAH, RANTAI_BAWAAN, rantaiDari, namaRantai } from './rantai.mjs';

let gagal = 0;

function periksa(judul, dapat, mau) {
    const sama = JSON.stringify(dapat) === JSON.stringify(mau);
    if (!sama) gagal++;
    console.log(`${sama ? '  ok  ' : 'GAGAL '} ${judul}`);
    if (!sama) console.log(`         dapat: ${JSON.stringify(dapat)}\n         mau  : ${JSON.stringify(mau)}`);
}

/** Langkah pertama yang akan dicoba bot = yang "diutamakan". */
const utama = (urutan) => rantaiDari(urutan)[0];

console.log('Aturan urutan pengecekan\n');

periksa('bawaan = V1 → V2 → cekplagiat',
    rantaiDari(undefined), RANTAI_BAWAAN);

periksa('ada V1, V2 & cekplagiat → utamakan V1',
    utama(['submitin_v1', 'submitin_v2', 'cekplagiat']), 'submitin_v1');

periksa('ada V1 & cekplagiat → utamakan V1',
    utama(['submitin_v1', 'cekplagiat']), 'submitin_v1');

periksa('ada V2 & cekplagiat → utamakan V2',
    utama(['submitin_v2', 'cekplagiat']), 'submitin_v2');

periksa('V1 & V2 dimatikan → cekplagiat yang utama',
    rantaiDari(['cekplagiat']), ['cekplagiat']);

periksa('admin menaruh cekplagiat paling depan → ia yang pertama dicoba',
    rantaiDari(['cekplagiat', 'submitin_v1', 'submitin_v2']),
    ['cekplagiat', 'submitin_v1', 'submitin_v2']);

// Phoenix tidak pernah mengirim rantai kosong (ia membalas dijeda), jadi daftar
// kosong di sini selalu berarti "Phoenix versi lama" — bukan "admin mematikan
// semuanya". Memperlakukannya sebagai mati akan menghentikan bot yang sedang
// bicara dengan Phoenix lama, tanpa satu pun sebab yang terbaca.
periksa('urutan kosong dari Phoenix lama → pakai bawaan, bukan berhenti',
    rantaiDari([]), RANTAI_BAWAAN);

periksa('kode asing & kembar dibuang',
    rantaiDari(['submitin_v2', 'submitin_v2', 'karangan']),
    ['submitin_v2']);

/*
 * Langkah yang TIDAK DISEBUT Phoenix tidak boleh dihidupkan sendiri di sini.
 *
 * Perbedaan yang mudah dikira cacat: SetelanUrutanBot di Phoenix memang
 * menambahkan langkah yang hilang (supaya admin tidak kehilangan pilihan di
 * halaman setelan), tetapi yang dikirim ke bot hanya langkah yang AKTIF. Kalau
 * bot ikut melengkapinya, langkah yang baru saja dimatikan admin akan hidup
 * lagi di sini — dan pesanan dikirim ke penyedia yang sengaja dihindari.
 * Harapan uji ini sempat ditulis terbalik; kodenya yang benar.
 */
periksa('langkah yang dimatikan admin TIDAK dihidupkan lagi oleh bot',
    rantaiDari(['submitin_v1']), ['submitin_v1']);

// V1 dan V2 tinggal di form submitin yang sama: kalau submitin SENDIRI yang
// mati, keduanya ikut mati. Yang dipakai bot untuk tahu itu adalah `penyedia`.
periksa('V1 & V2 dikenali satu penyedia, jadi bisa dilewati sekaligus',
    [LANGKAH.submitin_v1.penyedia, LANGKAH.submitin_v2.penyedia],
    ['submitin.id', 'submitin.id']);

periksa('cekplagiat penyedia tersendiri, tidak ikut terlewat',
    LANGKAH.cekplagiat.penyedia === LANGKAH.submitin_v1.penyedia, false);

periksa('nama rantai terbaca manusia (dipakai log & kartu dasbor)',
    namaRantai(['cekplagiat', 'submitin_v1']), 'cekplagiat.id → Turnitin V1 (submitin.id)');

console.log(`\n${gagal ? `${gagal} GAGAL` : 'Semua lolos'}`);
process.exit(gagal ? 1 : 0);
