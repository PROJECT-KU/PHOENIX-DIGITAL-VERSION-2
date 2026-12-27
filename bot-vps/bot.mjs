/**
 * Bot cek plagiasi Phoenix — versi VPS.
 *
 * Pemindahan dari skrip Tampermonkey (public/bot/phoenix-turnitin.user.js) ke
 * Playwright, supaya pekerjaannya tidak lagi bergantung pada browser admin yang
 * harus terus menyala. Alur, selektor, dan SELURUH pengamannya sengaja dibuat
 * sama; yang berubah hanya siapa yang menjalankan browsernya.
 *
 * Alur satu tugas:
 *   1. tanya antrean ke Phoenix,
 *   2. unduh berkas customer dari Phoenix (nama berkas sudah diganti penanda
 *      PD-xxxxxxxx-INV-…; nama asli customer tidak pernah sampai ke submitin),
 *   3. isi form submitin: Turnitin V1 (V2 hanya bila V1 dicabut) + filter
 *      pilihan customer,
 *   4. PERIKSA metode bayar: paket ("Max") lebih dulu, kalau habis baru
 *      "Gunakan Saldo". Bot tidak pernah memilih QRIS.
 *   5. tekan tombol bayarnya, catat kode SC-… ke Phoenix,
 *   6. tunggu di halaman status sampai "Unduh Plagiasi" muncul,
 *   7. cocokkan penanda, unduh PDF, kirim ke Phoenix.
 *
 * Semua kegagalan dilaporkan ke Phoenix (/gagal) supaya muncul di kartu dasbor
 * admin — persis seperti versi lama.
 */

import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import { execFileSync } from 'node:child_process';
import * as cekplagiat from './cekplagiat.mjs';
import { bacaBayarDiHalaman } from './baca-bayar.mjs';
import { LANGKAH, RANTAI_BAWAAN, rantaiDari, namaRantai } from './rantai.mjs';

const AKAR = path.dirname(new URL(import.meta.url).pathname);

/* ================================================================
 | Setelan
 * ================================================================ */

function bacaEnv(berkas) {
    const isi = fs.readFileSync(berkas, 'utf8');
    const hasil = {};

    for (const baris of isi.split('\n')) {
        const bersih = baris.trim();
        if (!bersih || bersih.startsWith('#')) continue;
        const pisah = bersih.indexOf('=');
        if (pisah < 1) continue;
        hasil[bersih.slice(0, pisah).trim()] = bersih.slice(pisah + 1).trim();
    }

    return hasil;
}

const env = bacaEnv(path.join(AKAR, '.env'));

const CFG = {
    phoenix: String(env.PHOENIX_URL || '').replace(/\/+$/, ''),
    token: env.PHOENIX_TOKEN || '',
    email: env.SUBMITIN_EMAIL || '',
    sandi: env.SUBMITIN_PASSWORD || '',
    // 'aman' = berhenti tepat sebelum menekan tombol bayarnya ("Gunakan Paket"
    // / "Bayar dengan Saldo") lalu menyimpan tangkapan layar. Dipakai untuk uji
    // pertama supaya kuota tidak terpakai.
    mode: (env.MODE || 'aman').toLowerCase(),
    jeda: Math.max(15, parseInt(env.JEDA_DETIK || '60', 10)) * 1000,
    // Batas submitin 50 MB per berkas; diberi jarak aman sedikit.
    batasMb: Math.max(1, parseInt(env.BATAS_MB || '48', 10)),
    profil: path.join(AKAR, 'profil'),
    potret: path.join(AKAR, 'potret'),
    sekali: process.argv.includes('--sekali'),
    // Penyedia cadangan dipakai HANYA saat submitin.id tidak bisa dipakai.
    // Dimatikan dengan CEKPLAGIAT=0 di .env.
    cekplagiat: String(env.CEKPLAGIAT ?? '1') !== '0',
    cekplagiatKoinMin: Math.max(1, parseInt(env.CEKPLAGIAT_KOIN_MIN || '22', 10)),
    cekplagiatCookie: env.CEKPLAGIAT_COOKIE || path.join(AKAR, 'cekplagiat-cookie.json'),
};

const BATAS_HASIL_MS = 60 * 60 * 1000;   // laporan harus keluar dalam 60 menit
const JEDA_DETAK_MS = 3 * 60 * 1000;     // kabari Phoenix selama menunggu
const JEDA_MUAT_ULANG_MS = 30 * 1000;    // muat ulang halaman status

/* ================================================================
 | Rantai pengecekan
 * ================================================================ */

/**
 * Langkah mana yang TIDAK bisa dipakai sekarang, menurut kabar terakhir.
 *
 * Dipakai untuk membunyikan alarm di dasbor Phoenix SEBELUM ada pelanggan yang
 * jadi korban: tanpa ini, "semua penyedia mati" baru ketahuan saat ada pesanan
 * masuk dan gagal — padahal bot sudah tahu sejak pemantauan 10 menit sebelumnya.
 *
 * Langkah yang BELUM PERNAH diperiksa (submitinSiap masih null saat bot baru
 * hidup) sengaja tidak dihitung mati: alarm yang lahir dari ketidaktahuan
 * mengajari admin mengabaikan alarm berikutnya.
 *
 * @returns {{semuaMati: boolean, alasan: Object<string, string>}}
 */
function keadaanRantai() {
    const alasan = {};

    for (const kode of KEADAAN.rantai) {
        if (kode === 'cekplagiat') {
            if (!CFG.cekplagiat) {
                alasan[kode] = 'dimatikan di .env VPS (CEKPLAGIAT=0)';
            } else if (Date.now() < KEADAAN.cadanganDiamSampai) {
                alasan[kode] = KEADAAN.koinCadangan !== null && KEADAAN.koinCadangan < CFG.cekplagiatKoinMin
                    ? `koin tinggal ${KEADAAN.koinCadangan}, butuh ${CFG.cekplagiatKoinMin} per cek`
                    : 'sedang tidak bisa dipakai (sesi/koin)';
            }
        } else if (KEADAAN.submitinSiap === false) {
            alasan[kode] = KEADAAN.submitinPesan || 'submitin.id tidak bisa dipakai';
        }
    }

    return {
        semuaMati: KEADAAN.rantai.length > 0
            && KEADAAN.rantai.every((kode) => alasan[kode] !== undefined),
        alasan,
    };
}

/** Sebab per langkah sebagai satu baris, untuk kartu dasbor. */
function ringkasMati(alasan) {
    return Object.entries(alasan)
        .map(([kode, sebab]) => `${LANGKAH[kode].nama}: ${sebab}`)
        .join('; ')
        .slice(0, 500);
}

/** Keadaan berjalan yang dilaporkan ke Phoenix tiap detak. */
const KEADAAN = {
    kuota: null,
    kuotaTeks: null,
    pekerjaan: '',
    selesaiHariIni: 0,
    gagalHariIni: 0,
    galatTerakhir: '',
    hari: new Date().toDateString(),
    dijedaLokal: false,
    penyedia: 'submitin.id',
    koinCadangan: null,
    // Cadangan sedang tidak bisa dipakai (koin kurang / sesi habis) sampai
    // waktu ini. Lihat putaran(): selama submitin juga mati, antrean TIDAK
    // diambil sama sekali supaya tugas pelanggan tidak digagalkan berulang
    // tiap menit hanya untuk mencatat sebab yang sama.
    cadanganDiamSampai: 0,
    // Keadaan KEDUA penyedia, supaya agen Telegram bisa menyebut sebabnya
    // ("submitin 503, cadangan siap") tanpa harus membuka VPS.
    submitinSiap: null,
    submitinPesan: '',
    submitinCekAt: 0,
    koinCekAt: 0,
    // Rantai yang terakhir dikabarkan Phoenix. Dipakai putaran utama untuk
    // memutuskan apakah antrean boleh diambil — pertanyaannya "apakah langkah
    // yang AKTIF masih ada yang bisa dipakai", bukan lagi "apakah submitin
    // hidup": submitin bisa saja sudah dimatikan admin sama sekali.
    rantai: RANTAI_BAWAAN,
};

const JEDA_CADANGAN_MS = 30 * 60 * 1000;
// Gangguan sesaat (halaman belum ter-render, jaringan) tidak pantas membuat
// antrean berhenti setengah jam — cukup beberapa menit.
const JEDA_CADANGAN_SEBENTAR_MS = 5 * 60 * 1000;
const SELANG_PANTAU_SUBMITIN_MS = 10 * 60 * 1000;
const SELANG_PANTAU_KOIN_MS = 30 * 60 * 1000;
// Saat koinnya sedang kurang, dipantau lebih rapat supaya pengisian ulang
// cepat terdeteksi dan antrean langsung jalan lagi.
const SELANG_PANTAU_KOIN_SIBUK_MS = 3 * 60 * 1000;

const FORM_URL = 'https://submitin.id/services/plagiarism';
const LOGIN_URL = 'https://submitin.id/user/login';

/* ================================================================
 | Catatan
 * ================================================================ */

function catat(...pesan) {
    const waktu = new Date().toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' });
    console.log(`[${waktu}]`, ...pesan);
}

const tidur = (ms) => new Promise((r) => setTimeout(r, ms));

/**
 * Galat Playwright → kalimat yang berguna di Telegram.
 *
 * "page.waitForSelector: Timeout 30000ms exceeded" tidak memberi tahu apa pun
 * kepada admin yang sedang memegang HP; yang perlu diketahui adalah halaman
 * layanannya tidak terbuka.
 */
function pesanManusia(pesan) {
    const teks = String(pesan || '').split('\n')[0];

    if (/#orderForm|waitForSelector|Timeout .*exceeded/i.test(teks)) {
        return 'halaman layanan cek plagiasi tidak terbuka (kemungkinan dimatikan/maintenance)';
    }

    if (/net::ERR|ECONNREFUSED|ENOTFOUND|503/i.test(teks)) {
        return 'situsnya tidak bisa dihubungi (' + teks.slice(0, 60) + ')';
    }

    return teks.slice(0, 160);
}

/* ================================================================
 | API Phoenix
 * ================================================================ */

async function api(metode, jalur, isi, jenis = 'json') {
    const r = await fetch(CFG.phoenix + '/api/bot-turnitin' + jalur, {
        method: metode,
        headers: {
            Authorization: 'Bearer ' + CFG.token,
            Accept: jenis === 'blob' ? '*/*' : 'application/json',
        },
        body: isi,
        signal: AbortSignal.timeout(5 * 60 * 1000),
    });

    if (jenis === 'blob') {
        if (!r.ok) throw Object.assign(new Error('HTTP ' + r.status + ' saat mengunduh berkas'), { status: r.status });

        return Buffer.from(await r.arrayBuffer());
    }

    let badan = null;
    try {
        badan = await r.json();
    } catch {
        badan = null;
    }

    if (!r.ok) {
        throw Object.assign(new Error((badan && (badan.pesan || badan.message)) || 'HTTP ' + r.status), { status: r.status });
    }

    return badan || {};
}

function formulir(objek) {
    const fd = new FormData();
    for (const [k, v] of Object.entries(objek)) fd.append(k, v);

    return fd;
}

