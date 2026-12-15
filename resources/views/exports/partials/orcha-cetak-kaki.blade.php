{{-- Kaki tetap. Dompdf mengukur bottom dari tepi DALAM margin halaman, jadi
     offsetnya dibuat negatif sebesar margin itu supaya pitanya menempel ke
     tepi kertas — bukan mengambang dengan pias putih di bawahnya. --}}
{{-- KAKI:MULAI --}}
<div class="kaki-luar">
    <div class="kaki-emas"></div>
    <table width="100%" cellpadding="0" cellspacing="0" class="kaki">
        <tr>
            <td valign="middle">
                {{-- Warnanya lewat KELAS, bukan {{ $emas }} sebaris.
                     Variabel palet hidup di scope partial gaya dan tidak
                     menurun ke partial lain — @include punya scope sendiri.
                     Menyalin paletnya ke tiap berkas yang memakainya berarti
                     empat tempat yang harus ikut berubah tiap kali satu warna
                     diganti, persis hal yang dihindari dengan memecah ini. --}}
                <span class="kaki-merek">ORCHA <span>JOURNEY</span></span>
                <div style="font-size:7.5px;padding-top:1px;">{{ $ketKaki }}</div>
            </td>
            <td align="right" valign="middle">
                <div style="font-size:6.5px;color:#6f9cbd;letter-spacing:1.4px;text-transform:uppercase;">
                    Rombongan
                </div>
                <div class="kaki-nilai">{{ $rombongan }}</div>
            </td>
        </tr>
    </table>
</div>
{{-- KAKI:SELESAI --}}
