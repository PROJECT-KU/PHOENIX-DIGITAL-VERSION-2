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

{{-- Tombolnya anak LANGSUNG pitanya, sebaris dengan teksnya — bukan ditumpuk
     di bawah kalimat.

     Bentuk tertumpuk meninggalkan jalur kosong selebar pita di kanan tombol;
     di 1280px itu lebih dari 1.000px yang tidak dipakai apa pun, tepat di
     bawah kalimat yang baru saja memakai lebar penuh. Dengan teks sebagai
     anak yang MELAR (flex: 1 1 320px), tombolnya terdorong ke tepi kanan
     dan jalur itu hilang dengan sendirinya — dan di bawah ±540px ia
     membungkus ke barisnya sendiri, rata kiri, tanpa aturan tambahan. --}}
<div class="pd-lebih">
    <i class="bi bi-cash-stack"></i>

    {{-- Pembungkus ini ada supaya IKONNYA tidak pernah ikut membungkus.

         Tanpa dia, ikon dan teks jadi saudara dalam satu baris yang boleh
         membungkus — dan di 390px teks tidak muat di sebelah ikon, jadi
         ikonnya berdiri SENDIRIAN di baris pertama dengan jalur kosong
         selebar pita di kanannya. Persis lubang yang sedang ditutup, cuma
         pindah tempat. Terukur, bukan dikira.

         Yang membungkus kini isinya saja, di DALAM pembungkus ini — jadi
         tombol yang turun ke baris berikutnya jatuh sejajar teks, bukan
         sejajar ikon. --}}
    <div class="pd-lebih-badan">
        <div class="pd-lebih-isi">
            {{-- Angkanya dinaikkan jadi BARIS SENDIRI yang tebal.

                 Sebelumnya ia terbenam di tengah kalimat empat baris, dan yang
                 dibaca pertama justru sebabnya — padahal yang menentukan
                 tindakan admin adalah nominalnya. Hierarki lewat bobot dan
                 ukuran, bukan lewat warna yang lebih muda: keterangannya tetap
                 #92400e (kontras 6,84:1 di atas latar pitanya), karena ia
                 memuat dua angka uang yang harus bisa dibaca. --}}
            <span class="pd-lebih-judul">Kelebihan bayar {{ $lebihTeks }}</span>
            <span class="pd-lebih-ket">
                {{ $sudahTeks }} masuk untuk tagihan {{ $totalTeks }} — sisa tagihan
                di atas dijepit Rp 0, jadi ia tidak menyebutnya. Biasanya karena
                tautan DOKU terlanjur dibayar sesudah transfernya dicatat, atau dua
                transfer dicatat manual satu per satu.
            </span>
        </div>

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
                 salah baca. Yang berubah cuma sisi kanannya. --}}
            <span class="pd-lebih-sudah">
                <i class="bi bi-check-circle-fill"></i>
                <span>Tercatat {{ $lebihSudah }} · <a href="{{ route('admin.orcha.saldo') }}">Titipan Saldo</a></span>
            </span>
        @endif
    </div>
</div>