async function laporGagal(tugasId, pesan, kuotaHabis = false, tungguAdmin = false) {
    catat('GAGAL:', pesan);

    KEADAAN.gagalHariIni += 1;
    KEADAAN.galatTerakhir = String(pesan);
    KEADAAN.pekerjaan = '';

    try {
        await api('POST', `/tugas/${tugasId}/gagal`, formulir({
            pesan: String(pesan).slice(0, 480),
            kuota_habis: kuotaHabis ? '1' : '0',
            // Phoenix mencoba ulang sendiri kegagalan biasa; yang ini tidak
            // akan pernah berhasil tanpa admin, jadi ditandai.
            tunggu_admin: tungguAdmin ? '1' : '0',
        }));
    } catch (e) {
        catat('Laporan gagal tidak terkirim:', e.message);
    }
}

/**
 * Kembalikan tugas ke antrean — halangannya bukan pada dokumennya.
 *
 * Dipakai saat koin cekplagiat habis: begitu admin mengisi koin, bot
 * mengambilnya lagi SENDIRI, tanpa menekan "Coba Lagi pakai Bot".
 */
async function kembalikanKeAntrean(tugasId, pesan) {
    catat('Dikembalikan ke antrean:', pesan);

    KEADAAN.galatTerakhir = String(pesan);
    KEADAAN.pekerjaan = '';

    try {
        await api('POST', `/tugas/${tugasId}/gagal`, formulir({
            pesan: String(pesan).slice(0, 480),
            kembalikan: '1',
        }));
    } catch (e) {
        catat('Pengembalian ke antrean tidak terkirim:', e.message);
    }
}

/* ================================================================
 | Laporan ke Phoenix (dibaca agen Telegram)
 * ================================================================ */

function angkaPerintah(keluaran) {
    return parseInt(String(keluaran).replace(/[^\d]/g, ''), 10) || 0;
}

/**
 * Kirim keadaan mesin ke Phoenix, lalu jemput perintah yang menunggu.
 *
 * VPS ini TIDAK membuka port apa pun — Phoenix tidak pernah menghubunginya.
 * Semua pemantauan dan kendali lewat panggilan keluar ini, jadi tidak ada
 * pintu masuk baru yang harus dijaga.
 */
async function lapor() {
    // Hitungan harian dinolkan sendiri saat ganti hari.
    const hariIni = new Date().toDateString();
    if (KEADAAN.hari !== hariIni) {
        KEADAAN.hari = hariIni;
        KEADAAN.selesaiHariIni = 0;
        KEADAAN.gagalHariIni = 0;
    }

    let memori = {};
    let disk = null;
    let beban = null;

    try {
        const bebas = execFileSync('free', ['-m']).toString().split('\n')[1].split(/\s+/);
        memori = { memori_mb: parseInt(bebas[2], 10), memori_total_mb: parseInt(bebas[1], 10) };
        disk = angkaPerintah(execFileSync('df', ['-h', '/']).toString().split('\n')[1].split(/\s+/)[4]);
        beban = parseFloat(fs.readFileSync('/proc/loadavg', 'utf8').split(' ')[0]);
    } catch { /* biarkan kosong; laporan tetap dikirim */ }

    const isi = {
        mode: KEADAAN.dijedaLokal ? 'jeda' : CFG.mode,
        kuota: KEADAAN.kuota,
        kuota_teks: KEADAAN.kuotaTeks ? KEADAAN.kuotaTeks.slice(0, 120) : null,
        pekerjaan: KEADAAN.pekerjaan,
        selesai_hari_ini: KEADAAN.selesaiHariIni,
        gagal_hari_ini: KEADAAN.gagalHariIni,
        galat_terakhir: KEADAAN.galatTerakhir.slice(0, 300),
        penyedia: KEADAAN.penyedia,
        koin_cadangan: KEADAAN.koinCadangan,
        submitin_siap: KEADAAN.submitinSiap === null ? null : (KEADAAN.submitinSiap ? 1 : 0),
        submitin_pesan: KEADAAN.submitinPesan.slice(0, 200),
        // Aktif = dinyalakan di VPS DAN masih ada di rantai yang disusun admin.
        // Tanpa syarat kedua, /vps di Telegram tetap berkata "cekplagiat ✅"
        // untuk penyedia yang sudah dicabut dari urutan — kabar yang membuat
        // admin menunggu bot memakainya padahal tidak akan pernah.
        cadangan_aktif: (CFG.cekplagiat && KEADAAN.rantai.includes('cekplagiat')) ? 1 : 0,
        hidup_detik: Math.round(process.uptime()),
        ...memori,
        ...(disk === null ? {} : { disk_persen: disk }),
        ...(beban === null ? {} : { beban }),
    };

    const bersih = Object.fromEntries(Object.entries(isi).filter(([, v]) => v !== null && v !== undefined && v !== ''));

    try {
        const r = await api('POST', '/lapor', formulir(bersih));

        if (r.perintah) await jalankanPerintah(r.perintah);
    } catch (e) {
        catat('Laporan ke Phoenix gagal:', e.message);
    }
}

/** Perintah dari agen Telegram — daftar tertutup, tidak ada shell. */
async function jalankanPerintah(perintah) {
    catat('Perintah dari Telegram:', perintah);

    if (perintah === 'jeda') {
        KEADAAN.dijedaLokal = true;
        catat('Bot dijeda: antrean tidak diambil sampai ada perintah lanjut.');
    } else if (perintah === 'lanjut') {
        KEADAAN.dijedaLokal = false;
        catat('Bot dilanjutkan.');
    } else if (perintah === 'restart') {
        catat('Bot dimulai ulang atas perintah Telegram.');
        // Keluar dengan kode 0; systemd (Restart=always) yang menyalakan lagi.
        await tidur(500);
        process.exit(0);
    }
}

/* ================================================================
 | Mengecilkan berkas kebesaran
 * ================================================================ */

const megabyte = (byte) => (byte / 1048576).toFixed(2) + ' MB';

/** Banyaknya kata pada lapisan teks PDF — dipakai membuktikan isi tidak hilang. */
function kataPdf(berkas) {
    try {
        const teks = execFileSync('pdftotext', ['-q', berkas, '-'], { maxBuffer: 64 * 1024 * 1024 }).toString();

        return (teks.match(/\S+/g) || []).length;
    } catch {
        return null;
    }
}

/**
 * Kecilkan PDF yang melebihi batas submitin.
 *
 * Yang dikecilkan HANYA gambar di dalamnya (diturunkan resolusinya oleh
 * Ghostscript); lapisan teks — satu-satunya yang dibaca Turnitin — disalin apa
 * adanya. Sesudah dikecilkan, jumlah katanya dibandingkan dengan aslinya:
 * kalau berkurang, hasilnya DIBUANG dan berkas asli yang dipakai. Lebih baik
 * gagal terang-terangan daripada mengirim naskah yang isinya sudah berkurang.
 */
function kecilkanBerkas(berkas, namaBerkas, batasMb = CFG.batasMb) {
    const batas = batasMb * 1048576;
    const awal = fs.statSync(berkas).size;

    if (awal <= batas) return { berkas, diubah: false };

    if (!/\.pdf$/i.test(namaBerkas)) {
        throw new Error(`Berkas ${megabyte(awal)} melewati batas ${batasMb} MB penyedia dan bukan PDF, `
            + 'jadi tidak bisa dikecilkan otomatis. Kerjakan manual atau minta customer mengirim PDF.');
    }

    const kataAsli = kataPdf(berkas);
    catat(`Berkas ${megabyte(awal)} melebihi batas ${batasMb} MB — dikecilkan dulu`
        + (kataAsli === null ? '' : ` (teks asli ${kataAsli} kata)`));

    // Dari yang paling menjaga mutu ke yang paling agresif; berhenti begitu muat.
    for (const mutu of ['/printer', '/ebook', '/screen']) {
        const wadah = fs.mkdtempSync(path.join(os.tmpdir(), 'kecil-'));
        const keluar = path.join(wadah, namaBerkas);

        try {
            execFileSync('gs', [
                '-sDEVICE=pdfwrite', '-dCompatibilityLevel=1.4', `-dPDFSETTINGS=${mutu}`,
                '-dNOPAUSE', '-dQUIET', '-dBATCH', '-dSAFER',
                // Teks TIDAK diubah jadi gambar: tanpa ini Turnitin bisa kehilangan
                // lapisan teksnya sama sekali.
                '-dNoOutputFonts=false', '-dSubsetFonts=true', '-dEmbedAllFonts=true',
                `-sOutputFile=${keluar}`, berkas,
            ], { timeout: 10 * 60 * 1000, stdio: 'pipe' });
        } catch (e) {
            fs.rmSync(wadah, { recursive: true, force: true });
            catat(`Ghostscript ${mutu} gagal: ${String(e.message).split('\n')[0].slice(0, 80)}`);
            continue;
        }

        const ukuran = fs.statSync(keluar).size;
        const kataBaru = kataPdf(keluar);

        // Isi wajib utuh. Selisih 0,5% ditoleransi untuk beda pemenggalan kata.
        const isiUtuh = kataAsli === null || kataBaru === null
            ? kataBaru !== null && kataBaru > 0
            : kataBaru >= Math.floor(kataAsli * 0.995);

        catat(`  ${mutu}: ${megabyte(ukuran)}${kataBaru === null ? '' : `, teks ${kataBaru} kata`}`
            + (isiUtuh ? '' : ' — ISI BERKURANG, dibuang'));

        if (!isiUtuh) {
            fs.rmSync(wadah, { recursive: true, force: true });
            continue;
        }

        if (ukuran <= batas) {
            catat(`Berhasil dikecilkan: ${megabyte(awal)} → ${megabyte(ukuran)} (mutu ${mutu}), isi utuh.`);

            return { berkas: keluar, diubah: true };
        }

        fs.rmSync(wadah, { recursive: true, force: true });
    }

    throw new Error(`Berkas ${megabyte(awal)} tetap di atas batas ${batasMb} MB sesudah dikecilkan `
        + 'tanpa mengurangi isinya. Kerjakan manual.');
}

/* ================================================================
 | Browser
 * ================================================================ */

async function bukaBrowser() {
    fs.mkdirSync(CFG.profil, { recursive: true });
    fs.mkdirSync(CFG.potret, { recursive: true });

    return chromium.launchPersistentContext(CFG.profil, {
        headless: true,
        // --no-sandbox: proses berjalan sebagai user biasa di VPS tanpa
        // namespace user; --disable-dev-shm-usage: /dev/shm di VPS kecil.
        args: ['--no-sandbox', '--disable-dev-shm-usage', '--disable-gpu'],
        viewport: { width: 1440, height: 900 },
        acceptDownloads: true,
        locale: 'id-ID',
        timezoneId: 'Asia/Jakarta',
    });
}

/**
 * Titipkan sesi cekplagiat.id.
 *
 * Situs itu HANYA menerima login Google, jadi bot tidak bisa masuk sendiri:
 * admin login sekali di browser biasa, cookienya disalin ke VPS, dan di sini
 * dipasang ke profil Chromium. Berkasnya 600 milik user bot dan TIDAK ikut ke
 * repo — isinya setara kunci masuk akun.
 */
async function muatCookieCadangan(ctx) {
    if (!CFG.cekplagiat) return;

    try {
        if (!fs.existsSync(CFG.cekplagiatCookie)) {
            catat('Cadangan cekplagiat.id: berkas cookie belum ada —', CFG.cekplagiatCookie);

            return;
        }

        const isi = JSON.parse(fs.readFileSync(CFG.cekplagiatCookie, 'utf8'));
        const cookie = Array.isArray(isi) ? isi : (isi.cookies || []);
        if (!cookie.length) return;

        await ctx.addCookies(cookie);
        catat(`Cadangan cekplagiat.id: ${cookie.length} cookie sesi dipasang.`);
    } catch (e) {
        catat('Cadangan cekplagiat.id: cookie gagal dipasang —', e.message);
    }
}

