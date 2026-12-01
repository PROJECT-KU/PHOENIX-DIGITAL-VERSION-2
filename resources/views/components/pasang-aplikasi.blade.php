{{--
 | Tombol "Pasang Aplikasi" — memasang lemon sebagai aplikasi di perangkat.
 |
 | Lemon SUDAH lama bisa dipasang (manifest ber-auth + service worker + ikon).
 | Yang tidak ada selama ini cuma pintunya: satu-satunya jalan memasangnya
 | adalah ikon kecil di bilah alamat Chrome atau menu titik tiga — tempat yang
 | tidak pernah dilihat orang yang tidak tahu harus mencarinya. Jadi fiturnya
 | ada, tapi praktis tidak terpakai.
 |
 | BATAS YANG TIDAK BISA DILANGKAHI, dan sebabnya tombolnya punya dua wajah:
 |
 |   Chrome/Edge (Windows, macOS, Android)  → sekali klik, benar-benar selesai.
 |   Safari iPhone/iPad                     → TIDAK ADA API-nya. Apple tidak
 |                                             menyediakan cara memanggil
 |                                             pemasangan dari halaman; satu-
 |                                             satunya jalan Bagikan → Tambah
 |                                             ke Layar Utama, dilakukan orang.
 |   Firefox di komputer                    → tidak mendukung pemasangan PWA.
 |
 | Karena itu tombol ini tidak pernah berjanji lebih dari yang bisa ditepati:
 | kalau peramban memberi jalan pintas, ia memakainya; kalau tidak, ia
 | menunjukkan langkahnya untuk peramban yang sedang dipakai. Yang TIDAK boleh
 | terjadi adalah tombol yang diklik lalu tidak terjadi apa-apa.
 |
 | Dipasang di kedua dasbor (admin & karyawan). Penangkap 'beforeinstallprompt'
 | sendiri ada di layouts/app.blade.php — lihat catatan di sana soal kenapa ia
 | harus di kepala layout, bukan di berkas ini.
 |
 | CSS & JS sengaja SEBARIS di sini: public/build tidak ikut ke server, jadi
 | apa pun yang lewat Vite tidak pernah sampai ke produksi.
--}}

<div class="lemon-pasang" data-lemon-pasang hidden>
    <button type="button" class="dsb-tombol is-lembut" data-pasang-buka style="--ikon:#65a30d">
        <i class="bi bi-box-arrow-down"></i><span>Pasang Aplikasi</span>
    </button>
</div>

{{-- Lembar langkah: hanya dipakai saat peramban tidak memberi jalan pintas. --}}
<div class="lemon-pasang-tirai" data-pasang-tirai hidden>
    <div class="lemon-pasang-kotak" role="dialog" aria-modal="true" aria-labelledby="lemonPasangJudul">
        <button type="button" class="lemon-pasang-tutup" data-pasang-tutup aria-label="Tutup">
            <i class="bi bi-x-lg"></i>
        </button>

        <span class="lemon-pasang-ikon"><i class="bi bi-phone"></i></span>
        <h3 id="lemonPasangJudul">Pasang lemon di perangkat ini</h3>
        <p class="lemon-pasang-ket" data-pasang-ket></p>

        <ol class="lemon-pasang-langkah" data-pasang-langkah></ol>

        {{-- Catatan penutupnya BERBEDA tiap perangkat. Kalimat "kalau menunya
             tidak ada berarti sudah terpasang" benar di Chrome komputer, tapi
             menyesatkan di iPhone: di sana menu Bagikan selalu ada, jadi
             kalimat itu malah membuat orang mengira langkahnya gagal. --}}
        <p class="lemon-pasang-catatan" data-pasang-catatan></p>
    </div>
</div>

