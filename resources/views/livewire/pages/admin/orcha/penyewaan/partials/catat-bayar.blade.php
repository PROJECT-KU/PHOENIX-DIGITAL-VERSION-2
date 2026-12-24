{{-- ============ BORANG "CATAT UANG MASUK" — satu sumber, dua layar ============

     Dipakai halaman rincian penyewaan DAN halaman "Bantu bayar". Enam medan
     tentang UANG: dua salinan yang menyimpang satu medan saja berarti
     pembayaran tercatat berbeda tergantung dari layar mana admin membukanya.

     Pasangannya di PHP: trait MencatatPembayaranSewa. Yang meng-include ini
     WAJIB memakai trait itu dan mengirim $pilihanJenisBayar dari render().

     Gayanya ikut di sini, BUKAN di gaya layarnya. Selektor yang menyebut nama
     layar (.sw-detail / .sw-bantu-halaman) tidak bisa dipakai layar lain, dan
     itu persis yang membuat gaya disalin alih-alih dipakai bersama — sudah
     terjadi sekali pada blok "Bantu bayar".

     Keterangan medan (.ob-ket) dan kotak unggah buktinya dipakai BERSAMA
     dengan borang pendaftaran, dari orcha/partials/{borang-gaya,
     unggah-bukti}. Dua borang yang menanyakan hal yang sama dengan rupa
     berbeda membuat yang satu terasa salah setiap kali admin pindah dari
     yang lain. --}}
@include('livewire.pages.admin.orcha.partials.borang-gaya')

<style>
    .sw-bayar-borang {
        margin-top: 12px; padding-top: 14px;
        border-top: 1px solid var(--dsb-tepi);
    }

    /* Keterangan kecil di bawah medan. Disamakan dengan .sw-bantu milik
       kedua layar supaya borang yang sama terbaca satu tangan di keduanya. */
    .sw-bayar-borang .sw-bantu {
        margin-top: 5px; font-size: .76rem; line-height: 1.5;
        color: var(--dsb-redup);
    }
</style>

<div class="sw-bayar-borang">
    <div class="row g-3">
        <div class="col-12 col-lg-4">
            <label class="dsb-label">Nominal diterima <span class="dsb-wajib">*</span></label>
            <div class="orcha-rupiah">
                {{-- value= DITULIS, bukan diserahkan ke wire:model.
                     Livewire tidak menuliskan nilai awal medan sendiri:
                     borang yang terisi di komponen tergambar KOSONG, dan
                     admin mengetik ulang angka yang sudah benar. Ketahuan
                     dari potret, bukan dari uji — ujinya memeriksa
                     propertinya, dan properti itu memang sudah terisi. --}}
                <input type="text" inputmode="numeric" wire:model.blur="bayar.nominal"
                    value="{{ $bayar['nominal'] ?? '' }}" placeholder="350.000"
                    class="dsb-isian orcha-uang @error('bayar.nominal') is-galat @enderror">
            </div>
            @error('bayar.nominal')<div class="dsb-galat">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 col-lg-4">
            <label class="dsb-label">Jenis <span class="dsb-wajib">*</span></label>
            <select wire:model="bayar.jenis"
                class="dsb-isian @error('bayar.jenis') is-galat @enderror">
                @foreach ($pilihanJenisBayar as $nilai => $label)
                    <option value="{{ $nilai }}"
                        @selected(($bayar['jenis'] ?? '') === (string) $nilai)>{{ $label }}</option>
                @endforeach
            </select>
            @error('bayar.jenis')<div class="dsb-galat">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 col-lg-4">
            <label class="dsb-label">Tanggal transfer <span class="dsb-wajib">*</span></label>
            <input type="date" wire:model="bayar.tanggal_transfer"
                value="{{ $bayar['tanggal_transfer'] ?? '' }}"
                class="dsb-isian @error('bayar.tanggal_transfer') is-galat @enderror">
            @error('bayar.tanggal_transfer')<div class="dsb-galat">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 col-lg-6">
            <label class="dsb-label">Bank pengirim <span class="dsb-wajib">*</span></label>
            <input type="text" wire:model="bayar.bank_pengirim" placeholder="BCA, atau Tunai"
                value="{{ $bayar['bank_pengirim'] ?? '' }}"
                class="dsb-isian @error('bayar.bank_pengirim') is-galat @enderror">
            @error('bayar.bank_pengirim')
                <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
            @else
                {{-- Disebut di sini supaya pembayaran tunai tidak
                     tertahan hanya karena medannya bernama "bank". --}}
                <div class="ob-ket">
                    <i class="bi bi-bank"></i>
                    <span>Tulis <strong>Tunai</strong> kalau uangnya diterima langsung di loket.</span>
                </div>
            @enderror
        </div>

        <div class="col-12 col-lg-6">
            <label class="dsb-label">Atas nama pengirim <span class="dsb-wajib">*</span></label>
            <input type="text" wire:model="bayar.atas_nama_pengirim"
                value="{{ $bayar['atas_nama_pengirim'] ?? '' }}"
                class="dsb-isian @error('bayar.atas_nama_pengirim') is-galat @enderror">
            @error('bayar.atas_nama_pengirim')
                <div class="ob-galat"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
            @else
                <div class="ob-ket">
                    <i class="bi bi-person-badge"></i>
                    <span>Sesuai yang tertera di mutasi rekening.</span>
                </div>
            @enderror
        </div>

        {{-- Bukti transfer OPSIONAL, dan medannya memang ada.
             Sebelumnya komponennya menerima berkasnya tetapi
             layarnya tidak pernah menggambar medannya: jalur
             unggahnya mati, sementara kalimat di kaki borang
             menyebut "bukti transfer boleh dilewati" — menunjuk
             sesuatu yang tidak ada. Mewajibkannya juga keliru:
             yang terjadi bukan admin mengejar gambarnya,
             melainkan pembayarannya tidak dicatat sama sekali. --}}
        <div class="col-12 col-lg-6">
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

        <div class="col-12 col-lg-6">
            <label class="dsb-label">Catatan</label>
            <textarea rows="2" wire:model="bayar.catatan"
                class="dsb-isian @error('bayar.catatan') is-galat @enderror">{{ $bayar['catatan'] ?? '' }}</textarea>
            @error('bayar.catatan')<div class="dsb-galat">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 sw-kaki-borang">
            <p class="sw-kaki-ket">
                Bukti transfernya boleh dilewati — yang mencatat di sini
                sudah melihat mutasinya sendiri. Catatannya langsung
                terhitung, tidak masuk antrean.
            </p>
            <div class="sw-kaki-aksi">
                <button type="button" class="dsb-tombol is-lembut"
                    style="--ikon: #64748b" wire:click="tutupFormulirBayar">
                    <i class="bi bi-x-lg"></i><span>Batal</span>
                </button>
                <button type="button" class="dsb-tombol is-utama"
                    wire:click="catatBayar" wire:target="catatBayar"
                    wire:loading.attr="disabled">
                    <span class="sw-lipat" wire:loading.remove wire:target="catatBayar">
                        <i class="bi bi-check2"></i><span>Simpan</span>
                    </span>
                    <span wire:loading wire:target="catatBayar">
                        <span class="spinner-border spinner-border-sm me-2"
                            role="status" aria-hidden="true"></span>Menyimpan…
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>