/**
 * Pastikan sesi submitin hidup; login sekali kalau perlu.
 *
 * Halaman /services/plagiarism BISA DIBUKA TANPA LOGIN, hanya saja tidak
 * memunculkan metode bayar. Jadi "tidak dialihkan ke /user/login" bukan bukti
 * sudah masuk — yang dipakai keberadaan tautan login di halaman itu sendiri.
 */
async function pastikanLogin(hal) {
    const adaTautanLogin = await hal.locator('a[href*="/user/login"]').count().catch(() => 0);

    if (!hal.url().includes('/user/login') && !adaTautanLogin) return;

    if (!hal.url().includes('/user/login')) {
        catat('Belum masuk submitin — membuka halaman login…');
        await hal.goto(LOGIN_URL, { waitUntil: 'domcontentloaded', timeout: 60000 });
    }

    catat('Sesi submitin habis — masuk ulang…');
    await hal.fill('input[name=email]', CFG.email);
    await hal.fill('input[name=password]', CFG.sandi);
    await hal.check('input[type=checkbox][name=remember_me]').catch(() => {});
    await hal.click('button:has-text("Masuk sekarang")');
    await hal.waitForLoadState('networkidle', { timeout: 45000 }).catch(() => {});

    if (hal.url().includes('/user/login')) {
        throw new Error('Login submitin.id ditolak — periksa email/password di .env.');
    }

    catat('Login submitin berhasil.');
}

/**
 * Tutup pop-up promo submitin.
 *
 * Modal promo menutupi form dan bisa menelan klik tombol bayar — satu-satunya
 * klik yang benar-benar memakai kuota. Kotak "Jangan tampilkan lagi" ikut
 * dicentang supaya tidak muncul lagi di profil browser ini.
 */
async function tutupPromo(hal) {
    const modal = hal.locator('.modal, [class*="promo"], [id*="promo"]')
        .filter({ hasText: /jangan tampilkan lagi|promo/i }).first();

    if (!(await modal.count()) || !(await modal.isVisible().catch(() => false))) return;

    await hal.locator('input[type=checkbox]').filter({ hasNot: hal.locator('#orderForm input') }).first()
        .evaluate((el) => { if (!el.checked) el.click(); }).catch(() => {});

    for (const sel of ['button:has-text("Tutup")', '[aria-label="Close"]', '.modal .btn-close', 'button:has-text("×")']) {
        const tombol = hal.locator(sel).first();
        if (await tombol.count()) {
            await tombol.evaluate((el) => el.click()).catch(() => {});
            await tidur(400);
            break;
        }
    }

    if (await modal.isVisible().catch(() => false)) {
        // Masih menutupi: singkirkan dari DOM supaya tidak menelan klik.
        await modal.evaluate((el) => el.remove()).catch(() => {});
        catat('Pop-up promo submitin disingkirkan dari halaman.');
    } else {
        catat('Pop-up promo submitin ditutup.');
    }
}

async function keForm(hal) {
    await hal.goto(FORM_URL, { waitUntil: 'domcontentloaded', timeout: 60000 });
    await pastikanLogin(hal);

    if (!hal.url().includes('/services/plagiarism')) {
        await hal.goto(FORM_URL, { waitUntil: 'domcontentloaded', timeout: 60000 });
    }

    await hal.waitForSelector('#orderForm', { timeout: 30000 });

    // Metode bayar baru dirender untuk pengguna yang sudah masuk.
    await hal.waitForSelector('#payMethods', { timeout: 20000 }).catch(() => {});

    await tutupPromo(hal);
}

/* ================================================================
 | Metode bayar: paket dulu, saldo belakangan
 * ================================================================ */

/** Nama tombol submitin untuk tiap metode bayar yang boleh dipakai bot. */
const NAMA_BAYAR = { package: 'Gunakan Paket', wallet: 'Bayar dengan Saldo' };

/**
 * Baca metode bayar yang boleh dipakai bot beserta sisanya.
 *
 * Isi pembacanya ada di `baca-bayar.mjs` — fungsi itu dijalankan DI DALAM
 * halaman submitin, dan dipisahkan supaya bisa diuji tanpa menjalankan bot
 * (`node uji-bayar.mjs`). Ringkasnya: paket ("Max") dipakai lebih dulu, baru
 * "Gunakan Saldo"; QRIS tidak pernah dipilih.
 */
async function bacaBayar(hal) {
    return hal.evaluate(bacaBayarDiHalaman);
}

/**
 * Syarat sebelum mengambil tugas: form muncul, nomor WA terisi, paket bersisa.
 *
 * @param {'v1'|'v2'|null} versiMau versi yang DIMINTA langkah ini. NULL (dipakai
 *   pemantauan berkala & pemeriksaan awal) berarti "cukup salah satu ada".
 */
async function periksaSiap(hal, versiMau = null) {
    const adaForm = await hal.locator('#orderForm').count();
    const adaBayar = await hal.locator('#payMethods').count();

    if (!adaForm || !adaBayar) {
        return { siap: false, tingkat: 'penyedia', masalah: 'Form submitin tidak lengkap (mungkin sesi login putus).' };
    }

    const wa = await hal.locator('#waInput').inputValue().catch(() => '');
    if (String(wa).replace(/\D/g, '').length < 9) {
        return {
            siap: false,
            tingkat: 'penyedia',
            masalah: 'Nomor WhatsApp akun submitin.id kosong. Isi di profil submitin '
                + '(bot tidak pernah memakai nomor customer).',
        };
    }

    /*
     * Versi yang diminta langkah ini harus benar-benar ADA kartunya.
     *
     * Dulu di sini cukup "ada V1 atau V2" karena urutannya ditulis keras. Kini
     * tiap versi adalah langkahnya sendiri: langkah V2 yang kartunya tidak ada
     * harus jatuh ke langkah BERIKUTNYA di rantai, bukan diam-diam dikerjakan
     * dengan V1 — pelanggan memesan tampilan laporan tertentu.
     */
    if (versiMau) {
        if (! (await hal.locator(`[data-engine="${versiMau}"]`).count().catch(() => 0))) {
            // Tingkat VERSI: versi submitin yang LAIN mungkin masih hidup, jadi
            // langkah submitin berikutnya tetap dicoba.
            return { siap: false, tingkat: 'versi', masalah: `submitin.id tidak menyediakan Turnitin ${versiMau.toUpperCase()}.` };
        }
    } else {
        const adaV1 = await hal.locator('[data-engine="v1"]').count().catch(() => 0);
        const adaV2 = await hal.locator('[data-engine="v2"]').count().catch(() => 0);
        if (! adaV1 && ! adaV2) {
            return { siap: false, tingkat: 'penyedia', masalah: 'submitin.id tidak menyediakan Turnitin V1 maupun V2.' };
        }
    }

    const bayar = await bacaBayar(hal);

    // Disimpan untuk laporan ke Telegram: "kuota" = berapa dokumen lagi yang
    // terbayar — sisa paket bila paketnya dipakai, atau berapa dokumen yang
    // sanggup dibayar saldonya.
    KEADAAN.kuota = bayar.kuota ?? 0;
    KEADAAN.kuotaTeks = bayar.pesan;

    // Kuota & saldo milik AKUN, bukan milik versi: kalau tidak ada yang bisa
    // membayar, versi submitin yang lain pun tidak akan bisa. Tingkat penyedia.
    if (!bayar.ada || bayar.habis) return { siap: false, tingkat: 'penyedia', masalah: bayar.pesan, kuotaHabis: true };

    return { siap: true, bayar };
}

/* ================================================================
 | Mengisi form
 * ================================================================ */

/**
 * Pasang versi Turnitin yang DIMINTA langkah ini — satu versi, bukan "yang mana
 * saja yang ada".
 *
 * Kegagalannya ditandai `alihkan` supaya rantai pindah ke langkah berikutnya
 * (mis. V1 → V2, atau V2 → cekplagiat.id), bukan menggagalkan pesanannya.
 *
 * @param {'v1'|'v2'} mau
 * @returns {Promise<'v1'|'v2'>}
 */
async function pilihVersi(hal, mau) {
    const nilai = () => hal.locator('#plagiarismEngine').inputValue().catch(() => '');

    if (! (await hal.locator(`[data-engine="${mau}"]`).count().catch(() => 0))) {
        throw Object.assign(
            new Error(`submitin.id tidak menyediakan Turnitin ${mau.toUpperCase()}`),
            { alihkan: true, tingkat: 'versi' },
        );
    }

    // Menekan kartu yang SUDAH aktif pernah membuat klik menggantung. V1 sudah
    // terpilih saat halaman dibuka, jadi langkah V1 biasanya tidak mengklik
    // apa pun; langkah V2 selalu harus mengklik.
    if ((await nilai()) !== mau) {
        await domKlik(hal, `.plat-card[data-engine="${mau}"], input[name="_plat_ui"][value="${mau}"]`).catch(() => {});
        await tidur(500);
    }

    if ((await nilai()) === mau) return mau;

    throw Object.assign(
        new Error(`Gagal memilih Turnitin ${mau.toUpperCase()} di form submitin.id`),
        { alihkan: true, tingkat: 'versi' },
    );
}

