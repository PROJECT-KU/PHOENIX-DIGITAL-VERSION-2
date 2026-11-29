@section('title')
Update Paket Bundling || lemon
@stop
<div>
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.ProductBundlings.partials.paket-gaya')

    @php
        [$labelKeadaan, $warnaKeadaan] = $ProductBundlings->keadaanTayang();
        $lencana = ['success' => 'is-hijau', 'info' => 'is-biru', 'danger' => 'is-merah', 'secondary' => 'is-abu'][$warnaKeadaan] ?? 'is-abu';
    @endphp

    <div class="dsb">
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">{{ $ProductBundlings->nama_paket }}</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">
                        <span class="dsb-lencana {{ $lencana }}">{{ $labelKeadaan }}</span>
                        <span class="ms-2">Diperbarui {{ $ProductBundlings->updated_at?->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                    </span>
                </p>
            </div>
            <div class="dsb-hero-aksi">
                <a wire:navigate href="{{ route('admin.Bundlings.index') }}" class="dsb-tombol is-lembut">
                    <i class="bi bi-arrow-left"></i><span>Kembali</span>
                </a>
            </div>
        </header>

        <livewire:pages.admin.ProductBundlings.ProductBundlings-form :product_bundlings="$ProductBundlings" />
    </div>
</div>
