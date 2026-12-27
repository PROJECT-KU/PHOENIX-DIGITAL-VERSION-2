/**
 * Rantai pengecekan: langkah apa saja yang dikenal bot, dan bagaimana urutan
 * dari Phoenix dibaca.
 *
 * Dipisah dari bot.mjs dengan alasan yang sama seperti baca-bayar.mjs: supaya
 * aturannya bisa diuji TANPA menjalankan bot (`node uji-rantai.mjs`). Mengimpor
 * bot.mjs berarti membuka Chromium, menyambung ke submitin, dan mengambil
 * antrean — pesanan pelanggan sungguhan jadi korban sebuah uji.
 *
 * Berkas ini sengaja hanya memuat aturan murni: tidak menyentuh jaringan,
 * halaman, maupun berkas.
 */

import * as cekplagiat from './cekplagiat.mjs';

/**
 * Langkah yang dikenal bot. Kodenya SAMA dengan App\Support\SetelanUrutanBot di
 * Phoenix — di situlah admin menyalakan/mematikan dan menukar urutannya, dan
 * bot menjemputnya bersama tiap tugas. Jadi urutan pengecekan berubah tanpa
 * menyentuh berkas ini maupun VPS-nya.
 *
 * `penyedia` bukan hiasan: V1 dan V2 tinggal di FORM YANG SAMA, jadi kalau
 * submitin sendiri yang mati, bot melewati sisa langkah submitin tanpa
 * mengetuknya sekali lagi (lihat `submitinMati` di bot.mjs).
 */
export const LANGKAH = {
    submitin_v1: { nama: 'Turnitin V1 (submitin.id)', penyedia: 'submitin.id', versi: 'v1' },
    submitin_v2: { nama: 'Turnitin V2 (submitin.id)', penyedia: 'submitin.id', versi: 'v2' },
    cekplagiat: { nama: cekplagiat.NAMA, penyedia: cekplagiat.NAMA, versi: null },
};

/**
 * Rantai bawaan = perilaku sebelum urutannya bisa diatur (V1 → V2 → cadangan).
 *
 * Dipakai HANYA kalau Phoenix tidak mengirim urutan sama sekali (versi Phoenix
 * yang lebih lama daripada bot ini). Phoenix yang sudah tahu urutannya tidak
 * pernah memberi tugas dengan rantai kosong: kalau semua langkah dimatikan, ia
 * melaporkan dijeda dan antreannya TIDAK diambil — jadi rantai kosong di sini
 * selalu berarti "Phoenix belum bilang", bukan "admin mematikan semuanya".
 */
export const RANTAI_BAWAAN = ['submitin_v1', 'submitin_v2', 'cekplagiat'];

/** Bersihkan urutan dari Phoenix: kode dikenal, tanpa kembar. */
export function rantaiDari(urutan) {
    const bersih = (Array.isArray(urutan) ? urutan : [])
        .filter((kode) => typeof kode === 'string' && LANGKAH[kode])
        .filter((kode, i, semua) => semua.indexOf(kode) === i);

    return bersih.length ? bersih : RANTAI_BAWAAN;
}

export function namaRantai(rantai) {
    return rantai.map((kode) => LANGKAH[kode].nama).join(' → ');
}