async function isiForm(hal, tugas, berkasPath, namaBerkas, versiMau) {
    await hal.waitForSelector('#orderForm', { timeout: 30000 });

    // Layanan: Cek Plagiasi
    const tab = hal.locator('button.svc-btn[data-svc="plagiarism"]');
    if (await tab.count() && !(await tab.first().evaluate((e) => e.classList.contains('is-active')))) {
        await tab.first().click();
        await tidur(600);
    }

    /*
     * Versi Turnitin DITENTUKAN LANGKAHNYA, bukan dipilih di sini.
     *
     * Dulu fungsi ini sendiri yang memutuskan V1 dulu lalu V2. Sekarang tiap
     * versi adalah satu langkah di rantai yang disusun admin di dasbor Phoenix
     * (App\Support\SetelanUrutanBot), jadi yang sampai ke sini sudah berupa
     * satu versi yang diminta. Urutan bawaannya tetap V1 → V2 → cekplagiat.id,
     * persis seperti sebelum ini.
     */
    const versi = await pilihVersi(hal, versiMau);

    // Buang berkas sisa percobaan sebelumnya, lalu masukkan berkas tugas.
    const hapus = hal.locator('#fpRemove');
    if (await hapus.count() && await hapus.first().isVisible().catch(() => false)) {
        await hapus.first().evaluate((el) => el.click());
        await tidur(400);
    }

    await hal.setInputFiles('#fileInput', berkasPath);

    const terlihat = await hal.waitForFunction(
        (nama) => document.body.innerText.includes(nama),
        namaBerkas,
        { timeout: 20000 },
    ).catch(() => null);

    if (!terlihat) throw new Error('Berkas tidak terbaca oleh form submitin');

    // Judul = penanda + nomor order, BUKAN nama customer.
    if (await hal.locator('#judulInput').count()) {
        await setNilai(hal, '#judulInput', tugas.judul);
    }

    // Promo dikosongkan, bundel layanan lain dimatikan.
    const promo = hal.locator('#promoInput');
    if (await promo.count() && await promo.inputValue().catch(() => '')) await setNilai(hal, '#promoInput', '');

    if (await hal.locator('#bundleOtherService').count()) {
        await setCentang(hal, '#bundleOtherService', false);
        await tidur(300);
    }

    // Filter sesuai pilihan customer.
    const f = tugas.filter || {};
    await setCentang(hal, 'input[name="excl_biblio"]', !!f.excl_biblio);
    await setCentang(hal, 'input[name="excl_quotes"]', !!f.excl_quotes);

    /*
     * Saringan yang TIDAK ADA di submitin dilewati, bukan membatalkan pesanan.
     *
     * 14 Okt 2026 submitin menonaktifkan Exclude Sources, dan sejak itu tiap
     * pesanan yang memintanya dialihkan ke penyedia cadangan — padahal sisa
     * pesanannya (dokumen, Daftar Pustaka, Kutipan) bisa dikerjakan submitin
     * dengan baik. Satu kotak yang hilang membuang seluruh pekerjaannya ke
     * tempat lain yang lebih mahal dan sering kehabisan koin.
     *
     * Aturannya, atas permintaan 1 Des 2026: ADA di submitin → wajib dipilih;
     * TIDAK ADA → diabaikan dan DICATAT. Dicatat, bukan didiamkan: hasil yang
     * ambangnya tidak sesuai pesanan harus bisa dijelaskan ke customer tanpa
     * perlu membuka VPS.
     */
    const saringanDilewati = [];

    const bisaDipakai = async (sel) => {
        if (! (await hal.locator(sel).count())) return false;

        return ! await hal.locator(sel).first().evaluate((el) => el.disabled).catch(() => true);
    };

    if (f.excl_source) {
        const kata = f.excl_source.tipe === 'words';
        const radio = kata ? '#sourceTypeWords' : '#sourceTypePercent';
        const label = `Exclude Sources < ${f.excl_source.nilai}${kata ? ' kata' : '%'}`;

        if (await bisaDipakai('#exclSourceChk') && await hal.locator(radio).count()) {
            await setCentang(hal, '#exclSourceChk', true);
            await tidur(300);
            await hal.locator(radio).first().evaluate((el) => { if (!el.checked) el.click(); });
            await setNilai(hal, kata ? '#exclSourceWords' : '#exclSourcePercent', f.excl_source.nilai);
        } else {
            saringanDilewati.push(label);
            catat(`  ${label} tidak tersedia di submitin.id — dilewati.`);
        }
    } else {
        await setCentang(hal, '#exclSourceChk', false);
    }

    if (f.excl_match) {
        const label = `Exclude Matches < ${f.excl_match.kata} kata`;

        if (await bisaDipakai('#exclMatchChk') && await hal.locator('#exclMatchWords').count()) {
            await setCentang(hal, '#exclMatchChk', true);
            await tidur(300);
            await setNilai(hal, '#exclMatchWords', f.excl_match.kata);
        } else {
            saringanDilewati.push(label);
            catat(`  ${label} tidak tersedia di submitin.id — dilewati.`);
        }
    } else {
        await setCentang(hal, '#exclMatchChk', false);
    }

    const catatanSaringan = saringanDilewati.length
        ? `${saringanDilewati.join(' & ')} tidak tersedia di submitin.id, jadi saringan itu `
            + 'tidak dipakai. Saringan lain yang dipesan tetap diterapkan.'
        : null;

    /*
     * Metode bayar: PAKET dulu, baru SALDO. QRIS tidak pernah dipilih.
     *
     * 14 Okt 2026 submitin menghapus paket Standard sehingga bot hanya memakai
     * saldo; 23 Nov 2026 akunnya punya paket lagi ("Max", 25x s/d 07/12/2026).
     * Paket itu sudah dibayar di muka, jadi ia yang dipakai lebih dulu dan
     * saldo tinggal cadangannya (lihat bacaBayar).
     */
    const bayar = await bacaBayar(hal);
    if (!bayar.ada || bayar.habis) {
        // Tidak ada yang bisa membayar: pesanan tidak digantung — dikerjakan
        // lewat penyedia cadangan.
        throw Object.assign(new Error(bayar.pesan), { kuotaHabis: true, alihkan: true, tingkat: 'penyedia' });
    }

    // Kartunya ditekan di tingkat DOM: radionya 0x0, klik ala Playwright
    // menggantung sampai timeout.
    const kartu = bayar.pilihan === 'package'
        ? hal.locator('#payMethods [data-pm="package"]').nth(bayar.paketBisa.indeks)
        : hal.locator('#payMethods [data-pm="wallet"]').first();

    await kartu.evaluate((el) => el.click());
    await tidur(800);

    const metode = await hal.locator('#payMethodType').inputValue().catch(() => '');
    if (metode !== bayar.pilihan) {
        throw Object.assign(
            new Error(`Gagal memilih "${NAMA_BAYAR[bayar.pilihan]}" di submitin.id`
                + (metode ? ` (metode yang terpasang: ${metode})` : '')),
            { alihkan: true, tingkat: 'penyedia' },
        );
    }

    /*
     * Paket punya satu pengaman tambahan: nomornya harus benar-benar terpasang
     * di form. `payPackageId` yang kosong atau "0" berarti submitin menganggap
     * pesanan ini tidak memakai paket, dan pesanan bisa berakhir sebagai
     * tagihan — bukan dipotong dari kuota.
     */
    if (bayar.pilihan === 'package') {
        const id = await hal.locator('#payPackageId').inputValue().catch(() => '');

        if (!id || id === '0' || id !== bayar.paketBisa.id) {
            throw Object.assign(
                new Error(`Nomor paket submitin tidak terpasang di form (payPackageId "${id}", `
                    + `seharusnya "${bayar.paketBisa.id}")`),
                { alihkan: true, tingkat: 'penyedia' },
            );
        }
    }

    catat('Metode bayar:', NAMA_BAYAR[bayar.pilihan], '—', bayar.pesan);

    return { bayar, versi, catatanSaringan };
}

/*
 * Kontrol form submitin banyak yang display:none atau berukuran 0x0 (checkbox
 * & radio bergaya kustom). Playwright menolak mengkliknya karena dianggap tidak
 * bisa disentuh pengguna — padahal halamannya memang dirancang begitu. Karena
 * itu penekanan dilakukan di tingkat DOM, sama seperti skrip Tampermonkey.
 */
async function domKlik(hal, sel) {
    const ada = await hal.locator(sel).count();
    if (!ada) throw new Error('Elemen tidak ditemukan di form submitin: ' + sel);

    await hal.locator(sel).first().evaluate((el) => el.click());
}

async function setCentang(hal, sel, mau) {
    const hasil = await hal.locator(sel).first().evaluate((el, mauCentang) => {
        /*
         * Kotak yang dinonaktifkan submitin TIDAK masalah selama keadaannya
         * sudah sesuai yang diminta — mis. Exclude Sources yang mereka cabut
         * 14 Okt 2026: kotaknya mati dan tidak tercentang, dan memang itu yang
         * kita mau untuk pesanan tanpa saringan tersebut. Dulu ini dianggap
         * gagal, sehingga pesanan biasa pun ikut tertolak.
         */
        if (el.disabled) return el.checked === mauCentang ? 'ok' : 'nonaktif';

        if (el.checked !== mauCentang) el.click();

        return el.checked === mauCentang ? 'ok' : 'gagal';
    }, !!mau).catch(() => 'hilang');

    if (hasil === 'hilang') throw new Error('Kotak centang tidak ditemukan di form submitin: ' + sel);
    if (hasil === 'nonaktif') throw new Error('Kotak centang ' + sel + ' dinonaktifkan oleh submitin');
    if (hasil !== 'ok') throw new Error('Gagal mengubah centang ' + sel);
}

/** Isi nilai lewat setter asli + event input/change (kolomnya bisa 0x0). */
async function setNilai(hal, sel, nilai) {
    const ok = await hal.locator(sel).first().evaluate((el, v) => {
        el.disabled = false;
        const setter = Object.getOwnPropertyDescriptor(Object.getPrototypeOf(el), 'value');
        setter && setter.set ? setter.set.call(el, String(v)) : (el.value = String(v));
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));

        return el.value === String(v);
    }, nilai).catch(() => false);

    if (!ok) throw new Error('Gagal mengisi ' + sel);
}

/**
 * Pemeriksaan terakhir sebelum menekan tombol.
 *
 * Pengaman uang. Kalau ada satu saja yang janggal, tidak ada yang dikirim ke
 * submitin — lebih baik tugasnya tertunda daripada salah bayar.
 *
 * @param {{pilihan: 'package'|'wallet', paketBisa: object|null}} bayar hasil bacaBayar() saat form diisi
 */
async function periksaSebelumKirim(hal, namaBerkas, bayar, versiMau) {
    const salah = [];

    const versiTerpilih = await hal.locator('#plagiarismEngine').inputValue().catch(() => '');

    /*
     * Versi yang terpasang harus PERSIS versi yang diminta langkah ini.
     *
     * Pemeriksaan lama berbunyi "V1 wajib selama kartunya masih ada" — aturan
     * yang ditulis keras, jadi langkah V2 yang sengaja dipilih admin akan
     * tertolak di sini padahal itu yang diminta. Yang dijaga sekarang lebih
     * ketat sekaligus lebih tepat: form tidak boleh diam-diam berpindah versi
     * di antara pengisian dan penekanan tombol.
     */
    if (! ['v1', 'v2'].includes(versiTerpilih)) salah.push('versi Turnitin tidak dikenali');
    else if (versiTerpilih !== versiMau) {
        salah.push(`versi terpasang ${versiTerpilih.toUpperCase()}, seharusnya ${String(versiMau).toUpperCase()}`);
    }

    const metode = await hal.locator('#payMethodType').inputValue().catch(() => '');
    if (metode !== bayar.pilihan) {
        salah.push(`metode bayar "${metode || '-'}" bukan "${NAMA_BAYAR[bayar.pilihan]}"`);
    }

    /*
     * Keadaan dibaca ULANG: paket bisa habis atau saldo bisa terpakai pesanan
     * lain selama form diisi, jadi yang dipercaya adalah halaman saat ini —
     * bukan bacaan waktu metodenya dipilih.
     */
    const kini = await bacaBayar(hal);
    if (!kini.ada || kini.habis) salah.push(kini.pesan);

    if (bayar.pilihan === 'package') {
        const id = await hal.locator('#payPackageId').inputValue().catch(() => '');

        if (!id || id === '0') salah.push('nomor paket tidak terpasang di form');
        else if (id !== bayar.paketBisa.id) salah.push(`nomor paket berubah jadi "${id}"`);
        else if (!kini.paketBisa || kini.paketBisa.id !== id) salah.push('paket yang dipilih tidak bisa dipakai lagi');
    }

    // Total yang akan dipotong harus masuk akal: ada angkanya, dan — khusus
    // saldo — tidak melebihi saldonya. Nol pun ditolak: berarti berkasnya belum
    // terhitung. Untuk paket angka ini SENGAJA tidak dibandingkan: submitin
    // tetap menampilkan harga per dokumen walau yang dipotong kuota paket.
    const ringkas = (await hal.locator('#orderForm').innerText().catch(() => '')).replace(/\s+/g, ' ');
    const totalM = ringkas.match(/Total Bayar\s*Rp\s*([\d.]+)/i);
    const total = totalM ? parseInt(totalM[1].replace(/\./g, ''), 10) : null;

    if (total === null) salah.push('Total Bayar tidak terbaca');
    else if (total <= 0) salah.push('Total Bayar Rp 0 — berkasnya belum terhitung');
    else if (bayar.pilihan === 'wallet' && kini.saldo.nilai !== null && total > kini.saldo.nilai) {
        salah.push(`Total Bayar Rp ${total.toLocaleString('id-ID')} melebihi saldo Rp ${kini.saldo.nilai.toLocaleString('id-ID')}`);
    }

    const tombol = hal.locator('#payBtn');
    const teksTombol = (await tombol.textContent().catch(() => '')) || '';

    // Tombolnya ikut berubah jadi "Bayar dengan QRIS" bila metodenya salah —
    // ini pengaman terakhir supaya bot tidak pernah membuat tagihan QRIS.
    const bunyiBenar = bayar.pilihan === 'package' ? /paket/i : /saldo/i;

    if (!bunyiBenar.test(teksTombol) || /qris/i.test(teksTombol)) {
        salah.push(`tombol berbunyi "${teksTombol.trim().slice(0, 40)}" (seharusnya "${NAMA_BAYAR[bayar.pilihan]}")`);
    }

    const adaBerkas = await hal.evaluate((n) => document.body.innerText.includes(n), namaBerkas);
    if (!adaBerkas) salah.push('berkas tugas tidak terlihat di form');

    if (salah.length) {
        throw new Error('Dibatalkan sebelum kirim: ' + salah.join('; ') + '. Tidak ada yang dikirim ke submitin.');
    }

    return tombol;
}

