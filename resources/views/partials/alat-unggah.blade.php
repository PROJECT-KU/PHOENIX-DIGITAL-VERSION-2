{{-- ================= ALAT UNGGAH BERSAMA — satu sumber untuk semua layar =================

     Isinya tiga hal yang selalu diminta bersamaan, dan selalu salah kalau
     dikerjakan per layar:

     1. Unggah BERPOTONGAN dengan persen, bilah kemajuan, dan perkiraan waktu.
     2. "Coba lagi" yang MENYAMBUNG, bukan mengulang dari nol.
     3. Tombol yang berubah jadi pemintal selama permintaannya berjalan.

     Gaya dan skripnya ditulis di sini apa adanya, BUKAN lewat Vite: public/build
     di-gitignore dan tidak ikut terkirim ke hosting, jadi berkas yang dirakit
     Vite tidak pernah sampai ke server. Aturan lama repo ini.

     @once supaya aman di-include dari mana pun — dua medan unggah di satu
     halaman tidak boleh berarti dua salinan skrip yang sama-sama memasang
     penangkap di document. --}}
@once
<style>
/* ---------- Kartu berkas ---------- */
.ug-wadah {
    display: flex; flex-direction: column; gap: 8px;

    /* container-type, BUKAN media query.
       Lebar kartu ini ditentukan KOLOM tempat medannya berdiri, bukan lebar
       layar: di layar Pembatalan ia duduk di kolom sepertiga, jadi pada
       monitor 1280px pun kartunya cuma ±270px. Aturan yang digantungkan ke
       lebar layar akan memakai tata letak lapang persis di tempat yang
       paling sempit — dan itu yang terjadi pada percobaan pertama: nama
       berkasnya tergencet sampai tinggal "Bukti …", dan di kartu gagal
       hilang sama sekali. Ketujuh angka tetap BERSIH untuk itu; yang
       menangkapnya PNG 1280px yang dilihat mata. */
    container-type: inline-size;
}
.ug-wadah:empty { display: none; }

