{{--
    Tiga wajah satu fitur: Pendaftaran Trip, Sewa Kendaraan, Bukti Pembayaran.

    Dulu tiga menu berderet di bilah samping. Ketiganya menjawab satu
    pertanyaan yang sama — "pesanan masuk, uangnya sudah atau belum" — dan
    yang menyambungkannya cuma satu hal: KODE pesanan. Bukti pembayaran di
    Orcha memang tidak berelasi keras ke pendaftaran maupun penyewaan, ia
    hanya memegang kodenya, lalu menempel ke salah satu dari keduanya.
    Jadi admin yang sedang memeriksa satu kode pasti berpindah-pindah di
    antara ketiganya, dan dulu tiap perpindahan berarti kembali ke bilah
    samping.

    Tab, BUKAN tiga daftar yang dilebur jadi satu tabel: isi ketiganya
    berbeda jauh (peserta & manifes lawan serah-terima & denda lawan bukti
    transfer), dan yang sama cuma kode, nama, dan statusnya. Meleburnya
    berarti membuang saringan khas masing-masing.

    Tiap tab tetap halamannya sendiri — tidak ada komponen yang disarangkan.
    Perpindahannya lewat wire:navigate, jadi rasanya tetap seperti tab.

    Angkanya datang dari OrchaPemesananPerhatian, satu-satunya tempat
    hitungannya ditulis; bilah samping membaca yang sama.
--}}
@php
    $pmTab = \App\Support\OrchaPemesananPerhatian::perTab();

    // [rute, ikon, label, warna]
    $pmButir = [
        /*
         | "Trip", bukan "Open Trip": daftar ini memuat open trip, private
         | trip, dan study tour sekaligus — dua yang terakhir dimasukkan admin
         | sendiri lewat Daftarkan Rombongan. Nama lamanya membuat admin
         | mencari halaman lain untuk rombongan sekolah, dan halaman itu tidak
         | pernah ada. (Alasan ini pindah ke sini saat ketiga menunya dilebur;
         | labelnya kini tinggal di bilah tab.)
         */
        ['admin.orcha.pendaftaran', 'bi-clipboard-check', 'Pendaftaran Trip', '#7c3aed'],
        ['admin.orcha.penyewaan', 'bi-truck', 'Sewa Kendaraan', '#2563eb'],
        ['admin.orcha.pembayaran', 'bi-cash-coin', 'Bukti Pembayaran', '#059669'],
    ];
@endphp

<nav class="pm-tab" aria-label="Pesanan masuk">
    {{-- Namanya persis sama dengan menunya di bilah samping. Satu pintu yang
         dinamai dua cara membuat orang mencari menu yang tidak ada. --}}
    <span class="pm-tab-judul">Pesanan Masuk</span>

    <div class="pm-tab-deret">
        @foreach ($pmButir as [$pmRute, $pmIkon, $pmLabel, $pmWarna])
            @php
                $pmAktif = request()->routeIs($pmRute) || request()->routeIs($pmRute.'.*');
                $pmAngka = $pmTab[$pmRute]['jumlah'] ?? 0;
                $pmJudul = $pmTab[$pmRute]['judul'] ?? '';
            @endphp

            <a href="{{ route($pmRute) }}" wire:navigate
                class="pm-tab-butir{{ $pmAktif ? ' is-aktif' : '' }}"
                style="--c: {{ $pmWarna }}"
                @if ($pmAktif) aria-current="page" @endif
                @if ($pmJudul !== '') title="{{ $pmJudul }}" @endif>
                <i class="bi {{ $pmIkon }}"></i>
                <span class="pm-tab-teks">{{ $pmLabel }}</span>

                {{-- Angkanya hanya muncul saat ada isinya. Penanda yang
                     menampilkan "0" membuat mata berhenti membacanya, lalu
                     ikut membawa serta penanda lain yang sedang mendesak. --}}
                @if ($pmAngka > 0)
                    <span class="pm-tab-hitung">{{ $pmAngka > 99 ? '99+' : $pmAngka }}</span>
                @endif
            </a>
        @endforeach
    </div>
</nav>

{{-- wire:ignore: lembar gaya yang berdiri di dalam akar komponen ikut dimorf
     Livewire tiap layar digambar ulang — markah baru bertemu gaya lama, dan
     gejalanya tidak pernah menyebut gaya sebagai sebabnya. --}}
<style wire:ignore>
    .pm-tab {
        display: flex; flex-wrap: wrap; align-items: center; gap: 10px 18px;
        margin-bottom: 18px; padding: 11px 16px;
        background: #fff; border: 1px solid #e9edf3; border-radius: 16px;
        box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
    }

    /* Nama fiturnya disebut di kiri, bukan dibiarkan ditebak.

       Tanpa itu tiga pil ini terbaca seperti saringan status — persis seperti
       kartu tab berangka yang ada di bawahnya pada layar yang sama. */
    .pm-tab-judul {
        font-size: .68rem; font-weight: 800; letter-spacing: .08em;
        text-transform: uppercase; color: #94a3b8; white-space: nowrap;
    }

    .pm-tab-deret { display: flex; flex-wrap: wrap; gap: 8px; }

    .pm-tab-butir {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 8px 14px; border-radius: 999px;
        border: 1px solid #e9edf3; background: #fff;
        color: #475569; font-size: .86rem; font-weight: 700;
        text-decoration: none; white-space: nowrap;
        transition: background .15s, border-color .15s, color .15s;
    }
    .pm-tab-butir i { font-size: 1rem; color: var(--c); }
    .pm-tab-butir:hover { background: #f8fafc; border-color: #dbe3ec; color: #1e293b; }

    /* Yang aktif diwarnai PENUH, bukan sekadar ditebalkan: bilah ini duduk
       di atas kartu tab berangka milik layarnya, dan dua baris pil yang
       sama-sama pucat membuat orang menekan baris yang salah. */
    .pm-tab-butir.is-aktif {
        background: var(--c); border-color: var(--c); color: #fff;
        box-shadow: 0 6px 14px -8px var(--c);
    }
    .pm-tab-butir.is-aktif i { color: #fff; }
    .pm-tab-butir.is-aktif:hover { background: var(--c); color: #fff; }

    .pm-tab-hitung {
        min-width: 20px; padding: 1px 6px; border-radius: 999px;
        background: #ef4444; color: #fff;
        font-size: .7rem; font-weight: 800; line-height: 1.5; text-align: center;
    }
    /* Di tab yang sedang terbuka penandanya dibalik — merah di atas warna
       penuh bertabrakan, dan yang sedang dilihat memang tidak perlu diteriaki. */
    .pm-tab-butir.is-aktif .pm-tab-hitung { background: rgba(255, 255, 255, .25); }

    @media (max-width: 575.98px) {
        .pm-tab { gap: 8px; padding: 10px 12px; }
        .pm-tab-deret { width: 100%; }
        .pm-tab-butir { flex: 1 1 auto; justify-content: center; padding: 8px 10px; font-size: .8rem; }
        /* Di layar sempit label panjang memaksa tiga pil bertumpuk jadi tiga
           baris. Ikon + angkanya sudah cukup membedakan ketiganya. */
        .pm-tab-butir:not(.is-aktif) .pm-tab-teks { display: none; }
    }
</style>