/* ================================================================
 | Halaman status
 * ================================================================ */

function kodeDariUrl(url) {
    try {
        const k = new URL(url).searchParams.get('order');

        return k ? k.trim().toUpperCase() : null;
    } catch {
        return null;
    }
}

/** Ambil PDF laporan lewat sesi browser yang sama (cookie ikut terbawa). */
async function unduhLaporan(hal, ctx) {
    const tombol = hal.locator('a, button').filter({ hasText: /unduh\s+plagiasi/i }).first();
    if (!(await tombol.count())) return null;

    const href = await tombol.getAttribute('href').catch(() => null);
    let url = href && !/^javascript:/i.test(href) && href !== '#' ? new URL(href, hal.url()).href : null;

    if (!url) {
        const data = (await tombol.getAttribute('data-url').catch(() => null))
            || (await tombol.getAttribute('data-href').catch(() => null));
        if (data) url = new URL(data, hal.url()).href;
    }

    if (!url) {
        // Tombol ber-skrip: tangkap unduhannya lewat Playwright.
        const menunggu = hal.waitForEvent('download', { timeout: 60000 }).catch(() => null);
        await tombol.click();
        const unduhan = await menunggu;
        if (!unduhan) return null;

        const tujuan = path.join(os.tmpdir(), 'laporan-' + Date.now() + '.pdf');
        await unduhan.saveAs(tujuan);

        return fs.readFileSync(tujuan);
    }

    const r = await ctx.request.get(url, { timeout: 5 * 60 * 1000 });
    if (!r.ok()) throw new Error('HTTP ' + r.status() + ' saat mengunduh laporan');

    return Buffer.from(await r.body());
}

/* ================================================================
 | Satu tugas, dari awal sampai selesai
 * ================================================================ */

async function kerjakan(ctx, hal, tugas) {
    catat(`Mengerjakan ${tugas.order_number} (${tugas.penanda})`);
    KEADAAN.pekerjaan = tugas.order_number;

    /*
     * Sudah pernah dikirim & dibayar? Jangan diulang.
     *
     * Phoenix menyertakan bot_kode pada tugas yang sedang menunggu hasil (mis.
     * bot restart di tengah jalan, atau laporannya salah dibaca sebagai gagal).
     * Dulu kode itu diabaikan, jadi bot mengunggah lagi dan membayar dua kali.
     * Sekarang ia langsung melanjutkan ke halaman hasilnya.
     */
    if (tugas.bot_kode) {
        const kodeCp = /^CP-/i.test(tugas.bot_kode);
        catat(`${tugas.order_number} sudah terkirim (${tugas.bot_kode}) — langsung menunggu hasilnya, tanpa bayar lagi.`);

        if (kodeCp) {
            const halCp = await ctx.newPage();

            try {
                KEADAAN.penyedia = cekplagiat.NAMA;
                await cekplagiat.keDasbor(halCp);
                await tungguHasilCadangan(halCp, tugas, tugas.bot_kode.slice(3));
            } catch (e) {
                return laporGagal(tugas.id, `Lewat ${cekplagiat.NAMA}: ${e.message || String(e)}`, false, true);
            } finally {
                KEADAAN.penyedia = 'submitin.id';
                await halCp.close().catch(() => {});
            }

            return;
        }

        try {
            await hal.goto(`https://submitin.id/status?order=${encodeURIComponent(tugas.bot_kode)}`,
                { waitUntil: 'domcontentloaded', timeout: 60000 });
            await pastikanLogin(hal);
            await tungguHasil(ctx, hal, tugas, tugas.bot_kode);
        } catch (e) {
            return laporGagal(tugas.id, `Menunggu hasil ${tugas.bot_kode}: ${e.message || String(e)}`, false, true);
        }

        return;
    }

    // 1. Unduh berkas customer dari Phoenix.
    let isi;
    try {
        isi = await api('GET', `/tugas/${tugas.id}/berkas`, null, 'blob');
    } catch (e) {
        return laporGagal(tugas.id, 'Tidak bisa mengunduh berkas customer dari Phoenix: ' + e.message);
    }

    const berkasPath = path.join(os.tmpdir(), tugas.nama_berkas);
    fs.writeFileSync(berkasPath, isi);

    /*
     * 2. Rantai pengecekan — langkah demi langkah, berhenti pada yang berhasil.
     *
     * Urutannya datang dari Phoenix bersama tugasnya (App\Support\SetelanUrutanBot),
     * jadi admin bisa menukarnya dari dasbor tanpa menyentuh berkas ini. Dulu
     * rantainya ditulis keras di sini: V1, lalu V2 hanya bila V1 dicabut, lalu
     * cekplagiat.id hanya bila submitin sama sekali tidak bisa dipakai.
     *
     * PENGAMAN UANG yang TIDAK ikut bisa diatur: langkah berikutnya hanya dicoba
     * kalau langkah ini gagal SEBELUM berkasnya terkirim. Tiap langkah menjawab
     * dengan { lanjut, sebab } (belum ada yang terkirim — silakan coba yang
     * berikutnya) atau { selesai } (sudah dikerjakan, atau sudah dibayar dan
     * gagal — JANGAN dicoba lagi di penyedia lain).
     */
    const rantai = rantaiDari(tugas.urutan);
    catat(`Rantai pengecekan ${tugas.order_number}: ${namaRantai(rantai)}`);

    const sebab = [];

    /*
     * Submitin yang MATI SEBAGAI LAYANAN tidak perlu diketuk sekali lagi.
     *
     * V1 dan V2 tinggal di form yang sama. Kalau formnya tidak termuat, sesi
     * loginnya putus, atau tidak ada yang bisa membayar, jawaban untuk V2 sudah
     * pasti sama dengan jawaban untuk V1 — dan menunggunya berarti 30 detik
     * lagi untuk kepastian yang sudah dipegang. Yang dibedakan: halangan
     * tingkat VERSI (kartunya dicabut) tetap membuat versi sisanya dicoba.
     */
    let submitinMati = null;

    try {
        for (let i = 0; i < rantai.length; i++) {
            const kode = rantai[i];
            const terakhir = i === rantai.length - 1;
            const lewatSubmitinIni = LANGKAH[kode].penyedia === 'submitin.id';

            if (i > 0) catat(`Langkah ${i + 1}/${rantai.length}: ${LANGKAH[kode].nama}`);

            if (lewatSubmitinIni && submitinMati) {
                catat(`${LANGKAH[kode].nama} dilewati — submitin.id sendiri yang tidak bisa dipakai.`);
                sebab.push(`${LANGKAH[kode].nama}: ikut terhalang (${submitinMati})`);
                continue;
            }

            const hasil = kode === 'cekplagiat'
                ? await lewatCekplagiat(ctx, tugas, berkasPath, terakhir, sebab)
                : await lewatSubmitin(ctx, hal, tugas, berkasPath, LANGKAH[kode].versi);

            if (hasil.selesai) return;

            const ringkas = String(hasil.sebab || 'tidak bisa dipakai').split('\n')[0].slice(0, 160);
            catat(`${LANGKAH[kode].nama} tidak bisa dipakai: ${ringkas}`);
            sebab.push(`${LANGKAH[kode].nama}: ${ringkas}`);

            if (lewatSubmitinIni && hasil.tingkat === 'penyedia') submitinMati = ringkas;
        }

        /*
         * Seluruh rantai habis tanpa satu pun berkas terkirim.
         *
         * Ditandai butuh admin, bukan dicoba ulang sendiri: yang menghalangi
         * ada di sisi penyedia (layanan mati, kuota habis, versi dicabut), dan
         * mencoba lagi tiap menit hanya mencatat sebab yang sama berulang kali.
         * Sebab TIAP langkah disebutkan supaya admin tidak perlu membuka log VPS.
         */
        // Alarm dasbor dipasang SEKARANG, dengan sebab yang baru saja terbukti
        // per langkah — bukan menunggu detak berikutnya tiga menit lagi.
        await api('POST', '/detak', formulir({
            semua_mati: 1,
            langkah_mati: sebab.join('; ').slice(0, 500),
        })).catch(() => {});

        return laporGagal(
            tugas.id,
            `Tidak ada langkah pengecekan yang bisa dipakai. ${sebab.join(' | ')}`,
            false,
            true,
        );
    } finally {
        fs.rmSync(berkasPath, { force: true });
    }
}

/** Sebab langkah-langkah sebelumnya, untuk ditempelkan ke pesan gagal. */
function ekorSebab(sebab) {
    return sebab.length ? ` Langkah sebelumnya: ${sebab.join(' | ')}.` : '';
}

/* ================================================================
 | Satu langkah: submitin.id dengan satu versi Turnitin
 * ================================================================ */

/**
 * Satu percobaan lewat submitin.id memakai versi Turnitin yang DIMINTA langkah
 * ini — bukan "versi mana saja yang tersedia".
 *
 * @param {'v1'|'v2'} versiMau
 * @returns {Promise<{selesai: true}|{lanjut: true, sebab: string}>}
 */
