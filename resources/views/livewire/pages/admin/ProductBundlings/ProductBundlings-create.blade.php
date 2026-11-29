@section('title')
Tambah Paket Bundling || lemon
@stop
<div>
    @include('livewire.pages.admin.partials.dasbor-gaya')
    @include('livewire.pages.admin.ProductBundlings.partials.paket-gaya')

    <div class="dsb">
        <header class="dsb-hero">
            <div class="dsb-hero-teks">
                <h1 class="dsb-salam">Tambah Paket Bundling</h1>
                <p class="dsb-hero-ket">
                    <span class="d-block">Gabungkan beberapa produk jadi satu paket berharga khusus di etalase toko.</span>
                </p>
            </div>
            <div class="dsb-hero-aksi">
                <a wire:navigate href="{{ route('admin.Bundlings.index') }}" class="dsb-tombol is-lembut">
                    <i class="bi bi-arrow-left"></i><span>Kembali</span>
                </a>
            </div>
        </header>

        <livewire:pages.admin.ProductBundlings.ProductBundlings-form />
    </div>
</div>
