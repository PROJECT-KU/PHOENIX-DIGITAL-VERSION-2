{{--
    Medan borang vendor sewa, dipakai dua layar: daftar dan rinciannya.

    Ditarik ke partial — bukan disalin — karena dua borang yang menyimpan ke
    tempat yang sama tetapi bisa berbeda isinya adalah cacat yang baru
    ketahuan saat salah satunya sudah menyimpan nilai yang tidak diterima
    yang lain.

    SENGAJA bukan partial medan vendor RAB: yang itu punya pemilih "jenis"
    (katering, tiket, asuransi) yang di daftar sewa tidak membedakan apa pun,
    karena di sini semuanya pemilik armada.

    Variabel: $isian, $aktif, $provinsiAda — disiapkan blok @php pemanggilnya.
--}}
<div class="vsw-medan-rak">
    <div class="dsb-medan">
        <label class="dsb-label" for="vsw-nama">Nama vendor <span class="dsb-wajib">*</span></label>
        <input id="vsw-nama" type="text" wire:model="isian.nama" maxlength="120"
            class="dsb-isian @error('isian.nama') is-galat @enderror"
            placeholder="PO Sumber Jaya">
        @error('isian.nama')<span class="dsb-galat">{{ $message }}</span>@enderror
    </div>

    <div class="dsb-medan">
        <label class="dsb-label" for="vsw-kontak">
            Kontak
            <span class="dsb-label-ket">boleh sekalian nama orangnya</span>
        </label>
        <input id="vsw-kontak" type="text" wire:model="isian.kontak" maxlength="120"
            class="dsb-isian @error('isian.kontak') is-galat @enderror"
            placeholder="081234000111 (Pak Budi)">
        @error('isian.kontak')<span class="dsb-galat">{{ $message }}</span>@enderror
    </div>

    <div class="dsb-medan">
        <label class="dsb-label" for="vsw-wilayah">
            Melayani wilayah
            <span class="dsb-label-ket">kosong = di mana saja</span>
        </label>
        <input id="vsw-wilayah" type="text" wire:model="isian.provinsi" maxlength="80"
            class="dsb-isian" placeholder="DI Yogyakarta" list="vsw-daftar-provinsi">
        <datalist id="vsw-daftar-provinsi">
            @foreach ($provinsiAda ?? [] as $p)
                <option value="{{ $p }}"></option>
            @endforeach
        </datalist>
    </div>

    <div class="dsb-medan is-lebar">
        <label class="dsb-label" for="vsw-catatan">
            Catatan
            <span class="dsb-label-ket">tidak pernah ikut ke PDF pelanggan</span>
        </label>
        <input id="vsw-catatan" type="text" wire:model="isian.catatan" maxlength="300"
            class="dsb-isian" placeholder="Alamat pool, syarat DP, jam operasional…">
    </div>
</div>

<div class="vsw-sakelar">
    <label class="orcha-sakelar-kartu {{ $aktif ? 'nyala' : '' }}">
        <span class="rupa"><i class="bi {{ $aktif ? 'bi-check2-circle' : 'bi-pause-circle' }}"></i></span>
        <span class="isi">
            <span class="judul">{{ $aktif ? 'Aktif' : 'Dimatikan' }}</span>
            <span class="ket">
                {{ $aktif
                    ? 'Unitnya ikut ditawarkan di kartu pilihan vendor pada tiap pesanan sewa.'
                    : 'Tersimpan, tetapi tidak ditawarkan lagi. Pesanan yang sudah memakainya tetap menyebut namanya.' }}
            </span>
        </span>
        <span class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" wire:model.live="aktif">
        </span>
    </label>
</div>