async function lewatSubmitin(ctx, hal, tugas, berkasPath, versiMau) {
    KEADAAN.penyedia = 'submitin.id';

    let dipakai = berkasPath;
    let berkasKecil = null;

    try {
        // Batas submitin 50 MB. Berkas yang lebih besar dikecilkan dulu —
        // gambarnya saja, teksnya dijaga utuh (lihat kecilkanBerkas).
        const hasil = kecilkanBerkas(berkasPath, tugas.nama_berkas);
        dipakai = hasil.berkas;
        if (hasil.diubah) berkasKecil = hasil.berkas;
    } catch (e) {
        /*
         * Berkasnya tidak bisa dikecilkan sampai batas submitin. BUKAN akhir
         * rantai: tiap penyedia punya batasnya sendiri dan pengecilannya
         * diulang dari berkas asli di langkah berikutnya. Dulu ini langsung
         * menggagalkan pesanan, sebelum cadangan sempat dicoba.
         */
        return { lanjut: true, tingkat: 'penyedia', sebab: e.message };
    }

    try {
        // Form submitin bisa dipakai untuk versi yang diminta langkah ini?
        try {
            await keForm(hal);
            const siap = await periksaSiap(hal, versiMau);

            KEADAAN.submitinSiap = siap.siap;
            KEADAAN.submitinPesan = siap.siap ? (siap.bayar?.pesan ?? 'siap') : siap.masalah;
            KEADAAN.submitinCekAt = Date.now();

            if (!siap.siap) return { lanjut: true, tingkat: siap.tingkat ?? 'penyedia', sebab: siap.masalah };
        } catch (e) {
            KEADAAN.submitinSiap = false;
            KEADAAN.submitinPesan = pesanManusia(e.message || e);
            KEADAAN.submitinCekAt = Date.now();

            // Form submitin tidak bisa dibuka sama sekali — versi lain pun tidak
            // akan bisa. Tingkat penyedia, supaya langkah submitin sisanya
            // dilewati tanpa menunggu 30 detik lagi untuk jawaban yang sama.
            return { lanjut: true, tingkat: 'penyedia', sebab: e.message || String(e) };
        }

        const { versi, bayar, catatanSaringan } = await isiForm(hal, tugas, dipakai, tugas.nama_berkas, versiMau);
        await tidur(900);

        /*
         * Catatan untuk kartu dasbor, bukan cuma log VPS.
         *
         * Dua hal yang perlu diketahui admin tentang hasil ini: versi Turnitin
         * yang dipakai, dan saringan yang tidak bisa diterapkan submitin.
         * Keduanya digabung supaya yang membaca kartu tahu seluruh penyimpangan
         * dari yang dipesan tanpa harus membuka tempat lain.
         *
         * Kalimat versinya tidak lagi menyebut "karena submitin mencabut V1":
         * sejak urutannya bisa diatur dari dasbor, V2 juga dipakai karena admin
         * memang menaruhnya di depan.
         */
        const catatanVersi = [
            versi === 'v2' ? 'Dikerjakan dengan Turnitin V2 — tampilan laporannya berbeda dari V1.' : null,
            catatanSaringan,
        ].filter(Boolean).join(' ') || null;

        const tombol = await periksaSebelumKirim(hal, tugas.nama_berkas, bayar, versi);

        // 3. Mode aman: berhenti di sini. Form terisi lengkap, tapi tidak ada
        //    yang dikirim dan kuota tidak terpakai.
        if (CFG.mode !== 'penuh') {
            // Yang dipotret FORMNYA saja: tangkapan halaman penuh membuat bukti
            // yang penting tenggelam di antara materi promosi submitin.
            const potret = path.join(CFG.potret, `aman-${tugas.order_number}-${Date.now()}.png`);
            const formEl = hal.locator('#orderForm');
            await (await formEl.count()
                ? formEl.screenshot({ path: potret })
                : hal.screenshot({ path: potret, fullPage: true }));
            catat('MODE AMAN — form terisi tapi TIDAK dikirim. Tangkapan layar:', potret);

            await laporGagal(
                tugas.id,
                `Mode aman: form submitin (Turnitin ${versi.toUpperCase()}) sudah terisi lengkap dan `
                    + 'lolos semua pemeriksaan, tetapi bot sengaja berhenti sebelum menekan '
                    + `"${NAMA_BAYAR[bayar.pilihan]}". Ubah MODE=penuh di server untuk menjalankannya sungguhan.`,
                false,
                true,
            );

            return { selesai: true };
        }

        // 4. Kirim. Dicatat sebelum klik supaya tidak pernah terkirim dua kali.
        catat(`Klik "${NAMA_BAYAR[bayar.pilihan]}" untuk`, tugas.order_number);
        await tutupPromo(hal);

        const pindah = hal.waitForURL(/\/status\?order=/i, { timeout: 10 * 60 * 1000 }).catch(() => null);

        // Klik biasa dulu; kalau ada yang menghalangi, ulangi di tingkat DOM.
        try {
            await tombol.click({ timeout: 15000 });
        } catch (e) {
            catat('Klik biasa terhalang (' + e.message.split('\n')[0].slice(0, 60) + ') — diulang lewat DOM.');
            await tombol.evaluate((el) => el.click());
        }

        await pindah;

        const galat = await hal.locator('#alertError.show').textContent().catch(() => null);
        if (galat && hal.url().includes('/services/plagiarism')) {
            await laporGagal(tugas.id, 'submitin.id menolak: ' + galat.trim());

            return { selesai: true };
        }

        const kode = kodeDariUrl(hal.url());
        if (!kode) {
            /*
             * Tombolnya SUDAH ditekan: kuota/saldo bisa saja terpotong. Rantai
             * berhenti di sini — langkah berikutnya akan membayar untuk dokumen
             * yang sama. Admin yang memeriksa riwayat submitin.
             */
            await laporGagal(
                tugas.id,
                `Setelah "${NAMA_BAYAR[bayar.pilihan]}", submitin.id membuka ` + hal.url().split('?')[0]
                    + ' (bukan halaman status). Cek riwayat pesanan submitin untuk ' + tugas.penanda + '.',
                false,
                true,
            );

            return { selesai: true };
        }

        // 5. Cocokkan penanda sebelum kode dicatat — jangan sampai hasil tertukar.
        const cocok = await hal.waitForFunction(
            (p) => document.body.innerText.includes(p),
            tugas.penanda,
            { timeout: 30000 },
        ).catch(() => null);

        if (!cocok) {
            await laporGagal(
                tugas.id,
                `Halaman status ${kode} tidak memuat penanda ${tugas.penanda}. Hasil tidak diambil agar tidak tertukar.`,
                false,
                true,
            );

            return { selesai: true };
        }

        await api('POST', `/tugas/${tugas.id}/terkirim`, formulir({ kode }));
        catat(`Terkirim: ${tugas.order_number} → ${kode}`);

        // 6. Tunggu laporannya keluar.
        await tungguHasil(ctx, hal, tugas, kode, catatanVersi);

        return { selesai: true };
    } catch (e) {
        /*
         * Halangan yang khusus langkah ini (versi dicabut, saringan yang
         * submitin nonaktifkan, tidak ada yang bisa membayar): rantai pindah ke
         * langkah berikutnya. Yang lain dinyatakan gagal — termasuk pemeriksaan
         * terakhir sebelum tombol, karena form yang janggal pantas dilihat
         * manusia, bukan dicoba lagi di penyedia lain.
         */
        if (e.alihkan) return { lanjut: true, tingkat: e.tingkat ?? 'penyedia', sebab: e.message || String(e) };

        await laporGagal(tugas.id, e.message || String(e), !!e.kuotaHabis);

        return { selesai: true };
    } finally {
        if (berkasKecil) fs.rmSync(path.dirname(berkasKecil), { recursive: true, force: true });
    }
}

/* ================================================================
 | Penyedia cadangan: cekplagiat.id
 * ================================================================ */

/**
 * Satu langkah lewat cekplagiat.id.
 *
 * Dulu hanya "penyedia cadangan saat submitin mati"; sekarang satu langkah
 * seperti yang lain, dan admin boleh menaruhnya di urutan mana pun — termasuk
 * paling depan. Karena itu keadaan "belum bisa dipakai" (koin kurang, sesi
 * habis) TIDAK lagi otomatis berarti pesanannya berhenti: selama masih ada
 * langkah sesudahnya, rantai lanjut ke sana.
 *
 * Berkas customer-nya sudah terunduh dan bernama penanda (bukan nama asli
 * customer), sama seperti jalur submitin. Pengaman yang dipertahankan: koin
 * diperiksa dua kali (sebelum & sesudah form terisi), berkas yang sudah pernah
 * terunggah dipakai ulang tanpa bayar, dan mode aman tetap berhenti sebelum
 * tombol terakhir.
 *
 * @param {boolean} terakhir langkah penghabisan di rantai?
 * @param {string[]} sebab sebab langkah-langkah sebelumnya, untuk pesan gagal
 * @returns {Promise<{selesai: true}|{lanjut: true, sebab: string}>}
 */