.ug-kartu {
    display: flex; align-items: center; gap: 12px;
    padding: 10px 12px;
    border: 1px solid #e5e7eb; border-radius: 12px;
    background: #fff;
    /* Lebar minimum nol: tanpa ini anak flex tidak pernah menyusut, nama
       berkas yang panjang melebarkan kartunya, dan halamannya menggulir
       mendatar. Cacat yang paling sering lolos dari mata di repo ini. */
    min-width: 0;
}
.ug-kartu[data-keadaan="gagal"] { border-color: #fecaca; background: #fef2f2; }
.ug-kartu[data-keadaan="selesai"] { border-color: #d1fae5; background: #f7fefb; }

/* ---------- Petak: rupa berkasnya, bukan namanya ----------
   56px, bukan 44px. Petak yang terlalu kecil mengubah foto mutasi rekening
   jadi bidang kelabu tak berbentuk — ada, tetapi tidak menjawab satu pun
   pertanyaan yang membuatnya dipasang. */
.ug-petak {
    position: relative; flex: 0 0 auto;
    width: 56px; height: 56px; border-radius: 9px;
    display: grid; place-items: center;
    background: #f3f4f6; color: #6b7280;
    overflow: hidden; font-size: 1.25rem;
}
.ug-petak img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }

/* PDF digambar oleh pembaca PDF bawaan peramban, diperkecil ke dalam petak.
   Tidak ada pustaka yang diunduh, tidak ada permintaan ke layanan luar, dan
   yang terlihat benar-benar halaman pertama berkasnya — bukan ikon yang
   mewakilinya.

   320x415 lalu diperkecil, BUKAN 224x291. Pembaca PDF bawaan menolak
   melukis apa pun di bawah ukuran tertentu: pada 224x291 dan pada 240x300
   yang tergambar hanya latar gelapnya — kotak hitam di dalam borang bukti
   bayar, yang terbaca seolah berkasnya yang rusak. Pada 300x380 halaman
   pertamanya tergambar utuh. Dicari dengan membandingkan ukuran satu per
   satu di halaman yang sama, bukan dikira-kira; percobaan di halaman
   terpisah justru LULUS pada 224px dan membuat batas ini tidak terlihat.
   320 diambil dengan jarak dari batas yang ditemukan. */
.ug-petak embed, .ug-petak iframe {
    position: absolute; top: 0; left: 0;
    width: 320px; height: 415px; border: 0;
    transform: scale(.175); transform-origin: top left;
    background: #fff;
    /* Petaknya penanda, bukan pembaca: klik dan gulir tetap milik kartunya. */
    pointer-events: none;
}

/* ---------- Isi ---------- */
.ug-isi { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; gap: 5px; }

.ug-judul { display: flex; align-items: center; gap: 8px; min-width: 0; }
.ug-nama {
    font-size: .8125rem; font-weight: 600; color: #111827;
    /* Nama berkas dipotong di tengah oleh skrip, jadi ekstensinya selalu
       terbaca. Potongan di ujung ("Bukti transfer BCA Agustus 2…") membuang
       justru bagian yang membedakan satu berkas dari berkas lain. */
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.ug-tanda {
    flex: 0 0 auto; font-size: .625rem; font-weight: 700; letter-spacing: .03em;
    padding: 2px 7px; border-radius: 999px; background: #eef2ff; color: #3730a3;
    text-transform: uppercase;
}
.ug-ukuran { flex: 0 0 auto; font-size: .6875rem; color: #6b7280; }

/* ---------- Bilah kemajuan ---------- */
.ug-bar {
    position: relative; height: 6px; border-radius: 999px;
    background: #eef0f3; overflow: hidden;
}
.ug-maju {
    display: block; height: 100%; width: 0%;
    border-radius: 999px; background: linear-gradient(90deg, #6366f1, #8b5cf6);
    transition: width .18s linear;
}
.ug-kartu[data-keadaan="gagal"] .ug-maju { background: #ef4444; }
.ug-kartu[data-keadaan="selesai"] .ug-maju { background: #10b981; }

.ug-kaki {
    display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
    font-size: .6875rem; color: #6b7280;
}
.ug-persen { font-weight: 700; color: #4338ca; font-variant-numeric: tabular-nums; }
.ug-kartu[data-keadaan="gagal"] .ug-persen { color: #b91c1c; }
.ug-kartu[data-keadaan="selesai"] .ug-persen { color: #047857; }
.ug-sisa { font-variant-numeric: tabular-nums; }

.ug-sah, .ug-ragu {
    display: inline-flex; align-items: center; gap: 4px;
    font-weight: 700; font-size: .6875rem;
}
.ug-sah { color: #047857; }
.ug-ragu { color: #b45309; }

/* Pesan galat SELALU satu baris sendiri.
   Ia yang paling panjang di kartu ini, dan kalau ia berbagi baris dengan
   persen dan sisa, ketiganya sama-sama pecah jadi tiang-tiang sempit. */
.ug-pesan { color: #b91c1c; font-weight: 600; flex: 1 1 100%; }

/* ---------- Kartu di wadah sempit (kolom sepertiga, ponsel) ---------- */
@container (max-width: 400px) {
    .ug-kartu { flex-wrap: wrap; row-gap: 8px; }

    .ug-petak { width: 44px; height: 44px; font-size: 1.05rem; }
    .ug-petak embed, .ug-petak iframe { transform: scale(.1375); }

    /* Nama berkas mendapat barisnya SENDIRI. Ia satu-satunya isi kartu yang
       membedakan satu berkas dari berkas lain; lencana jenis dan ukuran
       tetap terbaca walau turun ke baris berikutnya. */
    .ug-judul { flex-wrap: wrap; row-gap: 3px; }
    .ug-nama { flex: 1 1 100%; }

    .ug-kaki { row-gap: 3px; }

    /* Tombol turun ke barisnya sendiri dan rata kanan: di lebar ini,
       tombol "Coba lagi" yang berdiri di samping memakan separuh kartu dan
       mendorong angkanya jadi tiang tiga baris. */
    .ug-aksi { flex: 1 1 100%; justify-content: flex-end; }
    .ug-aksi:empty { display: none; }
}

/* ---------- Tombol di kartu ---------- */
.ug-aksi { flex: 0 0 auto; display: flex; align-items: center; gap: 6px; }

.ug-ulang {
    display: inline-flex; align-items: center; gap: 5px;
    /* 36px, seukuran tombol ikon lain di panel ini, dan ≥44px di sentuh —
       lihat aturan target sentuh di bawah. */
    height: 36px; padding: 0 12px;
    border: 1px solid #fca5a5; border-radius: 9px;
    background: #fff; color: #b91c1c;
    font-size: .75rem; font-weight: 700; cursor: pointer;
}
.ug-ulang:hover { background: #fef2f2; }

.ug-buang {
    width: 36px; height: 36px; display: grid; place-items: center;
    border: 1px solid #e5e7eb; border-radius: 9px;
    background: #fff; color: #6b7280; cursor: pointer;
}
.ug-buang:hover { border-color: #fca5a5; color: #b91c1c; background: #fef2f2; }

@media (hover: none) {
    /* Di sentuh tidak ada hover, dan jari bukan kursor: 44px adalah batas
       yang sudah dipakai dialog konfirmasi di repo ini. */
    .ug-ulang, .ug-buang { height: 44px; min-width: 44px; }
}

/* ---------- Pemintal di dalam tombol ---------- */
.is-sibuk {
    position: relative !important;
    color: transparent !important;
    pointer-events: none;
    cursor: progress;
}
.is-sibuk > * { visibility: hidden; }
.is-sibuk > .ug-putar-bungkus {
    visibility: visible;
    position: absolute; inset: 0;
    display: grid; place-items: center;
}
.ug-putar {
    width: 16px; height: 16px; display: block;
    border: 2px solid currentColor; border-top-color: transparent;
    border-radius: 50%;
    animation: ug-berputar .6s linear infinite;
    /* Warnanya diambil dari tombolnya sendiri lewat currentColor — tombol
       ungu, tombol putih, dan tombol merah semuanya dapat pemintal yang
       terbaca tanpa satu pun aturan tambahan per layar. */
}
.ug-putar-bungkus { color: #fff; }
.ug-putar-bungkus.is-gelap { color: #4b5563; }

@keyframes ug-berputar { to { transform: rotate(360deg); } }

@media (prefers-reduced-motion: reduce) {
    .ug-putar { animation-duration: 1.6s; }
    .ug-maju { transition: none; }
}
</style>

<script>
(function () {
    'use strict';

    if (window.lemonUnggah) return;

    var RUTE_MULAI = @json(route('unggah.mulai'));
    var RUTE_BERKAS = @json(url('unggah'));

    /* ============================ CRC32 ============================
     |
     | Dipakai membuktikan bahwa byte yang SAMPAI sama dengan byte yang
     | dikirim. Ukuran yang pas tidak membuktikan itu: potongan yang
     | tertempel dua kali setelah sambungan putus bisa menghasilkan berkas
     | sebesar yang seharusnya namun isinya bergeser.
     |
     | Dihitung berjalan, potongan demi potongan, jadi berkas 100 MB tidak
     | pernah ada utuh di memori.
     */
    var TABEL = (function () {
        var t = new Uint32Array(256);
        for (var n = 0; 256 > n; n++) {
            var c = n;
            for (var k = 0; 8 > k; k++) c = (c & 1) ? (0xEDB88320 ^ (c >>> 1)) : (c >>> 1);
            t[n] = c >>> 0;
        }
        return t;
    })();

    function crcLanjut(crc, bytes) {
        var c = crc ^ 0xFFFFFFFF;
        for (var i = 0; bytes.length > i; i++) {
            c = TABEL[(c ^ bytes[i]) & 0xFF] ^ (c >>> 8);
        }
        return (c ^ 0xFFFFFFFF) >>> 0;
    }

    function crcTeks(crc) {
        return ('0000000' + crc.toString(16)).slice(-8);
    }

    /* ======================= Angka yang dibaca orang ======================= */

    function ukuranTerbaca(byte) {
        if (1024 > byte) return byte + ' B';
        if (1048576 > byte) return (byte / 1024).toFixed(0) + ' KB';
        var mb = byte / 1048576;
        return (10 > mb ? mb.toFixed(1) : mb.toFixed(0)).replace('.', ',') + ' MB';
    }

    /*
     | Perkiraan waktu dalam kata, bukan dalam detik mentah.
     |
     | "347 detik" menuntut pembacanya membagi sendiri. Yang ingin diputuskan
     | admin cuma satu: ditunggu atau ditinggal — jadi angkanya dibulatkan ke
     | satuan yang menjawab itu.
     */
    function sisaTerbaca(detik) {
        if (!isFinite(detik) || 0 > detik) return '';
        if (5 > detik) return 'sebentar lagi';
        if (60 > detik) return '± ' + Math.round(detik) + ' detik lagi';
        if (3600 > detik) {
            var m = Math.round(detik / 60);
            return '± ' + m + ' menit lagi';
        }
        var j = Math.floor(detik / 3600);
        var sisaM = Math.round((detik % 3600) / 60);
        return '± ' + j + ' jam' + (sisaM ? ' ' + sisaM + ' menit' : '') + ' lagi';
    }

    /*
     | Nama dipotong di TENGAH.
     |
     | Ekstensi berkas adalah bagian yang paling sering dicari mata saat
     | memastikan "yang tadi saya pilih yang benar", dan itu justru bagian
     | yang hilang kalau pemotongannya di ujung.
     */
    function namaPendek(nama, batas) {
        batas = batas || 38;
        if (batas >= nama.length) return nama;
        var sisa = batas - 1;
        var depan = Math.ceil(sisa * 0.6);
        var belakang = sisa - depan;
        return nama.slice(0, depan) + '…' + nama.slice(nama.length - belakang);
    }

    function ekstensi(nama) {
        var titik = nama.lastIndexOf('.');
        return titik > 0 ? nama.slice(titik + 1).toLowerCase() : '';
    }

    /*
     | Ikon jenis dipakai HANYA kalau rupa berkasnya tidak bisa digambar.
     |
     | Gambar digambar apa adanya, PDF digambar halaman pertamanya. Yang
     | tersisa — docx, xlsx, zip — memang tidak punya rupa yang bisa dibuka
     | peramban, dan di situ ikon yang tepat lebih menolong daripada tiga
     | huruf: mata mengenali bentuk lebih cepat daripada membaca.
     */
    var IKON_JENIS = {
        pdf: 'bi-file-earmark-pdf', doc: 'bi-file-earmark-word', docx: 'bi-file-earmark-word',
        xls: 'bi-file-earmark-excel', xlsx: 'bi-file-earmark-excel', csv: 'bi-file-earmark-spreadsheet',
        ppt: 'bi-file-earmark-slides', pptx: 'bi-file-earmark-slides',
        zip: 'bi-file-earmark-zip', rar: 'bi-file-earmark-zip', '7z': 'bi-file-earmark-zip',
        mp4: 'bi-file-earmark-play', mov: 'bi-file-earmark-play', webm: 'bi-file-earmark-play',
        mp3: 'bi-file-earmark-music', wav: 'bi-file-earmark-music', m4a: 'bi-file-earmark-music',
        txt: 'bi-file-earmark-text', json: 'bi-filetype-json'
    };

    function csrf() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.content : '';
    }

    /*
     | ===================================================================
     | KENAPA SEMUA PEMBANDING DI BERKAS INI DITULIS TERBALIK
     | ===================================================================
     |
     | Ditulis `256 > n`, bukan dengan tanda kurang-dari. Begitu pula
     | `0 >= st.sisa`, bukan tanda kurang-dari-sama-dengan.
     |
     | Skrip ini ikut tergambar DI DALAM halaman, dan satu tanda
     | kurang-dari yang telanjang membuat strip_tags() mengira ada tag yang
     | dibuka lalu menelan SEGALANYA sampai tanda lebih-besar berikutnya.
     |
     | Akibatnya muncul di tempat yang sama sekali tidak terduga: satu uji
     | lama melaporkan bahwa sebuah nominal tidak ada di halaman, padahal
     | nominalnya tergambar jelas — assertSeeText memakai strip_tags, dan
     | seluruh sisa halaman sudah tertelan sejak perulangan pertama di
     | tabel CRC. Satu berkas skrip membutakan penjaga di layar lain.
     |
     | Repo ini sudah pernah kena bentuk lain dari cacat yang sama pada
     | penyisip penanda morph Livewire. Aturannya sekarang satu: di dalam
     | Blade, pembanding ditulis memakai tanda lebih-besar.
     |
     | Dan nominal contoh sengaja TIDAK disebut di komentar ini: komentar
     | ikut terkirim ke peramban, jadi angka yang disebut di sini bisa
     | membuat penjaga yang mencarinya lulus tanpa angkanya pernah
     | tergambar.
     */

    /* ======================== Satu berkas, satu tugas ======================== */

    function Tugas(berkas, opsi) {
        this.berkas = berkas;
        this.terima = opsi.terima || '';
        this.saatMaju = opsi.saatMaju || function () {};
        this.saatSelesai = opsi.saatSelesai || function () {};
        this.saatGagal = opsi.saatGagal || function () {};

        this.id = null;
        this.dikirim = 0;
        this.crc = 0;
        this.crcSampai = 0;     // byte ke berapa CRC-nya sudah dihitung
        this.potongan = 2097152;
        this.berhenti = false;
        this.jalan = false;
        this.laju = 0;          // byte per detik, rata-rata bergerak
        this.selesai = false;
    }

    Tugas.prototype.batalkan = function () {
        this.berhenti = true;
        if (this.id) {
            // keepalive supaya permintaan ini tetap terkirim walau halamannya
            // ditinggalkan tepat setelah tombol buang ditekan.
            fetch(RUTE_BERKAS + '/' + this.id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
                keepalive: true
            }).catch(function () {});
        }
    };

    Tugas.prototype.kabarkan = function (keadaan, pesan) {
        var total = this.berkas.size || 1;
        var persen = Math.min(100, Math.round(this.dikirim * 100 / total));
        var sisa = this.laju > 0 ? (total - this.dikirim) / this.laju : Infinity;

        this.saatMaju({
            keadaan: keadaan,
            persen: persen,
            terkirim: this.dikirim,
            total: total,
            sisaDetik: sisa,
            pesan: pesan || ''
        });
    };

    /** Menyamakan CRC berjalan dengan posisi byte tertentu. */
    Tugas.prototype.samakanCrc = async function (sampai) {
        if (this.crcSampai === sampai) return;

        if (this.crcSampai > sampai) {
            // Mundur: hitung ulang dari nol. Terjadi kalau server ternyata
            // menerima LEBIH SEDIKIT daripada yang kita kira.
            this.crc = 0;
            this.crcSampai = 0;
        }

        while (sampai > this.crcSampai) {
            var akhir = Math.min(sampai, this.crcSampai + this.potongan);
            var buf = await this.berkas.slice(this.crcSampai, akhir).arrayBuffer();
            this.crc = crcLanjut(this.crc, new Uint8Array(buf));
            this.crcSampai = akhir;
        }
    };

    Tugas.prototype.mulai = async function () {
        var r = await fetch(RUTE_MULAI, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf()
            },
            body: JSON.stringify({
                nama: this.berkas.name,
                ukuran: this.berkas.size,
                jenis: this.berkas.type || ''
            })
        });

        var d = await r.json().catch(function () { return {}; });

        if (!r.ok) {
            throw new Error(d.pesan || (d.errors && d.errors.ukuran && d.errors.ukuran[0]) || 'Unggahan tidak bisa dimulai.');
        }

        this.id = d.id;
        this.potongan = d.potongan || this.potongan;
        this.dikirim = 0;
    };

    /** Bertanya ke server: sudah sampai byte ke berapa? */
    Tugas.prototype.sinkron = async function () {
        var r = await fetch(RUTE_BERKAS + '/' + this.id, {
            headers: { 'Accept': 'application/json' }
        });

        if (r.status === 404) {
            // Sesi atau potongannya sudah tidak ada. Mulai dari awal lagi —
            // ini satu-satunya keadaan yang memang harus mengulang dari nol,
            // dan dikatakan apa adanya, bukan disamarkan.
            this.id = null;
            await this.mulai();
            return;
        }

        var d = await r.json();
        this.dikirim = d.diterima || 0;
    };

    Tugas.prototype.kirimPotongan = async function () {
        var akhir = Math.min(this.berkas.size, this.dikirim + this.potongan);
        var irisan = this.berkas.slice(this.dikirim, akhir);
        var awalWaktu = performance.now();

        var r = await fetch(RUTE_BERKAS + '/' + this.id, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/octet-stream',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf(),
                'X-Mulai': String(this.dikirim)
            },
            body: irisan
        });

        if (r.status === 409) {
            // Server dan kita berbeda pendapat soal posisi. Pendapat server
            // yang menang — dialah yang memegang berkasnya.
            var d409 = await r.json().catch(function () { return {}; });
            this.dikirim = d409.diterima || 0;
            return;
        }

        if (!r.ok) {
            var dg = await r.json().catch(function () { return {}; });
            throw new Error(dg.pesan || 'Potongan ke-' + Math.ceil(this.dikirim / this.potongan + 1) + ' gagal terkirim.');
        }

        var d = await r.json();
        var sebelum = this.dikirim;
        this.dikirim = d.diterima;

        var detik = (performance.now() - awalWaktu) / 1000;
        var laju = detik > 0 ? (this.dikirim - sebelum) / detik : 0;

        /*
         | Rata-rata BERGERAK, bukan rata-rata sejak awal.
         |
         | Jaringan warung berubah sepanjang unggahan. Rata-rata sejak awal
         | membuat perkiraan waktu menolak turun setelah jaringan membaik,
         | dan admin yang melihat "± 8 menit lagi" pada unggahan yang
         | sebenarnya tinggal 20 detik memilih meninggalkannya.
         */
        this.laju = this.laju > 0 ? (this.laju * 0.7 + laju * 0.3) : laju;
    };

    Tugas.prototype.akhiri = async function () {
        await this.samakanCrc(this.berkas.size);

        var r = await fetch(RUTE_BERKAS + '/' + this.id + '/selesai', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf()
            },
            body: JSON.stringify({ crc: crcTeks(this.crc), terima: this.terima })
        });

        var d = await r.json().catch(function () { return {}; });

        if (!r.ok) {
            if (r.status === 409 && typeof d.diterima === 'number') {
                this.dikirim = d.diterima;
            }
            throw new Error(d.pesan || 'Berkasnya tidak bisa diselesaikan.');
        }

        this.id = null;
        this.selesai = true;

        return d;
    };

    /** Jalan sampai selesai, atau berhenti di tempat kalau gagal. */
    Tugas.prototype.jalankan = async function () {
        if (this.jalan || this.selesai) return;

        this.jalan = true;
        this.berhenti = false;

        try {
            if (!this.id) {
                await this.mulai();
            } else {
                await this.sinkron();
            }

            this.kabarkan('jalan');

            while (this.berkas.size > this.dikirim) {
                if (this.berhenti) { this.jalan = false; return; }

                await this.samakanCrc(this.dikirim);
                await this.kirimPotongan();
                this.kabarkan('jalan');
            }

            var hasil = await this.akhiri();

            this.jalan = false;
            this.kabarkan('selesai');
            this.saatSelesai(hasil);
        } catch (e) {
            this.jalan = false;

            /*
             | Yang SUDAH terkirim tetap dipegang.
             |
             | this.id tidak dikosongkan dan potongannya tidak dibuang, jadi
             | "Coba lagi" memanggil jalankan() lagi, bertanya posisi ke
             | server, dan melanjutkan. Inilah inti permintaannya: putus di
             | tengah tidak berarti mulai dari nol.
             */
            this.kabarkan('gagal', e && e.message ? e.message : 'Unggahannya terputus.');
            this.saatGagal(e);
        }
    };

    /* ======================== Kartu di layar ======================== */

    function buatKartu(berkas) {
        var kartu = document.createElement('div');
        kartu.className = 'ug-kartu';
        kartu.setAttribute('data-keadaan', 'jalan');

        var ext = ekstensi(berkas.name);
        var ikon = IKON_JENIS[ext] || 'bi-file-earmark';

        kartu.innerHTML =
            '<span class="ug-petak"><i class="bi ' + ikon + '"></i></span>' +
            '<span class="ug-isi">' +
                '<span class="ug-judul">' +
                    '<span class="ug-nama"></span>' +
                    '<span class="ug-tanda"></span>' +
                    '<span class="ug-ukuran"></span>' +
                '</span>' +
                '<span class="ug-bar"><span class="ug-maju"></span></span>' +
                '<span class="ug-kaki">' +
                    '<span class="ug-persen">0%</span>' +
                    '<span class="ug-sisa"></span>' +
                    '<span class="ug-status"></span>' +
                '</span>' +
            '</span>' +
            '<span class="ug-aksi">' +
                '<button type="button" class="ug-ulang" hidden><i class="bi bi-arrow-clockwise"></i> Coba lagi</button>' +
                '<button type="button" class="ug-buang" title="Buang berkas ini" aria-label="Buang berkas ini"><i class="bi bi-x-lg"></i></button>' +
            '</span>';

        kartu.querySelector('.ug-nama').textContent = namaPendek(berkas.name);
        kartu.querySelector('.ug-nama').title = berkas.name;
        kartu.querySelector('.ug-tanda').textContent = ext || 'berkas';
        kartu.querySelector('.ug-ukuran').textContent = ukuranTerbaca(berkas.size);

        /*
         | Petaknya dibuat dari berkas di TANGAN PERAMBAN, bukan diminta ulang
         | ke server. Tidak ada permintaan tambahan, jalan untuk pelanggan
         | yang tidak login, dan petaknya sudah ada SEBELUM satu byte pun
         | terkirim — admin bisa memastikan berkasnya benar sambil menunggu.
         */
        var petak = kartu.querySelector('.ug-petak');
        var jenis = berkas.type || '';

        if (jenis.indexOf('image/') === 0) {
            var alamat = URL.createObjectURL(berkas);
            var img = document.createElement('img');
            img.alt = '';
            img.src = alamat;
            img.addEventListener('load', function () { URL.revokeObjectURL(alamat); });
            /*
             | Gambar yang gagal MEMBUANG DIRINYA, dan ikon di bawahnya
             | muncul kembali. Tanpa ini yang tergambar glif "gambar rusak"
             | bawaan peramban — di dalam borang bukti bayar, glif itu
             | terbaca seolah BUKTINYA yang rusak.
             */
            img.addEventListener('error', function () { img.remove(); });
            petak.appendChild(img);
        } else if (jenis === 'application/pdf' || ext === 'pdf') {
            var alamatPdf = URL.createObjectURL(berkas);
            var bingkai = document.createElement('embed');
            bingkai.type = 'application/pdf';
            bingkai.src = alamatPdf + '#toolbar=0&navpanes=0&scrollbar=0&view=Fit';
            petak.appendChild(bingkai);
        }

        return kartu;
    }

    function perbaruiKartu(kartu, k) {
        kartu.setAttribute('data-keadaan', k.keadaan);
        kartu.querySelector('.ug-maju').style.width = k.persen + '%';
        kartu.querySelector('.ug-persen').textContent = k.persen + '%';

        var sisa = kartu.querySelector('.ug-sisa');
        var status = kartu.querySelector('.ug-status');
        var ulang = kartu.querySelector('.ug-ulang');

        if (k.keadaan === 'jalan') {
            sisa.textContent = sisaTerbaca(k.sisaDetik);
            status.textContent = ukuranTerbaca(k.terkirim) + ' dari ' + ukuranTerbaca(k.total);
            status.className = 'ug-status';
            ulang.hidden = true;
        } else if (k.keadaan === 'gagal') {
            sisa.textContent = 'berhenti di ' + ukuranTerbaca(k.terkirim);
            status.textContent = k.pesan + ' Yang sudah terkirim tetap disimpan.';
            status.className = 'ug-status ug-pesan';
            ulang.hidden = false;
        } else {
            sisa.textContent = '';
            status.textContent = '';
            status.className = 'ug-status';
            ulang.hidden = true;
        }
    }

    function tandaiSelesai(kartu, hasil) {
        var status = kartu.querySelector('.ug-status');

        if (hasil.terverifikasi) {
            status.className = 'ug-status ug-sah';
            status.innerHTML = '<i class="bi bi-patch-check-fill"></i> Terverifikasi';
        } else {
            /*
             | Dua sebab yang berbeda, dikatakan berbeda.
             |
             | "Tidak terverifikasi" tanpa sebab membuat admin menebak, dan
             | tebakan yang paling sering diambil adalah mengunggah ulang
             | berkas yang sebenarnya utuh.
             */
            var sebab = hasil.utuh === false
                ? 'isinya berubah di jalan'
                : (hasil.jenis_cocok === false ? 'jenis isinya tidak cocok dengan namanya' : 'belum diperiksa');
            status.className = 'ug-status ug-ragu';
            status.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Belum terverifikasi — ' + sebab;
        }
    }

    /* ==================== Menyambung ke Livewire ==================== */

    function namaMedan(input) {
        for (var i = 0; input.attributes.length > i; i++) {
            var a = input.attributes[i];
            if (a.name.indexOf('wire:model') === 0) return a.value;
        }
        return null;
    }

    /**
     * Komponen Livewire pemilik sebuah input, dalam bentuk yang aman dipakai.
     *
     * `Livewire.find()` TIDAK memulangkan komponennya — ia memulangkan proxy
     * `$wire` milik komponen itu. Bedanya mematikan: proxy itu mengubah
     * SETIAP properti yang tidak dikenalnya menjadi pemanggil metode di
     * server. Jadi memperlakukan hasilnya seolah komponen — mengambil
     * properti $wire darinya lalu memanggil call di atasnya — tidak melempar
     * galat JavaScript apa pun. Ia dengan patuh meminta server menjalankan
     * metode bernama $wire, dan yang muncul di layar admin:
     *
     *     Unable to call component method. Public method [$wire] not found
     *
     * Dengan alasan yang sama, mengambil properti id dari proxy itu pun
     * bukan id komponennya melainkan pemanggil metode bernama id. Karena itu
     * idnya diambil dari ATRIBUT DOM, yang bentuknya tidak bergantung pada
     * versi Livewire sama sekali.
     *
     * Pola yang salah sengaja TIDAK dituliskan apa adanya di komentar ini:
     * komentar ikut terkirim ke peramban, dan penjaga yang melarang pola itu
     * akan menunjuk komentar ini alih-alih kode yang keliru.
     *
     * Penjaga lama tidak menangkap ini: semuanya mencocokkan teks di dalam
     * skrip, dan teks yang salah tetap cocok. Yang menangkapnya menjalankan
     * skripnya sungguhan di peramban.
     */
    function komponen(input) {
        var akar = input.closest('[wire\\:id]');
        if (!akar || !window.Livewire) return null;

        var wire = window.Livewire.find(akar.getAttribute('wire:id'));
        if (!wire) return null;

        return {
            id: akar.getAttribute('wire:id'),
            panggil: function () {
                return wire.$call.apply(wire, arguments);
            }
        };
    }

    function lempar(input, nama, detail) {
        input.dispatchEvent(new CustomEvent(nama, { bubbles: true, detail: detail }));
    }

    /**
     * Mengambil alih satu <input type="file"> yang terikat Livewire.
     *
     * Peristiwa livewire-upload-start / -progress / -finish tetap dilempar
     * dengan bentuk yang sama persis seperti milik Livewire, jadi seluruh
     * `wire:loading wire:target="…"` dan bilah kemajuan buatan sendiri yang
     * sudah ada di layar lain tetap bekerja tanpa disentuh.
     */
    /*
     | Keadaan tiap <input type="file"> yang kita ambil alih.
     |
     | Disimpan di Map, bukan di closure per input, karena penangkapnya satu
     | untuk seluruh halaman — lihat alasannya di pasang() di bawah.
     */
    var keadaanInput = new Map();

    function pasang(input, wadah) {
        if (keadaanInput.has(input)) return;

        var medan = namaMedan(input);
        if (!medan) return;

        keadaanInput.set(input, {
            medan: medan,
            wadah: wadah,
            // Medan yang servernya menggambar keping hasil sendiri.
            punyaKeping: !!input.getAttribute('data-ug-wadah'),
            selesai: [],
            tugas: [],
            sisa: 0
        });
    }

    /**
     * Mengambil alih setiap <input type="file"> yang terikat Livewire.
     *
     * Penangkapnya dipasang di DOCUMENT, fase capture — BUKAN di input-nya.
     * Alasannya bukan selera: pada elemen SASARAN, penangkap capture dan
     * bubble berjalan menurut urutan PEMASANGAN, bukan capture dulu. Jadi
     * penangkap kami di input belum tentu mendahului milik Livewire, dan
     * siapa yang lebih dulu tergantung kapan komponennya dinyalakan — balapan
     * yang menangnya berbeda-beda. Di document, fase capture benar-benar
     * mendahului, jadi stopPropagation() di sini pasti menahan Livewire.
     */
    document.addEventListener('change', function (e) {
        var input = e.target;
        if (!input || input.tagName !== 'INPUT' || input.type !== 'file') return;

        var st = keadaanInput.get(input);
        if (!st) return;

        var berkasnya = Array.prototype.slice.call(input.files || []);
        if (!berkasnya.length) return;

        var lw = komponen(input);
        if (!lw) return;

        // Livewire tidak boleh ikut mengunggahnya: dua pengunggah pada satu
        // medan berarti berkasnya terkirim dua kali.
        e.stopPropagation();

        var banyak = !!input.multiple;
        if (!banyak) {
            st.wadah.innerHTML = '';
            st.selesai = [];
            st.tugas = [];
        }

        lempar(input, 'livewire-upload-start', { id: lw.id, property: st.medan });
        st.sisa += berkasnya.length;

        berkasnya.forEach(function (berkas) {
            mulaiSatu(input, st, lw, banyak, berkas);
        });

        // Nilai input dikosongkan supaya memilih berkas yang SAMA sekali lagi
        // tetap memicu change — tanpa ini, memilih ulang berkas yang barusan
        // dibuang tidak melakukan apa-apa.
        input.value = '';
    }, true);

    function mulaiSatu(input, st, lw, banyak, berkas) {
        var kartu = buatKartu(berkas);
        st.wadah.appendChild(kartu);

        var tugas = new Tugas(berkas, {
            terima: input.getAttribute('accept') || '',
            saatMaju: function (k) {
                perbaruiKartu(kartu, k);

                /*
                 | Persen yang dilempar ke layar adalah persen SELURUH
                 | kumpulan, bukan persen berkas ini. Bilah kemajuan milik
                 | layar yang mendengarkannya cuma satu, dan bilah yang
                 | melompat 0–100 berkali-kali untuk lima berkas tidak
                 | memberi tahu apa pun.
                 */
                var jum = 0, tot = 0;
                st.tugas.forEach(function (t) { jum += t.dikirim; tot += t.berkas.size; });
                if (tot > 0) {
                    lempar(input, 'livewire-upload-progress', { progress: Math.round(jum * 100 / tot) });
                }
            },
            saatSelesai: function (hasil) {
                tandaiSelesai(kartu, hasil);
                kartu.dataset.ugBerkas = hasil.berkas;
                st.selesai.push(hasil.berkas);

                var kirim = lw.panggil('_finishUpload', st.medan, st.selesai.slice(), banyak);

                /*
                 | Kartu kemajuan DIBUANG begitu servernya menggambar keping
                 | hasilnya — tapi hanya di medan yang memang punya keping
                 | hasil, yaitu yang dipasang lewat komponen x-unggah.
                 |
                 | Nama komponennya sengaja ditulis TANPA kurung sudut:
                 | Blade tidak tahu apa itu komentar JavaScript, jadi tag
                 | komponen yang disebut di dalam komentar pun ikut
                 | dikompilasi — dan karena tidak pernah ditutup, seluruh
                 | berkas ini gagal dikompilasi dengan galat yang menunjuk
                 | baris terakhir. Satu-satunya yang aman adalah komentar
                 | Blade sendiri, yang dibuang lebih dulu.
                 |
                 | Kalau tidak dibuang, berkas yang sama tergambar dua kali:
                 | sekali oleh skrip dan sekali oleh server. Sebaliknya, di
                 | medan lama yang TIDAK punya keping hasil, membuangnya
                 | berarti admin kehilangan satu-satunya tanda bahwa
                 | unggahannya berhasil.
                 */
                if (st.punyaKeping && kirim && typeof kirim.then === 'function') {
                    kirim.then(function () { kartu.remove(); }).catch(function () {});
                }

                st.sisa--;
                if (0 >= st.sisa) {
                    lempar(input, 'livewire-upload-finish', { id: lw.id, property: st.medan });
                }
            },
            saatGagal: function () {
                st.sisa--;
                if (0 >= st.sisa) {
                    /*
                     | -error WAJIB dilempar walau kartunya tetap berdiri
                     | menawarkan "Coba lagi". Tanpa itu setiap `wire:loading`
                     | di layar berputar selamanya dan tombol simpannya tidak
                     | pernah kembali bisa ditekan.
                     */
                    lempar(input, 'livewire-upload-error', { id: lw.id, property: st.medan });
                }
            }
        });

        st.tugas.push(tugas);

        kartu.querySelector('.ug-ulang').addEventListener('click', function () {
            st.sisa++;
            lempar(input, 'livewire-upload-start', { id: lw.id, property: st.medan });
            tugas.jalankan();
        });

        kartu.querySelector('.ug-buang').addEventListener('click', function () {
            tugas.batalkan();

            var i = st.tugas.indexOf(tugas);
            if (i >= 0) st.tugas.splice(i, 1);

            var nama = kartu.dataset.ugBerkas;
            if (nama) {
                // Yang sudah masuk ke properti Livewire harus ikut dibuang di
                // sana, bukan cuma hilang dari layar.
                st.selesai = st.selesai.filter(function (n) { return n !== nama; });
                lw.panggil('_removeUpload', st.medan, nama);
            }

            kartu.remove();
            if (!st.wadah.children.length) input.value = '';
        });

        tugas.jalankan();
    }

    /* ================== Tombol yang berubah jadi pemintal ================== */

    var sedangSibuk = [];

    function sibukkan(tombol) {
        if (tombol.classList.contains('is-sibuk')) return;

        var kotak = tombol.getBoundingClientRect();

        /*
         | Lebar dan tinggi DIKUNCI sebelum isinya disembunyikan.
         |
         | Tanpa itu tombol menyusut jadi seukuran pemintalnya, dan baris
         | tombol di sebelahnya bergeser tepat saat admin baru saja menekan
         | sesuatu — pergeseran yang terbaca sebagai "saya salah pencet".
         */
        tombol.style.minWidth = Math.ceil(kotak.width) + 'px';
        tombol.style.minHeight = Math.ceil(kotak.height) + 'px';

        var bungkus = document.createElement('span');
        bungkus.className = 'ug-putar-bungkus';

        /*
         | Pemintal terang di atas tombol terang tidak terlihat sama sekali.
         | Warnanya diputuskan dari warna latar tombolnya sendiri, bukan
         | ditulis per layar.
         */
        var latar = getComputedStyle(tombol).backgroundColor || '';
        var rgb = latar.match(/\d+/g);
        if (rgb && rgb.length >= 3) {
            var terang = (parseInt(rgb[0], 10) * 299 + parseInt(rgb[1], 10) * 587 + parseInt(rgb[2], 10) * 114) / 1000;
            var tembus = rgb.length > 3 && 0.5 > parseFloat(rgb[3]);
            if (terang > 150 || tembus) bungkus.classList.add('is-gelap');
        } else {
            bungkus.classList.add('is-gelap');
        }

        bungkus.innerHTML = '<span class="ug-putar" role="status" aria-label="Sedang menyimpan"></span>';

        tombol.appendChild(bungkus);
        tombol.classList.add('is-sibuk');
        tombol.setAttribute('aria-busy', 'true');

        sedangSibuk.push({ tombol: tombol, sejak: Date.now() });
    }

    function bebaskan(tombol) {
        tombol.classList.remove('is-sibuk');
        tombol.removeAttribute('aria-busy');
        tombol.style.minWidth = '';
        tombol.style.minHeight = '';
        var b = tombol.querySelector(':scope > .ug-putar-bungkus');
        if (b) b.remove();
    }

    function bebaskanSemua() {
        sedangSibuk.splice(0).forEach(function (s) { bebaskan(s.tombol); });
    }

    function punyaAksiLivewire(tombol) {
        for (var i = 0; tombol.attributes.length > i; i++) {
            if (tombol.attributes[i].name.indexOf('wire:click') === 0) return true;
        }

        if (tombol.type === 'submit' || tombol.tagName === 'BUTTON') {
            var borang = tombol.closest('form');
            if (borang) {
                for (var j = 0; borang.attributes.length > j; j++) {
                    if (borang.attributes[j].name.indexOf('wire:submit') === 0) return true;
                }
            }
        }

        return false;
    }

    document.addEventListener('click', function (e) {
        var tombol = e.target.closest('button, [type="submit"]');
        if (!tombol || tombol.disabled) return;

        /*
         | Tombol pemicu dialog konfirmasi DILEWATI.
         |
         | Dialognya belum dijawab saat tombolnya ditekan, jadi pemintal di
         | situ berputar selama admin membaca pertanyaannya — dan tetap
         | berputar kalau ia memilih "Batal". Pemintalnya menyusul di tombol
         | pembenar di dalam dialognya sendiri.
         */
        if (tombol.matches('[data-tanpa-sibuk], .pcek-konfirmasi, [data-bs-toggle], [data-bs-dismiss]')) return;

        /*
         | Tombol yang SUDAH punya keadaan sibuknya sendiri dilewati.
         |
         | Sebagian layar sudah menukar isi tombolnya jadi pemintal + kata
         | "Menyimpan…" lewat wire:loading, dan bentuk itu lebih baik
         | daripada cincin berputar polos — ia menyebut apa yang sedang
         | terjadi. Menumpuknya justru menyembunyikan yang sudah benar:
         | is-sibuk menyembunyikan SEMUA anak tombol, termasuk pemintal
         | miliknya sendiri.
         */
        if (tombol.querySelector('[wire\\:loading], [wire\\:loading\\.remove]')) return;

        if (!punyaAksiLivewire(tombol)) return;

        /*
         | setTimeout 0, BUKAN seketika.
         |
         | Penangkap ini berjalan di fase capture — mendahului Livewire. Kalau
         | tombolnya disentuh sekarang juga, pengiriman borang bawaan bisa
         | ikut batal. Menunda satu putaran membuat Livewire menerima
         | kliknya lebih dulu, apa adanya.
         */
        setTimeout(function () { sibukkan(tombol); }, 0);
    }, true);

    /* ========================= Pemasangan ========================= */

    function pindaiHalaman() {
        document.querySelectorAll('input[type="file"]').forEach(function (input) {
            if (input.dataset.ugLewati === '1') return;
            if (!namaMedan(input)) return;

            var wadah = null;

            // Wadah yang disediakan tampilan (x-unggah) selalu menang: letaknya
            // sudah dipikirkan di sana, dan ia bertahan melewati render ulang.
            var sebut = input.getAttribute('data-ug-wadah');
            if (sebut) wadah = document.getElementById(sebut);

            if (!wadah) {
                wadah = document.createElement('div');
                wadah.className = 'ug-wadah';
                var jangkar = input.parentElement && input.parentElement.tagName === 'LABEL'
                    ? input.parentElement
                    : input;
                jangkar.insertAdjacentElement('afterend', wadah);
            }

            pasang(input, wadah);
        });
    }

    window.lemonUnggah = {
        pindai: pindaiHalaman,
        bebaskan: bebaskanSemua,
        ukuranTerbaca: ukuranTerbaca,
        sisaTerbaca: sisaTerbaca,
        namaPendek: namaPendek,

        /*
         | Kartunya ikut diekspor supaya bisa DILIHAT dan DIUKUR tanpa harus
         | benar-benar mengunggah sesuatu. Tanpa ini, satu-satunya cara
         | memeriksa tata letak kartu gagal adalah memutus jaringan di tengah
         | unggahan sungguhan dan buru-buru menangkap layarnya — yang berarti
         | tata letak itu tidak pernah diperiksa sama sekali.
         */
        kartu: buatKartu,
        maju: perbaruiKartu,
        tandai: tandaiSelesai
    };

    document.addEventListener('livewire:init', function () {
        window.Livewire.hook('commit', function (opsi) {
            opsi.succeed(function () { setTimeout(bebaskanSemua, 0); });
            opsi.fail(function () { bebaskanSemua(); });
        });

        window.Livewire.hook('morphed', function () { pindaiHalaman(); });
    });

    document.addEventListener('livewire:navigated', function () {
        bebaskanSemua();
        pindaiHalaman();
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pindaiHalaman);
    } else {
        pindaiHalaman();
    }

    /*
     | Jaring pengaman: pemintal yang tidak pernah berhenti lebih buruk
     | daripada tidak ada pemintal. Kalau permintaannya hilang di jalan —
     | jaringan putus, sesi kedaluwarsa — tombolnya kembali bisa ditekan
     | sendiri setelah 20 detik.
     */
    setInterval(function () {
        if (!sedangSibuk.length) return;

        /*
         | Hanya yang SUDAH lewat 20 detik. Membebaskan semuanya tiap denyut
         | akan mematikan pemintal tombol yang baru sedetik berputar —
         | persis keadaan yang paling sering terjadi.
         */
        var batas = Date.now() - 20000;
        for (var i = sedangSibuk.length - 1; i >= 0; i--) {
            if (batas >= sedangSibuk[i].sejak) {
                bebaskan(sedangSibuk[i].tombol);
                sedangSibuk.splice(i, 1);
            }
        }
    }, 5000);
})();
</script>
@endonce
