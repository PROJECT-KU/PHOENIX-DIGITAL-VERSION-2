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
     salah setiap kali ia pindah dari yang lain. --}}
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
            <div class="dsb-galat">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-lg-4">
        <label class="dsb-label">Tanggal transfer <span class="dsb-wajib">*</span></label>
        <input type="date" wire:model="bayar.tanggal_transfer"
            value="{{ $bayar['tanggal_transfer'] }}"
            max="{{ now()->toDateString() }}"
            class="dsb-isian @error('bayar.tanggal_transfer') is-galat @enderror">
        @error('bayar.tanggal_transfer')
            <div class="dsb-galat">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-lg-4">
        <label class="dsb-label">Jenis <span class="dsb-wajib">*</span></label>
        <select wire:model="bayar.jenis" class="dsb-isian">
            @foreach ($pilihanJenisBayar as $kunci => $label)
                <option value="{{ $kunci }}" @selected($bayar['jenis'] === $kunci)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-12 col-lg-4">
        <label class="dsb-label">Bank pengirim <span class="dsb-wajib">*</span></label>
        <input type="text" maxlength="60" wire:model="bayar.bank_pengirim"
            value="{{ $bayar['bank_pengirim'] }}" placeholder="BCA"
            class="dsb-isian @error('bayar.bank_pengirim') is-galat @enderror">
        @error('bayar.bank_pengirim')
            <div class="dsb-galat">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-lg-8">
        <label class="dsb-label">Atas nama pengirim <span class="dsb-wajib">*</span></label>
        <input type="text" maxlength="120" wire:model="bayar.atas_nama_pengirim"
            value="{{ $bayar['atas_nama_pengirim'] }}"
            class="dsb-isian @error('bayar.atas_nama_pengirim') is-galat @enderror">
        {{-- Keduanya yang dipakai mencocokkan dengan mutasi
             rekening saat ada yang mempersoalkan. Catatan
             uang tanpa asal-usulnya cuma angka yang harus
             dipercaya. --}}
        <div class="pd-bantu">Sesuai yang tertera di mutasi rekening.</div>
        @error('bayar.atas_nama_pengirim')
            <div class="dsb-galat">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-lg-8">
        <label class="dsb-label">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
        <input type="text" maxlength="200" wire:model="bayar.catatan"
            value="{{ $bayar['catatan'] }}" class="dsb-isian"
            placeholder="Cicilan ke-2, dana komite tahap 1, ...">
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

        <input type="file" accept="image/*" wire:model="buktiBayar"
            class="dsb-isian @error('buktiBayar') is-galat @enderror">

        <div wire:loading wire:target="buktiBayar" class="pd-bantu">
            <span class="spinner-border spinner-border-sm me-1" role="status"
                aria-hidden="true"></span>Mengunggah…
        </div>

        @error('buktiBayar')
            <div class="dsb-galat">{{ $message }}</div>
        @else
            <div wire:loading.remove wire:target="buktiBayar" class="pd-bantu">
                Tangkapan layar mutasi rekening, bila ada.
            </div>
        @enderror
    </div>
</div>

<div class="d-flex gap-2 justify-content-end pt-3 mt-3 border-top">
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