async function lewatCekplagiat(ctx, tugas, berkasPath, terakhir, sebab) {
    /*
     * Dimatikan di VPS (CEKPLAGIAT=0) — bukan di dasbor. Dua sakelar untuk satu
     * hal memang membingungkan, tapi yang di .env adalah pengaman mesin (cookie
     * sesi belum dititipkan, Chromium belum siap) sedangkan yang di dasbor
     * adalah keputusan dagang. Yang mati di salah satunya dilewati.
     */
    if (!CFG.cekplagiat) {
        return { lanjut: true, sebab: 'penyedia dimatikan di .env VPS (CEKPLAGIAT=0)' };
    }

    catat(`Mengerjakan ${tugas.order_number} lewat ${cekplagiat.NAMA}`);

    const catatanSaringan = cekplagiat.catatanSaringan(tugas.filter);
    if (catatanSaringan) catat('  ' + catatanSaringan);

    // Kabari Phoenix SEKARANG, bukan nanti saat berkasnya terkirim: kartu di
    // dasbor pernah tertulis "mengunggah ke submitin.id" padahal koin
    // cekplagiat sudah terpotong.
    KEADAAN.penyedia = cekplagiat.NAMA;
    await api('POST', '/detak', formulir({ tugas: String(tugas.id), penyedia: cekplagiat.NAMA })).catch(() => {});

    const hal = await ctx.newPage();
    let berkasKecil = null;

    /*
     * Sudah menyentuh tombol "Proses dan Unggah"? Begitu ia ditekan, koinnya
     * terpotong — dan kegagalan apa pun sesudah itu TIDAK boleh membuat rantai
     * lanjut ke penyedia berikutnya, karena satu dokumen akan dibayar dua kali.
     * Dinaikkan SEBELUM kirim(), bukan sesudah: kalau klik pertamanya berhasil
     * lalu bagian setelahnya yang gagal, uangnya tetap sudah keluar.
     */
    let dicobaKirim = false;

    try {
        const siap = await cekplagiat.periksaSiap(hal, CFG.cekplagiatKoinMin);
        KEADAAN.koinCadangan = siap.koin;

        if (!siap.siap) {
            // Koin terbaca tapi kurang = butuh admin mengisi (jeda panjang).
            // Koin TIDAK terbaca = kemungkinan gangguan sesaat (jeda pendek),
            // jangan sampai antrean berhenti setengah jam karena halaman lambat.
            KEADAAN.cadanganDiamSampai = Date.now()
                + (siap.koin === null ? JEDA_CADANGAN_SEBENTAR_MS : JEDA_CADANGAN_MS);

            // Masih ada langkah sesudah ini: dokumennya belum disentuh di sini,
            // jadi tidak ada alasan menggantungnya — lanjut saja.
            if (!terakhir) return { lanjut: true, sebab: siap.pesan };

            /*
             * Koin habis bukan salah dokumennya: dikembalikan ke antrean supaya
             * begitu admin mengisi koin, bot mengerjakannya SENDIRI. Halangan
             * lain (sesi habis dll) tetap butuh admin.
             */
            if (siap.koin !== null && siap.koin < CFG.cekplagiatKoinMin) {
                await kembalikanKeAntrean(tugas.id, `Menunggu koin ${cekplagiat.NAMA}: ${siap.pesan}`);

                return { selesai: true };
            }

            await laporGagal(tugas.id, `${cekplagiat.NAMA} belum bisa dipakai: ${siap.pesan}${ekorSebab(sebab)}`, false, true);

            return { selesai: true };
        }

        // Batas cekplagiat.id 10 MB — lebih ketat dari 20 MB yang diterima
        // Phoenix dari pelanggan, jadi pengecilan PDF memang terpakai di sini.
        let dipakai = berkasPath;
        try {
            const hasil = kecilkanBerkas(berkasPath, tugas.nama_berkas, cekplagiat.BATAS_MB);
            dipakai = hasil.berkas;
            if (hasil.diubah) berkasKecil = hasil.berkas;
        } catch (e) {
            if (!terakhir) return { lanjut: true, sebab: e.message };

            await laporGagal(tugas.id, `Lewat ${cekplagiat.NAMA}, tetapi berkasnya: ${e.message}${ekorSebab(sebab)}`, false, true);

            return { selesai: true };
        }

        KEADAAN.penyedia = cekplagiat.NAMA;

        /*
         * Sudah pernah diunggah? Jangan bayar dua kali.
         *
         * Percobaan sebelumnya bisa saja berhasil menekan "Proses dan Unggah"
         * (koin terpotong) lalu gagal membaca kodenya. Berkasnya dikenali dari
         * nama penanda PD-… yang unik per unggahan.
         */
        const sudahAda = await cekplagiat.cariDokumen(hal, tugas.nama_berkas);

        if (sudahAda) {
            catat(`${tugas.order_number} sudah pernah diunggah ke ${cekplagiat.NAMA} (${sudahAda}) — hasilnya diambil, koin tidak dipakai lagi.`);

            await api('POST', `/tugas/${tugas.id}/terkirim`, formulir({ kode: 'CP-' + sudahAda }));
            await tungguHasilCadangan(hal, tugas, sudahAda);

            return { selesai: true };
        }

        const { biaya } = await cekplagiat.isiForm(hal, tugas, dipakai, tugas.nama_berkas);

        // Koin dibaca lagi SESUDAH form terisi: biayanya baru pasti di sini.
        if (biaya !== null && siap.koin !== null && biaya > siap.koin) {
            KEADAAN.cadanganDiamSampai = Date.now() + JEDA_CADANGAN_MS;

            /*
             * Sengaja TIDAK memakai tanda "kuota habis" milik Phoenix: tanda itu
             * lengket sampai admin menekan "kuota sudah diisi", jadi bot akan
             * tetap diam walaupun submitin sudah pulih. Kekurangan koin di sini
             * cukup ditahan di VPS saja.
             */
            // Belum ada yang dibayar di sini (tombolnya belum ditekan), jadi
            // langkah berikutnya masih boleh dicoba lebih dulu.
            if (!terakhir) {
                return { lanjut: true, sebab: `butuh ${biaya} koin, sisa ${siap.koin}` };
            }

            await kembalikanKeAntrean(
                tugas.id,
                `Menunggu koin ${cekplagiat.NAMA}: butuh ${biaya} koin, sisa ${siap.koin}. `
                    + 'Isi di https://www.cekplagiat.id/u — bot melanjutkan sendiri sesudah terisi.',
            );

            return { selesai: true };
        }

        if (CFG.mode !== 'penuh') {
            const potret = path.join(CFG.potret, `cadangan-${tugas.order_number}-${Date.now()}.png`);
            await hal.locator('[role=dialog]').first().screenshot({ path: potret }).catch(() => hal.screenshot({ path: potret }));
            catat('MODE AMAN — form cekplagiat.id terisi tapi TIDAK dikirim. Tangkapan layar:', potret);

            await laporGagal(
                tugas.id,
                `Mode aman: form ${cekplagiat.NAMA} sudah terisi lengkap (biaya ${biaya ?? '?'} koin) `
                    + 'tetapi bot sengaja berhenti sebelum menekan "Proses dan Unggah".',
                false,
                true,
            );

            return { selesai: true };
        }

        catat(`Kirim ke ${cekplagiat.NAMA} untuk ${tugas.order_number} (biaya ${biaya ?? '?'} koin)`);
        dicobaKirim = true;
        const kode = await cekplagiat.kirim(hal, tugas.nama_berkas);

        await api('POST', `/tugas/${tugas.id}/terkirim`, formulir({ kode: 'CP-' + kode }));
        catat(`Terkirim: ${tugas.order_number} → ${cekplagiat.NAMA} ${kode}`);

        await tungguHasilCadangan(hal, tugas, kode);

        return { selesai: true };
    } catch (e) {
        if (e.sesiHabis) KEADAAN.cadanganDiamSampai = Date.now() + JEDA_CADANGAN_MS;

        /*
         * Kegagalan SESUDAH tombol ditekan tidak boleh dicoba ulang sendiri:
         * koinnya sudah terpotong, jadi percobaan berikutnya membayar dua kali
         * untuk satu pesanan. Karena itu rantai hanya boleh lanjut selama tombol
         * itu BELUM disentuh (dicobaKirim) dan penyedianya tidak melaporkan
         * berkasnya sudah masuk (e.sudahTerkirim).
         */
        if (!terakhir && !dicobaKirim && !e.sudahTerkirim) {
            return { lanjut: true, sebab: e.message || String(e) };
        }

        await laporGagal(
            tugas.id,
            `Lewat ${cekplagiat.NAMA}: ${e.message || String(e)}${ekorSebab(sebab)}`,
            false,
            !!e.sesiHabis || !!e.sudahTerkirim,
        );

        return { selesai: true };
    } finally {
        KEADAAN.penyedia = 'submitin.id';
        if (berkasKecil) fs.rmSync(path.dirname(berkasKecil), { recursive: true, force: true });
        await hal.close().catch(() => {});
    }
}

async function tungguHasilCadangan(hal, tugas, kode) {
    // Penyesuaian saringan (kalau ada) ikut dikirim bersama hasil, supaya
    // tercatat di kartu dasbor — bukan cuma di log VPS.
    const catatan = cekplagiat.catatanSaringan(tugas.filter);

    const mulai = Date.now();
    let detak = Date.now();

    for (;;) {
        if (Date.now() - mulai > BATAS_HASIL_MS) {
            return laporGagal(tugas.id, `Laporan ${cekplagiat.NAMA} ${kode} belum keluar setelah 60 menit.`);
        }

        const keadaan = await cekplagiat.bacaKeadaan(hal, kode);

        if (keadaan.gagal) {
            return laporGagal(tugas.id, `${cekplagiat.NAMA} menandai dokumen ${kode} gagal/dibatalkan.`);
        }

        if (keadaan.selesai) {
            const isi = await cekplagiat.unduhLaporan(hal);
            if (!isi) throw new Error('Tombol "Unduh Hasil" ada, tapi berkasnya tidak terambil.');
            if (isi.subarray(0, 5).toString() !== '%PDF-') throw new Error('Yang terunduh dari cekplagiat.id bukan PDF.');

            const fd = new FormData();
            fd.append('kode', 'CP-' + kode);
            if (keadaan.persen !== null) fd.append('persen', String(keadaan.persen));
            if (catatan) fd.append('catatan', catatan);
            fd.append('berkas', new Blob([isi], { type: 'application/pdf' }), `Turnitin-${tugas.order_number}.pdf`);

            const r = await api('POST', `/tugas/${tugas.id}/hasil`, fd);
            catat(`SELESAI ${tugas.order_number} (${keadaan.persen ?? '?'}%) lewat ${cekplagiat.NAMA} — `
                + (r.status === 'selesai' ? 'terkirim ke customer' : 'perlu dilengkapi admin'));

            KEADAAN.selesaiHariIni += 1;
            KEADAAN.pekerjaan = '';
            KEADAAN.koinCadangan = await cekplagiat.bacaKoin(hal);

            return;
        }

        if (Date.now() - detak > JEDA_DETAK_MS) {
            api('POST', '/detak', formulir({ tugas: String(tugas.id), penyedia: KEADAAN.penyedia })).catch(() => {});
            detak = Date.now();
        }

        await tidur(JEDA_MUAT_ULANG_MS);
    }
}

async function tungguHasil(ctx, hal, tugas, kode, catatan = null) {
    const mulai = Date.now();
    let detak = Date.now();

    for (;;) {
        if (Date.now() - mulai > BATAS_HASIL_MS) {
            return laporGagal(tugas.id, `Laporan ${kode} belum keluar setelah 60 menit.`);
        }

        const teks = await hal.locator('body').innerText().catch(() => '');

        if (!teks.includes(tugas.penanda)) {
            return laporGagal(tugas.id, `Halaman status ${kode} tidak memuat penanda ${tugas.penanda}. Hasil tidak diambil.`);
        }

        const siap = await hal.locator('a, button').filter({ hasText: /unduh\s+plagiasi/i }).count();

        /*
         * Laporan yang SUDAH ada selalu menang.
         *
         * 14 Okt 2026 halaman status Turnitin V2 membuat bot melaporkan
         * "gagal/refund" padahal pesanannya Selesai 23% dengan tombol unduh
         * siap: penanda .badge-failed/.badge-refund ikut ada di DOM meski tidak
         * terlihat. Jadi penandanya hanya dipercaya bila BENAR-BENAR tampak,
         * dan hanya diperiksa saat laporannya memang belum keluar.
         */
        if (!siap) {
            const ditolak = await hal.locator('.badge-failed, .badge-refund')
                .evaluateAll((daftar) => daftar.some((e) => e.offsetParent !== null))
                .catch(() => false);

            if (ditolak) {
                return laporGagal(tugas.id, `submitin.id menandai pesanan ${kode} gagal/refund.`);
            }
        }

        if (siap) {
            const isi = await unduhLaporan(hal, ctx);
            if (!isi) throw new Error('Tombol "Unduh Plagiasi" ada, tapi alamat berkasnya tidak dikenali.');
            if (isi.subarray(0, 5).toString() !== '%PDF-') throw new Error('Yang terunduh bukan PDF.');

            // V1 memakai .sim-value; V2 hanya menuliskannya sebagai teks besar
            // di bawah "SIMILARITY SCORE".
            const persenTeks = await hal.locator('.sim-value').first().textContent().catch(() => '');
            let persen = parseInt(String(persenTeks).replace(/[^\d]/g, ''), 10);

            if (Number.isNaN(persen)) {
                const cocok = teks.replace(/\s+/g, ' ').match(/SIMILARITY SCORE\s*(\d{1,3})\s*%/i);
                if (cocok) persen = parseInt(cocok[1], 10);
            }

            const fd = new FormData();
            fd.append('kode', kode);
            if (!Number.isNaN(persen)) fd.append('persen', String(persen));
            if (catatan) fd.append('catatan', catatan);
            fd.append('berkas', new Blob([isi], { type: 'application/pdf' }), `Turnitin-${tugas.order_number}.pdf`);

            const r = await api('POST', `/tugas/${tugas.id}/hasil`, fd);
            catat(`SELESAI ${tugas.order_number} (${Number.isNaN(persen) ? '?' : persen}%) — `
                + (r.status === 'selesai' ? 'terkirim ke customer' : 'perlu dilengkapi admin'));

            KEADAAN.selesaiHariIni += 1;
            KEADAAN.pekerjaan = '';
            if (KEADAAN.kuota !== null && KEADAAN.kuota > 0) KEADAAN.kuota -= 1;

            return;
        }

        if (Date.now() - detak > JEDA_DETAK_MS) {
            api('POST', '/detak', formulir({ tugas: String(tugas.id), penyedia: KEADAAN.penyedia })).catch(() => {});
            detak = Date.now();
        }

        await tidur(JEDA_MUAT_ULANG_MS);
        await hal.reload({ waitUntil: 'domcontentloaded', timeout: 60000 }).catch(() => {});
        await pastikanLogin(hal);
    }
}