@once
    @push('styles')
        <style>
            /* Pembungkusnya ikut barisan tombol di kepala dasbor; tanpa ini ia
               jadi blok dan mendorong Profil & Logout ke baris berikutnya. */
            .lemon-pasang { display: inline-flex; }

            .lemon-pasang[hidden],
            .lemon-pasang-tirai[hidden] { display: none !important; }

            .lemon-pasang-tirai {
                position: fixed;
                inset: 0;
                z-index: 1080;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
                background: rgba(15, 23, 42, .5);
                backdrop-filter: blur(4px);
            }

            .lemon-pasang-kotak {
                position: relative;
                width: 100%;
                max-width: 420px;
                padding: 28px 24px 24px;
                border-radius: 24px;
                background: #fff;
                box-shadow: 0 24px 60px rgba(15, 23, 42, .25);
                text-align: center;
            }

            .lemon-pasang-tutup {
                position: absolute;
                top: 12px;
                right: 12px;
                width: 34px;
                height: 34px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border: 0;
                border-radius: 50%;
                background: #f1f5f9;
                color: #475569;
            }

            .lemon-pasang-ikon {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 62px;
                height: 62px;
                margin-bottom: 14px;
                border-radius: 20px;
                background: #ecfccb;
                color: #4d7c0f;
                font-size: 1.6rem;
            }

            .lemon-pasang-kotak h3 {
                margin: 0 0 6px;
                font-size: 1.1rem;
                font-weight: 700;
                color: #1c1f26;
            }

            .lemon-pasang-ket {
                margin: 0 0 18px;
                font-size: .9rem;
                color: #64748b;
            }

            .lemon-pasang-langkah {
                margin: 0 0 16px;
                padding: 0;
                list-style: none;
                text-align: left;
                counter-reset: lemonlangkah;
            }

            .lemon-pasang-langkah li {
                position: relative;
                margin-bottom: 10px;
                padding: 12px 14px 12px 46px;
                border-radius: 14px;
                background: #f8fafc;
                font-size: .9rem;
                color: #334155;
                line-height: 1.45;
            }

            .lemon-pasang-langkah li::before {
                counter-increment: lemonlangkah;
                content: counter(lemonlangkah);
                position: absolute;
                top: 12px;
                left: 14px;
                width: 22px;
                height: 22px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                background: #84cc16;
                color: #fff;
                font-size: .75rem;
                font-weight: 700;
            }

            /* Ikon Bagikan sebaris dengan tulisannya, seukuran hurufnya. */
            .lemon-pasang-glif {
                width: 1.05em;
                height: 1.05em;
                vertical-align: -.18em;
                margin: 0 2px;
                fill: none;
                stroke: #4d7c0f;
                stroke-width: 1.8;
                stroke-linecap: round;
                stroke-linejoin: round;
            }

            .lemon-pasang-catatan {
                margin: 0;
                font-size: .8rem;
                color: #94a3b8;
                line-height: 1.5;
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            (function () {
                /*
                 | Langkah manual per peramban.
                 |
                 | Disusun sebagai KALIMAT YANG DILIHAT ORANG di layarnya, bukan
                 | istilah teknis: pengguna lemon mencari tulisan yang sama persis
                 | dengan yang tertulis di menunya.
                 */
                /*
                 | Ikon Bagikan digambar, bukan cuma disebut namanya.
                 |
                 | "Ikon kotak dengan panah ke atas" terdengar jelas sampai orang
                 | menatap bilah penuh ikon dan tidak yakin yang mana. Satu gambar
                 | kecil di dalam kalimatnya menghapus keraguan itu.
                 */
                var IKON_BAGIKAN = '<svg class="lemon-pasang-glif" viewBox="0 0 24 24" aria-hidden="true">'
                    + '<path d="M12 3.5 8.5 7M12 3.5 15.5 7M12 3.5v11"/>'
                    + '<path d="M7 11H5.5v8.5h13V11H17"/></svg>';

                var catatanUmum = 'Kalau menu itu tidak ada, biasanya berarti lemon sudah terpasang '
                    + 'di perangkat ini. Cari ikon lemon di layar utama atau daftar aplikasi.';

                function langkahUntuk() {
                    var ua = navigator.userAgent;
                    var ios = /iPad|iPhone|iPod/.test(ua)
                        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

                    if (ios) {
                        /*
                         | Di iPhone/iPad SEMUA peramban memakai mesin Safari, tapi
                         | sakelar "Buka sebagai Aplikasi Web" (iOS 26) sering hanya
                         | muncul di Safari sendiri. Lewat Chrome, ikon yang jadi
                         | bisa cuma pintasan biasa: terbuka dengan bilah alamat,
                         | persis yang ingin dihindari. Jadi pemakai Chrome diarahkan
                         | pindah ke Safari dulu — satu langkah tambahan yang
                         | menyelamatkan hasil akhirnya.
                         */
                        var chromeIos = /CriOS\//.test(ua);

                        return {
                            ket: 'Di iPhone dan iPad, Apple tidak mengizinkan halaman memasang aplikasinya sendiri — tidak ada tombol sekali klik untuk siapa pun. Langkah ini dilakukan sekali saja.',
                            catatan: 'Sudah pernah ditambahkan? Cari ikon lemon di layar utama — menambahkannya dua kali membuat dua ikon yang sama.',
                            langkah: (chromeIos
                                ? ['Buka alamat ini di <strong>Safari</strong>. Lewat Chrome, ikon yang jadi sering cuma pintasan biasa — terbuka dengan bilah alamat.']
                                : []
                            ).concat([
                                'Ketuk tombol <strong>Bagikan</strong> ' + IKON_BAGIKAN
                                    + ' di bilah bawah. Kadang ia di balik tombol <strong>•••</strong>.',
                                'Gulir ke bawah, pilih <strong>Tambahkan ke Layar Utama</strong>.',
                                'Pastikan sakelar <strong>Buka sebagai Aplikasi Web</strong> menyala (biasanya sudah), lalu ketuk <strong>Tambah</strong>.',
                            ]),
                        };
                    }

                    if (/Firefox\//.test(ua)) {
                        return {
                            ket: 'Firefox belum mendukung pemasangan aplikasi web di komputer.',
                            catatan: 'Lemon tetap bisa dibuka seperti biasa lewat Firefox — yang tidak bisa hanya memasangnya sebagai aplikasi.',
                            langkah: [
                                'Buka lemon lewat <strong>Google Chrome</strong> atau <strong>Microsoft Edge</strong>.',
                                'Klik tombol <strong>Pasang Aplikasi</strong> di dasbor — di sana sekali klik langsung jadi.',
                            ],
                        };
                    }

                    if (/Android/.test(ua)) {
                        return {
                            ket: 'Lewat menu peramban, sekali saja.',
                            catatan: catatanUmum,
                            langkah: [
                                'Ketuk tombol <strong>titik tiga (⋮)</strong> di pojok kanan atas.',
                                'Pilih <strong>Instal aplikasi</strong> atau <strong>Tambahkan ke layar Utama</strong>.',
                                'Ketuk <strong>Instal</strong>. Ikon lemon muncul di layar utama.',
                            ],
                        };
                    }

                    return {
                        ket: 'Lewat menu peramban, sekali saja.',
                        catatan: catatanUmum,
                        langkah: [
                            'Lihat ujung kanan <strong>bilah alamat</strong> — ada ikon kecil layar dengan panah ke bawah.',
                            'Kalau tidak ada, buka menu <strong>titik tiga (⋮)</strong> → <strong>Transmisi, simpan, dan bagikan</strong> → <strong>Instal halaman sebagai aplikasi</strong>.',
                            'Klik <strong>Instal</strong>. Lemon terbuka di jendelanya sendiri, tanpa bilah alamat.',
                        ],
                    };
                }

                function sudahJadiAplikasi() {
                    return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
                        || window.navigator.standalone === true;
                }

                /*
                 | Tombolnya DISEMBUNYIKAN saat lemon memang sudah dibuka sebagai
                 | aplikasi. Mengajak memasang sesuatu yang sedang dipakai hanya
                 | membuat orang ragu apakah yang dibukanya sudah benar.
                 */
                /*
                 | Lembar panduannya dijadikan anak langsung <body>. PENCEGAHAN,
                 | bukan perbaikan cacat yang sedang terjadi — diukur 1 Des 2026 di
                 | lebar 390px, letaknya sudah benar (kotak x20 w350) baik sebelum
                 | maupun sesudah dipindah.
                 |
                 | Sebabnya tetap layak dijaga: position:fixed berhenti relatif ke
                 | layar begitu ada leluhur ber-backdrop-filter, transform, atau
                 | filter — dan templateindex punya `.card { backdrop-filter }`.
                 | Hari ini kartu itu kebetulan bukan leluhur kepala dasbor; sehari
                 | setelah ada yang membungkusnya, lembar ini akan terkurung di
                 | dalam kartu. Di layar lebar hasilnya masih tampak benar, jadi
                 | cacatnya hanya muncul di ponsel — tempat panduan ini justru
                 | paling dibutuhkan.
                 */
                function pindahkanKeBody() {
                    var tirai = document.querySelector('[data-pasang-tirai]');
                    if (tirai && tirai.parentNode !== document.body) {
                        document.body.appendChild(tirai);
                    }
                }

                function segarkan() {
                    pindahkanKeBody();
                    var bungkus = document.querySelector('[data-lemon-pasang]');
                    if (!bungkus) return;
                    bungkus.hidden = sudahJadiAplikasi() || !!(window.lemonPasang && window.lemonPasang.terpasang);
                }

                function tutup() {
                    var tirai = document.querySelector('[data-pasang-tirai]');
                    if (tirai) tirai.hidden = true;
                }

                function bukaLangkah() {
                    var tirai = document.querySelector('[data-pasang-tirai]');
                    if (!tirai) return;
                    var isi = langkahUntuk();
                    var ket = tirai.querySelector('[data-pasang-ket]');
                    var daftar = tirai.querySelector('[data-pasang-langkah]');
                    var catatan = tirai.querySelector('[data-pasang-catatan]');
                    if (ket) ket.textContent = isi.ket;
                    if (catatan) catatan.textContent = isi.catatan || catatanUmum;
                    if (daftar) {
                        daftar.innerHTML = '';
                        isi.langkah.forEach(function (t) {
                            var li = document.createElement('li');
                            li.innerHTML = t;
                            daftar.appendChild(li);
                        });
                    }
                    tirai.hidden = false;
                }

                /*
                 | Satu penangan di document, bukan di tombolnya.
                 |
                 | Dasbor dirender ulang Livewire dan berpindah lewat wire:navigate;
                 | penangan yang dipasang langsung ke tombol ikut hilang bersama
                 | simpulnya, dan tombolnya jadi mati tanpa galat apa pun —
                 | diklik, tidak terjadi apa-apa, dan tidak ada yang tahu kenapa.
                 */
                document.addEventListener('click', function (e) {
                    if (e.target.closest('[data-pasang-tutup]')) { tutup(); return; }

                    var tirai = e.target.closest('[data-pasang-tirai]');
                    if (tirai && !e.target.closest('.lemon-pasang-kotak')) { tutup(); return; }

                    var tombol = e.target.closest('[data-pasang-buka]');
                    if (!tombol) return;

                    var acara = window.lemonPasang && window.lemonPasang.acara;

                    // Tidak ada jalan pintas → tunjukkan langkahnya, jangan diam.
                    if (!acara) { bukaLangkah(); return; }

                    tombol.disabled = true;
                    acara.prompt();
                    acara.userChoice.then(function (pilihan) {
                        tombol.disabled = false;
                        // Peluangnya hangus sekali dipakai, diterima maupun ditolak.
                        window.lemonPasang.acara = null;
                        window.lemonPasang.siap = false;
                        if (pilihan && pilihan.outcome === 'accepted') segarkan();
                    }).catch(function () {
                        tombol.disabled = false;
                    });
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') tutup();
                });

                window.addEventListener('lemon-pasang-selesai', segarkan);
                document.addEventListener('livewire:navigated', segarkan);
                if (document.readyState !== 'loading') segarkan();
                else document.addEventListener('DOMContentLoaded', segarkan);
            })();
        </script>
    @endpush
@endonce
