{{-- ======== BORANG "CATAT PEMBAYARAN DITERIMA" — satu sumber, dua layar ========

     Dipakai halaman rincian pendaftaran DAN halaman "Bantu bayar"
     pendaftaran. Alasannya bukan penghematan baris: borang ini menanyakan
     enam hal tentang UANG, dan dua salinan yang menyimpang satu medan saja
     berarti pembayaran tercatat berbeda tergantung dari layar mana admin
     membukanya.

     Pasangannya di PHP: trait MencatatPembayaranPendaftaran. Yang
     meng-include ini WAJIB memakai trait itu dan mengirim $pilihanJenisBayar
     dari render().

     Bentuknya sengaja kembar dengan borang sewa (penyewaan/partials/
     catat-bayar): admin yang sama memakai keduanya, dan dua borang yang
     menanyakan hal yang sama dengan cara berbeda membuat yang satu terasa
     salah setiap kali ia pindah dari yang lain. Keterangan medan dan kotak
     unggahnya kini benar-benar satu berkas untuk keduanya — lihat
     orcha/partials/{borang-gaya, unggah-bukti}. --}}
@include('livewire.pages.admin.orcha.partials.borang-gaya')

{{-- Keterangan di BAWAH tiap medan, bukan cuma di sebagian.

     Sebelumnya hanya dua dari tujuh medan punya keterangan, dan karena
     tingginya ikut menambah tinggi kolomnya, kolom yang tidak punya
     keterangan meninggalkan ruang kosong tepat di sebelah yang punya —
     terbaca sebagai lubang, bukan sebagai medan yang kebetulan tidak perlu
     dijelaskan. Yang ditulis di tiap pil memang hal yang perlu diketahui;
     yang tidak ada hal untuk dikatakan tidak diberi pil karangan. --}}
<div class="row g-3">
    <div class="col-12 col-lg-4">
        <label class="dsb-label">Nominal <span class="dsb-wajib">*</span></label>
        {{-- .orcha-rupiah menaruh "Rp" DI DALAM kotaknya —
             pola yang sudah dipakai seluruh isian uang di
             lemon. Kotak "Rp" terpisah membuat layar ini
             satu-satunya yang berbeda bentuknya. --}}
        <div class="orcha-rupiah">
            <input type="text" inputmode="numeric"
                wire:model.blur="bayar.nominal"
                value="{{ $bayar['nominal'] }}" placeholder="5.000.000"
                class="dsb-isian @error('bayar.nominal') is-galat @enderror">
        </div>
        @error('bayar.nominal')
            <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
        @else
            <div class="ob-ket">
                <i class="bi bi-cash-coin"></i>
                <span>Yang <strong>benar-benar masuk</strong> ke rekening.</span>
            </div>
        @enderror
    </div>

    <div class="col-12 col-lg-4">
        <label class="dsb-label">Tanggal transfer <span class="dsb-wajib">*</span></label>
        <input type="date" wire:model="bayar.tanggal_transfer"
            value="{{ $bayar['tanggal_transfer'] }}"
            max="{{ now()->toDateString() }}"
            class="dsb-isian @error('bayar.tanggal_transfer') is-galat @enderror">
        @error('bayar.tanggal_transfer')
            <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
        @else
            {{-- Dua tanggal yang mudah tertukar, dan bawaannya hari ini:
                 transfer yang masuk kemarin malam dicatat hari ini, dan
                 kalau tanggalnya ikut hari ini rekonsiliasi mutasi
                 berikutnya mencari di hari yang salah. --}}
            <div class="ob-ket">
                <i class="bi bi-calendar-check"></i>
                <span>Tanggal <strong>uangnya masuk</strong> di mutasi, bukan hari ini.</span>
            </div>
        @enderror
    </div>

    <div class="col-12 col-lg-4">
        <label class="dsb-label">Jenis <span class="dsb-wajib">*</span></label>
        <select wire:model="bayar.jenis" class="dsb-isian">
            @foreach ($pilihanJenisBayar as $kunci => $label)
                <option value="{{ $kunci }}" @selected($bayar['jenis'] === $kunci)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="ob-ket">
            <i class="bi bi-tag"></i>
            <span>Tahap yang sedang dibayar — ikut tertulis di bukti bayar.</span>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <label class="dsb-label">Bank pengirim <span class="dsb-wajib">*</span></label>
        <input type="text" maxlength="60" wire:model="bayar.bank_pengirim"
            value="{{ $bayar['bank_pengirim'] }}" placeholder="BCA"
            class="dsb-isian @error('bayar.bank_pengirim') is-galat @enderror">
        @error('bayar.bank_pengirim')
            <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
        @else
            <div class="ob-ket">
                <i class="bi bi-bank"></i>
                <span>Bank <strong>asal</strong> transfernya, bukan rekening tujuan.</span>
            </div>
        @enderror
    </div>

    <div class="col-12 col-lg-8">
        <label class="dsb-label">Atas nama pengirim <span class="dsb-wajib">*</span></label>
        <input type="text" maxlength="120" wire:model="bayar.atas_nama_pengirim"
            value="{{ $bayar['atas_nama_pengirim'] }}"
            class="dsb-isian @error('bayar.atas_nama_pengirim') is-galat @enderror">
        @error('bayar.atas_nama_pengirim')
            <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
        @else
            {{-- Keduanya yang dipakai mencocokkan dengan mutasi
                 rekening saat ada yang mempersoalkan. Catatan
                 uang tanpa asal-usulnya cuma angka yang harus
                 dipercaya. --}}
            <div class="ob-ket">
                <i class="bi bi-person-badge"></i>
                <span>Sesuai yang tertera di mutasi rekening.</span>
            </div>
        @enderror
    </div>

    <div class="col-12 col-lg-8">
        <label class="dsb-label">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
        <input type="text" maxlength="200" wire:model="bayar.catatan"
            value="{{ $bayar['catatan'] }}" class="dsb-isian"
            placeholder="Cicilan ke-2, dana komite tahap 1, ...">
        <div class="ob-ket">
            <i class="bi bi-chat-left-text"></i>
            <span>Ikut tersimpan di riwayat pembayaran pendaftaran ini.</span>
        </div>
    </div>

    {{-- Bukti transfer, dan sengaja TIDAK wajib.

         Di formulir publik bukti wajib karena tanpa gambar
         tidak ada yang bisa dicek. Di sini yang mencatat
         justru orang yang sudah mengecek — dan sebagian
         panitia memang cuma menulis "sudah ditransfer ya"
         tanpa tangkapan layar apa pun.

         Mewajibkannya berarti pembayaran yang nyata tidak
         bisa dicatat karena kurang sebuah gambar, dan yang
         terjadi berikutnya bukan admin mengejar gambarnya
         melainkan pembayarannya tidak dicatat sama sekali. --}}
    <div class="col-12 col-lg-4">
        <label class="dsb-label">
            Bukti transfer <span class="text-muted fw-normal">(opsional)</span>
        </label>

        @include('livewire.pages.admin.orcha.partials.unggah-bukti', [
            'medan' => 'buktiBayar',
            'berkas' => $buktiBayar,
            'buang' => 'buangBuktiBayar',
        ])

        @error('buktiBayar')
            <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
        @else
            <div class="ob-ket">
                <i class="bi bi-image"></i>
                <span>Tangkapan layar mutasi rekening — JPG atau PNG, maksimal 4 MB.</span>
            </div>
        @enderror
    </div>
