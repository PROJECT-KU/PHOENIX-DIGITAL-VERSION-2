{{-- Pita kepala bersama. $judulLembar menyebut lembar apa ini. --}}
{{-- KOP:MULAI --}}
<div class="kop-luar">
    <table width="100%" cellpadding="0" cellspacing="0" class="pita">
        <tr>
            @if ($logo)
                <td width="46" valign="middle">
                    {{-- Keping putih di belakang lambang: lambangnya berlatar tembus
                         dan hijau tuanya cuma ~2,2:1 di atas navy — tanpa keping ini
                         ia nyaris lenyap. --}}
                    <div style="width:38px;height:38px;background-color:#fff;border-radius:8px;">
                        <img src="{{ $logo }}" width="30" height="30" alt="" style="margin:4px;">
                    </div>
                </td>
            @endif
            <td valign="middle" style="{{ $logo ? 'padding-left:10px;' : '' }}">
                <div class="merek">ORCHA <span>JOURNEY</span></div>
                <div class="slogan">{{ config('orcha.slogan', 'Teman Setia Perjalanan Anda!') }}</div>
            </td>
            <td align="right" style="color:#7fb4d6;font-size:9px;">
                {{ $judulLembar }}<br>
                Dicetak {{ now()->locale('id')->translatedFormat('d M Y, H:i') }} WIB
            </td>
        </tr>
    </table>
    <div class="garis-emas"></div>
</div>
{{-- KOP:SELESAI --}}
