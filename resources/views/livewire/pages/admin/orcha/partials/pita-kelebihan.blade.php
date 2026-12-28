{{-- ===== Uang yang masuk MELEBIHI tagihannya, dan tombol yang menutupnya =====

     SATU berkas untuk detail pendaftaran DAN detail sewa. Bukan kerapian:
     keduanya menjelaskan uang milik orang lain yang masih kami pegang, dan
     dua salinan berarti dua kalimat yang akan berselisih pada hari salah
     satunya diperbaiki — lalu admin yang membaca keduanya pada hari yang
     sama tidak tahu mana yang berlaku.

     Pemanggilnya mengirim angka yang SUDAH jadi, semuanya dari Orcha. Tidak
     ada hitungan di sini.

     Butuh: $lebihTeks, $lebihBelum, $lebihSudah, $sudahTeks, $totalTeks, $namaPemesan
     Komponennya WAJIB punya metode titipkanKelebihan(). --}}
<div class="pd-lebih">
    <i class="bi bi-cash-stack"></i>
    <div class="pd-lebih-isi">
        <span>
            Uang yang masuk <strong>{{ $lebihTeks }}</strong> lebih banyak daripada
            tagihannya ({{ $sudahTeks }} masuk, {{ $totalTeks }} ditagih). Sering
            terjadi kalau tautan DOKU terlanjur dibayar sesudah transfernya dicatat,
            atau kalau dua transfer dicatat manual satu per satu — tidak ada satu pun
            di antaranya yang melewati pertanyaan "mau diapakan kelebihannya".
            Sisa tagihan di atas dijepit di Rp 0, jadi ia tidak menyebutkannya.
        </span>

        @if ($lebihBelum > 0)
            {{-- Konfirmasi seragam repo: Swal lewat pcek-konfirmasi, dan judulnya
                 menyebut ANGKANYA. "Apakah Anda yakin?" membuat orang menekan Ya
                 untuk nominal yang salah.

                 Dialognya BUKAN pengamannya. Orcha menghitung ulang kelebihannya
                 dan menolak tekanan kedua dengan sebabnya disebutkan — muatan
                 Livewire bisa dikirim tanpa pernah melewati dialog apa pun. --}}
            <button type="button" class="dsb-tombol pd-lebih-tombol pcek-konfirmasi"
                data-action="titipkanKelebihan"
                data-title="Simpan {{ $lebihTeks }} jadi titipan?"
                data-text="Uangnya dicatat sebagai milik {{ $namaPemesan }} dan bisa dipakai untuk pesanan berikutnya. Pemesan dikabari lewat surat. Kalau ia justru minta uangnya ditransfer balik, tandai itu di layar Titipan Saldo — uangnya tetap perlu tercatat lebih dulu."
                data-confirm="Ya, simpan jadi titipan" data-icon="question">
                <i class="bi bi-wallet2"></i>
                <span>Simpan jadi titipan</span>
            </button>
        @elseif ($lebihSudah)
            {{-- Pitanya TIDAK hilang sesudah titipannya dibuat. Uangnya memang
                 masih lebih daripada tagihannya, dan layar yang berhenti
                 menyebutnya membuat admin mengira angka yang tadi dibacanya
                 salah baca. Yang berubah cuma kalimat keduanya. --}}
            <span class="pd-lebih-sudah">
                <i class="bi bi-check-circle-fill"></i>
                Sudah tercatat sebagai titipan {{ $lebihSudah }} atas pesanan ini.
                <a href="{{ route('admin.orcha.saldo') }}">Buka Titipan Saldo</a>
            </span>
        @endif
    </div>
</div>