/* ================================================================
 | Putaran utama
 * ================================================================ */

/**
 * Submitin bisa dipakai sekarang? Sekalian dicatat ke KEADAAN supaya laporan
 * ke Telegram bisa menyebut keadaan KEDUA penyedia, bukan cuma "bot hidup".
 */
async function submitinSiap(hal) {
    let siap = false;
    let pesan = '';

    try {
        await keForm(hal);
        const hasil = await periksaSiap(hal);
        siap = hasil.siap;
        pesan = hasil.siap ? (hasil.bayar?.pesan ?? 'siap') : hasil.masalah;
    } catch (e) {
        pesan = pesanManusia(e.message || e);
    }

    KEADAAN.submitinSiap = siap;
    KEADAAN.submitinPesan = pesan;
    KEADAAN.submitinCekAt = Date.now();

    return siap;
}

/**
 * Pantauan berkala saat bot sedang menganggur.
 *
 * Tanpa ini laporan ke Telegram hanya berubah waktu ada pesanan, jadi submitin
 * yang mati (atau pulih) baru ketahuan saat ada pelanggan — terlambat.
 * Submitin dicek tiap 10 menit, koin cadangan tiap 30 menit; keduanya cuma satu
 * kali buka halaman, jadi ringan untuk VPS 1 vCPU.
 */
async function pantauPenyedia(ctx, hal) {
    // Penyedia yang sudah dimatikan admin tidak perlu ditengok: membukanya tiap
    // 10 menit hanya menghabiskan RAM VPS 1 vCPU dan mengirimkan "submitin
    // bermasalah" ke Telegram untuk layanan yang memang sengaja tidak dipakai.
    const adaSubmitin = KEADAAN.rantai.some((kode) => LANGKAH[kode].penyedia === 'submitin.id');
    const adaCadangan = KEADAAN.rantai.includes('cekplagiat');

    if (adaSubmitin && Date.now() - KEADAAN.submitinCekAt > SELANG_PANTAU_SUBMITIN_MS) {
        const sebelum = KEADAAN.submitinSiap;
        const sekarang = await submitinSiap(hal);

        if (sebelum !== null && sebelum !== sekarang) {
            catat(sekarang
                ? 'submitin.id PULIH — tugas kembali lewat submitin.'
                : `submitin.id bermasalah: ${KEADAAN.submitinPesan}`);
        }
    }

    const selangKoin = KEADAAN.koinCadangan !== null && KEADAAN.koinCadangan < CFG.cekplagiatKoinMin
        ? SELANG_PANTAU_KOIN_SIBUK_MS
        : SELANG_PANTAU_KOIN_MS;

    if (CFG.cekplagiat && adaCadangan && Date.now() - KEADAAN.koinCekAt > selangKoin) {
        KEADAAN.koinCekAt = Date.now();
        const halCp = await ctx.newPage();

        try {
            await cekplagiat.keDasbor(halCp);
            KEADAAN.koinCadangan = await cekplagiat.bacaKoin(halCp);

            // Koin sudah cukup lagi? Jangan tunggu sisa jeda — lanjut sekarang.
            if (KEADAAN.koinCadangan !== null && KEADAAN.koinCadangan >= CFG.cekplagiatKoinMin
                && KEADAAN.cadanganDiamSampai > Date.now()) {
                catat(`Koin ${cekplagiat.NAMA} sudah ${KEADAAN.koinCadangan} — antrean dilanjutkan sekarang.`);
                KEADAAN.cadanganDiamSampai = 0;
            }
        } catch (e) {
            KEADAAN.koinCadangan = null;
            catat('Koin cekplagiat.id tidak terbaca:', String(e.message || e).split('\n')[0].slice(0, 120));
        } finally {
            await halCp.close().catch(() => {});
        }
    }
}

async function putaran(ctx, hal) {
    let detak = 0;

    for (;;) {
        try {
            // Laporan tiap putaran: itu juga jalur perintah dari Telegram.
            await lapor();

            if (Date.now() - detak > JEDA_DETAK_MS) {
                /*
                 * `semua_mati` dikirim TIAP detak, termasuk nilai 0 — justru
                 * nilai 0 itu yang menghapus kartu alarm di dasbor begitu salah
                 * satu penyedia pulih. Kartu yang hanya bisa dipasang dan tidak
                 * pernah dilepas akan dibaca admin sebagai "masih rusak" selama
                 * berhari-hari sesudah masalahnya selesai.
                 */
                const mati = keadaanRantai();

                await api('POST', '/detak', formulir({
                    versi: 'vps-1.0',
                    semua_mati: mati.semuaMati ? 1 : 0,
                    langkah_mati: mati.semuaMati ? ringkasMati(mati.alasan) : '',
                })).catch(() => {});
                detak = Date.now();
            }

            if (KEADAAN.dijedaLokal) {
                await tidur(CFG.jeda);
                continue;
            }

            /*
             * Mode aman TIDAK menyentuh antrean sama sekali.
             *
             * Memanggil /tugas membuat Phoenix menandai unggahan itu "dipegang
             * bot"; kalau lalu dilepas sebagai gagal (seperti yang dilakukan
             * mode aman), pesanan pelanggan sungguhan ikut jadi korban uji
             * coba. Selama belum mode penuh, bot hanya berdetak — pengujian
             * dilakukan manual dengan `node bot.mjs --sekali`.
             */
            if (CFG.mode !== 'penuh' && !CFG.sekali) {
                await tidur(CFG.jeda);
                continue;
            }

            await pantauPenyedia(ctx, hal);

            /*
             * Antrean hanya diambil kalau SETIDAKNYA SATU langkah aktif masih
             * bisa dipakai. Dulu syaratnya ditulis sebagai "cadangan sedang
             * diam DAN submitin tidak siap" — benar selama rantainya tetap
             * submitin → cadangan, tetapi salah begitu admin bisa mematikan
             * salah satunya: submitin yang sudah dicabut dari rantai tetap
             * dihitung sebagai jalan keluar, dan pesanan diambil lalu digagalkan
             * tiap menit hanya untuk mencatat sebab yang sama.
             *
             * Jawabannya diambil dari keadaanRantai(), SATU tempat yang juga
             * dipakai alarm dasbor — dua perumusan "tidak ada yang bisa dipakai"
             * pada akhirnya akan berbeda pendapat.
             */
            const matiSekarang = keadaanRantai();

            if (matiSekarang.semuaMati) {
                if (!KEADAAN.sudahLaporDiam) {
                    catat('Tidak ada langkah yang bisa dipakai sekarang — antrean tidak diambil dulu. '
                        + ringkasMati(matiSekarang.alasan));
                    KEADAAN.sudahLaporDiam = true;
                }

                await tidur(CFG.jeda);
                continue;
            }

            KEADAAN.sudahLaporDiam = false;

            const r = await api('GET', '/tugas');

            /*
             * Rantai yang berlaku, diingat untuk putaran berikutnya: gerbang di
             * atas berjalan SEBELUM /tugas dipanggil, jadi ia memakai kabar
             * terakhir — bukan kabar yang belum pernah datang.
             *
             * Daftar KOSONG sengaja tidak menimpa apa pun: Phoenix memakainya
             * untuk "semua langkah dimatikan" dan sudah menyertakan dijeda, jadi
             * memperlakukannya sebagai rantai bawaan hanya akan menulis kabar
             * perubahan urutan yang tidak pernah terjadi.
             */
            if (Array.isArray(r.urutan) && r.urutan.length) {
                const rantaiBaru = rantaiDari(r.urutan);

                if (namaRantai(rantaiBaru) !== namaRantai(KEADAAN.rantai)) {
                    catat(`Urutan pengecekan diubah dari dasbor: ${namaRantai(rantaiBaru)}`);
                    KEADAAN.rantai = rantaiBaru;
                }
            }

            if (r.dijeda) {
                catat(r.sebab_jeda || 'Bot dijeda dari dasbor Phoenix.');
            } else if (r.tugas) {
                await kerjakan(ctx, hal, r.tugas);
            }
        } catch (e) {
            catat('Putaran gagal:', e.message);
        }

        if (CFG.sekali) return;

        await tidur(CFG.jeda);
    }
}

async function jalan() {
    for (const [kunci, nilai] of Object.entries({
        PHOENIX_URL: CFG.phoenix, PHOENIX_TOKEN: CFG.token, SUBMITIN_EMAIL: CFG.email, SUBMITIN_PASSWORD: CFG.sandi,
    })) {
        if (!nilai) throw new Error(`${kunci} belum diisi di .env`);
    }

    catat(`Bot mulai — mode ${CFG.mode.toUpperCase()}, tanya antrean tiap ${CFG.jeda / 1000} detik.`);
    if (CFG.mode !== 'penuh') {
        catat('MODE AMAN: antrean TIDAK diambil sama sekali, jadi pesanan pelanggan aman.');
        catat('Uji satu tugas secara manual dengan: node bot.mjs --sekali');
    }

    const ctx = await bukaBrowser();
    const hal = ctx.pages()[0] ?? await ctx.newPage();

    const tutup = async () => {
        catat('Berhenti…');
        await ctx.close().catch(() => {});
        process.exit(0);
    };
    process.on('SIGTERM', tutup);
    process.on('SIGINT', tutup);

    await muatCookieCadangan(ctx);

    try {
        /*
         * Submitin yang sedang mati TIDAK boleh mematikan bot.
         *
         * Sampai 13 Okt 2026 kegagalan di sini melempar sampai ke luar, proses
         * keluar dengan kode 1, dan systemd menghidupkannya lagi tiap ~50 detik
         * — 645 kali selama layanan submitin 503. Akibatnya bot juga berhenti
         * melapor ke Phoenix, jadi pemantau malah berbunyi "VPS mati" dan sebab
         * yang sebenarnya tidak kelihatan. Sekarang keadaannya cukup dicatat;
         * putaran utama yang memutuskan tiap tugas mau lewat mana.
         */
        try {
            await keForm(hal);
            const siap = await periksaSiap(hal);
            KEADAAN.submitinSiap = siap.siap;
            KEADAAN.submitinPesan = siap.siap ? siap.bayar.pesan : siap.masalah;
            KEADAAN.submitinCekAt = Date.now();
            catat('Keadaan awal:', siap.siap ? siap.bayar.pesan : siap.masalah);
        } catch (e) {
            const pesan = String(e.message || e).split('\n')[0];
            KEADAAN.submitinSiap = false;
            KEADAAN.submitinPesan = pesanManusia(pesan);
            KEADAAN.submitinCekAt = Date.now();
            KEADAAN.galatTerakhir = 'submitin.id tidak bisa dibuka: ' + pesan;
            catat('submitin.id tidak bisa dibuka saat mulai:', pesan);
            catat(CFG.cekplagiat
                ? `Tugas akan dialihkan ke ${cekplagiat.NAMA} selama submitin bermasalah.`
                : 'Penyedia cadangan dimatikan — antrean menunggu sampai submitin pulih.');
        }

        await putaran(ctx, hal);
    } finally {
        await ctx.close().catch(() => {});
    }
}

jalan().catch((e) => {
    catat('BERHENTI:', e.message);
    process.exit(1);
});