</div>

{{-- Kaki borang: keterangannya di KIRI, tombolnya di kanan.

     Tanpa keterangan itu baris kaki cuma dua tombol yang berdempet di
     sudut kanan, dan seluruh separuh kiri barisnya kosong — lubang
     terakhir di borang yang baru saja dirapikan. Kalimatnya pun memang
     perlu: ia menjawab pertanyaan yang muncul tepat sebelum tombol
     ditekan. --}}
<div class="pb-kaki-borang pt-3 mt-3 border-top">
    <p class="pb-kaki-ket">
        Bukti transfernya boleh dilewati — yang mencatat di sini sudah melihat
        mutasinya sendiri. Catatannya <strong>langsung terhitung</strong>, tidak
        masuk antrean pengecekan.
    </p>

    <div class="pb-kaki-aksi">
        <button type="button" wire:click="tutupFormulirBayar"
            class="orcha-btn orcha-btn-lembut">Batal</button>

        <button type="button" wire:click="catatBayar"
            wire:loading.attr="disabled" wire:target="catatBayar"
            class="orcha-btn orcha-btn-utama">
            <span wire:loading.remove wire:target="catatBayar">
                <i class="bi bi-check2-circle"></i>
                Catat pembayaran
            </span>
            <span wire:loading wire:target="catatBayar">
                <span class="spinner-border spinner-border-sm me-2" role="status"
                    aria-hidden="true"></span>Menyimpan…
            </span>
        </button>
    </div>
</div>

@once
<style>
    /* Kaki borang: keterangan kiri, tombol kanan; menumpuk di ponsel.
       Angkanya sama dengan .sw-kaki-borang di borang sewa — kedua borang
       dipakai admin yang sama, berurutan. */
    .pb-kaki-borang {
        display: flex; align-items: center; justify-content: space-between;
        gap: 14px; flex-wrap: wrap;
    }
    .pb-kaki-ket {
        flex: 1 1 320px; min-width: 0; margin: 0;
        font-size: .78rem; line-height: 1.55; color: var(--dsb-redup);
    }
    .pb-kaki-ket strong { color: var(--dsb-tinta); font-weight: 700; }
    .pb-kaki-aksi { display: flex; gap: 8px; flex: 0 0 auto; }

    @media (max-width: 575.98px) {
        /* Tombolnya selebar barisnya di ponsel: dua tombol sempit
           berdampingan di 390px menyisakan target sentuh di bawah 44px. */
        .pb-kaki-aksi { width: 100%; }
        .pb-kaki-aksi > .orcha-btn { flex: 1 1 0; justify-content: center; }
    }
</style>
@endonce
